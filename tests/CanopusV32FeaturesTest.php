<?php

declare(strict_types=1);

if (!class_exists('WP_User')) {
    class WP_User {
        public int $ID = 1;
        public string $user_login = 'admin';
        public function __construct($data = array()) {
            if (is_array($data)) {
                foreach ($data as $k => $v) {
                    $this->$k = $v;
                }
            }
        }
    }
}
if (!function_exists('wp_doing_cron')) {
    function wp_doing_cron() { return false; }
}
if (!function_exists('wp_schedule_single_event')) {
    function wp_schedule_single_event($timestamp, $hook, $args = array()) { return true; }
}
if (!function_exists('wp_upload_dir')) {
    function wp_upload_dir() {
        return array(
            'basedir' => WP_CONTENT_DIR . '/uploads',
            'baseurl' => content_url('/uploads'),
        );
    }
}
if (!function_exists('selected')) {
    function selected($selected, $current = true, $echo = true) {
        $out = ((string) $selected === (string) $current) ? ' selected="selected"' : '';
        if ($echo) {
            echo $out;
        }
        return $out;
    }
}
if (!function_exists('get_the_title')) {
    function get_the_title($post = 0) {
        return ($post instanceof WP_Post) ? (string) $post->post_title : '';
    }
}
if (!function_exists('get_permalink')) {
    function get_permalink($post = 0) {
        return ($post instanceof WP_Post) ? home_url('/' . ltrim((string) $post->post_name, '/') . '/') : home_url('/');
    }
}
if (!function_exists('wp_trim_words')) {
    function wp_trim_words($text, $num_words = 55, $more = '...') {
        $plain = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $text)));
        if ($plain === '') {
            return '';
        }
        $words = explode(' ', $plain);
        $limit = max(1, (int) $num_words);
        if (count($words) <= $limit) {
            return $plain;
        }
        return implode(' ', array_slice($words, 0, $limit)) . (string) $more;
    }
}

final class CanopusV32FeaturesTest extends PA_Sinova_TestCase {
    public function testV32BlockThemeCenteringAndPegawaiColumnCaps(): void {
        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');

        // Block theme inner layout must stay centered at max-width 1200px rather than shifting flush-left
        $this->assertStringContainsString('body.pa-sinova-block-shell:not(.home) .wp-block-post-content > .pa-inner-layout', $uiSrc);
        $this->assertStringContainsString('max-width: 1200px !important;', $uiSrc);
        $this->assertStringContainsString('margin-left: auto !important;', $uiSrc);
        $this->assertStringContainsString('margin-right: auto !important;', $uiSrc);

        // Employee card grid capped at 3 columns (full width) and 2 columns beside sidebar
        $this->assertStringContainsString("grid-template-columns: repeat(3, minmax(0, 1fr));", $uiSrc);
        $this->assertStringContainsString('.pa-inner-layout .pa-pegawai-grid {', $uiSrc);
        $this->assertStringContainsString("grid-template-columns: repeat(2, minmax(0, 1fr));", $uiSrc);
    }

    public function testV32WhiteAdaptiveHeaderSiriusPresetAndCleanCivic(): void {
        $presets = pa_sinova_theme_presets_catalog();
        $this->assertTrue(isset($presets['deneb']));
        $this->assertSame('clean_flat', $presets['deneb']['visual']['navbar_style'] ?? '');
        $this->assertSame('white_auto_dark', $presets['deneb']['visual']['header_top_style'] ?? '');
        $this->assertSame('clean_civic', $presets['deneb']['visual']['services_style'] ?? '');
        $this->assertSame('clean_feed', $presets['deneb']['visual']['schedule_style'] ?? '');

        $svcCat = pa_sinova_services_style_catalog();
        $this->assertTrue(isset($svcCat['clean_civic']));

        $this->assertSame('clean_flat', pa_sinova_sanitize_visual_setting_value('navbar_style', 'clean_flat'));
        $this->assertSame('white_auto_dark', pa_sinova_sanitize_visual_setting_value('header_top_style', 'white_auto_dark'));
        $this->assertSame('emerald', pa_sinova_sanitize_visual_setting_value('header_top_style', 'invalid'));
        $this->assertSame('clean_feed', pa_sinova_sanitize_visual_setting_value('schedule_style', 'clean_feed'));

        $cardsHtml = pa_sinova_render_services_clean_civic(
            array(
                array('title' => 'Statistik Perkara', 'badge' => 'Grafik keadaan perkara', 'url' => 'https://example.test/statistik-perkara/', 'icon_key' => 'chart'),
                array('title' => 'EAC', 'badge' => 'Elektronik Akta Cerai', 'url' => 'https://example.test/eac/', 'icon_key' => 'eac_badge'),
                array('title' => 'Pengaduan', 'badge' => 'Laporkan melalui SIWAS MA', 'url' => 'https://siwas.mahkamahagung.go.id/', 'icon_key' => 'siwas_badge'),
            ),
            'Layanan Utama',
            '',
            static fn ($slug) => 'https://example.test/' . $slug . '/'
        );
        $this->assertStringContainsString('pa-svc-clean-civic', $cardsHtml);
        $this->assertStringContainsString('pa-scc-grid', $cardsHtml);
        $this->assertStringContainsString('<svg', $cardsHtml);
        $this->assertStringNotContainsString('href="#"', $cardsHtml);

        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $this->assertStringContainsString('pa-hdr-top-white', $uiSrc);
        $this->assertStringContainsString('html[data-pa-theme="dark"] body.pa-hdr-top-white', $uiSrc);
        $this->assertStringContainsString('data-pa-sched-feed', $uiSrc);
        $this->assertStringContainsString('initPaSchedFeedToggle', $uiSrc);
    }

    public function testV32SippWebStatistikParserAndEcourtRecordPayload(): void {
        if (!function_exists('pa_portal_parse_sipp_web_statistik_html')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php';
        }

        $sippHtml = '<html><body><table>'
            . '<thead><tr><th>No</th><th>Klasifikasi</th><th>Sisa Bulan Lalu</th><th>Perkara Masuk</th><th>Putus</th><th>Minutasi</th><th>Belum Minutasi</th><th>Sisa</th></tr></thead>'
            . '<tbody>'
            . '<tr><td>1</td><td>Cerai Gugat</td><td>12</td><td>45</td><td>38</td><td>35</td><td>3</td><td>19</td></tr>'
            . '<tr><td>2</td><td>Cerai Talak</td><td>5</td><td>15</td><td>12</td><td>11</td><td>1</td><td>8</td></tr>'
            . '<tr><td>3</td><td>Permohonan</td><td>2</td><td>20</td><td>18</td><td>18</td><td>0</td><td>4</td></tr>'
            . '<tr><td colspan="2">Jumlah</td><td>19</td><td>80</td><td>68</td><td>64</td><td>4</td><td>31</td></tr>'
            . '</tbody></table></body></html>';

        $parsed = pa_portal_parse_sipp_web_statistik_html($sippHtml, 11, 2026);
        $this->assertSame('ok', $parsed['status']);
        $item = $parsed['item'] ?? array();
        $meta = json_decode((string) ($item['meta_json'] ?? '{}'), true);
        $this->assertSame('November 2026', $item['title'] ?? '');
        $this->assertSame(19, (int) ($meta['sisa_lalu'] ?? -1));
        $this->assertSame(80, (int) ($meta['diterima'] ?? -1));
        $this->assertSame(99, (int) ($meta['beban'] ?? -1));
        $this->assertSame(68, (int) ($meta['diputus'] ?? -1));
        $this->assertSame(64, (int) ($meta['minutasi'] ?? -1));
        $this->assertSame(31, (int) ($meta['sisa'] ?? -1));
        $this->assertSame(60, (int) ($meta['gugatan'] ?? -1));
        $this->assertSame(20, (int) ($meta['permohonan'] ?? -1));

        // Rekap spreadsheet with E-Court column
        $rekap = pa_portal_parse_statistik_spreadsheet(array(
            array('Periode', 'Tahun', 'Sisa Lalu', 'Diterima', 'Diputus', 'E-Court', 'Sisa', 'Keterangan'),
            array('November 2026', '2026', '57', '92', '85', '90', '64', 'Rekap Dummy'),
        ));
        $this->assertSame('ok', $rekap['status']);
        $rMeta = $rekap['items'][0]['meta'] ?? array();
        $this->assertSame(90, (int) ($rMeta['ecourt'] ?? -1));

        // Manual record payload saves rec_meta_4_ecourt cleanly
        $built = pa_sinova_build_record_payload(array(
            'rec_type'          => 'statistik',
            'rec_title'         => 'November 2026',
            'rec_category'      => '2026',
            'rec_meta_1'        => '100',
            'rec_meta_2'        => '85',
            'rec_meta_3'        => '35',
            'rec_meta_4_ecourt' => '98',
            'rec_date'          => '2026-11-30',
        ));
        $this->assertSame('', $built['error']);
        $bMeta = json_decode((string) ($built['data']['meta_json'] ?? '{}'), true);
        $this->assertSame(98, (int) ($bMeta['ecourt'] ?? -1));
    }

    public function testV32FolderExplorerAndZonaIntegritasCatalog(): void {
        if (!function_exists('pa_sinova_module_prefers_explorer')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sinova-hub.php';
        }

        $this->assertTrue(pa_sinova_module_prefers_explorer('dipa'));
        $this->assertTrue(pa_sinova_module_prefers_explorer('zona-integritas'));
        $this->assertTrue(pa_sinova_module_prefers_explorer('lkjip'));
        $this->assertFalse(pa_sinova_module_prefers_explorer('lra'));

        $zi = pa_sinova_zi_structure_catalog();
        $this->assertCount(6, $zi);
        foreach ($zi as $areaIdx => $area) {
            $this->assertNotEmpty($area['pemenuhan'] ?? array(), "Area {$areaIdx} must define Pemenuhan folders.");
            $this->assertNotEmpty($area['reform'] ?? array(), "Area {$areaIdx} must define Reform folders.");
        }

        $hubSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sinova-hub.php');
        $this->assertStringContainsString('pa_sinova_render_year_explorer', $hubSrc);
        $this->assertStringNotContainsString('href="#"', $hubSrc);

        // Explorer preview helper & live execution on synthetic populated rows (fixes HTTP 500)
        $this->assertTrue(function_exists('pa_sinova_build_preview_url'));
        $this->assertSame('https://example.test/berkas.pdf', pa_sinova_build_preview_url('https://example.test/berkas.pdf'));
        $this->assertSame('https://drive.google.com/file/d/DEMO123ABC/preview', pa_sinova_build_preview_url('https://drive.google.com/file/d/DEMO123ABC/view'));
        $this->assertSame('https://drive.google.com/file/d/DEMO456XYZ/preview', pa_sinova_build_preview_url('https://drive.google.com/open?id=DEMO456XYZ'));

        $renderedExp = pa_sinova_render_year_explorer(
            2026,
            array('DOKUMEN DIPA'),
            array(
                2026 => array(
                    'DOKUMEN DIPA' => array(
                        'TAHUNAN' => array(
                            'doc_url'     => 'https://drive.google.com/file/d/DEMO123ABC/view',
                            'title'       => 'DIPA Tahun 2026',
                            'source_type' => 'external',
                            'updated_at'  => '2026-12-08 09:00:00',
                        ),
                        'REV1' => array(
                            'doc_url'     => 'https://example.test/dipa-rev1.pdf',
                            'title'       => 'DIPA Revisi 1',
                            'source_type' => 'wp_pdf',
                            'updated_at'  => '2026-12-08 10:00:00',
                        ),
                    ),
                ),
            ),
            'DIPA',
            array('TAHUNAN' => array('label' => 'Dokumen Tahunan')),
            true
        );
        $this->assertStringContainsString('DIPA Tahun 2026', $renderedExp);
        $this->assertStringContainsString('DIPA Revisi 1', $renderedExp);
        $this->assertStringContainsString('https://drive.google.com/file/d/DEMO123ABC/preview', $renderedExp);
    }

    public function testV321HotfixSecurityStrictCspAndBlockSanitization(): void {
        if (!function_exists('pa_sinova_cs_sanitize_css')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-content-studio.php';
        }
        $dirtyCss = 'a{color:red}</sty</style>le><scr<script>ipt>alert(1)</script>expression(alert(1))@import url(x);';
        $cleanCss = pa_sinova_cs_sanitize_css($dirtyCss);
        $this->assertStringNotContainsString('<', $cleanCss);
        $this->assertStringNotContainsString('>', $cleanCss);
        $this->assertStringNotContainsString('@import', strtolower($cleanCss));

        // Strict CSP Trusted Types: [pa_statistik_perkara] script must not use raw .innerHTML
        $feedsSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php');
        $statStart = strpos($feedsSrc, "add_shortcode('pa_statistik_perkara'");
        $statEnd   = strpos($feedsSrc, '// Strip Ringkasan Kinerja (KPI Bar)', (int) $statStart);
        $statChunk = ($statStart !== false && $statEnd !== false) ? substr($feedsSrc, $statStart, $statEnd - $statStart) : '';
        $this->assertNotEmpty($statChunk);
        $this->assertStringNotContainsString('.innerHTML', $statChunk);
        $this->assertStringContainsString("createElementNS('http://www.w3.org/2000/svg'", $statChunk);

        // Schedule block config preserves schedule_style + fit_mode, visual keys include docs_display_style
        $this->assertTrue(in_array('docs_display_style', pa_sinova_theme_visual_keys(), true));
        $sanBlk = pa_sinova_sanitize_home_blocks(array(
            array('type' => 'schedule', 'config' => array('schedule_style' => 'clean_feed', 'fit_mode' => '75')),
        ));
        $this->assertSame('clean_feed', $sanBlk[0]['config']['schedule_style'] ?? '');
        $this->assertSame('75', $sanBlk[0]['config']['fit_mode'] ?? '');

        // Seeded page code separation & zona-integritas RBAC parity
        $seeds = pa_sinova_static_seed_pages();
        $this->assertSame('W3.1B', $seeds['statistik-pegawai']['code'] ?? '');
        $this->assertSame('ZI', $seeds['zona-integritas']['code'] ?? '');
        $this->assertTrue(strpos((string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/00-pa-sinova-config.php'), "'zona-integritas'") !== false);

        // Security hardening checks (MFA send_auth_cookies, authenticate rejection, WAF path parsing, snapshot redaction)
        $secSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-security-hardening.php');
        $this->assertStringContainsString("add_filter('send_auth_cookies'", $secSrc);
        $this->assertStringContainsString('WP_Session_Tokens::get_instance', $secSrc);
        $this->assertStringContainsString("remove_filter('authenticate', 'wp_authenticate_username_password', 20)", $secSrc);
        $this->assertStringContainsString('wp_safe_redirect(home_url(', $secSrc);
        $this->assertStringContainsString("parse_url(\$rawUri, PHP_URL_PATH)", $secSrc);
        $this->assertStringContainsString("'[REDACTED]'", $secSrc);
    }

    public function testV32SimtepaStrukturStatistikParsersAndOutageGuards(): void {
        if (!function_exists('pa_portal_parse_simtepa_struktur_html')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php';
        }

        $orgHtml = '<html><body><div class="tree"><ul><li>'
            . '<a href="#"><span>Ketua</span><img src="/uploads/ketua.jpg"/><font class="detail" data-id_pegawai="1001">Dr. Ahmad Contoh, S.H., M.H.<br/>Pembina Utama Muda (IV/c)</font></a>'
            . '<ul>'
            . '<li><a href="#"><span>Wakil Ketua</span><font class="detail" data-id_pegawai="1002">Dra. Siti Contoh, M.H.<br/>Pembina Tk. I (IV/b)</font></a></li>'
            . '<li class="hidden-hakim"><a href="#"><span>Hakim</span><font class="detail" data-id_pegawai="1999">Hakim Tersembunyi, S.H.</font></a></li>'
            . '<li><a href="#"><span>Hakim</span><font class="detail" data-id_pegawai="1003">Budi Hakim, S.H.I.<br/>Penata (III/c)</font></a></li>'
            . '<li><a href="#"><span>Panitera</span><font class="detail" data-id_pegawai="1004">Hendra Panitera, S.H.<br/>Pembina (IV/a)</font></a></li>'
            . '<li><a href="#"><span>Sekretaris</span><font class="detail" data-id_pegawai="1005">Rina Sekretaris, S.E.<br/>Pembina (IV/a)</font></a></li>'
            . '</ul></li></ul></div></body></html>';

        $parsedOrg = pa_portal_parse_simtepa_struktur_html($orgHtml, 'https://simtepa.mahkamahagung.go.id/share/struktur_organisasi/TOKEN_DEMO_123');
        $this->assertSame('ok', $parsedOrg['status']);
        $tree = $parsedOrg['tree'] ?? array();
        $this->assertSame('Dr. Ahmad Contoh, S.H., M.H.', $tree['ketua'][0]['name'] ?? '');
        $this->assertSame('https://simtepa.mahkamahagung.go.id/uploads/ketua.jpg', $tree['ketua'][0]['photo'] ?? '');
        $this->assertSame('Dra. Siti Contoh, M.H.', $tree['wakil'][0]['name'] ?? '');
        $this->assertCount(1, $tree['hakim'] ?? array(), 'Hidden .hidden-hakim placeholder node must be excluded.');
        $this->assertSame('Budi Hakim, S.H.I.', $tree['hakim'][0]['name'] ?? '');

        $statHtml = '<html><body><table>'
            . '<thead><tr><th>Jabatan</th><th>Jumlah</th><th>Pria</th><th>Wanita</th><th>&lt;30</th><th>30-39</th><th>40-49</th><th>50-59</th><th>&gt;60</th><th>&lt;S1</th><th>S1</th><th>S2</th><th>S3</th><th>I</th><th>II</th><th>III</th><th>IV</th><th>Lain</th></tr></thead>'
            . '<tbody>'
            . '<tr><td>Hakim</td><td>4</td><td>3</td><td>1</td><td>0</td><td>2</td><td>1</td><td>1</td><td>0</td><td>0</td><td>1</td><td>3</td><td>0</td><td>0</td><td>0</td><td>2</td><td>2</td><td>0</td></tr>'
            . '<tr><td>Kesekretariatan</td><td>10</td><td>6</td><td>4</td><td>2</td><td>4</td><td>3</td><td>1</td><td>0</td><td>1</td><td>7</td><td>2</td><td>0</td><td>0</td><td>2</td><td>6</td><td>1</td><td>1</td></tr>'
            . '</tbody></table></body></html>';

        $parsedStat = pa_portal_parse_simtepa_statistik_html($statHtml);
        $this->assertSame('ok', $parsedStat['status']);
        $sData = $parsedStat['data'] ?? array();
        $this->assertSame(14, (int) ($sData['total_pegawai'] ?? 0));
        $this->assertSame(9, (int) ($sData['gender']['Laki-laki'] ?? 0));
        $this->assertSame(5, (int) ($sData['gender']['Perempuan'] ?? 0));
        $this->assertSame(8, (int) ($sData['education']['S1'] ?? 0));
        $this->assertSame(3, (int) ($sData['golongan']['Gol. IV'] ?? 0));
        $this->assertCount(2, $sData['jabatan_matrix'] ?? array());

        // Wrong-endpoint paste guard in pegawai SIMTEPA sync
        $origCfg = pa_sinova_get_settings();
        try {
            update_option('pa_sinova_starter_settings', array_merge($origCfg, array(
                'simtepa_urls' => "https://simtepa.mahkamahagung.go.id/share/struktur_organisasi/TOKEN_DEMO_123\nhttps://simtepa.mahkamahagung.go.id/share/statistik_ttntt/TOKEN_DEMO_123",
                'simtepa_url'  => '',
            )), false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
            $guardRes = pa_portal_sync_simtepa_remote(true);
            $this->assertSame('error', $guardRes['status'] ?? '');
            $this->assertStringContainsString('/share/struktur_organisasi/', (string) ($guardRes['message'] ?? ''));
        } finally {
            update_option('pa_sinova_starter_settings', $origCfg, false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
        }

        // Stale-while-error cache preservation when CDN refresh fails or hits rate cap
        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $this->assertStringContainsString("return \$cachedLocalUrl !== '' ? \$cachedLocalUrl : \$url;", $uiSrc);
        $this->assertStringContainsString('(time() - $mtime) < 30 * 86400', $uiSrc);
    }

    public function testV32PrivacySecurityAndCleanMarkup(): void {
        $checkFiles = array(
            PA_SINOVA_ROOT . '/wordpress-mu-plugins/00-pa-sinova-config.php',
            PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php',
            PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sinova-hub.php',
            PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php',
            PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php',
        );
        $badStr = '6f4f78c08df2096d' . 'f77e7057505e2d33';
        $badKey = '3da3ba808b40eab0' . '1db8fbb884114ab2';
        $badLoc = 'cika' . 'rang';
        foreach ($checkFiles as $fp) {
            $src = (string) file_get_contents($fp);
            $this->assertSame(0, preg_match("/sslverify['\"]?\s*=>\s*false/i", $src), "TLS verification must never be disabled in {$fp}");
            $this->assertStringNotContainsString($badStr, $src);
            $this->assertStringNotContainsString($badKey, $src);
            $this->assertFalse(stripos($src, $badLoc) !== false && basename($fp) !== '00-pa-sinova-config.php');
        }
    }

    public function testV322SecurityAndIntegrityHardening(): void {
        if (!function_exists('pa_kd_builder_sanitize_blocks')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-visual-builder.php';
        }
        if (!function_exists('pa_home_page_cache_is_eligible')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-home-page-cache.php';
        }

        // 1. Visual Builder server-side sanitization strips XSS, javascript: URLs, unknown block types & raw privilege escalation
        $dirtyBlocks = array(
            array('id' => 'b1"<script>', 'type' => 'heading', 'data' => array('tag' => 'script', 'text' => '<b>Judul</b><script>alert(1)</script>'), 'style' => array('bg' => 'red;position:fixed', 'padding' => 999)),
            array('id' => 'b2', 'type' => 'html', 'data' => array('html' => '<p>Aman</p><img src=x onerror="alert(1)"><script>evil()</script>')),
            array('id' => 'b3', 'type' => 'button', 'data' => array('label' => 'Klik', 'url' => 'javascript:alert(1)')),
            array('id' => 'b4', 'type' => 'evil_custom_type', 'data' => array('html' => '<script>x</script>')),
        );
        $cleanBlocks = pa_kd_builder_sanitize_blocks($dirtyBlocks, false);
        $this->assertCount(3, $cleanBlocks, 'Unknown block types must be dropped.');
        $this->assertSame('b1script', $cleanBlocks[0]['id']);
        $this->assertSame('h2', $cleanBlocks[0]['data']['tag']);
        $this->assertSame('', $cleanBlocks[0]['style']['bg']);
        $this->assertSame(120, $cleanBlocks[0]['style']['padding']);
        $this->assertStringNotContainsString('<script', strtolower((string) $cleanBlocks[1]['data']['html']));
        $this->assertStringNotContainsString('onerror', strtolower((string) $cleanBlocks[1]['data']['html']));
        $this->assertSame('#', $cleanBlocks[2]['data']['url']);

        $vbSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-visual-builder.php');
        $this->assertStringContainsString("current_user_can('unfiltered_html')", $vbSrc);
        $this->assertStringNotContainsString("current_user_can('unfiltered_html') || current_user_can('manage_options')", $vbSrc);
        $this->assertStringContainsString("'read',", $vbSrc);
        $this->assertStringContainsString("in_array((string) \$post->post_type, array('post', 'page'), true)", $vbSrc);
        $this->assertStringContainsString("data-id=\"' + esc(b.id)", $vbSrc);

        // 2. Page cache Strict CSP no-304/no-s-maxage + host/scheme/URI/nonce checks
        $prevServer = $_SERVER;
        try {
            $_SERVER['REQUEST_URI']  = 'http:///invalid-uri';
            $this->assertSame('', pa_home_page_cache_request_path());

            $_SERVER['REQUEST_URI'] = '/';
            $_SERVER['HTTP_HOST']   = 'evil-poisoner.test';
            $_SERVER['HTTPS']       = 'on';
            $this->assertFalse(pa_home_page_cache_request_host_and_scheme_ok());

            $_SERVER['HTTP_HOST']   = (string) parse_url(home_url('/'), PHP_URL_HOST);
            $_SERVER['HTTPS']     = 'off';
            $_SERVER['SERVER_PORT'] = 80;
            unset($_SERVER['HTTP_X_FORWARDED_PROTO'], $_SERVER['HTTP_X_FORWARDED_SSL'], $_SERVER['HTTP_CF_VISITOR']);
            $this->assertFalse(pa_home_page_cache_request_host_and_scheme_ok());

            $_SERVER['HTTPS'] = 'on';
            $this->assertTrue(pa_home_page_cache_request_host_and_scheme_ok());
        } finally {
            $_SERVER = $prevServer;
        }
        $pcSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-home-page-cache.php');
        $this->assertStringContainsString('Cache-Control: private, no-store, no-cache, must-revalidate', $pcSrc);
        $this->assertStringContainsString('!$isStrictCsp && $ifNoneMatch', $pcSrc);
        $this->assertStringContainsString('post_password_required()', $pcSrc);
        $this->assertStringContainsString('name="_wpnonce"', $pcSrc);
        $this->assertStringContainsString('post-password-form', $pcSrc);

        // 3. Fail-closed release signature when public keys are empty, plus self-heal & wrapper updater enforcement
        $failEmptyKeys = pa_sinova_verify_manifest_signature(array('version' => '3.2.2'), array());
        $this->assertFalse($failEmptyKeys['ok']);
        $this->assertFalse($failEmptyKeys['verified']);

        $secSrc  = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-security-hardening.php');
        $wrapSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-plugin-wrapper/pa-sinova-starter.php');
        $this->assertStringContainsString("pa_starter_security_log('selfheal-aborted'", $secSrc);
        $this->assertStringContainsString("empty(\$upd['sig_status']['ok'])", $wrapSrc);
        $this->assertStringContainsString("empty(\$upd['sig_status']['verified'])", $wrapSrc);

        // 4. Full-buffer PDF script scan (tail after byte 8192 must still be rejected) + collision-safe filename
        $tailEvilPdf = "%PDF-1.4\n" . str_repeat("% comment line\n", 700) . "\n<?php system(\$_GET['c']); ?>\n%%EOF";
        $errOut      = '';
        $storedBad   = pa_sinova_store_verified_pdf_bytes($tailEvilPdf, 'dipa', 2026, 'TAHUNAN', $errOut);
        $this->assertSame(null, $storedBad);
        $this->assertNotEmpty($errOut);

        $hubSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sinova-hub.php');
        $this->assertStringContainsString('set_transient($replayKey, 1, 300);', $hubSrc);
        $this->assertStringContainsString("sinova_unknown_slug", $hubSrc);
        $this->assertStringContainsString('pa_sinova_validate_pdf_bytes', $hubSrc);

        // 5. FIM boot init does NOT overwrite baseline + covers plugin wrapper + rogue files
        $cfgSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/00-pa-sinova-config.php');
        $this->assertStringContainsString("pa_starter_security_log('fim-version-changed'", $cfgSrc);
        $this->assertStringContainsString("'plugin:pa-sinova-starter.php'", $cfgSrc);
        $this->assertStringContainsString("'mu_scan:'", $cfgSrc);
        $hashes = pa_starter_fim_current_hashes();
        $this->assertTrue(isset($hashes['mu:00-pa-sinova-config.php']));

        // 6. Layer 2 WAF REST hook, MFA admin reset & password verify on disable, Flyer asset allowlist, SIPP sslverify=>true, Content Studio gate
        $this->assertStringContainsString("'rest_pre_insert_post'", $secSrc);
        $this->assertStringContainsString("'edit_user_profile'", $secSrc);
        $this->assertStringContainsString('flyer-alur-berperkara.svg', $secSrc);
        $this->assertStringContainsString("substr(pa_starter_client_ip_hash(), 0, 12)", $secSrc);

        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        $this->assertStringContainsString('mfa_disable_password', $admSrc);
        $this->assertStringContainsString("wp_check_password(\$pwdCheck", $admSrc);

        foreach (array('pa-content-studio.php', 'pa-visual-builder.php', 'pa-menu-manager.php', '00-pa-sinova-config.php', 'admin/pa-sinova-hub-admin.php') as $relMod) {
            $modSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/' . $relMod);
            $this->assertStringNotContainsString("current_user_can('unfiltered_html') || current_user_can('manage_options')", $modSrc, $relMod . ' must not bypass unfiltered_html');
        }

        $sippSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sipp-list-perkara.php');
        $this->assertSame(0, preg_match("/sslverify['\"]?\s*=>\s*false/i", $sippSrc));
        $this->assertStringContainsString("'sslverify'   => true", $sippSrc);
    }

    public function testTurnstileValidationFallbackAntiAutofillAndEmergencyBypass(): void {
        // 1. Key format validator accepts Cloudflare 0x4... & official test keys, rejects autofill usernames/passwords
        $this->assertTrue(pa_starter_is_valid_turnstile_key('0x4AAAAAAA_demoSiteKey12345'));
        $this->assertTrue(pa_starter_is_valid_turnstile_key('1x00000000000000000000AA'));
        $this->assertTrue(pa_starter_is_valid_turnstile_key('1x0000000000000000000000000000000AA'));
        $this->assertFalse(pa_starter_is_valid_turnstile_key(''));
        $this->assertFalse(pa_starter_is_valid_turnstile_key('admin'));
        $this->assertFalse(pa_starter_is_valid_turnstile_key('operator@pa-satker.go.id'));
        $this->assertFalse(pa_starter_is_valid_turnstile_key('MySecretPassword123!'));
        $this->assertFalse(pa_starter_is_valid_turnstile_key('0x4short'));

        // 2. Corrupted browser-autofilled keys MUST safely fall back to null (offline math CAPTCHA) instead of locking out admins
        $autofillCfg = array('turnstile_site_key' => 'admin', 'turnstile_secret_key' => 'Sup3rS3cret!Pass');
        $autofillSt  = pa_starter_turnstile_config_status($autofillCfg, false);
        $this->assertSame('invalid', $autofillSt['status']);
        $this->assertSame(null, pa_starter_login_turnstile($autofillCfg, false));

        // Same key pasted into both fields must be rejected
        $sameKeyCfg = array('turnstile_site_key' => '0x4AAAAAAA_sameKey12345678', 'turnstile_secret_key' => '0x4AAAAAAA_sameKey12345678');
        $this->assertSame('invalid', pa_starter_turnstile_config_status($sameKeyCfg, false)['status']);
        $this->assertSame(null, pa_starter_login_turnstile($sameKeyCfg, false));

        // Only one key filled must be rejected
        $halfCfg = array('turnstile_site_key' => '0x4AAAAAAA_validSiteKey123', 'turnstile_secret_key' => '');
        $this->assertSame('invalid', pa_starter_turnstile_config_status($halfCfg, false)['status']);
        $this->assertSame(null, pa_starter_login_turnstile($halfCfg, false));

        // Valid distinct pair activates Turnstile, and PA_DISABLE_TURNSTILE override disables it cleanly
        $validCfg = array('turnstile_site_key' => '0x4AAAAAAA_validSiteKey123', 'turnstile_secret_key' => '0x4AAAAAAA_validSecretKey987654');
        $validRes = pa_starter_login_turnstile($validCfg, false);
        $this->assertTrue(is_array($validRes));
        $this->assertSame('0x4AAAAAAA_validSiteKey123', $validRes['site_key'] ?? '');
        $this->assertSame('disabled', pa_starter_turnstile_config_status($validCfg, true)['status']);
        $this->assertSame(null, pa_starter_login_turnstile($validCfg, true));

        // 3. Admin Advanced IT form prevents browser autofill & never echoes raw Turnstile secret key into DOM
        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        $this->assertStringContainsString('name="turnstile_secret_key" class="regular-text" value=""', $admSrc);
        $this->assertStringContainsString('autocomplete="new-password"', $admSrc);
        $this->assertStringContainsString('data-lpignore="true"', $admSrc);
        $this->assertStringContainsString('name="turnstile_clear"', $admSrc);
        $this->assertStringNotContainsString('if ($socialFeedEnabled === \'1\' && function_exists(\'pa_portal_refresh_social_feeds\'))', $admSrc);
    }

    public function testSafeCrossVersionHomepageTemplateSwitchingAndRawHtmlPublicRead(): void {
        $origOptions = $GLOBALS['pa_test_options'];
        $origMemo    = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        try {
            // 1. Public frontend read preserves admin-saved raw_html while write-time sanitization still requires unfiltered_html
            $savedBlocks = array(
                array(
                    'id'      => 'blk_hero',
                    'type'    => 'hero_slider',
                    'title'   => 'Slider Utama',
                    'x'       => 1,
                    'y'       => 1,
                    'w'       => 12,
                    'h'       => 1,
                    'enabled' => true,
                    'config'  => array(
                        'autoplay_sec' => 7,
                        'slides'       => array(
                            array(
                                'image_url' => 'https://pa-contoh.go.id/wp-content/uploads/gedung.jpg',
                                'kicker'    => 'SATKER CONTOH',
                                'title'     => 'Slide Khusus Satker',
                                'subtitle'  => 'Pelayanan Prima',
                                'cta_label' => 'Jadwal Sidang',
                                'link_url'  => '/agenda-jadwal-persidangan/',
                            ),
                        ),
                    ),
                ),
                array(
                    'id'      => 'blk_schedule',
                    'type'    => 'schedule',
                    'title'   => 'Jadwal Sidang',
                    'x'       => 1,
                    'y'       => 2,
                    'w'       => 12,
                    'h'       => 1,
                    'enabled' => true,
                    'config'  => array('embed_url' => 'https://sipp.pa-contoh.go.id/Slide_sidang', 'default_tab' => 'sipp', 'fit_mode' => '75'),
                ),
                array(
                    'id'      => 'blk_services',
                    'type'    => 'services',
                    'title'   => 'Layanan Satker',
                    'x'       => 1,
                    'y'       => 3,
                    'w'       => 12,
                    'h'       => 1,
                    'enabled' => true,
                    'config'  => array(
                        'services_style' => 'cards',
                        'items'          => array(
                            array('slug' => 'e-court', 'url' => 'https://ecourt.mahkamahagung.go.id/', 'badge' => 'Kustom', 'title' => 'Layanan Kustom Satker', 'tip' => 'Tip khusus', 'icon_key' => 'monitor', 'image_url' => '', 'new_tab' => true),
                        ),
                    ),
                ),
                array(
                    'id'      => 'blk_custom_embed',
                    'type'    => 'iframe_embed',
                    'title'   => 'Antrean PTSP Online',
                    'x'       => 1,
                    'y'       => 4,
                    'w'       => 12,
                    'h'       => 1,
                    'enabled' => true,
                    'config'  => array('embed_url' => 'https://antrean.pa-contoh.go.id/display', 'height' => 420),
                ),
                array(
                    'id'      => 'blk_custom_html',
                    'type'    => 'custom',
                    'title'   => 'Widget Kustom Admin',
                    'x'       => 1,
                    'y'       => 5,
                    'w'       => 6,
                    'h'       => 1,
                    'enabled' => true,
                    'config'  => array('body' => '<div class="pa-custom-box"><button type="button">Tes</button></div>', 'raw_html' => '1'),
                ),
            );

            // Write-time sanitize with current_user_can('unfiltered_html') === false MUST NOT keep raw_html
            $writeSan = pa_sinova_sanitize_home_blocks($savedBlocks, false);
            $customWrite = array_values(array_filter($writeSan, static fn ($b) => ($b['id'] ?? '') === 'blk_custom_html'));
            $this->assertTrue(empty($customWrite[0]['config']['raw_html']));

            // Read-time get_home_blocks() MUST preserve already-saved raw_html for public visitors
            update_option('pa_sinova_home_blocks', $savedBlocks, false);
            $readBlocks = pa_sinova_get_home_blocks();
            $customRead = array_values(array_filter($readBlocks, static fn ($b) => ($b['id'] ?? '') === 'blk_custom_html'));
            $this->assertSame('1', (string) ($customRead[0]['config']['raw_html'] ?? ''));

            // 2. Switching across Altair -> Sirius -> Baham -> Canopus preserves satker hero slides, SIPP URL, custom service items, & extra blocks
            update_option('pa_sinova_starter_settings', array(
                'navbar_style'        => 'classic',
                'header_top_style'    => 'emerald',
                'hero_layout'         => 'classic',
                'services_style'      => 'cards',
                'schedule_style'      => 'classic',
                'active_theme_preset' => 'altair',
            ), false);
            $GLOBALS['pa_sinova_settings_memo'] = null;

            $resSirius = pa_sinova_apply_theme_preset('sirius');
            $this->assertTrue((bool) ($resSirius['ok'] ?? false));
            $afterSiriusCfg = pa_sinova_get_settings();
            $this->assertSame('clean_flat', $afterSiriusCfg['navbar_style']);
            $this->assertSame('white_auto_dark', $afterSiriusCfg['header_top_style']);
            $this->assertSame('clean_civic', $afterSiriusCfg['services_style']);
            $this->assertSame('clean_feed', $afterSiriusCfg['schedule_style']);

            $siriusBlocks = pa_sinova_get_home_blocks();
            $heroFound = array_values(array_filter($siriusBlocks, static fn ($b) => ($b['type'] ?? '') === 'hero_slider'));
            $schFound  = array_values(array_filter($siriusBlocks, static fn ($b) => ($b['type'] ?? '') === 'schedule'));
            $svcFound  = array_values(array_filter($siriusBlocks, static fn ($b) => ($b['type'] ?? '') === 'services'));
            $embFound  = array_values(array_filter($siriusBlocks, static fn ($b) => ($b['type'] ?? '') === 'iframe_embed'));
            $custFound = array_values(array_filter($siriusBlocks, static fn ($b) => ($b['type'] ?? '') === 'custom'));

            $this->assertSame('Slide Khusus Satker', $heroFound[0]['config']['slides'][0]['title'] ?? '');
            $this->assertSame('https://sipp.pa-contoh.go.id/Slide_sidang', $schFound[0]['config']['embed_url'] ?? '');
            $this->assertSame('clean_feed', $schFound[0]['config']['schedule_style'] ?? '');
            $this->assertSame('Layanan Kustom Satker', $svcFound[0]['config']['items'][0]['title'] ?? '');
            $this->assertSame('clean_civic', $svcFound[0]['config']['services_style'] ?? '');
            $this->assertCount(1, $embFound, 'Satker custom iframe_embed block must survive preset switches.');
            $this->assertSame('https://antrean.pa-contoh.go.id/display', $embFound[0]['config']['embed_url'] ?? '');
            $this->assertCount(1, $custFound, 'Satker custom HTML block must survive preset switches.');
            $this->assertSame('1', (string) ($custFound[0]['config']['raw_html'] ?? ''));

            // 3. Switch again to Canopus, then verify multi-step history & full visual+blocks restore back to Altair
            $resCan = pa_sinova_apply_theme_preset('canopus');
            $this->assertTrue((bool) ($resCan['ok'] ?? false));
            $this->assertSame('ma_centered', pa_sinova_get_settings()['navbar_style']);
            $this->assertSame('emerald', pa_sinova_get_settings()['header_top_style']);

            $hist = pa_sinova_get_theme_history();
            $this->assertGreaterThan(1, count($hist), 'Rolling theme history must keep multiple previous snapshots.');

            // Restore latest backup (legacy 'sirius' input normalized to 'deneb' — both visual & blocks!)
            $resUndo = pa_sinova_restore_theme_backup(null);
            $this->assertTrue((bool) ($resUndo['ok'] ?? false));
            $this->assertTrue((bool) ($resUndo['visual_restored'] ?? false));
            $this->assertSame('deneb', pa_sinova_get_settings()['active_theme_preset']);
            $this->assertSame('white_auto_dark', pa_sinova_get_settings()['header_top_style']);

            // Restore earlier Altair entry from history
            $altairEntry = null;
            foreach (pa_sinova_get_theme_history() as $hi) {
                if (($hi['preset'] ?? '') === 'altair') {
                    $altairEntry = $hi;
                    break;
                }
            }
            $this->assertTrue(is_array($altairEntry), 'Altair snapshot must remain recoverable in theme history.');
            $resAltRestore = pa_sinova_restore_theme_backup((string) ($altairEntry['id'] ?? ''));
            $this->assertTrue((bool) ($resAltRestore['ok'] ?? false));
            $this->assertSame('altair', pa_sinova_get_settings()['active_theme_preset']);
            $this->assertSame('classic', pa_sinova_get_settings()['hero_layout']);
            $this->assertSame('emerald', pa_sinova_get_settings()['header_top_style']);

            // 4. Legacy v2.x/v3.0 blocks-only backup restores cleanly without errors
            update_option('pa_sinova_home_blocks_backup', array(
                'saved_at' => '01/11/2026 10:00 WIB',
                'blocks'   => array(
                    array('id' => 'blk_hero', 'type' => 'hero_slider', 'title' => 'Hero Lama', 'x' => 1, 'y' => 1, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                ),
            ), false);
            $resLeg = pa_sinova_restore_theme_backup(null);
            $this->assertTrue((bool) ($resLeg['ok'] ?? false));
            $this->assertFalse((bool) ($resLeg['visual_restored'] ?? true));
            $this->assertSame('Hero Lama', pa_sinova_get_home_blocks()[0]['title'] ?? '');

            // 5. Switching Deneb (with backward-compatible Sirius alias wrapper) service items to cards renders distinct icons (no star fallback)
            $this->assertSame(pa_sinova_deneb_default_service_items(), pa_sinova_sirius_default_service_items());
            $siriusAsCards = pa_sinova_render_home_block_item(
                array('type' => 'services', 'title' => 'Layanan', 'w' => 12, 'config' => array('services_style' => 'cards', 'items' => pa_sinova_sirius_default_service_items())),
                pa_sinova_get_settings()
            );
            $this->assertStringNotContainsString('polygon points="12 2 15.09 8.26', $siriusAsCards);
        } finally {
            $GLOBALS['pa_test_options']       = $origOptions;
            $GLOBALS['pa_sinova_settings_memo'] = $origMemo;
        }
    }

    public function testSatkerFeedbackFixesAndPtaOptions(): void {
        if (!function_exists('pa_portal_resolve_announcement_tabs')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php';
        }
        if (!function_exists('pa_sinova_render_home_block_item')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php';
        }

        // 1. PA Mimika fix: pa_sinova_timezone_info accepts string or array defensively, and admin no longer passes $cfg array
        $tzStr = pa_sinova_timezone_info('WIT');
        $tzArr = pa_sinova_timezone_info(array('timezone_zone' => 'WIT'));
        $this->assertSame('Asia/Jayapura', $tzStr['tz']);
        $this->assertSame('Asia/Jayapura', $tzArr['tz']);
        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        $this->assertStringNotContainsString('pa_sinova_timezone_info($cfg)', $admSrc);

        // 2. Panggilan Ghaib & Pengumuman PTA toggles
        $this->assertTrue(pa_sinova_is_ghaib_enabled(array('enable_panggilan_ghaib' => '1')));
        $this->assertFalse(pa_sinova_is_ghaib_enabled(array('enable_panggilan_ghaib' => '0')));
        $this->assertTrue(pa_sinova_is_pta_announcements_enabled(array('enable_pta_announcements' => '1', 'rss_pta_url' => 'https://pta-contoh.go.id/feed')));
        $this->assertFalse(pa_sinova_is_pta_announcements_enabled(array('enable_pta_announcements' => '0', 'rss_pta_url' => 'https://pta-contoh.go.id/feed')));
        $this->assertFalse(pa_sinova_is_pta_announcements_enabled(array('enable_pta_announcements' => '1', 'rss_pta_url' => '')));

        $resNoGhaibNoPta = pa_portal_resolve_announcement_tabs(
            array(
                'satker'  => array(array('title' => 'Pengumuman 1')),
                'ghaib'   => array(array('title' => 'Ghaib 1')),
                'ma'      => array(array('title' => 'MA 1')),
                'badilag' => array(array('title' => 'Badilag 1')),
                'pta'     => array(array('title' => 'PTA 1')),
            ),
            'satker,ghaib,ma,badilag,pta',
            'ghaib',
            array('pta_label' => 'PTA Sulteng', 'pta_enabled' => false, 'pta_disabled' => true, 'ghaib_enabled' => false)
        );
        $keysNoGhaib = array_column($resNoGhaibNoPta['tabs'], 'key');
        $this->assertSame(array('satker', 'ma', 'badilag'), $keysNoGhaib);
        $this->assertSame('satker', $resNoGhaibNoPta['active_key']);

        $svcNoGhaibHtml = pa_sinova_render_home_block_item(
            array('type' => 'services', 'title' => 'Layanan', 'w' => 12, 'config' => array('services_style' => 'cards')),
            array_merge(pa_sinova_get_settings(), array('enable_panggilan_ghaib' => '0'))
        );
        $this->assertStringNotContainsString('panggilan-ghaib', $svcNoGhaibHtml);

        // 3. Stats widget style sanitization (compact vs wide_chart vs auto)
        $sanStats = pa_sinova_sanitize_home_blocks(array(
            array('id' => 'blk_stats', 'type' => 'stats', 'title' => 'Statistik', 'x' => 1, 'y' => 1, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('stats_style' => 'compact')),
        ));
        $this->assertSame('compact', $sanStats[0]['config']['stats_style'] ?? '');

        // 4. PA Luwuk fixes: image media filter + quick upload + Custom Satker restore button + Popup poster picker
        $this->assertStringContainsString('pa-quick-upload-btn', $admSrc);
        $this->assertStringContainsString('pa-quick-upload-input', $admSrc);
        $this->assertStringContainsString('library: { type: key }', $admSrc);
        $this->assertStringContainsString('Pulihkan Potret', $admSrc);
        $this->assertStringContainsString('pa-ed-stats-style', $admSrc);
        $this->assertStringContainsString('pa-set-popup-img', $admSrc);
    }

    public function testV325MegaMenuSplitPaneAndCleanPublicEmptyStates(): void {
        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');

        // Split-pane mega menu prevents tall single-column expansion while keeping mobile/test hooks intact
        $this->assertStringContainsString('.pa-mega-panel.is-split-mode', $uiSrc);
        $this->assertStringContainsString('.pa-mega-split', $uiSrc);
        $this->assertStringContainsString('.pa-mega-master', $uiSrc);
        $this->assertStringContainsString('.pa-mega-detail', $uiSrc);
        $this->assertStringContainsString('.pa-mega-detail-pills', $uiSrc);
        $this->assertStringContainsString('.pa-fe-admin-tip', $uiSrc);
        $this->assertStringContainsString('showDetailGroup', $uiSrc);

        // Public visitor must receive 0 bytes from admin helper tooltip
        $this->assertSame('', pa_sinova_frontend_admin_tip('Atur di SINOVA Hub', 'settings'));

        if (!function_exists('pa_portal_render_inovasi_grid')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php';
        }

        // Empty states rendered to anonymous public must never leak WP Admin / SINOVA Hub / Channel ID instructions
        if (!defined('ARRAY_A')) {
            define('ARRAY_A', 'ARRAY_A');
        }
        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevWpdb = $GLOBALS['wpdb'] ?? null;
        $GLOBALS['wpdb'] = new class {
            public string $prefix = 'wp_';
            public function get_var($q) { return 'wp_pa_portal_records'; }
            public function get_results($q) { return array(); }
            public function get_row($q) { return null; }
            public function query($q) { return true; }
            public function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
            public function prepare($q, ...$a) { return $q; }
        };
        $GLOBALS['pa_test_options']['pa_portal_records_db_ver'] = defined('PA_PORTAL_RECORDS_DB_VER') ? PA_PORTAL_RECORDS_DB_VER : '1';
        $GLOBALS['pa_test_options']['pa_sinova_starter_settings'] = array(
            'youtube_channel_id'  => '',
            'youtube_playlist_id' => '',
            'youtube_video_urls'  => '',
            'direktori_url'       => '',
            'sipp_url'            => '',
            'struktur_image_url'  => '',
        );
        $GLOBALS['pa_sinova_settings_memo'] = null;

        $ytHtml   = do_shortcode('[pa_youtube_playlist]');
        $inoHtml  = pa_portal_render_inovasi_grid('Inovasi Layanan Satker', 4);
        $dirHtml  = do_shortcode('[pa_direktori_putusan]');
        $yurHtml  = do_shortcode('[pa_wilayah_yurisdiksi]');
        $strHtml  = do_shortcode('[pa_struktur_organisasi]');
        $statHtml = pa_portal_render_stats_widget('Statistik Perkara', 6);

        $GLOBALS['pa_test_options'] = $prevOpts;
        $GLOBALS['wpdb'] = $prevWpdb;
        $GLOBALS['pa_sinova_settings_memo'] = null;

        foreach (array($ytHtml, $inoHtml, $dirHtml, $yurHtml, $strHtml, $statHtml) as $pubHtml) {
            $this->assertStringNotContainsString('SINOVA Hub', $pubHtml);
            $this->assertStringNotContainsString('WP Admin', $pubHtml);
            $this->assertStringNotContainsString('Channel ID', $pubHtml);
        }

        // YouTube fallback renders neutral educational flyers & inovasi renders 4 standard public cards
        $this->assertStringContainsString('PANDUAN LAYANAN', $ytHtml);
        $this->assertStringContainsString('data-edu-select', $ytHtml);
        $this->assertStringContainsString('pa-ino-card', $inoHtml);
        $this->assertStringContainsString('PTSP Terpadu', $inoHtml);

        // SVG sample images have clean public captions
        foreach (array('dummy-gedung-pa.svg', 'dummy-pimpinan.svg', 'dummy-struktur-organisasi.svg') as $svgFile) {
            $svgBytes = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/assets/' . $svgFile);
            $this->assertStringNotContainsString('SINOVA Hub', $svgBytes);
        }

        // Helper inspection link website.juru.ai.id present across GitHub README & Pages demo
        $readme = (string) file_get_contents(PA_SINOVA_ROOT . '/README.md');
        $idx    = (string) file_get_contents(PA_SINOVA_ROOT . '/site/index.html');
        $demo   = (string) file_get_contents(PA_SINOVA_ROOT . '/site/demo.html');
        $this->assertStringContainsString('https://website.juru.ai.id/', $readme);
        $this->assertStringContainsString('https://website.juru.ai.id/', $idx);
        $this->assertStringContainsString('https://website.juru.ai.id/', $demo);
    }

    public function testHubAppearanceSwitcherAndHotfixGuards(): void {
        $admSrc   = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        $uiSrc    = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $feedsSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php');

        // 1. Top-right SINOVA Hub Light/Dark toggle + 5 modern themes + classic option + media picker
        foreach (array(
            'id="pa-hub-mode-toggle"',
            'id="pa-hub-theme-toggle"',
            'id="pa-hub-theme-menu"',
            'data-hub-pick="slate"',
            'data-hub-pick="stone"',
            'data-hub-pick="nordic"',
            'data-hub-pick="mono"',
            'data-hub-pick="obsidian"',
            'data-hub-pick="emerald"',
            'pa_sinova_hub_theme',
            'pa_sinova_hub_mode',
            'data-hub-mode="dark"',
            'id="pa-rec-img-picker"',
        ) as $needle) {
            $this->assertStringContainsString($needle, $admSrc);
        }

        // 2. Block-theme home top spacing reset + CSP-safe image fallback
        $this->assertStringContainsString('body.home.pa-sinova-block-shell .wp-site-blocks > main', $uiSrc);
        $this->assertStringContainsString('initPaImageFallbacks', $uiSrc);

        // 3. Inovasi fallback icon + YouTube /v/ auto-repair
        $this->assertStringContainsString('pa-ino-ico-fallback', $feedsSrc);
        $this->assertStringContainsString('youtube\\.com/v/', $feedsSrc);
    }

    public function testOptionalAcoChannelBlockFacadeAndSecurity(): void {
        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;

        // 1. Registered in block catalog, but NEVER inserted into default layout or any preset
        $catalog = pa_sinova_home_block_catalog();
        $this->assertTrue(isset($catalog['aco_cctv']));

        $defaults = pa_sinova_default_home_blocks();
        foreach ($defaults as $blk) {
            $this->assertTrue('aco_cctv' !== (string) ($blk['type'] ?? ''), 'aco_cctv must be strictly optional (not in defaults).');
        }
        foreach (pa_sinova_theme_presets_catalog() as $pKey => $preset) {
            $pBlocks = is_array($preset['blocks'] ?? null) ? $preset['blocks'] : array();
            foreach ($pBlocks as $pb) {
                $this->assertTrue('aco_cctv' !== (string) ($pb['type'] ?? ''), "aco_cctv must not be injected into preset {$pKey}.");
            }
        }

        // 2. Sanitization enforces HTTPS for aco_url and cleans poster_url
        $sanitized = pa_sinova_sanitize_home_blocks(array(
            array(
                'id'      => 'blk_aco_opt',
                'type'    => 'aco_cctv',
                'title'   => 'CCTV PTSP Live',
                'x'       => 1,
                'y'       => 1,
                'w'       => 6,
                'h'       => 1,
                'enabled' => true,
                'config'  => array(
                    'aco_url'       => 'https://cctv.badilag.net/room/pa-contoh',
                    'poster_url'    => 'https://pa-contoh.go.id/wp-content/uploads/ptsp.jpg',
                    'subtitle'      => 'Pantau ruang PTSP langsung',
                    'height'        => 420,
                    'show_open_btn' => '1',
                ),
            ),
            array(
                'id'      => 'blk_aco_bad',
                'type'    => 'aco_cctv',
                'title'   => 'CCTV Bad URL',
                'x'       => 7,
                'y'       => 1,
                'w'       => 6,
                'h'       => 1,
                'enabled' => true,
                'config'  => array(
                    'aco_url' => 'javascript:alert(1)',
                ),
            ),
        ));
        $this->assertCount(2, $sanitized);
        $this->assertSame('https://cctv.badilag.net/room/pa-contoh', $sanitized[0]['config']['aco_url'] ?? '');
        $this->assertSame('https://pa-contoh.go.id/wp-content/uploads/ptsp.jpg', $sanitized[0]['config']['poster_url'] ?? '');
        $this->assertFalse(isset($sanitized[1]['config']['aco_url']));

        // 3. Click-to-load facade renders NO initial <iframe>, exposes data-aco-load & fallback tab link
        $html = pa_sinova_render_aco_channel(array(
            'url'    => 'https://cctv.badilag.net/room/pa-contoh',
            'title'  => 'Pantau CCTV ACO',
            'height' => '420',
            'poster' => 'https://pa-contoh.go.id/wp-content/uploads/ptsp.jpg',
        ));
        $this->assertStringContainsString('pa-aco-panel', $html);
        $this->assertStringContainsString('data-aco-load="1"', $html);
        $this->assertStringContainsString('data-aco-url="https://cctv.badilag.net/room/pa-contoh"', $html);
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringNotContainsString('<iframe', $html);

        // 4. CSP frame-src auto-includes aco_url from settings & home blocks
        update_option('pa_sinova_starter_settings', array(
            'aco_url'     => 'https://aco-room.pa-contoh.go.id/ptsp',
            'home_blocks' => $sanitized,
        ));
        $GLOBALS['pa_sinova_settings_memo'] = null;
        $origins = pa_sinova_iframe_origins();
        $this->assertTrue(in_array('https://aco-room.pa-contoh.go.id', $origins, true));

        $GLOBALS['pa_test_options']        = $prevOpts;
        $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;

        // 5. Lazy-loader ownerMap, Visual Builder widget, & Grid Editor modal UI
        $cfgSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/00-pa-sinova-config.php');
        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        $vbSrc  = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-visual-builder.php');

        $this->assertStringContainsString("'pa_youtube_playlist'          => 'pa-official-feeds-and-data.php'", $cfgSrc);
        $this->assertStringContainsString("'pa_aco_channel'               => 'pa-ui-performance-a11y.php'", $cfgSrc);
        $this->assertStringContainsString("'pa_aco_channel'               => 'Kanal CCTV ACO Badilag (Opsional)'", $vbSrc);
        $this->assertStringContainsString('id="pa-ed-sec-aco"', $admSrc);
        $this->assertStringContainsString('id="pa-ed-aco-url"', $admSrc);
    }

    public function testCleanFlatNavbarOptionAndSiriusCollaboration(): void {
        $presets = pa_sinova_theme_presets_catalog();
        $this->assertSame('classic', $presets['altair']['visual']['navbar_style'] ?? '');
        $this->assertSame('classic', $presets['baham']['visual']['navbar_style'] ?? '');
        $this->assertSame('ma_centered', $presets['canopus']['visual']['navbar_style'] ?? '');
        $this->assertSame('clean_flat', $presets['deneb']['visual']['navbar_style'] ?? '');

        $this->assertSame('clean_flat', pa_sinova_sanitize_visual_setting_value('navbar_style', 'clean_flat'));
        $this->assertSame('classic', pa_sinova_sanitize_visual_setting_value('navbar_style', 'unknown_nav'));

        $uiSrc  = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');

        $this->assertStringContainsString("in_array(\$navStyle, array('classic', 'ma_centered', 'clean_flat', 'inline_bar'), true)", $uiSrc);
        $this->assertStringContainsString('body.pa-nav-style-clean_flat', $uiSrc);
        $this->assertStringContainsString('justify-content: flex-start', $uiSrc);
        $this->assertStringContainsString('#d8e2dd', $uiSrc);
        $this->assertStringContainsString('html[data-pa-theme="dark"] body.pa-nav-style-clean_flat', $uiSrc);
        $this->assertStringContainsString(':not(.pa-nav-style-ma_centered):not(.pa-nav-style-clean_flat)', $uiSrc);

        $this->assertStringContainsString("in_array(\$navbarStyle, array('classic', 'ma_centered', 'clean_flat', 'inline_bar'), true)", $admSrc);
        $this->assertStringContainsString("in_array(\$navIn, array('classic', 'ma_centered', 'clean_flat', 'inline_bar'), true)", $admSrc);
        $this->assertStringContainsString('value="clean_flat"', $admSrc);
    }

    public function testDataOperasionalFormToolVisibilityAndMeta1Picker(): void {
        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');

        $this->assertStringContainsString('.pa-rec-inline-tools[hidden],#pa-ghaib-attachment[hidden],#pa-ghaib-attach-note[hidden],#pa-rec-img-picker[hidden],#pa-rec-m1-img-picker[hidden]{display:none !important}', $admSrc);
        $this->assertStringContainsString('id="pa-rec-meta-1"', $admSrc);
        $this->assertStringContainsString('id="pa-rec-m1-img-picker"', $admSrc);
        $this->assertStringContainsString('data-target="pa-rec-meta-1" data-library-type="image"', $admSrc);
        $this->assertStringContainsString('id="pa-ghaib-attachment" class="pa-rec-inline-tools"', $admSrc);
        $this->assertStringContainsString('id="pa-rec-img-picker" class="pa-rec-inline-tools"', $admSrc);
        $this->assertStringNotContainsString('id="pa-ghaib-attachment" <?php echo $formRecType !== \'ghaib\' ? \'hidden\' : \'\'; ?> style="display:inline-flex', $admSrc);
        $this->assertStringNotContainsString('id="pa-rec-img-picker" <?php echo !in_array($formRecType, array(\'inovasi\', \'video\'), true) ? \'hidden\' : \'\'; ?> style="display:inline-flex', $admSrc);
        $this->assertStringContainsString("m1ImgPick.hidden = !(sel.value === 'ucapan' || sel.value === 'slider')", $admSrc);
    }

    public function testInovasiLimitUpgradeAndConditionalSlider(): void {
        $defaults = pa_sinova_default_home_blocks();
        $found    = null;
        foreach ($defaults as $blk) {
            if (($blk['id'] ?? '') === 'blk_inovasi') {
                $found = $blk;
                break;
            }
        }
        $this->assertTrue(is_array($found));
        $this->assertSame(12, (int) ($found['config']['count'] ?? 0));

        $san = pa_sinova_sanitize_home_blocks(array(
            array(
                'id'     => 'blk_inovasi',
                'type'   => 'inovasi',
                'title'  => 'Inovasi Satker',
                'x'      => 1,
                'y'      => 1,
                'w'      => 12,
                'h'      => 1,
                'config' => array('count' => 20, 'count_custom' => '1'),
            ),
            array(
                'id'     => 'blk_inovasi_cap',
                'type'   => 'inovasi',
                'title'  => 'Inovasi Cap',
                'x'      => 1,
                'y'      => 2,
                'w'      => 12,
                'h'      => 1,
                'config' => array('count' => 99),
            ),
        ));
        $this->assertSame(20, (int) ($san[0]['config']['count'] ?? 0));
        $this->assertSame('1', (string) ($san[0]['config']['count_custom'] ?? ''));
        $this->assertSame(20, (int) ($san[1]['config']['count'] ?? 0));
        $this->assertFalse(isset($san[1]['config']['count_custom']));

        if (!function_exists('pa_portal_render_inovasi_grid')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php';
        }
        if (!defined('ARRAY_A')) {
            define('ARRAY_A', 'ARRAY_A');
        }

        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevWpdb = $GLOBALS['wpdb'] ?? null;

        // 1. <= 4 items must stay a normal 1-row grid (no slider chrome)
        $GLOBALS['wpdb'] = new class {
            public string $prefix = 'wp_';
            public function get_var($q) { return 'wp_pa_portal_records'; }
            public function get_results($q) {
                return array(
                    array('title' => 'Inovasi 1', 'subtitle' => 'Desc 1', 'category' => 'PTSP', 'meta_json' => '{"app_url":"https://pa-satker.go.id/1"}'),
                    array('title' => 'Inovasi 2', 'subtitle' => 'Desc 2', 'category' => 'PTSP', 'meta_json' => '{"app_url":"https://pa-satker.go.id/2"}'),
                    array('title' => 'Inovasi 3', 'subtitle' => 'Desc 3', 'category' => 'PTSP', 'meta_json' => '{"app_url":"https://pa-satker.go.id/3"}'),
                    array('title' => 'Inovasi 4', 'subtitle' => 'Desc 4', 'category' => 'PTSP', 'meta_json' => '{"app_url":"https://pa-satker.go.id/4"}'),
                );
            }
            public function get_row($q) { return null; }
            public function query($q) { return true; }
            public function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
            public function prepare($q, ...$a) { return $q; }
        };
        $GLOBALS['pa_test_options']['pa_portal_records_db_ver'] = defined('PA_PORTAL_RECORDS_DB_VER') ? PA_PORTAL_RECORDS_DB_VER : '1';
        $gridHtml = pa_portal_render_inovasi_grid('Inovasi Layanan Unggulan', 12);
        $this->assertStringContainsString('pa-inovasi-grid', $gridHtml);
        $this->assertStringNotContainsString('is-slider', $gridHtml);
        $this->assertStringNotContainsString('data-pa-ino-slider', $gridHtml);
        $this->assertStringNotContainsString('data-ino-prev', $gridHtml);

        // 2. >= 5 items must activate the 1-row horizontal slider
        $GLOBALS['wpdb'] = new class {
            public string $prefix = 'wp_';
            public function get_var($q) { return 'wp_pa_portal_records'; }
            public function get_results($q) {
                $out = array();
                for ($i = 1; $i <= 5; $i++) {
                    $out[] = array(
                        'title'     => 'Inovasi ' . $i,
                        'subtitle'  => 'Desc ' . $i,
                        'category'  => 'Layanan',
                        'meta_json' => '{"app_url":"https://pa-satker.go.id/' . $i . '"}',
                    );
                }
                return $out;
            }
            public function get_row($q) { return null; }
            public function query($q) { return true; }
            public function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
            public function prepare($q, ...$a) { return $q; }
        };
        $sliderHtml = pa_portal_render_inovasi_grid('Inovasi Layanan Unggulan', 12);

        $GLOBALS['pa_test_options'] = $prevOpts;
        $GLOBALS['wpdb']            = $prevWpdb;

        $this->assertStringContainsString('pa-inovasi-grid is-slider', $sliderHtml);
        $this->assertStringContainsString('data-pa-ino-slider', $sliderHtml);
        $this->assertStringContainsString('data-ino-track', $sliderHtml);
        $this->assertStringContainsString('data-ino-prev', $sliderHtml);
        $this->assertStringContainsString('data-ino-next', $sliderHtml);
        $this->assertStringContainsString('data-ino-dots', $sliderHtml);
        $this->assertStringContainsString('5 Inovasi', $sliderHtml);
        $this->assertStringContainsString('Inovasi 5', $sliderHtml);

        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $this->assertStringContainsString('.pa-inovasi-grid.is-slider', $uiSrc);
        $this->assertStringContainsString('initPaInovasiSliders', $uiSrc);
        $this->assertStringContainsString("(\$rawCnt === 4 && empty(\$bCfg['count_custom'])) ? 12", $uiSrc);
    }

    public function testResponsiveVoiceKeyAutoExtractorAndCsp(): void {
        $this->assertSame('JPFQle2K', pa_sinova_extract_responsivevoice_key('JPFQle2K'));
        $this->assertSame('JPFQle2K', pa_sinova_extract_responsivevoice_key('https://code.responsivevoice.org/responsivevoice.js?key=JPFQle2K'));
        $this->assertSame('JPFQle2K', pa_sinova_extract_responsivevoice_key(' https://code.responsivevoice.org/responsivevoice.js?key= JPFQle2K '));
        $this->assertSame('JPFQle2K', pa_sinova_extract_responsivevoice_key('<script src="https://code.responsivevoice.org/responsivevoice.js?key=JPFQle2K"></script>'));
        $this->assertSame('', pa_sinova_extract_responsivevoice_key('https://evil.example/a.js?key=FAKE1234'));
        $this->assertSame('', pa_sinova_extract_responsivevoice_key('//evil.example/a.js?key=FAKE1234'));
        $this->assertSame('', pa_sinova_extract_responsivevoice_key('<script>alert(1)</script>'));
        $this->assertSame('', pa_sinova_extract_responsivevoice_key(''));

        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;

        update_option('pa_sinova_starter_settings', array(
            'csp_mode'                => 'strict',
            'responsivevoice_api_key' => 'https://code.responsivevoice.org/responsivevoice.js?key=JPFQle2K',
        ));
        $GLOBALS['pa_sinova_settings_memo'] = null;
        $hdrValid = pa_starter_security_headers_map(true, 'TESTNONCE123');
        $this->assertStringContainsString('https://code.responsivevoice.org', $hdrValid['Content-Security-Policy'] ?? '');

        update_option('pa_sinova_starter_settings', array(
            'csp_mode'                => 'strict',
            'responsivevoice_api_key' => 'https://evil.example/a.js?key=FAKE1234',
        ));
        $GLOBALS['pa_sinova_settings_memo'] = null;
        $hdrInvalid = pa_starter_security_headers_map(true, 'TESTNONCE123');
        $this->assertStringNotContainsString('responsivevoice.org', $hdrInvalid['Content-Security-Policy'] ?? '');

        $GLOBALS['pa_test_options']        = $prevOpts;
        $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;

        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        $this->assertStringContainsString('pa_sinova_extract_responsivevoice_key', $admSrc);
        $this->assertStringContainsString('Contoh: JPFQle2K', $admSrc);
    }

    public function testAntiBlankRedirectAndMfaHeadersSentHardening(): void {
        if (!function_exists('pa_starter_safe_redirect')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-security-hardening.php';
        }

        $this->assertSame(
            '/wp-admin/admin.php?page=pa-sinova-starter&tab=compliance',
            pa_starter_sanitize_safe_redirect_url('/wp-admin/admin.php?page=pa-sinova-starter&tab=compliance')
        );
        $this->assertSame(
            'https://pa-satker.go.id/wp-admin/',
            pa_starter_sanitize_safe_redirect_url('https://pa-satker.go.id/wp-admin/')
        );
        $this->assertSame(
            admin_url(),
            pa_starter_sanitize_safe_redirect_url('https://evil.example/phish')
        );
        $this->assertSame(
            admin_url(),
            pa_starter_sanitize_safe_redirect_url('//evil.example/phish')
        );
        $this->assertSame(
            admin_url(),
            pa_starter_sanitize_safe_redirect_url('javascript:alert(1)')
        );

        $fallbackHtml = pa_starter_redirect_fallback_html('/wp-admin/admin.php?page=pa-sinova-starter&tab=compliance');
        $this->assertStringContainsString('<meta http-equiv="refresh"', $fallbackHtml);
        $this->assertStringContainsString('window.location.replace(', $fallbackHtml);
        $this->assertStringContainsString('Lanjutkan →', $fallbackHtml);

        $secSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-security-hardening.php');
        $this->assertStringContainsString('function pa_starter_safe_redirect(', $secSrc);
        $this->assertStringContainsString('name="pa_mfa_token"', $secSrc);
        $this->assertStringContainsString('wp_set_current_user(0)', $secSrc);
        $this->assertStringContainsString("pa_starter_security_log('headers-already-sent'", $secSrc);
        $this->assertStringContainsString("admin_url('admin.php?page=pa-sinova-starter&tab=compliance')", $secSrc);
        $this->assertStringContainsString('ob_get_level()', $secSrc);
        $this->assertStringContainsString("pa_starter_clear_mfa_cookie(): void {\n    if (headers_sent()) {", $secSrc);
    }

    public function testEditableTitlesAuditAcrossWelcomeZiAnnouncementsAndStatistik(): void {
        if (!function_exists('pa_sinova_render_home_block_item')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php';
        }
        if (!function_exists('pa_portal_render_inovasi_grid')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php';
        }
        if (!function_exists('pa_sinova_compliance_criteria_specs')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sinova-hub.php';
        }

        // 1. Block sanitization preserves welcome Coverflow custom title, subtitle, & kicker
        $san = pa_sinova_sanitize_home_blocks(array(
            array(
                'id'     => 'blk_welcome',
                'type'   => 'welcome',
                'title'  => 'Sambutan Ketua PA',
                'x'      => 1,
                'y'      => 1,
                'w'      => 12,
                'h'      => 1,
                'config' => array(
                    'cf_title'       => 'Unsur Pimpinan PA Luwuk',
                    'cf_subtitle'    => 'Profil Ketua, Panitera, dan Sekretaris',
                    'welcome_kicker' => 'Prakata Ketua Pengadilan',
                ),
            ),
        ));
        $this->assertSame('Unsur Pimpinan PA Luwuk', (string) ($san[0]['config']['cf_title'] ?? ''));
        $this->assertSame('Profil Ketua, Panitera, dan Sekretaris', (string) ($san[0]['config']['cf_subtitle'] ?? ''));
        $this->assertSame('Prakata Ketua Pengadilan', (string) ($san[0]['config']['welcome_kicker'] ?? ''));

        $prevOpts  = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo  = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        $prevWpdb  = $GLOBALS['wpdb'] ?? null;
        $prevPosts = $GLOBALS['pa_test_posts'] ?? array();
        $prevView  = is_array($GLOBALS['pa_test_view'] ?? null) ? $GLOBALS['pa_test_view'] : array();
        $GLOBALS['pa_test_posts'] = array();
        $GLOBALS['pa_test_view']  = array_merge($prevView, array('is_front_page' => true));
        if (!defined('ARRAY_A')) {
            define('ARRAY_A', 'ARRAY_A');
        }
        $GLOBALS['wpdb'] = new class {
            public string $prefix = 'wp_';
            public function get_var($q) { return 'wp_pa_portal_records'; }
            public function get_results($q) { return array(); }
            public function get_row($q) { return null; }
            public function query($q) { return true; }
            public function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
            public function prepare($q, ...$a) { return $q; }
        };
        $GLOBALS['pa_test_options']['pa_portal_records_db_ver'] = defined('PA_PORTAL_RECORDS_DB_VER') ? PA_PORTAL_RECORDS_DB_VER : '1';
        $GLOBALS['pa_test_options']['pa_sinova_starter_settings'] = array(
            'satker_name'               => 'PA Luwuk',
            'leader_display_mode'       => 'coverflow_pimpinan',
            'leader_coverflow_limit'    => 12,
            'leader_coverflow_title'    => 'Pimpinan Global Fallback',
            'leader_coverflow_subtitle' => 'Subjudul Global Fallback',
        );
        $GLOBALS['pa_test_options']['pa_sinova_home_blocks'] = $san;
        $GLOBALS['pa_sinova_settings_memo'] = null;

        // 2. [pa_sinova_welcome_section] renders block cf_title/cf_subtitle/welcome_kicker and falls back to global setting
        $wHtmlBlock = do_shortcode('[pa_sinova_welcome_section title="Sambutan & Maklumat" cf_title="Unsur Pimpinan PA Luwuk" cf_subtitle="Subjudul Custom Block" welcome_kicker="Prakata Pimpinan"]');
        $this->assertStringContainsString('Unsur Pimpinan PA Luwuk', $wHtmlBlock);
        $this->assertStringContainsString('Subjudul Custom Block', $wHtmlBlock);
        $this->assertStringContainsString('Prakata Pimpinan', $wHtmlBlock);

        $wHtmlGlobal = do_shortcode('[pa_sinova_welcome_section]');
        $this->assertStringContainsString('Pimpinan Global Fallback', $wHtmlGlobal);
        $this->assertStringContainsString('Subjudul Global Fallback', $wHtmlGlobal);

        // 3. Previously hardcoded blocks now honor custom titles & subtitles
        $ziHtml = do_shortcode('[pa_sinova_zi_grid title="Pembangunan ZI WBK/WBBM PA Luwuk" subtitle="Enam Area Perubahan Resmi"]');
        $this->assertStringContainsString('PEMBANGUNAN ZI WBK/WBBM PA LUWUK', $ziHtml);
        $this->assertStringContainsString('Enam Area Perubahan Resmi', $ziHtml);

        $annHtml = do_shortcode('[pa_official_announcements limit="4" title="Siaran & Pengumuman Peradilan"]');
        $this->assertStringContainsString('SIARAN &amp; PENGUMUMAN PERADILAN', $annHtml);

        $spgHtml = do_shortcode('[pa_statistik_pegawai title="Demografi SDM PA Luwuk"]');
        $this->assertStringContainsString('Demografi SDM PA Luwuk', $spgHtml);

        $GLOBALS['pa_test_options']         = $prevOpts;
        $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
        $GLOBALS['wpdb']                    = $prevWpdb;
        $GLOBALS['pa_test_posts']           = $prevPosts;
        $GLOBALS['pa_test_view']            = $prevView;

        // 4. Grid Editor exposes Pimpinan Coverflow controls inside Welcome block & visible grid subtitle indicator
        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        foreach (array(
            'id="pa-ed-sec-welcome"',
            'id="pa-ed-w-mode"',
            'id="pa-ed-w-cflimit"',
            'id="pa-ed-w-cftitle"',
            'id="pa-ed-w-cfsub"',
            'id="pa-ed-w-kicker"',
            'id="pa-gb-h-ldr-title"',
            'name="leader_coverflow_title"',
            'name="leader_coverflow_subtitle"',
            '+ Coverflow 3D ',
        ) as $needle) {
            $this->assertStringContainsString($needle, $admSrc);
        }
    }

    public function testOfficialFeedsContrastRedesignAndImageFallbackHardening(): void {
        if (!function_exists('pa_portal_render_inovasi_grid')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php';
        }
        $prevOpts  = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo  = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        $prevWpdb  = $GLOBALS['wpdb'] ?? null;
        $prevPosts = $GLOBALS['pa_test_posts'] ?? array();
        $GLOBALS['pa_test_posts'] = array();
        if (!defined('ARRAY_A')) {
            define('ARRAY_A', 'ARRAY_A');
        }
        $GLOBALS['wpdb'] = new class {
            public string $prefix = 'wp_';
            public function get_var($q) { return 'wp_pa_portal_records'; }
            public function get_results($q) { return array(); }
            public function get_row($q) { return null; }
            public function query($q) { return true; }
            public function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
            public function prepare($q, ...$a) { return $q; }
        };
        $GLOBALS['pa_test_options']['pa_portal_records_db_ver'] = defined('PA_PORTAL_RECORDS_DB_VER') ? PA_PORTAL_RECORDS_DB_VER : '1';
        $GLOBALS['pa_test_options']['pa_official_feeds_cache'] = array(
            'ma' => array(
                array(
                    'title'      => 'Berita Mahkamah Agung Dengan Foto',
                    'link'       => 'https://kepaniteraan.mahkamahagung.go.id/id/test-ma-1',
                    'date_label' => '11 Des 2026',
                    'excerpt'    => 'Ringkasan pengumuman MA.',
                    'thumb'      => 'https://kepaniteraan.mahkamahagung.go.id/images/sdm_luhur_makmur.png',
                ),
                array(
                    'title'      => 'Item Kedua MA RI',
                    'link'       => 'https://kepaniteraan.mahkamahagung.go.id/id/test-ma-2',
                    'date_label' => '02 Des 2026',
                    'excerpt'    => '',
                    'thumb'      => 'https://kepaniteraan.mahkamahagung.go.id/images/2026_rekrut_pp.png',
                ),
            ),
            'badilag' => array(
                array(
                    'title'      => 'Undangan Rapat Badilag Terbaru',
                    'link'       => 'https://badilag.mahkamahagung.go.id/pengumuman-elektronik/test-bd',
                    'date_label' => '11 Des 2026',
                    'excerpt'    => 'Ditjen Badilag MA RI',
                    'thumb'      => '',
                ),
            ),
            'pta'        => array(),
            'has_thumbs' => 2,
            'updated_at' => time(),
        );
        $GLOBALS['pa_sinova_settings_memo'] = null;

        $html = do_shortcode('[pa_official_announcements limit="4"]');

        $GLOBALS['pa_test_options']         = $prevOpts;
        $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
        $GLOBALS['wpdb']                    = $prevWpdb;
        $GLOBALS['pa_test_posts']           = $prevPosts;

        // 1. Agency color classes, layered Smart Cover fallback under spotlight img, & referrer policy
        $this->assertStringContainsString('pa-feed-card is-satker', $html);
        $this->assertStringContainsString('pa-feed-card is-ma', $html);
        $this->assertStringContainsString('pa-feed-card is-badilag', $html);
        $this->assertStringContainsString('pa-ann-spot-fb', $html);
        $this->assertStringContainsString('pa-ann-spot-img', $html);
        $this->assertStringContainsString('pa-feed-thumb-fb', $html);
        $this->assertStringContainsString('referrerpolicy="no-referrer"', $html);
        $this->assertStringContainsString('pa-smart-cover is-ma', $html);
        $this->assertStringContainsString('pa-smart-cover is-badilag', $html);

        // 2. High-contrast CSS locks, badge clearance, JS fallbacks, & 22s/10MB WebP optimizer
        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        foreach (array(
            'color: #0f172a !important;',
            'padding: 40px 14px 14px !important;',
            '.pa-smart-cover strong.pa-sc-title',
            'color: #ffffff !important;',
            'function makeSmartCoverDom(',
            '.pa-ann-spot-media img.pa-ann-spot-img',
            'getimagesizefromstring($body)',
            '10485760',
        ) as $needle) {
            $this->assertStringContainsString($needle, $uiSrc);
        }
    }

    public function testYoutubeAdaptivePlaylistAndSingleLeaderCardPolish(): void {
        if (!function_exists('pa_portal_fetch_youtube_playlist')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php';
        }
        if (!function_exists('pa_sinova_render_pimpinan_coverflow')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php';
        }

        $prevOpts  = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo  = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        $prevWpdb  = $GLOBALS['wpdb'] ?? null;
        $prevPosts = $GLOBALS['pa_test_posts'] ?? array();
        $prevView  = is_array($GLOBALS['pa_test_view'] ?? null) ? $GLOBALS['pa_test_view'] : array();
        if (!defined('ARRAY_A')) {
            define('ARRAY_A', 'ARRAY_A');
        }
        $GLOBALS['wpdb'] = new class {
            public string $prefix = 'wp_';
            public function get_var($q) { return 'wp_pa_portal_records'; }
            public function get_results($q) { return array(); }
            public function get_row($q) { return null; }
            public function query($q) { return true; }
            public function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
            public function prepare($q, ...$a) { return $q; }
        };
        $GLOBALS['pa_test_posts'] = array();
        $GLOBALS['pa_test_view']  = array_merge($prevView, array('is_front_page' => true));
        $GLOBALS['pa_test_options']['pa_portal_records_db_ver'] = defined('PA_PORTAL_RECORDS_DB_VER') ? PA_PORTAL_RECORDS_DB_VER : '1';
        $GLOBALS['pa_test_options']['pa_sinova_starter_settings'] = array(
            'satker_name'         => 'Pengadilan Agama Sorong Kelas II',
            'leader_name'         => 'Ketua Pengadilan Agama',
            'leader_title'        => 'Ketua Pengadilan Agama',
            'leader_display_mode' => 'coverflow_pimpinan',
            'youtube_playlist_id' => '',
            'youtube_video_urls'  => '',
        );
        $GLOBALS['pa_sinova_settings_memo'] = null;

        // 1. 1 video => full-width player without playlist list or mini thumbnail
        $oneManual = 'https://youtu.be/dQw4w9WgXcQ | Video Informasi Layanan #1';
        $ytOne     = do_shortcode('[pa_youtube_playlist manual="' . $oneManual . '" limit="1"]');
        $this->assertStringContainsString('pa-yt-stage is-single', $ytOne);
        $this->assertStringContainsString('maxresdefault.jpg', $ytOne);
        $this->assertStringContainsString('data-yt-fb="https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg"', $ytOne);
        $this->assertStringNotContainsString('pa-yt-playlist', $ytOne);
        $this->assertStringNotContainsString('pa-yt-item', $ytOne);
        $this->assertStringNotContainsString('pa-yt-ithumb', $ytOne);

        // 2. 3 videos => playlist positioned below video without mini thumbnails
        $threeManual = "https://youtu.be/dQw4w9WgXcQ | Video Satu\nhttps://youtu.be/M7lc1UVf-VE | Video Dua\nhttps://youtu.be/jNQXAC9IVRw | Video Tiga";
        $ytThree     = do_shortcode('[pa_youtube_playlist manual="' . $threeManual . '" limit="6"]');
        $this->assertStringContainsString('pa-yt-stage is-bottom', $ytThree);
        $this->assertStringContainsString('pa-yt-playlist is-bottom', $ytThree);
        $this->assertStringContainsString('pa-yt-list', $ytThree);
        $this->assertStringContainsString('Playlist Video (3)', $ytThree);
        $this->assertStringContainsString('data-yt-select', $ytThree);
        $this->assertStringNotContainsString('pa-yt-ithumb', $ytThree);

        // 3. 4 videos => side layout on wide panel, bottom layout when narrow="1"
        $fourManual = $threeManual . "\nhttps://youtu.be/9bZkp7q19f0 | Video Empat";
        $ytFourWide = do_shortcode('[pa_youtube_playlist manual="' . $fourManual . '" limit="6"]');
        $this->assertStringContainsString('pa-yt-stage is-side', $ytFourWide);
        $this->assertStringContainsString('pa-yt-playlist is-side', $ytFourWide);
        $this->assertStringNotContainsString('pa-yt-ithumb', $ytFourWide);

        $ytFourNarrow = do_shortcode('[pa_youtube_playlist manual="' . $fourManual . '" limit="6" narrow="1"]');
        $this->assertStringContainsString('pa-yt-stage is-bottom', $ytFourNarrow);
        $this->assertStringContainsString('pa-yt-playlist is-bottom', $ytFourNarrow);
        $this->assertStringNotContainsString('pa-yt-ithumb', $ytFourNarrow);

        // 4. Single-leader Coverflow polish & deduplicated role label
        $cfHtml = pa_sinova_render_pimpinan_coverflow(array(
            'source'  => 'pimpinan',
            'limit'   => 9,
            'compact' => '1',
        ));
        $this->assertStringContainsString('pa-cf3d-section is-compact is-single', $cfHtml);
        $this->assertStringContainsString('<span class="pa-cf3d-role">Pengadilan Agama Sorong Kelas II</span>', $cfHtml);

        $GLOBALS['pa_test_options']         = $prevOpts;
        $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
        $GLOBALS['wpdb']                    = $prevWpdb;
        $GLOBALS['pa_test_posts']           = $prevPosts;
        $GLOBALS['pa_test_view']            = $prevView;

        // 5. Restored & adaptive CSS rules + HD poster JS fallback present
        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        foreach (array(
            '.pa-yt-item {',
            '.pa-yt-edu-stage {',
            'html[data-pa-theme="dark"] .pa-yt-item {',
            '.pa-yt-stage.is-single {',
            '.pa-yt-stage.is-bottom {',
            '.pa-yt-stage.is-side {',
            '@container (max-width: 600px)',
            '.pa-cf3d-section.is-single .pa-cf3d-stage',
            'text-wrap: balance;',
            'height: 292px;',
            'function swapPosterFb()',
        ) as $needle) {
            $this->assertStringContainsString($needle, $uiSrc);
        }
    }

    public function testV330TotpQrFormatInfoAndProvisioningUri(): void {
        if (!function_exists('pa_starter_totp_provisioning_uri')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-security-hardening.php';
        }
        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        try {
            update_option('pa_sinova_starter_settings', array('satker_name' => 'PA Mimika'));
            $GLOBALS['pa_sinova_settings_memo'] = null;
            $fakeUser = new WP_User(array('ID' => 7, 'user_login' => 'adminmimika'));
            $uri      = pa_starter_totp_provisioning_uri($fakeUser, 'JBSWY3DPEHPK3PXP');
            $this->assertStringContainsString('otpauth://totp/', $uri);
            $this->assertStringContainsString('issuer=PA%20Mimika', $uri);

            $svg = pa_sinova_totp_qr_svg($uri);
            $this->assertStringContainsString('<svg xmlns="http://www.w3.org/2000/svg"', $svg);
            $this->assertStringContainsString('width="196"', $svg);
            // Version 3 QR (29x29) + 8 (4-module quiet zone on all sides) = 37x37
            $this->assertTrue((bool) preg_match('/viewBox="0 0 (\d+) \1"/', $svg, $vbM));
            $vbSize = (int) ($vbM[1] ?? 0);
            $this->assertGreaterThan(36, $vbSize);
            $this->assertStringContainsString('<path d="M', $svg);
            // Top-left finder corners sit at (4,4) thanks to 4-module quiet zone
            $this->assertStringContainsString('M4,4h1v1h-1z', $svg);
        } finally {
            $GLOBALS['pa_test_options']        = $prevOpts;
            $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
        }
    }

    public function testV330PurePhpHtmlTableAndXmlFeedFallbacks(): void {
        if (!function_exists('pa_portal_extract_html_tables')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php';
        }

        // 1. Pure-PHP HTML table extractor handles nested tables & SIPP jadwal rows without DOMDocument
        $nestedSippHtml = '<html><body><table><tr><td>Wrapper<table><thead><tr><th>No</th><th>Tanggal</th><th>Nomor Perkara</th><th>Jam</th><th>Ruang</th><th>Agenda</th></tr></thead><tbody><tr><td>1</td><td>16 Des 2026</td><td>0214/Pdt.G/2026/PA.Mmk</td><td>09.00</td><td>Ruang Sidang I</td><td>Sidang Pertama <a href="/perkara/214">Detil</a></td></tr></tbody></table></td></tr></table></body></html>';
        $tablesFb = pa_portal_extract_html_tables($nestedSippHtml, false, true);
        $this->assertGreaterThan(1, count($tablesFb));

        $sippParsed = pa_portal_parse_sipp_web_html($nestedSippHtml, 'https://sipp.pa-mimika.go.id/list_jadwal_sidang', 10);
        $this->assertSame('ok', $sippParsed['status'] ?? '');
        $this->assertCount(1, (array) ($sippParsed['items'] ?? array()));
        $this->assertSame('0214/Pdt.G/2026/PA.Mmk', $sippParsed['items'][0]['title'] ?? '');
        $this->assertSame('https://sipp.pa-mimika.go.id/perkara/214', $sippParsed['items'][0]['detail_url'] ?? '');

        // 2. Excel .xls HTML table fallback preserves multi-line <br> separators
        $xlsRes = pa_portal_read_html_xls_rows('<table><tr><th>Nomor Perkara</th><th>Keterangan</th></tr><tr><td>0012/Pdt.P/2026/PA.Mmk</td><td>Dispensasi<br>Kawin</td></tr></table>');
        $this->assertTrue((bool) ($xlsRes['ok'] ?? false));
        $this->assertSame('Dispensasi · Kawin', $xlsRes['rows'][1][1] ?? '');

        // 3. Pure-PHP RSS 2.0 & Atom fallback parses CDATA, media:thumbnail & yt:videoId
        $rssXml = '<rss version="2.0" xmlns:media="http://search.yahoo.com/mrss/"><channel><item><title><![CDATA[Pengumuman PA Mimika]]></title><link>https://pa-mimika.go.id/berita/1</link><pubDate>Wed, 16 Dec 2026 08:00:00 +0900</pubDate><media:thumbnail url="https://pa-mimika.go.id/img/1.jpg"/><description><![CDATA[<p>Ringkasan pengumuman</p>]]></description></item></channel></rss>';
        $rssRaw = pa_portal_parse_xml_feed_items_raw($rssXml, 5);
        $this->assertCount(1, $rssRaw);
        $this->assertSame('Pengumuman PA Mimika', $rssRaw[0]['title'] ?? '');
        $this->assertSame('https://pa-mimika.go.id/img/1.jpg', $rssRaw[0]['thumb'] ?? '');

        $atomXml = '<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015"><entry><title>Video Sidang</title><link rel="alternate" href="https://www.youtube.com/watch?v=dQw4w9WgXcQ"/><yt:videoId>dQw4w9WgXcQ</yt:videoId></entry></feed>';
        $atomRaw = pa_portal_parse_xml_feed_items_raw($atomXml, 5);
        $this->assertSame('https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg', $atomRaw[0]['thumb'] ?? '');

        $feedsSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php');
        $this->assertStringNotContainsString('Ekstensi PHP DOMDocument tidak aktif', $feedsSrc);
    }

    public function testV330PanggilanRelaasEightFieldsAndShortcodes(): void {
        if (!function_exists('pa_portal_render_panggilan_relaas_table')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php';
        }
        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        $prevWpdb = $GLOBALS['wpdb'] ?? null;
        try {
            update_option('pa_sinova_starter_settings', array(
                'enable_panggilan_ghaib' => '1',
                'ghaib_service_label'    => 'Panggilan Relaas',
            ));
            $GLOBALS['pa_sinova_settings_memo'] = null;
            $this->assertSame('Panggilan Relaas', pa_sinova_ghaib_label());

            // 1. Validate 8-field payload construction for Panggilan Relaas / PBT
            $payloadRes = pa_sinova_build_record_payload(array(
                'rec_type'                => 'ghaib',
                'rec_title'               => '0310/Pdt.G/2026/PA.Lwk',
                'rec_ghaib_jenis_relaas'  => 'Relaas Pemberitahuan Putusan Ghoib',
                'rec_ghaib_status_pihak'  => 'Tergugat Ghoib/Tidak Diketahui Alamatnya',
                'rec_ghaib_jenis_perkara' => 'Gugatan',
                'rec_ghaib_upload_relaas' => 'Relaas Pemberitahuan Tergugat/Termohon Ghoib',
                'rec_ghaib_status_hukum'  => 'Kasasi',
                'rec_meta_1'              => 'Ahmad bin Fulan',
                'rec_meta_2'              => 'https://drive.google.com/file/d/ABC123xyz/view?usp=sharing',
                'rec_date'                => '2026-12-16',
                'rec_sort_order'          => 7,
            ));
            $this->assertSame('', $payloadRes['error'] ?? 'err');
            $savedMeta = json_decode((string) ($payloadRes['data']['meta_json'] ?? '{}'), true);
            $this->assertSame('Relaas Pemberitahuan Putusan Ghoib', $savedMeta['jenis_relaas'] ?? '');
            $this->assertSame('Tergugat Ghoib/Tidak Diketahui Alamatnya', $savedMeta['status_pihak'] ?? '');
            $this->assertSame('Gugatan', $savedMeta['jenis_perkara'] ?? '');
            $this->assertSame('Relaas Pemberitahuan Tergugat/Termohon Ghoib', $savedMeta['upload_relaas'] ?? '');
            $this->assertSame('Kasasi', $savedMeta['status_hukum'] ?? '');
            $this->assertSame(7, (int) ($savedMeta['nomor_urut'] ?? 0));

            // 2. Frontend shortcode renders both unified table & PBT-filtered table without duplicate dialog
            if (!defined('ARRAY_A')) {
                define('ARRAY_A', 'ARRAY_A');
            }
            $GLOBALS['wpdb'] = new class {
                public string $prefix = 'wp_';
                public function get_var($q) { return 'wp_pa_portal_records'; }
                public function get_results($q) {
                    return array(
                        array(
                            'id'         => 11,
                            'title'      => '0301/Pdt.P/2026/PA.Lwk',
                            'subtitle'   => 'Termohon Ghoib/Tidak Diketahui Alamatnya',
                            'category'   => 'Permohonan',
                            'event_date' => '2026-12-20',
                            'sort_order' => 1,
                            'meta_json'  => wp_json_encode(array(
                                'pihak'         => 'Fulana binti Contoh',
                                'status_pihak'  => 'Termohon Ghoib/Tidak Diketahui Alamatnya',
                                'jenis_relaas'  => 'Relaas Panggilan Ghoib',
                                'jenis_perkara' => 'Permohonan',
                                'upload_relaas' => 'Relaas Panggilan Tergugat/Termohon Ghoib',
                                'status_hukum'  => 'Proses Persidangan',
                                'nomor_urut'    => 1,
                                'doc_url'       => 'https://drive.google.com/drive/folders/FOLDER_ONLY',
                            )),
                        ),
                        array(
                            'id'         => 12,
                            'title'      => '0310/Pdt.G/2026/PA.Lwk',
                            'subtitle'   => 'Tergugat Ghoib/Tidak Diketahui Alamatnya',
                            'category'   => 'Gugatan',
                            'event_date' => '2026-12-16',
                            'sort_order' => 2,
                            'meta_json'  => wp_json_encode(array(
                                'pihak'         => 'Ahmad bin Fulan',
                                'status_pihak'  => 'Tergugat Ghoib/Tidak Diketahui Alamatnya',
                                'jenis_relaas'  => 'Relaas Pemberitahuan Putusan Ghoib',
                                'jenis_perkara' => 'Gugatan',
                                'upload_relaas' => 'Relaas Pemberitahuan Tergugat/Termohon Ghoib',
                                'status_hukum'  => 'BHT',
                                'nomor_urut'    => 2,
                                'doc_url'       => 'https://drive.google.com/file/d/FILE_OK_99/view?usp=sharing',
                            )),
                        ),
                    );
                }
                public function get_row($q) { return null; }
                public function query($q) { return true; }
                public function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
                public function prepare($q, ...$a) { return $q; }
            };
            $GLOBALS['pa_test_options']['pa_portal_records_db_ver'] = defined('PA_PORTAL_RECORDS_DB_VER') ? PA_PORTAL_RECORDS_DB_VER : '1';

            $allHtml = do_shortcode('[pa_panggilan_ghaib]');
            $pbtHtml = do_shortcode('[pa_panggilan_relaas jenis="pbt"]');
            $this->assertStringContainsString('Panggilan Relaas', $allHtml);
            $this->assertStringContainsString('0301/Pdt.P/2026/PA.Lwk', $allHtml);
            $this->assertStringContainsString('0310/Pdt.G/2026/PA.Lwk', $allHtml);
            $this->assertStringContainsString('https://drive.google.com/file/d/FILE_OK_99/preview', $allHtml);
            // Drive folder link must offer Buka Tautan instead of broken Preview iframe
            $this->assertStringContainsString('Buka Tautan', $allHtml);

            $this->assertStringContainsString('0310/Pdt.G/2026/PA.Lwk', $pbtHtml);
            $this->assertStringNotContainsString('0301/Pdt.P/2026/PA.Lwk', $pbtHtml);
            $this->assertStringNotContainsString('id="pa-ghaib-preview-dlg"', $pbtHtml);
        } finally {
            $GLOBALS['pa_test_options']        = $prevOpts;
            $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
            $GLOBALS['wpdb']                    = $prevWpdb;
        }
    }

    public function testV330SubmenuIconPackToggleAndZeroBloatMap(): void {
        if (!function_exists('pa_sinova_mm_export_snapshot')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-menu-manager.php';
        }
        $catalog = pa_sinova_menu_icon_pack_catalog();
        $this->assertCount(48, $catalog);
        $this->assertSame('calendar', pa_sinova_guess_menu_icon_key('Jadwal Sidang & SIPP'));
        $this->assertSame('scroll-text', pa_sinova_guess_menu_icon_key('Panggilan Relaas & PBT'));
        $this->assertSame('accessibility', pa_sinova_guess_menu_icon_key('Layanan Disabilitas & Lansia'));

        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        $prevUsed = $GLOBALS['pa_nav_used_icons'] ?? null;
        try {
            // Disabled by default -> zero bloat
            update_option('pa_sinova_starter_settings', array('submenu_icons_enabled' => '0'));
            $GLOBALS['pa_sinova_settings_memo'] = null;
            $GLOBALS['pa_nav_used_icons']      = array();
            $childItem = (object) array('ID' => 99, 'menu_item_parent' => 10, 'title' => 'Jadwal Sidang', 'url' => '/jadwal/', 'object' => 'page');
            $offRes    = pa_sinova_resolve_nav_submenu_icon($childItem);
            $this->assertSame('', $offRes['ico']);
            $this->assertCount(0, $GLOBALS['pa_nav_used_icons']);

            // Enabled -> emits slug and populates used-icons set; parent items remain clean
            update_option('pa_sinova_starter_settings', array('submenu_icons_enabled' => '1'));
            $GLOBALS['pa_sinova_settings_memo'] = null;
            $topItem = (object) array('ID' => 10, 'menu_item_parent' => 0, 'title' => 'Layanan Hukum', 'url' => '#', 'object' => 'custom');
            $this->assertSame('', pa_sinova_resolve_nav_submenu_icon($topItem)['ico']);
            $onRes = pa_sinova_resolve_nav_submenu_icon($childItem);
            $this->assertSame('calendar', $onRes['ico']);
            $this->assertTrue(!empty($GLOBALS['pa_nav_used_icons']['calendar']));

            $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
            $mmSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-menu-manager.php');
            $this->assertStringContainsString('pa-nav-icons-map', $uiSrc);
            $this->assertStringContainsString('createElementNS(svgNs', $uiSrc);
            $this->assertStringContainsString('pa-mm-icon-dlg', $mmSrc);
            $this->assertStringContainsString('_pa_mm_icon', $mmSrc);
        } finally {
            $GLOBALS['pa_test_options']        = $prevOpts;
            $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
            $GLOBALS['pa_nav_used_icons']      = $prevUsed;
        }
    }

    public function testV330PartnerBugFixesPreviewUnlinkJoomlaBuilderAndCache(): void {
        if (!function_exists('pa_sinova_build_preview_url')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sinova-hub.php';
        }
        if (!function_exists('pa_sinova_joomla_clean_tags')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-joomla-migration-wizard.php';
        }
        if (!function_exists('pa_kd_builder_compile_block')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-visual-builder.php';
        }

        // 1. Hub preview URL fixes (uc?id=, Google Docs, reject folders)
        $this->assertSame('', pa_sinova_build_preview_url('https://drive.google.com/drive/folders/1XYZABC'));
        $this->assertSame('https://drive.google.com/file/d/FILE987/preview', pa_sinova_build_preview_url('https://drive.google.com/uc?export=download&id=FILE987'));
        $this->assertSame('https://docs.google.com/document/d/DOC555/preview', pa_sinova_build_preview_url('https://docs.google.com/document/d/DOC555/edit'));

        // 2. Joomla cleaner strips attributed {source}/{gallery} & converts {pdf=...}
        $cleaned = pa_sinova_joomla_clean_tags('{source 0}<?php echo 1; ?>{/source}<p>Info {pdf=https://pa-satker.go.id/doc.pdf|Unduh File}</p>{gallery dir="foto"}img.jpg{/gallery}');
        $this->assertStringNotContainsString('{source', $cleaned);
        $this->assertStringNotContainsString('{gallery', $cleaned);
        $this->assertStringContainsString('href="https://pa-satker.go.id/doc.pdf"', $cleaned);
        $this->assertStringContainsString('>Unduh File</a>', $cleaned);

        // 3. Visual Builder allows YouTube limit=1, strips Drive ?usp=sharing & keeps <thead> after blank line
        $sanBlocks = pa_kd_builder_sanitize_blocks(array(
            array('id' => 'yt1', 'type' => 'youtube', 'data' => array('limit' => 1, 'title' => 'Satu Video')),
        ));
        $this->assertSame(1, (int) ($sanBlocks[0]['data']['limit'] ?? 0));

        $pdfCompiled = pa_kd_builder_compile_block(array(
            'type' => 'pdf',
            'data' => array('url' => 'https://drive.google.com/file/d/DRIVE444/view?usp=sharing', 'title' => 'Relaas'),
        ));
        $this->assertStringContainsString('https://drive.google.com/file/d/DRIVE444/preview', $pdfCompiled);
        $this->assertStringNotContainsString('/view?usp=sharing/preview', $pdfCompiled);

        $tblCompiled = pa_kd_builder_compile_block(array(
            'type' => 'table',
            'data' => array('rows' => "\nKolom A | Kolom B\nIsi 1 | Isi 2"),
        ));
        $this->assertStringContainsString('<thead><tr><th>Kolom A</th><th>Kolom B</th></tr></thead>', $tblCompiled);

        // 4. Page cache invalidation tracks menu icon meta & security self-heal skips admin lazy files
        $cacheSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-home-page-cache.php');
        $secSrc   = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-security-hardening.php');
        $this->assertStringContainsString("'_pa_mm_icon'", $cacheSrc);
        $this->assertStringContainsString("strpos(\$remoteRel, 'wordpress-mu-plugins/admin/') !== 0", $secSrc);
    }

    public function testSidebarNavMatcherSupportsCustomLinksLevel3RedirectsAndChildPages(): void {
        if (!function_exists('pa_sinova_match_nav_item_for_page')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php';
        }
        if (!function_exists('pa_sinova_mm_resolve_internal_page_id')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-menu-manager.php';
        }

        // 1. URL path normalization across protocols, www, relative, subdirectory, index.php, ?page_id=, and external hosts
        $home = 'https://pa-pulaupunjung.go.id/';
        $n1   = pa_sinova_normalize_internal_menu_path('http://www.pa-pulaupunjung.go.id/prosedur-berperkara-tingkat-pertama', $home);
        $this->assertTrue($n1['internal']);
        $this->assertSame('prosedur-berperkara-tingkat-pertama', $n1['path']);

        $n2 = pa_sinova_normalize_internal_menu_path('./prosedur-berperkara-tingkat-pertama/', $home);
        $this->assertTrue($n2['internal']);
        $this->assertSame('prosedur-berperkara-tingkat-pertama', $n2['path']);

        $nSub = pa_sinova_normalize_internal_menu_path('https://example.go.id/portal/index.php/layanan/e-court/', 'https://example.go.id/portal/');
        $this->assertTrue($nSub['internal']);
        $this->assertSame('layanan/e-court', $nSub['path']);

        $nPid = pa_sinova_normalize_internal_menu_path('/?page_id=205', $home);
        $this->assertTrue($nPid['internal']);
        $this->assertSame(205, $nPid['page_id']);

        $this->assertFalse(pa_sinova_normalize_internal_menu_path('#', $home)['internal']);
        $this->assertFalse(pa_sinova_normalize_internal_menu_path('https://ecourt.mahkamahagung.go.id/', $home)['internal']);

        // 2. Level-3 Custom Link submenu matches target page and preserves ancestor trail to Layanan Hukum
        $menuItems = array(
            (object) array('ID' => 10, 'menu_item_parent' => 0, 'type' => 'custom', 'object' => 'custom', 'object_id' => 10, 'title' => 'Layanan Hukum', 'url' => '#'),
            (object) array('ID' => 20, 'menu_item_parent' => 10, 'type' => 'post_type', 'object' => 'page', 'object_id' => 100, 'title' => 'Prosedur Berperkara', 'url' => 'https://pa-pulaupunjung.go.id/prosedur-berperkara/'),
            (object) array('ID' => 30, 'menu_item_parent' => 20, 'type' => 'custom', 'object' => 'custom', 'object_id' => 30, 'title' => 'Prosedur Berperkara di Tingkat Pertama', 'url' => 'https://pa-pulaupunjung.go.id/prosedur-berperkara-di-tingkat-pertama'),
            (object) array('ID' => 40, 'menu_item_parent' => 10, 'type' => 'post_type', 'object' => 'page', 'object_id' => 101, 'title' => 'Informasi e-Court', 'url' => 'https://pa-pulaupunjung.go.id/informasi-e-court/'),
        );
        $lvl3Match = pa_sinova_match_nav_item_for_page(
            $menuItems,
            205,
            'https://pa-pulaupunjung.go.id/prosedur-berperkara-di-tingkat-pertama/',
            $home
        );
        $this->assertSame(30, (int) ($lvl3Match['current_item']->ID ?? 0));
        $this->assertFalse($lvl3Match['matched_via_ancestor']);
        $this->assertSame(20, (int) ($lvl3Match['current_item']->menu_item_parent ?? 0));

        // 3. Page redirected away via _pa_mm_mode (redirect_same) skips source page & matches target URL item
        $redirItems = array(
            (object) array('ID' => 10, 'menu_item_parent' => 0, 'type' => 'custom', 'object' => 'custom', 'object_id' => 10, 'title' => 'Layanan Hukum', 'url' => '#'),
            (object) array('ID' => 50, 'menu_item_parent' => 10, 'type' => 'post_type', 'object' => 'page', 'object_id' => 205, 'title' => 'Dialihkan', 'url' => '/halaman-lain/'),
            (object) array('ID' => 51, 'menu_item_parent' => 10, 'type' => 'post_type', 'object' => 'page', 'object_id' => 305, 'title' => 'Target Pengganti', 'url' => '/prosedur-tingkat-pertama/'),
        );
        $redirMatch = pa_sinova_match_nav_item_for_page($redirItems, 205, 'https://pa-pulaupunjung.go.id/prosedur-tingkat-pertama/', $home);
        $this->assertSame(51, (int) ($redirMatch['current_item']->ID ?? 0));

        // 4. Hierarchical WordPress child page fallback when child page is not directly in the menu
        $childFallback = pa_sinova_match_nav_item_for_page(
            $menuItems,
            206,
            'https://pa-pulaupunjung.go.id/prosedur-berperkara/lampiran-tambahan/',
            $home,
            array(100)
        );
        $this->assertSame(20, (int) ($childFallback['current_item']->ID ?? 0));
        $this->assertTrue($childFallback['matched_via_ancestor']);

        // 5. Explicit post submenu item matches when postType='post', while unrelated news post returns null
        $postMenuItems = array(
            (object) array('ID' => 10, 'menu_item_parent' => 0, 'type' => 'custom', 'object' => 'custom', 'object_id' => 10, 'title' => 'Layanan Hukum', 'url' => '#'),
            (object) array('ID' => 60, 'menu_item_parent' => 10, 'type' => 'post_type', 'object' => 'post', 'object_id' => 777, 'title' => 'Artikel Prosedur', 'url' => 'https://pa-pulaupunjung.go.id/artikel-prosedur/'),
        );
        $postMatch = pa_sinova_match_nav_item_for_page($postMenuItems, 777, 'https://pa-pulaupunjung.go.id/artikel-prosedur/', $home, array(), 'post');
        $this->assertSame(60, (int) ($postMatch['current_item']->ID ?? 0));
        $unrelatedPost = pa_sinova_match_nav_item_for_page($postMenuItems, 888, 'https://pa-pulaupunjung.go.id/berita-harian/', $home, array(), 'post');
        $this->assertSame(null, $unrelatedPost['current_item']);

        // 6. Menu Manager internal URL resolver guards against external URLs, fragments, and extra query strings
        $this->assertSame(0, pa_sinova_mm_resolve_internal_page_id('https://mahkamahagung.go.id/profil', $home));
        $this->assertSame(0, pa_sinova_mm_resolve_internal_page_id('/layanan/#bagian', $home));
        $this->assertSame(0, pa_sinova_mm_resolve_internal_page_id('/layanan/?tab=2', $home));

        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $mmSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-menu-manager.php');
        $this->assertStringContainsString('pa_sinova_match_nav_item_for_page(', $uiSrc);
        $this->assertStringContainsString('pa_sinova_get_primary_nav_menu_items()', $uiSrc);
        $this->assertStringContainsString('pa_sinova_mm_resolve_internal_page_id(', $mmSrc);
    }

    public function testPegawaiFieldVisibilityHidesNipAndSelectedSimtepaFields(): void {
        if (!function_exists('pa_portal_pegawai_field_catalog')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php';
        }
        if (!function_exists('pa_sinova_render_pimpinan_coverflow')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php';
        }

        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        $prevWpdb = $GLOBALS['wpdb'] ?? null;

        try {
            // 1. Default settings keep pegawai_hidden_fields empty (backward-compatible)
            $GLOBALS['pa_test_options']        = array();
            $GLOBALS['pa_sinova_settings_memo'] = null;
            $defCfg                             = pa_sinova_get_settings();
            $this->assertSame('', $defCfg['pegawai_hidden_fields'] ?? null);

            $catalog = pa_portal_pegawai_field_catalog();
            foreach (array('nip', 'ttl', 'gol', 'tmt', 'edu', 'lhkpn', 'r_edu', 'r_jab') as $expectedKey) {
                $this->assertTrue(isset($catalog[$expectedKey]), "Missing catalog key {$expectedKey}");
            }

            $allVis = pa_portal_pegawai_field_visibility_config($defCfg);
            $this->assertSame(array(), $allVis['hidden']);
            $this->assertCount(8, $allVis['visible']);

            // 2. Parsing custom hidden fields ignores unknown keys
            $privCfg = pa_portal_pegawai_field_visibility_config(array('pegawai_hidden_fields' => 'nip, ttl, bogus_field'));
            $this->assertSame(array('nip', 'ttl'), $privCfg['hidden']);
            $this->assertFalse(isset($privCfg['visible_map']['nip']));
            $this->assertFalse(isset($privCfg['visible_map']['ttl']));
            $this->assertTrue(isset($privCfg['visible_map']['gol']));

            // 3. Detail payload filter masks hidden fields while preserving identity & role
            $sampleDetail = array(
                'name'         => 'Dr. H. Ahmad Test, S.H., M.H.',
                'role'         => 'Ketua Pengadilan Agama',
                'group'        => 'Pimpinan',
                'photo'        => 'https://example.go.id/foto.jpg',
                'init'         => 'AT',
                'nip'          => '197001011995031001',
                'gol'          => 'Pembina Utama Muda (IV/c)',
                'tmt'          => '01-04-2024',
                'edu'          => 'S3 Ilmu Hukum',
                'satker'       => 'PA Pulau Punjung',
                'tempat_lahir' => 'Padang',
                'tgl_lahir'    => '1970-01-01',
                'lhkpn'        => array('https://elhkpn.kpk.go.id/demo'),
                'r_edu'        => 'S1 Syariah; S3 Ilmu Hukum',
                'r_jab'        => 'Ketua PA (2024)',
            );
            $filtered = pa_portal_pegawai_filter_public_detail($sampleDetail, $privCfg);
            $this->assertSame('', $filtered['nip']);
            $this->assertSame('', $filtered['tempat_lahir']);
            $this->assertSame('', $filtered['tgl_lahir']);
            $this->assertSame('Pembina Utama Muda (IV/c)', $filtered['gol']);
            $this->assertSame('Dr. H. Ahmad Test, S.H., M.H.', $filtered['name']);

            $hideAllCfg = pa_portal_pegawai_field_visibility_config(array(
                'pegawai_hidden_fields' => 'nip,ttl,gol,tmt,edu,lhkpn,r_edu,r_jab',
            ));
            $filteredAll = pa_portal_pegawai_filter_public_detail($sampleDetail, $hideAllCfg);
            $this->assertSame('', $filteredAll['gol']);
            $this->assertSame('', $filteredAll['tmt']);
            $this->assertSame('', $filteredAll['edu']);
            $this->assertSame('', $filteredAll['r_edu']);
            $this->assertSame('', $filteredAll['r_jab']);
            $this->assertSame(array(), $filteredAll['lhkpn']);

            // 4. End-to-end rendered [pa_pegawai_grid] and Coverflow omit hidden NIP & TTL everywhere (HTML, data-search, data-peg-detail, placeholder)
            if (!defined('ARRAY_A')) {
                define('ARRAY_A', 'ARRAY_A');
            }
            $sampleMetaJson = json_encode(array(
                'nip'                => '197001011995031001',
                'gol'                => 'Pembina Utama Muda (IV/c)',
                'edu'                => 'S3 Ilmu Hukum',
                'tmt'                => '01-04-2024',
                'satker'             => 'PA Pulau Punjung',
                'tempat_lahir'       => 'Padang',
                'tgl_lahir'          => '1970-01-01',
                'lhkpn'              => array('2025 Terlapor'),
                'riwayat_pendidikan' => 'S3 Ilmu Hukum',
                'riwayat_jabatan'    => 'Ketua PA',
                'source'             => 'simtepa',
            ));
            $GLOBALS['wpdb'] = new class($sampleMetaJson) {
                public string $prefix = 'wp_';
                private string $metaJson;
                public function __construct(string $metaJson) { $this->metaJson = $metaJson; }
                public function get_var($q) { return 'wp_pa_portal_records'; }
                public function get_results($q, $output = null) {
                    return array(
                        array(
                            'id'        => 1,
                            'title'     => 'Dr. H. Ahmad Test, S.H., M.H.',
                            'subtitle'  => 'Ketua Pengadilan Agama',
                            'category'  => 'Pimpinan',
                            'meta_json' => $this->metaJson,
                        ),
                    );
                }
                public function get_row($q) { return null; }
                public function query($q) { return true; }
                public function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
                public function prepare($q, ...$a) { return $q; }
            };
            $GLOBALS['pa_test_options']['pa_portal_records_db_ver'] = defined('PA_PORTAL_RECORDS_DB_VER') ? PA_PORTAL_RECORDS_DB_VER : '1';
            $GLOBALS['pa_test_options']['pa_sinova_starter_settings'] = array(
                'satker_name'           => 'PA Pulau Punjung',
                'pegawai_hidden_fields' => 'nip,ttl',
            );
            $GLOBALS['pa_sinova_settings_memo'] = null;

            $gridHtml = do_shortcode('[pa_pegawai_grid]');
            $this->assertStringNotContainsString('197001011995031001', $gridHtml);
            $this->assertStringNotContainsString('Padang', $gridHtml);
            $this->assertStringNotContainsString('<dt>NIP</dt>', $gridHtml);
            $this->assertStringNotContainsString('atau NIP...', $gridHtml);
            $this->assertStringContainsString('Dr. H. Ahmad Test, S.H., M.H.', $gridHtml);
            $this->assertStringContainsString('Pembina Utama Muda (IV/c)', $gridHtml);

            $cfHtml = pa_sinova_render_pimpinan_coverflow(array('source' => 'pegawai'));
            $this->assertStringNotContainsString('197001011995031001', $cfHtml);
            $this->assertStringNotContainsString('Padang', $cfHtml);

            // 5. Admin UI & handler expose privacy toggles
            $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
            $this->assertStringContainsString('pegawai_visible_fields', $admSrc);
            $this->assertStringContainsString('pegawai_fields_submitted', $admSrc);
            $this->assertStringContainsString('pegawai_hidden_fields', $admSrc);
            $this->assertStringContainsString('pa-peg-fld-pre', $admSrc);
        } finally {
            $GLOBALS['pa_test_options']         = $prevOpts;
            $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
            $GLOBALS['wpdb']                    = $prevWpdb;
        }
    }

    public function testV331BugFixesLightboxNavbarPrivacyAndHelpers(): void {
        if (!function_exists('pa_sinova_build_pegawai_initials')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php';
        }
        if (!function_exists('pa_portal_extract_post_thumb')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php';
        }
        if (!function_exists('pa_sinova_joomla_is_uncategorized_only')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-joomla-migration-wizard.php';
        }

        // 1. Stacked honorific titles stripped properly for initials
        $this->assertSame('HF', pa_sinova_build_pegawai_initials('Dr. H. Handika Fuji'));
        $this->assertSame('BS', pa_sinova_build_pegawai_initials('Prof. Dr. H. Budi Santoso'));
        $this->assertSame('SA', pa_sinova_build_pegawai_initials('Dra. Hj. Siti Amanah'));

        // 2. Coverflow respects pegawai_visible_groups, custom PPNPN label & carries photo_full
        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        $prevWpdb = $GLOBALS['wpdb'] ?? null;
        $prevSrv  = $_SERVER;
        try {
            $GLOBALS['wpdb'] = new class {
                public $prefix = 'wp_';
                public function get_var($q) { return 'wp_pa_portal_records'; }
                public function get_results($q, $mode = null) {
                    return array(
                        array(
                            'id'       => 1,
                            'title'    => 'Ketua Satker',
                            'subtitle' => 'Ketua Pengadilan Agama',
                            'category' => 'Pimpinan',
                            'meta_json'=> json_encode(array(
                                'photo'        => 'https://pa-example.go.id/thumb/ketua.webp',
                                'photo_remote' => 'https://pa-example.go.id/full/ketua.jpg',
                                'nip'          => '198001012005011001',
                            )),
                        ),
                        array(
                            'id'       => 2,
                            'title'    => 'Tenaga Hidden PPNPN',
                            'subtitle' => 'Pramubakti',
                            'category' => 'PPNPN',
                            'meta_json'=> json_encode(array('photo' => '')),
                        ),
                    );
                }
                public function get_row($q) { return null; }
                public function query($q) { return true; }
                public function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
                public function prepare($q, ...$a) { return $q; }
            };
            $GLOBALS['pa_test_options'] = array(
                'pa_portal_records_db_ver'   => defined('PA_PORTAL_RECORDS_DB_VER') ? PA_PORTAL_RECORDS_DB_VER : '1',
                'pa_sinova_starter_settings' => array(
                    'satker_name'            => 'PA Tarutung',
                    'pegawai_visible_groups' => 'Pimpinan,Hakim',
                    'pegawai_hidden_fields'  => 'nip,ttl',
                ),
            );
            $GLOBALS['pa_sinova_settings_memo'] = null;
            $cfHtml = pa_sinova_render_pimpinan_coverflow(array('source' => 'pegawai'));
            $this->assertStringContainsString('Ketua Satker', $cfHtml);
            $this->assertStringNotContainsString('Tenaga Hidden PPNPN', $cfHtml);
            $this->assertStringNotContainsString('198001012005011001', $cfHtml);
            $this->assertStringContainsString('photo_full', $cfHtml);
            $this->assertStringContainsString('ketua.jpg', $cfHtml);

            // 3. Relative Joomla image path resolved to home_url()
            $mockPost = (object) array('ID' => 99, 'post_content' => '<p><img src="images/berita/foto.jpg" alt="uji"></p>');
            if (class_exists('WP_Post')) {
                $wpPost = new WP_Post($mockPost);
                $wpPost->post_content = '<p><img src="images/berita/foto.jpg" alt="uji"></p>';
                $thumb  = pa_portal_extract_post_thumb($wpPost);
                $this->assertStringContainsString('/images/berita/foto.jpg', $thumb);
            }

            // 4. Reverse proxy / Cloudflare HTTPS detection
            unset($_SERVER['HTTPS'], $_SERVER['SERVER_PORT'], $_SERVER['HTTP_X_FORWARDED_PROTO']);
            $_SERVER['HTTP_CF_VISITOR'] = '{"scheme":"https"}';
            $this->assertTrue(pa_starter_is_https_request());
            unset($_SERVER['HTTP_CF_VISITOR']);
            $_SERVER['HTTP_X_FORWARDED_SSL'] = 'on';
            $this->assertTrue(pa_starter_is_https_request());

            // 5. Joomla British spelling uncategorised handled
            $this->assertTrue(pa_sinova_joomla_is_uncategorized_only(array()));
            $this->assertTrue(pa_sinova_joomla_is_uncategorized_only(array(1)));
        } finally {
            $GLOBALS['pa_test_options']         = $prevOpts;
            $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
            $GLOBALS['wpdb']                    = $prevWpdb;
            $_SERVER                            = $prevSrv;
        }

        // 6. Static wiring checks for lightbox zoom, centered Sirius navbar, Strict CSP nonces & cache invalidation
        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $this->assertStringContainsString('pa-peg-dlg-avatar is-zoomable', $uiSrc);
        $this->assertStringContainsString('if(!lb.open && typeof lb.showModal === \'function\') lb.showModal();', $uiSrc);
        $this->assertStringContainsString("body.pa-nav-style-clean_flat.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu {\n    justify-content: center !important;", $uiSrc);
        $this->assertStringContainsString("quickUrl.indexOf('?') !== -1 ? '&' : '?'", $uiSrc);
        $this->assertStringContainsString("paCfg.caseUrl.indexOf('?') !== -1 ? '&' : '?'", $uiSrc);
        $this->assertStringContainsString('/wp-json/*', $uiSrc);

        $csSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-content-studio.php');
        $this->assertStringContainsString('<script id="pa-sinova-content-studio-js"<?php echo $csNonceAttr; ?>>', $csSrc);
        $this->assertStringContainsString("img.closest('a[href], dialog, button')", $csSrc);

        $secSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-security-hardening.php');
        $this->assertStringContainsString('<script" . $nonceAttr . ">window.location.replace(', $secSrc);

        $hubSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sinova-hub.php');
        $this->assertStringContainsString('r.dataset.qHide', $hubSrc);
        $this->assertStringContainsString('r.dataset.yrHide', $hubSrc);

        $cacheSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-home-page-cache.php');
        $this->assertStringContainsString("'_thumbnail_id'", $cacheSrc);
    }

    public function testMultiMonthLipa1DedupAndStatistikDrillDown(): void {
        if (!function_exists('pa_portal_parse_statistik_spreadsheet')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php';
        }
        if (!function_exists('pa_sipp_list_perkara_parse_spreadsheet')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sipp-list-perkara.php';
        }

        // 1. Multi-month flat LIPA 1 rows (no banner header) + carry-over from 2025 + duplicate decided in Feb + >300 unique rows
        $rows = array(
            array('No.', 'Nomor Perkara', 'Kode Perkara', 'Nama Majelis Hakim', 'Nama PP', 'Penerimaan', 'PMH', 'PHS', 'Sidang I', 'Diputus', 'Jenis Putusan', 'Keterangan'),
            // Carry-over from 2025, undecided in Jan block
            array('1', '786/Pdt.G/2025/PA.Pn', 'Cerai Gugat', 'Hakim Ketua: A', 'PP A', '20/11/2025', '04/12/2025', '20/11/2025', '04/12/2025', '', '', ''),
            // New in Jan, decided in Jan
            array('2', '1/Pdt.G/2026/PA.Pn', 'Cerai Gugat', 'Hakim Ketua: A', 'PP A', '05/01/2026', '05/01/2026', '05/01/2026', '15/01/2026', '28/01/2026', 'Dikabulkan', ''),
            // New in Jan, undecided in Jan block
            array('3', '2/Pdt.G/2026/PA.Pn', 'Cerai Talak', 'Hakim Ketua: B', 'PP B', '06/01/2026', '06/01/2026', '06/01/2026', '16/01/2026', '', '', ''),
            // Duplicate of 786 in Feb block, NOW decided Dikabulkan
            array('4', '786/Pdt.G/2025/PA.Pn', 'Cerai Gugat', 'Hakim Ketua: A', 'PP A', '20/11/2025', '04/12/2025', '20/11/2025', '04/12/2025', '10/02/2026', 'Dikabulkan', ''),
            // Duplicate of 2 in Feb block, still undecided
            array('5', '2/Pdt.G/2026/PA.Pn', 'Cerai Talak', 'Hakim Ketua: B', 'PP B', '06/01/2026', '06/01/2026', '06/01/2026', '16/01/2026', '', '', ''),
            // New in Feb
            array('6', '10/Pdt.P/2026/PA.Pn', 'Dispensasi Kawin', 'Hakim Tunggal: C', 'PP C', '05/02/2026', '05/02/2026', '05/02/2026', '12/02/2026', '20/02/2026', 'Dikabulkan', ''),
        );
        $seq = 7;
        for ($i = 11; $i <= 315; $i++) {
            $rows[] = array((string) $seq++, $i . '/Pdt.G/2026/PA.Pn', 'Cerai Gugat', 'Hakim Ketua: A', 'PP A', '12/02/2026', '12/02/2026', '12/02/2026', '20/02/2026', '', '', '');
        }

        // Latest-progress-wins dedup & >300 capacity
        $lpRes = pa_sipp_list_perkara_parse_spreadsheet($rows);
        $this->assertSame('ok', $lpRes['status']);
        $this->assertSame('lipa1', $lpRes['format']);
        $this->assertSame(309, count($lpRes['items']), 'Parser must keep >300 unique cases (default limit 2500).');
        $this->assertSame('Januari – Februari 2026', $lpRes['period']);
        $byNo = array();
        foreach ($lpRes['items'] as $it) {
            $byNo[$it['nomor']] = $it;
        }
        $this->assertSame('Putus — Dikabulkan', $byNo['786/Pdt.G/2025/PA.Pn']['status'] ?? '');
        $this->assertSame('2026-02-10', $byNo['786/Pdt.G/2025/PA.Pn']['putus_ymd'] ?? '');
        $this->assertSame('Dikabulkan', $byNo['786/Pdt.G/2025/PA.Pn']['jenis_putusan'] ?? '');
        $this->assertSame('Permohonan', $byNo['10/Pdt.P/2026/PA.Pn']['jenis_perkara'] ?? '');

        // Multi-month statistik splitting (no 2025 misdetection from carry-over 786/Pdt.G/2025/PA.Pn)
        $stRes = pa_portal_parse_statistik_spreadsheet($rows);
        $this->assertSame('ok', $stRes['status']);
        $this->assertSame('lipa1', $stRes['format']);
        $this->assertCount(2, $stRes['items']);
        $jan = $stRes['items'][0];
        $feb = $stRes['items'][1];
        $this->assertSame('Januari 2026', $jan['title']);
        $this->assertSame(1, (int) $jan['meta']['sisa_lalu']);
        $this->assertSame(2, (int) $jan['meta']['diterima']);
        $this->assertSame(3, (int) $jan['meta']['beban']);
        $this->assertSame(1, (int) $jan['meta']['diputus']);
        $this->assertSame(2, (int) $jan['meta']['sisa']);
        $this->assertSame('Februari 2026', $feb['title']);
        $this->assertSame((int) $jan['meta']['sisa'], (int) $feb['meta']['sisa_lalu']);
        $this->assertSame(306, (int) $feb['meta']['diterima']);
        $this->assertSame(2, (int) $feb['meta']['diputus']);
        $this->assertSame(306, (int) $feb['meta']['sisa']);

        // 2. Render [pa_statistik_perkara] & pa_portal_render_stats_widget() with synthetic DB + imported cases
        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        $prevWpdb = $GLOBALS['wpdb'] ?? null;
        try {
            $statDbRows = array(
                array(
                    'id'         => 1,
                    'title'      => $feb['title'],
                    'subtitle'   => $feb['subtitle'],
                    'category'   => $feb['category'],
                    'event_date' => $feb['event_date'],
                    'meta_json'  => wp_json_encode($feb['meta']),
                ),
                array(
                    'id'         => 2,
                    'title'      => $jan['title'],
                    'subtitle'   => $jan['subtitle'],
                    'category'   => $jan['category'],
                    'event_date' => $jan['event_date'],
                    'meta_json'  => wp_json_encode($jan['meta']),
                ),
            );
            $GLOBALS['wpdb'] = new class($statDbRows) {
                public string $prefix = 'wp_';
                private array $rows;
                public function __construct(array $rows) { $this->rows = $rows; }
                public function get_var($q) { return 'wp_pa_portal_records'; }
                public function get_results($q, $output = null) { return $this->rows; }
                public function get_row($q) { return null; }
                public function query($q) { return true; }
                public function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
                public function prepare($q, ...$a) { return $q; }
            };
            $GLOBALS['pa_test_options'] = array(
                'pa_portal_records_db_ver'   => defined('PA_PORTAL_RECORDS_DB_VER') ? PA_PORTAL_RECORDS_DB_VER : '1',
                'pa_sinova_starter_settings' => array(
                    'statistik_source_mode' => 'excel_manual',
                    'sipp_list_source_mode' => 'imported_first',
                ),
            );
            $GLOBALS['pa_sinova_settings_memo'] = null;
            pa_sipp_list_perkara_save_imported($lpRes, 'lipa1-multi.csv');

            $statHtml = do_shortcode('[pa_statistik_perkara]');
            $this->assertStringContainsString('id="daftar-perkara"', $statHtml);
            $this->assertStringContainsString('data-st-hover-tip', $statHtml);
            $this->assertStringContainsString('data-st-drill-bucket="diterima"', $statHtml);
            $this->assertStringContainsString('315/Pdt.G/2026/PA.Pn', $statHtml);
            $this->assertStringContainsString('786\/Pdt.G\/2025\/PA.Pn', $statHtml);
            $this->assertStringNotContainsString('.innerHTML', $statHtml);
            $this->assertStringNotContainsString('href="#"', $statHtml);

            $wideHtml = pa_portal_render_stats_widget('Keadaan Perkara', 12, 'wide_chart');
            $this->assertStringContainsString('#daftar-perkara', $wideHtml);
            $this->assertStringContainsString('perkara_bucket=diterima', $wideHtml);

            $compactHtml = pa_portal_render_stats_widget('Statistik Perkara', 5, 'compact');
            $this->assertStringContainsString('#daftar-perkara', $compactHtml);
            $this->assertStringContainsString('perkara_bucket=diputus', $compactHtml);
        } finally {
            $GLOBALS['pa_test_options']         = $prevOpts;
            $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
            $GLOBALS['wpdb']                    = $prevWpdb;
        }
    }

    public function testV332MaCenteredNavbarAndCriticalBugFixes(): void {
        // 1. Bug #1: pa_portal_render_dirput_widget() must exclude "Dalam Proses (Belum Putus)" on SIPP/LIPA 1 fallback
        $prevOpts = $GLOBALS['pa_test_options'] ?? array();
        $prevTr   = $GLOBALS['pa_test_transients'] ?? array();
        $prevMemo = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        $prevWpdb = $GLOBALS['wpdb'] ?? null;
        try {
            $GLOBALS['wpdb'] = new class() {
                public string $prefix = 'wp_';
                public function get_var($q) { return 'wp_pa_portal_records'; }
                public function get_results($q, $output = null) { return array(); }
                public function get_row($q) { return null; }
                public function query($q) { return true; }
                public function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
                public function prepare($q, ...$a) { return $q; }
            };
            $overrideDir = 'https://putusan3.mahkamahagung.go.id/direktori/index/pengadilan/pa-painan.html';
            $resolvedDir = pa_portal_dirput_resolve_urls($overrideDir);
            $cacheKey    = md5(((string) ($resolvedDir['rss_url'] ?? '')) . '|' . ((string) ($resolvedDir['directory_url'] ?? '')));
            $GLOBALS['pa_test_transients']['pa_dirput_feed_fresh_' . substr($cacheKey, 0, 12)] = 1;
            $GLOBALS['pa_test_options'] = array(
                'pa_portal_records_db_ver'   => defined('PA_PORTAL_RECORDS_DB_VER') ? PA_PORTAL_RECORDS_DB_VER : '1',
                'pa_sinova_starter_settings' => array(
                    'satker_name'           => 'Pengadilan Agama Painan',
                    'sipp_list_source_mode' => 'imported_first',
                ),
            );
            $GLOBALS['pa_sinova_settings_memo'] = null;
            pa_sipp_list_perkara_save_imported(array(
                'ok'            => true,
                'source'        => 'lipa1_import',
                'source_format' => 'lipa1',
                'has_pihak'     => false,
                'period'        => 'Januari – Februari 2026',
                'items'         => array(
                    array(
                        'nomor'         => '999/Pdt.G/2026/PA.Pn',
                        'klasifikasi'   => 'Cerai Gugat',
                        'pihak'         => 'Majelis I',
                        'tanggal'       => '20 Feb 2026',
                        'tanggal_ymd'   => '2026-02-20',
                        'putus_ymd'     => '',
                        'putus_tanggal' => '',
                        'status'        => 'Dalam Proses (Belum Putus)',
                        'lama'          => '5 hari',
                        'detail_url'    => '',
                    ),
                    array(
                        'nomor'         => '786/Pdt.G/2025/PA.Pn',
                        'klasifikasi'   => 'Cerai Gugat',
                        'pihak'         => 'Majelis II',
                        'tanggal'       => '15 Jan 2026',
                        'tanggal_ymd'   => '2026-01-15',
                        'putus_ymd'     => '2026-02-10',
                        'putus_tanggal' => '10 Feb 2026',
                        'status'        => 'Putus — Dikabulkan',
                        'lama'          => '26 hari',
                        'detail_url'    => '',
                    ),
                ),
            ), 'lipa1-test.csv');

            $dirputHtml = pa_portal_render_dirput_widget('Direktori Putusan Terbaru', 6, $overrideDir);
            $this->assertStringContainsString('786/Pdt.G/2025/PA.Pn', $dirputHtml);
            $this->assertStringContainsString('Putus 10 Feb 2026', $dirputHtml);
            $this->assertStringNotContainsString('999/Pdt.G/2026/PA.Pn', $dirputHtml);
        } finally {
            $GLOBALS['pa_test_options']         = $prevOpts;
            $GLOBALS['pa_test_transients']      = $prevTr;
            $GLOBALS['pa_sinova_settings_memo'] = $prevMemo;
            $GLOBALS['wpdb']                    = $prevWpdb;
        }

        // 2. Bug #2: [pa_sipp_list_perkara] hydration uses add_query_arg (plain-permalink safe), dynamic info label, & Belum guard
        $this->assertSame(
            'https://pa-painan.go.id/?rest_route=%2Fpa-portal%2Fv1%2Fsipp-perkara&limit=5',
            add_query_arg('limit', 5, 'https://pa-painan.go.id/?rest_route=/pa-portal/v1/sipp-perkara')
        );
        $slpSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sipp-list-perkara.php');
        $this->assertStringContainsString("add_query_arg('limit', (int) \$defaultLimit, rest_url('pa-portal/v1/sipp-perkara'))", $slpSrc);
        $this->assertStringNotContainsString("rest_url('pa-portal/v1/sipp-perkara?limit=", $slpSrc);
        $this->assertStringContainsString("Majelis / Ket.", $slpSrc);
        $this->assertStringContainsString("!/\\bbelum\\b/i.test(stRaw)", $slpSrc);

        // 3. Navbar ma_centered (Logo = Beranda + exact 50% balancing) + Bug #3 (dark active + ancestor + Block Shell context) + Bug #4a (search btn)
        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $this->assertStringContainsString('.pa-ma-home-hidden', $uiSrc);
        $this->assertStringContainsString('.menu-item-home:not(.menu-item-has-children)', $uiSrc);
        $this->assertStringContainsString("'Beranda — ' + brandLabel", $uiSrc);
        $this->assertStringContainsString('is-home-active', $uiSrc);
        $this->assertStringContainsString('function balanceMaCenteredWings', $uiSrc);
        $this->assertStringContainsString('html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-item > .menu-link', $uiSrc);
        $this->assertStringContainsString('html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-ancestor > .menu-link', $uiSrc);
        $this->assertStringContainsString('body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-ancestor > .menu-link', $uiSrc);
        $this->assertStringContainsString('_wp_menu_item_classes_by_context($menuItems)', $uiSrc);
        $this->assertStringContainsString("document.querySelectorAll('#pa-cmdk-open, .pa-nav-ma-search-btn')", $uiSrc);

        // 4. Bug #4b (/quick-search case lookup + statistik shortcut + doc URL fallback) & Bug #5 (survey redirect CSP nonce)
        $feedsSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php');
        $this->assertStringContainsString("'Statistik & Daftar Perkara'", $feedsSrc);
        $this->assertStringContainsString("pa_portal_resolve_statistik_case_list", $feedsSrc);
        $this->assertStringContainsString("\$safeDocUrl === ''", $feedsSrc);

        $svSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-survey-updater.php');
        $this->assertStringContainsString("<script' . \$svNonceAttr . '>location.href=", $svSrc);
        $this->assertStringNotContainsString('<script>location.href=', $svSrc);
    }

    public function testBlockShellMobileSearchFixAdaptiveServicesAndAutoIframe(): void {
        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');

        // 1. Block Shell double-search bug fix (hidden on desktop & collapsed mobile; shown only when mobile menu open)
        $this->assertStringContainsString('.pa-shell-nav-row > .pa-mobile-quick-search-wrap {', $uiSrc);
        $this->assertStringContainsString('display: none !important;', $uiSrc);
        $this->assertStringContainsString('.pa-shell-nav-row.is-menu-open > .pa-mobile-quick-search-wrap', $uiSrc);
        $this->assertStringContainsString('.pa-shell-nav-row:has(> .pa-shell-menu.is-open) > .pa-mobile-quick-search-wrap', $uiSrc);
        $this->assertStringContainsString("menuList.parentNode.classList.toggle('is-menu-open', open);", $uiSrc);

        // 2. Adaptive symmetric grid for 3-card Pintasan Layanan (emerald_band & clean_civic)
        $threeItems = array(
            array('slug' => 'e-court', 'title' => 'Pendaftaran e-Court', 'tip' => 'Pendaftaran online', 'icon_key' => 'monitor'),
            array('slug' => 'direktori-putusan', 'title' => 'Direktori Putusan', 'tip' => 'Salinan putusan', 'icon_key' => 'book'),
            array('slug' => 'panggilan-ghaib', 'title' => 'Panggilan Ghaib', 'tip' => 'Panggilan pihak', 'icon_key' => 'bell'),
        );
        $svcHtml = pa_sinova_render_home_block_item(
            array(
                'type'   => 'services',
                'title'  => 'Pintasan Layanan Utama Masyarakat',
                'w'      => 12,
                'y'      => 2,
                'config' => array('services_style' => 'emerald_band', 'items' => $threeItems),
            ),
            array('services_style' => 'emerald_band')
        );
        $this->assertStringContainsString('data-svc-count="3"', $svcHtml);
        $this->assertStringContainsString('pa-svc-style-emerald_band', $svcHtml);

        $sccHtml = pa_sinova_render_services_clean_civic(
            $threeItems,
            'Pintasan Layanan Utama',
            '',
            static fn ($slug) => 'https://example.test/' . $slug . '/'
        );
        $this->assertStringContainsString('class="pa-scc-grid" data-svc-count="3"', $sccHtml);
        $this->assertStringContainsString('.pa-services-grid.pa-services-grid-8[data-svc-count="3"]', $uiSrc);
        $this->assertStringContainsString('.pa-scc-grid[data-svc-count="3"]', $uiSrc);
        $this->assertStringContainsString('.pa-ledger__row:last-child:nth-child(odd)', $uiSrc);

        // 3. Block height sanitization: iframe_embed & custom allow 200-3000px + height_mode, schedule stays capped at 900
        $sanBlocks = pa_sinova_sanitize_home_blocks(array(
            array('type' => 'iframe_embed', 'config' => array('embed_url' => 'https://portal.example.go.id/', 'height' => 1450, 'height_mode' => 'auto')),
            array('type' => 'custom', 'config' => array('embed_url' => 'https://app.example.go.id/', 'height' => 1800, 'height_mode' => 'auto')),
            array('type' => 'schedule', 'config' => array('height' => 1450)),
        ));
        $this->assertSame(1450, $sanBlocks[0]['config']['height'] ?? 0);
        $this->assertSame('auto', $sanBlocks[0]['config']['height_mode'] ?? '');
        $this->assertSame(1800, $sanBlocks[1]['config']['height'] ?? 0);
        $this->assertSame('auto', $sanBlocks[1]['config']['height_mode'] ?? '');
        $this->assertSame(900, $sanBlocks[2]['config']['height'] ?? 0);

        // 4. Smart Iframe fixed (up to 3000px), auto generic, & auto Instagram baseline 620px
        $fixedIf = pa_sinova_render_smart_iframe('https://portal.example.go.id/', 'Inovasi Satker', 1350, false, 'fixed');
        $this->assertStringContainsString('height:1350px;', $fixedIf);
        $this->assertStringNotContainsString('data-pa-iframe-auto', $fixedIf);

        $autoIf = pa_sinova_render_smart_iframe('https://portal.example.go.id/', 'Inovasi Satker', 440, false, 'auto');
        $this->assertStringContainsString('data-pa-iframe-auto="1"', $autoIf);
        $this->assertStringContainsString('data-pa-fallback-h="440"', $autoIf);

        $igAutoIf = pa_sinova_render_smart_iframe('https://www.instagram.com/pa_sendawar/embed', 'Berita Instagram', 350, false, 'auto');
        $this->assertStringContainsString('data-pa-iframe-auto="1"', $igAutoIf);
        $this->assertStringContainsString('data-pa-fallback-h="620"', $igAutoIf);
        $this->assertStringContainsString('height:620px;', $igAutoIf);

        // 5. Visual Builder iframe sanitize & compile support height 200-3000 + height_mode=auto
        if (!function_exists('pa_kd_builder_sanitize_blocks')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-visual-builder.php';
        }
        $vbSan = pa_kd_builder_sanitize_blocks(array(
            array(
                'id'   => 'if_1',
                'type' => 'iframe',
                'data' => array('title' => 'IG Feed', 'url' => 'https://www.instagram.com/pa_sendawar/embed', 'height' => 1600, 'height_mode' => 'auto'),
            ),
        ));
        $this->assertSame(1600, $vbSan[0]['data']['height'] ?? 0);
        $this->assertSame('auto', $vbSan[0]['data']['height_mode'] ?? '');
        $vbOut = pa_kd_builder_compile_block($vbSan[0]);
        $this->assertStringContainsString('height="1600" height_mode="auto"', $vbOut);

        // 6. Strict CSP Trusted Types: initPaAutoIframes JS chunk must not use .innerHTML
        $autoStart = strpos($uiSrc, 'safeInit(function initPaAutoIframes()');
        $this->assertTrue($autoStart !== false);
        $autoChunk = substr($uiSrc, (int) $autoStart, 3500);
        $this->assertStringNotContainsString('.innerHTML', $autoChunk);
        $this->assertStringContainsString("data.type === 'MEASURE'", $autoChunk);
        $this->assertStringContainsString('pa-sinova-iframe-resize', $autoChunk);
    }

    public function testV333LaporanTahunanModuleAdminShortcutsAndPublicLengkapiGuard(): void {
        if (!function_exists('pa_sinova_module_catalog')) {
            require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sinova-hub.php';
        }

        // 1. laporan-tahunan is a first-class Explorer document module and no longer duplicated in static seed pages
        $catalog = pa_sinova_module_catalog();
        $this->assertTrue(isset($catalog['laporan-tahunan']));
        $this->assertSame(array('LAPORAN TAHUNAN', 'PROGRAM KERJA'), $catalog['laporan-tahunan']['sub_groups'] ?? array());
        $this->assertTrue(pa_sinova_module_prefers_explorer('laporan-tahunan'));
        $seeds = pa_sinova_static_seed_pages();
        $this->assertFalse(isset($seeds['laporan-tahunan']));

        // B1.2 compliance spec stays CSV-identical (elements 0..3) and uses mod:sakip_5y mode
        $b12 = null;
        foreach (pa_sinova_compliance_criteria_specs() as $sp) {
            if (($sp[0] ?? '') === 'B1.2') {
                $b12 = $sp;
                break;
            }
        }
        $this->assertSame(array('B1.2', 'berkala', 'Laporan Tahunan / Pelaksanaan Kegiatan', 'laporan-tahunan', 'mod:sakip_5y'), $b12);

        // B1.2 fallback scoring for empty module with manual published content
        $prevWpdb  = $GLOBALS['wpdb'] ?? null;
        $prevPosts = $GLOBALS['pa_test_posts'] ?? array();
        $prevOpts  = $GLOBALS['pa_test_options'] ?? array();
        $GLOBALS['pa_test_posts'][25216] = array(
            'ID'           => 25216,
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => 'Laporan Tahunan & Program Kerja',
            'post_name'    => 'laporan-tahunan',
            'post_content' => '<h2>Arsip Resmi</h2><p>Laporan Tahunan Pengadilan Agama Sorong telah dipublikasikan secara lengkap untuk periode 2017 sampai dengan 2025.</p>',
        );
        $GLOBALS['pa_test_options']['pa_sinova_hub_db_ver']      = defined('PA_SINOVA_HUB_DB_VER') ? PA_SINOVA_HUB_DB_VER : '1';
        $GLOBALS['pa_test_options']['pa_portal_records_db_ver']  = defined('PA_PORTAL_RECORDS_DB_VER') ? PA_PORTAL_RECORDS_DB_VER : '1';
        $GLOBALS['pa_test_options']['pa_sinova_custom_page_map'] = array('B1.2' => array('post_id' => 25216, 'custom_url' => ''));
        $GLOBALS['wpdb'] = new class {
            public string $prefix = 'wp_';
            public string $posts = 'wp_posts';
            public function prepare($q, ...$args) { return $q; }
            public function get_var($q) { return null; }
            public function get_row($q) { return null; }
            public function get_results($q) { return array(); }
            public function query($q) { return true; }
            public function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
        };
        try {
            $rep = pa_sinova_wp_compliance_report();
            $b12Row = null;
            foreach ((array) ($rep['items'] ?? array()) as $it) {
                if (($it['code'] ?? '') === 'B1.2') {
                    $b12Row = $it;
                    break;
                }
            }
            $this->assertSame('lengkap', $b12Row['status'] ?? '');
            $this->assertSame(10, $b12Row['points'] ?? 0);
        } finally {
            $GLOBALS['wpdb']            = $prevWpdb;
            $GLOBALS['pa_test_posts']   = $prevPosts;
            $GLOBALS['pa_test_options'] = $prevOpts;
        }

        // 2. Legacy link scanner parses [maxbutton], detects year/SEM/PROGRAM KERJA from title, and strips font-size:0 spam
        $prevPosts2 = $GLOBALS['pa_test_posts'] ?? array();
        $GLOBALS['pa_test_posts'][2008] = array(
            'ID'           => 2008,
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => 'Program Kerja Tahunan',
            'post_name'    => 'program-kerja',
            'post_content' => '<p><span style="display: block; font-size: 0; height: 0;">spam <a href="http://spam-pharma.example/buy">buy now</a></span></p>'
                . '<table><tr><td>2017</td><td>[maxbutton id="1" url="https://drive.google.com/file/d/abc2017/view" ]</td></tr>'
                . '<tr><td>2025 Sem II</td><td>[maxbutton id="1" url="https://drive.google.com/file/d/abc2025/view" text="Unduh" ]</td></tr></table>',
        );
        try {
            $links = pa_sinova_extract_links_from_post(2008, 'laporan-tahunan', 2026);
            $this->assertCount(2, $links);
            $this->assertSame('https://drive.google.com/file/d/abc2017/view', $links[0]['doc_url'] ?? '');
            $this->assertSame(2017, $links[0]['year'] ?? 0);
            $this->assertSame('PROGRAM KERJA', $links[0]['sub_group'] ?? '');
            $this->assertSame(2025, $links[1]['year'] ?? 0);
            $this->assertSame('SEM2', $links[1]['period_key'] ?? '');
            $this->assertSame('PROGRAM KERJA', $links[1]['sub_group'] ?? '');
        } finally {
            $GLOBALS['pa_test_posts'] = $prevPosts2;
        }

        // 3. Public [LENGKAPI] guard vs Admin contextual shortcut bar
        $prevPosts3 = $GLOBALS['pa_test_posts'] ?? array();
        $GLOBALS['pa_test_posts'][25216] = array(
            'ID'           => 25216,
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => 'Laporan Tahunan & Program Kerja',
            'post_name'    => 'laporan-tahunan',
            'post_content' => '<h2>Arsip</h2><p>[LENGKAPI tautan dokumen Laporan Tahunan 5 tahun terakhir.]</p>',
        );
        $samplePost = get_post(25216);
        try {
            $pubOut = pa_sinova_transform_content_for_audience($samplePost->post_content, $samplePost, false);
            $this->assertStringNotContainsString('[LENGKAPI', $pubOut);
            $this->assertStringNotContainsString('pa-fe-admin-shortcut', $pubOut);
            $this->assertStringContainsString('pa-public-update-card', $pubOut);

            $admOut = pa_sinova_transform_content_for_audience($samplePost->post_content, $samplePost, true);
            $this->assertStringContainsString('pa-fe-admin-shortcut', $admOut);
            $this->assertStringContainsString('pa-admin-lengkapi-tag', $admOut);
            $this->assertStringContainsString('tab=upload&doc_slug=laporan-tahunan', html_entity_decode($admOut, ENT_QUOTES, 'UTF-8'));
            $this->assertStringContainsString('post.php?post=25216&action=edit', html_entity_decode($admOut, ENT_QUOTES, 'UTF-8'));
        } finally {
            $GLOBALS['pa_test_posts'] = $prevPosts3;
        }
    }

    public function testV333HubPerformanceLazyAuditAndDarkModeSpecificity(): void {
        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        $mmSrc  = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-menu-manager.php');

        // 1. Light-mode modern theme selectors must be gated with :not([data-hub-mode="dark"])
        $this->assertStringContainsString('#pa-adm-shell:not([data-hub-mode="dark"])[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-side', $admSrc);
        $ungatedCount = preg_match_all('/#pa-adm-shell\[data-hub-theme\]:not\(\[data-hub-theme="emerald"\]\)[^{]*\{([^}]*)\}/', $admSrc, $ungatedMatches);
        if ($ungatedCount > 0) {
            foreach ($ungatedMatches[1] as $ruleBody) {
                $this->assertStringNotContainsString('background', $ruleBody, 'Un-gated light theme rule must not override dark mode background.');
                $this->assertStringNotContainsString('color', $ruleBody, 'Un-gated light theme rule must not override dark mode text color.');
            }
        }

        // 2. Dark mode coverage for Upload pills/badges, sidebar badge, sub-tabs & dynamic module count
        foreach (array(
            '.pa-adm-nav-badge',
            '.pa-doc-src-pill.is-url',
            '.pa-doc-src-pill.is-pdf',
            '.pa-doc-badge.is-period',
            '.pa-mm-parent-card',
            '.pa-sv-card',
            'count($uploadCatalog)',
        ) as $needle) {
            $this->assertStringContainsString($needle, $admSrc);
        }
        $this->assertStringNotContainsString('Semua Arsip (23 Modul)', $admSrc);

        // 3. Lazy audit gating & cached badge + cacheOnly GitHub check
        $this->assertStringContainsString('pa_sinova_get_cached_audit_badge()', $admSrc);
        $this->assertStringContainsString("if (\$activeTab === 'compliance')", $admSrc);
        $this->assertStringContainsString('pa_sinova_github_check_update(false, $updCacheOnly)', $admSrc);

        // 4. Lazy <select> hydration templates in Menu Manager & Migration Section 4
        $this->assertStringContainsString('<template id="pa-mm-tpl-pages">', $mmSrc);
        $this->assertStringContainsString('data-mm-lazy="pages"', $mmSrc);
        $this->assertStringContainsString('function hydrateMmSelect(', $mmSrc);
        $this->assertStringContainsString('<template id="pa-mig-tpl-pages">', $admSrc);
        $this->assertStringContainsString('pa-mig-lazy-page', $admSrc);

        // 5. GitHub update check cacheOnly returns immediately without remote HTTP on cache miss
        $prevManifest = get_transient('pa_sinova_remote_manifest_v1');
        delete_transient('pa_sinova_remote_manifest_v1');
        try {
            $res = pa_sinova_github_check_update(false, true);
            $this->assertFalse($res['has_update'] ?? true);
            $this->assertTrue(!empty($res['cache_miss']));
        } finally {
            if ($prevManifest !== false) {
                set_transient('pa_sinova_remote_manifest_v1', $prevManifest, HOUR_IN_SECONDS);
            }
        }

        // 6. Batch preload helper exists and degrades gracefully in test stub environment
        $this->assertTrue(function_exists('pa_sinova_preload_pages_by_slugs'));
        $queried = null;
        $pre     = pa_sinova_preload_pages_by_slugs(array('lra', 'laporan-tahunan'), $queried);
        $this->assertTrue(is_array($pre));
    }

    public function testV333TelemetryDomainMigrationAndDirectoryWorker(): void {
        $cfgSrc    = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/00-pa-sinova-config.php');
        $workerSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/cloudflare-directory-worker/worker.js');

        // 1. WP telemetry sends previous_domain and triggers lock-guarded re-sync on domain/version/build change
        $this->assertStringContainsString("\$payload['previous_domain'] = \$prevDom;", $cfgSrc);
        $this->assertStringContainsString('pa_sinova_telemetry_sync_lock', $cfgSrc);

        // 2. Build-aware same-version update detection in pa_sinova_github_check_update()
        $prevManifest = get_transient('pa_sinova_remote_manifest_v1');
        set_transient('pa_sinova_remote_manifest_v1', array(
            'ok'      => true,
            'latest'  => PA_SINOVA_STARTER_VERSION,
            'build'   => PA_SINOVA_STARTER_BUILD . '-9',
            'version' => PA_SINOVA_STARTER_VERSION,
        ), HOUR_IN_SECONDS);
        try {
            $updNewerBuild = pa_sinova_github_check_update(false, true);
            $this->assertTrue(!empty($updNewerBuild['has_update']), 'Newer build on same version must trigger has_update.');

            set_transient('pa_sinova_remote_manifest_v1', array(
                'ok'      => true,
                'latest'  => PA_SINOVA_STARTER_VERSION,
                'build'   => PA_SINOVA_STARTER_BUILD,
                'version' => PA_SINOVA_STARTER_VERSION,
            ), HOUR_IN_SECONDS);
            $updSameBuild = pa_sinova_github_check_update(false, true);
            $this->assertFalse(!empty($updSameBuild['has_update']), 'Same version and build must not trigger has_update.');
        } finally {
            if ($prevManifest !== false) {
                set_transient('pa_sinova_remote_manifest_v1', $prevManifest, HOUR_IN_SECONDS);
            } else {
                delete_transient('pa_sinova_remote_manifest_v1');
            }
        }

        // 3. Directory Worker contains dedup, migration, live sync & manual rename endpoints
        foreach (array(
            '/dashboard/sync-domains',
            '/dashboard/rename',
            'sid:',
            'previous_domain',
            'probeSinovaDomain',
            'getParentDomainCandidates',
            'SYNC_MAX_SITES_PER_RUN',
        ) as $needle) {
            $this->assertStringContainsString($needle, $workerSrc);
        }
    }

    public function testStreamAwarePdfValidationAndCalkUploadReliability(): void {
        // 1. Legitimate FlateDecode PDF whose binary stream contains random 3-byte `<?=` sequence must pass
        $flatePayload = "BT /F1 12 Tf ET\x00\x01\x80\xfe<?= \xf1\x02\x9c\x00\xff";
        $flatePdf     = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [] /Count 0 >>\nendobj\n3 0 obj\n<< /Length " . strlen($flatePayload) . " /Filter /FlateDecode >>\nstream\n{$flatePayload}\nendstream\nendobj\n%%EOF\n";
        $okFlate      = pa_sinova_validate_pdf_bytes($flatePdf);
        $this->assertTrue($okFlate['ok'], $okFlate['error']);
        $this->assertSame('ok', $okFlate['code']);

        $storeErr = '';
        $stored   = pa_sinova_store_verified_pdf_bytes($flatePdf, 'calk', 2026, 'SEM1', $storeErr);
        $this->assertTrue(is_array($stored), $storeErr);
        if (is_array($stored) && !empty($stored['url'])) {
            $storedPath = WP_CONTENT_DIR . '/uploads/sinova-docs/2026/calk/' . basename((string) $stored['url']);
            if (is_file($storedPath)) {
                @unlink($storedPath);
            }
        }

        // 2. Legitimate DCTDecode (JPEG) binary stream containing `<?=` bytes must pass
        $jpegPayload = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01<?= \x88\x99\xAA\xFF\xD9";
        $dctPdf      = "%PDF-1.5\n1 0 obj\n<< /Subtype /Image /Filter /DCTDecode /Length " . strlen($jpegPayload) . " >>\nstream\n{$jpegPayload}\nendstream\nendobj\n%%EOF\n";
        $okDct       = pa_sinova_validate_pdf_bytes($dctPdf);
        $this->assertTrue($okDct['ok'], $okDct['error']);

        // 3. Legitimate UTF-8 BOM-prefixed PDF 1.7 with XMP xpacket stream must pass and strip BOM
        $xmpBody = '<?xpacket begin="" id="W5M0MpCehiHzreSzNTczkc9d"?><x:xmpmeta xmlns:x="adobe:ns:meta/"/>' . '<?xpacket end="w"?>';
        $bomPdf  = "\xEF\xBB\xBF%PDF-1.7\n1 0 obj\n<< /Type /Metadata /Subtype /XML /Length " . strlen($xmpBody) . " >>\nstream\n{$xmpBody}\nendstream\nendobj\n%%EOF\n";
        $okBom   = pa_sinova_validate_pdf_bytes($bomPdf);
        $this->assertTrue($okBom['ok'], $okBom['error']);
        $this->assertSame('%PDF-1.7', substr($okBom['bytes'], 0, 8));

        // 4. Malicious PDF with <?php after byte 8192 outside stream must be rejected
        $tailPhpPdf = "%PDF-1.4\n" . str_repeat("% comment line\n", 700) . "\n<?php system(\$_GET['c']); ?>\n%%EOF\n";
        $badTailPhp = pa_sinova_validate_pdf_bytes($tailPhpPdf);
        $this->assertFalse($badTailPhp['ok']);
        $this->assertSame('unsafe_script', $badTailPhp['code']);

        // 5. Malicious PDF with <?= outside stream must be rejected
        $dictShortTag = "%PDF-1.4\n1 0 obj\n<< /Author (<?= \$_GET['x'] ?>) >>\nendobj\n%%EOF\n";
        $badDictTag   = pa_sinova_validate_pdf_bytes($dictShortTag);
        $this->assertFalse($badDictTag['ok']);
        $this->assertSame('unsafe_script', $badDictTag['code']);

        // 6. Malicious PDF with <script> outside or inside stream must be rejected
        $scriptOut = "%PDF-1.4\n1 0 obj\n<< /Title (<script>alert(1)</script>) >>\nendobj\n%%EOF\n";
        $this->assertSame('unsafe_script', pa_sinova_validate_pdf_bytes($scriptOut)['code']);

        $scriptInPayload = "\x00\x80<script>alert(1)</script>";
        $scriptIn        = "%PDF-1.4\n1 0 obj\n<< /Filter /FlateDecode /Length " . strlen($scriptInPayload) . " >>\nstream\n{$scriptInPayload}\nendstream\nendobj\n%%EOF\n";
        $this->assertSame('unsafe_script', pa_sinova_validate_pdf_bytes($scriptIn)['code']);

        // 7. Malicious PDF hiding <?php or <?= polyglot inside fake /Filter /FlateDecode stream must be rejected
        $polyPhp = "<?php system('id'); ?>";
        $fakePhp = "%PDF-1.4\n1 0 obj\n<< /Filter /FlateDecode /Length " . strlen($polyPhp) . " >>\nstream\n{$polyPhp}\nendstream\nendobj\n%%EOF\n";
        $this->assertSame('unsafe_script', pa_sinova_validate_pdf_bytes($fakePhp)['code']);

        $polyShort = "<?= \$_GET['x'] ?>";
        $fakeShort = "%PDF-1.4\n1 0 obj\n<< /Filter /FlateDecode /Length " . strlen($polyShort) . " >>\nstream\n{$polyShort}\nendstream\nendobj\n%%EOF\n";
        $this->assertSame('unsafe_script', pa_sinova_validate_pdf_bytes($fakeShort)['code']);

        // 8. Malicious PHP prefix before %PDF- must be rejected with bad_header
        $prefixPhp = "<?php echo 1; ?>%PDF-1.4\n%%EOF\n";
        $badPrefix = pa_sinova_validate_pdf_bytes($prefixPhp);
        $this->assertFalse($badPrefix['ok']);
        $this->assertSame('bad_header', $badPrefix['code']);

        // 9. Admin upload handler guards, inline error banner, effective limit, and SEM1/SEM2 autofill fix
        $admSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/admin/pa-sinova-hub-admin.php');
        $this->assertStringContainsString('CONTENT_LENGTH', $admSrc);
        $this->assertStringContainsString('post_max_size', $admSrc);
        $this->assertStringContainsString('id="pa-doc-composer-error"', $admSrc);
        $this->assertStringContainsString('$saved === false', $admSrc);
        $this->assertStringContainsString('wp_max_upload_size', $admSrc);
        $this->assertStringContainsString("['SEM1',", $admSrc);
        $this->assertStringContainsString("['SEM2',", $admSrc);
        $this->assertStringNotContainsString("['SM1',", $admSrc);
        $this->assertStringNotContainsString("['SM2',", $admSrc);
    }

    public function testAstraFullWidthShowcaseYoutubeHeightThumbUpgradeAndCompatCspFonts(): void {
        // 1. Astra Full-Width showcase container lock, YouTube side height, link underline & news heading guards
        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $this->assertStringContainsString('body.ast-page-builder-template .entry-content[data-ast-blocks-layout] > .pa-starter-showcase', $uiSrc);
        $this->assertStringContainsString('max-width: 1180px !important;', $uiSrc);
        $this->assertStringContainsString('padding-inline: clamp(12px, 2.4vw, 24px);', $uiSrc);
        $this->assertStringContainsString('body.ast-page-builder-template .pa-starter-showcase { padding-inline: 12px !important; }', $uiSrc);
        $this->assertStringContainsString('max-height: clamp(290px, calc(34.2cqi - 34px), 520px);', $uiSrc);
        $this->assertStringContainsString('.pa-gp-more { font-size: 12px; font-weight: 700; color: var(--pa-green, #056e4f) !important; text-decoration: none !important;', $uiSrc);
        $this->assertStringContainsString('.pa-stats-panel-foot a { color: var(--pa-green, #056e4f) !important; font-weight: 700; text-decoration: none !important;', $uiSrc);
        $this->assertStringContainsString("color: #056e4f !important;\n    font-weight: 700;\n    text-decoration: none !important;", $uiSrc);
        $this->assertStringContainsString('.pa-news-card h3 { margin: 0; font-size: 14.5px; line-height: 1.4; color: #043927 !important; font-weight: 800 !important;', $uiSrc);
        $this->assertStringContainsString('html[data-pa-theme="dark"] .pa-news-card h3 { color: #f0fdf4 !important; }', $uiSrc);

        // 2. CSP allows Google Fonts ONLY in compat mode (strict mode stays locked)
        $prevOpts = $GLOBALS['pa_test_options'];
        $tmpDir   = '';
        try {
            update_option('pa_sinova_starter_settings', array('csp_mode' => 'compat'));
            $GLOBALS['pa_sinova_settings_memo'] = null;
            $compatHeaders = pa_starter_security_headers_map(true, 'testnonce');
            $compatCsp     = (string) ($compatHeaders['Content-Security-Policy'] ?? '');
            $this->assertStringContainsString("style-src 'self' 'unsafe-inline' https://fonts.googleapis.com;", $compatCsp);
            $this->assertStringContainsString("font-src 'self' data: https://fonts.gstatic.com;", $compatCsp);

            update_option('pa_sinova_starter_settings', array('csp_mode' => 'strict'));
            $GLOBALS['pa_sinova_settings_memo'] = null;
            $strictHeaders = pa_starter_security_headers_map(true, 'testnonce');
            $strictCsp     = (string) ($strictHeaders['Content-Security-Policy'] ?? '');
            $this->assertStringNotContainsString('fonts.googleapis.com', $strictCsp);
            $this->assertStringNotContainsString('fonts.gstatic.com', $strictCsp);
            $this->assertStringContainsString("font-src 'self' data:;", $strictCsp);
            $this->assertStringContainsString("style-src 'self' 'unsafe-inline';", $strictCsp);

            // 3. Post-content <500px fallback thumbnail upgrades to full-size local upload when present
            if (!function_exists('pa_portal_extract_post_thumb')) {
                require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-official-feeds-and-data.php';
            }
            $up      = wp_upload_dir();
            $tmpDir  = rtrim((string) $up['basedir'], '/\\') . '/2026/12';
            if (!is_dir($tmpDir)) {
                mkdir($tmpDir, 0755, true);
            }
            $origFile  = $tmpDir . '/pa-muaralabuh-uji.jpeg';
            $smallFile = $tmpDir . '/pa-muaralabuh-uji-300x169.jpeg';
            file_put_contents($origFile, 'full-size-jpeg-placeholder');
            file_put_contents($smallFile, 'small-thumb-placeholder');

            $smallUrl = rtrim((string) $up['baseurl'], '/') . '/2026/12/pa-muaralabuh-uji-300x169.jpeg';
            $origUrl  = rtrim((string) $up['baseurl'], '/') . '/2026/12/pa-muaralabuh-uji.jpeg';
            $wpPost   = new WP_Post((object) array(
                'ID'           => 9988,
                'post_content' => '<p><img src="' . $smallUrl . '" alt="Uji"></p>',
            ));
            $wpPost->post_content = '<p><img src="' . $smallUrl . '" alt="Uji"></p>';
            $resolvedThumb = pa_portal_extract_post_thumb($wpPost);
            $this->assertSame($origUrl, $resolvedThumb);
        } finally {
            $GLOBALS['pa_test_options']         = $prevOpts;
            $GLOBALS['pa_sinova_settings_memo'] = null;
            if ($tmpDir !== '') {
                foreach (array('pa-muaralabuh-uji.jpeg', 'pa-muaralabuh-uji-300x169.jpeg') as $fn) {
                    $p = $tmpDir . '/' . $fn;
                    if (is_file($p)) {
                        @unlink($p);
                    }
                }
            }
        }
    }
}
