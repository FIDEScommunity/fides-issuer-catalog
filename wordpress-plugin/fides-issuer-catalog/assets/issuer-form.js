(function () {
  "use strict";

  const config = window.FIDES_ISSUER_FORM_CONFIG || {};
  const mode = config.mode === "update" ? "update" : "create";
  const root =
    document.getElementById(mode === "update" ? "fides-issuer-update-form-root" : "fides-issuer-submit-form-root") ||
    document.querySelector(".fides-issuer-submission-root");
  if (!root) return;

  const apiBase = String(config.apiBase || "").replace(/\/$/, "");
  const nonce = String(config.restNonce || "");
  const contactEmail = String(config.contactEmail || "");
  let selectedIssuerId = mode === "update" ? String(config.preselectIssuerId || "") : "";
  let selectedOrg = null;
  let supportedWallets = [];
  let credentialRefs = [];

  const escapeHtml = (value) =>
    String(value ?? "")
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#039;");

  const options = (values, selected) =>
    (Array.isArray(values) ? values : [])
      .map((value) => `<option value="${escapeHtml(value)}"${value === selected ? " selected" : ""}>${escapeHtml(value)}</option>`)
      .join("");

  const overviewUrl = String(config.overviewUrl || config.backHref || "").trim();
  const explorerUrl = String(config.explorerUrl || "").trim();
  const pageTitle = String(config.pageTitle || (mode === "update" ? "Update issuer" : "Add an issuer")).trim();
  const pageLead = String(config.pageLead || (mode === "update"
    ? "Propose changes to an existing catalog listing. Every change is reviewed before publication."
    : "Submit a new issuer for review before it appears in the catalog.")).trim();
  const backHref = String(config.backHref || overviewUrl).trim();
  const backLabel = "Back to Issuers";
  const crumbsHtml = explorerUrl && overviewUrl
    ? `<nav class="fides-ph__crumbs fides-cxf-crumbs" aria-label="Breadcrumb"><ol><li><a href="${escapeHtml(explorerUrl)}">Ecosystem Explorer</a></li><li><a href="${escapeHtml(overviewUrl)}">Issuers</a></li><li><span aria-current="page">${escapeHtml(pageTitle)}</span></li></ol></nav>`
    : "";
  const recordUrlBase = String(config.recordUrlBase || "").replace(/\/?$/, "/");
  const contactHtml = contactEmail
    ? `<div class="fides-form-row">
        <label for="fides-issuer-contact">Contact email *</label>
        <p class="fides-help">Taken from your account for review purposes. It will not be published.</p>
        <input id="fides-issuer-contact" class="fides-input-locked" type="email" value="${escapeHtml(contactEmail)}"
          readonly aria-readonly="true" tabindex="-1" />
      </div>`
    : `<p class="fides-form-message is-error">Your WordPress profile must have a valid email address before you can submit.</p>`;
  const pickerHtml = `
    <div class="fides-linked-field fides-lookup-field" id="fides-issuer-primary-lookup">
      ${mode === "update" ? `<h2 class="fides-cxf-picker__title">Find an issuer</h2>
      <p class="fides-form-section-intro">Find the issuer you want to update. You can review its current catalog information before submitting your proposal.</p>` : ""}
      <label for="fides-issuer-primary-search">${mode === "update" ? "Find issuer" : "Organization"} *</label>
      <p class="fides-help">${mode === "update" ? "Search by issuer name or stable issuer ID." : "Start typing the organization name or ID."}</p>
      <input id="fides-issuer-primary-search" type="search" autocomplete="off"
        placeholder="${mode === "update" ? "Start typing issuer name or ID…" : "Start typing organization name…"}" />
      <p class="fides-lookup-hint" hidden></p>
      <ul class="fides-lookup-results" role="listbox" aria-label="Search results"></ul>
    </div>
    <div id="fides-issuer-selection" class="fides-update-banner-row fides-cxf-editing" hidden>
      <div class="fides-update-banner">
        <span class="fides-update-banner-label">${mode === "update" ? "Editing" : "Organization:"}</span>
        <strong id="fides-issuer-selection-name"></strong>
        <code id="fides-issuer-selection-id"></code>
      </div>
      <div class="fides-cxf-editing__actions">
        ${mode === "update" ? `<a id="fides-cxf-listing-link" class="fides-cxf-link" href="#" target="_blank" rel="noopener" hidden>View current listing<span class="fides-cxf-visually-hidden"> (opens in a new tab)</span></a>` : ""}
        <button type="button" class="fides-secondary-btn" id="fides-issuer-change">Choose different</button>
      </div>
    </div>`;

  function formSection(key, title, summary, bodyHtml, open) {
    return `
      <details class="fides-form-section fides-form-accordion fides-cxf-section" id="fides-cxf-section-${key}" data-cxf-section="${key}"${open ? " open" : ""}>
        <summary class="fides-form-accordion-summary fides-cxf-section__summary">
          <span class="fides-cxf-section__heading">
            <span class="fides-form-section-title fides-cxf-section__title" id="fides-cxf-section-${key}-title">${escapeHtml(title)}</span>
            <span class="fides-cxf-section__summary-text">${escapeHtml(summary)}</span>
          </span>
          <span class="fides-form-accordion-chevron" aria-hidden="true"></span>
        </summary>
        <div class="fides-form-accordion-panel fides-cxf-section__panel">${bodyHtml}</div>
      </details>`;
  }

  root.classList.add("fides-cxf", `fides-cxf--${mode}`);
  root.innerHTML = `
    <div class="fides-cxf-small" role="note">
      <h1 class="fides-cxf-small__title">${escapeHtml(pageTitle)}</h1>
      <p>Adding and updating an issuer works on a larger screen (tablet in landscape, laptop or desktop). Open this page on a wider screen to continue.</p>
      ${backHref ? `<p><a href="${escapeHtml(backHref)}">${escapeHtml(backLabel)}</a></p>` : ""}
    </div>
    <div class="fides-cxf-page">
      <div class="fides-cxf-top">
        ${backHref ? `<p class="fides-cxf-back"><a href="${escapeHtml(backHref)}">${escapeHtml(backLabel)}</a></p>` : ""}
        ${crumbsHtml}
      </div>
      <header class="fides-cxf-intro">
        <h1 class="fides-cxf-intro__title">${escapeHtml(pageTitle)}</h1>
        <p class="fides-cxf-intro__lead">${escapeHtml(pageLead)}</p>
      </header>
      <form id="fides-issuer-form" class="fides-use-case-form fides-issuer-form" novalidate>
        ${mode === "update" ? `<div id="fides-issuer-update-picker" class="fides-cxf-picker fides-issuer-picker-body">${pickerHtml}</div>` : ""}
        <div class="fides-cxf-layout">
          <nav class="fides-cxf-nav" aria-label="Form sections">
            <ul>
              <li><a href="#fides-cxf-section-overview" class="fides-cxf-nav__link" data-cxf-nav="overview">Overview</a></li>
              <li data-cxf-optional><a href="#fides-cxf-section-issuance" class="fides-cxf-nav__link" data-cxf-nav="issuance">Issuance information</a></li>
              <li data-cxf-optional><a href="#fides-cxf-section-credentials" class="fides-cxf-nav__link" data-cxf-nav="credentials">Credential relationships</a></li>
            </ul>
          </nav>
          <div class="fides-cxf-main">
            <section class="fides-form-section fides-cxf-section fides-cxf-section--static" id="fides-cxf-section-overview" data-cxf-section="overview" aria-labelledby="fides-cxf-section-overview-title">
              <h2 class="fides-form-section-title fides-cxf-section__title fides-cxf-overview__title" id="fides-cxf-section-overview-title" tabindex="-1">Overview</h2>
              <p class="fides-cxf-required">Fields marked * are required.</p>
              <p class="fides-form-section-intro">${mode === "update"
                ? "Review the issuer details before you submit an update proposal."
                : "First select the organization responsible for this issuer. You can then add the issuer details."}</p>
              ${mode === "create" ? `<div class="fides-form-section-body fides-issuer-picker-body">${pickerHtml}</div>` : ""}
              <div id="fides-issuer-fields" class="fides-form-section-body fides-issuer-fields" hidden>
                <div class="fides-form-grid fides-form-grid-pair">
                  <div class="fides-form-row">
                    <label for="fides-issuer-key">Issuer key *</label>
                    <p class="fides-help">Use lowercase letters, numbers, and hyphens.</p>
                    <input id="fides-issuer-key" required pattern="[a-z0-9-]+" maxlength="80"
                      ${mode === "update" ? "readonly aria-readonly=\"true\"" : ""}
                      placeholder="my-issuer" />
                  </div>
                  <div class="fides-form-row">
                    <label for="fides-issuer-environment">Environment *</label>
                    <p class="fides-help">${mode === "update"
                      ? "Environment is part of the issuer ID and cannot be changed in an update."
                      : "Choose production or test. Test includes pilots, sandboxes and demos."}</p>
                    <select id="fides-issuer-environment" required ${mode === "update" ? "disabled aria-disabled=\"true\"" : ""}>
                      ${options(config.environments, "production")}
                    </select>
                  </div>
                </div>
                <input id="fides-issuer-id" type="hidden" />
                <div class="fides-form-grid fides-form-grid-pair">
                  <div class="fides-form-row">
                    <label for="fides-issuer-display-name">Display name</label>
                    <input id="fides-issuer-display-name" maxlength="200" placeholder="Name shown in the catalog" />
                  </div>
                  <div class="fides-form-row">
                    <label for="fides-issuer-project-context">Project context</label>
                    <input id="fides-issuer-project-context" maxlength="300" placeholder="e.g. EUDI Wallet LSP" />
                  </div>
                </div>
                <div class="fides-form-row">
                  <label for="fides-issuer-description">Description</label>
                  <p class="fides-help">Briefly explain what this issuer provides and who it serves.</p>
                  <textarea id="fides-issuer-description" rows="4" maxlength="2000"></textarea>
                  <div class="fides-field-meta">
                    <p class="fides-description-counter" id="fides-issuer-description-counter" aria-live="polite"></p>
                  </div>
                </div>
              </div>
            </section>
            <div id="fides-issuer-additional-sections" class="fides-issuer-additional-sections fides-issuer-optional-sections" hidden>
              ${formSection("issuance", "Issuance information", "Protocol, website and OpenID metadata.", `
                <div class="fides-form-section-body">
                  <div class="fides-form-grid fides-form-grid-pair">
                    <div class="fides-form-row">
                      <label for="fides-issuer-protocol">Issuance protocol *</label>
                      <select id="fides-issuer-protocol" required>
                        ${options(config.protocols, "oid4vci")}
                      </select>
                    </div>
                    <div class="fides-form-row">
                      <label for="fides-issuer-website">Issuer website URL</label>
                      <input id="fides-issuer-website" type="url" placeholder="https://…" />
                    </div>
                  </div>
                  <div class="fides-form-row" id="fides-issuer-metadata-row">
                    <label for="fides-issuer-metadata">OID4VCI metadata URL *</label>
                    <p class="fides-help">The OpenID Credential Issuer metadata endpoint.</p>
                    <input id="fides-issuer-metadata" type="url" placeholder="https://example.com/.well-known/openid-credential-issuer" />
                  </div>
                </div>`, true)}
              ${formSection("credentials", "Credential relationships", "Required when the issuance protocol is other.", `
                <div class="fides-form-section-body">
                  <div class="fides-form-row fides-reference-picker" id="fides-issuer-credential-picker">
                    <label for="fides-issuer-credential-search">Credential references <span id="fides-issuer-credential-required"></span></label>
                    <p class="fides-help">Search and select credentials issued by this issuer.</p>
                    <input id="fides-issuer-credential-search" type="search" autocomplete="off" placeholder="Start typing credential name or ID…" />
                    <p class="fides-lookup-hint" hidden></p>
                    <ul class="fides-lookup-results" role="listbox" aria-label="Credential search results"></ul>
                    <div id="fides-issuer-credential-chips" class="fides-reference-chips"></div>
                  </div>
                </div>`, true)}
            </div>
            <div id="fides-issuer-relations-section" hidden></div>
            <div id="fides-issuer-submit-block" class="fides-org-submit-block fides-cxf-submit" hidden>
              ${contactHtml}
              <div class="fides-consent">
                <label><input type="checkbox" id="fides-issuer-consent" required /> I confirm this information may be published *</label>
              </div>
              <div class="fides-form-actions fides-cxf-actions">
                ${backHref ? `<a class="fides-cxf-cancel" href="${escapeHtml(backHref)}">Cancel</a>` : ""}
                <button type="submit">${mode === "update" ? "Submit update proposal" : "Submit issuer"}</button>
              </div>
            </div>
            <p id="fides-issuer-message" class="fides-form-message" aria-live="polite"></p>
          </div>
        </div>
      </form>
    </div>`;

  const form = root.querySelector("#fides-issuer-form");
  const fields = root.querySelector("#fides-issuer-fields");
  const additionalSections = root.querySelector("#fides-issuer-additional-sections");
  const selection = root.querySelector("#fides-issuer-selection");
  const selectionName = root.querySelector("#fides-issuer-selection-name");
  const selectionId = root.querySelector("#fides-issuer-selection-id");
  const listingLink = root.querySelector("#fides-cxf-listing-link");
  const primary = root.querySelector("#fides-issuer-primary-lookup");
  const primarySearch = root.querySelector("#fides-issuer-primary-search");
  const issuerKey = root.querySelector("#fides-issuer-key");
  const environment = root.querySelector("#fides-issuer-environment");
  const issuerId = root.querySelector("#fides-issuer-id");
  const protocol = root.querySelector("#fides-issuer-protocol");
  const metadata = root.querySelector("#fides-issuer-metadata");
  const description = root.querySelector("#fides-issuer-description");
  const descriptionCounter = root.querySelector("#fides-issuer-description-counter");
  const message = root.querySelector("#fides-issuer-message");
  const submitBlock = root.querySelector("#fides-issuer-submit-block");
  const submitButton = form.querySelector('button[type="submit"]');

  function setMessage(text, type = "") {
    message.textContent = text || "";
    message.className = `fides-form-message${type ? ` is-${type}` : ""}`;
  }

  function clearValidation() {
    root.querySelectorAll(".fides-form-row--invalid").forEach((row) => row.classList.remove("fides-form-row--invalid"));
    root.querySelectorAll(".fides-consent--invalid").forEach((row) => row.classList.remove("fides-consent--invalid"));
    root.querySelectorAll(".fides-form-field-invalid").forEach((control) => {
      control.classList.remove("fides-form-field-invalid");
      control.removeAttribute("aria-invalid");
    });
  }

  function highlightInvalid(control) {
    if (!control) return;
    control.classList.add("fides-form-field-invalid");
    control.setAttribute("aria-invalid", "true");
    const row = control.closest(".fides-form-row, .fides-consent");
    if (row) {
      row.classList.add(row.classList.contains("fides-consent") ? "fides-consent--invalid" : "fides-form-row--invalid");
    }
  }

  function headers(json = false) {
    const value = {};
    if (nonce) value["X-WP-Nonce"] = nonce;
    if (json) value["Content-Type"] = "application/json";
    return value;
  }

  /** WP REST item_id route allows [a-zA-Z0-9:._-]+ — encodeURIComponent breaks colons (issuer%3A → 404). */
  function itemIdPathSegment(itemId) {
    const id = String(itemId || "").trim();
    if (!/^issuer:[a-z0-9]+:[a-z0-9-]+:(production|test)$/.test(id)) {
      return "";
    }
    return id;
  }

  function submissionItemUrl(itemId) {
    const segment = itemIdPathSegment(itemId);
    if (!segment) return "";
    return `${apiBase}/submissions/issuer/${segment}`;
  }

  async function fetchLookup(type, query) {
    const response = await fetch(`${apiBase}/lookups/${type}?q=${encodeURIComponent(query)}`, {
      credentials: "same-origin",
      headers: headers(),
    });
    const json = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(json.message || "Lookup failed.");
    return Array.isArray(json.content) ? json.content : [];
  }

  function renderLookupResults(list, results, onSelect) {
    results.innerHTML = list
      .map((item, index) => `
        <li><button type="button" data-index="${index}" class="fides-lookup-option">
          <span class="fides-lookup-option-main"><strong>${escapeHtml(item.label || item.id)}</strong>${item.subtitle ? `<small>${escapeHtml(item.subtitle)}</small>` : ""}</span>
          <span class="fides-lookup-option-action">Select</span>
        </button></li>`)
      .join("");
    results.querySelectorAll("[data-index]").forEach((button) => {
      button.addEventListener("click", () => onSelect(list[Number(button.dataset.index)]));
    });
  }

  function wireLookup(input, type, onSelect) {
    const row = input.closest(".fides-lookup-field, .fides-reference-picker");
    const results = row.querySelector(".fides-lookup-results");
    const hint = row.querySelector(".fides-lookup-hint");
    let timer;
    input.addEventListener("input", () => {
      clearTimeout(timer);
      const query = input.value.trim();
      results.innerHTML = "";
      hint.hidden = true;
      if (query.length < 2) return;
      timer = setTimeout(async () => {
        try {
          const items = await fetchLookup(type, query);
          hint.hidden = false;
          hint.textContent = items.length ? `${items.length} match${items.length === 1 ? "" : "es"} — click to select` : "No matches.";
          renderLookupResults(items, results, (item) => {
            results.innerHTML = "";
            hint.hidden = true;
            input.value = "";
            onSelect(item);
          });
        } catch (error) {
          hint.hidden = false;
          hint.textContent = error.message || "Lookup failed.";
        }
      }, 250);
    });
  }

  function orgCode() {
    return String(selectedOrg?.id || "").replace(/^org:/, "").replace(/-/g, "");
  }

  function updateIdPreview() {
    if (mode === "update") return;
    const key = String(issuerKey.value || "").toLowerCase().replace(/[^a-z0-9-]/g, "").replace(/^-+|-+$/g, "");
    issuerKey.value = key;
    issuerId.value = orgCode() && key ? `issuer:${orgCode()}:${key}:${environment.value}` : "";
  }

  function updateProtocolUi() {
    const oid4vci = protocol.value === "oid4vci";
    root.querySelector("#fides-issuer-metadata-row").hidden = !oid4vci;
    const credentialsSection = root.querySelector("#fides-cxf-section-credentials");
    if (credentialsSection) credentialsSection.hidden = oid4vci;
    const credentialsNav = root.querySelector('[data-cxf-nav="credentials"]');
    if (credentialsNav) credentialsNav.closest("li").hidden = oid4vci;
    metadata.required = oid4vci;
    root.querySelector("#fides-issuer-credential-required").textContent = oid4vci ? "" : "*";
    root.querySelector("#fides-issuer-credential-picker").classList.toggle("is-required", !oid4vci);
    root.querySelector("#fides-issuer-credential-picker .fides-help").textContent = oid4vci
      ? "Search and select credentials issued by this issuer."
      : "At least one credential is required when the issuance protocol is “other”.";
  }

  function updateDescriptionCounter() {
    const maxLength = Number(description?.maxLength) || 2000;
    const length = String(description?.value || "").length;
    if (descriptionCounter) {
      descriptionCounter.textContent = `${length.toLocaleString("en-US")} / ${maxLength.toLocaleString("en-US")} characters`;
    }
  }

  function renderChips(kind) {
    const values = kind === "wallet" ? supportedWallets : credentialRefs;
    const mount = root.querySelector(kind === "wallet" ? "#fides-issuer-wallet-chips" : "#fides-issuer-credential-chips");
    if (!mount) return;
    mount.innerHTML = values
      .map((item) => `<span class="fides-reference-chip">${escapeHtml(item.displayName || item.id)}
        <button type="button" data-ref-kind="${kind}" data-ref-id="${escapeHtml(item.id)}" aria-label="Remove ${escapeHtml(item.displayName || item.id)}">×</button>
      </span>`)
      .join("");
    mount.querySelectorAll("[data-ref-id]").forEach((button) => {
      button.addEventListener("click", () => {
        if (kind === "wallet") supportedWallets = supportedWallets.filter((item) => item.id !== button.dataset.refId);
        else credentialRefs = credentialRefs.filter((item) => item.id !== button.dataset.refId);
        renderChips(kind);
      });
    });
  }

  function addReference(kind, item) {
    const ref = { id: String(item.id || "").trim() };
    if (!ref.id) return;
    const label = String(item.label || "").trim();
    if (label && label !== ref.id) ref.displayName = label;
    if (kind === "wallet") {
      if (!supportedWallets.some((value) => value.id === ref.id)) supportedWallets.push(ref);
    } else if (!credentialRefs.some((value) => value.id === ref.id)) {
      credentialRefs.push(ref);
    }
    renderChips(kind);
  }

  function recordUrl(id) {
    const value = String(id || "").trim();
    if (!recordUrlBase || recordUrlBase === "/" || !value) return "";
    return `${recordUrlBase}${encodeURIComponent(value)}/`;
  }

  function showSelection(name, id) {
    selection.hidden = false;
    primary.hidden = true;
    fields.hidden = false;
    additionalSections.hidden = false;
    submitBlock.hidden = false;
    if (selectionName) selectionName.textContent = name || id || "";
    if (selectionId) selectionId.textContent = id || "";
    if (listingLink) {
      const href = mode === "update" ? recordUrl(id) : "";
      listingLink.hidden = !href;
      if (href) listingLink.href = href;
    }
    root.classList.add("fides-cxf--revealed");
  }

  function fill(payload) {
    selectedOrg = { id: payload.orgId || "", label: payload.orgId || "" };
    issuerId.value = payload.id || selectedIssuerId;
    const parts = issuerId.value.split(":");
    issuerKey.value = parts[2] || "";
    environment.value = payload.environment || parts[3] || "production";
    root.querySelector("#fides-issuer-display-name").value = payload.displayName || "";
    description.value = payload.description || "";
    updateDescriptionCounter();
    root.querySelector("#fides-issuer-project-context").value = payload.projectContext || "";
    protocol.value = payload.issuanceProtocol || "oid4vci";
    metadata.value = payload.oid4vciMetadataUrl || "";
    root.querySelector("#fides-issuer-website").value = payload.issuerWebsiteUrl || "";
    supportedWallets = Array.isArray(payload.supportedWallets) ? payload.supportedWallets : [];
    credentialRefs = Array.isArray(payload.credentialRefs) ? payload.credentialRefs : [];
    renderChips("wallet");
    renderChips("credential");
    updateProtocolUi();
  }

  async function loadIssuer(id) {
    setMessage("Loading issuer details…");
    const url = submissionItemUrl(id);
    if (!url) throw new Error("The selected issuer has an invalid ID.");
    const response = await fetch(url, {
      credentials: "same-origin",
      headers: headers(),
    });
    const json = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(json.message || "Could not load issuer details.");
    fill(json.payload || {});
    showSelection(json.payload?.displayName || id, id);
    setMessage("");
  }

  function buildPayload() {
    return {
      orgId: String(selectedOrg?.id || ""),
      id: issuerId.value.trim(),
      displayName: root.querySelector("#fides-issuer-display-name").value.trim(),
      description: root.querySelector("#fides-issuer-description").value.trim(),
      environment: environment.value,
      issuanceProtocol: protocol.value,
      oid4vciMetadataUrl: protocol.value === "oid4vci" ? metadata.value.trim() : "",
      issuerWebsiteUrl: root.querySelector("#fides-issuer-website").value.trim(),
      projectContext: root.querySelector("#fides-issuer-project-context").value.trim(),
      supportedWallets,
      credentialRefs,
    };
  }

  wireLookup(primarySearch, mode === "update" ? "issuer" : "organization", async (item) => {
    if (mode === "create") {
      selectedOrg = { id: String(item.id || ""), label: String(item.label || item.id || "") };
      showSelection(selectedOrg.label, selectedOrg.id);
      updateIdPreview();
    } else {
      selectedIssuerId = String(item.id || "");
      try {
        await loadIssuer(selectedIssuerId);
      } catch (error) {
        setMessage(error.message, "error");
      }
    }
  });
  wireLookup(root.querySelector("#fides-issuer-credential-search"), "credential", (item) => addReference("credential", item));

  root.querySelector("#fides-issuer-change").addEventListener("click", () => {
    selectedIssuerId = "";
    selectedOrg = null;
    supportedWallets = [];
    credentialRefs = [];
    form.reset();
    updateDescriptionCounter();
    selection.hidden = true;
    primary.hidden = false;
    fields.hidden = true;
    additionalSections.hidden = true;
    submitBlock.hidden = true;
    if (selectionName) selectionName.textContent = "";
    if (selectionId) selectionId.textContent = "";
    if (listingLink) {
      listingLink.hidden = true;
      listingLink.href = "#";
    }
    const contact = root.querySelector("#fides-issuer-contact");
    if (contact) contact.value = contactEmail;
    root.classList.remove("fides-cxf--revealed");
    primarySearch.focus();
    setMessage("");
  });
  issuerKey.addEventListener("input", updateIdPreview);
  environment.addEventListener("change", updateIdPreview);
  protocol.addEventListener("change", updateProtocolUi);
  description.addEventListener("input", updateDescriptionCounter);
  form.addEventListener("input", (event) => {
    const control = event.target;
    if (!(control instanceof HTMLElement)) return;
    control.classList.remove("fides-form-field-invalid");
    control.removeAttribute("aria-invalid");
    const row = control.closest(".fides-form-row, .fides-consent");
    if (row) {
      row.classList.remove("fides-form-row--invalid", "fides-consent--invalid");
    }
  });
  updateProtocolUi();
  updateDescriptionCounter();

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    clearValidation();
    setMessage("");
    if (!form.checkValidity()) {
      const invalid = form.querySelector(":invalid");
      highlightInvalid(invalid);
      setMessage("Please complete all required fields.", "error");
      invalid?.focus();
      form.reportValidity();
      return;
    }
    if (!contactEmail) {
      setMessage("Your account needs a valid email address.", "error");
      return;
    }
    const payload = buildPayload();
    if (!payload.orgId || !/^issuer:[a-z0-9]+:[a-z0-9-]+:(production|test)$/.test(payload.id)) {
      setMessage("Select an organization and enter a valid issuer key.", "error");
      return;
    }
    if (payload.issuanceProtocol === "other" && !payload.credentialRefs.length) {
      setMessage("Select at least one credential for a non-OID4VCI issuer.", "error");
      const credentialSearch = root.querySelector("#fides-issuer-credential-search");
      highlightInvalid(credentialSearch);
      credentialSearch.focus();
      return;
    }
    const url = mode === "update"
      ? submissionItemUrl(selectedIssuerId)
      : `${apiBase}/submissions/issuer`;
    if (!url) {
      setMessage("Select a valid issuer before submitting the update.", "error");
      return;
    }
    setMessage("Submitting…");
    submitButton.disabled = true;
    form.setAttribute("aria-busy", "true");
    try {
      const response = await fetch(url, {
        method: "POST",
        credentials: "same-origin",
        headers: headers(true),
        body: JSON.stringify(payload),
      });
      const json = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(json.message || "Submission failed.");
      setMessage(
        mode === "update"
          ? "Update proposal received. It will be reviewed before publication."
          : "Submission received. It will be reviewed before publication.",
        "success"
      );
      fields.hidden = true;
      additionalSections.hidden = true;
      selection.hidden = true;
      submitBlock.hidden = true;
    } catch (error) {
      setMessage(error.message || "Submission failed due to a network error.", "error");
    } finally {
      submitButton.disabled = false;
      form.removeAttribute("aria-busy");
    }
  });

  const navLinks = Array.from(root.querySelectorAll("[data-cxf-nav]"));
  let navLockUntil = 0;
  function setCurrentNav(key) {
    navLinks.forEach((link) => {
      if (link.getAttribute("data-cxf-nav") === key) link.setAttribute("aria-current", "true");
      else link.removeAttribute("aria-current");
    });
  }
  if (navLinks[0]) setCurrentNav(navLinks[0].getAttribute("data-cxf-nav"));
  navLinks.forEach((link) => {
    link.addEventListener("click", (event) => {
      const key = link.getAttribute("data-cxf-nav");
      const target = root.querySelector(`#fides-cxf-section-${key}`);
      if (!target) return;
      event.preventDefault();
      navLockUntil = Date.now() + 1200;
      setCurrentNav(key);
      if (target instanceof HTMLDetailsElement && !target.open) target.open = true;
      target.scrollIntoView({ behavior: "smooth", block: "start" });
      const heading = target.querySelector(":scope > summary, .fides-cxf-overview__title");
      if (heading instanceof HTMLElement) heading.focus({ preventScroll: true });
    });
  });
  if ("IntersectionObserver" in window) {
    const observer = new IntersectionObserver(
      (entries) => {
        if (Date.now() < navLockUntil) return;
        const visible = entries
          .filter((entry) => entry.isIntersecting)
          .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top)[0];
        if (visible && visible.target.getAttribute("data-cxf-section")) {
          setCurrentNav(visible.target.getAttribute("data-cxf-section"));
        }
      },
      { rootMargin: "0px 0px -60% 0px" }
    );
    root.querySelectorAll("[data-cxf-section]").forEach((section) => observer.observe(section));
  }

  if (mode === "update" && selectedIssuerId) {
    loadIssuer(selectedIssuerId).catch((error) => setMessage(error.message, "error"));
  }
})();
