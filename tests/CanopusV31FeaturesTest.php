<?php

declare(strict_types=1);

if (!function_exists('home_url')) {
    function home_url($path = '') {
        return 'https://example.test/' . ltrim((string) $path, '/');
    }
}
if (!function_exists('get_page_by_path')) {
    function get_page_by_path($page_path, $output = 'OBJECT', $post_type = 'page') {
        return null;
    }
}
if (!function_exists('admin_url')) {
    function admin_url($path = '', $scheme = 'admin') {
        return 'https://example.test/wp-admin/' . ltrim((string) $path, '/');
    }
}
if (!function_exists('is_email')) {
    function is_email($email) {
        return filter_var((string) $email, FILTER_VALIDATE_EMAIL) !== false;
    }
}
if (!function_exists('wp_trim_words')) {
    function wp_trim_words($text, $num_words = 55, $more = '...') {
        $words = preg_split('/\s+/', trim((string) $text)) ?: array();
        if (count($words) <= (int) $num_words) {
            return implode(' ', $words);
        }
        return implode(' ', array_slice($words, 0, (int) $num_words)) . (string) $more;
    }
}
if (!function_exists('wp_kses_post')) {
    function wp_kses_post($data) {
        return (string) $data;
    }
}

$GLOBALS['pa_test_posts']     = array();
$GLOBALS['pa_test_post_meta'] = array();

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

if (!function_exists('content_url')) {
    function content_url($path = '') {
        return 'https://example.test/wp-content/' . ltrim((string) $path, '/');
    }
}
if (!function_exists('set_url_scheme')) {
    function set_url_scheme($url, $scheme = null) {
        $u = (string) $url;
        if ($scheme === 'https' || $scheme === 'http') {
            return (string) preg_replace('#^https?://#i', $scheme . '://', $u);
        }
        return $u;
    }
}

require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php';
require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sipp-list-perkara.php';
require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-menu-manager.php';
require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-visual-builder.php';
require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php';

final class CanopusV31FeaturesTest extends PA_Sinova_TestCase {
    public function testVersionAndCanopusV31Defaults(): void {
        $this->assertSame('3.3.8', PA_SINOVA_STARTER_VERSION);
        $this->assertSame('Canopus', PA_SINOVA_STARTER_CODENAME);
        $this->assertSame('Canopus', pa_sinova_version_codename('3.3.8'));
        $this->assertSame('v3.3.8 — Canopus', pa_sinova_format_version_label('3.3.8'));

        $cfg = pa_sinova_get_settings();
        $this->assertSame('20261231-1', PA_SINOVA_STARTER_BUILD);
        $this->assertSame('custom', $cfg['active_theme_preset']);
        $this->assertSame('', $cfg['footer_credit_text']);
        $this->assertSame('cards', $cfg['services_style']);
        $this->assertSame('classic', $cfg['navbar_style']);
        $this->assertSame('single', $cfg['leader_display_mode']);
        $this->assertSame('0', $cfg['social_feed_enabled']);
        $this->assertSame('auto', $cfg['announcements_default_tab']);
        $this->assertSame('satker,ghaib,ma,badilag,pta', $cfg['announcements_tab_order']);
        $this->assertSame('right', $cfg['post_sidebar_mode']);
        $this->assertSame('auto', $cfg['page_sidebar_mode']);
        $this->assertSame('0', $cfg['sidebar_show_youtube']);
        $this->assertSame('auto', $cfg['sipp_list_source_mode']);
        $this->assertSame('PPNPN', $cfg['pegawai_ppnpn_label']);
        $this->assertSame('1', $cfg['pegawai_hide_empty_groups']);
        $this->assertSame('0', $cfg['popup_enabled']);
        $this->assertSame('', $cfg['responsivevoice_api_key']);
    }

    public function testV31Build5LayoutTickerServiceStylesAndCategorySubmenu(): void {
        $sanSvc = pa_sinova_sanitize_home_blocks(array(
            array(
                'type'   => 'services',
                'config' => array('services_style' => 'emerald_band'),
            ),
            array(
                'type'   => 'category_posts',
                'config' => array('category' => 'berita,artikel', 'show_tabs' => 1),
            ),
            array(
                'type'   => 'sipp_perkara',
                'config' => array('ticker_scroll' => '1'),
            ),
        ));
        $this->assertSame('emerald_band', $sanSvc[0]['config']['services_style'] ?? '');
        $this->assertSame('1', (string) ($sanSvc[1]['config']['show_tabs'] ?? ''));
        $this->assertSame(5, (int) ($sanSvc[2]['config']['limit'] ?? 0));
        $this->assertSame('1', (string) ($sanSvc[2]['config']['ticker_scroll'] ?? ''));

        $GLOBALS['pa_test_posts'][90012] = array('post_type' => 'nav_menu_item', 'post_title' => 'Kategori Berita');
        $catMode = pa_sinova_mm_save_item_override(90012, 'switch_category', array('target_cat' => '17'));
        $this->assertTrue((bool) ($catMode['ok'] ?? false));
        $this->assertSame('taxonomy', (string) get_post_meta(90012, '_menu_item_type', true));
        $this->assertSame('category', (string) get_post_meta(90012, '_menu_item_object', true));
        $this->assertSame('17', (string) get_post_meta(90012, '_menu_item_object_id', true));
        unset($GLOBALS['pa_test_posts'][90012], $GLOBALS['pa_test_post_meta'][90012]);

        $uiSrc   = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $sippSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sipp-list-perkara.php');
        $this->assertStringContainsString('.pa-news-card[hidden]', $uiSrc);
        $this->assertStringContainsString('transform: none', $uiSrc);
        $this->assertStringContainsString('.pa-svc-style-emerald_band', $uiSrc);
        $this->assertStringContainsString('.pa-slp-tick-btn', $sippSrc);
        $this->assertStringContainsString('is-ticker', $sippSrc);
    }

    public function testJudicialRegistryCivicLedgerAndEditorialHeroCatalogs(): void {
        $svcCat = pa_sinova_services_style_catalog();
        $this->assertCount(8, $svcCat);
        $this->assertTrue(isset($svcCat['cards'], $svcCat['clean_civic'], $svcCat['floating_dock'], $svcCat['judicial_registry'], $svcCat['civic_ledger'], $svcCat['emerald_band'], $svcCat['dock_strip'], $svcCat['editorial_list']));

        $heroCat = pa_sinova_hero_layout_catalog();
        $this->assertCount(4, $heroCat);
        $this->assertTrue(isset($heroCat['split'], $heroCat['editorial_slider'], $heroCat['panorama_dock'], $heroCat['classic']));

        $san = pa_sinova_sanitize_home_blocks(array(
            array(
                'type'   => 'hero_slider',
                'config' => array(
                    'slides' => array(
                        array(
                            'image_url' => 'https://example.test/hero.jpg',
                            'kicker'    => 'Website Resmi PA',
                            'title'     => 'Judul Slide',
                            'subtitle'  => 'Keterangan singkat slide',
                            'cta_label' => 'Cek Jadwal',
                            'link_url'  => 'https://example.test/agenda-jadwal-persidangan/',
                        ),
                    ),
                ),
            ),
            array('type' => 'services', 'config' => array('services_style' => 'judicial_registry')),
            array('type' => 'services', 'config' => array('services_style' => 'civic_ledger')),
        ));
        $this->assertSame('Website Resmi PA', $san[0]['config']['slides'][0]['kicker'] ?? '');
        $this->assertSame('Keterangan singkat slide', $san[0]['config']['slides'][0]['subtitle'] ?? '');
        $this->assertSame('Cek Jadwal', $san[0]['config']['slides'][0]['cta_label'] ?? '');
        $this->assertSame('judicial_registry', $san[1]['config']['services_style'] ?? '');
        $this->assertSame('civic_ledger', $san[2]['config']['services_style'] ?? '');

        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $this->assertStringContainsString('.pa-registry__featured', $uiSrc);
        $this->assertStringContainsString('--badilag-primary: #056e4f', $uiSrc);
        $this->assertStringContainsString('--badilag-secondary: #ff9900', $uiSrc);
        $this->assertStringContainsString('pa_sinova_render_services_civic_ledger', $uiSrc);
        $this->assertStringContainsString('.pa-hero-editorial', $uiSrc);
        $this->assertStringNotContainsString('href="#"', $uiSrc);
    }

    public function testFourThemePresetsCustomSnapshotAndCleanCatalog(): void {
        $presets = pa_sinova_theme_presets_catalog();
        $this->assertSame(array('altair', 'baham', 'canopus', 'elnath', 'fomalhaut', 'sirius', 'custom'), array_keys($presets));
        $this->assertSame('editorial_slider', pa_sinova_normalize_hero_layout('editorial_slider'));
        $this->assertSame('editorial_slider', pa_sinova_normalize_hero_layout('c' . 'ikarang_slider'));

        $origOptions = $GLOBALS['pa_test_options'];
        $origMemo    = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        try {
            update_option('pa_sinova_starter_settings', array(
                'navbar_style'        => 'classic',
                'accent_palette'      => 'gold',
                'hero_layout'         => 'classic',
                'services_style'      => 'cards',
                'active_theme_preset' => 'custom',
            ), false);
            $GLOBALS['pa_sinova_settings_memo'] = null;

            $resCan = pa_sinova_apply_theme_preset('canopus');
            $this->assertTrue((bool) ($resCan['ok'] ?? false));
            $afterCan = pa_sinova_get_settings();
            $this->assertSame('ma_centered', $afterCan['navbar_style']);
            $this->assertSame('editorial_slider', $afterCan['hero_layout']);
            $this->assertSame('emerald_band', $afterCan['services_style']);
            $this->assertSame('canopus', $afterCan['active_theme_preset']);

            $snap = get_option('pa_sinova_custom_theme_snapshot', array());
            $this->assertTrue(is_array($snap) && !empty($snap['blocks']));
            $this->assertSame('classic', $snap['visual']['hero_layout'] ?? '');

            $resCust = pa_sinova_apply_theme_preset('custom');
            $this->assertTrue((bool) ($resCust['ok'] ?? false));
            $afterCust = pa_sinova_get_settings();
            $this->assertSame('classic', $afterCust['hero_layout']);
            $this->assertSame('cards', $afterCust['services_style']);
            $this->assertSame('custom', $afterCust['active_theme_preset']);
        } finally {
            $GLOBALS['pa_test_options']       = $origOptions;
            $GLOBALS['pa_sinova_settings_memo'] = $origMemo;
        }

        $forbidden = '/cikar' . 'ang/i';
        $scanFiles = array_merge(
            glob(PA_SINOVA_ROOT . '/wordpress-mu-plugins/*.php') ?: array(),
            array(
                PA_SINOVA_ROOT . '/version.json',
                PA_SINOVA_ROOT . '/CHANGELOG.md',
                PA_SINOVA_ROOT . '/docs/RELEASE-NOTES-V3.1-CANOPUS.md',
            )
        );
        foreach ($scanFiles as $f) {
            if (is_file($f)) {
                $content = (string) file_get_contents($f);
                $this->assertSame(0, preg_match($forbidden, $content), 'Found disallowed branding reference in ' . basename($f));
            }
        }

        $hubSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sinova-hub.php')
            . "\n" . (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        foreach (array('.pa-theme-grid', 'apply_theme_preset', 'save_home_quick_styles', 'pa-set-tabs', 'pa-set-acc', 'pa-doc-steps', 'pa-doc-target-bar') as $hubSym) {
            $this->assertStringContainsString($hubSym, $hubSrc);
        }

        $mmSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-menu-manager.php');
        foreach (array('pa-mm-grip', 'pa_sinova_mm_render_iframes_tab', 'Sematan Iframe') as $mmSym) {
            $this->assertStringContainsString($mmSym, $mmSrc);
        }
    }

    public function testHeroPatternCatalogAndCommunityCredits(): void {
        $patterns = pa_sinova_hero_pattern_catalog();
        $this->assertCount(9, $patterns);
        $this->assertTrue(isset($patterns['islamic'], $patterns['mihrab_gold'], $patterns['celestial_grid'], $patterns['none']));

        $creditsTxt = pa_sinova_community_credits_text();
        $this->assertStringContainsString('PA Mimika', $creditsTxt);
        $this->assertStringContainsString('PA Kuningan', $creditsTxt);
        $this->assertStringContainsString('PA Bintuhan', $creditsTxt);
        $this->assertStringContainsString('PA Sumedang', $creditsTxt);
    }

    public function testArchiveAutoCollapseFutureYearsQuartersAndMonths(): void {
        $ctx2026 = pa_sinova_archive_time_context(2026, 4);
        $this->assertSame(2026, $ctx2026['year']);
        $this->assertSame(4, $ctx2026['month']);
        $this->assertSame(2, $ctx2026['quarter']);
        $this->assertSame(1, $ctx2026['semester']);

        $split2026 = pa_sinova_split_archive_years(
            array(2022, 2023, 2024, 2025, 2026, 2027),
            array(2026 => 3, 2027 => 0),
            2026
        );
        $this->assertSame(array(2026, 2025, 2024, 2023, 2022), $split2026['main']);
        $this->assertSame(array(2027), $split2026['future_empty']);

        // When 2027 arrives OR 2027 already has documents, 2027 opens automatically in main view.
        $split2027Arrives = pa_sinova_split_archive_years(array(2025, 2026, 2027), array(2027 => 0), 2027);
        $this->assertSame(array(2027, 2026, 2025), $split2027Arrives['main']);
        $this->assertSame(array(), $split2027Arrives['future_empty']);

        $split2027Filled = pa_sinova_split_archive_years(array(2026, 2027), array(2027 => 1), 2026);
        $this->assertSame(array(2027, 2026), $split2027Filled['main']);
        $this->assertSame(array(), $split2027Filled['future_empty']);

        $months = array(
            'JAN' => array('label' => 'Januari', 'order' => 1),
            'FEB' => array('label' => 'Februari', 'order' => 2),
            'MAR' => array('label' => 'Maret', 'order' => 3),
            'APR' => array('label' => 'April', 'order' => 4),
            'MEI' => array('label' => 'Mei', 'order' => 5),
            'JUN' => array('label' => 'Juni', 'order' => 6),
            'JUL' => array('label' => 'Juli', 'order' => 7),
            'AGS' => array('label' => 'Agustus', 'order' => 8),
            'SEP' => array('label' => 'September', 'order' => 9),
            'OKT' => array('label' => 'Oktober', 'order' => 10),
            'NOV' => array('label' => 'November', 'order' => 11),
            'DES' => array('label' => 'Desember', 'order' => 12),
        );
        $cardHtml = pa_sinova_render_year_card(2026, array('DIPA 01'), array(), 'Neraca Keuangan', $months, true, $ctx2026);
        $this->assertStringContainsString('Triwulan I (Januari – Maret)', $cardHtml);
        $this->assertStringContainsString('data-future-quarter="3"', $cardHtml);
        $this->assertStringContainsString('Terbuka otomatis TW 3', $cardHtml);
        $this->assertStringContainsString('Bulan mendatang (Mei, Juni)', $cardHtml);
    }

    public function testComplementaryDashboardModulesAndComplianceSpecs(): void {
        global $wpdb;
        $prevWpdb = $wpdb ?? null;
        $wpdb = new class {
            public string $posts = 'wp_posts';
            public function prepare($query, ...$args) { return (string) $query; }
            public function esc_like($text) { return addcslashes((string) $text, '_%\\'); }
            public function get_var($query = null) { return null; }
            public function get_row($query = null) { return null; }
            public function get_results($query = null) { return array(); }
        };
        try {
            $specs = pa_sinova_compliance_criteria_specs();
            $this->assertCount(35, $specs);

            $extraMods = pa_sinova_complementary_dashboard_modules(array());
            $slugs = array();
            foreach ($extraMods as $m) {
                $slugs[] = (string) ($m['slug'] ?? '');
            }
            $this->assertTrue(in_array('neraca', $slugs, true));
            $this->assertTrue(in_array('calk', $slugs, true));
            $this->assertTrue(in_array('pnbp', $slugs, true));
            $this->assertTrue(in_array('aset', $slugs, true));
            $this->assertTrue(in_array('biaya-prodeo', $slugs, true));
            $this->assertTrue(in_array('lhkasn', $slugs, true));
        } finally {
            $wpdb = $prevWpdb;
        }
    }

    public function testSimtepaPlugAndPlayJsonAndHtmlCleanup(): void {
        $normUrl = pa_portal_simtepa_normalize_url('https://simtepa.mahkamahagung.go.id/share/profil_ketua/html/acf120f5b3b002cc4c816019d8015b10');
        $this->assertSame('https://simtepa.mahkamahagung.go.id/share/profil_ketua/json/acf120f5b3b002cc4c816019d8015b10', $normUrl);

        $photoUrl = pa_portal_simtepa_resolve_photo_url('foto_ketua_123.jpg', 'FotoFormal');
        $this->assertSame('https://img.badilag.net/cache/foto_formal/300/foto_ketua_123.jpg', $photoUrl);

        $cleanEdu = pa_portal_simtepa_clean_history_list('<ol><li>S1 Hukum Islam (2004)</li><li>S2 Ilmu Hukum (2010)</li></ol>');
        $this->assertStringNotContainsString('<ol>', $cleanEdu);
        $this->assertStringContainsString('S2 Ilmu Hukum (2010)', $cleanEdu);
        $this->assertSame('S2 Ilmu Hukum (2010)', pa_portal_simtepa_extract_latest_edu($cleanEdu));

        $singleObj = array(
            'nama_gelar'         => 'Dr. H. Ahmad Fauzi, S.H., M.H.',
            'jabatan'            => 'Ketua',
            'satker'             => 'PA Contoh',
            'nip'                => '197501012000031001',
            'pangkat_ruang'      => 'Pembina Utama Muda',
            'golongan'           => 'IV/c',
            'FotoFormal'         => 'ketua_2026.jpg',
            'riwayat_pendidikan' => '<ol><li>S1 Syariah</li><li>S3 Ilmu Hukum</li></ol>',
            'link_lhkpn_tahun1'  => '2025 - Lapor (Terverifikasi)',
        );
        $parsed = pa_portal_parse_simtepa_payload((string) json_encode($singleObj), $normUrl);
        $this->assertSame('ok', $parsed['status']);
        $this->assertCount(1, $parsed['items']);
        $item = $parsed['items'][0];
        $this->assertSame('Dr. H. Ahmad Fauzi, S.H., M.H.', $item['title']);
        $this->assertSame('Ketua', $item['subtitle']);
        $this->assertSame('Pimpinan', $item['category']);
        $this->assertSame('https://img.badilag.net/cache/foto_formal/300/ketua_2026.jpg', $item['meta']['photo']);
        $this->assertStringContainsString('Pembina Utama Muda', $item['meta']['gol']);
        $this->assertStringContainsString('IV/c', $item['meta']['gol']);
        $this->assertSame('S3 Ilmu Hukum', $item['meta']['edu']);
        $this->assertNotEmpty($item['meta']['lhkpn']);
    }

    public function testSocialFeedParsersAndAnnouncementTabResolver(): void {
        $ytFeed = pa_portal_normalize_youtube_feed_url('UC1234567890abcdef1234');
        $this->assertSame('https://www.youtube.com/feeds/videos.xml?channel_id=UC1234567890abcdef1234', $ytFeed);

        $manual = pa_portal_parse_social_manual_items("Instagram | https://example.test/ig.jpg | Sidang Keliling Terpadu | https://instagram.com/p/abc\n");
        $this->assertCount(1, $manual);
        $this->assertSame('Instagram', $manual[0]['platform']);
        $this->assertSame('Sidang Keliling Terpadu', $manual[0]['caption']);

        $beholdJson = (string) json_encode(array(
            'posts' => array(
                array(
                    'mediaUrl'  => 'https://cdn.example.test/post1.jpg',
                    'caption'   => 'Pelayanan PTSP Hari Ini',
                    'permalink' => 'https://instagram.com/p/xyz',
                    'timestamp' => '2026-12-01T08:00:00Z',
                ),
            ),
        ));
        $igItems = pa_portal_parse_social_feed_payload($beholdJson, 'Instagram', 4);
        $this->assertCount(1, $igItems);
        $this->assertSame('https://cdn.example.test/post1.jpg', $igItems[0]['image_url']);
        $this->assertSame('Instagram', $igItems[0]['platform']);

        $rssXml = '<?xml version="1.0" encoding="UTF-8"?><feed xmlns="http://www.w3.org/2005/Atom" xmlns:yt="http://www.youtube.com/xml/schemas/2015"><entry><title>Layanan e-Court PA</title><link rel="alternate" href="https://www.youtube.com/watch?v=abc123"/><yt:videoId>abc123</yt:videoId><published>2026-12-02T09:00:00Z</published></entry></feed>';
        $ytItems = pa_portal_parse_social_feed_payload($rssXml, 'YouTube', 4);
        $this->assertCount(1, $ytItems);
        $this->assertSame('https://i.ytimg.com/vi/abc123/hqdefault.jpg', $ytItems[0]['image_url']);

        $tabMap = array(
            'satker'  => array(array('title' => 'Pengumuman Satker 1')),
            'ghaib'   => array(array('title' => 'Panggilan Ghaib 1')),
            'ma'      => array(array('title' => 'Edaran MA RI 1')),
            'badilag' => array(),
            'pta'     => array(),
        );
        $resolvedCustom = pa_portal_resolve_announcement_tabs($tabMap, 'ghaib,ma,satker,badilag,pta', 'ma', array('pta_enabled' => false));
        $this->assertSame('ma', $resolvedCustom['active_key']);
        $this->assertSame('ghaib', $resolvedCustom['tabs'][0]['key']);
        $this->assertSame('ma', $resolvedCustom['tabs'][1]['key']);

        $resolvedAuto = pa_portal_resolve_announcement_tabs(
            array('satker' => array(), 'ghaib' => array(array('title' => 'Ghaib')), 'ma' => array(), 'badilag' => array(), 'pta' => array()),
            'satker,ghaib,ma,badilag,pta',
            'auto',
            array('pta_enabled' => false)
        );
        $this->assertSame('ghaib', $resolvedAuto['active_key']);
    }

    public function testLivePtspDefaultsAndHomeBlocksSafety(): void {
        $defBlocks = pa_sinova_default_home_blocks();
        $sippDef   = null;
        foreach ($defBlocks as $blk) {
            if (($blk['type'] ?? '') === 'sipp_perkara') {
                $sippDef = $blk;
            }
        }
        $this->assertTrue(is_array($sippDef));
        $this->assertSame(5, (int) ($sippDef['config']['limit'] ?? 0));

        $sanSipp = pa_sinova_sanitize_home_blocks(array(array('type' => 'sipp_perkara')));
        $this->assertSame(5, (int) ($sanSipp[0]['config']['limit'] ?? 0));

        $presets = pa_sinova_home_layout_presets();
        $artDef  = null;
        foreach ($presets['bento_v3']['blocks'] as $blk) {
            if (($blk['type'] ?? '') === 'articles') {
                $artDef = $blk;
            }
        }
        $this->assertTrue(is_array($artDef));
        $this->assertSame('tabs', (string) ($artDef['config']['article_layout'] ?? ''));

        $sippFetch = pa_sipp_list_perkara_fetch('', 5, false);
        $this->assertFalse((bool) ($sippFetch['ok'] ?? true));
        $this->assertSame(array(), $sippFetch['items'] ?? null);
    }

    public function testMenuManagerLinkNormalizationAndSubmenuOverride(): void {
        $this->assertSame('https://capaian.pa-bintuhan.go.id/stat', pa_sinova_mm_normalize_link_url('https://capaian.pa-bintuhan.go.id/stat'));
        $this->assertSame('https://capaian.pa-bintuhan.go.id/stat', pa_sinova_mm_normalize_link_url('capaian.pa-bintuhan.go.id/stat'));
        $this->assertSame('/halaman-baru/', pa_sinova_mm_normalize_link_url('/halaman-baru/'));
        $this->assertSame('/profil-ketua/', pa_sinova_mm_normalize_link_url('profil-ketua/'));
        $this->assertSame('#bagian-atas', pa_sinova_mm_normalize_link_url('#bagian-atas'));
        $this->assertSame('', pa_sinova_mm_normalize_link_url('javascript:alert(1)'));
        $this->assertSame('', pa_sinova_mm_normalize_link_url('data:text/html,xss'));

        $GLOBALS['pa_test_posts'] = array(
            101 => array('post_type' => 'page', 'post_title' => 'Laman Asal'),
            102 => array('post_type' => 'page', 'post_title' => 'Laman Baru'),
            501 => array('post_type' => 'nav_menu_item', 'post_title' => 'Submenu Profil'),
        );
        $GLOBALS['pa_test_post_meta'] = array(
            501 => array(
                '_menu_item_type'      => 'post_type',
                '_menu_item_object'    => 'page',
                '_menu_item_object_id' => '101',
            ),
        );

        // Redirect same-tab per nav_menu_item does not overwrite sibling WP Page 101 meta
        $resRedirectSame = pa_sinova_mm_save_item_override(501, 'redirect_same', array('url' => '/halaman-khusus/'));
        $this->assertTrue(!empty($resRedirectSame['ok']));
        $this->assertSame('redirect_same', get_post_meta(501, '_pa_mm_mode', true));
        $this->assertSame('/halaman-khusus/', get_post_meta(501, '_pa_mm_url', true));
        $this->assertSame('', get_post_meta(101, '_pa_page_embed_mode', true));

        // Switching WP Page target updates _menu_item_object_id cleanly and clears override meta
        $resSwitch = pa_sinova_mm_save_item_override(501, 'switch_page', array('target_page' => 102));
        $this->assertTrue(!empty($resSwitch['ok']));
        $this->assertSame('102', get_post_meta(501, '_menu_item_object_id', true));
        $this->assertSame('', get_post_meta(501, '_pa_mm_mode', true));

        // Restoring default leaves page untouched
        $resDef = pa_sinova_mm_save_item_override(501, 'default', array());
        $this->assertTrue(!empty($resDef['ok']));
        $this->assertSame('', get_post_meta(501, '_pa_mm_mode', true));

        // Page-level embed helper supports redirect_same alongside redirect
        $resPage = pa_sinova_mm_save_page_embed(102, 'redirect_same', 'https://pa-satker.go.id/tujuan');
        $this->assertTrue(!empty($resPage['ok']));
        $this->assertSame('redirect_same', get_post_meta(102, '_pa_page_embed_mode', true));
        $this->assertSame('https://pa-satker.go.id/tujuan', get_post_meta(102, '_pa_page_embed_url', true));
    }

    public function testCategoryPostsCatalogAndSanitization(): void {
        $catalog = pa_sinova_home_block_catalog();
        $this->assertTrue(isset($catalog['category_posts']));

        $sanCat = pa_sinova_sanitize_home_blocks(array(
            array(
                'type'   => 'category_posts',
                'title'  => 'Arsip Putusan & Berita',
                'config' => array(
                    'category_slug' => 'berita-utama,artikel',
                    'exclude_cat'   => 'pengumuman',
                    'news_layout'   => 'list',
                    'show_badge'    => '1',
                    'show_more'     => '0',
                    'orderby'       => 'modified',
                    'count'         => 6,
                ),
            ),
        ));
        $this->assertCount(1, $sanCat);
        $this->assertSame('category_posts', $sanCat[0]['type']);
        $this->assertSame('berita-utama,artikel', $sanCat[0]['config']['category_slug']);
        $this->assertSame('pengumuman', $sanCat[0]['config']['exclude_cat']);
        $this->assertSame('list', $sanCat[0]['config']['news_layout']);
        $this->assertSame('1', $sanCat[0]['config']['show_badge']);
        $this->assertSame('0', $sanCat[0]['config']['show_more']);
        $this->assertSame('modified', $sanCat[0]['config']['orderby']);

        $uiCode = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $this->assertStringContainsString('class PA_Sinova_Category_Posts_Widget extends WP_Widget', $uiCode);
        $this->assertStringContainsString("add_shortcode('pa_category_posts'", $uiCode);
        $this->assertStringContainsString("if (\$source === 'all') {\n        \$source = 'pegawai';", $uiCode);
    }

    public function testV311PresetsYouTubeProBuilderSidebarVoiceAndZeroForbiddenWord(): void {
        // 1. Center logo navbar exclusive to Canopus; welcome before news; Pimpinan (w:5, compact) beside YouTube (w:7)
        $presets = pa_sinova_theme_presets_catalog();
        $this->assertSame('classic', $presets['altair']['visual']['navbar_style']);
        $this->assertSame('classic', $presets['baham']['visual']['navbar_style']);
        $this->assertSame('ma_centered', $presets['canopus']['visual']['navbar_style']);

        foreach (array('altair', 'baham', 'canopus') as $pk) {
            $blks = $presets[$pk]['blocks'];
            $yMap = array();
            $cfBlk = null;
            $ytBlk = null;
            foreach ($blks as $blk) {
                $t = (string) ($blk['type'] ?? '');
                $yMap[$t] = (int) ($blk['y'] ?? 0);
                if ($t === 'pimpinan_coverflow') {
                    $cfBlk = $blk;
                } elseif ($t === 'youtube_channel') {
                    $ytBlk = $blk;
                }
            }
            $this->assertTrue(isset($yMap['welcome'], $yMap['news'], $yMap['announcements']));
            $this->assertTrue($yMap['welcome'] < $yMap['news'], "$pk welcome must sit above news");
            $this->assertTrue($yMap['welcome'] < $yMap['announcements'], "$pk welcome must sit above announcements");
            $this->assertTrue(is_array($cfBlk) && is_array($ytBlk), "$pk must pair pimpinan_coverflow and youtube_channel");
            $this->assertSame(5, (int) ($cfBlk['w'] ?? 0));
            $this->assertSame('1', (string) ($cfBlk['config']['cf_compact'] ?? ''));
            $this->assertSame(7, (int) ($ytBlk['w'] ?? 0));
            $this->assertSame((int) $cfBlk['y'], (int) $ytBlk['y']);
        }

        // 2. YouTube playlist/feed normalizer & video ID extractor
        $this->assertSame(
            'https://www.youtube.com/feeds/videos.xml?playlist_id=PLtest1234567890abcd',
            pa_portal_normalize_youtube_feed_url('PLtest1234567890abcd')
        );
        $this->assertSame(
            'https://www.youtube.com/feeds/videos.xml?playlist_id=PLabcDEF999000111222',
            pa_portal_normalize_youtube_feed_url('https://www.youtube.com/playlist?list=PLabcDEF999000111222')
        );
        $this->assertSame(
            'https://www.youtube.com/feeds/videos.xml?channel_id=UC1234567890abcdefghij',
            pa_portal_normalize_youtube_feed_url('UC1234567890abcdefghij')
        );
        $this->assertSame('dQw4w9WgXcQ', pa_portal_extract_youtube_video_id('https://youtu.be/dQw4w9WgXcQ?t=10'));
        $this->assertSame('dQw4w9WgXcQ', pa_portal_extract_youtube_video_id('https://www.youtube.com/watch?v=dQw4w9WgXcQ'));

        // 3. Visual Builder Pro widgets & 6 new block compilers
        $widgets = pa_kd_builder_sinova_widgets();
        $this->assertTrue(isset($widgets['pa_youtube_playlist']));
        $tabsHtml = pa_kd_builder_compile_block(array(
            'type' => 'tabs',
            'data' => array('items' => "Syarat | KTP\nBiaya | Gratis Prodeo"),
        ));
        $this->assertStringContainsString('pa-kd-tab-btn', $tabsHtml);
        $cntHtml = pa_kd_builder_compile_block(array(
            'type' => 'counter',
            'data' => array('items' => '98.5% | SKM'),
        ));
        $this->assertStringContainsString('data-kd-target="98.5"', $cntHtml);
        $tlHtml = pa_kd_builder_compile_block(array(
            'type' => 'timeline',
            'data' => array('items' => 'Tahap 1 | Daftar | Via PTSP'),
        ));
        $this->assertStringContainsString('pa-kd-timeline', $tlHtml);
        $alHtml = pa_kd_builder_compile_block(array(
            'type' => 'alert',
            'data' => array('variant' => 'warning', 'title' => 'Info', 'body' => 'Cek berkas'),
        ));
        $this->assertStringContainsString('pa-kd-alert is-warning', $alHtml);
        $galHtml = pa_kd_builder_compile_block(array(
            'type' => 'gallery',
            'data' => array('items' => 'https://example.test/a.jpg | Foto A'),
        ));
        $this->assertStringContainsString('pa-kd-gal-item', $galHtml);
        $ytHtml = pa_kd_builder_compile_block(array(
            'type' => 'youtube',
            'data' => array('title' => 'Video PA', 'limit' => 5),
        ));
        $this->assertStringContainsString('[pa_youtube_playlist', $ytHtml);

        // 4. Conditional ResponsiveVoice CSP rule (empty key => NOT allowed; filled key => allowed)
        update_option('pa_sinova_starter_settings', array('csp_mode' => 'strict', 'responsivevoice_api_key' => ''));
        $hdrNoKey = pa_starter_security_headers_map(true);
        $this->assertStringNotContainsString('responsivevoice.org', $hdrNoKey['Content-Security-Policy'] ?? '');
        update_option('pa_sinova_starter_settings', array('csp_mode' => 'strict', 'responsivevoice_api_key' => 'DEMOKEY123'));
        $hdrWithKey = pa_starter_security_headers_map(true);
        $this->assertStringContainsString('code.responsivevoice.org', $hdrWithKey['Content-Security-Policy'] ?? '');
        update_option('pa_sinova_starter_settings', array());

        // 5. Forbidden word zero-match check
        $badWord = 'cika' . 'rang';
        $scanDirs = array(
            PA_SINOVA_ROOT . '/wordpress-mu-plugins',
            PA_SINOVA_ROOT . '/wordpress-plugin-wrapper',
            PA_SINOVA_ROOT . '/docs',
            PA_SINOVA_ROOT . '/site',
        );
        foreach ($scanDirs as $dir) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
            foreach ($it as $f) {
                if (!$f->isFile()) continue;
                $ext = strtolower($f->getExtension());
                if (!in_array($ext, array('php', 'html', 'js', 'css', 'md', 'txt', 'csv', 'json'), true)) continue;
                $c = (string) file_get_contents($f->getPathname());
                $this->assertFalse(stripos($c, $badWord), 'Forbidden term found in ' . $f->getPathname());
            }
        }
    }

    public function testV313PerformanceOptimizationsAndBotGuard(): void {
        // 1. Lazy admin split & admin-only module manifest
        $adminMods = pa_sinova_admin_only_module_files();
        $this->assertTrue(in_array('pa-menu-manager.php', $adminMods, true));
        $this->assertTrue(in_array('pa-survey-updater.php', $adminMods, true));
        $this->assertTrue(in_array('pa-joomla-migration-wizard.php', $adminMods, true));
        $this->assertTrue(in_array('admin/pa-sinova-hub-admin.php', pa_sinova_admin_lazy_subfiles(), true));
        $this->assertTrue(pa_sinova_load_hub_admin());
        $this->assertTrue(function_exists('pa_sinova_render_admin_page'));

        // 2. External official image WebP proxy: domain allowlist + cache-hit path (zero HTTP when allowFetch=false)
        $evil = 'https://evil.example.com/banner.png';
        $this->assertSame($evil, pa_sinova_optimize_remote_official_image_url($evil, 640, 78, true));

        $officialUrl = 'https://kepaniteraan.mahkamahagung.go.id/images/test-v313.png';
        $this->assertSame($officialUrl, pa_sinova_optimize_remote_official_image_url($officialUrl, 640, 78, false));

        $imgDir = rtrim(WP_CONTENT_DIR, '/\\') . '/cache/pa-img';
        wp_mkdir_p($imgDir);
        $cachedFile = $imgDir . '/ext-' . md5($officialUrl . '|640|78') . '.webp';
        file_put_contents($cachedFile, 'RIFFTESTWEBP');
        try {
            $hit = pa_sinova_optimize_remote_official_image_url($officialUrl, 640, 78, false);
            $this->assertStringContainsString('/cache/pa-img/ext-' . md5($officialUrl . '|640|78') . '.webp', $hit);
        } finally {
            @unlink($cachedFile);
        }

        // 2b. Scheme normalization for existing /cache/pa-img/ URLs (when cached file exists on disk) & empty fallback if purged
        $demoFile = $imgDir . '/ext-demo.webp';
        file_put_contents($demoFile, 'RIFFTESTWEBP');
        try {
            $this->assertSame(
                'https://example.test/wp-content/cache/pa-img/ext-demo.webp',
                pa_sinova_optimize_remote_official_image_url('http://example.test/wp-content/cache/pa-img/ext-demo.webp', 640, 78, false)
            );
            $this->assertSame(
                '',
                pa_sinova_optimize_remote_official_image_url('https://example.test/wp-content/cache/pa-img/ext-missing.webp', 640, 78, false)
            );
        } finally {
            @unlink($demoFile);
        }

        // 3. Expanded Anti-Bot detection (blocks aggressive bots, allows Googlebot & PA-SINOVA)
        foreach (array('Baiduspider/2.0', 'SERankingBacklinksBot/1.0', 'SpiceHarvester/1.0', 'ElevenlabsCrawler/1.0') as $botUa) {
            $this->assertTrue(pa_starter_is_blocked_ai_bot($botUa), "Expected bot block for {$botUa}");
        }
        $this->assertFalse(pa_starter_is_blocked_ai_bot('Googlebot/2.1'));
        $this->assertFalse(pa_starter_is_blocked_ai_bot('PA-SINOVA-Portal/3.3.0'));

        // 4. Lazy ACO float image & conservative speculationrules
        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $this->assertStringContainsString('class="pa-aco-float-img"', $uiSrc);
        $this->assertStringContainsString('alt="ACO Access CCTV Online" width="56" height="50" loading="lazy" decoding="async"', $uiSrc);
        $this->assertStringContainsString('wp_speculation_rules_configuration', $uiSrc);
        $this->assertStringContainsString("'eagerness' => 'conservative'", $uiSrc);
    }

    public function testV315SimtepaImportAndCspConnectSrc(): void {
        // 1. CSP connect-src must permit https://simtepa.mahkamahagung.go.id
        update_option('pa_sinova_starter_settings', array('csp_mode' => 'strict'));
        $hdr = pa_starter_security_headers_map(true);
        $csp = (string) ($hdr['Content-Security-Policy'] ?? '');
        $this->assertTrue((bool) preg_match('/connect-src[^;]*https:\/\/simtepa\.mahkamahagung\.go\.id/i', $csp));
        update_option('pa_sinova_starter_settings', array());

        // 2. SIMTEPA spreadsheet parser handles leading kop/title row & deduplicates
        $rows = array(
            array('DAFTAR PEGAWAI PENGADILAN AGAMA CONTOH'),
            array('Nama', 'Jabatan', 'Kelompok', 'NIP', 'Pangkat_Golongan', 'Pendidikan', 'TMT', 'Foto_URL', 'Riwayat_Pendidikan', 'Riwayat_Jabatan'),
            array('Dr. H. Ahmad Contoh, S.H., M.H.', 'Ketua Pengadilan Agama', 'Pimpinan', '19700101 199503 1 001', 'Pembina Utama Muda (IV/c)', 'S3 Ilmu Hukum', '01-04-2024', 'foto_ketua.jpg', 'S1 Syariah; S3 Ilmu Hukum', 'Ketua PA'),
            array('Dr. H. Ahmad Contoh, S.H., M.H.', 'Ketua Pengadilan Agama', 'Pimpinan', '19700101 199503 1 001', 'Pembina Utama Muda (IV/c)', 'S3 Ilmu Hukum', '01-04-2024', 'foto_ketua.jpg', 'S1 Syariah; S3 Ilmu Hukum', 'Ketua PA'),
            array('Dra. Hj. Siti Amanah, M.H.', 'Hakim Utama', '', '19720512 199803 2 002', 'Pembina Utama Madya (IV/d)', 'S2 Hukum Islam', '01-05-2024', 'https://example.test/hakim.jpg', 'S2 Hukum Islam', 'Hakim PA'),
        );
        $parsed = pa_portal_parse_simtepa_spreadsheet($rows, 250);
        $this->assertSame('ok', $parsed['status']);
        $this->assertCount(2, $parsed['items']);
        $this->assertSame('Pimpinan', $parsed['items'][0]['category']);
        $this->assertSame('Hakim', $parsed['items'][1]['category']);
        $this->assertSame('https://img.badilag.net/cache/foto_formal/300/foto_ketua.jpg', $parsed['items'][0]['meta']['photo']);

        // 3. SIMTEPA XLSX template builds & round-trips cleanly through spreadsheet reader
        $xlsx = pa_portal_build_simtepa_template_xlsx();
        $this->assertSame("PK\x03\x04", substr($xlsx, 0, 4));
        $tmp = tempnam(sys_get_temp_dir(), 'pa_sim_');
        $this->assertTrue(is_string($tmp) && $tmp !== '');
        file_put_contents($tmp, $xlsx);
        try {
            $read = pa_portal_read_spreadsheet_rows($tmp, 'template-pegawai-simtepa.xlsx', array('Pegawai'));
            $this->assertTrue(!empty($read['ok']));
            $rt = pa_portal_parse_simtepa_spreadsheet((array) $read['rows'], 250);
            $this->assertSame('ok', $rt['status']);
            $this->assertCount(2, $rt['items']);
        } finally {
            @unlink($tmp);
        }

        // 4. SSL diagnostic & upgraded admin import hooks exist
        $feedsSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php');
        $this->assertStringContainsString("lastStatus  = 'ssl_error'", $feedsSrc);
        $this->assertStringContainsString('cURL error 60', $feedsSrc);

        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        $this->assertStringContainsString('tpl_simtepa_xlsx', $admSrc);
        $this->assertStringContainsString('simtepa_json_paste', $admSrc);
    }

    public function testV316HeroSlidesDaftarPerkaraLipaAndSidebarLayout(): void {
        // 1. Default editorial slides & sanitasi slide teks tanpa foto paksa + validasi URL CTA
        $defSlides = pa_sinova_default_editorial_slides(array('satker_name' => 'Pengadilan Agama Contoh'));
        $this->assertCount(3, $defSlides);
        $this->assertSame('AKSES KEADILAN INKLUSIF', $defSlides[2]['kicker'] ?? '');

        $sanHero = pa_sinova_sanitize_home_blocks(array(
            array(
                'type'   => 'hero_slider',
                'config' => array(
                    'slides' => array(
                        array(
                            'image_url' => '',
                            'kicker'    => 'Slide Tanpa Foto',
                            'title'     => 'Judul Editan Admin',
                            'subtitle'  => 'Tetap tersimpan meski memakai foto utama.',
                            'cta_label' => 'Buka e-Court',
                            'link_url'  => '/e-court/',
                        ),
                        array(
                            'image_url' => '',
                            'kicker'    => 'Uji Keamanan URL',
                            'title'     => 'Tautan Tidak Aman Harus Ditolak',
                            'subtitle'  => 'XSS href check',
                            'cta_label' => 'Uji',
                            'link_url'  => 'javascript:alert(1)',
                        ),
                    ),
                ),
            ),
        ));
        $keptSlides = $sanHero[0]['config']['slides'] ?? array();
        $this->assertCount(2, $keptSlides);
        $this->assertSame('Judul Editan Admin', $keptSlides[0]['title'] ?? '');
        $this->assertSame('/e-court/', $keptSlides[0]['link_url'] ?? '');
        $this->assertSame('', $keptSlides[1]['link_url'] ?? '');

        // 2a. LIPA 1 Cetak Excel (.xls HTML) parsing untuk Daftar Perkara (privacy-safe & akurasi status)
        $xlsHtml = pa_portal_build_lipa_dummy_xls();
        $tmpXls  = tempnam(sys_get_temp_dir(), 'pa_lp_xls_') . '.xls';
        file_put_contents($tmpXls, $xlsHtml);
        try {
            $readXls = pa_portal_read_spreadsheet_rows($tmpXls, 'lipa1-dummy.xls');
            $this->assertTrue(!empty($readXls['ok']));
            $parsedLipa = pa_sipp_list_perkara_parse_spreadsheet((array) $readXls['rows'], 300);
            $this->assertSame('ok', $parsedLipa['status']);
            $this->assertSame('lipa1', $parsedLipa['format']);
            $this->assertFalse(!empty($parsedLipa['has_pihak']));
            $this->assertCount(6, $parsedLipa['items']);
            $byNomor = array();
            foreach ($parsedLipa['items'] as $it) {
                $byNomor[$it['nomor']] = $it;
            }
            $yr = wp_date('Y');
            $this->assertSame('Putus — Dikabulkan', $byNomor['10/Pdt.G/' . $yr . '/PA.Cth']['status'] ?? '');
            $this->assertSame('23 hari', $byNomor['10/Pdt.G/' . $yr . '/PA.Cth']['lama'] ?? '');
            $this->assertSame('Persidangan', $byNomor['14/Pdt.G/' . $yr . '/PA.Cth']['status'] ?? '');
        } finally {
            @unlink($tmpXls);
        }

        // 2b. Template XLSX & CSV round-trip + deduplikasi nomor perkara
        $xlsxBin = pa_sipp_list_perkara_build_template_xlsx();
        $this->assertSame("PK\x03\x04", substr($xlsxBin, 0, 4));
        $tmpXlsx = tempnam(sys_get_temp_dir(), 'pa_lp_x_') . '.xlsx';
        file_put_contents($tmpXlsx, $xlsxBin);
        try {
            $readX = pa_portal_read_spreadsheet_rows($tmpXlsx, 'template-daftar-perkara-lipa1.xlsx', array('Daftar Perkara LIPA 1'));
            $this->assertTrue(!empty($readX['ok']));
            $pX = pa_sipp_list_perkara_parse_spreadsheet((array) $readX['rows'], 300);
            $this->assertSame('ok', $pX['status']);
            $this->assertCount(4, $pX['items']);
        } finally {
            @unlink($tmpXlsx);
        }

        $csvStr = pa_sipp_list_perkara_build_template_csv();
        $this->assertStringContainsString('Nomor Perkara', $csvStr);
        $tmpCsv = tempnam(sys_get_temp_dir(), 'pa_lp_c_') . '.csv';
        file_put_contents($tmpCsv, $csvStr);
        try {
            $readC = pa_portal_read_spreadsheet_rows($tmpCsv, 'template-daftar-perkara-lipa1.csv');
            $this->assertTrue(!empty($readC['ok']));
            $dupRows   = (array) $readC['rows'];
            $dupRows[] = $dupRows[1];
            $pC = pa_sipp_list_perkara_parse_spreadsheet($dupRows, 300);
            $this->assertSame('ok', $pC['status']);
            $this->assertCount(4, $pC['items']);
        } finally {
            @unlink($tmpCsv);
        }

        // 3. Mode sumber sipp_list_source_mode = imported_first & save/clear state
        $origOpts = $GLOBALS['pa_test_options'];
        $origMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        try {
            update_option('pa_sinova_starter_settings', array(
                'sipp_url'              => 'https://sipp.pa-contoh.go.id',
                'sipp_list_source_mode' => 'imported_first',
            ), false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
            pa_sipp_list_perkara_save_imported($pX, 'lipa1-test.xlsx');
            $fetched = pa_sipp_list_perkara_fetch('', 10, false, false);
            $this->assertTrue(!empty($fetched['ok']));
            $this->assertSame('lipa1_import', $fetched['source'] ?? '');
            $this->assertCount(4, $fetched['items'] ?? array());

            pa_sipp_list_perkara_clear_imported();
            $this->assertSame(array(), pa_sipp_list_perkara_get_imported());
        } finally {
            $GLOBALS['pa_test_options']       = $origOpts;
            $GLOBALS['pa_sinova_settings_memo'] = $origMemo;
        }

        // 4. Astra narrow-container override, card clipping fix, no broken relative sidebar links, and admin v3.1.6 hooks
        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $this->assertStringContainsString('.ast-narrow-container', $uiSrc);
        $this->assertStringContainsString('--wp--custom--ast-content-width-size: 100%', $uiSrc);
        $this->assertStringContainsString('flex: 0 0 auto;', $uiSrc);
        $this->assertStringContainsString('max-height: none !important;', $uiSrc);
        $this->assertStringContainsString('.pa-sb-yt-mini', $uiSrc);
        $this->assertStringNotContainsString('./panjar-biaya/', $uiSrc);
        $this->assertStringNotContainsString('./gugatan-mandiri/', $uiSrc);

        $admSrc2 = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        $this->assertStringContainsString('pa-hero-slides-dirty', $admSrc2);
        $this->assertStringContainsString('tpl_perkara_xlsx', $admSrc2);
        $this->assertStringContainsString('import_perkara_excel', $admSrc2);
    }

    public function testV317PegawaiGroupsSimtepaAndCetakFormImport(): void {
        // 1. Pegawai group configuration: custom PPNPN label & group visibility
        $gDef = pa_portal_pegawai_group_config(array());
        $this->assertCount(7, $gDef['canonical']);
        $this->assertTrue(in_array('Fungsional', $gDef['canonical'], true));
        $this->assertTrue(in_array('Pelaksana', $gDef['canonical'], true));
        $this->assertSame('PPNPN', $gDef['labels']['PPNPN']);
        $this->assertTrue($gDef['hide_empty']);

        $gCustom = pa_portal_pegawai_group_config(array(
            'pegawai_ppnpn_label'       => 'Outsourcing',
            'pegawai_visible_groups'    => 'Pimpinan,Hakim,Fungsional,PPNPN',
            'pegawai_hide_empty_groups' => '0',
        ));
        $this->assertSame('Outsourcing', $gCustom['labels']['PPNPN']);
        $this->assertSame(array('Pimpinan', 'Hakim', 'Fungsional', 'PPNPN'), $gCustom['visible']);
        $this->assertFalse(isset($gCustom['visible_map']['Pelaksana']));
        $this->assertTrue(isset($gCustom['visible_map']['Fungsional']));
        $this->assertFalse($gCustom['hide_empty']);

        // 2. SIMTEPA group inference with URL hint + Fungsional/Pelaksana distinction
        $this->assertSame('Pelaksana', pa_portal_simtepa_infer_group('Dokumentalis Hukum', '', 'https://simtepa.mahkamahagung.go.id/share/profil_pelaksana/json/abc'));
        $this->assertSame('Fungsional', pa_portal_simtepa_infer_group('Pranata Komputer Ahli Pertama', '', ''));
        $this->assertSame('Fungsional', pa_portal_simtepa_infer_group('Arsiparis Terampil', '', 'https://simtepa.mahkamahagung.go.id/share/profil_pelaksana/json/abc'));
        $this->assertSame('PPNPN', pa_portal_simtepa_infer_group('Pramubakti / Outsourcing', '', ''));
        $this->assertSame('Kepaniteraan', pa_portal_simtepa_infer_group('Panitera Muda Hukum', '', ''));
        $this->assertSame('Kesekretariatan', pa_portal_simtepa_infer_group('Sekretaris', '', ''));

        // 3. System CA bundle helper & strict TLS enforcement in pa_portal_ssrf_safe_get()
        $this->assertTrue(function_exists('pa_portal_find_system_ca_bundle'));
        $feedsSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php');
        $this->assertStringContainsString("'sslverify'           => true", $feedsSrc);
        $this->assertStringContainsString("\$retryArgs['sslverify']       = true;", $feedsSrc);

        // 4. HTML XLS <br /> spacing fix & cetak_form.xls 9-column parsing + party masking + newest-first sorting
        $sampleCetakHtml = '<html><body><div id="konten"><table border="1">'
            . '<tr><td>No</td><td>Nomor Perkara</td><td>Tanggal Register</td><td>Klasifikasi Perkara</td><td>Para Pihak</td><td>Tahapan</td><td>Status Perkara</td><td>Lama Proses</td><td>Link</td></tr>'
            . '<tr><td>1</td><td>60/Pdt.G/2004/PA.Pn</td><td>14 Oct 2004</td><td>Kewarisan</td><td>Penggugat:<br />1.Azwar bin Ibnu Syair<br />Tergugat:<br />1.Jainis binti Janin</td><td>Eksekusi</td><td>Penetapan Teguran Eksekusi</td><td>197</td><td>detil</td></tr>'
            . '<tr><td>2</td><td>1019/Pdt.G/2026/PA.Pn</td><td>08 Dec 2026</td><td>Cerai Talak</td><td>Pemohon:<br />Rafdil bin Zulkifli<br />Termohon:<br />Novi binti Edison</td><td>Pendaftaran</td><td>Pendaftaran Perkara</td><td>1</td><td>detil</td></tr>'
            . '<tr><td>3</td><td>1022/Pdt.G/2026/PA.Pn</td><td>08 Dec 2026</td><td>Cerai Gugat</td><td>Penggugat:<br />Yenti Farialisyamsi<br />Tergugat:<br />Rinaldi</td><td>Putusan</td><td>Minutasi</td><td>15</td><td>detil</td></tr>'
            . '</table></div></body></html>';

        $xlsRead = pa_portal_read_html_xls_rows($sampleCetakHtml);
        $this->assertTrue(!empty($xlsRead['ok']));
        $this->assertStringContainsString('Pemohon: Rafdil bin Zulkifli · Termohon: Novi binti Edison', $xlsRead['rows'][2][4] ?? '');

        $maskedTxt = pa_sipp_list_perkara_mask_parties('Pemohon: Rafdil bin Zulkifli · Termohon: Novi binti Edison');
        $this->assertSame('Pemohon: R*** bin Z*** · Termohon: N*** binti E***', $maskedTxt);

        $pMasked = pa_sipp_list_perkara_parse_spreadsheet($xlsRead['rows'], 300, true);
        $this->assertSame('ok', $pMasked['status']);
        $this->assertSame('cetak_form', $pMasked['format']);
        $this->assertCount(3, $pMasked['items']);
        // Newest case on same date (1022) sorts before 1019, and 2004 is last
        $this->assertSame('1022/Pdt.G/2026/PA.Pn', $pMasked['items'][0]['nomor']);
        $this->assertSame('08 Des 2026', $pMasked['items'][0]['tanggal']);
        $this->assertSame('Putusan — Minutasi', $pMasked['items'][0]['status']);
        $this->assertSame('15 hari', $pMasked['items'][0]['lama']);
        $this->assertSame('', $pMasked['items'][0]['detail_url']);
        $this->assertSame('Penggugat: Y*** F*** · Tergugat: R***', $pMasked['items'][0]['pihak']);
        $this->assertSame('1019/Pdt.G/2026/PA.Pn', $pMasked['items'][1]['nomor']);
        $this->assertSame('60/Pdt.G/2004/PA.Pn', $pMasked['items'][2]['nomor']);
        $this->assertSame('14 Okt 2004', $pMasked['items'][2]['tanggal']);

        $pUnmasked = pa_sipp_list_perkara_parse_spreadsheet($xlsRead['rows'], 300, false);
        $this->assertSame('Pemohon: Rafdil bin Zulkifli · Termohon: Novi binti Edison', $pUnmasked['items'][1]['pihak']);

        // 5. CSS group badges & admin controls present
        $uiSrc  = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        $this->assertStringContainsString('.is-grp-fungsional', $uiSrc);
        $this->assertStringContainsString('.is-grp-pelaksana', $uiSrc);
        $this->assertStringContainsString('save_pegawai_display_settings', $admSrc);
        $this->assertStringContainsString('pegawai_ppnpn_label', $admSrc);
        $this->assertStringContainsString('pa-simtepa-autofill-btn', $admSrc);
        $this->assertStringContainsString('mask_pihak', $admSrc);
    }

    public function testV318SocialFeedAutoSyncAndCleanSettingsUi(): void {
        // 1. URL normalizer enforces HTTPS, auto-prefixes bare domains, and rejects http:// & javascript:
        $this->assertSame(
            'https://feedframer.com/api/v1/rss?api_key=demo123',
            pa_portal_normalize_social_feed_url('feedframer.com/api/v1/rss?api_key=demo123')
        );
        $this->assertSame(
            'https://feedframer.com/api/v1/rss?api_key=demo123',
            pa_portal_normalize_social_feed_url('  https://feedframer.com/api/v1/rss?api_key=demo123  ')
        );
        $this->assertSame('', pa_portal_normalize_social_feed_url('http://feedframer.com/api/v1/rss?api_key=demo123'));
        $this->assertSame('', pa_portal_normalize_social_feed_url('javascript:alert(1)'));

        // 2. FeedFramer RSS 2.0 XML payload parses image_url, caption, link_url, and date_label cleanly
        $ffXml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">'
            . '<channel><title>@pacontoh - Instagram Feed</title>'
            . '<item>'
            . '<title>Pelayanan Terpadu Satu Pintu</title>'
            . '<link>https://www.instagram.com/p/DemoPost1/</link>'
            . '<pubDate>Tue, 08 Dec 2026 04:01:15 +0000</pubDate>'
            . '<description><![CDATA[<img src="https://cdn.feedframer.com/pacontoh/demo1_media.jpg" alt="PTSP"/><p>Pelayanan prima untuk masyarakat pencari keadilan.</p>]]></description>'
            . '</item>'
            . '</channel></rss>';
        $parsed = pa_portal_parse_social_feed_payload($ffXml, 'Instagram', 8);
        $this->assertCount(1, $parsed);
        $this->assertSame('Instagram', $parsed[0]['platform']);
        $this->assertSame('https://cdn.feedframer.com/pacontoh/demo1_media.jpg', $parsed[0]['image_url']);
        $this->assertSame('https://www.instagram.com/p/DemoPost1/', $parsed[0]['link_url']);
        $this->assertSame('08 Des 2026', $parsed[0]['date_label']);
        $this->assertStringContainsString('Pelayanan prima', $parsed[0]['caption']);

        // 2b. YouTube Atom XML with <media:content type="application/x-shockwave-flash"> before <media:thumbnail> must use thumbnail, not /v/ Flash URL
        $ytXml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns:media="http://search.yahoo.com/mrss/" xmlns="http://www.w3.org/2005/Atom">'
            . '<entry>'
            . '<yt:videoId>AbCdEfGhIjK</yt:videoId>'
            . '<title>PANDUAN PENDAFTARAN PERKARA</title>'
            . '<link rel="alternate" href="https://www.youtube.com/watch?v=AbCdEfGhIjK"/>'
            . '<published>2026-12-09T03:00:00+00:00</published>'
            . '<media:group>'
            . '<media:content url="https://www.youtube.com/v/AbCdEfGhIjK?version=3" type="application/x-shockwave-flash" width="640" height="390"/>'
            . '<media:thumbnail url="https://i4.ytimg.com/vi/AbCdEfGhIjK/hqdefault.jpg" width="480" height="360"/>'
            . '</media:group>'
            . '</entry>'
            . '</feed>';
        $ytParsed = pa_portal_parse_social_feed_payload($ytXml, 'YouTube', 8);
        $this->assertCount(1, $ytParsed);
        $this->assertSame('https://i4.ytimg.com/vi/AbCdEfGhIjK/hqdefault.jpg', $ytParsed[0]['image_url']);

        // 3. Backend social feed source includes RSS Accept header, cron HTML cache purge, & shortcode fallback
        $feedsSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php');
        $this->assertStringContainsString('application/rss+xml', $feedsSrc);
        $this->assertStringContainsString("if (\$combined !== \$prevItems && function_exists('pa_sinova_purge_html_cache_files'))", $feedsSrc);
        $this->assertStringContainsString("if (empty(\$items) && !get_transient('pa_sinova_social_feed_fresh'))", $feedsSrc);

        // 4. Clean Settings & Advanced UI: novalidate, auto-sync, purge cache, hidden ticker flag, .pa-btn-lite, no visible <p class="description">
        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        $this->assertStringContainsString('<form method="post" id="pa-settings-main-form" novalidate>', $admSrc);
        $this->assertStringContainsString('<input type="hidden" name="home_show_ticker" value="0">', $admSrc);
        $this->assertStringContainsString('pa_portal_refresh_social_feeds(true);', $admSrc);
        $this->assertStringContainsString("pa_sinova_purge_html_cache_files();\n                \$notice = sprintf('Sinkronisasi Feed Media Sosial", $admSrc);
        $this->assertStringContainsString('.pa-btn-lite', $admSrc);

        $settingsStart = strpos($admSrc, "<?php elseif (\$activeTab === 'settings') :");
        $advEnd        = strpos($admSrc, "<?php else :\n            \$secLogs");
        $this->assertTrue($settingsStart !== false && $advEnd !== false && $advEnd > $settingsStart);
        $settingsAndAdvChunk = substr($admSrc, (int) $settingsStart, (int) ($advEnd - $settingsStart));
        $this->assertStringNotContainsString('class="description"', $settingsAndAdvChunk);
    }
}
