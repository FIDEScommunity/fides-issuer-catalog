=== FIDES Issuer Catalog ===
Contributors: fideslabs
Requires at least: 5.0
Tested up to: 6.7
Stable tag: 1.10.7
License: Apache-2.0
License URI: https://www.apache.org/licenses/LICENSE-2.0

OID4VCI issuer catalog with search, filters, and optional SSR/SEO via fides-community-tools-tiles.

== Changelog ==

= 1.10.7 =
* A page number past the end of the overview now has the last page as its canonical and og:url. Needs FIDES Community Tools Tiles 1.13.90.

= 1.10.6 =
* Logged-out Add and Update forms show a compact sign-in card with a visible heading and button.

= 1.10.5 =
* Below 1024px the overview hides Add an issuer and Update an issuer and shows a short note to use a desktop or laptop. Organizations catalog stays available. Contribute buttons stay on one row when they fit and otherwise stack at the same width.

= 1.10.4 =
* The overview hides its generated Add or update card when the page has [fides_catalog_contribute catalog="issuers"].

= 1.10.3 =
* Learn more opens the Learn page about the issuer role. The article about issuing credentials stays a separate link.

= 1.10.2 =
* When the Learn topic list is missing, the catalog links the current Learn article instead of the old /topics/issuers/ page.

= 1.10.1 =
* White 1440px content frame and horizontal breadcrumbs on the FIDES child theme.
* Related records and Learn links are only linked when the destination exists on this site.
* "Suggest an update" falls back to the page that holds the update form.

= 1.10.0 =
* Design pilot (fides-cx): server-rendered overview and detail for design="pilot", with /issuer/{id}/ record URLs and existing ?issuer= links redirected to that route.
* Design pilot detail: issuer-level technical details, relation cards, likes on linked catalog items, catalog-linked credentials first, and a muted mark when a credential has no catalog reference.
* Design pilot forms: Add and Update follow the CX form layout of the other catalogs.

= 1.9.5 =
* Sync shared catalog UI (tiles 1.13.76): outbound links in the modal now carry utm_source=fides.community, utm_medium=referral and utm_campaign=<type>_catalog so receiving sites can see FIDES as the source. Links that already have a utm_source, links to fides.community and mailto links are left alone. Set window.fidesCatalogOutboundUtm = false to switch it off.

= 1.9.4 =
* Sync shared catalog UI so full listing fields stay visible when open listing fields is on. Community and Official badges are unchanged (tiles ≥ 1.13.33).

= 1.9.3 =
* Restore the styled interactive detail modal on deep links while retaining hidden SSR content, crawlable links, metadata, and pagination.

= 1.9.2 =
* Support type-level credential refs and alias resolution in the catalog UI and forms (TS11 / tiles ≥ 1.13.32).

= 1.9.1 =
* Align pagination structure and styling with the wallet catalog, including result range and Previous/Next links.
* Keep the issuer filter header height stable after selecting a filter.

= 1.9.0 =
* Add crawlable detail links and stable 30-item pagination to the JavaScript catalog.
* Keep standalone SSR detail content visible after JavaScript loads (requires fides-community-tools-tiles ≥ 1.13.32 and respects the fides_catalog_ssr_enabled switch).

= 1.8.14 =
* Make the shared mobile filter drawer modal and keyboard-accessible (tiles ≥ 1.13.31).

= 1.8.13 =
* Sync shared modal UI: icon-only Official/Community listing badge on mobile; more reliable modal close after several opens (tiles ≥ 1.13.22).

= 1.8.12 =
* Sync shared catalog analytics for uniform wallet and organization detail/outbound events with Matomo outlink deduplication (tiles ≥ 1.13.21).

= 1.8.11 =
* Sync shared modal UI: Use cases accordion scroll arrows overlay cards on narrow screens (tiles ≥ 1.13.18).

= 1.8.10 =
* Sync shared modal UI: Use cases accordion scrolls horizontally when more than two cases are linked (tiles ≥ 1.13.17).

= 1.8.9 =
* Sync shared modal UI: Use cases accordion uses a two-column layout on narrow screens; a single linked case spans the full row (tiles ≥ 1.13.15).

= 1.8.8 =
* Enable Matomo link tracking; use-case cards send Use Case Click.

= 1.8.7 =
* Use cases accordion uses the shared card layout (closed by default).

= 1.8.6 =
* Official listing badge requires explicit catalogTier Pro; curated Community
  can keep full fields via catalogListingDepth (tiles ≥ 1.10.0).

= 1.8.5 =
* After sign-in, Back from the logged-in page reloads a stale guest catalog
  snapshot so the like star sees the session (needs tiles ≥ 1.9.23).

= 1.8.4 =
* After magic-link sign-in, Back reloads a cached logged-out catalog page so
  the like star sees the new session.

= 1.8.3 =
* Skip empty GitHub aggregated.json payloads and fall through to the bundled plugin snapshot / WP last-known-good.

= 1.8.2 =
* After GitHub fails, use a 12-hour browser cache and the WP last-known-good aggregated feed before the bundled plugin snapshot.

= 1.8.1 =
* Show a dismissible notice when GitHub catalog data is unreachable and the plugin snapshot is used.

= 1.8.0 =
* Add an “or Ask FIDES” button beside issuer search when FIDES Assistant 0.6.1
  or newer is active.
* Reuse the headless assistant modal, prefill the current search without
  submitting it, and show an issuer-specific chat placeholder.

= 1.7.12 =
* Issuer modal: Use cases accordion when use cases link this issuer (after intro, above Ecosystem Model); same-window deep links and like counts.
* Settings: use case catalog page URL and aggregated.json URL for reverse-linking.

= 1.7.11 =
* Add logged-in create and update forms for issuer catalog submissions.
* Add issuer schema validation, lookup prefill, source-only export, and GitHub publication mapping.
* Add a configurable issuer update form URL and logged-in modal edit link without plan-tier restrictions.

= 1.7.10 =
* Mobile filters: keep the drawer open when expanding groups or selecting options; keep body scroll lock in sync (shared FidesCatalogUI.createMobileFiltersController from tiles ≥ 1.8.28).

= 1.7.9 =
* Issuer detail modal: restore subtle Last updated footer; dates use the browser locale (bundled fides-catalog-ui from tiles ≥ 1.8.20).

= 1.7.8 =
* Ecosystem model modal section: add Explain link to the FIDES Ecosystem Explorer (same as RP catalog).

= 1.7.7 =
* Mobile detail modal layout via updated bundled `assets/lib/fides-catalog-ui.*` (sync from fides-community-tools-tiles ≥ 1.7.8).
