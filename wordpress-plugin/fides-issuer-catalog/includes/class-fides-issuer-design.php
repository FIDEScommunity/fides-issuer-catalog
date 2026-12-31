<?php
/**
 * Shared data, labels, relations and access rules for the issuer design
 * pilot (overview rows and [fides_issuer_detail]).
 *
 * Every rule mirrors the existing listing so a visitor sees the same facts:
 *  - filters, search and sorts: assets/issuer-catalog.js;
 *  - relying parties: countRpsForIssuer() on matching credential catalog ids;
 *  - use cases: reverse index from links.issuers[].refId;
 *  - edit access: userCanEditCatalogItem() in assets/lib/fides-catalog-ui.js.
 * Missing source fields stay missing. Technical details are issuer-level
 * values combined from the reported configurations.
 *
 * @package fides-issuer-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Fides_Issuer_Design {

    public const STYLE_HANDLE  = 'fides-issuer-design';
    public const SCRIPT_HANDLE = 'fides-issuer-design';
    public const PAGE_SIZE     = 30;
    public const PAGE_PARAM    = 'catalog_page';
    public const DETAIL_PATH   = '/issuer/';
    public const CATALOG_REPOSITORY = 'https://github.com/FIDEScommunity/fides-issuer-catalog';

    public const SORTS = array(
        'rating'          => 'Likes',
        'lastUpdated'     => 'Last updated',
        'az'              => 'A-Z',
        'credentialTypes' => 'Credential types',
        'relyingParties'  => 'Relying parties',
    );

    /**
     * Filter groups. URL keys keep the classic deep-link names where they exist
     * (theme, sector, country, issuers).
     */
    public const GROUPS = array(
        'added'            => array('label' => 'Added last 30 days', 'kind' => 'flags', 'quick' => true),
        'updated'          => array('label' => 'Updated last 30 days', 'kind' => 'flags', 'quick' => true),
        'usedbyrps'        => array('label' => 'Used by relying parties', 'kind' => 'flags', 'quick' => true),
        'environment'      => array('label' => 'Environment', 'kind' => 'list', 'vocab' => 'environment'),
        'organization'     => array('label' => 'Issuer organization', 'kind' => 'list', 'vocab' => 'organization'),
        'country'          => array('label' => 'Country', 'kind' => 'list', 'vocab' => 'country'),
        'sector'           => array('label' => 'Sector', 'kind' => 'list', 'vocab' => 'sector'),
        'theme'            => array('label' => 'Theme', 'kind' => 'list', 'vocab' => 'credentialTheme'),
        'vcformat'         => array('label' => 'VC Format', 'kind' => 'list', 'vocab' => 'credentialFormat'),
        'credential'       => array('label' => 'Credential Type', 'kind' => 'list', 'vocab' => 'credentialType'),
        'signingalgorithm' => array('label' => 'Signing Algorithm', 'kind' => 'list', 'vocab' => 'signingAlgorithm'),
    );

    private const OPTION_LABELS = array(
        'added'       => array('30' => 'Added last 30 days'),
        'updated'     => array('30' => 'Updated last 30 days'),
        'usedbyrps'   => array('yes' => 'Used by relying parties'),
        'environment' => array('test' => 'Test', 'production' => 'Production'),
    );

    private const LEARN_LINKS = array(
        array('The issuer', '/learn/topics/ecosystem-roles/the-issuer/'),
        array('Issuing credentials for wallets', '/learn/topics/for-businesses/issuing-credentials-for-wallets/'),
        array('How credentials connect issuers, wallets and services', '/learn/topics/the-big-picture/how-credentials-connect/'),
        array('How do wallets and services work together?', '/learn/topics/the-big-picture/formats-and-protocols/'),
    );

    public const FORMAT_LABELS = array(
        'sd_jwt_vc'          => 'SD-JWT VC',
        'mdoc'               => 'mDoc',
        'jwt_vc'             => 'JWT VC',
        'vcdm_1_1'           => 'VCDM 1.1',
        'vcdm_2_0'           => 'VCDM 2.0',
        'anoncreds'          => 'AnonCreds',
        'idemix'             => 'Idemix',
        'apple_wallet_pass'  => 'Apple Wallet Pass',
        'google_wallet_pass' => 'Google Wallet Pass',
        'acdc'               => 'ACDC',
        'dc+sd-jwt'          => 'SD-JWT VC',
        'mso_mdoc'           => 'mDoc',
        'jwt_vc_json'        => 'JWT VC',
        'ldp_vc'             => 'JSON-LD VC',
    );

    public const SECTOR_LABELS = array(
        'public_sector' => 'Public Sector',
        'finance'       => 'Finance',
        'trade'         => 'Trade',
        'supply_chain'  => 'Supply Chain',
        'manufacturing' => 'Manufacturing',
        'energy'        => 'Energy',
        'agriculture'   => 'Agriculture',
        'food'          => 'Food',
        'retail'        => 'Retail',
        'healthcare'    => 'Healthcare',
        'education'     => 'Education',
        'construction'  => 'Construction',
        'mobility'      => 'Mobility',
        'digital'       => 'Digital',
    );

    public const THEME_LABELS = array(
        'person_identity'           => 'Person identity',
        'organizational_identity'   => 'Organizational identity',
        'payments'                  => 'Payments',
        'compliance_reporting'      => 'Compliance & reporting',
        'trade_documents'           => 'Trade documents',
        'education'                 => 'Education',
        'digital_product_passports' => 'Digital product passports',
        'dataspaces'                => 'Data spaces',
        'agentic_ai'                => 'Agentic AI',
    );

    private const COSE_ALGS = array(
        '-257' => 'RS256',
        '-258' => 'RS384',
        '-259' => 'RS512',
        '-7'   => 'ES256',
        '-8'   => 'EdDSA',
        '-9'   => 'ES512',
        '-35'  => 'ES384',
        '-36'  => 'ES512',
        '-37'  => 'PS256',
        '-38'  => 'PS384',
        '-39'  => 'PS512',
        '-19'  => 'Ed25519',
        '-46'  => 'Ed448',
        '-47'  => 'ES256K',
    );

    private const OVERVIEW_TITLE = 'Issuers';
    private const OVERVIEW_DESCRIPTION = 'Explore organizations and services that issue verifiable credentials, from test environments to production services.';

    /** @var array<string, array<string, mixed>>|null */
    private static $vocabulary = null;
    /** @var list<array<string, mixed>>|null */
    private static ?array $items = null;
    /** @var array<string, list<string>>|null */
    private static ?array $org_sectors = null;
    /** @var array<string, string>|null */
    private static ?array $org_countries = null;
    /** @var array<string, list<string>>|null */
    private static ?array $cred_themes = null;
    /** @var array<string, string>|null */
    private static ?array $cred_aliases = null;
    /** @var array<string, array<string, mixed>>|null */
    private static ?array $credentials = null;
    /** @var list<array<string, mixed>>|null */
    private static ?array $rps = null;
    /** @var array<string, list<array<string, mixed>>>|null */
    private static ?array $use_cases = null;
    /** @var array<string, array<string, mixed>>|null */
    private static ?array $wallets = null;
    /** @var array<string, array{count:int, mine:bool}> */
    private static array $likes = array();
    private static ?string $pilot_detail_base = null;
    private static ?int $detail_page_id = null;
    private static ?string $listing_url = null;

    public static function bootstrap(): void {
        add_action('wp_enqueue_scripts', array(__CLASS__, 'register_assets'), 24);
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue_for_current_post'), 25);
        add_action('template_redirect', array(__CLASS__, 'redirect_to_detail_route'), 5);
        add_action('template_redirect', array(__CLASS__, 'redirect_to_preferred_detail_url'), 6);
        add_action('template_redirect', array(__CLASS__, 'prepare_canonical'), 20);
        add_filter('get_canonical_url', array(__CLASS__, 'filter_canonical_url'), 20, 2);
        add_filter('wpseo_frontend_presenters', array(__CLASS__, 'filter_yoast_presenters'), 20);
        add_filter('document_title_parts', array(__CLASS__, 'filter_title_parts'), 20);
        add_filter('pre_get_document_title', array(__CLASS__, 'filter_document_title'), 30);
        add_filter('wp_robots', array(__CLASS__, 'filter_robots'), 20);
        add_filter('wpseo_robots_array', array(__CLASS__, 'filter_yoast_robots'), 20);
        add_filter('wp_sitemaps_posts_query_args', array(__CLASS__, 'filter_sitemap_query'), 20, 2);
        add_filter('wpseo_exclude_from_sitemap_by_post_ids', array(__CLASS__, 'filter_yoast_sitemap_exclusions'), 20);
        add_filter('fides_catalog_seo_description_for', array(__CLASS__, 'filter_seo_description'), 20, 3);
        add_action('wp_head', array(__CLASS__, 'render_share_meta'), 99);
        add_action('wp_head', array(__CLASS__, 'render_og_locale'), 100);
        // Yoast prints no rel=canonical when its robots are noindex. The catalog
        // still names the record or overview URL, without a second canonical.
        add_action('wp_head', array(__CLASS__, 'render_canonical'), 1);
        add_action('wp_head', array(__CLASS__, 'render_record_jsonld'), 30);
        foreach (array(
            'wpseo_title'               => 'filter_document_title',
            'wpseo_canonical'           => 'filter_yoast_canonical',
            'wpseo_metadesc'            => 'filter_yoast_description',
            'wpseo_opengraph_desc'      => 'filter_yoast_description',
            'wpseo_twitter_description' => 'filter_yoast_description',
            'wpseo_opengraph_title'     => 'filter_yoast_og_title',
            'wpseo_twitter_title'       => 'filter_yoast_og_title',
            'wpseo_opengraph_url'       => 'filter_yoast_canonical',
            'wpseo_twitter_url'         => 'filter_yoast_canonical',
            'wpseo_schema_webpage'      => 'filter_yoast_schema_webpage',
            'wpseo_schema_breadcrumb'   => 'filter_yoast_schema_breadcrumb',
        ) as $hook => $method) {
            add_filter($hook, array(__CLASS__, $method), 100);
        }
        add_filter('wpseo_opengraph_url', array(__CLASS__, 'filter_yoast_canonical'), 999);
        add_filter('wpseo_twitter_url', array(__CLASS__, 'filter_yoast_canonical'), 999);
    }

    /**
     * Dutch interface text. TranslatePress covers strings already in its dictionary; these catalog labels are
     * printed from PHP and stay English unless this map supplies them.
     */
    private const NL = array(
        'Overview'           => 'Overzicht',
        'Credentials issued' => 'Uitgegeven credentials',
        'Use cases'          => 'Usecases',
        'Supported wallets'  => 'Ondersteunde wallets',
        'Relying parties'    => 'Vertrouwende partijen',
        'Specifications'     => 'Specificaties',
        'Learn more'         => 'Meer informatie',
        'Last updated'       => 'Laatst bijgewerkt',
        'View all'           => 'Alles bekijken',
        'View less'          => 'Minder tonen',
        'Issuers'            => 'Uitgevers',
        'Issuer catalog'     => 'Uitgeverscatalogus',
        'Issuer not found'   => 'Uitgever niet gevonden',
    );

    public static function flush_cache(): void {
        self::$items             = null;
        self::$org_sectors       = null;
        self::$org_countries     = null;
        self::$cred_themes       = null;
        self::$cred_aliases      = null;
        self::$credentials       = null;
        self::$rps               = null;
        self::$use_cases         = null;
        self::$wallets           = null;
        self::$likes             = array();
        self::$pilot_detail_base = null;
        self::$detail_page_id    = null;
        self::$listing_url       = null;
    }

    public static function available(): bool {
        return class_exists('Fides_DS_Detail_Top') && class_exists('Fides_DS_Gallery') && class_exists('Fides_CX_Shell');
    }

    public static function register_assets(): void {
        $css = plugin_dir_path(dirname(__FILE__)) . 'assets/issuer-design.css';
        $js  = plugin_dir_path(dirname(__FILE__)) . 'assets/issuer-design.js';
        if (class_exists('Fides_CX_Shell')) {
            Fides_CX_Shell::register();
        }
        $style_deps  = wp_style_is('fides-cx-shell', 'registered') ? array('fides-cx-shell') : array();
        $script_deps = wp_script_is('fides-cx-shell', 'registered') ? array('fides-cx-shell') : array();
        wp_register_style(
            self::STYLE_HANDLE,
            plugin_dir_url(dirname(__FILE__)) . 'assets/issuer-design.css',
            $style_deps,
            file_exists($css) ? (string) filemtime($css) : FIDES_ISSUER_CATALOG_VERSION
        );
        wp_register_script(
            self::SCRIPT_HANDLE,
            plugin_dir_url(dirname(__FILE__)) . 'assets/issuer-design.js',
            $script_deps,
            file_exists($js) ? (string) filemtime($js) : FIDES_ISSUER_CATALOG_VERSION,
            true
        );
    }

    public static function enqueue_for_current_post(): void {
        if (! is_singular()) {
            return;
        }
        $post = get_post();
        if ($post instanceof WP_Post && self::is_pilot_content((string) $post->post_content)) {
            self::enqueue();
        }
    }

    public static function is_pilot_content(string $content): bool {
        return has_shortcode($content, 'fides_issuer_detail')
            || (has_shortcode($content, 'fides_issuer_catalog') && strpos($content, 'design="pilot"') !== false);
    }

    public static function enqueue(): void {
        if (! wp_style_is(self::STYLE_HANDLE, 'registered')) {
            self::register_assets();
        }
        wp_enqueue_style('fides-design-system');
        wp_enqueue_script('fides-design-system');
        if (class_exists('Fides_CX_Shell')) {
            Fides_CX_Shell::enqueue();
        }
        wp_enqueue_style(self::STYLE_HANDLE);
        wp_enqueue_script(self::SCRIPT_HANDLE);
    }

    /** True when the page is shown in Dutch (TranslatePress switches the locale on /nl/). */
    public static function is_dutch(): bool {
        foreach (array(function_exists('determine_locale') ? (string) determine_locale() : '', (string) get_locale()) as $locale) {
            if ($locale !== '' && stripos($locale, 'nl') === 0) {
                return true;
            }
        }
        return false;
    }

    public static function translated(string $text, string $source = ''): string {
        $key = $source !== '' ? $source : $text;
        if (self::is_dutch() && isset(self::NL[ $key ])) {
            return self::NL[ $key ];
        }
        if (self::is_dutch() && isset(self::NL[ $text ])) {
            return self::NL[ $text ];
        }
        return class_exists('Fides_CX_Shell') ? Fides_CX_Shell::translated($text, $source) : $text;
    }

    public static function render_og_locale(): void {
        if (defined('WPSEO_VERSION') || self::routed_record() === null) {
            return;
        }
        $locale = (string) get_locale();
        if (preg_match('/^[a-z]{2,3}_[A-Z]{2}$/', $locale)) {
            echo '<meta property="og:locale" content="' . esc_attr($locale) . "\" />\n";
        }
    }

    private static function on_detail_route(): bool {
        return self::is_detail_route() && is_page() && (int) get_queried_object_id() === self::detail_page_id();
    }

    /** An unknown record, or the record page opened without a record. */
    private static function is_empty_record_view(): bool {
        $page     = self::detail_page_id();
        $template = $page > 0 && is_page() && (int) get_queried_object_id() === $page;
        return ($template || self::on_detail_route()) && self::routed_record() === null;
    }

    /**
     * Yoast prints its own robots tag. An empty record view must not be indexed.
     *
     * @param mixed $robots
     * @return mixed
     */
    public static function filter_yoast_robots($robots) {
        if (is_array($robots) && self::is_empty_record_view()) {
            $robots['index'] = 'noindex';
        }
        return $robots;
    }

    /**
     * The record page only renders through /issuer/{id}/, so it stays out of the page sitemap.
     *
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    public static function filter_sitemap_query($args, $post_type) {
        $page = $post_type === 'page' ? self::detail_page_id() : 0;
        if ($page > 0) {
            $args['post__not_in'] = array_merge((array) ($args['post__not_in'] ?? array()), array($page));
        }
        return $args;
    }

    /**
     * @param mixed $ids
     * @return list<int>
     */
    public static function filter_yoast_sitemap_exclusions($ids): array {
        $ids  = is_array($ids) ? $ids : array();
        $page = self::detail_page_id();
        return $page > 0 ? array_merge($ids, array($page)) : $ids;
    }

    private static function on_overview_page(): bool {
        if (! is_singular()) {
            return false;
        }
        $post = get_post();
        return $post instanceof WP_Post
            && has_shortcode((string) $post->post_content, 'fides_issuer_catalog')
            && strpos((string) $post->post_content, 'design="pilot"') !== false;
    }

    /** Number of pages of the unfiltered overview; 0 when the catalog data is not available. */
    private static function last_overview_page(): int {
        return (int) ceil(count(self::filter_items(self::items(), self::requested_state())) / self::PAGE_SIZE);
    }

    private static function overview_url(): string {
        $post = get_post();
        return $post instanceof WP_Post ? (string) get_permalink($post) : '';
    }

    private static function overview_document_title(): string {
        $blog = trim((string) get_bloginfo('name'));
        return self::OVERVIEW_TITLE . ($blog !== '' ? ' - ' . $blog : '');
    }

    public static function meta_description(array $item): string {
        $raw = preg_replace('/\s+/', ' ', wp_strip_all_tags(self::description($item)));
        $raw = trim((string) $raw);
        if ($raw === '') {
            $raw = (string) ($item['displayName'] ?? '');
        }
        return mb_strlen($raw) > 160 ? rtrim(mb_substr($raw, 0, 157)) . '…' : $raw;
    }

    private static function core_prints_detail(): bool {
        if (! function_exists('fides_catalog_ssr_enabled') || ! fides_catalog_ssr_enabled() || ! class_exists('Fides_Catalog_Registry')) {
            return false;
        }
        $detected = Fides_Catalog_Registry::detect_current_detail_request();
        return is_array($detected) && ($detected['type'] ?? '') === 'issuer';
    }

    private static function print_share_tags(string $title, string $description, string $url, string $type): void {
        echo "\n<!-- FIDES issuer catalog -->\n";
        if ($description !== '') {
            echo '<meta name="description" content="' . esc_attr($description) . "\" />\n";
            echo '<meta property="og:description" content="' . esc_attr($description) . "\" />\n";
            echo '<meta name="twitter:description" content="' . esc_attr($description) . "\" />\n";
        }
        echo '<meta property="og:type" content="' . esc_attr($type) . "\" />\n";
        echo '<meta property="og:title" content="' . esc_attr($title) . "\" />\n";
        echo '<meta name="twitter:title" content="' . esc_attr($title) . "\" />\n";
        echo '<meta name="twitter:card" content="summary" />' . "\n";
        if ($url !== '') {
            echo '<meta property="og:url" content="' . esc_url($url) . "\" />\n";
        }
        echo "<!-- /FIDES issuer catalog -->\n";
    }

    /** @return array<string, mixed>|null */
    private static function routed_record(): ?array {
        if (! self::on_detail_route()) {
            return null;
        }
        $id = self::requested_id();
        return $id !== '' ? self::find($id) : null;
    }

    public static function filter_canonical_url($canonical_url, $post = null) {
        unset($post);
        if (self::on_detail_route()) {
            $item = self::routed_record();
            return $item !== null ? self::detail_url((string) $item['id']) : '';
        }
        if (self::on_overview_page()) {
            $plain = self::overview_url();
            if ($plain === '') {
                return $canonical_url;
            }
            return class_exists('Fides_CX_Shell') ? Fides_CX_Shell::overview_canonical_url($plain, self::PAGE_PARAM, self::last_overview_page()) : $plain;
        }
        return $canonical_url;
    }

    /** @param array<string, string> $parts */
    public static function filter_title_parts($parts) {
        if (! is_array($parts)) {
            return $parts;
        }
        if (self::on_overview_page()) {
            $parts['title'] = self::OVERVIEW_TITLE;
            return $parts;
        }
        if (! self::on_detail_route()) {
            return $parts;
        }
        $item           = self::routed_record();
        $parts['title'] = $item !== null
            ? (string) $item['displayName'] . ' - ' . self::translated('Issuers', 'Issuer catalog')
            : self::translated('Issuer not found');
        return $parts;
    }

    public static function filter_document_title($title) {
        if (self::on_overview_page()) {
            return self::overview_document_title();
        }
        if (! self::on_detail_route() || ! is_string($title) || $title === '') {
            return $title;
        }
        $item = self::routed_record();
        if ($item === null) {
            return $title;
        }
        $sep   = apply_filters('document_title_separator', '-');
        $parts = array((string) $item['displayName'], self::translated('Issuers', 'Issuer catalog'));
        $blog  = trim((string) get_bloginfo('name'));
        if ($blog !== '') {
            $parts[] = $blog;
        }
        return implode(' ' . $sep . ' ', $parts);
    }

    public static function filter_yoast_canonical($url) {
        return (string) self::filter_canonical_url($url);
    }

    public static function filter_yoast_description($desc) {
        if (self::on_detail_route()) {
            $item = self::routed_record();
            if ($item === null) {
                return $desc;
            }
            $built = self::meta_description($item);
            return $built !== '' ? $built : $desc;
        }
        return self::on_overview_page() ? self::OVERVIEW_DESCRIPTION : $desc;
    }

    public static function filter_yoast_og_title($title) {
        if (self::on_detail_route()) {
            $item = self::routed_record();
            return $item !== null ? (string) $item['displayName'] : $title;
        }
        return self::on_overview_page() ? self::OVERVIEW_TITLE : $title;
    }

    /**
     * Yoast describes the WordPress template page. Point the WebPage node at the
     * issuer record or the plain overview, and keep one graph.
     *
     * @param mixed $data
     * @return mixed
     */
    public static function filter_yoast_schema_webpage($data) {
        if (! is_array($data)) {
            return $data;
        }
        $seo = self::seo_page();
        if ($seo === null) {
            return $data;
        }
        $url = $seo['url'];
        if (isset($data['@id'])) {
            $data['@id'] = $url . '#webpage';
        }
        $data['url']  = $url;
        $data['name'] = $seo['name'];
        if ($seo['description'] !== '') {
            $data['description'] = $seo['description'];
        } else {
            unset($data['description']);
        }
        unset($data['primaryImageOfPage'], $data['image'], $data['thumbnailUrl']);
        if (isset($data['breadcrumb']) && is_array($data['breadcrumb'])) {
            $data['breadcrumb']['@id'] = $url . '#breadcrumb';
        }
        if ($seo['record']) {
            $data['@type']      = 'ItemPage';
            $data['mainEntity'] = array('@id' => $url . '#entity');
        }
        if (isset($data['potentialAction']) && is_array($data['potentialAction'])) {
            foreach ($data['potentialAction'] as $i => $action) {
                if (! is_array($action) || ! isset($action['target'])) {
                    continue;
                }
                $data['potentialAction'][ $i ]['target'] = is_array($action['target']) ? array($url) : $url;
            }
        }
        return $data;
    }

    /**
     * The last Yoast crumb is the template page. Replace it with the record or overview.
     *
     * @param mixed $data
     * @return mixed
     */
    public static function filter_yoast_schema_breadcrumb($data) {
        if (! is_array($data)) {
            return $data;
        }
        $seo = self::seo_page();
        if ($seo === null) {
            return $data;
        }
        $data['@id'] = $seo['url'] . '#breadcrumb';
        if (! empty($data['itemListElement']) && is_array($data['itemListElement'])) {
            $last = count($data['itemListElement']) - 1;
            if (is_array($data['itemListElement'][ $last ])) {
                $data['itemListElement'][ $last ]['name'] = $seo['name'];
                unset($data['itemListElement'][ $last ]['item']);
            }
        }
        return $data;
    }

    /**
     * Canonical URL for the current overview or known record. Empty when this
     * request is not one of those pages, or the record is unknown.
     */
    private static function seo_canonical_url(): string {
        $seo = self::seo_page();
        return $seo !== null ? $seo['url'] : '';
    }

    /**
     * @return array{url:string,name:string,description:string,record:bool}|null
     */
    private static function seo_page(): ?array {
        if (self::on_detail_route()) {
            $item = self::routed_record();
            if ($item === null) {
                return null;
            }
            return array(
                'url'         => self::detail_url((string) $item['id']),
                'name'        => (string) $item['displayName'],
                'description' => self::meta_description($item),
                'record'      => true,
            );
        }
        if (self::on_overview_page()) {
            $plain = self::overview_url();
            if ($plain === '') {
                return null;
            }
            $url = class_exists('Fides_CX_Shell') ? Fides_CX_Shell::overview_canonical_url($plain, self::PAGE_PARAM, self::last_overview_page()) : $plain;
            return array(
                'url'         => $url,
                'name'        => self::OVERVIEW_TITLE,
                'description' => self::OVERVIEW_DESCRIPTION,
                'record'      => false,
            );
        }
        return null;
    }

    /** Keep one canonical owner: WordPress core when Yoast is absent, this plugin when Yoast is present. */
    public static function prepare_canonical(): void {
        if (! defined('WPSEO_VERSION') || self::seo_canonical_url() === '') {
            return;
        }
        remove_action('wp_head', 'rel_canonical');
    }

    /**
     * Yoast drops its canonical presenter output on noindex. The catalog prints the URL itself.
     *
     * @param mixed $presenters
     * @return mixed
     */
    public static function filter_yoast_presenters($presenters) {
        if (! is_array($presenters) || self::seo_canonical_url() === '') {
            return $presenters;
        }
        return array_values(array_filter($presenters, static function ($presenter) {
            return ! is_object($presenter) || ! is_a($presenter, 'Yoast\\WP\\SEO\\Presenters\\Canonical_Presenter');
        }));
    }

    /** One canonical for the overview or a known record when Yoast owns the head. */
    public static function render_canonical(): void {
        if (! defined('WPSEO_VERSION')) {
            return;
        }
        $url = self::seo_canonical_url();
        if ($url === '') {
            return;
        }
        echo '<link rel="canonical" href="' . esc_url($url) . "\" />\n";
    }

    /**
     * Organization JSON-LD for a known issuer when the shared SEO core did not
     * already print it. Yoast keeps the WebPage graph; this node is the record.
     */
    public static function render_record_jsonld(): void {
        if (! self::on_detail_route() || self::core_prints_detail()) {
            return;
        }
        $item = self::routed_record();
        if ($item === null) {
            return;
        }
        $url  = self::detail_url((string) $item['id']);
        $org  = is_array($item['organization'] ?? null) ? $item['organization'] : array();
        $data = array(
            '@context'    => 'https://schema.org',
            '@type'       => 'Organization',
            '@id'         => $url . '#entity',
            'name'        => (string) $item['displayName'],
            'description' => self::meta_description($item),
            'url'         => $url,
            'mainEntityOfPage' => array('@type' => 'WebPage', '@id' => $url . '#webpage'),
        );
        $website = self::http_url_public((string) ($org['website'] ?? ''));
        if ($website !== '') {
            $data['sameAs'] = $website;
        }
        echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
    }

    public static function filter_seo_description($desc, $type = '', $item = array()) {
        if ($type !== 'issuer' || ! is_array($item)) {
            return $desc;
        }
        $built = self::meta_description($item);
        return $built !== '' ? $built : $desc;
    }

    public static function render_share_meta(): void {
        if (defined('WPSEO_VERSION')) {
            return;
        }
        if (self::on_detail_route()) {
            $item = self::routed_record();
            if ($item === null || self::core_prints_detail()) {
                return;
            }
            self::print_share_tags((string) $item['displayName'], self::meta_description($item), self::detail_url((string) $item['id']), 'article');
            return;
        }
        if (self::on_overview_page()) {
            $plain = self::overview_url();
            $url   = ($plain !== '' && class_exists('Fides_CX_Shell'))
                ? Fides_CX_Shell::overview_canonical_url($plain, self::PAGE_PARAM, self::last_overview_page())
                : $plain;
            self::print_share_tags(self::OVERVIEW_TITLE, self::OVERVIEW_DESCRIPTION, $url, 'website');
        }
    }

    /** @param array<string, bool|string> $robots */
    public static function filter_robots($robots) {
        if (! is_array($robots)) {
            return $robots;
        }
        if (self::is_empty_record_view()) {
            $robots['noindex'] = true;
        }
        if (self::on_overview_page() && class_exists('Fides_CX_Shell')) {
            $robots = Fides_CX_Shell::robots_for_overview($robots, true);
        }
        return $robots;
    }

    // ---------- Data ----------

    /** @return list<array<string, mixed>> */
    public static function items(): array {
        if (self::$items !== null) {
            return self::$items;
        }
        $items = array();
        if (class_exists('Fides_Catalog_Source')) {
            $source = Fides_Catalog_Source::for('issuer');
            if ($source) {
                $items = $source->all();
            }
        }
        if (! $items) {
            $items = self::json_collection(plugin_dir_path(dirname(__FILE__)) . 'data/aggregated.json', 'issuers');
        }
        $items = apply_filters('fides_issuer_design_items', $items);
        self::$items = array_values(array_filter(is_array($items) ? $items : array(), static function ($item) {
            return is_array($item) && ! empty($item['id']) && is_string($item['id']) && ! empty($item['displayName']);
        }));
        return self::$items;
    }

    /** @return array<string, mixed>|null */
    public static function find(string $id): ?array {
        $id = trim(rawurldecode($id));
        if ($id === '') {
            return null;
        }
        foreach (self::items() as $item) {
            if ((string) $item['id'] === $id) {
                return $item;
            }
        }
        return null;
    }

    public static function description(array $item): string {
        return trim((string) ($item['description'] ?? ''));
    }

    public static function organization_name(array $item): string {
        $org = is_array($item['organization'] ?? null) ? $item['organization'] : array();
        return trim((string) ($org['name'] ?? ''));
    }

    public static function country_code(array $item): string {
        $org_id = trim((string) ($item['orgId'] ?? ''));
        if ($org_id !== '') {
            $from_org = self::org_countries()[ $org_id ] ?? '';
            if ($from_org !== '') {
                return $from_org;
            }
        }
        $org = is_array($item['organization'] ?? null) ? $item['organization'] : array();
        return self::normalize_country((string) ($org['country'] ?? ''));
    }

    public static function country_label(string $code): string {
        $code = self::normalize_country($code);
        if ($code === '') {
            return '';
        }
        if (class_exists('Locale') && method_exists('Locale', 'getDisplayRegion')) {
            $label = \Locale::getDisplayRegion('-' . $code, 'en');
            if (is_string($label) && $label !== '' && $label !== $code) {
                return $label;
            }
        }
        return $code;
    }

    public static function environment_code(array $item): string {
        $raw = strtolower(trim((string) ($item['environment'] ?? '')));
        return $raw === 'production' ? 'production' : ($raw !== '' ? 'test' : '');
    }

    public static function environment_label(array $item): string {
        $code = self::environment_code($item);
        return $code === 'production' ? 'Production' : ($code === 'test' ? 'Test' : '');
    }

    public static function protocol_label(array $item): string {
        $raw = strtolower(trim((string) ($item['issuanceProtocol'] ?? '')));
        if ($raw === 'oid4vci') {
            return 'OpenID4VCI';
        }
        if ($raw === 'other') {
            return 'Other';
        }
        return $raw !== '' ? (string) $item['issuanceProtocol'] : '';
    }

    public static function logo_url(array $item): string {
        foreach (array($item['logoUri'] ?? '', $item['logo'] ?? '') as $candidate) {
            $url = self::http_url((string) $candidate);
            if ($url !== '') {
                return $url;
            }
        }
        $org = is_array($item['organization'] ?? null) ? $item['organization'] : array();
        return self::http_url((string) ($org['logoUri'] ?? $org['logo'] ?? ''));
    }

    public static function website_url(array $item): string {
        return self::http_url((string) ($item['issuerWebsiteUrl'] ?? ''));
    }

    /** @return list<array<string, mixed>> */
    public static function configurations(array $item): array {
        $out = array();
        foreach ((array) ($item['credentialConfigurations'] ?? array()) as $config) {
            if (is_array($config)) {
                $out[] = $config;
            }
        }
        if ($out) {
            return $out;
        }
        foreach ((array) ($item['credentialRefs'] ?? array()) as $ref) {
            if (! is_array($ref) || empty($ref['id'])) {
                continue;
            }
            $out[] = array(
                'configurationId'      => (string) $ref['id'],
                'displayName'          => (string) ($ref['displayName'] ?? $ref['id']),
                'credentialCatalogRef' => array(
                    'id'          => (string) $ref['id'],
                    'displayName' => (string) ($ref['displayName'] ?? ''),
                ),
            );
        }
        return $out;
    }

    public static function configuration_count(array $item): int {
        return count(self::configurations($item));
    }

    /** Unique catalog-linked credential type ids. Configurations without a catalog match are not counted. */
    public static function unique_credential_type_ids(array $item): array {
        $ids = array();
        foreach (self::configurations($item) as $config) {
            $ref = is_array($config['credentialCatalogRef'] ?? null) ? (string) ($config['credentialCatalogRef']['id'] ?? '') : '';
            if ($ref === '' || self::credential_record($ref) === null) {
                continue;
            }
            $ids[ self::canonical_credential_id($ref) ] = true;
        }
        return array_keys($ids);
    }

    public static function unique_credential_type_count(array $item): int {
        return count(self::unique_credential_type_ids($item));
    }

    /**
     * Configurations grouped by catalog credential type, or by configuration when unlinked.
     *
     * @return list<array{key:string,name:string,url:string,linked:bool,subjectType:string,formats:list<string>,identifiers:list<array{label:string,value:string}>,configs:list<array<string,mixed>>}>
     */
    public static function credential_groups(array $item): array {
        $groups = array();
        foreach (self::configurations($item) as $index => $config) {
            $ref     = is_array($config['credentialCatalogRef'] ?? null) ? $config['credentialCatalogRef'] : array();
            $ref_id  = trim((string) ($ref['id'] ?? ''));
            $linked  = $ref_id !== '' && self::credential_record($ref_id) !== null;
            $canon   = $ref_id !== '' ? self::canonical_credential_id($ref_id) : '';
            $same_name = trim((string) ($config['displayName'] ?? $ref['displayName'] ?? ''));
            $key     = $linked
                ? $canon
                : ($same_name !== '' ? ('name:' . strtolower($same_name)) : ('config:' . (string) ($config['configurationId'] ?? $index)));
            if (! isset($groups[ $key ])) {
                $record = $linked ? self::credential_record($ref_id) : null;
                $name   = $record ? (string) ($record['displayName'] ?? '') : '';
                if ($name === '') {
                    $name = trim((string) ($ref['displayName'] ?? ''));
                }
                if ($name === '') {
                    $name = trim((string) ($config['displayName'] ?? $config['configurationId'] ?? 'Credential configuration'));
                }
                $groups[ $key ] = array(
                    'key'         => $key,
                    'name'        => $name,
                    'url'         => $linked ? self::credential_url($canon !== '' ? $canon : $ref_id) : '',
                    'linked'      => $linked,
                    'subjectType' => $record ? trim((string) ($record['subjectType'] ?? '')) : '',
                    'formats'     => array(),
                    'identifiers'=> array(),
                    'configs'     => array(),
                );
            }
            $format = self::format_label((string) ($config['vcFormat'] ?? $config['format'] ?? ''));
            if ($format !== '' && ! in_array($format, $groups[ $key ]['formats'], true)) {
                $groups[ $key ]['formats'][] = $format;
            }
            foreach (self::configuration_type_identifiers($config) as $identifier) {
                $id_key = $identifier['label'] . "\0" . $identifier['value'];
                $groups[ $key ]['identifiers'][ $id_key ] = $identifier;
            }
            $groups[ $key ]['configs'][] = $config;
        }
        foreach ($groups as $key => $group) {
            $groups[ $key ]['identifiers'] = array_values($group['identifiers']);
        }
        return array_values($groups);
    }

    /**
     * docType and VCT on one issuer configuration. The VC format stays in Specifications.
     *
     * @param array<string, mixed> $config
     * @return list<array{label:string, value:string}>
     */
    public static function configuration_type_identifiers(array $config): array {
        $rows = array();
        $doc  = trim((string) ($config['docType'] ?? ''));
        if ($doc !== '') {
            $rows[] = array('label' => 'docType', 'value' => $doc);
        }
        $vct = trim((string) ($config['vct'] ?? ''));
        if ($vct !== '') {
            $rows[] = array('label' => 'VCT', 'value' => $vct);
        }
        return $rows;
    }

    public static function format_label(string $code): string {
        $code = trim($code);
        if ($code === '') {
            return '';
        }
        return self::FORMAT_LABELS[ $code ] ?? $code;
    }

    public static function signing_algorithm_label($alg): string {
        if (is_int($alg) || is_float($alg)) {
            $key = (string) (int) $alg;
            return self::COSE_ALGS[ $key ] ?? ('COSE ' . $key);
        }
        $raw = trim((string) $alg);
        if ($raw === '') {
            return '';
        }
        if (preg_match('/^-?\d+$/', $raw)) {
            return self::COSE_ALGS[ $raw ] ?? ('COSE ' . $raw);
        }
        return $raw;
    }

    /** @return list<string> */
    public static function signing_algorithm_labels(array $config): array {
        $labels = array();
        foreach ((array) ($config['signingAlgorithms'] ?? array()) as $alg) {
            $label = self::signing_algorithm_label($alg);
            if ($label !== '') {
                $labels[ $label ] = true;
            }
        }
        $out = array_keys($labels);
        natcasesort($out);
        return array_values($out);
    }

    /** Unique VC format labels reported across this issuer's configurations. */
    public static function issuer_format_labels(array $item): array {
        $labels = array();
        foreach (self::configurations($item) as $config) {
            $label = self::format_label((string) ($config['vcFormat'] ?? $config['format'] ?? ''));
            if ($label !== '') {
                $labels[ $label ] = true;
            }
        }
        $out = array_keys($labels);
        natcasesort($out);
        return array_values($out);
    }

    /** Unique signing-algorithm labels reported across this issuer's configurations. */
    public static function issuer_signing_algorithm_labels(array $item): array {
        $labels = array();
        foreach (self::configurations($item) as $config) {
            foreach (self::signing_algorithm_labels($config) as $label) {
                $labels[ $label ] = true;
            }
        }
        $out = array_keys($labels);
        natcasesort($out);
        return array_values($out);
    }

    /** Unique proof types reported across this issuer's configurations. */
    public static function issuer_proof_types(array $item): array {
        $proofs = array();
        foreach (self::configurations($item) as $config) {
            foreach ((array) ($config['proofTypes'] ?? array()) as $proof) {
                $label = trim((string) $proof);
                if ($label !== '') {
                    $proofs[ $label ] = true;
                }
            }
        }
        $out = array_keys($proofs);
        natcasesort($out);
        return array_values($out);
    }

    /** @return list<string> */
    public static function group_values(array $item, string $group): array {
        switch ($group) {
            case 'added':
                return self::added_recently($item) ? array('30') : array();
            case 'updated':
                return self::updated_recently($item) ? array('30') : array();
            case 'usedbyrps':
                return self::relying_parties_for($item) ? array('yes') : array();
            case 'environment':
                $code = self::environment_code($item);
                return $code !== '' ? array($code) : array();
            case 'organization':
                $name = self::organization_name($item);
                return $name !== '' ? array($name) : array();
            case 'country':
                $code = self::country_code($item);
                return $code !== '' ? array($code) : array();
            case 'sector':
                $org = trim((string) ($item['orgId'] ?? ''));
                return $org !== '' ? (self::org_sectors()[ $org ] ?? array()) : array();
            case 'theme':
                return self::themes_for($item);
            case 'vcformat':
                $out = array();
                foreach (self::configurations($item) as $config) {
                    $code = trim((string) ($config['vcFormat'] ?? $config['format'] ?? ''));
                    if ($code !== '') {
                        $out[ $code ] = true;
                    }
                }
                return array_keys($out);
            case 'credential':
                $out = array();
                foreach (self::configurations($item) as $config) {
                    $ref = is_array($config['credentialCatalogRef'] ?? null) ? $config['credentialCatalogRef'] : array();
                    $name = trim((string) ($ref['displayName'] ?? ''));
                    if ($name !== '') {
                        $out[ $name ] = true;
                    }
                }
                return array_keys($out);
            case 'signingalgorithm':
                $out = array();
                foreach (self::configurations($item) as $config) {
                    foreach (self::signing_algorithm_labels($config) as $label) {
                        $out[ $label ] = true;
                    }
                }
                return array_keys($out);
        }
        return array();
    }

    public static function option_label(string $group, string $value): string {
        if (isset(self::OPTION_LABELS[ $group ][ $value ])) {
            return self::OPTION_LABELS[ $group ][ $value ];
        }
        if ($group === 'country') {
            return self::country_label($value) ?: $value;
        }
        if ($group === 'sector') {
            return self::SECTOR_LABELS[ $value ] ?? $value;
        }
        if ($group === 'theme') {
            return self::THEME_LABELS[ $value ] ?? $value;
        }
        if ($group === 'vcformat') {
            return self::format_label($value) ?: $value;
        }
        return $value;
    }

    public static function default_state(): array {
        return array(
            'q'       => '',
            'sort'    => 'rating',
            'view'    => 'grid',
            'page'    => 1,
            'ids'     => array(),
            'filters' => array_fill_keys(array_keys(self::GROUPS), array()),
        );
    }

    public static function requested_state(): array {
        $state = self::default_state();
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $get = wp_unslash($_GET);
        // phpcs:enable
        $state['q']    = isset($get['q']) && is_string($get['q']) ? trim($get['q']) : (isset($get['search']) && is_string($get['search']) ? trim($get['search']) : '');
        $sort          = isset($get['sort']) && is_string($get['sort']) ? $get['sort'] : '';
        $state['sort'] = isset(self::SORTS[ $sort ]) ? $sort : 'rating';
        $state['view'] = (isset($get['view']) && $get['view'] === 'list') ? 'list' : 'grid';
        $page          = isset($get[ self::PAGE_PARAM ]) && is_string($get[ self::PAGE_PARAM ]) ? (int) $get[ self::PAGE_PARAM ] : 1;
        $state['page'] = $page > 0 ? $page : 1;
        $ids           = isset($get['issuers']) && is_string($get['issuers']) ? $get['issuers'] : '';
        $state['ids']  = array_values(array_unique(array_filter(array_map('trim', explode(',', $ids)), 'strlen')));
        $aliases       = array(
            'credentialTheme'   => 'theme',
            'vcFormat'          => 'vcformat',
            'signingAlgorithm'  => 'signingalgorithm',
            'addedLast30Days'   => 'added',
            'updatedLast30Days' => 'updated',
            'usedByRPsOnly'     => 'usedbyrps',
        );
        foreach ($aliases as $from => $to) {
            if (isset($get[ $from ]) && ! isset($get[ $to ])) {
                $get[ $to ] = $get[ $from ];
            }
        }
        foreach (array_keys(self::GROUPS) as $group) {
            if (! isset($get[ $group ])) {
                continue;
            }
            $raw = is_array($get[ $group ]) ? $get[ $group ] : explode(',', (string) $get[ $group ]);
            $state['filters'][ $group ] = array_values(array_unique(array_filter(array_map(static function ($value) use ($group) {
                $value = is_string($value) ? trim($value) : '';
                if ($group === 'country') {
                    return self::normalize_country($value);
                }
                if ($group === 'environment') {
                    $value = strtolower($value);
                    return $value === 'production' ? 'production' : ($value !== '' ? 'test' : '');
                }
                if (in_array($group, array('added', 'updated'), true) && ($value === '1' || $value === 'true' || $value === 'yes')) {
                    return '30';
                }
                if ($group === 'usedbyrps' && ($value === '1' || $value === 'true' || $value === '30')) {
                    return 'yes';
                }
                return $value;
            }, $raw), static function ($value) {
                return $value !== '' && $value !== 'none';
            })));
        }
        return $state;
    }

    public static function query_args(array $state): array {
        $args = array();
        if ($state['q'] !== '') {
            $args['q'] = $state['q'];
        }
        foreach ($state['filters'] as $group => $values) {
            if ($values) {
                $args[ $group ] = implode(',', $values);
            }
        }
        if ($state['ids']) {
            $args['issuers'] = implode(',', $state['ids']);
        }
        if ($state['sort'] !== 'rating') {
            $args['sort'] = $state['sort'];
        }
        if ($state['view'] === 'list') {
            $args['view'] = 'list';
        }
        if ($state['page'] > 1) {
            $args[ self::PAGE_PARAM ] = $state['page'];
        }
        return $args;
    }

    public static function url_for(string $base, array $state): string {
        $args = self::query_args($state);
        return $args ? $base . '?' . str_replace('%2C', ',', http_build_query($args)) : $base;
    }

    public static function active_count(array $state): int {
        $count = $state['ids'] ? 1 : 0;
        foreach ($state['filters'] as $values) {
            $count += count($values);
        }
        return $count;
    }

    private static function matches_search(array $item, string $q): bool {
        if ($q === '') {
            return true;
        }
        $configs = self::configurations($item);
        $hay     = array(
            (string) ($item['displayName'] ?? ''),
            (string) ($item['id'] ?? ''),
            self::organization_name($item),
            (string) ($item['credentialIssuerUrl'] ?? ''),
            (string) ($item['issuerWebsiteUrl'] ?? ''),
            (string) ($item['issuanceProtocol'] ?? ''),
            self::protocol_label($item),
            self::description($item),
        );
        foreach ($configs as $config) {
            $hay[] = (string) ($config['displayName'] ?? '');
            $hay[] = (string) ($config['configurationId'] ?? '');
            $ref   = is_array($config['credentialCatalogRef'] ?? null) ? $config['credentialCatalogRef'] : array();
            $hay[] = (string) ($ref['displayName'] ?? '');
            $hay[] = (string) ($ref['id'] ?? '');
        }
        return mb_stripos(implode(' ', $hay), $q) !== false;
    }

    public static function matches(array $item, array $state, string $skip = ''): bool {
        if ($state['ids'] && ! in_array((string) $item['id'], $state['ids'], true)) {
            return false;
        }
        if (! self::matches_search($item, $state['q'])) {
            return false;
        }
        foreach ($state['filters'] as $group => $selected) {
            if (! $selected || $group === $skip) {
                continue;
            }
            $own = self::group_values($item, $group);
            if ((self::GROUPS[ $group ]['kind'] ?? 'list') === 'flags') {
                if (array_diff($selected, $own)) {
                    return false;
                }
            } elseif (! array_intersect($selected, $own)) {
                return false;
            }
        }
        return true;
    }

    public static function filter_items(array $items, array $state): array {
        return array_values(array_filter($items, static function ($item) use ($state) {
            return self::matches($item, $state);
        }));
    }

    public static function facets(array $items, array $state): array {
        $out = array();
        foreach (array_keys(self::GROUPS) as $group) {
            $all    = array();
            $counts = array();
            foreach ($items as $item) {
                $values = self::group_values($item, $group);
                foreach ($values as $value) {
                    $all[ $value ] = true;
                }
                if (! self::matches($item, $state, $group)) {
                    continue;
                }
                foreach ($values as $value) {
                    $counts[ $value ] = ($counts[ $value ] ?? 0) + 1;
                }
            }
            if (isset(self::OPTION_LABELS[ $group ])) {
                $all = array_fill_keys(array_keys(self::OPTION_LABELS[ $group ]), true);
            }
            $options = array();
            foreach (array_keys($all) as $value) {
                $options[] = array(
                    'value'  => (string) $value,
                    'label'  => self::option_label($group, (string) $value),
                    'count'  => (int) ($counts[ $value ] ?? 0),
                    'hidden' => empty($counts[ $value ]) && ! in_array((string) $value, $state['filters'][ $group ], true),
                );
            }
            usort($options, static function ($a, $b) {
                return strcasecmp($a['label'], $b['label']);
            });
            $out[ $group ] = $options;
        }
        return $out;
    }

    public static function sort_items(array $items, array $state): array {
        return self::sorted_catalog($items, $state['sort']);
    }

    private static function sorted_catalog(array $items, string $sort): array {
        self::prime_likes(array_map(static function ($item) {
            return (string) $item['id'];
        }, $items));
        usort($items, static function ($a, $b) use ($sort) {
            $name = strcasecmp((string) ($a['displayName'] ?? ''), (string) ($b['displayName'] ?? ''));
            if ($sort === 'rating') {
                $diff = self::like_count((string) $b['id']) - self::like_count((string) $a['id']);
                return $diff !== 0 ? $diff : $name;
            }
            if ($sort === 'az') {
                return $name;
            }
            if ($sort === 'lastUpdated') {
                $diff = self::updated_ts($b) - self::updated_ts($a);
                return $diff !== 0 ? $diff : $name;
            }
            if ($sort === 'credentialTypes') {
                $diff = self::unique_credential_type_count($b) - self::unique_credential_type_count($a);
                return $diff !== 0 ? $diff : $name;
            }
            if ($sort === 'relyingParties') {
                $diff = count(self::relying_parties_for($b)) - count(self::relying_parties_for($a));
                return $diff !== 0 ? $diff : $name;
            }
            return $name;
        });
        return $items;
    }

    public static function metrics(array $items): array {
        $types = array();
        $used  = 0;
        $added = 0;
        foreach ($items as $item) {
            foreach (self::unique_credential_type_ids($item) as $id) {
                $types[ $id ] = true;
            }
            if (self::relying_parties_for($item)) {
                $used++;
            }
            if (self::added_recently($item)) {
                $added++;
            }
        }
        return array(
            'total'   => count($items),
            'types'   => count($types),
            'rps'     => $used,
            'added'   => $added,
            'updated' => 0,
        );
    }

    public static function client_index(array $items, array $state): array {
        $base            = $state;
        $base['filters'] = array_fill_keys(array_keys(self::GROUPS), array());
        $kept            = array_values(array_filter($items, static function ($item) use ($base) {
            return self::matches($item, $base);
        }));
        $ranks = array();
        foreach (array_keys(self::SORTS) as $sort) {
            foreach (self::sorted_catalog($kept, $sort) as $pos => $item) {
                $ranks[ (string) $item['id'] ][ $sort ] = $pos;
            }
        }
        $rows = array();
        foreach ($kept as $item) {
            $id     = (string) $item['id'];
            $values = array();
            foreach (array_keys(self::GROUPS) as $group) {
                $values[ $group ] = self::group_values($item, $group);
            }
            $values['_'] = array(
                'id'    => $id,
                'logo'  => self::logo_url($item) !== '',
                'add'   => self::added_recently($item),
                'upd'   => self::updated_recently($item),
                'types' => self::unique_credential_type_ids($item),
                'rank'  => $ranks[ $id ],
            );
            $rows[] = $values;
        }
        return array(
            'kinds'    => array_map(static function ($def) {
                return $def['kind'];
            }, self::GROUPS),
            'q'        => $state['q'],
            'ids'      => (bool) $state['ids'],
            'pageSize' => self::PAGE_SIZE,
            'items'    => $rows,
        );
    }

    // ---------- Relations ----------

    /** @return list<array<string, mixed>> */
    public static function relying_parties_for(array $item): array {
        $cred_ids = array_fill_keys(self::unique_credential_type_ids($item), true);
        if (! $cred_ids) {
            return array();
        }
        $out = array();
        foreach (self::rp_items() as $rp) {
            foreach ((array) ($rp['acceptedCredentialRefs'] ?? array()) as $ref) {
                $ref_id = is_array($ref) ? trim((string) ($ref['credentialCatalogId'] ?? '')) : '';
                if ($ref_id !== '' && isset($cred_ids[ self::canonical_credential_id($ref_id) ])) {
                    $out[ (string) ($rp['id'] ?? '') ] = $rp;
                    break;
                }
            }
        }
        $list = array_values(array_filter($out, static function ($rp) {
            return ! empty($rp['id']);
        }));
        usort($list, static function ($a, $b) {
            return strcasecmp((string) ($a['name'] ?? $a['displayName'] ?? ''), (string) ($b['name'] ?? $b['displayName'] ?? ''));
        });
        return $list;
    }

    /** @return list<array<string, mixed>> */
    public static function use_cases_for(array $item): array {
        self::load_use_cases();
        return self::$use_cases[ (string) $item['id'] ] ?? array();
    }

    /** @return list<array{id:string,name:string,url:string,logo:string,found:bool}> */
    public static function supported_wallets_for(array $item): array {
        $out = array();
        foreach ((array) ($item['supportedWallets'] ?? array()) as $wallet) {
            if (! is_array($wallet)) {
                continue;
            }
            $id   = trim((string) ($wallet['id'] ?? ''));
            $name = trim((string) ($wallet['displayName'] ?? $wallet['name'] ?? $id));
            if ($id === '' && $name === '') {
                continue;
            }
            $record = $id !== '' ? self::wallet_record($id) : null;
            $out[]  = array(
                'id'    => $id,
                'name'  => $record ? (string) ($record['name'] ?? $name) : $name,
                'url'   => $record ? self::wallet_url($id) : '',
                'logo'  => $record ? self::http_url((string) ($record['logo'] ?? $record['logoUri'] ?? '')) : '',
                'found' => $record !== null,
            );
        }
        return $out;
    }

    public static function organization_url(array $item): string {
        $org = trim((string) ($item['orgId'] ?? ''));
        if (strpos($org, 'org:') !== 0 || ! class_exists('Fides_Organization_Design') || Fides_Organization_Design::find($org) === null) {
            return '';
        }
        $base = method_exists('Fides_Organization_Design', 'pilot_detail_base') ? Fides_Organization_Design::pilot_detail_base() : '';
        return Fides_Organization_Design::detail_url($org, $base);
    }

    public static function credential_url(string $id): string {
        if ($id === '') {
            return '';
        }
        if (class_exists('Fides_Credential_Design') && method_exists('Fides_Credential_Design', 'detail_url')) {
            return Fides_Credential_Design::detail_url($id);
        }
        $base = self::local_catalog_url('fides_issuer_catalog_credential_catalog_url', '/ecosystem-explorer/credential-catalog/');
        return $base === '' ? '' : add_query_arg('credential', rawurlencode($id), $base);
    }

    public static function rp_url(string $id): string {
        if ($id === '') {
            return '';
        }
        if (class_exists('Fides_RP_Design') && method_exists('Fides_RP_Design', 'detail_url')) {
            $cx = method_exists('Fides_RP_Design', 'pilot_detail_base') ? Fides_RP_Design::pilot_detail_base() : '';
            // The local RP CX detail page currently fatals; keep issuer links on a reachable catalog record.
            if ($cx !== '' && class_exists('Fides_RP_Detail_Page') && method_exists('Fides_Organization_Overview', 'logo_url')) {
                return Fides_RP_Design::detail_url($id, $cx);
            }
            if (method_exists('Fides_RP_Design', 'classic_catalog_url')) {
                return add_query_arg('rp', rawurlencode($id), Fides_RP_Design::classic_catalog_url());
            }
            return Fides_RP_Design::detail_url($id);
        }
        $base = self::local_catalog_url('fides_issuer_catalog_rp_catalog_url', '/ecosystem-explorer/relying-party-catalog/');
        return $base === '' ? '' : add_query_arg('rp', rawurlencode($id), $base);
    }

    public static function wallet_url(string $id): string {
        if ($id === '') {
            return '';
        }
        if (class_exists('Fides_Wallet_Design') && method_exists('Fides_Wallet_Design', 'detail_url')) {
            $base = method_exists('Fides_Wallet_Design', 'pilot_detail_base') ? Fides_Wallet_Design::pilot_detail_base() : '';
            return Fides_Wallet_Design::detail_url($id, $base);
        }
        return home_url('/wallet/' . rawurlencode($id) . '/');
    }

    public static function use_case_url(string $id): string {
        if ($id === '') {
            return '';
        }
        if (class_exists('Fides_Use_Case_Design') && method_exists('Fides_Use_Case_Design', 'detail_url')) {
            return Fides_Use_Case_Design::detail_url($id);
        }
        $base = self::local_catalog_url('fides_issuer_catalog_use_case_catalog_url', '/ecosystem-explorer/use-cases/');
        return $base === '' ? '' : add_query_arg('usecase', rawurlencode($id), $base);
    }

    public static function learn_links(): array {
        $out = array();
        foreach (self::LEARN_LINKS as $link) {
            $url = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url($link[1]) : home_url($link[1]);
            $id  = self::local_page_id($url);
            if ($id > 0) {
                $out[] = array(self::learn_page_title($id, $link[0]), $url);
            }
        }
        if (! $out) {
            // Sites without the Learn topic list still use the current Learn article when it is published.
            $url = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url('/learn/topics/ecosystem-roles/the-issuer/') : home_url('/learn/topics/ecosystem-roles/the-issuer/');
            $id  = self::local_page_id($url);
            if ($id > 0) {
                $out[] = array(self::learn_page_title($id, 'The issuer'), $url);
            }
        }
        return $out;
    }

    /** Post ID of a URL on this site, or 0 when there is no published destination. */
    private static function local_page_id(string $url): int {
        if ((string) wp_parse_url($url, PHP_URL_HOST) !== (string) wp_parse_url(home_url('/'), PHP_URL_HOST)) {
            return 0;
        }
        $id = url_to_postid($url);
        if ($id <= 0) {
            $path = (string) wp_parse_url($url, PHP_URL_PATH);
            $home = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
            if ($home !== '' && $home !== '/' && str_starts_with($path, untrailingslashit($home))) {
                $path = substr($path, strlen(untrailingslashit($home)));
            }
            $page = get_page_by_path(trim($path, '/'));
            $id   = $page instanceof WP_Post ? (int) $page->ID : 0;
        }
        return $id > 0 && get_post_status($id) === 'publish' ? $id : 0;
    }

    /** Listing of another catalog on this site: the saved URL if it exists here, else the standard page, else ''. */
    private static function local_catalog_url(string $option, string $path): string {
        foreach (array(trim((string) get_option($option, '')), home_url($path)) as $url) {
            if ($url !== '' && self::local_page_id($url) > 0) {
                return trailingslashit($url);
            }
        }
        return '';
    }

    /** Use the destination page title when available. */
    private static function learn_page_title(int $id, string $fallback): string {
        $title = trim(html_entity_decode(wp_strip_all_tags(get_the_title($id)), ENT_QUOTES, 'UTF-8'));
        return $title !== '' ? $title : $fallback;
    }

    public static function learn_url(): string {
        $links = self::learn_links();
        return $links ? $links[0][1] : '';
    }

    public static function submit_url(): string {
        $option = trim((string) get_option('fides_issuer_catalog_submit_form_url', ''));
        if ($option !== '') {
            return esc_url_raw($option);
        }
        $cached = (int) get_option('fides_issuer_catalog_submit_page_id', 0);
        if ($cached > 0 && get_post_status($cached) === 'publish') {
            return (string) get_permalink($cached);
        }
        $posts = get_posts(array(
            'post_type'        => 'page',
            'post_status'      => 'publish',
            'posts_per_page'   => 20,
            's'                => 'fides_issuer_submit_form',
            'suppress_filters' => true,
        ));
        foreach ($posts as $post) {
            if ($post instanceof WP_Post && has_shortcode((string) $post->post_content, 'fides_issuer_submit_form')) {
                update_option('fides_issuer_catalog_submit_page_id', (int) $post->ID, false);
                return (string) get_permalink($post);
            }
        }
        return home_url('/issuers-submit/');
    }

    public static function update_form_url(): string {
        return function_exists('fides_issuer_catalog_update_form_url')
            ? (string) fides_issuer_catalog_update_form_url()
            : home_url(FIDES_ISSUER_CATALOG_DEFAULT_UPDATE_FORM_PATH);
    }

    public static function organization_catalog_url(): string {
        $path = '/organizations/';
        return class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url($path) : home_url($path);
    }

    public static function form_url(string $url, string $shortcode = ''): string {
        unset($shortcode);
        return self::local_url($url);
    }

    public static function local_url(string $url): string {
        $url = trim($url);
        return ($url !== '' && $url[0] === '/' && strpos($url, '//') !== 0) ? home_url($url) : $url;
    }

    public static function analytics_attrs(array $item): string {
        if (! class_exists('Fides_CX_Shell')) {
            return '';
        }
        return Fides_CX_Shell::analytics_attrs(
            'issuer',
            trim((string) ($item['orgId'] ?? '')),
            self::organization_name($item),
            (string) ($item['id'] ?? ''),
            (string) ($item['displayName'] ?? '')
        );
    }

    public static function updated_ts(array $item): int {
        $raw = trim((string) ($item['updatedAt'] ?? ''));
        if ($raw === '') {
            return 0;
        }
        $ts = strtotime($raw);
        return $ts !== false ? (int) $ts : 0;
    }

    public static function updated_recently(array $item): bool {
        $ts = self::updated_ts($item);
        return $ts > 0 && $ts >= time() - 30 * DAY_IN_SECONDS;
    }

    public static function added_recently(array $item): bool {
        $raw = trim((string) ($item['firstSeenAt'] ?? ''));
        if ($raw === '') {
            return false;
        }
        $ts = strtotime($raw);
        return $ts !== false && $ts >= time() - 30 * DAY_IN_SECONDS;
    }

    public static function updated_date(array $item): string {
        $ts = self::updated_ts($item);
        if ($ts <= 0) {
            return '';
        }
        $month = (int) gmdate('n', $ts);
        $nl    = strpos((string) determine_locale(), 'nl') === 0;
        $names = $nl
            ? array('januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december')
            : array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
        return gmdate('j', $ts) . ' ' . $names[ $month - 1 ] . ' ' . gmdate('Y', $ts);
    }

    public static function like_count(string $id): int {
        return (int) (self::likes($id)['count'] ?? 0);
    }

    public static function prime_likes(array $ids): void {
        $missing = array();
        foreach ($ids as $id) {
            $id = (string) $id;
            if ($id !== '' && ! isset(self::$likes[ $id ])) {
                self::$likes[ $id ] = array('count' => 0, 'mine' => false);
                $missing[]          = $id;
            }
        }
        if (! $missing) {
            return;
        }
        foreach (array_chunk($missing, 50) as $chunk) {
            $request = new WP_REST_Request('GET', '/fides-catalog/v1/ratings/batch');
            $request->set_query_params(array('type' => 'issuer', 'ids' => implode(',', $chunk)));
            $response = rest_do_request($request);
            if ($response->is_error()) {
                continue;
            }
            $data = $response->get_data();
            foreach (is_array($data['results'] ?? null) ? $data['results'] : array() as $id => $row) {
                if (isset(self::$likes[ $id ]) && is_array($row)) {
                    $likes = isset($row['likes']) ? (int) $row['likes'] : (int) ($row['count'] ?? 0);
                    self::$likes[ $id ] = array('count' => max(0, $likes), 'mine' => (int) ($row['my_like'] ?? 0) > 0 || (int) ($row['my_rating'] ?? 0) > 0);
                }
            }
        }
    }

    public static function likes(string $id): array {
        self::prime_likes(array($id));
        return self::$likes[ $id ] ?? array('count' => 0, 'mine' => false);
    }

    public static function like_label(int $count): string {
        return $count <= 0 ? 'No likes yet' : ($count === 1 ? '1 like' : $count . ' likes');
    }

    public static function like_login_url(string $return_to): string {
        $options = get_option('universal_openid4vp_options', array());
        if (is_array($options) && ! empty($options['loginUrl'])) {
            return esc_url_raw(add_query_arg('return_to', $return_to, (string) $options['loginUrl']));
        }
        return wp_login_url($return_to);
    }

    // ---------- Routing ----------

    public static function requested_id(string $fallback = ''): string {
        $id = self::request_segment();
        if ($id === '' || strlen($id) > 240) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $query = isset($_GET['issuer']) ? trim(rawurldecode((string) wp_unslash($_GET['issuer']))) : '';
            return $query !== '' ? $query : trim($fallback);
        }
        return $id;
    }

    public static function request_segment(): string {
        $path = (string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '', PHP_URL_PATH);
        if (! preg_match('#(?:^|/)issuer/([^/]+)/?$#', $path, $m)) {
            return '';
        }
        return trim(rawurldecode($m[1]));
    }

    public static function detail_page_id(): int {
        if (self::$detail_page_id !== null) {
            return self::$detail_page_id;
        }
        $filtered = apply_filters('fides_issuer_detail_page_id', null);
        if (is_int($filtered)) {
            self::$detail_page_id = $filtered;
            return self::$detail_page_id;
        }
        self::pilot_detail_base();
        if (self::$detail_page_id === null) {
            self::$detail_page_id = 0;
        }
        return self::$detail_page_id;
    }

    public static function pilot_detail_base(): string {
        if (self::$pilot_detail_base !== null) {
            return self::$pilot_detail_base;
        }
        $filtered = apply_filters('fides_issuer_pilot_detail_base', null);
        if (is_string($filtered)) {
            self::$pilot_detail_base = $filtered;
            if (self::$detail_page_id === null) {
                self::$detail_page_id = $filtered !== '' ? (int) url_to_postid($filtered) : 0;
            }
            return self::$pilot_detail_base;
        }
        $cached = (int) get_option('fides_issuer_catalog_detail_page_id', 0);
        if ($cached > 0 && get_post_status($cached) === 'publish') {
            $post = get_post($cached);
            if ($post instanceof WP_Post && has_shortcode((string) $post->post_content, 'fides_issuer_detail')) {
                self::$detail_page_id    = $cached;
                self::$pilot_detail_base = (string) get_permalink($post);
                return self::$pilot_detail_base;
            }
        }
        self::$pilot_detail_base = '';
        self::$detail_page_id    = 0;
        $posts = get_posts(array(
            'post_type'        => 'page',
            'post_status'      => 'publish',
            'posts_per_page'   => 20,
            'meta_key'         => '_fides_design_pilot',
            'meta_value'       => '1',
            'suppress_filters' => true,
        ));
        foreach ($posts as $post) {
            if ($post instanceof WP_Post && has_shortcode((string) $post->post_content, 'fides_issuer_detail')) {
                self::$detail_page_id    = (int) $post->ID;
                self::$pilot_detail_base = (string) get_permalink($post);
                update_option('fides_issuer_catalog_detail_page_id', self::$detail_page_id, false);
                break;
            }
        }
        return self::$pilot_detail_base;
    }

    public static function is_detail_route(): bool {
        $path = (string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '', PHP_URL_PATH);
        return (bool) preg_match('#(^|/)issuer/[^/]+/?$#', $path);
    }

    /** Send a decoded issuer path to the encoded preferred URL so canonical, Open Graph and hreflang match. */
    public static function redirect_to_preferred_detail_url(): void {
        if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST) || is_feed()) {
            return;
        }
        if (! self::on_detail_route()) {
            return;
        }
        $item = self::routed_record();
        if ($item === null) {
            return;
        }
        $preferred = self::detail_url((string) $item['id']);
        $request   = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '';
        $req_path  = (string) wp_parse_url($request, PHP_URL_PATH);
        $pref_path = (string) wp_parse_url($preferred, PHP_URL_PATH);
        if ($req_path === '' || $pref_path === '' || $req_path === $pref_path) {
            return;
        }
        if (rawurldecode($req_path) !== rawurldecode($pref_path)) {
            return;
        }
        $query = (string) wp_parse_url($request, PHP_URL_QUERY);
        wp_safe_redirect($preferred . ($query !== '' ? '?' . $query : ''), 301);
        exit;
    }

    public static function redirect_to_detail_route(): void {
        if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST) || is_feed()) {
            return;
        }
        $post    = is_singular() ? get_post() : null;
        $content = $post instanceof WP_Post ? (string) $post->post_content : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (! isset($_GET['issuer']) && ! has_shortcode($content, 'fides_issuer_detail') && ! self::is_detail_route()) {
            return;
        }
        if (self::detail_page_id() === 0) {
            return;
        }
        $is_detail = $post instanceof WP_Post && (int) $post->ID === self::detail_page_id();
        $id        = self::requested_id();
        if ($is_detail && self::is_detail_route()) {
            $item = $id !== '' ? self::find($id) : null;
            if ($item === null) {
                status_header(404);
                nocache_headers();
                return;
            }
            return;
        }
        if ($content !== '' && (has_shortcode($content, 'fides_issuer_update_form') || has_shortcode($content, 'fides_issuer_submit_form'))) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $from_query = isset($_GET['issuer']);
        if (! $from_query) {
            $id = '';
        }
        if ($is_detail && $id === '' && preg_match('/\[fides_issuer_detail[^\]]*\bid="([^"]+)"/', $content, $m)) {
            $id = $m[1];
        }
        $item = $id !== '' ? self::find($id) : null;
        if ($item === null) {
            if ($from_query && $id !== '') {
                status_header(404);
                nocache_headers();
            }
            return;
        }
        wp_safe_redirect(self::detail_url((string) $item['id']), 301);
        exit;
    }

    public static function detail_url(string $id, string $detail_base = ''): string {
        unset($detail_base);
        $item = self::find($id);
        $canonical = is_array($item) ? (string) $item['id'] : $id;
        if (self::detail_page_id() > 0) {
            return home_url(self::DETAIL_PATH . rawurlencode($canonical) . '/');
        }
        return add_query_arg('issuer', rawurlencode($canonical), self::listing_url());
    }

    public static function listing_url(): string {
        if (self::$listing_url !== null) {
            return self::$listing_url;
        }
        $cached = (int) get_option('fides_issuer_catalog_overview_page_id', 0);
        if ($cached > 0 && get_post_status($cached) === 'publish') {
            $post = get_post($cached);
            if ($post instanceof WP_Post
                && has_shortcode((string) $post->post_content, 'fides_issuer_catalog')
                && strpos((string) $post->post_content, 'design="pilot"') !== false) {
                self::$listing_url = (string) get_permalink($post);
                return self::$listing_url;
            }
        }
        $posts = get_posts(array(
            'post_type'        => 'page',
            'post_status'      => 'publish',
            'posts_per_page'   => 40,
            's'                => 'fides_issuer_catalog',
            'suppress_filters' => true,
        ));
        foreach ($posts as $post) {
            if (! $post instanceof WP_Post) {
                continue;
            }
            $content = (string) $post->post_content;
            if (has_shortcode($content, 'fides_issuer_catalog') && strpos($content, 'design="pilot"') !== false) {
                update_option('fides_issuer_catalog_overview_page_id', (int) $post->ID, false);
                self::$listing_url = (string) get_permalink($post);
                return self::$listing_url;
            }
        }
        $path = '/ecosystem-explorer/issuer-catalog/';
        if (class_exists('Fides_Catalog_Registry') && method_exists('Fides_Catalog_Registry', 'get')) {
            $config = Fides_Catalog_Registry::get('issuer');
            if (is_array($config) && ! empty($config['pages']['main'])) {
                $path = (string) $config['pages']['main'];
            }
        }
        self::$listing_url = home_url($path);
        return self::$listing_url;
    }

    // ---------- Vocabulary / access ----------

    public static function vocabulary_entry_for(string $key): array {
        $entry = self::vocabulary()[ $key ] ?? null;
        return is_array($entry) ? $entry : array();
    }

    public static function vocabulary(): array {
        if (self::$vocabulary !== null) {
            return self::$vocabulary;
        }
        $path    = plugin_dir_path(dirname(__FILE__)) . 'assets/vocabulary.json';
        $decoded = file_exists($path) ? json_decode((string) file_get_contents($path), true) : null;
        $terms   = is_array($decoded) && isset($decoded['terms']) && is_array($decoded['terms']) ? $decoded['terms'] : array();
        self::$vocabulary = $terms;
        return self::$vocabulary;
    }

    public static function vocabulary_entry(string $raw): ?array {
        $raw   = trim($raw);
        $entry = $raw !== '' ? (self::vocabulary()[ $raw ] ?? null) : null;
        if (! is_array($entry) || trim((string) ($entry['description'] ?? '')) === '') {
            return null;
        }
        return array('key' => $raw, 'entry' => $entry);
    }

    public static function term_html(string $raw, string $label): string {
        $match = self::vocabulary_entry($raw);
        if ($match === null || ! class_exists('Fides_DS_Glossary')) {
            return esc_html($label);
        }
        return Fides_DS_Glossary::term($label, $match['key'], $match['entry']);
    }

    public static function is_pro(array $item): bool {
        $tier = strtolower(trim((string) ($item['catalogTier'] ?? '')));
        if ($tier !== '') {
            return $tier !== 'gratis' && $tier !== 'community';
        }
        $org = trim((string) ($item['orgId'] ?? ''));
        return $org !== '' && in_array($org, self::access_ids('proOrgIds'), true);
    }

    public static function can_edit(array $item): bool {
        $access = self::edit_access();
        if (empty($access['isLoggedIn']) && ! is_user_logged_in()) {
            return false;
        }
        if (! empty($access['isAdmin'])) {
            return true;
        }
        $org = trim((string) ($item['orgId'] ?? ''));
        if ($org === '' || ! self::is_pro($item)) {
            return true;
        }
        return in_array($org, self::access_ids('ownedOrgIds'), true);
    }

    public static function update_url(array $item): string {
        if (! is_user_logged_in() || ! self::can_edit($item)) {
            return '';
        }
        return add_query_arg('issuer', rawurlencode((string) $item['id']), self::update_form_url());
    }

    public static function contribute_band_html(string $add_url, string $update_url): string {
        unset($add_url, $update_url);
        return '';
    }

    // ---------- Internals ----------

    /** @return list<string> */
    private static function themes_for(array $item): array {
        $themes = array();
        foreach (self::configurations($item) as $config) {
            $ref = is_array($config['credentialCatalogRef'] ?? null) ? trim((string) ($config['credentialCatalogRef']['id'] ?? '')) : '';
            if ($ref === '') {
                continue;
            }
            foreach (self::cred_themes()[ $ref ] ?? self::cred_themes()[ self::canonical_credential_id($ref) ] ?? array() as $theme) {
                $themes[ $theme ] = true;
            }
        }
        return array_keys($themes);
    }

    private static function canonical_credential_id(string $ref): string {
        self::load_credentials();
        $ref = trim($ref);
        return self::$cred_aliases[ $ref ] ?? $ref;
    }

    /** @return array<string, mixed>|null */
    private static function credential_record(string $id): ?array {
        self::load_credentials();
        $canon = self::canonical_credential_id($id);
        return self::$credentials[ $canon ] ?? self::$credentials[ $id ] ?? null;
    }

    private static function load_credentials(): void {
        if (self::$credentials !== null) {
            return;
        }
        self::$credentials  = array();
        self::$cred_aliases = array();
        self::$cred_themes  = array();
        foreach (self::source_items('credential') as $cred) {
            $id = trim((string) ($cred['id'] ?? ''));
            if ($id === '') {
                continue;
            }
            self::$credentials[ $id ]  = $cred;
            self::$cred_aliases[ $id ] = $id;
            $ids = array($id);
            foreach ((array) ($cred['aliasIds'] ?? array()) as $alias) {
                if (is_string($alias) && $alias !== '') {
                    $ids[] = $alias;
                }
            }
            foreach ((array) ($cred['formats'] ?? array()) as $format) {
                if (is_array($format) && ! empty($format['credentialId']) && is_string($format['credentialId'])) {
                    $ids[] = $format['credentialId'];
                }
            }
            $themes = array();
            foreach ((array) ($cred['themes'] ?? array()) as $theme) {
                if (is_string($theme) && isset(self::THEME_LABELS[ $theme ])) {
                    $themes[] = $theme;
                }
            }
            foreach (array_unique($ids) as $resolvable) {
                self::$cred_aliases[ $resolvable ] = $id;
                self::$cred_themes[ $resolvable ]  = $themes;
            }
        }
    }

    /** @return array<string, list<string>> */
    private static function cred_themes(): array {
        self::load_credentials();
        return self::$cred_themes ?? array();
    }

    /** @return array<string, list<string>> */
    private static function org_sectors(): array {
        self::load_org_maps();
        return self::$org_sectors ?? array();
    }

    /** @return array<string, string> */
    private static function org_countries(): array {
        self::load_org_maps();
        return self::$org_countries ?? array();
    }

    private static function load_org_maps(): void {
        if (self::$org_sectors !== null) {
            return;
        }
        self::$org_sectors   = array();
        self::$org_countries = array();
        foreach (self::source_items('organization') as $org) {
            $id = trim((string) ($org['id'] ?? ''));
            if ($id === '') {
                continue;
            }
            $sectors = array();
            foreach ((array) ($org['sectors'] ?? array()) as $sector) {
                if (is_string($sector) && $sector !== '') {
                    $sectors[] = $sector;
                }
            }
            self::$org_sectors[ $id ]   = $sectors;
            self::$org_countries[ $id ] = self::normalize_country((string) ($org['country'] ?? ''));
        }
    }

    /** @return list<array<string, mixed>> */
    private static function rp_items(): array {
        if (self::$rps !== null) {
            return self::$rps;
        }
        self::$rps = self::source_items('rp');
        if (! self::$rps) {
            self::$rps = self::json_collection(plugin_dir_path(dirname(__FILE__)) . 'data/rp-aggregated.json', 'relyingParties');
        }
        return self::$rps;
    }

    private static function load_use_cases(): void {
        if (self::$use_cases !== null) {
            return;
        }
        self::$use_cases = array();
        foreach (self::source_items('usecase') as $use_case) {
            $id = trim((string) ($use_case['id'] ?? ''));
            if ($id === '') {
                continue;
            }
            foreach ((array) ($use_case['links']['issuers'] ?? array()) as $link) {
                $ref = is_array($link) ? trim((string) ($link['refId'] ?? '')) : '';
                if ($ref === '') {
                    continue;
                }
                self::$use_cases[ $ref ][ $id ] = $use_case;
            }
        }
        foreach (self::$use_cases as $key => $list) {
            $rows = array_values($list);
            usort($rows, static function ($a, $b) {
                return strcasecmp((string) ($a['title'] ?? $a['id'] ?? ''), (string) ($b['title'] ?? $b['id'] ?? ''));
            });
            self::$use_cases[ $key ] = $rows;
        }
    }

    /** @return array<string, mixed>|null */
    private static function wallet_record(string $id): ?array {
        if (self::$wallets === null) {
            self::$wallets = array();
            foreach (self::source_items('wallet') as $wallet) {
                $wid = trim((string) ($wallet['id'] ?? ''));
                if ($wid !== '') {
                    self::$wallets[ $wid ] = $wallet;
                }
            }
        }
        return self::$wallets[ $id ] ?? null;
    }

    /** @return list<array<string, mixed>> */
    private static function source_items(string $type): array {
        $items = array();
        if (class_exists('Fides_Catalog_Source')) {
            $source = Fides_Catalog_Source::for($type);
            if ($source) {
                $items = $source->all();
            }
        }
        $items = apply_filters('fides_issuer_design_related_items', $items, $type);
        return array_values(array_filter(is_array($items) ? $items : array(), 'is_array'));
    }

    /** @return list<array<string, mixed>> */
    private static function json_collection(string $path, string $key): array {
        if (! is_readable($path)) {
            return array();
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        $rows    = is_array($decoded) && isset($decoded[ $key ]) && is_array($decoded[ $key ]) ? $decoded[ $key ] : array();
        return array_values(array_filter($rows, 'is_array'));
    }

    private static function normalize_country(string $raw): string {
        $code = strtoupper(preg_replace('/[^a-z]/i', '', $raw) ?? '');
        return strlen($code) === 2 ? $code : '';
    }

    public static function http_url_public(string $url): string {
        return self::http_url($url);
    }

    /** Same outbound UTM contract as the connector and organization record pages. */
    public static function outbound_url(string $url): string {
        $url = self::http_url($url);
        if ($url === '' || ! apply_filters('fides_catalog_outbound_utm', true, 'issuer')) {
            return $url;
        }
        $parts = wp_parse_url($url);
        if (! is_array($parts) || empty($parts['host'])) {
            return $url;
        }
        $host = preg_replace('/^www\./', '', strtolower((string) $parts['host']));
        $own  = preg_replace('/^www\./', '', strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST)));
        if ($host === $own || $host === 'fides.community' || substr((string) $host, -16) === '.fides.community') {
            return $url;
        }
        parse_str((string) ($parts['query'] ?? ''), $query);
        if (array_key_exists('utm_source', $query)) {
            return $url;
        }
        return add_query_arg(array(
            'utm_source'   => 'fides.community',
            'utm_medium'   => 'referral',
            'utm_campaign' => 'issuer_catalog',
        ), $url);
    }

    private static function http_url(string $url): string {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (class_exists('Fides_DS_Gallery')) {
            return Fides_DS_Gallery::http_url($url);
        }
        return preg_match('#^https?://#i', $url) ? $url : '';
    }

    private static function edit_access(): array {
        if (class_exists('Fides_Catalog_Org_Tier')) {
            $access = Fides_Catalog_Org_Tier::edit_access_for_user(get_current_user_id());
            return is_array($access) ? $access : array();
        }
        return array(
            'isLoggedIn'  => is_user_logged_in(),
            'isAdmin'     => current_user_can('manage_options'),
            'ownedOrgIds' => array(),
            'proOrgIds'   => array(),
        );
    }

    /** @return list<string> */
    private static function access_ids(string $key): array {
        $ids = self::edit_access()[ $key ] ?? array();
        return is_array($ids) ? array_map('strval', $ids) : array();
    }
}
