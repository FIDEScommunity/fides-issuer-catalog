<?php
/**
 * Plugin Name: FIDES Issuer Catalog
 * Description: Searchable catalog of OID4VCI credential issuers. When the master fides_catalog_ssr_enabled flag (provided by FIDES Community Tools Tiles ≥ 1.6.3) is enabled, the plugin also emits a server-rendered listing fallback, per-deeplink SEO meta tags and an Organization JSON-LD payload so issuer detail URLs become indexable by search engines.
 * Version: 1.10.3
 * Author: FIDES Labs BV
 * License: Apache-2.0
 */

if (!defined('ABSPATH')) exit;

define('FIDES_ISSUER_CATALOG_VERSION', '1.10.3');
define('FIDES_ISSUER_CATALOG_DEFAULT_UPDATE_FORM_PATH', '/issuers-update/');

require_once plugin_dir_path(__FILE__) . 'includes/class-fides-issuer-catalog-ssr.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-fides-issuer-catalog-submission-adapter.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-fides-issuer-catalog-submission-forms.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-fides-issuer-design.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-fides-issuer-overview.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-fides-issuer-detail-page.php';
Fides_Issuer_Catalog_SSR::bootstrap();
Fides_Issuer_Catalog_Submission_Adapter::bootstrap();
Fides_Issuer_Catalog_Submission_Forms::bootstrap();
Fides_Issuer_Design::bootstrap();
Fides_Issuer_Detail_Page::bootstrap();

/**
 * Issuer overview, record and forms use the same 1440px frame and white content area as the wallet views.
 * The theme paints the body blue for its header and limits page content to its content width.
 */
function fides_issuer_catalog_is_issuer_view(string $content): bool {
    return (has_shortcode($content, 'fides_issuer_catalog') && strpos($content, 'design="pilot"') !== false)
        || has_shortcode($content, 'fides_issuer_detail')
        || has_shortcode($content, 'fides_issuer_submit_form')
        || has_shortcode($content, 'fides_issuer_update_form');
}

add_filter('body_class', static function (array $classes): array {
    $post = is_singular() ? get_post() : null;
    if ($post instanceof WP_Post && fides_issuer_catalog_is_issuer_view((string) $post->post_content)) {
        $classes[] = 'fides-issuer-view';
    }
    return $classes;
});

add_action('wp_head', static function (): void {
    $post = is_singular() ? get_post() : null;
    if (! $post instanceof WP_Post || ! fides_issuer_catalog_is_issuer_view((string) $post->post_content)) {
        return;
    }
    echo '<style id="fides-issuer-view">'
        . 'body.fides-issuer-view main#main{display:flow-root;background:var(--theme-palette-color-5,#fff)}'
        . 'body.fides-issuer-view main#main .entry-content>.wp-block-stackable-spacer:first-child{margin-top:0;margin-bottom:0;'
        . 'background:var(--theme-palette-color-1,#0a6ef3);box-shadow:0 0 0 100vmax var(--theme-palette-color-1,#0a6ef3);clip-path:inset(0 -100vmax)}'
        . 'body.fides-issuer-view .entry-content>:is(.fides-ds.fides-cx,.fides-issuer-submission-root)'
        . '{max-width:none!important;width:auto!important;margin-inline:0!important}'
        // The sign-in card stays a narrow card, with the 20px page gutter on phones.
        . 'body.fides-issuer-view .entry-content>.fides-use-case-card.fides-cxf-signin'
        . '{width:calc(100% - 40px)!important;max-width:40rem!important;margin-inline:auto!important}'
        // Listing information that stays below the overview.
        . 'body.fides-issuer-view .entry-content>.fides-issuer-listing-note{box-sizing:border-box;max-width:84rem!important;'
        . 'width:calc(100% - 40px)!important;margin:0 auto!important;padding:24px 0 48px;border-top:1px solid #D9E2EC;color:#51647C;font-size:.875rem;line-height:1.5rem}'
        . '@media (min-width:768px){body.fides-issuer-view .entry-content>.fides-issuer-listing-note{width:calc(100% - 64px)!important}}'
        . '@media (min-width:1440px){body.fides-issuer-view .entry-content>.fides-issuer-listing-note{width:calc(100% - 96px)!important}}'
        . 'body.fides-issuer-view .fides-issuer-listing-note a{color:#0A56C2!important;text-decoration:underline}'
        . "</style>\n";
}, 100);

/**
 * Detect if the site is running on a .local or localhost URL (local dev).
 * In that case the plugin can use bundled data/aggregated.json instead of GitHub.
 */
function fides_issuer_catalog_is_local_site() {
    $host = '';
    if (function_exists('get_site_url')) {
        $url = get_site_url();
        if (is_string($url)) {
            $parsed = parse_url($url);
            $host = isset($parsed['host']) ? $parsed['host'] : '';
        }
    }
    if ($host === '' && !empty($_SERVER['HTTP_HOST'])) {
        $host = (string) $_SERVER['HTTP_HOST'];
    }
    $host = strtolower(trim($host));
    return ($host !== '' && (preg_match('/\.local$/i', $host) || $host === 'localhost'));
}

/**
 * URL for organization catalog aggregated.json (sector + country maps in issuer UI).
 * Explicit option wins; on local sites, use bundled org plugin JSON if present; else GitHub raw.
 *
 * @param bool $use_local From fides_issuer_catalog_is_local_site().
 */
function fides_issuer_catalog_resolve_organization_data_url($use_local) {
    $github = 'https://raw.githubusercontent.com/FIDEScommunity/fides-organization-catalog/main/data/aggregated.json';
    $opt    = trim((string) get_option('fides_issuer_catalog_organization_data_url', ''));
    if ($opt !== '') {
        return esc_url_raw($opt);
    }
    if ($use_local) {
        $org_main = WP_PLUGIN_DIR . '/fides-organization-catalog/fides-organization-catalog.php';
        $org_json = WP_PLUGIN_DIR . '/fides-organization-catalog/data/aggregated.json';
        if (file_exists($org_json) && file_exists($org_main)) {
            return plugins_url('data/aggregated.json', $org_main);
        }
    }
    return $github;
}

/**
 * URL for credential catalog aggregated.json (theme filter / credential id → themes map in issuer UI).
 */
function fides_issuer_catalog_resolve_credential_aggregated_url($use_local) {
    $github = 'https://raw.githubusercontent.com/FIDEScommunity/fides-credential-catalog/main/data/aggregated.json';
    $opt    = trim((string) get_option('fides_issuer_catalog_credential_aggregated_url', ''));
    if ($opt !== '') {
        return esc_url_raw($opt);
    }
    if ($use_local) {
        $cred_main = WP_PLUGIN_DIR . '/fides-credential-catalog/fides-credential-catalog.php';
        $cred_json = WP_PLUGIN_DIR . '/fides-credential-catalog/data/aggregated.json';
        if (file_exists($cred_json) && file_exists($cred_main)) {
            return plugins_url('data/aggregated.json', $cred_main);
        }
    }
    return $github;
}

function fides_issuer_catalog_enqueue_assets() {
    if (!fides_issuer_catalog_should_enqueue_assets()) {
        return;
    }

    $plugin_url = plugin_dir_url(__FILE__);
    $plugin_dir = plugin_dir_path(__FILE__);
    $use_local = fides_issuer_catalog_is_local_site();
    $ui_lib_css_path = $plugin_dir . 'assets/lib/fides-catalog-ui.css';
    $ui_lib_js_path = $plugin_dir . 'assets/lib/fides-catalog-ui.js';
    $ui_lib_css_version = file_exists($ui_lib_css_path) ? filemtime($ui_lib_css_path) : FIDES_ISSUER_CATALOG_VERSION;
    $ui_lib_js_version = file_exists($ui_lib_js_path) ? filemtime($ui_lib_js_path) : FIDES_ISSUER_CATALOG_VERSION;

    wp_enqueue_style(
        'fides-issuer-catalog',
        $plugin_url . 'assets/style.css',
        [],
        file_exists($plugin_dir . 'assets/style.css') ? filemtime($plugin_dir . 'assets/style.css') : FIDES_ISSUER_CATALOG_VERSION
    );
    wp_enqueue_style(
        'fides-issuer-catalog-ui-lib',
        $plugin_url . 'assets/lib/fides-catalog-ui.css',
        array('fides-issuer-catalog'),
        $ui_lib_css_version
    );
    wp_enqueue_script(
        'fides-issuer-catalog-ui-lib',
        $plugin_url . 'assets/lib/fides-catalog-ui.js',
        array(),
        $ui_lib_js_version,
        true
    );

    wp_enqueue_script(
        'fides-issuer-catalog',
        $plugin_url . 'assets/issuer-catalog.js',
        array('fides-issuer-catalog-ui-lib'),
        file_exists($plugin_dir . 'assets/issuer-catalog.js') ? filemtime($plugin_dir . 'assets/issuer-catalog.js') : FIDES_ISSUER_CATALOG_VERSION,
        true
    );

    $issuer_data_url = $use_local
        ? $plugin_url . 'data/aggregated.json'
        : get_option(
            'fides_issuer_catalog_data_url',
            'https://raw.githubusercontent.com/FIDEScommunity/fides-issuer-catalog/main/data/aggregated.json'
        );
    $rp_data_url = $use_local
        ? $plugin_url . 'data/rp-aggregated.json'
        : get_option(
            'fides_issuer_catalog_rp_catalog_data_url',
            'https://raw.githubusercontent.com/FIDEScommunity/fides-rp-catalog/main/wordpress-plugin/fides-rp-catalog/data/aggregated.json'
        );
    $current_request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
    $current_host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';
    $current_url = $current_host !== ''
        ? ((is_ssl() ? 'https://' : 'http://') . $current_host . $current_request_uri)
        : home_url('/');
    $oid4vp_options = get_option('universal_openid4vp_options', array());
    $oid4vp_login_url = '';
    if (is_array($oid4vp_options) && ! empty($oid4vp_options['loginUrl'])) {
        $oid4vp_login_url = esc_url_raw((string) $oid4vp_options['loginUrl']);
    }
    $ratings_login_url = $oid4vp_login_url !== '' ? $oid4vp_login_url : wp_login_url($current_url);

    wp_localize_script('fides-issuer-catalog', 'fidesIssuerCatalog', [
        'pluginUrl'       => $plugin_url,
        'githubDataUrl'   => $issuer_data_url,
        'cacheDataUrl'    => rest_url('fides-catalog/v1/aggregated/issuer'),
        'credentialCatalogUrl' => get_option(
            'fides_issuer_catalog_credential_catalog_url',
            'https://fides.community/community-tools/credential-catalog/'
        ),
        'rpCatalogDataUrl' => $rp_data_url,
        'rpCatalogFallbackUrl' => $plugin_url . 'data/rp-aggregated.json',
        'rpCatalogUrl' => get_option(
            'fides_issuer_catalog_rp_catalog_url',
            'https://fides.community/ecosystem-explorer/relying-party-catalog/'
        ),
        'walletCatalogUrl' => $use_local
            ? 'http://' . $_SERVER['HTTP_HOST'] . '/community-tools/personal-wallets/'
            : get_option(
                'fides_issuer_catalog_wallet_catalog_url',
                'https://fides.community/community-tools/personal-wallets/'
            ),
        'organizationCatalogUrl' => $use_local
            ? rtrim(get_site_url(), '/') . '/organizations/'
            : get_option(
                'fides_issuer_catalog_organization_catalog_url',
                'https://fides.community/ecosystem-explorer/organization-catalog/'
            ),
        'organizationDataUrl' => fides_issuer_catalog_resolve_organization_data_url($use_local),
        'useCaseCatalogUrl' => get_option(
            'fides_issuer_catalog_use_case_catalog_url',
            'https://fides.community/ecosystem-explorer/use-cases/'
        ),
        'useCaseAggregatedDataUrl' => get_option(
            'fides_issuer_catalog_use_case_aggregated_url',
            'https://raw.githubusercontent.com/FIDEScommunity/fides-use-case-catalog/main/data/aggregated.json'
        ),
        'credentialAggregatedDataUrl' => fides_issuer_catalog_resolve_credential_aggregated_url($use_local),
        'vocabularyUrl'         => 'https://raw.githubusercontent.com/FIDEScommunity/fides-interop-profiles/main/data/vocabulary.json',
        'vocabularyFallbackUrl' => $plugin_url . 'assets/vocabulary.json',
        'ratingsApiBase' => rest_url('fides-catalog/v1'),
        'ratingsNonce' => wp_create_nonce('wp_rest'),
        'ratingsIsLoggedIn' => is_user_logged_in(),
        'ratingsLoginUrl' => $ratings_login_url,
        'updateFormUrl' => fides_issuer_catalog_update_form_url(),
        'editAccess' => class_exists('Fides_Catalog_Org_Tier')
            ? Fides_Catalog_Org_Tier::edit_access_for_user(get_current_user_id())
            : [
                'isLoggedIn' => is_user_logged_in(),
                'isAdmin' => current_user_can('manage_options'),
                'ownedOrgIds' => [],
                'proOrgIds' => [],
            ],
        'ecosystemExplorerUrl' => get_option(
            'fides_issuer_catalog_ecosystem_explorer_url',
            'https://fides.community/topics/ecosystem-explorer/'
        ),
        'askFidesAvailable' => has_action('fides_assistant_enqueue_headless') !== false,
        'askFidesPlaceholder' => __('Ask anything about issuers…', 'fides-issuer-catalog'),
    ]);
}
add_action('wp_enqueue_scripts', 'fides_issuer_catalog_enqueue_assets');

/**
 * Resolve the page containing [fides_issuer_update_form].
 */
function fides_issuer_catalog_update_form_url($override = '') {
    $override = trim((string) $override);
    if ($override !== '') {
        return esc_url_raw($override);
    }
    $option = trim((string) get_option('fides_issuer_catalog_update_form_url', ''));
    if ($option !== '') {
        return esc_url_raw($option);
    }
    static $page_url = null;
    if ($page_url === null) {
        $page_url = '';
        $posts    = get_posts(array(
            'post_type'        => 'page',
            'post_status'      => 'publish',
            'posts_per_page'   => 20,
            's'                => 'fides_issuer_update_form',
            'suppress_filters' => true,
        ));
        foreach ($posts as $post) {
            if ($post instanceof WP_Post && has_shortcode((string) $post->post_content, 'fides_issuer_update_form')) {
                $page_url = (string) get_permalink($post);
                break;
            }
        }
    }
    return $page_url !== '' ? $page_url : home_url(FIDES_ISSUER_CATALOG_DEFAULT_UPDATE_FORM_PATH);
}

/**
 * Enqueue frontend assets only when the issuer shortcode is present.
 * A filter hook is provided for template-driven pages.
 */
function fides_issuer_catalog_should_enqueue_assets() {
    if (is_admin()) {
        return false;
    }

    if (is_singular()) {
        $post = get_post();
        if ($post instanceof WP_Post && has_shortcode($post->post_content, 'fides_issuer_catalog')) {
            if (strpos((string) $post->post_content, 'design="pilot"') !== false
                && class_exists('Fides_Issuer_Design')
                && Fides_Issuer_Design::available()) {
                return false;
            }
            return true;
        }
    }

    return (bool) apply_filters('fides_issuer_catalog_force_enqueue_assets', false);
}

/**
 * Register catalog deep-link query vars (helps SEO plugins and canonical URL handling).
 *
 * @param string[] $vars Public query variables.
 * @return string[]
 */
function fides_issuer_catalog_query_vars($vars) {
    foreach (['theme', 'issuer', 'issuers', 'sector', 'country', 'catalog_page', 'fides_issuer_share'] as $q) {
        $vars[] = $q;
    }
    return $vars;
}
add_filter('query_vars', 'fides_issuer_catalog_query_vars');

/**
 * /issuer/{id}/ is served by the detail template page. Issuer ids contain colons and are URL-encoded.
 */
function fides_issuer_catalog_rewrites(): void {
    if (! class_exists('Fides_Issuer_Design') || Fides_Issuer_Design::detail_page_id() < 1) {
        return;
    }
    add_rewrite_rule('^issuer/([^/]+)/?$', 'index.php?fides_issuer_share=1&issuer=$matches[1]', 'top');
}
add_action('init', 'fides_issuer_catalog_rewrites', 6);

add_filter('fides_catalog_detail_url_for', static function ($url, $type, $item) {
    if ($type === 'issuer' && is_array($item) && ! empty($item['id']) && class_exists('Fides_Issuer_Design')) {
        return Fides_Issuer_Design::detail_url((string) $item['id']);
    }
    return $url;
}, 10, 3);

function fides_issuer_catalog_map_share_request(array $query_vars): array {
    if (empty($query_vars['fides_issuer_share']) || empty($query_vars['issuer'])) {
        return $query_vars;
    }
    unset($query_vars['fides_issuer_share'], $query_vars['pagename'], $query_vars['name']);
    $detail_page = class_exists('Fides_Issuer_Design') ? Fides_Issuer_Design::detail_page_id() : 0;
    if ($detail_page > 0) {
        $query_vars['page_id'] = $detail_page;
    } else {
        $query_vars['error'] = '404';
    }
    return $query_vars;
}
add_filter('request', 'fides_issuer_catalog_map_share_request');

function fides_issuer_catalog_maybe_flush_share_rewrites(): void {
    if (get_option('fides_issuer_catalog_share_rewrite') === '1') {
        return;
    }
    if (! class_exists('Fides_Issuer_Design') || Fides_Issuer_Design::detail_page_id() < 1) {
        return;
    }
    fides_issuer_catalog_rewrites();
    flush_rewrite_rules(false);
    update_option('fides_issuer_catalog_share_rewrite', '1', true);
}
add_action('init', 'fides_issuer_catalog_maybe_flush_share_rewrites', 20);

/**
 * Avoid redirect_canonical dropping FIDES issuer catalog deep-link parameters (empty search in JS).
 *
 * @param string|false $redirect_url Computed canonical URL, or false.
 * @return string|false
 */
function fides_issuer_catalog_preserve_redirect_canonical($redirect_url) {
    if (class_exists('Fides_Issuer_Design') && Fides_Issuer_Design::is_detail_route()) {
        return false;
    }
    $keys = ['theme', 'issuer', 'issuers', 'sector', 'country', 'catalog_page'];
    foreach ($keys as $key) {
        if (isset($_GET[$key]) && (string) $_GET[$key] !== '') {
            return false;
        }
    }
    return $redirect_url;
}
add_filter('redirect_canonical', 'fides_issuer_catalog_preserve_redirect_canonical', 10, 1);

function fides_issuer_catalog_shortcode($atts, $content = '') {
    $atts = shortcode_atts([
        'show_filters'     => 'true',
        'show_search'      => 'true',
        'columns'          => '3',
        'theme'            => 'fides',
        'taxonomy_theme' => '',
        'update_form_url' => '',
        'design' => '',
        'title' => '',
        'intro' => '',
        'add_url' => '',
        'update_url' => '',
    ], $atts);

    if ($atts['design'] === 'pilot'
        && class_exists('Fides_Issuer_Design')
        && Fides_Issuer_Design::available()) {
        Fides_Issuer_Design::enqueue();
        if (has_action('fides_assistant_enqueue_headless') !== false) {
            do_action('fides_assistant_enqueue_headless');
        }
        return Fides_Issuer_Overview::render(array(
            'title'      => (string) $atts['title'],
            'intro'      => (string) $atts['intro'],
            'add_url'    => (string) $atts['add_url'],
            'update_url' => (string) ($atts['update_url'] !== '' ? $atts['update_url'] : $atts['update_form_url']),
            'content'    => (string) $content,
        ));
    }

    $show_filters = $atts['show_filters'] === 'true' ? 'true' : 'false';
    $show_search  = $atts['show_search']  === 'true' ? 'true' : 'false';
    $columns      = in_array($atts['columns'], ['2', '3', '4']) ? $atts['columns'] : '3';
    $theme        = in_array($atts['theme'], ['dark', 'light', 'fides']) ? $atts['theme'] : 'fides';
    $taxonomy_theme = sanitize_text_field((string) $atts['taxonomy_theme']);
    $update_form_url = fides_issuer_catalog_update_form_url((string) $atts['update_form_url']);
    if (has_action('fides_assistant_enqueue_headless') !== false) {
        do_action('fides_assistant_enqueue_headless');
    }
    wp_add_inline_script(
        'fides-issuer-catalog',
        'window.fidesIssuerCatalog = window.fidesIssuerCatalog || {}; window.fidesIssuerCatalog.updateFormUrl = ' . wp_json_encode($update_form_url) . ';',
        'before'
    );

    // Build the initial HTML inside the root container. When the master
    // SSR switch is on, this returns a hidden SSR fallback (visible to
    // crawlers + no-JS visitors via <noscript>) plus the visible loading
    // spinner that JS users see until issuer-catalog.js mounts.
    $initial_html = '';
    if (class_exists('Fides_Issuer_Catalog_SSR')) {
        $initial_html = Fides_Issuer_Catalog_SSR::build_initial_html(array(
            'show_filters'   => $show_filters,
            'show_search'    => $show_search,
            'columns'        => $columns,
            'theme'          => $theme,
            'taxonomy_theme' => $taxonomy_theme,
        ));
    }
    if ($initial_html === '') {
        $initial_html = '<p style="padding:2rem;opacity:.6;">Loading issuer catalog…</p>';
    }

    return sprintf(
        '<div id="fides-issuer-catalog-root" class="fides-issuer-catalog" data-show-filters="%s" data-show-search="%s" data-columns="%s" data-theme="%s" data-taxonomy-theme="%s">%s</div>',
        esc_attr($show_filters),
        esc_attr($show_search),
        esc_attr($columns),
        esc_attr($theme),
        esc_attr($taxonomy_theme),
        $initial_html
    );
}
add_shortcode('fides_issuer_catalog', 'fides_issuer_catalog_shortcode');

// Settings page
function fides_issuer_catalog_settings_init() {
    register_setting('fides_issuer_catalog_settings', 'fides_issuer_catalog_data_url', [
        'type' => 'string', 'sanitize_callback' => 'esc_url_raw',
    ]);
    register_setting('fides_issuer_catalog_settings', 'fides_issuer_catalog_credential_catalog_url', [
        'type' => 'string', 'sanitize_callback' => 'esc_url_raw',
    ]);
    register_setting('fides_issuer_catalog_settings', 'fides_issuer_catalog_rp_catalog_data_url', [
        'type' => 'string', 'sanitize_callback' => 'esc_url_raw',
    ]);
    register_setting('fides_issuer_catalog_settings', 'fides_issuer_catalog_rp_catalog_url', [
        'type' => 'string', 'sanitize_callback' => 'esc_url_raw',
    ]);
    register_setting('fides_issuer_catalog_settings', 'fides_issuer_catalog_organization_catalog_url', [
        'type' => 'string', 'sanitize_callback' => 'esc_url_raw',
    ]);
    register_setting('fides_issuer_catalog_settings', 'fides_issuer_catalog_organization_data_url', [
        'type' => 'string', 'sanitize_callback' => 'esc_url_raw',
    ]);
    register_setting('fides_issuer_catalog_settings', 'fides_issuer_catalog_use_case_catalog_url', [
        'type' => 'string', 'sanitize_callback' => 'esc_url_raw',
        'default' => 'https://fides.community/ecosystem-explorer/use-cases/',
    ]);
    register_setting('fides_issuer_catalog_settings', 'fides_issuer_catalog_use_case_aggregated_url', [
        'type' => 'string', 'sanitize_callback' => 'esc_url_raw',
        'default' => 'https://raw.githubusercontent.com/FIDEScommunity/fides-use-case-catalog/main/data/aggregated.json',
    ]);
    register_setting('fides_issuer_catalog_settings', 'fides_issuer_catalog_credential_aggregated_url', [
        'type' => 'string', 'sanitize_callback' => 'esc_url_raw',
    ]);
    register_setting('fides_issuer_catalog_settings', 'fides_issuer_catalog_update_form_url', [
        'type' => 'string', 'default' => '', 'sanitize_callback' => 'esc_url_raw',
    ]);
}
add_action('admin_init', 'fides_issuer_catalog_settings_init');

function fides_issuer_catalog_settings_page() {
    add_options_page(
        'FIDES Issuer Catalog',
        'FIDES Issuer Catalog',
        'manage_options',
        'fides-issuer-catalog',
        'fides_issuer_catalog_settings_render'
    );
}
add_action('admin_menu', 'fides_issuer_catalog_settings_page');

function fides_issuer_catalog_settings_render() { ?>
    <div class="wrap">
        <h1>FIDES Issuer Catalog Settings</h1>
        <form method="post" action="options.php">
            <?php settings_fields('fides_issuer_catalog_settings'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="fides_issuer_catalog_data_url">Aggregated Data URL</label></th>
                    <td>
                        <input type="url" id="fides_issuer_catalog_data_url" name="fides_issuer_catalog_data_url"
                               value="<?php echo esc_attr(get_option('fides_issuer_catalog_data_url', 'https://raw.githubusercontent.com/FIDEScommunity/fides-issuer-catalog/main/data/aggregated.json')); ?>"
                               class="regular-text">
                        <p class="description">URL to the issuer catalog aggregated.json.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="fides_issuer_catalog_credential_catalog_url">Credential Catalog Base URL</label></th>
                    <td>
                        <input type="url" id="fides_issuer_catalog_credential_catalog_url" name="fides_issuer_catalog_credential_catalog_url"
                               value="<?php echo esc_attr(get_option('fides_issuer_catalog_credential_catalog_url', 'https://fides.community/community-tools/credential-catalog/')); ?>"
                               class="regular-text">
                        <p class="description">Base URL for credential catalog deep links in the modal.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="fides_issuer_catalog_rp_catalog_url">RP Catalog Base URL</label></th>
                    <td>
                        <input type="url" id="fides_issuer_catalog_rp_catalog_url" name="fides_issuer_catalog_rp_catalog_url"
                               value="<?php echo esc_attr(get_option('fides_issuer_catalog_rp_catalog_url', 'https://fides.community/ecosystem-explorer/relying-party-catalog/')); ?>"
                               class="regular-text">
                        <p class="description">Base URL for relying party catalog links (e.g. “Open in catalog” and RP names in the issuer modal).</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="fides_issuer_catalog_rp_catalog_data_url">RP Catalog Data URL</label></th>
                    <td>
                        <input type="url" id="fides_issuer_catalog_rp_catalog_data_url" name="fides_issuer_catalog_rp_catalog_data_url"
                               value="<?php echo esc_attr(get_option('fides_issuer_catalog_rp_catalog_data_url', 'https://raw.githubusercontent.com/FIDEScommunity/fides-rp-catalog/main/data/aggregated.json')); ?>"
                               class="regular-text">
                        <p class="description">URL to the RP catalog aggregated.json (used to count relying parties per issuer).</p>
                    </td>
                </tr>
                    <tr>
                        <th scope="row"><label for="fides_issuer_catalog_organization_catalog_url">Organization Catalog Base URL</label></th>
                        <td>
                            <input type="url" id="fides_issuer_catalog_organization_catalog_url" name="fides_issuer_catalog_organization_catalog_url"
                                   value="<?php echo esc_attr(get_option('fides_issuer_catalog_organization_catalog_url', 'https://fides.community/ecosystem-explorer/organization-catalog/')); ?>"
                                   class="regular-text">
                            <p class="description">Base URL for organization deep links in the issuer modal (query <code>?org=</code> is appended). On local <code>.local</code> / <code>localhost</code> sites this setting is ignored; the plugin uses <code>/organizations/</code> on the same site instead.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="fides_issuer_catalog_use_case_catalog_url">Use case catalog URL</label></th>
                        <td>
                            <input type="url" id="fides_issuer_catalog_use_case_catalog_url" name="fides_issuer_catalog_use_case_catalog_url"
                                   value="<?php echo esc_attr(get_option('fides_issuer_catalog_use_case_catalog_url', 'https://fides.community/ecosystem-explorer/use-cases/')); ?>"
                                   class="regular-text">
                            <p class="description">Page with the use case catalog shortcode. Used for <code>?usecase=…</code> links in the Use cases accordion of the issuer modal.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="fides_issuer_catalog_use_case_aggregated_url">Use case catalog data URL</label></th>
                        <td>
                            <input type="url" id="fides_issuer_catalog_use_case_aggregated_url" name="fides_issuer_catalog_use_case_aggregated_url"
                                   value="<?php echo esc_attr(get_option('fides_issuer_catalog_use_case_aggregated_url', 'https://raw.githubusercontent.com/FIDEScommunity/fides-use-case-catalog/main/data/aggregated.json')); ?>"
                                   class="regular-text">
                            <p class="description">Raw <code>aggregated.json</code> of the use case catalog. Used to reverse-link use cases that reference this issuer.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="fides_issuer_catalog_organization_data_url">Organization catalog data URL</label></th>
                    <td>
                        <input type="url" id="fides_issuer_catalog_organization_data_url" name="fides_issuer_catalog_organization_data_url"
                               value="<?php echo esc_attr(get_option('fides_issuer_catalog_organization_data_url', '')); ?>"
                               class="regular-text" placeholder="<?php echo esc_attr('https://raw.githubusercontent.com/.../aggregated.json'); ?>">
                        <p class="description">Optional. JSON used for sector and <strong>country</strong> filters (issuer authority country from the organization catalog). Leave empty to use the GitHub default, or on local sites the <code>fides-organization-catalog</code> plugin <code>data/aggregated.json</code> when that plugin is installed.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="fides_issuer_catalog_credential_aggregated_url">Credential catalog data URL</label></th>
                    <td>
                        <input type="url" id="fides_issuer_catalog_credential_aggregated_url" name="fides_issuer_catalog_credential_aggregated_url"
                               value="<?php echo esc_attr(get_option('fides_issuer_catalog_credential_aggregated_url', '')); ?>"
                               class="regular-text" placeholder="<?php echo esc_attr('https://raw.githubusercontent.com/.../aggregated.json'); ?>">
                        <p class="description">Optional. Credential catalog <code>aggregated.json</code> used for the <strong>Theme</strong> filter and <code>?theme=</code> deep links. Leave empty for GitHub default or bundled credential plugin JSON on local sites.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="fides_issuer_catalog_update_form_url">Issuer update form page URL</label></th>
                    <td>
                        <input type="url" id="fides_issuer_catalog_update_form_url" name="fides_issuer_catalog_update_form_url"
                               value="<?php echo esc_attr(get_option('fides_issuer_catalog_update_form_url', '')); ?>"
                               class="regular-text" placeholder="<?php echo esc_attr(home_url(FIDES_ISSUER_CATALOG_DEFAULT_UPDATE_FORM_PATH)); ?>">
                        <p class="description">Page with <code>[fides_issuer_update_form]</code>. Logged-in users see a “Suggest an update” link in issuer modals.</p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <h2>Shortcode</h2>
        <p><code>[fides_issuer_catalog]</code>, <code>[fides_issuer_submit_form]</code>, <code>[fides_issuer_update_form]</code></p>
        <p>Catalog attributes: <code>show_filters</code>, <code>show_search</code>, <code>columns</code>, <code>theme</code>, <code>taxonomy_theme</code>, <code>update_form_url</code>.</p>
    </div>
<?php }
