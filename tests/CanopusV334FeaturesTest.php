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
}
