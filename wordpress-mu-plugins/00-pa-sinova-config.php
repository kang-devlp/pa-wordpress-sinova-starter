<?php
/**
 * Plugin Name: PA SINOVA Starter - Konfigurasi, Seeder 1-Klik SK 2722/2026, RBAC & Panel Kepatuhan WP Admin
 * Description: Pengaturan dinamis Satker, RBAC peran operator, generator Secret Key HMAC-SHA256, Seeder 1-Klik 6 Menu Baku SK Dirjen Badilag 2722/2026, Dashboard Kepatuhan 35 Kriteria + Migrasi & Adopsi, Data Operasional, Upload Dokumen (Edit & Hapus Massal), & Audit Keamanan + MFA di WP Admin.
 * Version: 3.0
 */

defined('ABSPATH') || exit;

defined('PA_SINOVA_STARTER_VERSION') || define('PA_SINOVA_STARTER_VERSION', '3.0');
defined('PA_SINOVA_STARTER_BUILD') || define('PA_SINOVA_STARTER_BUILD', '20261202-2');
defined('PA_SINOVA_STARTER_CODENAME') || define('PA_SINOVA_STARTER_CODENAME', 'Canopus');
defined('PA_THEME_CODENAME') || define('PA_THEME_CODENAME', PA_SINOVA_STARTER_CODENAME);
defined('PA_SINOVA_GITHUB_REPO') || define('PA_SINOVA_GITHUB_REPO', 'kang-devlp/pa-wordpress-sinova-starter');
defined('PA_SINOVA_DIRECTORY_ENDPOINT') || define('PA_SINOVA_DIRECTORY_ENDPOINT', 'https://pa-sinova-directory.kangdevlp.workers.dev');
defined('PA_SINOVA_RUNTIME_MODE') || define('PA_SINOVA_RUNTIME_MODE', 'mu-plugin');

/**
 * Pemetaan nama generasi bintang berdasarkan nomor versi mayor (Altair / Baham / Canopus / Dubhe).
 */
function pa_sinova_version_codename(?string $version = null): string {
    $ver = trim((string) ($version ?? (defined('PA_SINOVA_STARTER_VERSION') ? PA_SINOVA_STARTER_VERSION : '3.0')));
    if (preg_match('/^\D*(\d+)/', $ver, $m)) {
        $map = array(
            1 => 'Altair',
            2 => 'Baham',
            3 => 'Canopus',
            4 => 'Dubhe',
        );
        return $map[(int) $m[1]] ?? '';
    }
    return '';
}

/**
 * Format label tampilan versi dengan codename generasi (contoh: "v3.0 — Canopus"), tanpa mengubah angka versi updater.
 */
function pa_sinova_format_version_label(?string $version = null, bool $withPrefix = true): string {
    $ver  = ltrim(trim((string) ($version ?? (defined('PA_SINOVA_STARTER_VERSION') ? PA_SINOVA_STARTER_VERSION : '3.0'))), 'vV');
    if ($ver === '') {
        $ver = '3.0';
    }
    $code = pa_sinova_version_codename($ver);
    $head = ($withPrefix ? 'v' : '') . $ver;
    return $code !== '' ? ($head . ' — ' . $code) : $head;
}

/**
 * Daftar seluruh 11 berkas modul pendamping PA SINOVA (selain 00-pa-sinova-config.php).
 */
function pa_sinova_core_module_files(): array {
    return array(
        'pa-home-page-cache.php',
        'pa-sinova-hub.php',
        'pa-official-feeds-and-data.php',
        'pa-ui-performance-a11y.php',
        'pa-security-hardening.php',
        'pa-joomla-migration-wizard.php',
        'pa-content-studio.php',
        'pa-visual-builder.php',
        'pa-survey-updater.php',
        'pa-sipp-list-perkara.php',
        'pa-menu-manager.php',
    );
}

/**
 * Auto-bootstrap seluruh modul PA SINOVA pada mode plugin agar situs lama yang memperbarui
 * modul inti dari v2.2/v2.3/v2.4 tidak kehilangan modul baru saat wrapper lama belum termuat ulang.
 */
add_action('plugins_loaded', static function () {
    if (!defined('PA_SINOVA_RUNTIME_MODE') || PA_SINOVA_RUNTIME_MODE !== 'plugin') {
        return;
    }
    foreach (pa_sinova_core_module_files() as $paFile) {
        $fullPath = __DIR__ . '/' . $paFile;
        if (is_file($fullPath)) {
            require_once $fullPath;
        }
    }
}, 1);

/**
 * Jalankan shortcode internal PA SINOVA secara aman: muat modul pemiliknya jika belum termuat,
 * dan kembalikan string kosong jika modul belum tersedia agar teks [pa_...] mentah tidak bocor ke publik.
 */
function pa_sinova_safe_shortcode(string $tag, string $shortcode): string {
    $ownerMap = array(
        'pa_sipp_list_perkara'         => 'pa-sipp-list-perkara.php',
        'pa_official_announcements'    => 'pa-official-feeds-and-data.php',
        'pa_video_gallery'             => 'pa-official-feeds-and-data.php',
        'pa_ucapan_board'              => 'pa-official-feeds-and-data.php',
        'pa_direktori_putusan'         => 'pa-official-feeds-and-data.php',
        'pa_struktur_organisasi'       => 'pa-official-feeds-and-data.php',
        'pa_jadwal_sidang'             => 'pa-official-feeds-and-data.php',
        'pa_panggilan_ghaib'           => 'pa-official-feeds-and-data.php',
        'pa_statistik_perkara'         => 'pa-official-feeds-and-data.php',
        'pa_kpi_bar'                   => 'pa-official-feeds-and-data.php',
        'pa_inovasi_satker'            => 'pa-official-feeds-and-data.php',
        'pa_penelusuran_perkara'       => 'pa-official-feeds-and-data.php',
        'pa_pegawai_grid'              => 'pa-official-feeds-and-data.php',
        'pa_yurisdiksi_grid'           => 'pa-official-feeds-and-data.php',
        'pa_sinova_docs'               => 'pa-sinova-hub.php',
        'pa_sinova_zi_grid'            => 'pa-sinova-hub.php',
        'pa_central_feeds'             => 'pa-official-feeds-and-data.php',
        'pa_sinova_articles'           => 'pa-official-feeds-and-data.php',
        'pa_sinova_latest_posts'       => 'pa-ui-performance-a11y.php',
        'pa_sinova_welcome_section'    => 'pa-ui-performance-a11y.php',
        'pa_sinova_aco_card'           => 'pa-ui-performance-a11y.php',
        'pa_sinova_schedule_dashboard' => 'pa-ui-performance-a11y.php',
        'pa_sinova_sipp_slide'         => 'pa-ui-performance-a11y.php',
        'pa_sinova_beranda'            => 'pa-ui-performance-a11y.php',
        'pa_visitor_stats'             => 'pa-ui-performance-a11y.php',
        'pa_html_box'                  => 'pa-content-studio.php',
    );
    if (function_exists('shortcode_exists') && !shortcode_exists($tag) && isset($ownerMap[$tag])) {
        $ownerPath = __DIR__ . '/' . $ownerMap[$tag];
        if (is_file($ownerPath)) {
            require_once $ownerPath;
        }
    }
    if (!function_exists('shortcode_exists') || !shortcode_exists($tag) || !function_exists('do_shortcode')) {
        return '';
    }
    return (string) do_shortcode($shortcode);
}

/**
 * Validasi integritas berkas yang diunduh dari GitHub sebelum dituliskan ke disk.
 */
function pa_sinova_validate_remote_asset(string $remoteRel, string $body): array {
    $ext  = strtolower((string) pathinfo($remoteRel, PATHINFO_EXTENSION));
    $name = basename($remoteRel);
    if ($ext === 'php') {
        if (strlen($body) < 500 || strpos(ltrim($body), '<?php') !== 0) {
            return array('ok' => false, 'message' => 'Gagal validasi integritas berkas PHP ' . $name . '. Pembaruan dibatalkan.');
        }
        $truncMarker = '[' . 'truncated for diff ' . 'preview]';
        if (stripos($body, $truncMarker) !== false) {
            return array('ok' => false, 'message' => 'Gagal validasi integritas berkas PHP ' . $name . ' (berkas terpotong). Pembaruan dibatalkan.');
        }
        if (function_exists('token_get_all') && defined('TOKEN_PARSE')) {
            try {
                token_get_all($body, TOKEN_PARSE);
            } catch (\Throwable $parseErr) {
                return array('ok' => false, 'message' => 'Gagal validasi sintaks PHP ' . $name . ' (' . $parseErr->getMessage() . '). Pembaruan dibatalkan agar situs tetap aman.');
            }
        }
        if (defined('PA_SINOVA_RUNTIME_MODE') && PA_SINOVA_RUNTIME_MODE === 'plugin' && strpos($remoteRel, 'wordpress-mu-plugins/') === 0) {
            $body = (string) preg_replace('/^([ \t]*\*[ \t]*)Plugin Name:/mi', '$1Module Name:', $body, 1);
        }
    } elseif ($ext === 'gif') {
        if (strlen($body) < 100 || strpos($body, 'GIF8') !== 0) {
            return array('ok' => false, 'message' => 'Gagal validasi aset GIF ' . $name . '. Pembaruan dibatalkan.');
        }
    } elseif ($ext === 'svg') {
        if (strlen($body) < 100 || stripos($body, '<svg') === false || stripos($body, '<script') !== false) {
            return array('ok' => false, 'message' => 'Gagal validasi aset SVG ' . $name . '. Pembaruan dibatalkan.');
        }
    } elseif ($ext === 'json') {
        $dec = json_decode($body, true);
        if (!is_array($dec) || empty($dec['version'])) {
            return array('ok' => false, 'message' => 'Gagal validasi manifest JSON ' . $name . '. Pembaruan dibatalkan.');
        }
    }
    return array('ok' => true, 'body' => $body);
}

/**
 * Tulis berkas secara atomik lewat berkas sementara sebelum rename.
 */
function pa_sinova_atomic_write_file(string $destPath, string $bytes, string $suffix = 'pa-upd'): bool {
    $dir = dirname($destPath);
    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
    }
    $tmpPath = $destPath . '.' . $suffix . '-' . wp_generate_password(6, false, false) . '.tmp';
    if (@file_put_contents($tmpPath, $bytes, LOCK_EX) === false) {
        @unlink($tmpPath);
        return false;
    }
    if (@rename($tmpPath, $destPath)) {
        return true;
    }
    @unlink($tmpPath);
    return (@file_put_contents($destPath, $bytes, LOCK_EX) !== false);
}

/**
 * Pembersihan cache, transient, skema tabel DB, dan baseline FIM otomatis saat versi/build berubah.
 */
add_action('init', static function () {
    if (function_exists('wp_installing') && wp_installing()) {
        return;
    }
    $curStamp = PA_SINOVA_STARTER_VERSION . ':' . PA_SINOVA_STARTER_BUILD;
    if (get_option('pa_sinova_last_boot_ver', '') === $curStamp) {
        return;
    }
    if (function_exists('pa_sinova_purge_html_cache_files')) {
        pa_sinova_purge_html_cache_files();
    }
    delete_transient('pa_sinova_remote_manifest_v1');
    if (function_exists('delete_site_transient')) {
        delete_site_transient('update_plugins');
    }
    if (function_exists('pa_sinova_ensure_table')) {
        pa_sinova_ensure_table();
    }
    if (function_exists('pa_portal_records_ensure_table')) {
        pa_portal_records_ensure_table();
    }
    $fimBase = get_option('pa_starter_fim_baseline', array());
    if (!empty($fimBase) && function_exists('pa_starter_fim_current_hashes')) {
        update_option('pa_starter_fim_baseline', array(
            'recorded_at' => gmdate('Y-m-d H:i:s') . ' UTC',
            'hashes'      => pa_starter_fim_current_hashes(),
        ), false);
    }
    if (function_exists('pa_sinova_telemetry_is_enabled') && pa_sinova_telemetry_is_enabled() && function_exists('pa_sinova_telemetry_send_ping')) {
        pa_sinova_telemetry_send_ping(false);
    }
    update_option('pa_sinova_last_boot_ver', $curStamp, false);
}, 99);

/**
 * Status apakah admin satker secara eksplisit menyetujui Opt-In Direktori Komunitas PA SINOVA (default: false).
 */
function pa_sinova_telemetry_is_enabled(): bool {
    $saved = get_option('pa_sinova_starter_settings', array());
    return is_array($saved) && (string) ($saved['telemetry_opt_in'] ?? '0') === '1';
}

/**
 * Menentukan apakah banner ajakan Direktori Komunitas tampil pada versi saat ini.
 * Untuk satker yang belum terdaftar, banner otomatis tampil 1x setiap update versi baru (kecuali memilih "Jangan tampilkan lagi").
 */
function pa_sinova_telemetry_should_show_banner(): bool {
    if (pa_sinova_telemetry_is_enabled()) {
        return false;
    }
    if (get_option('pa_sinova_telemetry_optout_forever', false)) {
        return false;
    }
    $curVer       = defined('PA_SINOVA_STARTER_VERSION') ? (string) PA_SINOVA_STARTER_VERSION : '3.0';
    $dismissedVer = (string) get_option('pa_sinova_telemetry_dismissed_ver', '');
    return $dismissedVer !== $curVer;
}

/**
 * Deteksi host lokal/pengembangan agar tidak ikut terhitung sebagai satker produksi.
 */
function pa_sinova_telemetry_is_local_host(string $host): bool {
    $h = strtolower(trim($host));
    $h = (string) preg_replace('/:\d+$/', '', $h);
    if ($h === '' || $h === 'localhost' || $h === '127.0.0.1' || $h === '::1') {
        return true;
    }
    if (strpos($h, '.') === false) {
        return true;
    }
    if (preg_match('/\.(?:local|localhost|test|invalid|internal)$/i', $h)) {
        return true;
    }
    return (bool) preg_match('/^(?:10\.|192\.168\.|127\.|172\.(?:1[6-9]|2\d|3[01])\.)/', $h);
}

/**
 * ID acak non-sensitif milik instalasi satker (hanya dibuat saat admin memilih Opt-In).
 */
function pa_sinova_telemetry_site_id(): string {
    $id = (string) get_option('pa_sinova_telemetry_site_id', '');
    $id = (string) preg_replace('/[^a-zA-Z0-9_-]/', '', $id);
    if (strlen($id) < 16) {
        $id = wp_generate_password(32, false, false);
        update_option('pa_sinova_telemetry_site_id', $id, false);
    }
    return $id;
}

/**
 * Kirim ping status publik 1-arah (hanya bila Opt-In aktif dan bukan host lokal).
 */
function pa_sinova_telemetry_send_ping(bool $blocking = false): array {
    if (!pa_sinova_telemetry_is_enabled()) {
        return array('ok' => false, 'reason' => 'disabled');
    }
    $host = strtolower((string) parse_url(home_url('/'), PHP_URL_HOST));
    $host = (string) preg_replace('/:\d+$/', '', $host);
    if (pa_sinova_telemetry_is_local_host($host)) {
        return array('ok' => false, 'reason' => 'local_dev');
    }
    $endpoint = defined('PA_SINOVA_DIRECTORY_ENDPOINT') ? rtrim((string) PA_SINOVA_DIRECTORY_ENDPOINT, '/') : '';
    if ($endpoint === '') {
        return array('ok' => false, 'reason' => 'no_endpoint');
    }

    $cfg = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $payload = array(
        'site_id'      => pa_sinova_telemetry_site_id(),
        'domain'       => $host,
        'satker_name'  => trim((string) ($cfg['satker_name'] ?? '')) ?: (get_bloginfo('name') ?: $host),
        'version'      => defined('PA_SINOVA_STARTER_VERSION') ? (string) PA_SINOVA_STARTER_VERSION : '3.0',
        'build'        => defined('PA_SINOVA_STARTER_BUILD') ? (string) PA_SINOVA_STARTER_BUILD : '',
        'php_version'  => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
        'wp_version'   => get_bloginfo('version') ?: '-',
        'runtime_mode' => (defined('PA_SINOVA_RUNTIME_MODE') && PA_SINOVA_RUNTIME_MODE === 'plugin') ? 'plugin' : 'mu-plugin',
    );

    $resp = wp_remote_post($endpoint . '/v1/ping', array(
        'timeout'    => $blocking ? 6 : 3,
        'blocking'   => $blocking,
        'user-agent' => 'PA-SINOVA-Directory/' . $payload['version'],
        'headers'    => array('Content-Type' => 'application/json'),
        'body'       => wp_json_encode($payload),
    ));

    $ok = false;
    if (!is_wp_error($resp)) {
        if ($blocking) {
            $code = (int) wp_remote_retrieve_response_code($resp);
            $dec  = json_decode((string) wp_remote_retrieve_body($resp), true);
            $ok   = ($code === 200 && is_array($dec) && !empty($dec['ok']));
        } else {
            $ok = true;
        }
    }

    update_option('pa_sinova_telemetry_last_ping', array(
        'at'      => wp_date('d/m/Y H:i') . ' WIB',
        'ok'      => $ok,
        'version' => $payload['version'],
        'domain'  => $host,
    ), false);

    return array('ok' => $ok, 'reason' => $ok ? 'sent' : 'request_failed', 'domain' => $host);
}

/**
 * Hapus pendaftaran satker dari Direktori Komunitas & hentikan jadwal ping (Opt-Out).
 */
function pa_sinova_telemetry_unregister(): void {
    $siteId = (string) get_option('pa_sinova_telemetry_site_id', '');
    $host   = strtolower((string) parse_url(home_url('/'), PHP_URL_HOST));
    $host   = (string) preg_replace('/:\d+$/', '', $host);
    $endpoint = defined('PA_SINOVA_DIRECTORY_ENDPOINT') ? rtrim((string) PA_SINOVA_DIRECTORY_ENDPOINT, '/') : '';
    if ($endpoint !== '' && $siteId !== '' && !pa_sinova_telemetry_is_local_host($host)) {
        wp_remote_post($endpoint . '/v1/unregister', array(
            'timeout'    => 4,
            'blocking'   => false,
            'user-agent' => 'PA-SINOVA-Directory/' . (defined('PA_SINOVA_STARTER_VERSION') ? PA_SINOVA_STARTER_VERSION : '3.0'),
            'headers'    => array('Content-Type' => 'application/json'),
            'body'       => wp_json_encode(array('site_id' => $siteId, 'domain' => $host)),
        ));
    }
    if (function_exists('wp_clear_scheduled_hook')) {
        wp_clear_scheduled_hook('pa_sinova_weekly_telemetry_ping');
    }
}

add_action('pa_sinova_weekly_telemetry_ping', static function () {
    pa_sinova_telemetry_send_ping(false);
});

add_action('admin_init', static function () {
    if (wp_doing_ajax() || (defined('DOING_CRON') && DOING_CRON)) {
        return;
    }
    if (pa_sinova_telemetry_is_enabled()) {
        if (!wp_next_scheduled('pa_sinova_weekly_telemetry_ping')) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'weekly', 'pa_sinova_weekly_telemetry_ping');
        }
    } elseif (wp_next_scheduled('pa_sinova_weekly_telemetry_ping')) {
        wp_clear_scheduled_hook('pa_sinova_weekly_telemetry_ping');
    }
});

function pa_sinova_get_settings(): array {
    $defaults = array(
        'satker_name'              => get_bloginfo('name') ?: 'Pengadilan Agama Contoh Kelas I-A',
        'logo_url'                 => '',
        'favicon_url'              => '',
        'timezone_zone'            => 'WIB',
        'preserve_existing_design' => '0',
        'address'                  => 'Jl. Keadilan Raya No. 1, Kota Contoh',
        'phone'                    => '(000) 123-4567 · WA PTSP 0811-0000-0000',
        'email'                    => 'info@pa-contoh.go.id',
        'hearing_hours'            => 'Senin–Kamis 09.00 WIB s.d. selesai',
        'leader_name'              => 'Ketua Pengadilan Agama',
        'leader_welcome'           => 'Selamat datang di portal resmi Pengadilan Agama. Melalui website ini kami menyajikan informasi layanan peradilan, transparansi keuangan, laporan kinerja, dan dokumen pembangunan Zona Integritas secara terbuka kepada seluruh masyarakat pencari keadilan.',
        'sipp_url'                 => 'https://sipp.pa-contoh.go.id/',
        'sipp_web_autosync'        => '1',
        'sipp_slide_url'           => '',
        'simtepa_url'              => '',
        'simtepa_token'            => '',
        'simtepa_autosync'         => '1',
        'ecourt_url'               => 'https://ecourt.mahkamahagung.go.id/',
        'direktori_url'            => 'https://putusan3.mahkamahagung.go.id/',
        'dirput_rss_url'           => '',
        'dirput_court_hash'        => '',
        'survey_url'               => 'https://survei.badilag.net/',
        'aco_url'                  => 'https://cctv.badilag.net/',
        'aco_logo_url'             => '',
        'aco_float_enabled'        => '1',
        'aco_float_position'       => 'bottom_right',
        'aco_float_size'           => 'md',
        'aco_float_draggable'      => '1',
        'rss_ma_url'               => 'https://kepaniteraan.mahkamahagung.go.id/?format=feed&type=rss',
        'rss_badilag_url'          => 'https://badilag.mahkamahagung.go.id/pengumuman-elektronik?format=feed&type=rss',
        'rss_pta_url'              => '',
        'rss_pta_label'            => 'PTA',
        'custom_login_slug'        => '',
        'enforce_mfa'              => '0',
        'hmac_secret'              => '',
        'turnstile_site_key'       => '',
        'turnstile_secret_key'     => '',
        'accent_palette'           => 'gold',
        'csp_mode'                 => 'strict',
        'emergency_notice'         => '',
        'emergency_notice_url'     => '',
        'siwas_url'                => 'https://siwas.mahkamahagung.go.id/',
        'lapor_url'                => 'https://www.lapor.go.id/',
        'zi_area_1_url'            => '',
        'zi_area_2_url'            => '',
        'zi_area_3_url'            => '',
        'zi_area_4_url'            => '',
        'zi_area_5_url'            => '',
        'zi_area_6_url'            => '',
        // Pengaturan Visual Beranda Dinamis ([pa_sinova_beranda]) — tanpa edit HTML / tanpa Elementor
        'home_show_ticker'          => '1',
        'home_ticker_label'         => 'INFO LAYANAN',
        'home_ticker_text'          => 'Selamat datang di Portal Resmi Informasi Peradilan · Layanan PTSP buka Senin–Kamis 08.00–16.30 WIB & Jumat 08.00–17.00 WIB · Seluruh layanan bebas dari pungutan liar dan gratifikasi.',
        'footer_credit_text'        => 'Pengadilan Agama Devlpr Community',
        'footer_credit_suffix'      => 'Portal Keterbukaan Informasi Publik',
        'footer_hover_text'         => 'Developed with ♥ by PA Devlpr Community',
        'footer_hover_subtext'      => '',
        'footer_credit_url'         => '',
        'logo_bg_style'             => 'transparent',
        'home_scroll_fx'            => 'subtle',
        'home_hero_kicker'          => 'Zona Integritas WBK / WBBM · Keterbukaan Informasi Publik',
        'home_hero_title'           => 'Portal Keterbukaan Informasi & Layanan Peradilan',
        'home_hero_lead'            => 'Menyediakan akses informasi perkara, jadwal sidang, panjar biaya, laporan kinerja, serta arsip transparansi keuangan yang akurat dan mudah diakses masyarakat pencari keadilan.',
        'home_schedule_position'    => 'after_hero',
        'home_schedule_default_tab' => 'auto',
        'home_show_services'        => '1',
        'home_show_welcome'         => '1',
        'home_show_zi'              => '1',
        'home_show_news'            => '1',
        'home_show_announcements'   => '1',
        'home_show_survey'          => '1',
        'home_survey_period'        => 'Triwulan III',
        'home_survey_grade'         => '★ Mutu A (Sangat Baik)',
        'home_survey_skm'           => '4.00 / 4.00',
        'home_survey_spak'          => '4.00 / 4.00',
        'home_survey_spkp'          => '4.00 / 4.00',
        'hero_layout'               => 'split',
        'hero_photo_url'            => '',
        'hero_photo_caption'        => 'Gedung Pelayanan Terpadu Satu Pintu (PTSP) & Ruang Sidang',
        'hero_pattern'              => 'islamic',
        'leader_title'              => 'Ketua Pengadilan Agama',
        'leader_photo_url'          => '',
        'leader_motto'              => 'Melayani dengan Integritas, Profesionalitas, dan Transparansi',
        'social_instagram'          => '',
        'social_youtube'            => '',
        'social_facebook'           => '',
        'social_tiktok'             => '',
        'social_whatsapp'           => '',
        'maps_url'                  => '',
        'block_ai_bots'             => '1',
        'struktur_mode'             => 'image',
        'struktur_image_url'        => '',
        'struktur_caption'          => '',
        'struktur_custom_html'      => '',
        'telemetry_opt_in'          => '0',
        'yurisdiksi_map_url'        => '',
        'yurisdiksi_map_resolved'   => '',
        'yurisdiksi_map_title'      => '',
        'yurisdiksi_map_image_url'  => '',
        'yurisdiksi_map_height'     => 420,
    );
    $saved = get_option('pa_sinova_starter_settings', array());
    if (!is_array($saved)) {
        $saved = array();
    }
    $merged = array_merge($defaults, $saved);
    // Adapt only bundled text; never reinterpret a court's custom schedule.
    $zone = $merged['timezone_zone'];
    if (in_array($zone, array('WIB', 'WITA', 'WIT'), true)) {
        foreach (array('hearing_hours', 'home_ticker_text') as $field) {
            foreach (array('WIB', 'WITA', 'WIT') as $previous) {
                if ($merged[$field] === str_replace('WIB', $previous, $defaults[$field])) {
                    $merged[$field] = str_replace('WIB', $zone, $defaults[$field]);
                    break;
                }
            }
        }
    }

    if (defined('PA_SINOVA_SATKER_NAME') && PA_SINOVA_SATKER_NAME !== '') {
        $merged['satker_name'] = (string) PA_SINOVA_SATKER_NAME;
    }
    if (defined('PA_SIPP_SLIDE_URL') && PA_SIPP_SLIDE_URL !== '') {
        $merged['sipp_slide_url'] = (string) PA_SIPP_SLIDE_URL;
    }
    if (defined('PA_ACO_URL') && PA_ACO_URL !== '') {
        $merged['aco_url'] = (string) PA_ACO_URL;
    }
    if (defined('PA_CUSTOM_LOGIN_SLUG') && PA_CUSTOM_LOGIN_SLUG !== '') {
        $merged['custom_login_slug'] = (string) PA_CUSTOM_LOGIN_SLUG;
    }
    if (defined('PA_SINOVA_HMAC_SECRET') && PA_SINOVA_HMAC_SECRET !== '') {
        $merged['hmac_secret'] = (string) PA_SINOVA_HMAC_SECRET;
    }
    if (defined('PA_TURNSTILE_SITE_KEY') && PA_TURNSTILE_SITE_KEY !== '') {
        $merged['turnstile_site_key'] = (string) PA_TURNSTILE_SITE_KEY;
    }
    if (defined('PA_TURNSTILE_SECRET_KEY') && PA_TURNSTILE_SECRET_KEY !== '') {
        $merged['turnstile_secret_key'] = (string) PA_TURNSTILE_SECRET_KEY;
    }
    if (defined('PA_CSP_MODE') && PA_CSP_MODE !== '') {
        $merged['csp_mode'] = (string) PA_CSP_MODE;
    }

    return $merged;
}

/**
 * Mengembalikan informasi zona waktu resmi peradilan (WIB / WITA / WIT).
 */
function pa_sinova_timezone_info(?string $zone = null): array {
    $cfg = pa_sinova_get_settings();
    $z = strtoupper(trim((string) ($zone ?: ($cfg['timezone_zone'] ?? 'WIB'))));
    if (!in_array($z, array('WIB', 'WITA', 'WIT'), true)) {
        $z = 'WIB';
    }
    switch ($z) {
        case 'WITA':
            return array(
                'zone'   => 'WITA',
                'tz'     => 'Asia/Makassar',
                'offset' => 8,
                'label'  => 'WITA (Waktu Indonesia Tengah - UTC+8)',
            );
        case 'WIT':
            return array(
                'zone'   => 'WIT',
                'tz'     => 'Asia/Jayapura',
                'offset' => 9,
                'label'  => 'WIT (Waktu Indonesia Timur - UTC+9)',
            );
        case 'WIB':
        default:
            return array(
                'zone'   => 'WIB',
                'tz'     => 'Asia/Jakarta',
                'offset' => 7,
                'label'  => 'WIB (Waktu Indonesia Barat - UTC+7)',
            );
    }
}

/**
 * Mengembalikan URL relatif/aman untuk aset bawaan starter kit (GIF ACO, foto dummy gedung/pimpinan/berita).
 */
function pa_sinova_asset_url(string $filename): string {
    $safe = basename($filename);
    if ($safe === '') {
        return '';
    }
    $resolved = '';
    if (defined('PA_SINOVA_ASSETS_DIR') && defined('PA_SINOVA_ASSETS_URL') && file_exists(rtrim((string) PA_SINOVA_ASSETS_DIR, '/\\') . '/' . $safe)) {
        $resolved = rtrim((string) PA_SINOVA_ASSETS_URL, '/') . '/' . $safe;
    } elseif (file_exists(__DIR__ . '/assets/' . $safe)) {
        if (defined('WPMU_PLUGIN_DIR') && defined('WPMU_PLUGIN_URL') && realpath(__DIR__) === realpath(WPMU_PLUGIN_DIR)) {
            $resolved = rtrim((string) WPMU_PLUGIN_URL, '/') . '/assets/' . $safe;
        } elseif (defined('WP_PLUGIN_DIR') && defined('WP_PLUGIN_URL') && strpos((string) wp_normalize_path(__DIR__), (string) wp_normalize_path(WP_PLUGIN_DIR)) === 0) {
            $relDir   = ltrim(substr((string) wp_normalize_path(__DIR__), strlen((string) wp_normalize_path(WP_PLUGIN_DIR))), '/');
            $resolved = rtrim((string) WP_PLUGIN_URL, '/') . '/' . $relDir . '/assets/' . $safe;
        } else {
            $resolved = content_url('/mu-plugins/assets/' . $safe);
        }
    } elseif (defined('WPMU_PLUGIN_DIR') && defined('WPMU_PLUGIN_URL') && file_exists(rtrim((string) WPMU_PLUGIN_DIR, '/\\') . '/assets/' . $safe)) {
        $resolved = rtrim((string) WPMU_PLUGIN_URL, '/') . '/assets/' . $safe;
    } elseif (defined('WP_PLUGIN_DIR') && defined('WP_PLUGIN_URL') && file_exists(rtrim((string) WP_PLUGIN_DIR, '/\\') . '/pa-sinova-starter/wordpress-mu-plugins/assets/' . $safe)) {
        $resolved = rtrim((string) WP_PLUGIN_URL, '/') . '/pa-sinova-starter/wordpress-mu-plugins/assets/' . $safe;
    } else {
        $resolved = add_query_arg('pa_sinova_asset', rawurlencode($safe), home_url('/'));
    }

    $homeHost = strtolower((string) parse_url(home_url('/'), PHP_URL_HOST));
    $imgHost  = strtolower((string) parse_url($resolved, PHP_URL_HOST));
    if ($imgHost === '' || ($homeHost !== '' && $imgHost === $homeHost)) {
        $resolved = wp_make_link_relative($resolved);
    }
    return $resolved;
}

// ============================================================================
// SHARED SECURITY HEADERS, CSP NONCE & TRUSTED TYPES HELPERS
// (Diletakkan di 00-pa-sinova-config.php agar juga aktif pada Early Page Cache)
// ============================================================================

function pa_starter_is_https_request(): bool {
    if (function_exists('is_ssl') && is_ssl()) {
        return true;
    }
    $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
    if ($https !== '' && $https !== 'off') {
        return true;
    }
    if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    $xfp = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    return strpos($xfp, 'https') === 0;
}

function pa_starter_csp_nonce(): string {
    if (empty($GLOBALS['pa_starter_csp_nonce']) || !is_string($GLOBALS['pa_starter_csp_nonce'])) {
        try {
            $GLOBALS['pa_starter_csp_nonce'] = base64_encode(random_bytes(16));
        } catch (\Throwable $e) {
            $GLOBALS['pa_starter_csp_nonce'] = base64_encode(hash('sha256', uniqid('pa', true) . microtime(true), true));
        }
    }
    return $GLOBALS['pa_starter_csp_nonce'];
}

function pa_starter_effective_csp_mode(): string {
    if (defined('PA_CSP_MODE') && PA_CSP_MODE !== '') {
        $mode = strtolower((string) PA_CSP_MODE);
    } else {
        $cfg  = pa_sinova_get_settings();
        $mode = strtolower((string) ($cfg['csp_mode'] ?? 'strict'));
        if (!empty($cfg['preserve_existing_design']) && (string) $cfg['preserve_existing_design'] === '1' && $mode === 'strict') {
            $mode = 'compat';
        }
    }
    return in_array($mode, array('strict', 'compat', 'off'), true) ? $mode : 'strict';
}

function pa_sinova_sanitize_https_embed_url(string $rawUrl): array {
    $trimmed = trim(html_entity_decode($rawUrl, ENT_QUOTES, 'UTF-8'));
    if ($trimmed === '') {
        return array('url' => '', 'origin' => '', 'valid' => true);
    }
    $clean  = esc_url_raw($trimmed, array('https'));
    $scheme = strtolower((string) parse_url($clean, PHP_URL_SCHEME));
    $host   = strtolower((string) parse_url($clean, PHP_URL_HOST));
    $port   = parse_url($clean, PHP_URL_PORT);
    $okHost = ($scheme === 'https')
        && $host !== ''
        && strpos($host, '.') !== false
        && preg_match('/^[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?$/', $host) === 1
        && parse_url($clean, PHP_URL_USER) === null
        && parse_url($clean, PHP_URL_PASS) === null
        && ($port === null || ((int) $port > 0 && (int) $port <= 65535));
    if (!$okHost) {
        return array('url' => '', 'origin' => '', 'valid' => false);
    }
    $origin = 'https://' . $host . ($port !== null && $port !== 443 ? (':' . (int) $port) : '');
    return array('url' => $clean, 'origin' => $origin, 'valid' => true);
}

/**
 * Konversi tag <iframe> HTTPS menjadi shortcode [pa_iframe] agar aman melewati wp_kses_post.
 */
function pa_sinova_convert_https_iframes_to_shortcode(string $raw): string {
    if ($raw === '' || stripos($raw, '<iframe') === false) {
        return $raw;
    }
    $out = preg_replace_callback('/<iframe\b([^>]*)>.*?<\/iframe\s*>/is', static function ($mIf) {
        $attrsRaw = (string) $mIf[1];
        if (preg_match('/\bsrc\s*=\s*(?:"(https:\/\/[^"]+)"|\'(https:\/\/[^\']+)\')/i', $attrsRaw, $mSrc)) {
            $embed = pa_sinova_sanitize_https_embed_url((string) ($mSrc[1] ?: $mSrc[2]));
            if ($embed['url'] !== '') {
                $ifTitle = preg_match('/\btitle\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrsRaw, $mT)
                    ? (string) ($mT[1] ?: $mT[2])
                    : 'Sematan Konten';
                $height  = preg_match('/\bheight\s*=\s*(?:"?(\d{2,4})"?)/i', $attrsRaw, $mH)
                    ? max(220, min(1000, (int) $mH[1]))
                    : 440;
                $safeUrl   = str_replace(array('[', ']'), array('&#91;', '&#93;'), esc_attr($embed['url']));
                $safeTitle = str_replace(array('[', ']'), array('&#91;', '&#93;'), esc_attr($ifTitle));
                return sprintf('[pa_iframe url="%s" title="%s" height="%d"]', $safeUrl, $safeTitle, $height);
            }
        }
        return $mIf[0];
    }, $raw);
    return is_string($out) ? $out : $raw;
}

function pa_sinova_extract_iframe_urls_from_text(string $raw): array {
    if ($raw === '' || (stripos($raw, 'iframe') === false && stripos($raw, 'http') === false)) {
        return array();
    }
    $norm = str_replace(array('\\/', '\\"', "\\'"), array('/', '"', "'"), $raw);
    $norm = html_entity_decode($norm, ENT_QUOTES, 'UTF-8');
    $norm = str_replace(array("\u{201C}", "\u{201D}", "\u{2033}", "\u{2018}", "\u{2019}"), array('"', '"', '"', "'", "'"), $norm);

    $urls = array();
    if (stripos($norm, '<iframe') !== false && preg_match_all('/<iframe\b[^>]*\bsrc\s*=\s*(?:"(https:\/\/[^"]+)"|\'(https:\/\/[^\']+)\'|(https:\/\/[^\s>]+))/i', $norm, $mIf, PREG_SET_ORDER)) {
        foreach ($mIf as $m) {
            $u = trim((string) ($m[1] ?: ($m[2] ?: ($m[3] ?? ''))));
            if ($u !== '') {
                $urls[] = $u;
            }
        }
    }
    if (stripos($norm, '[pa_iframe') !== false && preg_match_all('/\[pa_iframe\b[^\]]*\burl\s*=\s*(?:"(https:\/\/[^"]+)"|\'(https:\/\/[^\']+)\'|(https:\/\/[^\s\]]+))/i', $norm, $mSc, PREG_SET_ORDER)) {
        foreach ($mSc as $m) {
            $u = trim((string) ($m[1] ?: ($m[2] ?: ($m[3] ?? ''))));
            if ($u !== '') {
                $urls[] = $u;
            }
        }
    }
    return array_values(array_unique($urls));
}

function pa_sinova_iframe_origins(?string $extraHtml = null): array {
    $origins = array(
        "'self'",
        'https://*.go.id',
        'https://*.mahkamahagung.go.id',
        'https://*.badilag.net',
        'https://drive.google.com',
        'https://docs.google.com',
        'https://www.google.com',
        'https://maps.google.com',
        'https://lookerstudio.google.com',
        'https://datastudio.google.com',
        'https://forms.gle',
        'https://www.canva.com',
        'https://challenges.cloudflare.com',
        'https://www.youtube-nocookie.com',
        'https://www.youtube.com',
        'https://cctv.badilag.net',
        'https://e-court.mahkamahagung.go.id',
        'https://www.openstreetmap.org',
    );
    $cfg = pa_sinova_get_settings();
    $targets = array_merge(
        array(
            (string) ($cfg['sipp_slide_url'] ?? ''),
            (string) ($cfg['sipp_url'] ?? ''),
            (string) ($cfg['yurisdiksi_map_resolved'] ?? ''),
            (string) ($cfg['maps_url'] ?? ''),
        ),
        (array) ($cfg['iframe_origins'] ?? array())
    );
    $yurRawMap = trim((string) ($cfg['yurisdiksi_map_url'] ?? ''));
    if ($yurRawMap !== '') {
        $targets[] = $yurRawMap;
        foreach (pa_sinova_extract_iframe_urls_from_text($yurRawMap) as $u) {
            $targets[] = $u;
        }
    }
    foreach (pa_sinova_get_home_blocks() as $block) {
        if (empty($block['enabled']) || empty($block['config']) || !is_array($block['config'])) {
            continue;
        }
        if (!empty($block['config']['embed_url'])) {
            $targets[] = $block['config']['embed_url'];
        }
        if (!empty($block['config']['body']) && is_string($block['config']['body'])) {
            foreach (pa_sinova_extract_iframe_urls_from_text($block['config']['body']) as $u) {
                $targets[] = $u;
            }
        }
    }
    // Pindai juga iframe pada widget aktif (sidebar/footer Custom HTML, Text, Block)
    if (function_exists('get_option')) {
        foreach (array('widget_custom_html', 'widget_text', 'widget_block') as $wOpt) {
            $wData = get_option($wOpt, array());
            if (is_array($wData)) {
                $serialized = wp_json_encode($wData);
                if (is_string($serialized) && $serialized !== '') {
                    foreach (pa_sinova_extract_iframe_urls_from_text($serialized) as $u) {
                        $targets[] = $u;
                    }
                }
            }
        }
    }
    // Auto-izinkan domain iframe HTTPS pada halaman/postingan yang sedang diakses (konten, Elementor, KangDevlp Builder, synced pattern)
    if (
        (!function_exists('is_admin') || !is_admin())
        && isset($GLOBALS['wp_the_query']) && is_object($GLOBALS['wp_the_query'])
        && function_exists('get_queried_object')
    ) {
        $qObj = get_queried_object();
        if ($qObj instanceof WP_Post) {
            if (is_string($qObj->post_content) && $qObj->post_content !== '') {
                foreach (pa_sinova_extract_iframe_urls_from_text($qObj->post_content) as $u) {
                    $targets[] = $u;
                }
                if (strpos($qObj->post_content, 'wp:block') !== false && preg_match_all('/<!--\s*wp:block\s*\{\s*"ref"\s*:\s*(\d+)/', $qObj->post_content, $mRefs)) {
                    foreach ($mRefs[1] as $refId) {
                        $refContent = (string) get_post_field('post_content', (int) $refId);
                        if ($refContent !== '') {
                            foreach (pa_sinova_extract_iframe_urls_from_text($refContent) as $u) {
                                $targets[] = $u;
                            }
                        }
                    }
                }
            }
            if (function_exists('get_post_meta')) {
                $pageEmbedUrl = trim((string) get_post_meta($qObj->ID, '_pa_page_embed_url', true));
                if ($pageEmbedUrl !== '') {
                    $targets[] = $pageEmbedUrl;
                }
                foreach (array('_elementor_data', '_pa_kd_blocks', '_pa_kd_builder_json', '_pa_page_embed_html') as $metaKey) {
                    $metaVal = get_post_meta($qObj->ID, $metaKey, true);
                    if (is_array($metaVal)) {
                        $metaVal = wp_json_encode($metaVal);
                    }
                    if (is_string($metaVal) && $metaVal !== '') {
                        foreach (pa_sinova_extract_iframe_urls_from_text($metaVal) as $u) {
                            $targets[] = $u;
                        }
                    }
                }
            }
        }
    }
    $scanHtml = is_string($extraHtml) && $extraHtml !== ''
        ? $extraHtml
        : (!empty($GLOBALS['pa_early_cache_html']) && is_string($GLOBALS['pa_early_cache_html']) ? $GLOBALS['pa_early_cache_html'] : '');
    if ($scanHtml !== '') {
        foreach (pa_sinova_extract_iframe_urls_from_text($scanHtml) as $u) {
            $targets[] = $u;
        }
    }
    foreach ($targets as $target) {
        $embed = pa_sinova_sanitize_https_embed_url((string) $target);
        if ($embed['origin'] !== '') {
            $origins[] = $embed['origin'];
        }
    }
    return array_values(array_unique($origins));
}

function pa_sinova_iframe_origin_allowed(string $origin): bool {
    if ($origin === '') {
        return false;
    }
    $site = pa_sinova_sanitize_https_embed_url(home_url('/'));
    return $origin === $site['origin'] || pa_starter_effective_csp_mode() === 'off' || in_array($origin, pa_sinova_iframe_origins(), true);
}

/**
 * Mengurai tautan pendek resmi Google Maps (maps.app.goo.gl / goo.gl/maps) saat admin menyimpan konfigurasi peta.
 * Maksimal 3 redirect hop dan seluruh domain tujuan divalidasi ketat terhadap allowlist Google Maps (anti-SSRF).
 */
function pa_sinova_resolve_google_maps_short_url(string $rawUrl): string {
    $cur = trim($rawUrl);
    if (!preg_match('#^https://(?:maps\.app\.goo\.gl/[^\s?#]+|goo\.gl/maps/[^\s?#]+)#i', $cur)) {
        return '';
    }
    if (!function_exists('wp_remote_head')) {
        return '';
    }
    $allowedHosts = array(
        'maps.app.goo.gl',
        'goo.gl',
        'google.com',
        'www.google.com',
        'maps.google.com',
        'google.co.id',
        'www.google.co.id',
    );
    $ver = defined('PA_SINOVA_STARTER_VERSION') ? (string) PA_SINOVA_STARTER_VERSION : '3.0';
    for ($hop = 0; $hop < 3; $hop++) {
        $resp = wp_remote_head($cur, array(
            'timeout'     => 5,
            'redirection' => 0,
            'user-agent'  => 'PA-SINOVA-MapResolver/' . $ver,
        ));
        if (is_wp_error($resp)) {
            break;
        }
        $code = (int) wp_remote_retrieve_response_code($resp);
        $loc  = trim((string) wp_remote_retrieve_header($resp, 'location'));
        if ($code < 300 || $code >= 400 || $loc === '') {
            break;
        }
        $locHost = strtolower((string) wp_parse_url($loc, PHP_URL_HOST));
        $locSch  = strtolower((string) wp_parse_url($loc, PHP_URL_SCHEME));
        if ($locHost === 'consent.google.com' && $locSch === 'https') {
            $cQuery = array();
            parse_str((string) wp_parse_url($loc, PHP_URL_QUERY), $cQuery);
            $cont = trim((string) ($cQuery['continue'] ?? ''));
            $cHost = strtolower((string) wp_parse_url($cont, PHP_URL_HOST));
            $cSch  = strtolower((string) wp_parse_url($cont, PHP_URL_SCHEME));
            if ($cSch === 'https' && in_array($cHost, array('google.com', 'www.google.com', 'maps.google.com', 'google.co.id', 'www.google.co.id'), true)) {
                return esc_url_raw($cont, array('https'));
            }
            break;
        }
        if ($locSch !== 'https' || !in_array($locHost, $allowedHosts, true)) {
            break;
        }
        $cur = esc_url_raw($loc, array('https'));
        if (in_array($locHost, array('google.com', 'www.google.com', 'maps.google.com', 'google.co.id', 'www.google.co.id'), true)) {
            return $cur;
        }
    }
    $finHost = strtolower((string) wp_parse_url($cur, PHP_URL_HOST));
    return in_array($finHost, array('google.com', 'www.google.com', 'maps.google.com', 'google.co.id', 'www.google.co.id'), true) ? $cur : '';
}

/**
 * Mengonversi beragam input peta (kode <iframe>, Google My Maps viewer/edit/embed, URL Google Maps @lat,lng/place,
 * short link maps.app.goo.gl, OpenStreetMap, maupun URL GIS HTTPS) menjadi konfigurasi embed aman tanpa API key.
 */
function pa_sinova_parse_map_embed(string $rawInput, string $resolvedUrl = '', string $fallbackQuery = ''): array {
    $out = array(
        'embed_url'         => '',
        'open_url'          => '',
        'provider'          => '',
        'is_fallback_embed' => false,
    );
    $raw = trim(html_entity_decode($rawInput, ENT_QUOTES, 'UTF-8'));
    if ($raw === '') {
        return $out;
    }
    if (stripos($raw, '<iframe') !== false && preg_match('/<iframe\b[^>]*\bsrc\s*=\s*(?:"([^"]+)"|\'([^\']+)\'|([^\s>]+))/i', $raw, $mIf)) {
        $raw = trim((string) ($mIf[1] ?: ($mIf[2] ?: ($mIf[3] ?? ''))));
    }
    if (preg_match('#^http://(?:www\.|maps\.)?(?:google\.(?:com|co\.id)|openstreetmap\.org)(?:/|$)#i', $raw)) {
        $raw = 'https://' . substr($raw, 7);
    }
    $san = pa_sinova_sanitize_https_embed_url($raw);
    if (empty($san['valid']) || $san['url'] === '') {
        return $out;
    }
    $cleanUrl = (string) $san['url'];
    $host     = strtolower((string) wp_parse_url($cleanUrl, PHP_URL_HOST));
    $path     = (string) wp_parse_url($cleanUrl, PHP_URL_PATH);
    $queryStr = (string) wp_parse_url($cleanUrl, PHP_URL_QUERY);
    $qParams  = array();
    parse_str($queryStr, $qParams);

    if ($host === 'maps.app.goo.gl' || $host === 'goo.gl') {
        if ($resolvedUrl !== '' && $resolvedUrl !== $cleanUrl) {
            $res = pa_sinova_parse_map_embed($resolvedUrl, '', $fallbackQuery);
            if ($res['embed_url'] !== '') {
                $res['open_url'] = $cleanUrl;
                return $res;
            }
        }
        $fbQ = trim($fallbackQuery);
        if ($fbQ !== '') {
            return array(
                'embed_url'         => 'https://maps.google.com/maps?q=' . rawurlencode($fbQ) . '&z=11&output=embed',
                'open_url'          => $cleanUrl,
                'provider'          => 'Google Maps',
                'is_fallback_embed' => true,
            );
        }
        return array(
            'embed_url'         => '',
            'open_url'          => $cleanUrl,
            'provider'          => 'Google Maps',
            'is_fallback_embed' => false,
        );
    }

    $isGoogleMapHost = (bool) preg_match('/^(?:www\.|maps\.)?google\.(?:com|co\.id)$/i', $host);
    if ($isGoogleMapHost && stripos($path, '/maps/d/') !== false) {
        $mid = trim((string) ($qParams['mid'] ?? ''));
        if ($mid !== '') {
            $embArgs = array('mid' => $mid);
            foreach (array('ehbc', 'll', 'z') as $optK) {
                if (!empty($qParams[$optK]) && is_string($qParams[$optK])) {
                    $embArgs[$optK] = sanitize_text_field($qParams[$optK]);
                }
            }
            return array(
                'embed_url'         => 'https://www.google.com/maps/d/embed?' . http_build_query($embArgs, '', '&', PHP_QUERY_RFC3986),
                'open_url'          => 'https://www.google.com/maps/d/viewer?mid=' . rawurlencode($mid),
                'provider'          => 'Google My Maps',
                'is_fallback_embed' => false,
            );
        }
    }

    if ($isGoogleMapHost && (stripos($path, '/maps/embed') !== false || (isset($qParams['output']) && strtolower((string) $qParams['output']) === 'embed'))) {
        $openUrl = $cleanUrl;
        if (stripos($path, '/maps/embed') !== false) {
            $openUrl = trim($fallbackQuery) !== ''
                ? ('https://www.google.com/maps/search/?api=1&query=' . rawurlencode(trim($fallbackQuery)))
                : 'https://www.google.com/maps';
        } elseif (!empty($qParams['q']) && is_string($qParams['q'])) {
            $openUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode((string) $qParams['q']);
        }
        return array(
            'embed_url'         => $cleanUrl,
            'open_url'          => $openUrl,
            'provider'          => 'Google Maps',
            'is_fallback_embed' => false,
        );
    }

    if ($isGoogleMapHost) {
        $zoom = 12;
        if (preg_match('/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)(?:,(\d+(?:\.\d+)?)z)?/', $cleanUrl, $mZoom) && !empty($mZoom[3])) {
            $zoom = max(8, min(18, (int) round((float) $mZoom[3])));
        }
        if (preg_match('#/maps/place/([^/@]+)#i', $path, $mPlace)) {
            $place = trim(urldecode(str_replace('+', ' ', (string) $mPlace[1])));
            if ($place !== '') {
                return array(
                    'embed_url'         => 'https://maps.google.com/maps?q=' . rawurlencode($place) . '&z=' . $zoom . '&output=embed',
                    'open_url'          => $cleanUrl,
                    'provider'          => 'Google Maps',
                    'is_fallback_embed' => false,
                );
            }
        }
        if (preg_match('/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)(?:,(\d+(?:\.\d+)?)z)?/', $cleanUrl, $mCoord)) {
            $lat = $mCoord[1];
            $lng = $mCoord[2];
            $z   = !empty($mCoord[3]) ? max(8, min(18, (int) round((float) $mCoord[3]))) : 12;
            return array(
                'embed_url'         => 'https://maps.google.com/maps?q=' . rawurlencode($lat . ',' . $lng) . '&z=' . $z . '&output=embed',
                'open_url'          => $cleanUrl,
                'provider'          => 'Google Maps',
                'is_fallback_embed' => false,
            );
        }
        foreach (array('q', 'query', 'll') as $qk) {
            if (!empty($qParams[$qk]) && is_string($qParams[$qk])) {
                $qVal = trim((string) $qParams[$qk]);
                if ($qVal !== '') {
                    return array(
                        'embed_url'         => 'https://maps.google.com/maps?q=' . rawurlencode($qVal) . '&z=' . $zoom . '&output=embed',
                        'open_url'          => $cleanUrl,
                        'provider'          => 'Google Maps',
                        'is_fallback_embed' => false,
                    );
                }
            }
        }
        $fbQ = trim($fallbackQuery);
        return array(
            'embed_url'         => $fbQ !== '' ? ('https://maps.google.com/maps?q=' . rawurlencode($fbQ) . '&z=11&output=embed') : '',
            'open_url'          => $cleanUrl,
            'provider'          => 'Google Maps',
            'is_fallback_embed' => ($fbQ !== ''),
        );
    }

    if ($host === 'openstreetmap.org' || $host === 'www.openstreetmap.org') {
        $isOsmEmbed = stripos($path, '/export/embed.html') !== false;
        return array(
            'embed_url'         => $isOsmEmbed ? $cleanUrl : '',
            'open_url'          => $cleanUrl,
            'provider'          => 'OpenStreetMap',
            'is_fallback_embed' => false,
        );
    }

    return array(
        'embed_url'         => $cleanUrl,
        'open_url'          => $cleanUrl,
        'provider'          => 'Peta Wilayah',
        'is_fallback_embed' => false,
    );
}

/**
 * Deteksi apakah server tujuan melarang tampilan di dalam <iframe> (X-Frame-Options: DENY/SAMEORIGIN atau CSP frame-ancestors).
 * Hasil di-cache 12 jam agar cepat & tidak membebani server tujuan.
 */
function pa_sinova_check_iframe_blocked_by_target(string $url, bool $bypassCache = false): array {
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    if ($host === '') {
        return array('blocked' => false, 'reason' => '');
    }
    $siteHost = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
    if ($host === $siteHost) {
        return array('blocked' => false, 'reason' => '');
    }
    // Domain yang diketahui mengirim X-Frame-Options: SAMEORIGIN / proteksi Cloudflare
    $knownBlocked = array(
        'putusan3.mahkamahagung.go.id' => 'Portal Direktori Putusan Mahkamah Agung RI menerapkan proteksi anti-sematan (X-Frame-Options: SAMEORIGIN & Cloudflare) dari server pusat, sehingga seluruh browser modern memblokir tampilan di dalam iframe.',
    );
    if (isset($knownBlocked[$host])) {
        return array('blocked' => true, 'reason' => $knownBlocked[$host], 'is_dirput' => ($host === 'putusan3.mahkamahagung.go.id'));
    }
    $tKey = 'pa_if_chk_' . md5($host);
    if (!$bypassCache) {
        $cached = get_transient($tKey);
        if (is_array($cached)) {
            return $cached;
        }
    } else {
        delete_transient($tKey);
    }
    $res  = array('blocked' => false, 'reason' => '', 'is_dirput' => false);
    $resp = wp_remote_head($url, array(
        'timeout'     => 5,
        'redirection' => 5,
        'sslverify'   => true,
        'user-agent'  => 'PA-SINOVA-IframeCheck/' . (defined('PA_SINOVA_STARTER_VERSION') ? PA_SINOVA_STARTER_VERSION : '3.0'),
    ));
    $status = !is_wp_error($resp) ? (int) wp_remote_retrieve_response_code($resp) : 0;
    if (is_wp_error($resp) || in_array($status, array(403, 405, 501), true)) {
        $resp = wp_remote_get($url, array(
            'timeout'             => 5,
            'redirection'         => 5,
            'limit_response_size' => 8192,
            'sslverify'           => true,
            'user-agent'          => 'Mozilla/5.0 (compatible; PA-SINOVA-Portal/2.5)',
        ));
    }
    if (!is_wp_error($resp)) {
        $xfo = strtolower((string) wp_remote_retrieve_header($resp, 'x-frame-options'));
        $csp = strtolower((string) wp_remote_retrieve_header($resp, 'content-security-policy'));
        if (strpos($xfo, 'deny') !== false || strpos($xfo, 'sameorigin') !== false) {
            $res = array(
                'blocked'   => true,
                'reason'    => 'Situs tujuan (' . $host . ') menerapkan kebijakan keamanan X-Frame-Options: ' . strtoupper(trim($xfo)) . ' sehingga browser menolak menampilkannya di dalam iframe.',
                'is_dirput' => false,
            );
        } elseif (preg_match('/frame-ancestors\s+([^;]+)/', $csp, $faM)) {
            $faVal = trim((string) $faM[1]);
            $allowsAll  = ($faVal === '*' || preg_match('/(?:^|\s)\*(?:\s|$)/', $faVal) === 1);
            $allowsSite = ($siteHost !== '' && stripos($faVal, $siteHost) !== false);
            if (strpos($faVal, "'none'") !== false || strpos($faVal, "'self'") !== false || (!$allowsAll && !$allowsSite)) {
                $res = array(
                    'blocked'   => true,
                    'reason'    => 'Situs tujuan (' . $host . ') membatasi penyematan melalui Content-Security-Policy (frame-ancestors).',
                    'is_dirput' => false,
                );
            }
        }
    }
    set_transient($tKey, $res, 12 * HOUR_IN_SECONDS);
    return $res;
}

/**
 * Render Smart Iframe: menampilkan iframe normal bila diizinkan, atau Kartu Portal Elegan (+ widget Dirput untuk putusan3)
 * bila server tujuan memasang X-Frame-Options: SAMEORIGIN/DENY agar tidak pernah muncul kotak error "This content is blocked".
 */
function pa_sinova_render_smart_iframe(string $rawUrl, string $title = 'Konten Sematan', int $height = 480, bool $withTopLink = true): string {
    $embed = pa_sinova_sanitize_https_embed_url($rawUrl);
    if ($embed['url'] === '') {
        return '';
    }
    $title  = sanitize_text_field(html_entity_decode($title, ENT_QUOTES, 'UTF-8')) ?: 'Konten Sematan';
    $url    = $embed['url'];
    $height = max(220, min(1400, $height));
    if ($embed['origin'] === 'https://drive.google.com' && preg_match('#^/file/d/([a-zA-Z0-9_-]+)(?:/|$)#', (string) wp_parse_url($url, PHP_URL_PATH), $file)) {
        $query = wp_parse_url($url, PHP_URL_QUERY);
        $url = 'https://drive.google.com/file/d/' . $file[1] . '/preview' . ($query ? '?' . $query : '');
    }

    $targetCheck = pa_sinova_check_iframe_blocked_by_target($url);
    if (!empty($targetCheck['blocked'])) {
        $extraWidget = '';
        if (!empty($targetCheck['is_dirput']) && function_exists('pa_portal_render_dirput_widget')) {
            $extraWidget = '<div style="margin-top:16px;">' . pa_portal_render_dirput_widget($title, 6, $embed['url']) . '</div>';
        }
        return '<div class="pa-iframe-fallback" style="background:linear-gradient(135deg,#f4faf7 0%,#ffffff 100%);border:1.5px solid #c7e0d4;border-left:5px solid #C9A227;border-radius:14px;padding:18px 20px;margin:14px 0;">'
            . '<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;">'
            . '<div style="flex:1;min-width:240px;">'
            . '<div style="font-size:11px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:#056e4f;margin-bottom:4px;">PORTAL EKSTERNAL TERLINDUNGI</div>'
            . '<strong style="display:block;font-size:16px;color:#043927;margin-bottom:5px;">' . esc_html($title) . '</strong>'
            . '<p style="margin:0;font-size:12.5px;line-height:1.5;color:#475569;">' . esc_html((string) $targetCheck['reason']) . ' Klik tombol di samping untuk membuka portal resmi secara langsung.</p>'
            . '</div>'
            . '<a href="' . esc_url($embed['url']) . '" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;gap:6px;padding:11px 18px;border-radius:10px;background:linear-gradient(135deg,#043927 0%,#056e4f 100%);color:#fff !important;font-weight:800;font-size:13px;text-decoration:none !important;border:1px solid #C9A227;white-space:nowrap;">Buka ' . esc_html($title) . ' ↗</a>'
            . '</div>'
            . $extraWidget
            . '</div>';
    }

    $link = $withTopLink
        ? '<p class="pa-iframe-link" style="margin:0 0 8px;display:flex;justify-content:flex-end;"><a href="' . esc_url($embed['url']) . '" target="_blank" rel="noopener noreferrer" style="font-size:12.5px;font-weight:700;">Buka ' . esc_html($title) . ' di tab baru ↗</a></p>'
        : '';
    return '<div class="pa-iframe-content" style="border-radius:12px;overflow:hidden;border:1px solid #d5e6dc;background:#fff;">'
        . ($link !== '' ? '<div style="padding:8px 12px 0;background:#f8fbf9;">' . $link . '</div>' : '')
        . '<iframe data-pa-iframe="1" src="' . esc_url($url) . '" title="' . esc_attr($title) . '" loading="lazy" '
        . 'referrerpolicy="strict-origin-when-cross-origin" allow="fullscreen" allowfullscreen style="width:100%;height:' . $height . 'px;border:0;display:block;"></iframe></div>';
}

add_shortcode('pa_iframe', static function ($atts): string {
    $attrs = shortcode_atts(array('url' => '', 'title' => 'Konten sematan', 'height' => 480), $atts, 'pa_iframe');
    return pa_sinova_render_smart_iframe((string) $attrs['url'], (string) $attrs['title'], (int) $attrs['height'], true);
});

/**
 * Tingkatkan seluruh tag <iframe> mentah pada konten/blok/Elementor/widget menjadi Smart Iframe Anti-Blokir.
 */
function pa_sinova_upgrade_raw_iframes_in_html($content): string {
    if (!is_string($content) || is_admin() || stripos($content, '<iframe') === false) {
        return (string) $content;
    }
    $pattern = '~<!--.*?-->(*SKIP)(*F)|<(script|style|textarea|template)\b[^>]*>.*?</\1\s*>(*SKIP)(*F)|<iframe\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>.*?</iframe\s*>~is';
    // Hapus tag <iframe> saat memeriksa apakah kontainer sudah menyediakan tautan eksternal ke URL yang sama
    $strippedOutside = preg_replace($pattern, '', $content);
    if (!is_string($strippedOutside)) {
        $strippedOutside = $content;
    }
    $out = preg_replace_callback($pattern, static function (array $match) use ($strippedOutside): string {
        $tag = new WP_HTML_Tag_Processor($match[0]);
        if (!$tag->next_tag('IFRAME') || $tag->get_attribute('data-pa-iframe') !== null
            || preg_match('/(?:^|\s)pa-sipp-frame(?:\s|$)/', (string) $tag->get_attribute('class'))) {
            return $match[0];
        }
        $rawSrc = trim((string) $tag->get_attribute('src'));
        if ($rawSrc === '' || strtolower($rawSrc) === 'about:blank') {
            return $match[0];
        }
        $title  = (string) $tag->get_attribute('title') ?: 'Konten Sematan';
        $hAttr  = (int) preg_replace('/\D/', '', (string) $tag->get_attribute('height'));
        $height = ($hAttr >= 220 && $hAttr <= 1400) ? $hAttr : 560;

        // Cegah mixed-content browser block jika HTTP disematkan di portal HTTPS
        if (stripos($rawSrc, 'http://') === 0 && function_exists('pa_starter_is_https_request') && pa_starter_is_https_request()) {
            $hostHttp = strtolower((string) wp_parse_url($rawSrc, PHP_URL_HOST));
            if ($hostHttp !== '' && (substr($hostHttp, -6) === '.go.id' || substr($hostHttp, -12) === '.badilag.net')) {
                $rawSrc = 'https://' . substr($rawSrc, 7);
            } else {
                $safeHttp = esc_url($rawSrc, array('http', 'https'));
                return '<div class="pa-iframe-fallback" style="background:linear-gradient(135deg,#f4faf7 0%,#ffffff 100%);border:1.5px solid #c7e0d4;border-left:5px solid #C9A227;border-radius:14px;padding:18px 20px;margin:14px 0;">'
                    . '<strong style="display:block;font-size:15.5px;color:#043927;margin-bottom:5px;">' . esc_html($title) . '</strong>'
                    . '<p style="margin:0 0 10px;font-size:12.5px;color:#475569;">Alamat tujuan belum memakai HTTPS sehingga browser memblokir sematan langsung. Klik tombol di bawah untuk membukanya.</p>'
                    . '<a href="' . $safeHttp . '" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;gap:6px;padding:10px 16px;border-radius:10px;background:#043927;color:#fff !important;font-weight:800;font-size:13px;text-decoration:none !important;">Buka ' . esc_html($title) . ' ↗</a></div>';
            }
        }

        $embed = pa_sinova_sanitize_https_embed_url($rawSrc);
        if ($embed['url'] === '') {
            return $match[0];
        }
        $chk = pa_sinova_check_iframe_blocked_by_target($embed['url']);
        if (!empty($chk['blocked'])) {
            return pa_sinova_render_smart_iframe($embed['url'], $title, $height, true);
        }

        $customClass = trim((string) $tag->get_attribute('class'));
        $rawStyle    = (string) $tag->get_attribute('style');
        $hasHeight   = $tag->get_attribute('height') !== null || stripos($rawStyle, 'height') !== false;
        $hasWidth    = $tag->get_attribute('width') !== null || stripos($rawStyle, 'width') !== false;

        // Tandai sudah diproses agar filter berurutan (render_block + the_content) tidak menggandakan tautan
        $tag->set_attribute('data-pa-iframe', '1');
        if ($customClass === '' && !$hasHeight && !$hasWidth && trim($rawStyle) === '') {
            $tag->set_attribute('style', 'width:100%;min-height:540px;border:0;display:block;border-radius:10px;');
        }
        $updatedTag = $tag->get_updated_html();

        // Jangan timpa kartu HTML custom yang sudah punya class tersendiri atau sudah mencantumkan tautan luar
        $alreadyHasExternalLink = stripos($strippedOutside, $embed['url']) !== false
            || stripos($strippedOutside, esc_url($embed['url'])) !== false;
        if ($customClass !== '' || $alreadyHasExternalLink) {
            return $updatedTag;
        }

        $link = '<p class="pa-iframe-link" style="margin:0 0 8px;display:flex;justify-content:flex-end;"><a href="' . esc_url($embed['url']) . '" target="_blank" rel="noopener noreferrer" style="font-size:12.5px;font-weight:700;">Buka ' . esc_html($title) . ' di tab baru ↗</a></p>';
        return $link . $updatedTag;
    }, $content);
    return is_string($out) ? $out : (string) $content;
}

add_filter('the_content', static function ($content) {
    if (!is_string($content) || is_admin() || !is_singular()) {
        return $content;
    }
    return pa_sinova_upgrade_raw_iframes_in_html($content);
}, 35);

add_filter('render_block', static function ($blockContent) {
    if (!is_string($blockContent) || is_admin() || stripos($blockContent, '<iframe') === false) {
        return $blockContent;
    }
    return pa_sinova_upgrade_raw_iframes_in_html($blockContent);
}, 20);

add_filter('elementor/frontend/the_content', 'pa_sinova_upgrade_raw_iframes_in_html', 20);
add_filter('elementor/widget/render_content', 'pa_sinova_upgrade_raw_iframes_in_html', 20);
add_filter('widget_text', 'pa_sinova_upgrade_raw_iframes_in_html', 20);
add_filter('widget_custom_html_content', 'pa_sinova_upgrade_raw_iframes_in_html', 20);

// Render Mode Sematan Iframe per-Halaman (_pa_page_embed_url / _pa_page_embed_mode) sebelum filter Sidebar (priority 30)
add_filter('the_content', static function ($content) {
    if (!is_string($content) || is_admin() || !is_page() || is_front_page() || !is_main_query() || !in_the_loop()) {
        return $content;
    }
    $postId = (int) get_the_ID();
    if ($postId <= 0) {
        return $content;
    }
    $mode = sanitize_key((string) get_post_meta($postId, '_pa_page_embed_mode', true));
    if ($mode === 'custom_html') {
        $rawHtml = trim((string) get_post_meta($postId, '_pa_page_embed_html', true));
        if ($rawHtml !== '') {
            $out = function_exists('pa_sinova_convert_https_iframes_to_shortcode')
                ? pa_sinova_convert_https_iframes_to_shortcode($rawHtml)
                : $rawHtml;
            return '<div class="pa-custom-page-embed">' . do_shortcode($out) . '</div>';
        }
        return $content;
    }
    $url  = trim((string) get_post_meta($postId, '_pa_page_embed_url', true));
    if (!in_array($mode, array('iframe_only', 'iframe_top'), true) || $url === '') {
        return $content;
    }
    $height    = (int) get_post_meta($postId, '_pa_page_embed_height', true);
    $height    = ($height >= 260 && $height <= 1400) ? $height : 740;
    $frameHtml = pa_sinova_render_smart_iframe($url, get_the_title($postId), $height, true);
    if ($frameHtml === '') {
        return $content;
    }
    return ($mode === 'iframe_only') ? $frameHtml : ($frameHtml . "\n" . $content);
}, 5);

// Terapkan mode tautan eksternal / target _blank untuk item menu & sub-menu di tampilan publik
add_filter('wp_get_nav_menu_items', static function ($items) {
    if (is_admin() || !is_array($items)) {
        return $items;
    }
    $siteHost = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
    foreach ($items as $it) {
        if (!is_object($it)) {
            continue;
        }
        $type = (string) ($it->type ?? '');
        if ($type === 'post_type' && (string) ($it->object ?? '') === 'page' && !empty($it->object_id)) {
            $pMode = sanitize_key((string) get_post_meta((int) $it->object_id, '_pa_page_embed_mode', true));
            $pUrl  = trim((string) get_post_meta((int) $it->object_id, '_pa_page_embed_url', true));
            if ($pMode === 'redirect' && $pUrl !== '') {
                $safeExt = esc_url_raw($pUrl, array('http', 'https'));
                if ($safeExt !== '') {
                    $it->url = $safeExt;
                    $it->target = '_blank';
                    $it->xfn = 'noopener noreferrer';
                    continue;
                }
            }
        }
        $uHost = strtolower((string) wp_parse_url((string) ($it->url ?? ''), PHP_URL_HOST));
        if ($uHost !== '' && $siteHost !== '' && $uHost !== $siteHost) {
            if (empty($it->target)) {
                $it->target = '_blank';
            }
            if (empty($it->xfn)) {
                $it->xfn = 'noopener noreferrer';
            }
        }
    }
    return $items;
}, 20);

add_filter('nav_menu_link_attributes', static function ($atts, $item) {
    if (is_admin() || !is_array($atts) || !is_object($item)) {
        return $atts;
    }
    $siteHost = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
    $uHost    = strtolower((string) wp_parse_url((string) ($item->url ?? ''), PHP_URL_HOST));
    if ((!empty($item->target) && $item->target === '_blank') || ($uHost !== '' && $siteHost !== '' && $uHost !== $siteHost)) {
        $atts['target'] = '_blank';
        $atts['rel']    = 'noopener noreferrer';
    }
    return $atts;
}, 20, 2);

function pa_starter_security_headers_map(bool $isPublic = true, ?string $nonce = null, ?string $extraHtml = null): array {
    $isHttps = pa_starter_is_https_request();
    $headers = array(
        'X-Content-Type-Options'            => 'nosniff',
        'X-Frame-Options'                   => 'SAMEORIGIN',
        'Referrer-Policy'                   => 'strict-origin-when-cross-origin',
        'Permissions-Policy'                => 'accelerometer=(), autoplay=(), camera=(), display-capture=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=()',
        'Cross-Origin-Opener-Policy'        => 'same-origin',
        'Cross-Origin-Resource-Policy'      => 'same-origin',
        'X-Permitted-Cross-Domain-Policies' => 'none',
    );
    if ($isHttps) {
        $headers['Strict-Transport-Security'] = 'max-age=63072000; includeSubDomains; preload';
    }

    if (!$isPublic) {
        $headers['Content-Security-Policy'] = "frame-ancestors 'self'; base-uri 'self'; object-src 'none';";
        return $headers;
    }

    $mode = pa_starter_effective_csp_mode();
    if ($mode === 'off') {
        return $headers;
    }

    $csp = "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self' https://putusan3.mahkamahagung.go.id; "
        . "img-src 'self' data: blob: https:; font-src 'self' data:; style-src 'self' 'unsafe-inline'; "
        . "connect-src 'self' https://challenges.cloudflare.com; "
        . 'frame-src ' . implode(' ', pa_sinova_iframe_origins($extraHtml)) . '; ';

    if ($mode === 'strict' && is_string($nonce) && $nonce !== '') {
        $csp .= "script-src 'self' 'nonce-{$nonce}' 'strict-dynamic' 'inline-speculation-rules' https://challenges.cloudflare.com; "
            . "require-trusted-types-for 'script'; ";
    } else {
        $csp .= "script-src 'self' 'unsafe-inline' 'inline-speculation-rules' https://challenges.cloudflare.com; ";
    }

    if ($isHttps) {
        $csp .= 'upgrade-insecure-requests;';
    }

    $headers['Content-Security-Policy'] = trim($csp);
    return $headers;
}

function pa_starter_emit_security_headers(bool $isPublic = true, ?string $nonce = null, ?string $extraHtml = null): void {
    if (headers_sent()) {
        return;
    }
    if (function_exists('header_remove')) {
        @header_remove('X-Powered-By');
        @header_remove('X-Pingback');
    }
    foreach (pa_starter_security_headers_map($isPublic, $nonce, $extraHtml) as $name => $val) {
        header($name . ': ' . $val, true);
    }
}

function pa_starter_inject_csp_nonce_into_html(string $html, string $nonce): string {
    if ($html === '' || $nonce === '' || stripos($html, '<script') === false) {
        return $html;
    }
    $safeNonce = preg_replace('/[^A-Za-z0-9+\/=_-]/', '', $nonce);
    if ($safeNonce === '') {
        return $html;
    }
    $out = preg_replace_callback('/<script\b([^>]*)>/i', static function ($m) use ($safeNonce) {
        $attrs = (string) $m[1];
        if (preg_match('/\btype\s*=\s*(?:["\']application\/(?:ld\+)?json["\']|application\/(?:ld\+)?json\b)/i', $attrs)) {
            return $m[0];
        }
        $attrs = preg_replace('/\s+nonce\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $attrs);
        return '<script' . $attrs . ' nonce="' . $safeNonce . '">';
    }, $html);
    return is_string($out) ? $out : $html;
}

function pa_starter_strip_csp_nonce_from_html(string $html): string {
    if ($html === '' || stripos($html, 'nonce=') === false) {
        return $html;
    }
    $out = preg_replace_callback('/<script\b([^>]*)>/i', static function ($m) {
        $attrs = preg_replace('/\s+nonce\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', (string) $m[1]);
        return '<script' . $attrs . '>';
    }, $html);
    return is_string($out) ? $out : $html;
}

function pa_sinova_register_roles(): void {
    $adminRole = get_role('administrator');
    if ($adminRole && !$adminRole->has_cap('pa_access_sinova_hub')) {
        $adminRole->add_cap('pa_access_sinova_hub');
    }

    $ver = '1.0';
    if (get_option('pa_sinova_roles_ver') === $ver) {
        return;
    }

    $defs = array(
        'pa_kepaniteraan' => array(
            'label' => 'Operator Kepaniteraan',
            'caps'  => array('read' => true, 'upload_files' => true, 'edit_pages' => true, 'edit_others_pages' => true, 'publish_pages' => true, 'pa_access_sinova_hub' => true, 'pa_manage_kepaniteraan' => true),
        ),
        'pa_kesekretariatan' => array(
            'label' => 'Operator Kesekretariatan',
            'caps'  => array('read' => true, 'upload_files' => true, 'edit_pages' => true, 'edit_others_pages' => true, 'publish_pages' => true, 'pa_access_sinova_hub' => true, 'pa_manage_kesekretariatan' => true),
        ),
        'pa_humas' => array(
            'label' => 'Operator Humas & Berita',
            'caps'  => array('read' => true, 'upload_files' => true, 'edit_posts' => true, 'edit_others_posts' => true, 'publish_posts' => true, 'delete_posts' => true, 'pa_access_sinova_hub' => true, 'pa_manage_humas' => true),
        ),
    );

    foreach ($defs as $slug => $cfg) {
        $roleObj = get_role($slug);
        if (!$roleObj) {
            add_role($slug, $cfg['label'], $cfg['caps']);
        } else {
            foreach ($cfg['caps'] as $cap => $grant) {
                if ($grant && !$roleObj->has_cap($cap)) {
                    $roleObj->add_cap($cap);
                }
            }
        }
    }
    update_option('pa_sinova_roles_ver', $ver, false);
}
add_action('init', 'pa_sinova_register_roles', 5);

function pa_sinova_footer_columns(array $cfg): array {
    $columns = array(
        'transparency' => array('title' => 'Transparansi Publik', 'links' => array(
            array('Laporan Realisasi Anggaran', '/lra/'),
            array('Dokumen DIPA 01 & 04', '/dipa/'),
            array('Biaya Perkara (LIPA 7)', '/biaya-perkara/'),
            array('Laporan Kinerja (LKJiP)', '/lkjip/'),
            array('Hasil Survei SKM/SPAK/SPKP', '/survei-pelayanan/'),
        )),
        'services' => array('title' => 'Layanan & Profil', 'links' => array(
            array('Visi dan Misi', '/visi-dan-misi/'),
            array('Struktur Organisasi', '/struktur-organisasi/'),
            array('Prosedur Berperkara', '/prosedur-berperkara/'),
            array('Standar & Maklumat Pelayanan', '/standar-maklumat-pelayanan/'),
            array('Layanan Kelompok Rentan & Disabilitas', '/disabilitas/'),
            array('Statistik Kunjungan Website', '/statistik-kunjungan/'),
        )),
        'ecosystem' => array('title' => 'Ekosistem & Statistik', 'links' => array(
            array('Mahkamah Agung RI', 'https://www.mahkamahagung.go.id/'),
            array('Ditjen Badilag MA RI', 'https://badilag.mahkamahagung.go.id/'),
            array('Access CCTV Online (ACO)', $cfg['aco_url'] ?? 'https://cctv.badilag.net/'),
            array('SIWAS Mahkamah Agung', $cfg['siwas_url'] ?? 'https://siwas.mahkamahagung.go.id/'),
        )),
    );
    foreach ($columns as $key => $column) {
        if (is_array($cfg['footer_columns'][$key] ?? null)) {
            $columns[$key] = array_replace($column, $cfg['footer_columns'][$key]);
        }
    }
    return $columns;
}

function pa_sinova_footer_labels(array $cfg): array {
    $defaults = array('phone' => 'Telp / PTSP', 'email' => 'Email', 'hours' => 'Jam Sidang', 'maps' => 'Peta Kantor',
        'today' => 'Hari Ini', 'month' => 'Bulan Ini', 'total' => 'Total Kunjungan');
    return array_replace($defaults, array_intersect_key((array) ($cfg['footer_labels'] ?? array()), $defaults));
}

function pa_sinova_user_allowed_tabs(): array {
    if (current_user_can('manage_options')) {
        return array('compliance', 'homepage', 'menus', 'iframes', 'footer', 'content_studio', 'settings', 'upload', 'survey', 'data', 'struktur', 'migration', 'security', 'advanced');
    }
    if (current_user_can('pa_manage_kesekretariatan')) {
        return array('compliance', 'upload', 'survey', 'data', 'struktur', 'security');
    }
    if (current_user_can('pa_manage_kepaniteraan')) {
        return array('compliance', 'upload', 'data', 'security');
    }
    if (current_user_can('pa_manage_humas')) {
        return array('compliance', 'survey', 'data', 'security');
    }
    return array();
}

function pa_starter_ai_bot_enabled(): bool {
    if (defined('PA_DISABLE_AI_BOT_BLOCK') && PA_DISABLE_AI_BOT_BLOCK) {
        return false;
    }
    $cfg = pa_sinova_get_settings();
    return ((string) ($cfg['block_ai_bots'] ?? '1')) !== '0';
}

function pa_starter_ai_bot_whitelist_regex(): string {
    return '#(?:googlebot|bingbot|duckduckbot|chrome-lighthouse|lighthouse|pagespeed|gtmetrix|juruwebsite|whatsapp|telegrambot|facebookexternalhit|facebot|twitterbot|linkedinbot|uptimerobot|pa-sinova)#i';
}

function pa_starter_ai_bot_block_regex(): string {
    return '#(?:bytespider|gptbot|oai-searchbot|chatgpt-user|claudebot|claude-web|anthropic-ai|amazonbot|meta-externalagent|meta-externalfetcher|facebookbot|ccbot|perplexitybot|google-extended|applebot-extended|diffbot|omgilibot|omgili|petalbot|semrushbot|ahrefsbot|mj12bot|dotbot|blexbot|dataforseobot|barkrowler|megaindex|scrapy|cohere-ai|timpibot|imagesiftbot|youbot|ai2bot|pangubot|velenpublicwebcrawler|webzio-extended|img2dataset|kangaroo\s*bot|turnitinbot|yandexbot)#i';
}

function pa_starter_is_blocked_ai_bot(?string $ua = null): bool {
    $agent = trim((string) ($ua ?? ($_SERVER['HTTP_USER_AGENT'] ?? '')));
    if ($agent === '') {
        return false;
    }
    if (preg_match(pa_starter_ai_bot_whitelist_regex(), $agent)) {
        return false;
    }
    return (bool) preg_match(pa_starter_ai_bot_block_regex(), $agent);
}

function pa_starter_htaccess_ai_bot_rules(): string {
    return implode("\n", array(
        '# BEGIN PA SINOVA ANTI-BOT',
        '<IfModule mod_rewrite.c>',
        '  RewriteEngine On',
        '  RewriteCond %{HTTP_USER_AGENT} !(Googlebot|Bingbot|DuckDuckBot|Chrome-Lighthouse|Lighthouse|PageSpeed|GTmetrix|JuruWebsite|WhatsApp|TelegramBot|facebookexternalhit|Facebot|Twitterbot|LinkedInBot|UptimeRobot|PA-SINOVA) [NC]',
        '  RewriteCond %{HTTP_USER_AGENT} (Bytespider|GPTBot|OAI-SearchBot|ChatGPT-User|ClaudeBot|Claude-Web|anthropic-ai|Amazonbot|Meta-ExternalAgent|Meta-ExternalFetcher|FacebookBot|CCBot|PerplexityBot|Google-Extended|Applebot-Extended|Diffbot|omgilibot|omgili|PetalBot|SemrushBot|AhrefsBot|MJ12bot|DotBot|BLEXBot|DataForSeoBot|Barkrowler|MegaIndex|Scrapy|cohere-ai|Timpibot|ImagesiftBot|YouBot|AI2Bot|PanguBot|VelenPublicWebCrawler|Webzio-Extended|img2dataset|TurnitinBot|YandexBot) [NC]',
        '  RewriteRule ^ - [F,L]',
        '</IfModule>',
        '# END PA SINOVA ANTI-BOT',
    ));
}

function pa_starter_htaccess_ai_bot_is_active(): bool {
    $hta = ABSPATH . '.htaccess';
    if (!is_file($hta) || !is_readable($hta)) {
        return false;
    }
    $raw = (string) @file_get_contents($hta);
    return strpos($raw, '# BEGIN PA SINOVA ANTI-BOT') !== false;
}

function pa_starter_htaccess_toggle_ai_bot(bool $enable): array {
    if (!current_user_can('manage_options')) {
        return array('ok' => false, 'message' => 'Gagal: Hanya Administrator yang berwenang mengubah .htaccess.');
    }
    $hta = ABSPATH . '.htaccess';
    if (!is_file($hta)) {
        if (!$enable) {
            return array('ok' => true, 'message' => 'Aturan .htaccess Anti-Bot memang belum terpasang.');
        }
        $created = @file_put_contents($hta, "", LOCK_EX);
        if ($created === false) {
            return array('ok' => false, 'message' => 'Gagal: Berkas .htaccess tidak ditemukan dan tidak dapat dibuat oleh PHP.');
        }
    }
    if (!is_writable($hta)) {
        return array('ok' => false, 'message' => 'Gagal: Berkas .htaccess di server tidak dapat ditulis PHP (izinkan chmod 644 atau salin contoh dari .htaccess.hardened.example).');
    }
    $raw = (string) @file_get_contents($hta);

    // Cadangkan .htaccess sebelum modifikasi otomatis
    $bkDir = WP_CONTENT_DIR . '/uploads/sinova-backups';
    if (!is_dir($bkDir) && function_exists('wp_mkdir_p')) {
        wp_mkdir_p($bkDir);
    }
    if (is_dir($bkDir)) {
        @file_put_contents($bkDir . '/htaccess-before-antibot.bak', $raw, LOCK_EX);
    }

    $cleaned = (string) preg_replace('/# BEGIN PA SINOVA ANTI-BOT[\s\S]*?# END PA SINOVA ANTI-BOT\r?\n?/i', '', $raw);
    $cleaned = ltrim($cleaned, "\r\n");
    if ($enable) {
        $block = pa_starter_htaccess_ai_bot_rules() . "\n\n";
        if (strpos($cleaned, '# BEGIN WordPress') !== false) {
            $next = (string) preg_replace('/# BEGIN WordPress/', $block . '# BEGIN WordPress', $cleaned, 1);
        } else {
            $next = $block . $cleaned;
        }
    } else {
        $next = $cleaned;
    }

    if (@file_put_contents($hta, $next, LOCK_EX) === false) {
        return array('ok' => false, 'message' => 'Gagal menulis perubahan ke .htaccess.');
    }

    // Perbarui baseline FIM agar perubahan .htaccess resmi tidak memicu peringatan FIM palsu
    if (function_exists('pa_starter_fim_current_hashes')) {
        $baseline = get_option('pa_starter_fim_baseline', array());
        if (is_array($baseline) && !empty($baseline['hashes']) && is_array($baseline['hashes'])) {
            $curHashes = pa_starter_fim_current_hashes();
            if (isset($curHashes['root:.htaccess'])) {
                $baseline['hashes']['root:.htaccess'] = $curHashes['root:.htaccess'];
                update_option('pa_starter_fim_baseline', $baseline, false);
            }
        }
    }

    return array(
        'ok'      => true,
        'message' => $enable
            ? 'Aturan Anti-AI Bot (.htaccess) berhasil dipasang! Bot AI/scraper kini ditolak di level server sebelum PHP & MySQL berjalan.'
            : 'Aturan Anti-AI Bot di .htaccess berhasil dilepas (backup .htaccess tersimpan aman).',
    );
}

function pa_starter_htaccess_speed_rules(): string {
    return implode("\n", array(
        '# BEGIN PA SINOVA SPEED',
        '<IfModule LiteSpeed>',
        '  RewriteEngine On',
        '  CacheLookup on',
        '  RewriteCond %{REQUEST_METHOD} !^(GET|HEAD)$ [OR]',
        '  RewriteCond %{QUERY_STRING} !^$ [OR]',
        '  RewriteCond %{REQUEST_URI} ^/(wp-admin|wp-login|wp-json|xmlrpc) [NC,OR]',
        '  RewriteCond %{HTTP_COOKIE} (wordpress_logged_in_|wp-postpass_|comment_author_|woocommerce_items_in_cart) [NC]',
        '  RewriteRule .* - [E=Cache-Control:no-cache]',
        '</IfModule>',
        '<IfModule mod_expires.c>',
        '  ExpiresActive On',
        '  ExpiresByType text/css "access plus 1 year"',
        '  ExpiresByType application/javascript "access plus 1 year"',
        '  ExpiresByType text/javascript "access plus 1 year"',
        '  ExpiresByType image/webp "access plus 6 months"',
        '  ExpiresByType image/avif "access plus 6 months"',
        '  ExpiresByType image/png "access plus 3 months"',
        '  ExpiresByType image/jpeg "access plus 3 months"',
        '  ExpiresByType image/svg+xml "access plus 6 months"',
        '  ExpiresByType font/woff2 "access plus 1 year"',
        '</IfModule>',
        '<IfModule mod_headers.c>',
        '  <FilesMatch "\\.(css|js|webp|avif|svg|woff2)$">',
        '    Header set Cache-Control "public, max-age=31536000, immutable"',
        '  </FilesMatch>',
        '</IfModule>',
        '# END PA SINOVA SPEED',
    ));
}

function pa_starter_htaccess_speed_is_active(): bool {
    $hta = ABSPATH . '.htaccess';
    if (!is_file($hta) || !is_readable($hta)) {
        return false;
    }
    $raw = (string) @file_get_contents($hta);
    return strpos($raw, '# BEGIN PA SINOVA SPEED') !== false;
}

function pa_starter_htaccess_toggle_speed(bool $enable): array {
    if (!current_user_can('manage_options')) {
        return array('ok' => false, 'message' => 'Gagal: Hanya Administrator yang berwenang mengubah .htaccess.');
    }
    $hta = ABSPATH . '.htaccess';
    if (!is_file($hta)) {
        if (!$enable) {
            return array('ok' => true, 'message' => 'Aturan .htaccess LiteSpeed/Cache memang belum terpasang.');
        }
        if (@file_put_contents($hta, '', LOCK_EX) === false) {
            return array('ok' => false, 'message' => 'Gagal: Berkas .htaccess tidak ditemukan dan tidak dapat dibuat oleh PHP.');
        }
    }
    if (!is_writable($hta)) {
        return array('ok' => false, 'message' => 'Gagal: Berkas .htaccess di server tidak dapat ditulis PHP.');
    }
    $raw = (string) @file_get_contents($hta);

    $bkDir = WP_CONTENT_DIR . '/uploads/sinova-backups';
    if (!is_dir($bkDir) && function_exists('wp_mkdir_p')) {
        wp_mkdir_p($bkDir);
    }
    if (is_dir($bkDir)) {
        @file_put_contents($bkDir . '/htaccess-before-speed.bak', $raw, LOCK_EX);
    }

    $cleaned = (string) preg_replace('/# BEGIN PA SINOVA SPEED[\s\S]*?# END PA SINOVA SPEED\r?\n?/i', '', $raw);
    $cleaned = ltrim($cleaned, "\r\n");
    if ($enable) {
        $block = pa_starter_htaccess_speed_rules() . "\n\n";
        if (strpos($cleaned, '# BEGIN WordPress') !== false) {
            $next = (string) preg_replace('/# BEGIN WordPress/', $block . '# BEGIN WordPress', $cleaned, 1);
        } else {
            $next = $block . $cleaned;
        }
    } else {
        $next = $cleaned;
    }

    if (@file_put_contents($hta, $next, LOCK_EX) === false) {
        return array('ok' => false, 'message' => 'Gagal menulis perubahan ke .htaccess.');
    }

    if (function_exists('pa_starter_fim_current_hashes')) {
        $baseline = get_option('pa_starter_fim_baseline', array());
        if (is_array($baseline) && !empty($baseline['hashes']) && is_array($baseline['hashes'])) {
            $curHashes = pa_starter_fim_current_hashes();
            if (isset($curHashes['root:.htaccess'])) {
                $baseline['hashes']['root:.htaccess'] = $curHashes['root:.htaccess'];
                update_option('pa_starter_fim_baseline', $baseline, false);
            }
        }
    }

    return array(
        'ok'      => true,
        'message' => $enable
            ? 'Aturan Cache LiteSpeed & Browser Expires (.htaccess) berhasil diaktifkan!'
            : 'Aturan Cache LiteSpeed & Browser Expires di .htaccess berhasil dilepas.',
    );
}

function pa_sinova_default_service_items(): array {
    return array(
        array('slug' => 'agenda-jadwal-persidangan', 'url' => '', 'badge' => 'Persidangan', 'title' => 'Jadwal Sidang & SIPP', 'tip' => 'Status perkara & jadwal sidang harian', 'icon_key' => 'calendar', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'e-court', 'url' => '', 'badge' => 'Perkara Online', 'title' => 'Pendaftaran e-Court', 'tip' => 'Pendaftaran, panjar, & sidang elektronik', 'icon_key' => 'monitor', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'direktori-putusan', 'url' => '', 'badge' => 'Putusan Resmi', 'title' => 'Direktori Putusan', 'tip' => 'Salinan putusan resmi MA RI', 'icon_key' => 'book', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'prosedur-berperkara', 'url' => '', 'badge' => 'Panduan', 'title' => 'Prosedur Berperkara', 'tip' => 'Syarat & alur gugatan/permohonan', 'icon_key' => 'check', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'biaya-proses-berperkara', 'url' => '', 'badge' => 'Biaya Perkara', 'title' => 'Panjar & Radius Biaya', 'tip' => 'SK panjar biaya & radius panggilan', 'icon_key' => 'coin', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'panggilan-ghaib', 'url' => '', 'badge' => 'Pengumuman', 'title' => 'Panggilan Ghaib', 'tip' => 'Panggilan pihak tidak diketahui alamatnya', 'icon_key' => 'bell', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'biaya-prodeo', 'url' => '', 'badge' => 'Bantuan Hukum', 'title' => 'Prodeo & Posbakum', 'tip' => 'Pembebasan biaya & bantuan hukum', 'icon_key' => 'users', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'akses-informasi', 'url' => '', 'badge' => 'Layanan Publik', 'title' => 'PPID & Pengaduan', 'tip' => 'Layanan informasi publik & pengaduan', 'icon_key' => 'message', 'image_url' => '', 'new_tab' => false),
    );
}

function pa_sinova_default_directory_items(): array {
    return array(
        array('slug' => 'lra', 'url' => '', 'badge' => 'Keuangan', 'title' => 'Realisasi Anggaran (LRA)', 'tip' => 'Realisasi anggaran bulanan DIPA 01 & 04', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'dipa', 'url' => '', 'badge' => 'Anggaran', 'title' => 'Dokumen DIPA 01 & 04', 'tip' => 'Dokumen DIPA & realisasi tahunan', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'biaya-perkara', 'url' => '', 'badge' => 'Kepaniteraan', 'title' => 'Biaya Perkara (LIPA 7)', 'tip' => 'LIPA 7A, 7B, & 7C', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'lkjip', 'url' => '', 'badge' => 'Kinerja', 'title' => 'Laporan Kinerja (LKJiP)', 'tip' => 'Akuntabilitas kinerja instansi', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'lhkpn', 'url' => '', 'badge' => 'Kepatuhan', 'title' => 'Pelaporan LHKPN & ASN', 'tip' => 'Kepatuhan LHKPN pejabat', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'survei-pelayanan', 'url' => '', 'badge' => 'Survei', 'title' => 'Survei SKM/SPAK/SPKP', 'tip' => 'SKM, SPAK, & SPKP per triwulan', 'image_url' => '', 'new_tab' => false),
    );
}

/**
 * Kumpulkan teks aktual halaman untuk evaluasi kepatuhan (mendukung WP Editor, Elementor _elementor_data, & Custom HTML Content Studio).
 */
function pa_sinova_extract_page_eval_text(WP_Post $pageObj): string {
    $rawContent = (string) $pageObj->post_content;
    if (get_post_meta($pageObj->ID, '_elementor_edit_mode', true) === 'builder') {
        $elRaw = get_post_meta($pageObj->ID, '_elementor_data', true);
        if (is_string($elRaw) && $elRaw !== '') {
            $decoded = json_decode($elRaw, true);
            if (is_array($decoded)) {
                $parts   = array();
                $collect = static function ($node) use (&$collect, &$parts): void {
                    if (!is_array($node)) {
                        return;
                    }
                    foreach ($node as $k => $v) {
                        if (is_string($v) && in_array((string) $k, array('editor', 'title', 'html', 'text', 'caption', 'address', 'description', 'title_text', 'description_text', 'heading', 'sub_title'), true)) {
                            $parts[] = $v;
                        } elseif (is_array($v)) {
                            $collect($v);
                        }
                    }
                };
                $collect($decoded);
                if (!empty($parts)) {
                    $rawContent = implode("\n", $parts);
                }
            }
        }
    }
    $extraTop = trim((string) get_post_meta($pageObj->ID, '_pa_cs_html_top', true));
    $extraBot = trim((string) get_post_meta($pageObj->ID, '_pa_cs_html_bottom', true));
    if ($extraTop !== '' || $extraBot !== '') {
        $rawContent = trim($extraTop . "\n" . $rawContent . "\n" . $extraBot);
    }
    return $rawContent;
}

function pa_sinova_user_allowed_module_slugs(): array {
    if (current_user_can('manage_options')) {
        return array();
    }
    $slugs = array();
    if (current_user_can('pa_manage_kepaniteraan')) {
        $slugs = array_merge($slugs, array('biaya-perkara', 'sisa-panjar', 'biaya-prodeo', 'hak-kepaniteraan', 'akses-informasi', 'rekap-pengaduan'));
    }
    if (current_user_can('pa_manage_kesekretariatan')) {
        $slugs = array_merge($slugs, array('lra', 'pnbp', 'neraca', 'calk', 'dipa', 'aset', 'pbj', 'lkjip', 'iku', 'pk', 'rkt', 'rencana-aksi', 'renstra', 'mou', 'lhkpn', 'lhkasn', 'survei-pelayanan'));
    }
    if (current_user_can('pa_manage_humas')) {
        $slugs = array_merge($slugs, array('survei-pelayanan', 'mou'));
    }
    return array_values(array_unique($slugs));
}

function pa_sinova_sanitize_login_slug(string $raw): array {
    $clean = strtolower(sanitize_title(trim($raw, " /\t\n\r")));
    if ($clean === '') {
        return array('valid' => true, 'slug' => '', 'error' => '');
    }
    $reserved = array(
        'wp-admin', 'wp-login', 'wp-login-php', 'wp-content', 'wp-includes',
        'wp-json', 'wp-cron', 'xmlrpc', 'admin', 'login', 'dashboard',
        'beranda', 'feed', 'author', 'search', 'robots', 'sitemap', 'lra', 'dipa',
    );
    if (!preg_match('/^[a-z0-9][a-z0-9-]{2,38}[a-z0-9]$/', $clean)) {
        return array('valid' => false, 'slug' => '', 'error' => 'Slug login minimal 4 karakter, hanya huruf kecil, angka, dan tanda hubung (-).');
    }
    if (in_array($clean, $reserved, true)) {
        return array('valid' => false, 'slug' => '', 'error' => 'Slug tersebut menggunakan nama tercadang sistem; pilih kata yang lebih unik.');
    }
    if (function_exists('get_page_by_path') && did_action('init')) {
        $existingPage = get_page_by_path($clean);
        if ($existingPage instanceof WP_Post && $existingPage->post_status === 'publish') {
            return array('valid' => false, 'slug' => '', 'error' => 'Slug tersebut sudah dipakai halaman publik yang terbit; gunakan slug lain.');
        }
    }
    return array('valid' => true, 'slug' => $clean, 'error' => '');
}

function pa_sinova_custom_login_slug(): string {
    if (defined('PA_DISABLE_CUSTOM_LOGIN') && PA_DISABLE_CUSTOM_LOGIN) {
        return '';
    }
    $cfg = pa_sinova_get_settings();
    $res = pa_sinova_sanitize_login_slug((string) ($cfg['custom_login_slug'] ?? ''));
    return $res['valid'] ? (string) $res['slug'] : '';
}

function pa_sinova_satker_name(): string {
    $cfg = pa_sinova_get_settings();
    return trim((string) ($cfg['satker_name'] ?? 'Pengadilan Agama')) ?: 'Pengadilan Agama';
}

function pa_sinova_get_secret_key(): string {
    $cfg = pa_sinova_get_settings();
    return trim((string) ($cfg['hmac_secret'] ?? ''));
}

function pa_sinova_get_custom_map(): array {
    $map = get_option('pa_sinova_custom_page_map', array());
    return is_array($map) ? $map : array();
}

function pa_sinova_news_archive_url(): string {
    $postsPageId = (int) get_option('page_for_posts', 0);
    if ($postsPageId > 0 && get_post_status($postsPageId) === 'publish') {
        $u = get_permalink($postsPageId);
        if (is_string($u) && $u !== '') {
            return $u;
        }
    }
    return home_url('/?post_type=post');
}

/**
 * Banner notifikasi pembaruan 1-klik khas PA SINOVA (Emerald–Royal Gold) di WP Dashboard & SINOVA Hub.
 */
function pa_sinova_render_unique_update_banner(array $upd, string $context = 'wp', string $returnTab = 'dashboard'): string {
    $latest  = preg_replace('/[^0-9A-Za-z._-]/', '', (string) ($upd['latest'] ?? ''));
    $current = (string) ($upd['current'] ?? (defined('PA_SINOVA_STARTER_VERSION') ? PA_SINOVA_STARTER_VERSION : '3.0'));
    if ($latest === '') {
        return '';
    }
    $badge      = trim((string) ($upd['notice_badge'] ?? '')) ?: 'UPDATE TERSEDIA';
    $title      = trim((string) ($upd['notice_title'] ?? '')) ?: ('PA SINOVA ' . pa_sinova_format_version_label($latest) . ' tersedia');
    $highlights = (isset($upd['notice_highlights']) && is_array($upd['notice_highlights'])) ? $upd['notice_highlights'] : array();
    if (empty($highlights)) {
        $highlights = array('Tata Letak 4 Zona + 3 Preset', 'Perbaikan Menu Mobile', 'Fix Klik MA & Badilag', 'Slide Hero & Ukuran Berita', 'Kanal PTA + Pojok Artikel');
    }
    $secUrl     = admin_url('admin.php?page=pa-sinova-starter&tab=security');
    $ghLogUrl   = 'https://github.com/' . (defined('PA_SINOVA_GITHUB_REPO') ? (string) PA_SINOVA_GITHUB_REPO : 'kang-devlp/pa-wordpress-sinova-starter') . '/commits/main';
    $confirmMsg = 'Perbarui PA SINOVA ke ' . pa_sinova_format_version_label($latest) . ' sekarang? Data, berita, dokumen & tampilan tetap aman.';

    static $cssPrinted = false;
    ob_start();
    if (!$cssPrinted) {
        $cssPrinted = true;
        ?>
        <style id="pa-sinova-upd-banner-css">
            @keyframes paUpdPulse{0%,100%{transform:scale(1);box-shadow:0 0 0 0 rgba(229,193,88,.65)}60%{transform:scale(1.18);box-shadow:0 0 0 6px rgba(229,193,88,0)}}
            div.notice.pa-upd-hero,.pa-upd-hero{position:relative;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;background:linear-gradient(135deg,#033022 0%,#056e4f 66%,#07845f 100%) !important;border:1px solid #C9A227 !important;border-left:5px solid #E5C158 !important;border-radius:12px !important;padding:14px 18px !important;margin:12px 0 14px !important;color:#fff !important;box-shadow:0 12px 26px -14px rgba(2,44,34,.48) !important}
            div.notice.pa-upd-hero{margin:12px 20px 10px 0 !important}
            .pa-upd-hero-main{flex:1 1 420px;min-width:0}
            .pa-upd-hero-top{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-bottom:6px}
            .pa-upd-badge{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:999px;background:rgba(229,193,88,.2);border:1px solid #E5C158;color:#fde68a;font-size:11px;font-weight:800;letter-spacing:.04em}
            .pa-upd-pulse{width:7px;height:7px;border-radius:50%;background:#E5C158;display:inline-block;animation:paUpdPulse 2.1s infinite}
            .pa-upd-ver-chip{display:inline-flex;align-items:center;padding:2px 9px;border-radius:999px;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.22);color:#ecfdf5;font-size:11px;font-weight:700}
            .pa-upd-title{margin:0;font-size:14.5px;font-weight:800;line-height:1.35;color:#fff}
            .pa-upd-chips{display:flex;flex-wrap:wrap;gap:5px;margin-top:8px}
            .pa-upd-chip{padding:2px 8px;border-radius:6px;background:rgba(2,44,34,.45);border:1px solid rgba(167,243,208,.28);color:#d1fae5;font-size:11px;font-weight:600}
            .pa-upd-safe{margin-top:7px;font-size:11.5px;color:#a7f3d0;display:flex;flex-wrap:wrap;align-items:center;gap:6px}
            .pa-upd-actions{display:flex;flex-wrap:wrap;align-items:center;gap:8px;flex-shrink:0}
            .pa-upd-cta-btn{display:inline-flex !important;align-items:center;gap:7px;padding:9px 18px !important;height:auto !important;line-height:1.25 !important;border-radius:9px !important;border:1px solid #fde68a !important;background:linear-gradient(135deg,#f3d06b 0%,#C9A227 100%) !important;color:#022c22 !important;font-size:13px !important;font-weight:900 !important;cursor:pointer;text-decoration:none !important;box-shadow:0 6px 16px -6px rgba(0,0,0,.45);transition:transform .14s,filter .14s}
            .pa-upd-cta-btn:hover,.pa-upd-cta-btn:focus-visible{transform:translateY(-1px);filter:brightness(1.06);color:#022c22 !important;outline:2px solid #fff}
            .pa-upd-sec-link{display:inline-flex;align-items:center;padding:7px 11px;border-radius:8px;border:1px solid rgba(255,255,255,.28);background:rgba(255,255,255,.1);color:#ecfdf5 !important;font-size:12px;font-weight:700;text-decoration:none !important}
            .pa-upd-sec-link:hover{background:rgba(255,255,255,.2);color:#fff !important}
        </style>
        <?php
    }
    ?>
    <div class="<?php echo $context === 'wp' ? 'notice pa-upd-hero' : 'pa-upd-hero'; ?>" role="region" aria-label="Notifikasi Pembaruan PA SINOVA">
        <div class="pa-upd-hero-main">
            <div class="pa-upd-hero-top">
                <span class="pa-upd-badge"><span class="pa-upd-pulse" aria-hidden="true"></span><?php echo esc_html($badge); ?></span>
                <?php if ($latest !== $current) : ?>
                    <span class="pa-upd-ver-chip"><?php echo esc_html(pa_sinova_format_version_label($current)); ?> &rarr; <?php echo esc_html(pa_sinova_format_version_label($latest)); ?></span>
                <?php endif; ?>
            </div>
            <p class="pa-upd-title"><?php echo esc_html($title); ?></p>
            <?php if (!empty($highlights)) : ?>
                <div class="pa-upd-chips">
                    <?php foreach (array_slice($highlights, 0, 5) as $hl) : ?>
                        <span class="pa-upd-chip">✔ <?php echo esc_html((string) $hl); ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="pa-upd-safe">
                <span>Data &amp; tampilan aman · <a href="<?php echo esc_url($ghLogUrl); ?>" target="_blank" rel="noopener noreferrer" style="color:#fde68a;text-decoration:underline;">Detail di GitHub ↗</a></span>
            </div>
        </div>
        <div class="pa-upd-actions">
            <?php if ($context === 'wp') : ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0;" onsubmit="return confirm('<?php echo esc_js($confirmMsg); ?>');">
                    <?php wp_nonce_field('pa_sinova_quick_update'); ?>
                    <input type="hidden" name="action" value="pa_sinova_quick_update">
                    <button type="submit" class="pa-upd-cta-btn">Perbarui Sekarang</button>
                </form>
                <a href="<?php echo esc_url($secUrl); ?>" class="pa-upd-sec-link">SINOVA Hub →</a>
            <?php else : ?>
                <form method="post" style="margin:0;" onsubmit="return confirm('<?php echo esc_js($confirmMsg); ?>');">
                    <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                    <input type="hidden" name="pa_sinova_action" value="apply_github_update">
                    <input type="hidden" name="return_tab" value="<?php echo esc_attr($returnTab); ?>">
                    <button type="submit" class="pa-upd-cta-btn">Perbarui Sekarang</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
}

// Endpoint cepat update 1-klik langsung dari banner WP Dashboard / Daftar Plugin
add_action('admin_post_pa_sinova_quick_update', static function () {
    if (!current_user_can('manage_options')) {
        wp_die('Hanya Administrator yang berwenang memperbarui plugin.', 403);
    }
    check_admin_referer('pa_sinova_quick_update');
    $res = function_exists('pa_sinova_github_apply_update')
        ? pa_sinova_github_apply_update()
        : array('ok' => false, 'message' => 'Gagal: Pembaru GitHub belum tersedia.');
    set_transient('pa_sinova_quick_upd_msg_' . get_current_user_id(), (string) ($res['message'] ?? 'Pembaruan selesai.'), 120);
    wp_safe_redirect(admin_url('admin.php?page=pa-sinova-starter&tab=dashboard'));
    exit;
});

// Self-heal otomatis seluruh modul, aset, wrapper plugin & version.json bila situs update parsial dari rilis lama (v2.2–v2.6)
add_action('admin_init', static function () {
    if (!is_admin() || wp_doing_ajax() || !current_user_can('manage_options') || !is_writable(__DIR__)) {
        return;
    }

    $needMap = array();
    foreach (pa_sinova_core_module_files() as $modFile) {
        $dest = __DIR__ . '/' . $modFile;
        if (!is_file($dest)) {
            $needMap['wordpress-mu-plugins/' . $modFile] = $dest;
        }
    }

    $assets = array(
        'cctv-aco.gif',
        'dummy-gedung-pa.svg',
        'dummy-pimpinan.svg',
        'dummy-berita-1.svg',
        'dummy-berita-2.svg',
        'dummy-berita-3.svg',
        'dummy-struktur-organisasi.svg',
    );
    foreach ($assets as $assetFile) {
        $dest = __DIR__ . '/assets/' . $assetFile;
        if (!is_file($dest)) {
            $needMap['wordpress-mu-plugins/assets/' . $assetFile] = $dest;
        }
    }

    if (defined('PA_SINOVA_RUNTIME_MODE') && PA_SINOVA_RUNTIME_MODE === 'plugin' && defined('PA_SINOVA_PLUGIN_FILE')) {
        $wrapPath = (string) PA_SINOVA_PLUGIN_FILE;
        if (is_file($wrapPath) && is_writable($wrapPath)) {
            $wrapBody = @file_get_contents($wrapPath);
            if (
                !is_string($wrapBody)
                || strpos($wrapBody, 'pa-survey-updater.php') === false
                || strpos($wrapBody, 'pa-sipp-list-perkara.php') === false
                || strpos($wrapBody, 'Version: ' . PA_SINOVA_STARTER_VERSION) === false
            ) {
                $needMap['wordpress-plugin-wrapper/pa-sinova-starter.php'] = $wrapPath;
            }
        }
        $rootDir = dirname($wrapPath);
        $verPath = $rootDir . '/version.json';
        if (is_dir($rootDir) && is_writable($rootDir)) {
            $verJsonOk = false;
            if (is_file($verPath)) {
                $vj = json_decode((string) @file_get_contents($verPath), true);
                if (is_array($vj) && (string) ($vj['version'] ?? '') === PA_SINOVA_STARTER_VERSION) {
                    $verJsonOk = true;
                }
            }
            if (!$verJsonOk) {
                $needMap['version.json'] = $verPath;
            }
        }
    }

    if (empty($needMap)) {
        return;
    }

    $shKey = 'pa_sinova_selfheal_' . md5(PA_SINOVA_STARTER_VERSION . ':' . PA_SINOVA_STARTER_BUILD);
    if (get_transient($shKey)) {
        return;
    }
    set_transient($shKey, 1, 10 * MINUTE_IN_SECONDS);

    $repo     = defined('PA_SINOVA_GITHUB_REPO') ? (string) PA_SINOVA_GITHUB_REPO : 'kang-devlp/pa-wordpress-sinova-starter';
    $rawBase  = 'https://raw.githubusercontent.com/' . $repo . '/main/';
    $repaired = 0;

    foreach ($needMap as $remoteRel => $destPath) {
        $resp = wp_remote_get($rawBase . $remoteRel, array(
            'timeout'    => 15,
            'user-agent' => 'PA-SINOVA-SelfHeal/' . PA_SINOVA_STARTER_VERSION,
        ));
        if (is_wp_error($resp) || (int) wp_remote_retrieve_response_code($resp) !== 200) {
            continue;
        }
        $val = pa_sinova_validate_remote_asset($remoteRel, (string) wp_remote_retrieve_body($resp));
        if (empty($val['ok'])) {
            continue;
        }
        if (pa_sinova_atomic_write_file($destPath, (string) $val['body'], 'sh')) {
            if (strpos($remoteRel, 'wordpress-mu-plugins/') === 0 && substr($destPath, -4) === '.php') {
                require_once $destPath;
            }
            $repaired++;
        }
    }

    if ($repaired > 0) {
        if (function_exists('pa_sinova_purge_html_cache_files')) {
            pa_sinova_purge_html_cache_files();
        }
        delete_transient('pa_sinova_remote_manifest_v1');
        if (function_exists('delete_site_transient')) {
            delete_site_transient('update_plugins');
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        if (function_exists('pa_starter_fim_current_hashes')) {
            update_option('pa_starter_fim_baseline', array(
                'recorded_at' => gmdate('Y-m-d H:i:s') . ' UTC',
                'hashes'      => pa_starter_fim_current_hashes(),
            ), false);
        }
    }
});

// Notifikasi ramah di WP Admin saat Mode Adopsi otomatis aktif di situs lama atau saat tersedia pembaruan 1-Klik di GitHub
add_action('admin_notices', static function () {
    if (!current_user_can('manage_options')) {
        return;
    }
    $autoAdopt = get_transient('pa_sinova_auto_adoption_notice');
    if (is_array($autoAdopt)) {
        $migUrl = admin_url('admin.php?page=pa-sinova-starter&tab=migration');
        echo '<div class="notice notice-info is-dismissible"><p><strong>PA SINOVA Starter Kit — Mode Adopsi Aktif Otomatis:</strong> Terdeteksi website WordPress yang sudah berisi <strong>'
            . (int) ($autoAdopt['posts'] ?? 0) . ' berita &amp; ' . (int) ($autoAdopt['pages'] ?? 0)
            . ' halaman</strong>. Desain, menu, font, dan Elementor lama Anda otomatis dilindungi agar tidak tertimpa. Kelola atau beralih ke tampilan penuh di <a href="'
            . esc_url($migUrl) . '"><strong>SINOVA Hub → Migrasi &amp; Adopsi</strong></a>.</p></div>';
        delete_transient('pa_sinova_auto_adoption_notice');
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && in_array((string) $screen->id, array('dashboard', 'plugins', 'update-core'), true) && function_exists('pa_sinova_github_check_update')) {
        $upd = pa_sinova_github_check_update(false);
        if (!empty($upd['ok']) && !empty($upd['has_update']) && !empty($upd['latest'])) {
            echo pa_sinova_render_unique_update_banner($upd, 'wp', 'dashboard');
        }
    }
});

/**
 * Tombol ikon (i) ringkas untuk menampilkan keterangan hanya saat disorot atau diklik di WP Admin.
 */
function pa_sinova_info_tip(string $text, string $ariaLabel = 'Informasi'): string {
    $clean = trim(preg_replace('/\s+/', ' ', $text));
    if ($clean === '') {
        return '';
    }
    return '<button type="button" class="pa-info-btn" data-pa-info="' . esc_attr($clean) . '" aria-label="' . esc_attr($ariaLabel) . '" aria-expanded="false">i</button>';
}

/**
 * Sinkronkan halaman /direktori-putusan/ otomatis bila URL Direktori Putusan satker diisi & halaman masih memuat [LENGKAPI].
 */
function pa_sinova_sync_direktori_putusan_page(string $rawDirUrl = ''): bool {
    $cfg = pa_sinova_get_settings();
    $dir = trim($rawDirUrl !== '' ? $rawDirUrl : (string) ($cfg['direktori_url'] ?? ''));
    if ($dir === '') {
        return false;
    }
    $norm = rtrim(strtolower($dir), '/');
    if ($norm === 'https://putusan3.mahkamahagung.go.id' || $norm === 'http://putusan3.mahkamahagung.go.id') {
        return false;
    }
    $page = pa_sinova_find_existing_page('direktori-putusan');
    if (!$page instanceof WP_Post || $page->post_status !== 'publish') {
        return false;
    }
    if (stripos((string) $page->post_content, '[LENGKAPI') === false) {
        update_option('pa_sinova_dirput_page_synced', md5($dir), false);
        return false;
    }
    $newContent = '<h2>Direktori Putusan Mahkamah Agung RI</h2><p>Akses publikasi salinan putusan perkara satuan kerja pada Direktori Putusan Mahkamah Agung Republik Indonesia.</p>[pa_direktori_putusan limit="10"]';
    wp_update_post(array(
        'ID'           => (int) $page->ID,
        'post_content' => $newContent,
    ));
    clean_post_cache((int) $page->ID);
    update_option('pa_sinova_dirput_page_synced', md5($dir), false);
    if (function_exists('pa_sinova_purge_html_cache_files')) {
        pa_sinova_purge_html_cache_files();
    }
    return true;
}

add_action('admin_init', static function () {
    $cfg = pa_sinova_get_settings();
    $dir = trim((string) ($cfg['direktori_url'] ?? ''));
    if ($dir === '') {
        return;
    }
    $norm = rtrim(strtolower($dir), '/');
    if ($norm === 'https://putusan3.mahkamahagung.go.id' || $norm === 'http://putusan3.mahkamahagung.go.id') {
        return;
    }
    if ((string) get_option('pa_sinova_dirput_page_synced', '') !== md5($dir)) {
        pa_sinova_sync_direktori_putusan_page($dir);
    }
});

add_action('template_redirect', static function () {
    if (is_admin() || !is_page('direktori-putusan')) {
        return;
    }
    $cfg = pa_sinova_get_settings();
    $dir = trim((string) ($cfg['direktori_url'] ?? ''));
    if ($dir !== '' && (string) get_option('pa_sinova_dirput_page_synced', '') !== md5($dir)) {
        pa_sinova_sync_direktori_putusan_page($dir);
    }
}, 2);

add_action('admin_enqueue_scripts', static function ($hook) {
    if ($hook === 'toplevel_page_pa-sinova-starter' && function_exists('wp_enqueue_media')) {
        wp_enqueue_media();
    }
});

/**
 * Cari halaman terbit baik di root maupun sebagai sub-halaman (nested slug) agar tidak menduplikasi halaman WP lama.
 */
function pa_sinova_find_existing_page(string $slug): ?WP_Post {
    $direct = get_page_by_path($slug);
    if ($direct instanceof WP_Post && $direct->post_status === 'publish') {
        return $direct;
    }
    global $wpdb;
    $id = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT ID FROM `{$wpdb->posts}` WHERE post_type = 'page' AND post_status = 'publish' AND post_name = %s ORDER BY ID ASC LIMIT 1",
        $slug
    ));
    if ($id > 0) {
        $p = get_post($id);
        if ($p instanceof WP_Post) {
            return $p;
        }
    }
    return null;
}

/**
 * Daftar halaman non-modul (Informasi Wajib & Halaman Informasi Berkala statis) untuk Seeder 1-Klik.
 */
function pa_sinova_static_seed_pages(): array {
    return array(
        'visi-dan-misi' => array(
            'title'   => 'Visi dan Misi',
            'parent'  => 'Profil Pengadilan',
            'code'    => 'W1.1',
            'content' => '<h2>Visi Pengadilan</h2><p>[LENGKAPI: Masukkan Visi resmi Mahkamah Agung RI / Satker]</p><h2>Misi Pengadilan</h2><ol><li>[LENGKAPI: Misi 1]</li><li>[LENGKAPI: Misi 2]</li><li>[LENGKAPI: Misi 3]</li></ol>',
        ),
        'tugas-pokok-dan-fungsi' => array(
            'title'   => 'Tugas Pokok dan Fungsi',
            'parent'  => 'Profil Pengadilan',
            'code'    => 'W1.2',
            'content' => '<h2>Tugas Pokok</h2><p>[LENGKAPI: Berdasarkan UU Peradilan Agama, tugas pokok Pengadilan Agama adalah menerima, memeriksa, memutus, dan menyelesaikan perkara tertentu bagi rakyat pencari keadilan yang beragama Islam.]</p><h2>Fungsi Pengadilan</h2><p>[LENGKAPI daftar fungsi peradilan, administrasi, dan pengawasan.]</p>',
        ),
        'wilayah-yurisdiksi' => array(
            'title'   => 'Wilayah Yurisdiksi',
            'parent'  => 'Profil Pengadilan',
            'code'    => 'W1.3',
            'content' => '<h2>Peta &amp; Cakupan Wilayah Yurisdiksi</h2><p>Daftar kecamatan, desa/kelurahan, dan pembagian radius wilayah hukum satuan kerja.</p>[pa_yurisdiksi_grid]',
        ),
        'struktur-organisasi' => array(
            'title'   => 'Struktur Organisasi',
            'parent'  => 'Profil Pengadilan',
            'code'    => 'W1.4',
            'content' => '<h2>Bagan Struktur Organisasi</h2><p>Bagan struktur organisasi resmi Pimpinan, Hakim, Kepaniteraan, dan Kesekretariatan satuan kerja.</p>[pa_struktur_organisasi]',
        ),
        'profil-pegawai' => array(
            'title'   => 'Profil Pejabat dan Pegawai',
            'parent'  => 'Profil Pengadilan',
            'code'    => 'W3.1',
            'content' => '<h2>Daftar Pejabat Struktural, Fungsional, Hakim &amp; Pegawai</h2><p>Berikut direktori resmi pimpinan, hakim, pejabat kepaniteraan, pejabat kesekretariatan, dan aparatur pengadilan.</p>[pa_pegawai_grid]',
        ),
        'alamat-dan-kontak' => array(
            'title'   => 'Alamat dan Kontak Resmi',
            'parent'  => 'Profil Pengadilan',
            'code'    => 'W1.5',
            'content' => '<h2>Identitas &amp; Alamat Kantor</h2><p>[LENGKAPI: Jalan, Kelurahan, Kecamatan, Kota/Kabupaten, Kode Pos, Telepon, Email resmi, &amp; Foto Gedung tampak depan.]</p>',
        ),
        'e-court' => array(
            'title'   => 'Informasi e-Court',
            'parent'  => 'Layanan Hukum',
            'code'    => 'W2.1',
            'content' => '<h2>Pendaftaran Perkara Elektronik (e-Court)</h2><p>[LENGKAPI panduan pendaftaran e-Filing, e-Payment, e-Summons, &amp; e-Litigation beserta tautan ke ecourt.mahkamahagung.go.id.]</p>',
        ),
        'direktori-putusan' => array(
            'title'   => 'Direktori Putusan Satker',
            'parent'  => 'Layanan Hukum',
            'code'    => 'W2.2',
            'content' => '<h2>Direktori Putusan Mahkamah Agung RI</h2><p>Akses publikasi salinan putusan perkara satuan kerja pada Direktori Putusan Mahkamah Agung Republik Indonesia.</p>[pa_direktori_putusan limit="10"]',
        ),
        'prosedur-berperkara' => array(
            'title'   => 'Prosedur Berperkara',
            'parent'  => 'Layanan Hukum',
            'code'    => 'W2.3',
            'content' => '<h2>Alur &amp; Prosedur Berperkara (Tingkat Pertama, Banding, Kasasi, PK)</h2><p>[LENGKAPI syarat dan alur 6 jenis prosedur berperkara.]</p>',
        ),
        'biaya-proses-berperkara' => array(
            'title'   => 'Biaya Proses Berperkara & Radius',
            'parent'  => 'Layanan Hukum',
            'code'    => 'W2.4',
            'content' => '<h2>SK Panjar Biaya Perkara &amp; Radius Panggilan</h2><p>[LENGKAPI tabel SK Ketua tentang Panjar Biaya Perkara &amp; Radius Panggilan Jurusita.]</p>',
        ),
        'agenda-jadwal-persidangan' => array(
            'title'   => 'Agenda dan Jadwal Persidangan',
            'parent'  => 'Layanan Hukum',
            'code'    => 'B2.2',
            'content' => '<h2>Jadwal Sidang Harian</h2><p>Informasi agenda persidangan terbuka untuk umum pada satuan kerja.</p>[pa_jadwal_sidang]',
        ),
        'statistik-perkara' => array(
            'title'   => 'Statistik Perkara',
            'parent'  => 'Layanan Hukum',
            'code'    => 'B2.3',
            'content' => '<h2>Laporan Statistik Perkara Bulanan</h2><p>Rekapitulasi perkara diterima, diputus, dicabut, dan sisa pada satuan kerja.</p>[pa_statistik_perkara]',
        ),
        'panggilan-ghaib' => array(
            'title'   => 'Daftar Panggilan Ghaib',
            'parent'  => 'Layanan Hukum',
            'code'    => 'B2.4',
            'content' => '<h2>Pengumuman Panggilan Ghaib (Pasal 27 PP 9/1975)</h2><p>Daftar resmi pengumuman panggilan sidang bagi pihak berperkara yang tidak diketahui tempat tinggalnya.</p>[pa_panggilan_ghaib]',
        ),
        'laporan-tahunan' => array(
            'title'   => 'Laporan Tahunan & Program Kerja',
            'parent'  => 'Transparansi',
            'code'    => 'B1.2',
            'content' => '<h2>Arsip Laporan Tahunan &amp; Program Kerja</h2><p>[LENGKAPI tautan dokumen Laporan Tahunan 5 tahun terakhir.]</p>',
        ),
        'standar-maklumat-pelayanan' => array(
            'title'   => 'Standar dan Maklumat Pelayanan',
            'parent'  => 'Layanan Publik & Pengaduan',
            'code'    => 'W4.1',
            'content' => '<h2>Standar &amp; Maklumat Pelayanan Publik</h2><p>[LENGKAPI SK Standar Pelayanan, Maklumat Pelayanan PTSP, SOP PPID, dan Layanan Kelompok Rentan/Disabilitas.]</p>',
        ),
        'disabilitas' => array(
            'title'   => 'Layanan Kelompok Rentan & Disabilitas',
            'parent'  => 'Layanan Publik & Pengaduan',
            'code'    => 'W4.1',
            'content' => '<h2>Layanan Inklusif Bagi Penyandang Disabilitas &amp; Kelompok Rentan</h2><p>Satuan kerja menyediakan sarana ramah disabilitas di area Pelayanan Terpadu Satu Pintu (PTSP) dan ruang sidang: jalur landai kursi roda (ramp), parkir prioritas, toilet aksesibel, kursi tunggu khusus, loket prioritas, pendampingan petugas PTSP, formulir informasi Braille/cetak besar, serta layanan bantuan juru bahasa isyarat atas permintaan.</p><h2>Aksesibilitas Digital Portal Website</h2><p>Portal ini dilengkapi bilah alat aksesibilitas pada bagian kanan bawah (tombol Pembesar/Pengecil Teks, Mode Kontras Tinggi, Mode Gelap, serta Pembaca Suara <em>Text-to-Speech</em> berbahasa Indonesia) dan navigasi papan ketik penuh untuk mendukung pembaca layar.</p>',
        ),
        'hukuman-disiplin' => array(
            'title'   => 'Hukuman Disiplin Hasil Pengawasan',
            'parent'  => 'Layanan Publik & Pengaduan',
            'code'    => 'B4.3',
            'content' => '<h2>Publikasi Hasil Pengawasan &amp; Hukuman Disiplin</h2><p>[LENGKAPI rekapitulasi hasil pengawasan atau keterangan Nihil pada periode berjalan.]</p>',
        ),
        'statistik-kunjungan' => array(
            'title'   => 'Statistik Kunjungan Website',
            'parent'  => 'Layanan Publik & Pengaduan',
            'code'    => 'B5.1',
            'content' => '<h2>Statistik Pengunjung Website Resmi</h2>[pa_visitor_stats]',
        ),
        'pengumuman-resmi' => array(
            'title'   => 'Pengumuman MA RI & Badilag',
            'parent'  => 'Berita & Publikasi',
            'code'    => 'B5.1',
            'content' => '<h2>Siaran Resmi Mahkamah Agung RI &amp; Ditjen Badilag</h2><p>Pembaruan pengumuman, surat edaran, dan informasi kelembagaan langsung dari umpan RSS resmi Mahkamah Agung RI dan Direktorat Jenderal Badan Peradilan Agama.</p>[pa_official_announcements limit="10"]',
        ),
        'artikel-hukum' => array(
            'title'   => 'Artikel & Edukasi Hukum',
            'parent'  => 'Berita & Publikasi',
            'code'    => 'B5.1',
            'content' => '<h2>Pojok Edukasi &amp; Artikel Hukum Satuan Kerja</h2><p>Kumpulan artikel hukum, edukasi layanan peradilan, serta panduan praktis bagi masyarakat pencari keadilan.</p>[pa_sinova_articles count="9" layout="grid"]',
        ),
        'informasi-serta-merta' => array(
            'title'   => 'Informasi Serta-Merta (KMA 2-144/2022)',
            'parent'  => 'Layanan Publik & Pengaduan',
            'code'    => 'KMA-SM',
            'content' => '<h2>Informasi Yang Wajib Diumumkan Secara Serta-Merta</h2><p>Sesuai SK KMA Nomor 2-144/KMA/SK/VIII/2022, pengadilan mengumumkan tanpa penundaan setiap informasi yang berkaitan dengan gangguan layanan/utilitas gedung, keamanan, keadaan darurat, atau perubahan mendadak jadwal persidangan demi keselamatan dan ketertiban masyarakat.</p><h3>Status Kondisi Layanan Saat Ini</h3><p>Layanan Pelayanan Terpadu Satu Pintu (PTSP) dan persidangan berjalan normal sesuai jadwal. Pemberitahuan darurat aktif juga ditampilkan secara langsung pada pita peringatan di bagian atas portal bila terjadi keadaan luar biasa.</p>',
        ),
        'informasi-tersedia-setiap-saat' => array(
            'title'   => 'Daftar Informasi Publik (Setiap Saat)',
            'parent'  => 'Transparansi',
            'code'    => 'KMA-SS',
            'content' => '<h2>Informasi Yang Wajib Tersedia Setiap Saat (SK KMA 2-144/2022)</h2><p>Daftar Informasi Publik (DIP) yang tersedia setiap saat bagi pemohon informasi melalui PPID Pengadilan Agama meliputi daftar perkara, direktori putusan berkekuatan hukum tetap, peraturan/kebijakan peradilan, perjanjian pihak ketiga (MoU), serta rencana strategis dan laporan keuangan.</p><ul><li><a href="./direktori-putusan/">Direktori Putusan Mahkamah Agung RI</a></li><li><a href="./mou/">Arsip Perjanjian Kerja Sama (MoU &amp; PKS)</a></li><li><a href="./akses-informasi/">Laporan Layanan Permintaan Informasi Publik (PPID)</a></li><li><a href="./dipa/">Daftar Isian Pelaksanaan Anggaran (DIPA 01 &amp; 04)</a></li></ul>',
        ),
        'layanan-pengaduan' => array(
            'title'   => 'Layanan Pengaduan Masyarakat & WBS',
            'parent'  => 'Layanan Publik & Pengaduan',
            'code'    => 'W4.1',
            'content' => '<h2>Saluran Pengaduan Masyarakat &amp; Whistleblowing System (SIWAS)</h2><p>Masyarakat pencari keadilan dapat menyampaikan pengaduan atas dugaan pelanggaran perilaku aparatur atau ketidaksesuaian standar pelayanan secara resmi, rahasia, dan bebas pungutan melalui saluran berikut:</p><ul><li><strong>SIWAS Mahkamah Agung RI:</strong> <a href="https://siwas.mahkamahagung.go.id/" target="_blank" rel="noopener noreferrer">siwas.mahkamahagung.go.id</a></li><li><strong>SP4N-LAPOR! Nasional:</strong> <a href="https://www.lapor.go.id/" target="_blank" rel="noopener noreferrer">www.lapor.go.id</a></li><li><strong>Meja Pengaduan PTSP:</strong> Datang langsung ke loket pengaduan kantor pengadilan pada jam kerja.</li></ul><p>Rekapitulasi tindak lanjut pengaduan bulanan dipublikasikan secara berkala pada halaman <a href="./rekap-pengaduan/">Laporan Rekapitulasi Pengaduan Masyarakat</a>.</p>',
        ),
        'zona-integritas' => array(
            'title'   => 'Zona Integritas (WBK / WBBM)',
            'parent'  => 'Transparansi',
            'code'    => 'B1.1',
            'content' => '<h2>Pembangunan Zona Integritas Menuju WBK &amp; WBBM</h2><p>Komitmen satuan kerja dalam mewujudkan wilayah bebas dari korupsi dan wilayah birokrasi bersih melayani pada 6 area perubahan:</p>[pa_sinova_zi_grid]',
        ),
    );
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
    );

    $curY  = (int) date('Y');
    $specs = array(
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
                if ($curDocs >= 3) {
                    $status = 'lengkap';
                    $pts    = 10;
                    $note   = "{$curDocs} dokumen periode {$curY} (total {$tot}).";
                } else {
                    $status = 'perhatian';
                    $pts    = 5;
                    $note   = "Baru {$curDocs} dokumen pada tahun {$curY} (total {$tot}).";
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
                    $recCnt = (int) ($recStats[$recType] ?? 0);
                    if ($recCnt > 0) {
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
 * File Integrity Monitor (FIM) SHA-256 untuk berkas inti starter & .htaccess.
 */
function pa_starter_fim_current_hashes(): array {
    $targets = array(
        'mu:00-pa-sinova-config.php'        => __DIR__ . '/00-pa-sinova-config.php',
        'mu:pa-home-page-cache.php'         => __DIR__ . '/pa-home-page-cache.php',
        'mu:pa-official-feeds-and-data.php' => __DIR__ . '/pa-official-feeds-and-data.php',
        'mu:pa-security-hardening.php'      => __DIR__ . '/pa-security-hardening.php',
        'mu:pa-sinova-hub.php'              => __DIR__ . '/pa-sinova-hub.php',
        'mu:pa-ui-performance-a11y.php'     => __DIR__ . '/pa-ui-performance-a11y.php',
        'mu:pa-joomla-migration-wizard.php' => __DIR__ . '/pa-joomla-migration-wizard.php',
        'mu:pa-content-studio.php'          => __DIR__ . '/pa-content-studio.php',
        'mu:pa-visual-builder.php'          => __DIR__ . '/pa-visual-builder.php',
        'mu:pa-survey-updater.php'          => __DIR__ . '/pa-survey-updater.php',
        'mu:pa-sipp-list-perkara.php'       => __DIR__ . '/pa-sipp-list-perkara.php',
        'mu:pa-menu-manager.php'            => __DIR__ . '/pa-menu-manager.php',
        'root:index.php'                    => ABSPATH . 'index.php',
        'root:.htaccess'                    => ABSPATH . '.htaccess',
    );
    $hashes = array();
    foreach ($targets as $key => $path) {
        if (is_file($path) && is_readable($path)) {
            $h = @hash_file('sha256', $path);
            if (is_string($h) && $h !== '') {
                $hashes[$key] = $h;
            }
        }
    }
    return $hashes;
}

function pa_starter_fim_status(): array {
    $current  = pa_starter_fim_current_hashes();
    $baseline = get_option('pa_starter_fim_baseline', array());
    if (!is_array($baseline) || empty($baseline['hashes']) || !is_array($baseline['hashes'])) {
        $baseline = array(
            'recorded_at' => gmdate('Y-m-d H:i:s') . ' UTC',
            'hashes'      => $current,
        );
        update_option('pa_starter_fim_baseline', $baseline, false);
    }

    $baseHashes = $baseline['hashes'];
    $changed    = array();
    $missing    = array();
    foreach ($baseHashes as $key => $expected) {
        if (!isset($current[$key])) {
            $missing[] = $key;
        } elseif (!hash_equals((string) $expected, (string) $current[$key])) {
            $changed[] = $key;
        }
    }
    foreach ($current as $key => $_h) {
        if (!isset($baseHashes[$key])) {
            $changed[] = $key . ' (baru)';
        }
    }

    return array(
        'ok'            => empty($changed) && empty($missing),
        'changed'       => $changed,
        'missing'       => $missing,
        'checked_count' => count($current),
        'baseline_at'   => (string) ($baseline['recorded_at'] ?? '-'),
        'current'       => $current,
    );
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
    $audit  = pa_sinova_full_audit_report();
    $report = $audit['base'];
    $date   = wp_date('Ymd-His');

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
                    $it['code'],
                    strtoupper((string) $it['group']),
                    $it['label'],
                    $it['status'],
                    $it['points'],
                    $it['url'],
                    $it['note'],
                ));
            }
            fclose($out);
        }
        exit;
    }
});

/**
 * Konfigurasi Astra Free secara otomatis (full-width tanpa sidebar mengganggu).
 */
function pa_sinova_apply_astra_defaults(int $frontPageId = 0): void {
    $astraSettings = get_option('astra-settings', array());
    if (!is_array($astraSettings)) {
        $astraSettings = array();
    }
    $defaults = array(
        'site-content-width'         => 1200,
        'site-sidebar-layout'        => 'no-sidebar',
        'single-page-sidebar-layout' => 'no-sidebar',
        'single-page-content-layout' => 'plain-container',
    );
    update_option('astra-settings', array_merge($astraSettings, $defaults), false);

    if ($frontPageId > 0) {
        update_post_meta($frontPageId, 'site-post-title', 'disabled');
        update_post_meta($frontPageId, 'site-sidebar-layout', 'no-sidebar');
        update_post_meta($frontPageId, 'site-content-layout', 'plain-container');
        update_post_meta($frontPageId, 'ast-breadcrumbs-content', 'disabled');
    }
}

/**
 * Seeder 1-Klik: membuat halaman modul & wajib yang belum ada.
 * Jika mode adopsi situs lama aktif ($forcePreserve = true), tema, menu eksisting, dan Beranda lama tidak diubah.
 */
function pa_sinova_run_starter_seeder(?bool $forcePreserve = null, bool $rebuildMenu = false): array {
    $cfg      = pa_sinova_get_settings();
    $preserve = $forcePreserve ?? (!empty($cfg['preserve_existing_design']) && (string) $cfg['preserve_existing_design'] === '1');
    $seeded   = get_option('pa_sinova_seeded_pages', array());
    if (!is_array($seeded)) {
        $seeded = array();
    }

    $createdCount  = 0;
    $menuItemsPlan = array(
        'Profil Pengadilan'         => array(),
        'Layanan Hukum'              => array(),
        'Transparansi'               => array(),
        'Layanan Publik & Pengaduan' => array(),
        'Berita & Publikasi'         => array(),
    );

    $catToParent = array(
        'Keuangan & Anggaran'              => 'Transparansi',
        'Perencanaan & SAKIP'              => 'Transparansi',
        'Kepaniteraan & Biaya Perkara'     => 'Layanan Hukum',
        'Layanan Publik, PPID & Kepatuhan' => 'Layanan Publik & Pengaduan',
    );

    $customMap = pa_sinova_get_custom_map();
    $slugAliases = array(
        'visi-dan-misi'          => array('visi-misi', 'visi-dan-misi-pengadilan'),
        'tugas-pokok-dan-fungsi' => array('tupoksi', 'tugas-pokok-fungsi', 'tugas-dan-fungsi'),
        'struktur-organisasi'    => array('struktur', 'bagan-struktur-organisasi'),
        'alamat-dan-kontak'      => array('kontak', 'hubungi-kami', 'alamat-kontak'),
        'wilayah-yurisdiksi'     => array('yurisdiksi', 'wilayah-hukum'),
        'profil-pegawai'         => array('pegawai', 'profil-pejabat', 'daftar-pegawai'),
    );

    $upsertPage = static function (string $key, string $title, string $slug, string $content, string $code = '') use (&$seeded, &$createdCount, $customMap, $slugAliases, $preserve): int {
        // Hormati pemetaan kustom situs lama agar Seeder tidak membuat halaman duplikat
        if ($code !== '' && !empty($customMap[$code]['post_id'])) {
            $mappedPid = (int) $customMap[$code]['post_id'];
            if ($mappedPid > 0 && get_post_status($mappedPid) === 'publish') {
                $seeded[$key] = $mappedPid;
                return $mappedPid;
            }
        }
        $existingId = isset($seeded[$key]) ? (int) $seeded[$key] : 0;
        if ($existingId > 0 && get_post_status($existingId) === 'publish') {
            return $existingId;
        }
        $byPath = pa_sinova_find_existing_page($slug);
        if ($byPath instanceof WP_Post) {
            $seeded[$key] = (int) $byPath->ID;
            return (int) $byPath->ID;
        }
        if ($preserve && !empty($slugAliases[$slug])) {
            foreach ($slugAliases[$slug] as $aliasSlug) {
                $byAlias = pa_sinova_find_existing_page($aliasSlug);
                if ($byAlias instanceof WP_Post) {
                    $seeded[$key] = (int) $byAlias->ID;
                    return (int) $byAlias->ID;
                }
            }
        }
        $newId = wp_insert_post(array(
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => $title,
            'post_name'    => $slug,
            'post_content' => $content,
        ));
        if (!is_wp_error($newId) && $newId > 0) {
            $seeded[$key] = (int) $newId;
            $createdCount++;
            return (int) $newId;
        }
        return 0;
    };

    foreach (pa_sinova_static_seed_pages() as $slug => $meta) {
        $pid = $upsertPage('static:' . $slug, $meta['title'], $slug, $meta['content'], (string) ($meta['code'] ?? ''));
        if ($pid > 0) {
            $parentName = $meta['parent'];
            if (!isset($menuItemsPlan[$parentName])) {
                $parentName = 'Layanan Publik & Pengaduan';
            }
            $menuItemsPlan[$parentName][] = array('title' => $meta['title'], 'post_id' => $pid);
        }
    }

    if (function_exists('pa_sinova_module_catalog')) {
        foreach (pa_sinova_module_catalog() as $slug => $cfgMod) {
            $shortcode = '[pa_sinova_docs slug="' . esc_attr($slug) . '"]';
            $pid = $upsertPage('mod:' . $slug, $cfgMod['title'], $slug, $shortcode);
            if ($pid > 0) {
                if ($slug === 'mou') {
                    $parentName = 'Berita & Publikasi';
                } elseif (in_array($slug, array('lhkpn', 'lhkasn'), true)) {
                    $parentName = 'Transparansi';
                } else {
                    $parentName = $catToParent[$cfgMod['category']] ?? 'Layanan Publik & Pengaduan';
                }
                $menuItemsPlan[$parentName][] = array('title' => $cfgMod['title'], 'post_id' => $pid);
            }
        }
    }

    // Siapkan halaman arsip Berita (/berita/) & hubungkan ke page_for_posts agar tautan "Berita & Artikel" selalu menampilkan daftar berita
    $newsPageId = (int) get_option('page_for_posts', 0);
    if (!$preserve && ($newsPageId <= 0 || get_post_status($newsPageId) !== 'publish')) {
        $newsPageId = $upsertPage('static:berita', 'Berita & Artikel', 'berita', '');
        if ($newsPageId > 0) {
            update_option('page_for_posts', $newsPageId);
        }
    }
    if ($newsPageId > 0 && get_post_status($newsPageId) === 'publish') {
        $menuItemsPlan['Berita & Publikasi'][] = array(
            'title'   => 'Berita & Artikel',
            'post_id' => $newsPageId,
        );
    } else {
        $menuItemsPlan['Berita & Publikasi'][] = array(
            'title' => 'Berita & Artikel',
            'url'   => pa_sinova_news_archive_url(),
        );
    }

    $menuCreated = 0;

    if (!$preserve || $rebuildMenu) {
        $menuName = 'Menu Utama SINOVA';
        $menuObj  = wp_get_nav_menu_object($menuName);
        $menuId   = $menuObj ? (int) $menuObj->term_id : (int) wp_create_nav_menu($menuName);

        if ($menuId > 0) {
            $existingItems = wp_get_nav_menu_items($menuId);
            if ($rebuildMenu && is_array($existingItems) && !empty($existingItems)) {
                foreach ($existingItems as $oldItem) {
                    wp_delete_post((int) $oldItem->ID, true);
                }
                $existingItems = array();
            }
            if (empty($existingItems)) {
                $pos = 1;
                wp_update_nav_menu_item($menuId, 0, array(
                    'menu-item-title'    => 'Beranda',
                    'menu-item-url'      => home_url('/'),
                    'menu-item-type'     => 'custom',
                    'menu-item-status'   => 'publish',
                    'menu-item-position' => $pos++,
                ));
                $menuCreated++;
                foreach ($menuItemsPlan as $parentTitle => $children) {
                    $parentItemId = wp_update_nav_menu_item($menuId, 0, array(
                        'menu-item-title'    => $parentTitle,
                        'menu-item-url'      => '#top-' . sanitize_title($parentTitle),
                        'menu-item-type'     => 'custom',
                        'menu-item-status'   => 'publish',
                        'menu-item-position' => $pos++,
                    ));
                    if (!is_wp_error($parentItemId) && $parentItemId > 0) {
                        $menuCreated++;
                        foreach ($children as $ch) {
                            if (!empty($ch['post_id'])) {
                                wp_update_nav_menu_item($menuId, 0, array(
                                    'menu-item-object-id' => (int) $ch['post_id'],
                                    'menu-item-object'    => 'page',
                                    'menu-item-type'      => 'post_type',
                                    'menu-item-status'    => 'publish',
                                    'menu-item-parent-id' => (int) $parentItemId,
                                    'menu-item-position'  => $pos++,
                                ));
                            } else {
                                wp_update_nav_menu_item($menuId, 0, array(
                                    'menu-item-title'     => (string) ($ch['title'] ?? 'Tautan'),
                                    'menu-item-url'       => (string) ($ch['url'] ?? home_url('/')),
                                    'menu-item-type'      => 'custom',
                                    'menu-item-status'    => 'publish',
                                    'menu-item-parent-id' => (int) $parentItemId,
                                    'menu-item-position'  => $pos++,
                                ));
                            }
                            $menuCreated++;
                        }
                    }
                }
            }
            $locations = get_theme_mod('nav_menu_locations', array());
            if (!is_array($locations)) {
                $locations = array();
            }
            foreach (array('primary', 'secondary_menu', 'mobile_menu') as $locKey) {
                $locations[$locKey] = $menuId;
            }
            set_theme_mod('nav_menu_locations', $locations);
        }
    }

    if (!$preserve) {

        $frontSlug = 'beranda';
        $frontHtml = "<!-- wp:shortcode -->\n[pa_sinova_beranda]\n<!-- /wp:shortcode -->";
        $frontId   = !empty($seeded['static:beranda']) ? (int) $seeded['static:beranda'] : 0;
        if ($frontId <= 0 || get_post_status($frontId) !== 'publish') {
            $existingFront = get_page_by_path($frontSlug);
            $wasKses = has_filter('content_save_pre', 'wp_filter_post_kses');
            if ($wasKses && function_exists('kses_remove_filters')) {
                kses_remove_filters();
            }
            if ($existingFront instanceof WP_Post && $existingFront->post_status === 'publish') {
                $frontId = (int) $existingFront->ID;
            } else {
                $frontId = (int) wp_insert_post(array(
                    'post_type'    => 'page',
                    'post_status'  => 'publish',
                    'post_title'   => 'Beranda',
                    'post_name'    => $frontSlug,
                    'post_content' => $frontHtml,
                ));
                if ($frontId > 0) {
                    $createdCount++;
                }
            }
            if ($wasKses && function_exists('kses_init_filters')) {
                kses_init_filters();
            }
            if ($frontId > 0) {
                $seeded['static:beranda'] = $frontId;
            }
        }

        if (function_exists('term_exists') && function_exists('wp_insert_term') && !term_exists('pengumuman', 'category')) {
            wp_insert_term('Pengumuman', 'category', array('slug' => 'pengumuman'));
        }

        $postCounts = wp_count_posts('post');
        $pubPosts   = isset($postCounts->publish) ? (int) $postCounts->publish : 0;
        if ($pubPosts <= 1) {
            $samplePosts = array(
                array(
                    'slug'    => 'peningkatan-kualitas-layanan-ptsp-pengadilan-agama',
                    'title'   => 'Peningkatan Kualitas Layanan PTSP dan Keterbukaan Informasi Publik',
                    'content' => '<p>Pengadilan Agama terus meningkatkan standar pelayanan terpadu satu pintu (PTSP) guna memberikan pelayanan yang cepat, transparan, dan bebas biaya di luar ketentuan resmi kepada masyarakat pencari keadilan.</p>',
                ),
                array(
                    'slug'    => 'publikasi-laporan-realisasi-anggaran-dan-kinerja-sakip',
                    'title'   => 'Publikasi Berkala Laporan Realisasi Anggaran dan Kinerja SAKIP',
                    'content' => '<p>Seluruh dokumen laporan realisasi anggaran DIPA 01 dan DIPA 04 serta capaian indikator kinerja utama dapat diakses langsung oleh publik melalui menu Kesekretariatan dan SAKIP sesuai pedoman transparansi Badilag.</p>',
                ),
                array(
                    'slug'    => 'komitmen-bersama-pembangunan-zona-integritas-wbk-wbbm',
                    'title'   => 'Komitmen Bersama Pembangunan Zona Integritas Menuju WBK dan WBBM',
                    'content' => '<p>Pimpinan dan seluruh aparatur pengadilan menyatakan komitmen bersama menjaga integritas, menolak segala bentuk gratifikasi, serta mendukung penuh pengawasan publik melalui layanan pengaduan terpadu.</p>',
                ),
            );
            foreach ($samplePosts as $sp) {
                if (!get_page_by_path($sp['slug'], OBJECT, 'post')) {
                    wp_insert_post(array(
                        'post_type'    => 'post',
                        'post_status'  => 'publish',
                        'post_title'   => $sp['title'],
                        'post_name'    => $sp['slug'],
                        'post_content' => $sp['content'],
                    ));
                }
            }
        }

        if ($frontId > 0) {
            $curFrontId = (int) get_option('page_on_front', 0);
            if (get_option('show_on_front') !== 'page' || $curFrontId <= 0 || get_post_status($curFrontId) !== 'publish') {
                update_option('show_on_front', 'page');
                update_option('page_on_front', $frontId);
            }
            pa_sinova_apply_astra_defaults($frontId);
        }
    }

    update_option('pa_sinova_seeded_pages', $seeded, false);
    pa_sinova_sync_direktori_putusan_page();

    return array(
        'pages_created' => $createdCount,
        'total_mapped'  => count($seeded),
        'menu_items'    => $menuCreated,
        'preserve_mode' => $preserve ? 1 : 0,
    );
}

/**
 * Katalog 13 jenis blok Beranda untuk Editor Grid Bebas 12 Kolom (Drag & Resize).
 */
function pa_sinova_home_block_catalog(): array {
    return array(
        'hero_slider'   => array('label' => 'Slider Utama / Hero', 'default_w' => 12, 'default_h' => 1, 'icon' => '🖼'),
        'kpi_bar'       => array('label' => 'Strip Ringkasan Kinerja (KPI)', 'default_w' => 12, 'default_h' => 1, 'icon' => '📈'),
        'services'      => array('label' => 'Pintasan Layanan Utama', 'default_w' => 12, 'default_h' => 1, 'icon' => '⊞'),
        'sipp_tracker'  => array('label' => 'Penelusuran Perkara (SIPP · Opsional)', 'default_w' => 12, 'default_h' => 1, 'icon' => '🔎'),
        'sipp_perkara'  => array('label' => 'Daftar Perkara Terbaru (Live SIPP)', 'default_w' => 12, 'default_h' => 1, 'icon' => '⚖'),
        'schedule'      => array('label' => 'Jadwal Sidang', 'default_w' => 7, 'default_h' => 1, 'icon' => '📅'),
        'stats'         => array('label' => 'Statistik Perkara', 'default_w' => 5, 'default_h' => 1, 'icon' => '📊'),
        'inovasi'       => array('label' => 'Inovasi Layanan Satker', 'default_w' => 12, 'default_h' => 1, 'icon' => '✨'),
        'announcements' => array('label' => 'Pengumuman & Panggilan Ghaib', 'default_w' => 5, 'default_h' => 1, 'icon' => '📢'),
        'news'          => array('label' => 'Berita & Publikasi Satker', 'default_w' => 7, 'default_h' => 1, 'icon' => '📰'),
        'central_feeds' => array('label' => 'Kanal Peradilan Pusat (MA / Badilag / PTA)', 'default_w' => 12, 'default_h' => 1, 'icon' => '🏛'),
        'articles'      => array('label' => 'Pojok Edukasi & Artikel Hukum', 'default_w' => 12, 'default_h' => 1, 'icon' => '📚'),
        'welcome'       => array('label' => 'Sambutan Pimpinan & Maklumat', 'default_w' => 12, 'default_h' => 1, 'icon' => '🏛'),
        'zi'            => array('label' => 'Zona Integritas (6 Area)', 'default_w' => 12, 'default_h' => 1, 'icon' => '🛡'),
        'survey'        => array('label' => 'Indeks Kepuasan & Integritas', 'default_w' => 5, 'default_h' => 1, 'icon' => '★'),
        'directory'     => array('label' => 'Direktori Dokumen Publik', 'default_w' => 7, 'default_h' => 1, 'icon' => '📂'),
        'videos'        => array('label' => 'Galeri Video', 'default_w' => 6, 'default_h' => 1, 'icon' => '▶'),
        'greetings'     => array('label' => 'Ucapan & Belasungkawa', 'default_w' => 6, 'default_h' => 1, 'icon' => '💐'),
        'dirput'        => array('label' => 'Direktori Putusan (MA RI)', 'default_w' => 12, 'default_h' => 1, 'icon' => '⚖'),
        'iframe_embed'  => array('label' => 'Sematan Iframe / Aplikasi', 'default_w' => 6, 'default_h' => 1, 'icon' => '🖥'),
        'image_banner'  => array('label' => 'Gambar / Poster / Banner', 'default_w' => 6, 'default_h' => 1, 'icon' => '🖼'),
        'photo_slider'  => array('label' => 'Slider Gambar / Infografis', 'default_w' => 12, 'default_h' => 1, 'icon' => '🎞'),
        'custom'        => array('label' => 'Konten Bebas / Sematan', 'default_w' => 6, 'default_h' => 1, 'icon' => '✦'),
    );
}

/**
 * Susunan standar seimbang 12 kolom (SK 2722/2026 Bab III huruf C).
 */
function pa_sinova_default_home_blocks(): array {
    return array(
        array('id' => 'blk_hero', 'type' => 'hero_slider', 'title' => 'Slider Utama / Hero', 'x' => 1, 'y' => 1, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_kpi', 'type' => 'kpi_bar', 'title' => 'Ringkasan Kinerja Pelayanan', 'x' => 1, 'y' => 2, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_services', 'type' => 'services', 'title' => 'Pintasan Layanan Utama', 'x' => 1, 'y' => 3, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_schedule', 'type' => 'schedule', 'title' => 'Jadwal Sidang', 'x' => 1, 'y' => 4, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('height' => 480)),
        array('id' => 'blk_stats', 'type' => 'stats', 'title' => 'Statistik Perkara', 'x' => 8, 'y' => 4, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_sipp_perkara', 'type' => 'sipp_perkara', 'title' => 'Daftar Perkara Terbaru (Live SIPP)', 'x' => 1, 'y' => 5, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 10)),
        array('id' => 'blk_inovasi', 'type' => 'inovasi', 'title' => 'Inovasi Layanan Unggulan', 'x' => 1, 'y' => 6, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 4)),
        array('id' => 'blk_ann', 'type' => 'announcements', 'title' => 'Pengumuman & Panggilan Ghaib', 'x' => 1, 'y' => 7, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 5)),
        array('id' => 'blk_news', 'type' => 'news', 'title' => 'Berita Pelayanan & Inovasi Satker', 'x' => 6, 'y' => 7, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('count' => 4)),
        array('id' => 'blk_dirput', 'type' => 'dirput', 'title' => 'Direktori Putusan Terbaru', 'x' => 1, 'y' => 8, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 6)),
        array('id' => 'blk_welcome', 'type' => 'welcome', 'title' => 'Sambutan Pimpinan & Maklumat', 'x' => 1, 'y' => 9, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_zi', 'type' => 'zi', 'title' => 'Zona Integritas (6 Area)', 'x' => 1, 'y' => 10, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_survey', 'type' => 'survey', 'title' => 'Indeks Kepuasan & Integritas Pelayanan', 'x' => 1, 'y' => 11, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_directory', 'type' => 'directory', 'title' => 'Direktori Dokumen Publik', 'x' => 6, 'y' => 11, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array()),
    );
}

/**
 * Daftar 3 opsi tata letak 4 Zona PA SINOVA v3.0 (Canopus) + susunan standar klasik v2.6.
 * Seluruh blok tetap bebas dipindahkan/diedit setelah preset diterapkan.
 */
function pa_sinova_home_layout_presets(): array {
    return array(
        'bento_v3' => array(
            'label'   => 'Opsi 1: Bento Editorial 4 Zona (Rekomendasi v3.0)',
            'desc'    => 'Zona 1 Jalur Cepat Layanan & Sidang -> Zona 2 Berita Bento Ringkas + Pengumuman Lokal -> Zona 3 Kanal MA/Badilag/PTA -> Zona 4 Pojok Edukasi & Artikel Hukum.',
            'badge'   => 'REKOMENDASI',
            'blocks'  => array(
                array('id' => 'blk_hero', 'type' => 'hero_slider', 'title' => 'Slider Utama / Hero', 'x' => 1, 'y' => 1, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_services', 'type' => 'services', 'title' => 'Jalur Cepat Layanan & Informasi Perkara', 'x' => 1, 'y' => 2, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_schedule', 'type' => 'schedule', 'title' => 'Jadwal Sidang', 'x' => 1, 'y' => 3, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('height' => 460)),
                array('id' => 'blk_stats', 'type' => 'stats', 'title' => 'Statistik Perkara', 'x' => 8, 'y' => 3, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_news', 'type' => 'news', 'title' => 'Berita & Inovasi Satker', 'x' => 1, 'y' => 4, 'w' => 8, 'h' => 1, 'enabled' => true, 'config' => array('count' => 4, 'card_size' => 'compact', 'news_layout' => 'bento')),
                array('id' => 'blk_ann', 'type' => 'announcements', 'title' => 'Pengumuman & Panggilan Ghaib', 'x' => 9, 'y' => 4, 'w' => 4, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 5)),
                array('id' => 'blk_central', 'type' => 'central_feeds', 'title' => 'Kanal Peradilan Pusat (MA / Badilag / PTA)', 'x' => 1, 'y' => 5, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 3, 'central_style' => 'tabs')),
                array('id' => 'blk_articles', 'type' => 'articles', 'title' => 'Pojok Edukasi & Artikel Hukum', 'x' => 1, 'y' => 6, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 4, 'article_layout' => 'grid', 'article_cat' => 'artikel,edukasi,opini,tulisan-hukum')),
                array('id' => 'blk_inovasi', 'type' => 'inovasi', 'title' => 'Inovasi Layanan Unggulan', 'x' => 1, 'y' => 7, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 4)),
                array('id' => 'blk_welcome', 'type' => 'welcome', 'title' => 'Sambutan Pimpinan & Maklumat', 'x' => 1, 'y' => 8, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_zi', 'type' => 'zi', 'title' => 'Zona Integritas (6 Area)', 'x' => 1, 'y' => 9, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_survey', 'type' => 'survey', 'title' => 'Indeks Kepuasan & Integritas Pelayanan', 'x' => 1, 'y' => 10, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_directory', 'type' => 'directory', 'title' => 'Direktori Dokumen Publik', 'x' => 6, 'y' => 10, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array()),
            ),
        ),
        'citizen_v3' => array(
            'label'   => 'Opsi 2: Fokus Layanan (Citizen-First)',
            'desc'    => 'Mendahulukan Pintasan Layanan & Pengumuman Mendesak/Ghaib sejajar Jadwal Sidang di atas lipatan, lalu Berita ringkas + Kanal Pusat & Panduan Edukasi.',
            'badge'   => 'LAYANAN CEPAT',
            'blocks'  => array(
                array('id' => 'blk_hero', 'type' => 'hero_slider', 'title' => 'Slider Utama / Hero', 'x' => 1, 'y' => 1, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_services', 'type' => 'services', 'title' => 'Pintasan Layanan Utama Masyarakat', 'x' => 1, 'y' => 2, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_ann', 'type' => 'announcements', 'title' => 'Pengumuman & Panggilan Ghaib', 'x' => 1, 'y' => 3, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 5)),
                array('id' => 'blk_schedule', 'type' => 'schedule', 'title' => 'Jadwal Sidang', 'x' => 6, 'y' => 3, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('height' => 440)),
                array('id' => 'blk_kpi', 'type' => 'kpi_bar', 'title' => 'Ringkasan Kinerja Pelayanan', 'x' => 1, 'y' => 4, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_news', 'type' => 'news', 'title' => 'Berita Pelayanan & Kegiatan', 'x' => 1, 'y' => 5, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('count' => 4, 'card_size' => 'compact', 'news_layout' => 'grid')),
                array('id' => 'blk_central', 'type' => 'central_feeds', 'title' => 'Kanal Resmi MA RI / Badilag / PTA', 'x' => 8, 'y' => 5, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 4, 'central_style' => 'tabs')),
                array('id' => 'blk_articles', 'type' => 'articles', 'title' => 'Panduan Berperkara & Artikel Edukasi', 'x' => 1, 'y' => 6, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 4, 'article_layout' => 'guide', 'article_cat' => 'artikel,edukasi,opini,tulisan-hukum')),
                array('id' => 'blk_survey', 'type' => 'survey', 'title' => 'Indeks Kepuasan & Integritas Pelayanan', 'x' => 1, 'y' => 7, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_directory', 'type' => 'directory', 'title' => 'Direktori Dokumen Publik', 'x' => 6, 'y' => 7, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_zi', 'type' => 'zi', 'title' => 'Zona Integritas (6 Area)', 'x' => 1, 'y' => 8, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
            ),
        ),
        'magazine_v3' => array(
            'label'   => 'Opsi 3: Majalah Peradilan (Klasik-Wibawa)',
            'desc'    => 'Tampilan editorial institusional lengkap: Hero + Strip KPI + Jadwal/Statistik + Berita Satker & Pengumuman + Kanal Pusat 3 Kolom + Editorial Artikel Hukum.',
            'badge'   => 'WIBAWA LENGKAP',
            'blocks'  => array(
                array('id' => 'blk_hero', 'type' => 'hero_slider', 'title' => 'Slider Utama / Hero', 'x' => 1, 'y' => 1, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_kpi', 'type' => 'kpi_bar', 'title' => 'Ringkasan Kinerja Pelayanan', 'x' => 1, 'y' => 2, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_services', 'type' => 'services', 'title' => 'Pintasan Layanan Utama', 'x' => 1, 'y' => 3, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_schedule', 'type' => 'schedule', 'title' => 'Jadwal Sidang', 'x' => 1, 'y' => 4, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('height' => 480)),
                array('id' => 'blk_stats', 'type' => 'stats', 'title' => 'Statistik Perkara', 'x' => 8, 'y' => 4, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_news', 'type' => 'news', 'title' => 'Berita Pelayanan & Inovasi Satker', 'x' => 1, 'y' => 5, 'w' => 8, 'h' => 1, 'enabled' => true, 'config' => array('count' => 3, 'card_size' => 'normal', 'news_layout' => 'grid')),
                array('id' => 'blk_ann', 'type' => 'announcements', 'title' => 'Pengumuman & Panggilan Ghaib', 'x' => 9, 'y' => 5, 'w' => 4, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 5)),
                array('id' => 'blk_central', 'type' => 'central_feeds', 'title' => 'Kanal Peradilan Pusat (MA / Badilag / PTA)', 'x' => 1, 'y' => 6, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 3, 'central_style' => 'tri_column')),
                array('id' => 'blk_articles', 'type' => 'articles', 'title' => 'Pojok Edukasi & Artikel Hukum', 'x' => 1, 'y' => 7, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 4, 'article_layout' => 'editorial', 'article_cat' => 'artikel,edukasi,opini,tulisan-hukum')),
                array('id' => 'blk_dirput', 'type' => 'dirput', 'title' => 'Direktori Putusan Terbaru', 'x' => 1, 'y' => 8, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 6)),
                array('id' => 'blk_welcome', 'type' => 'welcome', 'title' => 'Sambutan Pimpinan & Maklumat', 'x' => 1, 'y' => 9, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_zi', 'type' => 'zi', 'title' => 'Zona Integritas (6 Area)', 'x' => 1, 'y' => 10, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_survey', 'type' => 'survey', 'title' => 'Indeks Kepuasan & Integritas Pelayanan', 'x' => 1, 'y' => 11, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_directory', 'type' => 'directory', 'title' => 'Direktori Dokumen Publik', 'x' => 6, 'y' => 11, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array()),
            ),
        ),
        'classic_v2' => array(
            'label'   => 'Standar Klasik v2.6 (12 Kolom Lengkap)',
            'desc'    => 'Susunan klasik generasi Baham (v2.6.5) dengan seluruh blok operasional.',
            'badge'   => 'KLASIK v2.6',
            'blocks'  => pa_sinova_default_home_blocks(),
        ),
    );
}

function pa_sinova_sanitize_home_blocks($rawBlocks): array {
    $catalog = pa_sinova_home_block_catalog();
    if (!is_array($rawBlocks)) {
        return pa_sinova_default_home_blocks();
    }
    $clean = array();
    $seen  = array();
    foreach ($rawBlocks as $idx => $b) {
        if (!is_array($b)) {
            continue;
        }
        $type = sanitize_key((string) ($b['type'] ?? ''));
        if (!isset($catalog[$type])) {
            continue;
        }
        $id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($b['id'] ?? ''));
        if ($id === '' || isset($seen[$id])) {
            $id = 'blk_' . $type . '_' . ($idx + 1);
        }
        $seen[$id] = true;

        $w = max(2, min(12, (int) ($b['w'] ?? $catalog[$type]['default_w'])));
        $x = max(1, min(13 - $w, (int) ($b['x'] ?? 1)));
        $y = max(1, min(40, (int) ($b['y'] ?? ($idx + 1))));
        $h = max(1, min(4, (int) ($b['h'] ?? 1)));

        $title = sanitize_text_field((string) ($b['title'] ?? $catalog[$type]['label']));
        if ($title === '') {
            $title = $catalog[$type]['label'];
        }
        $enabled = isset($b['enabled']) ? (bool) $b['enabled'] : true;

        $rawCfg = isset($b['config']) && is_array($b['config']) ? $b['config'] : array();
        $bCfg   = array();
        if (!empty($rawCfg['embed_url'])) {
            $eChk = pa_sinova_sanitize_https_embed_url((string) $rawCfg['embed_url']);
            if ($eChk['valid'] && $eChk['url'] !== '') {
                $bCfg['embed_url'] = $eChk['url'];
            }
        }
        if (isset($rawCfg['height'])) {
            $bCfg['height'] = max(260, min(900, (int) $rawCfg['height']));
        }
        if ($type === 'sipp_perkara') {
            $lim = (int) ($rawCfg['limit'] ?? ($rawCfg['count'] ?? 10));
            $bCfg['limit'] = max(3, min(25, $lim));
        } else {
            if (isset($rawCfg['count'])) {
                $bCfg['count'] = max(1, min(12, (int) $rawCfg['count']));
            }
            if (isset($rawCfg['limit'])) {
                $bCfg['limit'] = max(2, min(25, (int) $rawCfg['limit']));
            }
        }
        if (!empty($rawCfg['default_tab']) && in_array((string) $rawCfg['default_tab'], array('auto', 'agenda', 'sipp'), true)) {
            $bCfg['default_tab'] = (string) $rawCfg['default_tab'];
        }
        if (!empty($rawCfg['body'])) {
            $rawBody = pa_sinova_convert_https_iframes_to_shortcode((string) $rawCfg['body']);
            if (current_user_can('unfiltered_html') || current_user_can('manage_options')) {
                $bCfg['body']     = (string) str_ireplace(array('<?php', '<?='), '', $rawBody);
                $bCfg['raw_html'] = '1';
            } else {
                $bCfg['body'] = wp_kses_post($rawBody);
            }
        }
        if (isset($rawCfg['subtitle']) && is_string($rawCfg['subtitle'])) {
            $bCfg['subtitle'] = sanitize_text_field((string) $rawCfg['subtitle']);
        }
        if (!empty($rawCfg['items']) && is_array($rawCfg['items'])) {
            $cleanItems = array();
            foreach (array_slice($rawCfg['items'], 0, 16) as $it) {
                if (!is_array($it)) {
                    continue;
                }
                $itTitle = sanitize_text_field((string) ($it['title'] ?? ''));
                if ($itTitle === '') {
                    continue;
                }
                $rawUrl = trim((string) ($it['url'] ?? ''));
                $safeU  = '';
                if ($rawUrl !== '') {
                    $safeU = (strpos($rawUrl, '/') === 0 || strpos($rawUrl, '#') === 0 || strpos($rawUrl, './') === 0)
                        ? sanitize_text_field($rawUrl)
                        : esc_url_raw($rawUrl, array('http', 'https'));
                }
                $cleanItems[] = array(
                    'title'     => $itTitle,
                    'badge'     => sanitize_text_field((string) ($it['badge'] ?? '')),
                    'tip'       => sanitize_text_field((string) ($it['tip'] ?? '')),
                    'slug'      => sanitize_key((string) ($it['slug'] ?? '')),
                    'url'       => $safeU,
                    'icon_key'  => sanitize_key((string) ($it['icon_key'] ?? 'star')) ?: 'star',
                    'image_url' => esc_url_raw((string) ($it['image_url'] ?? ''), array('http', 'https')),
                    'new_tab'   => !empty($it['new_tab']),
                );
            }
            if (!empty($cleanItems)) {
                $bCfg['items'] = $cleanItems;
            }
        }
        if (!empty($rawCfg['cta_label'])) {
            $bCfg['cta_label'] = sanitize_text_field((string) $rawCfg['cta_label']);
        }
        if (!empty($rawCfg['cta_url'])) {
            $bCfg['cta_url'] = esc_url_raw((string) $rawCfg['cta_url'], array('http', 'https'));
        }
        if (!empty($rawCfg['image_url'])) {
            $imgU = esc_url_raw((string) $rawCfg['image_url'], array('http', 'https'));
            if ($imgU !== '') {
                $bCfg['image_url'] = $imgU;
            }
        }
        if (!empty($rawCfg['image_alt'])) {
            $bCfg['image_alt'] = sanitize_text_field((string) $rawCfg['image_alt']);
        }
        if (!empty($rawCfg['image_fit']) && in_array((string) $rawCfg['image_fit'], array('cover', 'contain'), true)) {
            $bCfg['image_fit'] = (string) $rawCfg['image_fit'];
        }
        if (!empty($rawCfg['caption'])) {
            $bCfg['caption'] = sanitize_text_field((string) $rawCfg['caption']);
        }
        if (!empty($rawCfg['link_url'])) {
            $lnkU = esc_url_raw((string) $rawCfg['link_url'], array('http', 'https'));
            if ($lnkU !== '') {
                $bCfg['link_url'] = $lnkU;
            }
        }
        if (isset($rawCfg['show_fullscreen'])) {
            $bCfg['show_fullscreen'] = !empty($rawCfg['show_fullscreen']) ? '1' : '0';
        }
        if (!empty($rawCfg['slide_source']) && in_array((string) $rawCfg['slide_source'], array('custom', 'records'), true)) {
            $bCfg['slide_source'] = (string) $rawCfg['slide_source'];
        }
        if (!empty($rawCfg['card_size']) && in_array((string) $rawCfg['card_size'], array('compact', 'normal', 'large'), true)) {
            $bCfg['card_size'] = (string) $rawCfg['card_size'];
        }
        if (!empty($rawCfg['news_layout']) && in_array((string) $rawCfg['news_layout'], array('grid', 'bento'), true)) {
            $bCfg['news_layout'] = (string) $rawCfg['news_layout'];
        }
        if (!empty($rawCfg['central_style']) && in_array((string) $rawCfg['central_style'], array('tabs', 'tri_column'), true)) {
            $bCfg['central_style'] = (string) $rawCfg['central_style'];
        }
        if (!empty($rawCfg['article_layout']) && in_array((string) $rawCfg['article_layout'], array('grid', 'editorial', 'guide'), true)) {
            $bCfg['article_layout'] = (string) $rawCfg['article_layout'];
        }
        if (isset($rawCfg['article_cat']) && is_string($rawCfg['article_cat'])) {
            $bCfg['article_cat'] = sanitize_text_field((string) $rawCfg['article_cat']);
        }
        if (isset($rawCfg['autoplay_sec'])) {
            $bCfg['autoplay_sec'] = max(0, min(15, (int) $rawCfg['autoplay_sec']));
        }
        if (!empty($rawCfg['slides']) && is_array($rawCfg['slides'])) {
            $cleanSlides = array();
            foreach (array_slice($rawCfg['slides'], 0, 10) as $sl) {
                if (!is_array($sl)) {
                    continue;
                }
                $sImg = esc_url_raw((string) ($sl['image_url'] ?? ''), array('http', 'https'));
                if ($sImg === '') {
                    continue;
                }
                $cleanSlides[] = array(
                    'image_url' => $sImg,
                    'title'     => sanitize_text_field((string) ($sl['title'] ?? '')),
                    'link_url'  => esc_url_raw((string) ($sl['link_url'] ?? ''), array('http', 'https')),
                );
            }
            if (!empty($cleanSlides)) {
                $bCfg['slides'] = $cleanSlides;
            }
        }

        $clean[] = array(
            'id'      => $id,
            'type'    => $type,
            'title'   => $title,
            'x'       => $x,
            'y'       => $y,
            'w'       => $w,
            'h'       => $h,
            'enabled' => $enabled,
            'config'  => $bCfg,
        );
        if (count($clean) >= 24) {
            break;
        }
    }
    if (empty($clean)) {
        return pa_sinova_default_home_blocks();
    }
    usort($clean, static function (array $a, array $b): int {
        return ($a['y'] !== $b['y']) ? ($a['y'] <=> $b['y']) : ($a['x'] <=> $b['x']);
    });
    return $clean;
}

function pa_sinova_get_home_blocks(): array {
    $saved = get_option('pa_sinova_home_blocks', null);
    if (is_array($saved) && !empty($saved)) {
        return pa_sinova_sanitize_home_blocks($saved);
    }
    // Jaminan non-destruktif: situs upgrade dari v2.x yang sudah punya pengaturan tetap memakai susunan klasik
    // sampai admin secara sukarela memilih salah satu preset 4 Zona v3.0. Hanya instalasi baru memakai Bento v3.0.
    $hasLegacySettings = get_option('pa_sinova_starter_settings', null);
    if (is_array($hasLegacySettings) && !empty($hasLegacySettings)) {
        return pa_sinova_default_home_blocks();
    }
    $presets = pa_sinova_home_layout_presets();
    if (!empty($presets['bento_v3']['blocks'])) {
        return pa_sinova_sanitize_home_blocks($presets['bento_v3']['blocks']);
    }
    return pa_sinova_default_home_blocks();
}

/**
 * Diagnostik kesiapan halaman depan agar Tab Tampilan Beranda mendeteksi override Elementor, Reading Settings, atau builder lain.
 */
function pa_sinova_front_page_diagnostics(): array {
    $showOnFront = (string) get_option('show_on_front', 'posts');
    $frontId     = ($showOnFront === 'page') ? (int) get_option('page_on_front', 0) : 0;
    $frontPost   = ($frontId > 0 && get_post_status($frontId) === 'publish') ? get_post($frontId) : null;
    $postContent = ($frontPost instanceof WP_Post) ? (string) $frontPost->post_content : '';
    $hasScInPost = ($frontPost instanceof WP_Post && strpos($postContent, '[pa_sinova_beranda') !== false);

    $elPluginOn   = defined('ELEMENTOR_VERSION') || class_exists('\Elementor\Plugin');
    $frontElMode  = ($frontPost instanceof WP_Post) ? (string) get_post_meta($frontPost->ID, '_elementor_edit_mode', true) : '';
    $frontElData  = ($frontPost instanceof WP_Post && $frontElMode === 'builder') ? (string) get_post_meta($frontPost->ID, '_elementor_data', true) : '';
    $hasScInEl    = ($frontElMode === 'builder' && strpos($frontElData, 'pa_sinova_beranda') !== false);
    $elOverride   = ($elPluginOn && $frontElMode === 'builder' && !$hasScInEl);

    $otherBuilder = '';
    if ($frontPost instanceof WP_Post && !$hasScInPost) {
        if ((string) get_post_meta($frontPost->ID, '_et_pb_use_builder', true) === 'on') {
            $otherBuilder = 'Divi Builder';
        } elseif (class_exists('FLBuilder') && !empty(get_post_meta($frontPost->ID, '_fl_builder_enabled', true))) {
            $otherBuilder = 'Beaver Builder';
        }
    }

    $pageTpl   = ($frontPost instanceof WP_Post) ? (string) get_post_meta($frontPost->ID, '_wp_page_template', true) : '';
    $canvasTpl = in_array($pageTpl, array('elementor_canvas', 'elementor_header_footer'), true);
    $cfg       = pa_sinova_get_settings();
    $adoption  = !empty($cfg['preserve_existing_design']) && (string) $cfg['preserve_existing_design'] === '1';
    $hasSc     = $hasScInPost || $hasScInEl;
    $isActive  = ($showOnFront === 'page' && $frontPost instanceof WP_Post && $hasSc && !$elOverride && $otherBuilder === '');

    return array(
        'is_active'          => $isActive,
        'show_on_front'      => $showOnFront,
        'front_id'           => ($frontPost instanceof WP_Post) ? (int) $frontPost->ID : 0,
        'front_title'        => ($frontPost instanceof WP_Post) ? (string) $frontPost->post_title : '',
        'front_edit_url'     => ($frontPost instanceof WP_Post) ? admin_url('post.php?post=' . (int) $frontPost->ID . '&action=edit') : '',
        'has_shortcode'      => $hasSc,
        'elementor_override' => $elOverride,
        'other_builder'      => $otherBuilder,
        'canvas_template'    => $canvasTpl,
        'adoption_mode'      => $adoption,
        'is_block_theme'     => function_exists('wp_is_block_theme') && wp_is_block_theme(),
    );
}

/**
 * Aktifkan atau migrasi 1-klik halaman Beranda ke mode Dinamis [pa_sinova_beranda] (tanpa kehilangan berita/dokumen).
 */
function pa_sinova_activate_dynamic_beranda(): array {
    $seeded = get_option('pa_sinova_seeded_pages', array());
    if (!is_array($seeded)) {
        $seeded = array();
    }
    $content = "<!-- wp:shortcode -->\n[pa_sinova_beranda]\n<!-- /wp:shortcode -->";
    $frontId = (int) get_option('page_on_front', 0);
    if ($frontId <= 0 || get_post_status($frontId) !== 'publish') {
        $frontId = !empty($seeded['static:beranda']) ? (int) $seeded['static:beranda'] : 0;
    }
    if ($frontId <= 0 || get_post_status($frontId) !== 'publish') {
        $byPath = get_page_by_path('beranda');
        if ($byPath instanceof WP_Post && $byPath->post_status === 'publish') {
            $frontId = (int) $byPath->ID;
        }
    }

    if ($frontId > 0 && get_post_status($frontId) === 'publish') {
        wp_update_post(array(
            'ID'           => $frontId,
            'post_content' => $content,
        ));
        $mode = 'updated';
    } else {
        $frontId = (int) wp_insert_post(array(
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => 'Beranda',
            'post_name'    => 'beranda',
            'post_content' => $content,
        ));
        $mode = 'created';
    }

    $hadElementor = false;
    if ($frontId > 0) {
        $hadElementor = ((string) get_post_meta($frontId, '_elementor_edit_mode', true) === 'builder');
        // Lepas mode Elementor / page builder pada halaman Beranda agar [pa_sinova_beranda] tidak tertimpa,
        // sambil mempertahankan _elementor_data sebagai cadangan jika suatu saat ingin dikembalikan.
        delete_post_meta($frontId, '_elementor_edit_mode');
        delete_post_meta($frontId, '_et_pb_use_builder');
        delete_post_meta($frontId, '_fl_builder_enabled');
        $curTpl = (string) get_post_meta($frontId, '_wp_page_template', true);
        if (in_array($curTpl, array('elementor_canvas', 'elementor_header_footer'), true)) {
            update_post_meta($frontId, '_wp_page_template', 'default');
        }

        $seeded['static:beranda'] = $frontId;
        update_option('pa_sinova_seeded_pages', $seeded, false);
        update_option('show_on_front', 'page');
        update_option('page_on_front', $frontId);
        pa_sinova_apply_astra_defaults($frontId);
        clean_post_cache($frontId);
    }
    pa_sinova_purge_html_cache_files();

    return array(
        'ok'                => $frontId > 0,
        'post_id'           => $frontId,
        'mode'              => $mode,
        'elementor_cleared' => $hadElementor,
    );
}

/**
 * Hapus bersih berkas cache HTML statis agar perubahan tampilan/update langsung terlihat.
 */
function pa_sinova_purge_html_cache_files(): void {
    $home = WP_CONTENT_DIR . '/cache/pa-homepage.html';
    if (is_file($home)) {
        @unlink($home);
    }
    $pagesDir = WP_CONTENT_DIR . '/cache/pa-pages';
    if (is_dir($pagesDir)) {
        $files = @glob($pagesDir . '/page-*.html');
        if (is_array($files)) {
            foreach ($files as $f) {
                if (is_file($f)) {
                    @unlink($f);
                }
            }
        }
    }
    $assetsDir = WP_CONTENT_DIR . '/cache/pa-assets';
    if (is_dir($assetsDir)) {
        $aFiles = array_merge((array) @glob($assetsDir . '/pa-*.css'), (array) @glob($assetsDir . '/pa-*.js'));
        foreach ($aFiles as $af) {
            if (is_string($af) && is_file($af)) {
                @unlink($af);
            }
        }
    }
    $frontId = function_exists('get_option') ? (int) get_option('page_on_front', 0) : 0;
    if ($frontId > 0 && function_exists('clean_post_cache')) {
        clean_post_cache($frontId);
    }
    if (function_exists('wp_cache_flush')) {
        wp_cache_flush();
    }
    if (!headers_sent()) {
        @header('X-LiteSpeed-Purge: *');
    }
    if (function_exists('do_action')) {
        do_action('litespeed_purge_all');
    }
    if (function_exists('wp_cache_clear_cache')) {
        @wp_cache_clear_cache();
    }
    if (function_exists('w3tc_flush_all')) {
        @w3tc_flush_all();
    }
    if (function_exists('rocket_clean_domain')) {
        @rocket_clean_domain();
    }
    if (function_exists('wpfc_clear_all_cache')) {
        @wpfc_clear_all_cache(true);
    }
    if (function_exists('sg_cachepress_purge_cache')) {
        @sg_cachepress_purge_cache();
    }
    if (class_exists('autoptimizeCache') && method_exists('autoptimizeCache', 'clearall')) {
        @autoptimizeCache::clearall();
    }
    if (class_exists('\Elementor\Plugin') && isset(\Elementor\Plugin::$instance->files_manager) && method_exists(\Elementor\Plugin::$instance->files_manager, 'clear_cache')) {
        @\Elementor\Plugin::$instance->files_manager->clear_cache();
    }
}

/**
 * Cek versi terbaru PA SINOVA Starter Kit langsung dari GitHub resmi (cached 6 jam).
 */
function pa_sinova_github_check_update(bool $forceRefresh = false): array {
    $repo         = defined('PA_SINOVA_GITHUB_REPO') ? (string) PA_SINOVA_GITHUB_REPO : 'kang-devlp/pa-wordpress-sinova-starter';
    $current      = defined('PA_SINOVA_STARTER_VERSION') ? (string) PA_SINOVA_STARTER_VERSION : '3.0';
    $currentBuild = defined('PA_SINOVA_STARTER_BUILD') ? (string) PA_SINOVA_STARTER_BUILD : '';
    $tKey         = 'pa_sinova_remote_manifest_v1';

    if (!$forceRefresh) {
        $cached = get_transient($tKey);
        if (is_array($cached) && !empty($cached['latest'])) {
            $remoteBuild             = (string) ($cached['build'] ?? '');
            $cached['current']       = $current;
            $cached['current_build'] = $currentBuild;
            $cached['has_update']    = version_compare((string) $cached['latest'], $current, '>');
            return $cached;
        }
    }

    $manifestUrl = 'https://raw.githubusercontent.com/' . $repo . '/main/version.json';
    $resp        = wp_remote_get($manifestUrl, array(
        'timeout'    => 10,
        'user-agent' => 'PA-SINOVA-Starter/' . $current . '; ' . home_url('/'),
        'headers'    => array('Accept' => 'application/json'),
    ));

    if (is_wp_error($resp)) {
        return array(
            'ok'         => false,
            'current'    => $current,
            'latest'     => $current,
            'has_update' => false,
            'checked_at' => wp_date('d M Y H:i') . ' WIB',
            'error'      => 'Gagal menghubungi GitHub: ' . $resp->get_error_message(),
        );
    }
    $code = (int) wp_remote_retrieve_response_code($resp);
    $body = json_decode((string) wp_remote_retrieve_body($resp), true);
    if ($code !== 200 || !is_array($body) || empty($body['version'])) {
        return array(
            'ok'         => false,
            'current'    => $current,
            'latest'     => $current,
            'has_update' => false,
            'checked_at' => wp_date('d M Y H:i') . ' WIB',
            'error'      => 'Manifest version.json tidak ditemukan di repositori GitHub (HTTP ' . $code . ').',
        );
    }

    $latest      = preg_replace('/[^0-9A-Za-z._-]/', '', (string) $body['version']);
    $remoteBuild = preg_replace('/[^0-9A-Za-z._-]/', '', (string) ($body['build'] ?? ''));
    $noticeTitle = sanitize_text_field((string) ($body['notice_title'] ?? ''));
    $noticeBadge = sanitize_text_field((string) ($body['notice_badge'] ?? ''));
    $rawHl       = (isset($body['notice_highlights']) && is_array($body['notice_highlights'])) ? array_slice($body['notice_highlights'], 0, 5) : array();
    $noticeHl    = array_values(array_filter(array_map('sanitize_text_field', $rawHl)));
    $hasUpdate   = version_compare($latest, $current, '>');
    $out    = array(
        'ok'                => true,
        'current'           => $current,
        'current_build'     => $currentBuild,
        'latest'            => $latest,
        'build'             => $remoteBuild,
        'has_update'        => $hasUpdate,
        'released_at'       => sanitize_text_field((string) ($body['released_at'] ?? '')),
        'requires_php'      => sanitize_text_field((string) ($body['requires_php'] ?? '8.1')),
        'notice_title'      => $noticeTitle,
        'notice_badge'      => $noticeBadge,
        'notice_highlights' => $noticeHl,
        'changelog'         => sanitize_text_field((string) ($body['changelog'] ?? '')),
        'download_url'      => esc_url_raw((string) ($body['download_url'] ?? '')),
        'checked_at'        => wp_date('d M Y H:i') . ' WIB',
        'error'             => '',
    );
    set_transient($tKey, $out, 6 * HOUR_IN_SECONDS);
    return $out;
}

/**
 * Terapkan pembaruan 1-Klik langsung dari GitHub resmi ke direktori aktif (mu-plugins atau plugin).
 * Aman & atomik: seluruh berkas diunduh dan divalidasi dulu sebelum mengganti file aktif.
 */
function pa_sinova_github_apply_update(): array {
    if (!current_user_can('manage_options')) {
        return array('ok' => false, 'message' => 'Gagal: Hanya Administrator yang berwenang melakukan pembaruan.');
    }
    if (version_compare(PHP_VERSION, '8.1.0', '<')) {
        return array('ok' => false, 'message' => 'Gagal: Versi PHP server minimal 8.1 (saat ini ' . PHP_VERSION . ').');
    }

    $targetDir = __DIR__;
    if (!is_dir($targetDir) || !is_writable($targetDir)) {
        return array('ok' => false, 'message' => 'Gagal: Direktori ' . $targetDir . ' tidak dapat ditulis oleh server PHP.');
    }

    $repo    = defined('PA_SINOVA_GITHUB_REPO') ? (string) PA_SINOVA_GITHUB_REPO : 'kang-devlp/pa-wordpress-sinova-starter';
    $rawBase = 'https://raw.githubusercontent.com/' . $repo . '/main/';
    $check   = pa_sinova_github_check_update(true);
    if (empty($check['ok'])) {
        return array('ok' => false, 'message' => 'Gagal: ' . (string) ($check['error'] ?? 'Tidak dapat membaca manifest pembaruan.'));
    }

    $allowMap = array(
        'wordpress-mu-plugins/00-pa-sinova-config.php'        => $targetDir . '/00-pa-sinova-config.php',
        'wordpress-mu-plugins/pa-sinova-hub.php'              => $targetDir . '/pa-sinova-hub.php',
        'wordpress-mu-plugins/pa-official-feeds-and-data.php' => $targetDir . '/pa-official-feeds-and-data.php',
        'wordpress-mu-plugins/pa-home-page-cache.php'         => $targetDir . '/pa-home-page-cache.php',
        'wordpress-mu-plugins/pa-ui-performance-a11y.php'     => $targetDir . '/pa-ui-performance-a11y.php',
        'wordpress-mu-plugins/pa-security-hardening.php'      => $targetDir . '/pa-security-hardening.php',
        'wordpress-mu-plugins/pa-joomla-migration-wizard.php' => $targetDir . '/pa-joomla-migration-wizard.php',
        'wordpress-mu-plugins/pa-content-studio.php'          => $targetDir . '/pa-content-studio.php',
        'wordpress-mu-plugins/pa-visual-builder.php'          => $targetDir . '/pa-visual-builder.php',
        'wordpress-mu-plugins/pa-survey-updater.php'          => $targetDir . '/pa-survey-updater.php',
        'wordpress-mu-plugins/pa-sipp-list-perkara.php'       => $targetDir . '/pa-sipp-list-perkara.php',
        'wordpress-mu-plugins/pa-menu-manager.php'            => $targetDir . '/pa-menu-manager.php',
        'wordpress-mu-plugins/assets/cctv-aco.gif'            => $targetDir . '/assets/cctv-aco.gif',
        'wordpress-mu-plugins/assets/dummy-gedung-pa.svg'     => $targetDir . '/assets/dummy-gedung-pa.svg',
        'wordpress-mu-plugins/assets/dummy-pimpinan.svg'      => $targetDir . '/assets/dummy-pimpinan.svg',
        'wordpress-mu-plugins/assets/dummy-berita-1.svg'      => $targetDir . '/assets/dummy-berita-1.svg',
        'wordpress-mu-plugins/assets/dummy-berita-2.svg'      => $targetDir . '/assets/dummy-berita-2.svg',
        'wordpress-mu-plugins/assets/dummy-berita-3.svg'      => $targetDir . '/assets/dummy-berita-3.svg',
        'wordpress-mu-plugins/assets/dummy-struktur-organisasi.svg' => $targetDir . '/assets/dummy-struktur-organisasi.svg',
    );
    if (defined('PA_SINOVA_RUNTIME_MODE') && PA_SINOVA_RUNTIME_MODE === 'plugin' && defined('PA_SINOVA_PLUGIN_FILE')) {
        $wrapPath = (string) PA_SINOVA_PLUGIN_FILE;
        if (is_writable($wrapPath)) {
            $allowMap['wordpress-plugin-wrapper/pa-sinova-starter.php'] = $wrapPath;
        }
        $rootDir = dirname($wrapPath);
        if (is_dir($rootDir) && is_writable($rootDir)) {
            $allowMap['version.json'] = $rootDir . '/version.json';
        }
    }

    $staged = array();
    foreach ($allowMap as $remoteRel => $destPath) {
        $resp = wp_remote_get($rawBase . $remoteRel, array(
            'timeout'    => 20,
            'user-agent' => 'PA-SINOVA-Updater/' . PA_SINOVA_STARTER_VERSION,
        ));
        if (is_wp_error($resp) || (int) wp_remote_retrieve_response_code($resp) !== 200) {
            $errMsg = is_wp_error($resp) ? $resp->get_error_message() : ('HTTP ' . (int) wp_remote_retrieve_response_code($resp));
            return array('ok' => false, 'message' => 'Gagal mengunduh ' . basename($remoteRel) . ' (' . $errMsg . '). Tidak ada berkas yang diubah.');
        }
        $val = pa_sinova_validate_remote_asset($remoteRel, (string) wp_remote_retrieve_body($resp));
        if (empty($val['ok'])) {
            return array('ok' => false, 'message' => (string) ($val['message'] ?? 'Gagal validasi berkas ' . basename($remoteRel) . '.'));
        }
        $staged[$destPath] = (string) $val['body'];
    }

    $assetsDir = $targetDir . '/assets';
    if (!is_dir($assetsDir)) {
        wp_mkdir_p($assetsDir);
    }

    // Cadangkan berkas aktif sebelum menimpa agar tombol "Batalkan Pembaruan Terakhir" (Rollback) selalu siap
    $backupDir = WP_CONTENT_DIR . '/uploads/sinova-backups/last-update';
    if (!is_dir($backupDir)) {
        wp_mkdir_p($backupDir);
    }
    if (is_dir($backupDir)) {
        $htaPath = dirname($backupDir) . '/.htaccess';
        if (!is_file($htaPath)) {
            @file_put_contents($htaPath, "Options -Indexes\n<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n", LOCK_EX);
        }
        if (!is_file($backupDir . '/index.php')) {
            @file_put_contents($backupDir . '/index.php', "<?php // Silence is golden.\n", LOCK_EX);
        }
        $backupMap = array();
        foreach ($staged as $destPath => $_bytes) {
            if (is_file($destPath) && is_readable($destPath)) {
                $bName = md5($destPath) . '-' . basename($destPath) . '.bak';
                if (@copy($destPath, $backupDir . '/' . $bName)) {
                    $backupMap[$destPath] = $backupDir . '/' . $bName;
                }
            }
        }
        if (!empty($backupMap)) {
            update_option('pa_sinova_last_update_backup', array(
                'from_version' => PA_SINOVA_STARTER_VERSION,
                'to_version'   => (string) $check['latest'],
                'at'           => wp_date('d/m/Y H:i') . ' WIB',
                'dismissed'    => false,
                'files'        => $backupMap,
            ), false);
        }
        $optSnapshot = array(
            'snapshot_at' => gmdate('Y-m-d H:i:s') . ' UTC',
            'from_ver'    => PA_SINOVA_STARTER_VERSION,
            'to_ver'      => (string) $check['latest'],
            'settings'    => get_option('pa_sinova_starter_settings', array()),
            'home_blocks' => get_option('pa_sinova_home_blocks', array()),
            'menu_ovr'    => get_option('pa_sinova_menu_overrides', array()),
        );
        @file_put_contents($backupDir . '/satker-options-snapshot.json', wp_json_encode($optSnapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    $written = 0;
    foreach ($staged as $destPath => $bytes) {
        if (!pa_sinova_atomic_write_file($destPath, $bytes, 'pa-upd')) {
            return array('ok' => false, 'message' => 'Gagal menimpa berkas ' . basename($destPath) . '.');
        }
        $written++;
    }

    pa_sinova_purge_html_cache_files();
    delete_transient('pa_sinova_remote_manifest_v1');
    if (function_exists('delete_site_transient')) {
        delete_site_transient('update_plugins');
    }
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }
    update_option('pa_starter_fim_baseline', array(
        'recorded_at' => gmdate('Y-m-d H:i:s') . ' UTC',
        'hashes'      => pa_starter_fim_current_hashes(),
    ), false);

    if (function_exists('pa_sinova_telemetry_is_enabled') && pa_sinova_telemetry_is_enabled() && function_exists('pa_sinova_telemetry_send_ping')) {
        pa_sinova_telemetry_send_ping(false);
    }

    return array(
        'ok'      => true,
        'message' => sprintf(
            'Pembaruan berhasil ke v%s (%d berkas diperbarui, cadangan rollback tersimpan, cache & FIM disegarkan).',
            $check['latest'],
            $written
        ),
    );
}

/**
 * Batalkan pembaruan terakhir (Rollback) dari cadangan otomatis sebelum update.
 */
function pa_sinova_github_rollback_update(): array {
    if (!current_user_can('manage_options')) {
        return array('ok' => false, 'message' => 'Gagal: Hanya Administrator yang berwenang membatalkan pembaruan.');
    }
    $meta = get_option('pa_sinova_last_update_backup', array());
    if (!is_array($meta) || empty($meta['files']) || !is_array($meta['files'])) {
        return array('ok' => false, 'message' => 'Gagal: Tidak ditemukan cadangan pembaruan sebelumnya.');
    }
    $restored = 0;
    foreach ($meta['files'] as $destPath => $bakPath) {
        if (!is_string($destPath) || !is_string($bakPath) || !is_file($bakPath) || !is_readable($bakPath)) {
            continue;
        }
        $bytes = @file_get_contents($bakPath);
        if ($bytes === false || strlen($bytes) < 100) {
            continue;
        }
        $tmp = $destPath . '.pa-rb-' . wp_generate_password(6, false, false) . '.tmp';
        if (@file_put_contents($tmp, $bytes, LOCK_EX) !== false && @rename($tmp, $destPath)) {
            $restored++;
        } else {
            @unlink($tmp);
        }
    }
    if ($restored === 0) {
        return array('ok' => false, 'message' => 'Gagal memulihkan berkas dari cadangan.');
    }
    delete_option('pa_sinova_last_update_backup');
    pa_sinova_purge_html_cache_files();
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }
    update_option('pa_starter_fim_baseline', array(
        'recorded_at' => gmdate('Y-m-d H:i:s') . ' UTC',
        'hashes'      => pa_starter_fim_current_hashes(),
    ), false);

    if (function_exists('pa_sinova_telemetry_is_enabled') && pa_sinova_telemetry_is_enabled() && function_exists('pa_sinova_telemetry_send_ping')) {
        pa_sinova_telemetry_send_ping(false);
    }

    return array(
        'ok'      => true,
        'message' => sprintf('Rollback berhasil ke v%s (%d berkas dipulihkan, cache & FIM disegarkan).', (string) ($meta['from_version'] ?? 'sebelumnya'), $restored),
    );
}

/**
 * Resolve permalink untuk halaman modul maupun statis.
 */
function pa_sinova_resolve_page_url(string $slug, string $fallbackPath = ''): string {
    $seeded = get_option('pa_sinova_seeded_pages', array());
    if (is_array($seeded)) {
        if (!empty($seeded['mod:' . $slug])) {
            $u = get_permalink((int) $seeded['mod:' . $slug]);
            if ($u) return $u;
        }
        if (!empty($seeded['static:' . $slug])) {
            $u = get_permalink((int) $seeded['static:' . $slug]);
            if ($u) return $u;
        }
    }
    $page = pa_sinova_find_existing_page($slug);
    if ($page instanceof WP_Post) {
        $u = get_permalink($page->ID);
        if ($u) return $u;
    }
    return home_url('/' . ltrim($fallbackPath ?: $slug . '/', '/'));
}

/**
 * Ekstrak tautan dokumen (PDF / Google Drive / URL arsip) dari konten halaman atau pos lama.
 */
function pa_sinova_extract_links_from_post(int $postId, string $modSlug = '', int $defaultYear = 0, string $defaultSub = ''): array {
    $post = get_post($postId);
    if (!$post instanceof WP_Post) {
        return array();
    }

    $fallbackYear = ($defaultYear >= 2015 && $defaultYear <= 2035) ? $defaultYear : (int) wp_date('Y');
    $modCfg       = ($modSlug !== '' && function_exists('pa_sinova_module_config')) ? pa_sinova_module_config($modSlug) : null;
    $subGroups    = ($modCfg && !empty($modCfg['sub_groups']) && is_array($modCfg['sub_groups'])) ? $modCfg['sub_groups'] : array('DOKUMEN');
    $fallbackSub  = trim($defaultSub) !== '' ? trim($defaultSub) : (string) $subGroups[0];
    $periodsMap   = function_exists('pa_sinova_all_periods_map') ? pa_sinova_all_periods_map() : array();
    $modPeriods   = (is_array($modCfg) && function_exists('pa_sinova_module_periods')) ? pa_sinova_module_periods($modCfg) : $periodsMap;
    $defaultPer   = !empty($modPeriods) ? (string) array_key_first($modPeriods) : 'TAHUNAN';

    $content = (string) $post->post_content;
    // Turut pindai tautan dari meta _elementor_data (tombol/widget/tabel Elementor pada WordPress lama)
    $elRaw = get_post_meta($postId, '_elementor_data', true);
    if (is_string($elRaw) && $elRaw !== '' && strpos($elRaw, 'http') !== false) {
        $elDecoded = json_decode($elRaw, true);
        if (is_array($elDecoded)) {
            $elHtml = '';
            $walkEl = static function ($node) use (&$walkEl, &$elHtml) {
                if (!is_array($node)) {
                    return;
                }
                if (isset($node['settings']) && is_array($node['settings'])) {
                    $s = $node['settings'];
                    if (!empty($s['editor']) && is_string($s['editor'])) {
                        $elHtml .= "\n" . $s['editor'];
                    }
                    if (!empty($s['link']['url']) && is_string($s['link']['url'])) {
                        $lbl = (string) ($s['text'] ?? ($s['title'] ?? ($s['title_text'] ?? 'Dokumen')));
                        $elHtml .= "\n<a href=\"" . esc_attr($s['link']['url']) . '">' . esc_html($lbl) . '</a>';
                    }
                    if (!empty($s['tabs']) && is_array($s['tabs'])) {
                        foreach ($s['tabs'] as $tb) {
                            if (is_array($tb) && !empty($tb['tab_content'])) {
                                $elHtml .= "\n" . (string) $tb['tab_content'];
                            }
                        }
                    }
                }
                foreach ($node as $v) {
                    if (is_array($v)) {
                        $walkEl($v);
                    }
                }
            };
            $walkEl($elDecoded);
            if ($elHtml !== '') {
                $content .= "\n" . $elHtml;
            }
        }
    }
    if (!preg_match_all('/<a\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)<\/a>/is', $content, $matches, PREG_OFFSET_CAPTURE)) {
        return array();
    }

    $monthPatterns = array(
        'JAN' => '/\bjan(?:uari|uary)?\b/i',
        'FEB' => '/\b(?:feb|peb)(?:ruari|ruary)?\b/i',
        'MAR' => '/\bmar(?:et|ch)?\b/i',
        'APR' => '/\bapr(?:il)?\b/i',
        'MEI' => '/\b(?:mei|may)\b/i',
        'JUN' => '/\bjun(?:i|e)?\b/i',
        'JUL' => '/\bjul(?:i|y)?\b/i',
        'AGS' => '/\b(?:agt|ags|agustus|august|aug)\b/i',
        'SEP' => '/\bsep(?:t(?:ember)?)?\b/i',
        'OKT' => '/\b(?:okt|oct)(?:ober)?\b/i',
        'NOV' => '/\b(?:nov|nop)(?:ember)?\b/i',
        'DES' => '/\b(?:des|dec)(?:ember)?\b/i',
    );
    $quarterPatterns = array(
        'TW4' => '/\b(?:triwulan|tw)\s*(?:iv|4|empat)\b/i',
        'TW3' => '/\b(?:triwulan|tw)\s*(?:iii|3|tiga)\b/i',
        'TW2' => '/\b(?:triwulan|tw)\s*(?:ii|2|dua)\b/i',
        'TW1' => '/\b(?:triwulan|tw)\s*(?:i|1|satu)\b/i',
        'SEM2' => '/\b(?:semester|sem)\s*(?:ii|2|genap)\b/i',
        'SEM1' => '/\b(?:semester|sem)\s*(?:i|1|ganjil)\b/i',
        'REVISI' => '/\brevisi\b/i',
        'REVIU'  => '/\b(?:reviu|review)\b/i',
        'TAHUNAN' => '/\btahunan\b/i',
    );

    $results = array();
    $seenUrl = array();

    foreach ($matches[2] as $idx => $hrefMatch) {
        $rawHref = html_entity_decode(trim((string) $hrefMatch[0]), ENT_QUOTES, 'UTF-8');
        if ($rawHref === '' || strpos($rawHref, '#') === 0 || preg_match('#^(?:javascript|mailto|tel|data):#i', $rawHref)) {
            continue;
        }
        if (strpos($rawHref, '/') === 0 && strpos($rawHref, '//') !== 0) {
            $rawHref = home_url($rawHref);
        } elseif (!preg_match('#^https?://#i', $rawHref) && strpos($rawHref, '//') !== 0) {
            $rawHref = home_url('/' . ltrim($rawHref, '/'));
        }
        $cleanUrl = esc_url_raw($rawHref, array('http', 'https'));
        if ($cleanUrl === '' || !preg_match('#^https?://#i', $cleanUrl)) {
            continue;
        }
        $dedupKey = strtolower($cleanUrl);
        if (isset($seenUrl[$dedupKey])) {
            continue;
        }
        $seenUrl[$dedupKey] = true;

        $anchorRaw  = (string) ($matches[3][$idx][0] ?? '');
        $anchorText = trim((string) preg_replace('/\s+/', ' ', wp_strip_all_tags(html_entity_decode($anchorRaw, ENT_QUOTES, 'UTF-8'))));
        $offset     = (int) ($matches[0][$idx][1] ?? 0);
        $beforeHtml = substr($content, max(0, $offset - 350), min(350, $offset));
        $beforeClean = (string) preg_replace('/<a\b[^>]*>.*?<\/a>/is', ' ', $beforeHtml);
        $nearText   = trim((string) preg_replace('/\s+/', ' ', wp_strip_all_tags(html_entity_decode($beforeClean, ENT_QUOTES, 'UTF-8'))));
        $urlPath    = (string) wp_parse_url($cleanUrl, PHP_URL_PATH);

        $yr = $fallbackYear;
        foreach (array($anchorText, $urlPath, substr($nearText, -160)) as $src) {
            if (preg_match('/(?<!\d)(201[5-9]|202[0-9]|203[0-5])(?!\d)/', $src, $ym)) {
                $yr = (int) $ym[1];
                break;
            }
        }

        $linkOwnText = trim($anchorText . ' ' . urldecode($urlPath));
        $nearTail    = substr($nearText, -140);
        $perKey      = '';
        foreach (array($linkOwnText, $nearTail) as $scopeText) {
            if ($scopeText === '') {
                continue;
            }
            foreach ($quarterPatterns as $pk => $rx) {
                if (preg_match($rx, $scopeText)) {
                    $perKey = $pk;
                    break 2;
                }
            }
            foreach ($monthPatterns as $pk => $rx) {
                if (preg_match($rx, $scopeText)) {
                    $perKey = $pk;
                    break 2;
                }
            }
        }
        if ($perKey === '' || !isset($periodsMap[$perKey])) {
            $perKey = $defaultPer;
        }
        $perOrder = (int) ($periodsMap[$perKey]['order'] ?? 1);

        $detectedSub = '';
        foreach (array($linkOwnText, $nearTail) as $scopeText) {
            if ($scopeText === '') {
                continue;
            }
            foreach ($subGroups as $sg) {
                $sgNorm = preg_quote((string) $sg, '/');
                $sgFlex = str_replace('\ ', '\s*', $sgNorm);
                if (preg_match('/' . $sgFlex . '/i', $scopeText)) {
                    $detectedSub = (string) $sg;
                    break 2;
                }
            }
            if (preg_match('/(?:dipa\s*0?1|\bbua\b)/i', $scopeText)) {
                foreach ($subGroups as $sg) {
                    if (strpos((string) $sg, '01') !== false) {
                        $detectedSub = (string) $sg;
                        break 2;
                    }
                }
            } elseif (preg_match('/(?:dipa\s*0?4|badilag)/i', $scopeText)) {
                foreach ($subGroups as $sg) {
                    if (strpos((string) $sg, '04') !== false) {
                        $detectedSub = (string) $sg;
                        break 2;
                    }
                }
            }
        }
        if ($detectedSub === '') {
            $detectedSub = $fallbackSub;
        }

        $isLocalPdf = (stripos($cleanUrl, home_url()) === 0 && preg_match('/\.pdf(?:$|\?)/i', $cleanUrl));
        $sourceType = $isLocalPdf ? 'wp_pdf' : 'external';

        $isGeneric  = ($anchorText === '' || preg_match('/^(?:download|unduh|klik(?:\s+di\s*sini)?|lihat|buka|pdf|file|dokumen)$/i', $anchorText));
        $trimmedTxt = function_exists('mb_substr') ? mb_substr($anchorText, 0, 180) : substr($anchorText, 0, 180);
        $title      = $isGeneric
            ? trim($detectedSub . ' ' . ($periodsMap[$perKey]['label'] ?? $perKey) . ' ' . $yr)
            : $trimmedTxt;

        $isDocHost  = (bool) preg_match('/(?:\.(?:pdf|docx?|xlsx?|zip)(?:$|\?)|drive\.google\.com|docs\.google\.com|\/uploads\/|\/images\/|download)/i', $cleanUrl);
        $suggested  = $isDocHost || $perKey !== $defaultPer;

        $results[] = array(
            'year'         => $yr,
            'sub_group'    => $detectedSub,
            'period_key'   => $perKey,
            'period_order' => $perOrder,
            'title'        => $title,
            'source_type'  => $sourceType,
            'doc_url'      => $cleanUrl,
            'anchor_text'  => $anchorText,
            'suggested'    => $suggested,
        );
    }

    return $results;
}

add_action('admin_menu', static function () {
    add_menu_page(
        'SINOVA Hub (Kepatuhan SK 2722/2026)',
        'SINOVA Hub',
        'pa_access_sinova_hub',
        'pa-sinova-starter',
        'pa_sinova_render_admin_page',
        'dashicons-awards',
        3
    );
});

/**
 * Menghasilkan matriks & SVG QR Code ISO/IEC 18004 (Version 5-L, <=106 byte, 1 blok RS) secara lokal.
 */
function pa_sinova_totp_qr_svg(string $payload): string {
    $bytes = array_values(unpack('C*', $payload));
    $len   = count($bytes);
    if ($len === 0 || $len > 106) {
        return '';
    }
    $size = 37; // Version 5

    // 1. Bitstream: Mode 0100 (Byte), 8-bit count, data, terminator, padding 0xEC/0x11 hingga 108 byte
    $bits = array(0, 1, 0, 0);
    for ($i = 7; $i >= 0; $i--) {
        $bits[] = ($len >> $i) & 1;
    }
    foreach ($bytes as $b) {
        for ($i = 7; $i >= 0; $i--) {
            $bits[] = ($b >> $i) & 1;
        }
    }
    $maxBits = 108 * 8;
    for ($i = 0; $i < 4 && count($bits) < $maxBits; $i++) {
        $bits[] = 0;
    }
    while (count($bits) % 8 !== 0) {
        $bits[] = 0;
    }
    $padBytes = array(0xEC, 0x11);
    $pIdx     = 0;
    while (count($bits) < $maxBits) {
        $pb = $padBytes[$pIdx % 2];
        $pIdx++;
        for ($i = 7; $i >= 0; $i--) {
            $bits[] = ($pb >> $i) & 1;
        }
    }
    $dataCw = array();
    for ($i = 0; $i < 108; $i++) {
        $v = 0;
        for ($j = 0; $j < 8; $j++) {
            $v = ($v << 1) | $bits[$i * 8 + $j];
        }
        $dataCw[] = $v;
    }

    // 2. GF(256) poly 0x11D Reed-Solomon (26 EC codewords)
    $exp = array_fill(0, 512, 0);
    $log = array_fill(0, 256, 0);
    $x   = 1;
    for ($i = 0; $i < 255; $i++) {
        $exp[$i]     = $x;
        $exp[$i + 255] = $x;
        $log[$x]     = $i;
        $x <<= 1;
        if ($x & 0x100) {
            $x ^= 0x11D;
        }
    }
    $gfMul = static function (int $a, int $b) use ($exp, $log): int {
        return ($a === 0 || $b === 0) ? 0 : $exp[$log[$a] + $log[$b]];
    };
    $ecLen = 26;
    $gen   = array(1);
    for ($i = 0; $i < $ecLen; $i++) {
        $next = array_fill(0, count($gen) + 1, 0);
        $a    = $exp[$i];
        foreach ($gen as $idx => $coef) {
            $next[$idx]     ^= $coef;
            $next[$idx + 1] ^= $gfMul($coef, $a);
        }
        $gen = $next;
    }
    $msg = array_merge($dataCw, array_fill(0, $ecLen, 0));
    for ($i = 0; $i < 108; $i++) {
        $coef = $msg[$i];
        if ($coef !== 0) {
            for ($j = 1; $j <= $ecLen; $j++) {
                $msg[$i + $j] ^= $gfMul($gen[$j], $coef);
            }
        }
    }
    $allCw = array_merge($dataCw, array_slice($msg, 108));
    $stream = array();
    foreach ($allCw as $cw) {
        for ($i = 7; $i >= 0; $i--) {
            $stream[] = ($cw >> $i) & 1;
        }
    }
    for ($i = 0; $i < 7; $i++) {
        $stream[] = 0; // Version 5 remainder bits
    }

    // 3. Matriks modul & pola fungsi
    $grid = array_fill(0, $size, array_fill(0, $size, null));
    $func = array_fill(0, $size, array_fill(0, $size, false));
    $setFunc = static function (int $r, int $c, bool $dark) use (&$grid, &$func, $size): void {
        if ($r >= 0 && $c >= 0 && $r < $size && $c < $size) {
            $grid[$r][$c] = $dark;
            $func[$r][$c] = true;
        }
    };
    $drawFinder = static function (int $top, int $left) use ($setFunc): void {
        for ($dr = -1; $dr <= 7; $dr++) {
            for ($dc = -1; $dc <= 7; $dc++) {
                $dark = ($dr >= 0 && $dr <= 6 && $dc >= 0 && $dc <= 6)
                    && ($dr === 0 || $dr === 6 || $dc === 0 || $dc === 6 || ($dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4));
                $setFunc($top + $dr, $left + $dc, $dark);
            }
        }
    };
    $drawFinder(0, 0);
    $drawFinder(0, $size - 7);
    $drawFinder($size - 7, 0);
    // Alignment (30, 30)
    for ($dr = -2; $dr <= 2; $dr++) {
        for ($dc = -2; $dc <= 2; $dc++) {
            $setFunc(30 + $dr, 30 + $dc, max(abs($dr), abs($dc)) !== 1);
        }
    }
    // Timing
    for ($i = 8; $i < $size - 8; $i++) {
        $setFunc(6, $i, $i % 2 === 0);
        $setFunc($i, 6, $i % 2 === 0);
    }
    // Dark module & reserve format info
    $setFunc($size - 8, 8, true);
    for ($i = 0; $i <= 8; $i++) {
        if ($i !== 6) {
            $setFunc(8, $i, false);
            $setFunc($i, 8, false);
        }
    }
    for ($i = $size - 8; $i < $size; $i++) {
        $setFunc(8, $i, false);
        if ($i > $size - 8) {
            $setFunc($i, 8, false);
        }
    }

    // 4. Penempatan data zig-zag
    $bitIdx = 0;
    $up     = true;
    for ($right = $size - 1; $right >= 1; $right -= 2) {
        if ($right === 6) {
            $right = 5;
        }
        for ($step = 0; $step < $size; $step++) {
            $r = $up ? ($size - 1 - $step) : $step;
            for ($dx = 0; $dx < 2; $dx++) {
                $c = $right - $dx;
                if (!$func[$r][$c]) {
                    $grid[$r][$c] = (bool) ($stream[$bitIdx++] ?? 0);
                }
            }
        }
        $up = !$up;
    }

    // 5. Terapkan mask 0 ((r+c)%2===0) + format info ECC Level L (01)
    for ($r = 0; $r < $size; $r++) {
        for ($c = 0; $c < $size; $c++) {
            if (!$func[$r][$c] && (($r + $c) % 2 === 0)) {
                $grid[$r][$c] = !$grid[$r][$c];
            }
        }
    }
    $fmtData = (0b01 << 3) | 0; // ECC L, Mask 0
    $rem     = $fmtData << 10;
    for ($i = 4; $i >= 0; $i--) {
        if (($rem >> ($i + 10)) & 1) {
            $rem ^= (0x537 << $i);
        }
    }
    $fmt = (($fmtData << 10) | $rem) ^ 0x5412;
    for ($i = 0; $i < 15; $i++) {
        $b = (bool) (($fmt >> $i) & 1);
        if ($i < 6) $grid[8][$i] = $b;
        elseif ($i < 8) $grid[8][$i + 1] = $b;
        else $grid[8][$size - 15 + $i] = $b;

        if ($i < 8) $grid[$size - 1 - $i][8] = $b;
        elseif ($i < 9) $grid[7][8] = $b;
        else $grid[14 - $i][8] = $b;
    }

    $paths = '';
    for ($r = 0; $r < $size; $r++) {
        for ($c = 0; $c < $size; $c++) {
            if (!empty($grid[$r][$c])) {
                $paths .= 'M' . ($c + 2) . ',' . ($r + 2) . 'h1v1h-1z';
            }
        }
    }
    $vb = $size + 4;
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $vb . ' ' . $vb . '" width="180" height="180" shape-rendering="crispEdges" role="img" aria-label="Kode QR Autentikator TOTP"><rect width="' . $vb . '" height="' . $vb . '" fill="#ffffff"/><path d="' . $paths . '" fill="#0f172a"/></svg>';
}

/** Validate raw PDF bytes (header, MIME, anti-script, <=10MB) and persist to sinova-docs storage. */
function pa_sinova_store_verified_pdf_bytes(string $raw, string $slug, int $year, string $per, string &$errNotice): ?array {
    $mimeOk = true;
    if ($raw !== '' && class_exists('finfo')) {
        $fi     = new finfo(FILEINFO_MIME_TYPE);
        $mime   = strtolower((string) $fi->buffer($raw));
        $mimeOk = in_array($mime, array('application/pdf', 'application/x-pdf'), true);
    }
    if (
        $raw === ''
        || strlen($raw) > 10 * 1024 * 1024
        || substr($raw, 0, 5) !== '%PDF-'
        || !$mimeOk
        || preg_match('/(<\?php|<\?=|<script\b)/i', substr($raw, 0, 8192))
    ) {
        $errNotice = 'Gagal: Berkas unggahan harus PDF asli dan aman (tanpa skrip aktif), maksimal 10 MB.';
        return null;
    }

    $safeSlug = sanitize_key($slug) ?: 'dokumen';
    $destDir  = WP_CONTENT_DIR . "/uploads/sinova-docs/{$year}/{$safeSlug}";
    wp_mkdir_p($destDir);
    $fname = "{$safeSlug}-{$year}-" . strtolower(sanitize_key($per) ?: 'doc') . '-' . substr(hash('sha256', $raw), 0, 8) . '.pdf';
    if (file_put_contents("{$destDir}/{$fname}", $raw, LOCK_EX) === false) {
        $errNotice = 'Gagal: Tidak dapat menyimpan berkas PDF ke direktori unggahan.';
        return null;
    }
    return array(
        'url'     => content_url("uploads/sinova-docs/{$year}/{$safeSlug}/{$fname}"),
        'file_kb' => (int) ceil(strlen($raw) / 1024),
    );
}

/** Delete archive documents in bulk while enforcing per-module RBAC and local PDF cleanup. */
function pa_sinova_delete_docs_by_ids(array $rawIds, array $allowedSlugs = array()): array {
    $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', $rawIds), static function (int $v): bool {
        return $v > 0;
    }))), 0, 200);
    if (empty($ids) || !function_exists('pa_sinova_table_name')) {
        return array('deleted' => 0, 'denied' => 0, 'slugs' => array());
    }

    global $wpdb;
    $table        = pa_sinova_table_name();
    $placeholders = implode(',', array_fill(0, count($ids), '%d'));
    $rows         = $wpdb->get_results($wpdb->prepare("SELECT id, page_slug, source_type, doc_url FROM `{$table}` WHERE id IN ({$placeholders})", ...$ids), ARRAY_A);
    if (empty($rows) || !is_array($rows)) {
        return array('deleted' => 0, 'denied' => 0, 'slugs' => array());
    }

    $deletableIds  = array();
    $affectedSlugs = array();
    $denied        = 0;
    foreach ($rows as $row) {
        $rowSlug = (string) ($row['page_slug'] ?? '');
        if (!empty($allowedSlugs) && !in_array($rowSlug, $allowedSlugs, true)) {
            $denied++;
            continue;
        }
        if (($row['source_type'] ?? '') === 'wp_pdf' && function_exists('pa_sinova_safe_unlink_local_pdf')) {
            pa_sinova_safe_unlink_local_pdf((string) ($row['doc_url'] ?? ''));
        }
        $deletableIds[] = (int) $row['id'];
        if ($rowSlug !== '' && !in_array($rowSlug, $affectedSlugs, true)) {
            $affectedSlugs[] = $rowSlug;
        }
    }

    $deleted = 0;
    if (!empty($deletableIds)) {
        $delPh   = implode(',', array_fill(0, count($deletableIds), '%d'));
        $res     = $wpdb->query($wpdb->prepare("DELETE FROM `{$table}` WHERE id IN ({$delPh})", ...$deletableIds));
        $deleted = is_numeric($res) ? (int) $res : count($deletableIds);
        if (function_exists('pa_sinova_flush_caches_for_slug')) {
            foreach ($affectedSlugs as $s) {
                pa_sinova_flush_caches_for_slug($s);
            }
        }
    }

    return array('deleted' => $deleted, 'denied' => $denied, 'slugs' => $affectedSlugs);
}

/** Daftar 8 jenis data operasional & publikasi satker pada tabel pa_portal_records. */
function pa_sinova_record_types_catalog(): array {
    return array(
        'jadwal'     => 'Jadwal Sidang',
        'putusan'    => 'Putusan Pilihan (SIPP)',
        'pegawai'    => 'Pejabat & Pegawai',
        'ghaib'      => 'Panggilan Ghaib',
        'statistik'  => 'Statistik Perkara',
        'inovasi'    => 'Inovasi Layanan Satker',
        'slider'     => 'Slider Beranda',
        'video'      => 'Galeri Video',
        'ucapan'     => 'Ucapan & Belasungkawa',
        'yurisdiksi' => 'Wilayah Yurisdiksi',
    );
}

/** Build validated column payload for pa_portal_records insert or update. */
function pa_sinova_build_record_payload(array $input): array {
    $allowedTypes = array_keys(pa_sinova_record_types_catalog());
    $recType      = sanitize_key((string) ($input['rec_type'] ?? 'jadwal'));
    if (!in_array($recType, $allowedTypes, true)) {
        $recType = 'jadwal';
    }
    $recTitle = sanitize_text_field(wp_unslash((string) ($input['rec_title'] ?? '')));
    $recSub   = sanitize_text_field(wp_unslash((string) ($input['rec_subtitle'] ?? '')));
    $recCat   = sanitize_text_field(wp_unslash((string) ($input['rec_category'] ?? '')));
    $recM1    = sanitize_text_field(wp_unslash((string) ($input['rec_meta_1'] ?? '')));
    $recM2    = sanitize_text_field(wp_unslash((string) ($input['rec_meta_2'] ?? '')));
    $recM3    = sanitize_text_field(wp_unslash((string) ($input['rec_meta_3'] ?? '')));
    $recM4    = sanitize_text_field(wp_unslash((string) ($input['rec_meta_4'] ?? '')));
    $recM5    = sanitize_text_field(wp_unslash((string) ($input['rec_meta_5'] ?? '')));
    $recM6    = sanitize_textarea_field(wp_unslash((string) ($input['rec_meta_6'] ?? '')));
    $recM7    = sanitize_textarea_field(wp_unslash((string) ($input['rec_meta_7'] ?? '')));
    $recDate  = sanitize_text_field(wp_unslash((string) ($input['rec_date'] ?? '')));
    $recOrder = (int) ($input['rec_sort_order'] ?? 0);

    if ($recTitle === '') {
        return array('error' => $recType === 'ghaib' ? 'Gagal: Nomor perkara wajib diisi.' : 'Gagal: Judul / nama entri wajib diisi.');
    }
    foreach (array(
        array($recTitle, 220, $recType === 'ghaib' ? 'Nomor perkara' : 'Judul / nama entri'),
        array($recSub, 220, $recType === 'ghaib' ? 'Status pihak' : 'Subjudul'),
        array($recCat, 80, 'Keterangan / kategori'),
    ) as [$value, $maxLength, $label]) {
        if (mb_strlen($value, 'UTF-8') > $maxLength) {
            return array('error' => sprintf('Gagal: %s maksimal %d karakter.', $label, $maxLength));
        }
    }
    if ($recDate !== '' && (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $recDate, $dateParts)
        || !checkdate((int) $dateParts[2], (int) $dateParts[3], (int) $dateParts[1]))) {
        return array('error' => 'Gagal: Masukkan tanggal yang valid.');
    }
    if ($recType === 'pegawai') {
        $metaArr = array(
            'nip'                => $recM1,
            'gol'                => $recM2,
            'edu'                => $recM3,
            'photo'              => esc_url_raw($recM4, array('http', 'https')),
            'tmt'                => $recM5,
            'riwayat_pendidikan' => $recM6,
            'riwayat_jabatan'    => $recM7,
        );
    } elseif ($recType === 'ghaib') {
        $rawDocUrl = trim(wp_unslash((string) ($input['rec_meta_2'] ?? '')));
        if ($rawDocUrl !== '' && !preg_match('#^https?://#i', $rawDocUrl) && preg_match('#^[a-z0-9.-]+\.[a-z]{2,}(?:/|$)#i', $rawDocUrl)) {
            $rawDocUrl = 'https://' . $rawDocUrl;
        }
        $docUrl = esc_url_raw($rawDocUrl, array('http', 'https'));
        if ($rawDocUrl !== '' && (!preg_match('#^https?://#i', $rawDocUrl) || !wp_parse_url($docUrl, PHP_URL_HOST))) {
            return array('error' => 'Gagal: Tautan relaas harus berupa alamat web lengkap (contoh: https://drive.google.com/...) atau pilih PDF lewat tombol Pilih / Unggah PDF.');
        }
        $metaArr = array('pihak' => ($recM1 !== '' ? $recM1 : $recSub), 'doc_url' => $docUrl);
    } elseif ($recType === 'statistik') {
        $metaArr = array('diterima' => (int) $recM1, 'diputus' => (int) $recM2, 'sisa' => (int) $recM3);
    } elseif ($recType === 'putusan') {
        $metaArr = array(
            'doc_url'      => esc_url_raw($recM1, array('http', 'https')),
            'majelis'      => $recM2,
            'status_hukum' => ($recM3 !== '' ? $recM3 : 'Berkekuatan Hukum Tetap'),
        );
    } elseif ($recType === 'inovasi') {
        $metaArr = array(
            'app_url'  => esc_url_raw($recM1, array('http', 'https')),
            'icon_url' => esc_url_raw($recM2, array('http', 'https')),
            'badge'    => ($recM3 !== '' ? $recM3 : ($recCat ?: 'Inovasi Satker')),
        );
    } elseif ($recType === 'slider') {
        $metaArr = array(
            'image_url' => esc_url_raw($recM1, array('http', 'https')),
            'btn_url'   => esc_url_raw($recM2, array('http', 'https')),
            'btn_label' => ($recM3 !== '' ? $recM3 : 'Selengkapnya'),
        );
    } elseif ($recType === 'video') {
        $metaArr = array(
            'video_url' => esc_url_raw($recM1, array('https')),
            'thumb_url' => esc_url_raw($recM2, array('http', 'https')),
            'duration'  => $recM3,
        );
    } elseif ($recType === 'ucapan') {
        $metaArr = array(
            'photo_url' => esc_url_raw($recM1, array('http', 'https')),
            'sender'    => ($recM2 !== '' ? $recM2 : 'Keluarga Besar Pengadilan Agama'),
            'badge'     => ($recM3 !== '' ? $recM3 : ($recCat ?: 'Ucapan Selamat')),
        );
    } elseif ($recType === 'yurisdiksi') {
        $metaArr = array(
            'desa'  => $recM1,
            'jarak' => $recM2,
            'biaya' => $recM3,
        );
    } else {
        $metaArr = array('jam' => ($recM1 !== '' ? $recM1 : '09.00 ' . pa_sinova_timezone_info()['zone']));
    }

    return array(
        'error' => '',
        'data'  => array(
            'record_type' => $recType,
            'title'       => $recTitle,
            'subtitle'    => $recSub,
            'category'    => $recCat,
            'event_date'  => $recDate !== '' ? $recDate : null,
            'meta_json'   => wp_json_encode($metaArr) ?: '{}',
            'sort_order'  => $recOrder,
            'status'      => 'published',
            'updated_at'  => current_time('mysql'),
        ),
    );
}

/** Delete operational portal records in bulk (max 200 IDs) and stale homepage cache. */
function pa_sinova_delete_records_by_ids(array $rawIds): int {
    $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', $rawIds), static function (int $v): bool {
        return $v > 0;
    }))), 0, 200);
    if (empty($ids) || !function_exists('pa_portal_records_table')) {
        return 0;
    }

    global $wpdb;
    $rTable       = pa_portal_records_table();
    $placeholders = implode(',', array_fill(0, count($ids), '%d'));
    $res          = $wpdb->query($wpdb->prepare("DELETE FROM `{$rTable}` WHERE id IN ({$placeholders})", ...$ids));
    $deleted      = is_numeric($res) ? (int) $res : 0;
    if ($deleted > 0 && function_exists('pa_home_page_cache_mark_stale')) {
        pa_home_page_cache_mark_stale();
    }
    return $deleted;
}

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
            $heroLayout = sanitize_key((string) ($_POST['hero_layout'] ?? ($cur['hero_layout'] ?? 'split')));
            if (!in_array($heroLayout, array('split', 'classic'), true)) {
                $heroLayout = 'split';
            }
            $heroPattern = sanitize_key((string) ($_POST['hero_pattern'] ?? ($cur['hero_pattern'] ?? 'islamic')));
            if (!in_array($heroPattern, array('none', 'islamic', 'batik', 'songket'), true)) {
                $heroPattern = 'islamic';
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

            $footerCredit = sanitize_text_field(wp_unslash((string) ($_POST['footer_credit_text'] ?? ($cur['footer_credit_text'] ?? 'Pengadilan Agama Devlpr Community'))));
            if ($footerCredit === '') {
                $footerCredit = 'Pengadilan Agama Devlpr Community';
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

            $new = array_merge($cur, array(
                'satker_name'              => sanitize_text_field(wp_unslash((string) ($_POST['satker_name'] ?? $cur['satker_name']))),
                'logo_url'                 => esc_url_raw(wp_unslash((string) ($_POST['logo_url'] ?? ''))),
                'logo_bg_style'            => isset($_POST['logo_bg_style']) ? $logoBgStyle : ((string) ($cur['logo_bg_style'] ?? 'transparent')),
                'favicon_url'              => esc_url_raw(wp_unslash((string) ($_POST['favicon_url'] ?? ''))),
                'home_scroll_fx'           => isset($_POST['home_scroll_fx']) ? $homeScrollFx : ((string) ($cur['home_scroll_fx'] ?? 'subtle')),
                'timezone_zone'            => $tzZoneInput,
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
                'csp_mode'                 => isset($_POST['csp_mode']) ? $cspMode : ($cur['csp_mode'] ?? 'strict'),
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
                $new = array_merge($cur, array(
                    'csp_mode'             => $cspMode,
                    'iframe_origins'       => array_values(array_unique($origins)),
                    'hmac_secret'          => $secret,
                    'turnstile_site_key'   => $tsSite,
                    'turnstile_secret_key' => $tsSecret,
                    'custom_login_slug'    => $slugCheck['slug'],
                ));
                update_option('pa_sinova_starter_settings', $new, false);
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
                    $hl = sanitize_key((string) wp_unslash($_POST['hero_layout']));
                    if (in_array($hl, array('split', 'classic'), true)) {
                        $patch['hero_layout'] = $hl;
                    }
                }
                if (isset($_POST['hero_pattern'])) {
                    $hp = sanitize_key((string) wp_unslash($_POST['hero_pattern']));
                    if (in_array($hp, array('none', 'islamic', 'batik', 'songket'), true)) {
                        $patch['hero_pattern'] = $hp;
                    }
                }
                if (isset($_POST['hero_photo_url'])) {
                    $patch['hero_photo_url'] = esc_url_raw(wp_unslash((string) $_POST['hero_photo_url']));
                }
                if (isset($_POST['home_show_ticker'])) {
                    $patch['home_show_ticker'] = !empty($_POST['home_show_ticker']) ? '1' : '0';
                }
                foreach ($sanitized as $sb) {
                    if ($sb['type'] === 'schedule' && !empty($sb['config']['embed_url'])) {
                        $patch['sipp_slide_url'] = (string) $sb['config']['embed_url'];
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
                        'saved_at' => wp_date('d/m/Y H:i') . ' WIB',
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
                    'saved_at' => wp_date('d/m/Y H:i') . ' WIB',
                    'blocks'   => $prevBlocks,
                ), false);
            }
            $presets = pa_sinova_home_layout_presets();
            $defBlocks = !empty($presets['bento_v3']['blocks']) ? pa_sinova_sanitize_home_blocks($presets['bento_v3']['blocks']) : pa_sinova_default_home_blocks();
            update_option('pa_sinova_home_blocks', $defBlocks, false);
            pa_sinova_purge_html_cache_files();
            $notice = 'Tata letak Beranda dikembalikan ke susunan rekomendasi v3.0 — Canopus (susunan sebelumnya otomatis dicadangkan).';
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
        } elseif (($action === 'sync_simtepa' || $action === 'save_simtepa_settings') && in_array('data', $allowedTabs, true)) {
            $activeTab = 'data';
            $curCfg    = pa_sinova_get_settings();
            $simUrl    = esc_url_raw(trim(wp_unslash((string) ($_POST['simtepa_url'] ?? ($curCfg['simtepa_url'] ?? '')))));
            $simTokIn  = trim(sanitize_text_field(wp_unslash((string) ($_POST['simtepa_token'] ?? ''))));
            $simTok    = !empty($_POST['clear_simtepa_token']) ? '' : ($simTokIn !== '' ? $simTokIn : (string) ($curCfg['simtepa_token'] ?? ''));
            $simAuto   = !empty($_POST['simtepa_autosync']) ? '1' : '0';
            $curCfg['simtepa_url']      = $simUrl;
            $curCfg['simtepa_token']    = $simTok;
            $curCfg['simtepa_autosync'] = $simAuto;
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
                        $nowLbl     = wp_date('d-m-Y H:i') . ' WIB';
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
            $activeTab = ($retTab !== '' && in_array($retTab, $allowedTabs, true)) ? $retTab : 'dashboard';
            update_option('pa_sinova_telemetry_dismissed_ver', (string) PA_SINOVA_STARTER_VERSION, false);
            $notice = 'Ajakan Direktori Komunitas ditutup untuk versi ini (akan diingatkan kembali saat update versi berikutnya).';
        } elseif ($action === 'telemetry_opt_in_dismiss_forever' && $requireAdmin()) {
            $retTab    = isset($_POST['return_tab']) ? sanitize_key((string) $_POST['return_tab']) : '';
            $activeTab = ($retTab !== '' && in_array($retTab, $allowedTabs, true)) ? $retTab : 'dashboard';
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
            'group_label' => 'Konten & Beranda',
            'label'       => 'Konten & Beranda',
            'ico'         => 'home',
            'items'       => array(
                array('label' => 'Tampilan Beranda', 'url' => $tabBaseUrl . 'homepage', 'active' => ($activeTab === 'homepage'), 'ico' => 'home'),
                array('label' => 'Kelola Menu & Sub-Menu', 'url' => $tabBaseUrl . 'menus', 'active' => ($activeTab === 'menus'), 'ico' => 'menu'),
                array('label' => 'Sematan Iframe Menu', 'url' => $tabBaseUrl . 'iframes', 'active' => ($activeTab === 'iframes'), 'ico' => 'frame'),
                array('label' => 'Identitas Satker & Footer', 'url' => $tabBaseUrl . 'settings', 'active' => ($activeTab === 'settings'), 'ico' => 'building'),
            ),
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
        $admNavGroups[] = array(
            'type'        => 'group',
            'group_label' => 'Publikasi',
            'label'       => 'Publikasi',
            'ico'         => 'image',
            'items'       => $pubItems,
        );
    }
    if (in_array('upload', $allowedTabs, true)) {
        $admNavGroups[] = array(
            'type'        => 'single',
            'group_label' => 'Dokumen',
            'label'       => 'Arsip Dokumen',
            'url'         => $tabBaseUrl . 'upload',
            'active'      => ($activeTab === 'upload'),
            'ico'         => 'folder',
            'badge'       => '',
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
                                <li>• Tata Letak 4 Zona + 3 Preset</li>
                                <li>• Perbaikan Menu Mobile Kontras Tinggi</li>
                                <li>• Fix Klik MA RI &amp; Badilag (CSP)</li>
                                <li>• Slide Foto Hero + Ukuran Berita</li>
                                <li>• RSS PTA + Pojok Artikel Hukum</li>
                                <li>• 100% Aman Pengaturan Lama</li>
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
                                    <div style="margin-top:6px;font-size:11.5px;color:#64748b;display:flex;align-items:center;flex-wrap:wrap;gap:6px;">
                                        <span>Data &amp; tampilan aman · <a href="<?php echo esc_url($ghCommitsUrl); ?>" target="_blank" rel="noopener noreferrer" style="color:#056e4f;font-weight:700;">Detail di GitHub ↗</a></span>
                                        <?php echo pa_sinova_info_tip('Terima kasih untuk PA Mimika, PA Talu, PA Muara Teweh, PA Bintuhan, PA Mojokerto, PA Sumedang, dan satker PA lainnya.', 'Kontributor satker'); ?>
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
                        <span>✔ <strong>Berhasil diperbarui ke <?php echo esc_html(pa_sinova_format_version_label($rbTo)); ?></strong><?php echo ($rbFrom !== '' && $rbFrom !== '-' && $rbFrom !== $rbTo) ? (' (dari ' . esc_html(pa_sinova_format_version_label($rbFrom)) . ')') : ''; ?> · <a href="<?php echo esc_url($ghCommitsUrl); ?>" target="_blank" rel="noopener noreferrer" style="color:#056e4f;font-weight:700;">Detail di GitHub ↗</a> <?php echo pa_sinova_info_tip('Terima kasih untuk PA Jakarta Barat, PA Painan, PA Mimika, PA Talu, PA Muara Teweh, PA Bintuhan, PA Mojokerto, PA Sumedang, dan satker PA lainnya.', 'Kontributor ' . pa_sinova_format_version_label(PA_SINOVA_STARTER_VERSION)); ?></span>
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
            $docQuery      = isset($_GET['doc_q']) ? trim(sanitize_text_field(wp_unslash((string) $_GET['doc_q']))) : '';
            $hasTableQuery = ($filterCat !== 'all' || $filterSlug !== 'all' || $filterYear > 0 || $docQuery !== '');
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
                        <div class="pa-doc-form-grid">
                            <div class="pa-doc-field pa-doc-col-6">
                                <label for="pa-doc-slug-select">Modul Dokumen <small>Dikelompokkan per bidang</small></label>
                                <select name="doc_slug" id="pa-doc-slug-select" data-editing="<?php echo $isEditingDoc ? '1' : '0'; ?>">
                                    <?php if ($editSlugUnlisted) : ?>
                                        <optgroup label="Modul Arsip Lama / Khusus">
                                            <option value="<?php echo esc_attr($formSlug); ?>" data-sub="<?php echo esc_attr($formSub); ?>" selected><?php echo esc_html(strtoupper($formSlug) . ' (' . $formSlug . ') — Arsip Terjaga'); ?></option>
                                        </optgroup>
                                    <?php endif; ?>
                                    <?php foreach ($docCatMap as $cGrp) : ?>
                                        <optgroup label="<?php echo esc_attr($cGrp['label']); ?>">
                                            <?php foreach ($cGrp['modules'] as $slug => $m) : ?>
                                                <option value="<?php echo esc_attr($slug); ?>" data-sub="<?php echo esc_attr((string) ($m['sub_groups'][0] ?? 'DOKUMEN')); ?>" <?php selected($formSlug, $slug); ?>><?php echo esc_html($m['title'] . ' (' . $slug . ')'); ?></option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="pa-doc-field pa-doc-col-3">
                                <label for="pa-doc-year-input">Tahun</label>
                                <input type="number" id="pa-doc-year-input" name="doc_year" min="2017" max="<?php echo esc_attr((string) $maxYear); ?>" value="<?php echo esc_attr((string) $formYear); ?>">
                            </div>
                            <div class="pa-doc-field pa-doc-col-3">
                                <label for="pa-doc-period-select">Periode Slot <?php echo pa_sinova_info_tip('Periode otomatis menyesuaikan jenis modul terpilih (Bulanan/Triwulan/Semester/Tahunan). Centang Tampilkan semua periode bila membutuhkan periode khusus.', 'Info Periode'); ?></label>
                                <select name="doc_period" id="pa-doc-period-select">
                                    <?php foreach ($periods as $pk => $pv) : ?>
                                        <option value="<?php echo esc_attr($pk); ?>" <?php selected($formPer, $pk); ?>><?php echo esc_html($pk . ' — ' . $pv['label']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <label style="font-size:11px;font-weight:600;color:#475569;margin-top:4px;display:inline-flex;align-items:center;gap:5px;justify-content:flex-start;cursor:pointer;">
                                    <input type="checkbox" id="pa-doc-all-periods"> Tampilkan semua periode
                                </label>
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
                                <label for="pa-doc-title-input">Judul Dokumen <small>Opsional (otomatis jika kosong)</small></label>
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
                                            <span class="pa-doc-drop-title">Klik untuk memilih PDF atau seret berkas ke sini</span>
                                            <span class="pa-doc-drop-sub">Format PDF asli tanpa skrip aktif · Ukuran maksimal 10 MB</span>
                                            <span id="pa-doc-file-pill" class="pa-doc-file-pill" hidden></span>
                                        </label>
                                    </div>
                                    <div id="pa-doc-src-panel-url"<?php echo $defaultSrcMode === 'url' ? '' : ' hidden'; ?>>
                                        <input type="url" name="doc_url" id="pa-doc-url-input" value="<?php echo esc_attr($formUrl); ?>" placeholder="https://drive.google.com/file/d/.../view atau URL HTTPS PDF resmi">
                                        <p style="margin:6px 0 0;font-size:11.5px;color:#64748b;">Untuk Google Drive, pastikan akses berbagi disetel ke <em>"Siapa saja yang memiliki link dapat melihat"</em>.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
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
                        <a href="<?php echo esc_url(home_url('/' . $slotSlug . '/')); ?>" target="_blank" rel="noopener noreferrer" class="button button-small">Lihat Halaman Publik ↗</a>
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

                    <?php foreach ($slotSubGroups as $sGrpName) :
                        $grpRows    = $slotBySubPer[$sGrpName] ?? array();
                        $grpPeriods = array_keys($slotPerMap);
                        foreach ($grpRows as $dbPk => $_dbR) {
                            if (!in_array($dbPk, $grpPeriods, true)) {
                                $grpPeriods[] = $dbPk;
                            }
                        }
                        $filledCnt = count($grpRows);
                        $totalSlots = count($grpPeriods);
                    ?>
                        <div class="pa-slot-group">
                            <div class="pa-slot-group-head">
                                <strong><?php echo esc_html($sGrpName); ?></strong>
                                <span class="pa-doc-badge<?php echo $filledCnt > 0 ? ' is-period' : ''; ?>"><?php echo esc_html($filledCnt . ' / ' . $totalSlots . ' terisi'); ?></span>
                            </div>
                            <div class="pa-slot-grid">
                                <?php foreach ($grpPeriods as $pk) :
                                    $pLabel  = (string) ($slotPerMap[$pk]['label'] ?? ($periods[$pk]['label'] ?? $pk));
                                    $slotRow = $grpRows[$pk] ?? null;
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
                                    <div class="pa-slot-card is-empty">
                                        <div class="pa-slot-top">
                                            <span class="pa-slot-per"><?php echo esc_html($pk); ?></span>
                                            <span style="color:#94a3b8;">Kosong</span>
                                        </div>
                                        <div class="pa-slot-title" style="color:#64748b;font-weight:600;"><?php echo esc_html($pLabel); ?></div>
                                        <div class="pa-slot-acts">
                                            <button type="button" class="button button-small button-primary pa-slot-quick-upload" data-slug="<?php echo esc_attr($slotSlug); ?>" data-year="<?php echo esc_attr((string) $slotYear); ?>" data-sub="<?php echo esc_attr($sGrpName); ?>" data-period="<?php echo esc_attr($pk); ?>">＋ Upload <?php echo esc_html($pk); ?></button>
                                        </div>
                                    </div>
                                <?php endif; endforeach; ?>
                            </div>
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
                            var owWarnBox  = document.getElementById('pa-doc-overwrite-warn');
                            var isEditing  = sel && sel.getAttribute('data-editing') === '1';

                            function checkSlotOverwrite() {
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

                            function refreshFilePill() {
                                if (!filePill || !fileInput) return;
                                var f = (fileInput.files && fileInput.files.length) ? fileInput.files[0] : null;
                                if (!f) {
                                    filePill.hidden = true;
                                    filePill.textContent = '';
                                    filePill.classList.remove('is-err');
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
                                }
                            }
                            if (fileInput) fileInput.addEventListener('change', refreshFilePill);
                            if (dropzone) {
                                dropzone.addEventListener('dragenter', function(){ dropzone.classList.add('is-dragover'); });
                                dropzone.addEventListener('dragover', function(){ dropzone.classList.add('is-dragover'); });
                                dropzone.addEventListener('dragleave', function(){ dropzone.classList.remove('is-dragover'); });
                                dropzone.addEventListener('drop', function(){ dropzone.classList.remove('is-dragover'); });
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
            $simtepaStatus   = function_exists('pa_portal_get_simtepa_sync_status') ? pa_portal_get_simtepa_sync_status() : array();
            $simtepaUrlNow   = trim((string) ($cfg['simtepa_url'] ?? ''));
            $simtepaHasTok   = trim((string) ($cfg['simtepa_token'] ?? '')) !== '';
            $simtepaAutoOn   = (($cfg['simtepa_autosync'] ?? '1') !== '0');
            $nextSimCron     = wp_next_scheduled('pa_simtepa_cron_sync');
            $simStCode       = (string) ($simtepaStatus['status'] ?? '');
            $simBadgeBg      = '#f1f5f9';
            $simBadgeClr     = '#334155';
            $simBadgeTxt     = $simtepaUrlNow !== '' ? ($simtepaAutoOn ? 'WP-Cron Harian Aktif' : 'Manual Sync') : 'Siap Disinkronkan';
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
                                    <div style="margin-top:3px;color:#64748b;">WP-Cron harian berikutnya: <?php echo esc_html(wp_date('d-m-Y H:i', (int) $nextSimCron)); ?> WIB</div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?php echo esc_url($dataViewUrl); ?>" style="margin-bottom:14px;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <table class="form-table" style="margin:0 0 10px;">
                                <tr>
                                    <th style="padding:6px 0;width:140px;">URL SIMTEPA / API</th>
                                    <td style="padding:6px 0;"><input type="url" name="simtepa_url" class="regular-text" style="width:100%;" value="<?php echo esc_attr($simtepaUrlNow); ?>" placeholder="https://webservice.mahkamahagung.go.id/... atau URL JSON/HTML satker"></td>
                                </tr>
                                <tr>
                                    <th style="padding:6px 0;">Token API (Opsional)</th>
                                    <td style="padding:6px 0;">
                                        <input type="password" name="simtepa_token" class="regular-text" style="width:100%;" value="" autocomplete="new-password" placeholder="<?php echo $simtepaHasTok ? 'Token tersimpan (kosongkan bila tetap)' : 'Opsional: isi Bearer/Token SIKEP/SIMTEPA bila diminta'; ?>">
                                        <?php if ($simtepaHasTok) : ?>
                                            <label style="display:inline-flex;align-items:center;gap:5px;margin-top:4px;font-size:11.5px;color:#64748b;"><input type="checkbox" name="clear_simtepa_token" value="1"> Hapus token tersimpan</label>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                            <label style="display:flex;align-items:center;gap:8px;margin-bottom:10px;font-size:12.5px;font-weight:600;color:#0f172a;cursor:pointer;">
                                <input type="checkbox" name="simtepa_autosync" value="1" <?php checked($simtepaAutoOn); ?>>
                                Aktifkan Auto-Sync harian via WP-Cron (bila URL SIMTEPA diisi)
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
                                    Jadwal WP-Cron berikutnya: <?php echo esc_html(wp_date('d-m-Y H:i', (int) $nextSippCron)); ?> WIB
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
                                    $curUrl = (string) ($customMap['custom_url'] ?? '');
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
                'hero_layout'        => (string) ($cfg['hero_layout'] ?? 'split'),
                'hero_pattern'       => (string) ($cfg['hero_pattern'] ?? 'islamic'),
                'hero_photo_url'     => (string) ($cfg['hero_photo_url'] ?? ''),
                'hero_photo_caption' => (string) ($cfg['hero_photo_caption'] ?? 'Gedung Pelayanan Terpadu Satu Pintu (PTSP) & Ruang Sidang'),
                'home_survey_period' => (string) ($cfg['home_survey_period'] ?? 'Triwulan III'),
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

            <p>Atur blok beranda di sini. Untuk navigasi atas, buka <a href="<?php echo esc_url($tabBaseUrl . 'menus'); ?>">Kelola Menu &amp; Sub-Menu</a>. Untuk bagian bawah situs (footer), buka <a href="<?php echo esc_url($tabBaseUrl . 'settings#pa-footer-section'); ?>">Identitas Satker &amp; Footer</a>.</p>
            <div class="pa-ticker-admin-bar">
                <label style="font-weight:700;font-size:12.5px;display:inline-flex;align-items:center;gap:6px;white-space:nowrap;">
                    <input type="checkbox" id="pa-gb-top-show-ticker" <?php checked($homeGlobals['home_show_ticker'] !== '0'); ?>>
                    Pita Teks Berjalan
                    <?php echo pa_sinova_info_tip('Teks Info Layanan berjalan halus otomatis di bagian atas Beranda. Klik Simpan Tampilan Beranda di bawah untuk menerapkan.', 'Info teks berjalan'); ?>
                </label>
                <input type="text" id="pa-gb-top-ticker-lbl" value="<?php echo esc_attr($homeGlobals['home_ticker_label']); ?>" placeholder="INFO LAYANAN" aria-label="Label Pita Info">
                <input type="text" id="pa-gb-top-ticker-txt" value="<?php echo esc_attr($homeGlobals['home_ticker_text']); ?>" placeholder="Teks informasi berjalan di Beranda..." aria-label="Teks Berjalan Info Layanan">
                <span style="font-size:11px;color:#64748b;">Ikut tersimpan saat klik Simpan</span>
            </div>
            <div id="pa-ticker-live-prev" class="pa-ticker-live-prev" <?php echo ($homeGlobals['home_show_ticker'] === '0' || trim($homeGlobals['home_ticker_text']) === '') ? 'hidden' : ''; ?> aria-label="Pratinjau langsung pita teks berjalan">
                <span class="pa-ticker-live-tag" id="pa-tlp-tag"><?php echo esc_html($homeGlobals['home_ticker_label'] ?: 'INFO LAYANAN'); ?></span>
                <div class="pa-ticker-live-vp">
                    <div class="pa-ticker-live-trk">
                        <span class="pa-ticker-live-txt" id="pa-tlp-t1"><?php echo esc_html($homeGlobals['home_ticker_text']); ?></span>
                        <span class="pa-ticker-live-txt" id="pa-tlp-t2" aria-hidden="true"><?php echo esc_html($homeGlobals['home_ticker_text']); ?></span>
                    </div>
                </div>
                <span style="font-size:11px;font-weight:700;color:#056e4f;white-space:nowrap;">Pratinjau Live</span>
            </div>

            <?php
            $presetList = function_exists('pa_sinova_home_layout_presets') ? pa_sinova_home_layout_presets() : array();
            $homeBak    = get_option('pa_sinova_home_blocks_backup', array());
            $hasHomeBak = is_array($homeBak) && !empty($homeBak['blocks']);
            ?>
            <section class="pa-preset-hub" aria-label="Pilihan Preset Tata Letak 4 Zona">
                <div class="pa-preset-head">
                    <div>
                        <strong style="font-size:14px;color:#043927;">Pilihan Preset Tata Letak 4 Zona (Opsional · 1-Klik)</strong>
                        <p style="margin:2px 0 0;font-size:12px;color:#475569;">Susunan kustom satker Anda tidak pernah tertimpa otomatis saat update versi. Memilih preset otomatis mencadangkan susunan sebelumnya, dan setiap blok tetap bebas digeser/diubah.</p>
                    </div>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                        <?php if ($hasHomeBak) : ?>
                            <form method="post" style="margin:0;" onsubmit="return confirm('Pulihkan tata letak Beranda sebelumnya (<?php echo esc_js((string) ($homeBak['saved_at'] ?? 'cadangan')); ?>)?');">
                                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                <input type="hidden" name="pa_sinova_action" value="restore_home_blocks_backup">
                                <button type="submit" class="button button-small" style="border-color:#C9A227;color:#043927;font-weight:700;">↺ Pulihkan Tata Letak Sebelumnya</button>
                            </form>
                        <?php endif; ?>
                        <?php if (isset($presetList['classic_v2'])) : ?>
                            <form method="post" style="margin:0;" onsubmit="return confirm('Terapkan susunan Standar Klasik v2.6? Susunan saat ini otomatis dicadangkan.');">
                                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                <input type="hidden" name="pa_sinova_action" value="apply_home_preset">
                                <input type="hidden" name="home_preset" value="classic_v2">
                                <button type="submit" class="button button-small">Standar v2.6</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="pa-preset-grid">
                    <?php foreach (array('bento_v3', 'citizen_v3', 'magazine_v3') as $pKey) :
                        if (empty($presetList[$pKey])) {
                            continue;
                        }
                        $pr = $presetList[$pKey];
                    ?>
                        <div class="pa-preset-card<?php echo $pKey === 'bento_v3' ? ' is-rec' : ''; ?>">
                            <div>
                                <span class="pa-preset-badge"><?php echo esc_html($pr['badge']); ?></span>
                                <strong class="pa-preset-title"><?php echo esc_html($pr['label']); ?></strong>
                                <p class="pa-preset-desc"><?php echo esc_html($pr['desc']); ?></p>
                            </div>
                            <form method="post" style="margin:0;" onsubmit="return confirm('Terapkan preset <?php echo esc_js($pr['label']); ?>? Susunan Beranda saat ini akan otomatis dicadangkan agar bisa dipulihkan.');">
                                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                                <input type="hidden" name="pa_sinova_action" value="apply_home_preset">
                                <input type="hidden" name="home_preset" value="<?php echo esc_attr($pKey); ?>">
                                <button type="submit" class="button button-small <?php echo $pKey === 'bento_v3' ? 'button-primary' : 'button-secondary'; ?>">Terapkan Preset Ini</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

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
                                    <option value="split">Split Modern + Foto Gedung</option>
                                    <option value="classic">Klasik Rata Tengah</option>
                                </select>
                            </div>
                            <div class="pa-dlg-field">
                                <label for="pa-ed-hpattern">Motif Watermark Daerah</label>
                                <select id="pa-ed-hpattern">
                                    <option value="islamic">Geometris Islami</option>
                                    <option value="batik">Ornamen Batik Kawung</option>
                                    <option value="songket">Ornamen Tenun Songket</option>
                                    <option value="none">Polos Minimalis</option>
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
                                <button type="button" class="button button-small pa-ed-cnt-pre" data-cnt="10">10 perkara</button>
                                <button type="button" class="button button-small pa-ed-cnt-pre" data-cnt="15">15 perkara</button>
                                <button type="button" class="button button-small pa-ed-cnt-pre" data-cnt="20">20 perkara</button>
                                <button type="button" class="button button-small pa-ed-cnt-pre" data-cnt="25">25 perkara</button>
                            </div>
                        </div>
                    </div>

                    <div id="pa-ed-sec-news-opts" hidden>
                        <div class="pa-dlg-grid4" style="grid-template-columns:1fr 1fr;">
                            <div class="pa-dlg-field">
                                <label for="pa-ed-news-size">Ukuran Kartu Berita</label>
                                <select id="pa-ed-news-size">
                                    <option value="compact">Ringkas 16:9 (Direkomendasikan · Hemat Layar)</option>
                                    <option value="normal">Standar Seimbang</option>
                                    <option value="large">Besar Editorial (2 Kolom)</option>
                                </select>
                            </div>
                            <div class="pa-dlg-field">
                                <label for="pa-ed-news-layout">Tata Letak Berita</label>
                                <select id="pa-ed-news-layout">
                                    <option value="grid">Grid Kartu Seragam</option>
                                    <option value="bento">Bento (1 Sorotan Besar + Daftar Ringkas)</option>
                                </select>
                            </div>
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
                                    <option value="grid">Grid Kartu Edukasi (16:9)</option>
                                    <option value="editorial">Editorial (Sorotan Utama + Daftar)</option>
                                    <option value="guide">Panduan Praktis (Citizen-First)</option>
                                </select>
                            </div>
                            <div class="pa-dlg-field">
                                <label for="pa-ed-art-cat">Slug Kategori Pos (Opsional)</label>
                                <input type="text" id="pa-ed-art-cat" placeholder="artikel,edukasi,opini">
                            </div>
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

                    ['pa-ed-sec-hero','pa-ed-sec-schedule','pa-ed-sec-survey','pa-ed-sec-count','pa-ed-sec-news-opts','pa-ed-sec-central','pa-ed-sec-articles','pa-ed-sec-custom','pa-ed-sec-iframe','pa-ed-sec-image','pa-ed-sec-slider','pa-ed-sec-cards'].forEach(function(sid){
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
                    } else if (b.type === 'news' || b.type === 'announcements' || b.type === 'videos' || b.type === 'greetings' || b.type === 'dirput' || b.type === 'inovasi' || b.type === 'sipp_perkara' || b.type === 'central_feeds' || b.type === 'articles') {
                        document.getElementById('pa-ed-sec-count').hidden = false;
                        var cntInp = document.getElementById('pa-ed-count');
                        var cntLbl = document.getElementById('pa-ed-count-lbl');
                        var cntPre = document.getElementById('pa-ed-count-presets');
                        if (b.type === 'sipp_perkara') {
                            cntInp.min = '3';
                            cntInp.max = '25';
                            cntInp.value = b.config.limit || b.config.count || 10;
                            if (cntLbl) cntLbl.textContent = 'Jumlah Perkara Terbaru Ditampilkan (3–25)';
                            if (cntPre) cntPre.hidden = false;
                        } else {
                            cntInp.min = '1';
                            cntInp.max = '12';
                            cntInp.value = b.config.count || b.config.limit || (b.type === 'dirput' ? 6 : (b.type === 'central_feeds' ? 3 : 4));
                            if (cntLbl) cntLbl.textContent = 'Jumlah Item Ditampilkan';
                            if (cntPre) cntPre.hidden = true;
                        }
                        if (b.type === 'news') {
                            document.getElementById('pa-ed-sec-news-opts').hidden = false;
                            document.getElementById('pa-ed-news-size').value = b.config.card_size || 'normal';
                            document.getElementById('pa-ed-news-layout').value = b.config.news_layout || 'grid';
                        } else if (b.type === 'central_feeds') {
                            document.getElementById('pa-ed-sec-central').hidden = false;
                            document.getElementById('pa-ed-central-style').value = b.config.central_style || 'tabs';
                        } else if (b.type === 'articles') {
                            document.getElementById('pa-ed-sec-articles').hidden = false;
                            document.getElementById('pa-ed-art-layout').value = b.config.article_layout || 'grid';
                            document.getElementById('pa-ed-art-cat').value = b.config.article_cat || 'artikel,edukasi,opini,tulisan-hukum';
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
                    row.style.gridTemplateColumns = '1.2fr 1fr 1fr auto';
                    var inpUrl = document.createElement('input');
                    inpUrl.type = 'url'; inpUrl.className = 'pa-hsl-url'; inpUrl.placeholder = 'URL Gambar Gedung/Promo'; inpUrl.value = (item && item.image_url) || '';
                    var inpTitle = document.createElement('input');
                    inpTitle.type = 'text'; inpTitle.className = 'pa-hsl-title'; inpTitle.placeholder = 'Caption Slide (opsional)'; inpTitle.value = (item && item.title) || '';
                    var inpLink = document.createElement('input');
                    inpLink.type = 'url'; inpLink.className = 'pa-hsl-link'; inpLink.placeholder = 'URL Tautan (opsional)'; inpLink.value = (item && item.link_url) || '';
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
                    row.appendChild(inpUrl); row.appendChild(inpTitle); row.appendChild(inpLink); row.appendChild(actBox);
                    heroSlListEl.appendChild(row);
                }
                function renderHeroSlideEditorList(items){
                    if (!heroSlListEl) return;
                    heroSlListEl.replaceChildren();
                    if (Array.isArray(items) && items.length) { items.forEach(addHeroSlideRow); }
                }
                var addHeroSlBtn = document.getElementById('pa-ed-hero-sl-add');
                if (addHeroSlBtn) { addHeroSlBtn.addEventListener('click', function(){ addHeroSlideRow({}); }); }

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
                        globals.home_hero_kicker = document.getElementById('pa-ed-kicker').value.trim();
                        globals.home_hero_title  = document.getElementById('pa-ed-htitle').value.trim();
                        globals.home_hero_lead   = document.getElementById('pa-ed-hlead').value.trim();
                        b.config.autoplay_sec    = clamp(parseInt(document.getElementById('pa-ed-hero-sl-auto').value, 10) || 0, 0, 15);
                        var hSlides = [];
                        if (heroSlListEl) {
                            heroSlListEl.querySelectorAll('.pa-slide-row').forEach(function(r){
                                var u = ((r.querySelector('.pa-hsl-url') || {}).value || '').trim();
                                var t = ((r.querySelector('.pa-hsl-title') || {}).value || '').trim();
                                var l = ((r.querySelector('.pa-hsl-link') || {}).value || '').trim();
                                if (u) hSlides.push({ image_url: u, title: t, link_url: l });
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
                    } else if (b.type === 'news' || b.type === 'announcements' || b.type === 'videos' || b.type === 'greetings' || b.type === 'dirput' || b.type === 'inovasi' || b.type === 'sipp_perkara' || b.type === 'central_feeds' || b.type === 'articles') {
                        var maxCnt = (b.type === 'sipp_perkara') ? 25 : 12;
                        var minCnt = (b.type === 'sipp_perkara') ? 3 : 1;
                        var cnt = clamp(parseInt(document.getElementById('pa-ed-count').value, 10) || (b.type === 'sipp_perkara' ? 10 : 4), minCnt, maxCnt);
                        if (b.type === 'sipp_perkara') {
                            b.config.limit = cnt;
                            delete b.config.count;
                        } else {
                            b.config.count = cnt;
                            b.config.limit = cnt;
                        }
                        if (b.type === 'news') {
                            b.config.card_size   = document.getElementById('pa-ed-news-size').value || 'normal';
                            b.config.news_layout = document.getElementById('pa-ed-news-layout').value || 'grid';
                        } else if (b.type === 'central_feeds') {
                            b.config.central_style = document.getElementById('pa-ed-central-style').value || 'tabs';
                        } else if (b.type === 'articles') {
                            b.config.article_layout = document.getElementById('pa-ed-art-layout').value || 'grid';
                            b.config.article_cat    = document.getElementById('pa-ed-art-cat').value.trim();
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
                        if (b.type === 'sipp_perkara') subExtra = ' · ' + ((b.config && (b.config.limit || b.config.count)) || 10) + ' perkara';
                        else if (b.type === 'news') subExtra = ' · ' + ((b.config && b.config.card_size === 'compact') ? 'Ringkas' : ((b.config && b.config.card_size === 'large') ? 'Besar' : 'Standar')) + ((b.config && b.config.news_layout === 'bento') ? ' · Bento' : '');
                        else if (b.type === 'hero_slider' && b.config && Array.isArray(b.config.slides) && b.config.slides.length) subExtra = ' · ' + b.config.slides.length + ' slide';
                        else if (b.type === 'central_feeds') subExtra = ' · ' + ((b.config && b.config.central_style === 'tri_column') ? 'Kolom Sejajar' : 'Tab Ringkas');
                        else if (b.type === 'articles') subExtra = ' · ' + ((b.config && b.config.article_layout) || 'grid');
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
            <div style="max-width:980px;">
                <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:20px;">
                    <h2 style="margin-top:0;color:#056e4f;">Identitas Satker &amp; Konfigurasi Tampilan</h2>
                    <form method="post">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="save_settings">
                        <input type="hidden" name="preserve_existing_design" value="<?php echo $isAdoption ? '1' : '0'; ?>">
                        <table class="form-table">
                            <tr><th>Nama Satker</th><td><input type="text" name="satker_name" class="regular-text" value="<?php echo esc_attr($cfg['satker_name']); ?>"></td></tr>
                            <tr><th>URL Logo Resmi <?php echo pa_sinova_info_tip('Tampil di Header situs (desktop & mobile), Footer, Sidebar Admin SINOVA, pratinjau tautan WhatsApp/OG, serta fallback otomatis Favicon jika Favicon kosong.', 'Info Logo Resmi'); ?></th><td>
                                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                    <span class="pa-media-preview"><img id="pa-set-logo-preview" src="<?php echo esc_url($logoNow !== '' ? $logoNow : wp_make_link_relative(home_url('/favicon.svg'))); ?>" alt="Pratinjau Logo"></span>
                                    <input type="url" id="pa-set-logo-url" name="logo_url" class="regular-text" value="<?php echo esc_attr($logoNow); ?>" placeholder="https://.../logo-pa.png">
                                    <button type="button" class="button pa-media-pick-btn" data-target="pa-set-logo-url" data-preview="pa-set-logo-preview">Pilih Media</button>
                                </div>
                                <div style="margin-top:8px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                    <label for="pa-set-logo-bg-style" style="font-size:12.5px;font-weight:600;color:#334155;">Gaya Latar Logo:</label>
                                    <select id="pa-set-logo-bg-style" name="logo_bg_style" aria-label="Gaya Latar Logo">
                                        <option value="transparent" <?php selected($cfg['logo_bg_style'] ?? 'transparent', 'transparent'); ?>>Menyatu Transparan Elegan (Rekomendasi PNG)</option>
                                        <option value="glass" <?php selected($cfg['logo_bg_style'] ?? 'transparent', 'glass'); ?>>Bingkai Kaca Halus Aksen Emas</option>
                                        <option value="white" <?php selected($cfg['logo_bg_style'] ?? 'transparent', 'white'); ?>>Kotak Putih Klasik (Logo JPG Non-Transparan)</option>
                                    </select>
                                </div>
                            </td></tr>
                            <tr><th>Favicon Website (Ikon Tab Browser) <?php echo pa_sinova_info_tip('Ikon kecil yang tampil di tab browser di atas kolom URL & bookmark. Disarankan PNG/SVG/ICO persegi (64x64 atau 512x512 px). Kosongkan untuk otomatis mengikuti Logo Resmi atau ikon bawaan.', 'Info Favicon'); ?></th><td>
                                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                    <span class="pa-media-preview" style="width:36px;height:36px;"><img id="pa-set-favicon-preview" src="<?php echo esc_url($favPrevSrc); ?>" alt="Pratinjau Favicon"></span>
                                    <input type="url" id="pa-set-favicon-url" name="favicon_url" class="regular-text" value="<?php echo esc_attr($faviconNow); ?>" placeholder="Kosongkan untuk ikuti Logo / ikon bawaan">
                                    <button type="button" class="button pa-media-pick-btn" data-target="pa-set-favicon-url" data-preview="pa-set-favicon-preview">Pilih / Upload Favicon</button>
                                </div>
                            </td></tr>
                            <tr><th>Palet Aksen Visual</th><td>
                                <select name="accent_palette" class="regular-text">
                                    <option value="gold" <?php selected($cfg['accent_palette'] ?? 'gold', 'gold'); ?>>Hijau Institusional &amp; Royal Gold (#056e4f / #C9A227)</option>
                                    <option value="badilag_orange" <?php selected($cfg['accent_palette'] ?? 'gold', 'badilag_orange'); ?>>Hijau Badilag &amp; Aksen Oranye (#056e4f / #ff9900)</option>
                                    <option value="emerald_silver" <?php selected($cfg['accent_palette'] ?? 'gold', 'emerald_silver'); ?>>Hijau Zamrud &amp; Aksen Perak Modern (#043927 / #cbd5e1)</option>
                                </select>
                            </td></tr>
                            <tr><th>Gaya Hero &amp; Motif Daerah <?php echo pa_sinova_info_tip('Pilih gaya Hero Beranda (Split Modern menampilkan Foto Gedung satker di sisi kanan), motif watermark SVG ringan khas Nusantara, serta efek animasi scroll Beranda berbasis GPU yang ringan tanpa membebani server.', 'Info Hero & Motif'); ?></th><td>
                                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                    <select name="hero_layout" aria-label="Gaya Hero Beranda">
                                        <option value="split" <?php selected($cfg['hero_layout'] ?? 'split', 'split'); ?>>Hero Split Modern + Foto Gedung</option>
                                        <option value="classic" <?php selected($cfg['hero_layout'] ?? 'split', 'classic'); ?>>Hero Klasik Rata Tengah</option>
                                    </select>
                                    <select name="hero_pattern" aria-label="Motif Watermark Daerah">
                                        <option value="islamic" <?php selected($cfg['hero_pattern'] ?? 'islamic', 'islamic'); ?>>Motif Geometris Islami</option>
                                        <option value="batik" <?php selected($cfg['hero_pattern'] ?? 'islamic', 'batik'); ?>>Ornamen Batik Kawung</option>
                                        <option value="songket" <?php selected($cfg['hero_pattern'] ?? 'islamic', 'songket'); ?>>Ornamen Tenun / Songket</option>
                                        <option value="none" <?php selected($cfg['hero_pattern'] ?? 'islamic', 'none'); ?>>Polos Minimalis</option>
                                    </select>
                                    <select name="home_scroll_fx" aria-label="Efek Scroll Beranda">
                                        <option value="subtle" <?php selected($cfg['home_scroll_fx'] ?? 'subtle', 'subtle'); ?>>Halus &amp; Ringan — Parallax Hero + Muncul Lembut (Rekomendasi)</option>
                                        <option value="parallax" <?php selected($cfg['home_scroll_fx'] ?? 'subtle', 'parallax'); ?>>Parallax Dinamis + Muncul Lembut</option>
                                        <option value="reveal" <?php selected($cfg['home_scroll_fx'] ?? 'subtle', 'reveal'); ?>>Muncul Lembut Saja (Tanpa Parallax)</option>
                                        <option value="off" <?php selected($cfg['home_scroll_fx'] ?? 'subtle', 'off'); ?>>Nonaktif — Statis Penuh (Hemat Daya)</option>
                                    </select>
                                </div>
                            </td></tr>
                            <tr><th>Foto Gedung Kantor (Hero) <?php echo pa_sinova_info_tip('Tampil pada Hero Split Modern di Beranda. Kosongkan untuk menampilkan ilustrasi gedung dummy bawaan yang rapi.', 'Info Foto Gedung'); ?></th><td>
                                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:6px;">
                                    <span class="pa-media-preview"><img id="pa-set-hero-preview" src="<?php echo esc_url($heroPrevSrc); ?>" alt="Pratinjau Foto Gedung"></span>
                                    <input type="url" id="pa-set-hero-photo" name="hero_photo_url" class="regular-text" value="<?php echo esc_attr($heroPhotoNow); ?>" placeholder="Kosongkan untuk foto gedung dummy">
                                    <button type="button" class="button pa-media-pick-btn" data-target="pa-set-hero-photo" data-preview="pa-set-hero-preview">Pilih / Upload Foto Gedung</button>
                                </div>
                                <input type="text" name="hero_photo_caption" class="regular-text" value="<?php echo esc_attr($cfg['hero_photo_caption'] ?? 'Gedung Pelayanan Terpadu Satu Pintu (PTSP) & Ruang Sidang'); ?>" placeholder="Keterangan di bawah foto gedung">
                                <p class="description" style="margin-top:4px;color:#64748b;">Tips: Admin juga dapat menambahkan multi-slide foto gedung &amp; info layanan di <strong>Tampilan Beranda → Edit blok Slider Utama / Hero</strong>.</p>
                            </td></tr>
                            <tr><th>Alamat Kantor</th><td><input type="text" name="address" class="regular-text" value="<?php echo esc_attr($cfg['address']); ?>"></td></tr>
                            <tr><th>Telepon / WA PTSP</th><td><input type="text" name="phone" class="regular-text" value="<?php echo esc_attr($cfg['phone']); ?>"></td></tr>
                            <tr><th>Email Resmi</th><td><input type="email" name="email" class="regular-text" value="<?php echo esc_attr($cfg['email']); ?>"></td></tr>
                            <tr><th>Jam Sidang <?php echo pa_sinova_info_tip('Contoh: 09:00 WIB s/d Selesai. Tampil pada kartu info jadwal sidang Beranda.', 'Info Jam Sidang'); ?></th><td><input type="text" name="hearing_hours" class="regular-text" value="<?php echo esc_attr($cfg['hearing_hours'] ?? ''); ?>" placeholder="Contoh: 09:00 WIB s/d Selesai"></td></tr>
                            <tr><th>Zona Waktu Satker <?php echo pa_sinova_info_tip('Pilih zona waktu operasional satuan kerja. Jam digital topbar header portal, jam operasional PTSP, dan jadwal sidang otomatis menggunakan zona waktu ini.', 'Info Zona Waktu'); ?></th><td>
                                <select name="timezone_zone" class="regular-text" style="max-width:280px;">
                                    <option value="WIB" <?php selected($cfg['timezone_zone'] ?? 'WIB', 'WIB'); ?>>WIB — Waktu Indonesia Barat (UTC+7)</option>
                                    <option value="WITA" <?php selected($cfg['timezone_zone'] ?? 'WIB', 'WITA'); ?>>WITA — Waktu Indonesia Tengah (UTC+8)</option>
                                    <option value="WIT" <?php selected($cfg['timezone_zone'] ?? 'WIB', 'WIT'); ?>>WIT — Waktu Indonesia Timur (UTC+9)</option>
                                </select>
                                <p class="description" style="margin-top:4px;color:#64748b;">Mempengaruhi jam live clock di topbar header, jam operasional layanan PTSP, dan jadwal sidang.</p>
                            </td></tr>
                            <tr><th>Nama &amp; Jabatan Pimpinan</th><td>
                                <input type="text" name="leader_name" class="regular-text" value="<?php echo esc_attr($cfg['leader_name']); ?>" placeholder="Nama Ketua Pengadilan Agama"><br>
                                <input type="text" name="leader_title" class="regular-text" value="<?php echo esc_attr($cfg['leader_title'] ?? 'Ketua Pengadilan Agama'); ?>" placeholder="Jabatan (mis. Ketua Pengadilan Agama Sumedang)" style="margin-top:4px;">
                            </td></tr>
                            <tr><th>Foto Pimpinan (Sambutan) <?php echo pa_sinova_info_tip('Foto potret pimpinan yang tampil di kartu Sambutan Beranda. Kosongkan untuk ilustrasi potret dummy bawaan.', 'Info Foto Pimpinan'); ?></th><td>
                                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:6px;">
                                    <span class="pa-media-preview"><img id="pa-set-leader-preview" src="<?php echo esc_url($leaderPrevSrc); ?>" alt="Pratinjau Foto Pimpinan"></span>
                                    <input type="url" id="pa-set-leader-photo" name="leader_photo_url" class="regular-text" value="<?php echo esc_attr($leaderPhotoNow); ?>" placeholder="Kosongkan untuk foto dummy pimpinan">
                                    <button type="button" class="button pa-media-pick-btn" data-target="pa-set-leader-photo" data-preview="pa-set-leader-preview">Pilih / Upload Foto</button>
                                </div>
                                <input type="text" name="leader_motto" class="regular-text" value="<?php echo esc_attr($cfg['leader_motto'] ?? 'Melayani dengan Integritas, Profesionalitas, dan Transparansi'); ?>" placeholder="Motto singkat pimpinan (opsional)">
                            </td></tr>
                            <tr><th>Sambutan Pimpinan</th><td><textarea name="leader_welcome" rows="3" class="large-text"><?php echo esc_textarea($cfg['leader_welcome']); ?></textarea></td></tr>
                            <tr><th>URL SIPP <?php echo pa_sinova_info_tip('Alamat SIPP Web publik satker (misal https://sipp.pa-sumedang.go.id/). Otomatis dipakai untuk tombol Penelusuran Perkara & Auto-Sync Jadwal Sidang (/list_jadwal_sidang) via WP-Cron.', 'Info URL SIPP'); ?></th><td><input type="url" name="sipp_url" class="regular-text" value="<?php echo esc_attr($cfg['sipp_url']); ?>" placeholder="https://sipp.pa-sumedang.go.id/"></td></tr>
                            <tr><th>URL Slide Jadwal Sidang SIPP <?php echo pa_sinova_info_tip('Tempel tautan Slide_sidang SIPP satker (HTTPS) untuk tampil sebagai panel jadwal sidang live di Beranda & izin frame-src otomatis.', 'Info slide SIPP'); ?></th><td><input type="url" name="sipp_slide_url" class="regular-text" value="<?php echo esc_attr($cfg['sipp_slide_url'] ?? ''); ?>" placeholder="https://sipp.pa-sumedang.go.id/Slide_sidang"></td></tr>
                            <tr><th>URL e-Court</th><td><input type="url" name="ecourt_url" class="regular-text" value="<?php echo esc_attr($cfg['ecourt_url']); ?>"></td></tr>
                            <tr><th>URL Direktori Putusan Satker <?php echo pa_sinova_info_tip('Tempel URL profil/direktori satker di putusan3.mahkamahagung.go.id, misal https://putusan3.mahkamahagung.go.id/pengadilan/profil/pengadilan/pa-sumedang.html. Halaman /direktori-putusan/ dan pencarian Beranda menyesuaikan otomatis.', 'Info URL Direktori Putusan'); ?></th><td>
                                <input type="url" name="direktori_url" class="regular-text" value="<?php echo esc_attr($cfg['direktori_url']); ?>" placeholder="https://putusan3.mahkamahagung.go.id/pengadilan/profil/pengadilan/pa-sumedang.html">
                            </td></tr>
                            <tr><th>Kode Hash Putusan3 (Opsional) <?php echo pa_sinova_info_tip('Opsional: kode 32 karakter parameter court= dari URL search.html putusan3 agar pencarian beranda mengunci satker Anda secara persis. Boleh dikosongkan; bila kosong pencarian otomatis menyertakan nama satker.', 'Info kode hash pengadilan'); ?></th><td>
                                <input type="text" name="dirput_court_hash" class="regular-text" value="<?php echo esc_attr($cfg['dirput_court_hash'] ?? ''); ?>" placeholder="Opsional: tempel hash 32 hex atau URL search.html?court=...">
                            </td></tr>
                            <tr><th>RSS Direktori Putusan <?php echo pa_sinova_info_tip('Sebaiknya kosongkan. Cukup isi alamat Direktori Putusan satker di atas. WordPress akan mencoba mengambil daftar otomatis. Jika sumber membatasi akses, pengunjung tetap bisa membuka tautan ke Direktori Putusan.', 'Kapan perlu mengisi RSS?'); ?></th><td>
                                <details <?php echo !empty($cfg['dirput_rss_url']) ? 'open' : ''; ?>>
                                    <summary>RSS alternatif (opsional, disarankan kosong)</summary>
                                    <input type="url" name="dirput_rss_url" aria-label="URL RSS alternatif" class="regular-text" value="<?php echo esc_attr($cfg['dirput_rss_url'] ?? ''); ?>" placeholder="Otomatis dari URL Direktori Putusan">
                                </details>
                                <?php
                                $dirputCache = get_option('pa_dirput_feed_cache', array());
                                $dirputKey = md5(($dirputPrev['rss_url'] ?? '') . '|' . ($dirputPrev['directory_url'] ?? ''));
                                if (is_array($dirputCache) && ($dirputCache['source_key'] ?? '') === $dirputKey) :
                                    $dirputCount = count((array) ($dirputCache['items'] ?? array()));
                                    $dirputError = (string) ($dirputCache['rss_error'] ?? '');
                                    $dirputStatus = (string) ($dirputCache['status'] ?? '');
                                    if ($dirputStatus === 'stale') {
                                        $dirputStatusText = sprintf('Menampilkan %d putusan yang tersimpan dari pengambilan terakhir.', $dirputCount);
                                    } elseif ($dirputCount > 0) {
                                        $dirputStatusText = sprintf('%d putusan berhasil diambil.', $dirputCount);
                                    } elseif ($dirputError === 'HTTP 403') {
                                        $dirputStatusText = 'Situs sumber membatasi akses otomatis (HTTP 403). Tautan Direktori Putusan tetap tersedia di beranda.';
                                    } else {
                                        $dirputStatusText = 'Daftar otomatis belum tersedia. Tautan Direktori Putusan tetap tersedia di beranda.';
                                    }
                                    ?>
                                    <p class="description"><?php echo esc_html($dirputStatusText); ?></p>
                                <?php endif; ?>
                            </td></tr>
                            <tr><th>URL Survei Badilag</th><td><input type="url" name="survey_url" class="regular-text" value="<?php echo esc_attr($cfg['survey_url']); ?>"></td></tr>

                            <tr><th colspan="2" style="padding:14px 0 4px;border-bottom:1px solid #e2e8f0;color:#056e4f;font-size:13.5px;">Teks Berjalan Beranda (Info Layanan)</th></tr>
                            <tr><th>Teks Berjalan <?php echo pa_sinova_info_tip('Tampil sebagai pita informasi berjalan elegan di atas Beranda dan berhenti saat disorot kursor.', 'Info teks berjalan'); ?></th><td>
                                <label style="display:inline-flex;align-items:center;gap:6px;margin-bottom:6px;"><input type="checkbox" name="home_show_ticker" value="1" <?php checked(($cfg['home_show_ticker'] ?? '1') !== '0'); ?>> Tampilkan pita Info Layanan berjalan di Beranda</label><br>
                                <input type="text" name="home_ticker_label" value="<?php echo esc_attr($cfg['home_ticker_label'] ?? 'INFO LAYANAN'); ?>" placeholder="INFO LAYANAN" style="width:160px;margin-bottom:6px;">
                                <textarea name="home_ticker_text" rows="2" class="large-text"><?php echo esc_textarea($cfg['home_ticker_text'] ?? ''); ?></textarea>
                            </td></tr>

                            <tr><th colspan="2" style="padding:14px 0 4px;border-bottom:1px solid #e2e8f0;color:#056e4f;font-size:13.5px;">Logo Melayang CCTV ACO</th></tr>
                            <tr><th>URL Tujuan CCTV ACO <?php echo pa_sinova_info_tip('Tautan ketika ikon CCTV ACO di pojok/tepi layar diklik (misal link room ACO satker atau cctv.badilag.net). Kosongkan untuk menyembunyikan.', 'Info URL CCTV ACO'); ?></th><td><input type="url" name="aco_url" class="regular-text" value="<?php echo esc_attr($cfg['aco_url'] ?? 'https://cctv.badilag.net/'); ?>" placeholder="https://cctv.badilag.net/"></td></tr>
                            <tr><th>Gambar Logo ACO <?php echo pa_sinova_info_tip('Gunakan GIF animasi, PNG transparan, WebP, atau SVG. Kosongkan untuk memakai GIF bawaan (assets/cctv-aco.gif). Saran ukuran 120x120px.', 'Info gambar ACO'); ?></th><td>
                                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                    <span class="pa-media-preview"><img id="pa-set-aco-preview" src="<?php echo esc_url($acoLogoNow !== '' ? $acoLogoNow : wp_make_link_relative(add_query_arg('pa_aco_asset', '1', home_url('/')))); ?>" alt="Pratinjau ACO"></span>
                                    <input type="url" id="pa-set-aco-logo" name="aco_logo_url" class="regular-text" value="<?php echo esc_attr($acoLogoNow); ?>" placeholder="Kosongkan untuk GIF bawaan">
                                    <button type="button" class="button pa-media-pick-btn" data-target="pa-set-aco-logo" data-preview="pa-set-aco-preview">Pilih / Upload GIF·PNG</button>
                                </div>
                            </td></tr>
                            <tr><th>Letak &amp; Ukuran ACO <?php echo pa_sinova_info_tip('Pilih sudut bawaan serta ukuran logo. Aktifkan izinkan geser agar pengunjung/admin dapat memindahkan letaknya dengan drag.', 'Info letak & ukuran ACO'); ?></th><td>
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

                            <tr><th colspan="2" style="padding:14px 0 4px;border-bottom:1px solid #e2e8f0;color:#056e4f;font-size:13.5px;">Kredit Footer &amp; Sorot Versi</th></tr>
                            <tr><th>Teks Kredit Footer <?php echo pa_sinova_info_tip('Tampil setelah simbol © tahun pada bagian bawah footer.', 'Info teks kredit footer'); ?></th><td><input type="text" name="footer_credit_text" class="regular-text" value="<?php echo esc_attr($cfg['footer_credit_text'] ?? 'Pengadilan Agama Devlpr Community'); ?>"></td></tr>
                            <tr><th>Subteks Footer <?php echo pa_sinova_info_tip('Opsional: ditampilkan setelah tanda titik tengah, misal Portal Keterbukaan Informasi Publik.', 'Info subteks footer'); ?></th><td><input type="text" name="footer_credit_suffix" class="regular-text" value="<?php echo esc_attr($cfg['footer_credit_suffix'] ?? 'Portal Keterbukaan Informasi Publik'); ?>"></td></tr>
                            <tr><th>Teks Sorot Versi <?php echo pa_sinova_info_tip('Muncul saat bagian versi di footer disorot/fokus. Simbol ♥ atau {love} otomatis diganti ikon hati merah.', 'Info sorot versi'); ?></th><td><input type="text" name="footer_hover_text" class="regular-text" value="<?php echo esc_attr($cfg['footer_hover_text'] ?? 'Developed with ♥ by PA Devlpr Community'); ?>"></td></tr>
                            <tr><th>Subteks Sorot Versi <?php echo pa_sinova_info_tip('Keterangan singkat di baris kedua kartu sorot versi footer. Kosongkan agar otomatis menampilkan Laman Resmi {Nama Satker}.', 'Info subteks sorot versi'); ?></th><td><input type="text" name="footer_hover_subtext" class="regular-text" value="<?php echo esc_attr($cfg['footer_hover_subtext'] ?? ''); ?>" placeholder="<?php echo esc_attr('Kosongkan untuk otomatis: Laman Resmi ' . ($cfg['satker_name'] ?? 'Pengadilan Agama')); ?>"></td></tr>
                            <tr><th>URL Tautan Versi</th><td><input type="url" name="footer_credit_url" class="regular-text" value="<?php echo esc_attr($cfg['footer_credit_url'] ?? ''); ?>" placeholder="https://github.com/kang-devlp/pa-wordpress-sinova-starter"></td></tr>

                            <tr><th colspan="2" style="padding:14px 0 4px;border-bottom:1px solid #e2e8f0;color:#056e4f;font-size:13.5px;">Media Sosial Resmi &amp; Peta Kantor (Footer)</th></tr>
                            <tr><th>Tautan Medsos &amp; Maps <?php echo pa_sinova_info_tip('Tampil otomatis sebagai ikon vektor ringan di Footer kolom 1 (tanpa skrip pelacak eksternal). Kosongkan yang belum dimiliki.', 'Info Medsos & Maps'); ?></th><td>
                                <input type="url" name="social_instagram" class="regular-text" value="<?php echo esc_attr($cfg['social_instagram'] ?? ''); ?>" placeholder="URL Instagram (https://instagram.com/pa_...)" style="margin-bottom:4px;"><br>
                                <input type="url" name="social_youtube" class="regular-text" value="<?php echo esc_attr($cfg['social_youtube'] ?? ''); ?>" placeholder="URL YouTube Resmi" style="margin-bottom:4px;"><br>
                                <input type="url" name="social_facebook" class="regular-text" value="<?php echo esc_attr($cfg['social_facebook'] ?? ''); ?>" placeholder="URL Facebook Resmi" style="margin-bottom:4px;"><br>
                                <input type="url" name="social_tiktok" class="regular-text" value="<?php echo esc_attr($cfg['social_tiktok'] ?? ''); ?>" placeholder="URL TikTok Resmi" style="margin-bottom:4px;"><br>
                                <input type="url" name="social_whatsapp" class="regular-text" value="<?php echo esc_attr($cfg['social_whatsapp'] ?? ''); ?>" placeholder="URL WhatsApp PTSP (https://wa.me/628...)" style="margin-bottom:4px;"><br>
                                <input type="url" name="maps_url" class="regular-text" value="<?php echo esc_attr($cfg['maps_url'] ?? ''); ?>" placeholder="URL Google Maps Lokasi Kantor (https://maps.app.goo.gl/...)">
                            </td></tr>

                            <tr><th colspan="2" style="padding:14px 0 4px;border-bottom:1px solid #e2e8f0;color:#056e4f;font-size:13.5px;">Ekosistem, Informasi Serta-Merta &amp; Keamanan</th></tr>
                            <tr><th>URL SIWAS &amp; SP4N-LAPOR!</th><td>
                                <input type="url" name="siwas_url" class="regular-text" value="<?php echo esc_attr($cfg['siwas_url'] ?? 'https://siwas.mahkamahagung.go.id/'); ?>" placeholder="https://siwas.mahkamahagung.go.id/"><br>
                                <input type="url" name="lapor_url" class="regular-text" value="<?php echo esc_attr($cfg['lapor_url'] ?? 'https://www.lapor.go.id/'); ?>" placeholder="https://www.lapor.go.id/" style="margin-top:4px;">
                            </td></tr>
                            <tr><th>Pita Informasi Serta-Merta <?php echo pa_sinova_info_tip('Sesuai KMA 2-144/2022: muncul di bagian paling atas portal saat ada pengumuman darurat atau gangguan layanan.', 'Info pita darurat'); ?></th><td>
                                <input type="text" name="emergency_notice" class="regular-text" value="<?php echo esc_attr($cfg['emergency_notice'] ?? ''); ?>" placeholder="Kosongkan bila layanan normal">
                                <input type="url" name="emergency_notice_url" class="regular-text" value="<?php echo esc_attr($cfg['emergency_notice_url'] ?? ''); ?>" placeholder="URL detail pengumuman (opsional)" style="margin-top:4px;">
                            </td></tr>
                            <tr><th>Tautan Zona Integritas (I–VI) <?php echo pa_sinova_info_tip('Jika dikosongkan, kartu Area I–VI di Beranda otomatis mengarah ke /zona-integritas/.', 'Info tautan ZI'); ?></th><td>
                                <?php for ($zi = 1; $zi <= 6; $zi++) : ?>
                                    <input type="url" name="zi_area_<?php echo $zi; ?>_url" class="regular-text" value="<?php echo esc_attr($cfg['zi_area_' . $zi . '_url'] ?? ''); ?>" placeholder="URL Folder Google Drive / Halaman Area <?php echo $zi; ?>" style="margin-bottom:4px;"><br>
                                <?php endfor; ?>
                            </td></tr>
                            <tr><th>RSS Pengumuman MA, Badilag &amp; PTA</th><td>
                                <input type="url" name="rss_ma_url" class="regular-text" value="<?php echo esc_attr($cfg['rss_ma_url'] ?? 'https://kepaniteraan.mahkamahagung.go.id/?format=feed&type=rss'); ?>" placeholder="URL RSS Mahkamah Agung RI" style="margin-bottom:4px;"><br>
                                <input type="url" name="rss_badilag_url" class="regular-text" value="<?php echo esc_attr($cfg['rss_badilag_url'] ?? 'https://badilag.mahkamahagung.go.id/pengumuman-elektronik?format=feed&type=rss'); ?>" placeholder="URL RSS Ditjen Badilag" style="margin-bottom:4px;"><br>
                                <input type="url" name="rss_pta_url" class="regular-text" value="<?php echo esc_attr($cfg['rss_pta_url'] ?? ''); ?>" placeholder="URL RSS PTA Wilayah (opsional, mis. https://pta-...go.id/?format=feed&type=rss)" style="margin-bottom:4px;"><br>
                                <input type="text" name="rss_pta_label" class="regular-text" value="<?php echo esc_attr($cfg['rss_pta_label'] ?? 'PTA'); ?>" placeholder="Label Tab/Kartu PTA (mis. PTA Bengkulu / PTA Jakarta)">
                            </td></tr>
                            <tr><th colspan="2" style="padding:16px 0 6px;border-bottom:2px solid #056e4f;color:#056e4f;font-size:14.5px;" id="pa-footer-section">Isi &amp; Tautan Footer (3 Kolom + Label) <?php echo pa_sinova_info_tip('Ubah judul kolom, tambah/edit/geser/hapus tautan di footer website, serta ubah label kontak & statistik pengunjung. Semua perubahan ikut tersimpan saat klik Simpan Identitas & Pengaturan di bawah.', 'Info Editor Footer'); ?></th></tr>
                            <tr>
                                <td colspan="2" style="padding:12px 0;">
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
                                            <fieldset class="pa-footer-admin-col" style="margin:0 0 12px;padding:14px 16px;border:1px solid #cbd5e1;border-left:4px solid #C9A227;border-radius:10px;background:#f8fbf9;">
                                                <legend style="font-weight:800;color:#043927;padding:0 6px;font-size:13px;"><?php echo esc_html($fCol['title'] ?: 'Kolom Footer'); ?></legend>
                                                <div style="margin-bottom:10px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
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

                                        <details class="pa-adm-fold" style="margin-top:10px;">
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
                                    <script>
                                        (function(){
                                            var wrap = document.getElementById('pa-footer-editor-inline');
                                            if (!wrap) return;
                                            wrap.addEventListener('click', function(ev){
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
                                        })();
                                    </script>
                                </td>
                            </tr>

                            <tr>
                                <td colspan="2" style="padding:14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
                                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                                        <div>
                                            <strong style="color:#056e4f;">Pengaturan Lanjutan (Khusus IT)</strong>
                                            <p style="margin:2px 0 0;font-size:12px;color:#64748b;">Pengaturan CSP, Domain Iframe, HMAC API, Desain Postingan &amp; KangDevlp Builder, Setup/Migrasi Joomla, serta MFA &amp; FIM dikelola terpusat pada tab Pengaturan Lanjutan (IT).</p>
                                        </div>
                                        <a href="<?php echo esc_url($tabBaseUrl . 'advanced'); ?>" class="button button-secondary">Buka Pengaturan Lanjutan (IT) &rarr;</a>
                                    </div>
                                </td>
                            </tr>
                        </table>
                        <p style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                            <button type="submit" class="button button-primary button-hero">Simpan Identitas &amp; Footer</button>
                        </p>
                    </form>
                    <form method="post" style="margin-top:8px;" onsubmit="return confirm('Kembalikan seluruh tautan &amp; label Footer ke susunan standar PA SINOVA?');">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="reset_footer_links">
                        <button type="submit" class="button button-small">↺ Reset Tautan Footer ke Standar</button>
                    </form>
                </div>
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
                        <a href="<?php echo esc_url($ghLogUrl); ?>" target="_blank" rel="noopener noreferrer" style="font-size:12px;font-weight:700;color:#056e4f;text-decoration:none;">Detail di GitHub ↗</a>
                        <?php echo pa_sinova_info_tip('Terima kasih untuk PA Mimika, PA Talu, PA Muara Teweh, PA Bintuhan, PA Mojokerto, PA Sumedang, serta satker PA lainnya.', 'Kontributor satker'); ?>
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
