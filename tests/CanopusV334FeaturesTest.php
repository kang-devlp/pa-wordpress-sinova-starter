<?php

declare(strict_types=1);

if (!function_exists('pa_starter_totp_provisioning_uri')) {
    require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-security-hardening.php';
}
if (!function_exists('pa_portal_normalize_calendar_ics_url')) {
    require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php';
}

final class CanopusV334FeaturesTest extends PA_Sinova_TestCase {
    public function testTotpQrMultiVersionSupportsRealCourtUris(): void {
        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        try {
            update_option('pa_sinova_starter_settings', array('satker_name' => 'Pengadilan Agama Jakarta Barat Kelas IA'));
            $GLOBALS['pa_sinova_settings_memo'] = null;
            $fakeUser = new WP_User(array('ID' => 11, 'user_login' => 'agung_admin_pajb'));
            $secret   = 'LVD6UTQMYGXSVJ4CPUCYIH635G74FBPQ';
            $uri      = pa_starter_totp_provisioning_uri($fakeUser, $secret);

            $this->assertStringContainsString('otpauth://totp/', $uri);
            $this->assertStringContainsString('PA%20Jakarta%20Barat', $uri);

            // Real URI exceeds V5-L (106 bytes) and MUST produce a valid SVG (no empty QR box)
            $svg = pa_sinova_totp_qr_svg($uri);
            $this->assertStringContainsString('<svg xmlns="http://www.w3.org/2000/svg"', $svg);
            $this->assertStringContainsString('M4,4h1v1h-1z', $svg);
            $this->assertTrue((bool) preg_match('/viewBox="0 0 (\d+) \1"/', $svg, $vbM));
            $this->assertGreaterThan(44, (int) ($vbM[1] ?? 0));

            // V7..V10 range (up to 240+ bytes) must also succeed cleanly
            $longPayload = 'otpauth://totp/PA%20Contoh:' . str_repeat('a', 120) . '?secret=' . $secret . '&issuer=PA%20Contoh%20Kelas%20IA';
            $svgLong     = pa_sinova_totp_qr_svg($longPayload);
            $this->assertStringContainsString('<svg xmlns="http://www.w3.org/2000/svg"', $svgLong);
            $this->assertStringContainsString('M4,4h1v1h-1z', $svgLong);

            // Over capacity (> 271 bytes) safely returns empty string
            $this->assertSame('', pa_sinova_totp_qr_svg(str_repeat('X', 280)));
        } finally {
            $GLOBALS['pa_test_options']        = $prevOpts;
            $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
        }
    }

    public function testTurnstileAntiLockoutAndFallbackMathChallenge(): void {
        if (!function_exists('wp_rand')) {
            function wp_rand($min = 0, $max = 0) { return random_int((int) $min, (int) $max); }
        }
        if (!function_exists('wp_generate_password')) {
            function wp_generate_password($length = 12, $special_chars = true, $extra_special_chars = false) {
                return substr(bin2hex(random_bytes(max(6, (int) $length))), 0, max(1, (int) $length));
            }
        }
        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        $prevPost = $_POST;
        try {
            // Pending/unverified saved state must hold Turnstile safely off on runtime login
            update_option('pa_sinova_starter_settings', array(
                'turnstile_site_key'      => '0x4AAAAAAA_validSiteKey123',
                'turnstile_secret_key'    => '0x4AAAAAAA_validSecretKey987654',
                'turnstile_verified_hash' => 'pending',
            ));
            $GLOBALS['pa_sinova_settings_memo'] = null;
            $st = pa_starter_turnstile_config_status();
            $this->assertSame('unverified', $st['status']);
            $this->assertSame(null, pa_starter_login_turnstile());

            // Math fallback HMAC challenge verifies exact answer once and blocks replay
            $ch = pa_starter_generate_math_captcha_challenge();
            $_POST['pa_ts_fb_ans']   = (string) ($ch['a'] + $ch['b']);
            $_POST['pa_ts_fb_token'] = $ch['token'];
            $this->assertTrue(pa_starter_verify_math_captcha_submission('pa_ts_fb_ans', 'pa_ts_fb_token') === true);

            $replay = pa_starter_verify_math_captcha_submission('pa_ts_fb_ans', 'pa_ts_fb_token');
            $this->assertTrue($replay instanceof WP_Error);

            $ch2 = pa_starter_generate_math_captcha_challenge();
            $_POST['pa_ts_fb_ans']   = (string) ($ch2['a'] + $ch2['b'] + 1);
            $_POST['pa_ts_fb_token'] = $ch2['token'];
            $wrong = pa_starter_verify_math_captcha_submission('pa_ts_fb_ans', 'pa_ts_fb_token');
            $this->assertTrue($wrong instanceof WP_Error);

            $this->assertFalse(pa_starter_has_third_party_turnstile_login());

            // Third-party Turnstile plugin detection via active_plugins works on POST login before wp_scripts runs
            update_option('active_plugins', array('simple-cloudflare-turnstile/simple-cloudflare-turnstile.php'));
            $this->assertTrue(pa_starter_has_third_party_turnstile_login());
        } finally {
            $_POST                              = $prevPost;
            $GLOBALS['pa_test_options']        = $prevOpts;
            $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
        }
    }

    public function testCompactUpdateBannerContrastAndCollapsibleHighlights(): void {
        if (!function_exists('wp_nonce_field')) {
            function wp_nonce_field($action = -1, $name = '_wpnonce', $referer = true, $display = true) {
                $html = '<input type="hidden" name="' . esc_attr((string) $name) . '" value="testnonce">';
                if ($display) {
                    echo $html;
                }
                return $html;
            }
        }
        $html = pa_sinova_render_unique_update_banner(array(
            'current'           => '3.3.3',
            'latest'            => '3.3.4',
            'notice_badge'      => 'Pembaruan v3.3.4',
            'notice_title'      => 'PA SINOVA v3.3.4 — Canopus (Judul panjang dengan detail teknis) tersedia',
            'notice_highlights' => array('QR MFA multi-versi', 'Guard Turnstile anti-lockout', 'Kalender Kegiatan'),
            'sig_status'        => array('ok' => true, 'verified' => true),
        ), 'wp', 'dashboard');

        $this->assertStringContainsString('pa-upd-fold', $html);
        $this->assertStringContainsString('color:#0f172a !important', $html);
        $this->assertStringContainsString('background:#ffffff !important', $html);
        $this->assertStringContainsString('&#10004; Ed25519', $html);
        $this->assertStringContainsString('PA SINOVA v3.3.4 — Canopus tersedia', $html);
        $this->assertStringNotContainsString('<details class="pa-upd-fold" open', $html);
    }

    public function testBlockShellGapFixForTwentyTwentyFiveInnerAndHomePages(): void {
        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $this->assertStringContainsString('body.pa-sinova-block-shell .wp-site-blocks > main', $uiSrc);
        $this->assertStringContainsString('body.home.pa-sinova-block-shell .wp-site-blocks > main > .wp-block-group:first-child', $uiSrc);
        $this->assertStringContainsString('body.pa-sinova-block-shell:not(.home) .wp-site-blocks > main > .wp-block-group:first-child', $uiSrc);
        $this->assertStringContainsString('body.pa-sinova-block-shell .wp-site-blocks > header.wp-block-template-part + .wp-block-spacer', $uiSrc);
    }

    public function testKalenderKegiatanCatalogIcsParserPrivacyAndStrictCspShortcode(): void {
        $this->assertTrue(isset(pa_sinova_record_types_catalog()['kegiatan']));
        $this->assertTrue(isset(pa_sinova_home_block_catalog()['kalender_kegiatan']));
        $this->assertTrue(isset(pa_kd_builder_sinova_widgets()['pa_kalender_kegiatan']));

        // 1. ICS URL normalization + SSRF protection
        $idNorm = pa_portal_normalize_calendar_ics_url('pa.contoh@group.calendar.google.com');
        $this->assertTrue($idNorm['valid']);
        $this->assertSame('https://calendar.google.com/calendar/ical/pa.contoh%40group.calendar.google.com/public/basic.ics', $idNorm['url']);

        $embedNorm = pa_portal_normalize_calendar_ics_url('https://calendar.google.com/calendar/embed?src=humas%40pa-contoh.go.id&ctz=Asia%2FJakarta');
        $this->assertTrue($embedNorm['valid']);
        $this->assertSame('https://calendar.google.com/calendar/ical/humas%40pa-contoh.go.id/public/basic.ics', $embedNorm['url']);

        $ssrf = pa_portal_normalize_calendar_ics_url('https://127.0.0.1/cal.ics');
        $this->assertFalse($ssrf['valid']);
        $ssrf6 = pa_portal_normalize_calendar_ics_url('https://[::1]/cal.ics');
        $this->assertFalse($ssrf6['valid']);

        // 1b. build_record_payload for 'kegiatan' uses dedicated rec_kegiatan_notes and rejects invalid date range
        $badRange = pa_sinova_build_record_payload(array(
            'rec_type'   => 'kegiatan',
            'rec_title'  => 'Rapat Evaluasi',
            'rec_date'   => '2026-12-30',
            'rec_meta_2' => '2026-12-28',
        ));
        $this->assertNotEmpty($badRange['error']);

        $okKeg = pa_sinova_build_record_payload(array(
            'rec_type'                => 'kegiatan',
            'rec_title'               => 'Rapat Evaluasi Akhir Tahun',
            'rec_subtitle'            => 'Ruang Sidang Utama',
            'rec_category'            => 'Rapat & Pembinaan',
            'rec_date'                => '2026-12-29',
            'rec_meta_1'              => '09.00 WIB',
            'rec_meta_2'              => '2026-12-30',
            'rec_meta_3'              => 'https://us02web.zoom.us/j/99887766',
            'rec_kegiatan_visibility' => 'internal',
            'rec_kegiatan_notes'      => 'Pakaian PDH',
        ));
        $this->assertSame('', $okKeg['error']);
        $kegMeta = json_decode((string) $okKeg['data']['meta_json'], true);
        $this->assertSame('internal', $kegMeta['link_visibility']);
        $this->assertSame('Pakaian PDH', $kegMeta['notes']);
        $this->assertSame('2026-12-30', $kegMeta['end_date']);

        // 2. Pure-PHP RFC 5545 parser: folding, quoted colon params, single-pass unescape, UTC->WIT, all-day exclusive DTEND, Zoom privacy
        $ics = implode("\r\n", array(
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'BEGIN:VEVENT',
            'UID:ev-zoom-1',
            'ORGANIZER;SENT-BY="mailto:ketua@pa.go.id":mailto:sekretaris@pa.go.id',
            'SUMMARY:Rapat Koordinasi\\, Bulanan',
            '  Daring',
            'DTSTART:20261229T020000Z',
            'DTEND:20261229T033000Z',
            'LOCATION:Zoom Meeting',
            'DESCRIPTION:Path C:\\\\Zoom\\\\Info Link: https://us02web.zoom.us/j/1234567890?pwd=secret',
            'END:VEVENT',
            'BEGIN:VEVENT',
            'UID:ev-allday-1',
            'SUMMARY:Bimtek Pelayanan Prima',
            'DTSTART;VALUE=DATE:20261230',
            'DTEND;VALUE=DATE:20270101',
            'LOCATION:Aula Utama',
            'END:VEVENT',
            'BEGIN:VEVENT',
            'UID:ev-cancel-1',
            'SUMMARY:Agenda Dibatalkan',
            'STATUS:CANCELLED',
            'DTSTART:20261231T010000Z',
            'END:VEVENT',
            'END:VCALENDAR',
        ));
        $parsed = pa_portal_parse_ics_events($ics, 'Asia/Jayapura', 'WIT', true, strtotime('2026-12-29 00:00:00 UTC'));
        $this->assertCount(2, $parsed);
        $this->assertSame('Rapat Koordinasi, Bulanan Daring', $parsed[0]['title']);
        $this->assertStringContainsString('C:\\Zoom\\Info', $parsed[0]['notes']);
        $this->assertSame('11.00–12.30 WIT', $parsed[0]['jam']);
        $this->assertSame('Zoom / Daring', $parsed[0]['category']);
        $this->assertSame('internal', $parsed[0]['link_visibility']);
        $this->assertSame('2026-12-30', $parsed[1]['start_date']);
        $this->assertSame('2026-12-31', $parsed[1]['end_date']);
        $this->assertSame('Seharian', $parsed[1]['jam']);

        // 3. Shortcode output conforms to Strict CSP + Trusted Types (no innerHTML, nonce present)
        $prevWpdb = $GLOBALS['wpdb'] ?? null;
        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $GLOBALS['pa_test_options']['pa_portal_records_db_ver'] = defined('PA_PORTAL_RECORDS_DB_VER') ? PA_PORTAL_RECORDS_DB_VER : '1';
        $GLOBALS['wpdb'] = new class {
            public string $prefix = 'wp_';
            public function get_var($q) { return 'wp_pa_portal_records'; }
            public function get_results($q, $output = null) { return array(); }
            public function prepare($q, ...$a) { return $q; }
        };
        try {
            $out = pa_portal_render_kalender_kegiatan(array('title' => 'Kalender Kegiatan Uji'));
        } finally {
            $GLOBALS['wpdb']            = $prevWpdb;
            $GLOBALS['pa_test_options'] = $prevOpts;
        }
        $this->assertStringContainsString('pa-kcal-wrap', $out);
        $this->assertStringContainsString('Kalender Kegiatan Uji', $out);
        $this->assertStringNotContainsString('.innerHTML', $out);
        $this->assertStringNotContainsString('insertAdjacentHTML', $out);
        $this->assertStringContainsString('nonce="', $out);
    }

    public function testDropdownYellowLineFixVegaInlineBarAndJoomlaWizardImprovements(): void {
        $uiSrc  = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        $wizSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-joomla-migration-wizard.php');

        // 1. Bug #4: yellow .main-header-bar::after must not slice over dropdown text
        $this->assertStringContainsString('body.pa-sinova-classic-shell .main-header-bar:has(.menu-item.is-mega-open)::after', $uiSrc);
        $this->assertStringContainsString('html:not([data-pa-theme="dark"]) body.pa-nav-style-ma_centered.pa-sinova-classic-shell .main-header-bar::after', $uiSrc);
        $this->assertStringContainsString('z-index: 40 !important;', $uiSrc);
        $this->assertStringContainsString('align-items: stretch !important;', $uiSrc);

        // 2. Feature #5: inline_bar navbar, Opsi E Elnath, Opsi F Fomalhaut & Sirius Special Edition (D = Dubhe reserved for v4.0)
        $presets = pa_sinova_theme_presets_catalog();
        $this->assertSame(array('altair', 'baham', 'canopus', 'elnath', 'fomalhaut', 'sirius', 'custom'), array_keys($presets));
        $this->assertTrue(isset($presets['elnath']));
        $this->assertSame('inline_bar', $presets['elnath']['visual']['navbar_style'] ?? '');
        $this->assertSame('white_auto_dark', $presets['elnath']['visual']['header_top_style'] ?? '');
        $this->assertSame('Opsi E · Elnath', $presets['elnath']['label'] ?? '');
        $this->assertTrue(isset($presets['sirius']));
        $this->assertSame('Sirius ★ Edisi Spesial', $presets['sirius']['label'] ?? '');
        $this->assertSame('Custom Satker', $presets['custom']['label'] ?? '');
        $this->assertSame('inline_bar', pa_sinova_sanitize_visual_setting_value('navbar_style', 'inline_bar'));
        $this->assertStringContainsString('body.pa-nav-style-inline_bar', $uiSrc);
        $this->assertStringContainsString('initInlineBarNavbar', $uiSrc);
        $this->assertStringContainsString('value="inline_bar"', $admSrc);
        $this->assertStringContainsString('pa-twf.is-elnath', $admSrc);
        $this->assertStringContainsString('pa-twf.is-sirius', $admSrc);
        $this->assertStringNotContainsString('pa-jambi', strtolower($uiSrc));
        $this->assertStringNotContainsString('pa-jambi', strtolower($admSrc));

        // 3. Joomla Wizard real-world fixes: {module [114]} stripping & dated Alamat title matching
        $cleaned = pa_sinova_joomla_clean_tags('<p>Agenda: {module [114]} selesai.</p>');
        $this->assertStringNotContainsString('{module', $cleaned);
        $rules = pa_sinova_joomla_placeholder_rules();
        $this->assertTrue((bool) preg_match($rules['alamat-dan-kontak']['pattern'], 'Alamat 20251027'));
        $this->assertTrue((bool) preg_match('/\{(source|loadposition|loadmodule|module\s|gallery|pdf=)/i', '{module [114]}'));
        $this->assertStringContainsString('module\\s', $wizSrc);
    }

    public function testInlineBarDarkMegaSubmenuDescriptionsIconsAndLayoutHarmonization(): void {
        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        try {
            update_option('pa_sinova_starter_settings', array(
                'navbar_style'          => 'inline_bar',
                'submenu_icons_enabled' => '0',
            ));
            $GLOBALS['pa_sinova_settings_memo'] = null;

            $subItem = (object) array(
                'ID'               => 901,
                'menu_item_parent' => 10,
                'title'            => 'Pengaduan SIWAS',
                'url'              => 'https://wp.pa-contoh.go.id/pengaduan-siwas/',
                'description'      => '',
                'object'           => 'custom',
            );
            $ico = pa_sinova_resolve_nav_submenu_icon($subItem);
            $this->assertNotEmpty($ico['ico']);
            $this->assertSame('Laporkan pelanggaran kode etik atau pungutan di luar ketentuan.', pa_sinova_resolve_nav_submenu_desc($subItem));

            $topItem = (object) array(
                'ID'               => 10,
                'menu_item_parent' => 0,
                'title'            => 'Beranda',
                'url'              => 'https://wp.pa-contoh.go.id/',
                'description'      => '',
                'object'           => 'page',
            );
            $this->assertSame('', pa_sinova_resolve_nav_submenu_desc($topItem));

            $uiSrc   = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
            $sippSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sipp-list-perkara.php');
            $feedSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php');

            $this->assertStringContainsString('html.pa-nav-stuck body.pa-sinova-classic-shell:not(.pa-nav-style-ma_centered):not(.pa-nav-style-clean_flat):not(.pa-nav-style-inline_bar)', $uiSrc);
            $this->assertStringContainsString('rgba(4, 58, 42, 0.96)', $uiSrc);
            $this->assertStringContainsString('.pa-news-ino-dock', $uiSrc);
            $this->assertStringContainsString('.pa-yt-meta-card', $uiSrc);
            $this->assertStringContainsString('pa-kcal-upcoming', $feedSrc);
            $this->assertStringContainsString('pa_portal_resolve_youtube_oembed_title', $feedSrc);
            $this->assertStringContainsString('SafeLine WAF', $sippSrc);
            $this->assertStringNotContainsString('pa-jambi', strtolower($uiSrc));
            $this->assertStringNotContainsString('pa-jambi', strtolower($sippSrc));
            $this->assertStringNotContainsString('pa-jambi', strtolower($feedSrc));
        } finally {
            $GLOBALS['pa_test_options']        = $prevOpts;
            $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
        }
    }

    public function testModuleBannerOverridesShortcodePriorityAndMenuTitleSync(): void {
        if (!function_exists('pa_sinova_save_module_override')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sinova-hub.php';
        }
        if (!function_exists('pa_sinova_mm_detect_page_module_slug')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-menu-manager.php';
        }
        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevPosts = $GLOBALS['pa_test_posts'] ?? array();
        $prevMeta = $GLOBALS['pa_test_post_meta'] ?? array();
        $prevPost = $GLOBALS['post'] ?? null;
        $prevWpdb = $GLOBALS['wpdb'] ?? null;
        try {
            $GLOBALS['pa_test_options']['pa_sinova_hub_db_ver'] = defined('PA_SINOVA_HUB_DB_VER') ? PA_SINOVA_HUB_DB_VER : '2.1';
            $GLOBALS['wpdb'] = new class {
                public string $prefix = 'wp_';
                public function get_var($q) { return 'wp_pa_sinova_documents'; }
                public function get_results($q, $output = null) { return array(); }
                public function prepare($q, ...$a) { return $q; }
            };

            $pageId = 7101;
            $itemId = 7201;
            $GLOBALS['pa_test_posts'][$pageId] = array(
                'ID'           => $pageId,
                'post_type'    => 'page',
                'post_status'  => 'publish',
                'post_title'   => 'Laporan Biaya Perkara Custom Halaman',
                'post_name'    => 'biaya-perkara',
                'post_content' => '[pa_sinova_docs slug="biaya-perkara"]',
            );
            $GLOBALS['pa_test_posts'][$itemId] = array(
                'ID'           => $itemId,
                'post_type'    => 'nav_menu_item',
                'post_status'  => 'publish',
                'post_title'   => 'Laporan Biaya Perkara (LIPA 7)',
                'post_name'    => 'menu-lipa-7',
                'post_content' => '',
            );
            $GLOBALS['pa_test_post_meta'][$itemId] = array(
                '_menu_item_type'      => 'post_type',
                '_menu_item_object'    => 'page',
                '_menu_item_object_id' => (string) $pageId,
            );
            $GLOBALS['pa_test_options']['pa_sinova_seeded_pages'] = array('mod:biaya-perkara' => $pageId);

            $pgObj = get_post($pageId);
            $GLOBALS['post'] = $pgObj;

            // Priority 3: WP Page post_title fallback when no DB override is saved
            $pageFallbackHtml = do_shortcode('[pa_sinova_docs slug="biaya-perkara"]');
            $this->assertStringContainsString('Laporan Biaya Perkara Custom Halaman', $pageFallbackHtml);

            // Save DB override (partial update must preserve default_title & slug)
            $saveRes = pa_sinova_save_module_override('biaya-perkara', array(
                'title'    => 'Realisasi Biaya Perkara (LIPA 7) Satker',
                'subtitle' => 'Subjudul khusus satuan kerja yang tahan pembaruan',
                'kicker'   => 'Arsip Keuangan Perkara',
            ));
            $this->assertTrue($saveRes['ok']);
            $this->assertTrue($saveRes['has_override']);

            $modCfg = pa_sinova_module_config('biaya-perkara');
            $this->assertSame('Realisasi Biaya Perkara (LIPA 7) Satker', $modCfg['title']);
            $this->assertSame('Laporan Penggunaan Biaya Perkara (LIPA 7)', $modCfg['default_title']);
            $this->assertSame('Subjudul khusus satuan kerja yang tahan pembaruan', $modCfg['subtitle']);
            $this->assertSame('Arsip Keuangan Perkara', $modCfg['kicker']);
            $this->assertTrue($modCfg['has_override']);

            // Priority 2: DB override overrides page post_title
            $ovHtml = do_shortcode('[pa_sinova_docs slug="biaya-perkara"]');
            $this->assertStringContainsString('Realisasi Biaya Perkara (LIPA 7) Satker', $ovHtml);
            $this->assertStringContainsString('Subjudul khusus satuan kerja yang tahan pembaruan', $ovHtml);
            $this->assertStringContainsString('Arsip Keuangan Perkara', $ovHtml);

            // Priority 1: Explicit shortcode attributes win
            $scHtml = do_shortcode('[pa_sinova_docs slug="biaya-perkara" title="Judul Shortcode Eksplisit" subtitle="Subjudul Shortcode"]');
            $this->assertStringContainsString('Judul Shortcode Eksplisit', $scHtml);
            $this->assertStringContainsString('Subjudul Shortcode', $scHtml);

            // Menu Manager title sync updates post_title & module override without changing post_name slug
            $this->assertSame('biaya-perkara', pa_sinova_mm_detect_page_module_slug($pageId));
            $synced = pa_sinova_mm_sync_linked_page_title($itemId, 'Biaya Perkara & LIPA 7 Terpadu');
            $this->assertTrue($synced);
            $this->assertSame('Biaya Perkara & LIPA 7 Terpadu', $GLOBALS['pa_test_posts'][$pageId]['post_title']);
            $this->assertSame('biaya-perkara', $GLOBALS['pa_test_posts'][$pageId]['post_name']);
            $this->assertSame('Biaya Perkara & LIPA 7 Terpadu', pa_sinova_module_config('biaya-perkara')['title']);
            // Partial title sync must not erase custom subtitle
            $this->assertSame('Subjudul khusus satuan kerja yang tahan pembaruan', pa_sinova_module_config('biaya-perkara')['subtitle']);

            // Reset removes override and restores default title
            $resetRes = pa_sinova_reset_module_override('biaya-perkara', false);
            $this->assertTrue($resetRes['ok']);
            $this->assertFalse($resetRes['has_override']);
            $this->assertSame('Laporan Penggunaan Biaya Perkara (LIPA 7)', pa_sinova_module_config('biaya-perkara')['title']);
            $this->assertFalse(isset(pa_sinova_module_catalog(true)['biaya-perkara']['has_override']) && pa_sinova_module_catalog(true)['biaya-perkara']['has_override']);
        } finally {
            $GLOBALS['pa_test_options']   = $prevOpts;
            $GLOBALS['pa_test_posts']     = $prevPosts;
            $GLOBALS['pa_test_post_meta'] = $prevMeta;
            $GLOBALS['post']              = $prevPost;
            $GLOBALS['wpdb']              = $prevWpdb;
        }
    }

    public function testPanggilanGhaibUnifiedModalAcrossTemplatesAndPreviewResolver(): void {
        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        $prevWpdb = $GLOBALS['wpdb'] ?? null;
        try {
            // 1. Preview resolver covers all Drive/Docs/Image/PDF/Folder variants
            $d1 = pa_sinova_resolve_doc_preview_info('https://drive.google.com/file/d/FILE_ID_12345/view?usp=sharing');
            $this->assertSame('gdrive', $d1['kind']);
            $this->assertSame('https://drive.google.com/file/d/FILE_ID_12345/preview', $d1['preview_url']);

            $d2 = pa_sinova_resolve_doc_preview_info('https://drive.google.com/file/u/0/d/FILE_U0_987654/view');
            $this->assertSame('gdrive', $d2['kind']);
            $this->assertSame('https://drive.google.com/file/d/FILE_U0_987654/preview', $d2['preview_url']);

            $d3 = pa_sinova_resolve_doc_preview_info('https://drive.usercontent.google.com/download?id=USER_DL_876543&export=download');
            $this->assertSame('gdrive', $d3['kind']);
            $this->assertSame('https://drive.google.com/file/d/USER_DL_876543/preview', $d3['preview_url']);

            $df = pa_sinova_resolve_doc_preview_info('https://drive.google.com/drive/folders/FOLDER_ID_12345');
            $this->assertSame('folder', $df['kind']);
            $this->assertSame('', $df['preview_url']);

            $di = pa_sinova_resolve_doc_preview_info('https://pa-satker.go.id/wp-content/uploads/relaas-814.jpg');
            $this->assertSame('image', $di['kind']);
            $this->assertSame('https://pa-satker.go.id/wp-content/uploads/relaas-814.jpg', $di['preview_url']);

            $dp = pa_sinova_resolve_doc_preview_info('https://pa-satker.go.id/wp-content/uploads/relaas-814.pdf');
            $this->assertSame('pdf', $dp['kind']);

            // 2. CSP frame-src allows Google Drive redirects/sub-frames
            $origins = pa_sinova_iframe_origins();
            $this->assertTrue(in_array('https://*.google.com', $origins, true));
            $this->assertTrue(in_array('https://*.googleusercontent.com', $origins, true));

            // 3. All announcement renderers + table emit data-pa-relaas-trigger and keep announcement href on /panggilan-ghaib/
            $GLOBALS['pa_test_options']['pa_portal_records_db_ver'] = defined('PA_PORTAL_RECORDS_DB_VER') ? PA_PORTAL_RECORDS_DB_VER : '1';
            $GLOBALS['wpdb'] = new class {
                public string $prefix = 'wp_';
                public function get_var($q) { return 'wp_pa_portal_records'; }
                public function get_results($q, $output = null) {
                    return array(
                        array(
                            'id'         => 814,
                            'title'      => '814/Pdt.G/2026/PA.Lwk',
                            'subtitle'   => 'Tergugat Ghoib/Tidak Diketahui Alamatnya',
                            'category'   => 'Gugatan',
                            'event_date' => '2026-12-03',
                            'sort_order' => 1,
                            'meta_json'  => wp_json_encode(array(
                                'pihak'         => 'Tergugat Ghoib/Tidak Diketahui Alamatnya',
                                'status_pihak'  => 'Tergugat Ghoib/Tidak Diketahui Alamatnya',
                                'jenis_relaas'  => 'Relaas Pemberitahuan Putusan Ghoib',
                                'jenis_perkara' => 'Gugatan',
                                'upload_relaas' => 'Relaas Pemberitahuan Tergugat/Termohon Ghoib',
                                'status_hukum'  => 'BHT',
                                'nomor_urut'    => 1,
                                'doc_url'       => 'https://drive.google.com/file/d/15HInYmaiiqXOT2Z7M2M8RhZgcQLQJF902/view?usp=sharing',
                            )),
                        ),
                    );
                }
                public function get_row($q) { return null; }
                public function query($q) { return true; }
                public function prepare($q, ...$a) { return $q; }
            };

            $compactHtml = pa_portal_render_announcements_compact('Pengumuman & Panggilan Ghaib', 5, array('default_tab' => 'ghaib'));
            $this->assertStringContainsString('data-pa-relaas-trigger="1"', $compactHtml);
            $this->assertStringContainsString('data-pa-relaas="', $compactHtml);
            $this->assertStringContainsString('https://drive.google.com/file/d/15HInYmaiiqXOT2Z7M2M8RhZgcQLQJF902/preview', $compactHtml);
            $this->assertStringContainsString('href="https://pa-satker.go.id/panggilan-ghaib/"', $compactHtml);
            $this->assertStringNotContainsString('href="https://drive.google.com/', $compactHtml);

            $fullAnnHtml = do_shortcode('[pa_official_announcements limit="4"]');
            $this->assertStringContainsString('data-pa-relaas-trigger="1"', $fullAnnHtml);
            $this->assertStringNotContainsString('href="https://drive.google.com/', $fullAnnHtml);

            $tblHtml = do_shortcode('[pa_panggilan_ghaib]');
            $this->assertStringContainsString('pa-relaas-case-btn', $tblHtml);
            $this->assertStringContainsString('data-pa-relaas-trigger="1"', $tblHtml);
            $this->assertStringContainsString('data-pa-no-pdfcard="1"', $tblHtml);
            $this->assertStringNotContainsString('id="pa-ghaib-preview-dlg"', $tblHtml);

            $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
            $this->assertStringContainsString('<dialog id="pa-relaas-modal"', $uiSrc);
            $this->assertStringContainsString('initPaRelaasModal', $uiSrc);
            $this->assertStringNotContainsString('.innerHTML', $uiSrc);
            $this->assertStringNotContainsString('insertAdjacentHTML', $uiSrc);
        } finally {
            $GLOBALS['pa_test_options']        = $prevOpts;
            $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
            $GLOBALS['wpdb']                    = $prevWpdb;
        }
    }

    public function testSeamlessPresetRoundTripPentestAndMenuSnapshotSafety(): void {
        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        try {
            // 1. Seed custom satker state including ACO CCTV, custom-added Kalender Kegiatan, custom hero overlay, custom services, and custom HTML
            update_option('pa_sinova_starter_settings', array(
                'navbar_style'         => 'classic',
                'header_top_style'     => 'emerald',
                'accent_palette'       => 'gold',
                'custom_color_mode'    => '1',
                'custom_primary_color' => '#064e3b',
                'custom_accent_color'  => '#d97706',
                'hero_overlay_color'   => '#0f172a',
                'hero_overlay_opacity' => 42,
                'hero_layout'          => 'classic',
                'services_style'       => 'cards',
                'schedule_style'       => 'classic',
                'active_theme_preset'  => 'custom',
            ), false);
            $customBlocks = array(
                array(
                    'id'      => 'blk_hero',
                    'type'    => 'hero_slider',
                    'title'   => 'Hero Satker',
                    'x'       => 1,
                    'y'       => 1,
                    'w'       => 12,
                    'h'       => 1,
                    'enabled' => true,
                    'config'  => array(
                        'slides' => array(
                            array('title' => 'Slide Resmi PA Luwuk', 'kicker' => 'RESMI', 'subtitle' => 'Uji Transisi', 'cta_label' => 'Buka', 'link_url' => '/panggilan-ghaib/'),
                        ),
                    ),
                ),
                array(
                    'id'      => 'blk_services',
                    'type'    => 'services',
                    'title'   => 'Layanan Satker',
                    'x'       => 1,
                    'y'       => 2,
                    'w'       => 12,
                    'h'       => 1,
                    'enabled' => true,
                    'config'  => array(
                        'services_style' => 'cards',
                        'subtitle'       => 'Subjudul Layanan Khusus',
                        'items'          => array(
                            array('title' => 'Layanan Mandiri Satker', 'slug' => 'e-court', 'url' => '', 'badge' => 'Khusus', 'tip' => 'Uji', 'icon_key' => 'star', 'image_url' => '', 'new_tab' => false),
                        ),
                    ),
                ),
                array(
                    'id'      => 'blk_schedule',
                    'type'    => 'schedule',
                    'title'   => 'Jadwal Sidang',
                    'x'       => 1,
                    'y'       => 3,
                    'w'       => 12,
                    'h'       => 1,
                    'enabled' => true,
                    'config'  => array(
                        'schedule_style' => 'classic',
                        'embed_url'      => 'https://sipp.pa-luwuk.go.id/slide_sidang',
                    ),
                ),
                array(
                    'id'      => 'blk_aco_satker',
                    'type'    => 'aco_cctv',
                    'title'   => 'CCTV Ruang Sidang',
                    'x'       => 1,
                    'y'       => 4,
                    'w'       => 6,
                    'h'       => 1,
                    'enabled' => true,
                    'config'  => array(
                        'aco_url' => 'https://cctv.badilag.net/room/pa-luwuk',
                    ),
                ),
                array(
                    'id'      => 'blk_kal_satker',
                    'type'    => 'kalender_kegiatan',
                    'title'   => 'Agenda Khusus PA Luwuk',
                    'x'       => 7,
                    'y'       => 4,
                    'w'       => 6,
                    'h'       => 1,
                    'enabled' => true,
                    'config'  => array('limit' => 6, 'cal_layout' => 'compact'),
                ),
            );
            update_option('pa_sinova_home_blocks', $customBlocks, false);
            $GLOBALS['pa_sinova_settings_memo'] = null;

            // Pin an official custom snapshot (auto_backup = false)
            pa_sinova_capture_custom_theme_snapshot('Profil Resmi PA Luwuk', false);

            // Round-trip across all 5 built-in presets
            $expected = array(
                'altair'  => array('classic', 'emerald', 'gold', '0', '', 72),
                'baham'   => array('classic', 'emerald', 'gold', '0', '', 72),
                'canopus' => array('ma_centered', 'emerald', 'badilag_orange', '0', '', 72),
                'elnath'  => array('inline_bar', 'white_auto_dark', 'badilag_orange', '0', '', 72),
                'sirius'  => array('clean_flat', 'white_auto_dark', 'gold', '0', '', 72),
            );
            foreach ($expected as $presetKey => $exp) {
                $res = pa_sinova_apply_theme_preset($presetKey);
                $this->assertTrue((bool) ($res['ok'] ?? false), "Preset {$presetKey} should apply cleanly.");
                $cfgNow = pa_sinova_get_settings();
                $this->assertSame($exp[0], $cfgNow['navbar_style']);
                $this->assertSame($exp[1], $cfgNow['header_top_style']);
                $this->assertSame($exp[2], $cfgNow['accent_palette']);
                $this->assertSame($exp[3], $cfgNow['custom_color_mode']);
                $this->assertSame($exp[4], $cfgNow['hero_overlay_color']);
                $this->assertSame($exp[5], (int) $cfgNow['hero_overlay_opacity']);

                $blksNow = pa_sinova_get_home_blocks();
                $types   = array_column($blksNow, 'type');
                $this->assertTrue(in_array('aco_cctv', $types, true), "aco_cctv must survive preset {$presetKey}.");
                $this->assertTrue(in_array('kalender_kegiatan', $types, true), "custom kalender_kegiatan must survive preset {$presetKey}.");
                $sch = array_values(array_filter($blksNow, static fn ($b) => ($b['type'] ?? '') === 'schedule'));
                $this->assertSame('https://sipp.pa-luwuk.go.id/slide_sidang', $sch[0]['config']['embed_url'] ?? '');
            }

            // Switching from modified 'custom' state must NOT overwrite pinned official snapshot
            $rawCur = get_option('pa_sinova_starter_settings', array());
            $rawCur['active_theme_preset'] = 'custom';
            $rawCur['hero_overlay_color']  = '#991b1b';
            update_option('pa_sinova_starter_settings', $rawCur, false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
            pa_sinova_apply_theme_preset('elnath');

            $snapAfter = get_option('pa_sinova_custom_theme_snapshot', array());
            $this->assertSame('Profil Resmi PA Luwuk', $snapAfter['label'] ?? '');
            $this->assertSame('#0f172a', $snapAfter['visual']['hero_overlay_color'] ?? '');

            // Two-way backward-compatible aliases: stored 'deneb' -> 'sirius', apply 'deneb' -> 'sirius', apply 'vega' -> 'elnath', legacy backup 'deneb' -> 'sirius'
            $rawAlias = get_option('pa_sinova_starter_settings', array());
            $rawAlias['active_theme_preset'] = 'deneb';
            update_option('pa_sinova_starter_settings', $rawAlias, false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
            $this->assertSame('sirius', pa_sinova_get_settings()['active_theme_preset']);

            $resAliasDeneb = pa_sinova_apply_theme_preset('deneb');
            $this->assertTrue((bool) ($resAliasDeneb['ok'] ?? false));
            $this->assertSame('sirius', $resAliasDeneb['preset'] ?? '');
            $this->assertSame('sirius', pa_sinova_get_settings()['active_theme_preset']);

            $resAliasVega = pa_sinova_apply_theme_preset('vega');
            $this->assertTrue((bool) ($resAliasVega['ok'] ?? false));
            $this->assertSame('elnath', $resAliasVega['preset'] ?? '');
            $this->assertSame('elnath', pa_sinova_get_settings()['active_theme_preset']);

            update_option('pa_sinova_home_blocks_backup', array(
                'saved_at' => '30/12/2026 14:00',
                'preset'   => 'deneb',
                'visual'   => array('navbar_style' => 'clean_flat', 'header_top_style' => 'white_auto_dark'),
                'blocks'   => pa_sinova_theme_presets_catalog()['sirius']['blocks'],
            ), false);
            $resLegAlias = pa_sinova_restore_theme_backup(null);
            $this->assertTrue((bool) ($resLegAlias['ok'] ?? false));
            $this->assertSame('sirius', pa_sinova_get_settings()['active_theme_preset']);

            // Restore pinned custom preset
            $resCust = pa_sinova_apply_theme_preset('custom');
            $this->assertTrue((bool) ($resCust['ok'] ?? false));
            $cfgCust = pa_sinova_get_settings();
            $this->assertSame('1', $cfgCust['custom_color_mode']);
            $this->assertSame('#0f172a', $cfgCust['hero_overlay_color']);
            $this->assertSame(42, (int) $cfgCust['hero_overlay_opacity']);

            // Verify Elnath's default blk_kalender does NOT leak onto Canopus when satker has no custom calendar block
            $elnathDefaultBlks = pa_sinova_theme_presets_catalog()['elnath']['blocks'];
            $mergedToCanopus   = pa_sinova_merge_satker_content_into_preset_blocks(
                pa_sinova_theme_presets_catalog()['canopus']['blocks'],
                $elnathDefaultBlks,
                'canopus'
            );
            $this->assertFalse(in_array('kalender_kegiatan', array_column($mergedToCanopus, 'type'), true));

            // 2. Pentest: imported JSON blocks strip raw_html/script/onerror and protocol-relative //evil URLs
            $evilBlocks = pa_sinova_sanitize_home_blocks(array(
                array(
                    'id'      => 'blk_evil_html',
                    'type'    => 'custom',
                    'title'   => 'Evil Import',
                    'x'       => 1,
                    'y'       => 1,
                    'w'       => 12,
                    'h'       => 1,
                    'enabled' => true,
                    'config'  => array(
                        'raw_html' => '1',
                        'body'     => '<p>Halo</p><script>alert(1)</script><img src=x onerror=alert(2)><iframe src="https://pa-luwuk.go.id/embed"></iframe>',
                    ),
                ),
                array(
                    'id'      => 'blk_evil_svc',
                    'type'    => 'services',
                    'title'   => 'Svc Test',
                    'x'       => 1,
                    'y'       => 2,
                    'w'       => 12,
                    'h'       => 1,
                    'enabled' => true,
                    'config'  => array(
                        'items' => array(
                            array('title' => 'Phish', 'url' => '//evil.example/phish'),
                            array('title' => 'JS', 'url' => 'javascript:alert(1)'),
                            array('title' => 'Internal', 'url' => '/panggilan-ghaib/'),
                            array('title' => 'EAC', 'url' => 'https://eac.mahkamahagung.go.id/'),
                        ),
                    ),
                ),
            ), false, false);
            $this->assertSame('', (string) ($evilBlocks[0]['config']['raw_html'] ?? ''));
            $this->assertStringNotContainsString('<script', (string) ($evilBlocks[0]['config']['body'] ?? ''));
            $this->assertStringNotContainsString('onerror=', (string) ($evilBlocks[0]['config']['body'] ?? ''));
            $this->assertStringContainsString('[pa_iframe ', (string) ($evilBlocks[0]['config']['body'] ?? ''));
            $svcItems = $evilBlocks[1]['config']['items'];
            $this->assertSame('', $svcItems[0]['url']);
            $this->assertSame('', $svcItems[1]['url']);
            $this->assertSame('/panggilan-ghaib/', $svcItems[2]['url']);
            $this->assertSame('https://eac.mahkamahagung.go.id/', $svcItems[3]['url']);

            // 3. Menu snapshot restore preserves relative/anchor/https URLs and neutralizes javascript:
            $prevPosts     = $GLOBALS['pa_test_posts'] ?? array();
            $prevMeta      = $GLOBALS['pa_test_post_meta'] ?? array();
            $prevNextId    = $GLOBALS['pa_test_next_id'] ?? 1000;
            $prevMenuItems = $GLOBALS['pa_test_menu_items'] ?? array();
            $prevMods      = $GLOBALS['pa_test_theme_mods'] ?? array();
            try {
                $GLOBALS['pa_test_posts']      = array();
                $GLOBALS['pa_test_post_meta']  = array();
                $GLOBALS['pa_test_next_id']    = 500;
                $GLOBALS['pa_test_menu_items'] = array(99 => array());
                $snapMenu = array(
                    'menu_id'   => 99,
                    'menu_name' => 'Menu Uji',
                    'items'     => array(
                        array('title' => 'Ghaib', 'type' => 'custom', 'object' => 'custom', 'object_id' => 0, 'url' => '/panggilan-ghaib/', 'parent_idx' => -1, 'menu_order' => 1, 'item_meta' => array('mm_icon' => 'scale')),
                        array('title' => 'Anchor', 'type' => 'custom', 'object' => 'custom', 'object_id' => 0, 'url' => '#top-layanan-hukum', 'parent_idx' => 0, 'menu_order' => 2, 'item_meta' => array('mm_mode' => 'invalid_mode', 'mm_icon' => 'not_in_pack')),
                        array('title' => 'Evil', 'type' => 'custom', 'object' => 'custom', 'object_id' => 0, 'url' => 'javascript:alert(1)', 'parent_idx' => 1, 'menu_order' => 3, 'item_meta' => array()),
                    ),
                );
                $rMenu = pa_sinova_mm_restore_snapshot(99, $snapMenu);
                $this->assertTrue((bool) ($rMenu['ok'] ?? false));
                $this->assertSame(3, (int) ($rMenu['restored'] ?? 0));
                $restoredItems = $GLOBALS['pa_test_menu_items'][99] ?? array();
                $restoredUrls  = array_map(static fn ($it) => (string) ($it->url ?? ''), $restoredItems);
                $this->assertTrue(in_array('/panggilan-ghaib/', $restoredUrls, true));
                $this->assertTrue(in_array('#top-layanan-hukum', $restoredUrls, true));
                $this->assertTrue(in_array('#', $restoredUrls, true));
                $this->assertFalse(in_array('javascript:alert(1)', $restoredUrls, true));
                $this->assertSame(0, (int) ($restoredItems[0]->menu_item_parent ?? -1));
                $this->assertSame((int) ($restoredItems[0]->ID ?? -1), (int) ($restoredItems[1]->menu_item_parent ?? -2));
                $this->assertSame((int) ($restoredItems[1]->ID ?? -1), (int) ($restoredItems[2]->menu_item_parent ?? -2));
                $this->assertSame('scale', (string) ($GLOBALS['pa_test_post_meta'][$restoredItems[0]->ID]['_pa_mm_icon'] ?? ''));
                $this->assertSame('', (string) ($GLOBALS['pa_test_post_meta'][$restoredItems[1]->ID]['_pa_mm_mode'] ?? ''));
                $this->assertSame('', (string) ($GLOBALS['pa_test_post_meta'][$restoredItems[1]->ID]['_pa_mm_icon'] ?? ''));
            } finally {
                $GLOBALS['pa_test_posts']      = $prevPosts;
                $GLOBALS['pa_test_post_meta']  = $prevMeta;
                $GLOBALS['pa_test_next_id']    = $prevNextId;
                $GLOBALS['pa_test_menu_items'] = $prevMenuItems;
                $GLOBALS['pa_test_theme_mods'] = $prevMods;
            }

            // 4. Shortcode ownerMap includes pa_kalender_kegiatan & pa-ui-performance-a11y.php has zero transition: all
            $cfgSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/00-pa-sinova-config.php');
            $uiSrc  = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
            $this->assertStringContainsString("'pa_kalender_kegiatan'         => 'pa-official-feeds-and-data.php'", $cfgSrc);
            $this->assertSame(0, (int) preg_match('/transition:\s*all\b/i', $uiSrc));
        } finally {
            $GLOBALS['pa_test_options']         = $prevOpts;
            $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
        }
    }

    public function testV336BugFixesRegressionSuite(): void {
        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        $prevWpdb = $GLOBALS['wpdb'] ?? null;
        try {
            // Bug #1: Quick styles handler resets custom_color_mode unless keep_custom is chosen
            $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
            $this->assertStringContainsString("'custom_color_mode'   => \$keepCustomColor ? '1' : '0'", $admSrc);
            $this->assertStringContainsString('<option value="keep_custom" selected>', $admSrc);

            // Bug #2: Disabled custom satker blocks survive preset switches while staying disabled
            $withDisabled = pa_sinova_theme_presets_catalog()['canopus']['blocks'];
            $withDisabled[] = array(
                'id'      => 'blk_banner_ramadhan',
                'type'    => 'image_banner',
                'title'   => 'Banner Musiman',
                'x'       => 1,
                'y'       => 12,
                'w'       => 12,
                'h'       => 1,
                'enabled' => false,
                'config'  => array('image_url' => 'https://pa-contoh.go.id/banner.webp'),
            );
            $mergedDis = pa_sinova_merge_satker_content_into_preset_blocks(
                pa_sinova_theme_presets_catalog()['sirius']['blocks'],
                $withDisabled,
                'sirius'
            );
            $kept = array_values(array_filter($mergedDis, static fn ($b) => ($b['id'] ?? '') === 'blk_banner_ramadhan'));
            $this->assertCount(1, $kept, 'Disabled satker custom block must survive preset switches.');
            $this->assertFalse((bool) ($kept[0]['enabled'] ?? true), 'Disabled custom block must remain disabled.');

            // Bug #3: CSP frame-src extracts preview URLs & unified modal has no doc-preview bailout
            $extUrls = pa_sinova_extract_iframe_urls_from_text(
                '<button data-preview-url="https://arsip-eksternal.example.org/lipa7.pdf">Pratinjau</button>'
                . '{"preview_url":"https:\/\/cdn-relaas.example.net\/814.pdf"}'
            );
            $this->assertTrue(in_array('https://arsip-eksternal.example.org/lipa7.pdf', $extUrls, true));
            $this->assertTrue(in_array('https://cdn-relaas.example.net/814.pdf', $extUrls, true));

            $uiSrc  = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
            $hubSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sinova-hub.php');
            $this->assertStringNotContainsString("if(document.getElementById('pa-doc-preview-modal')) return;", $uiSrc);
            $this->assertStringContainsString('function canEmbedInFrame(', $uiSrc);
            $this->assertStringNotContainsString('id="pa-preview-modal-frame" title="Pratinjau Dokumen PDF" src="about:blank" loading="lazy"', $hubSrc);

            // Bug #4: Relative PDF path in ghaib post & dark-mode CSS / empty filter row in Relaas table
            $gp               = new WP_Post();
            $gp->ID           = 9102;
            $gp->post_title   = 'Panggilan Ghaib 814/Pdt.G/2026';
            $gp->post_content = '<p>Lampiran <a href="/wp-content/uploads/2026/12/relaas-814.pdf">Unduh Relaas</a></p>';
            $gp->post_type    = 'post';
            $gp->post_status  = 'publish';
            $gpPay = pa_portal_build_ghaib_post_modal_payload($gp);
            $this->assertSame('pdf', $gpPay['preview_kind'] ?? '');
            $this->assertStringContainsString('/wp-content/uploads/2026/12/relaas-814.pdf', (string) ($gpPay['preview_url'] ?? ''));

            $GLOBALS['pa_test_options']['pa_portal_records_db_ver'] = defined('PA_PORTAL_RECORDS_DB_VER') ? PA_PORTAL_RECORDS_DB_VER : '1';
            $GLOBALS['wpdb'] = new class {
                public string $prefix = 'wp_';
                public function get_var($q) { return 'wp_pa_portal_records'; }
                public function prepare($q, ...$args) { return $q; }
                public function get_results($q, $output = null) {
                    return array(
                        array(
                            'id'          => 1,
                            'record_type' => 'ghaib',
                            'title'       => '814/Pdt.G/2026/PA.Lwk',
                            'subtitle'    => 'Tergugat Ghoib',
                            'category'    => 'Gugatan',
                            'event_date'  => '2026-12-30',
                            'sort_order'  => 1,
                            'meta_json'   => wp_json_encode(array(
                                'jenis_relaas' => 'Relaas Pemberitahuan Putusan Ghoib',
                                'doc_url'      => 'https://drive.google.com/file/d/1AbCdEfGhIjKl/view',
                            )),
                        ),
                    );
                }
            };
            $tblHtml  = pa_portal_render_panggilan_relaas_table(array('jenis' => 'all', 'limit' => 20));
            $feedsSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php');
            $this->assertStringContainsString('pa-relaas-empty-filter', $tblHtml);
            $this->assertStringContainsString('html[data-pa-theme="dark"] .pa-relaas-pill', $feedsSrc);
            $this->assertStringNotContainsString('style="padding:6px 12px;border-radius:999px', $tblHtml);

            // Bug #5: demo.css has zero transition: all & demo.js differentiates Elnath split hero
            $demoCss = (string) file_get_contents(PA_SINOVA_ROOT . '/site/assets/demo.css');
            $demoJs  = (string) file_get_contents(PA_SINOVA_ROOT . '/site/assets/demo.js');
            $this->assertSame(0, (int) preg_match('/transition:\s*all\b/i', $demoCss));
            $this->assertStringContainsString("var isElnath = state.preset === 'elnath';", $demoJs);
            $this->assertStringContainsString("if (key === 'deneb') return 'sirius';", $demoJs);
        } finally {
            $GLOBALS['pa_test_options']         = $prevOpts;
            $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
            $GLOBALS['wpdb']                    = $prevWpdb;
        }
    }

    public function testV337WafSafeUploadParamsErrorSubrequestGuardAndGdriveMultiAccountUrls(): void {
        if (!function_exists('pa_home_page_cache_is_early_eligible')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-home-page-cache.php';
        }

        // 1. Outgoing query params and form field names in wordpress-mu-plugins must never emit WAF-triggering 'slot' params
        $phpFiles = array_merge(
            glob(PA_SINOVA_ROOT . '/wordpress-mu-plugins/*.php') ?: array(),
            glob(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/*.php') ?: array()
        );
        foreach ($phpFiles as $pf) {
            $src = (string) file_get_contents($pf);
            $rel = str_replace(PA_SINOVA_ROOT . '/', '', $pf);
            $filtered = str_replace(
                array(
                    "unset(\$_GET['slot_slug']);",
                    "isset(\$_GET['slot_slug']) ? sanitize_key((string) \$_GET['slot_slug'])",
                    "isset(\$_GET['slot_year']) ? (int) \$_GET['slot_year']",
                ),
                '',
                $src
            );
            $this->assertStringNotContainsString('view=slots', $filtered, "Found view=slots in {$rel}");
            $this->assertStringNotContainsString("'slot_slug'", $filtered, "Found outgoing slot_slug in {$rel}");
            $this->assertStringNotContainsString("'slot_year'", $filtered, "Found outgoing slot_year in {$rel}");
            $this->assertStringNotContainsString('name="slot_', $filtered, "Found form input name=\"slot_* in {$rel}");
            $this->assertStringNotContainsString('slot_slug=', $filtered, "Found slot_slug= URL in {$rel}");
            $this->assertStringNotContainsString('slot_year=', $filtered, "Found slot_year= URL in {$rel}");
        }
        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        $this->assertStringContainsString("'view'     => 'grid'", $admSrc);
        $this->assertStringContainsString('name="mod_slug"', $admSrc);
        $this->assertStringContainsString('name="mod_year"', $admSrc);

        // 2. Google Drive / Docs multi-account /u/N/ URL normalization and smart iframe preview conversion
        $u2File = 'https://drive.google.com/file/u/2/d/1oI4AHZzIDVKEqyvkX-yaCUiQIryRMrvj/view';
        $canon  = 'https://drive.google.com/file/d/1oI4AHZzIDVKEqyvkX-yaCUiQIryRMrvj/view';
        $this->assertSame($canon, pa_sinova_normalize_external_doc_url($u2File));
        $this->assertSame(
            'https://drive.google.com/drive/folders/1AbCdEfGhIj',
            pa_sinova_normalize_external_doc_url('http://drive.google.com/drive/u/3/folders/1AbCdEfGhIj')
        );
        $this->assertSame(
            'https://docs.google.com/document/d/1DocId12345/edit',
            pa_sinova_normalize_external_doc_url('https://docs.google.com/u/1/document/d/1DocId12345/edit')
        );
        $info = pa_sinova_resolve_doc_preview_info($u2File, false);
        $this->assertSame('gdrive', $info['kind']);
        $this->assertSame($canon, $info['open_url']);
        $this->assertSame('https://drive.google.com/file/d/1oI4AHZzIDVKEqyvkX-yaCUiQIryRMrvj/preview', $info['preview_url']);

        $prevCheck = pa_sinova_render_smart_iframe($u2File, 'Laporan Tahunan 2025', 480);
        $this->assertStringContainsString('https://drive.google.com/file/d/1oI4AHZzIDVKEqyvkX-yaCUiQIryRMrvj/preview', $prevCheck);
        $docFrame = pa_sinova_render_smart_iframe('https://docs.google.com/u/2/document/d/1DocId12345/edit', 'Dokumen Uji', 480);
        $this->assertStringContainsString('https://docs.google.com/document/d/1DocId12345/preview', $docFrame);

        // 3. ErrorDocument 403/404 subrequest guard in pa-home-page-cache.php
        $prevServer = $_SERVER;
        try {
            $_SERVER['REQUEST_METHOD'] = 'GET';
            $_SERVER['REQUEST_URI']    = '/laporan-tahunan/';
            $_SERVER['QUERY_STRING']   = '';
            $_SERVER['HTTP_HOST']      = (string) parse_url(home_url('/'), PHP_URL_HOST);
            $_SERVER['HTTPS']          = (parse_url(home_url('/'), PHP_URL_SCHEME) === 'https') ? 'on' : 'off';
            $_COOKIE                   = array();

            unset($_SERVER['REDIRECT_STATUS'], $_SERVER['REDIRECT_REDIRECT_STATUS']);
            $this->assertFalse(pa_home_page_cache_is_error_subrequest());

            $_SERVER['REDIRECT_STATUS'] = '403';
            $this->assertTrue(pa_home_page_cache_is_error_subrequest());

            $_SERVER['REDIRECT_STATUS'] = '404';
            $this->assertTrue(pa_home_page_cache_is_error_subrequest());

            unset($_SERVER['REDIRECT_STATUS']);
            $_SERVER['REDIRECT_REDIRECT_STATUS'] = '403';
            $this->assertTrue(pa_home_page_cache_is_error_subrequest());

            unset($_SERVER['REDIRECT_REDIRECT_STATUS']);
            $_SERVER['REDIRECT_STATUS'] = '200';
            $this->assertFalse(pa_home_page_cache_is_error_subrequest());

            $cacheSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-home-page-cache.php');
            $this->assertStringContainsString('if (pa_home_page_cache_is_error_subrequest()) {', $cacheSrc);
            $this->assertStringContainsString('status_header(200);', $cacheSrc);
            $this->assertStringContainsString('!pa_home_page_cache_is_error_subrequest()', $cacheSrc);
        } finally {
            $_SERVER = $prevServer;
        }
    }

    public function testV338FomalhautPresetKineticStatsArchRailsAndTelemetry(): void {
        $presets = pa_sinova_theme_presets_catalog();
        $this->assertTrue(isset($presets['fomalhaut']));
        $fom = $presets['fomalhaut'];
        $this->assertSame('Opsi F · Fomalhaut', $fom['label'] ?? '');
        $this->assertSame('panorama_dock', $fom['visual']['hero_layout'] ?? '');
        $this->assertSame('floating_dock', $fom['visual']['services_style'] ?? '');
        $this->assertSame('clean_flat', $fom['visual']['navbar_style'] ?? '');
        $this->assertSame('white_auto_dark', $fom['visual']['header_top_style'] ?? '');
        $this->assertSame('panorama_dock', pa_sinova_normalize_hero_layout('panorama_dock'));
        $fomStats = array_values(array_filter($fom['blocks'], static fn ($b) => ($b['type'] ?? '') === 'stats'));
        $this->assertSame('kinetic_deck', $fomStats[0]['config']['stats_style'] ?? '');

        $prevOpts = $GLOBALS['pa_test_options'];
        $prevMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        $prevWpdb = $GLOBALS['wpdb'] ?? null;
        try {
            update_option('pa_portal_records_db_ver', PA_PORTAL_RECORDS_DB_VER, false);
            if (defined('PA_SINOVA_HUB_DB_VER')) {
                update_option('pa_sinova_hub_db_ver', PA_SINOVA_HUB_DB_VER, false);
            }
            $GLOBALS['wpdb'] = new class {
                public string $prefix = 'wp_';
                public function prepare(string $q, ...$args): string { return $q; }
                public function get_results(string $q, $output = null): array { return array(); }
                public function get_var(string $q) { return null; }
                public function get_col(string $q): array { return array(); }
                public function get_row(string $q, $output = null) { return null; }
                public function query(string $q) { return 1; }
                public function insert(string $t, array $d) { return 1; }
                public function update(string $t, array $d, array $w) { return 1; }
                public function esc_like(string $s): string { return addcslashes($s, '_%\\'); }
                public function get_charset_collate(): string { return 'DEFAULT CHARACTER SET utf8mb4'; }
            };
            update_option('pa_sinova_starter_settings', array(
                'satker_name'         => 'Pengadilan Agama Uji Fomalhaut',
                'hero_layout'         => 'panorama_dock',
                'services_style'      => 'floating_dock',
                'active_theme_preset' => 'fomalhaut',
                'home_hero_title'     => 'Portal Peradilan Modern Transparan & Hidup',
                'sipp_slide_url'      => 'https://sipp.pa-uji.go.id/slide_sidang',
            ), false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
            $cfg = pa_sinova_get_settings();

            // 1. Panorama dock hero renders HUD, Bezier waves & two-tone gold title without .innerHTML
            $heroHtml = pa_sinova_render_home_hero_or_slider($cfg, array('type' => 'hero_slider', 'config' => array('autoplay_sec' => 6)));
            $this->assertStringContainsString('pa-hero-panorama', $heroHtml);
            $this->assertStringContainsString('pa-hp-hud', $heroHtml);
            $this->assertStringContainsString('pa-hp-waves', $heroHtml);
            $this->assertStringContainsString('pa-hp-gold', $heroHtml);
            $this->assertStringNotContainsString('.innerHTML', $heroHtml);

            // 2. Floating dock services block
            $svcHtml = pa_sinova_render_home_block_item(array(
                'type'   => 'services',
                'title'  => 'Layanan Utama',
                'w'      => 12,
                'config' => array('services_style' => 'floating_dock', 'items' => pa_sinova_sirius_default_service_items()),
            ), $cfg);
            $this->assertStringContainsString('pa-svc-floating-dock', $svcHtml);
            $this->assertStringContainsString('pa-sfd-card', $svcHtml);

            // 3. Kinetic Statistics Deck (3D Isometric + 5-Ring Radial + Wave Bars + Sparkline)
            $sampleRows = array(
                array('title' => 'Januari 2026', 'event_date' => '2026-01-01', 'meta_json' => wp_json_encode(array('sisa_lalu' => 25, 'diterima' => 110, 'diputus' => 98, 'ecourt' => 104, 'sisa' => 37, 'gugatan' => 90, 'permohonan' => 20))),
                array('title' => 'Februari 2026', 'event_date' => '2026-02-01', 'meta_json' => wp_json_encode(array('sisa_lalu' => 37, 'diterima' => 124, 'diputus' => 115, 'ecourt' => 120, 'sisa' => 46, 'gugatan' => 100, 'permohonan' => 24))),
            );
            $kdHtml = pa_portal_render_statistik_kinetic_deck('Statistik Perkara', $sampleRows, 2026, 'https://example.test/statistik-perkara/', 'portal');
            $this->assertStringContainsString('pa-kd-iso-svg', $kdHtml);
            $this->assertStringContainsString('pa-kd-radial-svg', $kdHtml);
            $this->assertStringContainsString('pa-kd-wave-bars', $kdHtml);
            $this->assertStringContainsString('pa-kd-spark-draw', $kdHtml);
            $this->assertStringContainsString('data-pa-kd-col="12"', $kdHtml);
            $this->assertStringNotContainsString('.innerHTML', $kdHtml);

            // 4. Beranda renders architectural glowing double rails under Fomalhaut
            update_option('pa_sinova_home_blocks', $fom['blocks'], false);
            $berandaHtml = pa_sinova_render_beranda();
            $this->assertStringContainsString('has-arch-rails', $berandaHtml);
            $this->assertStringContainsString('pa-arch-rails-svg', $berandaHtml);

            // 5. Non-destructive preset switching preserves custom blocks & prevents default blk_kalender leak onto Sirius/Canopus
            $customBlocks = array(
                array('id' => 'blk_hero', 'type' => 'hero_slider', 'title' => 'Hero', 'x' => 1, 'y' => 1, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('slides' => array(array('image_url' => 'https://example.test/custom-hero.jpg', 'title' => 'Slide Kustom')))),
                array('id' => 'blk_sch', 'type' => 'schedule', 'title' => 'Jadwal', 'x' => 1, 'y' => 2, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('embed_url' => 'https://sipp.pa-uji.go.id/slide_sidang')),
                array('id' => 'blk_my_custom', 'type' => 'custom', 'title' => 'Blok Saya', 'x' => 1, 'y' => 3, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('content' => 'Halo Fomalhaut')),
            );
            update_option('pa_sinova_home_blocks', $customBlocks, false);
            $resFom = pa_sinova_apply_theme_preset('fomalhaut');
            $this->assertTrue((bool) ($resFom['ok'] ?? false));
            $afterFom = pa_sinova_get_home_blocks();
            $this->assertTrue(count(array_filter($afterFom, static fn ($b) => ($b['id'] ?? '') === 'blk_my_custom')) === 1);
            $this->assertTrue(count(array_filter($afterFom, static fn ($b) => ($b['type'] ?? '') === 'kalender_kegiatan')) === 1);

            $resSir = pa_sinova_apply_theme_preset('sirius');
            $this->assertTrue((bool) ($resSir['ok'] ?? false));
            $afterSir = pa_sinova_get_home_blocks();
            $this->assertTrue(count(array_filter($afterSir, static fn ($b) => ($b['id'] ?? '') === 'blk_my_custom')) === 1);
            $this->assertTrue(count(array_filter($afterSir, static fn ($b) => ($b['type'] ?? '') === 'kalender_kegiatan')) === 0);

            // 6. Demo CSS/HTML/JS & telemetry payload checks
            $demoCss   = (string) file_get_contents(PA_SINOVA_ROOT . '/site/assets/demo.css');
            $stylesCss = (string) file_get_contents(PA_SINOVA_ROOT . '/site/assets/styles.css');
            $demoHtml  = (string) file_get_contents(PA_SINOVA_ROOT . '/site/demo.html');
            $cfgSrc    = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/00-pa-sinova-config.php');
            $uiSrc     = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
            $this->assertSame(0, (int) preg_match('/transition:\s*all\b/i', $demoCss));
            $this->assertSame(0, (int) preg_match('/transition:\s*all\b/i', $stylesCss));
            $this->assertStringContainsString('data-demo-preset="fomalhaut"', $demoHtml);
            $this->assertStringContainsString("'theme_preset'", $cfgSrc);
            $this->assertStringNotContainsString('.innerHTML', $uiSrc);
        } finally {
            $GLOBALS['pa_test_options']         = $prevOpts;
            $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
            $GLOBALS['wpdb']                    = $prevWpdb;
        }
    }
}
