<?php
/**
 * Plugin Name: PA SINOVA Starter - Pembaruan Cepat Survei (SKM, SPAK, SPKP) per Triwulan
 * Description: Panel elegan di SINOVA Hub untuk memperbarui nilai SKM, SPAK, & SPKP per triwulan (mendukung paste langsung Statistik Survelag, skala 0–4 maupun 25–100, Live Preview Kartu Beranda, grafik tren riwayat, dan lampiran PDF laporan gabungan).
 * Version: 3.1
 */

defined('ABSPATH') || exit;

if (!defined('PA_SV_HISTORY_OPTION')) {
    define('PA_SV_HISTORY_OPTION', 'pa_survey_history');
}
if (!defined('PA_SV_SETTINGS_OPTION')) {
    define('PA_SV_SETTINGS_OPTION', 'pa_sinova_starter_settings');
}

if (!function_exists('pa_sv_grade')) {
    /** Ambang mutu (skala 1–4) sesuai standar Survelag: A >= 3,53; B >= 3,06; C >= 2,60; D < 2,60. */
    function pa_sv_grade(float $skm): array {
        if ($skm >= 3.53) {
            return array('A', 'Sangat Baik', '★ Mutu A (Sangat Baik)');
        }
        if ($skm >= 3.06) {
            return array('B', 'Baik', 'Mutu B (Baik)');
        }
        if ($skm >= 2.60) {
            return array('C', 'Kurang Baik', 'Mutu C (Kurang Baik)');
        }
        return array('D', 'Tidak Baik', 'Mutu D (Tidak Baik)');
    }
}

if (!function_exists('pa_sv_roman')) {
    function pa_sv_roman(int $q): string {
        $map = array(1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV');
        return $map[$q] ?? 'I';
    }
}

if (!function_exists('pa_sv_period_label')) {
    function pa_sv_period_label(int $year, int $q): string {
        return 'Triwulan ' . pa_sv_roman($q) . ' ' . $year;
    }
}

if (!function_exists('pa_sv_current_quarter')) {
    function pa_sv_current_quarter(): array {
        $m = (int) wp_date('n');
        return array((int) wp_date('Y'), (int) ceil($m / 3));
    }
}

if (!function_exists('pa_sv_num')) {
    /**
     * Parsing angka survei "3,67" / "3.67" (skala 0–4) atau nilai IKM "91,75" (skala >4..100 -> otomatis dibagi 25).
     */
    function pa_sv_num($raw): ?float {
        $s = str_replace(',', '.', trim((string) $raw));
        if ($s === '' || !preg_match('/^\d{1,3}(?:\.\d{1,4})?$/', $s)) {
            return null;
        }
        $v = (float) $s;
        if ($v > 4.0 && $v <= 100.0) {
            $v = round($v / 25.0, 2);
        }
        return ($v >= 0.0 && $v <= 4.0) ? round($v, 2) : null;
    }
}

if (!function_exists('pa_sv_fmt')) {
    function pa_sv_fmt(float $v): string {
        return number_format($v, 2, '.', '') . ' / 4.00';
    }
}

if (!function_exists('pa_sv_history')) {
    function pa_sv_history(): array {
        $h = get_option(PA_SV_HISTORY_OPTION, array());
        return is_array($h) ? $h : array();
    }
}

if (!function_exists('pa_sv_apply')) {
    /** Tulis ke pengaturan yang dibaca blok beranda, lalu bersihkan cache HTML secara menyeluruh. */
    function pa_sv_apply(array $e): void {
        $s = get_option(PA_SV_SETTINGS_OPTION, array());
        if (!is_array($s)) {
            $s = array();
        }
        $s['home_survey_period'] = pa_sv_period_label((int) ($e['year'] ?? wp_date('Y')), (int) ($e['q'] ?? 1));
        $s['home_survey_grade']  = (string) ($e['grade_label'] ?? '★ Mutu A (Sangat Baik)');
        $s['home_survey_skm']    = pa_sv_fmt((float) ($e['skm'] ?? 0));
        $s['home_survey_spak']   = pa_sv_fmt((float) ($e['spak'] ?? 0));
        $s['home_survey_spkp']   = pa_sv_fmt((float) ($e['spkp'] ?? 0));
        update_option(PA_SV_SETTINGS_OPTION, $s, false);
        if (function_exists('pa_home_page_cache_mark_stale')) {
            pa_home_page_cache_mark_stale();
        }
        if (function_exists('pa_sinova_purge_html_cache_files')) {
            pa_sinova_purge_html_cache_files();
        }
    }
}

if (!function_exists('pa_sv_cap')) {
    function pa_sv_cap(): string {
        return current_user_can('pa_access_sinova_hub') ? 'pa_access_sinova_hub' : 'manage_options';
    }
}

if (!function_exists('pa_sv_user_can_access')) {
    function pa_sv_user_can_access(): bool {
        if (current_user_can('manage_options')) {
            return true;
        }
        return current_user_can('pa_manage_kesekretariatan') || current_user_can('pa_manage_humas') || current_user_can('pa_access_sinova_hub');
    }
}

if (!function_exists('pa_sv_store_quarterly_doc')) {
    /** Simpan laporan PDF / tautan triwulan gabungan ke modul survei-pelayanan secara aman. */
    function pa_sv_store_quarterly_doc(int $year, int $q, string $extUrlInput, array $fileInfo, string &$errOut): bool {
        if (!function_exists('pa_sinova_ensure_table') || !function_exists('pa_sinova_table_name')) {
            return false;
        }
        $hasFile = !empty($fileInfo['tmp_name']) && is_uploaded_file((string) $fileInfo['tmp_name']);
        $extUrl  = esc_url_raw(trim($extUrlInput), array('https'));
        if (!$hasFile && $extUrl === '') {
            return false;
        }

        pa_sinova_ensure_table();
        global $wpdb;
        $table  = pa_sinova_table_name();
        $slug   = 'survei-pelayanan';
        $sub    = 'LAPORAN SURVEI GABUNGAN (SKM, SPAK & SPKP)';
        $per    = 'TW' . $q;
        $docUrl = $extUrl;
        if ($docUrl !== '' && function_exists('pa_sinova_normalize_external_doc_url')) {
            $docUrl = pa_sinova_normalize_external_doc_url($docUrl);
        }
        $srcTyp = 'external';
        $fileKb = null;

        $pdfErr = (int) ($fileInfo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($pdfErr !== UPLOAD_ERR_NO_FILE && $pdfErr !== UPLOAD_ERR_OK) {
            $errOut = 'Berkas PDF gagal diunggah (cek batas upload_max_filesize server).';
            return false;
        }
        if ($hasFile && function_exists('pa_sinova_store_verified_pdf_bytes')) {
            $rawPdf = (string) file_get_contents((string) $fileInfo['tmp_name']);
            $msgTmp = '';
            $stored = pa_sinova_store_verified_pdf_bytes($rawPdf, $slug, $year, $per, $msgTmp);
            if (!is_array($stored)) {
                $errOut = $msgTmp !== '' ? $msgTmp : 'Berkas PDF tidak lolos verifikasi keamanan.';
                return false;
            }
            $docUrl = (string) $stored['url'];
            $srcTyp = 'wp_pdf';
            $fileKb = $stored['file_kb'] ?? null;
        } elseif ($docUrl === '' || stripos($docUrl, 'https://') !== 0) {
            $errOut = 'Tautan laporan survei wajib memakai HTTPS yang valid.';
            return false;
        }

        $existingId = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM `{$table}` WHERE page_slug = %s AND year = %d AND sub_group = %s AND period_key = %s",
            $slug, $year, $sub, $per
        ));
        $now   = current_time('mysql');
        $title = 'Laporan Survei Pelayanan (SKM, SPAK & SPKP) Triwulan ' . pa_sv_roman($q) . ' ' . $year;
        $row   = array(
            'page_slug'    => $slug,
            'year'         => $year,
            'sub_group'    => $sub,
            'period_key'   => $per,
            'period_order' => $q,
            'title'        => $title,
            'source_type'  => $srcTyp,
            'doc_url'      => $docUrl,
            'file_size_kb' => $fileKb,
            'updated_by'   => wp_get_current_user()->display_name ?: 'WP Admin',
            'status'       => 'published',
            'updated_at'   => $now,
        );
        if ($existingId > 0) {
            $wpdb->update($table, $row, array('id' => $existingId));
        } else {
            $row['created_at'] = $now;
            $wpdb->insert($table, $row);
        }
        if (function_exists('pa_sinova_flush_caches_for_slug')) {
            pa_sinova_flush_caches_for_slug($slug);
        }
        return true;
    }
}

if (!function_exists('pa_sv_handle_action')) {
    /**
     * Tangani aksi POST pada tab Survei SINOVA Hub.
     */
    function pa_sv_handle_action(string $action): ?string {
        if (!in_array($action, array('sv_save', 'sv_apply', 'sv_delete', 'sv_dismiss_notice'), true)) {
            return null;
        }
        if (!pa_sv_user_can_access()) {
            return 'Gagal: Peran akun Anda tidak berwenang mengelola data survei.';
        }

        if ($action === 'sv_save') {
            $q    = (int) ($_POST['sv_q'] ?? 0);
            $year = (int) ($_POST['sv_year'] ?? 0);
            $skm  = pa_sv_num(wp_unslash((string) ($_POST['sv_skm'] ?? '')));
            $spak = pa_sv_num(wp_unslash((string) ($_POST['sv_spak'] ?? '')));
            $spkp = pa_sv_num(wp_unslash((string) ($_POST['sv_spkp'] ?? '')));
            if ($q < 1 || $q > 4 || $year < 2018 || $year > 2100 || $skm === null || $spak === null || $spkp === null) {
                return 'Gagal: Pastikan Triwulan, Tahun (2018–2100), serta nilai SKM, SPAK, dan SPKP (skala 0–4 atau 25–100) valid.';
            }
            $resp = max(0, (int) preg_replace('/\D+/', '', (string) wp_unslash((string) ($_POST['sv_resp'] ?? ''))));
            $g    = pa_sv_grade($skm);

            $entry = array(
                'year'        => $year,
                'q'           => $q,
                'skm'         => $skm,
                'spak'        => $spak,
                'spkp'        => $spkp,
                'grade'       => $g[0],
                'grade_label' => $g[2],
                'responden'   => $resp,
                'saved_at'    => time(),
                'saved_by'    => get_current_user_id(),
            );
            $hist = pa_sv_history();
            $hist[$year . '-' . $q] = $entry;
            uksort($hist, static function (string $a, string $b): int {
                return strcmp($b, $a);
            });
            update_option(PA_SV_HISTORY_OPTION, array_slice($hist, 0, 40, true), false);

            $docMsg = '';
            $docErr = '';
            $pdfArr = isset($_FILES['sv_pdf']) && is_array($_FILES['sv_pdf']) ? $_FILES['sv_pdf'] : array();
            $extUrl = (string) wp_unslash((string) ($_POST['sv_doc_url'] ?? ''));
            if ((!empty($pdfArr['tmp_name']) || trim($extUrl) !== '') && pa_sv_store_quarterly_doc($year, $q, $extUrl, $pdfArr, $docErr)) {
                $docMsg = ' + dokumen laporan survei gabungan dipublikasikan ke halaman Survei Pelayanan';
            } elseif ($docErr !== '') {
                return 'Gagal: ' . $docErr;
            }

            $lbl = pa_sv_period_label($year, $q);
            if (!empty($_POST['sv_apply'])) {
                pa_sv_apply($entry);
                return "Data {$lbl} ({$g[2]}) disimpan, langsung tayang di Beranda{$docMsg}.";
            }
            return "Data {$lbl} ({$g[2]}) disimpan ke riwayat{$docMsg}.";
        }

        if ($action === 'sv_apply') {
            $key  = sanitize_text_field(wp_unslash((string) ($_POST['sv_key'] ?? '')));
            $hist = pa_sv_history();
            if (!isset($hist[$key])) {
                return 'Gagal: Entri riwayat triwulan tidak ditemukan.';
            }
            pa_sv_apply($hist[$key]);
            return 'Data ' . pa_sv_period_label((int) $hist[$key]['year'], (int) $hist[$key]['q']) . ' berhasil ditayangkan ke Beranda.';
        }

        if ($action === 'sv_delete') {
            $key  = sanitize_text_field(wp_unslash((string) ($_POST['sv_key'] ?? '')));
            $hist = pa_sv_history();
            if (!isset($hist[$key])) {
                return 'Gagal: Entri riwayat tidak ditemukan.';
            }
            unset($hist[$key]);
            update_option(PA_SV_HISTORY_OPTION, $hist, false);
            return 'Entri riwayat triwulan berhasil dihapus.';
        }

        if ($action === 'sv_dismiss_notice') {
            list($cy, $cq) = pa_sv_current_quarter();
            update_option('pa_sv_notice_dismissed', $cy . '-' . $cq, false);
            return 'Pengingat pembaruan survei triwulan ini ditutup.';
        }

        return null;
    }
}

// Kompatibilitas URL lama (?page=pa-sv-update) -> arahkan rapi ke tab SINOVA Hub
add_action('admin_menu', static function () {
    if (!pa_sv_user_can_access()) {
        return;
    }
    add_submenu_page(
        '',
        'Pembaruan Cepat Survei',
        'Pembaruan Survei',
        pa_sv_cap(),
        'pa-sv-update',
        static function () {
            $url = admin_url('admin.php?page=pa-sinova-starter&tab=survey');
            $svNonce = function_exists('pa_starter_csp_nonce') ? (string) pa_starter_csp_nonce() : '';
            $svNonceAttr = $svNonce !== '' ? ' nonce="' . esc_attr($svNonce) . '"' : '';
            echo '<div class="wrap"><h1>Mengalihkan ke SINOVA Hub → Survei SKM/SPAK/SPKP...</h1><p><a class="button button-primary" href="' . esc_url($url) . '">Buka Halaman Survei →</a></p><script' . $svNonceAttr . '>location.href=' . wp_json_encode($url) . ';</script></div>';
        }
    );
}, 30);

if (!function_exists('pa_sv_render_trend_svg')) {
    /** Render grafik tren SVG murni (tanpa library eksternal) hingga 8 triwulan terakhir. */
    function pa_sv_render_trend_svg(array $hist): string {
        if (empty($hist)) {
            return '<div style="padding:18px;text-align:center;color:#64748b;font-size:12.5px;">Grafik tren triwulanan akan muncul otomatis setelah minimal 1 triwulan disimpan.</div>';
        }
        $slice = array_slice($hist, 0, 8, true);
        $pts   = array_reverse(array_values($slice));
        $cnt   = count($pts);
        $w     = 520;
        $h     = 170;
        $padL  = 34;
        $padR  = 18;
        $padT  = 18;
        $padB  = 28;
        $plotW = $w - $padL - $padR;
        $plotH = $h - $padT - $padB;
        $minV  = 2.0;
        $maxV  = 4.0;

        $toY = static function (float $v) use ($padT, $plotH, $minV, $maxV): float {
            $clamped = max($minV, min($maxV, $v));
            return round($padT + $plotH - (($clamped - $minV) / ($maxV - $minV)) * $plotH, 1);
        };
        $toX = static function (int $idx) use ($cnt, $padL, $plotW): float {
            if ($cnt <= 1) {
                return round($padL + ($plotW / 2), 1);
            }
            return round($padL + ($idx * ($plotW / ($cnt - 1))), 1);
        };

        $skmPts  = array();
        $spakPts = array();
        $spkpPts = array();
        $labels  = array();
        foreach ($pts as $i => $e) {
            $x = $toX($i);
            $skmPts[]  = array($x, $toY((float) ($e['skm'] ?? 0)), (float) ($e['skm'] ?? 0));
            $spakPts[] = array($x, $toY((float) ($e['spak'] ?? 0)), (float) ($e['spak'] ?? 0));
            $spkpPts[] = array($x, $toY((float) ($e['spkp'] ?? 0)), (float) ($e['spkp'] ?? 0));
            $labels[]  = array($x, 'TW' . (int) ($e['q'] ?? 1) . '\'' . substr((string) ($e['year'] ?? '26'), -2));
        }

        $poly = static function (array $arr): string {
            return implode(' ', array_map(static fn (array $p): string => $p[0] . ',' . $p[1], $arr));
        };

        ob_start();
        ?>
        <svg viewBox="0 0 <?php echo $w; ?> <?php echo $h; ?>" style="width:100%;height:auto;display:block;" role="img" aria-label="Grafik Tren Nilai Survei SKM, SPAK, dan SPKP per Triwulan">
            <?php foreach (array(2.5, 3.0, 3.5, 4.0) as $tick) :
                $gy = $toY($tick);
            ?>
                <line x1="<?php echo $padL; ?>" y1="<?php echo $gy; ?>" x2="<?php echo $w - $padR; ?>" y2="<?php echo $gy; ?>" stroke="#e2e8f0" stroke-dasharray="3 3" stroke-width="1"/>
                <text x="<?php echo $padL - 5; ?>" y="<?php echo $gy + 3.5; ?>" text-anchor="end" font-size="9.5" fill="#64748b"><?php echo esc_html(number_format($tick, 1, '.', '')); ?></text>
            <?php endforeach; ?>
            <?php if ($cnt > 1) : ?>
                <polyline fill="none" stroke="#1d4ed8" stroke-width="2" stroke-dasharray="4 3" points="<?php echo esc_attr($poly($spakPts)); ?>"/>
                <polyline fill="none" stroke="#C9A227" stroke-width="2" stroke-dasharray="2 2" points="<?php echo esc_attr($poly($spkpPts)); ?>"/>
                <polyline fill="none" stroke="#056e4f" stroke-width="2.8" points="<?php echo esc_attr($poly($skmPts)); ?>"/>
            <?php endif; ?>
            <?php foreach ($spakPts as $p) : ?>
                <circle cx="<?php echo $p[0]; ?>" cy="<?php echo $p[1]; ?>" r="3" fill="#1d4ed8"/>
            <?php endforeach; ?>
            <?php foreach ($spkpPts as $p) : ?>
                <circle cx="<?php echo $p[0]; ?>" cy="<?php echo $p[1]; ?>" r="3" fill="#C9A227"/>
            <?php endforeach; ?>
            <?php foreach ($skmPts as $i => $p) : ?>
                <circle cx="<?php echo $p[0]; ?>" cy="<?php echo $p[1]; ?>" r="4.2" fill="#056e4f" stroke="#fff" stroke-width="1.5"/>
                <text x="<?php echo $p[0]; ?>" y="<?php echo max(11, $p[1] - 7); ?>" text-anchor="middle" font-size="9.5" font-weight="700" fill="#043927"><?php echo esc_html(number_format($p[2], 2, ',', '')); ?></text>
                <text x="<?php echo $labels[$i][0]; ?>" y="<?php echo $h - 7; ?>" text-anchor="middle" font-size="10" font-weight="600" fill="#475569"><?php echo esc_html($labels[$i][1]); ?></text>
            <?php endforeach; ?>
        </svg>
        <div style="display:flex;gap:14px;justify-content:center;flex-wrap:wrap;font-size:11px;font-weight:700;margin-top:4px;color:#334155;">
            <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#056e4f;margin-right:4px;"></span>SKM</span>
            <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#1d4ed8;margin-right:4px;"></span>SPAK</span>
            <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#C9A227;margin-right:4px;"></span>SPKP</span>
        </div>
        <?php
        return (string) ob_get_clean();
    }
}

if (!function_exists('pa_sv_render_tab')) {
    /**
     * Render antarmuka Pembaruan Cepat Survei (SKM, SPAK, SPKP) terpadu di dalam SINOVA Hub.
     */
    function pa_sv_render_tab(): void {
        if (!pa_sv_user_can_access()) {
            echo '<div class="notice notice-error"><p>Akses ditolak.</p></div>';
            return;
        }
        list($cy, $cq) = pa_sv_current_quarter();
        $hist        = pa_sv_history();
        $set         = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : (get_option(PA_SV_SETTINGS_OPTION, array()) ?: array());
        $curPeriod   = trim((string) ($set['home_survey_period'] ?? 'Triwulan III')) ?: 'Triwulan III';
        $curGrade    = trim((string) ($set['home_survey_grade'] ?? '★ Mutu A (Sangat Baik)')) ?: '★ Mutu A (Sangat Baik)';
        $curSkmStr   = trim((string) ($set['home_survey_skm'] ?? '4.00 / 4.00')) ?: '4.00 / 4.00';
        $curSpakStr  = trim((string) ($set['home_survey_spak'] ?? '4.00 / 4.00')) ?: '4.00 / 4.00';
        $curSpkpStr  = trim((string) ($set['home_survey_spkp'] ?? '4.00 / 4.00')) ?: '4.00 / 4.00';
        $tabUrl      = admin_url('admin.php?page=pa-sinova-starter&tab=survey');
        $survelagUrl = !empty($set['survey_url']) ? (string) $set['survey_url'] : 'https://survei.badilag.net/';
        $tipInfo     = function_exists('pa_sinova_info_tip');
        ?>
        <style>
            .pa-sv-grid{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(0,0.95fr);gap:18px;align-items:start}
            @media(max-width:1120px){.pa-sv-grid{grid-template-columns:1fr}}
            .pa-sv-card{background:#fff;border:1px solid #cbd5e1;border-radius:12px;padding:18px;box-shadow:0 4px 14px rgba(4,57,39,.05)}
            .pa-sv-card.is-green{border-top:4px solid #056e4f}
            .pa-sv-card.is-gold{border-top:4px solid #C9A227}
            .pa-sv-card h2{margin:0 0 12px;font-size:15.5px;font-weight:800;color:#043927;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
            .pa-sv-paste-box{background:#f4faf7;border:1px dashed #86efac;border-radius:10px;padding:12px;margin-bottom:14px}
            .pa-sv-paste-head{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px}
            .pa-sv-fgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
            @media(max-width:640px){.pa-sv-fgrid{grid-template-columns:1fr}}
            .pa-sv-field label{display:block;font-size:12px;font-weight:700;color:#043927;margin-bottom:4px}
            .pa-sv-field input[type="text"],.pa-sv-field input[type="number"],.pa-sv-field input[type="url"],.pa-sv-field select{width:100%;box-sizing:border-box}
            .pa-sv-scores{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:12px 0}
            @media(max-width:640px){.pa-sv-scores{grid-template-columns:1fr}}
            .pa-sv-score-box{background:#f8fafc;border:1px solid #cbd5e1;border-radius:10px;padding:10px}
            .pa-sv-score-box label{display:block;font-size:11.5px;font-weight:800;color:#056e4f;margin-bottom:5px}
            .pa-sv-score-hint{font-size:11px;color:#64748b;margin-top:4px;min-height:15px}
            .pa-sv-preview{background:linear-gradient(135deg,#033022 0%,#056e4f 100%);color:#fff;border-radius:12px;border-bottom:4px solid #C9A227;padding:16px}
            .pa-sv-pv-head{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px}
            .pa-sv-pv-pill{display:inline-block;padding:3px 10px;border-radius:999px;background:rgba(229,193,88,.22);border:1px solid #C9A227;color:#E5C158;font-size:11px;font-weight:800}
            .pa-sv-pv-per{font-size:11.5px;color:#d1fae5;font-weight:700}
            .pa-sv-pv-cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-top:10px}
            @media(max-width:520px){.pa-sv-pv-cards{grid-template-columns:1fr}}
            .pa-sv-pv-item{background:rgba(255,255,255,.11);border:1px solid rgba(255,255,255,.18);border-radius:9px;padding:9px 10px}
            .pa-sv-pv-item strong{display:block;font-size:11.5px;color:#E5C158}
            .pa-sv-pv-item span{display:block;font-size:10px;color:#d1fae5;margin:1px 0 3px}
            .pa-sv-pv-item b{font-size:14px;color:#fff}
            .pa-sv-fold{border:1px solid #cbd5e1;border-radius:9px;background:#f8fafc;padding:9px 12px;margin:12px 0}
            .pa-sv-fold summary{cursor:pointer;font-size:12.5px;font-weight:700;color:#043927;list-style:none;display:flex;align-items:center;justify-content:space-between}
            .pa-sv-fold summary::-webkit-details-marker{display:none}
        </style>

        <div class="pa-sv-grid">
            <div class="pa-sv-card is-green">
                <h2>
                    <span>
                        Perbarui Data Survei Triwulanan
                        <?php echo $tipInfo ? pa_sinova_info_tip('Tempel teks dari halaman Statistik Survelag atau ketik manual nilai SKM, SPAK, & SPKP (mendukung skala 0–4 maupun skala IKM 25–100). Nilai yang disimpan dapat langsung tayang di Beranda.', 'Info pembaruan survei') : ''; ?>
                    </span>
                    <a href="https://survei.badilag.net/admin/statistik" target="_blank" rel="noopener noreferrer" class="button button-small">Buka Statistik Survelag ↗</a>
                </h2>

                <form method="post" action="<?php echo esc_url($tabUrl); ?>" enctype="multipart/form-data">
                    <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                    <input type="hidden" name="pa_sinova_action" value="sv_save">

                    <div class="pa-sv-paste-box">
                        <div class="pa-sv-paste-head">
                            <strong style="font-size:12.5px;color:#043927;">
                                Tempel Cepat dari Statistik Survelag
                                <?php echo $tipInfo ? pa_sinova_info_tip('Di halaman Statistik Survelag (survei.badilag.net/admin/statistik), pilih periode triwulan lalu tekan Ctrl+A dan Ctrl+C, kemudian tempel ke kotak ini dan klik Baca Angka.', 'Cara tempel dari Survelag') : ''; ?>
                            </strong>
                            <button type="button" class="button button-secondary button-small" id="pa-sv-read">⚡ Baca Angka Otomatis</button>
                        </div>
                        <textarea id="pa-sv-paste" rows="2" style="width:100%;font-size:12px;" placeholder="Tempel teks hasil Ctrl+A → Ctrl+C dari Statistik Survelag di sini..."></textarea>
                        <div id="pa-sv-read-msg" style="margin-top:5px;font-size:11.5px;color:#056e4f;font-weight:600;min-height:14px;"></div>
                    </div>

                    <div class="pa-sv-fgrid">
                        <div class="pa-sv-field">
                            <label for="sv_q">Triwulan &amp; Tahun</label>
                            <div style="display:flex;gap:8px;">
                                <select name="sv_q" id="sv_q" style="flex:1;">
                                    <?php for ($i = 1; $i <= 4; $i++) : ?>
                                        <option value="<?php echo (int) $i; ?>" <?php selected($cq, $i); ?>>Triwulan <?php echo esc_html(pa_sv_roman($i)); ?></option>
                                    <?php endfor; ?>
                                </select>
                                <input type="number" name="sv_year" id="sv_year" min="2018" max="2100" value="<?php echo (int) $cy; ?>" style="width:92px;">
                            </div>
                        </div>
                        <div class="pa-sv-field">
                            <label for="sv_resp">
                                Jumlah Responden
                                <?php echo $tipInfo ? pa_sinova_info_tip('Opsional. Berguna sebagai arsip catatan jumlah responden survei pada triwulan tersebut.', 'Info responden') : ''; ?>
                            </label>
                            <input type="text" inputmode="numeric" name="sv_resp" id="sv_resp" placeholder="Opsional (mis. 184)">
                        </div>
                    </div>

                    <div class="pa-sv-scores">
                        <div class="pa-sv-score-box">
                            <label for="sv_skm">
                                SKM
                                <?php echo $tipInfo ? pa_sinova_info_tip('Indeks Kepuasan Masyarakat. Bisa ketik skala 0–4 (mis. 3,84) atau skala 100 (mis. 96,00 — otomatis dikonversi).', 'Info SKM') : ''; ?>
                            </label>
                            <input type="text" inputmode="decimal" name="sv_skm" id="sv_skm" placeholder="3,84" required style="width:100%;">
                            <div class="pa-sv-score-hint" id="pa-sv-hint-skm">Skala 0–4 atau 25–100</div>
                        </div>
                        <div class="pa-sv-score-box">
                            <label for="sv_spak">SPAK</label>
                            <input type="text" inputmode="decimal" name="sv_spak" id="sv_spak" placeholder="3,91" required style="width:100%;">
                            <div class="pa-sv-score-hint" id="pa-sv-hint-spak">Anti Korupsi</div>
                        </div>
                        <div class="pa-sv-score-box">
                            <label for="sv_spkp">SPKP</label>
                            <input type="text" inputmode="decimal" name="sv_spkp" id="sv_spkp" placeholder="3,88" required style="width:100%;">
                            <div class="pa-sv-score-hint" id="pa-sv-hint-spkp">Kualitas Layanan</div>
                        </div>
                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;padding:9px 12px;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:9px;margin-bottom:10px;">
                        <span style="font-size:12.5px;color:#043927;font-weight:700;">
                            Predikat Mutu Otomatis
                            <?php echo $tipInfo ? pa_sinova_info_tip('A (Sangat Baik): >= 3,53 · B (Baik): >= 3,06 · C (Kurang Baik): >= 2,60 · D (Tidak Baik): < 2,60.', 'Ambang predikat mutu') : ''; ?>
                        </span>
                        <strong id="pa-sv-grade" style="font-size:13.5px;color:#056e4f;">—</strong>
                    </div>

                    <details class="pa-sv-fold">
                        <summary>
                            <span>📄 Lampirkan PDF / Link Laporan Survei Gabungan Triwulan Ini (Opsional)</span>
                            <span style="font-size:11px;color:#64748b;">▾</span>
                        </summary>
                        <div style="margin-top:10px;display:grid;gap:8px;">
                            <div>
                                <label for="sv_pdf" style="display:block;font-size:11.5px;font-weight:700;margin-bottom:3px;">Upload PDF Laporan Gabungan (SKM + SPAK + SPKP, Maks 10 MB)</label>
                                <input type="file" name="sv_pdf" id="sv_pdf" accept="application/pdf,.pdf">
                            </div>
                            <div>
                                <label for="sv_doc_url" style="display:block;font-size:11.5px;font-weight:700;margin-bottom:3px;">Atau Tautan Google Drive / HTTPS Laporan</label>
                                <input type="url" name="sv_doc_url" id="sv_doc_url" placeholder="https://drive.google.com/file/d/.../view" style="width:100%;">
                            </div>
                        </div>
                    </details>

                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-top:12px;">
                        <label style="font-size:12.5px;font-weight:700;color:#0f172a;cursor:pointer;">
                            <input type="checkbox" name="sv_apply" value="1" checked> Langsung tampilkan di Beranda
                        </label>
                        <button type="submit" class="button button-primary button-large">💾 Simpan Data Triwulan</button>
                    </div>
                </form>
            </div>

            <div style="display:flex;flex-direction:column;gap:16px;">
                <div class="pa-sv-card is-gold">
                    <h2>
                        <span>
                            Pratinjau Kartu Beranda
                            <?php echo $tipInfo ? pa_sinova_info_tip('Menampilkan nilai survei yang saat ini aktif di Beranda, dan langsung berubah secara live saat Anda mengetik angka baru di formulir.', 'Info pratinjau kartu') : ''; ?>
                        </span>
                        <a href="<?php echo esc_url($survelagUrl); ?>" target="_blank" rel="noopener noreferrer" style="font-size:11.5px;font-weight:700;color:#056e4f;text-decoration:none;">Portal Survelag ↗</a>
                    </h2>
                    <div class="pa-sv-preview">
                        <div class="pa-sv-pv-head">
                            <span class="pa-sv-pv-pill" id="pa-sv-pv-grade"><?php echo esc_html($curGrade); ?></span>
                            <span class="pa-sv-pv-per" id="pa-sv-pv-period"><?php echo esc_html($curPeriod); ?></span>
                        </div>
                        <div style="font-size:14px;font-weight:800;color:#fff;">Indeks Kepuasan &amp; Integritas Pelayanan</div>
                        <div class="pa-sv-pv-cards">
                            <div class="pa-sv-pv-item"><strong>SKM</strong><span>Kepuasan Masyarakat</span><b id="pa-sv-pv-skm"><?php echo esc_html($curSkmStr); ?></b></div>
                            <div class="pa-sv-pv-item"><strong>SPAK</strong><span>Anti Korupsi</span><b id="pa-sv-pv-spak"><?php echo esc_html($curSpakStr); ?></b></div>
                            <div class="pa-sv-pv-item"><strong>SPKP</strong><span>Kualitas Pelayanan</span><b id="pa-sv-pv-spkp"><?php echo esc_html($curSpkpStr); ?></b></div>
                        </div>
                    </div>
                </div>

                <div class="pa-sv-card">
                    <h2>
                        <span>
                            Grafik Tren Survei per Triwulan
                            <?php echo $tipInfo ? pa_sinova_info_tip('Visualisasi perbandingan nilai SKM, SPAK, dan SPKP hingga 8 triwulan terakhir yang tersimpan di riwayat.', 'Info grafik tren') : ''; ?>
                        </span>
                    </h2>
                    <?php echo pa_sv_render_trend_svg($hist); ?>
                </div>
            </div>
        </div>

        <div class="pa-sv-card" style="margin-top:18px;">
            <h2>
                <span>Riwayat Nilai Survei per Triwulan (<?php echo count($hist); ?>)</span>
                <a href="<?php echo esc_url(admin_url('admin.php?page=pa-sinova-starter&tab=upload&view=grid&mod_slug=survei-pelayanan')); ?>" class="button button-secondary button-small">📂 Kelola Arsip PDF Survei →</a>
            </h2>
            <?php if (empty($hist)) : ?>
                <p style="margin:0;color:#64748b;font-size:13px;">Belum ada riwayat tersimpan. Isi formulir di atas untuk menyimpan triwulan pertama.</p>
            <?php else : ?>
                <div class="pa-table-responsive">
                    <table class="widefat striped">
                        <thead>
                            <tr>
                                <th>Periode</th>
                                <th>SKM</th>
                                <th>SPAK</th>
                                <th>SPKP</th>
                                <th>Predikat</th>
                                <th>Responden</th>
                                <th>Disimpan</th>
                                <th style="width:230px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($hist as $k => $e) :
                            $pLbl     = pa_sv_period_label((int) ($e['year'] ?? 0), (int) ($e['q'] ?? 1));
                            $isLive   = ($pLbl === $curPeriod && pa_sv_fmt((float) ($e['skm'] ?? 0)) === $curSkmStr);
                            $rowSkm   = number_format((float) ($e['skm'] ?? 0), 2, ',', '');
                            $rowSpak  = number_format((float) ($e['spak'] ?? 0), 2, ',', '');
                            $rowSpkp  = number_format((float) ($e['spkp'] ?? 0), 2, ',', '');
                            ?>
                            <tr style="<?php echo $isLive ? 'background:#f0fdf4;' : ''; ?>">
                                <td>
                                    <strong><?php echo esc_html($pLbl); ?></strong>
                                    <?php if ($isLive) : ?>
                                        <span style="display:inline-block;margin-left:6px;padding:1px 7px;border-radius:999px;background:#ecfdf5;border:1px solid #86efac;color:#056e4f;font-size:10.5px;font-weight:800;">● Tayang</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo esc_html($rowSkm); ?></strong></td>
                                <td><?php echo esc_html($rowSpak); ?></td>
                                <td><?php echo esc_html($rowSpkp); ?></td>
                                <td><span style="padding:2px 8px;border-radius:999px;background:#fffbeb;border:1px solid #fcd34d;color:#92400e;font-weight:800;font-size:11px;"><?php echo esc_html((string) ($e['grade'] ?? '-')); ?></span></td>
                                <td><?php echo !empty($e['responden']) ? esc_html(number_format_i18n((int) $e['responden'])) : '—'; ?></td>
                                <td style="font-size:11.5px;color:#64748b;"><?php echo esc_html(wp_date('d M Y H:i', (int) ($e['saved_at'] ?? 0))); ?></td>
                                <td style="white-space:nowrap;">
                                    <div style="display:inline-flex;gap:5px;flex-wrap:wrap;align-items:center;">
                                        <form method="post" action="<?php echo esc_url($tabUrl); ?>" style="margin:0;">
                                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                            <input type="hidden" name="pa_sinova_action" value="sv_apply">
                                            <input type="hidden" name="sv_key" value="<?php echo esc_attr((string) $k); ?>">
                                            <button type="submit" class="button button-small <?php echo $isLive ? '' : 'button-primary'; ?>"><?php echo $isLive ? 'Perbarui Ulang' : 'Tayangkan'; ?></button>
                                        </form>
                                        <button type="button" class="button button-small pa-sv-load-btn"
                                            data-q="<?php echo esc_attr((string) ($e['q'] ?? 1)); ?>"
                                            data-y="<?php echo esc_attr((string) ($e['year'] ?? $cy)); ?>"
                                            data-skm="<?php echo esc_attr($rowSkm); ?>"
                                            data-spak="<?php echo esc_attr($rowSpak); ?>"
                                            data-spkp="<?php echo esc_attr($rowSpkp); ?>"
                                            data-resp="<?php echo esc_attr((string) ($e['responden'] ?? '')); ?>">Muat</button>
                                        <form method="post" action="<?php echo esc_url($tabUrl); ?>" style="margin:0;" onsubmit="return confirm('Hapus riwayat survei ini?');">
                                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                            <input type="hidden" name="pa_sinova_action" value="sv_delete">
                                            <input type="hidden" name="sv_key" value="<?php echo esc_attr((string) $k); ?>">
                                            <button type="submit" class="button button-small" style="color:#b91c1c;">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <script>
        (function(){
            var $ = function(id){ return document.getElementById(id); };
            var ROMAN = { '1': 'I', '2': 'II', '3': 'III', '4': 'IV', 'I': 1, 'II': 2, 'III': 3, 'IV': 4 };
            var defState = {
                period: <?php echo wp_json_encode($curPeriod); ?>,
                grade:  <?php echo wp_json_encode($curGrade); ?>,
                skm:    <?php echo wp_json_encode($curSkmStr); ?>,
                spak:   <?php echo wp_json_encode($curSpakStr); ?>,
                spkp:   <?php echo wp_json_encode($curSpkpStr); ?>
            };

            function parseScale(raw) {
                var s = String(raw || '').replace(',', '.').trim();
                if (!/^\d{1,3}(\.\d{1,4})?$/.test(s)) return null;
                var v = parseFloat(s);
                var converted = false;
                if (v > 4 && v <= 100) {
                    v = Math.round((v / 25) * 100) / 100;
                    converted = true;
                }
                if (v < 0 || v > 4) return null;
                return { val: Math.round(v * 100) / 100, converted: converted };
            }

            function syncLive() {
                var skmIn  = parseScale($('sv_skm').value);
                var spakIn = parseScale($('sv_spak').value);
                var spkpIn = parseScale($('sv_spkp').value);

                var hSkm  = $('pa-sv-hint-skm');
                var hSpak = $('pa-sv-hint-spak');
                var hSpkp = $('pa-sv-hint-spkp');
                if (hSkm)  hSkm.textContent  = skmIn  ? (skmIn.converted  ? ('Konversi → ' + skmIn.val.toFixed(2))  : ('Skala 4: ' + skmIn.val.toFixed(2)))  : 'Skala 0–4 atau 25–100';
                if (hSpak) hSpak.textContent = spakIn ? (spakIn.converted ? ('Konversi → ' + spakIn.val.toFixed(2)) : ('Skala 4: ' + spakIn.val.toFixed(2))) : 'Anti Korupsi';
                if (hSpkp) hSpkp.textContent = spkpIn ? (spkpIn.converted ? ('Konversi → ' + spkpIn.val.toFixed(2)) : ('Skala 4: ' + spkpIn.val.toFixed(2))) : 'Kualitas Layanan';

                var gEl = $('pa-sv-grade');
                var pvG = $('pa-sv-pv-grade');
                var pvP = $('pa-sv-pv-period');
                var pv1 = $('pa-sv-pv-skm');
                var pv2 = $('pa-sv-pv-spak');
                var pv3 = $('pa-sv-pv-spkp');

                var gradeTxt = '—';
                if (skmIn) {
                    gradeTxt = skmIn.val >= 3.53 ? '★ Mutu A (Sangat Baik)'
                        : skmIn.val >= 3.06 ? 'Mutu B (Baik)'
                        : skmIn.val >= 2.60 ? 'Mutu C (Kurang Baik)'
                        : 'Mutu D (Tidak Baik)';
                }
                if (gEl) gEl.textContent = gradeTxt;

                if (skmIn || spakIn || spkpIn) {
                    var qVal = $('sv_q') ? $('sv_q').value : '1';
                    var yVal = $('sv_year') ? $('sv_year').value : '';
                    if (pvP) pvP.textContent = 'Triwulan ' + (ROMAN[qVal] || 'I') + ' ' + yVal;
                    if (pvG && skmIn) pvG.textContent = gradeTxt;
                    if (pv1) pv1.textContent = skmIn ? (skmIn.val.toFixed(2) + ' / 4.00') : defState.skm;
                    if (pv2) pv2.textContent = spakIn ? (spakIn.val.toFixed(2) + ' / 4.00') : defState.spak;
                    if (pv3) pv3.textContent = spkpIn ? (spkpIn.val.toFixed(2) + ' / 4.00') : defState.spkp;
                } else {
                    if (pvP) pvP.textContent = defState.period;
                    if (pvG) pvG.textContent = defState.grade;
                    if (pv1) pv1.textContent = defState.skm;
                    if (pv2) pv2.textContent = defState.spak;
                    if (pv3) pv3.textContent = defState.spkp;
                }
            }

            ['sv_skm', 'sv_spak', 'sv_spkp', 'sv_q', 'sv_year'].forEach(function(id){
                var el = $(id);
                if (el) el.addEventListener('input', syncLive);
                if (el && el.tagName === 'SELECT') el.addEventListener('change', syncLive);
            });

            var readBtn = $('pa-sv-read');
            if (readBtn) {
                readBtn.addEventListener('click', function(){
                    var t = ($('pa-sv-paste').value || ''), found = [], miss = [];
                    function pick(re, label, id) {
                        var m = t.match(re);
                        if (m) { $(id).value = m[1]; found.push(label); } else { miss.push(label); }
                    }
                    pick(/INDEKS\s+KEPUASAN\s+MASYARAKAT[\s\S]{0,90}?(\d{1,3}(?:[.,]\d{1,2})?)/i, 'SKM', 'sv_skm');
                    pick(/INDEKS\s+PERSEPSI\s+ANTI\s+KORUPSI[\s\S]{0,90}?(\d{1,3}(?:[.,]\d{1,2})?)/i, 'SPAK', 'sv_spak');
                    pick(/INDEKS\s+PERSEPSI\s+KUALITAS\s+PELAYANAN[\s\S]{0,90}?(\d{1,3}(?:[.,]\d{1,2})?)/i, 'SPKP', 'sv_spkp');
                    var r = t.match(/DATA\s+RESPONDEN\s*(\d[\d.]*)/i);
                    if (r && $('sv_resp')) { $('sv_resp').value = r[1].replace(/\./g, ''); found.push('Responden'); }
                    var p = t.match(/Triwulan\s+(IV|III|II|I)\s+(?:Tahun\s+)?(\d{4})/i);
                    if (p) {
                        if ($('sv_q')) $('sv_q').value = String(ROMAN[p[1].toUpperCase()] || 1);
                        if ($('sv_year')) $('sv_year').value = p[2];
                        found.push('Periode');
                    }
                    syncLive();
                    var msg = $('pa-sv-read-msg');
                    if (msg) {
                        msg.textContent = (found.length ? 'Terbaca: ' + found.join(', ') + '. ' : 'Angka belum terbaca dari teks tersebut. ')
                            + (miss.length ? 'Isi manual: ' + miss.join(', ') + '.' : 'Silakan periksa pratinjau lalu klik Simpan.');
                    }
                });
            }

            document.querySelectorAll('.pa-sv-load-btn').forEach(function(btn){
                btn.addEventListener('click', function(){
                    if ($('sv_q')) $('sv_q').value = btn.getAttribute('data-q') || '1';
                    if ($('sv_year')) $('sv_year').value = btn.getAttribute('data-y') || '';
                    if ($('sv_skm')) $('sv_skm').value = btn.getAttribute('data-skm') || '';
                    if ($('sv_spak')) $('sv_spak').value = btn.getAttribute('data-spak') || '';
                    if ($('sv_spkp')) $('sv_spkp').value = btn.getAttribute('data-spkp') || '';
                    if ($('sv_resp')) $('sv_resp').value = btn.getAttribute('data-resp') || '';
                    syncLive();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            });
            syncLive();
        })();
        </script>
        <?php
    }
}

/* Pengingat cerdas & tidak mengganggu: hanya tampil bila triwulan berjalan/lalu belum ada di riwayat DAN belum di-dismiss. */
add_action('admin_notices', static function () {
    if (!pa_sv_user_can_access()) {
        return;
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || (strpos((string) $screen->id, 'pa-sinova-starter') === false && $screen->id !== 'dashboard')) {
        return;
    }
    list($cy, $cq) = pa_sv_current_quarter();
    $py   = $cq === 1 ? $cy - 1 : $cy;
    $pq   = $cq === 1 ? 4 : $cq - 1;
    $hist = pa_sv_history();
    if (isset($hist[$cy . '-' . $cq]) || isset($hist[$py . '-' . $pq])) {
        return;
    }
    if ((string) get_option('pa_sv_notice_dismissed', '') === ($cy . '-' . $cq)) {
        return;
    }
    $set = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $curPer = (string) ($set['home_survey_period'] ?? '');
    if ($curPer !== '' && (strpos($curPer, (string) $cy) !== false || strpos($curPer, (string) $py) !== false)) {
        return;
    }
    $svUrl = admin_url('admin.php?page=pa-sinova-starter&tab=survey');
    ?>
    <div class="notice notice-info is-dismissible" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding-right:38px;">
        <p style="margin:8px 0;">
            <strong>Pembaruan Survei Triwulanan:</strong> Simpan atau tempel nilai SKM, SPAK, &amp; SPKP dari Survelag untuk
            <?php echo esc_html(pa_sv_period_label($cy, $cq)); ?> di
            <a href="<?php echo esc_url($svUrl); ?>"><strong>SINOVA Hub → Survei SKM/SPAK/SPKP →</strong></a>
        </p>
        <form method="post" action="<?php echo esc_url($svUrl); ?>" style="margin:4px 0;">
            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
            <input type="hidden" name="pa_sinova_action" value="sv_dismiss_notice">
            <button type="submit" class="button button-small">Tutup pengingat triwulan ini</button>
        </form>
    </div>
    <?php
});
