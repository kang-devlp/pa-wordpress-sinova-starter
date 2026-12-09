<?php

declare(strict_types=1);

$GLOBALS['pa_test_posts']            = $GLOBALS['pa_test_posts'] ?? array();
$GLOBALS['pa_test_post_meta']        = $GLOBALS['pa_test_post_meta'] ?? array();
$GLOBALS['pa_test_menus']            = $GLOBALS['pa_test_menus'] ?? array();
$GLOBALS['pa_test_menu_items']       = $GLOBALS['pa_test_menu_items'] ?? array();
$GLOBALS['pa_test_theme_mods']       = $GLOBALS['pa_test_theme_mods'] ?? array();
$GLOBALS['pa_test_registered_menus'] = $GLOBALS['pa_test_registered_menus'] ?? array();
$GLOBALS['pa_test_view']             = $GLOBALS['pa_test_view'] ?? array();
$GLOBALS['pa_test_next_id']          = $GLOBALS['pa_test_next_id'] ?? 91000;

if (!class_exists('WP_Term')) {
    class WP_Term {
        public int $term_id = 0;
        public string $name = '';
        public string $slug = '';
        public string $taxonomy = 'nav_menu';
    }
}
if (!function_exists('get_post_meta')) {
    function get_post_meta($post_id, $key = '', $single = false) {
        $id  = (int) $post_id;
        $k   = (string) $key;
        $val = $GLOBALS['pa_test_post_meta'][$id][$k] ?? ($single ? '' : array());
        return $single ? $val : (is_array($val) ? $val : array($val));
    }
}
if (!function_exists('update_post_meta')) {
    function update_post_meta($post_id, $meta_key, $meta_value) {
        $GLOBALS['pa_test_post_meta'][(int) $post_id][(string) $meta_key] = $meta_value;
        return true;
    }
}
if (!function_exists('delete_post_meta')) {
    function delete_post_meta($post_id, $meta_key) {
        unset($GLOBALS['pa_test_post_meta'][(int) $post_id][(string) $meta_key]);
        return true;
    }
}
if (!function_exists('get_post_type')) {
    function get_post_type($post = null) {
        $id = (int) $post;
        return $GLOBALS['pa_test_posts'][$id]['post_type'] ?? false;
    }
}
if (!function_exists('get_post_field')) {
    function get_post_field($field, $post = null) {
        $id = (int) $post;
        return $GLOBALS['pa_test_posts'][$id][(string) $field] ?? '';
    }
}
if (!function_exists('get_post_status')) {
    function get_post_status($post = null) {
        $id = is_object($post) ? (int) ($post->ID ?? 0) : (int) $post;
        return $GLOBALS['pa_test_posts'][$id]['post_status'] ?? false;
    }
}
if (!function_exists('wp_insert_post')) {
    function wp_insert_post($postarr, $wp_error = false) {
        $id = ++$GLOBALS['pa_test_next_id'];
        $GLOBALS['pa_test_posts'][$id] = array(
            'ID'           => $id,
            'post_type'    => (string) ($postarr['post_type'] ?? 'page'),
            'post_status'  => (string) ($postarr['post_status'] ?? 'publish'),
            'post_title'   => (string) ($postarr['post_title'] ?? ''),
            'post_name'    => (string) ($postarr['post_name'] ?? ''),
            'post_content' => (string) ($postarr['post_content'] ?? ''),
        );
        return $id;
    }
}
if (!function_exists('wp_update_post')) {
    function wp_update_post($postarr, $wp_error = false) {
        $id = (int) ($postarr['ID'] ?? 0);
        if ($id <= 0 || !isset($GLOBALS['pa_test_posts'][$id])) {
            return 0;
        }
        foreach (array('post_title', 'post_content', 'post_status', 'post_name', 'post_type') as $k) {
            if (array_key_exists($k, $postarr)) {
                $GLOBALS['pa_test_posts'][$id][$k] = (string) $postarr[$k];
            }
        }
        return $id;
    }
}
if (!function_exists('wp_delete_post')) {
    function wp_delete_post($postid = 0, $force_delete = false) {
        $id = (int) $postid;
        unset($GLOBALS['pa_test_posts'][$id], $GLOBALS['pa_test_post_meta'][$id]);
        foreach ($GLOBALS['pa_test_menu_items'] as $mId => $items) {
            $GLOBALS['pa_test_menu_items'][$mId] = array_values(array_filter(
                (array) $items,
                static fn ($it) => (int) ($it->ID ?? 0) !== $id
            ));
        }
        return true;
    }
}
if (!function_exists('has_filter')) {
    function has_filter($hook_name, $callback = false) {
        return false;
    }
}
if (!function_exists('get_theme_mod')) {
    function get_theme_mod($name, $default = false) {
        return array_key_exists((string) $name, $GLOBALS['pa_test_theme_mods'])
            ? $GLOBALS['pa_test_theme_mods'][(string) $name]
            : $default;
    }
}
if (!function_exists('set_theme_mod')) {
    function set_theme_mod($name, $value) {
        $GLOBALS['pa_test_theme_mods'][(string) $name] = $value;
        return true;
    }
}
if (!function_exists('get_nav_menu_locations')) {
    function get_nav_menu_locations() {
        $locs = $GLOBALS['pa_test_theme_mods']['nav_menu_locations'] ?? array();
        return is_array($locs) ? $locs : array();
    }
}
if (!function_exists('get_registered_nav_menus')) {
    function get_registered_nav_menus() {
        return is_array($GLOBALS['pa_test_registered_menus'] ?? null)
            ? $GLOBALS['pa_test_registered_menus']
            : array();
    }
}
if (!function_exists('wp_get_nav_menu_object')) {
    function wp_get_nav_menu_object($menu) {
        if (is_numeric($menu)) {
            return $GLOBALS['pa_test_menus'][(int) $menu] ?? false;
        }
        foreach ((array) $GLOBALS['pa_test_menus'] as $t) {
            if ($t instanceof WP_Term && ($t->name === (string) $menu || $t->slug === (string) $menu)) {
                return $t;
            }
        }
        return false;
    }
}
if (!function_exists('wp_get_nav_menus')) {
    function wp_get_nav_menus($args = array()) {
        return array_values((array) $GLOBALS['pa_test_menus']);
    }
}
if (!function_exists('wp_create_nav_menu')) {
    function wp_create_nav_menu($menu_name) {
        $id            = ++$GLOBALS['pa_test_next_id'];
        $t             = new WP_Term();
        $t->term_id    = $id;
        $t->name       = (string) $menu_name;
        $t->slug       = sanitize_title((string) $menu_name);
        $GLOBALS['pa_test_menus'][$id]      = $t;
        $GLOBALS['pa_test_menu_items'][$id] = array();
        return $id;
    }
}
if (!function_exists('wp_get_nav_menu_items')) {
    function wp_get_nav_menu_items($menu, $args = array()) {
        $id = is_object($menu) ? (int) ($menu->term_id ?? 0) : (int) $menu;
        return $GLOBALS['pa_test_menu_items'][$id] ?? array();
    }
}
if (!function_exists('wp_update_nav_menu_item')) {
    function wp_update_nav_menu_item($menu_id, $menu_item_db_id = 0, $menu_item_data = array()) {
        $menuId = (int) $menu_id;
        $id     = $menu_item_db_id > 0 ? (int) $menu_item_db_id : (++$GLOBALS['pa_test_next_id']);
        $obj    = (object) array(
            'ID'               => $id,
            'title'            => (string) ($menu_item_data['menu-item-title'] ?? 'Item'),
            'type'             => (string) ($menu_item_data['menu-item-type'] ?? 'custom'),
            'object'           => (string) ($menu_item_data['menu-item-object'] ?? 'custom'),
            'object_id'        => (int) ($menu_item_data['menu-item-object-id'] ?? 0),
            'url'              => (string) ($menu_item_data['menu-item-url'] ?? ''),
            'target'           => (string) ($menu_item_data['menu-item-target'] ?? ''),
            'menu_order'       => (int) ($menu_item_data['menu-item-position'] ?? 0),
            'menu_item_parent' => (int) ($menu_item_data['menu-item-parent-id'] ?? 0),
        );
        $GLOBALS['pa_test_posts'][$id] = array(
            'ID'          => $id,
            'post_type'   => 'nav_menu_item',
            'post_status' => 'publish',
            'post_title'  => $obj->title,
        );
        $GLOBALS['pa_test_menu_items'][$menuId][] = $obj;
        return $id;
    }
}
if (!function_exists('is_feed')) {
    function is_feed($feeds = '') {
        return false;
    }
}
if (!function_exists('is_front_page')) {
    function is_front_page() {
        return !empty($GLOBALS['pa_test_view']['is_front_page']);
    }
}
if (!function_exists('is_singular')) {
    function is_singular($post_types = '') {
        return !empty($GLOBALS['pa_test_view']['is_singular']);
    }
}
if (!function_exists('get_queried_object_id')) {
    function get_queried_object_id() {
        return (int) ($GLOBALS['pa_test_view']['queried_id'] ?? 0);
    }
}
if (!function_exists('get_the_ID')) {
    function get_the_ID() {
        return (int) ($GLOBALS['pa_test_view']['queried_id'] ?? 0);
    }
}
if (!function_exists('get_pages')) {
    function get_pages($args = array()) {
        $out = array();
        foreach ((array) $GLOBALS['pa_test_posts'] as $id => $row) {
            if (($row['post_type'] ?? '') === 'page' && ($row['post_status'] ?? 'publish') === 'publish') {
                $p               = new WP_Post();
                $p->ID           = (int) $id;
                $p->post_type    = 'page';
                $p->post_title   = (string) ($row['post_title'] ?? '');
                $p->post_name    = (string) ($row['post_name'] ?? '');
                $p->post_content = (string) ($row['post_content'] ?? '');
                $p->post_status  = 'publish';
                $out[]           = $p;
            }
        }
        return $out;
    }
}
if (!function_exists('get_posts')) {
    function get_posts($args = array()) {
        $out = array();
        foreach ((array) $GLOBALS['pa_test_posts'] as $id => $row) {
            if (in_array(($row['post_type'] ?? ''), array('post', 'page'), true)) {
                $p               = new WP_Post();
                $p->ID           = (int) $id;
                $p->post_type    = (string) ($row['post_type'] ?? 'post');
                $p->post_title   = (string) ($row['post_title'] ?? '');
                $p->post_name    = (string) ($row['post_name'] ?? '');
                $p->post_content = (string) ($row['post_content'] ?? '');
                $p->post_status  = (string) ($row['post_status'] ?? 'publish');
                $out[]           = $p;
            }
        }
        return $out;
    }
}

if (!function_exists('pa_sinova_mm_get_primary_menu')) {
    require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-menu-manager.php';
}
if (!function_exists('pa_sinova_cs_is_eligible_view')) {
    require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-content-studio.php';
}

final class MigrationAdoptionTest extends PA_Sinova_TestCase {
    private array $savedOptions    = array();
    private array $savedTransients = array();

    public function setUp(): void {
        parent::setUp();
        $this->savedOptions    = $GLOBALS['pa_test_options'];
        $this->savedTransients = $GLOBALS['pa_test_transients'];
        $this->resetEnv();
    }

    public function tearDown(): void {
        $this->resetEnv();
        $GLOBALS['pa_test_options']    = $this->savedOptions;
        $GLOBALS['pa_test_transients'] = $this->savedTransients;
        $GLOBALS['pa_test_wpdb_bak']   = null;
        if (isset($GLOBALS['wpdb_saved_for_migration_test'])) {
            $GLOBALS['wpdb'] = $GLOBALS['wpdb_saved_for_migration_test'];
            unset($GLOBALS['wpdb_saved_for_migration_test']);
        }
        parent::tearDown();
    }

    private function resetEnv(): void {
        $GLOBALS['pa_test_options']            = array();
        $GLOBALS['pa_test_transients']         = array();
        $GLOBALS['pa_test_posts']              = array();
        $GLOBALS['pa_test_post_meta']          = array();
        $GLOBALS['pa_test_menus']              = array();
        $GLOBALS['pa_test_menu_items']         = array();
        $GLOBALS['pa_test_theme_mods']         = array();
        $GLOBALS['pa_test_registered_menus']   = array();
        $GLOBALS['pa_test_view']               = array();
        $GLOBALS['pa_sinova_settings_memo']    = null;
    }

    public function testAutoAdoptionDetectionIdempotentForMuPluginAndStandardPlugin(): void {
        // Case A: Fresh install stays off Adoption Mode and records autochecked flag
        $fresh = pa_sinova_maybe_auto_enable_adoption(array(
            'posts'    => 1,
            'pages'    => 2,
            'builders' => array(),
        ));
        $this->assertTrue((bool) ($fresh['checked'] ?? false));
        $this->assertFalse((bool) ($fresh['enabled'] ?? true));
        $this->assertSame('fresh_install', $fresh['reason'] ?? '');
        $this->assertNotEmpty(get_option('pa_sinova_adoption_autochecked', ''));

        // Re-running must be idempotent even if counts change afterwards
        $recheck = pa_sinova_maybe_auto_enable_adoption(array(
            'posts'    => 50,
            'pages'    => 20,
            'builders' => array('Elementor'),
        ));
        $this->assertFalse((bool) ($recheck['checked'] ?? true));
        $this->assertSame('already_checked', $recheck['reason'] ?? '');

        // Case B: Legacy MU-plugin site with Elementor + content enables Adoption Mode + Compat CSP
        $this->resetEnv();
        $legacy = pa_sinova_maybe_auto_enable_adoption(array(
            'posts'    => 14,
            'pages'    => 9,
            'builders' => array('Elementor'),
        ));
        $this->assertTrue((bool) ($legacy['checked'] ?? false));
        $this->assertTrue((bool) ($legacy['enabled'] ?? false));
        $this->assertSame('legacy_detected', $legacy['reason'] ?? '');

        $cfg = get_option('pa_sinova_starter_settings', array());
        $this->assertSame('1', $cfg['preserve_existing_design'] ?? '');
        $this->assertSame('compat', $cfg['csp_mode'] ?? '');
        $notice = get_transient('pa_sinova_auto_adoption_notice');
        $this->assertTrue(is_array($notice));
        $this->assertSame(array('Elementor'), $notice['builders'] ?? array());

        // Case C: Existing manual choice ('0') must never be overwritten
        $this->resetEnv();
        update_option('pa_sinova_starter_settings', array('preserve_existing_design' => '0'));
        $manual = pa_sinova_maybe_auto_enable_adoption(array(
            'posts'    => 80,
            'pages'    => 25,
            'builders' => array('Elementor'),
        ));
        $this->assertTrue((bool) ($manual['checked'] ?? false));
        $this->assertFalse((bool) ($manual['enabled'] ?? true));
        $this->assertSame('existing_choice', $manual['reason'] ?? '');
        $cfgManual = get_option('pa_sinova_starter_settings', array());
        $this->assertSame('0', $cfgManual['preserve_existing_design'] ?? '');

        // Wrapper activation hook delegates cleanly to pa_sinova_maybe_auto_enable_adoption
        $wrapperSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-plugin-wrapper/pa-sinova-starter.php');
        $this->assertStringContainsString('pa_sinova_maybe_auto_enable_adoption()', $wrapperSrc);
    }

    public function testRebuildMenuAndResetDefaultPreserveFrontPageAndCreateBackup(): void {
        $GLOBALS['pa_test_posts'][401] = array(
            'ID'           => 401,
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => 'Beranda Lama Elementor',
            'post_name'    => 'beranda-lama',
            'post_content' => '<div class="elementor-section">Beranda Lama</div>',
        );
        update_option('show_on_front', 'page');
        update_option('page_on_front', 401);
        update_option('pa_sinova_starter_settings', array(
            'preserve_existing_design' => '1',
            'csp_mode'                 => 'compat',
        ));
        $GLOBALS['pa_sinova_settings_memo'] = null;

        // Legacy primary menu & footer menu locations
        $legacyMenu            = new WP_Term();
        $legacyMenu->term_id   = 81;
        $legacyMenu->name      = 'Menu Header Tema Lama';
        $legacyMenu->slug      = 'menu-header-lama';
        $GLOBALS['pa_test_menus'][81] = $legacyMenu;
        $GLOBALS['pa_test_menu_items'][81] = array(
            (object) array(
                'ID'               => 8101,
                'title'            => 'Beranda Lama',
                'type'             => 'custom',
                'object'           => 'custom',
                'object_id'        => 0,
                'url'              => 'https://pa-satker.go.id/',
                'target'           => '',
                'menu_order'       => 1,
                'menu_item_parent' => 0,
            ),
        );
        $GLOBALS['pa_test_theme_mods']['nav_menu_locations'] = array(
            'menu-1' => 81,
            'footer' => 82,
        );

        // Snapshot before rebuild (as rebuild_6menu / mm_reset_default now does)
        $cur = pa_sinova_mm_get_primary_menu();
        $this->assertTrue($cur instanceof WP_Term);
        $this->assertSame(81, (int) $cur->term_id);
        $snap = pa_sinova_mm_export_snapshot((int) $cur->term_id);
        $this->assertArrayHasKey('locations', $snap);
        $this->assertSame(81, (int) ($snap['locations']['menu-1'] ?? 0));
        update_option('pa_sinova_menu_backup_v1', $snap);

        // Rebuild menu only ($menuOnly = true)
        $res = pa_sinova_run_starter_seeder(null, true, true);
        $this->assertGreaterThan(0, (int) ($res['menu_items'] ?? 0));

        // Legacy front page must remain completely untouched
        $this->assertSame('page', get_option('show_on_front'));
        $this->assertSame(401, (int) get_option('page_on_front'));
        $this->assertSame('<div class="elementor-section">Beranda Lama</div>', $GLOBALS['pa_test_posts'][401]['post_content']);

        // Footer menu must NOT be overwritten
        $locsAfter = get_nav_menu_locations();
        $this->assertSame(82, (int) ($locsAfter['footer'] ?? 0));

        // Restoring backup rebinds legacy menu back onto menu-1 while keeping footer intact
        $restoreRes = pa_sinova_mm_restore_snapshot(81, $snap);
        $this->assertTrue((bool) ($restoreRes['ok'] ?? false));
        $locsRestored = get_nav_menu_locations();
        $this->assertSame(81, (int) ($locsRestored['menu-1'] ?? 0));
        $this->assertSame(82, (int) ($locsRestored['footer'] ?? 0));

        // Verify admin rebuild_6menu and menu manager mm_reset_default call menuOnly=true
        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        $mmSrc  = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-menu-manager.php');
        $this->assertStringContainsString('pa_sinova_run_starter_seeder(null, true, true)', $admSrc);
        $this->assertStringContainsString('pa_sinova_run_starter_seeder(null, true, true)', $mmSrc);
    }

    public function testLegacyThemeMenuLocationDetectionAndNonPrimaryExclusion(): void {
        $candidates = pa_sinova_primary_menu_location_candidates();
        foreach (array('primary', 'primary-menu', 'menu-1', 'main-menu', 'header-menu', 'top', 'header', 'main', 'navigation') as $key) {
            $this->assertTrue(in_array($key, $candidates, true), "Missing candidate location: {$key}");
        }

        $this->assertTrue(pa_sinova_is_non_primary_menu_location('footer'));
        $this->assertTrue(pa_sinova_is_non_primary_menu_location('social_links'));
        $this->assertFalse(pa_sinova_is_non_primary_menu_location('menu-1'));

        $tCustom            = new WP_Term();
        $tCustom->term_id   = 96;
        $tCustom->name      = 'Navigasi Kustom Tema';
        $tCustom->slug      = 'nav-kustom';
        $tFooter            = new WP_Term();
        $tFooter->term_id   = 99;
        $tFooter->name      = 'Footer Links';
        $tFooter->slug      = 'footer-links';

        $GLOBALS['pa_test_menus'] = array(
            99 => $tFooter,
            96 => $tCustom,
        );
        $GLOBALS['pa_test_registered_menus'] = array(
            'custom-astra-header' => 'Main Header Navigation',
            'footer-bar'          => 'Footer Menu',
            'social'              => 'Social Menu',
        );
        $GLOBALS['pa_test_theme_mods']['nav_menu_locations'] = array(
            'footer-bar'          => 99,
            'social'              => 99,
            'custom-astra-header' => 96,
        );

        // Must skip footer-bar / social and return term 96 bound to custom-astra-header
        $detected = pa_sinova_mm_get_primary_menu();
        $this->assertTrue($detected instanceof WP_Term);
        $this->assertSame(96, (int) $detected->term_id);

        $resolved = pa_sinova_resolve_theme_primary_locations();
        $this->assertTrue(in_array('custom-astra-header', $resolved, true));
        $this->assertFalse(in_array('footer-bar', $resolved, true));
        $this->assertFalse(in_array('social', $resolved, true));

        pa_sinova_mm_assign_locations(120);
        $locs = get_nav_menu_locations();
        $this->assertSame(120, (int) ($locs['custom-astra-header'] ?? 0));
        $this->assertSame(99, (int) ($locs['footer-bar'] ?? 0));
    }

    public function testActivateDynamicBerandaBacksUpAndRestoresPreviousFrontPageAndDetectsElementorInner(): void {
        $GLOBALS['pa_test_posts'][501] = array(
            'ID'           => 501,
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => 'Beranda Awal',
            'post_name'    => 'beranda',
            'post_content' => '<!-- wp:paragraph --><p>Konten Beranda Asli</p><!-- /wp:paragraph -->',
        );
        $GLOBALS['pa_test_posts'][502] = array(
            'ID'           => 502,
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => 'Profil Elementor Dalam',
            'post_name'    => 'profil-dalam',
            'post_content' => '<p>Elementor inner</p>',
        );
        update_post_meta(501, '_wp_page_template', 'elementor_header_footer');
        update_post_meta(501, '_elementor_edit_mode', 'builder');
        update_post_meta(501, '_elementor_data', '[{"id":"el1"}]');
        update_post_meta(502, '_elementor_edit_mode', 'builder');
        update_option('show_on_front', 'page');
        update_option('page_on_front', 501);

        // Lightweight $wpdb stub for inner Elementor page query
        $GLOBALS['wpdb_saved_for_migration_test'] = $GLOBALS['wpdb'] ?? null;
        $GLOBALS['wpdb'] = new class {
            public string $posts = 'wp_posts';
            public string $postmeta = 'wp_postmeta';
            public function prepare($sql, ...$args) {
                return vsprintf(str_replace('%d', '%d', $sql), $args);
            }
            public function get_var($sql) {
                return 1;
            }
            public function get_results($sql) {
                return array((object) array('ID' => 502, 'post_title' => 'Profil Elementor Dalam'));
            }
        };

        $act = pa_sinova_activate_dynamic_beranda();
        $this->assertTrue((bool) ($act['ok'] ?? false));
        $this->assertTrue((bool) ($act['backup_saved'] ?? false));
        $this->assertTrue((bool) ($act['elementor_cleared'] ?? false));
        $this->assertStringContainsString('[pa_sinova_beranda]', $GLOBALS['pa_test_posts'][501]['post_content']);

        $metaBak = get_post_meta(501, '_pa_sinova_beranda_backup', true);
        $this->assertTrue(is_array($metaBak));
        $this->assertSame('<!-- wp:paragraph --><p>Konten Beranda Asli</p><!-- /wp:paragraph -->', $metaBak['post_content'] ?? '');
        $this->assertSame('elementor_header_footer', $metaBak['page_template'] ?? '');
        $this->assertSame('builder', $metaBak['elementor_edit_mode'] ?? '');

        $diag = pa_sinova_front_page_diagnostics();
        $this->assertTrue((bool) ($diag['is_active'] ?? false));
        $this->assertTrue((bool) ($diag['has_beranda_backup'] ?? false));
        $this->assertSame(1, (int) ($diag['elementor_inner_count'] ?? 0));
        $this->assertSame(502, (int) ($diag['elementor_inner_pages'][0]['id'] ?? 0));

        // Restore previous Beranda cleanly
        $rest = pa_sinova_restore_previous_beranda();
        $this->assertTrue((bool) ($rest['ok'] ?? false));
        $this->assertSame(501, (int) ($rest['post_id'] ?? 0));
        $this->assertSame('<!-- wp:paragraph --><p>Konten Beranda Asli</p><!-- /wp:paragraph -->', $GLOBALS['pa_test_posts'][501]['post_content']);
        $this->assertSame('elementor_header_footer', get_post_meta(501, '_wp_page_template', true));
        $this->assertSame('builder', get_post_meta(501, '_elementor_edit_mode', true));
    }

    public function testThirdPartyDiagnosticsAndContentStudioIsolation(): void {
        $diag = pa_sinova_third_party_migration_diagnostics(array(
            'elementor/elementor.php',
            'wpforms-lite/wpforms.php',
            'seo-by-rank-math/rank-math.php',
            'litespeed-cache/litespeed-cache.php',
        ));
        $this->assertSame(4, (int) ($diag['total_third_party'] ?? 0));
        $this->assertTrue((bool) ($diag['has_builders'] ?? false));
        $this->assertTrue(in_array('elementor/elementor.php', (array) ($diag['builders'] ?? array()), true));
        $this->assertTrue((bool) ($diag['recommend_csp_compat'] ?? false));

        // Clean singular post with Adoption Mode OFF and no Elementor -> eligible
        $GLOBALS['pa_test_posts'][601] = array('ID' => 601, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Berita');
        $GLOBALS['pa_test_posts'][602] = array('ID' => 602, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Laman Elementor');
        update_post_meta(602, '_elementor_edit_mode', 'builder');
        $GLOBALS['pa_test_view'] = array('is_front_page' => false, 'is_singular' => true, 'queried_id' => 601);
        update_option('pa_sinova_starter_settings', array('preserve_existing_design' => '0'));
        $GLOBALS['pa_sinova_settings_memo'] = null;
        $this->assertTrue(pa_sinova_cs_is_eligible_view());

        // Adoption Mode ON -> Content Studio beautifier must isolate/disable itself
        update_option('pa_sinova_starter_settings', array('preserve_existing_design' => '1'));
        $GLOBALS['pa_sinova_settings_memo'] = null;
        $this->assertFalse(pa_sinova_cs_is_eligible_view());

        // Adoption Mode OFF but singular Elementor page -> still isolated/disabled
        update_option('pa_sinova_starter_settings', array('preserve_existing_design' => '0'));
        $GLOBALS['pa_sinova_settings_memo'] = null;
        $GLOBALS['pa_test_view']['queried_id'] = 602;
        $this->assertFalse(pa_sinova_cs_is_eligible_view());
    }

    public function testRecursiveElementorLinkExtractionAndMigrationUiOrder(): void {
        $elTree = array(
            array(
                'id'       => 'sec1',
                'elType'   => 'section',
                'elements' => array(
                    array(
                        'id'         => 'w1',
                        'elType'     => 'widget',
                        'widgetType' => 'icon-list',
                        'settings'   => array(
                            'icon_list' => array(
                                array(
                                    'text' => 'Laporan Tahunan 2025 PDF',
                                    'link' => array('url' => 'https://pa-satker.go.id/wp-content/uploads/laptah-2025.pdf'),
                                ),
                                array(
                                    'text' => 'Arsip Google Drive LIPA',
                                    'link' => array('url' => 'https://drive.google.com/file/d/abc123456789/view'),
                                ),
                            ),
                        ),
                    ),
                    array(
                        'id'         => 'w2',
                        'elType'     => 'widget',
                        'widgetType' => 'image-box',
                        'settings'   => array(
                            'title_text' => 'SAKIP 2025',
                            'link'       => array('url' => 'https://pa-satker.go.id/wp-content/uploads/sakip-2025.pdf'),
                        ),
                    ),
                    array(
                        'id'         => 'w3',
                        'elType'     => 'widget',
                        'widgetType' => 'call-to-action',
                        'settings'   => array(
                            'title'  => 'DIPA 2026',
                            'button' => 'Unduh DIPA 2026',
                            'link'   => array('url' => 'https://pa-satker.go.id/wp-content/uploads/dipa-2026.pdf'),
                        ),
                    ),
                    array(
                        'id'         => 'w4',
                        'elType'     => 'widget',
                        'widgetType' => 'accordion',
                        'settings'   => array(
                            'tabs' => array(
                                array(
                                    'tab_title'   => 'Standar Pelayanan',
                                    'tab_content' => '<p><a href="https://pa-satker.go.id/wp-content/uploads/standar-pelayanan.pdf">Unduh Standar Pelayanan PDF</a></p>',
                                ),
                            ),
                        ),
                    ),
                    array(
                        'id'         => 'w5',
                        'elType'     => 'widget',
                        'widgetType' => 'button',
                        'settings'   => array(
                            'text' => 'Kode Etik Hakim (Duplikat Test)',
                            'link' => array('url' => 'https://pa-satker.go.id/wp-content/uploads/kode-etik.pdf'),
                        ),
                    ),
                    array(
                        'id'         => 'w6',
                        'elType'     => 'widget',
                        'widgetType' => 'text-editor',
                        'settings'   => array(
                            'editor' => '<a href="https://pa-satker.go.id/wp-content/uploads/kode-etik.pdf">Kode Etik Duplikat</a>',
                        ),
                    ),
                ),
            ),
        );

        $GLOBALS['pa_test_posts'][701] = array(
            'ID'           => 701,
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => 'Transparansi Lama',
            'post_content' => '',
        );
        update_post_meta(701, '_elementor_data', json_encode($elTree));

        $extracted = pa_sinova_extract_links_from_post(701, '', 2025);
        $urls      = array_column($extracted, 'doc_url');
        $this->assertCount(6, $extracted);
        $this->assertTrue(in_array('https://pa-satker.go.id/wp-content/uploads/laptah-2025.pdf', $urls, true));
        $this->assertTrue(in_array('https://drive.google.com/file/d/abc123456789/view', $urls, true));
        $this->assertTrue(in_array('https://pa-satker.go.id/wp-content/uploads/sakip-2025.pdf', $urls, true));
        $this->assertTrue(in_array('https://pa-satker.go.id/wp-content/uploads/dipa-2026.pdf', $urls, true));
        $this->assertTrue(in_array('https://pa-satker.go.id/wp-content/uploads/standar-pelayanan.pdf', $urls, true));
        $this->assertTrue(in_array('https://pa-satker.go.id/wp-content/uploads/kode-etik.pdf', $urls, true));

        // Verify migration UI sequential numbering (1, 2, 3, 4), no 300-post cap, and filter without inline events
        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        $this->assertStringContainsString('>1. Struktur Halaman Wajib', $admSrc);
        $this->assertStringContainsString('>2. Mode Adopsi Situs Lama', $admSrc);
        $this->assertStringContainsString('>3. Ekstrak &amp; Impor Tautan Dokumen', $admSrc);
        $this->assertStringContainsString('>4. Pemetaan Halaman Lama untuk 35 Kriteria', $admSrc);
        $this->assertStringNotContainsString('>3. Pemetaan Halaman Lama untuk 35 Kriteria', $admSrc);
        $this->assertStringNotContainsString("'posts_per_page' => 300", $admSrc);
        $this->assertStringContainsString('id="pa-scan-post-filter"', $admSrc);
    }

    private function assertArrayHasKey(string $key, array $arr, string $message = ''): void {
        $this->assertionCount++;
        if (!array_key_exists($key, $arr)) {
            $this->fail($message !== '' ? $message : "Array does not contain key '{$key}'");
        }
    }
}
