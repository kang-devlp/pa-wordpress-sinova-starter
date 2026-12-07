<?php

declare(strict_types=1);

final class CanopusV312FeaturesTest extends PA_Sinova_TestCase {
    public function testPtspScheduleAndLiveStatusEvaluation(): void {
        $sched = pa_sinova_ptsp_schedule(array(
            'timezone_zone'            => 'WITA',
            'ptsp_mon_thu_open'        => '08:00',
            'ptsp_mon_thu_close'       => '16:30',
            'ptsp_mon_thu_break_on'    => '1',
            'ptsp_mon_thu_break_start' => '12:00',
            'ptsp_mon_thu_break_end'   => '13:00',
            'ptsp_fri_open'            => '08:00',
            'ptsp_fri_close'           => '17:00',
            'ptsp_fri_break_on'        => '1',
            'ptsp_fri_break_start'     => '11:30',
            'ptsp_fri_break_end'       => '13:30',
            'ptsp_fri_break_label'     => 'Istirahat / Shalat Jumat',
        ));

        $this->assertSame('WITA', $sched['zone']);
        $this->assertSame(8, $sched['offset']);
        $this->assertStringContainsString('08.00 – 16.30 WITA', $sched['mon_thu_text']);
        $this->assertStringContainsString('Istirahat 12.00–13.00', $sched['mon_thu_text']);
        $this->assertStringContainsString('Shalat Jumat 11.30–13.30', $sched['fri_text']);

        // Senin 09:30 -> Buka
        $stOpen = pa_sinova_ptsp_status_at($sched, 1, 9 * 60 + 30);
        $this->assertSame('open', $stOpen['state']);
        $this->assertSame('● PTSP Buka', $stOpen['label']);

        // Selasa 12:15 -> Istirahat
        $stBreak = pa_sinova_ptsp_status_at($sched, 2, 12 * 60 + 15);
        $this->assertSame('break', $stBreak['state']);
        $this->assertSame('● Istirahat PTSP', $stBreak['label']);

        // Jumat 12:15 -> Shalat Jumat
        $stFriBreak = pa_sinova_ptsp_status_at($sched, 5, 12 * 60 + 15);
        $this->assertSame('break', $stFriBreak['state']);
        $this->assertSame('● Shalat Jumat', $stFriBreak['label']);

        // Jumat 14:00 -> Buka kembali
        $stFriOpen = pa_sinova_ptsp_status_at($sched, 5, 14 * 60);
        $this->assertSame('open', $stFriOpen['state']);

        // Kamis 17:00 -> Tutup; Minggu 10:00 -> Tutup
        $this->assertSame('closed', pa_sinova_ptsp_status_at($sched, 4, 17 * 60)['state']);
        $this->assertSame('closed', pa_sinova_ptsp_status_at($sched, 0, 10 * 60)['state']);

        // Nonaktifkan jam istirahat -> Selasa 12:15 tetap Buka
        $noBrk = pa_sinova_ptsp_schedule(array(
            'timezone_zone'         => 'WIT',
            'ptsp_mon_thu_break_on' => '0',
        ));
        $this->assertSame('WIT', $noBrk['zone']);
        $this->assertSame('open', pa_sinova_ptsp_status_at($noBrk, 2, 12 * 60 + 15)['state']);
        $this->assertStringNotContainsString('Istirahat', $noBrk['mon_thu_text']);
    }

    public function testColorHelpersAndCustomSnapshotPreservesHexAndOpacity(): void {
        $this->assertSame('#056e4f', pa_sinova_sanitize_hex_color('#056E4F'));
        $this->assertSame('#aabbcc', pa_sinova_sanitize_hex_color('abc'));
        $this->assertSame('', pa_sinova_sanitize_hex_color('not-a-color', ''));
        $this->assertSame('5, 110, 79', pa_sinova_hex_to_rgb_triplet('#056e4f'));
        $this->assertSame('#000000', pa_sinova_adjust_hex_brightness('#ffffff', 0.0));
        $this->assertSame('#ffffff', pa_sinova_adjust_hex_brightness('#056e4f', 2.0));

        $origOptions = $GLOBALS['pa_test_options'];
        $origMemo    = $GLOBALS['pa_sinova_settings_memo'] ?? null;
        try {
            update_option('pa_sinova_starter_settings', array(
                'custom_color_mode'    => '1',
                'custom_primary_color' => '#14532d',
                'custom_accent_color'  => '#d97706',
                'hero_overlay_color'   => '#0f172a',
                'hero_overlay_opacity' => 45,
                'active_theme_preset'  => 'custom',
            ), false);
            $GLOBALS['pa_sinova_settings_memo'] = null;

            $snap = pa_sinova_capture_custom_theme_snapshot('Uji Warna Kustom');
            $this->assertSame('1', $snap['visual']['custom_color_mode'] ?? '');
            $this->assertSame('#14532d', $snap['visual']['custom_primary_color'] ?? '');
            $this->assertSame('#d97706', $snap['visual']['custom_accent_color'] ?? '');
            $this->assertSame('#0f172a', $snap['visual']['hero_overlay_color'] ?? '');
            $this->assertSame(45, (int) ($snap['visual']['hero_overlay_opacity'] ?? -1));

            // Pindah ke preset Canopus mengembalikan mode warna standar Badilag (0)
            $resCan = pa_sinova_apply_theme_preset('canopus');
            $this->assertTrue((bool) ($resCan['ok'] ?? false));
            $afterCan = pa_sinova_get_settings();
            $this->assertSame('0', $afterCan['custom_color_mode']);

            // Pindah kembali ke Custom memulihkan warna hex & transparansi satker
            $resCust = pa_sinova_apply_theme_preset('custom');
            $this->assertTrue((bool) ($resCust['ok'] ?? false));
            $afterCust = pa_sinova_get_settings();
            $this->assertSame('1', $afterCust['custom_color_mode']);
            $this->assertSame('#14532d', $afterCust['custom_primary_color']);
            $this->assertSame('#d97706', $afterCust['custom_accent_color']);
            $this->assertSame('#0f172a', $afterCust['hero_overlay_color']);
            $this->assertSame(45, (int) $afterCust['hero_overlay_opacity']);
        } finally {
            $GLOBALS['pa_test_options']       = $origOptions;
            $GLOBALS['pa_sinova_settings_memo'] = $origMemo;
        }
    }

    public function testBareNumericMonthSortingDesc(): void {
        $rows = array(
            array('id' => 1, 'title' => '10', 'event_date' => '2026-12-01'),
            array('id' => 2, 'title' => '11', 'event_date' => '2026-12-01'),
            array('id' => 3, 'title' => '2', 'event_date' => '2026-12-01'),
        );
        $sorted = pa_portal_sort_statistik_rows($rows, 'desc');
        $this->assertSame('11', $sorted[0]['title']);
        $this->assertSame('10', $sorted[1]['title']);
        $this->assertSame('2', $sorted[2]['title']);
    }

    public function testExcelTemplatesRoundtripThroughReadersAndParsers(): void {
        if (!class_exists('ZipArchive')) {
            $this->fail('ZipArchive extension is required for .xlsx template tests.');
        }

        // 1. Jadwal .xlsx template roundtrip
        $jadwalBytes = pa_portal_build_jadwal_template_xlsx();
        $this->assertTrue(strlen($jadwalBytes) > 500, 'Jadwal template .xlsx must not be empty.');
        $tmpJadwal = tempnam(sys_get_temp_dir(), 'patplj_');
        $this->assertTrue($tmpJadwal !== false);
        file_put_contents((string) $tmpJadwal, $jadwalBytes);
        try {
            $readJ = pa_portal_read_spreadsheet_rows((string) $tmpJadwal, 'template-jadwal.xlsx', array('jadwal'));
            $this->assertTrue((bool) ($readJ['ok'] ?? false), (string) ($readJ['message'] ?? ''));
            $this->assertSame('Jadwal', $readJ['sheet']);
            $parsedJ = pa_portal_parse_jadwal_spreadsheet($readJ['rows'], '09.00 WITA', 'WITA');
            $this->assertSame('ok', $parsedJ['status']);
            $this->assertCount(3, $parsedJ['items']);
            $this->assertSame('0101/Pdt.G/2026/PA.Cth', $parsedJ['items'][0]['title']);
        } finally {
            @unlink((string) $tmpJadwal);
        }

        // 2. Rekap Statistik .xlsx template roundtrip
        $statBytes = pa_portal_build_statistik_template_xlsx();
        $this->assertTrue(strlen($statBytes) > 500, 'Statistik template .xlsx must not be empty.');
        $tmpStat = tempnam(sys_get_temp_dir(), 'patpls_');
        $this->assertTrue($tmpStat !== false);
        file_put_contents((string) $tmpStat, $statBytes);
        try {
            $readS = pa_portal_read_spreadsheet_rows((string) $tmpStat, 'template-stat.xlsx', array('statistik'));
            $this->assertTrue((bool) ($readS['ok'] ?? false), (string) ($readS['message'] ?? ''));
            $parsedS = pa_portal_parse_statistik_spreadsheet($readS['rows']);
            $this->assertSame('ok', $parsedS['status']);
            $this->assertSame('rekap', $parsedS['format']);
            $this->assertCount(3, $parsedS['items']);
            $this->assertSame(40, (int) ($parsedS['items'][0]['meta']['sisa_lalu'] ?? 0));
            $this->assertSame(141, (int) ($parsedS['items'][0]['meta']['diterima'] ?? 0));
            $this->assertSame(51, (int) ($parsedS['items'][0]['meta']['diputus'] ?? 0));
            $this->assertSame(130, (int) ($parsedS['items'][0]['meta']['sisa'] ?? 0));
        } finally {
            @unlink((string) $tmpStat);
        }

        // 3. LIPA 1 .xls dummy roundtrip (including ignoring future decision date 12/02 for Jan report)
        $lipaHtml = pa_portal_build_lipa_dummy_xls();
        $tmpLipa  = tempnam(sys_get_temp_dir(), 'patpll_');
        $this->assertTrue($tmpLipa !== false);
        file_put_contents((string) $tmpLipa, $lipaHtml);
        try {
            $readL = pa_portal_read_spreadsheet_rows((string) $tmpLipa, 'contoh-lipa1.xls', array('sheet0'));
            $this->assertTrue((bool) ($readL['ok'] ?? false), (string) ($readL['message'] ?? ''));
            $parsedL = pa_portal_parse_statistik_spreadsheet($readL['rows']);
            $this->assertSame('ok', $parsedL['status']);
            $this->assertSame('lipa1', $parsedL['format']);
            $this->assertCount(1, $parsedL['items']);
            $meta = $parsedL['items'][0]['meta'];
            // 6 baris: 2 sisa tahun lalu (12/12, 18/12), 4 diterima Jan, 4 diputus di Jan (baris 2 diputus 12/02 dihitung masih sisa!), sisa akhir = 2
            $this->assertSame(2, (int) $meta['sisa_lalu']);
            $this->assertSame(4, (int) $meta['diterima']);
            $this->assertSame(6, (int) $meta['beban']);
            $this->assertSame(4, (int) $meta['diputus']);
            $this->assertSame(2, (int) $meta['sisa']);
            $this->assertSame(4, (int) $meta['gugatan']);
            $this->assertSame(2, (int) $meta['permohonan']);
            $this->assertSame(2, (int) ($meta['kode_perkara']['Cerai Gugat'] ?? 0));
            $this->assertSame(3, (int) ($meta['jenis_putusan']['Dikabulkan'] ?? 0));
            $this->assertSame(1, (int) ($meta['jenis_putusan']['Ditolak'] ?? 0));
        } finally {
            @unlink((string) $tmpLipa);
        }
    }

    public function testUiCssWhitespaceFixTransparencyArrowFixAndNoEmptyHref(): void {
        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $this->assertStringContainsString('.pa-hg-slot:has(> .pa-sched-section)', $uiSrc);
        $this->assertStringContainsString('align-self: start;', $uiSrc);
        $this->assertStringContainsString('targetVisH', $uiSrc);
        $this->assertStringContainsString('--pa-he-ov-rgb', $uiSrc);
        $this->assertStringContainsString('.pa-ptsp-pill.is-break', $uiSrc);
        $this->assertStringContainsString('.pa-he-arrow', $uiSrc);
        $this->assertStringContainsString('padding: 0 !important;', $uiSrc);
        $this->assertStringContainsString('pa_sinova_ptsp_schedule', $uiSrc);
        $this->assertStringContainsString('pa_sinova_ptsp_status_at', $uiSrc);
        $this->assertStringNotContainsString('href="#"', $uiSrc);
    }

    public function testNavbarMaCenteredLogoFixDenseModeAndCollapsibleMegaSubmenu(): void {
        $uiSrc = (string) file_get_contents(PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-ui-performance-a11y.php');
        $this->assertStringContainsString('.ast-above-header-wrap', $uiSrc);
        $this->assertStringContainsString('.site-branding', $uiSrc);
        $this->assertStringContainsString('.site-header-primary-section-center:has(.ast-builder-menu-1)', $uiSrc);
        $this->assertStringContainsString('.pa-nav-menu-section', $uiSrc);
        $this->assertStringContainsString('pa-nav-dense', $uiSrc);
        $this->assertStringContainsString('pa-nav-ultra-dense', $uiSrc);
        $this->assertStringContainsString('pickCrispLogoSrc', $uiSrc);
        $this->assertStringContainsString('data-mega-size="xs"', $uiSrc);
        $this->assertStringContainsString('pa-mega-anchor-self', $uiSrc);
        $this->assertStringContainsString('translate(calc(-50% + var(--pa-mega-shift, 0px)), 0)', $uiSrc);
        $this->assertStringContainsString('grid-template-rows: 0fr;', $uiSrc);
        $this->assertStringContainsString('grid-template-rows: 1fr;', $uiSrc);
        $this->assertStringContainsString('.pa-mega-subwrap', $uiSrc);
        $this->assertStringContainsString('.pa-mega-group-card.is-sub-open', $uiSrc);
        $this->assertStringContainsString('.pa-mega-group-trigger', $uiSrc);
        $this->assertStringContainsString('.pa-mega-group-toggle', $uiSrc);
        $this->assertStringContainsString('.pa-mega-sub3-group', $uiSrc);
        $this->assertStringContainsString('pa-shell-sub3', $uiSrc);
        $this->assertStringContainsString('bindCollapsibleGroup', $uiSrc);
        $this->assertStringNotContainsString('href="#"', $uiSrc);
    }
}
