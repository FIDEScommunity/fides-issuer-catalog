<?php
/**
 * [fides_issuer_detail] — server-rendered issuer record (design pilot).
 *
 * Header follows the organization and connector catalogs: logo, organization link, environment,
 * Issuer website, Edit when allowed, likes and share. Sections: Overview, Credentials issued,
 * Learn more, Use cases, Supported wallets, Relying parties, Specifications.
 *
 * @package fides-issuer-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Fides_Issuer_Detail_Page {

    private const NOT_PROVIDED = 'Not provided';
    private const ICON_GLOBE = '<svg class="fides-cx-btn__icon" aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>';
    private const ICON_EDIT  = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>';
    private const ICON_SHARE = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/></svg>';
    private const ICON_LINKEDIN = '<svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M20.45 20.45h-3.55v-5.57c0-1.33-.03-3.04-1.85-3.04-1.85 0-2.13 1.45-2.13 2.94v5.67H9.36V9h3.41v1.56h.05c.47-.9 1.63-1.85 3.36-1.85 3.59 0 4.26 2.36 4.26 5.43v6.31zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 1 1 0 4.12zM7.11 20.45H3.56V9h3.55v11.45zM22.23 0H1.77C.79 0 0 .77 0 1.73v20.54C0 23.23.79 24 1.77 24h20.46c.98 0 1.77-.77 1.77-1.73V1.73C24 .77 23.21 0 22.23 0z"/></svg>';
    private const ICON_LINK = '<svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>';
    private const REL_PREVIEW = 2;

    public static function bootstrap(): void {
        add_shortcode('fides_issuer_detail', array(__CLASS__, 'shortcode'));
    }

    /** @param array<string, string>|string $atts */
    public static function shortcode($atts = array()): string {
        $atts = shortcode_atts(array('id' => '', 'listing_url' => ''), is_array($atts) ? $atts : array(), 'fides_issuer_detail');
        if (! Fides_Issuer_Design::available()) {
            return '';
        }
        Fides_Issuer_Design::enqueue();
        if (has_action('fides_assistant_enqueue_headless') !== false) {
            do_action('fides_assistant_enqueue_headless');
        }
        $listing = trim((string) $atts['listing_url']);
        if ($listing === '') {
            $listing = Fides_Issuer_Design::listing_url();
        } elseif ($listing[0] === '/' && strpos($listing, '//') !== 0) {
            $listing = home_url($listing);
        }
        $item = Fides_Issuer_Design::find(Fides_Issuer_Design::requested_id((string) $atts['id']));
        if ($item === null) {
            return '<div class="fides-ds fides-cx fides-cx-detail"><div class="fides-ds-page fides-cx-state fides-cx-state--missing">'
                . '<p class="fides-ds-kicker">Issuer</p>'
                . '<h1 class="fides-ds-heading-2 fides-ssr-detail__name">This issuer is not in the current FIDES catalog.</h1>'
                . '<p><a class="fides-ds-action-link" href="' . esc_url($listing) . '"><span aria-hidden="true">←</span> <span>All issuers</span></a></p>'
                . '</div></div>';
        }
        return self::render($item, $listing);
    }

    /** @param array<string, mixed> $item */
    public static function render(array $item, string $listing_url): string {
        if (class_exists('Fides_DS_Glossary')) {
            Fides_DS_Glossary::reset();
        }
        $id          = (string) $item['id'];
        $name        = (string) $item['displayName'];
        $org_name    = Fides_Issuer_Design::organization_name($item);
        $org_url     = Fides_Issuer_Design::organization_url($item);
        $country     = Fides_Issuer_Design::country_label(Fides_Issuer_Design::country_code($item));
        $environment = Fides_Issuer_Design::environment_label($item);
        $description = self::paragraphs(Fides_Issuer_Design::description($item));
        $page_url    = Fides_Issuer_Design::detail_url($id);
        $update_url  = Fides_Issuer_Design::update_url($item);
        $website     = Fides_Issuer_Design::website_url($item);
        $track       = Fides_Issuer_Design::analytics_attrs($item);
        $likes       = Fides_Issuer_Design::likes($id);
        $explorer    = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url('/ecosystem-explorer/') : home_url('/ecosystem-explorer/');
        $kicker      = array_filter(array($country, $environment));

        $sections = array(
            'overview'         => Fides_Issuer_Design::translated('Overview'),
            'credentials'      => Fides_Issuer_Design::translated('Credentials issued'),
            'use-cases'        => Fides_Issuer_Design::translated('Use cases'),
            'supported-wallets'=> Fides_Issuer_Design::translated('Supported wallets'),
            'relying-parties'  => Fides_Issuer_Design::translated('Relying parties'),
            'specifications'   => Fides_Issuer_Design::translated('Specifications'),
        );

        ob_start();
        ?>
<div class="fides-ds fides-cx fides-cx-detail fides-cx-issuer-detail" data-issuer-id="<?php echo esc_attr($id); ?>"<?php echo Fides_Issuer_Design::analytics_attrs($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
  <div class="fides-ds-page fides-cx__page">
    <?php
    echo class_exists('Fides_DS_Detail_Top') ? Fides_DS_Detail_Top::render(array( // phpcs:ignore WordPress.Security.EscapeOutput
        'back_url'     => $listing_url,
        'back_label'   => 'Back',
        'back_attrs'   => array('data-fides-ds-back' => 'issuer', 'data-fides-ds-back-id' => $id),
        'crumbs'       => array(array('Ecosystem Explorer', $explorer), array('Issuers', $listing_url), array($name, '')),
        'page_header'  => true,
        'return_label' => 'Back to results',
    )) : '';
    ?>

    <header class="fides-cx-hero">
      <div class="fides-cx-hero__identity">
        <h1 class="fides-cx-hero__title fides-ssr-detail__name"><?php echo esc_html($name); ?></h1>
        <?php if ($org_name !== '') : ?>
          <p class="fides-cx-hero__provider"><?php
            if ($org_url !== '') {
                echo '<a class="fides-cx-hero__org" href="' . esc_url($org_url) . '" data-sales-track="org-link" data-link-type="organization"' . $track . '>' . esc_html($org_name) . '</a>';
            } else {
                echo esc_html($org_name);
            }
          ?></p>
        <?php endif; ?>
        <?php if ($kicker) : ?>
          <p class="fides-cx-hero__meta"><?php echo esc_html(implode(' · ', $kicker)); ?></p>
        <?php endif; ?>
      </div>
      <div class="fides-cx-hero__side">
        <div class="fides-cx-hero__logo"><?php echo Fides_Issuer_Overview::logo_html($item, true); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
      </div>
    </header>

    <div class="fides-cx-actionsrow">
      <?php if ($website !== '') : ?>
        <a class="fides-cx-btn fides-cx-btn--primary" href="<?php echo esc_url(Fides_Issuer_Design::outbound_url($website)); ?>" rel="noopener" target="_blank" data-sales-track="wallet-link" data-link-type="website"<?php echo $track; // phpcs:ignore WordPress.Security.EscapeOutput ?>><span class="fides-cx-btn__label">Issuer website <span aria-hidden="true">↗</span></span><span class="fides-ds-visually-hidden"> (opens in a new tab)</span></a>
      <?php endif; ?>
      <?php if ($update_url !== '') : ?>
        <a class="fides-cx-btn fides-cx-btn--outline fides-cx-edit" href="<?php echo esc_url($update_url); ?>" data-cx-edit><?php echo self::ICON_EDIT; // phpcs:ignore WordPress.Security.EscapeOutput ?><span>Edit</span><span class="fides-ds-visually-hidden"> this listing</span></a>
      <?php endif; ?>
      <div class="fides-cx-actionsrow__end">
        <?php if (has_action('fides_assistant_enqueue_headless') !== false) : ?>
          <button type="button" class="fides-cx-btn fides-cx-btn--primary fides-cx-ask" data-cx-ask-fides="record" data-cx-ask-prefill="<?php echo esc_attr(sprintf(Fides_Issuer_Design::translated('What is %s and which credentials does it issue?'), $name)); ?>" data-cx-ask-placeholder="<?php echo esc_attr(Fides_Issuer_Design::translated('Ask anything about issuers…')); ?>"><span>Ask FIDES</span><span class="fides-ds-visually-hidden"> about this issuer</span></button>
        <?php endif; ?>
        <?php echo self::likes_html($id, $likes, $page_url); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        <?php echo self::share_html($page_url); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      </div>
    </div>

    <nav class="fides-cx-tabs" aria-label="On this page" data-cx-tabs>
      <ul>
        <?php $first = true; foreach ($sections as $anchor => $label) : ?>
          <li><a href="#<?php echo esc_attr($anchor); ?>"<?php echo $first ? ' aria-current="true"' : ''; ?>><?php echo esc_html($label); ?></a></li>
        <?php $first = false; endforeach; ?>
      </ul>
    </nav>

    <div class="fides-cx-detail__body">
      <section class="fides-cx-section" id="overview" aria-labelledby="overview-title">
        <h2 class="fides-cx-h2" id="overview-title"><?php echo esc_html(Fides_Issuer_Design::translated('Overview')); ?></h2>
        <div class="fides-cx-about fides-issuer-overview">
          <div class="fides-cx-about__text">
            <?php if ($description) : ?>
              <div class="fides-cx-desc fides-cx-desc--full" data-cx-desc>
                <div class="fides-cx-desc__body fides-ds-prose" id="fides-cx-desc-body"><?php echo self::paragraphs_html($description); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
                <button type="button" class="fides-cx-desc__toggle" aria-controls="fides-cx-desc-body" aria-expanded="false" data-cx-desc-toggle hidden><span data-cx-desc-more>Show more</span><span data-cx-desc-less hidden>Show less</span></button>
              </div>
            <?php else : ?>
              <p class="fides-cx-muted">No description provided yet.</p>
            <?php endif; ?>
          </div>
          <?php echo self::issuer_details_panel($item, $environment); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        </div>
      </section>

      <?php echo self::credentials_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>

      <?php if (Fides_Issuer_Design::learn_links()) : ?>
      <aside class="fides-cx-learn fides-cx-learn--inline fides-issuer-learn" aria-labelledby="fides-cx-learn-title">
        <h3 class="fides-cx-learn__title" id="fides-cx-learn-title"><?php echo esc_html(Fides_Issuer_Design::translated('Learn more')); ?></h3>
        <ul class="fides-cx-learn__list">
          <?php foreach (Fides_Issuer_Design::learn_links() as $link) : ?>
            <li><a class="fides-cx-learn__link" href="<?php echo esc_url($link[1]); ?>"><?php echo esc_html($link[0]); ?></a></li>
          <?php endforeach; ?>
        </ul>
      </aside>
      <?php endif; ?>

      <?php echo self::use_cases_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      <?php echo self::wallets_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      <?php echo self::rps_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      <?php echo self::specifications_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>

      <?php $updated = Fides_Issuer_Design::updated_date($item); ?>
      <?php if ($updated !== '') : ?>
        <p class="fides-cx-updated"><span><?php echo esc_html(Fides_Issuer_Design::translated('Last updated')); ?></span> <time datetime="<?php echo esc_attr(gmdate('Y-m-d', Fides_Issuer_Design::updated_ts($item))); ?>" data-no-translation><?php echo esc_html($updated); ?></time></p>
      <?php endif; ?>
    </div>
    <?php echo class_exists('Fides_DS_Glossary') ? Fides_DS_Glossary::templates() : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </div>
</div>
        <?php
        return (string) ob_get_clean();
    }

    /** Field label with an (i) when the vocabulary has a definition for this key. */
    private static function term(string $label, string $key): string {
        if (! class_exists('Fides_DS_Glossary')) {
            return esc_html($label);
        }
        $entry = Fides_Issuer_Design::vocabulary_entry_for($key);
        $info  = self::info_html($label, $key, $entry);
        return $info === '' ? esc_html($label) : '<span class="fides-cx-termhead"><span>' . esc_html($label) . '</span>' . $info . '</span>';
    }

    /** The small (i) button alone. Empty when the entry has no description. */
    private static function info_html(string $label, string $key, array $entry): string {
        if (! $entry || strpos(Fides_DS_Glossary::term($label, $key, $entry), '<button') !== 0) {
            return '';
        }
        $name = 'Definition of ' . (strlen($label) > 1 && ctype_upper($label[1]) ? $label : lcfirst($label));
        return self::info_button(Fides_DS_Glossary::template_id($key), $name);
    }

    private static function format_term(string $label): string {
        $keys = array(
            'SD-JWT VC' => 'SD-JWT-VC',
            'mDoc'      => 'mDL/mDoc',
            'JWT VC'    => 'JWT-VC',
            'AnonCreds' => 'AnonCreds',
        );
        $key = $keys[ $label ] ?? $label;
        return Fides_Issuer_Design::term_html($key, $label);
    }

    public static function info_button(string $template_id, string $name): string {
        return '<button type="button" class="fides-cx-info" data-fides-ds-term="' . esc_attr($template_id) . '" aria-haspopup="dialog" aria-label="' . esc_attr($name) . '">'
            . '<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><circle cx="8" cy="8" r="6.5" fill="none" stroke="currentColor" stroke-width="1.3"/><path d="M8 7v4.2M8 4.6v.1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg></button>';
    }

    private static function issuer_details_panel(array $item, string $environment): string {
        $protocol = Fides_Issuer_Design::protocol_label($item);
        $protocol_key = $protocol === 'OpenID4VCI' ? 'OpenID4VCI' : (string) ($item['issuanceProtocol'] ?? '');
        $context = trim((string) ($item['projectContext'] ?? ''));
        $rows = array(
            'Environment'       => $environment !== '' ? esc_html($environment) : esc_html(self::NOT_PROVIDED),
            'Issuance protocol' => $protocol !== '' ? Fides_Issuer_Design::term_html($protocol_key, $protocol) : esc_html(self::NOT_PROVIDED),
            'Project context'   => $context !== '' ? esc_html($context) : esc_html(self::NOT_PROVIDED),
        );
        $html = '<div class="fides-cx-spec fides-issuer-details-panel"><h3 class="fides-cx-spec__title" id="issuer-details-title">Issuer details</h3><dl class="fides-cx-spec__rows">';
        foreach ($rows as $label => $value) {
            $dt = $label === 'Issuance protocol' ? self::term('Issuance protocol', 'issuanceProtocol') : esc_html($label);
            $html .= '<div class="fides-cx-spec__row"><dt>' . $dt . '</dt><dd>' . $value . '</dd></div>';
        }
        return $html . '</dl></div>';
    }

    private static function credentials_html(array $item): string {
        $groups = Fides_Issuer_Design::credential_groups($item);
        usort(
            $groups,
            static function (array $left, array $right): int {
                return (int) empty($left['linked']) <=> (int) empty($right['linked']);
            }
        );
        $rows = array();
        foreach ($groups as $group) {
            $identifiers = array();
            foreach ($group['identifiers'] as $identifier) {
                $value = trim((string) ($identifier['value'] ?? ''));
                if ($value === '' || strcasecmp($value, (string) $group['name']) === 0) {
                    continue;
                }
                $identifiers[] = array(
                    'label' => (string) ($identifier['label'] ?? ''),
                    'value' => $value,
                );
            }
            $rows[] = array(
                'name'        => (string) $group['name'],
                'url'         => (string) $group['url'],
                'meta'        => '',
                'identifiers' => $identifiers,
                'image'       => '',
                'icon'  => ! empty($group['linked'])
                    ? self::subject_type_icon((string) ($group['subjectType'] ?? ''))
                    : self::unlinked_reference_icon(),
                'id'    => (string) ($group['key'] ?? ''),
                'likes' => ! empty($group['linked']) ? 'credential' : '',
            );
        }
        $rows = self::with_likes($rows);
        $empty = 'No credential types are available for this issuer.';
        if (! $groups && trim((string) ($item['metadataFetchError'] ?? '')) !== '') {
            $empty .= ' The issuer metadata could not be loaded.';
        }
        return self::relation_section(
            'credentials',
            Fides_Issuer_Design::translated('Credentials issued'),
            $rows,
            'No credential types are linked yet.',
            false,
            $empty
        );
    }

    private static function use_cases_html(array $item): string {
        $rows = array();
        foreach (Fides_Issuer_Design::use_cases_for($item) as $case) {
            $image = '';
            if (class_exists('Fides_DS_Gallery')) {
                $image = Fides_DS_Gallery::http_url((string) ($case['imageUrl'] ?? ''));
            }
            $rows[] = array(
                'name'  => trim((string) ($case['title'] ?? $case['id'] ?? '')),
                'url'   => Fides_Issuer_Design::use_case_url((string) ($case['id'] ?? '')),
                'meta'  => trim((string) ($case['organizationName'] ?? '')),
                'image' => $image,
                'id'    => (string) ($case['id'] ?? ''),
                'likes' => 'usecase',
            );
        }
        return self::relation_section('use-cases', Fides_Issuer_Design::translated('Use cases'), self::with_likes($rows), 'No use cases linked yet.', true);
    }

    private static function wallets_html(array $item): string {
        $rows = array();
        foreach (Fides_Issuer_Design::supported_wallets_for($item) as $wallet) {
            $rows[] = array(
                'name'  => (string) $wallet['name'],
                'url'   => (string) $wallet['url'],
                'meta'  => '',
                'image' => (string) $wallet['logo'],
                'id'    => (string) ($wallet['id'] ?? ''),
                'likes' => ! empty($wallet['found']) ? 'wallet' : '',
            );
        }
        $rows = self::with_likes($rows);
        return self::relation_section(
            'supported-wallets',
            Fides_Issuer_Design::translated('Supported wallets'),
            $rows,
            'No supported wallets listed yet.',
            true,
            '',
            $rows ? 'Wallets listed on this issuer record. A missing reference is not evidence that a wallet is unsupported.' : ''
        );
    }

    private static function rps_html(array $item): string {
        $rows = array();
        foreach (Fides_Issuer_Design::relying_parties_for($item) as $rp) {
            $provider = is_array($rp['provider'] ?? null) ? $rp['provider'] : array();
            $rows[]   = array(
                'name'  => trim((string) ($rp['name'] ?? $rp['displayName'] ?? $rp['id'] ?? '')),
                'url'   => Fides_Issuer_Design::rp_url((string) ($rp['id'] ?? '')),
                'meta'  => trim((string) ($provider['name'] ?? '')),
                'image' => Fides_Issuer_Design::http_url_public((string) ($rp['logo'] ?? $provider['logo'] ?? '')),
                'id'    => (string) ($rp['id'] ?? ''),
                'likes' => 'rp',
            );
        }
        $rows = self::with_likes($rows);
        return self::relation_section(
            'relying-parties',
            Fides_Issuer_Design::translated('Relying parties'),
            $rows,
            'No relying parties share a catalog-linked credential type with this issuer.',
            true,
            '',
            $rows ? 'These relying parties list credential types also offered by this issuer. This does not establish a direct integration.' : ''
        );
    }

    /**
     * Attach catalog like counts to linked relation rows, as on use-case ecosystem cards.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private static function with_likes(array $rows): array {
        $by_type = array();
        foreach ($rows as $row) {
            $type = (string) ($row['likes'] ?? '');
            $id   = trim((string) ($row['id'] ?? ''));
            if ($type !== '' && $id !== '' && (string) ($row['url'] ?? '') !== '') {
                $by_type[ $type ][] = $id;
            }
        }
        $counts = array();
        foreach ($by_type as $type => $ids) {
            $counts[ $type ] = self::like_counts($type, $ids);
        }
        foreach ($rows as $index => $row) {
            $type = (string) ($row['likes'] ?? '');
            $id   = trim((string) ($row['id'] ?? ''));
            if ($type !== '' && $id !== '' && (string) ($row['url'] ?? '') !== '') {
                $rows[ $index ]['like_count'] = (int) ($counts[ $type ][ $id ] ?? 0);
            }
        }
        return $rows;
    }

    /**
     * @param list<string> $ids
     * @return array<string, int>
     */
    private static function like_counts(string $type, array $ids): array {
        $ids = array_values(array_unique(array_filter(array_map('strval', $ids))));
        $out = array();
        if ($type === 'credential' && class_exists('Fides_Credential_Design')) {
            if (method_exists('Fides_Credential_Design', 'prime_likes')) {
                Fides_Credential_Design::prime_likes($ids);
            }
            foreach ($ids as $id) {
                $out[ $id ] = method_exists('Fides_Credential_Design', 'like_count')
                    ? (int) Fides_Credential_Design::like_count($id)
                    : (int) (Fides_Credential_Design::likes($id)['count'] ?? 0);
            }
            return $out;
        }
        if ($type === 'usecase' && class_exists('Fides_Use_Case_Design')) {
            if (method_exists('Fides_Use_Case_Design', 'prime_likes')) {
                Fides_Use_Case_Design::prime_likes($ids);
            }
            foreach ($ids as $id) {
                $out[ $id ] = (int) Fides_Use_Case_Design::like_count($id);
            }
            return $out;
        }
        if ($type === 'wallet' && class_exists('Fides_Wallet_Design') && method_exists('Fides_Wallet_Design', 'likes')) {
            foreach ($ids as $id) {
                $out[ $id ] = (int) Fides_Wallet_Design::likes($id);
            }
            return $out;
        }
        if (class_exists('Fides_Catalog_Ratings') && method_exists('Fides_Catalog_Ratings', 'like_counts_for_ids')) {
            $counts = Fides_Catalog_Ratings::like_counts_for_ids($type, $ids);
            foreach ($ids as $id) {
                $out[ $id ] = (int) ($counts[ $id ] ?? 0);
            }
        }
        return $out;
    }

    /**
     * Relation cards in the same fides-cx-wallets / fides-relation-card pattern as the other catalogs.
     *
     * @param list<array{name:string,url:string,meta:string,image:string,icon?:string,like_count?:int}> $rows
     */
    private static function relation_section(
        string $id,
        string $title,
        array $rows,
        string $empty,
        bool $media = false,
        string $empty_override = '',
        string $lede = ''
    ): string {
        $count = count($rows);
        if ($count === 0) {
            return '<section class="fides-cx-section" id="' . esc_attr($id) . '" aria-labelledby="' . esc_attr($id) . '-title">'
                . '<h2 class="fides-cx-h2" id="' . esc_attr($id) . '-title">' . esc_html($title) . '</h2>'
                . '<p class="fides-cx-wallets-empty">' . esc_html($empty_override !== '' ? $empty_override : $empty) . '</p></section>';
        }

        $html  = '<section class="fides-cx-section" id="' . esc_attr($id) . '" aria-labelledby="' . esc_attr($id) . '-title">'
            . '<h2 class="fides-cx-h2 fides-cx-h2--sub" id="' . esc_attr($id) . '-title"><span>' . esc_html($title) . '</span>'
            . ' <span aria-hidden="true">·</span> <span data-no-translation>' . esc_html((string) $count) . '</span></h2>';
        if ($lede !== '') {
            $html .= '<p class="fides-cx-muted fides-cx-lede">' . esc_html($lede) . '</p>';
        }
        $html .= '<ul class="fides-cx-wallets" data-cx-wallets>';
        foreach ($rows as $row) {
            $html .= '<li>' . self::relation_card($row, $media) . '</li>';
        }
        $html .= '</ul>';
        if ($count > self::REL_PREVIEW) {
            $html .= '<button type="button" class="fides-cx-wallets-more" data-cx-wallets-more hidden aria-expanded="false">'
                . '<span data-cx-wallets-more-label>' . esc_html(Fides_Issuer_Design::translated('View all')) . '&nbsp;<span data-no-translation>' . esc_html((string) $count) . '</span>&nbsp;'
                . esc_html(function_exists('mb_strtolower') ? mb_strtolower($title) : strtolower($title)) . '&nbsp;<span aria-hidden="true">→</span></span>'
                . '<span data-cx-wallets-less-label hidden>' . esc_html(Fides_Issuer_Design::translated('View less')) . '</span></button>';
        }
        return $html . '</section>';
    }

    /**
     * Subtitle under the relation name. Credential rows pass docType and VCT;
     * other rows pass a single organisation or provider name.
     *
     * @param array<string, mixed> $row
     */
    private static function relation_provider_html(array $row): string {
        $identifiers = is_array($row['identifiers'] ?? null) ? $row['identifiers'] : array();
        if ($identifiers) {
            $plain = array();
            $bits  = array();
            foreach ($identifiers as $identifier) {
                if (! is_array($identifier)) {
                    continue;
                }
                $value = trim((string) ($identifier['value'] ?? ''));
                if ($value === '') {
                    continue;
                }
                $plain[] = $value;
                $bits[]  = '<span data-no-translation>' . esc_html($value) . '</span>';
            }
            if ($bits) {
                $html = '';
                foreach ($bits as $index => $bit) {
                    $html .= '<span class="fides-cx-wallet__provider" title="' . esc_attr($plain[ $index ]) . '">' . $bit . '</span>';
                }
                return $html;
            }
        }
        $meta = trim((string) ($row['meta'] ?? ''));
        return $meta !== '' ? '<span class="fides-cx-wallet__provider">' . esc_html($meta) . '</span>' : '';
    }

    /** @param array{name:string,url:string,meta:string,image:string,icon?:string,like_count?:int,identifiers?:list<array{label:string,value:string}>} $row */
    private static function relation_card(array $row, bool $media): string {
        $initial = $row['name'] !== '' ? mb_strtoupper(mb_substr($row['name'], 0, 1)) : '?';
        $icon    = trim((string) ($row['icon'] ?? ''));
        if ($icon !== '') {
            $mark       = $icon;
            $logo_class = str_contains($icon, 'fides-issuer-unlinked-icon')
                ? 'fides-cx-wallet__logo fides-issuer-unlinked-logo'
                : 'fides-cx-wallet__logo fides-issuer-subject-logo';
        } elseif ($media && $row['image'] !== '') {
            $mark = '<img src="' . esc_url($row['image']) . '" alt="" loading="lazy" decoding="async" data-cx-logo>'
                . '<span class="fides-cx-logo-fallback" aria-hidden="true" hidden>' . esc_html($initial) . '</span>';
            $logo_class = 'fides-cx-wallet__logo fides-cx-wallet__logo--media';
        } else {
            $mark       = '<span class="fides-cx-logo-fallback" aria-hidden="true">' . esc_html($initial) . '</span>';
            $logo_class = 'fides-cx-wallet__logo';
        }
        $unlinked_note = str_contains($icon, 'fides-issuer-unlinked-icon')
            ? '<span class="fides-ds-visually-hidden">No catalog reference</span>'
            : '';
        $provider = self::relation_provider_html($row);
        $inner = '<span class="' . esc_attr($logo_class) . '">' . $mark . '</span>'
            . '<span class="fides-cx-wallet__text"><span class="fides-cx-wallet__name fides-relation-card__title">' . esc_html($row['name']) . '</span>'
            . $provider
            . $unlinked_note
            . '</span>';
        if ($row['url'] !== '') {
            $like = array_key_exists('like_count', $row) && class_exists('Fides_CX_Shell')
                ? Fides_CX_Shell::relation_likes((int) $row['like_count'])
                : '';
            return '<a class="fides-cx-wallet fides-relation-card" href="' . esc_url($row['url']) . '">' . $inner
                . $like
                . '<span class="fides-cx-wallet__arrow fides-relation-card__arrow" aria-hidden="true">→</span></a>';
        }
        // Same plain card as use-case ecosystem items without a link: no arrow.
        return '<div class="fides-cx-wallet fides-relation-card fides-relation-card--plain">' . $inner . '</div>';
    }

    /** Same subject-type marks as the classic credential catalog cards. */
    private static function subject_type_icon(string $subject_type): string {
        $key = strtolower(trim($subject_type));
        $stroke = $key === 'organization' ? '2' : '1.9';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $stroke . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';
        if ($key === 'person') {
            $paths = '<circle cx="12" cy="8" r="4"></circle><path d="M6 20c0-3.3 2.7-6 6-6s6 2.7 6 6"></path>';
        } elseif ($key === 'organization') {
            $paths = '<rect width="16" height="20" x="4" y="2" rx="2" ry="2"></rect><path d="M9 22v-4h6v4"></path><path d="M8 6h.01"></path><path d="M16 6h.01"></path><path d="M12 6h.01"></path><path d="M12 10h.01"></path><path d="M12 14h.01"></path><path d="M16 10h.01"></path><path d="M16 14h.01"></path><path d="M8 10h.01"></path><path d="M8 14h.01"></path>';
        } elseif ($key === 'product') {
            $paths = '<path d="m12 3 8 4-8 4-8-4 8-4"></path><path d="m4 12 8 4 8-4"></path><path d="m4 17 8 4 8-4"></path>';
        } elseif ($key === 'dataset') {
            $paths = '<ellipse cx="12" cy="5" rx="8" ry="3"></ellipse><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"></path><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"></path>';
        } elseif ($key === 'software') {
            $paths = '<rect x="3" y="4" width="18" height="13" rx="2"></rect><path d="M8 20h8"></path><path d="M12 17v3"></path>';
        } else {
            $paths = '<path d="M14 3H8a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V9z"></path><path d="M14 3v6h6"></path><path d="M10 13h6"></path><path d="M10 17h6"></path>';
        }
        $label = $subject_type !== '' ? $subject_type : 'Document';
        return '<span class="fides-issuer-subject-icon" title="' . esc_attr($label) . '">' . $svg . $paths . '</svg></span>';
    }

    /** Muted mark for a credential configuration with no credential-catalog reference. */
    private static function unlinked_reference_icon(): string {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
            . '<path d="m18.84 12.25 1.72-1.71a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>'
            . '<path d="m5.17 11.75-1.71 1.71a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>'
            . '<line x1="8" x2="8" y1="2" y2="5"></line>'
            . '<line x1="2" x2="5" y1="8" y2="8"></line>'
            . '<line x1="16" x2="16" y1="19" y2="22"></line>'
            . '<line x1="19" x2="22" y1="16" y2="16"></line>'
            . '</svg>';
        return '<span class="fides-issuer-subject-icon fides-issuer-unlinked-icon" title="No catalog reference">' . $svg . '</span>';
    }

    private static function specifications_html(array $item): string {
        $html  = '<section class="fides-cx-section" id="specifications" aria-labelledby="specifications-title">';
        $html .= '<h2 class="fides-cx-h2" id="specifications-title">' . esc_html(Fides_Issuer_Design::translated('Specifications')) . '</h2>';
        $html .= '<div class="fides-cx-specs fides-issuer-specs">';
        $html .= self::endpoint_html($item);
        $html .= self::technical_html($item);
        $html .= '</div></section>';
        return $html;
    }

    private static function endpoint_html(array $item): string {
        $protocol = Fides_Issuer_Design::protocol_label($item);
        $protocol_key = $protocol === 'OpenID4VCI' ? 'OpenID4VCI' : (string) ($item['issuanceProtocol'] ?? '');
        $issuer_url = Fides_Issuer_Design::http_url_public((string) ($item['credentialIssuerUrl'] ?? ''));
        $meta       = Fides_Issuer_Design::http_url_public((string) ($item['oid4vciMetadataUrl'] ?? ''));
        $oid4vci    = strtolower(trim((string) ($item['issuanceProtocol'] ?? ''))) === 'oid4vci';
        $metadata   = $meta !== '' ? $meta : ($oid4vci ? $issuer_url : '');
        $website    = Fides_Issuer_Design::website_url($item);
        $rows = array(
            'Issuance protocol' => $protocol !== '' ? Fides_Issuer_Design::term_html($protocol_key, $protocol) : esc_html(self::NOT_PROVIDED),
            'Issuer metadata'   => $metadata !== '' ? self::external_link(Fides_Issuer_Design::outbound_url($metadata), 'Open issuer metadata') : esc_html(self::NOT_PROVIDED),
            'Issuer website'    => $website !== '' ? self::external_link(Fides_Issuer_Design::outbound_url($website), 'Open issuer website') : esc_html(self::NOT_PROVIDED),
        );
        $html = '<div class="fides-cx-spec fides-issuer-spec"><h3 class="fides-cx-spec__title">Issuer endpoint</h3><dl class="fides-cx-spec__rows">';
        foreach ($rows as $label => $value) {
            $dt = $label === 'Issuance protocol' ? self::term('Issuance protocol', 'issuanceProtocol') : esc_html($label);
            $html .= '<div class="fides-cx-spec__row"><dt>' . $dt . '</dt><dd>' . $value . '</dd></div>';
        }
        return $html . '</dl></div>';
    }

    private static function technical_html(array $item): string {
        $formats = Fides_Issuer_Design::issuer_format_labels($item);
        $algs    = Fides_Issuer_Design::issuer_signing_algorithm_labels($item);
        $proofs  = Fides_Issuer_Design::issuer_proof_types($item);
        $format_html = array();
        foreach ($formats as $format) {
            $format_html[] = self::format_term($format);
        }
        $alg_html = array();
        foreach ($algs as $alg) {
            $alg_html[] = Fides_Issuer_Design::term_html($alg, $alg);
        }
        $rows = array(
            'VC format'          => $format_html ? implode(', ', $format_html) : esc_html(self::NOT_PROVIDED),
            'Signing algorithms' => $alg_html ? implode(', ', $alg_html) : esc_html(self::NOT_PROVIDED),
            'Proof types'        => $proofs ? esc_html(implode(', ', $proofs)) : esc_html(self::NOT_PROVIDED),
        );
        $html = '<div class="fides-cx-spec fides-issuer-spec"><h3 class="fides-cx-spec__title">Technical details</h3>';
        $html .= '<dl class="fides-cx-spec__rows">';
        foreach ($rows as $label => $value) {
            $dt = $label === 'VC format' ? self::term('VC format', 'credentialFormat') : ($label === 'Signing algorithms' ? self::term('Signing algorithms', 'signingAlgorithm') : esc_html($label));
            $html .= '<div class="fides-cx-spec__row"><dt>' . $dt . '</dt><dd>' . $value . '</dd></div>';
        }
        $html .= '</dl>';
        if (Fides_Issuer_Design::configuration_count($item) > 1) {
            $html .= '<p class="fides-cx-muted fides-issuer-spec__note">These values are combined from the configurations reported for this issuer. They do not mean every configuration supports every listed value.</p>';
        }
        return $html . '</div>';
    }

    private static function likes_html(string $id, array $likes, string $page_url): string {
        $n     = (int) ($likes['count'] ?? 0);
        $count = '<span class="fides-cx-likes__count"><span aria-hidden="true" data-cx-like-star>☆</span> <span data-no-translation data-cx-like-count>'
            . esc_html((string) $n) . '</span> <span data-cx-like-word>' . ($n === 1 ? 'like' : 'likes') . '</span></span>';
        $html  = '<div class="fides-cx-likes" data-cx-like="' . esc_attr($id) . '" data-cx-like-type="issuer">';
        if (is_user_logged_in()) {
            $mine = ! empty($likes['mine']);
            $html .= '<button type="button" class="fides-cx-like" aria-pressed="' . ($mine ? 'true' : 'false') . '" data-cx-like-toggle'
                . ' data-api="' . esc_url(rest_url('fides-catalog/v1/')) . '" data-nonce="' . esc_attr(wp_create_nonce('wp_rest')) . '">'
                . $count . '<span class="fides-ds-visually-hidden"> Like this issuer</span></button>';
        } else {
            $html .= $count . '<a class="fides-cx-likes__note" href="' . esc_url(Fides_Issuer_Design::like_login_url($page_url)) . '">Sign in to like</a>';
        }
        $html .= '<template data-cx-like-parts><span data-part="one">like</span><span data-part="many">likes</span>'
            . '<span data-part="error">Your like could not be saved. Please try again.</span></template>'
            . '<p class="fides-cx-likes__status fides-ds-visually-hidden" role="status" data-cx-like-status></p></div>';
        return $html;
    }

    private static function share_html(string $page_url): string {
        $shared = add_query_arg(array('utm_source' => 'linkedin', 'utm_medium' => 'social', 'utm_campaign' => 'issuer_share'), $page_url);
        $li     = 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($shared);
        return '<div class="fides-cx-share" data-cx-share>'
            . '<button type="button" class="fides-cx-share__btn" aria-haspopup="menu" aria-expanded="false" aria-controls="fides-cx-share-menu" data-cx-share-url="' . esc_url($page_url) . '">'
            . self::ICON_SHARE
            . '<span class="fides-ds-visually-hidden">Share</span></button>'
            . '<div class="fides-cx-share__menu" id="fides-cx-share-menu" role="menu" hidden>'
            . '<p class="fides-cx-share__title">Share this issuer</p>'
            . '<a class="fides-cx-share__option" role="menuitem" href="' . esc_url($li) . '" target="_blank" rel="noopener noreferrer">' . self::ICON_LINKEDIN . '<span>Share on LinkedIn</span></a>'
            . '<button type="button" class="fides-cx-share__option" role="menuitem" data-cx-share-copy data-cx-share-copy-label="Copy link">' . self::ICON_LINK . '<span data-cx-share-copy-text>Copy link</span></button>'
            . '</div></div>';
    }

    private static function external_link(string $url, string $text): string {
        return '<a href="' . esc_url($url) . '" rel="noopener" target="_blank">'
            . esc_html($text) . '<span aria-hidden="true"> ↗</span><span class="fides-ds-visually-hidden"> (opens in a new tab)</span></a>';
    }

    /** @return list<string> */
    private static function paragraphs(string $text): array {
        $text = trim(str_replace("\r\n", "\n", $text));
        return $text === '' ? array() : array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/', $text))));
    }

    /** @param list<string> $paragraphs */
    private static function paragraphs_html(array $paragraphs): string {
        $html = '';
        foreach ($paragraphs as $paragraph) {
            $html .= '<p>' . nl2br(esc_html($paragraph), false) . '</p>';
        }
        return $html;
    }
}
