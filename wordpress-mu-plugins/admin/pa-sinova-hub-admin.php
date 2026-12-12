<?php
/**
 * Module Name: PA SINOVA Starter - Hub Admin UI & Export Handlers
 * Description: Antarmuka pengelola SINOVA Hub WP Admin & penangan ekspor CSV/XLSX/JSON (dimuat malas di area admin).
 * Version: 3.2.9
 */

defined('ABSPATH') || exit;

/**
 * Ekspor Bukti Kepatuhan SINOVA (CSV UTF-8 & JSON Audit 3 Pilar).
 */
add_action('admin_init', static function () {
    $expFmt = isset($_GET['pa_sinova_export']) ? strtolower(sanitize_key((string) $_GET['pa_sinova_export'])) : '';
    if ($expFmt === '' || $expFmt === 'joomla_snapshot' || !current_user_can('pa_access_sinova_hub')) {
        return;
    }
    $nonce = sanitize_text_field(wp_unslash((string) ($_GET['_wpnonce'] ?? '')));
    if (!wp_verify_nonce($nonce, 'pa_sinova_export_nonce')) {
        wp_die('Nonce ekspor tidak valid.', 'Akses Ditolak', array('response' => 403));
    }

    $fmt    = strtolower(sanitize_key((string) $_GET['pa_sinova_export']));

    if ($fmt === 'tpl_jadwal_xlsx') {
        $bytes = function_exists('pa_portal_build_jadwal_template_xlsx') ? pa_portal_build_jadwal_template_xlsx() : '';
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        nocache_headers();
        if ($bytes !== '') {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="template-jadwal-sidang-sinova.xlsx"');
            header('Content-Length: ' . strlen($bytes));
            echo $bytes;
            exit;
        }
        $today  = wp_date('Y-m-d');
        $tzZone = function_exists('pa_sinova_timezone_info') ? (string) (pa_sinova_timezone_info()['zone'] ?? 'WIB') : 'WIB';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="template-jadwal-sidang-sinova.csv"');
        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fwrite($out, "\xEF\xBB\xBF");
            $tplRows = array(
                array('Tanggal', 'Jam', 'Nomor Perkara', 'Agenda Sidang', 'Ruang'),
                array($today, '09.00 ' . $tzZone, '0101/Pdt.G/2026/PA.Cth', 'Sidang Pertama / Mediasi', 'Ruang Sidang Utama'),
                array($today, '09.30 ' . $tzZone, '0118/Pdt.G/2026/PA.Cth', 'Pembuktian Penggugat', 'Ruang Sidang II'),
                array($today, '10.00 ' . $tzZone, '0042/Pdt.P/2026/PA.Cth', 'Pengucapan Penetapan', 'Ruang Sidang I'),
            );
            foreach ($tplRows as $tplRow) {
                fputcsv($out, array_map('pa_sinova_csv_safe_cell', $tplRow));
            }
            fclose($out);
        }
        exit;
    }

    if ($fmt === 'tpl_statistik_xlsx') {
        $bytes = function_exists('pa_portal_build_statistik_template_xlsx') ? pa_portal_build_statistik_template_xlsx() : '';
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        nocache_headers();
        if ($bytes !== '') {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="template-statistik-perkara-sinova.xlsx"');
            header('Content-Length: ' . strlen($bytes));
            echo $bytes;
            exit;
        }
        $yr = wp_date('Y');
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="template-statistik-perkara-sinova.csv"');
        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fwrite($out, "\xEF\xBB\xBF");
            $tplRows = array(
                array('Periode', 'Tahun', 'Sisa Lalu', 'Diterima', 'Diputus', 'Sisa', 'Keterangan'),
                array('Januari ' . $yr, $yr, '40', '141', '51', '130', 'Rekapitulasi Perkara Januari ' . $yr),
                array('Februari ' . $yr, $yr, '130', '118', '126', '122', 'Rekapitulasi Perkara Februari ' . $yr),
                array('Maret ' . $yr, $yr, '122', '135', '142', '115', 'Rekapitulasi Perkara Maret ' . $yr),
            );
            foreach ($tplRows as $tplRow) {
                fputcsv($out, array_map('pa_sinova_csv_safe_cell', $tplRow));
            }
            fclose($out);
        }
        exit;
    }

    if ($fmt === 'tpl_lipa_xls') {
        $html = function_exists('pa_portal_build_lipa_dummy_xls') ? pa_portal_build_lipa_dummy_xls() : '';
        if ($html === '') {
            wp_die('Template contoh LIPA 1 belum tersedia.', 'Tidak Tersedia', array('response' => 503));
        }
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        nocache_headers();
        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="contoh-lipa1-keadaan-perkara-sinova.xls"');
        header('Content-Length: ' . strlen($html));
        echo $html;
        exit;
    }

    if ($fmt === 'tpl_simtepa_xlsx') {
        $bytes = function_exists('pa_portal_build_simtepa_template_xlsx') ? pa_portal_build_simtepa_template_xlsx() : '';
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        nocache_headers();
        if ($bytes !== '') {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="template-pegawai-simtepa.xlsx"');
            header('Content-Length: ' . strlen($bytes));
            echo $bytes;
            exit;
        }
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="template-pegawai-simtepa.csv"');
        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fwrite($out, "\xEF\xBB\xBF");
            $tplRows = array(
                array('Nama', 'Jabatan', 'Kelompok', 'NIP', 'Pangkat_Golongan', 'Pendidikan', 'TMT', 'Foto_URL', 'Riwayat_Pendidikan', 'Riwayat_Jabatan'),
                array('Dr. H. Ahmad Contoh, S.H., M.H.', 'Ketua Pengadilan Agama', 'Pimpinan', '19700101 199503 1 001', 'Pembina Utama Muda (IV/c)', 'S3 Ilmu Hukum', '01-04-2024', '', 'S1 Syariah; S2 Ilmu Hukum; S3 Ilmu Hukum', 'Ketua PA (2024)'),
                array('Dra. Hj. Siti Amanah, M.H.', 'Wakil Ketua Pengadilan Agama', 'Pimpinan', '19720512 199803 2 002', 'Pembina Tk. I (IV/b)', 'S2 Hukum Islam', '01-04-2024', '', 'S1 Syariah; S2 Hukum Islam', 'Wakil Ketua PA (2024)'),
            );
            foreach ($tplRows as $tr) {
                fputcsv($out, $tr);
            }
            fclose($out);
        }
        exit;
    }

    if ($fmt === 'tpl_perkara_xlsx') {
        $bytes = function_exists('pa_sipp_list_perkara_build_template_xlsx') ? pa_sipp_list_perkara_build_template_xlsx() : '';
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        nocache_headers();
        if ($bytes !== '') {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="template-daftar-perkara-lipa1-sinova.xlsx"');
            header('Content-Length: ' . strlen($bytes));
            echo $bytes;
            exit;
        }
        $fmt = 'tpl_perkara_csv';
    }

    if ($fmt === 'tpl_perkara_csv') {
        $csv = function_exists('pa_sipp_list_perkara_build_template_csv') ? pa_sipp_list_perkara_build_template_csv() : '';
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        nocache_headers();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="template-daftar-perkara-lipa1-sinova.csv"');
        echo $csv;
        exit;
    }

    $audit  = pa_sinova_full_audit_report();
    $report = $audit['base'];
    $date   = wp_date('Ymd-His');

    if ($fmt === 'theme_profile') {
        $snap = get_option('pa_sinova_custom_theme_snapshot', array());
        if (!is_array($snap) || empty($snap['blocks'])) {
            $snap = function_exists('pa_sinova_capture_custom_theme_snapshot')
                ? pa_sinova_capture_custom_theme_snapshot('Profil Kustom ' . pa_sinova_satker_name())
                : array();
        }
        nocache_headers();
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="sinova-theme-profile-' . $date . '.json"');
        echo wp_json_encode($snap, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($fmt === 'json') {
        nocache_headers();
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="sinova-audit-3pilar-' . $date . '.json"');
        echo wp_json_encode(array(
            'generated_at_utc' => gmdate('c'),
            'site_url'         => home_url('/'),
            'satker_name'      => pa_sinova_satker_name(),
            'weighted_total'   => $audit['weighted_total'],
            'predicate'        => $audit['predicate'],
            'pillars'          => array(
                'pilar1_konten_60pct'       => $audit['pilar1_pct'],
                'pilar2_uiux_a11y_20pct'    => $audit['pilar2_pct'],
                'pilar3_perf_security_20pct'=> $audit['pilar3_pct'],
            ),
            'criteria_35'      => $report['items'],
            'pilar2_checks'    => $audit['p2_checks'],
            'pilar3_checks'    => $audit['p3_checks'],
        ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($fmt === 'csv') {
        nocache_headers();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="sinova-35-kriteria-' . $date . '.csv"');
        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array('Kode', 'Kelompok', 'Kriteria', 'Status', 'Poin', 'URL_Bukti', 'Catatan'));
            foreach ($report['items'] as $it) {
                fputcsv($out, array(
                    pa_sinova_csv_safe_cell($it['code']),
                    pa_sinova_csv_safe_cell(strtoupper((string) $it['group'])),
                    pa_sinova_csv_safe_cell($it['label']),
                    pa_sinova_csv_safe_cell($it['status']),
                    pa_sinova_csv_safe_cell($it['points']),
                    pa_sinova_csv_safe_cell($it['url']),
                    pa_sinova_csv_safe_cell($it['note']),
                ));
            }
            fclose($out);
        }
        exit;
    }

    if ($fmt === 'urlmap') {
        nocache_headers();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="SINOVA-URL-MAP-' . $date . '.csv"');
        echo pa_sinova_build_url_map_csv((array) ($report['items'] ?? array()), pa_sinova_satker_name(), home_url('/'));
        exit;
    }
});

add_action('wp_ajax_pa_sinova_dismiss_v3_motto', static function () {
    check_ajax_referer('pa_sinova_v3_motto', 'nonce');
    if (!current_user_can('pa_access_sinova_hub')) {
        wp_send_json_error(array('message' => 'Akses ditolak.'), 403);
    }
    update_user_meta(get_current_user_id(), 'pa_sinova_v3_motto_seen', '1');
    wp_send_json_success(array('saved' => 1));
});

function pa_sinova_render_admin_page(): void {
    if (!current_user_can('pa_access_sinova_hub')) {
        return;
    }

    $allowedTabs = pa_sinova_user_allowed_tabs();
    if (empty($allowedTabs)) {
        $allowedTabs = array('compliance');
    }

    $notice          = '';
    $quickMsgKey     = 'pa_sinova_quick_upd_msg_' . get_current_user_id();
    $quickMsg        = get_transient($quickMsgKey);
    if (is_string($quickMsg) && $quickMsg !== '') {
        delete_transient($quickMsgKey);
        $notice = $quickMsg;
    }
    $editDocId       = 0;
    $editRecId       = 0;
    $recordFormFailed = false;
    $lastAddedRecType = '';
    $lastUploadedDoc  = null;
    $mfaRecoveryOnce = array();
    $scannedLinks    = array();
    $scanPostId      = 0;
    $scanTargetSlug  = 'lra';
    $scanDefaultYear = (int) wp_date('Y');
    $activeTab       = isset($_GET['tab']) ? sanitize_key((string) $_GET['tab']) : $allowedTabs[0];
    if (!in_array($activeTab, $allowedTabs, true)) {
        $activeTab = $allowedTabs[0];
    }

    $requireAdmin = static function () use (&$notice): bool {
        if (!current_user_can('manage_options')) {
            $notice = 'Gagal: Aksi ini hanya diizinkan untuk Administrator Satker.';
            return false;
        }
        return true;
    };

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['pa_sinova_action'])) {
        check_admin_referer('pa_sinova_starter_nonce');
        $action = sanitize_key((string) $_POST['pa_sinova_action']);

        if ($action === 'save_settings' && $requireAdmin()) {
            $activeTab = 'settings';
            $cur = pa_sinova_get_settings();
            $palette = sanitize_key((string) ($_POST['accent_palette'] ?? ($cur['accent_palette'] ?? 'gold')));
            if (!in_array($palette, array('gold', 'badilag_orange', 'emerald_silver'), true)) {
                $palette = 'gold';
            }
            $rawHeroIn        = (string) ($_POST['hero_layout'] ?? ($cur['hero_layout'] ?? 'split'));
            $heroLayout       = function_exists('pa_sinova_normalize_hero_layout') ? pa_sinova_normalize_hero_layout($rawHeroIn) : sanitize_key($rawHeroIn);
            $servicesStyle      = sanitize_key((string) ($_POST['services_style'] ?? ($cur['services_style'] ?? 'cards')));
            $validSvcStylesList = function_exists('pa_sinova_services_style_catalog') ? array_keys(pa_sinova_services_style_catalog()) : array('cards', 'judicial_registry', 'civic_ledger', 'emerald_band', 'dock_strip', 'editorial_list');
            if (!in_array($servicesStyle, $validSvcStylesList, true)) {
                $servicesStyle = 'cards';
            }
            $heroPattern        = sanitize_key((string) ($_POST['hero_pattern'] ?? ($cur['hero_pattern'] ?? 'islamic')));
            $validHeroPatterns  = function_exists('pa_sinova_hero_pattern_catalog') ? array_keys(pa_sinova_hero_pattern_catalog()) : array('none', 'islamic', 'batik', 'songket');
            if (!in_array($heroPattern, $validHeroPatterns, true)) {
                $heroPattern = 'islamic';
            }
            $navbarStyle = sanitize_key((string) ($_POST['navbar_style'] ?? ($cur['navbar_style'] ?? 'classic')));
            if (!in_array($navbarStyle, array('classic', 'ma_centered', 'clean_flat'), true)) {
                $navbarStyle = 'classic';
            }
            $headerTopStyle = sanitize_key((string) ($_POST['header_top_style'] ?? ($cur['header_top_style'] ?? 'emerald')));
            if (!in_array($headerTopStyle, array('emerald', 'white_auto_dark'), true)) {
                $headerTopStyle = 'emerald';
            }
            $scheduleStyle = sanitize_key((string) ($_POST['schedule_style'] ?? ($cur['schedule_style'] ?? 'classic')));
            if (!in_array($scheduleStyle, array('classic', 'clean_feed'), true)) {
                $scheduleStyle = 'classic';
            }
            $docsDisplayStyle = sanitize_key((string) ($_POST['docs_display_style'] ?? ($cur['docs_display_style'] ?? 'auto')));
            if (!in_array($docsDisplayStyle, array('auto', 'explorer', 'cards'), true)) {
                $docsDisplayStyle = 'auto';
            }
            $leaderDisplayMode = sanitize_key((string) ($_POST['leader_display_mode'] ?? ($cur['leader_display_mode'] ?? 'single')));
            if (!in_array($leaderDisplayMode, array('single', 'coverflow_pimpinan', 'coverflow_pegawai'), true)) {
                $leaderDisplayMode = 'single';
            }
            $leaderCoverflowLimit    = max(3, min(25, (int) ($_POST['leader_coverflow_limit'] ?? ($cur['leader_coverflow_limit'] ?? 9))));
            $leaderCoverflowTitle    = isset($_POST['leader_coverflow_title'])
                ? sanitize_text_field(wp_unslash((string) $_POST['leader_coverflow_title']))
                : (string) ($cur['leader_coverflow_title'] ?? '');
            $leaderCoverflowSubtitle = isset($_POST['leader_coverflow_subtitle'])
                ? sanitize_text_field(wp_unslash((string) $_POST['leader_coverflow_subtitle']))
                : (string) ($cur['leader_coverflow_subtitle'] ?? '');

            $allowedAnnTabs = array('satker', 'ghaib', 'ma', 'badilag', 'pta');
            $rawAnnOrder    = isset($_POST['announcements_tab_order']) ? sanitize_text_field(wp_unslash((string) $_POST['announcements_tab_order'])) : (string) ($cur['announcements_tab_order'] ?? 'satker,ghaib,ma,badilag,pta');
            $annOrderParts  = array_values(array_unique(array_intersect(array_map('sanitize_key', explode(',', $rawAnnOrder)), $allowedAnnTabs)));
            foreach ($allowedAnnTabs as $ak) {
                if (!in_array($ak, $annOrderParts, true)) {
                    $annOrderParts[] = $ak;
                }
            }
            $annTabOrder   = implode(',', $annOrderParts);
            $annDefaultTab = sanitize_key((string) ($_POST['announcements_default_tab'] ?? ($cur['announcements_default_tab'] ?? 'auto')));
            if (!in_array($annDefaultTab, array_merge(array('auto'), $allowedAnnTabs), true)) {
                $annDefaultTab = 'auto';
            }

            if (!function_exists('pa_portal_normalize_social_feed_url')) {
                $feedsModFile = dirname(__DIR__) . '/pa-official-feeds-and-data.php';
                if (is_file($feedsModFile)) {
                    require_once $feedsModFile;
                }
            }
            $normSocialUrl = static function (string $raw): string {
                return function_exists('pa_portal_normalize_social_feed_url')
                    ? pa_portal_normalize_social_feed_url($raw)
                    : esc_url_raw(trim($raw), array('https'));
            };
            $socialFeedEnabled = isset($_POST['social_feed_enabled']) ? (!empty($_POST['social_feed_enabled']) ? '1' : '0') : ((string) ($cur['social_feed_enabled'] ?? '0'));
            $socialFeedTitle   = sanitize_text_field(wp_unslash((string) ($_POST['social_feed_title'] ?? ($cur['social_feed_title'] ?? 'Sorotan Media Sosial'))));
            if ($socialFeedTitle === '') {
                $socialFeedTitle = 'Sorotan Media Sosial';
            }
            $socialFeedCount   = max(2, min(8, (int) ($_POST['social_feed_count'] ?? ($cur['social_feed_count'] ?? 4))));
            $socialFeedIgRss   = isset($_POST['social_feed_ig_rss']) ? $normSocialUrl(wp_unslash((string) $_POST['social_feed_ig_rss'])) : $normSocialUrl((string) ($cur['social_feed_ig_rss'] ?? ''));
            $socialFeedYtIn    = trim(sanitize_text_field(wp_unslash((string) ($_POST['social_feed_yt_channel'] ?? ($cur['social_feed_yt_channel'] ?? '')))));
            $socialFeedTtRss   = isset($_POST['social_feed_tt_rss']) ? $normSocialUrl(wp_unslash((string) $_POST['social_feed_tt_rss'])) : $normSocialUrl((string) ($cur['social_feed_tt_rss'] ?? ''));
            $socialFeedFbRss   = isset($_POST['social_feed_fb_rss']) ? $normSocialUrl(wp_unslash((string) $_POST['social_feed_fb_rss'])) : $normSocialUrl((string) ($cur['social_feed_fb_rss'] ?? ''));
            $socialFeedXRss    = isset($_POST['social_feed_x_rss']) ? $normSocialUrl(wp_unslash((string) $_POST['social_feed_x_rss'])) : $normSocialUrl((string) ($cur['social_feed_x_rss'] ?? ''));
            $socialFeedManual  = isset($_POST['social_feed_manual_items']) ? sanitize_textarea_field(wp_unslash((string) $_POST['social_feed_manual_items'])) : (string) ($cur['social_feed_manual_items'] ?? '');
            $hadSocialBefore   = (
                trim((string) ($cur['social_feed_ig_rss'] ?? '')) !== ''
                || trim((string) ($cur['social_feed_yt_channel'] ?? '')) !== ''
                || trim((string) ($cur['social_feed_tt_rss'] ?? '')) !== ''
                || trim((string) ($cur['social_feed_fb_rss'] ?? '')) !== ''
                || trim((string) ($cur['social_feed_x_rss'] ?? '')) !== ''
                || trim((string) ($cur['social_feed_manual_items'] ?? '')) !== ''
            );
            $hasSocialNow      = (
                $socialFeedIgRss !== ''
                || $socialFeedYtIn !== ''
                || $socialFeedTtRss !== ''
                || $socialFeedFbRss !== ''
                || $socialFeedXRss !== ''
                || trim($socialFeedManual) !== ''
            );
            if (($cur['social_feed_enabled'] ?? '0') !== '1' && $socialFeedEnabled === '0' && !$hadSocialBefore && $hasSocialNow) {
                $socialFeedEnabled = '1';
            }
            $cspMode = sanitize_key((string) ($_POST['csp_mode'] ?? ($cur['csp_mode'] ?? 'strict')));
            if (!in_array($cspMode, array('strict', 'compat', 'off'), true)) {
                $cspMode = 'strict';
            }

            $validateRssUrl = static function (string $rawUrl, string $fallback): array {
                $u = esc_url_raw(trim($rawUrl), array('https'));
                if ($u === '') {
                    return array('url' => '', 'warn' => false);
                }
                $scheme = strtolower((string) parse_url($u, PHP_URL_SCHEME));
                $host   = strtolower((string) parse_url($u, PHP_URL_HOST));
                $okHost = ($scheme === 'https') && ($host === 'mahkamahagung.go.id' || $host === 'badilag.net' || substr($host, -20) === '.mahkamahagung.go.id' || substr($host, -6) === '.go.id');
                if (!$okHost) {
                    return array('url' => $fallback, 'warn' => true);
                }
                return array('url' => $u, 'warn' => false);
            };

            $rssMaCheck    = $validateRssUrl(wp_unslash((string) ($_POST['rss_ma_url'] ?? '')), (string) ($cur['rss_ma_url'] ?? ''));
            $rssBadCheck   = $validateRssUrl(wp_unslash((string) ($_POST['rss_badilag_url'] ?? '')), (string) ($cur['rss_badilag_url'] ?? ''));
            $rssPtaRaw     = trim(wp_unslash((string) ($_POST['rss_pta_url'] ?? '')));
            $rssPtaCheck   = $rssPtaRaw === '' ? array('url' => '', 'warn' => false) : $validateRssUrl($rssPtaRaw, (string) ($cur['rss_pta_url'] ?? ''));
            $rssPtaLblIn   = trim(sanitize_text_field(wp_unslash((string) ($_POST['rss_pta_label'] ?? ($cur['rss_pta_label'] ?? 'PTA')))));
            if ($rssPtaLblIn === '') {
                $rssPtaLblIn = 'PTA';
            }
            $enableGhaibIn = isset($_POST['enable_panggilan_ghaib'])
                ? (!empty($_POST['enable_panggilan_ghaib']) ? '1' : '0')
                : ((string) ($cur['enable_panggilan_ghaib'] ?? '1'));
            $enablePtaAnnIn = isset($_POST['enable_pta_announcements'])
                ? (!empty($_POST['enable_pta_announcements']) ? '1' : '0')
                : ((string) ($cur['enable_pta_announcements'] ?? '1'));
            $rssDirRaw     = trim(wp_unslash((string) ($_POST['dirput_rss_url'] ?? '')));
            $rssDirCheck   = $rssDirRaw === '' ? array('url' => '', 'warn' => false) : $validateRssUrl($rssDirRaw, (string) ($cur['dirput_rss_url'] ?? ''));
            $sippSlideRaw  = wp_unslash((string) ($_POST['sipp_slide_url'] ?? ''));
            $sippSlideChk  = pa_sinova_sanitize_https_embed_url($sippSlideRaw);
            $sippSlideWarn = !$sippSlideChk['valid'];
            $sippSlideSave = $sippSlideChk['valid'] ? $sippSlideChk['url'] : (string) ($cur['sipp_slide_url'] ?? '');

            $rawHash = trim(sanitize_text_field(wp_unslash((string) ($_POST['dirput_court_hash'] ?? ''))));
            $cleanHash = '';
            if ($rawHash !== '') {
                if (preg_match('/[a-f0-9]{32}/i', $rawHash, $hm)) {
                    $cleanHash = strtolower($hm[0]);
                }
            }

            $acoPos = sanitize_key((string) ($_POST['aco_float_position'] ?? ($cur['aco_float_position'] ?? 'bottom_right')));
            if (!in_array($acoPos, array('bottom_right', 'middle_right', 'bottom_left', 'middle_left', 'top_right'), true)) {
                $acoPos = 'bottom_right';
            }
            $acoSz = sanitize_key((string) ($_POST['aco_float_size'] ?? ($cur['aco_float_size'] ?? 'md')));
            if (!in_array($acoSz, array('sm', 'md', 'lg'), true)) {
                $acoSz = 'md';
            }

            $footerCredit = sanitize_text_field(wp_unslash((string) ($_POST['footer_credit_text'] ?? ($cur['footer_credit_text'] ?? ''))));
            if (strcasecmp($footerCredit, 'Pengadilan Agama Devlpr Community') === 0) {
                $footerCredit = '';
            }
            $footerHover = sanitize_text_field(wp_unslash((string) ($_POST['footer_hover_text'] ?? ($cur['footer_hover_text'] ?? 'Developed with ♥ by PA Devlpr Community'))));
            if ($footerHover === '') {
                $footerHover = 'Developed with ♥ by PA Devlpr Community';
            }
            $tickerLbl = sanitize_text_field(wp_unslash((string) ($_POST['home_ticker_label'] ?? ($cur['home_ticker_label'] ?? 'INFO LAYANAN'))));
            if ($tickerLbl === '') {
                $tickerLbl = 'INFO LAYANAN';
            }
            $tzZoneInput = strtoupper(sanitize_key((string) ($_POST['timezone_zone'] ?? ($cur['timezone_zone'] ?? 'WIB'))));
            if (!in_array($tzZoneInput, array('WIB', 'WITA', 'WIT'), true)) {
                $tzZoneInput = 'WIB';
            }
            $logoBgStyle = sanitize_key((string) ($_POST['logo_bg_style'] ?? ($cur['logo_bg_style'] ?? 'transparent')));
            if (!in_array($logoBgStyle, array('transparent', 'glass', 'white'), true)) {
                $logoBgStyle = 'transparent';
            }
            $homeScrollFx = sanitize_key((string) ($_POST['home_scroll_fx'] ?? ($cur['home_scroll_fx'] ?? 'subtle')));
            if (!in_array($homeScrollFx, array('subtle', 'parallax', 'reveal', 'off'), true)) {
                $homeScrollFx = 'subtle';
            }
            $postSbMode = sanitize_key((string) ($_POST['post_sidebar_mode'] ?? ($cur['post_sidebar_mode'] ?? 'right')));
            if (!in_array($postSbMode, array('right', 'left', 'none'), true)) {
                $postSbMode = 'right';
            }
            $pageSbMode = sanitize_key((string) ($_POST['page_sidebar_mode'] ?? ($cur['page_sidebar_mode'] ?? 'auto')));
            if (!in_array($pageSbMode, array('auto', 'always', 'right', 'left', 'none'), true)) {
                $pageSbMode = 'auto';
            }
            $popupFreq = sanitize_key((string) ($_POST['popup_frequency'] ?? ($cur['popup_frequency'] ?? 'daily')));
            if (!in_array($popupFreq, array('daily', 'session', 'always'), true)) {
                $popupFreq = 'daily';
            }
            $popupScope = sanitize_key((string) ($_POST['popup_scope'] ?? ($cur['popup_scope'] ?? 'home')));
            if (!in_array($popupScope, array('home', 'all'), true)) {
                $popupScope = 'home';
            }

            $customColorMode = isset($_POST['custom_color_mode']) ? (!empty($_POST['custom_color_mode']) ? '1' : '0') : ((string) ($cur['custom_color_mode'] ?? '0'));
            $customPrimaryColor = isset($_POST['custom_primary_color'])
                ? (function_exists('pa_sinova_sanitize_hex_color') ? pa_sinova_sanitize_hex_color(wp_unslash((string) $_POST['custom_primary_color']), '#056e4f') : '#056e4f')
                : (function_exists('pa_sinova_sanitize_hex_color') ? pa_sinova_sanitize_hex_color((string) ($cur['custom_primary_color'] ?? '#056e4f'), '#056e4f') : '#056e4f');
            $customAccentColor = isset($_POST['custom_accent_color'])
                ? (function_exists('pa_sinova_sanitize_hex_color') ? pa_sinova_sanitize_hex_color(wp_unslash((string) $_POST['custom_accent_color']), '#C9A227') : '#C9A227')
                : (function_exists('pa_sinova_sanitize_hex_color') ? pa_sinova_sanitize_hex_color((string) ($cur['custom_accent_color'] ?? '#C9A227'), '#C9A227') : '#C9A227');
            $heroOverlayAuto = !empty($_POST['hero_overlay_color_auto']);
            $heroOverlayColor = $heroOverlayAuto
                ? ''
                : (isset($_POST['hero_overlay_color'])
                    ? (function_exists('pa_sinova_sanitize_hex_color') ? pa_sinova_sanitize_hex_color(wp_unslash((string) $_POST['hero_overlay_color']), '') : '')
                    : (function_exists('pa_sinova_sanitize_hex_color') ? pa_sinova_sanitize_hex_color((string) ($cur['hero_overlay_color'] ?? ''), '') : ''));
            $heroOverlayOpacity = isset($_POST['hero_overlay_opacity'])
                ? max(0, min(95, (int) $_POST['hero_overlay_opacity']))
                : max(0, min(95, (int) ($cur['hero_overlay_opacity'] ?? 72)));

            $ptspMtOpen   = function_exists('pa_sinova_sanitize_hhmm') ? pa_sinova_sanitize_hhmm(wp_unslash((string) ($_POST['ptsp_mon_thu_open'] ?? ($cur['ptsp_mon_thu_open'] ?? '08:00'))), '08:00') : '08:00';
            $ptspMtClose  = function_exists('pa_sinova_sanitize_hhmm') ? pa_sinova_sanitize_hhmm(wp_unslash((string) ($_POST['ptsp_mon_thu_close'] ?? ($cur['ptsp_mon_thu_close'] ?? '16:30'))), '16:30') : '16:30';
            $ptspMtBrkOn  = isset($_POST['ptsp_mon_thu_break_on']) ? (!empty($_POST['ptsp_mon_thu_break_on']) ? '1' : '0') : ((string) ($cur['ptsp_mon_thu_break_on'] ?? '1'));
            $ptspMtBrkS   = function_exists('pa_sinova_sanitize_hhmm') ? pa_sinova_sanitize_hhmm(wp_unslash((string) ($_POST['ptsp_mon_thu_break_start'] ?? ($cur['ptsp_mon_thu_break_start'] ?? '12:00'))), '12:00') : '12:00';
            $ptspMtBrkE   = function_exists('pa_sinova_sanitize_hhmm') ? pa_sinova_sanitize_hhmm(wp_unslash((string) ($_POST['ptsp_mon_thu_break_end'] ?? ($cur['ptsp_mon_thu_break_end'] ?? '13:00'))), '13:00') : '13:00';
            $ptspFrOpen   = function_exists('pa_sinova_sanitize_hhmm') ? pa_sinova_sanitize_hhmm(wp_unslash((string) ($_POST['ptsp_fri_open'] ?? ($cur['ptsp_fri_open'] ?? '08:00'))), '08:00') : '08:00';
            $ptspFrClose  = function_exists('pa_sinova_sanitize_hhmm') ? pa_sinova_sanitize_hhmm(wp_unslash((string) ($_POST['ptsp_fri_close'] ?? ($cur['ptsp_fri_close'] ?? '17:00'))), '17:00') : '17:00';
            $ptspFrBrkOn  = isset($_POST['ptsp_fri_break_on']) ? (!empty($_POST['ptsp_fri_break_on']) ? '1' : '0') : ((string) ($cur['ptsp_fri_break_on'] ?? '1'));
            $ptspFrBrkS   = function_exists('pa_sinova_sanitize_hhmm') ? pa_sinova_sanitize_hhmm(wp_unslash((string) ($_POST['ptsp_fri_break_start'] ?? ($cur['ptsp_fri_break_start'] ?? '11:30'))), '11:30') : '11:30';
            $ptspFrBrkE   = function_exists('pa_sinova_sanitize_hhmm') ? pa_sinova_sanitize_hhmm(wp_unslash((string) ($_POST['ptsp_fri_break_end'] ?? ($cur['ptsp_fri_break_end'] ?? '13:30'))), '13:30') : '13:30';
            $ptspFrLabel  = trim(sanitize_text_field(wp_unslash((string) ($_POST['ptsp_fri_break_label'] ?? ($cur['ptsp_fri_break_label'] ?? 'Istirahat / Shalat Jumat')))));
            if ($ptspFrLabel === '') {
                $ptspFrLabel = 'Istirahat / Shalat Jumat';
            }

            $new = array_merge($cur, array(
                'satker_name'              => sanitize_text_field(wp_unslash((string) ($_POST['satker_name'] ?? $cur['satker_name']))),
                'logo_url'                 => esc_url_raw(wp_unslash((string) ($_POST['logo_url'] ?? ''))),
                'logo_bg_style'            => isset($_POST['logo_bg_style']) ? $logoBgStyle : ((string) ($cur['logo_bg_style'] ?? 'transparent')),
                'favicon_url'              => esc_url_raw(wp_unslash((string) ($_POST['favicon_url'] ?? ''))),
                'home_scroll_fx'           => isset($_POST['home_scroll_fx']) ? $homeScrollFx : ((string) ($cur['home_scroll_fx'] ?? 'subtle')),
                'timezone_zone'            => $tzZoneInput,
                'ptsp_mon_thu_open'        => $ptspMtOpen,
                'ptsp_mon_thu_close'       => $ptspMtClose,
                'ptsp_mon_thu_break_on'    => $ptspMtBrkOn,
                'ptsp_mon_thu_break_start' => $ptspMtBrkS,
                'ptsp_mon_thu_break_end'   => $ptspMtBrkE,
                'ptsp_fri_open'            => $ptspFrOpen,
                'ptsp_fri_close'           => $ptspFrClose,
                'ptsp_fri_break_on'        => $ptspFrBrkOn,
                'ptsp_fri_break_start'     => $ptspFrBrkS,
                'ptsp_fri_break_end'       => $ptspFrBrkE,
                'ptsp_fri_break_label'     => $ptspFrLabel,
                'preserve_existing_design' => isset($_POST['preserve_existing_design']) ? (!empty($_POST['preserve_existing_design']) ? '1' : '0') : ((string) ($cur['preserve_existing_design'] ?? '0')),
                'address'                  => sanitize_text_field(wp_unslash((string) ($_POST['address'] ?? $cur['address']))),
                'phone'                    => sanitize_text_field(wp_unslash((string) ($_POST['phone'] ?? $cur['phone']))),
                'email'                    => sanitize_email(wp_unslash((string) ($_POST['email'] ?? $cur['email']))),
                'hearing_hours'            => sanitize_text_field(wp_unslash((string) ($_POST['hearing_hours'] ?? $cur['hearing_hours']))),
                'leader_name'              => sanitize_text_field(wp_unslash((string) ($_POST['leader_name'] ?? $cur['leader_name']))),
                'leader_title'             => sanitize_text_field(wp_unslash((string) ($_POST['leader_title'] ?? ($cur['leader_title'] ?? 'Ketua Pengadilan Agama')))),
                'leader_photo_url'         => esc_url_raw(wp_unslash((string) ($_POST['leader_photo_url'] ?? ''))),
                'leader_motto'             => sanitize_text_field(wp_unslash((string) ($_POST['leader_motto'] ?? ($cur['leader_motto'] ?? '')))),
                'leader_welcome'           => sanitize_textarea_field(wp_unslash((string) ($_POST['leader_welcome'] ?? $cur['leader_welcome']))),
                'hero_layout'              => $heroLayout,
                'services_style'           => $servicesStyle,
                'hero_pattern'             => $heroPattern,
                'hero_photo_url'           => esc_url_raw(wp_unslash((string) ($_POST['hero_photo_url'] ?? ''))),
                'hero_photo_caption'       => sanitize_text_field(wp_unslash((string) ($_POST['hero_photo_caption'] ?? ($cur['hero_photo_caption'] ?? '')))),
                'home_hero_kicker'         => isset($_POST['home_hero_kicker']) ? sanitize_text_field(wp_unslash((string) $_POST['home_hero_kicker'])) : (string) ($cur['home_hero_kicker'] ?? ''),
                'home_hero_title'          => isset($_POST['home_hero_title']) ? sanitize_text_field(wp_unslash((string) $_POST['home_hero_title'])) : (string) ($cur['home_hero_title'] ?? ''),
                'home_hero_lead'           => isset($_POST['home_hero_lead']) ? sanitize_textarea_field(wp_unslash((string) $_POST['home_hero_lead'])) : (string) ($cur['home_hero_lead'] ?? ''),
                'social_instagram'         => esc_url_raw(wp_unslash((string) ($_POST['social_instagram'] ?? ''))),
                'social_youtube'           => esc_url_raw(wp_unslash((string) ($_POST['social_youtube'] ?? ''))),
                'social_facebook'          => esc_url_raw(wp_unslash((string) ($_POST['social_facebook'] ?? ''))),
                'social_tiktok'            => esc_url_raw(wp_unslash((string) ($_POST['social_tiktok'] ?? ''))),
                'social_whatsapp'          => esc_url_raw(wp_unslash((string) ($_POST['social_whatsapp'] ?? ''))),
                'maps_url'                 => esc_url_raw(wp_unslash((string) ($_POST['maps_url'] ?? ''))),
                'sipp_url'                 => esc_url_raw(wp_unslash((string) ($_POST['sipp_url'] ?? ''))),
                'sipp_web_autosync'        => isset($_POST['sipp_web_autosync']) ? (!empty($_POST['sipp_web_autosync']) ? '1' : '0') : ((string) ($cur['sipp_web_autosync'] ?? '1')),
                'sipp_slide_url'           => $sippSlideSave,
                'simtepa_url'              => isset($_POST['simtepa_url']) ? esc_url_raw(wp_unslash((string) $_POST['simtepa_url'])) : ((string) ($cur['simtepa_url'] ?? '')),
                'simtepa_token'            => (string) ($cur['simtepa_token'] ?? ''),
                'simtepa_autosync'         => isset($_POST['simtepa_autosync']) ? (!empty($_POST['simtepa_autosync']) ? '1' : '0') : ((string) ($cur['simtepa_autosync'] ?? '1')),
                'ecourt_url'               => esc_url_raw(wp_unslash((string) ($_POST['ecourt_url'] ?? ''))),
                'direktori_url'            => esc_url_raw(wp_unslash((string) ($_POST['direktori_url'] ?? ''))),
                'dirput_rss_url'           => $rssDirCheck['url'],
                'dirput_court_hash'        => $cleanHash,
                'survey_url'               => esc_url_raw(wp_unslash((string) ($_POST['survey_url'] ?? ''))),
                'aco_url'                  => esc_url_raw(wp_unslash((string) ($_POST['aco_url'] ?? ($cur['aco_url'] ?? '')))),
                'aco_logo_url'             => esc_url_raw(wp_unslash((string) ($_POST['aco_logo_url'] ?? ''))),
                'aco_float_enabled'        => !empty($_POST['aco_float_enabled']) ? '1' : '0',
                'aco_float_position'       => $acoPos,
                'aco_float_size'           => $acoSz,
                'aco_float_draggable'      => !empty($_POST['aco_float_draggable']) ? '1' : '0',
                'home_show_ticker'         => isset($_POST['home_show_ticker']) ? (!empty($_POST['home_show_ticker']) ? '1' : '0') : ((string) ($cur['home_show_ticker'] ?? '1')),
                'home_ticker_label'        => $tickerLbl,
                'home_ticker_text'         => sanitize_textarea_field(wp_unslash((string) ($_POST['home_ticker_text'] ?? ($cur['home_ticker_text'] ?? '')))),
                'footer_credit_text'       => $footerCredit,
                'footer_credit_suffix'     => sanitize_text_field(wp_unslash((string) ($_POST['footer_credit_suffix'] ?? ''))),
                'footer_hover_text'        => $footerHover,
                'footer_hover_subtext'     => isset($_POST['footer_hover_subtext']) ? sanitize_text_field(wp_unslash((string) $_POST['footer_hover_subtext'])) : ((string) ($cur['footer_hover_subtext'] ?? '')),
                'footer_credit_url'        => esc_url_raw(wp_unslash((string) ($_POST['footer_credit_url'] ?? ''))),
                'rss_ma_url'               => $rssMaCheck['url'],
                'rss_badilag_url'          => $rssBadCheck['url'],
                'rss_pta_url'              => $rssPtaCheck['url'],
                'rss_pta_label'            => $rssPtaLblIn,
                'enable_panggilan_ghaib'   => $enableGhaibIn,
                'enable_pta_announcements' => $enablePtaAnnIn,
                'enforce_mfa'              => (string) ($cur['enforce_mfa'] ?? '0'),
                'custom_login_slug'        => (string) ($cur['custom_login_slug'] ?? ''),
                'hmac_secret'              => isset($_POST['hmac_secret']) ? trim(sanitize_text_field(wp_unslash((string) $_POST['hmac_secret']))) : (string) ($cur['hmac_secret'] ?? ''),
                'turnstile_site_key'       => isset($_POST['turnstile_site_key'])
                    ? (trim(sanitize_text_field(wp_unslash((string) $_POST['turnstile_site_key']))) === '' || (function_exists('pa_starter_is_valid_turnstile_key') && pa_starter_is_valid_turnstile_key((string) wp_unslash($_POST['turnstile_site_key'])))
                        ? trim(sanitize_text_field(wp_unslash((string) $_POST['turnstile_site_key'])))
                        : (string) ($cur['turnstile_site_key'] ?? ''))
                    : (string) ($cur['turnstile_site_key'] ?? ''),
                'turnstile_secret_key'     => isset($_POST['turnstile_secret_key'])
                    ? (trim(sanitize_text_field(wp_unslash((string) $_POST['turnstile_secret_key']))) === '' || (function_exists('pa_starter_is_valid_turnstile_key') && pa_starter_is_valid_turnstile_key((string) wp_unslash($_POST['turnstile_secret_key'])))
                        ? trim(sanitize_text_field(wp_unslash((string) $_POST['turnstile_secret_key'])))
                        : (string) ($cur['turnstile_secret_key'] ?? ''))
                    : (string) ($cur['turnstile_secret_key'] ?? ''),
                'accent_palette'           => $palette,
                'custom_color_mode'        => $customColorMode,
                'custom_primary_color'     => $customPrimaryColor,
                'custom_accent_color'      => $customAccentColor,
                'hero_overlay_color'       => $heroOverlayColor,
                'hero_overlay_opacity'     => $heroOverlayOpacity,
                'csp_mode'                 => isset($_POST['csp_mode']) ? $cspMode : ($cur['csp_mode'] ?? 'strict'),
                'navbar_style'             => $navbarStyle,
                'header_top_style'         => $headerTopStyle,
                'schedule_style'           => $scheduleStyle,
                'docs_display_style'       => $docsDisplayStyle,
                'leader_display_mode'      => $leaderDisplayMode,
                'leader_coverflow_limit'   => $leaderCoverflowLimit,
                'leader_coverflow_title'   => $leaderCoverflowTitle,
                'leader_coverflow_subtitle' => $leaderCoverflowSubtitle,
                'announcements_tab_order'  => $annTabOrder,
                'announcements_default_tab' => $annDefaultTab,
                'social_feed_enabled'      => $socialFeedEnabled,
                'social_feed_title'        => $socialFeedTitle,
                'social_feed_count'        => $socialFeedCount,
                'social_feed_ig_rss'       => $socialFeedIgRss,
                'social_feed_yt_channel'   => $socialFeedYtIn,
                'social_feed_tt_rss'       => $socialFeedTtRss,
                'social_feed_fb_rss'       => $socialFeedFbRss,
                'social_feed_x_rss'        => $socialFeedXRss,
                'social_feed_manual_items' => $socialFeedManual,
                'youtube_playlist_id'      => isset($_POST['youtube_playlist_id']) ? trim(sanitize_text_field(wp_unslash((string) $_POST['youtube_playlist_id']))) : ((string) ($cur['youtube_playlist_id'] ?? '')),
                'youtube_section_title'    => isset($_POST['youtube_section_title']) ? (sanitize_text_field(wp_unslash((string) $_POST['youtube_section_title'])) ?: 'Kanal YouTube & Playlist Satker') : ((string) ($cur['youtube_section_title'] ?? 'Kanal YouTube & Playlist Satker')),
                'youtube_manual_urls'      => isset($_POST['youtube_manual_urls']) ? trim(sanitize_textarea_field(wp_unslash((string) $_POST['youtube_manual_urls']))) : ((string) ($cur['youtube_manual_urls'] ?? '')),
                'post_sidebar_mode'        => $postSbMode,
                'page_sidebar_mode'        => $pageSbMode,
                'sidebar_show_search'      => isset($_POST['sidebar_show_search']) ? (!empty($_POST['sidebar_show_search']) ? '1' : '0') : ((string) ($cur['sidebar_show_search'] ?? '1')),
                'sidebar_show_toc'         => isset($_POST['sidebar_show_toc']) ? (!empty($_POST['sidebar_show_toc']) ? '1' : '0') : ((string) ($cur['sidebar_show_toc'] ?? '1')),
                'sidebar_show_services'    => isset($_POST['sidebar_show_services']) ? (!empty($_POST['sidebar_show_services']) ? '1' : '0') : ((string) ($cur['sidebar_show_services'] ?? '1')),
                'sidebar_show_recent'      => isset($_POST['sidebar_show_recent']) ? (!empty($_POST['sidebar_show_recent']) ? '1' : '0') : ((string) ($cur['sidebar_show_recent'] ?? '1')),
                'sidebar_show_youtube'     => isset($_POST['sidebar_show_youtube']) ? (!empty($_POST['sidebar_show_youtube']) ? '1' : '0') : ((string) ($cur['sidebar_show_youtube'] ?? '0')),
                'sidebar_recent_cat'       => isset($_POST['sidebar_recent_cat']) ? sanitize_text_field(wp_unslash((string) $_POST['sidebar_recent_cat'])) : ((string) ($cur['sidebar_recent_cat'] ?? '')),
                'popup_enabled'            => isset($_POST['popup_enabled']) ? (!empty($_POST['popup_enabled']) ? '1' : '0') : ((string) ($cur['popup_enabled'] ?? '0')),
                'popup_title'              => isset($_POST['popup_title']) ? sanitize_text_field(wp_unslash((string) $_POST['popup_title'])) : ((string) ($cur['popup_title'] ?? 'Pengumuman Resmi')),
                'popup_body'               => isset($_POST['popup_body']) ? sanitize_textarea_field(wp_unslash((string) $_POST['popup_body'])) : ((string) ($cur['popup_body'] ?? '')),
                'popup_image_url'          => isset($_POST['popup_image_url']) ? esc_url_raw(wp_unslash((string) $_POST['popup_image_url'])) : ((string) ($cur['popup_image_url'] ?? '')),
                'popup_cta_label'          => isset($_POST['popup_cta_label']) ? sanitize_text_field(wp_unslash((string) $_POST['popup_cta_label'])) : ((string) ($cur['popup_cta_label'] ?? 'Selengkapnya')),
                'popup_cta_url'            => isset($_POST['popup_cta_url']) ? esc_url_raw(wp_unslash((string) $_POST['popup_cta_url'])) : ((string) ($cur['popup_cta_url'] ?? '')),
                'popup_frequency'          => $popupFreq,
                'popup_scope'              => $popupScope,
                'emergency_notice'         => sanitize_text_field(wp_unslash((string) ($_POST['emergency_notice'] ?? ''))),
                'emergency_notice_url'     => esc_url_raw(wp_unslash((string) ($_POST['emergency_notice_url'] ?? ''))),
                'siwas_url'                => esc_url_raw(wp_unslash((string) ($_POST['siwas_url'] ?? ($cur['siwas_url'] ?? '')))),
                'lapor_url'                => esc_url_raw(wp_unslash((string) ($_POST['lapor_url'] ?? ($cur['lapor_url'] ?? '')))),
                'zi_area_1_url'            => esc_url_raw(wp_unslash((string) ($_POST['zi_area_1_url'] ?? ''))),
                'zi_area_2_url'            => esc_url_raw(wp_unslash((string) ($_POST['zi_area_2_url'] ?? ''))),
                'zi_area_3_url'            => esc_url_raw(wp_unslash((string) ($_POST['zi_area_3_url'] ?? ''))),
                'zi_area_4_url'            => esc_url_raw(wp_unslash((string) ($_POST['zi_area_4_url'] ?? ''))),
                'zi_area_5_url'            => esc_url_raw(wp_unslash((string) ($_POST['zi_area_5_url'] ?? ''))),
                'zi_area_6_url'            => esc_url_raw(wp_unslash((string) ($_POST['zi_area_6_url'] ?? ''))),
            ));
            if (!empty($_POST['generate_hmac'])) {
                $new['hmac_secret'] = bin2hex(random_bytes(32));
            }
            // Simpan juga pengaturan Isi & Tautan Footer bila dikirim bersama form Identitas Satker
            $footerWarn = '';
            if (isset($_POST['footer_columns']) && is_array($_POST['footer_columns'])) {
                $submittedCols = wp_unslash((array) $_POST['footer_columns']);
                $fColumns      = pa_sinova_footer_columns($cur);
                foreach ($fColumns as $fKey => &$fCol) {
                    $fIn = $submittedCols[$fKey] ?? null;
                    if (!is_array($fIn)) {
                        continue;
                    }
                    $fCol['title'] = sanitize_text_field((string) ($fIn['title'] ?? ''));
                    $fCol['links'] = array();
                    foreach ((array) ($fIn['label'] ?? array()) as $fIdx => $fLbl) {
                        $fLbl    = sanitize_text_field((string) $fLbl);
                        $fRawUrl = trim((string) ($fIn['url'][$fIdx] ?? ''));
                        if ($fLbl === '' && $fRawUrl === '') {
                            continue;
                        }
                        if ($fRawUrl !== '' && !preg_match('#^(?:https?://|/(?!/))#i', $fRawUrl) && preg_match('#^[a-z0-9.-]+\.[a-z]{2,}(?:/|$)#i', $fRawUrl)) {
                            $fRawUrl = 'https://' . $fRawUrl;
                        }
                        $fValid = preg_match('#^(?:https?://|/(?!/))#i', $fRawUrl);
                        $fUrl   = $fValid ? esc_url_raw($fRawUrl, array('http', 'https')) : '';
                        if ($fLbl === '' || $fUrl === '') {
                            $footerWarn = ' Sebagian tautan footer dilewati karena label atau URL belum lengkap.';
                            continue;
                        }
                        $fCol['links'][] = array($fLbl, $fUrl);
                    }
                }
                unset($fCol);
                unset($new['footer_columns']);
                $defBase = $new;
                unset($defBase['footer_columns']);
                $fDefaults = pa_sinova_footer_columns($defBase);
                foreach ($fColumns as $fKey => $fCol) {
                    foreach ($fCol as $fField => $fVal) {
                        if ($fVal !== $fDefaults[$fKey][$fField]) {
                            $new['footer_columns'][$fKey][$fField] = $fVal;
                        }
                    }
                }
            }
            if (isset($_POST['footer_labels']) && is_array($_POST['footer_labels'])) {
                $fLabelsIn = wp_unslash((array) $_POST['footer_labels']);
                $curFLbl   = pa_sinova_footer_labels($cur);
                $new['footer_labels'] = array_replace($curFLbl, array_map('sanitize_text_field', array_intersect_key($fLabelsIn, $curFLbl)));
            }
            update_option('pa_sinova_starter_settings', $new, false);
            if (isset($_POST['preserve_existing_design'])) {
                update_option('pa_sinova_adoption_autochecked', 'manual', false);
            }
            $heroSlidesDirty = !empty($_POST['hero_slides_dirty']);
            $heroSlidesReset = !empty($_POST['hero_slides_reset']);
            if (($new['services_style'] ?? 'cards') !== ($cur['services_style'] ?? 'cards') || ($new['schedule_style'] ?? 'classic') !== ($cur['schedule_style'] ?? 'classic') || $heroSlidesDirty || $heroSlidesReset) {
                $curBlks = function_exists('pa_sinova_get_home_blocks') ? pa_sinova_get_home_blocks() : get_option('pa_sinova_home_blocks', array());
                if (is_array($curBlks) && !empty($curBlks)) {
                    $blksChanged = false;
                    foreach ($curBlks as &$cb) {
                        if (!is_array($cb)) {
                            continue;
                        }
                        if (($cb['type'] ?? '') === 'services' && ($new['services_style'] ?? 'cards') !== ($cur['services_style'] ?? 'cards')) {
                            if (!isset($cb['config']) || !is_array($cb['config'])) {
                                $cb['config'] = array();
                            }
                            $cb['config']['services_style'] = (string) $new['services_style'];
                            $blksChanged = true;
                        } elseif (($cb['type'] ?? '') === 'schedule' && ($new['schedule_style'] ?? 'classic') !== ($cur['schedule_style'] ?? 'classic')) {
                            if (!isset($cb['config']) || !is_array($cb['config'])) {
                                $cb['config'] = array();
                            }
                            $cb['config']['schedule_style'] = (string) $new['schedule_style'];
                            $blksChanged = true;
                        } elseif (($cb['type'] ?? '') === 'hero_slider' && ($heroSlidesDirty || $heroSlidesReset)) {
                            if (!isset($cb['config']) || !is_array($cb['config'])) {
                                $cb['config'] = array();
                            }
                            if ($heroSlidesReset) {
                                unset($cb['config']['slides']);
                                $blksChanged = true;
                            } elseif ($heroSlidesDirty) {
                                $rawSlides = (isset($_POST['hero_slides']) && is_array($_POST['hero_slides']))
                                    ? wp_unslash((array) $_POST['hero_slides'])
                                    : array();
                                $newSlides = array();
                                foreach ($rawSlides as $slIn) {
                                    if (!is_array($slIn)) {
                                        continue;
                                    }
                                    $sImg  = esc_url_raw(trim((string) ($slIn['image_url'] ?? '')), array('http', 'https'));
                                    $sKick = sanitize_text_field((string) ($slIn['kicker'] ?? ''));
                                    $sTitl = sanitize_text_field((string) ($slIn['title'] ?? ''));
                                    $sSub  = sanitize_text_field((string) ($slIn['subtitle'] ?? ''));
                                    $sCta  = sanitize_text_field((string) ($slIn['cta_label'] ?? ''));
                                    $sLink = function_exists('pa_sinova_sanitize_hero_slide_link')
                                        ? pa_sinova_sanitize_hero_slide_link((string) ($slIn['link_url'] ?? ''))
                                        : esc_url_raw((string) ($slIn['link_url'] ?? ''), array('http', 'https'));
                                    if ($sImg === '' && $sKick === '' && $sTitl === '' && $sSub === '') {
                                        continue;
                                    }
                                    $newSlides[] = array(
                                        'image_url' => $sImg,
                                        'kicker'    => $sKick,
                                        'title'     => $sTitl,
                                        'subtitle'  => $sSub,
                                        'cta_label' => $sCta,
                                        'link_url'  => $sLink,
                                    );
                                }
                                if (!empty($newSlides)) {
                                    $cb['config']['slides'] = $newSlides;
                                } else {
                                    unset($cb['config']['slides']);
                                }
                                $blksChanged = true;
                            }
                        }
                    }
                    unset($cb);
                    if ($blksChanged) {
                        $sanitizedBlks = function_exists('pa_sinova_sanitize_home_blocks') ? pa_sinova_sanitize_home_blocks($curBlks) : $curBlks;
                        update_option('pa_sinova_home_blocks', $sanitizedBlks, false);
                    }
                }
            }
            if (($new['direktori_url'] ?? '') !== ($cur['direktori_url'] ?? '') || ($new['dirput_rss_url'] ?? '') !== ($cur['dirput_rss_url'] ?? '')) {
                delete_option('pa_dirput_feed_cache');
            }
            if (($new['sipp_url'] ?? '') !== ($cur['sipp_url'] ?? '')) {
                delete_transient('pa_sipp_web_sync_fresh');
                delete_option('pa_sipp_web_sync_status');
                if (function_exists('pa_portal_maybe_schedule_sipp_web_sync')) {
                    pa_portal_maybe_schedule_sipp_web_sync();
                }
            }
            if (($new['rss_ma_url'] ?? '') !== ($cur['rss_ma_url'] ?? '')
                || ($new['rss_badilag_url'] ?? '') !== ($cur['rss_badilag_url'] ?? '')
                || ($new['rss_pta_url'] ?? '') !== ($cur['rss_pta_url'] ?? '')
                || ($new['enable_pta_announcements'] ?? '1') !== ($cur['enable_pta_announcements'] ?? '1')) {
                delete_option('pa_official_feeds_cache');
                delete_transient('pa_official_feeds_fresh_v2');
            }
            $ghaibMenuDelNote = '';
            if (($new['enable_panggilan_ghaib'] ?? '1') === '0' && !empty($_POST['remove_ghaib_menu_item']) && function_exists('wp_get_nav_menu_items')) {
                $pMenuObj = function_exists('pa_sinova_mm_get_primary_menu') ? pa_sinova_mm_get_primary_menu() : null;
                $delMenus = $pMenuObj instanceof WP_Term ? array($pMenuObj) : (function_exists('wp_get_nav_menus') ? (array) wp_get_nav_menus() : array());
                $delCnt   = 0;
                foreach ($delMenus as $dm) {
                    if (!$dm instanceof WP_Term) {
                        continue;
                    }
                    $mItems = wp_get_nav_menu_items($dm->term_id);
                    if (!is_array($mItems)) {
                        continue;
                    }
                    foreach ($mItems as $mi) {
                        $mUrl  = strtolower((string) ($mi->url ?? ''));
                        $mSlug = (($mi->object ?? '') === 'page' && !empty($mi->object_id)) ? strtolower((string) get_post_field('post_name', (int) $mi->object_id)) : '';
                        if ($mSlug === 'panggilan-ghaib' || strpos($mUrl, '/panggilan-ghaib') !== false) {
                            if (wp_delete_post((int) $mi->ID, true)) {
                                $delCnt++;
                            }
                        }
                    }
                }
                if ($delCnt > 0) {
                    $ghaibMenuDelNote = sprintf(' (%d item menu Panggilan Ghaib dihapus dari Menu Utama).', $delCnt);
                }
            }
            $GLOBALS['pa_sinova_settings_memo'] = null;
            $socialChanged = (
                ($new['social_feed_enabled'] ?? '0') !== ($cur['social_feed_enabled'] ?? '0')
                || ($new['social_feed_ig_rss'] ?? '') !== ($cur['social_feed_ig_rss'] ?? '')
                || ($new['social_feed_yt_channel'] ?? '') !== ($cur['social_feed_yt_channel'] ?? '')
                || ($new['social_feed_tt_rss'] ?? '') !== ($cur['social_feed_tt_rss'] ?? '')
                || ($new['social_feed_fb_rss'] ?? '') !== ($cur['social_feed_fb_rss'] ?? '')
                || ($new['social_feed_x_rss'] ?? '') !== ($cur['social_feed_x_rss'] ?? '')
                || ($new['social_feed_manual_items'] ?? '') !== ($cur['social_feed_manual_items'] ?? '')
            );
            $curSfCache     = get_option('pa_sinova_social_feed_cache_v1', array());
            $sfCacheEmpty   = empty($curSfCache['items']);
            $socialSyncNote = '';
            if ($socialChanged || (($new['social_feed_enabled'] ?? '0') === '1' && $hasSocialNow && $sfCacheEmpty)) {
                delete_transient('pa_sinova_cron_checked_v31');
                if (function_exists('pa_portal_maybe_schedule_social_feed')) {
                    pa_portal_maybe_schedule_social_feed();
                }
                if (($new['social_feed_enabled'] ?? '0') === '1' && $hasSocialNow && function_exists('pa_portal_refresh_social_feeds')) {
                    $sfRes = pa_portal_refresh_social_feeds(true);
                    $sfCnt = count((array) ($sfRes['items'] ?? array()));
                    $socialSyncNote = sprintf(' Feed Medsos otomatis disinkronkan (%d konten).', $sfCnt);
                    if (!empty($sfRes['errors'])) {
                        $socialSyncNote .= ' Catatan feed: ' . esc_html((string) reset($sfRes['errors'])) . '.';
                    }
                } elseif (!$hasSocialNow) {
                    update_option('pa_sinova_social_feed_cache_v1', array('items' => array(), 'updated_at' => time(), 'errors' => array()), false);
                    delete_transient('pa_sinova_social_feed_fresh');
                }
            }
            pa_sinova_sync_direktori_putusan_page((string) ($new['direktori_url'] ?? ''));
            pa_sinova_purge_html_cache_files();
            $notice = 'Pengaturan Satker berhasil disimpan.' . $footerWarn . $socialSyncNote . $ghaibMenuDelNote;
            if ($rssMaCheck['warn'] || $rssBadCheck['warn'] || $rssPtaCheck['warn'] || $rssDirCheck['warn']) {
                $notice .= ' Catatan: URL RSS non-HTTPS atau di luar domain resmi (.go.id) ditolak dan dikembalikan ke URL aman sebelumnya.';
            }
            if ($sippSlideWarn) {
                $notice .= ' Catatan: URL Slide Jadwal Sidang SIPP wajib memakai protokol HTTPS dengan domain valid.';
            }
        } elseif ($action === 'reset_footer_links' && $requireAdmin()) {
            $activeTab = 'settings';
            $stored    = (array) get_option('pa_sinova_starter_settings', array());
            unset($stored['footer_columns'], $stored['footer_labels']);
            update_option('pa_sinova_starter_settings', $stored, false);
            pa_sinova_purge_html_cache_files();
            $notice = 'Tautan &amp; label Footer dikembalikan ke susunan standar resmi PA SINOVA.';
        } elseif ($action === 'save_footer' && $requireAdmin()) {
            $activeTab = 'settings';
            $cur = pa_sinova_get_settings();
            $submitted = wp_unslash((array) ($_POST['footer_columns'] ?? array()));
            $columns = pa_sinova_footer_columns($cur);
            $labels = wp_unslash((array) ($_POST['footer_labels'] ?? array()));
            foreach ($columns as $key => &$column) {
                $input = $submitted[$key] ?? null;
                if (!is_array($input)) {
                    continue;
                }
                $column['title'] = sanitize_text_field((string) ($input['title'] ?? ''));
                $column['links'] = array();
                foreach ((array) ($input['label'] ?? array()) as $index => $label) {
                    $label = sanitize_text_field((string) $label);
                    $rawUrl = trim((string) ($input['url'][$index] ?? ''));
                    if ($label === '' && $rawUrl === '') {
                        continue;
                    }
                    $validScheme = preg_match('#^(?:https?://|/(?!/))#i', $rawUrl);
                    $url = $validScheme ? esc_url_raw($rawUrl, array('http', 'https')) : '';
                    if ($label === '' || $url === '') {
                        $notice = 'Gagal: isi kedua kolom untuk setiap tautan. Pakai alamat web lengkap atau jalur seperti /berita/.';
                        break 2;
                    }
                    $column['links'][] = array($label, $url);
                }
            }
            unset($column);
            if ($notice === '') {
                $stored = (array) get_option('pa_sinova_starter_settings', array());
                unset($stored['footer_columns'], $cur['footer_columns']);
                $defaults = pa_sinova_footer_columns($cur);
                foreach ($columns as $key => $column) {
                    foreach ($column as $field => $value) {
                        if ($value !== $defaults[$key][$field]) {
                            $stored['footer_columns'][$key][$field] = $value;
                        }
                    }
                }
                $currentLabels = pa_sinova_footer_labels($cur);
                $stored['footer_labels'] = array_replace($currentLabels, array_map('sanitize_text_field', array_intersect_key($labels, $currentLabels)));
                update_option('pa_sinova_starter_settings', $stored, false);
                pa_sinova_purge_html_cache_files();
                $notice = 'Teks dan tautan footer berhasil disimpan.';
            }
        } elseif ($action === 'save_advanced' && $requireAdmin()) {
            $activeTab = 'advanced';
            $cur       = pa_sinova_get_settings();
            $cspMode   = sanitize_key((string) ($_POST['csp_mode'] ?? ($cur['csp_mode'] ?? 'strict')));
            if (!in_array($cspMode, array('strict', 'compat', 'off'), true)) {
                $cspMode = 'strict';
            }
            $slugCheck = pa_sinova_sanitize_login_slug(wp_unslash((string) ($_POST['custom_login_slug'] ?? ($cur['custom_login_slug'] ?? ''))));
            $origins = (array) ($cur['iframe_origins'] ?? array());
            $invalidOrigin = false;
            if (isset($_POST['iframe_origins'])) {
                $origins = array();
                $urls = preg_split('/\R/', trim(wp_unslash((string) $_POST['iframe_origins'])), -1, PREG_SPLIT_NO_EMPTY);
                foreach ($urls as $url) {
                    $embed = pa_sinova_sanitize_https_embed_url($url);
                    if (!$embed['valid'] || $embed['origin'] === '') {
                        $invalidOrigin = true;
                        break;
                    }
                    $origins[] = $embed['origin'];
                }
            }
            if (!$slugCheck['valid']) {
                $notice = 'Gagal: ' . $slugCheck['error'];
            } elseif ($invalidOrigin) {
                $notice = 'Gagal: Isi satu alamat HTTPS yang valid per baris pada Domain Iframe Tambahan.';
            } else {
                $genKey    = !empty($_POST['generate_hmac']);
                $secret    = $genKey ? bin2hex(random_bytes(32)) : trim(sanitize_text_field(wp_unslash((string) ($_POST['hmac_secret'] ?? ($cur['hmac_secret'] ?? '')))));
                $tsClear   = !empty($_POST['turnstile_clear']);
                $tsSiteIn  = isset($_POST['turnstile_site_key']) ? trim(sanitize_text_field(wp_unslash((string) $_POST['turnstile_site_key']))) : '';
                $tsSecIn   = isset($_POST['turnstile_secret_key']) ? trim(sanitize_text_field(wp_unslash((string) $_POST['turnstile_secret_key']))) : '';
                $curTsSec  = trim((string) ($cur['turnstile_secret_key'] ?? ''));
                $tsValidFn = function_exists('pa_starter_is_valid_turnstile_key') ? 'pa_starter_is_valid_turnstile_key' : static function (string $k): bool {
                    return (bool) preg_match('/^[0-3]x[A-Za-z0-9_-]{18,128}$/', trim($k));
                };
                $tsErr     = '';
                $tsSite    = '';
                $tsSecret  = '';
                if ($tsClear || ($tsSiteIn === '' && $tsSecIn === '')) {
                    $tsSite   = '';
                    $tsSecret = '';
                } else {
                    $tsSite   = $tsSiteIn;
                    $tsSecret = ($tsSecIn !== '') ? $tsSecIn : ($tsValidFn($curTsSec) ? $curTsSec : '');
                    if ($tsSite === '' || $tsSecret === '') {
                        $tsErr = 'Gagal: Turnstile Site Key dan Secret Key harus diisi keduanya (atau centang "Kosongkan & Nonaktifkan Cloudflare Turnstile").';
                    } elseif (!$tsValidFn($tsSite) || !$tsValidFn($tsSecret)) {
                        $tsErr = 'Gagal: Format Cloudflare Turnstile Site Key / Secret Key tidak valid (harus berawalan 0x4... minimal 20 karakter). Pastikan kolom tidak terisi otomatis oleh password manager browser.';
                    } elseif (hash_equals($tsSite, $tsSecret)) {
                        $tsErr = 'Gagal: Turnstile Site Key dan Secret Key tidak boleh bernilai sama.';
                    }
                }
                if ($tsErr !== '') {
                    $notice = $tsErr;
                } else {
                    $rvRaw = trim((string) wp_unslash((string) ($_POST['responsivevoice_api_key'] ?? ($cur['responsivevoice_api_key'] ?? ''))));
                    $rvKey = function_exists('pa_sinova_extract_responsivevoice_key')
                        ? pa_sinova_extract_responsivevoice_key($rvRaw)
                        : trim(sanitize_text_field($rvRaw));
                    $rvNote = '';
                    if ($rvRaw !== '' && $rvKey !== '' && $rvRaw !== $rvKey) {
                        $rvNote = ' API Key ResponsiveVoice otomatis diekstrak menjadi kode kunci (' . $rvKey . ').';
                    } elseif ($rvRaw !== '' && $rvKey === '') {
                        $rvNote = ' Catatan: Format ResponsiveVoice API Key tidak dikenali dan dikosongkan.';
                    }
                    $rawS  = get_option('pa_sinova_starter_settings', array());
                    if (!is_array($rawS)) {
                        $rawS = array();
                    }
                    $new = array_merge($rawS, array(
                        'csp_mode'                => $cspMode,
                        'iframe_origins'          => array_values(array_unique($origins)),
                        'hmac_secret'             => $secret,
                        'turnstile_site_key'      => $tsSite,
                        'turnstile_secret_key'    => $tsSecret,
                        'custom_login_slug'       => $slugCheck['slug'],
                        'responsivevoice_api_key' => $rvKey,
                    ));
                    update_option('pa_sinova_starter_settings', $new, false);
            if (isset($_POST['preserve_existing_design'])) {
                update_option('pa_sinova_adoption_autochecked', 'manual', false);
            }
                    $GLOBALS['pa_sinova_settings_memo'] = null;
                    pa_sinova_purge_html_cache_files();
                    $notice = 'Pengaturan Lanjutan IT (Mode CSP, Kunci HMAC API, Cloudflare Turnstile & URL Login Kustom) berhasil disimpan.'
                        . ($genKey ? ' Kunci HMAC baru berhasil digenerate!' : '')
                        . ($tsClear ? ' Cloudflare Turnstile dinonaktifkan (kembali ke CAPTCHA offline).' : '')
                        . $rvNote;
                }
            }
        } elseif ($action === 'save_home_layout' && $requireAdmin()) {
            $activeTab = 'homepage';
            $cur       = pa_sinova_get_settings();
            $rawS      = get_option('pa_sinova_starter_settings', array());
            if (!is_array($rawS)) {
                $rawS = array();
            }
            $pos       = sanitize_key((string) ($_POST['home_schedule_position'] ?? 'after_hero'));
            if (!in_array($pos, array('after_hero', 'after_services', 'after_welcome', 'hidden'), true)) {
                $pos = 'after_hero';
            }
            $defTab = sanitize_key((string) ($_POST['home_schedule_default_tab'] ?? 'auto'));
            if (!in_array($defTab, array('auto', 'agenda', 'sipp'), true)) {
                $defTab = 'auto';
            }
            $sippSlideChk  = pa_sinova_sanitize_https_embed_url(wp_unslash((string) ($_POST['sipp_slide_url'] ?? '')));
            $sippSlideWarn = !$sippSlideChk['valid'];
            $sippSlideSave = $sippSlideChk['valid'] ? $sippSlideChk['url'] : (string) ($cur['sipp_slide_url'] ?? '');

            $updated = array_merge($rawS, array(
                'sipp_slide_url'            => $sippSlideSave,
                'home_schedule_position'    => $pos,
                'home_schedule_default_tab' => $defTab,
                'home_show_ticker'          => !empty($_POST['home_show_ticker']) ? '1' : '0',
                'home_ticker_text'          => sanitize_text_field(wp_unslash((string) ($_POST['home_ticker_text'] ?? $cur['home_ticker_text']))),
                'home_hero_kicker'          => sanitize_text_field(wp_unslash((string) ($_POST['home_hero_kicker'] ?? $cur['home_hero_kicker']))),
                'home_hero_title'           => sanitize_text_field(wp_unslash((string) ($_POST['home_hero_title'] ?? $cur['home_hero_title']))),
                'home_hero_lead'            => sanitize_textarea_field(wp_unslash((string) ($_POST['home_hero_lead'] ?? $cur['home_hero_lead']))),
                'home_show_services'        => !empty($_POST['home_show_services']) ? '1' : '0',
                'home_show_welcome'         => !empty($_POST['home_show_welcome']) ? '1' : '0',
                'home_show_zi'              => !empty($_POST['home_show_zi']) ? '1' : '0',
                'home_show_news'            => !empty($_POST['home_show_news']) ? '1' : '0',
                'home_show_announcements'   => !empty($_POST['home_show_announcements']) ? '1' : '0',
                'home_show_survey'          => !empty($_POST['home_show_survey']) ? '1' : '0',
                'home_survey_period'        => sanitize_text_field(wp_unslash((string) ($_POST['home_survey_period'] ?? $cur['home_survey_period']))),
                'home_survey_grade'         => sanitize_text_field(wp_unslash((string) ($_POST['home_survey_grade'] ?? $cur['home_survey_grade']))),
                'home_survey_skm'           => sanitize_text_field(wp_unslash((string) ($_POST['home_survey_skm'] ?? $cur['home_survey_skm']))),
                'home_survey_spak'          => sanitize_text_field(wp_unslash((string) ($_POST['home_survey_spak'] ?? $cur['home_survey_spak']))),
                'home_survey_spkp'          => sanitize_text_field(wp_unslash((string) ($_POST['home_survey_spkp'] ?? $cur['home_survey_spkp']))),
            ));
            update_option('pa_sinova_starter_settings', $updated, false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
            pa_sinova_purge_html_cache_files();
            if (((string) ($cur['social_feed_enabled'] ?? '0')) === '1' && function_exists('pa_portal_refresh_social_feeds')) {
                pa_portal_refresh_social_feeds(true);
            }
            $notice = 'Desain & tata letak Beranda berhasil disimpan (cache HTML otomatis disegarkan).';
            if ($sippSlideWarn) {
                $notice .= ' Catatan: URL Slide Jadwal Sidang SIPP wajib HTTPS dengan domain valid.';
            }
        } elseif ($action === 'save_home_grid' && $requireAdmin()) {
            $activeTab = 'homepage';
            $rawJson   = wp_unslash((string) ($_POST['pa_home_blocks_json'] ?? ''));
            $decoded   = json_decode($rawJson, true);
            if (!is_array($decoded)) {
                $notice = 'Gagal: Format data tata letak grid tidak valid.';
            } else {
                if (function_exists('pa_sinova_record_theme_backup')) {
                    pa_sinova_record_theme_backup('Sebelum simpan Editor Grid');
                }
                $sanitized = pa_sinova_sanitize_home_blocks($decoded);
                update_option('pa_sinova_home_blocks', $sanitized, false);

                // Sinkronkan pengaturan Hero/Ticker/Survei/SIPP jika ikut dikirim dari modal/panel
                $rawS = get_option('pa_sinova_starter_settings', array());
                if (!is_array($rawS)) {
                    $rawS = array();
                }
                $patch = array('active_theme_preset' => 'custom');
                foreach (array('home_ticker_label', 'home_ticker_text', 'home_hero_kicker', 'home_hero_title', 'home_hero_lead', 'hero_photo_caption', 'home_survey_period', 'home_survey_grade', 'home_survey_skm', 'home_survey_spak', 'home_survey_spkp') as $hk) {
                    if (isset($_POST[$hk])) {
                        $patch[$hk] = ($hk === 'home_hero_lead' || $hk === 'home_ticker_text')
                            ? sanitize_textarea_field(wp_unslash((string) $_POST[$hk]))
                            : sanitize_text_field(wp_unslash((string) $_POST[$hk]));
                    }
                }
                if (isset($_POST['hero_layout'])) {
                    $rawHl = (string) wp_unslash($_POST['hero_layout']);
                    $patch['hero_layout'] = function_exists('pa_sinova_normalize_hero_layout') ? pa_sinova_normalize_hero_layout($rawHl) : sanitize_key($rawHl);
                }
                if (isset($_POST['hero_pattern'])) {
                    $hp = sanitize_key((string) wp_unslash($_POST['hero_pattern']));
                    $validHp = function_exists('pa_sinova_hero_pattern_catalog') ? array_keys(pa_sinova_hero_pattern_catalog()) : array('none', 'islamic', 'batik', 'songket');
                    if (in_array($hp, $validHp, true)) {
                        $patch['hero_pattern'] = $hp;
                    }
                }
                if (isset($_POST['hero_photo_url'])) {
                    $patch['hero_photo_url'] = esc_url_raw(wp_unslash((string) $_POST['hero_photo_url']));
                }
                if (isset($_POST['hero_overlay_opacity'])) {
                    $patch['hero_overlay_opacity'] = max(0, min(95, (int) $_POST['hero_overlay_opacity']));
                }
                if (isset($_POST['hero_overlay_color'])) {
                    $rawOvClr = trim(wp_unslash((string) $_POST['hero_overlay_color']));
                    $patch['hero_overlay_color'] = ($rawOvClr === '')
                        ? ''
                        : (function_exists('pa_sinova_sanitize_hex_color') ? pa_sinova_sanitize_hex_color($rawOvClr, '') : '');
                }
                if (isset($_POST['home_show_ticker'])) {
                    $patch['home_show_ticker'] = !empty($_POST['home_show_ticker']) ? '1' : '0';
                }
                if (isset($_POST['leader_display_mode'])) {
                    $lmIn = sanitize_key((string) wp_unslash($_POST['leader_display_mode']));
                    if (in_array($lmIn, array('single', 'coverflow_pimpinan', 'coverflow_pegawai'), true)) {
                        $patch['leader_display_mode'] = $lmIn;
                    }
                }
                if (isset($_POST['leader_coverflow_limit'])) {
                    $patch['leader_coverflow_limit'] = max(3, min(25, (int) $_POST['leader_coverflow_limit']));
                }
                if (isset($_POST['leader_coverflow_title'])) {
                    $patch['leader_coverflow_title'] = sanitize_text_field(wp_unslash((string) $_POST['leader_coverflow_title']));
                }
                if (isset($_POST['leader_coverflow_subtitle'])) {
                    $patch['leader_coverflow_subtitle'] = sanitize_text_field(wp_unslash((string) $_POST['leader_coverflow_subtitle']));
                }
                foreach ($sanitized as $sb) {
                    if ($sb['type'] === 'schedule' && !empty($sb['config']['embed_url'])) {
                        $patch['sipp_slide_url'] = (string) $sb['config']['embed_url'];
                    }
                    if ($sb['type'] === 'schedule' && !empty($sb['config']['schedule_style'])) {
                        $patch['schedule_style'] = in_array((string) $sb['config']['schedule_style'], array('classic', 'clean_feed'), true)
                            ? (string) $sb['config']['schedule_style']
                            : 'classic';
                    }
                    if ($sb['type'] === 'services' && !empty($sb['config']['services_style'])) {
                        $patch['services_style'] = (string) $sb['config']['services_style'];
                    }
                }
                if (!empty($patch)) {
                    update_option('pa_sinova_starter_settings', array_merge($rawS, $patch), false);
                    $GLOBALS['pa_sinova_settings_memo'] = null;
                }
                pa_sinova_purge_html_cache_files();
                $diagNow = pa_sinova_front_page_diagnostics();
                $notice  = sprintf('Tampilan Beranda 12 kolom berhasil disimpan (%d blok aktif/terdaftar, cache disegarkan).', count($sanitized));
                if (empty($diagNow['is_active'])) {
                    if (!empty($diagNow['elementor_override'])) {
                        $notice .= ' PERHATIAN: Halaman Beranda masih memakai Elementor sehingga perubahan belum muncul di situs publik — klik tombol "Nonaktifkan Elementor di Beranda & Aktifkan Beranda Dinamis (1-Klik)" di bawah.';
                    } elseif (($diagNow['show_on_front'] ?? '') !== 'page') {
                        $notice .= ' PERHATIAN: Pengaturan Membaca WordPress masih "Pos Terbaru" — klik tombol "Aktifkan Beranda Dinamis (1-Klik)" di bawah.';
                    } else {
                        $notice .= ' PERHATIAN: Halaman Beranda belum memakai [pa_sinova_beranda] — klik tombol "Aktifkan Beranda Dinamis (1-Klik)" di bawah.';
                    }
                }
            }
        } elseif ($action === 'apply_theme_preset' && $requireAdmin()) {
            $activeTab = 'homepage';
            $tKey      = sanitize_key((string) ($_POST['theme_preset'] ?? 'baham'));
            $resT      = function_exists('pa_sinova_apply_theme_preset') ? pa_sinova_apply_theme_preset($tKey) : array('ok' => false, 'message' => 'Fungsi preset tidak tersedia.');
            $notice    = (string) ($resT['message'] ?? '');
        } elseif ($action === 'save_custom_theme_profile' && $requireAdmin()) {
            $activeTab = 'homepage';
            $pLabel    = sanitize_text_field(wp_unslash((string) ($_POST['custom_profile_label'] ?? '')));
            if ($pLabel === '') {
                $pLabel = 'Profil Kustom ' . pa_sinova_satker_name();
            }
            $snap = function_exists('pa_sinova_capture_custom_theme_snapshot') ? pa_sinova_capture_custom_theme_snapshot($pLabel) : array();
            $rawS = get_option('pa_sinova_starter_settings', array());
            if (!is_array($rawS)) {
                $rawS = array();
            }
            update_option('pa_sinova_starter_settings', array_merge($rawS, array('active_theme_preset' => 'custom')), false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
            $notice = !empty($snap['blocks'])
                ? sprintf('Profil Kustom "%s" (%d blok & gaya visual) tersimpan permanen — aman saat upgrade versi.', (string) $snap['label'], count($snap['blocks']))
                : 'Gagal: Profil Kustom gagal disimpan.';
        } elseif ($action === 'import_custom_theme_profile' && $requireAdmin()) {
            $activeTab = 'homepage';
            $rawImp    = '';
            if (!empty($_FILES['theme_profile_file']['tmp_name']) && is_uploaded_file((string) $_FILES['theme_profile_file']['tmp_name'])) {
                if ((int) ($_FILES['theme_profile_file']['size'] ?? 0) <= 262144) {
                    $rawImp = (string) file_get_contents((string) $_FILES['theme_profile_file']['tmp_name']);
                }
            }
            if ($rawImp === '' && isset($_POST['theme_profile_json'])) {
                $rawImp = wp_unslash((string) $_POST['theme_profile_json']);
            }
            $impData = json_decode(trim($rawImp), true);
            if (!is_array($impData) || empty($impData['blocks']) || !is_array($impData['blocks'])) {
                $notice = 'Gagal: Format JSON Profil Kustom tidak valid atau tidak memuat blok beranda.';
            } else {
                $cleanVis = array();
                $vIn      = isset($impData['visual']) && is_array($impData['visual']) ? $impData['visual'] : array();
                $vKeys    = function_exists('pa_sinova_theme_visual_keys') ? pa_sinova_theme_visual_keys() : array('navbar_style', 'accent_palette', 'hero_layout', 'hero_pattern', 'services_style', 'leader_display_mode', 'home_scroll_fx', 'logo_bg_style');
                foreach ($vKeys as $vk) {
                    if (array_key_exists($vk, $vIn) && ($vIn[$vk] !== '' || $vk === 'hero_overlay_color' || $vk === 'hero_overlay_opacity')) {
                        $cleanVis[$vk] = function_exists('pa_sinova_sanitize_visual_setting_value')
                            ? pa_sinova_sanitize_visual_setting_value($vk, $vIn[$vk])
                            : (($vk === 'hero_layout' && function_exists('pa_sinova_normalize_hero_layout'))
                                ? pa_sinova_normalize_hero_layout((string) $vIn[$vk])
                                : sanitize_key((string) $vIn[$vk]));
                    }
                }
                $cleanSnap = array(
                    'schema_version' => 1,
                    'label'          => sanitize_text_field((string) ($impData['label'] ?? 'Profil Kustom Impor')) ?: 'Profil Kustom Impor',
                    'saved_at'       => function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d/m/Y H:i') : (wp_date('d/m/Y H:i') . ' WIB'),
                    'saved_ver'      => defined('PA_SINOVA_STARTER_VERSION') ? PA_SINOVA_STARTER_VERSION : '3.1',
                    'visual'         => $cleanVis,
                    'blocks'         => pa_sinova_sanitize_home_blocks($impData['blocks']),
                );
                update_option('pa_sinova_custom_theme_snapshot', $cleanSnap, false);
                $resImp = !empty($_POST['apply_after_import']) && function_exists('pa_sinova_apply_theme_preset')
                    ? pa_sinova_apply_theme_preset('custom')
                    : array('ok' => true, 'message' => sprintf('Profil Kustom "%s" berhasil diimpor (%d blok) & siap diterapkan kapan saja.', $cleanSnap['label'], count($cleanSnap['blocks'])));
                $notice = (string) ($resImp['message'] ?? 'Profil Kustom diimpor.');
            }
        } elseif ($action === 'save_home_quick_styles' && $requireAdmin()) {
            $activeTab = 'homepage';
            $cur       = pa_sinova_get_settings();
            $rawS      = get_option('pa_sinova_starter_settings', array());
            if (!is_array($rawS)) {
                $rawS = array();
            }
            $navIn    = sanitize_key((string) ($_POST['navbar_style'] ?? ($cur['navbar_style'] ?? 'classic')));
            $hdrTopIn = sanitize_key((string) ($_POST['header_top_style'] ?? ($cur['header_top_style'] ?? 'emerald')));
            $palIn    = sanitize_key((string) ($_POST['accent_palette'] ?? ($cur['accent_palette'] ?? 'gold')));
            $heroIn   = function_exists('pa_sinova_normalize_hero_layout') ? pa_sinova_normalize_hero_layout((string) ($_POST['hero_layout'] ?? ($cur['hero_layout'] ?? 'split'))) : 'split';
            $patIn    = sanitize_key((string) ($_POST['hero_pattern'] ?? ($cur['hero_pattern'] ?? 'islamic')));
            $svcIn    = sanitize_key((string) ($_POST['services_style'] ?? ($cur['services_style'] ?? 'cards')));
            $schIn    = sanitize_key((string) ($_POST['schedule_style'] ?? ($cur['schedule_style'] ?? 'classic')));
            $ldrIn    = sanitize_key((string) ($_POST['leader_display_mode'] ?? ($cur['leader_display_mode'] ?? 'single')));
            $fxIn     = sanitize_key((string) ($_POST['home_scroll_fx'] ?? ($cur['home_scroll_fx'] ?? 'subtle')));
            $validPat = function_exists('pa_sinova_hero_pattern_catalog') ? array_keys(pa_sinova_hero_pattern_catalog()) : array('none', 'islamic');
            $validSvc = function_exists('pa_sinova_services_style_catalog') ? array_keys(pa_sinova_services_style_catalog()) : array('cards');
            $patchQ = array(
                'navbar_style'        => in_array($navIn, array('classic', 'ma_centered', 'clean_flat'), true) ? $navIn : 'classic',
                'header_top_style'    => in_array($hdrTopIn, array('emerald', 'white_auto_dark'), true) ? $hdrTopIn : 'emerald',
                'accent_palette'      => in_array($palIn, array('gold', 'badilag_orange', 'emerald_silver'), true) ? $palIn : 'gold',
                'hero_layout'         => $heroIn,
                'hero_pattern'        => in_array($patIn, $validPat, true) ? $patIn : 'islamic',
                'services_style'      => in_array($svcIn, $validSvc, true) ? $svcIn : 'cards',
                'schedule_style'      => in_array($schIn, array('classic', 'clean_feed'), true) ? $schIn : 'classic',
                'leader_display_mode' => in_array($ldrIn, array('single', 'coverflow_pimpinan', 'coverflow_pegawai'), true) ? $ldrIn : 'single',
                'home_scroll_fx'      => in_array($fxIn, array('subtle', 'parallax', 'reveal', 'off'), true) ? $fxIn : 'subtle',
                'active_theme_preset' => 'custom',
            );
            if (function_exists('pa_sinova_record_theme_backup')) {
                pa_sinova_record_theme_backup('Sebelum ubah Alur Cepat Beranda');
            }
            update_option('pa_sinova_starter_settings', array_merge($rawS, $patchQ), false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
            $curBlks = pa_sinova_get_home_blocks();
            $changedB = false;
            foreach ($curBlks as &$cb) {
                if (is_array($cb) && ($cb['type'] ?? '') === 'services') {
                    if (!isset($cb['config']) || !is_array($cb['config'])) {
                        $cb['config'] = array();
                    }
                    $cb['config']['services_style'] = $patchQ['services_style'];
                    $changedB = true;
                } elseif (is_array($cb) && ($cb['type'] ?? '') === 'schedule') {
                    if (!isset($cb['config']) || !is_array($cb['config'])) {
                        $cb['config'] = array();
                    }
                    $cb['config']['schedule_style'] = $patchQ['schedule_style'];
                    $changedB = true;
                }
            }
            unset($cb);
            if ($changedB) {
                update_option('pa_sinova_home_blocks', $curBlks, false);
            }
            pa_sinova_purge_html_cache_files();
            $notice = 'Kombinasi tampilan (Header → Footer) berhasil disimpan.';
        } elseif ($action === 'apply_home_preset' && $requireAdmin()) {
            $activeTab = 'homepage';
            $presetKey = sanitize_key((string) ($_POST['home_preset'] ?? 'bento_v3'));
            $presets   = pa_sinova_home_layout_presets();
            if (!isset($presets[$presetKey])) {
                $notice = 'Gagal: Pilihan preset tata letak tidak dikenal.';
            } else {
                $prevBlocks = pa_sinova_get_home_blocks();
                if (function_exists('pa_sinova_record_theme_backup')) {
                    pa_sinova_record_theme_backup('Sebelum ganti tata letak ke ' . (string) $presets[$presetKey]['label']);
                } elseif (!empty($prevBlocks)) {
                    update_option('pa_sinova_home_blocks_backup', array(
                        'saved_at' => function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d/m/Y H:i') : (wp_date('d/m/Y H:i') . ' WIB'),
                        'blocks'   => $prevBlocks,
                    ), false);
                }
                $nextBlocks = function_exists('pa_sinova_merge_satker_content_into_preset_blocks')
                    ? pa_sinova_merge_satker_content_into_preset_blocks($presets[$presetKey]['blocks'], $prevBlocks, $presetKey)
                    : pa_sinova_sanitize_home_blocks($presets[$presetKey]['blocks'], true);
                update_option('pa_sinova_home_blocks', $nextBlocks, false);
                pa_sinova_purge_html_cache_files();
                $notice = sprintf(
                    'Preset "%s" diterapkan (%d blok; slide Hero, embed SIPP & blok kustom satker dipertahankan). Susunan lama dicadangkan otomatis dan dapat dipulihkan 1-klik.',
                    $presets[$presetKey]['label'],
                    count($nextBlocks)
                );
            }
        } elseif ($action === 'restore_home_blocks_backup' && $requireAdmin()) {
            $activeTab = 'homepage';
            if (function_exists('pa_sinova_restore_theme_backup')) {
                $resBak = pa_sinova_restore_theme_backup(null);
                $notice = (string) ($resBak['message'] ?? 'Pemulihan selesai.');
            } else {
                $bak = get_option('pa_sinova_home_blocks_backup', array());
                if (!is_array($bak) || empty($bak['blocks']) || !is_array($bak['blocks'])) {
                    $notice = 'Gagal: Belum ada cadangan tata letak Beranda yang tersimpan.';
                } else {
                    $restored = pa_sinova_sanitize_home_blocks($bak['blocks'], true);
                    update_option('pa_sinova_home_blocks', $restored, false);
                    pa_sinova_purge_html_cache_files();
                    $notice = sprintf('Tata letak Beranda sebelumnya (%s) berhasil dipulihkan!', (string) ($bak['saved_at'] ?? 'cadangan'));
                }
            }
        } elseif ($action === 'restore_theme_history_item' && $requireAdmin()) {
            $activeTab = 'homepage';
            $histId    = sanitize_text_field(wp_unslash((string) ($_POST['history_id'] ?? '')));
            if ($histId !== '' && function_exists('pa_sinova_restore_theme_backup')) {
                $resHist = pa_sinova_restore_theme_backup($histId);
                $notice  = (string) ($resHist['message'] ?? 'Pemulihan riwayat selesai.');
            } else {
                $notice = 'Gagal: Identitas entri riwayat tidak valid.';
            }
        } elseif ($action === 'reset_home_grid' && $requireAdmin()) {
            $activeTab = 'homepage';
            $prevBlocks = pa_sinova_get_home_blocks();
            if (function_exists('pa_sinova_record_theme_backup')) {
                pa_sinova_record_theme_backup('Sebelum Reset Standar');
            } elseif (!empty($prevBlocks)) {
                update_option('pa_sinova_home_blocks_backup', array(
                    'saved_at' => function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d/m/Y H:i') : (wp_date('d/m/Y H:i') . ' WIB'),
                    'blocks'   => $prevBlocks,
                ), false);
            }
            $presets = pa_sinova_home_layout_presets();
            $rawDef  = !empty($presets['bento_v3']['blocks']) ? $presets['bento_v3']['blocks'] : pa_sinova_default_home_blocks();
            $defBlocks = function_exists('pa_sinova_merge_satker_content_into_preset_blocks')
                ? pa_sinova_merge_satker_content_into_preset_blocks($rawDef, $prevBlocks, 'bento_v3')
                : pa_sinova_sanitize_home_blocks($rawDef, true);
            update_option('pa_sinova_home_blocks', $defBlocks, false);
            pa_sinova_purge_html_cache_files();
            $notice = 'Tata letak Beranda dikembalikan ke susunan rekomendasi v3.1 — Canopus (slide Hero, embed SIPP & blok kustom satker dipertahankan; susunan sebelumnya otomatis dicadangkan).';
        } elseif ($action === 'purge_html_cache' && current_user_can('pa_access_sinova_hub')) {
            pa_sinova_purge_html_cache_files();
            $notice = 'Cache HTML portal berhasil dibersihkan.';
        } elseif ($action === 'dismiss_update_banner' && $requireAdmin()) {
            $rbSaved = get_option('pa_sinova_last_update_backup', array());
            if (is_array($rbSaved) && !empty($rbSaved)) {
                $rbSaved['dismissed'] = true;
                update_option('pa_sinova_last_update_backup', $rbSaved, false);
            }
            $retTab = isset($_POST['return_tab']) ? sanitize_key((string) $_POST['return_tab']) : '';
            if ($retTab !== '' && in_array($retTab, $allowedTabs, true)) {
                $activeTab = $retTab;
            }
        } elseif ($action === 'rollback_github_update' && $requireAdmin()) {
            $activeTab = 'security';
            $rbRes     = pa_sinova_github_rollback_update();
            $notice    = (string) ($rbRes['message'] ?? 'Rollback selesai.');
        } elseif ($action === 'activate_dynamic_home' && $requireAdmin()) {
            $activeTab = 'homepage';
            $res       = pa_sinova_activate_dynamic_beranda();
            if (!empty($res['ok'])) {
                $backupNote = !empty($res['backup_saved']) ? ' Cadangan Beranda lama tetap tersimpan aman dan dapat dipulihkan kapan saja.' : '';
                $notice     = !empty($res['elementor_cleared'])
                    ? 'Beranda Dinamis [pa_sinova_beranda] berhasil diaktifkan & mode Elementor di halaman Beranda sudah dilepas (cadangan data Elementor tetap tersimpan aman).' . $backupNote . ' Perubahan grid kini langsung tampil di situs!'
                    : 'Beranda Dinamis [pa_sinova_beranda] berhasil diaktifkan!' . $backupNote . ' Seluruh tampilan Beranda kini dapat diatur langsung dari formulir di bawah tanpa edit HTML.';
            } else {
                $notice = 'Gagal: Tidak dapat memperbarui halaman Beranda.';
            }
        } elseif ($action === 'restore_previous_beranda' && $requireAdmin()) {
            $retTab    = isset($_POST['return_tab']) ? sanitize_key((string) $_POST['return_tab']) : '';
            $activeTab = ($retTab !== '' && in_array($retTab, $allowedTabs, true)) ? $retTab : 'homepage';
            $res       = function_exists('pa_sinova_restore_previous_beranda') ? pa_sinova_restore_previous_beranda() : array('ok' => false, 'message' => 'Fungsi pemulihan tidak tersedia.');
            $notice    = !empty($res['ok'])
                ? (string) ($res['message'] ?? 'Halaman Beranda lama berhasil dipulihkan.')
                : ('Gagal: ' . (string) ($res['message'] ?? 'Tidak dapat memulihkan Beranda lama.'));
        } elseif ($action === 'set_csp_compat_transition' && $requireAdmin()) {
            $retTab    = isset($_POST['return_tab']) ? sanitize_key((string) $_POST['return_tab']) : '';
            $activeTab = ($retTab !== '' && in_array($retTab, $allowedTabs, true)) ? $retTab : 'migration';
            $stored    = get_option('pa_sinova_starter_settings', array());
            if (!is_array($stored)) {
                $stored = array();
            }
            $stored['csp_mode'] = 'compat';
            update_option('pa_sinova_starter_settings', $stored, false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
            if (function_exists('pa_home_page_cache_mark_stale')) {
                pa_home_page_cache_mark_stale();
            }
            $notice = 'CSP Mode Compat diaktifkan untuk masa transisi plugin pihak ketiga / Elementor agar aset eksternal tetap berjalan tanpa error.';
        } elseif ($action === 'check_github_update' && $requireAdmin()) {
            $retTab    = isset($_POST['return_tab']) ? sanitize_key((string) $_POST['return_tab']) : '';
            $activeTab = ($retTab !== '' && in_array($retTab, $allowedTabs, true)) ? $retTab : 'security';
            $upd       = pa_sinova_github_check_update(true);
            if (empty($upd['ok'])) {
                $notice = 'Gagal: ' . (string) ($upd['error'] ?? 'Tidak dapat memeriksa pembaruan GitHub.');
            } elseif (!empty($upd['has_update'])) {
                $notice = sprintf('Tersedia pembaruan baru %s (terpasang: %s). Klik badge versi di kanan atas untuk Update 1-Klik dari GitHub (data satker tetap aman).', pa_sinova_format_version_label((string) $upd['latest']), pa_sinova_format_version_label((string) $upd['current']));
            } else {
                $notice = sprintf('PA SINOVA Starter Kit Anda sudah versi terbaru (%s).', pa_sinova_format_version_label((string) $upd['current']));
            }
        } elseif ($action === 'apply_github_update' && $requireAdmin()) {
            $retTab    = isset($_POST['return_tab']) ? sanitize_key((string) $_POST['return_tab']) : '';
            $activeTab = ($retTab !== '' && in_array($retTab, $allowedTabs, true)) ? $retTab : 'security';
            $updRes    = pa_sinova_github_apply_update();
            $notice    = (string) ($updRes['message'] ?? 'Pembaruan selesai.');
        } elseif ($action === 'fim_reset_baseline' && $requireAdmin()) {
            $activeTab = 'security';
            update_option('pa_starter_fim_baseline', array(
                'recorded_at' => gmdate('Y-m-d H:i:s') . ' UTC',
                'hashes'      => pa_starter_fim_current_hashes(),
            ), false);
            $notice = 'Baseline SHA-256 File Integrity Monitor (FIM) berhasil diperbarui sesuai berkas aktif saat ini.';
        } elseif ($action === 'run_seeder' && $requireAdmin()) {
            $activeTab = 'migration';
            $res = pa_sinova_run_starter_seeder();
            if (function_exists('pa_home_page_cache_mark_stale')) {
                pa_home_page_cache_mark_stale();
            }
            $notice = !empty($res['preserve_mode'])
                ? sprintf(
                    'Seeder aman selesai: %d halaman kurang dibuat (%d total halaman terpetakan). Tema, menu, & beranda lama tetap dipertahankan.',
                    $res['pages_created'],
                    $res['total_mapped']
                )
                : sprintf(
                    'Seeder selesai: %d halaman baru dibuat (%d total halaman terpetakan), %d item menu ditambahkan.',
                    $res['pages_created'],
                    $res['total_mapped'],
                    $res['menu_items']
                );
        } elseif ($action === 'rebuild_6menu' && $requireAdmin()) {
            $activeTab = 'migration';
            $hadSnap   = false;
            if (function_exists('pa_sinova_mm_get_primary_menu') && function_exists('pa_sinova_mm_export_snapshot')) {
                $curMenu = pa_sinova_mm_get_primary_menu();
                if ($curMenu instanceof WP_Term) {
                    $snap = pa_sinova_mm_export_snapshot((int) $curMenu->term_id);
                    if (!empty($snap['items'])) {
                        update_option('pa_sinova_menu_backup_v1', $snap, false);
                        $hadSnap = true;
                    }
                }
            }
            $res = pa_sinova_run_starter_seeder(null, true, true);
            if (function_exists('pa_home_page_cache_mark_stale')) {
                pa_home_page_cache_mark_stale();
            }
            $notice = sprintf(
                'Struktur 6 menu utama standar berhasil disusun ulang (%d item menu terbit, halaman Beranda & post eksisting tetap aman).%s',
                (int) ($res['menu_items'] ?? 0),
                $hadSnap ? ' Susunan menu sebelumnya otomatis dicadangkan — dapat dipulihkan dari Menu Manager.' : ''
            );
        } elseif ($action === 'refresh_rss' && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            if (function_exists('pa_portal_refresh_official_feeds')) {
                $feedData = pa_portal_refresh_official_feeds();
                $maCnt    = count((array) ($feedData['ma'] ?? array()));
                $bdCnt    = count((array) ($feedData['badilag'] ?? array()));
                $dpCnt    = 0;
                if (function_exists('pa_portal_refresh_dirput_feed')) {
                    $dpData = pa_portal_refresh_dirput_feed();
                    $dpCnt  = count((array) ($dpData['items'] ?? array()));
                }
                $notice   = "Sinkronisasi RSS resmi selesai: MA RI ({$maCnt} item), Ditjen Badilag ({$bdCnt} item), & Direktori Putusan ({$dpCnt} item).";
            } else {
                $notice = 'Gagal: Modul umpan RSS belum dimuat.';
            }
        } elseif ($action === 'sync_sipp_web' && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            if (isset($_POST['sipp_web_autosync_present'])) {
                $curCfg = pa_sinova_get_settings();
                $curCfg['sipp_web_autosync'] = !empty($_POST['sipp_web_autosync']) ? '1' : '0';
                update_option('pa_sinova_starter_settings', $curCfg, false);
                if (function_exists('pa_portal_maybe_schedule_sipp_web_sync')) {
                    pa_portal_maybe_schedule_sipp_web_sync();
                }
            }
            if (function_exists('pa_portal_sync_sipp_web_schedule')) {
                $syncRes = pa_portal_sync_sipp_web_schedule(true);
                $notice  = (string) ($syncRes['message'] ?? 'Sinkronisasi SIPP Web selesai.');
            } else {
                $notice = 'Gagal: Modul Auto-Sync SIPP Web belum dimuat.';
            }
        } elseif ($action === 'save_sipp_autosync' && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            $curCfg    = pa_sinova_get_settings();
            $enabled   = !empty($_POST['sipp_web_autosync']) ? '1' : '0';
            $curCfg['sipp_web_autosync'] = $enabled;
            update_option('pa_sinova_starter_settings', $curCfg, false);
            if (function_exists('pa_portal_maybe_schedule_sipp_web_sync')) {
                pa_portal_maybe_schedule_sipp_web_sync();
            }
            $notice = $enabled === '1'
                ? 'Auto-Sync Jadwal Sidang SIPP Web via WP-Cron (tiap 30 menit) berhasil diaktifkan.'
                : 'Auto-Sync Jadwal Sidang SIPP Web via WP-Cron dinonaktifkan.';
        } elseif ($action === 'refresh_social_feeds' && $requireAdmin()) {
            $activeTab = 'settings';
            if (!function_exists('pa_portal_refresh_social_feeds')) {
                $feedsModFile = dirname(__DIR__) . '/pa-official-feeds-and-data.php';
                if (is_file($feedsModFile)) {
                    require_once $feedsModFile;
                }
            }
            $curSf     = pa_sinova_get_settings();
            $normSfUrl = static function (string $raw): string {
                return function_exists('pa_portal_normalize_social_feed_url')
                    ? pa_portal_normalize_social_feed_url($raw)
                    : esc_url_raw(trim($raw), array('https'));
            };
            if (isset($_POST['social_feed_enabled']) || isset($_POST['social_feed_ig_rss']) || isset($_POST['social_feed_yt_channel'])) {
                $hadSfBefore = (
                    trim((string) ($curSf['social_feed_ig_rss'] ?? '')) !== ''
                    || trim((string) ($curSf['social_feed_yt_channel'] ?? '')) !== ''
                    || trim((string) ($curSf['social_feed_tt_rss'] ?? '')) !== ''
                    || trim((string) ($curSf['social_feed_fb_rss'] ?? '')) !== ''
                    || trim((string) ($curSf['social_feed_x_rss'] ?? '')) !== ''
                    || trim((string) ($curSf['social_feed_manual_items'] ?? '')) !== ''
                );
                $sfEn = !empty($_POST['social_feed_enabled']) ? '1' : '0';
                $sfT  = sanitize_text_field(wp_unslash((string) ($_POST['social_feed_title'] ?? ($curSf['social_feed_title'] ?? 'Sorotan Media Sosial'))));
                $curSf['social_feed_title']        = $sfT !== '' ? $sfT : 'Sorotan Media Sosial';
                $curSf['social_feed_count']        = max(2, min(8, (int) ($_POST['social_feed_count'] ?? ($curSf['social_feed_count'] ?? 4))));
                $curSf['social_feed_ig_rss']       = $normSfUrl(wp_unslash((string) ($_POST['social_feed_ig_rss'] ?? '')));
                $curSf['social_feed_yt_channel']   = trim(sanitize_text_field(wp_unslash((string) ($_POST['social_feed_yt_channel'] ?? ''))));
                $curSf['social_feed_tt_rss']       = $normSfUrl(wp_unslash((string) ($_POST['social_feed_tt_rss'] ?? '')));
                $curSf['social_feed_fb_rss']       = $normSfUrl(wp_unslash((string) ($_POST['social_feed_fb_rss'] ?? '')));
                $curSf['social_feed_x_rss']        = $normSfUrl(wp_unslash((string) ($_POST['social_feed_x_rss'] ?? '')));
                $curSf['social_feed_manual_items'] = isset($_POST['social_feed_manual_items']) ? sanitize_textarea_field(wp_unslash((string) $_POST['social_feed_manual_items'])) : (string) ($curSf['social_feed_manual_items'] ?? '');
                $hasSfNow = (
                    $curSf['social_feed_ig_rss'] !== ''
                    || $curSf['social_feed_yt_channel'] !== ''
                    || $curSf['social_feed_tt_rss'] !== ''
                    || $curSf['social_feed_fb_rss'] !== ''
                    || $curSf['social_feed_x_rss'] !== ''
                    || trim((string) $curSf['social_feed_manual_items']) !== ''
                );
                if ($sfEn === '0' && !$hadSfBefore && $hasSfNow) {
                    $sfEn = '1';
                }
                $curSf['social_feed_enabled'] = $sfEn;
                update_option('pa_sinova_starter_settings', $curSf, false);
                $GLOBALS['pa_sinova_settings_memo'] = null;
            }
            if (function_exists('pa_portal_refresh_social_feeds')) {
                $sfRes  = pa_portal_refresh_social_feeds(true);
                $sfCnt  = count((array) ($sfRes['items'] ?? array()));
                delete_transient('pa_sinova_cron_checked_v31');
                if (function_exists('pa_portal_maybe_schedule_social_feed')) {
                    pa_portal_maybe_schedule_social_feed();
                }
                pa_sinova_purge_html_cache_files();
                $notice = sprintf('Sinkronisasi Feed Media Sosial selesai (%d konten tersimpan dalam cache).', $sfCnt);
                if (!empty($sfRes['errors'])) {
                    $notice .= ' Catatan: ' . implode('; ', array_slice((array) $sfRes['errors'], 0, 2));
                }
            } else {
                $notice = 'Gagal: Modul feed media sosial belum dimuat.';
            }
        } elseif (($action === 'sync_simtepa' || $action === 'save_simtepa_settings') && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            $curCfg    = pa_sinova_get_settings();
            $rawUrls   = isset($_POST['simtepa_urls']) ? sanitize_textarea_field(wp_unslash((string) $_POST['simtepa_urls'])) : (string) ($curCfg['simtepa_urls'] ?? '');
            $cleanUrlLines = array();
            foreach (preg_split('/[\r\n]+/', $rawUrls) ?: array() as $uLine) {
                $uTrim = esc_url_raw(trim((string) $uLine), array('http', 'https'));
                if ($uTrim !== '') {
                    $cleanUrlLines[] = $uTrim;
                }
            }
            $simUrlsJoined = implode("\n", array_values(array_unique($cleanUrlLines)));
            $simUrl        = !empty($cleanUrlLines) ? $cleanUrlLines[0] : '';
            if (!isset($_POST['simtepa_urls']) && isset($_POST['simtepa_url'])) {
                $simUrl = esc_url_raw(trim(wp_unslash((string) $_POST['simtepa_url'])));
            }
            $simTokIn    = trim(sanitize_text_field(wp_unslash((string) ($_POST['simtepa_token'] ?? ''))));
            $simTok      = !empty($_POST['clear_simtepa_token']) ? '' : ($simTokIn !== '' ? $simTokIn : (string) ($curCfg['simtepa_token'] ?? ''));
            $simAuto     = !empty($_POST['simtepa_autosync']) ? '1' : '0';
            $simLeader   = !empty($_POST['simtepa_sync_leader']) ? '1' : '0';
            $curCfg['simtepa_url']         = $simUrl;
            $curCfg['simtepa_urls']        = $simUrlsJoined;
            $curCfg['simtepa_token']       = $simTok;
            $curCfg['simtepa_autosync']    = $simAuto;
            $curCfg['simtepa_sync_leader'] = $simLeader;
            update_option('pa_sinova_starter_settings', $curCfg, false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
            if (function_exists('pa_portal_maybe_schedule_simtepa_sync')) {
                pa_portal_maybe_schedule_simtepa_sync();
            }
            if ($action === 'sync_simtepa') {
                if ($simUrlsJoined === '') {
                    $notice = 'Pengaturan sinkronisasi SIMTEPA & jadwal WP-Cron harian berhasil disimpan.';
                } elseif (function_exists('pa_portal_sync_simtepa_remote')) {
                    $syncRes = pa_portal_sync_simtepa_remote(true);
                    if (!empty($syncRes['ok']) && function_exists('pa_sinova_purge_html_cache_files')) {
                        pa_sinova_purge_html_cache_files();
                    }
                    $notice  = (string) ($syncRes['message'] ?? 'Sinkronisasi SIMTEPA selesai.');
                } else {
                    $notice = 'Gagal: Modul sinkronisasi SIMTEPA belum dimuat.';
                }
            } else {
                $notice = 'Pengaturan sinkronisasi SIMTEPA & jadwal WP-Cron harian berhasil disimpan.';
            }
        } elseif ($action === 'save_pegawai_display_settings' && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            $curCfg    = pa_sinova_get_settings();
            $canonList = array('Pimpinan', 'Hakim', 'Kepaniteraan', 'Kesekretariatan', 'Fungsional', 'Pelaksana', 'PPNPN');
            $ppnpnLbl  = trim(sanitize_text_field(wp_unslash((string) ($_POST['pegawai_ppnpn_label'] ?? 'PPNPN'))));
            if ($ppnpnLbl === '') {
                $ppnpnLbl = 'PPNPN';
            } else {
                $ppnpnLbl = function_exists('mb_substr') ? mb_substr($ppnpnLbl, 0, 40, 'UTF-8') : substr($ppnpnLbl, 0, 40);
            }
            $visIn  = isset($_POST['pegawai_visible_groups']) && is_array($_POST['pegawai_visible_groups'])
                ? wp_unslash((array) $_POST['pegawai_visible_groups'])
                : array();
            $visMap = array();
            foreach ($visIn as $vg) {
                $vgClean = sanitize_text_field((string) $vg);
                if (in_array($vgClean, $canonList, true)) {
                    $visMap[$vgClean] = true;
                }
            }
            $visOut  = array();
            $warnVis = '';
            foreach ($canonList as $cg) {
                if (isset($visMap[$cg])) {
                    $visOut[] = $cg;
                }
            }
            if (empty($visOut)) {
                $visOut  = array('Pimpinan', 'Hakim', 'Kepaniteraan', 'Kesekretariatan');
                $warnVis = ' (Minimal 1 kelompok wajib aktif; dialihkan ke 4 kelompok inti).';
            }
            $hideEmpty = !empty($_POST['pegawai_hide_empty_groups']) ? '1' : '0';
            $curCfg['pegawai_ppnpn_label']       = $ppnpnLbl;
            $curCfg['pegawai_visible_groups']    = implode(',', $visOut);
            $curCfg['pegawai_hide_empty_groups'] = $hideEmpty;
            update_option('pa_sinova_starter_settings', $curCfg, false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
            if (function_exists('pa_sinova_purge_html_cache_files')) {
                pa_sinova_purge_html_cache_files();
            }
            $notice = 'Tampilan kelompok Profil Pegawai berhasil disimpan (Label PPNPN: "' . $ppnpnLbl . '", ' . count($visOut) . ' kelompok aktif)' . $warnVis . '.';
        } elseif ($action === 'save_yurisdiksi_map' && in_array('data', $allowedTabs, true)) {
            $activeTab  = 'data';
            $curCfg     = pa_sinova_get_settings();
            $rawMapIn   = trim(wp_unslash((string) ($_POST['yurisdiksi_map_url'] ?? '')));
            if ($rawMapIn !== '' && stripos($rawMapIn, '<iframe') !== false && preg_match('/<iframe\b[^>]*\bsrc\s*=\s*(?:"([^"]+)"|\'([^\']+)\'|([^\s>]+))/i', $rawMapIn, $mIf)) {
                $rawMapIn = trim((string) ($mIf[1] ?: ($mIf[2] ?: ($mIf[3] ?? ''))));
            }
            $rawMapIn = html_entity_decode($rawMapIn, ENT_QUOTES, 'UTF-8');
            if (preg_match('#^http://(?:www\.|maps\.)?(?:google\.(?:com|co\.id)|openstreetmap\.org)(?:/|$)#i', $rawMapIn)) {
                $rawMapIn = 'https://' . substr($rawMapIn, 7);
            }
            $cleanMapUrl = $rawMapIn !== '' ? esc_url_raw($rawMapIn, array('https')) : '';
            $mapTitle    = sanitize_text_field(wp_unslash((string) ($_POST['yurisdiksi_map_title'] ?? '')));
            $mapImgUrl   = esc_url_raw(trim(wp_unslash((string) ($_POST['yurisdiksi_map_image_url'] ?? ''))), array('http', 'https'));
            $mapHeight   = max(280, min(680, (int) ($_POST['yurisdiksi_map_height'] ?? 420)));
            $resolved    = '';
            if ($cleanMapUrl !== '' && preg_match('#^https://(?:maps\.app\.goo\.gl/|goo\.gl/maps/)#i', $cleanMapUrl)) {
                $resolved = pa_sinova_resolve_google_maps_short_url($cleanMapUrl);
            }
            $curCfg['yurisdiksi_map_url']       = $cleanMapUrl;
            $curCfg['yurisdiksi_map_resolved']  = $resolved;
            $curCfg['yurisdiksi_map_title']     = $mapTitle;
            $curCfg['yurisdiksi_map_image_url'] = $mapImgUrl;
            $curCfg['yurisdiksi_map_height']    = $mapHeight;
            update_option('pa_sinova_starter_settings', $curCfg, false);
            pa_sinova_purge_html_cache_files();

            if ($rawMapIn !== '' && $cleanMapUrl === '') {
                $notice = 'Gagal: Tautan atau kode sematan peta harus menggunakan alamat HTTPS yang valid (contoh: Google Maps, Google My Maps, atau URL peta HTTPS).';
            } elseif ($cleanMapUrl !== '' && $mapImgUrl !== '') {
                $notice = 'Peta interaktif & peta gambar statis Wilayah Yurisdiksi berhasil disimpan (halaman dilengkapi tab pengalih peta).';
            } elseif ($cleanMapUrl !== '') {
                $parsedCheck = pa_sinova_parse_map_embed($cleanMapUrl, $resolved, (string) ($curCfg['satker_name'] ?? ''));
                if (!empty($parsedCheck['is_fallback_embed'])) {
                    $notice = 'Tautan pendek Google Maps berhasil disimpan. Pratinjau otomatis diarahkan ke area satker sambil menyediakan tombol buka tautan Google Maps secara langsung.';
                } elseif (!empty($parsedCheck['embed_url'])) {
                    $notice = 'Peta Wilayah Yurisdiksi (' . esc_html((string) $parsedCheck['provider']) . ') berhasil disimpan dan siap ditampilkan pada halaman Wilayah Yurisdiksi.';
                } else {
                    $notice = 'Tautan peta tersimpan sebagai tombol tautan langsung ke Google Maps. Untuk tampilan peta poligon tertanam langsung, Anda dapat memakai tautan Google My Maps.';
                }
            } elseif ($mapImgUrl !== '') {
                $notice = 'Peta gambar Wilayah Yurisdiksi berhasil disimpan.';
            } else {
                $notice = 'Pengaturan Peta Wilayah Yurisdiksi berhasil diperbarui (kosong — otomatis memakai fallback Maps Identitas Satker bila tersedia).';
            }
        } elseif ($action === 'import_simtepa_csv' && in_array('data', $allowedTabs, true)) {
            $activeTab  = 'data';
            $hasFile    = !empty($_FILES['simtepa_csv']['tmp_name']) && is_uploaded_file((string) $_FILES['simtepa_csv']['tmp_name']);
            $jsonPaste  = isset($_POST['simtepa_json_paste']) ? trim(wp_unslash((string) $_POST['simtepa_json_paste'])) : '';
            $replaceOld = !empty($_POST['replace_old_simtepa']);
            $parsed     = null;
            $srcLabel   = '';

            if ($hasFile) {
                $fSize    = (int) ($_FILES['simtepa_csv']['size'] ?? 0);
                $tmpPath  = (string) $_FILES['simtepa_csv']['tmp_name'];
                $origRaw  = (string) ($_FILES['simtepa_csv']['name'] ?? '');
                $origName = strtolower($origRaw);
                $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if ($fSize <= 0 || $fSize > 5 * 1024 * 1024) {
                    $notice = 'Gagal: Ukuran berkas impor SIMTEPA maksimal 5 MB.';
                } elseif (!in_array($ext, array('csv', 'xlsx', 'xls', 'json'), true)) {
                    $notice = 'Gagal: Format berkas harus .csv, .xlsx, .xls, atau .json.';
                } elseif ($ext === 'json') {
                    if (function_exists('pa_portal_parse_simtepa_payload')) {
                        $rawJson  = (string) file_get_contents($tmpPath);
                        $parsed   = pa_portal_parse_simtepa_payload($rawJson, 'https://simtepa.mahkamahagung.go.id/', 250);
                        $srcLabel = 'Impor JSON SIMTEPA (' . sanitize_file_name($origRaw) . ')';
                    }
                } elseif ($ext === 'xlsx' || $ext === 'xls') {
                    if (function_exists('pa_portal_read_spreadsheet_rows') && function_exists('pa_portal_parse_simtepa_spreadsheet')) {
                        $readRes = pa_portal_read_spreadsheet_rows($tmpPath, $origRaw, array('Pegawai', 'SIMTEPA', 'Data'));
                        if (empty($readRes['ok'])) {
                            $notice = 'Gagal: ' . (string) ($readRes['message'] ?? 'Berkas Excel tidak dapat dibaca.');
                        } else {
                            $parsed   = pa_portal_parse_simtepa_spreadsheet((array) $readRes['rows'], 250);
                            $srcLabel = 'Impor Excel SIMTEPA (' . sanitize_file_name($origRaw) . ')';
                        }
                    }
                } else {
                    if (function_exists('pa_portal_parse_simtepa_csv')) {
                        $rawCsv   = (string) file_get_contents($tmpPath);
                        $parsed   = pa_portal_parse_simtepa_csv($rawCsv, 250);
                        if (($parsed['status'] ?? '') !== 'ok' && function_exists('pa_portal_read_spreadsheet_rows') && function_exists('pa_portal_parse_simtepa_spreadsheet')) {
                            $readRes = pa_portal_read_spreadsheet_rows($tmpPath, $origRaw, array('Pegawai', 'SIMTEPA', 'Data'));
                            if (!empty($readRes['ok']) && !empty($readRes['rows'])) {
                                $parsed = pa_portal_parse_simtepa_spreadsheet((array) $readRes['rows'], 250);
                            }
                        }
                        $srcLabel = 'Impor CSV SIMTEPA (' . sanitize_file_name($origRaw) . ')';
                    }
                }
            } elseif ($jsonPaste !== '') {
                if (function_exists('pa_portal_parse_simtepa_payload')) {
                    $parsed   = pa_portal_parse_simtepa_payload($jsonPaste, 'https://simtepa.mahkamahagung.go.id/', 250);
                    $srcLabel = 'Tempel JSON SIMTEPA';
                }
            } else {
                $notice = 'Gagal: Pilih berkas (.csv / .xlsx / .xls / .json) hasil ekspor SIMTEPA atau tempel teks JSON SIMTEPA terlebih dahulu.';
            }

            if (is_array($parsed)) {
                if (($parsed['status'] ?? '') === 'ok' && !empty($parsed['items']) && function_exists('pa_portal_upsert_simtepa_records')) {
                    $savedCnt = pa_portal_upsert_simtepa_records($parsed['items'], 'simtepa_csv', $replaceOld);
                    $nowLbl   = function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d-m-Y H:i') : (wp_date('d-m-Y H:i') . ' WIB');
                    update_option('pa_simtepa_sync_status', array(
                        'status'     => 'ok',
                        'count'      => $savedCnt,
                        'source_url' => $srcLabel !== '' ? $srcLabel : 'Impor CSV SIMTEPA',
                        'synced_at'  => $nowLbl,
                        'timestamp'  => time(),
                        'message'    => "Berhasil mengimpor {$savedCnt} profil pegawai melalui {$srcLabel}.",
                    ), false);
                    $notice = "Berhasil mengimpor {$savedCnt} profil pejabat & pegawai dari SIMTEPA ({$srcLabel}).";
                } elseif (empty($notice)) {
                    $notice = 'Gagal: ' . (string) ($parsed['message'] ?? 'Data impor SIMTEPA tidak dapat diproses.');
                }
            }
        } elseif ($action === 'import_jadwal_excel' && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            $upErr     = (int) ($_FILES['jadwal_excel']['error'] ?? UPLOAD_ERR_NO_FILE);
            $tmp       = (string) ($_FILES['jadwal_excel']['tmp_name'] ?? '');
            $orig      = (string) ($_FILES['jadwal_excel']['name'] ?? '');
            $fSize     = (int) ($_FILES['jadwal_excel']['size'] ?? 0);
            $ext       = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            if ($upErr === UPLOAD_ERR_NO_FILE || $tmp === '' || !is_uploaded_file($tmp)) {
                $notice = 'Gagal: Pilih berkas Excel (.xlsx / .xls / .csv) jadwal sidang terlebih dahulu.';
            } elseif ($upErr !== UPLOAD_ERR_OK) {
                $notice = 'Gagal: Berkas jadwal sidang gagal diunggah ke server.';
            } elseif ($fSize <= 0 || $fSize > 5 * 1024 * 1024) {
                $notice = 'Gagal: Ukuran berkas jadwal sidang maksimal 5 MB.';
            } elseif (!in_array($ext, array('xlsx', 'xls', 'csv'), true)) {
                $notice = 'Gagal: Format berkas jadwal sidang harus .xlsx, .xls, atau .csv.';
            } elseif (!function_exists('pa_portal_read_spreadsheet_rows') || !function_exists('pa_portal_parse_jadwal_spreadsheet') || !function_exists('pa_portal_upsert_jadwal_excel')) {
                $notice = 'Gagal: Modul impor Excel jadwal sidang belum aktif.';
            } else {
                $tzZone     = function_exists('pa_sinova_timezone_info') ? (string) (pa_sinova_timezone_info()['zone'] ?? 'WIB') : 'WIB';
                $defaultJam = sanitize_text_field(wp_unslash((string) ($_POST['default_jam'] ?? ('09.00 ' . $tzZone))));
                $repMode    = sanitize_key((string) ($_POST['replace_mode'] ?? 'by_date'));
                if (!in_array($repMode, array('by_date', 'append', 'replace_all'), true)) {
                    $repMode = 'by_date';
                }
                $readRes = pa_portal_read_spreadsheet_rows($tmp, $orig, array('jadwal', 'jadwal sidang', 'sidang'));
                if (empty($readRes['ok'])) {
                    $notice = 'Gagal: ' . (string) ($readRes['message'] ?? 'Berkas jadwal sidang tidak dapat dibaca.');
                } else {
                    $parsed = pa_portal_parse_jadwal_spreadsheet((array) ($readRes['rows'] ?? array()), $defaultJam, $tzZone, 300);
                    if (($parsed['status'] ?? '') !== 'ok' || empty($parsed['items'])) {
                        $notice = 'Gagal: ' . (string) ($parsed['message'] ?? 'Tidak ada baris jadwal sidang valid.');
                    } else {
                        $upRes    = pa_portal_upsert_jadwal_excel((array) $parsed['items'], $repMode);
                        $inserted = (int) ($upRes['inserted'] ?? 0);
                        $replaced = (int) ($upRes['replaced'] ?? 0);
                        $datesCnt = count((array) ($upRes['dates'] ?? array()));
                        $skipped  = (int) ($parsed['skipped'] ?? 0);
                        $nowLbl   = function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d-m-Y H:i') : (wp_date('d-m-Y H:i') . ' ' . $tzZone);
                        $parts    = array(sprintf('Berhasil mengimpor %d jadwal sidang (%d tanggal)', $inserted, $datesCnt));
                        if ($replaced > 0) {
                            $parts[] = sprintf('%d entri lama diperbarui', $replaced);
                        }
                        if ($skipped > 0) {
                            $parts[] = sprintf('%d baris dilewati', $skipped);
                        }
                        $summaryMsg = implode(', ', $parts) . '.';
                        update_option('pa_jadwal_excel_status', array(
                            'status'      => 'ok',
                            'count'       => $inserted,
                            'replaced'    => $replaced,
                            'dates_count' => $datesCnt,
                            'skipped'     => $skipped,
                            'mode'        => $repMode,
                            'sheet'       => (string) ($readRes['sheet'] ?? ''),
                            'file'        => sanitize_file_name($orig),
                            'imported_at' => $nowLbl,
                            'timestamp'   => time(),
                            'message'     => $summaryMsg,
                        ), false);
                        if (function_exists('pa_sinova_purge_html_cache_files')) {
                            pa_sinova_purge_html_cache_files();
                        }
                        $notice = $summaryMsg;
                    }
                }
            }
        } elseif ($action === 'import_statistik_excel' && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            $upErr     = (int) ($_FILES['statistik_excel']['error'] ?? UPLOAD_ERR_NO_FILE);
            $tmp       = (string) ($_FILES['statistik_excel']['tmp_name'] ?? '');
            $orig      = (string) ($_FILES['statistik_excel']['name'] ?? '');
            $fSize     = (int) ($_FILES['statistik_excel']['size'] ?? 0);
            $ext       = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            if ($upErr === UPLOAD_ERR_NO_FILE || $tmp === '' || !is_uploaded_file($tmp)) {
                $notice = 'Gagal: Pilih berkas Excel (.xls / .xlsx / .csv) statistik perkara atau LIPA 1 terlebih dahulu.';
            } elseif ($upErr !== UPLOAD_ERR_OK) {
                $notice = 'Gagal: Berkas statistik perkara gagal diunggah ke server.';
            } elseif ($fSize <= 0 || $fSize > 5 * 1024 * 1024) {
                $notice = 'Gagal: Ukuran berkas statistik perkara maksimal 5 MB.';
            } elseif (!in_array($ext, array('xls', 'xlsx', 'csv'), true)) {
                $notice = 'Gagal: Format berkas statistik perkara harus .xls, .xlsx, atau .csv.';
            } elseif (!function_exists('pa_portal_read_spreadsheet_rows') || !function_exists('pa_portal_parse_statistik_spreadsheet') || !function_exists('pa_portal_upsert_statistik_excel')) {
                $notice = 'Gagal: Modul impor Excel statistik perkara belum aktif.';
            } else {
                $overridePeriod   = sanitize_text_field(wp_unslash((string) ($_POST['override_period'] ?? '')));
                $overrideYear     = (int) ($_POST['override_year'] ?? 0);
                $updateSamePeriod = !empty($_POST['update_same_period']);
                $readRes          = pa_portal_read_spreadsheet_rows($tmp, $orig, array('sheet0', 'laporan', 'statistik', 'rekap', 'lipa'));
                if (empty($readRes['ok'])) {
                    $notice = 'Gagal: ' . (string) ($readRes['message'] ?? 'Berkas statistik tidak dapat dibaca.');
                } else {
                    $parsed = pa_portal_parse_statistik_spreadsheet((array) ($readRes['rows'] ?? array()), $overridePeriod, $overrideYear);
                    if (($parsed['status'] ?? '') !== 'ok' || empty($parsed['items'])) {
                        $notice = 'Gagal: ' . (string) ($parsed['message'] ?? 'Format berkas statistik tidak dapat diproses.');
                    } else {
                        $upRes      = pa_portal_upsert_statistik_excel((array) $parsed['items'], $updateSamePeriod);
                        $fmtCode    = (string) ($parsed['format'] ?? 'rekap');
                        $fmtLabel   = ($fmtCode === 'lipa1') ? 'LIPA 1 SIPP' : 'Rekap Bulanan';
                        $periodLbls = array();
                        foreach ((array) $parsed['items'] as $pItem) {
                            if (!empty($pItem['title'])) {
                                $periodLbls[] = (string) $pItem['title'];
                            }
                        }
                        $periodText = !empty($periodLbls)
                            ? (count($periodLbls) <= 3 ? implode(', ', $periodLbls) : ($periodLbls[0] . ' (+' . (count($periodLbls) - 1) . ' periode)'))
                            : '-';
                        $inserted   = (int) ($upRes['inserted'] ?? 0);
                        $updated    = (int) ($upRes['updated'] ?? 0);
                        $tzZone     = function_exists('pa_sinova_timezone_info') ? (string) (pa_sinova_timezone_info()['zone'] ?? 'WIB') : 'WIB';
                        $nowLbl     = function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d-m-Y H:i') : (wp_date('d-m-Y H:i') . ' ' . $tzZone);
                        $summaryMsg = sprintf(
                            'Berhasil mengimpor %s (Periode: %s) — %d ditambahkan, %d diperbarui.',
                            $fmtLabel,
                            $periodText,
                            $inserted,
                            $updated
                        );
                        update_option('pa_statistik_excel_status', array(
                            'status'       => 'ok',
                            'format'       => $fmtCode,
                            'format_label' => $fmtLabel,
                            'period'       => $periodText,
                            'inserted'     => $inserted,
                            'updated'      => $updated,
                            'sheet'        => (string) ($readRes['sheet'] ?? ''),
                            'file'         => sanitize_file_name($orig),
                            'summary'      => (string) ($parsed['summary'] ?? ''),
                            'imported_at'  => $nowLbl,
                            'timestamp'    => time(),
                            'message'      => $summaryMsg,
                        ), false);
                        if (function_exists('pa_sinova_purge_html_cache_files')) {
                            pa_sinova_purge_html_cache_files();
                        }
                        $notice = $summaryMsg . (!empty($parsed['summary']) ? (' ' . (string) $parsed['summary']) : '');
                    }
                }
            }
        } elseif ($action === 'import_perkara_excel' && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            $upErr     = (int) ($_FILES['perkara_excel']['error'] ?? UPLOAD_ERR_NO_FILE);
            $tmp       = (string) ($_FILES['perkara_excel']['tmp_name'] ?? '');
            $orig      = (string) ($_FILES['perkara_excel']['name'] ?? '');
            $fSize     = (int) ($_FILES['perkara_excel']['size'] ?? 0);
            $ext       = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            if ($upErr === UPLOAD_ERR_NO_FILE || $tmp === '' || !is_uploaded_file($tmp)) {
                $notice = 'Gagal: Pilih berkas LIPA 1 (.xls), cetak_form SIPP (.xls), atau Excel/CSV Daftar Perkara (.xlsx / .csv) terlebih dahulu.';
            } elseif ($upErr !== UPLOAD_ERR_OK) {
                $notice = 'Gagal: Berkas daftar perkara gagal diunggah ke server.';
            } elseif ($fSize <= 0 || $fSize > 12 * 1024 * 1024) {
                $notice = 'Gagal: Ukuran berkas daftar perkara maksimal 12 MB.';
            } elseif (!in_array($ext, array('xls', 'xlsx', 'csv'), true)) {
                $notice = 'Gagal: Format berkas daftar perkara harus .xls, .xlsx, atau .csv.';
            } elseif (!function_exists('pa_portal_read_spreadsheet_rows') || !function_exists('pa_sipp_list_perkara_parse_spreadsheet') || !function_exists('pa_sipp_list_perkara_save_imported')) {
                $notice = 'Gagal: Modul Daftar Perkara belum aktif.';
            } else {
                $maskPihak = !isset($_POST['mask_pihak']) || !empty($_POST['mask_pihak']);
                $readRes   = pa_portal_read_spreadsheet_rows($tmp, $orig, array('Daftar Perkara LIPA 1', 'Daftar Perkara', 'sheet0', 'laporan', 'perkara', 'lipa'), 12 * 1024 * 1024);
                if (empty($readRes['ok'])) {
                    $notice = 'Gagal: ' . (string) ($readRes['message'] ?? 'Berkas daftar perkara tidak dapat dibaca.');
                } else {
                    $parsed = pa_sipp_list_perkara_parse_spreadsheet((array) ($readRes['rows'] ?? array()), 300, $maskPihak);
                    if (($parsed['status'] ?? '') !== 'ok' || empty($parsed['items'])) {
                        $notice = 'Gagal: ' . (string) ($parsed['message'] ?? 'Tidak ada baris perkara valid pada berkas.');
                    } else {
                        $savedMeta = pa_sipp_list_perkara_save_imported($parsed, $orig);
                        $fmtLabel  = (($parsed['format'] ?? '') === 'lipa1') ? 'Format LIPA 1' : ((($parsed['format'] ?? '') === 'cetak_form') ? 'Daftar Perkara SIPP (cetak_form)' : 'Excel/CSV');
                        $notice    = sprintf(
                            'Berhasil mengimpor %d perkara terbaru (%s%s%s).',
                            count((array) ($savedMeta['items'] ?? array())),
                            $fmtLabel,
                            !empty($parsed['total']) && (int) $parsed['total'] > count((array) ($savedMeta['items'] ?? array())) ? (' dari ' . (int) $parsed['total'] . ' baris') : '',
                            !empty($parsed['period']) ? (' · Periode ' . (string) $parsed['period']) : ''
                        );
                        if (!empty($_POST['also_sync_statistik']) && ($parsed['format'] ?? '') === 'lipa1'
                            && function_exists('pa_portal_parse_statistik_spreadsheet')
                            && function_exists('pa_portal_upsert_statistik_excel')) {
                            $stParsed = pa_portal_parse_statistik_spreadsheet((array) ($readRes['rows'] ?? array()));
                            if (($stParsed['status'] ?? '') === 'ok' && !empty($stParsed['items'])) {
                                pa_portal_upsert_statistik_excel((array) $stParsed['items'], true);
                                $notice .= ' Statistik Perkara (' . (string) ($stParsed['summary'] ?? '') . ') turut diperbarui otomatis.';
                            }
                        }
                    }
                }
            }
        } elseif ($action === 'save_perkara_source_mode' && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            $cur       = pa_sinova_get_settings();
            $mode      = sanitize_key((string) ($_POST['sipp_list_source_mode'] ?? 'auto'));
            if (!in_array($mode, array('auto', 'imported_first', 'sipp_only'), true)) {
                $mode = 'auto';
            }
            $cur['sipp_list_source_mode'] = $mode;
            update_option('pa_sinova_starter_settings', $cur, false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
            if (function_exists('pa_sinova_purge_html_cache_files')) {
                pa_sinova_purge_html_cache_files();
            }
            $modeLabels = array(
                'auto'           => 'Otomatis (Live SIPP + Fallback Impor LIPA 1 / Excel)',
                'imported_first' => 'Prioritaskan Data Impor LIPA 1 / Excel / CSV',
                'sipp_only'      => 'Hanya Live SIPP Web',
            );
            $notice = 'Sumber data Daftar Perkara diatur ke: ' . ($modeLabels[$mode] ?? $mode) . '.';
        } elseif ($action === 'clear_perkara_imported' && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            if (function_exists('pa_sipp_list_perkara_clear_imported')) {
                pa_sipp_list_perkara_clear_imported();
            }
            $notice = 'Data Daftar Perkara hasil impor Excel/LIPA 1 berhasil dihapus.';
        } elseif ($action === 'sync_perkara_live_sipp' && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            if (function_exists('pa_sipp_list_perkara_fetch')) {
                $resLp = pa_sipp_list_perkara_fetch('', 50, true, true);
                if (!empty($resLp['ok']) && !empty($resLp['items'])) {
                    if (function_exists('pa_sinova_purge_html_cache_files')) {
                        pa_sinova_purge_html_cache_files();
                    }
                    $notice = sprintf('Sinkronisasi Live SIPP berhasil: %d perkara terbaru dimuat.', count((array) $resLp['items']));
                } else {
                    $notice = 'Gagal mengambil Live SIPP: ' . (string) ($resLp['error'] ?? 'Server SIPP tidak merespons atau URL SIPP belum diatur.');
                }
            }
        } elseif ($action === 'save_statistik_source_settings' && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            $cur       = pa_sinova_get_settings();
            $stMode    = sanitize_key((string) ($_POST['statistik_source_mode'] ?? 'auto'));
            if (!in_array($stMode, array('auto', 'sipp_web', 'excel_manual', 'iframe'), true)) {
                $stMode = 'auto';
            }
            $stIframe = esc_url_raw(trim(wp_unslash((string) ($_POST['statistik_iframe_url'] ?? ''))), array('https'));
            $stAuto   = !empty($_POST['statistik_sipp_autosync']) ? '1' : '0';
            $cur['statistik_source_mode']   = $stMode;
            $cur['statistik_iframe_url']    = $stIframe;
            $cur['statistik_sipp_autosync'] = $stAuto;
            update_option('pa_sinova_starter_settings', $cur, false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
            if (function_exists('pa_portal_maybe_schedule_sipp_statistik_sync')) {
                pa_portal_maybe_schedule_sipp_statistik_sync();
            }
            $stModeLabels = array(
                'auto'         => 'Otomatis (Excel/Manual + Fallback Live SIPP Web)',
                'sipp_web'     => 'Live SIPP Web Satker (/statistik_perkara)',
                'excel_manual' => 'Excel LIPA 1 / Rekap & Input Manual Saja',
                'iframe'       => 'Embed Iframe Eksternal (HTTPS)',
            );
            $notice = 'Sumber data Statistik Perkara diatur ke: ' . ($stModeLabels[$stMode] ?? $stMode) . '.';
            if (!empty($_POST['trigger_sync_sipp_statistik']) && function_exists('pa_portal_sync_sipp_web_statistik')) {
                $syncStRes = pa_portal_sync_sipp_web_statistik(true);
                $notice   .= ' ' . (string) ($syncStRes['message'] ?? '');
            }
            if (function_exists('pa_sinova_purge_html_cache_files')) {
                pa_sinova_purge_html_cache_files();
            }
            if (function_exists('pa_home_page_cache_mark_stale')) {
                pa_home_page_cache_mark_stale();
            }
        } elseif ($action === 'sync_simtepa_statistik' && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            $curCfg    = pa_sinova_get_settings();
            $simStUrl  = esc_url_raw(trim(wp_unslash((string) ($_POST['simtepa_statistik_url'] ?? ''))), array('http', 'https'));
            $simStAuto = !empty($_POST['simtepa_statistik_autosync']) ? '1' : '0';
            $curCfg['simtepa_statistik_url']      = $simStUrl;
            $curCfg['simtepa_statistik_autosync'] = $simStAuto;
            update_option('pa_sinova_starter_settings', $curCfg, false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
            if (function_exists('pa_portal_maybe_schedule_simtepa_statistik_sync')) {
                pa_portal_maybe_schedule_simtepa_statistik_sync();
            }
            if ($simStUrl === '') {
                $notice = 'Tautan Statistik Pegawai SIMTEPA dikosongkan (fallback ke data pegawai lokal tetap aktif).';
            } elseif (function_exists('pa_portal_sync_simtepa_statistik')) {
                $resSimSt = pa_portal_sync_simtepa_statistik(true);
                if (!empty($resSimSt['ok']) && function_exists('pa_sinova_purge_html_cache_files')) {
                    pa_sinova_purge_html_cache_files();
                }
                $notice = (string) ($resSimSt['message'] ?? 'Sinkronisasi Statistik Pegawai SIMTEPA selesai.');
            } else {
                $notice = 'Gagal: Modul Statistik Pegawai SIMTEPA belum dimuat.';
            }
        } elseif ($action === 'delete_sample_records' && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            if (function_exists('pa_portal_delete_sample_records')) {
                $delSample = pa_portal_delete_sample_records();
                $notice = $delSample > 0
                    ? "Berhasil menghapus {$delSample} entri data contoh (Ahmad Contoh / PA.Cth)."
                    : 'Tidak ada data contoh tersisa untuk dihapus.';
            }
        } elseif (in_array($action, array('add_record', 'update_record'), true) && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            $editing = $action === 'update_record';
            $rid = $editing ? max(0, (int) ($_POST['edit_rec_id'] ?? 0)) : 0;
            $recordFormFailed = true;
            $notice = 'Gagal: penyimpanan data operasional belum tersedia.';
            if (function_exists('pa_portal_records_ensure_table') && function_exists('pa_portal_records_table')) {
                pa_portal_records_ensure_table();
                global $wpdb;
                $rTable = pa_portal_records_table();
                $built = pa_sinova_build_record_payload($_POST);
                $existingRow = $editing && $rid > 0
                    ? $wpdb->get_row($wpdb->prepare("SELECT id, record_type, meta_json FROM `{$rTable}` WHERE id = %d", $rid), ARRAY_A)
                    : null;
                if ($editing && (empty($existingRow) || empty($existingRow['id']))) {
                    $notice = 'Gagal: Entri data operasional yang ingin diubah tidak ditemukan.';
                } elseif ($built['error'] !== '') {
                    $notice = $built['error'];
                } else {
                    if ($editing && is_array($existingRow)) {
                        $oldMeta = json_decode((string) ($existingRow['meta_json'] ?? ''), true);
                        $newMeta = json_decode((string) ($built['data']['meta_json'] ?? ''), true);
                        if (is_array($oldMeta) && is_array($newMeta)) {
                            $mergedMeta = array_merge($oldMeta, $newMeta);
                            if (($built['data']['record_type'] ?? '') === 'statistik' && isset($oldMeta['sisa_lalu'])) {
                                $mergedMeta['beban'] = max(0, (int) $oldMeta['sisa_lalu']) + max(0, (int) ($newMeta['diterima'] ?? 0));
                            }
                            $built['data']['meta_json'] = wp_json_encode($mergedMeta) ?: $built['data']['meta_json'];
                        }
                    }
                    $saved = $editing ? $wpdb->update($rTable, $built['data'], array('id' => $rid)) : $wpdb->insert($rTable, $built['data']);
                    if ($saved === false) {
                        $notice = 'Gagal: Data belum tersimpan di database. Coba lagi. Jika berulang, hubungi administrator.';
                    } else {
                        $recordFormFailed = false;
                        if (function_exists('pa_home_page_cache_mark_stale')) {
                            pa_home_page_cache_mark_stale();
                        }
                        if (!$editing) {
                            $lastAddedRecType = (string) $built['data']['record_type'];
                        }
                        $recordLabel = pa_sinova_record_types_catalog()[$built['data']['record_type']];
                        $notice = $editing ? "Perubahan {$recordLabel} (#{$rid}) berhasil disimpan." : "Entri {$recordLabel} berhasil ditambahkan.";
                    }
                }
            }
            if ($recordFormFailed) {
                $editRecId = $rid;
            }
        } elseif ($action === 'delete_record' && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            $rid       = (int) ($_POST['rec_id'] ?? 0);
            if ($rid > 0 && pa_sinova_delete_records_by_ids(array($rid)) > 0) {
                $notice = 'Entri data operasional berhasil dihapus.';
            }
        } elseif ($action === 'bulk_delete_records' && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            $rawRecIds = (isset($_POST['rec_ids']) && is_array($_POST['rec_ids'])) ? $_POST['rec_ids'] : array();
            if (empty($rawRecIds)) {
                $notice = 'Gagal: Pilih minimal satu entri data dengan mencentang kotak di samping baris.';
            } else {
                $deletedCnt = pa_sinova_delete_records_by_ids($rawRecIds);
                if ($deletedCnt > 0) {
                    $notice = "{$deletedCnt} entri data operasional terpilih berhasil dihapus.";
                } else {
                    $notice = 'Gagal: Tidak ada entri data valid yang dapat dihapus.';
                }
            }
        } elseif ($action === 'mfa_setup_start' && in_array('security', $allowedTabs, true)) {
            $activeTab = 'security';
            if (function_exists('pa_starter_totp_generate_secret')) {
                $uid = get_current_user_id();
                $pending = pa_starter_totp_generate_secret(20);
                update_user_meta($uid, 'pa_totp_pending_secret', $pending);
                $notice = 'Kunci TOTP baru dibuat. Pindai kode QR pada aplikasi autentikator lalu masukkan kode 6 digit untuk mengaktifkan.';
            }
        } elseif ($action === 'mfa_activate' && in_array('security', $allowedTabs, true)) {
            $activeTab = 'security';
            if (function_exists('pa_starter_totp_verify') && function_exists('pa_starter_totp_generate_recovery_codes')) {
                $uid     = get_current_user_id();
                $pending = (string) get_user_meta($uid, 'pa_totp_pending_secret', true);
                $otp     = trim((string) ($_POST['mfa_verify_code'] ?? ''));
                if ($pending === '' || !pa_starter_totp_verify($pending, $otp, 1, $uid)) {
                    $notice = 'Gagal: Kode verifikasi 6 digit tidak sesuai atau kedaluwarsa. Pastikan jam perangkat akurat.';
                } else {
                    $rec = pa_starter_totp_generate_recovery_codes(8);
                    update_user_meta($uid, 'pa_totp_secret', $pending);
                    update_user_meta($uid, 'pa_totp_enabled', '1');
                    update_user_meta($uid, 'pa_totp_recovery_hashes', $rec['hashes']);
                    delete_user_meta($uid, 'pa_totp_pending_secret');
                    $mfaRecoveryOnce = $rec['plain'];
                    $notice = 'Autentikasi Dua Faktor (MFA TOTP) berhasil diaktifkan pada akun Anda. Simpan 8 kode cadangan di tempat aman.';
                }
            }
        } elseif ($action === 'mfa_disable' && in_array('security', $allowedTabs, true)) {
            $activeTab = 'security';
            $uid       = get_current_user_id();
            $curUser   = get_userdata($uid);
            $pwdCheck  = (string) ($_POST['mfa_disable_password'] ?? '');
            if (!$curUser || $pwdCheck === '' || !wp_check_password($pwdCheck, (string) $curUser->user_pass, $uid)) {
                $notice = 'Gagal: Kata sandi akun saat ini wajib dimasukkan dengan benar sebelum menonaktifkan MFA TOTP.';
            } else {
                delete_user_meta($uid, 'pa_totp_secret');
                delete_user_meta($uid, 'pa_totp_enabled');
                delete_user_meta($uid, 'pa_totp_recovery_hashes');
                delete_user_meta($uid, 'pa_totp_pending_secret');
                if (function_exists('pa_starter_security_log')) {
                    pa_starter_security_log('mfa-disabled', 'UID ' . $uid);
                }
                $notice = 'Autentikasi Dua Faktor (MFA TOTP) pada akun Anda telah dinonaktifkan.';
            }
        } elseif ($action === 'mfa_policy' && $requireAdmin()) {
            $activeTab = 'security';
            $stored = get_option('pa_sinova_starter_settings', array());
            if (!is_array($stored)) {
                $stored = array();
            }
            $stored['enforce_mfa'] = !empty($_POST['enforce_mfa']) ? '1' : '0';
            update_option('pa_sinova_starter_settings', $stored, false);
            $notice = $stored['enforce_mfa'] === '1'
                ? 'Kebijakan kewajiban MFA TOTP diaktifkan (menampilkan pengingat wajib kepada operator yang belum mengaktifkan 2FA).'
                : 'Kebijakan pengingat wajib MFA TOTP dinonaktifkan.';
        } elseif (($action === 'save_adoption_mode' || $action === 'save_and_seed_safe') && $requireAdmin()) {
            $activeTab = 'migration';
            $stored    = get_option('pa_sinova_starter_settings', array());
            if (!is_array($stored)) {
                $stored = array();
            }
            $stored['preserve_existing_design'] = !empty($_POST['preserve_existing_design']) ? '1' : '0';
            update_option('pa_sinova_starter_settings', $stored, false);
            update_option('pa_sinova_adoption_autochecked', 'manual', false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
            if ($action === 'save_and_seed_safe') {
                $res = pa_sinova_run_starter_seeder(true);
                $notice = sprintf(
                    'Mode Adopsi Non-Destruktif disimpan (%s). Seeder aman selesai: %d halaman kurang dibuat (%d total terpetakan). Tema, menu, & beranda lama tetap dipertahankan.',
                    $stored['preserve_existing_design'] === '1' ? 'AKTIF' : 'NONAKTIF',
                    $res['pages_created'],
                    $res['total_mapped']
                );
            } else {
                $notice = $stored['preserve_existing_design'] === '1'
                    ? 'Mode Adopsi Situs Lama DIAKTIFKAN: tema, menu utama, & halaman beranda eksisting tetap dipertahankan.'
                    : 'Mode Adopsi Situs Lama DINONAKTIFKAN: tata letak header dan beranda standar paket aktif kembali.';
                if ($stored['preserve_existing_design'] === '0' && function_exists('pa_sinova_third_party_migration_diagnostics')) {
                    $tpDiag = pa_sinova_third_party_migration_diagnostics();
                    if (!empty($tpDiag['recommend_csp_compat']) && ($tpDiag['effective_csp_mode'] ?? 'compat') === 'strict') {
                        $notice .= ' Peringatan Transisi: masih terdeteksi plugin pihak ketiga/Elementor aktif sementara CSP kembali Strict — pertimbangkan memakai CSP Mode Compat sementara agar aset lama tidak terblokir.';
                    }
                }
            }
            if (function_exists('pa_home_page_cache_mark_stale')) {
                pa_home_page_cache_mark_stale();
            }
        } elseif ($action === 'save_custom_map' && $requireAdmin()) {
            $activeTab = 'migration';
            $postIds   = isset($_POST['map_post_id']) && is_array($_POST['map_post_id']) ? $_POST['map_post_id'] : array();
            $customUrl = isset($_POST['map_custom_url']) && is_array($_POST['map_custom_url']) ? $_POST['map_custom_url'] : array();
            $newMap    = array();
            foreach (array_unique(array_merge(array_keys($postIds), array_keys($customUrl))) as $rawCode) {
                $code = strtoupper(preg_replace('/[^A-Za-z0-9.]/', '', (string) $rawCode));
                if ($code === '') {
                    continue;
                }
                $pid = isset($postIds[$rawCode]) ? max(0, (int) $postIds[$rawCode]) : 0;
                $url = isset($customUrl[$rawCode]) ? esc_url_raw(trim(wp_unslash((string) $customUrl[$rawCode])), array('http', 'https')) : '';
                if ($pid > 0 || $url !== '') {
                    $newMap[$code] = array(
                        'post_id'    => $pid,
                        'custom_url' => $url,
                    );
                }
            }
            update_option('pa_sinova_custom_page_map', $newMap, false);
            if (function_exists('pa_home_page_cache_mark_stale')) {
                pa_home_page_cache_mark_stale();
            }
            $notice = sprintf('Pemetaan kustom %d kriteria situs lama berhasil disimpan.', count($newMap));
        } elseif ($action === 'scan_links' && $requireAdmin()) {
            $activeTab       = 'migration';
            $scanPostId      = max(0, (int) ($_POST['scan_post_id'] ?? 0));
            $scanTargetSlug  = sanitize_key((string) ($_POST['scan_target_slug'] ?? 'lra'));
            $maxYear         = max(2028, (int) wp_date('Y') + 2);
            $scanDefaultYear = max(2017, min($maxYear, (int) ($_POST['scan_default_year'] ?? wp_date('Y'))));
            if ($scanPostId > 0) {
                $scannedLinks = pa_sinova_extract_links_from_post($scanPostId, $scanTargetSlug, $scanDefaultYear);
                $notice = sprintf('Pemindaian selesai: ditemukan %d tautan unik pada halaman/pos sumber.', count($scannedLinks));
            } else {
                $notice = 'Pilih halaman atau pos sumber terlebih dahulu untuk dipindai.';
            }
        } elseif ($action === 'import_links' && $requireAdmin() && function_exists('pa_sinova_ensure_table')) {
            $activeTab = 'migration';
            pa_sinova_ensure_table();
            global $wpdb;
            $table      = pa_sinova_table_name();
            $periodsMap = pa_sinova_all_periods_map();
            $catalogMap = function_exists('pa_sinova_module_catalog') ? pa_sinova_module_catalog() : array();
            $targetSlug = sanitize_key((string) ($_POST['import_target_slug'] ?? 'lra'));
            if (!isset($catalogMap[$targetSlug])) {
                $targetSlug = 'lra';
            }
            $selectedIdx = isset($_POST['import_rows']) && is_array($_POST['import_rows']) ? $_POST['import_rows'] : array();
            $years       = isset($_POST['row_year']) && is_array($_POST['row_year']) ? $_POST['row_year'] : array();
            $subs        = isset($_POST['row_sub']) && is_array($_POST['row_sub']) ? $_POST['row_sub'] : array();
            $pers        = isset($_POST['row_period']) && is_array($_POST['row_period']) ? $_POST['row_period'] : array();
            $titles      = isset($_POST['row_title']) && is_array($_POST['row_title']) ? $_POST['row_title'] : array();
            $urls        = isset($_POST['row_url']) && is_array($_POST['row_url']) ? $_POST['row_url'] : array();
            $srcs        = isset($_POST['row_src']) && is_array($_POST['row_src']) ? $_POST['row_src'] : array();
            $importedCnt = 0;
            $now         = current_time('mysql');
            $author      = wp_get_current_user()->display_name ?: 'WP Admin (Migrasi)';

            foreach ($selectedIdx as $rawIdx) {
                $idx      = (int) $rawIdx;
                $rawUrl   = isset($urls[$idx]) ? trim(wp_unslash((string) $urls[$idx])) : '';
                $cleanUrl = esc_url_raw($rawUrl, array('http', 'https'));
                if ($cleanUrl === '' || !preg_match('#^https?://#i', $cleanUrl)) {
                    continue;
                }
                $maxYear = max(2028, (int) wp_date('Y') + 2);
                $yr      = max(2017, min($maxYear, (int) ($years[$idx] ?? wp_date('Y'))));
                $sub = sanitize_text_field(wp_unslash((string) ($subs[$idx] ?? 'DOKUMEN')));
                if ($sub === '') {
                    $sub = 'DOKUMEN';
                }
                $per = strtoupper(sanitize_key((string) ($pers[$idx] ?? 'TAHUNAN')));
                if (!isset($periodsMap[$per])) {
                    $per = 'TAHUNAN';
                }
                $ord = (int) ($periodsMap[$per]['order'] ?? 1);
                $ttl = sanitize_text_field(wp_unslash((string) ($titles[$idx] ?? '')));
                if ($ttl === '') {
                    $ttl = trim("{$sub} " . ($periodsMap[$per]['label'] ?? $per) . " {$yr}");
                }
                $src = (isset($srcs[$idx]) && $srcs[$idx] === 'wp_pdf') ? 'wp_pdf' : 'external';

                $existingId = (int) $wpdb->get_var($wpdb->prepare(
                    "SELECT id FROM `{$table}` WHERE page_slug = %s AND year = %d AND sub_group = %s AND period_key = %s",
                    $targetSlug, $yr, $sub, $per
                ));
                $data = array(
                    'page_slug'    => $targetSlug,
                    'year'         => $yr,
                    'sub_group'    => $sub,
                    'period_key'   => $per,
                    'period_order' => $ord,
                    'title'        => $ttl,
                    'source_type'  => $src,
                    'doc_url'      => $cleanUrl,
                    'file_size_kb' => null,
                    'updated_by'   => $author,
                    'status'       => 'published',
                    'updated_at'   => $now,
                );
                if ($existingId > 0) {
                    $wpdb->update($table, $data, array('id' => $existingId));
                } else {
                    $data['created_at'] = $now;
                    $wpdb->insert($table, $data);
                }
                $importedCnt++;
            }
            if ($importedCnt > 0) {
                pa_sinova_flush_caches_for_slug($targetSlug);
                $notice = sprintf('%d dokumen berhasil diimpor ke modul %s dan langsung tersinkron ke Dashboard 35 Kriteria.', $importedCnt, $targetSlug);
            } else {
                $notice = 'Tidak ada baris tautan valid yang dipilih untuk diimpor.';
            }
        } elseif ($action === 'upload_doc' && in_array('upload', $allowedTabs, true) && function_exists('pa_sinova_ensure_table')) {
            $activeTab = 'upload';
            pa_sinova_ensure_table();
            global $wpdb;
            $table        = pa_sinova_table_name();
            $periods      = pa_sinova_all_periods_map();
            $slug         = sanitize_key((string) ($_POST['doc_slug'] ?? 'lra'));
            $allowedSlugs = pa_sinova_user_allowed_module_slugs();
            if (!empty($allowedSlugs) && !in_array($slug, $allowedSlugs, true)) {
                $notice = 'Gagal: Peran akun Anda tidak berwenang mengunggah ke modul "' . esc_html($slug) . '".';
            } else {
                $maxYear = max(2028, (int) wp_date('Y') + 2);
                $year    = max(2017, min($maxYear, (int) ($_POST['doc_year'] ?? wp_date('Y'))));
                $sub     = sanitize_text_field(wp_unslash((string) ($_POST['doc_subgroup'] ?? 'DOKUMEN')));
                if ($sub === '') {
                    $sub = 'DOKUMEN';
                }
                $per     = strtoupper(sanitize_key((string) ($_POST['doc_period'] ?? 'JAN')));
                $title   = sanitize_text_field(wp_unslash((string) ($_POST['doc_title'] ?? '')));
                $extUrl  = esc_url_raw(wp_unslash((string) ($_POST['doc_url'] ?? '')));
                $srcType = 'external';
                $fileKb  = null;

                $pdfErr = (int) ($_FILES['doc_pdf']['error'] ?? UPLOAD_ERR_NO_FILE);
                if ($pdfErr !== UPLOAD_ERR_NO_FILE && $pdfErr !== UPLOAD_ERR_OK) {
                    $notice = 'Gagal: Berkas PDF gagal diunggah ke server (periksa batas ukuran PHP upload_max_filesize).';
                } elseif (!empty($_FILES['doc_pdf']['tmp_name']) && is_uploaded_file($_FILES['doc_pdf']['tmp_name'])) {
                    $rawPdf = (string) file_get_contents($_FILES['doc_pdf']['tmp_name']);
                    $stored = pa_sinova_store_verified_pdf_bytes($rawPdf, $slug, $year, $per, $notice);
                    if (is_array($stored)) {
                        $extUrl  = $stored['url'];
                        $srcType = 'wp_pdf';
                        $fileKb  = $stored['file_kb'];
                    } else {
                        $extUrl = '';
                    }
                }

                if ($notice === '' && $extUrl !== '' && (stripos($extUrl, 'https://') === 0 || stripos($extUrl, home_url()) === 0)) {
                    $order = (int) ($periods[$per]['order'] ?? 1);
                    if ($title === '') {
                        $title = trim("{$sub} " . ($periods[$per]['label'] ?? $per) . " {$year}");
                    }
                    $now = current_time('mysql');
                    $existingId = (int) $wpdb->get_var($wpdb->prepare(
                        "SELECT id FROM `{$table}` WHERE page_slug = %s AND year = %d AND sub_group = %s AND period_key = %s",
                        $slug, $year, $sub, $per
                    ));
                    $data = array(
                        'page_slug'    => $slug,
                        'year'         => $year,
                        'sub_group'    => $sub,
                        'period_key'   => $per,
                        'period_order' => $order,
                        'title'        => $title,
                        'source_type'  => $srcType,
                        'doc_url'      => $extUrl,
                        'file_size_kb' => $fileKb,
                        'updated_by'   => wp_get_current_user()->display_name ?: 'WP Admin',
                        'status'       => 'published',
                        'updated_at'   => $now,
                    );
                    if ($existingId > 0) {
                        $wpdb->update($table, $data, array('id' => $existingId));
                    } else {
                        $data['created_at'] = $now;
                        $wpdb->insert($table, $data);
                    }
                    pa_sinova_flush_caches_for_slug($slug);
                    $nextPer = $per;
                    $modInfoTmp = function_exists('pa_sinova_module_config') ? pa_sinova_module_config($slug) : array();
                    $modPerMap  = function_exists('pa_sinova_module_periods') && !empty($modInfoTmp) ? array_keys(pa_sinova_module_periods($modInfoTmp)) : array();
                    if (!empty($modPerMap)) {
                        $curIdx = array_search($per, $modPerMap, true);
                        if ($curIdx !== false && isset($modPerMap[$curIdx + 1])) {
                            $nextPer = (string) $modPerMap[$curIdx + 1];
                        }
                    }
                    $lastUploadedDoc = array(
                        'slug'        => $slug,
                        'year'        => $year,
                        'sub'         => $sub,
                        'period'      => $per,
                        'next_period' => $nextPer,
                    );
                    $notice = "Dokumen {$slug} ({$per} {$year}) berhasil disimpan & dipublikasikan.";
                } elseif ($notice === '') {
                    $notice = 'Silakan unggah berkas PDF atau masukkan tautan HTTPS yang valid.';
                }
            }
        } elseif ($action === 'update_doc' && in_array('upload', $allowedTabs, true) && function_exists('pa_sinova_ensure_table')) {
            $activeTab = 'upload';
            pa_sinova_ensure_table();
            global $wpdb;
            $table        = pa_sinova_table_name();
            $periods      = pa_sinova_all_periods_map();
            $editId       = (int) ($_POST['edit_doc_id'] ?? 0);
            $origRow      = ($editId > 0) ? $wpdb->get_row($wpdb->prepare("SELECT * FROM `{$table}` WHERE id = %d", $editId), ARRAY_A) : null;
            $slug         = sanitize_key((string) ($_POST['doc_slug'] ?? 'lra'));
            $allowedSlugs = pa_sinova_user_allowed_module_slugs();
            if (!$origRow) {
                $notice = 'Gagal: Dokumen yang ingin diubah tidak ditemukan.';
            } elseif (!empty($allowedSlugs) && (!in_array((string) $origRow['page_slug'], $allowedSlugs, true) || !in_array($slug, $allowedSlugs, true))) {
                $notice    = 'Gagal: Peran akun Anda tidak berwenang mengubah dokumen modul tersebut.';
                $editDocId = $editId;
            } else {
                $maxYear = max(2028, (int) wp_date('Y') + 2);
                $year    = max(2017, min($maxYear, (int) ($_POST['doc_year'] ?? $origRow['year'])));
                $sub     = sanitize_text_field(wp_unslash((string) ($_POST['doc_subgroup'] ?? $origRow['sub_group'])));
                if ($sub === '') {
                    $sub = 'DOKUMEN';
                }
                $per   = strtoupper(sanitize_key((string) ($_POST['doc_period'] ?? $origRow['period_key'])));
                $title = sanitize_text_field(wp_unslash((string) ($_POST['doc_title'] ?? '')));
                $dupId = (int) $wpdb->get_var($wpdb->prepare(
                    "SELECT id FROM `{$table}` WHERE page_slug = %s AND year = %d AND sub_group = %s AND period_key = %s AND id != %d",
                    $slug, $year, $sub, $per, $editId
                ));
                if ($dupId > 0) {
                    $notice    = "Gagal: Slot ({$slug}, {$year}, {$sub}, {$per}) sudah dipakai dokumen ID #{$dupId}. Pilih modul/tahun/sub-kelompok/periode lain.";
                    $editDocId = $editId;
                } else {
                    $newUrl         = (string) ($origRow['doc_url'] ?? '');
                    $srcType        = (string) ($origRow['source_type'] ?? 'external');
                    $fileKb         = $origRow['file_size_kb'];
                    $oldPdfToDelete = '';
                    $sourceOk       = true;
                    $rawUrl         = trim(wp_unslash((string) ($_POST['doc_url'] ?? '')));
                    $pdfErr         = (int) ($_FILES['doc_pdf']['error'] ?? UPLOAD_ERR_NO_FILE);

                    if ($pdfErr !== UPLOAD_ERR_NO_FILE && $pdfErr !== UPLOAD_ERR_OK) {
                        $notice    = 'Gagal: Berkas PDF pengganti gagal diunggah ke server.';
                        $sourceOk  = false;
                        $editDocId = $editId;
                    } elseif (!empty($_FILES['doc_pdf']['tmp_name']) && is_uploaded_file($_FILES['doc_pdf']['tmp_name'])) {
                        $rawPdf = (string) file_get_contents($_FILES['doc_pdf']['tmp_name']);
                        $stored = pa_sinova_store_verified_pdf_bytes($rawPdf, $slug, $year, $per, $notice);
                        if (is_array($stored)) {
                            if (($origRow['source_type'] ?? '') === 'wp_pdf' && (string) ($origRow['doc_url'] ?? '') !== $stored['url']) {
                                $oldPdfToDelete = (string) $origRow['doc_url'];
                            }
                            $newUrl  = $stored['url'];
                            $srcType = 'wp_pdf';
                            $fileKb  = $stored['file_kb'];
                        } else {
                            $sourceOk  = false;
                            $editDocId = $editId;
                        }
                    } elseif ($rawUrl !== '' && $rawUrl !== (string) ($origRow['doc_url'] ?? '')) {
                        $candUrl = esc_url_raw($rawUrl);
                        if ($candUrl === '' || (stripos($candUrl, 'https://') !== 0 && stripos($candUrl, home_url()) !== 0)) {
                            $notice    = 'Gagal: Tautan URL pengganti harus menggunakan protokol HTTPS yang valid.';
                            $sourceOk  = false;
                            $editDocId = $editId;
                        } else {
                            if (($origRow['source_type'] ?? '') === 'wp_pdf') {
                                $oldPdfToDelete = (string) ($origRow['doc_url'] ?? '');
                            }
                            $newUrl  = $candUrl;
                            $srcType = 'external';
                            $fileKb  = null;
                        }
                    }

                    if ($sourceOk && $newUrl !== '') {
                        $order = (int) ($periods[$per]['order'] ?? 1);
                        if ($title === '') {
                            $title = trim("{$sub} " . ($periods[$per]['label'] ?? $per) . " {$year}");
                        }
                        $wpdb->update($table, array(
                            'page_slug'    => $slug,
                            'year'         => $year,
                            'sub_group'    => $sub,
                            'period_key'   => $per,
                            'period_order' => $order,
                            'title'        => $title,
                            'source_type'  => $srcType,
                            'doc_url'      => $newUrl,
                            'file_size_kb' => $fileKb,
                            'updated_by'   => wp_get_current_user()->display_name ?: 'WP Admin',
                            'updated_at'   => current_time('mysql'),
                        ), array('id' => $editId));
                        if ($oldPdfToDelete !== '' && function_exists('pa_sinova_safe_unlink_local_pdf')) {
                            pa_sinova_safe_unlink_local_pdf($oldPdfToDelete);
                        }
                        pa_sinova_flush_caches_for_slug((string) $origRow['page_slug']);
                        if ($slug !== (string) $origRow['page_slug']) {
                            pa_sinova_flush_caches_for_slug($slug);
                        }
                        $editDocId = 0;
                        $notice    = "Perubahan dokumen #{$editId} ({$slug} · {$per} {$year}) berhasil disimpan & dipublikasikan.";
                    } elseif ($sourceOk) {
                        $notice    = 'Gagal: Sumber berkas PDF atau URL dokumen tidak boleh kosong.';
                        $editDocId = $editId;
                    }
                }
            }
        } elseif ($action === 'delete_doc' && in_array('upload', $allowedTabs, true) && !empty($_POST['doc_id'])) {
            $activeTab    = 'upload';
            $allowedSlugs = pa_sinova_user_allowed_module_slugs();
            $delRes       = pa_sinova_delete_docs_by_ids(array((int) $_POST['doc_id']), $allowedSlugs);
            if ($delRes['denied'] > 0 && $delRes['deleted'] === 0) {
                $notice = 'Gagal: Peran akun Anda tidak berwenang menghapus dokumen modul tersebut.';
            } elseif ($delRes['deleted'] > 0) {
                $notice = 'Dokumen berhasil dihapus dari arsip.';
            }
        } elseif ($action === 'bulk_delete_docs' && in_array('upload', $allowedTabs, true)) {
            $activeTab    = 'upload';
            $rawDocIds    = (isset($_POST['doc_ids']) && is_array($_POST['doc_ids'])) ? $_POST['doc_ids'] : array();
            if (empty($rawDocIds)) {
                $notice = 'Gagal: Pilih minimal satu dokumen dengan mencentang kotak di samping item.';
            } else {
                $allowedSlugs = pa_sinova_user_allowed_module_slugs();
                $delRes       = pa_sinova_delete_docs_by_ids($rawDocIds, $allowedSlugs);
                if ($delRes['deleted'] > 0) {
                    $notice = $delRes['deleted'] . ' dokumen terpilih berhasil dihapus dari arsip.';
                    if ($delRes['denied'] > 0) {
                        $notice .= ' (' . $delRes['denied'] . ' item dilewati karena batas peran modul.)';
                    }
                } elseif ($delRes['denied'] > 0) {
                    $notice = 'Gagal: Peran akun Anda tidak berwenang menghapus dokumen modul yang dipilih.';
                } else {
                    $notice = 'Gagal: Tidak ada dokumen valid yang dapat dihapus.';
                }
            }
        } elseif ($action === 'save_login_hide' && $requireAdmin()) {
            $activeTab = 'security';
            $rawSlug   = wp_unslash((string) ($_POST['custom_login_slug'] ?? ''));
            $check     = pa_sinova_sanitize_login_slug($rawSlug);
            if (!$check['valid']) {
                $notice = 'Gagal: ' . $check['error'];
            } else {
                $stored = get_option('pa_sinova_starter_settings', array());
                if (!is_array($stored)) {
                    $stored = array();
                }
                $stored['custom_login_slug'] = $check['slug'];
                update_option('pa_sinova_starter_settings', $stored, false);
                if (function_exists('pa_home_page_cache_mark_stale')) {
                    pa_home_page_cache_mark_stale();
                }
                if ($check['slug'] !== '') {
                    $notice = 'Halaman login berhasil disembunyikan. URL masuk baru: ' . trailingslashit(home_url('/' . $check['slug']));
                } else {
                    $notice = 'Penyembunyian URL login dinonaktifkan; WordPress kembali memakai /wp-login.php standar.';
                }
            }
        } elseif (in_array($action, array('mm_save_all', 'mm_add_item', 'mm_delete_item', 'mm_backup_now', 'mm_reset_default', 'mm_restore_backup', 'mm_switch_primary', 'ifr_create_menu_page', 'ifr_save_mappings', 'ifr_convert_custom', 'ifr_test_url'), true) && $requireAdmin()) {
            $activeTab = (strpos($action, 'ifr_') === 0) ? 'iframes' : 'menus';
            if (function_exists('pa_sinova_mm_handle_action')) {
                $mmMsg = pa_sinova_mm_handle_action($action);
                if ($mmMsg !== null) {
                    $notice = $mmMsg;
                }
            }
        } elseif ($action === 'save_content_studio' && $requireAdmin()) {
            $activeTab = 'content_studio';
            if (function_exists('pa_sinova_handle_content_studio_action')) {
                $notice = pa_sinova_handle_content_studio_action();
            }
        } elseif (in_array($action, array('joomla_wizard_scan', 'joomla_wizard_apply', 'joomla_wizard_rollback'), true) && $requireAdmin()) {
            $activeTab = 'migration';
            if (function_exists('pa_sinova_handle_joomla_wizard_action')) {
                $jwMsg = pa_sinova_handle_joomla_wizard_action($action);
                if ($jwMsg !== null) {
                    $notice = $jwMsg;
                }
            }
        } elseif (in_array($action, array('sv_save', 'sv_apply', 'sv_delete', 'sv_dismiss_notice'), true) && in_array('survey', $allowedTabs, true)) {
            $activeTab = 'survey';
            if (function_exists('pa_sv_handle_action')) {
                $svMsg = pa_sv_handle_action($action);
                if ($svMsg !== null) {
                    $notice = $svMsg;
                }
            }
        } elseif ($action === 'save_struktur_organisasi' && in_array('struktur', $allowedTabs, true)) {
            $activeTab = 'struktur';
            $cur = pa_sinova_get_settings();
            $mode = sanitize_key((string) ($_POST['struktur_mode'] ?? 'image'));
            if (!in_array($mode, array('image', 'simtepa', 'auto_pegawai', 'custom_html'), true)) {
                $mode = 'image';
            }
            $canRaw = current_user_can('unfiltered_html');
            $rawHtml = isset($_POST['struktur_custom_html']) ? wp_unslash((string) $_POST['struktur_custom_html']) : '';
            $cleanHtml = trim((string) str_ireplace(array('<?php', '<?='), '', $rawHtml));
            if (!$canRaw) {
                $cleanHtml = wp_kses_post($cleanHtml);
            }
            $strSimUrl  = esc_url_raw(trim(wp_unslash((string) ($_POST['struktur_simtepa_url'] ?? ($cur['struktur_simtepa_url'] ?? '')))), array('http', 'https'));
            $strSimAuto = !empty($_POST['struktur_simtepa_autosync']) ? '1' : '0';
            $cur['struktur_mode']             = $mode;
            $cur['struktur_image_url']        = esc_url_raw(trim(wp_unslash((string) ($_POST['struktur_image_url'] ?? ''))), array('http', 'https'));
            $cur['struktur_caption']          = sanitize_text_field(wp_unslash((string) ($_POST['struktur_caption'] ?? '')));
            $cur['struktur_simtepa_url']      = $strSimUrl;
            $cur['struktur_simtepa_autosync'] = $strSimAuto;
            $cur['struktur_custom_html']      = $cleanHtml;
            update_option('pa_sinova_starter_settings', $cur, false);
            $GLOBALS['pa_sinova_settings_memo'] = null;
            if (function_exists('pa_portal_maybe_schedule_simtepa_struktur_sync')) {
                pa_portal_maybe_schedule_simtepa_struktur_sync();
            }
            $notice = 'Pengaturan Bagan Struktur Organisasi berhasil disimpan (cache dibersihkan).';
            if ($mode === 'simtepa' && $strSimUrl !== '' && function_exists('pa_portal_sync_simtepa_struktur')) {
                $syncStr = pa_portal_sync_simtepa_struktur(true);
                if (!empty($syncStr['message'])) {
                    $notice = (string) $syncStr['message'];
                }
            }
            pa_sinova_purge_html_cache_files();
            if (function_exists('pa_home_page_cache_mark_stale')) {
                pa_home_page_cache_mark_stale();
            }
        } elseif ($action === 'apply_struktur_shortcode' && $requireAdmin()) {
            $activeTab = 'struktur';
            $strPage = pa_sinova_find_existing_page('struktur-organisasi');
            if ($strPage instanceof WP_Post) {
                $curBody = (string) $strPage->post_content;
                if (stripos($curBody, '[pa_struktur_organisasi') !== false) {
                    $notice = 'Halaman Struktur Organisasi sudah terhubung dengan [pa_struktur_organisasi].';
                } elseif (stripos($curBody, '[LENGKAPI') !== false || trim(wp_strip_all_tags($curBody)) === '' || strlen(trim(wp_strip_all_tags($curBody))) < 80) {
                    wp_update_post(array(
                        'ID'           => $strPage->ID,
                        'post_content' => "<h2>Bagan Struktur Organisasi</h2>\n<p>Bagan struktur organisasi resmi satuan kerja.</p>\n[pa_struktur_organisasi]",
                    ));
                    pa_sinova_purge_html_cache_files();
                    $notice = 'Halaman Struktur Organisasi berhasil dihubungkan ke [pa_struktur_organisasi] secara aman.';
                } else {
                    wp_update_post(array(
                        'ID'           => $strPage->ID,
                        'post_content' => $curBody . "\n\n[pa_struktur_organisasi]",
                    ));
                    pa_sinova_purge_html_cache_files();
                    $notice = 'Shortcode [pa_struktur_organisasi] ditambahkan di bawah konten lama tanpa menghapus isi sebelumnya.';
                }
            } else {
                $newPid = wp_insert_post(array(
                    'post_type'    => 'page',
                    'post_status'  => 'publish',
                    'post_title'   => 'Struktur Organisasi',
                    'post_name'    => 'struktur-organisasi',
                    'post_content' => "<h2>Bagan Struktur Organisasi</h2>\n[pa_struktur_organisasi]",
                ), true);
                pa_sinova_purge_html_cache_files();
                $notice = (!is_wp_error($newPid) && $newPid > 0)
                    ? 'Laman Struktur Organisasi berhasil dibuat dengan [pa_struktur_organisasi].'
                    : 'Gagal membuat laman Struktur Organisasi.';
            }
        } elseif ($action === 'toggle_ai_bot_php' && $requireAdmin()) {
            $activeTab = 'security';
            $cur = pa_sinova_get_settings();
            $cur['block_ai_bots'] = !empty($_POST['block_ai_bots']) ? '1' : '0';
            update_option('pa_sinova_starter_settings', $cur, false);
            pa_sinova_purge_html_cache_files();
            $notice = $cur['block_ai_bots'] === '1'
                ? 'Proteksi Anti-AI Crawler Bot (Early PHP + robots.txt + Rate Limit Pencarian) DIAKTIFKAN.'
                : 'Proteksi Anti-AI Crawler Bot di PHP & robots.txt DINONAKTIFKAN.';
        } elseif ($action === 'toggle_ai_bot_htaccess' && $requireAdmin()) {
            $activeTab = 'security';
            $enableHt  = ($_POST['ht_enable'] ?? '1') === '1';
            $htRes     = pa_starter_htaccess_toggle_ai_bot($enableHt);
            $notice    = (string) ($htRes['message'] ?? 'Operasi .htaccess selesai.');
        } elseif ($action === 'telemetry_opt_in_enable' && $requireAdmin()) {
            $retTab    = isset($_POST['return_tab']) ? sanitize_key((string) $_POST['return_tab']) : '';
            $activeTab = ($retTab !== '' && in_array($retTab, $allowedTabs, true)) ? $retTab : 'security';
            $stored    = get_option('pa_sinova_starter_settings', array());
            if (!is_array($stored)) {
                $stored = array();
            }
            $stored['telemetry_opt_in'] = '1';
            update_option('pa_sinova_starter_settings', $stored, false);
            delete_option('pa_sinova_telemetry_optout_forever');
            update_option('pa_sinova_telemetry_dismissed_ver', (string) PA_SINOVA_STARTER_VERSION, false);
            update_option('pa_sinova_telemetry_dismissed', true, false);
            if (!wp_next_scheduled('pa_sinova_weekly_telemetry_ping')) {
                wp_schedule_event(time() + HOUR_IN_SECONDS, 'weekly', 'pa_sinova_weekly_telemetry_ping');
            }
            $pingRes = pa_sinova_telemetry_send_ping(true);
            if (!empty($pingRes['ok'])) {
                $notice = 'Terima kasih! Satker Anda berhasil didaftarkan ke Direktori Komunitas PA SINOVA (hanya 4 info publik, bisa dibatalkan kapan saja di tab Keamanan).';
            } elseif (($pingRes['reason'] ?? '') === 'local_dev') {
                $notice = 'Opt-In Direktori Komunitas aktif. Ping otomatis akan dikirim saat situs menggunakan domain publik (host lokal/dev dilewati).';
            } else {
                $notice = 'Opt-In Direktori Komunitas diaktifkan, namun ping awal ke server direktori belum berhasil. Buka tab Keamanan lalu klik "Sinkronkan Status Sekarang" atau pastikan hosting mengizinkan koneksi keluar ke *.workers.dev.';
            }
        } elseif ($action === 'telemetry_opt_in_dismiss' && $requireAdmin()) {
            $retTab    = isset($_POST['return_tab']) ? sanitize_key((string) $_POST['return_tab']) : '';
            $activeTab = ($retTab !== '' && in_array($retTab, $allowedTabs, true)) ? $retTab : 'compliance';
            update_option('pa_sinova_telemetry_dismissed_ver', (string) PA_SINOVA_STARTER_VERSION, false);
            $notice = 'Ajakan Direktori Komunitas ditutup untuk versi ini (akan diingatkan kembali saat update versi berikutnya).';
        } elseif ($action === 'telemetry_opt_in_dismiss_forever' && $requireAdmin()) {
            $retTab    = isset($_POST['return_tab']) ? sanitize_key((string) $_POST['return_tab']) : '';
            $activeTab = ($retTab !== '' && in_array($retTab, $allowedTabs, true)) ? $retTab : 'compliance';
            update_option('pa_sinova_telemetry_optout_forever', true, false);
            update_option('pa_sinova_telemetry_dismissed_ver', (string) PA_SINOVA_STARTER_VERSION, false);
            update_option('pa_sinova_telemetry_dismissed', true, false);
            $notice = 'Ajakan Direktori Komunitas dinonaktifkan permanen. Anda tetap bisa mendaftar kapan saja melalui tab Keamanan.';
        } elseif ($action === 'telemetry_opt_in_disable' && $requireAdmin()) {
            $retTab    = isset($_POST['return_tab']) ? sanitize_key((string) $_POST['return_tab']) : '';
            $activeTab = ($retTab !== '' && in_array($retTab, $allowedTabs, true)) ? $retTab : 'security';
            $stored    = get_option('pa_sinova_starter_settings', array());
            if (!is_array($stored)) {
                $stored = array();
            }
            $stored['telemetry_opt_in'] = '0';
            update_option('pa_sinova_starter_settings', $stored, false);
            update_option('pa_sinova_telemetry_optout_forever', true, false);
            update_option('pa_sinova_telemetry_dismissed_ver', (string) PA_SINOVA_STARTER_VERSION, false);
            update_option('pa_sinova_telemetry_dismissed', true, false);
            pa_sinova_telemetry_unregister();
            $notice = 'Pendaftaran Direktori Komunitas PA SINOVA DINONAKTIFKAN dan permintaan penghapusan entri satker telah dikirim.';
        } elseif ($action === 'telemetry_ping_now' && $requireAdmin()) {
            $activeTab = 'security';
            if (!pa_sinova_telemetry_is_enabled()) {
                $notice = 'Gagal: Direktori Komunitas masih nonaktif. Klik Setuju & Daftarkan terlebih dahulu.';
            } else {
                $pingRes = pa_sinova_telemetry_send_ping(true);
                if (!empty($pingRes['ok'])) {
                    $notice = 'Status versi satker berhasil disinkronkan ke Direktori Komunitas PA SINOVA.';
                } elseif (($pingRes['reason'] ?? '') === 'local_dev') {
                    $notice = 'Host lokal/dev terdeteksi — sinkronisasi dilewati agar tidak mengotori data produksi.';
                } else {
                    $notice = 'Gagal menyinkronkan saat ini; jadwal mingguan tetap aktif dan akan mencoba ulang.';
                }
            }
        }
    }

    $cfg          = pa_sinova_get_settings();
    $catalog      = function_exists('pa_sinova_module_catalog') ? pa_sinova_module_catalog() : array();
    $allowedSlugs = pa_sinova_user_allowed_module_slugs();
    $uploadCatalog = empty($allowedSlugs)
        ? $catalog
        : array_intersect_key($catalog, array_flip($allowedSlugs));
    if (empty($uploadCatalog)) {
        $uploadCatalog = $catalog;
    }
    $periods    = function_exists('pa_sinova_all_periods_map') ? pa_sinova_all_periods_map() : array();
    $audit      = pa_sinova_full_audit_report();
    $report     = $audit['base'];
    $uploadKeys = array_keys($uploadCatalog);
    $preSlug    = isset($_GET['doc_slug']) ? sanitize_key((string) $_GET['doc_slug']) : ($uploadKeys[0] ?? 'lra');
    if (!isset($uploadCatalog[$preSlug]) && !empty($uploadKeys)) {
        $preSlug = $uploadKeys[0];
    }
    $tabBaseUrl    = admin_url('admin.php?page=pa-sinova-starter&tab=');
    $exportNonce   = wp_create_nonce('pa_sinova_export_nonce');
    $exportCsvUrl  = admin_url('admin.php?page=pa-sinova-starter&pa_sinova_export=csv&_wpnonce=' . rawurlencode($exportNonce));
    $exportJsonUrl = admin_url('admin.php?page=pa-sinova-starter&pa_sinova_export=json&_wpnonce=' . rawurlencode($exportNonce));
    $exportUrlMapUrl = admin_url('admin.php?page=pa-sinova-starter&pa_sinova_export=urlmap&_wpnonce=' . rawurlencode($exportNonce));
    $tabLabels     = array(
        'compliance'     => 'Dashboard 3 Pilar &amp; 35 Kriteria (' . $audit['weighted_total'] . ')',
        'homepage'       => 'Tampilan Beranda',
        'menus'          => 'Kelola Menu &amp; Sub-Menu',
        'iframes'        => 'Sematan Iframe &amp; Tautan Menu',
        'footer'         => 'Identitas Satker &amp; Footer',
        'content_studio' => 'Pengaturan Lanjutan (IT) · Desain Postingan &amp; KangDevlp',
        'settings'       => 'Identitas Satker &amp; Footer',
        'upload'         => 'Upload &amp; Kelola Dokumen',
        'survey'         => 'Pembaruan Cepat Survei (SKM, SPAK &amp; SPKP)',
        'data'           => 'Data Operasional &amp; Publikasi',
        'struktur'       => 'Bagan Struktur Organisasi',
        'migration'      => 'Pengaturan Lanjutan (IT) · Setup &amp; Migrasi',
        'security'       => 'Pengaturan Lanjutan (IT) · Keamanan &amp; Akses Admin',
        'advanced'       => 'Pengaturan Lanjutan (IT)',
    );
    if ($activeTab === 'footer') {
        $activeTab = 'settings';
    }
    $updInfo    = current_user_can('manage_options') ? pa_sinova_github_check_update(false) : array('has_update' => false);
    $rbMeta     = current_user_can('manage_options') ? get_option('pa_sinova_last_update_backup', array()) : array();
    $hasRb      = is_array($rbMeta)
        && !empty($rbMeta['to_version'])
        && empty($rbMeta['dismissed'])
        && version_compare((string) $rbMeta['to_version'], PA_SINOVA_STARTER_VERSION, '>=');
    $curRecType = ($activeTab === 'data' && isset($_GET['rec_type'])) ? sanitize_key((string) $_GET['rec_type']) : '';
    $satkerLbl  = pa_sinova_satker_name();
    $isAdm      = current_user_can('manage_options');
    $isItGroup  = in_array($activeTab, array('advanced', 'content_studio', 'migration', 'security'), true);
    ?>
    <style>
        .pa-adm-shell{display:grid;grid-template-columns:232px minmax(0,1fr);gap:0;margin:14px 16px 24px 0;background:#f4f7f5;border:1px solid #cbd5e1;border-radius:14px;overflow:visible;box-shadow:0 10px 28px -16px rgba(2,44,34,.22);transition:grid-template-columns .18s ease}
        @media(max-width:960px){.pa-adm-shell{grid-template-columns:1fr}}
        .pa-adm-side{background:linear-gradient(180deg,#033022 0%,#04422f 100%);color:#e6f4ee;padding:14px 12px;display:flex;flex-direction:column;gap:10px;border-radius:13px 0 0 13px;position:relative;z-index:20}
        @media(max-width:960px){.pa-adm-side{border-radius:13px 13px 0 0}}
        .pa-adm-brand{display:flex;align-items:center;gap:10px;padding:2px 6px 10px;border-bottom:1px solid rgba(255,255,255,.12);order:1}
        .pa-adm-brand-txt{min-width:0}
        .pa-adm-emblem{width:34px;height:34px;border-radius:9px;background:linear-gradient(135deg,#C9A227,#E5C158);color:#022c22;font-weight:900;font-size:13px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;overflow:hidden}
        .pa-adm-emblem.has-logo{background:#fff;padding:2px;box-sizing:border-box}
        .pa-adm-emblem img{width:100%;height:100%;object-fit:contain;display:block}
        .pa-adm-layout-ctrls{display:flex;gap:6px;align-items:center;order:2}
        .pa-adm-ctrl-btn{flex:1 1 0;display:inline-flex;align-items:center;justify-content:center;gap:5px;padding:6px 8px;border-radius:8px;border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.08);color:#ecfdf5;font-size:11.5px;font-weight:700;cursor:pointer;line-height:1.2;transition:background-color .15s,border-color .15s,color .15s;white-space:nowrap}
        .pa-adm-ctrl-btn:hover,.pa-adm-ctrl-btn:focus-visible{background:rgba(229,193,88,.22);border-color:#E5C158;color:#fff;outline:none}
        .pa-adm-cols-2{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.35fr);gap:20px;align-items:start}
        .pa-adm-cols-set{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(0,0.9fr);gap:20px;align-items:start}
        .pa-adm-cols-2>*, .pa-adm-cols-set>*{min-width:0;max-width:100%}
        .pa-table-responsive{width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch}
        .pa-filter-pills{display:flex;flex-wrap:wrap;gap:5px;align-items:center}
        @media(max-width:1260px){.pa-adm-cols-2,.pa-adm-cols-set{grid-template-columns:1fr;gap:16px}}
        .pa-adm-brand strong{display:block;font-size:13px;line-height:1.25;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .pa-adm-brand span{display:block;font-size:11px;color:#a7f3d0}
        .pa-adm-grp-lbl{font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#86efac;opacity:.75;padding:7px 10px 3px}
        .pa-adm-nav{display:flex;flex-direction:column;gap:2px;order:3}
        .pa-adm-nav a{position:relative;display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 10px;border-radius:8px;color:#d1fae5;text-decoration:none;font-size:12.5px;font-weight:600;transition:background-color .15s,color .15s}
        .pa-adm-nav-link-in{display:inline-flex;align-items:center;gap:8px;min-width:0}
        .pa-adm-nav-ico{display:inline-flex;align-items:center;justify-content:center;width:16px;height:16px;flex-shrink:0;opacity:.92}
        .pa-adm-nav-label{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pa-adm-nav-badge{padding:1px 6px;border-radius:999px;background:rgba(255,255,255,.14);color:#ecfdf5;font-size:10.5px;font-weight:800;flex-shrink:0}
        .pa-adm-nav a:hover{background:rgba(255,255,255,.1);color:#fff}
        .pa-adm-nav a.is-active{background:rgba(229,193,88,.2);color:#E5C158;box-shadow:inset 3px 0 0 #E5C158;font-weight:700}
        .pa-adm-nav a.is-active .pa-adm-nav-badge{background:#E5C158;color:#022c22}
        .pa-adm-nav-horizontal{display:none;order:2;flex:1 1 auto;flex-wrap:wrap;align-items:center;gap:5px;min-width:0}
        .pa-tnav-link,.pa-tnav-btn{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:8px;border:1px solid transparent;background:rgba(255,255,255,.07);color:#e6f4ee !important;font-size:12px;font-weight:700;text-decoration:none !important;cursor:pointer;line-height:1.25;transition:background-color .15s,border-color .15s,color .15s;white-space:nowrap}
        .pa-tnav-link:hover,.pa-tnav-btn:hover,.pa-tnav-btn[aria-expanded="true"]{background:rgba(255,255,255,.15);color:#fff !important;border-color:rgba(255,255,255,.22)}
        .pa-tnav-link.is-active,.pa-tnav-btn.has-active{background:rgba(229,193,88,.22);border-color:rgba(229,193,88,.6);color:#E5C158 !important}
        .pa-tnav-caret{font-size:10px;opacity:.82;margin-left:1px}
        .pa-tnav-drop{position:relative}
        .pa-tnav-menu{position:absolute;top:calc(100% + 7px);left:0;min-width:225px;background:#fff;border:1px solid #cbd5e1;border-top:3px solid #056e4f;border-radius:11px;padding:6px;box-shadow:0 18px 38px rgba(2,44,34,.24);z-index:99992;display:flex;flex-direction:column;gap:2px}
        .pa-tnav-menu.align-right{left:auto;right:0}
        .pa-tnav-menu[hidden]{display:none !important}
        .pa-tnav-menu a{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 10px;border-radius:8px;color:#0f172a !important;text-decoration:none !important;font-size:12.5px;font-weight:600;transition:background-color .12s,color .12s}
        .pa-tnav-menu a:hover{background:#f0fdf4;color:#043927 !important}
        .pa-tnav-menu a.is-active{background:#ecfdf5;color:#043927 !important;font-weight:800;box-shadow:inset 3px 0 0 #C9A227}
        .pa-adm-shell.is-nav-top{grid-template-columns:minmax(0,1fr)}
        .pa-adm-shell.is-nav-top .pa-adm-side{background:linear-gradient(90deg,#033022 0%,#05563d 100%);padding:10px 16px;flex-direction:row;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px 14px;border-radius:13px 13px 0 0}
        .pa-adm-shell.is-nav-top .pa-adm-brand{border-bottom:0;border-right:1px solid rgba(255,255,255,.15);padding:0 14px 0 0}
        .pa-adm-shell.is-nav-top .pa-adm-brand strong{max-width:170px}
        .pa-adm-shell.is-nav-top .pa-adm-nav-vertical{display:none}
        .pa-adm-shell.is-nav-top .pa-adm-nav-horizontal{display:flex}
        .pa-adm-shell.is-nav-top .pa-adm-layout-ctrls{order:3;margin-left:auto}
        .pa-adm-shell.is-nav-top #pa-nav-collapse-btn{display:none}
        @media(max-width:960px){
            #pa-nav-collapse-btn{display:none !important}
            .pa-adm-shell.is-nav-top .pa-adm-brand{border-right:0;padding-right:0}
        }
        @media(min-width:961px){
            .pa-adm-shell.is-side-collapsed:not(.is-nav-top){grid-template-columns:64px minmax(0,1fr)}
            .pa-adm-shell.is-side-collapsed:not(.is-nav-top) .pa-adm-side{padding:12px 8px;align-items:center}
            .pa-adm-shell.is-side-collapsed:not(.is-nav-top) .pa-adm-brand{justify-content:center;padding:0 0 10px;width:100%}
            .pa-adm-shell.is-side-collapsed:not(.is-nav-top) .pa-adm-brand-txt{display:none}
            .pa-adm-shell.is-side-collapsed:not(.is-nav-top) .pa-adm-layout-ctrls{flex-direction:column;width:100%}
            .pa-adm-shell.is-side-collapsed:not(.is-nav-top) .pa-adm-ctrl-btn{width:100%;padding:6px}
            .pa-adm-shell.is-side-collapsed:not(.is-nav-top) .pa-adm-ctrl-lbl{display:none}
            .pa-adm-shell.is-side-collapsed:not(.is-nav-top) .pa-adm-grp-lbl{height:1px;width:72%;padding:0;margin:6px auto;background:rgba(255,255,255,.16);font-size:0;line-height:0;overflow:hidden}
            .pa-adm-shell.is-side-collapsed:not(.is-nav-top) .pa-adm-nav-vertical{width:100%;align-items:center}
            .pa-adm-shell.is-side-collapsed:not(.is-nav-top) .pa-adm-nav-vertical a{width:42px;height:38px;padding:0;justify-content:center}
            .pa-adm-shell.is-side-collapsed:not(.is-nav-top) .pa-adm-nav-vertical .pa-adm-nav-label,
            .pa-adm-shell.is-side-collapsed:not(.is-nav-top) .pa-adm-nav-vertical .pa-adm-nav-badge{display:none}
            .pa-adm-shell.is-side-collapsed:not(.is-nav-top) .pa-adm-nav-vertical a[data-nav-label]::after{content:attr(data-nav-label);position:absolute;left:calc(100% + 10px);top:50%;transform:translateY(-50%) translateX(-4px);padding:6px 10px;border-radius:7px;background:#022c22;color:#f8fafc;border:1px solid #C9A227;font-size:12px;font-weight:700;white-space:nowrap;box-shadow:0 10px 24px rgba(2,44,34,.28);opacity:0;pointer-events:none;transition:opacity .14s,transform .14s;z-index:99990}
            .pa-adm-shell.is-side-collapsed:not(.is-nav-top) .pa-adm-nav-vertical a[data-nav-label]:hover::after,
            .pa-adm-shell.is-side-collapsed:not(.is-nav-top) .pa-adm-nav-vertical a[data-nav-label]:focus-visible::after{opacity:1;transform:translateY(-50%) translateX(0)}
        }
        .pa-adm-main{padding:18px 22px 24px;min-width:0;border-radius:0 13px 13px 0}
        @media(max-width:960px){.pa-adm-main{border-radius:0 0 13px 13px}}
        .pa-adm-shell.is-nav-top .pa-adm-main{border-radius:0 0 13px 13px}
        .pa-adm-topbar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding-bottom:14px;margin-bottom:16px;border-bottom:1px solid #dbe5df}
        .pa-adm-topbar h1{margin:0;padding:0;font-size:20px;font-weight:800;color:#043927;display:inline-flex;align-items:center;gap:8px}
        .pa-adm-top-actions{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
        .pa-adm-ver-wrap{position:relative;display:inline-flex;align-items:center}
        .pa-adm-ver{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:999px;background:#ecfdf5;border:1.5px solid #86efac;color:#043927;font-size:12px;font-weight:800;cursor:pointer;transition:background-color .15s,border-color .15s,box-shadow .15s}
        .pa-adm-ver:hover{background:#dcfce7;border-color:#056e4f;box-shadow:0 3px 10px rgba(4,57,39,.12)}
        .pa-adm-ver.has-upd{background:#fffbeb;border-color:#f59e0b;color:#92400e}
        .pa-adm-ver-dot{width:8px;height:8px;border-radius:50%;background:#16a34a;flex-shrink:0}
        .pa-adm-ver.has-upd .pa-adm-ver-dot{background:#f59e0b;box-shadow:0 0 0 3px rgba(245,158,11,.25)}
        .pa-ver-popover{position:absolute;top:calc(100% + 8px);right:0;width:min(340px,90vw);background:#fff;border:1.5px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:12px;padding:14px 16px;box-shadow:0 18px 42px rgba(2,44,34,.22);z-index:99996;text-align:left}
        .pa-ver-popover[hidden]{display:none !important}
        .pa-ver-hover-card{position:absolute;top:calc(100% + 9px);right:0;width:min(260px,calc(100vw - 32px));background:#022c22;color:#ecfdf5;border:1.5px solid #C9A227;border-top:3px solid #E5C158;border-radius:11px;padding:11px 13px;box-shadow:0 18px 36px rgba(2,44,34,.34);z-index:99995;text-align:left;opacity:0;visibility:hidden;transform:translateY(4px);pointer-events:none;transition:opacity .15s ease,transform .15s ease,visibility .15s ease}
        .pa-ver-hover-card::before{content:"";position:absolute;left:0;right:0;top:-12px;height:12px}
        .pa-adm-ver-wrap:hover .pa-ver-hover-card,.pa-adm-ver-wrap:focus-within .pa-ver-hover-card{opacity:1;visibility:visible;transform:translateY(0);pointer-events:auto}
        .pa-adm-ver-wrap.is-pop-open .pa-ver-hover-card{opacity:0 !important;visibility:hidden !important;pointer-events:none !important}
        .pa-ver-hover-head{font-size:12px;font-weight:800;color:#fde68a;padding-bottom:6px;margin-bottom:6px;border-bottom:1px solid rgba(201,162,39,.28)}
        .pa-ver-hover-list{margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:4px;font-size:11.5px;line-height:1.38;color:#d1fae5}
        .pa-ver-hover-foot{margin-top:8px;padding-top:6px;border-top:1px solid rgba(167,243,208,.18);font-size:11px}
        .pa-ver-hover-foot a{color:#fde68a;font-weight:700;text-decoration:none}
        .pa-ver-hover-foot a:hover{text-decoration:underline}
        @media(max-width:640px){.pa-ver-hover-card{right:auto;left:0}}
        .pa-banner-close{background:transparent;border:1px solid #cbd5e1;border-radius:6px;width:26px;height:26px;display:inline-flex;align-items:center;justify-content:center;color:#475569;font-size:14px;font-weight:800;cursor:pointer;padding:0;line-height:1}
        .pa-banner-close:hover{background:#e2e8f0;color:#0f172a;border-color:#94a3b8}
        .pa-dash-tabs{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px;margin-bottom:16px;padding:8px;background:#e6eee9;border:1.5px solid #cbd5e1;border-radius:13px}
        .pa-dash-tab{display:inline-flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 14px;border-radius:10px;border:1.5px solid #cbd5e1;background:#ffffff;color:#1e293b;font-size:12.5px;font-weight:800;cursor:pointer;box-shadow:0 2px 5px rgba(2,44,34,.06);transition:background-color .15s,color .15s,border-color .15s,transform .12s,box-shadow .15s}
        .pa-dash-tab:hover{background:#f0fdf4;color:#043927;border-color:#056e4f;transform:translateY(-1px);box-shadow:0 5px 12px rgba(2,44,34,.1)}
        .pa-dash-tab.is-active{background:linear-gradient(135deg,#033022 0%,#056e4f 100%);color:#fff;border-color:#C9A227;box-shadow:0 6px 14px rgba(2,44,34,.22)}
        .pa-crit-url{display:block;max-height:0;opacity:0;overflow:hidden;margin-top:0;transition:opacity .16s ease,max-height .16s ease,margin-top .16s ease}
        .pa-crit-row:hover .pa-crit-url,.pa-crit-row:focus-within .pa-crit-url{max-height:44px;opacity:1;margin-top:4px}
        @media(hover:none){.pa-crit-row:active .pa-crit-url,.pa-crit-row:focus-within .pa-crit-url{max-height:44px;opacity:1;margin-top:4px}}
        .pa-it-subnav{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;padding:8px;background:#e6eee9;border:1.5px solid #cbd5e1;border-radius:12px}
        .pa-it-subbtn{display:inline-flex;align-items:center;gap:6px;padding:9px 14px;border-radius:9px;border:1.5px solid #cbd5e1;background:#fff;color:#1e293b !important;font-size:12.5px;font-weight:700;text-decoration:none !important;box-shadow:0 1px 4px rgba(2,44,34,.05);transition:border-color .15s,background-color .15s,color .15s}
        .pa-it-subbtn:hover{border-color:#056e4f;background:#f0fdf4;color:#043927 !important}
        .pa-it-subbtn.is-active{background:linear-gradient(135deg,#033022 0%,#056e4f 100%);border-color:#C9A227;color:#fff !important;box-shadow:0 4px 12px rgba(2,44,34,.18)}
        .pa-ticker-live-prev{display:flex;align-items:center;gap:10px;padding:8px 12px;border-radius:10px;background:#f4faf7;border:1px solid #d5e6dc;border-left:4px solid #056e4f;margin-bottom:14px;overflow:hidden;font-size:12px;color:#043927}
        .pa-ticker-live-tag{padding:2px 8px;border-radius:5px;background:#056e4f;color:#fff;font-size:10.5px;font-weight:800;white-space:nowrap;flex-shrink:0}
        .pa-ticker-live-vp{flex:1 1 auto;min-width:0;overflow:hidden}
        .pa-ticker-live-trk{display:inline-flex;width:max-content;animation:paAdmMarquee 22s linear infinite}
        .pa-ticker-live-prev:hover .pa-ticker-live-trk{animation-play-state:paused}
        .pa-ticker-live-txt{white-space:nowrap;padding-right:48px;font-weight:600}
        @keyframes paAdmMarquee{0%{transform:translate3d(0,0,0)}100%{transform:translate3d(-50%,0,0)}}
        .pa-footer-link-row{display:grid;grid-template-columns:1fr 1.35fr auto;gap:6px;align-items:center;margin-bottom:6px}
        @media(max-width:720px){.pa-footer-link-row{grid-template-columns:1fr}}
        .pa-adm-tip{position:relative;display:inline-flex;align-items:center;justify-content:center;width:17px;height:17px;border-radius:50%;border:1px solid #C9A227;color:#6e5204;background:#fffbeb;font:800 11px/1 Georgia,serif;font-style:italic;cursor:help;vertical-align:middle;margin-left:4px}
        .pa-adm-tip::after{content:attr(data-tip);position:absolute;left:50%;bottom:calc(100% + 8px);transform:translateX(-50%) translateY(4px);width:max-content;max-width:270px;padding:7px 10px;border-radius:8px;background:#022c22;color:#f8fafc;font:600 11.5px/1.4 system-ui,sans-serif;font-style:normal;text-align:left;white-space:normal;box-shadow:0 10px 24px rgba(0,0,0,.24);opacity:0;pointer-events:none;transition:opacity .15s,transform .15s;z-index:99999}
        .pa-adm-tip:hover::after,.pa-adm-tip:focus-visible::after{opacity:1;transform:translateX(-50%) translateY(0)}
        .pa-adm-banner{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:10px 14px;border-radius:10px;margin-bottom:14px;font-size:12.5px}
        .pa-adm-banner-warn{background:#fffbeb;border:1px solid #fcd34d;color:#78350f}
        .pa-adm-banner-danger{background:#fef2f2;border:1px solid #fca5a5;color:#991b1b}
        .pa-adm-banner-ok{background:#f0fdf4;border:1px solid #86efac;color:#14532d}
        .pa-adm-banner-info{background:#f8fafc;border:1px solid #cbd5e1;color:#334155}
        .pa-btn-dirty{background:#b45309 !important;border-color:#92400e !important;box-shadow:0 0 0 3px rgba(245,158,11,.28)}
        .pa-grid-toolbar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;background:#fff;border:1px solid #cbd5e1;border-radius:12px;padding:12px 16px;margin-bottom:14px}
        .pa-grid-board-wrap{background:#e9eeec;border:1px solid #cbd5e1;border-radius:14px;padding:14px;margin-bottom:18px;overflow-x:auto}
        .pa-grid-col-nums{display:grid;grid-template-columns:repeat(12,minmax(52px,1fr));gap:10px;margin-bottom:8px;text-align:center;font-size:11px;font-weight:700;color:#64748b}
        .pa-grid-canvas{position:relative;display:grid;grid-template-columns:repeat(12,minmax(52px,1fr));grid-auto-rows:84px;gap:10px;min-height:460px;background-image:linear-gradient(to right,rgba(5,110,79,.07) 1px,transparent 1px),linear-gradient(to bottom,rgba(5,110,79,.07) 1px,transparent 1px);background-size:calc((100% + 10px) / 12) 94px;border-radius:10px;padding:2px}
        .pa-gb-card{position:relative;background:#fff;border:1.5px solid #cbd5e1;border-radius:12px;padding:10px 12px;display:flex;flex-direction:column;justify-content:space-between;cursor:grab;user-select:none;box-shadow:0 3px 10px rgba(2,44,34,.06);transition:border-color .14s,box-shadow .14s,opacity .14s;overflow:hidden}
        .pa-gb-card:hover{border-color:#056e4f}
        .pa-gb-card.is-selected{border-color:#C9A227;box-shadow:0 0 0 3px rgba(201,162,39,.26)}
        .pa-gb-card.is-hidden-blk{opacity:.48;background:#f1f5f9;border-style:dashed}
        .pa-gb-card.is-dragging{opacity:.85;z-index:30;cursor:grabbing;box-shadow:0 14px 28px rgba(2,44,34,.22)}
        .pa-gb-head{display:flex;align-items:flex-start;justify-content:space-between;gap:6px}
        .pa-gb-title{font-size:13px;font-weight:800;color:#0f172a;line-height:1.25;display:flex;align-items:center;gap:6px;min-width:0}
        .pa-gb-title span:last-child{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pa-gb-sub{font-size:11px;color:#64748b;margin-top:2px}
        .pa-gb-meta{display:flex;align-items:center;justify-content:space-between;gap:6px;font-size:11px;font-weight:700;color:#475569}
        .pa-gb-size{padding:1px 7px;border-radius:999px;background:#f1f5f9;color:#043927}
        .pa-gb-acts{display:inline-flex;gap:4px;flex-shrink:0}
        .pa-gb-iconbtn{border:1px solid #cbd5e1;background:#fff;border-radius:6px;width:24px;height:24px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;font-size:12px;color:#334155;padding:0}
        .pa-gb-iconbtn:hover{border-color:#056e4f;color:#056e4f;background:#ecfdf5}
        .pa-gb-iconbtn:disabled{opacity:.35;cursor:not-allowed}
        .pa-gb-iconbtn:disabled{opacity:.35;cursor:not-allowed}
        .pa-gb-resize{position:absolute;right:3px;bottom:3px;width:18px;height:18px;cursor:nwse-resize;display:inline-flex;align-items:center;justify-content:center;color:#94a3b8;font-size:12px;border-radius:4px}
        .pa-gb-resize:hover{color:#056e4f;background:#ecfdf5}
        dialog#pa-grid-edit-dlg{border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:14px;padding:0;width:min(560px,94vw);max-height:88vh;box-shadow:0 24px 60px rgba(2,44,34,.32)}
        dialog#pa-grid-edit-dlg[open]{display:flex;flex-direction:column}
        dialog#pa-grid-edit-dlg:modal{overscroll-behavior:contain}
        dialog#pa-grid-edit-dlg::backdrop{background:rgba(2,44,34,.52);backdrop-filter:blur(2px);overflow:hidden;overscroll-behavior:contain}
        .pa-dlg-head{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #e2e8f0}
        .pa-dlg-head h2{margin:0;font-size:16px;font-weight:800;color:#043927}
        .pa-dlg-body{padding:16px 18px;overflow-y:auto;display:flex;flex-direction:column;gap:12px}
        .pa-dlg-field label{display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px}
        .pa-dlg-field input[type="text"],.pa-dlg-field input[type="url"],.pa-dlg-field input[type="number"],.pa-dlg-field select,.pa-dlg-field textarea{width:100%;box-sizing:border-box}
        .pa-dlg-grid4{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}
        .pa-dlg-foot{display:flex;justify-content:flex-end;gap:8px;padding:12px 18px;border-top:1px solid #e2e8f0;background:#f8fafc}
        .pa-info-btn{display:inline-flex;align-items:center;justify-content:center;width:17px;height:17px;padding:0;margin-left:5px;border-radius:50%;border:1px solid #C9A227;background:#fffbeb;color:#6e5204;font:800 10.5px/1 Georgia,serif;font-style:italic;cursor:pointer;vertical-align:middle;transition:background-color .14s,color .14s,border-color .14s,transform .12s}
        .pa-info-btn:hover,.pa-info-btn:focus-visible,.pa-info-btn[aria-expanded="true"]{background:#056e4f;border-color:#056e4f;color:#E5C158;outline:2px solid #C9A227;outline-offset:1px}
        #pa-adm-tip-pop{position:fixed;z-index:100000;max-width:min(340px,calc(100vw - 24px));padding:10px 13px;border-radius:10px;background:#022c22;color:#f8fafc;border:1px solid #C9A227;font:500 12px/1.5 system-ui,-apple-system,sans-serif;box-shadow:0 16px 34px rgba(2,44,34,.36);pointer-events:auto}
        #pa-adm-tip-pop[hidden]{display:none !important}
        .pa-all-green-badge{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:999px;background:#dcfce7;border:1px solid #22c55e;color:#14532d;font-size:12px;font-weight:800}
        .pa-tab-ok-ico{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:50%;background:#16a34a;color:#fff;font-size:11px;font-weight:900}
        .pa-tab-pct-pill{padding:2px 8px;border-radius:999px;background:rgba(15,23,42,.08);font-size:11px;font-weight:800}
        .pa-dash-tab.is-active .pa-tab-pct-pill{background:rgba(229,193,88,.24);color:#E5C158}
        .pa-ticker-admin-bar{display:grid;grid-template-columns:auto 160px 1fr auto;gap:10px;align-items:center;background:#fff;border:1px solid #cbd5e1;border-left:4px solid #C9A227;border-radius:12px;padding:10px 14px;margin-bottom:12px}
        @media(max-width:780px){.pa-ticker-admin-bar{grid-template-columns:1fr}}
        .pa-sec-pill-grid{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}
        .pa-sec-pill{display:inline-flex;align-items:center;gap:6px;padding:6px 11px;border-radius:999px;background:#f8fafc;border:1px solid #cbd5e1;font-size:12px;font-weight:700;color:#0f172a}
        .pa-sec-pill.is-ok{background:#f0fdf4;border-color:#86efac;color:#14532d}
        .pa-sec-pill.is-warn{background:#fffbeb;border-color:#fcd34d;color:#78350f}
        .pa-adm-fold{background:#fff;border:1px solid #cbd5e1;border-radius:10px;margin-bottom:14px;overflow:hidden}
        .pa-adm-fold>summary{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:13px 16px;cursor:pointer;font-weight:800;color:#043927;font-size:14px;list-style:none}
        .pa-adm-fold>summary::-webkit-details-marker{display:none}
        .pa-adm-fold[open]>summary{border-bottom:1px solid #e2e8f0;background:#f8fbf9}
        .pa-adm-fold-body{padding:14px 16px}
        .pa-charter-btn{display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:999px;background:#fff;border:1px solid #cbd5e1;color:#043927;font-size:12px;font-weight:700;text-decoration:none;transition:background .15s ease,border-color .15s ease}
        .pa-charter-btn:hover{background:#f0fdf4;border-color:#86efac;color:#033022}
        .pa-charter-card{margin-top:20px;background:linear-gradient(180deg,#ffffff 0%,#fafcfa 100%);border:1px solid #d5dfd9;border-top:3px solid #043927;border-radius:12px;padding:22px 24px;box-shadow:0 1px 2px rgba(4,57,39,.04)}
        .pa-charter-head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:14px;padding-bottom:14px;border-bottom:1px solid #e4ebe7}
        .pa-charter-kicker{display:inline-flex;align-items:center;gap:7px;font-size:10.5px;font-weight:800;letter-spacing:.09em;text-transform:uppercase;color:#8a6d14}
        .pa-charter-title{margin:5px 0 0;font-family:Georgia,"Times New Roman",serif;font-size:18px;font-weight:700;line-height:1.3;color:#033022;letter-spacing:-.01em}
        .pa-charter-rule{width:44px;height:2px;background:#C9A227;margin-top:9px;border-radius:2px}
        .pa-charter-grid{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(260px,.95fr);gap:22px;margin-top:16px}
        .pa-charter-list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:12px}
        .pa-charter-list li{display:grid;grid-template-columns:28px minmax(0,1fr);gap:10px;align-items:start;padding-bottom:11px;border-bottom:1px dashed #e6ece8}
        .pa-charter-list li:last-child{padding-bottom:0;border-bottom:0}
        .pa-charter-num{font-variant-numeric:tabular-nums;font-size:11.5px;font-weight:800;color:#8a6d14;padding-top:2px;letter-spacing:.04em}
        .pa-charter-item-title{display:block;font-size:12.8px;font-weight:700;color:#043927;margin-bottom:2px}
        .pa-charter-item-desc{font-size:12.2px;line-height:1.58;color:#334155}
        .pa-charter-verify{background:#f4f8f5;border:1px solid #d9e4dd;border-radius:10px;padding:15px 16px;display:flex;flex-direction:column;gap:10px}
        .pa-charter-verify-lbl{font-size:10.5px;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:#475569}
        .pa-charter-host{font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:12.5px;font-weight:700;color:#0f172a;background:#fff;border:1px solid #dce4df;border-radius:7px;padding:7px 10px;word-break:break-all}
        .pa-charter-vpill{display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:999px;font-size:11.5px;font-weight:700;align-self:flex-start}
        .pa-charter-vpill.is-verified{background:#ecfdf5;border:1px solid #86efac;color:#065f46}
        .pa-charter-vpill.is-local{background:#f1f5f9;border:1px solid #cbd5e1;color:#334155}
        .pa-charter-vpill.is-notice{background:#fffbeb;border:1px solid #fcd34d;color:#78350f}
        .pa-charter-meta{font-size:11.5px;color:#475569;line-height:1.5}
        .pa-charter-links{display:flex;flex-direction:column;gap:6px;padding-top:8px;border-top:1px solid #dce5df}
        .pa-charter-links a{display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:12px;font-weight:600;color:#056e4f;text-decoration:none;padding:3px 0}
        .pa-charter-links a:hover{color:#033022;text-decoration:underline}
        .pa-adm-colophon{margin-top:20px;padding-top:12px;border-top:1px solid #dde6e0;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px 16px;font-size:11.5px;color:#64748b}
        .pa-adm-colophon-links{display:flex;flex-wrap:wrap;align-items:center;gap:10px}
        .pa-adm-colophon-links a{color:#056e4f;font-weight:600;text-decoration:none}
        .pa-adm-colophon-links a:hover{text-decoration:underline}
        @media(max-width:900px){.pa-charter-grid{grid-template-columns:1fr}}
        .pa-score-hero{position:relative;display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:22px;background:linear-gradient(135deg,#03291d 0%,#043d2c 54%,#06533d 100%);color:#fff;border:1px solid rgba(201,162,39,.48);border-radius:16px;padding:20px 24px;margin-bottom:14px;box-shadow:0 18px 38px -18px rgba(2,44,34,.48),inset 0 1px 0 rgba(255,255,255,.10);overflow:hidden}
        .pa-score-hero::before{content:"";position:absolute;right:-60px;top:-80px;width:260px;height:260px;border-radius:50%;background:radial-gradient(circle,rgba(201,162,39,.13) 0%,transparent 70%);pointer-events:none}
        .pa-score-orb{position:relative;width:124px;height:124px;flex-shrink:0;border-radius:50%;display:grid;place-items:center;background:radial-gradient(circle at 32% 28%,rgba(255,255,255,.11),rgba(2,29,21,.54));box-shadow:inset 0 2px 10px rgba(0,0,0,.38),inset 0 -1px 2px rgba(255,255,255,.12),0 10px 24px -10px rgba(0,0,0,.42)}
        .pa-score-svg{width:118px;height:118px;transform:rotate(-90deg);filter:drop-shadow(0 2px 6px rgba(0,0,0,.28))}
        .pa-score-track{fill:none;stroke:rgba(255,255,255,.14);stroke-width:8.5}
        .pa-score-arc{fill:none;stroke:url(#paScoreArcGrad);stroke-width:8.5;stroke-linecap:round;transition:stroke-dashoffset .85s cubic-bezier(.22,1,.36,1)}
        .pa-score-center{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;pointer-events:none}
        .pa-score-num{font-size:31px;font-weight:900;line-height:1;letter-spacing:-.02em;color:#fff;font-variant-numeric:tabular-nums}
        .pa-score-denom{font-size:11px;font-weight:700;color:#cbd5e1;margin-top:2px;letter-spacing:.04em}
        .pa-score-main{min-width:0;display:flex;flex-direction:column;gap:12px}
        .pa-score-top{display:flex;flex-wrap:wrap;align-items:center;gap:8px 10px}
        .pa-score-kicker{font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#E5C158;display:inline-flex;align-items:center;gap:5px}
        .pa-score-pred{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:999px;background:rgba(255,255,255,.97);font-size:12px;font-weight:800;box-shadow:0 2px 8px rgba(0,0,0,.15)}
        .pa-score-pred-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0}
        .pa-pillar3d-row{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
        .pa-pillar3d-card{appearance:none;text-align:left;cursor:pointer;display:grid;grid-template-columns:18px minmax(0,1fr);gap:11px;align-items:center;padding:10px 12px;border-radius:12px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.16);box-shadow:inset 0 1px 0 rgba(255,255,255,.12),0 6px 14px -8px rgba(0,0,0,.35);color:#fff;transition:transform .18s cubic-bezier(.22,1,.36,1),border-color .18s,background-color .18s,box-shadow .18s}
        .pa-pillar3d-card:hover,.pa-pillar3d-card:focus-visible{transform:translateY(-2px);background:rgba(255,255,255,.13);border-color:rgba(229,193,88,.62);box-shadow:inset 0 1px 0 rgba(255,255,255,.18),0 12px 22px -10px rgba(0,0,0,.45);outline:none}
        .pa-pillar3d-tube{position:relative;width:16px;height:48px;border-radius:6px;background:rgba(2,24,18,.58);border:1px solid rgba(255,255,255,.16);box-shadow:inset 2px 0 4px rgba(0,0,0,.38),inset -1px 0 2px rgba(255,255,255,.08);overflow:hidden;display:flex;align-items:flex-end;transform:perspective(180px) rotateY(-8deg)}
        .pa-pillar3d-fill{width:100%;height:0%;border-radius:4px 4px 5px 5px;background:linear-gradient(180deg,#fde68a 0%,#34d399 48%,#059669 100%);box-shadow:inset 0 2px 3px rgba(255,255,255,.45),inset -2px 0 4px rgba(0,0,0,.22);transition:height .8s cubic-bezier(.22,1,.36,1)}
        .pa-pillar3d-card.is-p-full .pa-pillar3d-fill{background:linear-gradient(180deg,#86efac 0%,#22c55e 52%,#15803d 100%)}
        .pa-pillar3d-wt{font-size:10px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:#a7f3d0;opacity:.92}
        .pa-pillar3d-val{font-size:18px;font-weight:900;line-height:1.15;color:#fff;font-variant-numeric:tabular-nums}
        .pa-pillar3d-lbl{font-size:11.5px;font-weight:600;color:#e2e8f0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .pa-score-exports{position:relative;z-index:2;display:flex;flex-direction:column;gap:8px;min-width:182px}
        .pa-export-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:9px 14px;border-radius:10px;font-size:12.5px;font-weight:800;text-decoration:none !important;white-space:nowrap;transition:transform .15s,box-shadow .15s,background-color .15s,border-color .15s,color .15s}
        .pa-export-btn.is-primary{background:#ffffff;color:#033022 !important;border:1.5px solid #ffffff;box-shadow:0 6px 16px -6px rgba(0,0,0,.35)}
        .pa-export-btn.is-primary:hover,.pa-export-btn.is-primary:focus-visible{background:#fefce8;border-color:#E5C158;color:#033022 !important;transform:translateY(-1px);box-shadow:0 10px 20px -8px rgba(0,0,0,.42)}
        .pa-export-btn.is-glass{background:rgba(255,255,255,.14);color:#ffffff !important;border:1.5px solid rgba(255,255,255,.45);backdrop-filter:blur(8px)}
        .pa-export-btn.is-glass:hover,.pa-export-btn.is-glass:focus-visible{background:rgba(255,255,255,.24);border-color:#E5C158;color:#fde68a !important;transform:translateY(-1px)}
        .pa-segbar-wrap{display:flex;flex-wrap:wrap;align-items:center;gap:10px 14px;padding:9px 14px;background:#fff;border:1px solid #d5dfd9;border-radius:11px;margin-bottom:12px}
        .pa-segbar-track{flex:1 1 240px;height:9px;border-radius:999px;background:#e2e8f0;overflow:hidden;display:flex;gap:2px;box-shadow:inset 0 1px 2px rgba(15,23,42,.1)}
        .pa-segbar-seg{height:100%;transition:flex-grow .5s ease}
        .pa-segbar-seg.is-ok{background:#16a34a}
        .pa-segbar-seg.is-warn{background:#d97706}
        .pa-segbar-seg.is-empty{background:#dc2626}
        .pa-segbar-legend{display:flex;flex-wrap:wrap;align-items:center;gap:12px;font-size:11.5px;font-weight:700;color:#334155;font-variant-numeric:tabular-nums}
        .pa-seg-dot{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:5px}
        .pa-kpi3d-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:16px}
        .pa-kpi3d-card{appearance:none;position:relative;text-align:left;cursor:pointer;background:linear-gradient(180deg,#ffffff 0%,#fafcfb 100%);border:1px solid #d5dfd9;border-top:3px solid var(--kpi-accent,#056e4f);border-radius:13px;padding:14px 16px;display:flex;flex-direction:column;justify-content:space-between;gap:8px;box-shadow:0 4px 12px -6px rgba(2,44,34,.09),inset 0 1px 0 #fff;transform:perspective(900px) rotateX(var(--rx,0deg)) rotateY(var(--ry,0deg)) translateZ(0);transition:transform .18s cubic-bezier(.22,1,.36,1),box-shadow .18s,border-color .18s;overflow:hidden}
        .pa-kpi3d-card::after{content:"";position:absolute;inset:0;pointer-events:none;opacity:0;background:radial-gradient(circle at var(--mx,50%) var(--my,20%),rgba(201,162,39,.14),transparent 62%);transition:opacity .2s ease}
        .pa-kpi3d-card:hover{box-shadow:0 16px 28px -14px rgba(2,44,34,.22);border-color:rgba(201,162,39,.68)}
        .pa-kpi3d-card:hover::after{opacity:1}
        .pa-kpi3d-card.is-filter-active{border-color:var(--kpi-accent,#056e4f);box-shadow:0 0 0 2px rgba(201,162,39,.48),0 14px 26px -12px rgba(2,44,34,.2)}
        .pa-kpi3d-top{display:flex;align-items:center;justify-content:space-between;gap:8px}
        .pa-kpi3d-lbl{font-size:10.5px;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:#64748b}
        .pa-kpi3d-tag{font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:999px;background:var(--kpi-soft,#ecfdf5);color:var(--kpi-accent,#056e4f);font-variant-numeric:tabular-nums}
        .pa-kpi3d-val{font-size:28px;font-weight:900;line-height:1.08;color:var(--kpi-accent,#043927);font-variant-numeric:tabular-nums;letter-spacing:-.02em}
        .pa-kpi3d-denom{font-size:14px;font-weight:700;color:#64748b}
        .pa-kpi3d-meter{height:5px;border-radius:999px;background:#e2e8f0;overflow:hidden}
        .pa-kpi3d-meter>span{display:block;height:100%;border-radius:999px;background:var(--kpi-accent,#056e4f);transition:width .7s cubic-bezier(.22,1,.36,1)}
        .pa-kpi3d-sub{display:flex;align-items:center;justify-content:space-between;gap:6px;font-size:11.5px;color:#475569}
        .pa-kpi3d-hint{font-size:10.5px;font-weight:700;color:#64748b;opacity:.85}
        .pa-filter-bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;padding:9px 13px;margin-bottom:10px;border-radius:9px;background:#f4faf7;border:1px solid #bbf7d0;font-size:12.5px;color:#043927}
        .pa-filter-bar[hidden]{display:none !important}
        @media(max-width:1080px){.pa-score-hero{grid-template-columns:auto minmax(0,1fr)}.pa-score-exports{grid-column:1 / -1;flex-direction:row;flex-wrap:wrap}.pa-kpi3d-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:700px){.pa-score-hero{grid-template-columns:1fr}.pa-score-orb{margin:0 auto}.pa-pillar3d-row{grid-template-columns:1fr}.pa-kpi3d-grid{grid-template-columns:1fr}}
        @media(prefers-reduced-motion:reduce){.pa-score-arc,.pa-pillar3d-fill,.pa-kpi3d-card,.pa-kpi3d-meter>span{transition:none !important}.pa-kpi3d-card{transform:none !important}}
        .pa-slide-row{display:grid;grid-template-columns:1fr 1fr auto;gap:6px;align-items:center;padding:8px;border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc;margin-bottom:6px}
        .pa-media-preview{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:8px;border:1px solid #cbd5e1;background:#f8fafc;overflow:hidden;vertical-align:middle}
        .pa-media-preview img{max-width:100%;max-height:100%;object-fit:contain}
        /* Arsip Dokumen Workspace (v2.5.6 Redesign) */
        .pa-doc-workspace{display:flex;flex-direction:column;gap:14px}
        .pa-doc-headbar{display:flex;flex-wrap:wrap;align-items:stretch;justify-content:space-between;gap:12px}
        .pa-doc-kpis{flex:1 1 480px;display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:10px}
        .pa-doc-kpi{background:#fff;border:1px solid #cbd5e1;border-left:4px solid #056e4f;border-radius:11px;padding:10px 13px;display:flex;flex-direction:column;justify-content:center;gap:2px}
        .pa-doc-kpi.is-gold{border-left-color:#C9A227}
        .pa-doc-kpi.is-blue{border-left-color:#1d4ed8}
        .pa-doc-kpi.is-purple{border-left-color:#7c3aed}
        .pa-doc-kpi-lbl{font-size:10.5px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:#64748b}
        .pa-doc-kpi-val{font-size:21px;font-weight:900;color:#043927;line-height:1.15}
        .pa-doc-kpi-sub{font-size:11px;color:#64748b}
        .pa-doc-head-cta{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        .pa-doc-cta-btn{display:inline-flex;align-items:center;gap:7px;padding:11px 18px;border-radius:11px;border:1px solid #043927;background:linear-gradient(135deg,#043927 0%,#056e4f 100%);color:#fff !important;font-size:13px;font-weight:800;cursor:pointer;box-shadow:0 6px 16px -6px rgba(4,57,39,.4);transition:transform .12s,box-shadow .15s,background .15s}
        .pa-doc-cta-btn:hover{transform:translateY(-1px);box-shadow:0 8px 20px -6px rgba(4,57,39,.48)}
        .pa-doc-cta-btn[aria-expanded="true"]{background:#fff;color:#043927 !important;border-color:#056e4f;box-shadow:none}
        .pa-doc-composer{background:#fff;border:1px solid #cbd5e1;border-top:4px solid #C9A227;border-radius:12px;padding:18px 20px;box-shadow:0 10px 26px -18px rgba(2,44,34,.22)}
        .pa-doc-composer.is-editing{border-top-color:#056e4f}
        .pa-doc-composer[hidden]{display:none !important}
        .pa-doc-comp-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding-bottom:12px;margin-bottom:14px;border-bottom:1px solid #e2e8f0}
        .pa-doc-comp-head h2{margin:0;font-size:16px;font-weight:800;color:#043927;display:inline-flex;align-items:center;gap:8px}
        .pa-doc-edit-banner{font-size:12.5px;color:#0f172a;background:#f0fdf4;border:1px solid #bbf7d0;border-left:4px solid #056e4f;border-radius:8px;padding:9px 12px;margin-bottom:14px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px}
        .pa-doc-form-grid{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:12px 14px;align-items:start}
        .pa-doc-field{display:flex;flex-direction:column;gap:5px;min-width:0}
        .pa-doc-col-6{grid-column:span 6}
        .pa-doc-col-3{grid-column:span 3}
        .pa-doc-col-12{grid-column:span 12}
        @media(max-width:980px){.pa-doc-col-6,.pa-doc-col-3{grid-column:span 12}}
        .pa-doc-field label{font-size:12px;font-weight:700;color:#1e293b;display:flex;align-items:center;justify-content:space-between;gap:6px}
        .pa-doc-field label small{font-weight:500;color:#64748b;font-size:11px}
        .pa-doc-field select,.pa-doc-field input[type="text"],.pa-doc-field input[type="number"],.pa-doc-field input[type="url"]{width:100% !important;max-width:100% !important;min-height:38px;padding:6px 10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#0f172a;font-size:13px;box-sizing:border-box;margin:0}
        .pa-doc-field select:focus,.pa-doc-field input:focus{border-color:#056e4f;box-shadow:0 0 0 2px rgba(5,110,79,.14);outline:none}
        .pa-doc-sub-chips{display:flex;flex-wrap:wrap;gap:5px;margin-top:4px}
        .pa-doc-sub-chip{padding:3px 9px;border-radius:999px;border:1px solid #cbd5e1;background:#f8fafc;color:#334155;font-size:11px;font-weight:700;cursor:pointer;transition:all .12s}
        .pa-doc-sub-chip:hover,.pa-doc-sub-chip.is-active{background:#ecfdf5;border-color:#056e4f;color:#043927}
        .pa-doc-src-box{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px}
        .pa-doc-src-tabs{display:inline-flex;gap:4px;padding:4px;background:#e2e8f0;border-radius:9px;margin-bottom:10px}
        .pa-doc-src-tab{border:0;background:transparent;color:#475569;padding:6px 13px;border-radius:7px;font-size:12px;font-weight:700;cursor:pointer;transition:all .14s}
        .pa-doc-src-tab.is-active{background:#fff;color:#043927;box-shadow:0 2px 6px rgba(2,44,34,.1)}
        .pa-doc-dropzone{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;padding:16px 14px;border:2px dashed #94a3b8;border-radius:10px;background:#fff;text-align:center;cursor:pointer;transition:border-color .15s,background-color .15s}
        .pa-doc-dropzone:hover,.pa-doc-dropzone.is-dragover{border-color:#056e4f;background:#f0fdf4}
        .pa-doc-dropzone input[type="file"]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
        .pa-doc-drop-title{font-size:13px;font-weight:700;color:#043927}
        .pa-doc-drop-sub{font-size:11.5px;color:#64748b}
        .pa-doc-file-pill{display:inline-flex;align-items:center;gap:6px;margin-top:4px;padding:4px 10px;border-radius:999px;background:#ecfdf5;border:1px solid #86efac;color:#065f46;font-size:11.5px;font-weight:700}
        .pa-doc-file-pill.is-err{background:#fef2f2;border-color:#fca5a5;color:#b91c1c}
        .pa-doc-list-card{background:#fff;border:1px solid #cbd5e1;border-radius:12px;padding:16px 18px}
        .pa-doc-cat-pills{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px}
        .pa-doc-cat-pill{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;border:1px solid #cbd5e1;background:#fff;color:#334155 !important;font-size:12px;font-weight:700;text-decoration:none !important;transition:all .14s}
        .pa-doc-cat-pill:hover{border-color:#056e4f;background:#f0fdf4;color:#043927 !important}
        .pa-doc-cat-pill.is-active{background:#043927;border-color:#043927;color:#fff !important}
        .pa-doc-cat-pill .pa-doc-cnt{padding:1px 6px;border-radius:999px;background:rgba(15,23,42,.08);font-size:10.5px;font-weight:800}
        .pa-doc-cat-pill.is-active .pa-doc-cnt{background:rgba(229,193,88,.25);color:#E5C158}
        .pa-doc-cat-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0}
        .pa-doc-filterbar{display:grid;grid-template-columns:minmax(180px,1.25fr) minmax(120px,.55fr) minmax(180px,1.2fr) auto;gap:8px;align-items:center;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px;margin-bottom:12px}
        @media(max-width:900px){.pa-doc-filterbar{grid-template-columns:1fr}}
        .pa-doc-filterbar select,.pa-doc-filterbar input[type="search"]{width:100% !important;max-width:100% !important;min-height:36px;margin:0;box-sizing:border-box}
        .pa-doc-bulkbar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;padding:8px 12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;transition:background-color .15s,border-color .15s}
        .pa-doc-bulkbar.has-sel{background:#fef2f2;border-color:#fecaca}
        .pa-doc-tbl{min-width:740px}
        .pa-doc-tbl th{font-size:12px;font-weight:800;color:#043927;background:#f4f7f5;white-space:nowrap}
        .pa-doc-tbl td{vertical-align:middle}
        .pa-doc-mod-title{font-weight:700;color:#0f172a;font-size:12.5px;line-height:1.3;display:block}
        .pa-doc-mod-meta{display:flex;flex-wrap:wrap;align-items:center;gap:4px;margin-top:4px}
        .pa-doc-badge{display:inline-flex;align-items:center;gap:4px;padding:2px 7px;border-radius:6px;font-size:10.5px;font-weight:800;background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;white-space:nowrap}
        .pa-doc-badge.is-period{background:#fffbeb;color:#92400e;border-color:#fde68a}
        .pa-doc-src-pill{display:inline-flex;align-items:center;gap:4px;padding:4px 9px;border-radius:999px;font-size:11.5px;font-weight:700;text-decoration:none !important;white-space:nowrap}
        .pa-doc-src-pill.is-pdf{background:#ecfdf5;color:#065f46 !important;border:1px solid #86efac}
        .pa-doc-src-pill.is-pdf:hover{background:#dcfce7}
        .pa-doc-src-pill.is-url{background:#eff6ff;color:#1e40af !important;border:1px solid #bfdbfe}
        .pa-doc-src-pill.is-url:hover{background:#dbeafe}
        .pa-doc-acts{display:flex;gap:6px;align-items:center;flex-wrap:nowrap;white-space:nowrap}
        .pa-doc-viewbar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;background:#fff;border:1px solid #cbd5e1;border-radius:11px;padding:10px 14px}
        .pa-doc-viewpills{display:inline-flex;flex-wrap:wrap;gap:6px}
        .pa-doc-viewbtn{display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:9px;border:1px solid #cbd5e1;background:#f8fafc;color:#334155 !important;font-size:12.5px;font-weight:700;text-decoration:none !important;transition:all .14s}
        .pa-doc-viewbtn:hover{border-color:#056e4f;background:#f0fdf4;color:#043927 !important}
        .pa-doc-viewbtn.is-active{background:#043927;border-color:#043927;color:#fff !important}
        .pa-slot-toolbar{display:grid;grid-template-columns:1.35fr auto auto;gap:10px;align-items:center;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:11px 13px;margin-bottom:14px}
        @media(max-width:960px){.pa-slot-toolbar{grid-template-columns:1fr}}
        .pa-slot-years{display:flex;flex-wrap:wrap;align-items:center;gap:5px}
        .pa-slot-yr-pill{display:inline-flex;align-items:center;padding:5px 11px;border-radius:999px;border:1px solid #cbd5e1;background:#fff;color:#334155 !important;font-size:12px;font-weight:800;text-decoration:none !important;transition:all .12s}
        .pa-slot-yr-pill:hover{border-color:#056e4f;color:#043927 !important}
        .pa-slot-yr-pill.is-active{background:#C9A227;border-color:#b48a12;color:#022c22 !important}
        .pa-slot-group{border:1px solid #e2e8f0;border-radius:11px;padding:13px 15px;background:#fcfdfd;margin-bottom:12px}
        .pa-slot-group:last-child{margin-bottom:0}
        .pa-slot-group-head{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;padding-bottom:8px;border-bottom:1px solid #e2e8f0}
        .pa-slot-group-head strong{font-size:13px;font-weight:800;color:#043927;letter-spacing:.02em}
        .pa-slot-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:10px}
        .pa-slot-card{border-radius:10px;padding:10px 11px;display:flex;flex-direction:column;justify-content:space-between;gap:8px;min-height:112px;transition:transform .12s,box-shadow .15s}
        .pa-slot-card.is-filled{background:#f0fdf4;border:1px solid #86efac}
        .pa-slot-card.is-filled:hover{box-shadow:0 6px 16px -10px rgba(4,57,39,.3)}
        .pa-slot-card.is-empty{background:#fff;border:1.5px dashed #cbd5e1}
        .pa-slot-card.is-empty:hover{border-color:#056e4f;background:#f8fbf9}
        .pa-slot-top{display:flex;justify-content:space-between;align-items:center;gap:6px;font-size:11px;font-weight:800}
        .pa-slot-per{padding:2px 7px;border-radius:6px;background:#fff;border:1px solid #cbd5e1;color:#0f172a}
        .pa-slot-card.is-filled .pa-slot-per{background:#043927;border-color:#043927;color:#fff}
        .pa-slot-title{font-size:12px;font-weight:700;color:#0f172a;line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
        .pa-slot-acts{display:flex;flex-wrap:wrap;gap:4px;align-items:center;margin-top:auto}
        .pa-doc-overwrite-warn{background:#fffbeb;border:1px solid #fcd34d;border-left:4px solid #d97706;color:#78350f;border-radius:8px;padding:9px 12px;font-size:12px;font-weight:600;margin-top:12px}
        .pa-rec-edit-banner{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;background:#f0fdf4;border:1px solid #86efac;border-left:4px solid #056e4f;border-radius:9px;padding:10px 13px;margin-bottom:12px;font-size:12.5px;color:#0f172a}
        .pa-card-row{border:1px solid #cbd5e1;border-radius:9px;padding:9px 10px;background:#f8fafc;margin-bottom:8px;display:flex;flex-direction:column;gap:6px}
        .pa-card-row-top{display:grid;grid-template-columns:1.2fr .9fr auto;gap:6px;align-items:center}
        .pa-card-row-bot{display:grid;grid-template-columns:1fr 1fr .8fr auto;gap:6px;align-items:center}
        @media(max-width:720px){.pa-card-row-top,.pa-card-row-bot{grid-template-columns:1fr}}
        .pa-card-row-acts{display:inline-flex;gap:4px;align-items:center}
        .pa-str-admin-grid{display:grid;grid-template-columns:minmax(320px,1.15fr) minmax(300px,1fr);gap:18px;align-items:start}
        @media(max-width:980px){.pa-str-admin-grid{grid-template-columns:1fr}}
        /* Typewriter Motto Toast (v3.0 Canopus · Sekali Tampil) + Preset 4 Zona */
        .pa-v3-motto-toast{position:relative;display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:13px 16px;margin-bottom:14px;border-radius:12px;background:linear-gradient(125deg,#ecfdf5 0%,#fefce8 100%);border:1px solid #a7f3d0;border-left:4px solid #C9A227;box-shadow:0 10px 24px -16px rgba(4,57,39,.26);overflow:hidden;transition:opacity .65s ease,transform .65s ease,max-height .65s ease,margin .65s ease,padding .65s ease}
        .pa-v3-motto-toast.is-fading{opacity:0;transform:translateY(-6px);max-height:0 !important;margin-bottom:0;padding-top:0;padding-bottom:0;border-width:0}
        .pa-v3-motto-kicker{display:inline-flex;align-items:center;gap:6px;font-size:10.5px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:#056e4f;margin-bottom:4px}
        .pa-v3-motto-quote{margin:0;font-size:13px;line-height:1.58;font-weight:600;color:#043927;font-style:italic}
        .pa-motto-caret{display:inline-block;width:2px;height:1em;background:#C9A227;margin-left:2px;vertical-align:-2px;animation:paMottoBlink .8s steps(2,start) infinite}
        .pa-v3-motto-toast.is-typed .pa-motto-caret{display:none}
        @keyframes paMottoBlink{to{visibility:hidden}}
        .pa-preset-hub{background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:12px;padding:14px 16px;margin-bottom:14px}
        .pa-preset-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px}
        .pa-preset-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
        @media(max-width:980px){.pa-preset-grid{grid-template-columns:1fr}}
        .pa-preset-card{border:1px solid #d5e6dc;border-radius:10px;padding:12px 13px;background:#f8fbf9;display:flex;flex-direction:column;justify-content:space-between;gap:8px}
        .pa-preset-card.is-rec{background:linear-gradient(180deg,#f0fdf4 0%,#ffffff 100%);border-color:#86efac}
        .pa-preset-badge{display:inline-block;padding:2px 8px;border-radius:999px;background:#056e4f;color:#fff;font-size:10px;font-weight:800;letter-spacing:.04em}
        .pa-preset-card:not(.is-rec) .pa-preset-badge{background:#e2e8f0;color:#334155}
        .pa-preset-title{font-size:13px;font-weight:800;color:#043927;margin:4px 0 2px;display:block}
        .pa-preset-desc{font-size:11.5px;line-height:1.45;color:#475569;margin:0}
        /* Paket Tampilan 5 Opsi + Alur Cepat Header->Footer + Settings Tabs/Accordion + Upload 3 Langkah */
        .pa-theme-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(176px,1fr));gap:12px}
        @media(max-width:640px){.pa-theme-grid{grid-template-columns:1fr}}
        .pa-theme-card{border:1.5px solid #cbd5e1;border-radius:11px;padding:12px;background:#fff;display:flex;flex-direction:column;justify-content:space-between;gap:10px;transition:border-color .15s,box-shadow .15s}
        .pa-theme-card.is-active{border-color:#056e4f;background:linear-gradient(180deg,#f0fdf4 0%,#fff 100%);box-shadow:0 8px 20px -14px rgba(5,110,79,.45)}
        .pa-twf{height:64px;border-radius:7px;border:1px solid #cbd5e1;background:#f8fafc;padding:5px;display:flex;flex-direction:column;gap:4px;overflow:hidden}
        .pa-twf-nav{height:7px;border-radius:3px;background:#043927}
        .pa-twf.is-canopus .pa-twf-nav{background:#fff;border:1px solid #cbd5e1;position:relative}
        .pa-twf-hero{height:22px;border-radius:4px;background:linear-gradient(90deg,#034d39,#056e4f);display:flex;align-items:center;padding:0 6px;gap:4px}
        .pa-twf-hero-pill{width:46%;height:6px;border-radius:2px;background:#fff;opacity:.85}
        .pa-twf-svc{display:grid;grid-template-columns:repeat(4,1fr);gap:3px;flex:1}
        .pa-twf.is-baham .pa-twf-svc{grid-template-columns:1.2fr 2.2fr}
        .pa-twf.is-canopus .pa-twf-band{flex:1;border-radius:4px;background:#034d39;display:grid;grid-template-columns:repeat(4,1fr);gap:3px;padding:3px}
        .pa-twf-cell{border-radius:2px;background:#d1fae5;border:1px solid #86efac}
        .pa-twf.is-baham .pa-twf-cell:first-child{background:#056e4f;border-color:#034c37}
        .pa-twf.is-canopus .pa-twf-cell{background:rgba(255,255,255,.22);border-color:rgba(255,255,255,.25)}
        .pa-twf.is-sirius .pa-twf-nav{background:#fff;border:1px solid #d8e2dd;position:relative;display:flex;align-items:center;gap:3px;padding:0 4px}
        .pa-twf.is-sirius .pa-twf-nav::before{content:"";width:28px;height:3px;border-radius:2px;background:linear-gradient(90deg,#056e4f 0 9px,#94a3b8 11px 19px,#cbd5e1 21px 28px)}
        .pa-twf.is-sirius .pa-twf-hero{background:linear-gradient(90deg,#043927,#056e4f)}
        .pa-twf.is-sirius .pa-twf-cell{background:#f0fdf4;border-color:#a7f3d0}
        .pa-twf.is-custom .pa-twf-hero{background:linear-gradient(90deg,#334155,#475569)}
        .pa-quick-flow{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;align-items:end;background:#f8fbf9;border:1px solid #d5e6dc;border-radius:10px;padding:12px 14px;margin-bottom:14px}
        .pa-qf-item label{display:flex;align-items:center;gap:5px;font-size:11.5px;font-weight:700;color:#043927;margin-bottom:4px}
        .pa-qf-item select{width:100%;font-size:12px}
        .pa-set-tabs{display:flex;flex-wrap:wrap;gap:6px;background:#e2ebe6;padding:5px;border-radius:10px;margin-bottom:14px}
        .pa-set-tab{border:0;background:transparent;color:#123d30;font-weight:700;font-size:12.5px;padding:8px 14px;border-radius:7px;cursor:pointer;display:inline-flex;align-items:center;gap:6px;transition:all .14s}
        .pa-set-tab.is-active{background:#fff;color:#043927;box-shadow:0 2px 6px rgba(2,44,34,.1)}
        .pa-set-acc{background:#fff;border:1px solid #cbd5e1;border-radius:10px;margin-bottom:12px;overflow:hidden}
        .pa-set-acc>summary{cursor:pointer;list-style:none;padding:12px 16px;font-weight:800;font-size:13.5px;color:#043927;background:#f8fbf9;border-bottom:1px solid transparent;display:flex;align-items:center;justify-content:space-between;gap:8px}
        .pa-set-acc>summary::-webkit-details-marker{display:none}
        .pa-set-acc[open]>summary{border-bottom-color:#e2e8f0}
        .pa-acc-meta{display:inline-flex;align-items:center;gap:8px;flex-shrink:0}
        .pa-acc-chev{font-size:11.5px;color:#64748b;font-weight:600;transition:transform .16s ease}
        .pa-set-acc[open]>summary .pa-acc-chev{transform:rotate(180deg)}
        .pa-set-acc-body{padding:10px 16px 14px}
        .pa-set-acc-body .form-table{margin-top:0}
        .pa-set-acc-body .form-table th{width:215px;padding:10px 12px 10px 0;font-size:12.5px;color:#1e293b;vertical-align:top}
        .pa-set-acc-body .form-table td{padding:9px 0}
        .pa-set-acc-body .form-table tr+tr{border-top:1px solid #f1f5f9}
        @media(max-width:782px){.pa-set-acc-body .form-table th{width:auto;padding-bottom:4px}}
        .button.pa-btn-lite,.pa-btn-lite{display:inline-flex;align-items:center;gap:4px;min-height:28px;line-height:1.2;padding:3px 10px;border-radius:7px;border:1px solid #cbd5e1;background:#f8fafc;color:#334155 !important;font-size:11.5px;font-weight:600;cursor:pointer;text-decoration:none !important;box-shadow:none;transition:background-color .14s,border-color .14s,color .14s}
        .button.pa-btn-lite:hover,.button.pa-btn-lite:focus-visible,.pa-btn-lite:hover,.pa-btn-lite:focus-visible{background:#f0fdf4;border-color:#056e4f;color:#043927 !important;box-shadow:none}
        .pa-set-badge{display:inline-flex;align-items:center;gap:5px;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700;background:#f1f5f9;border:1px solid #cbd5e1;color:#475569;line-height:1.4}
        .pa-set-badge.is-ok{background:#ecfdf5;border-color:#86efac;color:#065f46}
        .pa-set-badge.is-warn{background:#fffbeb;border-color:#fcd34d;color:#92400e}
        .pa-sf-status-bar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-top:8px;padding:7px 10px;border-radius:8px;background:#f8fbf9;border:1px solid #d5e6dc}
        .pa-set-stickybar{position:sticky;bottom:8px;z-index:30;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding:11px 16px;background:rgba(255,255,255,.97);border:1px solid #056e4f;border-radius:10px;box-shadow:0 10px 26px -12px rgba(2,44,34,.35);margin-top:14px}
        .pa-doc-steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-bottom:14px}
        @media(max-width:720px){.pa-doc-steps{grid-template-columns:1fr}}
        .pa-doc-step{display:flex;align-items:center;gap:8px;padding:8px 11px;border-radius:8px;background:#f8fbf9;border:1px solid #d5e6dc;font-size:12px;font-weight:700;color:#043927}
        .pa-doc-step-num{width:22px;height:22px;border-radius:999px;background:#056e4f;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;flex-shrink:0}
        .pa-doc-mod-chips{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px;padding:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:9px}
        .pa-doc-mod-chip{display:inline-flex;align-items:center;gap:5px;padding:5px 10px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;color:#1e293b !important;font-size:11.5px;font-weight:700;text-decoration:none !important;transition:all .12s}
        .pa-doc-mod-chip:hover{border-color:#056e4f;background:#ecfdf5;color:#043927 !important}
        .pa-doc-mod-chip.is-active{background:#056e4f;border-color:#056e4f;color:#fff !important}
        .pa-doc-chips{display:flex;flex-wrap:wrap;gap:4px;margin-top:5px}
        .pa-doc-chip{padding:3px 9px;border-radius:6px;border:1px solid #cbd5e1;background:#fff;color:#334155;font-size:11px;font-weight:700;cursor:pointer;transition:all .12s}
        .pa-doc-chip:hover{border-color:#056e4f;color:#043927}
        .pa-doc-chip.is-active{background:#056e4f;border-color:#056e4f;color:#fff}
        .pa-doc-autofill-pill{margin-top:6px;padding:6px 10px;border-radius:7px;background:#ecfdf5;border:1px solid #86efac;color:#065f46;font-size:11.5px;font-weight:700}
        .pa-doc-target-bar{margin-top:10px;padding:8px 12px;border-radius:8px;background:#f0fdf4;border:1px solid #bbf7d0;color:#043927;font-size:12px;font-weight:700}
        .pa-slot-qblock{margin-bottom:12px}
        .pa-slot-qblock:last-child{margin-bottom:0}
        .pa-slot-qhead{font-size:11.5px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:#123d30;margin-bottom:7px;display:flex;align-items:center;gap:6px}
        .pa-slot-card.is-cur-month{border-color:#ff9900;border-style:solid;background:#fffbeb}
        .pa-slot-card.is-future{opacity:.72;background:#f8fafc}
        .pa-rec-inline-tools{display:inline-flex;gap:6px;align-items:center;flex-wrap:wrap}
        .pa-rec-inline-tools[hidden],#pa-ghaib-attachment[hidden],#pa-ghaib-attach-note[hidden],#pa-rec-img-picker[hidden],#pa-rec-m1-img-picker[hidden]{display:none !important}

        /* SINOVA Hub Appearance Switcher: Light/Dark Toggle + 5 Modern Themes (v3.2.6) */
        .pa-hub-appearance{display:inline-flex;align-items:center;gap:4px;padding:3px;border-radius:999px;background:#eef3ef;border:1px solid #cbd5e1;position:relative}
        .pa-hub-mode-btn,.pa-hub-theme-btn{appearance:none;display:inline-flex;align-items:center;gap:6px;height:28px;padding:0 10px;border-radius:999px;border:1px solid transparent;background:transparent;color:#1e293b;font-size:12px;font-weight:700;cursor:pointer;line-height:1;white-space:nowrap;transition:background-color .15s,color .15s,border-color .15s,box-shadow .15s}
        .pa-hub-mode-btn:hover,.pa-hub-mode-btn:focus-visible,.pa-hub-theme-btn:hover,.pa-hub-theme-btn:focus-visible{background:#fff;border-color:#cbd5e1;color:#0f172a;box-shadow:0 1px 3px rgba(15,23,42,.08);outline:none}
        .pa-hub-mode-btn[aria-pressed="true"],.pa-hub-theme-btn[aria-expanded="true"]{background:#fff;border-color:#94a3b8;color:#0f172a;box-shadow:0 1px 3px rgba(15,23,42,.1)}
        .pa-hub-mode-ico{display:inline-flex;align-items:center;justify-content:center;width:14px;height:14px;flex-shrink:0}
        .pa-hub-theme-wrap{position:relative;display:inline-flex;align-items:center}
        .pa-ht-swatch{width:13px;height:13px;border-radius:50%;border:1px solid rgba(15,23,42,.18);flex-shrink:0;display:inline-block;background:linear-gradient(135deg,#043927 50%,#C9A227 50%)}
        .pa-ht-caret{font-size:10px;opacity:.72;margin-left:1px}
        .pa-hub-theme-menu{position:absolute;top:calc(100% + 8px);right:0;width:274px;max-width:calc(100vw - 32px);background:#fff;border:1px solid #cbd5e1;border-radius:12px;padding:6px;box-shadow:0 18px 40px -12px rgba(15,23,42,.24);z-index:99997;display:flex;flex-direction:column;gap:2px;text-align:left}
        .pa-hub-theme-menu[hidden]{display:none !important}
        .pa-ht-menu-head{padding:5px 9px 4px;font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#64748b}
        .pa-ht-opt{appearance:none;width:100%;display:grid;grid-template-columns:18px minmax(0,1fr) auto;align-items:center;gap:9px;padding:7px 9px;border-radius:8px;border:1px solid transparent;background:transparent;color:#0f172a;text-align:left;cursor:pointer;transition:background-color .12s,border-color .12s}
        .pa-ht-opt:hover,.pa-ht-opt:focus-visible{background:#f1f5f9;outline:none}
        .pa-ht-opt[aria-checked="true"]{background:#f8fafc;border-color:#cbd5e1}
        .pa-ht-opt-dot{width:16px;height:16px;border-radius:50%;border:1px solid rgba(15,23,42,.18);box-shadow:inset 0 1px 1px rgba(255,255,255,.35)}
        .pa-ht-opt-txt{min-width:0;display:flex;flex-direction:column;gap:1px}
        .pa-ht-opt-name{font-size:12px;font-weight:700;line-height:1.25;color:inherit}
        .pa-ht-opt-desc{font-size:10.5px;line-height:1.25;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .pa-ht-opt-chk{font-size:12px;font-weight:900;color:#056e4f;opacity:0}
        .pa-ht-opt[aria-checked="true"] .pa-ht-opt-chk{opacity:1}
        .pa-ht-sep{height:1px;margin:4px 6px;background:#e2e8f0}

        /* Tema Tokens: 5 Pilihan Modern + Klasik */
        #pa-adm-shell[data-hub-theme="slate"]{
            --hub-canvas:#F8FAFC;--hub-surface:#FFFFFF;--hub-surface-2:#F1F5F9;--hub-border:#E2E8F0;
            --hub-text:#0F172A;--hub-muted:#64748B;--hub-accent:#4F46E5;--hub-accent-hover:#4338CA;
            --hub-accent-soft:#EEF2FF;--hub-accent-text:#3730A3;--hub-accent-border:#C7D2FE;--hub-gold-accent:#6366F1;
            --hub-side-bg:#FFFFFF;--hub-side-border:#E2E8F0;--hub-side-text:#334155;--hub-side-muted:#64748B;
            --hub-side-hover:#F1F5F9;--hub-side-active-bg:#EEF2FF;--hub-side-active-text:#3730A3;--hub-side-active-bar:#4F46E5;
            --hub-hero-bg:linear-gradient(135deg,#0F172A 0%,#1E293B 100%);--hub-hero-border:rgba(129,140,248,.35);
        }
        #pa-adm-shell[data-hub-theme="stone"]{
            --hub-canvas:#FAF9F6;--hub-surface:#FFFFFF;--hub-surface-2:#F5F3EE;--hub-border:#E7E5E4;
            --hub-text:#1C1917;--hub-muted:#78716C;--hub-accent:#292524;--hub-accent-hover:#1C1917;
            --hub-accent-soft:#FEF3C7;--hub-accent-text:#92400E;--hub-accent-border:#FCD34D;--hub-gold-accent:#B45309;
            --hub-side-bg:#F5F3EE;--hub-side-border:#E7E5E4;--hub-side-text:#44403C;--hub-side-muted:#78716C;
            --hub-side-hover:#ECE9E2;--hub-side-active-bg:#FFFFFF;--hub-side-active-text:#1C1917;--hub-side-active-bar:#B45309;
            --hub-hero-bg:linear-gradient(135deg,#1C1917 0%,#292524 100%);--hub-hero-border:rgba(217,119,6,.40);
        }
        #pa-adm-shell[data-hub-theme="nordic"]{
            --hub-canvas:#F3F5F7;--hub-surface:#FFFFFF;--hub-surface-2:#EDF2F7;--hub-border:#E5E7EB;
            --hub-text:#111827;--hub-muted:#6B7280;--hub-accent:#1E3A8A;--hub-accent-hover:#1E40AF;
            --hub-accent-soft:#EFF6FF;--hub-accent-text:#1E3A8A;--hub-accent-border:#BFDBFE;--hub-gold-accent:#2563EB;
            --hub-side-bg:#FFFFFF;--hub-side-border:#E5E7EB;--hub-side-text:#374151;--hub-side-muted:#6B7280;
            --hub-side-hover:#F3F4F6;--hub-side-active-bg:#EFF6FF;--hub-side-active-text:#1E3A8A;--hub-side-active-bar:#1E3A8A;
            --hub-hero-bg:linear-gradient(135deg,#0F172A 0%,#1E3A8A 100%);--hub-hero-border:rgba(147,197,253,.34);
        }
        #pa-adm-shell[data-hub-theme="mono"]{
            --hub-canvas:#FAFAFA;--hub-surface:#FFFFFF;--hub-surface-2:#F4F4F5;--hub-border:#EAEAEA;
            --hub-text:#171717;--hub-muted:#666666;--hub-accent:#171717;--hub-accent-hover:#000000;
            --hub-accent-soft:#F4F4F5;--hub-accent-text:#171717;--hub-accent-border:#D4D4D8;--hub-gold-accent:#52525B;
            --hub-side-bg:#FFFFFF;--hub-side-border:#EAEAEA;--hub-side-text:#525252;--hub-side-muted:#71717A;
            --hub-side-hover:#F4F4F5;--hub-side-active-bg:#F4F4F5;--hub-side-active-text:#171717;--hub-side-active-bar:#171717;
            --hub-hero-bg:linear-gradient(135deg,#111111 0%,#262626 100%);--hub-hero-border:rgba(255,255,255,.18);
        }
        #pa-adm-shell[data-hub-theme="obsidian"]{
            --hub-canvas:#F1F5F9;--hub-surface:#FFFFFF;--hub-surface-2:#E2E8F0;--hub-border:#CBD5E1;
            --hub-text:#0F172A;--hub-muted:#475569;--hub-accent:#0F766E;--hub-accent-hover:#115E59;
            --hub-accent-soft:#CCFBF1;--hub-accent-text:#0F766E;--hub-accent-border:#99F6E4;--hub-gold-accent:#2DD4BF;
            --hub-side-bg:#FFFFFF;--hub-side-border:#CBD5E1;--hub-side-text:#334155;--hub-side-muted:#64748B;
            --hub-side-hover:#F1F5F9;--hub-side-active-bg:#F0FDFA;--hub-side-active-text:#0F766E;--hub-side-active-bar:#0D9488;
            --hub-hero-bg:linear-gradient(135deg,#0B0F17 0%,#132030 100%);--hub-hero-border:rgba(45,212,191,.36);
        }

        /* Penerapan Token untuk 5 Tema Modern (Light Mode) */
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]){background:var(--hub-canvas);border-color:var(--hub-border);box-shadow:0 1px 3px rgba(15,23,42,.06);color:var(--hub-text)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-side{background:var(--hub-side-bg);color:var(--hub-side-text);border-right:1px solid var(--hub-side-border)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]).is-nav-top .pa-adm-side{background:var(--hub-side-bg);border-right:0;border-bottom:1px solid var(--hub-side-border)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-brand{border-bottom-color:var(--hub-side-border)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]).is-nav-top .pa-adm-brand{border-right-color:var(--hub-side-border)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-brand strong{color:var(--hub-text)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-brand span{color:var(--hub-side-muted)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-emblem{background:var(--hub-accent);color:#fff}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-emblem.has-logo{background:#fff;border:1px solid var(--hub-border)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-grp-lbl{color:var(--hub-side-muted);opacity:.9}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-ctrl-btn{background:var(--hub-surface-2);border-color:var(--hub-border);color:var(--hub-side-text)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-ctrl-btn:hover,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-ctrl-btn:focus-visible{background:var(--hub-accent-soft);border-color:var(--hub-accent-border);color:var(--hub-accent-text)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-nav a{color:var(--hub-side-text)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-nav a:hover{background:var(--hub-side-hover);color:var(--hub-text)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-nav a.is-active{background:var(--hub-side-active-bg);color:var(--hub-side-active-text);box-shadow:inset 3px 0 0 var(--hub-side-active-bar)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-nav-badge{background:var(--hub-surface-2);color:var(--hub-side-text)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-nav a.is-active .pa-adm-nav-badge{background:var(--hub-accent);color:#fff}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-tnav-link,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-tnav-btn{background:var(--hub-surface-2);color:var(--hub-side-text) !important;border-color:transparent}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-tnav-link:hover,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-tnav-btn:hover,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-tnav-btn[aria-expanded="true"]{background:var(--hub-side-hover);color:var(--hub-text) !important;border-color:var(--hub-border)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-tnav-link.is-active,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-tnav-btn.has-active{background:var(--hub-side-active-bg);border-color:var(--hub-accent-border);color:var(--hub-side-active-text) !important}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-tnav-menu{border-color:var(--hub-border);border-top-color:var(--hub-accent)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-tnav-menu a:hover{background:var(--hub-surface-2);color:var(--hub-text) !important}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-tnav-menu a.is-active{background:var(--hub-accent-soft);color:var(--hub-accent-text) !important;box-shadow:inset 3px 0 0 var(--hub-accent)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-topbar{border-bottom-color:var(--hub-border)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-topbar h1{color:var(--hub-text)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-hub-appearance{background:var(--hub-surface-2);border-color:var(--hub-border)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-ver:not(.has-upd){background:var(--hub-surface);border-color:var(--hub-border);color:var(--hub-text)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-ver:not(.has-upd) .pa-adm-ver-dot{background:var(--hub-accent)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-score-hero{background:var(--hub-hero-bg);border-color:var(--hub-hero-border);box-shadow:0 14px 32px -16px rgba(15,23,42,.38)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-score-kicker{color:#e2e8f0}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-pillar3d-tube{background:rgba(15,23,42,.55)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-pillar3d-wt{color:#cbd5e1}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-export-btn.is-primary{color:var(--hub-text) !important}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-dash-tabs,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-it-subnav,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-set-tabs{background:var(--hub-surface-2);border-color:var(--hub-border)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-dash-tab,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-it-subbtn{border-color:var(--hub-border);color:var(--hub-text) !important}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-dash-tab:hover,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-it-subbtn:hover{background:var(--hub-surface-2);border-color:var(--hub-accent);color:var(--hub-accent-text) !important}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-dash-tab.is-active,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-it-subbtn.is-active{background:var(--hub-accent);border-color:var(--hub-accent);color:#fff !important;box-shadow:0 4px 12px rgba(15,23,42,.14)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-dash-tab.is-active .pa-tab-pct-pill{background:rgba(255,255,255,.22);color:#fff}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-set-tab{color:var(--hub-muted)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-set-tab.is-active{color:var(--hub-text)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-set-acc>summary,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-adm-fold>summary{background:var(--hub-surface-2);color:var(--hub-text)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-doc-cta-btn,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-doc-cat-pill.is-active,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-doc-viewbtn.is-active,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-doc-mod-chip.is-active,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-doc-chip.is-active,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-doc-step-num,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-ticker-live-tag{background:var(--hub-accent);border-color:var(--hub-accent);color:#fff !important}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-doc-cta-btn[aria-expanded="true"]{background:var(--hub-surface);color:var(--hub-accent-text) !important;border-color:var(--hub-accent)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-doc-cat-pill:hover,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-doc-viewbtn:hover,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-doc-mod-chip:hover,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-btn-lite:hover{background:var(--hub-accent-soft);border-color:var(--hub-accent);color:var(--hub-accent-text) !important}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-doc-kpi-val,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-charter-title,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-charter-item-title,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-preset-title,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-doc-comp-head h2,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-doc-tbl th{color:var(--hub-text)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-charter-card{background:var(--hub-surface);border-color:var(--hub-border);border-top-color:var(--hub-accent)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-charter-verify,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-quick-flow,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-doc-step,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-ticker-live-prev{background:var(--hub-surface-2);border-color:var(--hub-border);color:var(--hub-text)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-ticker-live-prev{border-left-color:var(--hub-accent)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-preset-hub{border-top-color:var(--hub-accent)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-theme-card.is-active{border-color:var(--hub-accent);background:linear-gradient(180deg,var(--hub-accent-soft) 0%,#fff 100%);box-shadow:0 8px 20px -14px rgba(15,23,42,.24)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-set-stickybar{border-color:var(--hub-accent);box-shadow:0 10px 26px -12px rgba(15,23,42,.2)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-v3-motto-toast{background:var(--hub-surface);border-color:var(--hub-border);border-left-color:var(--hub-accent)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-v3-motto-kicker{color:var(--hub-accent-text)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-v3-motto-quote{color:var(--hub-text)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .button-primary{background:var(--hub-accent);border-color:var(--hub-accent);color:#fff}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .button-primary:hover,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .button-primary:focus-visible{background:var(--hub-accent-hover);border-color:var(--hub-accent-hover)}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) [style*="border-top:4px solid #056e4f"],
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) [style*="border-top:4px solid #043927"]{border-top-color:var(--hub-accent) !important}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) [style*="border-left:5px solid #056e4f"]{border-left-color:var(--hub-accent) !important}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) [style*="color:#043927"],
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) [style*="color:#056e4f"]{color:var(--hub-accent-text) !important}
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .widefat td,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .widefat th,
        #pa-adm-shell[data-hub-theme]:not([data-hub-theme="emerald"]) .pa-doc-kpi-val{font-variant-numeric:tabular-nums}

        /* Dark Mode Global untuk Semua Tema SINOVA Hub */
        #pa-adm-shell[data-hub-mode="dark"]{
            --hub-dk-canvas:#0B0F17;--hub-dk-surface:#111827;--hub-dk-surface-2:#1E293B;
            --hub-dk-border:rgba(255,255,255,.11);--hub-dk-text:#F1F5F9;--hub-dk-muted:#94A3B8;
            --hub-dk-accent:#60A5FA;--hub-dk-accent-btn:#2563EB;--hub-dk-accent-soft:rgba(96,165,250,.15);
            background:var(--hub-dk-canvas);border-color:var(--hub-dk-border);color:var(--hub-dk-text);
            box-shadow:0 16px 36px -18px rgba(0,0,0,.65);
        }
        #pa-adm-shell[data-hub-mode="dark"][data-hub-theme="stone"]{--hub-dk-canvas:#0C0A09;--hub-dk-surface:#1C1917;--hub-dk-surface-2:#292524;--hub-dk-accent:#F59E0B;--hub-dk-accent-btn:#D97706;--hub-dk-accent-soft:rgba(245,158,11,.16)}
        #pa-adm-shell[data-hub-mode="dark"][data-hub-theme="mono"]{--hub-dk-canvas:#0A0A0A;--hub-dk-surface:#141414;--hub-dk-surface-2:#222222;--hub-dk-accent:#FAFAFA;--hub-dk-accent-btn:#3F3F46;--hub-dk-accent-soft:rgba(255,255,255,.12)}
        #pa-adm-shell[data-hub-mode="dark"][data-hub-theme="obsidian"]{--hub-dk-canvas:#0B0F17;--hub-dk-surface:#111827;--hub-dk-surface-2:#1A2436;--hub-dk-accent:#2DD4BF;--hub-dk-accent-btn:#0D9488;--hub-dk-accent-soft:rgba(45,212,191,.15)}
        #pa-adm-shell[data-hub-mode="dark"][data-hub-theme="emerald"]{--hub-dk-canvas:#071612;--hub-dk-surface:#0D231C;--hub-dk-surface-2:#143329;--hub-dk-accent:#34D399;--hub-dk-accent-btn:#056E4F;--hub-dk-accent-soft:rgba(52,211,153,.15)}
        #pa-adm-shell[data-hub-mode="dark"][data-hub-theme="slate"]{--hub-dk-accent:#818CF8;--hub-dk-accent-btn:#4F46E5;--hub-dk-accent-soft:rgba(129,140,248,.16)}
        #pa-adm-shell[data-hub-mode="dark"][data-hub-theme="nordic"]{--hub-dk-accent:#60A5FA;--hub-dk-accent-btn:#1D4ED8;--hub-dk-accent-soft:rgba(96,165,250,.16)}

        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-side{background:#0F172A;border-right:1px solid var(--hub-dk-border);color:#E2E8F0}
        #pa-adm-shell[data-hub-mode="dark"][data-hub-theme="emerald"] .pa-adm-side{background:linear-gradient(180deg,#03261B 0%,#043627 100%)}
        #pa-adm-shell[data-hub-mode="dark"][data-hub-theme="stone"] .pa-adm-side{background:#171412}
        #pa-adm-shell[data-hub-mode="dark"][data-hub-theme="mono"] .pa-adm-side{background:#121212}
        #pa-adm-shell[data-hub-mode="dark"].is-nav-top .pa-adm-side{border-right:0;border-bottom:1px solid var(--hub-dk-border)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-brand{border-color:var(--hub-dk-border)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-brand strong{color:#F8FAFC}
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-brand span,
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-grp-lbl{color:var(--hub-dk-muted)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-nav a,
        #pa-adm-shell[data-hub-mode="dark"] .pa-tnav-link,
        #pa-adm-shell[data-hub-mode="dark"] .pa-tnav-btn{color:#CBD5E1 !important}
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-nav a:hover,
        #pa-adm-shell[data-hub-mode="dark"] .pa-tnav-link:hover,
        #pa-adm-shell[data-hub-mode="dark"] .pa-tnav-btn:hover{background:rgba(255,255,255,.08);color:#fff !important}
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-nav a.is-active,
        #pa-adm-shell[data-hub-mode="dark"] .pa-tnav-link.is-active,
        #pa-adm-shell[data-hub-mode="dark"] .pa-tnav-btn.has-active{background:var(--hub-dk-accent-soft);color:var(--hub-dk-accent) !important;box-shadow:inset 3px 0 0 var(--hub-dk-accent)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-ctrl-btn{background:rgba(255,255,255,.06);border-color:var(--hub-dk-border);color:#E2E8F0}
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-main{color:var(--hub-dk-text)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-topbar{border-bottom-color:var(--hub-dk-border)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-topbar h1,
        #pa-adm-shell[data-hub-mode="dark"] h2,
        #pa-adm-shell[data-hub-mode="dark"] h3,
        #pa-adm-shell[data-hub-mode="dark"] h4{color:#F8FAFC}
        #pa-adm-shell[data-hub-mode="dark"] p,
        #pa-adm-shell[data-hub-mode="dark"] label,
        #pa-adm-shell[data-hub-mode="dark"] .form-table th,
        #pa-adm-shell[data-hub-mode="dark"] .form-table td{color:#CBD5E1}
        #pa-adm-shell[data-hub-mode="dark"] .pa-hub-appearance{background:var(--hub-dk-surface);border-color:var(--hub-dk-border)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-hub-mode-btn,
        #pa-adm-shell[data-hub-mode="dark"] .pa-hub-theme-btn{color:#E2E8F0}
        #pa-adm-shell[data-hub-mode="dark"] .pa-hub-mode-btn:hover,
        #pa-adm-shell[data-hub-mode="dark"] .pa-hub-mode-btn[aria-pressed="true"],
        #pa-adm-shell[data-hub-mode="dark"] .pa-hub-theme-btn:hover,
        #pa-adm-shell[data-hub-mode="dark"] .pa-hub-theme-btn[aria-expanded="true"]{background:var(--hub-dk-surface-2);border-color:rgba(255,255,255,.22);color:#fff}
        #pa-adm-shell[data-hub-mode="dark"] .pa-hub-theme-menu,
        #pa-adm-shell[data-hub-mode="dark"] .pa-ver-popover,
        #pa-adm-shell[data-hub-mode="dark"] .pa-tnav-menu,
        #pa-adm-shell[data-hub-mode="dark"] dialog#pa-grid-edit-dlg{background:var(--hub-dk-surface);border-color:var(--hub-dk-border);color:var(--hub-dk-text)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-ht-opt,
        #pa-adm-shell[data-hub-mode="dark"] .pa-tnav-menu a{color:#E2E8F0 !important}
        #pa-adm-shell[data-hub-mode="dark"] .pa-ht-opt:hover,
        #pa-adm-shell[data-hub-mode="dark"] .pa-ht-opt[aria-checked="true"],
        #pa-adm-shell[data-hub-mode="dark"] .pa-tnav-menu a:hover,
        #pa-adm-shell[data-hub-mode="dark"] .pa-tnav-menu a.is-active{background:var(--hub-dk-surface-2);border-color:var(--hub-dk-border);color:#fff !important}
        #pa-adm-shell[data-hub-mode="dark"] .pa-ht-opt-desc,
        #pa-adm-shell[data-hub-mode="dark"] .pa-ht-menu-head{color:var(--hub-dk-muted)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-ht-opt-chk{color:var(--hub-dk-accent)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-ht-sep{background:var(--hub-dk-border)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-ver:not(.has-upd){background:var(--hub-dk-surface);border-color:var(--hub-dk-border);color:var(--hub-dk-text)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-dash-tabs,
        #pa-adm-shell[data-hub-mode="dark"] .pa-it-subnav,
        #pa-adm-shell[data-hub-mode="dark"] .pa-set-tabs,
        #pa-adm-shell[data-hub-mode="dark"] .pa-grid-board-wrap,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-filterbar,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-bulkbar,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-mod-chips,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-src-box,
        #pa-adm-shell[data-hub-mode="dark"] .pa-slot-toolbar{background:var(--hub-dk-surface-2);border-color:var(--hub-dk-border)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-dash-tab:not(.is-active),
        #pa-adm-shell[data-hub-mode="dark"] .pa-it-subbtn:not(.is-active),
        #pa-adm-shell[data-hub-mode="dark"] .pa-set-tab.is-active,
        #pa-adm-shell[data-hub-mode="dark"] .pa-segbar-wrap,
        #pa-adm-shell[data-hub-mode="dark"] .pa-kpi3d-card,
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-fold,
        #pa-adm-shell[data-hub-mode="dark"] .pa-set-acc,
        #pa-adm-shell[data-hub-mode="dark"] .pa-charter-card,
        #pa-adm-shell[data-hub-mode="dark"] .pa-preset-hub,
        #pa-adm-shell[data-hub-mode="dark"] .pa-theme-card,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-kpi,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-composer,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-list-card,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-viewbar,
        #pa-adm-shell[data-hub-mode="dark"] .pa-grid-toolbar,
        #pa-adm-shell[data-hub-mode="dark"] .pa-gb-card,
        #pa-adm-shell[data-hub-mode="dark"] .pa-ticker-admin-bar,
        #pa-adm-shell[data-hub-mode="dark"] .pa-slot-group,
        #pa-adm-shell[data-hub-mode="dark"] .pa-slot-card.is-empty,
        #pa-adm-shell[data-hub-mode="dark"] .pa-card-row,
        #pa-adm-shell[data-hub-mode="dark"] .pa-slide-row{background:var(--hub-dk-surface) !important;border-color:var(--hub-dk-border) !important;color:var(--hub-dk-text)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-set-acc>summary,
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-fold>summary,
        #pa-adm-shell[data-hub-mode="dark"] .pa-charter-verify,
        #pa-adm-shell[data-hub-mode="dark"] .pa-quick-flow,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-step,
        #pa-adm-shell[data-hub-mode="dark"] .pa-sf-status-bar,
        #pa-adm-shell[data-hub-mode="dark"] .pa-ticker-live-prev,
        #pa-adm-shell[data-hub-mode="dark"] .pa-preset-card{background:var(--hub-dk-surface-2) !important;border-color:var(--hub-dk-border) !important;color:var(--hub-dk-text)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-set-stickybar{background:rgba(17,24,39,.95);border-color:var(--hub-dk-accent)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-dash-tab.is-active,
        #pa-adm-shell[data-hub-mode="dark"] .pa-it-subbtn.is-active,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-cta-btn,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-cat-pill.is-active,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-viewbtn.is-active,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-mod-chip.is-active,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-chip.is-active{background:var(--hub-dk-accent-btn);border-color:var(--hub-dk-accent);color:#fff !important}
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-cat-pill:not(.is-active),
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-viewbtn:not(.is-active),
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-mod-chip:not(.is-active),
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-chip:not(.is-active),
        #pa-adm-shell[data-hub-mode="dark"] .pa-slot-yr-pill:not(.is-active),
        #pa-adm-shell[data-hub-mode="dark"] .pa-charter-btn{background:var(--hub-dk-surface-2);border-color:var(--hub-dk-border);color:#E2E8F0 !important}
        #pa-adm-shell[data-hub-mode="dark"] .pa-kpi3d-val,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-kpi-val,
        #pa-adm-shell[data-hub-mode="dark"] .pa-charter-title,
        #pa-adm-shell[data-hub-mode="dark"] .pa-charter-item-title,
        #pa-adm-shell[data-hub-mode="dark"] .pa-preset-title,
        #pa-adm-shell[data-hub-mode="dark"] .pa-gb-title,
        #pa-adm-shell[data-hub-mode="dark"] .pa-slot-title,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-mod-title,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-comp-head h2,
        #pa-adm-shell[data-hub-mode="dark"] .pa-dlg-head h2{color:#F8FAFC}
        #pa-adm-shell[data-hub-mode="dark"] .pa-kpi3d-lbl,
        #pa-adm-shell[data-hub-mode="dark"] .pa-kpi3d-sub,
        #pa-adm-shell[data-hub-mode="dark"] .pa-kpi3d-hint,
        #pa-adm-shell[data-hub-mode="dark"] .pa-charter-item-desc,
        #pa-adm-shell[data-hub-mode="dark"] .pa-charter-meta,
        #pa-adm-shell[data-hub-mode="dark"] .pa-preset-desc,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-kpi-lbl,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-kpi-sub,
        #pa-adm-shell[data-hub-mode="dark"] .pa-gb-sub,
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-colophon{color:var(--hub-dk-muted)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-kpi3d-tag{background:var(--hub-dk-accent-soft);color:var(--hub-dk-accent)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-kpi3d-meter,
        #pa-adm-shell[data-hub-mode="dark"] .pa-segbar-track{background:rgba(255,255,255,.1)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-segbar-legend,
        #pa-adm-shell[data-hub-mode="dark"] .pa-set-tab:not(.is-active){color:#CBD5E1}
        #pa-adm-shell[data-hub-mode="dark"] .pa-charter-links a,
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-colophon-links a,
        #pa-adm-shell[data-hub-mode="dark"] a:not(.button):not(.pa-doc-cta-btn):not(.pa-export-btn):not(.pa-adm-nav a){color:var(--hub-dk-accent)}
        #pa-adm-shell[data-hub-mode="dark"] .widefat{background:var(--hub-dk-surface);border-color:var(--hub-dk-border);color:var(--hub-dk-text)}
        #pa-adm-shell[data-hub-mode="dark"] .widefat thead th,
        #pa-adm-shell[data-hub-mode="dark"] .widefat tfoot th,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-tbl th{background:var(--hub-dk-surface-2) !important;border-bottom-color:var(--hub-dk-border);color:#F8FAFC}
        #pa-adm-shell[data-hub-mode="dark"] .widefat td{border-bottom-color:var(--hub-dk-border);color:#E2E8F0}
        #pa-adm-shell[data-hub-mode="dark"] .striped>tbody>:nth-child(odd){background:rgba(255,255,255,.025)}
        #pa-adm-shell[data-hub-mode="dark"] input[type="text"],
        #pa-adm-shell[data-hub-mode="dark"] input[type="url"],
        #pa-adm-shell[data-hub-mode="dark"] input[type="email"],
        #pa-adm-shell[data-hub-mode="dark"] input[type="search"],
        #pa-adm-shell[data-hub-mode="dark"] input[type="number"],
        #pa-adm-shell[data-hub-mode="dark"] input[type="date"],
        #pa-adm-shell[data-hub-mode="dark"] input[type="password"],
        #pa-adm-shell[data-hub-mode="dark"] select,
        #pa-adm-shell[data-hub-mode="dark"] textarea{background:#090D16 !important;border-color:rgba(255,255,255,.18) !important;color:#F8FAFC !important}
        #pa-adm-shell[data-hub-mode="dark"] .button:not(.button-primary),
        #pa-adm-shell[data-hub-mode="dark"] .button.pa-btn-lite,
        #pa-adm-shell[data-hub-mode="dark"] .pa-btn-lite{background:var(--hub-dk-surface-2) !important;border-color:rgba(255,255,255,.18) !important;color:#E2E8F0 !important}
        #pa-adm-shell[data-hub-mode="dark"] .button:not(.button-primary):hover,
        #pa-adm-shell[data-hub-mode="dark"] .pa-btn-lite:hover{background:#293548 !important;border-color:var(--hub-dk-accent) !important;color:#fff !important}
        #pa-adm-shell[data-hub-mode="dark"] .button-primary{background:var(--hub-dk-accent-btn);border-color:var(--hub-dk-accent);color:#fff}
        #pa-adm-shell[data-hub-mode="dark"] .pa-sec-pill{background:var(--hub-dk-surface-2);border-color:var(--hub-dk-border);color:#E2E8F0}
        #pa-adm-shell[data-hub-mode="dark"] .pa-sec-pill.is-ok,
        #pa-adm-shell[data-hub-mode="dark"] .pa-set-badge.is-ok,
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-banner-ok{background:rgba(16,185,129,.16) !important;border-color:rgba(52,211,153,.4) !important;color:#A7F3D0 !important}
        #pa-adm-shell[data-hub-mode="dark"] .pa-sec-pill.is-warn,
        #pa-adm-shell[data-hub-mode="dark"] .pa-set-badge.is-warn,
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-banner-warn{background:rgba(245,158,11,.16) !important;border-color:rgba(251,191,36,.4) !important;color:#FDE68A !important}
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-banner-danger{background:rgba(239,68,68,.16) !important;border-color:rgba(248,113,113,.4) !important;color:#FECACA !important}
        #pa-adm-shell[data-hub-mode="dark"] .pa-adm-banner-info{background:var(--hub-dk-surface-2) !important;border-color:var(--hub-dk-border) !important;color:#CBD5E1 !important}
        #pa-adm-shell[data-hub-mode="dark"] .pa-v3-motto-toast{background:var(--hub-dk-surface);border-color:var(--hub-dk-border);border-left-color:var(--hub-dk-accent)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-v3-motto-kicker{color:var(--hub-dk-accent)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-v3-motto-quote{color:var(--hub-dk-text)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-charter-host,
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-dropzone{background:#090D16;border-color:var(--hub-dk-border);color:var(--hub-dk-text)}
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-drop-title{color:#F8FAFC}
        #pa-adm-shell[data-hub-mode="dark"] .pa-doc-drop-sub,
        #pa-adm-shell[data-hub-mode="dark"] .pa-charter-verify-lbl{color:var(--hub-dk-muted)}
        #pa-adm-shell[data-hub-mode="dark"] [style*="background:#fff"],
        #pa-adm-shell[data-hub-mode="dark"] [style*="background: #fff"],
        #pa-adm-shell[data-hub-mode="dark"] [style*="background:#f8fafc"],
        #pa-adm-shell[data-hub-mode="dark"] [style*="background:#f8fbf9"]{background:var(--hub-dk-surface) !important;border-color:var(--hub-dk-border) !important;color:var(--hub-dk-text)}
        #pa-adm-shell[data-hub-mode="dark"] [style*="color:#043927"],
        #pa-adm-shell[data-hub-mode="dark"] [style*="color:#056e4f"],
        #pa-adm-shell[data-hub-mode="dark"] [style*="color:#0f172a"],
        #pa-adm-shell[data-hub-mode="dark"] [style*="color:#334155"]{color:#E2E8F0 !important}
    </style>

    <?php
    $admIconSvg = static function (string $key): string {
        $paths = array(
            'dash'      => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
            'home'      => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
            'menu'      => '<line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="14" y2="18"/>',
            'frame'     => '<rect x="3" y="4" width="18" height="16" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/>',
            'building'  => '<path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 9v.01M15 9v.01M9 13v.01M15 13v.01"/>',
            'image'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10.5" r="1.5"/><path d="m21 15-5-5L5 19"/>',
            'sparkles'  => '<path d="m12 3-1.9 5.1L5 10l5.1 1.9L12 17l1.9-5.1L19 10l-5.1-1.9z"/>',
            'video'     => '<polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2"/>',
            'heart'     => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
            'folder'    => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
            'calendar'  => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
            'scale'     => '<path d="M12 3v18"/><path d="M6 7h12"/><path d="m3 14 3-7 3 7a3 3 0 0 1-6 0z"/><path d="m15 14 3-7 3 7a3 3 0 0 1-6 0z"/><path d="M8 21h8"/>',
            'megaphone' => '<path d="m3 11 18-5v12L3 13v-2z"/><path d="M11 13.5v4.5a2 2 0 0 1-4 0v-3.5"/>',
            'chart'     => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
            'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'mappin'    => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
            'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.09a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.09a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
            'lock'      => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        );
        $d = $paths[$key] ?? $paths['dash'];
        return '<svg class="pa-adm-nav-ico" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    };

    $admNavGroups = array(
        array(
            'type'        => 'single',
            'group_label' => '',
            'label'       => 'Dashboard SINOVA',
            'url'         => $tabBaseUrl . 'compliance',
            'active'      => ($activeTab === 'compliance'),
            'ico'         => 'dash',
            'badge'       => (string) $audit['weighted_total'],
        ),
    );
    if ($isAdm) {
        $admNavGroups[] = array(
            'type'        => 'group',
            'group_label' => 'Konten & Tampilan',
            'label'       => 'Konten & Tampilan',
            'ico'         => 'home',
            'items'       => array(
                array('label' => 'Tampilan Beranda', 'url' => $tabBaseUrl . 'homepage', 'active' => ($activeTab === 'homepage'), 'ico' => 'home'),
                array('label' => 'Menu, Sub-Menu & Sematan', 'url' => $tabBaseUrl . 'menus', 'active' => in_array($activeTab, array('menus', 'iframes'), true), 'ico' => 'menu'),
                array('label' => 'Identitas Satker & Footer', 'url' => $tabBaseUrl . 'settings', 'active' => ($activeTab === 'settings'), 'ico' => 'building'),
            ),
        );
    }
    if (in_array('upload', $allowedTabs, true)) {
        $reqFilterCat = ($activeTab === 'upload' && isset($_GET['filter_cat'])) ? sanitize_key((string) $_GET['filter_cat']) : '';
        $navDocItems  = array(
            array('label' => 'Semua Arsip (23 Modul)', 'url' => $tabBaseUrl . 'upload', 'active' => ($activeTab === 'upload' && $reqFilterCat === ''), 'ico' => 'folder'),
        );
        $catNavDefs = array(
            'keuangan'     => array('cat' => 'Keuangan & Anggaran',              'label' => 'Keuangan (LRA/Neraca/CALK/PNBP/DIPA/BMN)', 'ico' => 'chart'),
            'sakip'        => array('cat' => 'Perencanaan & SAKIP',              'label' => 'Perencanaan & SAKIP (LKjIP/IKU/Renstra)',    'ico' => 'dash'),
            'kepaniteraan' => array('cat' => 'Kepaniteraan & Biaya Perkara',     'label' => 'Kepaniteraan (LIPA 7/Sisa Panjar/Prodeo)',   'ico' => 'scale'),
            'layanan'      => array('cat' => 'Layanan Publik, PPID & Kepatuhan', 'label' => 'PPID, Survei, LHKPN/LHKASN & MoU',           'ico' => 'users'),
        );
        foreach ($catNavDefs as $cKey => $cDef) {
            $hasModInCat = false;
            foreach ($uploadCatalog as $mCfg) {
                if (($mCfg['category'] ?? '') === $cDef['cat']) {
                    $hasModInCat = true;
                    break;
                }
            }
            if ($hasModInCat) {
                $navDocItems[] = array(
                    'label'  => $cDef['label'],
                    'url'    => $tabBaseUrl . 'upload&view=table&filter_cat=' . $cKey,
                    'active' => ($activeTab === 'upload' && $reqFilterCat === $cKey),
                    'ico'    => $cDef['ico'],
                );
            }
        }
        $admNavGroups[] = array(
            'type'        => 'group',
            'group_label' => 'Transparansi & Arsip',
            'label'       => 'Transparansi & Arsip',
            'ico'         => 'folder',
            'items'       => $navDocItems,
        );
    }
    if (in_array('data', $allowedTabs, true) || in_array('survey', $allowedTabs, true)) {
        $pubItems = array();
        if (in_array('survey', $allowedTabs, true)) {
            $pubItems[] = array('label' => 'Survei SKM/SPAK/SPKP', 'url' => $tabBaseUrl . 'survey', 'active' => ($activeTab === 'survey'), 'ico' => 'chart');
        }
        if (in_array('data', $allowedTabs, true)) {
            $pubItems[] = array('label' => 'Slider Beranda', 'url' => $tabBaseUrl . 'data&rec_type=slider', 'active' => ($activeTab === 'data' && $curRecType === 'slider'), 'ico' => 'image');
            $pubItems[] = array('label' => 'Inovasi Layanan', 'url' => $tabBaseUrl . 'data&rec_type=inovasi', 'active' => ($activeTab === 'data' && $curRecType === 'inovasi'), 'ico' => 'sparkles');
            $pubItems[] = array('label' => 'Galeri Video', 'url' => $tabBaseUrl . 'data&rec_type=video', 'active' => ($activeTab === 'data' && $curRecType === 'video'), 'ico' => 'video');
            $pubItems[] = array('label' => 'Ucapan & Belasungkawa', 'url' => $tabBaseUrl . 'data&rec_type=ucapan', 'active' => ($activeTab === 'data' && $curRecType === 'ucapan'), 'ico' => 'heart');
        }
        if ($isAdm) {
            $pubItems[] = array('label' => 'Feed Media Sosial', 'url' => $tabBaseUrl . 'settings#pa-social-feed-section', 'active' => false, 'ico' => 'sparkles');
        }
        $admNavGroups[] = array(
            'type'        => 'group',
            'group_label' => 'Publikasi',
            'label'       => 'Publikasi',
            'ico'         => 'image',
            'items'       => $pubItems,
        );
    }
    if (in_array('data', $allowedTabs, true)) {
        $kepaItems = array(
            array('label' => 'Jadwal Sidang', 'url' => $tabBaseUrl . 'data&rec_type=jadwal', 'active' => ($activeTab === 'data' && ($curRecType === 'jadwal' || $curRecType === '')), 'ico' => 'calendar'),
            array('label' => 'Daftar Perkara (LIPA 1)', 'url' => $tabBaseUrl . 'data&rec_type=perkara', 'active' => ($activeTab === 'data' && $curRecType === 'perkara'), 'ico' => 'scale'),
            array('label' => 'Putusan Pilihan', 'url' => $tabBaseUrl . 'data&rec_type=putusan', 'active' => ($activeTab === 'data' && $curRecType === 'putusan'), 'ico' => 'scale'),
        );
        if (!function_exists('pa_sinova_is_ghaib_enabled') || pa_sinova_is_ghaib_enabled($cfg)) {
            $kepaItems[] = array('label' => 'Panggilan Ghaib', 'url' => $tabBaseUrl . 'data&rec_type=ghaib', 'active' => ($activeTab === 'data' && $curRecType === 'ghaib'), 'ico' => 'megaphone');
        }
        $kepaItems[] = array('label' => 'Statistik Perkara', 'url' => $tabBaseUrl . 'data&rec_type=statistik', 'active' => ($activeTab === 'data' && $curRecType === 'statistik'), 'ico' => 'chart');
        $admNavGroups[] = array(
            'type'        => 'group',
            'group_label' => 'Kepaniteraan',
            'label'       => 'Kepaniteraan',
            'ico'         => 'scale',
            'items'       => $kepaItems,
        );
        $kesekItems = array(
            array('label' => 'Pejabat & Pegawai', 'url' => $tabBaseUrl . 'data&rec_type=pegawai', 'active' => ($activeTab === 'data' && $curRecType === 'pegawai'), 'ico' => 'users'),
            array('label' => 'Wilayah Yurisdiksi', 'url' => $tabBaseUrl . 'data&rec_type=yurisdiksi', 'active' => ($activeTab === 'data' && $curRecType === 'yurisdiksi'), 'ico' => 'mappin'),
        );
        if (in_array('struktur', $allowedTabs, true)) {
            $kesekItems[] = array('label' => 'Struktur Organisasi', 'url' => $tabBaseUrl . 'struktur', 'active' => ($activeTab === 'struktur'), 'ico' => 'building');
        }
        $admNavGroups[] = array(
            'type'        => 'group',
            'group_label' => 'Kesekretariatan',
            'label'       => 'Kesekretariatan',
            'ico'         => 'users',
            'items'       => $kesekItems,
        );
    }
    $admNavGroups[] = array(
        'type'        => 'single',
        'group_label' => 'Sistem & IT',
        'label'       => $isAdm ? 'Pengaturan Lanjutan (IT)' : 'Keamanan Akun (MFA)',
        'url'         => $tabBaseUrl . ($isAdm ? 'advanced' : 'security'),
        'active'      => $isAdm ? $isItGroup : ($activeTab === 'security'),
        'ico'         => $isAdm ? 'settings' : 'lock',
        'badge'       => '',
    );
    ?>
    <div class="pa-adm-shell" id="pa-adm-shell" data-hub-theme="emerald" data-hub-mode="light">
        <script>
            (function(){
                try {
                    var sh = document.getElementById('pa-adm-shell');
                    if (!sh) return;
                    if (localStorage.getItem('pa_sinova_nav_pos') === 'top') sh.classList.add('is-nav-top');
                    else if (localStorage.getItem('pa_sinova_nav_collapsed') === '1') sh.classList.add('is-side-collapsed');
                    var ht = localStorage.getItem('pa_sinova_hub_theme') || 'emerald';
                    if (['emerald', 'slate', 'stone', 'nordic', 'mono', 'obsidian'].indexOf(ht) === -1) ht = 'emerald';
                    var hm = localStorage.getItem('pa_sinova_hub_mode');
                    if (hm !== 'dark' && hm !== 'light') hm = (ht === 'obsidian') ? 'dark' : 'light';
                    sh.setAttribute('data-hub-theme', ht);
                    sh.setAttribute('data-hub-mode', hm);
                } catch (e) {}
            })();
        </script>
        <aside class="pa-adm-side" aria-label="Navigasi Panel Admin SINOVA">
            <div class="pa-adm-brand">
                <?php $admLogo = trim((string) ($cfg['logo_url'] ?? '')); ?>
                <span class="pa-adm-emblem<?php echo $admLogo !== '' ? ' has-logo' : ''; ?>">
                    <?php if ($admLogo !== '') : ?>
                        <img src="<?php echo esc_url($admLogo); ?>" alt="Logo Satker">
                    <?php else : ?>PA<?php endif; ?>
                </span>
                <div class="pa-adm-brand-txt">
                    <strong><?php echo esc_html(function_exists('mb_substr') ? mb_substr($satkerLbl, 0, 26, 'UTF-8') : substr($satkerLbl, 0, 26)); ?></strong>
                    <span>Panel Admin</span>
                </div>
            </div>

            <div class="pa-adm-layout-ctrls">
                <button type="button" id="pa-nav-collapse-btn" class="pa-adm-ctrl-btn" aria-pressed="false" title="Lipat / bentangkan menu samping">
                    <span class="pa-adm-ctrl-ico" aria-hidden="true">◀</span>
                    <span class="pa-adm-ctrl-lbl">Lipat</span>
                </button>
                <button type="button" id="pa-nav-pos-btn" class="pa-adm-ctrl-btn" aria-pressed="false" title="Pindahkan menu ke atas agar area konten lebih lebar">
                    <span class="pa-adm-ctrl-ico" aria-hidden="true">⬆</span>
                    <span class="pa-adm-ctrl-lbl">Ke Atas</span>
                </button>
            </div>

            <nav class="pa-adm-nav pa-adm-nav-vertical" aria-label="Menu Samping SINOVA">
                <?php foreach ($admNavGroups as $grp) : ?>
                    <?php if (!empty($grp['group_label'])) : ?>
                        <div class="pa-adm-grp-lbl"><?php echo esc_html($grp['group_label']); ?></div>
                    <?php endif; ?>
                    <?php if ($grp['type'] === 'single') : ?>
                        <a href="<?php echo esc_url($grp['url']); ?>" class="<?php echo !empty($grp['active']) ? 'is-active' : ''; ?>" data-nav-label="<?php echo esc_attr($grp['label']); ?>">
                            <span class="pa-adm-nav-link-in"><?php echo $admIconSvg($grp['ico']); ?><span class="pa-adm-nav-label"><?php echo esc_html($grp['label']); ?></span></span>
                            <?php if (!empty($grp['badge'])) : ?><small class="pa-adm-nav-badge"><?php echo esc_html($grp['badge']); ?></small><?php endif; ?>
                        </a>
                    <?php else : ?>
                        <?php foreach ($grp['items'] as $it) : ?>
                            <a href="<?php echo esc_url($it['url']); ?>" class="<?php echo !empty($it['active']) ? 'is-active' : ''; ?>" data-nav-label="<?php echo esc_attr($it['label']); ?>">
                                <span class="pa-adm-nav-link-in"><?php echo $admIconSvg($it['ico']); ?><span class="pa-adm-nav-label"><?php echo esc_html($it['label']); ?></span></span>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>

            <nav class="pa-adm-nav-horizontal" aria-label="Menu Atas SINOVA">
                <?php foreach ($admNavGroups as $grp) : ?>
                    <?php if ($grp['type'] === 'single') : ?>
                        <a href="<?php echo esc_url($grp['url']); ?>" class="pa-tnav-link<?php echo !empty($grp['active']) ? ' is-active' : ''; ?>">
                            <?php echo $admIconSvg($grp['ico']); ?>
                            <span><?php echo esc_html($grp['label']); ?></span>
                            <?php if (!empty($grp['badge'])) : ?><small class="pa-adm-nav-badge"><?php echo esc_html($grp['badge']); ?></small><?php endif; ?>
                        </a>
                    <?php else :
                        $hasGroupAct = false;
                        foreach ($grp['items'] as $it) {
                            if (!empty($it['active'])) {
                                $hasGroupAct = true;
                                break;
                            }
                        }
                    ?>
                        <div class="pa-tnav-drop">
                            <button type="button" class="pa-tnav-btn<?php echo $hasGroupAct ? ' has-active' : ''; ?>" aria-expanded="false">
                                <?php echo $admIconSvg($grp['ico']); ?>
                                <span><?php echo esc_html($grp['label']); ?></span>
                                <span class="pa-tnav-caret" aria-hidden="true">▾</span>
                            </button>
                            <div class="pa-tnav-menu" hidden>
                                <?php foreach ($grp['items'] as $it) : ?>
                                    <a href="<?php echo esc_url($it['url']); ?>" class="<?php echo !empty($it['active']) ? 'is-active' : ''; ?>">
                                        <span class="pa-adm-nav-link-in"><?php echo $admIconSvg($it['ico']); ?><span><?php echo esc_html($it['label']); ?></span></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        </aside>

        <main class="pa-adm-main">
            <div class="pa-adm-topbar">
                <h1>
                    <?php echo esc_html(wp_strip_all_tags($tabLabels[$activeTab] ?? 'SINOVA Hub')); ?>
                    <span class="pa-adm-tip" tabindex="0" data-tip="Panel operator khusus standar SK Dirjen Badilag 2722/2026. Istilah teknis SINOVA tidak tampil di website publik." aria-label="Info panel">i</span>
                </h1>
                <div class="pa-adm-top-actions">
                    <div class="pa-hub-appearance" id="pa-hub-appearance">
                        <button type="button" id="pa-hub-mode-toggle" class="pa-hub-mode-btn" aria-pressed="false" title="Beralih antara Mode Terang dan Mode Gelap Panel Admin">
                            <span class="pa-hub-mode-ico" id="pa-hub-mode-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg></span>
                            <span id="pa-hub-mode-lbl">Gelap</span>
                        </button>
                        <div class="pa-hub-theme-wrap" id="pa-hub-theme-wrap">
                            <button type="button" id="pa-hub-theme-toggle" class="pa-hub-theme-btn" aria-expanded="false" aria-haspopup="menu" aria-controls="pa-hub-theme-menu" title="Pilih gaya tampilan SINOVA Hub">
                                <span class="pa-ht-swatch" id="pa-ht-active-swatch" aria-hidden="true"></span>
                                <span id="pa-ht-active-lbl">Zamrud PA</span>
                                <span class="pa-ht-caret" aria-hidden="true">▾</span>
                            </button>
                            <div id="pa-hub-theme-menu" class="pa-hub-theme-menu" role="menu" aria-label="Pilih Gaya Tampilan SINOVA Hub" hidden>
                                <div class="pa-ht-menu-head">Gaya Tampilan Modern</div>
                                <button type="button" class="pa-ht-opt" role="menuitemradio" aria-checked="false" data-hub-pick="slate">
                                    <span class="pa-ht-opt-dot" style="background:linear-gradient(135deg,#F8FAFC 50%,#4F46E5 50%);"></span>
                                    <span class="pa-ht-opt-txt"><span class="pa-ht-opt-name">Alabaster Slate</span><span class="pa-ht-opt-desc">Bersih &amp; fokus gaya Stripe / Linear</span></span>
                                    <span class="pa-ht-opt-chk" aria-hidden="true">✓</span>
                                </button>
                                <button type="button" class="pa-ht-opt" role="menuitemradio" aria-checked="false" data-hub-pick="stone">
                                    <span class="pa-ht-opt-dot" style="background:linear-gradient(135deg,#FAF9F6 50%,#B45309 50%);"></span>
                                    <span class="pa-ht-opt-txt"><span class="pa-ht-opt-name">Warm Paper &amp; Stone</span><span class="pa-ht-opt-desc">Hangat &amp; tenang gaya Notion</span></span>
                                    <span class="pa-ht-opt-chk" aria-hidden="true">✓</span>
                                </button>
                                <button type="button" class="pa-ht-opt" role="menuitemradio" aria-checked="false" data-hub-pick="nordic">
                                    <span class="pa-ht-opt-dot" style="background:linear-gradient(135deg,#F3F5F7 50%,#1E3A8A 50%);"></span>
                                    <span class="pa-ht-opt-txt"><span class="pa-ht-opt-name">Nordic Ink</span><span class="pa-ht-opt-desc">Formal &amp; tegas gaya GitHub / Tailscale</span></span>
                                    <span class="pa-ht-opt-chk" aria-hidden="true">✓</span>
                                </button>
                                <button type="button" class="pa-ht-opt" role="menuitemradio" aria-checked="false" data-hub-pick="mono">
                                    <span class="pa-ht-opt-dot" style="background:linear-gradient(135deg,#FAFAFA 50%,#171717 50%);"></span>
                                    <span class="pa-ht-opt-txt"><span class="pa-ht-opt-name">Monochrome Minimal</span><span class="pa-ht-opt-desc">Tajam &amp; bebas distraksi gaya Vercel</span></span>
                                    <span class="pa-ht-opt-chk" aria-hidden="true">✓</span>
                                </button>
                                <button type="button" class="pa-ht-opt" role="menuitemradio" aria-checked="false" data-hub-pick="obsidian">
                                    <span class="pa-ht-opt-dot" style="background:linear-gradient(135deg,#0B0F17 50%,#2DD4BF 50%);"></span>
                                    <span class="pa-ht-opt-txt"><span class="pa-ht-opt-name">Midnight Obsidian</span><span class="pa-ht-opt-desc">Gelap nyaman mata gaya Linear Dark</span></span>
                                    <span class="pa-ht-opt-chk" aria-hidden="true">✓</span>
                                </button>
                                <div class="pa-ht-sep" role="separator"></div>
                                <button type="button" class="pa-ht-opt" role="menuitemradio" aria-checked="true" data-hub-pick="emerald">
                                    <span class="pa-ht-opt-dot" style="background:linear-gradient(135deg,#043927 50%,#C9A227 50%);"></span>
                                    <span class="pa-ht-opt-txt"><span class="pa-ht-opt-name">Zamrud PA (Klasik)</span><span class="pa-ht-opt-desc">Hijau-emas resmi bawaan satker</span></span>
                                    <span class="pa-ht-opt-chk" aria-hidden="true">✓</span>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php $ghCommitsUrl = 'https://github.com/' . (defined('PA_SINOVA_GITHUB_REPO') ? (string) PA_SINOVA_GITHUB_REPO : 'kang-devlp/pa-wordpress-sinova-starter') . '/commits/main'; ?>
                    <div class="pa-adm-ver-wrap" id="pa-ver-wrap">
                        <?php if ($isAdm) : ?>
                            <button type="button" id="pa-ver-toggle" class="pa-adm-ver<?php echo !empty($updInfo['has_update']) ? ' has-upd' : ''; ?>" aria-expanded="false" aria-controls="pa-ver-popover" title="Sorot untuk ringkasan, klik untuk cek pembaruan">
                                <span class="pa-adm-ver-dot" aria-hidden="true"></span>
                                <span>v<?php echo esc_html(PA_SINOVA_STARTER_VERSION); ?><?php echo !empty($updInfo['has_update']) ? ' · Update' : ''; ?></span>
                                <span aria-hidden="true" style="font-size:10px;">▾</span>
                            </button>
                        <?php else : ?>
                            <span class="pa-adm-ver" tabindex="0"><span class="pa-adm-ver-dot" aria-hidden="true"></span><span>v<?php echo esc_html(PA_SINOVA_STARTER_VERSION); ?></span></span>
                        <?php endif; ?>
                        <div class="pa-ver-hover-card" role="tooltip" aria-label="Ringkasan pembaruan versi">
                            <div class="pa-ver-hover-head">Baru di <?php echo esc_html(pa_sinova_format_version_label(PA_SINOVA_STARTER_VERSION)); ?></div>
                            <ul class="pa-ver-hover-list">
                                <li>• Tata Letak Adaptif YouTube Playlist (1 Video Penuh, 2–3 di Bawah, &gt;3 di Samping, Tanpa Thumbnail Mini)</li>
                                <li>• Polesan Kartu Pimpinan Tunggal Proporsional &amp; Anti-Duplikasi Jabatan</li>
                                <li>• Pengaturan &amp; Judul Coverflow 3D Pimpinan + Audit Judul Blok (v3.2.8)</li>
                                <li>• Perbaikan Gambar &amp; Kontras Tinggi RSS MA/Badilag (v3.2.8)</li>
                                <li>• Slider Inovasi (&gt;4 Item), RV Auto-Key &amp; Anti-Blank MFA (v3.2.7)</li>
                            </ul>
                            <div class="pa-ver-hover-foot">
                                <a href="<?php echo esc_url($ghCommitsUrl); ?>" target="_blank" rel="noopener noreferrer">Detail di GitHub ↗</a>
                            </div>
                        </div>
                        <?php if ($isAdm) : ?>
                            <div id="pa-ver-popover" class="pa-ver-popover" hidden>
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;">
                                    <strong style="color:#043927;font-size:13.5px;">Status &amp; Pembaruan</strong>
                                    <button type="button" id="pa-ver-close" class="pa-banner-close" aria-label="Tutup">✕</button>
                                </div>
                                <div style="font-size:12px;color:#334155;line-height:1.5;margin-bottom:10px;">
                                    <?php if (!empty($updInfo['has_update'])) : ?>
                                        <div style="padding:6px 8px;border-radius:7px;background:#fffbeb;border:1px solid #fcd34d;color:#92400e;">
                                            <strong>Pembaruan <?php echo esc_html(pa_sinova_format_version_label((string) $updInfo['latest'])); ?> tersedia</strong>
                                        </div>
                                    <?php else : ?>
                                        <div style="color:#15803d;font-weight:700;">✔ Versi terbaru (<?php echo esc_html(pa_sinova_format_version_label(PA_SINOVA_STARTER_VERSION)); ?>)</div>
                                    <?php endif; ?>
                                    <?php if (!empty($updInfo['sig_status']['verified'])) : ?>
                                        <div style="margin-top:4px;font-size:11px;color:#056e4f;font-weight:700;">&#128274; Manifes GitHub terverifikasi Ed25519</div>
                                    <?php endif; ?>
                                    <div style="margin-top:6px;font-size:11.5px;color:#64748b;display:flex;align-items:center;flex-wrap:wrap;gap:6px;">
                                        <span>Data &amp; tampilan aman · <a href="<?php echo esc_url($ghCommitsUrl); ?>" target="_blank" rel="noopener noreferrer" style="color:#056e4f;font-weight:700;">Detail di GitHub ↗</a></span>
                                        <?php echo pa_sinova_info_tip(pa_sinova_community_credits_text(), 'Kontributor satker'); ?>
                                    </div>
                                </div>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <form method="post" style="margin:0;">
                                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                        <input type="hidden" name="pa_sinova_action" value="check_github_update">
                                        <input type="hidden" name="return_tab" value="<?php echo esc_attr($activeTab); ?>">
                                        <button type="submit" class="button button-secondary button-small">🔄 Cek Pembaruan</button>
                                    </form>
                                    <?php if (!empty($updInfo['has_update'])) : ?>
                                        <form method="post" style="margin:0;" onsubmit="return confirm('Perbarui PA SINOVA ke v<?php echo esc_js((string) $updInfo['latest']); ?>? Berita, dokumen, menu &amp; tampilan tetap aman.');">
                                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                            <input type="hidden" name="pa_sinova_action" value="apply_github_update">
                                            <input type="hidden" name="return_tab" value="<?php echo esc_attr($activeTab); ?>">
                                            <button type="submit" class="button button-primary button-small">⬇ Perbarui ke v<?php echo esc_html((string) $updInfo['latest']); ?></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <a class="button" href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener noreferrer">Lihat Situs ↗</a>
                    <form method="post" style="margin:0;">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="purge_html_cache">
                        <button type="submit" class="button">↻ Bersihkan Cache</button>
                    </form>
                </div>
            </div>

            <?php if (!get_user_meta(get_current_user_id(), 'pa_sinova_v3_motto_seen', true)) :
                $mottoNonce = wp_create_nonce('pa_sinova_v3_motto');
                $mottoAjax  = admin_url('admin-ajax.php');
                $mottoFull  = 'Website Pengadilan Agama terbaik bukanlah yang menampilkan semua informasi sekaligus di layar pertama, melainkan yang paling cepat mengantar masyarakat menemukan layanan dan pengumuman lokalnya—sambil tetap menampung berita, artikel, serta info MA/Badilag/PTA secara tertib, seragam, dan ringan diakses lewat HP.';
            ?>
                <aside id="pa-v3-motto-toast" class="pa-v3-motto-toast" role="note" aria-label="Prinsip Portal PA SINOVA Canopus" hidden>
                    <div style="flex:1 1 auto;min-width:0;">
                        <span class="pa-v3-motto-kicker">✦ <?php echo esc_html(pa_sinova_format_version_label(PA_SINOVA_STARTER_VERSION)); ?> · Prinsip Desain Portal PA</span>
                        <p class="pa-v3-motto-quote"><span id="pa-v3-motto-text"></span><span class="pa-motto-caret" aria-hidden="true"></span></p>
                    </div>
                    <button type="button" id="pa-v3-motto-close" class="pa-banner-close" title="Tutup pengingat" aria-label="Tutup pengingat">✕</button>
                </aside>
                <script>
                    (function(){
                        var box = document.getElementById('pa-v3-motto-toast');
                        var out = document.getElementById('pa-v3-motto-text');
                        var cls = document.getElementById('pa-v3-motto-close');
                        if (!box || !out) return;
                        try {
                            if (localStorage.getItem('pa_sinova_v3_motto_seen') === '1') {
                                box.remove();
                                return;
                            }
                        } catch (e) {}
                        box.hidden = false;
                        var text = <?php echo wp_json_encode($mottoFull); ?>;
                        var nonce = <?php echo wp_json_encode($mottoNonce); ?>;
                        var ajaxUrl = <?php echo wp_json_encode($mottoAjax); ?>;
                        var done = false, timer = null, fadeTimer = null, paused = false;

                        function persistSeen(){
                            try { localStorage.setItem('pa_sinova_v3_motto_seen', '1'); } catch (e) {}
                            if (window.fetch && ajaxUrl) {
                                var fd = new FormData();
                                fd.append('action', 'pa_sinova_dismiss_v3_motto');
                                fd.append('nonce', nonce);
                                fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd }).catch(function(){});
                            }
                        }
                        function closeToast(){
                            if (done) return;
                            done = true;
                            clearTimeout(timer);
                            clearTimeout(fadeTimer);
                            persistSeen();
                            box.style.maxHeight = (box.offsetHeight || 160) + 'px';
                            box.offsetHeight;
                            box.classList.add('is-fading');
                            setTimeout(function(){ if (box.parentNode) box.parentNode.removeChild(box); }, 700);
                        }
                        function scheduleAutoHide(){
                            clearTimeout(fadeTimer);
                            if (paused || done) return;
                            fadeTimer = setTimeout(closeToast, 9000);
                        }
                        if (cls) cls.addEventListener('click', closeToast);
                        box.addEventListener('mouseenter', function(){ paused = true; clearTimeout(fadeTimer); });
                        box.addEventListener('mouseleave', function(){ paused = false; if (box.classList.contains('is-typed')) scheduleAutoHide(); });

                        var reduceM = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                        if (reduceM) {
                            out.textContent = text;
                            box.classList.add('is-typed');
                            persistSeen();
                            scheduleAutoHide();
                            return;
                        }
                        var idx = 0;
                        function step(){
                            if (done) return;
                            if (idx < text.length) {
                                idx += 2;
                                out.textContent = text.slice(0, idx);
                                timer = setTimeout(step, 34);
                            } else {
                                out.textContent = text;
                                box.classList.add('is-typed');
                                persistSeen();
                                scheduleAutoHide();
                            }
                        }
                        timer = setTimeout(step, 180);
                    })();
                </script>
            <?php endif; ?>

            <?php if (!empty($updInfo['has_update']) && $isAdm && function_exists('pa_sinova_render_unique_update_banner')) : ?>
                <?php echo pa_sinova_render_unique_update_banner($updInfo, 'hub', $activeTab); ?>
            <?php endif; ?>

            <?php if ($hasRb && $isAdm) :
                $rbTo   = (string) ($rbMeta['to_version'] ?? PA_SINOVA_STARTER_VERSION);
                $rbFrom = (string) ($rbMeta['from_version'] ?? '');
            ?>
                <div class="pa-adm-banner pa-adm-banner-info" id="pa-update-info-banner" style="background:linear-gradient(90deg,#ecfdf5 0%,#fffbeb 100%);border:1px solid #86efac;border-left:4px solid #056e4f;">
                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;flex:1;">
                        <span>✔ <strong>Berhasil diperbarui ke <?php echo esc_html(pa_sinova_format_version_label($rbTo)); ?></strong><?php echo ($rbFrom !== '' && $rbFrom !== '-' && $rbFrom !== $rbTo) ? (' (dari ' . esc_html(pa_sinova_format_version_label($rbFrom)) . ')') : ''; ?> · <a href="<?php echo esc_url($ghCommitsUrl); ?>" target="_blank" rel="noopener noreferrer" style="color:#056e4f;font-weight:700;">Detail di GitHub ↗</a> <?php echo pa_sinova_info_tip(pa_sinova_community_credits_text(), 'Kontributor ' . pa_sinova_format_version_label(PA_SINOVA_STARTER_VERSION)); ?></span>
                    </div>
                    <form method="post" style="margin:0;">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="dismiss_update_banner">
                        <input type="hidden" name="return_tab" value="<?php echo esc_attr($activeTab); ?>">
                        <button type="submit" class="pa-banner-close" title="Tutup keterangan pembaruan" aria-label="Tutup keterangan pembaruan">✕</button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if ($isAdm && function_exists('pa_sinova_telemetry_should_show_banner') && pa_sinova_telemetry_should_show_banner()) : ?>
                <div class="pa-adm-banner pa-adm-banner-info" id="pa-telemetry-optin-banner" style="background:linear-gradient(90deg,#f0fdf4 0%,#fffbeb 100%);border:1px solid #cbd5e1;border-left:4px solid #C9A227;">
                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;flex:1;">
                        <span>🤝 <strong>Daftarkan satker Anda ke Direktori Komunitas PA SINOVA</strong> — bantu pengembang memantau sebaran versi <?php echo pa_sinova_info_tip('100% sukarela (default nonaktif). Hanya mengirim 4 info publik: nama satker, domain situs, versi PA SINOVA, & versi PHP/WP (1x seminggu). Tanpa alamat IP, password, isi database perkara, maupun akses balik. Dapat dibatalkan kapan saja di tab Keamanan.', 'Info Direktori Komunitas'); ?></span>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                        <form method="post" style="margin:0;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="telemetry_opt_in_enable">
                            <input type="hidden" name="return_tab" value="<?php echo esc_attr($activeTab); ?>">
                            <button type="submit" class="button button-primary button-small">✅ Setuju &amp; Daftarkan</button>
                        </form>
                        <form method="post" style="margin:0;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="telemetry_opt_in_dismiss">
                            <input type="hidden" name="return_tab" value="<?php echo esc_attr($activeTab); ?>">
                            <button type="submit" class="button button-secondary button-small" title="Ingatkan lagi pada rilis versi berikutnya">Tutup (Nanti)</button>
                        </form>
                        <form method="post" style="margin:0;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="telemetry_opt_in_dismiss_forever">
                            <input type="hidden" name="return_tab" value="<?php echo esc_attr($activeTab); ?>">
                            <button type="submit" style="background:transparent;border:none;color:#64748b;font-size:11.5px;text-decoration:underline;cursor:pointer;padding:4px 6px;" title="Sembunyikan banner secara permanen (tetap bisa mendaftar dari tab Keamanan)">Jangan tampilkan lagi</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (($cfg['preserve_existing_design'] ?? '0') === '1') : ?>
                <div class="pa-adm-banner pa-adm-banner-warn" id="pa-adoption-clarity-banner" style="border-left:4px solid #d97706;">
                    <span>
                        <strong>Mode Adopsi Aktif:</strong> Tema, menu utama, dan halaman beranda eksisting situs dipertahankan; dokumen transparansi &amp; data operasional SINOVA tetap berjalan normal.
                    </span>
                    <?php if ($isAdm) : ?>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=pa-sinova-starter&tab=migration')); ?>" class="button button-small">Kelola Mode Adopsi →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($isItGroup && $isAdm) : ?>
                <nav class="pa-it-subnav" aria-label="Sub-menu Pengaturan Lanjutan IT">
                    <a href="<?php echo esc_url($tabBaseUrl . 'advanced'); ?>" class="pa-it-subbtn<?php echo $activeTab === 'advanced' ? ' is-active' : ''; ?>">⚙ Keamanan Web, CSP &amp; API</a>
                    <a href="<?php echo esc_url($tabBaseUrl . 'content_studio'); ?>" class="pa-it-subbtn<?php echo $activeTab === 'content_studio' ? ' is-active' : ''; ?>">✨ Desain Postingan, HTML &amp; KangDevlp Builder</a>
                    <a href="<?php echo esc_url($tabBaseUrl . 'migration'); ?>" class="pa-it-subbtn<?php echo $activeTab === 'migration' ? ' is-active' : ''; ?>">🚀 Setup Awal, Seeder &amp; Migrasi</a>
                    <a href="<?php echo esc_url($tabBaseUrl . 'security'); ?>" class="pa-it-subbtn<?php echo $activeTab === 'security' ? ' is-active' : ''; ?>">🛡 Keamanan Akun (MFA), FIM &amp; Update</a>
                </nav>
            <?php endif; ?>

            <?php if ($notice !== '') :
                $noticeClass = (preg_match('/^Gagal(?::|\s)/i', $notice) === 1) ? 'notice-error' : 'notice-success';
            ?>
                <div class="notice <?php echo esc_attr($noticeClass); ?> inline is-dismissible" style="margin:0 0 14px;"><p><strong><?php echo esc_html($notice); ?></strong></p></div>
            <?php endif; ?>

        <?php if ($activeTab === 'compliance') :
            $cntOk     = (int) ($report['counts']['lengkap'] ?? 0);
            $cntWarn   = (int) ($report['counts']['perhatian'] ?? 0);
            $cntEmpty  = (int) ($report['counts']['kosong'] ?? 0);
            $p1Green   = ($cntOk === 35);
            $p2Green   = ((float) ($audit['pilar2_pct'] ?? 0) >= 100);
            $p3Green   = ((float) ($audit['pilar3_pct'] ?? 0) >= 100);
            $allGreen  = ($p1Green && $p2Green && $p3Green);
            $hasRecs   = !empty($audit['recommendations']);
            $wTotal    = max(0.0, min(100.0, (float) ($audit['weighted_total'] ?? 0)));
            $p1Pct     = max(0.0, min(100.0, (float) ($audit['pilar1_pct'] ?? 0)));
            $p2Pct     = max(0.0, min(100.0, (float) ($audit['pilar2_pct'] ?? 0)));
            $p3Pct     = max(0.0, min(100.0, (float) ($audit['pilar3_pct'] ?? 0)));
            $repTotal  = max(0.0, min(100.0, (float) ($report['total'] ?? 0)));
            $ringC     = 301.59;
            $ringOff   = round($ringC * (1.0 - ($wTotal / 100.0)), 2);
            $okBarPct  = round(min(100, ($cntOk / 35) * 100), 1);
            $wnBarPct  = round(min(100, ($cntWarn / 35) * 100), 1);
            $emBarPct  = round(min(100, ($cntEmpty / 35) * 100), 1);
        ?>
            <section class="pa-score-hero" aria-label="Ringkasan Skor Gabungan 3 Pilar SINOVA">
                <div class="pa-score-orb">
                    <svg class="pa-score-svg" viewBox="0 0 120 120" aria-hidden="true">
                        <defs>
                            <linearGradient id="paScoreArcGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#E5C158"/>
                                <stop offset="55%" stop-color="#4ade80"/>
                                <stop offset="100%" stop-color="#10b981"/>
                            </linearGradient>
                        </defs>
                        <circle class="pa-score-track" cx="60" cy="60" r="48"/>
                        <circle class="pa-score-arc" cx="60" cy="60" r="48" stroke-dasharray="<?php echo esc_attr((string) $ringC); ?>" stroke-dashoffset="<?php echo esc_attr((string) $ringOff); ?>" data-pa-arc-target="<?php echo esc_attr((string) $ringOff); ?>" data-pa-arc-circ="<?php echo esc_attr((string) $ringC); ?>"/>
                    </svg>
                    <div class="pa-score-center">
                        <span class="pa-score-num" data-pa-count="<?php echo esc_attr((string) $wTotal); ?>"><?php echo esc_html((string) $audit['weighted_total']); ?></span>
                        <span class="pa-score-denom">/ 100</span>
                    </div>
                </div>

                <div class="pa-score-main">
                    <div class="pa-score-top">
                        <span class="pa-score-kicker">Skor Gabungan 3 Pilar SINOVA <?php echo pa_sinova_info_tip('Bobot penilaian internal: Pilar 1 Konten 60%, Pilar 2 UI/UX & WCAG 2.2 20%, Pilar 3 Performa & Keamanan 20%.', 'Info skor 3 pilar'); ?></span>
                        <span class="pa-score-pred" style="color:<?php echo esc_attr($audit['predicate_color']); ?>;">
                            <span class="pa-score-pred-dot" style="background:<?php echo esc_attr($audit['predicate_color']); ?>;"></span>
                            Predikat: <?php echo esc_html($audit['predicate']); ?>
                        </span>
                        <?php if ($allGreen) : ?>
                            <span class="pa-all-green-badge"><span aria-hidden="true">✔</span> Semua Pilar Hijau</span>
                        <?php endif; ?>
                    </div>

                    <div class="pa-pillar3d-row">
                        <button type="button" class="pa-pillar3d-card<?php echo $p1Green ? ' is-p-full' : ''; ?>" data-jump-tab="p1">
                            <span class="pa-pillar3d-tube" aria-hidden="true"><span class="pa-pillar3d-fill" style="height:<?php echo esc_attr((string) $p1Pct); ?>%;" data-pa-pillar-fill="<?php echo esc_attr((string) $p1Pct); ?>"></span></span>
                            <span>
                                <span class="pa-pillar3d-wt">Bobot 60%</span><br>
                                <span class="pa-pillar3d-val"><?php echo esc_html((string) $audit['pilar1_pct']); ?>%<?php echo $p1Green ? ' ✔' : ''; ?></span><br>
                                <span class="pa-pillar3d-lbl">Pilar 1 &middot; Konten</span>
                            </span>
                        </button>
                        <button type="button" class="pa-pillar3d-card<?php echo $p2Green ? ' is-p-full' : ''; ?>" data-jump-tab="p2">
                            <span class="pa-pillar3d-tube" aria-hidden="true"><span class="pa-pillar3d-fill" style="height:<?php echo esc_attr((string) $p2Pct); ?>%;" data-pa-pillar-fill="<?php echo esc_attr((string) $p2Pct); ?>"></span></span>
                            <span>
                                <span class="pa-pillar3d-wt">Bobot 20%</span><br>
                                <span class="pa-pillar3d-val"><?php echo esc_html((string) $audit['pilar2_pct']); ?>%<?php echo $p2Green ? ' ✔' : ''; ?></span><br>
                                <span class="pa-pillar3d-lbl">Pilar 2 &middot; UI/UX &amp; WCAG</span>
                            </span>
                        </button>
                        <button type="button" class="pa-pillar3d-card<?php echo $p3Green ? ' is-p-full' : ''; ?>" data-jump-tab="p3">
                            <span class="pa-pillar3d-tube" aria-hidden="true"><span class="pa-pillar3d-fill" style="height:<?php echo esc_attr((string) $p3Pct); ?>%;" data-pa-pillar-fill="<?php echo esc_attr((string) $p3Pct); ?>"></span></span>
                            <span>
                                <span class="pa-pillar3d-wt">Bobot 20%</span><br>
                                <span class="pa-pillar3d-val"><?php echo esc_html((string) $audit['pilar3_pct']); ?>%<?php echo $p3Green ? ' ✔' : ''; ?></span><br>
                                <span class="pa-pillar3d-lbl">Pilar 3 &middot; Keamanan</span>
                            </span>
                        </button>
                    </div>
                </div>

                <div class="pa-score-exports">
                    <a href="<?php echo esc_url($exportCsvUrl); ?>" class="pa-export-btn is-primary">&#8615; Ekspor Bukti CSV</a>
                    <a href="<?php echo esc_url($exportJsonUrl); ?>" class="pa-export-btn is-glass">&#8615; Ekspor Laporan JSON</a>
                    <a href="<?php echo esc_url($exportUrlMapUrl); ?>" class="pa-export-btn is-glass">&#8615; Peta URL (.csv)</a>
                </div>
            </section>

            <div class="pa-segbar-wrap" aria-label="Proporsi kelengkapan 35 kriteria">
                <div class="pa-segbar-track">
                    <?php if ($cntOk > 0) : ?><span class="pa-segbar-seg is-ok" style="flex-grow:<?php echo $cntOk; ?>;" title="Lengkap: <?php echo $cntOk; ?>"></span><?php endif; ?>
                    <?php if ($cntWarn > 0) : ?><span class="pa-segbar-seg is-warn" style="flex-grow:<?php echo $cntWarn; ?>;" title="Perlu Dilengkapi: <?php echo $cntWarn; ?>"></span><?php endif; ?>
                    <?php if ($cntEmpty > 0) : ?><span class="pa-segbar-seg is-empty" style="flex-grow:<?php echo $cntEmpty; ?>;" title="Kosong: <?php echo $cntEmpty; ?>"></span><?php endif; ?>
                </div>
                <div class="pa-segbar-legend">
                    <span><span class="pa-seg-dot" style="background:#16a34a;"></span><?php echo $cntOk; ?> Lengkap</span>
                    <span><span class="pa-seg-dot" style="background:#d97706;"></span><?php echo $cntWarn; ?> Pelengkap</span>
                    <span><span class="pa-seg-dot" style="background:#dc2626;"></span><?php echo $cntEmpty; ?> Kosong</span>
                </div>
            </div>

            <div class="pa-kpi3d-grid" role="group" aria-label="Saring kriteria berdasarkan status">
                <button type="button" class="pa-kpi3d-card is-filter-active" data-filter-status="all" style="--kpi-accent:#043927;--kpi-soft:#ecfdf5;">
                    <div class="pa-kpi3d-top">
                        <span class="pa-kpi3d-lbl">Skor 35 Kriteria</span>
                        <span class="pa-kpi3d-tag">Semua</span>
                    </div>
                    <div class="pa-kpi3d-val"><?php echo esc_html((string) $report['total']); ?>%</div>
                    <div class="pa-kpi3d-meter"><span style="width:<?php echo esc_attr((string) $repTotal); ?>%;"></span></div>
                    <div class="pa-kpi3d-sub">
                        <span>Berkala: <?php echo esc_html((string) $report['berkala']); ?>% &middot; Wajib: <?php echo esc_html((string) $report['wajib']); ?>%</span>
                        <span class="pa-kpi3d-hint">Tampilkan</span>
                    </div>
                </button>
                <button type="button" class="pa-kpi3d-card" data-filter-status="lengkap" style="--kpi-accent:#15803d;--kpi-soft:#dcfce7;">
                    <div class="pa-kpi3d-top">
                        <span class="pa-kpi3d-lbl">Lengkap</span>
                        <span class="pa-kpi3d-tag"><?php echo esc_html((string) $okBarPct); ?>%</span>
                    </div>
                    <div class="pa-kpi3d-val"><?php echo esc_html((string) $cntOk); ?> <span class="pa-kpi3d-denom">/ 35</span></div>
                    <div class="pa-kpi3d-meter"><span style="width:<?php echo esc_attr((string) $okBarPct); ?>%;"></span></div>
                    <div class="pa-kpi3d-sub">
                        <span>Siap dinilai</span>
                        <span class="pa-kpi3d-hint">Saring &#9662;</span>
                    </div>
                </button>
                <button type="button" class="pa-kpi3d-card" data-filter-status="perhatian" style="--kpi-accent:#b45309;--kpi-soft:#fef3c7;">
                    <div class="pa-kpi3d-top">
                        <span class="pa-kpi3d-lbl">Perlu Dilengkapi</span>
                        <span class="pa-kpi3d-tag"><?php echo esc_html((string) $wnBarPct); ?>%</span>
                    </div>
                    <div class="pa-kpi3d-val"><?php echo esc_html((string) $cntWarn); ?> <span class="pa-kpi3d-denom">/ 35</span></div>
                    <div class="pa-kpi3d-meter"><span style="width:<?php echo esc_attr((string) $wnBarPct); ?>%;"></span></div>
                    <div class="pa-kpi3d-sub">
                        <span>Butuh pelengkap</span>
                        <span class="pa-kpi3d-hint">Saring &#9662;</span>
                    </div>
                </button>
                <button type="button" class="pa-kpi3d-card" data-filter-status="kosong" style="--kpi-accent:#b91c1c;--kpi-soft:#fee2e2;">
                    <div class="pa-kpi3d-top">
                        <span class="pa-kpi3d-lbl">Kosong</span>
                        <span class="pa-kpi3d-tag"><?php echo esc_html((string) $emBarPct); ?>%</span>
                    </div>
                    <div class="pa-kpi3d-val"><?php echo esc_html((string) $cntEmpty); ?> <span class="pa-kpi3d-denom">/ 35</span></div>
                    <div class="pa-kpi3d-meter"><span style="width:<?php echo esc_attr((string) $emBarPct); ?>%;"></span></div>
                    <div class="pa-kpi3d-sub">
                        <span>Belum terunggah</span>
                        <span class="pa-kpi3d-hint">Saring &#9662;</span>
                    </div>
                </button>
            </div>

            <div class="pa-dash-tabs" role="tablist" aria-label="Tab Pilar Audit SINOVA">
                <button type="button" role="tab" id="pa-dtab-1" aria-controls="pa-dpanel-1" aria-selected="true" tabindex="0" class="pa-dash-tab is-active" data-dash-tab="p1">
                    <span>Pilar 1 · 35 Kriteria</span>
                    <?php if ($p1Green) : ?><span class="pa-tab-ok-ico" title="Semua Hijau">✔</span><?php else : ?><span class="pa-tab-pct-pill"><?php echo esc_html((string) $report['total']); ?>%</span><?php endif; ?>
                </button>
                <button type="button" role="tab" id="pa-dtab-2" aria-controls="pa-dpanel-2" aria-selected="false" tabindex="-1" class="pa-dash-tab" data-dash-tab="p2">
                    <span>Pilar 2 · UI/UX &amp; WCAG</span>
                    <?php if ($p2Green) : ?><span class="pa-tab-ok-ico" title="100% Terpenuhi">✔</span><?php else : ?><span class="pa-tab-pct-pill"><?php echo esc_html((string) $audit['pilar2_pct']); ?>%</span><?php endif; ?>
                </button>
                <button type="button" role="tab" id="pa-dtab-3" aria-controls="pa-dpanel-3" aria-selected="false" tabindex="-1" class="pa-dash-tab" data-dash-tab="p3">
                    <span>Pilar 3 · Performa &amp; Keamanan</span>
                    <?php if ($p3Green) : ?><span class="pa-tab-ok-ico" title="100% Terpenuhi">✔</span><?php else : ?><span class="pa-tab-pct-pill"><?php echo esc_html((string) $audit['pilar3_pct']); ?>%</span><?php endif; ?>
                </button>
                <button type="button" role="tab" id="pa-dtab-mods" aria-controls="pa-dpanel-mods" aria-selected="false" tabindex="-1" class="pa-dash-tab" data-dash-tab="mods">
                    <span>Transparansi &amp; 23 Modul</span>
                    <span class="pa-tab-pct-pill"><?php echo esc_html((string) count(pa_sinova_module_catalog())); ?></span>
                </button>
                <?php if ($hasRecs) : ?>
                    <button type="button" role="tab" id="pa-dtab-rec" aria-controls="pa-dpanel-rec" aria-selected="false" tabindex="-1" class="pa-dash-tab" data-dash-tab="rec">
                        <span>Prioritas Perbaikan</span>
                        <span class="pa-tab-pct-pill"><?php echo esc_html((string) count($audit['recommendations'])); ?></span>
                    </button>
                <?php endif; ?>
            </div>

            <div role="tabpanel" id="pa-dpanel-1" aria-labelledby="pa-dtab-1" data-dash-panel="p1" style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:14px 16px;">
                <div id="pa-crit-filter-bar" class="pa-filter-bar" hidden>
                    <span>Menampilkan kriteria: <strong id="pa-crit-filter-lbl">Semua</strong> (<span id="pa-crit-filter-cnt">35</span>)</span>
                    <button type="button" class="button button-small" id="pa-crit-filter-reset">Tampilkan Semua Kriteria</button>
                </div>
                <table class="widefat striped">
                    <thead>
                        <tr><th style="width:64px;">Kode</th><th style="width:90px;">Kelompok</th><th>Kriteria Lampiran II</th><th style="width:125px;">Status</th><th>Catatan</th><th style="width:230px;">URL Bukti</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report['items'] as $it) :
                            $bg = $it['status'] === 'lengkap' ? '#dcfce7;color:#166534' : ($it['status'] === 'perhatian' ? '#fef3c7;color:#92400e' : '#fee2e2;color:#991b1b');
                            $stLabel = $it['status'] === 'lengkap' ? 'Lengkap' : ($it['status'] === 'perhatian' ? 'Perlu Dilengkapi' : 'Kosong');
                        ?>
                            <tr class="pa-crit-row" data-crit-status="<?php echo esc_attr($it['status']); ?>" tabindex="0">
                                <td><strong><?php echo esc_html($it['code']); ?></strong></td>
                                <td><span style="text-transform:uppercase;font-size:11px;font-weight:700;color:#475569;"><?php echo esc_html($it['group']); ?></span></td>
                                <td>
                                    <strong><?php echo esc_html($it['label']); ?></strong>
                                    <span class="pa-crit-url"><code style="font-size:11px;"><?php echo esc_html($it['url']); ?></code></span>
                                </td>
                                <td><span style="display:inline-block;padding:3px 9px;border-radius:999px;font-weight:700;font-size:11.5px;background:<?php echo $bg; ?>;"><?php echo esc_html($stLabel); ?></span></td>
                                <td><?php echo esc_html($it['note']); ?></td>
                                <td>
                                    <button type="button" class="button button-small pa-copy-url-btn" data-url="<?php echo esc_attr($it['url']); ?>">Salin URL</button>
                                    <a href="<?php echo esc_url($it['url']); ?>" target="_blank" rel="noopener noreferrer" class="button button-small">Buka</a>
                                    <a href="<?php echo esc_url($it['edit_url']); ?>" class="button button-small button-primary">Lengkapi</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div role="tabpanel" id="pa-dpanel-2" aria-labelledby="pa-dtab-2" data-dash-panel="p2" hidden style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:14px 16px;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px;">
                    <h3 style="margin:0;color:#056e4f;">Pilar 2 — UI/UX, Aturan 2-Klik &amp; Aksesibilitas WCAG 2.2 (<?php echo esc_html((string) $audit['pilar2_pct']); ?>%)</h3>
                    <?php if ($p2Green) : ?><span class="pa-all-green-badge">✔ Hijau 100%</span><?php endif; ?>
                </div>
                <table class="widefat striped">
                    <tbody>
                        <?php foreach ($audit['p2_checks'] as $chk) : ?>
                            <tr>
                                <td style="width:28px;font-weight:900;color:<?php echo $chk['pass'] ? '#15803d' : '#b45309'; ?>;"><?php echo $chk['pass'] ? '✔' : '!'; ?></td>
                                <td><strong><?php echo esc_html($chk['label']); ?></strong><?php echo pa_sinova_info_tip($chk['detail'], 'Detail ' . $chk['label']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div role="tabpanel" id="pa-dpanel-3" aria-labelledby="pa-dtab-3" data-dash-panel="p3" hidden style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:14px 16px;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px;">
                    <h3 style="margin:0;color:#056e4f;">Pilar 3 — Performa, Keamanan &amp; Infrastruktur Web (<?php echo esc_html((string) $audit['pilar3_pct']); ?>%)</h3>
                    <?php if ($p3Green) : ?><span class="pa-all-green-badge">✔ Hijau 100%</span><?php endif; ?>
                </div>
                <table class="widefat striped">
                    <tbody>
                        <?php foreach ($audit['p3_checks'] as $chk) : ?>
                            <tr>
                                <td style="width:28px;font-weight:900;color:<?php echo $chk['pass'] ? '#15803d' : '#b45309'; ?>;"><?php echo $chk['pass'] ? '✔' : '!'; ?></td>
                                <td><strong><?php echo esc_html($chk['label']); ?></strong><?php echo pa_sinova_info_tip($chk['detail'], 'Detail ' . $chk['label']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php $compMods = pa_sinova_complementary_dashboard_modules(); ?>
            <div role="tabpanel" id="pa-dpanel-mods" aria-labelledby="pa-dtab-mods" data-dash-panel="mods" hidden style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:14px 16px;">
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px;">
                    <div>
                        <h3 style="margin:0;color:#056e4f;">Seluruh 23 Modul Dokumen Transparansi &amp; Laman Pelengkap</h3>
                        <p style="margin:4px 0 0;font-size:12px;color:#475569;">Menampilkan seluruh modul arsip yang hadir di menu publik (termasuk Neraca Keuangan, CALK, PNBP, BMN/Aset, LHKASN, Biaya Prodeo, Hak Kepaniteraan, dan MoU) lengkap dengan jumlah publikasi dan pintasan pengelolaan.</p>
                    </div>
                    <a href="<?php echo esc_url($tabBaseUrl . 'upload'); ?>" class="button button-primary button-small">Kelola Semua Arsip →</a>
                </div>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th>Modul Transparansi</th>
                            <th>Bidang</th>
                            <th style="width:130px;">Klasifikasi</th>
                            <th style="width:120px;">Terpublikasi</th>
                            <th style="width:190px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($compMods as $cm) :
                            $hasDocs = ((int) $cm['total_docs'] > 0);
                            $cmBg    = $hasDocs ? '#dcfce7;color:#166534' : '#f1f5f9;color:#475569';
                        ?>
                            <tr>
                                <td>
                                    <strong><?php echo esc_html($cm['title']); ?></strong><br>
                                    <small style="color:#64748b;"><code>/<?php echo esc_html($cm['slug']); ?>/</code> · <?php echo esc_html($cm['period_label']); ?></small>
                                </td>
                                <td><span style="font-size:12px;color:#334155;font-weight:600;"><?php echo esc_html($cm['category']); ?></span></td>
                                <td>
                                    <?php if ($cm['is_pelengkap']) : ?>
                                        <span style="display:inline-block;padding:2px 8px;border-radius:999px;background:#fef3c7;color:#92400e;font-size:11px;font-weight:700;">Pelengkap Transparansi</span>
                                    <?php else : ?>
                                        <span style="display:inline-block;padding:2px 8px;border-radius:999px;background:#ecfdf5;color:#065f46;font-size:11px;font-weight:700;">Kriteria <?php echo esc_html($cm['criteria_code']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="display:inline-block;padding:3px 9px;border-radius:999px;font-weight:700;font-size:11.5px;background:<?php echo $cmBg; ?>;">
                                        <?php echo esc_html((string) $cm['total_docs']); ?> dok<?php echo ((int) $cm['cur_year_docs'] > 0) ? esc_html(' (' . $cm['cur_year_docs'] . ' thn ini)') : ''; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="<?php echo esc_url($cm['public_url']); ?>" target="_blank" rel="noopener noreferrer" class="button button-small">Lihat Laman ↗</a>
                                    <?php if (in_array('upload', $allowedTabs, true)) : ?>
                                        <a href="<?php echo esc_url($cm['manage_url']); ?>" class="button button-small button-primary">Kelola</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php foreach (array(
                            'zona-integritas'                => 'Zona Integritas (WBK / WBBM)',
                            'informasi-tersedia-setiap-saat' => 'Daftar Informasi Publik (Setiap Saat)',
                            'laporan-tahunan'                => 'Laporan Tahunan & Program Kerja',
                        ) as $stSlug => $stTitle) :
                            $stUrl = pa_sinova_resolve_page_url($stSlug);
                        ?>
                            <tr>
                                <td><strong><?php echo esc_html($stTitle); ?></strong><br><small style="color:#64748b;"><code>/<?php echo esc_html($stSlug); ?>/</code> · Halaman Statis Resmi</small></td>
                                <td><span style="font-size:12px;color:#334155;font-weight:600;">Transparansi</span></td>
                                <td><span style="display:inline-block;padding:2px 8px;border-radius:999px;background:#eff6ff;color:#1e40af;font-size:11px;font-weight:700;">Laman Transparansi</span></td>
                                <td><span style="display:inline-block;padding:3px 9px;border-radius:999px;font-weight:700;font-size:11.5px;background:#ecfdf5;color:#065f46;">Aktif</span></td>
                                <td><a href="<?php echo esc_url($stUrl); ?>" target="_blank" rel="noopener noreferrer" class="button button-small">Lihat Laman ↗</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($hasRecs) : ?>
                <div role="tabpanel" id="pa-dpanel-rec" aria-labelledby="pa-dtab-rec" data-dash-panel="rec" hidden style="background:#fffbeb;border:1px solid #f59e0b;border-left:5px solid #d97706;border-radius:10px;padding:14px 18px;">
                    <strong style="color:#92400e;">Rekomendasi Prioritas Menuju Predikat Sangat Baik (&ge; 90):</strong>
                    <ul style="margin:8px 0 0;padding-left:18px;font-size:12.5px;color:#78350f;">
                        <?php foreach (array_slice($audit['recommendations'], 0, 10) as $rec) : ?>
                            <li style="margin-bottom:5px;">
                                <strong><?php echo esc_html($rec['label']); ?>:</strong>
                                <?php echo esc_html($rec['detail']); ?>
                                <?php if (!empty($rec['tab']) && in_array($rec['tab'], $allowedTabs, true)) : ?>
                                    — <a href="<?php echo esc_url($tabBaseUrl . $rec['tab']); ?>">Perbaiki di tab <?php echo esc_html(ucfirst($rec['tab'])); ?> →</a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <script>
                (function(){
                    document.querySelectorAll('.pa-copy-url-btn').forEach(function(btn){
                        btn.addEventListener('click', function(){
                            var u = btn.getAttribute('data-url');
                            if(navigator.clipboard){ navigator.clipboard.writeText(u); }
                            var orig = btn.textContent;
                            btn.textContent = 'Tersalin!';
                            setTimeout(function(){ btn.textContent = orig; }, 1400);
                        });
                    });
                    var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-dash-tab]'));
                    var panels = Array.prototype.slice.call(document.querySelectorAll('[data-dash-panel]'));
                    function activateDashTab(key, focusMove){
                        tabs.forEach(function(t){
                            var on = (t.getAttribute('data-dash-tab') === key);
                            t.classList.toggle('is-active', on);
                            t.setAttribute('aria-selected', on ? 'true' : 'false');
                            t.setAttribute('tabindex', on ? '0' : '-1');
                            if(on && focusMove) t.focus();
                        });
                        panels.forEach(function(p){
                            if(p.getAttribute('data-dash-panel') === key) p.removeAttribute('hidden');
                            else p.setAttribute('hidden', '');
                        });
                    }
                    if(tabs.length){
                        tabs.forEach(function(tab, idx){
                            tab.addEventListener('click', function(){ activateDashTab(tab.getAttribute('data-dash-tab'), false); });
                            tab.addEventListener('keydown', function(e){
                                var next = -1;
                                if(e.key === 'ArrowRight') next = (idx + 1) % tabs.length;
                                else if(e.key === 'ArrowLeft') next = (idx - 1 + tabs.length) % tabs.length;
                                else if(e.key === 'Home') next = 0;
                                else if(e.key === 'End') next = tabs.length - 1;
                                if(next >= 0){ e.preventDefault(); activateDashTab(tabs[next].getAttribute('data-dash-tab'), true); }
                            });
                        });
                    }
                    document.querySelectorAll('[data-jump-tab]').forEach(function(btn){
                        btn.addEventListener('click', function(){
                            var k = btn.getAttribute('data-jump-tab');
                            if(k) activateDashTab(k, false);
                            var tabEl = document.querySelector('[data-dash-tab="' + k + '"]');
                            if(tabEl && tabEl.scrollIntoView) tabEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        });
                    });

                    var kpiBtns = Array.prototype.slice.call(document.querySelectorAll('.pa-kpi3d-card[data-filter-status]'));
                    var critRows = Array.prototype.slice.call(document.querySelectorAll('tr.pa-crit-row[data-crit-status]'));
                    var fBar = document.getElementById('pa-crit-filter-bar');
                    var fLbl = document.getElementById('pa-crit-filter-lbl');
                    var fCnt = document.getElementById('pa-crit-filter-cnt');
                    var fReset = document.getElementById('pa-crit-filter-reset');
                    var filterNames = { all: 'Semua', lengkap: 'Lengkap', perhatian: 'Perlu Dilengkapi', kosong: 'Kosong' };
                    function applyCritFilter(st, jump){
                        var key = filterNames[st] ? st : 'all';
                        if(jump) activateDashTab('p1', false);
                        var vis = 0;
                        critRows.forEach(function(row){
                            var match = (key === 'all' || row.getAttribute('data-crit-status') === key);
                            row.style.display = match ? '' : 'none';
                            if(match) vis++;
                        });
                        kpiBtns.forEach(function(b){ b.classList.toggle('is-filter-active', b.getAttribute('data-filter-status') === key); });
                        if(fBar){
                            if(key === 'all') fBar.setAttribute('hidden', '');
                            else {
                                if(fLbl) fLbl.textContent = filterNames[key];
                                if(fCnt) fCnt.textContent = String(vis);
                                fBar.removeAttribute('hidden');
                            }
                        }
                    }
                    kpiBtns.forEach(function(b){
                        b.addEventListener('click', function(){ applyCritFilter(b.getAttribute('data-filter-status') || 'all', true); });
                    });
                    if(fReset) fReset.addEventListener('click', function(){ applyCritFilter('all', false); });

                    var noMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    if(!noMotion){
                        var arc = document.querySelector('[data-pa-arc-target]');
                        if(arc){
                            var cLen = parseFloat(arc.getAttribute('data-pa-arc-circ') || '301.59');
                            var tgt = parseFloat(arc.getAttribute('data-pa-arc-target') || '0');
                            arc.style.strokeDashoffset = String(cLen);
                            requestAnimationFrame(function(){ requestAnimationFrame(function(){ arc.style.strokeDashoffset = String(tgt); }); });
                        }
                        document.querySelectorAll('[data-pa-pillar-fill]').forEach(function(el){
                            var h = el.getAttribute('data-pa-pillar-fill') || '0';
                            el.style.height = '0%';
                            requestAnimationFrame(function(){ requestAnimationFrame(function(){ el.style.height = h + '%'; }); });
                        });
                        var numEl = document.querySelector('[data-pa-count]');
                        if(numEl){
                            var rawVal = numEl.getAttribute('data-pa-count') || '0';
                            var endVal = parseFloat(rawVal);
                            var isDec = rawVal.indexOf('.') !== -1;
                            if(isFinite(endVal) && endVal > 0){
                                var t0 = null;
                                function stepNum(ts){
                                    if(!t0) t0 = ts;
                                    var p = Math.min(1, (ts - t0) / 700);
                                    var eased = 1 - Math.pow(1 - p, 3);
                                    var cur = endVal * eased;
                                    numEl.textContent = isDec ? cur.toFixed(1) : String(Math.round(cur));
                                    if(p < 1) requestAnimationFrame(stepNum);
                                    else numEl.textContent = rawVal;
                                }
                                requestAnimationFrame(stepNum);
                            }
                        }
                        if(window.matchMedia && window.matchMedia('(hover: hover)').matches){
                            kpiBtns.forEach(function(card){
                                var raf = 0;
                                card.addEventListener('pointermove', function(e){
                                    if(raf) return;
                                    raf = requestAnimationFrame(function(){
                                        raf = 0;
                                        var r = card.getBoundingClientRect();
                                        if(!r.width || !r.height) return;
                                        var px = (e.clientX - r.left) / r.width;
                                        var py = (e.clientY - r.top) / r.height;
                                        card.style.setProperty('--rx', ((0.5 - py) * 7).toFixed(2) + 'deg');
                                        card.style.setProperty('--ry', ((px - 0.5) * 7).toFixed(2) + 'deg');
                                        card.style.setProperty('--mx', (px * 100).toFixed(1) + '%');
                                        card.style.setProperty('--my', (py * 100).toFixed(1) + '%');
                                    });
                                });
                                card.addEventListener('pointerleave', function(){
                                    card.style.setProperty('--rx', '0deg');
                                    card.style.setProperty('--ry', '0deg');
                                });
                            });
                        }
                    }
                })();
            </script>

        <?php elseif ($activeTab === 'upload') :
            if (function_exists('pa_sinova_ensure_table')) {
                pa_sinova_ensure_table();
            }
            global $wpdb;
            $table   = function_exists('pa_sinova_table_name') ? pa_sinova_table_name() : ($wpdb->prefix . 'pa_sinova_documents');
            $maxYear = max(2028, (int) wp_date('Y') + 2);

            $catStyleMap = array(
                'Keuangan & Anggaran'              => array('key' => 'keuangan',     'color' => '#056e4f', 'short' => 'Keuangan'),
                'Kepaniteraan & Biaya Perkara'     => array('key' => 'kepaniteraan', 'color' => '#1d4ed8', 'short' => 'Kepaniteraan'),
                'Perencanaan & SAKIP'              => array('key' => 'sakip',        'color' => '#b45309', 'short' => 'SAKIP'),
                'Layanan Publik, PPID & Kepatuhan' => array('key' => 'layanan',      'color' => '#7c3aed', 'short' => 'PPID & Layanan'),
            );
            $docCatMap     = array();
            $slugToCatKey  = array();
            $slugMetaForJs = array();
            foreach ($uploadCatalog as $cSlug => $cMod) {
                $catLabel = trim((string) ($cMod['category'] ?? 'Dokumen Publik'));
                if (isset($catStyleMap[$catLabel])) {
                    $cKey   = $catStyleMap[$catLabel]['key'];
                    $cColor = $catStyleMap[$catLabel]['color'];
                    $cShort = $catStyleMap[$catLabel]['short'];
                } else {
                    $cKey   = sanitize_key($catLabel) ?: 'lainnya';
                    $cColor = '#475569';
                    $cShort = $catLabel;
                }
                if (!isset($docCatMap[$cKey])) {
                    $docCatMap[$cKey] = array(
                        'key'     => $cKey,
                        'label'   => $catLabel,
                        'short'   => $cShort,
                        'color'   => $cColor,
                        'modules' => array(),
                    );
                }
                $docCatMap[$cKey]['modules'][$cSlug] = $cMod;
                $slugToCatKey[$cSlug]                = $cKey;

                $pCfg = $cMod['periods'] ?? 'months';
                $pRec = ($pCfg === 'months' || empty($pCfg)) ? array_keys(pa_sinova_months_map()) : array_values(array_map('strtoupper', (array) $pCfg));
                $slugMetaForJs[$cSlug] = array(
                    'sub_groups' => array_values((array) ($cMod['sub_groups'] ?? array('DOKUMEN'))),
                    'periods'    => $pRec,
                );
            }

            $filterSlug = isset($_GET['filter_slug']) ? sanitize_key((string) $_GET['filter_slug']) : 'all';
            if ($filterSlug !== 'all' && !isset($uploadCatalog[$filterSlug])) {
                $filterSlug = 'all';
            }
            $filterCat = isset($_GET['filter_cat']) ? sanitize_key((string) $_GET['filter_cat']) : 'all';
            if ($filterCat !== 'all' && !isset($docCatMap[$filterCat])) {
                $filterCat = 'all';
            }
            if ($filterSlug !== 'all' && $filterCat !== 'all' && ($slugToCatKey[$filterSlug] ?? '') !== $filterCat) {
                $filterCat = $slugToCatKey[$filterSlug] ?? 'all';
            }
            $filterYear    = isset($_GET['filter_year']) ? (int) $_GET['filter_year'] : 0;
            $filterPeriod  = isset($_GET['filter_period']) ? strtoupper(sanitize_key((string) $_GET['filter_period'])) : 'ALL';
            $docQuery      = isset($_GET['doc_q']) ? trim(sanitize_text_field(wp_unslash((string) $_GET['doc_q']))) : '';
            $hasTableQuery = ($filterCat !== 'all' || $filterSlug !== 'all' || $filterYear > 0 || ($filterPeriod !== 'ALL' && $filterPeriod !== '') || $docQuery !== '');
            $rawDocView    = isset($_GET['view']) ? sanitize_key((string) $_GET['view']) : '';
            $docView       = ($rawDocView === 'table' || ($rawDocView === '' && $hasTableQuery)) ? 'table' : 'slots';

            $slotSlug = (is_array($lastUploadedDoc) && !empty($lastUploadedDoc['slug']))
                ? sanitize_key((string) $lastUploadedDoc['slug'])
                : (isset($_GET['slot_slug']) ? sanitize_key((string) $_GET['slot_slug']) : '');
            if ($slotSlug === '' || !isset($uploadCatalog[$slotSlug])) {
                $slotSlug = isset($uploadCatalog[$preSlug]) ? $preSlug : ($uploadKeys[0] ?? 'lra');
            }
            $slotYear = (is_array($lastUploadedDoc) && !empty($lastUploadedDoc['year']))
                ? (int) $lastUploadedDoc['year']
                : (isset($_GET['slot_year']) ? (int) $_GET['slot_year'] : 0);
            if ($slotYear < 2017 || $slotYear > $maxYear) {
                $slotYear = (int) wp_date('Y');
            }

            $uploadViewArgs = array('page' => 'pa-sinova-starter', 'tab' => 'upload', 'view' => $docView);
            if ($docView === 'slots') {
                $uploadViewArgs['slot_slug'] = $slotSlug;
                $uploadViewArgs['slot_year'] = $slotYear;
            } else {
                if ($filterCat !== 'all') {
                    $uploadViewArgs['filter_cat'] = $filterCat;
                }
                if ($filterSlug !== 'all') {
                    $uploadViewArgs['filter_slug'] = $filterSlug;
                }
                if ($filterYear > 0) {
                    $uploadViewArgs['filter_year'] = $filterYear;
                }
                if ($filterPeriod !== 'ALL' && $filterPeriod !== '') {
                    $uploadViewArgs['filter_period'] = $filterPeriod;
                }
                if ($docQuery !== '') {
                    $uploadViewArgs['doc_q'] = $docQuery;
                }
            }
            $uploadViewUrl  = add_query_arg($uploadViewArgs, admin_url('admin.php'));
            $slotsSwitchUrl = add_query_arg(array(
                'page'      => 'pa-sinova-starter',
                'tab'       => 'upload',
                'view'      => 'slots',
                'slot_slug' => ($filterSlug !== 'all' ? $filterSlug : $slotSlug),
                'slot_year' => ($filterYear > 0 ? $filterYear : $slotYear),
            ), admin_url('admin.php'));
            $tableSwitchUrl = add_query_arg(array(
                'page' => 'pa-sinova-starter',
                'tab'  => 'upload',
                'view' => 'table',
            ), admin_url('admin.php'));

            $reqEditDocId = ($editDocId > 0) ? $editDocId : (isset($_GET['edit_doc']) ? (int) $_GET['edit_doc'] : 0);
            $editDoc      = ($reqEditDocId > 0) ? $wpdb->get_row($wpdb->prepare("SELECT * FROM `{$table}` WHERE id = %d", $reqEditDocId), ARRAY_A) : null;
            if ($editDoc && !empty($allowedSlugs) && !in_array((string) ($editDoc['page_slug'] ?? ''), $allowedSlugs, true)) {
                $editDoc      = null;
                $reqEditDocId = 0;
            }
            $isEditingDoc = is_array($editDoc) && !empty($editDoc['id']);

            $postedDocEdit = (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['pa_sinova_action'] ?? '') === 'update_doc' && $editDocId > 0);
            $postedDocAdd  = (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['pa_sinova_action'] ?? '') === 'upload_doc' && $notice !== '' && stripos($notice, 'Gagal:') === 0);
            if ($postedDocEdit) {
                $formSlug = sanitize_key((string) ($_POST['doc_slug'] ?? $preSlug));
            } elseif ($isEditingDoc) {
                $formSlug = (string) $editDoc['page_slug'];
            } elseif ($postedDocAdd) {
                $formSlug = sanitize_key((string) ($_POST['doc_slug'] ?? $slotSlug));
            } elseif (is_array($lastUploadedDoc) && !empty($lastUploadedDoc['slug'])) {
                $formSlug = (string) $lastUploadedDoc['slug'];
            } elseif ($docView === 'slots') {
                $formSlug = $slotSlug;
            } else {
                $formSlug = $preSlug;
            }
            if (!$isEditingDoc && !isset($uploadCatalog[$formSlug]) && !empty($uploadKeys)) {
                $formSlug = $uploadKeys[0];
            }
            $editSlugUnlisted = ($isEditingDoc && $formSlug !== '' && !isset($uploadCatalog[$formSlug]));

            $modDefaultPer = 'JAN';
            if (isset($uploadCatalog[$formSlug])) {
                $fpCfg = $uploadCatalog[$formSlug]['periods'] ?? 'months';
                if (is_array($fpCfg) && !empty($fpCfg)) {
                    $modDefaultPer = strtoupper((string) reset($fpCfg));
                }
            }
            if ($postedDocEdit || $postedDocAdd) {
                $formYear  = (int) ($_POST['doc_year'] ?? wp_date('Y'));
                $formSub   = sanitize_text_field(wp_unslash((string) ($_POST['doc_subgroup'] ?? 'DOKUMEN')));
                $formPer   = strtoupper(sanitize_key((string) ($_POST['doc_period'] ?? $modDefaultPer)));
                $formTitle = sanitize_text_field(wp_unslash((string) ($_POST['doc_title'] ?? '')));
                $formUrl   = esc_url_raw(wp_unslash((string) ($_POST['doc_url'] ?? '')));
            } elseif ($isEditingDoc) {
                $formYear  = (int) $editDoc['year'];
                $formSub   = (string) $editDoc['sub_group'];
                $formPer   = strtoupper((string) $editDoc['period_key']);
                $formTitle = (string) $editDoc['title'];
                $formUrl   = (($editDoc['source_type'] ?? '') !== 'wp_pdf') ? (string) ($editDoc['doc_url'] ?? '') : '';
            } elseif (is_array($lastUploadedDoc)) {
                $formYear  = (int) ($lastUploadedDoc['year'] ?? $slotYear);
                $formSub   = (string) ($lastUploadedDoc['sub'] ?? ($uploadCatalog[$formSlug]['sub_groups'][0] ?? 'DOKUMEN'));
                $formPer   = strtoupper((string) ($lastUploadedDoc['next_period'] ?? $modDefaultPer));
                $formTitle = '';
                $formUrl   = '';
            } else {
                $formYear  = ($docView === 'slots') ? $slotYear : (int) wp_date('Y');
                $formSub   = (string) ($uploadCatalog[$formSlug]['sub_groups'][0] ?? 'SERAPAN 01');
                $formPer   = $modDefaultPer;
                $formTitle = '';
                $formUrl   = '';
            }
            $defaultSrcMode = (($postedDocEdit || $postedDocAdd) && !empty($_POST['doc_url']))
                ? 'url'
                : ($isEditingDoc && ($editDoc['source_type'] ?? '') !== 'wp_pdf' ? 'url' : ($formUrl !== '' ? 'url' : 'pdf'));
            $composerOpen = $isEditingDoc || isset($_GET['doc_slug']) || is_array($lastUploadedDoc) || ($notice !== '' && (stripos($notice, 'Gagal:') === 0 || stripos($notice, 'Silakan') === 0));

            // Ringkasan statistik keseluruhan arsip (ringan, 1 query teragregasi)
            $allowedWhereSql = '';
            $allowedArgs     = array();
            if (!empty($allowedSlugs)) {
                $alPh            = implode(',', array_fill(0, count($allowedSlugs), '%s'));
                $allowedWhereSql = "WHERE page_slug IN ({$alPh})";
                $allowedArgs     = $allowedSlugs;
            }
            $statSql  = "SELECT page_slug, source_type, COUNT(*) AS cnt FROM `{$table}` {$allowedWhereSql} GROUP BY page_slug, source_type";
            $statRows = !empty($allowedArgs)
                ? $wpdb->get_results($wpdb->prepare($statSql, ...$allowedArgs), ARRAY_A)
                : $wpdb->get_results($statSql, ARRAY_A);

            $totalDocsAll = 0;
            $pdfDocsAll   = 0;
            $urlDocsAll   = 0;
            $filledSlugs  = array();
            $catCounts    = array();
            foreach ($docCatMap as $ck => $_cv) {
                $catCounts[$ck] = 0;
            }
            foreach ((array) $statRows as $sr) {
                $sSlug = (string) ($sr['page_slug'] ?? '');
                $sType = (string) ($sr['source_type'] ?? '');
                $sCnt  = (int) ($sr['cnt'] ?? 0);
                $totalDocsAll += $sCnt;
                if ($sSlug !== '') {
                    $filledSlugs[$sSlug] = true;
                }
                if ($sType === 'wp_pdf') {
                    $pdfDocsAll += $sCnt;
                } else {
                    $urlDocsAll += $sCnt;
                }
                if (isset($slugToCatKey[$sSlug])) {
                    $catCounts[$slugToCatKey[$sSlug]] = ($catCounts[$slugToCatKey[$sSlug]] ?? 0) + $sCnt;
                }
            }
            $filledModCount = count($filledSlugs);
            $totalModCount  = count($uploadCatalog);

            $whereParts = array();
            $whereArgs  = array();
            if (!empty($allowedSlugs)) {
                $placeholders = implode(',', array_fill(0, count($allowedSlugs), '%s'));
                $whereParts[] = "page_slug IN ({$placeholders})";
                $whereArgs    = array_merge($whereArgs, $allowedSlugs);
            }
            if ($filterCat !== 'all' && !empty($docCatMap[$filterCat]['modules'])) {
                $catSlugs     = array_keys($docCatMap[$filterCat]['modules']);
                $catPh        = implode(',', array_fill(0, count($catSlugs), '%s'));
                $whereParts[] = "page_slug IN ({$catPh})";
                $whereArgs    = array_merge($whereArgs, $catSlugs);
            }
            if ($filterSlug !== 'all') {
                $whereParts[] = 'page_slug = %s';
                $whereArgs[]  = $filterSlug;
            }
            if ($filterYear > 0) {
                $whereParts[] = 'year = %d';
                $whereArgs[]  = $filterYear;
            }
            if ($filterPeriod !== 'ALL' && $filterPeriod !== '') {
                $whereParts[] = 'period_key = %s';
                $whereArgs[]  = $filterPeriod;
            }
            if ($docQuery !== '') {
                $like         = '%' . $wpdb->esc_like($docQuery) . '%';
                $whereParts[] = '(title LIKE %s OR sub_group LIKE %s OR period_key LIKE %s OR page_slug LIKE %s)';
                $whereArgs[]  = $like;
                $whereArgs[]  = $like;
                $whereArgs[]  = $like;
                $whereArgs[]  = $like;
            }
            $periodLabelsForJs = array();
            foreach ($periods as $pk => $pv) {
                $periodLabelsForJs[$pk] = (string) ($pv['label'] ?? $pk);
            }

            $existingSlotSql  = "SELECT page_slug, year, sub_group, period_key, title FROM `{$table}` {$allowedWhereSql} ORDER BY id DESC LIMIT 1500";
            $existingSlotRows = !empty($allowedArgs)
                ? $wpdb->get_results($wpdb->prepare($existingSlotSql, ...$allowedArgs), ARRAY_A)
                : $wpdb->get_results($existingSlotSql, ARRAY_A);
            $existingSlotKeysForJs = array();
            foreach ((array) $existingSlotRows as $esr) {
                $esKey = strtolower((string) ($esr['page_slug'] ?? '')) . '|' . (int) ($esr['year'] ?? 0) . '|' . strtoupper(trim((string) ($esr['sub_group'] ?? ''))) . '|' . strtoupper(trim((string) ($esr['period_key'] ?? '')));
                if (!isset($existingSlotKeysForJs[$esKey])) {
                    $existingSlotKeysForJs[$esKey] = (string) ($esr['title'] ?? '');
                }
            }

            $recentDocs      = array();
            $docYears        = array();
            $hasActiveFilter = $hasTableQuery;
            if ($docView === 'table') {
                $whereSql   = !empty($whereParts) ? ('WHERE ' . implode(' AND ', $whereParts)) : '';
                $recentSql  = "SELECT * FROM `{$table}` {$whereSql} ORDER BY updated_at DESC, id DESC LIMIT 100";
                $recentDocs = !empty($whereArgs)
                    ? $wpdb->get_results($wpdb->prepare($recentSql, ...$whereArgs), ARRAY_A)
                    : $wpdb->get_results($recentSql, ARRAY_A);

                if (!empty($allowedSlugs)) {
                    $yrPh     = implode(',', array_fill(0, count($allowedSlugs), '%s'));
                    $docYears = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT year FROM `{$table}` WHERE page_slug IN ({$yrPh}) ORDER BY year DESC", ...$allowedSlugs));
                } else {
                    $docYears = $wpdb->get_col("SELECT DISTINCT year FROM `{$table}` ORDER BY year DESC");
                }
            }
            $formSubOpts = (array) ($uploadCatalog[$formSlug]['sub_groups'] ?? array('DOKUMEN'));
        ?>
            <div class="pa-doc-workspace">
                <div class="pa-doc-headbar">
                    <div class="pa-doc-kpis">
                        <div class="pa-doc-kpi">
                            <span class="pa-doc-kpi-lbl">Total Dokumen</span>
                            <span class="pa-doc-kpi-val"><?php echo esc_html((string) $totalDocsAll); ?></span>
                            <span class="pa-doc-kpi-sub">Terpublikasi di portal</span>
                        </div>
                        <div class="pa-doc-kpi is-gold">
                            <span class="pa-doc-kpi-lbl">Modul Terisi</span>
                            <span class="pa-doc-kpi-val"><?php echo esc_html($filledModCount . ' / ' . $totalModCount); ?></span>
                            <span class="pa-doc-kpi-sub">Cakupan katalog satker</span>
                        </div>
                        <div class="pa-doc-kpi is-blue">
                            <span class="pa-doc-kpi-lbl">PDF Lokal</span>
                            <span class="pa-doc-kpi-val"><?php echo esc_html((string) $pdfDocsAll); ?></span>
                            <span class="pa-doc-kpi-sub">Tersimpan aman di server</span>
                        </div>
                        <div class="pa-doc-kpi is-purple">
                            <span class="pa-doc-kpi-lbl">Tautan Cloud / Drive</span>
                            <span class="pa-doc-kpi-val"><?php echo esc_html((string) $urlDocsAll); ?></span>
                            <span class="pa-doc-kpi-sub">Link eksternal HTTPS</span>
                        </div>
                    </div>
                    <div class="pa-doc-head-cta">
                        <?php if ($isEditingDoc) : ?>
                            <a href="<?php echo esc_url(remove_query_arg('edit_doc', $uploadViewUrl)); ?>" class="button button-large">✕ Batal Edit (#<?php echo esc_html((string) $editDoc['id']); ?>)</a>
                        <?php else : ?>
                            <button type="button" id="pa-doc-toggle-composer" class="pa-doc-cta-btn" aria-expanded="<?php echo $composerOpen ? 'true' : 'false'; ?>" aria-controls="pa-doc-composer">
                                <span id="pa-doc-toggle-ico" aria-hidden="true"><?php echo $composerOpen ? '✕' : '＋'; ?></span>
                                <span id="pa-doc-toggle-lbl"><?php echo $composerOpen ? 'Tutup Form Upload' : 'Upload Dokumen Baru'; ?></span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="pa-doc-composer" class="pa-doc-composer<?php echo $isEditingDoc ? ' is-editing' : ''; ?>"<?php echo $composerOpen ? '' : ' hidden'; ?>>
                    <div class="pa-doc-comp-head">
                        <h2>
                            <?php echo $isEditingDoc ? 'Edit Dokumen Arsip' : 'Upload Dokumen Cepat'; ?>
                            <?php echo pa_sinova_info_tip($isEditingDoc ? 'Kosongkan file PDF & URL jika hanya memperbaiki modul, tahun, sub-kelompok, slot periode, atau judul.' : 'Unggah PDF maksimal 10 MB atau tempel tautan Google Drive / cloud HTTPS resmi. Setelah simpan, pilihan Modul, Tahun & Sub-Kelompok tetap tersimpan dan Periode otomatis maju ke slot berikutnya.', 'Info upload'); ?>
                        </h2>
                        <?php if ($isEditingDoc) : ?>
                            <span style="background:#ecfdf5;color:#056e4f;border:1px solid #86efac;border-radius:999px;padding:3px 11px;font-size:11.5px;font-weight:800;">Mode Edit · ID #<?php echo esc_html((string) $editDoc['id']); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($isEditingDoc) : ?>
                        <div class="pa-doc-edit-banner">
                            <div>
                                <strong>Sedang mengedit:</strong> <?php echo esc_html((string) $editDoc['title']); ?>
                                <?php if ($editSlugUnlisted) : ?>
                                    <div style="margin-top:4px;font-size:11.5px;color:#92400e;">Catatan: slug arsip khusus/lama <code><?php echo esc_html($formSlug); ?></code> dipertahankan agar dokumen tidak berpindah modul.</div>
                                <?php endif; ?>
                            </div>
                            <a href="<?php echo esc_url((string) $editDoc['doc_url']); ?>" target="_blank" rel="noopener noreferrer" class="pa-doc-src-pill <?php echo ($editDoc['source_type'] ?? '') === 'wp_pdf' ? 'is-pdf' : 'is-url'; ?>">
                                <?php echo esc_html(($editDoc['source_type'] ?? '') === 'wp_pdf' ? 'PDF Lokal (' . basename((string) $editDoc['doc_url']) . ')' : 'Sumber URL Aktif'); ?> ↗
                            </a>
                        </div>
                    <?php endif; ?>
                    <form method="post" action="<?php echo esc_url($uploadViewUrl); ?>" enctype="multipart/form-data">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="<?php echo $isEditingDoc ? 'update_doc' : 'upload_doc'; ?>">
                        <?php if ($isEditingDoc) : ?>
                            <input type="hidden" name="edit_doc_id" value="<?php echo esc_attr((string) $editDoc['id']); ?>">
                        <?php endif; ?>
                        <div class="pa-doc-steps" aria-label="Alur 3 Langkah Upload">
                            <div class="pa-doc-step"><span class="pa-doc-step-num">1</span><span>Pilih Modul, Tahun &amp; Periode</span></div>
                            <div class="pa-doc-step"><span class="pa-doc-step-num">2</span><span>Seret / Pilih File PDF atau Drive</span></div>
                            <div class="pa-doc-step"><span class="pa-doc-step-num">3</span><span>Cek Tujuan &amp; Simpan</span></div>
                        </div>
                        <div class="pa-doc-form-grid">
                            <div class="pa-doc-field pa-doc-col-6">
                                <label for="pa-doc-slug-select">Modul Dokumen <?php echo pa_sinova_info_tip('Pilih modul publik tempat dokumen akan muncul.', 'Info Modul'); ?></label>
                                <select name="doc_slug" id="pa-doc-slug-select" data-editing="<?php echo $isEditingDoc ? '1' : '0'; ?>">
                                    <?php if ($editSlugUnlisted) : ?>
                                        <optgroup label="Modul Arsip Lama / Khusus">
                                            <option value="<?php echo esc_attr($formSlug); ?>" data-sub="<?php echo esc_attr($formSub); ?>" selected><?php echo esc_html(strtoupper($formSlug) . ' (' . $formSlug . ') — Arsip Terjaga'); ?></option>
                                        </optgroup>
                                    <?php endif; ?>
                                    <?php foreach ($docCatMap as $cGrp) : ?>
                                        <optgroup label="<?php echo esc_attr($cGrp['label']); ?>">
                                            <?php foreach ($cGrp['modules'] as $slug => $m) : ?>
                                                <option value="<?php echo esc_attr($slug); ?>" data-sub="<?php echo esc_attr((string) ($m['sub_groups'][0] ?? 'DOKUMEN')); ?>" data-title="<?php echo esc_attr((string) $m['title']); ?>" <?php selected($formSlug, $slug); ?>><?php echo esc_html($m['title']); ?></option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="pa-doc-field pa-doc-col-3">
                                <label for="pa-doc-year-input">Tahun</label>
                                <input type="number" id="pa-doc-year-input" name="doc_year" min="2017" max="<?php echo esc_attr((string) $maxYear); ?>" value="<?php echo esc_attr((string) $formYear); ?>">
                                <div class="pa-doc-chips" id="pa-doc-year-chips">
                                    <?php $nowYr = (int) wp_date('Y'); foreach (array($nowYr, $nowYr - 1, $nowYr - 2) as $qy) : ?>
                                        <button type="button" class="pa-doc-chip<?php echo (int) $formYear === $qy ? ' is-active' : ''; ?>" data-year-val="<?php echo $qy; ?>"><?php echo $qy; ?></button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="pa-doc-field pa-doc-col-3">
                                <label for="pa-doc-period-select">Periode Slot <?php echo pa_sinova_info_tip('Otomatis mengikuti jadwal modul (Bulan, Triwulan, Semester, atau Tahunan).', 'Info Periode'); ?></label>
                                <select name="doc_period" id="pa-doc-period-select">
                                    <?php foreach ($periods as $pk => $pv) : ?>
                                        <option value="<?php echo esc_attr($pk); ?>" <?php selected($formPer, $pk); ?>><?php echo esc_html($pk . ' — ' . $pv['label']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <label style="font-size:11px;font-weight:600;color:#475569;margin-top:4px;display:inline-flex;align-items:center;gap:5px;justify-content:flex-start;cursor:pointer;">
                                    <input type="checkbox" id="pa-doc-all-periods"> Tampilkan semua periode
                                </label>
                            </div>
                            <div class="pa-doc-field pa-doc-col-12">
                                <label style="margin-bottom:2px;">Klik Cepat Periode:</label>
                                <div class="pa-doc-chips" id="pa-doc-period-chips"></div>
                            </div>

                            <div class="pa-doc-field pa-doc-col-6">
                                <label for="pa-doc-subgroup-input">Sub-Kelompok <small>Klik chip atau ketik custom</small></label>
                                <input type="text" name="doc_subgroup" id="pa-doc-subgroup-input" value="<?php echo esc_attr($formSub); ?>">
                                <div class="pa-doc-sub-chips" id="pa-doc-sub-chips">
                                    <?php foreach ($formSubOpts as $sOpt) : ?>
                                        <button type="button" class="pa-doc-sub-chip<?php echo $formSub === $sOpt ? ' is-active' : ''; ?>" data-sub-val="<?php echo esc_attr($sOpt); ?>"><?php echo esc_html($sOpt); ?></button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="pa-doc-field pa-doc-col-6">
                                <label for="pa-doc-title-input">Judul Dokumen <small>Otomatis terisi dari file bila kosong</small></label>
                                <input type="text" id="pa-doc-title-input" name="doc_title" value="<?php echo esc_attr($formTitle); ?>" placeholder="Contoh: Laporan Realisasi Anggaran DIPA 01 Bulan Januari">
                            </div>

                            <div class="pa-doc-field pa-doc-col-12">
                                <label><?php echo $isEditingDoc ? 'Ganti Berkas / Tautan Sumber (Opsional)' : 'Sumber Dokumen (Pilih salah satu)'; ?></label>
                                <div class="pa-doc-src-box">
                                    <div class="pa-doc-src-tabs" role="tablist" aria-label="Pilih Sumber Dokumen">
                                        <button type="button" role="tab" class="pa-doc-src-tab<?php echo $defaultSrcMode === 'pdf' ? ' is-active' : ''; ?>" data-src-tab="pdf" aria-selected="<?php echo $defaultSrcMode === 'pdf' ? 'true' : 'false'; ?>">📄 Upload PDF Lokal (Maks 10 MB)</button>
                                        <button type="button" role="tab" class="pa-doc-src-tab<?php echo $defaultSrcMode === 'url' ? ' is-active' : ''; ?>" data-src-tab="url" aria-selected="<?php echo $defaultSrcMode === 'url' ? 'true' : 'false'; ?>">🔗 Tautan Google Drive / HTTPS</button>
                                    </div>
                                    <div id="pa-doc-src-panel-pdf"<?php echo $defaultSrcMode === 'pdf' ? '' : ' hidden'; ?>>
                                        <label class="pa-doc-dropzone" id="pa-doc-dropzone">
                                            <input type="file" name="doc_pdf" id="pa-doc-file-input" accept="application/pdf,.pdf">
                                            <span class="pa-doc-drop-title">Klik atau seret (drag &amp; drop) file PDF ke kotak ini</span>
                                            <span class="pa-doc-drop-sub">Judul, tahun &amp; periode otomatis terdeteksi dari nama berkas · Maks 10 MB</span>
                                            <span id="pa-doc-file-pill" class="pa-doc-file-pill" hidden></span>
                                        </label>
                                        <div id="pa-doc-autofill-msg" class="pa-doc-autofill-pill" hidden></div>
                                    </div>
                                    <div id="pa-doc-src-panel-url"<?php echo $defaultSrcMode === 'url' ? '' : ' hidden'; ?>>
                                        <input type="url" name="doc_url" id="pa-doc-url-input" value="<?php echo esc_attr($formUrl); ?>" placeholder="https://drive.google.com/file/d/.../view atau URL HTTPS PDF resmi">
                                        <p style="margin:6px 0 0;font-size:11.5px;color:#64748b;">Untuk Google Drive, pastikan akses berbagi disetel ke <em>"Siapa saja yang memiliki link dapat melihat"</em>.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="pa-doc-target-preview" class="pa-doc-target-bar"></div>
                        <div id="pa-doc-overwrite-warn" class="pa-doc-overwrite-warn" hidden></div>
                        <p style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:14px 0 0;">
                            <button type="submit" class="button button-primary button-large"><?php echo $isEditingDoc ? '💾 Simpan Perubahan' : '✔ Simpan &amp; Tayangkan ke Website'; ?></button>
                            <?php if ($isEditingDoc) : ?>
                                <a href="<?php echo esc_url(remove_query_arg('edit_doc', $uploadViewUrl)); ?>" class="button button-large">Batal Edit</a>
                            <?php endif; ?>
                        </p>
                    </form>
                </div>

                <div class="pa-doc-viewbar">
                    <div class="pa-doc-viewpills" role="navigation" aria-label="Mode Tampilan Arsip">
                        <a href="<?php echo esc_url($slotsSwitchUrl); ?>" class="pa-doc-viewbtn<?php echo $docView === 'slots' ? ' is-active' : ''; ?>">
                            <span>🗂 Tampilan Slot per Modul</span>
                            <?php echo pa_sinova_info_tip('Kelola arsip layaknya folder: pilih Bidang, Modul, dan Tahun, lalu klik slot kosong untuk langsung unggah PDF atau tautan Drive.', 'Info Tampilan Slot'); ?>
                        </a>
                        <a href="<?php echo esc_url($tableSwitchUrl); ?>" class="pa-doc-viewbtn<?php echo $docView === 'table' ? ' is-active' : ''; ?>">
                            <span>📋 Daftar Semua Dokumen</span>
                            <?php echo pa_sinova_info_tip('Lihat tabel global lintas modul dengan pencarian cepat, filter bidang, dan hapus massal.', 'Info Tampilan Tabel'); ?>
                        </a>
                    </div>
                    <span style="font-size:12px;color:#475569;font-weight:600;">Total terpublikasi: <strong style="color:#043927;"><?php echo esc_html((string) $totalDocsAll); ?></strong> dokumen</span>
                </div>

                <div class="pa-doc-list-card">
                <?php if ($docView === 'slots') :
                    $slotModCfg  = $uploadCatalog[$slotSlug] ?? (function_exists('pa_sinova_module_config') ? pa_sinova_module_config($slotSlug) : array());
                    $slotRows    = $wpdb->get_results($wpdb->prepare(
                        "SELECT * FROM `{$table}` WHERE page_slug = %s AND year = %d ORDER BY sub_group ASC, period_order ASC, id DESC",
                        $slotSlug,
                        $slotYear
                    ), ARRAY_A);
                    $slotDbYears = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT year FROM `{$table}` WHERE page_slug = %s ORDER BY year DESC", $slotSlug));
                    $curYrInt    = (int) wp_date('Y');
                    $slotYears   = array_unique(array_filter(array_map('intval', array_merge(array($curYrInt, $curYrInt - 1, $curYrInt - 2, $slotYear), (array) $slotDbYears)), static function ($y) use ($maxYear) {
                        return $y >= 2017 && $y <= $maxYear;
                    }));
                    rsort($slotYears, SORT_NUMERIC);

                    $slotSubGroups = array();
                    $seenSubUpper  = array();
                    foreach ((array) ($slotModCfg['sub_groups'] ?? array('DOKUMEN')) as $sg) {
                        $sgName = trim((string) $sg);
                        if ($sgName === '') {
                            continue;
                        }
                        $sgUp = strtoupper($sgName);
                        if (!isset($seenSubUpper[$sgUp])) {
                            $seenSubUpper[$sgUp] = $sgName;
                            $slotSubGroups[]     = $sgName;
                        }
                    }
                    $slotBySubPer = array();
                    foreach ((array) $slotRows as $srRow) {
                        $rSub = trim((string) ($srRow['sub_group'] ?? 'DOKUMEN'));
                        if ($rSub === '') {
                            $rSub = 'DOKUMEN';
                        }
                        $rSubUp = strtoupper($rSub);
                        if (!isset($seenSubUpper[$rSubUp])) {
                            $seenSubUpper[$rSubUp] = $rSub;
                            $slotSubGroups[]       = $rSub;
                        }
                        $canonSub = $seenSubUpper[$rSubUp];
                        $rPer     = strtoupper(trim((string) ($srRow['period_key'] ?? 'THN')));
                        if (!isset($slotBySubPer[$canonSub][$rPer])) {
                            $slotBySubPer[$canonSub][$rPer] = $srRow;
                        }
                    }
                    $slotPerMap = function_exists('pa_sinova_module_periods') ? pa_sinova_module_periods($slotModCfg) : pa_sinova_months_map();
                    $slotCatKey = $slugToCatKey[$slotSlug] ?? '';
                ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                        <h2 style="margin:0;color:#056e4f;">
                            <?php echo esc_html((string) ($slotModCfg['title'] ?? strtoupper($slotSlug))); ?> · Tahun <?php echo esc_html((string) $slotYear); ?>
                            <?php echo pa_sinova_info_tip('Klik "+ Upload" pada slot kosong untuk membuka form upload dengan Modul, Tahun, Sub-Kelompok & Periode sudah terisi otomatis.', 'Info Slot Modul'); ?>
                        </h2>
                        <a href="<?php echo esc_url(function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url($slotSlug) : home_url('/' . $slotSlug . '/')); ?>" target="_blank" rel="noopener noreferrer" class="button button-small">Lihat Halaman Publik ↗</a>
                    </div>

                    <div class="pa-doc-cat-pills" aria-label="Pilih Bidang Modul">
                        <?php foreach ($docCatMap as $cKey => $cGrp) :
                            $catMods = array_keys($cGrp['modules']);
                            $firstCatMod = $catMods[0] ?? $slotSlug;
                            $catSlotUrl  = add_query_arg(array(
                                'page'      => 'pa-sinova-starter',
                                'tab'       => 'upload',
                                'view'      => 'slots',
                                'slot_slug' => ($slotCatKey === $cKey ? $slotSlug : $firstCatMod),
                                'slot_year' => $slotYear,
                            ), admin_url('admin.php'));
                        ?>
                            <a href="<?php echo esc_url($catSlotUrl); ?>" class="pa-doc-cat-pill<?php echo $slotCatKey === $cKey ? ' is-active' : ''; ?>">
                                <span class="pa-doc-cat-dot" style="background:<?php echo esc_attr($cGrp['color']); ?>;"></span>
                                <span><?php echo esc_html($cGrp['short']); ?></span>
                                <span class="pa-doc-cnt"><?php echo esc_html((string) ($catCounts[$cKey] ?? 0)); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <?php if (!empty($docCatMap[$slotCatKey]['modules'])) : ?>
                        <div class="pa-doc-mod-chips" aria-label="Pilih Cepat Modul dalam Bidang Ini">
                            <?php foreach ($docCatMap[$slotCatKey]['modules'] as $cmSlug => $cmCfg) :
                                $cmUrl = add_query_arg(array(
                                    'page'      => 'pa-sinova-starter',
                                    'tab'       => 'upload',
                                    'view'      => 'slots',
                                    'slot_slug' => $cmSlug,
                                    'slot_year' => $slotYear,
                                ), admin_url('admin.php'));
                            ?>
                                <a href="<?php echo esc_url($cmUrl); ?>" class="pa-doc-mod-chip<?php echo $slotSlug === $cmSlug ? ' is-active' : ''; ?>">
                                    <?php echo esc_html((string) ($cmCfg['title'] ?? $cmSlug)); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>" class="pa-slot-toolbar">
                        <input type="hidden" name="page" value="pa-sinova-starter">
                        <input type="hidden" name="tab" value="upload">
                        <input type="hidden" name="view" value="slots">
                        <select name="slot_slug" id="pa-slot-slug-select" aria-label="Pilih Modul Dokumen" onchange="this.form.submit();">
                            <?php foreach ($docCatMap as $cGrp) : ?>
                                <optgroup label="<?php echo esc_attr($cGrp['label']); ?>">
                                    <?php foreach ($cGrp['modules'] as $slug => $m) : ?>
                                        <option value="<?php echo esc_attr($slug); ?>" <?php selected($slotSlug, $slug); ?>><?php echo esc_html($m['title'] . ' (' . $slug . ')'); ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <div class="pa-slot-years" aria-label="Pilih Tahun">
                            <?php foreach ($slotYears as $sy) :
                                $yrUrl = add_query_arg(array(
                                    'page'      => 'pa-sinova-starter',
                                    'tab'       => 'upload',
                                    'view'      => 'slots',
                                    'slot_slug' => $slotSlug,
                                    'slot_year' => $sy,
                                ), admin_url('admin.php'));
                            ?>
                                <a href="<?php echo esc_url($yrUrl); ?>" class="pa-slot-yr-pill<?php echo (int) $slotYear === (int) $sy ? ' is-active' : ''; ?>"><?php echo esc_html((string) $sy); ?></a>
                            <?php endforeach; ?>
                        </div>
                        <div style="display:flex;gap:6px;align-items:center;">
                            <input type="number" name="slot_year" min="2017" max="<?php echo esc_attr((string) $maxYear); ?>" value="<?php echo esc_attr((string) $slotYear); ?>" aria-label="Tahun lain" style="width:86px;min-height:32px;">
                            <button type="submit" class="button">Buka</button>
                        </div>
                    </form>

                    <?php
                    $curCalYear = (int) wp_date('Y');
                    $curCalMon  = (int) wp_date('n');
                    $monthNumMap = array('JAN' => 1, 'FEB' => 2, 'MAR' => 3, 'APR' => 4, 'MEI' => 5, 'JUN' => 6, 'JUL' => 7, 'AGS' => 8, 'SEP' => 9, 'OKT' => 10, 'NOV' => 11, 'DES' => 12);
                    foreach ($slotSubGroups as $sGrpName) :
                        $grpRows    = $slotBySubPer[$sGrpName] ?? array();
                        $grpPeriods = array_keys($slotPerMap);
                        foreach ($grpRows as $dbPk => $_dbR) {
                            if (!in_array($dbPk, $grpPeriods, true)) {
                                $grpPeriods[] = $dbPk;
                            }
                        }
                        $filledCnt  = count($grpRows);
                        $totalSlots = count($grpPeriods);
                        $isMonthlyGrp = count(array_intersect(array('JAN', 'FEB', 'MAR', 'APR'), $grpPeriods)) >= 4;
                        $quarters   = $isMonthlyGrp
                            ? array(
                                'Triwulan I (Januari – Maret)'    => array('JAN', 'FEB', 'MAR'),
                                'Triwulan II (April – Juni)'      => array('APR', 'MEI', 'JUN'),
                                'Triwulan III (Juli – September)' => array('JUL', 'AGS', 'SEP'),
                                'Triwulan IV (Oktober – Desember)'=> array('OKT', 'NOV', 'DES'),
                            )
                            : array('' => $grpPeriods);
                        if ($isMonthlyGrp) {
                            $extraP = array_diff($grpPeriods, array_keys($monthNumMap));
                            if (!empty($extraP)) {
                                $quarters['Slot Tambahan'] = array_values($extraP);
                            }
                        }
                    ?>
                        <div class="pa-slot-group">
                            <div class="pa-slot-group-head">
                                <strong><?php echo esc_html($sGrpName); ?></strong>
                                <span class="pa-doc-badge<?php echo $filledCnt > 0 ? ' is-period' : ''; ?>"><?php echo esc_html($filledCnt . ' / ' . $totalSlots . ' terisi'); ?></span>
                            </div>
                            <?php foreach ($quarters as $qTitle => $qKeys) : ?>
                                <?php if ($qTitle !== '') : ?>
                                    <div class="pa-slot-qblock">
                                        <div class="pa-slot-qhead"><?php echo esc_html($qTitle); ?></div>
                                <?php endif; ?>
                                <div class="pa-slot-grid">
                                    <?php foreach ($qKeys as $pk) :
                                        $pLabel  = (string) ($slotPerMap[$pk]['label'] ?? ($periods[$pk]['label'] ?? $pk));
                                        $slotRow = $grpRows[$pk] ?? null;
                                        $pMonNum = $monthNumMap[$pk] ?? 0;
                                        $isCurMo = ($slotYear === $curCalYear && $pMonNum === $curCalMon);
                                        $isFutMo = ($slotYear > $curCalYear) || ($slotYear === $curCalYear && $pMonNum > $curCalMon && $pMonNum > 0);
                                        if (is_array($slotRow) && !empty($slotRow['id'])) :
                                            $sRowId   = (int) $slotRow['id'];
                                            $sIsPdf   = (($slotRow['source_type'] ?? '') === 'wp_pdf');
                                            $sEditUrl = add_query_arg('edit_doc', $sRowId, $uploadViewUrl);
                                    ?>
                                        <div class="pa-slot-card is-filled">
                                            <div class="pa-slot-top">
                                                <span class="pa-slot-per"><?php echo esc_html($pk); ?></span>
                                                <span style="color:#15803d;">✔ <?php echo esc_html($sIsPdf ? 'PDF' : 'Drive/URL'); ?></span>
                                            </div>
                                            <div class="pa-slot-title" title="<?php echo esc_attr((string) $slotRow['title']); ?>"><?php echo esc_html((string) $slotRow['title']); ?></div>
                                            <div class="pa-slot-acts">
                                                <a href="<?php echo esc_url((string) $slotRow['doc_url']); ?>" target="_blank" rel="noopener noreferrer" class="button button-small">Lihat ↗</a>
                                                <a href="<?php echo esc_url($sEditUrl); ?>" class="button button-small">Edit</a>
                                                <button type="button" class="button button-small pa-single-doc-del-btn" data-id="<?php echo esc_attr((string) $sRowId); ?>" data-title="<?php echo esc_attr((string) $slotRow['title']); ?>" style="color:#b91c1c;">Hapus</button>
                                            </div>
                                        </div>
                                    <?php else : ?>
                                        <div class="pa-slot-card is-empty<?php echo $isCurMo ? ' is-cur-month' : ($isFutMo ? ' is-future' : ''); ?>">
                                            <div class="pa-slot-top">
                                                <span class="pa-slot-per"><?php echo esc_html($pk); ?></span>
                                                <span style="color:<?php echo $isCurMo ? '#b45309' : '#94a3b8'; ?>;"><?php echo $isCurMo ? 'Bulan Ini' : ($isFutMo ? 'Mendatang' : 'Kosong'); ?></span>
                                            </div>
                                            <div class="pa-slot-title" style="color:#64748b;font-weight:600;"><?php echo esc_html($pLabel); ?></div>
                                            <div class="pa-slot-acts">
                                                <button type="button" class="button button-small button-primary pa-slot-quick-upload" data-slug="<?php echo esc_attr($slotSlug); ?>" data-year="<?php echo esc_attr((string) $slotYear); ?>" data-sub="<?php echo esc_attr($sGrpName); ?>" data-period="<?php echo esc_attr($pk); ?>">＋ Upload <?php echo esc_html($pk); ?></button>
                                            </div>
                                        </div>
                                    <?php endif; endforeach; ?>
                                </div>
                                <?php if ($qTitle !== '') : ?>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>

                <?php else : ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
                        <h2 style="margin:0;color:#056e4f;">Daftar Dokumen Terunggah (<?php echo count((array) $recentDocs); ?>)</h2>
                        <small style="color:#64748b;">Menampilkan hingga 100 entri terbaru sesuai filter</small>
                    </div>

                    <div class="pa-doc-cat-pills" aria-label="Filter Kategori Modul">
                        <?php
                        $allCatArgs = array('page' => 'pa-sinova-starter', 'tab' => 'upload', 'view' => 'table');
                        if ($filterYear > 0) {
                            $allCatArgs['filter_year'] = $filterYear;
                        }
                        if ($docQuery !== '') {
                            $allCatArgs['doc_q'] = $docQuery;
                        }
                        ?>
                        <a href="<?php echo esc_url(add_query_arg($allCatArgs, admin_url('admin.php'))); ?>" class="pa-doc-cat-pill<?php echo ($filterCat === 'all' && $filterSlug === 'all') ? ' is-active' : ''; ?>">
                            <span>Semua Bidang</span>
                            <span class="pa-doc-cnt"><?php echo esc_html((string) $totalDocsAll); ?></span>
                        </a>
                        <?php foreach ($docCatMap as $cKey => $cGrp) :
                            $catUrlArgs = $allCatArgs;
                            $catUrlArgs['filter_cat'] = $cKey;
                        ?>
                            <a href="<?php echo esc_url(add_query_arg($catUrlArgs, admin_url('admin.php'))); ?>" class="pa-doc-cat-pill<?php echo $filterCat === $cKey ? ' is-active' : ''; ?>">
                                <span class="pa-doc-cat-dot" style="background:<?php echo esc_attr($cGrp['color']); ?>;"></span>
                                <span><?php echo esc_html($cGrp['short']); ?></span>
                                <span class="pa-doc-cnt"><?php echo esc_html((string) ($catCounts[$cKey] ?? 0)); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>" class="pa-doc-filterbar">
                        <input type="hidden" name="page" value="pa-sinova-starter">
                        <input type="hidden" name="tab" value="upload">
                        <input type="hidden" name="view" value="table">
                        <?php if ($filterCat !== 'all') : ?>
                            <input type="hidden" name="filter_cat" value="<?php echo esc_attr($filterCat); ?>">
                        <?php endif; ?>
                        <select name="filter_slug" aria-label="Filter Modul">
                            <option value="all" <?php selected($filterSlug, 'all'); ?>>Semua Modul (<?php echo esc_html((string) $totalModCount); ?>)</option>
                            <?php foreach ($docCatMap as $cGrp) : ?>
                                <optgroup label="<?php echo esc_attr($cGrp['label']); ?>">
                                    <?php foreach ($cGrp['modules'] as $slug => $m) : ?>
                                        <option value="<?php echo esc_attr($slug); ?>" <?php selected($filterSlug, $slug); ?>><?php echo esc_html($m['title'] . ' (' . $slug . ')'); ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <select name="filter_year" aria-label="Filter Tahun">
                            <option value="0" <?php selected($filterYear, 0); ?>>Semua Tahun</option>
                            <?php foreach ((array) $docYears as $dy) : ?>
                                <option value="<?php echo esc_attr((string) $dy); ?>" <?php selected($filterYear, (int) $dy); ?>><?php echo esc_html((string) $dy); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="filter_period" aria-label="Filter Periode" style="min-width:110px;">
                            <option value="ALL" <?php selected($filterPeriod, 'ALL'); ?>>Semua Periode</option>
                            <?php foreach ($periods as $pk => $pv) : ?>
                                <option value="<?php echo esc_attr($pk); ?>" <?php selected($filterPeriod, $pk); ?>><?php echo esc_html($pk); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="search" name="doc_q" value="<?php echo esc_attr($docQuery); ?>" placeholder="Cari judul, sub-kelompok, periode, atau slug...">
                        <div style="display:flex;gap:6px;align-items:center;">
                            <button type="submit" class="button button-primary">Filter</button>
                            <?php if ($hasActiveFilter) : ?>
                                <a href="<?php echo esc_url($tableSwitchUrl); ?>" class="button">Reset</a>
                            <?php endif; ?>
                        </div>
                    </form>

                    <form method="post" id="pa-bulk-doc-form" action="<?php echo esc_url($uploadViewUrl); ?>">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="bulk_delete_docs">
                        <div class="pa-doc-bulkbar" id="pa-doc-bulkbar">
                            <div style="display:flex;align-items:center;gap:12px;">
                                <label style="font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
                                    <input type="checkbox" id="pa-doc-check-all"> Pilih Semua
                                </label>
                                <span id="pa-doc-sel-info" style="font-size:12.5px;color:#475569;">0 item dipilih</span>
                            </div>
                            <button type="submit" id="pa-bulk-doc-del-btn" class="button" style="color:#b91c1c;border-color:#fca5a5;" disabled>Hapus Terpilih (0)</button>
                        </div>
                        <div class="pa-table-responsive">
                            <table class="widefat striped pa-doc-tbl">
                                <thead>
                                    <tr>
                                        <th style="width:28px;"><input type="checkbox" id="pa-doc-th-check-all" aria-label="Pilih semua dokumen pada tabel"></th>
                                        <th style="width:270px;">Modul &amp; Slot</th>
                                        <th>Judul &amp; Sub-Kelompok</th>
                                        <th style="width:125px;">Sumber</th>
                                        <th style="width:126px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recentDocs)) : ?>
                                        <tr>
                                            <td colspan="5" style="text-align:center;padding:24px 12px;color:#64748b;">
                                                Belum ada dokumen yang cocok dengan filter saat ini.
                                                <?php if ($hasActiveFilter) : ?>
                                                    <a href="<?php echo esc_url($tableSwitchUrl); ?>" style="font-weight:700;">Tampilkan semua dokumen</a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php else : foreach ($recentDocs as $rd) :
                                        $rowId      = (int) ($rd['id'] ?? 0);
                                        $rowSlug    = (string) ($rd['page_slug'] ?? '');
                                        $rowMod     = $uploadCatalog[$rowSlug] ?? ($catalog[$rowSlug] ?? array());
                                        $rowModName = (string) ($rowMod['title'] ?? strtoupper($rowSlug));
                                        $rowCatKey  = $slugToCatKey[$rowSlug] ?? '';
                                        $rowColor   = (string) ($docCatMap[$rowCatKey]['color'] ?? '#475569');
                                        $rowIsPdf   = (($rd['source_type'] ?? '') === 'wp_pdf');
                                        $rowKb      = (int) ($rd['file_size_kb'] ?? 0);
                                        $rowIsEdit  = ($isEditingDoc && (int) $editDoc['id'] === $rowId);
                                        $rowEditUrl = add_query_arg('edit_doc', $rowId, $uploadViewUrl);
                                    ?>
                                        <tr style="<?php echo $rowIsEdit ? 'background:#f0fdf4;' : ''; ?>">
                                            <td><input type="checkbox" class="pa-doc-chk" name="doc_ids[]" value="<?php echo esc_attr((string) $rowId); ?>" aria-label="Pilih <?php echo esc_attr((string) $rd['title']); ?>"></td>
                                            <td>
                                                <span class="pa-doc-mod-title">
                                                    <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:<?php echo esc_attr($rowColor); ?>;margin-right:5px;"></span><?php echo esc_html($rowModName); ?>
                                                </span>
                                                <div class="pa-doc-mod-meta">
                                                    <span class="pa-doc-badge"><?php echo esc_html($rowSlug); ?></span>
                                                    <span class="pa-doc-badge is-period"><?php echo esc_html((string) $rd['year'] . ' · ' . (string) $rd['period_key']); ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <strong style="color:#0f172a;font-size:13px;"><?php echo esc_html((string) $rd['title']); ?></strong>
                                                <div class="pa-doc-mod-meta">
                                                    <span style="font-size:11.5px;color:#475569;font-weight:600;"><?php echo esc_html((string) $rd['sub_group']); ?></span>
                                                    <?php if ($rowKb > 0) : ?>
                                                        <span style="font-size:11px;color:#64748b;">· <?php echo esc_html($rowKb >= 1024 ? round($rowKb / 1024, 1) . ' MB' : $rowKb . ' KB'); ?></span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($rd['updated_at'])) : ?>
                                                        <span style="font-size:11px;color:#94a3b8;">· <?php echo esc_html(substr((string) $rd['updated_at'], 0, 10)); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <a href="<?php echo esc_url((string) $rd['doc_url']); ?>" target="_blank" rel="noopener noreferrer" class="pa-doc-src-pill <?php echo $rowIsPdf ? 'is-pdf' : 'is-url'; ?>">
                                                    <?php echo $rowIsPdf ? 'PDF Lokal' : 'Drive/URL'; ?> ↗
                                                </a>
                                            </td>
                                            <td>
                                                <div class="pa-doc-acts">
                                                    <a href="<?php echo esc_url($rowEditUrl); ?>" class="button button-small <?php echo $rowIsEdit ? 'button-primary' : ''; ?>">Edit</a>
                                                    <button type="button" class="button button-small pa-single-doc-del-btn" data-id="<?php echo esc_attr((string) $rowId); ?>" data-title="<?php echo esc_attr((string) $rd['title']); ?>" style="color:#b91c1c;">Hapus</button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </form>
                <?php endif; ?>
                    <form method="post" id="pa-single-doc-del-form" action="<?php echo esc_url($uploadViewUrl); ?>" style="display:none;">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="delete_doc">
                        <input type="hidden" name="doc_id" id="pa-single-doc-del-id" value="0">
                    </form>
                    <script>
                        (function(){
                            var modMeta       = <?php echo wp_json_encode($slugMetaForJs); ?>;
                            var allPeriods    = <?php echo wp_json_encode($periodLabelsForJs); ?>;
                            var existingSlots = <?php echo wp_json_encode($existingSlotKeysForJs); ?>;
                            var compToggle    = document.getElementById('pa-doc-toggle-composer');
                            var compPanel     = document.getElementById('pa-doc-composer');
                            var compIco       = document.getElementById('pa-doc-toggle-ico');
                            var compLbl       = document.getElementById('pa-doc-toggle-lbl');
                            function openComposer() {
                                if (!compPanel) return;
                                compPanel.hidden = false;
                                if (compToggle) compToggle.setAttribute('aria-expanded', 'true');
                                if (compIco) compIco.textContent = '✕';
                                if (compLbl) compLbl.textContent = 'Tutup Form Upload';
                            }
                            if (compToggle && compPanel) {
                                compToggle.addEventListener('click', function(){
                                    var willOpen = compPanel.hidden;
                                    compPanel.hidden = !willOpen;
                                    compToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                                    if (compIco) compIco.textContent = willOpen ? '✕' : '＋';
                                    if (compLbl) compLbl.textContent = willOpen ? 'Tutup Form Upload' : 'Upload Dokumen Baru';
                                });
                            }

                            var sel        = document.getElementById('pa-doc-slug-select');
                            var yearInp    = document.getElementById('pa-doc-year-input');
                            var sub        = document.getElementById('pa-doc-subgroup-input');
                            var perSel     = document.getElementById('pa-doc-period-select');
                            var allPerChk  = document.getElementById('pa-doc-all-periods');
                            var titleInp   = document.getElementById('pa-doc-title-input');
                            var chipsBox   = document.getElementById('pa-doc-sub-chips');
                            var pChipsBox  = document.getElementById('pa-doc-period-chips');
                            var yrChips    = document.querySelectorAll('#pa-doc-year-chips .pa-doc-chip');
                            var targetBar  = document.getElementById('pa-doc-target-preview');
                            var autofillEl = document.getElementById('pa-doc-autofill-msg');
                            var owWarnBox  = document.getElementById('pa-doc-overwrite-warn');
                            var isEditing  = sel && sel.getAttribute('data-editing') === '1';

                            function updateTargetPreview() {
                                if (!targetBar || !sel || !yearInp || !sub || !perSel) return;
                                var opt = sel.options[sel.selectedIndex];
                                var mTitle = (opt && (opt.getAttribute('data-title') || opt.textContent)) || sel.value;
                                var pLbl = (allPeriods && allPeriods[perSel.value]) ? (perSel.value + ' (' + allPeriods[perSel.value] + ')') : perSel.value;
                                targetBar.textContent = '📍 Tujuan Tayang: ' + mTitle + ' → Tahun ' + (yearInp.value || '-') + ' → ' + (sub.value || 'DOKUMEN') + ' → ' + pLbl;
                            }
                            function syncYearChips() {
                                yrChips.forEach(function(ch){
                                    ch.classList.toggle('is-active', String(ch.getAttribute('data-year-val')) === String(yearInp ? yearInp.value : ''));
                                });
                            }
                            yrChips.forEach(function(ch){
                                ch.addEventListener('click', function(){
                                    if (!yearInp) return;
                                    yearInp.value = ch.getAttribute('data-year-val') || yearInp.value;
                                    syncYearChips();
                                    checkSlotOverwrite();
                                });
                            });
                            function renderPeriodChips() {
                                if (!pChipsBox || !perSel) return;
                                while (pChipsBox.firstChild) pChipsBox.removeChild(pChipsBox.firstChild);
                                Array.prototype.slice.call(perSel.options).forEach(function(opt){
                                    var b = document.createElement('button');
                                    b.type = 'button';
                                    b.className = 'pa-doc-chip' + (perSel.value === opt.value ? ' is-active' : '');
                                    b.textContent = opt.value;
                                    b.title = opt.textContent;
                                    b.addEventListener('click', function(){
                                        perSel.value = opt.value;
                                        renderPeriodChips();
                                        checkSlotOverwrite();
                                    });
                                    pChipsBox.appendChild(b);
                                });
                            }

                            function checkSlotOverwrite() {
                                updateTargetPreview();
                                syncYearChips();
                                if (pChipsBox) {
                                    Array.prototype.slice.call(pChipsBox.querySelectorAll('.pa-doc-chip')).forEach(function(b){
                                        b.classList.toggle('is-active', perSel && b.textContent === perSel.value);
                                    });
                                }
                                if (!owWarnBox) return;
                                if (isEditing || !sel || !yearInp || !sub || !perSel) {
                                    owWarnBox.hidden = true;
                                    owWarnBox.textContent = '';
                                    return;
                                }
                                var key = String(sel.value || '').toLowerCase() + '|' + String(yearInp.value || '').trim() + '|' + String(sub.value || '').trim().toUpperCase() + '|' + String(perSel.value || '').trim().toUpperCase();
                                var hit = existingSlots && Object.prototype.hasOwnProperty.call(existingSlots, key) ? existingSlots[key] : '';
                                if (hit) {
                                    owWarnBox.textContent = '⚠ Slot ini sudah terisi ("' + hit + '"). Menyimpan dokumen baru pada kombinasi yang sama akan memperbarui/menimpa slot tersebut.';
                                    owWarnBox.hidden = false;
                                } else {
                                    owWarnBox.hidden = true;
                                    owWarnBox.textContent = '';
                                }
                            }

                            function syncPeriodOptions(slug, preferredVal) {
                                if (!perSel || !allPeriods) return;
                                var cur = (typeof preferredVal === 'string' && preferredVal !== '') ? preferredVal.toUpperCase() : String(perSel.value || '').toUpperCase();
                                var info = modMeta && modMeta[slug] ? modMeta[slug] : null;
                                var allowed = (!allPerChk || !allPerChk.checked) && info && Array.isArray(info.periods) && info.periods.length
                                    ? info.periods.slice()
                                    : Object.keys(allPeriods);
                                if (cur && allowed.indexOf(cur) === -1 && Object.prototype.hasOwnProperty.call(allPeriods, cur)) {
                                    allowed.push(cur);
                                }
                                while (perSel.firstChild) perSel.removeChild(perSel.firstChild);
                                allowed.forEach(function(pk){
                                    if (!Object.prototype.hasOwnProperty.call(allPeriods, pk)) return;
                                    var opt = document.createElement('option');
                                    opt.value = pk;
                                    opt.textContent = pk + ' — ' + allPeriods[pk];
                                    perSel.appendChild(opt);
                                });
                                if (cur && allowed.indexOf(cur) !== -1) {
                                    perSel.value = cur;
                                } else if (allowed.length) {
                                    perSel.value = allowed[0];
                                }
                                renderPeriodChips();
                                checkSlotOverwrite();
                            }

                            function renderSubChips(slug) {
                                if (!chipsBox) return;
                                var info = modMeta && modMeta[slug] ? modMeta[slug] : null;
                                var list = info && Array.isArray(info.sub_groups) ? info.sub_groups : [];
                                var curVal = sub ? sub.value : '';
                                while (chipsBox.firstChild) chipsBox.removeChild(chipsBox.firstChild);
                                list.forEach(function(sg){
                                    var b = document.createElement('button');
                                    b.type = 'button';
                                    b.className = 'pa-doc-sub-chip' + (curVal === sg ? ' is-active' : '');
                                    b.setAttribute('data-sub-val', sg);
                                    b.textContent = sg;
                                    chipsBox.appendChild(b);
                                });
                            }
                            if (chipsBox && sub) {
                                chipsBox.addEventListener('click', function(e){
                                    var b = e.target.closest ? e.target.closest('.pa-doc-sub-chip') : null;
                                    if (!b) return;
                                    var val = b.getAttribute('data-sub-val') || '';
                                    if (val) sub.value = val;
                                    Array.prototype.slice.call(chipsBox.querySelectorAll('.pa-doc-sub-chip')).forEach(function(c){
                                        c.classList.toggle('is-active', c === b);
                                    });
                                    checkSlotOverwrite();
                                });
                                sub.addEventListener('input', function(){
                                    Array.prototype.slice.call(chipsBox.querySelectorAll('.pa-doc-sub-chip')).forEach(function(c){
                                        c.classList.toggle('is-active', c.getAttribute('data-sub-val') === sub.value);
                                    });
                                    checkSlotOverwrite();
                                });
                            }
                            if (sel) {
                                sel.addEventListener('change', function(){
                                    var slug = sel.value;
                                    var opt  = sel.options[sel.selectedIndex];
                                    var info = modMeta && modMeta[slug] ? modMeta[slug] : null;
                                    var firstPer = (info && Array.isArray(info.periods) && info.periods.length) ? info.periods[0] : '';
                                    if (!isEditing) {
                                        if (sub && opt && opt.getAttribute('data-sub')) {
                                            sub.value = opt.getAttribute('data-sub');
                                        }
                                        syncPeriodOptions(slug, firstPer);
                                    } else {
                                        syncPeriodOptions(slug, '');
                                    }
                                    renderSubChips(slug);
                                });
                                syncPeriodOptions(sel.value, perSel ? perSel.value : '');
                            }
                            if (allPerChk && sel) {
                                allPerChk.addEventListener('change', function(){ syncPeriodOptions(sel.value, perSel ? perSel.value : ''); });
                            }
                            if (yearInp) yearInp.addEventListener('input', checkSlotOverwrite);
                            if (perSel) perSel.addEventListener('change', checkSlotOverwrite);

                            var ws = document.querySelector('.pa-doc-workspace');
                            if (ws) {
                                ws.addEventListener('click', function(e){
                                    var qbtn = e.target.closest ? e.target.closest('.pa-slot-quick-upload') : null;
                                    if (!qbtn || !sel) return;
                                    var qSlug = qbtn.getAttribute('data-slug') || '';
                                    var qYear = qbtn.getAttribute('data-year') || '';
                                    var qSub  = qbtn.getAttribute('data-sub') || '';
                                    var qPer  = qbtn.getAttribute('data-period') || '';
                                    openComposer();
                                    if (qSlug) sel.value = qSlug;
                                    if (yearInp && qYear) yearInp.value = qYear;
                                    if (sub && qSub) sub.value = qSub;
                                    renderSubChips(sel.value);
                                    syncPeriodOptions(sel.value, qPer);
                                    if (perSel && qPer) perSel.value = qPer;
                                    checkSlotOverwrite();
                                    if (compPanel && compPanel.scrollIntoView) {
                                        compPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                                    }
                                    if (titleInp) {
                                        setTimeout(function(){ titleInp.focus(); }, 180);
                                    }
                                });
                            }

                            var srcTabs   = Array.prototype.slice.call(document.querySelectorAll('.pa-doc-src-tab'));
                            var pdfPanel  = document.getElementById('pa-doc-src-panel-pdf');
                            var urlPanel  = document.getElementById('pa-doc-src-panel-url');
                            var dropzone  = document.getElementById('pa-doc-dropzone');
                            var fileInput = document.getElementById('pa-doc-file-input');
                            var filePill  = document.getElementById('pa-doc-file-pill');

                            function applySmartFileAutofill(file) {
                                if (!file || isEditing) return;
                                var rawName = (file.name || '').replace(/\.[^.]+$/, '');
                                var cleanTitle = rawName.replace(/[_-]+/g, ' ').replace(/\s{2,}/g, ' ').trim();
                                var hints = [];
                                if (titleInp && !titleInp.value.trim() && cleanTitle) {
                                    titleInp.value = cleanTitle;
                                    hints.push('Judul');
                                }
                                var ym = rawName.match(/\b(201[7-9]|202[0-9])\b/);
                                if (ym && yearInp) {
                                    yearInp.value = ym[1];
                                    hints.push('Tahun ' + ym[1]);
                                }
                                var low = ' ' + rawName.toLowerCase().replace(/[_-]+/g, ' ') + ' ';
                                var pRules = [
                                    ['JAN', /\b(januari|jan)\b/], ['FEB', /\b(februari|pebruari|feb)\b/],
                                    ['MAR', /\b(maret|mar)\b/], ['APR', /\b(april|apr)\b/],
                                    ['MEI', /\b(mei|may)\b/], ['JUN', /\b(juni|jun)\b/],
                                    ['JUL', /\b(juli|jul)\b/], ['AGS', /\b(agustus|ags|agu|aug)\b/],
                                    ['SEP', /\b(september|sep)\b/], ['OKT', /\b(oktober|okt|oct)\b/],
                                    ['NOV', /\b(november|nopember|nov)\b/], ['DES', /\b(desember|des|dec)\b/],
                                    ['TW1', /\b(tw\s*1|triwulan\s*(1|i)\b)/], ['TW2', /\b(tw\s*2|triwulan\s*(2|ii)\b)/],
                                    ['TW3', /\b(tw\s*3|triwulan\s*(3|iii)\b)/], ['TW4', /\b(tw\s*4|triwulan\s*(4|iv)\b)/],
                                    ['SM1', /\b(sm\s*1|sem\s*1|semester\s*(1|i)\b)/], ['SM2', /\b(sm\s*2|sem\s*2|semester\s*(2|ii)\b)/]
                                ];
                                for (var pi = 0; pi < pRules.length; pi++) {
                                    if (pRules[pi][1].test(low) && perSel) {
                                        var pk = pRules[pi][0];
                                        if (Array.prototype.some.call(perSel.options, function(o){ return o.value === pk; })) {
                                            perSel.value = pk;
                                            hints.push('Periode ' + pk);
                                        }
                                        break;
                                    }
                                }
                                if (autofillEl) {
                                    if (hints.length) {
                                        autofillEl.textContent = '✨ Otomatis terisi dari nama file: ' + hints.join(', ');
                                        autofillEl.hidden = false;
                                    } else {
                                        autofillEl.hidden = true;
                                    }
                                }
                                renderPeriodChips();
                                checkSlotOverwrite();
                            }
                            function refreshFilePill() {
                                if (!filePill || !fileInput) return;
                                var f = (fileInput.files && fileInput.files.length) ? fileInput.files[0] : null;
                                if (!f) {
                                    filePill.hidden = true;
                                    filePill.textContent = '';
                                    filePill.classList.remove('is-err');
                                    if (autofillEl) autofillEl.hidden = true;
                                    return;
                                }
                                var mb = f.size / (1024 * 1024);
                                var szTxt = mb >= 1 ? mb.toFixed(2) + ' MB' : Math.max(1, Math.round(f.size / 1024)) + ' KB';
                                filePill.hidden = false;
                                if (f.size > 10 * 1024 * 1024) {
                                    filePill.classList.add('is-err');
                                    filePill.textContent = '⚠ ' + f.name + ' (' + szTxt + ') melebihi batas 10 MB';
                                } else {
                                    filePill.classList.remove('is-err');
                                    filePill.textContent = '✔ ' + f.name + ' (' + szTxt + ')';
                                    applySmartFileAutofill(f);
                                }
                            }
                            if (fileInput) fileInput.addEventListener('change', refreshFilePill);
                            if (dropzone) {
                                dropzone.addEventListener('dragenter', function(e){ e.preventDefault(); dropzone.classList.add('is-dragover'); });
                                dropzone.addEventListener('dragover', function(e){ e.preventDefault(); dropzone.classList.add('is-dragover'); });
                                dropzone.addEventListener('dragleave', function(){ dropzone.classList.remove('is-dragover'); });
                                dropzone.addEventListener('drop', function(e){
                                    e.preventDefault();
                                    dropzone.classList.remove('is-dragover');
                                    if (fileInput && e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length && typeof DataTransfer !== 'undefined') {
                                        var dt = new DataTransfer();
                                        dt.items.add(e.dataTransfer.files[0]);
                                        fileInput.files = dt.files;
                                        refreshFilePill();
                                    }
                                });
                            }
                            srcTabs.forEach(function(tab){
                                tab.addEventListener('click', function(){
                                    var mode = tab.getAttribute('data-src-tab');
                                    srcTabs.forEach(function(t){
                                        var on = (t === tab);
                                        t.classList.toggle('is-active', on);
                                        t.setAttribute('aria-selected', on ? 'true' : 'false');
                                    });
                                    if (pdfPanel) pdfPanel.hidden = (mode !== 'pdf');
                                    if (urlPanel) urlPanel.hidden = (mode !== 'url');
                                    if (mode === 'url' && fileInput && fileInput.value) {
                                        fileInput.value = '';
                                        refreshFilePill();
                                    }
                                });
                            });

                            var bulkForm    = document.getElementById('pa-bulk-doc-form');
                            var bulkBar     = document.getElementById('pa-doc-bulkbar');
                            var checkAllTop = document.getElementById('pa-doc-check-all');
                            var checkAllTh  = document.getElementById('pa-doc-th-check-all');
                            var selInfo     = document.getElementById('pa-doc-sel-info');
                            var bulkBtn     = document.getElementById('pa-bulk-doc-del-btn');
                            var singleForm  = document.getElementById('pa-single-doc-del-form');
                            var singleInput = document.getElementById('pa-single-doc-del-id');

                            function getDocBoxes() {
                                return bulkForm ? Array.prototype.slice.call(bulkForm.querySelectorAll('.pa-doc-chk')) : [];
                            }
                            function syncDocSelection() {
                                var boxes      = getDocBoxes();
                                var checked    = boxes.filter(function(cb){ return cb.checked; }).length;
                                var allChecked = boxes.length > 0 && checked === boxes.length;
                                if (checkAllTop) checkAllTop.checked = allChecked;
                                if (checkAllTh) checkAllTh.checked = allChecked;
                                if (selInfo) selInfo.textContent = checked + ' item dipilih';
                                if (bulkBar) bulkBar.classList.toggle('has-sel', checked > 0);
                                if (bulkBtn) {
                                    bulkBtn.disabled = checked === 0;
                                    bulkBtn.textContent = 'Hapus Terpilih (' + checked + ')';
                                }
                            }
                            function setAllDocs(state) {
                                getDocBoxes().forEach(function(cb){ cb.checked = state; });
                                syncDocSelection();
                            }
                            if (checkAllTop) checkAllTop.addEventListener('change', function(){ setAllDocs(checkAllTop.checked); });
                            if (checkAllTh) checkAllTh.addEventListener('change', function(){ setAllDocs(checkAllTh.checked); });
                            getDocBoxes().forEach(function(cb){ cb.addEventListener('change', syncDocSelection); });
                            if (bulkForm) {
                                bulkForm.addEventListener('submit', function(e){
                                    var checked = getDocBoxes().filter(function(cb){ return cb.checked; }).length;
                                    if (checked === 0) { e.preventDefault(); return; }
                                    if (!confirm('Hapus ' + checked + ' dokumen yang dipilih secara permanen?')) e.preventDefault();
                                });
                            }
                            document.querySelectorAll('.pa-single-doc-del-btn').forEach(function(btn){
                                btn.addEventListener('click', function(){
                                    var title = btn.getAttribute('data-title') || 'dokumen ini';
                                    if (!confirm('Hapus dokumen "' + title + '" dari arsip?')) return;
                                    if (singleInput && singleForm) {
                                        singleInput.value = btn.getAttribute('data-id') || '0';
                                        singleForm.submit();
                                    }
                                });
                            });
                            syncDocSelection();
                        })();
                    </script>
                </div>
            </div>

        <?php elseif ($activeTab === 'data') :
            if (function_exists('pa_portal_records_ensure_table')) {
                pa_portal_records_ensure_table();
            }
            global $wpdb;
            $rTable   = function_exists('pa_portal_records_table') ? pa_portal_records_table() : ($wpdb->prefix . 'pa_portal_records');
            $recTypes = pa_sinova_record_types_catalog();
            if (function_exists('pa_sinova_is_ghaib_enabled') && !pa_sinova_is_ghaib_enabled($cfg)) {
                unset($recTypes['ghaib']);
            }
            $sippLastPush = (string) get_option('pa_sipp_last_push_at', '');
            $filterRecType = isset($_GET['rec_type']) ? sanitize_key((string) $_GET['rec_type']) : 'all';
            if ($filterRecType !== 'all' && $filterRecType !== 'perkara' && !isset($recTypes[$filterRecType])) {
                $filterRecType = 'all';
            }
            $dataViewArgs = array('page' => 'pa-sinova-starter', 'tab' => 'data');
            if ($filterRecType !== 'all') {
                $dataViewArgs['rec_type'] = $filterRecType;
            }
            $dataViewUrl = add_query_arg($dataViewArgs, admin_url('admin.php'));

            $reqEditRecId = ($editRecId > 0) ? $editRecId : (isset($_GET['edit_rec']) ? (int) $_GET['edit_rec'] : 0);
            $editRec      = ($reqEditRecId > 0) ? $wpdb->get_row($wpdb->prepare("SELECT * FROM `{$rTable}` WHERE id = %d", $reqEditRecId), ARRAY_A) : null;
            $isEditingRec = is_array($editRec) && !empty($editRec['id']);

            $maxOrdRows      = $wpdb->get_results("SELECT record_type, COALESCE(MAX(sort_order), 0) AS max_ord FROM `{$rTable}` GROUP BY record_type", ARRAY_A);
            $nextOrderByType = array();
            foreach ($recTypes as $rk => $_rl) {
                $nextOrderByType[$rk] = 10;
            }
            foreach ((array) $maxOrdRows as $mr) {
                $rt = (string) ($mr['record_type'] ?? '');
                if (isset($nextOrderByType[$rt])) {
                    $nextOrderByType[$rt] = max(10, ((int) ($mr['max_ord'] ?? 0)) + 10);
                }
            }

            if ($recordFormFailed) {
                $formRecType = sanitize_key((string) ($_POST['rec_type'] ?? 'jadwal'));
            } elseif ($isEditingRec) {
                $formRecType = (string) $editRec['record_type'];
            } elseif ($lastAddedRecType !== '' && isset($recTypes[$lastAddedRecType])) {
                $formRecType = $lastAddedRecType;
            } elseif ($filterRecType !== 'all') {
                $formRecType = $filterRecType;
            } else {
                $formRecType = 'jadwal';
            }
            if (!isset($recTypes[$formRecType])) {
                $formRecType = 'jadwal';
            }
            $formRecTitle = $recordFormFailed ? sanitize_text_field(wp_unslash((string) ($_POST['rec_title'] ?? ''))) : ($isEditingRec ? (string) $editRec['title'] : '');
            $formRecSub   = $recordFormFailed ? sanitize_text_field(wp_unslash((string) ($_POST['rec_subtitle'] ?? ''))) : ($isEditingRec ? (string) $editRec['subtitle'] : '');
            $formRecCat   = $recordFormFailed ? sanitize_text_field(wp_unslash((string) ($_POST['rec_category'] ?? ''))) : ($isEditingRec ? (string) $editRec['category'] : '');
            $formRecDate  = $recordFormFailed ? sanitize_text_field(wp_unslash((string) ($_POST['rec_date'] ?? ''))) : ($isEditingRec ? (string) ($editRec['event_date'] ?? '') : wp_date('Y-m-d'));
            $formRecOrder = $recordFormFailed ? (int) ($_POST['rec_sort_order'] ?? 10) : ($isEditingRec ? (int) $editRec['sort_order'] : (int) ($nextOrderByType[$formRecType] ?? 10));

            $editMeta = ($isEditingRec && !empty($editRec['meta_json'])) ? json_decode((string) $editRec['meta_json'], true) : array();
            if (!is_array($editMeta)) {
                $editMeta = array();
            }
            if ($recordFormFailed) {
                $formRecM1 = sanitize_text_field(wp_unslash((string) ($_POST['rec_meta_1'] ?? '')));
                $formRecM2 = trim(wp_unslash((string) ($_POST['rec_meta_2'] ?? '')));
                $formRecM3 = sanitize_text_field(wp_unslash((string) ($_POST['rec_meta_3'] ?? '')));
                $formRecM4 = sanitize_text_field(wp_unslash((string) ($_POST['rec_meta_4'] ?? '')));
                $formRecM5 = sanitize_text_field(wp_unslash((string) ($_POST['rec_meta_5'] ?? '')));
                $formRecM6 = sanitize_textarea_field(wp_unslash((string) ($_POST['rec_meta_6'] ?? '')));
                $formRecM7 = sanitize_textarea_field(wp_unslash((string) ($_POST['rec_meta_7'] ?? '')));
            } elseif ($isEditingRec && $formRecType === 'pegawai') {
                $formRecM1 = (string) ($editMeta['nip'] ?? '');
                $formRecM2 = (string) ($editMeta['gol'] ?? '');
                $formRecM3 = (string) ($editMeta['edu'] ?? '');
                $formRecM4 = (string) ($editMeta['photo'] ?? '');
                $formRecM5 = (string) ($editMeta['tmt'] ?? '');
                $formRecM6 = (string) ($editMeta['riwayat_pendidikan'] ?? '');
                $formRecM7 = (string) ($editMeta['riwayat_jabatan'] ?? '');
            } elseif ($isEditingRec && $formRecType === 'ghaib') {
                $formRecM1 = (string) ($editMeta['pihak'] ?? '');
                $formRecM2 = (string) ($editMeta['doc_url'] ?? '');
                $formRecM3 = $formRecM4 = $formRecM5 = $formRecM6 = $formRecM7 = '';
            } elseif ($isEditingRec && $formRecType === 'putusan') {
                $formRecM1 = (string) ($editMeta['doc_url'] ?? '');
                $formRecM2 = (string) ($editMeta['majelis'] ?? '');
                $formRecM3 = (string) ($editMeta['status_hukum'] ?? '');
                $formRecM4 = $formRecM5 = $formRecM6 = $formRecM7 = '';
            } elseif ($isEditingRec && $formRecType === 'inovasi') {
                $formRecM1 = (string) ($editMeta['app_url'] ?? '');
                $formRecM2 = (string) ($editMeta['icon_url'] ?? '');
                $formRecM3 = (string) ($editMeta['badge'] ?? '');
                $formRecM4 = $formRecM5 = $formRecM6 = $formRecM7 = '';
            } elseif ($isEditingRec && $formRecType === 'statistik') {
                $formRecM1 = (string) ($editMeta['diterima'] ?? '');
                $formRecM2 = (string) ($editMeta['diputus'] ?? '');
                $formRecM3 = (string) ($editMeta['sisa'] ?? '');
                $formRecM4 = (string) ($editMeta['ecourt'] ?? '');
                $formRecM5 = $formRecM6 = $formRecM7 = '';
            } elseif ($isEditingRec && $formRecType === 'slider') {
                $formRecM1 = (string) ($editMeta['image_url'] ?? '');
                $formRecM2 = (string) ($editMeta['btn_url'] ?? '');
                $formRecM3 = (string) ($editMeta['btn_label'] ?? '');
                $formRecM4 = $formRecM5 = $formRecM6 = $formRecM7 = '';
            } elseif ($isEditingRec && $formRecType === 'video') {
                $formRecM1 = (string) ($editMeta['video_url'] ?? '');
                $formRecM2 = (string) ($editMeta['thumb_url'] ?? '');
                $formRecM3 = (string) ($editMeta['duration'] ?? '');
                $formRecM4 = $formRecM5 = $formRecM6 = $formRecM7 = '';
            } elseif ($isEditingRec && $formRecType === 'ucapan') {
                $formRecM1 = (string) ($editMeta['photo_url'] ?? '');
                $formRecM2 = (string) ($editMeta['sender'] ?? '');
                $formRecM3 = (string) ($editMeta['badge'] ?? '');
                $formRecM4 = $formRecM5 = $formRecM6 = $formRecM7 = '';
            } elseif ($isEditingRec && $formRecType === 'yurisdiksi') {
                $formRecM1 = (string) ($editMeta['desa'] ?? '');
                $formRecM2 = (string) ($editMeta['jarak'] ?? '');
                $formRecM3 = (string) ($editMeta['biaya'] ?? '');
                $formRecM4 = $formRecM5 = $formRecM6 = $formRecM7 = '';
            } elseif ($isEditingRec) {
                $formRecM1 = (string) ($editMeta['jam'] ?? '');
                $formRecM2 = $formRecM3 = $formRecM4 = $formRecM5 = $formRecM6 = $formRecM7 = '';
            } else {
                $formRecM1 = $formRecM2 = $formRecM3 = $formRecM4 = $formRecM5 = $formRecM6 = $formRecM7 = '';
            }

            $recLimit = ($filterRecType === 'yurisdiksi') ? 300 : 100;
            $recRows  = ($filterRecType === 'perkara')
                ? array()
                : (($filterRecType !== 'all')
                    ? $wpdb->get_results($wpdb->prepare("SELECT * FROM `{$rTable}` WHERE record_type = %s ORDER BY sort_order ASC, event_date DESC, id DESC LIMIT %d", $filterRecType, $recLimit), ARRAY_A)
                    : $wpdb->get_results("SELECT * FROM `{$rTable}` ORDER BY record_type ASC, sort_order ASC, id DESC LIMIT 100", ARRAY_A));
            $feedCache = function_exists('pa_portal_get_official_feeds') ? pa_portal_get_official_feeds(false) : array();
            $feedMaCnt = count((array) ($feedCache['ma'] ?? array()));
            $feedBdCnt = count((array) ($feedCache['badilag'] ?? array()));
            $feedTz    = pa_sinova_timezone_info();
            $feedUpd   = !empty($feedCache['updated_at']) ? wp_date('d M Y H:i', (int) $feedCache['updated_at'], new DateTimeZone($feedTz['tz'])) . ' ' . $feedTz['zone'] : 'Belum disinkronkan';
        ?>
            <?php if ($filterRecType === 'all') : ?>
            <div style="background:#fff;border:1px solid #cbd5e1;border-left:5px solid #056e4f;border-radius:10px;padding:14px 18px;margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <div>
                    <strong style="color:#056e4f;">Umpan RSS Resmi (MA RI &amp; Ditjen Badilag)</strong><br>
                    <small style="color:#475569;">
                        MA RI: <?php echo esc_html((string) $feedMaCnt); ?> pengumuman ·
                        Badilag: <?php echo esc_html((string) $feedBdCnt); ?> pengumuman ·
                        Terakhir disinkronkan: <?php echo esc_html($feedUpd); ?>
                    </small>
                </div>
                <form method="post">
                    <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                    <input type="hidden" name="pa_sinova_action" value="refresh_rss">
                    <button type="submit" class="button button-secondary">Sinkronkan RSS Resmi Sekarang</button>
                </form>
            </div>
            <?php endif; ?>

            <?php
            $isJadwalSection      = ($filterRecType === 'jadwal' || ($filterRecType === 'all' && $formRecType === 'jadwal' && !$isEditingRec));
            $isPerkaraSection     = ($filterRecType === 'perkara');
            $isPegawaiSection     = ($filterRecType === 'pegawai');
            $isYurisdiksiSection  = ($filterRecType === 'yurisdiksi');
            $isStatistikSection   = ($filterRecType === 'statistik');
            $yurMapUrlNow         = trim((string) ($cfg['yurisdiksi_map_url'] ?? ''));
            $yurMapImgNow         = trim((string) ($cfg['yurisdiksi_map_image_url'] ?? ''));
            $yurMapTitleNow       = trim((string) ($cfg['yurisdiksi_map_title'] ?? ''));
            $yurMapHeightNow      = max(280, min(680, (int) ($cfg['yurisdiksi_map_height'] ?? 420)));
            $yurFallbackMapsUrl   = trim((string) ($cfg['maps_url'] ?? ''));
            $yurMapBadgeBg        = '#f1f5f9';
            $yurMapBadgeClr       = '#475569';
            $yurMapBadgeTxt       = 'Belum Diatur';
            if ($yurMapUrlNow !== '') {
                $yurMapBadgeBg  = '#ecfdf5';
                $yurMapBadgeClr = '#043927';
                $yurMapBadgeTxt = 'Peta Interaktif Aktif';
            } elseif ($yurMapImgNow !== '') {
                $yurMapBadgeBg  = '#ecfdf5';
                $yurMapBadgeClr = '#043927';
                $yurMapBadgeTxt = 'Peta Gambar Aktif';
            } elseif ($yurFallbackMapsUrl !== '') {
                $yurMapBadgeBg  = '#eff6ff';
                $yurMapBadgeClr = '#1e40af';
                $yurMapBadgeTxt = 'Pakai Maps Identitas Satker';
            }
            $yurUniqueKec = array();
            if ($isYurisdiksiSection && !empty($recRows)) {
                foreach ($recRows as $yr) {
                    $yk = trim((string) ($yr['title'] ?? ''));
                    if ($yk !== '') {
                        $yurUniqueKec[strtolower($yk)] = $yk;
                    }
                }
            }
            $sippResolved    = function_exists('pa_portal_sipp_resolve_schedule_urls') ? pa_portal_sipp_resolve_schedule_urls() : array('valid' => false, 'primary_url' => '', 'reason' => '');
            $sippWebStatus   = function_exists('pa_portal_get_sipp_web_sync_status') ? pa_portal_get_sipp_web_sync_status() : array();
            $sippAutoOn      = (($cfg['sipp_web_autosync'] ?? '1') !== '0');
            $nextSippCron    = wp_next_scheduled('pa_sipp_web_cron_sync');
            $simtepaStatus     = function_exists('pa_portal_get_simtepa_sync_status') ? pa_portal_get_simtepa_sync_status() : array();
            $simtepaUrlNow     = trim((string) ($cfg['simtepa_url'] ?? ''));
            $simtepaUrlsNow    = trim((string) ($cfg['simtepa_urls'] ?? ''));
            if ($simtepaUrlsNow === '' && $simtepaUrlNow !== '') {
                $simtepaUrlsNow = $simtepaUrlNow;
            }
            $simtepaHasTok     = trim((string) ($cfg['simtepa_token'] ?? '')) !== '';
            $simtepaAutoOn     = (($cfg['simtepa_autosync'] ?? '1') !== '0');
            $simtepaSyncLeader = (($cfg['simtepa_sync_leader'] ?? '0') === '1');
            $nextSimCron       = wp_next_scheduled('pa_simtepa_cron_sync');
            $simStCode         = (string) ($simtepaStatus['status'] ?? '');
            $simBadgeBg        = '#f1f5f9';
            $simBadgeClr       = '#334155';
            $simBadgeTxt       = ($simtepaUrlsNow !== '' || $simtepaUrlNow !== '') ? ($simtepaAutoOn ? 'WP-Cron Harian Aktif' : 'Manual Sync') : 'Siap Disinkronkan';
            if ($simStCode === 'ok') {
                $simBadgeBg  = '#ecfdf5';
                $simBadgeClr = '#043927';
                $simBadgeTxt = 'Sinkron: ' . (int) ($simtepaStatus['count'] ?? 0) . ' pegawai';
            } elseif ($simStCode === 'ssl_error') {
                $simBadgeBg  = '#fffbeb';
                $simBadgeClr = '#92400e';
                $simBadgeTxt = 'SSL Pusat Kedaluwarsa · Pakai Impor';
            } elseif ($simStCode === 'auth_required' || $simStCode === 'blocked' || $simStCode === 'error') {
                $simBadgeBg  = '#fffbeb';
                $simBadgeClr = '#92400e';
                $simBadgeTxt = 'Gunakan Token / Impor CSV';
            }
            $sippStCode      = (string) ($sippWebStatus['status'] ?? '');
            $sippBadgeBg     = '#f1f5f9';
            $sippBadgeClr    = '#334155';
            $sippBadgeTxt    = $sippAutoOn ? 'WP-Cron 30 Menit Aktif' : 'Auto-Sync Nonaktif';
            if ($sippStCode === 'ok') {
                $sippBadgeBg  = '#ecfdf5';
                $sippBadgeClr = '#043927';
                $sippBadgeTxt = 'Sinkron: ' . (int) ($sippWebStatus['count'] ?? 0) . ' jadwal';
            } elseif ($sippStCode === 'empty') {
                $sippBadgeBg  = '#eff6ff';
                $sippBadgeClr = '#1e40af';
                $sippBadgeTxt = 'Terhubung · 0 jadwal hari ini';
            } elseif ($sippStCode === 'blocked' || $sippStCode === 'error') {
                $sippBadgeBg  = '#fef2f2';
                $sippBadgeClr = '#991b1b';
                $sippBadgeTxt = 'Perlu Cek Akses Hosting';
            } elseif (empty($sippResolved['valid'])) {
                $sippBadgeBg  = '#fffbeb';
                $sippBadgeClr = '#92400e';
                $sippBadgeTxt = 'URL SIPP Belum Diatur';
            }
            ?>
            <?php if ($isPerkaraSection) :
                $lpSrcModeNow  = sanitize_key((string) ($cfg['sipp_list_source_mode'] ?? 'auto'));
                $lpImported    = function_exists('pa_sipp_list_perkara_get_imported') ? pa_sipp_list_perkara_get_imported() : array();
                $lpImpCount    = count((array) ($lpImported['items'] ?? array()));
                $lpActiveData  = function_exists('pa_sipp_list_perkara_fetch') ? pa_sipp_list_perkara_fetch('', 50, false) : array('items' => array());
                $lpActiveItems = (array) ($lpActiveData['items'] ?? array());
                $lpTplXlsxUrl  = wp_nonce_url(admin_url('admin.php?page=pa-sinova-starter&pa_sinova_export=tpl_perkara_xlsx'), 'pa_sinova_export_nonce');
                $lpTplCsvUrl   = wp_nonce_url(admin_url('admin.php?page=pa-sinova-starter&pa_sinova_export=tpl_perkara_csv'), 'pa_sinova_export_nonce');
                $lpLipaXlsUrl  = wp_nonce_url(admin_url('admin.php?page=pa-sinova-starter&pa_sinova_export=tpl_lipa_xls'), 'pa_sinova_export_nonce');
                $lpHasSippUrl  = !empty($cfg['sipp_url']) && stripos((string) $cfg['sipp_url'], 'pa-contoh') === false;
            ?>
                <div class="pa-adm-cols-2">
                    <div style="display:flex;flex-direction:column;gap:16px;">
                        <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:18px;">
                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                                <h2 style="margin:0;color:#056e4f;font-size:15.5px;">
                                    Daftar Perkara (Live SIPP, cetak_form.xls &amp; Format LIPA 1)
                                    <?php echo pa_sinova_info_tip('Menampilkan daftar perkara pada blok Beranda [pa_sipp_list_perkara]. Mendukung tarikan otomatis Live SIPP, unggahan langsung cetak_form.xls (Daftar Perkara SIPP hingga 12 MB), Cetak Excel LIPA 1 SIPP (.xls), serta berkas .xlsx/.csv.', 'Info Daftar Perkara'); ?>
                                </h2>
                                <span style="background:#ecfdf5;color:#043927;border:1px solid #86efac;border-radius:999px;padding:2px 10px;font-size:11px;font-weight:700;">Privasi LIPA 1</span>
                            </div>

                            <form method="post" action="<?php echo esc_url($dataViewUrl); ?>" style="margin-bottom:14px;padding:10px 12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
                                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                <input type="hidden" name="pa_sinova_action" value="save_perkara_source_mode">
                                <label for="pa-lp-src-mode" style="display:block;font-size:12px;font-weight:700;color:#043927;margin-bottom:6px;">Sumber Data Utama Daftar Perkara:</label>
                                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                    <select id="pa-lp-src-mode" name="sipp_list_source_mode" style="flex:1;min-width:220px;">
                                        <option value="auto" <?php selected($lpSrcModeNow, 'auto'); ?>>Otomatis (Live SIPP + Fallback Impor LIPA 1/Excel)</option>
                                        <option value="imported_first" <?php selected($lpSrcModeNow, 'imported_first'); ?>>Prioritaskan Data Impor LIPA 1 / Excel / CSV</option>
                                        <option value="sipp_only" <?php selected($lpSrcModeNow, 'sipp_only'); ?>>Hanya Live SIPP Web</option>
                                    </select>
                                    <button type="submit" class="button button-secondary">Simpan Mode</button>
                                </div>
                            </form>

                            <?php if (!empty($lpImported['imported_at'])) : ?>
                                <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:9px 12px;margin-bottom:12px;font-size:12px;line-height:1.5;color:#14532d;">
                                    <strong>Data Impor LIPA 1 Aktif:</strong> <?php echo esc_html((string) $lpImpCount); ?> perkara
                                    <?php if (!empty($lpImported['period'])) : ?> · Periode <strong><?php echo esc_html((string) $lpImported['period']); ?></strong><?php endif; ?>
                                    <?php if (!empty($lpImported['file'])) : ?> (<code><?php echo esc_html((string) $lpImported['file']); ?></code>)<?php endif; ?>
                                    <br>Diperbarui: <?php echo esc_html((string) $lpImported['imported_at']); ?>
                                </div>
                            <?php endif; ?>

                            <form method="post" action="<?php echo esc_url($dataViewUrl); ?>" enctype="multipart/form-data">
                                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                <input type="hidden" name="pa_sinova_action" value="import_perkara_excel">
                                <table class="form-table" style="margin:0 0 10px;">
                                    <tr>
                                        <th style="padding:6px 0;width:140px;">Berkas LIPA 1 / SIPP <?php echo pa_sinova_info_tip('Mendukung cetak_form.xls (Daftar Perkara SIPP), Cetak Excel LIPA 1 (.xls), serta template .xlsx / .csv (maks. 12 MB).', 'Info Berkas Daftar Perkara'); ?></th>
                                        <td style="padding:6px 0;">
                                            <input type="file" name="perkara_excel" accept=".xls,.xlsx,.csv" required style="max-width:100%;">
                                        </td>
                                    </tr>
                                    <tr>
                                        <th style="padding:6px 0;">Privasi Para Pihak</th>
                                        <td style="padding:6px 0;">
                                            <input type="hidden" name="mask_pihak" value="0">
                                            <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;color:#0f172a;cursor:pointer;">
                                                <input type="checkbox" name="mask_pihak" value="1" checked>
                                                Samarkan nama Para Pihak menjadi inisial otomatis (Rekomendasi — SK KMA 2-144/2022 &amp; UU PDP)
                                            </label>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th style="padding:6px 0;">Sinkron Ganda</th>
                                        <td style="padding:6px 0;">
                                            <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;color:#0f172a;cursor:pointer;">
                                                <input type="checkbox" name="also_sync_statistik" value="1" checked>
                                                Sekaligus perbarui Statistik Perkara bila berkas berformat LIPA 1
                                            </label>
                                        </td>
                                    </tr>
                                </table>
                                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px;">
                                    <button type="submit" class="button button-primary">Impor Daftar Perkara</button>
                                    <a href="<?php echo esc_url($lpLipaXlsUrl); ?>" class="button button-secondary">⬇ Contoh LIPA 1 SIPP (.xls)</a>
                                    <a href="<?php echo esc_url($lpTplXlsxUrl); ?>" class="button button-secondary">⬇ Template Excel (.xlsx)</a>
                                    <a href="<?php echo esc_url($lpTplCsvUrl); ?>" class="button">⬇ Template CSV</a>
                                </div>
                            </form>

                            <?php if ($lpHasSippUrl) : ?>
                                <form method="post" action="<?php echo esc_url($dataViewUrl); ?>" style="margin-top:8px;padding-top:10px;border-top:1px dashed #cbd5e1;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                    <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                    <input type="hidden" name="pa_sinova_action" value="sync_perkara_live_sipp">
                                    <button type="submit" class="button button-secondary">Tarik Ulang Live SIPP Sekarang</button>
                                    <span style="font-size:11.5px;color:#64748b;">Endpoint: <code><?php echo esc_html(pa_sipp_list_perkara_resolve_url('')); ?></code></span>
                                </form>
                            <?php endif; ?>

                            <details style="margin-top:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 11px;">
                                <summary style="cursor:pointer;font-size:12px;font-weight:700;color:#043927;">Standar Kolom LIPA 1 &amp; Perlindungan Privasi Pihak ▾</summary>
                                <p style="margin:6px 0;font-size:11.5px;line-height:1.5;color:#334155;">
                                    Ekspor resmi <strong>LIPA 1 (Laporan Keadaan Perkara)</strong> SIPP berkolom: <code>No.</code>, <code>Nomor Perkara</code>, <code>Kode Perkara</code>, <code>Nama Majelis Hakim</code>, <code>Nama PP</code>, <code>Penerimaan</code>, <code>PMH</code>, <code>PHS</code>, <code>Sidang I</code>, <code>Diputus</code>, <code>Jenis Putusan</code>, <code>Belum Dibagi</code>, <code>Belum Diputus</code>, <code>Keterangan</code>. Status tahapan dan lama proses dihitung otomatis tanpa mengekspos nama para pihak secara terbuka.
                                </p>
                                <div style="overflow-x:auto;">
                                    <table class="widefat striped" style="font-size:11px;">
                                        <thead><tr><th>Nomor Perkara</th><th>Kode Perkara</th><th>Majelis Hakim</th><th>Penerimaan</th><th>Diputus</th><th>Jenis Putusan</th></tr></thead>
                                        <tbody>
                                            <tr><td>0101/Pdt.G/<?php echo esc_html(wp_date('Y')); ?>/PA.Cth</td><td>Cerai Gugat</td><td>Dr. H. Ahmad Contoh, S.H., M.H.</td><td>05/01/<?php echo esc_html(wp_date('Y')); ?></td><td>28/01/<?php echo esc_html(wp_date('Y')); ?></td><td>Dikabulkan</td></tr>
                                            <tr><td>0108/Pdt.G/<?php echo esc_html(wp_date('Y')); ?>/PA.Cth</td><td>Kewarisan</td><td>Dra. Hj. Siti Amanah, M.H.</td><td>08/01/<?php echo esc_html(wp_date('Y')); ?></td><td>—</td><td><em>(Persidangan)</em></td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        </div>
                    </div>

                    <div style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:18px;min-width:0;max-width:100%;">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                            <h2 style="margin:0;color:#056e4f;">Pratinjau Daftar Perkara Aktif (<?php echo count($lpActiveItems); ?>)</h2>
                            <div class="pa-filter-pills">
                                <a href="<?php echo esc_url($tabBaseUrl . 'data&rec_type=all'); ?>" class="button button-small">Semua</a>
                                <a href="<?php echo esc_url($tabBaseUrl . 'data&rec_type=perkara'); ?>" class="button button-small button-primary">Daftar Perkara</a>
                                <a href="<?php echo esc_url($tabBaseUrl . 'data&rec_type=jadwal'); ?>" class="button button-small">Jadwal</a>
                                <a href="<?php echo esc_url($tabBaseUrl . 'data&rec_type=statistik'); ?>" class="button button-small">Statistik</a>
                            </div>
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;padding:8px 10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;font-size:12px;">
                            <span>Sumber aktif: <strong><?php echo esc_html((($lpActiveData['source'] ?? '') === 'lipa1_import') ? 'Impor LIPA 1 / Excel' : 'Live SIPP Web'); ?></strong> · Shortcode: <code>[pa_sipp_list_perkara]</code></span>
                            <?php if ($lpImpCount > 0) : ?>
                                <form method="post" action="<?php echo esc_url($dataViewUrl); ?>" style="margin:0;" onsubmit="return confirm('Hapus seluruh data Daftar Perkara hasil impor?');">
                                    <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                    <input type="hidden" name="pa_sinova_action" value="clear_perkara_imported">
                                    <button type="submit" class="button button-small" style="color:#b91c1c;border-color:#fca5a5;">Hapus Data Impor</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <div class="pa-table-responsive">
                            <table class="widefat striped">
                                <thead>
                                    <tr>
                                        <th>Nomor &amp; Tanggal</th>
                                        <th>Klasifikasi</th>
                                        <th><?php echo esc_html((($lpActiveData['source'] ?? '') === 'lipa1_import' && empty($lpActiveData['has_pihak'])) ? 'Majelis / Info' : 'Para Pihak'); ?></th>
                                        <th>Status</th>
                                        <th>Lama</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($lpActiveItems)) : ?>
                                        <tr><td colspan="5">Belum ada data perkara. Unggah berkas LIPA 1 (`.xls` / `.xlsx` / `.csv`) di kolom kiri atau pastikan URL SIPP Web dapat diakses.</td></tr>
                                    <?php else : foreach (array_slice($lpActiveItems, 0, 40) as $lpRow) : ?>
                                        <tr>
                                            <td><strong><?php echo esc_html((string) ($lpRow['nomor'] ?? '')); ?></strong><br><small style="color:#64748b;"><?php echo esc_html((string) ($lpRow['tanggal'] ?? '')); ?></small></td>
                                            <td><?php echo esc_html((string) ($lpRow['klasifikasi'] ?? '')); ?></td>
                                            <td><small><?php echo esc_html((string) ($lpRow['pihak'] ?? '—')); ?></small></td>
                                            <td><?php echo esc_html((string) ($lpRow['status'] ?? '')); ?></td>
                                            <td><?php echo esc_html((string) ($lpRow['lama'] ?: '—')); ?></td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php else : ?>
            <div class="pa-adm-cols-2">
                <div style="display:flex;flex-direction:column;gap:16px;">
                    <?php if ($isPegawaiSection) : ?>
                    <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:18px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                            <h2 style="margin:0;color:#056e4f;">
                                Sinkronisasi Pegawai (SIMTEPA / SIKEP)
                                <span class="pa-adm-tip" tabindex="0" data-tip="Mendukung 3 jalur resmi: (1) Tarik otomatis dari endpoint JSON/API SIMTEPA/SIKEP satker (.go.id / badilag.net) via WP-Cron harian, (2) Impor cepat berkas CSV hasil ekspor SIMTEPA/SIKEP, dan (3) Push API HMAC POST /wp-json/pa-sinova/v1/simtepa/push-staff." aria-label="Info Sinkronisasi SIMTEPA">i</span>
                            </h2>
                            <span style="background:<?php echo esc_attr($simBadgeBg); ?>;color:<?php echo esc_attr($simBadgeClr); ?>;border:1px solid #cbd5e1;border-radius:999px;padding:2px 10px;font-size:11.5px;font-weight:700;"><?php echo esc_html($simBadgeTxt); ?></span>
                        </div>

                        <?php if (!empty($simtepaStatus['synced_at'])) : ?>
                            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:9px 12px;margin-bottom:12px;font-size:12.5px;line-height:1.5;color:#334155;">
                                <strong>Status Terakhir (<?php echo esc_html((string) $simtepaStatus['synced_at']); ?>):</strong>
                                <?php echo esc_html((string) ($simtepaStatus['message'] ?? '')); ?>
                                <?php if ($nextSimCron) : ?>
                                    <div style="margin-top:3px;color:#64748b;">WP-Cron harian berikutnya: <?php echo esc_html(wp_date('d-m-Y H:i', (int) $nextSimCron, new DateTimeZone($feedTz['tz'])) . ' ' . $feedTz['zone']); ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?php echo esc_url($dataViewUrl); ?>" style="margin-bottom:14px;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <table class="form-table" style="margin:0 0 10px;">
                                <tr>
                                    <th style="padding:6px 0;width:155px;vertical-align:top;">Tautan SIMTEPA <?php echo pa_sinova_info_tip('Tempel 1 tautan per baris (/share/.../json/... atau /share/.../html/...) dari SIMTEPA MA RI. Foto resmi, riwayat pendidikan/pekerjaan, serta kelompok Fungsional & Pelaksana otomatis diklasifikasikan.', 'Info Tautan SIMTEPA'); ?></th>
                                    <td style="padding:6px 0;">
                                        <textarea id="pa-simtepa-urls-inp" name="simtepa_urls" rows="4" class="large-text" style="width:100%;font-family:monospace;font-size:12px;" placeholder="https://simtepa.mahkamahagung.go.id/share/profil_ketua/json/... (1 tautan per baris)"><?php echo esc_textarea($simtepaUrlsNow); ?></textarea>
                                        <div style="margin-top:6px;display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                            <button type="button" id="pa-simtepa-autofill-btn" class="button pa-btn-lite">✨ Lengkapi 6 Tautan</button>
                                            <?php echo pa_sinova_info_tip('Otomatis menyusun 6 tautan SIMTEPA (profil_ketua, profil_wakil, profil_hakim, profil_kepaniteraan, profil_kesekretariatan, & profil_pelaksana) dari token URL yang sudah ditempel.', 'Info Lengkapi 6 Tautan SIMTEPA'); ?>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <th style="padding:6px 0;">Token API (Opsional)</th>
                                    <td style="padding:6px 0;">
                                        <input type="password" name="simtepa_token" class="regular-text" style="width:100%;" value="" autocomplete="new-password" placeholder="<?php echo $simtepaHasTok ? 'Token tersimpan (kosongkan bila tetap)' : 'Kosongkan untuk tautan /share/ SIMTEPA publik'; ?>">
                                        <?php if ($simtepaHasTok) : ?>
                                            <label style="display:inline-flex;align-items:center;gap:5px;margin-top:4px;font-size:11.5px;color:#64748b;"><input type="checkbox" name="clear_simtepa_token" value="1"> Hapus token tersimpan</label>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                            <label style="display:flex;align-items:center;gap:8px;margin-bottom:6px;font-size:12.5px;font-weight:600;color:#0f172a;cursor:pointer;">
                                <input type="checkbox" name="simtepa_autosync" value="1" <?php checked($simtepaAutoOn); ?>>
                                Aktifkan Auto-Sync harian via WP-Cron (bila tautan SIMTEPA diisi)
                            </label>
                            <label style="display:flex;align-items:center;gap:8px;margin-bottom:10px;font-size:12.5px;font-weight:600;color:#0f172a;cursor:pointer;">
                                <input type="checkbox" name="simtepa_sync_leader" value="1" <?php checked($simtepaSyncLeader); ?>>
                                Perbarui nama, jabatan &amp; foto Ketua PA pada blok Sambutan Beranda otomatis dari entri Ketua SIMTEPA
                            </label>
                            <button type="submit" name="pa_sinova_action" value="sync_simtepa" class="button button-primary">Simpan &amp; Sinkronkan SIMTEPA</button>
                        </form>

                        <?php $simtepaTplXlsxUrl = wp_nonce_url(admin_url('admin.php?page=pa-sinova-starter&pa_sinova_export=tpl_simtepa_xlsx'), 'pa_sinova_export_nonce'); ?>
                        <div style="border-top:1px dashed #cbd5e1;padding-top:12px;">
                            <div style="font-weight:700;font-size:13px;color:#0f172a;margin-bottom:8px;">Impor Cepat CSV / Excel / JSON SIMTEPA <?php echo pa_sinova_info_tip('Unggah berkas ekspor SIMTEPA/SIKEP berformat .csv, .xlsx, .xls, atau .json (atau tempel langsung teks JSON SIMTEPA) untuk menampilkan data pegawai dengan rapi (Pimpinan, Hakim, Kepaniteraan, Kesekretariatan, & PPNPN).', 'Info Impor CSV / Excel / JSON SIMTEPA'); ?></div>
                            <form method="post" action="<?php echo esc_url($dataViewUrl); ?>" enctype="multipart/form-data">
                                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                <input type="hidden" name="pa_sinova_action" value="import_simtepa_csv">
                                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:8px;">
                                    <input type="file" name="simtepa_csv" accept=".csv,.xlsx,.xls,.json,text/csv,application/json" style="max-width:260px;">
                                    <button type="submit" class="button button-secondary">Impor Data SIMTEPA</button>
                                    <button type="button" id="pa-dl-simtepa-tpl" class="button pa-btn-lite">Template CSV</button>
                                    <a href="<?php echo esc_url($simtepaTplXlsxUrl); ?>" class="button pa-btn-lite">Template Excel (.xlsx)</a>
                                </div>
                                <details style="margin:6px 0 8px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 10px;">
                                    <summary style="cursor:pointer;font-size:12px;font-weight:700;color:#056e4f;">Atau tempel teks JSON SIMTEPA langsung (alternatif saat SSL pusat gangguan)</summary>
                                    <div style="display:flex;align-items:center;gap:6px;margin:6px 0 4px;font-size:11.5px;font-weight:600;color:#334155;">
                                        Tempel Teks JSON SIMTEPA
                                        <?php echo pa_sinova_info_tip('Buka tautan /share/.../json/... SIMTEPA di browser, salin seluruh teks JSON-nya ([{"nama_gelar":...}]), lalu tempel di kotak di bawah ini dan klik Impor Data SIMTEPA.', 'Info Tempel JSON SIMTEPA'); ?>
                                    </div>
                                    <textarea name="simtepa_json_paste" rows="4" class="large-text" style="width:100%;font-family:monospace;font-size:11.5px;" placeholder='[{"nama_gelar":"Dr. H. Ahmad Contoh, S.H., M.H.","jabatan":"Ketua","nama_satker":"Pengadilan Agama Contoh","pangkat_ruang":"Pembina","golongan":"IV/a"}]'></textarea>
                                </details>
                                <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;color:#475569;cursor:pointer;">
                                    <input type="checkbox" name="replace_old_simtepa" value="1" checked>
                                    Perbarui seluruh hasil impor SIMTEPA sebelumnya (entri manual tetap aman)
                                </label>
                            </form>
                            <script>
                                (function(){
                                    var btn = document.getElementById('pa-dl-simtepa-tpl');
                                    if (!btn) return;
                                    btn.addEventListener('click', function(){
                                        var csv = '\uFEFFNama,Jabatan,Kelompok,NIP,Pangkat_Golongan,Pendidikan,TMT,Foto_URL,Riwayat_Pendidikan,Riwayat_Jabatan\n'
                                            + '"Dr. H. Ahmad Sumedang, S.H., M.H.","Ketua Pengadilan Agama","Pimpinan","19700101 199503 1 001","Pembina Utama Muda (IV/c)","S3 Ilmu Hukum","01-04-2024","","S1 Syariah; S2 Ilmu Hukum; S3 Ilmu Hukum","Ketua PA (2024)"\n'
                                            + '"Dra. Hj. Siti Rahmah, M.H.","Wakil Ketua Pengadilan Agama","Pimpinan","19720512 199803 2 002","Pembina Tk. I (IV/b)","S2 Hukum Islam","01-04-2024","","S1 Syariah; S2 Hukum Islam","Wakil Ketua PA (2024)"\n';
                                        var blob = new Blob([csv], {type: 'text/csv;charset=utf-8;'});
                                        var url = URL.createObjectURL(blob);
                                        var a = document.createElement('a');
                                        a.href = url;
                                        a.download = 'template-pegawai-simtepa.csv';
                                        document.body.appendChild(a);
                                        a.click();
                                        document.body.removeChild(a);
                                        setTimeout(function(){ URL.revokeObjectURL(url); }, 1000);
                                    });
                                })();
                            </script>
                        </div>

                        <?php
                        $pegGroupCfg = function_exists('pa_portal_pegawai_group_config')
                            ? pa_portal_pegawai_group_config($cfg)
                            : array(
                                'canonical'   => array('Pimpinan', 'Hakim', 'Kepaniteraan', 'Kesekretariatan', 'Fungsional', 'Pelaksana', 'PPNPN'),
                                'visible_map' => array_flip(array('Pimpinan', 'Hakim', 'Kepaniteraan', 'Kesekretariatan', 'Fungsional', 'Pelaksana', 'PPNPN')),
                                'hide_empty'  => true,
                                'ppnpn_label' => 'PPNPN',
                            );
                        ?>
                        <div style="border-top:1px dashed #cbd5e1;padding-top:14px;margin-top:14px;">
                            <div style="font-weight:700;font-size:13px;color:#056e4f;margin-bottom:6px;">
                                Tampilan Kelompok Profil Pegawai (Label &amp; Tampil/Sembunyikan)
                                <?php echo pa_sinova_info_tip('Atur penamaan kelompok PPNPN (misal diganti Outsourcing) serta pilih kelompok jabatan apa saja yang ditampilkan atau disembunyikan pada halaman Profil Pejabat & Pegawai.', 'Info Tampilan Kelompok Pegawai'); ?>
                            </div>
                            <form method="post" action="<?php echo esc_url($dataViewUrl); ?>">
                                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                <input type="hidden" name="pa_sinova_action" value="save_pegawai_display_settings">
                                <table class="form-table" style="margin:0 0 10px;">
                                    <tr>
                                        <th style="padding:6px 0;width:155px;">Label Kelompok PPNPN <?php echo pa_sinova_info_tip('Mengubah teks tab filter & lencana kelompok PPNPN (mis. Outsourcing / Tenaga Pendukung) pada halaman publik /profil-pegawai/.', 'Info Label PPNPN'); ?></th>
                                        <td style="padding:6px 0;">
                                            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                                <input type="text" id="pa-peg-ppnpn-lbl" name="pegawai_ppnpn_label" value="<?php echo esc_attr((string) $pegGroupCfg['ppnpn_label']); ?>" maxlength="40" placeholder="PPNPN / Outsourcing" style="width:190px;">
                                                <button type="button" class="button pa-btn-lite pa-peg-lbl-pre" data-val="PPNPN">PPNPN</button>
                                                <button type="button" class="button pa-btn-lite pa-peg-lbl-pre" data-val="Outsourcing">Outsourcing</button>
                                                <button type="button" class="button pa-btn-lite pa-peg-lbl-pre" data-val="Tenaga Pendukung">Tenaga Pendukung</button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th style="padding:6px 0;vertical-align:top;">Kelompok Ditampilkan</th>
                                        <td style="padding:6px 0;">
                                            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:6px 10px;padding:8px 10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
                                                <?php foreach ($pegGroupCfg['canonical'] as $cgKey) :
                                                    $cgChecked = isset($pegGroupCfg['visible_map'][$cgKey]);
                                                    $cgDisp    = ($cgKey === 'PPNPN') ? (string) $pegGroupCfg['ppnpn_label'] : $cgKey;
                                                ?>
                                                    <label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:600;color:#0f172a;cursor:pointer;">
                                                        <input type="checkbox" name="pegawai_visible_groups[]" value="<?php echo esc_attr($cgKey); ?>" <?php checked($cgChecked); ?>>
                                                        <span <?php echo $cgKey === 'PPNPN' ? 'id="pa-peg-vis-ppnpn-lbl"' : ''; ?>><?php echo esc_html($cgDisp); ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                            <label style="display:inline-flex;align-items:center;gap:6px;margin-top:8px;font-size:12px;color:#334155;cursor:pointer;">
                                                <input type="checkbox" name="pegawai_hide_empty_groups" value="1" <?php checked(!empty($pegGroupCfg['hide_empty'])); ?>>
                                                Otomatis sembunyikan tab kelompok yang datanya kosong (0 pegawai)
                                            </label>
                                        </td>
                                    </tr>
                                </table>
                                <button type="submit" class="button button-primary">Simpan Tampilan Kelompok Pegawai</button>
                            </form>
                        </div>

                        <script>
                            (function(){
                                var afBtn = document.getElementById('pa-simtepa-autofill-btn');
                                var urlTa = document.getElementById('pa-simtepa-urls-inp');
                                if (afBtn && urlTa) {
                                    afBtn.addEventListener('click', function(){
                                        var txt = urlTa.value || '';
                                        var m = txt.match(/simtepa\.mahkamahagung\.go\.id\/share\/[a-z0-9_-]+\/(?:html|json)\/([a-z0-9_-]+)/i);
                                        if (!m || !m[1]) {
                                            alert('Tempel minimal 1 tautan SIMTEPA (contoh: https://simtepa.mahkamahagung.go.id/share/profil_ketua/json/TOKEN) di kotak di atas terlebih dahulu.');
                                            urlTa.focus();
                                            return;
                                        }
                                        var tok = m[1];
                                        var std = ['profil_ketua', 'profil_wakil', 'profil_hakim', 'profil_kepaniteraan', 'profil_kesekretariatan', 'profil_pelaksana'].map(function(ep){
                                            return 'https://simtepa.mahkamahagung.go.id/share/' + ep + '/json/' + tok;
                                        });
                                        var seen = {};
                                        var out = [];
                                        var addUnique = function(u){
                                            u = (u || '').trim();
                                            if (!u) return;
                                            var norm = u.replace(/(\/share\/[a-z0-9_-]+\/)html(\/)/i, '$1json$2').toLowerCase();
                                            if (!seen[norm]) {
                                                seen[norm] = true;
                                                out.push(u.replace(/(\/share\/[a-z0-9_-]+\/)html(\/)/i, '$1json$2'));
                                            }
                                        };
                                        std.forEach(addUnique);
                                        txt.split(/[\r\n]+/).forEach(addUnique);
                                        urlTa.value = out.join('\n');
                                        urlTa.focus();
                                    });
                                }
                                var lblInp = document.getElementById('pa-peg-ppnpn-lbl');
                                var visLbl = document.getElementById('pa-peg-vis-ppnpn-lbl');
                                var syncVisLbl = function(){
                                    if (visLbl && lblInp) visLbl.textContent = (lblInp.value || '').trim() || 'PPNPN';
                                };
                                if (lblInp) lblInp.addEventListener('input', syncVisLbl);
                                document.querySelectorAll('.pa-peg-lbl-pre').forEach(function(b){
                                    b.addEventListener('click', function(){
                                        if (lblInp) {
                                            lblInp.value = b.getAttribute('data-val') || 'PPNPN';
                                            syncVisLbl();
                                        }
                                    });
                                });
                            })();
                        </script>
                    </div>

                    <?php
                    $simStatUrlNow  = (string) ($cfg['simtepa_statistik_url'] ?? '');
                    $simStatAutoOn  = (($cfg['simtepa_statistik_autosync'] ?? '1') !== '0');
                    $simStatStatus  = function_exists('pa_portal_get_simtepa_statistik_status') ? pa_portal_get_simtepa_statistik_status() : array();
                    $simStatStCode  = (string) ($simStatStatus['status'] ?? '');
                    $simStatBadgeBg = ($simStatStCode === 'ok') ? '#ecfdf5' : (($simStatStCode === 'error') ? '#fef2f2' : '#f1f5f9');
                    $simStatBadgeCl = ($simStatStCode === 'ok') ? '#065f46' : (($simStatStCode === 'error') ? '#991b1b' : '#475569');
                    $simStatBadgeTx = ($simStatStCode === 'ok')
                        ? ('Tersinkron: ' . (int) ($simStatStatus['total_pegawai'] ?? 0) . ' pegawai')
                        : (($simStatUrlNow !== '') ? ($simStatAutoOn ? 'WP-Cron Harian Aktif' : 'Manual Sync') : 'Opsional');
                    ?>
                    <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #0f766e;border-radius:10px;padding:18px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                            <h2 style="margin:0;color:#056e4f;font-size:15px;">
                                Statistik Pegawai (SIMTEPA TT/NTT)
                                <?php echo pa_sinova_info_tip('Tempel tautan publik /share/statistik_ttntt/TOKEN dari SIMTEPA untuk menampilkan grafik demografi pegawai di halaman /statistik-pegawai/ lewat shortcode [pa_statistik_pegawai]. Tersimpan aman di database lokal sehingga tetap tampil walau SIMTEPA pusat sedang gangguan.', 'Info Statistik Pegawai SIMTEPA'); ?>
                            </h2>
                            <span style="background:<?php echo esc_attr($simStatBadgeBg); ?>;color:<?php echo esc_attr($simStatBadgeCl); ?>;border:1px solid #cbd5e1;border-radius:999px;padding:2px 10px;font-size:11.5px;font-weight:700;"><?php echo esc_html($simStatBadgeTx); ?></span>
                        </div>
                        <?php if (!empty($simStatStatus['synced_at'])) : ?>
                            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 11px;margin-bottom:10px;font-size:12px;color:#334155;">
                                <strong>Status Terakhir (<?php echo esc_html((string) $simStatStatus['synced_at']); ?>):</strong>
                                <?php echo esc_html((string) ($simStatStatus['message'] ?? '')); ?>
                            </div>
                        <?php endif; ?>
                        <form method="post" action="<?php echo esc_url($dataViewUrl); ?>">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="sync_simtepa_statistik">
                            <table class="form-table" style="margin:0 0 10px;">
                                <tr>
                                    <th style="padding:6px 0;width:155px;">Tautan SIMTEPA</th>
                                    <td style="padding:6px 0;">
                                        <input type="url" name="simtepa_statistik_url" class="regular-text" style="width:100%;font-family:monospace;font-size:12px;" value="<?php echo esc_attr($simStatUrlNow); ?>" placeholder="https://simtepa.mahkamahagung.go.id/share/statistik_ttntt/TOKEN_SATKER_ANDA">
                                    </td>
                                </tr>
                            </table>
                            <label style="display:flex;align-items:center;gap:8px;margin-bottom:10px;font-size:12.5px;font-weight:600;color:#0f172a;cursor:pointer;">
                                <input type="checkbox" name="simtepa_statistik_autosync" value="1" <?php checked($simStatAutoOn); ?>>
                                Aktifkan Auto-Sync harian via WP-Cron (dengan proteksi snapshot cadangan lokal)
                            </label>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                <button type="submit" class="button button-primary">Simpan &amp; Sinkronkan Statistik Pegawai</button>
                                <a href="<?php echo esc_url(home_url('/statistik-pegawai/')); ?>" target="_blank" rel="noopener noreferrer" class="pa-btn-lite">Lihat Halaman ↗</a>
                            </div>
                        </form>
                    </div>
                    <?php endif; ?>

                    <?php if ($isJadwalSection) : ?>
                    <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:18px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                            <h2 style="margin:0;color:#056e4f;">
                                Auto-Sync Jadwal Sidang (SIPP Web)
                                <span class="pa-adm-tip" tabindex="0" data-tip="Menarik jadwal sidang otomatis dari URL publik SIPP Web (list_jadwal_sidang) setiap 30 menit via WP-Cron. Jika server SIPP memblokir akses hosting, satker tetap bisa memakai Push API HMAC (scripts/sipp-push-example.php) atau Input Manual (fallback) di bawah." aria-label="Info Auto-Sync SIPP Web">i</span>
                            </h2>
                            <span style="background:<?php echo esc_attr($sippBadgeBg); ?>;color:<?php echo esc_attr($sippBadgeClr); ?>;border:1px solid #cbd5e1;border-radius:999px;padding:2px 10px;font-size:11.5px;font-weight:700;"><?php echo esc_html($sippBadgeTxt); ?></span>
                        </div>

                        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px;margin-bottom:12px;font-size:12.5px;line-height:1.55;color:#334155;">
                            <div>
                                <strong>Target URL SIPP Web:</strong>
                                <?php if (!empty($sippResolved['valid'])) : ?>
                                    <a href="<?php echo esc_url((string) $sippResolved['primary_url']); ?>" target="_blank" rel="noopener noreferrer" style="word-break:break-all;"><?php echo esc_html((string) $sippResolved['primary_url']); ?> ↗</a>
                                <?php else : ?>
                                    <span style="color:#92400e;"><?php echo esc_html((string) ($sippResolved['reason'] ?: 'Belum diatur')); ?></span>
                                <?php endif; ?>
                                · <a href="<?php echo esc_url($tabBaseUrl . 'settings'); ?>">Ubah URL SIPP →</a>
                            </div>
                            <?php if (!empty($sippWebStatus['synced_at'])) : ?>
                                <div style="margin-top:4px;color:#475569;">
                                    <strong>Status Terakhir (<?php echo esc_html((string) $sippWebStatus['synced_at']); ?>):</strong>
                                    <?php echo esc_html((string) ($sippWebStatus['message'] ?? '')); ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($sippLastPush !== '') : ?>
                                <div style="margin-top:4px;color:#043927;">
                                    <strong>Push API SIPP (HMAC):</strong> terakhir diterima <?php echo esc_html($sippLastPush); ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($nextSippCron) : ?>
                                <div style="margin-top:4px;color:#64748b;">
                                    Jadwal WP-Cron berikutnya: <?php echo esc_html(wp_date('d-m-Y H:i', (int) $nextSippCron, new DateTimeZone($feedTz['tz'])) . ' ' . $feedTz['zone']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <form method="post" action="<?php echo esc_url($dataViewUrl); ?>">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="sipp_web_autosync_present" value="1">
                            <label style="display:flex;align-items:center;gap:8px;margin-bottom:12px;font-size:13px;font-weight:600;color:#0f172a;cursor:pointer;">
                                <input type="checkbox" name="sipp_web_autosync" value="1" <?php checked($sippAutoOn); ?>>
                                Aktifkan Auto-Sync berkala lewat WP-Cron (setiap 30 menit)
                            </label>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                <button type="submit" name="pa_sinova_action" value="sync_sipp_web" class="button button-primary">Sinkronkan dari SIPP Web</button>
                                <button type="submit" name="pa_sinova_action" value="save_sipp_autosync" class="button button-secondary">Simpan Jadwal Cron</button>
                                <?php echo pa_sinova_info_tip('Cukup isi URL SIPP di Identitas Satker. Tarik otomatis bergantung apakah SIPP Web satker dapat diakses langsung oleh server hosting.', 'Info SIPP Web'); ?>
                            </div>
                        </form>
                    </div>

                    <?php
                    $jadwalExcelStatus = get_option('pa_jadwal_excel_status', array());
                    if (!is_array($jadwalExcelStatus)) {
                        $jadwalExcelStatus = array();
                    }
                    $jadwalTplUrl = wp_nonce_url(admin_url('admin.php?page=pa-sinova-starter&pa_sinova_export=tpl_jadwal_xlsx'), 'pa_sinova_export_nonce');
                    ?>
                    <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #C9A227;border-radius:10px;padding:18px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                            <h2 style="margin:0;color:#043927;font-size:15.5px;">
                                Impor Jadwal Sidang (Excel .xlsx / .xls / .csv)
                                <?php echo pa_sinova_info_tip('Alternatif cepat jika SIPP lokal tidak terbuka ke internet. Unggah berkas ekspor jadwal sidang dari SIPP/Excel atau pakai template resmi.', 'Info Impor Excel Jadwal'); ?>
                            </h2>
                            <span style="background:#fef3c7;color:#92400e;border:1px solid #fde68a;border-radius:999px;padding:2px 10px;font-size:11px;font-weight:700;">Maks. 5 MB</span>
                        </div>

                        <?php if (!empty($jadwalExcelStatus['imported_at'])) : ?>
                            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 11px;margin-bottom:10px;font-size:12px;color:#334155;">
                                <strong>Impor Terakhir (<?php echo esc_html((string) $jadwalExcelStatus['imported_at']); ?>):</strong>
                                <?php echo esc_html((string) ($jadwalExcelStatus['message'] ?? '')); ?>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?php echo esc_url($dataViewUrl); ?>" enctype="multipart/form-data">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="import_jadwal_excel">
                            <table class="form-table" style="margin:0 0 10px;">
                                <tr>
                                    <th style="padding:6px 0;width:140px;">Berkas Excel / CSV</th>
                                    <td style="padding:6px 0;"><input type="file" name="jadwal_excel" accept=".xlsx,.xls,.csv" required style="max-width:100%;"></td>
                                </tr>
                                <tr>
                                    <th style="padding:6px 0;">Jam Bawaan <?php echo pa_sinova_info_tip('Dipakai otomatis apabila kolom Jam pada Excel jadwal sidang kosong.', 'Info Jam Bawaan'); ?></th>
                                    <td style="padding:6px 0;">
                                        <input type="text" name="default_jam" class="regular-text" style="max-width:170px;" value="<?php echo esc_attr('09.00 ' . $feedTz['zone']); ?>" placeholder="<?php echo esc_attr('09.00 ' . $feedTz['zone']); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <th style="padding:6px 0;">Mode Impor</th>
                                    <td style="padding:6px 0;">
                                        <select name="replace_mode" class="regular-text" style="max-width:260px;">
                                            <option value="by_date">Perbarui tanggal yang sama</option>
                                            <option value="append">Tambahkan saja</option>
                                            <option value="replace_all">Ganti seluruh jadwal</option>
                                        </select>
                                    </td>
                                </tr>
                            </table>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px;">
                                <button type="submit" class="button button-primary">Impor Jadwal Excel</button>
                                <a href="<?php echo esc_url($jadwalTplUrl); ?>" class="button button-secondary">⬇ Unduh Template Excel (.xlsx)</a>
                            </div>
                        </form>

                        <details style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 11px;">
                            <summary style="cursor:pointer;font-size:12px;font-weight:700;color:#043927;">Contoh Format Kolom Jadwal Sidang ▾</summary>
                            <div style="overflow-x:auto;margin-top:8px;">
                                <table class="widefat striped" style="font-size:11.5px;">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Jam (Opsional)</th>
                                            <th>Nomor Perkara</th>
                                            <th>Agenda Sidang</th>
                                            <th>Ruang</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><?php echo esc_html(wp_date('Y-m-d')); ?></td>
                                            <td><?php echo esc_html('09.00 ' . $feedTz['zone']); ?></td>
                                            <td>0101/Pdt.G/2026/PA.Cth</td>
                                            <td>Sidang Pertama / Mediasi</td>
                                            <td>Ruang Sidang Utama</td>
                                        </tr>
                                        <tr>
                                            <td><?php echo esc_html(wp_date('Y-m-d')); ?></td>
                                            <td><?php echo esc_html('09.30 ' . $feedTz['zone']); ?></td>
                                            <td>0042/Pdt.P/2026/PA.Cth</td>
                                            <td>Pengucapan Penetapan</td>
                                            <td>Ruang Sidang I</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    </div>
                    <?php endif; ?>

                    <?php if ($isYurisdiksiSection) : ?>
                    <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:18px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                            <h2 style="margin:0;color:#056e4f;">
                                Peta Wilayah Yurisdiksi
                                <?php echo pa_sinova_info_tip('Tempelkan tautan Google Maps, Google My Maps (untuk batas poligon wilayah hukum), tautan pendek maps.app.goo.gl, kode <iframe>, atau unggah gambar peta administrasi. Jika dikosongkan, sistem otomatis memakai URL Maps dari Identitas Satker bila tersedia.', 'Info Peta Wilayah'); ?>
                            </h2>
                            <span style="background:<?php echo esc_attr($yurMapBadgeBg); ?>;color:<?php echo esc_attr($yurMapBadgeClr); ?>;border:1px solid #cbd5e1;border-radius:999px;padding:2px 10px;font-size:11.5px;font-weight:700;"><?php echo esc_html($yurMapBadgeTxt); ?></span>
                        </div>
                        <form method="post" action="<?php echo esc_url($dataViewUrl); ?>">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="save_yurisdiksi_map">
                            <table class="form-table" style="margin:0 0 10px;">
                                <tr>
                                    <th style="padding:6px 0;width:140px;">Link / Embed Peta <?php echo pa_sinova_info_tip('Mendukung copy-paste tautan Google Maps, Google My Maps (batas poligon wilayah hukum), maps.app.goo.gl, atau tempel langsung tag <iframe> embed.' . ($yurMapUrlNow === '' && $yurFallbackMapsUrl !== '' ? ' Saat ini otomatis memakai fallback Identitas Satker: ' . $yurFallbackMapsUrl : ''), 'Info Link Peta'); ?></th>
                                    <td style="padding:6px 0;">
                                        <textarea name="yurisdiksi_map_url" rows="2" class="regular-text" style="width:100%;" placeholder="https://www.google.com/maps/d/viewer?mid=... atau tautan Google Maps / kode <iframe>"><?php echo esc_textarea($yurMapUrlNow); ?></textarea>
                                    </td>
                                </tr>
                                <tr>
                                    <th style="padding:6px 0;">Gambar Peta (Opsional)</th>
                                    <td style="padding:6px 0;">
                                        <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                            <input type="url" id="pa-yur-map-img" name="yurisdiksi_map_image_url" class="regular-text" style="flex:1;min-width:180px;" value="<?php echo esc_attr($yurMapImgNow); ?>" placeholder="Opsional: URL gambar peta administrasi (PNG/JPG)">
                                            <?php if (current_user_can('upload_files')) : ?>
                                                <button type="button" class="button pa-media-pick-btn" data-target="pa-yur-map-img" data-library-type="image">Pilih / Upload Peta</button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <th style="padding:6px 0;">Judul &amp; Tinggi</th>
                                    <td style="padding:6px 0;">
                                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                            <input type="text" name="yurisdiksi_map_title" class="regular-text" style="flex:1;min-width:180px;" value="<?php echo esc_attr($yurMapTitleNow); ?>" placeholder="Peta Wilayah Hukum Satker (opsional)">
                                            <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;color:#475569;">
                                                Tinggi:
                                                <input type="number" name="yurisdiksi_map_height" min="280" max="680" value="<?php echo esc_attr((string) $yurMapHeightNow); ?>" style="width:76px;"> px
                                            </label>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                <button type="submit" class="button button-primary">Simpan Peta Wilayah</button>
                                <?php
                                $yurPreviewMap = ($yurMapUrlNow !== '' && function_exists('pa_sinova_parse_map_embed'))
                                    ? pa_sinova_parse_map_embed($yurMapUrlNow, (string) ($cfg['yurisdiksi_map_resolved'] ?? ''), (string) ($cfg['satker_name'] ?? ''))
                                    : array();
                                if (!empty($yurPreviewMap['open_url'])) :
                                ?>
                                    <a href="<?php echo esc_url((string) $yurPreviewMap['open_url']); ?>" target="_blank" rel="noopener noreferrer" class="button button-secondary">Buka Peta ↗</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                    <?php endif; ?>

                    <?php if ($isStatistikSection) :
                        $stSrcModeNow    = sanitize_key((string) ($cfg['statistik_source_mode'] ?? 'auto'));
                        if (!in_array($stSrcModeNow, array('auto', 'sipp_web', 'excel_manual', 'iframe'), true)) {
                            $stSrcModeNow = 'auto';
                        }
                        $stIframeUrlNow  = (string) ($cfg['statistik_iframe_url'] ?? '');
                        $stSippAutoOn    = (($cfg['statistik_sipp_autosync'] ?? '1') !== '0');
                        $stSippStatus    = function_exists('pa_portal_get_sipp_statistik_status') ? pa_portal_get_sipp_statistik_status() : array();
                        $stSippCode      = (string) ($stSippStatus['status'] ?? '');
                        $stBadgeBg       = ($stSippCode === 'ok') ? '#ecfdf5' : (($stSippCode === 'error') ? '#fef2f2' : '#f1f5f9');
                        $stBadgeClr      = ($stSippCode === 'ok') ? '#065f46' : (($stSippCode === 'error') ? '#991b1b' : '#475569');
                        $stBadgeTxt      = ($stSippCode === 'ok')
                            ? ('SIPP: ' . (int) ($stSippStatus['count'] ?? 0) . ' bulan')
                            : ($stSippAutoOn ? 'Auto-Sync Harian Aktif' : 'Manual / Excel');
                    ?>
                    <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #043927;border-radius:10px;padding:18px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                            <h2 style="margin:0;color:#056e4f;font-size:15.5px;">
                                Sumber Data Statistik Perkara
                                <?php echo pa_sinova_info_tip('Bebas pilih sumber Statistik Perkara: Otomatis (prioritas Excel/Manual lalu Live SIPP Web satker /statistik_perkara), Live SIPP Web langsung, Excel LIPA 1/Manual saja, atau Embed Iframe HTTPS. Hasil tarikan SIPP Web disimpan di database cache sehingga grafik tetap tampil cepat meski SIPP sedang lambat.', 'Info Sumber Statistik'); ?>
                            </h2>
                            <span style="background:<?php echo esc_attr($stBadgeBg); ?>;color:<?php echo esc_attr($stBadgeClr); ?>;border:1px solid #cbd5e1;border-radius:999px;padding:2px 10px;font-size:11.5px;font-weight:700;"><?php echo esc_html($stBadgeTxt); ?></span>
                        </div>
                        <?php if (!empty($stSippStatus['synced_at'])) : ?>
                            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 11px;margin-bottom:10px;font-size:12px;color:#334155;">
                                <strong>Sinkron SIPP Web (<?php echo esc_html((string) $stSippStatus['synced_at']); ?>):</strong>
                                <?php echo esc_html((string) ($stSippStatus['message'] ?? '')); ?>
                            </div>
                        <?php endif; ?>
                        <form method="post" action="<?php echo esc_url($dataViewUrl); ?>">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="save_statistik_source_settings">
                            <table class="form-table" style="margin:0 0 10px;">
                                <tr>
                                    <th style="padding:6px 0;width:155px;">Mode Sumber Aktif</th>
                                    <td style="padding:6px 0;">
                                        <select name="statistik_source_mode" class="regular-text" style="width:100%;">
                                            <option value="auto" <?php selected($stSrcModeNow, 'auto'); ?>>Otomatis — Excel/Manual lalu Live SIPP Web (Disarankan)</option>
                                            <option value="sipp_web" <?php selected($stSrcModeNow, 'sipp_web'); ?>>Live SIPP Web Satker (/statistik_perkara)</option>
                                            <option value="excel_manual" <?php selected($stSrcModeNow, 'excel_manual'); ?>>Excel LIPA 1 / Rekap &amp; Input Manual Saja</option>
                                            <option value="iframe" <?php selected($stSrcModeNow, 'iframe'); ?>>Embed Iframe Eksternal (HTTPS)</option>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <th style="padding:6px 0;">URL Iframe (Opsional) <?php echo pa_sinova_info_tip('Khusus bila Mode Sumber disetel ke Embed Iframe Eksternal (wajib HTTPS dan diizinkan X-Frame-Options/CSP server tujuan).', 'Info URL Iframe'); ?></th>
                                    <td style="padding:6px 0;">
                                        <input type="url" name="statistik_iframe_url" class="regular-text" style="width:100%;" value="<?php echo esc_attr($stIframeUrlNow); ?>" placeholder="https://contoh.go.id/statistik-embed">
                                    </td>
                                </tr>
                            </table>
                            <label style="display:flex;align-items:center;gap:8px;margin-bottom:10px;font-size:12.5px;font-weight:600;color:#0f172a;cursor:pointer;">
                                <input type="checkbox" name="statistik_sipp_autosync" value="1" <?php checked($stSippAutoOn); ?>>
                                Aktifkan Auto-Sync harian statistik perkara dari SIPP Web via WP-Cron
                            </label>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                <button type="submit" class="button button-secondary">Simpan Sumber</button>
                                <button type="submit" name="trigger_sync_sipp_statistik" value="1" class="button button-primary">Simpan &amp; Tarik Live SIPP Sekarang</button>
                            </div>
                        </form>
                    </div>

                    <?php
                        $statExcelStatus = get_option('pa_statistik_excel_status', array());
                        if (!is_array($statExcelStatus)) {
                            $statExcelStatus = array();
                        }
                        $lipaTplUrl = wp_nonce_url(admin_url('admin.php?page=pa-sinova-starter&pa_sinova_export=tpl_lipa_xls'), 'pa_sinova_export_nonce');
                        $statTplUrl = wp_nonce_url(admin_url('admin.php?page=pa-sinova-starter&pa_sinova_export=tpl_statistik_xlsx'), 'pa_sinova_export_nonce');
                    ?>
                    <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:18px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                            <h2 style="margin:0;color:#056e4f;font-size:15.5px;">
                                Impor Statistik Perkara / LIPA 1 (Excel .xls / .xlsx / .csv)
                                <?php echo pa_sinova_info_tip('Unggah langsung berkas Cetak Excel Laporan Keadaan Perkara (LIPA 1) dari SIPP tanpa ubah format, atau pakai Template Rekap Bulanan (.xlsx / .csv). Untuk menayangkan tabel rincian Daftar Perkara di Beranda dari berkas yang sama, buka tab Daftar Perkara (LIPA 1).', 'Info Impor LIPA 1'); ?>
                            </h2>
                            <a href="<?php echo esc_url($tabBaseUrl . 'data&rec_type=perkara'); ?>" class="pa-btn-lite">Daftar Perkara (LIPA 1) ↗</a>
                        </div>

                        <?php if (!empty($statExcelStatus['imported_at'])) : ?>
                            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 11px;margin-bottom:10px;font-size:12px;color:#334155;">
                                <strong>Impor Terakhir (<?php echo esc_html((string) $statExcelStatus['imported_at']); ?>):</strong>
                                <?php echo esc_html((string) ($statExcelStatus['message'] ?? '')); ?>
                                <?php if (!empty($statExcelStatus['summary'])) : ?>
                                    <div style="margin-top:3px;color:#475569;"><?php echo esc_html((string) $statExcelStatus['summary']); ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?php echo esc_url($dataViewUrl); ?>" enctype="multipart/form-data">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="import_statistik_excel">
                            <table class="form-table" style="margin:0 0 10px;">
                                <tr>
                                    <th style="padding:6px 0;width:140px;">Berkas LIPA 1 / Rekap</th>
                                    <td style="padding:6px 0;"><input type="file" name="statistik_excel" accept=".xls,.xlsx,.csv" required style="max-width:100%;"></td>
                                </tr>
                                <tr>
                                    <th style="padding:6px 0;">Periode &amp; Tahun (Opsional)</th>
                                    <td style="padding:6px 0;">
                                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                            <input type="text" name="override_period" class="regular-text" style="flex:1;min-width:180px;" placeholder="Otomatis dari Excel (mis. Januari 2026)">
                                            <input type="number" name="override_year" min="1990" max="2099" style="width:92px;" placeholder="<?php echo esc_attr(wp_date('Y')); ?>" aria-label="Tahun Opsional">
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <th style="padding:6px 0;">Deduplikasi Periode</th>
                                    <td style="padding:6px 0;">
                                        <label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;color:#0f172a;cursor:pointer;">
                                            <input type="checkbox" name="update_same_period" value="1" checked>
                                            Perbarui periode yang sama jika sudah ada
                                        </label>
                                    </td>
                                </tr>
                            </table>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px;">
                                <button type="submit" class="button button-primary">Impor Excel Statistik / LIPA 1</button>
                                <a href="<?php echo esc_url($lipaTplUrl); ?>" class="button button-secondary">⬇ Unduh Contoh LIPA 1 (.xls)</a>
                                <a href="<?php echo esc_url($statTplUrl); ?>" class="button button-secondary">⬇ Unduh Template Rekap (.xlsx)</a>
                            </div>
                        </form>

                        <details style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 11px;">
                            <summary style="cursor:pointer;font-size:12px;font-weight:700;color:#043927;">Contoh Format Dummy (LIPA 1 SIPP &amp; Rekap Bulanan) ▾</summary>
                            <div style="margin-top:8px;display:flex;flex-direction:column;gap:10px;">
                                <div>
                                    <strong style="font-size:11.5px;color:#056e4f;display:block;margin-bottom:4px;">1. Format Ekspor Cetak Excel LIPA 1 SIPP (.xls)</strong>
                                    <div style="overflow-x:auto;">
                                        <table class="widefat striped" style="font-size:11px;">
                                            <thead>
                                                <tr><th>No.</th><th>Nomor Perkara</th><th>Kode Perkara</th><th>Tgl Penerimaan</th><th>Tgl Diputus</th><th>Jenis Putusan</th></tr>
                                            </thead>
                                            <tbody>
                                                <tr><td>1</td><td>412/Pdt.G/<?php echo esc_html((string) ((int) wp_date('Y') - 1)); ?>/PA.Cth</td><td>Cerai Gugat</td><td>12/12/<?php echo esc_html((string) ((int) wp_date('Y') - 1)); ?></td><td>14/01/<?php echo esc_html(wp_date('Y')); ?></td><td>Dikabulkan</td></tr>
                                                <tr><td>2</td><td>10/Pdt.G/<?php echo esc_html(wp_date('Y')); ?>/PA.Cth</td><td>Cerai Gugat</td><td>05/01/<?php echo esc_html(wp_date('Y')); ?></td><td>28/01/<?php echo esc_html(wp_date('Y')); ?></td><td>Dikabulkan</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div>
                                    <strong style="font-size:11.5px;color:#043927;display:block;margin-bottom:4px;">2. Format Rekap Bulanan (.xlsx / .csv)</strong>
                                    <div style="overflow-x:auto;">
                                        <table class="widefat striped" style="font-size:11px;">
                                            <thead>
                                                <tr><th>Periode</th><th>Tahun</th><th>Sisa Lalu</th><th>Diterima</th><th>Diputus</th><th>Sisa</th><th>Keterangan</th></tr>
                                            </thead>
                                            <tbody>
                                                <tr><td>Januari <?php echo esc_html(wp_date('Y')); ?></td><td><?php echo esc_html(wp_date('Y')); ?></td><td>40</td><td>141</td><td>51</td><td>130</td><td>Rekap Januari</td></tr>
                                                <tr><td>Februari <?php echo esc_html(wp_date('Y')); ?></td><td><?php echo esc_html(wp_date('Y')); ?></td><td>130</td><td>118</td><td>126</td><td>122</td><td>Rekap Februari</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </details>
                    </div>
                    <?php endif; ?>

                    <?php if ($isJadwalSection) : ?>
                    <details style="background:#fff;border:1px solid #cbd5e1;border-top:3px solid <?php echo $isEditingRec ? '#056e4f' : '#94a3b8'; ?>;border-radius:10px;padding:14px 18px;" <?php echo $isEditingRec ? 'open' : ''; ?>>
                        <summary style="cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                            <div>
                                <strong style="color:#0f172a;font-size:14.5px;"><?php echo $isEditingRec ? 'Edit Entri Manual Jadwal Sidang' : 'Input Manual Jadwal Sidang (Cadangan)'; ?> <?php echo pa_sinova_info_tip('Khusus fallback jika Auto-Sync SIPP Web atau Push SIPP tidak tersedia/terblokir. Bila jadwal sudah sinkron otomatis, bagian ini tidak perlu diisi.', 'Info Fallback'); ?></strong>
                            </div>
                            <span style="background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;border-radius:999px;padding:2px 9px;font-size:11px;font-weight:700;"><?php echo $isEditingRec ? ('Edit #' . esc_html((string) $editRec['id'])) : 'Opsional ▾'; ?></span>
                        </summary>
                        <div style="margin-top:14px;padding-top:12px;border-top:1px solid #e2e8f0;">
                    <?php else : ?>
                    <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid <?php echo $isEditingRec ? '#056e4f' : '#C9A227'; ?>;border-radius:10px;padding:18px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                            <h2 style="margin:0;color:#056e4f;">
                                <?php echo $isPegawaiSection ? ($isEditingRec ? 'Edit Profil Pegawai (Manual)' : 'Input Manual Pejabat & Pegawai') : ($isEditingRec ? 'Edit Entri' : 'Tambah Entri'); ?>
                                <span class="pa-adm-tip" tabindex="0" data-tip="Entri langsung tampil di halaman terkait dan blok Beranda 12 kolom. Untuk sinkronisasi SIPP/SIMTEPA otomatis gunakan panel sinkronisasi di atas atau endpoint Push API HMAC-SHA256." aria-label="Info entri">i</span>
                            </h2>
                            <?php if ($isEditingRec) : ?>
                                <span style="background:#ecfdf5;color:#056e4f;border:1px solid #86efac;border-radius:999px;padding:2px 10px;font-size:11.5px;font-weight:700;">Edit #<?php echo esc_html((string) $editRec['id']); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($isEditingRec) : ?>
                        <div class="pa-rec-edit-banner">
                            <div>
                                <strong>Sedang mengedit entri #<?php echo esc_html((string) $editRec['id']); ?>:</strong> <?php echo esc_html((string) $editRec['title']); ?>
                                <?php echo pa_sinova_info_tip('Menyimpan di mode ini akan memperbarui entri tersebut. Klik tombol di samping jika ingin menambah entri baru tanpa menimpa data ini.', 'Info Mode Edit'); ?>
                            </div>
                            <a href="<?php echo esc_url($dataViewUrl); ?>" class="button button-secondary button-small">＋ Batal &amp; Buat Entri Baru</a>
                        </div>
                    <?php endif; ?>
                    <?php if ($isYurisdiksiSection && !$isEditingRec) : ?>
                        <div style="background:#f4faf7;border:1px solid #cce3d6;border-left:4px solid #056e4f;border-radius:8px;padding:9px 12px;margin-bottom:12px;font-size:12.5px;line-height:1.5;color:#1e3a2f;">
                            <strong>Tips Pengelompokan Otomatis:</strong> Anda bebas menginput 1 baris per kelurahan maupun beberapa kelurahan dipisah koma. Baris dengan <strong>Nama Kecamatan yang sama</strong> akan otomatis digabung rapi di halaman publik (layaknya sel gabungan/<em>merge cell</em> Excel).
                        </div>
                    <?php endif; ?>
                    <form method="post" action="<?php echo esc_url($dataViewUrl); ?>">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="<?php echo $isEditingRec ? 'update_record' : 'add_record'; ?>">
                        <?php if ($isEditingRec) : ?>
                            <input type="hidden" name="edit_rec_id" value="<?php echo esc_attr((string) $editRec['id']); ?>">
                        <?php endif; ?>
                        <table class="form-table" style="margin-top:0;">
                            <tr><th>Jenis</th><td>
                                <select name="rec_type" id="pa-rec-type-sel" class="regular-text">
                                    <?php foreach ($recTypes as $rk => $rl) : ?>
                                        <option value="<?php echo esc_attr($rk); ?>" <?php selected($formRecType, $rk); ?>><?php echo esc_html($rl); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td></tr>
                            <tr><th id="pa-lbl-title">Judul / Nama</th><td>
                                <input type="text" id="pa-rec-title-inp" name="rec_title" class="regular-text" required maxlength="220" aria-labelledby="pa-lbl-title" <?php echo $formRecType === 'yurisdiksi' ? 'list="pa-yur-kec-list"' : ''; ?> value="<?php echo esc_attr($formRecTitle); ?>">
                                <datalist id="pa-yur-kec-list">
                                    <?php foreach ($yurUniqueKec as $ykLabel) : ?>
                                        <option value="<?php echo esc_attr($ykLabel); ?>"></option>
                                    <?php endforeach; ?>
                                </datalist>
                            </td></tr>
                            <tr><th id="pa-lbl-sub">Subjudul / Jabatan</th><td>
                                <input type="text" id="pa-rec-sub-inp" name="rec_subtitle" class="regular-text" maxlength="220" aria-labelledby="pa-lbl-sub" list="pa-ghaib-sub-list" value="<?php echo esc_attr($formRecSub); ?>">
                                <datalist id="pa-ghaib-sub-list">
                                    <option value="Pihak Tergugat (Alamat Tidak Diketahui)"></option>
                                    <option value="Pihak Termohon (Alamat Tidak Diketahui)"></option>
                                    <option value="Turut Tergugat (Alamat Tidak Diketahui)"></option>
                                </datalist>
                            </td></tr>
                            <tr><th id="pa-lbl-cat">Kategori / Ruang</th><td>
                                <input type="text" id="pa-rec-cat-inp" name="rec_category" class="regular-text" maxlength="80" aria-labelledby="pa-lbl-cat" list="<?php echo esc_attr($formRecType === 'ghaib' ? 'pa-ghaib-cat-list' : ($formRecType === 'yurisdiksi' ? 'pa-yur-rad-list' : 'pa-peg-groups-list')); ?>" value="<?php echo esc_attr($formRecCat); ?>" placeholder="<?php echo $formRecType === 'pegawai' ? 'Pimpinan / Hakim / Kepaniteraan / Kesekretariatan / Fungsional / Pelaksana / PPNPN' : ($formRecType === 'ghaib' ? 'Sidang I · Pasal 27 PP 9/1975' : ($formRecType === 'yurisdiksi' ? 'Radius I / Radius II / Radius III' : '')); ?>">
                                <datalist id="pa-peg-groups-list">
                                    <option value="Pimpinan"></option>
                                    <option value="Hakim"></option>
                                    <option value="Kepaniteraan"></option>
                                    <option value="Kesekretariatan"></option>
                                    <option value="Fungsional"></option>
                                    <option value="Pelaksana"></option>
                                    <option value="PPNPN"></option>
                                </datalist>
                                <datalist id="pa-ghaib-cat-list">
                                    <option value="Panggilan Sidang I · Pasal 27 PP 9/1975"></option>
                                    <option value="Panggilan Sidang II · Pasal 27 PP 9/1975"></option>
                                    <option value="Pemberitahuan Isi Putusan (PBT)"></option>
                                </datalist>
                                <datalist id="pa-yur-rad-list">
                                    <option value="Radius I"></option>
                                    <option value="Radius II"></option>
                                    <option value="Radius III"></option>
                                    <option value="Radius Khusus"></option>
                                </datalist>
                            </td></tr>
                            <tr><th id="pa-lbl-m1">Meta 1</th><td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                    <input type="text" id="pa-rec-meta-1" name="rec_meta_1" class="regular-text" style="flex:1;min-width:190px;" aria-labelledby="pa-lbl-m1" value="<?php echo esc_attr($formRecM1); ?>">
                                    <span id="pa-rec-m1-img-picker" class="pa-rec-inline-tools"<?php echo !in_array($formRecType, array('ucapan', 'slider'), true) ? ' hidden' : ''; ?>>
                                        <?php if (current_user_can('upload_files')) : ?>
                                            <button type="button" class="button pa-btn-lite pa-media-pick-btn" data-target="pa-rec-meta-1" data-library-type="image">🖼 Pilih Gambar</button>
                                        <?php endif; ?>
                                        <span><?php echo pa_sinova_info_tip('Opsional. Pilih foto, poster, atau gambar slide dari Media WordPress (PNG/JPG/WebP) atau tempel URL HTTPS langsung.', 'Info Gambar / Poster'); ?></span>
                                    </span>
                                </div>
                            </td></tr>
                            <tr><th id="pa-lbl-m2">Meta 2</th><td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                    <input type="text" id="pa-rec-meta-2" name="rec_meta_2" class="regular-text" style="flex:1;min-width:190px;" aria-labelledby="pa-lbl-m2" value="<?php echo esc_attr($formRecM2); ?>" placeholder="<?php echo $formRecType === 'ghaib' ? 'https://drive.google.com/... atau klik Pilih / Unggah PDF' : ($formRecType === 'ucapan' ? 'Contoh: Keluarga Besar Pengadilan Agama' : ''); ?>">
                                    <span id="pa-ghaib-attachment" class="pa-rec-inline-tools"<?php echo $formRecType !== 'ghaib' ? ' hidden' : ''; ?>>
                                        <?php if (current_user_can('upload_files')) : ?>
                                            <button type="button" class="button pa-btn-lite pa-media-pick-btn" data-target="pa-rec-meta-2" data-library-type="application/pdf">📄 Pilih PDF</button>
                                        <?php endif; ?>
                                        <button type="button" class="button pa-btn-lite" id="pa-ghaib-test-url" title="Buka tautan relaas di tab baru">👁 Cek Link</button>
                                        <span id="pa-ghaib-attach-note"<?php echo $formRecType !== 'ghaib' ? ' hidden' : ''; ?>><?php echo pa_sinova_info_tip('Opsional. Unggah PDF relaas langsung ke Media WordPress atau tempel tautan Google Drive (pastikan akses "Siapa saja yang memiliki link").', 'Info Lampiran Ghaib'); ?></span>
                                    </span>
                                    <span id="pa-rec-img-picker" class="pa-rec-inline-tools"<?php echo !in_array($formRecType, array('inovasi', 'video'), true) ? ' hidden' : ''; ?>>
                                        <?php if (current_user_can('upload_files')) : ?>
                                            <button type="button" class="button pa-btn-lite pa-media-pick-btn" data-target="pa-rec-meta-2" data-library-type="image">🖼 Pilih Gambar</button>
                                        <?php endif; ?>
                                        <span><?php echo pa_sinova_info_tip('Opsional. Pilih gambar/ikon dari Media WordPress (PNG/SVG/WebP/JPG). Kosongkan untuk menampilkan ikon bintang standar.', 'Info Gambar / Ikon'); ?></span>
                                    </span>
                                </div>
                            </td></tr>
                            <tr><th id="pa-lbl-m3">Meta 3</th><td><input type="text" name="rec_meta_3" class="regular-text" value="<?php echo esc_attr($formRecM3); ?>"></td></tr>
                            <tr class="pa-peg-extra" <?php echo $formRecType !== 'pegawai' ? 'style="display:none;"' : ''; ?>><th>Foto Pegawai</th><td>
                                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                    <input type="url" id="pa-rec-peg-photo" name="rec_meta_4" class="regular-text" style="flex:1;min-width:180px;" value="<?php echo esc_attr($formRecM4); ?>" placeholder="Kosongkan untuk monogram inisial">
                                    <button type="button" class="button pa-media-pick-btn" data-target="pa-rec-peg-photo">Pilih / Upload Foto</button>
                                </div>
                            </td></tr>
                            <tr class="pa-peg-extra" <?php echo $formRecType !== 'pegawai' ? 'style="display:none;"' : ''; ?>><th>TMT / Pangkat</th><td><input type="text" name="rec_meta_5" class="regular-text" value="<?php echo esc_attr($formRecM5); ?>" placeholder="01-04-2024"></td></tr>
                            <tr class="pa-peg-extra" <?php echo $formRecType !== 'pegawai' ? 'style="display:none;"' : ''; ?>><th>Riwayat Pendidikan</th><td><textarea name="rec_meta_6" rows="2" class="regular-text" placeholder="S1 Syariah (2005); S2 Ilmu Hukum (2012)"><?php echo esc_textarea($formRecM6); ?></textarea></td></tr>
                            <tr class="pa-peg-extra" <?php echo $formRecType !== 'pegawai' ? 'style="display:none;"' : ''; ?>><th>Riwayat Jabatan / Diklat</th><td><textarea name="rec_meta_7" rows="2" class="regular-text" placeholder="Hakim PA A (2018); Wakil Ketua PA B (2023)"><?php echo esc_textarea($formRecM7); ?></textarea></td></tr>
                            <tr class="pa-stat-extra" <?php echo $formRecType !== 'statistik' ? 'style="display:none;"' : ''; ?>><th>Perkara E-Court (Opsional) <?php echo pa_sinova_info_tip('Jumlah perkara masuk lewat e-Court pada bulan terkait untuk ditampilkan di grafik & rasio e-Court.', 'Info Perkara E-Court'); ?></th><td><input type="number" min="0" name="rec_meta_4_ecourt" class="regular-text" value="<?php echo esc_attr(($recordFormFailed && $formRecType === 'statistik') ? sanitize_text_field(wp_unslash((string) ($_POST['rec_meta_4_ecourt'] ?? ''))) : ($formRecType === 'statistik' ? $formRecM4 : '')); ?>" placeholder="0"></td></tr>
                            <tr><th id="pa-lbl-date"><?php echo $formRecType === 'ghaib' ? 'Tanggal Sidang' : 'Tanggal'; ?></th><td><input type="date" name="rec_date" value="<?php echo esc_attr($formRecDate); ?>"></td></tr>
                            <tr><th>Urutan <?php echo pa_sinova_info_tip('Setiap data disimpan dengan ID unik sehingga angka urutan yang sama TIDAK akan menimpa data sebelumnya. Nomor otomatis naik +10 untuk entri baru.', 'Info Urutan'); ?></th><td><input type="number" id="pa-rec-sort-order" name="rec_sort_order" data-editing="<?php echo $isEditingRec ? '1' : '0'; ?>" value="<?php echo esc_attr((string) $formRecOrder); ?>" style="width:90px;"></td></tr>
                        </table>
                        <p style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                            <button type="submit" class="button button-primary"><?php echo $isEditingRec ? 'Simpan Perubahan' : 'Simpan'; ?></button>
                            <?php if ($isEditingRec) : ?>
                                <a href="<?php echo esc_url($dataViewUrl); ?>" class="button">Batal Edit</a>
                            <?php endif; ?>
                        </p>
                    </form>
                    <script>
                        (function(){
                            var sel = document.getElementById('pa-rec-type-sel');
                            if (!sel) return;
                            var tzLabel = '<?php echo esc_js($feedTz['zone']); ?>';
                            var nextOrderMap = <?php echo wp_json_encode($nextOrderByType); ?>;
                            var recEditing = <?php echo $isEditingRec ? 'true' : 'false'; ?>;
                            var sortInp = document.getElementById('pa-rec-sort-order');
                            var map = {
                                jadwal:     ['Nomor Perkara', 'Agenda Sidang', 'Ruang Sidang', 'Jam (' + tzLabel + ')', 'Catatan', 'Opsional'],
                                putusan:    ['Nomor Perkara / Judul Putusan', 'Amar / Ringkasan Putusan', 'Jenis Perkara', 'URL Salinan PDF / Putusan3 (HTTPS)', 'Majelis Hakim (Opsional)', 'Status Hukum (BHT / Kasasi)'],
                                pegawai:    ['Nama Lengkap', 'Jabatan', 'Kelompok (Pimpinan/Hakim/dll)', 'NIP', 'Pangkat / Golongan', 'Pendidikan Terakhir'],
                                ghaib:      ['Nomor Perkara', 'Status Pihak', 'Keterangan Singkat', 'Nama Pihak Dipanggil', 'Tautan Relaas', ''],
                                statistik:  ['Periode (Bulan Tahun)', 'Keterangan', 'Tahun', 'Jumlah Diterima', 'Jumlah Diputus', 'Jumlah Sisa'],
                                inovasi:    ['Nama Aplikasi / Inovasi', 'Deskripsi Singkat Manfaat', 'Kategori (PTSP / Antrean / dll)', 'URL Aplikasi / Layanan (HTTPS)', 'URL Ikon / Gambar (Opsional)', 'Label Badge (mis. Unggulan)'],
                                slider:     ['Judul Slide', 'Subjudul Singkat', 'Label Atas (Kicker)', 'URL Gambar Slide (HTTPS)', 'URL Tombol (Opsional)', 'Label Tombol'],
                                video:      ['Judul Video', 'Deskripsi Singkat', 'Kategori Video', 'URL YouTube / Drive (HTTPS)', 'URL Thumbnail (Opsional)', 'Durasi (mis. 03:45)'],
                                ucapan:     ['Judul Ucapan / Nama', 'Pesan Singkat', 'Ucapan Selamat / Belasungkawa', 'URL Foto / Poster (Opsional)', 'Pengirim', 'Label Badge'],
                                yurisdiksi: ['Nama Kecamatan', 'Keterangan Wilayah', 'Radius (mis. Radius I)', 'Daftar Desa / Kelurahan', 'Jarak (± km)', 'Keterangan Biaya']
                            };
                            function syncLabels(fromChange) {
                                var cfg = map[sel.value] || map.jadwal;
                                var ids = ['pa-lbl-title','pa-lbl-sub','pa-lbl-cat','pa-lbl-m1','pa-lbl-m2','pa-lbl-m3'];
                                ids.forEach(function(id, i){ var el = document.getElementById(id); if (el) el.textContent = cfg[i]; });
                                document.querySelectorAll('.pa-peg-extra').forEach(function(tr){ tr.style.display = (sel.value === 'pegawai') ? '' : 'none'; });
                                document.querySelectorAll('.pa-stat-extra').forEach(function(tr){ tr.style.display = (sel.value === 'statistik') ? '' : 'none'; });
                                var isGh = sel.value === 'ghaib';
                                var ghBox = document.getElementById('pa-ghaib-attachment');
                                if (ghBox) ghBox.hidden = !isGh;
                                var ghNote = document.getElementById('pa-ghaib-attach-note');
                                if (ghNote) ghNote.hidden = !isGh;
                                var imgPick = document.getElementById('pa-rec-img-picker');
                                if (imgPick) imgPick.hidden = !(sel.value === 'inovasi' || sel.value === 'video');
                                var m1ImgPick = document.getElementById('pa-rec-m1-img-picker');
                                if (m1ImgPick) m1ImgPick.hidden = !(sel.value === 'ucapan' || sel.value === 'slider');
                                var m2Inp = document.getElementById('pa-rec-meta-2');
                                if (m2Inp) m2Inp.placeholder = isGh ? 'https://drive.google.com/... atau klik Pilih / Unggah PDF' : (sel.value === 'ucapan' ? 'Contoh: Keluarga Besar Pengadilan Agama' : '');
                                var lblDate = document.getElementById('pa-lbl-date');
                                if (lblDate) lblDate.textContent = isGh ? 'Tanggal Sidang' : 'Tanggal';
                                var catInp = document.getElementById('pa-rec-cat-inp');
                                if (catInp) catInp.setAttribute('list', isGh ? 'pa-ghaib-cat-list' : (sel.value === 'yurisdiksi' ? 'pa-yur-rad-list' : 'pa-peg-groups-list'));
                                var titleInp = document.getElementById('pa-rec-title-inp');
                                if (titleInp) {
                                    if (sel.value === 'yurisdiksi') titleInp.setAttribute('list', 'pa-yur-kec-list');
                                    else titleInp.removeAttribute('list');
                                }
                                document.getElementById('pa-lbl-m3').parentElement.hidden = isGh;
                                if (fromChange && !recEditing && sortInp) {
                                    sortInp.value = (nextOrderMap && nextOrderMap[sel.value]) ? nextOrderMap[sel.value] : 10;
                                }
                            }
                            var testGhBtn = document.getElementById('pa-ghaib-test-url');
                            if (testGhBtn) {
                                testGhBtn.addEventListener('click', function(){
                                    var v = (document.getElementById('pa-rec-meta-2').value || '').trim();
                                    if (!v) { alert('Isi tautan Google Drive atau pilih PDF terlebih dahulu.'); return; }
                                    if (!/^https?:\/\//i.test(v)) v = 'https://' + v;
                                    window.open(v, '_blank', 'noopener,noreferrer');
                                });
                            }
                            sel.addEventListener('change', function(){ syncLabels(true); });
                            syncLabels(false);
                        })();
                    </script>
                    <?php if ($isJadwalSection) : ?>
                        </div>
                    </details>
                    <?php else : ?>
                    </div>
                    <?php endif; ?>
                </div>

                <div style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:18px;min-width:0;max-width:100%;">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                        <h2 style="margin:0;color:#056e4f;">Daftar Entri Terpublikasi (<?php echo count((array) $recRows); ?>)</h2>
                        <div class="pa-filter-pills">
                            <a href="<?php echo esc_url($tabBaseUrl . 'data&rec_type=all'); ?>" class="button button-small <?php echo $filterRecType === 'all' ? 'button-primary' : ''; ?>">Semua</a>
                            <a href="<?php echo esc_url($tabBaseUrl . 'data&rec_type=perkara'); ?>" class="button button-small">Daftar Perkara (LIPA 1)</a>
                            <?php foreach ($recTypes as $rk => $rl) : ?>
                                <a href="<?php echo esc_url($tabBaseUrl . 'data&rec_type=' . $rk); ?>" class="button button-small <?php echo $filterRecType === $rk ? 'button-primary' : ''; ?>"><?php echo esc_html(ucfirst($rk)); ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <form method="post" id="pa-bulk-rec-form" action="<?php echo esc_url($dataViewUrl); ?>">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="bulk_delete_records">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;padding:8px 10px;background:#fef2f2;border:1px solid #fecaca;border-radius:6px;">
                            <div style="display:flex;align-items:center;gap:12px;">
                                <label style="font-weight:600;cursor:pointer;">
                                    <input type="checkbox" id="pa-rec-check-all"> Pilih Semua
                                </label>
                                <span id="pa-rec-sel-info" style="font-size:12.5px;color:#475569;">0 item dipilih</span>
                            </div>
                            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                <button type="button" id="pa-del-sample-rec-btn" class="button" style="color:#92400e;border-color:#fcd34d;background:#fffbeb;" title="Hapus cepat 12 entri contoh bawaan (Ahmad Contoh / PA.Cth)">Hapus Data Contoh</button>
                                <button type="submit" id="pa-bulk-rec-del-btn" class="button" style="color:#b91c1c;border-color:#fca5a5;" disabled>Hapus Terpilih (0)</button>
                            </div>
                        </div>
                        <div class="pa-table-responsive" style="margin-top:8px;">
                        <table class="widefat striped">
                            <thead>
                                <tr>
                                    <th style="width:28px;"><input type="checkbox" id="pa-rec-th-check-all" aria-label="Pilih semua entri data operasional"></th>
                                    <th>Tipe</th>
                                    <th>Judul / Entitas</th>
                                    <th>Tanggal</th>
                                    <th style="width:130px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recRows)) : ?>
                                    <tr><td colspan="5">Belum ada data operasional. Tambahkan melalui formulir di samping.</td></tr>
                                <?php else : foreach ($recRows as $rr) :
                                    $recRowId    = (int) ($rr['id'] ?? 0);
                                    $recIsEdit   = ($isEditingRec && (int) $editRec['id'] === $recRowId);
                                    $recEditUrl  = add_query_arg('edit_rec', $recRowId, $dataViewUrl);
                                    $rrMeta      = !empty($rr['meta_json']) ? json_decode((string) $rr['meta_json'], true) : array();
                                    $rrSrcTag    = '';
                                    if (($rr['record_type'] ?? '') === 'jadwal') {
                                        $srcKey = is_array($rrMeta) ? (string) ($rrMeta['source'] ?? '') : '';
                                        if ($srcKey === 'sipp_web') {
                                            $rrSrcTag = '<span style="display:inline-block;margin-left:6px;padding:1px 6px;border-radius:999px;background:#e0f2fe;color:#0369a1;font-size:10.5px;font-weight:700;">SIPP Web</span>';
                                        } elseif ($srcKey === 'sipp_push') {
                                            $rrSrcTag = '<span style="display:inline-block;margin-left:6px;padding:1px 6px;border-radius:999px;background:#ecfdf5;color:#043927;font-size:10.5px;font-weight:700;">Push SIPP</span>';
                                        } elseif ($srcKey === 'excel_import') {
                                            $rrSrcTag = '<span style="display:inline-block;margin-left:6px;padding:1px 6px;border-radius:999px;background:#fef3c7;color:#92400e;font-size:10.5px;font-weight:700;">Excel</span>';
                                        } else {
                                            $rrSrcTag = '<span style="display:inline-block;margin-left:6px;padding:1px 6px;border-radius:999px;background:#f1f5f9;color:#475569;font-size:10.5px;font-weight:600;">Manual</span>';
                                        }
                                    } elseif (($rr['record_type'] ?? '') === 'statistik') {
                                        $srcKey = is_array($rrMeta) ? (string) ($rrMeta['source'] ?? '') : '';
                                        if ($srcKey === 'lipa_excel') {
                                            $rrSrcTag = '<span style="display:inline-block;margin-left:6px;padding:1px 6px;border-radius:999px;background:#ecfdf5;color:#043927;font-size:10.5px;font-weight:700;">LIPA Excel</span>';
                                        } elseif ($srcKey === 'excel_import') {
                                            $rrSrcTag = '<span style="display:inline-block;margin-left:6px;padding:1px 6px;border-radius:999px;background:#fef3c7;color:#92400e;font-size:10.5px;font-weight:700;">Excel</span>';
                                        } else {
                                            $rrSrcTag = '<span style="display:inline-block;margin-left:6px;padding:1px 6px;border-radius:999px;background:#f1f5f9;color:#475569;font-size:10.5px;font-weight:600;">Manual</span>';
                                        }
                                    } elseif (($rr['record_type'] ?? '') === 'pegawai') {
                                        $srcKey = is_array($rrMeta) ? (string) ($rrMeta['source'] ?? '') : '';
                                        if ($srcKey === 'simtepa') {
                                            $rrSrcTag = '<span style="display:inline-block;margin-left:6px;padding:1px 6px;border-radius:999px;background:#ecfdf5;color:#043927;font-size:10.5px;font-weight:700;">SIMTEPA</span>';
                                        } elseif ($srcKey === 'simtepa_csv') {
                                            $rrSrcTag = '<span style="display:inline-block;margin-left:6px;padding:1px 6px;border-radius:999px;background:#e0f2fe;color:#0369a1;font-size:10.5px;font-weight:700;">CSV SIMTEPA</span>';
                                        } elseif ($srcKey === 'simtepa_push') {
                                            $rrSrcTag = '<span style="display:inline-block;margin-left:6px;padding:1px 6px;border-radius:999px;background:#ecfdf5;color:#043927;font-size:10.5px;font-weight:700;">Push SIMTEPA</span>';
                                        } else {
                                            $rrSrcTag = '<span style="display:inline-block;margin-left:6px;padding:1px 6px;border-radius:999px;background:#f1f5f9;color:#475569;font-size:10.5px;font-weight:600;">Manual</span>';
                                        }
                                    }
                                    $rrSubSummary = (string) ($rr['subtitle'] ?? '') . (!empty($rr['category']) ? ' · ' . $rr['category'] : '');
                                    if (($rr['record_type'] ?? '') === 'yurisdiksi' && is_array($rrMeta)) {
                                        $yDesaSnip = trim((string) ($rrMeta['desa'] ?? ''));
                                        if ($yDesaSnip !== '') {
                                            if (function_exists('mb_strlen') && mb_strlen($yDesaSnip, 'UTF-8') > 75) {
                                                $yDesaSnip = rtrim(mb_substr($yDesaSnip, 0, 72, 'UTF-8')) . '…';
                                            } elseif (strlen($yDesaSnip) > 75) {
                                                $yDesaSnip = rtrim(substr($yDesaSnip, 0, 72)) . '...';
                                            }
                                            $rrSubSummary .= ($rrSubSummary !== '' ? ' · ' : '') . $yDesaSnip;
                                        }
                                        $yJrk = trim((string) ($rrMeta['jarak'] ?? ''));
                                        $yBya = trim((string) ($rrMeta['biaya'] ?? ''));
                                        if ($yJrk !== '' || $yBya !== '') {
                                            $rrSubSummary .= ' (' . trim($yJrk . ($yBya !== '' ? ' · ' . $yBya : ''), ' ·') . ')';
                                        }
                                    }
                                ?>
                                    <tr style="<?php echo $recIsEdit ? 'background:#f0fdf4;' : ''; ?>">
                                        <td><input type="checkbox" class="pa-rec-chk" name="rec_ids[]" value="<?php echo esc_attr((string) $recRowId); ?>" aria-label="Pilih <?php echo esc_attr((string) $rr['title']); ?>"></td>
                                        <td><code><?php echo esc_html((string) $rr['record_type']); ?></code></td>
                                        <td><strong><?php echo esc_html((string) $rr['title']); ?></strong><?php echo $rrSrcTag; ?><br><small style="color:#64748b;"><?php echo esc_html($rrSubSummary); ?></small></td>
                                        <td><?php echo esc_html((string) ($rr['event_date'] ?: '-')); ?></td>
                                        <td>
                                            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                                <a href="<?php echo esc_url($recEditUrl); ?>" class="button button-small <?php echo $recIsEdit ? 'button-primary' : ''; ?>">Edit</a>
                                                <button type="button" class="button button-small pa-single-rec-del-btn" data-id="<?php echo esc_attr((string) $recRowId); ?>" data-title="<?php echo esc_attr((string) $rr['title']); ?>" style="color:#b91c1c;">Hapus</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                        </div>
                    </form>
                    <form method="post" id="pa-single-rec-del-form" action="<?php echo esc_url($dataViewUrl); ?>" style="display:none;">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="delete_record">
                        <input type="hidden" name="rec_id" id="pa-single-rec-del-id" value="0">
                    </form>
                    <form method="post" id="pa-sample-rec-del-form" action="<?php echo esc_url($dataViewUrl); ?>" style="display:none;">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="delete_sample_records">
                    </form>
                    <script>
                        (function(){
                            var sampleBtn = document.getElementById('pa-del-sample-rec-btn');
                            var sampleFrm = document.getElementById('pa-sample-rec-del-form');
                            if (sampleBtn && sampleFrm) {
                                sampleBtn.addEventListener('click', function(){
                                    if (confirm('Hapus seluruh entri data contoh bawaan (Ahmad Contoh, PA.Cth, dll.)? Data asli satker yang Anda input sendiri tidak akan terhapus.')) {
                                        sampleFrm.submit();
                                    }
                                });
                            }
                            var bulkForm = document.getElementById('pa-bulk-rec-form');
                            var checkAllTop = document.getElementById('pa-rec-check-all');
                            var checkAllTh = document.getElementById('pa-rec-th-check-all');
                            var selInfo = document.getElementById('pa-rec-sel-info');
                            var bulkBtn = document.getElementById('pa-bulk-rec-del-btn');
                            var singleForm = document.getElementById('pa-single-rec-del-form');
                            var singleInput = document.getElementById('pa-single-rec-del-id');

                            function getRecBoxes() {
                                return bulkForm ? Array.prototype.slice.call(bulkForm.querySelectorAll('.pa-rec-chk')) : [];
                            }
                            function syncRecSelection() {
                                var boxes = getRecBoxes();
                                var checked = boxes.filter(function(cb){ return cb.checked; }).length;
                                var allChecked = boxes.length > 0 && checked === boxes.length;
                                if (checkAllTop) { checkAllTop.checked = allChecked; }
                                if (checkAllTh) { checkAllTh.checked = allChecked; }
                                if (selInfo) { selInfo.textContent = checked + ' item dipilih'; }
                                if (bulkBtn) {
                                    bulkBtn.disabled = checked === 0;
                                    bulkBtn.textContent = 'Hapus Terpilih (' + checked + ')';
                                }
                            }
                            function setAllRecs(state) {
                                getRecBoxes().forEach(function(cb){ cb.checked = state; });
                                syncRecSelection();
                            }
                            if (checkAllTop) { checkAllTop.addEventListener('change', function(){ setAllRecs(checkAllTop.checked); }); }
                            if (checkAllTh) { checkAllTh.addEventListener('change', function(){ setAllRecs(checkAllTh.checked); }); }
                            getRecBoxes().forEach(function(cb){ cb.addEventListener('change', syncRecSelection); });
                            if (bulkForm) {
                                bulkForm.addEventListener('submit', function(e){
                                    var checked = getRecBoxes().filter(function(cb){ return cb.checked; }).length;
                                    if (checked === 0) { e.preventDefault(); return; }
                                    if (!confirm('Hapus ' + checked + ' entri data operasional yang dipilih?')) { e.preventDefault(); }
                                });
                            }
                            document.querySelectorAll('.pa-single-rec-del-btn').forEach(function(btn){
                                btn.addEventListener('click', function(){
                                    var title = btn.getAttribute('data-title') || 'entri ini';
                                    if (!confirm('Hapus entri "' + title + '"?')) { return; }
                                    if (singleInput && singleForm) {
                                        singleInput.value = btn.getAttribute('data-id') || '0';
                                        singleForm.submit();
                                    }
                                });
                            });
                            syncRecSelection();
                        })();
                    </script>
                </div>
            </div>
            <?php endif; ?>

        <?php elseif ($activeTab === 'migration') :
            $isAdoption     = (!empty($cfg['preserve_existing_design']) && (string) $cfg['preserve_existing_design'] === '1');
            $customMap      = pa_sinova_get_custom_map();
            $publishedPages = get_pages(array('post_status' => 'publish', 'sort_column' => 'post_title', 'sort_order' => 'ASC'));
            global $wpdb;
            $sourcePosts = array();
            if (isset($wpdb) && is_object($wpdb) && method_exists($wpdb, 'get_results') && !empty($wpdb->posts)) {
                $sourcePosts = (array) $wpdb->get_results(
                    "SELECT ID, post_title, post_type FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('page', 'post') ORDER BY post_type ASC, post_title ASC"
                );
            }
            if (empty($sourcePosts)) {
                $sourcePosts = get_posts(array(
                    'post_type'      => array('page', 'post'),
                    'post_status'    => 'publish',
                    'posts_per_page' => -1,
                    'orderby'        => 'title',
                    'order'          => 'ASC',
                ));
            }
            $migHomeDiag  = function_exists('pa_sinova_front_page_diagnostics') ? pa_sinova_front_page_diagnostics() : array();
            $migTpDiag    = function_exists('pa_sinova_third_party_migration_diagnostics') ? pa_sinova_third_party_migration_diagnostics() : array();
            $seededOption = get_option('pa_sinova_seeded_pages', array());
            $seededCount  = is_array($seededOption) ? count($seededOption) : 0;
        ?>
            <div style="display:grid;grid-template-columns:1fr;gap:20px;">
                <?php if (!empty($migHomeDiag['elementor_inner_count']) || !empty($migHomeDiag['has_beranda_backup']) || !empty($migTpDiag['total_third_party'])) : ?>
                <div style="background:#fff;border:1px solid #cbd5e1;border-left:4px solid #0284c7;border-radius:10px;padding:14px 18px;display:flex;flex-direction:column;gap:10px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                        <strong style="color:#0f172a;font-size:14px;">Diagnostik Migrasi Situs Lama, Elementor &amp; Keamanan CSP</strong>
                        <span style="font-size:11.5px;font-weight:700;padding:3px 9px;border-radius:999px;background:#f0f9ff;color:#0369a1;">
                            <?php echo (int) count($sourcePosts); ?> Laman &amp; Berita Terindeks · CSP: <?php echo esc_html(strtoupper((string) ($migTpDiag['effective_csp_mode'] ?? 'strict'))); ?>
                        </span>
                    </div>
                    <?php if (!empty($migHomeDiag['elementor_inner_count'])) : ?>
                        <div style="padding:10px 12px;border-radius:8px;background:#fffbeb;border:1px solid #fcd34d;color:#78350f;font-size:12.5px;">
                            <strong>Perhatian Halaman Elementor Eksisting (<?php echo (int) $migHomeDiag['elementor_inner_count']; ?> laman):</strong>
                            Masih ada halaman dalam yang memakai Elementor<?php
                                $sampleEl = array();
                                foreach (array_slice((array) ($migHomeDiag['elementor_inner_pages'] ?? array()), 0, 5) as $elP) {
                                    $sampleEl[] = esc_html((string) ($elP['title'] ?? 'Laman')) . ' (#' . (int) ($elP['id'] ?? 0) . ')';
                                }
                                if (!empty($sampleEl)) {
                                    echo ': <em>' . implode(', ', $sampleEl) . ((int) $migHomeDiag['elementor_inner_count'] > 5 ? ', ...' : '') . '</em>';
                                }
                            ?>. <strong>Jangan menonaktifkan plugin Elementor</strong> sebelum halaman-halaman tersebut selesai dipindahkan atau dipetakan.
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($migTpDiag['total_third_party'])) : ?>
                        <div style="padding:10px 12px;border-radius:8px;background:#f8fafc;border:1px solid #cbd5e1;color:#334155;font-size:12.5px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                            <span>
                                Terdeteksi <strong><?php echo (int) $migTpDiag['total_third_party']; ?> plugin aktif</strong> di luar inti SINOVA<?php
                                if (!empty($migTpDiag['builders'])) {
                                    echo ' (Builder: <strong>' . esc_html(implode(', ', (array) $migTpDiag['builders'])) . '</strong>)';
                                }
                                if (!empty($migTpDiag['sensitive_plugins'])) {
                                    echo ' · Integrasi pihak ketiga: <em>' . esc_html(implode(', ', array_slice((array) $migTpDiag['sensitive_plugins'], 0, 4))) . '</em>';
                                }
                                ?>.
                                <?php if (!empty($migTpDiag['recommend_csp_compat']) && ($migTpDiag['effective_csp_mode'] ?? 'compat') === 'strict') : ?>
                                    <br><strong style="color:#b91c1c;">Rekomendasi:</strong> Saat ini CSP berjalan dalam mode <code>STRICT</code>. Selama plugin/Elementor lama masih aktif, gunakan <strong>CSP Mode Compat</strong> agar skrip/gaya plugin lama tidak terblokir.
                                <?php else : ?>
                                    Mode Adopsi otomatis menjaga kompatibilitas skrip plugin lama dan mengisolasi CSS Content Studio.
                                <?php endif; ?>
                            </span>
                            <?php if (!empty($migTpDiag['recommend_csp_compat']) && ($migTpDiag['effective_csp_mode'] ?? 'compat') === 'strict') : ?>
                                <form method="post" style="margin:0;">
                                    <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                    <input type="hidden" name="pa_sinova_action" value="set_csp_compat_transition">
                                    <input type="hidden" name="return_tab" value="migration">
                                    <button type="submit" class="button button-secondary button-small">Aktifkan CSP Mode Compat (Transisi)</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($migHomeDiag['has_beranda_backup'])) : ?>
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:9px 12px;border-radius:8px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-size:12.5px;">
                            <span>Cadangan halaman Beranda lama sebelum beralih ke <code>[pa_sinova_beranda]</code> tersimpan aman.</span>
                            <form method="post" style="margin:0;" onsubmit="return confirm('Pulihkan konten, template, dan pengaturan halaman Beranda lama dari cadangan?');">
                                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                <input type="hidden" name="pa_sinova_action" value="restore_previous_beranda">
                                <input type="hidden" name="return_tab" value="migration">
                                <button type="submit" class="button button-secondary button-small">↺ Pulihkan Beranda Lama</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #C9A227;border-radius:10px;padding:18px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:12px;flex-wrap:wrap;">
                        <div>
                            <h2 style="margin:0;color:#056e4f;font-size:16px;">1. Struktur Halaman Wajib &amp; 6 Menu Baku (Seeder 1-Klik) <?php echo pa_sinova_info_tip('Membangun otomatis halaman transparansi publik (SK 2722/2026 & KMA 2-144/2022), 23 modul arsip, dan 6 menu induk resmi tanpa menghapus konten yang sudah ada.', 'Info Seeder'); ?></h2>
                        </div>
                        <span style="padding:4px 10px;border-radius:999px;font-size:11.5px;font-weight:700;<?php echo $seededCount >= 15 ? 'background:#dcfce7;color:#166534;' : 'background:#fef3c7;color:#92400e;'; ?>">
                            <?php echo $seededCount >= 15 ? ('● ' . (int) $seededCount . ' Halaman Siap') : '● Belum Di-seed'; ?>
                        </span>
                    </div>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                        <form method="post" style="margin:0;display:flex;align-items:center;gap:6px;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="run_seeder">
                            <button type="submit" class="button button-primary">
                                <?php echo $seededCount >= 15 ? 'Lengkapi Halaman &amp; Menu (1-Klik)' : 'Generate Halaman, Beranda &amp; Menu (1-Klik)'; ?>
                            </button>
                            <?php echo pa_sinova_info_tip('Otomatis membuat halaman 23 modul arsip, halaman wajib SK 2722/2026 & KMA 2-144/2022, Beranda dinamis, berita contoh, serta menyusun 6 menu utama. Halaman lama tidak tertimpa.', 'Info Seeder 1-Klik'); ?>
                        </form>
                        <form method="post" style="margin:0;display:flex;align-items:center;gap:6px;" onsubmit="return confirm('Susun ulang item Menu Utama SINOVA menjadi 6 menu standar? Menu saat ini otomatis dicadangkan dan halaman Beranda/post eksisting tidak ditimpa.');">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="rebuild_6menu">
                            <button type="submit" class="button button-secondary">Rapikan 6 Menu Resmi</button>
                            <?php echo pa_sinova_info_tip('Menata ulang Menu Utama SINOVA menjadi tepat 6 induk baku (Beranda, Profil, Layanan Hukum, Transparansi, Layanan Publik, Berita). Halaman & dokumen tetap aman.', 'Info Rapikan 6 Menu'); ?>
                        </form>
                    </div>
                </div>

                <?php if (function_exists('pa_sinova_flyer_catalog')) : $flyerCat = pa_sinova_flyer_catalog(); ?>
                <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:18px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
                        <h2 style="margin:0;color:#056e4f;font-size:16px;">Infografis Edukasi Layanan Bawaan (5 SVG Siap Pakai) <?php echo pa_sinova_info_tip('Salin shortcode di bawah ini ke halaman layanan terkait atau berita agar masyarakat mudah memahami alur & hak pelayanan sejak hari pertama. Gambar vektor SVG ringan (< 6 KB) dan bekerja penuh secara lokal.', 'Info Infografis Layanan'); ?></h2>
                        <span style="padding:4px 10px;border-radius:999px;font-size:11.5px;font-weight:700;background:#ecfdf5;color:#065f46;">Otomatis Terpasang saat Seeder</span>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px;">
                        <?php foreach ($flyerCat as $flItem) :
                            $flUrl = pa_sinova_asset_url((string) $flItem['file']);
                        ?>
                            <div style="border:1px solid #e2e8f0;border-radius:10px;padding:10px;background:#f8fafc;display:flex;flex-direction:column;gap:8px;">
                                <a href="<?php echo esc_url($flUrl); ?>" target="_blank" rel="noopener noreferrer" style="display:block;border-radius:7px;overflow:hidden;border:1px solid #cbd5e1;background:#fff;">
                                    <img src="<?php echo esc_url($flUrl); ?>" alt="<?php echo esc_attr((string) $flItem['title']); ?>" width="240" height="135" loading="lazy" style="width:100%;height:auto;display:block;">
                                </a>
                                <strong style="font-size:12.5px;color:#064e3b;line-height:1.3;"><?php echo esc_html((string) $flItem['title']); ?></strong>
                                <span style="font-size:11.5px;color:#64748b;">Halaman target: <code>/<?php echo esc_html((string) $flItem['target_slug']); ?>/</code></span>
                                <code style="font-size:11px;padding:4px 6px;background:#fff;border:1px solid #cbd5e1;border-radius:6px;word-break:break-all;"><?php echo esc_html((string) $flItem['shortcode']); ?></code>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (function_exists('pa_sinova_render_joomla_wizard_card')) { pa_sinova_render_joomla_wizard_card(); } ?>

                <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:18px;">
                    <h2 style="margin-top:0;color:#056e4f;">2. Mode Adopsi Situs Lama (Non-Destruktif) <?php echo pa_sinova_info_tip('Aktifkan bila sudah punya tema, menu, Elementor, atau konten impor Joomla yang ingin tetap dipertahankan.', 'Info mode adopsi'); ?></h2>
                    <form method="post">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <label style="display:flex;align-items:center;gap:10px;padding:11px 14px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;margin-bottom:14px;">
                            <input type="checkbox" name="preserve_existing_design" value="1" <?php checked($isAdoption); ?>>
                            <span><strong>Pertahankan header, menu navigasi, dan beranda situs lama</strong> <?php echo pa_sinova_info_tip('Header, navbar, dan halaman depan lama tidak diubah. Modul dokumen [pa_sinova_docs], Dashboard 35 Kriteria, WAF keamanan, dan cache tetap aktif.', 'Detail mode non-destruktif'); ?></span>
                        </label>
                        <div style="display:flex;flex-wrap:wrap;gap:10px;">
                            <button type="submit" name="pa_sinova_action" value="save_adoption_mode" class="button button-secondary">Simpan Pengaturan Mode Adopsi</button>
                            <button type="submit" name="pa_sinova_action" value="save_and_seed_safe" class="button button-primary">Simpan Mode &amp; Jalankan Seeder Aman</button>
                        </div>
                    </form>
                </div>

                <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #C9A227;border-radius:10px;padding:18px;">
                    <h2 style="margin-top:0;color:#056e4f;">3. Ekstrak &amp; Impor Tautan Dokumen <?php echo pa_sinova_info_tip('Pindai link PDF atau Google Drive dari halaman/berita lama (termasuk hasil impor Joomla) langsung ke tabel modul arsip.', 'Info impor tautan'); ?></h2>
                    <form method="post" style="display:grid;grid-template-columns:1.4fr 1.2fr 120px auto;gap:12px;align-items:end;margin-bottom:16px;">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="scan_links">
                        <div>
                            <label for="pa-scan-post-select" style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">Halaman / Pos Sumber (<?php echo (int) count($sourcePosts); ?> tersedia)</label>
                            <input type="search" id="pa-scan-post-filter" placeholder="Cari judul halaman atau berita..." style="width:100%;margin-bottom:6px;font-size:12px;">
                            <select name="scan_post_id" id="pa-scan-post-select" style="width:100%;">
                                <option value="0">-- Pilih Halaman atau Pos --</option>
                                <?php foreach ($sourcePosts as $sp) : ?>
                                    <option value="<?php echo esc_attr((string) $sp->ID); ?>" <?php selected($scanPostId, (int) $sp->ID); ?>><?php echo esc_html('[' . strtoupper((string) $sp->post_type) . '] ' . ($sp->post_title ?: '(Tanpa Judul)')); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <script>
                            (function(){
                                var f = document.getElementById('pa-scan-post-filter');
                                var s = document.getElementById('pa-scan-post-select');
                                if (!f || !s) return;
                                var allOpts = Array.prototype.slice.call(s.options);
                                f.addEventListener('input', function(){
                                    var q = String(f.value || '').toLowerCase().trim();
                                    allOpts.forEach(function(opt, idx){
                                        if (idx === 0 || opt.selected) { opt.hidden = false; return; }
                                        opt.hidden = q !== '' && opt.text.toLowerCase().indexOf(q) === -1;
                                    });
                                });
                            })();
                            </script>
                        </div>
                        <div>
                            <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">Modul Arsip Tujuan</label>
                            <select name="scan_target_slug" style="width:100%;">
                                <?php foreach ($catalog as $slug => $m) : ?>
                                    <option value="<?php echo esc_attr($slug); ?>" <?php selected($scanTargetSlug, $slug); ?>><?php echo esc_html($m['title'] . ' (' . $slug . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">Tahun Bawaan</label>
                            <input type="number" name="scan_default_year" min="2017" max="<?php echo esc_attr((string) max(2028, (int) wp_date('Y') + 2)); ?>" value="<?php echo esc_attr((string) $scanDefaultYear); ?>" style="width:100%;">
                        </div>
                        <div>
                            <button type="submit" class="button button-primary">Pindai Tautan</button>
                        </div>
                    </form>

                    <?php if (!empty($scannedLinks)) : ?>
                        <form method="post">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="import_links">
                            <input type="hidden" name="import_target_slug" value="<?php echo esc_attr($scanTargetSlug); ?>">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                                <strong>Pratinjau Hasil Pindai (<?php echo esc_html((string) count($scannedLinks)); ?> tautan ditemukan) &rarr; Modul: <code><?php echo esc_html($scanTargetSlug); ?></code></strong>
                                <button type="button" class="button button-small" onclick="document.querySelectorAll('.pa-mig-chk').forEach(function(c){c.checked=!c.checked;});">Balik Pilihan</button>
                            </div>
                            <table class="widefat striped" style="margin-bottom:12px;">
                                <thead>
                                    <tr>
                                        <th style="width:32px;">Pilih</th>
                                        <th style="width:82px;">Tahun</th>
                                        <th style="width:130px;">Sub-Kelompok</th>
                                        <th style="width:140px;">Periode</th>
                                        <th>Judul Dokumen &amp; URL Sumber</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $maxMigYear = max(2028, (int) wp_date('Y') + 2);
                                    foreach ($scannedLinks as $idx => $row) : ?>
                                        <tr>
                                            <td><input type="checkbox" class="pa-mig-chk" name="import_rows[]" value="<?php echo esc_attr((string) $idx); ?>" <?php checked(!empty($row['suggested'])); ?>></td>
                                            <td><input type="number" name="row_year[<?php echo esc_attr((string) $idx); ?>]" min="2017" max="<?php echo esc_attr((string) $maxMigYear); ?>" value="<?php echo esc_attr((string) $row['year']); ?>" style="width:74px;"></td>
                                            <td><input type="text" name="row_sub[<?php echo esc_attr((string) $idx); ?>]" value="<?php echo esc_attr($row['sub_group']); ?>" style="width:120px;"></td>
                                            <td>
                                                <select name="row_period[<?php echo esc_attr((string) $idx); ?>]" style="width:132px;">
                                                    <?php foreach ($periods as $pk => $pv) : ?>
                                                        <option value="<?php echo esc_attr($pk); ?>" <?php selected($row['period_key'], $pk); ?>><?php echo esc_html($pk . ' — ' . $pv['label']); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="text" name="row_title[<?php echo esc_attr((string) $idx); ?>]" value="<?php echo esc_attr($row['title']); ?>" class="large-text" style="margin-bottom:4px;">
                                                <input type="hidden" name="row_url[<?php echo esc_attr((string) $idx); ?>]" value="<?php echo esc_attr($row['doc_url']); ?>">
                                                <input type="hidden" name="row_src[<?php echo esc_attr((string) $idx); ?>]" value="<?php echo esc_attr($row['source_type']); ?>">
                                                <small style="color:#475569;word-break:break-all;"><a href="<?php echo esc_url($row['doc_url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($row['doc_url']); ?></a></small>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <button type="submit" class="button button-primary">Impor Terpilih ke Arsip Dokumen</button>
                        </form>
                    <?php endif; ?>
                </div>

                <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:18px;">
                    <h2 style="margin-top:0;color:#056e4f;">4. Pemetaan Halaman Lama untuk 35 Kriteria <?php echo pa_sinova_info_tip('Petakan URL/slug halaman lama Anda agar Dashboard Kepatuhan & tombol Salin URL tetap membaca halaman lama.', 'Info pemetaan halaman'); ?></h2>
                    <form method="post">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="save_custom_map">
                        <table class="widefat striped" style="margin-bottom:14px;">
                            <thead>
                                <tr>
                                    <th style="width:65px;">Kode</th>
                                    <th>Kriteria</th>
                                    <th style="width:260px;">Pilih Halaman WP Eksisting</th>
                                    <th style="width:280px;">Atau URL Kustom Eksisting</th>
                                    <th>URL Terbaca Saat Ini</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($report['items'] as $it) :
                                    $code   = (string) $it['code'];
                                    $curMap = (isset($customMap[$code]) && is_array($customMap[$code])) ? $customMap[$code] : array();
                                    $curPid = (int) ($curMap['post_id'] ?? 0);
                                    $curUrl = (string) ($curMap['custom_url'] ?? '');
                                ?>
                                    <tr>
                                        <td><strong><?php echo esc_html($code); ?></strong></td>
                                        <td><?php echo esc_html($it['label']); ?><br><small style="color:#64748b;">Slug baku: <code><?php echo esc_html($it['slug']); ?></code></small></td>
                                        <td>
                                            <select name="map_post_id[<?php echo esc_attr($code); ?>]" style="width:100%;">
                                                <option value="0">-- Otomatis (Slug <?php echo esc_html($it['slug']); ?>) --</option>
                                                <?php foreach ($publishedPages as $pg) : ?>
                                                    <option value="<?php echo esc_attr((string) $pg->ID); ?>" <?php selected($curPid, (int) $pg->ID); ?>><?php echo esc_html(($pg->post_title ?: '(Tanpa Judul)') . ' (/' . $pg->post_name . '/)'); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td><input type="url" name="map_custom_url[<?php echo esc_attr($code); ?>]" value="<?php echo esc_attr($curUrl); ?>" placeholder="https://pa-satker.go.id/halaman-lama/" style="width:100%;"></td>
                                        <td><small style="word-break:break-all;"><a href="<?php echo esc_url($it['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($it['url']); ?></a></small></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <button type="submit" class="button button-primary">Simpan Pemetaan 35 Kriteria</button>
                    </form>
                </div>
            </div>

        <?php elseif ($activeTab === 'survey') :
            if (function_exists('pa_sv_render_tab')) {
                pa_sv_render_tab();
            }
        ?>

        <?php elseif ($activeTab === 'struktur') :
            $strMode     = sanitize_key((string) ($cfg['struktur_mode'] ?? 'image'));
            if (!in_array($strMode, array('image', 'simtepa', 'auto_pegawai', 'custom_html'), true)) {
                $strMode = 'image';
            }
            $strSimUrl   = (string) ($cfg['struktur_simtepa_url'] ?? '');
            $strSimAuto  = (($cfg['struktur_simtepa_autosync'] ?? '1') !== '0');
            $strSimSt    = function_exists('pa_portal_get_simtepa_struktur_status') ? pa_portal_get_simtepa_struktur_status() : array();
            $strSimCode  = (string) ($strSimSt['status'] ?? '');
            $strSimBg    = ($strSimCode === 'ok') ? '#ecfdf5' : (($strSimCode === 'error') ? '#fef2f2' : '#f1f5f9');
            $strSimClr   = ($strSimCode === 'ok') ? '#065f46' : (($strSimCode === 'error') ? '#991b1b' : '#475569');
            $strImg      = trim((string) ($cfg['struktur_image_url'] ?? ''));
            $strCap      = (string) ($cfg['struktur_caption'] ?? '');
            $strHtml     = (string) ($cfg['struktur_custom_html'] ?? '');
            $dummyStrSvg = pa_sinova_asset_url('dummy-struktur-organisasi.svg');
            $strPrevSrc  = $strImg !== '' ? $strImg : $dummyStrSvg;
            $strPage     = function_exists('pa_sinova_find_existing_page') ? pa_sinova_find_existing_page('struktur-organisasi') : null;
            $strHasSc    = ($strPage instanceof WP_Post) && (stripos((string) $strPage->post_content, '[pa_struktur_organisasi') !== false);
            $strPageUrl  = ($strPage instanceof WP_Post) ? get_permalink($strPage) : home_url('/struktur-organisasi/');
            $sampleHtml  = function_exists('pa_sinova_default_struktur_html_sample') ? pa_sinova_default_struktur_html_sample((string) ($cfg['satker_name'] ?? 'Pengadilan Agama')) : '';
        ?>
            <div class="pa-str-admin-grid">
                <div style="display:flex;flex-direction:column;gap:14px;">
                    <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:11px;padding:18px;">
                        <h2 style="margin-top:0;color:#056e4f;font-size:16px;">
                            Pengaturan Bagan Struktur Organisasi
                            <?php echo pa_sinova_info_tip('Tampilkan bagan struktur di halaman Struktur Organisasi lewat shortcode [pa_struktur_organisasi]. Jika gambar masih kosong, ilustrasi dummy standar resmi PA otomatis ditampilkan sebagai contoh.', 'Info Bagan Struktur'); ?>
                        </h2>
                        <form method="post">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="save_struktur_organisasi">
                            <table class="form-table" style="margin-top:0;">
                                <tr>
                                    <th style="width:155px;">Mode Tampilan <?php echo pa_sinova_info_tip('Gambar Bagan Resmi: upload gambar JPG/PNG/SVG bagan dari Canva/CorelDraw. Sinkron SIMTEPA: tarik otomatis dari tautan /share/struktur_organisasi/ SIMTEPA MA RI menjadi bagan interaktif lengkap dengan proteksi snapshot lokal. Otomatis dari Data Pegawai: susun dari daftar pegawai internal. HTML Kustom: tempel HTML/SVG/iframe bebas.', 'Info Mode Bagan'); ?></th>
                                    <td>
                                        <select name="struktur_mode" id="pa-str-mode" class="regular-text" style="width:100%;">
                                            <option value="image" <?php selected($strMode, 'image'); ?>>Gambar Bagan Resmi (Disarankan)</option>
                                            <option value="simtepa" <?php selected($strMode, 'simtepa'); ?>>Sinkron Otomatis SIMTEPA (Bagan Interaktif + Cadangan Lokal)</option>
                                            <option value="auto_pegawai" <?php selected($strMode, 'auto_pegawai'); ?>>Otomatis dari Data Pejabat &amp; Pegawai</option>
                                            <option value="custom_html" <?php selected($strMode, 'custom_html'); ?>>HTML Kustom / Embed Bagan</option>
                                        </select>
                                    </td>
                                </tr>
                                <tr class="pa-str-sec" id="pa-str-sec-image" <?php echo $strMode !== 'image' ? 'hidden' : ''; ?>>
                                    <th>Gambar Bagan <?php echo pa_sinova_info_tip('Kosongkan kolom URL untuk menampilkan gambar bagan dummy standar Pengadilan Agama.', 'Info Gambar Bagan'); ?></th>
                                    <td>
                                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:8px;">
                                            <span class="pa-media-preview" style="width:68px;height:48px;"><img id="pa-str-img-prev" src="<?php echo esc_url($strPrevSrc); ?>" alt="Pratinjau Bagan"></span>
                                            <input type="url" id="pa-str-img-url" name="struktur_image_url" class="regular-text" style="flex:1;min-width:190px;" value="<?php echo esc_attr($strImg); ?>" placeholder="Kosongkan untuk pakai contoh dummy resmi">
                                        </div>
                                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                            <button type="button" class="button pa-media-pick-btn" data-target="pa-str-img-url" data-preview="pa-str-img-prev">Pilih / Upload Gambar</button>
                                            <button type="button" id="pa-str-use-dummy" class="button">Gunakan Contoh Dummy</button>
                                        </div>
                                    </td>
                                </tr>
                                <tr class="pa-str-sec" id="pa-str-sec-cap" <?php echo $strMode !== 'image' ? 'hidden' : ''; ?>>
                                    <th>Keterangan Gambar</th>
                                    <td>
                                        <input type="text" name="struktur_caption" class="regular-text" style="width:100%;" value="<?php echo esc_attr($strCap); ?>" placeholder="Opsional: mis. Struktur Organisasi Berdasarkan SK KMA terbaru">
                                    </td>
                                </tr>
                                <tr class="pa-str-sec" id="pa-str-sec-simtepa" <?php echo $strMode !== 'simtepa' ? 'hidden' : ''; ?>>
                                    <th>Tautan SIMTEPA <?php echo pa_sinova_info_tip('Tempel URL publik /share/struktur_organisasi/TOKEN dari SIMTEPA MA RI. Foto pejabat otomatis disimpan lokal dalam format WebP ringan dan struktur terakhir tetap diamankan oleh Atomic Snapshot Guard apabila server pusat sedang gangguan.', 'Info Sinkron SIMTEPA Struktur'); ?></th>
                                    <td>
                                        <input type="url" name="struktur_simtepa_url" class="regular-text" style="width:100%;font-family:monospace;font-size:12px;margin-bottom:8px;" value="<?php echo esc_attr($strSimUrl); ?>" placeholder="https://simtepa.mahkamahagung.go.id/share/struktur_organisasi/TOKEN_SATKER_ANDA">
                                        <label style="display:flex;align-items:center;gap:7px;font-size:12.5px;font-weight:600;color:#0f172a;margin-bottom:8px;cursor:pointer;">
                                            <input type="checkbox" name="struktur_simtepa_autosync" value="1" <?php checked($strSimAuto); ?>>
                                            Auto-Sync harian via WP-Cron + aktifkan Atomic Snapshot Guard
                                        </label>
                                        <?php if (!empty($strSimSt['synced_at']) || !empty($strSimSt['message'])) : ?>
                                            <div style="background:<?php echo esc_attr($strSimBg); ?>;color:<?php echo esc_attr($strSimClr); ?>;border:1px solid #cbd5e1;border-radius:8px;padding:8px 10px;font-size:12px;">
                                                <strong>Status (<?php echo esc_html((string) ($strSimSt['synced_at'] ?? 'Baru')); ?>):</strong>
                                                <?php echo esc_html((string) ($strSimSt['message'] ?? '')); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr class="pa-str-sec" id="pa-str-sec-auto" <?php echo $strMode !== 'auto_pegawai' ? 'hidden' : ''; ?>>
                                    <th>Sumber Data Pegawai</th>
                                    <td>
                                        <div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:10px 12px;font-size:12.5px;color:#334155;">
                                            Bagan disusun otomatis dari data <strong>Pejabat &amp; Pegawai</strong> (kelompok Pimpinan, Hakim, Kepaniteraan, Kesekretariatan, PPNPN).
                                            <div style="margin-top:6px;"><a href="<?php echo esc_url($tabBaseUrl . 'data&rec_type=pegawai'); ?>" class="button button-small">Kelola Data Pegawai →</a></div>
                                        </div>
                                    </td>
                                </tr>
                                <tr class="pa-str-sec" id="pa-str-sec-html" <?php echo $strMode !== 'custom_html' ? 'hidden' : ''; ?>>
                                    <th>HTML Kustom / Embed <?php echo pa_sinova_info_tip('Mendukung HTML/SVG/CSS/iframe kustom penuh untuk administrator. Perubahan tersimpan aman saat update GitHub.', 'Info HTML Kustom Bagan'); ?></th>
                                    <td>
                                        <textarea name="struktur_custom_html" id="pa-str-custom-html" rows="8" class="large-text code" placeholder="Tempel HTML / SVG / iframe bagan organisasi kustom Anda di sini..."><?php echo esc_textarea($strHtml); ?></textarea>
                                        <div style="margin-top:6px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                            <button type="button" id="pa-str-insert-sample" class="button button-small">✨ Sisipkan Contoh HTML Bagan</button>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:14px 0 0;">
                                <button type="submit" class="button button-primary button-large">Simpan Pengaturan Bagan</button>
                            </p>
                        </form>
                    </div>

                    <?php if (current_user_can('manage_options')) : ?>
                    <div style="background:#fff;border:1px solid #cbd5e1;border-radius:11px;padding:14px 16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                        <div>
                            <strong style="color:#043927;font-size:13.5px;">Koneksi Halaman Publik <code>/struktur-organisasi/</code></strong>
                            <?php echo pa_sinova_info_tip('Jika halaman Struktur Organisasi belum memakai [pa_struktur_organisasi], klik tombol di samping untuk menghubungkannya secara aman tanpa menghapus isi lama.', 'Info Koneksi Halaman'); ?>
                            <div style="font-size:12px;color:#475569;margin-top:3px;">
                                <?php if ($strHasSc) : ?>
                                    <span style="color:#15803d;font-weight:700;">✔ Sudah terhubung</span> · <a href="<?php echo esc_url($strPageUrl); ?>" target="_blank" rel="noopener noreferrer">Buka Halaman ↗</a>
                                <?php elseif ($strPage instanceof WP_Post) : ?>
                                    <span style="color:#b45309;font-weight:700;">Halaman ditemukan, shortcode belum terpasang</span> · <a href="<?php echo esc_url($strPageUrl); ?>" target="_blank" rel="noopener noreferrer">Lihat ↗</a>
                                <?php else : ?>
                                    <span style="color:#64748b;">Halaman belum dibuat.</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if (!$strHasSc) : ?>
                        <form method="post" style="margin:0;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="apply_struktur_shortcode">
                            <button type="submit" class="button button-secondary">Hubungkan ke Halaman Struktur Organisasi</button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <div style="background:#fff;border:1px solid #cbd5e1;border-radius:11px;padding:16px 18px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                        <strong style="color:#043927;font-size:14.5px;">Pratinjau Langsung</strong>
                        <div style="display:flex;gap:6px;align-items:center;">
                            <code style="font-size:11.5px;">[pa_struktur_organisasi]</code>
                            <a href="<?php echo esc_url($strPageUrl); ?>" target="_blank" rel="noopener noreferrer" class="button button-small">Halaman Publik ↗</a>
                        </div>
                    </div>
                    <div style="border:1px solid #e2e8f0;border-radius:9px;padding:10px;background:#f8fafc;overflow:auto;">
                        <?php echo pa_sinova_safe_shortcode('pa_struktur_organisasi', '[pa_struktur_organisasi]'); ?>
                    </div>
                </div>
            </div>
            <script>
                (function(){
                    var modeSel = document.getElementById('pa-str-mode');
                    var dummyUrl = <?php echo wp_json_encode($dummyStrSvg); ?>;
                    var sampleHtml = <?php echo wp_json_encode($sampleHtml); ?>;
                    function syncStrMode(){
                        var m = modeSel ? modeSel.value : 'image';
                        var imgRow = document.getElementById('pa-str-sec-image');
                        var capRow = document.getElementById('pa-str-sec-cap');
                        var simRow = document.getElementById('pa-str-sec-simtepa');
                        var autoRow = document.getElementById('pa-str-sec-auto');
                        var htmlRow = document.getElementById('pa-str-sec-html');
                        if (imgRow) imgRow.hidden = (m !== 'image');
                        if (capRow) capRow.hidden = (m !== 'image');
                        if (simRow) simRow.hidden = (m !== 'simtepa');
                        if (autoRow) autoRow.hidden = (m !== 'auto_pegawai');
                        if (htmlRow) htmlRow.hidden = (m !== 'custom_html');
                    }
                    if (modeSel) {
                        modeSel.addEventListener('change', syncStrMode);
                        syncStrMode();
                    }
                    var useDummy = document.getElementById('pa-str-use-dummy');
                    var imgInp = document.getElementById('pa-str-img-url');
                    var imgPrev = document.getElementById('pa-str-img-prev');
                    if (useDummy && imgInp) {
                        useDummy.addEventListener('click', function(){
                            imgInp.value = '';
                            if (imgPrev && dummyUrl) imgPrev.src = dummyUrl;
                        });
                    }
                    if (imgInp && imgPrev) {
                        imgInp.addEventListener('input', function(){
                            var v = (imgInp.value || '').trim();
                            imgPrev.src = /^https?:\/\//i.test(v) ? v : (dummyUrl || '');
                        });
                    }
                    var insBtn = document.getElementById('pa-str-insert-sample');
                    var htmlTa = document.getElementById('pa-str-custom-html');
                    if (insBtn && htmlTa) {
                        insBtn.addEventListener('click', function(){
                            if (htmlTa.value.trim() !== '' && !confirm('Ganti isi HTML saat ini dengan contoh struktur bawaan?')) return;
                            htmlTa.value = sampleHtml || '';
                            htmlTa.focus();
                        });
                    }
                })();
            </script>

        <?php elseif ($activeTab === 'menus') :
            if (function_exists('pa_sinova_mm_render_tab')) {
                pa_sinova_mm_render_tab();
            }
        ?>

        <?php elseif ($activeTab === 'iframes') :
            if (function_exists('pa_sinova_mm_render_iframes_tab')) {
                pa_sinova_mm_render_iframes_tab();
            }
        ?>

        <?php elseif ($activeTab === 'content_studio') :
            if (function_exists('pa_sinova_render_content_studio_tab')) {
                pa_sinova_render_content_studio_tab();
            }
        ?>

        <?php elseif ($activeTab === 'footer') :
            $footerLabels = pa_sinova_footer_labels($cfg);
            $footerLabelFields = array('phone' => 'Label telepon', 'email' => 'Label email', 'hours' => 'Label jam sidang',
                'maps' => 'Label tombol peta', 'today' => 'Label kunjungan harian', 'month' => 'Label kunjungan bulanan', 'total' => 'Label total kunjungan');
        ?>
            <form method="post" id="pa-footer-settings">
                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                <input type="hidden" name="pa_sinova_action" value="save_footer">
                <p>Atur judul kolom, tautan, dan label footer SINOVA. Nama, logo, kontak, kredit, dan media sosial dikelola di <a href="<?php echo esc_url($tabBaseUrl . 'settings'); ?>">Identitas Satker</a>.</p>
                <?php if (function_exists('pa_sinova_is_adoption_mode') && pa_sinova_is_adoption_mode()) : ?>
                    <p>Dalam Mode Adopsi, footer situs mengikuti tema aktif.</p>
                <?php endif; ?>
                <?php foreach (pa_sinova_footer_columns($cfg) as $key => $column) :
                    $field = 'footer_columns[' . $key . ']';
                ?>
                    <fieldset class="pa-footer-admin-col" style="margin:12px 0;padding:16px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;">
                        <legend><?php echo esc_html($column['title'] ?: 'Kolom Footer'); ?></legend>
                        <label>Judul kolom <input class="regular-text" type="text" name="<?php echo esc_attr($field . '[title]'); ?>" value="<?php echo esc_attr($column['title']); ?>"></label>
                        <div class="pa-footer-admin-links">
                            <?php foreach ($column['links'] as [$name, $url]) : ?>
                                <p><input type="text" name="<?php echo esc_attr($field . '[label][]'); ?>" aria-label="Nama tautan" value="<?php echo esc_attr($name); ?>">
                                    <input class="regular-text" type="text" name="<?php echo esc_attr($field . '[url][]'); ?>" aria-label="Alamat tautan" value="<?php echo esc_attr($url); ?>">
                                    <button type="button" class="button pa-footer-remove-link">Hapus tautan</button></p>
                            <?php endforeach; ?>
                        </div>
                        <template><p><input type="text" name="<?php echo esc_attr($field . '[label][]'); ?>" aria-label="Nama tautan" placeholder="Nama tautan">
                            <input class="regular-text" type="text" name="<?php echo esc_attr($field . '[url][]'); ?>" aria-label="Alamat tautan" placeholder="https://… atau /halaman/">
                            <button type="button" class="button pa-footer-remove-link">Hapus tautan</button></p></template>
                        <button type="button" class="button pa-footer-add-link">Tambah tautan</button>
                    </fieldset>
                <?php endforeach; ?>
                <table class="form-table">
                    <?php foreach ($footerLabelFields as $key => $label) : ?>
                        <tr><th scope="row"><label for="pa-footer-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th><td>
                            <input id="pa-footer-<?php echo esc_attr($key); ?>" type="text" name="footer_labels[<?php echo esc_attr($key); ?>]" class="regular-text" value="<?php echo esc_attr($footerLabels[$key]); ?>">
                        </td></tr>
                    <?php endforeach; ?>
                </table>
                <?php submit_button('Simpan Footer'); ?>
            </form>
            <script>
                document.getElementById('pa-footer-settings').addEventListener('click', function (event) {
                    if (event.target.matches('.pa-footer-add-link')) {
                        var col = event.target.closest('fieldset');
                        var fields = col.querySelector('.pa-footer-admin-links');
                        fields.appendChild(col.querySelector('template').content.cloneNode(true));
                        fields.lastElementChild.querySelector('input').focus();
                    } else if (event.target.matches('.pa-footer-remove-link')) {
                        var add = event.target.closest('fieldset').querySelector('.pa-footer-add-link');
                        event.target.closest('p').remove();
                        add.focus();
                    }
                });
            </script>

        <?php elseif ($activeTab === 'homepage') :
            $homeDiag      = pa_sinova_front_page_diagnostics();
            $homeBlocks    = pa_sinova_get_home_blocks();
            $blkCatalog    = pa_sinova_home_block_catalog();
            $homeGlobals   = array(
                'sipp_slide_url'     => (string) ($cfg['sipp_slide_url'] ?? ''),
                'home_show_ticker'   => (string) ($cfg['home_show_ticker'] ?? '1'),
                'home_ticker_label'  => (string) ($cfg['home_ticker_label'] ?? 'INFO LAYANAN'),
                'home_ticker_text'   => (string) ($cfg['home_ticker_text'] ?? ''),
                'home_hero_kicker'   => (string) ($cfg['home_hero_kicker'] ?? ''),
                'home_hero_title'    => (string) ($cfg['home_hero_title'] ?? ''),
                'home_hero_lead'     => (string) ($cfg['home_hero_lead'] ?? ''),
                'hero_layout'        => function_exists('pa_sinova_normalize_hero_layout') ? pa_sinova_normalize_hero_layout((string) ($cfg['hero_layout'] ?? 'split')) : (string) ($cfg['hero_layout'] ?? 'split'),
                'services_style'     => (string) ($cfg['services_style'] ?? 'cards'),
                'hero_pattern'         => (string) ($cfg['hero_pattern'] ?? 'islamic'),
                'hero_photo_url'       => (string) ($cfg['hero_photo_url'] ?? ''),
                'hero_photo_caption'   => (string) ($cfg['hero_photo_caption'] ?? 'Gedung Pelayanan Terpadu Satu Pintu (PTSP) & Ruang Sidang'),
                'hero_overlay_color'   => function_exists('pa_sinova_sanitize_hex_color') ? pa_sinova_sanitize_hex_color((string) ($cfg['hero_overlay_color'] ?? ''), '') : '',
                'hero_overlay_opacity' => max(0, min(95, (int) ($cfg['hero_overlay_opacity'] ?? 72))),
                'home_survey_period'   => (string) ($cfg['home_survey_period'] ?? 'Triwulan III'),
                'home_survey_grade'  => (string) ($cfg['home_survey_grade'] ?? '★ Mutu A (Sangat Baik)'),
                'home_survey_skm'           => (string) ($cfg['home_survey_skm'] ?? '4.00 / 4.00'),
                'home_survey_spak'          => (string) ($cfg['home_survey_spak'] ?? '4.00 / 4.00'),
                'home_survey_spkp'          => (string) ($cfg['home_survey_spkp'] ?? '4.00 / 4.00'),
                'leader_display_mode'       => (string) ($cfg['leader_display_mode'] ?? 'single'),
                'leader_coverflow_limit'    => max(3, min(25, (int) ($cfg['leader_coverflow_limit'] ?? 9))),
                'leader_coverflow_title'    => (string) ($cfg['leader_coverflow_title'] ?? ''),
                'leader_coverflow_subtitle' => (string) ($cfg['leader_coverflow_subtitle'] ?? ''),
            );
        ?>
            <?php if (empty($homeDiag['is_active'])) : ?>
                <?php if (!empty($homeDiag['elementor_override'])) : ?>
                    <div class="pa-adm-banner pa-adm-banner-danger">
                        <span>
                            <strong>Halaman Beranda masih dikendalikan oleh Elementor!</strong>
                            Laman depan aktif (<em><?php echo esc_html($homeDiag['front_title'] ?: 'Beranda'); ?></em>, #<?php echo (int) $homeDiag['front_id']; ?>) masih memakai mode Elementor sehingga perubahan di editor grid ini belum muncul di website publik.
                        </span>
                        <form method="post" style="margin:0;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="activate_dynamic_home">
                            <button type="submit" class="button button-primary button-small">Nonaktifkan Elementor di Beranda &amp; Aktifkan Beranda Dinamis (1-Klik)</button>
                        </form>
                    </div>
                <?php elseif (($homeDiag['show_on_front'] ?? '') !== 'page') : ?>
                    <div class="pa-adm-banner pa-adm-banner-warn">
                        <span><strong>Pengaturan Membaca WordPress masih "Pos Terbaru".</strong> Halaman Beranda Dinamis belum dijadikan halaman depan situs sehingga susunan 12 kolom di bawah belum tampil.</span>
                        <form method="post" style="margin:0;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="activate_dynamic_home">
                            <button type="submit" class="button button-primary button-small">Aktifkan Beranda Dinamis (1-Klik)</button>
                        </form>
                    </div>
                <?php else : ?>
                    <div class="pa-adm-banner pa-adm-banner-warn">
                        <span>
                            <?php if (!empty($homeDiag['other_builder'])) : ?>
                                <strong>Halaman Beranda masih dikendalikan <?php echo esc_html($homeDiag['other_builder']); ?>.</strong>
                            <?php else : ?>
                                <strong>Halaman Beranda belum memakai shortcode <code>[pa_sinova_beranda]</code>.</strong>
                            <?php endif; ?>
                            Aktifkan Beranda Dinamis agar susunan 12 kolom di bawah langsung tampil di halaman depan.
                        </span>
                        <form method="post" style="margin:0;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="activate_dynamic_home">
                            <button type="submit" class="button button-primary button-small">Aktifkan Beranda Dinamis (1-Klik)</button>
                        </form>
                    </div>
                <?php endif; ?>
            <?php else : ?>
                <div class="pa-adm-banner pa-adm-banner-ok">
                    <span>
                        <strong>✔ Beranda Dinamis Aktif</strong> · Halaman Depan: <em><?php echo esc_html($homeDiag['front_title'] ?: 'Beranda'); ?></em> (#<?php echo (int) $homeDiag['front_id']; ?>)
                        <?php if (!empty($homeDiag['canvas_template'])) : ?>
                            · <em>Catatan: template laman memakai Elementor Canvas/Full Width.</em>
                        <?php endif; ?>
                    </span>
                    <?php if (!empty($homeDiag['canvas_template'])) : ?>
                        <form method="post" style="margin:0;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="activate_dynamic_home">
                            <button type="submit" class="button button-small">Reset Template ke Standar (1-Klik)</button>
                        </form>
                    <?php elseif (!empty($homeDiag['front_edit_url'])) : ?>
                        <a class="button button-small" href="<?php echo esc_url($homeDiag['front_edit_url']); ?>">Lihat Laman Depan</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($homeDiag['adoption_mode'])) : ?>
                <div class="pa-adm-banner pa-adm-banner-info">
                    <span><strong>Mode Adopsi Situs Lama sedang aktif:</strong> Header, menu navigasi, dan footer tetap mengikuti tema/desain lama, sedangkan isi grid ini tampil di beranda bila Beranda Dinamis aktif.</span>
                    <a class="button button-small" href="<?php echo esc_url($tabBaseUrl . 'migration'); ?>">Kelola Mode Adopsi</a>
                </div>
            <?php endif; ?>
            <?php
            $hpTpDiag = function_exists('pa_sinova_third_party_migration_diagnostics') ? pa_sinova_third_party_migration_diagnostics() : array();
            if (!empty($homeDiag['has_beranda_backup'])) : ?>
                <div class="pa-adm-banner pa-adm-banner-ok">
                    <span><strong>Cadangan Beranda Lama Tersedia:</strong> Konten, template, &amp; pengaturan depan sebelum aktivasi Beranda Dinamis tersimpan aman.</span>
                    <form method="post" style="margin:0;" onsubmit="return confirm('Pulihkan halaman Beranda lama dari cadangan?');">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="restore_previous_beranda">
                        <input type="hidden" name="return_tab" value="homepage">
                        <button type="submit" class="button button-small">↺ Pulihkan Beranda Lama</button>
                    </form>
                </div>
            <?php endif; ?>
            <?php if (!empty($homeDiag['elementor_inner_count'])) : ?>
                <div class="pa-adm-banner pa-adm-banner-warn">
                    <span><strong>Masih ada <?php echo (int) $homeDiag['elementor_inner_count']; ?> halaman dalam memakai Elementor.</strong> Jangan nonaktifkan plugin Elementor sebelum halaman-halaman tersebut selesai dipindahkan.</span>
                    <a class="button button-small" href="<?php echo esc_url($tabBaseUrl . 'migration'); ?>">Lihat Rincian Migrasi</a>
                </div>
            <?php endif; ?>
            <?php if (!empty($hpTpDiag['recommend_csp_compat']) && ($hpTpDiag['effective_csp_mode'] ?? 'compat') === 'strict') : ?>
                <div class="pa-adm-banner pa-adm-banner-warn">
                    <span><strong>Perhatian Konflik CSP &amp; Plugin Lama:</strong> Masih terdeteksi <?php echo (int) ($hpTpDiag['total_third_party'] ?? 0); ?> plugin pihak ketiga<?php echo !empty($hpTpDiag['builders']) ? ' (' . esc_html(implode(', ', (array) $hpTpDiag['builders'])) . ')' : ''; ?> sementara CSP aktif dalam mode <code>Strict</code>. Disarankan memakai <strong>CSP Mode Compat</strong> selama masa transisi.</span>
                    <form method="post" style="margin:0;">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="set_csp_compat_transition">
                        <input type="hidden" name="return_tab" value="homepage">
                        <button type="submit" class="button button-secondary button-small">Aktifkan CSP Mode Compat</button>
                    </form>
                </div>
            <?php endif; ?>

            <?php
            $themeCatalog    = function_exists('pa_sinova_theme_presets_catalog') ? pa_sinova_theme_presets_catalog() : array();
            $activeThemeKey  = sanitize_key((string) ($cfg['active_theme_preset'] ?? 'custom'));
            if (!isset($themeCatalog[$activeThemeKey])) {
                $activeThemeKey = 'custom';
            }
            $customSnap        = get_option('pa_sinova_custom_theme_snapshot', array());
            $hasCustomSnap     = is_array($customSnap) && !empty($customSnap['blocks']);
            $customSnapDiffers = false;
            if ($hasCustomSnap && function_exists('pa_sinova_capture_current_theme_state')) {
                $curStateNow  = pa_sinova_capture_current_theme_state();
                $snapVisNorm  = array();
                $snapVisRaw   = is_array($customSnap['visual'] ?? null) ? $customSnap['visual'] : array();
                $visKeysList  = function_exists('pa_sinova_theme_visual_keys') ? pa_sinova_theme_visual_keys() : array();
                foreach ($visKeysList as $vk) {
                    if (array_key_exists($vk, $snapVisRaw)) {
                        $snapVisNorm[$vk] = function_exists('pa_sinova_sanitize_visual_setting_value')
                            ? pa_sinova_sanitize_visual_setting_value($vk, $snapVisRaw[$vk])
                            : $snapVisRaw[$vk];
                    } else {
                        $snapVisNorm[$vk] = $curStateNow['visual'][$vk] ?? '';
                    }
                }
                $snapBlksNorm      = function_exists('pa_sinova_sanitize_home_blocks') ? pa_sinova_sanitize_home_blocks($customSnap['blocks'], true) : $customSnap['blocks'];
                $customSnapDiffers = (wp_json_encode($curStateNow['blocks']) !== wp_json_encode($snapBlksNorm))
                    || (wp_json_encode($curStateNow['visual']) !== wp_json_encode($snapVisNorm));
            }
            $homeBak       = get_option('pa_sinova_home_blocks_backup', array());
            $hasHomeBak    = is_array($homeBak) && !empty($homeBak['blocks']);
            $themeHistory  = function_exists('pa_sinova_get_theme_history') ? pa_sinova_get_theme_history() : array();
            $exportThemeProfileUrl = admin_url('admin.php?page=pa-sinova-starter&pa_sinova_export=theme_profile&_wpnonce=' . rawurlencode(wp_create_nonce('pa_sinova_export_nonce')));

            $curNavbar  = (string) ($cfg['navbar_style'] ?? 'classic');
            $curHdrTop  = (string) ($cfg['header_top_style'] ?? 'emerald');
            $curPalette = (string) ($cfg['accent_palette'] ?? 'gold');
            $curHeroLay = (string) ($homeGlobals['hero_layout'] ?? 'split');
            $curHeroPat = (string) ($homeGlobals['hero_pattern'] ?? 'islamic');
            $curSvcSty  = (string) ($homeGlobals['services_style'] ?? 'cards');
            $curSchSty  = (string) ($cfg['schedule_style'] ?? 'classic');
            $curLdrMode = (string) ($cfg['leader_display_mode'] ?? 'single');
            $curScroll  = (string) ($cfg['home_scroll_fx'] ?? 'subtle');
            $heroLayCat = function_exists('pa_sinova_hero_layout_catalog') ? pa_sinova_hero_layout_catalog() : array();
            $heroPatCat = function_exists('pa_sinova_hero_pattern_catalog') ? pa_sinova_hero_pattern_catalog() : array();
            $svcStyCat  = function_exists('pa_sinova_services_style_catalog') ? pa_sinova_services_style_catalog() : array();
            ?>

            <section class="pa-preset-hub" aria-label="Pilihan 5 Paket Tampilan Beranda">
                <div class="pa-preset-head">
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                        <strong style="font-size:14.5px;color:#043927;">Pilih Paket Tampilan Beranda</strong>
                        <?php echo pa_sinova_info_tip('Satker bebas berganti tampilan lintas versi (Altair v1/v2, Baham v2.6, Canopus v3.1, Sirius v3.2, & Custom Satker). Slide Hero, URL SIPP, blok kustom, menu navigasi, berita, & arsip dokumen tetap aman dipertahankan, dan 5 riwayat terakhir dicadangkan otomatis.', 'Info Paket Tampilan'); ?>
                    </div>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                        <?php if ($hasHomeBak) : ?>
                            <form method="post" style="margin:0;" onsubmit="return confirm('Pulihkan tata letak Beranda sebelumnya (<?php echo esc_js((string) ($homeBak['saved_at'] ?? 'cadangan')); ?>)?');">
                                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                <input type="hidden" name="pa_sinova_action" value="restore_home_blocks_backup">
                                <button type="submit" class="button button-small" style="border-color:#C9A227;color:#043927;font-weight:700;">↺ Pulihkan Sebelumnya</button>
                            </form>
                        <?php endif; ?>
                        <a href="<?php echo esc_url($tabBaseUrl . 'menus'); ?>" class="button button-small">Menu &amp; Sub-Menu ↗</a>
                        <a href="<?php echo esc_url($tabBaseUrl . 'settings#pa-footer-section'); ?>" class="button button-small">Identitas &amp; Footer ↗</a>
                    </div>
                </div>

                <div class="pa-theme-grid">
                    <?php foreach (array('altair', 'baham', 'canopus', 'sirius', 'custom') as $tKey) :
                        if (empty($themeCatalog[$tKey])) {
                            continue;
                        }
                        $pr      = $themeCatalog[$tKey];
                        $isAct   = ($tKey === $activeThemeKey);
                        $isCustomModified = ($tKey === 'custom' && $isAct && $hasCustomSnap && $customSnapDiffers);
                        $badgeTx = $isCustomModified ? 'MODIFIKASI AKTIF' : ($isAct ? '✓ AKTIF' : (string) ($pr['badge'] ?? ''));
                        $tipTxt  = (string) ($pr['tip'] ?? '');
                    ?>
                        <div class="pa-theme-card<?php echo $isAct ? ' is-active' : ''; ?>" title="<?php echo esc_attr($tipTxt); ?>">
                            <div>
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:8px;">
                                    <span class="pa-preset-badge" style="<?php echo $isCustomModified ? 'background:#fef3c7;color:#92400e;' : ($isAct ? 'background:#056e4f;color:#fff;' : ($tKey === 'canopus' ? 'background:#fef3c7;color:#92400e;' : ($tKey === 'sirius' ? 'background:#d1fae5;color:#065f46;' : 'background:#e2e8f0;color:#334155;'))); ?>"><?php echo esc_html($badgeTx); ?></span>
                                    <?php echo pa_sinova_info_tip($tipTxt, 'Info ' . $pr['label']); ?>
                                </div>
                                <div class="pa-twf is-<?php echo esc_attr($tKey); ?>" aria-hidden="true">
                                    <div class="pa-twf-nav"></div>
                                    <div class="pa-twf-hero"><span class="pa-twf-hero-pill"></span></div>
                                    <?php if ($tKey === 'canopus') : ?>
                                        <div class="pa-twf-band"><span class="pa-twf-cell"></span><span class="pa-twf-cell"></span><span class="pa-twf-cell"></span><span class="pa-twf-cell"></span></div>
                                    <?php elseif ($tKey === 'baham') : ?>
                                        <div class="pa-twf-svc"><span class="pa-twf-cell"></span><span class="pa-twf-cell"></span></div>
                                    <?php else : ?>
                                        <div class="pa-twf-svc"><span class="pa-twf-cell"></span><span class="pa-twf-cell"></span><span class="pa-twf-cell"></span><span class="pa-twf-cell"></span></div>
                                    <?php endif; ?>
                                </div>
                                <strong class="pa-preset-title" style="margin-top:8px;" title="<?php echo esc_attr($tipTxt); ?>"><?php echo esc_html($pr['label']); ?></strong>
                                <span style="display:block;font-size:11.5px;color:#596d63;"><?php echo esc_html($pr['sub']); ?></span>
                            </div>

                            <?php if ($tKey !== 'custom') : ?>
                                <div style="display:flex;gap:6px;align-items:center;">
                                    <?php if ($isAct) : ?>
                                        <span class="button button-small" style="background:#ecfdf5;border-color:#056e4f;color:#043927;font-weight:800;cursor:default;">✓ Aktif</span>
                                    <?php else : ?>
                                        <form method="post" style="margin:0;flex:1;" onsubmit="return confirm('Terapkan <?php echo esc_js($pr['label']); ?>? Menu navigasi &amp; konten tetap utuh, dan susunan sebelumnya otomatis dicadangkan.');">
                                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                            <input type="hidden" name="pa_sinova_action" value="apply_theme_preset">
                                            <input type="hidden" name="theme_preset" value="<?php echo esc_attr($tKey); ?>">
                                            <button type="submit" class="button button-small <?php echo $tKey === 'canopus' ? 'button-primary' : 'button-secondary'; ?>" style="width:100%;">Terapkan</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php else : ?>
                                <div>
                                    <div style="font-size:11px;color:#475569;margin-bottom:6px;">
                                        <?php echo $hasCustomSnap ? ('Potret tersimpan: ' . esc_html((string) ($customSnap['saved_at'] ?? 'Siap'))) : 'Belum ada potret tersimpan'; ?>
                                        <?php if ($isCustomModified) : ?>
                                            <span style="display:block;color:#92400e;font-weight:700;margin-top:2px;">Berbeda dengan tampilan aktif saat ini.</span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="display:flex;gap:5px;flex-wrap:wrap;align-items:center;">
                                        <?php if ($hasCustomSnap && (!$isAct || $customSnapDiffers)) : ?>
                                            <form method="post" style="margin:0;" onsubmit="return confirm('Pulihkan tata letak &amp; gaya Custom Satker tersimpan (<?php echo esc_js((string) ($customSnap['saved_at'] ?? '')); ?>)?');">
                                                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                                <input type="hidden" name="pa_sinova_action" value="apply_theme_preset">
                                                <input type="hidden" name="theme_preset" value="custom">
                                                <button type="submit" class="button button-small button-primary"><?php echo $isAct ? '↺ Pulihkan Potret' : 'Terapkan'; ?></button>
                                            </form>
                                        <?php elseif ($isAct) : ?>
                                            <span class="button button-small" style="background:#ecfdf5;border-color:#056e4f;color:#043927;font-weight:800;cursor:default;">✓ Aktif</span>
                                        <?php endif; ?>
                                        <form method="post" style="margin:0;"<?php echo $hasCustomSnap ? ' onsubmit="return confirm(\'Simpan kondisi beranda saat ini &amp; timpa potret Custom Satker tersimpan (' . esc_js((string) ($customSnap['saved_at'] ?? '')) . ')?\');"' : ''; ?>>
                                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                            <input type="hidden" name="pa_sinova_action" value="save_custom_theme_profile">
                                            <button type="submit" class="button button-small" title="Simpan kondisi beranda saat ini sebagai Profil Kustom permanen">Simpan Potret</button>
                                        </form>
                                        <a href="<?php echo esc_url($exportThemeProfileUrl); ?>" class="button button-small" title="Ekspor Profil Kustom ke berkas JSON">Ekspor</a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <details class="pa-adm-fold" style="margin-top:10px;">
                    <summary><span>Impor Profil Kustom (.json)</span><span style="font-size:11px;color:#64748b;font-weight:600;">Pindah antar satker / cadangan ▾</span></summary>
                    <div class="pa-adm-fold-body">
                        <form method="post" enctype="multipart/form-data" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="import_custom_theme_profile">
                            <input type="file" name="theme_profile_file" accept=".json,application/json" style="font-size:12px;">
                            <label style="font-size:12px;color:#334155;"><input type="checkbox" name="apply_after_import" value="1" checked> Langsung terapkan</label>
                            <button type="submit" class="button button-small button-primary">Impor JSON</button>
                        </form>
                    </div>
                </details>
                <?php if (!empty($themeHistory)) : ?>
                    <details class="pa-adm-fold" style="margin-top:8px;">
                        <summary><span>Riwayat Ganti Tampilan (Pemulihan Cepat <?php echo (int) count($themeHistory); ?>/5)</span><span style="font-size:11px;color:#64748b;font-weight:600;">Kembalikan tampilan + gaya visual sebelumnya ▾</span></summary>
                        <div class="pa-adm-fold-body">
                            <p style="margin:0 0 8px;font-size:12px;color:#475569;">Setiap kali satker berganti template atau menyimpan editor grid, potret lengkap (blok + gaya visual Header/Hero/Layanan/Warna) dicadangkan otomatis di sini.</p>
                            <table class="widefat striped" style="font-size:12px;">
                                <thead>
                                    <tr><th>Waktu</th><th>Keterangan</th><th>Paket Asal</th><th>Blok</th><th style="width:110px;">Aksi</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($themeHistory as $hItem) :
                                        $hId  = (string) ($hItem['id'] ?? '');
                                        $hPrK = sanitize_key((string) ($hItem['preset'] ?? 'custom'));
                                        $hPrL = isset($themeCatalog[$hPrK]['label']) ? (string) $themeCatalog[$hPrK]['label'] : 'Custom Satker';
                                        $hCnt = is_array($hItem['blocks'] ?? null) ? count($hItem['blocks']) : 0;
                                    ?>
                                        <tr>
                                            <td><?php echo esc_html((string) ($hItem['saved_at'] ?? '-')); ?></td>
                                            <td><?php echo esc_html((string) ($hItem['label'] ?? 'Cadangan Tampilan')); ?></td>
                                            <td><code><?php echo esc_html($hPrL); ?></code></td>
                                            <td><?php echo (int) $hCnt; ?> blok</td>
                                            <td>
                                                <?php if ($hId !== '') : ?>
                                                    <form method="post" style="margin:0;" onsubmit="return confirm('Pulihkan tampilan &amp; gaya visual dari riwayat <?php echo esc_js((string) ($hItem['saved_at'] ?? '')); ?>?');">
                                                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                                        <input type="hidden" name="pa_sinova_action" value="restore_theme_history_item">
                                                        <input type="hidden" name="history_id" value="<?php echo esc_attr($hId); ?>">
                                                        <button type="submit" class="button button-small">↺ Pulihkan</button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </details>
                <?php endif; ?>
            </section>

            <section class="pa-preset-hub" aria-label="Alur Gaya Cepat Dari Header Sampai Footer">
                <div class="pa-preset-head" style="margin-bottom:8px;">
                    <div style="display:flex;align-items:center;gap:6px;">
                        <strong style="font-size:13.5px;color:#043927;">Alur Cepat Beranda (Header → Hero → Layanan → Pimpinan → Scroll)</strong>
                        <?php echo pa_sinova_info_tip('Sesuaikan tampilan tiap zona utama secara berurutan dari atas ke bawah. Menu navigasi & dokumen tetap aman.', 'Info Alur Cepat'); ?>
                    </div>
                    <a href="<?php echo esc_url($tabBaseUrl . 'settings#pa-footer-section'); ?>" class="button button-small">Atur Footer ↗</a>
                </div>
                <form method="post" class="pa-quick-flow" style="margin-bottom:0;">
                    <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                    <input type="hidden" name="pa_sinova_action" value="save_home_quick_styles">
                    <div class="pa-qf-item">
                        <label for="pa-qf-navbar">1. Header <?php echo pa_sinova_info_tip('Pilih Klasik Zamrud 2 baris, Putih Bersih Rata Kiri (gaya Sirius), atau Logo Tengah ala Mahkamah Agung RI (Canopus).', 'Info Header'); ?></label>
                        <select id="pa-qf-navbar" name="navbar_style">
                            <option value="classic" <?php selected($curNavbar, 'classic'); ?>>Klasik 2 Baris</option>
                            <option value="clean_flat" <?php selected($curNavbar, 'clean_flat'); ?>>Putih Bersih Rata Kiri (Sirius)</option>
                            <option value="ma_centered" <?php selected($curNavbar, 'ma_centered'); ?>>Logo Tengah (Khusus Gaya Canopus)</option>
                        </select>
                    </div>
                    <div class="pa-qf-item">
                        <label for="pa-qf-hdrtop">1b. Warna Header <?php echo pa_sinova_info_tip('Pilih header Zamrud gelap permanen atau Putih Bersih di Mode Terang yang otomatis kembali hijau zamrud saat Dark Mode aktif.', 'Info Warna Header'); ?></label>
                        <select id="pa-qf-hdrtop" name="header_top_style">
                            <option value="emerald" <?php selected($curHdrTop, 'emerald'); ?>>Hijau Zamrud</option>
                            <option value="white_auto_dark" <?php selected($curHdrTop, 'white_auto_dark'); ?>>Putih (Dark Mode Hijau)</option>
                        </select>
                    </div>
                    <div class="pa-qf-item">
                        <label for="pa-qf-palette">2. Palet Aksen <?php echo pa_sinova_info_tip('Palet warna resmi Badilag: Zamrud-Emas, Hijau-Oranye #ff9900, atau Zamrud-Perak.', 'Info Palet'); ?></label>
                        <select id="pa-qf-palette" name="accent_palette">
                            <option value="gold" <?php selected($curPalette, 'gold'); ?>>Zamrud &amp; Emas</option>
                            <option value="badilag_orange" <?php selected($curPalette, 'badilag_orange'); ?>>Badilag (#056e4f / #ff9900)</option>
                            <option value="emerald_silver" <?php selected($curPalette, 'emerald_silver'); ?>>Zamrud &amp; Perak</option>
                        </select>
                    </div>
                    <div class="pa-qf-item">
                        <label for="pa-qf-hero">3. Gaya Hero <?php echo pa_sinova_info_tip('Split foto gedung, Slider Editorial penuh (Canopus), atau Hero klasik rata tengah.', 'Info Hero'); ?></label>
                        <select id="pa-qf-hero" name="hero_layout">
                            <?php foreach ($heroLayCat as $hlKey => $hlLbl) : ?>
                                <option value="<?php echo esc_attr($hlKey); ?>" <?php selected($curHeroLay, $hlKey); ?>><?php echo esc_html($hlLbl); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="pa-qf-item">
                        <label for="pa-qf-pattern">4. Motif Hero <?php echo pa_sinova_info_tip('9 pilihan motif arsitektural ringan SVG/CSS di latar belakang Hero.', 'Info Motif'); ?></label>
                        <select id="pa-qf-pattern" name="hero_pattern">
                            <?php foreach ($heroPatCat as $hpKey => $hpMeta) : ?>
                                <option value="<?php echo esc_attr($hpKey); ?>" <?php selected($curHeroPat, $hpKey); ?>><?php echo esc_html($hpMeta['label']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="pa-qf-item">
                        <label for="pa-qf-svc">5. Pintasan Layanan <?php echo pa_sinova_info_tip('7 gaya Pintasan Layanan Utama termasuk Clean Civic, The Judicial Registry, Ledger 01–08, & Band Zamrud Canopus.', 'Info Layanan'); ?></label>
                        <select id="pa-qf-svc" name="services_style">
                            <?php foreach ($svcStyCat as $ssKey => $ssLbl) : ?>
                                <option value="<?php echo esc_attr($ssKey); ?>" <?php selected($curSvcSty, $ssKey); ?>><?php echo esc_html($ssLbl); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="pa-qf-item">
                        <label for="pa-qf-sch">5b. Jadwal Sidang <?php echo pa_sinova_info_tip('Kartu Grid Klasik atau Feed Sidang Bersih (Lencana Tanggal + Scroll Otomatis Halus).', 'Info Jadwal Sidang'); ?></label>
                        <select id="pa-qf-sch" name="schedule_style">
                            <option value="classic" <?php selected($curSchSty, 'classic'); ?>>Kartu Klasik</option>
                            <option value="clean_feed" <?php selected($curSchSty, 'clean_feed'); ?>>Clean Feed Berjalan</option>
                        </select>
                    </div>
                    <div class="pa-qf-item">
                        <label for="pa-qf-ldr">6. Pimpinan <?php echo pa_sinova_info_tip('Kartu tunggal Ketua PA atau galeri Coverflow 3D jajaran pimpinan/pegawai.', 'Info Pimpinan'); ?></label>
                        <select id="pa-qf-ldr" name="leader_display_mode">
                            <option value="single" <?php selected($curLdrMode, 'single'); ?>>Kartu Tunggal</option>
                            <option value="coverflow_pimpinan" <?php selected($curLdrMode, 'coverflow_pimpinan'); ?>>Coverflow Pimpinan</option>
                            <option value="coverflow_pegawai" <?php selected($curLdrMode, 'coverflow_pegawai'); ?>>Coverflow Pegawai</option>
                        </select>
                    </div>
                    <div class="pa-qf-item">
                        <label for="pa-qf-fx">7. Efek Scroll <?php echo pa_sinova_info_tip('Animasi ringan GPU saat pengunjung menggulir halaman beranda.', 'Info Scroll'); ?></label>
                        <select id="pa-qf-fx" name="home_scroll_fx">
                            <option value="subtle" <?php selected($curScroll, 'subtle'); ?>>Halus &amp; Ringan</option>
                            <option value="parallax" <?php selected($curScroll, 'parallax'); ?>>Parallax Dinamis</option>
                            <option value="reveal" <?php selected($curScroll, 'reveal'); ?>>Muncul Lembut</option>
                            <option value="off" <?php selected($curScroll, 'off'); ?>>Statis (Nonaktif)</option>
                        </select>
                    </div>
                    <div class="pa-qf-item">
                        <button type="submit" class="button button-primary" style="width:100%;">Simpan Gaya</button>
                    </div>
                </form>
            </section>

            <div class="pa-ticker-admin-bar">
                <label style="font-weight:700;font-size:12.5px;display:inline-flex;align-items:center;gap:6px;white-space:nowrap;">
                    <input type="checkbox" id="pa-gb-top-show-ticker" <?php checked($homeGlobals['home_show_ticker'] !== '0'); ?>>
                    Pita Teks Berjalan
                    <?php echo pa_sinova_info_tip('Teks Info Layanan berjalan halus otomatis di bagian atas Beranda. Ikut tersimpan saat klik Simpan Tampilan Beranda di bawah.', 'Info teks berjalan'); ?>
                </label>
                <input type="text" id="pa-gb-top-ticker-lbl" value="<?php echo esc_attr($homeGlobals['home_ticker_label']); ?>" placeholder="INFO LAYANAN" aria-label="Label Pita Info">
                <input type="text" id="pa-gb-top-ticker-txt" value="<?php echo esc_attr($homeGlobals['home_ticker_text']); ?>" placeholder="Teks informasi berjalan di Beranda..." aria-label="Teks Berjalan Info Layanan">
            </div>
            <div id="pa-ticker-live-prev" class="pa-ticker-live-prev" <?php echo ($homeGlobals['home_show_ticker'] === '0' || trim($homeGlobals['home_ticker_text']) === '') ? 'hidden' : ''; ?> aria-label="Pratinjau langsung pita teks berjalan">
                <span class="pa-ticker-live-tag" id="pa-tlp-tag"><?php echo esc_html($homeGlobals['home_ticker_label'] ?: 'INFO LAYANAN'); ?></span>
                <div class="pa-ticker-live-vp">
                    <div class="pa-ticker-live-trk">
                        <span class="pa-ticker-live-txt" id="pa-tlp-t1"><?php echo esc_html($homeGlobals['home_ticker_text']); ?></span>
                        <span class="pa-ticker-live-txt" id="pa-tlp-t2" aria-hidden="true"><?php echo esc_html($homeGlobals['home_ticker_text']); ?></span>
                    </div>
                </div>
                <span style="font-size:11px;font-weight:700;color:#056e4f;white-space:nowrap;">Pratinjau</span>
            </div>

            <div class="pa-grid-toolbar">
                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                    <select id="pa-gb-add-type" aria-label="Pilih jenis blok" style="min-width:210px;">
                        <?php foreach ($blkCatalog as $bk => $bm) : ?>
                            <option value="<?php echo esc_attr($bk); ?>"><?php echo esc_html($bm['icon'] . ' ' . $bm['label']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" id="pa-gb-add-btn" class="button">+ Tambah Blok</button>
                    <?php echo pa_sinova_info_tip('Seret kotak untuk pindah kolom/baris. Tarik sudut kanan bawah kotak untuk atur lebar (2–12 kolom) dan tinggi. Klik ikon pensil untuk ubah isi blok.', 'Cara pakai editor grid'); ?>
                </div>
                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                    <form method="post" style="margin:0;" onsubmit="return confirm('Kembalikan tata letak Beranda ke susunan standar 12 kolom?');">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="reset_home_grid">
                        <button type="submit" class="button">Reset Standar</button>
                    </form>
                    <form method="post" id="pa-gb-save-form" style="margin:0;">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="save_home_grid">
                        <input type="hidden" name="pa_home_blocks_json" id="pa-gb-json-input" value="">
                        <input type="hidden" name="home_show_ticker" id="pa-gb-h-show-ticker" value="<?php echo esc_attr($homeGlobals['home_show_ticker']); ?>">
                        <input type="hidden" name="home_ticker_label" id="pa-gb-h-ticker-lbl" value="<?php echo esc_attr($homeGlobals['home_ticker_label']); ?>">
                        <input type="hidden" name="home_ticker_text" id="pa-gb-h-ticker" value="<?php echo esc_attr($homeGlobals['home_ticker_text']); ?>">
                        <input type="hidden" name="home_hero_kicker" id="pa-gb-h-kicker" value="<?php echo esc_attr($homeGlobals['home_hero_kicker']); ?>">
                        <input type="hidden" name="home_hero_title" id="pa-gb-h-title" value="<?php echo esc_attr($homeGlobals['home_hero_title']); ?>">
                        <input type="hidden" name="home_hero_lead" id="pa-gb-h-lead" value="<?php echo esc_attr($homeGlobals['home_hero_lead']); ?>">
                        <input type="hidden" name="hero_layout" id="pa-gb-h-layout" value="<?php echo esc_attr($homeGlobals['hero_layout']); ?>">
                        <input type="hidden" name="hero_pattern" id="pa-gb-h-pattern" value="<?php echo esc_attr($homeGlobals['hero_pattern']); ?>">
                        <input type="hidden" name="hero_photo_url" id="pa-gb-h-photo" value="<?php echo esc_attr($homeGlobals['hero_photo_url']); ?>">
                        <input type="hidden" name="hero_photo_caption" id="pa-gb-h-pcap" value="<?php echo esc_attr($homeGlobals['hero_photo_caption']); ?>">
                        <input type="hidden" name="hero_overlay_color" id="pa-gb-h-ov-color" value="<?php echo esc_attr($homeGlobals['hero_overlay_color']); ?>">
                        <input type="hidden" name="hero_overlay_opacity" id="pa-gb-h-ov-opacity" value="<?php echo esc_attr((string) $homeGlobals['hero_overlay_opacity']); ?>">
                        <input type="hidden" name="home_survey_period" id="pa-gb-h-sper" value="<?php echo esc_attr($homeGlobals['home_survey_period']); ?>">
                        <input type="hidden" name="home_survey_grade" id="pa-gb-h-sgrd" value="<?php echo esc_attr($homeGlobals['home_survey_grade']); ?>">
                        <input type="hidden" name="home_survey_skm" id="pa-gb-h-skm" value="<?php echo esc_attr($homeGlobals['home_survey_skm']); ?>">
                        <input type="hidden" name="home_survey_spak" id="pa-gb-h-spak" value="<?php echo esc_attr($homeGlobals['home_survey_spak']); ?>">
                        <input type="hidden" name="home_survey_spkp" id="pa-gb-h-spkp" value="<?php echo esc_attr($homeGlobals['home_survey_spkp']); ?>">
                        <input type="hidden" name="leader_display_mode" id="pa-gb-h-ldr-mode" value="<?php echo esc_attr($homeGlobals['leader_display_mode']); ?>">
                        <input type="hidden" name="leader_coverflow_limit" id="pa-gb-h-ldr-limit" value="<?php echo esc_attr((string) $homeGlobals['leader_coverflow_limit']); ?>">
                        <input type="hidden" name="leader_coverflow_title" id="pa-gb-h-ldr-title" value="<?php echo esc_attr($homeGlobals['leader_coverflow_title']); ?>">
                        <input type="hidden" name="leader_coverflow_subtitle" id="pa-gb-h-ldr-sub" value="<?php echo esc_attr($homeGlobals['leader_coverflow_subtitle']); ?>">
                        <button type="submit" id="pa-gb-save-btn" class="button button-primary">Simpan Tampilan Beranda</button>
                    </form>
                </div>
            </div>

            <div class="pa-grid-board-wrap">
                <div class="pa-grid-col-nums" aria-hidden="true">
                    <?php for ($ci = 1; $ci <= 12; $ci++) : ?><span><?php echo (int) $ci; ?></span><?php endfor; ?>
                </div>
                <div class="pa-grid-canvas" id="pa-gb-canvas" aria-label="Kanvas Editor Grid 12 Kolom Beranda"></div>
            </div>

            <div style="background:#fff;border:1px solid #cbd5e1;border-radius:12px;padding:14px 16px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                    <h2 style="margin:0;font-size:15px;color:#043927;">Daftar Tampilan</h2>
                    <span class="pa-adm-tip" tabindex="0" data-tip="SK 2722/2026 Bab III huruf C: jaga beranda tetap ringkas, jadwal sidang & SIPP mudah ditemukan, hindari animasi berat." aria-label="Catatan SK 2722">i</span>
                </div>
                <table class="widefat striped" id="pa-gb-list-table">
                    <thead>
                        <tr><th>Tampilan</th><th>Jenis</th><th>Posisi</th><th>Ukuran</th><th>Status</th><th style="width:165px;">Aksi</th></tr>
                    </thead>
                    <tbody id="pa-gb-tbody"></tbody>
                </table>
            </div>

            <dialog id="pa-grid-edit-dlg" closedby="any" aria-labelledby="pa-grid-edit-title">
                <div class="pa-dlg-head">
                    <h2 id="pa-grid-edit-title">Ubah Blok Beranda</h2>
                    <form method="dialog" style="margin:0;"><button type="submit" class="button button-small" aria-label="Tutup dialog">✕</button></form>
                </div>
                <div class="pa-dlg-body">
                    <input type="hidden" id="pa-ed-id">
                    <div class="pa-dlg-field">
                        <label for="pa-ed-title">Judul Blok</label>
                        <input type="text" id="pa-ed-title">
                    </div>
                    <div class="pa-dlg-grid4">
                        <div class="pa-dlg-field"><label for="pa-ed-x">Kolom (1–12)</label><input type="number" id="pa-ed-x" min="1" max="12"></div>
                        <div class="pa-dlg-field"><label for="pa-ed-y">Baris</label><input type="number" id="pa-ed-y" min="1" max="40"></div>
                        <div class="pa-dlg-field"><label for="pa-ed-w">Lebar (2–12)</label><input type="number" id="pa-ed-w" min="2" max="12"></div>
                        <div class="pa-dlg-field"><label for="pa-ed-h">Tinggi (1–4)</label><input type="number" id="pa-ed-h" min="1" max="4"></div>
                    </div>

                    <div id="pa-ed-sec-hero" hidden>
                        <div class="pa-dlg-field"><label><input type="checkbox" id="pa-ed-show-ticker" value="1"> Tampilkan Pita Ticker Info</label></div>
                        <div class="pa-dlg-field"><label for="pa-ed-ticker">Teks Ticker</label><textarea id="pa-ed-ticker" rows="2"></textarea></div>
                        <div class="pa-dlg-grid4" style="grid-template-columns:1fr 1fr;">
                            <div class="pa-dlg-field">
                                <label for="pa-ed-hlayout">Gaya Tampilan Hero</label>
                                <select id="pa-ed-hlayout">
                                    <?php foreach ((function_exists('pa_sinova_hero_layout_catalog') ? pa_sinova_hero_layout_catalog() : array()) as $hlKey => $hlLbl) : ?>
                                        <option value="<?php echo esc_attr($hlKey); ?>"><?php echo esc_html($hlLbl); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="pa-dlg-field">
                                <label for="pa-ed-hpattern">Latar Belakang Banner Gedung</label>
                                <select id="pa-ed-hpattern">
                                    <?php foreach ((function_exists('pa_sinova_hero_pattern_catalog') ? pa_sinova_hero_pattern_catalog() : array()) as $hpKey => $hpMeta) : ?>
                                        <option value="<?php echo esc_attr($hpKey); ?>"><?php echo esc_html($hpMeta['label']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="pa-dlg-field">
                            <label for="pa-ed-hphoto">Foto Gedung Kantor Satker (Hero Split · kosongkan untuk gambar dummy bawaan)</label>
                            <div style="display:flex;gap:6px;">
                                <input type="url" id="pa-ed-hphoto" placeholder="Kosongkan untuk pakai foto gedung dummy">
                                <button type="button" class="button pa-media-pick-btn" data-target="pa-ed-hphoto">Pilih Media</button>
                            </div>
                        </div>
                        <div class="pa-dlg-field"><label for="pa-ed-hpcap">Keterangan Foto Gedung</label><input type="text" id="pa-ed-hpcap"></div>
                        <div style="margin:10px 0;padding:10px 12px;border:1px solid #d5e6dc;border-radius:10px;background:#f8fbf9;">
                            <strong style="display:block;font-size:12px;color:#043927;margin-bottom:8px;">Transparansi &amp; Warna Lapisan Slider Utama</strong>
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;align-items:center;">
                                <div class="pa-dlg-field" style="margin:0;">
                                    <label for="pa-ed-ov-opacity">Kepekatan Lapisan: <strong id="pa-ed-ov-opacity-val">72%</strong></label>
                                    <input type="range" id="pa-ed-ov-opacity" min="0" max="95" step="1" value="72" style="width:100%;">
                                </div>
                                <div class="pa-dlg-field" style="margin:0;">
                                    <label for="pa-ed-ov-color">Warna Lapisan (<code id="pa-ed-ov-color-hex">Otomatis</code>)</label>
                                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                        <input type="color" id="pa-ed-ov-color" value="#043927" style="width:44px;height:32px;padding:2px;">
                                        <label style="font-size:11.5px;font-weight:600;display:inline-flex;align-items:center;gap:4px;margin:0;"><input type="checkbox" id="pa-ed-ov-auto" value="1" checked> Otomatis</label>
                                        <button type="button" id="pa-ed-ov-reset" class="button button-small">Reset Bawaan (72%)</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div style="margin:10px 0;padding:10px 12px;border:1px solid #d5e6dc;border-radius:10px;background:#f8fbf9;">
                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;margin-bottom:6px;">
                                <strong style="font-size:12px;color:#043927;">
                                    Edit Tulisan &amp; Foto Latar Slide Hero (Editorial Slider / Split)
                                    <?php echo pa_sinova_info_tip('Pada mode Editorial Slider (Canopus), tiap baris mengatur label atas (eyebrow), judul, deskripsi, tombol CTA, tautan, serta foto latar slide (kosongkan foto slide untuk mengikuti Foto Gedung Utama). Pada mode Hero Split, foto ditampilkan sebagai slider di bingkai kanan.', 'Info Slide Hero'); ?>
                                </strong>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <button type="button" id="pa-ed-hero-sl-defaults" class="button button-small">↺ Muat 3 Slide Bawaan</button>
                                    <button type="button" id="pa-ed-hero-sl-add" class="button button-small">+ Tambah Slide Hero</button>
                                </div>
                            </div>
                            <div class="pa-dlg-field" style="margin-bottom:6px;">
                                <label for="pa-ed-hero-sl-auto">Putar Otomatis Slide Hero (detik, 0 = manual)</label>
                                <input type="number" id="pa-ed-hero-sl-auto" min="0" max="15" value="5" style="max-width:120px;">
                            </div>
                            <div id="pa-ed-hero-slides-list"></div>
                        </div>
                        <div class="pa-dlg-field"><label for="pa-ed-kicker">Label Atas Hero</label><input type="text" id="pa-ed-kicker"></div>
                        <div class="pa-dlg-field"><label for="pa-ed-htitle">Judul Utama Hero</label><input type="text" id="pa-ed-htitle"></div>
                        <div class="pa-dlg-field"><label for="pa-ed-hlead">Deskripsi Hero</label><textarea id="pa-ed-hlead" rows="2"></textarea></div>
                    </div>

                    <div id="pa-ed-sec-schedule" hidden>
                        <div class="pa-dlg-field"><label for="pa-ed-sipp-url">URL Slide Jadwal Sidang SIPP (HTTPS)</label><input type="url" id="pa-ed-sipp-url" placeholder="https://sipp.pa-satker.go.id/Slide_sidang"></div>
                        <div class="pa-dlg-field">
                            <label for="pa-ed-sched-tab">Tab Awal</label>
                            <select id="pa-ed-sched-tab">
                                <option value="auto">Otomatis (Live SIPP bila URL diisi)</option>
                                <option value="sipp">Layar Live SIPP</option>
                                <option value="agenda">Agenda Terstruktur</option>
                            </select>
                        </div>
                        <div class="pa-dlg-field"><label for="pa-ed-sched-h">Tinggi Layar (px)</label><input type="number" id="pa-ed-sched-h" min="320" max="900" value="480"></div>
                        <div class="pa-dlg-field">
                            <label for="pa-ed-sched-fit">Skala Tampilan Layar SIPP</label>
                            <select id="pa-ed-sched-fit">
                                <option value="auto">Otomatis Pas Layar (Rekomendasi)</option>
                                <option value="100">Skala Asli 100%</option>
                                <option value="75">Skala 75%</option>
                                <option value="60">Skala 60%</option>
                            </select>
                        </div>
                    </div>

                    <div id="pa-ed-sec-survey" hidden>
                        <div class="pa-dlg-field"><label for="pa-ed-sper">Periode</label><input type="text" id="pa-ed-sper"></div>
                        <div class="pa-dlg-field"><label for="pa-ed-sgrd">Predikat Mutu</label><input type="text" id="pa-ed-sgrd"></div>
                        <div class="pa-dlg-grid4" style="grid-template-columns:repeat(3,1fr);">
                            <div class="pa-dlg-field"><label for="pa-ed-skm">SKM</label><input type="text" id="pa-ed-skm"></div>
                            <div class="pa-dlg-field"><label for="pa-ed-spak">SPAK</label><input type="text" id="pa-ed-spak"></div>
                            <div class="pa-dlg-field"><label for="pa-ed-spkp">SPKP</label><input type="text" id="pa-ed-spkp"></div>
                        </div>
                        <div style="margin-top:10px;padding-top:10px;border-top:1px dashed #cbd5e1;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                            <span style="font-size:12px;color:#475569;">Ingin tempel langsung dari Survelag, lihat grafik tren, atau unggah PDF?</span>
                            <a href="<?php echo esc_url($tabBaseUrl . 'survey'); ?>" class="button button-small">✨ Pembaruan Cepat Survei →</a>
                        </div>
                    </div>

                    <div id="pa-ed-sec-count" hidden>
                        <div class="pa-dlg-field">
                            <label for="pa-ed-count" id="pa-ed-count-lbl">Jumlah Item Ditampilkan</label>
                            <input type="number" id="pa-ed-count" min="1" max="12" value="4">
                            <div id="pa-ed-count-presets" style="display:flex;flex-wrap:wrap;gap:5px;margin-top:6px;" hidden>
                                <button type="button" class="button button-small pa-ed-cnt-pre" data-cnt="5">5 perkara</button>
                                <button type="button" class="button button-small pa-ed-cnt-pre" data-cnt="7">7 perkara (Default)</button>
                                <button type="button" class="button button-small pa-ed-cnt-pre" data-cnt="10">10 perkara</button>
                                <button type="button" class="button button-small pa-ed-cnt-pre" data-cnt="15">15 perkara</button>
                                <button type="button" class="button button-small pa-ed-cnt-pre" data-cnt="20">20 perkara</button>
                                <button type="button" class="button button-small pa-ed-cnt-pre" data-cnt="25">25 perkara</button>
                            </div>
                        </div>
                    </div>

                    <div id="pa-ed-sec-news-opts" hidden>
                        <?php
                        $hubNewsCats = function_exists('get_categories')
                            ? get_categories(array('hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC'))
                            : array();
                        ?>
                        <div class="pa-dlg-grid4" style="grid-template-columns:1fr 1fr;">
                            <div class="pa-dlg-field">
                                <label for="pa-ed-news-cat-sel">Pilih Kategori WordPress</label>
                                <select id="pa-ed-news-cat-sel">
                                    <option value="">— Semua / Filter Manual di Samping —</option>
                                    <?php if (is_array($hubNewsCats)) :
                                        foreach ($hubNewsCats as $hc) :
                                            if (!is_object($hc)) continue; ?>
                                            <option value="<?php echo esc_attr((string) $hc->slug); ?>"><?php echo esc_html((string) $hc->name . ' (' . (int) $hc->count . ')'); ?></option>
                                        <?php endforeach;
                                    endif; ?>
                                </select>
                            </div>
                            <div class="pa-dlg-field">
                                <label for="pa-ed-news-cat">Filter Slug / ID Kategori (pisah koma)</label>
                                <input type="text" id="pa-ed-news-cat" placeholder="mis. berita, artikel atau kosong = semua">
                            </div>
                        </div>
                        <div class="pa-dlg-grid4" style="grid-template-columns:1fr 1fr;margin-top:8px;">
                            <div class="pa-dlg-field">
                                <label for="pa-ed-news-exclude">Kecualikan Kategori (opsional)</label>
                                <input type="text" id="pa-ed-news-exclude" placeholder="mis. pengumuman, arsip-lama">
                            </div>
                            <div class="pa-dlg-field">
                                <label for="pa-ed-news-orderby">Urutkan Berdasarkan</label>
                                <select id="pa-ed-news-orderby">
                                    <option value="date">Terbaru (Tanggal Terbit)</option>
                                    <option value="modified">Terakhir Diperbarui</option>
                                    <option value="rand">Acak</option>
                                </select>
                            </div>
                        </div>
                        <div class="pa-dlg-grid4" style="grid-template-columns:1fr 1fr 1fr;margin-top:8px;">
                            <div class="pa-dlg-field">
                                <label for="pa-ed-news-size">Ukuran Kartu Berita</label>
                                <select id="pa-ed-news-size">
                                    <option value="auto">Otomatis Adaptif (Rekomendasi v3.1)</option>
                                    <option value="compact">Ringkas 16:9 (Hemat Layar)</option>
                                    <option value="normal">Standar Seimbang</option>
                                    <option value="large">Besar Editorial</option>
                                </select>
                            </div>
                            <div class="pa-dlg-field">
                                <label for="pa-ed-news-cols">Kolom Maksimum</label>
                                <select id="pa-ed-news-cols">
                                    <option value="auto">Otomatis (Sesuai Jumlah Card)</option>
                                    <option value="2">2 Kolom</option>
                                    <option value="3">3 Kolom</option>
                                    <option value="4">4 Kolom</option>
                                </select>
                            </div>
                            <div class="pa-dlg-field">
                                <label for="pa-ed-news-layout">Tata Letak</label>
                                <select id="pa-ed-news-layout">
                                    <option value="grid">Grid Kartu Adaptif</option>
                                    <option value="bento">Bento (1 Sorotan + Daftar)</option>
                                    <option value="magazine">Majalah (Sorotan Atas + Baris)</option>
                                    <option value="list">Daftar Ringkas (List Vertikal)</option>
                                </select>
                            </div>
                        </div>
                        <div style="display:flex;gap:14px;flex-wrap:wrap;margin-top:8px;">
                            <label style="font-size:12px;"><input type="checkbox" id="pa-ed-news-excerpt" value="1" checked> Tampilkan ringkasan singkat</label>
                            <label style="font-size:12px;"><input type="checkbox" id="pa-ed-news-date" value="1" checked> Tampilkan tanggal terbit</label>
                            <label style="font-size:12px;"><input type="checkbox" id="pa-ed-news-badge" value="1"> Tampilkan badge kategori</label>
                            <label style="font-size:12px;"><input type="checkbox" id="pa-ed-news-tabs" value="1"> Tampilkan tab filter kategori (bila &gt;1 kategori)</label>
                            <label style="font-size:12px;"><input type="checkbox" id="pa-ed-news-more" value="1" checked> Tampilkan tautan Lihat Semua</label>
                        </div>
                    </div>

                    <div id="pa-ed-sec-stats" hidden>
                        <div class="pa-dlg-field">
                            <label for="pa-ed-stats-style">Gaya Tampilan Statistik Perkara</label>
                            <select id="pa-ed-stats-style">
                                <option value="auto">Otomatis (Ikut Lebar Blok: &lt;9 Ringkas, &ge;9 Grafik Lebar)</option>
                                <option value="compact">Kartu Ringkas Klasik (Gaya v3.1 — Tanpa Grafik Lebar)</option>
                                <option value="wide_chart">Grafik Batang &amp; Garis Lebar (Keadaan Perkara v3.2)</option>
                            </select>
                        </div>
                    </div>

                    <div id="pa-ed-sec-ann" hidden>
                        <div class="pa-dlg-grid4" style="grid-template-columns:1fr 1fr;">
                            <div class="pa-dlg-field">
                                <label for="pa-ed-ann-default">Tab Aktif Pertama</label>
                                <select id="pa-ed-ann-default">
                                    <option value="auto">Otomatis (Tab Terisi Pertama)</option>
                                    <option value="satker">Pengumuman Satker</option>
                                    <option value="ghaib">Panggilan Ghaib</option>
                                    <option value="ma">Mahkamah Agung RI</option>
                                    <option value="badilag">Ditjen Badilag</option>
                                    <option value="pta">PTA Wilayah</option>
                                </select>
                            </div>
                            <div class="pa-dlg-field">
                                <label for="pa-ed-ann-order">Urutan Tab (koma)</label>
                                <input type="text" id="pa-ed-ann-order" placeholder="satker,ghaib,ma,badilag,pta">
                            </div>
                        </div>
                    </div>

                    <div id="pa-ed-sec-cf" hidden>
                        <div class="pa-dlg-grid4" style="grid-template-columns:1fr 1fr;">
                            <div class="pa-dlg-field">
                                <label for="pa-ed-cf-source">Sumber Profil Coverflow 3D</label>
                                <select id="pa-ed-cf-source">
                                    <option value="pimpinan">Pimpinan &amp; Pejabat Inti</option>
                                    <option value="pegawai">Seluruh Pejabat &amp; Pegawai</option>
                                    <option value="all">Semua Entri Kepegawaian</option>
                                </select>
                            </div>
                            <div class="pa-dlg-field">
                                <label for="pa-ed-cf-sub">Subjudul Seksi (Opsional)</label>
                                <input type="text" id="pa-ed-cf-sub" placeholder="Pimpinan &amp; Aparatur Pengadilan Agama">
                            </div>
                        </div>
                        <div class="pa-dlg-field" style="margin-top:6px;">
                            <label style="font-size:12px;"><input type="checkbox" id="pa-ed-cf-compact" value="1"> Mode Kompak / Sejajar dengan Kanal YouTube (w: 5)</label>
                        </div>
                    </div>

                    <div id="pa-ed-sec-welcome" hidden>
                        <div style="margin:6px 0 10px;padding:10px 12px;border:1px solid #d5e6dc;border-radius:10px;background:#f8fbf9;">
                            <strong style="display:block;font-size:12px;color:#043927;margin-bottom:8px;">Pengaturan Galeri Coverflow 3D &amp; Kartu Sambutan Pimpinan</strong>
                            <div class="pa-dlg-grid4" style="grid-template-columns:1.4fr 0.7fr;">
                                <div class="pa-dlg-field" style="margin:0;">
                                    <label for="pa-ed-w-mode">Mode Tampilan Pimpinan</label>
                                    <select id="pa-ed-w-mode">
                                        <option value="single">Kartu Tunggal Ketua PA (Tanpa Coverflow 3D)</option>
                                        <option value="coverflow_pimpinan">Coverflow 3D Jajaran Pimpinan (Gaya MA RI)</option>
                                        <option value="coverflow_pegawai">Coverflow 3D Profil Pejabat &amp; Pegawai</option>
                                    </select>
                                </div>
                                <div class="pa-dlg-field" style="margin:0;">
                                    <label for="pa-ed-w-cflimit">Maks. Kartu (3–25)</label>
                                    <input type="number" id="pa-ed-w-cflimit" min="3" max="25" value="9">
                                </div>
                            </div>
                            <div class="pa-dlg-grid4" style="grid-template-columns:1fr 1fr;margin-top:8px;">
                                <div class="pa-dlg-field" style="margin:0;">
                                    <label for="pa-ed-w-cftitle">Judul Seksi Coverflow Pimpinan</label>
                                    <input type="text" id="pa-ed-w-cftitle" placeholder="Pimpinan Pengadilan Agama">
                                </div>
                                <div class="pa-dlg-field" style="margin:0;">
                                    <label for="pa-ed-w-cfsub">Subjudul Coverflow Pimpinan (Opsional)</label>
                                    <input type="text" id="pa-ed-w-cfsub" placeholder="Jajaran Pimpinan — Nama Satker">
                                </div>
                            </div>
                            <div class="pa-dlg-field" style="margin-top:8px;margin-bottom:0;">
                                <label for="pa-ed-w-kicker">Label Kicker Kartu Sambutan (Opsional)</label>
                                <input type="text" id="pa-ed-w-kicker" placeholder="Sambutan Pimpinan">
                            </div>
                            <div style="margin-top:10px;padding-top:8px;border-top:1px dashed #cbd5e1;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                                <span style="font-size:11.5px;color:#475569;">Daftar foto &amp; jabatan pimpinan diambil dari menu <strong>Pejabat &amp; Pegawai</strong>.</span>
                                <a href="<?php echo esc_url($tabBaseUrl . 'data&rec_type=pegawai'); ?>" class="button button-small">Kelola Foto Pimpinan / Pegawai →</a>
                            </div>
                        </div>
                    </div>

                    <div id="pa-ed-sec-youtube" hidden>
                        <div class="pa-dlg-field">
                            <label for="pa-ed-yt-src">Playlist ID (`PL...`), Channel ID (`UC...`), atau URL YouTube</label>
                            <input type="text" id="pa-ed-yt-src" placeholder="Kosong = ambil otomatis dari Integrasi & Medsos">
                        </div>
                        <div class="pa-dlg-field">
                            <label for="pa-ed-yt-manual">Daftar Video Manual (Opsional · <code>URL YouTube | Judul Video</code> per baris)</label>
                            <textarea id="pa-ed-yt-manual" rows="4" style="font-family:monospace;font-size:11.5px;" placeholder="https://www.youtube.com/watch?v=... | Profil Pelayanan PTSP"></textarea>
                        </div>
                    </div>

                    <div id="pa-ed-sec-aco" hidden>
                        <div class="pa-dlg-field">
                            <label for="pa-ed-aco-url">URL Room CCTV ACO (HTTPS)</label>
                            <input type="url" id="pa-ed-aco-url" placeholder="Kosong = gunakan URL ACO dari Identitas Satker (cctv.badilag.net)">
                        </div>
                        <div class="pa-dlg-field">
                            <label for="pa-ed-aco-sub">Keterangan Singkat</label>
                            <input type="text" id="pa-ed-aco-sub" placeholder="Pemantauan terbuka ruang pelayanan publik (PTSP) secara langsung.">
                        </div>
                        <div class="pa-dlg-grid4" style="grid-template-columns:1fr 1.6fr;">
                            <div class="pa-dlg-field">
                                <label for="pa-ed-aco-h">Tinggi Layar Aktif (px)</label>
                                <input type="number" id="pa-ed-aco-h" min="260" max="900" value="380">
                            </div>
                            <div class="pa-dlg-field">
                                <label for="pa-ed-aco-poster">Gambar Sampul Sebelum Diklik (Opsional)</label>
                                <div style="display:flex;gap:6px;">
                                    <input type="url" id="pa-ed-aco-poster" placeholder="https://.../ptsp-cover.jpg">
                                    <button type="button" class="button pa-media-pick-btn" data-target="pa-ed-aco-poster" data-library-type="image">Pilih Media</button>
                                </div>
                            </div>
                        </div>
                        <div class="pa-dlg-field" style="margin-top:6px;">
                            <label style="font-size:12px;"><input type="checkbox" id="pa-ed-aco-openbtn" value="1" checked> Tampilkan tombol &ldquo;Buka di Tab Baru&rdquo; sebagai cadangan</label>
                        </div>
                    </div>

                    <div id="pa-ed-sec-central" hidden>
                        <div class="pa-dlg-field">
                            <label for="pa-ed-central-style">Gaya Tampilan Kanal Pusat (MA RI / Badilag / PTA)</label>
                            <select id="pa-ed-central-style">
                                <option value="tabs">Tab Terpadu Ringkas (Hemat Layar HP &amp; Bento)</option>
                                <option value="tri_column">Kolom Sejajar Klasik (2–3 Kolom)</option>
                            </select>
                        </div>
                    </div>

                    <div id="pa-ed-sec-articles" hidden>
                        <div class="pa-dlg-grid4" style="grid-template-columns:1fr 1fr;">
                            <div class="pa-dlg-field">
                                <label for="pa-ed-art-layout">Gaya Tampilan Pojok Edukasi / Artikel</label>
                                <select id="pa-ed-art-layout">
                                    <option value="tabs">Tab Kategori Artikel (Rekomendasi v3.1)</option>
                                    <option value="grid">Grid Kartu Edukasi (16:9)</option>
                                    <option value="editorial">Editorial (Sorotan Utama + Daftar)</option>
                                    <option value="guide">Panduan Praktis (Citizen-First)</option>
                                    <option value="list">Daftar Ringkas Vertikal</option>
                                </select>
                            </div>
                            <div class="pa-dlg-field">
                                <label for="pa-ed-art-cat">Slug Kategori Pos (Opsional)</label>
                                <input type="text" id="pa-ed-art-cat" placeholder="artikel,edukasi,opini,tulisan-hukum">
                            </div>
                        </div>
                        <div class="pa-dlg-field" style="margin-top:6px;">
                            <label style="font-size:12px;"><input type="checkbox" id="pa-ed-art-fallback" value="1"> Izinkan tampilkan pos berita umum bila belum ada pos kategori artikel</label>
                        </div>
                    </div>

                    <div id="pa-ed-sec-custom" hidden>
                        <div class="pa-dlg-field"><label for="pa-ed-embed">URL Sematan Iframe (HTTPS — SIPP/Drive/Maps/YouTube)</label><input type="url" id="pa-ed-embed" placeholder="https://..."></div>
                        <div class="pa-dlg-field"><label for="pa-ed-embed-h">Tinggi Sematan (px)</label><input type="number" id="pa-ed-embed-h" min="260" max="900" value="420"></div>
                        <div class="pa-dlg-field">
                            <label for="pa-ed-body">Isi Teks / HTML Kustom Bebas <?php echo pa_sinova_info_tip('Administrator dapat menempel HTML kustom bebas (kartu, tabel, tombol, CSS inline, atau embed iframe HTTPS). Jika menyertakan kode skrip JS, gunakan Mode CSP Compat di tab Keamanan.', 'Info HTML Kustom'); ?></label>
                            <textarea id="pa-ed-body" rows="5" placeholder="Tulis pengumuman, informasi layanan, atau tempel HTML kustom Anda di sini..."></textarea>
                        </div>
                        <div class="pa-dlg-grid4" style="grid-template-columns:1fr 1fr;">
                            <div class="pa-dlg-field"><label for="pa-ed-ctalbl">Label Tombol (Opsional)</label><input type="text" id="pa-ed-ctalbl" placeholder="Lihat Selengkapnya"></div>
                            <div class="pa-dlg-field"><label for="pa-ed-ctaurl">URL Tombol (Opsional)</label><input type="url" id="pa-ed-ctaurl" placeholder="https://..."></div>
                        </div>
                    </div>

                    <div id="pa-ed-sec-iframe" hidden>
                        <div class="pa-dlg-field"><label for="pa-ed-if-url">URL Sematan Iframe (HTTPS)</label><input type="url" id="pa-ed-if-url" placeholder="https://sipp.pa-satker.go.id/... atau https://drive.google.com/..."></div>
                        <div class="pa-dlg-grid4" style="grid-template-columns:1fr 1fr;">
                            <div class="pa-dlg-field"><label for="pa-ed-if-h">Tinggi Iframe (px)</label><input type="number" id="pa-ed-if-h" min="260" max="900" value="440"></div>
                            <div class="pa-dlg-field" style="display:flex;align-items:flex-end;padding-bottom:6px;"><label><input type="checkbox" id="pa-ed-if-fs" value="1" checked> Tampilkan tautan Layar Penuh</label></div>
                        </div>
                        <div class="pa-dlg-field"><label for="pa-ed-if-cap">Keterangan Singkat (Opsional)</label><input type="text" id="pa-ed-if-cap" placeholder="Misal: Jadwal Antrean PTSP Live"></div>
                    </div>

                    <div id="pa-ed-sec-image" hidden>
                        <div class="pa-dlg-field">
                            <label for="pa-ed-img-url">URL Gambar / Poster</label>
                            <div style="display:flex;gap:6px;">
                                <input type="url" id="pa-ed-img-url" placeholder="https://.../poster.jpg">
                                <button type="button" class="button pa-media-pick-btn" data-target="pa-ed-img-url">Pilih Media</button>
                            </div>
                        </div>
                        <div class="pa-dlg-grid4" style="grid-template-columns:1fr 1fr;">
                            <div class="pa-dlg-field"><label for="pa-ed-img-fit">Mode Tampil</label><select id="pa-ed-img-fit"><option value="cover">Penuhi Bingkai (Cover)</option><option value="contain">Utuh / Proporsional (Contain)</option></select></div>
                            <div class="pa-dlg-field"><label for="pa-ed-img-h">Tinggi Maksimal (px)</label><input type="number" id="pa-ed-img-h" min="180" max="900" value="360"></div>
                        </div>
                        <div class="pa-dlg-field"><label for="pa-ed-img-alt">Teks Alternatif / Keterangan Gambar</label><input type="text" id="pa-ed-img-alt" placeholder="Deskripsi singkat poster/infografis"></div>
                        <div class="pa-dlg-field"><label for="pa-ed-img-link">URL Tautan Jika Gambar Diklik (Opsional)</label><input type="url" id="pa-ed-img-link" placeholder="https://..."></div>
                    </div>

                    <div id="pa-ed-sec-slider" hidden>
                        <div class="pa-dlg-grid4" style="grid-template-columns:1fr 1fr;">
                            <div class="pa-dlg-field">
                                <label for="pa-ed-sl-src">Sumber Slide</label>
                                <select id="pa-ed-sl-src">
                                    <option value="custom">Daftar Gambar Kustom</option>
                                    <option value="records">Otomatis dari Data Slider Beranda</option>
                                </select>
                            </div>
                            <div class="pa-dlg-field"><label for="pa-ed-sl-auto">Putar Otomatis (detik, 0 = manual)</label><input type="number" id="pa-ed-sl-auto" min="0" max="15" value="5"></div>
                        </div>
                        <div class="pa-dlg-field"><label for="pa-ed-sl-h">Tinggi Slider (px)</label><input type="number" id="pa-ed-sl-h" min="220" max="720" value="360"></div>
                        <div id="pa-ed-sl-custom-wrap">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                                <strong style="font-size:12px;color:#043927;">Daftar Slide Gambar</strong>
                                <button type="button" id="pa-ed-sl-add" class="button button-small">+ Tambah Slide</button>
                            </div>
                            <div id="pa-ed-sl-list"></div>
                        </div>
                    </div>

                    <div id="pa-ed-sec-cards" hidden>
                        <div class="pa-dlg-field" id="pa-ed-svc-style-wrap" hidden>
                            <label for="pa-ed-svc-style">Gaya Tampilan Pintasan Layanan</label>
                            <select id="pa-ed-svc-style">
                                <?php foreach ((function_exists('pa_sinova_services_style_catalog') ? pa_sinova_services_style_catalog() : array()) as $ssKey => $ssLbl) : ?>
                                    <option value="<?php echo esc_attr($ssKey); ?>"><?php echo esc_html($ssLbl); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="pa-dlg-field">
                            <label for="pa-ed-cards-sub">Subjudul Seksi (Opsional)</label>
                            <input type="text" id="pa-ed-cards-sub" placeholder="Kosongkan untuk subjudul bawaan">
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;margin-bottom:8px;">
                            <strong style="font-size:12.5px;color:#043927;display:inline-flex;align-items:center;gap:6px;">
                                Daftar Kartu Pintasan
                                <?php echo pa_sinova_info_tip('Ubah judul, badge, URL (/slug/ atau https://...), keterangan hover, atau pasang gambar/ikon sendiri dari Media WordPress. Perubahan tersimpan di database sehingga aman saat update GitHub.', 'Info Kartu Kustom'); ?>
                            </strong>
                            <div style="display:flex;gap:6px;">
                                <button type="button" id="pa-ed-card-reset" class="button button-small">↺ Reset ke Standar</button>
                                <button type="button" id="pa-ed-card-add" class="button button-small button-primary">+ Tambah Kartu</button>
                            </div>
                        </div>
                        <div id="pa-ed-cards-list"></div>
                    </div>
                </div>
                <div class="pa-dlg-foot">
                    <form method="dialog" style="margin:0;"><button type="submit" class="button">Batal</button></form>
                    <button type="button" id="pa-ed-apply" class="button button-primary">Terapkan ke Kanvas</button>
                </div>
            </dialog>

            <script>
            (function(){
                var catalog = <?php echo wp_json_encode($blkCatalog); ?>;
                var blocks  = <?php echo wp_json_encode(array_values($homeBlocks)); ?>;
                var globals = <?php echo wp_json_encode($homeGlobals); ?>;
                var defaultServiceItems   = <?php echo wp_json_encode(pa_sinova_default_service_items()); ?>;
                var defaultDirectoryItems = <?php echo wp_json_encode(pa_sinova_default_directory_items()); ?>;
                var defaultEditorialSlides = <?php echo wp_json_encode(function_exists('pa_sinova_default_editorial_slides') ? pa_sinova_default_editorial_slides($cfg) : array()); ?>;
                var heroFallbackPhotoUrl   = <?php echo wp_json_encode(trim((string) ($cfg['hero_photo_url'] ?? '')) !== '' ? trim((string) ($cfg['hero_photo_url'] ?? '')) : pa_sinova_asset_url('dummy-gedung-pa.svg')); ?>;
                var heroSlidesWasEmpty = false;
                var heroSlidesTouched  = false;
                var activeCardType = '';
                var cardsResetFlag = false;
                var canvas  = document.getElementById('pa-gb-canvas');
                var tbody   = document.getElementById('pa-gb-tbody');
                var addSel  = document.getElementById('pa-gb-add-type');
                var addBtn  = document.getElementById('pa-gb-add-btn');
                var saveFrm = document.getElementById('pa-gb-save-form');
                var saveBtn = document.getElementById('pa-gb-save-btn');
                var jsonInp = document.getElementById('pa-gb-json-input');
                var dlg     = document.getElementById('pa-grid-edit-dlg');
                var selectedId = null;
                var isDirty = false;

                function markDirty(){
                    isDirty = true;
                    if (saveBtn) {
                        saveBtn.classList.add('pa-btn-dirty');
                        saveBtn.textContent = '● Simpan Perubahan Beranda';
                    }
                }
                function clearDirty(){
                    isDirty = false;
                    if (saveBtn) {
                        saveBtn.classList.remove('pa-btn-dirty');
                        saveBtn.textContent = 'Simpan Tampilan Beranda';
                    }
                }
                window.addEventListener('beforeunload', function(e){
                    if (isDirty) {
                        e.preventDefault();
                        e.returnValue = '';
                    }
                });
                document.querySelectorAll('.pa-adm-main form').forEach(function(frm){
                    if (frm.getAttribute('method') !== 'dialog') {
                        frm.addEventListener('submit', function(){ isDirty = false; });
                    }
                });

                if (dlg && !('closedBy' in HTMLDialogElement.prototype)) {
                    var pressedOut = false;
                    var isOut = function(e){
                        var r = dlg.getBoundingClientRect();
                        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
                    };
                    dlg.addEventListener('pointerdown', function(e){ pressedOut = isOut(e); });
                    dlg.addEventListener('pointerup', function(e){ if (pressedOut && isOut(e)) dlg.close(); });
                }

                function clamp(v, mn, mx){ return Math.max(mn, Math.min(mx, v)); }
                function byId(id){ return blocks.find(function(b){ return b.id === id; }); }
                function sortBlocks(){ blocks.sort(function(a,b){ return (a.y !== b.y) ? (a.y - b.y) : (a.x - b.x); }); }
                function maxRow(){
                    var m = 1;
                    blocks.forEach(function(b){ m = Math.max(m, (b.y || 1) + (b.h || 1) - 1); });
                    return m;
                }
                function blocksOverlap(a, b){
                    return a.x < (b.x + b.w) && (a.x + a.w) > b.x && a.y < (b.y + b.h) && (a.y + a.h) > b.y;
                }
                function compactRows(){
                    var m = maxRow();
                    for (var r = m; r >= 1; r--) {
                        var covered = blocks.some(function(b){ return b.y <= r && r < (b.y + b.h); });
                        if (!covered) {
                            blocks.forEach(function(b){ if (b.y > r) b.y -= 1; });
                        }
                    }
                }
                function resolveLayout(movedId, origY, dyDir, origX){
                    var moved = byId(movedId);
                    if (!moved) {
                        compactRows();
                        return;
                    }
                    moved.w = clamp(moved.w || 12, 2, 12);
                    moved.x = clamp(moved.x || 1, 1, 13 - moved.w);
                    moved.y = clamp(moved.y || 1, 1, 40);
                    moved.h = clamp(moved.h || 1, 1, 4);

                    if (dyDir === 0) {
                        var sameRowHits = blocks.filter(function(o){
                            return o.id !== moved.id && o.y === moved.y && blocksOverlap(moved, o);
                        });
                        if (sameRowHits.length === 1) {
                            var partner = sameRowHits[0];
                            if (moved.w + partner.w <= 12) {
                                var candX = (moved.x <= 1) ? (moved.w + 1) : 1;
                                if (typeof origX === 'number' && origX > moved.x && (moved.x + moved.w + partner.w - 1) <= 12) {
                                    candX = moved.x + moved.w;
                                }
                                if (candX >= 1 && (candX + partner.w - 1) <= 12) {
                                    var testPartner = { x: candX, y: partner.y, w: partner.w, h: partner.h };
                                    var free = !blocksOverlap(moved, testPartner) && blocks.every(function(o){
                                        return o.id === moved.id || o.id === partner.id || !blocksOverlap(testPartner, o);
                                    });
                                    if (free) {
                                        partner.x = candX;
                                    }
                                }
                            }
                        }
                    }

                    var others = blocks.filter(function(b){ return b.id !== moved.id; }).sort(function(a, b){
                        return (a.y !== b.y) ? (a.y - b.y) : (a.x - b.x);
                    });
                    var placed = [];
                    function placeItem(item){
                        var safety = 0;
                        while (safety++ < 100) {
                            var blocker = null;
                            for (var i = 0; i < placed.length; i++) {
                                if (blocksOverlap(item, placed[i])) {
                                    blocker = placed[i];
                                    break;
                                }
                            }
                            if (!blocker) break;
                            item.y = blocker.y + blocker.h;
                        }
                        placed.push(item);
                    }

                    if (dyDir > 0) {
                        var before = others.filter(function(o){ return o.y <= moved.y; });
                        var after  = others.filter(function(o){ return o.y > moved.y; });
                        before.forEach(placeItem);
                        placeItem(moved);
                        after.forEach(placeItem);
                    } else {
                        placeItem(moved);
                        others.forEach(placeItem);
                    }

                    compactRows();
                    blocks.forEach(function(b){ b.y = clamp(b.y, 1, 40); });
                }
                function moveBlockRow(id, dir){
                    var b = byId(id);
                    if (!b) return;
                    var targetY = null;
                    if (dir < 0) {
                        blocks.forEach(function(o){
                            if (o.id !== b.id && o.y < b.y && (targetY === null || o.y > targetY)) {
                                targetY = o.y;
                            }
                        });
                    } else {
                        blocks.forEach(function(o){
                            if (o.id !== b.id && o.y > b.y && (targetY === null || o.y < targetY)) {
                                targetY = o.y;
                            }
                        });
                    }
                    if (targetY === null) return;
                    var prevY = b.y;
                    b.y = targetY;
                    resolveLayout(b.id, prevY, dir, b.x);
                    selectedId = b.id;
                    markDirty();
                    render();
                }

                function openEdit(id){
                    var b = byId(id);
                    if (!b || !dlg) return;
                    selectedId = id;
                    b.config = b.config || {};
                    document.getElementById('pa-ed-id').value = b.id;
                    document.getElementById('pa-ed-title').value = b.title || '';
                    document.getElementById('pa-ed-x').value = b.x;
                    document.getElementById('pa-ed-y').value = b.y;
                    document.getElementById('pa-ed-w').value = b.w;
                    document.getElementById('pa-ed-h').value = b.h;
                    document.getElementById('pa-grid-edit-title').textContent = 'Ubah: ' + (b.title || (catalog[b.type] ? catalog[b.type].label : b.type));

                    ['pa-ed-sec-hero','pa-ed-sec-schedule','pa-ed-sec-survey','pa-ed-sec-stats','pa-ed-sec-count','pa-ed-sec-news-opts','pa-ed-sec-ann','pa-ed-sec-cf','pa-ed-sec-welcome','pa-ed-sec-youtube','pa-ed-sec-aco','pa-ed-sec-central','pa-ed-sec-articles','pa-ed-sec-custom','pa-ed-sec-iframe','pa-ed-sec-image','pa-ed-sec-slider','pa-ed-sec-cards'].forEach(function(sid){
                        var el = document.getElementById(sid);
                        if (el) el.hidden = true;
                    });
                    if (b.type === 'welcome') {
                        document.getElementById('pa-ed-sec-welcome').hidden = false;
                        document.getElementById('pa-ed-w-mode').value = globals.leader_display_mode || 'single';
                        document.getElementById('pa-ed-w-cflimit').value = globals.leader_coverflow_limit || 9;
                        document.getElementById('pa-ed-w-cftitle').value = b.config.cf_title || globals.leader_coverflow_title || '';
                        document.getElementById('pa-ed-w-cfsub').value = b.config.cf_subtitle || globals.leader_coverflow_subtitle || '';
                        document.getElementById('pa-ed-w-kicker').value = b.config.welcome_kicker || '';
                    } else if (b.type === 'hero_slider') {
                        document.getElementById('pa-ed-sec-hero').hidden = false;
                        document.getElementById('pa-ed-show-ticker').checked = (globals.home_show_ticker !== '0');
                        document.getElementById('pa-ed-ticker').value = globals.home_ticker_text || '';
                        document.getElementById('pa-ed-hlayout').value = globals.hero_layout || 'split';
                        document.getElementById('pa-ed-hpattern').value = globals.hero_pattern || 'islamic';
                        document.getElementById('pa-ed-hphoto').value = globals.hero_photo_url || '';
                        document.getElementById('pa-ed-hpcap').value = globals.hero_photo_caption || '';
                        var ovOp = (typeof globals.hero_overlay_opacity === 'number') ? globals.hero_overlay_opacity : parseInt(globals.hero_overlay_opacity, 10);
                        if (isNaN(ovOp)) ovOp = 72;
                        ovOp = clamp(ovOp, 0, 95);
                        var ovClr = (globals.hero_overlay_color || '').trim();
                        var edOvOp = document.getElementById('pa-ed-ov-opacity');
                        var edOvOpVal = document.getElementById('pa-ed-ov-opacity-val');
                        var edOvClr = document.getElementById('pa-ed-ov-color');
                        var edOvAuto = document.getElementById('pa-ed-ov-auto');
                        var edOvHex = document.getElementById('pa-ed-ov-color-hex');
                        if (edOvOp) edOvOp.value = String(ovOp);
                        if (edOvOpVal) edOvOpVal.textContent = ovOp + '%';
                        if (edOvAuto) edOvAuto.checked = (ovClr === '');
                        if (edOvClr) edOvClr.value = ovClr || '#043927';
                        if (edOvHex) edOvHex.textContent = ovClr || 'Otomatis';
                        var savedHeroSlides = Array.isArray(b.config.slides) ? b.config.slides : [];
                        heroSlidesWasEmpty = (savedHeroSlides.length === 0);
                        heroSlidesTouched  = false;
                        document.getElementById('pa-ed-hero-sl-auto').value = (typeof b.config.autoplay_sec === 'number') ? b.config.autoplay_sec : 5;
                        var initHeroSlides = savedHeroSlides.length
                            ? savedHeroSlides
                            : (((globals.hero_layout || 'split') === 'editorial_slider') ? defaultEditorialSlides : []);
                        renderHeroSlideEditorList(initHeroSlides);
                        document.getElementById('pa-ed-kicker').value = globals.home_hero_kicker || '';
                        document.getElementById('pa-ed-htitle').value = globals.home_hero_title || '';
                        document.getElementById('pa-ed-hlead').value = globals.home_hero_lead || '';
                    } else if (b.type === 'schedule') {
                        document.getElementById('pa-ed-sec-schedule').hidden = false;
                        document.getElementById('pa-ed-sipp-url').value = b.config.embed_url || globals.sipp_slide_url || '';
                        document.getElementById('pa-ed-sched-tab').value = b.config.default_tab || 'auto';
                        document.getElementById('pa-ed-sched-h').value = b.config.height || 480;
                        document.getElementById('pa-ed-sched-fit').value = b.config.fit_mode || 'auto';
                    } else if (b.type === 'stats') {
                        document.getElementById('pa-ed-sec-stats').hidden = false;
                        document.getElementById('pa-ed-stats-style').value = b.config.stats_style || 'auto';
                    } else if (b.type === 'survey') {
                        document.getElementById('pa-ed-sec-survey').hidden = false;
                        document.getElementById('pa-ed-sper').value = globals.home_survey_period || '';
                        document.getElementById('pa-ed-sgrd').value = globals.home_survey_grade || '';
                        document.getElementById('pa-ed-skm').value  = globals.home_survey_skm || '';
                        document.getElementById('pa-ed-spak').value = globals.home_survey_spak || '';
                        document.getElementById('pa-ed-spkp').value = globals.home_survey_spkp || '';
                    } else if (b.type === 'news' || b.type === 'category_posts' || b.type === 'announcements' || b.type === 'videos' || b.type === 'greetings' || b.type === 'dirput' || b.type === 'inovasi' || b.type === 'sipp_perkara' || b.type === 'central_feeds' || b.type === 'articles' || b.type === 'pimpinan_coverflow' || b.type === 'youtube_channel' || b.type === 'social_feed') {
                        document.getElementById('pa-ed-sec-count').hidden = false;
                        var cntInp = document.getElementById('pa-ed-count');
                        var cntLbl = document.getElementById('pa-ed-count-lbl');
                        var cntPre = document.getElementById('pa-ed-count-presets');
                        if (b.type === 'sipp_perkara') {
                            cntInp.min = '3';
                            cntInp.max = '25';
                            cntInp.value = b.config.limit || b.config.count || 5;
                            if (cntLbl) cntLbl.textContent = 'Jumlah Perkara Tampil Sekaligus (3–25, default 5 · gulir vertikal)';
                            if (cntPre) cntPre.hidden = false;
                        } else if (b.type === 'inovasi') {
                            cntInp.min = '2';
                            cntInp.max = '20';
                            cntInp.value = b.config.count || b.config.limit || 12;
                            if (cntLbl) cntLbl.textContent = 'Maksimal Kartu Inovasi (2–20, default 12 · otomatis slider jika > 4)';
                            if (cntPre) cntPre.hidden = true;
                        } else {
                            cntInp.min = '1';
                            cntInp.max = '12';
                            var defCnt = (b.type === 'dirput' || b.type === 'articles') ? 6 : (b.type === 'central_feeds' ? 3 : (b.type === 'pimpinan_coverflow' ? 9 : 4));
                            cntInp.value = b.config.count || b.config.limit || defCnt;
                            if (cntLbl) cntLbl.textContent = 'Jumlah Item Ditampilkan';
                            if (cntPre) cntPre.hidden = true;
                        }
                        if (b.type === 'news' || b.type === 'category_posts') {
                            document.getElementById('pa-ed-sec-news-opts').hidden = false;
                            var catVal = b.config.category_slug || '';
                            var catSel = document.getElementById('pa-ed-news-cat-sel');
                            if (catSel) {
                                catSel.value = catVal;
                                if (!catSel.onchange) {
                                    catSel.onchange = function(){
                                        if (catSel.value) {
                                            var catInp = document.getElementById('pa-ed-news-cat');
                                            if (catInp) catInp.value = catSel.value;
                                        }
                                    };
                                }
                            }
                            document.getElementById('pa-ed-news-cat').value = catVal;
                            document.getElementById('pa-ed-news-exclude').value = b.config.exclude_cat || '';
                            document.getElementById('pa-ed-news-orderby').value = b.config.orderby || 'date';
                            document.getElementById('pa-ed-news-size').value = b.config.card_size || 'auto';
                            document.getElementById('pa-ed-news-cols').value = b.config.columns || 'auto';
                            document.getElementById('pa-ed-news-layout').value = b.config.news_layout || 'grid';
                            document.getElementById('pa-ed-news-excerpt').checked = (b.config.show_excerpt !== '0');
                            document.getElementById('pa-ed-news-date').checked = (b.config.show_date !== '0');
                            document.getElementById('pa-ed-news-badge').checked = (b.config.show_badge !== undefined ? b.config.show_badge === '1' : b.type === 'category_posts');
                            document.getElementById('pa-ed-news-tabs').checked = (b.config.show_tabs !== undefined ? b.config.show_tabs !== '0' : b.type === 'category_posts');
                            document.getElementById('pa-ed-news-more').checked = (b.config.show_more !== '0');
                        } else if (b.type === 'announcements') {
                            document.getElementById('pa-ed-sec-ann').hidden = false;
                            document.getElementById('pa-ed-ann-default').value = b.config.ann_default_tab || b.config.default_tab || 'auto';
                            document.getElementById('pa-ed-ann-order').value = b.config.tab_order || 'satker,ghaib,ma,badilag,pta';
                        } else if (b.type === 'pimpinan_coverflow') {
                            document.getElementById('pa-ed-sec-cf').hidden = false;
                            document.getElementById('pa-ed-cf-source').value = b.config.cf_source || 'pimpinan';
                            document.getElementById('pa-ed-cf-sub').value = b.config.subtitle || '';
                            document.getElementById('pa-ed-cf-compact').checked = (b.config.cf_compact === '1');
                        } else if (b.type === 'youtube_channel') {
                            document.getElementById('pa-ed-sec-youtube').hidden = false;
                            document.getElementById('pa-ed-yt-src').value = b.config.yt_source || '';
                            document.getElementById('pa-ed-yt-manual').value = b.config.yt_manual || '';
                        } else if (b.type === 'central_feeds') {
                            document.getElementById('pa-ed-sec-central').hidden = false;
                            document.getElementById('pa-ed-central-style').value = b.config.central_style || 'tabs';
                        } else if (b.type === 'articles') {
                            document.getElementById('pa-ed-sec-articles').hidden = false;
                            document.getElementById('pa-ed-art-layout').value = b.config.article_layout || 'tabs';
                            document.getElementById('pa-ed-art-cat').value = b.config.article_cat || 'artikel,edukasi,opini,tulisan-hukum';
                            document.getElementById('pa-ed-art-fallback').checked = (b.config.fallback_berita === '1');
                        }
                    } else if (b.type === 'custom') {
                        document.getElementById('pa-ed-sec-custom').hidden = false;
                        document.getElementById('pa-ed-embed').value = b.config.embed_url || '';
                        document.getElementById('pa-ed-embed-h').value = b.config.height || 420;
                        document.getElementById('pa-ed-body').value = b.config.body || '';
                        document.getElementById('pa-ed-ctalbl').value = b.config.cta_label || '';
                        document.getElementById('pa-ed-ctaurl').value = b.config.cta_url || '';
                    } else if (b.type === 'iframe_embed') {
                        document.getElementById('pa-ed-sec-iframe').hidden = false;
                        document.getElementById('pa-ed-if-url').value = b.config.embed_url || '';
                        document.getElementById('pa-ed-if-h').value = b.config.height || 440;
                        document.getElementById('pa-ed-if-fs').checked = (b.config.show_fullscreen !== '0');
                        document.getElementById('pa-ed-if-cap').value = b.config.caption || '';
                    } else if (b.type === 'aco_cctv') {
                        document.getElementById('pa-ed-sec-aco').hidden = false;
                        document.getElementById('pa-ed-aco-url').value = b.config.aco_url || '';
                        document.getElementById('pa-ed-aco-sub').value = b.config.subtitle || '';
                        document.getElementById('pa-ed-aco-h').value = b.config.height || 380;
                        document.getElementById('pa-ed-aco-poster').value = b.config.poster_url || '';
                        document.getElementById('pa-ed-aco-openbtn').checked = (b.config.show_open_btn !== '0');
                    } else if (b.type === 'image_banner') {
                        document.getElementById('pa-ed-sec-image').hidden = false;
                        document.getElementById('pa-ed-img-url').value = b.config.image_url || '';
                        document.getElementById('pa-ed-img-fit').value = b.config.image_fit || 'cover';
                        document.getElementById('pa-ed-img-h').value = b.config.height || 360;
                        document.getElementById('pa-ed-img-alt').value = b.config.image_alt || b.config.caption || '';
                        document.getElementById('pa-ed-img-link').value = b.config.link_url || '';
                    } else if (b.type === 'photo_slider') {
                        document.getElementById('pa-ed-sec-slider').hidden = false;
                        document.getElementById('pa-ed-sl-src').value = b.config.slide_source || 'custom';
                        document.getElementById('pa-ed-sl-auto').value = (typeof b.config.autoplay_sec === 'number') ? b.config.autoplay_sec : 5;
                        document.getElementById('pa-ed-sl-h').value = b.config.height || 360;
                        renderSlideEditorList(Array.isArray(b.config.slides) ? b.config.slides : []);
                    } else if (b.type === 'services' || b.type === 'directory') {
                        document.getElementById('pa-ed-sec-cards').hidden = false;
                        activeCardType = b.type;
                        cardsResetFlag = false;
                        var svcStWrap = document.getElementById('pa-ed-svc-style-wrap');
                        var svcStSel  = document.getElementById('pa-ed-svc-style');
                        if (svcStWrap) svcStWrap.hidden = (b.type !== 'services');
                        if (svcStSel) svcStSel.value = b.config.services_style || globals.services_style || 'cards';
                        var subEl = document.getElementById('pa-ed-cards-sub');
                        if (subEl) subEl.value = b.config.subtitle || '';
                        var initCards = (Array.isArray(b.config.items) && b.config.items.length)
                            ? b.config.items
                            : (b.type === 'services' ? defaultServiceItems : defaultDirectoryItems);
                        renderCardEditorList(initCards);
                    }
                    dlg.showModal();
                }

                var cardsListEl = document.getElementById('pa-ed-cards-list');
                var cardsSubEl  = document.getElementById('pa-ed-cards-sub');
                var addCardBtn  = document.getElementById('pa-ed-card-add');
                var rstCardBtn  = document.getElementById('pa-ed-card-reset');
                if (cardsSubEl) cardsSubEl.addEventListener('input', function(){ cardsResetFlag = false; });
                function addCardRow(item) {
                    if (!cardsListEl) return;
                    var row = document.createElement('div');
                    row.className = 'pa-card-row';
                    row.dataset.iconKey = (item && item.icon_key) ? item.icon_key : 'star';
                    row.dataset.slug    = (item && item.slug) ? item.slug : '';

                    var top = document.createElement('div');
                    top.className = 'pa-card-row-top';
                    var inpTitle = document.createElement('input');
                    inpTitle.type = 'text'; inpTitle.className = 'pa-crd-title'; inpTitle.placeholder = 'Judul Kartu'; inpTitle.value = (item && item.title) || '';
                    var inpBadge = document.createElement('input');
                    inpBadge.type = 'text'; inpBadge.className = 'pa-crd-badge'; inpBadge.placeholder = 'Label / Badge (mis. Persidangan)'; inpBadge.value = (item && item.badge) || '';
                    var acts = document.createElement('div');
                    acts.className = 'pa-card-row-acts';
                    var bUp = document.createElement('button');
                    bUp.type = 'button'; bUp.className = 'button button-small'; bUp.title = 'Naikkan'; bUp.textContent = '↑';
                    bUp.addEventListener('click', function(){
                        if (row.previousElementSibling) {
                            cardsListEl.insertBefore(row, row.previousElementSibling);
                            cardsResetFlag = false;
                        }
                    });
                    var bDn = document.createElement('button');
                    bDn.type = 'button'; bDn.className = 'button button-small'; bDn.title = 'Turunkan'; bDn.textContent = '↓';
                    bDn.addEventListener('click', function(){
                        if (row.nextElementSibling) {
                            cardsListEl.insertBefore(row.nextElementSibling, row);
                            cardsResetFlag = false;
                        }
                    });
                    var bDel = document.createElement('button');
                    bDel.type = 'button'; bDel.className = 'button button-small'; bDel.style.color = '#b91c1c'; bDel.title = 'Hapus kartu'; bDel.textContent = '✕';
                    bDel.addEventListener('click', function(){ row.remove(); cardsResetFlag = false; });
                    acts.appendChild(bUp); acts.appendChild(bDn); acts.appendChild(bDel);
                    top.appendChild(inpTitle); top.appendChild(inpBadge); top.appendChild(acts);

                    var bot = document.createElement('div');
                    bot.className = 'pa-card-row-bot';
                    var inpUrl = document.createElement('input');
                    inpUrl.type = 'text'; inpUrl.className = 'pa-crd-url';
                    inpUrl.placeholder = row.dataset.slug ? ('URL (kosongkan = /' + row.dataset.slug + '/)') : 'URL tujuan (/halaman/ atau https://...)';
                    inpUrl.value = (item && item.url) || '';
                    var imgWrap = document.createElement('div');
                    imgWrap.style.cssText = 'display:flex;gap:4px;align-items:center;';
                    var inpImg = document.createElement('input');
                    inpImg.type = 'url'; inpImg.className = 'pa-crd-img'; inpImg.style.flex = '1'; inpImg.placeholder = 'URL Gambar/Ikon (opsional)'; inpImg.value = (item && item.image_url) || '';
                    var bPick = document.createElement('button');
                    bPick.type = 'button'; bPick.className = 'button button-small'; bPick.textContent = 'Media';
                    bPick.addEventListener('click', function(){
                        if (window.paOpenMediaPicker) {
                            window.paOpenMediaPicker(function(url){ inpImg.value = url; cardsResetFlag = false; });
                        }
                    });
                    imgWrap.appendChild(inpImg); imgWrap.appendChild(bPick);
                    var inpTip = document.createElement('input');
                    inpTip.type = 'text'; inpTip.className = 'pa-crd-tip'; inpTip.placeholder = 'Keterangan hover (opsional)'; inpTip.value = (item && item.tip) || '';
                    var lblNt = document.createElement('label');
                    lblNt.style.cssText = 'display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;white-space:nowrap;';
                    var chkNt = document.createElement('input');
                    chkNt.type = 'checkbox'; chkNt.className = 'pa-crd-newtab'; chkNt.checked = !!(item && item.new_tab);
                    lblNt.appendChild(chkNt); lblNt.appendChild(document.createTextNode('Tab Baru'));
                    bot.appendChild(inpUrl); bot.appendChild(imgWrap); bot.appendChild(inpTip); bot.appendChild(lblNt);

                    row.appendChild(top);
                    row.appendChild(bot);
                    row.addEventListener('input', function(){ cardsResetFlag = false; });
                    cardsListEl.appendChild(row);
                }
                function renderCardEditorList(items) {
                    if (!cardsListEl) return;
                    cardsListEl.replaceChildren();
                    if (!items || !items.length) addCardRow({});
                    else items.forEach(addCardRow);
                }
                if (addCardBtn) {
                    addCardBtn.addEventListener('click', function(){
                        cardsResetFlag = false;
                        addCardRow({});
                    });
                }
                if (rstCardBtn) {
                    rstCardBtn.addEventListener('click', function(){
                        if (!confirm('Kembalikan daftar kartu ke standar bawaan PA SINOVA?')) return;
                        cardsResetFlag = true;
                        if (cardsSubEl) cardsSubEl.value = '';
                        renderCardEditorList(activeCardType === 'services' ? defaultServiceItems : defaultDirectoryItems);
                    });
                }

                var heroSlListEl = document.getElementById('pa-ed-hero-slides-list');
                function getEffectiveHeroFallbackUrl(){
                    var hp = document.getElementById('pa-ed-hphoto');
                    var v = (hp && hp.value) ? hp.value.trim() : '';
                    return v || heroFallbackPhotoUrl || '';
                }
                function addHeroSlideRow(item){
                    if (!heroSlListEl) return;
                    var row = document.createElement('div');
                    row.className = 'pa-slide-row';
                    row.style.gridTemplateColumns = '1fr';
                    row.style.gap = '6px';
                    var top = document.createElement('div');
                    top.style.cssText = 'display:grid;grid-template-columns:44px 1.15fr 1fr 1fr auto;gap:6px;align-items:center;';
                    var imgUrlVal = (item && item.image_url) || '';
                    var thumb = document.createElement('img');
                    thumb.className = 'pa-hsl-thumb';
                    thumb.src = imgUrlVal || getEffectiveHeroFallbackUrl();
                    thumb.alt = 'Foto slide';
                    thumb.style.cssText = 'width:44px;height:30px;object-fit:cover;border-radius:4px;border:1px solid #cbd5e1;background:#043927;display:block;';
                    var inpUrl = document.createElement('input');
                    inpUrl.type = 'url'; inpUrl.className = 'pa-hsl-url'; inpUrl.placeholder = 'Foto Slide (kosong = Foto Utama)'; inpUrl.value = imgUrlVal;
                    inpUrl.addEventListener('input', function(){
                        heroSlidesTouched = true;
                        thumb.src = inpUrl.value.trim() || getEffectiveHeroFallbackUrl();
                    });
                    var inpTitle = document.createElement('input');
                    inpTitle.type = 'text'; inpTitle.className = 'pa-hsl-title'; inpTitle.placeholder = 'Judul Slide (atau Caption Split)'; inpTitle.value = (item && item.title) || '';
                    var inpLink = document.createElement('input');
                    inpLink.type = 'text'; inpLink.className = 'pa-hsl-link'; inpLink.placeholder = 'Tautan CTA (/e-court/ atau https://...)'; inpLink.value = (item && item.link_url) || '';
                    var actBox = document.createElement('div');
                    actBox.style.cssText = 'display:flex;gap:3px;align-items:center;';
                    var bUp = document.createElement('button');
                    bUp.type = 'button'; bUp.className = 'button button-small'; bUp.title = 'Naikkan'; bUp.textContent = '↑';
                    bUp.addEventListener('click', function(){
                        if (row.previousElementSibling) { heroSlListEl.insertBefore(row, row.previousElementSibling); heroSlidesTouched = true; }
                    });
                    var bDn = document.createElement('button');
                    bDn.type = 'button'; bDn.className = 'button button-small'; bDn.title = 'Turunkan'; bDn.textContent = '↓';
                    bDn.addEventListener('click', function(){
                        if (row.nextElementSibling) { heroSlListEl.insertBefore(row.nextElementSibling, row); heroSlidesTouched = true; }
                    });
                    var pick = document.createElement('button');
                    pick.type = 'button'; pick.className = 'button button-small'; pick.textContent = 'Media';
                    pick.addEventListener('click', function(){
                        if (window.paOpenMediaPicker) {
                            window.paOpenMediaPicker(function(url){
                                inpUrl.value = url;
                                thumb.src = url || getEffectiveHeroFallbackUrl();
                                heroSlidesTouched = true;
                            });
                        }
                    });
                    var del = document.createElement('button');
                    del.type = 'button'; del.className = 'button button-small'; del.style.color = '#b91c1c'; del.title = 'Hapus slide'; del.textContent = '✕';
                    del.addEventListener('click', function(){ row.remove(); heroSlidesTouched = true; });
                    actBox.appendChild(bUp); actBox.appendChild(bDn); actBox.appendChild(pick); actBox.appendChild(del);
                    top.appendChild(thumb); top.appendChild(inpUrl); top.appendChild(inpTitle); top.appendChild(inpLink); top.appendChild(actBox);
                    var bot = document.createElement('div');
                    bot.style.cssText = 'display:grid;grid-template-columns:1fr 1.6fr 0.8fr;gap:6px;';
                    var inpKick = document.createElement('input');
                    inpKick.type = 'text'; inpKick.className = 'pa-hsl-kicker'; inpKick.placeholder = 'Eyebrow Slide (Canopus)'; inpKick.value = (item && item.kicker) || '';
                    var inpSub = document.createElement('input');
                    inpSub.type = 'text'; inpSub.className = 'pa-hsl-sub'; inpSub.placeholder = 'Deskripsi singkat slide'; inpSub.value = (item && item.subtitle) || '';
                    var inpCta = document.createElement('input');
                    inpCta.type = 'text'; inpCta.className = 'pa-hsl-cta'; inpCta.placeholder = 'Label Tombol (Selengkapnya)'; inpCta.value = (item && item.cta_label) || '';
                    bot.appendChild(inpKick); bot.appendChild(inpSub); bot.appendChild(inpCta);
                    row.appendChild(top); row.appendChild(bot);
                    row.addEventListener('input', function(){ heroSlidesTouched = true; });
                    heroSlListEl.appendChild(row);
                }
                function renderHeroSlideEditorList(items){
                    if (!heroSlListEl) return;
                    heroSlListEl.replaceChildren();
                    if (Array.isArray(items) && items.length) { items.forEach(addHeroSlideRow); }
                }
                var addHeroSlBtn = document.getElementById('pa-ed-hero-sl-add');
                if (addHeroSlBtn) { addHeroSlBtn.addEventListener('click', function(){ heroSlidesTouched = true; addHeroSlideRow({}); }); }
                var defHeroSlBtn = document.getElementById('pa-ed-hero-sl-defaults');
                if (defHeroSlBtn) {
                    defHeroSlBtn.addEventListener('click', function(){
                        if (heroSlListEl && heroSlListEl.querySelectorAll('.pa-slide-row').length > 0) {
                            if (!confirm('Muat 3 slide bawaan Canopus ke editor? Baris slide saat ini di dialog akan digantikan.')) return;
                        }
                        heroSlidesTouched = true;
                        renderHeroSlideEditorList(defaultEditorialSlides);
                    });
                }
                var edOvOpInp = document.getElementById('pa-ed-ov-opacity');
                var edOvOpLbl = document.getElementById('pa-ed-ov-opacity-val');
                var edOvClrInp = document.getElementById('pa-ed-ov-color');
                var edOvAutoInp = document.getElementById('pa-ed-ov-auto');
                var edOvHexLbl = document.getElementById('pa-ed-ov-color-hex');
                var edOvRstBtn = document.getElementById('pa-ed-ov-reset');
                if (edOvOpInp && edOvOpLbl) {
                    edOvOpInp.addEventListener('input', function(){ edOvOpLbl.textContent = edOvOpInp.value + '%'; });
                }
                if (edOvClrInp) {
                    var onEdOvClrPick = function(){
                        if (edOvAutoInp) edOvAutoInp.checked = false;
                        if (edOvHexLbl) edOvHexLbl.textContent = edOvClrInp.value;
                    };
                    edOvClrInp.addEventListener('input', onEdOvClrPick);
                    edOvClrInp.addEventListener('change', onEdOvClrPick);
                }
                if (edOvAutoInp) {
                    edOvAutoInp.addEventListener('change', function(){
                        if (edOvHexLbl) edOvHexLbl.textContent = edOvAutoInp.checked ? 'Otomatis' : (edOvClrInp ? edOvClrInp.value : '#043927');
                    });
                }
                if (edOvRstBtn) {
                    edOvRstBtn.addEventListener('click', function(){
                        if (edOvOpInp) edOvOpInp.value = '72';
                        if (edOvOpLbl) edOvOpLbl.textContent = '72%';
                        if (edOvAutoInp) edOvAutoInp.checked = true;
                        if (edOvClrInp) edOvClrInp.value = '#043927';
                        if (edOvHexLbl) edOvHexLbl.textContent = 'Otomatis';
                    });
                }

                var slListEl = document.getElementById('pa-ed-sl-list');
                var slSrcEl = document.getElementById('pa-ed-sl-src');
                var slWrapEl = document.getElementById('pa-ed-sl-custom-wrap');
                if (slSrcEl && slWrapEl) {
                    slSrcEl.addEventListener('change', function(){ slWrapEl.style.display = (slSrcEl.value === 'custom') ? '' : 'none'; });
                }
                function addSlideRow(item){
                    if (!slListEl) return;
                    var row = document.createElement('div');
                    row.className = 'pa-slide-row';
                    var inpUrl = document.createElement('input');
                    inpUrl.type = 'url'; inpUrl.className = 'pa-sl-url'; inpUrl.placeholder = 'URL Gambar (HTTPS)'; inpUrl.value = (item && item.image_url) || '';
                    var inpTitle = document.createElement('input');
                    inpTitle.type = 'text'; inpTitle.className = 'pa-sl-title'; inpTitle.placeholder = 'Judul / Keterangan (opsional)'; inpTitle.value = (item && item.title) || '';
                    var actBox = document.createElement('div');
                    actBox.style.cssText = 'display:flex;gap:4px;';
                    var pick = document.createElement('button');
                    pick.type = 'button'; pick.className = 'button button-small pa-media-pick-row'; pick.textContent = 'Media';
                    pick.addEventListener('click', function(){
                        if (window.paOpenMediaPicker) { window.paOpenMediaPicker(function(url){ inpUrl.value = url; }); }
                    });
                    var del = document.createElement('button');
                    del.type = 'button'; del.className = 'button button-small'; del.textContent = '✕';
                    del.addEventListener('click', function(){ row.remove(); });
                    actBox.appendChild(pick); actBox.appendChild(del);
                    row.appendChild(inpUrl); row.appendChild(inpTitle); row.appendChild(actBox);
                    slListEl.appendChild(row);
                }
                function renderSlideEditorList(items){
                    if (!slListEl) return;
                    slListEl.replaceChildren();
                    if (!items || !items.length) { addSlideRow({}); }
                    else { items.forEach(addSlideRow); }
                    if (slWrapEl && slSrcEl) slWrapEl.style.display = (slSrcEl.value === 'custom') ? '' : 'none';
                }
                var addSlBtn = document.getElementById('pa-ed-sl-add');
                if (addSlBtn) { addSlBtn.addEventListener('click', function(){ addSlideRow({}); }); }
                document.querySelectorAll('.pa-ed-cnt-pre').forEach(function(btn){
                    btn.addEventListener('click', function(){
                        var ci = document.getElementById('pa-ed-count');
                        if (ci) ci.value = btn.getAttribute('data-cnt') || '10';
                    });
                });

                document.getElementById('pa-ed-apply').addEventListener('click', function(){
                    var id = document.getElementById('pa-ed-id').value;
                    var b = byId(id);
                    if (!b) return;
                    var prevX = b.x, prevY = b.y;
                    b.title = document.getElementById('pa-ed-title').value.trim() || b.title;
                    b.w = clamp(parseInt(document.getElementById('pa-ed-w').value, 10) || b.w, 2, 12);
                    b.x = clamp(parseInt(document.getElementById('pa-ed-x').value, 10) || b.x, 1, 13 - b.w);
                    b.y = clamp(parseInt(document.getElementById('pa-ed-y').value, 10) || b.y, 1, 40);
                    b.h = clamp(parseInt(document.getElementById('pa-ed-h').value, 10) || b.h, 1, 4);
                    b.config = b.config || {};

                    if (b.type === 'welcome') {
                        var wMode = document.getElementById('pa-ed-w-mode').value || 'single';
                        var wLim  = clamp(parseInt(document.getElementById('pa-ed-w-cflimit').value, 10) || 9, 3, 25);
                        var wCfT  = document.getElementById('pa-ed-w-cftitle').value.trim();
                        var wCfS  = document.getElementById('pa-ed-w-cfsub').value.trim();
                        var wKick = document.getElementById('pa-ed-w-kicker').value.trim();
                        globals.leader_display_mode       = wMode;
                        globals.leader_coverflow_limit    = wLim;
                        globals.leader_coverflow_title    = wCfT;
                        globals.leader_coverflow_subtitle = wCfS;
                        if (wCfT) b.config.cf_title = wCfT;
                        else delete b.config.cf_title;
                        if (wCfS) b.config.cf_subtitle = wCfS;
                        else delete b.config.cf_subtitle;
                        if (wKick) b.config.welcome_kicker = wKick;
                        else delete b.config.welcome_kicker;
                    } else if (b.type === 'hero_slider') {
                        globals.home_show_ticker = document.getElementById('pa-ed-show-ticker').checked ? '1' : '0';
                        globals.home_ticker_text = document.getElementById('pa-ed-ticker').value.trim();
                        if (topShowChk) topShowChk.checked = (globals.home_show_ticker !== '0');
                        if (topTickTxt) topTickTxt.value = globals.home_ticker_text;
                        syncTickerPreview();
                        globals.hero_layout        = document.getElementById('pa-ed-hlayout').value || 'split';
                        globals.hero_pattern       = document.getElementById('pa-ed-hpattern').value || 'islamic';
                        globals.hero_photo_url     = document.getElementById('pa-ed-hphoto').value.trim();
                        globals.hero_photo_caption = document.getElementById('pa-ed-hpcap').value.trim();
                        var edOvOpSave = document.getElementById('pa-ed-ov-opacity');
                        var edOvAutoSave = document.getElementById('pa-ed-ov-auto');
                        var edOvClrSave = document.getElementById('pa-ed-ov-color');
                        var parsedOvOp = edOvOpSave ? parseInt(edOvOpSave.value, 10) : 72;
                        globals.hero_overlay_opacity = isNaN(parsedOvOp) ? 72 : clamp(parsedOvOp, 0, 95);
                        globals.hero_overlay_color   = (edOvAutoSave && edOvAutoSave.checked) ? '' : (edOvClrSave ? edOvClrSave.value.trim() : '');
                        globals.home_hero_kicker = document.getElementById('pa-ed-kicker').value.trim();
                        globals.home_hero_title  = document.getElementById('pa-ed-htitle').value.trim();
                        globals.home_hero_lead   = document.getElementById('pa-ed-hlead').value.trim();
                        b.config.autoplay_sec    = clamp(parseInt(document.getElementById('pa-ed-hero-sl-auto').value, 10) || 0, 0, 15);
                        if (!(heroSlidesWasEmpty && !heroSlidesTouched)) {
                            var hSlides = [];
                            if (heroSlListEl) {
                                heroSlListEl.querySelectorAll('.pa-slide-row').forEach(function(r){
                                    var u = ((r.querySelector('.pa-hsl-url') || {}).value || '').trim();
                                    var k = ((r.querySelector('.pa-hsl-kicker') || {}).value || '').trim();
                                    var t = ((r.querySelector('.pa-hsl-title') || {}).value || '').trim();
                                    var s = ((r.querySelector('.pa-hsl-sub') || {}).value || '').trim();
                                    var c = ((r.querySelector('.pa-hsl-cta') || {}).value || '').trim();
                                    var l = ((r.querySelector('.pa-hsl-link') || {}).value || '').trim();
                                    if (u || k || t || s) hSlides.push({ image_url: u, kicker: k, title: t, subtitle: s, cta_label: c, link_url: l });
                                });
                            }
                            if (hSlides.length) b.config.slides = hSlides;
                            else delete b.config.slides;
                        }
                    } else if (b.type === 'schedule') {
                        var su = document.getElementById('pa-ed-sipp-url').value.trim();
                        b.config.embed_url = su;
                        globals.sipp_slide_url = su;
                        b.config.default_tab = document.getElementById('pa-ed-sched-tab').value;
                        b.config.height = clamp(parseInt(document.getElementById('pa-ed-sched-h').value, 10) || 480, 320, 900);
                        b.config.fit_mode = document.getElementById('pa-ed-sched-fit').value || 'auto';
                    } else if (b.type === 'survey') {
                        globals.home_survey_period = document.getElementById('pa-ed-sper').value.trim();
                        globals.home_survey_grade  = document.getElementById('pa-ed-sgrd').value.trim();
                        globals.home_survey_skm    = document.getElementById('pa-ed-skm').value.trim();
                        globals.home_survey_spak   = document.getElementById('pa-ed-spak').value.trim();
                        globals.home_survey_spkp   = document.getElementById('pa-ed-spkp').value.trim();
                    } else if (b.type === 'news' || b.type === 'category_posts' || b.type === 'announcements' || b.type === 'videos' || b.type === 'greetings' || b.type === 'dirput' || b.type === 'inovasi' || b.type === 'sipp_perkara' || b.type === 'central_feeds' || b.type === 'articles' || b.type === 'pimpinan_coverflow' || b.type === 'youtube_channel' || b.type === 'social_feed') {
                        var maxCnt = (b.type === 'sipp_perkara') ? 25 : (b.type === 'inovasi' ? 20 : 12);
                        var minCnt = (b.type === 'sipp_perkara') ? 3 : (b.type === 'inovasi' ? 2 : 1);
                        var defSaveCnt = (b.type === 'sipp_perkara') ? 5 : (b.type === 'inovasi' ? 12 : 4);
                        var cnt = clamp(parseInt(document.getElementById('pa-ed-count').value, 10) || defSaveCnt, minCnt, maxCnt);
                        if (b.type === 'sipp_perkara') {
                            b.config.limit = cnt;
                            delete b.config.count;
                        } else {
                            b.config.count = cnt;
                            b.config.limit = cnt;
                            if (b.type === 'inovasi') {
                                b.config.count_custom = '1';
                            }
                        }
                        if (b.type === 'news' || b.type === 'category_posts') {
                            b.config.category_slug = document.getElementById('pa-ed-news-cat').value.trim();
                            b.config.exclude_cat   = document.getElementById('pa-ed-news-exclude').value.trim();
                            b.config.orderby       = document.getElementById('pa-ed-news-orderby').value || 'date';
                            b.config.card_size     = document.getElementById('pa-ed-news-size').value || 'auto';
                            b.config.columns       = document.getElementById('pa-ed-news-cols').value || 'auto';
                            b.config.news_layout   = document.getElementById('pa-ed-news-layout').value || 'grid';
                            b.config.show_excerpt  = document.getElementById('pa-ed-news-excerpt').checked ? '1' : '0';
                            b.config.show_date     = document.getElementById('pa-ed-news-date').checked ? '1' : '0';
                            b.config.show_badge    = document.getElementById('pa-ed-news-badge').checked ? '1' : '0';
                            b.config.show_tabs     = document.getElementById('pa-ed-news-tabs').checked ? '1' : '0';
                            b.config.show_more     = document.getElementById('pa-ed-news-more').checked ? '1' : '0';
                        } else if (b.type === 'announcements') {
                            var adt = document.getElementById('pa-ed-ann-default').value || 'auto';
                            var aor = document.getElementById('pa-ed-ann-order').value.trim();
                            b.config.ann_default_tab = adt;
                            b.config.default_tab     = adt;
                            if (aor) b.config.tab_order = aor;
                            else delete b.config.tab_order;
                        } else if (b.type === 'pimpinan_coverflow') {
                            b.config.cf_source  = document.getElementById('pa-ed-cf-source').value || 'pimpinan';
                            b.config.cf_compact = document.getElementById('pa-ed-cf-compact').checked ? '1' : '0';
                            var cfs = document.getElementById('pa-ed-cf-sub').value.trim();
                            if (cfs) b.config.subtitle = cfs;
                            else delete b.config.subtitle;
                        } else if (b.type === 'youtube_channel') {
                            b.config.yt_source = document.getElementById('pa-ed-yt-src').value.trim();
                            b.config.yt_manual = document.getElementById('pa-ed-yt-manual').value.trim();
                        } else if (b.type === 'central_feeds') {
                            b.config.central_style = document.getElementById('pa-ed-central-style').value || 'tabs';
                        } else if (b.type === 'articles') {
                            b.config.article_layout  = document.getElementById('pa-ed-art-layout').value || 'tabs';
                            b.config.article_cat     = document.getElementById('pa-ed-art-cat').value.trim();
                            b.config.fallback_berita = document.getElementById('pa-ed-art-fallback').checked ? '1' : '0';
                        }
                    } else if (b.type === 'stats') {
                        b.config.stats_style = document.getElementById('pa-ed-stats-style').value || 'auto';
                    } else if (b.type === 'custom') {
                        b.config.embed_url = document.getElementById('pa-ed-embed').value.trim();
                        b.config.height    = clamp(parseInt(document.getElementById('pa-ed-embed-h').value, 10) || 420, 260, 900);
                        b.config.body      = document.getElementById('pa-ed-body').value;
                        b.config.cta_label = document.getElementById('pa-ed-ctalbl').value.trim();
                        b.config.cta_url   = document.getElementById('pa-ed-ctaurl').value.trim();
                    } else if (b.type === 'iframe_embed') {
                        b.config.embed_url       = document.getElementById('pa-ed-if-url').value.trim();
                        b.config.height          = clamp(parseInt(document.getElementById('pa-ed-if-h').value, 10) || 440, 260, 900);
                        b.config.show_fullscreen = document.getElementById('pa-ed-if-fs').checked ? '1' : '0';
                        b.config.caption         = document.getElementById('pa-ed-if-cap').value.trim();
                    } else if (b.type === 'aco_cctv') {
                        var acoU = document.getElementById('pa-ed-aco-url').value.trim();
                        if (acoU) b.config.aco_url = acoU;
                        else delete b.config.aco_url;
                        var acoS = document.getElementById('pa-ed-aco-sub').value.trim();
                        if (acoS) b.config.subtitle = acoS;
                        else delete b.config.subtitle;
                        b.config.height        = clamp(parseInt(document.getElementById('pa-ed-aco-h').value, 10) || 380, 260, 900);
                        var acoP = document.getElementById('pa-ed-aco-poster').value.trim();
                        if (acoP) b.config.poster_url = acoP;
                        else delete b.config.poster_url;
                        b.config.show_open_btn = document.getElementById('pa-ed-aco-openbtn').checked ? '1' : '0';
                    } else if (b.type === 'image_banner') {
                        b.config.image_url = document.getElementById('pa-ed-img-url').value.trim();
                        b.config.image_fit = document.getElementById('pa-ed-img-fit').value;
                        b.config.height    = clamp(parseInt(document.getElementById('pa-ed-img-h').value, 10) || 360, 180, 900);
                        b.config.image_alt = document.getElementById('pa-ed-img-alt').value.trim();
                        b.config.caption   = b.config.image_alt;
                        b.config.link_url  = document.getElementById('pa-ed-img-link').value.trim();
                    } else if (b.type === 'photo_slider') {
                        b.config.slide_source = document.getElementById('pa-ed-sl-src').value;
                        b.config.autoplay_sec = clamp(parseInt(document.getElementById('pa-ed-sl-auto').value, 10) || 0, 0, 15);
                        b.config.height       = clamp(parseInt(document.getElementById('pa-ed-sl-h').value, 10) || 360, 220, 720);
                        var collected = [];
                        if (slListEl) {
                            slListEl.querySelectorAll('.pa-slide-row').forEach(function(r){
                                var u = (r.querySelector('.pa-sl-url') || {}).value || '';
                                var t = (r.querySelector('.pa-sl-title') || {}).value || '';
                                if (u.trim()) collected.push({ image_url: u.trim(), title: t.trim(), link_url: '' });
                            });
                        }
                        b.config.slides = collected;
                    } else if (b.type === 'services' || b.type === 'directory') {
                        if (b.type === 'services') {
                            var svcStSelSave = document.getElementById('pa-ed-svc-style');
                            b.config.services_style = svcStSelSave ? (svcStSelSave.value || 'cards') : 'cards';
                        }
                        if (cardsResetFlag) {
                            delete b.config.items;
                            delete b.config.subtitle;
                        } else {
                            var subVal = cardsSubEl ? cardsSubEl.value.trim() : '';
                            if (subVal) b.config.subtitle = subVal;
                            else delete b.config.subtitle;
                            var cardCols = [];
                            if (cardsListEl) {
                                cardsListEl.querySelectorAll('.pa-card-row').forEach(function(r){
                                    var t = ((r.querySelector('.pa-crd-title') || {}).value || '').trim();
                                    if (!t) return;
                                    cardCols.push({
                                        title:     t,
                                        badge:     ((r.querySelector('.pa-crd-badge') || {}).value || '').trim(),
                                        tip:       ((r.querySelector('.pa-crd-tip') || {}).value || '').trim(),
                                        slug:      r.dataset.slug || '',
                                        url:       ((r.querySelector('.pa-crd-url') || {}).value || '').trim(),
                                        icon_key:  r.dataset.iconKey || 'star',
                                        image_url: ((r.querySelector('.pa-crd-img') || {}).value || '').trim(),
                                        new_tab:   !!((r.querySelector('.pa-crd-newtab') || {}).checked)
                                    });
                                });
                            }
                            if (cardCols.length) b.config.items = cardCols;
                        }
                    }
                    resolveLayout(b.id, prevY, (b.y > prevY ? 1 : (b.y < prevY ? -1 : 0)), prevX);
                    markDirty();
                    dlg.close();
                    render();
                });

                function startDragOrResize(ev, block, mode, cardEl){
                    if (ev.button !== 0) return;
                    ev.preventDefault();
                    selectedId = block.id;
                    var rect = canvas.getBoundingClientRect();
                    var colW = (rect.width + 10) / 12;
                    var rowH = 94;
                    var startX = ev.clientX, startY = ev.clientY;
                    var origX = block.x, origY = block.y, origW = block.w, origH = block.h;
                    cardEl.classList.add('is-dragging');

                    function onMove(mv){
                        var dxCols = Math.round((mv.clientX - startX) / colW);
                        var dyRows = Math.round((mv.clientY - startY) / rowH);
                        if (mode === 'drag') {
                            block.x = clamp(origX + dxCols, 1, 13 - block.w);
                            block.y = clamp(origY + dyRows, 1, 40);
                        } else {
                            block.w = clamp(origW + dxCols, 2, 13 - origX);
                            block.h = clamp(origH + dyRows, 1, 4);
                        }
                        cardEl.style.gridColumn = block.x + ' / span ' + block.w;
                        cardEl.style.gridRow = block.y + ' / span ' + block.h;
                        var sz = cardEl.querySelector('.pa-gb-size');
                        if (sz) sz.textContent = block.w + '×' + block.h;
                    }
                    function onUp(){
                        document.removeEventListener('pointermove', onMove);
                        document.removeEventListener('pointerup', onUp);
                        cardEl.classList.remove('is-dragging');
                        var changed = (block.x !== origX || block.y !== origY || block.w !== origW || block.h !== origH);
                        if (changed) {
                            var dyDir = (mode === 'drag') ? (block.y - origY) : 0;
                            resolveLayout(block.id, origY, dyDir, origX);
                            markDirty();
                        }
                        render();
                    }
                    document.addEventListener('pointermove', onMove);
                    document.addEventListener('pointerup', onUp);
                }

                function render(){
                    sortBlocks();
                    canvas.replaceChildren();
                    tbody.replaceChildren();
                    var rowsMin = Math.max(6, maxRow() + 1);
                    canvas.style.minHeight = (rowsMin * 94) + 'px';
                    var minY = blocks.length ? blocks[0].y : 1;
                    var maxY = blocks.length ? blocks[blocks.length - 1].y : 1;

                    blocks.forEach(function(b){
                        var meta = catalog[b.type] || { label: b.type, icon: '▪' };
                        var card = document.createElement('div');
                        card.className = 'pa-gb-card' + (b.id === selectedId ? ' is-selected' : '') + (!b.enabled ? ' is-hidden-blk' : '');
                        card.style.gridColumn = b.x + ' / span ' + b.w;
                        card.style.gridRow = b.y + ' / span ' + b.h;

                        var head = document.createElement('div');
                        head.className = 'pa-gb-head';

                        var tWrap = document.createElement('div');
                        tWrap.style.minWidth = '0';
                        var tLine = document.createElement('div');
                        tLine.className = 'pa-gb-title';
                        var ico = document.createElement('span');
                        ico.textContent = meta.icon;
                        var tTxt = document.createElement('span');
                        tTxt.textContent = b.title;
                        tLine.appendChild(ico);
                        tLine.appendChild(tTxt);
                        var sub = document.createElement('div');
                        sub.className = 'pa-gb-sub';
                        var subExtra = '';
                        if (b.type === 'sipp_perkara') subExtra = ' · ' + ((b.config && (b.config.limit || b.config.count)) || 5) + ' perkara (auto-scroll)';
                        else if (b.type === 'services') {
                            var stMap = { judicial_registry: 'Judicial Registry', civic_ledger: 'Ledger 01–08', emerald_band: 'Band Zamrud', dock_strip: 'Dock Strip', editorial_list: 'Editorial 2-Kolom' };
                            var stKey = (b.config && b.config.services_style) || globals.services_style || 'cards';
                            if (stMap[stKey]) subExtra = ' · ' + stMap[stKey];
                        }
                        else if (b.type === 'news' || b.type === 'category_posts') {
                            var catInfo = (b.config && b.config.category_slug) ? (' · Kategori: ' + b.config.category_slug) : '';
                            var szInfo  = (b.config && b.config.card_size === 'compact') ? ' · Ringkas' : ((b.config && b.config.card_size === 'large') ? ' · Besar' : ((b.config && b.config.card_size === 'auto') ? ' · Adaptif' : ' · Standar'));
                            var lyInfo  = (b.config && b.config.news_layout === 'bento') ? ' · Bento' : ((b.config && b.config.news_layout === 'magazine') ? ' · Majalah' : ((b.config && b.config.news_layout === 'list') ? ' · List' : ''));
                            subExtra = catInfo + szInfo + lyInfo;
                        }
                        else if (b.type === 'hero_slider') {
                            if ((globals.hero_layout || 'split') === 'editorial_slider') subExtra += ' · Slider Editorial';
                            if (b.config && Array.isArray(b.config.slides) && b.config.slides.length) subExtra += ' · ' + b.config.slides.length + ' slide';
                        }
                        else if (b.type === 'stats') subExtra = (b.config && b.config.stats_style === 'compact') ? ' · Ringkas Klasik' : ((b.config && b.config.stats_style === 'wide_chart') ? ' · Grafik Lebar' : '');
                        else if (b.type === 'central_feeds') subExtra = ' · ' + ((b.config && b.config.central_style === 'tri_column') ? 'Kolom Sejajar' : 'Tab Ringkas');
                        else if (b.type === 'articles') subExtra = ' · ' + ((b.config && b.config.article_layout) || 'tabs');
                        else if (b.type === 'pimpinan_coverflow') subExtra = ' · ' + ((b.config && b.config.cf_source) || 'pimpinan') + (b.config && b.config.cf_compact === '1' ? ' · Kompak' : '');
                        else if (b.type === 'welcome') {
                            var hasCfBlk = blocks.some(function(it){ return it && it.enabled && it.type === 'pimpinan_coverflow'; });
                            if (!hasCfBlk && globals.leader_display_mode && globals.leader_display_mode !== 'single') {
                                var cfTPrev = (b.config && b.config.cf_title) || globals.leader_coverflow_title || '';
                                subExtra = ' · + Coverflow 3D ' + (globals.leader_display_mode === 'coverflow_pegawai' ? 'Pegawai' : 'Pimpinan') + (cfTPrev ? ' ("' + cfTPrev + '")' : '');
                            }
                        }
                        else if (b.type === 'youtube_channel') subExtra = ' · Playlist & Lite Player';
                        sub.textContent = meta.label + subExtra;
                        tWrap.appendChild(tLine);
                        tWrap.appendChild(sub);

                        var acts = document.createElement('div');
                        acts.className = 'pa-gb-acts';
                        var btnUp = document.createElement('button');
                        btnUp.type = 'button'; btnUp.className = 'pa-gb-iconbtn'; btnUp.title = 'Naikkan 1 baris'; btnUp.textContent = '↑';
                        btnUp.disabled = (b.y <= minY);
                        btnUp.addEventListener('click', function(e){ e.stopPropagation(); moveBlockRow(b.id, -1); });
                        var btnDn = document.createElement('button');
                        btnDn.type = 'button'; btnDn.className = 'pa-gb-iconbtn'; btnDn.title = 'Turunkan 1 baris'; btnDn.textContent = '↓';
                        btnDn.disabled = (b.y >= maxY);
                        btnDn.addEventListener('click', function(e){ e.stopPropagation(); moveBlockRow(b.id, 1); });
                        var btnEd = document.createElement('button');
                        btnEd.type = 'button'; btnEd.className = 'pa-gb-iconbtn'; btnEd.title = 'Ubah isi & posisi'; btnEd.textContent = '✎';
                        btnEd.addEventListener('click', function(e){ e.stopPropagation(); openEdit(b.id); });
                        var btnVis = document.createElement('button');
                        btnVis.type = 'button'; btnVis.className = 'pa-gb-iconbtn'; btnVis.title = b.enabled ? 'Sembunyikan' : 'Tampilkan'; btnVis.textContent = b.enabled ? '👁' : '◌';
                        btnVis.addEventListener('click', function(e){ e.stopPropagation(); b.enabled = !b.enabled; markDirty(); render(); });
                        var btnDel = document.createElement('button');
                        btnDel.type = 'button'; btnDel.className = 'pa-gb-iconbtn'; btnDel.title = 'Hapus blok'; btnDel.textContent = '🗑';
                        btnDel.addEventListener('click', function(e){
                            e.stopPropagation();
                            if (!confirm('Hapus blok "' + b.title + '" dari Beranda?')) return;
                            blocks = blocks.filter(function(it){ return it.id !== b.id; });
                            compactRows();
                            markDirty();
                            render();
                        });
                        acts.appendChild(btnUp); acts.appendChild(btnDn); acts.appendChild(btnEd); acts.appendChild(btnVis); acts.appendChild(btnDel);

                        head.appendChild(tWrap); head.appendChild(acts);

                        var foot = document.createElement('div');
                        foot.className = 'pa-gb-meta';
                        var sz = document.createElement('span');
                        sz.className = 'pa-gb-size';
                        sz.textContent = b.w + '×' + b.h;
                        var pos = document.createElement('span');
                        pos.textContent = 'Kol ' + b.x + ' · Brs ' + b.y;
                        foot.appendChild(sz); foot.appendChild(pos);

                        var rz = document.createElement('span');
                        rz.className = 'pa-gb-resize';
                        rz.title = 'Tarik untuk ubah ukuran';
                        rz.textContent = '↘';
                        rz.addEventListener('pointerdown', function(e){ e.stopPropagation(); startDragOrResize(e, b, 'resize', card); });

                        card.addEventListener('pointerdown', function(e){
                            if (e.target.closest('button,.pa-gb-resize')) return;
                            startDragOrResize(e, b, 'drag', card);
                        });
                        card.appendChild(head); card.appendChild(foot); card.appendChild(rz);
                        canvas.appendChild(card);

                        var tr = document.createElement('tr');
                        var td1 = document.createElement('td');
                        var st1 = document.createElement('strong'); st1.textContent = meta.icon + ' ' + b.title;
                        td1.appendChild(st1);
                        var td2 = document.createElement('td'); td2.textContent = meta.label;
                        var td3 = document.createElement('td'); td3.textContent = 'kolom ' + b.x + ', baris ' + b.y;
                        var td4 = document.createElement('td'); td4.textContent = b.w + '/12 × ' + b.h + ' baris';
                        var td5 = document.createElement('td');
                        var pill = document.createElement('span');
                        pill.style.cssText = 'display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700;' + (b.enabled ? 'background:#dcfce7;color:#166534;' : 'background:#f1f5f9;color:#64748b;');
                        pill.textContent = b.enabled ? 'Tampil' : 'Tersembunyi';
                        td5.appendChild(pill);
                        var td6 = document.createElement('td');
                        var aWrap = document.createElement('div'); aWrap.style.cssText = 'display:flex;gap:4px;flex-wrap:wrap;';
                        var tbUp = document.createElement('button'); tbUp.type = 'button'; tbUp.className = 'button button-small'; tbUp.title = 'Naikkan baris'; tbUp.textContent = '↑';
                        tbUp.disabled = (b.y <= minY);
                        tbUp.addEventListener('click', function(){ moveBlockRow(b.id, -1); });
                        var tbDn = document.createElement('button'); tbDn.type = 'button'; tbDn.className = 'button button-small'; tbDn.title = 'Turunkan baris'; tbDn.textContent = '↓';
                        tbDn.disabled = (b.y >= maxY);
                        tbDn.addEventListener('click', function(){ moveBlockRow(b.id, 1); });
                        var tbEd = document.createElement('button'); tbEd.type = 'button'; tbEd.className = 'button button-small'; tbEd.textContent = 'Ubah';
                        tbEd.addEventListener('click', function(){ openEdit(b.id); });
                        var tbVis = document.createElement('button'); tbVis.type = 'button'; tbVis.className = 'button button-small'; tbVis.textContent = b.enabled ? 'Sembunyi' : 'Tampil';
                        tbVis.addEventListener('click', function(){ b.enabled = !b.enabled; markDirty(); render(); });
                        var tbDel = document.createElement('button'); tbDel.type = 'button'; tbDel.className = 'button button-small'; tbDel.style.color = '#b91c1c'; tbDel.textContent = '✕';
                        tbDel.addEventListener('click', function(){
                            if (!confirm('Hapus blok "' + b.title + '"?')) return;
                            blocks = blocks.filter(function(it){ return it.id !== b.id; });
                            compactRows();
                            markDirty();
                            render();
                        });
                        aWrap.appendChild(tbUp); aWrap.appendChild(tbDn); aWrap.appendChild(tbEd); aWrap.appendChild(tbVis); aWrap.appendChild(tbDel);
                        td6.appendChild(aWrap);
                        tr.appendChild(td1); tr.appendChild(td2); tr.appendChild(td3); tr.appendChild(td4); tr.appendChild(td5); tr.appendChild(td6);
                        tbody.appendChild(tr);
                    });
                }

                if (addBtn && addSel) {
                    addBtn.addEventListener('click', function(){
                        var t = addSel.value;
                        var m = catalog[t] || { label: t, default_w: 6, default_h: 1 };
                        var nb = {
                            id: 'blk_' + t + '_' + Date.now().toString(36),
                            type: t,
                            title: m.label,
                            x: 1,
                            y: maxRow() + 1,
                            w: m.default_w || 6,
                            h: m.default_h || 1,
                            enabled: true,
                            config: {}
                        };
                        blocks.push(nb);
                        selectedId = nb.id;
                        markDirty();
                        render();
                        openEdit(nb.id);
                    });
                }

                var topShowChk = document.getElementById('pa-gb-top-show-ticker');
                var topTickLbl = document.getElementById('pa-gb-top-ticker-lbl');
                var topTickTxt = document.getElementById('pa-gb-top-ticker-txt');
                var livePrev   = document.getElementById('pa-ticker-live-prev');
                var tlpTag     = document.getElementById('pa-tlp-tag');
                var tlpT1      = document.getElementById('pa-tlp-t1');
                var tlpT2      = document.getElementById('pa-tlp-t2');
                function syncTickerPreview(){
                    if (!livePrev) return;
                    var on  = !topShowChk || topShowChk.checked;
                    var lbl = topTickLbl ? (topTickLbl.value.trim() || 'INFO LAYANAN') : 'INFO LAYANAN';
                    var txt = topTickTxt ? topTickTxt.value.trim() : '';
                    livePrev.hidden = (!on || txt === '');
                    if (tlpTag) tlpTag.textContent = lbl;
                    if (tlpT1) tlpT1.textContent = txt;
                    if (tlpT2) tlpT2.textContent = txt;
                }
                if (topShowChk) topShowChk.addEventListener('change', function(){ syncTickerPreview(); markDirty(); });
                if (topTickLbl) topTickLbl.addEventListener('input', function(){ syncTickerPreview(); markDirty(); });
                if (topTickTxt) topTickTxt.addEventListener('input', function(){ syncTickerPreview(); markDirty(); });
                syncTickerPreview();

                if (saveFrm) {
                    saveFrm.addEventListener('submit', function(){
                        clearDirty();
                        jsonInp.value = JSON.stringify(blocks);
                        document.getElementById('pa-gb-h-show-ticker').value = topShowChk ? (topShowChk.checked ? '1' : '0') : (globals.home_show_ticker || '1');
                        document.getElementById('pa-gb-h-ticker-lbl').value  = topTickLbl ? (topTickLbl.value.trim() || 'INFO LAYANAN') : (globals.home_ticker_label || 'INFO LAYANAN');
                        document.getElementById('pa-gb-h-ticker').value      = topTickTxt ? topTickTxt.value.trim() : (globals.home_ticker_text || '');
                        document.getElementById('pa-gb-h-kicker').value  = globals.home_hero_kicker || '';
                        document.getElementById('pa-gb-h-title').value   = globals.home_hero_title || '';
                        document.getElementById('pa-gb-h-lead').value    = globals.home_hero_lead || '';
                        document.getElementById('pa-gb-h-layout').value  = globals.hero_layout || 'split';
                        document.getElementById('pa-gb-h-pattern').value = globals.hero_pattern || 'islamic';
                        document.getElementById('pa-gb-h-photo').value   = globals.hero_photo_url || '';
                        document.getElementById('pa-gb-h-pcap').value    = globals.hero_photo_caption || '';
                        var hOvClrInp = document.getElementById('pa-gb-h-ov-color');
                        var hOvOpInp  = document.getElementById('pa-gb-h-ov-opacity');
                        if (hOvClrInp) hOvClrInp.value = globals.hero_overlay_color || '';
                        if (hOvOpInp) {
                            var opOut = (typeof globals.hero_overlay_opacity === 'number') ? globals.hero_overlay_opacity : parseInt(globals.hero_overlay_opacity, 10);
                            hOvOpInp.value = String(isNaN(opOut) ? 72 : clamp(opOut, 0, 95));
                        }
                        document.getElementById('pa-gb-h-sper').value   = globals.home_survey_period || '';
                        document.getElementById('pa-gb-h-sgrd').value   = globals.home_survey_grade || '';
                        document.getElementById('pa-gb-h-skm').value    = globals.home_survey_skm || '';
                        document.getElementById('pa-gb-h-spak').value   = globals.home_survey_spak || '';
                        document.getElementById('pa-gb-h-spkp').value   = globals.home_survey_spkp || '';
                        var hLdrM = document.getElementById('pa-gb-h-ldr-mode');
                        var hLdrL = document.getElementById('pa-gb-h-ldr-limit');
                        var hLdrT = document.getElementById('pa-gb-h-ldr-title');
                        var hLdrS = document.getElementById('pa-gb-h-ldr-sub');
                        if (hLdrM) hLdrM.value = globals.leader_display_mode || 'single';
                        if (hLdrL) hLdrL.value = String(globals.leader_coverflow_limit || 9);
                        if (hLdrT) hLdrT.value = globals.leader_coverflow_title || '';
                        if (hLdrS) hLdrS.value = globals.leader_coverflow_subtitle || '';
                    });
                }
                render();
            })();
            </script>

        <?php elseif ($activeTab === 'settings') :
            $isAdoption   = (!empty($cfg['preserve_existing_design']) && (string) $cfg['preserve_existing_design'] === '1');
            $seededOption = get_option('pa_sinova_seeded_pages', array());
            $seededCount  = is_array($seededOption) ? count($seededOption) : 0;
            $dirputPrev   = function_exists('pa_portal_dirput_resolve_urls') ? pa_portal_dirput_resolve_urls() : array();
            $acoLogoNow     = trim((string) ($cfg['aco_logo_url'] ?? ''));
            $logoNow        = trim((string) ($cfg['logo_url'] ?? ''));
            $faviconNow     = trim((string) ($cfg['favicon_url'] ?? ''));
            $favPrevSrc     = $faviconNow !== '' ? $faviconNow : ($logoNow !== '' ? $logoNow : wp_make_link_relative(home_url('/favicon.svg')));
            $heroPhotoNow   = trim((string) ($cfg['hero_photo_url'] ?? ''));
            $heroPrevSrc    = $heroPhotoNow !== '' ? $heroPhotoNow : pa_sinova_asset_url('dummy-gedung-pa.svg');
            $leaderPhotoNow = trim((string) ($cfg['leader_photo_url'] ?? ''));
            $leaderPrevSrc  = $leaderPhotoNow !== '' ? $leaderPhotoNow : pa_sinova_asset_url('dummy-pimpinan.svg');
        ?>
            <?php if ($isAdoption) : ?>
                <div class="notice notice-info inline" style="margin:0 0 16px;padding:10px 14px;">
                    <strong>Mode Adopsi Situs Lama sedang AKTIF</strong> <?php echo pa_sinova_info_tip('Seeder 1-Klik hanya melengkapi halaman yang kurang tanpa mengubah tema, menu, maupun Beranda lama.', 'Info mode adopsi'); ?>
                    · <a href="<?php echo esc_url($tabBaseUrl . 'migration'); ?>">Kelola</a>
                </div>
            <?php endif; ?>
            <div id="pa-settings-shell" style="max-width:1020px;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                    <h2 style="margin:0;color:#056e4f;font-size:17px;display:inline-flex;align-items:center;gap:4px;">
                        Pengaturan Satker
                        <?php echo pa_sinova_info_tip('Atur identitas satker, tampilan beranda, integrasi layanan & medsos, serta footer dari 4 tab berurutan ini. Satu tombol Simpan Pengaturan menyimpan semua tab, menyinkronkan feed medsos otomatis, dan membersihkan cache Beranda.', 'Info Pengaturan Satker'); ?>
                    </h2>
                </div>

                <div class="pa-set-tabs" role="tablist" aria-label="Kategori Pengaturan Satker">
                    <button type="button" class="pa-set-tab is-active" role="tab" aria-selected="true" data-stab="identity">1. Identitas &amp; Pimpinan</button>
                    <button type="button" class="pa-set-tab" role="tab" aria-selected="false" data-stab="appearance">2. Tampilan &amp; Hero</button>
                    <button type="button" class="pa-set-tab" role="tab" aria-selected="false" data-stab="integrations">3. Integrasi &amp; Medsos</button>
                    <button type="button" class="pa-set-tab" role="tab" aria-selected="false" data-stab="footer">4. Footer &amp; Hak Cipta</button>
                </div>

                <form method="post" id="pa-settings-main-form" novalidate>
                    <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                    <input type="hidden" name="pa_sinova_action" value="save_settings">
                    <input type="hidden" name="preserve_existing_design" value="<?php echo $isAdoption ? '1' : '0'; ?>">

                    <div class="pa-set-panel" data-spanel="identity">
                        <details class="pa-set-acc" open>
                            <summary><span>Identitas Instansi, Logo &amp; Favicon</span><span class="pa-acc-meta"><span class="pa-acc-chev" aria-hidden="true">▾</span></span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Nama Satker</th><td><input type="text" name="satker_name" class="regular-text" value="<?php echo esc_attr($cfg['satker_name']); ?>"></td></tr>
                                    <tr><th>URL Logo Resmi <?php echo pa_sinova_info_tip('Tampil di Header situs, Footer, Sidebar Admin SINOVA, pratinjau OG WhatsApp, serta fallback Favicon.', 'Info Logo Resmi'); ?></th><td>
                                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                            <span class="pa-media-preview"><img id="pa-set-logo-preview" src="<?php echo esc_url($logoNow !== '' ? $logoNow : wp_make_link_relative(home_url('/favicon.svg'))); ?>" alt="Pratinjau Logo"></span>
                                            <input type="url" id="pa-set-logo-url" name="logo_url" class="regular-text" value="<?php echo esc_attr($logoNow); ?>" placeholder="https://.../logo-pa.png">
                                            <button type="button" class="button pa-btn-lite pa-media-pick-btn" data-target="pa-set-logo-url" data-preview="pa-set-logo-preview">Pilih Media</button>
                                            <button type="button" class="button pa-btn-lite pa-quick-upload-btn" data-target="pa-set-logo-url" data-preview="pa-set-logo-preview" title="Unggah gambar langsung tanpa membuka jendela Media Library (lebih ringan di Windows)">Unggah Cepat</button>
                                        </div>
                                        <div style="margin-top:8px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                            <label for="pa-set-logo-bg-style" style="font-size:12.5px;font-weight:600;color:#334155;">Gaya Latar Logo:</label>
                                            <select id="pa-set-logo-bg-style" name="logo_bg_style" aria-label="Gaya Latar Logo">
                                                <option value="transparent" <?php selected($cfg['logo_bg_style'] ?? 'transparent', 'transparent'); ?>>Menyatu Transparan Elegan (PNG)</option>
                                                <option value="glass" <?php selected($cfg['logo_bg_style'] ?? 'transparent', 'glass'); ?>>Bingkai Kaca Aksen Emas</option>
                                                <option value="white" <?php selected($cfg['logo_bg_style'] ?? 'transparent', 'white'); ?>>Kotak Putih Klasik (JPG)</option>
                                            </select>
                                        </div>
                                    </td></tr>
                                    <tr><th>Favicon Website <?php echo pa_sinova_info_tip('Ikon kecil di tab browser (64x64 atau 512x512 PNG/SVG/ICO). Kosongkan untuk mengikuti Logo Resmi.', 'Info Favicon'); ?></th><td>
                                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                            <span class="pa-media-preview" style="width:36px;height:36px;"><img id="pa-set-favicon-preview" src="<?php echo esc_url($favPrevSrc); ?>" alt="Pratinjau Favicon"></span>
                                            <input type="url" id="pa-set-favicon-url" name="favicon_url" class="regular-text" value="<?php echo esc_attr($faviconNow); ?>" placeholder="Kosongkan untuk ikuti Logo / ikon bawaan">
                                            <button type="button" class="button pa-btn-lite pa-media-pick-btn" data-target="pa-set-favicon-url" data-preview="pa-set-favicon-preview">Pilih Favicon</button>
                                            <button type="button" class="button pa-btn-lite pa-quick-upload-btn" data-target="pa-set-favicon-url" data-preview="pa-set-favicon-preview" title="Unggah ikon langsung tanpa membuka jendela Media Library (lebih ringan di Windows)">Unggah Cepat</button>
                                        </div>
                                    </td></tr>
                                </table>
                            </div>
                        </details>

                        <details class="pa-set-acc" open>
                            <summary><span>Kontak, Zona Waktu &amp; Jam Layanan PTSP</span><span class="pa-acc-meta"><span class="pa-set-badge"><?php echo esc_html((string) ($cfg['timezone_zone'] ?? 'WIB')); ?></span><span class="pa-acc-chev" aria-hidden="true">▾</span></span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Alamat Kantor</th><td><input type="text" name="address" class="regular-text" value="<?php echo esc_attr($cfg['address']); ?>"></td></tr>
                                    <tr><th>Telepon / WA PTSP</th><td><input type="text" name="phone" class="regular-text" value="<?php echo esc_attr($cfg['phone']); ?>"></td></tr>
                                    <tr><th>Email Resmi</th><td><input type="email" name="email" class="regular-text" value="<?php echo esc_attr($cfg['email']); ?>"></td></tr>
                                    <tr><th>Jam Sidang <?php echo pa_sinova_info_tip('Contoh: 09:00 WIB s/d Selesai. Tampil pada kartu info jadwal sidang Beranda.', 'Info Jam Sidang'); ?></th><td><input type="text" name="hearing_hours" class="regular-text" value="<?php echo esc_attr($cfg['hearing_hours'] ?? ''); ?>" placeholder="Contoh: 09:00 WIB s/d Selesai"></td></tr>
                                    <tr><th>Zona Waktu Satker <?php echo pa_sinova_info_tip('Mempengaruhi jam live topbar header, jam layanan PTSP, dan jadwal sidang.', 'Info Zona Waktu'); ?></th><td>
                                        <select name="timezone_zone" id="pa-set-tz-zone" class="regular-text" style="max-width:280px;">
                                            <option value="WIB" <?php selected($cfg['timezone_zone'] ?? 'WIB', 'WIB'); ?>>WIB — Waktu Indonesia Barat (UTC+7)</option>
                                            <option value="WITA" <?php selected($cfg['timezone_zone'] ?? 'WIB', 'WITA'); ?>>WITA — Waktu Indonesia Tengah (UTC+8)</option>
                                            <option value="WIT" <?php selected($cfg['timezone_zone'] ?? 'WIB', 'WIT'); ?>>WIT — Waktu Indonesia Timur (UTC+9)</option>
                                        </select>
                                    </td></tr>
                                    <?php
                                    $ptspSchedNow = function_exists('pa_sinova_ptsp_schedule') ? pa_sinova_ptsp_schedule($cfg) : array();
                                    $ptspMtOpen   = function_exists('pa_sinova_sanitize_hhmm') ? pa_sinova_sanitize_hhmm((string) ($cfg['ptsp_mon_thu_open'] ?? '08:00'), '08:00') : '08:00';
                                    $ptspMtClose  = function_exists('pa_sinova_sanitize_hhmm') ? pa_sinova_sanitize_hhmm((string) ($cfg['ptsp_mon_thu_close'] ?? '16:30'), '16:30') : '16:30';
                                    $ptspMtBrkOn  = (($cfg['ptsp_mon_thu_break_on'] ?? '1') === '1');
                                    $ptspMtBrkS   = function_exists('pa_sinova_sanitize_hhmm') ? pa_sinova_sanitize_hhmm((string) ($cfg['ptsp_mon_thu_break_start'] ?? '12:00'), '12:00') : '12:00';
                                    $ptspMtBrkE   = function_exists('pa_sinova_sanitize_hhmm') ? pa_sinova_sanitize_hhmm((string) ($cfg['ptsp_mon_thu_break_end'] ?? '13:00'), '13:00') : '13:00';
                                    $ptspFrOpen   = function_exists('pa_sinova_sanitize_hhmm') ? pa_sinova_sanitize_hhmm((string) ($cfg['ptsp_fri_open'] ?? '08:00'), '08:00') : '08:00';
                                    $ptspFrClose  = function_exists('pa_sinova_sanitize_hhmm') ? pa_sinova_sanitize_hhmm((string) ($cfg['ptsp_fri_close'] ?? '17:00'), '17:00') : '17:00';
                                    $ptspFrBrkOn  = (($cfg['ptsp_fri_break_on'] ?? '1') === '1');
                                    $ptspFrBrkS   = function_exists('pa_sinova_sanitize_hhmm') ? pa_sinova_sanitize_hhmm((string) ($cfg['ptsp_fri_break_start'] ?? '11:30'), '11:30') : '11:30';
                                    $ptspFrBrkE   = function_exists('pa_sinova_sanitize_hhmm') ? pa_sinova_sanitize_hhmm((string) ($cfg['ptsp_fri_break_end'] ?? '13:30'), '13:30') : '13:30';
                                    $ptspFrLabel  = trim((string) ($cfg['ptsp_fri_break_label'] ?? 'Istirahat / Shalat Jumat'));
                                    if ($ptspFrLabel === '') {
                                        $ptspFrLabel = 'Istirahat / Shalat Jumat';
                                    }
                                    $ptspSummaryTxt = (string) ($ptspSchedNow['tooltip_text'] ?? 'PTSP: Senin–Kamis 08.00 – 16.30 WIB · Jumat 08.00 – 17.00 WIB');
                                    ?>
                                    <tr><th>Jam Layanan PTSP <?php echo pa_sinova_info_tip('Menentukan status buka, istirahat, dan jeda Shalat Jumat pada indikator jam PTSP di header atas situs.', 'Info Jam PTSP'); ?></th><td>
                                        <div style="display:flex;flex-direction:column;gap:10px;">
                                            <div style="padding:10px 12px;border:1px solid #d5e6dc;border-radius:8px;background:#f8fbf9;">
                                                <strong style="display:block;font-size:12.5px;color:#043927;margin-bottom:6px;">Senin – Kamis</strong>
                                                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:6px;">
                                                    <label style="font-size:12px;">Buka: <input type="time" id="pa-ptsp-mt-open" name="ptsp_mon_thu_open" value="<?php echo esc_attr($ptspMtOpen); ?>"></label>
                                                    <label style="font-size:12px;">Tutup: <input type="time" id="pa-ptsp-mt-close" name="ptsp_mon_thu_close" value="<?php echo esc_attr($ptspMtClose); ?>"></label>
                                                </div>
                                                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                                                    <input type="hidden" name="ptsp_mon_thu_break_on" value="0">
                                                    <label style="font-size:12px;font-weight:600;display:inline-flex;align-items:center;gap:5px;"><input type="checkbox" id="pa-ptsp-mt-brkon" name="ptsp_mon_thu_break_on" value="1" <?php checked($ptspMtBrkOn); ?>> Istirahat:</label>
                                                    <input type="time" id="pa-ptsp-mt-brks" name="ptsp_mon_thu_break_start" value="<?php echo esc_attr($ptspMtBrkS); ?>" aria-label="Mulai istirahat Senin-Kamis">
                                                    <span>–</span>
                                                    <input type="time" id="pa-ptsp-mt-brke" name="ptsp_mon_thu_break_end" value="<?php echo esc_attr($ptspMtBrkE); ?>" aria-label="Selesai istirahat Senin-Kamis">
                                                </div>
                                            </div>
                                            <div style="padding:10px 12px;border:1px solid #d5e6dc;border-radius:8px;background:#f8fbf9;">
                                                <strong style="display:block;font-size:12.5px;color:#043927;margin-bottom:6px;">Jumat</strong>
                                                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:6px;">
                                                    <label style="font-size:12px;">Buka: <input type="time" id="pa-ptsp-fr-open" name="ptsp_fri_open" value="<?php echo esc_attr($ptspFrOpen); ?>"></label>
                                                    <label style="font-size:12px;">Tutup: <input type="time" id="pa-ptsp-fr-close" name="ptsp_fri_close" value="<?php echo esc_attr($ptspFrClose); ?>"></label>
                                                </div>
                                                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                                                    <input type="hidden" name="ptsp_fri_break_on" value="0">
                                                    <label style="font-size:12px;font-weight:600;display:inline-flex;align-items:center;gap:5px;"><input type="checkbox" id="pa-ptsp-fr-brkon" name="ptsp_fri_break_on" value="1" <?php checked($ptspFrBrkOn); ?>> Jeda Jumat:</label>
                                                    <input type="time" id="pa-ptsp-fr-brks" name="ptsp_fri_break_start" value="<?php echo esc_attr($ptspFrBrkS); ?>" aria-label="Mulai jeda Jumat">
                                                    <span>–</span>
                                                    <input type="time" id="pa-ptsp-fr-brke" name="ptsp_fri_break_end" value="<?php echo esc_attr($ptspFrBrkE); ?>" aria-label="Selesai jeda Jumat">
                                                    <input type="text" id="pa-ptsp-fr-lbl" name="ptsp_fri_break_label" value="<?php echo esc_attr($ptspFrLabel); ?>" placeholder="Istirahat / Shalat Jumat" maxlength="60" style="min-width:190px;" aria-label="Label jeda Jumat">
                                                </div>
                                            </div>
                                            <div>
                                                <span id="pa-ptsp-live-pill" style="display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:999px;background:#ecfdf5;border:1px solid #86efac;color:#043927;font-size:12px;font-weight:700;"><?php echo esc_html($ptspSummaryTxt); ?></span>
                                            </div>
                                        </div>
                                    </td></tr>
                                </table>
                            </div>
                        </details>

                        <?php $leaderModeBadge = (($cfg['leader_display_mode'] ?? 'single') === 'single') ? 'Kartu Tunggal' : 'Coverflow 3D'; ?>
                        <details class="pa-set-acc">
                            <summary><span>Profil Pimpinan &amp; Sambutan</span><span class="pa-acc-meta"><span class="pa-set-badge"><?php echo esc_html($leaderModeBadge); ?></span><span class="pa-acc-chev" aria-hidden="true">▾</span></span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Nama &amp; Jabatan Pimpinan</th><td>
                                        <input type="text" name="leader_name" class="regular-text" value="<?php echo esc_attr($cfg['leader_name']); ?>" placeholder="Nama Ketua Pengadilan Agama"><br>
                                        <input type="text" name="leader_title" class="regular-text" value="<?php echo esc_attr($cfg['leader_title'] ?? 'Ketua Pengadilan Agama'); ?>" placeholder="Jabatan (mis. Ketua Pengadilan Agama)" style="margin-top:4px;">
                                    </td></tr>
                                    <tr><th>Foto &amp; Motto Pimpinan <?php echo pa_sinova_info_tip('Foto potret pimpinan untuk kartu Sambutan Beranda. Kosongkan untuk ilustrasi potret bawaan.', 'Info Foto Pimpinan'); ?></th><td>
                                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:6px;">
                                            <span class="pa-media-preview"><img id="pa-set-leader-preview" src="<?php echo esc_url($leaderPrevSrc); ?>" alt="Pratinjau Foto Pimpinan"></span>
                                            <input type="url" id="pa-set-leader-photo" name="leader_photo_url" class="regular-text" value="<?php echo esc_attr($leaderPhotoNow); ?>" placeholder="Kosongkan untuk foto dummy pimpinan">
                                            <button type="button" class="button pa-btn-lite pa-media-pick-btn" data-target="pa-set-leader-photo" data-preview="pa-set-leader-preview">Pilih Foto</button>
                                        </div>
                                        <input type="text" name="leader_motto" class="regular-text" value="<?php echo esc_attr($cfg['leader_motto'] ?? 'Melayani dengan Integritas, Profesionalitas, dan Transparansi'); ?>" placeholder="Motto singkat pimpinan (opsional)">
                                    </td></tr>
                                    <tr><th>Sambutan Pimpinan</th><td><textarea name="leader_welcome" rows="3" class="large-text"><?php echo esc_textarea($cfg['leader_welcome']); ?></textarea></td></tr>
                                    <tr><th>Mode Tampilan Beranda <?php echo pa_sinova_info_tip('Kartu tunggal Ketua PA atau galeri Coverflow 3D jajaran pimpinan/pegawai (diambil otomatis dari Pejabat & Pegawai / SIMTEPA).', 'Info Tampilan Pimpinan'); ?></th><td>
                                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                            <select name="leader_display_mode" aria-label="Mode Tampilan Pimpinan">
                                                <option value="single" <?php selected($cfg['leader_display_mode'] ?? 'single', 'single'); ?>>Kartu Tunggal Ketua PA (Bawaan)</option>
                                                <option value="coverflow_pimpinan" <?php selected($cfg['leader_display_mode'] ?? 'single', 'coverflow_pimpinan'); ?>>Coverflow 3D Jajaran Pimpinan (Gaya MA RI)</option>
                                                <option value="coverflow_pegawai" <?php selected($cfg['leader_display_mode'] ?? 'single', 'coverflow_pegawai'); ?>>Coverflow 3D Profil Pejabat &amp; Pegawai</option>
                                            </select>
                                            <label style="font-size:12px;color:#475569;">Maks. Kartu:
                                                <input type="number" name="leader_coverflow_limit" min="3" max="25" value="<?php echo esc_attr((string) ($cfg['leader_coverflow_limit'] ?? 9)); ?>" style="width:70px;">
                                            </label>
                                        </div>
                                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px;max-width:560px;">
                                            <input type="text" name="leader_coverflow_title" class="regular-text" value="<?php echo esc_attr($cfg['leader_coverflow_title'] ?? ''); ?>" placeholder="Judul Coverflow (default: Pimpinan Pengadilan Agama)" style="width:100%;">
                                            <input type="text" name="leader_coverflow_subtitle" class="regular-text" value="<?php echo esc_attr($cfg['leader_coverflow_subtitle'] ?? ''); ?>" placeholder="Subjudul Coverflow (opsional)" style="width:100%;">
                                        </div>
                                    </td></tr>
                                </table>
                            </div>
                        </details>
                    </div>

                    <div class="pa-set-panel" data-spanel="appearance" hidden>
                        <?php
                        $setHomeBlocks       = function_exists('pa_sinova_get_home_blocks') ? pa_sinova_get_home_blocks() : array();
                        $heroCustomSlides    = array();
                        foreach ($setHomeBlocks as $shb) {
                            if (is_array($shb) && ($shb['type'] ?? '') === 'hero_slider' && isset($shb['config']['slides']) && is_array($shb['config']['slides'])) {
                                $heroCustomSlides = $shb['config']['slides'];
                                break;
                            }
                        }
                        $hasCustomHeroSlides = !empty($heroCustomSlides);
                        $initSetHeroSlides   = $hasCustomHeroSlides
                            ? $heroCustomSlides
                            : (function_exists('pa_sinova_default_editorial_slides') ? pa_sinova_default_editorial_slides($cfg) : array());
                        $heroDefaultSvgUrl   = pa_sinova_asset_url('dummy-gedung-pa.svg');
                        $postSbNow           = (string) ($cfg['post_sidebar_mode'] ?? 'right');
                        $sbBadgeMap          = array('right' => 'Kanan', 'left' => 'Kiri', 'none' => 'Nonaktif');
                        $sbBadgeLabel        = $sbBadgeMap[$postSbNow] ?? 'Kanan';
                        $popupOnNow          = (($cfg['popup_enabled'] ?? '0') === '1');
                        ?>
                        <details class="pa-set-acc" open>
                            <summary><span>Header, Palet Warna &amp; Pintasan Layanan <?php echo pa_sinova_info_tip('Atur gaya navbar, warna institusional, serta gaya kartu layanan. Untuk memilih paket lengkap Altair / Baham / Canopus atau menggeser susunan blok Beranda 12 kolom, buka menu Tampilan Beranda di navigasi kiri.', 'Info Tampilan & Paket Beranda'); ?></span><span class="pa-acc-meta"><span class="pa-acc-chev" aria-hidden="true">▾</span></span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Gaya Bilah Navigasi (Header) <?php echo pa_sinova_info_tip('Pilih gaya navbar klasik 2-baris zamrud-emas, Putih Bersih Rata Kiri (gaya Sirius tanpa kapsul 3D, otomatis gelap di Dark Mode), atau gaya Mahkamah Agung RI (logo tengah, menu terbagi kiri-kanan).', 'Info Gaya Navigasi'); ?></th><td>
                                        <select name="navbar_style" class="regular-text">
                                            <option value="classic" <?php selected($cfg['navbar_style'] ?? 'classic', 'classic'); ?>>Klasik Zamrud-Emas 2 Baris (Bawaan PA SINOVA)</option>
                                            <option value="clean_flat" <?php selected($cfg['navbar_style'] ?? 'classic', 'clean_flat'); ?>>Putih Bersih Rata Kiri — Gaya Sirius (Otomatis Gelap di Dark Mode)</option>
                                            <option value="ma_centered" <?php selected($cfg['navbar_style'] ?? 'classic', 'ma_centered'); ?>>Logo Tengah — Khusus Gaya Canopus (Menu Kiri-Kanan)</option>
                                        </select>
                                    </td></tr>
                                    <tr><th>Warna Header Utama <?php echo pa_sinova_info_tip('Putih Bersih cocok dipadukan dengan preset Sirius; ketika pengunjung mengaktifkan Dark Mode, header otomatis kembali ke hijau zamrud resmi yang nyaman di mata.', 'Info Warna Header'); ?></th><td>
                                        <select name="header_top_style" class="regular-text">
                                            <option value="emerald" <?php selected($cfg['header_top_style'] ?? 'emerald', 'emerald'); ?>>Hijau Institusional Permanen (Bawaan)</option>
                                            <option value="white_auto_dark" <?php selected($cfg['header_top_style'] ?? 'emerald', 'white_auto_dark'); ?>>Putih Bersih (Otomatis Hijau Zamrud di Dark Mode)</option>
                                        </select>
                                    </td></tr>
                                    <tr><th>Palet Aksen Visual <?php echo pa_sinova_info_tip('Pilih kombinasi warna standar atau aktifkan warna kustom satker di bawah.', 'Info Palet Aksen'); ?></th><td>
                                        <select name="accent_palette" class="regular-text">
                                            <option value="gold" <?php selected($cfg['accent_palette'] ?? 'gold', 'gold'); ?>>Hijau Institusional &amp; Royal Gold (#056e4f / #C9A227)</option>
                                            <option value="badilag_orange" <?php selected($cfg['accent_palette'] ?? 'gold', 'badilag_orange'); ?>>Hijau Badilag &amp; Aksen Oranye (#056e4f / #ff9900)</option>
                                            <option value="emerald_silver" <?php selected($cfg['accent_palette'] ?? 'gold', 'emerald_silver'); ?>>Hijau Zamrud &amp; Aksen Perak Modern (#043927 / #cbd5e1)</option>
                                        </select>
                                        <?php
                                        $customClrMode = (($cfg['custom_color_mode'] ?? '0') === '1');
                                        $customPrimVal = function_exists('pa_sinova_sanitize_hex_color') ? pa_sinova_sanitize_hex_color((string) ($cfg['custom_primary_color'] ?? '#056e4f'), '#056e4f') : '#056e4f';
                                        $customAccVal  = function_exists('pa_sinova_sanitize_hex_color') ? pa_sinova_sanitize_hex_color((string) ($cfg['custom_accent_color'] ?? '#C9A227'), '#C9A227') : '#C9A227';
                                        ?>
                                        <div style="margin-top:10px;padding:10px 12px;border:1px solid #d5e6dc;border-radius:8px;background:#f8fbf9;">
                                            <input type="hidden" name="custom_color_mode" value="0">
                                            <label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:600;margin-bottom:8px;">
                                                <input type="checkbox" id="pa-set-custom-clr-on" name="custom_color_mode" value="1" <?php checked($customClrMode); ?>>
                                                Gunakan warna kustom satker (menimpa palet standar di atas)
                                            </label>
                                            <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
                                                <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;">
                                                    Warna Utama:
                                                    <input type="color" id="pa-set-custom-prim" name="custom_primary_color" value="<?php echo esc_attr($customPrimVal); ?>" style="width:38px;height:28px;padding:2px;">
                                                    <code id="pa-set-custom-prim-hex"><?php echo esc_html($customPrimVal); ?></code>
                                                </label>
                                                <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;">
                                                    Warna Aksen:
                                                    <input type="color" id="pa-set-custom-acc" name="custom_accent_color" value="<?php echo esc_attr($customAccVal); ?>" style="width:38px;height:28px;padding:2px;">
                                                    <code id="pa-set-custom-acc-hex"><?php echo esc_html($customAccVal); ?></code>
                                                </label>
                                                <button type="button" id="pa-set-custom-clr-reset" class="button pa-btn-lite">Reset</button>
                                            </div>
                                        </div>
                                    </td></tr>
                                    <tr><th>Gaya Pintasan Layanan Utama <?php echo pa_sinova_info_tip('Pilih 7 gaya tampilan blok Pintasan Layanan Utama tanpa menghapus tautan layanan wajib. Termasuk Clean Civic (ikon dwitona ringan), The Judicial Registry, Ledger 01–08, Band Zamrud Kontras (Canopus), Dock Strip, & Daftar Editorial.', 'Info Gaya Pintasan Layanan'); ?></th><td>
                                        <select name="services_style" class="regular-text" aria-label="Gaya Pintasan Layanan Utama">
                                            <?php foreach ((function_exists('pa_sinova_services_style_catalog') ? pa_sinova_services_style_catalog() : array()) as $ssKey => $ssLbl) : ?>
                                                <option value="<?php echo esc_attr($ssKey); ?>" <?php selected($cfg['services_style'] ?? 'cards', $ssKey); ?>><?php echo esc_html($ssLbl); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td></tr>
                                    <tr><th>Gaya Jadwal Sidang Beranda <?php echo pa_sinova_info_tip('Kartu Klasik atau Clean Feed dengan lencana tanggal, pill jenis perkara, ruang sidang, serta gulir otomatis halus.', 'Info Jadwal Sidang'); ?></th><td>
                                        <select name="schedule_style" class="regular-text" aria-label="Gaya Jadwal Sidang Beranda">
                                            <option value="classic" <?php selected($cfg['schedule_style'] ?? 'classic', 'classic'); ?>>Kartu Grid Klasik</option>
                                            <option value="clean_feed" <?php selected($cfg['schedule_style'] ?? 'classic', 'clean_feed'); ?>>Clean Feed Berjalan + Lencana Tanggal (Sirius)</option>
                                        </select>
                                    </td></tr>
                                    <tr><th>Tampilan Folder Dokumen <?php echo pa_sinova_info_tip('Otomatis: folder explorer interaktif untuk DIPA, Zona Integritas, LKJIP, SAKIP, PBJ, & LHKPN sementara laporan berkas tunggal tetap rapi. Folder Explorer selalu bisa dibuka/tutup per tahun & dilengkapi pencarian cepat.', 'Info Tampilan Folder Dokumen'); ?></th><td>
                                        <select name="docs_display_style" class="regular-text" aria-label="Tampilan Folder Dokumen">
                                            <option value="auto" <?php selected($cfg['docs_display_style'] ?? 'auto', 'auto'); ?>>Otomatis — Folder Explorer untuk Laporan &amp; ZI (Disarankan)</option>
                                            <option value="explorer" <?php selected($cfg['docs_display_style'] ?? 'auto', 'explorer'); ?>>Selalu Folder Explorer Ringkas (Semua Modul)</option>
                                            <option value="cards" <?php selected($cfg['docs_display_style'] ?? 'auto', 'cards'); ?>>Selalu Kartu Tahunan Klasik</option>
                                        </select>
                                    </td></tr>
                                </table>
                            </div>
                        </details>

                        <details class="pa-set-acc">
                            <summary><span>Tulisan Hero, Foto Latar &amp; Slide Utama</span><span class="pa-acc-meta"><span class="pa-set-badge<?php echo $hasCustomHeroSlides ? ' is-ok' : ''; ?>"><?php echo $hasCustomHeroSlides ? esc_html(count($heroCustomSlides) . ' slide kustom') : '3 slide bawaan'; ?></span><span class="pa-acc-chev" aria-hidden="true">▾</span></span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Gaya Hero, Latar &amp; Scroll <?php echo pa_sinova_info_tip('Pilih gaya Hero Beranda, 9 variasi motif latar arsitektural ringan, serta animasi scroll halus berbasis GPU.', 'Info Hero & Motif'); ?></th><td>
                                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                            <select name="hero_layout" aria-label="Gaya Hero Beranda">
                                                <?php $normHeroSet = function_exists('pa_sinova_normalize_hero_layout') ? pa_sinova_normalize_hero_layout((string) ($cfg['hero_layout'] ?? 'split')) : (string) ($cfg['hero_layout'] ?? 'split'); ?>
                                                <?php foreach ((function_exists('pa_sinova_hero_layout_catalog') ? pa_sinova_hero_layout_catalog() : array()) as $hlKey => $hlLbl) : ?>
                                                    <option value="<?php echo esc_attr($hlKey); ?>" <?php selected($normHeroSet, $hlKey); ?>><?php echo esc_html($hlLbl); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <select name="hero_pattern" aria-label="Latar Belakang Banner Gedung">
                                                <?php foreach ((function_exists('pa_sinova_hero_pattern_catalog') ? pa_sinova_hero_pattern_catalog() : array()) as $hpKey => $hpMeta) : ?>
                                                    <option value="<?php echo esc_attr($hpKey); ?>" <?php selected($cfg['hero_pattern'] ?? 'islamic', $hpKey); ?>><?php echo esc_html($hpMeta['label']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <select name="home_scroll_fx" aria-label="Efek Scroll Beranda">
                                                <option value="subtle" <?php selected($cfg['home_scroll_fx'] ?? 'subtle', 'subtle'); ?>>Halus &amp; Ringan — Parallax + Reveal</option>
                                                <option value="parallax" <?php selected($cfg['home_scroll_fx'] ?? 'subtle', 'parallax'); ?>>Parallax Dinamis + Reveal</option>
                                                <option value="reveal" <?php selected($cfg['home_scroll_fx'] ?? 'subtle', 'reveal'); ?>>Muncul Lembut Saja</option>
                                                <option value="off" <?php selected($cfg['home_scroll_fx'] ?? 'subtle', 'off'); ?>>Statis Penuh (Hemat Daya)</option>
                                            </select>
                                        </div>
                                    </td></tr>
                                    <tr><th>Foto Gedung Kantor (Hero Utama) <?php echo pa_sinova_info_tip('Menjadi foto utama Hero Split maupun foto latar bawaan di belakang tulisan Slider Utama (Canopus) apabila tiap slide tidak memakai foto tersendiri.', 'Info Foto Gedung'); ?></th><td>
                                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:6px;">
                                            <span class="pa-media-preview"><img id="pa-set-hero-preview" src="<?php echo esc_url($heroPrevSrc); ?>" alt="Pratinjau Foto Gedung"></span>
                                            <input type="url" id="pa-set-hero-photo" name="hero_photo_url" class="regular-text" value="<?php echo esc_attr($heroPhotoNow); ?>" placeholder="Kosongkan untuk foto gedung dummy">
                                            <button type="button" class="button pa-btn-lite pa-media-pick-btn" data-target="pa-set-hero-photo" data-preview="pa-set-hero-preview">Pilih Foto</button>
                                            <button type="button" id="pa-set-hero-reset" class="button pa-btn-lite">Reset</button>
                                        </div>
                                        <input type="text" name="hero_photo_caption" class="regular-text" value="<?php echo esc_attr($cfg['hero_photo_caption'] ?? 'Gedung Pelayanan Terpadu Satu Pintu (PTSP) & Ruang Sidang'); ?>" placeholder="Keterangan di bawah foto gedung">
                                    </td></tr>
                                    <tr><th>Label Atas Hero (Eyebrow) <?php echo pa_sinova_info_tip('Digunakan pada mode Hero Split/Klasik sebagai label kecil di atas judul utama.', 'Info Eyebrow Hero'); ?></th><td>
                                        <input type="text" name="home_hero_kicker" class="regular-text" value="<?php echo esc_attr($cfg['home_hero_kicker'] ?? ''); ?>" placeholder="mis. PENGADILAN AGAMA ...">
                                    </td></tr>
                                    <tr><th>Judul Utama Hero</th><td>
                                        <input type="text" name="home_hero_title" class="large-text" value="<?php echo esc_attr($cfg['home_hero_title'] ?? ''); ?>" placeholder="Judul utama sambutan portal">
                                    </td></tr>
                                    <tr><th>Deskripsi Singkat Hero</th><td>
                                        <textarea name="home_hero_lead" rows="2" class="large-text" placeholder="Deskripsi layanan utama di bawah judul Hero"><?php echo esc_textarea($cfg['home_hero_lead'] ?? ''); ?></textarea>
                                    </td></tr>
                                    <?php
                                    $heroOvOpNow   = max(0, min(95, (int) ($cfg['hero_overlay_opacity'] ?? 72)));
                                    $heroOvClrNow  = function_exists('pa_sinova_sanitize_hex_color') ? pa_sinova_sanitize_hex_color((string) ($cfg['hero_overlay_color'] ?? ''), '') : '';
                                    $heroOvAutoNow = ($heroOvClrNow === '');
                                    $heroOvPickVal = $heroOvAutoNow ? '#043927' : $heroOvClrNow;
                                    ?>
                                    <tr><th>Transparansi &amp; Warna Lapisan <?php echo pa_sinova_info_tip('Mengatur kepekatan lapisan gelap di atas foto/motif Hero Beranda agar teks judul tetap jelas terbaca (bawaan 72%).', 'Info Lapisan Hero'); ?></th><td>
                                        <div style="display:flex;flex-direction:column;gap:8px;max-width:520px;padding:10px 12px;border:1px solid #d5e6dc;border-radius:8px;background:#f8fbf9;">
                                            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                                                <label for="pa-set-ov-opacity" style="font-size:12px;font-weight:600;">Kepekatan:</label>
                                                <input type="range" id="pa-set-ov-opacity" name="hero_overlay_opacity" min="0" max="95" step="1" value="<?php echo esc_attr((string) $heroOvOpNow); ?>" style="flex:1;min-width:160px;">
                                                <strong id="pa-set-ov-opacity-val" style="min-width:38px;"><?php echo esc_html((string) $heroOvOpNow); ?>%</strong>
                                            </div>
                                            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                                                <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;">
                                                    Warna:
                                                    <input type="color" id="pa-set-ov-color" name="hero_overlay_color" value="<?php echo esc_attr($heroOvPickVal); ?>" style="width:38px;height:28px;padding:2px;">
                                                    <code id="pa-set-ov-color-hex"><?php echo $heroOvAutoNow ? 'Otomatis' : esc_html($heroOvClrNow); ?></code>
                                                </label>
                                                <label style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;">
                                                    <input type="checkbox" id="pa-set-ov-auto" name="hero_overlay_color_auto" value="1" <?php checked($heroOvAutoNow); ?>>
                                                    Otomatis ikuti tema
                                                </label>
                                                <button type="button" id="pa-set-ov-reset" class="button pa-btn-lite">Reset</button>
                                            </div>
                                        </div>
                                    </td></tr>
                                    <tr><th>Slide Utama Hero <?php echo pa_sinova_info_tip('Ubah tulisan label, judul, deskripsi, tombol CTA, tautan, maupun foto latar belakang untuk setiap slide Slider Utama Hero (termasuk Slide 3: Akses Keadilan Inklusif). Kosongkan URL foto slide agar otomatis mewarisi Foto Gedung Utama di atas.', 'Info Slide Slider Utama'); ?></th><td>
                                        <input type="hidden" id="pa-hero-slides-dirty" name="hero_slides_dirty" value="0">
                                        <input type="hidden" id="pa-hero-slides-reset" name="hero_slides_reset" value="0">
                                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                                            <span id="pa-set-hero-sl-badge" class="pa-set-badge<?php echo $hasCustomHeroSlides ? ' is-ok' : ''; ?>">
                                                <?php echo $hasCustomHeroSlides ? '● Slide Kustom (' . count($heroCustomSlides) . ')' : '○ 3 Slide Bawaan'; ?>
                                            </span>
                                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                                <button type="button" id="pa-set-hero-sl-reset" class="button pa-btn-lite">Reset</button>
                                                <button type="button" id="pa-set-hero-sl-add" class="button pa-btn-lite">+ Slide</button>
                                            </div>
                                        </div>
                                        <div id="pa-set-hero-slides-list" style="display:flex;flex-direction:column;gap:8px;"></div>
                                    </td></tr>
                                </table>
                            </div>
                        </details>

                        <details class="pa-set-acc">
                            <summary><span>Sidebar Laman &amp; Post Berita</span><span class="pa-acc-meta"><span class="pa-set-badge"><?php echo esc_html($sbBadgeLabel); ?></span><span class="pa-acc-chev" aria-hidden="true">▾</span></span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Sidebar Post / Berita</th><td>
                                        <select name="post_sidebar_mode" class="regular-text">
                                            <option value="right" <?php selected($cfg['post_sidebar_mode'] ?? 'right', 'right'); ?>>Aktif — Sidebar di Kanan Berita (Rekomendasi)</option>
                                            <option value="left" <?php selected($cfg['post_sidebar_mode'] ?? 'right', 'left'); ?>>Aktif — Sidebar di Kiri Berita</option>
                                            <option value="none" <?php selected($cfg['post_sidebar_mode'] ?? 'right', 'none'); ?>>Nonaktif — Tanpa Sidebar (Tampilan Lebar &amp; Fokus Baca)</option>
                                        </select>
                                    </td></tr>
                                    <tr><th>Sidebar Laman (Page) <?php echo pa_sinova_info_tip('Anda juga dapat menonaktifkan atau memindahkan posisi sidebar secara khusus per berita/laman melalui kotak Tampilan Sidebar PA SINOVA pada editor WordPress.', 'Info Sidebar Laman'); ?></th><td>
                                        <select name="page_sidebar_mode" class="regular-text">
                                            <option value="auto" <?php selected($cfg['page_sidebar_mode'] ?? 'auto', 'auto'); ?>>Aktif Otomatis — Ikuti Struktur Menu Pilar</option>
                                            <option value="always" <?php selected($cfg['page_sidebar_mode'] ?? 'auto', 'always'); ?>>Aktif — Selalu Tampilkan (Termasuk Laman Mandiri)</option>
                                            <option value="right" <?php selected($cfg['page_sidebar_mode'] ?? 'auto', 'right'); ?>>Aktif — Selalu di Kanan Konten</option>
                                            <option value="left" <?php selected($cfg['page_sidebar_mode'] ?? 'auto', 'left'); ?>>Aktif — Selalu di Kiri Konten</option>
                                            <option value="none" <?php selected($cfg['page_sidebar_mode'] ?? 'auto', 'none'); ?>>Nonaktif — Tanpa Sidebar Laman (Lebar Penuh)</option>
                                        </select>
                                    </td></tr>
                                    <tr><th>Elemen Otomatis Sidebar</th><td>
                                        <input type="hidden" name="sidebar_show_search" value="0">
                                        <label style="display:block;margin-bottom:5px;"><input type="checkbox" name="sidebar_show_search" value="1" <?php checked(($cfg['sidebar_show_search'] ?? '1') !== '0'); ?>> Kotak Pencarian Cepat</label>
                                        <input type="hidden" name="sidebar_show_toc" value="0">
                                        <label style="display:block;margin-bottom:5px;"><input type="checkbox" name="sidebar_show_toc" value="1" <?php checked(($cfg['sidebar_show_toc'] ?? '1') !== '0'); ?>> Daftar Isi Otomatis (Table of Contents dari H2/H3)</label>
                                        <input type="hidden" name="sidebar_show_services" value="0">
                                        <label style="display:block;margin-bottom:5px;"><input type="checkbox" name="sidebar_show_services" value="1" <?php checked(($cfg['sidebar_show_services'] ?? '1') !== '0'); ?>> Pintasan Layanan Utama</label>
                                        <input type="hidden" name="sidebar_show_recent" value="0">
                                        <label style="display:block;margin-bottom:5px;"><input type="checkbox" name="sidebar_show_recent" value="1" <?php checked(($cfg['sidebar_show_recent'] ?? '1') !== '0'); ?>> Daftar Berita / Pos Terbaru</label>
                                        <input type="hidden" name="sidebar_show_youtube" value="0">
                                        <label style="display:block;"><input type="checkbox" name="sidebar_show_youtube" value="1" <?php checked(($cfg['sidebar_show_youtube'] ?? '0') === '1'); ?>> Mini Playlist Video YouTube</label>
                                    </td></tr>
                                    <tr><th>Filter Kategori Berita Sidebar</th><td>
                                        <input type="text" name="sidebar_recent_cat" class="regular-text" value="<?php echo esc_attr($cfg['sidebar_recent_cat'] ?? ''); ?>" placeholder="Slug kategori (opsional, mis. berita)">
                                    </td></tr>
                                </table>
                            </div>
                        </details>

                        <details class="pa-set-acc">
                            <summary><span>Teks Berjalan &amp; Ikon Melayang CCTV ACO</span><span class="pa-acc-meta"><span class="pa-acc-chev" aria-hidden="true">▾</span></span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Teks Berjalan (Info Layanan) <?php echo pa_sinova_info_tip('Tampil sebagai pita informasi berjalan elegan di atas Beranda dan berhenti saat disorot kursor.', 'Info teks berjalan'); ?></th><td>
                                        <input type="hidden" name="home_show_ticker" value="0">
                                        <label style="display:inline-flex;align-items:center;gap:6px;margin-bottom:6px;"><input type="checkbox" name="home_show_ticker" value="1" <?php checked(($cfg['home_show_ticker'] ?? '1') !== '0'); ?>> Tampilkan pita Info Layanan berjalan di Beranda</label><br>
                                        <input type="text" name="home_ticker_label" value="<?php echo esc_attr($cfg['home_ticker_label'] ?? 'INFO LAYANAN'); ?>" placeholder="INFO LAYANAN" style="width:160px;margin-bottom:6px;">
                                        <textarea name="home_ticker_text" rows="2" class="large-text"><?php echo esc_textarea($cfg['home_ticker_text'] ?? ''); ?></textarea>
                                    </td></tr>
                                    <tr><th>URL Tujuan CCTV ACO <?php echo pa_sinova_info_tip('Tautan ketika ikon CCTV ACO diklik (mis. link room ACO atau cctv.badilag.net). Kosongkan untuk menyembunyikan.', 'Info URL CCTV ACO'); ?></th><td><input type="url" name="aco_url" class="regular-text" value="<?php echo esc_attr($cfg['aco_url'] ?? 'https://cctv.badilag.net/'); ?>" placeholder="https://cctv.badilag.net/"></td></tr>
                                    <tr><th>Gambar Logo ACO <?php echo pa_sinova_info_tip('Gunakan GIF animasi, PNG transparan, WebP, atau SVG (saran 120x120px).', 'Info gambar ACO'); ?></th><td>
                                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                            <span class="pa-media-preview"><img id="pa-set-aco-preview" src="<?php echo esc_url($acoLogoNow !== '' ? $acoLogoNow : wp_make_link_relative(add_query_arg('pa_aco_asset', '1', home_url('/')))); ?>" alt="Pratinjau ACO"></span>
                                            <input type="url" id="pa-set-aco-logo" name="aco_logo_url" class="regular-text" value="<?php echo esc_attr($acoLogoNow); ?>" placeholder="Kosongkan untuk GIF bawaan">
                                            <button type="button" class="button pa-btn-lite pa-media-pick-btn" data-target="pa-set-aco-logo" data-preview="pa-set-aco-preview">Pilih GIF/PNG</button>
                                        </div>
                                    </td></tr>
                                    <tr><th>Letak &amp; Ukuran ACO</th><td>
                                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:6px;">
                                            <select name="aco_float_position" aria-label="Posisi Logo ACO">
                                                <option value="bottom_right" <?php selected($cfg['aco_float_position'] ?? 'bottom_right', 'bottom_right'); ?>>Kanan Bawah</option>
                                                <option value="middle_right" <?php selected($cfg['aco_float_position'] ?? 'bottom_right', 'middle_right'); ?>>Kanan Tengah</option>
                                                <option value="top_right" <?php selected($cfg['aco_float_position'] ?? 'bottom_right', 'top_right'); ?>>Kanan Atas</option>
                                                <option value="bottom_left" <?php selected($cfg['aco_float_position'] ?? 'bottom_right', 'bottom_left'); ?>>Kiri Bawah</option>
                                                <option value="middle_left" <?php selected($cfg['aco_float_position'] ?? 'bottom_right', 'middle_left'); ?>>Kiri Tengah</option>
                                            </select>
                                            <select name="aco_float_size" aria-label="Ukuran Logo ACO">
                                                <option value="sm" <?php selected($cfg['aco_float_size'] ?? 'md', 'sm'); ?>>Kecil (44px)</option>
                                                <option value="md" <?php selected($cfg['aco_float_size'] ?? 'md', 'md'); ?>>Sedang (56px)</option>
                                                <option value="lg" <?php selected($cfg['aco_float_size'] ?? 'md', 'lg'); ?>>Besar (68px)</option>
                                            </select>
                                        </div>
                                        <input type="hidden" name="aco_float_enabled" value="0">
                                        <label style="margin-right:12px;"><input type="checkbox" name="aco_float_enabled" value="1" <?php checked(($cfg['aco_float_enabled'] ?? '1') !== '0'); ?>> Tampilkan logo melayang</label>
                                        <input type="hidden" name="aco_float_draggable" value="0">
                                        <label><input type="checkbox" name="aco_float_draggable" value="1" <?php checked(($cfg['aco_float_draggable'] ?? '1') !== '0'); ?>> Bisa digeser (drag)</label>
                                    </td></tr>
                                </table>
                            </div>
                        </details>

                        <details class="pa-set-acc">
                            <summary><span>Popup Pengumuman Beranda</span><span class="pa-acc-meta"><span class="pa-set-badge<?php echo $popupOnNow ? ' is-ok' : ''; ?>"><?php echo $popupOnNow ? 'Aktif' : 'Nonaktif'; ?></span><span class="pa-acc-chev" aria-hidden="true">▾</span></span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Aktifkan Popup Modal</th><td>
                                        <input type="hidden" name="popup_enabled" value="0">
                                        <label><input type="checkbox" name="popup_enabled" value="1" <?php checked($popupOnNow); ?>> Tampilkan Popup Pengumuman Penting saat pengunjung membuka portal</label>
                                    </td></tr>
                                    <tr><th>Judul &amp; Pesan</th><td>
                                        <input type="text" name="popup_title" class="regular-text" value="<?php echo esc_attr($cfg['popup_title'] ?? 'Pengumuman Resmi'); ?>" placeholder="Judul Popup" style="margin-bottom:6px;"><br>
                                        <textarea name="popup_body" rows="3" class="large-text" placeholder="Tulis pesan pengumuman singkat atau informasi layanan darurat..."><?php echo esc_textarea($cfg['popup_body'] ?? ''); ?></textarea>
                                    </td></tr>
                                    <tr><th>Poster &amp; Tombol CTA</th><td>
                                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:6px;">
                                            <input type="url" id="pa-set-popup-img" name="popup_image_url" class="regular-text" value="<?php echo esc_attr($cfg['popup_image_url'] ?? ''); ?>" placeholder="URL Gambar Poster (opsional)">
                                            <button type="button" class="button pa-btn-lite pa-media-pick-btn" data-target="pa-set-popup-img">Pilih Poster</button>
                                        </div>
                                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                            <input type="text" name="popup_cta_label" value="<?php echo esc_attr($cfg['popup_cta_label'] ?? 'Selengkapnya'); ?>" placeholder="Label Tombol" style="width:170px;">
                                            <input type="url" name="popup_cta_url" class="regular-text" value="<?php echo esc_attr($cfg['popup_cta_url'] ?? ''); ?>" placeholder="URL Tujuan (opsional)">
                                        </div>
                                    </td></tr>
                                    <tr><th>Frekuensi &amp; Lokasi</th><td>
                                        <select name="popup_frequency">
                                            <option value="daily" <?php selected($cfg['popup_frequency'] ?? 'daily', 'daily'); ?>>Maksimal 1× per hari (Direkomendasikan)</option>
                                            <option value="session" <?php selected($cfg['popup_frequency'] ?? 'daily', 'session'); ?>>1× per sesi browser</option>
                                            <option value="always" <?php selected($cfg['popup_frequency'] ?? 'daily', 'always'); ?>>Setiap halaman dibuka</option>
                                        </select>
                                        <select name="popup_scope">
                                            <option value="home" <?php selected($cfg['popup_scope'] ?? 'home', 'home'); ?>>Beranda Saja</option>
                                            <option value="all" <?php selected($cfg['popup_scope'] ?? 'home', 'all'); ?>>Semua Halaman Publik</option>
                                        </select>
                                    </td></tr>
                                </table>
                            </div>
                        </details>
                    </div>

                    <div class="pa-set-panel" data-spanel="integrations" hidden>
                        <?php
                        $sfCache       = get_option('pa_sinova_social_feed_cache_v1', array());
                        $sfCachedItems = is_array($sfCache['items'] ?? null) ? $sfCache['items'] : array();
                        $sfCacheCnt    = count($sfCachedItems);
                        $sfCacheErrs   = is_array($sfCache['errors'] ?? null) ? array_values(array_filter($sfCache['errors'])) : array();
                        $sfUpdatedAt   = !empty($sfCache['updated_at']) ? (int) $sfCache['updated_at'] : 0;
                        $sfEnabledNow  = (($cfg['social_feed_enabled'] ?? '0') === '1');
                        $sfHasRemote   = (
                            trim((string) ($cfg['social_feed_ig_rss'] ?? '')) !== ''
                            || trim((string) ($cfg['social_feed_yt_channel'] ?? '')) !== ''
                            || trim((string) ($cfg['social_feed_tt_rss'] ?? '')) !== ''
                            || trim((string) ($cfg['social_feed_fb_rss'] ?? '')) !== ''
                            || trim((string) ($cfg['social_feed_x_rss'] ?? '')) !== ''
                        );
                        $sfHasAnySrc   = $sfHasRemote || trim((string) ($cfg['social_feed_manual_items'] ?? '')) !== '';
                        $sfBadgeCls    = !$sfEnabledNow ? '' : ($sfCacheCnt > 0 ? ' is-ok' : ($sfHasAnySrc ? ' is-warn' : ''));
                        $sfBadgeTxt    = !$sfEnabledNow ? 'Nonaktif' : ($sfCacheCnt > 0 ? ('● ' . $sfCacheCnt . ' konten') : ($sfHasAnySrc ? 'Perlu Sinkron' : 'Aktif'));
                        ?>
                        <details class="pa-set-acc" open>
                            <summary><span>Layanan Utama (SIPP, e-Court, Direktori Putusan, Survei &amp; Pengaduan)</span><span class="pa-acc-meta"><span class="pa-acc-chev" aria-hidden="true">▾</span></span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>URL SIPP Web <?php echo pa_sinova_info_tip('Alamat SIPP Web publik satker (HTTPS) untuk tombol Penelusuran Perkara & Auto-Sync Jadwal Sidang.', 'Info URL SIPP'); ?></th><td><input type="url" name="sipp_url" class="regular-text" value="<?php echo esc_attr($cfg['sipp_url']); ?>" placeholder="https://sipp.pa-satker.go.id/"></td></tr>
                                    <tr><th>URL Slide Sidang SIPP <?php echo pa_sinova_info_tip('Tautan Slide_sidang SIPP (HTTPS) untuk tampilan layar sidang live di Beranda.', 'Info slide SIPP'); ?></th><td><input type="url" name="sipp_slide_url" class="regular-text" value="<?php echo esc_attr($cfg['sipp_slide_url'] ?? ''); ?>" placeholder="https://sipp.pa-satker.go.id/Slide_sidang"></td></tr>
                                    <tr><th>URL e-Court</th><td><input type="url" name="ecourt_url" class="regular-text" value="<?php echo esc_attr($cfg['ecourt_url']); ?>"></td></tr>
                                    <tr><th>URL Direktori Putusan <?php echo pa_sinova_info_tip('URL profil satker di putusan3.mahkamahagung.go.id.', 'Info URL Direktori Putusan'); ?></th><td><input type="url" name="direktori_url" class="regular-text" value="<?php echo esc_attr($cfg['direktori_url']); ?>" placeholder="https://putusan3.mahkamahagung.go.id/pengadilan/profil/pengadilan/pa-...html"></td></tr>
                                    <tr><th>Kode Hash Putusan3 <?php echo pa_sinova_info_tip('Opsional: kode 32 karakter parameter court= dari search.html putusan3.', 'Info kode hash'); ?></th><td><input type="text" name="dirput_court_hash" class="regular-text" value="<?php echo esc_attr($cfg['dirput_court_hash'] ?? ''); ?>" placeholder="Opsional: 32 hex atau URL search.html?court=..."></td></tr>
                                    <tr><th>RSS Putusan3 (Opsional) <?php echo pa_sinova_info_tip('Sebaiknya kosongkan agar diambil otomatis dari URL Direktori Putusan di atas.', 'Info RSS Dirput'); ?></th><td>
                                        <details <?php echo !empty($cfg['dirput_rss_url']) ? 'open' : ''; ?>>
                                            <summary style="cursor:pointer;font-size:12px;color:#056e4f;font-weight:700;">Atur RSS alternatif manual</summary>
                                            <input type="url" name="dirput_rss_url" aria-label="URL RSS alternatif" class="regular-text" value="<?php echo esc_attr($cfg['dirput_rss_url'] ?? ''); ?>" placeholder="Otomatis dari URL Direktori Putusan" style="margin-top:6px;">
                                        </details>
                                        <?php
                                        $dirputCache = get_option('pa_dirput_feed_cache', array());
                                        $dirputKey = md5(($dirputPrev['rss_url'] ?? '') . '|' . ($dirputPrev['directory_url'] ?? ''));
                                        if (is_array($dirputCache) && ($dirputCache['source_key'] ?? '') === $dirputKey) :
                                            $dirputCount = count((array) ($dirputCache['items'] ?? array()));
                                            $dirputError = (string) ($dirputCache['rss_error'] ?? '');
                                            $dirputStatus = (string) ($dirputCache['status'] ?? '');
                                            if ($dirputStatus === 'stale') {
                                                $dirputStatusText = sprintf('Menampilkan %d putusan tersimpan.', $dirputCount);
                                            } elseif ($dirputCount > 0) {
                                                $dirputStatusText = sprintf('%d putusan berhasil diambil.', $dirputCount);
                                            } elseif ($dirputError === 'HTTP 403') {
                                                $dirputStatusText = 'Sumber membatasi akses otomatis (HTTP 403). Tautan Direktori tetap aktif.';
                                            } else {
                                                $dirputStatusText = 'Daftar otomatis belum tersedia. Tautan Direktori tetap aktif.';
                                            }
                                            ?>
                                            <div style="margin-top:6px;">
                                                <span class="pa-set-badge<?php echo $dirputCount > 0 ? ' is-ok' : ''; ?>"><?php echo esc_html($dirputStatusText); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </td></tr>
                                    <tr><th>URL Survei Badilag</th><td><input type="url" name="survey_url" class="regular-text" value="<?php echo esc_attr($cfg['survey_url']); ?>"></td></tr>
                                    <tr><th>SIWAS &amp; SP4N-LAPOR!</th><td>
                                        <input type="url" name="siwas_url" class="regular-text" value="<?php echo esc_attr($cfg['siwas_url'] ?? 'https://siwas.mahkamahagung.go.id/'); ?>" placeholder="https://siwas.mahkamahagung.go.id/"><br>
                                        <input type="url" name="lapor_url" class="regular-text" value="<?php echo esc_attr($cfg['lapor_url'] ?? 'https://www.lapor.go.id/'); ?>" placeholder="https://www.lapor.go.id/" style="margin-top:4px;">
                                    </td></tr>
                                </table>
                            </div>
                        </details>

                        <details class="pa-set-acc" id="pa-social-feed-section" open>
                            <summary><span>Media Sosial Resmi &amp; Feed Medsos Ringan</span><span class="pa-acc-meta"><span class="pa-set-badge<?php echo $sfBadgeCls; ?>"><?php echo esc_html($sfBadgeTxt); ?></span><span class="pa-acc-chev" aria-hidden="true">▾</span></span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Medsos &amp; Peta Kantor <?php echo pa_sinova_info_tip('Tampil sebagai ikon vektor ringan di Footer kolom 1 (tanpa skrip pelacak eksternal).', 'Info Medsos & Maps'); ?></th><td>
                                        <input type="url" name="social_instagram" class="regular-text" value="<?php echo esc_attr($cfg['social_instagram'] ?? ''); ?>" placeholder="URL Profil Instagram (untuk ikon footer)" style="margin-bottom:4px;"><br>
                                        <input type="url" name="social_youtube" class="regular-text" value="<?php echo esc_attr($cfg['social_youtube'] ?? ''); ?>" placeholder="URL YouTube Resmi" style="margin-bottom:4px;"><br>
                                        <input type="url" name="social_facebook" class="regular-text" value="<?php echo esc_attr($cfg['social_facebook'] ?? ''); ?>" placeholder="URL Facebook Resmi" style="margin-bottom:4px;"><br>
                                        <input type="url" name="social_tiktok" class="regular-text" value="<?php echo esc_attr($cfg['social_tiktok'] ?? ''); ?>" placeholder="URL TikTok Resmi" style="margin-bottom:4px;"><br>
                                        <input type="url" name="social_whatsapp" class="regular-text" value="<?php echo esc_attr($cfg['social_whatsapp'] ?? ''); ?>" placeholder="URL WhatsApp PTSP (https://wa.me/628...)" style="margin-bottom:4px;"><br>
                                        <input type="url" name="maps_url" class="regular-text" value="<?php echo esc_attr($cfg['maps_url'] ?? ''); ?>" placeholder="URL Google Maps Kantor">
                                    </td></tr>
                                    <tr><th>Galeri Feed Medsos Ringan <?php echo pa_sinova_info_tip('Otomatis aktif saat Anda menempel tautan RSS/JSON pertama kali, langsung disinkronkan ketika Simpan Pengaturan diklik, dan diperbarui periodik setiap 1 jam oleh WP-Cron sehingga tetap cepat & aman Strict CSP.', 'Info Feed Media Sosial'); ?></th><td>
                                        <input type="hidden" name="social_feed_enabled" value="0">
                                        <label style="display:inline-flex;align-items:center;gap:6px;margin-bottom:8px;">
                                            <input type="checkbox" name="social_feed_enabled" value="1" <?php checked($sfEnabledNow); ?>>
                                            Aktifkan Galeri Media Sosial di Beranda (<code>[pa_social_feed]</code>)
                                        </label><br>
                                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                            <input type="text" name="social_feed_title" class="regular-text" value="<?php echo esc_attr($cfg['social_feed_title'] ?? 'Sorotan Media Sosial'); ?>" placeholder="Judul Seksi">
                                            <label style="font-size:12px;color:#475569;">Tampil:
                                                <input type="number" name="social_feed_count" min="2" max="8" value="<?php echo esc_attr((string) ($cfg['social_feed_count'] ?? 4)); ?>" style="width:64px;"> kartu
                                            </label>
                                        </div>
                                    </td></tr>
                                    <tr><th>Sumber RSS/JSON &amp; Entri Manual <?php echo pa_sinova_info_tip('Tempel tautan RSS/JSON dari FeedFramer, Behold.so, RSS.app, atau YouTube RSS / Channel ID (UCxxxx). Untuk entri manual ketik 1 baris per konten: Platform | URL Foto | Caption | URL Post. Cukup klik Simpan Pengaturan untuk menarik & menayangkan feed.', 'Info Sumber RSS & Entri Manual'); ?></th><td>
                                        <div style="display:flex;flex-direction:column;gap:6px;max-width:560px;">
                                            <input type="url" name="social_feed_ig_rss" class="regular-text" style="width:100%;" value="<?php echo esc_attr($cfg['social_feed_ig_rss'] ?? ''); ?>" placeholder="Instagram RSS / FeedFramer / Behold JSON URL">
                                            <input type="text" name="social_feed_yt_channel" class="regular-text" style="width:100%;" value="<?php echo esc_attr($cfg['social_feed_yt_channel'] ?? ''); ?>" placeholder="YouTube Channel ID (UCxxxx) atau RSS YouTube">
                                            <input type="url" name="social_feed_tt_rss" class="regular-text" style="width:100%;" value="<?php echo esc_attr($cfg['social_feed_tt_rss'] ?? ''); ?>" placeholder="TikTok RSS/JSON URL (opsional)">
                                            <input type="url" name="social_feed_fb_rss" class="regular-text" style="width:100%;" value="<?php echo esc_attr($cfg['social_feed_fb_rss'] ?? ''); ?>" placeholder="Facebook RSS/JSON URL (opsional)">
                                            <input type="url" name="social_feed_x_rss" class="regular-text" style="width:100%;" value="<?php echo esc_attr($cfg['social_feed_x_rss'] ?? ''); ?>" placeholder="X / Twitter RSS/JSON URL (opsional)">
                                            <textarea name="social_feed_manual_items" rows="3" class="large-text" style="font-family:monospace;font-size:11.5px;" placeholder="Instagram | https://.../foto1.jpg | Caption singkat | https://instagram.com/p/..."><?php echo esc_textarea($cfg['social_feed_manual_items'] ?? ''); ?></textarea>
                                            <div class="pa-sf-status-bar">
                                                <span style="display:inline-flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                                    <?php if ($sfCacheCnt > 0) :
                                                        $sfTz   = function_exists('pa_sinova_timezone_info') ? pa_sinova_timezone_info((string) ($cfg['timezone_zone'] ?? 'WIB')) : array('tz' => 'Asia/Jakarta', 'zone' => 'WIB');
                                                        $sfTime = $sfUpdatedAt > 0 ? wp_date('d M H:i', $sfUpdatedAt, new DateTimeZone($sfTz['tz'])) . ' ' . $sfTz['zone'] : '';
                                                    ?>
                                                        <span class="pa-set-badge is-ok">● <?php echo esc_html((string) $sfCacheCnt); ?> konten aktif<?php echo $sfTime !== '' ? ' · ' . esc_html($sfTime) : ''; ?></span>
                                                    <?php elseif (!empty($sfCacheErrs)) : ?>
                                                        <span class="pa-set-badge is-warn">⚠ Gagal menarik feed</span>
                                                        <?php echo pa_sinova_info_tip(implode(' | ', $sfCacheErrs), 'Detail Error Feed Media Sosial'); ?>
                                                    <?php else : ?>
                                                        <span class="pa-set-badge">○ Otomatis sinkron saat Simpan Pengaturan</span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($sfCacheErrs) && $sfCacheCnt > 0) : ?>
                                                        <?php echo pa_sinova_info_tip('Sebagian sumber bermasalah: ' . implode(' | ', $sfCacheErrs), 'Peringatan Feed Media Sosial'); ?>
                                                    <?php endif; ?>
                                                </span>
                                                <?php if ($sfHasRemote) : ?>
                                                    <button type="submit" name="pa_sinova_action" value="refresh_social_feeds" class="button pa-btn-lite">↻ Segarkan</button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td></tr>
                                    <tr><th>Kanal YouTube &amp; Playlist Satker <?php echo pa_sinova_info_tip('Opsional tanpa API Key. Isi Playlist ID (PL...) atau Channel ID (UC...). Jika RSS playlist kosong/dibatasi host, isi 1 baris per video: URL Video YouTube | Judul Video.', 'Info Kanal YouTube'); ?></th><td>
                                        <div style="display:flex;flex-direction:column;gap:6px;max-width:560px;">
                                            <input type="text" name="youtube_section_title" class="regular-text" value="<?php echo esc_attr($cfg['youtube_section_title'] ?? 'Kanal YouTube & Playlist Satker'); ?>" placeholder="Judul Blok Kanal YouTube">
                                            <input type="text" name="youtube_playlist_id" class="regular-text" value="<?php echo esc_attr($cfg['youtube_playlist_id'] ?? ''); ?>" placeholder="Playlist ID (PL...) atau Channel ID (UC...) — opsional">
                                            <textarea name="youtube_manual_urls" rows="3" class="large-text" style="font-family:monospace;font-size:11.5px;" placeholder="https://www.youtube.com/watch?v=... | Profil Pengadilan Agama"><?php echo esc_textarea($cfg['youtube_manual_urls'] ?? ''); ?></textarea>
                                        </div>
                                    </td></tr>
                                </table>
                            </div>
                        </details>

                        <?php
                        $ghaibEnabledNow  = !function_exists('pa_sinova_is_ghaib_enabled') || pa_sinova_is_ghaib_enabled($cfg);
                        $ptaAnnSettingOn  = ((string) ($cfg['enable_pta_announcements'] ?? '1')) !== '0';
                        ?>
                        <details class="pa-set-acc">
                            <summary><span>Panggilan Ghaib &amp; RSS Pengumuman MA RI, Badilag &amp; PTA</span><span class="pa-acc-meta"><span class="pa-set-badge<?php echo $ghaibEnabledNow ? ' is-ok' : ''; ?>">Ghaib: <?php echo $ghaibEnabledNow ? 'Aktif' : 'Nonaktif'; ?></span><span class="pa-set-badge<?php echo ($ptaAnnSettingOn && trim((string) ($cfg['rss_pta_url'] ?? '')) !== '') ? ' is-ok' : ''; ?>">PTA: <?php echo $ptaAnnSettingOn ? 'Tampil' : 'Disembunyikan'; ?></span><span class="pa-acc-chev" aria-hidden="true">▾</span></span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Fitur &amp; Menu Panggilan Ghaib <?php echo pa_sinova_info_tip('Hilangkan centang untuk menyembunyikan menu navigasi publik, pintasan layanan, tab Panggilan Ghaib, & menu Kepaniteraan Panggilan Ghaib (cocok untuk PTA atau satker yang tidak memiliki panggilan ghaib). Kriteria B2.4 otomatis disesuaikan.', 'Info Fitur Panggilan Ghaib'); ?></th><td>
                                        <input type="hidden" name="enable_panggilan_ghaib" value="0">
                                        <label style="display:inline-flex;align-items:center;gap:6px;margin-bottom:6px;font-weight:600;">
                                            <input type="checkbox" id="pa-set-enable-ghaib" name="enable_panggilan_ghaib" value="1" <?php checked($ghaibEnabledNow); ?>>
                                            Tampilkan fitur, menu navigasi, &amp; tab Panggilan Ghaib
                                        </label><br>
                                        <label id="pa-set-remove-ghaib-wrap" style="display:inline-flex;align-items:center;gap:6px;font-size:12px;color:#475569;<?php echo $ghaibEnabledNow ? 'opacity:.65;' : ''; ?>">
                                            <input type="checkbox" name="remove_ghaib_menu_item" value="1">
                                            Sekalian hapus permanen item &ldquo;Panggilan Ghaib&rdquo; dari Menu Utama WordPress saat disimpan (opsional; tanpa ini pun menu sudah otomatis disembunyikan)
                                        </label>
                                    </td></tr>
                                    <tr><th>Fitur Pengumuman PTA Wilayah <?php echo pa_sinova_info_tip('Hilangkan centang untuk menyembunyikan tab & panel Pengumuman PTA secara instan tanpa menghapus URL RSS PTA di bawah. Untuk menampilkannya, pastikan URL RSS PTA Wilayah terisi.', 'Info Pengumuman PTA'); ?></th><td>
                                        <input type="hidden" name="enable_pta_announcements" value="0">
                                        <label style="display:inline-flex;align-items:center;gap:6px;font-weight:600;">
                                            <input type="checkbox" name="enable_pta_announcements" value="1" <?php checked($ptaAnnSettingOn); ?>>
                                            Tampilkan Pengumuman PTA Wilayah di Beranda &amp; Kanal Peradilan Pusat
                                        </label>
                                    </td></tr>
                                    <tr><th>Sumber RSS Resmi <?php echo pa_sinova_info_tip('Wajib domain resmi pemerintah (.go.id / badilag.net). Kosongkan kolom PTA bila tidak dipakai.', 'Info RSS Resmi'); ?></th><td>
                                        <input type="url" name="rss_ma_url" class="regular-text" value="<?php echo esc_attr($cfg['rss_ma_url'] ?? 'https://kepaniteraan.mahkamahagung.go.id/?format=feed&type=rss'); ?>" placeholder="URL RSS Mahkamah Agung RI" style="margin-bottom:4px;"><br>
                                        <input type="url" name="rss_badilag_url" class="regular-text" value="<?php echo esc_attr($cfg['rss_badilag_url'] ?? 'https://badilag.mahkamahagung.go.id/pengumuman-elektronik?format=feed&type=rss'); ?>" placeholder="URL RSS Ditjen Badilag" style="margin-bottom:4px;"><br>
                                        <input type="url" name="rss_pta_url" class="regular-text" value="<?php echo esc_attr($cfg['rss_pta_url'] ?? ''); ?>" placeholder="URL RSS PTA Wilayah (opsional)" style="margin-bottom:4px;"><br>
                                        <input type="text" name="rss_pta_label" class="regular-text" value="<?php echo esc_attr($cfg['rss_pta_label'] ?? 'PTA'); ?>" placeholder="Label Tab PTA (mis. PTA Bengkulu)">
                                    </td></tr>
                                    <tr><th>Tab &amp; Urutan Pengumuman <?php echo pa_sinova_info_tip('Pilih tab yang aktif lebih dulu serta urutan kemunculan (satker,ghaib,ma,badilag,pta).', 'Info Tab Pengumuman'); ?></th><td>
                                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                            <select name="announcements_default_tab" aria-label="Tab Default Pengumuman">
                                                <option value="auto" <?php selected($cfg['announcements_default_tab'] ?? 'auto', 'auto'); ?>>Otomatis (Terisi Pertama)</option>
                                                <option value="satker" <?php selected($cfg['announcements_default_tab'] ?? 'auto', 'satker'); ?>>Pengumuman Satker</option>
                                                <option value="ghaib" <?php selected($cfg['announcements_default_tab'] ?? 'auto', 'ghaib'); ?>>Panggilan Ghaib</option>
                                                <option value="ma" <?php selected($cfg['announcements_default_tab'] ?? 'auto', 'ma'); ?>>Mahkamah Agung RI</option>
                                                <option value="badilag" <?php selected($cfg['announcements_default_tab'] ?? 'auto', 'badilag'); ?>>Ditjen Badilag</option>
                                                <option value="pta" <?php selected($cfg['announcements_default_tab'] ?? 'auto', 'pta'); ?>>PTA Wilayah</option>
                                            </select>
                                            <input type="text" name="announcements_tab_order" class="regular-text" value="<?php echo esc_attr($cfg['announcements_tab_order'] ?? 'satker,ghaib,ma,badilag,pta'); ?>" placeholder="satker,ghaib,ma,badilag,pta" style="max-width:260px;">
                                        </div>
                                    </td></tr>
                                </table>
                            </div>
                        </details>

                        <details class="pa-set-acc">
                            <summary><span>Zona Integritas (Area I–VI) &amp; Pita Darurat</span><span class="pa-acc-meta"><span class="pa-acc-chev" aria-hidden="true">▾</span></span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Pita Informasi Serta-Merta <?php echo pa_sinova_info_tip('Sesuai KMA 2-144/2022: muncul di paling atas portal saat ada pengumuman darurat atau gangguan layanan.', 'Info pita darurat'); ?></th><td>
                                        <input type="text" name="emergency_notice" class="regular-text" value="<?php echo esc_attr($cfg['emergency_notice'] ?? ''); ?>" placeholder="Kosongkan bila layanan normal"><br>
                                        <input type="url" name="emergency_notice_url" class="regular-text" value="<?php echo esc_attr($cfg['emergency_notice_url'] ?? ''); ?>" placeholder="URL detail pengumuman (opsional)" style="margin-top:4px;">
                                    </td></tr>
                                    <tr><th>Tautan Zona Integritas <?php echo pa_sinova_info_tip('Jika dikosongkan, kartu Area I–VI di Beranda otomatis mengarah ke /zona-integritas/.', 'Info tautan ZI'); ?></th><td>
                                        <?php for ($zi = 1; $zi <= 6; $zi++) : ?>
                                            <input type="url" name="zi_area_<?php echo $zi; ?>_url" class="regular-text" value="<?php echo esc_attr($cfg['zi_area_' . $zi . '_url'] ?? ''); ?>" placeholder="URL Google Drive / Laman Area <?php echo $zi; ?>" style="margin-bottom:4px;"><br>
                                        <?php endfor; ?>
                                    </td></tr>
                                </table>
                            </div>
                        </details>
                    </div>

                    <div class="pa-set-panel" data-spanel="footer" hidden>
                        <details class="pa-set-acc" open>
                            <summary><span>Hak Cipta Footer &amp; Teks Sorot Versi</span><span class="pa-acc-meta"><span class="pa-acc-chev" aria-hidden="true">▾</span></span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Teks Kredit Footer <?php echo pa_sinova_info_tip('Tampil setelah simbol © tahun di footer. Kosongkan agar otomatis memakai nama Satuan Kerja.', 'Info teks kredit footer'); ?></th><td><input type="text" name="footer_credit_text" class="regular-text" value="<?php echo esc_attr(($cfg['footer_credit_text'] ?? '') === 'Pengadilan Agama Devlpr Community' ? '' : ($cfg['footer_credit_text'] ?? '')); ?>" placeholder="<?php echo esc_attr(($cfg['satker_name'] ?? '') !== '' ? $cfg['satker_name'] : 'Pengadilan Agama'); ?>"></td></tr>
                                    <tr><th>Subteks Footer <?php echo pa_sinova_info_tip('Opsional: ditampilkan setelah tanda titik tengah, misal Portal Keterbukaan Informasi Publik.', 'Info subteks footer'); ?></th><td><input type="text" name="footer_credit_suffix" class="regular-text" value="<?php echo esc_attr($cfg['footer_credit_suffix'] ?? 'Portal Keterbukaan Informasi Publik'); ?>"></td></tr>
                                    <tr><th>Teks Sorot Versi <?php echo pa_sinova_info_tip('Muncul hanya saat badge versi di footer disorot/fokus.', 'Info sorot versi'); ?></th><td><input type="text" name="footer_hover_text" class="regular-text" value="<?php echo esc_attr($cfg['footer_hover_text'] ?? 'Developed with ♥ by PA Devlpr Community'); ?>"></td></tr>
                                    <tr><th>Subteks Sorot Versi</th><td><input type="text" name="footer_hover_subtext" class="regular-text" value="<?php echo esc_attr($cfg['footer_hover_subtext'] ?? ''); ?>" placeholder="<?php echo esc_attr('Otomatis: Laman Resmi ' . ($cfg['satker_name'] ?? 'Pengadilan Agama')); ?>"></td></tr>
                                    <tr><th>URL Tautan Versi</th><td><input type="url" name="footer_credit_url" class="regular-text" value="<?php echo esc_attr($cfg['footer_credit_url'] ?? ''); ?>" placeholder="https://github.com/kang-devlp/pa-wordpress-sinova-starter"></td></tr>
                                </table>
                            </div>
                        </details>

                        <details class="pa-set-acc" id="pa-footer-section" open>
                            <summary><span>Editor 3 Kolom Tautan Footer &amp; Label Kontak</span><span class="pa-acc-meta"><button type="submit" form="pa-reset-footer-form" class="button pa-btn-lite" onclick="event.stopPropagation();return confirm('Kembalikan seluruh tautan &amp; label Footer ke susunan standar PA SINOVA?');">↺ Reset Standar</button><span class="pa-acc-chev" aria-hidden="true">▾</span></span></summary>
                            <div class="pa-set-acc-body">
                                <?php
                                $footerLabelsSet = pa_sinova_footer_labels($cfg);
                                $footerLabelMap  = array(
                                    'phone' => 'Label Telepon',
                                    'email' => 'Label Email',
                                    'hours' => 'Label Jam Sidang',
                                    'maps'  => 'Label Tombol Peta',
                                    'today' => 'Label Kunjungan Hari Ini',
                                    'month' => 'Label Kunjungan Bulan Ini',
                                    'total' => 'Label Total Kunjungan',
                                );
                                ?>
                                <div id="pa-footer-editor-inline">
                                    <?php foreach (pa_sinova_footer_columns($cfg) as $fKey => $fCol) :
                                        $fField = 'footer_columns[' . $fKey . ']';
                                    ?>
                                        <fieldset class="pa-footer-admin-col" style="margin:0 0 12px;padding:12px 14px;border:1px solid #cbd5e1;border-left:4px solid #C9A227;border-radius:10px;background:#f8fbf9;">
                                            <legend style="font-weight:800;color:#043927;padding:0 6px;font-size:13px;"><?php echo esc_html($fCol['title'] ?: 'Kolom Footer'); ?></legend>
                                            <div style="margin-bottom:8px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                                <label style="font-weight:700;font-size:12px;color:#334155;">Judul Kolom:</label>
                                                <input class="regular-text" type="text" name="<?php echo esc_attr($fField . '[title]'); ?>" value="<?php echo esc_attr($fCol['title']); ?>" placeholder="Judul kolom footer">
                                            </div>
                                            <div class="pa-footer-admin-links">
                                                <?php foreach ($fCol['links'] as [$fName, $fUrl]) : ?>
                                                    <div class="pa-footer-link-row">
                                                        <input type="text" name="<?php echo esc_attr($fField . '[label][]'); ?>" aria-label="Nama tautan" value="<?php echo esc_attr($fName); ?>" placeholder="Label tautan">
                                                        <input type="text" name="<?php echo esc_attr($fField . '[url][]'); ?>" aria-label="Alamat tautan" value="<?php echo esc_attr($fUrl); ?>" placeholder="https://... atau /halaman/">
                                                        <div style="display:inline-flex;gap:4px;">
                                                            <button type="button" class="button pa-btn-lite pa-footer-move-up" title="Geser naik">↑</button>
                                                            <button type="button" class="button pa-btn-lite pa-footer-move-dn" title="Geser turun">↓</button>
                                                            <button type="button" class="button pa-btn-lite pa-footer-remove-link" style="color:#b91c1c;" title="Hapus tautan">✕</button>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <template>
                                                <div class="pa-footer-link-row">
                                                    <input type="text" name="<?php echo esc_attr($fField . '[label][]'); ?>" aria-label="Nama tautan" placeholder="Label tautan baru">
                                                    <input type="text" name="<?php echo esc_attr($fField . '[url][]'); ?>" aria-label="Alamat tautan" placeholder="https://... atau /halaman/">
                                                    <div style="display:inline-flex;gap:4px;">
                                                        <button type="button" class="button pa-btn-lite pa-footer-move-up" title="Geser naik">↑</button>
                                                        <button type="button" class="button pa-btn-lite pa-footer-move-dn" title="Geser turun">↓</button>
                                                        <button type="button" class="button pa-btn-lite pa-footer-remove-link" style="color:#b91c1c;" title="Hapus tautan">✕</button>
                                                    </div>
                                                </div>
                                            </template>
                                            <button type="button" class="button pa-btn-lite pa-footer-add-link" style="margin-top:6px;">+ Tambah Tautan</button>
                                        </fieldset>
                                    <?php endforeach; ?>

                                    <details class="pa-adm-fold" style="margin-top:8px;">
                                        <summary><span>Label Teks Kontak &amp; Statistik Footer (Opsional)</span><span style="font-size:11.5px;color:#64748b;font-weight:600;">Klik untuk ubah ▾</span></summary>
                                        <div class="pa-adm-fold-body" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;">
                                            <?php foreach ($footerLabelMap as $lKey => $lTxt) : ?>
                                                <div>
                                                    <label for="pa-flbl-<?php echo esc_attr($lKey); ?>" style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:3px;"><?php echo esc_html($lTxt); ?></label>
                                                    <input id="pa-flbl-<?php echo esc_attr($lKey); ?>" type="text" name="footer_labels[<?php echo esc_attr($lKey); ?>]" style="width:100%;" value="<?php echo esc_attr($footerLabelsSet[$lKey]); ?>">
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </details>
                                </div>
                            </div>
                        </details>
                    </div>

                    <div class="pa-set-stickybar">
                        <span style="font-size:12px;color:#475569;font-weight:600;display:inline-flex;align-items:center;gap:4px;">
                            Semua tab tersimpan &amp; tersinkronisasi otomatis
                            <?php echo pa_sinova_info_tip('Menyimpan seluruh perubahan dari Tab 1–4 sekaligus, otomatis mengaktifkan & menarik feed media sosial yang diisi, serta membersihkan cache Beranda.', 'Info Simpan Pengaturan'); ?>
                        </span>
                        <button type="submit" class="button button-primary button-hero">Simpan Pengaturan</button>
                    </div>
                </form>

                <form id="pa-reset-footer-form" method="post" hidden>
                    <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                    <input type="hidden" name="pa_sinova_action" value="reset_footer_links">
                </form>

                <script>
                    (function(){
                        var shell = document.getElementById('pa-settings-shell');
                        if (!shell) return;
                        var tabs       = shell.querySelectorAll('.pa-set-tab');
                        var panels     = shell.querySelectorAll('.pa-set-panel');
                        var storageKey = 'pa_sinova_settings_subtab';
                        function activateTab(key, savePref){
                            var valid = false;
                            tabs.forEach(function(b){
                                if (b.getAttribute('data-stab') === key) valid = true;
                            });
                            if (!valid) key = 'identity';
                            tabs.forEach(function(b){
                                var on = b.getAttribute('data-stab') === key;
                                b.classList.toggle('is-active', on);
                                b.setAttribute('aria-selected', on ? 'true' : 'false');
                            });
                            panels.forEach(function(p){
                                p.hidden = (p.getAttribute('data-spanel') !== key);
                            });
                            if (savePref) {
                                try { sessionStorage.setItem(storageKey, key); } catch (e) {}
                            }
                        }
                        tabs.forEach(function(b){
                            b.addEventListener('click', function(){
                                activateTab(b.getAttribute('data-stab') || 'identity', true);
                            });
                        });
                        function checkHash(){
                            var h = (window.location.hash || '').replace(/^#/, '');
                            if (h === 'pa-footer-section') {
                                activateTab('footer', true);
                                var df = document.getElementById('pa-footer-section');
                                if (df) { df.open = true; df.scrollIntoView({ block: 'start' }); }
                                return true;
                            }
                            if (h === 'pa-social-feed-section') {
                                activateTab('integrations', true);
                                var ds = document.getElementById('pa-social-feed-section');
                                if (ds) { ds.open = true; ds.scrollIntoView({ block: 'start' }); }
                                return true;
                            }
                            return false;
                        }
                        window.addEventListener('hashchange', checkHash);
                        if (!checkHash()) {
                            var savedTab = '';
                            try { savedTab = sessionStorage.getItem(storageKey) || ''; } catch (e) {}
                            if (savedTab) activateTab(savedTab, false);
                        }

                        var fWrap = document.getElementById('pa-footer-editor-inline');
                        if (fWrap) {
                            fWrap.addEventListener('click', function(ev){
                                var t = ev.target;
                                if (t.matches('.pa-footer-add-link')) {
                                    var col = t.closest('fieldset');
                                    var box = col.querySelector('.pa-footer-admin-links');
                                    box.appendChild(col.querySelector('template').content.cloneNode(true));
                                    var inp = box.lastElementChild && box.lastElementChild.querySelector('input');
                                    if (inp) inp.focus();
                                } else if (t.matches('.pa-footer-remove-link')) {
                                    var row = t.closest('.pa-footer-link-row');
                                    if (row) row.remove();
                                } else if (t.matches('.pa-footer-move-up')) {
                                    var rowU = t.closest('.pa-footer-link-row');
                                    if (rowU && rowU.previousElementSibling) rowU.parentNode.insertBefore(rowU, rowU.previousElementSibling);
                                } else if (t.matches('.pa-footer-move-dn')) {
                                    var rowD = t.closest('.pa-footer-link-row');
                                    if (rowD && rowD.nextElementSibling) rowD.parentNode.insertBefore(rowD.nextElementSibling, rowD);
                                }
                            });
                        }

                        var tzSel = document.getElementById('pa-set-tz-zone');
                        var ptspPill = document.getElementById('pa-ptsp-live-pill');
                        var ptspEls = {
                            mtOpen: document.getElementById('pa-ptsp-mt-open'),
                            mtClose: document.getElementById('pa-ptsp-mt-close'),
                            mtBrkOn: document.getElementById('pa-ptsp-mt-brkon'),
                            mtBrkS: document.getElementById('pa-ptsp-mt-brks'),
                            mtBrkE: document.getElementById('pa-ptsp-mt-brke'),
                            frOpen: document.getElementById('pa-ptsp-fr-open'),
                            frClose: document.getElementById('pa-ptsp-fr-close'),
                            frBrkOn: document.getElementById('pa-ptsp-fr-brkon'),
                            frBrkS: document.getElementById('pa-ptsp-fr-brks'),
                            frBrkE: document.getElementById('pa-ptsp-fr-brke'),
                            frLbl: document.getElementById('pa-ptsp-fr-lbl')
                        };
                        function fmtIdTime(v, fb){
                            var s = (v || fb || '08:00').trim().replace(':', '.');
                            return s || fb.replace(':', '.');
                        }
                        function syncPtspSummary(){
                            if (!ptspPill || !ptspEls.mtOpen) return;
                            var zone = tzSel ? (tzSel.value || 'WIB') : 'WIB';
                            var mt = fmtIdTime(ptspEls.mtOpen.value, '08:00') + ' \u2013 ' + fmtIdTime(ptspEls.mtClose.value, '16:30') + ' ' + zone;
                            if (ptspEls.mtBrkOn && ptspEls.mtBrkOn.checked) {
                                mt += ' (Istirahat ' + fmtIdTime(ptspEls.mtBrkS.value, '12:00') + '\u2013' + fmtIdTime(ptspEls.mtBrkE.value, '13:00') + ')';
                            }
                            var fr = fmtIdTime(ptspEls.frOpen.value, '08:00') + ' \u2013 ' + fmtIdTime(ptspEls.frClose.value, '17:00') + ' ' + zone;
                            if (ptspEls.frBrkOn && ptspEls.frBrkOn.checked) {
                                var lbl = (ptspEls.frLbl && ptspEls.frLbl.value.trim()) ? ptspEls.frLbl.value.trim() : 'Istirahat / Shalat Jumat';
                                fr += ' (' + lbl + ' ' + fmtIdTime(ptspEls.frBrkS.value, '11:30') + '\u2013' + fmtIdTime(ptspEls.frBrkE.value, '13:30') + ')';
                            }
                            ptspPill.textContent = 'PTSP: Senin\u2013Kamis ' + mt + ' \u00b7 Jumat ' + fr;
                        }
                        if (tzSel) tzSel.addEventListener('change', syncPtspSummary);
                        Object.keys(ptspEls).forEach(function(k){
                            if (ptspEls[k]) {
                                ptspEls[k].addEventListener('input', syncPtspSummary);
                                ptspEls[k].addEventListener('change', syncPtspSummary);
                            }
                        });

                        var cMode = document.getElementById('pa-set-custom-clr-on');
                        var cPrim = document.getElementById('pa-set-custom-prim');
                        var cAcc  = document.getElementById('pa-set-custom-acc');
                        var cPrimHex = document.getElementById('pa-set-custom-prim-hex');
                        var cAccHex  = document.getElementById('pa-set-custom-acc-hex');
                        var cReset   = document.getElementById('pa-set-custom-clr-reset');
                        if (cPrim && cPrimHex) {
                            cPrim.addEventListener('input', function(){ cPrimHex.textContent = cPrim.value; });
                        }
                        if (cAcc && cAccHex) {
                            cAcc.addEventListener('input', function(){ cAccHex.textContent = cAcc.value; });
                        }
                        if (cReset) {
                            cReset.addEventListener('click', function(){
                                if (cMode) cMode.checked = false;
                                if (cPrim) cPrim.value = '#056e4f';
                                if (cAcc)  cAcc.value  = '#c9a227';
                                if (cPrimHex) cPrimHex.textContent = '#056e4f';
                                if (cAccHex)  cAccHex.textContent  = '#C9A227';
                            });
                        }

                        var ovOp   = document.getElementById('pa-set-ov-opacity');
                        var ovOpLb = document.getElementById('pa-set-ov-opacity-val');
                        var ovClr  = document.getElementById('pa-set-ov-color');
                        var ovAuto = document.getElementById('pa-set-ov-auto');
                        var ovHex  = document.getElementById('pa-set-ov-color-hex');
                        var ovRst  = document.getElementById('pa-set-ov-reset');
                        if (ovOp && ovOpLb) {
                            ovOp.addEventListener('input', function(){ ovOpLb.textContent = ovOp.value + '%'; });
                        }
                        if (ovClr) {
                            var onSetOvPick = function(){
                                if (ovAuto) ovAuto.checked = false;
                                if (ovHex) ovHex.textContent = ovClr.value;
                            };
                            ovClr.addEventListener('input', onSetOvPick);
                            ovClr.addEventListener('change', onSetOvPick);
                        }
                        if (ovAuto) {
                            ovAuto.addEventListener('change', function(){
                                if (ovHex) ovHex.textContent = ovAuto.checked ? 'Otomatis' : (ovClr ? ovClr.value : '#043927');
                            });
                        }
                        if (ovRst) {
                            ovRst.addEventListener('click', function(){
                                if (ovOp) ovOp.value = '72';
                                if (ovOpLb) ovOpLb.textContent = '72%';
                                if (ovAuto) ovAuto.checked = true;
                                if (ovClr) ovClr.value = '#043927';
                                if (ovHex) ovHex.textContent = 'Otomatis';
                            });
                        }

                        var setHeroPhotoInp = document.getElementById('pa-set-hero-photo');
                        var setHeroPhotoPrv = document.getElementById('pa-set-hero-preview');
                        var setHeroResetBtn = document.getElementById('pa-set-hero-reset');
                        var setHeroDefSvg   = <?php echo wp_json_encode($heroDefaultSvgUrl) ?: '""'; ?>;
                        var setHeroDefSl    = <?php echo wp_json_encode(function_exists('pa_sinova_default_editorial_slides') ? pa_sinova_default_editorial_slides($cfg) : array()) ?: '[]'; ?>;
                        var setHeroInitSl   = <?php echo wp_json_encode($initSetHeroSlides) ?: '[]'; ?>;
                        var setSlList       = document.getElementById('pa-set-hero-slides-list');
                        var setSlDirty      = document.getElementById('pa-hero-slides-dirty');
                        var setSlResetFlag  = document.getElementById('pa-hero-slides-reset');
                        var setSlBadge      = document.getElementById('pa-set-hero-sl-badge');
                        var setSlAddBtn     = document.getElementById('pa-set-hero-sl-add');
                        var setSlResetBtn   = document.getElementById('pa-set-hero-sl-reset');
                        var mainSetForm     = document.getElementById('pa-settings-main-form');

                        function getSetMainHeroImg(){
                            var v = (setHeroPhotoInp && setHeroPhotoInp.value) ? setHeroPhotoInp.value.trim() : '';
                            return v || setHeroDefSvg;
                        }
                        function syncSetSlideEmptyThumbs(){
                            if (!setSlList) return;
                            var fb = getSetMainHeroImg();
                            setSlList.querySelectorAll('.pa-set-sl-row').forEach(function(row){
                                var u = row.querySelector('.pa-set-sl-url');
                                var img = row.querySelector('.pa-set-sl-thumb');
                                if (img && (!u || !u.value.trim())) {
                                    img.src = fb;
                                }
                            });
                        }
                        if (setHeroResetBtn && setHeroPhotoInp) {
                            setHeroResetBtn.addEventListener('click', function(){
                                setHeroPhotoInp.value = '';
                                if (setHeroPhotoPrv) setHeroPhotoPrv.src = setHeroDefSvg;
                                syncSetSlideEmptyThumbs();
                            });
                        }
                        if (setHeroPhotoInp) {
                            setHeroPhotoInp.addEventListener('input', function(){
                                if (setHeroPhotoPrv && !setHeroPhotoInp.value.trim()) {
                                    setHeroPhotoPrv.src = setHeroDefSvg;
                                }
                                syncSetSlideEmptyThumbs();
                            });
                        }
                        function reindexSetHeroSlides(){
                            if (!setSlList) return;
                            var rows = setSlList.querySelectorAll('.pa-set-sl-row');
                            rows.forEach(function(row, idx){
                                var map = {
                                    '.pa-set-sl-url': 'image_url',
                                    '.pa-set-sl-kicker': 'kicker',
                                    '.pa-set-sl-title': 'title',
                                    '.pa-set-sl-sub': 'subtitle',
                                    '.pa-set-sl-cta': 'cta_label',
                                    '.pa-set-sl-link': 'link_url'
                                };
                                Object.keys(map).forEach(function(sel){
                                    var el = row.querySelector(sel);
                                    if (el) el.name = 'hero_slides[' + idx + '][' + map[sel] + ']';
                                });
                            });
                        }
                        function markSetHeroSlidesDirty(){
                            if (setSlDirty) setSlDirty.value = '1';
                            if (setSlResetFlag) setSlResetFlag.value = '0';
                            if (setSlBadge && setSlList) {
                                var cnt = setSlList.querySelectorAll('.pa-set-sl-row').length;
                                setSlBadge.textContent = '● Slide Kustom Akan Disimpan (' + cnt + ' slide)';
                                setSlBadge.style.background = '#ecfdf5';
                                setSlBadge.style.borderColor = '#86efac';
                                setSlBadge.style.color = '#065f46';
                            }
                            reindexSetHeroSlides();
                        }
                        function addSetHeroSlideRow(item){
                            if (!setSlList) return;
                            var row = document.createElement('div');
                            row.className = 'pa-set-sl-row';
                            row.style.cssText = 'border:1px solid #d5e6dc;border-radius:8px;padding:10px;background:#f8fbf9;';

                            var head = document.createElement('div');
                            head.style.cssText = 'display:grid;grid-template-columns:48px 1fr 1.2fr auto;gap:8px;align-items:center;margin-bottom:6px;';
                            var imgVal = (item && item.image_url) || '';
                            var thumb = document.createElement('img');
                            thumb.className = 'pa-set-sl-thumb';
                            thumb.src = imgVal || getSetMainHeroImg();
                            thumb.alt = 'Foto Latar Slide';
                            thumb.style.cssText = 'width:48px;height:32px;object-fit:cover;border-radius:4px;border:1px solid #cbd5e1;background:#043927;display:block;';

                            var inpKick = document.createElement('input');
                            inpKick.type = 'text'; inpKick.className = 'pa-set-sl-kicker'; inpKick.placeholder = 'Eyebrow / Label Atas Slide'; inpKick.value = (item && item.kicker) || '';
                            var inpTitle = document.createElement('input');
                            inpTitle.type = 'text'; inpTitle.className = 'pa-set-sl-title'; inpTitle.placeholder = 'Judul Besar Slide'; inpTitle.value = (item && item.title) || '';

                            var acts = document.createElement('div');
                            acts.style.cssText = 'display:flex;gap:4px;align-items:center;';
                            var bUp = document.createElement('button');
                            bUp.type = 'button'; bUp.className = 'button pa-btn-lite'; bUp.title = 'Naikkan'; bUp.textContent = '↑';
                            bUp.addEventListener('click', function(){
                                if (row.previousElementSibling) { setSlList.insertBefore(row, row.previousElementSibling); markSetHeroSlidesDirty(); }
                            });
                            var bDn = document.createElement('button');
                            bDn.type = 'button'; bDn.className = 'button pa-btn-lite'; bDn.title = 'Turunkan'; bDn.textContent = '↓';
                            bDn.addEventListener('click', function(){
                                if (row.nextElementSibling) { setSlList.insertBefore(row.nextElementSibling, row); markSetHeroSlidesDirty(); }
                            });
                            var bDel = document.createElement('button');
                            bDel.type = 'button'; bDel.className = 'button pa-btn-lite'; bDel.style.color = '#b91c1c'; bDel.title = 'Hapus slide'; bDel.textContent = '✕';
                            bDel.addEventListener('click', function(){ row.remove(); markSetHeroSlidesDirty(); });
                            acts.appendChild(bUp); acts.appendChild(bDn); acts.appendChild(bDel);
                            head.appendChild(thumb); head.appendChild(inpKick); head.appendChild(inpTitle); head.appendChild(acts);

                            var subRow = document.createElement('div');
                            subRow.style.cssText = 'display:grid;grid-template-columns:1.5fr 0.7fr 1fr;gap:8px;margin-bottom:6px;';
                            var inpSub = document.createElement('input');
                            inpSub.type = 'text'; inpSub.className = 'pa-set-sl-sub'; inpSub.placeholder = 'Deskripsi singkat di bawah judul'; inpSub.value = (item && item.subtitle) || '';
                            var inpCta = document.createElement('input');
                            inpCta.type = 'text'; inpCta.className = 'pa-set-sl-cta'; inpCta.placeholder = 'Teks Tombol CTA'; inpCta.value = (item && item.cta_label) || '';
                            var inpLink = document.createElement('input');
                            inpLink.type = 'text'; inpLink.className = 'pa-set-sl-link'; inpLink.placeholder = 'Tautan CTA (/e-court/ atau https://...)'; inpLink.value = (item && item.link_url) || '';
                            subRow.appendChild(inpSub); subRow.appendChild(inpCta); subRow.appendChild(inpLink);

                            var photoRow = document.createElement('div');
                            photoRow.style.cssText = 'display:flex;gap:6px;align-items:center;flex-wrap:wrap;';
                            var inpUrl = document.createElement('input');
                            inpUrl.type = 'url'; inpUrl.className = 'pa-set-sl-url'; inpUrl.style.cssText = 'flex:1;min-width:220px;';
                            inpUrl.placeholder = 'Kosongkan = ikuti Foto Gedung Utama'; inpUrl.value = imgVal;
                            inpUrl.addEventListener('input', function(){
                                thumb.src = inpUrl.value.trim() || getSetMainHeroImg();
                            });
                            var bPick = document.createElement('button');
                            bPick.type = 'button'; bPick.className = 'button pa-btn-lite'; bPick.textContent = 'Pilih Foto';
                            bPick.addEventListener('click', function(){
                                if (window.paOpenMediaPicker) {
                                    window.paOpenMediaPicker(function(url){
                                        inpUrl.value = url;
                                        thumb.src = url || getSetMainHeroImg();
                                        markSetHeroSlidesDirty();
                                    });
                                }
                            });
                            var bFollow = document.createElement('button');
                            bFollow.type = 'button'; bFollow.className = 'button pa-btn-lite'; bFollow.textContent = 'Ikuti Utama';
                            bFollow.addEventListener('click', function(){
                                inpUrl.value = '';
                                thumb.src = getSetMainHeroImg();
                                markSetHeroSlidesDirty();
                            });
                            photoRow.appendChild(inpUrl); photoRow.appendChild(bPick); photoRow.appendChild(bFollow);

                            row.appendChild(head); row.appendChild(subRow); row.appendChild(photoRow);
                            row.addEventListener('input', markSetHeroSlidesDirty);
                            setSlList.appendChild(row);
                        }
                        function renderSetHeroSlideList(items){
                            if (!setSlList) return;
                            setSlList.replaceChildren();
                            (Array.isArray(items) && items.length ? items : [{}]).forEach(addSetHeroSlideRow);
                            reindexSetHeroSlides();
                        }
                        if (setSlList) {
                            renderSetHeroSlideList(setHeroInitSl);
                        }
                        if (setSlAddBtn) {
                            setSlAddBtn.addEventListener('click', function(){
                                addSetHeroSlideRow({});
                                markSetHeroSlidesDirty();
                            });
                        }
                        if (setSlResetBtn) {
                            setSlResetBtn.addEventListener('click', function(){
                                if (!confirm('Kembalikan seluruh slide ke 3 slide bawaan Canopus?')) return;
                                if (setSlResetFlag) setSlResetFlag.value = '1';
                                if (setSlDirty) setSlDirty.value = '0';
                                renderSetHeroSlideList(setHeroDefSl);
                                if (setSlBadge) {
                                    setSlBadge.textContent = '○ Akan Direset ke 3 Slide Bawaan';
                                    setSlBadge.style.background = '#fefce8';
                                    setSlBadge.style.borderColor = '#fde68a';
                                    setSlBadge.style.color = '#854d0e';
                                }
                            });
                        }
                        if (mainSetForm) {
                            mainSetForm.addEventListener('submit', function(){ reindexSetHeroSlides(); });
                        }
                    })();
                </script>
            </div>

        <?php elseif ($activeTab === 'advanced' && current_user_can('manage_options')) :
            $curCspMode   = (string) ($cfg['csp_mode'] ?? 'strict');
            $curHmacSec   = (string) ($cfg['hmac_secret'] ?? '');
            $curTsSiteRaw = trim((string) ($cfg['turnstile_site_key'] ?? ''));
            $curTsSecRaw  = trim((string) ($cfg['turnstile_secret_key'] ?? ''));
            $tsStatusNow  = function_exists('pa_starter_turnstile_config_status') ? pa_starter_turnstile_config_status($cfg) : array('status' => 'off', 'reason' => '');
            $tsIsValid    = (($tsStatusNow['status'] ?? '') === 'active');
            $tsIsBroken   = (($tsStatusNow['status'] ?? '') === 'invalid');
            $tsDisabledCt = (($tsStatusNow['status'] ?? '') === 'disabled');
            $curTsSite    = (function_exists('pa_starter_is_valid_turnstile_key') && pa_starter_is_valid_turnstile_key($curTsSiteRaw)) ? $curTsSiteRaw : '';
            $curTsHasSec  = (function_exists('pa_starter_is_valid_turnstile_key') && pa_starter_is_valid_turnstile_key($curTsSecRaw));
            $curLogSlug   = (string) ($cfg['custom_login_slug'] ?? '');
            $effLoginUrl  = $curLogSlug !== '' ? trailingslashit(home_url('/' . $curLogSlug)) : site_url('wp-login.php');
        ?>
            <div style="max-width:980px;">
                <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:20px;margin-bottom:20px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
                        <h2 style="margin:0;color:#056e4f;font-size:17px;display:inline-flex;align-items:center;gap:4px;">
                            Pengaturan Lanjutan (IT)
                            <?php echo pa_sinova_info_tip('Khusus Administrator: pengaturan Content Security Policy (CSP), otentikasi HMAC REST API, Cloudflare Turnstile, masking URL login, & API Voice Reader.', 'Info Pengaturan Lanjutan'); ?>
                        </h2>
                        <a href="https://github.com/kang-devlp/pa-wordpress-sinova-starter/blob/main/docs/PANDUAN-KEAMANAN-WEB-CSP-API.md" target="_blank" rel="noopener noreferrer" class="pa-btn-lite">Panduan CSP &amp; API &#8599;</a>
                    </div>

                    <form method="post" autocomplete="off">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="save_advanced">

                        <table class="form-table">
                            <tr><th colspan="2" style="padding:14px 0 4px;border-bottom:1px solid #e2e8f0;color:#056e4f;font-size:13.5px;">Content Security Policy (CSP) &amp; Keamanan Web</th></tr>
                            <tr>
                                <th>Mode Keamanan CSP <?php echo pa_sinova_info_tip('Strict: Nonce + Strict-Dynamic + Trusted Types. Rekomendasi tinggi untuk perlindungan XSS/injeksi skrip. Pilih Compat bila masih memerlukan kompatibilitas plugin lawas.', 'Info CSP'); ?></th>
                                <td>
                                    <select name="csp_mode" class="regular-text" style="max-width:340px;">
                                        <option value="strict" <?php selected($curCspMode, 'strict'); ?>>Strict (Rekomendasi MA RI &amp; Siber — Nonce + Trusted Types)</option>
                                        <option value="compat" <?php selected($curCspMode, 'compat'); ?>>Compat (Kompatibilitas Plugin/Elementor Lawas)</option>
                                        <option value="off" <?php selected($curCspMode, 'off'); ?>>Off (Hanya Header Keamanan Dasar)</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="pa-iframe-origins">Domain Iframe Tambahan</label> <?php echo pa_sinova_info_tip('Satu alamat HTTPS tepercaya per baris. Izin ini berlaku di situs SINOVA; situs tujuan juga harus mengizinkan sematan.', 'Info Domain Iframe'); ?></th>
                                <td>
                                    <textarea id="pa-iframe-origins" name="iframe_origins" rows="3" class="large-text code" placeholder="https://aplikasi.pa-satker.go.id"><?php echo esc_textarea(implode("\n", (array) ($cfg['iframe_origins'] ?? array()))); ?></textarea>
                                </td>
                            </tr>

                            <tr><th colspan="2" style="padding:14px 0 4px;border-bottom:1px solid #e2e8f0;color:#056e4f;font-size:13.5px;">Otentikasi HMAC Secret (REST API Gateway &amp; Push SIPP)</th></tr>
                            <tr>
                                <th>Secret Key HMAC API <?php echo pa_sinova_info_tip('Kunci rahasia minimal 32 karakter untuk memverifikasi payload push jadwal sidang SIPP (header X-PA-Sinova-Timestamp, X-PA-Sinova-Nonce, X-PA-Sinova-Signature). Detail 8 endpoint ada di Panduan CSP & API.', 'Info HMAC API'); ?></th>
                                <td>
                                    <input type="text" name="hmac_secret" class="regular-text" style="font-family:monospace;max-width:540px;" value="<?php echo esc_attr($curHmacSec); ?>" placeholder="Minimal 32 karakter hex/alfanumerik" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore="true">
                                    <br>
                                    <label style="margin-top:6px;display:inline-flex;align-items:center;gap:6px;">
                                        <input type="checkbox" name="generate_hmac" value="1">
                                        <span>Generate Secret Key 64-karakter baru secara acak (CSPRNG)</span>
                                    </label>
                                </td>
                            </tr>

                            <tr><th colspan="2" style="padding:14px 0 4px;border-bottom:1px solid #e2e8f0;color:#056e4f;font-size:13.5px;">Cloudflare Turnstile (Anti-Bot &amp; Perlindungan Login)</th></tr>
                            <?php if ($tsIsBroken) : ?>
                                <tr>
                                    <td colspan="2" style="padding:8px 0;">
                                        <div style="padding:10px 12px;border-radius:8px;background:#fffbeb;border:1px solid #f59e0b;color:#92400e;font-size:12.5px;">
                                            <strong>Perhatian:</strong> <?php echo esc_html((string) ($tsStatusNow['reason'] ?? 'Kunci Turnstile tersimpan tidak valid.')); ?>
                                            Halaman login saat ini otomatis memakai <strong>CAPTCHA offline bawaan</strong> agar admin tidak terkunci. Klik <strong>Simpan Pengaturan</strong> dengan kolom kosong (atau centang Nonaktifkan di bawah) untuk membersihkan data tidak valid.
                                        </div>
                                    </td>
                                </tr>
                            <?php elseif ($tsDisabledCt) : ?>
                                <tr>
                                    <td colspan="2" style="padding:8px 0;">
                                        <div style="padding:10px 12px;border-radius:8px;background:#eff6ff;border:1px solid #3b82f6;color:#1e40af;font-size:12.5px;">
                                            <strong>Mode Pemulihan Darurat Aktif:</strong> <code>PA_DISABLE_TURNSTILE</code> aktif di <code>wp-config.php</code>. Hapus konstanta tersebut setelah kunci Turnstile diperbaiki/dikosongkan.
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <tr>
                                <th>Turnstile Site Key <?php echo pa_sinova_info_tip('Site Key publik (0x4...) dari dashboard Cloudflare Turnstile. Kosongkan keduanya untuk memakai CAPTCHA offline bawaan. Pemulihan darurat: define("PA_DISABLE_TURNSTILE", true); di wp-config.php.', 'Info Turnstile'); ?></th>
                                <td>
                                    <input type="text" name="turnstile_site_key" class="regular-text" value="<?php echo esc_attr($curTsSite); ?>" placeholder="0x4AAAAAA... (kosongkan untuk CAPTCHA offline)" style="max-width:400px;" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore="true">
                                </td>
                            </tr>
                            <tr>
                                <th>Turnstile Secret Key <?php echo pa_sinova_info_tip('Secret Key (0x4...) dari dashboard Cloudflare Turnstile. Bila Site Key dan Secret Key valid diisi keduanya, Turnstile aktif di halaman login WordPress.', 'Info Secret Key'); ?></th>
                                <td>
                                    <input type="password" name="turnstile_secret_key" class="regular-text" value="" placeholder="<?php echo $curTsHasSec ? 'Secret Key valid tersimpan (kosongkan bila tidak diubah)' : '0x4AAAAAA...'; ?>" style="max-width:400px;" autocomplete="new-password" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore="true">
                                    <?php if ($tsIsValid || $curTsSiteRaw !== '' || $curTsSecRaw !== '') : ?>
                                        <br>
                                        <label style="margin-top:6px;display:inline-flex;align-items:center;gap:6px;font-size:12.5px;color:#b91c1c;">
                                            <input type="checkbox" name="turnstile_clear" value="1">
                                            <span>Kosongkan &amp; Nonaktifkan Cloudflare Turnstile (kembali ke CAPTCHA offline bawaan)</span>
                                        </label>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <tr><th colspan="2" style="padding:14px 0 4px;border-bottom:1px solid #e2e8f0;color:#056e4f;font-size:13.5px;">Penyamaran Alamat Login Admin (Custom Login Slug)</th></tr>
                            <tr>
                                <th>Slug URL Login Kustom <?php echo pa_sinova_info_tip('Menyamarkan jalur login wp-login.php ke slug unik (misal: pintu-masuk). Permintaan langsung ke wp-login.php dialihkan atau diblokir.', 'Info Login Kustom'); ?></th>
                                <td>
                                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                        <input type="text" name="custom_login_slug" class="regular-text" value="<?php echo esc_attr($curLogSlug); ?>" placeholder="Kosongkan untuk bawaan (wp-login.php)" style="max-width:300px;" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore="true">
                                        <span class="pa-set-badge">Aktif: <code style="background:none;padding:0;"><?php echo esc_html($effLoginUrl); ?></code></span>
                                    </div>
                                </td>
                            </tr>

                            <tr><th colspan="2" style="padding:14px 0 4px;border-bottom:1px solid #e2e8f0;color:#056e4f;font-size:13.5px;">Aksesibilitas Suara — Institutional Voice Reader Pro &amp; BYO API Key</th></tr>
                            <tr>
                                <th>ResponsiveVoice API Key (Opsional) <?php echo pa_sinova_info_tip('Boleh isi KODE API KEY saja (contoh: JPFQle2K) atau tempel URL/kode script lengkap dari ResponsiveVoice — sistem otomatis mengekstrak kuncinya saat disimpan. Secara bawaan, Pembaca Suara Pro sudah memakai Web Speech API gratis tanpa API Key. Domain responsivevoice.org hanya diizinkan pada CSP bila kolom ini diisi.', 'Info & Contoh ResponsiveVoice'); ?></th>
                                <td>
                                    <input type="text" name="responsivevoice_api_key" class="regular-text" value="<?php echo esc_attr($cfg['responsivevoice_api_key'] ?? ''); ?>" placeholder="Contoh: JPFQle2K (atau kosongkan untuk suara gratis bawaan)" style="max-width:440px;" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore="true">
                                </td>
                            </tr>
                        </table>

                        <p style="margin-top:18px;">
                            <button type="submit" class="button button-primary button-hero">Simpan Pengaturan</button>
                        </p>
                    </form>
                </div>
            </div>

        <?php else :
            $secLogs    = get_option('pa_starter_security_logs', array());
            if (!is_array($secLogs)) $secLogs = array();
            $tsStSec       = function_exists('pa_starter_turnstile_config_status') ? pa_starter_turnstile_config_status($cfg) : array('status' => 'off', 'reason' => '');
            $tsActive      = (($tsStSec['status'] ?? '') === 'active');
            $tsInvalidSec  = (($tsStSec['status'] ?? '') === 'invalid');
            $hiddenSlug    = pa_sinova_custom_login_slug();
            $curUid        = get_current_user_id();
            $mfaEnabled    = (string) get_user_meta($curUid, 'pa_totp_enabled', true) === '1';
            $mfaPending    = (string) get_user_meta($curUid, 'pa_totp_pending_secret', true);
            $mfaEnforced   = !empty($cfg['enforce_mfa']) && (string) $cfg['enforce_mfa'] === '1';
            $mfaUri        = ($mfaPending !== '' && function_exists('pa_starter_totp_provisioning_uri')) ? pa_starter_totp_provisioning_uri(wp_get_current_user(), $mfaPending) : '';
            $mfaQrSvg      = $mfaUri !== '' ? pa_sinova_totp_qr_svg($mfaUri) : '';
            $recHashes     = get_user_meta($curUid, 'pa_totp_recovery_hashes', true);
            $recRemaining  = is_array($recHashes) ? count($recHashes) : 0;
            $fim           = pa_starter_fim_status();
            $cspModeNow    = pa_starter_effective_csp_mode();
            $ghUpd         = current_user_can('manage_options') ? pa_sinova_github_check_update(false) : array();
            $aiBotPhpOn    = pa_starter_ai_bot_enabled();
            $aiBotHtOn     = pa_starter_htaccess_ai_bot_is_active();
            $phpCurVer     = PHP_VERSION;
            $phpTierClass  = version_compare($phpCurVer, '8.2.0', '>=') ? 'is-ok' : 'is-warn';
            $phpTierLabel  = version_compare($phpCurVer, '8.3.0', '>=')
                ? ('PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . ' (Optimal)')
                : (version_compare($phpCurVer, '8.2.0', '>=')
                    ? ('PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . ' (Didukung Baik)')
                    : ('PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . ' (Minimum)'));
        ?>
            <?php if (current_user_can('manage_options')) :
                $ghLogUrl = 'https://github.com/' . (defined('PA_SINOVA_GITHUB_REPO') ? (string) PA_SINOVA_GITHUB_REPO : 'kang-devlp/pa-wordpress-sinova-starter') . '/commits/main';
            ?>
            <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:16px 18px;margin-bottom:16px;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                    <div style="display:flex;align-items:center;flex-wrap:wrap;gap:10px;">
                        <h2 style="margin:0;color:#056e4f;font-size:16px;">Pembaruan Starter Kit</h2>
                        <?php if (!empty($ghUpd['has_update']) && !empty($ghUpd['latest'])) : ?>
                            <span class="pa-sec-pill is-warn"><?php echo esc_html(pa_sinova_format_version_label(PA_SINOVA_STARTER_VERSION)); ?> &rarr; <?php echo esc_html(pa_sinova_format_version_label((string) $ghUpd['latest'])); ?> tersedia</span>
                        <?php else : ?>
                            <span class="pa-sec-pill is-ok"><?php echo esc_html(pa_sinova_format_version_label(PA_SINOVA_STARTER_VERSION)); ?> · Terbaru</span>
                        <?php endif; ?>
                        <?php if (!empty($ghUpd['sig_status']['verified'])) : ?>
                            <span class="pa-sec-pill is-ok" title="Manifes GitHub diverifikasi dengan kunci publik Ed25519 PA SINOVA">&#10004; Ed25519 Valid</span>
                        <?php elseif (!empty($ghUpd['sig_status']) && empty($ghUpd['sig_status']['ok'])) : ?>
                            <span class="pa-sec-pill is-bad">&#9888; Tanda Tangan Rilis Tidak Valid</span>
                        <?php endif; ?>
                        <a href="<?php echo esc_url($ghLogUrl); ?>" target="_blank" rel="noopener noreferrer" style="font-size:12px;font-weight:700;color:#056e4f;text-decoration:none;">Detail di GitHub ↗</a>
                        <?php echo pa_sinova_info_tip(pa_sinova_community_credits_text(), 'Kontributor satker'); ?>
                        <?php if (!empty($ghUpd['error'])) : ?>
                            <span class="pa-sec-pill is-warn"><?php echo esc_html($ghUpd['error']); ?></span>
                        <?php endif; ?>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <form method="post" style="margin:0;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="check_github_update">
                            <button type="submit" class="button button-secondary">Cek Pembaruan</button>
                        </form>
                        <?php if (!empty($ghUpd['has_update']) && !empty($ghUpd['latest'])) : ?>
                            <form method="post" style="margin:0;" onsubmit="return confirm('Perbarui PA SINOVA ke v<?php echo esc_js((string) $ghUpd['latest']); ?>? Data satker tetap aman.');">
                                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                <input type="hidden" name="pa_sinova_action" value="apply_github_update">
                                <button type="submit" class="button button-primary">Update ke v<?php echo esc_html((string) $ghUpd['latest']); ?></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;margin-bottom:16px;">
                <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:16px 18px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:12px;">
                        <h2 style="margin:0;color:#056e4f;font-size:15.5px;">MFA TOTP (RFC 6238) <?php echo pa_sinova_info_tip('Verifikasi 6 digit via Google Authenticator/FreeOTP/Aegis tanpa pihak ketiga. Pemulihan darurat: define("PA_DISABLE_CUSTOM_MFA", true); di wp-config.php.', 'Info MFA'); ?></h2>
                        <span class="pa-sec-pill <?php echo $mfaEnabled ? 'is-ok' : 'is-warn'; ?>"><?php echo $mfaEnabled ? '● Aktif' : '● Belum Aktif'; ?></span>
                    </div>
                    <?php if (!empty($mfaRecoveryOnce)) : ?>
                        <div style="background:#fffbeb;border:1px solid #f59e0b;border-radius:8px;padding:10px 12px;margin-bottom:12px;">
                            <strong style="color:#92400e;font-size:12px;">Simpan 8 Kode Cadangan (Sekali Tampil):</strong>
                            <div style="display:grid;grid-template-columns:repeat(4,minmax(80px,1fr));gap:6px;margin-top:6px;font-family:monospace;font-size:12px;">
                                <?php foreach ($mfaRecoveryOnce as $rc) : ?>
                                    <code style="background:#fff;padding:3px 6px;border:1px solid #fcd34d;border-radius:4px;text-align:center;"><?php echo esc_html($rc); ?></code>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($mfaEnabled) : ?>
                        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                            <span style="font-size:12.5px;color:#334155;">Sisa kode cadangan: <strong><?php echo (int) $recRemaining; ?></strong></span>
                            <form method="post" style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;" onsubmit="return confirm('Nonaktifkan MFA TOTP untuk akun Anda?');">
                                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                <input type="hidden" name="pa_sinova_action" value="mfa_disable">
                                <input type="password" name="mfa_disable_password" autocomplete="current-password" placeholder="Kata sandi akun" required style="width:155px;padding:3px 8px;font-size:12px;">
                                <button type="submit" class="button button-small" style="color:#b91c1c;">Nonaktifkan MFA</button>
                            </form>
                        </div>
                    <?php elseif ($mfaPending !== '') : ?>
                        <div style="display:flex;flex-wrap:wrap;gap:14px;align-items:center;background:#f8fafc;border:1px solid #cbd5e1;border-radius:10px;padding:12px;">
                            <div><?php echo $mfaQrSvg; ?></div>
                            <div style="flex:1;min-width:180px;">
                                <code style="display:block;font-size:12.5px;padding:4px 8px;background:#fff;border:1px solid #cbd5e1;border-radius:6px;margin-bottom:8px;"><?php echo esc_html(trim(chunk_split($mfaPending, 4, ' '))); ?></code>
                                <form method="post" style="display:flex;gap:6px;align-items:center;">
                                    <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                    <input type="hidden" name="pa_sinova_action" value="mfa_activate">
                                    <input type="text" name="mfa_verify_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="6 digit OTP" required style="width:110px;font-weight:700;text-align:center;">
                                    <button type="submit" class="button button-primary button-small">Verifikasi</button>
                                </form>
                            </div>
                        </div>
                    <?php else : ?>
                        <form method="post">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="mfa_setup_start">
                            <button type="submit" class="button button-primary">Atur MFA TOTP (QR Lokal)</button>
                        </form>
                    <?php endif; ?>

                    <?php if (current_user_can('manage_options')) : ?>
                        <form method="post" style="margin-top:12px;padding-top:10px;border-top:1px solid #e2e8f0;display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="mfa_policy">
                            <label style="font-size:12.5px;"><input type="checkbox" name="enforce_mfa" value="1" <?php checked($mfaEnforced); ?>> Wajibkan pengingat MFA</label>
                            <button type="submit" class="button button-small">Simpan</button>
                        </form>
                    <?php endif; ?>
                </div>

                <?php if (current_user_can('manage_options')) : ?>
                <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #C9A227;border-radius:10px;padding:16px 18px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:12px;">
                        <h2 style="margin:0;color:#056e4f;font-size:15.5px;">URL Login Kustom <?php echo pa_sinova_info_tip('Pindahkan alamat masuk admin dari /wp-login.php dan blokir akses anonim dengan 404. Pemulihan darurat: define("PA_DISABLE_CUSTOM_LOGIN", true); di wp-config.php.', 'Info URL login kustom'); ?></h2>
                        <span class="pa-sec-pill <?php echo $hiddenSlug !== '' ? 'is-ok' : ''; ?>"><?php echo $hiddenSlug !== '' ? ('/' . esc_html($hiddenSlug) . '/') : 'Standar'; ?></span>
                    </div>
                    <form method="post" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="save_login_hide">
                        <input type="text" name="custom_login_slug" value="<?php echo esc_attr($cfg['custom_login_slug'] ?? ''); ?>" placeholder="slug-masuk-pa (kosongkan = standar)" style="flex:1;min-width:180px;">
                        <button type="submit" class="button button-primary">Simpan Slug</button>
                    </form>
                    <div style="margin-top:8px;font-size:12px;color:#475569;">
                        <?php echo $hiddenSlug !== '' ? ('Alamat login aktif: <code>' . esc_html(trailingslashit(home_url('/' . $hiddenSlug))) . '</code>') : ('Aktif: <code>' . esc_html(site_url('wp-login.php')) . '</code>'); ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <?php if (current_user_can('manage_options')) : ?>
            <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #dc2626;border-radius:10px;padding:16px 18px;margin-bottom:16px;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                    <h2 style="margin:0;color:#056e4f;font-size:15.5px;">
                        Proteksi Anti-AI Crawler Bot (Cegah CPU 100% &amp; Entry Processes Penuh)
                        <?php echo pa_sinova_info_tip('Memblokir bot scraper AI & SEO agresif (Bytespider, GPTBot, ClaudeBot, CCBot, Amazonbot, AhrefsBot, SemrushBot, dll.) serta membatasi flooding /?s= (20x/menit). Googlebot, Bingbot, Lighthouse/PageSpeed, JuruWebsite, WhatsApp & Telegram tetap DI-WHITELIST.', 'Info Anti-AI Crawler Bot'); ?>
                    </h2>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <span class="pa-sec-pill <?php echo $aiBotPhpOn ? 'is-ok' : 'is-warn'; ?>">Early PHP &amp; robots.txt: <?php echo $aiBotPhpOn ? 'Aktif' : 'Nonaktif'; ?></span>
                        <span class="pa-sec-pill <?php echo $aiBotHtOn ? 'is-ok' : 'is-warn'; ?>">.htaccess Server: <?php echo $aiBotHtOn ? 'Terpasang' : 'Belum Dipasang'; ?></span>
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px;align-items:center;">
                    <form method="post" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px;margin:0;">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="toggle_ai_bot_php">
                        <label style="font-size:12.5px;font-weight:700;color:#0f172a;display:inline-flex;align-items:center;gap:6px;cursor:pointer;">
                            <input type="checkbox" name="block_ai_bots" value="1" <?php checked($aiBotPhpOn); ?>>
                            Blokir Bot AI di Early PHP &amp; <code>robots.txt</code>
                        </label>
                        <button type="submit" class="button button-secondary button-small">Simpan</button>
                    </form>
                    <form method="post" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px;margin:0;">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="toggle_ai_bot_htaccess">
                        <input type="hidden" name="ht_enable" value="<?php echo $aiBotHtOn ? '0' : '1'; ?>">
                        <span style="font-size:12.5px;font-weight:700;color:#0f172a;display:inline-flex;align-items:center;gap:6px;">
                            Blokir Level Apache/LiteSpeed
                            <?php echo pa_sinova_info_tip('Sangat disarankan di shared hosting: menolak AI bot langsung di .htaccess sebelum PHP & MySQL dijalankan sehingga CPU & Entry Processes tidak melonjak.', 'Info .htaccess Anti-Bot'); ?>
                        </span>
                        <button type="submit" class="button <?php echo $aiBotHtOn ? 'button-secondary' : 'button-primary'; ?> button-small">
                            <?php echo $aiBotHtOn ? 'Lepas Aturan .htaccess' : 'Pasang Aturan .htaccess (1-Klik)'; ?>
                        </button>
                    </form>
                </div>
            </div>

            <?php
            $telOn   = function_exists('pa_sinova_telemetry_is_enabled') && pa_sinova_telemetry_is_enabled();
            $telLast = get_option('pa_sinova_telemetry_last_ping', array());
            ?>
            <div id="pa-telemetry-security-card" style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #C9A227;border-radius:10px;padding:16px 18px;margin-bottom:16px;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
                    <h2 style="margin:0;color:#056e4f;font-size:15.5px;">
                        Direktori Komunitas PA SINOVA (Opt-In Sukarela)
                        <?php echo pa_sinova_info_tip('Bersifat 100% sukarela (default nonaktif). Hanya mengirim 4 info publik tiap 7 hari: nama satker, domain situs, versi PA SINOVA, dan versi PHP/WP ke Cloudflare Workers resmi proyek ini. Tidak menyimpan IP, password, data perkara, ataupun akses balik.', 'Info Direktori Komunitas'); ?>
                    </h2>
                    <span class="pa-sec-pill <?php echo $telOn ? 'is-ok' : ''; ?>"><?php echo $telOn ? '✔ Terdaftar Aktif' : 'Nonaktif (Privat)'; ?></span>
                </div>
                <div style="font-size:12.5px;color:#475569;margin-bottom:12px;">
                    Data yang dikirim jika aktif: <code>Nama Satker</code>, <code>Domain Situs</code>, <code>Versi PA SINOVA</code>, <code>Versi PHP &amp; WP</code> (host <code>localhost</code> otomatis dilewati).
                    <?php if ($telOn && is_array($telLast) && !empty($telLast['at'])) : ?>
                        <?php $telLastOk = !isset($telLast['ok']) || !empty($telLast['ok']); ?>
                        <div style="margin-top:4px;color:<?php echo $telLastOk ? '#047857' : '#b45309'; ?>;">
                            Sinkronisasi terakhir: <strong><?php echo esc_html((string) $telLast['at']); ?></strong> (v<?php echo esc_html((string) ($telLast['version'] ?? PA_SINOVA_STARTER_VERSION)); ?>) &mdash; <?php echo $telLastOk ? 'Terkirim' : 'Belum terkirim'; ?>
                        </div>
                        <?php if (!$telLastOk) : ?>
                            <div style="margin-top:6px;padding:7px 10px;border-radius:7px;background:#fffbeb;border:1px solid #fcd34d;color:#78350f;font-size:12px;">
                                &#9888; Sinkronisasi terakhir belum terkirim &mdash; klik <strong>Sinkronkan Status Sekarang</strong> atau pastikan server hosting tidak memblokir koneksi keluar ke <code>*.workers.dev</code>.
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                    <?php if (!$telOn) : ?>
                        <form method="post" style="margin:0;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="telemetry_opt_in_enable">
                            <input type="hidden" name="return_tab" value="security">
                            <button type="submit" class="button button-primary button-small">✅ Setuju &amp; Daftarkan Satker</button>
                        </form>
                    <?php else : ?>
                        <form method="post" style="margin:0;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="telemetry_ping_now">
                            <button type="submit" class="button button-secondary button-small">🔄 Sinkronkan Status Sekarang</button>
                        </form>
                        <form method="post" style="margin:0;" onsubmit="return confirm('Batalkan pendaftaran &amp; hapus entri satker ini dari Direktori Komunitas PA SINOVA?');">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="telemetry_opt_in_disable">
                            <input type="hidden" name="return_tab" value="security">
                            <button type="submit" class="button button-small" style="color:#b91c1c;border-color:#fca5a5;">🔕 Batalkan &amp; Hapus dari Direktori (Opt-Out)</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:16px 18px;margin-bottom:16px;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                    <h2 style="margin:0;color:#056e4f;font-size:15.5px;">Ringkasan Proteksi &amp; Peran Operator <?php echo pa_sinova_info_tip('Sorot atau klik ikon (i) di tiap lencana untuk melihat detail teknis modul proteksi.', 'Info proteksi'); ?></h2>
                    <span style="font-size:12px;color:#475569;">Peran Operator: <code>pa_kepaniteraan</code> · <code>pa_kesekretariatan</code> · <code>pa_humas</code></span>
                </div>
                <div class="pa-sec-pill-grid">
                    <span class="pa-sec-pill <?php echo esc_attr($phpTierClass); ?>"><?php echo esc_html($phpTierLabel); ?> <?php echo pa_sinova_info_tip('PA SINOVA ' . pa_sinova_format_version_label(PA_SINOVA_STARTER_VERSION) . ' mendukung minimum PHP 8.1 dan telah diuji kompatibel penuh hingga PHP 8.4 (disarankan PHP 8.3/8.4 untuk performa terbaik).', 'Info Versi PHP'); ?></span>
                    <span class="pa-sec-pill <?php echo ($aiBotPhpOn || $aiBotHtOn) ? 'is-ok' : 'is-warn'; ?>">Anti-AI Crawler Bot <?php echo pa_sinova_info_tip('Memblokir crawler scraper agresif (.htaccess + Early PHP + robots.txt + rate limit /?s=) sambil menjaga whitelist Googlebot, Bingbot, Lighthouse, & JuruWebsite.', 'Info Anti-AI Bot'); ?></span>
                    <span class="pa-sec-pill <?php echo $cspModeNow === 'strict' ? 'is-ok' : ''; ?>">CSP: <?php echo esc_html(strtoupper($cspModeNow)); ?> <?php echo pa_sinova_info_tip('Content Security Policy, Trusted Types, COOP/CORP, XFO, XCTO, HSTS — aktif juga di Early Cache.'); ?></span>
                    <span class="pa-sec-pill is-ok">WAF &amp; Anti-Judol <?php echo pa_sinova_info_tip('Pemblokiran pola webshell, SQLi/XSS, dan kata kunci judi online di URI maupun konten database.'); ?></span>
                    <span class="pa-sec-pill is-ok">Rate Limit &amp; Brute-Force <?php echo pa_sinova_info_tip('Blokir 15 menit setelah 5x login gagal, rate limiter REST pencarian & kunjungan, serta XML-RPC/user enumeration nonaktif.'); ?></span>
                    <span class="pa-sec-pill <?php echo $tsInvalidSec ? 'is-warn' : 'is-ok'; ?>"><?php echo $tsActive ? 'Turnstile + Honeypot' : ($tsInvalidSec ? 'CAPTCHA HMAC (Turnstile tidak valid diabaikan)' : 'CAPTCHA HMAC + Honeypot'); ?> <?php echo pa_sinova_info_tip('Pelindung formulir login & akses anti-bot otomatis. Pemulihan darurat Turnstile: define("PA_DISABLE_TURNSTILE", true); di wp-config.php.'); ?></span>
                    <span class="pa-sec-pill <?php echo is_file(WP_CONTENT_DIR . '/uploads/sinova-docs/.htaccess') ? 'is-ok' : 'is-warn'; ?>">Kunci PDF .htaccess <?php echo pa_sinova_info_tip('Menonaktifkan eksekusi PHP & directory listing di folder sinova-docs serta validasi MIME PDF.'); ?></span>
                    <span class="pa-sec-pill is-ok">RFC 9116 security.txt <?php echo pa_sinova_info_tip('Tersedia di /.well-known/security.txt; DISALLOW_FILE_EDIT aktif; batas sesi diam 60 menit; password min. 10 karakter.'); ?></span>
                </div>
            </div>

            <details class="pa-adm-fold" <?php echo empty($fim['ok']) ? 'open' : ''; ?>>
                <summary>
                    <span>File Integrity Monitor (FIM SHA-256) <?php echo pa_sinova_info_tip('Memantau perubahan tak terduga pada seluruh berkas inti & .htaccess. Perbarui baseline setelah update manual.', 'Info FIM'); ?></span>
                    <span class="pa-sec-pill <?php echo $fim['ok'] ? 'is-ok' : 'is-warn'; ?>"><?php echo $fim['ok'] ? '✔ Bersih' : '⚠ Ada Perubahan'; ?> · <?php echo esc_html($fim['baseline_at']); ?></span>
                </summary>
                <div class="pa-adm-fold-body">
                    <?php if (current_user_can('manage_options')) : ?>
                        <form method="post" style="margin-bottom:10px;" onsubmit="return confirm('Perbarui baseline SHA-256 sesuai isi berkas saat ini?');">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="fim_reset_baseline">
                            <button type="submit" class="button button-secondary button-small">Perbarui Baseline SHA-256</button>
                        </form>
                    <?php endif; ?>
                    <table class="widefat striped">
                        <thead><tr><th>Berkas Terpantau</th><th>Hash SHA-256</th><th style="width:120px;">Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($fim['current'] as $fKey => $fHash) :
                                $isDirty = in_array($fKey, $fim['changed'], true) || in_array($fKey . ' (baru)', $fim['changed'], true);
                            ?>
                                <tr>
                                    <td><code><?php echo esc_html($fKey); ?></code></td>
                                    <td><code style="font-size:11px;"><?php echo esc_html(substr($fHash, 0, 32) . '...'); ?></code></td>
                                    <td><strong style="color:<?php echo $isDirty ? '#b91c1c' : '#15803d'; ?>;"><?php echo $isDirty ? 'Berubah' : 'Terverifikasi'; ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>

            <details class="pa-adm-fold" <?php echo !empty($secLogs) ? '' : ''; ?>>
                <summary>
                    <span>Log Kejadian Keamanan</span>
                    <span class="pa-sec-pill"><?php echo esc_html((string) count($secLogs)); ?> catatan</span>
                </summary>
                <div class="pa-adm-fold-body">
                    <table class="widefat striped">
                        <thead><tr><th>Waktu (UTC)</th><th>Jenis Kejadian</th><th>Keterangan</th><th>Hash IP</th></tr></thead>
                        <tbody>
                            <?php if (empty($secLogs)) : ?>
                                <tr><td colspan="4">Belum ada percobaan mencurigakan yang tercatat.</td></tr>
                            <?php else : foreach ($secLogs as $lg) : ?>
                                <tr>
                                    <td><?php echo esc_html($lg['at'] ?? '-'); ?></td>
                                    <td><code><?php echo esc_html($lg['event'] ?? '-'); ?></code></td>
                                    <td><?php echo esc_html($lg['detail'] ?? '-'); ?></td>
                                    <td><code><?php echo esc_html($lg['ip_hash'] ?? '-'); ?></code></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </details>

            <?php
            $siteHostNow = strtolower((string) parse_url(home_url('/'), PHP_URL_HOST));
            $siteHostNow = (string) preg_replace('/:\d+$/', '', $siteHostNow);
            $isGoId      = ($siteHostNow !== '' && substr($siteHostNow, -6) === '.go.id');
            $isLocalHost = function_exists('pa_sinova_telemetry_is_local_host')
                ? pa_sinova_telemetry_is_local_host($siteHostNow)
                : in_array($siteHostNow, array('localhost', '127.0.0.1', '::1'), true);
            $isHttpsNow  = function_exists('pa_starter_is_https_request') ? pa_starter_is_https_request() : is_ssl();
            $ghRepoBase  = 'https://github.com/' . (defined('PA_SINOVA_GITHUB_REPO') ? (string) PA_SINOVA_GITHUB_REPO : 'kang-devlp/pa-wordpress-sinova-starter');
            if ($isGoId) {
                $vPillClass = 'is-verified';
                $vPillText  = '✓ Domain Resmi Pemerintah (.go.id)';
            } elseif ($isLocalHost) {
                $vPillClass = 'is-local';
                $vPillText  = '○ Lingkungan Pengujian Lokal';
            } else {
                $vPillClass = 'is-notice';
                $vPillText  = '△ Domain Non-.go.id (Pastikan untuk Satker Resmi)';
            }
            ?>
            <section id="pa-governance-charter" class="pa-charter-card" aria-labelledby="pa-charter-heading">
                <div class="pa-charter-head">
                    <div>
                        <span class="pa-charter-kicker">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#8a6d14" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v18"/><path d="M5 7h14"/><path d="M3 14l2-7 2 7a2.5 2.5 0 0 1-4 0z"/><path d="M17 14l2-7 2 7a2.5 2.5 0 0 1-4 0z"/><path d="M8 21h8"/></svg>
                            Piagam Tata Kelola &middot; Lisensi MIT &middot; Integritas Portal
                        </span>
                        <h2 id="pa-charter-heading" class="pa-charter-title">Piagam Tata Kelola, Lisensi Gratis &amp; Anti-Penyalahgunaan</h2>
                        <div class="pa-charter-rule" aria-hidden="true"></div>
                    </div>
                    <span class="pa-sec-pill">Gratis &amp; Terbuka (MIT)</span>
                </div>

                <div class="pa-charter-grid">
                    <ol class="pa-charter-list">
                        <li>
                            <span class="pa-charter-num">01</span>
                            <div>
                                <span class="pa-charter-item-title">Gratis &amp; Perangkat Lunak Terbuka (Lisensi MIT)</span>
                                <span class="pa-charter-item-desc">Starter Kit PA SINOVA didistribusikan secara gratis tanpa biaya lisensi atau langganan bagi satuan kerja peradilan. Penggunaan, modifikasi, dan kontribusi tetap wajib mencantumkan pemberitahuan hak cipta dan ketentuan Lisensi MIT.</span>
                            </div>
                        </li>
                        <li>
                            <span class="pa-charter-num">02</span>
                            <div>
                                <span class="pa-charter-item-title">Larangan Keras Phishing, Penipuan &amp; Eksploitasi Komersial Ilegal</span>
                                <span class="pa-charter-item-desc">Dilarang menyalahgunakan kode, antarmuka, logo, atau nama Pengadilan Agama untuk situs tiruan (<em>phishing</em>), penipuan informasi perkara/biaya, penyebaran malware, muatan judi daring, atau pungutan ilegal atas nama instansi maupun pengembang. Pelanggaran tunduk pada hukum yang berlaku (UU ITE &amp; KUHP) serta pencabutan otoritas akses/domain.</span>
                            </div>
                        </li>
                        <li>
                            <span class="pa-charter-num">03</span>
                            <div>
                                <span class="pa-charter-item-title">Keaslian Domain Resmi (.go.id) &amp; Eskalasi Insiden</span>
                                <span class="pa-charter-item-desc">Portal publik resmi Pengadilan Agama beroperasi pada domain pemerintah terverifikasi <strong>.go.id</strong>. Jika menemukan domain tiruan atau indikasi penyalahgunaan, segera laporkan ke Admin TI Satker, <strong>Gov-CSIRT / BSSN</strong>, <strong>PANDI / Registrar Domain</strong>, <strong>Komdigi (aduankonten.id)</strong>, serta <strong>Google Safe Browsing</strong>.</span>
                            </div>
                        </li>
                    </ol>

                    <aside class="pa-charter-verify" aria-label="Verifikasi Keaslian Instansi &amp; Dokumentasi Resmi">
                        <span class="pa-charter-verify-lbl">Verifikasi Keaslian Domain Aktif</span>
                        <div class="pa-charter-host"><?php echo esc_html($siteHostNow !== '' ? $siteHostNow : '-'); ?></div>
                        <span class="pa-charter-vpill <?php echo esc_attr($vPillClass); ?>"><?php echo esc_html($vPillText); ?></span>
                        <div class="pa-charter-meta">
                            Protokol: <strong><?php echo $isHttpsNow ? 'HTTPS Terenkripsi' : 'HTTP (Segera Aktifkan SSL/TLS)'; ?></strong><br>
                            Kontak Keamanan: <a href="<?php echo esc_url(home_url('/.well-known/security.txt')); ?>" target="_blank" rel="noopener noreferrer">/.well-known/security.txt</a> (RFC 9116)
                        </div>
                        <div class="pa-charter-links">
                            <a href="<?php echo esc_url($ghRepoBase . '/blob/main/docs/PANDUAN-KEAMANAN-WEB-CSP-API.md'); ?>" target="_blank" rel="noopener noreferrer"><span>Panduan Resmi CSP, API &amp; Turnstile</span><span>&#8599;</span></a>
                            <a href="<?php echo esc_url($ghRepoBase . '/blob/main/docs/PANDUAN-ADMIN-PA-SINOVA.pdf'); ?>" target="_blank" rel="noopener noreferrer"><span>Buku Panduan Admin Satker (PDF)</span><span>&#8599;</span></a>
                            <a href="<?php echo esc_url($ghRepoBase . '/blob/main/docs/PANDUAN-ADMIN-PA-SINOVA.md'); ?>" target="_blank" rel="noopener noreferrer"><span>Naskah Panduan Admin (Markdown)</span><span>&#8599;</span></a>
                            <a href="<?php echo esc_url($ghRepoBase . '/blob/main/LICENSE'); ?>" target="_blank" rel="noopener noreferrer"><span>Naskah Lengkap Lisensi MIT</span><span>&#8599;</span></a>
                        </div>
                    </aside>
                </div>
            </section>
        <?php endif; ?>

        <?php
        $colophonVer = defined('PA_SINOVA_STARTER_VERSION') ? (string) PA_SINOVA_STARTER_VERSION : '3.0';
        $colophonLbl = function_exists('pa_sinova_format_version_label') ? pa_sinova_format_version_label($colophonVer) : ('v' . $colophonVer);
        $colophonGh  = 'https://github.com/' . (defined('PA_SINOVA_GITHUB_REPO') ? (string) PA_SINOVA_GITHUB_REPO : 'kang-devlp/pa-wordpress-sinova-starter');
        ?>
        <footer class="pa-adm-colophon" aria-label="Kolofon Tata Kelola PA SINOVA">
            <span>PA SINOVA <?php echo esc_html($colophonLbl); ?> &middot; Perangkat lunak terbuka gratis berlisensi MIT untuk Peradilan Agama &middot; Portal resmi menggunakan domain <strong>.go.id</strong></span>
            <span class="pa-adm-colophon-links">
                <a href="<?php echo esc_url(admin_url('admin.php?page=pa-sinova-starter&tab=security#pa-governance-charter')); ?>">Piagam &amp; Anti-Phishing</a>
                <span aria-hidden="true">&middot;</span>
                <a href="<?php echo esc_url($colophonGh . '/blob/main/docs/PANDUAN-KEAMANAN-WEB-CSP-API.md'); ?>" target="_blank" rel="noopener noreferrer">Panduan CSP &amp; API &#8599;</a>
                <span aria-hidden="true">&middot;</span>
                <a href="<?php echo esc_url($colophonGh . '/blob/main/docs/PANDUAN-ADMIN-PA-SINOVA.pdf'); ?>" target="_blank" rel="noopener noreferrer">Panduan Admin (PDF) &#8599;</a>
                <span aria-hidden="true">&middot;</span>
                <a href="<?php echo esc_url($colophonGh); ?>" target="_blank" rel="noopener noreferrer">GitHub &#8599;</a>
            </span>
        </footer>
        </main>
    </div>
    <div id="pa-adm-tip-pop" role="tooltip" hidden></div>
    <input type="file" id="pa-quick-upload-input" accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml,image/x-icon,.ico" hidden>
    <script>
        (function(){
            var pop = document.getElementById('pa-adm-tip-pop');
            var activeBtn = null;
            var pinned = false;
            function hidePop(){
                if (!pop) return;
                pop.hidden = true;
                if (activeBtn) activeBtn.setAttribute('aria-expanded', 'false');
                activeBtn = null;
                pinned = false;
            }
            function showPop(btn, isPin){
                if (!pop || !btn) return;
                var msg = btn.getAttribute('data-pa-info') || '';
                if (!msg) return;
                if (activeBtn && activeBtn !== btn) activeBtn.setAttribute('aria-expanded', 'false');
                activeBtn = btn;
                pinned = !!isPin;
                pop.textContent = msg;
                pop.hidden = false;
                btn.setAttribute('aria-expanded', 'true');
                var r = btn.getBoundingClientRect();
                var pw = pop.offsetWidth || 280;
                var ph = pop.offsetHeight || 60;
                var left = Math.min(window.innerWidth - pw - 12, Math.max(12, r.left + (r.width / 2) - (pw / 2)));
                var top = r.top - ph - 8;
                if (top < 12) top = r.bottom + 8;
                pop.style.left = Math.round(left) + 'px';
                pop.style.top = Math.round(top) + 'px';
            }
            document.addEventListener('click', function(e){
                var btn = e.target.closest ? e.target.closest('.pa-info-btn') : null;
                if (btn) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (activeBtn === btn && pinned) hidePop();
                    else showPop(btn, true);
                    return;
                }
                if (pop && !pop.contains(e.target)) hidePop();
            });
            document.addEventListener('mouseover', function(e){
                var btn = e.target.closest ? e.target.closest('.pa-info-btn') : null;
                if (btn && !pinned) showPop(btn, false);
            });
            document.addEventListener('mouseout', function(e){
                var btn = e.target.closest ? e.target.closest('.pa-info-btn') : null;
                if (btn && !pinned && (!e.relatedTarget || (pop && !pop.contains(e.relatedTarget)))) hidePop();
            });
            if (pop) {
                pop.addEventListener('mouseleave', function(e){
                    if (!pinned && (!e.relatedTarget || e.relatedTarget !== activeBtn)) hidePop();
                });
            }
            document.addEventListener('focusin', function(e){
                var btn = e.target.closest ? e.target.closest('.pa-info-btn') : null;
                if (btn) showPop(btn, false);
            });
            document.addEventListener('focusout', function(e){
                if (!pinned && e.target.classList && e.target.classList.contains('pa-info-btn')) hidePop();
            });
            document.addEventListener('keydown', function(e){
                if (e.key === 'Escape' && pop && !pop.hidden) hidePop();
            });

            var verWrap = document.getElementById('pa-ver-wrap');
            var verBtn  = document.getElementById('pa-ver-toggle');
            var verPop  = document.getElementById('pa-ver-popover');
            var verCls  = document.getElementById('pa-ver-close');
            function setVerPopOpen(open){
                if (verPop) verPop.hidden = !open;
                if (verBtn) verBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (verWrap) verWrap.classList.toggle('is-pop-open', !!open);
            }
            if (verBtn && verPop) {
                verBtn.addEventListener('click', function(e){
                    e.stopPropagation();
                    setVerPopOpen(verPop.hidden);
                });
                if (verCls) {
                    verCls.addEventListener('click', function(){
                        setVerPopOpen(false);
                    });
                }
                document.addEventListener('click', function(e){
                    if (!verPop.hidden && !verPop.contains(e.target) && !verBtn.contains(e.target)) {
                        setVerPopOpen(false);
                    }
                });
                document.addEventListener('keydown', function(e){
                    if (e.key === 'Escape') {
                        if (!verPop.hidden) setVerPopOpen(false);
                        if (verWrap && document.activeElement && verWrap.contains(document.activeElement) && document.activeElement.blur) {
                            document.activeElement.blur();
                        }
                    }
                });
            } else if (verWrap) {
                document.addEventListener('keydown', function(e){
                    if (e.key === 'Escape' && document.activeElement && verWrap.contains(document.activeElement) && document.activeElement.blur) {
                        document.activeElement.blur();
                    }
                });
            }

            var paMediaFrames = {};
            var paMediaSelectCb = null;
            var paMediaLibType  = 'image';
            window.paOpenMediaPicker = function(onSelect, libraryType){
                if (!window.wp || !wp.media) {
                    alert('Pengelola Media WordPress belum siap. Muat ulang halaman.');
                    return;
                }
                var key = (libraryType === 'application/pdf') ? 'application/pdf' : 'image';
                paMediaSelectCb = (typeof onSelect === 'function') ? onSelect : null;
                paMediaLibType  = key;
                if (!paMediaFrames[key]) {
                    var opts = {
                        title: key === 'application/pdf' ? 'Pilih atau Unggah PDF' : 'Pilih atau Unggah Gambar',
                        button: { text: key === 'application/pdf' ? 'Gunakan PDF Ini' : 'Gunakan Gambar Ini' },
                        library: { type: key },
                        multiple: false
                    };
                    var fr = wp.media(opts);
                    fr.on('select', function(){
                        var item = fr.state().get('selection').first();
                        if (!item) return;
                        var att = item.toJSON();
                        if (paMediaLibType === 'application/pdf' && att.mime !== 'application/pdf') {
                            alert('Pilih berkas PDF.');
                            return;
                        }
                        if (att && att.url && typeof paMediaSelectCb === 'function') {
                            paMediaSelectCb(att.url);
                        }
                    });
                    fr.on('open', function(){
                        try {
                            var up = fr.uploader && fr.uploader.uploader && fr.uploader.uploader.uploader;
                            if (up && typeof up.setOption === 'function') {
                                var fOpts = up.getOption ? (up.getOption('filters') || {}) : {};
                                fOpts.mime_types = (key === 'application/pdf')
                                    ? [{ title: 'Dokumen PDF', extensions: 'pdf' }]
                                    : [{ title: 'Gambar (PNG, JPG, WebP, SVG, ICO)', extensions: 'png,jpg,jpeg,webp,gif,svg,ico' }];
                                up.setOption('filters', fOpts);
                            }
                        } catch (e) {}
                    });
                    paMediaFrames[key] = fr;
                }
                paMediaFrames[key].open();
            };
            document.addEventListener('click', function(e){
                var btn = e.target.closest ? e.target.closest('.pa-media-pick-btn') : null;
                if (!btn) return;
                e.preventDefault();
                var tid = btn.getAttribute('data-target');
                var pid = btn.getAttribute('data-preview');
                window.paOpenMediaPicker(function(url){
                    var inp = tid ? document.getElementById(tid) : null;
                    if (inp) {
                        inp.value = url;
                        inp.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                    var prv = pid ? document.getElementById(pid) : null;
                    if (prv) prv.src = url;
                }, btn.getAttribute('data-library-type'));
            });
            var paQuickInput = document.getElementById('pa-quick-upload-input');
            var paQuickCfg   = {
                url: <?php echo wp_json_encode(admin_url('async-upload.php')) ?: '""'; ?>,
                nonce: <?php echo wp_json_encode(wp_create_nonce('media-form')) ?: '""'; ?>
            };
            var paQuickActiveBtn = null;
            if (paQuickInput && paQuickCfg.url) {
                document.addEventListener('click', function(e){
                    var btn = e.target.closest ? e.target.closest('.pa-quick-upload-btn') : null;
                    if (!btn) return;
                    e.preventDefault();
                    paQuickActiveBtn = btn;
                    paQuickInput.value = '';
                    paQuickInput.click();
                });
                paQuickInput.addEventListener('change', function(){
                    var file = paQuickInput.files && paQuickInput.files[0];
                    var btn  = paQuickActiveBtn;
                    if (!file || !btn) return;
                    var origTxt = btn.textContent;
                    btn.disabled = true;
                    btn.textContent = 'Mengunggah...';
                    var fd = new FormData();
                    fd.append('async-upload', file, file.name);
                    fd.append('name', file.name);
                    fd.append('action', 'upload-attachment');
                    fd.append('_wpnonce', paQuickCfg.nonce);
                    fetch(paQuickCfg.url, { method: 'POST', credentials: 'same-origin', body: fd })
                        .then(function(r){ return r.json(); })
                        .then(function(res){
                            if (res && res.success && res.data && res.data.url) {
                                var tid = btn.getAttribute('data-target');
                                var pid = btn.getAttribute('data-preview');
                                var inp = tid ? document.getElementById(tid) : null;
                                if (inp) {
                                    inp.value = res.data.url;
                                    inp.dispatchEvent(new Event('input', { bubbles: true }));
                                }
                                var prv = pid ? document.getElementById(pid) : null;
                                if (prv) prv.src = res.data.url;
                            } else {
                                var msg = (res && res.data && res.data.message) ? res.data.message : 'Gagal mengunggah gambar. Pastikan format PNG/JPG/WebP/ICO diizinkan.';
                                alert(msg);
                            }
                        })
                        .catch(function(){
                            alert('Gagal menghubungi server saat mengunggah gambar. Coba lagi atau gunakan menu Media WordPress.');
                        })
                        .finally(function(){
                            btn.disabled = false;
                            btn.textContent = origTxt;
                            paQuickInput.value = '';
                        });
                });
            }
            [
                { inp: 'pa-set-logo-url', prv: 'pa-set-logo-preview' },
                { inp: 'pa-set-favicon-url', prv: 'pa-set-favicon-preview' },
                { inp: 'pa-set-aco-logo', prv: 'pa-set-aco-preview' },
                { inp: 'pa-set-hero-photo', prv: 'pa-set-hero-preview' },
                { inp: 'pa-set-leader-photo', prv: 'pa-set-leader-preview' }
            ].forEach(function(pair){
                var el = document.getElementById(pair.inp);
                var pv = document.getElementById(pair.prv);
                if (el && pv) {
                    el.addEventListener('input', function(){
                        var v = (el.value || '').trim();
                        if (/^(\/(?!\/)|https?:\/\/)/i.test(v)) pv.src = v;
                    });
                }
            });

            // Hybrid Admin Nav: Collapsible Sidebar + Top Navbar Switcher + Group Dropdowns
            var admShell = document.getElementById('pa-adm-shell');
            var colBtn   = document.getElementById('pa-nav-collapse-btn');
            var posBtn   = document.getElementById('pa-nav-pos-btn');
            var tDrops   = admShell ? Array.prototype.slice.call(admShell.querySelectorAll('.pa-tnav-drop')) : [];

            function closeTopDrops(exceptDrop) {
                tDrops.forEach(function(dr){
                    if (dr === exceptDrop) return;
                    var b = dr.querySelector('.pa-tnav-btn');
                    var m = dr.querySelector('.pa-tnav-menu');
                    if (b) b.setAttribute('aria-expanded', 'false');
                    if (m) m.hidden = true;
                });
            }
            function syncNavControls() {
                if (!admShell) return;
                var isTop = admShell.classList.contains('is-nav-top');
                var isCol = !isTop && admShell.classList.contains('is-side-collapsed');
                if (colBtn) {
                    colBtn.setAttribute('aria-pressed', isCol ? 'true' : 'false');
                    colBtn.setAttribute('title', isCol ? 'Bentangkan menu samping' : 'Lipat menu samping');
                    var cIco = colBtn.querySelector('.pa-adm-ctrl-ico');
                    var cLbl = colBtn.querySelector('.pa-adm-ctrl-lbl');
                    if (cIco) cIco.textContent = isCol ? '▶' : '◀';
                    if (cLbl) cLbl.textContent = isCol ? 'Buka' : 'Lipat';
                }
                if (posBtn) {
                    posBtn.setAttribute('aria-pressed', isTop ? 'true' : 'false');
                    posBtn.setAttribute('title', isTop ? 'Kembalikan menu ke samping' : 'Pindahkan menu ke atas agar area konten lebih lebar');
                    var pIco = posBtn.querySelector('.pa-adm-ctrl-ico');
                    var pLbl = posBtn.querySelector('.pa-adm-ctrl-lbl');
                    if (pIco) pIco.textContent = isTop ? '⬅' : '⬆';
                    if (pLbl) pLbl.textContent = isTop ? 'Ke Samping' : 'Ke Atas';
                }
                if (!isTop) closeTopDrops(null);
            }
            if (colBtn && admShell) {
                colBtn.addEventListener('click', function(){
                    admShell.classList.remove('is-nav-top');
                    var col = admShell.classList.toggle('is-side-collapsed');
                    try {
                        localStorage.setItem('pa_sinova_nav_pos', 'side');
                        localStorage.setItem('pa_sinova_nav_collapsed', col ? '1' : '0');
                    } catch (e) {}
                    syncNavControls();
                });
            }
            if (posBtn && admShell) {
                posBtn.addEventListener('click', function(){
                    var toTop = admShell.classList.toggle('is-nav-top');
                    if (toTop) {
                        admShell.classList.remove('is-side-collapsed');
                    } else {
                        try {
                            if (localStorage.getItem('pa_sinova_nav_collapsed') === '1') {
                                admShell.classList.add('is-side-collapsed');
                            }
                        } catch (e) {}
                    }
                    try { localStorage.setItem('pa_sinova_nav_pos', toTop ? 'top' : 'side'); } catch (e) {}
                    syncNavControls();
                });
            }
            tDrops.forEach(function(dr){
                var b = dr.querySelector('.pa-tnav-btn');
                var m = dr.querySelector('.pa-tnav-menu');
                if (!b || !m) return;
                b.addEventListener('click', function(e){
                    e.stopPropagation();
                    var willOpen = m.hidden;
                    closeTopDrops(willOpen ? dr : null);
                    m.hidden = !willOpen;
                    b.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                    if (willOpen) {
                        m.classList.remove('align-right');
                        var mr = m.getBoundingClientRect();
                        if (mr.right > window.innerWidth - 12) {
                            m.classList.add('align-right');
                        }
                    }
                });
            });
            document.addEventListener('click', function(e){
                if (tDrops.length && !tDrops.some(function(dr){ return dr.contains(e.target); })) {
                    closeTopDrops(null);
                }
            });
            document.addEventListener('keydown', function(e){
                if (e.key === 'Escape') closeTopDrops(null);
            });
            syncNavControls();

            // SINOVA Hub Appearance Switcher (Light/Dark + 5 Modern Themes)
            var hubModeBtn   = document.getElementById('pa-hub-mode-toggle');
            var hubModeIco   = document.getElementById('pa-hub-mode-ico');
            var hubModeLbl   = document.getElementById('pa-hub-mode-lbl');
            var hubThemeBtn  = document.getElementById('pa-hub-theme-toggle');
            var hubThemeMenu = document.getElementById('pa-hub-theme-menu');
            var hubSwatch    = document.getElementById('pa-ht-active-swatch');
            var hubThemeLbl  = document.getElementById('pa-ht-active-lbl');
            var hubThemeOpts = hubThemeMenu ? Array.prototype.slice.call(hubThemeMenu.querySelectorAll('.pa-ht-opt')) : [];
            var hubThemeMeta = {
                slate:    { label: 'Alabaster Slate', swatch: 'linear-gradient(135deg,#F8FAFC 50%,#4F46E5 50%)' },
                stone:    { label: 'Warm Paper',      swatch: 'linear-gradient(135deg,#FAF9F6 50%,#B45309 50%)' },
                nordic:   { label: 'Nordic Ink',      swatch: 'linear-gradient(135deg,#F3F5F7 50%,#1E3A8A 50%)' },
                mono:     { label: 'Monochrome',      swatch: 'linear-gradient(135deg,#FAFAFA 50%,#171717 50%)' },
                obsidian: { label: 'Obsidian',        swatch: 'linear-gradient(135deg,#0B0F17 50%,#2DD4BF 50%)' },
                emerald:  { label: 'Zamrud PA',       swatch: 'linear-gradient(135deg,#043927 50%,#C9A227 50%)' }
            };
            var moonSvg = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
            var sunSvg  = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>';

            function setHubMenuOpen(open) {
                if (!hubThemeMenu || !hubThemeBtn) return;
                hubThemeMenu.hidden = !open;
                hubThemeBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
            function applyHubAppearance(theme, mode, persist) {
                if (!admShell) return;
                var t = hubThemeMeta[theme] ? theme : 'emerald';
                var m = (mode === 'dark' || mode === 'light') ? mode : (t === 'obsidian' ? 'dark' : 'light');
                admShell.setAttribute('data-hub-theme', t);
                admShell.setAttribute('data-hub-mode', m);
                if (persist) {
                    try {
                        localStorage.setItem('pa_sinova_hub_theme', t);
                        localStorage.setItem('pa_sinova_hub_mode', m);
                    } catch (e) {}
                }
                var isDark = (m === 'dark');
                if (hubModeBtn) {
                    hubModeBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
                    hubModeBtn.setAttribute('title', isDark ? 'Kembali ke Mode Terang Panel Admin' : 'Aktifkan Mode Gelap Panel Admin');
                }
                if (hubModeIco) hubModeIco.innerHTML = isDark ? sunSvg : moonSvg;
                if (hubModeLbl) hubModeLbl.textContent = isDark ? 'Terang' : 'Gelap';
                if (hubSwatch) hubSwatch.style.background = hubThemeMeta[t].swatch;
                if (hubThemeLbl) hubThemeLbl.textContent = hubThemeMeta[t].label;
                hubThemeOpts.forEach(function(opt){
                    opt.setAttribute('aria-checked', opt.getAttribute('data-hub-pick') === t ? 'true' : 'false');
                });
            }
            if (admShell) {
                applyHubAppearance(
                    admShell.getAttribute('data-hub-theme') || 'emerald',
                    admShell.getAttribute('data-hub-mode') || 'light',
                    false
                );
            }
            if (hubModeBtn && admShell) {
                hubModeBtn.addEventListener('click', function(){
                    var curT = admShell.getAttribute('data-hub-theme') || 'emerald';
                    var curM = admShell.getAttribute('data-hub-mode') || 'light';
                    applyHubAppearance(curT, curM === 'dark' ? 'light' : 'dark', true);
                });
            }
            if (hubThemeBtn && hubThemeMenu) {
                hubThemeBtn.addEventListener('click', function(e){
                    e.stopPropagation();
                    var willOpen = hubThemeMenu.hidden;
                    if (willOpen) {
                        closeTopDrops(null);
                        setVerPopOpen(false);
                    }
                    setHubMenuOpen(willOpen);
                });
                hubThemeOpts.forEach(function(opt){
                    opt.addEventListener('click', function(){
                        var picked = opt.getAttribute('data-hub-pick') || 'emerald';
                        var prevT  = admShell ? (admShell.getAttribute('data-hub-theme') || 'emerald') : 'emerald';
                        var curM   = admShell ? (admShell.getAttribute('data-hub-mode') || 'light') : 'light';
                        var nextM  = (picked === 'obsidian') ? 'dark' : (prevT === 'obsidian' ? 'light' : curM);
                        applyHubAppearance(picked, nextM, true);
                        setHubMenuOpen(false);
                    });
                });
                document.addEventListener('click', function(e){
                    if (!hubThemeMenu.hidden && !hubThemeMenu.contains(e.target) && !hubThemeBtn.contains(e.target)) {
                        setHubMenuOpen(false);
                    }
                });
                document.addEventListener('keydown', function(e){
                    if (e.key === 'Escape' && !hubThemeMenu.hidden) {
                        setHubMenuOpen(false);
                        hubThemeBtn.focus();
                    }
                });
            }
        })();
    </script>
    <?php
}
