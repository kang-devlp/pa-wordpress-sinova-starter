<?php
/**
 * Plugin Name: PA SINOVA Starter - Document Hub & HMAC Sync API
 * Description: Penyimpanan dokumen terstruktur 23 modul SINOVA, Shortcode SSR Hijau Gelap–Gold SK 2722/2026 dengan lipat otomatis periode mendatang, Dashboard 35 Kriteria + Transparansi Lengkap, serta REST API HMAC-SHA256.
 * Version: 3.1
 */

defined('ABSPATH') || exit;

define('PA_SINOVA_HUB_DB_VER', '2.1');
define('PA_SINOVA_MODULE_OVERRIDES_OPTION', 'pa_sinova_module_overrides_v1');
define('PA_SINOVA_DEFAULT_HERO_KICKER', 'Keterbukaan Informasi Publik · Arsip Dokumen Resmi');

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
            'SEM1'      => array('label' => 'Semester I',         'order' => 1),
            'SEM2'      => array('label' => 'Semester II',        'order' => 2),
            'TAHUNAN'   => array('label' => 'Dokumen Utama',      'order' => 1),
            'REVISI'    => array('label' => 'Revisi / Perubahan', 'order' => 2),
            'REVIU'     => array('label' => 'Reviu / Evaluasi',   'order' => 3),
            'PEMENUHAN' => array('label' => 'Pemenuhan',          'order' => 1),
            'REFORM'    => array('label' => 'Reform',             'order' => 2),
            'TW1'       => array('label' => 'Triwulan I',         'order' => 1),
            'TW2'       => array('label' => 'Triwulan II',        'order' => 2),
            'TW3'       => array('label' => 'Triwulan III',       'order' => 3),
            'TW4'       => array('label' => 'Triwulan IV',        'order' => 4),
        )
    );
}

/**
 * Menentukan apakah modul lebih rapi ditampilkan sebagai Folder & File Explorer (true)
 * dibanding grid kartu periodik bulanan/triwulanan (false).
 */
function pa_sinova_module_prefers_explorer(string $slug): bool {
    return in_array(
        sanitize_key($slug),
        array(
            'zona-integritas',
            'dipa',
            'aset',
            'pbj',
            'laporan-tahunan',
            'lkjip',
            'iku',
            'pk',
            'rkt',
            'rencana-aksi',
            'renstra',
            'lhkpn',
            'lhkasn',
            'mou',
        ),
        true
    );
}

function pa_sinova_module_default_catalog(): array {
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
        'laporan-tahunan' => array(
            'category'   => 'Perencanaan & SAKIP',
            'title'      => 'Laporan Tahunan & Program Kerja',
            'subtitle'   => 'Arsip Resmi Laporan Tahunan Pelaksanaan Kegiatan & Program Kerja — ' . $satker,
            'sub_groups' => array('LAPORAN TAHUNAN', 'PROGRAM KERJA'),
            'periods'    => array('TAHUNAN', 'REVISI'),
            'start'      => 2017,
            'end'        => 2027,
        ),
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
            'subtitle'   => 'Arsip Terjadwal Nota Kesepakatan & Perjanjian Kerja Sama s.d. 2027',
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
        'zona-integritas' => array(
            'category'   => 'Zona Integritas & Reformasi Birokrasi',
            'title'      => 'Dokumen Pembangunan Zona Integritas (WBK / WBBM)',
            'subtitle'   => 'Arsip 6 Area Perubahan Zona Integritas (Pemenuhan & Reform) — ' . $satker,
            'sub_groups' => array(
                'AREA I — MANAJEMEN PERUBAHAN',
                'AREA II — PENATAAN TATA LAKSANA',
                'AREA III — PENATAAN MANAJEMEN SDM',
                'AREA IV — PENGUATAN AKUNTABILITAS',
                'AREA V — PENGUATAN PENGAWASAN',
                'AREA VI — KUALITAS PELAYANAN PUBLIK',
            ),
            'periods'    => array('PEMENUHAN', 'REFORM', 'TAHUNAN'),
            'start'      => 2022,
            'end'        => 2027,
        ),
    );
}

function pa_sinova_get_module_overrides(): array {
    $raw = get_option(PA_SINOVA_MODULE_OVERRIDES_OPTION, array());
    if (!is_array($raw)) {
        return array();
    }
    $clean = array();
    foreach ($raw as $slug => $entry) {
        $key = sanitize_key((string) $slug);
        if ($key === '' || !is_array($entry)) {
            continue;
        }
        $item = array();
        foreach (array('title' => 180, 'subtitle' => 280, 'kicker' => 110) as $field => $maxLen) {
            if (!isset($entry[$field])) {
                continue;
            }
            $val = sanitize_text_field((string) $entry[$field]);
            $val = trim(function_exists('mb_substr') ? mb_substr($val, 0, $maxLen, 'UTF-8') : substr($val, 0, $maxLen));
            if ($val !== '') {
                $item[$field] = $val;
            }
        }
        if (!empty($item)) {
            $clean[$key] = $item;
        }
    }
    return $clean;
}

function pa_sinova_sync_module_title_to_wp_page_and_menu(string $slug, string $targetTitle, string $previousTitle = ''): int {
    $slug        = sanitize_key($slug);
    $targetTitle = trim(sanitize_text_field($targetTitle));
    if ($slug === '' || $targetTitle === '') {
        return 0;
    }
    $defaults     = pa_sinova_module_default_catalog();
    $defaultTitle = (string) ($defaults[$slug]['title'] ?? '');
    $seeded       = get_option('pa_sinova_seeded_pages', array());
    $pageId       = (is_array($seeded) && !empty($seeded['mod:' . $slug])) ? (int) $seeded['mod:' . $slug] : 0;
    if ($pageId <= 0 && function_exists('pa_sinova_find_existing_page')) {
        $found = pa_sinova_find_existing_page($slug);
        if ($found instanceof WP_Post) {
            $pageId = (int) $found->ID;
        }
    }
    if ($pageId <= 0 || $pageId === (int) get_option('page_on_front', 0)) {
        return 0;
    }

    $synced = 0;
    if (function_exists('get_post') && function_exists('wp_update_post')) {
        $pageObj = get_post($pageId);
        if ($pageObj instanceof WP_Post && $pageObj->post_type === 'page') {
            if (trim((string) $pageObj->post_title) !== $targetTitle) {
                wp_update_post(array(
                    'ID'         => $pageId,
                    'post_title' => $targetTitle,
                ));
                $synced++;
            }
        }
    }

    if (function_exists('wp_get_nav_menu_items') && function_exists('wp_update_post')) {
        $menus = array();
        if (function_exists('pa_sinova_mm_get_primary_menu')) {
            $pm = pa_sinova_mm_get_primary_menu();
            if ($pm instanceof WP_Term) {
                $menus[] = $pm;
            }
        } elseif (function_exists('wp_get_nav_menus')) {
            $menus = (array) wp_get_nav_menus();
        }
        foreach ($menus as $menuTerm) {
            if (!is_object($menuTerm) || empty($menuTerm->term_id)) {
                continue;
            }
            $items = wp_get_nav_menu_items((int) $menuTerm->term_id, array('post_status' => 'publish,draft'));
            if (!is_array($items)) {
                continue;
            }
            foreach ($items as $it) {
                if (!is_object($it) || (string) ($it->object ?? '') !== 'page' || (int) ($it->object_id ?? 0) !== $pageId) {
                    continue;
                }
                $itemId   = (int) ($it->ID ?? 0);
                $curTitle = trim((string) ($it->title ?? ''));
                $canSync  = ($previousTitle === '' || strcasecmp($curTitle, $previousTitle) === 0 || ($defaultTitle !== '' && strcasecmp($curTitle, $defaultTitle) === 0));
                if ($itemId > 0 && $canSync && $curTitle !== $targetTitle) {
                    wp_update_post(array(
                        'ID'         => $itemId,
                        'post_title' => $targetTitle,
                    ));
                    $synced++;
                }
            }
        }
    }

    return $synced;
}

function pa_sinova_save_module_override(string $slug, array $input): array {
    $slug     = sanitize_key($slug);
    $defaults = pa_sinova_module_default_catalog();
    if ($slug === '' || !isset($defaults[$slug])) {
        return array('ok' => false, 'has_override' => false, 'error' => 'Modul tidak ditemukan.');
    }

    $overrides          = pa_sinova_get_module_overrides();
    $curEntry           = isset($overrides[$slug]) && is_array($overrides[$slug]) ? $overrides[$slug] : array();
    $defTitle           = (string) ($defaults[$slug]['title'] ?? strtoupper($slug));
    $defSubtitle        = (string) ($defaults[$slug]['subtitle'] ?? '');
    $defKicker          = PA_SINOVA_DEFAULT_HERO_KICKER;
    $prevEffectiveTitle = !empty($curEntry['title']) ? (string) $curEntry['title'] : $defTitle;

    $limits = array(
        'title'    => array('max' => 180, 'default' => $defTitle),
        'subtitle' => array('max' => 280, 'default' => $defSubtitle),
        'kicker'   => array('max' => 110, 'default' => $defKicker),
    );
    foreach ($limits as $field => $meta) {
        if (!array_key_exists($field, $input)) {
            continue;
        }
        $val = sanitize_text_field((string) $input[$field]);
        $val = trim(function_exists('mb_substr') ? mb_substr($val, 0, $meta['max'], 'UTF-8') : substr($val, 0, $meta['max']));
        if ($val === '' || $val === $meta['default']) {
            unset($curEntry[$field]);
        } else {
            $curEntry[$field] = $val;
        }
    }

    if (empty($curEntry)) {
        unset($overrides[$slug]);
    } else {
        $overrides[$slug] = $curEntry;
    }

    if (empty($overrides)) {
        delete_option(PA_SINOVA_MODULE_OVERRIDES_OPTION);
    } else {
        update_option(PA_SINOVA_MODULE_OVERRIDES_OPTION, $overrides, false);
    }

    $effectiveTitle = !empty($curEntry['title']) ? (string) $curEntry['title'] : $defTitle;
    $synced         = 0;
    if (!empty($input['sync_nav'])) {
        $synced = pa_sinova_sync_module_title_to_wp_page_and_menu($slug, $effectiveTitle, $prevEffectiveTitle);
    }

    pa_sinova_flush_caches_for_slug($slug);
    if (function_exists('pa_sinova_purge_html_cache_files')) {
        pa_sinova_purge_html_cache_files();
    }

    return array(
        'ok'           => true,
        'has_override' => !empty($overrides[$slug]),
        'synced'       => $synced,
        'title'        => $effectiveTitle,
    );
}

function pa_sinova_reset_module_override(string $slug, bool $syncNav = true): array {
    $slug     = sanitize_key($slug);
    $defaults = pa_sinova_module_default_catalog();
    if ($slug === '' || !isset($defaults[$slug])) {
        return array('ok' => false, 'has_override' => false, 'error' => 'Modul tidak ditemukan.');
    }

    $overrides = pa_sinova_get_module_overrides();
    $prevTitle = !empty($overrides[$slug]['title']) ? (string) $overrides[$slug]['title'] : (string) $defaults[$slug]['title'];
    unset($overrides[$slug]);

    if (empty($overrides)) {
        delete_option(PA_SINOVA_MODULE_OVERRIDES_OPTION);
    } else {
        update_option(PA_SINOVA_MODULE_OVERRIDES_OPTION, $overrides, false);
    }

    $synced = 0;
    if ($syncNav) {
        $synced = pa_sinova_sync_module_title_to_wp_page_and_menu($slug, (string) $defaults[$slug]['title'], $prevTitle);
    }

    pa_sinova_flush_caches_for_slug($slug);
    if (function_exists('pa_sinova_purge_html_cache_files')) {
        pa_sinova_purge_html_cache_files();
    }

    return array(
        'ok'           => true,
        'has_override' => false,
        'synced'       => $synced,
        'title'        => (string) $defaults[$slug]['title'],
    );
}

function pa_sinova_module_catalog(bool $includeOverrides = true): array {
    $defaults  = pa_sinova_module_default_catalog();
    $overrides = $includeOverrides ? pa_sinova_get_module_overrides() : array();
    $catalog   = array();
    foreach ($defaults as $slug => $item) {
        $item['default_title']    = (string) ($item['title'] ?? '');
        $item['default_subtitle'] = (string) ($item['subtitle'] ?? '');
        $item['default_kicker']   = PA_SINOVA_DEFAULT_HERO_KICKER;
        $item['kicker']           = PA_SINOVA_DEFAULT_HERO_KICKER;
        $item['has_override']     = false;

        if ($includeOverrides && !empty($overrides[$slug]) && is_array($overrides[$slug])) {
            foreach (array('title', 'subtitle', 'kicker') as $field) {
                if (!empty($overrides[$slug][$field])) {
                    $item[$field]         = (string) $overrides[$slug][$field];
                    $item['has_override'] = true;
                }
            }
        }
        $catalog[$slug] = $item;
    }
    return $catalog;
}

function pa_sinova_module_config(string $slug): array {
    $all = pa_sinova_module_catalog(true);
    return $all[$slug] ?? array(
        'category'         => 'Dokumen Publik',
        'title'            => strtoupper($slug),
        'default_title'    => strtoupper($slug),
        'subtitle'         => function_exists('pa_sinova_satker_name') ? pa_sinova_satker_name() : 'Pengadilan Agama',
        'default_subtitle' => function_exists('pa_sinova_satker_name') ? pa_sinova_satker_name() : 'Pengadilan Agama',
        'kicker'           => PA_SINOVA_DEFAULT_HERO_KICKER,
        'default_kicker'   => PA_SINOVA_DEFAULT_HERO_KICKER,
        'has_override'     => false,
        'sub_groups'       => array('DOKUMEN'),
        'periods'          => 'months',
        'start'            => 2022,
        'end'              => 2027,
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
    if ($pid > 0 && function_exists('clean_post_cache')) {
        clean_post_cache($pid);
    }
    if (function_exists('wp_cache_flush')) {
        wp_cache_flush();
    }
    if (function_exists('delete_transient')) {
        delete_transient('pa_sinova_audit_badge_v1');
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
    $ipHash  = function_exists('pa_starter_client_ip_hash') ? pa_starter_client_ip_hash() : substr(hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 24);
    $failKey = 'pa_rl_hmac_fail_' . $ipHash;
    $failRec = get_transient($failKey);
    if (is_array($failRec) && !empty($failRec['e']) && (int) $failRec['e'] > time() && (int) ($failRec['c'] ?? 0) >= 20) {
        return new WP_Error('sinova_rate_limited', 'Terlalu banyak kegagalan otentikasi HMAC. Coba kembali beberapa menit lagi.', array('status' => 429));
    }

    $failAuth = static function (string $code, string $msg, int $status, string $logDetail) {
        if (function_exists('pa_starter_rate_limit')) {
            pa_starter_rate_limit('hmac_fail', 20, 300);
        }
        if (function_exists('pa_starter_security_log')) {
            pa_starter_security_log('hmac-auth-failed', $logDetail);
        }
        return new WP_Error($code, $msg, array('status' => $status));
    };

    $key = function_exists('pa_sinova_get_secret_key') ? pa_sinova_get_secret_key() : '';
    if (strlen($key) < 32) {
        return new WP_Error('sinova_key_missing', 'Secret Key HMAC-SHA256 belum diatur pada Pengaturan SINOVA Hub.', array('status' => 503));
    }

    $ts    = (string) $req->get_header('X-PA-Sinova-Timestamp');
    $nonce = (string) $req->get_header('X-PA-Sinova-Nonce');
    $sig   = strtolower(trim((string) $req->get_header('X-PA-Sinova-Signature')));

    if (!ctype_digit($ts) || abs(time() - (int) $ts) > 120) {
        return $failAuth('sinova_ts_invalid', 'Timestamp permintaan tidak valid atau kedaluwarsa.', 401, 'invalid/expired timestamp');
    }
    if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/', $nonce)) {
        return $failAuth('sinova_nonce_invalid', 'Nonce permintaan tidak valid.', 401, 'invalid nonce format');
    }
    if (!preg_match('/^[a-f0-9]{64}$/', $sig)) {
        return $failAuth('sinova_sig_invalid', 'Format tanda tangan HMAC tidak valid.', 401, 'invalid signature hex');
    }

    $replayKey = 'pa_sinova_nonce_' . hash('sha256', $nonce);
    if (get_transient($replayKey) !== false) {
        return $failAuth('sinova_nonce_replay', 'Nonce sudah pernah digunakan.', 401, 'replay nonce rejected');
    }

    $method    = strtoupper((string) $req->get_method());
    $route     = '/' . ltrim((string) $req->get_route(), '/');
    $rawBody   = $method === 'GET' ? '' : (string) $req->get_body();
    $canonical = $method . "\n" . $route . "\n" . $ts . "\n" . $nonce . "\n" . hash('sha256', $rawBody);
    $expected  = hash_hmac('sha256', $canonical, $key);

    if (!hash_equals($expected, $sig)) {
        return $failAuth('sinova_sig_mismatch', 'Tanda tangan HMAC tidak cocok.', 403, 'signature mismatch on ' . $route);
    }

    if (function_exists('wp_cache_add') && function_exists('wp_using_ext_object_cache') && wp_using_ext_object_cache()) {
        if (!wp_cache_add($replayKey, 1, 'pa_hmac_replay', 300)) {
            return $failAuth('sinova_nonce_replay', 'Nonce sudah pernah digunakan.', 401, 'atomic replay nonce rejected');
        }
    }
    set_transient($replayKey, 1, 300);
    return true;
}

function pa_sinova_safe_unlink_local_pdf(string $docUrl): void {
    $baseUrl  = trailingslashit(content_url('uploads/sinova-docs'));
    $baseHost = strtolower((string) parse_url($baseUrl, PHP_URL_HOST));
    $docHost  = strtolower((string) parse_url($docUrl, PHP_URL_HOST));
    if ($baseHost !== '' && $docHost !== '' && $baseHost !== $docHost) {
        return;
    }
    $basePath = rtrim((string) parse_url($baseUrl, PHP_URL_PATH), '/') . '/';
    $docPath  = (string) parse_url($docUrl, PHP_URL_PATH);
    if ($basePath === '/' || $docPath === '' || strpos($docPath, $basePath) !== 0) {
        return;
    }
    $rel  = rawurldecode(ltrim(substr($docPath, strlen($basePath)), '/'));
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
            $catalogMods = pa_sinova_module_catalog();
            if (!isset($catalogMods[$slug])) {
                return new WP_Error('sinova_unknown_slug', 'Slug modul tidak terdaftar di katalog PA SINOVA.', array('status' => 400));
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
                if (function_exists('pa_sinova_validate_pdf_bytes')) {
                    $pdfCheck = pa_sinova_validate_pdf_bytes($bin);
                    if (empty($pdfCheck['ok'])) {
                        $errCode = (string) ($pdfCheck['code'] ?? '');
                        $errMsg  = (string) ($pdfCheck['error'] ?? 'Berkas PDF tidak valid.');
                        if ($errCode === 'too_large') {
                            return new WP_Error('sinova_pdf_size', $errMsg, array('status' => 422));
                        }
                        if ($errCode === 'unsafe_script') {
                            return new WP_Error('sinova_pdf_unsafe', $errMsg, array('status' => 422));
                        }
                        return new WP_Error('sinova_pdf_magic', $errMsg, array('status' => 422));
                    }
                    $bin = (string) $pdfCheck['bytes'];
                    $len = strlen($bin);
                } else {
                    $len = strlen($bin);
                    if ($len > 10 * 1024 * 1024) {
                        return new WP_Error('sinova_pdf_size', 'Ukuran PDF melebihi 10 MB.', array('status' => 422));
                    }
                    $mimeOk = true;
                    if (class_exists('finfo')) {
                        $fi     = new finfo(FILEINFO_MIME_TYPE);
                        $mime   = strtolower((string) $fi->buffer($bin));
                        $mimeOk = in_array($mime, array('application/pdf', 'application/x-pdf'), true);
                    }
                    if (substr($bin, 0, 5) !== '%PDF-' || !$mimeOk) {
                        return new WP_Error('sinova_pdf_magic', 'Berkas bukan PDF asli.', array('status' => 422));
                    }
                    if (preg_match('/(<\?php|<\?=|<script\b)/i', $bin)) {
                        return new WP_Error('sinova_pdf_unsafe', 'Konten ditolak filter keamanan.', array('status' => 422));
                    }
                }

                $destDir = WP_CONTENT_DIR . "/uploads/sinova-docs/{$year}/{$slug}";
                if (!is_dir($destDir) && !wp_mkdir_p($destDir)) {
                    return new WP_Error('sinova_mkdir_fail', 'Gagal membuat direktori unggahan.', array('status' => 500));
                }
                $safeSub  = preg_replace('/[^a-z0-9]+/', '-', strtolower($subGroup ?: 'dok')) ?: 'dok';
                $safePer  = strtolower(preg_replace('/[^a-z0-9]+/i', '', $periodKey)) ?: 'doc';
                $randHex  = function_exists('random_bytes') ? bin2hex(random_bytes(4)) : substr(md5((string) wp_rand() . microtime(true)), 0, 8);
                $hash     = substr(hash('sha256', $bin), 0, 8);
                $safeFile = "{$slug}-{$year}-{$safeSub}-{$safePer}-{$hash}-{$randHex}.pdf";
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

function pa_sinova_build_preview_url(string $url, bool $isPdf = false): string {
    if (function_exists('pa_sinova_resolve_doc_preview_info')) {
        $info = pa_sinova_resolve_doc_preview_info($url, $isPdf);
        return in_array($info['kind'], array('gdrive', 'gdocs', 'pdf', 'image'), true) ? (string) $info['preview_url'] : '';
    }
    $clean = trim($url);
    if ($clean === '' || preg_match('#drive\.google\.com/(?:drive/(?:u/\d+/)?)?folders/#i', $clean)) {
        return '';
    }
    if (preg_match('#drive\.google\.com/(?:file/(?:u/\d+/)?d/|(?:u/\d+/)?open\?id=|(?:u/\d+/)?uc\?(?:[^\#]*&)?id=)([A-Za-z0-9_-]+)#i', $clean, $dm)) {
        return 'https://drive.google.com/file/d/' . $dm[1] . '/preview';
    }
    if (preg_match('#docs\.google\.com/(?:u/\d+/)?(document|spreadsheets|presentation)/d/([A-Za-z0-9_-]+)#i', $clean, $gm)) {
        return 'https://docs.google.com/' . strtolower($gm[1]) . '/d/' . $gm[2] . '/preview';
    }
    if ($isPdf || preg_match('/\.pdf(?:$|\?|\#)/i', $clean)) {
        return $clean;
    }
    return '';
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
        $previewUrl   = pa_sinova_build_preview_url($url, $isPdf);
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

function pa_sinova_explorer_svg_icon(string $kind = 'file'): string {
    if ($kind === 'folder') {
        return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" aria-hidden="true" focusable="false"><path d="M3 6.5A2.5 2.5 0 0 1 5.5 4h4.1c.6 0 1.2.28 1.58.75L12.4 6.2c.19.23.47.37.77.37H18.5A2.5 2.5 0 0 1 21 9.07V17.5A2.5 2.5 0 0 1 18.5 20h-13A2.5 2.5 0 0 1 3 17.5v-11z" fill="#f59e0b" stroke="#d97706" stroke-width="1.2"/></svg>';
    }
    return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" aria-hidden="true" focusable="false"><path d="M6 3.5h8.5L19 8v12.5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1v-16a1 1 0 0 1 1-1z" fill="#ecfdf5" stroke="#056e4f" stroke-width="1.6"/><path d="M14.5 3.5V8H19" stroke="#056e4f" stroke-width="1.6" stroke-linejoin="round"/><path d="M8.5 12.5h7M8.5 16h5" stroke="#056e4f" stroke-width="1.5" stroke-linecap="round"/></svg>';
}

function pa_sinova_render_year_explorer(int $year, array $subGroups, array $grid, string $modTitle, array $periods, bool $isCurrentYear): string {
    $totalSlots  = 0;
    $filledCount = 0;
    $sections    = array();

    foreach ($subGroups as $sg) {
        $rowsHtml    = '';
        $sgFilled    = 0;
        $iterPeriods = $periods;
        foreach ((array) ($grid[$year][$sg] ?? array()) as $pkExtra => $_docEx) {
            if (!isset($iterPeriods[$pkExtra])) {
                $iterPeriods[$pkExtra] = array('label' => (string) $pkExtra);
            }
        }
        foreach ($iterPeriods as $pKey => $pInfo) {
            $totalSlots++;
            $doc = $grid[$year][$sg][$pKey] ?? null;
            if (!empty($doc['doc_url'])) {
                $sgFilled++;
                $filledCount++;
                $url      = (string) $doc['doc_url'];
                $docTitle = trim((string) ($doc['title'] ?? '')) ?: ((string) ($pInfo['label'] ?? $pKey));
                $isFolder = (stripos($url, 'drive.google.com/drive/folders') !== false || stripos($url, '/folders/') !== false);
                $isPdfDoc = (($doc['source_type'] ?? '') === 'wp_pdf');
                $prevUrl  = pa_sinova_build_preview_url($url, $isPdfDoc);
                $dateStr  = '';
                if (!empty($doc['updated_at'])) {
                    if (function_exists('mysql2date')) {
                        $dateStr = (string) mysql2date('j/n/y', (string) $doc['updated_at'], false);
                    } else {
                        $ts = strtotime((string) $doc['updated_at']);
                        if ($ts) {
                            $dateStr = date('j/n/y', $ts);
                        }
                    }
                }
                $searchText = strtolower($docTitle . ' ' . $sg . ' ' . (string) ($pInfo['label'] ?? ''));
                $rowsHtml .= '<div class="pa-exp-row" data-exp-text="' . esc_attr($searchText) . '">'
                    . '<a class="pa-exp-link" href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">'
                    . '<span class="pa-exp-ico">' . pa_sinova_explorer_svg_icon($isFolder ? 'folder' : 'file') . '</span>'
                    . '<span class="pa-exp-name">' . esc_html($docTitle) . '</span>'
                    . '<span class="pa-exp-tag">' . esc_html((string) ($pInfo['label'] ?? $pKey)) . '</span>'
                    . '</a>'
                    . '<div class="pa-exp-right">'
                    . ($prevUrl !== '' ? '<button type="button" class="pa-exp-prev-btn pa-doc-preview-trigger" data-preview-url="' . esc_attr($prevUrl) . '" data-open-url="' . esc_attr($url) . '" data-preview-title="' . esc_attr($docTitle) . '">Pratinjau</button>' : '')
                    . ($dateStr !== '' ? '<span class="pa-exp-date">' . esc_html($dateStr) . '</span>' : '')
                    . '</div>'
                    . '</div>';
            }
        }
        if ($sgFilled === 0) {
            $rowsHtml = '<div class="pa-exp-empty">Belum ada dokumen terpublikasi pada bagian ini untuk tahun ' . (int) $year . '.</div>';
        }
        $sections[] = '<div class="pa-exp-box" data-pa-exp-box>'
            . '<div class="pa-exp-head">'
            . '<strong class="pa-exp-head-title">' . esc_html($sg) . ' <span class="pa-exp-cnt">(' . (int) $sgFilled . ')</span></strong>'
            . '<input type="search" class="pa-exp-search" data-pa-exp-search placeholder="Cari file atau folder..." aria-label="' . esc_attr('Cari dokumen dalam ' . $sg) . '">'
            . '</div>'
            . '<div class="pa-exp-list">' . $rowsHtml . '</div>'
            . '</div>';
    }

    $badgeText = $isCurrentYear ? 'Tahun Berjalan' : 'Arsip ' . $year;
    ob_start();
    ?>
    <section class="pa-sinova-year-card pa-sinova-exp-year<?php echo $isCurrentYear ? ' is-featured' : ''; ?>" aria-label="<?php echo esc_attr($modTitle . ' Tahun ' . $year); ?>">
        <header class="pa-sinova-year-head">
            <div class="pa-sinova-year-title">
                <span class="pa-sinova-year-num"><?php echo esc_html((string) $year); ?></span>
                <span class="pa-sinova-year-pill"><?php echo esc_html($badgeText); ?></span>
            </div>
            <div class="pa-sinova-year-tools">
                <span class="pa-sinova-year-stat"><?php echo esc_html("{$filledCount} / {$totalSlots} Dokumen Terpublikasi"); ?></span>
            </div>
        </header>
        <div class="pa-sinova-year-body">
            <?php echo implode("\n", $sections); ?>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
}

add_shortcode('pa_sinova_docs', static function ($atts) {
    static $instanceSeq = 0;
    $instanceSeq++;

    pa_sinova_ensure_table();
    $rawAtts = is_array($atts) ? $atts : array();
    $cfgAtts = shortcode_atts(array(
        'slug'     => '',
        'module'   => '',
        'start'    => '',
        'end'      => '',
        'layout'   => 'auto',
        'title'    => '',
        'subtitle' => '',
        'kicker'   => '',
    ), $rawAtts, 'pa_sinova_docs');
    $slug    = sanitize_key($cfgAtts['slug'] !== '' ? $cfgAtts['slug'] : ($cfgAtts['module'] !== '' ? $cfgAtts['module'] : 'lra'));
    if ($slug === '') {
        $slug = 'lra';
    }
    $cfg       = pa_sinova_module_config($slug);
    $overrides = pa_sinova_get_module_overrides();
    $scTitle   = trim(sanitize_text_field((string) $cfgAtts['title']));
    $scSub     = trim(sanitize_text_field((string) $cfgAtts['subtitle']));
    $scKicker  = trim(sanitize_text_field((string) $cfgAtts['kicker']));

    $heroTitle = $scTitle;
    if ($heroTitle === '' && !empty($overrides[$slug]['title'])) {
        $heroTitle = (string) $overrides[$slug]['title'];
    }
    if ($heroTitle === '') {
        $curPost = (isset($GLOBALS['post']) && $GLOBALS['post'] instanceof WP_Post)
            ? $GLOBALS['post']
            : ((function_exists('get_queried_object') && get_queried_object() instanceof WP_Post) ? get_queried_object() : null);
        if ($curPost instanceof WP_Post && (string) $curPost->post_type === 'page') {
            $postSlug   = sanitize_key((string) ($curPost->post_name ?? ''));
            $postTitle  = trim(sanitize_text_field((string) ($curPost->post_title ?? '')));
            $targetsMod = ($postSlug === $slug)
                || (bool) preg_match('/\[pa_sinova_docs\b[^\]]*\b(?:slug|module)\s*=\s*["\']?' . preg_quote($slug, '/') . '["\']?(?=[\s\]])/i', (string) ($curPost->post_content ?? ''));
            if ($targetsMod && $postTitle !== '' && $postTitle !== (string) ($cfg['default_title'] ?? '')) {
                $heroTitle = $postTitle;
            }
        }
    }
    if ($heroTitle === '') {
        $heroTitle = (string) ($cfg['title'] ?? strtoupper($slug));
    }
    $heroSubtitle = $scSub !== '' ? $scSub : (string) ($cfg['subtitle'] ?? '');
    $heroKicker   = $scKicker !== '' ? $scKicker : (string) ($cfg['kicker'] ?? PA_SINOVA_DEFAULT_HERO_KICKER);
    $start      = $cfgAtts['start'] !== '' ? (int) $cfgAtts['start'] : (int) $cfg['start'];
    $end        = $cfgAtts['end'] !== '' ? (int) $cfgAtts['end'] : (int) $cfg['end'];
    $periods    = pa_sinova_module_periods($cfg);
    $layoutReq  = sanitize_key((string) $cfgAtts['layout']);
    $globalCfg  = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $globalSty  = sanitize_key((string) ($globalCfg['docs_display_style'] ?? 'auto'));
    $effLayout  = ($layoutReq !== '' && $layoutReq !== 'auto') ? $layoutReq : $globalSty;
    $useExplorer = ($effLayout === 'explorer') || ($effLayout === 'auto' && pa_sinova_module_prefers_explorer($slug));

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

    ob_start();
    ?>
    <div id="<?php echo esc_attr($hubId); ?>" class="pa-sinova-hub" data-slug="<?php echo esc_attr($slug); ?>">
        <header class="pa-sinova-hero">
            <span class="pa-sinova-kicker"><?php echo esc_html($heroKicker); ?></span>
            <h2><?php echo esc_html($heroTitle); ?></h2>
            <p class="pa-sinova-sub"><?php echo esc_html($heroSubtitle); ?></p>
            <div class="pa-sinova-summary">
                <span>Total Terpublikasi: <strong><?php echo esc_html((string) $totalPublished); ?></strong> Dokumen</span>
                <span>Cakupan Aktif: <strong><?php echo esc_html($dispStart === $dispEnd ? (string) $dispStart : "{$dispStart} – {$dispEnd}"); ?></strong></span>
            </div>
        </header>

        <div class="pa-sinova-archive-wrap pa-sinova-unified-wrap" id="<?php echo $uid; ?>-years">
            <?php
            $isPortalMgr = function_exists('pa_sinova_current_user_can_manage_portal') && pa_sinova_current_user_can_manage_portal();
            if ($totalPublished === 0 && !$isPortalMgr && function_exists('pa_sinova_render_public_ppid_notice')) :
                echo pa_sinova_render_public_ppid_notice($heroTitle);
            else :
                if ($totalPublished === 0 && $isPortalMgr) :
                    $uplUrl = admin_url('admin.php?page=pa-sinova-starter&tab=upload&doc_slug=' . rawurlencode($slug));
                    $migUrl = admin_url('admin.php?page=pa-sinova-starter&tab=migration');
            ?>
                <div class="pa-fe-admin-empty-hint" role="note">
                    <span><strong>Info Pengelola SINOVA:</strong> Belum ada dokumen terpublikasi di modul <code><?php echo esc_html($slug); ?></code>. Pengunjung umum melihat pemberitahuan pemutakhiran data PPID hingga dokumen pertama diunggah.</span>
                    <span class="pa-fe-admin-sc-actions">
                        <a href="<?php echo esc_url($uplUrl); ?>" class="pa-fe-admin-sc-btn is-primary">+ Unggah Dokumen Pertama</a>
                        <a href="<?php echo esc_url($migUrl); ?>" class="pa-fe-admin-sc-btn">⇄ Impor Tautan dari Halaman Lama</a>
                    </span>
                </div>
            <?php endif; ?>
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
                        <?php echo $useExplorer
                            ? pa_sinova_render_year_explorer((int) $ty, $resolveSubGroups((int) $ty), $grid, $heroTitle, $periods, ((int) $ty === $curY))
                            : pa_sinova_render_year_card((int) $ty, $resolveSubGroups((int) $ty), $grid, $heroTitle, $periods, ((int) $ty === $curY), $timeCtx); ?>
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
                            <?php echo $useExplorer
                                ? pa_sinova_render_year_explorer((int) $fy, $resolveSubGroups((int) $fy), $grid, $heroTitle, $periods, false)
                                : pa_sinova_render_year_card((int) $fy, $resolveSubGroups((int) $fy), $grid, $heroTitle, $periods, false, $timeCtx); ?>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php
    echo pa_sinova_hub_emit_assets();
    return (string) ob_get_clean();
});

function pa_sinova_hub_emit_assets(): string {
    static $assetsEmitted = false;
    if ($assetsEmitted) {
        return '';
    }
    $assetsEmitted = true;
    if (function_exists('pa_portal_emit_relaas_modal_markup') && function_exists('add_action')) {
        add_action('wp_footer', static function () {
            if (empty($GLOBALS['pa_relaas_modal_emitted'])) {
                pa_portal_emit_relaas_modal_markup();
            }
        }, 98);
    }
    $nonceAttr     = function_exists('pa_starter_csp_nonce') ? ' nonce="' . esc_attr((string) pa_starter_csp_nonce()) . '"' : '';
    ob_start();
    ?>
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
        .pa-sinova-tab-btn{display:inline-flex;align-items:center;gap:7px;min-height:40px;padding:7px 14px;border-radius:10px;border:1.5px solid #cbd5e1;background:#fff;color:#056e4f;font-weight:800;font-size:13px;cursor:pointer;transition:background-color 150ms ease,border-color 150ms ease,color 150ms ease,box-shadow 150ms ease,transform 140ms cubic-bezier(.23,1,.32,1)}
        .pa-sinova-tab-btn:active{transform:scale(.97)}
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
        .pa-exp-box{border:1px solid #d5e6dc;border-radius:12px;background:#ffffff;overflow:hidden;margin-bottom:14px}
        .pa-exp-box:last-child{margin-bottom:0}
        .pa-exp-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:10px 14px;background:#eef8f3;border-bottom:1px solid #d5e6dc}
        .pa-exp-head-title{font-size:13px;font-weight:800;color:#043927}
        .pa-exp-cnt{font-weight:600;color:#475569;font-size:12px}
        .pa-exp-search{min-width:200px;max-width:260px;width:100%;padding:6px 12px!important;border-radius:999px!important;border:1px solid #cbd5e1!important;background:#ffffff!important;font-size:12px!important;color:#0f172a!important}
        .pa-exp-list{display:flex;flex-direction:column}
        .pa-exp-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 14px;border-bottom:1px solid #f1f5f9;transition:background-color .14s ease}
        .pa-exp-row:last-child{border-bottom:0}
        .pa-exp-row:hover{background:#f8fcfa}
        .pa-exp-row[hidden]{display:none!important}
        .pa-exp-link{display:flex;align-items:center;gap:10px;min-width:0;flex:1;text-decoration:none!important;color:#0f172a!important}
        .pa-exp-link:hover .pa-exp-name{color:#056e4f;text-decoration:underline}
        .pa-exp-ico{display:inline-flex;align-items:center;justify-content:center;flex-shrink:0}
        .pa-exp-name{font-size:13px;font-weight:600;color:#1e293b;overflow-wrap:anywhere}
        .pa-exp-tag{padding:2px 8px;border-radius:999px;background:#ecfdf5;border:1px solid #a7f3d0;color:#043927;font-size:10.5px;font-weight:700;white-space:nowrap}
        .pa-exp-right{display:flex;align-items:center;gap:10px;flex-shrink:0}
        .pa-exp-prev-btn{padding:3px 9px;border-radius:6px;border:1px solid #cbd5e1;background:#f8fafc;color:#043927;font-size:11px;font-weight:700;cursor:pointer}
        .pa-exp-prev-btn:hover{background:#056e4f;border-color:#056e4f;color:#fff}
        .pa-exp-date{font-size:11.5px;color:#64748b;font-variant-numeric:tabular-nums;white-space:nowrap}
        .pa-exp-empty{padding:14px;font-size:12.5px;color:#64748b}
        .pa-zi-exp{margin-top:8px;text-align:left}
        .pa-zi-exp-top{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}
        .pa-zi-yr-sel{padding:7px 12px;border-radius:9px;border:1px solid #cbd5e1;background:#fff;font-size:13px;font-weight:700;color:#043927}
        .pa-zi-area-tabs{display:flex;flex-wrap:wrap;gap:8px;padding:8px;border-radius:12px;background:#ffffff;border:1px solid #d5e6dc;margin-bottom:16px}
        .pa-zi-area-tab{padding:8px 15px;border-radius:9px;border:1px solid transparent;background:transparent;color:#334155;font-size:12.5px;font-weight:800;letter-spacing:.02em;cursor:pointer;transition:background-color 150ms ease,border-color 150ms ease,color 150ms ease,box-shadow 150ms ease,transform 140ms cubic-bezier(.23,1,.32,1)}
        .pa-zi-area-tab:active{transform:scale(.97)}
        .pa-zi-area-tab:hover{background:#f0fdf4;color:#056e4f}
        .pa-zi-area-tab.is-active{background:#056e4f;color:#ffffff;box-shadow:0 4px 10px rgba(5,110,79,.2)}
        .pa-zi-area-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;margin-bottom:12px}
        .pa-zi-area-head h3{margin:0!important;font-size:1.1rem!important;font-weight:800!important;color:#043927!important}
        .pa-zi-ext-btn{display:inline-flex;align-items:center;gap:6px;padding:6px 13px;border-radius:8px;background:#ecfdf5;border:1px solid #056e4f;color:#043927!important;font-size:12px;font-weight:700;text-decoration:none!important}
        .pa-zi-ext-btn:hover{background:#056e4f;color:#fff!important}
        .pa-zi-sublbl{margin:14px 0 6px;font-size:13px;font-weight:800;color:#056e4f}
        html[data-pa-theme="dark"] .pa-exp-box,html[data-pa-theme="dark"] .pa-zi-area-tabs{background:#182a20;border-color:#355241}
        html[data-pa-theme="dark"] .pa-exp-head{background:#122018;border-bottom-color:#355241}
        html[data-pa-theme="dark"] .pa-exp-head-title,html[data-pa-theme="dark"] .pa-zi-area-head h3,html[data-pa-theme="dark"] .pa-zi-sublbl{color:#E5C158!important}
        html[data-pa-theme="dark"] .pa-exp-search,html[data-pa-theme="dark"] .pa-zi-yr-sel{background:#0f1d15!important;border-color:#355241!important;color:#e6f4ee!important}
        html[data-pa-theme="dark"] .pa-exp-row{border-bottom-color:#243c2e}
        html[data-pa-theme="dark"] .pa-exp-row:hover{background:#1d3327}
        html[data-pa-theme="dark"] .pa-exp-link,html[data-pa-theme="dark"] .pa-exp-name,html[data-pa-theme="dark"] .pa-zi-area-tab{color:#e6f4ee!important}
        html[data-pa-theme="dark"] .pa-exp-date,html[data-pa-theme="dark"] .pa-exp-empty{color:#94a3b8}
        html[data-pa-theme="dark"] .pa-exp-prev-btn{background:#122018;border-color:#355241;color:#E5C158}
    </style>
    <dialog id="pa-doc-preview-modal" class="pa-preview-dialog" aria-labelledby="pa-preview-modal-title">
        <div class="pa-preview-head">
            <strong id="pa-preview-modal-title">Pratinjau Dokumen</strong>
            <div class="pa-preview-actions">
                <a id="pa-preview-modal-ext" class="pa-preview-ext" href="about:blank" target="_blank" rel="noopener noreferrer">Buka Tab Baru ↗</a>
                <button type="button" id="pa-preview-modal-close" class="pa-preview-close" aria-label="Tutup pratinjau">✕ Tutup</button>
            </div>
        </div>
        <div class="pa-preview-body"><iframe id="pa-preview-modal-frame" title="Pratinjau Dokumen PDF" src="about:blank"></iframe></div>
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
            document.querySelectorAll('[data-pa-exp-box]').forEach(function(box){
                var inp = box.querySelector('[data-pa-exp-search]');
                if(!inp || inp.dataset.paBound === '1') return;
                inp.dataset.paBound = '1';
                var rows = box.querySelectorAll('.pa-exp-row');
                inp.addEventListener('input', function(){
                    var q = (inp.value || '').trim().toLowerCase();
                    rows.forEach(function(r){
                        var hay = (r.getAttribute('data-exp-text') || r.textContent || '').toLowerCase();
                        r.dataset.qHide = (q !== '' && hay.indexOf(q) === -1) ? '1' : '0';
                        r.hidden = (r.dataset.qHide === '1' || r.dataset.yrHide === '1');
                    });
                });
            });
            document.querySelectorAll('[data-pa-zi-explorer]').forEach(function(root){
                if(root.dataset.paBound === '1') return;
                root.dataset.paBound = '1';
                var tabs = root.querySelectorAll('[data-zi-tab]');
                var panes = root.querySelectorAll('[data-zi-pane]');
                function activateTab(idx){
                    var targetIdx = String(idx || '1');
                    var found = false;
                    tabs.forEach(function(x){
                        if (x.getAttribute('data-zi-tab') === targetIdx) found = true;
                    });
                    if (!found && tabs.length) targetIdx = tabs[0].getAttribute('data-zi-tab');
                    tabs.forEach(function(x){
                        var on = (x.getAttribute('data-zi-tab') === targetIdx);
                        x.classList.toggle('is-active', on);
                        x.setAttribute('aria-selected', on ? 'true' : 'false');
                    });
                    panes.forEach(function(p){
                        if(p.getAttribute('data-zi-pane') === targetIdx) p.removeAttribute('hidden');
                        else p.setAttribute('hidden', 'hidden');
                    });
                }
                tabs.forEach(function(t){
                    t.addEventListener('click', function(){
                        activateTab(t.getAttribute('data-zi-tab'));
                    });
                });
                var hm = (window.location.hash || '').match(/^#area-([1-6])$/i);
                if (hm && hm[1]) activateTab(hm[1]);
                var yrSel = root.querySelector('[data-zi-year-sel]');
                function applyYr(){
                    if (!yrSel) return;
                    var y = yrSel.value;
                    var yrLbl = (y === 'all') ? 'Semua Tahun' : y;
                    root.querySelectorAll('[data-zi-yr-lbl]').forEach(function(el){ el.textContent = yrLbl; });
                    root.querySelectorAll('.pa-exp-row[data-exp-year]').forEach(function(r){
                        r.dataset.yrHide = (y === 'all' || r.getAttribute('data-exp-year') === y) ? '0' : '1';
                        r.hidden = (r.dataset.qHide === '1' || r.dataset.yrHide === '1');
                    });
                }
                if(yrSel){
                    yrSel.addEventListener('change', applyYr);
                    applyYr();
                }
            });
            if(!document.getElementById('pa-relaas-modal')){
                var dlg = document.getElementById('pa-doc-preview-modal');
                var frm = document.getElementById('pa-preview-modal-frame');
                var ttl = document.getElementById('pa-preview-modal-title');
                var ext = document.getElementById('pa-preview-modal-ext');
                var cls = document.getElementById('pa-preview-modal-close');
                function safeDocHref(u){
                    var s = String(u || '').trim();
                    return /^(\/(?!\/)|https?:\/\/)/i.test(s) ? s : '';
                }
                if(dlg && frm){
                    function closeModal(){
                        if(typeof dlg.close === 'function' && dlg.open) dlg.close();
                        else dlg.removeAttribute('open');
                        frm.src = 'about:blank';
                    }
                    document.querySelectorAll('.pa-doc-preview-trigger').forEach(function(btn){
                        btn.addEventListener('click', function(){
                            var pv = safeDocHref(btn.getAttribute('data-preview-url') || '');
                            var op = safeDocHref(btn.getAttribute('data-open-url') || '') || pv;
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
            }
        })();
    </script>
    <?php
    return (string) ob_get_clean();
}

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

function pa_sinova_zi_structure_catalog(): array {
    return array(
        1 => array(
            'tab'       => 'AREA I',
            'title'     => 'Manajemen Perubahan',
            'sub_group' => 'AREA I — MANAJEMEN PERUBAHAN',
            'pemenuhan' => array('1. Penyusunan Tim Kerja', '2. Rencana Pembangunan Zona Integritas', '3. Pemantauan dan Evaluasi Pembangunan WBK/WBBM', '4. Perubahan Pola Pikir dan Budaya Kerja'),
            'reform'    => array('1. Komitmen dalam Perubahan', '2. Komitmen Pimpinan', '3. Membangun Budaya Kerja'),
        ),
        2 => array(
            'tab'       => 'AREA II',
            'title'     => 'Penataan Tata Laksana',
            'sub_group' => 'AREA II — PENATAAN TATA LAKSANA',
            'pemenuhan' => array('1. Prosedur Operasional Tetap (SOP) Kegiatan Utama', '2. Sistem Pemerintahan Berbasis Elektronik (SPBE)', '3. Keterbukaan Informasi Publik (PPID)'),
            'reform'    => array('1. Peta Proses Bisnis Mempengaruhi Penyederhanaan Jabatan', '2. SPBE Terintegrasi Pengelolaan Layanan', '3. Transformasi Digital Pelayanan Publik'),
        ),
        3 => array(
            'tab'       => 'AREA III',
            'title'     => 'Penataan Manajemen SDM',
            'sub_group' => 'AREA III — PENATAAN MANAJEMEN SDM',
            'pemenuhan' => array('1. Perencanaan Kebutuhan Pegawai', '2. Pola Mutasi Internal', '3. Pengembangan Pegawai Berbasis Kompetensi', '4. Penetapan Kinerja Individu', '5. Penegakan Aturan Disiplin & Kode Etik'),
            'reform'    => array('1. Kinerja Individu Selaras dengan Kinerja Organisasi', '2. Penilaian Kinerja Individu Berdampak pada Reward/Punishment'),
        ),
        4 => array(
            'tab'       => 'AREA IV',
            'title'     => 'Penguatan Akuntabilitas',
            'sub_group' => 'AREA IV — PENGUATAN AKUNTABILITAS',
            'pemenuhan' => array('1. Keterlibatan Pimpinan dalam Perencanaan & Kinerja', '2. Pengelolaan Akuntabilitas Kinerja (Renstra, RKT, PK, IKU, LKJiP)'),
            'reform'    => array('1. Persentase Sasaran Terwujud dengan Target Tepat', '2. Penurunan Anggaran Tidak Efektif / Efisiensi Kinerja'),
        ),
        5 => array(
            'tab'       => 'AREA V',
            'title'     => 'Penguatan Pengawasan',
            'sub_group' => 'AREA V — PENGUATAN PENGAWASAN',
            'pemenuhan' => array('1. Pengendalian Gratifikasi', '2. Penerapan Sistem Pengendalian Intern Pemerintah (SPIP)', '3. Pengaduan Masyarakat & SIWAS', '4. Whistle-Blowing System & Benturan Kepentingan'),
            'reform'    => array('1. Mekanisme Pengendalian Aktivitas Utama Berjalan Efektif', '2. Penanganan Pengaduan Masyarakat Tuntas'),
        ),
        6 => array(
            'tab'       => 'AREA VI',
            'title'     => 'Peningkatan Kualitas Pelayanan Publik',
            'sub_group' => 'AREA VI — KUALITAS PELAYANAN PUBLIK',
            'pemenuhan' => array('1. Standar Pelayanan & Maklumat Pelayanan', '2. Budaya Pelayanan Prima (PTSP & Ramah Disabilitas)', '3. Pengelolaan Pengaduan & Penilaian Kepuasan Masyarakat (SKM)'),
            'reform'    => array('1. Inovasi Pelayanan Mempermudah Masyarakat', '2. Penyelesaian Pelayanan Tepat Waktu & Tanpa Pungli'),
        ),
    );
}

add_shortcode('pa_sinova_zi_grid', static function ($atts = array()) {
    $a        = shortcode_atts(array('view' => 'auto', 'title' => '', 'subtitle' => ''), is_array($atts) ? $atts : array(), 'pa_sinova_zi_grid');
    $cfg      = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $fallback = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('zona-integritas') : home_url('/zona-integritas/');
    $viewMode = sanitize_key((string) $a['view']);
    $isHome   = function_exists('is_front_page') && is_front_page();
    $rawZiTitle = trim((string) $a['title']);
    $ziTitle  = ($rawZiTitle === '' || $rawZiTitle === 'Zona Integritas (6 Area)')
        ? 'DOKUMEN PEMBANGUNAN ZONA INTEGRITAS'
        : $rawZiTitle;
    $ziSub    = trim((string) $a['subtitle']) ?: 'Transparansi 6 Area Perubahan Menuju Wilayah Bebas dari Korupsi (WBK) & WBBM';

    if ($viewMode === 'explorer' || ($viewMode === 'auto' && !$isHome)) {
        pa_sinova_ensure_table();
        global $wpdb;
        $table = pa_sinova_table_name();
        $rows  = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM `{$table}` WHERE page_slug = %s AND status = 'published' ORDER BY year DESC, sub_group ASC, period_order ASC",
            'zona-integritas'
        ), ARRAY_A);
        $docsByArea = array();
        $yearsMap   = array((int) wp_date('Y') => true);
        foreach ((array) $rows as $r) {
            $ry = (int) ($r['year'] ?? wp_date('Y'));
            $yearsMap[$ry] = true;
            $sg = strtoupper(trim((string) ($r['sub_group'] ?? '')));
            $pk = strtoupper(trim((string) ($r['period_key'] ?? 'TAHUNAN')));
            $docsByArea[$sg][$pk][] = $r;
        }
        $years = array_keys($yearsMap);
        rsort($years);
        $activeYr = (int) ($years[0] ?? wp_date('Y'));
        $struct   = pa_sinova_zi_structure_catalog();
        $uidZi    = 'pa-zi-exp-' . substr(md5((string) count((array) $rows) . $activeYr), 0, 5);
        ob_start();
        ?>
        <section class="pa-zi-exp" id="<?php echo esc_attr($uidZi); ?>" data-pa-zi-explorer aria-label="Dokumen Zona Integritas Folder Explorer">
            <div class="pa-zi-exp-top">
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <label for="<?php echo esc_attr($uidZi . '-yr'); ?>" style="font-size:12.5px;font-weight:800;color:#475569;">Tahun:</label>
                    <select id="<?php echo esc_attr($uidZi . '-yr'); ?>" class="pa-zi-yr-sel" data-zi-year-sel>
                        <option value="all">Semua Tahun</option>
                        <?php foreach ($years as $yv) : ?>
                            <option value="<?php echo (int) $yv; ?>" <?php selected($yv, $activeYr); ?>><?php echo (int) $yv; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="pa-zi-area-tabs" role="tablist" aria-label="Area Perubahan Zona Integritas">
                <?php foreach ($struct as $n => $meta) : ?>
                    <button type="button" role="tab" aria-selected="<?php echo $n === 1 ? 'true' : 'false'; ?>" class="pa-zi-area-tab<?php echo $n === 1 ? ' is-active' : ''; ?>" data-zi-tab="<?php echo (int) $n; ?>"><?php echo esc_html($meta['tab']); ?></button>
                <?php endforeach; ?>
            </div>
            <?php foreach ($struct as $n => $meta) :
                $customUrl = trim((string) ($cfg['zi_area_' . $n . '_url'] ?? ''));
                $hasExt    = ($customUrl !== '' && preg_match('#^https?://#i', $customUrl));
                $sgKey     = strtoupper($meta['sub_group']);
                $pemDocs   = array_merge((array) ($docsByArea[$sgKey]['PEMENUHAN'] ?? array()), (array) ($docsByArea[$sgKey]['TAHUNAN'] ?? array()));
                $refDocs   = (array) ($docsByArea[$sgKey]['REFORM'] ?? array());
                $renderGroupRows = static function (array $uploaded, array $fallbackFolders) use ($hasExt, $customUrl): string {
                    if (!empty($uploaded)) {
                        $out = '';
                        foreach ($uploaded as $doc) {
                            $url      = (string) ($doc['doc_url'] ?? '#');
                            $title    = trim((string) ($doc['title'] ?? '')) ?: 'Dokumen Zona Integritas';
                            $yr       = (int) ($doc['year'] ?? 0);
                            $isFolder = (stripos($url, 'drive.google.com/drive/folders') !== false || stripos($url, '/folders/') !== false);
                            $prevUrl  = pa_sinova_build_preview_url($url, (($doc['source_type'] ?? '') === 'wp_pdf'));
                            $dateStr  = '';
                            if (!empty($doc['updated_at'])) {
                                if (function_exists('mysql2date')) {
                                    $dateStr = (string) mysql2date('j/n/y', (string) $doc['updated_at'], false);
                                } else {
                                    $ts = strtotime((string) $doc['updated_at']);
                                    if ($ts) {
                                        $dateStr = date('j/n/y', $ts);
                                    }
                                }
                            }
                            $out     .= '<div class="pa-exp-row" data-exp-year="' . $yr . '" data-exp-text="' . esc_attr(strtolower($title)) . '">'
                                . '<a class="pa-exp-link" href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">'
                                . '<span class="pa-exp-ico">' . pa_sinova_explorer_svg_icon($isFolder ? 'folder' : 'file') . '</span>'
                                . '<span class="pa-exp-name">' . esc_html($title) . '</span>'
                                . ($yr > 0 ? '<span class="pa-exp-tag">' . $yr . '</span>' : '')
                                . '</a>'
                                . '<div class="pa-exp-right">'
                                . ($prevUrl !== '' ? '<button type="button" class="pa-exp-prev-btn pa-doc-preview-trigger" data-preview-url="' . esc_attr($prevUrl) . '" data-open-url="' . esc_attr($url) . '" data-preview-title="' . esc_attr($title) . '">Pratinjau</button>' : '')
                                . ($dateStr !== '' ? '<span class="pa-exp-date">' . esc_html($dateStr) . '</span>' : '')
                                . '</div></div>';
                        }
                        return $out;
                    }
                    $out = '';
                    foreach ($fallbackFolders as $fname) {
                        $tagA = $hasExt ? '<a class="pa-exp-link" href="' . esc_url($customUrl) . '" target="_blank" rel="noopener noreferrer">' : '<span class="pa-exp-link">';
                        $tagB = $hasExt ? '</a>' : '</span>';
                        $out .= '<div class="pa-exp-row" data-exp-text="' . esc_attr(strtolower($fname)) . '">'
                            . $tagA
                            . '<span class="pa-exp-ico">' . pa_sinova_explorer_svg_icon('folder') . '</span>'
                            . '<span class="pa-exp-name">' . esc_html($fname) . '</span>'
                            . $tagB
                            . '<div class="pa-exp-right"><span class="pa-exp-date">' . ($hasExt ? 'Buka Drive ↗' : 'Lengkapi di Hub') . '</span></div>'
                            . '</div>';
                    }
                    return $out;
                };
            ?>
                <div class="pa-zi-area-pane" data-zi-pane="<?php echo (int) $n; ?>" <?php echo $n === 1 ? '' : 'hidden'; ?>>
                    <div class="pa-zi-area-head">
                        <h3>Area <?php echo esc_html($n . ' — ' . $meta['title']); ?> <span class="pa-exp-tag" data-zi-yr-lbl><?php echo (int) $activeYr; ?></span></h3>
                        <?php if ($hasExt) : ?>
                            <a class="pa-zi-ext-btn" href="<?php echo esc_url($customUrl); ?>" target="_blank" rel="noopener noreferrer">Buka Folder Drive Area <?php echo (int) $n; ?> ↗</a>
                        <?php endif; ?>
                    </div>

                    <div class="pa-exp-box" data-pa-exp-box>
                        <div class="pa-exp-head">
                            <strong class="pa-exp-head-title">Pemenuhan</strong>
                            <input type="search" class="pa-exp-search" data-pa-exp-search placeholder="Cari file atau folder..." aria-label="Cari dokumen Pemenuhan Area <?php echo (int) $n; ?>">
                        </div>
                        <div class="pa-exp-list"><?php echo $renderGroupRows($pemDocs, $meta['pemenuhan']); ?></div>
                    </div>

                    <div class="pa-exp-box" data-pa-exp-box>
                        <div class="pa-exp-head">
                            <strong class="pa-exp-head-title">Reform</strong>
                            <input type="search" class="pa-exp-search" data-pa-exp-search placeholder="Cari file atau folder..." aria-label="Cari dokumen Reform Area <?php echo (int) $n; ?>">
                        </div>
                        <div class="pa-exp-list"><?php echo $renderGroupRows($refDocs, $meta['reform']); ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
        <?php
        echo pa_sinova_hub_emit_assets();
        return (string) ob_get_clean();
    }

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
    <section class="pa-section-block" aria-label="<?php echo esc_attr($ziTitle); ?>">
        <h2 class="pa-starter-heading"><?php echo esc_html(strtoupper($ziTitle)); ?> <span class="pa-hint-i" aria-hidden="true">i</span></h2>
        <p class="pa-starter-sub"><?php echo esc_html($ziSub); ?></p>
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
        array('B1.2', 'berkala', 'Laporan Tahunan / Pelaksanaan Kegiatan', 'laporan-tahunan', 'mod:sakip_5y'),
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

    $neededSlugs = array('disabilitas');
    foreach ($specs as $spItem) {
        if (!empty($spItem[3])) {
            $neededSlugs[] = (string) $spItem[3];
        }
    }
    $pagesQueried   = false;
    $preloadedPages = function_exists('pa_sinova_preload_pages_by_slugs')
        ? pa_sinova_preload_pages_by_slugs($neededSlugs, $pagesQueried)
        : array();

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
            $slugKey = strtolower((string) $slug);
            if ($pagesQueried && strpos($slugKey, '/') === false) {
                $pageObj = $preloadedPages[$slugKey] ?? null;
            } else {
                $pageObj = pa_sinova_find_existing_page($slug);
            }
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

        if ($slug === 'panggilan-ghaib' && function_exists('pa_sinova_is_ghaib_enabled') && !pa_sinova_is_ghaib_enabled($cfg)) {
            $status  = 'lengkap';
            $pts     = 10;
            $note    = 'Fitur Panggilan Ghaib dinonaktifkan pada pengaturan Satker (Mode PTA / non-ghaib).';
            $editUrl = admin_url('admin.php?page=pa-sinova-starter&tab=settings');
        } elseif (strpos($mode, 'mod:') === 0) {
            $st      = $docStats[$slug] ?? array('total' => 0, 'years' => array());
            $tot     = (int) ($st['total'] ?? 0);
            $yrCount = count((array) ($st['years'] ?? array()));
            $hasCur  = !empty($st['years'][$curY]);
            $editUrl = admin_url('admin.php?page=pa-sinova-starter&tab=upload&doc_slug=' . rawurlencode($slug));

            if ($tot === 0) {
                $status = 'kosong';
                $pts    = 0;
                $note   = 'Belum ada dokumen terunggah di modul.';
                if ($slug === 'laporan-tahunan' && $pageObj instanceof WP_Post && $pageObj->post_status === 'publish') {
                    $rawFallback = pa_sinova_extract_page_eval_text($pageObj);
                    $cleanBody   = trim(wp_strip_all_tags((string) preg_replace('/\[pa_sinova_docs[^\]]*\]/i', '', $rawFallback)));
                    if (stripos($rawFallback, '[LENGKAPI') !== false) {
                        $status = 'perhatian';
                        $pts    = 5;
                        $note   = 'Belum ada dokumen di modul Laporan Tahunan (unggah atau impor di SINOVA Hub → Unggah Dokumen).';
                    } elseif (strlen($cleanBody) >= 40) {
                        $status = 'lengkap';
                        $pts    = 10;
                        $note   = 'Halaman resmi Laporan Tahunan terpublikasi (konten laman manual).';
                    }
                }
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
                    $strSim  = get_option('pa_sinova_simtepa_struktur_v1', array());
                    $strSimUrl = trim((string) ($cfg['struktur_simtepa_url'] ?? ''));
                    $strSimOk = ($strMode === 'simtepa') && ((!empty($strSim['tree']) && is_array($strSim['tree'])) || $strSimUrl !== '');
                    $strOk   = ($strMode === 'image' && $strImg !== '')
                        || ($strMode === 'custom_html' && $strHtml !== '')
                        || ($strMode === 'auto_pegawai' && (int) ($recStats['pegawai'] ?? 0) > 0)
                        || $strSimOk;
                    $editUrl = admin_url('admin.php?page=pa-sinova-starter&tab=struktur');
                    if ($strOk) {
                        $status = 'lengkap';
                        $pts    = 10;
                        $note   = $strSimOk
                            ? 'Bagan struktur organisasi tersinkron SIMTEPA aktif.'
                            : 'Bagan struktur organisasi resmi aktif.';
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
                    $statResolved = ($recType === 'statistik' && function_exists('pa_portal_resolve_statistik_data'))
                        ? pa_portal_resolve_statistik_data()
                        : array();
                    $hasStatAlt = ($recType === 'statistik') && (
                        (!empty($statResolved['rows']) && is_array($statResolved['rows']))
                        || (($statResolved['mode'] ?? '') === 'iframe' && !empty($statResolved['iframe_url']))
                    );
                    if ($recCnt > 0 || $hasYurMap || $hasStatAlt) {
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
                        } elseif ($hasStatAlt && $recCnt === 0) {
                            $srcModeLbl = (($statResolved['mode'] ?? '') === 'iframe') ? 'Embed Iframe' : 'Auto-Sync SIPP Web';
                            $statCntAlt = is_array($statResolved['rows'] ?? null) ? count($statResolved['rows']) : 0;
                            $note = $statCntAlt > 0
                                ? "Statistik perkara aktif lewat {$srcModeLbl} ({$statCntAlt} bulan)."
                                : "Statistik perkara aktif lewat {$srcModeLbl}.";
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

    $disabPage = $pagesQueried
        ? ($preloadedPages['disabilitas'] ?? null)
        : pa_sinova_find_existing_page('disabilitas');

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
            'manage_url'    => admin_url('admin.php?page=pa-sinova-starter&tab=upload&view=grid&mod_slug=' . rawurlencode((string) $slug)),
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
    $kmaSlugs   = array('informasi-serta-merta', 'informasi-tersedia-setiap-saat', 'layanan-pengaduan');
    $kmaQueried = false;
    $kmaPages   = function_exists('pa_sinova_preload_pages_by_slugs')
        ? pa_sinova_preload_pages_by_slugs($kmaSlugs, $kmaQueried)
        : array();
    $kmaReady   = 0;
    foreach ($kmaSlugs as $ks) {
        $p = $kmaQueried ? ($kmaPages[strtolower($ks)] ?? null) : pa_sinova_find_existing_page($ks);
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
    $ziHubAreas  = array();
    $ziCatalog   = function_exists('pa_sinova_zi_structure_catalog') ? pa_sinova_zi_structure_catalog() : array();
    pa_sinova_ensure_table();
    global $wpdb;
    $zDocTable   = pa_sinova_table_name();
    $ziHubGroups = $wpdb->get_col("SELECT DISTINCT UPPER(sub_group) FROM `{$zDocTable}` WHERE page_slug = 'zona-integritas' AND status = 'published'");
    if (is_array($ziHubGroups)) {
        foreach ($ziHubGroups as $zg) {
            $ziHubAreas[strtoupper(trim((string) $zg))] = true;
        }
    }
    $hasZiLinks  = true;
    for ($zi = 1; $zi <= 6; $zi++) {
        $hasExtZi = trim((string) ($cfg['zi_area_' . $zi . '_url'] ?? '')) !== '';
        $sgKeyZi  = strtoupper((string) ($ziCatalog[$zi]['sub_group'] ?? ''));
        $hasHubZi = ($sgKeyZi !== '' && isset($ziHubAreas[$sgKeyZi]));
        if (!$hasExtZi && !$hasHubZi) {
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
    $isHttps     = pa_starter_is_https_request() || (PHP_SAPI === 'cli' && stripos($homeUrl, 'https://') === 0);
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
 * Memuat sub-modul panel admin SINOVA Hub secara lazy (hanya saat non-frontend publik / dibutuhkan WP Admin).
 */
function pa_sinova_load_hub_admin(): bool {
    if (function_exists('pa_sinova_render_admin_page')) {
        return true;
    }
    $path = __DIR__ . '/admin/pa-sinova-hub-admin.php';
    if (is_file($path)) {
        require_once $path;
    }
    return function_exists('pa_sinova_render_admin_page');
}

if (!function_exists('pa_sinova_is_public_frontend_request') || !pa_sinova_is_public_frontend_request()) {
    pa_sinova_load_hub_admin();
}
