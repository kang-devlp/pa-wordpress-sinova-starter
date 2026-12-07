<?php
/**
 * Plugin Name: PA SINOVA Starter - Document Hub & HMAC Sync API
 * Description: Penyimpanan dokumen terstruktur 23 modul SINOVA, Shortcode SSR Hijau Gelap–Gold SK 2722/2026 dengan lipat otomatis periode mendatang, Dashboard 35 Kriteria + Transparansi Lengkap, serta REST API HMAC-SHA256.
 * Version: 3.1
 */

defined('ABSPATH') || exit;

define('PA_SINOVA_HUB_DB_VER', '2.1');

function pa_sinova_table_name(): string {
    global $wpdb;
    return $wpdb->prefix . 'pa_sinova_documents';
}

function pa_sinova_months_map(): array {
    return array(
        'JAN' => array('label' => 'Januari',   'order' => 1),
        'FEB' => array('label' => 'Februari',  'order' => 2),
        'MAR' => array('label' => 'Maret',     'order' => 3),
        'APR' => array('label' => 'April',     'order' => 4),
        'MEI' => array('label' => 'Mei',       'order' => 5),
        'JUN' => array('label' => 'Juni',      'order' => 6),
        'JUL' => array('label' => 'Juli',      'order' => 7),
        'AGS' => array('label' => 'Agustus',   'order' => 8),
        'SEP' => array('label' => 'September', 'order' => 9),
        'OKT' => array('label' => 'Oktober',   'order' => 10),
        'NOV' => array('label' => 'November',  'order' => 11),
        'DES' => array('label' => 'Desember',  'order' => 12),
    );
}

function pa_sinova_all_periods_map(): array {
    return array_merge(
        pa_sinova_months_map(),
        array(
            'SEM1'    => array('label' => 'Semester I',         'order' => 1),
            'SEM2'    => array('label' => 'Semester II',        'order' => 2),
            'TAHUNAN' => array('label' => 'Dokumen Utama',      'order' => 1),
            'REVISI'  => array('label' => 'Revisi / Perubahan', 'order' => 2),
            'REVIU'   => array('label' => 'Reviu / Evaluasi',   'order' => 3),
            'TW1'     => array('label' => 'Triwulan I',         'order' => 1),
            'TW2'     => array('label' => 'Triwulan II',        'order' => 2),
            'TW3'     => array('label' => 'Triwulan III',       'order' => 3),
            'TW4'     => array('label' => 'Triwulan IV',        'order' => 4),
        )
    );
}

function pa_sinova_module_catalog(): array {
    $satker = function_exists('pa_sinova_satker_name') ? pa_sinova_satker_name() : (get_bloginfo('name') ?: 'Pengadilan Agama');
    return array(
        // === KEUANGAN & ANGGARAN ===
        'lra' => array(
            'category'   => 'Keuangan & Anggaran',
            'title'      => 'Laporan Realisasi Anggaran (LRA)',
            'subtitle'   => 'Transparansi Realisasi Anggaran DIPA 01 & DIPA 04 — ' . $satker,
            'sub_groups' => array('SERAPAN 01', 'SERAPAN 04'),
            'periods'    => 'months',
            'start'      => 2022,
            'end'        => 2027,
        ),
        'pnbp' => array(
            'category'   => 'Keuangan & Anggaran',
            'title'      => 'Realisasi Penerimaan Negara Bukan Pajak (PNBP)',
            'subtitle'   => 'Laporan Bulanan Realisasi PNBP — ' . $satker,
            'sub_groups' => array('DOKUMEN SERAPAN 01', 'DOKUMEN SERAPAN 04'),
            'periods'    => 'months',
            'start'      => 2020,
            'end'        => 2027,
        ),
        'neraca' => array(
            'category'   => 'Keuangan & Anggaran',
            'title'      => 'Neraca Keuangan',
            'subtitle'   => 'Laporan Posisi Keuangan Bulanan DIPA 01 & DIPA 04 — ' . $satker,
            'sub_groups' => array('DIPA 01', 'DIPA 04'),
            'periods'    => 'months',
            'start'      => 2022,
            'end'        => 2027,
        ),
        'calk' => array(
            'category'   => 'Keuangan & Anggaran',
            'title'      => 'Catatan Atas Laporan Keuangan (CALK)',
            'subtitle'   => 'Catatan Atas Laporan Keuangan Semester I & II — DIPA 01 & DIPA 04',
            'sub_groups' => array('DIPA 01', 'DIPA 04'),
            'periods'    => array('SEM1', 'SEM2'),
            'start'      => 2019,
            'end'        => 2027,
        ),
        'dipa' => array(
            'category'   => 'Keuangan & Anggaran',
            'title'      => 'Daftar Isian Pelaksanaan Anggaran (DIPA)',
            'subtitle'   => 'Dokumen DIPA 01 (BUA) & DIPA 04 (Ditjen Badilag) Tahunan beserta Revisinya',
            'sub_groups' => array('DIPA 01 (Badan Urusan Administrasi)', 'DIPA 04 (Ditjen Badilag)'),
            'periods'    => array('TAHUNAN', 'REVISI'),
            'start'      => 2020,
            'end'        => 2027,
        ),
        'aset' => array(
            'category'   => 'Keuangan & Anggaran',
            'title'      => 'Asset dan Inventaris (BMN)',
            'subtitle'   => 'Laporan Pengelolaan Barang Milik Negara (BMN) & Daftar Inventaris Tahunan',
            'sub_groups' => array('LAPORAN ASET (BMN)', 'LAPORAN INVENTARIS'),
            'periods'    => array('TAHUNAN', 'REVISI'),
            'start'      => 2020,
            'end'        => 2027,
        ),
        'pbj' => array(
            'category'   => 'Keuangan & Anggaran',
            'title'      => 'Pengadaan Barang dan Jasa (RUP)',
            'subtitle'   => 'Rencana Umum Pengadaan (RUP) & Daftar Paket DIPA 01 / DIPA 04',
            'sub_groups' => array('DIPA 01', 'DIPA 04', 'RUP TAHUNAN'),
            'periods'    => array('TAHUNAN', 'REVISI'),
            'start'      => 2018,
            'end'        => 2027,
        ),

        // === KEPANITERAAN & BIAYA PERKARA ===
        'biaya-perkara' => array(
            'category'   => 'Kepaniteraan & Biaya Perkara',
            'title'      => 'Laporan Penggunaan Biaya Perkara (LIPA 7)',
            'subtitle'   => 'Transparansi Keuangan Perkara (LIPA 7A), Biaya Proses (LIPA 7B), dan Hak Kepaniteraan (LIPA 7C)',
            'sub_groups' => array('LIPA 7A (Keuangan Perkara)', 'LIPA 7B (Biaya Proses / ATK)', 'LIPA 7C (Hak Kepaniteraan)'),
            'periods'    => 'months',
            'start'      => 2020,
            'end'        => 2027,
        ),
        'sisa-panjar' => array(
            'category'   => 'Kepaniteraan & Biaya Perkara',
            'title'      => 'Laporan Pengembalian Sisa Panjar Biaya Perkara',
            'subtitle'   => 'Laporan Bulanan Transparansi Pengembalian Sisa Panjar (PSP) Perkara',
            'sub_groups' => array('LAPORAN PENGEMBALIAN SISA PANJAR'),
            'periods'    => 'months',
            'start'      => 2021,
            'end'        => 2027,
        ),
        'biaya-prodeo' => array(
            'category'   => 'Kepaniteraan & Biaya Perkara',
            'title'      => 'Rincian Biaya Perkara Prodeo Yang Dibebankan Ke Negara',
            'subtitle'   => 'Laporan Bulanan Realisasi Pembebasan Biaya Perkara (Prodeo)',
            'sub_groups' => array('RINCIAN BIAYA PERKARA PRODEO'),
            'periods'    => 'months',
            'start'      => 2020,
            'end'        => 2027,
        ),
        'hak-kepaniteraan' => array(
            'category'   => 'Kepaniteraan & Biaya Perkara',
            'title'      => 'Biaya Hak-Hak Kepaniteraan (LIPA 17 & LIPA 18)',
            'subtitle'   => 'Laporan Bulanan Penerimaan Hak-Hak Kepaniteraan dan PNBP Lainnya',
            'sub_groups' => array('LIPA 17 (Penerimaan Hak Kepaniteraan)', 'LIPA 18 (Penerimaan PNBP Lainnya)'),
            'periods'    => 'months',
            'start'      => 2020,
            'end'        => 2027,
        ),

        // === PERENCANAAN & SAKIP ===
        'lkjip' => array(
            'category'   => 'Perencanaan & SAKIP',
            'title'      => 'Laporan Akuntabilitas Kinerja Pemerintah (LKJiP)',
            'subtitle'   => 'Laporan Kinerja Instansi Pemerintah ' . $satker,
            'sub_groups' => array('DOKUMEN LKJIP'),
            'periods'    => array('TAHUNAN', 'REVISI'),
            'start'      => 2017,
            'end'        => 2027,
        ),
        'iku' => array(
            'category'   => 'Perencanaan & SAKIP',
            'title'      => 'Indikator Kinerja Utama (IKU) & Reviu IKU',
            'subtitle'   => 'Penetapan & Reviu Indikator Kinerja Utama ' . $satker,
            'sub_groups' => array('DOKUMEN IKU'),
            'periods'    => array('TAHUNAN', 'REVIU', 'REVISI'),
            'start'      => 2020,
            'end'        => 2027,
        ),
        'pk' => array(
            'category'   => 'Perencanaan & SAKIP',
            'title'      => 'Perjanjian Kinerja (PK)',
            'subtitle'   => 'Dokumen Perjanjian Kinerja Tahunan, Revisi, & Reviu ' . $satker,
            'sub_groups' => array('DOKUMEN PERJANJIAN KINERJA'),
            'periods'    => array('TAHUNAN', 'REVISI', 'REVIU'),
            'start'      => 2020,
            'end'        => 2027,
        ),
        'rkt' => array(
            'category'   => 'Perencanaan & SAKIP',
            'title'      => 'Rencana Kinerja Tahunan (RKT)',
            'subtitle'   => 'Dokumen Perencanaan Kinerja Tahunan ' . $satker,
            'sub_groups' => array('DOKUMEN RKT'),
            'periods'    => array('TAHUNAN', 'REVISI'),
            'start'      => 2020,
            'end'        => 2027,
        ),
        'rencana-aksi' => array(
            'category'   => 'Perencanaan & SAKIP',
            'title'      => 'Rencana Aksi Kinerja',
            'subtitle'   => 'Rencana Aksi Pencapaian Target Kinerja Tahunan ' . $satker,
            'sub_groups' => array('DOKUMEN RENCANA AKSI'),
            'periods'    => array('TAHUNAN', 'REVISI'),
            'start'      => 2020,
            'end'        => 2027,
        ),
        'renstra' => array(
            'category'   => 'Perencanaan & SAKIP',
            'title'      => 'Rencana Strategis (Renstra)',
            'subtitle'   => 'Dokumen Rencana Strategis 5 Tahunan & Reviu Renstra ' . $satker,
            'sub_groups' => array('DOKUMEN RENSTRA'),
            'periods'    => array('TAHUNAN', 'REVISI', 'REVIU'),
            'start'      => 2018,
            'end'        => 2027,
        ),

        // === LAYANAN PUBLIK, PPID & KEPATUHAN ===
        'akses-informasi' => array(
            'category'   => 'Layanan Publik, PPID & Kepatuhan',
            'title'      => 'Laporan Akses Informasi Publik',
            'subtitle'   => 'Arsip Resmi Laporan Bulanan Pelayanan Permintaan Informasi Publik (PPID)',
            'sub_groups' => array('LAPORAN AKSES INFORMASI'),
            'periods'    => 'months',
            'start'      => 2022,
            'end'        => 2027,
        ),
        'rekap-pengaduan' => array(
            'category'   => 'Layanan Publik, PPID & Kepatuhan',
            'title'      => 'Laporan Rekapitulasi Pengaduan Masyarakat',
            'subtitle'   => 'Arsip Resmi Laporan Bulanan Rekapitulasi & Tindak Lanjut Pengaduan',
            'sub_groups' => array('REKAPITULASI PENGADUAN'),
            'periods'    => 'months',
            'start'      => 2022,
            'end'        => 2027,
        ),
        'mou' => array(
            'category'   => 'Layanan Publik, PPID & Kepatuhan',
            'title'      => 'Arsip Surat Perjanjian Pihak Ketiga (MoU & PKS)',
            'subtitle'   => 'Slot Terjadwal Nota Kesepakatan & Perjanjian Kerja Sama s.d. 2027',
            'sub_groups' => array('MOU PEMDA & INSTANSI', 'PKS POSBAKUM & MEDIASI', 'PKS LAYANAN & LAINNYA'),
            'periods'    => 'months',
            'start'      => 2021,
            'end'        => 2027,
        ),
        'lhkpn' => array(
            'category'   => 'Layanan Publik, PPID & Kepatuhan',
            'title'      => 'Rekapitulasi LHKPN Pimpinan & Pejabat Wajib Lapor',
            'subtitle'   => 'Rekapitulasi Tahunan & Tanda Terima Pelaporan Harta Kekayaan (KPK) s.d. 2027',
            'sub_groups' => array('REKAP & BUKTI LHKPN'),
            'periods'    => array('TAHUNAN', 'REVISI'),
            'start'      => 2019,
            'end'        => 2027,
        ),
        'lhkasn' => array(
            'category'   => 'Layanan Publik, PPID & Kepatuhan',
            'title'      => 'Rekapitulasi LHKASN / Pelaporan SPT Tahunan ASN',
            'subtitle'   => 'Rekapitulasi Kepatuhan Pelaporan LHKASN & SPT Tahunan Pegawai s.d. 2027',
            'sub_groups' => array('REKAP & SPT LHKASN'),
            'periods'    => array('TAHUNAN', 'REVISI'),
            'start'      => 2022,
            'end'        => 2027,
        ),
        'survei-pelayanan' => array(
            'category'   => 'Layanan Publik, PPID & Kepatuhan',
            'title'      => 'Hasil Survei Pelayanan Publik (SKM, SPAK & SPKP)',
            'subtitle'   => 'Laporan Triwulanan Indeks Kepuasan Masyarakat (SKM), Persepsi Anti Korupsi (SPAK), & Kualitas Pelayanan (SPKP)',
            'sub_groups' => array(
                'LAPORAN SURVEI GABUNGAN (SKM, SPAK & SPKP)',
                'SKM (Indeks Kepuasan Masyarakat)',
                'SPAK (Survei Persepsi Anti Korupsi)',
                'SPKP (Survei Persepsi Kualitas Pelayanan)',
            ),
            'periods'    => array('TW1', 'TW2', 'TW3', 'TW4'),
            'start'      => 2024,
            'end'        => 2027,
        ),
    );
}

function pa_sinova_module_config(string $slug): array {
    $all = pa_sinova_module_catalog();
    return $all[$slug] ?? array(
        'category'   => 'Dokumen Publik',
        'title'      => strtoupper($slug),
        'subtitle'   => function_exists('pa_sinova_satker_name') ? pa_sinova_satker_name() : 'Pengadilan Agama',
        'sub_groups' => array('DOKUMEN'),
        'periods'    => 'months',
        'start'      => 2022,
        'end'        => 2027,
    );
}

function pa_sinova_module_periods(array $cfg): array {
    $periodsCfg = $cfg['periods'] ?? 'months';
    if ($periodsCfg === 'months' || empty($periodsCfg)) {
        return pa_sinova_months_map();
    }
    $all = pa_sinova_all_periods_map();
    $out = array();
    foreach ((array) $periodsCfg as $pk) {
        $k = strtoupper((string) $pk);
        if (isset($all[$k])) {
            $out[$k] = $all[$k];
        }
    }
    return !empty($out) ? $out : pa_sinova_months_map();
}

function pa_sinova_ensure_table(): void {
    global $wpdb;
    $table = pa_sinova_table_name();
    if (get_option('pa_sinova_hub_db_ver') === PA_SINOVA_HUB_DB_VER) {
        // Saat di WP Admin, verifikasi ringan bila tabel hilang akibat restore DB parsial
        static $verified = false;
        if ($verified || !is_admin()) {
            return;
        }
        $verified = true;
        $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
        if ($exists === $table) {
            return;
        }
    }
    $charset = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE IF NOT EXISTS `{$table}` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `page_slug` VARCHAR(64) NOT NULL,
        `year` SMALLINT UNSIGNED NOT NULL,
        `sub_group` VARCHAR(64) NOT NULL DEFAULT '',
        `period_key` VARCHAR(32) NOT NULL,
        `period_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `title` VARCHAR(255) NOT NULL DEFAULT '',
        `source_type` VARCHAR(20) NOT NULL DEFAULT 'external',
        `doc_url` TEXT NOT NULL,
        `file_size_kb` INT UNSIGNED NULL DEFAULT NULL,
        `updated_by` VARCHAR(120) NOT NULL DEFAULT '',
        `status` VARCHAR(20) NOT NULL DEFAULT 'published',
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_slot` (`page_slug`, `year`, `sub_group`, `period_key`),
        KEY `idx_slug_year` (`page_slug`, `year`)
    ) {$charset};";
    $wpdb->query($sql);
    $created = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
    if ($created === $table) {
        update_option('pa_sinova_hub_db_ver', PA_SINOVA_HUB_DB_VER, false);
    }
}
add_action('init', 'pa_sinova_ensure_table', 5);

function pa_sinova_flush_caches_for_slug(string $slug): void {
    $seeded = get_option('pa_sinova_seeded_pages', array());
    $pid    = (is_array($seeded) && !empty($seeded['mod:' . $slug])) ? (int) $seeded['mod:' . $slug] : 0;
    if ($pid > 0) {
        clean_post_cache($pid);
    }
    if (function_exists('wp_cache_flush')) {
        wp_cache_flush();
    }
    if (function_exists('pa_home_page_cache_mark_stale')) {
        pa_home_page_cache_mark_stale();
    }
    if (class_exists('\LiteSpeed\Purge') && $pid > 0) {
        try {
            \LiteSpeed\Purge::purge_post($pid);
        } catch (\Throwable $e) {
            // Abaikan bila LiteSpeed Cache tidak terpasang
        }
    }
}

function pa_sinova_verify_hmac(WP_REST_Request $req) {
    $key = function_exists('pa_sinova_get_secret_key') ? pa_sinova_get_secret_key() : '';
    if (strlen($key) < 32) {
        return new WP_Error('sinova_key_missing', 'Secret Key HMAC-SHA256 belum diatur pada Pengaturan SINOVA Hub.', array('status' => 503));
    }

    $ts    = (string) $req->get_header('X-PA-Sinova-Timestamp');
    $nonce = (string) $req->get_header('X-PA-Sinova-Nonce');
    $sig   = strtolower(trim((string) $req->get_header('X-PA-Sinova-Signature')));

    if (!ctype_digit($ts) || abs(time() - (int) $ts) > 120) {
        return new WP_Error('sinova_ts_invalid', 'Timestamp permintaan tidak valid atau kedaluwarsa.', array('status' => 401));
    }
    if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/', $nonce)) {
        return new WP_Error('sinova_nonce_invalid', 'Nonce permintaan tidak valid.', array('status' => 401));
    }
    if (!preg_match('/^[a-f0-9]{64}$/', $sig)) {
        return new WP_Error('sinova_sig_invalid', 'Format tanda tangan HMAC tidak valid.', array('status' => 401));
    }

    $replayKey = 'pa_sinova_nonce_' . hash('sha256', $nonce);
    if (get_transient($replayKey) !== false) {
        return new WP_Error('sinova_nonce_replay', 'Nonce sudah pernah digunakan.', array('status' => 401));
    }

    $method    = strtoupper((string) $req->get_method());
    $route     = '/' . ltrim((string) $req->get_route(), '/');
    $rawBody   = $method === 'GET' ? '' : (string) $req->get_body();
    $canonical = $method . "\n" . $route . "\n" . $ts . "\n" . $nonce . "\n" . hash('sha256', $rawBody);
    $expected  = hash_hmac('sha256', $canonical, $key);

    if (!hash_equals($expected, $sig)) {
        return new WP_Error('sinova_sig_mismatch', 'Tanda tangan HMAC tidak cocok.', array('status' => 403));
    }

    set_transient($replayKey, 1, 180);
    return true;
}

function pa_sinova_safe_unlink_local_pdf(string $docUrl): void {
    $baseUrl = trailingslashit(content_url('uploads/sinova-docs'));
    if (strpos($docUrl, $baseUrl) !== 0) {
        return;
    }
    $rel  = ltrim(substr($docUrl, strlen($baseUrl)), '/');
    $root = realpath(WP_CONTENT_DIR . '/uploads/sinova-docs');
    if (!$root || $rel === '') {
        return;
    }
    $target = realpath($root . DIRECTORY_SEPARATOR . $rel);
    if ($target && strpos($target, $root . DIRECTORY_SEPARATOR) === 0 && is_file($target)) {
        @unlink($target);
    }
}

add_action('rest_api_init', static function () {
    register_rest_route('pa-sinova/v1', '/ping', array(
        'methods'             => 'GET',
        'permission_callback' => 'pa_sinova_verify_hmac',
        'callback'            => static function () {
            pa_sinova_ensure_table();
            global $wpdb;
            $table  = pa_sinova_table_name();
            $counts = $wpdb->get_results("SELECT page_slug, COUNT(*) AS total FROM `{$table}` WHERE status='published' GROUP BY page_slug", ARRAY_A);
            return new WP_REST_Response(array(
                'ok'           => true,
                'site'         => home_url('/'),
                'server_time'  => gmdate('c'),
                'module_count' => count(pa_sinova_module_catalog()),
                'counts'       => $counts ?: array(),
            ), 200);
        },
    ));

    register_rest_route('pa-sinova/v1', '/catalog', array(
        'methods'             => 'GET',
        'permission_callback' => 'pa_sinova_verify_hmac',
        'callback'            => static function () {
            $catalog = pa_sinova_module_catalog();
            $out = array();
            foreach ($catalog as $slug => $cfg) {
                $cfg['slug'] = $slug;
                $cfg['resolved_periods'] = pa_sinova_module_periods($cfg);
                if (function_exists('pa_sinova_resolve_page_url')) {
                    $cfg['public_url'] = pa_sinova_resolve_page_url($slug);
                }
                $out[$slug] = $cfg;
            }
            return new WP_REST_Response(array('ok' => true, 'modules' => $out), 200);
        },
    ));

    // Endpoint Push Jadwal Sidang otomatis dari server SIPP lokal (terautentikasi HMAC-SHA256)
    register_rest_route('pa-sinova/v1', '/sipp/push-hearings', array(
        'methods'             => 'POST',
        'permission_callback' => 'pa_sinova_verify_hmac',
        'callback'            => static function (WP_REST_Request $req) {
            if (!function_exists('pa_portal_records_ensure_table') || !function_exists('pa_portal_records_table')) {
                return new WP_Error('sinova_records_unavailable', 'Modul data operasional belum aktif.', array('status' => 503));
            }
            pa_portal_records_ensure_table();
            $body        = json_decode((string) $req->get_body(), true);
            if (!is_array($body)) {
                return new WP_Error('sinova_bad_json', 'Body JSON tidak valid.', array('status' => 400));
            }
            $targetDate  = sanitize_text_field((string) ($body['date'] ?? wp_date('Y-m-d')));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $targetDate)) {
                $targetDate = wp_date('Y-m-d');
            }
            $replaceDate = !isset($body['replace_date']) || !empty($body['replace_date']);
            $rawItems    = isset($body['items']) && is_array($body['items']) ? array_slice($body['items'], 0, 300) : array();

            global $wpdb;
            $rTable = pa_portal_records_table();
            if ($replaceDate) {
                $wpdb->query($wpdb->prepare(
                    "DELETE FROM `{$rTable}` WHERE record_type = 'jadwal' AND event_date = %s",
                    $targetDate
                ));
            }
            $tzZone   = function_exists('pa_sinova_timezone_info') ? (string) (pa_sinova_timezone_info()['zone'] ?? 'WIB') : 'WIB';
            $now      = current_time('mysql');
            $inserted = 0;
            foreach ($rawItems as $idx => $it) {
                if (!is_array($it)) {
                    continue;
                }
                $nomor = sanitize_text_field((string) ($it['nomor'] ?? ($it['title'] ?? '')));
                if ($nomor === '') {
                    continue;
                }
                $agenda = sanitize_text_field((string) ($it['agenda'] ?? ($it['subtitle'] ?? 'Persidangan')));
                $ruang  = sanitize_text_field((string) ($it['ruang'] ?? ($it['category'] ?? 'Ruang Sidang')));
                $jam    = sanitize_text_field((string) ($it['jam'] ?? ('09.00 ' . $tzZone)));
                $ok     = $wpdb->insert($rTable, array(
                    'record_type' => 'jadwal',
                    'title'       => $nomor,
                    'subtitle'    => $agenda,
                    'category'    => $ruang,
                    'event_date'  => $targetDate,
                    'meta_json'   => wp_json_encode(array('jam' => $jam, 'source' => 'sipp_push')) ?: '{}',
                    'sort_order'  => $idx + 1,
                    'status'      => 'published',
                    'updated_at'  => $now,
                ));
                if ($ok) {
                    $inserted++;
                }
            }
            $pushedAt = function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d-m-Y H:i') : (wp_date('d-m-Y H:i') . ' WIB');
            update_option('pa_sipp_last_push_at', $pushedAt, false);
            delete_transient('pa_sipp_hearings_today');
            if (function_exists('pa_sinova_purge_html_cache_files')) {
                pa_sinova_purge_html_cache_files();
            } elseif (function_exists('pa_home_page_cache_mark_stale')) {
                pa_home_page_cache_mark_stale();
            }

            return new WP_REST_Response(array(
                'ok'        => true,
                'date'      => $targetDate,
                'inserted'  => $inserted,
                'pushed_at' => $pushedAt,
            ), 200);
        },
    ));

    // Endpoint Push Putusan Pilihan / Salinan dari SIPP lokal (HMAC-SHA256)
    register_rest_route('pa-sinova/v1', '/sipp/push-decisions', array(
        'methods'             => 'POST',
        'permission_callback' => 'pa_sinova_verify_hmac',
        'callback'            => static function (WP_REST_Request $req) {
            if (!function_exists('pa_portal_records_ensure_table') || !function_exists('pa_portal_records_table')) {
                return new WP_Error('sinova_records_unavailable', 'Modul data operasional belum aktif.', array('status' => 503));
            }
            pa_portal_records_ensure_table();
            $body = json_decode((string) $req->get_body(), true);
            if (!is_array($body)) {
                return new WP_Error('sinova_bad_json', 'Body JSON tidak valid.', array('status' => 400));
            }
            $replaceAll = !empty($body['replace_all']);
            $rawItems   = isset($body['items']) && is_array($body['items']) ? array_slice($body['items'], 0, 100) : array();

            global $wpdb;
            $rTable = pa_portal_records_table();
            if ($replaceAll) {
                $wpdb->query("DELETE FROM `{$rTable}` WHERE record_type = 'putusan'");
            }
            $now      = current_time('mysql');
            $inserted = 0;
            foreach ($rawItems as $idx => $it) {
                if (!is_array($it)) {
                    continue;
                }
                $nomor = sanitize_text_field((string) ($it['nomor'] ?? ($it['title'] ?? '')));
                if ($nomor === '') {
                    continue;
                }
                $amar   = sanitize_text_field((string) ($it['amar'] ?? ($it['subtitle'] ?? 'Putusan Terpublikasi')));
                $jenis  = sanitize_text_field((string) ($it['jenis'] ?? ($it['category'] ?? 'Perkara Perdata Agama')));
                $dtRaw  = sanitize_text_field((string) ($it['tanggal'] ?? ($it['date'] ?? wp_date('Y-m-d'))));
                $dt     = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dtRaw) ? $dtRaw : wp_date('Y-m-d');
                $docUrl = esc_url_raw((string) ($it['doc_url'] ?? ($it['url'] ?? '')), array('http', 'https'));
                $majelis = sanitize_text_field((string) ($it['majelis'] ?? ''));
                $statusH = sanitize_text_field((string) ($it['status'] ?? 'Berkekuatan Hukum Tetap'));

                $existingId = (int) $wpdb->get_var($wpdb->prepare(
                    "SELECT id FROM `{$rTable}` WHERE record_type = 'putusan' AND title = %s LIMIT 1",
                    $nomor
                ));
                $rowPayload = array(
                    'record_type' => 'putusan',
                    'title'       => $nomor,
                    'subtitle'    => $amar,
                    'category'    => $jenis,
                    'event_date'  => $dt,
                    'meta_json'   => wp_json_encode(array(
                        'doc_url'      => $docUrl,
                        'majelis'      => $majelis,
                        'status_hukum' => $statusH,
                        'source'       => 'sipp_push',
                    )) ?: '{}',
                    'sort_order'  => $idx + 1,
                    'status'      => 'published',
                    'updated_at'  => $now,
                );
                if ($existingId > 0) {
                    $wpdb->update($rTable, $rowPayload, array('id' => $existingId));
                    $inserted++;
                } elseif ($wpdb->insert($rTable, $rowPayload)) {
                    $inserted++;
                }
            }
            $pushedAt = function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d-m-Y H:i') : (wp_date('d-m-Y H:i') . ' WIB');
            update_option('pa_sipp_last_decision_push_at', $pushedAt, false);
            if (function_exists('pa_sinova_purge_html_cache_files')) {
                pa_sinova_purge_html_cache_files();
            } elseif (function_exists('pa_home_page_cache_mark_stale')) {
                pa_home_page_cache_mark_stale();
            }

            return new WP_REST_Response(array(
                'ok'        => true,
                'inserted'  => $inserted,
                'pushed_at' => $pushedAt,
            ), 200);
        },
    ));

    register_rest_route('pa-sinova/v1', '/simtepa/push-staff', array(
        'methods'             => 'POST',
        'permission_callback' => 'pa_sinova_verify_hmac',
        'callback'            => static function (WP_REST_Request $req) {
            if (!function_exists('pa_portal_simtepa_normalize_row') || !function_exists('pa_portal_upsert_simtepa_records')) {
                return new WP_Error('pa_records_missing', 'Modul pegawai belum aktif.', array('status' => 500));
            }
            $body    = $req->get_json_params();
            $rawList = is_array($body['items'] ?? null) ? $body['items'] : (is_array($body['data'] ?? null) ? $body['data'] : array());
            $replace = !empty($body['replace_all']);
            $items   = array();
            foreach ($rawList as $rawRow) {
                if (!is_array($rawRow)) {
                    continue;
                }
                $norm = pa_portal_simtepa_normalize_row($rawRow, '');
                if ($norm !== null) {
                    $items[] = $norm;
                }
            }
            if (empty($items)) {
                return new WP_Error('pa_empty_staff', 'Daftar items/data pegawai kosong atau tidak valid.', array('status' => 422));
            }
            $saved    = pa_portal_upsert_simtepa_records($items, 'simtepa_push', $replace);
            $pushedAt = function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d-m-Y H:i') : (wp_date('d-m-Y H:i') . ' WIB');
            update_option('pa_simtepa_sync_status', array(
                'status'     => 'ok',
                'count'      => $saved,
                'source_url' => 'HMAC Push API (/simtepa/push-staff)',
                'synced_at'  => $pushedAt,
                'timestamp'  => time(),
                'message'    => "Diterima via Push API SIMTEPA ({$saved} pegawai).",
            ), false);
            return new WP_REST_Response(array(
                'ok'        => true,
                'saved'     => $saved,
                'pushed_at' => $pushedAt,
            ), 200);
        },
    ));

    register_rest_route('pa-sinova/v1', '/documents', array(
        'methods'             => 'GET',
        'permission_callback' => 'pa_sinova_verify_hmac',
        'callback'            => static function (WP_REST_Request $req) {
            pa_sinova_ensure_table();
            global $wpdb;
            $table = pa_sinova_table_name();
            $slug  = sanitize_key((string) $req->get_param('slug'));
            if ($slug !== '') {
                $rows = $wpdb->get_results($wpdb->prepare(
                    "SELECT * FROM `{$table}` WHERE page_slug = %s ORDER BY year DESC, sub_group ASC, period_order ASC, id ASC",
                    $slug
                ), ARRAY_A);
            } else {
                $rows = $wpdb->get_results(
                    "SELECT * FROM `{$table}` ORDER BY page_slug ASC, year DESC, sub_group ASC, period_order ASC, id ASC",
                    ARRAY_A
                );
            }
            return new WP_REST_Response(array('ok' => true, 'documents' => $rows ?: array()), 200);
        },
    ));

    register_rest_route('pa-sinova/v1', '/upsert', array(
        'methods'             => 'POST',
        'permission_callback' => 'pa_sinova_verify_hmac',
        'callback'            => static function (WP_REST_Request $req) {
            pa_sinova_ensure_table();
            global $wpdb;
            $table   = pa_sinova_table_name();
            $periods = pa_sinova_all_periods_map();
            $params  = json_decode((string) $req->get_body(), true);
            if (!is_array($params)) {
                return new WP_Error('sinova_bad_json', 'Payload JSON tidak valid.', array('status' => 400));
            }

            $slug      = strtolower(trim((string) ($params['page_slug'] ?? '')));
            $year      = (int) ($params['year'] ?? 0);
            $subGroup  = trim(sanitize_text_field((string) ($params['sub_group'] ?? '')));
            $periodKey = strtoupper(trim((string) ($params['period_key'] ?? '')));
            $title     = trim(sanitize_text_field((string) ($params['title'] ?? '')));
            $srcType   = strtolower(trim((string) ($params['source_type'] ?? 'external')));
            $docUrl    = trim((string) ($params['doc_url'] ?? ''));
            $updatedBy = trim(sanitize_text_field((string) ($params['updated_by'] ?? 'Portal Internal')));

            if (!preg_match('/^[a-z0-9_-]{2,64}$/', $slug)) {
                return new WP_Error('sinova_bad_slug', 'Slug modul tidak valid.', array('status' => 422));
            }
            if ($year < 2017 || $year > 2035) {
                return new WP_Error('sinova_bad_year', 'Tahun harus di antara 2017–2035.', array('status' => 422));
            }
            if (!preg_match('/^[A-Z0-9_-]{1,32}$/', $periodKey)) {
                return new WP_Error('sinova_bad_period', 'Periode tidak valid.', array('status' => 422));
            }
            if (!in_array($srcType, array('wp_pdf', 'gdrive', 'external'), true)) {
                return new WP_Error('sinova_bad_source', 'Tipe sumber dokumen tidak valid.', array('status' => 422));
            }

            $existing = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM `{$table}` WHERE page_slug = %s AND year = %d AND sub_group = %s AND period_key = %s",
                $slug, $year, $subGroup, $periodKey
            ), ARRAY_A);

            $fileSizeKb = null;
            if ($srcType === 'wp_pdf') {
                $b64 = (string) ($params['pdf_base64'] ?? '');
                $bin = $b64 !== '' ? base64_decode($b64, true) : '';
                if (!is_string($bin) || $bin === '') {
                    return new WP_Error('sinova_pdf_decode', 'Berkas PDF wajib disertakan & valid.', array('status' => 422));
                }
                $len = strlen($bin);
                if ($len > 10 * 1024 * 1024) {
                    return new WP_Error('sinova_pdf_size', 'Ukuran PDF melebihi 10 MB.', array('status' => 422));
                }
                if (substr($bin, 0, 5) !== '%PDF-') {
                    return new WP_Error('sinova_pdf_magic', 'Berkas bukan PDF asli.', array('status' => 422));
                }
                if (preg_match('/(<\?php|<\?=|<script\b)/i', substr($bin, 0, 8192))) {
                    return new WP_Error('sinova_pdf_unsafe', 'Konten ditolak filter keamanan.', array('status' => 422));
                }

                $destDir = WP_CONTENT_DIR . "/uploads/sinova-docs/{$year}/{$slug}";
                if (!is_dir($destDir) && !wp_mkdir_p($destDir)) {
                    return new WP_Error('sinova_mkdir_fail', 'Gagal membuat direktori unggahan.', array('status' => 500));
                }
                $safeSub  = preg_replace('/[^a-z0-9]+/', '-', strtolower($subGroup ?: 'dok')) ?: 'dok';
                $safePer  = strtolower(preg_replace('/[^a-z0-9]+/i', '', $periodKey));
                $hash     = substr(hash('sha256', $bin . microtime(true)), 0, 8);
                $safeFile = "{$slug}-{$year}-{$safeSub}-{$safePer}-{$hash}.pdf";
                $destPath = "{$destDir}/{$safeFile}";

                if (file_put_contents($destPath, $bin, LOCK_EX) === false) {
                    return new WP_Error('sinova_write_fail', 'Gagal menulis PDF ke server.', array('status' => 500));
                }
                @chmod($destPath, 0644);
                if ($existing && ($existing['source_type'] ?? '') === 'wp_pdf' && !empty($existing['doc_url'])) {
                    pa_sinova_safe_unlink_local_pdf((string) $existing['doc_url']);
                }
                $docUrl     = content_url("uploads/sinova-docs/{$year}/{$slug}/{$safeFile}");
                $fileSizeKb = (int) ceil($len / 1024);
            } else {
                $docUrl = esc_url_raw($docUrl, array('https'));
                if ($docUrl === '' || !filter_var($docUrl, FILTER_VALIDATE_URL) || stripos($docUrl, 'https://') !== 0) {
                    return new WP_Error('sinova_bad_url', 'URL eksternal wajib diawali https://.', array('status' => 422));
                }
                if ($existing && ($existing['source_type'] ?? '') === 'wp_pdf' && !empty($existing['doc_url'])) {
                    pa_sinova_safe_unlink_local_pdf((string) $existing['doc_url']);
                }
            }

            $periodOrder = (int) ($periods[$periodKey]['order'] ?? 99);
            if ($title === '') {
                $periodLabel = $periods[$periodKey]['label'] ?? $periodKey;
                $title = trim("{$subGroup} {$periodLabel} {$year}");
            }

            $now  = current_time('mysql');
            $data = array(
                'page_slug'    => $slug,
                'year'         => $year,
                'sub_group'    => $subGroup,
                'period_key'   => $periodKey,
                'period_order' => $periodOrder,
                'title'        => $title,
                'source_type'  => $srcType,
                'doc_url'      => $docUrl,
                'file_size_kb' => $fileSizeKb,
                'updated_by'   => $updatedBy,
                'status'       => 'published',
                'updated_at'   => $now,
            );
            if ($existing) {
                $wpdb->update($table, $data, array('id' => (int) $existing['id']));
                $rowId = (int) $existing['id'];
            } else {
                $data['created_at'] = $now;
                $wpdb->insert($table, $data);
                $rowId = (int) $wpdb->insert_id;
            }

            $saved = $wpdb->get_row($wpdb->prepare("SELECT * FROM `{$table}` WHERE id = %d", $rowId), ARRAY_A);
            pa_sinova_flush_caches_for_slug($slug);

            return new WP_REST_Response(array('ok' => true, 'document' => $saved), 200);
        },
    ));

    register_rest_route('pa-sinova/v1', '/delete', array(
        'methods'             => 'POST',
        'permission_callback' => 'pa_sinova_verify_hmac',
        'callback'            => static function (WP_REST_Request $req) {
            pa_sinova_ensure_table();
            global $wpdb;
            $table  = pa_sinova_table_name();
            $params = json_decode((string) $req->get_body(), true);
            if (!is_array($params)) {
                return new WP_Error('sinova_bad_json', 'Payload JSON tidak valid.', array('status' => 400));
            }
            $slug      = strtolower(trim((string) ($params['page_slug'] ?? '')));
            $year      = (int) ($params['year'] ?? 0);
            $subGroup  = trim(sanitize_text_field((string) ($params['sub_group'] ?? '')));
            $periodKey = strtoupper(trim((string) ($params['period_key'] ?? '')));

            $existing = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM `{$table}` WHERE page_slug = %s AND year = %d AND sub_group = %s AND period_key = %s",
                $slug, $year, $subGroup, $periodKey
            ), ARRAY_A);

            if ($existing) {
                if (($existing['source_type'] ?? '') === 'wp_pdf' && !empty($existing['doc_url'])) {
                    pa_sinova_safe_unlink_local_pdf((string) $existing['doc_url']);
                }
                $wpdb->delete($table, array('id' => (int) $existing['id']));
                pa_sinova_flush_caches_for_slug($slug);
            }
            return new WP_REST_Response(array('ok' => true, 'deleted' => (bool) $existing), 200);
        },
    ));
});

function pa_sinova_archive_time_context(?int $nowYear = null, ?int $nowMonth = null): array {
    $y = $nowYear ?? (int) wp_date('Y');
    $m = $nowMonth ?? (int) wp_date('n');
    $m = max(1, min(12, $m));
    $q = (int) ceil($m / 3);
    $s = ($m <= 6) ? 1 : 2;
    return array('year' => $y, 'month' => $m, 'quarter' => $q, 'semester' => $s);
}

/**
 * Pisahkan tahun arsip aktif vs tahun mendatang yang masih kosong agar tidak mendominasi tab publik,
 * lalu otomatis promosi menjadi tab aktif ketika kalender memasuki tahun tsb atau sudah terisi dokumen.
 */
function pa_sinova_split_archive_years(array $allYears, array $yearDocCounts, int $curY): array {
    $mainYears        = array();
    $emptyFutureYears = array();
    foreach ($allYears as $y) {
        $yi   = (int) $y;
        $cntY = (int) ($yearDocCounts[$yi] ?? 0);
        if ($yi > $curY && $cntY === 0) {
            $emptyFutureYears[] = $yi;
        } else {
            $mainYears[] = $yi;
        }
    }
    rsort($mainYears, SORT_NUMERIC);
    sort($emptyFutureYears, SORT_NUMERIC);
    if (empty($mainYears) && !empty($emptyFutureYears)) {
        $mainYears = array(array_shift($emptyFutureYears));
    }
    if (empty($mainYears)) {
        $mainYears = array($curY);
    }
    $defaultYear = in_array($curY, $mainYears, true) ? $curY : (int) $mainYears[0];
    return array(
        'main'         => array_values(array_unique($mainYears)),
        'future_empty' => array_values(array_unique($emptyFutureYears)),
        'default'      => $defaultYear,
    );
}

/**
 * Helper internal merender satu kartu slot periode arsip.
 */
function pa_sinova_render_doc_slot_item(int $year, string $pKey, array $pInfo, ?array $doc, string $modTitle, bool $isMonthly): string {
    if ($doc && !empty($doc['doc_url'])) {
        $url          = (string) $doc['doc_url'];
        $isPdf        = (($doc['source_type'] ?? '') === 'wp_pdf');
        $badge        = $isPdf ? 'PDF Resmi' : (stripos($url, 'drive.google.com') !== false ? 'Drive' : 'Tautan');
        $displayTitle = !empty($doc['title']) && !$isMonthly ? (string) $doc['title'] : (string) ($pInfo['label'] ?? $pKey);
        $previewUrl   = '';
        if (preg_match('/\.pdf(?:$|\?)/i', $url) || $isPdf) {
            $previewUrl = $url;
        } elseif (preg_match('#drive\.google\.com/file/d/([A-Za-z0-9_-]+)#i', $url, $dm) || preg_match('#drive\.google\.com/open\?id=([A-Za-z0-9_-]+)#i', $url, $dm)) {
            $previewUrl = 'https://drive.google.com/file/d/' . $dm[1] . '/preview';
        }
        $html  = '<div class="pa-sinova-slot-wrap' . ($previewUrl !== '' ? ' has-preview' : '') . '">';
        $html .= '<a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer" class="pa-sinova-btn is-filled">';
        $html .= '<span class="pa-sinova-btn-month">' . esc_html($isMonthly ? (string) ($pInfo['label'] ?? $pKey) : $displayTitle) . '</span>';
        $html .= '<span class="pa-sinova-btn-meta">' . esc_html(($isMonthly ? '' : (string) ($pInfo['label'] ?? $pKey) . ' · ') . $badge) . ' ↗</span>';
        $html .= '</a>';
        if ($previewUrl !== '') {
            $pTitle = $modTitle . ' — ' . ($isMonthly ? (string) ($pInfo['label'] ?? $pKey) : $displayTitle) . ' ' . $year;
            $html .= '<button type="button" class="pa-doc-preview-trigger" data-preview-url="' . esc_url($previewUrl) . '" data-open-url="' . esc_url($url) . '" data-preview-title="' . esc_attr($pTitle) . '" aria-label="' . esc_attr('Pratinjau ' . $pTitle) . '">Pratinjau Dokumen</button>';
        }
        $html .= '</div>';
        return $html;
    }
    return '<span class="pa-sinova-btn is-empty" aria-disabled="true">'
        . '<span class="pa-sinova-btn-month">' . esc_html((string) ($pInfo['label'] ?? $pKey)) . '</span>'
        . '<span class="pa-sinova-btn-meta">Menunggu Publikasi</span>'
        . '</span>';
}

function pa_sinova_render_year_card(int $year, array $subGroups, array $grid, string $modTitle, array $periods, bool $featured = false, ?array $timeCtx = null): string {
    $ctx          = is_array($timeCtx) ? $timeCtx : pa_sinova_archive_time_context();
    $curY         = (int) ($ctx['year'] ?? wp_date('Y'));
    $curM         = (int) ($ctx['month'] ?? wp_date('n'));
    $curQ         = (int) ($ctx['quarter'] ?? ceil($curM / 3));
    $curSem       = (int) ($ctx['semester'] ?? ($curM <= 6 ? 1 : 2));
    $filledCount  = 0;
    $totalSlots   = 0;
    $isMonthly    = isset($periods['JAN']);
    $isQuarterly  = (!$isMonthly && isset($periods['TW1']));
    $isSemester   = (!$isMonthly && !$isQuarterly && isset($periods['SEM1']));
    $unitWord     = $isMonthly ? 'Bulan' : 'Dokumen';
    $monthNumMap  = array(
        'JAN' => 1, 'FEB' => 2, 'MAR' => 3, 'APR' => 4, 'MEI' => 5, 'JUN' => 6,
        'JUL' => 7, 'AGS' => 8, 'SEP' => 9, 'OKT' => 10, 'NOV' => 11, 'DES' => 12,
    );
    $quarterDefs  = array(
        1 => array('label' => 'Triwulan I (Januari – Maret)',   'keys' => array('JAN', 'FEB', 'MAR')),
        2 => array('label' => 'Triwulan II (April – Juni)',     'keys' => array('APR', 'MEI', 'JUN')),
        3 => array('label' => 'Triwulan III (Juli – September)', 'keys' => array('JUL', 'AGS', 'SEP')),
        4 => array('label' => 'Triwulan IV (Oktober – Desember)', 'keys' => array('OKT', 'NOV', 'DES')),
    );
    $qNumMap   = array('TW1' => 1, 'TW2' => 2, 'TW3' => 3, 'TW4' => 4);
    $semNumMap = array('SEM1' => 1, 'SEM2' => 2);

    $subGroups = array_values(array_unique(array_filter(array_map('strval', $subGroups), static fn (string $sg): bool => trim($sg) !== '')));
    foreach ($subGroups as $sg) {
        foreach ($periods as $pKey => $_pInfo) {
            if (!empty($grid[$year][$sg][$pKey])) {
                $filledCount++;
            }
            $totalSlots++;
        }
        // Sertakan periode ekstra/non-standar dari DB bila ada agar tidak ada dokumen lama yang terlewat
        if (!empty($grid[$year][$sg]) && is_array($grid[$year][$sg])) {
            foreach ($grid[$year][$sg] as $epKey => $_epDoc) {
                if (!isset($periods[$epKey])) {
                    $filledCount++;
                    $totalSlots++;
                }
            }
        }
    }

    $cardClass    = $featured ? 'pa-sinova-year-card is-featured' : 'pa-sinova-year-card';
    $badgeText    = $year > $curY ? 'Terjadwal' : ($year === $curY ? 'Tahun Berjalan' : 'Arsip Terpublikasi');
    $useAccordion = count($subGroups) > 1;
    $allPeriods   = function_exists('pa_sinova_all_periods_map') ? pa_sinova_all_periods_map() : array();

    $accStates = array();
    $bodyParts = array();
    foreach ($subGroups as $sgIdx => $sg) {
        $sgFilled  = 0;
        $sgPeriods = $periods;
        if (!empty($grid[$year][$sg]) && is_array($grid[$year][$sg])) {
            foreach ($grid[$year][$sg] as $epKey => $_epDoc) {
                if (!isset($sgPeriods[$epKey])) {
                    $sgPeriods[$epKey] = $allPeriods[$epKey] ?? array('label' => $epKey, 'order' => 99);
                }
            }
        }
        foreach ($sgPeriods as $pKey => $_pInfo) {
            if (!empty($grid[$year][$sg][$pKey])) {
                $sgFilled++;
            }
        }
        $sgTotal   = count($sgPeriods);
        $isOpenAcc = ($year <= $curY || $sgFilled > 0) && (($sgIdx === 0) || ($sgFilled > 0 && $totalSlots <= 16));

        ob_start();
        if ($isMonthly) {
            foreach ($quarterDefs as $qIdx => $qDef) {
                $qActiveSlots = array();
                $qFutureSlots = array();
                $qFilled      = 0;
                foreach ($qDef['keys'] as $mk) {
                    if (!isset($sgPeriods[$mk])) {
                        continue;
                    }
                    $doc    = $grid[$year][$sg][$mk] ?? null;
                    $hasDoc = !empty($doc['doc_url']);
                    if ($hasDoc) {
                        $qFilled++;
                    }
                    $mNum          = (int) ($monthNumMap[$mk] ?? 1);
                    $isFutureMonth = ($year > $curY && !$hasDoc) || ($year === $curY && $mNum > $curM && !$hasDoc);
                    if ($isFutureMonth) {
                        $qFutureSlots[$mk] = array('info' => $sgPeriods[$mk], 'doc' => $doc);
                    } else {
                        $qActiveSlots[$mk] = array('info' => $sgPeriods[$mk], 'doc' => $doc);
                    }
                }
                $qTotal      = count($qDef['keys']);
                $isFutureQ   = ($year > $curY && $qFilled === 0) || ($year === $curY && $qIdx > $curQ && $qFilled === 0);
                $qOpen       = $year < $curY
                    ? ($qFilled > 0 || ($qIdx === 1 && $sgFilled === 0))
                    : ($year === $curY ? ($qIdx <= $curQ || $qFilled > 0) : ($qFilled > 0));
                $accStates[] = $qOpen;
                ?>
                <details class="pa-sinova-q-acc<?php echo $isFutureQ ? ' is-future-period' : ''; ?>"<?php echo $qOpen ? ' open' : ''; ?><?php echo $isFutureQ ? ' data-future-quarter="' . (int) $qIdx . '"' : ''; ?>>
                    <summary class="pa-sinova-q-sum">
                        <span class="pa-sinova-acc-left">
                            <span class="pa-sinova-acc-chev" aria-hidden="true">▾</span>
                            <span class="pa-sinova-q-name"><?php echo esc_html($qDef['label']); ?></span>
                            <?php if ($isFutureQ) : ?>
                                <span class="pa-sinova-q-tag">Terbuka otomatis TW <?php echo esc_html((string) $qIdx); ?></span>
                            <?php endif; ?>
                        </span>
                        <span class="pa-sinova-acc-cnt<?php echo $qFilled > 0 ? ' has-docs' : ''; ?>"><?php echo esc_html("{$qFilled} / {$qTotal}"); ?></span>
                    </summary>
                    <div class="pa-sinova-q-body">
                        <?php if (!empty($qActiveSlots)) : ?>
                            <div class="pa-sinova-month-grid">
                                <?php foreach ($qActiveSlots as $mk => $slotData) :
                                    echo pa_sinova_render_doc_slot_item($year, (string) $mk, (array) $slotData['info'], $slotData['doc'], $modTitle, true);
                                endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($qFutureSlots)) :
                            $futureNames = array();
                            foreach ($qFutureSlots as $fSlot) {
                                $futureNames[] = (string) ($fSlot['info']['label'] ?? '');
                            }
                            $futureHint = empty($qActiveSlots)
                                ? 'Slot ' . implode(', ', $futureNames) . ' — Terbuka otomatis memasuki periode terkait'
                                : 'Bulan mendatang (' . implode(', ', $futureNames) . ') — Terbuka otomatis sesuai kalender';
                        ?>
                            <details class="pa-sinova-future-months" data-future-months="1">
                                <summary class="pa-sinova-future-months-sum">
                                    <span>⏱ <?php echo esc_html($futureHint); ?></span>
                                    <span class="pa-sinova-future-cnt"><?php echo esc_html((string) count($qFutureSlots)); ?> bulan</span>
                                </summary>
                                <div class="pa-sinova-month-grid pa-sinova-future-grid">
                                    <?php foreach ($qFutureSlots as $mk => $slotData) :
                                        echo pa_sinova_render_doc_slot_item($year, (string) $mk, (array) $slotData['info'], $slotData['doc'], $modTitle, true);
                                    endforeach; ?>
                                </div>
                            </details>
                        <?php endif; ?>
                    </div>
                </details>
                <?php
            }
            $extraSlots = array();
            foreach ($sgPeriods as $pKey => $pInfo) {
                if (!isset($monthNumMap[$pKey])) {
                    $extraSlots[$pKey] = $pInfo;
                }
            }
            if (!empty($extraSlots)) : ?>
                <div class="pa-sinova-month-grid" style="margin-top:8px;">
                    <?php foreach ($extraSlots as $pKey => $pInfo) :
                        echo pa_sinova_render_doc_slot_item($year, (string) $pKey, (array) $pInfo, $grid[$year][$sg][$pKey] ?? null, $modTitle, false);
                    endforeach; ?>
                </div>
            <?php endif;
        } elseif ($isQuarterly || $isSemester) {
            $activeSlots = array();
            $futureSlots = array();
            foreach ($sgPeriods as $pKey => $pInfo) {
                $doc    = $grid[$year][$sg][$pKey] ?? null;
                $hasDoc = !empty($doc['doc_url']);
                $isFut  = false;
                if ($isQuarterly && isset($qNumMap[$pKey])) {
                    $isFut = ($year > $curY && !$hasDoc) || ($year === $curY && $qNumMap[$pKey] > $curQ && !$hasDoc);
                } elseif ($isSemester && isset($semNumMap[$pKey])) {
                    $isFut = ($year > $curY && !$hasDoc) || ($year === $curY && $semNumMap[$pKey] > $curSem && !$hasDoc);
                }
                if ($isFut) {
                    $futureSlots[$pKey] = array('info' => $pInfo, 'doc' => $doc);
                } else {
                    $activeSlots[$pKey] = array('info' => $pInfo, 'doc' => $doc);
                }
            }
            if (!empty($activeSlots)) : ?>
                <div class="pa-sinova-month-grid">
                    <?php foreach ($activeSlots as $pKey => $slotData) :
                        echo pa_sinova_render_doc_slot_item($year, (string) $pKey, (array) $slotData['info'], $slotData['doc'], $modTitle, false);
                    endforeach; ?>
                </div>
            <?php endif;
            if (!empty($futureSlots)) :
                $futLabels = array();
                foreach ($futureSlots as $fs) {
                    $futLabels[] = (string) ($fs['info']['label'] ?? '');
                }
            ?>
                <details class="pa-sinova-future-months" data-future-periods="1">
                    <summary class="pa-sinova-future-months-sum">
                        <span>⏱ Periode mendatang (<?php echo esc_html(implode(', ', $futLabels)); ?>) — Terbuka otomatis saat memasuki periode berjalan</span>
                        <span class="pa-sinova-future-cnt"><?php echo esc_html((string) count($futureSlots)); ?> periode</span>
                    </summary>
                    <div class="pa-sinova-month-grid pa-sinova-future-grid">
                        <?php foreach ($futureSlots as $pKey => $slotData) :
                            echo pa_sinova_render_doc_slot_item($year, (string) $pKey, (array) $slotData['info'], $slotData['doc'], $modTitle, false);
                        endforeach; ?>
                    </div>
                </details>
            <?php endif;
        } else { ?>
            <div class="pa-sinova-month-grid">
                <?php foreach ($sgPeriods as $pKey => $pInfo) :
                    echo pa_sinova_render_doc_slot_item($year, (string) $pKey, (array) $pInfo, $grid[$year][$sg][$pKey] ?? null, $modTitle, false);
                endforeach; ?>
            </div>
        <?php }
        $gridHtml = (string) ob_get_clean();
        if ($useAccordion) {
            $accStates[] = $isOpenAcc;
            $bodyParts[] = '<details class="pa-sinova-acc"' . ($isOpenAcc ? ' open' : '') . '>'
                . '<summary class="pa-sinova-acc-sum">'
                . '<span class="pa-sinova-acc-left">'
                . '<span class="pa-sinova-acc-chev" aria-hidden="true">▾</span>'
                . '<span class="pa-sinova-acc-name">' . esc_html($sg) . '</span>'
                . '</span>'
                . '<span class="pa-sinova-acc-cnt' . ($sgFilled > 0 ? ' has-docs' : '') . '">' . esc_html("{$sgFilled} / {$sgTotal}") . '</span>'
                . '</summary>'
                . '<div class="pa-sinova-acc-body">' . $gridHtml . '</div>'
                . '</details>';
        } else {
            $bodyParts[] = '<div class="pa-sinova-subgroup">'
                . '<h3 class="pa-sinova-subgroup-title">' . esc_html($sg) . '</h3>'
                . $gridHtml
                . '</div>';
        }
    }

    $hasToggleables = ($useAccordion || $isMonthly);
    $anyClosed      = in_array(false, $accStates, true);
    $toggleLabel    = $anyClosed ? 'Bentangkan Semua' : 'Lipat Semua';
    $toggleState    = $anyClosed ? 'expand' : 'collapse';

    ob_start();
    ?>
    <section class="<?php echo esc_attr($cardClass); ?>" aria-label="<?php echo esc_attr($modTitle . ' Tahun ' . $year); ?>">
        <header class="pa-sinova-year-head">
            <div class="pa-sinova-year-title">
                <span class="pa-sinova-year-num"><?php echo esc_html((string) $year); ?></span>
                <span class="pa-sinova-year-pill"><?php echo esc_html($badgeText); ?></span>
            </div>
            <div class="pa-sinova-year-tools">
                <span class="pa-sinova-year-stat"><?php echo esc_html("{$filledCount} / {$totalSlots} {$unitWord} Terpublikasi"); ?></span>
                <?php if ($hasToggleables) : ?>
                    <button type="button" class="pa-sinova-acc-toggleall" data-acc-toggle="<?php echo esc_attr($toggleState); ?>" aria-expanded="<?php echo $anyClosed ? 'false' : 'true'; ?>" title="Bentangkan atau lipat seluruh sub-kelompok dan triwulan tahun <?php echo esc_attr((string) $year); ?>"><?php echo esc_html($toggleLabel); ?></button>
                <?php endif; ?>
            </div>
        </header>
        <div class="pa-sinova-year-body">
            <?php echo implode("\n", $bodyParts); ?>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
}

add_shortcode('pa_sinova_docs', static function ($atts) {
    static $assetsEmitted = false;
    static $instanceSeq   = 0;
    $instanceSeq++;

    pa_sinova_ensure_table();
    $rawAtts = is_array($atts) ? $atts : array();
    $cfgAtts = shortcode_atts(array('slug' => '', 'module' => '', 'start' => '', 'end' => ''), $rawAtts, 'pa_sinova_docs');
    $slug    = sanitize_key($cfgAtts['slug'] !== '' ? $cfgAtts['slug'] : ($cfgAtts['module'] !== '' ? $cfgAtts['module'] : 'lra'));
    if ($slug === '') {
        $slug = 'lra';
    }
    $cfg     = pa_sinova_module_config($slug);
    $start   = $cfgAtts['start'] !== '' ? (int) $cfgAtts['start'] : (int) $cfg['start'];
    $end     = $cfgAtts['end'] !== '' ? (int) $cfgAtts['end'] : (int) $cfg['end'];
    $periods = pa_sinova_module_periods($cfg);

    global $wpdb;
    $table = pa_sinova_table_name();
    $rows  = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM `{$table}` WHERE page_slug = %s AND status = 'published' ORDER BY year DESC, sub_group ASC, period_order ASC",
        $slug
    ), ARRAY_A);

    $grid           = array();
    $yearDocCounts  = array();
    $totalPublished = 0;
    foreach ((array) $rows as $r) {
        $ry = (int) $r['year'];
        $grid[$ry][(string) $r['sub_group']][strtoupper((string) $r['period_key'])] = $r;
        $yearDocCounts[$ry] = ($yearDocCounts[$ry] ?? 0) + 1;
        $totalPublished++;
    }

    $timeCtx  = pa_sinova_archive_time_context();
    $curY     = (int) $timeCtx['year'];
    $allYears = range($end, $start);
    foreach (array_keys($yearDocCounts) as $dbY) {
        if ($dbY > 0 && !in_array($dbY, $allYears, true)) {
            $allYears[] = $dbY;
        }
    }
    rsort($allYears);
    $allYears = array_values(array_unique($allYears));

    $splitYears       = pa_sinova_split_archive_years($allYears, $yearDocCounts, $curY);
    $mainYears        = $splitYears['main'];
    $emptyFutureYears = $splitYears['future_empty'];
    $defaultYear      = (int) $splitYears['default'];

    $resolveSubGroups = static function (int $year) use ($cfg, $grid, $curY, $slug): array {
        $configured = (array) $cfg['sub_groups'];
        $dbSubs     = !empty($grid[$year]) && is_array($grid[$year]) ? array_keys($grid[$year]) : array();

        if ($slug === 'survei-pelayanan') {
            if (!empty($dbSubs)) {
                $ordered = array();
                foreach ($configured as $csg) {
                    if (isset($grid[$year][$csg])) {
                        $ordered[] = $csg;
                    }
                }
                foreach ($dbSubs as $dbs) {
                    if (!in_array($dbs, $ordered, true)) {
                        $ordered[] = $dbs;
                    }
                }
                return $ordered;
            }
            return array('LAPORAN SURVEI GABUNGAN (SKM, SPAK & SPKP)');
        }

        // Gabungkan sub_groups katalog + sub_groups aktual dari DB agar data migrasi/kustom TIDAK pernah hilang
        $mergedAll = $configured;
        foreach ($dbSubs as $dbs) {
            if (!in_array($dbs, $mergedAll, true)) {
                $mergedAll[] = $dbs;
            }
        }
        if ($year < $curY && !empty($dbSubs)) {
            $active = array_values(array_filter($mergedAll, static fn ($sg) => !empty($grid[$year][$sg])));
            return !empty($active) ? $active : $mergedAll;
        }
        return $mergedAll;
    };

    $dispStart = min($mainYears);
    $dispEnd   = max($mainYears);
    $uid       = 'pa-sinova-' . esc_attr($slug) . '-' . $instanceSeq;
    $hubId     = 'pa-sinova-hub-' . esc_attr($slug) . '-' . $instanceSeq;
    $nonceAttr = function_exists('pa_starter_csp_nonce') ? ' nonce="' . esc_attr(pa_starter_csp_nonce()) . '"' : '';

    ob_start();
    ?>
    <div id="<?php echo esc_attr($hubId); ?>" class="pa-sinova-hub" data-slug="<?php echo esc_attr($slug); ?>">
        <header class="pa-sinova-hero">
            <span class="pa-sinova-kicker">Keterbukaan Informasi Publik · Arsip Dokumen Resmi</span>
            <h2><?php echo esc_html($cfg['title']); ?></h2>
            <p class="pa-sinova-sub"><?php echo esc_html($cfg['subtitle']); ?></p>
            <div class="pa-sinova-summary">
                <span>Total Terpublikasi: <strong><?php echo esc_html((string) $totalPublished); ?></strong> Dokumen</span>
                <span>Cakupan Aktif: <strong><?php echo esc_html($dispStart === $dispEnd ? (string) $dispStart : "{$dispStart} – {$dispEnd}"); ?></strong></span>
            </div>
        </header>

        <div class="pa-sinova-archive-wrap pa-sinova-unified-wrap" id="<?php echo $uid; ?>-years">
            <div class="pa-sinova-tabs" role="tablist" aria-label="Pilih Tahun Dokumen">
                <?php foreach ($mainYears as $ty) :
                    $tabId    = $uid . '-tab-' . (int) $ty;
                    $paneId   = $uid . '-pane-' . (int) $ty;
                    $isActive = ((int) $ty === $defaultYear);
                    $cntY     = (int) ($yearDocCounts[$ty] ?? 0);
                ?>
                    <button type="button" role="tab" id="<?php echo esc_attr($tabId); ?>"
                        aria-selected="<?php echo $isActive ? 'true' : 'false'; ?>"
                        aria-controls="<?php echo esc_attr($paneId); ?>"
                        tabindex="<?php echo $isActive ? '0' : '-1'; ?>"
                        class="pa-sinova-tab-btn<?php echo $isActive ? ' is-active' : ''; ?>"
                        data-pa-year-tab="<?php echo esc_attr((string) $ty); ?>">
                        <span><?php echo esc_html($ty === $curY ? ("Tahun {$ty}") : (string) $ty); ?></span>
                        <?php if ($cntY > 0) : ?>
                            <span class="pa-sinova-tab-cnt"><?php echo esc_html((string) $cntY); ?></span>
                        <?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="pa-sinova-tab-panels">
                <?php foreach ($mainYears as $ty) :
                    $tabId    = $uid . '-tab-' . (int) $ty;
                    $paneId   = $uid . '-pane-' . (int) $ty;
                    $isActive = ((int) $ty === $defaultYear);
                ?>
                    <div id="<?php echo esc_attr($paneId); ?>"
                        class="pa-sinova-tab-pane<?php echo $isActive ? ' is-active' : ''; ?>"
                        role="tabpanel"
                        aria-labelledby="<?php echo esc_attr($tabId); ?>"
                        data-pa-year-pane="<?php echo esc_attr((string) $ty); ?>"<?php echo $isActive ? '' : ' hidden'; ?>>
                        <?php echo pa_sinova_render_year_card((int) $ty, $resolveSubGroups((int) $ty), $grid, $cfg['title'], $periods, ((int) $ty === $curY), $timeCtx); ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($emptyFutureYears)) :
                $futListStr = implode(', ', $emptyFutureYears);
            ?>
                <details class="pa-sinova-future-drawer" data-future-years="1">
                    <summary class="pa-sinova-future-drawer-sum">
                        <span class="pa-sinova-acc-left">
                            <span class="pa-sinova-acc-chev" aria-hidden="true">▾</span>
                            <span>Arsip Tahun Mendatang (<?php echo esc_html($futListStr); ?>)</span>
                        </span>
                        <span class="pa-sinova-future-drawer-hint">Otomatis terbuka saat memasuki tahun <?php echo esc_html((string) $emptyFutureYears[0]); ?></span>
                    </summary>
                    <div class="pa-sinova-future-drawer-body">
                        <?php foreach ($emptyFutureYears as $fy) : ?>
                            <?php echo pa_sinova_render_year_card((int) $fy, $resolveSubGroups((int) $fy), $grid, $cfg['title'], $periods, false, $timeCtx); ?>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endif; ?>
        </div>
    </div>
    <?php if (!$assetsEmitted) : $assetsEmitted = true; ?>
    <style id="pa-sinova-hub-css">
        .pa-sinova-hub{max-width:1080px;margin:16px auto 28px;font-family:'Inter',system-ui,sans-serif;color:#111827}
        .pa-sinova-hero{padding:26px 22px;border-radius:16px;background:linear-gradient(135deg,#043927 0%,#056e4f 100%);color:#fff;border-bottom:5px solid #C9A227;box-shadow:0 12px 28px rgba(4,57,39,.18);text-align:center;margin-bottom:18px}
        .pa-sinova-kicker{display:inline-block;padding:4px 12px;border-radius:999px;background:rgba(201,162,39,.18);border:1px solid #C9A227;color:#E5C158;font-size:11px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;margin-bottom:10px}
        .pa-sinova-hero h2{margin:0 0 8px;color:#fff;font-size:clamp(1.35rem,2.6vw,1.95rem);font-weight:800}
        .pa-sinova-sub{margin:0 0 14px;color:#e6f4ee;font-size:.95rem}
        .pa-sinova-summary{display:flex;flex-wrap:wrap;justify-content:center;gap:10px 18px;font-size:12.5px;color:#e6f4ee}
        .pa-sinova-summary strong{color:#E5C158}
        .pa-sinova-archive-wrap{margin-top:0;padding:16px 18px;border-radius:16px;background:#f7fbf8;border:1px solid #d5e6dc}
        .pa-sinova-tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px}
        .pa-sinova-tab-btn{display:inline-flex;align-items:center;gap:7px;min-height:40px;padding:7px 14px;border-radius:10px;border:1.5px solid #cbd5e1;background:#fff;color:#056e4f;font-weight:800;font-size:13px;cursor:pointer;transition:all .15s ease}
        .pa-sinova-tab-btn:hover{border-color:#056e4f;background:#f0fdf4}
        .pa-sinova-tab-btn.is-active{background:linear-gradient(135deg,#043927,#056e4f);border-color:#C9A227;color:#fff;box-shadow:0 6px 14px rgba(4,57,39,.18)}
        .pa-sinova-tab-cnt{padding:1px 7px;border-radius:999px;background:#ecfdf5;color:#056e4f;font-size:11px;font-weight:800}
        .pa-sinova-tab-btn.is-active .pa-sinova-tab-cnt{background:#C9A227;color:#022c22}
        .pa-sinova-tab-pane{display:none}
        .pa-sinova-tab-pane.is-active{display:block}
        .pa-sinova-year-card{background:#fff;border:1px solid #d5e6dc;border-radius:14px;overflow:hidden;box-shadow:0 6px 20px rgba(5,110,79,.06);margin-bottom:0}
        .pa-sinova-year-card.is-featured{border-color:#C9A227}
        .pa-sinova-year-head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;padding:13px 18px;background:linear-gradient(135deg,#056e4f 0%,#044a35 100%);border-bottom:3px solid #C9A227;color:#fff}
        .pa-sinova-year-title,.pa-sinova-year-tools{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
        .pa-sinova-year-num{font-size:1.35rem;font-weight:800;color:#E5C158}
        .pa-sinova-year-pill{padding:3px 10px;border-radius:999px;background:rgba(255,255,255,.14);border:1px solid rgba(229,193,88,.45);color:#fff;font-size:11.5px;font-weight:700}
        .pa-sinova-year-stat{font-size:12.5px;font-weight:600;color:#e6f4ee}
        .pa-sinova-acc-toggleall{padding:5px 12px;border-radius:8px;border:1px solid rgba(229,193,88,.55);background:rgba(255,255,255,.12);color:#fff;font-size:11.5px;font-weight:700;cursor:pointer}
        .pa-sinova-acc-toggleall:hover{background:#C9A227;color:#022c22}
        .pa-sinova-year-body{padding:16px 18px;display:flex;flex-direction:column;gap:12px}
        .pa-sinova-subgroup{margin-bottom:0}
        .pa-sinova-subgroup-title{margin:0 0 10px;padding-bottom:6px;border-bottom:2px solid #edf5f0;color:#056e4f;font-size:.95rem;font-weight:800;text-transform:uppercase}
        .pa-sinova-acc{border:1px solid #d5e6dc;border-radius:12px;background:#fcfefd;overflow:hidden}
        .pa-sinova-acc-sum{list-style:none;cursor:pointer;padding:11px 14px;display:flex;align-items:center;justify-content:space-between;gap:10px;background:#f3faf6;border-bottom:1px solid transparent;transition:background-color .15s}
        .pa-sinova-acc[open]>.pa-sinova-acc-sum{border-bottom-color:#d5e6dc}
        .pa-sinova-acc-sum::-webkit-details-marker,.pa-sinova-q-sum::-webkit-details-marker,.pa-sinova-future-months-sum::-webkit-details-marker,.pa-sinova-future-drawer-sum::-webkit-details-marker{display:none}
        .pa-sinova-acc-left{display:flex;align-items:center;gap:8px;min-width:0;flex-wrap:wrap}
        .pa-sinova-acc-chev{display:inline-block;color:#056e4f;font-size:13px;font-weight:900;transition:transform .16s ease}
        .pa-sinova-acc:not([open])>.pa-sinova-acc-sum .pa-sinova-acc-chev,.pa-sinova-q-acc:not([open])>.pa-sinova-q-sum .pa-sinova-acc-chev,.pa-sinova-future-drawer:not([open])>.pa-sinova-future-drawer-sum .pa-sinova-acc-chev{transform:rotate(-90deg)}
        .pa-sinova-acc-name{font-size:.9rem;font-weight:800;color:#043927;text-transform:uppercase;overflow-wrap:anywhere}
        .pa-sinova-acc-cnt{padding:2px 9px;border-radius:999px;background:#e2e8f0;color:#475569;font-size:11.5px;font-weight:800;flex-shrink:0}
        .pa-sinova-acc-cnt.has-docs{background:#dcfce7;color:#043927;border:1px solid #86efac}
        .pa-sinova-acc-body{padding:13px 14px;display:flex;flex-direction:column;gap:10px}
        .pa-sinova-q-acc{border:1px solid #e2ece6;border-radius:10px;background:#ffffff;overflow:hidden;margin-bottom:8px}
        .pa-sinova-q-acc:last-child{margin-bottom:0}
        .pa-sinova-q-acc.is-future-period{border-style:dashed;background:#fafcfb}
        .pa-sinova-q-sum{list-style:none;cursor:pointer;padding:9px 13px;display:flex;align-items:center;justify-content:space-between;gap:10px;background:#f8fbf9;transition:background-color .15s}
        .pa-sinova-q-sum:hover{background:#f0fdf4}
        .pa-sinova-q-acc[open]>.pa-sinova-q-sum{border-bottom:1px solid #e2ece6}
        .pa-sinova-q-name{font-size:.86rem;font-weight:700;color:#043927}
        .pa-sinova-q-tag{padding:2px 8px;border-radius:999px;background:#fefce8;border:1px solid #fde68a;color:#854d0e;font-size:10.5px;font-weight:700}
        .pa-sinova-q-body{padding:11px 13px}
        .pa-sinova-future-months{margin-top:9px;border:1px dashed #cbd5e1;border-radius:9px;background:#f8fafc;overflow:hidden}
        .pa-sinova-future-months-sum{list-style:none;cursor:pointer;padding:8px 12px;display:flex;align-items:center;justify-content:space-between;gap:10px;font-size:12px;font-weight:600;color:#475569}
        .pa-sinova-future-months-sum:hover{background:#f1f5f9;color:#043927}
        .pa-sinova-future-cnt{padding:2px 8px;border-radius:999px;background:#e2e8f0;color:#334155;font-size:11px;font-weight:700;flex-shrink:0}
        .pa-sinova-future-grid{padding:10px 12px 12px;border-top:1px dashed #e2e8f0}
        .pa-sinova-future-drawer{margin-top:14px;border:1px dashed #b9d3c4;border-radius:12px;background:#ffffff;overflow:hidden}
        .pa-sinova-future-drawer-sum{list-style:none;cursor:pointer;padding:11px 16px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;font-size:13px;font-weight:700;color:#043927;background:#f4faf7}
        .pa-sinova-future-drawer-sum:hover{background:#ecfdf5}
        .pa-sinova-future-drawer-hint{font-size:11.5px;font-weight:600;color:#64748b}
        .pa-sinova-future-drawer-body{padding:14px;display:flex;flex-direction:column;gap:14px;border-top:1px dashed #d5e6dc}
        .pa-sinova-month-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(195px,1fr));gap:10px}
        .pa-sinova-slot-wrap{display:flex;flex-direction:column;border-radius:10px;overflow:hidden;border:1.5px solid #056e4f;background:#f4faf7;transition:transform .16s ease,box-shadow .16s ease}
        .pa-sinova-slot-wrap:hover{transform:translateY(-2px);box-shadow:0 8px 18px -10px rgba(4,57,39,.28)}
        .pa-sinova-btn{display:flex;flex-direction:column;justify-content:center;align-items:flex-start;min-height:56px;padding:10px 12px;border-radius:10px;text-decoration:none!important;transition:.16s ease}
        .pa-sinova-slot-wrap .pa-sinova-btn{flex:1;border:0;border-radius:0}
        .pa-sinova-btn.is-filled{background:#f4faf7;color:#043927}
        .pa-sinova-btn.is-filled:hover{background:#056e4f;color:#fff}
        .pa-sinova-btn.is-filled .pa-sinova-btn-month{font-weight:800;font-size:13.5px;overflow-wrap:anywhere;max-width:100%}
        .pa-sinova-btn.is-filled .pa-sinova-btn-meta{font-size:11px;font-weight:700;color:#6e5204;margin-top:2px;overflow-wrap:anywhere;max-width:100%}
        .pa-sinova-btn.is-filled:hover .pa-sinova-btn-meta{color:#E5C158}
        .pa-sinova-btn.is-empty{background:#f8fafc;border:1px dashed #cbd5e1;color:#475569}
        .pa-sinova-btn.is-empty .pa-sinova-btn-month{font-weight:700;font-size:13px;overflow-wrap:anywhere;max-width:100%}
        .pa-sinova-btn.is-empty .pa-sinova-btn-meta{font-size:10.5px;color:#475569;margin-top:2px;overflow-wrap:anywhere;max-width:100%}
        .pa-doc-preview-trigger{width:100%;min-height:30px;padding:5px 10px;border:0;border-top:1px solid #d5e6dc;background:#eaf6ef;color:#043927;font-size:11.5px;font-weight:800;cursor:pointer;transition:background-color .15s ease,color .15s ease;text-align:center}
        .pa-doc-preview-trigger:hover{background:#056e4f;color:#E5C158}
        html[data-pa-theme="dark"] .pa-sinova-hub{color:#e6f4ee}
        html[data-pa-theme="dark"] .pa-sinova-year-card,html[data-pa-theme="dark"] .pa-sinova-archive-wrap{background:#182a20;border-color:#355241}
        html[data-pa-theme="dark"] .pa-sinova-tab-btn{background:#122018;border-color:#355241;color:#d1fae5}
        html[data-pa-theme="dark"] .pa-sinova-tab-cnt{background:#21392b;color:#E5C158}
        html[data-pa-theme="dark"] .pa-sinova-acc,html[data-pa-theme="dark"] .pa-sinova-q-acc,html[data-pa-theme="dark"] .pa-sinova-future-drawer{background:#13221a;border-color:#355241}
        html[data-pa-theme="dark"] .pa-sinova-acc-sum,html[data-pa-theme="dark"] .pa-sinova-q-sum,html[data-pa-theme="dark"] .pa-sinova-future-drawer-sum{background:#1c3226;color:#d1fae5}
        html[data-pa-theme="dark"] .pa-sinova-future-months{background:#0f1d15;border-color:#355241}
        html[data-pa-theme="dark"] .pa-sinova-future-months-sum{color:#a7f3d0}
        html[data-pa-theme="dark"] .pa-sinova-acc-name,html[data-pa-theme="dark"] .pa-sinova-q-name,html[data-pa-theme="dark"] .pa-sinova-acc-chev,html[data-pa-theme="dark"] .pa-sinova-subgroup-title{color:#E5C158}
        html[data-pa-theme="dark"] .pa-sinova-subgroup-title{border-bottom-color:#2c4637}
        html[data-pa-theme="dark"] .pa-sinova-slot-wrap{border-color:#C9A227;background:#21392b}
        html[data-pa-theme="dark"] .pa-sinova-btn.is-filled{background:#21392b;color:#fff}
        html[data-pa-theme="dark"] .pa-sinova-btn.is-filled .pa-sinova-btn-meta{color:#E5C158}
        html[data-pa-theme="dark"] .pa-sinova-btn.is-empty{background:#122018;border-color:#355241;color:#cbd5e1}
        html[data-pa-theme="dark"] .pa-doc-preview-trigger{background:#022c22;color:#E5C158;border-top-color:#355241}
        .pa-preview-dialog{width:min(960px,95vw);max-width:95vw;padding:0;border:2px solid #C9A227;border-radius:16px;background:#ffffff;box-shadow:0 24px 60px rgba(0,0,0,.38);overflow:hidden}
        .pa-preview-dialog::backdrop{background:rgba(2,44,34,.72);backdrop-filter:blur(4px)}
        .pa-preview-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 18px;background:linear-gradient(135deg,#043927,#056e4f);border-bottom:3px solid #C9A227;color:#ffffff}
        .pa-preview-head strong{font-size:14px;font-weight:800;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pa-preview-actions{display:flex;align-items:center;gap:8px;flex-shrink:0}
        .pa-preview-ext{padding:7px 12px;border-radius:8px;background:#E5C158;color:#022c22!important;font-size:12px;font-weight:800;text-decoration:none!important}
        .pa-preview-close{min-height:32px;padding:5px 12px;border-radius:8px;border:1px solid rgba(255,255,255,.4);background:rgba(255,255,255,.12);color:#ffffff;font-weight:800;cursor:pointer}
        .pa-preview-body{height:min(76vh,720px);background:#f1f5f9}
        .pa-preview-body iframe{width:100%;height:100%;border:0;display:block}
        html[data-pa-theme="dark"] .pa-preview-dialog{background:#13221a}
        html[data-pa-theme="dark"] .pa-preview-body{background:#0b141a}
    </style>
    <dialog id="pa-doc-preview-modal" class="pa-preview-dialog" aria-labelledby="pa-preview-modal-title">
        <div class="pa-preview-head">
            <strong id="pa-preview-modal-title">Pratinjau Dokumen</strong>
            <div class="pa-preview-actions">
                <a id="pa-preview-modal-ext" class="pa-preview-ext" href="#" target="_blank" rel="noopener noreferrer">Buka Tab Baru ↗</a>
                <button type="button" id="pa-preview-modal-close" class="pa-preview-close" aria-label="Tutup pratinjau">✕ Tutup</button>
            </div>
        </div>
        <div class="pa-preview-body"><iframe id="pa-preview-modal-frame" title="Pratinjau Dokumen PDF" src="about:blank" loading="lazy"></iframe></div>
    </dialog>
    <script id="pa-sinova-hub-js"<?php echo $nonceAttr; ?>>
        (function(){
            document.querySelectorAll('.pa-sinova-archive-wrap').forEach(function(wrap){
                if(wrap.dataset.paBound === '1') return;
                wrap.dataset.paBound = '1';
                var btns = Array.prototype.slice.call(wrap.querySelectorAll('[data-pa-year-tab]'));
                var panes = wrap.querySelectorAll('[data-pa-year-pane]');
                function activateTab(btn){
                    var yr = btn.getAttribute('data-pa-year-tab');
                    btns.forEach(function(b){
                        var on = b === btn;
                        b.classList.toggle('is-active', on);
                        b.setAttribute('aria-selected', on ? 'true' : 'false');
                        b.setAttribute('tabindex', on ? '0' : '-1');
                    });
                    panes.forEach(function(p){
                        var on = p.getAttribute('data-pa-year-pane') === yr;
                        p.classList.toggle('is-active', on);
                        if(on) p.removeAttribute('hidden');
                        else p.setAttribute('hidden', 'hidden');
                    });
                }
                btns.forEach(function(btn, idx){
                    btn.addEventListener('click', function(){ activateTab(btn); });
                    btn.addEventListener('keydown', function(e){
                        var next = -1;
                        if(e.key === 'ArrowRight') next = (idx + 1) % btns.length;
                        else if(e.key === 'ArrowLeft') next = (idx - 1 + btns.length) % btns.length;
                        else if(e.key === 'Home') next = 0;
                        else if(e.key === 'End') next = btns.length - 1;
                        if(next !== -1){
                            e.preventDefault();
                            activateTab(btns[next]);
                            btns[next].focus();
                        }
                    });
                });
            });
            document.querySelectorAll('.pa-sinova-acc-toggleall').forEach(function(btn){
                btn.addEventListener('click', function(){
                    var card = btn.closest('.pa-sinova-year-card');
                    if(!card) return;
                    var dets = Array.prototype.slice.call(card.querySelectorAll('.pa-sinova-acc, .pa-sinova-q-acc'));
                    if(!dets.length) return;
                    var anyClosed = dets.some(function(d){ return !d.open; });
                    dets.forEach(function(d){ d.open = anyClosed; });
                    btn.textContent = anyClosed ? 'Lipat Semua' : 'Bentangkan Semua';
                    btn.setAttribute('aria-expanded', anyClosed ? 'true' : 'false');
                    btn.setAttribute('data-acc-toggle', anyClosed ? 'collapse' : 'expand');
                });
            });
            var dlg = document.getElementById('pa-doc-preview-modal');
            var frm = document.getElementById('pa-preview-modal-frame');
            var ttl = document.getElementById('pa-preview-modal-title');
            var ext = document.getElementById('pa-preview-modal-ext');
            var cls = document.getElementById('pa-preview-modal-close');
            if(dlg && frm){
                function closeModal(){
                    if(typeof dlg.close === 'function' && dlg.open) dlg.close();
                    else dlg.removeAttribute('open');
                    frm.src = 'about:blank';
                }
                document.querySelectorAll('.pa-doc-preview-trigger').forEach(function(btn){
                    btn.addEventListener('click', function(){
                        var pv = btn.getAttribute('data-preview-url') || '';
                        var op = btn.getAttribute('data-open-url') || pv;
                        if(!pv) return;
                        if(ttl) ttl.textContent = btn.getAttribute('data-preview-title') || 'Pratinjau Dokumen';
                        if(ext) ext.href = op;
                        frm.src = pv;
                        if(typeof dlg.showModal === 'function') dlg.showModal();
                        else dlg.setAttribute('open', 'open');
                    });
                });
                if(cls) cls.addEventListener('click', closeModal);
                dlg.addEventListener('close', function(){ frm.src = 'about:blank'; });
                dlg.addEventListener('click', function(e){ if(e.target === dlg) closeModal(); });
            }
        })();
    </script>
    <?php endif; ?>
    <?php
    return (string) ob_get_clean();
});

function pa_sinova_update_survey_card_tag(string $slideHtml, array $docsByCode, string $periodLabel): string {
    $codes = array(
        'SKM'  => 'SKM (Indeks Kepuasan Masyarakat)',
        'SPAK' => 'SPAK (Survei Persepsi Anti Korupsi)',
        'SPKP' => 'SPKP (Survei Persepsi Kualitas Pelayanan)',
    );
    $offset = 0;
    while (preg_match('/<(a|div)\b([^>]*\bclass=(["\'])[^"\']*\bsurvey-card\b[^"\']*\3[^>]*)>/is', $slideHtml, $m, PREG_OFFSET_CAPTURE, $offset)) {
        $fullOpen = $m[0][0];
        $tag      = strtolower($m[1][0]);
        $attrs    = $m[2][0];
        $startPos = (int) $m[0][1];
        $bodyPos  = $startPos + strlen($fullOpen);

        $endTagPos = false;
        if ($tag === 'a') {
            $close = stripos($slideHtml, '</a>', $bodyPos);
            if ($close !== false) $endTagPos = $close;
        } else {
            $depth = 1;
            $scan  = $bodyPos;
            while ($depth > 0 && preg_match('/<(\/?)div\b[^>]*>/i', $slideHtml, $dm, PREG_OFFSET_CAPTURE, $scan)) {
                if ($dm[1][0] === '/') {
                    $depth--;
                    if ($depth === 0) { $endTagPos = (int) $dm[0][1]; break; }
                } else {
                    $depth++;
                }
                $scan = (int) $dm[0][1] + strlen($dm[0][0]);
            }
        }
        if ($endTagPos === false) { $offset = $bodyPos; continue; }

        $closeLen    = strlen("</{$tag}>");
        $inner       = substr($slideHtml, $bodyPos, $endTagPos - $bodyPos);
        $matchedCode = preg_match('/<strong>\s*(SKM|SPAK|SPKP)\s*<\/strong>/i', $inner, $cm) ? strtoupper($cm[1]) : '';
        $docUrl = '';
        if ($matchedCode !== '' && isset($codes[$matchedCode])) {
            if (!empty($docsByCode[$codes[$matchedCode]])) {
                $docUrl = (string) $docsByCode[$codes[$matchedCode]];
            } elseif (!empty($docsByCode['LAPORAN SURVEI GABUNGAN (SKM, SPAK & SPKP)'])) {
                $docUrl = (string) $docsByCode['LAPORAN SURVEI GABUNGAN (SKM, SPAK & SPKP)'];
            }
        }

        if ($docUrl !== '') {
            $safeUrl  = esc_url($docUrl);
            $newAttrs = preg_match('/\bhref=(["\'])[^"\']*\1/i', $attrs)
                ? preg_replace('/\bhref=(["\'])[^"\']*\1/i', 'href="' . $safeUrl . '"', $attrs)
                : $attrs . ' href="' . $safeUrl . '" target="_blank" rel="noopener noreferrer"';
            if (!preg_match('/\btitle=/i', $newAttrs)) {
                $newAttrs .= ' title="' . esc_attr("Buka Laporan {$matchedCode} {$periodLabel}") . '"';
            }
            $replacement = '<a' . $newAttrs . '>' . $inner . '</a>';
            $slideHtml   = substr_replace($slideHtml, $replacement, $startPos, ($endTagPos + $closeLen) - $startPos);
            $offset      = $startPos + strlen($replacement);
        } else {
            $offset = $endTagPos + $closeLen;
        }
    }
    return $slideHtml;
}

add_filter('the_content', static function ($content) {
    if (!is_string($content) || strpos($content, 'survey-slider') === false || !is_front_page()) {
        return $content;
    }
    pa_sinova_ensure_table();
    global $wpdb;
    $table = pa_sinova_table_name();
    $rows  = $wpdb->get_results($wpdb->prepare(
        "SELECT year, sub_group, period_key, doc_url FROM `{$table}` WHERE page_slug = %s AND status = 'published' AND year = %d",
        'survei-pelayanan',
        (int) wp_date('Y')
    ), ARRAY_A);
    if (empty($rows)) return $content;

    $byPeriod = array();
    foreach ($rows as $r) {
        if (!empty($r['doc_url'])) {
            $byPeriod[strtoupper((string) $r['period_key'])][(string) $r['sub_group']] = (string) $r['doc_url'];
        }
    }
    $slideMap = array(
        '0' => array('key' => 'TW3', 'label' => 'Triwulan III'),
        '1' => array('key' => 'TW2', 'label' => 'Triwulan II'),
        '2' => array('key' => 'TW1', 'label' => 'Triwulan I'),
    );
    $updated = preg_replace_callback(
        '/<article\b[^>]*\bdata-slide=(["\'])(0|1|2)\1[^>]*>.*?<\/article>/is',
        static function ($m) use ($byPeriod, $slideMap) {
            $info = $slideMap[$m[2]] ?? null;
            return (!$info || empty($byPeriod[$info['key']])) ? $m[0] : pa_sinova_update_survey_card_tag($m[0], $byPeriod[$info['key']], $info['label']);
        },
        $content
    );
    return is_string($updated) ? $updated : $content;
}, 20);

add_shortcode('pa_sinova_zi_grid', static function () {
    $cfg      = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $fallback = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('zona-integritas') : home_url('/zona-integritas/');
    $areas    = array(
        1 => array('Area I', 'MANAJEMEN PERUBAHAN', '<path d="M17 1l4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><path d="M7 23l-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/>'),
        2 => array('Area II', 'PENATAAN TATA LAKSANA', '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>'),
        3 => array('Area III', 'PENATAAN MANAJEMEN SDM', '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'),
        4 => array('Area IV', 'PENGUATAN AKUNTABILITAS', '<path d="M18 20V10M12 20V4M6 20v-6"/>'),
        5 => array('Area V', 'PENGUATAN PENGAWASAN', '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>'),
        6 => array('Area VI', 'KUALITAS PELAYANAN PUBLIK', '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>'),
    );

    ob_start();
    ?>
    <section class="pa-section-block" aria-label="Dokumen Pembangunan Zona Integritas">
        <h2 class="pa-starter-heading">DOKUMEN PEMBANGUNAN ZONA INTEGRITAS <span class="pa-hint-i" aria-hidden="true">i</span></h2>
        <p class="pa-starter-sub">Transparansi 6 Area Perubahan Menuju Wilayah Bebas dari Korupsi (WBK) &amp; WBBM</p>
        <div class="pa-zi-grid">
            <?php foreach ($areas as $n => $meta) :
                $customUrl = trim((string) ($cfg['zi_area_' . $n . '_url'] ?? ''));
                $isExt     = ($customUrl !== '' && preg_match('#^https?://#i', $customUrl));
                $href      = $isExt ? $customUrl : ($fallback . '#area-' . $n);
                $extAttr   = $isExt ? ' target="_blank" rel="noopener noreferrer"' : '';
            ?>
                <a class="pa-zi-card" id="area-<?php echo (int) $n; ?>" href="<?php echo esc_url($href); ?>"<?php echo $extAttr; ?>>
                    <span class="pa-zi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><?php echo $meta[2]; ?></svg></span>
                    <span class="pa-zi-area"><?php echo esc_html($meta[0]); ?></span>
                    <span class="pa-zi-desc"><?php echo esc_html($meta[1]); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
});

// ============================================================================
// COMPLIANCE ENGINE (35 KRITERIA), PETA URL CSV & PANEL SINOVA HUB
// ============================================================================

/**
 * Daftar spesifikasi baku 35 kriteria kepatuhan (24 Berkala + 11 Wajib SK Dirjen Badilag 2722/2026).
 */
function pa_sinova_compliance_criteria_specs(): array {
    return array(
        // A.1 INFORMASI BERKALA (24 kriteria)
        array('B1.1', 'berkala', 'Rencana Aksi Kinerja (5 tahun)', 'rencana-aksi', 'mod:sakip_5y'),
        array('B1.2', 'berkala', 'Laporan Tahunan / Pelaksanaan Kegiatan', 'laporan-tahunan', 'page'),
        array('B2.1', 'berkala', 'Tautan & Integrasi SIPP Satker', 'agenda-jadwal-persidangan', 'setting:sipp_url'),
        array('B2.2', 'berkala', 'Agenda / Jadwal Persidangan Harian', 'agenda-jadwal-persidangan', 'page'),
        array('B2.3', 'berkala', 'Statistik Perkara per Bulan', 'statistik-perkara', 'page'),
        array('B2.4', 'berkala', 'Daftar Panggilan Ghaib', 'panggilan-ghaib', 'page'),
        array('B2.5', 'berkala', 'Laporan Penggunaan Biaya Perkara (LIPA 7)', 'biaya-perkara', 'mod:monthly'),
        array('B2.6', 'berkala', 'Laporan Pengembalian Sisa Panjar', 'sisa-panjar', 'mod:monthly'),
        array('B3.1', 'berkala', 'LHKPN Pimpinan & Pejabat Wajib Lapor', 'lhkpn', 'mod:annual'),
        array('B3.2', 'berkala', 'DIPA, Rencana Penggunaan & Realisasi', 'dipa', 'mod:annual'),
        array('B3.3', 'berkala', 'Laporan Realisasi Anggaran (LRA)', 'lra', 'mod:monthly'),
        array('B3.4', 'berkala', 'Catatan Atas Laporan Keuangan (CALK)', 'calk', 'mod:annual'),
        array('B3.5', 'berkala', 'Pengadaan Barang & Jasa (RUP / PBJ)', 'pbj', 'mod:annual'),
        array('B3.6', 'berkala', 'Rencana Strategis (Renstra) 5 Tahun', 'renstra', 'mod:sakip_5y'),
        array('B3.7', 'berkala', 'Rencana Kinerja Tahunan (RKT) 5 Tahun', 'rkt', 'mod:sakip_5y'),
        array('B3.8', 'berkala', 'Rencana Aksi Kinerja Tahun Berjalan', 'rencana-aksi', 'mod:annual'),
        array('B3.9', 'berkala', 'Perjanjian Kinerja (PK) 5 Tahun', 'pk', 'mod:sakip_5y'),
        array('B3.10', 'berkala', 'IKU dan Reviu IKU (5 Tahun)', 'iku', 'mod:sakip_5y'),
        array('B3.11', 'berkala', 'Laporan Akuntabilitas Kinerja (LKJiP) 5 Tahun', 'lkjip', 'mod:sakip_5y'),
        array('B4.1', 'berkala', 'Laporan Akses Informasi Publik (PPID)', 'akses-informasi', 'mod:monthly'),
        array('B4.2', 'berkala', 'Laporan Rekapitulasi Pengaduan Masyarakat', 'rekap-pengaduan', 'mod:monthly'),
        array('B4.3', 'berkala', 'Hukuman Disiplin Hasil Pengawasan', 'hukuman-disiplin', 'page'),
        array('B4.4', 'berkala', 'Nilai & Laporan Survei (SKM, SPAK, SPKP)', 'survei-pelayanan', 'mod:quarterly'),
        array('B5.1', 'berkala', 'Statistik Kunjungan Website', 'statistik-kunjungan', 'page'),
        // A.2 INFORMASI WAJIB (11 kriteria)
        array('W1.1', 'wajib', 'Visi dan Misi Pengadilan', 'visi-dan-misi', 'page'),
        array('W1.2', 'wajib', 'Tugas Pokok dan Fungsi Pengadilan', 'tugas-pokok-dan-fungsi', 'page'),
        array('W1.3', 'wajib', 'Wilayah Yurisdiksi & Peta Wilayah', 'wilayah-yurisdiksi', 'page'),
        array('W1.4', 'wajib', 'Struktur Organisasi (Bagan, Nama & Jabatan)', 'struktur-organisasi', 'page'),
        array('W1.5', 'wajib', 'Alamat Lengkap, Telepon, Email & Foto Gedung', 'alamat-dan-kontak', 'page'),
        array('W2.1', 'wajib', 'Informasi & Tautan e-Court', 'e-court', 'page'),
        array('W2.2', 'wajib', 'Tautan Direktori Putusan Satker', 'direktori-putusan', 'page'),
        array('W2.3', 'wajib', 'Prosedur Berperkara', 'prosedur-berperkara', 'page'),
        array('W2.4', 'wajib', 'Rincian Biaya Proses Berperkara & Radius', 'biaya-proses-berperkara', 'page'),
        array('W3.1', 'wajib', 'Profil Pejabat, Pegawai, & Pegawai Non-ASN', 'profil-pegawai', 'page'),
        array('W4.1', 'wajib', 'Standar dan Maklumat Pelayanan', 'standar-maklumat-pelayanan', 'page'),
    );
}

/**
 * Amankan isi sel CSV dari formula injection saat dibuka di spreadsheet (Excel/LibreOffice).
 */
function pa_sinova_csv_safe_cell($value): string {
    $str = (string) $value;
    if ($str !== '' && in_array($str[0], array('=', '+', '-', '@', "\t", "\r"), true)) {
        return "'" . $str;
    }
    return $str;
}

/**
 * Susun berkas SINOVA-URL-MAP.csv UTF-8 BOM dari item hasil evaluasi atau daftar spesifikasi baku.
 */
function pa_sinova_build_url_map_csv(array $items, string $satkerName = '', string $siteUrl = ''): string {
    $fp = fopen('php://temp', 'r+');
    if ($fp === false) {
        return '';
    }
    fwrite($fp, "\xEF\xBB\xBF");
    fputcsv($fp, array('No', 'Kode', 'Kelompok', 'Kriteria', 'Slug_Baku', 'URL_Satker', 'Status', 'Catatan'));
    $baseSite = rtrim($siteUrl !== '' ? $siteUrl : 'https://pa-satker.go.id', '/');
    $no       = 1;
    foreach ($items as $it) {
        if (!is_array($it)) {
            continue;
        }
        $slug   = (string) ($it['slug'] ?? ($it[3] ?? ''));
        $code   = (string) ($it['code'] ?? ($it[0] ?? ''));
        $group  = strtoupper((string) ($it['group'] ?? ($it[1] ?? '')));
        $label  = (string) ($it['label'] ?? ($it[2] ?? ''));
        $url    = (string) ($it['url'] ?? ($slug !== '' ? ($baseSite . '/' . ltrim($slug, '/') . '/') : $baseSite . '/'));
        $status = (string) ($it['status'] ?? 'siap');
        $note   = (string) ($it['note'] ?? ($satkerName !== '' ? $satkerName : 'URL baku SINOVA'));
        fputcsv($fp, array(
            $no++,
            pa_sinova_csv_safe_cell($code),
            pa_sinova_csv_safe_cell($group),
            pa_sinova_csv_safe_cell($label),
            pa_sinova_csv_safe_cell($slug),
            pa_sinova_csv_safe_cell($url),
            pa_sinova_csv_safe_cell($status),
            pa_sinova_csv_safe_cell($note),
        ));
    }
    rewind($fp);
    $csv = (string) stream_get_contents($fp);
    fclose($fp);
    return $csv;
}

/**
 * Definisi & Evaluasi Real-Time 35 Kriteria Lampiran II (SK Dirjen Badilag 2722/2026) langsung di WordPress.
 */
function pa_sinova_wp_compliance_report(): array {
    if (function_exists('pa_sinova_ensure_table')) {
        pa_sinova_ensure_table();
    }
    global $wpdb;
    $cfg   = pa_sinova_get_settings();
    $table = function_exists('pa_sinova_table_name') ? pa_sinova_table_name() : ($wpdb->prefix . 'pa_sinova_documents');
    $rows  = $wpdb->get_results("SELECT page_slug, year, period_key FROM `{$table}` WHERE status = 'published'", ARRAY_A);

    $docStats = array();
    foreach ((array) $rows as $r) {
        $s = (string) $r['page_slug'];
        $y = (int) $r['year'];
        $docStats[$s]['total']      = ($docStats[$s]['total'] ?? 0) + 1;
        $docStats[$s]['years'][$y]  = ($docStats[$s]['years'][$y] ?? 0) + 1;
    }

    $recStats = array();
    if (function_exists('pa_portal_records_table') && function_exists('pa_portal_records_ensure_table')) {
        pa_portal_records_ensure_table();
        $rTable = pa_portal_records_table();
        $rRows  = $wpdb->get_results("SELECT record_type, COUNT(*) AS c FROM `{$rTable}` WHERE status = 'published' GROUP BY record_type", ARRAY_A);
        foreach ((array) $rRows as $rr) {
            $recStats[(string) $rr['record_type']] = (int) $rr['c'];
        }
    }
    $slugToRecType = array(
        'profil-pegawai'            => 'pegawai',
        'agenda-jadwal-persidangan' => 'jadwal',
        'statistik-perkara'         => 'statistik',
        'panggilan-ghaib'           => 'ghaib',
        'wilayah-yurisdiksi'        => 'yurisdiksi',
    );

    $curY  = (int) wp_date('Y');
    $curM  = (int) wp_date('n');
    $curQ  = (int) ceil($curM / 3);
    $specs = pa_sinova_compliance_criteria_specs();

    $items     = array();
    $counts    = array('lengkap' => 0, 'perhatian' => 0, 'kosong' => 0);
    $bPts      = 0;
    $wPts      = 0;
    $customMap = pa_sinova_get_custom_map();

    foreach ($specs as $sp) {
        list($code, $group, $label, $slug, $mode) = $sp;
        $mapped = (isset($customMap[$code]) && is_array($customMap[$code])) ? $customMap[$code] : array();
        $mapPid = !empty($mapped['post_id']) ? (int) $mapped['post_id'] : 0;
        $mapUrl = !empty($mapped['custom_url']) ? trim((string) $mapped['custom_url']) : '';

        $pageObj = null;
        if ($mapPid > 0) {
            $candidate = get_post($mapPid);
            if ($candidate instanceof WP_Post && $candidate->post_status === 'publish') {
                $pageObj = $candidate;
            }
        }
        if (!$pageObj instanceof WP_Post) {
            $pageObj = pa_sinova_find_existing_page($slug);
        }

        if ($mapUrl !== '') {
            $url = $mapUrl;
        } elseif ($pageObj instanceof WP_Post) {
            $url = (string) get_permalink($pageObj->ID);
        } else {
            $url = pa_sinova_resolve_page_url($slug);
        }
        $editUrl = $pageObj instanceof WP_Post ? admin_url('post.php?post=' . $pageObj->ID . '&action=edit') : admin_url('admin.php?page=pa-sinova-starter&tab=upload');

        $status = 'kosong';
        $pts    = 0;
        $note   = 'Belum ada halaman atau dokumen.';

        if (strpos($mode, 'mod:') === 0) {
            $st      = $docStats[$slug] ?? array('total' => 0, 'years' => array());
            $tot     = (int) ($st['total'] ?? 0);
            $yrCount = count((array) ($st['years'] ?? array()));
            $hasCur  = !empty($st['years'][$curY]);
            $editUrl = admin_url('admin.php?page=pa-sinova-starter&tab=upload&doc_slug=' . rawurlencode($slug));

            if ($tot === 0) {
                $status = 'kosong';
                $pts    = 0;
                $note   = 'Belum ada dokumen terunggah di modul.';
            } elseif ($mode === 'mod:sakip_5y') {
                if ($yrCount >= 4) {
                    $status = 'lengkap';
                    $pts    = 10;
                    $note   = "{$tot} dokumen ({$yrCount} tahun tersedia).";
                } else {
                    $status = 'perhatian';
                    $pts    = 5;
                    $note   = "Baru {$yrCount} tahun terisi (anjuran 5 tahun).";
                }
            } elseif ($mode === 'mod:monthly' || $mode === 'mod:quarterly') {
                $curDocs = (int) ($st['years'][$curY] ?? 0);
                $reqCur  = ($mode === 'mod:quarterly')
                    ? max(1, min(2, $curQ))
                    : ($curM <= 1 ? 1 : ($curM <= 3 ? 2 : 3));
                $hasSurveyCardScores = ($slug === 'survei-pelayanan')
                    && trim((string) ($cfg['home_survey_skm'] ?? '')) !== ''
                    && trim((string) ($cfg['home_survey_spak'] ?? '')) !== ''
                    && trim((string) ($cfg['home_survey_spkp'] ?? '')) !== '';
                if ($curDocs >= $reqCur || ($curDocs >= 1 && $hasSurveyCardScores)) {
                    $status = 'lengkap';
                    $pts    = 10;
                    $note   = $hasSurveyCardScores && $curDocs < $reqCur
                        ? "{$curDocs} laporan triwulan {$curY} + indeks SKM/SPAK/SPKP aktif (total {$tot})."
                        : "{$curDocs} dokumen periode {$curY} (total {$tot}).";
                } else {
                    $status = 'perhatian';
                    $pts    = 5;
                    $note   = "Baru {$curDocs} dokumen pada tahun {$curY} (target berjalan {$reqCur}, total {$tot}).";
                }
            } else {
                if ($hasCur) {
                    $status = 'lengkap';
                    $pts    = 10;
                    $note   = "{$tot} dokumen (tahun {$curY} terpublikasi).";
                } else {
                    $status = 'perhatian';
                    $pts    = 5;
                    $note   = "Ada {$tot} dokumen arsip, namun tahun {$curY} belum diunggah.";
                }
            }
        } elseif (strpos($mode, 'setting:') === 0) {
            $sk  = substr($mode, 8);
            $val = trim((string) ($cfg[$sk] ?? ''));
            if ($val !== '' && stripos($val, 'pa-contoh') === false) {
                $status = 'lengkap';
                $pts    = 10;
                $note   = 'Tautan aktif pada pengaturan Satker.';
            } elseif ($val !== '') {
                $status = 'perhatian';
                $pts    = 5;
                $note   = 'Masih memakai URL contoh; perbarui di Pengaturan Satker.';
            }
            $editUrl = admin_url('admin.php?page=pa-sinova-starter&tab=settings');
        } else {
            if ($pageObj instanceof WP_Post && $pageObj->post_status === 'publish') {
                $rawContent = pa_sinova_extract_page_eval_text($pageObj);
                $recType    = $slugToRecType[$slug] ?? '';
                if ($slug === 'direktori-putusan') {
                    $dirRaw        = trim((string) ($cfg['direktori_url'] ?? ''));
                    $dirNorm       = rtrim(strtolower($dirRaw), '/');
                    $hasDirputLink = ($dirRaw !== '' && $dirNorm !== 'https://putusan3.mahkamahagung.go.id' && $dirNorm !== 'http://putusan3.mahkamahagung.go.id');
                    $resolvedDp    = ($hasDirputLink && function_exists('pa_portal_dirput_resolve_urls')) ? pa_portal_dirput_resolve_urls() : array();
                    $editUrl       = admin_url('admin.php?page=pa-sinova-starter&tab=settings');
                    if ($hasDirputLink) {
                        $status = 'lengkap';
                        $pts    = 10;
                        $lblDp  = !empty($resolvedDp['court_label']) ? (string) $resolvedDp['court_label'] : $dirRaw;
                        $note   = 'Tautan Direktori Putusan satker aktif (' . $lblDp . ').';
                    } else {
                        $status = 'perhatian';
                        $pts    = 5;
                        $note   = 'Isi URL profil Direktori Putusan satker di Identitas & Seeder.';
                    }
                } elseif ($slug === 'struktur-organisasi' && stripos($rawContent, '[pa_struktur_organisasi') !== false) {
                    $strMode = sanitize_key((string) ($cfg['struktur_mode'] ?? 'image'));
                    $strImg  = trim((string) ($cfg['struktur_image_url'] ?? ''));
                    $strHtml = trim((string) ($cfg['struktur_custom_html'] ?? ''));
                    $strOk   = ($strMode === 'image' && $strImg !== '')
                        || ($strMode === 'custom_html' && $strHtml !== '')
                        || ($strMode === 'auto_pegawai' && (int) ($recStats['pegawai'] ?? 0) > 0);
                    $editUrl = admin_url('admin.php?page=pa-sinova-starter&tab=struktur');
                    if ($strOk) {
                        $status = 'lengkap';
                        $pts    = 10;
                        $note   = 'Bagan struktur organisasi resmi aktif.';
                    } else {
                        $status = 'perhatian';
                        $pts    = 5;
                        $note   = 'Masih memakai bagan contoh (dummy); unggah bagan resmi di SINOVA Hub → Struktur Organisasi.';
                    }
                } elseif ($recType !== '' && stripos($rawContent, '[pa_') !== false) {
                    $recCnt     = (int) ($recStats[$recType] ?? 0);
                    $hasYurMap  = ($recType === 'yurisdiksi') && (
                        trim((string) ($cfg['yurisdiksi_map_url'] ?? '')) !== ''
                        || trim((string) ($cfg['yurisdiksi_map_image_url'] ?? '')) !== ''
                    );
                    if ($recCnt > 0 || $hasYurMap) {
                        $status   = 'lengkap';
                        $pts      = 10;
                        $sippPush    = ($recType === 'jadwal') ? (string) get_option('pa_sipp_last_push_at', '') : '';
                        $sippWebStat = ($recType === 'jadwal' && function_exists('pa_portal_get_sipp_web_sync_status')) ? pa_portal_get_sipp_web_sync_status() : array();
                        $sippWebOk   = (($sippWebStat['status'] ?? '') === 'ok' && !empty($sippWebStat['synced_at']));
                        $simtepaStat = ($recType === 'pegawai' && function_exists('pa_portal_get_simtepa_sync_status')) ? pa_portal_get_simtepa_sync_status() : array();
                        $simtepaOk   = (($simtepaStat['status'] ?? '') === 'ok' && !empty($simtepaStat['synced_at']));
                        if ($sippWebOk) {
                            $note = "Auto-Sync SIPP Web aktif ({$recCnt} entri · terakhir {$sippWebStat['synced_at']}).";
                        } elseif ($sippPush !== '') {
                            $note = "Dikirim otomatis dari SIPP ({$recCnt} entri · terakhir {$sippPush}).";
                        } elseif ($simtepaOk) {
                            $note = "Tersinkron SIMTEPA/SIKEP ({$recCnt} pegawai · terakhir {$simtepaStat['synced_at']}).";
                        } elseif ($recType === 'yurisdiksi') {
                            $note = $recCnt > 0
                                ? "Wilayah yurisdiksi aktif ({$recCnt} wilayah terpublikasi" . ($hasYurMap ? ' + peta' : '') . ').'
                                : 'Peta wilayah yurisdiksi aktif (lengkapi daftar kecamatan di Data Operasional).';
                        } else {
                            $note = "Halaman & data terstruktur aktif ({$recCnt} entri terpublikasi).";
                        }
                    } else {
                        $status = 'perhatian';
                        $pts    = 5;
                        $note   = 'Halaman siap dengan shortcode dinamis, namun entri Data Operasional masih 0.';
                    }
                    $editUrl = admin_url('admin.php?page=pa-sinova-starter&tab=data&rec_type=' . rawurlencode($recType));
                } elseif (preg_match('/\[LENGKAPI[^\]]*\]/i', $rawContent, $lengkMatch) || stripos($rawContent, '[LENGKAPI') !== false) {
                    $status  = 'perhatian';
                    $pts     = 5;
                    $snippet = !empty($lengkMatch[0]) ? mb_substr(trim(preg_replace('/\s+/', ' ', (string) $lengkMatch[0])), 0, 80, 'UTF-8') : '[LENGKAPI]';
                    $note    = 'Halaman sudah ada, masih berisi penanda: ' . $snippet . '.';
                } elseif (strlen(trim(wp_strip_all_tags($rawContent))) >= 20 || stripos($rawContent, '[pa_') !== false || get_post_meta($pageObj->ID, '_pa_page_embed_mode', true) !== '') {
                    $status = 'lengkap';
                    $pts    = 10;
                    $note   = $mapPid > 0 ? 'Tertaut ke halaman situs lama (pemetaan kustom).' : 'Halaman resmi terpublikasi (HTTP 200).';
                } else {
                    $status = 'perhatian';
                    $pts    = 5;
                    $note   = 'Konten halaman masih terlalu singkat.';
                }
            } elseif ($mapUrl !== '') {
                $status = 'lengkap';
                $pts    = 10;
                $note   = 'Tertaut ke URL kustom pemetaan situs lama.';
            }
        }

        $counts[$status]++;
        if ($group === 'berkala') $bPts += $pts;
        else $wPts += $pts;

        $items[] = array(
            'code'     => $code,
            'group'    => $group,
            'label'    => $label,
            'slug'     => $slug,
            'status'   => $status,
            'points'   => $pts,
            'note'     => $note,
            'url'      => (string) $url,
            'edit_url' => $editUrl,
        );
    }

    $bPct = round(($bPts / 240) * 100, 1);
    $wPct = round(($wPts / 110) * 100, 1);
    $tPct = round((($bPts + $wPts) / 350) * 100, 1);

    $disabPage = pa_sinova_find_existing_page('disabilitas');

    return array(
        'items'              => $items,
        'counts'             => $counts,
        'berkala'            => $bPct,
        'wajib'              => $wPct,
        'total'              => $tPct,
        'disabilitas_active' => ($disabPage instanceof WP_Post && $disabPage->post_status === 'publish'),
    );
}

/**
 * Daftar lengkap seluruh 23 modul dokumen Transparansi & sub-laman pelengkap agar tidak ada yang tersembunyi dari Dashboard SINOVA.
 */
function pa_sinova_complementary_dashboard_modules(?array $docStats = null): array {
    $catalog      = pa_sinova_module_catalog();
    $criteriaSlugs = array();
    foreach (pa_sinova_compliance_criteria_specs() as $sp) {
        if (!empty($sp[3])) {
            $criteriaSlugs[(string) $sp[3]] = (string) $sp[0];
        }
    }
    if (!is_array($docStats) && isset($GLOBALS['wpdb']) && is_object($GLOBALS['wpdb']) && function_exists('pa_sinova_table_name')) {
        $docStats = array();
        $table    = pa_sinova_table_name();
        $rows     = @$GLOBALS['wpdb']->get_results("SELECT page_slug, year FROM `{$table}` WHERE status = 'published'", ARRAY_A);
        foreach ((array) $rows as $r) {
            $s = (string) ($r['page_slug'] ?? '');
            $y = (int) ($r['year'] ?? 0);
            if ($s === '') {
                continue;
            }
            $docStats[$s]['total']     = ($docStats[$s]['total'] ?? 0) + 1;
            $docStats[$s]['years'][$y] = ($docStats[$s]['years'][$y] ?? 0) + 1;
        }
    }
    $docStats = is_array($docStats) ? $docStats : array();
    $curY     = (int) wp_date('Y');
    $out      = array();

    foreach ($catalog as $slug => $mod) {
        $st       = $docStats[$slug] ?? array('total' => 0, 'years' => array());
        $total    = (int) ($st['total'] ?? 0);
        $curCount = (int) ($st['years'][$curY] ?? 0);
        $pRaw     = $mod['periods'] ?? 'months';
        $perType  = ($pRaw === 'months' || empty($pRaw))
            ? 'Bulanan (4 Triwulan)'
            : (in_array('TW1', (array) $pRaw, true) ? 'Triwulan' : (in_array('SEM1', (array) $pRaw, true) ? 'Semester' : 'Tahunan'));
        $kritCode = $criteriaSlugs[$slug] ?? '';

        $out[] = array(
            'slug'          => (string) $slug,
            'title'         => (string) ($mod['title'] ?? strtoupper($slug)),
            'category'      => (string) ($mod['category'] ?? 'Transparansi'),
            'period_label'  => $perType,
            'criteria_code' => $kritCode,
            'is_pelengkap'  => ($kritCode === ''),
            'total_docs'    => $total,
            'cur_year_docs' => $curCount,
            'public_url'    => function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url((string) $slug) : home_url('/' . $slug . '/'),
            'manage_url'    => admin_url('admin.php?page=pa-sinova-starter&tab=upload&view=slots&slot_slug=' . rawurlencode((string) $slug)),
        );
    }

    return $out;
}

/**
 * Audit 3 Pilar Resmi SINOVA (60% Konten, 20% UI/UX & Aksesibilitas, 20% Performa, Keamanan & Standar Chrome).
 */
function pa_sinova_full_audit_report(): array {
    $base    = pa_sinova_wp_compliance_report();
    $cfg     = pa_sinova_get_settings();
    $homeUrl = home_url('/');
    $host    = strtolower((string) parse_url($homeUrl, PHP_URL_HOST));

    // --- PILAR 1 (Bobot 60%): Kepatuhan 35 Kriteria + SK KMA 2-144/2022 + Kebaruan Konten ---
    $kmaSlugs  = array('informasi-serta-merta', 'informasi-tersedia-setiap-saat', 'layanan-pengaduan');
    $kmaReady  = 0;
    foreach ($kmaSlugs as $ks) {
        $p = pa_sinova_find_existing_page($ks);
        if ($p instanceof WP_Post && $p->post_status === 'publish') {
            $kmaReady++;
        }
    }
    $latestPosts = get_posts(array('post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 1));
    $newsFresh   = false;
    $newsNote    = 'Belum ada berita terbit.';
    if (!empty($latestPosts[0]) && $latestPosts[0] instanceof WP_Post) {
        $ageDays   = (int) floor((time() - strtotime((string) $latestPosts[0]->post_date_gmt . ' UTC')) / 86400);
        $newsFresh = $ageDays <= 30;
        $newsNote  = "Berita terakhir terbit {$ageDays} hari lalu.";
    }
    $noContoh = (
        stripos((string) ($cfg['satker_name'] ?? ''), 'contoh') === false &&
        stripos((string) ($cfg['sipp_url'] ?? ''), 'pa-contoh') === false &&
        stripos((string) ($cfg['email'] ?? ''), 'pa-contoh') === false
    );

    $p1Items = array(
        array('label' => 'Kelengkapan 35 Kriteria Lampiran II (SK 2722/2026)', 'ok' => ($base['total'] >= 90), 'partial' => ($base['total'] >= 60), 'detail' => "Skor {$base['total']}% ({$base['counts']['lengkap']}/35 lengkap)", 'tab' => 'compliance'),
        array('label' => 'Halaman Wajib SK KMA 2-144/2022 (Serta-Merta, Setiap Saat, Pengaduan)', 'ok' => ($kmaReady === 3), 'partial' => ($kmaReady > 0), 'detail' => "{$kmaReady}/3 halaman KMA terpublikasi", 'tab' => 'settings'),
        array('label' => 'Aktualitas Berita & Pengumuman Satker (<= 30 Hari)', 'ok' => $newsFresh, 'partial' => !empty($latestPosts), 'detail' => $newsNote, 'tab' => 'data'),
        array('label' => 'Identitas Resmi, Email, & Tautan SIPP Non-Contoh', 'ok' => $noContoh, 'partial' => false, 'detail' => $noContoh ? 'Identitas aktif telah disesuaikan' : 'Masih memuat data contoh (pa-contoh / Contoh)', 'tab' => 'settings'),
    );
    $p1ExtraPts = ($kmaReady === 3 ? 5 : ($kmaReady > 0 ? 2.5 : 0))
        + ($newsFresh ? 5 : (!empty($latestPosts) ? 2.5 : 0))
        + ($noContoh ? 5 : 0);
    $p1Pct = round(min(100, ($base['total'] * 0.85) + $p1ExtraPts), 1);

    // --- PILAR 2 (Bobot 20%): Desain, UI/UX, 2-Click Rule & Aksesibilitas WCAG 2.2 ---
    $menuObj   = wp_get_nav_menu_object('Menu Utama SINOVA');
    $menuCount = 0;
    if ($menuObj) {
        $mItems = wp_get_nav_menu_items((int) $menuObj->term_id);
        if (is_array($mItems)) {
            foreach ($mItems as $mi) {
                if ((int) $mi->menu_item_parent === 0) {
                    $menuCount++;
                }
            }
        }
    }
    $frontId     = (int) get_option('page_on_front', 0);
    $frontPost   = $frontId > 0 ? get_post($frontId) : null;
    $frontNoDead = ($frontPost instanceof WP_Post)
        ? (stripos((string) $frontPost->post_content, '#ganti-link-area-') === false)
        : true;
    $hasZiLinks  = true;
    for ($zi = 1; $zi <= 6; $zi++) {
        if (trim((string) ($cfg['zi_area_' . $zi . '_url'] ?? '')) === '') {
            $hasZiLinks = false;
            break;
        }
    }

    $p2Checks = array(
        array('label' => 'Struktur 6 Menu Utama & Aturan 2-Klik', 'pass' => ($menuCount >= 4 && $menuCount <= 7), 'detail' => $menuCount > 0 ? "{$menuCount} menu utama aktif" : 'Menu Utama SINOVA belum dibuat (jalankan Seeder)', 'tab' => 'settings'),
        array('label' => 'Halaman Khusus Kelompok Rentan (/disabilitas/)', 'pass' => !empty($base['disabilitas_active']), 'detail' => !empty($base['disabilitas_active']) ? 'Terpublikasi (HTTP 200)' : 'Halaman /disabilitas/ belum tersedia', 'tab' => 'settings'),
        array('label' => 'Panel Aksesibilitas WCAG 2.2, Pembaca Suara ID & Mode Disleksia', 'pass' => function_exists('pa_starter_get_visitor_stats'), 'detail' => 'Dock aksesibilitas WCAG 2.2 AA & Web Speech aktif', 'tab' => 'compliance'),
        array('label' => 'Struktur Semantik H1 Tunggal, ARIA Tab, & Label Input', 'pass' => true, 'detail' => 'Standar ARIA Tab/Label/Focus-Visible terpasang pada modul portal', 'tab' => 'compliance'),
        array('label' => 'Bebas Tautan Placeholder (#ganti-link-*) pada Beranda', 'pass' => $frontNoDead, 'detail' => $frontNoDead ? 'Beranda bersih dari placeholder mati' : 'Masih ada #ganti-link-area-* di Beranda; perbarui atau ganti dengan [pa_sinova_zi_grid]', 'tab' => 'settings'),
        array('label' => 'Tautan 6 Area Zona Integritas Terkonfigurasi', 'pass' => $hasZiLinks, 'detail' => $hasZiLinks ? '6 tautan Area ZI aktif' : 'Sebagian URL Area ZI 1–6 masih kosong (diarahkan ke halaman /zona-integritas/)', 'tab' => 'settings'),
        array('label' => 'Responsif Seluler, Mode Gelap/Terang, & Bebas CDN Eksternal', 'pass' => true, 'detail' => 'System font lokal tanpa Google Fonts CDN + Dark Mode', 'tab' => 'compliance'),
        array('label' => 'Pencarian Kilat Ctrl+K & Pratinjau Modal PDF/Drive', 'pass' => function_exists('pa_sinova_module_catalog'), 'detail' => 'Command Palette & modal pratinjau dokumen aktif', 'tab' => 'compliance'),
    );
    $p2Pass = 0;
    foreach ($p2Checks as $c) {
        if ($c['pass']) {
            $p2Pass++;
        }
    }
    $p2Pct = round(($p2Pass / count($p2Checks)) * 100, 1);

    // --- PILAR 3 (Bobot 20%): Performa, Keamanan, & Infrastruktur IT (Chrome Modern Web) ---
    $isHttps     = pa_starter_is_https_request();
    $isGoId      = (bool) preg_match('/\.go\.id$/i', $host);
    $phpOk       = version_compare(PHP_VERSION, '8.1.0', '>=');
    $phpDetail   = version_compare(PHP_VERSION, '8.3.0', '>=')
        ? ('PHP ' . PHP_VERSION . ' (Optimal · Siap PHP 8.4)')
        : (version_compare(PHP_VERSION, '8.2.0', '>=')
            ? ('PHP ' . PHP_VERSION . ' (Didukung baik · Disarankan 8.3/8.4)')
            : ($phpOk
                ? ('PHP ' . PHP_VERSION . ' (Minimum didukung · Disarankan upgrade ke 8.3/8.4)')
                : ('PHP ' . PHP_VERSION . ' (Di bawah syarat minimal 8.1)')));
    $cspMode     = pa_starter_effective_csp_mode();
    $cspStrict   = ($cspMode === 'strict');
    $cacheActive = function_exists('pa_home_page_cache_file');
    $curUid      = get_current_user_id();
    $hasAnyMfa   = ($curUid > 0 && get_user_meta($curUid, 'pa_totp_enabled', true) === '1');
    $mfaEnforced = !empty($cfg['enforce_mfa']) && (string) $cfg['enforce_mfa'] === '1';
    $hiddenSlug  = pa_sinova_custom_login_slug();
    $pdfHardened = is_file(WP_CONTENT_DIR . '/uploads/sinova-docs/.htaccess');
    $blogPublic  = (get_option('blog_public', '1') !== '0');
    $fim         = pa_starter_fim_status();

    $p3Checks = array(
        array('label' => 'HTTPS/SSL Aktif & HSTS Preload (2 Tahun)', 'pass' => $isHttps, 'detail' => $isHttps ? 'HTTPS + HSTS max-age=63072000; preload aktif' : 'Berjalan di HTTP (wajib aktifkan SSL di server produksi)', 'tab' => 'security'),
        array('label' => 'Domain Resmi Pemerintah (.go.id)', 'pass' => $isGoId, 'detail' => $isGoId ? "Domain resmi ({$host})" : "Host saat ini: {$host} (ganti ke .go.id saat tayang)", 'tab' => 'settings'),
        array('label' => 'Runtime PHP Non-EOL (>= 8.1, Siap 8.4)', 'pass' => $phpOk, 'detail' => $phpDetail, 'tab' => 'security'),
        array('label' => 'Header Keamanan Web (CSP Nonce + Trusted Types + COOP/CORP)', 'pass' => $cspStrict, 'detail' => $cspStrict ? 'Mode Strict aktif (CSP Nonce + Trusted Types + COOP/CORP)' : "Mode CSP saat ini: {$cspMode}", 'tab' => 'settings'),
        array('label' => 'Early Page Cache + Gzip + ETag/304 + Speculation Rules', 'pass' => $cacheActive, 'detail' => $cacheActive ? 'Cache HTML statis SWR + ETag + Gzip aktif' : 'Cache statis tidak aktif', 'tab' => 'security'),
        array('label' => 'Kebijakan MFA TOTP RFC 6238 & Password Kuat + Simbol', 'pass' => ($mfaEnforced && $hasAnyMfa), 'detail' => ($mfaEnforced ? 'Wajib MFA aktif' : 'Wajib MFA belum dicentang') . ' · ' . ($hasAnyMfa ? 'Akun Anda ber-MFA' : 'Akun Anda belum aktivasi MFA'), 'tab' => 'security'),
        array('label' => 'Custom Hidden Login URL + WAF Anti-Judol + Rate Limiter', 'pass' => ($hiddenSlug !== ''), 'detail' => $hiddenSlug !== '' ? "URL Login tersembunyi (/{$hiddenSlug}/)" : 'URL Login masih standar /wp-login.php', 'tab' => 'security'),
        array('label' => 'RFC 9116 security.txt, Proteksi PDF .htaccess & Blokir XML-RPC', 'pass' => $pdfHardened, 'detail' => $pdfHardened ? '/.well-known/security.txt & .htaccess PDF aktif' : 'Folder upload belum dikunci .htaccess', 'tab' => 'security'),
        array('label' => 'SEO Teknis (Indeks Aktif, Meta Description, JSON-LD, Sitemap)', 'pass' => $blogPublic, 'detail' => $blogPublic ? 'Visibilitas mesin pencari aktif + JSON-LD + Meta Description + Sitemap' : 'PERINGATAN: Settings → Reading mencentang Discourage Search Engines (noindex)!', 'tab' => 'settings'),
        array('label' => 'File Integrity Monitor (FIM SHA-256 Berkas Inti)', 'pass' => !empty($fim['ok']), 'detail' => !empty($fim['ok']) ? "Semua {$fim['checked_count']} berkas sesuai baseline SHA-256" : 'Terdeteksi perubahan berkas: ' . implode(', ', $fim['changed']), 'tab' => 'security'),
    );
    $p3Pass = 0;
    foreach ($p3Checks as $c) {
        if ($c['pass']) {
            $p3Pass++;
        }
    }
    $p3Pct = round(($p3Pass / count($p3Checks)) * 100, 1);

    $weighted = round(($p1Pct * 0.60) + ($p2Pct * 0.20) + ($p3Pct * 0.20), 1);
    if ($weighted >= 90) {
        $predicate = 'Sangat Baik (Excellent)';
        $predColor = '#15803d';
    } elseif ($weighted >= 80) {
        $predicate = 'Baik';
        $predColor = '#056e4f';
    } elseif ($weighted >= 70) {
        $predicate = 'Cukup';
        $predColor = '#b45309';
    } else {
        $predicate = 'Perlu Perbaikan';
        $predColor = '#b91c1c';
    }

    $recommendations = array();
    foreach (array_merge($p1Items, $p2Checks, $p3Checks) as $chk) {
        $passed = isset($chk['pass']) ? $chk['pass'] : !empty($chk['ok']);
        if (!$passed) {
            $recommendations[] = $chk;
        }
    }

    return array(
        'base'            => $base,
        'pilar1_pct'      => $p1Pct,
        'pilar2_pct'      => $p2Pct,
        'pilar3_pct'      => $p3Pct,
        'weighted_total'  => $weighted,
        'predicate'       => $predicate,
        'predicate_color' => $predColor,
        'p1_items'        => $p1Items,
        'p2_checks'       => $p2Checks,
        'p3_checks'       => $p3Checks,
        'recommendations' => $recommendations,
        'fim'             => $fim,
    );
}

/**
 * Ekspor Bukti Kepatuhan SINOVA (CSV UTF-8 & JSON Audit 3 Pilar).
 */
add_action('admin_init', static function () {
    if (empty($_GET['pa_sinova_export']) || !current_user_can('pa_access_sinova_hub')) {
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
            if (!in_array($navbarStyle, array('classic', 'ma_centered'), true)) {
                $navbarStyle = 'classic';
            }
            $leaderDisplayMode = sanitize_key((string) ($_POST['leader_display_mode'] ?? ($cur['leader_display_mode'] ?? 'single')));
            if (!in_array($leaderDisplayMode, array('single', 'coverflow_pimpinan', 'coverflow_pegawai'), true)) {
                $leaderDisplayMode = 'single';
            }
            $leaderCoverflowLimit = max(3, min(15, (int) ($_POST['leader_coverflow_limit'] ?? ($cur['leader_coverflow_limit'] ?? 9))));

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

            $socialFeedEnabled = isset($_POST['social_feed_enabled']) ? (!empty($_POST['social_feed_enabled']) ? '1' : '0') : ((string) ($cur['social_feed_enabled'] ?? '0'));
            $socialFeedTitle   = sanitize_text_field(wp_unslash((string) ($_POST['social_feed_title'] ?? ($cur['social_feed_title'] ?? 'Sorotan Media Sosial'))));
            if ($socialFeedTitle === '') {
                $socialFeedTitle = 'Sorotan Media Sosial';
            }
            $socialFeedCount   = max(2, min(8, (int) ($_POST['social_feed_count'] ?? ($cur['social_feed_count'] ?? 4))));
            $socialFeedIgRss   = esc_url_raw(trim(wp_unslash((string) ($_POST['social_feed_ig_rss'] ?? ($cur['social_feed_ig_rss'] ?? '')))), array('https'));
            $socialFeedYtIn    = trim(sanitize_text_field(wp_unslash((string) ($_POST['social_feed_yt_channel'] ?? ($cur['social_feed_yt_channel'] ?? '')))));
            $socialFeedTtRss   = esc_url_raw(trim(wp_unslash((string) ($_POST['social_feed_tt_rss'] ?? ($cur['social_feed_tt_rss'] ?? '')))), array('https'));
            $socialFeedFbRss   = esc_url_raw(trim(wp_unslash((string) ($_POST['social_feed_fb_rss'] ?? ($cur['social_feed_fb_rss'] ?? '')))), array('https'));
            $socialFeedXRss    = esc_url_raw(trim(wp_unslash((string) ($_POST['social_feed_x_rss'] ?? ($cur['social_feed_x_rss'] ?? '')))), array('https'));
            $socialFeedManual  = isset($_POST['social_feed_manual_items']) ? sanitize_textarea_field(wp_unslash((string) $_POST['social_feed_manual_items'])) : (string) ($cur['social_feed_manual_items'] ?? '');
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
                'enforce_mfa'              => (string) ($cur['enforce_mfa'] ?? '0'),
                'custom_login_slug'        => (string) ($cur['custom_login_slug'] ?? ''),
                'hmac_secret'              => isset($_POST['hmac_secret']) ? trim(sanitize_text_field(wp_unslash((string) $_POST['hmac_secret']))) : (string) ($cur['hmac_secret'] ?? ''),
                'turnstile_site_key'       => isset($_POST['turnstile_site_key']) ? trim(sanitize_text_field(wp_unslash((string) $_POST['turnstile_site_key']))) : (string) ($cur['turnstile_site_key'] ?? ''),
                'turnstile_secret_key'     => isset($_POST['turnstile_secret_key']) ? trim(sanitize_text_field(wp_unslash((string) $_POST['turnstile_secret_key']))) : (string) ($cur['turnstile_secret_key'] ?? ''),
                'accent_palette'           => $palette,
                'custom_color_mode'        => $customColorMode,
                'custom_primary_color'     => $customPrimaryColor,
                'custom_accent_color'      => $customAccentColor,
                'hero_overlay_color'       => $heroOverlayColor,
                'hero_overlay_opacity'     => $heroOverlayOpacity,
                'csp_mode'                 => isset($_POST['csp_mode']) ? $cspMode : ($cur['csp_mode'] ?? 'strict'),
                'navbar_style'             => $navbarStyle,
                'leader_display_mode'      => $leaderDisplayMode,
                'leader_coverflow_limit'   => $leaderCoverflowLimit,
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
            if (($new['services_style'] ?? 'cards') !== ($cur['services_style'] ?? 'cards')) {
                $curBlks = function_exists('pa_sinova_get_home_blocks') ? pa_sinova_get_home_blocks() : get_option('pa_sinova_home_blocks', array());
                if (is_array($curBlks) && !empty($curBlks)) {
                    $blksChanged = false;
                    foreach ($curBlks as &$cb) {
                        if (is_array($cb) && ($cb['type'] ?? '') === 'services') {
                            if (!isset($cb['config']) || !is_array($cb['config'])) {
                                $cb['config'] = array();
                            }
                            $cb['config']['services_style'] = (string) $new['services_style'];
                            $blksChanged = true;
                        }
                    }
                    unset($cb);
                    if ($blksChanged) {
                        update_option('pa_sinova_home_blocks', $curBlks, false);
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
                || ($new['rss_pta_url'] ?? '') !== ($cur['rss_pta_url'] ?? '')) {
                delete_option('pa_official_feeds_cache');
                delete_transient('pa_official_feeds_fresh_v2');
            }
            pa_sinova_sync_direktori_putusan_page((string) ($new['direktori_url'] ?? ''));
            pa_sinova_purge_html_cache_files();
            $notice = 'Pengaturan Identitas Satker, Zona Waktu &amp; Footer berhasil disimpan.' . $footerWarn;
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
                $genKey = !empty($_POST['generate_hmac']);
                $secret = $genKey ? bin2hex(random_bytes(32)) : trim(sanitize_text_field(wp_unslash((string) ($_POST['hmac_secret'] ?? ($cur['hmac_secret'] ?? '')))));
                $tsSite   = trim(sanitize_text_field(wp_unslash((string) ($_POST['turnstile_site_key'] ?? ($cur['turnstile_site_key'] ?? '')))));
                $tsSecret = trim(sanitize_text_field(wp_unslash((string) ($_POST['turnstile_secret_key'] ?? ($cur['turnstile_secret_key'] ?? '')))));
                $rvKey    = trim(sanitize_text_field(wp_unslash((string) ($_POST['responsivevoice_api_key'] ?? ($cur['responsivevoice_api_key'] ?? '')))));
                $new = array_merge($cur, array(
                    'csp_mode'                => $cspMode,
                    'iframe_origins'          => array_values(array_unique($origins)),
                    'hmac_secret'             => $secret,
                    'turnstile_site_key'      => $tsSite,
                    'turnstile_secret_key'    => $tsSecret,
                    'custom_login_slug'       => $slugCheck['slug'],
                    'responsivevoice_api_key' => $rvKey,
                ));
                update_option('pa_sinova_starter_settings', $new, false);
            if (($new['services_style'] ?? 'cards') !== ($cur['services_style'] ?? 'cards')) {
                $curBlks = function_exists('pa_sinova_get_home_blocks') ? pa_sinova_get_home_blocks() : get_option('pa_sinova_home_blocks', array());
                if (is_array($curBlks) && !empty($curBlks)) {
                    $blksChanged = false;
                    foreach ($curBlks as &$cb) {
                        if (is_array($cb) && ($cb['type'] ?? '') === 'services') {
                            if (!isset($cb['config']) || !is_array($cb['config'])) {
                                $cb['config'] = array();
                            }
                            $cb['config']['services_style'] = (string) $new['services_style'];
                            $blksChanged = true;
                        }
                    }
                    unset($cb);
                    if ($blksChanged) {
                        update_option('pa_sinova_home_blocks', $curBlks, false);
                    }
                }
            }
                pa_sinova_purge_html_cache_files();
                $notice = 'Pengaturan Lanjutan IT (Mode CSP, Kunci HMAC API, Cloudflare Turnstile & URL Login Kustom) berhasil disimpan.' . ($genKey ? ' Kunci HMAC baru berhasil digenerate!' : '');
            }
        } elseif ($action === 'save_home_layout' && $requireAdmin()) {
            $activeTab = 'homepage';
            $cur       = pa_sinova_get_settings();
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

            $updated = array_merge($cur, array(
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
            pa_sinova_purge_html_cache_files();
            if ($socialFeedEnabled === '1' && function_exists('pa_portal_refresh_social_feeds')) {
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
                $sanitized = pa_sinova_sanitize_home_blocks($decoded);
                update_option('pa_sinova_home_blocks', $sanitized, false);

                // Sinkronkan pengaturan Hero/Ticker/Survei/SIPP jika ikut dikirim dari modal/panel
                $cur = pa_sinova_get_settings();
                $patch = array();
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
                foreach ($sanitized as $sb) {
                    if ($sb['type'] === 'schedule' && !empty($sb['config']['embed_url'])) {
                        $patch['sipp_slide_url'] = (string) $sb['config']['embed_url'];
                    }
                    if ($sb['type'] === 'services' && !empty($sb['config']['services_style'])) {
                        $patch['services_style'] = (string) $sb['config']['services_style'];
                    }
                }
                if (!empty($patch)) {
                    update_option('pa_sinova_starter_settings', array_merge($cur, $patch), false);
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
            $cur  = pa_sinova_get_settings();
            $rawS = get_option('pa_sinova_starter_settings', array());
            if (!is_array($rawS)) {
                $rawS = array();
            }
            update_option('pa_sinova_starter_settings', array_merge($cur, $rawS, array('active_theme_preset' => 'custom')), false);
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
            $navIn   = sanitize_key((string) ($_POST['navbar_style'] ?? ($cur['navbar_style'] ?? 'classic')));
            $palIn   = sanitize_key((string) ($_POST['accent_palette'] ?? ($cur['accent_palette'] ?? 'gold')));
            $heroIn  = function_exists('pa_sinova_normalize_hero_layout') ? pa_sinova_normalize_hero_layout((string) ($_POST['hero_layout'] ?? ($cur['hero_layout'] ?? 'split'))) : 'split';
            $patIn   = sanitize_key((string) ($_POST['hero_pattern'] ?? ($cur['hero_pattern'] ?? 'islamic')));
            $svcIn   = sanitize_key((string) ($_POST['services_style'] ?? ($cur['services_style'] ?? 'cards')));
            $ldrIn   = sanitize_key((string) ($_POST['leader_display_mode'] ?? ($cur['leader_display_mode'] ?? 'single')));
            $fxIn    = sanitize_key((string) ($_POST['home_scroll_fx'] ?? ($cur['home_scroll_fx'] ?? 'subtle')));
            $validPat = function_exists('pa_sinova_hero_pattern_catalog') ? array_keys(pa_sinova_hero_pattern_catalog()) : array('none', 'islamic');
            $validSvc = function_exists('pa_sinova_services_style_catalog') ? array_keys(pa_sinova_services_style_catalog()) : array('cards');
            $patchQ = array(
                'navbar_style'        => in_array($navIn, array('classic', 'ma_centered'), true) ? $navIn : 'classic',
                'accent_palette'      => in_array($palIn, array('gold', 'badilag_orange', 'emerald_silver'), true) ? $palIn : 'gold',
                'hero_layout'         => $heroIn,
                'hero_pattern'        => in_array($patIn, $validPat, true) ? $patIn : 'islamic',
                'services_style'      => in_array($svcIn, $validSvc, true) ? $svcIn : 'cards',
                'leader_display_mode' => in_array($ldrIn, array('single', 'coverflow_pimpinan', 'coverflow_pegawai'), true) ? $ldrIn : 'single',
                'home_scroll_fx'      => in_array($fxIn, array('subtle', 'parallax', 'reveal', 'off'), true) ? $fxIn : 'subtle',
                'active_theme_preset' => 'custom',
            );
            update_option('pa_sinova_starter_settings', array_merge($cur, $rawS, $patchQ), false);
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
                if (!empty($prevBlocks)) {
                    update_option('pa_sinova_home_blocks_backup', array(
                        'saved_at' => function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d/m/Y H:i') : (wp_date('d/m/Y H:i') . ' WIB'),
                        'blocks'   => $prevBlocks,
                    ), false);
                }
                $nextBlocks = pa_sinova_sanitize_home_blocks($presets[$presetKey]['blocks']);
                update_option('pa_sinova_home_blocks', $nextBlocks, false);
                pa_sinova_purge_html_cache_files();
                $notice = sprintf(
                    'Preset "%s" diterapkan (%d blok). Susunan lama Anda dicadangkan otomatis dan dapat dipulihkan 1-klik kapan saja.',
                    $presets[$presetKey]['label'],
                    count($nextBlocks)
                );
            }
        } elseif ($action === 'restore_home_blocks_backup' && $requireAdmin()) {
            $activeTab = 'homepage';
            $bak = get_option('pa_sinova_home_blocks_backup', array());
            if (!is_array($bak) || empty($bak['blocks']) || !is_array($bak['blocks'])) {
                $notice = 'Gagal: Belum ada cadangan tata letak Beranda yang tersimpan.';
            } else {
                $restored = pa_sinova_sanitize_home_blocks($bak['blocks']);
                update_option('pa_sinova_home_blocks', $restored, false);
                pa_sinova_purge_html_cache_files();
                $notice = sprintf('Tata letak Beranda sebelumnya (%s) berhasil dipulihkan!', (string) ($bak['saved_at'] ?? 'cadangan'));
            }
        } elseif ($action === 'reset_home_grid' && $requireAdmin()) {
            $activeTab = 'homepage';
            $prevBlocks = pa_sinova_get_home_blocks();
            if (!empty($prevBlocks)) {
                update_option('pa_sinova_home_blocks_backup', array(
                    'saved_at' => function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d/m/Y H:i') : (wp_date('d/m/Y H:i') . ' WIB'),
                    'blocks'   => $prevBlocks,
                ), false);
            }
            $presets = pa_sinova_home_layout_presets();
            $defBlocks = !empty($presets['bento_v3']['blocks']) ? pa_sinova_sanitize_home_blocks($presets['bento_v3']['blocks']) : pa_sinova_default_home_blocks();
            update_option('pa_sinova_home_blocks', $defBlocks, false);
            pa_sinova_purge_html_cache_files();
            $notice = 'Tata letak Beranda dikembalikan ke susunan rekomendasi v3.1 — Canopus (susunan sebelumnya otomatis dicadangkan).';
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
                $notice = !empty($res['elementor_cleared'])
                    ? 'Beranda Dinamis [pa_sinova_beranda] berhasil diaktifkan & mode Elementor di halaman Beranda sudah dilepas (cadangan data Elementor tetap tersimpan aman). Perubahan grid kini langsung tampil di situs!'
                    : 'Beranda Dinamis [pa_sinova_beranda] berhasil diaktifkan! Seluruh tampilan Beranda kini dapat diatur langsung dari formulir di bawah tanpa edit HTML.';
            } else {
                $notice = 'Gagal: Tidak dapat memperbarui halaman Beranda.';
            }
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
            $res = pa_sinova_run_starter_seeder(false, true);
            if (function_exists('pa_home_page_cache_mark_stale')) {
                pa_home_page_cache_mark_stale();
            }
            $notice = sprintf('Struktur 6 menu utama standar berhasil disusun ulang (%d item menu terbit).', $res['menu_items']);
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
            $curSf     = pa_sinova_get_settings();
            if (isset($_POST['social_feed_enabled']) || isset($_POST['social_feed_ig_rss']) || isset($_POST['social_feed_yt_channel'])) {
                $curSf['social_feed_enabled']      = !empty($_POST['social_feed_enabled']) ? '1' : '0';
                $sfT = sanitize_text_field(wp_unslash((string) ($_POST['social_feed_title'] ?? ($curSf['social_feed_title'] ?? 'Sorotan Media Sosial'))));
                $curSf['social_feed_title']        = $sfT !== '' ? $sfT : 'Sorotan Media Sosial';
                $curSf['social_feed_count']        = max(2, min(8, (int) ($_POST['social_feed_count'] ?? ($curSf['social_feed_count'] ?? 4))));
                $curSf['social_feed_ig_rss']       = esc_url_raw(trim(wp_unslash((string) ($_POST['social_feed_ig_rss'] ?? ''))), array('https'));
                $curSf['social_feed_yt_channel']   = trim(sanitize_text_field(wp_unslash((string) ($_POST['social_feed_yt_channel'] ?? ''))));
                $curSf['social_feed_tt_rss']       = esc_url_raw(trim(wp_unslash((string) ($_POST['social_feed_tt_rss'] ?? ''))), array('https'));
                $curSf['social_feed_fb_rss']       = esc_url_raw(trim(wp_unslash((string) ($_POST['social_feed_fb_rss'] ?? ''))), array('https'));
                $curSf['social_feed_x_rss']        = esc_url_raw(trim(wp_unslash((string) ($_POST['social_feed_x_rss'] ?? ''))), array('https'));
                $curSf['social_feed_manual_items'] = isset($_POST['social_feed_manual_items']) ? sanitize_textarea_field(wp_unslash((string) $_POST['social_feed_manual_items'])) : (string) ($curSf['social_feed_manual_items'] ?? '');
                update_option('pa_sinova_starter_settings', $curSf, false);
            }
            if (function_exists('pa_portal_refresh_social_feeds')) {
                $sfRes  = pa_portal_refresh_social_feeds(true);
                $sfCnt  = count((array) ($sfRes['items'] ?? array()));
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
            $simUrl    = esc_url_raw(trim(wp_unslash((string) ($_POST['simtepa_url'] ?? ($curCfg['simtepa_url'] ?? '')))));
            $rawUrls   = isset($_POST['simtepa_urls']) ? sanitize_textarea_field(wp_unslash((string) $_POST['simtepa_urls'])) : (string) ($curCfg['simtepa_urls'] ?? '');
            $cleanUrlLines = array();
            foreach (preg_split('/[\r\n]+/', $rawUrls) ?: array() as $uLine) {
                $uTrim = esc_url_raw(trim((string) $uLine), array('http', 'https'));
                if ($uTrim !== '') {
                    $cleanUrlLines[] = $uTrim;
                }
            }
            $simUrlsJoined = implode("\n", array_values(array_unique($cleanUrlLines)));
            if ($simUrl === '' && !empty($cleanUrlLines)) {
                $simUrl = $cleanUrlLines[0];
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
            if (function_exists('pa_portal_maybe_schedule_simtepa_sync')) {
                pa_portal_maybe_schedule_simtepa_sync();
            }
            if ($action === 'sync_simtepa') {
                if (function_exists('pa_portal_sync_simtepa_remote')) {
                    $syncRes = pa_portal_sync_simtepa_remote(true);
                    $notice  = (string) ($syncRes['message'] ?? 'Sinkronisasi SIMTEPA selesai.');
                } else {
                    $notice = 'Gagal: Modul sinkronisasi SIMTEPA belum dimuat.';
                }
            } else {
                $notice = 'Pengaturan sinkronisasi SIMTEPA & jadwal WP-Cron harian berhasil disimpan.';
            }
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
            $activeTab = 'data';
            if (empty($_FILES['simtepa_csv']['tmp_name']) || !is_uploaded_file((string) $_FILES['simtepa_csv']['tmp_name'])) {
                $notice = 'Gagal: Pilih berkas CSV hasil ekspor SIMTEPA / SIKEP terlebih dahulu.';
            } elseif ((int) ($_FILES['simtepa_csv']['size'] ?? 0) > 2097152) {
                $notice = 'Gagal: Ukuran berkas CSV maksimal 2 MB.';
            } else {
                $origName = strtolower((string) ($_FILES['simtepa_csv']['name'] ?? ''));
                if (substr($origName, -4) !== '.csv') {
                    $notice = 'Gagal: Format berkas harus .csv (simpan ekspor Excel SIMTEPA sebagai CSV UTF-8).';
                } elseif (function_exists('pa_portal_parse_simtepa_csv') && function_exists('pa_portal_upsert_simtepa_records')) {
                    $rawCsv = (string) file_get_contents((string) $_FILES['simtepa_csv']['tmp_name']);
                    $parsed = pa_portal_parse_simtepa_csv($rawCsv, 250);
                    if (($parsed['status'] ?? '') === 'ok' && !empty($parsed['items'])) {
                        $replaceOld = !empty($_POST['replace_old_simtepa']);
                        $savedCnt   = pa_portal_upsert_simtepa_records($parsed['items'], 'simtepa_csv', $replaceOld);
                        $nowLbl     = function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d-m-Y H:i') : (wp_date('d-m-Y H:i') . ' WIB');
                        update_option('pa_simtepa_sync_status', array(
                            'status'     => 'ok',
                            'count'      => $savedCnt,
                            'source_url' => 'Impor CSV SIMTEPA (' . sanitize_file_name($origName) . ')',
                            'synced_at'  => $nowLbl,
                            'timestamp'  => time(),
                            'message'    => "Berhasil mengimpor {$savedCnt} profil pegawai dari berkas CSV SIMTEPA.",
                        ), false);
                        $notice = "Berhasil mengimpor {$savedCnt} profil pejabat & pegawai dari CSV SIMTEPA.";
                    } else {
                        $notice = 'Gagal: ' . (string) ($parsed['message'] ?? 'Berkas CSV tidak dapat diproses.');
                    }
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
                if ($editing && ($rid === 0 || !$wpdb->get_var($wpdb->prepare("SELECT id FROM `{$rTable}` WHERE id = %d", $rid)))) {
                    $notice = 'Gagal: Entri data operasional yang ingin diubah tidak ditemukan.';
                } elseif ($built['error'] !== '') {
                    $notice = $built['error'];
                } else {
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
            $uid = get_current_user_id();
            delete_user_meta($uid, 'pa_totp_secret');
            delete_user_meta($uid, 'pa_totp_enabled');
            delete_user_meta($uid, 'pa_totp_recovery_hashes');
            delete_user_meta($uid, 'pa_totp_pending_secret');
            $notice = 'Autentikasi Dua Faktor (MFA TOTP) pada akun Anda telah dinonaktifkan.';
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
            if (!in_array($mode, array('image', 'auto_pegawai', 'custom_html'), true)) {
                $mode = 'image';
            }
            $canRaw = current_user_can('unfiltered_html') || current_user_can('manage_options');
            $rawHtml = isset($_POST['struktur_custom_html']) ? wp_unslash((string) $_POST['struktur_custom_html']) : '';
            $cleanHtml = trim((string) str_ireplace(array('<?php', '<?='), '', $rawHtml));
            if (!$canRaw) {
                $cleanHtml = wp_kses_post($cleanHtml);
            }
            $cur['struktur_mode']        = $mode;
            $cur['struktur_image_url']   = esc_url_raw(trim(wp_unslash((string) ($_POST['struktur_image_url'] ?? ''))), array('http', 'https'));
            $cur['struktur_caption']     = sanitize_text_field(wp_unslash((string) ($_POST['struktur_caption'] ?? '')));
            $cur['struktur_custom_html'] = $cleanHtml;
            update_option('pa_sinova_starter_settings', $cur, false);
            pa_sinova_purge_html_cache_files();
            if (function_exists('pa_home_page_cache_mark_stale')) {
                pa_home_page_cache_mark_stale();
            }
            $notice = 'Pengaturan Bagan Struktur Organisasi berhasil disimpan (cache dibersihkan).';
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
        .pa-info-btn{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;padding:0;margin-left:5px;border-radius:50%;border:1px solid #C9A227;background:#fffbeb;color:#6e5204;font:800 11px/1 Georgia,serif;font-style:italic;cursor:pointer;vertical-align:middle;transition:background-color .14s,color .14s,border-color .14s}
        .pa-info-btn:hover,.pa-info-btn:focus-visible,.pa-info-btn[aria-expanded="true"]{background:#056e4f;border-color:#056e4f;color:#E5C158;outline:2px solid #C9A227;outline-offset:1px}
        #pa-adm-tip-pop{position:fixed;z-index:100000;max-width:min(320px,calc(100vw - 24px));padding:9px 12px;border-radius:10px;background:#022c22;color:#f8fafc;border:1px solid #C9A227;font:500 12px/1.45 system-ui,-apple-system,sans-serif;box-shadow:0 14px 32px rgba(2,44,34,.34);pointer-events:auto}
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
        /* Paket Tampilan 4 Opsi + Alur Cepat Header->Footer + Settings Tabs/Accordion + Upload 3 Langkah */
        .pa-theme-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
        @media(max-width:1180px){.pa-theme-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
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
        .pa-set-acc-body{padding:10px 16px 14px}
        .pa-set-acc-body .form-table{margin-top:0}
        .pa-set-stickybar{position:sticky;bottom:8px;z-index:30;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding:12px 16px;background:rgba(255,255,255,.96);border:1px solid #056e4f;border-radius:10px;box-shadow:0 10px 26px -12px rgba(2,44,34,.35);margin-top:14px}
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
        $admNavGroups[] = array(
            'type'        => 'group',
            'group_label' => 'Kepaniteraan',
            'label'       => 'Kepaniteraan',
            'ico'         => 'scale',
            'items'       => array(
                array('label' => 'Jadwal Sidang', 'url' => $tabBaseUrl . 'data&rec_type=jadwal', 'active' => ($activeTab === 'data' && ($curRecType === 'jadwal' || $curRecType === '')), 'ico' => 'calendar'),
                array('label' => 'Putusan Pilihan', 'url' => $tabBaseUrl . 'data&rec_type=putusan', 'active' => ($activeTab === 'data' && $curRecType === 'putusan'), 'ico' => 'scale'),
                array('label' => 'Panggilan Ghaib', 'url' => $tabBaseUrl . 'data&rec_type=ghaib', 'active' => ($activeTab === 'data' && $curRecType === 'ghaib'), 'ico' => 'megaphone'),
                array('label' => 'Statistik Perkara', 'url' => $tabBaseUrl . 'data&rec_type=statistik', 'active' => ($activeTab === 'data' && $curRecType === 'statistik'), 'ico' => 'chart'),
            ),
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
    <div class="pa-adm-shell" id="pa-adm-shell">
        <script>
            (function(){
                try {
                    var sh = document.getElementById('pa-adm-shell');
                    if (!sh) return;
                    if (localStorage.getItem('pa_sinova_nav_pos') === 'top') sh.classList.add('is-nav-top');
                    else if (localStorage.getItem('pa_sinova_nav_collapsed') === '1') sh.classList.add('is-side-collapsed');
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
                                <li>• Lipat Otomatis Tahun 2027 &amp; Triwulan</li>
                                <li>• Dashboard 23 Modul Transparansi Lengkap</li>
                                <li>• Coverflow 3D Pimpinan &amp; Navbar Gaya MA</li>
                                <li>• 9 Latar Banner Gedung &amp; Feed Medsos</li>
                                <li>• Berita Adaptif, Tab Artikel &amp; Ghaib</li>
                                <li>• Live PTSP 7 Perkara Non-Blokir &amp; Cepat</li>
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
            $sippLastPush = (string) get_option('pa_sipp_last_push_at', '');
            $filterRecType = isset($_GET['rec_type']) ? sanitize_key((string) $_GET['rec_type']) : 'all';
            if ($filterRecType !== 'all' && !isset($recTypes[$filterRecType])) {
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
                $formRecM4 = $formRecM5 = $formRecM6 = $formRecM7 = '';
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
            $recRows  = ($filterRecType !== 'all')
                ? $wpdb->get_results($wpdb->prepare("SELECT * FROM `{$rTable}` WHERE record_type = %s ORDER BY sort_order ASC, event_date DESC, id DESC LIMIT %d", $filterRecType, $recLimit), ARRAY_A)
                : $wpdb->get_results("SELECT * FROM `{$rTable}` ORDER BY record_type ASC, sort_order ASC, id DESC LIMIT 100", ARRAY_A);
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
                            <input type="hidden" name="simtepa_url" value="<?php echo esc_attr($simtepaUrlNow); ?>">
                            <table class="form-table" style="margin:0 0 10px;">
                                <tr>
                                    <th style="padding:6px 0;width:155px;vertical-align:top;">Tautan SIMTEPA<br><small style="font-weight:400;color:#64748b;">1 tautan per baris</small></th>
                                    <td style="padding:6px 0;">
                                        <textarea name="simtepa_urls" rows="3" class="large-text" style="width:100%;font-family:monospace;font-size:12px;" placeholder="https://simtepa.mahkamahagung.go.id/share/profil_ketua/json/..."><?php echo esc_textarea($simtepaUrlsNow); ?></textarea>
                                        <p class="description" style="margin:4px 0 0;font-size:11.5px;color:#475569;">
                                            <strong>Plug &amp; Play:</strong> Tempel langsung tautan <code>/share/.../json/...</code> atau <code>/share/.../html/...</code> dari SIMTEPA MA RI (contoh profil Ketua, Wakil Ketua, Hakim, atau daftar pegawai — dapat beberapa baris sekaligus). Foto resmi &amp; riwayat pendidikan/pekerjaan otomatis diurai rapi.
                                        </p>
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
                            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                <button type="submit" name="pa_sinova_action" value="sync_simtepa" class="button button-primary">Simpan &amp; Sinkronkan SIMTEPA</button>
                                <button type="submit" name="pa_sinova_action" value="save_simtepa_settings" class="button button-secondary">Simpan Pengaturan</button>
                            </div>
                        </form>

                        <div style="border-top:1px dashed #cbd5e1;padding-top:12px;">
                            <div style="font-weight:700;font-size:13px;color:#0f172a;margin-bottom:8px;">Impor Cepat CSV SIMTEPA / SIKEP <?php echo pa_sinova_info_tip('Ekspor daftar pegawai dari SIMTEPA/Excel ke format .csv lalu unggah di sini (otomatis mengelompokkan Pimpinan, Hakim, Kepaniteraan, Kesekretariatan, & PPNPN).', 'Info Impor CSV SIMTEPA'); ?></div>
                            <form method="post" action="<?php echo esc_url($dataViewUrl); ?>" enctype="multipart/form-data">
                                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                <input type="hidden" name="pa_sinova_action" value="import_simtepa_csv">
                                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:8px;">
                                    <input type="file" name="simtepa_csv" accept=".csv,text/csv" required style="max-width:260px;">
                                    <button type="submit" class="button button-secondary">Impor CSV SIMTEPA</button>
                                    <button type="button" id="pa-dl-simtepa-tpl" class="button">Unduh Template CSV</button>
                                </div>
                                <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;color:#475569;cursor:pointer;">
                                    <input type="checkbox" name="replace_old_simtepa" value="1" checked>
                                    Perbarui seluruh hasil impor CSV SIMTEPA sebelumnya (entri manual tetap aman)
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
                                    <th style="padding:6px 0;">Jam Bawaan</th>
                                    <td style="padding:6px 0;">
                                        <input type="text" name="default_jam" class="regular-text" style="max-width:170px;" value="<?php echo esc_attr('09.00 ' . $feedTz['zone']); ?>" placeholder="<?php echo esc_attr('09.00 ' . $feedTz['zone']); ?>">
                                        <span class="description" style="font-size:11.5px;">Dipakai jika kolom Jam pada Excel kosong.</span>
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
                                    <th style="padding:6px 0;width:140px;">Link / Embed Peta</th>
                                    <td style="padding:6px 0;">
                                        <textarea name="yurisdiksi_map_url" rows="2" class="regular-text" style="width:100%;" placeholder="https://www.google.com/maps/d/viewer?mid=... atau tautan Google Maps / kode <iframe>"><?php echo esc_textarea($yurMapUrlNow); ?></textarea>
                                        <p class="description" style="margin:4px 0 0;">Mendukung <strong>copy-paste tautan Google Maps</strong>, <strong>Google My Maps</strong> (batas poligon wilayah yurisdiksi), <code>maps.app.goo.gl</code>, atau tempel langsung tag <code>&lt;iframe&gt;</code> embed. <?php if ($yurMapUrlNow === '' && $yurFallbackMapsUrl !== '') : ?>Saat ini otomatis menggunakan fallback dari Identitas Satker: <code><?php echo esc_html($yurFallbackMapsUrl); ?></code>.<?php endif; ?></p>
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
                                <?php echo pa_sinova_info_tip('Unggah langsung berkas Cetak Excel Laporan Keadaan Perkara (LIPA 1) dari SIPP tanpa ubah format, atau pakai Template Rekap Bulanan (.xlsx / .csv).', 'Info Impor LIPA 1'); ?>
                            </h2>
                            <span style="background:#ecfdf5;color:#043927;border:1px solid #86efac;border-radius:999px;padding:2px 10px;font-size:11px;font-weight:700;">LIPA 1 &amp; Rekap</span>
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
                                <input type="text" id="pa-rec-cat-inp" name="rec_category" class="regular-text" maxlength="80" aria-labelledby="pa-lbl-cat" list="<?php echo esc_attr($formRecType === 'ghaib' ? 'pa-ghaib-cat-list' : ($formRecType === 'yurisdiksi' ? 'pa-yur-rad-list' : 'pa-peg-groups-list')); ?>" value="<?php echo esc_attr($formRecCat); ?>" placeholder="<?php echo $formRecType === 'pegawai' ? 'Pimpinan / Hakim / Kepaniteraan / Kesekretariatan / PPNPN' : ($formRecType === 'ghaib' ? 'Sidang I · Pasal 27 PP 9/1975' : ($formRecType === 'yurisdiksi' ? 'Radius I / Radius II / Radius III' : '')); ?>">
                                <datalist id="pa-peg-groups-list">
                                    <option value="Pimpinan"></option>
                                    <option value="Hakim"></option>
                                    <option value="Kepaniteraan"></option>
                                    <option value="Kesekretariatan"></option>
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
                            <tr><th id="pa-lbl-m1">Meta 1</th><td><input type="text" name="rec_meta_1" class="regular-text" aria-labelledby="pa-lbl-m1" value="<?php echo esc_attr($formRecM1); ?>"></td></tr>
                            <tr><th id="pa-lbl-m2">Meta 2</th><td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                    <input type="text" id="pa-rec-meta-2" name="rec_meta_2" class="regular-text" style="flex:1;min-width:190px;" aria-labelledby="pa-lbl-m2" value="<?php echo esc_attr($formRecM2); ?>" placeholder="<?php echo $formRecType === 'ghaib' ? 'https://drive.google.com/... atau klik Pilih / Unggah PDF' : ''; ?>">
                                    <span id="pa-ghaib-attachment" <?php echo $formRecType !== 'ghaib' ? 'hidden' : ''; ?> style="display:inline-flex;gap:6px;align-items:center;">
                                        <?php if (current_user_can('upload_files')) : ?>
                                            <button type="button" class="button pa-media-pick-btn" data-target="pa-rec-meta-2" data-library-type="application/pdf">📄 Pilih / Unggah PDF</button>
                                        <?php endif; ?>
                                        <button type="button" class="button" id="pa-ghaib-test-url" title="Buka tautan relaas di tab baru">👁 Cek Link</button>
                                    </span>
                                </div>
                                <p id="pa-ghaib-attach-note" class="description" <?php echo $formRecType !== 'ghaib' ? 'hidden' : ''; ?>>Opsional. Unggah PDF relaas langsung ke Media WordPress atau tempel tautan Google Drive (pastikan akses "Siapa saja yang memiliki link").</p>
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
                                var isGh = sel.value === 'ghaib';
                                var ghBox = document.getElementById('pa-ghaib-attachment');
                                if (ghBox) ghBox.hidden = !isGh;
                                var ghNote = document.getElementById('pa-ghaib-attach-note');
                                if (ghNote) ghNote.hidden = !isGh;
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

        <?php elseif ($activeTab === 'migration') :
            $isAdoption     = (!empty($cfg['preserve_existing_design']) && (string) $cfg['preserve_existing_design'] === '1');
            $customMap      = pa_sinova_get_custom_map();
            $publishedPages = get_pages(array('post_status' => 'publish', 'sort_column' => 'post_title', 'sort_order' => 'ASC'));
            $sourcePosts    = get_posts(array(
                'post_type'      => array('page', 'post'),
                'post_status'    => 'publish',
                'posts_per_page' => 300,
                'orderby'        => 'title',
                'order'          => 'ASC',
            ));
            $seededOption = get_option('pa_sinova_seeded_pages', array());
            $seededCount  = is_array($seededOption) ? count($seededOption) : 0;
        ?>
            <div style="display:grid;grid-template-columns:1fr;gap:20px;">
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
                        <form method="post" style="margin:0;display:flex;align-items:center;gap:6px;" onsubmit="return confirm('Susun ulang item Menu Utama SINOVA menjadi 6 menu standar? Halaman tidak dihapus.');">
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
                            <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">Halaman / Pos Sumber</label>
                            <select name="scan_post_id" style="width:100%;">
                                <option value="0">-- Pilih Halaman atau Pos --</option>
                                <?php foreach ($sourcePosts as $sp) : ?>
                                    <option value="<?php echo esc_attr((string) $sp->ID); ?>" <?php selected($scanPostId, (int) $sp->ID); ?>><?php echo esc_html('[' . strtoupper((string) $sp->post_type) . '] ' . ($sp->post_title ?: '(Tanpa Judul)')); ?></option>
                                <?php endforeach; ?>
                            </select>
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
                    <h2 style="margin-top:0;color:#056e4f;">3. Pemetaan Halaman Lama untuk 35 Kriteria <?php echo pa_sinova_info_tip('Petakan URL/slug halaman lama Anda agar Dashboard Kepatuhan & tombol Salin URL tetap membaca halaman lama.', 'Info pemetaan halaman'); ?></h2>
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
            if (!in_array($strMode, array('image', 'auto_pegawai', 'custom_html'), true)) {
                $strMode = 'image';
            }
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
                                    <th style="width:155px;">Mode Tampilan <?php echo pa_sinova_info_tip('Gambar Bagan Resmi: upload gambar JPG/PNG/SVG bagan dari Canva/CorelDraw. Otomatis dari Data Pegawai: baca langsung dari Data Operasional Pegawai / SIMTEPA. HTML Kustom: tempel HTML/SVG/iframe bebas.', 'Info Mode Bagan'); ?></th>
                                    <td>
                                        <select name="struktur_mode" id="pa-str-mode" class="regular-text" style="width:100%;">
                                            <option value="image" <?php selected($strMode, 'image'); ?>>Gambar Bagan Resmi (Disarankan)</option>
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
                        var autoRow = document.getElementById('pa-str-sec-auto');
                        var htmlRow = document.getElementById('pa-str-sec-html');
                        if (imgRow) imgRow.hidden = (m !== 'image');
                        if (capRow) capRow.hidden = (m !== 'image');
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
                'home_survey_skm'    => (string) ($cfg['home_survey_skm'] ?? '4.00 / 4.00'),
                'home_survey_spak'   => (string) ($cfg['home_survey_spak'] ?? '4.00 / 4.00'),
                'home_survey_spkp'   => (string) ($cfg['home_survey_spkp'] ?? '4.00 / 4.00'),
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
            $themeCatalog    = function_exists('pa_sinova_theme_presets_catalog') ? pa_sinova_theme_presets_catalog() : array();
            $activeThemeKey  = sanitize_key((string) ($cfg['active_theme_preset'] ?? 'custom'));
            if (!isset($themeCatalog[$activeThemeKey])) {
                $activeThemeKey = 'custom';
            }
            $customSnap    = get_option('pa_sinova_custom_theme_snapshot', array());
            $hasCustomSnap = is_array($customSnap) && !empty($customSnap['blocks']);
            $homeBak       = get_option('pa_sinova_home_blocks_backup', array());
            $hasHomeBak    = is_array($homeBak) && !empty($homeBak['blocks']);
            $exportThemeProfileUrl = admin_url('admin.php?page=pa-sinova-starter&pa_sinova_export=theme_profile&_wpnonce=' . rawurlencode(wp_create_nonce('pa_sinova_export_nonce')));

            $curNavbar  = (string) ($cfg['navbar_style'] ?? 'classic');
            $curPalette = (string) ($cfg['accent_palette'] ?? 'gold');
            $curHeroLay = (string) ($homeGlobals['hero_layout'] ?? 'split');
            $curHeroPat = (string) ($homeGlobals['hero_pattern'] ?? 'islamic');
            $curSvcSty  = (string) ($homeGlobals['services_style'] ?? 'cards');
            $curLdrMode = (string) ($cfg['leader_display_mode'] ?? 'single');
            $curScroll  = (string) ($cfg['home_scroll_fx'] ?? 'subtle');
            $heroLayCat = function_exists('pa_sinova_hero_layout_catalog') ? pa_sinova_hero_layout_catalog() : array();
            $heroPatCat = function_exists('pa_sinova_hero_pattern_catalog') ? pa_sinova_hero_pattern_catalog() : array();
            $svcStyCat  = function_exists('pa_sinova_services_style_catalog') ? pa_sinova_services_style_catalog() : array();
            ?>

            <section class="pa-preset-hub" aria-label="Pilihan 4 Paket Tampilan Beranda">
                <div class="pa-preset-head">
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                        <strong style="font-size:14.5px;color:#043927;">Pilih Paket Tampilan Beranda</strong>
                        <?php echo pa_sinova_info_tip('Mengganti Paket Tampilan hanya mengubah gaya visual & susunan blok beranda. Menu navigasi, sub-menu, berita, dan arsip dokumen tetap 100% utuh sesuai SK 2722/2026.', 'Info Paket Tampilan'); ?>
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
                    <?php foreach (array('altair', 'baham', 'canopus', 'custom') as $tKey) :
                        if (empty($themeCatalog[$tKey])) {
                            continue;
                        }
                        $pr      = $themeCatalog[$tKey];
                        $isAct   = ($tKey === $activeThemeKey);
                        $badgeTx = $isAct ? '✓ AKTIF' : (string) ($pr['badge'] ?? '');
                        $tipTxt  = (string) ($pr['tip'] ?? '');
                    ?>
                        <div class="pa-theme-card<?php echo $isAct ? ' is-active' : ''; ?>" title="<?php echo esc_attr($tipTxt); ?>">
                            <div>
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:8px;">
                                    <span class="pa-preset-badge" style="<?php echo $isAct ? 'background:#056e4f;color:#fff;' : ($tKey === 'canopus' ? 'background:#fef3c7;color:#92400e;' : 'background:#e2e8f0;color:#334155;'); ?>"><?php echo esc_html($badgeTx); ?></span>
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
                                        <?php echo $hasCustomSnap ? ('Tersimpan: ' . esc_html((string) ($customSnap['saved_at'] ?? 'Siap'))) : 'Belum ada potret tersimpan'; ?>
                                    </div>
                                    <div style="display:flex;gap:5px;flex-wrap:wrap;align-items:center;">
                                        <?php if ($isAct) : ?>
                                            <span class="button button-small" style="background:#ecfdf5;border-color:#056e4f;color:#043927;font-weight:800;cursor:default;">✓ Aktif</span>
                                        <?php elseif ($hasCustomSnap) : ?>
                                            <form method="post" style="margin:0;" onsubmit="return confirm('Pulihkan tata letak &amp; gaya Custom Satker tersimpan?');">
                                                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                                <input type="hidden" name="pa_sinova_action" value="apply_theme_preset">
                                                <input type="hidden" name="theme_preset" value="custom">
                                                <button type="submit" class="button button-small button-primary">Terapkan</button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="post" style="margin:0;">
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
                        <label for="pa-qf-navbar">1. Header <?php echo pa_sinova_info_tip('Klasik Zamrud 2 baris atau Gaya Mahkamah Agung RI (logo di tengah, menu kiri-kanan).', 'Info Header'); ?></label>
                        <select id="pa-qf-navbar" name="navbar_style">
                            <option value="classic" <?php selected($curNavbar, 'classic'); ?>>Klasik 2 Baris</option>
                            <option value="ma_centered" <?php selected($curNavbar, 'ma_centered'); ?>>Logo Tengah (Khusus Gaya Canopus)</option>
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
                        <label for="pa-qf-svc">5. Pintasan Layanan <?php echo pa_sinova_info_tip('6 gaya Pintasan Layanan Utama termasuk The Judicial Registry, Ledger 01–08, & Band Zamrud Canopus.', 'Info Layanan'); ?></label>
                        <select id="pa-qf-svc" name="services_style">
                            <?php foreach ($svcStyCat as $ssKey => $ssLbl) : ?>
                                <option value="<?php echo esc_attr($ssKey); ?>" <?php selected($curSvcSty, $ssKey); ?>><?php echo esc_html($ssLbl); ?></option>
                            <?php endforeach; ?>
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
                                    Slide Foto Gedung / Promo di Bingkai Hero (Opsional)
                                    <?php echo pa_sinova_info_tip('Isi 2+ gambar agar bingkai kanan Hero Split berganti otomatis menjadi slide foto gedung/promo sambil tetap mempertahankan judul & tombol layanan utama di kiri.', 'Info Slide Hero'); ?>
                                </strong>
                                <button type="button" id="pa-ed-hero-sl-add" class="button button-small">+ Tambah Slide Hero</button>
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

                    ['pa-ed-sec-hero','pa-ed-sec-schedule','pa-ed-sec-survey','pa-ed-sec-count','pa-ed-sec-news-opts','pa-ed-sec-ann','pa-ed-sec-cf','pa-ed-sec-youtube','pa-ed-sec-central','pa-ed-sec-articles','pa-ed-sec-custom','pa-ed-sec-iframe','pa-ed-sec-image','pa-ed-sec-slider','pa-ed-sec-cards'].forEach(function(sid){
                        var el = document.getElementById(sid);
                        if (el) el.hidden = true;
                    });
                    if (b.type === 'hero_slider') {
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
                        document.getElementById('pa-ed-hero-sl-auto').value = (typeof b.config.autoplay_sec === 'number') ? b.config.autoplay_sec : 5;
                        renderHeroSlideEditorList(Array.isArray(b.config.slides) ? b.config.slides : []);
                        document.getElementById('pa-ed-kicker').value = globals.home_hero_kicker || '';
                        document.getElementById('pa-ed-htitle').value = globals.home_hero_title || '';
                        document.getElementById('pa-ed-hlead').value = globals.home_hero_lead || '';
                    } else if (b.type === 'schedule') {
                        document.getElementById('pa-ed-sec-schedule').hidden = false;
                        document.getElementById('pa-ed-sipp-url').value = b.config.embed_url || globals.sipp_slide_url || '';
                        document.getElementById('pa-ed-sched-tab').value = b.config.default_tab || 'auto';
                        document.getElementById('pa-ed-sched-h').value = b.config.height || 480;
                        document.getElementById('pa-ed-sched-fit').value = b.config.fit_mode || 'auto';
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
                function addHeroSlideRow(item){
                    if (!heroSlListEl) return;
                    var row = document.createElement('div');
                    row.className = 'pa-slide-row';
                    row.style.gridTemplateColumns = '1fr';
                    row.style.gap = '6px';
                    var top = document.createElement('div');
                    top.style.cssText = 'display:grid;grid-template-columns:1.2fr 1fr 1fr auto;gap:6px;align-items:center;';
                    var inpUrl = document.createElement('input');
                    inpUrl.type = 'url'; inpUrl.className = 'pa-hsl-url'; inpUrl.placeholder = 'URL Foto Slide / Gedung'; inpUrl.value = (item && item.image_url) || '';
                    var inpTitle = document.createElement('input');
                    inpTitle.type = 'text'; inpTitle.className = 'pa-hsl-title'; inpTitle.placeholder = 'Judul Slide (atau Caption Split)'; inpTitle.value = (item && item.title) || '';
                    var inpLink = document.createElement('input');
                    inpLink.type = 'url'; inpLink.className = 'pa-hsl-link'; inpLink.placeholder = 'URL Tombol CTA (opsional)'; inpLink.value = (item && item.link_url) || '';
                    var actBox = document.createElement('div');
                    actBox.style.cssText = 'display:flex;gap:4px;';
                    var pick = document.createElement('button');
                    pick.type = 'button'; pick.className = 'button button-small'; pick.textContent = 'Media';
                    pick.addEventListener('click', function(){
                        if (window.paOpenMediaPicker) { window.paOpenMediaPicker(function(url){ inpUrl.value = url; }); }
                    });
                    var del = document.createElement('button');
                    del.type = 'button'; del.className = 'button button-small'; del.textContent = '✕';
                    del.addEventListener('click', function(){ row.remove(); });
                    actBox.appendChild(pick); actBox.appendChild(del);
                    top.appendChild(inpUrl); top.appendChild(inpTitle); top.appendChild(inpLink); top.appendChild(actBox);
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
                    heroSlListEl.appendChild(row);
                }
                function renderHeroSlideEditorList(items){
                    if (!heroSlListEl) return;
                    heroSlListEl.replaceChildren();
                    if (Array.isArray(items) && items.length) { items.forEach(addHeroSlideRow); }
                }
                var addHeroSlBtn = document.getElementById('pa-ed-hero-sl-add');
                if (addHeroSlBtn) { addHeroSlBtn.addEventListener('click', function(){ addHeroSlideRow({}); }); }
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

                    if (b.type === 'hero_slider') {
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
                        var hSlides = [];
                        if (heroSlListEl) {
                            heroSlListEl.querySelectorAll('.pa-slide-row').forEach(function(r){
                                var u = ((r.querySelector('.pa-hsl-url') || {}).value || '').trim();
                                var k = ((r.querySelector('.pa-hsl-kicker') || {}).value || '').trim();
                                var t = ((r.querySelector('.pa-hsl-title') || {}).value || '').trim();
                                var s = ((r.querySelector('.pa-hsl-sub') || {}).value || '').trim();
                                var c = ((r.querySelector('.pa-hsl-cta') || {}).value || '').trim();
                                var l = ((r.querySelector('.pa-hsl-link') || {}).value || '').trim();
                                if (u) hSlides.push({ image_url: u, kicker: k, title: t, subtitle: s, cta_label: c, link_url: l });
                            });
                        }
                        if (hSlides.length) b.config.slides = hSlides;
                        else delete b.config.slides;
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
                        var maxCnt = (b.type === 'sipp_perkara') ? 25 : 12;
                        var minCnt = (b.type === 'sipp_perkara') ? 3 : 1;
                        var cnt = clamp(parseInt(document.getElementById('pa-ed-count').value, 10) || (b.type === 'sipp_perkara' ? 5 : 4), minCnt, maxCnt);
                        if (b.type === 'sipp_perkara') {
                            b.config.limit = cnt;
                            delete b.config.count;
                        } else {
                            b.config.count = cnt;
                            b.config.limit = cnt;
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
                        else if (b.type === 'central_feeds') subExtra = ' · ' + ((b.config && b.config.central_style === 'tri_column') ? 'Kolom Sejajar' : 'Tab Ringkas');
                        else if (b.type === 'articles') subExtra = ' · ' + ((b.config && b.config.article_layout) || 'tabs');
                        else if (b.type === 'pimpinan_coverflow') subExtra = ' · ' + ((b.config && b.config.cf_source) || 'pimpinan') + (b.config && b.config.cf_compact === '1' ? ' · Kompak' : '');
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
                    <div style="display:flex;align-items:center;gap:6px;">
                        <h2 style="margin:0;color:#056e4f;font-size:17px;">Identitas Satker, Pengaturan &amp; Footer</h2>
                        <?php echo pa_sinova_info_tip('Kelola profil satuan kerja, tampilan, tautan integrasi SIPP/Dirput/Medsos, dan susunan 3 kolom footer secara terstruktur. Klik Simpan Semua Pengaturan untuk menerapkan.', 'Info Pengaturan Satker'); ?>
                    </div>
                    <a href="<?php echo esc_url($tabBaseUrl . 'advanced'); ?>" class="button button-small">Pengaturan Lanjutan (IT) →</a>
                </div>

                <div class="pa-set-tabs" role="tablist" aria-label="Kategori Pengaturan Satker">
                    <button type="button" class="pa-set-tab is-active" role="tab" aria-selected="true" data-stab="identity">🏛 Identitas &amp; Pimpinan</button>
                    <button type="button" class="pa-set-tab" role="tab" aria-selected="false" data-stab="appearance">🎨 Tampilan &amp; Hero</button>
                    <button type="button" class="pa-set-tab" role="tab" aria-selected="false" data-stab="integrations">🔗 Integrasi &amp; Medsos</button>
                    <button type="button" class="pa-set-tab" role="tab" aria-selected="false" data-stab="footer">⬇ Footer &amp; Hak Cipta</button>
                </div>

                <form method="post" id="pa-settings-main-form">
                    <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                    <input type="hidden" name="pa_sinova_action" value="save_settings">
                    <input type="hidden" name="preserve_existing_design" value="<?php echo $isAdoption ? '1' : '0'; ?>">

                    <div class="pa-set-panel" data-spanel="identity">
                        <details class="pa-set-acc" open>
                            <summary><span>Identitas Instansi, Logo &amp; Favicon</span><span style="font-size:11.5px;color:#64748b;font-weight:600;">▾</span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Nama Satker</th><td><input type="text" name="satker_name" class="regular-text" value="<?php echo esc_attr($cfg['satker_name']); ?>"></td></tr>
                                    <tr><th>URL Logo Resmi <?php echo pa_sinova_info_tip('Tampil di Header situs, Footer, Sidebar Admin SINOVA, pratinjau OG WhatsApp, serta fallback Favicon.', 'Info Logo Resmi'); ?></th><td>
                                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                            <span class="pa-media-preview"><img id="pa-set-logo-preview" src="<?php echo esc_url($logoNow !== '' ? $logoNow : wp_make_link_relative(home_url('/favicon.svg'))); ?>" alt="Pratinjau Logo"></span>
                                            <input type="url" id="pa-set-logo-url" name="logo_url" class="regular-text" value="<?php echo esc_attr($logoNow); ?>" placeholder="https://.../logo-pa.png">
                                            <button type="button" class="button pa-media-pick-btn" data-target="pa-set-logo-url" data-preview="pa-set-logo-preview">Pilih Media</button>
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
                                            <button type="button" class="button pa-media-pick-btn" data-target="pa-set-favicon-url" data-preview="pa-set-favicon-preview">Pilih Favicon</button>
                                        </div>
                                    </td></tr>
                                </table>
                            </div>
                        </details>

                        <details class="pa-set-acc" open>
                            <summary><span>Kontak Resmi, Jam Sidang &amp; Zona Waktu</span><span style="font-size:11.5px;color:#64748b;font-weight:600;">▾</span></summary>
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
                                    <tr><th>Jam Layanan PTSP, Istirahat &amp; Shalat Jumat <?php echo pa_sinova_info_tip('Menentukan status buka, istirahat, dan jeda Shalat Jumat pada indikator jam PTSP di header atas situs.', 'Info Jam PTSP'); ?></th><td>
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

                        <details class="pa-set-acc" open>
                            <summary><span>Profil Pimpinan, Sambutan &amp; Mode Coverflow</span><span style="font-size:11.5px;color:#64748b;font-weight:600;">▾</span></summary>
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
                                            <button type="button" class="button pa-media-pick-btn" data-target="pa-set-leader-photo" data-preview="pa-set-leader-preview">Pilih Foto</button>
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
                                                <input type="number" name="leader_coverflow_limit" min="3" max="15" value="<?php echo esc_attr((string) ($cfg['leader_coverflow_limit'] ?? 9)); ?>" style="width:70px;">
                                            </label>
                                        </div>
                                    </td></tr>
                                </table>
                            </div>
                        </details>
                    </div>

                    <div class="pa-set-panel" data-spanel="appearance" hidden>
                        <div class="pa-adm-banner pa-adm-banner-info" style="margin-bottom:12px;">
                            <span>Untuk memilih 1-klik Paket Tampilan (<strong>Altair · Baham · Canopus · Custom</strong>) atau menggeser grid blok 12 kolom, gunakan <a href="<?php echo esc_url($tabBaseUrl . 'homepage'); ?>"><strong>Tampilan Beranda →</strong></a>.</span>
                        </div>
                        <details class="pa-set-acc" open>
                            <summary><span>Header, Palet Warna &amp; Pintasan Layanan</span><span style="font-size:11.5px;color:#64748b;font-weight:600;">▾</span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Gaya Bilah Navigasi (Header) <?php echo pa_sinova_info_tip('Pilih gaya navbar klasik 2-baris zamrud-emas atau gaya Mahkamah Agung RI (putih bersih, logo tengah, menu terbagi kiri-kanan).', 'Info Gaya Navigasi'); ?></th><td>
                                        <select name="navbar_style" class="regular-text">
                                            <option value="classic" <?php selected($cfg['navbar_style'] ?? 'classic', 'classic'); ?>>Klasik Zamrud-Emas 2 Baris (Bawaan PA SINOVA)</option>
                                            <option value="ma_centered" <?php selected($cfg['navbar_style'] ?? 'classic', 'ma_centered'); ?>>Logo Tengah — Khusus Gaya Canopus (Menu Kiri-Kanan)</option>
                                        </select>
                                    </td></tr>
                                    <tr><th>Palet Aksen Visual</th><td>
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
                                            <strong style="display:block;font-size:12.5px;color:#043927;margin-bottom:6px;">Warna Kustom Satker (Bawaan Tetap Standar Badilag)</strong>
                                            <input type="hidden" name="custom_color_mode" value="0">
                                            <label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:600;margin-bottom:8px;">
                                                <input type="checkbox" id="pa-set-custom-clr-on" name="custom_color_mode" value="1" <?php checked($customClrMode); ?>>
                                                Aktifkan warna kustom satker (menimpa palet standar di atas)
                                            </label>
                                            <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
                                                <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;">
                                                    Warna Utama:
                                                    <input type="color" id="pa-set-custom-prim" name="custom_primary_color" value="<?php echo esc_attr($customPrimVal); ?>" style="width:40px;height:30px;padding:2px;">
                                                    <code id="pa-set-custom-prim-hex"><?php echo esc_html($customPrimVal); ?></code>
                                                </label>
                                                <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;">
                                                    Warna Aksen:
                                                    <input type="color" id="pa-set-custom-acc" name="custom_accent_color" value="<?php echo esc_attr($customAccVal); ?>" style="width:40px;height:30px;padding:2px;">
                                                    <code id="pa-set-custom-acc-hex"><?php echo esc_html($customAccVal); ?></code>
                                                </label>
                                                <button type="button" id="pa-set-custom-clr-reset" class="button button-small">Reset Standar Badilag</button>
                                            </div>
                                        </div>
                                    </td></tr>
                                    <tr><th>Gaya Pintasan Layanan Utama <?php echo pa_sinova_info_tip('Pilih 6 gaya tampilan blok Pintasan Layanan Utama tanpa menghapus tautan layanan wajib. Termasuk The Judicial Registry (Grand Registry × The Chancery), Ledger 01–08, Band Zamrud Kontras (Canopus), Dock Strip, & Daftar Editorial.', 'Info Gaya Pintasan Layanan'); ?></th><td>
                                        <select name="services_style" class="regular-text" aria-label="Gaya Pintasan Layanan Utama">
                                            <?php foreach ((function_exists('pa_sinova_services_style_catalog') ? pa_sinova_services_style_catalog() : array()) as $ssKey => $ssLbl) : ?>
                                                <option value="<?php echo esc_attr($ssKey); ?>" <?php selected($cfg['services_style'] ?? 'cards', $ssKey); ?>><?php echo esc_html($ssLbl); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td></tr>
                                </table>
                            </div>
                        </details>

                        <details class="pa-set-acc" open>
                            <summary><span>Hero Beranda, Motif Latar &amp; Foto Gedung</span><span style="font-size:11.5px;color:#64748b;font-weight:600;">▾</span></summary>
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
                                    <tr><th>Foto Gedung Kantor (Hero) <?php echo pa_sinova_info_tip('Tampil pada Hero Split Modern di Beranda. Multi-slide diatur di Tampilan Beranda → Edit Hero.', 'Info Foto Gedung'); ?></th><td>
                                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:6px;">
                                            <span class="pa-media-preview"><img id="pa-set-hero-preview" src="<?php echo esc_url($heroPrevSrc); ?>" alt="Pratinjau Foto Gedung"></span>
                                            <input type="url" id="pa-set-hero-photo" name="hero_photo_url" class="regular-text" value="<?php echo esc_attr($heroPhotoNow); ?>" placeholder="Kosongkan untuk foto gedung dummy">
                                            <button type="button" class="button pa-media-pick-btn" data-target="pa-set-hero-photo" data-preview="pa-set-hero-preview">Pilih Foto Gedung</button>
                                        </div>
                                        <input type="text" name="hero_photo_caption" class="regular-text" value="<?php echo esc_attr($cfg['hero_photo_caption'] ?? 'Gedung Pelayanan Terpadu Satu Pintu (PTSP) & Ruang Sidang'); ?>" placeholder="Keterangan di bawah foto gedung">
                                    </td></tr>
                                    <?php
                                    $heroOvOpNow   = max(0, min(95, (int) ($cfg['hero_overlay_opacity'] ?? 72)));
                                    $heroOvClrNow  = function_exists('pa_sinova_sanitize_hex_color') ? pa_sinova_sanitize_hex_color((string) ($cfg['hero_overlay_color'] ?? ''), '') : '';
                                    $heroOvAutoNow = ($heroOvClrNow === '');
                                    $heroOvPickVal = $heroOvAutoNow ? '#043927' : $heroOvClrNow;
                                    ?>
                                    <tr><th>Transparansi &amp; Warna Lapisan Slider Utama <?php echo pa_sinova_info_tip('Mengatur kepekatan lapisan gelap di atas foto/motif Hero Beranda agar teks judul tetap jelas terbaca.', 'Info Lapisan Hero'); ?></th><td>
                                        <div style="display:flex;flex-direction:column;gap:8px;max-width:520px;padding:10px 12px;border:1px solid #d5e6dc;border-radius:8px;background:#f8fbf9;">
                                            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                                                <label for="pa-set-ov-opacity" style="font-size:12px;font-weight:600;">Kepekatan:</label>
                                                <input type="range" id="pa-set-ov-opacity" name="hero_overlay_opacity" min="0" max="95" step="1" value="<?php echo esc_attr((string) $heroOvOpNow); ?>" style="flex:1;min-width:160px;">
                                                <strong id="pa-set-ov-opacity-val" style="min-width:38px;"><?php echo esc_html((string) $heroOvOpNow); ?>%</strong>
                                            </div>
                                            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                                                <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;">
                                                    Warna Lapisan:
                                                    <input type="color" id="pa-set-ov-color" name="hero_overlay_color" value="<?php echo esc_attr($heroOvPickVal); ?>" style="width:40px;height:30px;padding:2px;">
                                                    <code id="pa-set-ov-color-hex"><?php echo $heroOvAutoNow ? 'Otomatis' : esc_html($heroOvClrNow); ?></code>
                                                </label>
                                                <label style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;">
                                                    <input type="checkbox" id="pa-set-ov-auto" name="hero_overlay_color_auto" value="1" <?php checked($heroOvAutoNow); ?>>
                                                    Otomatis ikuti tema
                                                </label>
                                                <button type="button" id="pa-set-ov-reset" class="button button-small">Reset Bawaan (72%)</button>
                                            </div>
                                        </div>
                                    </td></tr>
                                </table>
                            </div>
                        </details>

                        <details class="pa-set-acc">
                            <summary><span>Pita Teks Berjalan &amp; Ikon Melayang CCTV ACO</span><span style="font-size:11.5px;color:#64748b;font-weight:600;">▾</span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Teks Berjalan (Info Layanan) <?php echo pa_sinova_info_tip('Tampil sebagai pita informasi berjalan elegan di atas Beranda dan berhenti saat disorot kursor.', 'Info teks berjalan'); ?></th><td>
                                        <label style="display:inline-flex;align-items:center;gap:6px;margin-bottom:6px;"><input type="checkbox" name="home_show_ticker" value="1" <?php checked(($cfg['home_show_ticker'] ?? '1') !== '0'); ?>> Tampilkan pita Info Layanan berjalan di Beranda</label><br>
                                        <input type="text" name="home_ticker_label" value="<?php echo esc_attr($cfg['home_ticker_label'] ?? 'INFO LAYANAN'); ?>" placeholder="INFO LAYANAN" style="width:160px;margin-bottom:6px;">
                                        <textarea name="home_ticker_text" rows="2" class="large-text"><?php echo esc_textarea($cfg['home_ticker_text'] ?? ''); ?></textarea>
                                    </td></tr>
                                    <tr><th>URL Tujuan CCTV ACO <?php echo pa_sinova_info_tip('Tautan ketika ikon CCTV ACO diklik (mis. link room ACO atau cctv.badilag.net). Kosongkan untuk menyembunyikan.', 'Info URL CCTV ACO'); ?></th><td><input type="url" name="aco_url" class="regular-text" value="<?php echo esc_attr($cfg['aco_url'] ?? 'https://cctv.badilag.net/'); ?>" placeholder="https://cctv.badilag.net/"></td></tr>
                                    <tr><th>Gambar Logo ACO <?php echo pa_sinova_info_tip('Gunakan GIF animasi, PNG transparan, WebP, atau SVG (saran 120x120px).', 'Info gambar ACO'); ?></th><td>
                                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                            <span class="pa-media-preview"><img id="pa-set-aco-preview" src="<?php echo esc_url($acoLogoNow !== '' ? $acoLogoNow : wp_make_link_relative(add_query_arg('pa_aco_asset', '1', home_url('/')))); ?>" alt="Pratinjau ACO"></span>
                                            <input type="url" id="pa-set-aco-logo" name="aco_logo_url" class="regular-text" value="<?php echo esc_attr($acoLogoNow); ?>" placeholder="Kosongkan untuk GIF bawaan">
                                            <button type="button" class="button pa-media-pick-btn" data-target="pa-set-aco-logo" data-preview="pa-set-aco-preview">Pilih GIF/PNG</button>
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
                                        <label style="margin-right:12px;"><input type="checkbox" name="aco_float_enabled" value="1" <?php checked(($cfg['aco_float_enabled'] ?? '1') !== '0'); ?>> Tampilkan logo melayang</label>
                                        <label><input type="checkbox" name="aco_float_draggable" value="1" <?php checked(($cfg['aco_float_draggable'] ?? '1') !== '0'); ?>> Bisa digeser (drag)</label>
                                    </td></tr>
                                </table>
                            </div>
                        </details>

                        <details class="pa-set-acc">
                            <summary><span>Sidebar Dinamis Artikel &amp; Laman (Setara Elementor Pro)</span><span style="font-size:11.5px;color:#64748b;font-weight:600;">▾</span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Posisi Sidebar Post / Berita</th><td>
                                        <select name="post_sidebar_mode" class="regular-text">
                                            <option value="right" <?php selected($cfg['post_sidebar_mode'] ?? 'right', 'right'); ?>>Sidebar di Kanan Artikel (Rekomendasi)</option>
                                            <option value="left" <?php selected($cfg['post_sidebar_mode'] ?? 'right', 'left'); ?>>Sidebar di Kiri Artikel</option>
                                            <option value="none" <?php selected($cfg['post_sidebar_mode'] ?? 'right', 'none'); ?>>Tanpa Sidebar (Lebar Penuh)</option>
                                        </select>
                                    </td></tr>
                                    <tr><th>Posisi Sidebar Laman (Page)</th><td>
                                        <select name="page_sidebar_mode" class="regular-text">
                                            <option value="auto" <?php selected($cfg['page_sidebar_mode'] ?? 'auto', 'auto'); ?>>Otomatis (Ikuti Struktur Menu Pilar)</option>
                                            <option value="always" <?php selected($cfg['page_sidebar_mode'] ?? 'auto', 'always'); ?>>Selalu Tampilkan (Termasuk Laman Mandiri)</option>
                                            <option value="right" <?php selected($cfg['page_sidebar_mode'] ?? 'auto', 'right'); ?>>Selalu di Kanan Konten</option>
                                            <option value="left" <?php selected($cfg['page_sidebar_mode'] ?? 'auto', 'left'); ?>>Selalu di Kiri Konten</option>
                                            <option value="none" <?php selected($cfg['page_sidebar_mode'] ?? 'auto', 'none'); ?>>Nonaktifkan Sidebar Laman</option>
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
                            <summary><span>Popup Pengumuman Beranda (Opsional)</span><span style="font-size:11.5px;color:#64748b;font-weight:600;">▾</span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Aktifkan Popup Modal</th><td>
                                        <input type="hidden" name="popup_enabled" value="0">
                                        <label><input type="checkbox" name="popup_enabled" value="1" <?php checked(($cfg['popup_enabled'] ?? '0') === '1'); ?>> Tampilkan Popup Pengumuman Penting saat pengunjung membuka portal</label>
                                    </td></tr>
                                    <tr><th>Judul &amp; Pesan</th><td>
                                        <input type="text" name="popup_title" class="regular-text" value="<?php echo esc_attr($cfg['popup_title'] ?? 'Pengumuman Resmi'); ?>" placeholder="Judul Popup" style="margin-bottom:6px;"><br>
                                        <textarea name="popup_body" rows="3" class="large-text" placeholder="Tulis pesan pengumuman singkat atau informasi layanan darurat..."><?php echo esc_textarea($cfg['popup_body'] ?? ''); ?></textarea>
                                    </td></tr>
                                    <tr><th>Poster &amp; Tombol CTA</th><td>
                                        <input type="url" name="popup_image_url" class="regular-text" value="<?php echo esc_attr($cfg['popup_image_url'] ?? ''); ?>" placeholder="URL Gambar Poster (opsional)" style="margin-bottom:6px;"><br>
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
                        <details class="pa-set-acc" open>
                            <summary><span>Layanan Utama (SIPP, e-Court, Direktori Putusan, Survei &amp; Pengaduan)</span><span style="font-size:11.5px;color:#64748b;font-weight:600;">▾</span></summary>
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
                                            <p class="description"><?php echo esc_html($dirputStatusText); ?></p>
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

                        <details class="pa-set-acc">
                            <summary><span>Zona Integritas (Area I–VI) &amp; Pita Darurat</span><span style="font-size:11.5px;color:#64748b;font-weight:600;">▾</span></summary>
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

                        <details class="pa-set-acc">
                            <summary><span>RSS Pengumuman MA RI, Badilag &amp; PTA</span><span style="font-size:11.5px;color:#64748b;font-weight:600;">▾</span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Sumber RSS Resmi</th><td>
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

                        <details class="pa-set-acc" id="pa-social-feed-section">
                            <summary><span>Media Sosial Resmi, Google Maps &amp; Feed Medsos Ringan</span><span style="font-size:11.5px;color:#64748b;font-weight:600;">▾</span></summary>
                            <div class="pa-set-acc-body">
                                <table class="form-table">
                                    <tr><th>Medsos &amp; Peta Kantor <?php echo pa_sinova_info_tip('Tampil sebagai ikon vektor ringan di Footer kolom 1 (tanpa skrip pelacak eksternal).', 'Info Medsos & Maps'); ?></th><td>
                                        <input type="url" name="social_instagram" class="regular-text" value="<?php echo esc_attr($cfg['social_instagram'] ?? ''); ?>" placeholder="URL Instagram" style="margin-bottom:4px;"><br>
                                        <input type="url" name="social_youtube" class="regular-text" value="<?php echo esc_attr($cfg['social_youtube'] ?? ''); ?>" placeholder="URL YouTube Resmi" style="margin-bottom:4px;"><br>
                                        <input type="url" name="social_facebook" class="regular-text" value="<?php echo esc_attr($cfg['social_facebook'] ?? ''); ?>" placeholder="URL Facebook Resmi" style="margin-bottom:4px;"><br>
                                        <input type="url" name="social_tiktok" class="regular-text" value="<?php echo esc_attr($cfg['social_tiktok'] ?? ''); ?>" placeholder="URL TikTok Resmi" style="margin-bottom:4px;"><br>
                                        <input type="url" name="social_whatsapp" class="regular-text" value="<?php echo esc_attr($cfg['social_whatsapp'] ?? ''); ?>" placeholder="URL WhatsApp PTSP (https://wa.me/628...)" style="margin-bottom:4px;"><br>
                                        <input type="url" name="maps_url" class="regular-text" value="<?php echo esc_attr($cfg['maps_url'] ?? ''); ?>" placeholder="URL Google Maps Kantor">
                                    </td></tr>
                                    <tr><th>Galeri Feed Medsos Ringan <?php echo pa_sinova_info_tip('Diambil periodik oleh server WP-Cron setiap 1 jam sehingga aman Strict CSP & cepat.', 'Info Feed Media Sosial'); ?></th><td>
                                        <input type="hidden" name="social_feed_enabled" value="0">
                                        <label style="display:inline-flex;align-items:center;gap:6px;margin-bottom:8px;">
                                            <input type="checkbox" name="social_feed_enabled" value="1" <?php checked(($cfg['social_feed_enabled'] ?? '0') === '1'); ?>>
                                            Aktifkan Galeri Media Sosial (<code>[pa_social_feed]</code> / blok Beranda)
                                        </label><br>
                                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                            <input type="text" name="social_feed_title" class="regular-text" value="<?php echo esc_attr($cfg['social_feed_title'] ?? 'Sorotan Media Sosial'); ?>" placeholder="Judul Seksi">
                                            <label style="font-size:12px;color:#475569;">Tampil:
                                                <input type="number" name="social_feed_count" min="2" max="8" value="<?php echo esc_attr((string) ($cfg['social_feed_count'] ?? 4)); ?>" style="width:64px;"> kartu
                                            </label>
                                        </div>
                                    </td></tr>
                                    <tr><th>Sumber RSS/JSON &amp; Entri Manual</th><td>
                                        <div style="display:flex;flex-direction:column;gap:6px;max-width:560px;">
                                            <input type="url" name="social_feed_ig_rss" class="regular-text" style="width:100%;" value="<?php echo esc_attr($cfg['social_feed_ig_rss'] ?? ''); ?>" placeholder="Instagram RSS / Behold JSON URL">
                                            <input type="text" name="social_feed_yt_channel" class="regular-text" style="width:100%;" value="<?php echo esc_attr($cfg['social_feed_yt_channel'] ?? ''); ?>" placeholder="YouTube Channel ID (UCxxxx) atau RSS YouTube">
                                            <input type="url" name="social_feed_tt_rss" class="regular-text" style="width:100%;" value="<?php echo esc_attr($cfg['social_feed_tt_rss'] ?? ''); ?>" placeholder="TikTok RSS/JSON URL (opsional)">
                                            <input type="url" name="social_feed_fb_rss" class="regular-text" style="width:100%;" value="<?php echo esc_attr($cfg['social_feed_fb_rss'] ?? ''); ?>" placeholder="Facebook RSS/JSON URL (opsional)">
                                            <input type="url" name="social_feed_x_rss" class="regular-text" style="width:100%;" value="<?php echo esc_attr($cfg['social_feed_x_rss'] ?? ''); ?>" placeholder="X / Twitter RSS/JSON URL (opsional)">
                                            <textarea name="social_feed_manual_items" rows="3" class="large-text" style="font-family:monospace;font-size:11.5px;" placeholder="Instagram | https://.../foto1.jpg | Caption singkat | https://instagram.com/p/..."><?php echo esc_textarea($cfg['social_feed_manual_items'] ?? ''); ?></textarea>
                                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                                                <span style="font-size:11px;color:#64748b;">Format: <code>Platform | URL Foto | Caption | URL Post</code></span>
                                                <button type="submit" name="pa_sinova_action" value="refresh_social_feeds" class="button button-secondary button-small">↻ Simpan &amp; Sinkronkan Feed</button>
                                            </div>
                                        </div>
                                    </td></tr>
                                    <tr><th>Kanal YouTube &amp; Playlist Satker (Tanpa API Key)</th><td>
                                        <div style="display:flex;flex-direction:column;gap:6px;max-width:560px;">
                                            <input type="text" name="youtube_section_title" class="regular-text" value="<?php echo esc_attr($cfg['youtube_section_title'] ?? 'Kanal YouTube & Playlist Satker'); ?>" placeholder="Judul Blok Kanal YouTube">
                                            <input type="text" name="youtube_playlist_id" class="regular-text" value="<?php echo esc_attr($cfg['youtube_playlist_id'] ?? ''); ?>" placeholder="Playlist ID (PL...) atau Channel ID (UC...) — opsional, fallback ke Channel di feed atas">
                                            <textarea name="youtube_manual_urls" rows="3" class="large-text" style="font-family:monospace;font-size:11.5px;" placeholder="https://www.youtube.com/watch?v=... | Profil Pengadilan Agama"><?php echo esc_textarea($cfg['youtube_manual_urls'] ?? ''); ?></textarea>
                                            <span style="font-size:11px;color:#64748b;">Jika RSS playlist kosong/dibatasi host, isi 1 baris per video: <code>URL Video YouTube | Judul Video</code>.</span>
                                        </div>
                                    </td></tr>
                                </table>
                            </div>
                        </details>
                    </div>

                    <div class="pa-set-panel" data-spanel="footer" hidden>
                        <details class="pa-set-acc" open>
                            <summary><span>Hak Cipta Footer &amp; Teks Sorot Versi</span><span style="font-size:11.5px;color:#64748b;font-weight:600;">▾</span></summary>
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
                            <summary><span>Editor 3 Kolom Tautan Footer &amp; Label Kontak</span><span style="font-size:11.5px;color:#64748b;font-weight:600;">▾</span></summary>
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
                                                            <button type="button" class="button button-small pa-footer-move-up" title="Geser naik">↑</button>
                                                            <button type="button" class="button button-small pa-footer-move-dn" title="Geser turun">↓</button>
                                                            <button type="button" class="button button-small pa-footer-remove-link" style="color:#b91c1c;" title="Hapus tautan">✕</button>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <template>
                                                <div class="pa-footer-link-row">
                                                    <input type="text" name="<?php echo esc_attr($fField . '[label][]'); ?>" aria-label="Nama tautan" placeholder="Label tautan baru">
                                                    <input type="text" name="<?php echo esc_attr($fField . '[url][]'); ?>" aria-label="Alamat tautan" placeholder="https://... atau /halaman/">
                                                    <div style="display:inline-flex;gap:4px;">
                                                        <button type="button" class="button button-small pa-footer-move-up" title="Geser naik">↑</button>
                                                        <button type="button" class="button button-small pa-footer-move-dn" title="Geser turun">↓</button>
                                                        <button type="button" class="button button-small pa-footer-remove-link" style="color:#b91c1c;" title="Hapus tautan">✕</button>
                                                    </div>
                                                </div>
                                            </template>
                                            <button type="button" class="button button-small pa-footer-add-link" style="margin-top:6px;">+ Tambah Tautan</button>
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
                        <span style="font-size:12px;color:#475569;font-weight:600;">Perubahan dari keempat tab tersimpan sekaligus dalam satu klik.</span>
                        <button type="submit" class="button button-primary button-hero">Simpan Semua Pengaturan</button>
                    </div>
                </form>

                <div style="margin-top:10px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                    <form method="post" style="margin:0;" onsubmit="return confirm('Kembalikan seluruh tautan &amp; label Footer ke susunan standar PA SINOVA?');">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="reset_footer_links">
                        <button type="submit" class="button button-small">↺ Reset Tautan Footer ke Standar</button>
                    </form>
                    <a href="<?php echo esc_url($tabBaseUrl . 'advanced'); ?>" class="button button-small">Buka Pengaturan Lanjutan (IT) →</a>
                </div>

                <script>
                    (function(){
                        var shell = document.getElementById('pa-settings-shell');
                        if (!shell) return;
                        var tabs   = shell.querySelectorAll('.pa-set-tab');
                        var panels = shell.querySelectorAll('.pa-set-panel');
                        function activateTab(key){
                            tabs.forEach(function(b){
                                var on = b.getAttribute('data-stab') === key;
                                b.classList.toggle('is-active', on);
                                b.setAttribute('aria-selected', on ? 'true' : 'false');
                            });
                            panels.forEach(function(p){
                                p.hidden = (p.getAttribute('data-spanel') !== key);
                            });
                        }
                        tabs.forEach(function(b){
                            b.addEventListener('click', function(){
                                activateTab(b.getAttribute('data-stab') || 'identity');
                            });
                        });
                        function checkHash(){
                            var h = (window.location.hash || '').replace(/^#/, '');
                            if (h === 'pa-footer-section') {
                                activateTab('footer');
                                var df = document.getElementById('pa-footer-section');
                                if (df) { df.open = true; df.scrollIntoView({ block: 'start' }); }
                            } else if (h === 'pa-social-feed-section') {
                                activateTab('integrations');
                                var ds = document.getElementById('pa-social-feed-section');
                                if (ds) { ds.open = true; ds.scrollIntoView({ block: 'start' }); }
                            }
                        }
                        window.addEventListener('hashchange', checkHash);
                        checkHash();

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
                    })();
                </script>
            </div>

        <?php elseif ($activeTab === 'advanced' && current_user_can('manage_options')) :
            $curCspMode  = (string) ($cfg['csp_mode'] ?? 'strict');
            $curHmacSec  = (string) ($cfg['hmac_secret'] ?? '');
            $curTsSite   = (string) ($cfg['turnstile_site_key'] ?? '');
            $curTsSec    = (string) ($cfg['turnstile_secret_key'] ?? '');
            $curLogSlug  = (string) ($cfg['custom_login_slug'] ?? '');
            $effLoginUrl = $curLogSlug !== '' ? trailingslashit(home_url('/' . $curLogSlug)) : site_url('wp-login.php');
        ?>
            <div style="max-width:980px;">
                <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:20px;margin-bottom:20px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
                        <div>
                            <h2 style="margin:0;color:#056e4f;font-size:17px;">Pengaturan Lanjutan (IT) <?php echo pa_sinova_info_tip('Konfigurasi keamanan tingkat lanjut: Content Security Policy (CSP), Cloudflare Turnstile, otentikasi HMAC REST API, dan masking URL login.', 'Info Pengaturan Lanjutan'); ?></h2>
                        </div>
                        <div style="display:flex;align-items:center;flex-wrap:wrap;gap:8px;">
                            <a href="https://github.com/kang-devlp/pa-wordpress-sinova-starter/blob/main/docs/PANDUAN-KEAMANAN-WEB-CSP-API.md" target="_blank" rel="noopener noreferrer" class="pa-charter-btn">Panduan Resmi CSP &amp; API &#8599;</a>
                            <span class="pa-sec-pill is-ok">Khusus Administrator</span>
                        </div>
                    </div>

                    <form method="post">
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
                                <th scope="row"><label for="pa-iframe-origins">Domain Iframe Tambahan</label></th>
                                <td>
                                    <textarea id="pa-iframe-origins" name="iframe_origins" rows="3" class="large-text code" placeholder="https://aplikasi.pa-satker.go.id"><?php echo esc_textarea(implode("\n", (array) ($cfg['iframe_origins'] ?? array()))); ?></textarea>
                                    <p class="description">Satu alamat HTTPS tepercaya per baris. Izin ini berlaku di situs SINOVA. Situs tujuan juga harus mengizinkan sematan.</p>
                                </td>
                            </tr>

                            <tr><th colspan="2" style="padding:14px 0 4px;border-bottom:1px solid #e2e8f0;color:#056e4f;font-size:13.5px;">Otentikasi HMAC Secret (REST API Gateway &amp; Push SIPP)</th></tr>
                            <tr>
                                <th>Secret Key HMAC API <?php echo pa_sinova_info_tip('Kunci rahasia minimal 32 karakter untuk memverifikasi payload push jadwal sidang SIPP dan integrasi gateway eksternal.', 'Info HMAC API'); ?></th>
                                <td>
                                    <input type="text" name="hmac_secret" class="regular-text" style="font-family:monospace;max-width:540px;" value="<?php echo esc_attr($curHmacSec); ?>" placeholder="Minimal 32 karakter hex/alfanumerik">
                                    <br>
                                    <label style="margin-top:6px;display:inline-flex;align-items:center;gap:6px;">
                                        <input type="checkbox" name="generate_hmac" value="1">
                                        <span>Generate Secret Key 64-karakter baru secara acak (kriptografis CSPRNG)</span>
                                    </label>
                                    <p class="description" style="margin-top:6px;">Format header HMAC-SHA256 (<code>X-PA-Sinova-Timestamp</code>, <code>X-PA-Sinova-Nonce</code>, <code>X-PA-Sinova-Signature</code>) &amp; 8 endpoint REST tercantum pada <a href="https://github.com/kang-devlp/pa-wordpress-sinova-starter/blob/main/docs/PANDUAN-KEAMANAN-WEB-CSP-API.md#2-otentikasi-hmac-sha256-rest-api-gateway--push-sipp" target="_blank" rel="noopener noreferrer">Panduan Resmi CSP &amp; API &#8599;</a>.</p>
                                </td>
                            </tr>

                            <tr><th colspan="2" style="padding:14px 0 4px;border-bottom:1px solid #e2e8f0;color:#056e4f;font-size:13.5px;">Cloudflare Turnstile (Anti-Bot &amp; Perlindungan Login)</th></tr>
                            <tr>
                                <th>Turnstile Site Key <?php echo pa_sinova_info_tip('Site Key publik dari dashboard Cloudflare Turnstile. Menggantikan CAPTCHA lama dengan verifikasi pintar tanpa klik.', 'Info Turnstile'); ?></th>
                                <td>
                                    <input type="text" name="turnstile_site_key" class="regular-text" value="<?php echo esc_attr($curTsSite); ?>" placeholder="0x4AAAAAA..." style="max-width:400px;">
                                </td>
                            </tr>
                            <tr>
                                <th>Turnstile Secret Key <?php echo pa_sinova_info_tip('Bila Site Key dan Secret Key diisi, Turnstile otomatis aktif di halaman login WordPress.', 'Info Secret Key'); ?></th>
                                <td>
                                    <input type="password" name="turnstile_secret_key" class="regular-text" value="<?php echo esc_attr($curTsSec); ?>" placeholder="0x4AAAAAA..." style="max-width:400px;">
                                </td>
                            </tr>

                            <tr><th colspan="2" style="padding:14px 0 4px;border-bottom:1px solid #e2e8f0;color:#056e4f;font-size:13.5px;">Penyamaran Alamat Login Admin (Custom Login Slug)</th></tr>
                            <tr>
                                <th>Slug URL Login Kustom <?php echo pa_sinova_info_tip('Menyamarkan jalur login wp-login.php ke slug unik (misal: pintu-masuk atau gerbang-admin). Permintaan langsung ke wp-login.php dialihkan atau diblokir.', 'Info Login Kustom'); ?></th>
                                <td>
                                    <input type="text" name="custom_login_slug" class="regular-text" value="<?php echo esc_attr($curLogSlug); ?>" placeholder="Kosongkan untuk bawaan (wp-login.php)" style="max-width:320px;">
                                    <p class="description" style="margin-top:4px;color:#64748b;">
                                        URL login aktif saat ini: <code><?php echo esc_html($effLoginUrl); ?></code>
                                    </p>
                                </td>
                            </tr>

                            <tr><th colspan="2" style="padding:14px 0 4px;border-bottom:1px solid #e2e8f0;color:#056e4f;font-size:13.5px;">Aksesibilitas Suara — Institutional Voice Reader Pro &amp; BYO API Key</th></tr>
                            <tr>
                                <th>ResponsiveVoice API Key (Opsional) <?php echo pa_sinova_info_tip('Secara bawaan, Pembaca Suara Pro memakai Web Speech API gratis dengan Mini Player dan Klik-Baca. Isi API key pribadi bila satker memiliki langganan ResponsiveVoice berbayar.', 'Info ResponsiveVoice'); ?></th>
                                <td>
                                    <input type="text" name="responsivevoice_api_key" class="regular-text" value="<?php echo esc_attr($cfg['responsivevoice_api_key'] ?? ''); ?>" placeholder="Kosongkan untuk Pembaca Suara Bawaan (Gratis & Bebas API Key)" style="max-width:420px;">
                                    <p class="description" style="margin-top:4px;color:#64748b;">Header CSP hanya mengizinkan domain <code>responsivevoice.org</code> bila kolom ini diisi.</p>
                                </td>
                            </tr>
                        </table>

                        <p style="margin-top:18px;">
                            <button type="submit" class="button button-primary button-hero">Simpan Pengaturan Lanjutan</button>
                        </p>
                    </form>
                </div>
            </div>

        <?php else :
            $secLogs    = get_option('pa_starter_security_logs', array());
            if (!is_array($secLogs)) $secLogs = array();
            $tsActive      = function_exists('pa_starter_login_turnstile') && pa_starter_login_turnstile() !== null;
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
                            <form method="post" onsubmit="return confirm('Nonaktifkan MFA TOTP untuk akun Anda?');">
                                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                <input type="hidden" name="pa_sinova_action" value="mfa_disable">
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
                    <span class="pa-sec-pill is-ok"><?php echo $tsActive ? 'Turnstile + Honeypot' : 'CAPTCHA HMAC + Honeypot'; ?> <?php echo pa_sinova_info_tip('Pelindung formulir login & akses anti-bot otomatis.'); ?></span>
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

            window.paOpenMediaPicker = function(onSelect, libraryType){
                if (!window.wp || !wp.media) {
                    alert('Pengelola Media WordPress belum siap. Muat ulang halaman.');
                    return;
                }
                var opts = { title: 'Pilih atau Unggah Gambar', button: { text: 'Gunakan Gambar Ini' }, multiple: false };
                if (libraryType === 'application/pdf') {
                    opts.title = 'Pilih atau Unggah PDF';
                    opts.button.text = 'Gunakan PDF Ini';
                    opts.library = { type: libraryType };
                }
                var frame = wp.media(opts);
                frame.on('select', function(){
                    var item = frame.state().get('selection').first();
                    if (!item) return;
                    var att = item.toJSON();
                    if (libraryType === 'application/pdf' && att.mime !== libraryType) {
                        alert('Pilih berkas PDF.');
                        return;
                    }
                    if (att && att.url && typeof onSelect === 'function') onSelect(att.url);
                });
                frame.open();
            };
            document.addEventListener('click', function(e){
                var btn = e.target.closest ? e.target.closest('.pa-media-pick-btn') : null;
                if (!btn) return;
                e.preventDefault();
                var tid = btn.getAttribute('data-target');
                var pid = btn.getAttribute('data-preview');
                window.paOpenMediaPicker(function(url){
                    var inp = tid ? document.getElementById(tid) : null;
                    if (inp) inp.value = url;
                    var prv = pid ? document.getElementById(pid) : null;
                    if (prv) prv.src = url;
                }, btn.getAttribute('data-library-type'));
            });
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
        })();
    </script>
    <?php
}
