<?php
/**
 * Plugin Name: PA SINOVA Starter - Konfigurasi, Seeder 1-Klik SK 2722/2026, RBAC & Panel Kepatuhan WP Admin
 * Description: Pengaturan dinamis Satker, RBAC peran operator, generator Secret Key HMAC-SHA256, Seeder 1-Klik 6 Menu Baku SK Dirjen Badilag 2722/2026, Dashboard Kepatuhan 35 Kriteria + Migrasi & Adopsi, Data Operasional, Upload Dokumen (Edit & Hapus Massal), & Audit Keamanan + MFA di WP Admin.
 * Version: 3.3.8
 */

defined('ABSPATH') || exit;

defined('PA_SINOVA_STARTER_VERSION') || define('PA_SINOVA_STARTER_VERSION', '3.3.8');
defined('PA_SINOVA_STARTER_BUILD') || define('PA_SINOVA_STARTER_BUILD', '20261231-1');
defined('PA_SINOVA_STARTER_CODENAME') || define('PA_SINOVA_STARTER_CODENAME', 'Canopus');
defined('PA_THEME_CODENAME') || define('PA_THEME_CODENAME', PA_SINOVA_STARTER_CODENAME);
defined('PA_SINOVA_GITHUB_REPO') || define('PA_SINOVA_GITHUB_REPO', 'kang-devlp/pa-wordpress-sinova-starter');
defined('PA_SINOVA_DIRECTORY_ENDPOINT') || define('PA_SINOVA_DIRECTORY_ENDPOINT', 'https://pa-sinova-directory.kangdevlp.workers.dev');
defined('PA_SINOVA_RUNTIME_MODE') || define('PA_SINOVA_RUNTIME_MODE', 'mu-plugin');
defined('PA_SINOVA_RELEASE_PUBKEYS_B64') || define('PA_SINOVA_RELEASE_PUBKEYS_B64', 'iV74S3wreeYKEnG7ae7b7CepOEARZH0CsRBc8qLr9Zg=');

/**
 * Pemetaan nama generasi bintang berdasarkan nomor versi mayor (Altair / Baham / Canopus / Dubhe).
 */
function pa_sinova_version_codename(?string $version = null): string {
    $ver = trim((string) ($version ?? (defined('PA_SINOVA_STARTER_VERSION') ? PA_SINOVA_STARTER_VERSION : '3.3.0')));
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
 * Format label tampilan versi dengan codename generasi (contoh: "v3.1.1 — Canopus"), tanpa mengubah angka versi updater.
 */
function pa_sinova_format_version_label(?string $version = null, bool $withPrefix = true): string {
    $ver  = ltrim(trim((string) ($version ?? (defined('PA_SINOVA_STARTER_VERSION') ? PA_SINOVA_STARTER_VERSION : '3.3.0'))), 'vV');
    if ($ver === '') {
        $ver = '3.3.0';
    }
    $code = pa_sinova_version_codename($ver);
    $head = ($withPrefix ? 'v' : '') . $ver;
    return $code !== '' ? ($head . ' — ' . $code) : $head;
}

/**
 * Katalog 9 variasi latar belakang hero banner di belakang foto gedung satker (ringan CSS/SVG murni, berwibawa).
 */
function pa_sinova_hero_pattern_catalog(): array {
    return array(
        'islamic' => array(
            'label' => 'Geometri Islami Klasik',
            'desc'  => 'Oktagram & kisi peradilan bernuansa zamrud klasik (bawaan).',
        ),
        'mihrab_gold' => array(
            'label' => 'Lengkungan Mihrab & Garis Emas',
            'desc'  => 'Bingkai lengkung arsitektural berwibawa dengan aksen emas tipis.',
        ),
        'emerald_silk' => array(
            'label' => 'Sutra Zamrud Diagonal Halus',
            'desc'  => 'Gradien zamrud berlapis dengan kilau diagonal lembut dan tenang.',
        ),
        'judicial_marble' => array(
            'label' => 'Marmer Kehakiman & Pilar',
            'desc'  => 'Tekstur pilar formal simetris bernuansa gedung pengadilan.',
        ),
        'batik' => array(
            'label' => 'Ornamen Batik Kawung Nusantara',
            'desc'  => 'Ragam hias kawung halus simbol keteguhan dan keadilan.',
        ),
        'nusantara_parang' => array(
            'label' => 'Motif Parang Agung Subtle',
            'desc'  => 'Alur diagonal parang tipis berwibawa dengan kontras teks terjaga.',
        ),
        'songket' => array(
            'label' => 'Ornamen Tenun / Songket',
            'desc'  => 'Pola belah ketupat tenun tradisional bernuansa keemasan.',
        ),
        'celestial_grid' => array(
            'label' => 'Kisi Canopus Presisi',
            'desc'  => 'Kisi garis modern berjarak rapi dengan titik aksen keemasan.',
        ),
        'none' => array(
            'label' => 'Polos Minimalis',
            'desc'  => 'Latar belakang zamrud polos bersih tanpa ornamen pola.',
        ),
    );
}

/**
 * Katalog gaya tampilan Pintasan Layanan Utama yang aman untuk pembaruan.
 */
function pa_sinova_services_style_catalog(): array {
    return array(
        'cards'             => 'Kartu Standar Lega (4 Kolom)',
        'clean_civic'       => 'Kartu Bersih Dwi-Warna (Sirius)',
        'floating_dock'     => 'Dock Kartu Mengambang Kaki Hero (Fomalhaut)',
        'judicial_registry' => 'The Judicial Registry (Grand Registry × The Chancery)',
        'civic_ledger'      => 'Ledger Pelayanan Publik (Indeks Bernomor 01–08)',
        'emerald_band'      => 'Band Zamrud Kontras (Canopus)',
        'dock_strip'        => 'Pita Pil Ringkas (Dock Strip)',
        'editorial_list'    => 'Daftar Editorial 2 Kolom',
    );
}

/**
 * Katalog gaya tampilan Hero / Slider Utama Beranda.
 */
function pa_sinova_hero_layout_catalog(): array {
    return array(
        'split'            => 'Hero Split Modern + Foto Gedung',
        'editorial_slider' => 'Slider Penuh Editorial (Canopus)',
        'panorama_dock'    => 'Banner Gambar Panorama + HUD (Fomalhaut)',
        'classic'          => 'Hero Klasik Rata Tengah',
    );
}

/**
 * Menormalkan kunci hero layout (termasuk kompatibilitas kunci slider lama).
 */
function pa_sinova_normalize_hero_layout(string $raw): string {
    $hl = sanitize_key($raw);
    if ($hl !== '' && strpos($hl, 'slider') !== false) {
        return 'editorial_slider';
    }
    return in_array($hl, array('split', 'editorial_slider', 'panorama_dock', 'classic'), true) ? $hl : 'split';
}

/**
 * Daftar satuan kerja kontributor gagasan, uji lapang, dan penyempurnaan PA SINOVA.
 */
function pa_sinova_community_credits_list(): array {
    return array(
        'PA Bintuhan',
        'PA Jakarta Barat',
        'PA Painan',
        'PA Mimika',
        'PA Kuningan',
        'PA Talu',
        'PA Muara Teweh',
        'PA Mojokerto',
        'PA Sumedang',
    );
}

/**
 * Teks apresiasi komunitas pengembang & satker kontributor dengan nada berwibawa dan rendah hati.
 */
function pa_sinova_community_credits_text(): string {
    return 'Dirintis bersama rekan-rekan satuan kerja Peradilan Agama dan disempurnakan melalui kontribusi gagasan serta uji lapang PA Jakarta Barat, PA Painan, PA Mimika, PA Kuningan, PA Talu, PA Muara Teweh, PA Bintuhan, PA Mojokerto, PA Sumedang, dan satuan kerja lainnya — ikhtiar bersama menghadirkan portal peradilan yang bersih, terbuka, dan melayani.';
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
 * Deteksi apakah request saat ini adalah tampilan publik frontend (bukan WP Admin, AJAX, Cron, REST, maupun CLI).
 */
function pa_sinova_is_public_frontend_request(): bool {
    if (PHP_SAPI === 'cli' || (defined('WP_CLI') && WP_CLI)) {
        return false;
    }
    if (
        (defined('WP_ADMIN') && WP_ADMIN)
        || (defined('DOING_AJAX') && DOING_AJAX)
        || (defined('DOING_CRON') && DOING_CRON)
        || (defined('REST_REQUEST') && REST_REQUEST)
        || (function_exists('is_admin') && is_admin())
    ) {
        return false;
    }
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    if (
        strpos($uri, '/wp-admin') !== false
        || strpos($uri, '/wp-json') !== false
        || strpos($uri, '/wp-login') !== false
        || strpos($uri, 'rest_route=') !== false
    ) {
        return false;
    }
    return true;
}

/**
 * Daftar berkas modul yang hanya dipakai di WP Admin/CLI dan aman dilewati pada request publik frontend.
 */
function pa_sinova_admin_only_module_files(): array {
    return array(
        'pa-joomla-migration-wizard.php',
        'pa-menu-manager.php',
        'pa-survey-updater.php',
    );
}

/**
 * Daftar sub-berkas admin yang dimuat malas (lazy-loaded) di subfolder mu-plugins.
 */
function pa_sinova_admin_lazy_subfiles(): array {
    return array(
        'admin/pa-sinova-hub-admin.php',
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
    $isPublic = pa_sinova_is_public_frontend_request();
    $skipSet  = $isPublic ? array_flip(pa_sinova_admin_only_module_files()) : array();
    foreach (pa_sinova_core_module_files() as $paFile) {
        if (isset($skipSet[$paFile])) {
            continue;
        }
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
        'pa_kalender_kegiatan'         => 'pa-official-feeds-and-data.php',
        'pa_panggilan_ghaib'           => 'pa-official-feeds-and-data.php',
        'pa_panggilan_relaas'          => 'pa-official-feeds-and-data.php',
        'pa_statistik_perkara'         => 'pa-official-feeds-and-data.php',
        'pa_statistik_pegawai'         => 'pa-official-feeds-and-data.php',
        'pa_kpi_bar'                   => 'pa-official-feeds-and-data.php',
        'pa_inovasi_satker'            => 'pa-official-feeds-and-data.php',
        'pa_penelusuran_perkara'       => 'pa-official-feeds-and-data.php',
        'pa_pegawai_grid'              => 'pa-official-feeds-and-data.php',
        'pa_yurisdiksi_grid'           => 'pa-official-feeds-and-data.php',
        'pa_sinova_docs'               => 'pa-sinova-hub.php',
        'pa_sinova_zi_grid'            => 'pa-sinova-hub.php',
        'pa_central_feeds'             => 'pa-official-feeds-and-data.php',
        'pa_sinova_articles'           => 'pa-official-feeds-and-data.php',
        'pa_social_feed'               => 'pa-official-feeds-and-data.php',
        'pa_youtube_playlist'          => 'pa-official-feeds-and-data.php',
        'pa_sinova_latest_posts'       => 'pa-ui-performance-a11y.php',
        'pa_category_posts'            => 'pa-ui-performance-a11y.php',
        'pa_sinova_welcome_section'    => 'pa-ui-performance-a11y.php',
        'pa_pimpinan_showcase'         => 'pa-ui-performance-a11y.php',
        'pa_sinova_aco_card'           => 'pa-ui-performance-a11y.php',
        'pa_aco_channel'               => 'pa-ui-performance-a11y.php',
        'pa_sinova_schedule_dashboard' => 'pa-ui-performance-a11y.php',
        'pa_sinova_sipp_slide'         => 'pa-ui-performance-a11y.php',
        'pa_sinova_beranda'            => 'pa-ui-performance-a11y.php',
        'pa_visitor_stats'             => 'pa-ui-performance-a11y.php',
        'pa_html_box'                  => 'pa-content-studio.php',
        'pa_sinova_flyer'              => '00-pa-sinova-config.php',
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
    if (!empty($fimBase) && function_exists('pa_starter_security_log')) {
        pa_starter_security_log('fim-version-changed', $curStamp);
    }
    if (function_exists('pa_sinova_ensure_article_terms')) {
        pa_sinova_ensure_article_terms();
    }
    if (function_exists('pa_sinova_find_existing_page')) {
        $artPage = pa_sinova_find_existing_page('artikel-hukum');
        if ($artPage instanceof WP_Post && strpos((string) $artPage->post_content, '[pa_sinova_articles count="9" layout="grid"]') !== false) {
            wp_update_post(array(
                'ID'           => (int) $artPage->ID,
                'post_content' => str_replace('[pa_sinova_articles count="9" layout="grid"]', '[pa_sinova_articles count="9" layout="tabs"]', (string) $artPage->post_content),
            ));
        }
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
    $curVer       = defined('PA_SINOVA_STARTER_VERSION') ? (string) PA_SINOVA_STARTER_VERSION : '3.3.0';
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

    $cfg      = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $lastPing = get_option('pa_sinova_telemetry_last_ping', array());
    $prevDom  = is_array($lastPing) ? strtolower(trim((string) ($lastPing['domain'] ?? ''))) : '';
    $isAdopt  = function_exists('pa_sinova_is_adoption_mode') && pa_sinova_is_adoption_mode();
    $presetPing = $isAdopt
        ? 'adoption'
        : (function_exists('pa_sinova_normalize_theme_preset_key')
            ? pa_sinova_normalize_theme_preset_key((string) ($cfg['active_theme_preset'] ?? 'custom'))
            : sanitize_key((string) ($cfg['active_theme_preset'] ?? 'custom')));
    $payload  = array(
        'site_id'      => pa_sinova_telemetry_site_id(),
        'domain'       => $host,
        'satker_name'  => trim((string) ($cfg['satker_name'] ?? '')) ?: (get_bloginfo('name') ?: $host),
        'version'      => defined('PA_SINOVA_STARTER_VERSION') ? (string) PA_SINOVA_STARTER_VERSION : '3.3.8',
        'build'        => defined('PA_SINOVA_STARTER_BUILD') ? (string) PA_SINOVA_STARTER_BUILD : '',
        'php_version'  => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
        'wp_version'   => get_bloginfo('version') ?: '-',
        'runtime_mode' => (defined('PA_SINOVA_RUNTIME_MODE') && PA_SINOVA_RUNTIME_MODE === 'plugin') ? 'plugin' : 'mu-plugin',
        'theme_preset' => $presetPing !== '' ? $presetPing : 'custom',
        'navbar_style' => sanitize_key((string) ($cfg['navbar_style'] ?? 'classic')),
    );
    if ($prevDom !== '' && $prevDom !== $host && !pa_sinova_telemetry_is_local_host($prevDom)) {
        $payload['previous_domain'] = $prevDom;
    }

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
        'at'      => pa_sinova_format_now_local('d/m/Y H:i'),
        'ok'      => $ok,
        'version' => $payload['version'],
        'build'   => $payload['build'],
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
            'user-agent' => 'PA-SINOVA-Directory/' . (defined('PA_SINOVA_STARTER_VERSION') ? PA_SINOVA_STARTER_VERSION : '3.3.0'),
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
        $curHost = strtolower((string) parse_url(home_url('/'), PHP_URL_HOST));
        $curHost = (string) preg_replace('/:\d+$/', '', $curHost);
        if (!pa_sinova_telemetry_is_local_host($curHost)) {
            $lastPing = get_option('pa_sinova_telemetry_last_ping', array());
            $prevDom  = is_array($lastPing) ? strtolower(trim((string) ($lastPing['domain'] ?? ''))) : '';
            $prevVer  = is_array($lastPing) ? (string) ($lastPing['version'] ?? '') : '';
            $prevBld  = is_array($lastPing) ? (string) ($lastPing['build'] ?? '') : '';
            $curVer   = defined('PA_SINOVA_STARTER_VERSION') ? (string) PA_SINOVA_STARTER_VERSION : '';
            $curBld   = defined('PA_SINOVA_STARTER_BUILD') ? (string) PA_SINOVA_STARTER_BUILD : '';
            $changed  = ($prevDom !== '' && $prevDom !== $curHost)
                || ($prevVer !== '' && $prevVer !== $curVer)
                || ($prevBld !== '' && $curBld !== '' && $prevBld !== $curBld);
            if ($changed && !get_transient('pa_sinova_telemetry_sync_lock')) {
                set_transient('pa_sinova_telemetry_sync_lock', '1', 10 * MINUTE_IN_SECONDS);
                pa_sinova_telemetry_send_ping(false);
            }
        }
    } elseif (wp_next_scheduled('pa_sinova_weekly_telemetry_ping')) {
        wp_clear_scheduled_hook('pa_sinova_weekly_telemetry_ping');
    }
});

function pa_sinova_clear_settings_cache(): void {
    $GLOBALS['pa_sinova_settings_memo']       = null;
    $GLOBALS['pa_sinova_iframe_origins_memo'] = array();
}
add_action('update_option_pa_sinova_starter_settings', 'pa_sinova_clear_settings_cache');
add_action('add_option_pa_sinova_starter_settings', 'pa_sinova_clear_settings_cache');
add_action('delete_option_pa_sinova_starter_settings', 'pa_sinova_clear_settings_cache');
add_action('update_option_blogname', 'pa_sinova_clear_settings_cache');

function pa_sinova_get_settings(): array {
    $saved = get_option('pa_sinova_starter_settings', array());
    if (!is_array($saved)) {
        $saved = array();
    }
    $blogName = (string) get_bloginfo('name');
    $memo     = $GLOBALS['pa_sinova_settings_memo'] ?? null;
    if (
        is_array($memo)
        && ($memo['saved'] ?? null) === $saved
        && ($memo['blogname'] ?? null) === $blogName
        && is_array($memo['merged'] ?? null)
    ) {
        return $memo['merged'];
    }

    $defaults = array(
        'satker_name'              => $blogName ?: 'Pengadilan Agama Contoh Kelas I-A',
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
        'simtepa_urls'             => '',
        'simtepa_token'            => '',
        'simtepa_autosync'         => '1',
        'simtepa_sync_leader'      => '0',
        'pegawai_ppnpn_label'      => 'PPNPN',
        'pegawai_visible_groups'   => 'Pimpinan,Hakim,Kepaniteraan,Kesekretariatan,Fungsional,Pelaksana,PPNPN',
        'pegawai_hide_empty_groups' => '1',
        'pegawai_hidden_fields'    => '',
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
        'enable_panggilan_ghaib'   => '1',
        'enable_pta_announcements' => '1',
        'custom_login_slug'        => '',
        'enforce_mfa'              => '0',
        'hmac_secret'              => '',
        'turnstile_site_key'       => '',
        'turnstile_secret_key'     => '',
        'turnstile_verified_hash'  => '',
        'calendar_ics_url'         => '',
        'calendar_hide_external_meeting_links' => '1',
        'accent_palette'           => 'gold',
        'custom_color_mode'        => '0',
        'custom_primary_color'     => '#056e4f',
        'custom_accent_color'      => '#C9A227',
        'hero_overlay_color'       => '',
        'hero_overlay_opacity'     => 72,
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
        'navbar_style'             => 'classic',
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
        'footer_credit_text'        => '',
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
        'announcements_tab_order'   => 'satker,ghaib,ma,badilag,pta',
        'announcements_default_tab' => 'auto',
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
        'services_style'            => 'cards',
        'active_theme_preset'       => 'custom',
        'hero_photo_url'            => '',
        'hero_photo_caption'        => 'Gedung Pelayanan Terpadu Satu Pintu (PTSP) & Ruang Sidang',
        'hero_pattern'              => 'islamic',
        'leader_display_mode'       => 'single',
        'leader_coverflow_limit'    => 9,
        'leader_coverflow_title'    => '',
        'leader_coverflow_subtitle' => '',
        'leader_title'              => 'Ketua Pengadilan Agama',
        'leader_photo_url'          => '',
        'leader_motto'              => 'Melayani dengan Integritas, Profesionalitas, dan Transparansi',
        'social_instagram'          => '',
        'social_youtube'            => '',
        'social_facebook'           => '',
        'social_tiktok'             => '',
        'social_whatsapp'           => '',
        'social_feed_enabled'       => '0',
        'social_feed_title'         => 'Sorotan Media Sosial',
        'social_feed_count'         => 4,
        'social_feed_ig_rss'        => '',
        'social_feed_yt_channel'    => '',
        'social_feed_tt_rss'        => '',
        'social_feed_fb_rss'        => '',
        'social_feed_x_rss'         => '',
        'social_feed_manual_items'  => '',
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
        'youtube_playlist_id'       => '',
        'youtube_manual_urls'       => '',
        'youtube_section_title'     => 'Kanal YouTube & Playlist Satker',
        'post_sidebar_mode'         => 'right',
        'page_sidebar_mode'         => 'auto',
        'sidebar_show_search'       => '1',
        'sidebar_show_toc'          => '1',
        'sidebar_show_recent'       => '1',
        'sidebar_show_services'     => '1',
        'sidebar_show_youtube'      => '0',
        'sidebar_recent_cat'        => '',
        'sipp_list_source_mode'     => 'auto',
        'header_top_style'          => 'emerald',
        'schedule_style'            => 'classic',
        'docs_display_style'        => 'auto',
        'statistik_source_mode'     => 'auto',
        'statistik_iframe_url'      => '',
        'statistik_sipp_autosync'   => '1',
        'struktur_simtepa_url'      => '',
        'struktur_simtepa_autosync' => '1',
        'simtepa_statistik_url'     => '',
        'simtepa_statistik_autosync'=> '1',
        'popup_enabled'             => '0',
        'popup_badge'               => 'PENGUMUMAN RESMI',
        'popup_title'               => 'Informasi Penting Pelayanan',
        'popup_body'                => '',
        'popup_image_url'           => '',
        'popup_cta_label'           => 'Selengkapnya',
        'popup_cta_url'             => '',
        'popup_frequency'           => 'session',
        'popup_scope'               => 'home',
        'responsivevoice_api_key'   => '',
        'ghaib_service_label'       => 'Panggilan Ghaib',
        'submenu_icons_enabled'     => '0',
        'mm_sync_page_titles'       => '1',
    );
    $merged = array_merge($defaults, $saved);
    if (!empty($merged['active_theme_preset'])) {
        $merged['active_theme_preset'] = pa_sinova_normalize_theme_preset_key((string) $merged['active_theme_preset']);
    }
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

    $GLOBALS['pa_sinova_settings_memo'] = array(
        'saved'    => $saved,
        'blogname' => $blogName,
        'merged'   => $merged,
    );

    return $merged;
}

/**
 * Mengekstrak hanya API Key ResponsiveVoice (mis. "JPFQle2K") dari input mentah
 * baik berupa kode kunci langsung, URL lengkap responsivevoice.org, maupun tag <script>.
 */
function pa_sinova_extract_responsivevoice_key(string $raw): string {
    $val = html_entity_decode(trim($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if ($val === '') {
        return '';
    }
    if ((preg_match('#https?://#i', $val) || strpos($val, '/') !== false || strpos($val, '<') !== false)
        && stripos($val, 'responsivevoice.org') === false) {
        return '';
    }
    if (preg_match('/[?&]key\s*=\s*([A-Za-z0-9_-]{4,64})/i', $val, $m)) {
        return $m[1];
    }
    if (preg_match('/^[A-Za-z0-9_-]{4,64}$/', $val)) {
        return $val;
    }
    return '';
}

/**
 * Mengembalikan informasi zona waktu resmi peradilan (WIB / WITA / WIT).
 * Menerima string kode zona ('WIB'/'WITA'/'WIT'), null, maupun array $cfg secara defensif.
 */
function pa_sinova_timezone_info($zone = null): array {
    $cfg = pa_sinova_get_settings();
    if (is_array($zone)) {
        $zone = isset($zone['timezone_zone']) ? (string) $zone['timezone_zone'] : null;
    } elseif ($zone !== null && !is_string($zone)) {
        $zone = (string) $zone;
    }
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
 * Apakah fitur & menu Panggilan Ghaib aktif (dapat dinonaktifkan oleh PTA atau satker yang tidak memerlukan).
 */
function pa_sinova_is_ghaib_enabled(?array $cfg = null): bool {
    if ($cfg === null) {
        $cfg = pa_sinova_get_settings();
    }
    return ((string) ($cfg['enable_panggilan_ghaib'] ?? '1')) !== '0';
}

/**
 * Apakah fitur Pengumuman PTA Wilayah aktif dan memiliki sumber RSS PTA.
 */
function pa_sinova_is_pta_announcements_enabled(?array $cfg = null): bool {
    if ($cfg === null) {
        $cfg = pa_sinova_get_settings();
    }
    if (((string) ($cfg['enable_pta_announcements'] ?? '1')) === '0') {
        return false;
    }
    return trim((string) ($cfg['rss_pta_url'] ?? '')) !== '';
}

add_filter('wp_get_nav_menu_items', static function ($items) {
    if (!is_array($items) || empty($items) || (function_exists('is_admin') && is_admin())) {
        return $items;
    }
    if (pa_sinova_is_ghaib_enabled()) {
        return $items;
    }
    $hiddenIds = array();
    foreach ($items as $it) {
        if (!is_object($it)) {
            continue;
        }
        $url  = strtolower((string) ($it->url ?? ''));
        $slug = '';
        if (($it->object ?? '') === 'page' && !empty($it->object_id) && function_exists('get_post_field')) {
            $slug = strtolower((string) get_post_field('post_name', (int) $it->object_id));
        }
        $isGhaib = ($slug === 'panggilan-ghaib')
            || (strpos($url, '/panggilan-ghaib') !== false);
        if ($isGhaib && !empty($it->ID)) {
            $hiddenIds[(int) $it->ID] = true;
        }
    }
    if (empty($hiddenIds)) {
        return $items;
    }
    $out = array();
    foreach ($items as $it) {
        $id  = is_object($it) ? (int) ($it->ID ?? 0) : 0;
        $pid = is_object($it) ? (int) ($it->menu_item_parent ?? 0) : 0;
        if (isset($hiddenIds[$id]) || ($pid > 0 && isset($hiddenIds[$pid]))) {
            continue;
        }
        $out[] = $it;
    }
    return array_values($out);
}, 20);

/**
 * Format waktu sekarang sesuai zona waktu satker (WIB / WITA / WIT).
 */
function pa_sinova_format_now_local(string $format = 'd/m/Y H:i', ?string $zone = null): string {
    $info = pa_sinova_timezone_info($zone);
    try {
        $dt = new DateTimeImmutable('now', new DateTimeZone($info['tz']));
        return $dt->format($format) . ' ' . $info['zone'];
    } catch (\Throwable $e) {
        return wp_date($format) . ' ' . $info['zone'];
    }
}

/**
 * Normalisasi kode warna hex (#RGB atau #RRGGBB) menjadi #rrggbb yang valid.
 */
function pa_sinova_sanitize_hex_color(string $raw, string $fallback = ''): string {
    $v = trim($raw);
    if ($v === '') {
        return $fallback;
    }
    if ($v[0] !== '#') {
        $v = '#' . $v;
    }
    if (preg_match('/^#([0-9a-fA-F]{3})$/', $v, $m)) {
        $s = strtolower($m[1]);
        return '#' . $s[0] . $s[0] . $s[1] . $s[1] . $s[2] . $s[2];
    }
    if (preg_match('/^#([0-9a-fA-F]{6})$/', $v, $m)) {
        return '#' . strtolower($m[1]);
    }
    return $fallback;
}

/**
 * Konversi hex #rrggbb ke triplet RGB ("r, g, b") untuk dipakai di rgba(...).
 */
function pa_sinova_hex_to_rgb_triplet(string $hex, string $fallback = '2, 44, 34'): string {
    $norm = pa_sinova_sanitize_hex_color($hex, '');
    if ($norm === '') {
        return $fallback;
    }
    $r = hexdec(substr($norm, 1, 2));
    $g = hexdec(substr($norm, 3, 2));
    $b = hexdec(substr($norm, 5, 2));
    return $r . ', ' . $g . ', ' . $b;
}

/**
 * Gelapkan (< 1.0) atau cerahkan (> 1.0) warna hex secara proporsional.
 */
function pa_sinova_adjust_hex_brightness(string $hex, float $factor): string {
    $norm = pa_sinova_sanitize_hex_color($hex, '#056e4f');
    $r    = hexdec(substr($norm, 1, 2));
    $g    = hexdec(substr($norm, 3, 2));
    $b    = hexdec(substr($norm, 5, 2));
    if ($factor <= 1.0) {
        $f = max(0.0, $factor);
        $r = (int) round($r * $f);
        $g = (int) round($g * $f);
        $b = (int) round($b * $f);
    } else {
        $t = min(1.0, $factor - 1.0);
        $r = (int) round($r + ((255 - $r) * $t));
        $g = (int) round($g + ((255 - $g) * $t));
        $b = (int) round($b + ((255 - $b) * $t));
    }
    $r = max(0, min(255, $r));
    $g = max(0, min(255, $g));
    $b = max(0, min(255, $b));
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}

/**
 * Validasi dan normalisasi format jam "HH:MM" (menerima "08.00", "8:00", "08:00").
 */
function pa_sinova_sanitize_hhmm(string $raw, string $fallback): string {
    $s = trim(str_replace('.', ':', $raw));
    if (preg_match('/^(\d{1,2}):(\d{2})$/', $s, $m)) {
        $h = (int) $m[1];
        $i = (int) $m[2];
        if ($h >= 0 && $h <= 23 && $i >= 0 && $i <= 59) {
            return sprintf('%02d:%02d', $h, $i);
        }
    }
    return $fallback;
}

/**
 * Konversi jam "HH:MM" menjadi menit sejak 00:00.
 */
function pa_sinova_hhmm_to_minutes(string $hhmm): int {
    $norm = pa_sinova_sanitize_hhmm($hhmm, '00:00');
    $parts = explode(':', $norm);
    return ((int) $parts[0] * 60) + (int) ($parts[1] ?? 0);
}

/**
 * Format jam "HH:MM" ke gaya Indonesia "HH.MM".
 */
function pa_sinova_format_hhmm_id(string $hhmm): string {
    return str_replace(':', '.', pa_sinova_sanitize_hhmm($hhmm, '08:00'));
}

/**
 * Kembalikan jadwal lengkap operasional PTSP (buka, tutup, istirahat, shalat Jumat, & zona waktu).
 */
function pa_sinova_ptsp_schedule(?array $cfg = null): array {
    $cfg    = is_array($cfg) ? $cfg : pa_sinova_get_settings();
    $tzInfo = pa_sinova_timezone_info((string) ($cfg['timezone_zone'] ?? ''));
    $zone   = $tzInfo['zone'];

    $mtOpen  = pa_sinova_sanitize_hhmm((string) ($cfg['ptsp_mon_thu_open'] ?? '08:00'), '08:00');
    $mtClose = pa_sinova_sanitize_hhmm((string) ($cfg['ptsp_mon_thu_close'] ?? '16:30'), '16:30');
    if (pa_sinova_hhmm_to_minutes($mtClose) <= pa_sinova_hhmm_to_minutes($mtOpen)) {
        $mtOpen  = '08:00';
        $mtClose = '16:30';
    }
    $mtBrkOn = (($cfg['ptsp_mon_thu_break_on'] ?? '1') === '1');
    $mtBrkS  = pa_sinova_sanitize_hhmm((string) ($cfg['ptsp_mon_thu_break_start'] ?? '12:00'), '12:00');
    $mtBrkE  = pa_sinova_sanitize_hhmm((string) ($cfg['ptsp_mon_thu_break_end'] ?? '13:00'), '13:00');
    $mtBrkValid = $mtBrkOn
        && pa_sinova_hhmm_to_minutes($mtBrkE) > pa_sinova_hhmm_to_minutes($mtBrkS)
        && pa_sinova_hhmm_to_minutes($mtBrkS) >= pa_sinova_hhmm_to_minutes($mtOpen)
        && pa_sinova_hhmm_to_minutes($mtBrkE) <= pa_sinova_hhmm_to_minutes($mtClose);

    $frOpen  = pa_sinova_sanitize_hhmm((string) ($cfg['ptsp_fri_open'] ?? '08:00'), '08:00');
    $frClose = pa_sinova_sanitize_hhmm((string) ($cfg['ptsp_fri_close'] ?? '17:00'), '17:00');
    if (pa_sinova_hhmm_to_minutes($frClose) <= pa_sinova_hhmm_to_minutes($frOpen)) {
        $frOpen  = '08:00';
        $frClose = '17:00';
    }
    $frBrkOn = (($cfg['ptsp_fri_break_on'] ?? '1') === '1');
    $frBrkS  = pa_sinova_sanitize_hhmm((string) ($cfg['ptsp_fri_break_start'] ?? '11:30'), '11:30');
    $frBrkE  = pa_sinova_sanitize_hhmm((string) ($cfg['ptsp_fri_break_end'] ?? '13:30'), '13:30');
    $frBrkValid = $frBrkOn
        && pa_sinova_hhmm_to_minutes($frBrkE) > pa_sinova_hhmm_to_minutes($frBrkS)
        && pa_sinova_hhmm_to_minutes($frBrkS) >= pa_sinova_hhmm_to_minutes($frOpen)
        && pa_sinova_hhmm_to_minutes($frBrkE) <= pa_sinova_hhmm_to_minutes($frClose);
    $frBrkLabel = trim(sanitize_text_field((string) ($cfg['ptsp_fri_break_label'] ?? 'Istirahat / Shalat Jumat')));
    if ($frBrkLabel === '') {
        $frBrkLabel = 'Istirahat / Shalat Jumat';
    }

    $mtText = pa_sinova_format_hhmm_id($mtOpen) . ' – ' . pa_sinova_format_hhmm_id($mtClose) . ' ' . $zone;
    if ($mtBrkValid) {
        $mtText .= ' (Istirahat ' . pa_sinova_format_hhmm_id($mtBrkS) . '–' . pa_sinova_format_hhmm_id($mtBrkE) . ')';
    }
    $frText = pa_sinova_format_hhmm_id($frOpen) . ' – ' . pa_sinova_format_hhmm_id($frClose) . ' ' . $zone;
    if ($frBrkValid) {
        $frText .= ' (' . $frBrkLabel . ' ' . pa_sinova_format_hhmm_id($frBrkS) . '–' . pa_sinova_format_hhmm_id($frBrkE) . ')';
    }

    return array(
        'zone'         => $zone,
        'tz'           => $tzInfo['tz'],
        'offset'       => (int) $tzInfo['offset'],
        'mon_thu'      => array(
            'open'            => $mtOpen,
            'close'           => $mtClose,
            'open_min'        => pa_sinova_hhmm_to_minutes($mtOpen),
            'close_min'       => pa_sinova_hhmm_to_minutes($mtClose),
            'break_on'        => $mtBrkValid,
            'break_start'     => $mtBrkS,
            'break_end'       => $mtBrkE,
            'break_start_min' => pa_sinova_hhmm_to_minutes($mtBrkS),
            'break_end_min'   => pa_sinova_hhmm_to_minutes($mtBrkE),
        ),
        'fri'          => array(
            'open'            => $frOpen,
            'close'           => $frClose,
            'open_min'        => pa_sinova_hhmm_to_minutes($frOpen),
            'close_min'       => pa_sinova_hhmm_to_minutes($frClose),
            'break_on'        => $frBrkValid,
            'break_start'     => $frBrkS,
            'break_end'       => $frBrkE,
            'break_start_min' => pa_sinova_hhmm_to_minutes($frBrkS),
            'break_end_min'   => pa_sinova_hhmm_to_minutes($frBrkE),
            'break_label'     => $frBrkLabel,
        ),
        'mon_thu_text' => $mtText,
        'fri_text'     => $frText,
        'tooltip_text' => 'PTSP: Senin–Kamis ' . $mtText . ' · Jumat ' . $frText,
    );
}

/**
 * Evaluasi status layanan PTSP pada hari ($dow: 0=Minggu..6=Sabtu) dan menit ($mins) tertentu.
 */
function pa_sinova_ptsp_status_at(array $sched, int $dow, int $mins): array {
    if ($dow >= 1 && $dow <= 4) {
        $mt = $sched['mon_thu'];
        if ($mins >= (int) $mt['open_min'] && $mins < (int) $mt['close_min']) {
            if (!empty($mt['break_on']) && $mins >= (int) $mt['break_start_min'] && $mins < (int) $mt['break_end_min']) {
                return array('state' => 'break', 'label' => '● Istirahat PTSP');
            }
            return array('state' => 'open', 'label' => '● PTSP Buka');
        }
        return array('state' => 'closed', 'label' => '● PTSP Tutup');
    }
    if ($dow === 5) {
        $fr = $sched['fri'];
        if ($mins >= (int) $fr['open_min'] && $mins < (int) $fr['close_min']) {
            if (!empty($fr['break_on']) && $mins >= (int) $fr['break_start_min'] && $mins < (int) $fr['break_end_min']) {
                $rawLbl = trim((string) ($fr['break_label'] ?? 'Istirahat / Shalat Jumat'));
                $short  = (stripos($rawLbl, 'jumat') !== false) ? 'Shalat Jumat' : mb_substr($rawLbl, 0, 24, 'UTF-8');
                return array('state' => 'break', 'label' => '● ' . $short);
            }
            return array('state' => 'open', 'label' => '● PTSP Buka');
        }
        return array('state' => 'closed', 'label' => '● PTSP Tutup');
    }
    return array('state' => 'closed', 'label' => '● PTSP Tutup');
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


/**
 * Katalog 5 infografis layanan publik bawaan (SVG self-hosted, ringan & bebas skrip eksternal).
 */
function pa_sinova_flyer_catalog(): array {
    return array(
        'alur-berperkara' => array(
            'id'          => 'alur-berperkara',
            'file'        => 'flyer-alur-berperkara.svg',
            'title'       => 'Alur Berperkara di Pengadilan Agama',
            'subtitle'    => '5 tahapan resmi dari pendaftaran PTSP/e-Court hingga pengambilan produk pengadilan.',
            'target_slug' => 'prosedur-berperkara',
            'shortcode'   => '[pa_sinova_flyer id="alur-berperkara"]',
        ),
        'layanan-disabilitas' => array(
            'id'          => 'layanan-disabilitas',
            'file'        => 'flyer-layanan-disabilitas.svg',
            'title'       => 'Layanan Ramah Disabilitas & Kelompok Rentan',
            'subtitle'    => 'Fasilitas ramp, loket prioritas, pendampingan PTSP, Braille/JBI, dan aksesibilitas digital.',
            'target_slug' => 'disabilitas',
            'shortcode'   => '[pa_sinova_flyer id="layanan-disabilitas"]',
        ),
        'prodeo-posbakum' => array(
            'id'          => 'prodeo-posbakum',
            'file'        => 'flyer-prodeo-posbakum.svg',
            'title'       => 'Layanan Prodeo (Rp 0) & Posbakum Gratis',
            'subtitle'    => 'Konsultasi hukum Posbakum dan pembebasan biaya perkara (DIPA) bagi warga tidak mampu.',
            'target_slug' => 'standar-maklumat-pelayanan',
            'shortcode'   => '[pa_sinova_flyer id="prodeo-posbakum"]',
        ),
        'panjar-biaya' => array(
            'id'          => 'panjar-biaya',
            'file'        => 'flyer-panjar-biaya.svg',
            'title'       => 'Transparansi Panjar Biaya & Pengembalian Sisa Panjar',
            'subtitle'    => 'Komponen biaya resmi SK Ketua, pembayaran non-tunai VA/bank, dan hak pengembalian sisa panjar.',
            'target_slug' => 'biaya-proses-berperkara',
            'shortcode'   => '[pa_sinova_flyer id="panjar-biaya"]',
        ),
        'pengaduan-siwas' => array(
            'id'          => 'pengaduan-siwas',
            'file'        => 'flyer-pengaduan-siwas.svg',
            'title'       => 'Saluran Pengaduan Resmi & SIWAS MA RI',
            'subtitle'    => 'Layanan pengaduan lewat SIWAS MA RI, Meja Pengaduan PTSP, dan SP4N-LAPOR!',
            'target_slug' => 'layanan-pengaduan',
            'shortcode'   => '[pa_sinova_flyer id="pengaduan-siwas"]',
        ),
    );
}

/**
 * Render kartu infografis edukasi publik via shortcode [pa_sinova_flyer id="..."].
 */
function pa_sinova_flyer_render(string $id, bool $withCaption = true): string {
    $key     = sanitize_key($id);
    $catalog = pa_sinova_flyer_catalog();
    if ($key === '' || !isset($catalog[$key])) {
        return '';
    }
    $item     = $catalog[$key];
    $url      = pa_sinova_asset_url((string) $item['file']);
    if ($url === '') {
        return '';
    }
    $title    = (string) $item['title'];
    $subtitle = (string) $item['subtitle'];
    $out      = '<figure class="pa-flyer-figure">'
        . '<a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer" class="pa-flyer-link" aria-label="' . esc_attr('Lihat ukuran penuh: ' . $title) . '">'
        . '<img src="' . esc_url($url) . '" alt="' . esc_attr($title . ' — ' . $subtitle) . '" width="960" height="540" loading="lazy" decoding="async">'
        . '</a>';
    if ($withCaption) {
        $out .= '<figcaption class="pa-flyer-caption">'
            . '<span><strong>' . esc_html($title) . '</strong> &middot; ' . esc_html($subtitle) . '</span>'
            . '<a class="pa-flyer-dl" href="' . esc_url($url) . '" download="' . esc_attr((string) $item['file']) . '">Unduh Infografis &#8599;</a>'
            . '</figcaption>';
    }
    $out .= '</figure>';
    return $out;
}

add_shortcode('pa_sinova_flyer', static function ($atts): string {
    $a = shortcode_atts(array(
        'id'      => '',
        'caption' => '1',
    ), is_array($atts) ? $atts : array(), 'pa_sinova_flyer');
    return pa_sinova_flyer_render((string) $a['id'], (string) $a['caption'] !== '0');
});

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
    if (strpos($xfp, 'https') === 0) {
        return true;
    }
    $xfSsl = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_SSL'] ?? ''));
    if ($xfSsl === 'on' || $xfSsl === '1') {
        return true;
    }
    $cfVisitor = strtolower((string) ($_SERVER['HTTP_CF_VISITOR'] ?? ''));
    return ($cfVisitor !== '' && strpos($cfVisitor, '"https"') !== false);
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
 * Menormalkan tautan dokumen eksternal (khususnya Google Drive/Docs multi-akun `/u/N/`) agar URL publik selalu kanonik.
 */
function pa_sinova_normalize_external_doc_url(string $url): string {
    $clean = trim($url);
    if ($clean === '') {
        return '';
    }
    if (stripos($clean, 'http://') === 0 && preg_match('#^http://(?:drive|docs|drive\.usercontent)\.google\.com/#i', $clean)) {
        $clean = 'https://' . substr($clean, 7);
    }
    if (preg_match('#^https://drive\.google\.com/#i', $clean)) {
        $clean = (string) preg_replace('#^(https://drive\.google\.com/file/)u/\d+/(d/[A-Za-z0-9_-]+)#i', '$1$2', $clean);
        $clean = (string) preg_replace('#^(https://drive\.google\.com/drive/)u/\d+/(folders/[A-Za-z0-9_-]+)#i', '$1$2', $clean);
        $clean = (string) preg_replace('#^(https://drive\.google\.com/)u/\d+/((?:open|uc|thumbnail)\b)#i', '$1$2', $clean);
    } elseif (preg_match('#^https://docs\.google\.com/#i', $clean)) {
        $clean = (string) preg_replace('#^(https://docs\.google\.com/)u/\d+/((?:document|spreadsheets|presentation|forms)/d/[A-Za-z0-9_-]+)#i', '$1$2', $clean);
    }
    return $clean;
}

/**
 * Mengurai tautan dokumen/relaas menjadi info pratinjau terpadu (Google Drive, Docs, PDF, Gambar, Folder, atau Tautan Luar).
 */
function pa_sinova_resolve_doc_preview_info(string $url, bool $knownPdf = false): array {
    $empty = array(
        'kind'         => 'none',
        'preview_url'  => '',
        'open_url'     => '',
        'drive_id'     => '',
        'source_label' => '',
    );
    $raw = trim(html_entity_decode($url, ENT_QUOTES, 'UTF-8'));
    if ($raw === '') {
        return $empty;
    }
    $clean = esc_url_raw($raw, array('http', 'https'));
    if ($clean === '' || strpos($clean, '//') === 0) {
        return $empty;
    }
    $clean = pa_sinova_normalize_external_doc_url($clean);
    if (stripos($clean, 'http://') === 0 && function_exists('pa_starter_is_https_request') && pa_starter_is_https_request()) {
        $host     = strtolower((string) parse_url($clean, PHP_URL_HOST));
        $siteHost = function_exists('home_url') ? strtolower((string) parse_url((string) home_url('/'), PHP_URL_HOST)) : '';
        if ($host !== '' && ($host === $siteHost || substr($host, -6) === '.go.id' || substr($host, -12) === '.badilag.net')) {
            $clean = 'https://' . substr($clean, 7);
        }
    }

    if (preg_match('#drive\.google\.com/(?:drive/(?:u/\d+/)?)?folders/#i', $clean)) {
        return array(
            'kind'         => 'folder',
            'preview_url'  => '',
            'open_url'     => $clean,
            'drive_id'     => '',
            'source_label' => 'Folder Google Drive',
        );
    }

    $drivePatterns = array(
        '#drive\.google\.com/file/(?:u/\d+/)?d/([A-Za-z0-9_-]{5,})#i',
        '#drive\.google\.com/(?:u/\d+/)?(?:open|uc|thumbnail)\?(?:[^\#]*&)?id=([A-Za-z0-9_-]{5,})#i',
        '#drive\.usercontent\.google\.com/download\?(?:[^\#]*&)?id=([A-Za-z0-9_-]{5,})#i',
    );
    foreach ($drivePatterns as $pat) {
        if (preg_match($pat, $clean, $dm)) {
            $id = (string) $dm[1];
            return array(
                'kind'         => 'gdrive',
                'preview_url'  => 'https://drive.google.com/file/d/' . $id . '/preview',
                'open_url'     => $clean,
                'drive_id'     => $id,
                'source_label' => 'Google Drive',
            );
        }
    }

    if (preg_match('#docs\.google\.com/(?:u/\d+/)?(document|spreadsheets|presentation)/d/([A-Za-z0-9_-]{5,})#i', $clean, $gm)) {
        $docType = strtolower((string) $gm[1]);
        $id      = (string) $gm[2];
        return array(
            'kind'         => 'gdocs',
            'preview_url'  => 'https://docs.google.com/' . $docType . '/d/' . $id . '/preview',
            'open_url'     => $clean,
            'drive_id'     => $id,
            'source_label' => 'Google Docs',
        );
    }

    if (preg_match('/\.(?:jpe?g|png|webp|gif|avif|svg)(?:$|\?|\#)/i', $clean)) {
        return array(
            'kind'         => 'image',
            'preview_url'  => $clean,
            'open_url'     => $clean,
            'drive_id'     => '',
            'source_label' => 'Gambar Relaas',
        );
    }

    if ($knownPdf || preg_match('/\.pdf(?:$|\?|\#)/i', $clean)) {
        return array(
            'kind'         => 'pdf',
            'preview_url'  => $clean,
            'open_url'     => $clean,
            'drive_id'     => '',
            'source_label' => 'Dokumen PDF',
        );
    }

    return array(
        'kind'         => 'external',
        'preview_url'  => '',
        'open_url'     => $clean,
        'drive_id'     => '',
        'source_label' => 'Tautan Resmi',
    );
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
                $isAuto  = (bool) preg_match('/\bheight\s*=\s*["\']?auto\b|\bdata-pa-iframe-auto\s*=\s*["\']?1\b|\bdata-height-mode\s*=\s*["\']?auto\b/i', $attrsRaw);
                $height  = preg_match('/\bheight\s*=\s*(?:"?(\d{2,4})"?)/i', $attrsRaw, $mH)
                    ? max(200, min(3000, (int) $mH[1]))
                    : ($isAuto ? 560 : 440);
                $safeUrl   = str_replace(array('[', ']'), array('&#91;', '&#93;'), esc_attr($embed['url']));
                $safeTitle = str_replace(array('[', ']'), array('&#91;', '&#93;'), esc_attr($ifTitle));
                return sprintf(
                    '[pa_iframe url="%s" title="%s" height="%d"%s]',
                    $safeUrl,
                    $safeTitle,
                    $height,
                    $isAuto ? ' height_mode="auto"' : ''
                );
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
    if ((stripos($norm, 'data-preview-url') !== false || stripos($norm, 'data-url=') !== false) && preg_match_all('/\bdata-(?:preview-url|url)\s*=\s*(?:"(https:\/\/[^"]+)"|\'(https:\/\/[^\']+)\')/i', $norm, $mPrevAttr, PREG_SET_ORDER)) {
        foreach ($mPrevAttr as $m) {
            $u = trim((string) ($m[1] ?: ($m[2] ?? '')));
            if ($u !== '') {
                $urls[] = $u;
            }
        }
    }
    if (stripos($norm, '"preview_url"') !== false && preg_match_all('/"preview_url"\s*:\s*"(https:\/\/[^"]+)"/i', $norm, $mPrevJson, PREG_SET_ORDER)) {
        foreach ($mPrevJson as $m) {
            $u = trim((string) ($m[1] ?? ''));
            if ($u !== '') {
                $urls[] = $u;
            }
        }
    }
    return array_values(array_unique($urls));
}

function pa_sinova_iframe_origins(?string $extraHtml = null): array {
    $cfg      = pa_sinova_get_settings();
    $qObjId   = (function_exists('get_queried_object_id') && isset($GLOBALS['wp_the_query']) && is_object($GLOBALS['wp_the_query'])) ? (int) get_queried_object_id() : 0;
    $isAdm    = function_exists('is_admin') && is_admin() ? '1' : '0';
    $scanHtml = is_string($extraHtml) && $extraHtml !== ''
        ? $extraHtml
        : (!empty($GLOBALS['pa_early_cache_html']) && is_string($GLOBALS['pa_early_cache_html']) ? $GLOBALS['pa_early_cache_html'] : '');
    $memoKey  = $isAdm . ':' . $qObjId . ':' . md5((string) $scanHtml . '|' . wp_json_encode(array(
        $cfg['sipp_slide_url'] ?? '',
        $cfg['sipp_url'] ?? '',
        $cfg['yurisdiksi_map_resolved'] ?? '',
        $cfg['maps_url'] ?? '',
        $cfg['statistik_iframe_url'] ?? '',
        $cfg['aco_url'] ?? '',
        $cfg['iframe_origins'] ?? array(),
        $cfg['yurisdiksi_map_url'] ?? '',
    )));
    if (isset($GLOBALS['pa_sinova_iframe_origins_memo'][$memoKey]) && is_array($GLOBALS['pa_sinova_iframe_origins_memo'][$memoKey])) {
        return $GLOBALS['pa_sinova_iframe_origins_memo'][$memoKey];
    }

    $origins = array(
        "'self'",
        'https://*.go.id',
        'https://*.mahkamahagung.go.id',
        'https://*.badilag.net',
        'https://drive.google.com',
        'https://docs.google.com',
        'https://calendar.google.com',
        'https://www.google.com',
        'https://*.google.com',
        'https://*.googleusercontent.com',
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
            (string) ($cfg['statistik_iframe_url'] ?? ''),
            (string) ($cfg['aco_url'] ?? ''),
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
        if (!empty($block['config']['aco_url'])) {
            $targets[] = $block['config']['aco_url'];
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
    $outOrigins = array_values(array_unique($origins));
    $GLOBALS['pa_sinova_iframe_origins_memo'][$memoKey] = $outOrigins;
    return $outOrigins;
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
    $ver = defined('PA_SINOVA_STARTER_VERSION') ? (string) PA_SINOVA_STARTER_VERSION : '3.3.0';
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
    $path = strtolower((string) wp_parse_url($url, PHP_URL_PATH));
    if ($host === '') {
        return array('blocked' => false, 'reason' => '');
    }
    $siteHost = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
    if ($host === $siteHost) {
        return array('blocked' => false, 'reason' => '');
    }
    // Domain yang diketahui mendukung embed resmi secara aman (tanpa HTTP probe)
    $knownSafeHosts = array(
        'www.youtube.com',
        'youtube.com',
        'www.youtube-nocookie.com',
        'youtu.be',
        'docs.google.com',
        'drive.google.com',
        'calendar.google.com',
        'maps.google.com',
        'lookerstudio.google.com',
        'datastudio.google.com',
        'www.openstreetmap.org',
        'cctv.badilag.net',
        'www.canva.com',
        'forms.gle',
    );
    if (
        in_array($host, $knownSafeHosts, true)
        || (in_array($host, array('www.google.com', 'google.com', 'www.google.co.id', 'google.co.id'), true) && strpos($path, '/maps') === 0)
    ) {
        return array('blocked' => false, 'reason' => '', 'is_dirput' => false);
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
    // Jangan pernah memblokir rendering publik dengan HTTP HEAD/GET sinkron 5-10 detik saat cache dingin
    $canProbeSync = $bypassCache
        || (function_exists('is_admin') && is_admin())
        || (defined('DOING_CRON') && DOING_CRON)
        || (function_exists('wp_doing_ajax') && wp_doing_ajax());
    if (!$canProbeSync) {
        return array('blocked' => false, 'reason' => '', 'is_dirput' => false);
    }
    $res  = array('blocked' => false, 'reason' => '', 'is_dirput' => false);
    $resp = wp_remote_head($url, array(
        'timeout'     => 5,
        'redirection' => 5,
        'sslverify'   => true,
        'user-agent'  => 'PA-SINOVA-IframeCheck/' . (defined('PA_SINOVA_STARTER_VERSION') ? PA_SINOVA_STARTER_VERSION : '3.3.0'),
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
function pa_sinova_render_smart_iframe(string $rawUrl, string $title = 'Konten Sematan', int $height = 480, bool $withTopLink = true, string $heightMode = 'fixed'): string {
    $embed = pa_sinova_sanitize_https_embed_url($rawUrl);
    if ($embed['url'] === '') {
        return '';
    }
    $title  = sanitize_text_field(html_entity_decode($title, ENT_QUOTES, 'UTF-8')) ?: 'Konten Sematan';
    $url    = $embed['url'];
    $height = max(200, min(3000, $height));
    $isAuto = (strtolower(trim($heightMode)) === 'auto');
    if ($embed['origin'] === 'https://drive.google.com' && preg_match('#^/file/(?:u/\d+/)?d/([a-zA-Z0-9_-]+)(?:/|$)#', (string) wp_parse_url($url, PHP_URL_PATH), $file)) {
        $query = wp_parse_url($url, PHP_URL_QUERY);
        $url = 'https://drive.google.com/file/d/' . $file[1] . '/preview' . ($query ? '?' . $query : '');
    } elseif ($embed['origin'] === 'https://docs.google.com' && preg_match('#^/(?:u/\d+/)?(document|spreadsheets|presentation)/d/([a-zA-Z0-9_-]+)(?:/|$)#i', (string) wp_parse_url($url, PHP_URL_PATH), $gdoc)) {
        $query = wp_parse_url($url, PHP_URL_QUERY);
        $url = 'https://docs.google.com/' . strtolower($gdoc[1]) . '/d/' . $gdoc[2] . '/preview' . ($query ? '?' . $query : '');
    }

    $initHeight = $height;
    if ($isAuto && $initHeight < 620) {
        $hostLower = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
        if (in_array($hostLower, array('instagram.com', 'www.instagram.com', 'instagr.am'), true)) {
            $initHeight = 620;
        }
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
    $autoAttrs  = $isAuto ? 'data-pa-iframe-auto="1" data-pa-fallback-h="' . (int) $initHeight . '" ' : '';
    $frameStyle = 'width:100%;height:' . (int) $initHeight . 'px;border:0;display:block;' . ($isAuto ? 'transition:height .2s ease;' : '');
    return '<div class="pa-iframe-content" style="border-radius:12px;overflow:hidden;border:1px solid #d5e6dc;background:#fff;">'
        . ($link !== '' ? '<div style="padding:8px 12px 0;background:#f8fbf9;">' . $link . '</div>' : '')
        . '<iframe data-pa-iframe="1" ' . $autoAttrs . 'src="' . esc_url($url) . '" title="' . esc_attr($title) . '" loading="lazy" '
        . 'referrerpolicy="strict-origin-when-cross-origin" allow="fullscreen" allowfullscreen style="' . $frameStyle . '"></iframe></div>';
}

add_shortcode('pa_iframe', static function ($atts): string {
    $attrs = shortcode_atts(array('url' => '', 'title' => 'Konten sematan', 'height' => '480', 'height_mode' => 'fixed'), $atts, 'pa_iframe');
    $hRaw  = strtolower(trim((string) $attrs['height']));
    $mRaw  = strtolower(trim((string) $attrs['height_mode']));
    $mode  = ($hRaw === 'auto' || $mRaw === 'auto') ? 'auto' : 'fixed';
    $hPx   = is_numeric($attrs['height']) ? (int) $attrs['height'] : 560;
    return pa_sinova_render_smart_iframe((string) $attrs['url'], (string) $attrs['title'], $hPx, true, $mode);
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
        if ($customClass !== '' || $alreadyHasExternalLink || (function_exists('pa_sinova_is_adoption_mode') && pa_sinova_is_adoption_mode())) {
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

// Terapkan mode tautan / pengalihan per item menu maupun laman bawaan di tampilan publik
add_filter('wp_get_nav_menu_items', static function ($items) {
    if (is_admin() || !is_array($items)) {
        return $items;
    }
    $siteHost = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
    foreach ($items as $it) {
        if (!is_object($it)) {
            continue;
        }
        $itemId = (int) ($it->ID ?? 0);
        if ($itemId > 0) {
            $mmMode = sanitize_key((string) get_post_meta($itemId, '_pa_mm_mode', true));
            $mmUrl  = trim((string) get_post_meta($itemId, '_pa_mm_url', true));
            if (($mmMode === 'redirect' || $mmMode === 'redirect_same') && $mmUrl !== '') {
                $it->url = $mmUrl;
                if ($mmMode === 'redirect') {
                    $it->target = '_blank';
                    $it->xfn    = 'noopener noreferrer';
                } else {
                    $it->target               = '';
                    $it->xfn                  = '';
                    $it->pa_mm_force_same_tab = true;
                }
                continue;
            }
        }
        $type = (string) ($it->type ?? '');
        if ($type === 'post_type' && (string) ($it->object ?? '') === 'page' && !empty($it->object_id)) {
            $pMode = sanitize_key((string) get_post_meta((int) $it->object_id, '_pa_page_embed_mode', true));
            $pUrl  = trim((string) get_post_meta((int) $it->object_id, '_pa_page_embed_url', true));
            if (($pMode === 'redirect' || $pMode === 'redirect_same') && $pUrl !== '') {
                $it->url = $pUrl;
                if ($pMode === 'redirect') {
                    $it->target = '_blank';
                    $it->xfn    = 'noopener noreferrer';
                } else {
                    $it->target               = '';
                    $it->pa_mm_force_same_tab = true;
                }
                continue;
            }
        }
        $uHost = strtolower((string) wp_parse_url((string) ($it->url ?? ''), PHP_URL_HOST));
        if ($uHost !== '' && $siteHost !== '' && $uHost !== $siteHost && empty($it->pa_mm_force_same_tab)) {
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

/** Selesaikan ikon sub-menu navbar dan catat ikon terpakai untuk disuntikkan secara ringan di footer. */
function pa_sinova_resolve_nav_submenu_icon(object $item): array {
    $cfg      = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $navStyle = sanitize_key((string) ($cfg['navbar_style'] ?? 'classic'));
    if (((string) ($cfg['submenu_icons_enabled'] ?? '0')) !== '1' && $navStyle !== 'inline_bar') {
        return array('ico' => '', 'url' => '');
    }
    if ((int) ($item->menu_item_parent ?? 0) === 0) {
        return array('ico' => '', 'url' => '');
    }
    $itemId = (int) ($item->ID ?? 0);
    $meta   = $itemId > 0 && function_exists('get_post_meta') ? sanitize_key((string) get_post_meta($itemId, '_pa_mm_icon', true)) : '';
    if ($meta === 'none') {
        return array('ico' => '', 'url' => '');
    }
    if ($meta === 'custom') {
        $rawUrl = $itemId > 0 && function_exists('get_post_meta') ? trim((string) get_post_meta($itemId, '_pa_mm_icon_url', true)) : '';
        if ($rawUrl !== '') {
            $safeUrl = strpos($rawUrl, '/') === 0
                ? esc_url_raw(home_url($rawUrl), array('http', 'https'))
                : esc_url_raw($rawUrl, array('http', 'https'));
            if ($safeUrl !== '') {
                return array('ico' => 'custom', 'url' => $safeUrl);
            }
        }
    }
    $catalog = function_exists('pa_sinova_menu_icon_pack_catalog') ? pa_sinova_menu_icon_pack_catalog() : array();
    if ($meta !== '' && isset($catalog[$meta])) {
        $effKey = $meta;
    } else {
        $effKey = function_exists('pa_sinova_guess_menu_icon_key')
            ? pa_sinova_guess_menu_icon_key((string) ($item->title ?? ''), (string) ($item->url ?? ''), (string) ($item->object ?? ''))
            : 'file-text';
    }
    if ($effKey !== '' && isset($catalog[$effKey])) {
        if (!isset($GLOBALS['pa_nav_used_icons']) || !is_array($GLOBALS['pa_nav_used_icons'])) {
            $GLOBALS['pa_nav_used_icons'] = array();
        }
        $GLOBALS['pa_nav_used_icons'][$effKey] = true;
        return array('ico' => $effKey, 'url' => '');
    }
    return array('ico' => '', 'url' => '');
}

/** Selesaikan deskripsi singkat 1–2 baris untuk item sub-menu mega panel. */
function pa_sinova_resolve_nav_submenu_desc(object $item): string {
    if ((int) ($item->menu_item_parent ?? 0) === 0) {
        return '';
    }
    $rawDesc = trim((string) wp_strip_all_tags((string) ($item->description ?? '')));
    if (function_exists('mb_strlen') ? mb_strlen($rawDesc, 'UTF-8') > 10 : strlen($rawDesc) > 10) {
        $rawDesc = (string) preg_replace('/\s+/', ' ', $rawDesc);
        return function_exists('mb_substr')
            ? (mb_strlen($rawDesc, 'UTF-8') > 110 ? rtrim(mb_substr($rawDesc, 0, 107, 'UTF-8')) . '…' : $rawDesc)
            : (strlen($rawDesc) > 110 ? rtrim(substr($rawDesc, 0, 107)) . '…' : $rawDesc);
    }
    $title   = strtolower(trim((string) ($item->title ?? '')));
    $urlPath = strtolower((string) wp_parse_url((string) ($item->url ?? ''), PHP_URL_PATH));
    $hay     = $title . ' ' . $urlPath;
    $map     = array(
        '/tugas.?pokok|tupoksi/'                               => 'Kewenangan Peradilan Agama dan jenis perkara yang ditangani.',
        '/visi|misi/'                                          => 'Arah kebijakan, tujuan strategis, dan nilai pelayanan pengadilan.',
        '/struktur.?organisasi/'                               => 'Bagan pimpinan, kepaniteraan, dan kesekretariatan satuan kerja.',
        '/wilayah.?yurisdiksi|radius/'                         => 'Peta dan cakupan wilayah hukum kecamatan layanan pengadilan.',
        '/sejarah/'                                            => 'Lintasan sejarah pembentukan dan perkembangan satuan kerja.',
        '/pejabat|pegawai|hakim|aparatur|pimpinan/'            => 'Profil ketua, wakil ketua, hakim, panitera, dan aparatur.',
        '/alamat|kontak/'                                      => 'Lokasi kantor, telepon resmi, layanan WhatsApp PTSP, dan peta.',
        '/ptsp/'                                               => 'Pelayanan terpadu satu pintu untuk seluruh keperluan masyarakat.',
        '/standar|maklumat/'                                   => 'Standar pelayanan peradilan dan janji layanan kepada masyarakat.',
        '/siwas|pengaduan|whistleblowing/'                     => 'Laporkan pelanggaran kode etik atau pungutan di luar ketentuan.',
        '/disabilitas|rentan/'                                 => 'Fasilitas ramah difabel dan pendampingan bagi kelompok rentan.',
        '/saran|masukan|survei|ikm/'                           => 'Sampaikan penilaian, kritik, dan saran untuk peningkatan layanan.',
        '/majelis.?kehormatan|\bmkh\b|kode.?etik/'             => 'Informasi pengawasan hakim, kode etik, dan putusan MKH.',
        '/permohonan.?informasi|formulir.?ppid|ppid|keberatan/' => 'Ajukan permohonan informasi publik atau keberatan layanan PPID.',
        '/prosedur.?berperkara|alur/'                          => 'Panduan pendaftaran gugatan, permohonan, hingga tahapan sidang.',
        '/biaya|panjar/'                                       => 'Transparansi rincian panjar biaya perkara dan taksiran radius.',
        '/e.?court/'                                           => 'Pendaftaran perkara, pembayaran, dan persidangan secara elektronik.',
        '/posbakum|bantuan.?hukum/'                            => 'Konsultasi hukum dan pembuatan dokumen gugatan secara gratis.',
        '/sidang.?keliling|luar.?gedung/'                      => 'Pelayanan sidang di luar gedung pengadilan bagi kecamatan terjauh.',
        '/prodeo|pembebasan.?biaya/'                           => 'Layanan berperkara bebas biaya bagi masyarakat tidak mampu.',
        '/jadwal.?persidangan|jadwal.?sidang|agenda.?sidang/'  => 'Informasi jadwal persidangan harian, majelis, dan ruang sidang.',
        '/kalender.?kegiatan/'                                 => 'Jadwal rapat, pembinaan, dan agenda kedinasan resmi satker.',
        '/panggilan.?ghaib|ghoib/'                             => 'Pengumuman relaas panggilan bagi pihak yang tidak diketahui alamatnya.',
        '/putusan|direktori/'                                  => 'Akses salinan putusan dan direktori putusan Mahkamah Agung RI.',
        '/mediasi/'                                            => 'Prosedur penyelesaian sengketa melalui mediator bersertifikat.',
        '/akta.?cerai|produk.?pengadilan/'                     => 'Persyaratan dan pengecekan pengambilan akta cerai serta salinan.',
        '/informasi.?berkala/'                                 => 'Informasi publik yang wajib diperbarui dan diumumkan secara rutin.',
        '/serta.?merta/'                                       => 'Informasi penting yang diumumkan segera demi kepentingan publik.',
        '/setiap.?saat/'                                       => 'Daftar informasi dan dokumen resmi yang siap diakses setiap saat.',
        '/dikecualikan/'                                       => 'Daftar informasi publik yang dikecualikan sesuai uji konsekuensi.',
        '/lhkpn|lhkasn/'                                       => 'Kepatuhan pelaporan harta kekayaan pejabat dan aparatur negara.',
        '/sakip|lkjip|\bpk\b|\biku\b|renstra|\brkt\b/'         => 'Dokumen perencanaan kinerja, perjanjian kinerja, dan evaluasi SAKIP.',
        '/keuangan|dipa|rka|neraca|calk|realisasi/'            => 'Transparansi anggaran DIPA, realisasi penyerapan, dan laporan keuangan.',
        '/aset|\bbmn\b|inventaris/'                            => 'Laporan barang milik negara dan pengelolaan aset satuan kerja.',
        '/pengadaan|\brup\b|lpse/'                             => 'Informasi rencana umum pengadaan barang dan jasa pemerintah.',
        '/zona.?integritas|\bwbk\b|\bwbbm\b/'                  => 'Dokumentasi pembangunan Zona Integritas menuju WBK dan WBBM.',
        '/\bmou\b|\bpks\b|kerja.?sama|perjanjian/'             => 'Arsip nota kesepahaman dan perjanjian kerja sama pihak ketiga.',
        '/pengumuman/'                                         => 'Informasi pengumuman resmi satuan kerja, MA RI, dan Ditjen Badilag.',
        '/artikel|edukasi/'                                    => 'Tulisan hukum, sosialisasi regulasi, dan edukasi peradilan.',
        '/berita/'                                             => 'Liputan kegiatan terkini dan publikasi resmi satuan kerja.',
        '/inovasi/'                                            => 'Daftar aplikasi dan inovasi unggulan pelayanan pencari keadilan.',
    );
    foreach ($map as $pattern => $desc) {
        if (preg_match($pattern, $hay)) {
            return $desc;
        }
    }
    return 'Informasi dan layanan resmi satuan kerja Peradilan Agama.';
}

add_filter('nav_menu_link_attributes', static function ($atts, $item) {
    if (is_admin() || !is_array($atts) || !is_object($item)) {
        return $atts;
    }
    $icoInfo = pa_sinova_resolve_nav_submenu_icon($item);
    if ($icoInfo['ico'] !== '') {
        $atts['data-pa-ico'] = $icoInfo['ico'];
        if ($icoInfo['url'] !== '') {
            $atts['data-pa-ico-url'] = $icoInfo['url'];
        }
    }
    $descTxt = pa_sinova_resolve_nav_submenu_desc($item);
    if ($descTxt !== '') {
        $atts['data-pa-desc'] = $descTxt;
    }
    if (!empty($item->pa_mm_force_same_tab)) {
        unset($atts['target']);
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

    $cfgRv = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $rvKey = pa_sinova_extract_responsivevoice_key((string) ($cfgRv['responsivevoice_api_key'] ?? ''));
    $rvSrc = $rvKey !== '' ? ' https://code.responsivevoice.org' : '';
    $rvCon = $rvKey !== '' ? ' https://code.responsivevoice.org https://texttospeech.responsivevoice.org' : '';
    $rvMed = $rvKey !== '' ? " media-src 'self' https://code.responsivevoice.org https://texttospeech.responsivevoice.org;" : '';

    $fontSrc  = ($mode === 'compat') ? "font-src 'self' data: https://fonts.gstatic.com;" : "font-src 'self' data:;";
    $styleSrc = ($mode === 'compat') ? "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com;" : "style-src 'self' 'unsafe-inline';";

    $csp = "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self' https://putusan3.mahkamahagung.go.id; "
        . "img-src 'self' data: blob: https:; {$fontSrc} {$styleSrc} "
        . "connect-src 'self' https://challenges.cloudflare.com https://simtepa.mahkamahagung.go.id" . $rvCon . "; " . $rvMed
        . 'frame-src ' . implode(' ', pa_sinova_iframe_origins($extraHtml)) . '; ';

    if ($mode === 'strict' && is_string($nonce) && $nonce !== '') {
        $csp .= "script-src 'self' 'nonce-{$nonce}' 'strict-dynamic' 'inline-speculation-rules' https://challenges.cloudflare.com" . $rvSrc . "; "
            . "require-trusted-types-for 'script'; ";
    } else {
        $csp .= "script-src 'self' 'unsafe-inline' 'inline-speculation-rules' https://challenges.cloudflare.com" . $rvSrc . "; ";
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
        return array('compliance', 'upload', 'survey', 'data', 'security');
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
    return '#(?:bytespider|gptbot|oai-searchbot|chatgpt-user|claudebot|claude-web|anthropic-ai|amazonbot|meta-externalagent|meta-externalfetcher|facebookbot|ccbot|perplexitybot|google-extended|applebot-extended|diffbot|omgilibot|omgili|petalbot|semrushbot|ahrefsbot|mj12bot|dotbot|blexbot|dataforseobot|barkrowler|megaindex|scrapy|cohere-ai|timpibot|imagesiftbot|youbot|ai2bot|pangubot|velenpublicwebcrawler|webzio-extended|img2dataset|kangaroo\s*bot|turnitinbot|yandexbot|baiduspider|serankingbacklinksbot|spiceharvester|elevenlabscrawler)#i';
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
        '  RewriteCond %{HTTP_USER_AGENT} (Bytespider|GPTBot|OAI-SearchBot|ChatGPT-User|ClaudeBot|Claude-Web|anthropic-ai|Amazonbot|Meta-ExternalAgent|Meta-ExternalFetcher|FacebookBot|CCBot|PerplexityBot|Google-Extended|Applebot-Extended|Diffbot|omgilibot|omgili|PetalBot|SemrushBot|AhrefsBot|MJ12bot|DotBot|BLEXBot|DataForSeoBot|Barkrowler|MegaIndex|Scrapy|cohere-ai|Timpibot|ImagesiftBot|YouBot|AI2Bot|PanguBot|VelenPublicWebCrawler|Webzio-Extended|img2dataset|TurnitinBot|YandexBot|Baiduspider|SERankingBacklinksBot|SpiceHarvester|ElevenlabsCrawler) [NC]',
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
        array('slug' => 'neraca', 'url' => '', 'badge' => 'Keuangan', 'title' => 'Neraca Keuangan', 'tip' => 'Laporan posisi keuangan bulanan DIPA 01 & 04', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'calk', 'url' => '', 'badge' => 'Keuangan', 'title' => 'CALK Keuangan', 'tip' => 'Catatan Atas Laporan Keuangan Semester & Tahunan', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'dipa', 'url' => '', 'badge' => 'Anggaran', 'title' => 'Dokumen DIPA 01 & 04', 'tip' => 'Dokumen DIPA & realisasi tahunan', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'pnbp', 'url' => '', 'badge' => 'Keuangan', 'title' => 'Realisasi PNBP', 'tip' => 'Laporan realisasi Penerimaan Negara Bukan Pajak', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'aset', 'url' => '', 'badge' => 'Aset / BMN', 'title' => 'Aset & Inventaris (BMN)', 'tip' => 'Laporan Barang Milik Negara semesteran', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'pbj', 'url' => '', 'badge' => 'Pengadaan', 'title' => 'Pengadaan Barang & Jasa', 'tip' => 'RUP & pengadaan barang/jasa', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'biaya-perkara', 'url' => '', 'badge' => 'Kepaniteraan', 'title' => 'Biaya Perkara (LIPA 7)', 'tip' => 'LIPA 7A, 7B, & 7C', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'sisa-panjar', 'url' => '', 'badge' => 'Kepaniteraan', 'title' => 'Pengembalian Sisa Panjar', 'tip' => 'Transparansi pengembalian sisa panjar perkara', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'lkjip', 'url' => '', 'badge' => 'Kinerja', 'title' => 'Laporan Kinerja (LKJiP)', 'tip' => 'Akuntabilitas kinerja instansi', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'lhkpn', 'url' => '', 'badge' => 'Kepatuhan', 'title' => 'Pelaporan LHKPN & ASN', 'tip' => 'Kepatuhan LHKPN & LHKASN pejabat', 'image_url' => '', 'new_tab' => false),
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
        $slugs = array_merge($slugs, array('biaya-perkara', 'sisa-panjar', 'biaya-prodeo', 'hak-kepaniteraan', 'akses-informasi', 'rekap-pengaduan', 'zona-integritas'));
    }
    if (current_user_can('pa_manage_kesekretariatan')) {
        $slugs = array_merge($slugs, array('lra', 'pnbp', 'neraca', 'calk', 'dipa', 'aset', 'pbj', 'laporan-tahunan', 'lkjip', 'iku', 'pk', 'rkt', 'rencana-aksi', 'renstra', 'mou', 'lhkpn', 'lhkasn', 'survei-pelayanan', 'zona-integritas'));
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
 * Ikon bantuan (i) khusus Administrator di frontend publik (hanya terlihat saat Admin login & disorot/fokus).
 * Menghasilkan string kosong bagi pengunjung umum atau halaman publik ter-cache.
 */
function pa_sinova_frontend_admin_tip(string $hintText, string $adminTab = ''): string {
    if (
        !function_exists('is_user_logged_in') || !is_user_logged_in()
        || !function_exists('current_user_can') || !current_user_can('manage_options')
    ) {
        return '';
    }
    $clean = trim(preg_replace('/\s+/', ' ', $hintText));
    if ($clean === '') {
        return '';
    }
    $linkHtml = '';
    if ($adminTab !== '' && function_exists('admin_url')) {
        $url      = admin_url('admin.php?page=pa-sinova-starter&tab=' . rawurlencode(sanitize_key($adminTab)));
        $linkHtml = ' <a href="' . esc_url($url) . '">Buka Pengaturan →</a>';
    }
    return '<span class="pa-fe-admin-tip" tabindex="0" aria-label="Petunjuk Pengaturan Admin">i<span class="pa-fe-admin-pop" role="tooltip">'
        . esc_html($clean) . $linkHtml
        . '</span></span>';
}

/**
 * Cek apakah pengguna saat ini login dan berhak melihat pintasan pengelola di frontend.
 */
function pa_sinova_current_user_can_manage_portal(int $postId = 0): bool {
    if (!function_exists('is_user_logged_in') || !is_user_logged_in() || !function_exists('current_user_can')) {
        return false;
    }
    if (current_user_can('pa_access_sinova_hub') || current_user_can('manage_options')) {
        return true;
    }
    if ($postId > 0 && current_user_can('edit_post', $postId)) {
        return true;
    }
    return false;
}

/**
 * Memetakan laman WordPress ke tombol pintasan pengisian WP Admin yang tepat.
 */
function pa_sinova_resolve_page_admin_shortcuts(WP_Post $post, bool $assumeAllCaps = false): array {
    $postId       = (int) ($post->ID ?? 0);
    $slug         = sanitize_key((string) ($post->post_name ?? ''));
    $rawContent   = (string) ($post->post_content ?? '');
    $hasLengkapi  = (stripos($rawContent, '[LENGKAPI') !== false);
    $catalog      = function_exists('pa_sinova_module_catalog') ? pa_sinova_module_catalog() : array();
    $canHub       = $assumeAllCaps || !function_exists('current_user_can') || current_user_can('pa_access_sinova_hub') || current_user_can('manage_options');
    $canEditPost  = ($postId > 0) && ($assumeAllCaps || !function_exists('current_user_can') || current_user_can('edit_post', $postId));
    $hubBase      = function_exists('admin_url') ? admin_url('admin.php?page=pa-sinova-starter') : 'wp-admin/admin.php?page=pa-sinova-starter';
    $editUrl      = ($postId > 0 && function_exists('admin_url')) ? admin_url('post.php?post=' . $postId . '&action=edit') : '';
    $builderUrl   = ($postId > 0 && function_exists('pa_kd_builder_url')) ? pa_kd_builder_url($postId) : '';

    $contextLabel = 'Konten Laman Resmi';
    $primary      = $editUrl !== ''
        ? array('label' => 'Edit Konten Laman', 'url' => $editUrl)
        : array('label' => 'Buka SINOVA Hub', 'url' => $hubBase);
    $secondary    = array();

    $modSlug = '';
    if (preg_match('/\[pa_sinova_docs\b[^\]]*\b(?:slug|module)\s*=\s*["\']?([a-z0-9-]+)["\']?/i', $rawContent, $mm)) {
        $modSlug = sanitize_key((string) $mm[1]);
    } elseif ($slug !== '' && isset($catalog[$slug])) {
        $modSlug = $slug;
    }

    if ($canHub && $modSlug !== '' && isset($catalog[$modSlug])) {
        $modTitle     = (string) ($catalog[$modSlug]['title'] ?? strtoupper($modSlug));
        $contextLabel = 'Modul Dokumen · ' . $modTitle;
        if ($modSlug === 'survei-pelayanan') {
            $primary = array(
                'label' => 'Input Indeks Survei (SKM/SPAK/SPKP)',
                'url'   => $hubBase . '&tab=survey',
            );
            $secondary[] = array(
                'label' => '+ Unggah Laporan Survei',
                'url'   => $hubBase . '&tab=upload&doc_slug=survei-pelayanan',
            );
        } else {
            $primary = array(
                'label' => '+ Unggah / Kelola Dokumen',
                'url'   => $hubBase . '&tab=upload&doc_slug=' . rawurlencode($modSlug),
            );
            $secondary[] = array(
                'label' => '⇄ Impor Tautan Halaman Lama',
                'url'   => $hubBase . '&tab=migration',
            );
        }
    } elseif ($canHub && (stripos($rawContent, '[pa_struktur_organisasi') !== false || $slug === 'struktur-organisasi')) {
        $contextLabel = 'Struktur Organisasi';
        $primary      = array(
            'label' => 'Kelola Bagan & Sinkron SIMTEPA',
            'url'   => $hubBase . '&tab=struktur',
        );
    } elseif ($canHub && (stripos($rawContent, '[pa_pegawai_grid') !== false || stripos($rawContent, '[pa_statistik_pegawai') !== false || in_array($slug, array('profil-pegawai', 'statistik-pegawai'), true))) {
        $contextLabel = 'Data Pegawai & SDM';
        $primary      = array(
            'label' => 'Kelola Data Pegawai',
            'url'   => $hubBase . '&tab=data&rec_type=pegawai',
        );
        $secondary[]  = array(
            'label' => 'Sinkron SIMTEPA',
            'url'   => $hubBase . '&tab=settings',
        );
    } elseif ($canHub && (stripos($rawContent, '[pa_jadwal_sidang') !== false || $slug === 'agenda-jadwal-persidangan')) {
        $contextLabel = 'Jadwal Persidangan';
        $primary      = array(
            'label' => 'Kelola Jadwal Sidang',
            'url'   => $hubBase . '&tab=data&rec_type=jadwal',
        );
    } elseif ($canHub && (stripos($rawContent, '[pa_kalender_kegiatan') !== false || $slug === 'kalender-kegiatan')) {
        $contextLabel = 'Kalender Kegiatan Satker';
        $primary      = array(
            'label' => 'Kelola Kalender & Google Calendar',
            'url'   => $hubBase . '&tab=data&rec_type=kegiatan',
        );
    } elseif ($canHub && (stripos($rawContent, '[pa_statistik_perkara') !== false || $slug === 'statistik-perkara')) {
        $contextLabel = 'Statistik Perkara';
        $primary      = array(
            'label' => 'Kelola Statistik Perkara',
            'url'   => $hubBase . '&tab=data&rec_type=statistik',
        );
    } elseif ($canHub && (stripos($rawContent, '[pa_panggilan_ghaib') !== false || stripos($rawContent, '[pa_panggilan_relaas') !== false || $slug === 'panggilan-ghaib')) {
        $contextLabel = 'Panggilan Ghaib / Relaas';
        $primary      = array(
            'label' => 'Kelola Panggilan Ghaib / Relaas',
            'url'   => $hubBase . '&tab=data&rec_type=ghaib',
        );
    } elseif ($canHub && (stripos($rawContent, '[pa_yurisdiksi_grid') !== false || $slug === 'wilayah-yurisdiksi')) {
        $contextLabel = 'Wilayah Yurisdiksi';
        $primary      = array(
            'label' => 'Kelola Data Wilayah Yurisdiksi',
            'url'   => $hubBase . '&tab=data&rec_type=yurisdiksi',
        );
    } elseif ($canHub && in_array($slug, array('direktori-putusan', 'alamat-dan-kontak', 'layanan-pengaduan'), true)) {
        $contextLabel = 'Identitas & Tautan Resmi Satker';
        $primary      = array(
            'label' => 'Pengaturan Identitas & Tautan Satker',
            'url'   => $hubBase . '&tab=settings',
        );
    }

    if ($canEditPost) {
        if ($editUrl !== '' && $primary['url'] !== $editUrl) {
            $secondary[] = array('label' => 'Edit Laman', 'url' => $editUrl);
        }
        if ($builderUrl !== '' && $primary['url'] !== $builderUrl) {
            $secondary[] = array('label' => 'Visual Builder', 'url' => $builderUrl);
        }
    }

    $dedupSec = array();
    $seenUrls = array($primary['url'] => true);
    foreach ($secondary as $secItem) {
        $su = (string) ($secItem['url'] ?? '');
        if ($su !== '' && !isset($seenUrls[$su])) {
            $seenUrls[$su] = true;
            $dedupSec[]    = $secItem;
        }
    }

    return array(
        'context_label' => $contextLabel,
        'has_lengkapi'  => $hasLengkapi,
        'primary'       => $primary,
        'secondary'     => $dedupSec,
    );
}

/**
 * Kartu pemberitahuan resmi PPID bagi pengunjung umum saat dokumen/konten masih dalam pemutakhiran.
 */
function pa_sinova_render_public_ppid_notice(string $topicTitle = ''): string {
    $satker     = function_exists('pa_sinova_satker_name') ? pa_sinova_satker_name() : (function_exists('get_bloginfo') ? (get_bloginfo('name') ?: 'Pengadilan Agama') : 'Pengadilan Agama');
    $cleanTopic = trim(wp_strip_all_tags($topicTitle));
    $aduanUrl   = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('layanan-pengaduan') : home_url('/layanan-pengaduan/');
    $kontakUrl  = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('alamat-dan-kontak') : home_url('/alamat-dan-kontak/');
    $bodyText   = $cleanTopic !== ''
        ? sprintf('Dokumen/informasi mengenai %s sedang dalam proses pemutakhiran berkala oleh PPID %s. Untuk permohonan informasi publik secara langsung, silakan hubungi Meja Informasi / PTSP.', $cleanTopic, $satker)
        : sprintf('Dokumen/informasi pada halaman ini sedang dalam proses pemutakhiran data berkala oleh PPID %s. Untuk permohonan informasi publik secara langsung, silakan hubungi Meja Informasi / PTSP.', $satker);

    return '<div class="pa-public-update-card" role="region" aria-label="Informasi Pemutakhiran Data PPID">'
        . '<span class="pa-public-update-badge">Keterbukaan Informasi Publik · PPID</span>'
        . '<h3 class="pa-public-update-title">Informasi Sedang Dalam Pemutakhiran Berkala</h3>'
        . '<p class="pa-public-update-desc">' . esc_html($bodyText) . '</p>'
        . '<div class="pa-public-update-actions">'
        . '<a href="' . esc_url($aduanUrl) . '" class="pa-public-update-btn is-primary">Layanan Informasi &amp; Pengaduan</a>'
        . '<a href="' . esc_url($kontakUrl) . '" class="pa-public-update-btn">Kontak Resmi PTSP</a>'
        . '</div>'
        . '</div>';
}

/**
 * Menyembunyikan placeholder [LENGKAPI...] dari masyarakat umum & menampilkan pintasan pengisian khusus Admin/Operator.
 */
function pa_sinova_transform_content_for_audience(string $html, ?WP_Post $post = null, ?bool $isManagerOverride = null): string {
    $postId = ($post instanceof WP_Post) ? (int) $post->ID : 0;
    $isMgr  = $isManagerOverride ?? pa_sinova_current_user_can_manage_portal($postId);

    if (!$isMgr) {
        if (stripos($html, '[LENGKAPI') === false) {
            return $html;
        }
        $cleaned = (string) preg_replace('/<p\b[^>]*>\s*\[LENGKAPI[^\]]*\]\s*<\/p>/i', '', $html);
        $cleaned = (string) preg_replace('/<li\b[^>]*>\s*\[LENGKAPI[^\]]*\]\s*<\/li>/i', '', $cleaned);
        $cleaned = (string) preg_replace('/\[LENGKAPI[^\]]*\]/i', '', $cleaned);
        $cleaned = (string) preg_replace('/<(ol|ul)\b[^>]*>\s*<\/\1>/i', '', $cleaned);
        if (strpos($cleaned, 'pa-public-update-card') === false) {
            $cleaned .= "\n" . pa_sinova_render_public_ppid_notice($post instanceof WP_Post ? (string) $post->post_title : '');
        }
        return $cleaned;
    }

    $adminHtml = (string) preg_replace_callback('/\[LENGKAPI([^\]]*)\]/i', static function (array $m): string {
        return '<span class="pa-admin-lengkapi-tag"><strong class="pa-admin-lengkapi-badge">Panduan Admin (Tersembunyi dari Publik):</strong> LENGKAPI' . esc_html((string) ($m[1] ?? '')) . '</span>';
    }, $html);

    if (!$post instanceof WP_Post) {
        return $adminHtml;
    }

    $sc       = pa_sinova_resolve_page_admin_shortcuts($post, $isManagerOverride === true);
    $pillHtml = !empty($sc['has_lengkapi'])
        ? '<span class="pa-fe-admin-sc-pill">Perlu Dilengkapi</span>'
        : '';
    $secHtml  = '';
    foreach ((array) ($sc['secondary'] ?? array()) as $secBtn) {
        $secHtml .= '<a href="' . esc_url((string) $secBtn['url']) . '" class="pa-fe-admin-sc-btn">' . esc_html((string) $secBtn['label']) . '</a>';
    }
    $barHtml = '<aside class="pa-fe-admin-shortcut" aria-label="Pintasan Pengelola SINOVA">'
        . '<div class="pa-fe-admin-sc-info">'
        . '<span class="pa-fe-admin-sc-kicker">Pintasan Pengelola SINOVA · Hanya terlihat saat login Admin</span>'
        . '<div class="pa-fe-admin-sc-title">' . esc_html((string) $sc['context_label']) . $pillHtml . '</div>'
        . '</div>'
        . '<div class="pa-fe-admin-sc-actions">'
        . '<a href="' . esc_url((string) $sc['primary']['url']) . '" class="pa-fe-admin-sc-btn is-primary">' . esc_html((string) $sc['primary']['label']) . '</a>'
        . $secHtml
        . '</div>'
        . '</aside>';

    return $barHtml . "\n" . $adminHtml;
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
    if (function_exists('get_page_by_path')) {
        $direct = get_page_by_path($slug);
        if ($direct instanceof WP_Post && $direct->post_status === 'publish') {
            return $direct;
        }
    }
    global $wpdb;
    if (!isset($wpdb) || !is_object($wpdb) || empty($wpdb->posts) || !method_exists($wpdb, 'get_var') || !method_exists($wpdb, 'prepare')) {
        return null;
    }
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
 * Batch-preload published pages by slug in a single SQL query and warm post + postmeta caches.
 *
 * @param array<int,string> $slugs
 * @param bool|null         $queried Set to true when the batch database query executed.
 * @return array<string,WP_Post> Map of lowercase post_name => earliest published WP_Post.
 */
function pa_sinova_preload_pages_by_slugs(array $slugs, ?bool &$queried = null): array {
    $queried = false;
    $norm    = array();
    foreach ($slugs as $raw) {
        $s = strtolower(trim((string) $raw));
        if ($s === '' || strpos($s, '/') !== false) {
            continue;
        }
        $norm[$s] = $s;
    }
    if (empty($norm)) {
        return array();
    }

    global $wpdb;
    if (
        !isset($wpdb)
        || !is_object($wpdb)
        || empty($wpdb->posts)
        || !method_exists($wpdb, 'get_results')
        || !method_exists($wpdb, 'prepare')
        || !function_exists('update_post_caches')
        || !class_exists('WP_Post')
    ) {
        return array();
    }

    $vals    = array_values($norm);
    $ph      = implode(',', array_fill(0, count($vals), '%s'));
    $sql     = $wpdb->prepare(
        "SELECT * FROM `{$wpdb->posts}` WHERE post_type = 'page' AND post_status = 'publish' AND post_name IN ({$ph}) ORDER BY ID ASC",
        ...$vals
    );
    $rows    = $wpdb->get_results($sql);
    $queried = true;
    $bySlug  = array();
    $posts   = array();
    foreach ((array) $rows as $row) {
        $post = ($row instanceof WP_Post) ? $row : new WP_Post($row);
        $key  = strtolower((string) ($post->post_name ?? ''));
        if ($key === '' || isset($bySlug[$key])) {
            continue;
        }
        $bySlug[$key] = $post;
        $posts[]      = $post;
    }
    if (!empty($posts)) {
        update_post_caches($posts, 'page', false, true);
    }
    return $bySlug;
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
            'content' => '<h2>Tugas Pokok</h2><p>Berdasarkan Pasal 2 jo. Pasal 49 Undang-Undang Nomor 7 Tahun 1989 tentang Peradilan Agama sebagaimana telah diubah dengan Undang-Undang Nomor 3 Tahun 2006 dan Undang-Undang Nomor 50 Tahun 2009, Pengadilan Agama bertugas dan berwenang memeriksa, memutus, dan menyelesaikan perkara di tingkat pertama antara orang-orang yang beragama Islam di bidang perkawinan, waris, wasiat, hibah, wakaf, zakat, infaq, shadaqah, dan ekonomi syariah.</p><h2>Fungsi Pengadilan</h2><ol><li><strong>Fungsi Mengadili (Judicial Power):</strong> menerima, memeriksa, mengadili, dan menyelesaikan setiap perkara yang diajukan sesuai peraturan perundang-undangan.</li><li><strong>Fungsi Pembinaan:</strong> memberikan pengarahan, bimbingan, dan petunjuk kepada pejabat struktural maupun fungsional di bidang teknis yustisial, administrasi perkara, dan administrasi umum.</li><li><strong>Fungsi Pengawasan:</strong> mengadakan pengawasan melekat terhadap pelaksanaan tugas serta perilaku hakim dan pegawai.</li><li><strong>Fungsi Nasehat:</strong> memberikan keterangan, pertimbangan, dan nasehat tentang hukum Islam kepada instansi pemerintah di daerah hukumnya apabila diminta.</li><li><strong>Fungsi Administratif:</strong> menyelenggarakan administrasi peradilan (teknis dan persidangan) serta administrasi umum (kepegawaian, keuangan, dan sarana prasarana).</li><li><strong>Fungsi Pelayanan Publik:</strong> memberikan pelayanan informasi, bantuan hukum, dan pengaduan secara transparan, akuntabel, serta ramah kelompok rentan.</li></ol>',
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
        'statistik-pegawai' => array(
            'title'   => 'Statistik Pegawai',
            'parent'  => 'Profil Pengadilan',
            'code'    => 'W3.1B',
            'content' => '<h2>Statistik Aparatur &amp; Sumber Daya Manusia</h2><p>Rekapitulasi komposisi pegawai berdasarkan jenis kelamin, kelompok usia, pendidikan, dan golongan ruang.</p>[pa_statistik_pegawai]',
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
            'content' => '<h2>Pendaftaran Perkara Elektronik (e-Court)</h2><p>Berdasarkan PERMA Nomor 7 Tahun 2022 tentang Perubahan atas PERMA Nomor 1 Tahun 2019 tentang Administrasi Perkara dan Persidangan di Pengadilan Secara Elektronik, layanan <strong>e-Court Mahkamah Agung RI</strong> memudahkan masyarakat dan advokat mengajukan serta mengikuti proses perkara secara daring.</p><ul><li><strong>e-Filing:</strong> Pendaftaran perkara perdata agama secara online dari mana saja.</li><li><strong>e-Payment:</strong> Pembayaran taksiran panjar biaya perkara (e-SKUM) melalui saluran perbankan resmi (Virtual Account).</li><li><strong>e-Summons:</strong> Pemanggilan pihak berperkara secara elektronik yang cepat dan transparan.</li><li><strong>e-Litigation:</strong> Pelaksanaan persidangan elektronik (jawaban, replik, duplik, kesimpulan, hingga pembacaan putusan).</li></ul><p><a href="https://ecourt.mahkamahagung.go.id/" target="_blank" rel="noopener noreferrer"><strong>Buka Portal Resmi e-Court Mahkamah Agung RI ↗</strong></a></p>',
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
            'content' => '<h2>Alur &amp; Prosedur Berperkara (Tingkat Pertama, Banding, Kasasi, PK)</h2><p>[LENGKAPI syarat dan alur 6 jenis prosedur berperkara.]</p>[pa_sinova_flyer id="alur-berperkara"]',
        ),
        'biaya-proses-berperkara' => array(
            'title'   => 'Biaya Proses Berperkara & Radius',
            'parent'  => 'Layanan Hukum',
            'code'    => 'W2.4',
            'content' => '<h2>SK Panjar Biaya Perkara &amp; Radius Panggilan</h2><p>[LENGKAPI tabel SK Ketua tentang Panjar Biaya Perkara &amp; Radius Panggilan Jurusita.]</p>[pa_sinova_flyer id="panjar-biaya"]',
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
        'standar-maklumat-pelayanan' => array(
            'title'   => 'Standar dan Maklumat Pelayanan',
            'parent'  => 'Layanan Publik & Pengaduan',
            'code'    => 'W4.1',
            'content' => '<h2>Standar &amp; Maklumat Pelayanan Publik</h2><p>[LENGKAPI SK Standar Pelayanan, Maklumat Pelayanan PTSP, SOP PPID, dan Layanan Kelompok Rentan/Disabilitas.]</p>[pa_sinova_flyer id="prodeo-posbakum"]',
        ),
        'disabilitas' => array(
            'title'   => 'Layanan Kelompok Rentan & Disabilitas',
            'parent'  => 'Layanan Publik & Pengaduan',
            'code'    => 'W4.1',
            'content' => '<h2>Layanan Inklusif Bagi Penyandang Disabilitas &amp; Kelompok Rentan</h2><p>Satuan kerja menyediakan sarana ramah disabilitas di area Pelayanan Terpadu Satu Pintu (PTSP) dan ruang sidang: jalur landai kursi roda (ramp), parkir prioritas, toilet aksesibel, kursi tunggu khusus, loket prioritas, pendampingan petugas PTSP, formulir informasi Braille/cetak besar, serta layanan bantuan juru bahasa isyarat atas permintaan.</p><h2>Aksesibilitas Digital Portal Website</h2><p>Portal ini dilengkapi bilah alat aksesibilitas pada bagian kanan bawah (tombol Pembesar/Pengecil Teks, Mode Kontras Tinggi, Mode Gelap, serta Pembaca Suara <em>Text-to-Speech</em> berbahasa Indonesia) dan navigasi papan ketik penuh untuk mendukung pembaca layar.</p>[pa_sinova_flyer id="layanan-disabilitas"]',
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
            'content' => '<h2>Pojok Edukasi &amp; Artikel Hukum Satuan Kerja</h2><p>Kumpulan artikel hukum, edukasi layanan peradilan, serta panduan praktis bagi masyarakat pencari keadilan.</p>[pa_sinova_articles count="9" layout="tabs"]',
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
            'content' => '<h2>Saluran Pengaduan Masyarakat &amp; Whistleblowing System (SIWAS)</h2><p>Masyarakat pencari keadilan dapat menyampaikan pengaduan atas dugaan pelanggaran perilaku aparatur atau ketidaksesuaian standar pelayanan secara resmi, rahasia, dan bebas pungutan melalui saluran berikut:</p><ul><li><strong>SIWAS Mahkamah Agung RI:</strong> <a href="https://siwas.mahkamahagung.go.id/" target="_blank" rel="noopener noreferrer">siwas.mahkamahagung.go.id</a></li><li><strong>SP4N-LAPOR! Nasional:</strong> <a href="https://www.lapor.go.id/" target="_blank" rel="noopener noreferrer">www.lapor.go.id</a></li><li><strong>Meja Pengaduan PTSP:</strong> Datang langsung ke loket pengaduan kantor pengadilan pada jam kerja.</li></ul><p>Rekapitulasi tindak lanjut pengaduan bulanan dipublikasikan secara berkala pada halaman <a href="./rekap-pengaduan/">Laporan Rekapitulasi Pengaduan Masyarakat</a>.</p>[pa_sinova_flyer id="pengaduan-siwas"]',
        ),
        'zona-integritas' => array(
            'title'   => 'Zona Integritas (WBK / WBBM)',
            'parent'  => 'Transparansi',
            'code'    => 'ZI',
            'content' => '<h2>Pembangunan Zona Integritas Menuju WBK &amp; WBBM</h2><p>Komitmen satuan kerja dalam mewujudkan wilayah bebas dari korupsi dan wilayah birokrasi bersih melayani pada 6 area perubahan:</p>[pa_sinova_zi_grid]',
        ),
        'kalender-kegiatan' => array(
            'title'   => 'Kalender Kegiatan',
            'parent'  => 'Berita & Publikasi',
            'code'    => 'B5.1',
            'content' => '<h2>Kalender Kegiatan &amp; Agenda Resmi Satuan Kerja</h2><p>Jadwal kegiatan kedinasan, rapat koordinasi, pembinaan daring, dan agenda resmi satuan kerja.</p>[pa_kalender_kegiatan]',
        ),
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
        'mu:admin/pa-sinova-hub-admin.php'  => __DIR__ . '/admin/pa-sinova-hub-admin.php',
        'root:index.php'                    => ABSPATH . 'index.php',
        'root:.htaccess'                    => ABSPATH . '.htaccess',
    );
    if (defined('PA_SINOVA_RUNTIME_MODE') && PA_SINOVA_RUNTIME_MODE === 'plugin' && defined('PA_SINOVA_PLUGIN_FILE')) {
        $targets['plugin:pa-sinova-starter.php'] = (string) PA_SINOVA_PLUGIN_FILE;
    }
    $trackedRealPaths = array();
    foreach ($targets as $tPath) {
        $rp = @realpath((string) $tPath);
        if (is_string($rp) && $rp !== '') {
            $trackedRealPaths[$rp] = true;
        }
    }
    if (defined('WPMU_PLUGIN_DIR') && is_dir((string) WPMU_PLUGIN_DIR)) {
        $extraMu = @glob(rtrim((string) WPMU_PLUGIN_DIR, '/\\') . '/*.php');
        if (is_array($extraMu)) {
            sort($extraMu, SORT_STRING);
            foreach ($extraMu as $muPath) {
                $rp = @realpath($muPath);
                if (is_string($rp) && $rp !== '' && !isset($trackedRealPaths[$rp])) {
                    $targets['mu_scan:' . basename($muPath)] = $muPath;
                }
            }
        }
    }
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
 * Daftar prioritas key lokasi menu tema WordPress lama maupun modern.
 */
function pa_sinova_primary_menu_location_candidates(): array {
    return array(
        'primary',
        'primary_menu',
        'primary-menu',
        'menu-1',
        'main-menu',
        'main_menu',
        'header-menu',
        'header_menu',
        'header',
        'top',
        'top-menu',
        'top_menu',
        'main',
        'navigation',
        'primary_navigation',
        'primary-navigation',
        'desktop',
        'expanded',
    );
}

/**
 * Mengidentifikasi lokasi menu non-utama (footer/sosial) yang tidak boleh ditimpa saat mengaitkan menu utama.
 */
function pa_sinova_is_non_primary_menu_location(string $locKey): bool {
    return (bool) preg_match('/(?:^|[-_])(footer|social|legal|bottom|widget|sidebar|sitemap)(?:$|[-_])/i', $locKey);
}

/**
 * Menentukan seluruh lokasi navigasi utama/header/mobile relevan pada tema aktif saat ini.
 */
function pa_sinova_resolve_theme_primary_locations(): array {
    $candidates = pa_sinova_primary_menu_location_candidates();
    $registered = function_exists('get_registered_nav_menus') ? get_registered_nav_menus() : array();
    $assigned   = function_exists('get_nav_menu_locations') ? get_nav_menu_locations() : array();
    if (!is_array($registered)) {
        $registered = array();
    }
    if (!is_array($assigned)) {
        $assigned = array();
    }

    $allKeys = array_unique(array_merge(array_keys($registered), array_keys($assigned)));
    $out     = array();

    foreach ($candidates as $cand) {
        if (in_array($cand, $allKeys, true) && !in_array($cand, $out, true)) {
            $out[] = $cand;
        }
    }
    foreach ($allKeys as $locKey) {
        $kStr = (string) $locKey;
        if ($kStr === '' || in_array($kStr, $out, true) || pa_sinova_is_non_primary_menu_location($kStr)) {
            continue;
        }
        if (preg_match('/(primary|main|header|top|mobile|secondary|nav|mega)/i', $kStr) || !empty($assigned[$kStr])) {
            $out[] = $kStr;
        }
    }

    if (empty($out)) {
        return array('primary', 'secondary_menu', 'mobile_menu');
    }
    foreach (array('primary', 'mobile_menu') as $defKey) {
        if (in_array($defKey, $allKeys, true) && !in_array($defKey, $out, true)) {
            $out[] = $defKey;
        }
    }
    return $out;
}

/**
 * Deteksi awal yang aman & idempoten untuk mengaktifkan Mode Adopsi Situs Lama baik pada mode MU-Plugin maupun Plugin Standar.
 * Berjalan paling banyak satu kali dan tidak pernah menimpa pilihan manual admin yang sudah ada.
 */
function pa_sinova_maybe_auto_enable_adoption(?array $probeOverride = null): array {
    $flag = get_option('pa_sinova_adoption_autochecked', '');
    if ($flag !== '' && $flag !== false) {
        return array('checked' => false, 'enabled' => false, 'reason' => 'already_checked');
    }

    $rawOpt = get_option('pa_sinova_starter_settings', null);
    if (is_array($rawOpt) && array_key_exists('preserve_existing_design', $rawOpt)) {
        update_option('pa_sinova_adoption_autochecked', 'manual', false);
        return array(
            'checked' => true,
            'enabled' => ((string) $rawOpt['preserve_existing_design'] === '1'),
            'reason'  => 'existing_choice',
        );
    }

    $builders = array();
    if (is_array($probeOverride) && isset($probeOverride['builders']) && is_array($probeOverride['builders'])) {
        $builders = array_values(array_filter(array_map('strval', $probeOverride['builders'])));
    } else {
        $activePlugins = get_option('active_plugins', array());
        $pluginStr     = is_array($activePlugins) ? implode("\n", $activePlugins) : '';
        if (defined('ELEMENTOR_VERSION') || class_exists('\Elementor\Plugin') || stripos($pluginStr, 'elementor/') !== false) {
            $builders[] = 'Elementor';
        }
        if (defined('ET_BUILDER_VERSION') || stripos($pluginStr, 'divi-builder') !== false) {
            $builders[] = 'Divi Builder';
        }
        if (defined('WPB_VC_VERSION') || stripos($pluginStr, 'js_composer/') !== false) {
            $builders[] = 'WPBakery';
        }
        if (class_exists('FLBuilder') || stripos($pluginStr, 'beaver-builder') !== false) {
            $builders[] = 'Beaver Builder';
        }
        if (defined('BRICKS_VERSION')) {
            $builders[] = 'Bricks';
        }
    }

    if (is_array($probeOverride) && isset($probeOverride['posts'])) {
        $pubPosts = max(0, (int) $probeOverride['posts']);
    } else {
        $postCnt  = function_exists('wp_count_posts') ? wp_count_posts('post') : null;
        $pubPosts = (is_object($postCnt) && isset($postCnt->publish)) ? (int) $postCnt->publish : 0;
    }
    if (is_array($probeOverride) && isset($probeOverride['pages'])) {
        $pubPages = max(0, (int) $probeOverride['pages']);
    } else {
        $pageCnt  = function_exists('wp_count_posts') ? wp_count_posts('page') : null;
        $pubPages = (is_object($pageCnt) && isset($pageCnt->publish)) ? (int) $pageCnt->publish : 0;
    }

    update_option('pa_sinova_adoption_autochecked', gmdate('Y-m-d H:i:s') . ' UTC', false);

    if ($pubPosts <= 2 && $pubPages <= 3 && empty($builders)) {
        return array(
            'checked'  => true,
            'enabled'  => false,
            'posts'    => $pubPosts,
            'pages'    => $pubPages,
            'builders' => array(),
            'reason'   => 'fresh_install',
        );
    }

    $baseCfg = is_array($rawOpt) ? $rawOpt : (function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array());
    $baseCfg['preserve_existing_design'] = '1';
    if (empty($baseCfg['csp_mode']) || (string) $baseCfg['csp_mode'] === 'strict') {
        $baseCfg['csp_mode'] = 'compat';
    }
    update_option('pa_sinova_starter_settings', $baseCfg, false);
    $GLOBALS['pa_sinova_settings_memo'] = null;

    set_transient('pa_sinova_auto_adoption_notice', array(
        'posts'        => $pubPosts,
        'pages'        => $pubPages,
        'builders'     => $builders,
        'runtime_mode' => defined('PA_SINOVA_RUNTIME_MODE') ? (string) PA_SINOVA_RUNTIME_MODE : 'mu-plugin',
    ), 14 * DAY_IN_SECONDS);

    return array(
        'checked'  => true,
        'enabled'  => true,
        'posts'    => $pubPosts,
        'pages'    => $pubPages,
        'builders' => $builders,
        'reason'   => 'legacy_detected',
    );
}

add_action('admin_init', static function () {
    if (
        (function_exists('wp_installing') && wp_installing())
        || (function_exists('wp_doing_ajax') && wp_doing_ajax())
        || (defined('DOING_CRON') && DOING_CRON)
        || (defined('WP_CLI') && WP_CLI)
        || (function_exists('current_user_can') && !current_user_can('manage_options'))
    ) {
        return;
    }
    pa_sinova_maybe_auto_enable_adoption();
}, 6);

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
 * Jika mode adopsi situs lama aktif ($forcePreserve = true) atau $menuOnly = true, Beranda/tema/show_on_front tetap tidak diubah.
 */
function pa_sinova_run_starter_seeder(?bool $forcePreserve = null, bool $rebuildMenu = false, bool $menuOnly = false): array {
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
        'Keuangan & Anggaran'                  => 'Transparansi',
        'Perencanaan & SAKIP'                  => 'Transparansi',
        'Zona Integritas & Reformasi Birokrasi' => 'Transparansi',
        'Kepaniteraan & Biaya Perkara'         => 'Layanan Hukum',
        'Layanan Publik, PPID & Kepatuhan'     => 'Layanan Publik & Pengaduan',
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
        if ($existingId <= 0 && strpos($key, 'mod:') === 0) {
            $legacyStaticKey = 'static:' . substr($key, 4);
            if (!empty($seeded[$legacyStaticKey])) {
                $existingId   = (int) $seeded[$legacyStaticKey];
                $seeded[$key] = $existingId;
            }
        }
        $maybeUpgradeModulePage = static function (int $pid) use ($key, $content): void {
            if ($pid <= 0 || strpos($key, 'mod:') !== 0 || stripos($content, '[pa_sinova_docs') === false) {
                return;
            }
            $curPost = get_post($pid);
            if ($curPost instanceof WP_Post) {
                $curBody = (string) $curPost->post_content;
                if (stripos($curBody, '[LENGKAPI') !== false && stripos($curBody, '[pa_sinova_docs') === false) {
                    wp_update_post(array('ID' => $pid, 'post_content' => $content));
                }
            }
        };
        if ($existingId > 0 && get_post_status($existingId) === 'publish') {
            $maybeUpgradeModulePage($existingId);
            return $existingId;
        }
        $byPath = pa_sinova_find_existing_page($slug);
        if ($byPath instanceof WP_Post) {
            $seeded[$key] = (int) $byPath->ID;
            $maybeUpgradeModulePage((int) $byPath->ID);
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

    $ghaibMenuActive = pa_sinova_is_ghaib_enabled();
    foreach (pa_sinova_static_seed_pages() as $slug => $meta) {
        if ($slug === 'panggilan-ghaib' && !$ghaibMenuActive) {
            continue;
        }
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
            if ($slug === 'zona-integritas') {
                continue;
            }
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
    if (!$preserve && !$menuOnly && ($newsPageId <= 0 || get_post_status($newsPageId) !== 'publish')) {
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
            $primaryLocs = pa_sinova_resolve_theme_primary_locations();
            foreach ($primaryLocs as $locKey) {
                $locations[$locKey] = $menuId;
            }
            set_theme_mod('nav_menu_locations', $locations);
        }
    }

    if (!$preserve && !$menuOnly) {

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

        if (function_exists('pa_sinova_ensure_article_terms')) {
            pa_sinova_ensure_article_terms();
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

function pa_sinova_ensure_article_terms(): void {
    if (!function_exists('term_exists') || !function_exists('wp_insert_term')) {
        return;
    }
    $cats = array(
        'pengumuman'      => 'Pengumuman',
        'panggilan-ghaib' => 'Panggilan Ghaib',
        'artikel'         => 'Artikel',
        'edukasi'         => 'Edukasi Hukum',
        'opini'           => 'Opini & Gagasan',
        'tulisan-hukum'   => 'Tulisan Hukum',
    );
    foreach ($cats as $slug => $label) {
        if (!term_exists($slug, 'category')) {
            wp_insert_term($label, 'category', array('slug' => $slug));
        }
    }
}

/**
 * Katalog blok Beranda untuk Editor Grid Bebas 12 Kolom (Drag & Resize).
 */
function pa_sinova_home_block_catalog(): array {
    return array(
        'hero_slider'        => array('label' => 'Slider Utama / Hero', 'default_w' => 12, 'default_h' => 1, 'icon' => '🖼'),
        'kpi_bar'            => array('label' => 'Strip Ringkasan Kinerja (KPI)', 'default_w' => 12, 'default_h' => 1, 'icon' => '📈'),
        'services'           => array('label' => 'Pintasan Layanan Utama', 'default_w' => 12, 'default_h' => 1, 'icon' => '⊞'),
        'sipp_tracker'       => array('label' => 'Penelusuran Perkara (SIPP · Opsional)', 'default_w' => 12, 'default_h' => 1, 'icon' => '🔎'),
        'sipp_perkara'       => array('label' => 'Daftar Perkara Terbaru (Live SIPP)', 'default_w' => 12, 'default_h' => 1, 'icon' => '⚖'),
        'schedule'           => array('label' => 'Jadwal Sidang', 'default_w' => 7, 'default_h' => 1, 'icon' => '📅'),
        'kalender_kegiatan'  => array('label' => 'Kalender Kegiatan & Agenda Satker', 'default_w' => 12, 'default_h' => 1, 'icon' => '🗓'),
        'stats'              => array('label' => 'Statistik Perkara', 'default_w' => 5, 'default_h' => 1, 'icon' => '📊'),
        'statistik_pegawai'  => array('label' => 'Statistik Pegawai (SIMTEPA)', 'default_w' => 12, 'default_h' => 1, 'icon' => '👥'),
        'inovasi'            => array('label' => 'Inovasi Layanan Satker', 'default_w' => 12, 'default_h' => 1, 'icon' => '✨'),
        'announcements'      => array('label' => 'Pengumuman & Panggilan Ghaib', 'default_w' => 5, 'default_h' => 1, 'icon' => '📢'),
        'news'               => array('label' => 'Berita & Publikasi Satker', 'default_w' => 7, 'default_h' => 1, 'icon' => '📰'),
        'category_posts'     => array('label' => 'Pos / Berita per Kategori', 'default_w' => 12, 'default_h' => 1, 'icon' => '🏷'),
        'articles'           => array('label' => 'Tab Pojok Edukasi & Artikel Hukum', 'default_w' => 12, 'default_h' => 1, 'icon' => '📚'),
        'central_feeds'      => array('label' => 'Kanal Peradilan Pusat (MA / Badilag / PTA)', 'default_w' => 12, 'default_h' => 1, 'icon' => '🏛'),
        'social_feed'        => array('label' => 'Sorotan Media Sosial (Opsional)', 'default_w' => 12, 'default_h' => 1, 'icon' => '📷'),
        'pimpinan_coverflow' => array('label' => 'Coverflow Pimpinan & Profil Pegawai (MA Style)', 'default_w' => 5, 'default_h' => 1, 'icon' => '🪪'),
        'youtube_channel'    => array('label' => 'Kanal YouTube & Playlist Satker', 'default_w' => 7, 'default_h' => 1, 'icon' => '▶'),
        'aco_cctv'           => array('label' => 'Kanal CCTV ACO Badilag (Opsional)', 'default_w' => 6, 'default_h' => 1, 'icon' => '📹'),
        'welcome'            => array('label' => 'Sambutan Pimpinan & Maklumat', 'default_w' => 12, 'default_h' => 1, 'icon' => '🏛'),
        'zi'                 => array('label' => 'Zona Integritas (6 Area)', 'default_w' => 12, 'default_h' => 1, 'icon' => '🛡'),
        'survey'             => array('label' => 'Indeks Kepuasan & Integritas', 'default_w' => 5, 'default_h' => 1, 'icon' => '★'),
        'directory'          => array('label' => 'Direktori Dokumen Publik', 'default_w' => 7, 'default_h' => 1, 'icon' => '📂'),
        'videos'             => array('label' => 'Galeri Video', 'default_w' => 6, 'default_h' => 1, 'icon' => '🎬'),
        'greetings'          => array('label' => 'Ucapan & Belasungkawa', 'default_w' => 6, 'default_h' => 1, 'icon' => '💐'),
        'dirput'             => array('label' => 'Direktori Putusan (MA RI)', 'default_w' => 12, 'default_h' => 1, 'icon' => '⚖'),
        'iframe_embed'       => array('label' => 'Sematan Iframe / Aplikasi', 'default_w' => 6, 'default_h' => 1, 'icon' => '🖥'),
        'image_banner'       => array('label' => 'Gambar / Poster / Banner', 'default_w' => 6, 'default_h' => 1, 'icon' => '🖼'),
        'photo_slider'       => array('label' => 'Slider Gambar / Infografis', 'default_w' => 12, 'default_h' => 1, 'icon' => '🎞'),
        'custom'             => array('label' => 'Konten Bebas / Sematan', 'default_w' => 6, 'default_h' => 1, 'icon' => '✦'),
    );
}

/**
 * Susunan standar seimbang 12 kolom (SK 2722/2026 Bab III huruf C).
 */
function pa_sinova_default_home_blocks(): array {
    return array(
        array('id' => 'blk_hero', 'type' => 'hero_slider', 'title' => 'Slider Utama / Hero', 'x' => 1, 'y' => 1, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_kpi', 'type' => 'kpi_bar', 'title' => 'Ringkasan Kinerja Pelayanan', 'x' => 1, 'y' => 2, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_services', 'type' => 'services', 'title' => 'Pintasan Layanan Utama', 'x' => 1, 'y' => 3, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('services_style' => 'cards')),
        array('id' => 'blk_schedule', 'type' => 'schedule', 'title' => 'Jadwal Sidang', 'x' => 1, 'y' => 4, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('height' => 480, 'schedule_style' => 'classic')),
        array('id' => 'blk_stats', 'type' => 'stats', 'title' => 'Statistik Perkara', 'x' => 8, 'y' => 4, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_sipp_perkara', 'type' => 'sipp_perkara', 'title' => 'Daftar Perkara Terbaru (Live SIPP)', 'x' => 1, 'y' => 5, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 5)),
        array('id' => 'blk_inovasi', 'type' => 'inovasi', 'title' => 'Inovasi Layanan Unggulan', 'x' => 1, 'y' => 6, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 12)),
        array('id' => 'blk_welcome', 'type' => 'welcome', 'title' => 'Sambutan Pimpinan & Maklumat', 'x' => 1, 'y' => 7, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_ann', 'type' => 'announcements', 'title' => 'Pengumuman & Panggilan Ghaib', 'x' => 1, 'y' => 8, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 5)),
        array('id' => 'blk_news', 'type' => 'news', 'title' => 'Berita Pelayanan & Inovasi Satker', 'x' => 6, 'y' => 8, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('count' => 4)),
        array('id' => 'blk_pimpinan_cf', 'type' => 'pimpinan_coverflow', 'title' => 'Pimpinan Pengadilan Agama', 'x' => 1, 'y' => 9, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array('cf_source' => 'pimpinan', 'cf_compact' => '1')),
        array('id' => 'blk_youtube', 'type' => 'youtube_channel', 'title' => 'Kanal YouTube & Playlist Satker', 'x' => 6, 'y' => 9, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('yt_limit' => 6)),
        array('id' => 'blk_dirput', 'type' => 'dirput', 'title' => 'Direktori Putusan Terbaru', 'x' => 1, 'y' => 10, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 6)),
        array('id' => 'blk_zi', 'type' => 'zi', 'title' => 'Zona Integritas (6 Area)', 'x' => 1, 'y' => 11, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_survey', 'type' => 'survey', 'title' => 'Indeks Kepuasan & Integritas Pelayanan', 'x' => 1, 'y' => 12, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_directory', 'type' => 'directory', 'title' => 'Direktori Dokumen Publik', 'x' => 6, 'y' => 12, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array()),
    );
}

/**
 * Kunci pengaturan visual murni yang ikut berubah saat berganti Paket Tampilan Utama
 * (tidak menyentuh menu, berita, arsip dokumen, identitas satker, atau URL aplikasi).
 */
function pa_sinova_theme_visual_keys(): array {
    return array(
        'navbar_style',
        'header_top_style',
        'accent_palette',
        'custom_color_mode',
        'custom_primary_color',
        'custom_accent_color',
        'hero_overlay_color',
        'hero_overlay_opacity',
        'hero_layout',
        'hero_pattern',
        'services_style',
        'schedule_style',
        'docs_display_style',
        'leader_display_mode',
        'home_scroll_fx',
        'logo_bg_style',
    );
}

/**
 * Sanitasi nilai pengaturan visual berdasarkan jenis kunci agar warna hex (#rrggbb) & opasitas integer tetap utuh.
 */
function pa_sinova_sanitize_visual_setting_value(string $key, $raw) {
    if ($key === 'hero_layout') {
        return pa_sinova_normalize_hero_layout((string) $raw);
    }
    if ($key === 'navbar_style') {
        $v = sanitize_key((string) $raw);
        return in_array($v, array('classic', 'ma_centered', 'clean_flat', 'inline_bar'), true) ? $v : 'classic';
    }
    if ($key === 'header_top_style') {
        $v = sanitize_key((string) $raw);
        return in_array($v, array('emerald', 'white_auto_dark'), true) ? $v : 'emerald';
    }
    if ($key === 'accent_palette') {
        $v = sanitize_key((string) $raw);
        return in_array($v, array('gold', 'badilag_orange', 'emerald_silver'), true) ? $v : 'gold';
    }
    if ($key === 'hero_pattern') {
        $v        = sanitize_key((string) $raw);
        $validPat = function_exists('pa_sinova_hero_pattern_catalog') ? array_keys(pa_sinova_hero_pattern_catalog()) : array('none', 'islamic');
        return in_array($v, $validPat, true) ? $v : 'islamic';
    }
    if ($key === 'services_style') {
        $v        = sanitize_key((string) $raw);
        $validSvc = function_exists('pa_sinova_services_style_catalog') ? array_keys(pa_sinova_services_style_catalog()) : array('cards');
        return in_array($v, $validSvc, true) ? $v : 'cards';
    }
    if ($key === 'schedule_style') {
        $v = sanitize_key((string) $raw);
        return in_array($v, array('classic', 'clean_feed'), true) ? $v : 'classic';
    }
    if ($key === 'docs_display_style') {
        $v = sanitize_key((string) $raw);
        return in_array($v, array('auto', 'explorer', 'cards'), true) ? $v : 'auto';
    }
    if ($key === 'leader_display_mode') {
        $v = sanitize_key((string) $raw);
        return in_array($v, array('single', 'coverflow_pimpinan', 'coverflow_pegawai'), true) ? $v : 'single';
    }
    if ($key === 'home_scroll_fx') {
        $v = sanitize_key((string) $raw);
        return in_array($v, array('subtle', 'parallax', 'reveal', 'off'), true) ? $v : 'subtle';
    }
    if ($key === 'logo_bg_style') {
        $v = sanitize_key((string) $raw);
        return in_array($v, array('transparent', 'glass', 'white'), true) ? $v : 'transparent';
    }
    if ($key === 'custom_color_mode') {
        return ((string) $raw === '1') ? '1' : '0';
    }
    if ($key === 'custom_primary_color') {
        return pa_sinova_sanitize_hex_color((string) $raw, '#056e4f');
    }
    if ($key === 'custom_accent_color') {
        return pa_sinova_sanitize_hex_color((string) $raw, '#C9A227');
    }
    if ($key === 'hero_overlay_color') {
        return pa_sinova_sanitize_hex_color((string) $raw, '');
    }
    if ($key === 'hero_overlay_opacity') {
        return max(0, min(95, (int) $raw));
    }
    return sanitize_key((string) $raw);
}

/**
 * Menormalisasi kunci paket tampilan lama ke nama resmi:
 * 'deneb' -> 'sirius' (Sirius Edisi Spesial; huruf D = Dubhe dicadangkan untuk v4.0),
 * 'vega' -> 'elnath' (Opsi E).
 */
function pa_sinova_normalize_theme_preset_key(string $raw): string {
    $k = sanitize_key($raw);
    if ($k === 'deneb') {
        return 'sirius';
    }
    if ($k === 'vega') {
        return 'elnath';
    }
    return $k;
}

/**
 * Daftar item layanan bawaan khusus Paket Sirius Edisi Spesial (dan Elnath).
 */
function pa_sinova_sirius_default_service_items(): array {
    return array(
        array('slug' => 'statistik-perkara', 'url' => '', 'badge' => 'Statistik', 'title' => 'Statistik Perkara', 'tip' => 'Grafik keadaan perkara', 'icon_key' => 'bar_chart', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'agenda-jadwal-persidangan', 'url' => '', 'badge' => 'SIPP', 'title' => 'Penelusuran Perkara', 'tip' => 'Cek status perkara di SIPP', 'icon_key' => 'search_doc', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'e-court', 'url' => '', 'badge' => 'Online', 'title' => 'e-Court', 'tip' => 'Daftar & bayar perkara online', 'icon_key' => 'ecourt_screen', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'direktori-putusan', 'url' => '', 'badge' => 'Putusan', 'title' => 'Direktori Putusan', 'tip' => 'Salinan putusan pengadilan', 'icon_key' => 'gavel_doc', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'biaya-proses-berperkara', 'url' => '', 'badge' => 'Biaya', 'title' => 'Biaya Perkara', 'tip' => 'Rincian panjar biaya', 'icon_key' => 'banknote_coin', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'prosedur-berperkara', 'url' => '', 'badge' => 'Panduan', 'title' => 'Prosedur Berperkara', 'tip' => 'Langkah mengajukan perkara', 'icon_key' => 'checklist_doc', 'image_url' => '', 'new_tab' => false),
        array('slug' => 'e-ac', 'url' => 'https://eac.mahkamahagung.go.id/', 'badge' => 'Akta Cerai', 'title' => 'EAC', 'tip' => 'Elektronik Akta Cerai', 'icon_key' => 'eac_badge', 'image_url' => '', 'new_tab' => true),
        array('slug' => 'layanan-pengaduan', 'url' => '', 'badge' => 'SIWAS MA', 'title' => 'Pengaduan', 'tip' => 'Laporkan melalui SIWAS MA', 'icon_key' => 'siwas_badge', 'image_url' => '', 'new_tab' => false),
    );
}

/**
 * Alias kompatibilitas mundur untuk pemanggilan v3.3.5 pa_sinova_deneb_default_service_items().
 */
function pa_sinova_deneb_default_service_items(): array {
    return pa_sinova_sirius_default_service_items();
}

/**
 * Mengecek apakah daftar item blok services masih sama persis dengan item bawaan (bukan kustomisasi satker).
 */
function pa_sinova_service_items_are_bundled_default(array $items): bool {
    if (empty($items)) {
        return true;
    }
    $sigOf = static function (array $list): array {
        $out = array();
        foreach ($list as $it) {
            if (!is_array($it)) {
                continue;
            }
            $out[] = strtolower(trim((string) ($it['slug'] ?? '')))
                . '|' . strtolower(trim((string) ($it['url'] ?? '')))
                . '|' . strtolower(trim((string) ($it['title'] ?? '')))
                . '|' . strtolower(trim((string) ($it['image_url'] ?? '')));
        }
        return $out;
    };
    $curSig = $sigOf($items);
    if (empty($curSig)) {
        return true;
    }
    return $curSig === $sigOf(pa_sinova_default_service_items())
        || $curSig === $sigOf(pa_sinova_sirius_default_service_items());
}

/**
 * Katalog 7 Paket Tampilan Utama Beranda (Altair, Baham, Canopus, Elnath, Fomalhaut, Sirius Edisi Spesial, & Custom Satker).
 * Huruf D (Dubhe) dicadangkan khusus untuk generasi mayor v4.0.
 * Menu navigasi & sub-menu tetap utuh dan aman terhadap standar SK 2722/2026.
 */
function pa_sinova_theme_presets_catalog(): array {
    $canopusBlocks = array(
        array('id' => 'blk_hero', 'type' => 'hero_slider', 'title' => 'Slider Utama / Hero', 'x' => 1, 'y' => 1, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('autoplay_sec' => 5)),
        array('id' => 'blk_services', 'type' => 'services', 'title' => 'Pintasan Layanan Utama', 'x' => 1, 'y' => 2, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('services_style' => 'emerald_band')),
        array('id' => 'blk_sipp_perkara', 'type' => 'sipp_perkara', 'title' => 'Daftar Perkara Terbaru (Live SIPP)', 'x' => 1, 'y' => 3, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 5, 'ticker_scroll' => '1')),
        array('id' => 'blk_schedule', 'type' => 'schedule', 'title' => 'Jadwal Sidang', 'x' => 1, 'y' => 4, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('height' => 460, 'schedule_style' => 'classic')),
        array('id' => 'blk_stats', 'type' => 'stats', 'title' => 'Statistik Perkara', 'x' => 8, 'y' => 4, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_welcome', 'type' => 'welcome', 'title' => 'Sambutan Pimpinan & Maklumat', 'x' => 1, 'y' => 5, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_news', 'type' => 'news', 'title' => 'Berita & Inovasi Satker', 'x' => 1, 'y' => 6, 'w' => 8, 'h' => 1, 'enabled' => true, 'config' => array('count' => 4, 'card_size' => 'auto', 'news_layout' => 'bento')),
        array('id' => 'blk_ann', 'type' => 'announcements', 'title' => 'Pengumuman & Panggilan Ghaib', 'x' => 9, 'y' => 6, 'w' => 4, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 5)),
        array('id' => 'blk_pimpinan_cf', 'type' => 'pimpinan_coverflow', 'title' => 'Pimpinan Pengadilan Agama', 'x' => 1, 'y' => 7, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array('cf_source' => 'pimpinan', 'cf_compact' => '1')),
        array('id' => 'blk_youtube', 'type' => 'youtube_channel', 'title' => 'Kanal YouTube & Playlist Satker', 'x' => 6, 'y' => 7, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('yt_limit' => 6)),
        array('id' => 'blk_survey', 'type' => 'survey', 'title' => 'Indeks Kepuasan & Integritas Pelayanan', 'x' => 1, 'y' => 8, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_directory', 'type' => 'directory', 'title' => 'Direktori Dokumen Publik', 'x' => 6, 'y' => 8, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_articles', 'type' => 'articles', 'title' => 'Pojok Edukasi & Artikel Hukum', 'x' => 1, 'y' => 9, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 6, 'article_layout' => 'tabs', 'fallback_berita' => '0', 'article_cat' => 'artikel,edukasi,opini,tulisan-hukum')),
        array('id' => 'blk_zi', 'type' => 'zi', 'title' => 'Zona Integritas (6 Area)', 'x' => 1, 'y' => 10, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
    );

    $bahamBlocks = array(
        array('id' => 'blk_hero', 'type' => 'hero_slider', 'title' => 'Slider Utama / Hero', 'x' => 1, 'y' => 1, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_kpi', 'type' => 'kpi_bar', 'title' => 'Ringkasan Kinerja Pelayanan', 'x' => 1, 'y' => 2, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_services', 'type' => 'services', 'title' => 'Pintasan Layanan Utama', 'x' => 1, 'y' => 3, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('services_style' => 'judicial_registry')),
        array('id' => 'blk_schedule', 'type' => 'schedule', 'title' => 'Jadwal Sidang', 'x' => 1, 'y' => 4, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('height' => 480, 'schedule_style' => 'classic')),
        array('id' => 'blk_stats', 'type' => 'stats', 'title' => 'Statistik Perkara', 'x' => 8, 'y' => 4, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_sipp_perkara', 'type' => 'sipp_perkara', 'title' => 'Daftar Perkara Terbaru (Live SIPP)', 'x' => 1, 'y' => 5, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 5, 'ticker_scroll' => '1')),
        array('id' => 'blk_welcome', 'type' => 'welcome', 'title' => 'Sambutan Pimpinan & Maklumat', 'x' => 1, 'y' => 6, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_news', 'type' => 'news', 'title' => 'Berita & Inovasi Satker', 'x' => 1, 'y' => 7, 'w' => 8, 'h' => 1, 'enabled' => true, 'config' => array('count' => 4, 'card_size' => 'auto', 'news_layout' => 'grid')),
        array('id' => 'blk_ann', 'type' => 'announcements', 'title' => 'Pengumuman & Panggilan Ghaib', 'x' => 9, 'y' => 7, 'w' => 4, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 5)),
        array('id' => 'blk_pimpinan_cf', 'type' => 'pimpinan_coverflow', 'title' => 'Pimpinan Pengadilan Agama', 'x' => 1, 'y' => 8, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array('cf_source' => 'pimpinan', 'cf_compact' => '1')),
        array('id' => 'blk_youtube', 'type' => 'youtube_channel', 'title' => 'Kanal YouTube & Playlist Satker', 'x' => 6, 'y' => 8, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('yt_limit' => 6)),
        array('id' => 'blk_articles', 'type' => 'articles', 'title' => 'Pojok Edukasi & Artikel Hukum', 'x' => 1, 'y' => 9, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 6, 'article_layout' => 'tabs', 'fallback_berita' => '0', 'article_cat' => 'artikel,edukasi,opini,tulisan-hukum')),
        array('id' => 'blk_central', 'type' => 'central_feeds', 'title' => 'Kanal Peradilan Pusat (MA / Badilag / PTA)', 'x' => 1, 'y' => 10, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 3, 'central_style' => 'tabs')),
        array('id' => 'blk_zi', 'type' => 'zi', 'title' => 'Zona Integritas (6 Area)', 'x' => 1, 'y' => 11, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_survey', 'type' => 'survey', 'title' => 'Indeks Kepuasan & Integritas Pelayanan', 'x' => 1, 'y' => 12, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_directory', 'type' => 'directory', 'title' => 'Direktori Dokumen Publik', 'x' => 6, 'y' => 12, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array()),
    );

    $siriusServiceItems = pa_sinova_sirius_default_service_items();
    $siriusBlocks = array(
        array('id' => 'blk_hero', 'type' => 'hero_slider', 'title' => 'Slider Utama / Hero', 'x' => 1, 'y' => 1, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('autoplay_sec' => 5)),
        array('id' => 'blk_services', 'type' => 'services', 'title' => 'Pintasan Layanan Utama', 'x' => 1, 'y' => 2, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('services_style' => 'clean_civic', 'items' => $siriusServiceItems)),
        array('id' => 'blk_schedule', 'type' => 'schedule', 'title' => 'Jadwal Sidang Hari Ini', 'x' => 1, 'y' => 3, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('schedule_style' => 'clean_feed')),
        array('id' => 'blk_stats', 'type' => 'stats', 'title' => 'Keadaan & Statistik Perkara', 'x' => 1, 'y' => 4, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_welcome', 'type' => 'welcome', 'title' => 'Sambutan Pimpinan & Maklumat', 'x' => 1, 'y' => 5, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_news', 'type' => 'news', 'title' => 'Berita & Inovasi Satker', 'x' => 1, 'y' => 6, 'w' => 8, 'h' => 1, 'enabled' => true, 'config' => array('count' => 4, 'card_size' => 'auto', 'news_layout' => 'bento')),
        array('id' => 'blk_ann', 'type' => 'announcements', 'title' => 'Pengumuman & Panggilan Ghaib', 'x' => 9, 'y' => 6, 'w' => 4, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 5)),
        array('id' => 'blk_pimpinan_cf', 'type' => 'pimpinan_coverflow', 'title' => 'Pimpinan Pengadilan Agama', 'x' => 1, 'y' => 7, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array('cf_source' => 'pimpinan', 'cf_compact' => '1')),
        array('id' => 'blk_youtube', 'type' => 'youtube_channel', 'title' => 'Kanal YouTube & Playlist Satker', 'x' => 6, 'y' => 7, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('yt_limit' => 6)),
        array('id' => 'blk_survey', 'type' => 'survey', 'title' => 'Indeks Kepuasan & Integritas Pelayanan', 'x' => 1, 'y' => 8, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_directory', 'type' => 'directory', 'title' => 'Direktori Dokumen Publik', 'x' => 6, 'y' => 8, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_zi', 'type' => 'zi', 'title' => 'Zona Integritas (6 Area)', 'x' => 1, 'y' => 9, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
    );

    $elnathBlocks = array(
        array('id' => 'blk_hero', 'type' => 'hero_slider', 'title' => 'Slider Utama / Hero', 'x' => 1, 'y' => 1, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('autoplay_sec' => 5)),
        array('id' => 'blk_services', 'type' => 'services', 'title' => 'Pintasan Layanan Utama', 'x' => 1, 'y' => 2, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('services_style' => 'clean_civic', 'items' => $siriusServiceItems)),
        array('id' => 'blk_sipp_perkara', 'type' => 'sipp_perkara', 'title' => 'Daftar Perkara Terbaru (Live SIPP)', 'x' => 1, 'y' => 3, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 5, 'ticker_scroll' => '1')),
        array('id' => 'blk_schedule', 'type' => 'schedule', 'title' => 'Jadwal Sidang Hari Ini', 'x' => 1, 'y' => 4, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('schedule_style' => 'clean_feed', 'height' => 460)),
        array('id' => 'blk_stats', 'type' => 'stats', 'title' => 'Statistik Perkara', 'x' => 8, 'y' => 4, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_welcome', 'type' => 'welcome', 'title' => 'Sambutan Pimpinan & Maklumat', 'x' => 1, 'y' => 5, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_news', 'type' => 'news', 'title' => 'Berita & Inovasi Satker', 'x' => 1, 'y' => 6, 'w' => 8, 'h' => 1, 'enabled' => true, 'config' => array('count' => 4, 'card_size' => 'auto', 'news_layout' => 'bento')),
        array('id' => 'blk_ann', 'type' => 'announcements', 'title' => 'Pengumuman & Panggilan Ghaib', 'x' => 9, 'y' => 6, 'w' => 4, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 4)),
        array('id' => 'blk_kalender', 'type' => 'kalender_kegiatan', 'title' => 'Kalender Kegiatan & Agenda Satker', 'x' => 1, 'y' => 7, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 8, 'cal_layout' => 'split')),
        array('id' => 'blk_pimpinan_cf', 'type' => 'pimpinan_coverflow', 'title' => 'Pimpinan Pengadilan Agama', 'x' => 1, 'y' => 8, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array('cf_source' => 'pimpinan', 'cf_compact' => '1')),
        array('id' => 'blk_youtube', 'type' => 'youtube_channel', 'title' => 'Kanal YouTube & Playlist Satker', 'x' => 6, 'y' => 8, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('yt_limit' => 6)),
        array('id' => 'blk_articles', 'type' => 'articles', 'title' => 'Pojok Edukasi & Artikel Hukum', 'x' => 1, 'y' => 9, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 6, 'article_layout' => 'tabs', 'fallback_berita' => '0', 'article_cat' => 'artikel,edukasi,opini,tulisan-hukum')),
        array('id' => 'blk_survey', 'type' => 'survey', 'title' => 'Indeks Kepuasan & Integritas Pelayanan', 'x' => 1, 'y' => 10, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_directory', 'type' => 'directory', 'title' => 'Direktori Dokumen Publik', 'x' => 6, 'y' => 10, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_zi', 'type' => 'zi', 'title' => 'Zona Integritas (6 Area)', 'x' => 1, 'y' => 11, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
    );

    $fomalhautBlocks = array(
        array('id' => 'blk_hero', 'type' => 'hero_slider', 'title' => 'Slider Utama / Hero Panorama', 'x' => 1, 'y' => 1, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('autoplay_sec' => 6)),
        array('id' => 'blk_services', 'type' => 'services', 'title' => 'Pintasan Layanan Utama', 'x' => 1, 'y' => 2, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('services_style' => 'floating_dock', 'items' => $siriusServiceItems)),
        array('id' => 'blk_stats', 'type' => 'stats', 'title' => 'Grafik & Keadaan Statistik Perkara', 'x' => 1, 'y' => 3, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('stats_style' => 'kinetic_deck')),
        array('id' => 'blk_schedule', 'type' => 'schedule', 'title' => 'Jadwal Sidang Hari Ini', 'x' => 1, 'y' => 4, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('schedule_style' => 'clean_feed', 'height' => 460)),
        array('id' => 'blk_pimpinan_cf', 'type' => 'pimpinan_coverflow', 'title' => 'Jajaran Pimpinan Pengadilan', 'x' => 8, 'y' => 4, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array('cf_source' => 'pimpinan', 'cf_compact' => '1')),
        array('id' => 'blk_news', 'type' => 'news', 'title' => 'Berita & Publikasi Terkini', 'x' => 1, 'y' => 5, 'w' => 8, 'h' => 1, 'enabled' => true, 'config' => array('count' => 4, 'card_size' => 'auto', 'news_layout' => 'bento')),
        array('id' => 'blk_ann', 'type' => 'announcements', 'title' => 'Pengumuman & Panggilan Ghaib', 'x' => 9, 'y' => 5, 'w' => 4, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 5)),
        array('id' => 'blk_welcome', 'type' => 'welcome', 'title' => 'Sambutan Pimpinan & Maklumat', 'x' => 1, 'y' => 6, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_youtube', 'type' => 'youtube_channel', 'title' => 'Galeri Video & Kanal YouTube', 'x' => 1, 'y' => 7, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('yt_limit' => 6)),
        array('id' => 'blk_survey', 'type' => 'survey', 'title' => 'Indeks Kepuasan & Integritas Pelayanan', 'x' => 8, 'y' => 7, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_directory', 'type' => 'directory', 'title' => 'Direktori Transparansi & Dokumen Publik', 'x' => 1, 'y' => 8, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array()),
        array('id' => 'blk_kalender', 'type' => 'kalender_kegiatan', 'title' => 'Agenda & Kalender Kegiatan', 'x' => 8, 'y' => 8, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 6, 'cal_layout' => 'compact')),
        array('id' => 'blk_articles', 'type' => 'articles', 'title' => 'Pojok Edukasi & Artikel Hukum', 'x' => 1, 'y' => 9, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 6, 'article_layout' => 'tabs', 'fallback_berita' => '0', 'article_cat' => 'artikel,edukasi,opini,tulisan-hukum')),
        array('id' => 'blk_zi', 'type' => 'zi', 'title' => 'Pembangunan Zona Integritas (6 Area)', 'x' => 1, 'y' => 10, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
    );

    $altairBlocks = pa_sinova_default_home_blocks();

    return array(
        'altair' => array(
            'key'    => 'altair',
            'label'  => 'Opsi A · Altair',
            'sub'    => 'Klasik Ringkas',
            'badge'  => 'OPSI A',
            'tip'    => 'Gaya klasik generasi awal yang familiar, Hero rata tengah, Pintasan Layanan kartu 4 kolom standar, dan urutan blok operasional ringkas tanpa mengubah menu.',
            'visual' => array(
                'navbar_style'         => 'classic',
                'header_top_style'     => 'emerald',
                'accent_palette'       => 'gold',
                'custom_color_mode'    => '0',
                'hero_overlay_color'   => '',
                'hero_overlay_opacity' => 72,
                'hero_layout'          => 'classic',
                'hero_pattern'         => 'islamic',
                'services_style'       => 'cards',
                'schedule_style'       => 'classic',
                'leader_display_mode'  => 'single',
                'home_scroll_fx'       => 'reveal',
                'logo_bg_style'        => 'transparent',
            ),
            'blocks' => $altairBlocks,
        ),
        'baham' => array(
            'key'    => 'baham',
            'label'  => 'Opsi B · Baham',
            'sub'    => 'Modern Institusional',
            'badge'  => 'OPSI B',
            'tip'    => 'Komposisi institusional berwibawa: Hero Split foto gedung, Pintasan Layanan The Judicial Registry, Coverflow Pimpinan, Berita Adaptif, & Live PTSP 5 baris.',
            'visual' => array(
                'navbar_style'         => 'classic',
                'header_top_style'     => 'emerald',
                'accent_palette'       => 'gold',
                'custom_color_mode'    => '0',
                'hero_overlay_color'   => '',
                'hero_overlay_opacity' => 72,
                'hero_layout'          => 'split',
                'hero_pattern'         => 'mihrab_gold',
                'services_style'       => 'judicial_registry',
                'schedule_style'       => 'classic',
                'leader_display_mode'  => 'coverflow_pimpinan',
                'home_scroll_fx'       => 'subtle',
                'logo_bg_style'        => 'transparent',
            ),
            'blocks' => $bahamBlocks,
        ),
        'canopus' => array(
            'key'    => 'canopus',
            'label'  => 'Opsi C · Canopus',
            'sub'    => 'Editorial Zamrud Premium',
            'badge'  => 'REKOMENDASI',
            'tip'    => 'Desain editorial paling modern & lega: Navbar logo tengah bersih, Hero Slider penuh dengan CTA tajam, Band Zamrud Kontras, dan ritme blok beranda berjarak lapang.',
            'visual' => array(
                'navbar_style'         => 'ma_centered',
                'header_top_style'     => 'emerald',
                'accent_palette'       => 'badilag_orange',
                'custom_color_mode'    => '0',
                'hero_overlay_color'   => '',
                'hero_overlay_opacity' => 72,
                'hero_layout'          => 'editorial_slider',
                'hero_pattern'         => 'emerald_silk',
                'services_style'       => 'emerald_band',
                'schedule_style'       => 'classic',
                'leader_display_mode'  => 'coverflow_pimpinan',
                'home_scroll_fx'       => 'subtle',
                'logo_bg_style'        => 'transparent',
            ),
            'blocks' => $canopusBlocks,
        ),
        'elnath' => array(
            'key'    => 'elnath',
            'label'  => 'Opsi E · Elnath',
            'sub'    => 'Satu Baris Eksekutif',
            'badge'  => 'POPULER',
            'tip'    => 'Header satu baris terpadu yang ringkas dan berwibawa: identitas resmi bertingkat di kiri dengan rel navigasi garis aksen serta pencarian cepat di kanan, dipadukan Hero Split foto gedung, 8 kartu layanan dwi-warna, Kalender Kegiatan, dan ritme blok modern.',
            'visual' => array(
                'navbar_style'         => 'inline_bar',
                'header_top_style'     => 'white_auto_dark',
                'accent_palette'       => 'badilag_orange',
                'custom_color_mode'    => '0',
                'hero_overlay_color'   => '',
                'hero_overlay_opacity' => 72,
                'hero_layout'          => 'split',
                'hero_pattern'         => 'emerald_silk',
                'services_style'       => 'clean_civic',
                'schedule_style'       => 'clean_feed',
                'leader_display_mode'  => 'coverflow_pimpinan',
                'home_scroll_fx'       => 'subtle',
                'logo_bg_style'        => 'transparent',
            ),
            'blocks' => $elnathBlocks,
        ),
        'fomalhaut' => array(
            'key'    => 'fomalhaut',
            'label'  => 'Opsi F · Fomalhaut',
            'sub'    => 'Panorama, Garis Elegan & Statistik Hidup',
            'badge'  => 'BARU v3.3.8',
            'tip'    => 'Sintesis elegan berkelas: Banner Gambar Panorama penuh dengan bar progres HUD & Dock Layanan mengambang di kaki Hero, rel garis arsitektural ganda bercahaya dengan pembatas judul garis-putus kembar, serta panggung Statistik Perkara hidup (Grafik 3D Isometrik Bulanan, Cincin Radial Jenis Perkara & Sparkline Bergerak).',
            'visual' => array(
                'navbar_style'         => 'clean_flat',
                'header_top_style'     => 'white_auto_dark',
                'accent_palette'       => 'gold',
                'custom_color_mode'    => '0',
                'hero_overlay_color'   => '',
                'hero_overlay_opacity' => 76,
                'hero_layout'          => 'panorama_dock',
                'hero_pattern'         => 'celestial_grid',
                'services_style'       => 'floating_dock',
                'schedule_style'       => 'clean_feed',
                'leader_display_mode'  => 'coverflow_pimpinan',
                'home_scroll_fx'       => 'subtle',
                'logo_bg_style'        => 'transparent',
            ),
            'blocks' => $fomalhautBlocks,
        ),
        'sirius' => array(
            'key'    => 'sirius',
            'label'  => 'Sirius ★ Edisi Spesial',
            'sub'    => 'Putih Bersih & Presisi Tengah',
            'badge'  => 'EDISI SPESIAL',
            'tip'    => 'Edisi Spesial super ringan (huruf D = Dubhe dicadangkan untuk v4.0): Header atas putih + bar menu putih tersusun simetris di tengah tanpa kapsul (otomatis gelap saat Dark Mode), 8 kartu layanan dwi-warna termasuk EAC & SIWAS, feed Jadwal Sidang beranimasi halus, dan panel Statistik Perkara modern.',
            'visual' => array(
                'navbar_style'         => 'clean_flat',
                'header_top_style'     => 'white_auto_dark',
                'accent_palette'       => 'gold',
                'custom_color_mode'    => '0',
                'hero_overlay_color'   => '',
                'hero_overlay_opacity' => 72,
                'hero_layout'          => 'editorial_slider',
                'hero_pattern'         => 'emerald_silk',
                'services_style'       => 'clean_civic',
                'schedule_style'       => 'clean_feed',
                'leader_display_mode'  => 'coverflow_pimpinan',
                'home_scroll_fx'       => 'subtle',
                'logo_bg_style'        => 'transparent',
            ),
            'blocks' => $siriusBlocks,
        ),
        'custom' => array(
            'key'    => 'custom',
            'label'  => 'Custom Satker',
            'sub'    => 'Profil Tersimpan Tahan Update',
            'badge'  => 'AMAN UPDATE',
            'tip'    => 'Tata letak & gaya kustom pilihan satuan kerja sendiri yang disimpan permanen di database WordPress (tidak pernah tertimpa saat plugin naik versi).',
            'visual' => array(),
            'blocks' => array(),
        ),
    );
}

/**
 * Menyalin pengaturan konten/data milik satker (slide Hero, URL embed SIPP, item layanan/direktori kustom,
 * filter berita/artikel/YouTube, serta blok tambahan seperti iframe/banner/custom) ke susunan blok preset baru
 * agar berganti tampilan lintas versi (Altair/Baham/Canopus/Elnath/Sirius) selalu aman tanpa kehilangan konten satker.
 */
function pa_sinova_merge_satker_content_into_preset_blocks(array $presetBlocks, array $currentBlocks, string $targetPresetKey = ''): array {
    if (empty($currentBlocks)) {
        return pa_sinova_sanitize_home_blocks($presetBlocks, true);
    }

    $curByType = array();
    foreach ($currentBlocks as $cb) {
        if (!is_array($cb)) {
            continue;
        }
        $t = sanitize_key((string) ($cb['type'] ?? ''));
        if ($t !== '' && !isset($curByType[$t])) {
            $curByType[$t] = $cb;
        }
    }

    // Kunci data/konten satker per tipe blok yang dipertahankan saat ganti template (tidak menimpa kunci gaya visual preset).
    $preserveKeysByType = array(
        'hero_slider'        => array('slides', 'autoplay_sec'),
        'schedule'           => array('embed_url', 'default_tab', 'fit_mode'),
        'announcements'      => array('ann_default_tab', 'default_tab', 'tab_order', 'limit'),
        'youtube_channel'    => array('yt_source', 'yt_manual', 'yt_limit'),
        'news'               => array('category_slug', 'exclude_cat', 'orderby', 'show_excerpt', 'show_date', 'show_badge', 'show_more'),
        'articles'           => array('article_cat', 'fallback_berita'),
        'pimpinan_coverflow' => array('cf_source', 'cf_title', 'cf_subtitle'),
        'dirput'             => array('count'),
        'inovasi'            => array('count'),
        'sipp_perkara'       => array('limit'),
        'aco_cctv'           => array('aco_url', 'subtitle', 'height', 'poster_url', 'show_open_btn'),
        'kalender_kegiatan'  => array('limit', 'cal_layout'),
        'welcome'            => array('welcome_kicker', 'cf_title', 'cf_subtitle'),
        'zi'                 => array('subtitle'),
    );

    $merged       = array();
    $presentTypes = array();
    $usedIds      = array();
    $maxY         = 1;

    foreach ($presetBlocks as $pb) {
        if (!is_array($pb)) {
            continue;
        }
        $t = sanitize_key((string) ($pb['type'] ?? ''));
        if ($t === '') {
            continue;
        }
        $presentTypes[$t] = true;
        $pCfg             = isset($pb['config']) && is_array($pb['config']) ? $pb['config'] : array();
        $curMatch         = $curByType[$t] ?? null;
        $curCfg           = (is_array($curMatch) && isset($curMatch['config']) && is_array($curMatch['config'])) ? $curMatch['config'] : array();

        if (!empty($curCfg) && isset($preserveKeysByType[$t])) {
            foreach ($preserveKeysByType[$t] as $pk) {
                if (array_key_exists($pk, $curCfg) && $curCfg[$pk] !== '' && $curCfg[$pk] !== array()) {
                    $pCfg[$pk] = $curCfg[$pk];
                }
            }
        }
        if ($t === 'services' && !empty($curCfg)) {
            if (!empty($curCfg['subtitle'])) {
                $pCfg['subtitle'] = $curCfg['subtitle'];
            }
            if (!empty($curCfg['items']) && is_array($curCfg['items']) && !pa_sinova_service_items_are_bundled_default($curCfg['items'])) {
                $pCfg['items'] = $curCfg['items'];
            }
        }
        if ($t === 'directory' && !empty($curCfg)) {
            if (!empty($curCfg['subtitle'])) {
                $pCfg['subtitle'] = $curCfg['subtitle'];
            }
            if (!empty($curCfg['items']) && is_array($curCfg['items'])) {
                $pCfg['items'] = $curCfg['items'];
            }
        }
        if ($t === 'kalender_kegiatan' && is_array($curMatch)) {
            $curKalId    = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($curMatch['id'] ?? ''));
            $curKalTitle = trim((string) ($curMatch['title'] ?? ''));
            $isDefaultKal = ($curKalId === 'blk_kalender' && in_array($curKalTitle, array('', 'Kalender Kegiatan & Agenda Satker', 'Agenda & Kalender Kegiatan'), true));
            if (!$isDefaultKal) {
                if ($curKalId !== '' && !isset($usedIds[$curKalId])) {
                    $pb['id'] = $curKalId;
                }
                if ($curKalTitle !== '') {
                    $pb['title'] = $curKalTitle;
                }
                $pb['enabled'] = !empty($curMatch['enabled']);
            }
        }

        $pb['config'] = $pCfg;
        $pId          = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($pb['id'] ?? ''));
        if ($pId !== '') {
            $usedIds[$pId] = true;
        }
        $maxY     = max($maxY, (int) ($pb['y'] ?? 1) + max(1, (int) ($pb['h'] ?? 1)) - 1);
        $merged[] = $pb;
    }

    // Bawa serta blok konten tambahan buatan satker (iframe, poster, slider foto, kategori, konten bebas, dll.) agar tidak hilang.
    $carryOverTypes = array(
        'custom',
        'iframe_embed',
        'image_banner',
        'photo_slider',
        'category_posts',
        'videos',
        'greetings',
        'social_feed',
        'statistik_pegawai',
        'sipp_tracker',
        'aco_cctv',
        'kalender_kegiatan',
    );
    $nextY = $maxY + 1;
    foreach ($currentBlocks as $cb) {
        if (!is_array($cb)) {
            continue;
        }
        $t = sanitize_key((string) ($cb['type'] ?? ''));
        if (!in_array($t, $carryOverTypes, true)) {
            continue;
        }
        // Jangan bocorkan blok kalender bawaan Elnath/Fomalhaut saat pindah ke preset lain yang tidak memuatnya.
        if ($t === 'kalender_kegiatan' && (string) ($cb['id'] ?? '') === 'blk_kalender' && in_array((string) ($cb['title'] ?? ''), array('', 'Kalender Kegiatan & Agenda Satker', 'Agenda & Kalender Kegiatan'), true)) {
            continue;
        }
        // Untuk blok non-duplikat, hindari menggandakan bila sudah ada di preset
        if (in_array($t, array('social_feed', 'statistik_pegawai', 'sipp_tracker', 'videos', 'greetings', 'aco_cctv', 'kalender_kegiatan'), true) && !empty($presentTypes[$t])) {
            continue;
        }
        if (count($merged) >= 24) {
            break;
        }
        $cId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($cb['id'] ?? ''));
        if ($cId === '' || isset($usedIds[$cId])) {
            $cId = 'blk_' . $t . '_carry_' . $nextY;
        }
        $usedIds[$cId]    = true;
        $presentTypes[$t] = true;
        $cb['id']         = $cId;
        $cb['enabled']    = !empty($cb['enabled']);
        $cb['x']          = 1;
        $cb['y']          = min(40, $nextY);
        $nextY            = min(40, $nextY + max(1, (int) ($cb['h'] ?? 1)));
        $merged[]         = $cb;
    }

    return pa_sinova_sanitize_home_blocks($merged, true);
}

/**
 * Mengambil potret lengkap kondisi tampilan & tata letak beranda saat ini (tanpa mengubah wp_options).
 */
function pa_sinova_capture_current_theme_state(string $label = 'Potret Tampilan Satker'): array {
    $cfg       = pa_sinova_get_settings();
    $visualOut = array();
    foreach (pa_sinova_theme_visual_keys() as $vk) {
        $visualOut[$vk] = pa_sinova_sanitize_visual_setting_value($vk, $cfg[$vk] ?? '');
    }
    $blocks    = pa_sinova_sanitize_home_blocks(pa_sinova_get_home_blocks(), true);
    $presetKey = pa_sinova_normalize_theme_preset_key((string) ($cfg['active_theme_preset'] ?? 'custom'));
    $catalog   = pa_sinova_theme_presets_catalog();
    if (!isset($catalog[$presetKey])) {
        $presetKey = 'custom';
    }
    return array(
        'id'             => 'th_' . gmdate('YmdHis') . '_' . substr(md5(wp_json_encode($visualOut) . wp_json_encode($blocks) . microtime(true)), 0, 6),
        'schema_version' => 2,
        'label'          => sanitize_text_field($label) ?: 'Potret Tampilan Satker',
        'preset'         => $presetKey,
        'saved_at'       => pa_sinova_format_now_local('d/m/Y H:i'),
        'saved_ver'      => defined('PA_SINOVA_STARTER_VERSION') ? PA_SINOVA_STARTER_VERSION : '3.3.0',
        'visual'         => $visualOut,
        'blocks'         => $blocks,
    );
}

/**
 * Menyimpan potret lengkap tata letak & gaya visual saat ini ke wp_options
 * agar tetap utuh saat berpindah paket gaya maupun saat plugin diperbarui.
 */
function pa_sinova_capture_custom_theme_snapshot(string $label = 'Profil Kustom Satker', bool $isAutoBackup = false): array {
    $state = pa_sinova_capture_current_theme_state($label);
    $snap  = array(
        'schema_version' => 1,
        'auto_backup'    => $isAutoBackup,
        'label'          => $state['label'],
        'saved_at'       => $state['saved_at'],
        'saved_ver'      => $state['saved_ver'],
        'visual'         => $state['visual'],
        'blocks'         => $state['blocks'],
    );
    update_option('pa_sinova_custom_theme_snapshot', $snap, false);
    return $snap;
}

/**
 * Mencatat cadangan lengkap (visual + blok + preset aktif) sebelum perubahan tampilan beranda
 * ke slot pemulihan 1-klik (`pa_sinova_home_blocks_backup`) dan riwayat bergulir 5 langkah (`pa_sinova_theme_history`).
 */
function pa_sinova_record_theme_backup(string $label = 'Cadangan Sebelumnya'): array {
    $state = pa_sinova_capture_current_theme_state($label);
    if (empty($state['blocks'])) {
        return array();
    }
    update_option('pa_sinova_home_blocks_backup', array(
        'id'        => $state['id'],
        'label'     => $state['label'],
        'preset'    => $state['preset'],
        'saved_at'  => $state['saved_at'],
        'saved_ver' => $state['saved_ver'],
        'visual'    => $state['visual'],
        'blocks'    => $state['blocks'],
    ), false);

    $history = get_option('pa_sinova_theme_history', array());
    if (!is_array($history)) {
        $history = array();
    }
    $sigNew = md5((string) wp_json_encode(array($state['preset'], $state['visual'], $state['blocks'])));
    $sigTop = (!empty($history[0]) && is_array($history[0]))
        ? md5((string) wp_json_encode(array($history[0]['preset'] ?? '', $history[0]['visual'] ?? array(), $history[0]['blocks'] ?? array())))
        : '';
    if ($sigNew !== $sigTop) {
        array_unshift($history, $state);
        if (count($history) > 5) {
            $history = array_slice($history, 0, 5);
        }
        update_option('pa_sinova_theme_history', $history, false);
    }
    return $state;
}

/**
 * Mengambil daftar riwayat pergantian tampilan beranda (maks. 5 entri terakhir).
 */
function pa_sinova_get_theme_history(): array {
    $history = get_option('pa_sinova_theme_history', array());
    if (!is_array($history)) {
        return array();
    }
    $out = array();
    foreach ($history as $item) {
        if (is_array($item) && !empty($item['blocks']) && is_array($item['blocks'])) {
            if (isset($item['preset'])) {
                $item['preset'] = pa_sinova_normalize_theme_preset_key((string) $item['preset']);
            }
            $out[] = $item;
        }
    }
    return array_slice($out, 0, 5);
}

/**
 * Memulihkan tampilan beranda (blok + gaya visual + preset aktif) dari cadangan terakhir
 * atau dari salah satu entri riwayat (`$historyId`). Kompatibel mundur dengan cadangan v2.x/v3.0 yang hanya berisi `blocks`.
 */
function pa_sinova_restore_theme_backup(?string $historyId = null): array {
    $target = null;
    $hid    = trim((string) ($historyId ?? ''));
    if ($hid !== '') {
        foreach (pa_sinova_get_theme_history() as $item) {
            if ((string) ($item['id'] ?? '') === $hid) {
                $target = $item;
                break;
            }
        }
        if (!is_array($target)) {
            return array('ok' => false, 'message' => 'Gagal: Entri riwayat tampilan tersebut tidak ditemukan.');
        }
    } else {
        $bak = get_option('pa_sinova_home_blocks_backup', array());
        if (!is_array($bak) || empty($bak['blocks']) || !is_array($bak['blocks'])) {
            return array('ok' => false, 'message' => 'Gagal: Belum ada cadangan tata letak Beranda yang tersimpan.');
        }
        $target = $bak;
    }

    // Simpan keadaan saat ini ke riwayat agar aksi pemulihan sendiri dapat dibatalkan bila perlu.
    pa_sinova_record_theme_backup('Sebelum Pemulihan');

    $restoredBlocks = pa_sinova_sanitize_home_blocks($target['blocks'], true);
    update_option('pa_sinova_home_blocks', $restoredBlocks, false);

    $visualRestored = false;
    if (!empty($target['visual']) && is_array($target['visual'])) {
        $curRaw = get_option('pa_sinova_starter_settings', array());
        if (!is_array($curRaw)) {
            $curRaw = array();
        }
        $visPatch = array();
        foreach (pa_sinova_theme_visual_keys() as $vk) {
            if (array_key_exists($vk, $target['visual']) && ($target['visual'][$vk] !== '' || $vk === 'hero_overlay_color' || $vk === 'hero_overlay_opacity')) {
                $visPatch[$vk] = pa_sinova_sanitize_visual_setting_value($vk, $target['visual'][$vk]);
            }
        }
        $catalog   = pa_sinova_theme_presets_catalog();
        $presetKey = pa_sinova_normalize_theme_preset_key((string) ($target['preset'] ?? 'custom'));
        if (!isset($catalog[$presetKey])) {
            $presetKey = 'custom';
        }
        $visPatch['active_theme_preset'] = $presetKey;
        update_option('pa_sinova_starter_settings', array_merge($curRaw, $visPatch), false);
        $GLOBALS['pa_sinova_settings_memo'] = null;
        $visualRestored = true;
    }

    if (defined('WP_CONTENT_DIR') && function_exists('pa_sinova_purge_html_cache_files')) {
        pa_sinova_purge_html_cache_files();
    }

    return array(
        'ok'              => true,
        'visual_restored' => $visualRestored,
        'message'         => sprintf(
            'Tampilan Beranda sebelumnya (%s · %d blok%s) berhasil dipulihkan!',
            (string) ($target['saved_at'] ?? 'cadangan'),
            count($restoredBlocks),
            $visualRestored ? ' + gaya visual' : ''
        ),
    );
}

/**
 * Menerapkan salah satu dari 7 Paket Tampilan Utama (altair, baham, canopus, elnath, fomalhaut, sirius, custom)
 * secara non-destruktif tanpa kehilangan menu navigasi, berita, dokumen, slide Hero, embed SIPP, maupun blok kustom satker.
 */
function pa_sinova_apply_theme_preset(string $presetKey): array {
    $key     = pa_sinova_normalize_theme_preset_key($presetKey);
    $catalog = pa_sinova_theme_presets_catalog();
    if (!isset($catalog[$key])) {
        return array('ok' => false, 'message' => 'Gagal: Paket tampilan tidak dikenal.');
    }

    $curSettings = pa_sinova_get_settings();
    $curRaw      = get_option('pa_sinova_starter_settings', array());
    if (!is_array($curRaw)) {
        $curRaw = array();
    }
    $curBlocks    = pa_sinova_get_home_blocks();
    $curPresetKey = pa_sinova_normalize_theme_preset_key((string) ($curSettings['active_theme_preset'] ?? 'custom'));
    $curPresetLbl = isset($catalog[$curPresetKey]['label']) ? (string) $catalog[$curPresetKey]['label'] : 'Custom Satker';

    $visualToApply = array();
    $blocksToApply = array();
    if ($key === 'custom') {
        $snap = get_option('pa_sinova_custom_theme_snapshot', array());
        if (!is_array($snap) || empty($snap['blocks']) || !is_array($snap['blocks'])) {
            return array('ok' => false, 'message' => 'Gagal: Belum ada Profil Kustom tersimpan. Klik "Simpan Potret" terlebih dahulu.');
        }
        $snapVisual = isset($snap['visual']) && is_array($snap['visual']) ? $snap['visual'] : array();
        foreach (pa_sinova_theme_visual_keys() as $vk) {
            if (array_key_exists($vk, $snapVisual) && ($snapVisual[$vk] !== '' || $vk === 'hero_overlay_color' || $vk === 'hero_overlay_opacity')) {
                $visualToApply[$vk] = pa_sinova_sanitize_visual_setting_value($vk, $snapVisual[$vk]);
            }
        }
        $blocksToApply = pa_sinova_sanitize_home_blocks($snap['blocks'], true);
    } else {
        $existingSnap = get_option('pa_sinova_custom_theme_snapshot', array());
        if (!is_array($existingSnap) || empty($existingSnap['blocks']) || ($curPresetKey === 'custom' && !empty($existingSnap['auto_backup']))) {
            pa_sinova_capture_custom_theme_snapshot('Tata Letak Kustom Satker (Auto-Backup)', true);
        }
        $rawVis = (array) ($catalog[$key]['visual'] ?? array());
        foreach ($rawVis as $vk => $vv) {
            $visualToApply[$vk] = pa_sinova_sanitize_visual_setting_value((string) $vk, $vv);
        }
        $blocksToApply = pa_sinova_merge_satker_content_into_preset_blocks(
            (array) ($catalog[$key]['blocks'] ?? array()),
            $curBlocks,
            $key
        );
    }

    pa_sinova_record_theme_backup('Sebelum ganti ke ' . (string) $catalog[$key]['label'] . ' (dari ' . $curPresetLbl . ')');

    // Gabungkan hanya pada $curRaw agar konstanta wp-config.php (mis. HMAC/Turnstile secret) tidak bocor tersimpan ke database.
    $merged = array_merge($curRaw, $visualToApply, array('active_theme_preset' => $key));
    update_option('pa_sinova_starter_settings', $merged, false);
    $GLOBALS['pa_sinova_settings_memo'] = null;
    update_option('pa_sinova_home_blocks', $blocksToApply, false);

    if (defined('WP_CONTENT_DIR') && function_exists('pa_sinova_purge_html_cache_files')) {
        pa_sinova_purge_html_cache_files();
    }
    if (function_exists('pa_sinova_telemetry_is_enabled') && pa_sinova_telemetry_is_enabled()) {
        pa_sinova_telemetry_send_ping(false);
    }

    return array(
        'ok'      => true,
        'preset'  => $key,
        'message' => sprintf(
            'Paket tampilan "%s" berhasil diterapkan (%d blok beranda; slide Hero, embed SIPP, blok kustom, menu & dokumen tetap utuh; tampilan lama dicadangkan otomatis).',
            (string) $catalog[$key]['label'],
            count($blocksToApply)
        ),
    );
}

/**
 * Daftar 3 opsi tata letak 4 Zona PA SINOVA v3.1 (Canopus) + susunan standar klasik v2.6.
 * Seluruh blok tetap bebas dipindahkan/diedit setelah preset diterapkan.
 */
function pa_sinova_home_layout_presets(): array {
    return array(
        'bento_v3' => array(
            'label'   => 'Opsi 1: Bento Editorial 4 Zona (Rekomendasi v3.1)',
            'desc'    => 'Zona 1 Jalur Cepat Layanan & Sidang -> Zona 2 Berita Adaptif + Tab Pengumuman/Ghaib -> Zona 3 Tab Pojok Edukasi & Artikel Hukum -> Zona 4 Kanal Pusat & Integritas.',
            'badge'   => 'REKOMENDASI',
            'blocks'  => array(
                array('id' => 'blk_hero', 'type' => 'hero_slider', 'title' => 'Slider Utama / Hero', 'x' => 1, 'y' => 1, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_services', 'type' => 'services', 'title' => 'Jalur Cepat Layanan & Informasi Perkara', 'x' => 1, 'y' => 2, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_schedule', 'type' => 'schedule', 'title' => 'Jadwal Sidang', 'x' => 1, 'y' => 3, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('height' => 460)),
                array('id' => 'blk_stats', 'type' => 'stats', 'title' => 'Statistik Perkara', 'x' => 8, 'y' => 3, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_news', 'type' => 'news', 'title' => 'Berita & Inovasi Satker', 'x' => 1, 'y' => 4, 'w' => 8, 'h' => 1, 'enabled' => true, 'config' => array('count' => 4, 'card_size' => 'auto', 'news_layout' => 'bento')),
                array('id' => 'blk_ann', 'type' => 'announcements', 'title' => 'Pengumuman & Panggilan Ghaib', 'x' => 9, 'y' => 4, 'w' => 4, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 5)),
                array('id' => 'blk_articles', 'type' => 'articles', 'title' => 'Pojok Edukasi & Artikel Hukum', 'x' => 1, 'y' => 5, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 6, 'article_layout' => 'tabs', 'fallback_berita' => '0', 'article_cat' => 'artikel,edukasi,opini,tulisan-hukum')),
                array('id' => 'blk_central', 'type' => 'central_feeds', 'title' => 'Kanal Peradilan Pusat (MA / Badilag / PTA)', 'x' => 1, 'y' => 6, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 3, 'central_style' => 'tabs')),
                array('id' => 'blk_inovasi', 'type' => 'inovasi', 'title' => 'Inovasi Layanan Unggulan', 'x' => 1, 'y' => 7, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 12)),
                array('id' => 'blk_welcome', 'type' => 'welcome', 'title' => 'Sambutan Pimpinan & Maklumat', 'x' => 1, 'y' => 8, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_zi', 'type' => 'zi', 'title' => 'Zona Integritas (6 Area)', 'x' => 1, 'y' => 9, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_survey', 'type' => 'survey', 'title' => 'Indeks Kepuasan & Integritas Pelayanan', 'x' => 1, 'y' => 10, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_directory', 'type' => 'directory', 'title' => 'Direktori Dokumen Publik', 'x' => 6, 'y' => 10, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array()),
            ),
        ),
        'citizen_v3' => array(
            'label'   => 'Opsi 2: Fokus Layanan (Citizen-First)',
            'desc'    => 'Mendahulukan Pintasan Layanan & Pengumuman Mendesak/Ghaib sejajar Jadwal Sidang di atas lipatan, lalu Berita Adaptif, Tab Artikel Edukasi & Kanal Pusat.',
            'badge'   => 'LAYANAN CEPAT',
            'blocks'  => array(
                array('id' => 'blk_hero', 'type' => 'hero_slider', 'title' => 'Slider Utama / Hero', 'x' => 1, 'y' => 1, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_services', 'type' => 'services', 'title' => 'Pintasan Layanan Utama Masyarakat', 'x' => 1, 'y' => 2, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_ann', 'type' => 'announcements', 'title' => 'Pengumuman & Panggilan Ghaib', 'x' => 1, 'y' => 3, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 5)),
                array('id' => 'blk_schedule', 'type' => 'schedule', 'title' => 'Jadwal Sidang', 'x' => 6, 'y' => 3, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('height' => 440)),
                array('id' => 'blk_kpi', 'type' => 'kpi_bar', 'title' => 'Ringkasan Kinerja Pelayanan', 'x' => 1, 'y' => 4, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_news', 'type' => 'news', 'title' => 'Berita Pelayanan & Kegiatan', 'x' => 1, 'y' => 5, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('count' => 3, 'card_size' => 'auto', 'news_layout' => 'grid')),
                array('id' => 'blk_central', 'type' => 'central_feeds', 'title' => 'Kanal Resmi MA RI / Badilag / PTA', 'x' => 8, 'y' => 5, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 4, 'central_style' => 'tabs')),
                array('id' => 'blk_articles', 'type' => 'articles', 'title' => 'Panduan Berperkara & Artikel Edukasi', 'x' => 1, 'y' => 6, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 6, 'article_layout' => 'tabs', 'fallback_berita' => '0', 'article_cat' => 'artikel,edukasi,opini,tulisan-hukum')),
                array('id' => 'blk_survey', 'type' => 'survey', 'title' => 'Indeks Kepuasan & Integritas Pelayanan', 'x' => 1, 'y' => 7, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_directory', 'type' => 'directory', 'title' => 'Direktori Dokumen Publik', 'x' => 6, 'y' => 7, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_zi', 'type' => 'zi', 'title' => 'Zona Integritas (6 Area)', 'x' => 1, 'y' => 8, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
            ),
        ),
        'magazine_v3' => array(
            'label'   => 'Opsi 3: Majalah Peradilan (Klasik-Wibawa)',
            'desc'    => 'Tampilan editorial institusional lengkap: Hero + Strip KPI + Jadwal/Statistik + Berita Satker & Pengumuman + Tab Artikel Hukum + Kanal Pusat 3 Kolom.',
            'badge'   => 'WIBAWA LENGKAP',
            'blocks'  => array(
                array('id' => 'blk_hero', 'type' => 'hero_slider', 'title' => 'Slider Utama / Hero', 'x' => 1, 'y' => 1, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_kpi', 'type' => 'kpi_bar', 'title' => 'Ringkasan Kinerja Pelayanan', 'x' => 1, 'y' => 2, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_services', 'type' => 'services', 'title' => 'Pintasan Layanan Utama', 'x' => 1, 'y' => 3, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_schedule', 'type' => 'schedule', 'title' => 'Jadwal Sidang', 'x' => 1, 'y' => 4, 'w' => 7, 'h' => 1, 'enabled' => true, 'config' => array('height' => 480)),
                array('id' => 'blk_stats', 'type' => 'stats', 'title' => 'Statistik Perkara', 'x' => 8, 'y' => 4, 'w' => 5, 'h' => 1, 'enabled' => true, 'config' => array()),
                array('id' => 'blk_news', 'type' => 'news', 'title' => 'Berita Pelayanan & Inovasi Satker', 'x' => 1, 'y' => 5, 'w' => 8, 'h' => 1, 'enabled' => true, 'config' => array('count' => 3, 'card_size' => 'auto', 'news_layout' => 'grid')),
                array('id' => 'blk_ann', 'type' => 'announcements', 'title' => 'Pengumuman & Panggilan Ghaib', 'x' => 9, 'y' => 5, 'w' => 4, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 5)),
                array('id' => 'blk_articles', 'type' => 'articles', 'title' => 'Pojok Edukasi & Artikel Hukum', 'x' => 1, 'y' => 6, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('count' => 6, 'article_layout' => 'tabs', 'fallback_berita' => '0', 'article_cat' => 'artikel,edukasi,opini,tulisan-hukum')),
                array('id' => 'blk_central', 'type' => 'central_feeds', 'title' => 'Kanal Peradilan Pusat (MA / Badilag / PTA)', 'x' => 1, 'y' => 7, 'w' => 12, 'h' => 1, 'enabled' => true, 'config' => array('limit' => 3, 'central_style' => 'tri_column')),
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

/**
 * Sanitasi URL tujuan tombol CTA pada slide Hero (mendukung URL HTTPS/HTTP serta path internal /slug/).
 */
function pa_sinova_sanitize_hero_slide_link(string $rawUrl): string {
    $u = trim(str_replace(array("\r", "\n", "\0"), '', $rawUrl));
    if ($u === '') {
        return '';
    }
    if (preg_match('/^(?:\/\/|javascript:|data:|vbscript:)/i', $u)) {
        return '';
    }
    if (strpos($u, '/') === 0) {
        $cleanPath = preg_replace('/[^a-zA-Z0-9\/_\-.?=&%#+]/', '', $u);
        return (is_string($cleanPath) && strpos($cleanPath, '/') === 0 && strpos($cleanPath, '//') !== 0) ? $cleanPath : '';
    }
    return esc_url_raw($u, array('http', 'https'));
}

/**
 * Susunan 3 slide bawaan Hero Slider Editorial (Canopus) agar langsung tampil dan dapat diedit per slide.
 */
function pa_sinova_default_editorial_slides(array $cfg = array()): array {
    if (empty($cfg) && function_exists('pa_sinova_get_settings')) {
        $cfg = pa_sinova_get_settings();
    }
    $satker    = trim((string) ($cfg['satker_name'] ?? '')) ?: (function_exists('get_bloginfo') ? ((string) get_bloginfo('name') ?: 'Pengadilan Agama') : 'Pengadilan Agama');
    $heroTitle = trim((string) ($cfg['home_hero_title'] ?? '')) ?: 'Pelayanan Peradilan Cepat, Transparan & Akuntabel';
    $heroLead  = trim((string) ($cfg['home_hero_lead'] ?? '')) ?: 'Akses informasi jadwal persidangan, pendaftaran perkara secara elektronik (e-Court), dan keterbukaan informasi publik dalam satu portal.';
    $u = static function (string $slug): string {
        return function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url($slug) : home_url('/' . $slug . '/');
    };
    return array(
        array(
            'image_url' => '',
            'kicker'    => 'WEBSITE RESMI ' . strtoupper($satker),
            'title'     => $heroTitle,
            'subtitle'  => $heroLead,
            'cta_label' => 'Cek Jadwal Sidang',
            'link_url'  => $u('agenda-jadwal-persidangan'),
        ),
        array(
            'image_url' => '',
            'kicker'    => 'LAYANAN PERKARA ELEKTRONIK',
            'title'     => 'Pendaftaran Perkara Mudah Melalui e-Court',
            'subtitle'  => 'Daftarkan perkara, bayar panjar secara virtual, dan ikuti persidangan secara elektronik tanpa harus antre di pengadilan.',
            'cta_label' => 'Layanan e-Court',
            'link_url'  => $u('e-court'),
        ),
        array(
            'image_url' => '',
            'kicker'    => 'AKSES KEADILAN INKLUSIF',
            'title'     => 'Layanan Ramah Kelompok Rentan & Disabilitas',
            'subtitle'  => 'Kami menyediakan sarana prasarana aksesibel, pendampingan khusus, serta bantuan hukum cuma-cuma (Prodeo & Posbakum).',
            'cta_label' => 'Prodeo & Posbakum',
            'link_url'  => $u('biaya-prodeo'),
        ),
    );
}

function pa_sinova_sanitize_home_blocks($rawBlocks, bool $forRead = false, bool $allowUnfilteredHtml = true): array {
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
            $bCfg['height'] = in_array($type, array('iframe_embed', 'custom'), true)
                ? max(200, min(3000, (int) $rawCfg['height']))
                : max(260, min(900, (int) $rawCfg['height']));
        }
        if (in_array($type, array('iframe_embed', 'custom'), true) && !empty($rawCfg['height_mode']) && in_array((string) $rawCfg['height_mode'], array('auto', 'fixed'), true)) {
            $bCfg['height_mode'] = (string) $rawCfg['height_mode'];
        }
        if ($type === 'sipp_perkara') {
            $lim = (int) ($rawCfg['limit'] ?? ($rawCfg['count'] ?? 5));
            $bCfg['limit'] = max(3, min(25, $lim));
            if (isset($rawCfg['ticker_scroll'])) {
                $bCfg['ticker_scroll'] = ((string) $rawCfg['ticker_scroll'] === '0' || $rawCfg['ticker_scroll'] === false) ? '0' : '1';
            }
        } else {
            $maxCount = ($type === 'inovasi') ? 20 : (($type === 'kalender_kegiatan') ? 30 : 12);
            $minCount = ($type === 'inovasi' || $type === 'kalender_kegiatan') ? 2 : 1;
            if (isset($rawCfg['count'])) {
                $bCfg['count'] = max($minCount, min($maxCount, (int) $rawCfg['count']));
            }
            if (isset($rawCfg['limit'])) {
                $limMax        = ($type === 'kalender_kegiatan') ? 30 : 25;
                $bCfg['limit'] = max(2, min($limMax, (int) $rawCfg['limit']));
            }
            if ($type === 'inovasi' && !empty($rawCfg['count_custom'])) {
                $bCfg['count_custom'] = '1';
            }
            if ($type === 'kalender_kegiatan' && !empty($rawCfg['cal_layout']) && in_array((string) $rawCfg['cal_layout'], array('split', 'compact'), true)) {
                $bCfg['cal_layout'] = (string) $rawCfg['cal_layout'];
            }
        }
        if ($type === 'stats') {
            if (!empty($rawCfg['stats_style']) && in_array((string) $rawCfg['stats_style'], array('auto', 'compact', 'wide_chart'), true)) {
                $bCfg['stats_style'] = (string) $rawCfg['stats_style'];
            }
        }
        if ($type === 'schedule') {
            if (!empty($rawCfg['schedule_style']) && in_array((string) $rawCfg['schedule_style'], array('classic', 'clean_feed'), true)) {
                $bCfg['schedule_style'] = (string) $rawCfg['schedule_style'];
            }
            if (!empty($rawCfg['fit_mode']) && in_array((string) $rawCfg['fit_mode'], array('auto', '100', '75', '60'), true)) {
                $bCfg['fit_mode'] = (string) $rawCfg['fit_mode'];
            }
        }
        if ($type === 'announcements') {
            if (!empty($rawCfg['ann_default_tab']) && in_array((string) $rawCfg['ann_default_tab'], array('auto', 'satker', 'ghaib', 'ma', 'badilag', 'pta'), true)) {
                $bCfg['ann_default_tab'] = (string) $rawCfg['ann_default_tab'];
            }
            if (!empty($rawCfg['default_tab']) && in_array((string) $rawCfg['default_tab'], array('auto', 'satker', 'ghaib', 'ma', 'badilag', 'pta'), true)) {
                $bCfg['default_tab'] = (string) $rawCfg['default_tab'];
            }
            if (isset($rawCfg['tab_order']) && is_string($rawCfg['tab_order'])) {
                $allowedOrder = array('satker', 'ghaib', 'ma', 'badilag', 'pta');
                $parts        = array_values(array_intersect(array_map('sanitize_key', explode(',', (string) $rawCfg['tab_order'])), $allowedOrder));
                if (!empty($parts)) {
                    $bCfg['tab_order'] = implode(',', array_values(array_unique($parts)));
                }
            }
        } elseif (!empty($rawCfg['default_tab']) && in_array((string) $rawCfg['default_tab'], array('auto', 'agenda', 'sipp'), true)) {
            $bCfg['default_tab'] = (string) $rawCfg['default_tab'];
        }
        if (!empty($rawCfg['body'])) {
            $rawBody = pa_sinova_convert_https_iframes_to_shortcode((string) $rawCfg['body']);
            if ($allowUnfilteredHtml && (current_user_can('unfiltered_html') || ($forRead && !empty($rawCfg['raw_html'])))) {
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
                if ($rawUrl !== '' && !preg_match('/^(?:\/\/|javascript:|data:|vbscript:)/i', $rawUrl)) {
                    $safeU = (strpos($rawUrl, '/') === 0 || strpos($rawUrl, '#') === 0 || strpos($rawUrl, './') === 0)
                        ? sanitize_text_field(str_replace(array("\r", "\n", "\0"), '', $rawUrl))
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
        if (!empty($rawCfg['card_size']) && in_array((string) $rawCfg['card_size'], array('auto', 'compact', 'normal', 'large'), true)) {
            $bCfg['card_size'] = (string) $rawCfg['card_size'];
        }
        if (!empty($rawCfg['columns']) && in_array((string) $rawCfg['columns'], array('auto', '2', '3', '4'), true)) {
            $bCfg['columns'] = (string) $rawCfg['columns'];
        }
        if (isset($rawCfg['show_excerpt'])) {
            $bCfg['show_excerpt'] = ((string) $rawCfg['show_excerpt'] === '0' || $rawCfg['show_excerpt'] === false) ? '0' : '1';
        }
        if (isset($rawCfg['show_date'])) {
            $bCfg['show_date'] = ((string) $rawCfg['show_date'] === '0' || $rawCfg['show_date'] === false) ? '0' : '1';
        }
        if (!empty($rawCfg['news_layout']) && in_array((string) $rawCfg['news_layout'], array('grid', 'bento', 'magazine', 'list'), true)) {
            $bCfg['news_layout'] = (string) $rawCfg['news_layout'];
        }
        if (isset($rawCfg['category_slug']) && is_string($rawCfg['category_slug'])) {
            $bCfg['category_slug'] = sanitize_text_field((string) $rawCfg['category_slug']);
        }
        if (isset($rawCfg['exclude_cat']) && is_string($rawCfg['exclude_cat'])) {
            $bCfg['exclude_cat'] = sanitize_text_field((string) $rawCfg['exclude_cat']);
        }
        if (isset($rawCfg['show_badge'])) {
            $bCfg['show_badge'] = ((string) $rawCfg['show_badge'] === '0' || $rawCfg['show_badge'] === false) ? '0' : '1';
        }
        if (isset($rawCfg['show_more'])) {
            $bCfg['show_more'] = ((string) $rawCfg['show_more'] === '0' || $rawCfg['show_more'] === false) ? '0' : '1';
        }
        if (!empty($rawCfg['orderby']) && in_array((string) $rawCfg['orderby'], array('date', 'modified', 'rand'), true)) {
            $bCfg['orderby'] = (string) $rawCfg['orderby'];
        }
        if (isset($rawCfg['show_tabs'])) {
            $stRaw = sanitize_key((string) $rawCfg['show_tabs']);
            $bCfg['show_tabs'] = in_array($stRaw, array('auto', '1', '0'), true) ? $stRaw : 'auto';
        }
        $validSvcStyles = array_keys(pa_sinova_services_style_catalog());
        if (!empty($rawCfg['services_style']) && in_array((string) $rawCfg['services_style'], $validSvcStyles, true)) {
            $bCfg['services_style'] = (string) $rawCfg['services_style'];
        }
        if (!empty($rawCfg['central_style']) && in_array((string) $rawCfg['central_style'], array('tabs', 'tri_column'), true)) {
            $bCfg['central_style'] = (string) $rawCfg['central_style'];
        }
        if (!empty($rawCfg['article_layout']) && in_array((string) $rawCfg['article_layout'], array('tabs', 'grid', 'editorial', 'guide', 'list'), true)) {
            $bCfg['article_layout'] = (string) $rawCfg['article_layout'];
        }
        if (isset($rawCfg['fallback_berita'])) {
            $bCfg['fallback_berita'] = ((string) $rawCfg['fallback_berita'] === '1' || $rawCfg['fallback_berita'] === true) ? '1' : '0';
        }
        if (isset($rawCfg['article_cat']) && is_string($rawCfg['article_cat'])) {
            $bCfg['article_cat'] = sanitize_text_field((string) $rawCfg['article_cat']);
        }
        if (!empty($rawCfg['cf_source']) && in_array((string) $rawCfg['cf_source'], array('pimpinan', 'pegawai', 'all'), true)) {
            $bCfg['cf_source'] = (string) $rawCfg['cf_source'];
        }
        if (isset($rawCfg['cf_compact'])) {
            $cfC = sanitize_key((string) $rawCfg['cf_compact']);
            $bCfg['cf_compact'] = in_array($cfC, array('auto', '1', '0'), true) ? $cfC : 'auto';
        }
        if (isset($rawCfg['cf_title']) && is_string($rawCfg['cf_title'])) {
            $cfT = sanitize_text_field((string) $rawCfg['cf_title']);
            if ($cfT !== '') {
                $bCfg['cf_title'] = $cfT;
            }
        }
        if (isset($rawCfg['cf_subtitle']) && is_string($rawCfg['cf_subtitle'])) {
            $cfS = sanitize_text_field((string) $rawCfg['cf_subtitle']);
            if ($cfS !== '') {
                $bCfg['cf_subtitle'] = $cfS;
            }
        }
        if (isset($rawCfg['welcome_kicker']) && is_string($rawCfg['welcome_kicker'])) {
            $wcK = sanitize_text_field((string) $rawCfg['welcome_kicker']);
            if ($wcK !== '') {
                $bCfg['welcome_kicker'] = $wcK;
            }
        }
        if (isset($rawCfg['yt_source']) && is_string($rawCfg['yt_source'])) {
            $bCfg['yt_source'] = sanitize_text_field((string) $rawCfg['yt_source']);
        }
        if (isset($rawCfg['yt_limit'])) {
            $bCfg['yt_limit'] = max(3, min(10, (int) $rawCfg['yt_limit']));
        }
        if (isset($rawCfg['yt_manual']) && is_string($rawCfg['yt_manual'])) {
            $bCfg['yt_manual'] = sanitize_textarea_field((string) $rawCfg['yt_manual']);
        }
        if (!empty($rawCfg['aco_url'])) {
            $aChk = pa_sinova_sanitize_https_embed_url((string) $rawCfg['aco_url']);
            if ($aChk['valid'] && $aChk['url'] !== '') {
                $bCfg['aco_url'] = $aChk['url'];
            }
        }
        if (!empty($rawCfg['poster_url'])) {
            $pstU = esc_url_raw((string) $rawCfg['poster_url'], array('http', 'https'));
            if ($pstU !== '') {
                $bCfg['poster_url'] = $pstU;
            }
        }
        if (isset($rawCfg['show_open_btn'])) {
            $bCfg['show_open_btn'] = ((string) $rawCfg['show_open_btn'] === '0' || $rawCfg['show_open_btn'] === false) ? '0' : '1';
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
                $sImg  = esc_url_raw(trim((string) ($sl['image_url'] ?? '')), array('http', 'https'));
                $sKick = sanitize_text_field((string) ($sl['kicker'] ?? ''));
                $sTitl = sanitize_text_field((string) ($sl['title'] ?? ''));
                $sSub  = sanitize_text_field((string) ($sl['subtitle'] ?? ''));
                $sCta  = sanitize_text_field((string) ($sl['cta_label'] ?? ''));
                $sLink = pa_sinova_sanitize_hero_slide_link((string) ($sl['link_url'] ?? ''));
                if ($sImg === '' && $sKick === '' && $sTitl === '' && $sSub === '') {
                    continue;
                }
                $cleanSlides[] = array(
                    'image_url' => $sImg,
                    'kicker'    => $sKick,
                    'title'     => $sTitl,
                    'subtitle'  => $sSub,
                    'cta_label' => $sCta,
                    'link_url'  => $sLink,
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
        return pa_sinova_sanitize_home_blocks($saved, true);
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
 * Diagnostik kesiapan halaman depan & halaman dalam Elementor / builder pihak ketiga saat migrasi.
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

    $elInnerCount = 0;
    $elInnerPages = array();
    global $wpdb;
    if (isset($wpdb) && is_object($wpdb) && !empty($wpdb->posts) && !empty($wpdb->postmeta) && method_exists($wpdb, 'prepare')) {
        $excludeId = ($frontPost instanceof WP_Post) ? (int) $frontPost->ID : 0;
        $sqlCnt    = $wpdb->prepare(
            "SELECT COUNT(DISTINCT p.ID) FROM `{$wpdb->posts}` p INNER JOIN `{$wpdb->postmeta}` pm ON pm.post_id = p.ID WHERE p.post_type = 'page' AND p.post_status = 'publish' AND p.ID <> %d AND pm.meta_key = '_elementor_edit_mode' AND pm.meta_value = 'builder'",
            $excludeId
        );
        $elInnerCount = (int) $wpdb->get_var($sqlCnt);
        if ($elInnerCount > 0) {
            $sqlRows = $wpdb->prepare(
                "SELECT DISTINCT p.ID, p.post_title FROM `{$wpdb->posts}` p INNER JOIN `{$wpdb->postmeta}` pm ON pm.post_id = p.ID WHERE p.post_type = 'page' AND p.post_status = 'publish' AND p.ID <> %d AND pm.meta_key = '_elementor_edit_mode' AND pm.meta_value = 'builder' ORDER BY p.post_title ASC LIMIT 10",
                $excludeId
            );
            $rows = $wpdb->get_results($sqlRows);
            if (is_array($rows)) {
                foreach ($rows as $row) {
                    $rid = (int) ($row->ID ?? 0);
                    if ($rid > 0) {
                        $elInnerPages[] = array(
                            'id'       => $rid,
                            'title'    => (string) ($row->post_title ?? ('Laman #' . $rid)),
                            'edit_url' => admin_url('post.php?post=' . $rid . '&action=edit'),
                        );
                    }
                }
            }
        }
    }

    $berandaBackup   = get_option('pa_sinova_beranda_backup_v1', array());
    $hasBerandaBak   = is_array($berandaBackup) && !empty($berandaBackup['post_id']) && array_key_exists('post_content', $berandaBackup);
    if (!$hasBerandaBak && $frontPost instanceof WP_Post) {
        $metaBak = get_post_meta($frontPost->ID, '_pa_sinova_beranda_backup', true);
        $hasBerandaBak = is_array($metaBak) && array_key_exists('post_content', $metaBak);
    }

    $pageTpl   = ($frontPost instanceof WP_Post) ? (string) get_post_meta($frontPost->ID, '_wp_page_template', true) : '';
    $canvasTpl = in_array($pageTpl, array('elementor_canvas', 'elementor_header_footer'), true);
    $cfg       = pa_sinova_get_settings();
    $adoption  = !empty($cfg['preserve_existing_design']) && (string) $cfg['preserve_existing_design'] === '1';
    $hasSc     = $hasScInPost || $hasScInEl;
    $isActive  = ($showOnFront === 'page' && $frontPost instanceof WP_Post && $hasSc && !$elOverride && $otherBuilder === '');

    return array(
        'is_active'             => $isActive,
        'show_on_front'         => $showOnFront,
        'front_id'              => ($frontPost instanceof WP_Post) ? (int) $frontPost->ID : 0,
        'front_title'           => ($frontPost instanceof WP_Post) ? (string) $frontPost->post_title : '',
        'front_edit_url'        => ($frontPost instanceof WP_Post) ? admin_url('post.php?post=' . (int) $frontPost->ID . '&action=edit') : '',
        'has_shortcode'         => $hasSc,
        'elementor_override'    => $elOverride,
        'other_builder'         => $otherBuilder,
        'canvas_template'       => $canvasTpl,
        'adoption_mode'         => $adoption,
        'elementor_inner_count' => $elInnerCount,
        'elementor_inner_pages' => $elInnerPages,
        'has_beranda_backup'    => $hasBerandaBak,
        'is_block_theme'        => function_exists('wp_is_block_theme') && wp_is_block_theme(),
    );
}

/**
 * Diagnostik plugin pihak ketiga / page builder aktif untuk panduan CSP & transisi migrasi tanpa mematahkan plugin lama.
 */
function pa_sinova_third_party_migration_diagnostics(?array $activePluginsOverride = null): array {
    $plugins = $activePluginsOverride !== null ? $activePluginsOverride : get_option('active_plugins', array());
    if (!is_array($plugins)) {
        $plugins = array();
    }
    $thirdParty = array();
    $builders   = array();
    $sensitive  = array();
    foreach ($plugins as $pFile) {
        $pStr = trim((string) $pFile);
        if ($pStr === '' || strpos($pStr, 'pa-sinova-starter/') === 0 || $pStr === 'pa-sinova-starter.php') {
            continue;
        }
        $thirdParty[] = $pStr;
        if (preg_match('/(?:elementor|divi-builder|js_composer|beaver-builder|bricks)/i', $pStr)) {
            $builders[] = $pStr;
        }
        if (preg_match('/(?:ml-slider|gtranslate|wp-popups|tabs-responsive|revslider|tidio|fg-joomla|contact-form-7|wpforms|popup-maker)/i', $pStr)) {
            $sensitive[] = $pStr;
        }
    }
    if ((defined('ELEMENTOR_VERSION') || class_exists('\Elementor\Plugin')) && !in_array('elementor/elementor.php', $builders, true)) {
        $builders[] = 'elementor/elementor.php';
    }
    if (defined('ET_BUILDER_VERSION') && empty($builders)) {
        $builders[] = 'divi-builder';
    }
    if (defined('WPB_VC_VERSION') && empty($builders)) {
        $builders[] = 'js_composer';
    }
    if (class_exists('FLBuilder') && empty($builders)) {
        $builders[] = 'beaver-builder';
    }

    $cfg          = pa_sinova_get_settings();
    $cfgCsp       = strtolower((string) ($cfg['csp_mode'] ?? 'strict'));
    $effCsp       = pa_starter_effective_csp_mode();
    $totalThird   = count($thirdParty);
    $recommendCmp = (!empty($builders) || !empty($sensitive) || $totalThird >= 3);

    return array(
        'total_third_party'    => $totalThird,
        'plugins'              => $thirdParty,
        'builders'             => array_values(array_unique($builders)),
        'sensitive_plugins'    => array_values(array_unique($sensitive)),
        'has_builders'         => !empty($builders),
        'configured_csp_mode'  => $cfgCsp,
        'effective_csp_mode'   => $effCsp,
        'recommend_csp_compat' => $recommendCmp,
    );
}

/**
 * Aktifkan atau migrasi 1-klik halaman Beranda ke mode Dinamis [pa_sinova_beranda] dengan mencadangkan isi, template, & meta halaman depan sebelumnya.
 */
function pa_sinova_activate_dynamic_beranda(): array {
    $seeded = get_option('pa_sinova_seeded_pages', array());
    if (!is_array($seeded)) {
        $seeded = array();
    }
    $prevShowOnFront = (string) get_option('show_on_front', 'posts');
    $prevPageOnFront = (int) get_option('page_on_front', 0);
    $content         = "<!-- wp:shortcode -->\n[pa_sinova_beranda]\n<!-- /wp:shortcode -->";
    $frontId         = $prevPageOnFront;
    if ($frontId <= 0 || get_post_status($frontId) !== 'publish') {
        $frontId = !empty($seeded['static:beranda']) ? (int) $seeded['static:beranda'] : 0;
    }
    if ($frontId <= 0 || get_post_status($frontId) !== 'publish') {
        $byPath = get_page_by_path('beranda');
        if ($byPath instanceof WP_Post && $byPath->post_status === 'publish') {
            $frontId = (int) $byPath->ID;
        }
    }

    $backupSaved  = false;
    $hadElementor = false;
    if ($frontId > 0 && get_post_status($frontId) === 'publish') {
        $existingFront = get_post($frontId);
        $oldContent    = ($existingFront instanceof WP_Post) ? (string) $existingFront->post_content : '';
        $hadElementor  = ((string) get_post_meta($frontId, '_elementor_edit_mode', true) === 'builder');
        if ($existingFront instanceof WP_Post && strpos($oldContent, '[pa_sinova_beranda') === false) {
            $backupPayload = array(
                'saved_at'            => pa_sinova_format_now_local('d/m/Y H:i'),
                'post_id'             => $frontId,
                'post_title'          => (string) $existingFront->post_title,
                'post_content'        => $oldContent,
                'page_template'       => (string) get_post_meta($frontId, '_wp_page_template', true),
                'elementor_edit_mode' => (string) get_post_meta($frontId, '_elementor_edit_mode', true),
                'et_pb_use_builder'   => (string) get_post_meta($frontId, '_et_pb_use_builder', true),
                'fl_builder_enabled'  => get_post_meta($frontId, '_fl_builder_enabled', true),
                'show_on_front'       => $prevShowOnFront,
                'page_on_front'       => $prevPageOnFront,
            );
            update_post_meta($frontId, '_pa_sinova_beranda_backup', $backupPayload);
            update_option('pa_sinova_beranda_backup_v1', $backupPayload, false);
            $backupSaved = true;
        }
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

    if ($frontId > 0) {
        if (!$hadElementor) {
            $hadElementor = ((string) get_post_meta($frontId, '_elementor_edit_mode', true) === 'builder');
        }
        // Lepas mode Elementor / page builder pada halaman Beranda agar [pa_sinova_beranda] tidak tertimpa,
        // sambil mempertahankan _elementor_data & backup penuh _pa_sinova_beranda_backup jika ingin dikembalikan.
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
        if (function_exists('clean_post_cache')) {
            clean_post_cache($frontId);
        }
    }
    pa_sinova_purge_html_cache_files();

    return array(
        'ok'                => $frontId > 0,
        'post_id'           => $frontId,
        'mode'              => $mode,
        'elementor_cleared' => $hadElementor,
        'backup_saved'      => $backupSaved,
    );
}

/**
 * Pulihkan isi, template, & pengaturan halaman Beranda lama dari cadangan sebelum aktivasi Beranda Dinamis.
 */
function pa_sinova_restore_previous_beranda(): array {
    $bak = get_option('pa_sinova_beranda_backup_v1', array());
    if (!is_array($bak) || empty($bak['post_id'])) {
        $frontId = (int) get_option('page_on_front', 0);
        if ($frontId > 0) {
            $metaBak = get_post_meta($frontId, '_pa_sinova_beranda_backup', true);
            if (is_array($metaBak) && !empty($metaBak['post_id'])) {
                $bak = $metaBak;
            }
        }
    }
    if (!is_array($bak) || empty($bak['post_id']) || !array_key_exists('post_content', $bak)) {
        return array('ok' => false, 'message' => 'Gagal: Cadangan halaman Beranda lama tidak ditemukan.');
    }

    $pid = (int) $bak['post_id'];
    if ($pid <= 0 || get_post_status($pid) === false) {
        return array('ok' => false, 'message' => 'Gagal: Halaman Beranda lama (#' . $pid . ') sudah dihapus permanen.');
    }

    wp_update_post(array(
        'ID'           => $pid,
        'post_content' => (string) $bak['post_content'],
    ));

    $oldTpl = (string) ($bak['page_template'] ?? '');
    if ($oldTpl !== '') {
        update_post_meta($pid, '_wp_page_template', $oldTpl);
    } else {
        delete_post_meta($pid, '_wp_page_template');
    }

    $oldElMode = (string) ($bak['elementor_edit_mode'] ?? '');
    if ($oldElMode !== '') {
        update_post_meta($pid, '_elementor_edit_mode', $oldElMode);
    } else {
        delete_post_meta($pid, '_elementor_edit_mode');
    }

    $oldDivi = (string) ($bak['et_pb_use_builder'] ?? '');
    if ($oldDivi !== '') {
        update_post_meta($pid, '_et_pb_use_builder', $oldDivi);
    }
    if (!empty($bak['fl_builder_enabled'])) {
        update_post_meta($pid, '_fl_builder_enabled', $bak['fl_builder_enabled']);
    }

    if (!empty($bak['show_on_front'])) {
        update_option('show_on_front', (string) $bak['show_on_front']);
    }
    if (array_key_exists('page_on_front', $bak)) {
        update_option('page_on_front', max(0, (int) $bak['page_on_front']));
    }
    if (function_exists('clean_post_cache')) {
        clean_post_cache($pid);
    }
    pa_sinova_purge_html_cache_files();

    return array(
        'ok'      => true,
        'post_id' => $pid,
        'message' => sprintf('Konten & konfigurasi halaman Beranda lama ("%s", #%d) berhasil dipulihkan dari cadangan.', (string) ($bak['post_title'] ?: 'Beranda'), $pid),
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
 * Ekstrak HTML & tautan secara rekursif dari struktur JSON _elementor_data (editor, button, icon_list, image_box, cta, tabs/accordion, repeater).
 */
function pa_sinova_extract_elementor_links_html(array $elDecoded): string {
    $elHtml      = '';
    $richFields  = array('editor', 'tab_content', 'description', 'description_text', 'content', 'html', 'alert_description', 'text_editor', 'caption');
    $linkKeys    = array('link', 'url', 'button_link', 'title_link', 'cta_link', 'item_link', 'banner_link');
    $directUrlK  = array('pdf_url', 'document_url', 'file_url', 'embed_url');

    $pickLabel = static function (array $arr, array $parentSettings = array()): string {
        foreach (array('text', 'button_text', 'title', 'title_text', 'tab_title', 'heading', 'label', 'caption', 'ribbon_title') as $k) {
            if (!empty($arr[$k]) && is_string($arr[$k])) {
                $lbl = trim(wp_strip_all_tags($arr[$k]));
                if ($lbl !== '') {
                    return $lbl;
                }
            }
        }
        foreach (array('title_text', 'title', 'heading', 'text') as $pk) {
            if (!empty($parentSettings[$pk]) && is_string($parentSettings[$pk])) {
                $lbl = trim(wp_strip_all_tags($parentSettings[$pk]));
                if ($lbl !== '') {
                    return $lbl;
                }
            }
        }
        return 'Dokumen';
    };

    $extractFromSettings = static function (array $s, array $parent = array()) use (&$extractFromSettings, &$elHtml, $richFields, $linkKeys, $directUrlK, $pickLabel) {
        foreach ($richFields as $rf) {
            if (!empty($s[$rf]) && is_string($s[$rf])) {
                $elHtml .= "\n" . $s[$rf];
            }
        }
        foreach ($linkKeys as $lk) {
            if (!empty($s[$lk]) && is_array($s[$lk]) && !empty($s[$lk]['url']) && is_string($s[$lk]['url'])) {
                $elHtml .= "\n<a href=\"" . esc_attr((string) $s[$lk]['url']) . '">' . esc_html($pickLabel($s, $parent)) . '</a>';
            } elseif (!empty($s[$lk]) && is_string($s[$lk]) && preg_match('#^(?:https?://|/)#i', trim($s[$lk]))) {
                $elHtml .= "\n<a href=\"" . esc_attr(trim($s[$lk])) . '">' . esc_html($pickLabel($s, $parent)) . '</a>';
            }
        }
        foreach ($directUrlK as $dk) {
            if (!empty($s[$dk]) && is_string($s[$dk])) {
                $elHtml .= "\n<a href=\"" . esc_attr(trim($s[$dk])) . '">' . esc_html($pickLabel($s, $parent)) . '</a>';
            }
        }
        foreach (array('tabs', 'icon_list', 'slides', 'items', 'list_items', 'cards', 'buttons', 'features_list') as $repKey) {
            if (!empty($s[$repKey]) && is_array($s[$repKey])) {
                foreach ($s[$repKey] as $repItem) {
                    if (is_array($repItem)) {
                        $extractFromSettings($repItem, $s);
                    }
                }
            }
        }
    };

    $walkEl = static function ($node) use (&$walkEl, $extractFromSettings) {
        if (!is_array($node)) {
            return;
        }
        if (isset($node['settings']) && is_array($node['settings'])) {
            $extractFromSettings($node['settings']);
        }
        foreach ($node as $key => $v) {
            if ($key === 'settings') {
                continue;
            }
            if (is_array($v)) {
                $walkEl($v);
            }
        }
    };
    $walkEl($elDecoded);
    return $elHtml;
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
    // Buang span tersembunyi (indikasi spam SEO font-size:0 / display:none) sebelum memindai tautan
    $content = (string) preg_replace(
        '/<span\b[^>]*style\s*=\s*(["\'])[^"\']*(?:font-size\s*:\s*0(?:px|pt|em|rem)?\b|display\s*:\s*none)[^"\']*\1[^>]*>.*?<\/span>/is',
        '',
        $content
    );
    // Turut pindai tautan dari meta _elementor_data (editor, tombol, icon_list, image_box, cta, accordion/tabs Elementor)
    $elRaw = get_post_meta($postId, '_elementor_data', true);
    if (is_string($elRaw) && $elRaw !== '' && (strpos($elRaw, 'http') !== false || strpos($elRaw, 'href') !== false || strpos($elRaw, '/') !== false)) {
        $elDecoded = json_decode($elRaw, true);
        if (is_array($elDecoded)) {
            $elHtml = pa_sinova_extract_elementor_links_html($elDecoded);
            if ($elHtml !== '') {
                $content .= "\n" . $elHtml;
            }
        }
    }
    // Konversi shortcode tombol lama ([maxbutton], [su_button], [button], [vc_btn], [et_pb_button]) menjadi tag <a>
    $parseScAttr = static function (string $attrStr, array $keys): string {
        foreach ($keys as $k) {
            if (preg_match('/\b' . preg_quote($k, '/') . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s\]]+))/i', $attrStr, $am)) {
                $val = (string) ($am[1] !== '' ? $am[1] : (($am[2] ?? '') !== '' ? $am[2] : ($am[3] ?? '')));
                if (trim($val) !== '') {
                    return trim($val);
                }
            }
        }
        return '';
    };
    $content = (string) preg_replace_callback(
        '/\[(su_button|button)\b([^\]]*)\](.*?)\[\/\1\]/is',
        static function (array $m) use ($parseScAttr): string {
            $url = $parseScAttr((string) $m[2], array('url', 'link', 'href', 'button_url'));
            if ($url === '') {
                return (string) $m[0];
            }
            $lbl = trim(wp_strip_all_tags((string) $m[3]));
            if ($lbl === '') {
                $lbl = $parseScAttr((string) $m[2], array('text', 'title', 'label')) ?: 'Download';
            }
            return '<a href="' . esc_attr($url) . '">' . esc_html($lbl) . '</a>';
        },
        $content
    );
    $content = (string) preg_replace_callback(
        '/\[(maxbutton|vc_btn|et_pb_button)\b([^\]]*)\]/is',
        static function (array $m) use ($parseScAttr): string {
            $url = $parseScAttr((string) $m[2], array('url', 'link', 'href', 'button_url'));
            if ($url === '') {
                return (string) $m[0];
            }
            if (stripos($url, 'url:') !== false && preg_match('/url:([^|\s]+)/i', $url, $vm)) {
                $url = rawurldecode((string) $vm[1]);
            }
            $lbl = $parseScAttr((string) $m[2], array('text', 'title', 'button_text', 'label')) ?: 'Download';
            return '<a href="' . esc_attr($url) . '">' . esc_html($lbl) . '</a>';
        },
        $content
    );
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
        $postTitleScope = trim((string) ($post->post_title ?? ''));
        foreach (array($linkOwnText, $nearTail, $postTitleScope) as $scopeText) {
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
            'doc_url'      => pa_sinova_normalize_external_doc_url($cleanUrl),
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
        static function () {
            if (function_exists('pa_sinova_load_hub_admin')) {
                pa_sinova_load_hub_admin();
            }
            if (function_exists('pa_sinova_render_admin_page')) {
                pa_sinova_render_admin_page();
            } else {
                echo '<div class="wrap"><div class="notice notice-warning"><p><strong>SINOVA Hub:</strong> Sub-modul panel admin (<code>admin/pa-sinova-hub-admin.php</code>) belum termuat. Silakan muat ulang halaman agar pemulihan otomatis menyinkronkannya.</p></div></div>';
            }
        },
        'dashicons-awards',
        3
    );
});

/**
 * Menghasilkan matriks & SVG QR Code ISO/IEC 18004 (Version 3-L s.d. 10-L otomatis, <=271 byte) secara lokal.
 */
function pa_sinova_totp_qr_svg(string $payload): string {
    $bytes = array_values(unpack('C*', $payload));
    $len   = count($bytes);
    if ($len === 0 || $len > 271) {
        return '';
    }

    // [version => [size, ec_per_block, b1, d1, b2, d2, rem_bits, align_coords, max_bytes]]
    $specs = array(
        3  => array(29, 15, 1, 55,  0, 0,  7, array(6, 22),     53),
        4  => array(33, 20, 1, 80,  0, 0,  7, array(6, 26),     78),
        5  => array(37, 26, 1, 108, 0, 0,  7, array(6, 30),     106),
        6  => array(41, 18, 2, 68,  0, 0,  7, array(6, 34),     134),
        7  => array(45, 20, 2, 78,  0, 0,  0, array(6, 22, 38), 154),
        8  => array(49, 24, 2, 97,  0, 0,  0, array(6, 24, 42), 192),
        9  => array(53, 30, 2, 116, 0, 0,  0, array(6, 26, 46), 230),
        10 => array(57, 18, 2, 68,  2, 69, 0, array(6, 28, 50), 271),
    );
    $ver = 0;
    foreach ($specs as $vNum => $sp) {
        if ($len <= $sp[8]) {
            $ver = $vNum;
            break;
        }
    }
    if ($ver === 0) {
        return '';
    }
    list($size, $ecLen, $b1, $d1, $b2, $d2, $remBits, $alignCoords) = $specs[$ver];
    $totalDataCw = ($b1 * $d1) + ($b2 * $d2);
    $cntBits     = ($ver <= 9) ? 8 : 16;

    // 1. Bitstream: Mode 0100 (Byte), count (8-bit V3-V9 / 16-bit V10), data, terminator, padding 0xEC/0x11
    $bits = array(0, 1, 0, 0);
    for ($i = $cntBits - 1; $i >= 0; $i--) {
        $bits[] = ($len >> $i) & 1;
    }
    foreach ($bytes as $b) {
        for ($i = 7; $i >= 0; $i--) {
            $bits[] = ($b >> $i) & 1;
        }
    }
    $maxBits = $totalDataCw * 8;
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
    for ($i = 0; $i < $totalDataCw; $i++) {
        $v = 0;
        for ($j = 0; $j < 8; $j++) {
            $v = ($v << 1) | $bits[$i * 8 + $j];
        }
        $dataCw[] = $v;
    }

    // 2. GF(256) poly 0x11D Reed-Solomon multi-block encoding & interleaving
    $exp = array_fill(0, 512, 0);
    $log = array_fill(0, 256, 0);
    $x   = 1;
    for ($i = 0; $i < 255; $i++) {
        $exp[$i]       = $x;
        $exp[$i + 255] = $x;
        $log[$x]       = $i;
        $x <<= 1;
        if ($x & 0x100) {
            $x ^= 0x11D;
        }
    }
    $gfMul = static function (int $a, int $b) use ($exp, $log): int {
        return ($a === 0 || $b === 0) ? 0 : $exp[$log[$a] + $log[$b]];
    };
    $gen = array(1);
    for ($i = 0; $i < $ecLen; $i++) {
        $next = array_fill(0, count($gen) + 1, 0);
        $a    = $exp[$i];
        foreach ($gen as $idx => $coef) {
            $next[$idx]     ^= $coef;
            $next[$idx + 1] ^= $gfMul($coef, $a);
        }
        $gen = $next;
    }

    $dataBlocks = array();
    $ecBlocks   = array();
    $offset     = 0;
    $blockLens  = array_merge(array_fill(0, $b1, $d1), $b2 > 0 ? array_fill(0, $b2, $d2) : array());
    foreach ($blockLens as $blen) {
        $blk = array_slice($dataCw, $offset, $blen);
        $offset += $blen;
        $dataBlocks[] = $blk;
        $msg = array_merge($blk, array_fill(0, $ecLen, 0));
        for ($i = 0; $i < $blen; $i++) {
            $coef = $msg[$i];
            if ($coef !== 0) {
                for ($j = 1; $j <= $ecLen; $j++) {
                    $msg[$i + $j] ^= $gfMul($gen[$j], $coef);
                }
            }
        }
        $ecBlocks[] = array_slice($msg, $blen);
    }

    $allCw    = array();
    $maxDataL = ($b2 > 0) ? max($d1, $d2) : $d1;
    for ($i = 0; $i < $maxDataL; $i++) {
        foreach ($dataBlocks as $blk) {
            if ($i < count($blk)) {
                $allCw[] = $blk[$i];
            }
        }
    }
    for ($i = 0; $i < $ecLen; $i++) {
        foreach ($ecBlocks as $eblk) {
            $allCw[] = $eblk[$i];
        }
    }

    $stream = array();
    foreach ($allCw as $cw) {
        for ($i = 7; $i >= 0; $i--) {
            $stream[] = ($cw >> $i) & 1;
        }
    }
    for ($i = 0; $i < $remBits; $i++) {
        $stream[] = 0;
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

    // Alignment patterns (Tabel E.1), skip 3 sudut finder
    $lastCoord = $alignCoords[count($alignCoords) - 1];
    foreach ($alignCoords as $ar) {
        foreach ($alignCoords as $ac) {
            if (($ar === 6 && $ac === 6) || ($ar === 6 && $ac === $lastCoord) || ($ar === $lastCoord && $ac === 6)) {
                continue;
            }
            for ($dr = -2; $dr <= 2; $dr++) {
                for ($dc = -2; $dc <= 2; $dc++) {
                    $setFunc($ar + $dr, $ac + $dc, max(abs($dr), abs($dc)) !== 1);
                }
            }
        }
    }

    // Timing patterns (jangan menimpa alignment pattern pada V7-V10)
    for ($i = 8; $i < $size - 8; $i++) {
        if (!$func[6][$i]) {
            $setFunc(6, $i, $i % 2 === 0);
        }
        if (!$func[$i][6]) {
            $setFunc($i, 6, $i % 2 === 0);
        }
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

    // Version Information BCH (18,6) generator 0x1F25 untuk Version 7-10
    if ($ver >= 7) {
        $vRem = $ver << 12;
        for ($bi = 5; $bi >= 0; $bi--) {
            if (($vRem >> ($bi + 12)) & 1) {
                $vRem ^= (0x1F25 << $bi);
            }
        }
        $vInfo = ($ver << 12) | $vRem;
        for ($bi = 0; $bi < 18; $bi++) {
            $vBit = (bool) (($vInfo >> $bi) & 1);
            $va   = intdiv($bi, 3);
            $vm   = $bi % 3;
            $setFunc($size - 11 + $vm, $va, $vBit);
            $setFunc($va, $size - 11 + $vm, $vBit);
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
        if ($i < 6) {
            $grid[$i][8] = $b;
        } elseif ($i === 6) {
            $grid[7][8] = $b;
        } elseif ($i === 7) {
            $grid[8][8] = $b;
        } elseif ($i === 8) {
            $grid[8][7] = $b;
        } else {
            $grid[8][14 - $i] = $b;
        }

        if ($i < 8) {
            $grid[8][$size - 1 - $i] = $b;
        } else {
            $grid[$size - 15 + $i][8] = $b;
        }
    }

    $paths = '';
    for ($r = 0; $r < $size; $r++) {
        for ($c = 0; $c < $size; $c++) {
            if (!empty($grid[$r][$c])) {
                $paths .= 'M' . ($c + 4) . ',' . ($r + 4) . 'h1v1h-1z';
            }
        }
    }
    $vb = $size + 8;
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $vb . ' ' . $vb . '" width="196" height="196" shape-rendering="crispEdges" role="img" aria-label="Kode QR Autentikator TOTP"><rect width="' . $vb . '" height="' . $vb . '" fill="#ffffff"/><path d="' . $paths . '" fill="#0f172a"/></svg>';
}

/**
 * Linear stream-aware scan for active PHP/script payloads in PDF bytes.
 * Prevents false positives from random 3-byte `<?=` sequences inside compressed binary streams.
 */
function pa_sinova_pdf_has_active_script(string $pdf): bool {
    $len       = strlen($pdf);
    $strictPat = '/(<\?php|<\?=|<script\b)/i';
    $dictPat   = '/\/(?:Filter|FlateDecode|DCTDecode|JPXDecode|JBIG2Decode|CCITTFaxDecode|LZWDecode|RunLengthDecode|ASCII85Decode|ASCIIHexDecode)\b|\/Subtype\s*\/(?:Image|Type1C|CIDFontType0C|OpenType)\b/i';
    $scanFrom  = 0;
    $searchPos = 0;

    while (($sPos = strpos($pdf, 'stream', $searchPos)) !== false) {
        if ($sPos > 0 && preg_match('/[A-Za-z0-9_\/]/', $pdf[$sPos - 1]) === 1) {
            $searchPos = $sPos + 6;
            continue;
        }
        $after = $sPos + 6;
        while ($after < $len && ($pdf[$after] === ' ' || $pdf[$after] === "\t")) {
            $after++;
        }
        if ($after < $len && $pdf[$after] === "\r") {
            $dataStart = ($after + 1 < $len && $pdf[$after + 1] === "\n") ? ($after + 2) : ($after + 1);
        } elseif ($after < $len && $pdf[$after] === "\n") {
            $dataStart = $after + 1;
        } else {
            $searchPos = $sPos + 6;
            continue;
        }

        $ePos = strpos($pdf, 'endstream', $dataStart);
        if ($ePos === false) {
            return preg_match($strictPat, substr($pdf, $scanFrom)) === 1;
        }

        if ($sPos > $scanFrom && preg_match($strictPat, substr($pdf, $scanFrom, $sPos - $scanFrom)) === 1) {
            return true;
        }

        $dictStart     = max($scanFrom, $sPos - 2048);
        $dictWin       = substr($pdf, $dictStart, $sPos - $dictStart);
        $hasBinaryDict = preg_match($dictPat, $dictWin) === 1;
        $streamBody    = substr($pdf, $dataStart, $ePos - $dataStart);
        $isBinary      = $hasBinaryDict || (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x80-\xFF]/', substr($streamBody, 0, 512)) === 1);

        if (!$isBinary) {
            if ($streamBody !== '' && preg_match($strictPat, $streamBody) === 1) {
                return true;
            }
        } else {
            if (stripos($streamBody, '<?php') !== false && preg_match('/<\?php(?:[\s(\/]|$)/i', $streamBody) === 1) {
                return true;
            }
            if (stripos($streamBody, '<script') !== false && preg_match('/<script(?:\s[^>\x00-\x08\x0B\x0C\x0E-\x1F]{0,200})?>/i', $streamBody) === 1) {
                return true;
            }
            if (strpos($streamBody, '<?=') !== false && preg_match('/<\?=[ \t\r\n]*[A-Za-z0-9_$\'"(\[][\x09\x0A\x0D\x20-\x7E]{0,250}\?>/', $streamBody) === 1) {
                return true;
            }
        }

        $scanFrom  = $ePos + 9;
        $searchPos = $scanFrom;
    }

    if ($scanFrom < $len && preg_match($strictPat, substr($pdf, $scanFrom)) === 1) {
        return true;
    }

    return false;
}

/**
 * Validate raw PDF bytes (size, BOM/whitespace normalization, header, MIME, stream-aware script scan).
 *
 * @return array{ok:bool,bytes:string,code:string,error:string}
 */
function pa_sinova_validate_pdf_bytes(string $raw): array {
    if ($raw === '') {
        return array(
            'ok'    => false,
            'bytes' => '',
            'code'  => 'empty',
            'error' => 'Gagal: Berkas PDF kosong atau gagal dibaca.',
        );
    }
    if (strlen($raw) > 10 * 1024 * 1024) {
        return array(
            'ok'    => false,
            'bytes' => '',
            'code'  => 'too_large',
            'error' => 'Gagal: Ukuran berkas PDF melebihi batas maksimal 10 MB.',
        );
    }

    $off    = 0;
    $rawLen = strlen($raw);
    while ($off < $rawLen) {
        if ($raw[$off] === ' ' || $raw[$off] === "\t" || $raw[$off] === "\r" || $raw[$off] === "\n") {
            $off++;
        } elseif ($off + 3 <= $rawLen && $raw[$off] === "\xEF" && $raw[$off + 1] === "\xBB" && $raw[$off + 2] === "\xBF") {
            $off += 3;
        } else {
            break;
        }
    }
    $clean = ($off > 0) ? substr($raw, $off) : $raw;

    if (substr($clean, 0, 5) !== '%PDF-' || preg_match('/\A%PDF-[12]\.\d/', $clean) !== 1) {
        return array(
            'ok'    => false,
            'bytes' => '',
            'code'  => 'bad_header',
            'error' => 'Gagal: Berkas unggahan bukan PDF asli (header %PDF- tidak valid).',
        );
    }

    if (class_exists('finfo')) {
        $fi           = new finfo(FILEINFO_MIME_TYPE);
        $mime         = strtolower((string) $fi->buffer($clean));
        $allowedMimes = array('application/pdf', 'application/x-pdf', 'application/acrobat', 'application/vnd.pdf', 'text/pdf');
        $mimeOk       = in_array($mime, $allowedMimes, true);
        if (!$mimeOk && $mime === 'application/octet-stream') {
            $mimeOk = (strpos($clean, '%%EOF') !== false || preg_match('/\b(?:endobj|xref|startxref)\b/', $clean) === 1);
        }
        if (!$mimeOk) {
            return array(
                'ok'    => false,
                'bytes' => '',
                'code'  => 'bad_mime',
                'error' => 'Gagal: Tipe MIME berkas (' . $mime . ') bukan PDF yang valid.',
            );
        }
    }

    if (pa_sinova_pdf_has_active_script($clean)) {
        return array(
            'ok'    => false,
            'bytes' => '',
            'code'  => 'unsafe_script',
            'error' => 'Gagal: Konten berkas PDF ditolak filter keamanan (terdeteksi pola skrip aktif).',
        );
    }

    return array(
        'ok'    => true,
        'bytes' => $clean,
        'code'  => 'ok',
        'error' => '',
    );
}

/** Validate raw PDF bytes (header, MIME, anti-script, <=10MB) and persist to sinova-docs storage. */
function pa_sinova_store_verified_pdf_bytes(string $raw, string $slug, int $year, string $per, string &$errNotice): ?array {
    $val = pa_sinova_validate_pdf_bytes($raw);
    if (empty($val['ok'])) {
        $errNotice = (string) ($val['error'] ?? 'Gagal: Berkas unggahan harus PDF asli dan aman, maksimal 10 MB.');
        return null;
    }

    $cleanBytes = (string) $val['bytes'];
    $safeSlug   = sanitize_key($slug) ?: 'dokumen';
    $destDir    = WP_CONTENT_DIR . "/uploads/sinova-docs/{$year}/{$safeSlug}";
    if (!is_dir($destDir) && !wp_mkdir_p($destDir)) {
        $errNotice = 'Gagal: Tidak dapat membuat direktori unggahan PDF di server.';
        return null;
    }
    $randHex = function_exists('random_bytes') ? bin2hex(random_bytes(4)) : substr(md5((string) mt_rand() . microtime(true)), 0, 8);
    $fname   = "{$safeSlug}-{$year}-" . strtolower(sanitize_key($per) ?: 'doc') . '-' . substr(hash('sha256', $cleanBytes), 0, 8) . '-' . $randHex . '.pdf';
    if (file_put_contents("{$destDir}/{$fname}", $cleanBytes, LOCK_EX) === false) {
        $errNotice = 'Gagal: Tidak dapat menyimpan berkas PDF ke direktori unggahan.';
        return null;
    }
    return array(
        'url'     => content_url("uploads/sinova-docs/{$year}/{$safeSlug}/{$fname}"),
        'file_kb' => (int) ceil(strlen($cleanBytes) / 1024),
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
        'kegiatan'   => 'Kalender Kegiatan Satker',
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
        $docUrl = pa_sinova_normalize_external_doc_url(esc_url_raw($rawDocUrl, array('http', 'https')));
        if ($rawDocUrl !== '' && (!preg_match('#^https?://#i', $rawDocUrl) || !wp_parse_url($docUrl, PHP_URL_HOST))) {
            return array('error' => 'Gagal: Tautan relaas harus berupa alamat web lengkap (contoh: https://drive.google.com/...) atau pilih PDF lewat tombol Pilih / Unggah PDF.');
        }
        $opts        = pa_sinova_ghaib_dropdown_options();
        $jenisRelaas = sanitize_text_field(wp_unslash((string) ($input['rec_ghaib_jenis_relaas'] ?? ($input['rec_meta_3'] ?? 'Relaas Panggilan Ghoib'))));
        if (!isset($opts['jenis_relaas'][$jenisRelaas])) {
            $jenisRelaas = stripos($jenisRelaas, 'pemberitahuan') !== false || stripos($jenisRelaas, 'pbt') !== false
                ? 'Relaas Pemberitahuan Putusan Ghoib'
                : 'Relaas Panggilan Ghoib';
        }
        $statusPihak = sanitize_text_field(wp_unslash((string) ($input['rec_ghaib_status_pihak'] ?? ($input['rec_meta_4'] ?? ($recSub ?: 'Tergugat Ghoib/Tidak Diketahui Alamatnya')))));
        if ($statusPihak === '' || !isset($opts['status_pihak'][$statusPihak])) {
            if (stripos($statusPihak, 'turut') !== false) {
                $statusPihak = 'Turut Tergugat Ghoib/Tidak Diketahui Alamatnya';
            } elseif (stripos($statusPihak, 'termohon') !== false || stripos($recCat, 'permohonan') !== false) {
                $statusPihak = 'Termohon Ghoib/Tidak Diketahui Alamatnya';
            } elseif (isset($opts['status_pihak'][$recSub])) {
                $statusPihak = $recSub;
            } elseif ($recSub === '' || stripos($statusPihak, 'tergugat') !== false) {
                $statusPihak = 'Tergugat Ghoib/Tidak Diketahui Alamatnya';
            }
        }
        $jenisPerkara = sanitize_text_field(wp_unslash((string) ($input['rec_ghaib_jenis_perkara'] ?? ($input['rec_meta_5'] ?? $recCat))));
        if (!isset($opts['jenis_perkara'][$jenisPerkara])) {
            $jenisPerkara = stripos($jenisPerkara, 'permohonan') !== false ? 'Permohonan' : 'Gugatan';
        }
        $recCat = $jenisPerkara;
        $uploadRelaas = sanitize_text_field(wp_unslash((string) ($input['rec_ghaib_upload_relaas'] ?? ($input['rec_meta_6'] ?? ''))));
        if (!isset($opts['upload_relaas'][$uploadRelaas])) {
            $uploadRelaas = ($jenisRelaas === 'Relaas Pemberitahuan Putusan Ghoib')
                ? 'Relaas Pemberitahuan Tergugat/Termohon Ghoib'
                : 'Relaas Panggilan Tergugat/Termohon Ghoib';
        }
        $statusHukum = sanitize_text_field(wp_unslash((string) ($input['rec_ghaib_status_hukum'] ?? ($input['rec_meta_7'] ?? ''))));
        if ($statusHukum !== '' && !isset($opts['status_hukum'][$statusHukum])) {
            if (stripos($statusHukum, 'kasasi') !== false) {
                $statusHukum = 'Kasasi';
            } elseif (stripos($statusHukum, 'bht') !== false || stripos($statusHukum, 'berkekuatan') !== false) {
                $statusHukum = 'BHT';
            }
        }
        if ($recSub === '') {
            $recSub = $statusPihak;
        }
        $pihakDisplay = $recM1 !== '' ? $recM1 : ($recSub !== '' ? $recSub : $statusPihak);
        $metaArr = array(
            'pihak'         => $pihakDisplay,
            'status_pihak'  => $statusPihak,
            'jenis_relaas'  => $jenisRelaas,
            'jenis_perkara' => $jenisPerkara,
            'upload_relaas' => $uploadRelaas,
            'status_hukum'  => $statusHukum,
            'tanggal_relaas'=> $recDate,
            'nomor_urut'    => max(0, $recOrder),
            'doc_url'       => $docUrl,
        );
    } elseif ($recType === 'statistik') {
        $ecourtIn = isset($input['rec_meta_4_ecourt']) ? $input['rec_meta_4_ecourt'] : $recM4;
        $metaArr  = array('diterima' => (int) $recM1, 'diputus' => (int) $recM2, 'sisa' => (int) $recM3, 'ecourt' => max(0, (int) $ecourtIn));
    } elseif ($recType === 'putusan') {
        $metaArr = array(
            'doc_url'      => pa_sinova_normalize_external_doc_url(esc_url_raw($recM1, array('http', 'https'))),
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
    } elseif ($recType === 'kegiatan') {
        if ($recDate === '') {
            return array('error' => 'Gagal: Tanggal mulai kegiatan wajib diisi.');
        }
        $endDate = trim($recM2);
        if ($endDate !== '') {
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $endDate, $endParts)
                || !checkdate((int) $endParts[2], (int) $endParts[3], (int) $endParts[1])) {
                return array('error' => 'Gagal: Format tanggal selesai kegiatan tidak valid (gunakan YYYY-MM-DD).');
            }
            if ($endDate < $recDate) {
                return array('error' => 'Gagal: Tanggal selesai kegiatan tidak boleh lebih awal dari tanggal mulai.');
            }
        }
        $rawMeetUrl = trim($recM3);
        if ($rawMeetUrl !== '' && !preg_match('#^https?://#i', $rawMeetUrl) && preg_match('#^[a-z0-9.-]+\.[a-z]{2,}(?:/|$)#i', $rawMeetUrl)) {
            $rawMeetUrl = 'https://' . $rawMeetUrl;
        }
        $meetUrl = $rawMeetUrl !== '' ? esc_url_raw($rawMeetUrl, array('http', 'https')) : '';
        if ($rawMeetUrl !== '' && (!preg_match('#^https?://#i', $rawMeetUrl) || !wp_parse_url($meetUrl, PHP_URL_HOST))) {
            return array('error' => 'Gagal: Tautan kegiatan / Zoom harus berupa alamat web HTTPS/HTTP yang valid.');
        }
        $vis = sanitize_key((string) ($input['rec_kegiatan_visibility'] ?? ($recM4 ?: 'public')));
        if (!in_array($vis, array('public', 'internal'), true)) {
            $vis = 'public';
        }
        $kegNotes = array_key_exists('rec_kegiatan_notes', $input)
            ? sanitize_textarea_field(wp_unslash((string) $input['rec_kegiatan_notes']))
            : $recM5;
        $metaArr = array(
            'jam'             => ($recM1 !== '' ? $recM1 : ('08.30 ' . pa_sinova_timezone_info()['zone'])),
            'end_date'        => $endDate,
            'meeting_url'     => $meetUrl,
            'link_visibility' => $vis,
            'notes'           => $kegNotes,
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

/** Label tampilan layanan Panggilan Ghaib / Panggilan Relaas yang dapat dikustomisasi satker. */
function pa_sinova_ghaib_label(?array $settings = null): string {
    $s   = is_array($settings) ? $settings : pa_sinova_get_settings();
    $lbl = trim((string) ($s['ghaib_service_label'] ?? ''));
    return $lbl !== '' ? $lbl : 'Panggilan Ghaib';
}

/** Opsi dropdown standar untuk formulir & filter publik Panggilan Ghaib / Panggilan Relaas & PBT. */
function pa_sinova_ghaib_dropdown_options(): array {
    return array(
        'jenis_relaas' => array(
            'Relaas Panggilan Ghoib'             => 'Relaas Panggilan Ghoib',
            'Relaas Pemberitahuan Putusan Ghoib' => 'Relaas Pemberitahuan Putusan Ghoib',
        ),
        'status_pihak' => array(
            'Tergugat Ghoib/Tidak Diketahui Alamatnya'       => 'Tergugat Ghoib/Tidak Diketahui Alamatnya',
            'Termohon Ghoib/Tidak Diketahui Alamatnya'       => 'Termohon Ghoib/Tidak Diketahui Alamatnya',
            'Turut Tergugat Ghoib/Tidak Diketahui Alamatnya' => 'Turut Tergugat Ghoib/Tidak Diketahui Alamatnya',
        ),
        'jenis_perkara' => array(
            'Gugatan'    => 'Gugatan',
            'Permohonan' => 'Permohonan',
        ),
        'upload_relaas' => array(
            'Relaas Panggilan Tergugat/Termohon Ghoib'     => 'Relaas Panggilan Tergugat/Termohon Ghoib',
            'Relaas Pemberitahuan Tergugat/Termohon Ghoib' => 'Relaas Pemberitahuan Tergugat/Termohon Ghoib',
        ),
        'status_hukum' => array(
            'BHT'                     => 'BHT',
            'Kasasi'                  => 'Kasasi',
            'Banding'                 => 'Banding',
            'Peninjauan Kembali (PK)' => 'Peninjauan Kembali (PK)',
            'Proses Persidangan'      => 'Proses Persidangan',
        ),
    );
}

/** Katalog 48 ikon SVG ringan built-in (0 request eksternal) untuk sub-menu navbar. */
function pa_sinova_menu_icon_pack_catalog(): array {
    return array(
        // Umum & Navigasi
        'home'           => array('label' => 'Beranda', 'cat' => 'Umum & Navigasi', 'body' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/>'),
        'building'       => array('label' => 'Gedung Satker', 'cat' => 'Umum & Navigasi', 'body' => '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 7h1m4 0h1M9 11h1m4 0h1M9 15h1m4 0h1M10 21v-3h4v3"/>'),
        'landmark'       => array('label' => 'Institusi', 'cat' => 'Umum & Navigasi', 'body' => '<path d="M3 21h18M4 10h16M12 3 3 8h18L12 3z"/><path d="M6 10v8M10 10v8M14 10v8M18 10v8"/>'),
        'info'           => array('label' => 'Informasi', 'cat' => 'Umum & Navigasi', 'body' => '<circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/>'),
        'compass'        => array('label' => 'Visi & Misi', 'cat' => 'Umum & Navigasi', 'body' => '<circle cx="12" cy="12" r="9"/><polygon points="15.5 8.5 13.5 13.5 8.5 15.5 10.5 10.5 15.5 8.5"/>'),
        'map-pin'        => array('label' => 'Lokasi & Yurisdiksi', 'cat' => 'Umum & Navigasi', 'body' => '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="2.5"/>'),
        'globe'          => array('label' => 'Portal Web', 'cat' => 'Umum & Navigasi', 'body' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a13 13 0 0 1 0 18M12 3a13 13 0 0 0 0 18"/>'),
        'layers'         => array('label' => 'Struktur & Bagian', 'cat' => 'Umum & Navigasi', 'body' => '<polygon points="12 3 3 8 12 13 21 8 12 3"/><path d="M3 13l9 5 9-5M3 17.5l9 5 9-5"/>'),
        // Hukum & Peradilan
        'scale'          => array('label' => 'Keadilan', 'cat' => 'Hukum & Peradilan', 'body' => '<path d="M12 3v18M5 7h14M7 21h10"/><path d="M5 7 2.5 13h5L5 7zM19 7l-2.5 6h5L19 7z"/>'),
        'gavel'          => array('label' => 'Putusan & Sidang', 'cat' => 'Hukum & Peradilan', 'body' => '<path d="m14 5 5 5-4 4-5-5 4-4z"/><path d="m11 10-7 7 2 2 7-7M15 19h6"/>'),
        'book-open'      => array('label' => 'Direktori & Pedoman', 'cat' => 'Hukum & Peradilan', 'body' => '<path d="M2 5h7a3 3 0 0 1 3 3v12a2 2 0 0 0-2-2H2V5z"/><path d="M22 5h-7a3 3 0 0 0-3 3v12a2 2 0 0 1 2-2h8V5z"/>'),
        'scroll-text'    => array('label' => 'Relaas & Panggilan', 'cat' => 'Hukum & Peradilan', 'body' => '<path d="M6 4h11a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><path d="M8 9h8M8 13h8M8 17h5"/>'),
        'file-text'      => array('label' => 'Dokumen & Akta', 'cat' => 'Hukum & Peradilan', 'body' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>'),
        'folder-open'    => array('label' => 'Arsip Berkas', 'cat' => 'Hukum & Peradilan', 'body' => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v1H5l-2 9V7z"/><path d="M4 19h15l2-9H6l-2 9z"/>'),
        'clipboard-check'=> array('label' => 'Prosedur & Syarat', 'cat' => 'Hukum & Peradilan', 'body' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 13l2 2 4-4"/>'),
        'badge-check'    => array('label' => 'Akreditasi & Resmi', 'cat' => 'Hukum & Peradilan', 'body' => '<path d="M12 3l2.2 1.8 2.8-.2.8 2.7 2.4 1.5-.8 2.7.8 2.7-2.4 1.5-.8 2.7-2.8-.2L12 21l-2.2-1.8-2.8.2-.8-2.7-2.4-1.5.8-2.7-.8-2.7 2.4-1.5.8-2.7 2.8.2L12 3z"/><path d="m9 12 2 2 4-4"/>'),
        'briefcase'      => array('label' => 'Posbakum & Tugas', 'cat' => 'Hukum & Peradilan', 'body' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18"/>'),
        'stamp'          => array('label' => 'Produk Hukum', 'cat' => 'Hukum & Peradilan', 'body' => '<path d="M10 10V6a2 2 0 1 1 4 0v4"/><path d="M5 14h14l1 4H4l1-4zM6 21h12"/>'),
        // Keuangan, Kinerja & Transparansi
        'banknote'       => array('label' => 'Biaya & Panjar', 'cat' => 'Keuangan & Transparansi', 'body' => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/>'),
        'wallet'         => array('label' => 'Keuangan & DIPA', 'cat' => 'Keuangan & Transparansi', 'body' => '<path d="M4 6a2 2 0 0 1 2-2h12v4H6a2 2 0 0 1-2-2z"/><path d="M4 6v12a2 2 0 0 0 2 2h14V8H6"/><circle cx="16.5" cy="14" r="1"/>'),
        'calculator'     => array('label' => 'Taksiran Biaya', 'cat' => 'Keuangan & Transparansi', 'body' => '<rect x="5" y="3" width="14" height="18" rx="2"/><rect x="8" y="6" width="8" height="3"/><path d="M8 13h.01M12 13h.01M16 13h.01M8 17h.01M12 17h.01M16 17h.01"/>'),
        'bar-chart'      => array('label' => 'Statistik Perkara', 'cat' => 'Keuangan & Transparansi', 'body' => '<path d="M4 20h16"/><rect x="6" y="12" width="3" height="8"/><rect x="11" y="7" width="3" height="13"/><rect x="16" y="4" width="3" height="16"/>'),
        'pie-chart'      => array('label' => 'Anggaran & Rasio', 'cat' => 'Keuangan & Transparansi', 'body' => '<path d="M21 12a9 9 0 1 1-9-9v9h9z"/><path d="M14.5 3.5A9 9 0 0 1 20.5 9.5H14.5v-6z"/>'),
        'trending-up'    => array('label' => 'Kinerja & SAKIP', 'cat' => 'Keuangan & Transparansi', 'body' => '<polyline points="3 17 9 11 13 15 21 7"/><polyline points="15 7 21 7 21 13"/>'),
        'award'          => array('label' => 'Zona Integritas', 'cat' => 'Keuangan & Transparansi', 'body' => '<circle cx="12" cy="9" r="5.5"/><path d="M9 14.5 8 21l4-2 4 2-1-6.5"/>'),
        'shield-check'   => array('label' => 'Integritas & Pengawasan', 'cat' => 'Keuangan & Transparansi', 'body' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3z"/><path d="m9 12 2 2 4-4"/>'),
        'eye'            => array('label' => 'Transparansi PPID', 'cat' => 'Keuangan & Transparansi', 'body' => '<path d="M2 12s3.8-6 10-6 10 6 10 6-3.8 6-10 6-10-6-10-6z"/><circle cx="12" cy="12" r="2.5"/>'),
        'lock'           => array('label' => 'Whistleblowing', 'cat' => 'Keuangan & Transparansi', 'body' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>'),
        // Layanan Publik & Digital
        'calendar'       => array('label' => 'Jadwal Sidang', 'cat' => 'Layanan & Digital', 'body' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18M8 14h4"/>'),
        'clock'          => array('label' => 'Jam & Antrian', 'cat' => 'Layanan & Digital', 'body' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>'),
        'monitor'        => array('label' => 'e-Court & Digital', 'cat' => 'Layanan & Digital', 'body' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>'),
        'smartphone'     => array('label' => 'Layanan Mobile', 'cat' => 'Layanan & Digital', 'body' => '<rect x="7" y="2.5" width="10" height="19" rx="2"/><path d="M11 18h2"/>'),
        'megaphone'      => array('label' => 'Pengumuman', 'cat' => 'Layanan & Digital', 'body' => '<path d="M3 11v2a1 1 0 0 0 1 1h2l4 5V5L6 10H4a1 1 0 0 0-1 1z"/><path d="M14 8l6-2v12l-6-2"/>'),
        'bell'           => array('label' => 'Notifikasi & Panggilan', 'cat' => 'Layanan & Digital', 'body' => '<path d="M6 16v-5a6 6 0 1 1 12 0v5l2 2H4l2-2z"/><path d="M10 18a2 2 0 0 0 4 0"/>'),
        'video'          => array('label' => 'Video & CCTV', 'cat' => 'Layanan & Digital', 'body' => '<rect x="3" y="6" width="13" height="12" rx="2"/><polygon points="16 10 21 7 21 17 16 14 16 10"/>'),
        'camera'         => array('label' => 'Galeri Foto', 'cat' => 'Layanan & Digital', 'body' => '<path d="M4 8a2 2 0 0 1 2-2h2l1.5-2h5L16 6h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8z"/><circle cx="12" cy="13" r="3"/>'),
        'newspaper'      => array('label' => 'Berita & Artikel', 'cat' => 'Layanan & Digital', 'body' => '<path d="M4 5h12v14H6a2 2 0 0 1-2-2V5z"/><path d="M16 8h4v9a2 2 0 0 1-2 2h-2M8 9h5M8 13h5M8 16h3"/>'),
        'download'       => array('label' => 'Unduhan & Formulir', 'cat' => 'Layanan & Digital', 'body' => '<path d="M12 4v11m0 0-4-4m4 4 4-4M4 19h16"/>'),
        // SDM, Masyarakat & Disabilitas
        'users'          => array('label' => 'Pimpinan & SDM', 'cat' => 'SDM & Masyarakat', 'body' => '<circle cx="9" cy="8" r="3"/><path d="M3 19a6 6 0 0 1 12 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 19a4.5 4.5 0 0 1 5-3.5"/>'),
        'user-check'     => array('label' => 'Hakim & Pejabat', 'cat' => 'SDM & Masyarakat', 'body' => '<circle cx="10" cy="8" r="3.5"/><path d="M3.5 19.5a6.5 6.5 0 0 1 13 0"/><path d="m16 11 2 2 3.5-3.5"/>'),
        'heart-handshake'=> array('label' => 'Prodeo & Pelayanan', 'cat' => 'SDM & Masyarakat', 'body' => '<path d="M12 20s-7.5-4.8-7.5-10A4.5 4.5 0 0 1 12 6.8 4.5 4.5 0 0 1 19.5 10c0 5.2-7.5 10-7.5 10z"/><path d="M9 12.5 11 14l4-4"/>'),
        'accessibility'  => array('label' => 'Disabilitas & Lansia', 'cat' => 'SDM & Masyarakat', 'body' => '<circle cx="12" cy="5" r="2"/><path d="M6 9h12M12 9v5l-3.5 6M12 14l3.5 6"/>'),
        'message-circle' => array('label' => 'Pengaduan & SIWAS', 'cat' => 'SDM & Masyarakat', 'body' => '<path d="M20 11.5a8 8 0 0 1-11.7 7.1L4 20l1.4-4.2A8 8 0 1 1 20 11.5z"/>'),
        'mail'           => array('label' => 'Surat & Kontak', 'cat' => 'SDM & Masyarakat', 'body' => '<rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/>'),
        'phone'          => array('label' => 'Hotline PTSP', 'cat' => 'SDM & Masyarakat', 'body' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2C9.5 21 3 14.5 3 6a2 2 0 0 1 2-2z"/>'),
        'help-circle'    => array('label' => 'FAQ & Panduan', 'cat' => 'SDM & Masyarakat', 'body' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 0 1 4.8.8c0 1.7-2.3 2-2.3 3.7M12 17h.01"/>'),
        'star'           => array('label' => 'Inovasi Unggulan', 'cat' => 'SDM & Masyarakat', 'body' => '<polygon points="12 3 14.9 8.9 21 9.8 16.5 14.1 17.6 20.5 12 17.4 6.4 20.5 7.5 14.1 3 9.8 9.1 8.9 12 3"/>'),
        'link'           => array('label' => 'Tautan Eksternal', 'cat' => 'SDM & Masyarakat', 'body' => '<path d="M10 14a4 4 0 0 0 5.7 0l2.8-2.8a4 4 0 0 0-5.7-5.7L11 7.2M14 10a4 4 0 0 0-5.7 0L5.5 12.8a4 4 0 0 0 5.7 5.7l1.7-1.7"/>'),
    );
}

/** Pilih ikon SVG kontekstual secara otomatis berdasarkan judul/tautan item sub-menu. */
function pa_sinova_guess_menu_icon_key(string $title, string $url = '', string $obj = ''): string {
    $hay = strtolower(trim($title . ' ' . $url . ' ' . $obj));
    $rules = array(
        'beranda|home'                                 => 'home',
        'visi|misi|tujuan'                             => 'compass',
        'struktur|bagian|organisasi'                   => 'layers',
        'pimpinan|ketua|wakil|panitera|sekretaris|pegawai|sdm|aparatur' => 'users',
        'hakim|pejabat'                                => 'user-check',
        'sejarah|profil|tentang|gedung|pengadilan'     => 'landmark',
        'yurisdiksi|wilayah|peta|radius|alamat|lokasi' => 'map-pin',
        'jadwal|sidang|agenda'                         => 'calendar',
        'putusan|direktori|yurisprudensi'              => 'book-open',
        'ghaib|relaas|panggilan|pbt|pemberitahuan'     => 'scroll-text',
        'ecourt|e-court|sipp|aplikasi|e-ac|eac|online' => 'monitor',
        'biaya|panjar|tarif|kalkulator'                => 'banknote',
        'dipa|lra|neraca|calk|pnbp|anggaran|keuangan|bmn|aset|pengadaan' => 'wallet',
        'statistik|lipa|rekap|laporan perkara'         => 'bar-chart',
        'sakip|lkjip|kinerja|iku|renstra|program kerja'=> 'trending-up',
        'zona|wbk|wbbm|integritas'                     => 'award',
        'lhkpn|lhkasn|gratifikasi|pengawasan|anti korupsi' => 'shield-check',
        'ppid|transparansi|keterbukaan'                => 'eye',
        'siwas|whistleblowing|pengaduan|lapor'         => 'message-circle',
        'disabilitas|rentan|lansia|difabel|inklusi'    => 'accessibility',
        'prodeo|posbakum|bantuan hukum|miskin'         => 'heart-handshake',
        'prosedur|syarat|alur|berperkara|pedoman'      => 'clipboard-check',
        'survei|skm|spak|spkp|ikm'                     => 'star',
        'inovasi|unggulan|ptsp'                        => 'star',
        'pengumuman|maklumat|pemberitahuan resmi'      => 'megaphone',
        'video|youtube|cctv|aco'                       => 'video',
        'galeri|foto|dokumentasi'                      => 'camera',
        'berita|artikel|opini|tulisan|publikasi|edukasi'=> 'newspaper',
        'unduh|download|formulir|blangko|dokumen|arsip'=> 'file-text',
        'kontak|telepon|hotline|whatsapp'              => 'phone',
        'faq|tanya|bantuan|panduan'                    => 'help-circle',
    );
    foreach ($rules as $pattern => $iconKey) {
        if (preg_match('/(' . $pattern . ')/i', $hay)) {
            return $iconKey;
        }
    }
    return ($obj === 'custom' && preg_match('#^https?://#i', $url)) ? 'link' : 'file-text';
}

