<?php
/**
 * Plugin Name: PA SINOVA Starter - UI Portal Resmi PA, Pencarian, Statistik Pengunjung, Sidebar Halaman Dalam & Aksesibilitas Lengkap
 * Description: Menyatukan palet Hijau Gelap (#056e4f) & Royal Gold (#C9A227) untuk Astra Free maupun tema blok WordPress, bebas istilah internal di tampilan publik, kotak pencarian header, statistik pengunjung privasi ter-hash, sidebar & breadcrumb halaman dalam, serta dock disabilitas dengan Pembaca Suara Bahasa Indonesia.
 * Version: 3.1
 */

defined('ABSPATH') || exit;

// 1. Satukan Webfont menjadi 'Inter' tunggal + Hapus Bloat Emoji/Dashicons/Resource Hints + Optimasi CWV
// (Pada Mode Adopsi situs lama, font & Dashicons tema/Elementor eksisting tetap dipertahankan utuh)
add_filter('astra_google_fonts', static function ($fonts) {
    return (function_exists('pa_sinova_is_adoption_mode') && pa_sinova_is_adoption_mode()) ? $fonts : array();
}, 999);
add_filter('elementor/frontend/print_google_fonts', static function ($print) {
    return (function_exists('pa_sinova_is_adoption_mode') && pa_sinova_is_adoption_mode()) ? $print : false;
}, 999);

add_action('init', static function () {
    if (is_admin()) {
        return;
    }
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_filter('the_content_feed', 'wp_staticize_emoji');
    remove_filter('comment_text_rss', 'wp_staticize_emoji');
    add_filter('emoji_svg_url', '__return_false');
}, 15);

add_filter('wp_resource_hints', static function ($urls, $relationType) {
    if (!is_array($urls)) {
        return $urls;
    }
    return array_values(array_filter($urls, static function ($url) {
        $s = is_array($url) ? (string) ($url['href'] ?? '') : (string) $url;
        return stripos($s, 's.w.org') === false;
    }));
}, 10, 2);

add_action('wp_enqueue_scripts', static function () {
    if (!is_admin() && !is_user_logged_in() && (!function_exists('pa_sinova_is_adoption_mode') || !pa_sinova_is_adoption_mode())) {
        wp_deregister_style('dashicons');
    }
}, 100);

add_filter('wp_speculation_rules_configuration', static function ($config) {
    if (is_admin() || (function_exists('is_user_logged_in') && is_user_logged_in())) {
        return null;
    }
    if (is_array($config)) {
        $config['eagerness'] = 'conservative';
    }
    return $config;
}, 20);

add_filter('script_loader_tag', static function ($tag, $handle) {
    if (is_admin() || (function_exists('is_customize_preview') && is_customize_preview()) || (defined('PA_SERVING_CUSTOM_LOGIN') && PA_SERVING_CUSTOM_LOGIN)) {
        return $tag;
    }
    if (in_array((string) $handle, array('astra-theme-js'), true) && strpos($tag, ' defer') === false && strpos($tag, ' async') === false) {
        return str_replace(' src=', ' defer src=', $tag);
    }
    return $tag;
}, 10, 2);

add_filter('wp_get_attachment_image_attributes', static function ($attr) {
    if (!is_array($attr)) {
        return $attr;
    }
    if (empty($attr['decoding'])) {
        $attr['decoding'] = 'async';
    }
    if (empty($attr['loading']) && (($attr['fetchpriority'] ?? '') !== 'high')) {
        $attr['loading'] = 'lazy';
    }
    return $attr;
}, 10, 1);

function pa_sinova_is_adoption_mode(): bool {
    if (!function_exists('pa_sinova_get_settings')) {
        return false;
    }
    $cfg = pa_sinova_get_settings();
    return !empty($cfg['preserve_existing_design']) && (string) $cfg['preserve_existing_design'] === '1';
}

/**
 * Mengambil skema URL yang dikehendaki situs (https/http) berdasarkan home_url agar tetap konsisten saat WP-CLI/Cron.
 */
function pa_sinova_preferred_url_scheme(): ?string {
    if (function_exists('home_url')) {
        $sch = strtolower((string) parse_url(home_url('/'), PHP_URL_SCHEME));
        if ($sch === 'https' || $sch === 'http') {
            return $sch;
        }
    }
    return null;
}

function pa_sinova_write_cached_asset(string $filename, string $content): string {
    $safe = sanitize_file_name(basename($filename));
    if ($safe === '' || $content === '' || !defined('WP_CONTENT_DIR')) {
        return '';
    }
    $dir = rtrim(WP_CONTENT_DIR, '/\\') . '/cache/pa-assets';
    if (!is_dir($dir)) {
        if (function_exists('wp_mkdir_p')) {
            wp_mkdir_p($dir);
        } else {
            @mkdir($dir, 0755, true);
        }
    }
    if (!is_dir($dir) || !is_writable($dir)) {
        return '';
    }
    $dest = $dir . '/' . $safe;
    if (!is_file($dest) || (int) @filesize($dest) !== strlen($content)) {
        $pid = function_exists('getmypid') ? (int) getmypid() : wp_rand(100, 999);
        $tmp = $dest . '.tmp.' . $pid;
        if (@file_put_contents($tmp, $content, LOCK_EX) === false || !@rename($tmp, $dest)) {
            @unlink($tmp);
            if (@file_put_contents($dest, $content, LOCK_EX) === false) {
                return '';
            }
        }
    }
    if (!is_file($dest)) {
        return '';
    }
    return set_url_scheme(content_url('/cache/pa-assets/' . $safe), pa_sinova_preferred_url_scheme());
}

function pa_sinova_optimize_local_image_url(string $url, int $maxW = 760, int $quality = 80): string {
    $url = trim($url);
    if ($url === '' || !preg_match('/\.(jpe?g|png)(?:\?[^#]*)?$/i', $url)) {
        return $url;
    }
    if (!function_exists('wp_upload_dir') || !defined('WP_CONTENT_DIR')) {
        return $url;
    }
    $up      = wp_upload_dir();
    $baseUrl = rtrim((string) ($up['baseurl'] ?? ''), '/');
    $baseDir = rtrim((string) ($up['basedir'] ?? ''), '/\\');
    if ($baseUrl === '' || $baseDir === '') {
        return $url;
    }
    $cleanUrl = (string) strtok($url, '?');
    $normUrl  = preg_replace('#^https?://#i', '//', $cleanUrl);
    $normBase = preg_replace('#^https?://#i', '//', $baseUrl);
    if (!is_string($normUrl) || !is_string($normBase) || stripos($normUrl, $normBase . '/') !== 0) {
        return $url;
    }
    $rel      = ltrim(substr($normUrl, strlen($normBase)), '/');
    $baseReal = realpath($baseDir);
    $srcReal  = realpath($baseDir . DIRECTORY_SEPARATOR . $rel);
    if (!$baseReal || !$srcReal || strpos($srcReal, $baseReal . DIRECTORY_SEPARATOR) !== 0 || !is_file($srcReal)) {
        return $url;
    }
    $srcSize = (int) @filesize($srcReal);
    if ($srcSize < 24576) {
        return $url;
    }

    $maxW    = max(120, min(1600, $maxW));
    $quality = max(55, min(92, $quality));
    $mtime   = (int) @filemtime($srcReal);
    $hash    = md5($rel . '|' . $mtime . '|' . $maxW . '|' . $quality) . '.webp';
    $imgDir  = rtrim(WP_CONTENT_DIR, '/\\') . '/cache/pa-img';
    $dest    = $imgDir . '/' . $hash;

    if (is_file($dest)) {
        $cachedSz = (int) @filesize($dest);
        if ($cachedSz > 0 && $cachedSz < $srcSize) {
            return set_url_scheme(content_url('/cache/pa-img/' . $hash), pa_sinova_preferred_url_scheme());
        }
        return $url;
    }

    if (!function_exists('imagewebp') || !function_exists('getimagesize')) {
        return $url;
    }
    static $encodedCount = 0;
    if ($encodedCount >= 8) {
        return $url;
    }

    $info = @getimagesize($srcReal);
    if (!is_array($info) || empty($info[0]) || empty($info[1]) || empty($info[2])) {
        return $url;
    }
    $type = (int) $info[2];
    if ($type === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg')) {
        $img = @imagecreatefromjpeg($srcReal);
        if ($img && function_exists('exif_read_data') && function_exists('imagerotate')) {
            $exif = @exif_read_data($srcReal);
            $ori  = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
            if ($ori === 3) {
                $rot = @imagerotate($img, 180, 0);
                if ($rot) { @imagedestroy($img); $img = $rot; }
            } elseif ($ori === 6) {
                $rot = @imagerotate($img, -90, 0);
                if ($rot) { @imagedestroy($img); $img = $rot; }
            } elseif ($ori === 8) {
                $rot = @imagerotate($img, 90, 0);
                if ($rot) { @imagedestroy($img); $img = $rot; }
            }
        }
    } elseif ($type === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
        $img = @imagecreatefrompng($srcReal);
        if ($img && function_exists('imagepalettetotruecolor') && !imageistruecolor($img)) {
            @imagepalettetotruecolor($img);
        }
    } else {
        return $url;
    }
    if (!$img) {
        return $url;
    }

    $srcW = (int) imagesx($img);
    $srcH = (int) imagesy($img);
    if ($srcW < 1 || $srcH < 1) {
        @imagedestroy($img);
        return $url;
    }
    if ($srcW > $maxW) {
        $dstW = $maxW;
        $dstH = max(1, (int) round($srcH * ($maxW / $srcW)));
    } else {
        $dstW = $srcW;
        $dstH = $srcH;
    }

    $canvas = @imagecreatetruecolor($dstW, $dstH);
    if (!$canvas) {
        @imagedestroy($img);
        return $url;
    }
    if ($type === IMAGETYPE_PNG) {
        @imagealphablending($canvas, false);
        @imagesavealpha($canvas, true);
        $trans = @imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        if ($trans !== false) {
            @imagefilledrectangle($canvas, 0, 0, $dstW, $dstH, $trans);
        }
    }
    @imagecopyresampled($canvas, $img, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

    if (!is_dir($imgDir)) {
        if (function_exists('wp_mkdir_p')) {
            wp_mkdir_p($imgDir);
        } else {
            @mkdir($imgDir, 0755, true);
        }
    }
    $encodedCount++;
    $okUrl = $url;
    if (is_dir($imgDir) && is_writable($imgDir)) {
        $pid = function_exists('getmypid') ? (int) getmypid() : wp_rand(100, 999);
        $tmp = $dest . '.tmp.' . $pid;
        if (@imagewebp($canvas, $tmp, $quality) && is_file($tmp)) {
            $newSz = (int) @filesize($tmp);
            if ($newSz > 0 && $newSz < $srcSize && @rename($tmp, $dest)) {
                $okUrl = set_url_scheme(content_url('/cache/pa-img/' . $hash), pa_sinova_preferred_url_scheme());
            } else {
                @unlink($tmp);
            }
        } else {
            @unlink($tmp);
        }
    }
    @imagedestroy($canvas);
    @imagedestroy($img);
    return $okUrl;
}

/**
 * Mengonversi dan menyimpan salinan WebP lokal berukuran ringan untuk gambar feed resmi MA RI / Badilag / PTA.
 *
 * @param bool $allowFetch Hanya lakukan pengunduhan saat true (misal saat refresh cron), false pada render publik (cache-hit saja).
 */
function pa_sinova_optimize_remote_official_image_url(string $url, int $maxW = 640, int $quality = 78, bool $allowFetch = false, int $maxPerRun = 18): string {
    $url = trim($url);
    if ($url === '' || !preg_match('#^https?://#i', $url)) {
        return $url;
    }
    if (strpos($url, '/cache/pa-img/') !== false) {
        if (defined('WP_CONTENT_DIR')) {
            $cachedBase = basename((string) parse_url($url, PHP_URL_PATH));
            $cachedPath = rtrim(WP_CONTENT_DIR, '/\\') . '/cache/pa-img/' . $cachedBase;
            if ($cachedBase === '' || !is_file($cachedPath) || (int) @filesize($cachedPath) <= 0) {
                return '';
            }
        }
        $sch = pa_sinova_preferred_url_scheme();
        return ($sch !== null && function_exists('set_url_scheme')) ? set_url_scheme($url, $sch) : $url;
    }
    $cleanUrl = (string) preg_replace('/#.*$/', '', $url);
    $host     = strtolower((string) parse_url($cleanUrl, PHP_URL_HOST));
    $homeHost = function_exists('home_url') ? strtolower((string) parse_url(home_url('/'), PHP_URL_HOST)) : '';
    if ($host === '') {
        return $url;
    }
    if ($homeHost !== '' && $host === $homeHost) {
        return pa_sinova_optimize_local_image_url($url, $maxW, $quality);
    }

    $allowedSuffixes = array('mahkamahagung.go.id', 'badilag.net', 'go.id');
    $hostOk          = false;
    foreach ($allowedSuffixes as $sfx) {
        if ($host === $sfx || (strlen($host) > strlen($sfx) && substr($host, -strlen($sfx) - 1) === '.' . $sfx)) {
            $hostOk = true;
            break;
        }
    }
    if (!$hostOk || !defined('WP_CONTENT_DIR') || !function_exists('content_url')) {
        return $url;
    }

    $maxW    = max(120, min(1600, $maxW));
    $quality = max(55, min(92, $quality));
    $hash    = 'ext-' . md5($cleanUrl . '|' . $maxW . '|' . $quality) . '.webp';
    $imgDir  = rtrim(WP_CONTENT_DIR, '/\\') . '/cache/pa-img';
    $dest    = $imgDir . '/' . $hash;

    $cachedLocalUrl = '';
    if (is_file($dest)) {
        $cachedSz = (int) @filesize($dest);
        $mtime    = (int) @filemtime($dest);
        if ($cachedSz > 0) {
            $sch            = pa_sinova_preferred_url_scheme();
            $localUrl       = content_url('/cache/pa-img/' . $hash);
            $cachedLocalUrl = function_exists('set_url_scheme') ? set_url_scheme($localUrl, $sch) : $localUrl;
            // Saat tampilan publik atau usia cache < 30 hari, utamakan salinan WebP lokal agar tahan gangguan sumber luar.
            if (!$allowFetch || $mtime <= 0 || (time() - $mtime) < 30 * 86400) {
                return $cachedLocalUrl;
            }
        }
    }

    if (!$allowFetch || !function_exists('imagewebp') || !function_exists('imagecreatefromstring') || !function_exists('pa_portal_ssrf_safe_get')) {
        return $cachedLocalUrl !== '' ? $cachedLocalUrl : $url;
    }

    $failKey = 'pa_extimg_fail_' . md5($cleanUrl);
    if (function_exists('get_transient') && get_transient($failKey)) {
        return $cachedLocalUrl !== '' ? $cachedLocalUrl : $url;
    }

    static $remoteCount = 0;
    $maxLimit = max(1, min(200, $maxPerRun));
    if ($remoteCount >= $maxLimit) {
        return $cachedLocalUrl !== '' ? $cachedLocalUrl : $url;
    }

    $resp = pa_portal_ssrf_safe_get(
        $cleanUrl,
        $allowedSuffixes,
        22,
        array('Accept' => 'image/webp,image/png,image/jpeg,image/*;q=0.8'),
        10485760
    );
    if (empty($resp['ok']) || empty($resp['body']) || !is_string($resp['body'])) {
        if (function_exists('set_transient')) {
            set_transient($failKey, 1, 900);
        }
        return $cachedLocalUrl !== '' ? $cachedLocalUrl : $url;
    }

    $body = $resp['body'];
    $len  = strlen($body);
    if ($len < 512 || $len > 10485760) {
        if (function_exists('set_transient')) {
            set_transient($failKey, 1, 900);
        }
        return $cachedLocalUrl !== '' ? $cachedLocalUrl : $url;
    }

    $isMagicImage = (
        substr($body, 0, 3) === "\xFF\xD8\xFF"
        || substr($body, 0, 8) === "\x89PNG\r\n\x1A\n"
        || substr($body, 0, 4) === 'GIF8'
        || (substr($body, 0, 4) === 'RIFF' && substr($body, 8, 4) === 'WEBP')
    );
    $dimCheck = $isMagicImage ? @getimagesizefromstring($body) : false;
    if (!is_array($dimCheck) || (int) ($dimCheck[0] ?? 0) > 6000 || (int) ($dimCheck[1] ?? 0) > 6000 || ((int) ($dimCheck[0] ?? 0) * (int) ($dimCheck[1] ?? 0)) > 24000000) {
        if (function_exists('set_transient')) {
            set_transient($failKey, 1, 900);
        }
        return $cachedLocalUrl !== '' ? $cachedLocalUrl : $url;
    }
    $img = @imagecreatefromstring($body);
    if (!$img) {
        if (function_exists('set_transient')) {
            set_transient($failKey, 1, 900);
        }
        return $cachedLocalUrl !== '' ? $cachedLocalUrl : $url;
    }

    $remoteCount++;
    if (function_exists('imagepalettetotruecolor') && !imageistruecolor($img)) {
        @imagepalettetotruecolor($img);
    }
    $srcW = (int) imagesx($img);
    $srcH = (int) imagesy($img);
    if ($srcW < 1 || $srcH < 1) {
        @imagedestroy($img);
        return $url;
    }
    if ($srcW > $maxW) {
        $dstW = $maxW;
        $dstH = max(1, (int) round($srcH * ($maxW / $srcW)));
    } else {
        $dstW = $srcW;
        $dstH = $srcH;
    }

    $canvas = @imagecreatetruecolor($dstW, $dstH);
    if (!$canvas) {
        @imagedestroy($img);
        return $url;
    }
    @imagealphablending($canvas, false);
    @imagesavealpha($canvas, true);
    $trans = @imagecolorallocatealpha($canvas, 0, 0, 0, 127);
    if ($trans !== false) {
        @imagefilledrectangle($canvas, 0, 0, $dstW, $dstH, $trans);
    }
    @imagecopyresampled($canvas, $img, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

    if (!is_dir($imgDir)) {
        if (function_exists('wp_mkdir_p')) {
            wp_mkdir_p($imgDir);
        } else {
            @mkdir($imgDir, 0755, true);
        }
    }

    $okUrl = $url;
    if (is_dir($imgDir) && is_writable($imgDir)) {
        $pid = function_exists('getmypid') ? (int) getmypid() : wp_rand(100, 999);
        $tmp = $dest . '.tmp.' . $pid;
        if (@imagewebp($canvas, $tmp, $quality) && is_file($tmp)) {
            $newSz = (int) @filesize($tmp);
            if ($newSz > 0 && @rename($tmp, $dest)) {
                $sch      = pa_sinova_preferred_url_scheme();
                $localUrl = content_url('/cache/pa-img/' . $hash);
                $okUrl    = function_exists('set_url_scheme') ? set_url_scheme($localUrl, $sch) : $localUrl;
            } else {
                @unlink($tmp);
            }
        } else {
            @unlink($tmp);
        }
    }
    @imagedestroy($canvas);
    @imagedestroy($img);
    return $okUrl;
}

add_action('wp_head', static function () {
    if (is_admin() || !function_exists('is_front_page') || !is_front_page() || pa_sinova_is_adoption_mode()) {
        return;
    }
    $cfg        = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $rawHl      = (string) ($cfg['hero_layout'] ?? 'split');
    $heroLayout = function_exists('pa_sinova_normalize_hero_layout') ? pa_sinova_normalize_hero_layout($rawHl) : sanitize_key($rawHl);
    if (!in_array($heroLayout, array('split', 'editorial_slider'), true)) {
        return;
    }
    $heroUrl = trim((string) ($cfg['hero_photo_url'] ?? ''));
    if (function_exists('pa_sinova_get_home_blocks')) {
        foreach (pa_sinova_get_home_blocks() as $b) {
            if (($b['type'] ?? '') === 'hero_slider' && !empty($b['enabled']) && !empty($b['config']['slides'][0]['image_url'])) {
                $heroUrl = trim((string) $b['config']['slides'][0]['image_url']);
                break;
            }
        }
    }
    if ($heroUrl === '' || preg_match('/\.svg(?:$|\?)/i', $heroUrl)) {
        return;
    }
    $optW = ($heroLayout === 'editorial_slider') ? 1440 : 960;
    $opt  = pa_sinova_optimize_local_image_url($heroUrl, $optW, 80);
    if ($opt !== '') {
        echo '<link rel="preload" as="image" href="' . esc_url($opt) . '" fetchpriority="high">' . "\n";
    }
}, 5);

add_filter('body_class', static function ($classes) {
    if (is_admin() || pa_sinova_is_adoption_mode()) {
        return $classes;
    }
    $cfg       = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $logoStyle = sanitize_key((string) ($cfg['logo_bg_style'] ?? 'transparent'));
    if (!in_array($logoStyle, array('transparent', 'glass', 'white'), true)) {
        $logoStyle = 'transparent';
    }
    $scrollFx = sanitize_key((string) ($cfg['home_scroll_fx'] ?? 'subtle'));
    if (!in_array($scrollFx, array('subtle', 'parallax', 'reveal', 'off'), true)) {
        $scrollFx = 'subtle';
    }
    $navStyle = sanitize_key((string) ($cfg['navbar_style'] ?? 'classic'));
    if (!in_array($navStyle, array('classic', 'ma_centered', 'clean_flat', 'inline_bar'), true)) {
        $navStyle = 'classic';
    }
    $classes[] = 'pa-sinova-portal';
    $classes[] = (function_exists('wp_is_block_theme') && wp_is_block_theme()) ? 'pa-sinova-block-shell' : 'pa-sinova-classic-shell';
    $classes[] = 'pa-logo-style-' . $logoStyle;
    $classes[] = 'pa-scroll-fx-' . $scrollFx;
    $classes[] = 'pa-nav-style-' . $navStyle;
    $presetKey = function_exists('pa_sinova_normalize_theme_preset_key')
        ? pa_sinova_normalize_theme_preset_key((string) ($cfg['active_theme_preset'] ?? 'custom'))
        : sanitize_key((string) ($cfg['active_theme_preset'] ?? 'custom'));
    if ($presetKey !== '') {
        $classes[] = 'pa-preset-' . $presetKey;
    }
    if ((string) ($cfg['custom_color_mode'] ?? '0') === '1') {
        $classes[] = 'pa-custom-colors';
    }
    $hdrTopStyle = sanitize_key((string) ($cfg['header_top_style'] ?? 'emerald'));
    if ($hdrTopStyle === 'white_auto_dark') {
        $classes[] = 'pa-hdr-top-white';
    }
    if (((string) ($cfg['submenu_icons_enabled'] ?? '0')) === '1' || $navStyle === 'inline_bar') {
        $classes[] = 'pa-submenu-icons-on';
    }
    return $classes;
});

// 2. Statistik Kunjungan Website Privasi Aman (Hash IP Harian — Mendukung B5.1)
function pa_starter_get_visitor_stats(): array {
    $stats = get_option('pa_sinova_visitor_stats', array());
    if (!is_array($stats)) {
        $stats = array();
    }
    $todayKey = gmdate('Y-m-d', time() + 7 * 3600);
    $monthKey = substr($todayKey, 0, 7);

    return array(
        'today' => (($stats['day_key'] ?? '') === $todayKey) ? (int) ($stats['day_count'] ?? 0) : 0,
        'month' => (($stats['month_key'] ?? '') === $monthKey) ? (int) ($stats['month_count'] ?? 0) : 0,
        'total' => (int) ($stats['total_count'] ?? 0),
    );
}

function pa_starter_record_visitor_hit(): array {
    if (PHP_SAPI === 'cli' || is_admin()) {
        return pa_starter_get_visitor_stats();
    }
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua !== '' && preg_match('/bot|crawl|spider|slurp|curl|wget|headless/i', $ua)) {
        return pa_starter_get_visitor_stats();
    }

    $todayKey = gmdate('Y-m-d', time() + 7 * 3600);
    $monthKey = substr($todayKey, 0, 7);
    $stats    = get_option('pa_sinova_visitor_stats', array());
    if (!is_array($stats)) {
        $stats = array();
    }

    if (($stats['day_key'] ?? '') !== $todayKey) {
        $stats['day_key']    = $todayKey;
        $stats['day_count']  = 0;
        $stats['day_hashes'] = array();
    }
    if (($stats['month_key'] ?? '') !== $monthKey) {
        $stats['month_key']   = $monthKey;
        $stats['month_count'] = 0;
    }
    if (!isset($stats['total_count'])) {
        $stats['total_count'] = 0;
    }

    $ip   = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $salt = function_exists('wp_salt') ? wp_salt('auth') : __FILE__;
    $hash = substr(hash_hmac('sha256', $todayKey . '|' . $ip . '|' . $ua, $salt), 0, 16);

    $seenHashes = isset($stats['day_hashes']) && is_array($stats['day_hashes']) ? $stats['day_hashes'] : array();
    if (!isset($seenHashes[$hash])) {
        if (count($seenHashes) < 2000) {
            $seenHashes[$hash] = 1;
        }
        $stats['day_hashes']  = $seenHashes;
        $stats['day_count']   = (int) $stats['day_count'] + 1;
        $stats['month_count'] = (int) $stats['month_count'] + 1;
        $stats['total_count'] = (int) $stats['total_count'] + 1;
        update_option('pa_sinova_visitor_stats', $stats, false);
    }

    return array(
        'today' => (int) $stats['day_count'],
        'month' => (int) $stats['month_count'],
        'total' => (int) $stats['total_count'],
    );
}

add_action('template_redirect', static function () {
    if (!is_admin() && !is_feed() && !is_404()) {
        pa_starter_record_visitor_hit();
    }
}, 20);

add_action('rest_api_init', static function () {
    register_rest_route('pa-portal/v1', '/visit', array(
        'methods'             => 'POST',
        'permission_callback' => '__return_true',
        'callback'            => static function () {
            if (function_exists('pa_starter_rate_limit') && !pa_starter_rate_limit('visit', 30, 60)) {
                return new WP_REST_Response(pa_starter_get_visitor_stats(), 200);
            }
            return new WP_REST_Response(pa_starter_record_visitor_hit(), 200);
        },
    ));
});

add_shortcode('pa_visitor_stats', static function () {
    $st = pa_starter_get_visitor_stats();
    ob_start();
    ?>
    <div class="pa-vstats-grid">
        <div class="pa-vstat-box"><span>Pengunjung Hari Ini</span><strong id="pa-page-vis-today"><?php echo esc_html(number_format($st['today'], 0, ',', '.')); ?></strong></div>
        <div class="pa-vstat-box"><span>Pengunjung Bulan Ini</span><strong id="pa-page-vis-month"><?php echo esc_html(number_format($st['month'], 0, ',', '.')); ?></strong></div>
        <div class="pa-vstat-box"><span>Total Kunjungan</span><strong id="pa-page-vis-total"><?php echo esc_html(number_format($st['total'], 0, ',', '.')); ?></strong></div>
    </div>
    <p style="font-size:12.5px;color:#475569;margin-top:10px;">Penghitung kunjungan menyimpan sidik harian anonim (hash satu arah tanpa menyimpan alamat IP mentah pengunjung).</p>
    <?php
    return (string) ob_get_clean();
});

add_action('wp_head', static function () {
    if (is_admin()) {
        return;
    }
    $nonceVal  = function_exists('pa_starter_csp_nonce') ? (string) pa_starter_csp_nonce() : '';
    $nonceAttr = $nonceVal !== '' ? ' nonce="' . esc_attr($nonceVal) . '"' : '';
    echo '<meta name="color-scheme" content="light dark">' . "\n";
    echo '<script id="pa-a11y-boot"' . $nonceAttr . '>try{var r=document.documentElement,t=localStorage.getItem("pa_starter_theme"),c=localStorage.getItem("pa_starter_contrast"),z=localStorage.getItem("pa_starter_zoom"),rd=localStorage.getItem("pa_starter_readable"),lk=localStorage.getItem("pa_starter_links"),gs=localStorage.getItem("pa_starter_grayscale"),nm=localStorage.getItem("pa_starter_nomotion");if(!t&&/[?&]theme=dark(?:&|$)/.test(location.search))t="dark";if(t==="dark")r.setAttribute("data-pa-theme","dark");if(c==="high")r.setAttribute("data-pa-contrast","high");if(z)r.style.fontSize=z;if(rd==="1")r.setAttribute("data-pa-readable","1");if(lk==="1")r.setAttribute("data-pa-links","1");if(gs==="1")r.setAttribute("data-pa-grayscale","1");if(nm==="1")r.setAttribute("data-pa-nomotion","1");}catch(e){}</script>' . "\n";
}, 2);

function pa_sinova_build_pegawai_initials(string $name): string {
    $clean = trim((string) preg_replace('/^(?:(?:Prof\.|Dr\.|Dra\.|Drs\.|H\.|Hj\.|Ir\.|K\.H\.|K\.M\.)\s*)+/iu', '', $name));
    $words = preg_split('/\s+/', $clean) ?: array();
    $init  = strtoupper(substr((string) ($words[0] ?? 'P'), 0, 1) . substr((string) ($words[1] ?? ''), 0, 1));
    return $init !== '' ? $init : 'PA';
}

function pa_sinova_maybe_render_pegawai_dialog_once(): string {
    static $rendered = false;
    if ($rendered) {
        return '';
    }
    $rendered = true;
    ob_start();
    ?>
    <dialog id="pa-pegawai-dlg" class="pa-peg-dlg" closedby="any" aria-labelledby="pa-peg-dlg-name">
        <div class="pa-peg-dlg-head">
            <h1 id="pa-peg-dlg-name">Profil Pejabat / Pegawai</h1>
            <form method="dialog"><button type="submit" class="pa-peg-dlg-close" aria-label="Tutup profil">✕</button></form>
        </div>
        <div class="pa-peg-dlg-body" id="pa-peg-dlg-body"></div>
    </dialog>
    <?php
    return (string) ob_get_clean();
}

function pa_sinova_render_pimpinan_coverflow(array $args = array()): string {
    $cfg      = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $compact  = !empty($args['compact']) && (string) $args['compact'] !== '0';
    $source   = sanitize_key((string) ($args['source'] ?? ($args['mode'] ?? 'pimpinan')));
    if ($source === 'all') {
        $source = 'pegawai';
    }
    if (!in_array($source, array('pimpinan', 'pegawai', 'auto'), true)) {
        $source = 'pimpinan';
    }
    $defLimit = !empty($cfg['leader_coverflow_limit']) ? (int) $cfg['leader_coverflow_limit'] : 9;
    $maxLimit = 25;
    $limit    = max(1, min($maxLimit, (int) ($args['limit'] ?? $defLimit)));
    $satker   = trim((string) ($cfg['satker_name'] ?? 'Pengadilan Agama')) ?: 'Pengadilan Agama';
    $title    = trim((string) ($args['title'] ?? ''));
    if ($title === '') {
        $title = ($source === 'pegawai') ? 'Profil Pejabat &amp; Aparatur' : 'Pimpinan Pengadilan Agama';
    }
    $subtitle = trim((string) ($args['subtitle'] ?? ''));
    if ($subtitle === '') {
        $subtitle = ($source === 'pegawai')
            ? ('Jajaran Pimpinan, Hakim, &amp; Pejabat — ' . $satker)
            : ('Pimpinan dan Aparatur Berintegritas — ' . $satker);
    }

    $rows        = function_exists('pa_portal_get_records') ? pa_portal_get_records('pegawai', 150) : array();
    $pegGroupCfg = function_exists('pa_portal_pegawai_group_config') ? pa_portal_pegawai_group_config($cfg) : array();
    $canonGroups = !empty($pegGroupCfg['canonical']) && is_array($pegGroupCfg['canonical']) ? $pegGroupCfg['canonical'] : array('Pimpinan', 'Hakim', 'Kepaniteraan', 'Kesekretariatan', 'Fungsional', 'Pelaksana', 'PPNPN');
    $visGrpMap   = !empty($pegGroupCfg['visible_map']) && is_array($pegGroupCfg['visible_map']) ? $pegGroupCfg['visible_map'] : array();
    $grpLabels   = !empty($pegGroupCfg['labels']) && is_array($pegGroupCfg['labels']) ? $pegGroupCfg['labels'] : array();
    $pegFieldCfg = function_exists('pa_portal_pegawai_field_visibility_config') ? pa_portal_pegawai_field_visibility_config($cfg) : array();
    $toCard      = static function (array $r) use ($pegFieldCfg, $canonGroups, $visGrpMap, $grpLabels): ?array {
        $meta = json_decode((string) ($r['meta_json'] ?? ''), true);
        if (!is_array($meta)) {
            $meta = array();
        }
        $name     = trim((string) ($r['title'] ?? ''));
        $role     = trim((string) ($r['subtitle'] ?? ''));
        $rawCat   = trim((string) ($r['category'] ?? '')) ?: 'Aparatur';
        $canonGrp = in_array($rawCat, $canonGroups, true)
            ? $rawCat
            : (function_exists('pa_portal_simtepa_infer_group') ? pa_portal_simtepa_infer_group($role, $rawCat) : $rawCat);
        if (!empty($visGrpMap) && !isset($visGrpMap[$canonGrp])) {
            return null;
        }
        $dispGroup = $grpLabels[$canonGrp] ?? $rawCat;
        $photo     = esc_url_raw((string) ($meta['photo'] ?? ''), array('http', 'https'));
        $photoFull = esc_url_raw((string) ($meta['photo_remote'] ?? ($meta['photo'] ?? '')), array('http', 'https'));
        if ($photoFull === '') {
            $photoFull = $photo;
        }
        $lhkpn = isset($meta['lhkpn']) && is_array($meta['lhkpn']) ? $meta['lhkpn'] : array();
        $init  = pa_sinova_build_pegawai_initials($name);
        $detail = array(
            'name'         => $name,
            'role'         => $role,
            'group'        => $dispGroup,
            'photo'        => $photo,
            'photo_full'   => $photoFull,
            'init'         => $init,
            'nip'          => trim((string) ($meta['nip'] ?? '')),
            'gol'          => trim((string) ($meta['gol'] ?? '')),
            'tmt'          => trim((string) ($meta['tmt'] ?? '')),
            'edu'          => trim((string) ($meta['edu'] ?? '')),
            'satker'       => trim((string) ($meta['satker'] ?? '')),
            'tempat_lahir' => trim((string) ($meta['tempat_lahir'] ?? '')),
            'tgl_lahir'    => trim((string) ($meta['tgl_lahir'] ?? '')),
            'lhkpn'        => $lhkpn,
            'r_edu'        => trim((string) ($meta['riwayat_pendidikan'] ?? '')),
            'r_jab'        => trim((string) ($meta['riwayat_jabatan'] ?? '')),
        );
        if (function_exists('pa_portal_pegawai_filter_public_detail')) {
            $detail = pa_portal_pegawai_filter_public_detail($detail, $pegFieldCfg);
        }
        return array(
            'id'     => (int) ($r['id'] ?? 0),
            'name'   => $name,
            'role'   => $role,
            'group'  => $canonGrp,
            'photo'  => $photo,
            'init'   => $init,
            'detail' => $detail,
        );
    };

    $cards = array();
    if (!empty($rows)) {
        if ($source === 'pegawai') {
            foreach ($rows as $r) {
                $c = $toCard($r);
                if ($c !== null && $c['name'] !== '') {
                    $cards[] = $c;
                }
            }
        } else {
            $pimpinan   = array();
            $hakim      = array();
            $struktural = array();
            foreach ($rows as $r) {
                $c = $toCard($r);
                if ($c === null || $c['name'] === '') {
                    continue;
                }
                $grpLow  = strtolower($c['group']);
                $roleLow = strtolower($c['role']);
                if (strpos($grpLow, 'pimpinan') !== false || preg_match('/\b(ketua|wakil ketua|panitera|sekretaris)\b/', $roleLow)) {
                    $pimpinan[] = $c;
                } elseif (strpos($grpLow, 'hakim') !== false || strpos($roleLow, 'hakim') !== false) {
                    $hakim[] = $c;
                } else {
                    $struktural[] = $c;
                }
            }
            $cards = $pimpinan;
            if (count($cards) < 5) {
                foreach (array_merge($hakim, $struktural) as $extra) {
                    $cards[] = $extra;
                    if (count($cards) >= $limit) {
                        break;
                    }
                }
            }
        }
        $cards = array_slice($cards, 0, $limit);
    }

    if (empty($cards)) {
        $leaderName     = trim((string) ($cfg['leader_name'] ?? 'Ketua Pengadilan Agama')) ?: 'Ketua Pengadilan Agama';
        $leaderTitle    = trim((string) ($cfg['leader_title'] ?? 'Ketua Pengadilan Agama')) ?: 'Ketua Pengadilan Agama';
        $leaderPhotoRaw = trim((string) ($cfg['leader_photo_url'] ?? ''));
        $leaderPhoto    = $leaderPhotoRaw;
        if ($leaderPhoto === '' && function_exists('pa_sinova_asset_url')) {
            $leaderPhoto    = pa_sinova_asset_url('dummy-pimpinan.svg');
            $leaderPhotoRaw = $leaderPhoto;
        } elseif ($leaderPhoto !== '') {
            $leaderPhoto = pa_sinova_optimize_local_image_url($leaderPhoto, 360, 84);
        }
        $cards[] = array(
            'id'     => 0,
            'name'   => $leaderName,
            'role'   => $leaderTitle,
            'group'  => 'Pimpinan',
            'photo'  => $leaderPhoto,
            'init'   => pa_sinova_build_pegawai_initials($leaderName),
            'detail' => array(
                'name'       => $leaderName,
                'role'       => $leaderTitle,
                'group'      => 'Pimpinan',
                'photo'      => $leaderPhoto,
                'photo_full' => $leaderPhotoRaw !== '' ? $leaderPhotoRaw : $leaderPhoto,
                'init'       => pa_sinova_build_pegawai_initials($leaderName),
                'satker'     => $satker,
            ),
        );
    }

    $total     = count($cards);
    $uid       = 'pa-cf3d-' . substr(md5($source . $title . (string) $total), 0, 6);
    $pegUrl    = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('profil-pegawai') : home_url('/profil-pegawai/');
    $mapRelPos = static function (int $idx, int $totalCnt): string {
        if ($totalCnt <= 1) {
            return '0';
        }
        $rel = $idx;
        if ($rel > (int) floor($totalCnt / 2)) {
            $rel -= $totalCnt;
        }
        if ($rel === 0) {
            return '0';
        }
        if ($rel >= -2 && $rel <= 2) {
            return (string) $rel;
        }
        return $rel < 0 ? '-off' : '+off';
    };

    ob_start();
    ?>
    <section class="pa-cf3d-section<?php echo $compact ? ' is-compact' : ''; ?><?php echo $total === 1 ? ' is-single' : ''; ?>" id="<?php echo esc_attr($uid); ?>" data-pa-coverflow data-cf-count="<?php echo (int) $total; ?>" aria-label="<?php echo esc_attr(wp_strip_all_tags($title)); ?>">
        <header class="pa-cf3d-head">
            <h2 class="pa-cf3d-title"><?php echo esc_html(html_entity_decode($title, ENT_QUOTES, 'UTF-8')); ?></h2>
            <p class="pa-cf3d-sub"><?php echo esc_html(html_entity_decode($subtitle, ENT_QUOTES, 'UTF-8')); ?></p>
        </header>
        <div class="pa-cf3d-stage" role="region" aria-roledescription="carousel" aria-label="Galeri Profil Pimpinan" tabindex="0">
            <div class="pa-cf3d-track">
                <?php foreach ($cards as $cIdx => $card) :
                    $relPos   = $mapRelPos((int) $cIdx, $total);
                    $isActive = ($cIdx === 0);
                    $detJson  = wp_json_encode($card['detail']) ?: '{}';
                    $cardRole = trim((string) ($card['role'] ?? ''));
                    if ($cardRole === '' || strtolower($cardRole) === strtolower(trim((string) ($card['name'] ?? '')))) {
                        $cardRole = trim((string) ($card['detail']['satker'] ?? '')) ?: $satker;
                    }
                ?>
                    <article class="pa-cf3d-card<?php echo $isActive ? ' is-active' : ''; ?>" data-cf-idx="<?php echo (int) $cIdx; ?>" data-cf-pos="<?php echo esc_attr($relPos); ?>" aria-hidden="<?php echo in_array($relPos, array('-2', '-1', '0', '1', '2'), true) ? 'false' : 'true'; ?>">
                        <button type="button" class="pa-cf3d-card-hit" data-cf-select="<?php echo (int) $cIdx; ?>" data-peg-detail="<?php echo esc_attr($detJson); ?>" aria-label="<?php echo esc_attr($card['name'] . ' — ' . $cardRole); ?>">
                            <div class="pa-cf3d-media">
                                <?php if ($card['photo'] !== '') : ?>
                                    <img src="<?php echo esc_url($card['photo']); ?>" alt="<?php echo esc_attr($card['name']); ?>" width="260" height="330" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                                <?php else : ?>
                                    <span class="pa-cf3d-ph" aria-hidden="true"><span><?php echo esc_html($card['init']); ?></span></span>
                                <?php endif; ?>
                            </div>
                            <div class="pa-cf3d-plate">
                                <strong class="pa-cf3d-name"><?php echo esc_html($card['name']); ?></strong>
                                <span class="pa-cf3d-role"><?php echo esc_html($cardRole); ?></span>
                            </div>
                        </button>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="pa-cf3d-footer">
            <?php if ($total > 1) : ?>
                <div class="pa-cf3d-controls">
                    <button type="button" class="pa-cf3d-nav is-prev" data-cf-dir="-1" aria-label="Profil sebelumnya">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
                    </button>
                    <span class="pa-cf3d-counter" aria-live="polite">1 / <?php echo (int) $total; ?></span>
                    <button type="button" class="pa-cf3d-nav is-next" data-cf-dir="1" aria-label="Profil berikutnya">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5l7 7-7 7"/></svg>
                    </button>
                </div>
            <?php endif; ?>
            <div class="pa-cf3d-actions">
                <button type="button" class="pa-cf3d-open-detail" data-cf-open-active>Lihat Profil &amp; Riwayat Lengkap →</button>
                <a class="pa-cf3d-all-link" href="<?php echo esc_url($pegUrl); ?>">Semua Aparatur ↗</a>
            </div>
        </div>
    </section>
    <?php
    echo pa_sinova_maybe_render_pegawai_dialog_once();
    return (string) ob_get_clean();
}

add_shortcode('pa_pimpinan_showcase', static function ($atts = array()) {
    $cfgAtts = shortcode_atts(array(
        'source'   => 'pimpinan',
        'limit'    => 9,
        'title'    => '',
        'subtitle' => '',
        'compact'  => '0',
    ), is_array($atts) ? $atts : array(), 'pa_pimpinan_showcase');
    return pa_sinova_render_pimpinan_coverflow($cfgAtts);
});

// 3. Shortcode [pa_sinova_welcome_section]: Sambutan Pimpinan + Standar Maklumat Pelayanan PTSP (atau Coverflow 3D opsional)
add_shortcode('pa_sinova_welcome_section', static function ($atts = array()) {
    $a           = shortcode_atts(array(
        'title'          => '',
        'cf_title'       => '',
        'cf_subtitle'    => '',
        'welcome_kicker' => '',
    ), is_array($atts) ? $atts : array(), 'pa_sinova_welcome_section');
    $cfg         = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $satker      = $cfg['satker_name'] ?? 'Pengadilan Agama';
    $leader      = $cfg['leader_name'] ?? 'Ketua Pengadilan Agama';
    $leaderTitle = trim((string) ($cfg['leader_title'] ?? '')) ?: 'Ketua Pengadilan Agama';
    $leaderPhoto = trim((string) ($cfg['leader_photo_url'] ?? ''));
    if ($leaderPhoto === '' && function_exists('pa_sinova_asset_url')) {
        $leaderPhoto = pa_sinova_asset_url('dummy-pimpinan.svg');
    } else {
        $leaderPhoto = pa_sinova_optimize_local_image_url($leaderPhoto, 240, 82);
    }
    $leaderMotto = trim((string) ($cfg['leader_motto'] ?? ''));
    $welcome     = $cfg['leader_welcome'] ?? 'Selamat datang di portal keterbukaan informasi resmi satuan kerja Pengadilan Agama.';
    $phone       = $cfg['phone'] ?? '0811-0000-0000';
    $email       = $cfg['email'] ?? 'info@pengadilan.go.id';
    $leaderMode    = sanitize_key((string) ($cfg['leader_display_mode'] ?? 'single'));
    $cfLimit       = !empty($cfg['leader_coverflow_limit']) ? (int) $cfg['leader_coverflow_limit'] : 9;
    $hasDedicatedCf = false;
    if (function_exists('pa_sinova_get_home_blocks')) {
        foreach (pa_sinova_get_home_blocks() as $hbTmp) {
            if (!empty($hbTmp['enabled']) && (string) ($hbTmp['type'] ?? '') === 'pimpinan_coverflow') {
                $hasDedicatedCf = true;
                break;
            }
        }
    }
    $showWelcomeCf = in_array($leaderMode, array('coverflow_pimpinan', 'coverflow_pegawai'), true) && !$hasDedicatedCf;
    $wcKickerRaw   = trim((string) $a['welcome_kicker']);
    $blkTitleRaw   = trim((string) $a['title']);
    $wcKicker      = $wcKickerRaw !== ''
        ? $wcKickerRaw
        : (($blkTitleRaw !== '' && $blkTitleRaw !== 'Sambutan Pimpinan & Maklumat') ? $blkTitleRaw : 'Sambutan Pimpinan');

    ob_start();
    if ($showWelcomeCf) {
        $cfSrc   = ($leaderMode === 'coverflow_pegawai') ? 'pegawai' : 'pimpinan';
        $cfTitle = trim((string) $a['cf_title'])
            ?: (trim((string) ($cfg['leader_coverflow_title'] ?? '')) ?: ($cfSrc === 'pegawai' ? 'Profil Pejabat & Aparatur' : 'Pimpinan Pengadilan Agama'));
        $cfSub   = trim((string) $a['cf_subtitle'])
            ?: (trim((string) ($cfg['leader_coverflow_subtitle'] ?? '')) ?: (($cfSrc === 'pegawai' ? 'Direktori Aparatur Berintegritas — ' : 'Jajaran Pimpinan — ') . $satker));
        echo '<div class="pa-welcome-coverflow-wrap">';
        echo pa_sinova_render_pimpinan_coverflow(array(
            'source'   => $cfSrc,
            'limit'    => $cfLimit,
            'title'    => $cfTitle,
            'subtitle' => $cfSub,
        ));
    }
    ?>
    <section class="pa-welcome-grid" aria-label="Sambutan Pimpinan dan Maklumat Pelayanan">
        <div class="pa-welcome-card">
            <span class="pa-wc-kicker"><?php echo esc_html($wcKicker); ?></span>
            <div class="pa-wc-profile">
                <?php if ($leaderPhoto !== '') : ?>
                    <img class="pa-wc-photo" src="<?php echo esc_url($leaderPhoto); ?>" alt="<?php echo esc_attr($leader); ?>" width="72" height="84" loading="lazy" decoding="async">
                <?php endif; ?>
                <div class="pa-wc-headtext">
                    <h3><?php echo esc_html($leader); ?></h3>
                    <span class="pa-wc-role"><?php echo esc_html($leaderTitle . ' · ' . $satker); ?></span>
                    <?php if ($leaderMotto !== '') : ?>
                        <p class="pa-wc-motto">"<?php echo esc_html($leaderMotto); ?>"</p>
                    <?php endif; ?>
                </div>
            </div>
            <p class="pa-wc-body"><?php echo esc_html($welcome); ?></p>
            <div class="pa-wc-links">
                <a href="./visi-dan-misi/">Visi &amp; Misi</a>
                <a href="./struktur-organisasi/">Struktur Organisasi</a>
                <a href="./profil-pegawai/">Profil Pejabat &amp; ASN</a>
            </div>
        </div>
        <div class="pa-maklumat-card">
            <?php
            $tzInfo      = function_exists('pa_sinova_timezone_info') ? pa_sinova_timezone_info() : array('zone' => 'WIB');
            $tzZone      = $tzInfo['zone'] ?? 'WIB';
            $ptspWelcome = function_exists('pa_sinova_ptsp_schedule') ? pa_sinova_ptsp_schedule($cfg) : array(
                'mon_thu_text' => '08.00 – 16.30 ' . $tzZone,
                'fri_text'     => '08.00 – 17.00 ' . $tzZone,
            );
            ?>
            <span class="pa-mk-kicker">Maklumat Pelayanan &amp; PTSP</span>
            <h3>Pelayanan Prima Berintegritas</h3>
            <p class="pa-mk-quote">"Dengan ini kami menyatakan sanggup menyelenggarakan pelayanan sesuai standar pelayanan yang telah ditetapkan dan apabila tidak menepati janji siap menerima sanksi sesuai peraturan perundang-undangan."</p>
            <ul class="pa-mk-hours">
                <li><strong>Senin – Kamis:</strong> <?php echo esc_html((string) ($ptspWelcome['mon_thu_text'] ?? ('08.00 – 16.30 ' . $tzZone))); ?></li>
                <li><strong>Jumat:</strong> <?php echo esc_html((string) ($ptspWelcome['fri_text'] ?? ('08.00 – 17.00 ' . $tzZone))); ?></li>
                <li><strong>Layanan PTSP:</strong> <?php echo esc_html($phone . ' · ' . $email); ?></li>
            </ul>
            <a class="pa-mk-btn" href="./standar-maklumat-pelayanan/">Baca Standar &amp; Maklumat Pelayanan →</a>
        </div>
    </section>
    <?php
    if ($showWelcomeCf) {
        echo '</div>';
    }
    return (string) ob_get_clean();
});

// 3b. Shortcode [pa_sinova_aco_card]: Disembunyikan dari beranda bawaan karena tautan CCTV ACO sudah tersedia di Topbar & Footer
add_shortcode('pa_sinova_aco_card', static function ($atts = array()) {
    $cfgAtts = shortcode_atts(array('show' => '0'), $atts, 'pa_sinova_aco_card');
    if ($cfgAtts['show'] !== '1') {
        return '';
    }
    $cfg    = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $acoUrl = trim((string) ($cfg['aco_url'] ?? 'https://cctv.badilag.net/'));
    if ($acoUrl === '') {
        return '';
    }
    ob_start();
    ?>
    <aside class="pa-aco-banner" aria-label="Access CCTV Online (ACO) Ditjen Badilag">
        <div class="pa-aco-main">
            <span class="pa-aco-dot" aria-hidden="true"></span>
            <svg class="pa-aco-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M23 7l-7 5 7 5V7z"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
            <span class="pa-aco-text"><strong>Access CCTV Online (ACO) Badilag</strong> <span class="pa-aco-sep" aria-hidden="true">&middot;</span> <span class="pa-aco-desc">Pemantauan terbuka ruang pelayanan publik (PTSP)</span></span>
        </div>
        <a class="pa-aco-btn" href="<?php echo esc_url($acoUrl); ?>" target="_blank" rel="noopener noreferrer">Pantau CCTV ACO &#8599;</a>
    </aside>
    <?php
    return (string) ob_get_clean();
});

// 3b-2. Kanal CCTV ACO Badilag Opsional ([pa_aco_channel]): Pola Facade Click-to-Load tanpa membebani muat awal beranda
function pa_sinova_render_aco_channel(array $atts = array()): string {
    $cfg     = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $defUrl  = trim((string) ($cfg['aco_url'] ?? 'https://cctv.badilag.net/'));
    $cfgAtts = shortcode_atts(array(
        'url'           => $defUrl,
        'title'         => 'Access CCTV Online (ACO) Badilag',
        'subtitle'      => 'Pemantauan terbuka ruang pelayanan publik (PTSP) secara langsung.',
        'height'        => '380',
        'poster'        => '',
        'show_open_btn' => '1',
    ), $atts, 'pa_aco_channel');

    $rawUrl = trim((string) $cfgAtts['url']);
    if ($rawUrl === '') {
        $rawUrl = $defUrl;
    }
    $acoUrl = '';
    if ($rawUrl !== '') {
        if (function_exists('pa_sinova_sanitize_https_embed_url')) {
            $chk = pa_sinova_sanitize_https_embed_url($rawUrl);
            if (!empty($chk['valid']) && !empty($chk['url'])) {
                $acoUrl = (string) $chk['url'];
            }
        } else {
            $tmp = esc_url_raw($rawUrl, array('https'));
            if ($tmp !== '' && stripos($tmp, 'https://') === 0) {
                $acoUrl = $tmp;
            }
        }
    }

    $title    = trim((string) $cfgAtts['title']) ?: 'Access CCTV Online (ACO) Badilag';
    $subtitle = trim((string) $cfgAtts['subtitle']) ?: 'Pemantauan terbuka ruang pelayanan publik (PTSP) secara langsung.';
    $height   = max(260, min(900, (int) $cfgAtts['height']));
    $poster   = esc_url_raw(trim((string) $cfgAtts['poster']), array('http', 'https'));
    $showOpen = (string) $cfgAtts['show_open_btn'] !== '0';

    if ($acoUrl === '') {
        if (!function_exists('is_user_logged_in') || !is_user_logged_in() || !function_exists('current_user_can') || !current_user_can('manage_options')) {
            return '';
        }
        $tip = function_exists('pa_sinova_frontend_admin_tip')
            ? pa_sinova_frontend_admin_tip('Isi URL Room CCTV ACO (HTTPS) pada blok ini di Editor Grid Beranda atau melalui Identitas Satker & Footer.', 'homepage')
            : '';
        return '<section class="pa-grid-panel pa-aco-panel" aria-label="' . esc_attr($title) . '"><div class="pa-yt-head"><div><span class="pa-yt-kicker"><span class="pa-aco-dot" aria-hidden="true"></span> PEMANTAUAN PUBLIK · ACO BADILAG</span><h3>' . esc_html($title) . '</h3></div></div><p class="pa-sched-empty">URL CCTV ACO (HTTPS) belum dikonfigurasi (tersembunyi dari publik). ' . $tip . '</p></section>';
    }

    $blkCheck  = function_exists('pa_sinova_check_iframe_blocked_by_target') ? pa_sinova_check_iframe_blocked_by_target($acoUrl) : array('blocked' => false);
    $isBlocked = !empty($blkCheck['blocked']);

    ob_start();
    ?>
    <section class="pa-grid-panel pa-aco-panel" aria-label="<?php echo esc_attr($title); ?>">
        <div class="pa-yt-head pa-aco-head">
            <div>
                <span class="pa-yt-kicker"><span class="pa-aco-dot" aria-hidden="true"></span> PEMANTAUAN PUBLIK · ACO BADILAG</span>
                <h3><?php echo esc_html($title); ?></h3>
            </div>
            <?php if ($showOpen) : ?>
                <a class="pa-gp-more" href="<?php echo esc_url($acoUrl); ?>" target="_blank" rel="noopener noreferrer">Buka di Tab Baru ↗</a>
            <?php endif; ?>
        </div>
        <div class="pa-aco-stage" style="--pa-aco-h:<?php echo (int) $height; ?>px;" data-aco-url="<?php echo esc_url($acoUrl); ?>" data-aco-title="<?php echo esc_attr($title); ?>" data-aco-height="<?php echo (int) $height; ?>">
            <?php if ($poster !== '') : ?>
                <img class="pa-aco-poster" src="<?php echo esc_url($poster); ?>" alt="" loading="lazy" decoding="async">
            <?php endif; ?>
            <div class="pa-aco-facade">
                <span class="pa-aco-cam-ico" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 7l-7 5 7 5V7z"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
                </span>
                <p class="pa-aco-cap"><?php echo esc_html($subtitle); ?></p>
                <?php if (!$isBlocked) : ?>
                    <div class="pa-aco-actions">
                        <button type="button" class="pa-aco-load-btn" data-aco-load="1">▶ Muat Live CCTV ACO</button>
                        <?php if ($showOpen) : ?>
                            <a class="pa-aco-ext-link" href="<?php echo esc_url($acoUrl); ?>" target="_blank" rel="noopener noreferrer">Pantau di Tab Baru ↗</a>
                        <?php endif; ?>
                    </div>
                <?php else : ?>
                    <p class="pa-aco-cap" style="font-size:12px;opacity:.88;">Server tujuan membatasi penayangan di dalam bingkai halaman; silakan pantau langsung pada jendela baru.</p>
                    <div class="pa-aco-actions">
                        <a class="pa-aco-load-btn" href="<?php echo esc_url($acoUrl); ?>" target="_blank" rel="noopener noreferrer">Pantau CCTV ACO di Tab Baru ↗</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="pa-aco-livebar" hidden>
            <span class="pa-aco-live-pill"><span class="pa-aco-dot" aria-hidden="true"></span> Tayangan Live ACO aktif</span>
            <div class="pa-aco-live-acts">
                <a class="pa-aco-fallback-lnk" href="<?php echo esc_url($acoUrl); ?>" target="_blank" rel="noopener noreferrer">Tidak tampil? Buka di Tab Baru ↗</a>
                <button type="button" class="pa-aco-stop-btn" data-aco-stop="1">✕ Tutup Tayangan</button>
            </div>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
}
add_shortcode('pa_aco_channel', 'pa_sinova_render_aco_channel');

// 3c. Dashboard Jadwal Sidang Modern ([pa_sinova_schedule_dashboard] & alias [pa_sinova_sipp_slide])
function pa_sinova_render_schedule_dashboard(array $atts = array()): string {
    $cfg     = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $cfgAtts = shortcode_atts(array(
        'url'         => (string) ($cfg['sipp_slide_url'] ?? ''),
        'title'       => 'Jadwal Sidang',
        'height'      => '540',
        'default_tab' => (string) ($cfg['home_schedule_default_tab'] ?? 'auto'),
        'position'    => (string) ($cfg['home_schedule_position'] ?? 'after_hero'),
        'fit_mode'    => 'auto',
        'style'       => (string) ($cfg['schedule_style'] ?? 'classic'),
    ), $atts, 'pa_sinova_schedule_dashboard');

    $rawUrl   = trim((string) $cfgAtts['url']);
    $embedUrl = '';
    if ($rawUrl !== '') {
        if (function_exists('pa_sinova_sanitize_https_embed_url')) {
            $chk = pa_sinova_sanitize_https_embed_url($rawUrl);
            if ($chk['valid'] && $chk['url'] !== '') {
                $embedUrl = $chk['url'];
            }
        } else {
            $tmp = esc_url_raw($rawUrl, array('https'));
            if ($tmp !== '' && stripos($tmp, 'https://') === 0) {
                $embedUrl = $tmp;
            }
        }
    }

    $hasSipp   = ($embedUrl !== '');
    $defTabReq = sanitize_key((string) $cfgAtts['default_tab']);
    if ($defTabReq === 'sipp' && $hasSipp) {
        $activeTab = 'sipp';
    } elseif ($defTabReq === 'agenda') {
        $activeTab = 'agenda';
    } else {
        $activeTab = $hasSipp ? 'sipp' : 'agenda';
    }

    if (function_exists('pa_portal_maybe_schedule_sipp_web_sync')) {
        pa_portal_maybe_schedule_sipp_web_sync();
    }
    $sippRows = function_exists('pa_portal_fetch_sipp_hearings_today') ? pa_portal_fetch_sipp_hearings_today() : array();
    $isLiveDb = !empty($sippRows);
    $hearings = $isLiveDb ? $sippRows : (function_exists('pa_portal_get_records') ? pa_portal_get_records('jadwal', 6) : array());
    $totalH   = count($hearings);

    $satker      = function_exists('pa_sinova_satker_name') ? pa_sinova_satker_name() : (get_bloginfo('name') ?: 'Pengadilan Agama');
    $sippPortal  = trim((string) ($cfg['sipp_url'] ?? ''));
    $tzInfoSched = function_exists('pa_sinova_timezone_info') ? pa_sinova_timezone_info() : array('zone' => 'WIB', 'tz' => 'Asia/Jakarta');
    $tzZoneSched = $tzInfoSched['zone'] ?? 'WIB';
    $tzIdSched   = $tzInfoSched['tz'] ?? 'Asia/Jakarta';
    $hearingHrs  = trim((string) ($cfg['hearing_hours'] ?? ('Senin–Kamis 09.00 ' . $tzZoneSched . ' s.d. selesai')));
    $agendaUrl   = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('agenda-jadwal-persidangan') : home_url('/agenda-jadwal-persidangan/');
    $ghaibOn     = !function_exists('pa_sinova_is_ghaib_enabled') || pa_sinova_is_ghaib_enabled($cfg);
    $ghaibUrl    = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('panggilan-ghaib') : home_url('/panggilan-ghaib/');
    $heading     = trim((string) $cfgAtts['title']) ?: 'Jadwal Sidang';
    $fitModeReq  = sanitize_key((string) ($cfgAtts['fit_mode'] ?? 'auto'));
    $fitMode     = in_array($fitModeReq, array('auto', '100', '75', '60'), true) ? $fitModeReq : 'auto';
    $hasPtspTitle = (stripos($heading, 'PTSP') !== false);
    $liveBadgeText = $hasSipp ? ($hasPtspTitle ? 'LIVE PTSP' : 'LIVE SIPP') : 'AGENDA SIDANG';
    $displayHeading = $heading;
    if ($hasSipp) {
        $stripped = trim((string) preg_replace('/\s*(?:&|dan|\+)?\s*(?:\(\s*)?(?:Live\s+(?:SIPP|PTSP)|Monitor\s+SIPP)(?:\s*\))?\s*$/iu', '', $heading));
        $stripped = trim((string) preg_replace('/\s*[&+\-–—|:]+\s*$/u', '', $stripped));
        if ($stripped !== '') {
            $displayHeading = $stripped;
        }
    }
    $height      = max(320, min(900, (int) $cfgAtts['height']));
    $daysSched   = array('Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu');
    $monsSched   = array(1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
    try {
        $nowSched   = new DateTimeImmutable('now', new DateTimeZone($tzIdSched));
        $todayLabel = $daysSched[(int) $nowSched->format('w')] . ', ' . $nowSched->format('j') . ' ' . ($monsSched[(int) $nowSched->format('n')] ?? $nowSched->format('F')) . ' ' . $nowSched->format('Y');
    } catch (\Throwable $e) {
        $todayLabel = wp_date('j F Y');
    }
    $showAgendaTab = (!$hasSipp || $defTabReq === 'agenda');
    $uid           = 'pa-sched-' . substr(md5($embedUrl . $displayHeading . (string) $totalH), 0, 6);
    $isBelowFold   = in_array((string) $cfgAtts['position'], array('after_services', 'after_welcome'), true);
    $schedStyle    = sanitize_key((string) ($cfgAtts['style'] ?? 'classic'));
    if ($schedStyle === 'clean_feed') {
        $monShort = array(1 => 'JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES');
        try {
            $nowDt = new DateTimeImmutable('now', new DateTimeZone($tzIdSched));
            $dayN  = $nowDt->format('d');
            $monS  = $monShort[(int) $nowDt->format('n')] ?? strtoupper($nowDt->format('M'));
        } catch (\Throwable $e) {
            $dayN = wp_date('d');
            $monS = strtoupper(wp_date('M'));
        }
        $rowsList   = array_slice($hearings, 0, 24);
        $shouldLoop = count($rowsList) >= 4;
        $loopDur    = max(14, min(48, count($rowsList) * 4));
        ob_start();
        ?>
        <section class="pa-section-block pa-sched-feed-card<?php echo $isBelowFold ? ' pa-sched-below-fold' : ''; ?>" data-pa-sched-feed aria-label="Jadwal Sidang Hari Ini">
            <header class="pa-sf-head">
                <div class="pa-sf-head-l">
                    <span class="pa-sf-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="M8 14h4M8 18h7"/></svg>
                    </span>
                    <h2 class="pa-sf-title"><?php echo esc_html($displayHeading !== 'Jadwal Sidang' ? $displayHeading : 'Jadwal Sidang Hari Ini'); ?></h2>
                    <span class="pa-sf-count"><?php echo (int) $totalH; ?></span>
                </div>
                <div class="pa-sf-head-r">
                    <span class="pa-sf-date-lbl"><?php echo esc_html($todayLabel); ?></span>
                    <?php if ($hasSipp) : ?>
                        <a class="pa-sf-live-link" href="<?php echo esc_url($embedUrl); ?>" target="_blank" rel="noopener noreferrer">Layar Live ↗</a>
                    <?php endif; ?>
                </div>
            </header>

            <?php if (!empty($rowsList)) : ?>
                <div class="pa-sf-viewport" style="--pa-sf-dur:<?php echo (int) $loopDur; ?>s;">
                    <div class="pa-sf-track<?php echo $shouldLoop ? ' is-animated' : ''; ?>">
                        <?php
                        $passes = $shouldLoop ? 2 : 1;
                        for ($pass = 0; $pass < $passes; $pass++) :
                            foreach ($rowsList as $hr) :
                                $meta    = isset($hr['meta_json']) ? json_decode((string) $hr['meta_json'], true) : array();
                                $meta    = is_array($meta) ? $meta : array();
                                $nomor   = trim((string) ($hr['title'] ?? '-')) ?: '-';
                                $agendaT = trim((string) ($hr['subtitle'] ?? 'Persidangan')) ?: 'Persidangan';
                                $ruang   = trim((string) ($hr['category'] ?? 'Ruang Sidang')) ?: 'Ruang Sidang';
                                $jenis   = trim((string) ($meta['jenis'] ?? ($meta['klasifikasi'] ?? '')));
                                if ($jenis === '') {
                                    if (stripos($nomor, 'Pdt.P') !== false) {
                                        $jenis = 'Perkara Permohonan';
                                    } elseif (stripos($nomor, 'Pdt.G') !== false) {
                                        $jenis = 'Perkara Gugatan';
                                    } elseif (!empty($meta['jam'])) {
                                        $jenis = (string) $meta['jam'];
                                    } else {
                                        $jenis = 'Sidang Terjadwal';
                                    }
                                }
                                $evD = $dayN;
                                $evM = $monS;
                                $rawDt = trim((string) ($hr['event_date'] ?? ''));
                                if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $rawDt, $dm)) {
                                    $evD = $dm[3];
                                    $evM = $monShort[(int) $dm[2]] ?? $monS;
                                }
                        ?>
                            <div class="pa-sf-row"<?php echo $pass > 0 ? ' aria-hidden="true"' : ''; ?>>
                                <div class="pa-sf-datebadge">
                                    <strong><?php echo esc_html($evD); ?></strong>
                                    <span><?php echo esc_html($evM); ?></span>
                                </div>
                                <div class="pa-sf-main">
                                    <div class="pa-sf-main-top">
                                        <strong class="pa-sf-case"><?php echo esc_html($nomor); ?></strong>
                                        <span class="pa-sf-kind"><?php echo esc_html($jenis); ?></span>
                                    </div>
                                    <p class="pa-sf-agenda"><?php echo esc_html($agendaT); ?></p>
                                </div>
                                <span class="pa-sf-room"><?php echo esc_html($ruang); ?></span>
                            </div>
                        <?php
                            endforeach;
                        endfor;
                        ?>
                    </div>
                </div>
            <?php else : ?>
                <div class="pa-sf-empty">Belum ada jadwal persidangan terjadwal pada hari ini. Cek agenda melalui halaman <a href="<?php echo esc_url($agendaUrl); ?>">Semua Jadwal Sidang</a>.</div>
            <?php endif; ?>

            <footer class="pa-sf-foot">
                <a class="pa-sf-all" href="<?php echo esc_url($agendaUrl); ?>">
                    <span class="pa-sf-dot" aria-hidden="true"></span>
                    Semua Jadwal Sidang →
                </a>
                <?php if ($shouldLoop) : ?>
                    <button type="button" class="pa-sf-pause" data-pa-sf-toggle aria-pressed="false">Jeda</button>
                <?php endif; ?>
            </footer>
        </section>
        <?php
        return (string) ob_get_clean();
    }

    ob_start();
    ?>
    <section class="pa-section-block pa-sched-section<?php echo $isBelowFold ? ' pa-sched-below-fold' : ''; ?>" aria-label="Jadwal Persidangan Hari Ini">
        <div class="pa-sched-hub" data-pa-sched-hub>
            <div class="pa-sched-head">
                <div class="pa-sched-head-left">
                    <h2 class="pa-sched-title"><?php echo esc_html($displayHeading); ?></h2>
                    <span class="pa-sipp-live-badge"><span class="pa-sipp-live-dot" aria-hidden="true"></span><?php echo esc_html($liveBadgeText); ?></span>
                    <span class="pa-sched-date-pill"><?php echo esc_html($todayLabel); ?></span>
                </div>
                <div class="pa-sched-head-right">
                    <?php if ($hasSipp) : ?>
                        <?php if ($showAgendaTab) : ?>
                            <div class="pa-sched-tabs" role="tablist" aria-label="Mode Tampilan Jadwal Sidang">
                                <button type="button" role="tab" id="<?php echo esc_attr($uid . '-tab-sipp'); ?>" aria-controls="<?php echo esc_attr($uid . '-panel-sipp'); ?>" aria-selected="<?php echo $activeTab === 'sipp' ? 'true' : 'false'; ?>" tabindex="<?php echo $activeTab === 'sipp' ? '0' : '-1'; ?>" class="pa-sched-tab<?php echo $activeTab === 'sipp' ? ' is-active' : ''; ?>" data-sched-tab="sipp">Layar Live SIPP</button>
                                <button type="button" role="tab" id="<?php echo esc_attr($uid . '-tab-agenda'); ?>" aria-controls="<?php echo esc_attr($uid . '-panel-agenda'); ?>" aria-selected="<?php echo $activeTab === 'agenda' ? 'true' : 'false'; ?>" tabindex="<?php echo $activeTab === 'agenda' ? '0' : '-1'; ?>" class="pa-sched-tab<?php echo $activeTab === 'agenda' ? ' is-active' : ''; ?>" data-sched-tab="agenda">Agenda Terstruktur (<?php echo (int) $totalH; ?>)</button>
                            </div>
                        <?php endif; ?>
                        <a class="pa-sipp-btn-open" href="<?php echo esc_url($embedUrl); ?>" target="_blank" rel="noopener noreferrer">Layar Penuh &#8599;</a>
                    <?php else : ?>
                        <?php if ($ghaibOn) : $gLblBtn = function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label($cfg) : 'Panggilan Ghaib'; ?><a class="pa-sipp-btn-sec" href="<?php echo esc_url($ghaibUrl); ?>"><?php echo esc_html($gLblBtn); ?></a><?php endif; ?>
                        <a class="pa-sipp-btn-open" href="<?php echo esc_url($agendaUrl); ?>">Lihat Semua Jadwal →</a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($hasSipp) : ?>
            <div class="pa-sched-panel" role="tabpanel" id="<?php echo esc_attr($uid . '-panel-sipp'); ?>" aria-labelledby="<?php echo esc_attr($uid . '-tab-sipp'); ?>" data-sched-panel="sipp" <?php echo ($showAgendaTab && $activeTab !== 'sipp') ? 'hidden' : ''; ?>>
                <div class="pa-sipp-frame-wrap" data-sipp-fit="<?php echo esc_attr($fitMode); ?>" data-sipp-h="<?php echo (int) $height; ?>">
                    <div class="pa-sipp-facade" data-pa-sipp-facade>
                        <div class="pa-sipp-facade-inner">
                            <span class="pa-sipp-facade-badge">● <?php echo esc_html($liveBadgeText); ?></span>
                            <strong>Layar Jadwal Persidangan Real-Time</strong>
                            <p>Otomatis dimuat saat halaman digulir, atau klik tombol di bawah untuk membuka langsung.</p>
                            <button type="button" class="pa-sipp-facade-btn" data-pa-sipp-load>Muat Layar <?php echo esc_html($hasPtspTitle ? 'Live PTSP' : 'Live SIPP'); ?></button>
                        </div>
                    </div>
                    <iframe
                        class="pa-sipp-frame"
                        src="about:blank"
                        data-pa-defer-src="<?php echo esc_url($embedUrl); ?>"
                        title="<?php echo esc_attr($displayHeading . ' — ' . $satker); ?>"
                        loading="lazy"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allow="fullscreen"
                        style="height:clamp(300px, 52vh, <?php echo (int) $height; ?>px)"></iframe>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($showAgendaTab) : ?>
            <div class="pa-sched-panel pa-sched-agenda-panel" role="tabpanel" id="<?php echo esc_attr($uid . '-panel-agenda'); ?>" aria-labelledby="<?php echo esc_attr($hasSipp ? ($uid . '-tab-agenda') : $uid); ?>" data-sched-panel="agenda" <?php echo ($hasSipp && $activeTab !== 'agenda') ? 'hidden' : ''; ?>>
                <div class="pa-sched-kpi-strip">
                    <div class="pa-sched-kpi">
                        <span>Perkara Terjadwal</span>
                        <strong><?php echo (int) $totalH; ?> Perkara</strong>
                    </div>
                    <div class="pa-sched-kpi">
                        <span>Jam Persidangan</span>
                        <strong><?php echo esc_html($hearingHrs); ?></strong>
                    </div>
                    <div class="pa-sched-kpi">
                        <span>Sumber Informasi</span>
                        <strong><?php echo $isLiveDb ? 'Tersambung SIPP' : 'Data Operasional Portal'; ?></strong>
                    </div>
                </div>

                <?php if (!empty($hearings)) : ?>
                    <div class="pa-sched-cards">
                        <?php foreach (array_slice($hearings, 0, 6) as $hr) :
                            $meta    = isset($hr['meta_json']) ? json_decode((string) $hr['meta_json'], true) : array();
                            $jam     = (string) ($hr['jam'] ?? (is_array($meta) ? ($meta['jam'] ?? ('09.00 ' . $tzZoneSched)) : ('09.00 ' . $tzZoneSched)));
                            $ruang   = (string) ($hr['category'] ?? 'Ruang Sidang');
                            $nomor   = (string) ($hr['title'] ?? '-');
                            $agendaT = (string) ($hr['subtitle'] ?? 'Persidangan');
                        ?>
                            <article class="pa-sched-item">
                                <div class="pa-sched-item-top">
                                    <span class="pa-sched-time"><?php echo esc_html($jam); ?></span>
                                    <span class="pa-sched-room"><?php echo esc_html($ruang); ?></span>
                                </div>
                                <strong class="pa-sched-case"><?php echo esc_html($nomor); ?></strong>
                                <span class="pa-sched-agenda"><?php echo esc_html($agendaT); ?></span>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?>
                    <p class="pa-sched-empty">Belum ada jadwal persidangan terjadwal pada hari ini. Cek agenda lengkap melalui halaman Jadwal Sidang atau portal SIPP.</p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="pa-sipp-card-foot">
                <span>Sumber resmi: <strong><?php echo esc_html($satker); ?></strong> · Persidangan terbuka untuk umum sesuai ketentuan peradilan.</span>
                <div class="pa-sched-foot-links">
                    <a href="<?php echo esc_url($agendaUrl); ?>">Halaman Jadwal Sidang</a>
                    <?php if ($ghaibOn) : $gLblFoot = function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label($cfg) : 'Panggilan Ghaib'; ?>
                        <span aria-hidden="true">·</span>
                        <a href="<?php echo esc_url($ghaibUrl); ?>"><?php echo esc_html($gLblFoot); ?></a>
                    <?php endif; ?>
                    <?php if ($sippPortal !== '' && stripos($sippPortal, 'pa-contoh') === false) : ?>
                        <span aria-hidden="true">·</span>
                        <a href="<?php echo esc_url($sippPortal); ?>" target="_blank" rel="noopener noreferrer">Portal SIPP &#8599;</a>
                    <?php elseif ($hasSipp) : ?>
                        <span aria-hidden="true">·</span>
                        <a href="<?php echo esc_url($embedUrl); ?>" target="_blank" rel="noopener noreferrer">Buka Tab Baru &#8599;</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
}
add_shortcode('pa_sinova_schedule_dashboard', 'pa_sinova_render_schedule_dashboard');

function pa_sinova_render_sipp_slide_section(array $atts = array()): string {
    return pa_sinova_render_schedule_dashboard($atts);
}
add_shortcode('pa_sinova_sipp_slide', 'pa_sinova_render_sipp_slide_section');

function pa_sinova_clean_civic_icon(string $key): string {
    $map = array(
        'bar_chart'     => '<svg viewBox="0 0 36 36" fill="none" aria-hidden="true" focusable="false"><rect x="4" y="5" width="28" height="24" rx="5" fill="#ecfdf5" stroke="#056e4f" stroke-width="1.8"/><rect x="10" y="18" width="4" height="6" rx="1" fill="#056e4f"/><rect x="16" y="13" width="4" height="11" rx="1" fill="#d99316"/><rect x="22" y="10" width="4" height="14" rx="1" fill="#0f766e"/></svg>',
        'search_doc'    => '<svg viewBox="0 0 36 36" fill="none" aria-hidden="true" focusable="false"><path d="M8 5h12l6 6v19a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z" fill="#f0fdf9" stroke="#056e4f" stroke-width="1.8"/><path d="M20 5v6h6" stroke="#056e4f" stroke-width="1.8" stroke-linejoin="round"/><path d="M10 13h7M10 17h5" stroke="#0f766e" stroke-width="1.7" stroke-linecap="round"/><circle cx="20.5" cy="21.5" r="5" fill="#fffbeb" stroke="#d99316" stroke-width="2"/><path d="M24.2 25.2l3.8 3.8" stroke="#d99316" stroke-width="2.2" stroke-linecap="round"/></svg>',
        'ecourt_screen' => '<svg viewBox="0 0 36 36" fill="none" aria-hidden="true" focusable="false"><rect x="4" y="6" width="28" height="19" rx="3" fill="#ecfdf5" stroke="#056e4f" stroke-width="1.8"/><path d="M13 29h10M18 25v4" stroke="#056e4f" stroke-width="1.8" stroke-linecap="round"/><rect x="9" y="11" width="6" height="9" rx="1" fill="#ffffff" stroke="#0f766e" stroke-width="1.3"/><path d="M11 14h2M11 17h2" stroke="#d99316" stroke-width="1.6" stroke-linecap="round"/><path d="M19 13h8M19 16.5h6M19 20h4" stroke="#056e4f" stroke-width="1.7" stroke-linecap="round"/></svg>',
        'gavel_doc'     => '<svg viewBox="0 0 36 36" fill="none" aria-hidden="true" focusable="false"><rect x="7" y="9" width="18" height="21" rx="2.5" fill="#f0fdf9" stroke="#056e4f" stroke-width="1.8"/><path d="M11 16h10M11 20h10M11 24h6" stroke="#0f766e" stroke-width="1.6" stroke-linecap="round"/><path d="M21 5l6 6-3.2 3.2-6-6L21 5z" fill="#fbbf24" stroke="#92400e" stroke-width="1.5" stroke-linejoin="round"/><path d="M25.5 11.5l5 5" stroke="#92400e" stroke-width="2.2" stroke-linecap="round"/></svg>',
        'banknote_coin' => '<svg viewBox="0 0 36 36" fill="none" aria-hidden="true" focusable="false"><rect x="4" y="9" width="24" height="16" rx="3" fill="#ecfdf5" stroke="#056e4f" stroke-width="1.8"/><circle cx="15" cy="17" r="3.5" fill="#ffffff" stroke="#056e4f" stroke-width="1.6"/><circle cx="27" cy="24" r="5.5" fill="#f59e0b" stroke="#92400e" stroke-width="1.5"/><path d="M27 21.5v5M25 24h4" stroke="#ffffff" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'checklist_doc' => '<svg viewBox="0 0 36 36" fill="none" aria-hidden="true" focusable="false"><rect x="7" y="6" width="22" height="25" rx="3" fill="#f8fafc" stroke="#056e4f" stroke-width="1.8"/><rect x="13" y="3.5" width="10" height="4.5" rx="1.5" fill="#fbbf24" stroke="#056e4f" stroke-width="1.4"/><path d="M11.5 14.5l1.6 1.6 3-3M18.5 14.5h6M11.5 20.5l1.6 1.6 3-3M18.5 20.5h6M11.5 26h5" stroke="#056e4f" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'eac_badge'     => '<svg viewBox="0 0 42 36" fill="none" aria-hidden="true" focusable="false"><rect x="1" y="4" width="40" height="28" rx="7" fill="#f8fafc" stroke="#d5e6dc" stroke-width="1.2"/><text x="7.5" y="24" font-family="system-ui,sans-serif" font-weight="900" font-size="14" fill="#eab308">E</text><text x="15.5" y="24" font-family="system-ui,sans-serif" font-weight="900" font-size="15" fill="#047857">AC</text></svg>',
        'siwas_badge'   => '<svg viewBox="0 0 36 36" fill="none" aria-hidden="true" focusable="false"><circle cx="18" cy="18" r="15" fill="#eab308" stroke="#047857" stroke-width="2.2"/><circle cx="18" cy="18" r="10.5" fill="#047857"/><text x="18" y="20.5" text-anchor="middle" font-family="system-ui,sans-serif" font-weight="900" font-size="6.4" letter-spacing="0.4" fill="#fef08a">SIWAS</text></svg>',
    );
    $aliases = array(
        'calendar' => 'bar_chart',
        'monitor'  => 'ecourt_screen',
        'book'     => 'gavel_doc',
        'check'    => 'checklist_doc',
        'coin'     => 'banknote_coin',
        'bell'     => 'search_doc',
        'users'    => 'eac_badge',
        'message'  => 'siwas_badge',
    );
    $resolved = $map[$key] ?? ($map[$aliases[$key] ?? ''] ?? $map['checklist_doc']);
    return $resolved;
}

function pa_sinova_render_services_clean_civic(array $svcItems, string $title, string $svcSub, callable $u): string {
    $rawLower = strtolower(trim($title));
    $heading  = ($title === '' || $rawLower === 'layanan peradilan & informasi perkara' || $rawLower === 'pintasan layanan utama')
        ? ''
        : $title;
    ob_start();
    ?>
    <section class="pa-section-block pa-svc-clean-civic" aria-label="<?php echo esc_attr($title ?: 'Layanan Utama'); ?>">
        <?php if ($heading !== '') : ?>
            <div class="pa-scc-head">
                <h2><?php echo esc_html($heading); ?></h2>
                <?php if ($svcSub !== '') : ?><p><?php echo esc_html($svcSub); ?></p><?php endif; ?>
            </div>
        <?php endif; ?>
        <?php $sccSlice = array_values(array_filter(array_slice($svcItems, 0, 12), 'is_array')); ?>
        <div class="pa-scc-grid" data-svc-count="<?php echo count($sccSlice); ?>">
            <?php foreach ($sccSlice as $it) :
                $itUrlRaw = trim((string) ($it['url'] ?? ''));
                $itSlug   = sanitize_key((string) ($it['slug'] ?? ''));
                $itHref   = ($itUrlRaw !== '' && $itUrlRaw !== '#') ? $itUrlRaw : ($itSlug !== '' ? (string) $u($itSlug) : '#');
                $itTitle  = trim((string) ($it['title'] ?? 'Layanan'));
                $itTip    = trim((string) ($it['tip'] ?? '')) ?: trim((string) ($it['badge'] ?? 'Informasi resmi'));
                $itImg    = esc_url_raw(trim((string) ($it['image_url'] ?? '')), array('http', 'https'));
                $itIcoKey = sanitize_key((string) ($it['icon_key'] ?? 'checklist_doc'));
                $itBlank  = !empty($it['new_tab']);
            ?>
                <a class="pa-scc-card" href="<?php echo esc_url($itHref); ?>"<?php echo $itBlank ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                    <span class="pa-scc-icon" aria-hidden="true">
                        <?php if ($itImg !== '') : ?>
                            <img src="<?php echo esc_url($itImg); ?>" alt="" loading="lazy" decoding="async">
                        <?php else : ?>
                            <?php echo pa_sinova_clean_civic_icon($itIcoKey); ?>
                        <?php endif; ?>
                    </span>
                    <span class="pa-scc-text">
                        <strong><?php echo esc_html($itTitle); ?></strong>
                        <small><?php echo esc_html($itTip); ?></small>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
}

function pa_sinova_render_twotone_title(string $title): string {
    $clean = trim($title);
    if ($clean === '') {
        return '';
    }
    $words = preg_split('/\s+/u', $clean);
    if (!is_array($words) || count($words) < 3) {
        return esc_html($clean);
    }
    $splitIdx = (int) ceil(count($words) * 0.52);
    $head     = implode(' ', array_slice($words, 0, $splitIdx));
    $tail     = implode(' ', array_slice($words, $splitIdx));
    return esc_html($head) . ' <span class="pa-hp-gold">' . esc_html($tail) . '</span>';
}

function pa_sinova_render_services_floating_dock(array $svcItems, string $title, string $svcSub, callable $u): string {
    $dockItems = array_values(array_filter(array_slice($svcItems, 0, 8), 'is_array'));
    $dockCount = count($dockItems);
    ob_start();
    ?>
    <section class="pa-section-block pa-svc-floating-dock" aria-label="<?php echo esc_attr($title ?: 'Layanan Utama'); ?>">
        <div class="pa-sfd-grid" data-svc-count="<?php echo (int) $dockCount; ?>">
            <?php foreach ($dockItems as $it) :
                $itUrlRaw = trim((string) ($it['url'] ?? ''));
                $itSlug   = sanitize_key((string) ($it['slug'] ?? ''));
                $itHref   = ($itUrlRaw !== '' && $itUrlRaw !== '#') ? $itUrlRaw : ($itSlug !== '' ? (string) $u($itSlug) : '#');
                $itTitle  = trim((string) ($it['title'] ?? 'Layanan'));
                $itTip    = trim((string) ($it['tip'] ?? '')) ?: trim((string) ($it['badge'] ?? 'Akses layanan'));
                $itImg    = esc_url_raw(trim((string) ($it['image_url'] ?? '')), array('http', 'https'));
                $itIcoKey = sanitize_key((string) ($it['icon_key'] ?? 'checklist_doc'));
                $itBlank  = !empty($it['new_tab']);
            ?>
                <a class="pa-sfd-card" href="<?php echo esc_url($itHref); ?>"<?php echo $itBlank ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                    <span class="pa-sfd-top">
                        <span class="pa-sfd-icon" aria-hidden="true">
                            <?php if ($itImg !== '') : ?>
                                <img src="<?php echo esc_url($itImg); ?>" alt="" loading="lazy" decoding="async">
                            <?php else : ?>
                                <?php echo pa_sinova_clean_civic_icon($itIcoKey); ?>
                            <?php endif; ?>
                        </span>
                        <span class="pa-sfd-arrow" aria-hidden="true">&#8599;</span>
                    </span>
                    <span class="pa-sfd-text">
                        <strong><?php echo esc_html($itTitle); ?></strong>
                        <small><?php echo esc_html($itTip); ?></small>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
}

function pa_sinova_registry_svg_icon(string $key): string {
    $svgs = array(
        'courthouse' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 10h18"/><path d="M4 10L12 4l8 6"/><path d="M6 10v8M10 10v8M14 10v8M18 10v8"/><path d="M4 21h16"/><path d="M3 18h18"/></svg>',
        'ecourt'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="13" rx="1.5"/><path d="M8 21h8M12 17v4"/><path d="M8.5 10.5l2.2 2.2 4.8-4.7"/></svg>',
        'putusan'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 3.5h9.5L19 7v13.5H6z"/><path d="M15 3.5V7h4"/><path d="M9 11h6M9 14.5h6M9 18h4"/></svg>',
        'prosedur'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="4" width="16" height="16" rx="1.5"/><path d="M8 9h8M8 13h8M8 17h5"/></svg>',
        'panjar'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3v18"/><path d="M5 7h14"/><path d="M5 7l-2.5 5.5a3 3 0 0 0 5 0L5 7z"/><path d="M19 7l-2.5 5.5a3 3 0 0 0 5 0L19 7z"/><path d="M8 21h8"/></svg>',
        'prodeo'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3l7 3v5.5c0 4.5-3 8.1-7 9.5-4-1.4-7-5-7-9.5V6l7-3z"/><path d="M9.5 12.2l1.8 1.8 3.5-3.6"/></svg>',
        'ghaib'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 9a6 6 0 0 0-12 0c0 5-2 7-2 7h16s-2-2-2-7z"/><path d="M10 19a2.2 2.2 0 0 0 4 0"/></svg>',
        'ppid'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 5.5h16v11H9l-5 4v-15z"/><path d="M8.5 10h7M8.5 13h4.5"/></svg>',
        'default'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="4" width="16" height="16" rx="1.5"/><path d="M8 12h8M12 8v8"/></svg>',
    );
    return $svgs[$key] ?? $svgs['default'];
}

function pa_sinova_resolve_service_href(array $it, callable $u): string {
    $rawUrl = trim((string) ($it['url'] ?? ''));
    $slug   = sanitize_key((string) ($it['slug'] ?? ''));
    if ($rawUrl !== '' && $rawUrl !== '#') {
        return $rawUrl;
    }
    if ($slug !== '') {
        return (string) $u($slug);
    }
    return (string) home_url('/');
}

function pa_sinova_render_services_judicial_registry(array $svcItems, array $cfg, string $title, string $svcSub, callable $u): string {
    $satker  = trim((string) ($cfg['satker_name'] ?? '')) ?: (get_bloginfo('name') ?: 'Pengadilan Agama');
    $sippRaw = trim((string) ($cfg['sipp_url'] ?? ''));
    $hasSipp = ($sippRaw !== '' && strpos($sippRaw, 'pa-contoh.go.id') === false && preg_match('#^https?://#i', $sippRaw));

    $rawLower = strtolower(trim($title));
    $heading  = ($title === '' || $rawLower === 'layanan peradilan & informasi perkara' || $rawLower === 'pintasan layanan utama')
        ? 'Pintasan Layanan Utama'
        : $title;
    $subText  = ($svcSub === '' || $svcSub === 'Akses langsung layanan elektronik, informasi berperkara, dan transparansi')
        ? 'Akses layanan peradilan dengan mudah, cepat, dan transparan.'
        : $svcSub;

    $bySlug  = array();
    $extras  = array();
    $known   = array(
        'agenda-jadwal-persidangan',
        'e-court',
        'direktori-putusan',
        'prosedur-berperkara',
        'biaya-proses-berperkara',
        'biaya-prodeo',
        'panggilan-ghaib',
        'akses-informasi',
    );
    foreach ($svcItems as $it) {
        if (!is_array($it)) {
            continue;
        }
        $sl = sanitize_key((string) ($it['slug'] ?? ''));
        if ($sl !== '' && in_array($sl, $known, true) && !isset($bySlug[$sl])) {
            $bySlug[$sl] = $it;
        } else {
            $extras[] = $it;
        }
    }

    $jadwalItem = $bySlug['agenda-jadwal-persidangan'] ?? array('slug' => 'agenda-jadwal-persidangan', 'title' => 'Jadwal Sidang', 'tip' => '', 'url' => '', 'new_tab' => false);
    $jadwalUrl  = pa_sinova_resolve_service_href($jadwalItem, $u);
    $sippHref   = $hasSipp ? esc_url_raw($sippRaw, array('http', 'https')) : (string) $u('agenda-jadwal-persidangan');
    if ($sippHref === '') {
        $sippHref = $jadwalUrl;
    }

    $mkRow = static function (string $slug, string $defTitle, string $defDesc, string $icoKey) use (&$bySlug, $u): array {
        $it = $bySlug[$slug] ?? array('slug' => $slug, 'url' => '', 'title' => $defTitle, 'tip' => $defDesc, 'new_tab' => false);
        return array(
            'title'   => trim((string) ($it['title'] ?? '')) ?: $defTitle,
            'desc'    => trim((string) ($it['tip'] ?? '')) ?: $defDesc,
            'href'    => pa_sinova_resolve_service_href($it, $u),
            'new_tab' => !empty($it['new_tab']),
            'icon'    => pa_sinova_registry_svg_icon($icoKey),
        );
    };

    $ghaibRegOn  = !function_exists('pa_sinova_is_ghaib_enabled') || pa_sinova_is_ghaib_enabled($cfg);
    $ghaibRegLbl = function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label($cfg) : 'Panggilan Ghaib';
    $infoPubItems = array();
    if ($ghaibRegOn) {
        $infoPubItems[] = $mkRow('panggilan-ghaib', $ghaibRegLbl, 'Pengumuman relaas panggilan & pemberitahuan putusan pihak tidak diketahui alamatnya.', 'ghaib');
    }
    $infoPubItems[] = $mkRow('akses-informasi', 'PPID & Pengaduan', 'Permohonan informasi publik dan penyampaian pengaduan masyarakat.', 'ppid');

    $groups = array(
        array(
            'label' => 'Perkara Elektronik',
            'items' => array(
                $mkRow('e-court', 'Pendaftaran e-Court', 'Pendaftaran, pembayaran panjar virtual, dan persidangan elektronik.', 'ecourt'),
                $mkRow('direktori-putusan', 'Direktori Putusan', 'Salinan putusan resmi terpublikasi Mahkamah Agung RI.', 'putusan'),
            ),
        ),
        array(
            'label' => 'Panduan & Bantuan Hukum',
            'items' => array(
                $mkRow('prosedur-berperkara', 'Prosedur Berperkara', 'Persyaratan serta tahapan pengajuan gugatan dan permohonan.', 'prosedur'),
                $mkRow('biaya-proses-berperkara', 'Panjar & Radius Biaya', 'Keputusan panjar biaya perkara dan radius pemanggilan resmi.', 'panjar'),
                $mkRow('biaya-prodeo', 'Prodeo & Posbakum', 'Pembebasan biaya perkara dan layanan pos bantuan hukum.', 'prodeo'),
            ),
        ),
        array(
            'label' => 'Informasi Publik',
            'items' => $infoPubItems,
        ),
    );

    if (!empty($extras)) {
        $extraRows = array();
        foreach ($extras as $ex) {
            $exTitle = trim((string) ($ex['title'] ?? 'Layanan Tambahan'));
            if ($exTitle === '') {
                continue;
            }
            $exKey       = sanitize_key((string) ($ex['icon_key'] ?? 'default'));
            $extraRows[] = array(
                'title'   => $exTitle,
                'desc'    => trim((string) ($ex['tip'] ?? '')),
                'href'    => pa_sinova_resolve_service_href($ex, $u),
                'new_tab' => !empty($ex['new_tab']),
                'icon'    => pa_sinova_registry_svg_icon($exKey),
            );
        }
        if (!empty($extraRows)) {
            $groups[] = array('label' => 'Layanan Lainnya', 'items' => $extraRows);
        }
    }

    $ppidHref   = (string) $u('akses-informasi');
    $siwasHref  = (string) $u('layanan-pengaduan');
    $surveyHref = (string) $u('survei-pelayanan');

    ob_start();
    ?>
    <section class="pa-section-block pa-hg-flush pa-registry" aria-labelledby="pa-registry-title">
        <header class="pa-registry__heading">
            <div class="pa-registry__rule" aria-hidden="true"></div>
            <p class="pa-registry__eyebrow">Layanan Resmi &middot; <?php echo esc_html($satker); ?></p>
            <h2 id="pa-registry-title" class="pa-registry__title"><?php echo esc_html($heading); ?></h2>
            <p class="pa-registry__subtitle"><?php echo esc_html($subText); ?></p>
        </header>

        <div class="pa-registry__frame">
            <div class="pa-registry__featured">
                <div class="pa-registry__feat-pattern" aria-hidden="true"></div>
                <div class="pa-registry__feat-body">
                    <span class="pa-registry__feat-icon" aria-hidden="true"><?php echo pa_sinova_registry_svg_icon('courthouse'); ?></span>
                    <span class="pa-registry__feat-rule" aria-hidden="true"></span>
                    <span class="pa-registry__feat-kicker">Layanan Utama</span>
                    <h3 class="pa-registry__feat-title">Jadwal Sidang &amp; SIPP</h3>
                    <p class="pa-registry__feat-desc">Informasi persidangan dan penelusuran perkara.</p>
                </div>
                <div class="pa-registry__feat-links" aria-label="Tautan Jadwal Sidang dan SIPP">
                    <a class="pa-registry__feat-link" href="<?php echo esc_url($jadwalUrl); ?>"<?php echo !empty($jadwalItem['new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                        <span>Jadwal Sidang<?php if (!empty($jadwalItem['new_tab'])) : ?><span class="screen-reader-text"> (buka di tab baru)</span><?php endif; ?></span>
                        <span class="pa-registry__arrow" aria-hidden="true">&rarr;</span>
                    </a>
                    <a class="pa-registry__feat-link" href="<?php echo esc_url($sippHref); ?>"<?php echo $hasSipp ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                        <span>Penelusuran Perkara (SIPP)<?php if ($hasSipp) : ?><span class="screen-reader-text"> (buka di tab baru)</span><?php endif; ?></span>
                        <span class="pa-registry__arrow" aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>

            <div class="pa-registry__right">
                <nav class="pa-registry__directory" aria-label="Direktori Layanan Peradilan">
                    <?php foreach ($groups as $grp) : ?>
                        <div class="pa-registry__group">
                            <h3 class="pa-registry__group-label"><?php echo esc_html((string) $grp['label']); ?></h3>
                            <ul class="pa-registry__list">
                                <?php foreach ($grp['items'] as $row) : ?>
                                    <li>
                                        <a class="pa-registry__service" href="<?php echo esc_url((string) $row['href']); ?>"<?php echo !empty($row['new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                                            <span class="pa-registry__svc-icon" aria-hidden="true"><?php echo $row['icon']; ?></span>
                                            <span class="pa-registry__svc-body">
                                                <span class="pa-registry__svc-name"><?php echo esc_html((string) $row['title']); ?><?php if (!empty($row['new_tab'])) : ?><span class="screen-reader-text"> (buka di tab baru)</span><?php endif; ?></span>
                                                <?php if ((string) ($row['desc'] ?? '') !== '') : ?>
                                                    <span class="pa-registry__svc-desc"><?php echo esc_html((string) $row['desc']); ?></span>
                                                <?php endif; ?>
                                            </span>
                                            <span class="pa-registry__arrow" aria-hidden="true">&rarr;</span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </nav>
                <div class="pa-registry__utility" aria-label="Kanal Keterbukaan Informasi, Pengaduan, dan Survei">
                    <span class="pa-registry__utility-lbl">Kanal Publik:</span>
                    <a class="pa-registry__utility-link" href="<?php echo esc_url($ppidHref); ?>">Layanan PPID</a>
                    <a class="pa-registry__utility-link" href="<?php echo esc_url($siwasHref); ?>">Pengaduan &amp; SIWAS</a>
                    <a class="pa-registry__utility-link" href="<?php echo esc_url($surveyHref); ?>">Survei Kepuasan (SKM)</a>
                </div>
            </div>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
}

function pa_sinova_render_services_civic_ledger(array $svcItems, string $title, string $svcSub, callable $u): string {
    $rawLower = strtolower(trim($title));
    $heading  = ($title === '' || $rawLower === 'layanan peradilan & informasi perkara' || $rawLower === 'pintasan layanan utama')
        ? 'Pintasan Layanan Utama'
        : $title;
    $subText  = ($svcSub === '' || $svcSub === 'Akses langsung layanan elektronik, informasi berperkara, dan transparansi')
        ? 'Akses layanan peradilan dengan mudah, cepat, dan transparan.'
        : $svcSub;
    $iconMap  = array(
        'calendar'      => 'courthouse',
        'monitor'       => 'ecourt',
        'book'          => 'putusan',
        'check'         => 'prosedur',
        'coin'          => 'panjar',
        'bell'          => 'ghaib',
        'users'         => 'prodeo',
        'message'       => 'ppid',
        'bar_chart'     => 'courthouse',
        'search_doc'    => 'courthouse',
        'ecourt_screen' => 'ecourt',
        'gavel_doc'     => 'putusan',
        'banknote_coin' => 'panjar',
        'checklist_doc' => 'prosedur',
        'eac_badge'     => 'prodeo',
        'siwas_badge'   => 'ppid',
    );
    ob_start();
    ?>
    <section class="pa-section-block pa-hg-flush pa-ledger" aria-labelledby="pa-ledger-title">
        <header class="pa-ledger__head">
            <div>
                <div class="pa-ledger__rule" aria-hidden="true"></div>
                <h2 id="pa-ledger-title" class="pa-ledger__title"><?php echo esc_html($heading); ?></h2>
                <p class="pa-ledger__sub"><?php echo esc_html($subText); ?></p>
            </div>
            <span class="pa-ledger__count"><?php echo esc_html(sprintf('%02d Layanan Terpadu', count($svcItems))); ?></span>
        </header>
        <div class="pa-ledger__grid">
            <?php foreach (array_values($svcItems) as $idx => $it) :
                if (!is_array($it)) {
                    continue;
                }
                $href    = pa_sinova_resolve_service_href($it, $u);
                $itTitle = trim((string) ($it['title'] ?? 'Layanan')) ?: 'Layanan';
                $itDesc  = trim((string) ($it['tip'] ?? ''));
                $itBlank = !empty($it['new_tab']);
                $icoKey  = $iconMap[sanitize_key((string) ($it['icon_key'] ?? ''))] ?? 'default';
            ?>
                <a class="pa-ledger__row" href="<?php echo esc_url($href); ?>"<?php echo $itBlank ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                    <span class="pa-ledger__num" aria-hidden="true"><?php echo esc_html(sprintf('%02d', $idx + 1)); ?></span>
                    <span class="pa-ledger__icon" aria-hidden="true"><?php echo pa_sinova_registry_svg_icon($icoKey); ?></span>
                    <span class="pa-ledger__body">
                        <strong class="pa-ledger__name"><?php echo esc_html($itTitle); ?><?php if ($itBlank) : ?><span class="screen-reader-text"> (buka di tab baru)</span><?php endif; ?></strong>
                        <?php if ($itDesc !== '') : ?>
                            <span class="pa-ledger__desc"><?php echo esc_html($itDesc); ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="pa-ledger__arrow" aria-hidden="true">&rarr;</span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
}

// 3d. Shortcode [pa_sinova_beranda]: Beranda Dinamis Grid 12 Kolom (Drag & Resize di SINOVA Hub)
function pa_sinova_render_home_hero_or_slider(array $cfg, array $blk): string {
    $slides    = function_exists('pa_portal_get_records') ? pa_portal_get_records('slider', 5) : array();
    $kicker    = trim((string) ($cfg['home_hero_kicker'] ?? 'Zona Integritas WBK / WBBM · Keterbukaan Informasi Publik'));
    $heroTitle = trim((string) ($cfg['home_hero_title'] ?? 'Portal Keterbukaan Informasi & Layanan Peradilan'));
    $heroLead  = trim((string) ($cfg['home_hero_lead'] ?? ''));
    $u = static function (string $slug): string {
        return function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url($slug) : home_url('/' . $slug . '/');
    };

    $satker     = trim((string) ($cfg['satker_name'] ?? '')) ?: (get_bloginfo('name') ?: 'Pengadilan Agama');
    $rawHl      = (string) ($cfg['hero_layout'] ?? 'split');
    $heroLayout = function_exists('pa_sinova_normalize_hero_layout') ? pa_sinova_normalize_hero_layout($rawHl) : sanitize_key($rawHl);
    $heroPhoto  = trim((string) ($cfg['hero_photo_url'] ?? ''));
    if ($heroPhoto === '' && function_exists('pa_sinova_asset_url')) {
        $heroPhoto = pa_sinova_asset_url('dummy-gedung-pa.svg');
    }
    $bCfgH   = isset($blk['config']) && is_array($blk['config']) ? $blk['config'] : array();
    $hAuto   = isset($bCfgH['autoplay_sec']) ? max(0, min(15, (int) $bCfgH['autoplay_sec'])) : 5;

    if ($heroLayout === 'editorial_slider' || $heroLayout === 'panorama_dock') {
        $isPanorama = ($heroLayout === 'panorama_dock');
        $edSlides   = array();
        $resolveSlideLink = static function (string $raw): string {
            $clean = function_exists('pa_sinova_sanitize_hero_slide_link')
                ? pa_sinova_sanitize_hero_slide_link($raw)
                : esc_url_raw($raw, array('http', 'https'));
            if ($clean !== '' && strpos($clean, '/') === 0) {
                return home_url($clean);
            }
            return $clean;
        };
        if (!empty($bCfgH['slides']) && is_array($bCfgH['slides'])) {
            foreach ($bCfgH['slides'] as $sl) {
                if (!is_array($sl)) {
                    continue;
                }
                $sImg   = esc_url_raw(trim((string) ($sl['image_url'] ?? '')), array('http', 'https'));
                $sKick  = trim((string) ($sl['kicker'] ?? ''));
                $sTitle = trim((string) ($sl['title'] ?? ''));
                $sSub   = trim((string) ($sl['subtitle'] ?? ''));
                if ($sImg === '' && $sKick === '' && $sTitle === '' && $sSub === '') {
                    continue;
                }
                if ($sImg === '') {
                    $sImg = $heroPhoto;
                }
                $edSlides[] = array(
                    'image_url' => $sImg !== '' ? pa_sinova_optimize_local_image_url($sImg, 1440, 82) : '',
                    'kicker'    => $sKick ?: ('WEBSITE RESMI ' . strtoupper($satker)),
                    'title'     => $sTitle ?: $heroTitle,
                    'subtitle'  => $sSub ?: $heroLead,
                    'cta_label' => trim((string) ($sl['cta_label'] ?? '')) ?: 'Selengkapnya',
                    'link_url'  => $resolveSlideLink((string) ($sl['link_url'] ?? '')) ?: $u('agenda-jadwal-persidangan'),
                );
            }
        }
        if (empty($edSlides) && !empty($slides)) {
            foreach ($slides as $sl) {
                $m      = json_decode((string) ($sl['meta_json'] ?? ''), true);
                $sImg   = is_array($m) ? esc_url_raw((string) ($m['image_url'] ?? ''), array('http', 'https')) : '';
                if ($sImg === '') {
                    $sImg = $heroPhoto;
                }
                $edSlides[] = array(
                    'image_url' => $sImg !== '' ? pa_sinova_optimize_local_image_url($sImg, 1440, 82) : '',
                    'kicker'    => trim((string) ($sl['category'] ?: ('WEBSITE RESMI ' . strtoupper($satker)))),
                    'title'     => trim((string) ($sl['title'] ?? '')) ?: $heroTitle,
                    'subtitle'  => trim((string) ($sl['subtitle'] ?? '')),
                    'cta_label' => is_array($m) ? (trim((string) ($m['btn_label'] ?? '')) ?: 'Selengkapnya') : 'Selengkapnya',
                    'link_url'  => (is_array($m) ? $resolveSlideLink((string) ($m['btn_url'] ?? '')) : '') ?: $u('agenda-jadwal-persidangan'),
                );
            }
        }
        if (empty($edSlides)) {
            $optHero  = $heroPhoto !== '' ? pa_sinova_optimize_local_image_url($heroPhoto, 1440, 82) : '';
            $defSlides = function_exists('pa_sinova_default_editorial_slides')
                ? pa_sinova_default_editorial_slides($cfg)
                : array(
                    array(
                        'image_url' => '',
                        'kicker'    => 'WEBSITE RESMI ' . strtoupper($satker),
                        'title'     => $heroTitle ?: 'Pelayanan Peradilan Cepat, Transparan & Akuntabel',
                        'subtitle'  => $heroLead ?: 'Akses informasi jadwal persidangan, pendaftaran perkara secara elektronik (e-Court), dan keterbukaan informasi publik dalam satu portal.',
                        'cta_label' => 'Cek Jadwal Sidang',
                        'link_url'  => $u('agenda-jadwal-persidangan'),
                    ),
                );
            foreach ($defSlides as $ds) {
                $edSlides[] = array(
                    'image_url' => !empty($ds['image_url']) ? pa_sinova_optimize_local_image_url((string) $ds['image_url'], 1440, 82) : $optHero,
                    'kicker'    => (string) ($ds['kicker'] ?? ''),
                    'title'     => (string) ($ds['title'] ?? ''),
                    'subtitle'  => (string) ($ds['subtitle'] ?? ''),
                    'cta_label' => (string) ($ds['cta_label'] ?? 'Selengkapnya'),
                    'link_url'  => (string) ($ds['link_url'] ?? $u('agenda-jadwal-persidangan')),
                );
            }
        }
        ob_start();
        if ($isPanorama) :
            $firstKick = (string) ($edSlides[0]['kicker'] ?? ('WEBSITE RESMI ' . strtoupper($satker)));
        ?>
        <section class="pa-hero-editorial pa-hero-panorama" data-pa-hero-slider data-pa-panorama="1" data-autoplay="<?php echo (int) $hAuto; ?>" aria-label="Informasi utama portal">
            <div class="pa-hp-hud">
                <div class="pa-hp-hud-l">
                    <span class="pa-hp-live-dot" aria-hidden="true"></span>
                    <span class="pa-hp-hud-kicker" data-pa-hp-kicker><?php echo esc_html($firstKick); ?></span>
                </div>
                <div class="pa-hp-prog" aria-hidden="true">
                    <span class="pa-hp-prog-fill" style="--pa-hp-dur:<?php echo max(3, (int) ($hAuto ?: 6)); ?>s;"></span>
                </div>
                <span class="pa-hp-hud-court"><?php echo esc_html($satker); ?></span>
            </div>
            <svg class="pa-hp-waves" viewBox="0 0 1440 520" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                <path d="M-40,390 C280,290 560,470 920,340 C1180,250 1340,320 1490,280" fill="none" stroke="rgba(212,175,55,0.28)" stroke-width="1.35"/>
                <path d="M-40,435 C300,345 640,510 980,390 C1210,310 1360,365 1490,335" fill="none" stroke="rgba(167,243,208,0.18)" stroke-width="1.15"/>
                <path d="M-40,120 C340,210 680,40 1060,150 C1250,205 1370,130 1490,165" fill="none" stroke="rgba(255,255,255,0.12)" stroke-width="1.1"/>
            </svg>
            <div class="pa-he-slides">
                <?php foreach ($edSlides as $cIdx => $cs) :
                    $tagC  = ($cIdx === 0) ? 'h1' : 'h2';
                    $cImg  = trim((string) ($cs['image_url'] ?? ''));
                    $cLink = trim((string) ($cs['link_url'] ?? '')) ?: $u('agenda-jadwal-persidangan');
                    $ecUrl = $u('e-court');
                ?>
                    <article class="pa-he-slide<?php echo $cIdx === 0 ? ' is-active' : ''; ?>" data-hs-slide="<?php echo (int) $cIdx; ?>" data-hs-kicker="<?php echo esc_attr((string) $cs['kicker']); ?>" aria-hidden="<?php echo $cIdx === 0 ? 'false' : 'true'; ?>"<?php echo $cIdx > 0 ? ' hidden' : ''; ?>>
                        <?php if ($cImg !== '') : ?>
                            <img class="pa-he-bg" src="<?php echo esc_url($cImg); ?>" alt="" width="1440" height="520" <?php echo $cIdx === 0 ? 'fetchpriority="high"' : 'loading="lazy"'; ?> decoding="async">
                        <?php endif; ?>
                        <div class="pa-he-inner">
                            <div class="pa-he-copy">
                                <span class="pa-he-eyebrow pa-hp-pill"><?php echo esc_html((string) $cs['kicker']); ?></span>
                                <<?php echo $tagC; ?> class="pa-he-title pa-hp-title"><?php echo pa_sinova_render_twotone_title((string) $cs['title']); ?></<?php echo $tagC; ?>>
                                <?php if (!empty($cs['subtitle'])) : ?>
                                    <p class="pa-he-lead"><?php echo esc_html((string) $cs['subtitle']); ?></p>
                                <?php endif; ?>
                                <div class="pa-he-actions">
                                    <a class="pa-he-btn pa-hp-btn-gold" href="<?php echo esc_url($cLink); ?>"><?php echo esc_html((string) $cs['cta_label']); ?> <span aria-hidden="true">&rarr;</span></a>
                                    <?php if ($cIdx === 0 && $cLink !== $ecUrl) : ?>
                                        <a class="pa-he-btn-ghost" href="<?php echo esc_url($ecUrl); ?>">Pendaftaran e-Court</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if (count($edSlides) > 1) : ?>
                <div class="pa-he-controls pa-hp-controls">
                    <button type="button" class="pa-he-arrow" data-hs-dir="-1" aria-label="Slide sebelumnya">&lsaquo;</button>
                    <div class="pa-he-dots" role="group" aria-label="Pilih slide">
                        <?php foreach ($edSlides as $cIdx => $_cs) : ?>
                            <button type="button" class="pa-he-dot<?php echo $cIdx === 0 ? ' is-active' : ''; ?>" data-hs-to="<?php echo (int) $cIdx; ?>" aria-label="Slide <?php echo (int) ($cIdx + 1); ?>" aria-pressed="<?php echo $cIdx === 0 ? 'true' : 'false'; ?>"<?php echo $cIdx === 0 ? ' aria-current="true"' : ''; ?>></button>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="pa-he-arrow" data-hs-dir="1" aria-label="Slide berikutnya">&rsaquo;</button>
                </div>
            <?php endif; ?>
        </section>
        <?php else : ?>
        <section class="pa-hero-editorial" data-pa-hero-slider data-autoplay="<?php echo (int) $hAuto; ?>" aria-label="Informasi utama portal">
            <div class="pa-he-slides">
                <?php foreach ($edSlides as $cIdx => $cs) :
                    $tagC  = ($cIdx === 0) ? 'h1' : 'h2';
                    $cImg  = trim((string) ($cs['image_url'] ?? ''));
                    $cLink = trim((string) ($cs['link_url'] ?? '')) ?: $u('agenda-jadwal-persidangan');
                    $ecUrl = $u('e-court');
                ?>
                    <article class="pa-he-slide<?php echo $cIdx === 0 ? ' is-active' : ''; ?>" data-hs-slide="<?php echo (int) $cIdx; ?>" aria-hidden="<?php echo $cIdx === 0 ? 'false' : 'true'; ?>"<?php echo $cIdx > 0 ? ' hidden' : ''; ?>>
                        <?php if ($cImg !== '') : ?>
                            <img class="pa-he-bg" src="<?php echo esc_url($cImg); ?>" alt="" width="1440" height="540" <?php echo $cIdx === 0 ? 'fetchpriority="high"' : 'loading="lazy"'; ?> decoding="async">
                        <?php endif; ?>
                        <div class="pa-he-inner">
                            <div class="pa-he-copy">
                                <span class="pa-he-eyebrow"><?php echo esc_html((string) $cs['kicker']); ?></span>
                                <<?php echo $tagC; ?> class="pa-he-title"><?php echo esc_html((string) $cs['title']); ?></<?php echo $tagC; ?>>
                                <?php if (!empty($cs['subtitle'])) : ?>
                                    <p class="pa-he-lead"><?php echo esc_html((string) $cs['subtitle']); ?></p>
                                <?php endif; ?>
                                <div class="pa-he-actions">
                                    <a class="pa-he-btn" href="<?php echo esc_url($cLink); ?>"><?php echo esc_html((string) $cs['cta_label']); ?> <span aria-hidden="true">&rarr;</span></a>
                                    <?php if ($cIdx === 0 && $cLink !== $ecUrl) : ?>
                                        <a class="pa-he-btn-ghost" href="<?php echo esc_url($ecUrl); ?>">Pendaftaran e-Court</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if (count($edSlides) > 1) : ?>
                <div class="pa-he-controls">
                    <button type="button" class="pa-he-arrow" data-hs-dir="-1" aria-label="Slide sebelumnya">&lsaquo;</button>
                    <div class="pa-he-dots" role="group" aria-label="Pilih slide">
                        <?php foreach ($edSlides as $cIdx => $_cs) : ?>
                            <button type="button" class="pa-he-dot<?php echo $cIdx === 0 ? ' is-active' : ''; ?>" data-hs-to="<?php echo (int) $cIdx; ?>" aria-label="Slide <?php echo (int) ($cIdx + 1); ?>" aria-pressed="<?php echo $cIdx === 0 ? 'true' : 'false'; ?>"<?php echo $cIdx === 0 ? ' aria-current="true"' : ''; ?>></button>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="pa-he-arrow" data-hs-dir="1" aria-label="Slide berikutnya">&rsaquo;</button>
                </div>
            <?php endif; ?>
        </section>
        <?php endif;
        return (string) ob_get_clean();
    }

    if (!empty($slides)) {
        ob_start();
        ?>
        <section class="pa-hero-slider" data-pa-hero-slider aria-label="Slider Utama Portal">
            <div class="pa-hs-track">
                <?php foreach ($slides as $sIdx => $sl) :
                    $m      = json_decode((string) ($sl['meta_json'] ?? ''), true);
                    $img    = is_array($m) ? esc_url_raw((string) ($m['image_url'] ?? ''), array('http', 'https')) : '';
                    $btnUrl = is_array($m) ? esc_url_raw((string) ($m['btn_url'] ?? ''), array('http', 'https')) : '';
                    $btnLbl = is_array($m) ? trim((string) ($m['btn_label'] ?? 'Selengkapnya')) : 'Selengkapnya';
                    $sKick  = trim((string) ($sl['category'] ?: $kicker));
                    $tagH   = ($sIdx === 0) ? 'h1' : 'h2';
                ?>
                    <article class="pa-hs-slide<?php echo $sIdx === 0 ? ' is-active' : ''; ?>" data-hs-slide="<?php echo (int) $sIdx; ?>" aria-hidden="<?php echo $sIdx === 0 ? 'false' : 'true'; ?>" <?php echo $sIdx > 0 ? 'hidden' : ''; ?>>
                        <?php if ($img !== '') : ?>
                            <img class="pa-hs-bg" src="<?php echo esc_url($img); ?>" alt="" <?php echo $sIdx === 0 ? 'fetchpriority="high"' : 'loading="lazy"'; ?> decoding="async">
                        <?php endif; ?>
                        <div class="pa-hs-overlay">
                            <?php if ($sKick !== '') : ?><span class="pa-hero-kicker"><?php echo esc_html($sKick); ?></span><?php endif; ?>
                            <<?php echo $tagH; ?> class="pa-hero-title"><?php echo esc_html((string) $sl['title']); ?></<?php echo $tagH; ?>>
                            <?php if (!empty($sl['subtitle'])) : ?><p class="pa-hero-lead"><?php echo esc_html((string) $sl['subtitle']); ?></p><?php endif; ?>
                            <div class="pa-hero-actions">
                                <?php if ($btnUrl !== '') : ?>
                                    <a class="pa-btn-gold" href="<?php echo esc_url($btnUrl); ?>"><?php echo esc_html($btnLbl); ?></a>
                                <?php endif; ?>
                                <a class="pa-btn-outline" href="<?php echo esc_url($u('agenda-jadwal-persidangan')); ?>">Jadwal Sidang &amp; SIPP</a>
                                <a class="pa-btn-outline" href="<?php echo esc_url($u('e-court')); ?>">e-Court</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if (count($slides) > 1) : ?>
                <div class="pa-hs-controls">
                    <button type="button" class="pa-hs-nav" data-hs-dir="-1" aria-label="Slide sebelumnya">‹</button>
                    <div class="pa-hs-dots" role="group" aria-label="Pilih slide">
                        <?php foreach ($slides as $sIdx => $_s) : ?>
                            <button type="button" class="pa-hs-dot<?php echo $sIdx === 0 ? ' is-active' : ''; ?>" data-hs-to="<?php echo (int) $sIdx; ?>" aria-label="Slide <?php echo (int) ($sIdx + 1); ?>" aria-pressed="<?php echo $sIdx === 0 ? 'true' : 'false'; ?>"></button>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="pa-hs-nav" data-hs-dir="1" aria-label="Slide berikutnya">›</button>
                </div>
            <?php endif; ?>
        </section>
        <?php
        return (string) ob_get_clean();
    }

    $heroPattern   = sanitize_key((string) ($cfg['hero_pattern'] ?? 'islamic'));
    $validPatterns = function_exists('pa_sinova_hero_pattern_catalog')
        ? array_keys(pa_sinova_hero_pattern_catalog())
        : array('none', 'islamic', 'mihrab_gold', 'emerald_silk', 'judicial_marble', 'batik', 'nusantara_parang', 'songket', 'celestial_grid');
    if (!in_array($heroPattern, $validPatterns, true)) {
        $heroPattern = 'islamic';
    }
    $heroCap = trim((string) ($cfg['hero_photo_caption'] ?? ''));
    $hSlides = array();
    $homeHostLower = strtolower((string) parse_url(home_url('/'), PHP_URL_HOST));
    if (!empty($bCfgH['slides']) && is_array($bCfgH['slides'])) {
        foreach ($bCfgH['slides'] as $sl) {
            if (!is_array($sl)) {
                continue;
            }
            $sImg = esc_url_raw(trim((string) ($sl['image_url'] ?? '')), array('http', 'https'));
            if ($sImg === '') {
                continue;
            }
            $rawLnk = trim((string) ($sl['link_url'] ?? ''));
            $cleanLnk = function_exists('pa_sinova_sanitize_hero_slide_link')
                ? pa_sinova_sanitize_hero_slide_link($rawLnk)
                : esc_url_raw($rawLnk, array('http', 'https'));
            $isExtLnk = false;
            if ($cleanLnk !== '' && strpos($cleanLnk, '/') === 0) {
                $cleanLnk = home_url($cleanLnk);
            } elseif ($cleanLnk !== '') {
                $lnkHost  = strtolower((string) parse_url($cleanLnk, PHP_URL_HOST));
                $isExtLnk = ($lnkHost !== '' && $homeHostLower !== '' && $lnkHost !== $homeHostLower);
            }
            $hSlides[] = array(
                'image_url' => $sImg,
                'title'     => trim((string) ($sl['title'] ?? '')),
                'link_url'  => $cleanLnk,
                'is_ext'    => $isExtLnk,
            );
        }
    }

    ob_start();
    ?>
    <section class="pa-hero-banner<?php echo $heroLayout === 'split' ? ' is-split' : ''; ?>" data-pa-pattern="<?php echo esc_attr($heroPattern); ?>" aria-label="Portal Resmi Pengadilan Agama">
        <?php if ($heroLayout === 'split') : ?>
            <div class="pa-hero-split">
                <div class="pa-hero-content">
                    <?php if ($kicker !== '') : ?><span class="pa-hero-kicker"><?php echo esc_html($kicker); ?></span><?php endif; ?>
                    <h1 class="pa-hero-title"><?php echo esc_html($heroTitle); ?></h1>
                    <?php if ($heroLead !== '') : ?><p class="pa-hero-lead"><?php echo esc_html($heroLead); ?></p><?php endif; ?>
                    <div class="pa-hero-actions">
                        <a class="pa-btn-gold" href="<?php echo esc_url($u('agenda-jadwal-persidangan')); ?>" data-pa-tip="Agenda sidang harian &amp; SIPP">Jadwal Sidang &amp; SIPP</a>
                        <a class="pa-btn-outline" href="<?php echo esc_url($u('e-court')); ?>" data-pa-tip="Perkara elektronik">Layanan e-Court</a>
                        <a class="pa-btn-outline" href="<?php echo esc_url($u('direktori-putusan')); ?>" data-pa-tip="Putusan resmi MA RI">Direktori Putusan</a>
                        <a class="pa-btn-outline" href="<?php echo esc_url($u('survei-pelayanan')); ?>" data-pa-tip="SKM, SPAK, SPKP">Survei Pelayanan</a>
                    </div>
                </div>
                <?php if (count($hSlides) >= 2) : ?>
                    <div class="pa-hero-split-media pa-hero-split-slider" data-pa-hero-slider data-autoplay="<?php echo (int) $hAuto; ?>" aria-label="Slide Foto Gedung &amp; Informasi">
                        <div class="pa-hero-media-frame">
                            <?php foreach ($hSlides as $hsIdx => $hs) :
                                $hsAlt = $hs['title'] !== '' ? $hs['title'] : ('Gedung ' . $satker);
                            ?>
                                <figure class="pa-hsp-slide<?php echo $hsIdx === 0 ? ' is-active' : ''; ?>" data-hs-slide="<?php echo (int) $hsIdx; ?>" <?php echo $hsIdx > 0 ? 'hidden' : ''; ?>>
                                    <?php if ($hs['link_url'] !== '') : ?><a href="<?php echo esc_url($hs['link_url']); ?>"<?php echo !empty($hs['is_ext']) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php endif; ?>
                                    <img src="<?php echo esc_url(pa_sinova_optimize_local_image_url($hs['image_url'], 960, 80)); ?>" alt="<?php echo esc_attr($hsAlt); ?>" width="640" height="400" <?php echo $hsIdx === 0 ? 'fetchpriority="high" decoding="async"' : 'loading="lazy" decoding="async"'; ?>>
                                    <?php if ($hs['link_url'] !== '') : ?></a><?php endif; ?>
                                    <span class="pa-hero-media-badge">WBK / WBBM · KIP</span>
                                    <?php if ($hs['title'] !== '') : ?>
                                        <figcaption class="pa-hsp-cap"><?php echo esc_html($hs['title']); ?></figcaption>
                                    <?php endif; ?>
                                </figure>
                            <?php endforeach; ?>
                            <div class="pa-hs-controls pa-hsp-ctrls">
                                <button type="button" class="pa-hs-nav" data-hs-dir="-1" aria-label="Foto sebelumnya">‹</button>
                                <div class="pa-hs-dots" role="group" aria-label="Pilih foto hero">
                                    <?php foreach ($hSlides as $hsIdx => $_hs) : ?>
                                        <button type="button" class="pa-hs-dot<?php echo $hsIdx === 0 ? ' is-active' : ''; ?>" data-hs-to="<?php echo (int) $hsIdx; ?>" aria-label="Foto <?php echo (int) ($hsIdx + 1); ?>" aria-pressed="<?php echo $hsIdx === 0 ? 'true' : 'false'; ?>"></button>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" class="pa-hs-nav" data-hs-dir="1" aria-label="Foto berikutnya">›</button>
                            </div>
                        </div>
                        <?php if ($heroCap !== '') : ?>
                            <figcaption><?php echo esc_html($heroCap); ?></figcaption>
                        <?php endif; ?>
                    </div>
                <?php elseif (count($hSlides) === 1 || $heroPhoto !== '') :
                    $singleImg = count($hSlides) === 1 ? $hSlides[0]['image_url'] : $heroPhoto;
                    $singleImg = pa_sinova_optimize_local_image_url($singleImg, 960, 80);
                    $singleCap = (count($hSlides) === 1 && $hSlides[0]['title'] !== '') ? $hSlides[0]['title'] : $heroCap;
                    $singleLnk = count($hSlides) === 1 ? $hSlides[0]['link_url'] : '';
                    $singleExt = count($hSlides) === 1 && !empty($hSlides[0]['is_ext']);
                ?>
                    <figure class="pa-hero-split-media">
                        <div class="pa-hero-media-frame">
                            <?php if ($singleLnk !== '') : ?><a href="<?php echo esc_url($singleLnk); ?>"<?php echo $singleExt ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php endif; ?>
                            <img src="<?php echo esc_url($singleImg); ?>" alt="<?php echo esc_attr('Gedung ' . $satker); ?>" width="640" height="400" fetchpriority="high" decoding="async">
                            <?php if ($singleLnk !== '') : ?></a><?php endif; ?>
                            <span class="pa-hero-media-badge">WBK / WBBM · KIP</span>
                        </div>
                        <?php if ($singleCap !== '') : ?>
                            <figcaption><?php echo esc_html($singleCap); ?></figcaption>
                        <?php endif; ?>
                    </figure>
                <?php endif; ?>
            </div>
        <?php else : ?>
            <div class="pa-hero-content">
                <?php if ($kicker !== '') : ?><span class="pa-hero-kicker"><?php echo esc_html($kicker); ?></span><?php endif; ?>
                <h1 class="pa-hero-title"><?php echo esc_html($heroTitle); ?></h1>
                <?php if ($heroLead !== '') : ?><p class="pa-hero-lead"><?php echo esc_html($heroLead); ?></p><?php endif; ?>
                <div class="pa-hero-actions">
                    <a class="pa-btn-gold" href="<?php echo esc_url($u('agenda-jadwal-persidangan')); ?>" data-pa-tip="Agenda sidang harian &amp; SIPP">Jadwal Sidang &amp; SIPP</a>
                    <a class="pa-btn-outline" href="<?php echo esc_url($u('e-court')); ?>" data-pa-tip="Perkara elektronik">Layanan e-Court</a>
                    <a class="pa-btn-outline" href="<?php echo esc_url($u('direktori-putusan')); ?>" data-pa-tip="Putusan resmi MA RI">Direktori Putusan</a>
                    <a class="pa-btn-outline" href="<?php echo esc_url($u('survei-pelayanan')); ?>" data-pa-tip="SKM, SPAK, SPKP">Survei Pelayanan</a>
                </div>
            </div>
        <?php endif; ?>
    </section>
    <?php
    return (string) ob_get_clean();
}

function pa_ui_safe_shortcode(string $tag, string $shortcode): string {
    if (function_exists('pa_sinova_safe_shortcode')) {
        return pa_sinova_safe_shortcode($tag, $shortcode);
    }
    return (function_exists('shortcode_exists') && shortcode_exists($tag) && function_exists('do_shortcode'))
        ? (string) do_shortcode($shortcode)
        : '';
}

function pa_sinova_render_home_block_item(array $blk, array $cfg): string {
    $type  = (string) ($blk['type'] ?? '');
    $title = trim((string) ($blk['title'] ?? ''));
    $w     = max(2, min(12, (int) ($blk['w'] ?? 12)));
    $y     = max(1, (int) ($blk['y'] ?? 1));
    $bCfg  = isset($blk['config']) && is_array($blk['config']) ? $blk['config'] : array();
    $u     = static function (string $slug): string {
        return function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url($slug) : home_url('/' . $slug . '/');
    };

    if ($type === 'hero_slider') {
        return pa_sinova_render_home_hero_or_slider($cfg, $blk);
    }

    if ($type === 'kpi_bar') {
        return function_exists('pa_portal_render_kpi_bar') ? pa_portal_render_kpi_bar($title) : '';
    }

    if ($type === 'sipp_tracker') {
        return function_exists('pa_portal_render_sipp_tracker') ? pa_portal_render_sipp_tracker($title ?: 'Penelusuran Perkara Cepat (SIPP)', false) : '';
    }

    if ($type === 'inovasi') {
        $rawCnt = !empty($bCfg['count']) ? (int) $bCfg['count'] : (!empty($bCfg['limit']) ? (int) $bCfg['limit'] : 12);
        /* Auto-upgrade legacy v3.0-v3.2.6 default count=4 (tanpa count_custom) ke 12 agar inovasi > 4 tampil dalam slider */
        $cnt = ($rawCnt === 4 && empty($bCfg['count_custom'])) ? 12 : max(2, min(20, $rawCnt));
        return function_exists('pa_portal_render_inovasi_grid') ? pa_portal_render_inovasi_grid($title ?: 'Inovasi Layanan Unggulan', $cnt) : '';
    }

    if ($type === 'services') {
        $svcSub   = trim((string) ($bCfg['subtitle'] ?? 'Akses langsung layanan elektronik, informasi berperkara, dan transparansi')) ?: 'Akses langsung layanan elektronik, informasi berperkara, dan transparansi';
        $svgIcons = array(
            'calendar'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>',
            'monitor'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>',
            'book'          => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>',
            'check'         => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2.5 2.5 0 0 1 2-2h11"/></svg>',
            'coin'          => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v12M8 10h8M8 14h8"/></svg>',
            'bell'          => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
            'users'         => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/></svg>',
            'message'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
            'bar_chart'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>',
            'search_doc'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>',
            'ecourt_screen' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>',
            'gavel_doc'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 4l6 6-4 4-6-6 4-4z"/><path d="M4 20l7-7M10 14l4 4M2 20h10"/></svg>',
            'banknote_coin' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v12M8 10h8M8 14h8"/></svg>',
            'checklist_doc' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2.5 2.5 0 0 1 2-2h11"/></svg>',
            'eac_badge'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 15l2 2 4-4"/></svg>',
            'siwas_badge'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M12 8v4M12 16h.01"/></svg>',
            'star'          => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
        );
        $svcItems = (!empty($bCfg['items']) && is_array($bCfg['items'])) ? $bCfg['items'] : array();
        if (empty($svcItems)) {
            $svcItems = function_exists('pa_sinova_default_service_items') ? pa_sinova_default_service_items() : array(
                array('slug' => 'agenda-jadwal-persidangan', 'badge' => 'Persidangan', 'title' => 'Jadwal Sidang & SIPP', 'tip' => 'Status perkara & jadwal sidang harian', 'icon_key' => 'calendar'),
                array('slug' => 'e-court', 'badge' => 'Perkara Online', 'title' => 'Pendaftaran e-Court', 'tip' => 'Pendaftaran, panjar, & sidang elektronik', 'icon_key' => 'monitor'),
                array('slug' => 'direktori-putusan', 'badge' => 'Putusan Resmi', 'title' => 'Direktori Putusan', 'tip' => 'Salinan putusan resmi MA RI', 'icon_key' => 'book'),
                array('slug' => 'prosedur-berperkara', 'badge' => 'Panduan', 'title' => 'Prosedur Berperkara', 'tip' => 'Syarat & alur gugatan/permohonan', 'icon_key' => 'check'),
                array('slug' => 'biaya-proses-berperkara', 'badge' => 'Biaya Perkara', 'title' => 'Panjar & Radius Biaya', 'tip' => 'SK panjar biaya & radius panggilan', 'icon_key' => 'coin'),
                array('slug' => 'panggilan-ghaib', 'badge' => 'Pengumuman', 'title' => 'Panggilan Ghaib', 'tip' => 'Panggilan pihak tidak diketahui alamatnya', 'icon_key' => 'bell'),
                array('slug' => 'biaya-prodeo', 'badge' => 'Bantuan Hukum', 'title' => 'Prodeo & Posbakum', 'tip' => 'Pembebasan biaya & bantuan hukum', 'icon_key' => 'users'),
                array('slug' => 'akses-informasi', 'badge' => 'Layanan Publik', 'title' => 'PPID & Pengaduan', 'tip' => 'Layanan informasi publik & pengaduan', 'icon_key' => 'message'),
            );
        }
        if (function_exists('pa_sinova_is_ghaib_enabled') && !pa_sinova_is_ghaib_enabled($cfg)) {
            $svcItems = array_values(array_filter($svcItems, static function ($it) {
                if (!is_array($it)) {
                    return false;
                }
                $sl = sanitize_key((string) ($it['slug'] ?? ''));
                $lu = strtolower(trim((string) ($it['url'] ?? '')));
                return $sl !== 'panggilan-ghaib' && strpos($lu, '/panggilan-ghaib') === false;
            }));
        }
        $svcStyleRaw    = (string) (!empty($bCfg['services_style']) ? $bCfg['services_style'] : ($cfg['services_style'] ?? 'cards'));
        $validSvcStyles = function_exists('pa_sinova_services_style_catalog')
            ? array_keys(pa_sinova_services_style_catalog())
            : array('cards', 'judicial_registry', 'civic_ledger', 'emerald_band', 'dock_strip', 'editorial_list');
        $svcStyle       = in_array($svcStyleRaw, $validSvcStyles, true) ? $svcStyleRaw : 'cards';
        if ($svcStyle === 'judicial_registry') {
            return pa_sinova_render_services_judicial_registry($svcItems, $cfg, $title, $svcSub, $u);
        }
        if ($svcStyle === 'civic_ledger') {
            return pa_sinova_render_services_civic_ledger($svcItems, $title, $svcSub, $u);
        }
        if ($svcStyle === 'clean_civic') {
            return pa_sinova_render_services_clean_civic($svcItems, $title, $svcSub, $u);
        }
        if ($svcStyle === 'floating_dock') {
            return pa_sinova_render_services_floating_dock($svcItems, $title, $svcSub, $u);
        }
        $inlineDesc = in_array($svcStyle, array('emerald_band', 'editorial_list'), true);
        ob_start();
        ?>
        <section class="pa-section-block pa-hg-flush pa-svc-style-<?php echo esc_attr($svcStyle); ?>" aria-label="<?php echo esc_attr($title ?: 'Layanan Utama'); ?>">
            <h2 class="pa-starter-heading"><?php echo esc_html(strtoupper($title ?: 'LAYANAN PERADILAN & INFORMASI PERKARA')); ?> <span class="pa-hint-i" aria-hidden="true">i</span></h2>
            <p class="pa-starter-sub"><?php echo esc_html($svcSub); ?></p>
            <div class="pa-services-grid <?php echo $w <= 8 ? 'pa-services-grid-compact' : 'pa-services-grid-8'; ?>" data-svc-count="<?php echo count($svcItems); ?>">
                <?php foreach ($svcItems as $it) :
                    $itUrlRaw = trim((string) ($it['url'] ?? ''));
                    $itSlug   = sanitize_key((string) ($it['slug'] ?? ''));
                    $itHref   = $itUrlRaw !== '' ? $itUrlRaw : ($itSlug !== '' ? $u($itSlug) : '#');
                    $itTitle  = trim((string) ($it['title'] ?? 'Layanan'));
                    $itBadge  = trim((string) ($it['badge'] ?? 'Layanan'));
                    $itTip    = trim((string) ($it['tip'] ?? ''));
                    $itImg    = esc_url_raw(trim((string) ($it['image_url'] ?? '')), array('http', 'https'));
                    $itIcon   = (string) ($svgIcons[$it['icon_key'] ?? 'star'] ?? $svgIcons['star']);
                    $itBlank  = !empty($it['new_tab']);
                ?>
                    <a class="pa-service-card" href="<?php echo esc_url($itHref); ?>"<?php echo (!$inlineDesc && $itTip !== '') ? ' data-pa-tip="' . esc_attr($itTip) . '"' : ''; ?><?php echo $itBlank ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                        <div class="pa-svc-top">
                            <?php if ($itImg !== '') : ?>
                                <span class="pa-svc-icon has-img" aria-hidden="true"><img src="<?php echo esc_url($itImg); ?>" alt="" loading="lazy" decoding="async"></span>
                            <?php else : ?>
                                <span class="pa-svc-icon" aria-hidden="true"><?php echo $itIcon; ?></span>
                            <?php endif; ?>
                            <?php if ($itBadge !== '') : ?><span class="pa-svc-badge"><?php echo esc_html($itBadge); ?></span><?php endif; ?>
                        </div>
                        <div class="pa-svc-body">
                            <strong><?php echo esc_html($itTitle); ?></strong>
                            <?php if ($inlineDesc && $itTip !== '') : ?><small class="pa-svc-desc"><?php echo esc_html($itTip); ?></small><?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
        return (string) ob_get_clean();
    }

    if ($type === 'schedule') {
        $embedU   = !empty($bCfg['embed_url']) ? (string) $bCfg['embed_url'] : (string) ($cfg['sipp_slide_url'] ?? '');
        $defT     = !empty($bCfg['default_tab']) ? (string) $bCfg['default_tab'] : (string) ($cfg['home_schedule_default_tab'] ?? 'auto');
        $hPx      = !empty($bCfg['height']) ? (int) $bCfg['height'] : 480;
        $fitM     = !empty($bCfg['fit_mode']) ? (string) $bCfg['fit_mode'] : 'auto';
        $schStyle = !empty($bCfg['schedule_style']) ? (string) $bCfg['schedule_style'] : (string) ($cfg['schedule_style'] ?? 'classic');
        return pa_sinova_render_schedule_dashboard(array(
            'url'         => $embedU,
            'title'       => $title ?: 'Jadwal Sidang',
            'height'      => (string) $hPx,
            'default_tab' => $defT,
            'position'    => ($y <= 2) ? 'after_hero' : 'after_services',
            'fit_mode'    => $fitM,
            'style'       => $schStyle,
        ));
    }

    if ($type === 'stats') {
        $stStyle = !empty($bCfg['stats_style']) ? (string) $bCfg['stats_style'] : 'auto';
        return function_exists('pa_portal_render_stats_widget') ? pa_portal_render_stats_widget($title ?: 'Statistik Perkara', $w, $stStyle) : '';
    }

    if ($type === 'statistik_pegawai') {
        $spgTitle = $title ?: 'Statistik Aparatur & Pegawai';
        return pa_ui_safe_shortcode('pa_statistik_pegawai', '[pa_statistik_pegawai title="' . esc_attr($spgTitle) . '"]');
    }

    if ($type === 'announcements') {
        $lim     = !empty($bCfg['limit']) ? (int) $bCfg['limit'] : 5;
        $defTab  = (string) ($bCfg['ann_default_tab'] ?? ($bCfg['default_tab'] ?? ($cfg['announcements_default_tab'] ?? 'auto')));
        $tabOrd  = (string) ($bCfg['tab_order'] ?? ($cfg['announcements_tab_order'] ?? ''));
        $annOpts = array('default_tab' => $defTab, 'tab_order' => $tabOrd);
        if ($w <= 6 && function_exists('pa_portal_render_announcements_compact')) {
            $ghaibOnAnn  = !function_exists('pa_sinova_is_ghaib_enabled') || pa_sinova_is_ghaib_enabled($cfg);
            $ghaibLblAnn = function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label($cfg) : 'Panggilan Ghaib';
            $annHeading = ($title !== '' && ($ghaibOnAnn || $title !== 'Pengumuman & Panggilan Ghaib'))
                ? (($title === 'Pengumuman & Panggilan Ghaib' && $ghaibLblAnn !== 'Panggilan Ghaib') ? ('Pengumuman & ' . $ghaibLblAnn) : $title)
                : ($ghaibOnAnn ? ('Pengumuman & ' . $ghaibLblAnn) : 'Pengumuman Resmi');
            return pa_portal_render_announcements_compact($annHeading, $lim, $annOpts);
        }
        return pa_ui_safe_shortcode('pa_official_announcements', '[pa_official_announcements limit="' . $lim . '" title="' . esc_attr($title) . '" default_tab="' . esc_attr($defTab) . '" tab_order="' . esc_attr($tabOrd) . '"]');
    }

    if ($type === 'news' || $type === 'category_posts') {
        $isCatBlock = ($type === 'category_posts');
        $cnt     = !empty($bCfg['count']) ? max(1, min(12, (int) $bCfg['count'])) : 4;
        $szRaw   = (string) ($bCfg['card_size'] ?? 'auto');
        $sz      = in_array($szRaw, array('auto', 'compact', 'normal', 'large'), true) ? $szRaw : 'auto';
        $colsRaw = (string) ($bCfg['columns'] ?? 'auto');
        $cols    = in_array($colsRaw, array('auto', '2', '3', '4'), true) ? $colsRaw : 'auto';
        $nLayRaw = (string) ($bCfg['news_layout'] ?? 'grid');
        $nLay    = in_array($nLayRaw, array('grid', 'bento', 'magazine', 'list'), true) ? $nLayRaw : 'grid';
        $shEx    = ((string) ($bCfg['show_excerpt'] ?? '1') === '0') ? '0' : '1';
        $shDt    = ((string) ($bCfg['show_date'] ?? '1') === '0') ? '0' : '1';
        $shBg    = isset($bCfg['show_badge']) ? (((string) $bCfg['show_badge'] === '0') ? '0' : '1') : ($isCatBlock ? '1' : '0');
        $shMr    = ((string) ($bCfg['show_more'] ?? '1') === '0') ? '0' : '1';
        $catSlug = trim((string) ($bCfg['category_slug'] ?? ''));
        $excCat  = trim((string) ($bCfg['exclude_cat'] ?? ''));
        $ordRaw  = (string) ($bCfg['orderby'] ?? 'date');
        $ordBy   = in_array($ordRaw, array('date', 'modified', 'rand'), true) ? $ordRaw : 'date';
        $shTabs  = isset($bCfg['show_tabs']) ? sanitize_key((string) $bCfg['show_tabs']) : ($isCatBlock ? 'auto' : '0');
        $defTit  = $isCatBlock ? 'PUBLIKASI KATEGORI' : 'BERITA TERKINI SATKER';
        if ($isCatBlock && function_exists('pa_sinova_render_posts_collection')) {
            return pa_sinova_render_posts_collection(array(
                'category'            => $catSlug,
                'exclude_cat'         => $excCat,
                'count'               => $cnt,
                'size'                => $sz,
                'columns'             => $cols,
                'layout'              => $nLay,
                'show_excerpt'        => $shEx,
                'show_date'           => $shDt,
                'show_badge'          => $shBg,
                'show_more'           => $shMr,
                'show_tabs'           => $shTabs,
                'orderby'             => $ordBy,
                'title'               => $title ?: $defTit,
                'force_category_mode' => true,
                'empty_text'          => 'Belum ada publikasi pada kategori yang dipilih.',
            ));
        }
        $scTag = $isCatBlock ? 'pa_category_posts' : 'pa_sinova_latest_posts';
        return pa_ui_safe_shortcode(
            $scTag,
            '[' . $scTag
            . ' count="' . $cnt . '"'
            . ' size="' . esc_attr($sz) . '"'
            . ' columns="' . esc_attr($cols) . '"'
            . ' layout="' . esc_attr($nLay) . '"'
            . ' category="' . esc_attr($catSlug) . '"'
            . ' exclude_cat="' . esc_attr($excCat) . '"'
            . ' show_excerpt="' . esc_attr($shEx) . '"'
            . ' show_date="' . esc_attr($shDt) . '"'
            . ' show_badge="' . esc_attr($shBg) . '"'
            . ' show_more="' . esc_attr($shMr) . '"'
            . ' show_tabs="' . esc_attr($shTabs) . '"'
            . ' orderby="' . esc_attr($ordBy) . '"'
            . ' title="' . esc_attr($title ?: $defTit) . '"'
            . ']'
        );
    }

    if ($type === 'central_feeds') {
        $cLim   = !empty($bCfg['limit']) ? (int) $bCfg['limit'] : (!empty($bCfg['count']) ? (int) $bCfg['count'] : 3);
        $cStyle = (($bCfg['central_style'] ?? 'tabs') === 'tri_column') ? 'tri_column' : 'tabs';
        return pa_ui_safe_shortcode('pa_central_feeds', '[pa_central_feeds style="' . esc_attr($cStyle) . '" limit="' . $cLim . '" title="' . esc_attr($title ?: 'Kanal Peradilan Pusat') . '"]');
    }

    if ($type === 'articles') {
        $aCnt    = !empty($bCfg['count']) ? max(1, min(12, (int) $bCfg['count'])) : 6;
        $aLayRaw = (string) ($bCfg['article_layout'] ?? 'tabs');
        $aLay    = in_array($aLayRaw, array('tabs', 'grid', 'editorial', 'guide', 'list'), true) ? $aLayRaw : 'tabs';
        $aCat    = trim((string) ($bCfg['article_cat'] ?? 'artikel,edukasi,opini,tulisan-hukum'));
        $aFb     = ((string) ($bCfg['fallback_berita'] ?? '0') === '1') ? '1' : '0';
        return pa_ui_safe_shortcode('pa_sinova_articles', '[pa_sinova_articles count="' . $aCnt . '" layout="' . esc_attr($aLay) . '" category="' . esc_attr($aCat) . '" fallback_berita="' . esc_attr($aFb) . '" title="' . esc_attr($title ?: 'Pojok Edukasi & Artikel Hukum') . '"]');
    }

    if ($type === 'welcome') {
        $wCfTitle = trim((string) ($bCfg['cf_title'] ?? ''));
        $wCfSub   = trim((string) ($bCfg['cf_subtitle'] ?? ''));
        $wKick    = trim((string) ($bCfg['welcome_kicker'] ?? ''));
        return pa_ui_safe_shortcode(
            'pa_sinova_welcome_section',
            '[pa_sinova_welcome_section title="' . esc_attr($title) . '" cf_title="' . esc_attr($wCfTitle) . '" cf_subtitle="' . esc_attr($wCfSub) . '" welcome_kicker="' . esc_attr($wKick) . '"]'
        );
    }

    if ($type === 'zi') {
        $ziTitleAttr = trim((string) $title);
        $ziSubAttr   = trim((string) ($bCfg['subtitle'] ?? ''));
        return pa_ui_safe_shortcode('pa_sinova_zi_grid', '[pa_sinova_zi_grid title="' . esc_attr($ziTitleAttr) . '" subtitle="' . esc_attr($ziSubAttr) . '"]');
    }

    if ($type === 'survey') {
        $survPer   = trim((string) ($cfg['home_survey_period'] ?? 'Triwulan III')) ?: 'Triwulan III';
        $survGrade = trim((string) ($cfg['home_survey_grade'] ?? '★ Mutu A (Sangat Baik)')) ?: '★ Mutu A (Sangat Baik)';
        $survSkm   = trim((string) ($cfg['home_survey_skm'] ?? '4.00 / 4.00')) ?: '4.00 / 4.00';
        $survSpak  = trim((string) ($cfg['home_survey_spak'] ?? '4.00 / 4.00')) ?: '4.00 / 4.00';
        $survSpkp  = trim((string) ($cfg['home_survey_spkp'] ?? '4.00 / 4.00')) ?: '4.00 / 4.00';
        ob_start();
        ?>
        <section class="survey-panel pa-starter-survey" aria-label="<?php echo esc_attr($title ?: 'Indeks Pelayanan Publik'); ?>">
            <div class="survey-slider" aria-live="polite">
                <article class="survey-slide is-active" data-slide="0">
                    <div class="survey-head">
                        <span class="survey-pill"><?php echo esc_html($survGrade); ?></span>
                        <span class="survey-period-badge"><?php echo esc_html($survPer); ?></span>
                    </div>
                    <h3><?php echo esc_html($title ?: 'Indeks Pelayanan Publik'); ?></h3>
                    <div class="survey-cards">
                        <div class="survey-card"><strong>SKM</strong> <span>Kepuasan Masyarakat</span> <b><?php echo esc_html($survSkm); ?></b></div>
                        <div class="survey-card"><strong>SPAK</strong> <span>Persepsi Anti Korupsi</span> <b><?php echo esc_html($survSpak); ?></b></div>
                        <div class="survey-card"><strong>SPKP</strong> <span>Kualitas Pelayanan</span> <b><?php echo esc_html($survSpkp); ?></b></div>
                    </div>
                </article>
            </div>
            <div style="margin-top:14px;">
                <a class="pa-mk-btn" href="<?php echo esc_url($u('survei-pelayanan')); ?>">Laporan Survei →</a>
            </div>
        </section>
        <?php
        return (string) ob_get_clean();
    }

    if ($type === 'directory') {
        $dirSub   = trim((string) ($bCfg['subtitle'] ?? 'Laporan keuangan, kinerja, biaya perkara, dan survei pelayanan.')) ?: 'Laporan keuangan, kinerja, biaya perkara, dan survei pelayanan.';
        $dirItems = (!empty($bCfg['items']) && is_array($bCfg['items'])) ? $bCfg['items'] : array();
        if (empty($dirItems)) {
            $dirItems = function_exists('pa_sinova_default_directory_items') ? pa_sinova_default_directory_items() : array(
                array('slug' => 'lra', 'badge' => 'Keuangan', 'title' => 'Realisasi Anggaran (LRA)', 'tip' => 'Realisasi anggaran bulanan DIPA 01 & 04'),
                array('slug' => 'dipa', 'badge' => 'Anggaran', 'title' => 'Dokumen DIPA 01 & 04', 'tip' => 'Dokumen DIPA & realisasi tahunan'),
                array('slug' => 'biaya-perkara', 'badge' => 'Kepaniteraan', 'title' => 'Biaya Perkara (LIPA 7)', 'tip' => 'LIPA 7A, 7B, & 7C'),
                array('slug' => 'lkjip', 'badge' => 'Kinerja', 'title' => 'Laporan Kinerja (LKJiP)', 'tip' => 'Akuntabilitas kinerja instansi'),
                array('slug' => 'lhkpn', 'badge' => 'Kepatuhan', 'title' => 'Pelaporan LHKPN & ASN', 'tip' => 'Kepatuhan LHKPN pejabat'),
                array('slug' => 'survei-pelayanan', 'badge' => 'Survei', 'title' => 'Survei SKM/SPAK/SPKP', 'tip' => 'SKM, SPAK, & SPKP per triwulan'),
            );
        }
        ob_start();
        ?>
        <div class="pa-hub-shortcuts pa-hg-fullh">
            <div class="pa-hub-shortcuts-head">
                <h3><?php echo esc_html($title ?: 'Direktori Transparansi & Dokumen Publik'); ?> <span class="pa-hint-i" aria-hidden="true">i</span></h3>
                <p><?php echo esc_html($dirSub); ?></p>
            </div>
            <div class="pa-shortcut-grid">
                <?php foreach ($dirItems as $di) :
                    $diUrlRaw = trim((string) ($di['url'] ?? ''));
                    $diSlug   = sanitize_key((string) ($di['slug'] ?? ''));
                    $diHref   = $diUrlRaw !== '' ? $diUrlRaw : ($diSlug !== '' ? $u($diSlug) : '#');
                    $diTitle  = trim((string) ($di['title'] ?? 'Dokumen'));
                    $diBadge  = trim((string) ($di['badge'] ?? 'Dokumen'));
                    $diTip    = trim((string) ($di['tip'] ?? ''));
                    $diImg    = esc_url_raw(trim((string) ($di['image_url'] ?? '')), array('http', 'https'));
                    $diBlank  = !empty($di['new_tab']);
                ?>
                    <a class="pa-shortcut-item<?php echo $diImg !== '' ? ' has-thumb' : ''; ?>" href="<?php echo esc_url($diHref); ?>"<?php echo $diTip !== '' ? ' data-pa-tip="' . esc_attr($diTip) . '"' : ''; ?><?php echo $diBlank ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                        <?php if ($diImg !== '') : ?>
                            <img class="pa-sc-thumb" src="<?php echo esc_url($diImg); ?>" alt="" loading="lazy" decoding="async">
                        <?php endif; ?>
                        <div class="pa-sc-txt">
                            <?php if ($diBadge !== '') : ?><span><?php echo esc_html($diBadge); ?></span><?php endif; ?>
                            <strong><?php echo esc_html($diTitle); ?></strong>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    if ($type === 'videos') {
        $cnt = !empty($bCfg['count']) ? (int) $bCfg['count'] : 4;
        return pa_ui_safe_shortcode('pa_video_gallery', '[pa_video_gallery limit="' . $cnt . '" title="' . esc_attr($title ?: 'Galeri Video') . '"]');
    }

    if ($type === 'greetings') {
        $cnt = !empty($bCfg['count']) ? (int) $bCfg['count'] : 4;
        return pa_ui_safe_shortcode('pa_ucapan_board', '[pa_ucapan_board limit="' . $cnt . '" title="' . esc_attr($title ?: 'Ucapan & Belasungkawa') . '"]');
    }

    if ($type === 'dirput') {
        $cnt   = !empty($bCfg['count']) ? (int) $bCfg['count'] : (!empty($bCfg['limit']) ? (int) $bCfg['limit'] : 6);
        $ovUrl = !empty($bCfg['embed_url']) ? (string) $bCfg['embed_url'] : '';
        return function_exists('pa_portal_render_dirput_widget')
            ? pa_portal_render_dirput_widget($title ?: 'Direktori Putusan Terbaru', $cnt, $ovUrl)
            : '';
    }

    if ($type === 'sipp_perkara') {
        $cnt    = !empty($bCfg['limit']) ? (int) $bCfg['limit'] : (!empty($bCfg['count']) ? (int) $bCfg['count'] : 5);
        $tickOn = ((string) ($bCfg['ticker_scroll'] ?? '1') === '0') ? '0' : '1';
        return pa_ui_safe_shortcode('pa_sipp_list_perkara', '[pa_sipp_list_perkara limit="' . $cnt . '" ticker="' . $tickOn . '" title="' . esc_attr($title ?: 'Daftar Perkara Terbaru (Live SIPP)') . '"]');
    }

    if ($type === 'pimpinan_coverflow') {
        $cfCnt     = !empty($bCfg['count']) ? (int) $bCfg['count'] : (!empty($bCfg['limit']) ? (int) $bCfg['limit'] : (int) ($cfg['leader_coverflow_limit'] ?? 9));
        $cfSrc     = (string) ($bCfg['cf_source'] ?? 'pimpinan');
        $cfSub     = trim((string) ($bCfg['subtitle'] ?? '')) ?: trim((string) ($cfg['leader_coverflow_subtitle'] ?? ''));
        $cfTitle   = $title ?: (trim((string) ($cfg['leader_coverflow_title'] ?? '')) ?: 'Pimpinan Pengadilan Agama');
        $isCompact = ((string) ($bCfg['cf_compact'] ?? '0') === '1') || ((int) ($blk['w'] ?? 12) <= 6 && (string) ($bCfg['cf_compact'] ?? '') !== '0');
        return pa_sinova_render_pimpinan_coverflow(array(
            'source'   => $cfSrc,
            'limit'    => $cfCnt,
            'title'    => $cfTitle,
            'subtitle' => $cfSub,
            'compact'  => $isCompact ? '1' : '0',
        ));
    }

    if ($type === 'youtube_channel') {
        $ytSrc    = trim((string) ($bCfg['yt_source'] ?? ''));
        $ytLimit  = max(1, min(12, (int) ($bCfg['yt_limit'] ?? ($bCfg['limit'] ?? ($bCfg['count'] ?? 6)))));
        $ytManual = trim((string) ($bCfg['yt_manual'] ?? ''));
        $ytTitle  = $title ?: (string) ($cfg['youtube_section_title'] ?? 'Kanal YouTube & Playlist Satker');
        $ytNarrow = ((int) ($blk['w'] ?? 12) <= 6) ? '1' : '0';
        return pa_ui_safe_shortcode('pa_youtube_playlist', '[pa_youtube_playlist source="' . esc_attr($ytSrc) . '" limit="' . $ytLimit . '" manual="' . esc_attr($ytManual) . '" title="' . esc_attr($ytTitle) . '" narrow="' . $ytNarrow . '"]');
    }

    if ($type === 'aco_cctv') {
        return pa_sinova_render_aco_channel(array(
            'url'           => (string) ($bCfg['aco_url'] ?? ''),
            'title'         => $title ?: 'Access CCTV Online (ACO) Badilag',
            'subtitle'      => (string) ($bCfg['subtitle'] ?? ''),
            'height'        => (string) ((int) ($bCfg['height'] ?? 380)),
            'poster'        => (string) ($bCfg['poster_url'] ?? ''),
            'show_open_btn' => (string) ($bCfg['show_open_btn'] ?? '1'),
        ));
    }

    if ($type === 'kalender_kegiatan') {
        $cnt    = !empty($bCfg['limit']) ? (int) $bCfg['limit'] : (!empty($bCfg['count']) ? (int) $bCfg['count'] : 10);
        $layout = (!empty($bCfg['cal_layout']) && $bCfg['cal_layout'] === 'compact') ? 'compact' : (((int) ($blk['w'] ?? 12) <= 6) ? 'compact' : 'split');
        $cTitle = $title ?: 'Kalender Kegiatan & Agenda Satker';
        return pa_ui_safe_shortcode('pa_kalender_kegiatan', '[pa_kalender_kegiatan limit="' . $cnt . '" layout="' . esc_attr($layout) . '" title="' . esc_attr($cTitle) . '"]');
    }

    if ($type === 'social_feed') {
        $sfCnt   = !empty($bCfg['count']) ? (int) $bCfg['count'] : (!empty($bCfg['limit']) ? (int) $bCfg['limit'] : (int) ($cfg['social_feed_count'] ?? 4));
        $sfTitle = $title ?: (string) ($cfg['social_feed_title'] ?? 'Sorotan Media Sosial');
        return pa_ui_safe_shortcode('pa_social_feed', '[pa_social_feed count="' . $sfCnt . '" title="' . esc_attr($sfTitle) . '" force="1"]');
    }

    if ($type === 'iframe_embed') {
        $embedUrl = '';
        if (!empty($bCfg['embed_url']) && function_exists('pa_sinova_sanitize_https_embed_url')) {
            $ec = pa_sinova_sanitize_https_embed_url((string) $bCfg['embed_url']);
            if ($ec['valid'] && $ec['url'] !== '') {
                $embedUrl = $ec['url'];
            }
        }
        $eHeight = max(200, min(3000, (int) ($bCfg['height'] ?? 440)));
        $hMode   = (($bCfg['height_mode'] ?? 'fixed') === 'auto') ? 'auto' : 'fixed';
        $caption = trim((string) ($bCfg['caption'] ?? ''));
        $showFs  = (string) ($bCfg['show_fullscreen'] ?? '1') !== '0';
        ob_start();
        ?>
        <section class="pa-grid-panel pa-iframe-panel" aria-label="<?php echo esc_attr($title ?: 'Sematan Aplikasi'); ?>">
            <div class="pa-gp-head">
                <h2 class="pa-gp-title"><?php echo esc_html($title ?: 'Sematan Aplikasi'); ?></h2>
                <?php if ($embedUrl !== '' && $showFs) : ?>
                    <a class="pa-gp-more" href="<?php echo esc_url($embedUrl); ?>" target="_blank" rel="noopener noreferrer">Layar Penuh ↗</a>
                <?php endif; ?>
            </div>
            <?php if ($caption !== '') : ?>
                <p class="pa-iframe-cap"><?php echo esc_html($caption); ?></p>
            <?php endif; ?>
            <?php if ($embedUrl !== '') : ?>
                <?php if (function_exists('pa_sinova_render_smart_iframe')) : ?>
                    <?php echo pa_sinova_render_smart_iframe($embedUrl, $title ?: 'Sematan Iframe', $eHeight, false, $hMode); ?>
                <?php else : ?>
                    <div class="pa-sipp-frame-wrap" style="border-radius:10px;overflow:hidden;border:1px solid #d5e6dc;">
                        <iframe class="pa-sipp-frame" src="<?php echo esc_url($embedUrl); ?>" title="<?php echo esc_attr($title ?: 'Sematan Iframe'); ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="fullscreen" allowfullscreen<?php echo $hMode === 'auto' ? ' data-pa-iframe-auto="1" data-pa-fallback-h="' . (int) $eHeight . '"' : ''; ?> style="height:<?php echo (int) $eHeight; ?>px;"></iframe>
                    </div>
                <?php endif; ?>
            <?php else :
                if (!function_exists('is_user_logged_in') || !is_user_logged_in() || !function_exists('current_user_can') || !current_user_can('manage_options')) {
                    ob_end_clean();
                    return '';
                }
            ?>
                <p class="pa-sched-empty">Blok Sematan Iframe belum diisi (tersembunyi dari publik). <?php echo function_exists('pa_sinova_frontend_admin_tip') ? pa_sinova_frontend_admin_tip('Tempel URL sematan HTTPS pada Editor Grid Blok ini di SINOVA Hub → Tampilan Beranda.', 'homepage') : ''; ?></p>
            <?php endif; ?>
        </section>
        <?php
        return (string) ob_get_clean();
    }

    if ($type === 'image_banner') {
        $imgUrl  = esc_url_raw((string) ($bCfg['image_url'] ?? ''), array('http', 'https'));
        $imgAlt  = trim((string) ($bCfg['image_alt'] ?? ($bCfg['caption'] ?? $title)));
        $fit     = (($bCfg['image_fit'] ?? 'cover') === 'contain') ? 'contain' : 'cover';
        $maxH    = max(180, min(900, (int) ($bCfg['height'] ?? 360)));
        $linkUrl = esc_url_raw((string) ($bCfg['link_url'] ?? ''), array('http', 'https'));
        ob_start();
        ?>
        <section class="pa-grid-panel pa-image-panel" aria-label="<?php echo esc_attr($title ?: 'Gambar / Poster'); ?>">
            <?php if ($title !== '') : ?>
                <div class="pa-gp-head">
                    <h2 class="pa-gp-title"><?php echo esc_html($title); ?></h2>
                    <?php if ($linkUrl !== '') : ?>
                        <a class="pa-gp-more" href="<?php echo esc_url($linkUrl); ?>" target="_blank" rel="noopener noreferrer">Buka ↗</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($imgUrl !== '') : ?>
                <figure class="pa-image-banner-box">
                    <?php if ($linkUrl !== '') : ?><a href="<?php echo esc_url($linkUrl); ?>" target="_blank" rel="noopener noreferrer"><?php endif; ?>
                    <img src="<?php echo esc_url($imgUrl); ?>" alt="<?php echo esc_attr($imgAlt); ?>" style="max-height:<?php echo (int) $maxH; ?>px;object-fit:<?php echo esc_attr($fit); ?>;" loading="lazy" decoding="async">
                    <?php if ($linkUrl !== '') : ?></a><?php endif; ?>
                    <?php if (!empty($bCfg['caption'])) : ?>
                        <figcaption><?php echo esc_html((string) $bCfg['caption']); ?></figcaption>
                    <?php endif; ?>
                </figure>
            <?php else :
                if (!function_exists('is_user_logged_in') || !is_user_logged_in() || !function_exists('current_user_can') || !current_user_can('manage_options')) {
                    ob_end_clean();
                    return '';
                }
            ?>
                <p class="pa-sched-empty">Blok Gambar / Poster belum diisi (tersembunyi dari publik). <?php echo function_exists('pa_sinova_frontend_admin_tip') ? pa_sinova_frontend_admin_tip('Pilih gambar melalui Media Library pada pengaturan blok Gambar ini di SINOVA Hub → Tampilan Beranda.', 'homepage') : ''; ?></p>
            <?php endif; ?>
        </section>
        <?php
        return (string) ob_get_clean();
    }

    if ($type === 'photo_slider') {
        $srcMode = (($bCfg['slide_source'] ?? 'custom') === 'records') ? 'records' : 'custom';
        $slides  = array();
        if ($srcMode === 'custom' && !empty($bCfg['slides']) && is_array($bCfg['slides'])) {
            foreach ($bCfg['slides'] as $sl) {
                $su = esc_url_raw((string) ($sl['image_url'] ?? ''), array('http', 'https'));
                if ($su === '') {
                    continue;
                }
                $slides[] = array(
                    'image_url' => $su,
                    'title'     => (string) ($sl['title'] ?? ''),
                    'link_url'  => esc_url_raw((string) ($sl['link_url'] ?? ''), array('http', 'https')),
                );
            }
        } elseif ($srcMode === 'records' && function_exists('pa_portal_get_records')) {
            foreach (pa_portal_get_records('slider', 8) as $sr) {
                $sm = json_decode((string) ($sr['meta_json'] ?? ''), true);
                $su = is_array($sm) ? esc_url_raw((string) ($sm['image_url'] ?? ''), array('http', 'https')) : '';
                if ($su === '') {
                    continue;
                }
                $slides[] = array(
                    'image_url' => $su,
                    'title'     => (string) ($sr['title'] ?? ''),
                    'link_url'  => is_array($sm) ? esc_url_raw((string) ($sm['btn_url'] ?? ''), array('http', 'https')) : '',
                );
            }
        }
        $slH   = max(220, min(720, (int) ($bCfg['height'] ?? 360)));
        $autoS = max(0, min(15, (int) ($bCfg['autoplay_sec'] ?? 5)));
        ob_start();
        ?>
        <section class="pa-grid-panel pa-photo-slider-panel" aria-label="<?php echo esc_attr($title ?: 'Slider Gambar'); ?>">
            <?php if ($title !== '') : ?>
                <div class="pa-gp-head"><h2 class="pa-gp-title"><?php echo esc_html($title); ?></h2></div>
            <?php endif; ?>
            <?php if (!empty($slides)) : ?>
                <div class="pa-photo-slider" data-pa-hero-slider data-autoplay="<?php echo (int) $autoS; ?>" style="--pa-ps-h:<?php echo (int) $slH; ?>px;">
                    <div class="pa-ps-track">
                        <?php foreach ($slides as $sIdx => $sl) : ?>
                            <article class="pa-ps-slide<?php echo $sIdx === 0 ? ' is-active' : ''; ?>" data-hs-slide="<?php echo (int) $sIdx; ?>" <?php echo $sIdx > 0 ? 'hidden' : ''; ?>>
                                <?php if ($sl['link_url'] !== '') : ?><a href="<?php echo esc_url($sl['link_url']); ?>" target="_blank" rel="noopener noreferrer"><?php endif; ?>
                                <img src="<?php echo esc_url($sl['image_url']); ?>" alt="<?php echo esc_attr($sl['title']); ?>" <?php echo $sIdx === 0 ? 'decoding="async"' : 'loading="lazy" decoding="async"'; ?>>
                                <?php if ($sl['title'] !== '') : ?>
                                    <div class="pa-ps-caption"><?php echo esc_html($sl['title']); ?></div>
                                <?php endif; ?>
                                <?php if ($sl['link_url'] !== '') : ?></a><?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <?php if (count($slides) > 1) : ?>
                        <div class="pa-hs-controls">
                            <button type="button" class="pa-hs-nav" data-hs-dir="-1" aria-label="Slide sebelumnya">‹</button>
                            <div class="pa-hs-dots" role="group" aria-label="Pilih slide">
                                <?php foreach ($slides as $sIdx => $_s) : ?>
                                    <button type="button" class="pa-hs-dot<?php echo $sIdx === 0 ? ' is-active' : ''; ?>" data-hs-to="<?php echo (int) $sIdx; ?>" aria-label="Slide <?php echo (int) ($sIdx + 1); ?>" aria-pressed="<?php echo $sIdx === 0 ? 'true' : 'false'; ?>"></button>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="pa-hs-nav" data-hs-dir="1" aria-label="Slide berikutnya">›</button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else :
                if (!function_exists('is_user_logged_in') || !is_user_logged_in() || !function_exists('current_user_can') || !current_user_can('manage_options')) {
                    ob_end_clean();
                    return '';
                }
            ?>
                <p class="pa-sched-empty">Blok Slider Gambar belum diisi (tersembunyi dari publik). <?php echo function_exists('pa_sinova_frontend_admin_tip') ? pa_sinova_frontend_admin_tip('Tambahkan gambar slide pada pengaturan blok Slider Gambar di SINOVA Hub → Tampilan Beranda.', 'homepage') : ''; ?></p>
            <?php endif; ?>
        </section>
        <?php
        return (string) ob_get_clean();
    }

    if ($type === 'custom') {
        $embedUrl = '';
        if (!empty($bCfg['embed_url']) && function_exists('pa_sinova_sanitize_https_embed_url')) {
            $ec = pa_sinova_sanitize_https_embed_url((string) $bCfg['embed_url']);
            if ($ec['valid'] && $ec['url'] !== '') {
                $embedUrl = $ec['url'];
            }
        }
        $eHeight = max(200, min(3000, (int) ($bCfg['height'] ?? 420)));
        $hMode   = (($bCfg['height_mode'] ?? 'fixed') === 'auto') ? 'auto' : 'fixed';
        $body    = (string) ($bCfg['body'] ?? '');
        $ctaLbl  = trim((string) ($bCfg['cta_label'] ?? ''));
        $ctaUrl  = esc_url_raw((string) ($bCfg['cta_url'] ?? ''), array('http', 'https'));
        ob_start();
        ?>
        <section class="pa-grid-panel pa-custom-panel" aria-label="<?php echo esc_attr($title ?: 'Informasi Tambahan'); ?>">
            <div class="pa-gp-head">
                <h2 class="pa-gp-title"><?php echo esc_html($title ?: 'Informasi'); ?></h2>
                <?php if ($ctaUrl !== '' && $ctaLbl !== '') : ?>
                    <a class="pa-gp-more" href="<?php echo esc_url($ctaUrl); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($ctaLbl); ?> ↗</a>
                <?php elseif ($embedUrl !== '') : ?>
                    <a class="pa-gp-more" href="<?php echo esc_url($embedUrl); ?>" target="_blank" rel="noopener noreferrer">Layar Penuh ↗</a>
                <?php endif; ?>
            </div>
            <?php if ($body !== '') :
                $bodyOut = function_exists('pa_sinova_convert_https_iframes_to_shortcode')
                    ? pa_sinova_convert_https_iframes_to_shortcode($body)
                    : $body;
                $isRawHtml = !empty($bCfg['raw_html']);
            ?>
                <div class="pa-custom-body"><?php echo $isRawHtml ? do_shortcode($bodyOut) : do_shortcode(wp_kses_post(wpautop($bodyOut))); ?></div>
            <?php endif; ?>
            <?php if ($embedUrl !== '') : ?>
                <?php if (function_exists('pa_sinova_render_smart_iframe')) : ?>
                    <?php echo pa_sinova_render_smart_iframe($embedUrl, $title ?: 'Sematan Konten', $eHeight, false, $hMode); ?>
                <?php else : ?>
                    <div class="pa-sipp-frame-wrap" style="border-radius:10px;overflow:hidden;border:1px solid #d5e6dc;">
                        <iframe class="pa-sipp-frame" src="<?php echo esc_url($embedUrl); ?>" title="<?php echo esc_attr($title ?: 'Sematan Konten'); ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="fullscreen" allowfullscreen<?php echo $hMode === 'auto' ? ' data-pa-iframe-auto="1" data-pa-fallback-h="' . (int) $eHeight . '"' : ''; ?> style="height:<?php echo (int) $eHeight; ?>px;"></iframe>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
        <?php
        return (string) ob_get_clean();
    }

    return '';
}

function pa_sinova_normalize_home_grid_slots(array $items): array {
    if (empty($items)) {
        return array();
    }
    usort($items, static function (array $a, array $b): int {
        return ($a['y'] !== $b['y']) ? ($a['y'] <=> $b['y']) : ($a['x'] <=> $b['x']);
    });

    $overlaps = static function (array $a, array $b): bool {
        return $a['x'] < ($b['x'] + $b['w'])
            && ($a['x'] + $a['w']) > $b['x']
            && $a['y'] < ($b['y'] + $b['h'])
            && ($a['y'] + $a['h']) > $b['y'];
    };

    $placed = array();
    foreach ($items as $item) {
        $safety = 0;
        while ($safety++ < 100) {
            $blocker = null;
            foreach ($placed as $p) {
                if ($overlaps($item, $p)) {
                    $blocker = $p;
                    break;
                }
            }
            if ($blocker === null) {
                break;
            }
            $item['y'] = $blocker['y'] + $blocker['h'];
        }
        $placed[] = $item;
    }

    $maxRow = 1;
    foreach ($placed as $p) {
        $maxRow = max($maxRow, $p['y'] + $p['h'] - 1);
    }
    for ($r = $maxRow; $r >= 1; $r--) {
        $covered = false;
        foreach ($placed as $p) {
            if ($p['y'] <= $r && $r < ($p['y'] + $p['h'])) {
                $covered = true;
                break;
            }
        }
        if (!$covered) {
            foreach ($placed as &$pRef) {
                if ($pRef['y'] > $r) {
                    $pRef['y']--;
                }
            }
            unset($pRef);
        }
    }

    return $placed;
}

function pa_sinova_render_beranda(): string {
    $cfg       = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $blocks    = function_exists('pa_sinova_get_home_blocks') ? pa_sinova_get_home_blocks() : array();
    $showTick  = (string) ($cfg['home_show_ticker'] ?? '1') !== '0';
    $tickLabel = trim((string) ($cfg['home_ticker_label'] ?? 'INFO LAYANAN')) ?: 'INFO LAYANAN';
    $tickerTxt = trim((string) ($cfg['home_ticker_text'] ?? ''));
    $tickLen   = function_exists('mb_strlen') ? mb_strlen($tickerTxt, 'UTF-8') : strlen($tickerTxt);
    $tickDur   = max(18, min(65, (int) round(max(40, $tickLen) * 0.24)));
    $ghaibOn       = !function_exists('pa_sinova_is_ghaib_enabled') || pa_sinova_is_ghaib_enabled($cfg);
    $ghaibTickLbl  = function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label($cfg) : 'Panggilan Ghaib';
    $tickerLinkUrl = function_exists('pa_sinova_resolve_page_url')
        ? pa_sinova_resolve_page_url($ghaibOn ? 'panggilan-ghaib' : 'pengumuman-resmi')
        : home_url($ghaibOn ? '/panggilan-ghaib/' : '/pengumuman-resmi/');
    $tickerLinkLbl = $ghaibOn ? ($ghaibTickLbl . ' →') : 'Pengumuman →';

    $slots              = array();
    $hasSocialFeedBlock = false;
    foreach ($blocks as $blk) {
        if (empty($blk['enabled'])) {
            continue;
        }
        if ((string) ($blk['type'] ?? '') === 'social_feed') {
            $hasSocialFeedBlock = true;
        }
        $html = pa_sinova_render_home_block_item($blk, $cfg);
        if ($html === '') {
            continue;
        }
        $w = max(2, min(12, (int) ($blk['w'] ?? 12)));
        $x = max(1, min(13 - $w, (int) ($blk['x'] ?? 1)));
        $y = max(1, min(40, (int) ($blk['y'] ?? 1)));
        $h = max(1, min(4, (int) ($blk['h'] ?? 1)));
        $slots[] = array(
            'x'          => $x,
            'y'          => $y,
            'w'          => $w,
            'h'          => $h,
            'html'       => $html,
            'narrow_cls' => ($w <= 6) ? ' pa-hg-narrow' : (($w <= 8) ? ' pa-hg-medium' : ' pa-hg-wide'),
        );
    }
    if (!$hasSocialFeedBlock && (string) ($cfg['social_feed_enabled'] ?? '0') === '1') {
        $sfFallbackHtml = pa_ui_safe_shortcode('pa_social_feed', '[pa_social_feed]');
        if ($sfFallbackHtml !== '') {
            $maxY = 1;
            foreach ($slots as $slTmp) {
                $maxY = max($maxY, $slTmp['y'] + $slTmp['h']);
            }
            $slots[] = array(
                'x'          => 1,
                'y'          => $maxY,
                'w'          => 12,
                'h'          => 1,
                'html'       => $sfFallbackHtml,
                'narrow_cls' => ' pa-hg-wide',
            );
        }
    }
    $slots = pa_sinova_normalize_home_grid_slots($slots);
    $curPresetSlug = function_exists('pa_sinova_normalize_theme_preset_key')
        ? pa_sinova_normalize_theme_preset_key((string) ($cfg['active_theme_preset'] ?? 'custom'))
        : sanitize_key((string) ($cfg['active_theme_preset'] ?? 'custom'));
    $isFomalhaut = ($curPresetSlug === 'fomalhaut' || (string) ($cfg['hero_layout'] ?? '') === 'panorama_dock');

    ob_start();
    ?>
    <div class="pa-starter-showcase<?php echo $isFomalhaut ? ' has-arch-rails' : ''; ?>">
        <?php if ($showTick && $tickerTxt !== '') : ?>
        <div class="pa-ticker-bar" role="region" aria-label="Informasi Terkini Layanan">
            <span class="pa-ticker-tag"><?php echo esc_html($tickLabel); ?></span>
            <div class="pa-ticker-viewport">
                <div class="pa-ticker-track" style="--pa-ticker-dur:<?php echo (int) $tickDur; ?>s;">
                    <span class="pa-ticker-text"><?php echo esc_html($tickerTxt); ?></span>
                    <span class="pa-ticker-text pa-ticker-dup" aria-hidden="true"><?php echo esc_html($tickerTxt); ?></span>
                </div>
            </div>
            <button type="button" class="pa-ticker-ctrl" aria-pressed="false" aria-label="Jeda teks berjalan" title="Jeda / Jalankan teks berjalan">⏸</button>
            <a class="pa-ticker-link" href="<?php echo esc_url($tickerLinkUrl); ?>"><?php echo esc_html($tickerLinkLbl); ?></a>
        </div>
        <?php endif; ?>

        <div class="pa-home-grid-12">
            <?php if ($isFomalhaut) : ?>
                <div class="pa-arch-rails" aria-hidden="true">
                    <svg class="pa-arch-rails-svg" viewBox="0 0 1240 1800" preserveAspectRatio="none" focusable="false">
                        <path class="pa-arch-rail-outer" d=""/>
                        <path class="pa-arch-rail-inner" d=""/>
                        <path class="pa-arch-rail-tracer is-gold" pathLength="1000" d=""/>
                        <path class="pa-arch-rail-tracer is-emerald" pathLength="1000" d=""/>
                    </svg>
                </div>
            <?php endif; ?>
            <?php foreach ($slots as $slot) : ?>
                <div class="pa-hg-slot<?php echo esc_attr($slot['narrow_cls']); ?>" style="--pa-gx:<?php echo (int) $slot['x']; ?>;--pa-gy:<?php echo (int) $slot['y']; ?>;--pa-gw:<?php echo (int) $slot['w']; ?>;--pa-gh:<?php echo (int) $slot['h']; ?>;">
                    <?php echo $slot['html']; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
}
add_shortcode('pa_sinova_beranda', 'pa_sinova_render_beranda');

// Kompatibilitas Beranda statis lama: sisipkan otomatis Dashboard Jadwal Sidang bila URL Slide SIPP diisi namun Beranda belum memakai [pa_sinova_beranda]
add_filter('the_content', static function ($content) {
    if (is_admin() || !is_front_page() || !is_main_query() || !in_the_loop() || pa_sinova_is_adoption_mode()) {
        return $content;
    }
    if (!is_string($content) || strpos($content, 'pa-sched-hub') !== false || strpos($content, 'pa-sipp-slide-section') !== false) {
        return $content;
    }
    $cfg = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    if ((string) ($cfg['home_schedule_position'] ?? 'after_hero') === 'hidden' || trim((string) ($cfg['sipp_slide_url'] ?? '')) === '') {
        return $content;
    }
    $html = pa_sinova_render_schedule_dashboard(array('position' => 'after_services'));
    if ($html === '') {
        return $content;
    }
    if (strpos($content, '<section class="pa-welcome-grid"') !== false) {
        return preg_replace('/<section class="pa-welcome-grid"/', $html . "\n" . '<section class="pa-welcome-grid"', $content, 1) ?: ($content . $html);
    }
    if (strpos($content, '<div class="pa-starter-showcase">') !== false) {
        return preg_replace('/<\/div>\s*$/', "\n" . $html . "\n</div>", $content, 1) ?: ($content . $html);
    }
    return $content . $html;
}, 25);

// Pengaman otomatis /laporan-tahunan/ bila isi DB masih memuat placeholder [LENGKAPI...] lama
add_filter('the_content', static function ($content) {
    if (is_admin() || !is_page('laporan-tahunan') || !is_main_query() || !in_the_loop()) {
        return $content;
    }
    if (!is_string($content) || stripos($content, '[LENGKAPI') === false || stripos($content, '[pa_sinova_docs') !== false) {
        return $content;
    }
    return pa_ui_safe_shortcode('pa_sinova_docs', '[pa_sinova_docs slug="laporan-tahunan"]');
}, 8);

// Pengaman otomatis /kalender-kegiatan/ bila isi halaman kosong atau masih memuat placeholder [LENGKAPI...]
add_filter('the_content', static function ($content) {
    if (is_admin() || !is_page('kalender-kegiatan') || !is_main_query() || !in_the_loop()) {
        return $content;
    }
    if (!is_string($content) || stripos($content, '[pa_kalender_kegiatan') !== false) {
        return $content;
    }
    $plain = trim(wp_strip_all_tags($content));
    if ($plain !== '' && stripos($content, '[LENGKAPI') === false) {
        return $content;
    }
    return pa_ui_safe_shortcode('pa_kalender_kegiatan', '[pa_kalender_kegiatan]');
}, 8);

// Pengaman otomatis /alamat-dan-kontak/ bila isi DB masih memuat placeholder [LENGKAPI...] lama
add_filter('the_content', static function ($content) {
    if (is_admin() || !is_page('alamat-dan-kontak') || !is_main_query() || !in_the_loop()) {
        return $content;
    }
    if (!is_string($content) || stripos($content, '[LENGKAPI') === false) {
        return $content;
    }
    $cfg     = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $address = trim((string) ($cfg['address'] ?? ''));
    $phone   = trim((string) ($cfg['phone'] ?? ''));
    $email   = trim((string) ($cfg['email'] ?? ''));
    if ($address === '' && $phone === '') {
        return $content;
    }
    $satker = function_exists('pa_sinova_satker_name') ? pa_sinova_satker_name() : (get_bloginfo('name') ?: 'Pengadilan Agama');
    $rows   = '<h2>Identitas &amp; Alamat Kantor</h2><p><strong>' . esc_html($satker) . '</strong></p><ul>';
    if ($address !== '') {
        $rows .= '<li><strong>Alamat:</strong> ' . esc_html($address) . '</li>';
    }
    if ($phone !== '') {
        $rows .= '<li><strong>Telepon / WhatsApp:</strong> ' . esc_html($phone) . '</li>';
    }
    if ($email !== '') {
        $rows .= '<li><strong>Email Resmi:</strong> ' . esc_html($email) . '</li>';
    }
    $rows .= '</ul>';
    return $rows;
}, 8);

// Filter privasi [LENGKAPI...] untuk masyarakat umum & panel pintasan 1-klik khusus Admin/Operator login
add_filter('the_content', static function ($content) {
    if (is_admin() || !is_page() || is_front_page() || !is_main_query() || !in_the_loop()) {
        return $content;
    }
    if (!is_string($content) || !function_exists('pa_sinova_transform_content_for_audience')) {
        return $content;
    }
    $post = get_post();
    return pa_sinova_transform_content_for_audience($content, ($post instanceof WP_Post) ? $post : null);
}, 14);

// Pintasan kontekstual 1-klik di WP Admin Bar frontend (khusus Admin/Operator login)
add_action('admin_bar_menu', static function ($wp_admin_bar) {
    if (is_admin() || !function_exists('pa_sinova_current_user_can_manage_portal')) {
        return;
    }
    if (is_front_page()) {
        if (!pa_sinova_current_user_can_manage_portal()) {
            return;
        }
        $wp_admin_bar->add_node(array(
            'id'    => 'pa-sinova-context-bar',
            'title' => '⚡ Kelola Beranda SINOVA',
            'href'  => admin_url('admin.php?page=pa-sinova-starter&tab=homepage'),
        ));
        return;
    }
    if (!is_page()) {
        return;
    }
    $post = get_post();
    if (!$post instanceof WP_Post || !pa_sinova_current_user_can_manage_portal((int) $post->ID)) {
        return;
    }
    if (!function_exists('pa_sinova_resolve_page_admin_shortcuts')) {
        return;
    }
    $sc = pa_sinova_resolve_page_admin_shortcuts($post);
    if (!empty($sc['primary']['url']) && !empty($sc['primary']['label'])) {
        $wp_admin_bar->add_node(array(
            'id'    => 'pa-sinova-context-bar',
            'title' => '⚡ ' . (string) $sc['primary']['label'],
            'href'  => (string) $sc['primary']['url'],
        ));
    }
}, 86);

// Pengaman tampilan publik halaman /direktori-putusan/ bila isi DB masih memuat placeholder [LENGKAPI...] lama
add_filter('the_content', static function ($content) {
    if (is_admin() || !is_page('direktori-putusan') || !is_main_query() || !in_the_loop()) {
        return $content;
    }
    if (!is_string($content) || stripos($content, '[LENGKAPI') === false) {
        return $content;
    }
    $cfg  = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $dir  = trim((string) ($cfg['direktori_url'] ?? ''));
    $norm = rtrim(strtolower($dir), '/');
    if ($dir === '' || $norm === 'https://putusan3.mahkamahagung.go.id' || $norm === 'http://putusan3.mahkamahagung.go.id') {
        return $content;
    }
    return pa_ui_safe_shortcode('pa_direktori_putusan', '[pa_direktori_putusan limit="10"]');
}, 15);

if (!function_exists('pa_sinova_resolve_category_terms')) {
    /**
     * Memetakan daftar slug/ID/nama kategori dipisah koma menjadi array term WP.
     */
    function pa_sinova_resolve_category_terms(string $rawList): array {
        $inIds   = array();
        $outIds  = array();
        $matched = array();
        foreach (array_filter(array_map('trim', explode(',', $rawList))) as $tok) {
            $isNeg = (strpos($tok, '-') === 0);
            $clean = ltrim($tok, '- ');
            if ($clean === '') {
                continue;
            }
            $term = null;
            if (ctype_digit($clean) && function_exists('get_category')) {
                $cand = get_category((int) $clean);
                if ($cand && !is_wp_error($cand)) {
                    $term = $cand;
                }
            }
            if (!$term && function_exists('get_category_by_slug')) {
                $cand = get_category_by_slug(sanitize_title($clean));
                if ($cand && !is_wp_error($cand)) {
                    $term = $cand;
                }
            }
            if (!$term && function_exists('get_term_by')) {
                $cand = get_term_by('name', $clean, 'category');
                if ($cand && !is_wp_error($cand)) {
                    $term = $cand;
                }
            }
            if ($term && !empty($term->term_id)) {
                $tid = (int) $term->term_id;
                if ($isNeg) {
                    $outIds[$tid] = $tid;
                } else {
                    $inIds[$tid]   = $tid;
                    $matched[$tid] = $term;
                }
            }
        }
        return array(
            'in'      => array_values($inIds),
            'not_in'  => array_values($outIds),
            'matched' => array_values($matched),
        );
    }
}

if (!function_exists('pa_sinova_render_posts_collection')) {
    /**
     * Helper bersama untuk merender koleksi berita/pos WordPress berdasarkan kategori atau berita terkini.
     */
    function pa_sinova_render_posts_collection(array $opts = array()): string {
        $count      = max(1, min(12, (int) ($opts['count'] ?? 4)));
        $sizeRaw    = (string) ($opts['size'] ?? 'auto');
        $sizeReq    = in_array($sizeRaw, array('auto', 'compact', 'normal', 'large'), true) ? $sizeRaw : 'auto';
        $colsRaw    = (string) ($opts['columns'] ?? 'auto');
        $cols       = in_array($colsRaw, array('auto', '2', '3', '4'), true) ? $colsRaw : 'auto';
        $layoutRaw  = (string) ($opts['layout'] ?? 'grid');
        $layout     = in_array($layoutRaw, array('grid', 'bento', 'magazine', 'list'), true) ? $layoutRaw : 'grid';
        $showEx     = ((string) ($opts['show_excerpt'] ?? '1') !== '0');
        $showDt     = ((string) ($opts['show_date'] ?? '1') !== '0');
        $showThumb  = ((string) ($opts['show_thumb'] ?? '1') !== '0');
        $showBadge  = ((string) ($opts['show_badge'] ?? '0') === '1');
        $showMore   = ((string) ($opts['show_more'] ?? '1') !== '0');
        $showHeader = ((string) ($opts['show_header'] ?? '1') !== '0');
        $ordRaw     = (string) ($opts['orderby'] ?? 'date');
        $orderBy    = in_array($ordRaw, array('date', 'modified', 'rand'), true) ? $ordRaw : 'date';
        $order      = (strtoupper((string) ($opts['order'] ?? 'DESC')) === 'ASC') ? 'ASC' : 'DESC';
        $catRaw     = trim((string) ($opts['category'] ?? ($opts['category_slug'] ?? '')));
        $excRaw     = trim((string) ($opts['exclude_cat'] ?? ''));
        $isCatMode  = ($catRaw !== '' || !empty($opts['force_category_mode']));
        $showTabs   = sanitize_key((string) ($opts['show_tabs'] ?? ($isCatMode ? 'auto' : '0')));
        $emptyText  = trim((string) ($opts['empty_text'] ?? ''));

        $catInfo    = pa_sinova_resolve_category_terms($catRaw);
        $excInfo    = pa_sinova_resolve_category_terms($excRaw);
        $hasBadCat  = ($catRaw !== '' && empty($catInfo['in']) && empty($catInfo['not_in']));
        $useTabs    = ($showTabs !== '0' && count($catInfo['matched']) >= 2);

        $heading    = trim((string) ($opts['title'] ?? ''));
        $primaryCat = (!empty($catInfo['matched']) && count($catInfo['matched']) === 1) ? $catInfo['matched'][0] : null;
        if ($heading === '') {
            if ($primaryCat && !empty($primaryCat->name)) {
                $heading = 'Kategori: ' . (string) $primaryCat->name;
            } else {
                $heading = $isCatMode ? 'PUBLIKASI KATEGORI' : 'BERITA TERKINI SATKER';
            }
        }
        $subtitle = trim((string) ($opts['subtitle'] ?? ''));
        if ($subtitle === '') {
            $subtitle = ($primaryCat && !empty($primaryCat->description))
                ? wp_trim_words(wp_strip_all_tags((string) $primaryCat->description), 16, '...')
                : ($isCatMode
                    ? 'Publikasi dan Informasi Terkini Berdasarkan Kategori Pilihan'
                    : 'Liputan Kegiatan, Inovasi, dan Publikasi Berita Satuan Kerja');
        }
        $allUrl = trim((string) ($opts['all_url'] ?? ''));
        if ($allUrl === '') {
            if ($primaryCat && function_exists('get_category_link')) {
                $catLink = get_category_link((int) $primaryCat->term_id);
                $allUrl  = is_string($catLink) ? $catLink : '';
            }
            if ($allUrl === '') {
                $allUrl = function_exists('pa_sinova_news_archive_url') ? pa_sinova_news_archive_url() : home_url('/?post_type=post');
            }
        }
        $allLabel = trim((string) ($opts['all_label'] ?? ''));
        if ($allLabel === '') {
            $allLabel = $primaryCat ? 'Lihat Semua ' . (string) $primaryCat->name . ' →' : 'Semua Berita →';
        }

        if ($hasBadCat) {
            return $emptyText !== ''
                ? '<div class="pa-news-empty-note">' . esc_html($emptyText) . '</div>'
                : '';
        }

        $qArgs = array(
            'post_type'           => 'post',
            'post_status'         => 'publish',
            'posts_per_page'      => $count,
            'orderby'             => $orderBy,
            'order'               => $order,
            'ignore_sticky_posts' => true,
        );
        if (!empty($catInfo['in'])) {
            $qArgs['category__in'] = $catInfo['in'];
        }
        $notIn = array_merge($catInfo['not_in'], $excInfo['in']);
        $fallbackExcludeAnn = false;
        if (!$isCatMode && empty($catInfo['in']) && $excRaw === '' && function_exists('get_category_by_slug')) {
            $annCat = get_category_by_slug('pengumuman');
            if ($annCat && !is_wp_error($annCat)) {
                $notIn[] = (int) $annCat->term_id;
                $fallbackExcludeAnn = true;
            }
        }
        if (!empty($notIn)) {
            $qArgs['category__not_in'] = array_values(array_unique(array_map('intval', $notIn)));
        }

        $tabTerms = array();
        if ($useTabs) {
            $postPool = array();
            $tabTerms = array_slice($catInfo['matched'], 0, 6);
            $perCat   = max(2, min(6, $count));
            foreach ($tabTerms as $tTerm) {
                $tArgs = $qArgs;
                $tArgs['posts_per_page'] = $perCat;
                $tArgs['category__in']   = array((int) $tTerm->term_id);
                foreach ((array) get_posts($tArgs) as $tp) {
                    if (is_object($tp) && !empty($tp->ID)) {
                        $postPool[(int) $tp->ID] = $tp;
                    }
                }
            }
            if (!empty($postPool)) {
                $posts = array_values($postPool);
                if ($orderBy === 'date' || $orderBy === 'modified') {
                    usort($posts, static function ($a, $b) use ($orderBy, $order) {
                        $ka = $orderBy === 'modified' ? (string) $a->post_modified : (string) $a->post_date;
                        $kb = $orderBy === 'modified' ? (string) $b->post_modified : (string) $b->post_date;
                        return $order === 'ASC' ? strcmp($ka, $kb) : strcmp($kb, $ka);
                    });
                }
            } else {
                $posts = get_posts($qArgs);
            }
        } else {
            $posts = get_posts($qArgs);
        }
        if (empty($posts) && $fallbackExcludeAnn && empty($catInfo['in'])) {
            unset($qArgs['category__not_in']);
            $posts = get_posts($qArgs);
        }

        if (empty($posts)) {
            return $emptyText !== ''
                ? '<div class="pa-news-empty-note">' . esc_html($emptyText) . '</div>'
                : '';
        }

        $actualCount = $useTabs ? min($count, count($posts)) : count($posts);
        $effSize     = ($sizeReq === 'auto')
            ? (($actualCount <= 2) ? 'large' : (($actualCount >= 7) ? 'compact' : 'normal'))
            : $sizeReq;

        ob_start();
        ?>
        <section class="pa-section-block pa-news-section pa-news-sz-<?php echo esc_attr($effSize); ?> pa-news-layout-<?php echo esc_attr($layout); ?>" data-news-count="<?php echo (int) $actualCount; ?>" data-news-cols="<?php echo esc_attr($cols); ?>" data-news-size="<?php echo esc_attr($effSize); ?>" data-news-layout="<?php echo esc_attr($layout); ?>"<?php echo $useTabs ? ' data-cat-limit="' . (int) $count . '"' : ''; ?> aria-label="<?php echo esc_attr($heading); ?>">
            <?php if ($showHeader) : ?>
                <div class="pa-news-head">
                    <div>
                        <h2 class="pa-starter-heading" style="text-align:left;"><?php echo esc_html($heading); ?> <span class="pa-hint-i" aria-hidden="true">i</span></h2>
                        <?php if ($subtitle !== '') : ?>
                            <p class="pa-starter-sub" style="text-align:left;margin-bottom:0;"><?php echo esc_html($subtitle); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php if ($showMore && $allUrl !== '') : ?>
                        <a class="pa-news-all" href="<?php echo esc_url($allUrl); ?>" data-default-href="<?php echo esc_url($allUrl); ?>" data-default-label="<?php echo esc_attr($allLabel); ?>" data-pa-tip="Lihat seluruh arsip publikasi."><?php echo esc_html($allLabel); ?></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($useTabs && !empty($tabTerms)) : ?>
                <div class="pa-cat-tabs" role="tablist" aria-label="Filter Kategori">
                    <button type="button" class="pa-cat-tab-btn is-active" role="tab" aria-selected="true" data-cat-slug="" data-cat-url="<?php echo esc_url($allUrl); ?>" data-cat-label="<?php echo esc_attr($allLabel); ?>">Semua</button>
                    <?php foreach ($tabTerms as $tt) :
                        $ttUrl = function_exists('get_category_link') ? (string) get_category_link((int) $tt->term_id) : $allUrl;
                        $ttLbl = 'Lihat Semua ' . (string) $tt->name . ' →';
                    ?>
                        <button type="button" class="pa-cat-tab-btn" role="tab" aria-selected="false" data-cat-slug="<?php echo esc_attr((string) $tt->slug); ?>" data-cat-url="<?php echo esc_url($ttUrl); ?>" data-cat-label="<?php echo esc_attr($ttLbl); ?>"><?php echo esc_html((string) $tt->name); ?></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="pa-news-grid">
                <?php foreach ($posts as $pIdx => $p) :
                    $permalink = get_permalink($p);
                    $dateStr   = get_the_date('d M Y', $p);
                    $wordLim   = ($effSize === 'compact' || $layout === 'list') ? 13 : ($effSize === 'large' ? 26 : 20);
                    $excerpt   = $showEx ? wp_trim_words(wp_strip_all_tags((string) ($p->post_excerpt ?: $p->post_content)), $wordLim, '...') : '';
                    $thumbUrl  = '';
                    if ($showThumb) {
                        $thumbUrl = function_exists('pa_portal_extract_post_thumb') ? pa_portal_extract_post_thumb($p, 'medium_large') : (string) get_the_post_thumbnail_url($p->ID, 'medium_large');
                        if ($thumbUrl === '' && function_exists('pa_sinova_asset_url')) {
                            $thumbUrl = pa_sinova_asset_url('dummy-berita-' . (($pIdx % 3) + 1) . '.svg');
                        } elseif ($thumbUrl !== '') {
                            $thumbUrl = pa_sinova_optimize_local_image_url($thumbUrl, 640, 78);
                        }
                    }
                    $badgeName = '';
                    $postSlugs = array();
                    if (function_exists('get_the_category')) {
                        $pCats = get_the_category($p->ID);
                        if (is_array($pCats)) {
                            foreach ($pCats as $pc) {
                                if (is_object($pc) && !empty($pc->slug)) {
                                    $postSlugs[] = (string) $pc->slug;
                                }
                            }
                            if ($showBadge && !empty($pCats[0]) && is_object($pCats[0])) {
                                $badgeName = (string) $pCats[0]->name;
                            }
                        }
                    }
                ?>
                    <article class="pa-news-card<?php echo (($layout === 'bento' || $layout === 'magazine') && $pIdx === 0) ? ' is-bento-lead' : ''; ?><?php echo !$showThumb ? ' is-no-thumb' : ''; ?>"<?php echo $useTabs ? ' data-pa-cats="' . esc_attr(implode(',', $postSlugs)) . '"' . ($pIdx >= $count ? ' hidden' : '') : ''; ?>>
                        <?php if ($showThumb) : ?>
                            <a class="pa-news-thumb" href="<?php echo esc_url((string) $permalink); ?>" aria-hidden="true" tabindex="-1">
                                <?php if ($thumbUrl !== '') : ?>
                                    <img src="<?php echo esc_url($thumbUrl); ?>" alt="" width="640" height="360" loading="lazy" decoding="async">
                                <?php else : ?>
                                    <span class="pa-news-thumb-ph">
                                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
                                    </span>
                                <?php endif; ?>
                            </a>
                        <?php endif; ?>
                        <div class="pa-news-body">
                            <?php if ($showDt || $badgeName !== '') : ?>
                                <div class="pa-news-meta">
                                    <?php if ($badgeName !== '') : ?><span class="pa-news-cat-pill"><?php echo esc_html($badgeName); ?></span><?php endif; ?>
                                    <?php if ($showDt) : ?><span class="pa-news-date"><?php echo esc_html($dateStr); ?></span><?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <h3><a href="<?php echo esc_url((string) $permalink); ?>"><?php echo esc_html(get_the_title($p)); ?></a></h3>
                            <?php if ($showEx && $excerpt !== '') : ?><p><?php echo esc_html($excerpt); ?></p><?php endif; ?>
                            <a class="pa-news-more" href="<?php echo esc_url((string) $permalink); ?>">Baca selengkapnya →</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php
            $showInoDock = (stripos($heading, 'Inovasi') !== false || !empty($atts['show_inovasi_dock'])) && function_exists('pa_portal_get_records');
            if ($showInoDock) :
                $inoDockRows = pa_portal_get_records('inovasi', 4);
                if (!empty($inoDockRows)) :
                    $inoAllUrl = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('inovasi-layanan') : home_url('/inovasi-layanan/');
            ?>
                <div class="pa-news-ino-dock" aria-label="Inovasi Layanan Unggulan">
                    <div class="pa-news-ino-head">
                        <span class="pa-news-ino-kicker">✦ Inovasi Layanan Satker</span>
                        <a class="pa-news-ino-more" href="<?php echo esc_url($inoAllUrl); ?>">Semua Inovasi →</a>
                    </div>
                    <div class="pa-news-ino-grid">
                        <?php foreach ($inoDockRows as $iRow) :
                            $iMeta   = !empty($iRow['meta_json']) ? json_decode((string) $iRow['meta_json'], true) : array();
                            $iUrl    = (is_array($iMeta) && !empty($iMeta['app_url'])) ? (string) $iMeta['app_url'] : $inoAllUrl;
                            $iBadge  = (is_array($iMeta) && !empty($iMeta['badge'])) ? (string) $iMeta['badge'] : (string) ($iRow['category'] ?? 'Inovasi');
                            $iHost   = strtolower((string) wp_parse_url($iUrl, PHP_URL_HOST));
                            $sHost   = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
                            $iIsExt  = ($iHost !== '' && $sHost !== '' && $iHost !== $sHost);
                        ?>
                            <a class="pa-news-ino-chip" href="<?php echo esc_url($iUrl); ?>"<?php echo $iIsExt ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                                <span class="pa-news-ino-ico" aria-hidden="true">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L14.5 9.5L22 12L14.5 14.5L12 22L9.5 14.5L2 12L9.5 9.5L12 2z"/></svg>
                                </span>
                                <span class="pa-news-ino-text">
                                    <strong><?php echo esc_html((string) ($iRow['title'] ?? 'Inovasi')); ?></strong>
                                    <small><?php echo esc_html($iBadge); ?></small>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; endif; ?>
            <?php if (!$showHeader && $showMore && $allUrl !== '') : ?>
                <div class="pa-news-foot-more"><a class="pa-news-all" href="<?php echo esc_url($allUrl); ?>"><?php echo esc_html($allLabel); ?></a></div>
            <?php endif; ?>
        </section>
        <?php
        return (string) ob_get_clean();
    }
}

// 4. Shortcode [pa_sinova_latest_posts count="4" size="auto|compact|normal|large" columns="auto|2|3|4" layout="grid|bento|magazine|list"]: Berita Terkini Satuan Kerja
add_shortcode('pa_sinova_latest_posts', static function ($atts) {
    $cfgAtts = shortcode_atts(array(
        'count'        => 4,
        'size'         => 'auto',
        'columns'      => 'auto',
        'layout'       => 'grid',
        'category'     => '',
        'exclude_cat'  => '',
        'show_excerpt' => '1',
        'show_date'    => '1',
        'show_thumb'   => '1',
        'show_badge'   => '0',
        'show_more'    => '1',
        'orderby'      => 'date',
        'title'        => 'BERITA TERKINI SATKER',
        'empty_text'   => '',
    ), $atts, 'pa_sinova_latest_posts');
    return pa_sinova_render_posts_collection($cfgAtts);
});

// 4b. Shortcode [pa_category_posts category="berita" count="4" layout="grid|bento|magazine|list" show_badge="1"]: Pos / Berita Berdasarkan Kategori
add_shortcode('pa_category_posts', static function ($atts) {
    $cfgAtts = shortcode_atts(array(
        'category'     => '',
        'exclude_cat'  => '',
        'count'        => 4,
        'size'         => 'auto',
        'columns'      => 'auto',
        'layout'       => 'grid',
        'show_excerpt' => '1',
        'show_date'    => '1',
        'show_thumb'   => '1',
        'show_badge'   => '1',
        'show_more'    => '1',
        'show_header'  => '1',
        'show_tabs'    => 'auto',
        'orderby'      => 'date',
        'title'        => '',
        'subtitle'     => '',
        'empty_text'   => 'Belum ada publikasi pada kategori yang dipilih.',
    ), $atts, 'pa_category_posts');
    $cfgAtts['force_category_mode'] = true;
    return pa_sinova_render_posts_collection($cfgAtts);
});

// 5. Tambahkan Logo Satker & Satu Kotak Pencarian Terpadu ke Baris 1 Header Astra
add_action('astra_render_header_column', static function ($row, $section) {
    if ($row !== 'primary' || $section !== 'left' || is_admin() || pa_sinova_is_adoption_mode()) {
        return;
    }
    $cfg     = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $satker  = trim((string) ($cfg['satker_name'] ?? '')) ?: (get_bloginfo('name') ?: 'Pengadilan Agama');
    $logoUrl = trim((string) ($cfg['logo_url'] ?? ''));
    if ($logoUrl !== '') {
        $logoUrl = pa_sinova_optimize_local_image_url($logoUrl, 220, 86);
    }
    $addrRaw   = trim((string) ($cfg['address'] ?? ''));
    $addrShort = '';
    if ($addrRaw !== '' && stripos($addrRaw, 'Contoh') === false) {
        $addrShort = (string) preg_replace('/\s+/', ' ', $addrRaw);
        if (function_exists('mb_strlen') && mb_strlen($addrShort, 'UTF-8') > 68) {
            $cut = mb_substr($addrShort, 0, 68, 'UTF-8');
            $pos = mb_strrpos($cut, ',');
            $addrShort = ($pos !== false && $pos > 28) ? trim(mb_substr($cut, 0, $pos, 'UTF-8')) : (rtrim($cut) . '…');
        }
    }
    ?>
    <button type="button" id="pa-cmdk-open" class="pa-unified-search-btn" aria-haspopup="dialog" aria-label="Cari layanan, dokumen, berita">
        <span class="pa-us-left">
            <svg class="pa-us-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>
            <span class="pa-us-placeholder">Cari layanan, dokumen, berita...</span>
        </span>
        <kbd class="pa-us-kbd" aria-hidden="true">Ctrl K</kbd>
    </button>
    <?php if ($logoUrl !== '') : ?>
        <a class="pa-header-custom-logo-link" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr($satker); ?>"<?php echo $addrShort !== '' ? ' data-pa-addr="' . esc_attr($addrShort) . '"' : ''; ?>>
            <img src="<?php echo esc_url($logoUrl); ?>" alt="Logo <?php echo esc_attr($satker); ?>" class="pa-header-custom-logo" width="46" height="58" fetchpriority="high" decoding="async">
        </a>
    <?php endif;
}, 20, 2);

// 6. Breadcrumb + Sidebar Dinamis Otomatis (Laman & Artikel/Post WordPress)
function pa_sinova_build_dynamic_post_sidebar_html(int $postId, array $cfg, array $tocItems = array()): string {
    $showSearch   = (string) ($cfg['sidebar_show_search'] ?? '1') !== '0';
    $showToc      = (string) ($cfg['sidebar_show_toc'] ?? '1') !== '0';
    $showServices = (string) ($cfg['sidebar_show_services'] ?? '1') !== '0';
    $showRecent   = (string) ($cfg['sidebar_show_recent'] ?? '1') !== '0';
    $showYoutube  = (string) ($cfg['sidebar_show_youtube'] ?? '0') === '1';
    $recentCat    = trim((string) ($cfg['sidebar_recent_cat'] ?? ''));

    ob_start();
    ?>
    <aside class="pa-inner-sidebar pa-post-dynamic-sidebar" aria-label="Sidebar Informasi &amp; Navigasi">
        <?php if ($showSearch) : ?>
            <div class="pa-sb-card">
                <div class="pa-sidebar-head">Pencarian Cepat</div>
                <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="pa-sb-search-form">
                    <input type="search" name="s" placeholder="Cari berita, layanan, SK..." aria-label="Cari di portal" required>
                    <button type="submit">Cari</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($showToc && count($tocItems) >= 2) : ?>
            <nav class="pa-sb-card" aria-label="Daftar Isi Artikel">
                <div class="pa-sidebar-head">Daftar Isi Artikel</div>
                <ul class="pa-sidebar-list pa-sb-toc-list">
                    <?php foreach ($tocItems as $tIt) : ?>
                        <li class="<?php echo ((int) ($tIt['level'] ?? 2) === 3) ? 'is-sub-h3' : ''; ?>">
                            <a href="#<?php echo esc_attr((string) $tIt['id']); ?>"><?php echo esc_html((string) $tIt['label']); ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        <?php endif; ?>

        <?php if ($showServices) : ?>
            <div class="pa-sb-card">
                <div class="pa-sidebar-head">Pintasan Layanan Utama</div>
                <ul class="pa-sidebar-list">
                    <?php
                    $resolvePage = static function (string $slug): string {
                        return function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url($slug) : home_url('/' . $slug . '/');
                    };
                    $srvLinks = array(
                        array('label' => 'Pendaftaran Perkara (e-Court)', 'url' => !empty($cfg['ecourt_url']) ? (string) $cfg['ecourt_url'] : $resolvePage('e-court')),
                        array('label' => 'Jadwal Sidang & SIPP', 'url' => !empty($cfg['sipp_url']) ? (string) $cfg['sipp_url'] : $resolvePage('agenda-jadwal-persidangan')),
                        array('label' => 'Panjar & Radius Biaya Perkara', 'url' => $resolvePage('biaya-proses-berperkara')),
                        array('label' => 'Prosedur Berperkara', 'url' => $resolvePage('prosedur-berperkara')),
                        array('label' => 'Pengaduan SIWAS & E-Lapor', 'url' => !empty($cfg['siwas_url']) ? (string) $cfg['siwas_url'] : $resolvePage('layanan-pengaduan')),
                    );
                    foreach ($srvLinks as $sLink) :
                        $sUrl  = esc_url_raw((string) $sLink['url'], array('http', 'https'));
                        $isExt = strpos($sUrl, 'http') === 0 && strtolower((string) wp_parse_url($sUrl, PHP_URL_HOST)) !== strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
                    ?>
                        <li><a href="<?php echo esc_url($sUrl !== '' ? $sUrl : home_url('/')); ?>"<?php echo $isExt ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html((string) $sLink['label'] . ($isExt ? ' ↗' : '')); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($showRecent && function_exists('get_posts')) :
            $qArgs = array(
                'post_type'           => 'post',
                'post_status'         => 'publish',
                'posts_per_page'      => 5,
                'post__not_in'        => $postId > 0 ? array($postId) : array(),
                'ignore_sticky_posts' => true,
                'no_found_rows'       => true,
            );
            if ($recentCat !== '') {
                $qArgs['category_name'] = $recentCat;
            }
            $recPosts = get_posts($qArgs);
            if (!empty($recPosts)) : ?>
                <div class="pa-sb-card">
                    <div class="pa-sidebar-head"><?php echo $recentCat !== '' ? 'Berita Kategori Pilihan' : 'Berita &amp; Artikel Terbaru'; ?></div>
                    <ul class="pa-sb-recent-list">
                        <?php foreach ($recPosts as $rp) :
                            $rpUrl = get_permalink($rp);
                            if (!$rpUrl) continue;
                        ?>
                            <li>
                                <a href="<?php echo esc_url($rpUrl); ?>">
                                    <strong><?php echo esc_html(get_the_title($rp)); ?></strong>
                                    <span><?php echo esc_html(get_the_date('d M Y', $rp)); ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php
        $hasYtSidebarItems = false;
        if ($showYoutube && shortcode_exists('pa_youtube_playlist')) {
            if (function_exists('pa_portal_fetch_youtube_playlist')) {
                $ytSidebarCheck    = pa_portal_fetch_youtube_playlist('', 3, '');
                $hasYtSidebarItems = !empty($ytSidebarCheck['items']);
            }
        }
        ?>
        <?php if ($hasYtSidebarItems) : ?>
            <div class="pa-sb-card pa-sb-yt-mini">
                <?php echo do_shortcode('[pa_youtube_playlist limit="3" title="Video Satker"]'); ?>
            </div>
        <?php endif; ?>

        <?php if (function_exists('is_active_sidebar') && is_active_sidebar('pa-sinova-post-sidebar') && function_exists('dynamic_sidebar')) : ?>
            <div class="pa-sb-widget-area">
                <?php dynamic_sidebar('pa-sinova-post-sidebar'); ?>
            </div>
        <?php endif; ?>
    </aside>
    <?php
    return (string) ob_get_clean();
}

function pa_sinova_inject_content_toc_anchors(string $content): array {
    $toc   = array();
    $idx   = 0;
    $updated = (string) preg_replace_callback('/<(h[23])([^>]*)>(.*?)<\/\1>/is', static function ($m) use (&$toc, &$idx) {
        $tag   = strtolower((string) $m[1]);
        $attrs = (string) $m[2];
        $inner = (string) $m[3];
        $label = trim(wp_strip_all_tags($inner));
        if ($label === '') {
            return $m[0];
        }
        $idx++;
        if (preg_match('/\sid=(["\'])([^"\']+)\1/i', $attrs, $idMatch)) {
            $id = (string) $idMatch[2];
        } else {
            $id    = 'pa-sec-' . $idx . '-' . sanitize_title(mb_substr($label, 0, 32));
            $attrs .= ' id="' . esc_attr($id) . '"';
        }
        $toc[] = array(
            'id'    => $id,
            'label' => $label,
            'level' => ($tag === 'h3') ? 3 : 2,
        );
        return '<' . $tag . $attrs . '>' . $inner . '</' . $tag . '>';
    }, $content);
    return array('content' => $updated, 'toc' => $toc);
}

if (!function_exists('pa_sinova_get_primary_nav_menu_items')) {
    /**
     * Mengambil daftar item menu navigasi utama aktif (lokasi menu tema terlebih dahulu, lalu fallback Menu Utama SINOVA).
     */
    function pa_sinova_get_primary_nav_menu_items(): array {
        $items = array();
        if (function_exists('pa_sinova_mm_get_primary_menu')) {
            $primaryMenu = pa_sinova_mm_get_primary_menu();
            if ($primaryMenu instanceof WP_Term && !empty($primaryMenu->term_id)) {
                $found = wp_get_nav_menu_items((int) $primaryMenu->term_id);
                if (is_array($found) && !empty($found)) {
                    $items = $found;
                }
            }
        }
        if (empty($items)) {
            $found = wp_get_nav_menu_items('Menu Utama SINOVA');
            if (is_array($found) && !empty($found)) {
                $items = $found;
            }
        }
        if (empty($items) && function_exists('get_nav_menu_locations')) {
            $locs = get_nav_menu_locations();
            if (is_array($locs) && !empty($locs['primary'])) {
                $found = wp_get_nav_menu_items((int) $locs['primary']);
                if (is_array($found) && !empty($found)) {
                    $items = $found;
                }
            }
        }
        return is_array($items) ? $items : array();
    }
}

if (!function_exists('pa_sinova_normalize_internal_menu_path')) {
    /**
     * Menormalkan URL menu internal menjadi path relatif bersih dan page_id agar pencocokan sidebar tahan terhadap Tautan Kustom, www, skema, subdirektori, dan trailing slash.
     */
    function pa_sinova_normalize_internal_menu_path(string $url, string $siteHomeUrl = ''): array {
        $u = trim($url);
        if ($u === '' || $u === '#' || strpos($u, '#') === 0 || preg_match('/^(?:javascript|mailto|tel|data)\s*:/i', $u)) {
            return array('internal' => false, 'path' => '', 'page_id' => 0);
        }

        $siteHomeUrl  = $siteHomeUrl !== '' ? $siteHomeUrl : (function_exists('home_url') ? (string) home_url('/') : '');
        $siteParts    = wp_parse_url($siteHomeUrl);
        $siteHostBare = is_array($siteParts)
            ? (string) preg_replace('/^www\./i', '', strtolower((string) ($siteParts['host'] ?? '')))
            : '';
        $siteBasePath = is_array($siteParts)
            ? trim(strtolower((string) ($siteParts['path'] ?? '')), '/')
            : '';

        if (strpos($u, './') === 0) {
            $u = substr($u, 1);
        }

        $parts = wp_parse_url($u);
        if (!is_array($parts)) {
            return array('internal' => false, 'path' => '', 'page_id' => 0);
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if ($scheme !== '' && !in_array($scheme, array('http', 'https'), true)) {
            return array('internal' => false, 'path' => '', 'page_id' => 0);
        }

        $itemHost = strtolower((string) ($parts['host'] ?? ''));
        if ($itemHost !== '') {
            $itemHostBare = (string) preg_replace('/^www\./i', '', $itemHost);
            if ($siteHostBare !== '' && $itemHostBare !== $siteHostBare) {
                return array('internal' => false, 'path' => '', 'page_id' => 0);
            }
        }

        $qArr = array();
        if (!empty($parts['query'])) {
            parse_str((string) $parts['query'], $qArr);
        }
        $qPageId = isset($qArr['page_id']) ? max(0, (int) $qArr['page_id']) : 0;

        $rawPath  = rawurldecode((string) ($parts['path'] ?? ''));
        $normPath = trim((string) preg_replace('#/+#', '/', strtolower($rawPath)), '/');
        $normPath = (string) preg_replace('#^index\.php(?:/|$)#', '', $normPath);
        if ($siteBasePath !== '') {
            if ($normPath === $siteBasePath) {
                $normPath = '';
            } elseif (strpos($normPath, $siteBasePath . '/') === 0) {
                $normPath = substr($normPath, strlen($siteBasePath) + 1);
            }
        }
        $normPath = (string) preg_replace('#^index\.php(?:/|$)#', '', $normPath);

        return array(
            'internal' => true,
            'path'     => $normPath,
            'page_id'  => $qPageId,
        );
    }
}

if (!function_exists('pa_sinova_match_nav_item_for_page')) {
    /**
     * Mencocokkan item menu aktif (Laman/Pos langsung, Tautan Kustom ber-URL internal, pengalihan redirect_same, atau induk hierarkis WP).
     */
    function pa_sinova_match_nav_item_for_page(array $items, int $postId, string $pagePermalink = '', string $siteHomeUrl = '', array $postAncestors = array(), string $postType = 'page'): array {
        $byId     = array();
        $children = array();
        foreach ($items as $it) {
            if (!is_object($it)) {
                continue;
            }
            $id  = (int) ($it->ID ?? 0);
            $pid = (int) ($it->menu_item_parent ?? 0);
            if ($id > 0) {
                $byId[$id] = $it;
            }
            if ($pid > 0) {
                $children[$pid][] = $it;
            }
        }

        $siteHomeUrl = $siteHomeUrl !== '' ? $siteHomeUrl : (function_exists('home_url') ? (string) home_url('/') : '');
        if ($pagePermalink === '' && $postId > 0 && function_exists('get_permalink')) {
            $pagePermalink = (string) get_permalink($postId);
        }
        $curNorm = pa_sinova_normalize_internal_menu_path($pagePermalink, $siteHomeUrl);
        $curPath = (string) $curNorm['path'];

        $pickBetter = static function (?object $existing, object $candidate): object {
            if ($existing === null) {
                return $candidate;
            }
            $candPid = (int) ($candidate->menu_item_parent ?? 0);
            $curPid  = (int) ($existing->menu_item_parent ?? 0);
            if ($candPid > 0 && $curPid === 0) {
                return $candidate;
            }
            return $existing;
        };

        $exactMatch = null;
        foreach ($items as $it) {
            if (!is_object($it)) {
                continue;
            }
            $itType      = (string) ($it->type ?? '');
            $itObj       = (string) ($it->object ?? '');
            $isTypeMatch = ($itType === 'post_type' && $itObj === $postType) || ($postType === 'page' && $itType === '' && $itObj === '');
            if (!$isTypeMatch || (int) ($it->object_id ?? 0) !== $postId) {
                continue;
            }
            $itUrl = trim((string) ($it->url ?? ''));
            if ($itUrl !== '' && $itUrl !== '#' && strpos($itUrl, '#') !== 0) {
                $itNorm = pa_sinova_normalize_internal_menu_path($itUrl, $siteHomeUrl);
                if (!$itNorm['internal']) {
                    continue;
                }
                if ($curPath !== '' && $itNorm['path'] !== '' && $itNorm['path'] !== $curPath && $itNorm['page_id'] !== $postId) {
                    continue;
                }
                if ($postType === 'page' && $itNorm['page_id'] > 0 && $itNorm['page_id'] !== $postId && $itNorm['path'] === '') {
                    continue;
                }
            }
            $exactMatch = $pickBetter($exactMatch, $it);
        }

        $urlMatch = null;
        if ($exactMatch === null || (int) ($exactMatch->menu_item_parent ?? 0) === 0) {
            foreach ($items as $it) {
                if (!is_object($it)) {
                    continue;
                }
                $itUrl = trim((string) ($it->url ?? ''));
                if ($itUrl === '' || $itUrl === '#' || strpos($itUrl, '#') === 0) {
                    continue;
                }
                $itNorm = pa_sinova_normalize_internal_menu_path($itUrl, $siteHomeUrl);
                if (!$itNorm['internal']) {
                    continue;
                }
                $matched = false;
                if ($postType === 'page' && $itNorm['page_id'] > 0 && $itNorm['page_id'] === $postId) {
                    $matched = true;
                } elseif ($curPath !== '' && $itNorm['path'] !== '' && $itNorm['path'] === $curPath) {
                    $matched = true;
                } elseif ($postId > 0 && function_exists('url_to_postid')) {
                    $absItUrl = (strpos($itUrl, '/') === 0) ? rtrim($siteHomeUrl, '/') . $itUrl : $itUrl;
                    if ((int) url_to_postid($absItUrl) === $postId) {
                        $matched = true;
                    }
                }
                if ($matched) {
                    $urlMatch = $pickBetter($urlMatch, $it);
                }
            }
        }

        $currentItem = null;
        if ($exactMatch !== null && (int) ($exactMatch->menu_item_parent ?? 0) > 0) {
            $currentItem = $exactMatch;
        } elseif ($urlMatch !== null && (int) ($urlMatch->menu_item_parent ?? 0) > 0) {
            $currentItem = $urlMatch;
        } else {
            $currentItem = $exactMatch ?? $urlMatch;
        }

        $matchedViaAncestor = false;
        if ($currentItem === null && $postType === 'page' && !empty($postAncestors)) {
            foreach ($postAncestors as $ancPostId) {
                $ancId = (int) $ancPostId;
                if ($ancId <= 0 || $ancId === $postId) {
                    continue;
                }
                $ancPermalink = function_exists('get_permalink') ? (string) get_permalink($ancId) : '';
                $ancRes       = pa_sinova_match_nav_item_for_page($items, $ancId, $ancPermalink, $siteHomeUrl, array(), 'page');
                if (!empty($ancRes['current_item'])) {
                    $currentItem        = $ancRes['current_item'];
                    $matchedViaAncestor = true;
                    break;
                }
            }
        }

        return array(
            'by_id'                => $byId,
            'children'             => $children,
            'current_item'         => $currentItem,
            'matched_via_ancestor' => $matchedViaAncestor,
        );
    }
}

add_filter('the_content', static function ($content) {
    if (is_admin() || is_front_page() || !is_main_query() || !in_the_loop() || pa_sinova_is_adoption_mode()) {
        return $content;
    }
    $postId = (int) get_the_ID();
    if ($postId <= 0) {
        return $content;
    }
    $cfg      = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $metaMode = sanitize_key((string) get_post_meta($postId, '_pa_sinova_sidebar_mode', true));
    if (!in_array($metaMode, array('default', 'right', 'left', 'none'), true)) {
        $metaMode = 'default';
    }

    // A. Halaman Tunggal / Artikel / Berita WordPress (termasuk deteksi Pos yang ditautkan sebagai sub-menu pilar)
    $isPostMenuPillar = false;
    $pillarItems      = array();
    $pillarMatch      = array();
    $siteHomeUrl      = (string) home_url('/');
    $curPermalink     = function_exists('get_permalink') ? (string) get_permalink($postId) : '';

    if (is_singular('post')) {
        if ($metaMode !== 'none') {
            $pillarItems = pa_sinova_get_primary_nav_menu_items();
            $pillarMatch = pa_sinova_match_nav_item_for_page($pillarItems, $postId, $curPermalink, $siteHomeUrl, array(), 'post');
            $pCur        = $pillarMatch['current_item'] ?? null;
            if ($pCur && (int) ($pCur->menu_item_parent ?? 0) > 0) {
                $pById     = $pillarMatch['by_id'] ?? array();
                $pChildren = $pillarMatch['children'] ?? array();
                $pRootId   = (int) $pCur->ID;
                $pWalk     = (int) $pCur->menu_item_parent;
                $pGuard    = 0;
                while ($pWalk > 0 && !empty($pById[$pWalk]) && $pGuard++ < 6) {
                    $pRootId = $pWalk;
                    $pWalk   = (int) $pById[$pWalk]->menu_item_parent;
                }
                if (!empty($pChildren[$pRootId])) {
                    $isPostMenuPillar = true;
                }
            }
        }
        if (!$isPostMenuPillar) {
            $globalPostMode = sanitize_key((string) ($cfg['post_sidebar_mode'] ?? 'right'));
            if (!in_array($globalPostMode, array('right', 'left', 'none'), true)) {
                $globalPostMode = 'right';
            }
            $effMode = ($metaMode !== 'default') ? $metaMode : $globalPostMode;
            if ($effMode === 'none') {
                return $content;
            }
            $tocRes   = pa_sinova_inject_content_toc_anchors((string) $content);
            $sbHtml   = pa_sinova_build_dynamic_post_sidebar_html($postId, $cfg, $tocRes['toc']);
            $dirClass = ($effMode === 'left') ? ' is-sidebar-left' : ' is-sidebar-right';
            $catTerms = get_the_category($postId);
            $catLink  = (!empty($catTerms) && is_object($catTerms[0])) ? get_category_link((int) $catTerms[0]->term_id) : '';
            $catName  = (!empty($catTerms) && is_object($catTerms[0])) ? (string) $catTerms[0]->name : '';

            ob_start();
            ?>
            <nav class="pa-breadcrumb" aria-label="Breadcrumb">
                <a href="<?php echo esc_url(home_url('/')); ?>">Beranda</a>
                <?php if ($catName !== '' && $catLink) : ?>
                    <span aria-hidden="true">›</span>
                    <a href="<?php echo esc_url($catLink); ?>"><?php echo esc_html($catName); ?></a>
                <?php endif; ?>
                <span aria-hidden="true">›</span>
                <strong><?php echo esc_html(get_the_title($postId)); ?></strong>
            </nav>
            <div class="pa-inner-layout<?php echo esc_attr($dirClass); ?>">
                <?php if ($effMode === 'left') { echo $sbHtml; } ?>
                <div class="pa-inner-main">
                    <?php echo $tocRes['content']; ?>
                </div>
                <?php if ($effMode === 'right') { echo $sbHtml; } ?>
            </div>
            <?php
            return (string) ob_get_clean();
        }
    }

    // B. Halaman Dalam (!is_front_page() && is_page()) atau Pos yang tersemat di Sub-Menu Pilar: Sidebar Navigasi Pilar + Opsional Sidebar Dinamis
    if (!is_page() && !$isPostMenuPillar) {
        return $content;
    }
    $globalPageMode = sanitize_key((string) ($cfg['page_sidebar_mode'] ?? 'auto'));
    if (!in_array($globalPageMode, array('auto', 'always', 'right', 'left', 'none'), true)) {
        $globalPageMode = 'auto';
    }
    $effPageMode = ($metaMode !== 'default') ? $metaMode : $globalPageMode;
    if ($effPageMode === 'none') {
        return $content;
    }

    $activePostType = $isPostMenuPillar ? 'post' : 'page';
    if ($isPostMenuPillar) {
        $items = $pillarItems;
        $match = $pillarMatch;
    } else {
        $items         = pa_sinova_get_primary_nav_menu_items();
        $postAncestors = function_exists('get_post_ancestors') ? (array) get_post_ancestors($postId) : array();
        $match         = pa_sinova_match_nav_item_for_page($items, $postId, $curPermalink, $siteHomeUrl, $postAncestors, 'page');
    }

    $byId               = $match['by_id'];
    $children           = $match['children'];
    $currentItem        = $match['current_item'];
    $matchedViaAncestor = !empty($match['matched_via_ancestor']);

    $ancestors = array();
    $rootTitle = '';
    $treeHtml  = '';
    if ($currentItem) {
        $walkId = (int) $currentItem->menu_item_parent;
        $guard  = 0;
        while ($walkId > 0 && !empty($byId[$walkId]) && $guard++ < 6) {
            array_unshift($ancestors, $byId[$walkId]);
            $walkId = (int) $byId[$walkId]->menu_item_parent;
        }
        if ($matchedViaAncestor) {
            $ancestors[] = $currentItem;
        }
        $rootItem = !empty($ancestors) ? $ancestors[0] : $currentItem;
        $rootId   = (int) $rootItem->ID;
        if (!empty($children[$rootId])) {
            $rootTitle     = (string) $rootItem->title;
            $siblings      = $children[$rootId];
            $siteHostBare  = (string) preg_replace('/^www\./i', '', strtolower((string) wp_parse_url($siteHomeUrl, PHP_URL_HOST)));
            $currentItemId = (int) $currentItem->ID;
            $curUrlNorm    = pa_sinova_normalize_internal_menu_path($curPermalink, $siteHomeUrl);

            $renderSidebarTree = static function (array $nodes) use (&$renderSidebarTree, $children, $postId, $siteHostBare, $siteHomeUrl, $ancestors, $matchedViaAncestor, $currentItemId, $activePostType, $curUrlNorm): string {
                $ancIds = array_map(static function ($a): int {
                    return (int) $a->ID;
                }, $ancestors);
                $out = '';
                foreach ($nodes as $node) {
                    $nid          = (int) $node->ID;
                    $nodeUrl      = (string) ($node->url ?? '');
                    $nodeHostBare = (string) preg_replace('/^www\./i', '', strtolower((string) wp_parse_url($nodeUrl, PHP_URL_HOST)));
                    $isDiffHost   = ($nodeHostBare !== '' && $siteHostBare !== '' && $nodeHostBare !== $siteHostBare);
                    $isExt        = $isDiffHost || (!empty($node->target) && $node->target === '_blank');
                    $nodeType     = (string) ($node->type ?? '');
                    $nodeObj      = (string) ($node->object ?? '');
                    $isObjMatch   = ($nodeType === 'post_type' && $nodeObj === $activePostType) || ($activePostType === 'page' && $nodeType === '' && $nodeObj === '');
                    $isObjCurrent = false;
                    if (!$matchedViaAncestor && !$isDiffHost && $isObjMatch && (int) ($node->object_id ?? 0) === $postId) {
                        $nodeUrlTrim = trim($nodeUrl);
                        if ($nodeUrlTrim === '' || $nodeUrlTrim === '#') {
                            $isObjCurrent = true;
                        } else {
                            $nNorm        = pa_sinova_normalize_internal_menu_path($nodeUrlTrim, $siteHomeUrl);
                            $isObjCurrent = $nNorm['internal'] && (
                                ($curUrlNorm['path'] !== '' && $nNorm['path'] === $curUrlNorm['path'])
                                || ($curUrlNorm['page_id'] > 0 && $nNorm['page_id'] === $curUrlNorm['page_id'])
                                || ($curUrlNorm['path'] === '' && $nNorm['path'] === '')
                            );
                        }
                    }
                    $isCur   = (!$matchedViaAncestor && $currentItemId > 0 && $nid === $currentItemId) || $isObjCurrent;
                    $hasKids = !empty($children[$nid]);
                    $inTrail = $isCur || in_array($nid, $ancIds, true);
                    $cls     = $isCur ? 'is-current' : ($inTrail ? 'is-active-parent' : '');
                    $out .= '<li' . ($hasKids ? ' class="has-sub"' : '') . '>';
                    $out .= '<a href="' . esc_url($nodeUrl) . '"' . ($cls !== '' ? ' class="' . esc_attr($cls) . '"' : '') . ($isCur ? ' aria-current="page"' : '') . ($isExt ? ' target="_blank" rel="noopener noreferrer"' : '') . '>'
                        . esc_html((string) $node->title) . ($isExt ? ' ↗' : '') . '</a>';
                    if ($hasKids) {
                        $out .= '<ul class="pa-sidebar-sublist">' . $renderSidebarTree($children[$nid]) . '</ul>';
                    }
                    $out .= '</li>';
                }
                return $out;
            };
            $treeHtml = $renderSidebarTree($siblings);
        }
    }

    $showDynamicOnPage = ($treeHtml === '' && in_array($effPageMode, array('always', 'right', 'left'), true));
    if ($treeHtml === '' && !$showDynamicOnPage) {
        return $content;
    }
    $curTitle = get_the_title($postId);
    $isRight  = ($effPageMode === 'right');
    $tocRes   = $showDynamicOnPage ? pa_sinova_inject_content_toc_anchors((string) $content) : array('content' => $content, 'toc' => array());
    $sbHtml   = $showDynamicOnPage ? pa_sinova_build_dynamic_post_sidebar_html($postId, $cfg, $tocRes['toc']) : '';

    ob_start();
    ?>
    <nav class="pa-breadcrumb" aria-label="Breadcrumb">
        <a href="<?php echo esc_url(home_url('/')); ?>">Beranda</a>
        <?php foreach ($ancestors as $anc) : ?>
            <span aria-hidden="true">›</span>
            <span><?php echo esc_html((string) $anc->title); ?></span>
        <?php endforeach; ?>
        <span aria-hidden="true">›</span>
        <strong><?php echo esc_html($curTitle); ?></strong>
    </nav>
    <?php if ($treeHtml !== '') : ?>
        <details class="pa-side-nav-mobile">
            <summary>
                <span>Menu <?php echo esc_html($rootTitle); ?>: <strong><?php echo esc_html($curTitle); ?></strong></span>
                <span class="pa-snm-ico" aria-hidden="true">▾</span>
            </summary>
            <ul class="pa-sidebar-list"><?php echo $treeHtml; ?></ul>
        </details>
    <?php endif; ?>
    <div class="pa-inner-layout<?php echo $isRight ? ' is-sidebar-right' : ''; ?>">
        <?php if (!$isRight) : ?>
            <?php if ($treeHtml !== '') : ?>
                <aside class="pa-inner-sidebar" aria-label="Navigasi <?php echo esc_attr($rootTitle); ?>">
                    <div class="pa-sidebar-head"><?php echo esc_html($rootTitle); ?></div>
                    <ul class="pa-sidebar-list">
                        <?php echo $treeHtml; ?>
                    </ul>
                </aside>
            <?php else : ?>
                <?php echo $sbHtml; ?>
            <?php endif; ?>
        <?php endif; ?>
        <div class="pa-inner-main">
            <?php echo $tocRes['content']; ?>
        </div>
        <?php if ($isRight) : ?>
            <?php if ($treeHtml !== '') : ?>
                <aside class="pa-inner-sidebar" aria-label="Navigasi <?php echo esc_attr($rootTitle); ?>">
                    <div class="pa-sidebar-head"><?php echo esc_html($rootTitle); ?></div>
                    <ul class="pa-sidebar-list">
                        <?php echo $treeHtml; ?>
                    </ul>
                </aside>
            <?php else : ?>
                <?php echo $sbHtml; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php
    return (string) ob_get_clean();
}, 30);

// 7. CSS Terpadu Portal Resmi Pengadilan Agama (Astra Free + Blok Theme)
add_action('wp_head', static function () {
    if (is_admin()) {
        return;
    }
    $cfg           = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $palette       = sanitize_key((string) ($cfg['accent_palette'] ?? 'gold'));
    $customColorOn = (($cfg['custom_color_mode'] ?? '0') === '1');
    if ($customColorOn) {
        $greenHex  = function_exists('pa_sinova_sanitize_hex_color')
            ? pa_sinova_sanitize_hex_color((string) ($cfg['custom_primary_color'] ?? ''), '#056e4f')
            : '#056e4f';
        $greenDk   = function_exists('pa_sinova_adjust_hex_brightness')
            ? pa_sinova_adjust_hex_brightness($greenHex, 0.72)
            : '#043927';
        $greenDeep = function_exists('pa_sinova_adjust_hex_brightness')
            ? pa_sinova_adjust_hex_brightness($greenHex, 0.48)
            : '#022c22';
        $goldHex   = function_exists('pa_sinova_sanitize_hex_color')
            ? pa_sinova_sanitize_hex_color((string) ($cfg['custom_accent_color'] ?? ''), '#C9A227')
            : '#C9A227';
        $goldLight = function_exists('pa_sinova_adjust_hex_brightness')
            ? pa_sinova_adjust_hex_brightness($goldHex, 1.25)
            : '#E5C158';
    } else {
        $greenHex  = ($palette === 'emerald_silver') ? '#043927' : '#056e4f';
        $greenDk   = ($palette === 'emerald_silver') ? '#022c22' : '#043927';
        $greenDeep = ($palette === 'emerald_silver') ? '#011e17' : '#022c22';
        $goldHex   = ($palette === 'badilag_orange') ? '#ff9900' : (($palette === 'emerald_silver') ? '#94a3b8' : '#C9A227');
        $goldLight = ($palette === 'badilag_orange') ? '#ffb84d' : (($palette === 'emerald_silver') ? '#e2e8f0' : '#E5C158');
    }
    $greenDeepRgb = function_exists('pa_sinova_hex_to_rgb_triplet') ? pa_sinova_hex_to_rgb_triplet($greenDeep, '2, 36, 28') : '2, 36, 28';
    $greenRgb     = function_exists('pa_sinova_hex_to_rgb_triplet') ? pa_sinova_hex_to_rgb_triplet($greenHex, '5, 110, 79') : '5, 110, 79';
    $goldRgb      = function_exists('pa_sinova_hex_to_rgb_triplet') ? pa_sinova_hex_to_rgb_triplet($goldHex, '201, 162, 39') : '201, 162, 39';
    $ovHex        = (function_exists('pa_sinova_sanitize_hex_color') ? pa_sinova_sanitize_hex_color((string) ($cfg['hero_overlay_color'] ?? ''), '') : '') ?: $greenDeep;
    $ovRgb        = function_exists('pa_sinova_hex_to_rgb_triplet') ? pa_sinova_hex_to_rgb_triplet($ovHex, '2, 44, 34') : '2, 44, 34';
    $ovPct        = max(0, min(95, (int) ($cfg['hero_overlay_opacity'] ?? 72)));
    $ovFrac       = $ovPct / 100.0;
    $heBgOpacity  = number_format(max(0.35, min(1.0, 1.0 - ($ovFrac * 0.45))), 2, '.', '');
    $heOvTop      = number_format(round($ovFrac * 0.28, 3), 3, '.', '');
    $heOvBot      = number_format(round($ovFrac * 0.78, 3), 3, '.', '');
    $heOvStrong   = number_format(round(min(0.98, $ovFrac * 1.25), 3), 3, '.', '');
    $heOvMid      = number_format(round($ovFrac, 3), 3, '.', '');
    $heOvSoft     = number_format(round($ovFrac * 0.52, 3), 3, '.', '');
    $heOvMobTop   = number_format(round(min(0.95, $ovFrac * 1.12), 3), 3, '.', '');
    $heOvMobBot   = number_format(round(min(0.98, $ovFrac * 1.25), 3), 3, '.', '');
    ob_start();
    ?>
:root {
    --pa-green: <?php echo esc_html($greenHex); ?>;
    --pa-green-rgb: <?php echo esc_html($greenRgb); ?>;
    --pa-green-dark: <?php echo esc_html($greenDk); ?>;
    --pa-green-deep: <?php echo esc_html($greenDeep); ?>;
    --pa-green-deep-rgb: <?php echo esc_html($greenDeepRgb); ?>;
    --pa-gold: <?php echo esc_html($goldHex); ?>;
    --pa-gold-rgb: <?php echo esc_html($goldRgb); ?>;
    --pa-gold-light: <?php echo esc_html($goldLight); ?>;
    --pa-he-bg-opacity: <?php echo esc_html($heBgOpacity); ?>;
    --pa-he-ov-rgb: <?php echo esc_html($ovRgb); ?>;
    --pa-he-ov-top: <?php echo esc_html($heOvTop); ?>;
    --pa-he-ov-bot: <?php echo esc_html($heOvBot); ?>;
    --pa-he-ov-strong: <?php echo esc_html($heOvStrong); ?>;
    --pa-he-ov-mid: <?php echo esc_html($heOvMid); ?>;
    --pa-he-ov-soft: <?php echo esc_html($heOvSoft); ?>;
    --pa-he-ov-mob-top: <?php echo esc_html($heOvMobTop); ?>;
    --pa-he-ov-mob-bot: <?php echo esc_html($heOvMobBot); ?>;
<?php if (!pa_sinova_is_adoption_mode()) : ?>
    --e-global-typography-primary-font-family: 'Inter', system-ui, -apple-system, sans-serif;
    --e-global-typography-secondary-font-family: 'Inter', system-ui, -apple-system, sans-serif;
<?php endif; ?>
}
<?php if (!pa_sinova_is_adoption_mode()) : ?>
body, button, input, select, textarea {
    font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
}
<?php endif; ?>
.screen-reader-text {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border: 0;
}
a:focus-visible,
button:focus-visible,
input:focus-visible,
select:focus-visible,
textarea:focus-visible,
summary:focus-visible,
[tabindex]:focus-visible {
    outline: 3px solid var(--pa-green, #056e4f) !important;
    outline-offset: 2px !important;
}
.pa-shell-topbar :focus-visible,
.pa-shell-footer :focus-visible,
.pa-hero-banner :focus-visible,
.main-header-bar :focus-visible,
html[data-pa-theme="dark"] :focus-visible {
    outline-color: var(--pa-gold-light, #E5C158) !important;
}
.pa-emergency-bar {
    background: #991b1b;
    color: #ffffff;
    border-bottom: 2px solid #fca5a5;
    padding: 9px 16px;
    font-size: 13px;
    font-weight: 700;
}
.pa-emergency-bar a { color: #fef08a; text-decoration: underline; margin-left: 8px; }
<?php if (!pa_sinova_is_adoption_mode()) : ?>
.pa-scroll-reveal, .elementor-invisible {
    opacity: 1 !important;
    visibility: visible !important;
    animation: none !important;
}
<?php endif; ?>

<?php if (!pa_sinova_is_adoption_mode()) : ?>
body.pa-sinova-block-shell .wp-site-blocks > header.wp-block-template-part,
body.pa-sinova-block-shell .wp-site-blocks > footer.wp-block-template-part,
body.pa-sinova-block-shell header:has(.wp-block-page-list),
body.home.pa-sinova-block-shell .wp-block-post-title,
body.home.pa-sinova-block-shell .wp-block-group:has(> .wp-block-post-title:only-child),
body.home.pa-sinova-block-shell .wp-block-group:has(> .wp-block-post-featured-image:only-child),
body.pa-sinova-block-shell .wp-site-blocks > .wp-block-spacer:first-child,
body.pa-sinova-block-shell .wp-site-blocks > header.wp-block-template-part + .wp-block-spacer,
body.pa-sinova-block-shell .wp-site-blocks > main > .wp-block-spacer:first-child,
body.home.pa-sinova-block-shell .wp-site-blocks > .wp-block-spacer,
body.home.pa-sinova-block-shell .wp-block-post-content > .wp-block-spacer:first-child,
body.home.pa-sinova-block-shell .wp-block-post-content > p:empty,
body.home.pa-sinova-classic-shell .ast-breadcrumbs-wrapper,
body.home.pa-sinova-classic-shell .entry-content > .wp-block-spacer:first-child,
body.home.pa-sinova-classic-shell .entry-content > p:empty,
body.pa-sinova-classic-shell #colophon.site-footer,
body.home.pa-sinova-classic-shell .entry-header {
    display: none !important;
}
body.pa-sinova-block-shell .wp-site-blocks,
body.pa-sinova-block-shell .wp-site-blocks > main,
body.pa-sinova-block-shell .wp-site-blocks > .wp-block-group:first-of-type,
body.pa-sinova-block-shell .wp-site-blocks > main > .wp-block-group:first-child,
body.pa-sinova-block-shell .wp-block-post-content {
    margin-top: 0 !important;
    margin-block-start: 0 !important;
}
body.pa-sinova-block-shell .wp-site-blocks {
    padding-top: 0 !important;
}
body.home.pa-sinova-block-shell .wp-site-blocks > main {
    padding-top: 12px !important;
    padding-bottom: 24px !important;
}
body.home.pa-sinova-block-shell .wp-site-blocks > main > .wp-block-group:first-child {
    padding-top: 0 !important;
    padding-bottom: 0 !important;
}
body.pa-sinova-block-shell:not(.home) .wp-site-blocks > main {
    padding-top: clamp(16px, 2.2vw, 24px) !important;
    padding-bottom: clamp(24px, 3vw, 36px) !important;
}
body.pa-sinova-block-shell:not(.home) .wp-site-blocks > main > .wp-block-group:first-child,
body.pa-sinova-block-shell:not(.home) .wp-site-blocks > main > .wp-block-group:first-child > .wp-block-group:first-child {
    padding-top: 0 !important;
    padding-bottom: 0 !important;
    margin-top: 0 !important;
    margin-block-start: 0 !important;
}
body.home.pa-sinova-block-shell .wp-block-post-content {
    padding-top: 0 !important;
}
body.pa-sinova-block-shell:not(.home) .wp-site-blocks > main > h1:first-child,
body.pa-sinova-block-shell:not(.home) .wp-block-post-title {
    margin-top: 0 !important;
    margin-block-start: 0 !important;
}
body.pa-sinova-classic-shell:not(.home) .site-content,
body.pa-sinova-classic-shell:not(.home) #content.site-content {
    margin-top: 0 !important;
}
body.pa-sinova-classic-shell:not(.home) .site-content .ast-container {
    padding-top: clamp(16px, 2.2vw, 24px);
}
body.pa-sinova-block-shell .wp-site-blocks .is-layout-constrained > :where(:not(.alignfull)),
body.pa-sinova-classic-shell .ast-container {
    max-width: 1200px !important;
}
body.pa-sinova-classic-shell.home .site-content .ast-container {
    padding-top: 12px;
    padding-bottom: 24px;
}
body.pa-sinova-block-shell .wp-block-post-title,
body.pa-sinova-classic-shell:not(.home) .entry-title {
    color: var(--pa-green-dark);
    font-weight: 800;
    font-size: clamp(1.35rem, 2.3vw, 1.95rem);
    border-bottom: 3px solid var(--pa-gold);
    padding-bottom: 8px;
    margin-bottom: 16px;
}
body.pa-sinova-classic-shell:not(.home) article:has(.pa-sinova-hub) > .entry-header,
body.pa-sinova-classic-shell:not(.home) .entry-header:has(+ .entry-content .pa-sinova-hub),
body.pa-sinova-block-shell:not(.home) main:has(.pa-sinova-hub) .wp-block-post-title {
    display: none !important;
}

/* Styling Header Native Tema Astra menjadi 2 Baris Elegan & Proporsional */
body.pa-sinova-classic-shell .main-header-bar {
    background: linear-gradient(125deg, var(--pa-green-deep, #033022) 0%, var(--pa-green-dark, #05583f) 54%, var(--pa-green, #066c4e) 100%) !important;
    border-bottom: 1px solid rgba(229, 193, 88, 0.30) !important;
    box-shadow: 0 12px 30px -12px rgba(2, 44, 34, 0.28) !important;
    color: #fff !important;
    padding: 0 !important;
    line-height: 1.4 !important;
    box-sizing: border-box !important;
    transition: background-color 180ms cubic-bezier(0.23, 1, 0.32, 1), box-shadow 180ms cubic-bezier(0.23, 1, 0.32, 1), border-color 180ms ease;
}
body.pa-sinova-classic-shell .main-header-bar::after {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    bottom: -1px;
    height: 2px;
    background: linear-gradient(90deg, rgba(201, 162, 39, 0.16) 0%, rgba(229, 193, 88, 0.88) 50%, rgba(201, 162, 39, 0.16) 100%);
    pointer-events: none;
    z-index: 0;
    transition: opacity 0.16s ease;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-ma_centered.pa-sinova-classic-shell .main-header-bar::after,
html:not([data-pa-theme="dark"]) body.pa-nav-style-inline_bar.pa-sinova-classic-shell .main-header-bar::after {
    display: none !important;
}
body.pa-sinova-classic-shell .main-header-bar:has(.menu-item.is-mega-open)::after,
body.pa-sinova-classic-shell .main-header-bar:has(.menu-item:hover > .sub-menu)::after {
    opacity: 0 !important;
}
html {
    scroll-padding-top: var(--pa-sticky-offset, 72px);
    scroll-behavior: smooth;
}
html[data-pa-nomotion="1"] {
    scroll-behavior: auto !important;
}
html:has(> body.pa-sinova-portal) {
    overflow-x: clip;
    scroll-padding-top: calc(var(--pa-sticky-offset, 72px));
}
html:has(> body.admin-bar) {
    scroll-padding-top: calc(var(--pa-sticky-offset, 72px) + 32px);
}
body.pa-sinova-portal {
    overflow-x: clip !important;
}
body.pa-sinova-classic-shell #page,
body.pa-sinova-classic-shell .site {
    overflow: visible !important;
}
body.pa-sinova-portal.admin-bar {
    --pa-wpbar-h: 32px;
}
@media (max-width: 782px) {
    body.pa-sinova-portal.admin-bar {
        --pa-wpbar-h: 46px;
    }
}
body.pa-sinova-classic-shell #masthead {
    position: sticky !important;
    top: calc(var(--pa-wpbar-h, 0px) - var(--pa-brand-h, 0px)) !important;
    z-index: 9990 !important;
    overflow: visible !important;
}
@media (max-width: 921px) {
    body.pa-sinova-classic-shell #masthead {
        top: var(--pa-wpbar-h, 0px) !important;
    }
}
body.pa-sinova-classic-shell #ast-desktop-header,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-bar-wrap,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-bar {
    position: relative !important;
    z-index: 9990 !important;
    overflow: visible !important;
}
@container pa-sticky-nav scroll-state(stuck: top) {
    .main-header-bar {
        box-shadow: 0 12px 30px rgba(2, 44, 34, 0.34) !important;
    }
    body.pa-sinova-classic-shell:not(.pa-nav-style-ma_centered):not(.pa-nav-style-clean_flat):not(.pa-nav-style-inline_bar) .site-header-primary-section-right,
    body.pa-sinova-classic-shell:not(.pa-nav-style-ma_centered):not(.pa-nav-style-clean_flat):not(.pa-nav-style-inline_bar) .site-header-primary-section-center:has(.ast-builder-menu-1),
    body.pa-sinova-classic-shell:not(.pa-nav-style-ma_centered):not(.pa-nav-style-clean_flat):not(.pa-nav-style-inline_bar) .pa-nav-menu-section {
        background: rgba(var(--pa-green-deep-rgb, 2, 36, 28), 0.96) !important;
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
    }
    body.pa-sinova-block-shell:not(.pa-nav-style-ma_centered):not(.pa-nav-style-clean_flat):not(.pa-nav-style-inline_bar) .pa-shell-nav-row {
        background: rgba(var(--pa-green-deep-rgb, 2, 36, 28), 0.96);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
    }
    body.pa-nav-style-inline_bar .site-header-primary-section-right,
    body.pa-nav-style-inline_bar .site-header-primary-section-center:has(.ast-builder-menu-1),
    body.pa-nav-style-inline_bar .pa-nav-menu-section,
    body.pa-nav-style-inline_bar .pa-shell-nav-row {
        background: transparent !important;
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
    }
}
html.pa-nav-stuck body.pa-sinova-classic-shell #ast-desktop-header .main-header-bar {
    box-shadow: 0 12px 30px rgba(2, 44, 34, 0.34) !important;
}
html.pa-nav-stuck body.pa-sinova-classic-shell:not(.pa-nav-style-ma_centered):not(.pa-nav-style-clean_flat):not(.pa-nav-style-inline_bar) #ast-desktop-header .site-header-primary-section-right,
html.pa-nav-stuck body.pa-sinova-classic-shell:not(.pa-nav-style-ma_centered):not(.pa-nav-style-clean_flat):not(.pa-nav-style-inline_bar) #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
html.pa-nav-stuck body.pa-sinova-classic-shell:not(.pa-nav-style-ma_centered):not(.pa-nav-style-clean_flat):not(.pa-nav-style-inline_bar) #ast-desktop-header .pa-nav-menu-section {
    background: rgba(var(--pa-green-deep-rgb, 2, 36, 28), 0.98) !important;
}
html.pa-nav-stuck body.pa-sinova-block-shell:not(.pa-nav-style-ma_centered):not(.pa-nav-style-clean_flat):not(.pa-nav-style-inline_bar) .pa-shell-navwrap {
    background: rgba(var(--pa-green-deep-rgb, 2, 36, 28), 0.96) !important;
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    box-shadow: 0 12px 30px rgba(2, 44, 34, 0.34) !important;
}
body.pa-sinova-classic-shell #ast-desktop-header .site-primary-header-wrap {
    position: relative !important;
    z-index: 6 !important;
    max-width: 100% !important;
    width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
    box-sizing: border-box !important;
    overflow: visible !important;
}
body.pa-sinova-classic-shell #ast-desktop-header .ast-primary-header-bar {
    position: relative !important;
    z-index: 6 !important;
    overflow: visible !important;
    transition: background-color 180ms cubic-bezier(0.23, 1, 0.32, 1), box-shadow 180ms cubic-bezier(0.23, 1, 0.32, 1), border-color 180ms ease;
}
body.pa-sinova-classic-shell #ast-desktop-header .ast-builder-grid-row {
    display: flex !important;
    flex-direction: column !important;
    align-items: stretch !important;
    gap: 0 !important;
    position: static !important;
    overflow: visible !important;
}
body.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left {
    width: 100% !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
    padding: 15px max(20px, calc((100% - 1180px) / 2)) !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.09) !important;
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 12px !important;
}
body.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left:not(.pa-nav-menu-section) {
    position: relative;
    z-index: 2;
}
body.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left .ast-builder-layout-element[data-section="title_tagline"] {
    order: 1;
}
body.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left:has(.pa-header-custom-logo) .site-logo-img,
body.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left:has(.pa-header-custom-logo) .custom-logo-link,
body.pa-sinova-classic-shell .ast-mobile-header-wrap .site-header-section:has(.pa-header-custom-logo) .site-logo-img {
    display: none !important;
}
body.pa-sinova-classic-shell #ast-desktop-header .pa-header-custom-logo-link {
    order: 0;
    display: inline-flex;
    align-items: center;
    flex-shrink: 0;
    text-decoration: none !important;
}
body.pa-sinova-classic-shell #ast-desktop-header .pa-header-custom-logo,
.pa-header-custom-logo {
    display: block;
    height: 50px;
    width: auto;
    max-width: 190px;
    border-radius: 0;
    background: transparent;
    padding: 0;
    box-shadow: none;
    object-fit: contain;
    filter: drop-shadow(0 0 1px rgba(255, 255, 255, 0.52)) drop-shadow(0 3px 10px rgba(0, 0, 0, 0.34));
    transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), filter 0.25s ease;
}
body.pa-sinova-classic-shell #ast-desktop-header .pa-header-custom-logo-link:hover .pa-header-custom-logo,
.pa-header-custom-logo:hover {
    transform: scale(1.04);
    filter: drop-shadow(0 0 1.5px rgba(229, 193, 88, 0.65)) drop-shadow(0 6px 14px rgba(0, 0, 0, 0.4));
}
body.pa-logo-style-glass #ast-desktop-header .pa-header-custom-logo,
body.pa-logo-style-glass .pa-header-custom-logo,
body.pa-logo-style-glass .pa-shell-logo-img,
body.pa-logo-style-glass .pa-footer-logo-img {
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    border: 1px solid rgba(229, 193, 88, 0.35);
    border-radius: 10px;
    padding: 4px 7px;
    box-shadow: 0 4px 14px rgba(2, 44, 34, 0.24);
}
body.pa-logo-style-white #ast-desktop-header .pa-header-custom-logo,
body.pa-logo-style-white .pa-header-custom-logo,
body.pa-logo-style-white .pa-shell-logo-img,
body.pa-logo-style-white .pa-footer-logo-img {
    background: rgba(255, 255, 255, 0.96);
    border-radius: 10px;
    padding: 4px 6px;
    box-shadow: 0 4px 12px rgba(2, 44, 34, 0.2);
    filter: none;
}
body.pa-sinova-classic-shell #ast-desktop-header .pa-unified-search-btn,
.pa-unified-search-btn {
    order: 2;
    margin-left: auto;
    width: 315px;
    max-width: 100%;
    height: 40px;
    padding: 0 8px 0 14px !important;
    border-radius: 999px !important;
    border: 1px solid rgba(255, 255, 255, 0.22) !important;
    background: rgba(2, 36, 27, 0.30) !important;
    backdrop-filter: blur(8px);
    color: #e6f4ee !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 10px !important;
    font: 600 12.5px/1.2 var(--pa-font, system-ui, sans-serif) !important;
    cursor: pointer !important;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.08) !important;
    transition: background-color 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease !important;
}
body.pa-sinova-classic-shell #ast-desktop-header .pa-unified-search-btn:hover,
body.pa-sinova-classic-shell #ast-desktop-header .pa-unified-search-btn:focus,
body.pa-sinova-classic-shell #ast-desktop-header .pa-unified-search-btn:focus-visible,
.pa-unified-search-btn:hover,
.pa-unified-search-btn:focus,
.pa-unified-search-btn:focus-visible {
    background: rgba(2, 36, 27, 0.62) !important;
    border-color: rgba(229, 193, 88, 0.78) !important;
    color: #ffffff !important;
    box-shadow: 0 0 0 3px rgba(229, 193, 88, 0.18) !important;
    outline: none !important;
}
.pa-us-left {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
    overflow: hidden;
}
.pa-us-ico { width: 15px; height: 15px; color: #E5C158; flex-shrink: 0; }
.pa-us-placeholder { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #d1fae5; }
.pa-us-kbd {
    flex-shrink: 0;
    padding: 4px 9px;
    border-radius: 999px;
    background: rgba(2, 36, 27, 0.72);
    border: 1px solid rgba(229, 193, 88, 0.35);
    color: #E5C158;
    font: 700 11px/1 monospace;
}
.ast-mobile-header-wrap .pa-unified-search-btn { display: none !important; }
.ast-mobile-header-wrap .pa-header-custom-logo-link { display: inline-flex; align-items: center; flex-shrink: 0; margin-right: 8px; }
.ast-mobile-header-wrap .pa-header-custom-logo { height: 38px; max-width: 130px; padding: 0; border-radius: 0; }
body.pa-logo-style-glass .ast-mobile-header-wrap .pa-header-custom-logo,
body.pa-logo-style-white .ast-mobile-header-wrap .pa-header-custom-logo { padding: 3px; border-radius: 8px; }

body.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-right,
body.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
body.pa-sinova-classic-shell #ast-desktop-header .pa-nav-menu-section {
    width: 100% !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
    background: linear-gradient(180deg, rgba(var(--pa-green-deep-rgb, 2, 36, 28), 0.42) 0%, rgba(var(--pa-green-deep-rgb, 2, 36, 28), 0.56) 100%) !important;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.05);
    padding: 8px max(20px, calc((100% - 1180px) / 2)) !important;
    justify-content: stretch !important;
    position: relative !important;
    z-index: 6 !important;
    overflow: visible !important;
    transition: background-color 180ms cubic-bezier(0.23, 1, 0.32, 1), box-shadow 180ms cubic-bezier(0.23, 1, 0.32, 1), border-color 180ms ease;
}
body.pa-sinova-classic-shell #ast-desktop-header .ast-builder-menu-1,
body.pa-sinova-classic-shell #ast-desktop-header .ast-main-header-bar-alignment,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-bar-navigation,
body.pa-sinova-classic-shell #ast-desktop-header #primary-site-navigation-desktop,
body.pa-sinova-classic-shell #ast-desktop-header .main-navigation {
    width: 100% !important;
    line-height: 1.3 !important;
    position: static !important;
    overflow: visible !important;
}
body.pa-sinova-classic-shell .site-title {
    font-size: clamp(1.1rem, 2vw, 1.42rem) !important;
    font-weight: 800 !important;
    line-height: 1.25 !important;
    letter-spacing: -0.01em;
}
body.pa-sinova-classic-shell .site-title a,
body.pa-sinova-classic-shell .site-description { color: #ffffff !important; }
body.pa-sinova-classic-shell .site-description { color: #d1fae5 !important; font-size: 12px !important; }
body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1,
body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu {
    display: flex !important;
    flex-wrap: nowrap !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 6px !important;
    width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
    position: static !important;
    overflow: visible !important;
}
body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item,
body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item {
    flex: 0 1 auto !important;
    line-height: 1.3 !important;
    position: static !important;
}
body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .ast-menu-toggle {
    display: none !important;
}
body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link,
body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:last-child > .menu-link,
body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .menu-item > .menu-link {
    color: #ffffff !important;
    font-weight: 700 !important;
    font-size: 13px !important;
    line-height: 1.3 !important;
    height: auto !important;
    margin: 0 !important;
    padding: 8px 16px !important;
    border-radius: 999px !important;
    border: 1px solid transparent !important;
    border-bottom: 1px solid transparent !important;
    white-space: nowrap !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 6px !important;
    box-sizing: border-box !important;
    transition: background-color 0.16s ease, color 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease !important;
}
@media (max-width: 1220px) and (min-width: 922px) {
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link,
    body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .menu-item > .menu-link {
        padding: 7px 9px !important;
        font-size: 11.6px !important;
        gap: 4px !important;
    }
}
@media (min-width: 922px) {
    body.pa-sinova-classic-shell:not(.pa-nav-style-ma_centered) #ast-desktop-header #ast-hf-menu-1.pa-nav-dense > .menu-item > .menu-link {
        padding: 7px 10px !important;
        font-size: 12px !important;
        gap: 4px !important;
    }
    body.pa-sinova-classic-shell:not(.pa-nav-style-ma_centered) #ast-desktop-header #ast-hf-menu-1.pa-nav-ultra-dense > .menu-item > .menu-link {
        padding: 6px 8px !important;
        font-size: 11.2px !important;
        gap: 3px !important;
    }
}
body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-item > .menu-link,
body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-ancestor > .menu-link,
body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-page-ancestor > .menu-link,
body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .current-menu-item > .menu-link,
body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .current-menu-ancestor > .menu-link,
body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .current-page-ancestor > .menu-link {
    color: var(--pa-gold-light, #E5C158) !important;
    background: rgba(255, 255, 255, 0.10) !important;
    border-color: rgba(229, 193, 88, 0.26) !important;
}
body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link:hover,
body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .menu-link,
body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .menu-item > .menu-link:hover,
body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .menu-item.is-mega-open > .menu-link {
    color: var(--pa-gold-light, #E5C158) !important;
    background: rgba(255, 255, 255, 0.14) !important;
    border-color: rgba(229, 193, 88, 0.38) !important;
    box-shadow: 0 4px 14px rgba(2, 44, 34, 0.18) !important;
}
body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link .ast-header-navigation-arrow,
body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item > .menu-link .ast-header-navigation-arrow {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    position: static !important;
    width: auto !important;
    height: auto !important;
    min-width: 24px !important;
    min-height: 24px !important;
    margin: 0 -4px 0 0 !important;
    padding: 0 !important;
    line-height: 1 !important;
    flex-shrink: 0 !important;
    color: rgba(229, 193, 88, 0.85) !important;
}
body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link .ast-icon.icon-arrow,
body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item > .menu-link .ast-icon.icon-arrow {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    margin: 0 !important;
    padding: 0 !important;
    line-height: 1 !important;
}
body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link svg.ast-arrow-svg,
body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item > .menu-link svg.ast-arrow-svg {
    position: static !important;
    top: 0 !important;
    left: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    width: 10px !important;
    height: 10px !important;
    display: block !important;
    color: currentColor !important;
    fill: currentColor !important;
    transform-origin: center center !important;
    transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1) !important;
}
body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .menu-link .ast-header-navigation-arrow,
body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item.is-mega-open > .menu-link .ast-header-navigation-arrow {
    color: #E5C158 !important;
}
body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .menu-link svg.ast-arrow-svg,
body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item.is-mega-open > .menu-link svg.ast-arrow-svg {
    transform: rotate(180deg) !important;
}
/* Opsi Navbar Bergaya Mahkamah Agung RI (White Centered Logo Split Navbar — Opsional) */
@media (min-width: 922px) {
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .ast-above-header-wrap,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left:not(.pa-nav-menu-section),
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .site-branding {
        display: none !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell .main-header-bar,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-right,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .pa-nav-menu-section {
        background: #ffffff !important;
        background-color: #ffffff !important;
        color: #0f172a !important;
        box-shadow: 0 6px 20px -10px rgba(2, 44, 34, 0.16) !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-right,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .pa-nav-menu-section {
        padding: 9px max(16px, calc((100% - 1180px) / 2)) !important;
        border-bottom: 1px solid #e2e8f0 !important;
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell .main-header-bar::after {
        height: 2px;
        opacity: 0.55;
    }
    html.pa-nav-stuck body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-right,
    html.pa-nav-stuck body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
    html.pa-nav-stuck body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .pa-nav-menu-section {
        background: rgba(255, 255, 255, 0.96) !important;
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu {
        justify-content: center !important;
        align-items: stretch !important;
        flex-wrap: nowrap !important;
        max-width: 1180px !important;
        width: 100% !important;
        box-sizing: border-box !important;
        margin-inline: auto !important;
        gap: clamp(2px, 0.4vw, 7px) !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item {
        display: inline-flex !important;
        align-items: center !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > li.menu-item-home:not(.menu-item-has-children),
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > li.menu-item-home:not(.menu-item-has-children),
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > li.pa-ma-home-hidden,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > li.pa-ma-home-hidden {
        display: none !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1.pa-nav-dense,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu.pa-nav-dense {
        gap: clamp(1px, 0.24vw, 4px) !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:last-child > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .menu-item > .menu-link {
        color: #0f172a !important;
        font-size: clamp(10.4px, 0.82vw, 11.8px) !important;
        font-weight: 700 !important;
        letter-spacing: 0.012em;
        text-transform: uppercase;
        padding: 7px clamp(5px, 0.6vw, 10px) !important;
        border-radius: 8px !important;
        border: 1px solid transparent !important;
        white-space: nowrap !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1.pa-nav-dense > .menu-item > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1.pa-nav-dense > .menu-item:last-child > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu.pa-nav-dense > .menu-item > .menu-link {
        font-size: clamp(9.8px, 0.74vw, 11.1px) !important;
        letter-spacing: 0.005em !important;
        padding: 6px clamp(4px, 0.45vw, 7px) !important;
        gap: 3px !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1.pa-nav-ultra-dense > .menu-item > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1.pa-nav-ultra-dense > .menu-item:last-child > .menu-link {
        font-size: clamp(9.2px, 0.68vw, 10.3px) !important;
        letter-spacing: 0 !important;
        padding: 5px 5px !important;
        gap: 2px !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link ._mi {
        font-size: 13px !important;
        margin-right: 3px !important;
        line-height: 1 !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link .ast-header-navigation-arrow,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item > .menu-link .ast-header-navigation-arrow {
        min-width: 12px !important;
        min-height: 14px !important;
        margin: 0 0 0 2px !important;
        color: rgba(var(--pa-green-rgb, 5, 110, 79), 0.72) !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .menu-link .ast-header-navigation-arrow,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item.is-mega-open > .menu-link .ast-header-navigation-arrow {
        color: var(--pa-green, #056e4f) !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-item > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-ancestor > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-page-ancestor > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .current-menu-item > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .current-menu-ancestor > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .current-page-ancestor > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link:hover,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .menu-link {
        color: var(--pa-green, #056e4f) !important;
        background: rgba(var(--pa-green-rgb, 5, 110, 79), 0.08) !important;
        border-color: rgba(var(--pa-green-rgb, 5, 110, 79), 0.24) !important;
        box-shadow: none !important;
    }
    body.pa-nav-style-ma_centered .pa-nav-center-brand {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        padding: 0 clamp(6px, 1.1vw, 18px);
        flex-shrink: 0;
    }
    body.pa-nav-style-ma_centered .pa-nav-dense .pa-nav-center-brand {
        padding: 0 clamp(6px, 0.75vw, 12px) !important;
    }
    body.pa-nav-style-ma_centered .pa-nav-center-link {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none !important;
        padding: 2px;
        border-radius: 10px;
    }
    body.pa-nav-style-ma_centered .pa-nav-center-link:focus-visible {
        outline: 2px solid var(--pa-gold, #C9A227);
        outline-offset: 2px;
    }
    body.pa-nav-style-ma_centered .pa-nav-center-brand.is-home-active .pa-nav-center-link::after {
        content: "";
        position: absolute;
        bottom: -4px;
        left: 50%;
        transform: translateX(-50%);
        width: 20px;
        height: 2.5px;
        border-radius: 999px;
        background: var(--pa-gold, #C9A227);
    }
    body.pa-nav-style-ma_centered .pa-nav-center-logo {
        height: 44px;
        width: auto;
        max-width: 130px;
        object-fit: contain;
        display: block;
        filter: drop-shadow(0 2px 6px rgba(2, 44, 34, 0.14));
        transition: transform 0.2s ease;
    }
    body.pa-nav-style-ma_centered .pa-nav-dense .pa-nav-center-logo {
        height: 38px;
        max-width: 108px;
    }
    body.pa-nav-style-ma_centered .pa-nav-center-link:hover .pa-nav-center-logo {
        transform: scale(1.06);
    }
    body.pa-nav-style-ma_centered .pa-nav-center-emblem {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--pa-green-dark, #043927), var(--pa-green, #056e4f));
        border: 2px solid var(--pa-gold, #C9A227);
        color: var(--pa-gold-light, #E5C158);
        font-weight: 900;
        font-size: 14px;
    }
    body.pa-nav-style-ma_centered .pa-nav-search-li {
        display: inline-flex !important;
        align-items: center;
        margin-left: 4px;
    }
    body.pa-nav-style-ma_centered .pa-nav-ma-search-btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 36px !important;
        height: 36px !important;
        min-width: 0 !important;
        padding: 0 !important;
        line-height: 1 !important;
        border-radius: 999px !important;
        border: 1px solid #cbd5e1 !important;
        background: #f8fafc !important;
        color: var(--pa-green, #056e4f) !important;
        cursor: pointer;
        transition: background-color 0.16s ease, border-color 0.16s ease;
    }
    body.pa-nav-style-ma_centered .pa-nav-dense .pa-nav-ma-search-btn {
        width: 32px !important;
        height: 32px !important;
    }
    body.pa-nav-style-ma_centered .pa-nav-ma-search-btn svg {
        width: 15px !important;
        height: 15px !important;
        min-width: 15px !important;
        display: block !important;
        flex-shrink: 0 !important;
        stroke: currentColor !important;
    }
    body.pa-nav-style-ma_centered .pa-nav-ma-search-btn:hover,
    body.pa-nav-style-ma_centered .pa-nav-ma-search-btn:focus-visible {
        background: rgba(var(--pa-green-rgb, 5, 110, 79), 0.08) !important;
        border-color: var(--pa-green, #056e4f) !important;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-classic-shell .main-header-bar,
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-right,
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .pa-nav-menu-section {
        background: #0d1d16 !important;
        background-color: #0d1d16 !important;
        border-bottom-color: #243f31 !important;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link {
        color: #e6f4ee !important;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link .ast-header-navigation-arrow {
        color: rgba(229, 193, 88, 0.72) !important;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-item > .menu-link,
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-ancestor > .menu-link,
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-page-ancestor > .menu-link,
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .current-menu-item > .menu-link,
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .current-menu-ancestor > .menu-link,
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .current-page-ancestor > .menu-link,
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link:hover,
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .menu-link {
        color: #E5C158 !important;
        background: rgba(201, 162, 39, 0.14) !important;
        border-color: rgba(229, 193, 88, 0.32) !important;
    }
    html[data-pa-theme="dark"].pa-nav-stuck body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-right,
    html[data-pa-theme="dark"].pa-nav-stuck body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
    html[data-pa-theme="dark"].pa-nav-stuck body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .pa-nav-menu-section {
        background: rgba(13, 29, 22, 0.96) !important;
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
    }
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered .pa-nav-center-brand.is-home-active .pa-nav-center-link::after {
        background: #E5C158;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered .pa-nav-ma-search-btn {
        background: #182a20 !important;
        border-color: #355241 !important;
        color: #E5C158 !important;
    }
}
@media (min-width: 922px) and (max-width: 1220px) {
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-right,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .pa-nav-menu-section {
        padding: 8px 10px !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu {
        gap: 2px !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:last-child > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .menu-item > .menu-link {
        font-size: 10.6px !important;
        letter-spacing: 0.005em !important;
        padding: 6px 6px !important;
        gap: 3px !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1.pa-nav-dense > .menu-item > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1.pa-nav-dense > .menu-item:last-child > .menu-link {
        font-size: 9.8px !important;
        padding: 5px 4.5px !important;
        gap: 2px !important;
    }
    body.pa-nav-style-ma_centered .pa-nav-center-brand {
        padding: 0 5px !important;
    }
    body.pa-nav-style-ma_centered .pa-nav-center-logo {
        height: 36px !important;
        max-width: 96px !important;
    }
}
@media (min-width: 922px) and (max-width: 1120px) {
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-right,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header .pa-nav-menu-section {
        padding: 6px 6px !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu {
        gap: 1px !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:last-child > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .menu-item > .menu-link {
        font-size: 9.6px !important;
        letter-spacing: 0 !important;
        padding: 5px 4.5px !important;
        gap: 2px !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1.pa-nav-dense > .menu-item > .menu-link,
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1.pa-nav-dense > .menu-item:last-child > .menu-link {
        font-size: 9px !important;
        padding: 4.5px 3.5px !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link .ast-header-navigation-arrow {
        min-width: 10px !important;
        margin: 0 0 0 1px !important;
    }
    body.pa-nav-style-ma_centered .pa-nav-center-brand { padding: 0 3px !important; }
    body.pa-nav-style-ma_centered .pa-nav-center-logo { height: 32px !important; max-width: 82px !important; }
    body.pa-nav-style-ma_centered .pa-nav-ma-search-btn { width: 30px !important; height: 30px !important; }
}
@media (min-width: 961px) {
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-masthead {
        display: none !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-navwrap {
        background: #ffffff !important;
        border-bottom: 1px solid #e2e8f0 !important;
        box-shadow: 0 6px 20px -10px rgba(2, 44, 34, 0.14) !important;
    }
    html.pa-nav-stuck body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-navwrap {
        background: rgba(255, 255, 255, 0.96) !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu {
        justify-content: center;
        align-items: stretch;
        flex-wrap: nowrap;
        max-width: 1180px;
        width: 100%;
        box-sizing: border-box;
        margin-inline: auto;
        gap: clamp(2px, 0.65vw, 11px);
    }
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu > li {
        display: inline-flex;
        align-items: center;
    }
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu > li.menu-item-home:not(.menu-item-has-children),
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu > li.pa-ma-home-hidden {
        display: none !important;
    }
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu.pa-nav-dense {
        gap: clamp(1px, 0.25vw, 5px);
    }
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu > li:not(.pa-nav-center-brand):not(.pa-nav-search-li) > a {
        color: #0f172a;
        font-size: clamp(10.8px, 0.86vw, 12.2px);
        text-transform: uppercase;
        letter-spacing: 0.015em;
        padding: 7px clamp(6px, 0.72vw, 11px);
        border-radius: 8px;
        white-space: nowrap;
    }
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu.pa-nav-dense > li:not(.pa-nav-center-brand):not(.pa-nav-search-li) > a {
        font-size: clamp(9.8px, 0.74vw, 11.1px);
        letter-spacing: 0.005em;
        padding: 6px clamp(4px, 0.45vw, 7px);
    }
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu.pa-nav-ultra-dense > li:not(.pa-nav-center-brand):not(.pa-nav-search-li) > a {
        font-size: clamp(9.2px, 0.68vw, 10.3px);
        padding: 5px 5px;
    }
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu > li:not(.pa-nav-center-brand):not(.pa-nav-search-li) > a:hover,
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu > li.is-mega-open > a,
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu > li.current-menu-item > a,
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu > li.current-menu-ancestor > a,
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu > li.current-page-ancestor > a {
        color: var(--pa-green, #056e4f);
        background: rgba(var(--pa-green-rgb, 5, 110, 79), 0.08);
        border-color: rgba(var(--pa-green-rgb, 5, 110, 79), 0.24);
        box-shadow: none;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-navwrap {
        background: #0d1d16 !important;
        border-bottom-color: #243f31 !important;
    }
    html[data-pa-theme="dark"].pa-nav-stuck body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-navwrap {
        background: rgba(13, 29, 22, 0.96) !important;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu > li:not(.pa-nav-center-brand):not(.pa-nav-search-li) > a {
        color: #e6f4ee;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu > li:not(.pa-nav-center-brand):not(.pa-nav-search-li) > a:hover,
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu > li.is-mega-open > a,
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu > li.current-menu-item > a,
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu > li.current-menu-ancestor > a,
    html[data-pa-theme="dark"] body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu > li.current-page-ancestor > a {
        color: #E5C158;
        background: rgba(201, 162, 39, 0.14);
        border-color: rgba(229, 193, 88, 0.32);
    }
}
@media (min-width: 961px) and (max-width: 1220px) {
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu {
        gap: 2px;
    }
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu > li:not(.pa-nav-center-brand):not(.pa-nav-search-li) > a {
        font-size: 10.6px;
        padding: 6px 6px;
        letter-spacing: 0.005em;
    }
    body.pa-nav-style-ma_centered.pa-sinova-block-shell .pa-shell-menu.pa-nav-dense > li:not(.pa-nav-center-brand):not(.pa-nav-search-li) > a {
        font-size: 9.8px;
        padding: 5px 4.5px;
    }
}
@media (max-width: 921px) {
    .pa-nav-center-brand,
    .pa-nav-search-li {
        display: none !important;
    }
}
@media (min-width: 922px) {
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.pa-mega-anchor-self,
    body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item.pa-mega-anchor-self,
    .pa-shell-navwrap .pa-shell-menu > li.pa-mega-anchor-self {
        position: relative !important;
    }
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open,
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:hover,
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:focus-within,
    .pa-shell-navwrap .pa-shell-menu > li.is-mega-open,
    .pa-shell-navwrap .pa-shell-menu > li:hover,
    .pa-shell-navwrap .pa-shell-menu > li:focus-within {
        z-index: 40 !important;
    }
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .sub-menu,
    body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item > .sub-menu,
    .pa-shell-navwrap .pa-shell-menu > li > .pa-shell-submenu {
        position: absolute !important;
        left: 50% !important;
        right: auto !important;
        top: calc(100% + 8px) !important;
        width: min(860px, calc(100vw - 28px)) !important;
        max-width: 860px !important;
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        border: 1px solid rgba(15, 23, 42, 0.10) !important;
        border-top: 2.5px solid var(--pa-gold, #C9A227) !important;
        border-radius: 12px !important;
        box-shadow: 0 22px 48px -14px rgba(2, 44, 34, 0.20), 0 4px 12px -2px rgba(15, 23, 42, 0.06) !important;
        max-height: none !important;
        overflow: visible !important;
        display: block !important;
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
        transform: translate(calc(-50% + var(--pa-mega-shift, 0px)), 6px) scale(0.985) !important;
        transform-origin: top center !important;
        transition: opacity 150ms cubic-bezier(0.23, 1, 0.32, 1), transform 150ms cubic-bezier(0.23, 1, 0.32, 1), visibility 0s linear 150ms !important;
        z-index: 9999 !important;
    }
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .sub-menu[data-mega-size="xs"],
    body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item > .sub-menu[data-mega-size="xs"],
    .pa-shell-navwrap .pa-shell-menu > li > .pa-shell-submenu[data-mega-size="xs"] {
        left: 0 !important;
        width: min(340px, calc(100vw - 28px)) !important;
        max-width: 340px !important;
        transform: translate(var(--pa-mega-shift, 0px), 6px) scale(0.985) !important;
        transform-origin: top left !important;
    }
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .sub-menu[data-mega-size="sm"],
    body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item > .sub-menu[data-mega-size="sm"],
    .pa-shell-navwrap .pa-shell-menu > li > .pa-shell-submenu[data-mega-size="sm"] {
        left: 0 !important;
        width: min(560px, calc(100vw - 28px)) !important;
        max-width: 560px !important;
        transform: translate(var(--pa-mega-shift, 0px), 6px) scale(0.985) !important;
        transform-origin: top left !important;
    }
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .sub-menu[data-mega-size="md"],
    body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item > .sub-menu[data-mega-size="md"],
    .pa-shell-navwrap .pa-shell-menu > li > .pa-shell-submenu[data-mega-size="md"] {
        width: min(760px, calc(100vw - 28px)) !important;
        max-width: 760px !important;
    }
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .sub-menu[data-mega-size="lg"],
    body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item > .sub-menu[data-mega-size="lg"],
    .pa-shell-navwrap .pa-shell-menu > li > .pa-shell-submenu[data-mega-size="lg"] {
        width: min(920px, calc(100vw - 28px)) !important;
        max-width: 920px !important;
    }
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .sub-menu::before,
    .pa-shell-navwrap .pa-shell-menu > li > .pa-shell-submenu::before {
        content: "";
        position: absolute;
        left: 0;
        right: 0;
        top: -18px;
        height: 18px;
    }
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .sub-menu,
    body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item.is-mega-open > .sub-menu,
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:not(.is-mega-closed):hover > .sub-menu,
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:not(.is-mega-closed):focus-within > .sub-menu,
    .pa-shell-navwrap .pa-shell-menu > li.is-mega-open > .pa-shell-submenu,
    .pa-shell-navwrap .pa-shell-menu > li:not(.is-mega-closed):hover > .pa-shell-submenu,
    .pa-shell-navwrap .pa-shell-menu > li:not(.is-mega-closed):focus-within > .pa-shell-submenu {
        opacity: 1 !important;
        visibility: visible !important;
        pointer-events: auto !important;
        transform: translate(calc(-50% + var(--pa-mega-shift, 0px)), 0) scale(1) !important;
        transition: opacity 200ms cubic-bezier(0.23, 1, 0.32, 1), transform 200ms cubic-bezier(0.23, 1, 0.32, 1), visibility 0s !important;
    }
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.pa-mega-anchor-self.is-mega-open > .sub-menu,
    body.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item.pa-mega-anchor-self.is-mega-open > .sub-menu,
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.pa-mega-anchor-self:not(.is-mega-closed):hover > .sub-menu,
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.pa-mega-anchor-self:not(.is-mega-closed):focus-within > .sub-menu,
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .sub-menu[data-mega-size="xs"],
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:not(.is-mega-closed):hover > .sub-menu[data-mega-size="xs"],
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:not(.is-mega-closed):focus-within > .sub-menu[data-mega-size="xs"],
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .sub-menu[data-mega-size="sm"],
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:not(.is-mega-closed):hover > .sub-menu[data-mega-size="sm"],
    body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:not(.is-mega-closed):focus-within > .sub-menu[data-mega-size="sm"],
    .pa-shell-navwrap .pa-shell-menu > li.pa-mega-anchor-self.is-mega-open > .pa-shell-submenu,
    .pa-shell-navwrap .pa-shell-menu > li.pa-mega-anchor-self:not(.is-mega-closed):hover > .pa-shell-submenu,
    .pa-shell-navwrap .pa-shell-menu > li.pa-mega-anchor-self:not(.is-mega-closed):focus-within > .pa-shell-submenu,
    .pa-shell-navwrap .pa-shell-menu > li.is-mega-open > .pa-shell-submenu[data-mega-size="xs"],
    .pa-shell-navwrap .pa-shell-menu > li:not(.is-mega-closed):hover > .pa-shell-submenu[data-mega-size="xs"],
    .pa-shell-navwrap .pa-shell-menu > li:not(.is-mega-closed):focus-within > .pa-shell-submenu[data-mega-size="xs"],
    .pa-shell-navwrap .pa-shell-menu > li.is-mega-open > .pa-shell-submenu[data-mega-size="sm"],
    .pa-shell-navwrap .pa-shell-menu > li:not(.is-mega-closed):hover > .pa-shell-submenu[data-mega-size="sm"],
    .pa-shell-navwrap .pa-shell-menu > li:not(.is-mega-closed):focus-within > .pa-shell-submenu[data-mega-size="sm"] {
        transform: translate(var(--pa-mega-shift, 0px), 0) scale(1) !important;
    }
    #ast-hf-menu-1.has-mega-active > .menu-item.is-mega-open > .sub-menu,
    .pa-shell-menu.has-mega-active > li.is-mega-open > .pa-shell-submenu {
        transition-duration: 120ms !important;
    }
    @media (prefers-reduced-motion: reduce) {
        body.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .sub-menu,
        .pa-shell-navwrap .pa-shell-menu > li > .pa-shell-submenu {
            transition: opacity 120ms ease, visibility 0s linear 120ms !important;
        }
    }
}
body.pa-sinova-classic-shell .ast-mobile-header-wrap .ast-primary-header-bar {
    padding: 10px 14px !important;
    min-height: 60px;
}
body.pa-sinova-classic-shell .ast-mobile-header-wrap .site-title {
    font-size: clamp(0.95rem, 3.6vw, 1.14rem) !important;
    line-height: 1.25 !important;
}
body.pa-sinova-classic-shell .ast-mobile-menu-buttons .menu-toggle,
body.pa-sinova-classic-shell #ast-mobile-header [data-section="section-header-mobile-trigger"] .ast-button-wrap .menu-toggle,
body.pa-sinova-classic-shell #ast-mobile-header .ast-mobile-menu-trigger-minimal {
    background: rgba(255, 255, 255, 0.12) !important;
    background-color: rgba(255, 255, 255, 0.12) !important;
    border: 1.5px solid rgba(229, 193, 88, 0.65) !important;
    color: #E5C158 !important;
    border-radius: 10px !important;
    min-width: 42px !important;
    min-height: 42px !important;
    padding: 6px 8px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    transition: background-color 0.16s ease, border-color 0.16s ease, transform 0.14s ease;
}
body.pa-sinova-classic-shell #ast-mobile-header .menu-toggle svg.ast-mobile-svg {
    fill: #E5C158 !important;
    color: #E5C158 !important;
    width: 22px !important;
    height: 22px !important;
}
body.pa-sinova-classic-shell .ast-mobile-menu-buttons .menu-toggle:hover,
body.pa-sinova-classic-shell .ast-mobile-menu-buttons .menu-toggle[aria-expanded="true"],
body.pa-sinova-classic-shell #ast-mobile-header [data-section="section-header-mobile-trigger"] .ast-button-wrap .menu-toggle:hover,
body.pa-sinova-classic-shell #ast-mobile-header [data-section="section-header-mobile-trigger"] .ast-button-wrap .menu-toggle[aria-expanded="true"] {
    background: rgba(201, 162, 39, 0.25) !important;
    background-color: rgba(201, 162, 39, 0.25) !important;
    border-color: #E5C158 !important;
}
body.pa-sinova-classic-shell.ast-main-header-nav-open #masthead,
body.pa-sinova-classic-shell.ast-main-header-nav-open #ast-mobile-header,
body.pa-sinova-classic-shell.ast-main-header-nav-open .ast-mobile-header-content,
body.pa-sinova-classic-shell.ast-popup-nav-open .ast-mobile-popup-drawer {
    z-index: 99995 !important;
}
body.pa-sinova-classic-shell.ast-main-header-nav-open #pa-aco-float,
body.pa-sinova-classic-shell.ast-main-header-nav-open #pa-a11y-dock,
body.pa-sinova-classic-shell.ast-popup-nav-open #pa-aco-float,
body.pa-sinova-classic-shell.ast-popup-nav-open #pa-a11y-dock {
    opacity: 0 !important;
    pointer-events: none !important;
}
body.pa-sinova-classic-shell #ast-mobile-header .ast-mobile-header-content,
body.pa-sinova-classic-shell #ast-mobile-header .ast-builder-menu-mobile,
body.pa-sinova-classic-shell #ast-mobile-header .ast-builder-menu-mobile .main-navigation,
body.pa-sinova-classic-shell #ast-mobile-header .ast-builder-menu-mobile .main-header-menu,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .ast-mobile-popup-inner,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .main-header-menu {
    background: #032d20 !important;
    background-color: #032d20 !important;
}
body.pa-sinova-classic-shell #ast-mobile-header .ast-mobile-header-content,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .ast-mobile-popup-inner {
    border-top: 2px solid rgba(201, 162, 39, 0.72) !important;
    box-shadow: 0 22px 46px -12px rgba(2, 24, 18, 0.56) !important;
    padding: 12px 12px 20px !important;
}
body.pa-sinova-classic-shell #ast-mobile-header .ast-mobile-header-content {
    max-height: calc(100vh - 72px);
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
}
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .ast-mobile-popup-header {
    padding: 8px 6px 10px !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.12);
    margin-bottom: 10px;
}
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .menu-toggle-close {
    border-radius: 10px !important;
    border: 1px solid rgba(229, 193, 88, 0.5) !important;
    background: #063b2b !important;
    color: #E5C158 !important;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .main-header-menu {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 0 !important;
    margin: 0 !important;
    background: #032d20 !important;
    background-color: #032d20 !important;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu > .menu-item,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .main-header-menu > .menu-item {
    position: relative;
    border-radius: 10px;
    border-bottom: 0 !important;
    background: transparent !important;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu > .menu-item > .menu-link,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .main-header-menu > .menu-item > .menu-link {
    display: flex !important;
    align-items: center !important;
    min-height: 46px;
    padding: 11px 52px 11px 14px !important;
    border-radius: 10px !important;
    border: 1px solid #0e523d !important;
    background: #063b2b !important;
    background-color: #063b2b !important;
    color: #f8fafc !important;
    font-size: 14.5px !important;
    font-weight: 700 !important;
    line-height: 1.35 !important;
    transition: background-color 0.16s ease, color 0.16s ease, border-color 0.16s ease;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu > .menu-item > .menu-link .dropdown-menu-toggle,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .main-header-menu > .menu-item > .menu-link .dropdown-menu-toggle,
body.pa-sinova-classic-shell #ast-hf-mobile-menu .sub-menu .menu-link > .ast-icon.icon-arrow,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .sub-menu .menu-link > .ast-icon.icon-arrow {
    display: none !important;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu > .current-menu-item > .menu-link,
body.pa-sinova-classic-shell #ast-hf-mobile-menu > .current-menu-ancestor > .menu-link,
body.pa-sinova-classic-shell #ast-hf-mobile-menu > .ast-submenu-expanded > .menu-link,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .main-header-menu > .current-menu-item > .menu-link,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .main-header-menu > .current-menu-ancestor > .menu-link,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .main-header-menu > .ast-submenu-expanded > .menu-link {
    background: #0c4f3a !important;
    background-color: #0c4f3a !important;
    border-color: rgba(229, 193, 88, 0.58) !important;
    color: #E5C158 !important;
    box-shadow: inset 3px 0 0 #E5C158;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu .ast-menu-toggle,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .ast-menu-toggle {
    top: 5px !important;
    right: 6px !important;
    width: 36px !important;
    height: 36px !important;
    padding: 0 !important;
    margin: 0 !important;
    border-radius: 8px !important;
    background: #094633 !important;
    background-color: #094633 !important;
    border: 1px solid rgba(229, 193, 88, 0.45) !important;
    color: #E5C158 !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    box-shadow: none !important;
    transition: background-color 0.16s ease, border-color 0.16s ease;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu .ast-menu-toggle[aria-expanded="true"],
body.pa-sinova-classic-shell #ast-hf-mobile-menu .ast-submenu-expanded > .ast-menu-toggle,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .ast-menu-toggle[aria-expanded="true"],
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .ast-submenu-expanded > .ast-menu-toggle {
    background: rgba(201, 162, 39, 0.25) !important;
    background-color: rgba(201, 162, 39, 0.25) !important;
    border-color: #E5C158 !important;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu .ast-menu-toggle svg.ast-arrow-svg,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .ast-menu-toggle svg.ast-arrow-svg {
    width: 11px !important;
    height: 11px !important;
    fill: currentColor !important;
    transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1) !important;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu .ast-menu-toggle[aria-expanded="true"] svg.ast-arrow-svg,
body.pa-sinova-classic-shell #ast-hf-mobile-menu .ast-submenu-expanded > .ast-menu-toggle svg.ast-arrow-svg,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .ast-menu-toggle[aria-expanded="true"] svg.ast-arrow-svg,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .ast-submenu-expanded > .ast-menu-toggle svg.ast-arrow-svg {
    transform: rotate(180deg) !important;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu > .menu-item > .sub-menu,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .main-header-menu > .menu-item > .sub-menu {
    background: #022118 !important;
    background-color: #022118 !important;
    border: 1px solid #0e4a37 !important;
    border-left: 2.5px solid #C9A227 !important;
    border-radius: 10px !important;
    margin: 5px 0 8px 8px !important;
    padding: 6px !important;
    width: auto !important;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu .sub-menu .menu-item {
    position: relative;
    border-bottom: 0 !important;
    background: transparent !important;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu .sub-menu .menu-link,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .sub-menu .menu-link {
    display: flex !important;
    align-items: center !important;
    gap: 8px;
    min-height: 40px;
    padding: 9px 44px 9px 12px !important;
    border-radius: 8px !important;
    border: 0 !important;
    border-bottom: 0 !important;
    color: #ecfdf5 !important;
    font-size: 13.5px !important;
    font-weight: 600 !important;
    line-height: 1.38 !important;
    background: transparent !important;
    background-color: transparent !important;
    transition: background-color 0.14s ease, color 0.14s ease;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu .sub-menu .menu-link::before,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .sub-menu .menu-link::before {
    content: "•";
    color: #E5C158;
    font-size: 14px;
    line-height: 1;
    flex-shrink: 0;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu .sub-menu .menu-link:hover,
body.pa-sinova-classic-shell #ast-hf-mobile-menu .sub-menu .current-menu-item > .menu-link,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .sub-menu .menu-link:hover,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .sub-menu .current-menu-item > .menu-link {
    background: #0a4633 !important;
    background-color: #0a4633 !important;
    color: #E5C158 !important;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu .sub-menu .sub-menu,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .sub-menu .sub-menu {
    background: #011711 !important;
    background-color: #011711 !important;
    border: 1px solid #0b3c2d !important;
    border-left: 2px solid rgba(229, 193, 88, 0.55) !important;
    border-radius: 8px !important;
    margin: 4px 2px 6px 12px !important;
    padding: 4px 6px !important;
    width: auto !important;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu .sub-menu .sub-menu .menu-link,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .sub-menu .sub-menu .menu-link {
    padding: 8px 12px !important;
    font-size: 13px !important;
    font-weight: 500 !important;
    color: #e2e8f0 !important;
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu .sub-menu .sub-menu .menu-link::before,
body.pa-sinova-classic-shell .ast-mobile-popup-drawer .sub-menu .sub-menu .menu-link::before {
    content: "↳";
    font-size: 11.5px;
    color: rgba(229, 193, 88, 0.85);
}
body.pa-sinova-classic-shell #ast-hf-mobile-menu .sub-menu .ast-menu-toggle {
    top: 3px !important;
    right: 4px !important;
    width: 32px !important;
    height: 32px !important;
}
.pa-mobile-quick-search-wrap,
.pa-mobile-quick-search-item {
    list-style: none !important;
    margin: 0 0 8px !important;
    padding: 0 !important;
    width: 100%;
}
.pa-mobile-quick-search {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 10px 13px;
    border-radius: 10px;
    background: #063b2b !important;
    background-color: #063b2b !important;
    border: 1px solid rgba(229, 193, 88, 0.45);
    color: #f8fafc !important;
    font: 600 13px/1.3 'Inter', system-ui, sans-serif;
    text-align: left;
    cursor: pointer;
    box-sizing: border-box;
    transition: background-color 0.15s ease, border-color 0.15s ease;
}
.pa-mobile-quick-search:hover,
.pa-mobile-quick-search:focus-visible {
    background: #0c4f3a !important;
    border-color: #E5C158;
    color: #ffffff !important;
}
.pa-mobile-quick-search svg { color: #E5C158; flex-shrink: 0; }
.pa-shell-nav-row > .pa-mobile-quick-search-wrap {
    display: none !important;
}
@media (max-width: 960px) {
    .pa-shell-nav-row.is-menu-open > .pa-mobile-quick-search-wrap,
    .pa-shell-nav-row:has(> .pa-shell-menu.is-open) > .pa-mobile-quick-search-wrap {
        display: block !important;
        margin: 6px 0 2px !important;
    }
    html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-nav-row > .pa-mobile-quick-search-wrap .pa-mobile-quick-search {
        background: #f0f7f4 !important;
        background-color: #f0f7f4 !important;
        border-color: #cbe2d7;
        color: #043927 !important;
    }
    html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-nav-row > .pa-mobile-quick-search-wrap .pa-mobile-quick-search svg {
        color: #056e4f;
    }
}

/* Mega Menu Formal & Sub-Menu Bertingkat Responsif (Collapsible on Hover/Focus/Click) */
.pa-mega-panel {
    list-style: none !important;
    box-sizing: border-box !important;
}
.pa-mega-panel > li {
    list-style: none !important;
    margin: 0 !important;
    width: 100% !important;
    box-sizing: border-box !important;
}
.pa-mega-panel > li.pa-mega-head {
    padding: 10px 15px 9px !important;
    border-bottom: 1px solid rgba(15, 23, 42, 0.07);
    border-radius: 12px 12px 0 0;
    display: flex !important;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    background: #fafcfb;
}
.pa-mega-panel[data-mega-size="xs"] .pa-mega-head-hint,
.pa-mega-panel[data-mega-size="xs"] > li.pa-mega-foot {
    display: none !important;
}
.pa-mega-head-left {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.pa-mega-head-title {
    margin: 0;
    font-size: 13.5px;
    font-weight: 800;
    color: var(--pa-green-dark, #043927);
    letter-spacing: -0.01em;
}
.pa-mega-count-pill {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 999px;
    background: rgba(var(--pa-green-rgb, 5, 110, 79), 0.08);
    border: 1px solid rgba(var(--pa-green-rgb, 5, 110, 79), 0.18);
    color: var(--pa-green, #056e4f);
    font-size: 10.8px;
    font-weight: 700;
}
.pa-mega-head-hint {
    font-size: 11px;
    color: #64748b;
    font-weight: 600;
}
.pa-mega-panel > li.pa-mega-body {
    padding: 10px 12px 12px !important;
    max-height: 62vh;
    overflow-y: auto;
    scrollbar-width: thin;
    background: #ffffff;
    border-radius: 0 0 12px 12px;
}
.pa-mega-grid {
    list-style: none !important;
    margin: 0 !important;
    padding: 0 !important;
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    align-items: start !important;
    gap: 6px 8px !important;
}
.pa-mega-grid[data-mega-cols="1"] {
    grid-template-columns: 1fr !important;
}
.pa-mega-grid[data-mega-cols="2"] {
    grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
}
.pa-mega-grid[data-mega-cols="3"] {
    grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
}
.pa-mega-grid > li {
    list-style: none !important;
    margin: 0 !important;
    padding: 0 !important;
    display: block !important;
}
.pa-mega-grid .ast-icon { display: none !important; }
.pa-mega-card-link,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-card-link {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 8px !important;
    width: 100% !important;
    height: auto !important;
    padding: 9px 12px !important;
    min-height: 40px !important;
    border-radius: 9px !important;
    background: #ffffff !important;
    border: 1px solid rgba(15, 23, 42, 0.08) !important;
    color: #0f172a !important;
    font-weight: 600 !important;
    font-size: 13px !important;
    line-height: 1.35 !important;
    text-decoration: none !important;
    white-space: normal !important;
    box-sizing: border-box !important;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03) !important;
    transition: border-color 0.16s ease, background-color 0.16s ease, box-shadow 0.16s ease, color 0.16s ease !important;
}
.pa-mega-card-link.is-static {
    cursor: default;
    color: #475569 !important;
    background: #f8fafc !important;
}
.pa-mega-card-link::after,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-card-link::after {
    content: "→";
    font-weight: 700;
    font-size: 12px;
    color: var(--pa-green, #056e4f);
    opacity: 0;
    transform: translateX(-2px);
    transition: opacity 0.15s ease, transform 0.15s ease;
    flex-shrink: 0;
}
.pa-mega-card-link.is-static::after {
    content: none !important;
}
.pa-mega-card-link:hover,
.pa-mega-card-link:focus-visible,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-card-link:hover,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-card-link:focus-visible {
    background: rgba(var(--pa-green-rgb, 5, 110, 79), 0.06) !important;
    border-color: rgba(var(--pa-green-rgb, 5, 110, 79), 0.30) !important;
    color: var(--pa-green-dark, #043927) !important;
    transform: none !important;
    box-shadow: inset 3px 0 0 var(--pa-gold, #C9A227) !important;
}
.pa-mega-card-link.is-static:hover {
    background: #f8fafc !important;
    border-color: rgba(15, 23, 42, 0.08) !important;
    color: #475569 !important;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03) !important;
}
.pa-mega-card-link:hover::after,
.pa-mega-card-link:focus-visible::after,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-card-link:hover::after,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-card-link:focus-visible::after {
    opacity: 0.78;
    transform: translateX(2px);
}
.pa-mega-card-label {
    flex: 1;
    min-width: 0;
    overflow-wrap: break-word;
}
.pa-mega-ico {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 22px;
    height: 22px;
    border-radius: 6px;
    background: rgba(var(--pa-green-rgb, 5, 110, 79), 0.08);
    color: var(--pa-green, #056e4f);
    flex-shrink: 0;
    transition: background-color 0.14s ease, color 0.14s ease;
}
.pa-mega-ico svg {
    width: 14px;
    height: 14px;
    display: block;
}
.pa-mega-ico img {
    width: 15px;
    height: 15px;
    object-fit: contain;
    display: block;
    border-radius: 3px;
}
.pa-mega-ico-custom {
    background: transparent;
}
.pa-mega-card-link:hover .pa-mega-ico,
.pa-mega-group-card.is-detail-active .pa-mega-ico,
.pa-mega-sublink:hover .pa-mega-ico {
    background: rgba(var(--pa-green-rgb, 5, 110, 79), 0.14);
    color: var(--pa-green-dark, #043927);
}
body.pa-submenu-icons-on .pa-mega-sublink.has-pa-ico,
body.pa-submenu-icons-on .pa-mega-group-link.has-pa-ico,
body.pa-submenu-icons-on .pa-mega-group-trigger.has-pa-ico {
    align-items: center !important;
}
body.pa-submenu-icons-on .pa-mega-sublink.has-pa-ico::before {
    display: none !important;
}
.pa-mega-group-card {
    display: flex;
    flex-direction: column;
    width: 100%;
    padding: 0;
    border-radius: 9px;
    background: #ffffff;
    border: 1px solid rgba(15, 23, 42, 0.08);
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    box-sizing: border-box;
    transition: border-color 0.16s ease, background-color 0.16s ease, box-shadow 0.16s ease;
}
.pa-mega-group-card:hover,
.pa-mega-group-card:focus-within,
.pa-mega-group-card.is-sub-open {
    border-color: rgba(var(--pa-green-rgb, 5, 110, 79), 0.30);
    background: #fbfefd;
    box-shadow: 0 8px 20px -10px rgba(2, 44, 34, 0.14), inset 3px 0 0 var(--pa-gold, #C9A227);
}
.pa-mega-group-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    min-height: 40px;
    padding: 0;
    border-bottom: 1px solid transparent;
    transition: border-color 0.16s ease;
}
.pa-mega-group-card.is-sub-open > .pa-mega-group-head {
    border-bottom-color: rgba(15, 23, 42, 0.07);
}
.pa-mega-group-trigger,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-group-trigger {
    appearance: none !important;
    -webkit-appearance: none !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 8px !important;
    width: 100% !important;
    min-height: 40px !important;
    padding: 9px 10px 9px 12px !important;
    margin: 0 !important;
    border: 0 !important;
    border-radius: 9px !important;
    background: transparent !important;
    background-color: transparent !important;
    color: #0f172a !important;
    font: 700 13px/1.35 var(--pa-font, 'Inter', system-ui, sans-serif) !important;
    text-align: left !important;
    text-transform: none !important;
    letter-spacing: normal !important;
    box-shadow: none !important;
    cursor: pointer !important;
    transition: color 0.16s ease !important;
}
.pa-mega-group-trigger:hover,
.pa-mega-group-trigger:focus-visible,
.pa-mega-group-card.is-sub-open .pa-mega-group-trigger {
    color: var(--pa-green-dark, #043927) !important;
}
.pa-mega-group-link,
.pa-mega-group-title,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-group-link {
    flex: 1 1 auto !important;
    min-width: 0 !important;
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
    min-height: 40px !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    color: #0f172a !important;
    text-decoration: none !important;
    line-height: 1.35 !important;
    margin: 0 !important;
    padding: 9px 6px 9px 12px !important;
    background: transparent !important;
    border: 0 !important;
    box-shadow: none !important;
    white-space: normal !important;
}
.pa-mega-group-link:hover,
.pa-mega-group-link:focus-visible,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-group-link:hover,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-group-link:focus-visible {
    color: var(--pa-green, #056e4f) !important;
    text-decoration: underline !important;
}
.pa-mega-group-toggle,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-group-toggle {
    appearance: none !important;
    -webkit-appearance: none !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 5px !important;
    flex-shrink: 0 !important;
    margin: 4px 6px 4px 0 !important;
    padding: 4px 7px !important;
    min-height: 28px !important;
    border-radius: 7px !important;
    border: 1px solid rgba(var(--pa-green-rgb, 5, 110, 79), 0.16) !important;
    background: rgba(var(--pa-green-rgb, 5, 110, 79), 0.05) !important;
    color: var(--pa-green, #056e4f) !important;
    font: 700 10.5px/1 var(--pa-font, 'Inter', system-ui, sans-serif) !important;
    text-transform: none !important;
    letter-spacing: normal !important;
    box-shadow: none !important;
    cursor: pointer !important;
    transition: background-color 0.15s ease, border-color 0.15s ease !important;
}
.pa-mega-group-toggle:hover,
.pa-mega-group-toggle:focus-visible,
.pa-mega-group-card.is-sub-open > .pa-mega-group-head .pa-mega-group-toggle {
    background: rgba(var(--pa-green-rgb, 5, 110, 79), 0.12) !important;
    border-color: rgba(var(--pa-green-rgb, 5, 110, 79), 0.34) !important;
}
.pa-mega-group-meta {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
}
.pa-mega-group-cnt {
    flex-shrink: 0;
    padding: 1.5px 6px;
    border-radius: 999px;
    background: rgba(var(--pa-green-rgb, 5, 110, 79), 0.09);
    border: 1px solid rgba(var(--pa-green-rgb, 5, 110, 79), 0.16);
    color: var(--pa-green, #056e4f);
    font-size: 10.5px;
    font-weight: 700;
    line-height: 1.25;
    white-space: nowrap;
}
.pa-mega-chev {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 14px;
    height: 14px;
    color: #64748b;
    flex-shrink: 0;
    transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), color 0.16s ease;
}
.pa-mega-group-card.is-sub-open > .pa-mega-group-head .pa-mega-chev,
.pa-mega-sub3-group.is-sub-open > .pa-mega-sub3-head .pa-mega-chev {
    transform: rotate(90deg);
    color: var(--pa-green, #056e4f);
}
.pa-mega-subwrap {
    display: grid;
    grid-template-rows: 0fr;
    opacity: 0;
    visibility: hidden;
    transition: grid-template-rows 0.22s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.18s ease, visibility 0.18s ease;
}
.pa-mega-subwrap-inner {
    overflow: hidden;
    min-height: 0;
}
.pa-mega-group-card.is-sub-open > .pa-mega-subwrap,
.pa-mega-sub3-group.is-sub-open > .pa-mega-subwrap {
    grid-template-rows: 1fr;
    opacity: 1;
    visibility: visible;
}
.pa-mega-sublist {
    list-style: none !important;
    margin: 6px 8px 8px 13px !important;
    padding: 2px 0 2px 10px !important;
    border-left: 1.5px solid rgba(var(--pa-gold-rgb, 201, 162, 39), 0.58);
    display: flex !important;
    flex-direction: column !important;
    gap: 2px !important;
}
.pa-mega-sublist.is-level4 {
    margin: 4px 0 4px 10px !important;
    padding: 2px 0 2px 9px !important;
    border-left-color: rgba(var(--pa-green-rgb, 5, 110, 79), 0.30);
}
.pa-mega-sublist > li {
    list-style: none !important;
    margin: 0 !important;
    padding: 0 !important;
}
.pa-mega-sublink,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-sublink {
    display: flex !important;
    align-items: flex-start !important;
    gap: 7px !important;
    padding: 6px 8px !important;
    border-radius: 6px !important;
    font-size: 12.6px !important;
    font-weight: 500 !important;
    line-height: 1.38 !important;
    color: #334155 !important;
    text-decoration: none !important;
    background: transparent !important;
    border: 0 !important;
    white-space: normal !important;
    transition: background-color 0.14s ease, color 0.14s ease, transform 0.14s ease !important;
}
.pa-mega-sublink::before {
    content: "";
    width: 4px;
    height: 4px;
    margin-top: 7px;
    border-radius: 999px;
    background: rgba(var(--pa-green-rgb, 5, 110, 79), 0.42);
    flex-shrink: 0;
    transition: background-color 0.14s ease, transform 0.14s ease;
}
.pa-mega-sublink:hover,
.pa-mega-sublink:focus-visible,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-sublink:hover,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-sublink:focus-visible {
    background: rgba(var(--pa-green-rgb, 5, 110, 79), 0.08) !important;
    color: var(--pa-green-dark, #043927) !important;
    transform: translateX(2px);
}
.pa-mega-sublink:hover::before,
.pa-mega-sublink:focus-visible::before {
    background: var(--pa-gold, #C9A227);
    transform: scale(1.25);
}
.pa-mega-sub3-group {
    border-radius: 7px;
    transition: background-color 0.15s ease;
}
.pa-mega-sub3-group.is-sub-open {
    background: rgba(var(--pa-green-rgb, 5, 110, 79), 0.04);
}
.pa-mega-sub3-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 4px;
}
.pa-mega-sub3-head > .pa-mega-sublink {
    flex: 1 1 auto;
    min-width: 0;
}
.pa-mega-sub3-trigger,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-sub3-trigger {
    appearance: none !important;
    -webkit-appearance: none !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 6px !important;
    width: 100% !important;
    padding: 6px 8px !important;
    margin: 0 !important;
    border: 0 !important;
    border-radius: 6px !important;
    background: transparent !important;
    color: #334155 !important;
    font: 600 12.6px/1.38 var(--pa-font, 'Inter', system-ui, sans-serif) !important;
    text-align: left !important;
    text-transform: none !important;
    letter-spacing: normal !important;
    box-shadow: none !important;
    cursor: pointer !important;
}
.pa-mega-sub3-trigger:hover,
.pa-mega-sub3-trigger:focus-visible,
.pa-mega-sub3-group.is-sub-open .pa-mega-sub3-trigger {
    background: rgba(var(--pa-green-rgb, 5, 110, 79), 0.08) !important;
    color: var(--pa-green-dark, #043927) !important;
}
.pa-mega-sub3-toggle,
body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-sub3-toggle {
    appearance: none !important;
    -webkit-appearance: none !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    flex-shrink: 0 !important;
    width: 24px !important;
    height: 24px !important;
    padding: 0 !important;
    margin: 2px !important;
    border-radius: 6px !important;
    border: 1px solid transparent !important;
    background: rgba(var(--pa-green-rgb, 5, 110, 79), 0.06) !important;
    color: var(--pa-green, #056e4f) !important;
    box-shadow: none !important;
    cursor: pointer !important;
}
.pa-mega-sub3-toggle:hover,
.pa-mega-sub3-toggle:focus-visible {
    background: rgba(var(--pa-green-rgb, 5, 110, 79), 0.14) !important;
}
/* Master-Detail Split-Pane Mega Menu (mencegah kolom memanjang ke bawah saat banyak sub-menu) */
.pa-mega-split {
    display: block;
}
.pa-mega-detail {
    display: none;
}
@media (min-width: 960px) {
    .pa-mega-panel.is-split-mode {
        width: min(95vw, 960px) !important;
    }
    .pa-mega-panel.is-split-mode .pa-mega-split {
        display: grid;
        grid-template-columns: minmax(0, 1.38fr) minmax(290px, 0.96fr);
        gap: 14px;
        align-items: start;
    }
    .pa-mega-panel.is-split-mode .pa-mega-master {
        max-height: min(60vh, 430px);
        overflow-y: auto;
        padding-right: 4px;
        scrollbar-width: thin;
    }
    .pa-mega-panel.is-split-mode .pa-mega-master > .pa-mega-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .pa-mega-panel.is-split-mode .pa-mega-master .pa-mega-subwrap {
        display: none !important;
    }
    .pa-mega-panel.is-split-mode .pa-mega-group-card.is-detail-active {
        border-color: rgba(var(--pa-green-rgb, 5, 110, 79), 0.48);
        background: #f2fbf7;
        box-shadow: 0 8px 18px -12px rgba(2, 44, 34, 0.25), inset 3px 0 0 var(--pa-gold, #C9A227);
    }
    .pa-mega-panel.is-split-mode .pa-mega-group-card.is-detail-active .pa-mega-chev {
        color: var(--pa-green, #056e4f);
        transform: translateX(2px);
    }
    .pa-mega-panel.is-split-mode .pa-mega-detail {
        display: flex;
        flex-direction: column;
        gap: 10px;
        max-height: min(60vh, 430px);
        overflow-y: auto;
        padding: 12px 14px;
        border-radius: 12px;
        background: #f6faf8;
        border: 1px solid rgba(var(--pa-green-rgb, 5, 110, 79), 0.16);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9);
        scrollbar-width: thin;
    }
    .pa-mega-detail-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        padding-bottom: 8px;
        border-bottom: 1px solid rgba(15, 23, 42, 0.08);
    }
    .pa-mega-detail-pill {
        appearance: none !important;
        -webkit-appearance: none !important;
        padding: 4px 9px !important;
        border-radius: 999px !important;
        border: 1px solid rgba(var(--pa-green-rgb, 5, 110, 79), 0.18) !important;
        background: #ffffff !important;
        color: #334155 !important;
        font: 700 11px/1.2 var(--pa-font, 'Inter', system-ui, sans-serif) !important;
        cursor: pointer !important;
        transition: background-color 140ms cubic-bezier(0.23, 1, 0.32, 1), border-color 140ms cubic-bezier(0.23, 1, 0.32, 1), color 140ms ease, transform 120ms cubic-bezier(0.23, 1, 0.32, 1) !important;
    }
    .pa-mega-detail-pill:active {
        transform: scale(0.97) !important;
    }
    .pa-mega-detail-pill:hover,
    .pa-mega-detail-pill.is-active {
        background: var(--pa-green, #056e4f) !important;
        border-color: var(--pa-green, #056e4f) !important;
        color: #ffffff !important;
    }
    .pa-mega-detail-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
    }
    .pa-mega-detail-title {
        margin: 0;
        font-size: 13.5px;
        font-weight: 800;
        color: var(--pa-green-dark, #043927);
        line-height: 1.3;
    }
    .pa-mega-detail-direct {
        font-size: 11px;
        font-weight: 700;
        color: var(--pa-green, #056e4f);
        text-decoration: none;
    }
    .pa-mega-detail-direct:hover {
        text-decoration: underline;
    }
    .pa-mega-detail-list {
        list-style: none !important;
        margin: 0 !important;
        padding: 0 !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 3px !important;
    }
    .pa-mega-detail-list > li {
        list-style: none !important;
        margin: 0 !important;
        padding: 0 !important;
    }
}
.pa-mega-panel > li.pa-mega-foot {
    padding: 8px 15px 9px !important;
    background: #f8fbf9;
    border-top: 1px solid rgba(15, 23, 42, 0.07);
    border-radius: 0 0 12px 12px;
    display: flex !important;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-size: 11.4px;
    color: #475569;
}
.pa-mega-crumb-wrap {
    display: flex;
    align-items: center;
    gap: 7px;
    min-width: 0;
    flex: 1;
}
.pa-mega-dot {
    width: 8px;
    height: 8px;
    border-radius: 999px;
    background: var(--pa-gold, #C9A227);
    flex-shrink: 0;
}
.pa-mega-crumb-cat { color: var(--pa-green, #056e4f); font-weight: 800; white-space: nowrap; }
.pa-mega-crumb-sep { color: #94a3b8; }
.pa-mega-crumb-txt {
    color: #475569;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.pa-mega-avail {
    padding: 2.5px 10px;
    border-radius: 999px;
    background: #fef9e7;
    border: 1px solid #f3dfa0;
    color: #854d0e;
    font-size: 11.2px;
    font-weight: 700;
    white-space: nowrap;
}
html[data-pa-nomotion="1"] .pa-mega-panel,
html[data-pa-nomotion="1"] .pa-mega-subwrap,
html[data-pa-nomotion="1"] .pa-mega-chev {
    transition: none !important;
}
@media (prefers-reduced-motion: reduce) {
    .pa-mega-panel,
    .pa-mega-subwrap,
    .pa-mega-chev {
        transition: none !important;
    }
}
@media (max-width: 1120px) {
    .pa-mega-grid { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
    .pa-mega-grid[data-mega-cols="1"] { grid-template-columns: 1fr !important; }
    .pa-mega-grid[data-mega-cols="2"] { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
}
@media (max-width: 960px) {
    .pa-mega-panel,
    .pa-mega-panel[data-mega-size="xs"],
    .pa-mega-panel[data-mega-size="sm"],
    .pa-mega-panel[data-mega-size="md"],
    .pa-mega-panel[data-mega-size="lg"] {
        width: auto !important;
        max-width: 100% !important;
        left: auto !important;
        transform: none !important;
    }
    .pa-mega-head { padding: 11px 13px !important; }
    .pa-mega-head-hint { display: none !important; }
    .pa-mega-body { padding: 10px 12px 12px !important; max-height: none; }
    .pa-mega-grid,
    .pa-mega-grid[data-mega-cols="1"],
    .pa-mega-grid[data-mega-cols="2"],
    .pa-mega-grid[data-mega-cols="3"] { grid-template-columns: 1fr !important; gap: 6px !important; }
    .pa-mega-card-link,
    .pa-mega-group-trigger,
    .pa-mega-group-head { min-height: 44px !important; }
    .pa-mega-foot { display: none !important; }
}
<?php endif; ?>

/* Breadcrumb & Sidebar Halaman Dalam */
body.pa-sinova-classic-shell:not(.home) .entry-content[data-ast-blocks-layout] > .pa-breadcrumb,
body.pa-sinova-classic-shell:not(.home) .entry-content[data-ast-blocks-layout] > .pa-side-nav-mobile,
body.pa-sinova-classic-shell:not(.home) .entry-content[data-ast-blocks-layout] > .pa-inner-layout,
body.pa-sinova-classic-shell:not(.home) .entry-content > .pa-breadcrumb,
body.pa-sinova-classic-shell:not(.home) .entry-content > .pa-side-nav-mobile,
body.pa-sinova-classic-shell:not(.home) .entry-content > .pa-inner-layout {
    max-width: 100% !important;
    width: 100% !important;
    margin-left: 0 !important;
    margin-right: 0 !important;
    box-sizing: border-box;
}
body.pa-sinova-block-shell:not(.home) .wp-block-post-content > .pa-breadcrumb,
body.pa-sinova-block-shell:not(.home) .wp-block-post-content > .pa-side-nav-mobile,
body.pa-sinova-block-shell:not(.home) .wp-block-post-content > .pa-inner-layout {
    max-width: 1200px !important;
    width: 100% !important;
    margin-left: auto !important;
    margin-right: auto !important;
    padding-inline: 16px;
    box-sizing: border-box;
}
body.pa-sinova-classic-shell.ast-narrow-container:not(.home):has(.pa-inner-layout) {
    --wp--custom--ast-content-width-size: 100%;
    --wp--custom--ast-wide-width-size: 100%;
}
body.pa-sinova-classic-shell.ast-narrow-container:not(.home):has(.pa-inner-layout) .site-content > .ast-container,
body.pa-sinova-classic-shell.ast-narrow-container:not(.home):has(.pa-cs-content) .site-content > .ast-container {
    max-width: 1200px !important;
}
body.pa-sinova-classic-shell:not(.home) .entry-content[data-ast-blocks-layout] > .pa-cs-content {
    max-width: 920px;
    width: 100%;
    margin-left: auto;
    margin-right: auto;
}
.pa-breadcrumb {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    padding: 10px 16px;
    border-radius: 10px;
    background: #f4faf7;
    border: 1px solid #d5e6dc;
    font-size: 12.5px;
    color: #475569;
    margin-bottom: 20px;
}
.pa-breadcrumb a { color: #056e4f; font-weight: 700; text-decoration: none; }
.pa-breadcrumb a:hover { text-decoration: underline; }
.pa-inner-layout {
    display: grid;
    grid-template-columns: 270px minmax(0, 1fr);
    gap: 28px;
    align-items: start;
}
.pa-inner-layout.is-sidebar-right {
    grid-template-columns: minmax(0, 1fr) 310px;
}
@media (max-width: 960px) { .pa-inner-layout, .pa-inner-layout.is-sidebar-right { grid-template-columns: 1fr; gap: 20px; } }
.pa-inner-sidebar {
    position: sticky;
    top: var(--pa-sticky-offset, 78px);
    max-height: calc(100dvh - 104px);
    overflow-y: auto;
    scrollbar-width: thin;
    background: #ffffff;
    border: 1px solid #d5e6dc;
    border-radius: 14px;
    box-shadow: 0 6px 18px rgba(4, 57, 39, 0.05);
}
.pa-inner-sidebar.pa-post-dynamic-sidebar {
    background: transparent !important;
    border: 0 !important;
    box-shadow: none !important;
    max-height: none !important;
    overflow: visible !important;
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding: 0 !important;
}
.pa-sb-card {
    flex: 0 0 auto;
    background: #ffffff;
    border: 1px solid #d5e6dc;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 6px 16px rgba(4, 57, 39, 0.05);
}
.pa-sb-card .pa-sidebar-head {
    position: static;
}
.pa-sb-yt-mini .pa-yt-panel {
    padding: 0;
    border: 0;
    border-radius: 0;
    box-shadow: none;
    height: auto;
    background: transparent;
}
.pa-sb-yt-mini .pa-yt-head {
    padding: 12px 16px;
    margin-bottom: 0;
    background: linear-gradient(135deg, #043927 0%, #056e4f 100%);
    border-bottom: 3px solid #C9A227;
}
.pa-sb-yt-mini .pa-yt-kicker { color: #E5C158; font-size: 10px; }
.pa-sb-yt-mini .pa-yt-head h3 { color: #ffffff !important; font-size: 13.5px !important; }
.pa-sb-yt-mini .pa-yt-chbtn {
    padding: 4px 10px;
    font-size: 11px;
    background: rgba(255, 255, 255, 0.14);
    border-color: rgba(255, 255, 255, 0.35);
    color: #ffffff !important;
}
.pa-sb-yt-mini .pa-yt-stage,
.pa-sb-yt-mini .pa-yt-stage.is-side { grid-template-columns: 1fr; padding: 12px; gap: 10px; }
.pa-sb-yt-mini .pa-yt-playlist { max-height: 240px; }
.pa-sb-yt-mini .pa-yt-stage .pa-yt-list { display: flex; flex-direction: column; max-height: 200px; overflow-y: auto; }
@media (max-width: 960px) {
    .pa-inner-sidebar:not(.pa-post-dynamic-sidebar) { display: none; }
    .pa-inner-sidebar.pa-post-dynamic-sidebar { position: static; margin-top: 8px; }
}
.pa-sb-search-form {
    display: flex;
    gap: 6px;
    padding: 12px;
}
.pa-sb-search-form input {
    flex: 1;
    min-width: 0;
    padding: 7px 10px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 13px;
}
.pa-sb-search-form button {
    padding: 7px 12px !important;
    border: 0;
    border-radius: 8px;
    background: #056e4f;
    color: #fff;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
}
.pa-sb-toc-list .is-sub-h3 a {
    padding-left: 22px;
    font-size: 12px;
    color: #475569;
}
.pa-sb-recent-list {
    list-style: none !important;
    margin: 0 !important;
    padding: 8px !important;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.pa-sb-recent-list a {
    display: flex;
    flex-direction: column;
    gap: 2px;
    padding: 8px 10px;
    border-radius: 8px;
    text-decoration: none !important;
    border: 1px solid transparent;
}
.pa-sb-recent-list a:hover {
    background: #ecfdf5;
    border-color: #bbf7d0;
}
.pa-sb-recent-list strong {
    font-size: 12.6px;
    line-height: 1.35;
    color: #0f172a;
    font-weight: 700;
}
.pa-sb-recent-list span {
    font-size: 11px;
    color: #64748b;
    font-weight: 600;
}
html[data-pa-theme="dark"] .pa-sb-card { background: #14241c; border-color: #2c4637; }
html[data-pa-theme="dark"] .pa-sb-recent-list strong { color: #f0fdf4; }
html[data-pa-theme="dark"] .pa-sb-search-form input { background: #0d1d16; color: #f0fdf4; border-color: #355241; }
.pa-side-nav-mobile {
    display: none;
    margin-bottom: 14px;
    background: #ffffff;
    border: 1.5px solid #cce3d6;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 6px 14px rgba(4, 57, 39, 0.06);
}
.pa-side-nav-mobile > summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 11px 14px;
    background: linear-gradient(135deg, #043927 0%, #056e4f 100%);
    color: #ffffff;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    list-style: none;
}
.pa-side-nav-mobile > summary::-webkit-details-marker { display: none; }
.pa-side-nav-mobile .pa-snm-ico { transition: transform 0.2s ease; color: #E5C158; }
.pa-side-nav-mobile[open] .pa-snm-ico { transform: rotate(180deg); }
@media (max-width: 960px) {
    .pa-side-nav-mobile { display: block; }
}
.pa-sidebar-head {
    position: sticky;
    top: 0;
    z-index: 2;
    padding: 13px 16px;
    background: linear-gradient(135deg, #043927 0%, #056e4f 100%);
    border-bottom: 3px solid #C9A227;
    color: #ffffff;
    font-weight: 800;
    font-size: 13.5px;
}
.pa-sidebar-list {
    list-style: none;
    margin: 0;
    padding: 8px;
}
.pa-sidebar-list li { margin-bottom: 4px; }
.pa-sidebar-list a {
    display: block;
    padding: 8.5px 12px;
    border-radius: 8px;
    color: #1e293b;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none !important;
    transition: background-color 0.14s ease, color 0.14s ease;
}
.pa-sidebar-list a:hover { background: #ecfdf5; color: #056e4f; }
.pa-sidebar-list a.is-active-parent {
    background: #eef8f3;
    color: #043927;
    font-weight: 700;
}
.pa-sidebar-list a.is-current {
    background: #056e4f;
    color: #E5C158 !important;
    font-weight: 700;
}
.pa-sidebar-sublist {
    list-style: none;
    margin: 4px 0 6px 12px;
    padding: 0 0 0 8px;
    border-left: 2px solid #d5e6dc;
}
.pa-sidebar-sublist a {
    font-size: 12.2px;
    padding: 6.5px 10px;
}
.pa-inner-main { min-width: 0; }
.pa-inner-main .pa-sinova-hub { margin-top: 0 !important; }
.pa-inner-main iframe,
.pa-cs-content iframe,
.pa-grid-panel iframe {
    max-width: 100%;
    box-sizing: border-box;
}
.pa-inner-main iframe:not([class]):not([style*="width"]):not([width]),
.pa-cs-content iframe:not([class]):not([style*="width"]):not([width]),
.pa-grid-panel iframe:not([class]):not([style*="width"]):not([width]) {
    width: 100%;
}
.pa-inner-main iframe:not([class]):not([style*="height"]):not([height]),
.pa-cs-content iframe:not([class]):not([style*="height"]):not([height]),
.pa-grid-panel iframe:not([class]):not([style*="height"]):not([height]) {
    min-height: 540px;
    border: 0;
    display: block;
    border-radius: 10px;
}

/* Statistik Pengunjung Grid */
.pa-vstats-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-top: 14px;
}
@media (max-width: 600px) { .pa-vstats-grid { grid-template-columns: 1fr; } }
.pa-vstat-box {
    padding: 18px;
    border-radius: 12px;
    background: #f4faf7;
    border: 1.5px solid #d5e6dc;
    border-top: 4px solid #056e4f;
}
.pa-vstat-box span { display: block; font-size: 12px; font-weight: 700; color: #475569; }
.pa-vstat-box strong { display: block; margin-top: 6px; font-size: 26px; font-weight: 900; color: #043927; }

/* Jam Real-Time & Tombol Light/Dark Mode di Topbar */
.pa-live-clock {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 700;
    color: var(--pa-gold-light, #E5C158);
    font-variant-numeric: tabular-nums;
}
.pa-topbar-theme-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    border-radius: 999px;
    border: 1px solid rgba(229, 193, 88, 0.6);
    background: rgba(255, 255, 255, 0.08);
    color: #ffffff;
    font: 700 11.5px/1.3 'Inter', system-ui, sans-serif;
    cursor: pointer;
    transition: background-color 0.15s ease, color 0.15s ease;
}
.pa-topbar-theme-btn:hover,
.pa-topbar-theme-btn[aria-pressed="true"] { background: var(--pa-gold-light, #E5C158); color: var(--pa-green-deep, #022c22); }

/* Topbar Institusional */
.pa-shell-topbar {
    background: var(--pa-green-deep, #02241c);
    color: #d1fae5;
    font-size: 12px;
    padding: 7px 16px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.07);
}
.pa-shell-inner {
    max-width: 1180px;
    margin: 0 auto;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px 18px;
}
.pa-shell-topbar-links { display: flex; flex-wrap: wrap; gap: 14px; align-items: center; }
.pa-shell-topbar a { color: var(--pa-gold-light, #E5C158); text-decoration: none; font-weight: 600; }
.pa-shell-topbar a:hover { text-decoration: underline; }

/* Fallback Header & Navbar saat Block Theme aktif */
.pa-shell-masthead { background: linear-gradient(125deg, var(--pa-green-deep, #033022) 0%, var(--pa-green-dark, #05583f) 54%, var(--pa-green, #066c4e) 100%); color: #fff; padding: 16px; border-bottom: 1px solid rgba(255, 255, 255, 0.09); }
.pa-shell-brand { display: flex; align-items: center; gap: 14px; text-decoration: none; color: #fff; }
.pa-shell-emblem { width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg, var(--pa-gold, #C9A227) 0%, var(--pa-gold-light, #E5C158) 100%); color: var(--pa-green-deep, #022c22); font-weight: 900; font-size: 17px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.pa-shell-logo-img { height: 50px; width: auto; max-width: 170px; border-radius: 0; background: transparent; padding: 0; object-fit: contain; flex-shrink: 0; box-shadow: none; filter: drop-shadow(0 0 1px rgba(255, 255, 255, 0.52)) drop-shadow(0 3px 10px rgba(0, 0, 0, 0.34)); transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), filter 0.25s ease; }
.pa-shell-brand:hover .pa-shell-logo-img { transform: scale(1.04); filter: drop-shadow(0 0 1.5px rgba(229, 193, 88, 0.65)) drop-shadow(0 6px 14px rgba(0, 0, 0, 0.4)); }
.pa-shell-brand-title { margin: 0; font-size: clamp(1.05rem, 2vw, 1.4rem); font-weight: 800; color: #fff; line-height: 1.2; }
.pa-shell-brand-sub { margin: 2px 0 0; font-size: 12.5px; color: #d1fae5; }
.pa-shell-badge { padding: 6px 12px; border-radius: 999px; background: rgba(201, 162, 39, 0.16); border: 1px solid var(--pa-gold, #C9A227); color: var(--pa-gold-light, #E5C158); font-size: 12px; font-weight: 700; }
.pa-shell-navwrap { background: linear-gradient(180deg, var(--pa-green-dark, #033124) 0%, var(--pa-green-deep, #02241c) 100%); border-bottom: 1px solid rgba(229, 193, 88, 0.32); box-shadow: 0 12px 28px -12px rgba(2, 44, 34, 0.24); position: sticky; top: var(--pa-wpbar-h, 0px); z-index: 9990; container-type: scroll-state; container-name: pa-sticky-nav; transition: box-shadow 180ms cubic-bezier(0.23, 1, 0.32, 1), background-color 180ms cubic-bezier(0.23, 1, 0.32, 1), border-color 180ms ease; }
.pa-shell-nav-row { max-width: 1180px; margin: 0 auto; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; position: relative; }
.pa-shell-menu-btn {
    display: none;
    margin: 4px 0;
    padding: 10px 14px;
    border-radius: 10px;
    border: 1.5px solid rgba(229, 193, 88, 0.56);
    background: rgba(255, 255, 255, 0.09);
    color: #E5C158;
    font-weight: 700;
    font-size: 13.5px;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    cursor: pointer;
    transition: background-color 0.16s ease, border-color 0.16s ease;
}
.pa-shell-menu-btn:hover,
.pa-shell-menu-btn[aria-expanded="true"] {
    background: rgba(201, 162, 39, 0.22);
    border-color: #E5C158;
}
.pa-shell-menu { list-style: none; margin: 0; padding: 0; width: 100%; display: flex; flex-wrap: nowrap; align-items: center; justify-content: space-between; gap: 6px; position: static; }
.pa-shell-menu > li { position: static; flex: 0 1 auto; }
.pa-shell-menu > li > a { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 999px; border: 1px solid transparent; color: #ffffff; text-decoration: none; font-size: 13px; font-weight: 700; white-space: nowrap; transition: background-color 0.16s ease, color 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease; }
.pa-shell-menu.pa-nav-dense > li > a { padding: 7px 10px; font-size: 12px; gap: 4px; }
.pa-shell-menu.pa-nav-ultra-dense > li > a { padding: 6px 8px; font-size: 11.2px; gap: 3px; }
.pa-shell-menu > li > a:hover,
.pa-shell-menu > li.is-mega-open > a,
.pa-shell-menu > li:focus-within > a { color: var(--pa-gold-light, #E5C158); background: rgba(255, 255, 255, 0.14); border-color: rgba(229, 193, 88, 0.38); box-shadow: 0 4px 12px rgba(2, 44, 34, 0.16); }
.pa-shell-submenu { list-style: none; margin: 0; padding: 0; background: #ffffff; border: 1px solid rgba(4, 57, 39, 0.11); border-top: 2px solid rgba(201, 162, 39, 0.72); border-radius: 18px; box-shadow: 0 24px 56px -12px rgba(2, 44, 34, 0.22); z-index: 9999; }
@media (max-width: 960px) {
    .pa-shell-menu-btn { display: inline-flex; }
    .pa-shell-nav-row { flex-direction: column; align-items: stretch; }
    .pa-shell-menu { display: none; flex-direction: column; align-items: stretch; padding: 10px 0 8px; gap: 5px; }
    .pa-shell-menu.is-open { display: flex; }
    .pa-shell-menu > li > a {
        width: 100%;
        min-height: 44px;
        justify-content: space-between;
        padding: 10px 14px;
        border-radius: 10px;
        border: 1px solid rgba(255, 255, 255, 0.08);
        background: rgba(255, 255, 255, 0.04);
        font-size: 14px;
        box-sizing: border-box;
    }
    .pa-shell-submenu {
        display: none;
        position: static;
        box-shadow: 0 10px 24px -8px rgba(2, 24, 18, 0.3);
        border-radius: 12px;
        margin: 5px 0 6px 0;
        border-left: 3px solid #C9A227;
    }
    .pa-shell-menu > li.is-mega-open > .pa-shell-submenu,
    .pa-shell-menu > li:not(.is-mega-closed):focus-within > .pa-shell-submenu { display: block; }
}

/* CSS Beranda Portal Resmi Pengadilan Agama (Clean Hover-First + GPU Parallax) */
.pa-starter-showcase { max-width: 1180px; width: 100%; margin: 6px auto 28px; box-sizing: border-box; font-family: 'Inter', system-ui, sans-serif; overflow: visible !important; }
.entry-content[data-ast-blocks-layout] > .pa-starter-showcase,
.entry-content > .pa-starter-showcase,
body.ast-page-builder-template .entry-content[data-ast-blocks-layout] > .pa-starter-showcase,
body.ast-page-builder-template .entry-content > .pa-starter-showcase {
    max-width: 1180px !important;
    width: 100% !important;
    margin: 6px auto 28px !important;
    box-sizing: border-box;
}
body.ast-page-builder-template .entry-content[data-ast-blocks-layout] > .pa-starter-showcase,
body.ast-page-builder-template .entry-content > .pa-starter-showcase,
body.elementor-page .entry-content > .pa-starter-showcase {
    padding-inline: clamp(12px, 2.4vw, 24px);
}
.pa-section-block { position: relative; z-index: 1; }
.pa-section-block, .pa-services-grid, .pa-zi-grid, .pa-news-grid, .pa-split-section { overflow: visible !important; }
.pa-ticker-bar { display: flex; flex-wrap: nowrap; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 14px; border-radius: 10px; background: #f4faf7; border: 1px solid #d5e6dc; border-left: 4px solid var(--pa-gold, #C9A227); margin-bottom: 18px; font-size: 12.5px; color: var(--pa-green-dark, #043927); overflow: hidden; }
.pa-ticker-tag { padding: 3px 9px; border-radius: 6px; background: var(--pa-green, #056e4f); color: #fff; font-size: 11px; font-weight: 800; letter-spacing: 0.04em; flex-shrink: 0; white-space: nowrap; }
.pa-ticker-viewport { flex: 1 1 auto; min-width: 0; overflow: hidden; position: relative; mask-image: linear-gradient(90deg, transparent 0%, #000 3%, #000 97%, transparent 100%); -webkit-mask-image: linear-gradient(90deg, transparent 0%, #000 3%, #000 97%, transparent 100%); }
.pa-ticker-track { display: inline-flex; align-items: center; gap: 0; width: max-content; animation: paTickerMarquee var(--pa-ticker-dur, 28s) linear infinite; }
.pa-ticker-bar:hover .pa-ticker-track,
.pa-ticker-bar:focus-within .pa-ticker-track,
.pa-ticker-bar.is-paused .pa-ticker-track,
.pa-ticker-bar.is-auto-paused .pa-ticker-track { animation-play-state: paused; }
.pa-ticker-text { display: inline-block; font-weight: 600; white-space: nowrap; padding-right: 56px; flex-shrink: 0; }
.pa-ticker-ctrl { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; color: #043927; font-size: 11px; line-height: 1; cursor: pointer; flex-shrink: 0; padding: 0; transition: background-color 0.15s ease, border-color 0.15s ease; }
.pa-ticker-ctrl:hover { border-color: var(--pa-green, #056e4f); background: #ecfdf5; }
.pa-ticker-link { color: var(--pa-green, #056e4f) !important; font-weight: 800; text-decoration: none !important; white-space: nowrap; flex-shrink: 0; }
.pa-ticker-link:hover { text-decoration: underline !important; }
@keyframes paTickerMarquee { 0% { transform: translate3d(0, 0, 0); } 100% { transform: translate3d(-50%, 0, 0); } }
html[data-pa-nomotion="1"] .pa-ticker-track { animation: none !important; width: auto; }
html[data-pa-nomotion="1"] .pa-ticker-dup { display: none; }
html[data-pa-nomotion="1"] .pa-ticker-text { white-space: normal; padding-right: 0; }
html[data-pa-theme="dark"] .pa-ticker-ctrl { background: #1e3328; border-color: #2c4c3b; color: #e6f4ee; }
@media (max-width: 640px) {
    .pa-ticker-bar { flex-wrap: wrap; }
    .pa-ticker-viewport { order: 3; width: 100%; flex-basis: 100%; }
}
html[data-pa-theme="dark"] .pa-ticker-bar { background: #13221a; border-color: #2c4c3b; color: #e6f4ee; }
html[data-pa-theme="dark"] .pa-ticker-link { color: #E5C158 !important; }
.pa-hero-banner {
    position: relative;
    overflow: hidden;
    padding: clamp(30px, 4.8vw, 52px) clamp(20px, 4vw, 42px);
    border-radius: 18px;
    background: linear-gradient(135deg, var(--pa-green-deep, #022c22) 0%, var(--pa-green-dark, #044e3a) 52%, var(--pa-green, #056e4f) 100%);
    border: 1.5px solid var(--pa-gold, #C9A227);
    color: #fff;
    text-align: center;
    box-shadow: 0 14px 34px rgba(4, 57, 39, 0.18);
    margin-bottom: 30px;
}
.pa-hero-banner::before,
.pa-hero-banner::after {
    content: "";
    position: absolute;
    pointer-events: none;
    transition: transform 0.14s cubic-bezier(0.22, 1, 0.36, 1);
}
.pa-hero-banner::before {
    inset: -36% -12%;
    background:
        radial-gradient(circle at 82% 24%, rgba(229, 193, 88, 0.24), transparent 45%),
        radial-gradient(circle at 14% 78%, rgba(16, 185, 129, 0.22), transparent 42%),
        repeating-linear-gradient(135deg, rgba(229, 193, 88, 0.04) 0 1px, transparent 1px 28px);
    transform: translate3d(0, var(--pa-py, 0px), 0);
}
.pa-hero-banner::after {
    width: 280px;
    height: 280px;
    right: -60px;
    bottom: -90px;
    border-radius: 50%;
    border: 1.5px solid rgba(229, 193, 88, 0.22);
    background: radial-gradient(circle, rgba(201, 162, 39, 0.14), transparent 70%);
    transform: translate3d(0, var(--pa-py-rev, 0px), 0);
}
.pa-hero-content { position: relative; z-index: 2; transform: translate3d(0, var(--pa-py-fg, 0px), 0); }
.pa-hero-kicker { display: inline-block; padding: 5px 14px; border-radius: 999px; background: rgba(201, 162, 39, 0.18); border: 1px solid var(--pa-gold, #C9A227); color: var(--pa-gold-light, #E5C158); font-size: 11.5px; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase; margin-bottom: 12px; }
.pa-hero-title { margin: 0 0 12px; color: #fff; font-size: clamp(1.5rem, 3.2vw, 2.35rem); font-weight: 800; line-height: 1.2; }
.pa-hero-lead {
    margin: 0 auto 14px;
    max-width: 720px;
    color: #d1fae5;
    font-size: 0.94rem;
    line-height: 1.5;
}
.pa-hero-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-top: 8px; }
.pa-btn-gold { display: inline-flex; align-items: center; padding: 11px 20px; border-radius: 10px; background: linear-gradient(135deg, var(--pa-gold, #C9A227) 0%, var(--pa-gold-light, #E5C158) 100%); color: #022c22 !important; font-weight: 800; font-size: 13.5px; text-decoration: none !important; box-shadow: 0 6px 16px rgba(0, 0, 0, 0.18); transition: transform 0.16s ease, box-shadow 0.16s ease; }
.pa-hero-banner[data-pa-pattern="none"]::before,
.pa-hero-banner[data-pa-pattern="none"]::after {
    opacity: 0 !important;
    background: none !important;
    border: 0 !important;
}
.pa-hero-banner[data-pa-pattern="islamic"]::before {
    background-image:
        radial-gradient(circle at 82% 24%, rgba(229, 193, 88, 0.22), transparent 45%),
        radial-gradient(circle at 14% 78%, rgba(16, 185, 129, 0.20), transparent 42%),
        url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='64' height='64' viewBox='0 0 64 64'%3E%3Cpath d='M32 6 L39 25 L58 32 L39 39 L32 58 L25 39 L6 32 L25 25 Z' fill='none' stroke='%23E5C158' stroke-opacity='0.11' stroke-width='1.2'/%3E%3Ccircle cx='32' cy='32' r='16' fill='none' stroke='%23ffffff' stroke-opacity='0.06'/%3E%3C/svg%3E");
    background-size: auto, auto, 64px 64px;
}
.pa-hero-banner[data-pa-pattern="mihrab_gold"]::before {
    background-image:
        radial-gradient(circle at 76% 35%, rgba(229, 193, 88, 0.28), transparent 48%),
        radial-gradient(circle at 16% 18%, rgba(16, 185, 129, 0.20), transparent 45%),
        url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='80' height='96' viewBox='0 0 80 96'%3E%3Cpath d='M12 94 V44 Q12 18 40 6 Q68 18 68 44 V94' fill='none' stroke='%23E5C158' stroke-opacity='0.15' stroke-width='1.4'/%3E%3Cpath d='M22 94 V48 Q22 28 40 18 Q58 28 58 48 V94' fill='none' stroke='%23ffffff' stroke-opacity='0.07' stroke-width='1'/%3E%3C/svg%3E");
    background-size: auto, auto, 80px 96px;
}
.pa-hero-banner[data-pa-pattern="emerald_silk"]::before {
    background-image:
        radial-gradient(circle at 80% 30%, rgba(229, 193, 88, 0.24), transparent 50%),
        linear-gradient(120deg, rgba(255, 255, 255, 0.05) 0%, transparent 28%, rgba(229, 193, 88, 0.06) 52%, transparent 74%, rgba(255, 255, 255, 0.04) 100%),
        repeating-linear-gradient(150deg, rgba(255, 255, 255, 0.03) 0 2px, transparent 2px 34px);
    background-size: auto, auto, auto;
}
.pa-hero-banner[data-pa-pattern="judicial_marble"]::before {
    background-image:
        radial-gradient(circle at 78% 28%, rgba(229, 193, 88, 0.20), transparent 46%),
        url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='120' height='120' viewBox='0 0 120 120'%3E%3Cpath d='M0 32 Q36 20 68 42 T120 28 M0 88 Q42 74 78 96 T120 82' fill='none' stroke='%23E5C158' stroke-opacity='0.09' stroke-width='1.1'/%3E%3Cline x1='24' y1='0' x2='24' y2='120' stroke='%23ffffff' stroke-opacity='0.04' stroke-width='1'/%3E%3C/svg%3E");
    background-size: auto, 120px 120px;
}
.pa-hero-banner[data-pa-pattern="batik"]::before {
    background-image:
        radial-gradient(circle at 82% 24%, rgba(229, 193, 88, 0.22), transparent 45%),
        url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='56' viewBox='0 0 56 56'%3E%3Ccircle cx='28' cy='14' r='12' fill='none' stroke='%23E5C158' stroke-opacity='0.12'/%3E%3Ccircle cx='28' cy='42' r='12' fill='none' stroke='%23E5C158' stroke-opacity='0.12'/%3E%3Ccircle cx='14' cy='28' r='12' fill='none' stroke='%23ffffff' stroke-opacity='0.07'/%3E%3Ccircle cx='42' cy='28' r='12' fill='none' stroke='%23ffffff' stroke-opacity='0.07'/%3E%3Ccircle cx='28' cy='28' r='3' fill='%23E5C158' fill-opacity='0.16'/%3E%3C/svg%3E");
    background-size: auto, 56px 56px;
}
.pa-hero-banner[data-pa-pattern="nusantara_parang"]::before {
    background-image:
        radial-gradient(circle at 82% 26%, rgba(229, 193, 88, 0.22), transparent 45%),
        url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='64' height='64' viewBox='0 0 64 64'%3E%3Cpath d='M-8 56 C10 42 20 22 36 8 M8 72 C26 58 36 38 52 24 M28 72 C46 58 56 38 72 24' fill='none' stroke='%23E5C158' stroke-opacity='0.13' stroke-width='2.2'/%3E%3Ccircle cx='24' cy='34' r='2.5' fill='%23E5C158' fill-opacity='0.14'/%3E%3Ccircle cx='44' cy='18' r='2.5' fill='%23ffffff' fill-opacity='0.09'/%3E%3C/svg%3E");
    background-size: auto, 64px 64px;
}
.pa-hero-banner[data-pa-pattern="songket"]::before {
    background-image:
        radial-gradient(circle at 82% 24%, rgba(229, 193, 88, 0.22), transparent 45%),
        url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='48' height='48' viewBox='0 0 48 48'%3E%3Cpolygon points='24,3 45,24 24,45 3,24' fill='none' stroke='%23E5C158' stroke-opacity='0.12' stroke-width='1.2'/%3E%3Cpolygon points='24,12 36,24 24,36 12,24' fill='none' stroke='%23ffffff' stroke-opacity='0.07'/%3E%3C/svg%3E");
    background-size: auto, 48px 48px;
}
.pa-hero-banner[data-pa-pattern="celestial_grid"]::before {
    background-image:
        radial-gradient(circle at 76% 32%, rgba(229, 193, 88, 0.28), transparent 44%),
        radial-gradient(circle at 20% 80%, rgba(52, 211, 153, 0.16), transparent 46%),
        url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='72' height='72' viewBox='0 0 72 72'%3E%3Crect x='14' y='14' width='44' height='44' fill='none' stroke='%23E5C158' stroke-opacity='0.10' stroke-width='1'/%3E%3Crect x='14' y='14' width='44' height='44' transform='rotate(45 36 36)' fill='none' stroke='%23E5C158' stroke-opacity='0.10' stroke-width='1'/%3E%3Ccircle cx='36' cy='36' r='2.2' fill='%23E5C158' fill-opacity='0.24'/%3E%3C/svg%3E");
    background-size: auto, auto, 72px 72px;
}
.pa-hero-banner.is-split { text-align: left; padding: clamp(24px, 3.8vw, 40px) clamp(20px, 3.5vw, 36px); }
.pa-hero-split { position: relative; z-index: 2; display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr); gap: 24px; align-items: center; }
.pa-hero-banner.is-split .pa-hero-content { text-align: left; }
.pa-hero-banner.is-split .pa-hero-lead { margin: 0 0 16px; max-width: 100%; }
.pa-hero-banner.is-split .pa-hero-actions { justify-content: flex-start; }
.pa-hero-split-media { position: relative; margin: 0; display: flex; flex-direction: column; gap: 6px; transition: transform 0.08s linear; }
.pa-hero-split-media::before {
    content: "";
    position: absolute;
    inset: -14px -16px -8px;
    border-radius: 22px;
    background: radial-gradient(circle at 50% 44%, rgba(229, 193, 88, 0.24), transparent 72%);
    pointer-events: none;
    z-index: 0;
}
.pa-hero-split-media > * { position: relative; z-index: 1; }
body.pa-scroll-fx-parallax .pa-hero-split-media { transform: translate3d(0, var(--pa-py-media, 0px), 0); }
.pa-hero-media-frame { position: relative; z-index: 1; border-radius: 14px; overflow: hidden; border: 2px solid rgba(229, 193, 88, 0.65); background: #012119; box-shadow: 0 16px 32px rgba(0, 0, 0, 0.3); aspect-ratio: 16 / 10; transition: border-color 0.28s ease, box-shadow 0.28s ease; }
.pa-hero-media-frame img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.65s cubic-bezier(0.22, 1, 0.36, 1); }
.pa-hero-media-frame:hover,
.pa-hero-media-frame:focus-within { border-color: rgba(229, 193, 88, 0.92); box-shadow: 0 20px 38px rgba(0, 0, 0, 0.38); }
.pa-hero-media-frame:hover img,
.pa-hero-media-frame:focus-within img { will-change: transform; transform: scale(1.07); }
/* Efek Muncul Lembut saat Scroll Beranda (GPU-only, 0 beban server) */
html.pa-fx-ready body:not(.pa-scroll-fx-off) .pa-fx-reveal {
    opacity: 0;
    transform: translate3d(0, 16px, 0);
    transition: opacity 0.48s cubic-bezier(0.22, 1, 0.36, 1), transform 0.52s cubic-bezier(0.22, 1, 0.36, 1);
    will-change: opacity, transform;
}
html.pa-fx-ready body:not(.pa-scroll-fx-off) .pa-fx-reveal.is-inview {
    opacity: 1;
    transform: none;
    will-change: auto;
}
.pa-hero-media-badge { position: absolute; top: 10px; right: 10px; padding: 4px 10px; border-radius: 999px; background: rgba(2, 44, 34, 0.88); border: 1px solid #E5C158; color: #E5C158; font-size: 10.5px; font-weight: 800; letter-spacing: 0.04em; }
.pa-hero-split-media figcaption { font-size: 11.5px; color: #a7f3d0; text-align: center; }
@media (max-width: 860px) {
    .pa-hero-split { grid-template-columns: 1fr; text-align: center; }
    .pa-hero-banner.is-split .pa-hero-content { text-align: center; }
    .pa-hero-banner.is-split .pa-hero-actions { justify-content: center; }
}
.pa-btn-gold:hover { transform: translateY(-2px); box-shadow: 0 10px 22px rgba(0, 0, 0, 0.25); }
.pa-btn-outline { display: inline-flex; align-items: center; padding: 11px 18px; border-radius: 10px; background: rgba(255, 255, 255, 0.1); border: 1.5px solid rgba(229, 193, 88, 0.55); color: #fff !important; font-weight: 700; font-size: 13.5px; text-decoration: none !important; transition: transform 0.16s ease, background-color 0.16s ease; }
.pa-btn-outline:hover { background: rgba(255, 255, 255, 0.2); transform: translateY(-2px); }
.pa-section-block { margin-bottom: 42px; text-align: center; position: relative; z-index: 1; }
.pa-section-block:hover,
.pa-section-block:focus-within { z-index: 95 !important; }
.pa-starter-heading { margin: 0 0 20px; color: #056e4f; font-weight: 800; font-size: 1.35rem; display: inline-flex; align-items: center; gap: 8px; cursor: default; }
.pa-hint-i {
    display: inline-flex; align-items: center; justify-content: center;
    width: 18px; height: 18px; border-radius: 50%;
    border: 1px solid #C9A227; color: #6e5204;
    font-size: 11px; font-weight: 800; font-style: italic; font-family: Georgia, serif;
    opacity: 0.78; transition: background-color 0.16s ease, color 0.16s ease;
}
.pa-starter-heading:hover .pa-hint-i,
.pa-starter-heading:focus-visible .pa-hint-i { background: #056e4f; color: #E5C158; border-color: #056e4f; opacity: 1; }
.pa-services-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; text-align: left; }
@media (max-width: 960px) { .pa-services-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 13px; } }
@media (max-width: 640px) {
    .pa-services-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 11px; }
    .pa-service-card { padding: 14px 12px !important; gap: 8px; border-radius: 12px; }
    .pa-service-card strong { font-size: 13px; line-height: 1.3; }
    .pa-svc-badge { font-size: 9.5px; padding: 2px 6px; }
}
.pa-service-card {
    position: relative; z-index: 1;
    display: flex; flex-direction: column; justify-content: space-between; gap: 12px;
    padding: 20px 20px 18px; border-radius: 14px;
    background: #ffffff; border: 1.5px solid #d5e6dc; border-top: 3px solid #056e4f;
    color: #1f2937 !important; text-decoration: none !important;
    box-shadow: 0 5px 14px rgba(4, 57, 39, 0.05);
    transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.2s ease, box-shadow 0.22s ease;
}
.pa-service-card:hover,
.pa-service-card:focus-visible { transform: translateY(-4px); border-color: #C9A227; box-shadow: 0 12px 26px rgba(4, 57, 39, 0.14); z-index: 95; }
.pa-svc-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.pa-svc-icon { width: 40px; height: 40px; border-radius: 10px; background: #ecfdf5; color: #056e4f; display: inline-flex; align-items: center; justify-content: center; overflow: hidden; flex-shrink: 0; transition: background-color 0.18s ease, color 0.18s ease; }
.pa-service-card:hover .pa-svc-icon { background: #056e4f; color: #E5C158; }
.pa-svc-icon svg { width: 20px; height: 20px; }
.pa-svc-icon.has-img { background: #f8fafc; border: 1px solid #cbd5e1; padding: 2px; box-sizing: border-box; }
.pa-svc-icon.has-img img { width: 100%; height: 100%; object-fit: cover; border-radius: 7px; display: block; }
.pa-svc-body { display: flex; flex-direction: column; gap: 4px; min-width: 0; flex: 1; }
.pa-svc-desc { font-size: 12px; line-height: 1.45; color: #64748b; display: block; }
.pa-hero-editorial {
    position: relative;
    overflow: hidden;
    border-radius: 14px;
    background: var(--pa-green-dark, #034d39);
    border: 1px solid rgba(5, 110, 79, 0.35);
    border-top: 3px solid var(--pa-gold, #ff9900);
    color: #ffffff;
    min-height: 368px;
    margin-bottom: 26px;
    box-shadow: 0 20px 40px -22px rgba(2, 44, 34, 0.42);
}
.pa-he-slides { position: relative; min-height: 368px; }
.pa-he-slide { position: relative; min-height: 368px; display: flex; align-items: center; overflow: hidden; background: var(--pa-green-dark, #034d39); }
.pa-he-slide[hidden] { display: none !important; }
.pa-he-slide.is-active { animation: paHeFadeIn 0.45s cubic-bezier(0.22, 1, 0.36, 1); }
@keyframes paHeFadeIn { from { opacity: 0.72; } to { opacity: 1; } }
.pa-he-bg { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: center; z-index: 0; pointer-events: none; opacity: var(--pa-he-bg-opacity, 0.72); }
.pa-he-slide::after {
    content: "";
    position: absolute;
    inset: 0;
    background:
        linear-gradient(180deg, rgba(var(--pa-he-ov-rgb, 2, 44, 34), var(--pa-he-ov-top, 0.202)) 0%, rgba(var(--pa-he-ov-rgb, 2, 44, 34), var(--pa-he-ov-bot, 0.562)) 100%),
        linear-gradient(90deg, rgba(var(--pa-he-ov-rgb, 2, 44, 34), var(--pa-he-ov-strong, 0.900)) 0%, rgba(var(--pa-he-ov-rgb, 2, 44, 34), var(--pa-he-ov-mid, 0.720)) 54%, rgba(var(--pa-he-ov-rgb, 2, 44, 34), var(--pa-he-ov-soft, 0.374)) 100%);
    z-index: 1;
    pointer-events: none;
}
.pa-he-inner { position: relative; z-index: 2; width: 100%; box-sizing: border-box; padding: 50px clamp(20px, 4.4vw, 52px) 78px; text-align: left; }
.pa-he-copy { max-width: 720px; }
.pa-he-eyebrow {
    display: inline-block;
    margin-bottom: 14px;
    padding: 4px 12px;
    border-left: 3px solid var(--pa-gold, #ff9900);
    background: rgba(255, 255, 255, 0.11);
    color: #ffffff;
    font-size: 11.5px;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}
.pa-he-title {
    margin: 0 0 14px !important;
    font-family: Georgia, 'Source Serif 4', 'Libre Baskerville', serif;
    font-size: clamp(1.75rem, 3.6vw, 2.75rem);
    font-weight: 700;
    line-height: 1.14;
    letter-spacing: -0.02em;
    color: #ffffff !important;
}
.pa-he-lead { margin: 0 0 24px; max-width: 600px; font-size: clamp(0.95rem, 1.3vw, 1.06rem); line-height: 1.58; color: #e2efe8; }
.pa-he-actions { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; }
.pa-he-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 44px;
    padding: 10px 22px;
    border-radius: 6px;
    background: #ffffff;
    border: 1px solid #ffffff;
    color: var(--pa-green-dark, #034d39) !important;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none !important;
    transition: background-color 0.2s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.2s ease, transform 0.2s cubic-bezier(0.22, 1, 0.36, 1);
}
.pa-he-btn:hover,
.pa-he-btn:focus-visible { background: #edf4f0; border-color: var(--pa-gold, #ff9900); color: var(--pa-green-dark, #034d39) !important; transform: translateX(2px); }
.pa-he-btn-ghost {
    display: inline-flex;
    align-items: center;
    min-height: 44px;
    padding: 10px 18px;
    border-radius: 6px;
    background: rgba(255, 255, 255, 0.09);
    border: 1px solid rgba(255, 255, 255, 0.5);
    color: #ffffff !important;
    font-size: 13.5px;
    font-weight: 600;
    text-decoration: none !important;
    transition: background-color 0.2s ease, border-color 0.2s ease;
}
.pa-he-btn-ghost:hover,
.pa-he-btn-ghost:focus-visible { background: rgba(255, 255, 255, 0.18); border-color: var(--pa-gold, #ff9900); }
.pa-he-controls {
    position: absolute;
    left: 50%;
    bottom: 16px;
    transform: translateX(-50%);
    z-index: 4;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 5px 12px;
    border-radius: 999px;
    background: rgba(var(--pa-he-ov-rgb, 2, 44, 34), 0.56);
    border: 1px solid rgba(255, 255, 255, 0.22);
    backdrop-filter: blur(8px);
}
.pa-he-arrow {
    padding: 0 !important;
    min-width: 32px !important;
    min-height: 32px !important;
    width: 32px !important;
    height: 32px !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 50% !important;
    border: 1px solid rgba(255, 255, 255, 0.55) !important;
    background: rgba(var(--pa-he-ov-rgb, 3, 55, 41), 0.56) !important;
    color: #ffffff !important;
    box-shadow: none !important;
    font-size: 19px;
    line-height: 1;
    cursor: pointer;
    transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease;
}
.pa-he-arrow:hover,
.pa-he-arrow:focus-visible { background: var(--pa-gold, #ff9900) !important; color: #022c22 !important; border-color: var(--pa-gold, #ff9900) !important; }
.pa-he-dots { display: inline-flex; align-items: center; gap: 6px; }
.pa-he-dot {
    position: relative;
    width: 10px;
    height: 10px;
    padding: 0 !important;
    min-width: 0 !important;
    min-height: 0 !important;
    border: 1px solid #ffffff;
    border-radius: 50%;
    background: transparent;
    cursor: pointer;
    transition: width 0.22s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.2s ease, border-color 0.2s ease;
}
.pa-he-dot::after {
    content: "";
    position: absolute;
    inset: -12px -4px;
}
.pa-he-dot.is-active { width: 26px; border-radius: 8px; background: var(--pa-gold, #ff9900); border-color: var(--pa-gold, #ff9900); }
.pa-hero-editorial :focus-visible { outline: 3px solid var(--pa-gold, #ff9900) !important; outline-offset: 2px !important; }
@media (max-width: 640px) {
    .pa-hero-editorial, .pa-he-slides, .pa-he-slide { min-height: 330px; border-radius: 12px; }
    .pa-he-bg { opacity: var(--pa-he-bg-opacity, 0.72); }
    .pa-he-slide::after { background: linear-gradient(180deg, rgba(var(--pa-he-ov-rgb, 2, 44, 34), var(--pa-he-ov-mob-top, 0.806)) 0%, rgba(var(--pa-he-ov-rgb, 2, 44, 34), var(--pa-he-ov-mob-bot, 0.900)) 100%); }
    .pa-he-inner { padding: 34px 18px 74px; }
    .pa-he-btn, .pa-he-btn-ghost { width: 100%; justify-content: center; box-sizing: border-box; }
}

/* THE JUDICIAL REGISTRY — Grand Registry x The Chancery (Official Badilag #056e4f + #ff9900) */
.pa-registry {
    --badilag-primary: #056e4f;
    --badilag-secondary: #ff9900;
    --registry-green-dark: #034c37;
    --registry-ink: #123d30;
    --registry-green-muted: #537c69;
    --registry-sage: #edf4f0;
    --registry-ivory: #fafbf8;
    --registry-surface: #ffffff;
    --registry-border: #d6e0d9;
    --registry-text: #18332a;
    --registry-text-muted: #596d63;
    text-align: left;
    margin-bottom: 40px;
    box-sizing: border-box;
    max-width: 100%;
    overflow-x: hidden;
}
body.pa-custom-colors .pa-registry {
    --badilag-primary: var(--pa-green);
    --badilag-secondary: var(--pa-gold);
    --registry-green-dark: var(--pa-green-dark);
}
.pa-registry *,
.pa-registry *::before,
.pa-registry *::after { box-sizing: border-box; }
.pa-registry__heading {
    margin-bottom: 20px;
    padding-bottom: 14px;
    border-bottom: 1px solid var(--registry-border);
}
.pa-registry__rule {
    width: 44px;
    height: 3px;
    background: var(--badilag-secondary);
    margin-bottom: 10px;
}
.pa-registry__eyebrow {
    margin: 0 0 4px !important;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--registry-ink);
}
.pa-registry__title {
    margin: 0 0 6px !important;
    font-family: Georgia, 'Source Serif 4', 'Libre Baskerville', 'Times New Roman', serif;
    font-size: clamp(1.65rem, 2.4vw, 2.125rem);
    font-weight: 700;
    line-height: 1.18;
    letter-spacing: -0.015em;
    color: var(--registry-green-dark) !important;
}
.pa-registry__subtitle {
    margin: 0 !important;
    font-size: 0.9rem;
    line-height: 1.5;
    color: var(--registry-text-muted);
    max-width: 660px;
}
.pa-registry__frame {
    display: grid;
    grid-template-columns: minmax(0, 34fr) minmax(0, 66fr);
    border: 1px solid var(--registry-border);
    border-radius: 2px;
    background: var(--registry-ivory);
}
.pa-registry__featured {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 24px;
    padding: 28px 24px 24px;
    background: var(--badilag-primary);
    color: #ffffff;
    border-right: 1px solid var(--registry-green-dark);
    overflow: hidden;
    transition: background-color 0.24s cubic-bezier(0.22, 1, 0.36, 1);
}
.pa-registry__featured:hover,
.pa-registry__featured:focus-within { background: #045f44; }
.pa-registry__feat-pattern {
    position: absolute;
    inset: 0;
    opacity: 0.08;
    pointer-events: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='64' height='64' viewBox='0 0 64 64'%3E%3Cpath d='M0 64V0h64' fill='none' stroke='%23ffffff' stroke-width='1'/%3E%3Cpath d='M16 64V24h32v40' fill='none' stroke='%23ffffff' stroke-width='0.8'/%3E%3C/svg%3E");
    background-size: 64px 64px;
}
.pa-registry__feat-body,
.pa-registry__feat-links { position: relative; z-index: 1; }
.pa-registry__feat-icon { display: inline-flex; width: 30px; height: 30px; color: #ffffff; margin-bottom: 14px; }
.pa-registry__feat-icon svg { width: 100%; height: 100%; }
.pa-registry__feat-rule { display: block; width: 32px; height: 2px; background: var(--badilag-secondary); margin-bottom: 12px; }
.pa-registry__feat-kicker {
    display: block;
    margin-bottom: 6px;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: #d8ece3;
}
.pa-registry__feat-title {
    margin: 0 0 10px !important;
    font-family: Georgia, 'Source Serif 4', 'Libre Baskerville', 'Times New Roman', serif;
    font-size: clamp(1.55rem, 2.2vw, 2rem);
    font-weight: 700;
    line-height: 1.15;
    color: #ffffff !important;
}
.pa-registry__feat-desc { margin: 0; font-size: 0.875rem; line-height: 1.55; color: #e2efe8; }
.pa-registry__feat-links { display: flex; flex-direction: column; border-top: 1px solid rgba(255, 255, 255, 0.24); padding-top: 10px; }
.pa-registry__feat-link {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    min-height: 46px;
    padding: 10px 6px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.16);
    color: #ffffff !important;
    font-size: 0.9375rem;
    font-weight: 600;
    text-decoration: none !important;
    transition: background-color 0.2s cubic-bezier(0.22, 1, 0.36, 1), padding-left 0.2s cubic-bezier(0.22, 1, 0.36, 1);
}
.pa-registry__feat-link:last-child { border-bottom: 0; }
.pa-registry__feat-link:hover,
.pa-registry__feat-link:focus-visible { background: var(--registry-green-dark); padding-left: 10px; }
.pa-registry__featured :focus-visible { outline: 3px solid var(--badilag-secondary) !important; outline-offset: -3px !important; }
.pa-registry__right {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    background: var(--registry-surface);
    min-width: 0;
}
.pa-registry__directory { padding: 22px 26px 14px; display: flex; flex-direction: column; gap: 18px; }
.pa-registry__group-label {
    margin: 0 0 6px !important;
    padding-bottom: 6px;
    border-bottom: 1px solid var(--registry-border);
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.09em;
    text-transform: uppercase;
    color: var(--registry-ink) !important;
}
.pa-registry__list { list-style: none !important; margin: 0 !important; padding: 0 !important; }
.pa-registry__list li { margin: 0; padding: 0; }
.pa-registry__service {
    position: relative;
    display: flex;
    align-items: center;
    gap: 14px;
    min-height: 50px;
    padding: 11px 10px;
    border-bottom: 1px solid var(--registry-border);
    color: var(--registry-text) !important;
    text-decoration: none !important;
    transition: background-color 0.22s cubic-bezier(0.22, 1, 0.36, 1);
}
.pa-registry__service::before {
    content: "";
    position: absolute;
    left: 0;
    top: 8px;
    bottom: 8px;
    width: 3px;
    background: var(--badilag-secondary);
    opacity: 0;
    transition: opacity 0.2s cubic-bezier(0.22, 1, 0.36, 1);
}
.pa-registry__list li:last-child .pa-registry__service { border-bottom-color: transparent; }
.pa-registry__service:hover,
.pa-registry__service:focus-visible { background: var(--registry-sage); }
.pa-registry__service:hover::before,
.pa-registry__service:focus-visible::before { opacity: 1; }
.pa-registry__service:focus-visible { outline: 3px solid var(--badilag-primary) !important; outline-offset: -3px !important; }
.pa-registry__svc-icon { display: inline-flex; width: 22px; height: 22px; flex: 0 0 22px; color: var(--badilag-primary); }
.pa-registry__svc-icon svg { width: 100%; height: 100%; }
.pa-registry__svc-body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.pa-registry__svc-name { font-size: 0.9375rem; font-weight: 600; line-height: 1.3; color: var(--registry-text); overflow-wrap: anywhere; }
.pa-registry__svc-desc { font-size: 0.8125rem; line-height: 1.4; color: var(--registry-text-muted); overflow-wrap: anywhere; }
.pa-registry__arrow {
    flex: 0 0 auto;
    font-size: 1rem;
    line-height: 1;
    color: var(--registry-ink);
    transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), color 0.22s ease;
}
.pa-registry__featured .pa-registry__arrow { color: #ffffff; }
.pa-registry__feat-link:hover .pa-registry__arrow,
.pa-registry__feat-link:focus-visible .pa-registry__arrow,
.pa-registry__service:hover .pa-registry__arrow,
.pa-registry__service:focus-visible .pa-registry__arrow { transform: translateX(4px); }
.pa-registry__service:hover .pa-registry__arrow { color: var(--badilag-primary); }
.pa-registry__utility {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px 18px;
    padding: 12px 26px;
    background: var(--registry-ivory);
    border-top: 1px solid var(--registry-border);
}
.pa-registry__utility-lbl { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--registry-ink); }
.pa-registry__utility-link {
    display: inline-flex;
    align-items: center;
    min-height: 44px;
    padding: 6px 4px;
    color: var(--registry-green-dark) !important;
    font-size: 0.84rem;
    font-weight: 600;
    text-decoration: underline !important;
    text-decoration-color: var(--registry-border) !important;
    text-underline-offset: 4px;
    transition: color 0.18s ease, text-decoration-color 0.18s ease;
}
.pa-registry__utility-link:hover,
.pa-registry__utility-link:focus-visible { color: var(--badilag-primary) !important; text-decoration-color: var(--badilag-secondary) !important; }
@media (max-width: 960px) {
    .pa-registry__frame { grid-template-columns: 1fr; }
    .pa-registry__featured { border-right: 0; border-bottom: 1px solid var(--registry-green-dark); padding: 24px 20px; }
    .pa-registry__directory { padding: 20px; }
    .pa-registry__utility { padding: 12px 20px; }
}
@media (max-width: 640px) {
    .pa-registry__title { font-size: 1.48rem; }
    .pa-registry__featured { padding: 20px 16px; gap: 18px; }
    .pa-registry__directory { padding: 16px; gap: 14px; }
    .pa-registry__service { padding: 12px 6px; min-height: 52px; }
    .pa-registry__utility { padding: 12px 16px; gap: 6px 14px; }
    .pa-registry__utility-link { min-height: 44px; }
}

/* CIVIC LEDGER — Indeks Layanan Bernomor 01-08 (Official Badilag #056e4f + #ff9900) */
.pa-ledger {
    text-align: left;
    margin-bottom: 40px;
    border: 1px solid #d6e0d9;
    border-radius: 2px;
    background: #ffffff;
    box-sizing: border-box;
    max-width: 100%;
    overflow-x: hidden;
}
.pa-ledger *, .pa-ledger *::before, .pa-ledger *::after { box-sizing: border-box; }
.pa-ledger__head {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 12px;
    padding: 20px 24px;
    background: #056e4f;
    color: #ffffff;
    border-bottom: 3px solid #ff9900;
}
.pa-ledger__rule { width: 34px; height: 2px; background: #ff9900; margin-bottom: 8px; }
.pa-ledger__title { margin: 0 0 4px !important; font-family: Georgia, 'Source Serif 4', serif; font-size: clamp(1.35rem, 2vw, 1.75rem); font-weight: 700; color: #ffffff !important; }
.pa-ledger__sub { margin: 0 !important; font-size: 0.875rem; color: #e2efe8; }
.pa-ledger__count { font-size: 0.78rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #e2efe8; }
.pa-ledger__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
.pa-ledger__row {
    position: relative;
    display: flex;
    align-items: center;
    gap: 14px;
    min-height: 62px;
    padding: 15px 20px;
    border-bottom: 1px solid #d6e0d9;
    border-right: 1px solid #d6e0d9;
    color: #18332a !important;
    text-decoration: none !important;
    transition: background-color 0.2s cubic-bezier(0.22, 1, 0.36, 1);
}
.pa-ledger__row:nth-child(even) { border-right: 0; }
.pa-ledger__row:hover,
.pa-ledger__row:focus-visible { background: #edf4f0; }
.pa-ledger__row:hover::before,
.pa-ledger__row:focus-visible::before {
    content: "";
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 3px;
    background: #ff9900;
}
.pa-ledger__num { font-variant-numeric: tabular-nums; font-family: Georgia, serif; font-size: 0.9rem; font-weight: 700; color: #034c37; flex: 0 0 24px; }
.pa-ledger__icon { display: inline-flex; width: 20px; height: 20px; flex: 0 0 20px; color: #056e4f; }
.pa-ledger__icon svg { width: 100%; height: 100%; }
.pa-ledger__body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.pa-ledger__name { font-size: 0.9375rem; font-weight: 700; color: #18332a; overflow-wrap: anywhere; }
.pa-ledger__desc { font-size: 0.8125rem; color: #596d63; line-height: 1.4; overflow-wrap: anywhere; }
.pa-ledger__arrow { flex: 0 0 auto; font-size: 1rem; color: #123d30; transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1); }
.pa-ledger__row:hover .pa-ledger__arrow,
.pa-ledger__row:focus-visible .pa-ledger__arrow { transform: translateX(4px); color: #056e4f; }
@media (min-width: 721px) {
    .pa-ledger__row:last-child:nth-child(odd) { grid-column: 1 / -1; border-right: 0; }
}
@media (max-width: 720px) {
    .pa-ledger__head { padding: 18px 16px; }
    .pa-ledger__grid { grid-template-columns: 1fr; }
    .pa-ledger__row { border-right: 0; padding: 14px 16px; }
}

/* Variasi Gaya Tampilan Pintasan Layanan: 1) Band Zamrud Kontras (Canopus) */
.pa-svc-style-emerald_band {
    padding: 30px 28px 32px;
    border-radius: 14px;
    background-color: var(--pa-green-dark, #034d39);
    background-image: linear-gradient(135deg, var(--pa-green-deep, #022c22) 0%, var(--pa-green-dark, #034d39) 58%, var(--pa-green, #056e4f) 100%);
    border: 1px solid rgba(255, 255, 255, 0.14);
    border-top: 3px solid var(--pa-gold, #ff9900);
    box-shadow: 0 18px 36px -20px rgba(2, 44, 34, 0.38);
}
.pa-svc-style-emerald_band .pa-services-grid { gap: 16px; }
.pa-svc-style-emerald_band .pa-starter-heading { color: #ffffff !important; }
.pa-svc-style-emerald_band .pa-starter-sub { color: #d1fae5 !important; }
.pa-svc-style-emerald_band .pa-hint-i { border-color: rgba(255, 153, 0, 0.85); color: #ffcf80; }
.pa-svc-style-emerald_band .pa-service-card {
    position: relative;
    flex-direction: row;
    align-items: flex-start;
    gap: 14px;
    min-width: 0;
    padding: 18px 18px;
    border-radius: 10px;
    background-color: var(--pa-green-dark, #09523d);
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-top-width: 1px;
    color: #ffffff !important;
    box-shadow: none;
}
.pa-svc-style-emerald_band .pa-service-card:hover,
.pa-svc-style-emerald_band .pa-service-card:focus-visible {
    background: rgba(255, 255, 255, 0.14);
    border-color: var(--pa-gold, #ff9900);
    transform: translateY(-2px);
}
.pa-svc-style-emerald_band .pa-svc-top { flex-direction: column; align-items: flex-start; gap: 6px; flex-shrink: 0; }
.pa-svc-style-emerald_band .pa-svc-icon { background: rgba(229, 193, 88, 0.18); color: var(--pa-gold-light, #E5C158); }
.pa-svc-style-emerald_band .pa-svc-badge { display: none; }
.pa-svc-style-emerald_band .pa-service-card strong { color: #ffffff !important; font-size: 14px; min-width: 0; overflow-wrap: break-word; }
.pa-svc-style-emerald_band .pa-svc-desc { color: #e2f5ec !important; overflow-wrap: break-word; }
/* 2) Dock Strip Pill Ringkas */
.pa-svc-style-dock_strip .pa-services-grid { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px 12px; }
.pa-svc-style-dock_strip .pa-service-card {
    flex-direction: row;
    align-items: center;
    gap: 10px;
    padding: 10px 16px 10px 12px;
    border-radius: 999px;
    border: 1.5px solid #cde2d6;
    border-top-width: 1.5px;
    background: #f8fbf9;
    box-shadow: 0 3px 10px rgba(4, 57, 39, 0.05);
}
.pa-svc-style-dock_strip .pa-service-card:hover,
.pa-svc-style-dock_strip .pa-service-card:focus-visible { background: #ecfdf5; transform: translateY(-2px); }
.pa-svc-style-dock_strip .pa-svc-icon { width: 32px; height: 32px; border-radius: 999px; }
.pa-svc-style-dock_strip .pa-svc-icon svg { width: 16px; height: 16px; }
.pa-svc-style-dock_strip .pa-svc-badge { display: none; }
.pa-svc-style-dock_strip .pa-service-card strong { font-size: 13.5px; }
/* 3) Daftar Editorial 2 Kolom */
.pa-svc-style-editorial_list .pa-services-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 22px; }
@media (max-width: 720px) { .pa-svc-style-editorial_list .pa-services-grid { grid-template-columns: 1fr; } }
.pa-svc-style-editorial_list .pa-service-card {
    flex-direction: row;
    align-items: center;
    gap: 14px;
    padding: 15px 18px;
    border-radius: 12px;
    border: 1px solid #d5e6dc;
    border-left: 4px solid #056e4f;
    border-top-width: 1px;
    box-shadow: none;
}
.pa-svc-style-editorial_list .pa-service-card:hover { background: #f4faf7; transform: translateX(3px); border-color: #C9A227; }
.pa-svc-style-editorial_list .pa-svc-badge { display: none; }
@media (max-width: 640px) {
    .pa-svc-style-emerald_band { padding: 18px 14px 20px; }
    .pa-svc-style-emerald_band .pa-services-grid { grid-template-columns: 1fr; gap: 10px; }
    .pa-svc-style-emerald_band .pa-service-card { padding: 14px 14px !important; gap: 12px; }
    .pa-svc-style-dock_strip .pa-service-card { padding: 8px 13px 8px 10px !important; }
}
.pa-shortcut-item.has-thumb { flex-direction: row; align-items: center; gap: 10px; }
.pa-sc-thumb { width: 34px; height: 34px; border-radius: 8px; object-fit: cover; border: 1px solid #cbd5e1; flex-shrink: 0; }
.pa-sc-txt { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.pa-svc-badge { padding: 2px 8px; border-radius: 999px; background: #f8fafc; border: 1px solid #cbd5e1; color: #043927; font-size: 10.5px; font-weight: 800; }
.pa-service-card strong { font-size: 14.5px; color: #043927; display: flex; align-items: center; justify-content: space-between; gap: 6px; }
.pa-service-card strong::after { content: "→"; font-size: 13px; color: #C9A227; opacity: 0.5; transition: transform 0.18s ease, opacity 0.18s ease; }
.pa-service-card:hover strong::after { transform: translateX(3px); opacity: 1; }
.pa-service-card > span:last-child { font-size: 12.2px; line-height: 1.45; color: #4b5563; }
.pa-welcome-grid { display: grid; grid-template-columns: 1.15fr 1fr; gap: 18px; margin-bottom: 32px; text-align: left; }
@media (max-width: 860px) { .pa-welcome-grid { grid-template-columns: 1fr; } }

/* Grid Bebas 12 Kolom Beranda + Slider Foto + Panel Statistik/Video/Ucapan + Modal Detail Pegawai */
.pa-home-grid-12 {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    gap: 24px 22px;
    align-items: stretch;
}
.pa-hg-slot {
    grid-column: var(--pa-gx, 1) / span var(--pa-gw, 12);
    grid-row: var(--pa-gy, auto) / span var(--pa-gh, 1);
    min-width: 0;
    position: relative;
    z-index: 1;
    overflow: visible !important;
    display: flex;
    flex-direction: column;
}
.pa-hg-slot:hover,
.pa-hg-slot:focus-within { z-index: 95 !important; }
.pa-hg-slot > .pa-section-block,
.pa-hg-slot > .pa-welcome-grid,
.pa-hg-slot > .pa-grid-panel,
.pa-hg-slot > .pa-hg-fullh {
    margin-bottom: 0 !important;
    height: 100%;
    box-sizing: border-box;
}
.pa-hg-slot > .pa-starter-survey {
    margin-bottom: 0 !important;
    height: auto;
    box-sizing: border-box;
}
.pa-hg-slot .pa-sched-hub { height: 100%; display: flex; flex-direction: column; }
.pa-hg-slot .pa-sched-panel { flex: 1; }
.pa-hg-slot:has(> .pa-sched-section),
.pa-hg-slot:has(> .pa-stats-panel) {
    align-self: start;
}
.pa-hg-slot > .pa-sched-section,
.pa-hg-slot > .pa-stats-panel,
.pa-hg-slot .pa-sched-hub {
    height: auto;
}
.pa-hg-slot .pa-sched-panel {
    flex: 0 0 auto;
}
.pa-hg-narrow .pa-sched-cards,
.pa-hg-medium .pa-sched-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.pa-hg-narrow .pa-sched-kpi-strip { grid-template-columns: 1fr; }
.pa-hg-medium .pa-news-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.pa-hg-narrow .pa-news-grid { grid-template-columns: 1fr; }
.pa-hg-narrow .pa-welcome-grid,
.pa-hg-medium .pa-welcome-grid { grid-template-columns: 1fr; }
.pa-services-grid-compact { grid-template-columns: repeat(2, minmax(0, 1fr)); }
@media (min-width: 961px) {
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="1"] {
        grid-template-columns: minmax(0, 540px);
        justify-content: center;
    }
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="2"] {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="3"],
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="6"],
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="9"] {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="5"] {
        grid-template-columns: repeat(6, minmax(0, 1fr));
    }
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="5"] > .pa-service-card {
        grid-column: span 2;
    }
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="5"] > .pa-service-card:nth-child(4) {
        grid-column: 2 / span 2;
    }
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="7"],
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="10"],
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="11"] {
        grid-template-columns: repeat(8, minmax(0, 1fr));
    }
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="7"] > .pa-service-card,
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="10"] > .pa-service-card,
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="11"] > .pa-service-card {
        grid-column: span 2;
    }
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="7"] > .pa-service-card:nth-child(5),
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="11"] > .pa-service-card:nth-child(9) {
        grid-column: 2 / span 2;
    }
    .pa-section-block:not(.pa-svc-style-dock_strip):not(.pa-svc-style-editorial_list) .pa-services-grid.pa-services-grid-8[data-svc-count="10"] > .pa-service-card:nth-child(9) {
        grid-column: 3 / span 2;
    }
}
@media (max-width: 960px) {
    .pa-home-grid-12 { grid-template-columns: 1fr; gap: 18px; }
    .pa-hg-slot { grid-column: 1 / -1 !important; grid-row: auto !important; }
    .pa-hg-medium .pa-sched-cards,
    .pa-hg-medium .pa-news-grid { grid-template-columns: 1fr; }
}

.pa-hero-slider { position: relative; border-radius: 20px; overflow: hidden; background: linear-gradient(125deg, var(--pa-green-deep, #033022) 0%, var(--pa-green-dark, #05583f) 60%, var(--pa-green, #066c4e) 100%); color: #fff; min-height: 300px; box-shadow: 0 18px 40px -18px rgba(2, 44, 34, 0.35); border-bottom: 4px solid var(--pa-gold, #C9A227); }
.pa-hs-slide { position: relative; min-height: 300px; display: flex; align-items: center; }
.pa-hs-slide[hidden] { display: none !important; }
.pa-hs-bg { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; opacity: var(--pa-he-bg-opacity, 0.45); z-index: 0; pointer-events: none; }
.pa-hs-slide::after { content: ""; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(var(--pa-he-ov-rgb, 2, 44, 34), var(--pa-he-ov-soft, 0.374)) 0%, rgba(var(--pa-he-ov-rgb, 2, 44, 34), var(--pa-he-ov-mid, 0.720)) 100%); z-index: 1; pointer-events: none; }
.pa-hs-overlay { position: relative; z-index: 2; padding: 38px 34px 52px; max-width: 820px; margin: 0 auto; text-align: center; }
.pa-hs-controls { position: absolute; left: 0; right: 0; bottom: 14px; z-index: 3; display: flex; align-items: center; justify-content: center; gap: 12px; }
.pa-hs-nav { display: inline-flex; align-items: center; justify-content: center; padding: 0 !important; min-width: 32px !important; min-height: 32px !important; width: 32px !important; height: 32px !important; border-radius: 50% !important; border: 1px solid rgba(255, 255, 255, 0.55) !important; background: rgba(var(--pa-he-ov-rgb, 3, 55, 41), 0.56) !important; color: #ffffff !important; box-shadow: none !important; font-size: 18px; line-height: 1; cursor: pointer; transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease; }
.pa-hs-nav:hover,
.pa-hs-nav:focus-visible { background: var(--pa-gold, #ff9900) !important; color: #022c22 !important; border-color: var(--pa-gold, #ff9900) !important; }
.pa-hs-dots { display: inline-flex; gap: 6px; }
.pa-hs-dot { width: 9px; height: 9px; border-radius: 50%; border: 0; padding: 0 !important; min-width: 0 !important; min-height: 0 !important; background: rgba(255,255,255,.45); cursor: pointer; transition: width .16s, background-color .16s; }
.pa-hs-dot.is-active { width: 22px; border-radius: 999px; background: var(--pa-gold-light, #E5C158); }

.pa-grid-panel { background: var(--pa-surface, #ffffff); border: 1.5px solid #d5e6dc; border-top: 4px solid var(--pa-gold, #C9A227); border-radius: 18px; padding: 18px 20px; box-shadow: 0 10px 26px -14px rgba(2, 44, 34, 0.16); text-align: left; display: flex; flex-direction: column; gap: 14px; }
.pa-gp-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; border-bottom: 1px solid #e6f0eb; padding-bottom: 10px; }
.pa-gp-title { margin: 0 !important; font-size: 16px !important; font-weight: 800 !important; color: var(--pa-green-dark, #043927) !important; min-width: 0; overflow-wrap: anywhere; }
.pa-gp-more { font-size: 12px; font-weight: 700; color: var(--pa-green, #056e4f) !important; text-decoration: none !important; white-space: nowrap; }
.pa-gp-more:hover,
.pa-gp-more:focus-visible { text-decoration: underline !important; }
.pa-stats-mini-kpis { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
.pa-smk { padding: 10px 12px; border-radius: 12px; background: #f4faf7; border: 1px solid #d5e6dc; }
.pa-smk span { display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; }
.pa-smk strong { display: block; font-size: 20px; font-weight: 900; color: var(--pa-green-dark, #043927); margin-top: 2px; }
.pa-smk-accent { background: linear-gradient(135deg, var(--pa-green-dark, #043927), var(--pa-green, #056e4f)); border-color: var(--pa-green-dark, #043927); }
.pa-smk-accent span { color: #a7f3d0; }
.pa-smk-accent strong { color: var(--pa-gold-light, #E5C158); }
.pa-stats-mini-bars { display: flex; flex-direction: column; gap: 10px; max-height: 220px; overflow-y: auto; padding-right: 4px; scrollbar-width: thin; }
.pa-smb-top { display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 4px; color: #334155; }
.pa-stats-panel-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 6px 12px; padding-top: 10px; border-top: 1px solid #e6f0eb; font-size: 11.5px; color: #475569; }
.pa-stats-panel-foot a { color: var(--pa-green, #056e4f) !important; font-weight: 700; text-decoration: none !important; white-space: nowrap; }
.pa-stats-panel-foot a:hover,
.pa-stats-panel-foot a:focus-visible { text-decoration: underline !important; }
.pa-ann-tabs { display: flex; gap: 6px; flex-wrap: wrap; }
.pa-ann-tab { position: relative; z-index: 2; pointer-events: auto; padding: 5px 12px; border-radius: 999px; border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; font-size: 12px; font-weight: 700; cursor: pointer; }
.pa-ann-tab.is-active { background: #056e4f; border-color: #056e4f; color: #fff; }
.pa-media-grid, .pa-ucapan-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
.pa-video-card, .pa-ucapan-card { border: 1px solid #d5e6dc; border-radius: 12px; overflow: hidden; background: #f8fbf9; display: flex; flex-direction: column; }
.pa-video-embed { position: relative; aspect-ratio: 16 / 9; background: #022c22; }
.pa-video-embed iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
.pa-video-link-box { display: flex; align-items: center; justify-content: center; min-height: 120px; background: #043927; color: #E5C158 !important; font-weight: 800; text-decoration: none; }
.pa-video-body { padding: 10px 12px; }
.pa-video-body strong { display: block; font-size: 13.5px; color: #043927; }
.pa-video-body p { margin: 4px 0 0; font-size: 12px; color: #475569; }
.pa-ucapan-card { padding: 14px; gap: 8px; border-left: 4px solid #056e4f; }
.pa-ucapan-card.is-duka { border-left-color: #334155; background: #f1f5f9; }
.pa-ucapan-badge { align-self: flex-start; padding: 2px 9px; border-radius: 999px; background: #ecfdf5; color: #043927; font-size: 11px; font-weight: 800; }
.pa-ucapan-card.is-duka .pa-ucapan-badge { background: #e2e8f0; color: #1e293b; }
.pa-ucapan-img { width: 100%; max-height: 150px; object-fit: cover; border-radius: 8px; }
.pa-ucapan-card strong { font-size: 14px; color: #0f172a; }
.pa-ucapan-card p { margin: 0; font-size: 12.5px; color: #475569; line-height: 1.45; }
.pa-ucapan-card small { font-size: 11.5px; color: #64748b; font-weight: 600; }
.pa-custom-body { font-size: 13.5px; line-height: 1.6; color: #334155; }
.pa-peg-detail-btn {
    inline-size: 100%;
    padding: 9px 14px;
    border-radius: 10px;
    border: 1px solid rgba(5, 110, 79, 0.28);
    background: #f3faf6;
    color: #043927;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    transition: background-color 0.18s ease, color 0.18s ease, border-color 0.18s ease;
}
.pa-peg-detail-btn:hover,
.pa-peg-detail-btn:focus-visible { background: #056e4f; color: #ffffff; border-color: #056e4f; }
dialog.pa-peg-dlg { border: 1px solid #cbd5e1; border-block-start: 4px solid var(--pa-gold, #C9A227); border-radius: 18px; padding: 0; inline-size: min(540px, 94vw); max-block-size: 86dvh; box-shadow: 0 24px 64px rgba(2, 44, 34, 0.34); background: #fff; color: #0f172a; }
dialog.pa-peg-dlg[open] { display: flex; flex-direction: column; }
dialog.pa-peg-dlg:modal { overscroll-behavior: contain; }
dialog.pa-peg-dlg::backdrop { background: rgba(2, 44, 34, 0.56); backdrop-filter: blur(3px); overflow: hidden; overscroll-behavior: contain; }
.pa-peg-dlg-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 20px; background: linear-gradient(135deg, #022c22, #056e4f); color: #fff; }
.pa-peg-dlg-head h1 { margin: 0 !important; font-size: 16.5px !important; font-weight: 800 !important; color: #fff !important; border: 0 !important; padding: 0 !important; line-height: 1.35 !important; }
.pa-peg-dlg-close { inline-size: 32px; block-size: 32px; border-radius: 9px; border: 1px solid rgba(255,255,255,.3); background: rgba(255,255,255,.12); color: #fff; cursor: pointer; font-weight: 800; flex-shrink: 0; }
.pa-peg-dlg-body { padding: 20px; overflow-y: auto; scrollbar-gutter: stable; display: flex; flex-direction: column; gap: 14px; font-size: 13.5px; }
.pa-peg-dlg-row { display: flex; align-items: center; gap: 16px; }
.pa-peg-dlg-avatar { inline-size: 74px; block-size: 74px; aspect-ratio: 1 / 1; border-radius: 16px; object-fit: cover; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; background: linear-gradient(135deg, #022c22, #056e4f); color: #E5C158; font-weight: 900; font-size: 24px; border: 2px solid rgba(201, 162, 39, 0.45); box-shadow: 0 6px 16px rgba(2, 44, 34, 0.16); }
.pa-peg-dlg-avatar.is-zoomable { cursor: zoom-in; position: relative; transition: transform 0.16s ease, box-shadow 0.16s ease; }
.pa-peg-dlg-avatar.is-zoomable:hover,
.pa-peg-dlg-avatar.is-zoomable:focus-visible { transform: scale(1.04); box-shadow: 0 10px 22px rgba(2, 44, 34, 0.28); outline: 2px solid var(--pa-gold, #C9A227); outline-offset: 2px; }
.pa-peg-dlg-kv { display: grid; grid-template-columns: minmax(115px, 140px) minmax(0, 1fr); gap: 8px 14px; font-size: 13px; border-block-start: 1px solid #e2e8f0; padding-block-start: 14px; margin: 0; }
.pa-peg-dlg-kv dt { font-weight: 700; color: #475569; }
.pa-peg-dlg-kv dd { margin: 0; color: #0f172a; font-variant-numeric: tabular-nums; overflow-wrap: break-word; }
.pa-peg-lhkpn-pill {
    display: inline-flex;
    align-items: center;
    padding: 2px 9px;
    border-radius: 999px;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #043927;
    font-size: 11px;
    font-weight: 800;
}
.pa-peg-dlg-ol {
    margin: 0;
    padding-left: 18px;
    display: flex;
    flex-direction: column;
    gap: 4px;
    line-height: 1.45;
}
/* Modal Terpadu Pratinjau Relaas & Panggilan Ghaib (Lintas Tema, Responsive & Dark Mode) */
.pa-ann-relaas-cta {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    margin-top: 8px;
    padding: 4px 10px;
    border-radius: 999px;
    border: 1px solid #056e4f;
    background: #ecfdf5;
    color: #043927;
    font-size: 11.5px;
    font-weight: 800;
    transition: background-color 160ms cubic-bezier(0.23, 1, 0.32, 1), color 160ms cubic-bezier(0.23, 1, 0.32, 1), transform 140ms cubic-bezier(0.23, 1, 0.32, 1);
}
.pa-ann-spotlight a:hover .pa-ann-relaas-cta { background: #056e4f; color: #ffffff; }
.pa-relaas-case-btn {
    padding: 0;
    border: 0;
    background: transparent;
    color: #043927;
    text-align: left;
    font: inherit;
    font-weight: 800;
    cursor: pointer;
    text-decoration: underline;
    text-decoration-color: rgba(5, 110, 79, 0.32);
    text-underline-offset: 2px;
    transition: color 140ms ease, text-decoration-color 140ms ease;
}
.pa-relaas-case-btn:hover { color: #056e4f; text-decoration-color: #056e4f; }
.pa-ghaib-prev-btn,
.pa-relaas-dl-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    min-height: 30px;
    padding: 4px 10px;
    border-radius: 8px;
    font-size: 11.5px;
    font-weight: 800;
    line-height: 1.2;
    text-decoration: none !important;
    cursor: pointer;
    transition: background-color 160ms cubic-bezier(0.23, 1, 0.32, 1), border-color 160ms cubic-bezier(0.23, 1, 0.32, 1), color 160ms cubic-bezier(0.23, 1, 0.32, 1), transform 140ms cubic-bezier(0.23, 1, 0.32, 1);
}
.pa-ghaib-prev-btn {
    border: 1px solid #056e4f;
    background: #ecfdf5;
    color: #043927;
}
.pa-ghaib-prev-btn:hover { background: #056e4f; color: #ffffff; }
.pa-relaas-dl-btn {
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a !important;
}
.pa-relaas-dl-btn:hover { border-color: #056e4f; color: #043927 !important; background: #f4faf7; }
.pa-ghaib-prev-btn:active,
.pa-relaas-dl-btn:active,
.pa-relaas-ext-btn:active,
.pa-relaas-inline-btn:active,
.pa-relaas-close:active,
.pa-relaas-foot-close:active { transform: scale(0.97); }
dialog.pa-relaas-dlg {
    position: fixed;
    inset: 0;
    margin: auto !important;
    padding: 0 !important;
    border: 1px solid #cbd5e1;
    border-block-start: 4px solid var(--pa-gold, #C9A227);
    border-radius: 16px;
    width: min(940px, 94vw) !important;
    max-width: 94vw !important;
    height: min(86dvh, 800px);
    max-height: calc(100dvh - 40px) !important;
    background: #ffffff;
    color: #0f172a;
    box-shadow: 0 28px 70px rgba(2, 44, 34, 0.38);
    overflow: hidden;
    opacity: 0;
    transform: scale(0.97);
    transition: opacity 200ms cubic-bezier(0.23, 1, 0.32, 1), transform 200ms cubic-bezier(0.23, 1, 0.32, 1);
}
body.admin-bar dialog.pa-relaas-dlg { max-height: calc(100dvh - 76px) !important; }
dialog.pa-relaas-dlg[open] {
    display: flex;
    flex-direction: column;
    opacity: 1;
    transform: scale(1);
}
@starting-style {
    dialog.pa-relaas-dlg[open] {
        opacity: 0;
        transform: scale(0.97);
    }
}
dialog.pa-relaas-dlg:modal { overscroll-behavior: contain; }
dialog.pa-relaas-dlg::backdrop {
    background: rgba(2, 44, 34, 0.66);
    backdrop-filter: blur(4px);
    overflow: hidden;
    overscroll-behavior: contain;
}
.pa-relaas-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 18px;
    background: linear-gradient(135deg, #022c22 0%, #056e4f 100%);
    color: #ffffff;
    flex-shrink: 0;
}
.pa-relaas-head-text { min-width: 0; display: flex; flex-direction: column; gap: 3px; }
.pa-relaas-kicker {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #E5C158;
}
.pa-relaas-title {
    font-size: clamp(14px, 1.9vw, 17px);
    font-weight: 800;
    line-height: 1.3;
    color: #ffffff;
    overflow-wrap: anywhere;
}
.pa-relaas-close {
    inline-size: 34px;
    block-size: 34px;
    border-radius: 9px;
    border: 1px solid rgba(255, 255, 255, 0.34);
    background: rgba(255, 255, 255, 0.14);
    color: #ffffff;
    font-size: 15px;
    font-weight: 800;
    cursor: pointer;
    flex-shrink: 0;
    transition: background-color 150ms ease, transform 140ms cubic-bezier(0.23, 1, 0.32, 1);
}
.pa-relaas-close:hover { background: rgba(255, 255, 255, 0.24); }
.pa-relaas-meta-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px 14px;
    padding: 10px 18px;
    background: #f4faf7;
    border-bottom: 1px solid #d5e6dc;
    flex-shrink: 0;
}
.pa-relaas-meta-item { min-width: 0; }
.pa-relaas-meta-item span { display: block; font-size: 10.5px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.02em; }
.pa-relaas-meta-item strong { display: block; font-size: 12.5px; font-weight: 700; color: #043927; overflow-wrap: anywhere; }
.pa-relaas-drive-note {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 4px 12px;
    padding: 7px 18px;
    background: #fffbeb;
    border-bottom: 1px solid #fde68a;
    color: #78350f;
    font-size: 11.5px;
    font-weight: 600;
    flex-shrink: 0;
}
.pa-relaas-drive-note[hidden] { display: none !important; }
.pa-relaas-admin-hint {
    color: #065f46;
    font-weight: 700;
}
.pa-relaas-admin-hint[hidden] { display: none !important; }
.pa-relaas-stage {
    flex: 1;
    min-height: 0;
    position: relative;
    display: flex;
    flex-direction: column;
    background: #f1f5f9;
    overflow: hidden;
}
.pa-relaas-loader {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    background: rgba(241, 245, 249, 0.92);
    color: #043927;
    font-size: 13px;
    font-weight: 700;
    z-index: 2;
}
.pa-relaas-loader[hidden] { display: none !important; }
.pa-relaas-spinner {
    width: 28px;
    height: 28px;
    border-radius: 999px;
    border: 3px solid #cbd5e1;
    border-top-color: #056e4f;
    animation: pa-relaas-spin 0.7s linear infinite;
}
@keyframes pa-relaas-spin { to { transform: rotate(360deg); } }
#pa-relaas-frame {
    width: 100%;
    height: 100%;
    flex: 1;
    border: 0;
    display: block;
    background: #f8fafc;
}
#pa-relaas-frame[hidden] { display: none !important; }
.pa-relaas-img-wrap {
    flex: 1;
    min-height: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    overflow: auto;
    background: #0f172a;
}
.pa-relaas-img-wrap[hidden] { display: none !important; }
#pa-relaas-img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    border-radius: 8px;
    box-shadow: 0 12px 32px rgba(0, 0, 0, 0.35);
}
.pa-relaas-fallback-card {
    margin: auto;
    max-width: 460px;
    padding: 24px 22px;
    text-align: center;
    background: #ffffff;
    border: 1px solid #d5e6dc;
    border-radius: 14px;
    box-shadow: 0 10px 26px -14px rgba(2, 44, 34, 0.18);
}
.pa-relaas-fallback-card[hidden] { display: none !important; }
.pa-relaas-fb-icon { font-size: 32px; line-height: 1; margin-bottom: 10px; }
.pa-relaas-fallback-card strong { display: block; font-size: 15px; font-weight: 800; color: #043927; margin-bottom: 6px; }
.pa-relaas-fallback-card p { margin: 0 0 14px; font-size: 13px; color: #475569; line-height: 1.5; }
.pa-relaas-fb-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; }
.pa-relaas-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px 12px;
    padding: 11px 18px;
    background: #ffffff;
    border-top: 1px solid #e2e8f0;
    flex-shrink: 0;
}
.pa-relaas-foot-actions { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
.pa-relaas-archive-btn {
    font-size: 12.5px;
    font-weight: 700;
    color: #056e4f !important;
    text-decoration: none !important;
}
.pa-relaas-archive-btn[hidden] { display: none !important; }
.pa-relaas-archive-btn:hover { text-decoration: underline !important; }
.pa-relaas-ext-btn,
.pa-relaas-inline-btn,
.pa-relaas-foot-close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 36px;
    padding: 6px 14px;
    border-radius: 9px;
    font-size: 12.5px;
    font-weight: 800;
    text-decoration: none !important;
    cursor: pointer;
    transition: background-color 150ms ease, border-color 150ms ease, transform 140ms cubic-bezier(0.23, 1, 0.32, 1);
}
.pa-relaas-ext-btn {
    background: #043927;
    border: 1px solid #043927;
    color: #ffffff !important;
}
.pa-relaas-ext-btn[hidden] { display: none !important; }
.pa-relaas-ext-btn:hover { background: #056e4f; border-color: #056e4f; }
.pa-relaas-inline-btn {
    background: #ecfdf5;
    border: 1px solid #056e4f;
    color: #043927;
}
.pa-relaas-inline-btn[hidden] { display: none !important; }
.pa-relaas-inline-btn:hover { background: #d1fae5; }
.pa-relaas-foot-close {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    color: #0f172a;
}
.pa-relaas-foot-close:hover { background: #e2e8f0; }
@media (max-width: 720px) {
    .pa-relaas-meta-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); padding: 9px 14px; }
    dialog.pa-relaas-dlg { width: 96vw !important; max-width: 96vw !important; height: 90dvh; border-radius: 14px; }
    .pa-relaas-head, .pa-relaas-foot { padding: 11px 14px; }
    .pa-relaas-fallback-card { margin: 16px; }
}
@media (prefers-reduced-motion: reduce) {
    dialog.pa-relaas-dlg { transition: opacity 150ms ease; transform: none; }
    .pa-relaas-spinner { animation: none; border-top-color: #043927; }
}
html[data-pa-nomotion="1"] dialog.pa-relaas-dlg { transition: none; transform: none; }
html[data-pa-nomotion="1"] .pa-relaas-spinner { animation: none; }
html[data-pa-theme="dark"] .pa-ann-relaas-cta,
html[data-pa-theme="dark"] .pa-ghaib-prev-btn { background: #183628; border-color: #34d399; color: #d1fae5; }
html[data-pa-theme="dark"] .pa-relaas-case-btn { color: #E5C158; text-decoration-color: rgba(229, 193, 88, 0.4); }
html[data-pa-theme="dark"] .pa-relaas-dl-btn { background: #13221a; border-color: #355241; color: #e6f4ee !important; }
html[data-pa-theme="dark"] dialog.pa-relaas-dlg { background: #13221a; border-color: #355241; color: #e6f4ee; }
html[data-pa-theme="dark"] .pa-relaas-meta-grid { background: #0f1d15; border-bottom-color: #284738; }
html[data-pa-theme="dark"] .pa-relaas-meta-item span { color: #94a3b8; }
html[data-pa-theme="dark"] .pa-relaas-meta-item strong { color: #E5C158; }
html[data-pa-theme="dark"] .pa-relaas-drive-note { background: #2b2109; border-bottom-color: #854d0e; color: #fde68a; }
html[data-pa-theme="dark"] .pa-relaas-admin-hint { color: #86efac; }
html[data-pa-theme="dark"] .pa-relaas-stage,
html[data-pa-theme="dark"] .pa-relaas-loader { background: #0b141a; color: #e6f4ee; }
html[data-pa-theme="dark"] .pa-relaas-fallback-card { background: #182a20; border-color: #355241; }
html[data-pa-theme="dark"] .pa-relaas-fallback-card strong { color: #E5C158; }
html[data-pa-theme="dark"] .pa-relaas-fallback-card p { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-relaas-foot { background: #0f1d15; border-top-color: #284738; }
html[data-pa-theme="dark"] .pa-relaas-archive-btn { color: #86efac !important; }
html[data-pa-theme="dark"] .pa-relaas-foot-close { background: #182a20; border-color: #355241; color: #e6f4ee; }
html[data-pa-theme="dark"] .pa-relaas-inline-btn { background: #183628; border-color: #34d399; color: #d1fae5; }
/* Coverflow 3D Pimpinan & Pegawai (Gaya Mahkamah Agung RI — Ringan & Interaktif) */
.pa-welcome-coverflow-wrap { display: flex; flex-direction: column; gap: 18px; }
.pa-cf3d-section {
    display: flex;
    flex-direction: column;
    height: 100%;
    background: #ffffff;
    border: 1px solid #e2ece6;
    border-radius: 18px;
    padding: clamp(22px, 3vw, 34px) clamp(14px, 2.5vw, 28px);
    box-shadow: 0 12px 30px -18px rgba(2, 44, 34, 0.16);
    text-align: center;
    overflow: hidden;
}
.pa-hg-narrow .pa-cf3d-section { padding: 20px 18px; }
.pa-hg-narrow .pa-cf3d-stage { margin: 8px auto 4px; padding: 6px 0 10px; }
.pa-hg-narrow .pa-cf3d-track { height: 326px; }
.pa-cf3d-head { margin-bottom: 10px; }
.pa-cf3d-title {
    margin: 0 0 6px !important;
    font-size: clamp(1.25rem, 2.4vw, 1.75rem) !important;
    font-weight: 800 !important;
    color: #0f172a !important;
    letter-spacing: -0.015em;
    text-wrap: balance;
}
.pa-cf3d-sub { margin: 0; font-size: 13px; color: #64748b; text-wrap: balance; }
.pa-cf3d-stage {
    position: relative;
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: center;
    width: 100%;
    max-width: 980px;
    margin: 14px auto 8px;
    perspective: 1200px;
    overflow: hidden;
    padding: 12px 0 18px;
    outline: none;
}
.pa-cf3d-track {
    position: relative;
    height: 356px;
    transform-style: preserve-3d;
}
.pa-cf3d-card {
    position: absolute;
    top: 50%;
    left: 50%;
    width: 224px;
    border-radius: 14px;
    overflow: hidden;
    background: #ffffff;
    border: 1px solid #d5e6dc;
    box-shadow: 0 12px 28px -12px rgba(2, 44, 34, 0.24);
    transition: transform 0.44s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.36s ease, box-shadow 0.32s ease, border-color 0.25s ease;
    transform-origin: center center;
}
.pa-cf3d-card-hit {
    display: flex;
    flex-direction: column;
    width: 100%;
    padding: 0;
    border: 0;
    background: transparent;
    cursor: pointer;
    text-align: center;
    font: inherit;
}
.pa-cf3d-media {
    position: relative;
    width: 100%;
    aspect-ratio: 3 / 3.7;
    background: linear-gradient(155deg, #033022 0%, #056e4f 100%);
    overflow: hidden;
}
.pa-cf3d-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center top;
    display: block;
    transition: transform 0.35s ease;
}
.pa-cf3d-ph {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #E5C158;
    font-size: 46px;
    font-weight: 900;
    letter-spacing: 0.04em;
}
.pa-cf3d-plate {
    background: #ffffff;
    max-height: 0;
    opacity: 0;
    overflow: hidden;
    padding: 0 14px;
    transition: max-height 0.3s ease, opacity 0.25s ease, padding 0.3s ease;
}
.pa-cf3d-card[data-cf-pos="0"] {
    transform: translate(-50%, -50%) translate3d(0, 0, 0) scale(1);
    z-index: 5;
    opacity: 1;
    border-color: rgba(201, 162, 39, 0.72);
    box-shadow: 0 20px 44px -14px rgba(2, 44, 34, 0.34);
}
.pa-cf3d-card[data-cf-pos="0"] .pa-cf3d-plate {
    max-height: 96px;
    opacity: 1;
    padding: 11px 14px 13px;
}
.pa-cf3d-card[data-cf-pos="0"]:hover .pa-cf3d-media img {
    transform: scale(1.04);
}
.pa-cf3d-name {
    display: block;
    font-size: 13.5px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.3;
    overflow: hidden;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}
.pa-cf3d-role {
    display: block;
    margin-top: 3px;
    font-size: 11.5px;
    font-weight: 600;
    color: #64748b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.pa-cf3d-card[data-cf-pos="-1"] {
    transform: translate(-50%, -50%) translate3d(-86%, 0, -90px) rotateY(18deg) scale(0.88);
    z-index: 4;
    opacity: 0.94;
}
.pa-cf3d-card[data-cf-pos="1"] {
    transform: translate(-50%, -50%) translate3d(86%, 0, -90px) rotateY(-18deg) scale(0.88);
    z-index: 4;
    opacity: 0.94;
}
.pa-cf3d-card[data-cf-pos="-2"] {
    transform: translate(-50%, -50%) translate3d(-162%, 0, -180px) rotateY(24deg) scale(0.76);
    z-index: 3;
    opacity: 0.84;
}
.pa-cf3d-card[data-cf-pos="2"] {
    transform: translate(-50%, -50%) translate3d(162%, 0, -180px) rotateY(-24deg) scale(0.76);
    z-index: 3;
    opacity: 0.84;
}
.pa-cf3d-card[data-cf-pos="-1"]:hover,
.pa-cf3d-card[data-cf-pos="1"]:hover,
.pa-cf3d-card[data-cf-pos="-2"]:hover,
.pa-cf3d-card[data-cf-pos="2"]:hover {
    opacity: 1;
    border-color: #C9A227;
}
.pa-cf3d-card[data-cf-pos="-off"] {
    transform: translate(-50%, -50%) translate3d(-220%, 0, -260px) scale(0.6);
    z-index: 1;
    opacity: 0;
    pointer-events: none;
}
.pa-cf3d-card[data-cf-pos="+off"] {
    transform: translate(-50%, -50%) translate3d(220%, 0, -260px) scale(0.6);
    z-index: 1;
    opacity: 0;
    pointer-events: none;
}
.pa-cf3d-footer { display: flex; flex-direction: column; align-items: center; gap: 10px; margin-top: auto; padding-top: 8px; }
.pa-cf3d-controls { display: inline-flex; align-items: center; gap: 12px; }
.pa-cf3d-nav {
    width: 40px !important;
    height: 40px !important;
    min-width: 0 !important;
    padding: 0 !important;
    line-height: 1 !important;
    border-radius: 50% !important;
    border: 0 !important;
    background: linear-gradient(135deg, #c89b2b 0%, #E5C158 100%) !important;
    color: #022c22 !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    cursor: pointer;
    box-shadow: 0 6px 16px rgba(201, 162, 39, 0.34);
    transition: transform 0.16s ease, box-shadow 0.16s ease;
}
.pa-cf3d-nav svg {
    width: 16px !important;
    height: 16px !important;
    min-width: 16px !important;
    display: block !important;
    flex-shrink: 0 !important;
    stroke: #022c22 !important;
    color: #022c22 !important;
}
.pa-cf3d-nav:hover,
.pa-cf3d-nav:focus-visible {
    transform: scale(1.07);
    box-shadow: 0 10px 22px rgba(201, 162, 39, 0.45);
}
.pa-cf3d-counter {
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    font-variant-numeric: tabular-nums;
    min-width: 48px;
}
.pa-cf3d-actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 10px 18px; }
.pa-cf3d-open-detail {
    background: transparent;
    border: 1px solid #d5e6dc;
    border-radius: 999px;
    padding: 5px 13px;
    font-size: 12px;
    font-weight: 700;
    color: #056e4f;
    cursor: pointer;
    transition: background-color 0.16s ease, color 0.16s ease, border-color 0.16s ease;
}
.pa-cf3d-open-detail:hover { background: #ecfdf5; border-color: #056e4f; }
.pa-cf3d-all-link { font-size: 12px; font-weight: 700; color: #056e4f !important; text-decoration: none !important; }
.pa-cf3d-all-link:hover { text-decoration: underline !important; }
.pa-cf3d-section.is-compact { padding: 20px 16px; }
.pa-cf3d-section.is-compact .pa-cf3d-title { font-size: clamp(1.08rem, 1.75vw, 1.32rem) !important; }
.pa-cf3d-section.is-compact .pa-cf3d-stage { max-width: 100%; margin: 8px auto 4px; padding: 8px 0 12px; }
.pa-cf3d-section.is-compact .pa-cf3d-track { height: 292px; }
.pa-cf3d-section.is-compact .pa-cf3d-card { width: 172px; }
.pa-cf3d-section.is-compact .pa-cf3d-card[data-cf-pos="-2"] { transform: translate(-50%, -50%) translate3d(-118%, 0, -140px) scale(0.68); opacity: 0.34; }
.pa-cf3d-section.is-compact .pa-cf3d-card[data-cf-pos="2"] { transform: translate(-50%, -50%) translate3d(118%, 0, -140px) scale(0.68); opacity: 0.34; }
.pa-cf3d-section.is-compact .pa-cf3d-card[data-cf-pos="-1"] { transform: translate(-50%, -50%) translate3d(-72%, 0, -80px) rotateY(16deg) scale(0.82); }
.pa-cf3d-section.is-compact .pa-cf3d-card[data-cf-pos="1"] { transform: translate(-50%, -50%) translate3d(72%, 0, -80px) rotateY(-16deg) scale(0.82); }
.pa-cf3d-section.is-single .pa-cf3d-role,
.pa-cf3d-section.is-compact .pa-cf3d-role {
    white-space: normal;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    line-height: 1.35;
}
.pa-cf3d-section.is-single .pa-cf3d-stage { padding: 10px 0 12px; perspective: none; overflow: visible; }
.pa-cf3d-section.is-single .pa-cf3d-track { height: auto; display: flex; justify-content: center; align-items: center; }
.pa-cf3d-section.is-single .pa-cf3d-card[data-cf-pos="0"] {
    position: relative;
    top: auto;
    left: auto;
    transform: none;
    width: min(226px, 100%);
    border-radius: 16px;
    border: 1.5px solid rgba(201, 162, 39, 0.65);
    box-shadow: 0 16px 34px -16px rgba(2, 44, 34, 0.24);
}
.pa-cf3d-section.is-single .pa-cf3d-media {
    aspect-ratio: 4 / 4.35;
    background: radial-gradient(circle at 50% 25%, #f4faf7 0%, #e5f1ea 100%);
}
.pa-cf3d-section.is-single .pa-cf3d-plate {
    max-height: none;
    border-top: 1px solid #edf3ef;
    padding: 12px 14px 14px;
}
@media (max-width: 860px) {
    .pa-cf3d-track { height: 332px; }
    .pa-cf3d-card { width: 204px; }
    .pa-cf3d-card[data-cf-pos="-2"],
    .pa-cf3d-card[data-cf-pos="2"] { opacity: 0; pointer-events: none; }
    .pa-cf3d-card[data-cf-pos="-1"] { transform: translate(-50%, -50%) translate3d(-74%, 0, -80px) rotateY(16deg) scale(0.84); }
    .pa-cf3d-card[data-cf-pos="1"] { transform: translate(-50%, -50%) translate3d(74%, 0, -80px) rotateY(-16deg) scale(0.84); }
}
@media (max-width: 520px) {
    .pa-cf3d-track { height: 306px; }
    .pa-cf3d-card { width: 184px; }
    .pa-cf3d-card[data-cf-pos="-1"] { transform: translate(-50%, -50%) translate3d(-56%, 0, -70px) scale(0.78); opacity: 0.72; }
    .pa-cf3d-card[data-cf-pos="1"] { transform: translate(-50%, -50%) translate3d(56%, 0, -70px) scale(0.78); opacity: 0.72; }
}
html[data-pa-nomotion="1"] .pa-cf3d-card,
html[data-pa-nomotion="1"] .pa-cf3d-plate { transition: none !important; }
@media (prefers-reduced-motion: reduce) {
    .pa-cf3d-card, .pa-cf3d-plate, .pa-cf3d-media img { transition: none !important; }
}
html[data-pa-theme="dark"] .pa-cf3d-section { background: #14241c; border-color: #2c4637; }
html[data-pa-theme="dark"] .pa-cf3d-title { color: #E5C158 !important; }
html[data-pa-theme="dark"] .pa-cf3d-sub,
html[data-pa-theme="dark"] .pa-cf3d-counter { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-cf3d-card,
html[data-pa-theme="dark"] .pa-cf3d-plate { background: #182a20; border-color: #355241; }
html[data-pa-theme="dark"] .pa-cf3d-section.is-single .pa-cf3d-media { background: radial-gradient(circle at 50% 25%, #1e3528 0%, #122119 100%); }
html[data-pa-theme="dark"] .pa-cf3d-section.is-single .pa-cf3d-plate { border-top-color: #2c4637; }
html[data-pa-theme="dark"] .pa-cf3d-name { color: #f0fdf4; }
html[data-pa-theme="dark"] .pa-cf3d-role { color: #94a3b8; }
html[data-pa-theme="dark"] .pa-cf3d-open-detail { border-color: #355241; color: #a7f3d0; }
html[data-pa-theme="dark"] .pa-cf3d-open-detail:hover { background: #056e4f; color: #fff; }
html[data-pa-theme="dark"] .pa-cf3d-all-link { color: #E5C158 !important; }
html[data-pa-theme="dark"] .pa-peg-lhkpn-pill { background: #0f2419; border-color: #355241; color: #6ee7b7; }
html[data-pa-theme="dark"] .pa-peg-detail-btn { background: rgba(16, 185, 129, 0.12); border-color: rgba(110, 231, 183, 0.3); color: #a7f3d0; }
html[data-pa-theme="dark"] .pa-peg-detail-btn:hover,
html[data-pa-theme="dark"] .pa-peg-detail-btn:focus-visible { background: #056e4f; color: #ffffff; border-color: #10b981; }
html[data-pa-theme="dark"] .pa-peg-dlg-kv { border-block-start-color: #2c4637; }
html[data-pa-theme="dark"] .pa-grid-panel,
html[data-pa-theme="dark"] dialog.pa-peg-dlg { background: #14241c; border-color: #355241; color: #e6f4ee; }
html[data-pa-theme="dark"] .pa-gp-head { border-color: #2c4637; }
html[data-pa-theme="dark"] .pa-gp-title,
html[data-pa-theme="dark"] .pa-smk strong,
html[data-pa-theme="dark"] .pa-video-body strong,
html[data-pa-theme="dark"] .pa-ucapan-card strong { color: #E5C158 !important; }
html[data-pa-theme="dark"] .pa-smk,
html[data-pa-theme="dark"] .pa-video-card,
html[data-pa-theme="dark"] .pa-ucapan-card { background: #182a20; border-color: #355241; }
html[data-pa-theme="dark"] .pa-smk span,
html[data-pa-theme="dark"] .pa-smb-top,
html[data-pa-theme="dark"] .pa-video-body p,
html[data-pa-theme="dark"] .pa-ucapan-card p,
html[data-pa-theme="dark"] .pa-custom-body,
html[data-pa-theme="dark"] .pa-peg-dlg-kv dt,
html[data-pa-theme="dark"] .pa-peg-dlg-kv dd { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-stats-panel-foot { border-top-color: #2c4637; color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-stats-panel-foot a { color: var(--pa-gold-light, #E5C158) !important; }
html[data-pa-theme="dark"] .pa-ann-tab { background: #182a20; border-color: #355241; color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-ann-tab.is-active { background: #C9A227; border-color: #C9A227; color: #022c22; }

/* Dashboard Jadwal Sidang Modern + Live Slide SIPP di Beranda */
.pa-sched-below-fold,
.pa-sipp-slide-section {
    content-visibility: auto;
    contain-intrinsic-size: auto none auto 560px;
}
.pa-sched-hub,
.pa-sipp-card {
    background: var(--pa-surface, #ffffff);
    border: 1.5px solid #d5e6dc;
    border-top: 4px solid var(--pa-gold, #C9A227);
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 14px 34px -14px rgba(2, 44, 34, 0.22);
    text-align: left;
}
.pa-sched-head,
.pa-sipp-card-head {
    display: flex;
    flex-wrap: nowrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px 12px;
    padding: 11px 16px;
    background: linear-gradient(125deg, var(--pa-green-deep, #033022) 0%, var(--pa-green-dark, #05583f) 58%, var(--pa-green, #066c4e) 100%);
    color: #ffffff;
    border-bottom: 1px solid rgba(229, 193, 88, 0.35);
}
.pa-sched-head-left {
    display: flex;
    flex-direction: row;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px 10px;
    min-width: 0;
    flex: 1 1 auto;
}
.pa-sched-date-pill {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.22);
    color: #e6f4ee;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}
.pa-sched-title {
    margin: 0 !important;
    font-size: clamp(0.98rem, 1.45vw, 1.15rem) !important;
    font-weight: 800 !important;
    color: #ffffff !important;
    line-height: 1.25 !important;
    white-space: nowrap;
}
.pa-sched-head-right {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    flex-shrink: 0;
}
@media (max-width: 640px) {
    .pa-sched-head { flex-wrap: wrap; padding: 11px 14px; }
    .pa-sched-title { white-space: normal; font-size: 1rem !important; }
}
.pa-sched-tabs {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px;
    border-radius: 999px;
    background: rgba(2, 36, 27, 0.45);
    border: 1px solid rgba(255, 255, 255, 0.18);
}
.pa-sched-tab {
    appearance: none;
    border: 0;
    background: transparent;
    color: #d1fae5;
    padding: 6px 13px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: background-color 0.16s ease, color 0.16s ease;
}
.pa-sched-tab:hover {
    color: #ffffff;
    background: rgba(255, 255, 255, 0.1);
}
.pa-sched-tab.is-active,
.pa-sched-tab[aria-selected="true"] {
    background: #ffffff;
    color: var(--pa-green-dark, #043927);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
}
.pa-sched-agenda-panel {
    padding: 18px 20px 20px;
}
.pa-sched-kpi-strip {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 16px;
}
@media (max-width: 720px) {
    .pa-sched-kpi-strip { grid-template-columns: 1fr; }
}
.pa-sched-kpi {
    padding: 11px 14px;
    border-radius: 12px;
    background: #f4faf7;
    border: 1px solid #d5e6dc;
    border-left: 3.5px solid var(--pa-gold, #C9A227);
}
.pa-sched-kpi span {
    display: block;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: #475569;
}
.pa-sched-kpi strong {
    display: block;
    margin-top: 3px;
    font-size: 14px;
    font-weight: 800;
    color: #043927;
}
.pa-sched-cards {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}
@media (max-width: 920px) {
    .pa-sched-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 580px) {
    .pa-sched-cards { grid-template-columns: 1fr; }
}
.pa-sched-item {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 13px 14px;
    border-radius: 12px;
    background: #ffffff;
    border: 1px solid #d5e6dc;
    box-shadow: 0 3px 10px rgba(4, 57, 39, 0.04);
}
.pa-sched-item-top {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.pa-sched-time {
    display: inline-flex;
    align-items: center;
    padding: 2px 9px;
    border-radius: 999px;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #043927;
    font-size: 11.5px;
    font-weight: 800;
}
.pa-sched-room {
    font-size: 11.5px;
    font-weight: 700;
    color: #6e5204;
    background: #fef9c3;
    border: 1px solid #fde047;
    padding: 2px 8px;
    border-radius: 999px;
}
.pa-sched-case {
    font-size: 14px;
    font-weight: 800;
    color: #043927;
    word-break: break-word;
}
.pa-sched-agenda {
    font-size: 12.5px;
    color: #475569;
    line-height: 1.4;
}
.pa-sched-empty {
    margin: 0;
    padding: 14px 16px;
    border-radius: 10px;
    background: #f8fbf9;
    border: 1px dashed #cbd5e1;
    color: #475569;
    font-size: 13px;
}
.pa-sched-foot-links {
    display: inline-flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}
html[data-pa-theme="dark"] .pa-sched-hub {
    background: #14241c;
    border-color: #355241;
}
html[data-pa-theme="dark"] .pa-sched-kpi,
html[data-pa-theme="dark"] .pa-sched-item {
    background: #182a20;
    border-color: #355241;
}
html[data-pa-theme="dark"] .pa-sched-kpi span,
html[data-pa-theme="dark"] .pa-sched-agenda,
html[data-pa-theme="dark"] .pa-sched-empty {
    color: #cbd5e1;
}
html[data-pa-theme="dark"] .pa-sched-kpi strong,
html[data-pa-theme="dark"] .pa-sched-case {
    color: #E5C158;
}
html[data-pa-theme="dark"] .pa-sched-time {
    background: #0d2a1f;
    border-color: #1f5c44;
    color: #6ee7b7;
}
html[data-pa-theme="dark"] .pa-sched-room {
    background: #2b2310;
    border-color: #5c4818;
    color: #fde68a;
}
html[data-pa-theme="dark"] .pa-sched-empty {
    background: #101e17;
    border-color: #355241;
}
.pa-sipp-head-left {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}
.pa-sipp-live-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 999px;
    background: rgba(201, 162, 39, 0.18);
    border: 1px solid rgba(229, 193, 88, 0.62);
    color: #E5C158;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    white-space: nowrap;
}
.pa-sipp-live-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #4ade80;
    box-shadow: 0 0 0 3px rgba(74, 222, 128, 0.28);
    flex-shrink: 0;
}
.pa-sipp-head-title {
    margin: 0 !important;
    font-size: 15px !important;
    font-weight: 800 !important;
    color: #ffffff !important;
    line-height: 1.3 !important;
}
.pa-sipp-head-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.pa-sipp-btn-sec {
    display: inline-flex;
    align-items: center;
    padding: 7px 13px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.28);
    color: #ffffff !important;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none !important;
    transition: background-color 0.16s ease, border-color 0.16s ease;
}
.pa-sipp-btn-sec:hover,
.pa-sipp-btn-sec:focus-visible {
    background: rgba(255, 255, 255, 0.22);
    border-color: rgba(229, 193, 88, 0.72);
}
.pa-sipp-btn-open {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 13px;
    border-radius: 999px;
    background: linear-gradient(135deg, #C9A227 0%, #E5C158 100%);
    color: #022c22 !important;
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
    flex-shrink: 0;
    text-decoration: none !important;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
    transition: transform 0.16s ease, filter 0.16s ease;
}
.pa-sipp-btn-open:hover,
.pa-sipp-btn-open:focus-visible {
    transform: translateY(-1px);
    filter: brightness(1.06);
}
.pa-sipp-frame-wrap {
    position: relative;
    width: 100%;
    background: #ffffff;
    color-scheme: only light;
}
.pa-sipp-frame-wrap.is-scaled {
    overflow: hidden;
}
.pa-sipp-frame-wrap.is-scaled .pa-sipp-frame {
    transform-origin: top left;
    max-width: none !important;
    min-height: 0 !important;
}
.pa-sipp-frame {
    display: block;
    width: 100%;
    min-height: 300px;
    border: 0;
    background: #ffffff;
    color-scheme: only light;
}
.pa-sipp-facade {
    position: absolute;
    inset: 0;
    z-index: 3;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: linear-gradient(155deg, #f4faf7 0%, #ffffff 55%, #ecfdf5 100%);
    text-align: center;
    transition: opacity 0.24s ease;
}
.pa-sipp-facade[hidden] {
    display: none !important;
}
.pa-sipp-facade-inner {
    max-width: 380px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
}
.pa-sipp-facade-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 11px;
    border-radius: 999px;
    background: #043927;
    color: #E5C158;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.04em;
}
.pa-sipp-facade-inner strong {
    font-size: 15px;
    color: #043927;
}
.pa-sipp-facade-inner p {
    margin: 0;
    font-size: 12.5px;
    line-height: 1.5;
    color: #475569;
}
.pa-sipp-facade-btn {
    margin-top: 4px;
    padding: 9px 18px;
    border-radius: 999px;
    border: 0;
    background: linear-gradient(135deg, #043927 0%, #056e4f 100%);
    color: #ffffff;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 6px 16px rgba(4, 57, 39, 0.2);
}
.pa-sipp-facade-btn:hover,
.pa-sipp-facade-btn:focus-visible {
    filter: brightness(1.08);
}
@media (max-width: 640px) {
    .pa-sipp-frame-wrap:not(.is-scaled) .pa-sipp-frame {
        min-height: 250px !important;
        max-height: 360px !important;
    }
}
.pa-sipp-card-foot {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 10px 20px;
    background: #f8fbf9;
    border-top: 1px solid #d5e6dc;
    font-size: 12px;
    color: #475569;
}
.pa-sipp-card-foot a {
    color: #056e4f !important;
    font-weight: 700;
    text-decoration: none !important;
}
.pa-sipp-card-foot a:hover,
.pa-sipp-card-foot a:focus-visible {
    text-decoration: underline !important;
}
html[data-pa-theme="dark"] .pa-sipp-card {
    background: #14241c;
    border-color: #355241;
}
html[data-pa-theme="dark"] .pa-sipp-card-foot {
    background: #101e17;
    border-top-color: #2c4637;
    color: #cbd5e1;
}
html[data-pa-theme="dark"] .pa-sipp-card-foot strong {
    color: #e6f4ee;
}
html[data-pa-theme="dark"] .pa-sipp-card-foot a {
    color: #E5C158 !important;
}
@media (max-width: 640px) {
    .pa-sipp-card-head { padding: 12px 14px; }
    .pa-sipp-card-foot { padding: 10px 14px; }
}

/* Strip Tenang Access CCTV Online (ACO) Badilag di Bagian Bawah Halaman */
.pa-aco-banner {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px 16px;
    padding: 10px 18px;
    margin: 22px 0 0;
    border-radius: 12px;
    background: #f8fbf9;
    border: 1px solid #d5e6dc;
    box-shadow: none;
    text-align: left;
    transition: border-color 0.16s ease, background-color 0.16s ease;
}
.pa-aco-banner:hover,
.pa-aco-banner:focus-within { border-color: #9ec5b3; background: #f2f9f5; }
.pa-aco-main {
    display: inline-flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    min-width: 0;
    flex: 1 1 280px;
}
.pa-aco-dot { width: 7px; height: 7px; border-radius: 50%; background: #16a34a; flex-shrink: 0; }
.pa-aco-ico { width: 15px; height: 15px; color: #056e4f; flex-shrink: 0; }
.pa-aco-text { font-size: 12.5px; line-height: 1.45; color: #334155; }
.pa-aco-text strong { color: #043927; font-weight: 700; }
.pa-aco-sep { color: #94a3b8; margin: 0 2px; }
.pa-aco-desc { color: #64748b; }
.pa-aco-btn {
    display: inline-flex;
    align-items: center;
    padding: 5px 13px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #056e4f !important;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none !important;
    white-space: nowrap;
    transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
}
.pa-aco-btn:hover,
.pa-aco-btn:focus-visible { background: #ecfdf5; border-color: #056e4f; color: #043927 !important; }
html[data-pa-theme="dark"] .pa-aco-banner { background: #111e18; border-color: #264234; }
html[data-pa-theme="dark"] .pa-aco-banner:hover,
html[data-pa-theme="dark"] .pa-aco-banner:focus-within { background: #15251e; border-color: #3a6651; }
html[data-pa-theme="dark"] .pa-aco-ico { color: #E5C158; }
html[data-pa-theme="dark"] .pa-aco-text { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-aco-text strong { color: #e6f4ee; }
html[data-pa-theme="dark"] .pa-aco-desc { color: #94a3b8; }
html[data-pa-theme="dark"] .pa-aco-btn { background: #162a21; border-color: #2f5241; color: #E5C158 !important; }
html[data-pa-theme="dark"] .pa-aco-btn:hover,
html[data-pa-theme="dark"] .pa-aco-btn:focus-visible { background: #1e382b; border-color: #E5C158; }
.pa-welcome-card { padding: 22px; border-radius: 16px; background: #f4faf7; border: 1.5px solid #d5e6dc; border-left: 5px solid var(--pa-green, #056e4f); transition: transform 0.18s ease, border-color 0.18s ease; }
.pa-welcome-card:hover { transform: translateY(-2px); border-color: var(--pa-gold, #C9A227); }
.pa-wc-kicker { display: inline-block; padding: 3px 10px; border-radius: 999px; background: var(--pa-green, #056e4f); color: #fff; font-size: 11px; font-weight: 800; margin-bottom: 10px; }
.pa-wc-profile { display: flex; align-items: center; gap: 14px; margin-bottom: 12px; }
.pa-wc-photo { position: relative; z-index: 2; width: 72px; height: 84px; border-radius: 12px; object-fit: cover; border: 2px solid var(--pa-gold, #C9A227); background: var(--pa-green-dark, #043927); flex-shrink: 0; box-shadow: 0 6px 16px rgba(2, 44, 34, 0.15); transform-origin: center center; transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s ease, border-color 0.25s ease; }
.pa-welcome-card:hover .pa-wc-photo { transform: scale(1.08); }
.pa-wc-photo:hover,
.pa-wc-photo:focus-visible { transform: scale(1.22); border-color: var(--pa-gold-light, #E5C158); box-shadow: 0 14px 28px rgba(2, 44, 34, 0.28); z-index: 8; }
.pa-wc-headtext { min-width: 0; flex: 1 1 0%; }
.pa-welcome-card h3 { margin: 0 0 3px; color: var(--pa-green-dark, #043927); font-size: 1.12rem; font-weight: 800; }
.pa-wc-role { display: block; font-size: 12px; font-weight: 700; color: var(--pa-green, #056e4f); }
.pa-wc-motto { margin: 4px 0 0; font-size: 12px; font-style: italic; color: #6e5204; }
.pa-wc-body { margin: 0 0 14px; color: #334155; font-size: 0.92rem; line-height: 1.6; }
.pa-wc-links { display: flex; flex-wrap: wrap; gap: 8px; }
.pa-wc-links a { padding: 6px 12px; border-radius: 8px; background: #ffffff; border: 1px solid var(--pa-green, #056e4f); color: var(--pa-green-dark, #043927) !important; font-size: 12px; font-weight: 700; text-decoration: none !important; transition: background-color 0.15s ease, color 0.15s ease; }
.pa-wc-links a:hover { background: var(--pa-green, #056e4f); color: #ffffff !important; }
.pa-maklumat-card { padding: 22px; border-radius: 16px; background: linear-gradient(155deg, var(--pa-green-dark, #043927) 0%, var(--pa-green, #056e4f) 100%); border: 1.5px solid var(--pa-gold, #C9A227); color: #ffffff; transition: transform 0.18s ease; }
.pa-maklumat-card:hover { transform: translateY(-2px); }
.pa-mk-kicker { display: inline-block; padding: 3px 10px; border-radius: 999px; background: rgba(229, 193, 88, 0.18); border: 1px solid var(--pa-gold, #C9A227); color: var(--pa-gold-light, #E5C158); font-size: 11px; font-weight: 800; margin-bottom: 8px; }
.pa-maklumat-card h3 { margin: 0 0 8px; color: #fff; font-size: 1.15rem; font-weight: 800; }
.pa-mk-quote { margin: 0 0 12px; color: #e6f4ee; font-size: 12.5px; line-height: 1.55; font-style: italic; }
.pa-mk-hours { list-style: none; margin: 0 0 12px; padding: 10px 12px; border-radius: 10px; background: rgba(0, 0, 0, 0.18); font-size: 12.5px; line-height: 1.65; }
.pa-mk-btn { color: var(--pa-gold-light, #E5C158) !important; font-size: 12.5px; font-weight: 800; text-decoration: none !important; }
.pa-mk-btn:hover { text-decoration: underline !important; }
.pa-zi-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; align-items: stretch; }
@media (max-width: 960px) { .pa-zi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 520px) { .pa-zi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.pa-zi-card { position: relative; z-index: 1; display: flex; flex-direction: column; justify-content: center; align-items: center; padding: 18px 12px; border-radius: 12px; background: linear-gradient(135deg, var(--pa-green, #056e4f) 0%, var(--pa-green-dark, #043927) 100%); border: 1.5px solid var(--pa-gold, #C9A227); color: #fff !important; text-decoration: none !important; box-shadow: 0 6px 14px rgba(4, 57, 39, 0.18); transition: transform 0.2s ease, border-color 0.2s ease; }
.pa-zi-card:hover,
.pa-zi-card:focus-visible { transform: translateY(-4px); border-color: var(--pa-gold-light, #E5C158); z-index: 40; }
.pa-zi-icon { width: 36px; height: 36px; border-radius: 999px; background: rgba(255, 255, 255, 0.12); color: var(--pa-gold-light, #E5C158); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 8px; }
.pa-zi-icon svg { width: 18px; height: 18px; }
.pa-zi-area { font-size: 15px; font-weight: 800; color: var(--pa-gold-light, #E5C158); margin-bottom: 0; }
.pa-zi-desc { font-size: 11.5px; line-height: 1.32; font-weight: 700; display: flex; align-items: center; justify-content: center; text-align: center; }
.pa-news-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 16px; }
.pa-news-head > div { position: relative; }
.pa-news-all { color: #056e4f !important; font-weight: 800; font-size: 13px; text-decoration: none !important; }
.pa-news-section { container-type: inline-size; container-name: pa-news-box; }
.pa-news-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; text-align: left; }
/* Adaptasi otomatis jumlah kartu berita agar tidak meninggalkan ruang kosong (v3.1 Canopus) */
.pa-news-section[data-news-cols="auto"][data-news-count="1"] .pa-news-grid { grid-template-columns: 1fr; }
.pa-news-section[data-news-cols="auto"][data-news-count="2"] .pa-news-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
.pa-news-section[data-news-cols="auto"][data-news-count="3"] .pa-news-grid,
.pa-news-section[data-news-cols="auto"][data-news-count="6"] .pa-news-grid,
.pa-news-section[data-news-cols="auto"][data-news-count="9"] .pa-news-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
.pa-news-section[data-news-cols="auto"][data-news-count="5"] .pa-news-grid { grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 14px; }
.pa-news-section[data-news-cols="auto"][data-news-count="5"] .pa-news-card { grid-column: span 2; }
.pa-news-section[data-news-cols="auto"][data-news-count="5"] .pa-news-card:nth-child(-n+2) { grid-column: span 3; }
@media (min-width: 680px) {
    .pa-news-section[data-news-cols="auto"][data-news-count="1"] .pa-news-card {
        display: grid;
        grid-template-columns: minmax(0, 0.95fr) minmax(0, 1.05fr);
        align-items: stretch;
    }
    .pa-news-section[data-news-cols="auto"][data-news-count="1"] .pa-news-thumb {
        aspect-ratio: auto;
        min-height: 220px;
        border-bottom: 0;
        border-right: 1px solid #e2ece6;
    }
}
.pa-news-section[data-news-cols="2"] .pa-news-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.pa-news-section[data-news-cols="3"] .pa-news-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
.pa-news-section[data-news-cols="4"] .pa-news-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
@container pa-news-box (max-width: 820px) {
    .pa-news-section .pa-news-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
    .pa-news-section[data-news-cols="auto"][data-news-count="5"] .pa-news-card,
    .pa-news-section[data-news-cols="auto"][data-news-count="5"] .pa-news-card:nth-child(-n+2) { grid-column: auto; }
}
@container pa-news-box (max-width: 500px) {
    .pa-news-section .pa-news-grid { grid-template-columns: 1fr !important; }
}
@media (max-width: 1080px) { .pa-news-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 640px) { .pa-news-grid { grid-template-columns: 1fr; } }
.pa-news-card { display: flex; flex-direction: column; padding: 0; border-radius: 14px; background: #ffffff; border: 1px solid #d5e6dc; box-shadow: 0 4px 14px rgba(4, 57, 39, 0.05); contain: layout style; transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.2s ease, box-shadow 0.24s ease; overflow: hidden; }
.pa-news-card:hover,
.pa-news-card:focus-within { transform: translateY(-2px); border-color: #C9A227; box-shadow: 0 12px 26px -10px rgba(4, 57, 39, 0.2); }
.pa-news-thumb { display: block; aspect-ratio: 16 / 10; border-radius: 0; overflow: hidden; background: linear-gradient(135deg, #e7f4ee 0%, #fef9e7 100%); border-bottom: 1px solid #e2ece6; }
.pa-news-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.36s cubic-bezier(0.22, 1, 0.36, 1); }
.pa-news-card:hover .pa-news-thumb img { transform: scale(1.04); }
.pa-news-thumb-ph { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: #056e4f; opacity: 0.65; }
.pa-news-body { padding: 14px 16px 16px; display: flex; flex-direction: column; flex: 1; justify-content: space-between; gap: 7px; }
.pa-news-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.pa-news-cat-pill { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; background: #ecfdf5; border: 1px solid #bfe3d1; color: #056e4f; font-size: 10.5px; font-weight: 800; letter-spacing: 0.02em; }
.pa-news-date { font-size: 11.5px; font-weight: 700; color: #6e5204; }
.pa-news-card h3 { margin: 0; font-size: 14.5px; line-height: 1.4; color: #043927 !important; font-weight: 800 !important; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
.pa-news-card h3 a { color: #043927 !important; text-decoration: none !important; }
.pa-news-card h3 a:hover { color: #056e4f !important; }
.pa-news-card p { margin: 0; font-size: 12.5px; line-height: 1.5; color: #4b5563; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
.pa-news-more { color: #056e4f !important; font-size: 12px; font-weight: 800; text-decoration: none !important; }
.pa-news-card[hidden] { display: none !important; }
.pa-news-empty-note { padding: 14px 16px; border-radius: 10px; background: #f8fafc; border: 1px dashed #cbd5e1; color: #64748b; font-size: 12.5px; text-align: center; }
.pa-news-foot-more { margin-top: 10px; text-align: right; }
.pa-cat-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin: 0 0 14px; }
.pa-cat-tab-btn { padding: 6px 13px; border-radius: 999px; border: 1px solid #cbd5e1; background: #ffffff; color: #043927; font-size: 12px; font-weight: 700; cursor: pointer; transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease, box-shadow 150ms ease, transform 120ms cubic-bezier(0.23, 1, 0.32, 1); }
.pa-cat-tab-btn:active { transform: scale(0.97); }
.pa-cat-tab-btn:hover { border-color: #056e4f; background: #ecfdf5; }
.pa-cat-tab-btn.is-active { background: #056e4f; border-color: #056e4f; color: #ffffff; }
html[data-pa-theme="dark"] .pa-cat-tab-btn { background: #14241c; border-color: #2c4c3b; color: #d1fae5; }
html[data-pa-theme="dark"] .pa-cat-tab-btn.is-active { background: #E5C158; border-color: #E5C158; color: #022c22; }
/* Layout List Ringkas (cocok untuk Sidebar Widget & Kolom Sempit) */
.pa-news-layout-list .pa-news-grid { display: flex; flex-direction: column; gap: 10px; grid-template-columns: 1fr !important; }
.pa-news-layout-list .pa-news-card { display: grid; grid-template-columns: 96px minmax(0, 1fr); align-items: stretch; border-radius: 12px; }
.pa-news-layout-list .pa-news-card.is-no-thumb { grid-template-columns: 1fr; }
.pa-news-layout-list .pa-news-thumb { width: 96px; height: 100%; min-height: 78px; max-height: none; aspect-ratio: auto; border-bottom: 0; border-right: 1px solid #e2ece6; }
.pa-news-layout-list .pa-news-body { padding: 10px 12px; gap: 4px; }
.pa-news-layout-list .pa-news-card h3 { font-size: 13.5px; line-height: 1.38; -webkit-line-clamp: 2; }
.pa-news-layout-list .pa-news-card p { font-size: 12px; -webkit-line-clamp: 2; }
.widget .pa-news-section .pa-news-head { margin-bottom: 10px; }
.widget .pa-news-section .pa-starter-heading { font-size: 15px; }
.widget .pa-news-layout-list .pa-news-card { grid-template-columns: 74px minmax(0, 1fr); }
.widget .pa-news-layout-list .pa-news-thumb { width: 74px; min-height: 64px; }
html[data-pa-theme="dark"] .pa-news-cat-pill { background: #142a1f; border-color: #2c4c3b; color: #6ee7b7; }
html[data-pa-theme="dark"] .pa-news-empty-note { background: #13221a; border-color: #2c4c3b; color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-news-layout-list .pa-news-thumb { border-right-color: #2c4637; }
/* Pengatur Ukuran & Tata Letak Berita Satker (Compact / Normal / Large / Bento / Magazine) */
.pa-news-sz-compact .pa-news-thumb { aspect-ratio: 16 / 9; max-height: 148px; }
.pa-news-sz-compact .pa-news-body { padding: 11px 13px 13px; gap: 5px; }
.pa-news-sz-compact .pa-news-card h3 { font-size: 13.5px; line-height: 1.38; -webkit-line-clamp: 2; }
.pa-news-sz-compact .pa-news-card p { font-size: 12px; line-height: 1.45; -webkit-line-clamp: 2; }
.pa-news-sz-large[data-news-cols="auto"]:not([data-news-count="3"]):not([data-news-count="1"]) .pa-news-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
.pa-news-sz-large .pa-news-thumb { aspect-ratio: 16 / 9; }
.pa-news-sz-large .pa-news-body { padding: 16px 18px 18px; gap: 8px; }
.pa-news-sz-large .pa-news-card h3 { font-size: 16px; }
.pa-hg-slot > .pa-news-section { display: flex; flex-direction: column; height: 100%; }
@media (min-width: 820px) {
    .pa-hg-slot > .pa-news-section.pa-news-layout-bento .pa-news-grid { flex: 1 1 auto; }
    .pa-news-layout-bento .pa-news-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr) !important;
        gap: 12px;
        align-items: stretch;
    }
    .pa-news-layout-bento .pa-news-card { grid-column: auto !important; }
    .pa-news-layout-bento .pa-news-card.is-bento-lead {
        grid-column: 1 / 2 !important;
        grid-row: 1 / span 3;
        display: flex;
        flex-direction: column;
    }
    .pa-news-layout-bento .pa-news-card.is-bento-lead .pa-news-body { flex: 1 1 auto; display: flex; flex-direction: column; }
    .pa-news-layout-bento .pa-news-card.is-bento-lead .pa-news-more { margin-top: auto; }
    .pa-news-layout-bento .pa-news-card.is-bento-lead .pa-news-thumb { aspect-ratio: 16 / 9; max-height: 225px; }
    .pa-news-layout-bento .pa-news-card:not(.is-bento-lead) {
        display: grid;
        grid-template-columns: 102px minmax(0, 1fr);
        align-items: center;
        border-radius: 12px;
    }
    .pa-news-layout-bento .pa-news-card:not(.is-bento-lead) .pa-news-thumb {
        width: 102px;
        height: 100%;
        min-height: 82px;
        max-height: none;
        aspect-ratio: auto;
        border-bottom: 0;
        border-right: 1px solid #e2ece6;
    }
    .pa-news-layout-bento .pa-news-card:not(.is-bento-lead) .pa-news-body { padding: 10px 12px; gap: 3px; }
    .pa-news-layout-bento .pa-news-card:not(.is-bento-lead) p { display: none; }
    .pa-news-layout-bento .pa-news-card:not(.is-bento-lead) h3 { font-size: 13px; -webkit-line-clamp: 2; }
    .pa-news-layout-magazine .pa-news-card.is-bento-lead {
        grid-column: 1 / -1 !important;
        display: grid;
        grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
        align-items: stretch;
    }
    .pa-news-layout-magazine .pa-news-card.is-bento-lead .pa-news-thumb {
        aspect-ratio: auto;
        min-height: 240px;
        border-bottom: 0;
        border-right: 1px solid #e2ece6;
    }
}
.pa-news-ino-dock {
    margin-top: 14px;
    padding: 13px 15px;
    border-radius: 14px;
    background: linear-gradient(180deg, #f6fbf8 0%, #edf6f1 100%);
    border: 1px solid #d5e6dc;
}
.pa-news-ino-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 10px;
}
.pa-news-ino-kicker {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #056e4f;
}
.pa-news-ino-more {
    font-size: 12px;
    font-weight: 700;
    color: #056e4f !important;
    text-decoration: none !important;
    white-space: nowrap;
}
.pa-news-ino-more:hover { text-decoration: underline !important; }
.pa-news-ino-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}
@media (max-width: 640px) { .pa-news-ino-grid { grid-template-columns: 1fr; } }
.pa-news-ino-chip {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 11px;
    border-radius: 10px;
    background: #ffffff;
    border: 1px solid #d5e6dc;
    text-decoration: none !important;
    transition: border-color 150ms ease, transform 150ms cubic-bezier(0.23, 1, 0.32, 1), background-color 150ms ease;
}
@media (hover: hover) and (pointer: fine) {
    .pa-news-ino-chip:hover { border-color: #056e4f; transform: translate3d(0, -1px, 0); }
}
.pa-news-ino-chip:active { transform: scale(0.98); }
.pa-news-ino-ico {
    width: 32px;
    height: 32px;
    min-width: 32px;
    border-radius: 8px;
    background: #ecfdf5;
    border: 1px solid #bbf7d0;
    color: #056e4f;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.pa-news-ino-text { display: flex; flex-direction: column; min-width: 0; }
.pa-news-ino-text strong {
    font-size: 12.2px;
    font-weight: 800;
    color: #043927;
    line-height: 1.25;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.pa-news-ino-text small {
    font-size: 10.8px;
    color: #64748b;
    line-height: 1.3;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
html[data-pa-theme="dark"] .pa-news-ino-dock { background: #13241c; border-color: #2c4637; }
html[data-pa-theme="dark"] .pa-news-ino-kicker,
html[data-pa-theme="dark"] .pa-news-ino-more { color: #6ee7b7 !important; }
html[data-pa-theme="dark"] .pa-news-ino-chip { background: #0d1c16; border-color: #2c4637; }
html[data-pa-theme="dark"] .pa-news-ino-ico { background: #173428; border-color: #2c5243; color: #E5C158; }
html[data-pa-theme="dark"] .pa-news-ino-text strong { color: #f0fdf4; }
html[data-pa-theme="dark"] .pa-news-ino-text small { color: #94a3b8; }
@media (max-width: 640px) {
    .pa-news-sz-large .pa-news-grid { grid-template-columns: 1fr !important; }
    .pa-news-sz-compact .pa-news-card { display: grid; grid-template-columns: 106px minmax(0, 1fr); align-items: stretch; }
    .pa-news-sz-compact .pa-news-thumb { width: 106px; height: 100%; min-height: 88px; max-height: none; aspect-ratio: auto; border-bottom: 0; border-right: 1px solid #e2ece6; }
    .pa-news-sz-compact .pa-news-card p { display: none; }
    .pa-news-sz-compact .pa-news-body { padding: 10px 12px; }
}
.pa-feed-thumb { position: relative; width: 42px; height: 42px; border-radius: 9px; overflow: hidden; flex-shrink: 0; background: #ecfdf5; border: 1px solid #cce6da; display: inline-flex; align-items: center; justify-content: center; }
.pa-feed-thumb img { position: relative; z-index: 2; width: 100%; height: 100%; object-fit: cover; display: block; }
.pa-feed-thumb img[hidden] { display: none !important; }
.pa-feed-thumb-fb { position: absolute; inset: 0; z-index: 1; display: inline-flex; align-items: center; justify-content: center; font-size: 15px; color: #056e4f; }
.pa-feed-thumb-fb[hidden] { display: none !important; }
.pa-feed-thumb-ph { font-size: 15px; color: #056e4f; }
.pa-image-banner-box { margin: 0; display: flex; flex-direction: column; gap: 8px; }
.pa-image-banner-box img { width: 100%; border-radius: 12px; display: block; border: 1px solid #d5e6dc; }
.pa-image-banner-box figcaption { font-size: 12.5px; color: #475569; text-align: center; }
.pa-photo-slider { position: relative; border-radius: 14px; overflow: hidden; background: #022c22; }
.pa-ps-slide { position: relative; height: var(--pa-ps-h, 360px); margin: 0; }
.pa-ps-slide[hidden] { display: none !important; }
.pa-ps-slide img { width: 100%; height: 100%; object-fit: cover; display: block; }
.pa-ps-caption { position: absolute; left: 0; right: 0; bottom: 0; padding: 22px 18px 44px; background: linear-gradient(transparent, rgba(2, 44, 34, 0.86)); color: #fff; font-weight: 700; font-size: 14px; }
.pa-dirput-scope { flex-basis: 100%; display: inline-flex; align-items: center; gap: 6px; font-size: 12px; color: #475569; cursor: pointer; }
html[data-pa-theme="dark"] .pa-feed-thumb { background: #182a20; border-color: #2c4c3b; }
html[data-pa-theme="dark"] .pa-news-thumb { background: #111e18; border-color: #2c4637; }
html[data-pa-theme="dark"] .pa-news-thumb-ph { color: #E5C158; }
html[data-pa-theme="dark"] .pa-news-card h3 { color: #f0fdf4 !important; }
html[data-pa-theme="dark"] .pa-image-banner-box figcaption,
html[data-pa-theme="dark"] .pa-dirput-scope { color: #cbd5e1; }
.pa-split-section { display: grid; grid-template-columns: 360px 1fr; gap: 20px; align-items: stretch; }
@media (max-width: 880px) { .pa-split-section { grid-template-columns: 1fr; } }
.pa-starter-survey { padding: 18px 20px; border-radius: 16px; background: linear-gradient(155deg, #065f46 0%, #044e3a 52%, #022c22 100%); border: 1.5px solid #C9A227; color: #fff; text-align: left; display: flex; flex-direction: column; justify-content: flex-start; gap: 10px; }
.pa-starter-survey .survey-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 6px; margin-bottom: 8px; font-size: 10.5px; font-weight: 800; }
.pa-starter-survey .survey-pill { padding: 3px 9px; border-radius: 999px; background: rgba(229, 193, 88, 0.18); border: 1px solid #C9A227; color: #E5C158; }
.pa-starter-survey .survey-period-badge { padding: 3px 9px; border-radius: 999px; background: #d1fae5; color: #022c22; }
.pa-starter-survey h3 { margin: 0 0 10px; color: #fff; font-size: 16.5px; font-weight: 800; }
.pa-starter-survey .survey-slide { display: none; }
.pa-starter-survey .survey-slide.is-active { display: block; }
.pa-starter-survey .survey-cards { display: flex; flex-direction: column; gap: 8px; }
.pa-starter-survey .survey-card { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; padding: 10px 12px; border-radius: 10px; background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.18); color: #fff !important; text-decoration: none !important; font-size: 12px; }
.pa-starter-survey .survey-card b { white-space: nowrap; }
.pa-starter-survey a.survey-card:hover { background: rgba(201, 162, 39, 0.22); border-color: #E5C158; }
.pa-starter-survey .survey-dots { display: flex; justify-content: center; gap: 6px; margin-top: 14px; }
.pa-starter-survey .survey-dot { padding: 5px 11px; border-radius: 999px; border: 1px solid rgba(255, 255, 255, 0.28); background: transparent; color: #fff; font-size: 11px; font-weight: 700; cursor: pointer; }
.pa-starter-survey .survey-dot.is-active { background: #E5C158; color: #022c22; border-color: #E5C158; }
.pa-hub-shortcuts { background: #f4faf7; border: 1.5px solid #d5e6dc; border-radius: 16px; padding: 20px; text-align: left; display: flex; flex-direction: column; justify-content: flex-start; gap: 12px; overflow: visible !important; }
.pa-hub-shortcuts-head { position: relative; }
.pa-hub-shortcuts-head h3 { margin: 0 0 12px; color: #043927; font-size: 1.15rem; font-weight: 800; display: inline-flex; align-items: center; gap: 8px; cursor: default; }
.pa-hub-shortcuts-head p { margin: 0; color: #4b5563; font-size: 0.88rem; }
.pa-shortcut-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
@media (max-width: 1080px) { .pa-shortcut-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 520px) { .pa-shortcut-grid { grid-template-columns: 1fr; } }
.pa-shortcut-item { position: relative; z-index: 1; display: flex; flex-direction: column; gap: 2px; padding: 12px 14px; border-radius: 10px; background: #ffffff; border: 1px solid #d5e6dc; text-decoration: none !important; transition: border-color 0.15s ease, transform 0.15s ease; }
.pa-shortcut-item:hover,
.pa-shortcut-item:focus-visible { border-color: #C9A227; transform: translateY(-2px); z-index: 95; }
.pa-shortcut-item span { font-size: 11px; font-weight: 800; color: #6e5204; text-transform: uppercase; }
.pa-shortcut-item strong { font-size: 13.5px; color: #043927; }

/* Hover-First Clean UX: Keterangan Muncul Elegan Hanya Saat Hover/Fokus (CLS = 0) */
@media (hover: hover) and (pointer: fine) and (min-width: 769px) {
    html:not([data-pa-contrast="high"]) .pa-hero-banner:not(.is-split) .pa-hero-lead {
        position: absolute;
        left: 50%;
        top: 6px;
        transform: translate(-50%, -6px);
        width: min(680px, 92%);
        margin: 0;
        padding: 9px 16px;
        border-radius: 10px;
        background: rgba(2, 44, 34, 0.94);
        border: 1px solid rgba(229, 193, 88, 0.6);
        color: #f8fafc;
        font-size: 0.85rem;
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.28);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.18s ease, transform 0.18s ease, visibility 0.18s ease;
        z-index: 30;
    }
    html:not([data-pa-contrast="high"]) .pa-hero-banner:not(.is-split) .pa-hero-title:hover + .pa-hero-lead,
    html:not([data-pa-contrast="high"]) .pa-hero-banner:not(.is-split) .pa-hero-kicker:hover ~ .pa-hero-lead {
        opacity: 1;
        visibility: visible;
        transform: translate(-50%, 0);
    }

    html:not([data-pa-contrast="high"]) .pa-starter-sub,
    html:not([data-pa-contrast="high"]) .pa-hub-shortcuts-head p {
        position: absolute;
        left: 50%;
        top: -8px;
        transform: translate(-50%, calc(-100% + 4px));
        margin: 0;
        padding: 7px 14px;
        border-radius: 9px;
        background: #022c22;
        border: 1px solid #C9A227;
        color: #f8fafc !important;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        max-width: min(560px, 90vw);
        overflow: hidden;
        text-overflow: ellipsis;
        box-shadow: 0 10px 24px rgba(2, 44, 34, 0.24);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        z-index: 120;
        transition: opacity 0.18s ease, transform 0.18s ease, visibility 0.18s ease;
    }
    html:not([data-pa-contrast="high"]) .pa-news-head .pa-starter-sub,
    html:not([data-pa-contrast="high"]) .pa-hub-shortcuts-head p {
        left: 0;
        transform: translate(0, calc(-100% + 4px));
    }
    html:not([data-pa-contrast="high"]) .pa-starter-heading:hover + .pa-starter-sub,
    html:not([data-pa-contrast="high"]) .pa-starter-heading:focus-visible + .pa-starter-sub {
        opacity: 1;
        visibility: visible;
        transform: translate(-50%, -100%);
    }
    html:not([data-pa-contrast="high"]) .pa-news-head .pa-starter-heading:hover + .pa-starter-sub,
    html:not([data-pa-contrast="high"]) .pa-news-head .pa-starter-heading:focus-visible + .pa-starter-sub,
    html:not([data-pa-contrast="high"]) .pa-hub-shortcuts-head h3:hover + p,
    html:not([data-pa-contrast="high"]) .pa-hub-shortcuts-head:focus-within p {
        opacity: 1;
        visibility: visible;
        transform: translate(0, -100%);
    }

    html:not([data-pa-contrast="high"]) .pa-service-card > span:last-child {
        position: absolute;
        left: -1.5px;
        right: -1.5px;
        top: calc(100% - 6px);
        z-index: 110;
        padding: 10px 14px 12px;
        border-radius: 0 0 14px 14px;
        background: #022c22;
        border: 1.5px solid #C9A227;
        border-top: 1px solid rgba(229, 193, 88, 0.3);
        color: #f1f5f9 !important;
        box-shadow: 0 14px 28px rgba(2, 44, 34, 0.28);
        opacity: 0;
        visibility: hidden;
        transform: translateY(-4px);
        pointer-events: none;
        transition: opacity 0.16s ease, transform 0.16s ease, visibility 0.16s ease;
    }
    html:not([data-pa-contrast="high"]) .pa-service-card:hover,
    html:not([data-pa-contrast="high"]) .pa-service-card:focus-visible {
        border-bottom-left-radius: 4px;
        border-bottom-right-radius: 4px;
    }
    html:not([data-pa-contrast="high"]) .pa-service-card:hover > span:last-child,
    html:not([data-pa-contrast="high"]) .pa-service-card:focus-visible > span:last-child {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }

    html:not([data-pa-contrast="high"]) .pa-zi-card .pa-zi-desc {
        position: absolute;
        left: 50%;
        top: auto;
        bottom: calc(100% + 10px);
        transform: translate(-50%, 4px);
        min-width: 175px;
        max-width: 220px;
        padding: 7px 10px;
        border-radius: 9px;
        background: #022c22;
        border: 1px solid #E5C158;
        color: #ffffff;
        box-shadow: 0 10px 22px rgba(0, 0, 0, 0.25);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        z-index: 120;
        transition: opacity 0.16s ease, transform 0.16s ease, visibility 0.16s ease;
    }
    html:not([data-pa-contrast="high"]) .pa-zi-grid > .pa-zi-card:first-child .pa-zi-desc {
        left: 0;
        transform: translate(0, 4px);
    }
    html:not([data-pa-contrast="high"]) .pa-zi-grid > .pa-zi-card:last-child .pa-zi-desc {
        left: auto;
        right: 0;
        transform: translate(0, 4px);
    }
    html:not([data-pa-contrast="high"]) .pa-zi-card:hover .pa-zi-desc,
    html:not([data-pa-contrast="high"]) .pa-zi-card:focus-visible .pa-zi-desc {
        opacity: 1;
        visibility: visible;
        transform: translate(-50%, 0);
    }
    html:not([data-pa-contrast="high"]) .pa-zi-grid > .pa-zi-card:first-child:hover .pa-zi-desc,
    html:not([data-pa-contrast="high"]) .pa-zi-grid > .pa-zi-card:first-child:focus-visible .pa-zi-desc,
    html:not([data-pa-contrast="high"]) .pa-zi-grid > .pa-zi-card:last-child:hover .pa-zi-desc,
    html:not([data-pa-contrast="high"]) .pa-zi-grid > .pa-zi-card:last-child:focus-visible .pa-zi-desc {
        transform: translate(0, 0);
    }

}

/* Tooltip Ringan pada Button, Topbar, & Menu Saat Disorot ([data-pa-tip]) */
#ast-desktop-header,
#ast-desktop-header .main-header-bar,
#ast-desktop-header .site-header-primary-section-right,
#ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
#ast-desktop-header .pa-nav-menu-section,
#ast-desktop-header .ast-builder-menu-1,
#ast-desktop-header .main-header-menu { overflow: visible !important; }
[data-pa-tip] { position: relative; }
@media (hover: hover) and (pointer: fine) and (min-width: 769px) {
    [data-pa-tip]::after {
        content: attr(data-pa-tip);
        position: absolute;
        left: 50%;
        bottom: calc(100% + 9px);
        transform: translate(-50%, 4px);
        width: max-content;
        max-width: 250px;
        padding: 6px 10px;
        border-radius: 8px;
        background: #022c22;
        border: 1px solid #C9A227;
        color: #ffffff;
        font-size: 11.5px;
        font-weight: 600;
        line-height: 1.35;
        text-align: center;
        white-space: normal;
        box-shadow: 0 10px 22px rgba(0, 0, 0, 0.26);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        z-index: 9998;
        transition: opacity 0.15s ease, transform 0.15s ease, visibility 0.15s ease;
    }
    .pa-shell-topbar [data-pa-tip]::after {
        bottom: auto;
        top: calc(100% + 7px);
        transform: translate(-50%, -4px);
    }
    #pa-topbar-theme-btn[data-pa-tip]::after { left: auto; right: 0; transform: translate(0, -4px); }
    #pa-aco-float[data-pa-tip]::after { left: auto; right: 8px; transform: translate(0, 4px); }
    #pa-btn-top[data-pa-tip]::after,
    .pa-news-all[data-pa-tip]::after { left: auto; right: 0; transform: translate(0, 4px); }
    #pa-a11y-dock button:first-child[data-pa-tip]::after,
    .pa-services-grid:not([data-svc-count="3"]):not([data-svc-count="6"]):not([data-svc-count="9"]) > [data-pa-tip]:nth-child(4n+1)::after,
    .pa-services-grid[data-svc-count="3"] > [data-pa-tip]:nth-child(3n+1)::after,
    .pa-services-grid[data-svc-count="6"] > [data-pa-tip]:nth-child(3n+1)::after,
    .pa-services-grid[data-svc-count="9"] > [data-pa-tip]:nth-child(3n+1)::after,
    .pa-shortcut-grid > [data-pa-tip]:nth-child(3n+1)::after,
    .pa-hero-banner.is-split .pa-hero-actions > [data-pa-tip]:first-child::after { left: 0; transform: translate(0, 4px); }
    .pa-services-grid:not([data-svc-count="3"]):not([data-svc-count="6"]):not([data-svc-count="9"]) > [data-pa-tip]:nth-child(4n)::after,
    .pa-services-grid[data-svc-count="3"] > [data-pa-tip]:nth-child(3n)::after,
    .pa-services-grid[data-svc-count="6"] > [data-pa-tip]:nth-child(3n)::after,
    .pa-services-grid[data-svc-count="9"] > [data-pa-tip]:nth-child(3n)::after,
    .pa-shortcut-grid > [data-pa-tip]:nth-child(3n)::after { left: auto; right: 0; transform: translate(0, 4px); }
    [data-pa-tip]:hover::after,
    [data-pa-tip]:focus-visible::after {
        opacity: 1;
        visibility: visible;
        transform: translate(-50%, 0);
    }
    #pa-topbar-theme-btn[data-pa-tip]:hover::after,
    #pa-topbar-theme-btn[data-pa-tip]:focus-visible::after,
    #pa-aco-float[data-pa-tip]:hover::after,
    #pa-aco-float[data-pa-tip]:focus-visible::after,
    #pa-btn-top[data-pa-tip]:hover::after,
    #pa-btn-top[data-pa-tip]:focus-visible::after,
    .pa-news-all[data-pa-tip]:hover::after,
    .pa-news-all[data-pa-tip]:focus-visible::after,
    #pa-a11y-dock button:first-child[data-pa-tip]:hover::after,
    #pa-a11y-dock button:first-child[data-pa-tip]:focus-visible::after,
    .pa-services-grid:not([data-svc-count="3"]):not([data-svc-count="6"]):not([data-svc-count="9"]) > [data-pa-tip]:nth-child(4n+1):hover::after,
    .pa-services-grid:not([data-svc-count="3"]):not([data-svc-count="6"]):not([data-svc-count="9"]) > [data-pa-tip]:nth-child(4n+1):focus-visible::after,
    .pa-services-grid[data-svc-count="3"] > [data-pa-tip]:nth-child(3n+1):hover::after,
    .pa-services-grid[data-svc-count="3"] > [data-pa-tip]:nth-child(3n+1):focus-visible::after,
    .pa-services-grid[data-svc-count="6"] > [data-pa-tip]:nth-child(3n+1):hover::after,
    .pa-services-grid[data-svc-count="6"] > [data-pa-tip]:nth-child(3n+1):focus-visible::after,
    .pa-services-grid[data-svc-count="9"] > [data-pa-tip]:nth-child(3n+1):hover::after,
    .pa-services-grid[data-svc-count="9"] > [data-pa-tip]:nth-child(3n+1):focus-visible::after,
    .pa-shortcut-grid > [data-pa-tip]:nth-child(3n+1):hover::after,
    .pa-shortcut-grid > [data-pa-tip]:nth-child(3n+1):focus-visible::after,
    .pa-hero-banner.is-split .pa-hero-actions > [data-pa-tip]:first-child:hover::after,
    .pa-hero-banner.is-split .pa-hero-actions > [data-pa-tip]:first-child:focus-visible::after,
    .pa-services-grid:not([data-svc-count="3"]):not([data-svc-count="6"]):not([data-svc-count="9"]) > [data-pa-tip]:nth-child(4n):hover::after,
    .pa-services-grid:not([data-svc-count="3"]):not([data-svc-count="6"]):not([data-svc-count="9"]) > [data-pa-tip]:nth-child(4n):focus-visible::after,
    .pa-services-grid[data-svc-count="3"] > [data-pa-tip]:nth-child(3n):hover::after,
    .pa-services-grid[data-svc-count="3"] > [data-pa-tip]:nth-child(3n):focus-visible::after,
    .pa-services-grid[data-svc-count="6"] > [data-pa-tip]:nth-child(3n):hover::after,
    .pa-services-grid[data-svc-count="6"] > [data-pa-tip]:nth-child(3n):focus-visible::after,
    .pa-services-grid[data-svc-count="9"] > [data-pa-tip]:nth-child(3n):hover::after,
    .pa-services-grid[data-svc-count="9"] > [data-pa-tip]:nth-child(3n):focus-visible::after,
    .pa-shortcut-grid > [data-pa-tip]:nth-child(3n):hover::after,
    .pa-shortcut-grid > [data-pa-tip]:nth-child(3n):focus-visible::after {
        transform: translate(0, 0);
    }
}

/* Indikator Progres Gulir, Status PTSP Real-Time, & Tombol Ke Atas */
#pa-scroll-progress {
    position: fixed;
    top: var(--pa-wpbar-h, 0px);
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #C9A227 0%, #E5C158 55%, #10b981 100%);
    transform-origin: 0 50%;
    transform: scaleX(0);
    z-index: 99999;
    pointer-events: none;
}
.pa-ptsp-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 2px 9px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    border: 1px solid rgba(255, 255, 255, 0.22);
    background: rgba(255, 255, 255, 0.08);
    color: #d1fae5;
}
.pa-ptsp-pill.is-open { border-color: rgba(34, 197, 94, 0.55); color: #86efac; }
.pa-ptsp-pill.is-break { border-color: rgba(251, 191, 36, 0.65); color: #fde68a; background: rgba(245, 158, 11, 0.16); }
.pa-ptsp-pill.is-closed { border-color: rgba(229, 193, 88, 0.45); color: #fde68a; }
html.pa-is-scrolled #ast-desktop-header .main-header-bar,
html.pa-is-scrolled .pa-shell-navwrap { box-shadow: 0 10px 26px rgba(2, 44, 34, 0.18) !important; }
#ast-scroll-top,
.ast-scroll-top-icon { display: none !important; }
#pa-btn-top {
    position: fixed;
    right: 18px;
    bottom: 18px;
    z-index: 99989;
    width: 44px !important;
    height: 44px !important;
    min-width: 44px !important;
    padding: 0 !important;
    margin: 0 !important;
    box-sizing: border-box !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    border-radius: 50% !important;
    border: 1.5px solid #C9A227 !important;
    background: #043927 !important;
    color: #E5C158 !important;
    font: 800 17px/1 'Inter', system-ui, sans-serif !important;
    cursor: pointer;
    box-shadow: 0 8px 22px rgba(2, 44, 34, 0.28);
    opacity: 0;
    visibility: hidden;
    transform: translateY(10px);
    transition: opacity 0.2s ease, transform 0.2s ease, visibility 0.2s ease, background-color 0.15s ease;
}
#pa-btn-top.is-visible { opacity: 1; visibility: visible; transform: translateY(0); }
#pa-btn-top:hover { background: #022c22 !important; color: #ffffff !important; }
#pa-aco-float {
    position: fixed;
    right: 0;
    bottom: 76px;
    z-index: 99988;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 5px 4px 5px 8px;
    border-radius: 12px 0 0 12px;
    background: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(5, 110, 79, 0.16);
    border-right: 0;
    box-shadow: -3px 6px 18px rgba(2, 44, 34, 0.14);
    text-decoration: none !important;
    touch-action: none;
    user-select: none;
    -webkit-user-select: none;
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
}
#pa-aco-float.pa-aco-pos-middle_right { top: 50%; bottom: auto; transform: translateY(-50%); }
#pa-aco-float.pa-aco-pos-top_right { top: 112px; bottom: auto; }
#pa-aco-float.pa-aco-pos-bottom_left { left: 0; right: auto; bottom: 76px; padding: 5px 8px 5px 4px; border-radius: 0 12px 12px 0; border-right: 1px solid rgba(5, 110, 79, 0.16); border-left: 0; box-shadow: 3px 6px 18px rgba(2, 44, 34, 0.14); }
#pa-aco-float.pa-aco-pos-middle_left { left: 0; right: auto; top: 50%; bottom: auto; transform: translateY(-50%); padding: 5px 8px 5px 4px; border-radius: 0 12px 12px 0; border-right: 1px solid rgba(5, 110, 79, 0.16); border-left: 0; box-shadow: 3px 6px 18px rgba(2, 44, 34, 0.14); }
#pa-aco-float.is-custom-pos { border-radius: 12px; border: 1px solid rgba(5, 110, 79, 0.22); padding: 6px 8px; box-shadow: 0 8px 22px rgba(2, 44, 34, 0.18); transform: none !important; }
#pa-aco-float.is-draggable { cursor: grab; }
#pa-aco-float.is-dragging { cursor: grabbing; opacity: 0.9; transition: none !important; }
#pa-aco-float:hover,
#pa-aco-float:focus-visible {
    border-color: rgba(201, 162, 39, 0.72);
    box-shadow: 0 10px 24px rgba(2, 44, 34, 0.22);
}
.pa-aco-float-img {
    display: block;
    width: 56px;
    height: 50px;
    object-fit: contain;
    pointer-events: none;
}
#pa-aco-float.pa-aco-sz-sm .pa-aco-float-img { width: 44px; height: 40px; }
#pa-aco-float.pa-aco-sz-lg .pa-aco-float-img { width: 68px; height: 60px; }
.pa-aco-float-img[hidden] { display: none !important; }
.pa-aco-float-static {
    display: none;
    align-items: center;
    gap: 4px;
    padding: 5px 8px 5px 4px;
    color: #043927;
    font: 800 11px/1 'Inter', system-ui, sans-serif;
    letter-spacing: 0.03em;
}
.pa-aco-float-static.is-fallback { display: inline-flex; }
@media (max-width: 921px) {
    #pa-aco-float.pa-aco-pos-top_right { top: auto !important; bottom: 72px !important; right: 6px !important; }
}
@media (max-width: 640px) {
    #pa-aco-float.pa-aco-pos-bottom_right,
    #pa-aco-float.pa-aco-pos-bottom_left { bottom: 70px; padding: 4px 4px 4px 6px; }
    .pa-aco-float-img { width: 46px; height: 41px; }
}
html[data-pa-theme="dark"] #pa-aco-float {
    background: rgba(248, 252, 250, 0.95);
    border-color: rgba(229, 193, 88, 0.45);
    box-shadow: -4px 8px 22px rgba(0, 0, 0, 0.38);
}
@media (prefers-reduced-motion: reduce) {
    .pa-hero-banner::before, .pa-hero-banner::after, .pa-hero-content, .pa-hero-split-media,
    .pa-hero-media-frame img, .pa-wc-photo, .pa-pegawai-avatar img,
    .pa-header-custom-logo, .pa-shell-logo-img, .pa-footer-logo-img, .pa-fx-reveal { transform: none !important; transition: none !important; opacity: 1 !important; }
    * { scroll-behavior: auto !important; }
}
html[data-pa-nomotion="1"] .pa-hero-media-frame img,
html[data-pa-nomotion="1"] .pa-wc-photo,
html[data-pa-nomotion="1"] .pa-pegawai-avatar img,
html[data-pa-nomotion="1"] .pa-hero-split-media,
html[data-pa-nomotion="1"] .pa-fx-reveal { transform: none !important; transition: none !important; opacity: 1 !important; }
@media print {
    #pa-a11y-dock, #pa-btn-top, #pa-aco-float, #pa-scroll-progress, .pa-emergency-bar, .pa-shell-topbar, .pa-shell-navwrap, #ast-desktop-header, .pa-inner-sidebar, .pa-side-nav-mobile { display: none !important; }
}

/* Footer 4 Kolom Resmi + Statistik Pengunjung */
.pa-shell-footer { background: var(--pa-green-deep, #022c22); color: #d1fae5; border-top: 4px solid var(--pa-gold, #C9A227); padding: 34px 16px 24px; font-size: 13px; }
.pa-footer-grid { max-width: 1180px; margin: 0 auto 22px; display: grid; grid-template-columns: 1.35fr 1fr 1fr 1.1fr; gap: 24px; }
@media (max-width: 900px) { .pa-footer-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 540px) { .pa-footer-grid { grid-template-columns: 1fr; } }
.pa-footer-col h4 { margin: 0 0 10px; color: var(--pa-gold-light, #E5C158); font-size: 14px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.03em; }
.pa-footer-brand-head { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
.pa-footer-brand-head h4 { margin: 0; }
.pa-footer-logo-img { height: 44px; width: auto; max-width: 128px; border-radius: 0; background: transparent; padding: 0; object-fit: contain; flex-shrink: 0; filter: drop-shadow(0 0 1px rgba(255, 255, 255, 0.5)) drop-shadow(0 3px 8px rgba(0, 0, 0, 0.34)); transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1); }
.pa-footer-brand-head:hover .pa-footer-logo-img { transform: scale(1.04); }
.pa-footer-col p { margin: 0 0 8px; line-height: 1.55; color: #e2e8f0; font-size: 12.5px; }
.pa-footer-col ul { list-style: none; margin: 0; padding: 0; }
.pa-footer-col li { margin-bottom: 6px; }
.pa-footer-col a { color: #d1fae5; text-decoration: none; font-size: 12.5px; }
.pa-footer-col a:hover { color: var(--pa-gold-light, #E5C158); text-decoration: underline; }
.pa-footer-vis-box { margin-top: 10px; padding: 10px 12px; border-radius: 10px; background: rgba(255, 255, 255, 0.07); border: 1px solid rgba(229, 193, 88, 0.25); font-size: 12px; }
.pa-footer-vis-row { display: flex; justify-content: space-between; margin-bottom: 4px; }
.pa-footer-vis-row:last-child { margin-bottom: 0; }
.pa-footer-vis-row strong { color: var(--pa-gold-light, #E5C158); font-variant-numeric: tabular-nums; }
.pa-shell-footer-bottom { max-width: 1180px; margin: 0 auto; padding: 16px 150px 6px; border-top: 1px solid rgba(255, 255, 255, 0.14); display: flex; flex-wrap: wrap; justify-content: center; align-items: center; text-align: center; gap: 8px 14px; font-size: 12px; }
@media (max-width: 760px) { .pa-shell-footer-bottom { padding: 16px 12px 58px; } }
.pa-footer-credit-line { display: inline-flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 8px; max-width: 100%; color: #d1fae5; line-height: 1.5; }
.pa-footer-ver-wrap { position: relative; display: inline-flex; align-items: center; }
.pa-shell-footer .pa-footer-ver-trigger { display: inline-flex; align-items: center; gap: 4px; padding: 2px 9px; border-radius: 999px; background: rgba(229, 193, 88, 0.14); border: 1px solid rgba(229, 193, 88, 0.45); color: var(--pa-gold-light, #E5C158); font-size: 11px; font-weight: 800; letter-spacing: 0.02em; font-variant-numeric: tabular-nums; text-decoration: none; transition: background-color 0.16s ease, color 0.16s ease, border-color 0.16s ease; }
.pa-shell-footer .pa-footer-ver-trigger:hover,
.pa-shell-footer .pa-footer-ver-trigger:focus-visible { background: var(--pa-gold-light, #E5C158); border-color: var(--pa-gold-light, #E5C158); color: var(--pa-green-deep, #022c22); text-decoration: none; }
.pa-shell-footer .pa-footer-ver-trigger:focus-visible { outline: 2px solid #ffffff; outline-offset: 2px; }
.pa-footer-credit-popover { position: absolute; left: 50%; bottom: 100%; padding-bottom: 10px; width: max-content; max-width: min(330px, calc(100vw - 32px)); opacity: 0; visibility: hidden; pointer-events: none; transform: translate(-50%, 6px); transition: opacity 0.18s ease, transform 0.18s ease, visibility 0.18s ease; z-index: 9999; }
.pa-footer-ver-wrap:hover .pa-footer-credit-popover,
.pa-footer-ver-wrap:focus-within .pa-footer-credit-popover { opacity: 1; visibility: visible; pointer-events: auto; transform: translate(-50%, 0); }
.pa-footer-ver-wrap.is-dismissed .pa-footer-credit-popover { opacity: 0 !important; visibility: hidden !important; pointer-events: none !important; }
.pa-footer-credit-card { position: relative; background: #012119; color: #ecfdf5; border: 1px solid #C9A227; border-radius: 12px; padding: 9px 14px; box-shadow: 0 14px 30px rgba(0, 0, 0, 0.36); text-align: left; line-height: 1.45; }
.pa-footer-credit-card::after { content: ''; position: absolute; left: 50%; top: 100%; transform: translateX(-50%); border-width: 6px 6px 0; border-style: solid; border-color: #C9A227 transparent transparent; }
.pa-footer-credit-main { display: flex; flex-wrap: wrap; align-items: center; gap: 5px; font-size: 12.5px; color: #ffffff; font-weight: 700; }
.pa-heart-ico { color: #fb7185; flex-shrink: 0; display: inline-block; vertical-align: middle; filter: drop-shadow(0 0 6px rgba(251, 113, 133, 0.45)); animation: paHeartBeat 1.8s ease-in-out infinite; }
@keyframes paHeartBeat { 0%, 100% { transform: scale(1); } 18% { transform: scale(1.18); } 34% { transform: scale(0.98); } 50% { transform: scale(1.14); } }
.pa-footer-credit-meta { margin-top: 6px; padding-top: 6px; border-top: 1px solid rgba(255, 255, 255, 0.12); display: flex; flex-wrap: wrap; align-items: center; gap: 6px; font-size: 11px; color: #cbd5e1; }
.pa-footer-pop-ver { display: inline-block; padding: 1px 7px; border-radius: 999px; background: rgba(201, 162, 39, 0.22); border: 1px solid rgba(229, 193, 88, 0.45); color: #fde68a; font-weight: 700; }
.pa-footer-credit-legal { margin-top: 6px; padding-top: 6px; border-top: 1px dashed rgba(255, 255, 255, 0.12); font-size: 10.5px; line-height: 1.45; color: #94a3b8; }
.pa-footer-credit-legal strong { color: #fde68a; font-weight: 700; }
html[data-pa-nomotion="1"] .pa-heart-ico,
html[data-pa-nomotion="1"] .pa-footer-credit-popover { animation: none !important; transition: none !important; }
@media (prefers-reduced-motion: reduce) { .pa-heart-ico { animation: none; } .pa-footer-credit-popover { transition: none; } }
.pa-shell-render-pill { display: inline-block; padding: 4px 12px; border-radius: 999px; background: rgba(229, 193, 88, 0.16); border: 1px solid rgba(229, 193, 88, 0.45); color: #E5C158; font-size: 12px; font-weight: 700; }

/* Dark Mode & Kontras Tinggi (Astra + Block Theme) */
html[data-pa-theme="dark"] body,
html[data-pa-theme="dark"] #page,
html[data-pa-theme="dark"] .site,
html[data-pa-theme="dark"] .wp-site-blocks,
html[data-pa-theme="dark"] .site-content,
html[data-pa-theme="dark"] #primary,
html[data-pa-theme="dark"] .ast-separate-container,
html[data-pa-theme="dark"] .ast-separate-container .ast-article-single,
html[data-pa-theme="dark"] article.page,
html[data-pa-theme="dark"] article.post {
    background-color: #0b141a !important;
    color: #e7eef2 !important;
}
html[data-pa-theme="dark"] .pa-shell-navwrap,
html[data-pa-theme="dark"] .pa-shell-submenu,
html[data-pa-theme="dark"] .pa-mega-panel,
html[data-pa-theme="dark"] .pa-mega-head,
html[data-pa-theme="dark"] .pa-mega-body,
html[data-pa-theme="dark"] .pa-ticker-bar,
html[data-pa-theme="dark"] .pa-breadcrumb,
html[data-pa-theme="dark"] .pa-inner-sidebar,
html[data-pa-theme="dark"] .pa-side-nav-mobile,
html[data-pa-theme="dark"] body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu {
    background: #102019 !important;
    border-color: #2c4637 !important;
    color: #e6f4ee !important;
}
html[data-pa-theme="dark"] .pa-mega-foot {
    background: #0b1611 !important;
    border-color: #243f31 !important;
    color: #cbd5e1 !important;
}
html[data-pa-theme="dark"] .pa-mega-head-title,
html[data-pa-theme="dark"] .pa-mega-crumb-cat { color: #E5C158 !important; }
html[data-pa-theme="dark"] .pa-mega-head-hint,
html[data-pa-theme="dark"] .pa-mega-crumb-txt { color: #94a3b8; }
html[data-pa-theme="dark"] .pa-mega-count-pill { background: #162a21; border-color: #2c4637; color: #86efac; }
html[data-pa-theme="dark"] .pa-mega-avail { background: #262010; border-color: #5c4818; color: #fde68a; }
html[data-pa-theme="dark"] .pa-mega-card-link,
html[data-pa-theme="dark"] body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-card-link {
    background: #162a21 !important;
    border-color: rgba(229, 193, 88, 0.16) !important;
    color: #e6f4ee !important;
}
html[data-pa-theme="dark"] .pa-mega-card-link.is-static {
    background: #13231b !important;
    color: #94a3b8 !important;
}
html[data-pa-theme="dark"] .pa-mega-card-link::after,
html[data-pa-theme="dark"] body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-card-link::after {
    color: #E5C158;
}
html[data-pa-theme="dark"] .pa-mega-card-link:hover,
html[data-pa-theme="dark"] .pa-mega-card-link:focus-visible,
html[data-pa-theme="dark"] body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-card-link:hover,
html[data-pa-theme="dark"] body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-card-link:focus-visible {
    background: #1d382b !important;
    border-color: rgba(229, 193, 88, 0.58) !important;
    color: #E5C158 !important;
    box-shadow: inset 3px 0 0 #E5C158 !important;
}
html[data-pa-theme="dark"] .pa-mega-group-card {
    background: #162a21 !important;
    border-color: rgba(229, 193, 88, 0.18) !important;
}
html[data-pa-theme="dark"] .pa-mega-group-card:hover,
html[data-pa-theme="dark"] .pa-mega-group-card:focus-within,
html[data-pa-theme="dark"] .pa-mega-group-card.is-sub-open {
    background: #1a3126 !important;
    border-color: rgba(229, 193, 88, 0.52) !important;
    box-shadow: 0 10px 22px -10px rgba(0, 0, 0, 0.45), inset 3px 0 0 #E5C158;
}
html[data-pa-theme="dark"] .pa-mega-group-card.is-sub-open > .pa-mega-group-head {
    border-bottom-color: rgba(255, 255, 255, 0.09) !important;
}
html[data-pa-theme="dark"] .pa-mega-group-trigger,
html[data-pa-theme="dark"] body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-group-trigger,
html[data-pa-theme="dark"] .pa-mega-group-link,
html[data-pa-theme="dark"] .pa-mega-group-title,
html[data-pa-theme="dark"] body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-group-link {
    color: #fde68a !important;
}
html[data-pa-theme="dark"] .pa-mega-group-toggle,
html[data-pa-theme="dark"] body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-group-toggle {
    background: #1d382b !important;
    border-color: #2c4c3b !important;
    color: #86efac !important;
}
html[data-pa-theme="dark"] .pa-mega-group-cnt {
    background: #1d382b;
    border-color: #2c4c3b;
    color: #86efac;
}
html[data-pa-theme="dark"] .pa-mega-chev {
    color: #94a3b8;
}
html[data-pa-theme="dark"] .pa-mega-group-card.is-sub-open > .pa-mega-group-head .pa-mega-chev,
html[data-pa-theme="dark"] .pa-mega-sub3-group.is-sub-open > .pa-mega-sub3-head .pa-mega-chev {
    color: #E5C158;
}
html[data-pa-theme="dark"] .pa-mega-sublist {
    border-left-color: rgba(229, 193, 88, 0.48);
}
html[data-pa-theme="dark"] .pa-mega-sublist.is-level4 {
    border-left-color: rgba(134, 239, 172, 0.36);
}
html[data-pa-theme="dark"] .pa-mega-sublink,
html[data-pa-theme="dark"] body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-sublink,
html[data-pa-theme="dark"] .pa-mega-sub3-trigger,
html[data-pa-theme="dark"] body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-sub3-trigger {
    color: #dbe7e0 !important;
}
html[data-pa-theme="dark"] .pa-mega-sublink::before {
    background: rgba(134, 239, 172, 0.55);
}
html[data-pa-theme="dark"] .pa-mega-sublink:hover,
html[data-pa-theme="dark"] .pa-mega-sublink:focus-visible,
html[data-pa-theme="dark"] body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-sublink:hover,
html[data-pa-theme="dark"] body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-sublink:focus-visible,
html[data-pa-theme="dark"] .pa-mega-sub3-trigger:hover,
html[data-pa-theme="dark"] .pa-mega-sub3-trigger:focus-visible,
html[data-pa-theme="dark"] .pa-mega-sub3-group.is-sub-open .pa-mega-sub3-trigger {
    background: #1d382b !important;
    color: #E5C158 !important;
}
html[data-pa-theme="dark"] .pa-mega-sublink:hover::before,
html[data-pa-theme="dark"] .pa-mega-sublink:focus-visible::before {
    background: #E5C158;
}
html[data-pa-theme="dark"] .pa-mega-sub3-group.is-sub-open {
    background: rgba(255, 255, 255, 0.03);
}
html[data-pa-theme="dark"] .pa-mega-sub3-toggle,
html[data-pa-theme="dark"] body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-sub3-toggle {
    background: #1d382b !important;
    color: #E5C158 !important;
}
html[data-pa-theme="dark"] .pa-mega-panel.is-split-mode .pa-mega-group-card.is-detail-active {
    background: #1f3c2f !important;
    border-color: #E5C158 !important;
}
html[data-pa-theme="dark"] .pa-mega-panel.is-split-mode .pa-mega-detail {
    background: #10241b;
    border-color: #2c4c3b;
    box-shadow: none;
}
html[data-pa-theme="dark"] .pa-mega-detail-pills {
    border-bottom-color: rgba(255, 255, 255, 0.09);
}
html[data-pa-theme="dark"] .pa-mega-detail-pill {
    background: #162a21 !important;
    border-color: #2c4c3b !important;
    color: #dbe7e0 !important;
}
html[data-pa-theme="dark"] .pa-mega-detail-pill:hover,
html[data-pa-theme="dark"] .pa-mega-detail-pill.is-active {
    background: #056e4f !important;
    border-color: #E5C158 !important;
    color: #fde68a !important;
}
html[data-pa-theme="dark"] .pa-mega-detail-title,
html[data-pa-theme="dark"] .pa-mega-detail-direct {
    color: #E5C158;
}
html[data-pa-theme="dark"] .pa-mega-ico {
    background: rgba(229, 193, 88, 0.12);
    color: #E5C158;
}
html[data-pa-theme="dark"] .pa-mega-ico-custom {
    background: rgba(255, 255, 255, 0.08);
}
html[data-pa-theme="dark"] .pa-mega-card-link:hover .pa-mega-ico,
html[data-pa-theme="dark"] .pa-mega-group-card.is-detail-active .pa-mega-ico,
html[data-pa-theme="dark"] .pa-mega-sublink:hover .pa-mega-ico {
    background: rgba(229, 193, 88, 0.22);
    color: #fde68a;
}
html[data-pa-theme="dark"] .pa-shell-menu > li > a,
html[data-pa-theme="dark"] .pa-shell-submenu a,
html[data-pa-theme="dark"] .pa-ticker-link,
html[data-pa-theme="dark"] .pa-sidebar-list a,
html[data-pa-theme="dark"] .pa-breadcrumb a,
html[data-pa-theme="dark"] body.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .menu-link {
    color: #e6f4ee !important;
}
html[data-pa-theme="dark"] .pa-sidebar-list a:hover { background: #1e3729; color: #E5C158 !important; }
html[data-pa-theme="dark"] .pa-sidebar-list a.is-active-parent { background: #162d21; color: #E5C158 !important; }
html[data-pa-theme="dark"] .pa-sidebar-sublist { border-left-color: #2c4c3b; }
html[data-pa-theme="dark"] body.pa-sinova-classic-shell:not(.home) .entry-title,
html[data-pa-theme="dark"] body.pa-sinova-block-shell .wp-block-post-title { color: #E5C158 !important; }
html[data-pa-theme="dark"] .pa-service-card,
html[data-pa-theme="dark"] .pa-welcome-card,
html[data-pa-theme="dark"] .pa-news-card,
html[data-pa-theme="dark"] .pa-hub-shortcuts,
html[data-pa-theme="dark"] .pa-shortcut-item,
html[data-pa-theme="dark"] .pa-vstat-box {
    background: #182a20;
    border-color: #355241;
    color: #e6f4ee !important;
}
html[data-pa-theme="dark"] .pa-service-card strong,
html[data-pa-theme="dark"] .pa-welcome-card h3,
html[data-pa-theme="dark"] .pa-news-card h3 a,
html[data-pa-theme="dark"] .pa-hub-shortcuts-head h3,
html[data-pa-theme="dark"] .pa-shortcut-item strong,
html[data-pa-theme="dark"] .pa-vstat-box strong,
html[data-pa-theme="dark"] .pa-starter-heading { color: #E5C158 !important; }
html[data-pa-theme="dark"] .pa-svc-badge { background: rgba(255, 255, 255, 0.08); border-color: #4b6e58; color: #E5C158; }
html[data-pa-theme="dark"] .pa-svc-style-dock_strip .pa-service-card,
html[data-pa-theme="dark"] .pa-svc-style-editorial_list .pa-service-card {
    background: #182a20;
    border-color: #355241;
}
html[data-pa-theme="dark"] .pa-svc-style-emerald_band {
    background: linear-gradient(135deg, #061812 0%, #0d2b20 100%);
    border-color: #355241;
}
html[data-pa-theme="dark"] .pa-registry__title,
html[data-pa-theme="dark"] .pa-registry__group-label,
html[data-pa-theme="dark"] .pa-registry__eyebrow,
html[data-pa-theme="dark"] .pa-registry__utility-lbl { color: #d8ece3 !important; }
html[data-pa-theme="dark"] .pa-registry__subtitle,
html[data-pa-theme="dark"] .pa-registry__svc-desc,
html[data-pa-theme="dark"] .pa-ledger__desc { color: #cbd5e1 !important; }
html[data-pa-theme="dark"] .pa-registry__frame,
html[data-pa-theme="dark"] .pa-registry__right,
html[data-pa-theme="dark"] .pa-ledger { background: #13221a; border-color: #2c4a3a; }
html[data-pa-theme="dark"] .pa-registry__utility { background: #0f1b15; border-color: #2c4a3a; }
html[data-pa-theme="dark"] .pa-registry__service,
html[data-pa-theme="dark"] .pa-ledger__row { border-color: #2c4a3a; color: #f1f5f9 !important; }
html[data-pa-theme="dark"] .pa-registry__svc-name,
html[data-pa-theme="dark"] .pa-ledger__name { color: #f8fafc; }
html[data-pa-theme="dark"] .pa-registry__svc-icon,
html[data-pa-theme="dark"] .pa-ledger__icon,
html[data-pa-theme="dark"] .pa-ledger__num,
html[data-pa-theme="dark"] .pa-registry__arrow,
html[data-pa-theme="dark"] .pa-ledger__arrow,
html[data-pa-theme="dark"] .pa-registry__utility-link { color: #ff9900 !important; }
html[data-pa-theme="dark"] .pa-registry__service:hover,
html[data-pa-theme="dark"] .pa-ledger__row:hover { background: #1a3025; }
html[data-pa-contrast="high"] .pa-registry__frame,
html[data-pa-contrast="high"] .pa-ledger { background: #ffffff !important; border-color: #000000 !important; }
html[data-pa-contrast="high"] .pa-registry__service,
html[data-pa-contrast="high"] .pa-ledger__row { color: #000000 !important; }
@media (prefers-reduced-motion: reduce) {
    .pa-hero-editorial *, .pa-registry *, .pa-ledger * { animation: none !important; transition: none !important; }
}
html[data-pa-theme="dark"] .pa-svc-desc,
html[data-pa-theme="dark"] .pa-service-card > span:last-child,
html[data-pa-theme="dark"] .pa-wc-body,
html[data-pa-theme="dark"] .pa-news-card p,
html[data-pa-theme="dark"] .pa-starter-sub,
html[data-pa-theme="dark"] .pa-vstat-box span,
html[data-pa-theme="dark"] .pa-hub-shortcuts-head p { color: #cbd5e1; }
html[data-pa-theme="dark"] a { color: #E5C158; }

html[data-pa-contrast="high"] body,
html[data-pa-contrast="high"] .site,
html[data-pa-contrast="high"] .wp-site-blocks { background: #ffffff !important; color: #000000 !important; }
html[data-pa-contrast="high"] a { color: #003d29 !important; text-decoration: underline !important; }
html[data-pa-readable="1"] body,
html[data-pa-readable="1"] p,
html[data-pa-readable="1"] li,
html[data-pa-readable="1"] td {
    letter-spacing: 0.04em !important;
    word-spacing: 0.12em !important;
    line-height: 1.75 !important;
}
html[data-pa-links="1"] a {
    text-decoration: underline !important;
    text-underline-offset: 3px !important;
}
html[data-pa-grayscale="1"] { filter: grayscale(100%) !important; }
html[data-pa-nomotion="1"] *,
html[data-pa-nomotion="1"] *::before,
html[data-pa-nomotion="1"] *::after {
    animation: none !important;
    transition: none !important;
    scroll-behavior: auto !important;
}
html[data-pa-nomotion="1"] #pa-aco-float.pa-aco-is-gif .pa-aco-float-img { display: none !important; }
html[data-pa-nomotion="1"] #pa-aco-float.pa-aco-is-gif .pa-aco-float-static { display: inline-flex; }
.pa-feeds-section, .pa-news-section, .pa-split-section {
    content-visibility: auto;
    contain-intrinsic-size: auto 360px;
}

/* Drawer Sarana Aksesibilitas & Pembaca Suara WCAG 2.2 AA */
#pa-a11y-dock {
    position: fixed;
    left: 14px;
    bottom: 14px;
    z-index: 99990;
    display: flex;
    flex-direction: column-reverse;
    align-items: flex-start;
    gap: 8px;
}
#pa-a11y-toggle {
    min-height: 44px;
    padding: 8px 14px;
    border-radius: 999px;
    border: 1.5px solid var(--pa-gold, #C9A227);
    background: rgba(4, 57, 39, 0.96);
    color: #ffffff;
    font: 800 12.5px/1.2 'Inter', system-ui, sans-serif;
    cursor: pointer;
    box-shadow: 0 10px 26px rgba(0, 0, 0, 0.28);
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
#pa-a11y-toggle:hover,
#pa-a11y-toggle[aria-expanded="true"] {
    background: var(--pa-gold, #C9A227);
    color: #022c22;
}
#pa-a11y-panel {
    width: min(320px, calc(100vw - 28px));
    padding: 12px;
    border-radius: 14px;
    background: rgba(4, 57, 39, 0.97);
    border: 1.5px solid var(--pa-gold, #C9A227);
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.36);
    color: #ffffff;
}
#pa-a11y-panel[hidden] { display: none !important; }
.pa-a11y-panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
    padding-bottom: 7px;
    border-bottom: 1px solid rgba(229, 193, 88, 0.35);
    font-size: 12px;
    font-weight: 800;
    color: #E5C158;
}
.pa-a11y-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 6px;
}
#pa-a11y-panel button {
    min-height: 38px;
    padding: 6px 9px;
    border: 1px solid rgba(229, 193, 88, 0.35);
    border-radius: 9px;
    background: rgba(255, 255, 255, 0.08);
    color: #ffffff;
    font: 700 11.5px/1.25 'Inter', system-ui, sans-serif;
    cursor: pointer;
    text-align: left;
}
#pa-a11y-panel button:hover,
#pa-a11y-panel button[aria-pressed="true"] {
    background: var(--pa-gold, #C9A227);
    color: #022c22;
    border-color: #E5C158;
}
#pa-a11y-close-btn {
    min-height: 28px !important;
    padding: 3px 8px !important;
    font-size: 11px !important;
    text-align: center !important;
}

/* KPI Bar, Inovasi Satker, Penelusuran Perkara SIPP, & Medsos Footer (v2.5) */
.pa-kpi-bar { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
@media (max-width: 860px) { .pa-kpi-bar { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 480px) { .pa-kpi-bar { grid-template-columns: 1fr; } }
.pa-kpi-bar-item { display: flex; flex-direction: column; gap: 3px; padding: 14px 16px; border-radius: 14px; background: var(--pa-surface, #ffffff); border: 1.5px solid #d5e6dc; border-top: 3px solid var(--pa-gold, #C9A227); text-decoration: none !important; text-align: left; box-shadow: 0 4px 12px rgba(2, 44, 34, 0.05); transition: transform 0.16s ease, border-color 0.16s ease; }
.pa-kpi-bar-item:hover { transform: translateY(-2px); border-color: #056e4f; }
.pa-kb-lbl { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em; color: #056e4f; }
.pa-kb-val { font-size: clamp(1.3rem, 2.1vw, 1.65rem); font-weight: 900; color: #043927; line-height: 1.15; font-variant-numeric: tabular-nums; }
.pa-kb-sub { font-size: 11.5px; color: #64748b; }
.pa-kpi-bar-item.is-highlight { background: linear-gradient(135deg, #043927, #056e4f); border-color: #C9A227; }
.pa-kpi-bar-item.is-highlight .pa-kb-lbl { color: #a7f3d0; }
.pa-kpi-bar-item.is-highlight .pa-kb-val { color: #E5C158; }
.pa-kpi-bar-item.is-highlight .pa-kb-sub { color: #d1fae5; }

.pa-inovasi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(235px, 1fr)); gap: 14px; text-align: left; }
.pa-ino-card { display: flex; flex-direction: column; gap: 8px; padding: 16px; border-radius: 14px; background: var(--pa-surface, #ffffff); border: 1.5px solid #d5e6dc; border-bottom: 3px solid var(--pa-gold, #C9A227); box-shadow: 0 6px 16px rgba(2, 44, 34, 0.05); transition: transform 0.16s ease, border-color 0.16s ease; }
.pa-ino-card:hover { transform: translateY(-3px); border-color: #056e4f; }
.pa-ino-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
.pa-ino-ico { width: 38px; height: 38px; border-radius: 10px; background: linear-gradient(135deg, #043927, #056e4f); color: #E5C158; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
.pa-ino-ico svg { width: 19px; height: 19px; }
.pa-ino-img { width: 40px; height: 40px; border-radius: 10px; object-fit: cover; border: 1px solid #d5e6dc; flex-shrink: 0; }
.pa-ino-badge { padding: 3px 9px; border-radius: 999px; background: #fef9e7; border: 1px solid #f3dfa0; color: #92400e; font-size: 10.5px; font-weight: 800; }
.pa-ino-card h3 { margin: 2px 0 0; font-size: 14.5px; font-weight: 800; color: #043927; line-height: 1.35; overflow-wrap: anywhere; }
.pa-ino-card p { margin: 0; font-size: 12.5px; line-height: 1.5; color: #475569; flex: 1; }
.pa-ino-link { font-size: 12px; font-weight: 800; color: #056e4f !important; text-decoration: none !important; margin-top: 2px; }
.pa-ino-link:hover { text-decoration: underline !important; }
.pa-ino-slider-wrap { position: relative; }
.pa-inovasi-grid.is-slider { display: flex; flex-wrap: nowrap; gap: 14px; overflow-x: auto; overflow-y: hidden; scroll-snap-type: x mandatory; scroll-behavior: smooth; -webkit-overflow-scrolling: touch; scrollbar-width: none; padding: 4px 2px 10px; box-sizing: border-box; }
.pa-inovasi-grid.is-slider::-webkit-scrollbar { display: none; }
.pa-inovasi-grid.is-slider:focus-visible { outline: 2px solid #C9A227; outline-offset: 2px; border-radius: 14px; }
.pa-inovasi-grid.is-slider .pa-ino-card { flex: 0 0 calc((100% - 42px) / 4); min-width: 0; box-sizing: border-box; scroll-snap-align: start; }
@media (max-width: 1024px) { .pa-inovasi-grid.is-slider .pa-ino-card { flex: 0 0 calc((100% - 28px) / 3); } }
@media (max-width: 768px) { .pa-inovasi-grid.is-slider .pa-ino-card { flex: 0 0 calc((100% - 14px) / 2); } }
@media (max-width: 520px) { .pa-inovasi-grid.is-slider .pa-ino-card { flex: 0 0 84%; } }
@media (prefers-reduced-motion: reduce) { .pa-inovasi-grid.is-slider { scroll-behavior: auto; } }
.pa-ino-slider-nav { display: flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: 10px; margin-top: 8px; }
.pa-ino-nav-btn { width: 34px; height: 34px; border-radius: 999px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #043927; font-size: 20px; font-weight: 800; line-height: 1; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; padding: 0; transition: background-color 0.15s, border-color 0.15s, color 0.15s, opacity 0.15s; }
.pa-ino-nav-btn:hover:not(:disabled), .pa-ino-nav-btn:focus-visible:not(:disabled) { background: #056e4f; border-color: #056e4f; color: #ffffff; outline: none; }
.pa-ino-nav-btn:disabled { opacity: 0.38; cursor: default; }
.pa-ino-dots { display: inline-flex; align-items: center; gap: 6px; }
.pa-ino-dot { width: 8px; height: 8px; padding: 0; border: 0; border-radius: 999px; background: #cbd5e1; cursor: pointer; transition: width 0.18s ease, background-color 0.18s ease; }
.pa-ino-dot.is-active { width: 22px; background: #056e4f; }
.pa-ino-count { font-size: 11.5px; font-weight: 700; color: #64748b; padding: 3px 9px; border-radius: 999px; background: #f1f5f9; border: 1px solid #e2e8f0; }

.pa-sipp-tracker { padding: 18px 20px; border-radius: 16px; background: linear-gradient(135deg, #f4faf7 0%, #ffffff 100%); border: 1.5px solid #d5e6dc; border-left: 5px solid var(--pa-gold, #C9A227); text-align: left; display: flex; flex-direction: column; gap: 12px; margin-bottom: 18px; }
.pa-st-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; }
.pa-st-kicker { display: block; font-size: 10.5px; font-weight: 800; letter-spacing: 0.05em; color: #056e4f; text-transform: uppercase; }
.pa-st-title { margin: 2px 0 0 !important; font-size: 16.5px !important; font-weight: 800 !important; color: #043927 !important; border: 0 !important; padding: 0 !important; }
.pa-st-links { display: flex; flex-wrap: wrap; gap: 6px; }
.pa-st-pill { padding: 5px 11px; border-radius: 999px; background: #ffffff; border: 1px solid #cbd5e1; color: #043927 !important; font-size: 11.5px; font-weight: 700; text-decoration: none !important; transition: background-color 0.15s, border-color 0.15s; }
.pa-st-pill:hover { background: #056e4f; border-color: #056e4f; color: #ffffff !important; }
.pa-st-form { display: flex; flex-wrap: wrap; gap: 8px; }
.pa-st-input { flex: 1 1 260px; min-width: 0; padding: 9px 13px; border-radius: 10px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #0f172a; font-size: 13.5px; }
.pa-st-btn { padding: 9px 18px; border-radius: 10px; border: 0; background: #043927; color: #E5C158; font-weight: 800; font-size: 13px; cursor: pointer; }
.pa-st-btn:hover { background: #056e4f; color: #ffffff; }
.pa-st-results { display: flex; flex-direction: column; gap: 8px; }
.pa-st-results[hidden] { display: none !important; }
.pa-st-res-item { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 12px; border-radius: 10px; background: #ffffff; border: 1px solid #d5e6dc; text-decoration: none !important; color: inherit; }
.pa-st-res-item:hover { border-color: #C9A227; }
.pa-st-res-meta { min-width: 0; flex: 1 1 220px; }
.pa-st-res-meta strong { display: block; font-size: 13.5px; color: #043927; }
.pa-st-res-meta span { font-size: 12px; color: #475569; }
.pa-st-res-tag { padding: 2px 9px; border-radius: 999px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #043927; font-size: 11px; font-weight: 800; white-space: nowrap; }
.pa-st-empty { padding: 10px 12px; border-radius: 10px; background: #fffbeb; border: 1px dashed #fcd34d; font-size: 12.5px; color: #78350f; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; }

.pa-footer-socials { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 12px; }
.pa-footer-soc-btn { display: inline-flex; align-items: center; justify-content: center; gap: 5px; min-width: 32px; height: 32px; padding: 0 8px; border-radius: 8px; background: rgba(255, 255, 255, 0.09); border: 1px solid rgba(229, 193, 88, 0.32); color: #e2e8f0 !important; text-decoration: none !important; font-size: 11.5px; font-weight: 700; transition: background-color 0.15s, border-color 0.15s, color 0.15s; }
.pa-footer-soc-btn:hover { background: #E5C158; border-color: #E5C158; color: #022c22 !important; }
.pa-footer-soc-btn svg { width: 15px; height: 15px; flex-shrink: 0; }

html[data-pa-theme="dark"] .pa-kpi-bar-item:not(.is-highlight),
html[data-pa-theme="dark"] .pa-ino-card,
html[data-pa-theme="dark"] .pa-sipp-tracker,
html[data-pa-theme="dark"] .pa-st-res-item,
html[data-pa-theme="dark"] .pa-st-pill { background: #14241c; border-color: #2c4c3b; color: #e6f4ee !important; }
html[data-pa-theme="dark"] .pa-kb-val,
html[data-pa-theme="dark"] .pa-ino-card h3,
html[data-pa-theme="dark"] .pa-st-title,
html[data-pa-theme="dark"] .pa-st-res-meta strong { color: #E5C158 !important; }
html[data-pa-theme="dark"] .pa-kb-sub,
html[data-pa-theme="dark"] .pa-ino-card p,
html[data-pa-theme="dark"] .pa-st-res-meta span,
html[data-pa-theme="dark"] .pa-wc-role { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-wc-motto { color: #fde68a; }
html[data-pa-theme="dark"] .pa-st-input { background: #0f1d16; border-color: #355241; color: #f8fafc; }
html[data-pa-theme="dark"] .pa-ino-nav-btn { background: #14241c; border-color: #2c4c3b; color: #e6f4ee; }
html[data-pa-theme="dark"] .pa-ino-nav-btn:hover:not(:disabled), html[data-pa-theme="dark"] .pa-ino-nav-btn:focus-visible:not(:disabled) { background: #C9A227; border-color: #C9A227; color: #022c22; }
html[data-pa-theme="dark"] .pa-ino-dot { background: #355241; }
html[data-pa-theme="dark"] .pa-ino-dot.is-active { background: #E5C158; }
html[data-pa-theme="dark"] .pa-ino-count { background: #14241c; border-color: #2c4c3b; color: #cbd5e1; }

/* Pencarian Terpadu (Modal Ctrl+K + Full-Site Submit) */
.pa-cmdk-head-ico { width: 17px; height: 17px; color: #E5C158; flex-shrink: 0; }
.pa-cmdk-submit {
    padding: 6px 14px !important;
    border-radius: 999px !important;
    border: none !important;
    background: #C9A227 !important;
    color: #022c22 !important;
    font-size: 12px !important;
    font-weight: 800 !important;
    line-height: 1.2 !important;
    cursor: pointer !important;
    flex-shrink: 0;
}
.pa-cmdk-submit:hover,
.pa-cmdk-submit:focus-visible { background: #E5C158 !important; color: #022c22 !important; }
#pa-cmdk-dialog {
    width: min(660px, 94vw);
    max-width: 94vw;
    padding: 0;
    border: 1.5px solid #C9A227;
    border-radius: 16px;
    background: var(--pa-surface, #ffffff);
    color: var(--pa-text, #0f172a);
    box-shadow: 0 28px 65px rgba(2, 44, 34, 0.35);
    overflow: hidden;
}
#pa-cmdk-dialog::backdrop { background: rgba(2, 44, 34, 0.58); backdrop-filter: blur(4px); }
.pa-cmdk-head {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    margin: 0;
    background: #022c22;
    color: #ffffff;
    border-bottom: 1px solid rgba(201, 162, 39, 0.35);
}
#pa-cmdk-input {
    flex: 1;
    min-width: 0;
    border: 0 !important;
    background: transparent !important;
    color: #ffffff !important;
    font-size: 14.5px;
    font-weight: 600;
    outline: none !important;
    padding: 4px 0 !important;
    box-shadow: none !important;
}
#pa-cmdk-input::placeholder { color: #a7f3d0; opacity: 0.72; }
#pa-cmdk-close {
    border: 1px solid rgba(255, 255, 255, 0.28) !important;
    background: rgba(255, 255, 255, 0.1) !important;
    color: #ffffff !important;
    border-radius: 8px !important;
    padding: 5px 10px !important;
    font-size: 11.5px !important;
    font-weight: 700 !important;
    cursor: pointer !important;
    flex-shrink: 0;
}
#pa-cmdk-close:hover,
#pa-cmdk-close:focus-visible {
    background: rgba(255, 255, 255, 0.22) !important;
    color: #E5C158 !important;
    border-color: #E5C158 !important;
}
.pa-cmdk-results { max-height: 360px; overflow-y: auto; padding: 10px; }
.pa-cmdk-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 12px;
    border-radius: 10px;
    text-decoration: none;
    color: inherit;
    border: 1px solid transparent;
}
.pa-cmdk-item:hover, .pa-cmdk-item:focus-visible {
    background: rgba(5, 110, 79, 0.08);
    border-color: #C9A227;
}
.pa-cmdk-item strong { display: block; font-size: 14px; color: var(--pa-primary, #056e4f); }
.pa-cmdk-item small { display: block; font-size: 12px; color: var(--pa-muted, #475569); margin-top: 2px; }
.pa-cmdk-badge {
    flex-shrink: 0;
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    padding: 3px 8px;
    border-radius: 999px;
    background: rgba(201, 162, 39, 0.16);
    color: #92400e;
}
.pa-cmdk-empty { padding: 18px; text-align: center; color: var(--pa-muted, #64748b); font-size: 13.5px; }
.pa-cmdk-foot {
    padding: 9px 16px;
    background: #f8fbf9;
    border-top: 1px solid #e2ece7;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-size: 11.5px;
    color: #64748b;
}
.pa-cmdk-foot kbd {
    padding: 1px 6px;
    border-radius: 4px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #043927;
    font: 700 10.5px/1.3 monospace;
}
html[data-pa-theme="dark"] .pa-cmdk-foot { background: #13221a; border-color: #2c4637; color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-cmdk-foot kbd { background: #182a20; border-color: #355241; color: #E5C158; }

/* Pengumuman 3 Kolom Sejajar (Satker | MA RI | Ditjen Badilag) */
.pa-feeds-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-top: 12px;
}
@media (max-width: 960px) { .pa-feeds-grid { grid-template-columns: 1fr; } }
.pa-feed-card {
    background: var(--pa-surface, #ffffff);
    border: 1px solid #d5e6dc;
    border-top: 3px solid #056e4f;
    border-radius: 14px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    box-shadow: 0 6px 18px rgba(4, 57, 39, 0.05);
}
.pa-feed-card.is-satker { border-top-color: #056e4f; }
.pa-feed-card.is-ma { border-top-color: #1d4ed8; }
.pa-feed-card.is-badilag { border-top-color: #C9A227; }
.pa-feed-card.is-pta { border-top-color: #0f766e; }
.pa-feed-card-head {
    background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%) !important;
    color: #0f172a !important;
    border-bottom: 1px solid #e2e8f0 !important;
    padding: 11px 13px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.pa-feed-head-left {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    min-width: 0;
}
.pa-feed-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #056e4f;
    flex-shrink: 0;
}
.pa-feed-card.is-ma .pa-feed-dot { background: #1d4ed8; }
.pa-feed-card.is-badilag .pa-feed-dot { background: #d97706; }
.pa-feed-card.is-pta .pa-feed-dot { background: #0f766e; }
section.pa-feeds-section .pa-feed-card .pa-feed-card-head h3,
.pa-feed-card-head .pa-feed-head-left h3 {
    margin: 0 !important;
    padding: 0 !important;
    font-size: 13px !important;
    font-weight: 800 !important;
    color: #0f172a !important;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.pa-feed-pill {
    display: inline-block;
    padding: 2px 7px;
    border-radius: 999px;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #065f46 !important;
    font-size: 9.5px;
    font-weight: 800;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    flex-shrink: 0;
}
.pa-feed-card.is-ma .pa-feed-pill { background: #eff6ff; border-color: #bfdbfe; color: #1e40af !important; }
.pa-feed-card.is-badilag .pa-feed-pill { background: #fffbeb; border-color: #fde68a; color: #92400e !important; }
.pa-feed-card.is-pta .pa-feed-pill { background: #f0fdfa; border-color: #99f6e4; color: #115e59 !important; }
section.pa-feeds-section .pa-feed-card .pa-feed-card-head a.pa-feed-more,
.pa-feed-card-head .pa-feed-more {
    font-size: 11.5px !important;
    font-weight: 800 !important;
    color: #047857 !important;
    text-decoration: none !important;
    white-space: nowrap;
    flex-shrink: 0;
}
section.pa-feeds-section .pa-feed-card.is-ma .pa-feed-card-head a.pa-feed-more,
.pa-feed-card.is-ma .pa-feed-card-head .pa-feed-more { color: #1d4ed8 !important; }
section.pa-feeds-section .pa-feed-card.is-badilag .pa-feed-card-head a.pa-feed-more,
.pa-feed-card.is-badilag .pa-feed-card-head .pa-feed-more { color: #b45309 !important; }
.pa-feed-card-head .pa-feed-more:hover { text-decoration: underline !important; color: #0f172a !important; }
.pa-feed-list {
    list-style: none;
    margin: 0;
    padding: 4px 11px;
    max-height: 276px;
    overflow-y: auto;
    flex: 1;
}
.pa-feed-item { border-bottom: 1px solid var(--pa-border, #e6f0eb); }
.pa-feed-item:last-child { border-bottom: 0; }
.pa-feed-item > a {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 9px 2px;
    text-decoration: none !important;
    color: inherit;
    text-align: left;
}
.pa-feed-content {
    flex: 1 1 0%;
    min-width: 0;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 3px;
}
.pa-feed-date {
    display: inline-block;
    font-size: 10.5px;
    font-weight: 700;
    line-height: 1.25;
    color: #92400e;
    background: #fef9e7;
    border: 1px solid #f3dfa0;
    border-radius: 6px;
    padding: 2px 7px;
    white-space: nowrap;
    flex-shrink: 0;
}
.pa-feed-title {
    width: 100%;
    font-size: 12.5px;
    font-weight: 600;
    line-height: 1.38;
    color: var(--pa-text, #0f172a);
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    overflow-wrap: anywhere;
    text-align: left;
    transition: color 0.15s ease;
}
.pa-feed-item > a:hover .pa-feed-title { color: #056e4f; text-decoration: underline; }
.pa-feed-ext { font-size: 12px; font-weight: 800; color: #C9A227; flex-shrink: 0; align-self: center; margin-left: auto; }
.pa-ann-compact { display: flex; flex-direction: column; }
.pa-ann-compact .pa-feed-list { max-height: none; overflow-y: visible; padding: 4px 2px; }
.pa-ann-spotlight {
    margin: 10px 11px 6px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
    background: #ffffff;
    transition: border-color .16s ease, box-shadow .16s ease;
}
.pa-ann-compact .pa-ann-spotlight { margin: 8px 0 6px; }
.pa-ann-spotlight:hover { border-color: #056e4f; box-shadow: 0 6px 16px rgba(5, 110, 79, 0.1); }
.pa-ann-spotlight > a { display: block; text-decoration: none !important; color: inherit; }
.pa-ann-spot-media {
    position: relative;
    aspect-ratio: 16 / 9;
    max-height: 185px;
    width: 100%;
    overflow: hidden;
    background: #0f172a;
    display: flex;
    align-items: center;
    justify-content: center;
}
.pa-ann-spot-fb { position: absolute; inset: 0; z-index: 1; display: block; }
.pa-ann-spot-fb[hidden] { display: none !important; }
.pa-ann-spot-media img,
.pa-ann-spot-media img.pa-ann-spot-img { position: relative; z-index: 2; width: 100%; height: 100%; object-fit: cover; display: block; }
.pa-ann-spot-media img.pa-ann-spot-img { position: absolute; inset: 0; }
.pa-ann-spot-media img.pa-ann-spot-img[hidden] { display: none !important; }
.pa-ann-spot-media img.pa-ann-spot-img.is-loaded { background: #ffffff; }
.pa-ann-spot-ph {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 6px;
    color: #ecfdf5;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    padding: 12px;
    text-align: center;
}
.pa-ann-spot-ph-ico { font-size: 28px; line-height: 1; }
.pa-ann-spot-badge {
    position: absolute;
    left: 10px;
    top: 10px;
    z-index: 3;
    padding: 3px 9px;
    border-radius: 999px;
    background: rgba(15, 23, 42, 0.88);
    border: 1px solid rgba(253, 230, 138, 0.72);
    color: #fde68a !important;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.04em;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
}
.pa-ann-spot-body { padding: 10px 12px 12px; text-align: left; }
.pa-ann-spot-title {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    font-size: 13.5px;
    font-weight: 800;
    line-height: 1.38;
    color: #0f172a !important;
}
.pa-ann-spotlight:hover .pa-ann-spot-title { color: #056e4f !important; }
.pa-ann-spot-ex {
    margin: 5px 0 0;
    font-size: 12px;
    line-height: 1.45;
    color: #475569 !important;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.pa-feed-empty { padding: 12px 4px; font-size: 12.5px; color: var(--pa-muted, #64748b); }

/* Modul Data Operasional Terstruktur (Pegawai, Sidang, Ghaib, Statistik) */
.pa-ops-wrap { margin: 18px 0; }
.pa-ops-filter-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
.pa-ops-tab {
    padding: 7px 14px;
    border-radius: 999px;
    border: 1px solid var(--pa-border, #cbd5e1);
    background: var(--pa-surface, #ffffff);
    color: var(--pa-text, #0f172a);
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
}
.pa-ops-tab.is-active, .pa-ops-tab:hover { background: #056e4f; color: #ffffff; border-color: #056e4f; }
.pa-peg-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px 16px;
    margin-block-end: 18px;
}
.pa-peg-tabs {
    display: flex;
    flex-wrap: wrap;
    flex-wrap: balance;
    gap: 8px;
    margin: 0 !important;
}
.pa-peg-tabs .pa-ops-tab {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 13px;
    font-size: 13px;
    transition: background-color 0.16s ease, color 0.16s ease, border-color 0.16s ease;
}
.pa-peg-tab-cnt {
    font-size: 11px;
    font-weight: 800;
    padding: 1px 7px;
    border-radius: 999px;
    background: rgba(5, 110, 79, 0.1);
    color: inherit;
    font-variant-numeric: tabular-nums;
}
.pa-peg-tabs .pa-ops-tab.is-active .pa-peg-tab-cnt,
.pa-peg-tabs .pa-ops-tab:hover .pa-peg-tab-cnt {
    background: rgba(255, 255, 255, 0.22);
}
.pa-peg-tools-right {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    flex: 1 1 240px;
    justify-content: flex-end;
}
.pa-peg-search {
    min-inline-size: 220px;
    max-inline-size: 320px;
    inline-size: 100%;
    padding: 8px 13px;
    font-size: 13px;
}
.pa-pegawai-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}
.pa-inner-layout .pa-pegawai-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}
@media (max-width: 1120px) {
    .pa-pegawai-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 680px) {
    .pa-pegawai-grid,
    .pa-inner-layout .pa-pegawai-grid {
        grid-template-columns: 1fr;
    }
}
.pa-pegawai-card {
    container: pegcard / inline-size;
    background: var(--pa-surface, #ffffff);
    border: 1px solid var(--pa-border, #dce6df);
    position: relative;
}
.pa-pegawai-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(2, 44, 34, 0.11);
    border-color: rgba(5, 110, 79, 0.35);
}
.pa-pegawai-card.is-hidden { display: none; }
.pa-peg-head {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    gap: 14px;
    align-items: center;
}
.pa-pegawai-avatar {
    inline-size: 64px;
    block-size: 64px;
    border-radius: 16px;
    background: linear-gradient(135deg, #022c22, #056e4f);
    color: #E5C158;
    font-weight: 900;
    font-size: 20px;
    letter-spacing: 0.03em;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    overflow: clip;
    border: 2px solid rgba(201, 162, 39, 0.42);
    box-shadow: 0 6px 14px rgba(2, 44, 34, 0.14);
}
.pa-pegawai-avatar img {
    display: block;
    inline-size: 100%;
    block-size: 100%;
    aspect-ratio: 1 / 1;
    object-fit: cover;
    object-position: center top;
    transition: transform 0.4s cubic-bezier(0.22, 1, 0.36, 1);
}
.pa-pegawai-card:hover .pa-pegawai-avatar img,
.pa-pegawai-avatar:hover img {
    transform: scale(1.12);
}
.pa-pegawai-info {
    min-inline-size: 0;
}
.pa-pegawai-cat {
    display: inline-block;
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    padding: 2px 9px;
    border-radius: 999px;
    background: #fef3c7;
    color: #92400e;
    margin-block-end: 6px;
}
.pa-pegawai-cat.is-grp-hakim { background: #ecfdf5; color: #065f46; }
.pa-pegawai-cat.is-grp-kepaniteraan { background: #e0f2fe; color: #075985; }
.pa-pegawai-cat.is-grp-kesekretariatan { background: #f1f5f9; color: #334155; }
.pa-pegawai-cat.is-grp-fungsional { background: #fef3c7; color: #92400e; }
.pa-pegawai-cat.is-grp-pelaksana { background: #e0e7ff; color: #3730a3; }
.pa-pegawai-cat.is-grp-ppnpn { background: #f3e8ff; color: #6b21a8; }
.pa-pegawai-info h3 {
    margin: 0 0 4px !important;
    font-size: 15.5px !important;
    font-weight: 800 !important;
    line-height: 1.35 !important;
    color: var(--pa-ink, #0f172a) !important;
    overflow-wrap: break-word;
    word-break: normal;
}
.pa-pegawai-role {
    margin: 0 !important;
    font-size: 13px;
    font-weight: 600;
    line-height: 1.42;
    color: #056e4f;
    overflow-wrap: break-word;
}
.pa-peg-meta {
    margin: 0;
    padding: 12px 0 0;
    border-block-start: 1px dashed var(--pa-border, #e2e8f0);
    display: flex;
    flex-direction: column;
    gap: 7px;
    font-size: 12.5px;
}
.pa-peg-meta-row {
    display: grid;
    grid-template-columns: 98px minmax(0, 1fr);
    gap: 8px;
    align-items: baseline;
}
.pa-peg-meta-row dt {
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: var(--pa-muted, #64748b);
}
.pa-peg-meta-row dd {
    margin: 0;
    color: var(--pa-ink, #1e293b);
    font-weight: 500;
    line-height: 1.42;
    overflow-wrap: break-word;
}
.pa-peg-nip {
    font-variant-numeric: tabular-nums;
    letter-spacing: 0.01em;
}
.pa-peg-foot {
    align-self: end;
    padding-block-start: 4px;
}
.pa-peg-empty {
    margin: 18px 0 0;
    padding: 20px;
    text-align: center;
    border-radius: 12px;
    background: var(--pa-surface, #f8fafc);
    border: 1px dashed var(--pa-border, #cbd5e1);
    color: var(--pa-muted, #475569);
    font-size: 13.5px;
}
@container pegcard (inline-size < 275px) {
    .pa-peg-head {
        grid-template-columns: 1fr;
        justify-items: center;
        text-align: center;
    }
    .pa-peg-meta-row {
        grid-template-columns: 1fr;
        gap: 2px;
    }
}
.pa-ops-toolbar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 12px; }
.pa-ops-search {
    min-width: 240px;
    flex: 1;
    max-width: 380px;
    padding: 8px 12px;
    border-radius: 10px;
    border: 1px solid var(--pa-border, #cbd5e1);
    background: var(--pa-surface, #ffffff);
    color: var(--pa-text, #0f172a);
}
.pa-ops-meta { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.pa-ops-badge {
    font-size: 11.5px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 999px;
    background: rgba(5, 110, 79, 0.12);
    color: #056e4f;
}
.pa-ops-link-btn {
    padding: 5px 12px;
    border-radius: 8px;
    background: #056e4f;
    color: #ffffff !important;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
}
.pa-table-scroll { overflow-x: auto; border: 1px solid var(--pa-border, #e2e8f0); border-radius: 12px; }
.pa-ops-table { width: 100%; border-collapse: collapse; background: var(--pa-surface, #ffffff); font-size: 13.5px; }
.pa-ops-table th { background: #022c22; color: #ffffff; text-align: left; padding: 10px 12px; font-weight: 700; }
.pa-ops-table td { padding: 10px 12px; border-bottom: 1px solid var(--pa-border, #e2e8f0); vertical-align: top; }
.pa-ops-table tr:last-child td { border-bottom: 0; }

/* Peta & Tabel Wilayah Yurisdiksi Dikelompokkan per Kecamatan */
.pa-yur-group[hidden],
.pa-yur-row[hidden],
.pa-yur-empty-state[hidden],
[data-yur-map-pane][hidden] { display: none !important; }
.pa-yur-map-card {
    background: var(--pa-surface, #ffffff);
    border: 1px solid #d5e6dc;
    border-top: 3px solid #056e4f;
    border-radius: 14px;
    overflow: hidden;
    margin-bottom: 18px;
    box-shadow: 0 8px 24px -10px rgba(4, 57, 39, 0.1);
}
.pa-yur-map-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px 14px;
    padding: 13px 18px;
    background: linear-gradient(90deg, #f4faf7 0%, #ffffff 100%);
    border-bottom: 1px solid #e2e8f0;
}
.pa-yur-map-title-wrap {
    display: flex;
    align-items: center;
    gap: 11px;
    min-width: 0;
}
.pa-yur-map-ico {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: linear-gradient(135deg, #043927 0%, #056e4f 100%);
    color: #E5C158;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.pa-yur-map-title {
    margin: 0;
    font-size: 15.5px;
    font-weight: 800;
    color: #043927;
    line-height: 1.3;
}
.pa-yur-map-sub {
    margin: 2px 0 0;
    font-size: 12px;
    color: #475569;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
}
.pa-yur-map-prov {
    display: inline-flex;
    align-items: center;
    padding: 1px 8px;
    border-radius: 999px;
    background: #ecfdf5;
    border: 1px solid #bbf7d0;
    color: #043927;
    font-size: 11px;
    font-weight: 700;
}
.pa-yur-map-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}
.pa-yur-map-tabs {
    display: inline-flex;
    padding: 3px;
    border-radius: 9px;
    background: #eef5f1;
    border: 1px solid #d5e6dc;
    gap: 3px;
}
.pa-yur-map-tab-btn {
    border: 0;
    border-radius: 7px;
    padding: 5px 11px;
    background: transparent;
    color: #334155;
    font: 700 12px/1.2 'Inter', system-ui, sans-serif;
    cursor: pointer;
    transition: background-color 0.14s ease, color 0.14s ease;
}
.pa-yur-map-tab-btn.is-active {
    background: #056e4f;
    color: #ffffff;
}
.pa-yur-map-ext-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 7px 13px;
    border-radius: 9px;
    background: #ffffff;
    border: 1px solid #056e4f;
    color: #056e4f !important;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none !important;
    transition: background-color 0.15s ease, color 0.15s ease;
}
.pa-yur-map-ext-btn:hover,
.pa-yur-map-ext-btn:focus-visible {
    background: #056e4f;
    color: #ffffff !important;
}
.pa-yur-map-frame-wrap {
    position: relative;
    background: #eef4f1;
}
.pa-yur-map-iframe {
    width: 100%;
    min-height: 280px;
    border: 0;
    display: block;
}
.pa-yur-map-fig {
    margin: 0;
    padding: 14px;
    background: #f8fbf9;
    text-align: center;
}
.pa-yur-map-fig img {
    max-width: 100%;
    max-height: 520px;
    width: auto;
    height: auto;
    border-radius: 10px;
    border: 1px solid #d5e6dc;
    object-fit: contain;
    display: block;
    margin: 0 auto;
}
.pa-yur-map-fig figcaption {
    margin-top: 8px;
    font-size: 12px;
    color: #64748b;
}
.pa-yur-map-link-fallback {
    padding: 18px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    background: #f8fbf9;
    font-size: 13.5px;
    color: #334155;
}
.pa-yur-map-link-fallback p { margin: 0; }
.pa-yur-rad-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
    margin: -2px 0 12px;
}
.pa-yur-rad-btn {
    padding: 6px 13px;
    border-radius: 999px;
    border: 1px solid #cbd5e1;
    background: var(--pa-surface, #ffffff);
    color: #334155;
    font: 700 12.2px/1.2 'Inter', system-ui, sans-serif;
    cursor: pointer;
    transition: background-color 0.14s ease, border-color 0.14s ease, color 0.14s ease;
}
.pa-yur-rad-btn:hover { border-color: #056e4f; color: #056e4f; }
.pa-yur-rad-btn.is-active {
    background: #056e4f;
    border-color: #056e4f;
    color: #ffffff;
}
.pa-yur-table {
    border-collapse: collapse;
    font-size: 13.5px;
}
.pa-yur-table tbody.pa-yur-group + tbody.pa-yur-group {
    border-top: 2px solid #cbd5e1;
}
.pa-yur-no-cell {
    width: 48px;
    text-align: center;
    font-weight: 800;
    font-size: 13px;
    color: #043927;
    background: #f8fbf9;
    border-right: 1px solid #e2e8f0;
    vertical-align: middle !important;
}
.pa-yur-kec-cell {
    width: 24%;
    min-width: 175px;
    background: #f4faf7;
    border-right: 1px solid #d5e6dc;
    vertical-align: middle !important;
}
.pa-yur-kec-name {
    font-size: 14.5px;
    font-weight: 800;
    color: #043927;
    line-height: 1.3;
}
.pa-yur-kec-sub {
    margin-top: 3px;
    font-size: 12px;
    color: #475569;
    line-height: 1.35;
}
.pa-yur-kec-meta {
    display: inline-flex;
    align-items: center;
    margin-top: 7px;
    padding: 2px 9px;
    border-radius: 999px;
    background: rgba(5, 110, 79, 0.1);
    border: 1px solid rgba(5, 110, 79, 0.18);
    color: #043927;
    font-size: 11px;
    font-weight: 700;
}
.pa-yur-table tbody.pa-yur-group tr.pa-yur-row:hover td:not(.pa-yur-kec-cell):not(.pa-yur-no-cell) {
    background: #f8fafc;
}
.pa-yur-desa-name {
    font-weight: 600;
    color: var(--pa-text, #0f172a);
}
.pa-yur-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
}
.pa-yur-chip {
    display: inline-flex;
    align-items: center;
    padding: 3px 9px;
    border-radius: 7px;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    color: #1e293b;
    font-size: 12.2px;
    font-weight: 600;
    line-height: 1.3;
}
.pa-yur-rad-badge {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11.8px;
    font-weight: 700;
    white-space: nowrap;
}
.pa-yur-rad-badge.is-rad-1 { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
.pa-yur-rad-badge.is-rad-2 { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
.pa-yur-rad-badge.is-rad-3 { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; }
.pa-yur-rad-badge.is-rad-khusus { background: #f1f5f9; border: 1px solid #cbd5e1; color: #334155; }
.pa-yur-jarak { font-weight: 600; color: var(--pa-text, #0f172a); }
.pa-yur-biaya { color: #475569; }
.pa-yur-muted { color: #94a3b8; }
@media (max-width: 720px) {
    .pa-yur-map-head { padding: 12px 14px; }
    .pa-yur-map-iframe { height: 300px !important; }
    .pa-yur-table-scroll {
        overflow-x: visible;
        border: 0;
        border-radius: 0;
        background: transparent;
    }
    .pa-yur-table {
        display: block;
        width: 100%;
        background: transparent !important;
    }
    .pa-yur-table thead,
    .pa-yur-no-cell { display: none !important; }
    .pa-yur-table tbody.pa-yur-group {
        display: block;
        background: var(--pa-surface, #ffffff);
        border: 1px solid #d5e6dc;
        border-radius: 12px;
        margin-bottom: 12px;
        overflow: hidden;
        box-shadow: 0 6px 16px -8px rgba(4, 57, 39, 0.12);
    }
    .pa-yur-table tbody.pa-yur-group + tbody.pa-yur-group {
        border-top: 1px solid #d5e6dc;
    }
    .pa-yur-table tr.pa-yur-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 6px 10px;
        padding: 10px 13px;
        border-bottom: 1px solid #eef2f6;
        align-items: center;
    }
    .pa-yur-table tr.pa-yur-row:last-child { border-bottom: 0; }
    .pa-yur-kec-cell {
        grid-column: 1 / -1;
        width: 100%;
        min-width: 0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 6px 10px;
        margin: -10px -13px 6px;
        padding: 10px 13px;
        background: linear-gradient(90deg, #eff8f3 0%, #f8fbf9 100%);
        border-right: 0;
        border-bottom: 1px solid #d5e6dc;
    }
    .pa-yur-kec-meta { margin-top: 0; }
    .pa-yur-table td.pa-yur-desa-cell,
    .pa-yur-table td.pa-yur-rad-cell,
    .pa-yur-table td.pa-yur-info-cell {
        border: 0;
        padding: 0;
        background: transparent !important;
    }
    .pa-yur-table td.pa-yur-desa-cell { grid-column: 1 / 2; }
    .pa-yur-table td.pa-yur-rad-cell { grid-column: 2 / 3; justify-self: end; }
    .pa-yur-table td.pa-yur-info-cell {
        grid-column: 1 / -1;
        font-size: 12.2px;
        color: #475569;
    }
}
.pa-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(165px, 1fr)); gap: 12px; margin-bottom: 16px; }
.pa-kpi-box {
    background: var(--pa-surface, #ffffff);
    border: 1px solid var(--pa-border, #e2e8f0);
    border-left: 4px solid #C9A227;
    border-radius: 12px;
    padding: 12px 14px;
}
.pa-kpi-box span { display: block; font-size: 11.5px; color: var(--pa-muted, #64748b); font-weight: 700; }
.pa-kpi-box strong { display: block; font-size: 22px; color: var(--pa-primary, #056e4f); margin-top: 2px; }
.pa-prog-wrap { display: flex; align-items: center; gap: 8px; }
.pa-prog-bar { flex: 1; height: 8px; border-radius: 999px; background: #e2e8f0; overflow: hidden; }
.pa-prog-bar span { display: block; height: 100%; background: linear-gradient(90deg, var(--pa-green, #056e4f), var(--pa-gold, #C9A227)); }
.pa-stat-breakdown-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-top: 18px; }
@media (max-width: 780px) { .pa-stat-breakdown-grid { grid-template-columns: 1fr; } }
.pa-stat-bd-card { background: var(--pa-surface, #ffffff); border: 1px solid var(--pa-border, #e2e8f0); border-top: 3px solid var(--pa-gold, #C9A227); border-radius: 14px; padding: 16px 18px; text-align: left; }
.pa-stat-bd-head { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 8px; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #e6f0eb; }
.pa-stat-bd-head h3 { margin: 0 !important; font-size: 15px !important; font-weight: 800 !important; color: var(--pa-green-dark, #043927) !important; }
.pa-stat-bd-head span { font-size: 11.5px; font-weight: 700; color: #64748b; }
.pa-stat-bd-pills { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
.pa-stat-pill { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px; background: #f4faf7; border: 1px solid #d5e6dc; font-size: 12px; color: #334155; }
.pa-stat-pill strong { color: var(--pa-green-dark, #043927); font-weight: 800; }
.pa-stat-bd-list { display: flex; flex-direction: column; gap: 9px; }
.pa-stat-bd-row { display: flex; flex-direction: column; gap: 4px; }
.pa-stat-bd-lbl { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; font-size: 12.5px; color: #1e293b; }
.pa-stat-bd-lbl span { font-weight: 600; min-width: 0; overflow-wrap: anywhere; }
.pa-stat-bd-lbl strong { font-weight: 800; color: var(--pa-green-dark, #043927); white-space: nowrap; }
.pa-stat-bd-lbl small { font-weight: 600; color: #64748b; }
/* Statistik Perkara & Statistik Pegawai Analytics Dashboards (v3.2.0) */
.pa-st-dash { display: flex; flex-direction: column; gap: 18px; text-align: left; }
.pa-st-filter-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 12px 18px; }
.pa-st-filter-group { display: flex; flex-direction: column; gap: 4px; }
.pa-st-filter-group label { font-size: 11.5px; font-weight: 700; color: #475569; }
.pa-st-select { min-width: 140px; padding: 7px 12px !important; border-radius: 10px !important; border: 1px solid #cbd5e1 !important; background: #ffffff !important; font-size: 13px !important; font-weight: 700 !important; color: #0f172a !important; }
.pa-stat-src-pill { margin-left: auto; padding: 5px 12px; border-radius: 999px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #043927; font-size: 11.5px; font-weight: 800; }
.pa-stat-if-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; }
.pa-st-panel { background: var(--pa-surface, #ffffff); border: 1px solid #d7e5de; border-radius: 16px; padding: 18px 20px; box-shadow: 0 6px 20px -14px rgba(2, 44, 34, 0.14); }
.pa-st-panel-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; }
.pa-st-panel-head h3 { margin: 0 !important; font-size: 15.5px !important; font-weight: 800 !important; color: #0f172a !important; }
.pa-st-kpis { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; margin-bottom: 18px; }
@media (max-width: 960px) { .pa-st-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 540px) { .pa-st-kpis { grid-template-columns: 1fr; } }
.pa-st-kpi { position: relative; padding: 14px 16px; border-radius: 12px; background: #fafcfb; border: 1px solid #e2ece7; border-top: 3px solid #056e4f; display: flex; flex-direction: column; gap: 4px; }
.pa-st-kpi.is-slate { border-top-color: #64748b; }
.pa-st-kpi.is-emerald { border-top-color: #056e4f; }
.pa-st-kpi.is-amber { border-top-color: #d99316; }
.pa-st-kpi.is-teal { border-top-color: #1d8496; }
.pa-st-kpi.is-terra { border-top-color: #b5453a; }
.pa-st-kpi-idx { position: absolute; top: 10px; right: 12px; font-size: 11px; font-weight: 700; color: #94a3b8; }
.pa-st-kpi-lbl { font-size: 12px; font-weight: 700; color: #475569; padding-right: 14px; }
.pa-st-kpi-val { font-size: 24px; font-weight: 900; line-height: 1.15; font-variant-numeric: tabular-nums; color: #0f172a; }
.pa-st-kpi.is-slate .pa-st-kpi-val { color: #334155; }
.pa-st-kpi.is-emerald .pa-st-kpi-val { color: #056e4f; }
.pa-st-kpi.is-amber .pa-st-kpi-val { color: #c77c09; }
.pa-st-kpi.is-teal .pa-st-kpi-val { color: #166a78; }
.pa-st-kpi.is-terra .pa-st-kpi-val { color: #b5453a; }
.pa-st-kpi-sub { font-size: 11px; color: #64748b; font-weight: 600; }
.pa-st-hbars { display: flex; flex-direction: column; gap: 11px; }
.pa-st-hbar-row { display: grid; grid-template-columns: 165px minmax(0, 1fr) 64px; align-items: center; gap: 12px; }
@media (max-width: 600px) { .pa-st-hbar-row { grid-template-columns: 120px minmax(0, 1fr) 52px; gap: 8px; } }
.pa-st-hbar-lbl { font-size: 12.5px; font-weight: 600; color: #334155; }
.pa-st-hbar-track { height: 11px; border-radius: 999px; background: #eef4f1; overflow: hidden; }
.pa-st-hbar-track span { display: block; height: 100%; border-radius: 999px; transition: width 0.35s ease; }
.pa-st-hbar-track span.is-slate { background: #64748b; }
.pa-st-hbar-track span.is-emerald { background: #056e4f; }
.pa-st-hbar-track span.is-amber { background: #d99316; }
.pa-st-hbar-track span.is-teal { background: #1d8496; }
.pa-st-hbar-track span.is-terra { background: #b5453a; }
.pa-st-hbar-num { font-size: 13px; font-weight: 800; color: #0f172a; text-align: right; font-variant-numeric: tabular-nums; }
.pa-st-ratio-note { margin: 14px 0 0; font-size: 12.5px; color: #475569; }
.pa-st-legend { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 16px; font-size: 12px; font-weight: 600; color: #475569; }
.pa-st-leg { display: inline-flex; align-items: center; gap: 6px; }
.pa-st-leg[hidden] { display: none !important; }
.pa-st-leg i { width: 12px; height: 12px; border-radius: 3px; display: inline-block; }
.pa-st-leg i.is-emerald { background: #056e4f; }
.pa-st-leg i.is-amber { background: #d99316; }
.pa-st-leg i.is-teal { background: #1d8496; }
.pa-st-leg i.is-line-terra { height: 3px; width: 14px; border-radius: 999px; background: #b5453a; }
.pa-st-svg-wrap { width: 100%; overflow-x: auto; }
.pa-st-svg { width: 100%; height: auto; min-width: 520px; display: block; }
.pa-st-gridline { stroke: #e2e8f0; stroke-dasharray: 4 4; stroke-width: 1; }
.pa-st-axis-lbl { font-size: 11px; fill: #64748b; font-weight: 600; }
.pa-st-table-acc { border: 1px solid #d7e5de; border-radius: 14px; padding: 12px 16px; background: #ffffff; }
.pa-st-table-acc summary { cursor: pointer; font-size: 13.5px; font-weight: 800; color: #043927; }
.pa-spg-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; }
.pa-spg-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-top: 16px; }
@media (max-width: 780px) { .pa-spg-grid { grid-template-columns: 1fr; } }
.pa-spg-card { background: var(--pa-surface, #ffffff); border: 1px solid #d7e5de; border-top: 3px solid #056e4f; border-radius: 14px; padding: 16px 18px; }
.pa-spg-card h3 { margin: 0 0 12px !important; font-size: 14.5px !important; font-weight: 800 !important; color: #043927 !important; }
.pa-spg-donut-wrap { display: flex; align-items: center; gap: 20px; flex-wrap: wrap; }
.pa-spg-donut { width: 110px; height: 110px; color: #043927; flex-shrink: 0; }
.pa-spg-dleg { display: flex; flex-direction: column; gap: 8px; flex: 1; min-width: 140px; }
.pa-spg-dleg div { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #334155; }
.pa-spg-dleg i { width: 12px; height: 12px; border-radius: 3px; flex-shrink: 0; }
.pa-spg-dleg strong { margin-left: auto; color: #0f172a; font-variant-numeric: tabular-nums; }
.pa-spg-bars { display: flex; flex-direction: column; gap: 9px; }
.pa-spg-brow { display: grid; grid-template-columns: 92px minmax(0, 1fr) 40px; align-items: center; gap: 10px; }
.pa-spg-blbl { font-size: 12.5px; font-weight: 700; color: #334155; }
.pa-spg-btrack { height: 10px; border-radius: 999px; background: #eef4f1; overflow: hidden; }
.pa-spg-btrack span { display: block; height: 100%; border-radius: 999px; }
.pa-spg-bnum { text-align: right; font-size: 12.5px; font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums; }
html[data-pa-theme="dark"] .pa-st-panel,html[data-pa-theme="dark"] .pa-st-table-acc,html[data-pa-theme="dark"] .pa-spg-card { background: #14241c; border-color: #2f4e3d; color: #e6f4ee; }
html[data-pa-theme="dark"] .pa-st-panel-head h3,html[data-pa-theme="dark"] .pa-spg-card h3,html[data-pa-theme="dark"] .pa-st-table-acc summary { color: #E5C158 !important; }
html[data-pa-theme="dark"] .pa-st-select { background: #101e17 !important; border-color: #355241 !important; color: #e6f4ee !important; }
html[data-pa-theme="dark"] .pa-stat-src-pill { background: #122a20; border-color: #2c5b43; color: #6ee7b7; }
html[data-pa-theme="dark"] .pa-st-kpi { background: #182c22; border-color: #2f4e3d; }
html[data-pa-theme="dark"] .pa-st-kpi-lbl,html[data-pa-theme="dark"] .pa-st-hbar-lbl,html[data-pa-theme="dark"] .pa-st-ratio-note,html[data-pa-theme="dark"] .pa-st-legend,html[data-pa-theme="dark"] .pa-spg-dleg div,html[data-pa-theme="dark"] .pa-spg-blbl,html[data-pa-theme="dark"] .pa-st-filter-group label { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-st-kpi-val,html[data-pa-theme="dark"] .pa-st-hbar-num,html[data-pa-theme="dark"] .pa-spg-dleg strong,html[data-pa-theme="dark"] .pa-spg-bnum { color: #f8fafc; }
.pa-spg-title { margin: 0; font-size: 1.2rem; color: #043927; }
.pa-spg-sub { margin: 3px 0 0; font-size: 12.5px; color: #64748b; }
html[data-pa-theme="dark"] .pa-spg-title { color: #E5C158; }
html[data-pa-theme="dark"] .pa-spg-sub { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-st-kpi.is-slate .pa-st-kpi-val { color: #e2e8f0; }
html[data-pa-theme="dark"] .pa-st-kpi.is-emerald .pa-st-kpi-val { color: #34d399; }
html[data-pa-theme="dark"] .pa-st-kpi.is-amber .pa-st-kpi-val { color: #fbbf24; }
html[data-pa-theme="dark"] .pa-st-kpi.is-teal .pa-st-kpi-val { color: #38bdf8; }
html[data-pa-theme="dark"] .pa-st-kpi.is-terra .pa-st-kpi-val { color: #f87171; }
html[data-pa-theme="dark"] .pa-st-hbar-track,html[data-pa-theme="dark"] .pa-spg-btrack { background: #0f1d16; }
html[data-pa-theme="dark"] .pa-st-gridline { stroke: #294536; }
html[data-pa-theme="dark"] .pa-st-axis-lbl { fill: #94a3b8; }
html[data-pa-theme="dark"] .pa-spg-donut { color: #E5C158; }

/* Interactive Statistik Perkara -> Daftar Perkara Drill-Down & Hover Preview (Opsi A) */
.pa-st-jump-btn { display: inline-flex; align-items: center; gap: 5px; padding: 6px 13px; border-radius: 999px; background: #056e4f; color: #ffffff !important; font-size: 12px; font-weight: 800; text-decoration: none !important; transition: background-color 0.16s ease, transform 0.16s ease; }
.pa-st-jump-btn:hover, .pa-st-jump-btn:focus-visible { background: #043927; transform: translateY(-1px); color: #ffffff !important; outline: 2px solid #C9A227; outline-offset: 2px; }
.pa-st-hint-pill { font-size: 11.5px; font-weight: 700; color: #475569; background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 999px; padding: 3px 10px; }
.pa-st-kpi[data-st-drill-bucket], .pa-st-kpi.is-widget-link { cursor: pointer; text-decoration: none !important; color: inherit; transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease; }
.pa-st-kpi[data-st-drill-bucket]:hover, .pa-st-kpi[data-st-drill-bucket]:focus-visible, .pa-st-kpi.is-widget-link:hover, .pa-st-kpi.is-widget-link:focus-visible { transform: translateY(-2px); box-shadow: 0 10px 22px -12px rgba(4, 57, 39, 0.34); border-color: #056e4f; outline: 2px solid #056e4f; outline-offset: 1px; }
.pa-st-kpi.is-drill-active { border-color: #056e4f; box-shadow: 0 0 0 2px #056e4f, 0 10px 22px -12px rgba(4, 57, 39, 0.34); background: #ecfdf5; }
.pa-st-kpi-cta { margin-top: 2px; font-size: 11px; font-weight: 700; color: #056e4f; opacity: 0.85; }
.pa-smk.is-widget-link { text-decoration: none !important; color: inherit; cursor: pointer; transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease; }
.pa-smk.is-widget-link:hover, .pa-smk.is-widget-link:focus-visible { transform: translateY(-1px); border-color: #056e4f; box-shadow: 0 6px 14px -10px rgba(4, 57, 39, 0.35); outline: 2px solid #056e4f; outline-offset: 1px; }
.pa-st-hbar-row[data-st-drill-bucket] { cursor: pointer; border-radius: 8px; padding: 3px 6px; margin: 0 -6px; transition: background-color 0.14s ease; }
.pa-st-hbar-row[data-st-drill-bucket]:hover, .pa-st-hbar-row[data-st-drill-bucket]:focus-visible, .pa-st-hbar-row.is-drill-active { background: #ecfdf5; outline: 1px solid #86efac; outline-offset: 0; }
.pa-st-svg .pa-st-bar-hit, .pa-st-svg .pa-st-pt-hit, .pa-st-svg .pa-st-axis-lbl.is-clickable { cursor: pointer; transition: opacity 0.15s ease, transform 0.15s ease; }
.pa-st-svg .pa-st-bar-hit:hover, .pa-st-svg .pa-st-bar-hit:focus-visible { opacity: 0.82; stroke: #043927; stroke-width: 1.5; outline: none; }
.pa-st-svg .pa-st-pt-hit:hover, .pa-st-svg .pa-st-pt-hit:focus-visible { r: 6.5; outline: none; }
.pa-st-svg .pa-st-axis-lbl.is-clickable:hover, .pa-st-svg .pa-st-axis-lbl.is-clickable:focus-visible { fill: #056e4f; font-weight: 800; outline: none; }
.pa-st-td-drill { cursor: pointer; transition: background-color 0.12s ease, color 0.12s ease; font-variant-numeric: tabular-nums; }
.pa-st-td-drill:hover, .pa-st-td-drill:focus-visible { background: #ecfdf5 !important; color: #043927; font-weight: 800; outline: 1px solid #056e4f; outline-offset: -1px; }
.pa-st-col-act { text-align: right; white-space: nowrap; }
.pa-st-row-drill-btn { padding: 4px 9px; border-radius: 7px; border: 1px solid #056e4f; background: #ecfdf5; color: #043927; font-size: 11.5px; font-weight: 700; cursor: pointer; transition: background-color 140ms ease, border-color 140ms ease, color 140ms ease, transform 120ms cubic-bezier(0.23, 1, 0.32, 1); }
.pa-st-row-drill-btn:active { transform: scale(0.97); }
.pa-st-row-drill-btn:hover, .pa-st-row-drill-btn:focus-visible { background: #056e4f; color: #ffffff; outline: 2px solid #C9A227; outline-offset: 1px; }
.pa-stat-pill.is-interactive { border: 1px solid #cbd5e1; cursor: pointer; font: inherit; transition: background-color 140ms ease, border-color 140ms ease, color 140ms ease, transform 120ms cubic-bezier(0.23, 1, 0.32, 1); }
.pa-stat-pill.is-interactive:active { transform: scale(0.97); }
.pa-stat-pill.is-interactive:hover, .pa-stat-pill.is-interactive:focus-visible, .pa-stat-pill.is-interactive.is-drill-active { background: #056e4f; border-color: #056e4f; color: #ffffff; }
.pa-stat-pill.is-interactive:hover strong, .pa-stat-pill.is-interactive.is-drill-active strong { color: #ffffff; }
.pa-stat-bd-row.is-interactive { cursor: pointer; padding: 5px 7px; margin: 0 -7px; border-radius: 8px; transition: background-color 0.14s ease; }
.pa-stat-bd-row.is-interactive:hover, .pa-stat-bd-row.is-interactive:focus-visible, .pa-stat-bd-row.is-interactive.is-drill-active { background: #ecfdf5; outline: 1px solid #86efac; }

/* Floating hover preview tooltip */
.pa-st-hover-tip { position: fixed; z-index: 9990; width: min(310px, calc(100vw - 24px)); padding: 11px 13px; border-radius: 12px; background: #043927; color: #f8fafc; border: 1px solid #C9A227; box-shadow: 0 18px 36px -12px rgba(2, 44, 34, 0.55); pointer-events: none; font-size: 12px; line-height: 1.45; }
.pa-st-hover-tip[hidden] { display: none !important; }
.pa-st-tip-title { font-weight: 800; color: #E5C158; margin-bottom: 3px; font-size: 12.5px; }
.pa-st-tip-cnt { color: #d1fae5; font-weight: 600; margin-bottom: 5px; }
.pa-st-tip-list { margin: 0 0 6px; padding-left: 16px; color: #f1f5f9; font-size: 11.5px; }
.pa-st-tip-list li { margin-bottom: 2px; }
.pa-st-tip-cta { font-size: 11px; font-weight: 700; color: #fde68a; border-top: 1px solid rgba(255, 255, 255, 0.16); padding-top: 5px; }

/* Integrated Opsi A #daftar-perkara Panel */
.pa-st-cases-panel { scroll-margin-top: 96px; border-top: 4px solid #056e4f; display: flex; flex-direction: column; gap: 12px; }
.pa-st-cases-title-grp { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.pa-st-chips { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.pa-st-chip { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px; background: #ecfdf5; border: 1px solid #86efac; color: #065f46; font-size: 11.5px; font-weight: 700; }
.pa-st-chip-x { border: 0; background: transparent; color: #065f46; font-size: 14px; font-weight: 900; line-height: 1; padding: 0 2px; cursor: pointer; }
.pa-st-chip-x:hover { color: #991b1b; }
.pa-st-chip-reset { padding: 4px 10px; border-radius: 999px; border: 1px solid #cbd5e1; background: #ffffff; color: #334155; font-size: 11.5px; font-weight: 700; cursor: pointer; }
.pa-st-chip-reset:hover { border-color: #b91c1c; color: #b91c1c; }
.pa-st-case-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; }
.pa-st-case-q { flex: 1 1 240px; min-width: 200px; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 9px; font-size: 13px; background: #f8fafc; color: #0f172a; }
.pa-st-case-q:focus { outline: none; border-color: #056e4f; background: #ffffff; }
.pa-st-case-selects { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.pa-st-case-sel { min-width: 120px; padding: 6px 10px !important; font-size: 12.5px !important; }
.pa-st-bucket-pills { display: flex; flex-wrap: wrap; gap: 6px; }
.pa-st-case-notice { padding: 9px 12px; border-radius: 9px; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: 12.5px; display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
.pa-st-case-notice[hidden] { display: none !important; }
.pa-st-cases-panel .pa-slp-live { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px; background: #ecfdf5; border: 1px solid #86efac; color: #065f46; font-size: 11px; font-weight: 800; }
.pa-st-cases-panel .pa-slp-live.is-lipa { background: #fefce8; border-color: #fde68a; color: #854d0e; }
.pa-st-cases-panel .pa-slp-ext { display: inline-flex; align-items: center; gap: 5px; padding: 6px 13px; border-radius: 8px; background: #056e4f; color: #ffffff !important; font-size: 12px; font-weight: 700; text-decoration: none !important; }
.pa-st-cases-panel .pa-slp-ext:hover { background: #043927; }
.pa-st-cases-panel .pa-slp-pill { padding: 5px 11px; border-radius: 999px; border: 1px solid #cbd5e1; background: #ffffff; color: #334155; font-size: 11.5px; font-weight: 700; cursor: pointer; transition: background-color 140ms ease, border-color 140ms ease, color 140ms ease, transform 120ms cubic-bezier(0.23, 1, 0.32, 1); }
.pa-st-cases-panel .pa-slp-pill:active { transform: scale(0.97); }
.pa-st-cases-panel .pa-slp-pill.is-active, .pa-st-cases-panel .pa-slp-pill:hover { background: #056e4f; border-color: #056e4f; color: #ffffff; }
.pa-st-cases-panel .pa-slp-tbl-wrap { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; border: 1px solid #e2e8f0; border-radius: 10px; }
.pa-st-cases-panel .pa-slp-tbl { width: 100%; border-collapse: collapse; font-size: 12.8px; font-variant-numeric: tabular-nums; margin: 0; }
.pa-st-cases-panel .pa-slp-tbl th { background: #043927; color: #ffffff; font-weight: 700; text-align: left; padding: 9px 12px; font-size: 11.5px; letter-spacing: 0.03em; text-transform: uppercase; white-space: nowrap; }
.pa-st-cases-panel .pa-slp-tbl td { padding: 9px 12px; border-bottom: 1px solid #edf2f7; vertical-align: middle; color: #1e293b; }
.pa-st-cases-panel .pa-slp-tbl tbody tr:last-child td { border-bottom: 0; }
.pa-st-cases-panel .pa-slp-tbl tbody tr:nth-child(even) { background: #f9fcfa; }
.pa-st-cases-panel .pa-slp-tbl tbody tr:hover { background: #ecfdf5; }
.pa-st-cases-panel .pa-slp-no { font-weight: 800; color: #043927; white-space: nowrap; display: block; font-size: 13px; }
.pa-st-cases-panel .pa-slp-date { font-size: 11px; color: #64748b; display: block; margin-top: 2px; }
.pa-st-cases-panel .pa-slp-klas { display: inline-block; padding: 2px 8px; border-radius: 6px; background: #fefce8; border: 1px solid #f3dfa0; color: #854d0e; font-size: 11px; font-weight: 700; white-space: nowrap; }
.pa-st-cases-panel .pa-slp-pihak { max-width: 260px; font-size: 12.2px; color: #475569; line-height: 1.4; display: inline-block; }
.pa-st-cases-panel .pa-slp-status { display: inline-block; padding: 3px 9px; border-radius: 999px; background: #e0f2fe; color: #075985; font-size: 11px; font-weight: 700; }
.pa-st-cases-panel .pa-slp-status.is-done { background: #dcfce7; color: #166534; }
.pa-st-cases-panel .pa-slp-status.is-sidang { background: #fef3c7; color: #92400e; }
.pa-st-cases-panel .pa-slp-lama { font-weight: 700; color: #475569; white-space: nowrap; font-size: 12px; }
.pa-st-cases-panel .pa-slp-detil { display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 6px; border: 1px solid #056e4f; color: #056e4f !important; font-size: 11.5px; font-weight: 700; text-decoration: none !important; white-space: nowrap; }
.pa-st-cases-panel .pa-slp-detil:hover { background: #056e4f; color: #ffffff !important; }
.pa-st-cases-panel .pa-slp-foot { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; font-size: 11.5px; color: #64748b; }
.pa-st-case-empty { text-align: center; padding: 20px 14px !important; color: #64748b; font-weight: 600; }
.pa-st-case-pager { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; font-size: 12.5px; color: #475569; }
.pa-st-pager-btns { display: inline-flex; align-items: center; gap: 8px; }
.pa-st-pg-btn { padding: 5px 11px; border-radius: 8px; border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a; font-size: 12px; font-weight: 700; cursor: pointer; }
.pa-st-pg-btn:hover:not(:disabled) { border-color: #056e4f; background: #ecfdf5; color: #043927; }
.pa-st-pg-btn:disabled { opacity: 0.48; cursor: not-allowed; }
.pa-st-pg-info { font-size: 12px; font-weight: 700; color: #334155; }
@media (max-width: 680px) {
    .pa-st-cases-panel .pa-slp-tbl-wrap { border: 0; overflow-x: visible; }
    .pa-st-cases-panel .pa-slp-tbl, .pa-st-cases-panel .pa-slp-tbl tbody, .pa-st-cases-panel .pa-slp-tbl tr, .pa-st-cases-panel .pa-slp-tbl td { display: block; width: 100%; box-sizing: border-box; }
    .pa-st-cases-panel .pa-slp-tbl thead { display: none; }
    .pa-st-cases-panel .pa-slp-tbl tbody tr { background: #ffffff !important; border: 1px solid #d5e6dc; border-left: 4px solid #056e4f; border-radius: 10px; padding: 10px 12px; margin-bottom: 10px; box-shadow: 0 3px 10px -8px rgba(2, 44, 34, 0.25); }
    .pa-st-cases-panel .pa-slp-tbl td { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; padding: 5px 0; border-bottom: 1px dashed #e2e8f0; text-align: right; }
    .pa-st-cases-panel .pa-slp-tbl td:last-child { border-bottom: 0; padding-top: 7px; }
    .pa-st-cases-panel .pa-slp-tbl td::before { content: attr(data-label); font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; text-align: left; flex-shrink: 0; }
    .pa-st-cases-panel .pa-slp-pihak { max-width: none; }
}
html[data-pa-theme="dark"] .pa-st-hint-pill { background: #102019; border-color: #2c4c3b; color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-st-kpi.is-drill-active { background: #123428; border-color: #34d399; box-shadow: 0 0 0 2px #34d399; }
html[data-pa-theme="dark"] .pa-st-kpi-cta { color: #6ee7b7; }
html[data-pa-theme="dark"] .pa-st-hbar-row[data-st-drill-bucket]:hover, html[data-pa-theme="dark"] .pa-st-hbar-row.is-drill-active, html[data-pa-theme="dark"] .pa-stat-bd-row.is-interactive:hover, html[data-pa-theme="dark"] .pa-stat-bd-row.is-interactive.is-drill-active { background: #123428; outline-color: #34d399; }
html[data-pa-theme="dark"] .pa-st-td-drill:hover, html[data-pa-theme="dark"] .pa-st-td-drill:focus-visible { background: #123428 !important; color: #a7f3d0; outline-color: #34d399; }
html[data-pa-theme="dark"] .pa-st-row-drill-btn { background: #123428; border-color: #34d399; color: #a7f3d0; }
html[data-pa-theme="dark"] .pa-st-row-drill-btn:hover { background: #056e4f; color: #ffffff; }
html[data-pa-theme="dark"] .pa-st-chip { background: #123428; border-color: #2c5b43; color: #a7f3d0; }
html[data-pa-theme="dark"] .pa-st-chip-x { color: #a7f3d0; }
html[data-pa-theme="dark"] .pa-st-chip-reset, html[data-pa-theme="dark"] .pa-st-pg-btn { background: #101e17; border-color: #355241; color: #e2e8f0; }
html[data-pa-theme="dark"] .pa-st-case-q { background: #101e17; border-color: #355241; color: #e6f4ee; }
html[data-pa-theme="dark"] .pa-st-case-notice { background: #3b2f10; border-color: #92400e; color: #fde68a; }
html[data-pa-theme="dark"] .pa-st-cases-panel .pa-slp-live.is-lipa { background: #3b2f10; border-color: #92400e; color: #fde68a; }
html[data-pa-theme="dark"] .pa-st-cases-panel .pa-slp-pill { background: #132822; border-color: #1f3a31; color: #e2e8f0; }
html[data-pa-theme="dark"] .pa-st-cases-panel .pa-slp-pill.is-active, html[data-pa-theme="dark"] .pa-st-cases-panel .pa-slp-pill:hover { background: #056e4f; border-color: #34d399; color: #ffffff; }
html[data-pa-theme="dark"] .pa-st-cases-panel .pa-slp-tbl-wrap { border-color: #294536; }
html[data-pa-theme="dark"] .pa-st-cases-panel .pa-slp-tbl td { color: #e2e8f0; border-color: #1f3a31; }
html[data-pa-theme="dark"] .pa-st-cases-panel .pa-slp-tbl tbody tr:nth-child(even) { background: #132822; }
html[data-pa-theme="dark"] .pa-st-cases-panel .pa-slp-tbl tbody tr:hover { background: #1a352c; }
html[data-pa-theme="dark"] .pa-st-cases-panel .pa-slp-no { color: #a7f3d0; }
html[data-pa-theme="dark"] .pa-st-cases-panel .pa-slp-date, html[data-pa-theme="dark"] .pa-st-cases-panel .pa-slp-foot, html[data-pa-theme="dark"] .pa-st-case-pager, html[data-pa-theme="dark"] .pa-st-pg-info { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-st-cases-panel .pa-slp-pihak, html[data-pa-theme="dark"] .pa-st-cases-panel .pa-slp-lama { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-st-cases-panel .pa-slp-klas { background: #3b2f10; border-color: #92400e; color: #fde68a; }
@media (max-width: 680px) {
    html[data-pa-theme="dark"] .pa-st-cases-panel .pa-slp-tbl tbody tr { background: #132822 !important; border-color: #264639; }
}
.pa-flyer-figure {
    margin: 18px 0 22px;
    background: var(--pa-surface, #ffffff);
    border: 1px solid var(--pa-border, #e2e8f0);
    border-top: 3px solid #C9A227;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 10px 24px -16px rgba(2, 44, 34, 0.28);
}
.pa-flyer-link { display: block; line-height: 0; }
.pa-flyer-link img { width: 100%; height: auto; display: block; }
.pa-flyer-caption {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px 14px;
    padding: 12px 16px;
    background: var(--pa-soft, #f8fafc);
    border-top: 1px solid var(--pa-border, #e2e8f0);
    font-size: 13px;
    color: var(--pa-text, #1e293b);
}
.pa-flyer-caption strong { color: var(--pa-primary, #056e4f); }
.pa-flyer-dl {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 11px;
    border-radius: 8px;
    border: 1px solid #056e4f;
    background: #ecfdf5;
    color: #064e3b;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
}
.pa-flyer-dl:hover,
.pa-flyer-dl:focus-visible { background: #056e4f; color: #ffffff; text-decoration: none; }
html[data-pa-theme="dark"] .pa-flyer-figure { background: #13221a; border-color: #284738; }
html[data-pa-theme="dark"] .pa-flyer-caption { background: #0d1f16; border-top-color: #284738; color: #e6f4ee; }
html[data-pa-theme="dark"] .pa-flyer-caption strong { color: #E5C158; }
html[data-pa-theme="dark"] .pa-flyer-dl { background: #183628; border-color: #34d399; color: #d1fae5; }

html[data-pa-theme="dark"] .pa-feed-card,
html[data-pa-theme="dark"] .pa-pegawai-card,
html[data-pa-theme="dark"] .pa-kpi-box,
html[data-pa-theme="dark"] .pa-ops-table,
html[data-pa-theme="dark"] .pa-ops-tab,
html[data-pa-theme="dark"] .pa-ops-search,
html[data-pa-theme="dark"] #pa-cmdk-dialog {
    background: #182a20;
    border-color: #355241;
    color: #e6f4ee;
}
html[data-pa-theme="dark"] .pa-feed-card {
    background: #13221a;
    border-color: #284738;
    color: #e6f4ee;
}
html[data-pa-theme="dark"] .pa-feed-card .pa-feed-card-head {
    background: #0f1d17 !important;
    border-bottom-color: #284738 !important;
    color: #f8fafc !important;
}
html[data-pa-theme="dark"] section.pa-feeds-section .pa-feed-card .pa-feed-card-head h3,
html[data-pa-theme="dark"] .pa-feed-card-head .pa-feed-head-left h3 { color: #f8fafc !important; }
html[data-pa-theme="dark"] .pa-feed-card .pa-feed-pill { background: rgba(16, 185, 129, 0.16); border-color: rgba(110, 231, 183, 0.35); color: #a7f3d0 !important; }
html[data-pa-theme="dark"] .pa-feed-card.is-ma .pa-feed-pill { background: rgba(59, 130, 246, 0.18); border-color: rgba(147, 197, 253, 0.38); color: #bfdbfe !important; }
html[data-pa-theme="dark"] .pa-feed-card.is-badilag .pa-feed-pill { background: rgba(245, 158, 11, 0.18); border-color: rgba(253, 230, 138, 0.38); color: #fde68a !important; }
html[data-pa-theme="dark"] section.pa-feeds-section .pa-feed-card .pa-feed-card-head a.pa-feed-more,
html[data-pa-theme="dark"] .pa-feed-card-head .pa-feed-more { color: #fde68a !important; }
html[data-pa-theme="dark"] .pa-feed-item,
html[data-pa-theme="dark"] .pa-ops-table td,
html[data-pa-theme="dark"] .pa-table-scroll { border-color: #2c4637; }
html[data-pa-theme="dark"] .pa-feed-title { color: #e6f4ee; }
html[data-pa-theme="dark"] .pa-feed-date { background: #262010; border-color: #5c4818; color: #fde68a; }
html[data-pa-theme="dark"] .pa-pegawai-info h3 { color: #f0fdf4 !important; }
html[data-pa-theme="dark"] .pa-pegawai-role { color: #6ee7b7; }
html[data-pa-theme="dark"] .pa-peg-meta { border-block-start-color: #2c4637; }
html[data-pa-theme="dark"] .pa-peg-meta-row dt { color: #94a3b8; }
html[data-pa-theme="dark"] .pa-peg-meta-row dd { color: #e2e8f0; }
html[data-pa-theme="dark"] .pa-pegawai-cat { background: rgba(245, 158, 11, 0.2); color: #fcd34d; }
html[data-pa-theme="dark"] .pa-pegawai-cat.is-grp-hakim { background: rgba(16, 185, 129, 0.2); color: #6ee7b7; }
html[data-pa-theme="dark"] .pa-pegawai-cat.is-grp-kepaniteraan { background: rgba(14, 165, 233, 0.2); color: #7dd3fc; }
html[data-pa-theme="dark"] .pa-pegawai-cat.is-grp-kesekretariatan { background: rgba(148, 163, 184, 0.2); color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-pegawai-cat.is-grp-fungsional { background: rgba(245, 158, 11, 0.22); color: #fcd34d; }
html[data-pa-theme="dark"] .pa-pegawai-cat.is-grp-pelaksana { background: rgba(99, 102, 241, 0.24); color: #c7d2fe; }
html[data-pa-theme="dark"] .pa-pegawai-cat.is-grp-ppnpn { background: rgba(168, 85, 247, 0.22); color: #d8b4fe; }
html[data-pa-theme="dark"] .pa-peg-empty { background: #14241c; border-color: #355241; color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-cmdk-item small,
html[data-pa-theme="dark"] .pa-kpi-box span { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-kpi-box strong,
html[data-pa-theme="dark"] .pa-cmdk-item strong { color: #E5C158; }
html[data-pa-theme="dark"] .pa-stat-bd-card { background: #182a20; border-color: #355241; color: #e6f4ee; }
html[data-pa-theme="dark"] .pa-stat-bd-head { border-bottom-color: #2c4637; }
html[data-pa-theme="dark"] .pa-stat-bd-head h3 { color: var(--pa-gold-light, #E5C158) !important; }
html[data-pa-theme="dark"] .pa-stat-bd-head span,
html[data-pa-theme="dark"] .pa-stat-bd-lbl small { color: #94a3b8; }
html[data-pa-theme="dark"] .pa-stat-pill { background: #102019; border-color: #2c4637; color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-stat-pill strong,
html[data-pa-theme="dark"] .pa-stat-bd-lbl strong { color: var(--pa-gold-light, #E5C158); }
html[data-pa-theme="dark"] .pa-stat-bd-lbl { color: #e6f4ee; }
html[data-pa-theme="dark"] .pa-prog-bar { background: #102019; }
html[data-pa-theme="dark"] .pa-feed-item > a:hover .pa-feed-title,
html[data-pa-theme="dark"] .pa-ann-spotlight:hover .pa-ann-spot-title { color: #6ee7b7 !important; }
html[data-pa-theme="dark"] .pa-ann-spotlight { background: #182a20; border-color: #2c4c3b; }
html[data-pa-theme="dark"] .pa-ann-spot-title { color: #f8fafc !important; }
html[data-pa-theme="dark"] .pa-ann-spot-ex { color: #cbd5e1 !important; }
html[data-pa-theme="dark"] .pa-ann-spot-media img.pa-ann-spot-img.is-loaded { background: #13221a; }
html[data-pa-theme="dark"] .pa-ops-badge { background: rgba(110, 231, 183, 0.14); color: #6ee7b7; }
html[data-pa-theme="dark"] .pa-cmdk-badge { background: rgba(229, 193, 88, 0.2); color: #fcd34d; }
html[data-pa-theme="dark"] .pa-yur-map-card,
html[data-pa-theme="dark"] .pa-yur-rad-btn,
html[data-pa-theme="dark"] .pa-yur-table tbody.pa-yur-group {
    background: #182a20;
    border-color: #355241;
    color: #e6f4ee;
}
html[data-pa-theme="dark"] .pa-yur-map-head {
    background: linear-gradient(90deg, #13221a 0%, #182a20 100%);
    border-bottom-color: #2c4637;
}
html[data-pa-theme="dark"] .pa-yur-map-title,
html[data-pa-theme="dark"] .pa-yur-kec-name,
html[data-pa-theme="dark"] .pa-yur-no-cell { color: #f0fdf4; }
html[data-pa-theme="dark"] .pa-yur-map-sub,
html[data-pa-theme="dark"] .pa-yur-kec-sub,
html[data-pa-theme="dark"] .pa-yur-biaya,
html[data-pa-theme="dark"] .pa-yur-map-fig figcaption { color: #94a3b8; }
html[data-pa-theme="dark"] .pa-yur-map-prov,
html[data-pa-theme="dark"] .pa-yur-kec-meta {
    background: rgba(16, 185, 129, 0.18);
    border-color: rgba(110, 231, 183, 0.3);
    color: #6ee7b7;
}
html[data-pa-theme="dark"] .pa-yur-map-tabs { background: #102019; border-color: #2c4637; }
html[data-pa-theme="dark"] .pa-yur-map-tab-btn { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-yur-map-tab-btn.is-active,
html[data-pa-theme="dark"] .pa-yur-rad-btn.is-active { background: #056e4f; border-color: #056e4f; color: #ffffff; }
html[data-pa-theme="dark"] .pa-yur-map-ext-btn { background: #102019; border-color: #34d399; color: #6ee7b7 !important; }
html[data-pa-theme="dark"] .pa-yur-map-ext-btn:hover { background: #056e4f; color: #ffffff !important; }
html[data-pa-theme="dark"] .pa-yur-map-frame-wrap,
html[data-pa-theme="dark"] .pa-yur-map-fig,
html[data-pa-theme="dark"] .pa-yur-map-link-fallback { background: #102019; color: #e6f4ee; }
html[data-pa-theme="dark"] .pa-yur-map-fig img { border-color: #2c4637; }
html[data-pa-theme="dark"] .pa-yur-table tbody.pa-yur-group + tbody.pa-yur-group { border-top-color: #355241; }
html[data-pa-theme="dark"] .pa-yur-no-cell,
html[data-pa-theme="dark"] .pa-yur-kec-cell {
    background: #13221a;
    border-color: #2c4637;
}
html[data-pa-theme="dark"] .pa-yur-table tbody.pa-yur-group tr.pa-yur-row:hover td:not(.pa-yur-kec-cell):not(.pa-yur-no-cell) {
    background: #1d3226;
}
html[data-pa-theme="dark"] .pa-yur-desa-name,
html[data-pa-theme="dark"] .pa-yur-jarak { color: #e6f4ee; }
html[data-pa-theme="dark"] .pa-yur-chip { background: #102019; border-color: #2c4637; color: #dbe7e0; }
html[data-pa-theme="dark"] .pa-yur-rad-badge.is-rad-1 { background: rgba(16, 185, 129, 0.18); border-color: rgba(110, 231, 183, 0.35); color: #6ee7b7; }
html[data-pa-theme="dark"] .pa-yur-rad-badge.is-rad-2 { background: rgba(245, 158, 11, 0.2); border-color: rgba(252, 211, 77, 0.35); color: #fcd34d; }
html[data-pa-theme="dark"] .pa-yur-rad-badge.is-rad-3 { background: rgba(14, 165, 233, 0.18); border-color: rgba(125, 211, 252, 0.35); color: #7dd3fc; }
html[data-pa-theme="dark"] .pa-yur-rad-badge.is-rad-khusus { background: rgba(148, 163, 184, 0.2); border-color: rgba(203, 213, 225, 0.3); color: #cbd5e1; }
@media (max-width: 720px) {
    html[data-pa-theme="dark"] .pa-yur-table tr.pa-yur-row { border-bottom-color: #2c4637; }
    html[data-pa-theme="dark"] .pa-yur-kec-cell {
        background: linear-gradient(90deg, #13221a 0%, #182a20 100%);
        border-bottom-color: #2c4637;
    }
    html[data-pa-theme="dark"] .pa-yur-table td.pa-yur-info-cell { color: #cbd5e1; }
}

/* Direktori Putusan Satker (MA RI) */
.pa-dirput-card {
    background: var(--pa-surface, #ffffff);
    border: 1px solid #d5e6dc;
    border-top: 4px solid var(--pa-green, #056e4f);
    border-radius: 16px;
    padding: 20px 22px;
    box-shadow: 0 8px 24px rgba(2, 44, 34, 0.06);
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.pa-dirput-head {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 12px;
    padding-bottom: 12px;
    border-bottom: 1px solid #e6efe9;
}
.pa-dirput-kicker {
    display: inline-block;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.08em;
    color: var(--pa-green, #056e4f);
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    border-radius: 999px;
    padding: 3px 10px;
    margin-bottom: 6px;
}
.pa-dirput-head h3 {
    margin: 0;
    font-size: 20px;
    line-height: 1.25;
    color: #022c22;
    font-weight: 800;
}
.pa-dirput-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.pa-dirput-btn-ghost,
.pa-dirput-btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 12.5px;
    font-weight: 700;
    padding: 7px 13px;
    border-radius: 999px;
    text-decoration: none;
    transition: transform .15s ease, background .15s ease;
}
.pa-dirput-btn-ghost {
    color: var(--pa-green-dark, #043927);
    background: #f0f9f4;
    border: 1px solid #b7dfd0;
}
.pa-dirput-btn-ghost:hover { background: #dff4ea; transform: translateY(-1px); }
.pa-dirput-btn-primary {
    color: #ffffff;
    background: linear-gradient(135deg, #056e4f, #043927);
    border: 1px solid #043927;
}
.pa-dirput-btn-primary:hover { background: #022c22; color: #E5C158; transform: translateY(-1px); }
.pa-dirput-search {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}
.pa-dirput-search input[type="search"] {
    flex: 1 1 220px;
    padding: 9px 14px;
    border: 1.5px solid #cbd5e1;
    border-radius: 10px;
    font-size: 13.5px;
    background: #f8fafc;
    color: #0f172a;
}
.pa-dirput-search input[type="search"]:focus {
    background: #ffffff;
    border-color: var(--pa-green, #056e4f);
}
.pa-dirput-search button {
    padding: 9px 18px;
    border-radius: 10px;
    border: 1px solid var(--pa-gold, #C9A227);
    background: var(--pa-gold, #C9A227);
    color: #022c22;
    font-weight: 800;
    font-size: 13px;
    cursor: pointer;
}
.pa-dirput-search button:hover { filter: brightness(0.95); }
.pa-dirput-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    border: 1px solid #e2ece6;
    border-radius: 12px;
    background: #ffffff;
    overflow: hidden;
}
.pa-dirput-item {
    border-bottom: 1px solid #e6efe9;
    background: transparent;
    transition: background-color .15s ease;
}
.pa-dirput-item:last-child { border-bottom: 0; }
.pa-dirput-item:hover { background: #f4faf7; }
.pa-dirput-item > a {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 10px 14px;
    text-decoration: none !important;
    color: inherit;
    text-align: left;
}
.pa-dirput-row-main {
    flex: 1 1 auto;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 3px;
}
.pa-dirput-row-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}
.pa-dirput-badge {
    font-size: 9.5px;
    font-weight: 800;
    letter-spacing: 0.05em;
    padding: 2px 7px;
    border-radius: 999px;
    background: #043927;
    color: #E5C158;
    white-space: nowrap;
}
.pa-dirput-date {
    font-size: 11px;
    font-weight: 600;
    color: #64748b;
    white-space: nowrap;
}
.pa-dirput-title {
    font-size: 13.5px;
    line-height: 1.38;
    color: #0f172a;
    font-weight: 700;
    overflow-wrap: anywhere;
}
.pa-dirput-item:hover .pa-dirput-title { color: #056e4f; text-decoration: underline; }
.pa-dirput-ex {
    margin: 0;
    font-size: 12px;
    line-height: 1.4;
    color: #475569;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.pa-dirput-cta {
    flex-shrink: 0;
    font-size: 12px;
    font-weight: 700;
    color: var(--pa-green, #056e4f);
    white-space: nowrap;
}
@media(max-width:600px){
    .pa-dirput-item > a { flex-direction: column; align-items: flex-start; gap: 6px; }
    .pa-dirput-ex { white-space: normal; }
}
.pa-dirput-fallback {
    grid-column: 1 / -1;
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 16px 18px;
    border-radius: 12px;
    background: linear-gradient(135deg, #f0f9f4 0%, #fefce8 100%);
    border: 1px dashed #93c5ab;
}
.pa-dirput-fb-icon {
    flex: 0 0 42px;
    height: 42px;
    border-radius: 11px;
    background: #043927;
    color: #E5C158;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}
.pa-dirput-fb-body strong { display: block; font-size: 15px; color: #022c22; margin-bottom: 4px; }
.pa-dirput-fb-body p { margin: 0 0 10px; font-size: 13px; color: #334155; line-height: 1.55; }
.pa-dirput-fb-links { display: flex; flex-wrap: wrap; gap: 8px; }
.pa-dirput-chip {
    display: inline-flex;
    align-items: center;
    padding: 6px 12px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #a7d7c5;
    color: #043927;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
}
.pa-dirput-chip:hover { background: #056e4f; color: #ffffff; border-color: #056e4f; }
html[data-pa-theme="dark"] .pa-dirput-card { background: #13221a; border-color: #284738; color: #e6f4ee; }
html[data-pa-theme="dark"] .pa-dirput-head { border-color: #254032; }
html[data-pa-theme="dark"] .pa-dirput-head h3,
html[data-pa-theme="dark"] .pa-dirput-title,
html[data-pa-theme="dark"] .pa-dirput-fb-body strong { color: #f0fdf4; }
html[data-pa-theme="dark"] .pa-dirput-kicker { background: rgba(110, 231, 183, 0.14); border-color: #2e5b47; color: #6ee7b7; }
html[data-pa-theme="dark"] .pa-dirput-list { background: #182a20; border-color: #2c4c3b; }
html[data-pa-theme="dark"] .pa-dirput-item { background: transparent; border-color: #254032; }
html[data-pa-theme="dark"] .pa-dirput-item:hover { background: #1e3529; }
html[data-pa-theme="dark"] .pa-dirput-ex,
html[data-pa-theme="dark"] .pa-dirput-date,
html[data-pa-theme="dark"] .pa-dirput-fb-body p { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-dirput-cta { color: #E5C158; }
html[data-pa-theme="dark"] .pa-dirput-search input[type="search"] { background: #0f1c15; border-color: #2e523f; color: #f0fdf4; }
html[data-pa-theme="dark"] .pa-dirput-fallback { background: #182a20; border-color: #355a47; }
html[data-pa-theme="dark"] .pa-dirput-chip { background: #0f1c15; border-color: #355a47; color: #6ee7b7; }
html[data-pa-theme="dark"] .pa-dirput-btn-ghost { background: #182a20; border-color: #355a47; color: #e6f4ee; }
/* Hero Split Media Slider + 4 Zona (Smart Cover, Kanal Peradilan Pusat, Pojok Edukasi & Artikel) */
.pa-hsp-slide { position: relative; width: 100%; height: 100%; margin: 0; }
.pa-hsp-slide[hidden] { display: none !important; }
.pa-hsp-slide a { display: block; width: 100%; height: 100%; }
.pa-hsp-cap { position: absolute; left: 0; right: 0; bottom: 0; padding: 20px 14px 36px; background: linear-gradient(transparent, rgba(2, 36, 27, 0.88)); color: #fff !important; font-size: 12px; font-weight: 700; text-align: left !important; }
.pa-hsp-ctrls { bottom: 8px; gap: 8px; }
.pa-hsp-ctrls .pa-hs-nav { width: 26px !important; height: 26px !important; min-width: 26px !important; min-height: 26px !important; font-size: 15px; }
.pa-smart-cover {
    width: 100%; height: 100%;
    padding: 40px 14px 14px !important;
    box-sizing: border-box;
    display: flex;
    align-items: flex-end !important;
    gap: 12px;
    color: #ffffff !important;
    text-align: left;
    background: linear-gradient(135deg, #064e3b 0%, #0f766e 100%) !important;
    position: relative;
    overflow: hidden;
}
.pa-smart-cover::after {
    content: "";
    position: absolute;
    right: -24px; bottom: -24px;
    width: 92px; height: 92px;
    border-radius: 50%;
    border: 1px solid rgba(253, 230, 138, 0.28);
    pointer-events: none;
}
.pa-smart-cover.is-satker { background: linear-gradient(135deg, #064e3b 0%, #0f766e 100%) !important; }
.pa-smart-cover.is-ma { background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%) !important; }
.pa-smart-cover.is-badilag { background: linear-gradient(135deg, #1c1917 0%, #065f46 100%) !important; }
.pa-smart-cover.is-pta { background: linear-gradient(135deg, #0f172a 0%, #0f766e 100%) !important; }
.pa-smart-cover.is-artikel { background: linear-gradient(135deg, #1e293b 0%, #064e3b 100%) !important; }
.pa-sc-seal {
    width: 40px; height: 40px; border-radius: 10px; flex-shrink: 0;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(253, 230, 138, 0.62);
    color: #fde68a !important;
    display: inline-flex; align-items: center; justify-content: center;
}
.pa-sc-body { min-width: 0; display: flex; flex-direction: column; gap: 3px; }
.pa-sc-kicker { font-size: 9.5px; font-weight: 800; letter-spacing: 0.06em; color: #fde68a !important; text-transform: uppercase; }
.pa-ann-spotlight a .pa-smart-cover .pa-sc-title,
.pa-smart-cover strong.pa-sc-title,
.pa-sc-title { font-size: 13px; line-height: 1.3; font-weight: 800; color: #ffffff !important; text-shadow: 0 1px 2px rgba(0, 0, 0, 0.28); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.pa-sc-org { font-size: 11px; color: #e2e8f0 !important; opacity: 0.95; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.pa-smart-cover.is-compact { padding: 38px 12px 10px !important; gap: 10px; }
.pa-smart-cover.is-compact .pa-sc-seal { width: 34px; height: 34px; }
.pa-smart-cover.is-compact .pa-sc-title { font-size: 12px; }
.pa-cf-zone-tag, .pa-art-zone-tag {
    display: inline-block;
    padding: 3px 9px;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.05em;
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    margin-bottom: 4px;
}
.pa-art-zone-tag { background: #f0fdf4; color: #056e4f; border-color: #a7f3d0; }
.pa-cf-col-layout.is-tabbed {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr);
    gap: 14px;
    align-items: start;
}
@media (max-width: 780px) { .pa-cf-col-layout.is-tabbed { grid-template-columns: 1fr; } }
.pa-cf-tri-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}
.pa-cf-tri-grid.is-2col { grid-template-columns: repeat(2, minmax(0, 1fr)); }
@media (max-width: 960px) { .pa-cf-tri-grid, .pa-cf-tri-grid.is-2col { grid-template-columns: 1fr; } }
.pa-cf-col {
    border: 1px solid #d5e6dc;
    border-radius: 12px;
    padding: 12px;
    background: #f8fbf9;
    display: flex; flex-direction: column; gap: 10px;
}
.pa-cf-col-head { display: flex; justify-content: space-between; align-items: center; gap: 8px; font-size: 13.5px; color: #043927; }
.pa-cf-col-head a { font-size: 11px; font-weight: 800; color: #1d4ed8 !important; text-decoration: none; }
.pa-art-list { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
@media (max-width: 1040px) { .pa-art-list { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 640px) { .pa-art-list { grid-template-columns: 1fr; } }
.pa-art-layout-editorial { grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr); }
.pa-art-layout-editorial .pa-art-card.is-featured { grid-row: 1 / span 3; }
@media (max-width: 820px) { .pa-art-layout-editorial { grid-template-columns: 1fr; } }
.pa-art-layout-guide { grid-template-columns: repeat(2, minmax(0, 1fr)); }
@media (max-width: 720px) { .pa-art-layout-guide { grid-template-columns: 1fr; } }
.pa-art-card {
    border: 1px solid #d5e6dc;
    border-radius: 13px;
    background: #ffffff;
    overflow: hidden;
    display: flex; flex-direction: column;
    transition: border-color 0.16s ease, box-shadow 0.18s ease;
}
.pa-art-card:hover { border-color: #C9A227; box-shadow: 0 10px 24px -12px rgba(4, 57, 39, 0.18); }
.pa-art-thumb { display: block; aspect-ratio: 16 / 9; overflow: hidden; background: #ecfdf5; border-bottom: 1px solid #e2ece6; }
.pa-art-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
.pa-art-layout-guide .pa-art-card { display: grid; grid-template-columns: 130px minmax(0, 1fr); }
.pa-art-layout-guide .pa-art-thumb { aspect-ratio: auto; height: 100%; min-height: 105px; border-bottom: 0; border-right: 1px solid #e2ece6; }
@media (max-width: 640px) { .pa-art-layout-guide .pa-art-card { grid-template-columns: 106px minmax(0, 1fr); } }
.pa-art-body { padding: 12px 14px; display: flex; flex-direction: column; gap: 6px; text-align: left; }
.pa-art-meta { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 6px; font-size: 11px; }
.pa-art-cat { font-weight: 800; color: #056e4f; background: #ecfdf5; padding: 2px 8px; border-radius: 999px; }
.pa-art-time { color: #64748b; font-weight: 600; }
.pa-art-card h3 { margin: 0; font-size: 14px; line-height: 1.38; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.pa-art-card h3 a { color: #043927 !important; text-decoration: none !important; }
.pa-art-card p { margin: 0; font-size: 12px; line-height: 1.48; color: #475569; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
html[data-pa-theme="dark"] .pa-cf-col,
html[data-pa-theme="dark"] .pa-art-card { background: #182a20; border-color: #355241; }
html[data-pa-theme="dark"] .pa-cf-col-head,
html[data-pa-theme="dark"] .pa-art-card h3 a { color: #E5C158 !important; }
html[data-pa-theme="dark"] .pa-art-card p,
html[data-pa-theme="dark"] .pa-art-time { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-art-cat { background: #0f2419; color: #6ee7b7; }
/* Tabs Artikel Hukum + Count Pill + Feed Media Sosial Ringan (v3.1 Canopus) */
.pa-art-tabs { margin: 2px 0 4px; }
.pa-ann-tab-cnt {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 18px;
    height: 17px;
    padding: 0 5px;
    margin-left: 4px;
    border-radius: 999px;
    background: rgba(5, 110, 79, 0.12);
    color: #043927;
    font-size: 10.5px;
    font-weight: 800;
}
.pa-ann-tab.is-active .pa-ann-tab-cnt { background: rgba(255, 255, 255, 0.22); color: #ffffff; }
html[data-pa-theme="dark"] .pa-ann-tab.is-active .pa-ann-tab-cnt { background: rgba(2, 44, 34, 0.2); color: #022c22; }
.pa-sf-links { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 14px; }
.pa-sf-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}
.pa-sf-grid[data-sf-count="2"] { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.pa-sf-grid[data-sf-count="3"] { grid-template-columns: repeat(3, minmax(0, 1fr)); }
@media (max-width: 960px) { .pa-sf-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; } }
@media (max-width: 520px) { .pa-sf-grid { grid-template-columns: 1fr !important; } }
.pa-sf-card {
    border: 1px solid #d5e6dc;
    border-radius: 14px;
    overflow: hidden;
    background: #ffffff;
    transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
}
.pa-sf-card:hover { border-color: #C9A227; transform: translateY(-2px); box-shadow: 0 10px 24px -12px rgba(4, 57, 39, 0.2); }
.pa-sf-card-link { display: flex; flex-direction: column; height: 100%; text-decoration: none !important; color: inherit; }
.pa-sf-media { position: relative; aspect-ratio: 4 / 3; background: #022c22; overflow: hidden; }
.pa-sf-media img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.3s ease; }
.pa-sf-card:hover .pa-sf-media img { transform: scale(1.04); }
.pa-sf-plat {
    position: absolute;
    top: 8px;
    left: 8px;
    padding: 3px 9px;
    border-radius: 999px;
    background: rgba(2, 44, 34, 0.86);
    border: 1px solid rgba(229, 193, 88, 0.55);
    color: #E5C158;
    font-size: 10.5px;
    font-weight: 800;
}
.pa-sf-body { padding: 10px 12px 12px; display: flex; flex-direction: column; gap: 4px; flex: 1; text-align: left; }
.pa-sf-cap { margin: 0; font-size: 12.2px; line-height: 1.42; color: #334155; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.pa-sf-date { font-size: 11px; color: #64748b; font-weight: 600; margin-top: auto; }
html[data-pa-theme="dark"] .pa-sf-card { background: #182a20; border-color: #355241; }
html[data-pa-theme="dark"] .pa-sf-cap { color: #e2e8f0; }
html[data-pa-theme="dark"] .pa-sf-date { color: #94a3b8; }
@media (max-width: 640px) {
    .pa-hero-banner.is-split { padding: 20px 16px; margin-bottom: 20px; border-radius: 14px; }
    .pa-starter-showcase { padding: 0 2px; }
    body.ast-page-builder-template .entry-content > .pa-starter-showcase,
    body.ast-page-builder-template .pa-starter-showcase { padding-inline: 12px !important; }
    .pa-grid-panel { padding: 14px; border-radius: 14px; }
}
/* Kanal YouTube & Playlist Satker (v3.3.0 · Adaptif 1 / 2-3 / >3 Video) */
.pa-yt-panel {
    display: flex;
    flex-direction: column;
    height: 100%;
    padding: 20px;
    border-radius: 18px;
    background: #ffffff;
    border: 1px solid #e2ece6;
    box-shadow: 0 12px 30px -18px rgba(2, 44, 34, 0.16);
    text-align: left;
    container-type: inline-size;
}
.pa-yt-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 12px;
}
.pa-yt-kicker {
    display: block;
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: 0.05em;
    color: #056e4f;
    text-transform: uppercase;
}
.pa-yt-head h3 {
    margin: 2px 0 0 !important;
    font-size: clamp(1.05rem, 1.7vw, 1.32rem) !important;
    font-weight: 800 !important;
    color: #0f172a !important;
    border: 0 !important;
    padding: 0 !important;
    text-wrap: balance;
}
.pa-yt-chbtn {
    display: inline-flex;
    align-items: center;
    padding: 6px 12px;
    border-radius: 999px;
    background: #ecfdf5;
    border: 1px solid #bbf7d0;
    color: #056e4f !important;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none !important;
    white-space: nowrap;
}
.pa-yt-chbtn:hover { background: #056e4f; color: #ffffff !important; border-color: #056e4f; }
.pa-yt-stage {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 14px;
    align-items: start;
    flex: 1;
}
.pa-yt-stage.is-single {
    grid-template-columns: minmax(0, 1fr);
    align-content: center;
}
.pa-yt-stage.is-bottom {
    grid-template-columns: minmax(0, 1fr);
    gap: 12px;
    align-content: start;
}
.pa-yt-stage.is-side {
    grid-template-columns: minmax(0, 1.52fr) minmax(220px, 0.98fr);
    gap: 14px;
    align-items: stretch;
}
.pa-yt-main-col {
    display: flex;
    flex-direction: column;
    gap: 12px;
    min-width: 0;
    height: 100%;
}
.pa-yt-meta-card {
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 10px;
    padding: 13px 15px;
    border-radius: 13px;
    background: linear-gradient(180deg, #f6fbf8 0%, #eef6f2 100%);
    border: 1px solid #d5e6dc;
}
.pa-yt-meta-top { display: flex; flex-direction: column; gap: 4px; }
.pa-yt-meta-badge {
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #056e4f;
}
.pa-yt-meta-title {
    font-size: 13.5px;
    font-weight: 800;
    color: #043927;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.pa-yt-meta-desc {
    margin: 2px 0 0;
    font-size: 12px;
    color: #475569;
    line-height: 1.45;
}
.pa-yt-meta-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
}
.pa-yt-watch-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 12px;
    border-radius: 8px;
    background: #056e4f;
    color: #ffffff !important;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none !important;
    transition: background-color 150ms ease, transform 120ms cubic-bezier(0.23, 1, 0.32, 1);
}
.pa-yt-watch-btn:hover { background: #043927; }
.pa-yt-watch-btn:active { transform: scale(0.97); }
.pa-yt-sub-link {
    font-size: 12px;
    font-weight: 700;
    color: #056e4f !important;
    text-decoration: none !important;
}
.pa-yt-sub-link:hover { text-decoration: underline !important; }
.pa-yt-playlist.is-side { height: 100%; }
.pa-yt-stage.is-side .pa-yt-list { flex: 1 1 auto; }
html[data-pa-theme="dark"] .pa-yt-meta-card { background: #102019; border-color: #2c4637; }
html[data-pa-theme="dark"] .pa-yt-meta-badge,
html[data-pa-theme="dark"] .pa-yt-sub-link { color: #6ee7b7 !important; }
html[data-pa-theme="dark"] .pa-yt-meta-title { color: #f0fdf4; }
html[data-pa-theme="dark"] .pa-yt-meta-desc { color: #cbd5e1; }
.pa-yt-player {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 9;
    align-self: start;
    border-radius: 13px;
    overflow: hidden;
    background: #041f18;
    border: 1px solid #d5e6dc;
    box-shadow: 0 10px 24px -16px rgba(2, 44, 34, 0.35);
}
.pa-yt-player iframe {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    border: 0;
    display: block;
}
.pa-yt-poster {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    display: block;
    transition: transform 0.3s ease;
}
.pa-yt-player:hover .pa-yt-poster { transform: scale(1.03); }
.pa-yt-play {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 60px !important;
    height: 42px !important;
    padding: 0 !important;
    border: 0 !important;
    border-radius: 12px !important;
    background: rgba(220, 38, 38, 0.94) !important;
    color: #ffffff !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    cursor: pointer;
    box-shadow: 0 10px 24px rgba(0, 0, 0, 0.35);
    transition: transform 0.16s ease, background-color 0.16s ease;
}
.pa-yt-play:hover { transform: translate(-50%, -50%) scale(1.07); background: #dc2626 !important; }
.pa-yt-play-ico { font-size: 17px; line-height: 1; margin-left: 2px; }
.pa-yt-nowcap {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    padding: 26px 12px 10px;
    background: linear-gradient(180deg, rgba(2, 44, 34, 0) 0%, rgba(2, 44, 34, 0.88) 70%, rgba(2, 44, 34, 0.96) 100%);
    color: #ffffff;
    display: flex;
    flex-direction: column;
    gap: 3px;
    pointer-events: none;
}
.pa-yt-nowtag {
    font-size: 9.5px;
    font-weight: 800;
    letter-spacing: 0.06em;
    color: #E5C158;
}
.pa-yt-nowcap strong {
    font-size: 12.5px;
    font-weight: 700;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.pa-yt-playlist {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 0;
}
.pa-yt-pl-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    padding: 0 2px 4px;
    border-bottom: 1px solid #e2ece6;
}
.pa-yt-list {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0;
}
.pa-yt-stage.is-side .pa-yt-list {
    max-height: 360px;
    max-height: clamp(290px, calc(34.2cqi - 34px), 520px);
    overflow-y: auto;
    padding-right: 4px;
    scrollbar-width: thin;
}
.pa-yt-stage.is-bottom .pa-yt-list {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
    gap: 8px;
}
.pa-yt-item {
    display: grid !important;
    grid-template-columns: 28px minmax(0, 1fr) 16px;
    gap: 10px;
    align-items: center;
    width: 100%;
    padding: 9px 11px !important;
    border-radius: 11px;
    border: 1px solid #dce8e1;
    background: #f8fbf9;
    color: #0f172a;
    text-align: left;
    cursor: pointer;
    transition: border-color 0.16s ease, background-color 0.16s ease, box-shadow 0.16s ease, transform 0.16s ease;
}
.pa-yt-item:hover {
    background: #f0fdf7;
    border-color: #056e4f;
    transform: translateY(-1px);
}
.pa-yt-item.is-active {
    background: #ecfdf5;
    border-color: #056e4f;
    box-shadow: inset 3px 0 0 #C9A227, 0 6px 16px -12px rgba(5, 110, 79, 0.35);
}
.pa-yt-num {
    width: 26px;
    height: 26px;
    border-radius: 8px;
    background: #e7f5ee;
    color: #056e4f;
    font-size: 11px;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.pa-yt-item.is-active .pa-yt-num {
    background: #056e4f;
    color: #ffffff;
}
.pa-yt-imeta {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
}
.pa-yt-imeta strong {
    font-size: 12.2px;
    font-weight: 700;
    line-height: 1.32;
    color: #0f172a;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.pa-yt-imeta small {
    font-size: 10.5px;
    color: #64748b;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.pa-yt-state {
    font-size: 10px;
    color: #94a3b8;
    text-align: right;
    transition: color 0.15s ease, transform 0.15s ease;
}
.pa-yt-item.is-active .pa-yt-state {
    color: #056e4f;
    transform: translateX(1px);
}
.pa-yt-empty {
    margin: 4px 0;
    padding: 20px 18px;
    border-radius: 12px;
    background: #f8fafc;
    border: 1px dashed #cbd5e1;
    font-size: 13px;
    color: #475569;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
}
.pa-yt-empty-ico {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: linear-gradient(135deg, #043927, #056e4f);
    color: #E5C158;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
}
.pa-yt-empty h4 { margin: 0; font-size: 14.5px; font-weight: 800; color: #043927; }
.pa-yt-empty p { margin: 0; max-width: 480px; line-height: 1.5; }
@container (max-width: 600px) {
    .pa-yt-stage.is-side { grid-template-columns: minmax(0, 1fr); }
    .pa-yt-stage.is-side .pa-yt-list { max-height: 220px; }
}
@media (max-width: 860px) {
    .pa-yt-stage.is-side { grid-template-columns: minmax(0, 1fr); }
    .pa-yt-stage.is-side .pa-yt-list { max-height: 240px; }
    .pa-yt-stage.is-bottom .pa-yt-list { grid-template-columns: minmax(0, 1fr); }
}
html[data-pa-theme="dark"] .pa-yt-panel { background: #14241c; border-color: #2c4637; }
html[data-pa-theme="dark"] .pa-yt-head h3 { color: #f0fdf4 !important; }
html[data-pa-theme="dark"] .pa-yt-pl-bar { color: #cbd5e1; border-bottom-color: #2c4637; }
html[data-pa-theme="dark"] .pa-yt-item { background: #182a20; border-color: #355241; color: #f0fdf4; }
html[data-pa-theme="dark"] .pa-yt-item:hover { background: #1a3527; border-color: #10b981; }
html[data-pa-theme="dark"] .pa-yt-item.is-active { background: #1a3a2b; border-color: #C9A227; }
html[data-pa-theme="dark"] .pa-yt-num { background: #223b2d; color: #6ee7b7; }
html[data-pa-theme="dark"] .pa-yt-item.is-active .pa-yt-num { background: #C9A227; color: #022c22; }
html[data-pa-theme="dark"] .pa-yt-imeta strong { color: #f0fdf4; }
html[data-pa-theme="dark"] .pa-yt-imeta small { color: #94a3b8; }
html[data-pa-theme="dark"] .pa-yt-state { color: #64748b; }
html[data-pa-theme="dark"] .pa-yt-item.is-active .pa-yt-state { color: #E5C158; }
html[data-pa-theme="dark"] .pa-yt-empty { background: #182a20; border-color: #355241; color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-yt-empty h4 { color: #E5C158; }
.pa-yt-edu-stage { background: #f8fafc; }
.pa-yt-edu-stage .pa-yt-poster { object-fit: contain; box-sizing: border-box; padding: 10px; background: #ffffff; }
.pa-yt-educap { display: flex; flex-direction: column; gap: 6px; align-items: flex-start; }
.pa-yt-edubtn { display: inline-flex; align-items: center; padding: 4px 11px; border-radius: 999px; background: #E5C158; color: #022c22 !important; font-size: 11.5px; font-weight: 800; text-decoration: none !important; }
.pa-yt-edubtn:hover { background: #fde68a; }
html[data-pa-theme="dark"] .pa-yt-edu-stage .pa-yt-poster { background: #0f2018; }
/* Kanal CCTV ACO Badilag Opsional (v3.2.6 · Click-to-Load Facade) */
.pa-aco-panel {
    display: flex;
    flex-direction: column;
    height: 100%;
    padding: 18px;
    border-radius: 18px;
    background: #ffffff;
    border: 1px solid #e2ece6;
    box-shadow: 0 12px 30px -18px rgba(2, 44, 34, 0.16);
    text-align: left;
}
.pa-aco-head .pa-yt-kicker {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.pa-aco-stage {
    position: relative;
    width: 100%;
    min-height: clamp(260px, 42vh, var(--pa-aco-h, 380px));
    border-radius: 12px;
    overflow: hidden;
    background: radial-gradient(circle at 20% 20%, rgba(5, 110, 79, 0.55), #02241b 74%);
    border: 1px solid #234739;
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 1;
}
.pa-aco-poster {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    opacity: 0.34;
    display: block;
}
.pa-aco-facade {
    position: relative;
    z-index: 2;
    padding: 24px 18px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    gap: 12px;
    max-width: 460px;
}
.pa-aco-cam-ico {
    width: 54px;
    height: 54px;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(229, 193, 88, 0.45);
    color: #E5C158;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.pa-aco-cap {
    margin: 0;
    font-size: 13px;
    line-height: 1.5;
    color: #ecfdf5;
    font-weight: 500;
}
.pa-aco-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.pa-aco-load-btn {
    appearance: none;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 16px;
    border-radius: 999px;
    border: 1px solid #E5C158;
    background: #E5C158;
    color: #022c22 !important;
    font-size: 12.5px;
    font-weight: 800;
    text-decoration: none !important;
    cursor: pointer;
    transition: transform 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
}
.pa-aco-load-btn:hover,
.pa-aco-load-btn:focus-visible {
    background: #fde68a;
    transform: translateY(-1px);
    box-shadow: 0 8px 20px -8px rgba(0, 0, 0, 0.45);
}
.pa-aco-ext-link {
    display: inline-flex;
    align-items: center;
    padding: 8px 13px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.34);
    background: rgba(2, 44, 34, 0.55);
    color: #ffffff !important;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none !important;
}
.pa-aco-ext-link:hover,
.pa-aco-ext-link:focus-visible {
    background: rgba(255, 255, 255, 0.16);
    border-color: #E5C158;
}
.pa-aco-iframe {
    width: 100%;
    height: var(--pa-aco-h, 380px);
    min-height: 260px;
    border: 0;
    display: block;
    background: #021d16;
}
.pa-aco-livebar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-top: 10px;
    padding: 7px 11px;
    border-radius: 10px;
    background: #f4faf7;
    border: 1px solid #d5e6dc;
    font-size: 12px;
}
.pa-aco-facade[hidden],
.pa-aco-poster[hidden],
.pa-aco-livebar[hidden] { display: none !important; }
.pa-aco-live-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 700;
    color: #043927;
}
.pa-aco-live-acts {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.pa-aco-fallback-lnk {
    font-weight: 700;
    color: #056e4f !important;
    text-decoration: none !important;
}
.pa-aco-fallback-lnk:hover { text-decoration: underline !important; }
.pa-aco-stop-btn {
    appearance: none;
    padding: 4px 10px;
    border-radius: 7px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    font-size: 11.5px;
    font-weight: 700;
    cursor: pointer;
}
.pa-aco-stop-btn:hover { background: #fef2f2; border-color: #fca5a5; color: #b91c1c; }
html[data-pa-theme="dark"] .pa-aco-panel { background: #14241c; border-color: #2c4637; }
html[data-pa-theme="dark"] .pa-aco-head h3 { color: #f0fdf4 !important; }
html[data-pa-theme="dark"] .pa-aco-livebar { background: #182a20; border-color: #355241; }
html[data-pa-theme="dark"] .pa-aco-live-pill { color: #a7f3d0; }
html[data-pa-theme="dark"] .pa-aco-fallback-lnk { color: #E5C158 !important; }
html[data-pa-theme="dark"] .pa-aco-stop-btn { background: #122018; border-color: #355241; color: #e2e8f0; }

/* Tooltip Bantuan (i) Khusus Admin Login di Frontend (Tersembunyi Total bagi Publik) */
.pa-fe-admin-tip {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 18px;
    height: 18px;
    margin-left: 6px;
    border-radius: 999px;
    background: #fef3c7;
    border: 1px solid #d97706;
    color: #92400e;
    font-size: 11px;
    font-weight: 800;
    font-style: normal;
    line-height: 1;
    vertical-align: middle;
    cursor: help;
}
.pa-fe-admin-pop {
    display: none;
    position: absolute;
    left: 50%;
    top: calc(100% + 7px);
    transform: translateX(-50%);
    width: min(320px, 78vw);
    padding: 9px 11px;
    border-radius: 9px;
    background: #022c22;
    color: #f8fafc;
    border: 1px solid #E5C158;
    box-shadow: 0 12px 26px rgba(2, 44, 34, 0.35);
    font-size: 12px;
    font-weight: 500;
    line-height: 1.45;
    text-align: left;
    text-transform: none;
    letter-spacing: normal;
    z-index: 9990;
}
.pa-fe-admin-pop a {
    display: inline-block;
    margin-top: 4px;
    color: #fde68a !important;
    font-weight: 700;
    text-decoration: underline !important;
}
.pa-fe-admin-tip:hover .pa-fe-admin-pop,
.pa-fe-admin-tip:focus .pa-fe-admin-pop,
.pa-fe-admin-tip:focus-within .pa-fe-admin-pop {
    display: block;
}

/* Pintasan Pengelola SINOVA (Hanya tampil saat Admin/Operator login) & Kartu Pemutakhiran PPID Publik */
.pa-fe-admin-shortcut,
.pa-fe-admin-empty-hint {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px 16px;
    margin: 0 0 18px;
    padding: 13px 16px;
    border-radius: 12px;
    background: #fffbeb;
    border: 1px solid #f59e0b;
    border-left: 5px solid #d97706;
    color: #78350f;
    font-size: 13px;
    line-height: 1.45;
}
.pa-fe-admin-sc-info {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 210px;
}
.pa-fe-admin-sc-kicker {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.03em;
    text-transform: uppercase;
    color: #b45309;
}
.pa-fe-admin-sc-title {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    font-weight: 800;
    color: #451a03;
}
.pa-fe-admin-sc-pill {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 999px;
    background: #fef3c7;
    border: 1px solid #d97706;
    color: #92400e;
    font-size: 11px;
    font-weight: 800;
}
.pa-fe-admin-sc-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}
.pa-fe-admin-sc-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 7px 13px;
    border-radius: 8px;
    border: 1px solid #d97706;
    background: #ffffff;
    color: #92400e !important;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none !important;
    line-height: 1.25;
}
.pa-fe-admin-sc-btn:hover,
.pa-fe-admin-sc-btn:focus-visible {
    background: #fef3c7;
}
.pa-fe-admin-sc-btn.is-primary {
    background: #056e4f;
    border-color: #04593f;
    color: #ffffff !important;
}
.pa-fe-admin-sc-btn.is-primary:hover,
.pa-fe-admin-sc-btn.is-primary:focus-visible {
    background: #043927;
}
.pa-admin-lengkapi-tag {
    display: inline-block;
    padding: 4px 10px;
    margin: 2px 0;
    border-radius: 8px;
    background: #fef3c7;
    border: 1px dashed #d97706;
    color: #78350f;
    font-size: 13px;
}
.pa-admin-lengkapi-badge {
    display: inline-block;
    margin-right: 5px;
    padding: 1px 6px;
    border-radius: 5px;
    background: #d97706;
    color: #ffffff;
    font-size: 11px;
    font-weight: 800;
}
.pa-public-update-card {
    margin: 12px 0 18px;
    padding: 22px 24px;
    border-radius: 14px;
    background: #f4faf7;
    border: 1px solid #c5dfd2;
    border-left: 5px solid #056e4f;
    color: #1e293b;
}
.pa-public-update-badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 999px;
    background: #dcfce7;
    color: #065f46;
    font-size: 11.5px;
    font-weight: 800;
    letter-spacing: 0.02em;
    margin-bottom: 8px;
}
.pa-public-update-title {
    margin: 0 0 8px !important;
    font-size: 18px !important;
    font-weight: 800;
    color: #043927 !important;
}
.pa-public-update-desc {
    margin: 0 0 14px;
    font-size: 14.5px;
    line-height: 1.6;
    color: #334155;
}
.pa-public-update-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.pa-public-update-btn {
    display: inline-flex;
    align-items: center;
    padding: 8px 15px;
    border-radius: 9px;
    border: 1px solid #056e4f;
    background: #ffffff;
    color: #056e4f !important;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none !important;
}
.pa-public-update-btn.is-primary {
    background: #056e4f;
    color: #ffffff !important;
}
.pa-public-update-btn:hover,
.pa-public-update-btn:focus-visible {
    opacity: 0.92;
}
html[data-pa-theme="dark"] .pa-fe-admin-shortcut,
html[data-pa-theme="dark"] .pa-fe-admin-empty-hint,
html[data-pa-theme="dark"] .pa-admin-lengkapi-tag {
    background: #2b2109;
    border-color: #d97706;
    color: #fde68a;
}
html[data-pa-theme="dark"] .pa-fe-admin-sc-kicker { color: #fbbf24; }
html[data-pa-theme="dark"] .pa-fe-admin-sc-title { color: #fef3c7; }
html[data-pa-theme="dark"] .pa-fe-admin-sc-btn { background: #14241c; border-color: #d97706; color: #fde68a !important; }
html[data-pa-theme="dark"] .pa-fe-admin-sc-btn.is-primary { background: #056e4f; border-color: #E5C158; color: #ffffff !important; }
html[data-pa-theme="dark"] .pa-public-update-card { background: #14241c; border-color: #2c4637; border-left-color: #E5C158; color: #e2e8f0; }
html[data-pa-theme="dark"] .pa-public-update-badge { background: #1f3a2d; color: #a7f3d0; }
html[data-pa-theme="dark"] .pa-public-update-title { color: #f0fdf4 !important; }
html[data-pa-theme="dark"] .pa-public-update-desc { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-public-update-btn { background: #182a20; border-color: #E5C158; color: #E5C158 !important; }
html[data-pa-theme="dark"] .pa-public-update-btn.is-primary { background: #056e4f; border-color: #056e4f; color: #ffffff !important; }
html[data-pa-contrast="high"] .pa-fe-admin-shortcut,
html[data-pa-contrast="high"] .pa-public-update-card { border-width: 2px; }
@media print {
    .pa-fe-admin-shortcut,
    .pa-fe-admin-empty-hint { display: none !important; }
}

/* Blok Pro KangDevlp Builder Frontend (Tabs, Counter, Timeline, Alert, Gallery) */
.pa-kd-tabs-bar { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; border-bottom: 1px solid #d5e6dc; padding-bottom: 8px; }
.pa-kd-tab-btn { padding: 7px 14px !important; border-radius: 9px; border: 1px solid #d5e6dc; background: #f8fafc; color: #0f172a; font-size: 13px; font-weight: 700; cursor: pointer; }
.pa-kd-tab-btn.is-active { background: #056e4f; border-color: #056e4f; color: #ffffff; }
.pa-kd-tab-panel { padding: 14px 16px; border-radius: 12px; background: #ffffff; border: 1px solid #d5e6dc; line-height: 1.6; text-align: left; }
.pa-kd-stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; }
.pa-kd-stat-card { padding: 16px; border-radius: 12px; background: #ffffff; border: 1px solid #d5e6dc; border-top: 3px solid #C9A227; text-align: center; }
.pa-kd-stat-val { display: block; font-size: clamp(1.5rem, 2.5vw, 2rem); font-weight: 900; color: #056e4f; font-variant-numeric: tabular-nums; }
.pa-kd-stat-lbl { display: block; font-size: 12.5px; font-weight: 700; color: #475569; margin-top: 4px; }
.pa-kd-timeline { position: relative; list-style: none !important; margin: 10px 0 !important; padding: 0 0 0 22px !important; border-left: 2px solid #C9A227; display: flex; flex-direction: column; gap: 14px; text-align: left; }
.pa-kd-tl-item { position: relative; padding: 12px 14px; border-radius: 10px; background: #fbfdfc; border: 1px solid #d5e6dc; }
.pa-kd-tl-item::before { content: ""; position: absolute; left: -29px; top: 16px; width: 12px; height: 12px; border-radius: 50%; background: #056e4f; border: 2px solid #E5C158; }
.pa-kd-tl-step { font-size: 11px; font-weight: 800; color: #056e4f; text-transform: uppercase; letter-spacing: 0.04em; }
.pa-kd-tl-title { margin: 2px 0 4px; font-size: 14.5px; font-weight: 800; color: #043927; }
.pa-kd-tl-desc { margin: 0; font-size: 13px; color: #475569; }
.pa-kd-alert { padding: 14px 16px; border-radius: 12px; border: 1px solid #bae6fd; border-left: 4px solid #0284c7; background: #f0f9ff; text-align: left; }
.pa-kd-alert.is-success { border-color: #bbf7d0; border-left-color: #056e4f; background: #ecfdf5; }
.pa-kd-alert.is-warning { border-color: #fde68a; border-left-color: #d97706; background: #fffbeb; }
.pa-kd-alert.is-danger { border-color: #fecaca; border-left-color: #dc2626; background: #fef2f2; }
.pa-kd-alert strong { display: block; font-size: 14px; color: #0f172a; margin-bottom: 4px; }
.pa-kd-alert p { margin: 0; font-size: 13px; color: #334155; }
.pa-kd-gallery-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 10px; }
.pa-kd-gal-item { padding: 0 !important; border: 1px solid #d5e6dc; border-radius: 10px; overflow: hidden; background: #ffffff; cursor: pointer; display: flex; flex-direction: column; }
.pa-kd-gal-item img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; display: block; }
.pa-kd-gal-cap { padding: 6px 8px; font-size: 11.5px; font-weight: 600; color: #334155; text-align: left; }
#pa-kd-lightbox-dlg { padding: 0; border: 0; border-radius: 14px; max-width: min(92vw, 860px); background: #0f172a; color: #ffffff; box-shadow: 0 24px 64px rgba(0, 0, 0, 0.55); }
#pa-kd-lightbox-dlg::backdrop { background: rgba(2, 44, 34, 0.72); backdrop-filter: blur(4px); }
.pa-kd-lb-body { position: relative; padding: 12px; display: flex; flex-direction: column; gap: 8px; }
#pa-kd-lb-img { max-width: min(88vw, 820px); max-height: 78vh; width: auto; height: auto; min-width: min(260px, 72vw); object-fit: contain; border-radius: 8px; display: block; margin-inline: auto; }
#pa-kd-lb-close { position: absolute; top: 16px; right: 16px; width: 34px; height: 34px; padding: 0 !important; border-radius: 999px; border: 1px solid rgba(255,255,255,0.35); background: rgba(2, 44, 34, 0.85); color: #fff; font-weight: 800; cursor: pointer; }

/* Institutional Voice Reader Pro Bar + Point-to-Read (v3.1.1) */
.pa-tts-reading {
    outline: 2px solid #C9A227 !important;
    outline-offset: 4px;
    background: rgba(229, 193, 88, 0.14) !important;
    border-radius: 6px;
}
html[data-pa-tts-pick="1"] main p:hover,
html[data-pa-tts-pick="1"] main h1:hover,
html[data-pa-tts-pick="1"] main h2:hover,
html[data-pa-tts-pick="1"] main h3:hover,
html[data-pa-tts-pick="1"] main li:hover {
    cursor: crosshair !important;
    outline: 1.5px dashed #056e4f !important;
    outline-offset: 2px;
}
#pa-tts-bar {
    position: fixed;
    left: 50%;
    bottom: 18px;
    transform: translateX(-50%);
    z-index: 99990;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    border-radius: 999px;
    background: #022c22;
    border: 1.5px solid #C9A227;
    color: #ffffff;
    box-shadow: 0 14px 36px rgba(2, 44, 34, 0.38);
    font: 600 12px/1.2 'Inter', system-ui, sans-serif;
    max-width: calc(100vw - 24px);
}
#pa-tts-bar[hidden] { display: none !important; }
#pa-tts-bar button,
#pa-tts-bar select {
    min-height: 28px;
    padding: 4px 9px !important;
    border-radius: 999px;
    border: 1px solid rgba(229, 193, 88, 0.45);
    background: rgba(255, 255, 255, 0.1);
    color: #ffffff;
    font: 700 11.5px/1.2 'Inter', system-ui, sans-serif;
    cursor: pointer;
}
#pa-tts-bar button:hover,
#pa-tts-bar button[aria-pressed="true"] { background: #C9A227; color: #022c22; }
#pa-tts-status { color: #fde68a; font-variant-numeric: tabular-nums; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

/* Opsi Bar Atas Header Putih Bersih di Mode Terang, Otomatis Hijau Zamrud saat Mode Gelap (v3.2.0) */
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left,
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white.pa-sinova-classic-shell #ast-mobile-header .main-header-bar,
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white.pa-sinova-classic-shell #ast-mobile-header .ast-primary-header-bar,
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white .pa-shell-masthead {
    background: #ffffff !important;
    background-image: none !important;
    color: #043927 !important;
    border-bottom: 1px solid #e2e8f0 !important;
}
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white.pa-sinova-classic-shell .site-title a,
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white .pa-shell-brand-title {
    color: #043927 !important;
}
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white.pa-sinova-classic-shell .site-description,
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white .pa-shell-brand-sub {
    color: #475569 !important;
}
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white.pa-sinova-classic-shell .site-header-primary-section-left .pa-header-custom-logo,
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white .pa-shell-logo-img {
    filter: drop-shadow(0 1px 2px rgba(2, 44, 34, 0.14));
}
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left .pa-unified-search-btn,
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white .pa-shell-masthead .pa-unified-search-btn {
    background: #f8fafc !important;
    border-color: #cbd5e1 !important;
    color: #334155 !important;
    box-shadow: inset 0 1px 2px rgba(2, 44, 34, 0.04) !important;
}
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left .pa-unified-search-btn:hover,
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white .pa-shell-masthead .pa-unified-search-btn:hover {
    background: #ecfdf5 !important;
    border-color: #056e4f !important;
    color: #043927 !important;
}
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white .pa-us-ico { color: #056e4f; }
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white .pa-us-placeholder { color: #475569; }
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white .pa-us-kbd {
    background: #e2e8f0;
    border-color: #cbd5e1;
    color: #334155;
}
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white.pa-sinova-classic-shell:not(.pa-nav-style-ma_centered):not(.pa-nav-style-clean_flat):not(.pa-nav-style-inline_bar) #ast-desktop-header .site-header-primary-section-right,
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white.pa-sinova-classic-shell:not(.pa-nav-style-ma_centered):not(.pa-nav-style-clean_flat):not(.pa-nav-style-inline_bar) #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white.pa-sinova-classic-shell:not(.pa-nav-style-ma_centered):not(.pa-nav-style-clean_flat):not(.pa-nav-style-inline_bar) #ast-desktop-header .pa-nav-menu-section {
    background: linear-gradient(125deg, var(--pa-green-deep, #033022) 0%, var(--pa-green-dark, #05583f) 58%, var(--pa-green, #066c4e) 100%) !important;
}
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white.pa-sinova-classic-shell #ast-mobile-header .menu-toggle {
    background: #ecfdf5 !important;
    border-color: #056e4f !important;
    color: #043927 !important;
}
html:not([data-pa-theme="dark"]) body.pa-hdr-top-white.pa-sinova-classic-shell #ast-mobile-header .menu-toggle svg.ast-mobile-svg {
    fill: #043927 !important;
    color: #043927 !important;
}
html[data-pa-theme="dark"] body.pa-hdr-top-white.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left,
html[data-pa-theme="dark"] body.pa-hdr-top-white .pa-shell-masthead {
    background: linear-gradient(125deg, var(--pa-green-deep, #033022) 0%, var(--pa-green-dark, #05583f) 54%, var(--pa-green, #066c4e) 100%) !important;
    color: #ffffff !important;
    border-bottom-color: rgba(229, 193, 88, 0.24) !important;
}

/* Opsi Navbar Clean Flat (Putih Bersih Rata Kiri Tanpa Kapsul 3D — Otomatis Gelap di Dark Mode) */
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-mobile-header .main-header-bar,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-mobile-header .ast-primary-header-bar,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-masthead {
    background: #ffffff !important;
    background-image: none !important;
    color: #043927 !important;
    border-bottom: 1px solid #d8e2dd !important;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell .site-title a,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-brand-title {
    color: #043927 !important;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell .site-description,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-brand-sub {
    color: #475569 !important;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell .site-header-primary-section-left .pa-header-custom-logo,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-logo-img {
    filter: drop-shadow(0 1px 2px rgba(2, 44, 34, 0.14));
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left .pa-unified-search-btn,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-masthead .pa-unified-search-btn {
    background: #f7f8f5 !important;
    border-color: #d8e2dd !important;
    color: #334155 !important;
    box-shadow: none !important;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left .pa-unified-search-btn:hover,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-masthead .pa-unified-search-btn:hover {
    background: #f0f7f4 !important;
    border-color: #056e4f !important;
    color: #043927 !important;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-us-ico { color: #056e4f; }
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-us-placeholder { color: #475569; }
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-us-kbd {
    background: #ffffff;
    border-color: #d8e2dd;
    color: #475569;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell .main-header-bar,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-right,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .pa-nav-menu-section,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-navwrap,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-nav-row {
    background: #ffffff !important;
    background-image: none !important;
    box-shadow: none !important;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell .main-header-bar,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-navwrap {
    border-bottom: 1px solid #d8e2dd !important;
    box-shadow: 0 2px 8px -4px rgba(2, 44, 34, 0.08) !important;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell .main-header-bar::after {
    display: none !important;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-nav-row {
    padding: 6px 16px;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-right,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .pa-nav-menu-section {
    padding: 6px max(20px, calc((100% - 1180px) / 2)) !important;
}
html:not([data-pa-theme="dark"]).pa-nav-stuck body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .main-header-bar,
html:not([data-pa-theme="dark"]).pa-nav-stuck body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-right,
html:not([data-pa-theme="dark"]).pa-nav-stuck body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
html:not([data-pa-theme="dark"]).pa-nav-stuck body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .pa-nav-menu-section,
html:not([data-pa-theme="dark"]).pa-nav-stuck body.pa-nav-style-clean_flat .pa-shell-navwrap {
    background: rgba(255, 255, 255, 0.96) !important;
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    box-shadow: 0 6px 18px -8px rgba(2, 44, 34, 0.14) !important;
}
@container pa-sticky-nav scroll-state(stuck: top) {
    html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-nav-row,
    html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat #ast-desktop-header .site-header-primary-section-right,
    html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
    html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat #ast-desktop-header .pa-nav-menu-section {
        background: rgba(255, 255, 255, 0.96) !important;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-clean_flat .pa-shell-nav-row,
    html[data-pa-theme="dark"] body.pa-nav-style-clean_flat #ast-desktop-header .site-header-primary-section-right,
    html[data-pa-theme="dark"] body.pa-nav-style-clean_flat #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
    html[data-pa-theme="dark"] body.pa-nav-style-clean_flat #ast-desktop-header .pa-nav-menu-section {
        background: rgba(12, 34, 25, 0.96) !important;
    }
}
body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1,
body.pa-nav-style-clean_flat.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu {
    justify-content: center !important;
    max-width: 1180px !important;
    margin-inline: auto !important;
    gap: clamp(4px, 0.7vw, 12px) !important;
}
body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1.pa-nav-dense,
body.pa-nav-style-clean_flat.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu.pa-nav-dense {
    gap: clamp(2px, 0.35vw, 5px) !important;
}
@media (min-width: 961px) {
    body.pa-nav-style-clean_flat .pa-shell-menu {
        justify-content: center;
        max-width: 1180px;
        margin-inline: auto;
        gap: clamp(4px, 0.7vw, 12px);
    }
    body.pa-nav-style-clean_flat .pa-shell-menu.pa-nav-dense {
        gap: clamp(2px, 0.35vw, 5px);
    }
    body.pa-nav-style-clean_flat .pa-shell-menu > li > a {
        border-radius: 8px;
        border: 1px solid transparent;
        background: transparent;
        box-shadow: none;
        font-weight: 600;
        font-size: 13.5px;
        padding: 8px 13px;
    }
    body.pa-nav-style-clean_flat .pa-shell-menu.pa-nav-dense > li > a {
        padding: 7px 10px;
        font-size: 12.2px;
    }
    body.pa-nav-style-clean_flat .pa-shell-menu.pa-nav-ultra-dense > li > a {
        padding: 6px 8px;
        font-size: 11.4px;
    }
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:last-child > .menu-link,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .menu-item > .menu-link {
    color: #374151 !important;
    background: transparent !important;
    border: 1px solid transparent !important;
    border-bottom: 1px solid transparent !important;
    border-radius: 8px !important;
    box-shadow: none !important;
    font-weight: 600 !important;
    font-size: 13.5px !important;
    padding: 8px 13px !important;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1.pa-nav-dense > .menu-item > .menu-link {
    padding: 7px 10px !important;
    font-size: 12.2px !important;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1.pa-nav-ultra-dense > .menu-item > .menu-link {
    padding: 6px 8px !important;
    font-size: 11.4px !important;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link .ast-header-navigation-arrow,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item > .menu-link .ast-header-navigation-arrow {
    color: #64748b !important;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-menu > li > a {
    color: #374151;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link:hover,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .menu-link,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-item > .menu-link,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-ancestor > .menu-link,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-page-ancestor > .menu-link,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .menu-item > .menu-link:hover,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .menu-item.is-mega-open > .menu-link,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .current-menu-item > .menu-link,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .current-menu-ancestor > .menu-link,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .current-page-ancestor > .menu-link,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-menu > li > a:hover,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-menu > li.is-mega-open > a,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-menu > li:focus-within > a,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-menu > li.current-menu-item > a,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-menu > li.current-menu-ancestor > a,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-menu > li.current-page-ancestor > a {
    background: #f0f7f4 !important;
    color: #056e4f !important;
    border-color: transparent !important;
    box-shadow: none !important;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-item > .menu-link,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-ancestor > .menu-link,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-page-ancestor > .menu-link,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-menu > li.current-menu-item > a,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-menu > li.current-menu-ancestor > a,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-menu > li.current-page-ancestor > a {
    font-weight: 700 !important;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link:hover .ast-header-navigation-arrow,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .menu-link .ast-header-navigation-arrow,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-item > .menu-link .ast-header-navigation-arrow,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-ancestor > .menu-link .ast-header-navigation-arrow,
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-page-ancestor > .menu-link .ast-header-navigation-arrow {
    color: #056e4f !important;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-mobile-header .menu-toggle {
    background: #f0f7f4 !important;
    border-color: #d8e2dd !important;
    color: #043927 !important;
}
html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-mobile-header .menu-toggle svg.ast-mobile-svg {
    fill: #043927 !important;
    color: #043927 !important;
}
@media (max-width: 960px) {
    html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-menu-btn {
        background: #f0f7f4;
        border-color: #d8e2dd;
        color: #043927;
    }
    html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-menu-btn:hover,
    html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-menu-btn[aria-expanded="true"] {
        background: #e2f1ea;
        border-color: #056e4f;
    }
    html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-menu > li > a {
        background: #f8fafc;
        border-color: #e2e8f0;
        color: #1e293b !important;
        border-radius: 8px;
    }
    html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-menu > li > a:hover,
    html:not([data-pa-theme="dark"]) body.pa-nav-style-clean_flat .pa-shell-menu > li.is-mega-open > a {
        background: #f0f7f4 !important;
        border-color: #cbe2d7 !important;
        color: #056e4f !important;
        box-shadow: none !important;
    }
}
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-mobile-header .main-header-bar,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-mobile-header .ast-primary-header-bar,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat .pa-shell-masthead {
    background: linear-gradient(125deg, var(--pa-green-deep, #033022) 0%, var(--pa-green-dark, #05583f) 54%, var(--pa-green, #066c4e) 100%) !important;
    color: #ffffff !important;
    border-bottom-color: rgba(229, 193, 88, 0.24) !important;
}
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell .main-header-bar,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-right,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .pa-nav-menu-section,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat .pa-shell-navwrap,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat .pa-shell-nav-row {
    background: #0c2219 !important;
    background-image: none !important;
    box-shadow: none !important;
}
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell .main-header-bar,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat .pa-shell-navwrap {
    border-bottom: 1px solid #244032 !important;
    box-shadow: 0 6px 20px -8px rgba(0, 0, 0, 0.42) !important;
}
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell .main-header-bar::after {
    display: none !important;
}
html[data-pa-theme="dark"].pa-nav-stuck body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .main-header-bar,
html[data-pa-theme="dark"].pa-nav-stuck body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-right,
html[data-pa-theme="dark"].pa-nav-stuck body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
html[data-pa-theme="dark"].pa-nav-stuck body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header .pa-nav-menu-section,
html[data-pa-theme="dark"].pa-nav-stuck body.pa-nav-style-clean_flat .pa-shell-navwrap {
    background: rgba(12, 34, 25, 0.96) !important;
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
}
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:last-child > .menu-link,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .menu-item > .menu-link,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat .pa-shell-menu > li > a {
    color: #e6f4ee !important;
    background: transparent !important;
    border-color: transparent !important;
    border-radius: 8px !important;
    box-shadow: none !important;
}
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link:hover,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .menu-link,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-item > .menu-link,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-ancestor > .menu-link,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-page-ancestor > .menu-link,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .menu-item > .menu-link:hover,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .menu-item.is-mega-open > .menu-link,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .current-menu-item > .menu-link,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .current-menu-ancestor > .menu-link,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .current-page-ancestor > .menu-link,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat .pa-shell-menu > li > a:hover,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat .pa-shell-menu > li.is-mega-open > a,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat .pa-shell-menu > li.current-menu-item > a,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat .pa-shell-menu > li.current-menu-ancestor > a,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat .pa-shell-menu > li.current-page-ancestor > a {
    background: rgba(16, 185, 129, 0.16) !important;
    color: #6ee7b7 !important;
    border-color: transparent !important;
    box-shadow: none !important;
}
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-item > .menu-link,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-ancestor > .menu-link,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-page-ancestor > .menu-link,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat .pa-shell-menu > li.current-menu-item > a,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat .pa-shell-menu > li.current-menu-ancestor > a,
html[data-pa-theme="dark"] body.pa-nav-style-clean_flat .pa-shell-menu > li.current-page-ancestor > a {
    color: #E5C158 !important;
}

/* Opsi Navbar Satu Baris Terpadu — Gaya Elnath (Clean-Room Executive Single-Row Bar) */
@media (min-width: 922px) {
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #masthead {
        top: var(--pa-wpbar-h, 0px) !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell .main-header-bar {
        background: #ffffff !important;
        background-image: none !important;
        color: #16251f !important;
        border-bottom: 1px solid #d5e2dc !important;
        box-shadow: 0 2px 12px rgba(3, 58, 42, 0.06) !important;
        transition: background-color 180ms ease, box-shadow 180ms ease;
    }
    html.pa-nav-stuck body.pa-nav-style-inline_bar.pa-sinova-classic-shell .main-header-bar {
        background: rgba(255, 255, 255, 0.97) !important;
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 1px solid #d5e2dc !important;
        box-shadow: 0 10px 26px -14px rgba(3, 58, 42, 0.16) !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .ast-primary-header-bar,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .site-primary-header-wrap {
        min-height: 78px !important;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .ast-builder-grid-row {
        position: relative !important;
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: stretch !important;
        justify-content: space-between !important;
        max-width: min(1400px, 100%) !important;
        margin-inline: auto !important;
        padding: 0 clamp(16px, 2.2vw, 32px) !important;
        min-height: 78px !important;
        gap: clamp(14px, 1.6vw, 24px) !important;
        box-sizing: border-box !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left:not(.pa-nav-menu-section) {
        flex: 1 1 auto !important;
        width: auto !important;
        min-width: 170px !important;
        max-width: 430px !important;
        overflow: hidden !important;
        padding: 6px 0 !important;
        border: 0 !important;
        background: transparent !important;
        flex-wrap: nowrap !important;
        justify-content: flex-start !important;
        align-items: center !important;
        gap: 12px !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left .pa-unified-search-btn {
        display: none !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .pa-header-custom-logo {
        height: 58px !important;
        width: auto !important;
        max-width: 56px !important;
        object-fit: contain !important;
        flex-shrink: 0 !important;
        filter: drop-shadow(0 2px 5px rgba(3, 58, 42, 0.16)) !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .ast-builder-layout-element[data-section="title_tagline"],
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .site-branding,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .ast-site-title-wrap {
        display: flex !important;
        flex-direction: column !important;
        align-items: flex-start !important;
        min-width: 0 !important;
        max-width: 100% !important;
        overflow: hidden !important;
        gap: 1px !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    body.pa-nav-style-inline_bar .pa-brand-kicker {
        display: block !important;
        font-size: 9.8px;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #5b6b64;
        line-height: 1.25;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .site-title {
        display: block !important;
        font-size: clamp(1.0rem, 1.25vw, 1.2rem) !important;
        font-weight: 800 !important;
        line-height: 1.24 !important;
        margin: 0 !important;
        min-width: 0 !important;
        max-width: 100% !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .site-title a {
        color: var(--pa-green, #056e4f) !important;
        display: block !important;
        min-width: 0 !important;
        max-width: 100% !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
    }
    body.pa-nav-style-inline_bar .pa-brand-addr,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .site-description {
        display: block !important;
        color: #5b6b64 !important;
        font-size: 11px !important;
        font-weight: 500 !important;
        line-height: 1.3 !important;
        margin: 0 !important;
        min-width: 0 !important;
        max-width: 100% !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }
    html.pa-nav-stuck body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-right,
    html.pa-nav-stuck body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
    html.pa-nav-stuck body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .pa-nav-menu-section,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-right,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-center:has(.ast-builder-menu-1),
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .pa-nav-menu-section {
        flex: 0 0 auto !important;
        width: auto !important;
        margin-left: auto !important;
        min-width: max-content !important;
        padding: 0 !important;
        background: transparent !important;
        background-image: none !important;
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
        border: 0 !important;
        box-shadow: none !important;
        display: flex !important;
        align-items: stretch !important;
        justify-content: flex-end !important;
        position: static !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .ast-builder-menu-1,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .ast-main-header-bar-alignment,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .main-header-bar-navigation,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #primary-site-navigation-desktop,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .main-navigation {
        width: auto !important;
        display: flex !important;
        align-items: stretch !important;
        justify-content: flex-end !important;
        position: static !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu {
        align-items: stretch !important;
        align-self: stretch !important;
        justify-content: flex-end !important;
        width: auto !important;
        height: auto !important;
        min-height: 78px !important;
        gap: clamp(1px, 0.25vw, 4px) !important;
        position: static !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item {
        display: inline-flex !important;
        align-items: stretch !important;
        flex: 0 0 auto !important;
        line-height: normal !important;
        height: auto !important;
        position: static !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:last-child > .menu-link,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .ast-builder-menu-1 .main-header-menu > .menu-item > .menu-link {
        display: inline-flex !important;
        align-items: center !important;
        align-self: stretch !important;
        height: auto !important;
        min-height: 78px !important;
        padding: 0 clamp(8px, 0.9vw, 14px) !important;
        border-radius: 0 !important;
        border: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        color: #16251f !important;
        font: 600 clamp(12.2px, 0.92vw, 13.8px)/1.2 'Inter', system-ui, -apple-system, sans-serif !important;
        letter-spacing: 0.002em !important;
        gap: 4px !important;
        position: relative !important;
        white-space: nowrap !important;
        transition: color 150ms ease !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #masthead.is-inline-compact #ast-hf-menu-1 > .menu-item > .menu-link,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1.pa-nav-dense > .menu-item > .menu-link,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1.pa-nav-dense > .menu-item:last-child > .menu-link {
        font-size: 11.8px !important;
        padding: 0 7px !important;
        gap: 3px !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link::after,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.menu-item-has-children > .menu-link::after {
        content: "" !important;
        display: block !important;
        position: absolute !important;
        top: auto !important;
        left: 8px !important;
        right: 8px !important;
        bottom: 0 !important;
        width: auto !important;
        max-width: none !important;
        height: 3px !important;
        padding: 0 !important;
        border: 0 !important;
        border-radius: 3px 3px 0 0 !important;
        background: var(--pa-gold, #ff9900) !important;
        box-shadow: none !important;
        visibility: visible !important;
        pointer-events: none !important;
        opacity: 0 !important;
        transform: scaleX(0) !important;
        transform-origin: center center !important;
        transition: transform 200ms cubic-bezier(0.23, 1, 0.32, 1), opacity 150ms ease !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-item > .menu-link,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-ancestor > .menu-link,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-page-ancestor > .menu-link,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link:hover,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .menu-link {
        color: var(--pa-green, #056e4f) !important;
        background: transparent !important;
        box-shadow: none !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-item > .menu-link::after,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-ancestor > .menu-link::after,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-page-ancestor > .menu-link::after,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link:hover::after,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .menu-link::after {
        opacity: 1 !important;
        transform: scaleX(1) !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link .ast-header-navigation-arrow {
        min-width: 12px !important;
        min-height: 14px !important;
        margin: 0 0 0 2px !important;
        color: rgba(5, 110, 79, 0.72) !important;
    }
    /* Full-width dark emerald frosted mega-menu tray (Classic & Block Shell) */
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .sub-menu.pa-mega-panel,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell.ast-desktop #ast-desktop-header .main-header-menu > .menu-item > .sub-menu.pa-mega-panel,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .sub-menu,
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li > .pa-shell-submenu.pa-mega-panel {
        position: absolute !important;
        left: clamp(16px, 2.2vw, 32px) !important;
        right: clamp(16px, 2.2vw, 32px) !important;
        top: 100% !important;
        width: auto !important;
        min-width: 0 !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 26px 32px 30px !important;
        max-height: 78vh !important;
        overflow-y: auto !important;
        background: linear-gradient(165deg, rgba(4, 58, 42, 0.96) 0%, rgba(3, 43, 31, 0.97) 100%) !important;
        -webkit-backdrop-filter: blur(18px) saturate(1.28) !important;
        backdrop-filter: blur(18px) saturate(1.28) !important;
        border: 0 !important;
        border-top: 1px solid rgba(255, 255, 255, 0.12) !important;
        border-bottom: 3px solid var(--pa-gold, #ff9900) !important;
        border-radius: 0 0 24px 24px !important;
        box-shadow: 0 24px 48px -12px rgba(2, 36, 26, 0.42) !important;
        opacity: 0 !important;
        visibility: hidden !important;
        transform: translate3d(0, -8px, 0) scale(0.992) !important;
        transform-origin: top center !important;
        pointer-events: none !important;
        transition: opacity 150ms cubic-bezier(0.23, 1, 0.32, 1), transform 150ms cubic-bezier(0.23, 1, 0.32, 1), visibility 0s linear 150ms !important;
        z-index: 9995 !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .sub-menu.pa-mega-panel,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:not(.is-mega-closed):hover > .sub-menu.pa-mega-panel,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item:not(.is-mega-closed):focus-within > .sub-menu.pa-mega-panel,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .sub-menu,
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li.is-mega-open > .pa-shell-submenu.pa-mega-panel,
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li:not(.is-mega-closed):hover > .pa-shell-submenu.pa-mega-panel,
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li:not(.is-mega-closed):focus-within > .pa-shell-submenu.pa-mega-panel {
        opacity: 1 !important;
        visibility: visible !important;
        transform: translate3d(0, 0, 0) scale(1) !important;
        pointer-events: auto !important;
        transition: opacity 200ms cubic-bezier(0.23, 1, 0.32, 1), transform 220ms cubic-bezier(0.23, 1, 0.32, 1), visibility 0s !important;
    }
    body.pa-nav-style-inline_bar #ast-hf-menu-1.has-mega-active > .menu-item.is-mega-open > .sub-menu.pa-mega-panel,
    body.pa-nav-style-inline_bar .pa-shell-menu.has-mega-active > li.is-mega-open > .pa-shell-submenu.pa-mega-panel {
        transition-duration: 120ms !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel > li.pa-mega-head {
        display: block !important;
        background: transparent !important;
        border: 0 !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.16) !important;
        padding: 0 0 13px 0 !important;
        margin: 0 0 18px 0 !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-head-title {
        font: 700 11.8px/1.2 'Inter', system-ui, -apple-system, sans-serif !important;
        letter-spacing: 0.1em !important;
        text-transform: uppercase !important;
        color: var(--pa-gold, #ff9900) !important;
        margin: 0 !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-count-pill,
    body.pa-nav-style-inline_bar .pa-mega-head-hint,
    body.pa-nav-style-inline_bar .pa-mega-panel > li.pa-mega-foot {
        display: none !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel > li.pa-mega-body {
        padding: 0 !important;
        background: transparent !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel:not(.is-split-mode) .pa-mega-grid {
        display: grid !important;
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        gap: 10px 22px !important;
        align-items: stretch !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel:not(.is-split-mode) .pa-mega-grid[data-mega-cols="2"] {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel:not(.is-split-mode) .pa-mega-grid[data-mega-cols="3"] {
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel .pa-mega-card-link,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-card-link {
        display: flex !important;
        align-items: flex-start !important;
        gap: 14px !important;
        padding: 13px 15px !important;
        border-radius: 12px !important;
        background: transparent !important;
        border: 1px solid transparent !important;
        box-shadow: none !important;
        color: #ffffff !important;
        height: 100% !important;
        transition: background-color 160ms ease, border-color 160ms ease, transform 160ms cubic-bezier(0.23, 1, 0.32, 1) !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel .pa-mega-card-link::after {
        display: none !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel .pa-mega-card-link:hover,
    body.pa-nav-style-inline_bar .pa-mega-panel .pa-mega-card-link:focus-visible,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-card-link:hover,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .main-header-menu .sub-menu .pa-mega-card-link:focus-visible {
        background: rgba(255, 255, 255, 0.09) !important;
        border-color: rgba(255, 255, 255, 0.18) !important;
        color: #ffffff !important;
        box-shadow: none !important;
    }
    @media (hover: hover) and (pointer: fine) {
        body.pa-nav-style-inline_bar .pa-mega-panel .pa-mega-card-link:hover {
            transform: translate3d(0, -1px, 0) !important;
        }
    }
    body.pa-nav-style-inline_bar .pa-mega-panel .pa-mega-ico {
        width: 44px !important;
        height: 44px !important;
        min-width: 44px !important;
        border-radius: 12px !important;
        background: rgba(255, 255, 255, 0.11) !important;
        border: 1px solid rgba(255, 255, 255, 0.13) !important;
        color: #ffffff !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        margin-top: 1px !important;
        transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel .pa-mega-ico svg {
        width: 20px !important;
        height: 20px !important;
        stroke-width: 1.85 !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel .pa-mega-card-link:hover .pa-mega-ico,
    body.pa-nav-style-inline_bar .pa-mega-panel .pa-mega-card-link:focus-visible .pa-mega-ico,
    body.pa-nav-style-inline_bar .pa-mega-panel .pa-mega-group-card.is-detail-active .pa-mega-ico,
    body.pa-nav-style-inline_bar .pa-mega-panel .pa-mega-sublink:hover .pa-mega-ico {
        background: rgba(255, 153, 0, 0.20) !important;
        border-color: rgba(255, 153, 0, 0.48) !important;
        color: var(--pa-gold-light, #ffd27d) !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-card-text {
        display: flex !important;
        flex-direction: column !important;
        min-width: 0 !important;
        gap: 3px !important;
        text-align: left !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel .pa-mega-card-label {
        font: 700 15px/1.32 'Inter', system-ui, -apple-system, sans-serif !important;
        color: #ffffff !important;
        letter-spacing: -0.005em !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel .pa-mega-card-desc {
        font: 400 12.8px/1.48 'Inter', system-ui, -apple-system, sans-serif !important;
        color: #cfe3d7 !important;
        margin: 0 !important;
        display: -webkit-box !important;
        -webkit-line-clamp: 2 !important;
        -webkit-box-orient: vertical !important;
        overflow: hidden !important;
    }
    /* Nested split-mode dark emerald parity */
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-group-card {
        background: transparent !important;
        border: 1px solid transparent !important;
        border-radius: 12px !important;
        box-shadow: none !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-group-card:hover,
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-group-card.is-detail-active {
        background: rgba(255, 255, 255, 0.09) !important;
        border-color: rgba(255, 255, 255, 0.2) !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-group-link,
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-group-trigger {
        color: #ffffff !important;
        background: transparent !important;
        padding: 11px 12px !important;
        align-items: flex-start !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-group-cnt {
        background: rgba(255, 255, 255, 0.14) !important;
        color: var(--pa-gold-light, #ffd27d) !important;
        border-color: rgba(255, 255, 255, 0.14) !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-chev {
        color: #cfe3d7 !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-detail {
        background: rgba(255, 255, 255, 0.06) !important;
        border: 1px solid rgba(255, 255, 255, 0.14) !important;
        border-radius: 14px !important;
        padding: 18px 20px !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-detail-title {
        color: var(--pa-gold, #ff9900) !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-detail-direct {
        color: var(--pa-gold-light, #ffd27d) !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-detail-pill {
        background: rgba(255, 255, 255, 0.09) !important;
        border-color: rgba(255, 255, 255, 0.18) !important;
        color: #e6f4ee !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-detail-pill.is-active {
        background: var(--pa-gold, #ff9900) !important;
        border-color: var(--pa-gold, #ff9900) !important;
        color: #1b1200 !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-sublink,
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-sub3-trigger {
        color: #cfe3d7 !important;
        background: transparent !important;
        border-radius: 10px !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-sublink:hover,
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-sublink:focus-visible,
    body.pa-nav-style-inline_bar .pa-mega-panel.is-split-mode .pa-mega-sub3-trigger:hover {
        background: rgba(255, 255, 255, 0.1) !important;
        color: #ffffff !important;
    }
    body.pa-nav-style-inline_bar .pa-nav-search-li {
        display: inline-flex !important;
        align-items: center;
        margin-left: 6px;
    }
    body.pa-nav-style-inline_bar .pa-nav-ma-search-btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 36px !important;
        height: 36px !important;
        min-width: 0 !important;
        padding: 0 !important;
        border-radius: 999px !important;
        border: 1px solid #cbd5e1 !important;
        background: #f8fafc !important;
        color: var(--pa-green, #056e4f) !important;
        cursor: pointer;
        transition: background-color 150ms ease, border-color 150ms ease, transform 120ms cubic-bezier(0.23, 1, 0.32, 1);
    }
    body.pa-nav-style-inline_bar .pa-nav-ma-search-btn:hover,
    body.pa-nav-style-inline_bar .pa-nav-ma-search-btn:focus-visible {
        background: #eaf5f0 !important;
        border-color: #056e4f !important;
    }
    body.pa-nav-style-inline_bar .pa-nav-ma-search-btn:active {
        transform: scale(0.95);
    }
    @media (prefers-reduced-motion: reduce) {
        body.pa-nav-style-inline_bar .pa-mega-panel {
            transition: opacity 120ms ease !important;
            transform: none !important;
        }
        body.pa-nav-style-inline_bar #ast-hf-menu-1 > .menu-item > .menu-link::after,
        body.pa-nav-style-inline_bar .pa-shell-menu > li:not(.pa-nav-search-li) > a::after {
            transition: none !important;
        }
    }
    html[data-pa-nomotion="1"] body.pa-nav-style-inline_bar .pa-mega-panel {
        transition: none !important;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-classic-shell .main-header-bar {
        background: #0b1d16 !important;
        border-bottom-color: #1e3a2d !important;
        box-shadow: 0 8px 22px -14px rgba(0, 0, 0, 0.5) !important;
    }
    html[data-pa-theme="dark"].pa-nav-stuck body.pa-nav-style-inline_bar.pa-sinova-classic-shell .main-header-bar {
        background: rgba(11, 29, 22, 0.97) !important;
        border-bottom-color: #1e3a2d !important;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar .pa-brand-kicker,
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar .pa-brand-addr {
        color: #94a3b8 !important;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .site-title a {
        color: #d1fae5 !important;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .site-description {
        color: #94a3b8 !important;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link {
        color: #e6f4ee !important;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-item > .menu-link,
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-menu-ancestor > .menu-link,
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .current-page-ancestor > .menu-link,
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link:hover,
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item.is-mega-open > .menu-link {
        color: var(--pa-gold-light, #ffd27d) !important;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar .pa-nav-ma-search-btn {
        background: #142a21 !important;
        border-color: #2c4d3e !important;
        color: var(--pa-gold-light, #ffd27d) !important;
    }
}
@media (min-width: 922px) and (max-width: 1340px) {
    body.pa-nav-style-inline_bar .pa-brand-addr,
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .site-description,
    body.pa-nav-style-inline_bar .pa-inline-shell-brand .pa-shell-brand-sub {
        display: none !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .pa-header-custom-logo,
    body.pa-nav-style-inline_bar .pa-inline-shell-brand .pa-shell-logo-img {
        height: 50px !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link {
        padding: 0 9px !important;
        font-size: 12.6px !important;
    }
}
@media (min-width: 922px) and (max-width: 1180px) {
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left:not(.pa-nav-menu-section),
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-inline-shell-brand {
        max-width: 290px !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .pa-header-custom-logo,
    body.pa-nav-style-inline_bar .pa-inline-shell-brand .pa-shell-logo-img {
        height: 44px !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link {
        font-size: 11.8px !important;
        padding: 0 7px !important;
    }
    body.pa-nav-style-inline_bar .pa-mega-panel:not(.is-split-mode) .pa-mega-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
    }
}
@media (min-width: 922px) and (max-width: 1050px) {
    body.pa-nav-style-inline_bar .pa-brand-kicker {
        display: none !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header .site-header-primary-section-left:not(.pa-nav-menu-section),
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-inline-shell-brand {
        max-width: 225px !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-classic-shell #ast-desktop-header #ast-hf-menu-1 > .menu-item > .menu-link {
        font-size: 11.2px !important;
        padding: 0 5.5px !important;
    }
    body.pa-nav-style-inline_bar .pa-nav-ma-search-btn {
        width: 32px !important;
        height: 32px !important;
    }
}
@media (min-width: 961px) {
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-masthead {
        display: none !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-navwrap {
        background: #ffffff !important;
        border-bottom: 1px solid #d5e2dc !important;
        box-shadow: 0 2px 12px rgba(3, 58, 42, 0.06) !important;
    }
    html.pa-nav-stuck body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-navwrap {
        background: rgba(255, 255, 255, 0.97) !important;
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        box-shadow: 0 10px 26px -14px rgba(3, 58, 42, 0.16) !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-nav-row {
        position: relative;
        display: flex;
        flex-wrap: nowrap;
        align-items: stretch;
        justify-content: space-between;
        max-width: min(1400px, 100%);
        margin-inline: auto;
        padding: 0 clamp(16px, 2.2vw, 32px);
        min-height: 78px;
        gap: clamp(14px, 1.6vw, 24px);
        background: transparent !important;
    }
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-inline-shell-brand {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        text-decoration: none !important;
        flex: 1 1 auto;
        min-width: 170px;
        max-width: 430px;
        overflow: hidden;
        padding: 10px 0;
    }
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-inline-shell-brand .pa-shell-logo-img {
        height: 58px;
        width: auto;
        max-width: 56px;
        object-fit: contain;
        flex-shrink: 0;
        filter: drop-shadow(0 2px 5px rgba(3, 58, 42, 0.16));
    }
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-inline-shell-brand > div {
        min-width: 0;
        max-width: 100%;
        overflow: hidden;
    }
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-inline-shell-brand .pa-shell-brand-title {
        color: var(--pa-green, #056e4f);
        font-size: clamp(1.0rem, 1.25vw, 1.2rem);
        font-weight: 800;
        line-height: 1.24;
        margin: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-inline-shell-brand .pa-shell-brand-sub {
        color: #5b6b64;
        font-size: 11px;
        line-height: 1.3;
        margin: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu {
        display: flex;
        align-items: stretch;
        justify-content: flex-end;
        flex: 0 0 auto;
        min-width: max-content;
        min-height: 78px;
        margin: 0 0 0 auto;
        gap: clamp(1px, 0.25vw, 4px);
        position: static;
    }
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li {
        display: inline-flex;
        align-items: stretch;
        flex: 0 0 auto;
        position: static;
    }
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li:not(.pa-nav-search-li) > a {
        display: inline-flex;
        align-items: center;
        min-height: 78px;
        padding: 0 clamp(8px, 0.9vw, 14px);
        color: #16251f;
        font: 600 clamp(12.2px, 0.92vw, 13.8px)/1.2 'Inter', system-ui, -apple-system, sans-serif;
        border: 0;
        border-radius: 0;
        background: transparent;
        box-shadow: none;
        position: relative;
        white-space: nowrap;
        transition: color 150ms ease;
    }
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li:not(.pa-nav-search-li) > a::after {
        content: "";
        position: absolute;
        left: 8px;
        right: 8px;
        bottom: 0;
        height: 3px;
        border-radius: 3px 3px 0 0;
        background: var(--pa-gold, #ff9900);
        opacity: 0;
        transform: scaleX(0);
        transform-origin: center center;
        transition: transform 200ms cubic-bezier(0.23, 1, 0.32, 1), opacity 150ms ease;
    }
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li:not(.pa-nav-search-li) > a:hover,
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li.is-mega-open > a,
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li.current-menu-item > a,
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li.current-menu-ancestor > a,
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li.current-page-ancestor > a {
        color: var(--pa-green, #056e4f);
        background: transparent;
        box-shadow: none;
    }
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li:not(.pa-nav-search-li) > a:hover::after,
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li.is-mega-open > a::after,
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li.current-menu-item > a::after,
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li.current-menu-ancestor > a::after,
    body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li.current-page-ancestor > a::after {
        opacity: 1;
        transform: scaleX(1);
    }
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-navwrap {
        background: #0b1d16 !important;
        border-bottom-color: #1e3a2d !important;
    }
    html[data-pa-theme="dark"].pa-nav-stuck body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-navwrap {
        background: rgba(11, 29, 22, 0.97) !important;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-inline-shell-brand .pa-shell-brand-title {
        color: #d1fae5;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-inline-shell-brand .pa-shell-brand-sub {
        color: #94a3b8;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li:not(.pa-nav-search-li) > a {
        color: #e6f4ee;
    }
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li:not(.pa-nav-search-li) > a:hover,
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li.is-mega-open > a,
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li.current-menu-item > a,
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li.current-menu-ancestor > a,
    html[data-pa-theme="dark"] body.pa-nav-style-inline_bar.pa-sinova-block-shell .pa-shell-menu > li.current-page-ancestor > a {
        color: var(--pa-gold-light, #ffd27d);
    }
}
@media (max-width: 960px) {
    .pa-inline-shell-brand,
    .pa-brand-kicker,
    .pa-brand-addr {
        display: none !important;
    }
}

/* Gaya Sirius (Edisi Spesial): 1) Kartu Layanan Bersih Dwi-Warna (.pa-svc-clean-civic) */
.pa-svc-clean-civic { margin-bottom: 26px; }
.pa-scc-head { margin-bottom: 14px; text-align: left; }
.pa-scc-head h2 { margin: 0 0 4px !important; font-size: clamp(1.1rem, 1.8vw, 1.38rem) !important; font-weight: 800 !important; color: #043927 !important; }
.pa-scc-head p { margin: 0; font-size: 13px; color: #64748b; }
.pa-scc-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}
@media (min-width: 1025px) {
    .pa-scc-grid[data-svc-count="1"] { grid-template-columns: minmax(0, 540px); justify-content: center; }
    .pa-scc-grid[data-svc-count="2"] { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .pa-scc-grid[data-svc-count="3"],
    .pa-scc-grid[data-svc-count="6"],
    .pa-scc-grid[data-svc-count="9"] { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .pa-scc-grid[data-svc-count="5"] { grid-template-columns: repeat(6, minmax(0, 1fr)); }
    .pa-scc-grid[data-svc-count="5"] > .pa-scc-card { grid-column: span 2; }
    .pa-scc-grid[data-svc-count="5"] > .pa-scc-card:nth-child(4) { grid-column: 2 / span 2; }
    .pa-scc-grid[data-svc-count="7"],
    .pa-scc-grid[data-svc-count="10"],
    .pa-scc-grid[data-svc-count="11"] { grid-template-columns: repeat(8, minmax(0, 1fr)); }
    .pa-scc-grid[data-svc-count="7"] > .pa-scc-card,
    .pa-scc-grid[data-svc-count="10"] > .pa-scc-card,
    .pa-scc-grid[data-svc-count="11"] > .pa-scc-card { grid-column: span 2; }
    .pa-scc-grid[data-svc-count="7"] > .pa-scc-card:nth-child(5),
    .pa-scc-grid[data-svc-count="11"] > .pa-scc-card:nth-child(9) { grid-column: 2 / span 2; }
    .pa-scc-grid[data-svc-count="10"] > .pa-scc-card:nth-child(9) { grid-column: 3 / span 2; }
}
@media (max-width: 1024px) { .pa-scc-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 580px) { .pa-scc-grid { grid-template-columns: 1fr; gap: 10px; } }
.pa-scc-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 18px;
    border-radius: 14px;
    background: #ffffff;
    border: 1px solid #e2ece6;
    box-shadow: 0 4px 14px -8px rgba(2, 44, 34, 0.14);
    text-decoration: none !important;
    color: #0f172a !important;
    text-align: left;
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
}
.pa-scc-card:hover,
.pa-scc-card:focus-visible {
    transform: translateY(-2px);
    border-color: #056e4f;
    box-shadow: 0 12px 26px -12px rgba(5, 110, 79, 0.24);
}
.pa-scc-icon {
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.pa-scc-icon svg,
.pa-scc-icon img { width: 40px; height: 36px; object-fit: contain; display: block; }
.pa-scc-text { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.pa-scc-text strong { font-size: 14px; font-weight: 800; color: #0f172a; line-height: 1.25; }
.pa-scc-text small { font-size: 12px; color: #64748b; line-height: 1.38; }
html[data-pa-theme="dark"] .pa-scc-head h2 { color: #E5C158 !important; }
html[data-pa-theme="dark"] .pa-scc-head p,
html[data-pa-theme="dark"] .pa-scc-text small { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-scc-card { background: #14241c; border-color: #2f4e3d; color: #f1f5f9 !important; }
html[data-pa-theme="dark"] .pa-scc-text strong { color: #ffffff; }
html[data-pa-theme="dark"] .pa-scc-card:hover { border-color: #C9A227; background: #193126; }

/* Opsi F · Fomalhaut — Panorama Hero + Floating Dock + Arch Glowing Rails + Kinetic Stats Deck */
.pa-hero-panorama {
    position: relative;
    border-radius: 18px;
    border: 1px solid rgba(5, 110, 79, 0.24);
    box-shadow: 0 22px 48px -26px rgba(2, 44, 34, 0.55);
    overflow: hidden;
    min-height: 416px;
}
.pa-hero-panorama .pa-he-slides,
.pa-hero-panorama .pa-he-slide { min-height: 416px; }
.pa-hero-panorama .pa-he-slide::after {
    background: linear-gradient(108deg, rgba(2, 44, 34, 0.92) 0%, rgba(4, 57, 39, 0.78) 46%, rgba(5, 110, 79, 0.36) 100%);
}
.pa-hero-panorama .pa-he-inner { padding-top: 72px; padding-bottom: 84px; }
.pa-hp-hud {
    position: absolute;
    top: 14px;
    left: 20px;
    right: 20px;
    z-index: 6;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 7px 14px;
    border-radius: 999px;
    background: rgba(2, 44, 34, 0.58);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    border: 1px solid rgba(255, 255, 255, 0.16);
}
.pa-hp-hud-l { display: inline-flex; align-items: center; gap: 8px; min-width: 0; flex-shrink: 1; }
.pa-hp-live-dot {
    width: 8px;
    height: 8px;
    border-radius: 999px;
    background: #fbbf24;
    box-shadow: 0 0 0 0 rgba(251, 191, 36, 0.65);
    animation: paHpPulse 2.1s ease-out infinite;
    flex-shrink: 0;
}
@keyframes paHpPulse {
    0% { box-shadow: 0 0 0 0 rgba(251, 191, 36, 0.62); }
    70% { box-shadow: 0 0 0 8px rgba(251, 191, 36, 0); }
    100% { box-shadow: 0 0 0 0 rgba(251, 191, 36, 0); }
}
.pa-hp-hud-kicker {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #fef3c7;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.pa-hp-prog {
    flex: 1 1 80px;
    height: 3px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.18);
    overflow: hidden;
}
.pa-hp-prog-fill {
    display: block;
    width: 100%;
    height: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg, #6ee7b7, #fbbf24);
    transform-origin: left center;
    transform: scaleX(0);
    animation: paHpProgRun var(--pa-hp-dur, 6s) linear infinite;
}
.pa-hero-panorama:hover .pa-hp-prog-fill { animation-play-state: paused; }
@keyframes paHpProgRun {
    from { transform: scaleX(0); }
    to { transform: scaleX(1); }
}
.pa-hp-hud-court {
    font-size: 11px;
    font-weight: 700;
    color: #d1fae5;
    white-space: nowrap;
    flex-shrink: 0;
}
.pa-hp-waves {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    z-index: 2;
    pointer-events: none;
    animation: paHpWaveDrift 18s ease-in-out infinite alternate;
}
@keyframes paHpWaveDrift {
    from { transform: translateX(0); }
    to { transform: translateX(-22px); }
}
.pa-hp-pill {
    background: rgba(212, 175, 55, 0.2) !important;
    border: 1px solid rgba(253, 230, 138, 0.44) !important;
    color: #fef3c7 !important;
}
.pa-hp-title .pa-hp-gold { color: #fcd34d; }
.pa-hp-btn-gold {
    background: linear-gradient(135deg, #f5d26a 0%, #c9a227 100%) !important;
    color: #022c22 !important;
    border: 1px solid #fde68a !important;
    font-weight: 800 !important;
    transition: transform 160ms cubic-bezier(0.23, 1, 0.32, 1), filter 160ms ease !important;
}
.pa-hp-btn-gold:active { transform: scale(0.97) !important; }
.pa-hp-controls { bottom: 64px; }
@media (max-width: 959px) {
    .pa-hero-panorama, .pa-hero-panorama .pa-he-slides, .pa-hero-panorama .pa-he-slide { min-height: 360px; }
    .pa-hero-panorama .pa-he-inner { padding-top: 64px; padding-bottom: 54px; }
    .pa-hp-hud-court, .pa-hp-prog { display: none; }
    .pa-hp-controls { bottom: 16px; }
}

/* Floating Overlap Civic Dock (.pa-svc-floating-dock) */
.pa-svc-floating-dock { position: relative; z-index: 10; margin: 0 0 18px; padding: 0 12px; }
@media (min-width: 960px) {
    .pa-home-grid-12:has(.pa-hero-panorama) .pa-svc-floating-dock,
    body.pa-preset-fomalhaut .pa-svc-floating-dock {
        margin-top: -54px;
        margin-bottom: 10px;
    }
}
.pa-sfd-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
}
.pa-sfd-card {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 15px 15px 16px;
    border-radius: 14px;
    background: #ffffff;
    border: 1px solid #d7e7df;
    box-shadow: 0 14px 30px -18px rgba(2, 44, 34, 0.30);
    text-decoration: none !important;
    color: #0f172a !important;
    overflow: hidden;
    transition: transform 200ms cubic-bezier(0.23, 1, 0.32, 1), border-color 180ms ease, box-shadow 200ms ease;
}
.pa-sfd-card::after {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 3px;
    background: linear-gradient(90deg, #056e4f 0%, #c9a227 100%);
    transform: scaleX(0.32);
    transform-origin: left center;
    transition: transform 220ms cubic-bezier(0.23, 1, 0.32, 1);
}
@media (hover: hover) and (pointer: fine) {
    .pa-sfd-card:hover {
        transform: translateY(-3px);
        border-color: #056e4f;
        box-shadow: 0 18px 34px -18px rgba(5, 110, 79, 0.34);
    }
    .pa-sfd-card:hover::after { transform: scaleX(1); }
}
.pa-sfd-card:active { transform: scale(0.98); }
.pa-sfd-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.pa-sfd-icon {
    width: 42px;
    height: 42px;
    border-radius: 11px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #eef8f3;
    border: 1px solid #d4e8de;
    padding: 5px;
    flex-shrink: 0;
}
.pa-sfd-icon svg, .pa-sfd-icon img { width: 100%; height: 100%; object-fit: contain; }
.pa-sfd-arrow { font-size: 13px; color: #94a3b8; font-weight: 700; }
.pa-sfd-text { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.pa-sfd-text strong { font-size: 14px; font-weight: 800; color: #043927; line-height: 1.25; }
.pa-sfd-text small { font-size: 12px; color: #64748b; line-height: 1.38; }
@media (max-width: 959px) {
    .pa-svc-floating-dock { padding: 0; margin-top: 4px; }
    .pa-sfd-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .pa-sfd-card { padding: 13px 12px 14px; }
}
html[data-pa-theme="dark"] .pa-sfd-card { background: #13231b; border-color: #2e4d3e; color: #f8fafc !important; }
html[data-pa-theme="dark"] .pa-sfd-text strong { color: #fef3c7; }
html[data-pa-theme="dark"] .pa-sfd-text small { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-sfd-icon { background: #0a1f16; border-color: #2d5a46; }

/* Architectural Double-Track Glowing SVG Rails */
.pa-starter-showcase.has-arch-rails .pa-home-grid-12 { position: relative; }
.pa-arch-rails {
    position: absolute;
    inset: -8px -18px;
    pointer-events: none;
    z-index: 0;
    overflow: visible;
}
.pa-arch-rails-svg { width: 100%; height: 100%; overflow: visible; display: block; }
.pa-arch-rail-outer { fill: none; stroke: rgba(5, 110, 79, 0.14); stroke-width: 1.25; }
.pa-arch-rail-inner {
    fill: none;
    stroke: rgba(5, 110, 79, 0.22);
    stroke-width: 1.25;
    stroke-dasharray: 10 8;
    animation: paArchDashFlow 1.4s linear infinite;
}
@keyframes paArchDashFlow {
    from { stroke-dashoffset: 0; }
    to { stroke-dashoffset: -36; }
}
.pa-arch-rail-tracer {
    fill: none;
    stroke-linecap: round;
    stroke-dasharray: 28 1060;
    animation: paArchTracerRun 12s linear infinite;
}
.pa-arch-rail-tracer.is-gold {
    stroke: #d99316;
    stroke-width: 2.3;
    filter: drop-shadow(0 0 4px rgba(217, 147, 22, 0.5));
}
.pa-arch-rail-tracer.is-emerald {
    stroke: #056e4f;
    stroke-width: 2.1;
    animation-delay: -6s;
    filter: drop-shadow(0 0 4px rgba(5, 110, 79, 0.4));
}
@keyframes paArchTracerRun {
    0% { stroke-dashoffset: 28; opacity: 0; }
    5%, 94% { opacity: 0.92; }
    100% { stroke-dashoffset: -1000; opacity: 0; }
}
.pa-starter-showcase.has-arch-rails .pa-hg-slot { position: relative; z-index: 1; }
@media (max-width: 1079px) { .pa-arch-rails { display: none; } }
html[data-pa-theme="dark"] .pa-arch-rail-outer { stroke: rgba(110, 231, 183, 0.16); }
html[data-pa-theme="dark"] .pa-arch-rail-inner { stroke: rgba(251, 191, 36, 0.22); }

/* Parallel 6px Double-Dashed Heading Rules & Contrast Emerald Survey Card (Fomalhaut) */
body.pa-preset-fomalhaut .pa-gp-head { align-items: center; }
body.pa-preset-fomalhaut .pa-gp-head .pa-gp-title {
    display: flex;
    align-items: center;
    flex: 1 1 auto;
    min-width: 0;
}
body.pa-preset-fomalhaut .pa-gp-head .pa-gp-title::after {
    content: "";
    flex: 1 1 36px;
    min-width: 24px;
    height: 6px;
    margin: 0 12px;
    border-top: 1px dashed rgba(5, 110, 79, 0.34);
    border-bottom: 1px dashed rgba(5, 110, 79, 0.34);
}
body.pa-preset-fomalhaut .pa-starter-survey {
    background: linear-gradient(155deg, #022c22 0%, #05553e 100%);
    color: #ffffff;
    border: 1px solid rgba(212, 175, 55, 0.44);
    border-radius: 16px;
    padding: 20px;
}
body.pa-preset-fomalhaut .pa-starter-survey h3 { color: #fef3c7; }
body.pa-preset-fomalhaut .pa-starter-survey .survey-card {
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(212, 175, 55, 0.36);
    color: #ffffff;
}
body.pa-preset-fomalhaut .pa-starter-survey .survey-card strong { color: #fcd34d; }
body.pa-preset-fomalhaut .pa-starter-survey .survey-card span { color: #d1fae5; }
body.pa-preset-fomalhaut .pa-starter-survey .pa-mk-btn {
    background: linear-gradient(135deg, #f5d26a 0%, #c9a227 100%);
    color: #022c22 !important;
    font-weight: 800;
}

/* Kinetic Statistics Deck (.pa-kd-panel-wrap) */
.pa-kd-panel-wrap {
    background: #ffffff;
    border: 1px solid #d5e5de;
    border-radius: 16px;
    padding: 18px 20px 14px;
    box-shadow: 0 12px 28px -18px rgba(2, 44, 34, 0.22);
}
.pa-kd-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
.pa-kd-yr-pill {
    display: inline-flex;
    padding: 2px 9px;
    margin-left: 8px;
    border-radius: 999px;
    background: #eef8f3;
    border: 1px solid #b7e2cd;
    color: #043927;
    font-size: 12px;
    font-weight: 800;
    vertical-align: middle;
}
.pa-kd-head-r { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
.pa-kd-tabs {
    display: inline-flex;
    padding: 3px;
    border-radius: 10px;
    background: #eef3f1;
    border: 1px solid #d5e5de;
    gap: 3px;
}
.pa-kd-tab {
    border: 0;
    background: transparent;
    color: #334155;
    font-size: 12px;
    font-weight: 700;
    padding: 6px 12px;
    border-radius: 8px;
    cursor: pointer;
    transition: background-color 160ms ease, color 160ms ease, transform 140ms cubic-bezier(0.23, 1, 0.32, 1);
}
.pa-kd-tab:active { transform: scale(0.97); }
.pa-kd-tab.is-active { background: #056e4f; color: #ffffff; box-shadow: 0 4px 10px -4px rgba(5, 110, 79, 0.45); }
.pa-kd-inspector {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px 16px;
    padding: 9px 14px;
    border-radius: 11px;
    background: #f4faf7;
    border: 1px solid #d5e5de;
    margin-bottom: 10px;
    font-size: 12.5px;
}
.pa-kd-insp-mo { color: #043927; font-size: 13px; }
.pa-kd-insp-metrics { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; color: #334155; font-variant-numeric: tabular-nums; }
.pa-kd-insp-metrics b { color: #056e4f; }
.pa-kd-insp-metrics b.is-gold { color: #b45309; }
.pa-kd-insp-metrics b.is-muted { color: #475569; }
.pa-kd-insp-pill { padding: 2px 9px; border-radius: 999px; background: #056e4f; color: #ffffff !important; font-weight: 700; }
.pa-kd-insp-pill b { color: #fde68a !important; }
.pa-kd-svg-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }
.pa-kd-iso-svg, .pa-kd-radial-svg { width: 100%; min-width: 600px; height: auto; display: block; }
.pa-kd-iso-col { cursor: pointer; outline: none; transition: opacity 180ms ease; }
.pa-kd-iso-svg.has-hover .pa-kd-iso-col:not(.is-hovered) { opacity: 0.42; }
.pa-kd-iso-col:focus-visible polygon:last-of-type { stroke: #c9a227; stroke-width: 2; }
.pa-kd-cap-txt { font-size: 7.5px; font-weight: 800; fill: #ffffff; letter-spacing: 0.03em; }
.pa-kd-mo-lbl { font-size: 10.5px; font-weight: 800; fill: #043927; }
.pa-kd-mo-val { font-size: 9.5px; font-weight: 600; fill: #64748b; }
.pa-kd-radial-item { cursor: pointer; outline: none; transition: opacity 180ms ease; }
.pa-kd-radial-svg.has-hover .pa-kd-radial-item:not(.is-hovered) { opacity: 0.36; }
.pa-kd-ring-num { font-size: 10.5px; font-weight: 800; }
.pa-kd-ring-pct { font-size: 19px; font-weight: 900; }
.pa-kd-ring-lbl { font-size: 12px; font-weight: 600; fill: #334155; }
.pa-kd-hub-kicker { font-size: 9.5px; font-weight: 800; letter-spacing: 0.08em; fill: #64748b; }
.pa-kd-hub-val { font-size: 19px; font-weight: 900; fill: #043927; }
.pa-kd-hub-sub { font-size: 9.5px; font-weight: 700; fill: #94a3b8; }
.pa-kd-others { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-top: 8px; }
.pa-kd-others-lbl { font-size: 11.5px; font-weight: 700; color: #64748b; }
.pa-kd-other-pill { font-size: 11px; padding: 3px 9px; border-radius: 999px; background: #f1f5f3; border: 1px solid #d5e5de; color: #334155; }
.pa-kd-other-pill b { color: #056e4f; margin-left: 3px; }
.pa-kd-insights { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-top: 12px; }
.pa-kd-ins-card {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 16px;
    border-radius: 13px;
    background: #f8fbf9;
    border: 1px solid #d5e5de;
}
.pa-kd-ins-txt { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.pa-kd-ins-kicker { font-size: 10.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; }
.pa-kd-ins-name { font-size: 13px; font-weight: 800; color: #0f172a; }
.pa-kd-ins-num { font-size: 24px; font-weight: 900; color: #056e4f; line-height: 1.1; font-variant-numeric: tabular-nums; }
.pa-kd-ins-num.is-gold { color: #d97706; }
.pa-kd-ins-txt small { font-size: 11.5px; color: #64748b; }
.pa-kd-wave-bars { display: flex; align-items: flex-end; gap: 5px; height: 42px; flex-shrink: 0; padding-bottom: 2px; }
.pa-kd-wave-bars span {
    width: 10px;
    border-radius: 4px 4px 2px 2px;
    background: linear-gradient(180deg, #10b981 0%, #056e4f 100%);
    transform-origin: bottom center;
    animation: paKdBarWave 2.4s ease-in-out infinite;
}
.pa-kd-wave-bars span:nth-child(1) { height: 22px; animation-delay: 0s; }
.pa-kd-wave-bars span:nth-child(2) { height: 32px; animation-delay: 0.35s; }
.pa-kd-wave-bars span:nth-child(3) { height: 40px; animation-delay: 0.7s; }
@keyframes paKdBarWave {
    0%, 100% { transform: scaleY(0.88); }
    50% { transform: scaleY(1.12); }
}
.pa-kd-spark { width: 124px; height: 52px; flex-shrink: 0; overflow: visible; }
.pa-kd-spark-area { animation: paKdAreaSweep 3.4s cubic-bezier(0.22, 1, 0.36, 1) infinite; }
@keyframes paKdAreaSweep {
    0% { clip-path: inset(0 100% 0 0); opacity: 0.25; }
    55%, 85% { clip-path: inset(0 0 0 0); opacity: 1; }
    100% { clip-path: inset(0 0 0 0); opacity: 0.2; }
}
.pa-kd-spark-draw {
    stroke-dasharray: 100;
    animation: paKdSparkLoop 3.4s cubic-bezier(0.22, 1, 0.36, 1) infinite;
}
@keyframes paKdSparkLoop {
    0% { stroke-dashoffset: 100; opacity: 0.3; }
    55%, 88% { stroke-dashoffset: 0; opacity: 1; }
    100% { stroke-dashoffset: 0; opacity: 0.25; }
}
.pa-kd-spark-halo { opacity: 0.32; transform-origin: center; animation: paKdHaloBeat 2.2s ease-in-out infinite; }
@keyframes paKdHaloBeat {
    0%, 100% { opacity: 0.22; }
    50% { opacity: 0.56; }
}
.pa-kd-spark-dot { animation: paKdDotBeat 3.4s ease-in-out infinite; }
.pa-kd-spark-dot.d2 { animation-delay: 0.32s; }
.pa-kd-spark-dot.d3 { animation-delay: 0.64s; }
.pa-kd-spark-dot.d4 { animation-delay: 0.96s; }
@keyframes paKdDotBeat {
    0%, 100% { opacity: 0.35; }
    50% { opacity: 1; }
}
@media (max-width: 720px) {
    .pa-kd-insights { grid-template-columns: 1fr; }
    .pa-kd-panel-wrap { padding: 14px; }
}
@media (prefers-reduced-motion: reduce) {
    .pa-hp-live-dot, .pa-hp-prog-fill, .pa-hp-waves,
    .pa-arch-rail-inner, .pa-arch-rail-tracer,
    .pa-kd-wave-bars span, .pa-kd-spark-area, .pa-kd-spark-draw, .pa-kd-spark-halo, .pa-kd-spark-dot {
        animation: none !important;
    }
    .pa-hp-prog-fill { transform: scaleX(1); }
    .pa-kd-spark-area { clip-path: none; }
    .pa-kd-spark-draw { stroke-dashoffset: 0; }
}
html[data-pa-theme="dark"] .pa-kd-panel-wrap { background: #102018; border-color: #2c4c3d; }
html[data-pa-theme="dark"] .pa-kd-tabs { background: #0a1912; border-color: #2c4c3d; }
html[data-pa-theme="dark"] .pa-kd-tab { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-kd-inspector,
html[data-pa-theme="dark"] .pa-kd-ins-card { background: #142a20; border-color: #2f5140; }
html[data-pa-theme="dark"] .pa-kd-insp-mo,
html[data-pa-theme="dark"] .pa-kd-ins-name,
html[data-pa-theme="dark"] .pa-kd-mo-lbl,
html[data-pa-theme="dark"] .pa-kd-ring-lbl { color: #f1f5f9; fill: #e2e8f0; }
html[data-pa-theme="dark"] .pa-kd-insp-metrics,
html[data-pa-theme="dark"] .pa-kd-ins-txt small { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-kd-mo-val { fill: #94a3b8; }

/* Gaya Sirius (Edisi Spesial): 2) Feed Jadwal Sidang Bersih (.pa-sched-feed-card) */
.pa-sched-feed-card {
    background: #ffffff;
    border: 1px solid #d7e7df;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 8px 24px -14px rgba(2, 44, 34, 0.14);
    text-align: left;
}
.pa-sf-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 13px 18px;
    background: #eef8f3;
    border-bottom: 1px solid #d7e7df;
}
.pa-sf-head-l { display: flex; align-items: center; gap: 10px; }
.pa-sf-ico { width: 22px; height: 22px; color: #056e4f; display: inline-flex; }
.pa-sf-ico svg { width: 100%; height: 100%; }
.pa-sf-title { margin: 0 !important; font-size: 15px !important; font-weight: 800 !important; color: #043927 !important; border: 0 !important; padding: 0 !important; }
.pa-sf-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 26px;
    height: 24px;
    padding: 0 8px;
    border-radius: 999px;
    background: #056e4f;
    color: #ffffff;
    font-size: 12px;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}
.pa-sf-head-r { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.pa-sf-date-lbl { font-size: 12px; font-weight: 600; color: #475569; }
.pa-sf-live-link { font-size: 12px; font-weight: 700; color: #056e4f !important; text-decoration: none !important; }
.pa-sf-live-link:hover { text-decoration: underline !important; }
.pa-sf-viewport {
    position: relative;
    max-height: 292px;
    overflow-y: auto;
    overflow-x: hidden;
    scrollbar-width: thin;
}
.pa-sched-feed-card:has(.is-animated) .pa-sf-viewport { overflow: hidden; }
.pa-sf-track { display: flex; flex-direction: column; }
.pa-sf-track.is-animated { animation: paSchedFeedScroll var(--pa-sf-dur, 24s) linear infinite; }
.pa-sched-feed-card:hover .pa-sf-track.is-animated,
.pa-sched-feed-card:focus-within .pa-sf-track.is-animated,
.pa-sched-feed-card.is-paused .pa-sf-track.is-animated { animation-play-state: paused; }
html[data-pa-nomotion="1"] .pa-sf-track.is-animated { animation: none !important; }
html[data-pa-nomotion="1"] .pa-sf-row[aria-hidden="true"] { display: none; }
@media (prefers-reduced-motion: reduce) {
    .pa-sf-track.is-animated { animation: none !important; }
    .pa-sf-row[aria-hidden="true"] { display: none; }
}
@keyframes paSchedFeedScroll {
    0% { transform: translate3d(0, 0, 0); }
    100% { transform: translate3d(0, -50%, 0); }
}
.pa-sf-row {
    display: grid;
    grid-template-columns: 44px minmax(0, 1fr) auto;
    align-items: center;
    gap: 14px;
    padding: 12px 18px;
    border-bottom: 1px solid #eef2f0;
    transition: background-color 0.15s ease;
}
.pa-sf-row:hover { background: #f8fcfa; }
.pa-sf-datebadge {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    background: #eef8f3;
    border: 1px solid #cce7d9;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    line-height: 1.05;
}
.pa-sf-datebadge strong { font-size: 14px; font-weight: 900; color: #043927; font-variant-numeric: tabular-nums; }
.pa-sf-datebadge span { font-size: 9.5px; font-weight: 800; color: #056e4f; letter-spacing: 0.04em; }
.pa-sf-main { min-width: 0; }
.pa-sf-main-top { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 3px; }
.pa-sf-case { font-size: 13.5px; font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums; }
.pa-sf-kind { padding: 2px 9px; border-radius: 6px; background: #fef3c7; border: 1px solid #fde68a; color: #92400e; font-size: 11px; font-weight: 700; }
.pa-sf-agenda { margin: 0; font-size: 12.5px; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.pa-sf-room {
    padding: 4px 12px;
    border-radius: 999px;
    border: 1px solid #d5e2db;
    background: #ffffff;
    color: #334155;
    font-size: 11.5px;
    font-weight: 700;
    white-space: nowrap;
}
.pa-sf-empty { padding: 20px 18px; font-size: 13px; color: #475569; }
.pa-sf-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 18px;
    background: #eef8f3;
    border-top: 1px solid #d7e7df;
}
.pa-sf-all {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    font-size: 12.5px;
    font-weight: 800;
    color: #056e4f !important;
    text-decoration: none !important;
}
.pa-sf-all:hover { text-decoration: underline !important; }
.pa-sf-dot { width: 7px; height: 7px; border-radius: 50%; background: #056e4f; }
.pa-sf-pause {
    padding: 5px 14px !important;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}
.pa-sf-pause:hover { border-color: #056e4f; color: #043927; }
@media (max-width: 640px) {
    .pa-sf-row { grid-template-columns: 40px minmax(0, 1fr); }
    .pa-sf-room { grid-column: 2; justify-self: start; }
}
html[data-pa-theme="dark"] .pa-sched-feed-card { background: #14241c; border-color: #2f4e3d; }
html[data-pa-theme="dark"] .pa-sf-head,
html[data-pa-theme="dark"] .pa-sf-foot { background: #0f1d16; border-color: #2c4637; }
html[data-pa-theme="dark"] .pa-sf-title { color: #E5C158 !important; }
html[data-pa-theme="dark"] .pa-sf-date-lbl,
html[data-pa-theme="dark"] .pa-sf-agenda,
html[data-pa-theme="dark"] .pa-sf-empty { color: #cbd5e1; }
html[data-pa-theme="dark"] .pa-sf-row { border-bottom-color: #22382c; }
html[data-pa-theme="dark"] .pa-sf-row:hover { background: #1a3025; }
html[data-pa-theme="dark"] .pa-sf-case { color: #f8fafc; }
html[data-pa-theme="dark"] .pa-sf-datebadge { background: #1b3427; border-color: #355a47; }
html[data-pa-theme="dark"] .pa-sf-datebadge strong { color: #E5C158; }
html[data-pa-theme="dark"] .pa-sf-datebadge span { color: #6ee7b7; }
html[data-pa-theme="dark"] .pa-sf-room,
html[data-pa-theme="dark"] .pa-sf-pause { background: #1c3126; border-color: #355241; color: #e2e8f0; }
html[data-pa-theme="dark"] .pa-sf-all,
html[data-pa-theme="dark"] .pa-sf-live-link { color: #6ee7b7 !important; }
html[data-pa-theme="dark"] .pa-sf-dot { background: #34d399; }

/* Popup Pengumuman Beranda (Opsional) */
#pa-promo-popup {
    padding: 0;
    border: 1px solid rgba(201, 162, 39, 0.65);
    border-radius: 18px;
    max-width: min(92vw, 540px);
    width: 100%;
    background: #ffffff;
    box-shadow: 0 24px 60px rgba(2, 44, 34, 0.42);
    overflow: hidden;
}
#pa-promo-popup::backdrop { background: rgba(2, 44, 34, 0.62); backdrop-filter: blur(4px); }
.pa-promo-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 13px 16px; background: linear-gradient(125deg, #033022, #056e4f); color: #ffffff; }
.pa-promo-head h3 { margin: 0; font-size: 15px; font-weight: 800; color: #E5C158; }
#pa-promo-close { padding: 4px 10px !important; border-radius: 999px; border: 1px solid rgba(255,255,255,0.35); background: rgba(255,255,255,0.12); color: #fff; font-weight: 800; cursor: pointer; }
.pa-promo-body { padding: 16px; text-align: left; }
.pa-promo-body img { width: 100%; max-height: 240px; object-fit: cover; border-radius: 10px; margin-bottom: 12px; display: block; }
.pa-promo-body p { margin: 0 0 14px; font-size: 13.5px; line-height: 1.55; color: #334155; }
.pa-promo-foot { display: flex; justify-content: flex-end; gap: 10px; }
.pa-promo-cta { display: inline-flex; align-items: center; padding: 8px 16px; border-radius: 9px; background: #056e4f; color: #ffffff !important; font-size: 13px; font-weight: 700; text-decoration: none !important; }
html[data-pa-theme="dark"] #pa-promo-popup { background: #14241c; color: #e6f4ee; border-color: rgba(229, 193, 88, 0.55); }
html[data-pa-theme="dark"] .pa-promo-body p { color: #cbd5e1; }
<?php
    $cssRaw = (string) ob_get_clean();
    $cssMin = (string) preg_replace('/\/\*[\s\S]*?\*\//', '', $cssRaw);
    $cssMin = (string) preg_replace('/\s*\r?\n\s*/', '', $cssMin);
    $cssMin = (string) preg_replace('/\s{2,}/', ' ', $cssMin);
    $cssMin = trim(str_replace(array(' {', '{ ', ' }', '; '), array('{', '{', '}', ';'), $cssMin));
    $cssKey = substr(md5((defined('PA_SINOVA_STARTER_BUILD') ? PA_SINOVA_STARTER_BUILD : '3.3.0') . '|' . md5($cssMin)), 0, 12);
    $cssUrl = pa_sinova_write_cached_asset('pa-ui-' . $cssKey . '-min.css', $cssMin);
    if ($cssUrl !== '') : ?>
<link rel="stylesheet" id="pa-sinova-starter-ui-css" href="<?php echo esc_url($cssUrl); ?>">
    <?php else : ?>
<style id="pa-sinova-starter-ui-css"><?php echo $cssMin; ?></style>
    <?php endif;
}, 90);

// 8. Topbar Institusional (Semua Tema) + Shell Header/Menu Saat Memakai Tema Blok WordPress
add_action('wp_body_open', static function () {
    if (is_admin() || pa_sinova_is_adoption_mode()) {
        return;
    }
    $cfg     = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $satker  = $cfg['satker_name'] ?? (get_bloginfo('name') ?: 'Pengadilan Agama');
    $tagline = get_bloginfo('description') ?: 'Portal Resmi Keterbukaan Informasi Publik';
    $phone   = $cfg['phone'] ?? '';

    $tzInfo  = function_exists('pa_sinova_timezone_info') ? pa_sinova_timezone_info() : array('zone' => 'WIB', 'tz' => 'Asia/Jakarta', 'offset' => 7, 'label' => 'WIB (UTC+7)');
    $tzZone  = $tzInfo['zone'];
    $wibNow  = new DateTimeImmutable('now', new DateTimeZone($tzInfo['tz']));
    $daysId  = array('Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu');
    $monsId  = array(1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
    $clockInit = $daysId[(int) $wibNow->format('w')] . ', '
        . $wibNow->format('j') . ' '
        . ($monsId[(int) $wibNow->format('n')] ?? $wibNow->format('F')) . ' '
        . $wibNow->format('Y') . ' · ' . $wibNow->format('H:i:s') . ' ' . $tzZone;
    $emg    = trim((string) ($cfg['emergency_notice'] ?? ''));
    $emgUrl = trim((string) ($cfg['emergency_notice_url'] ?? ''));
    $ptsp   = function_exists('pa_sinova_ptsp_schedule') ? pa_sinova_ptsp_schedule($cfg) : array(
        'tooltip_text' => 'Jam layanan PTSP: Senin–Kamis 08.00–16.30 ' . $tzZone . ' · Jumat 08.00–17.00 ' . $tzZone,
    );
    $ptspInit = function_exists('pa_sinova_ptsp_status_at')
        ? pa_sinova_ptsp_status_at($ptsp, (int) $wibNow->format('w'), ((int) $wibNow->format('H') * 60) + (int) $wibNow->format('i'))
        : array('state' => 'closed', 'label' => '● PTSP');
    $ptspState = in_array((string) ($ptspInit['state'] ?? ''), array('open', 'break', 'closed'), true) ? (string) $ptspInit['state'] : 'closed';
    $ptspLabel = (string) ($ptspInit['label'] ?? '● PTSP');
    ?>
<div id="pa-scroll-progress" aria-hidden="true"></div>
<?php if ($emg !== '') : ?>
<div class="pa-emergency-bar" role="alert">
    <div class="pa-shell-inner">
        <span>⚠ <strong>INFORMASI SERTA-MERTA:</strong> <?php echo esc_html($emg); ?>
        <?php if ($emgUrl !== '') : ?>
            <a href="<?php echo esc_url($emgUrl); ?>">Lihat Detail →</a>
        <?php endif; ?>
        </span>
    </div>
</div>
<?php endif; ?>
<div class="pa-shell-topbar">
    <div class="pa-shell-inner">
        <span id="pa-live-clock" class="pa-live-clock" title="<?php echo esc_attr($tzInfo['label']); ?>"><?php echo esc_html($clockInit); ?></span>
        <div class="pa-shell-topbar-links">
            <span id="pa-ptsp-live-pill" class="pa-ptsp-pill is-<?php echo esc_attr($ptspState); ?>" data-pa-tip="<?php echo esc_attr((string) ($ptsp['tooltip_text'] ?? '')); ?>"><?php echo esc_html($ptspLabel); ?></span>
            <span>PTSP: <?php echo esc_html($phone ?: 'Senin–Jumat'); ?></span>
            <a href="<?php echo esc_url($cfg['sipp_url'] ?? 'https://sipp.pa-contoh.go.id/'); ?>" target="_blank" rel="noopener noreferrer" data-pa-tip="Sistem Informasi Penelusuran Perkara">SIPP</a>
            <a href="<?php echo esc_url($cfg['ecourt_url'] ?? 'https://ecourt.mahkamahagung.go.id/'); ?>" target="_blank" rel="noopener noreferrer" data-pa-tip="Layanan Perkara Elektronik MA RI">e-Court</a>
            <a href="<?php echo esc_url($cfg['survey_url'] ?? 'https://survei.badilag.net/'); ?>" target="_blank" rel="noopener noreferrer" data-pa-tip="Survei Persepsi Kepuasan &amp; Anti Korupsi">Survei Pelayanan</a>
            <button type="button" id="pa-topbar-theme-btn" class="pa-topbar-theme-btn" aria-pressed="false" data-pa-tip="Ubah tampilan antara Mode Terang dan Mode Gelap">🌙 Mode Gelap</button>
        </div>
    </div>
</div>
    <?php
    if (!function_exists('wp_is_block_theme') || !wp_is_block_theme()) {
        return;
    }

    $menuItems = pa_sinova_get_primary_nav_menu_items();
    if (is_array($menuItems) && !empty($menuItems) && function_exists('_wp_menu_item_classes_by_context')) {
        _wp_menu_item_classes_by_context($menuItems);
    }
    $topItems = array();
    $children = array();
    if (is_array($menuItems)) {
        foreach ($menuItems as $it) {
            $pid = (int) $it->menu_item_parent;
            if ($pid === 0) {
                $topItems[] = $it;
            } else {
                $children[$pid][] = $it;
            }
        }
    }
    $logoUrl = trim((string) ($cfg['logo_url'] ?? ''));
    if ($logoUrl !== '') {
        $logoUrl = pa_sinova_optimize_local_image_url($logoUrl, 220, 86);
    }
    ?>
<header class="pa-shell-masthead" role="banner">
    <div class="pa-shell-inner">
        <a class="pa-shell-brand" href="<?php echo esc_url(home_url('/')); ?>">
            <?php if ($logoUrl !== '') : ?>
                <img class="pa-shell-logo-img" src="<?php echo esc_url($logoUrl); ?>" alt="Logo <?php echo esc_attr($satker); ?>" width="50" height="50" fetchpriority="high" decoding="async">
            <?php else : ?>
                <span class="pa-shell-emblem">PA</span>
            <?php endif; ?>
            <div>
                <p class="pa-shell-brand-title"><?php echo esc_html($satker); ?></p>
                <p class="pa-shell-brand-sub"><?php echo esc_html($tagline); ?></p>
            </div>
        </a>
        <button type="button" id="pa-cmdk-open" class="pa-unified-search-btn" aria-haspopup="dialog" aria-label="Cari layanan, dokumen, berita">
            <span class="pa-us-left">
                <svg class="pa-us-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>
                <span class="pa-us-placeholder">Cari layanan, dokumen, berita...</span>
            </span>
            <kbd class="pa-us-kbd" aria-hidden="true">Ctrl K</kbd>
        </button>
    </div>
</header>
<?php if (!empty($topItems)) : ?>
<nav class="pa-shell-navwrap" aria-label="Navigasi Utama Website">
    <div class="pa-shell-nav-row">
        <button type="button" class="pa-shell-menu-btn" id="pa-shell-menu-toggle" aria-expanded="false" aria-controls="pa-shell-menu-list">☰ Menu Navigasi</button>
        <ul class="pa-shell-menu" id="pa-shell-menu-list">
            <?php
            $siteHostTop = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
            foreach ($topItems as $top) :
                $kids = $children[(int) $top->ID] ?? array();
                $url  = !empty($kids) ? '#' : (string) $top->url;
                $topHost  = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
                $isExtTop = empty($kids) && (($topHost !== '' && $siteHostTop !== '' && $topHost !== $siteHostTop) || (!empty($top->target) && $top->target === '_blank'));
                $topLiCls = array();
                if (isset($top->classes) && is_array($top->classes)) {
                    foreach ($top->classes as $rawTopCls) {
                        $scTop = sanitize_html_class((string) $rawTopCls);
                        if ($scTop !== '') {
                            $topLiCls[] = $scTop;
                        }
                    }
                }
                if (!empty($kids) && !in_array('menu-item-has-children', $topLiCls, true)) {
                    $topLiCls[] = 'menu-item-has-children';
                }
                $topLiAttr = !empty($topLiCls) ? ' class="' . esc_attr(implode(' ', array_unique($topLiCls))) . '"' : '';
            ?>
                <li<?php echo $topLiAttr; ?>>
                    <a href="<?php echo esc_url($url); ?>"<?php echo $isExtTop ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html($top->title); ?><?php echo !empty($kids) ? ' ▾' : ''; ?></a>
                    <?php if (!empty($kids)) : ?>
                        <ul class="pa-shell-submenu">
                            <?php
                            $siteHostNav = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
                            $isExtLink   = static function (object $navItem) use ($siteHostNav): bool {
                                $u = (string) ($navItem->url ?? '');
                                $h = strtolower((string) wp_parse_url($u, PHP_URL_HOST));
                                return ($h !== '' && $siteHostNav !== '' && $h !== $siteHostNav) || (!empty($navItem->target) && $navItem->target === '_blank');
                            };
                            $navIcoAttrs = static function (object $navItem): string {
                                $out = '';
                                if (function_exists('pa_sinova_resolve_nav_submenu_icon')) {
                                    $info = pa_sinova_resolve_nav_submenu_icon($navItem);
                                    if ($info['ico'] !== '') {
                                        $out .= ' data-pa-ico="' . esc_attr($info['ico']) . '"' . ($info['url'] !== '' ? ' data-pa-ico-url="' . esc_attr($info['url']) . '"' : '');
                                    }
                                }
                                if (function_exists('pa_sinova_resolve_nav_submenu_desc')) {
                                    $descTxt = pa_sinova_resolve_nav_submenu_desc($navItem);
                                    if ($descTxt !== '') {
                                        $out .= ' data-pa-desc="' . esc_attr($descTxt) . '"';
                                    }
                                }
                                return $out;
                            };
                            foreach ($kids as $kid) :
                                $kidUrl    = (string) ($kid->url ?? '');
                                $isExtNd   = $isExtLink($kid);
                                $grandkids = $children[(int) $kid->ID] ?? array();
                            ?>
                                <li>
                                    <a href="<?php echo esc_url($kidUrl); ?>"<?php echo $isExtNd ? ' target="_blank" rel="noopener noreferrer"' : ''; ?><?php echo $navIcoAttrs($kid); ?>><?php echo esc_html($kid->title); ?></a>
                                    <?php if (!empty($grandkids)) : ?>
                                        <ul class="pa-shell-sub2">
                                            <?php foreach ($grandkids as $gk) :
                                                $gkUrl = (string) ($gk->url ?? '');
                                                $isExtGk = $isExtLink($gk);
                                                $ggrandkids = $children[(int) $gk->ID] ?? array();
                                            ?>
                                                <li>
                                                    <a href="<?php echo esc_url($gkUrl); ?>"<?php echo $isExtGk ? ' target="_blank" rel="noopener noreferrer"' : ''; ?><?php echo $navIcoAttrs($gk); ?>><?php echo esc_html($gk->title); ?></a>
                                                    <?php if (!empty($ggrandkids)) : ?>
                                                        <ul class="pa-shell-sub3">
                                                            <?php foreach ($ggrandkids as $ggk) :
                                                                $ggkUrl = (string) ($ggk->url ?? '');
                                                                $isExtGgk = $isExtLink($ggk);
                                                            ?>
                                                                <li><a href="<?php echo esc_url($ggkUrl); ?>"<?php echo $isExtGgk ? ' target="_blank" rel="noopener noreferrer"' : ''; ?><?php echo $navIcoAttrs($ggk); ?>><?php echo esc_html($ggk->title); ?></a></li>
                                                            <?php endforeach; ?>
                                                        </ul>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</nav>
<?php endif;
}, 5);

// 9. Footer 4 Kolom Resmi + Statistik Pengunjung + Drawer Aksesibilitas WCAG 2.2 & Pembaca Suara Web Speech
add_action('wp_footer', static function () {
    if (is_admin()) {
        return;
    }
    $cfg     = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $satker  = $cfg['satker_name'] ?? (get_bloginfo('name') ?: 'Pengadilan Agama');
    $logoUrl = trim((string) ($cfg['logo_url'] ?? ''));
    if ($logoUrl !== '') {
        $logoUrl = pa_sinova_optimize_local_image_url($logoUrl, 220, 86);
    }
    $tzInfo = function_exists('pa_sinova_timezone_info') ? pa_sinova_timezone_info() : array('zone' => 'WIB', 'offset' => 7);
    $vStats  = pa_starter_get_visitor_stats();
    if (!pa_sinova_is_adoption_mode()) :
    $footerLabels = pa_sinova_footer_labels($cfg);
    $siteHost = wp_parse_url(home_url('/'), PHP_URL_HOST);
    ?>
<footer class="pa-shell-footer" role="contentinfo">
    <div class="pa-footer-grid">
        <div class="pa-footer-col">
            <?php if ($logoUrl !== '') : ?>
                <div class="pa-footer-brand-head">
                    <img class="pa-footer-logo-img" src="<?php echo esc_url($logoUrl); ?>" alt="Logo <?php echo esc_attr($satker); ?>" width="44" height="44" loading="lazy" decoding="async">
                    <h4><?php echo esc_html($satker); ?></h4>
                </div>
            <?php else : ?>
                <h4><?php echo esc_html($satker); ?></h4>
            <?php endif; ?>
            <p><?php echo esc_html($cfg['address'] ?? 'Jl. Keadilan Raya No. 1'); ?></p>
            <p><strong><?php echo esc_html($footerLabels['phone']); ?></strong> <?php echo esc_html($cfg['phone'] ?? '-'); ?></p>
            <p><strong><?php echo esc_html($footerLabels['email']); ?></strong> <?php echo esc_html($cfg['email'] ?? '-'); ?></p>
            <?php if (!empty($cfg['hearing_hours'])) : ?>
                <p><strong><?php echo esc_html($footerLabels['hours']); ?></strong> <?php echo esc_html($cfg['hearing_hours']); ?></p>
            <?php endif; ?>
            <?php
            $socLinks = array(
                'instagram' => array('url' => trim((string) ($cfg['social_instagram'] ?? '')), 'label' => 'Instagram', 'svg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>'),
                'youtube'   => array('url' => trim((string) ($cfg['social_youtube'] ?? '')),   'label' => 'YouTube',   'svg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/><polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"/></svg>'),
                'facebook'  => array('url' => trim((string) ($cfg['social_facebook'] ?? '')),  'label' => 'Facebook',  'svg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>'),
                'tiktok'    => array('url' => trim((string) ($cfg['social_tiktok'] ?? '')),    'label' => 'TikTok',    'svg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"/></svg>'),
                'whatsapp'  => array('url' => trim((string) ($cfg['social_whatsapp'] ?? '')),  'label' => 'WhatsApp PTSP', 'svg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>'),
            );
            $mapsUrl = trim((string) ($cfg['maps_url'] ?? ''));
            $hasAnySoc = ($mapsUrl !== '');
            foreach ($socLinks as $sl) {
                if ($sl['url'] !== '') { $hasAnySoc = true; break; }
            }
            if ($hasAnySoc) : ?>
                <div class="pa-footer-socials" aria-label="Kanal Resmi &amp; Lokasi Kantor">
                    <?php foreach ($socLinks as $sl) : if ($sl['url'] === '') continue; ?>
                        <a class="pa-footer-soc-btn" href="<?php echo esc_url($sl['url']); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr($sl['label']); ?>" title="<?php echo esc_attr($sl['label']); ?>"><?php echo $sl['svg']; ?></a>
                    <?php endforeach; ?>
                    <?php if ($mapsUrl !== '') : ?>
                        <a class="pa-footer-soc-btn" href="<?php echo esc_url($mapsUrl); ?>" target="_blank" rel="noopener noreferrer">📍 <?php echo esc_html($footerLabels['maps'] ?: 'Peta Kantor'); ?> ↗</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php foreach (pa_sinova_footer_columns($cfg) as $key => $column) : ?>
            <div class="pa-footer-col">
                <?php if ($column['title'] !== '') : ?><h4><?php echo esc_html($column['title']); ?></h4><?php endif; ?>
                <?php if ($column['links']) : ?>
                    <ul>
                        <?php foreach ($column['links'] as [$name, $url]) :
                            $url = esc_url(str_starts_with($url, '/') && !str_starts_with($url, '//') ? home_url($url) : $url, array('http', 'https'));
                            if ($url === '') {
                                continue;
                            }
                        ?>
                            <li><a href="<?php echo $url; ?>" <?php if (wp_parse_url($url, PHP_URL_HOST) !== $siteHost) : ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>><?php echo esc_html($name); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if ($key === 'ecosystem') : ?>
                    <div class="pa-footer-vis-box">
                        <?php foreach (array('today', 'month', 'total') as $stat) : ?>
                            <div class="pa-footer-vis-row"><span><?php echo esc_html($footerLabels[$stat]); ?></span><strong id="pa-vis-<?php echo esc_attr($stat); ?>"><?php echo esc_html(number_format($vStats[$stat], 0, ',', '.')); ?></strong></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php
    $starterVer    = defined('PA_SINOVA_STARTER_VERSION') ? (string) PA_SINOVA_STARTER_VERSION : '3.1';
    $starterVerLbl = function_exists('pa_sinova_format_version_label') ? pa_sinova_format_version_label($starterVer) : ('v' . $starterVer);
    $starterRepo   = defined('PA_SINOVA_GITHUB_REPO') ? ('https://github.com/' . ltrim((string) PA_SINOVA_GITHUB_REPO, '/')) : 'https://github.com/kang-devlp/pa-wordpress-sinova-starter';
    $creditMainRaw = trim((string) ($cfg['footer_credit_text'] ?? ''));
    if ($creditMainRaw === '' || strcasecmp($creditMainRaw, 'Pengadilan Agama Devlpr Community') === 0) {
        $creditMain = $satker !== '' ? $satker : 'Pengadilan Agama';
    } else {
        $creditMain = $creditMainRaw;
    }
    $creditSuffix  = trim((string) ($cfg['footer_credit_suffix'] ?? 'Portal Keterbukaan Informasi Publik'));
    $creditHover   = trim((string) ($cfg['footer_hover_text'] ?? 'Developed with ♥ by PA Devlpr Community')) ?: 'Developed with ♥ by PA Devlpr Community';
    $hoverSubRaw   = trim((string) ($cfg['footer_hover_subtext'] ?? ''));
    $hoverSub      = $hoverSubRaw !== '' ? $hoverSubRaw : ('Laman Resmi ' . $satker);
    $creditUrl     = esc_url_raw(trim((string) ($cfg['footer_credit_url'] ?? '')), array('http', 'https'));
    if ($creditUrl === '') {
        $creditUrl = $starterRepo;
    }
    $heartSvg = '<svg class="pa-heart-ico" width="14" height="14" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>';
    $hoverParts = preg_split('/(♥|\{love\})/', $creditHover, -1, PREG_SPLIT_DELIM_CAPTURE);
    $hoverRendered = '';
    if (is_array($hoverParts)) {
        foreach ($hoverParts as $hp) {
            $hoverRendered .= ($hp === '♥' || $hp === '{love}') ? $heartSvg : esc_html($hp);
        }
    } else {
        $hoverRendered = esc_html($creditHover);
    }
    ?>
    <div class="pa-shell-footer-bottom">
        <div class="pa-footer-credit-line">
            <span>&copy; <?php echo esc_html((string) wp_date('Y')); ?> <?php echo esc_html($creditMain); ?><?php echo $creditSuffix !== '' ? ' &middot; ' . esc_html($creditSuffix) : ''; ?></span>
            <div class="pa-footer-ver-wrap">
                <a class="pa-footer-ver-trigger" href="<?php echo esc_url($creditUrl); ?>" target="_blank" rel="noopener noreferrer" aria-describedby="pa-footer-ver-card">v<?php echo esc_html($starterVer); ?></a>
                <div class="pa-footer-credit-popover" id="pa-footer-ver-card" role="tooltip">
                    <div class="pa-footer-credit-card">
                        <div class="pa-footer-credit-main"><?php echo $hoverRendered; ?></div>
                        <div class="pa-footer-credit-meta">
                            <span class="pa-footer-pop-ver"><?php echo esc_html($starterVerLbl); ?></span>
                            <span><?php echo esc_html($hoverSub); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <span class="pa-shell-render-pill">Rendering : <?php echo esc_html(timer_stop(0, 3)); ?> detik.</span>
    </div>
</footer>
    <?php endif; ?>
<?php
    $acoUrlRaw  = trim((string) ($cfg['aco_url'] ?? 'https://cctv.badilag.net/'));
    $acoFloatOn = (string) ($cfg['aco_float_enabled'] ?? '1') !== '0';
    if (!pa_sinova_is_adoption_mode() && $acoUrlRaw !== '' && $acoFloatOn) :
        $acoImgUrl     = trim((string) ($cfg['aco_logo_url'] ?? ''));
        $acoFallback   = wp_make_link_relative(add_query_arg('pa_aco_asset', '1', home_url('/')));
        $acoPos        = (string) ($cfg['aco_float_position'] ?? 'bottom_right');
        if (!in_array($acoPos, array('bottom_right', 'middle_right', 'bottom_left', 'middle_left', 'top_right'), true)) {
            $acoPos = 'bottom_right';
        }
        $acoSize       = (string) ($cfg['aco_float_size'] ?? 'md');
        if (!in_array($acoSize, array('sm', 'md', 'lg'), true)) {
            $acoSize = 'md';
        }
        $acoDrag       = (string) ($cfg['aco_float_draggable'] ?? '1') !== '0';
        $acoIsGif      = ($acoImgUrl === '' || (bool) preg_match('/\.gif(?:$|\?)/i', $acoImgUrl));
        if ($acoImgUrl === '') {
            if (defined('PA_SINOVA_ASSETS_DIR') && defined('PA_SINOVA_ASSETS_URL') && file_exists(PA_SINOVA_ASSETS_DIR . '/cctv-aco.gif')) {
                $acoImgUrl = rtrim((string) PA_SINOVA_ASSETS_URL, '/') . '/cctv-aco.gif';
            } elseif (file_exists(__DIR__ . '/assets/cctv-aco.gif')) {
                if (defined('WPMU_PLUGIN_DIR') && defined('WPMU_PLUGIN_URL') && realpath(__DIR__) === realpath(WPMU_PLUGIN_DIR)) {
                    $acoImgUrl = rtrim((string) WPMU_PLUGIN_URL, '/') . '/assets/cctv-aco.gif';
                } elseif (defined('WP_PLUGIN_DIR') && defined('WP_PLUGIN_URL') && strpos((string) wp_normalize_path(__DIR__), (string) wp_normalize_path(WP_PLUGIN_DIR)) === 0) {
                    $relDir    = ltrim(substr((string) wp_normalize_path(__DIR__), strlen((string) wp_normalize_path(WP_PLUGIN_DIR))), '/');
                    $acoImgUrl = rtrim((string) WP_PLUGIN_URL, '/') . '/' . $relDir . '/assets/cctv-aco.gif';
                } else {
                    $acoImgUrl = content_url('/mu-plugins/assets/cctv-aco.gif');
                }
            } elseif (defined('WPMU_PLUGIN_DIR') && defined('WPMU_PLUGIN_URL') && file_exists(WPMU_PLUGIN_DIR . '/assets/cctv-aco.gif')) {
                $acoImgUrl = rtrim((string) WPMU_PLUGIN_URL, '/') . '/assets/cctv-aco.gif';
            } elseif (defined('WP_PLUGIN_DIR') && defined('WP_PLUGIN_URL') && file_exists(WP_PLUGIN_DIR . '/pa-sinova-starter/wordpress-mu-plugins/assets/cctv-aco.gif')) {
                $acoImgUrl = rtrim((string) WP_PLUGIN_URL, '/') . '/pa-sinova-starter/wordpress-mu-plugins/assets/cctv-aco.gif';
            } else {
                $acoImgUrl = $acoFallback;
            }
            $homeHost = strtolower((string) parse_url(home_url('/'), PHP_URL_HOST));
            $imgHost  = strtolower((string) parse_url($acoImgUrl, PHP_URL_HOST));
            if ($imgHost === '' || ($homeHost !== '' && $imgHost === $homeHost)) {
                $acoImgUrl = wp_make_link_relative($acoImgUrl);
            }
        }
        $acoClasses = 'pa-aco-float pa-aco-pos-' . $acoPos . ' pa-aco-sz-' . $acoSize . ($acoIsGif ? ' pa-aco-is-gif' : '') . ($acoDrag ? ' is-draggable' : '');
        $acoTip     = $acoDrag ? 'Access CCTV Online (ACO) · Klik untuk buka atau seret untuk pindah posisi' : 'Access CCTV Online (ACO) · Klik untuk memantau';
?>
<a id="pa-aco-float" class="<?php echo esc_attr($acoClasses); ?>" data-aco-draggable="<?php echo $acoDrag ? '1' : '0'; ?>" href="<?php echo esc_url($acoUrlRaw); ?>" target="_blank" rel="noopener noreferrer" aria-label="Buka Access CCTV Online (ACO) Ditjen Badilag" data-pa-tip="<?php echo esc_attr($acoTip); ?>">
    <img class="pa-aco-float-img" src="<?php echo esc_url($acoImgUrl); ?>" data-aco-fallback="<?php echo esc_attr($acoFallback); ?>" alt="ACO Access CCTV Online" width="56" height="50" loading="lazy" decoding="async">
    <span class="pa-aco-float-static" aria-hidden="true">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M23 7l-7 5 7 5V7z"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
        <span>ACO</span>
    </span>
</a>
<?php endif; ?>
<button type="button" id="pa-btn-top" aria-label="Kembali ke atas" data-pa-tip="Kembali ke bagian atas halaman">↑</button>
<?php
$paOtherA11yActive = pa_sinova_is_adoption_mode() && (
    defined('ONETAP_VERSION')
    || class_exists('OneTap_Accessibility')
    || defined('POJO_A11Y_VERSION')
    || class_exists('WP_Accessibility')
    || (function_exists('is_plugin_active') && (
        is_plugin_active('accessibility-onetap/accessibility-onetap.php')
        || is_plugin_active('pojo-accessibility/pojo-accessibility.php')
    ))
);
if (!$paOtherA11yActive) :
?>
<div id="pa-a11y-dock" role="region" aria-label="Sarana Aksesibilitas Website">
    <button type="button" id="pa-a11y-toggle" aria-expanded="false" aria-controls="pa-a11y-panel" data-pa-tip="Buka panel pengaturan aksesibilitas WCAG 2.2">♿ Aksesibilitas</button>
    <div id="pa-a11y-panel" hidden>
        <div class="pa-a11y-panel-head">
            <span>Aksesibilitas WCAG 2.2</span>
            <button type="button" id="pa-a11y-close-btn" aria-label="Tutup panel aksesibilitas">✕</button>
        </div>
        <div class="pa-a11y-grid">
            <button type="button" id="pa-btn-dark" aria-pressed="false">🌙 Mode Gelap</button>
            <button type="button" id="pa-btn-contrast" aria-pressed="false">◐ Kontras Tinggi</button>
            <button type="button" id="pa-btn-font-up">A+ Perbesar</button>
            <button type="button" id="pa-btn-font-down">A- Perkecil</button>
            <button type="button" id="pa-btn-readable" aria-pressed="false">📖 Spasi Disleksia</button>
            <button type="button" id="pa-btn-links" aria-pressed="false">🔗 Garis Tautan</button>
            <button type="button" id="pa-btn-grayscale" aria-pressed="false">◑ Monokrom</button>
            <button type="button" id="pa-btn-nomotion" aria-pressed="false">⏸ Stop Animasi</button>
            <button type="button" id="pa-btn-speak" aria-pressed="false">🔊 Bacakan</button>
            <button type="button" id="pa-btn-speak-pick" aria-pressed="false">👆 Klik-Baca</button>
            <button type="button" id="pa-btn-font-reset">↺ Reset</button>
        </div>
    </div>
</div>
<?php endif; ?>
<div id="pa-tts-bar" role="region" aria-label="Pemutar Pembaca Suara" hidden>
    <button type="button" id="pa-tts-prev" aria-label="Paragraf sebelumnya">⏮</button>
    <button type="button" id="pa-tts-play" aria-label="Putar / Jeda">⏸ Jeda</button>
    <button type="button" id="pa-tts-next" aria-label="Paragraf berikutnya">⏭</button>
    <select id="pa-tts-rate" aria-label="Kecepatan suara">
        <option value="0.85">0.85×</option>
        <option value="1" selected>1.0×</option>
        <option value="1.15">1.15×</option>
        <option value="1.3">1.3×</option>
        <option value="1.45">1.45×</option>
    </select>
    <span id="pa-tts-status" aria-live="polite">Siap membacakan</span>
    <button type="button" id="pa-tts-stop" aria-label="Tutup pembaca suara">✕</button>
</div>
<dialog id="pa-kd-lightbox-dlg" aria-label="Pratinjau Gambar Galeri">
    <div class="pa-kd-lb-body">
        <button type="button" id="pa-kd-lb-close" aria-label="Tutup gambar">✕</button>
        <img id="pa-kd-lb-img" src="" alt="">
        <p id="pa-kd-lb-cap" style="margin:0;font-size:13px;color:#e2e8f0;text-align:center;"></p>
    </div>
</dialog>
<?php
if (function_exists('pa_portal_emit_relaas_modal_markup')) {
    pa_portal_emit_relaas_modal_markup();
} elseif (empty($GLOBALS['pa_relaas_modal_emitted'])) {
    $GLOBALS['pa_relaas_modal_emitted'] = true;
    $rmSvcLbl = function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label() : 'Panggilan Ghaib';
    $rmArchU  = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('panggilan-ghaib') : home_url('/panggilan-ghaib/');
?>
<dialog id="pa-relaas-modal" class="pa-relaas-dlg" aria-labelledby="pa-relaas-dlg-title">
    <div class="pa-relaas-head">
        <div class="pa-relaas-head-text">
            <span class="pa-relaas-kicker" id="pa-relaas-dlg-kicker"><?php echo esc_html($rmSvcLbl . ' · Pasal 27 PP 9/1975'); ?></span>
            <strong class="pa-relaas-title" id="pa-relaas-dlg-title"><?php echo esc_html('Pratinjau Relaas ' . $rmSvcLbl); ?></strong>
        </div>
        <button type="button" id="pa-relaas-dlg-close" class="pa-relaas-close" aria-label="Tutup pratinjau relaas">✕</button>
    </div>
    <div class="pa-relaas-meta-grid" id="pa-relaas-meta-grid">
        <div class="pa-relaas-meta-item"><span>Nomor Perkara</span><strong id="pa-relaas-m-nomor">-</strong></div>
        <div class="pa-relaas-meta-item"><span>Jenis Relaas</span><strong id="pa-relaas-m-jenis">-</strong></div>
        <div class="pa-relaas-meta-item"><span>Status &amp; Pihak</span><strong id="pa-relaas-m-pihak">-</strong></div>
        <div class="pa-relaas-meta-item"><span>Tanggal &amp; Status Hukum</span><strong id="pa-relaas-m-tanggal">-</strong></div>
    </div>
    <div class="pa-relaas-drive-note" id="pa-relaas-drive-note" hidden>
        <span id="pa-relaas-drive-note-txt">Jika pratinjau Google Drive tidak tampil atau meminta akses, gunakan tombol Buka / Unduh di bawah.</span>
        <span id="pa-relaas-admin-hint" class="pa-relaas-admin-hint" hidden>Tips Admin: Setel izin berbagi Drive ke "Siapa saja yang memiliki link dapat melihat" atau unggah PDF/gambar langsung ke Media WP.</span>
    </div>
    <div class="pa-relaas-stage" id="pa-relaas-stage">
        <div class="pa-relaas-loader" id="pa-relaas-loader" hidden>
            <span class="pa-relaas-spinner" aria-hidden="true"></span>
            <span>Memuat pratinjau dokumen...</span>
        </div>
        <iframe id="pa-relaas-frame" src="about:blank" title="Pratinjau Dokumen Relaas" allow="fullscreen" referrerpolicy="strict-origin-when-cross-origin" hidden></iframe>
        <div class="pa-relaas-img-wrap" id="pa-relaas-img-wrap" hidden><img id="pa-relaas-img" alt="Pratinjau Relaas"></div>
        <div class="pa-relaas-fallback-card" id="pa-relaas-fallback" hidden>
            <div class="pa-relaas-fb-icon" aria-hidden="true">📄</div>
            <strong id="pa-relaas-fb-title">Dokumen Relaas Siap Dibuka</strong>
            <p id="pa-relaas-fb-desc">Klik tombol di bawah untuk membuka atau mengunduh berkas resmi relaas.</p>
            <div class="pa-relaas-fb-actions">
                <button type="button" id="pa-relaas-fb-inline-btn" class="pa-relaas-inline-btn" hidden>Tampilkan di Dalam Pop-Up</button>
                <a id="pa-relaas-fb-open" class="pa-relaas-ext-btn" data-pa-no-pdfcard="1" href="about:blank" target="_blank" rel="noopener noreferrer">Buka / Baca Dokumen ↗</a>
            </div>
        </div>
    </div>
    <div class="pa-relaas-foot">
        <a id="pa-relaas-archive-link" class="pa-relaas-archive-btn" href="<?php echo esc_url($rmArchU); ?>">Semua Daftar <?php echo esc_html($rmSvcLbl); ?> →</a>
        <div class="pa-relaas-foot-actions">
            <a id="pa-relaas-dlg-ext" class="pa-relaas-ext-btn" data-pa-no-pdfcard="1" href="about:blank" target="_blank" rel="noopener noreferrer">Buka / Unduh Relaas ↗</a>
            <button type="button" id="pa-relaas-dlg-close-foot" class="pa-relaas-foot-close">Tutup</button>
        </div>
    </div>
</dialog>
<?php } ?>
<dialog id="pa-cmdk-dialog" aria-labelledby="pa-cmdk-label">
    <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" id="pa-cmdk-form" class="pa-cmdk-head">
        <svg class="pa-cmdk-head-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>
        <span id="pa-cmdk-label" class="screen-reader-text">Pencarian Terpadu Website</span>
        <input type="search" name="s" id="pa-cmdk-input" aria-label="Cari layanan, menu, dokumen, atau berita" placeholder="Cari layanan, menu, dokumen (LRA/DIPA), atau berita..." autocomplete="off">
        <button type="submit" class="pa-cmdk-submit">Cari</button>
        <button type="button" id="pa-cmdk-close" aria-label="Tutup pencarian">ESC</button>
    </form>
    <div class="pa-cmdk-results" id="pa-cmdk-results" role="region" aria-live="polite">
        <div class="pa-cmdk-empty">Ketik minimal 2 karakter atau jelajahi pintasan: DIPA, LRA, Jadwal Sidang, e-Court, Disabilitas.</div>
    </div>
    <div class="pa-cmdk-foot">
        <span>Pencarian terpadu: Menu · 23 Arsip Dokumen · Layanan · Berita</span>
        <span>Tekan <kbd>Enter</kbd> untuk pencarian penuh</span>
    </div>
</dialog>
<?php
$popupEnabled = (string) ($cfg['popup_enabled'] ?? '0') === '1';
$popupScope   = (string) ($cfg['popup_scope'] ?? 'home');
$showPopupNow = $popupEnabled && !pa_sinova_is_adoption_mode() && (is_front_page() || $popupScope === 'all');
if ($showPopupNow) :
    $popTitle = trim((string) ($cfg['popup_title'] ?? 'Pengumuman Resmi'));
    $popBody  = trim((string) ($cfg['popup_body'] ?? ''));
    $popImg   = esc_url_raw((string) ($cfg['popup_image_url'] ?? ''), array('http', 'https'));
    $popCtaL  = trim((string) ($cfg['popup_cta_label'] ?? 'Selengkapnya'));
    $popCtaU  = esc_url_raw((string) ($cfg['popup_cta_url'] ?? ''), array('http', 'https'));
    $popFreq  = (string) ($cfg['popup_frequency'] ?? 'daily');
?>
<dialog id="pa-promo-popup" data-popup-freq="<?php echo esc_attr($popFreq); ?>" aria-labelledby="pa-promo-title">
    <div class="pa-promo-head">
        <h3 id="pa-promo-title"><?php echo esc_html($popTitle ?: 'Pengumuman Resmi'); ?></h3>
        <button type="button" id="pa-promo-close" aria-label="Tutup pengumuman">✕</button>
    </div>
    <div class="pa-promo-body">
        <?php if ($popImg !== '') : ?>
            <img src="<?php echo esc_url($popImg); ?>" alt="<?php echo esc_attr($popTitle); ?>" loading="lazy" decoding="async">
        <?php endif; ?>
        <?php if ($popBody !== '') : ?>
            <p><?php echo nl2br(esc_html($popBody)); ?></p>
        <?php endif; ?>
        <div class="pa-promo-foot">
            <?php if ($popCtaU !== '' && $popCtaL !== '') : ?>
                <a class="pa-promo-cta" href="<?php echo esc_url($popCtaU); ?>"><?php echo esc_html($popCtaL); ?> →</a>
            <?php endif; ?>
        </div>
    </div>
</dialog>
<?php endif;
$rvKeyOpt = function_exists('pa_sinova_extract_responsivevoice_key')
    ? pa_sinova_extract_responsivevoice_key((string) ($cfg['responsivevoice_api_key'] ?? ''))
    : trim((string) ($cfg['responsivevoice_api_key'] ?? ''));
if ($rvKeyOpt !== '') :
    $rvSrc = 'https://code.responsivevoice.org/responsivevoice.js?key=' . rawurlencode($rvKeyOpt);
?>
<script src="<?php echo esc_url($rvSrc); ?>" defer></script>
<?php endif; ?>
<?php if (!function_exists('wp_print_speculation_rules') && !pa_sinova_is_adoption_mode() && !is_user_logged_in()) :
    $paSpecAnd = array(
        array('href_matches' => '/*'),
        array('not' => array('href_matches' => '/wp-admin/*')),
        array('not' => array('href_matches' => '/wp-login.php*')),
        array('not' => array('href_matches' => '/wp-json/*')),
        array('not' => array('selector_matches' => '[download], [target="_blank"]')),
    );
    $paSpecSlug = function_exists('pa_sinova_custom_login_slug') ? pa_sinova_custom_login_slug() : '';
    if ($paSpecSlug !== '') {
        $paSpecAnd[] = array('not' => array('href_matches' => '/' . $paSpecSlug . '*'));
    }
?>
<script type="speculationrules">
<?php echo wp_json_encode(array(
    'prefetch' => array(
        array(
            'where' => array('and' => $paSpecAnd),
            'eagerness' => 'conservative',
        ),
    ),
), JSON_UNESCAPED_SLASHES); ?>
</script>
<?php endif; ?>
<?php
    $ptspCfg = function_exists('pa_sinova_ptsp_schedule') ? pa_sinova_ptsp_schedule($cfg) : array();
    $mtCfg   = is_array($ptspCfg['mon_thu'] ?? null) ? $ptspCfg['mon_thu'] : array();
    $frCfg   = is_array($ptspCfg['fri'] ?? null) ? $ptspCfg['fri'] : array();
    $paJsCfg = array(
        'tzOffset'  => (int) ($tzInfo['offset'] ?? 7),
        'tzLabel'   => (string) ($tzInfo['zone'] ?? 'WIB'),
        'ptsp'      => array(
            'mOpen'   => (int) ($mtCfg['open_min'] ?? 480),
            'mClose'  => (int) ($mtCfg['close_min'] ?? 990),
            'mBrkOn'  => array_key_exists('break_on', $mtCfg) ? !empty($mtCfg['break_on']) : true,
            'mBrkS'   => (int) ($mtCfg['break_start_min'] ?? 720),
            'mBrkE'   => (int) ($mtCfg['break_end_min'] ?? 780),
            'fOpen'   => (int) ($frCfg['open_min'] ?? 480),
            'fClose'  => (int) ($frCfg['close_min'] ?? 1020),
            'fBrkOn'  => array_key_exists('break_on', $frCfg) ? !empty($frCfg['break_on']) : true,
            'fBrkS'   => (int) ($frCfg['break_start_min'] ?? 690),
            'fBrkE'   => (int) ($frCfg['break_end_min'] ?? 810),
            'fBrkLbl' => (string) ($frCfg['break_label'] ?? 'Istirahat / Shalat Jumat'),
        ),
        'visitUrl'     => (string) rest_url('pa-portal/v1/visit'),
        'feedsUrl'     => (string) rest_url('pa-portal/v1/official-feeds'),
        'dirputUrl'    => (string) rest_url('pa-portal/v1/dirput'),
        'quickUrl'     => (string) rest_url('pa-portal/v1/quick-search'),
        'caseUrl'      => (string) rest_url('pa-portal/v1/case-lookup'),
        'cspMode'      => function_exists('pa_starter_effective_csp_mode') ? pa_starter_effective_csp_mode() : 'off',
        'frameOrigins' => function_exists('pa_sinova_iframe_origins') ? array_values(pa_sinova_iframe_origins()) : array(),
    );
?>
<script id="pa-a11y-cfg" type="application/json"><?php echo wp_json_encode($paJsCfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
<?php ob_start(); ?>
(function(){
    function safeInit(fn){ try{ fn(); }catch(e){} }
    var paCfg = {};
    try {
        var paCfgEl = document.getElementById('pa-a11y-cfg');
        if(paCfgEl) paCfg = JSON.parse(paCfgEl.textContent || '{}') || {};
    } catch(e){}
    var root = document.documentElement;
    var a11yToggle = document.getElementById('pa-a11y-toggle');
    var a11yPanel = document.getElementById('pa-a11y-panel');
    var a11yClose = document.getElementById('pa-a11y-close-btn');
    var btnDark = document.getElementById('pa-btn-dark');
    var btnTopTheme = document.getElementById('pa-topbar-theme-btn');
    var btnContrast = document.getElementById('pa-btn-contrast');
    var btnUp = document.getElementById('pa-btn-font-up');
    var btnDown = document.getElementById('pa-btn-font-down');
    var btnReadable = document.getElementById('pa-btn-readable');
    var btnLinks = document.getElementById('pa-btn-links');
    var btnGray = document.getElementById('pa-btn-grayscale');
    var btnNoMotion = document.getElementById('pa-btn-nomotion');
    var btnSpeak = document.getElementById('pa-btn-speak');
    var btnReset = document.getElementById('pa-btn-font-reset');
    var btnTop = document.getElementById('pa-btn-top');
    var scrollBar = document.getElementById('pa-scroll-progress');
    var heroEl = document.querySelector('.pa-hero-banner');
    var ptspPill = document.getElementById('pa-ptsp-live-pill');
    var menuToggle = document.getElementById('pa-shell-menu-toggle');
    var menuList = document.getElementById('pa-shell-menu-list');
    var clockEl = document.getElementById('pa-live-clock');

    function setA11yOpen(open){
        if(!a11yPanel || !a11yToggle) return;
        a11yToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if(open) a11yPanel.removeAttribute('hidden');
        else a11yPanel.setAttribute('hidden', 'hidden');
    }
    if(a11yToggle && a11yPanel){
        a11yToggle.addEventListener('click', function(){
            setA11yOpen(a11yPanel.hasAttribute('hidden'));
        });
    }
    if(a11yClose){
        a11yClose.addEventListener('click', function(){
            setA11yOpen(false);
            if(a11yToggle) a11yToggle.focus();
        });
    }

    if(clockEl){
        var hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
        var bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        var pad = function(n){ return n < 10 ? '0' + n : '' + n; };
        var lastPtspKey = null;
        var tzOffset = (typeof paCfg.tzOffset === 'number') ? paCfg.tzOffset : 7;
        var tzLabel = paCfg.tzLabel || 'WIB';
        var ptspCfg = (paCfg.ptsp && typeof paCfg.ptsp === 'object') ? paCfg.ptsp : {};
        var mOpen = (typeof ptspCfg.mOpen === 'number') ? ptspCfg.mOpen : 480;
        var mClose = (typeof ptspCfg.mClose === 'number') ? ptspCfg.mClose : 990;
        var mBrkOn = (typeof ptspCfg.mBrkOn === 'boolean') ? ptspCfg.mBrkOn : true;
        var mBrkS = (typeof ptspCfg.mBrkS === 'number') ? ptspCfg.mBrkS : 720;
        var mBrkE = (typeof ptspCfg.mBrkE === 'number') ? ptspCfg.mBrkE : 780;
        var fOpen = (typeof ptspCfg.fOpen === 'number') ? ptspCfg.fOpen : 480;
        var fClose = (typeof ptspCfg.fClose === 'number') ? ptspCfg.fClose : 1020;
        var fBrkOn = (typeof ptspCfg.fBrkOn === 'boolean') ? ptspCfg.fBrkOn : true;
        var fBrkS = (typeof ptspCfg.fBrkS === 'number') ? ptspCfg.fBrkS : 690;
        var fBrkE = (typeof ptspCfg.fBrkE === 'number') ? ptspCfg.fBrkE : 810;
        var fBrkRaw = (typeof ptspCfg.fBrkLbl === 'string' && ptspCfg.fBrkLbl.trim()) ? ptspCfg.fBrkLbl.trim() : 'Istirahat / Shalat Jumat';
        var fBrkShort = /jumat/i.test(fBrkRaw) ? 'Shalat Jumat' : fBrkRaw.slice(0, 24);
        var tickClock = function(){
            if(document.hidden) return;
            var d = new Date(Date.now() + tzOffset * 3600000);
            clockEl.textContent = hari[d.getUTCDay()] + ', ' + d.getUTCDate() + ' ' + bulan[d.getUTCMonth()] + ' ' + d.getUTCFullYear() + ' · ' + pad(d.getUTCHours()) + ':' + pad(d.getUTCMinutes()) + ':' + pad(d.getUTCSeconds()) + ' ' + tzLabel;
            if(ptspPill){
                var dow = d.getUTCDay(), mins = d.getUTCHours() * 60 + d.getUTCMinutes();
                var state = 'closed', lbl = '● PTSP Tutup';
                if(dow >= 1 && dow <= 4){
                    if(mins >= mOpen && mins < mClose){
                        if(mBrkOn && mins >= mBrkS && mins < mBrkE){
                            state = 'break';
                            lbl = '● Istirahat PTSP';
                        } else {
                            state = 'open';
                            lbl = '● PTSP Buka';
                        }
                    }
                } else if(dow === 5){
                    if(mins >= fOpen && mins < fClose){
                        if(fBrkOn && mins >= fBrkS && mins < fBrkE){
                            state = 'break';
                            lbl = '● ' + fBrkShort;
                        } else {
                            state = 'open';
                            lbl = '● PTSP Buka';
                        }
                    }
                }
                var key = state + '|' + lbl;
                if(key !== lastPtspKey){
                    lastPtspKey = key;
                    ptspPill.classList.toggle('is-open', state === 'open');
                    ptspPill.classList.toggle('is-break', state === 'break');
                    ptspPill.classList.toggle('is-closed', state === 'closed');
                    ptspPill.textContent = lbl;
                }
            }
        };
        tickClock();
        setInterval(tickClock, 1000);
        document.addEventListener('visibilitychange', function(){ if(!document.hidden) tickClock(); });
    }

    var menuTips = {
        'beranda': 'Halaman utama portal keterbukaan informasi'
    };
    if(!document.body.classList.contains('pa-nav-style-inline_bar')){
        document.querySelectorAll('#ast-hf-menu-1 > .menu-item > .menu-link, .ast-builder-menu-1 .main-header-menu > .menu-item > .menu-link, .pa-shell-menu > li > a').forEach(function(a){
            var parentLi = a.parentElement;
            if(parentLi && parentLi.querySelector(':scope > ul.sub-menu, :scope > ul.pa-shell-submenu')) return;
            if(!a.hasAttribute('data-pa-tip')){
                var key = (a.textContent || '').replace(/[▾\s]+/g, ' ').trim().toLowerCase();
                if(menuTips[key]) a.setAttribute('data-pa-tip', menuTips[key]);
            }
        });
    }

    safeInit(function initMaCenteredNavbar(){
        if(!document.body.classList.contains('pa-nav-style-ma_centered')) return;
        var navLists = document.querySelectorAll('#ast-desktop-header #ast-hf-menu-1, .pa-shell-menu');
        if(!navLists.length) return;
        function pickCrispLogoSrc(img){
            if(!img) return '';
            var srcset = img.getAttribute('srcset') || '';
            if(srcset){
                var candidates = [];
                srcset.split(',').forEach(function(part){
                    var tok = part.trim().split(/\s+/);
                    if(tok.length >= 2 && /w$/i.test(tok[1])){
                        var w = parseInt(tok[1], 10) || 0;
                        if(w > 0 && tok[0]) candidates.push({ url: tok[0], w: w });
                    }
                });
                if(candidates.length){
                    candidates.sort(function(a, b){ return a.w - b.w; });
                    for(var i = 0; i < candidates.length; i++){
                        if(candidates[i].w >= 120 && candidates[i].w <= 640) return candidates[i].url;
                    }
                    return candidates[candidates.length - 1].url;
                }
            }
            return img.currentSrc || img.getAttribute('src') || '';
        }
        var logoImg = document.querySelector('#ast-desktop-header .pa-header-custom-logo, .pa-shell-logo-img, .custom-logo');
        var logoSrc = pickCrispLogoSrc(logoImg);
        var brandHref = (document.querySelector('.pa-shell-brand, .pa-header-custom-logo-link, .custom-logo-link') || {}).href || '/';
        var brandLabel = ((document.querySelector('.pa-shell-brand-title, .site-title') || {}).textContent || '').trim() || 'Portal Resmi';

        function normPath(rawUrl){
            try {
                var u = new URL(rawUrl, window.location.origin);
                return (u.pathname || '/').replace(/\/+$/, '') || '/';
            } catch(e){
                return '';
            }
        }
        function cleanMenuText(aEl){
            if(!aEl) return '';
            var cl = aEl.cloneNode(true);
            cl.querySelectorAll('.ast-icon,.dropdown-menu-toggle,svg,i._mi,.dashicons,[aria-hidden="true"]').forEach(function(rm){ rm.remove(); });
            return (cl.textContent || '').replace(/[▾\s]+/g, ' ').trim().toLowerCase();
        }
        function balanceMaCenteredWings(ul, brandLi){
            if(!ul || !brandLi) return;
            ul.style.paddingLeft = '0px';
            ul.style.paddingRight = '0px';
            if(window.getComputedStyle(brandLi).display === 'none') return;
            function measure(){
                var vis = Array.prototype.slice.call(ul.children).filter(function(el){
                    return el.tagName === 'LI' && window.getComputedStyle(el).display !== 'none';
                });
                var bIdx = vis.indexOf(brandLi);
                if(bIdx <= 0 || bIdx >= vis.length - 1) return null;
                var firstLeft = vis[0];
                var lastRight = vis[vis.length - 1];
                var bRect = brandLi.getBoundingClientRect();
                var lSpan = Math.max(0, bRect.left - firstLeft.getBoundingClientRect().left);
                var rSpan = Math.max(0, lastRight.getBoundingClientRect().right - bRect.right);
                var totalUsed = lSpan + bRect.width + rSpan;
                var availW = ul.clientWidth || 0;
                return { lSpan: lSpan, rSpan: rSpan, totalUsed: totalUsed, availW: availW };
            }
            var m = measure();
            if(!m) return;
            if(m.availW > 0 && m.totalUsed > m.availW - 4 && !ul.classList.contains('pa-nav-dense')){
                ul.classList.add('pa-nav-dense');
                m = measure();
                if(!m) return;
            }
            var freeSlack = Math.max(0, m.availW - m.totalUsed - 4);
            var diff = m.lSpan - m.rSpan;
            if(diff > 1 && freeSlack > 1){
                ul.style.paddingRight = Math.round(Math.min(diff, freeSlack)) + 'px';
            } else if(diff < -1 && freeSlack > 1){
                ul.style.paddingLeft = Math.round(Math.min(-diff, freeSlack)) + 'px';
            }
        }

        var brandPath = normPath(brandHref);
        var balancedPairs = [];

        navLists.forEach(function(ul){
            var secHost = ul.closest ? ul.closest('.site-header-section') : null;
            if(secHost) secHost.classList.add('pa-nav-menu-section');
            if(ul.querySelector(':scope > li.pa-nav-center-brand')) return;
            var allItems = Array.prototype.slice.call(ul.children).filter(function(el){
                return el.tagName === 'LI' && !el.classList.contains('pa-nav-center-brand') && !el.classList.contains('pa-nav-search-li');
            });
            if(allItems.length < 2) return;

            var homeLi = null;
            for(var hi = 0; hi < allItems.length; hi++){
                var cand = allItems[hi];
                if(cand.querySelector(':scope > ul.sub-menu, :scope > ul.pa-shell-submenu')) continue;
                var candA = cand.querySelector(':scope > a');
                var candTxt = cleanMenuText(candA);
                var candPath = candA ? normPath(candA.getAttribute('href') || '') : '';
                if(
                    cand.classList.contains('menu-item-home')
                    || candTxt === 'beranda'
                    || candTxt === 'home'
                    || candTxt === 'halaman utama'
                    || (hi === 0 && brandPath !== '' && candPath === brandPath)
                ){
                    homeLi = cand;
                    break;
                }
            }
            if(homeLi && allItems.length >= 3){
                homeLi.classList.add('pa-ma-home-hidden');
            } else {
                homeLi = null;
            }
            var visibleItems = allItems.filter(function(el){
                return !el.classList.contains('pa-ma-home-hidden');
            });
            if(visibleItems.length < 2) return;
            if(visibleItems.length >= 9) ul.classList.add('pa-nav-dense');
            if(visibleItems.length >= 11) ul.classList.add('pa-nav-ultra-dense');

            var homeLinkEl = homeLi ? homeLi.querySelector(':scope > a') : null;
            var rawHomeHref = homeLinkEl ? (homeLinkEl.getAttribute('href') || '').trim() : '';
            var homeHref = (rawHomeHref && rawHomeHref.charAt(0) !== '#') ? rawHomeHref : (brandHref || '/');
            var isHomeActive = document.body.classList.contains('home') || Boolean(homeLi && homeLi.classList.contains('current-menu-item'));

            var mid = Math.ceil(visibleItems.length / 2);
            var brandLi = document.createElement('li');
            brandLi.className = 'pa-nav-center-brand' + (isHomeActive ? ' is-home-active' : '');
            brandLi.setAttribute('role', 'presentation');
            var a = document.createElement('a');
            a.className = 'pa-nav-center-link';
            a.setAttribute('href', homeHref);
            a.setAttribute('aria-label', 'Beranda — ' + brandLabel);
            a.setAttribute('title', 'Beranda — ' + brandLabel);
            a.setAttribute('data-pa-tip', 'Beranda — Halaman Utama');
            if(isHomeActive) a.setAttribute('aria-current', 'page');
            if(logoSrc){
                var im = document.createElement('img');
                im.className = 'pa-nav-center-logo';
                im.setAttribute('src', logoSrc);
                im.setAttribute('alt', brandLabel);
                im.setAttribute('height', '46');
                im.setAttribute('decoding', 'async');
                im.addEventListener('load', function(){ balanceMaCenteredWings(ul, brandLi); });
                a.appendChild(im);
            } else {
                var emb = document.createElement('span');
                emb.className = 'pa-nav-center-emblem';
                emb.textContent = 'PA';
                a.appendChild(emb);
            }
            brandLi.appendChild(a);
            ul.insertBefore(brandLi, visibleItems[mid] || null);

            if(document.getElementById('pa-cmdk-dialog') && !ul.querySelector(':scope > li.pa-nav-search-li')){
                var searchLi = document.createElement('li');
                searchLi.className = 'pa-nav-search-li';
                searchLi.setAttribute('role', 'presentation');
                var sBtn = document.createElement('button');
                sBtn.type = 'button';
                sBtn.className = 'pa-nav-ma-search-btn';
                sBtn.setAttribute('aria-label', 'Cari layanan, dokumen, berita (Ctrl K)');
                sBtn.setAttribute('title', 'Cari (Ctrl K)');
                var ns = 'http://www.w3.org/2000/svg';
                var svg = document.createElementNS(ns, 'svg');
                svg.setAttribute('width', '15');
                svg.setAttribute('height', '15');
                svg.setAttribute('viewBox', '0 0 24 24');
                svg.setAttribute('fill', 'none');
                svg.setAttribute('stroke', 'currentColor');
                svg.setAttribute('stroke-width', '2.2');
                svg.setAttribute('aria-hidden', 'true');
                var circ = document.createElementNS(ns, 'circle');
                circ.setAttribute('cx', '11'); circ.setAttribute('cy', '11'); circ.setAttribute('r', '7');
                var path = document.createElementNS(ns, 'path');
                path.setAttribute('d', 'M21 21l-4.35-4.35');
                svg.appendChild(circ); svg.appendChild(path);
                sBtn.appendChild(svg);
                searchLi.appendChild(sBtn);
                ul.appendChild(searchLi);
            }
            balancedPairs.push([ul, brandLi]);
        });

        if(balancedPairs.length){
            var balRaf = null;
            function runAllBalances(){
                balRaf = null;
                balancedPairs.forEach(function(pair){ balanceMaCenteredWings(pair[0], pair[1]); });
            }
            function scheduleBalance(){
                if(balRaf) return;
                balRaf = window.requestAnimationFrame(runAllBalances);
            }
            scheduleBalance();
            window.addEventListener('resize', scheduleBalance, { passive: true });
            window.addEventListener('load', scheduleBalance, { passive: true });
            if(document.fonts && document.fonts.ready && typeof document.fonts.ready.then === 'function'){
                document.fonts.ready.then(scheduleBalance).catch(function(){});
            }
        }
    });

    safeInit(function initInlineBarNavbar(){
        if(!document.body.classList.contains('pa-nav-style-inline_bar')) return;
        var kickerText = 'Mahkamah Agung RI · Ditjen Badilag';
        var logoLinkClassic = document.querySelector('#ast-desktop-header .pa-header-custom-logo-link');
        var addrText = (logoLinkClassic && logoLinkClassic.getAttribute('data-pa-addr')) || '';
        var brandWrapClassic = document.querySelector('#ast-desktop-header [data-section="title_tagline"] .ast-site-title-wrap, #ast-desktop-header .site-branding');
        if(brandWrapClassic && !brandWrapClassic.querySelector('.pa-brand-kicker')){
            var kc = document.createElement('span');
            kc.className = 'pa-brand-kicker';
            kc.textContent = kickerText;
            brandWrapClassic.insertBefore(kc, brandWrapClassic.firstChild);
        }
        if(brandWrapClassic && addrText && !brandWrapClassic.querySelector('.pa-brand-addr')){
            var ac = document.createElement('span');
            ac.className = 'pa-brand-addr';
            ac.textContent = addrText;
            brandWrapClassic.appendChild(ac);
        }
        var shellBrand = document.querySelector('.pa-shell-masthead .pa-shell-brand');
        var shellNavRow = document.querySelector('.pa-shell-nav-row');
        if(shellBrand && shellNavRow && !shellNavRow.querySelector('.pa-inline-shell-brand')){
            var docked = shellBrand.cloneNode(true);
            docked.classList.add('pa-inline-shell-brand');
            var dTextDiv = docked.querySelector('div');
            if(dTextDiv && !dTextDiv.querySelector('.pa-brand-kicker')){
                var ks = document.createElement('span');
                ks.className = 'pa-brand-kicker';
                ks.textContent = kickerText;
                dTextDiv.insertBefore(ks, dTextDiv.firstChild);
            }
            var mBtn = shellNavRow.querySelector('.pa-shell-menu-btn');
            shellNavRow.insertBefore(docked, mBtn || shellNavRow.firstChild);
        }
        var navLists = document.querySelectorAll('#ast-desktop-header #ast-hf-menu-1, .pa-shell-menu');
        navLists.forEach(function(ul){
            var secHost = ul.closest ? ul.closest('.site-header-section') : null;
            if(secHost) secHost.classList.add('pa-nav-menu-section');
            var visItems = Array.prototype.slice.call(ul.children).filter(function(el){
                return el.tagName === 'LI' && !el.classList.contains('pa-nav-search-li');
            });
            if(visItems.length >= 7) ul.classList.add('pa-nav-dense');
            if(document.getElementById('pa-cmdk-dialog') && !ul.querySelector(':scope > li.pa-nav-search-li')){
                var searchLi = document.createElement('li');
                searchLi.className = 'pa-nav-search-li';
                searchLi.setAttribute('role', 'presentation');
                var sBtn = document.createElement('button');
                sBtn.type = 'button';
                sBtn.className = 'pa-nav-ma-search-btn';
                sBtn.setAttribute('aria-label', 'Cari layanan, dokumen, berita (Ctrl K)');
                sBtn.setAttribute('title', 'Cari (Ctrl K)');
                var ns = 'http://www.w3.org/2000/svg';
                var svg = document.createElementNS(ns, 'svg');
                svg.setAttribute('width', '15');
                svg.setAttribute('height', '15');
                svg.setAttribute('viewBox', '0 0 24 24');
                svg.setAttribute('fill', 'none');
                svg.setAttribute('stroke', 'currentColor');
                svg.setAttribute('stroke-width', '2.2');
                svg.setAttribute('aria-hidden', 'true');
                var circ = document.createElementNS(ns, 'circle');
                circ.setAttribute('cx', '11'); circ.setAttribute('cy', '11'); circ.setAttribute('r', '7');
                var path = document.createElementNS(ns, 'path');
                path.setAttribute('d', 'M21 21l-4.35-4.35');
                svg.appendChild(circ); svg.appendChild(path);
                sBtn.appendChild(svg);
                searchLi.appendChild(sBtn);
                ul.appendChild(searchLi);
            }
        });
        var masthead = document.getElementById('masthead');
        var gridRow = document.querySelector('#ast-desktop-header .ast-builder-grid-row');
        var brandSec = document.querySelector('#ast-desktop-header .site-header-primary-section-left:not(.pa-nav-menu-section)');
        function syncInlineFit(){
            if(!masthead || !gridRow || !brandSec) return;
            masthead.classList.remove('is-inline-compact');
            if(window.innerWidth >= 922 && brandSec.scrollWidth > brandSec.clientWidth + 4){
                masthead.classList.add('is-inline-compact');
            }
        }
        syncInlineFit();
        if('ResizeObserver' in window && gridRow){
            var ro = new ResizeObserver(syncInlineFit);
            ro.observe(gridRow);
        } else {
            window.addEventListener('resize', syncInlineFit, { passive: true });
        }
    });

    safeInit(function initPaMegaMenu(){
        var canEnhance = document.body.classList.contains('pa-sinova-classic-shell') || document.querySelector('.pa-shell-menu');
        if(!canEnhance) return;
        var navLists = document.querySelectorAll('#ast-hf-menu-1, .pa-shell-menu');
        if(!navLists.length) return;

        function extractLabel(el){
            var clone = el.cloneNode(true);
            clone.querySelectorAll('.ast-icon,.dropdown-menu-toggle,svg,i._mi,.dashicons,[aria-hidden="true"]').forEach(function(rm){ rm.remove(); });
            return (clone.textContent || '').replace(/[▾\s]+/g, ' ').trim();
        }
        function isNavigableHref(h){
            var v = (h || '').trim();
            return !!v && v.charAt(0) !== '#' && v.indexOf('#top-') !== 0;
        }
        var svgNs = 'http://www.w3.org/2000/svg';
        function makeChevronSvg(){
            var s = document.createElementNS(svgNs, 'svg');
            s.setAttribute('class', 'pa-mega-chev');
            s.setAttribute('width', '12');
            s.setAttribute('height', '12');
            s.setAttribute('viewBox', '0 0 24 24');
            s.setAttribute('fill', 'none');
            s.setAttribute('stroke', 'currentColor');
            s.setAttribute('stroke-width', '2.5');
            s.setAttribute('stroke-linecap', 'round');
            s.setAttribute('stroke-linejoin', 'round');
            s.setAttribute('aria-hidden', 'true');
            var p = document.createElementNS(svgNs, 'path');
            p.setAttribute('d', 'M9 6l6 6-6 6');
            s.appendChild(p);
            return s;
        }
        var canHover = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
        function bindCollapsibleGroup(boxEl, triggerBtn, subWrapEl, containerEl, siblingSelector, resetCallbacks){
            var openTimer = null;
            var closeTimer = null;
            var pinned = false;
            function resetNestedInside(el){
                el.querySelectorAll('.pa-mega-sub3-group.is-sub-open').forEach(function(n3){
                    n3.classList.remove('is-sub-open');
                    var nb = n3.querySelector(':scope > div > button[aria-expanded]');
                    if(nb) nb.setAttribute('aria-expanded', 'false');
                    var nsw = n3.querySelector(':scope > .pa-mega-subwrap');
                    if(nsw) nsw.setAttribute('aria-hidden', 'true');
                });
            }
            function setOpen(on, fromClick){
                clearTimeout(openTimer);
                clearTimeout(closeTimer);
                if(on && containerEl){
                    Array.prototype.slice.call(containerEl.querySelectorAll(siblingSelector)).forEach(function(sib){
                        if(sib !== boxEl){
                            sib.classList.remove('is-sub-open');
                            var sb = sib.querySelector(':scope > div > button[aria-expanded]');
                            if(sb) sb.setAttribute('aria-expanded', 'false');
                            var ssw = sib.querySelector(':scope > .pa-mega-subwrap');
                            if(ssw) ssw.setAttribute('aria-hidden', 'true');
                            resetNestedInside(sib);
                        }
                    });
                }
                boxEl.classList.toggle('is-sub-open', !!on);
                triggerBtn.setAttribute('aria-expanded', on ? 'true' : 'false');
                if(subWrapEl) subWrapEl.setAttribute('aria-hidden', on ? 'false' : 'true');
                if(!on) resetNestedInside(boxEl);
                if(fromClick) pinned = !!on;
                else if(!on) pinned = false;
            }
            if(canHover){
                boxEl.addEventListener('mouseenter', function(){
                    clearTimeout(closeTimer);
                    if(boxEl.classList.contains('is-sub-open')) return;
                    openTimer = setTimeout(function(){ setOpen(true, false); }, 100);
                });
                boxEl.addEventListener('mouseleave', function(){
                    clearTimeout(openTimer);
                    if(pinned) return;
                    closeTimer = setTimeout(function(){ setOpen(false, false); }, 180);
                });
            }
            triggerBtn.addEventListener('click', function(e){
                e.preventDefault();
                e.stopPropagation();
                var next = !boxEl.classList.contains('is-sub-open');
                setOpen(next, true);
            });
            boxEl.addEventListener('focusin', function(){
                clearTimeout(closeTimer);
                if(!boxEl.classList.contains('is-sub-open')) setOpen(true, false);
            });
            boxEl.addEventListener('keydown', function(e){
                if(e.key === 'Escape' && boxEl.classList.contains('is-sub-open')){
                    e.stopPropagation();
                    pinned = false;
                    setOpen(false, false);
                    triggerBtn.focus();
                }
            });
            resetCallbacks.push(function(){
                pinned = false;
                clearTimeout(openTimer);
                clearTimeout(closeTimer);
                boxEl.classList.remove('is-sub-open');
                triggerBtn.setAttribute('aria-expanded', 'false');
                if(subWrapEl) subWrapEl.setAttribute('aria-hidden', 'true');
                resetNestedInside(boxEl);
            });
        }

        var megaEntries = [];
        var isInlineBar = document.body.classList.contains('pa-nav-style-inline_bar');
        var megaLingerTimer = null;
        var defaultCrumb = 'Arahkan kursor pada kartu untuk pratinjau jalur menu';

        function closeAllExcept(activeEntry, withGuard){
            megaEntries.forEach(function(en){
                if(en === activeEntry) return;
                clearTimeout(en.timer);
                en.li.classList.remove('is-mega-open');
                if(withGuard) en.li.classList.add('is-mega-closed');
                en.trigger.setAttribute('aria-expanded', 'false');
                en.resetSubGroups();
            });
        }

        function resetEntry(en){
            if(en.crumbTxt) en.crumbTxt.textContent = defaultCrumb;
            en.resetSubGroups();
        }

        function shortUrlPath(rawHref){
            if(!isNavigableHref(rawHref)) return '';
            try{
                var u = new URL(rawHref, window.location.origin);
                return u.origin === window.location.origin ? (u.pathname || '/') : u.hostname;
            }catch(err){
                return rawHref;
            }
        }

        navLists.forEach(function(navUl){
            var secEl = navUl.closest ? navUl.closest('.site-header-section') : null;
            if(secEl) secEl.classList.add('pa-nav-menu-section');
            var topItems = Array.prototype.slice.call(navUl.children);
            var rawTopCount = topItems.filter(function(el){
                return el.tagName === 'LI' && !el.classList.contains('pa-nav-center-brand') && !el.classList.contains('pa-nav-search-li') && !el.classList.contains('pa-ma-home-hidden');
            }).length;
            var isMaNavList = document.body.classList.contains('pa-nav-style-ma_centered');
            if(rawTopCount >= (isMaNavList ? 9 : 8)) navUl.classList.add('pa-nav-dense');
            if(rawTopCount >= (isMaNavList ? 11 : 10)) navUl.classList.add('pa-nav-ultra-dense');

            topItems.forEach(function(li){
                if(li.classList.contains('pa-nav-center-brand') || li.classList.contains('pa-nav-search-li')) return;
                var trigger = li.querySelector(':scope > a');
                if(!trigger) return;
                var topTitle = extractLabel(trigger);
                var sub = li.querySelector(':scope > ul.sub-menu, :scope > ul.pa-shell-submenu');
                if(!sub) return;
                trigger.setAttribute('aria-expanded', 'false');

                var navIconsOn = document.body.classList.contains('pa-submenu-icons-on');
                var navIconMap = {};
                if(navIconsOn){
                    try {
                        var mapEl = document.getElementById('pa-nav-icons-map');
                        if(mapEl && mapEl.textContent) navIconMap = JSON.parse(mapEl.textContent) || {};
                    } catch(e){ navIconMap = {}; }
                }
                function makeNavIconEl(obj){
                    if(!navIconsOn || !obj || !obj.ico || obj.ico === 'none') return null;
                    if(obj.ico === 'custom' && obj.icoUrl){
                        var spc = document.createElement('span');
                        spc.className = 'pa-mega-ico pa-mega-ico-custom';
                        spc.setAttribute('aria-hidden', 'true');
                        var im = document.createElement('img');
                        im.src = obj.icoUrl;
                        im.alt = '';
                        im.width = 16;
                        im.height = 16;
                        im.loading = 'lazy';
                        im.decoding = 'async';
                        spc.appendChild(im);
                        return spc;
                    }
                    var bodyMarkup = navIconMap[obj.ico] || '';
                    if(!bodyMarkup) return null;
                    var sp = document.createElement('span');
                    sp.className = 'pa-mega-ico';
                    sp.setAttribute('aria-hidden', 'true');
                    var svg = document.createElementNS(svgNs, 'svg');
                    svg.setAttribute('viewBox', '0 0 24 24');
                    svg.setAttribute('width', '14');
                    svg.setAttribute('height', '14');
                    svg.setAttribute('fill', 'none');
                    svg.setAttribute('stroke', 'currentColor');
                    svg.setAttribute('stroke-width', '1.8');
                    svg.setAttribute('stroke-linecap', 'round');
                    svg.setAttribute('stroke-linejoin', 'round');
                    svg.setAttribute('aria-hidden', 'true');
                    var tagRe = /<(path|circle|rect|line|polyline|polygon)\b([^>]*?)\s*\/?>/gi;
                    var attrRe = /([a-zA-Z0-9_-]+)="([^"]*)"/g;
                    var tm;
                    while((tm = tagRe.exec(bodyMarkup)) !== null){
                        var shape = document.createElementNS(svgNs, tm[1]);
                        var am;
                        attrRe.lastIndex = 0;
                        while((am = attrRe.exec(tm[2])) !== null){
                            shape.setAttribute(am[1], am[2]);
                        }
                        svg.appendChild(shape);
                    }
                    sp.appendChild(svg);
                    return sp;
                }
                function makeLinkObj(a){
                    return {
                        label: extractLabel(a),
                        href: (a.getAttribute('href') || '').trim(),
                        target: a.getAttribute('target') || '',
                        rel: a.getAttribute('rel') || '',
                        ico: a.getAttribute('data-pa-ico') || '',
                        icoUrl: a.getAttribute('data-pa-ico-url') || '',
                        desc: a.getAttribute('data-pa-desc') || ''
                    };
                }
                function buildAnchorEl(cls, obj, txt){
                    var a = document.createElement('a');
                    a.className = cls;
                    a.setAttribute('href', obj.href);
                    if(obj.target) a.setAttribute('target', obj.target);
                    if(obj.rel) a.setAttribute('rel', obj.rel);
                    var labelText = txt || obj.label;
                    var showIco = cls.indexOf('pa-mega-detail-direct') === -1;
                    var showDesc = isInlineBar && obj.desc && (cls.indexOf('pa-mega-group-link') !== -1 || cls.indexOf('pa-mega-card-link') !== -1);
                    var icoEl = showIco ? makeNavIconEl(obj) : null;
                    if(icoEl || showDesc){
                        if(icoEl){
                            a.classList.add('has-pa-ico');
                            a.appendChild(icoEl);
                        }
                        if(showDesc){
                            var txtWrap = document.createElement('span');
                            txtWrap.className = 'pa-mega-card-text';
                            var lblS = document.createElement('span');
                            lblS.className = 'pa-mega-card-label';
                            lblS.textContent = labelText;
                            var descS = document.createElement('span');
                            descS.className = 'pa-mega-card-desc';
                            descS.textContent = obj.desc;
                            txtWrap.appendChild(lblS);
                            txtWrap.appendChild(descS);
                            a.appendChild(txtWrap);
                        } else {
                            var lblSpan = document.createElement('span');
                            lblSpan.className = 'pa-mega-card-label';
                            lblSpan.textContent = labelText;
                            a.appendChild(lblSpan);
                        }
                    } else {
                        a.textContent = labelText;
                    }
                    return a;
                }

                var directLis = Array.prototype.slice.call(sub.querySelectorAll(':scope > li'));
                var groups = [];
                var hasNested = false;
                var totalCount = 0;
                directLis.forEach(function(childLi){
                    var topA = childLi.querySelector(':scope > a');
                    if(!topA) return;
                    var node = makeLinkObj(topA);
                    if(!node.label) return;
                    var subListEl = childLi.querySelector(':scope > ul.sub-menu, :scope > ul.pa-shell-sub2');
                    var subItems = [];
                    var seenSub = {};
                    if(subListEl){
                        Array.prototype.slice.call(subListEl.querySelectorAll(':scope > li')).forEach(function(l3Li){
                            var l3A = l3Li.querySelector(':scope > a');
                            if(!l3A) return;
                            var cObj = makeLinkObj(l3A);
                            if(!cObj.label) return;
                            var l4List = l3Li.querySelector(':scope > ul.sub-menu, :scope > ul.pa-shell-sub3');
                            var l4Items = [];
                            var seenL4 = {};
                            if(l4List){
                                Array.prototype.slice.call(l4List.querySelectorAll('a')).forEach(function(ca){
                                    var gObj = makeLinkObj(ca);
                                    var gKey = gObj.label + '|' + gObj.href;
                                    if(!gObj.label || seenL4[gKey]) return;
                                    seenL4[gKey] = true;
                                    l4Items.push(gObj);
                                });
                            }
                            var cKey = cObj.label + '|' + cObj.href;
                            if(seenSub[cKey] && !l4Items.length) return;
                            seenSub[cKey] = true;
                            subItems.push({ node: cObj, children: l4Items });
                        });
                    }
                    if(subItems.length){
                        hasNested = true;
                        subItems.forEach(function(s){
                            totalCount += s.children.length ? s.children.length : 1;
                        });
                    } else {
                        totalCount += 1;
                    }
                    groups.push({ node: node, children: subItems });
                });
                if(!groups.length) return;

                while(sub.firstChild){ sub.removeChild(sub.firstChild); }
                sub.classList.add('pa-mega-panel');
                if(hasNested) sub.classList.add('is-split-mode');
                var panelSize = hasNested ? 'split' : 'lg';
                var cols = hasNested ? (groups.length <= 4 ? '1' : '2') : '4';
                if(isInlineBar){
                    panelSize = hasNested ? 'split' : 'full';
                    cols = hasNested ? '2' : (groups.length === 2 ? '2' : (groups.length === 3 ? '3' : '4'));
                } else if(!hasNested){
                    if(groups.length <= 4){
                        panelSize = 'xs';
                        cols = '1';
                        li.classList.add('pa-mega-anchor-self');
                    } else if(groups.length <= 8){
                        panelSize = 'sm';
                        cols = '2';
                        li.classList.add('pa-mega-anchor-self');
                    } else if(groups.length <= 15){
                        panelSize = 'md';
                        cols = '3';
                    }
                }
                sub.setAttribute('data-mega-size', panelSize);

                var headLi = document.createElement('li');
                headLi.className = 'pa-mega-head';
                headLi.setAttribute('role', 'presentation');

                var headLeft = document.createElement('div');
                headLeft.className = 'pa-mega-head-left';
                var headTitle = document.createElement('p');
                headTitle.className = 'pa-mega-head-title';
                headTitle.textContent = topTitle;
                var countPill = document.createElement('span');
                countPill.className = 'pa-mega-count-pill';
                countPill.textContent = hasNested ? (groups.length + ' Menu · ' + totalCount + ' Layanan') : (groups.length + ' Menu');
                headLeft.appendChild(headTitle);
                headLeft.appendChild(countPill);

                var headHint = document.createElement('span');
                headHint.className = 'pa-mega-head-hint';
                headHint.textContent = hasNested ? 'Sorot sub-kategori di kiri untuk melihat rincian di kanan' : 'Klik item untuk membuka layanan';

                headLi.appendChild(headLeft);
                headLi.appendChild(headHint);

                var bodyLi = document.createElement('li');
                bodyLi.className = 'pa-mega-body';
                bodyLi.setAttribute('role', 'presentation');

                var grid = document.createElement('ul');
                grid.className = 'pa-mega-grid';
                grid.setAttribute('data-mega-cols', cols);
                if(hasNested) grid.setAttribute('data-mega-has-groups', '1');

                var footLi = document.createElement('li');
                footLi.className = 'pa-mega-foot';
                footLi.setAttribute('role', 'presentation');
                var crumbWrap = document.createElement('div');
                crumbWrap.className = 'pa-mega-crumb-wrap';
                var dot = document.createElement('span');
                dot.className = 'pa-mega-dot';
                var crumbCat = document.createElement('span');
                crumbCat.className = 'pa-mega-crumb-cat';
                crumbCat.textContent = topTitle;
                var crumbSep = document.createElement('span');
                crumbSep.className = 'pa-mega-crumb-sep';
                crumbSep.textContent = '›';
                var crumbTxt = document.createElement('span');
                crumbTxt.className = 'pa-mega-crumb-txt';
                crumbTxt.textContent = defaultCrumb;
                crumbWrap.appendChild(dot);
                crumbWrap.appendChild(crumbCat);
                crumbWrap.appendChild(crumbSep);
                crumbWrap.appendChild(crumbTxt);

                var availEl = document.createElement('span');
                availEl.className = 'pa-mega-avail';
                availEl.textContent = totalCount + ' layanan tersedia';

                footLi.appendChild(crumbWrap);
                footLi.appendChild(availEl);

                function bindCrumb(el, text){
                    function show(){ crumbTxt.textContent = text; }
                    el.addEventListener('mouseenter', show);
                    el.addEventListener('focus', show);
                }

                var subGroupResets = [];
                var nestedEntries = [];
                var detailPane = null;
                var detailPills = null;
                var detailHead = null;
                var detailList = null;

                function isDesktopSplit(){
                    var mobileBp = navUl.classList.contains('pa-shell-menu') ? 960 : 921;
                    return hasNested && window.innerWidth >= mobileBp;
                }

                function showDetailGroup(targetIdx){
                    if(!nestedEntries.length || !detailHead || !detailList) return;
                    var chosen = nestedEntries[targetIdx] || nestedEntries[0];
                    nestedEntries.forEach(function(ne, nIdx){
                        var on = (ne === chosen);
                        if(ne.box) ne.box.classList.toggle('is-detail-active', on);
                        if(ne.pill) ne.pill.classList.toggle('is-active', on);
                    });
                    while(detailHead.firstChild) detailHead.removeChild(detailHead.firstChild);
                    while(detailList.firstChild) detailList.removeChild(detailList.firstChild);

                    var hTitle = document.createElement('h4');
                    hTitle.className = 'pa-mega-detail-title';
                    hTitle.textContent = chosen.group.node.label + ' (' + chosen.group.children.length + ')';
                    detailHead.appendChild(hTitle);

                    if(isNavigableHref(chosen.group.node.href)){
                        var directA = buildAnchorEl('pa-mega-detail-direct', chosen.group.node, 'Buka halaman →');
                        detailHead.appendChild(directA);
                    }

                    var detailResets = [];
                    chosen.group.children.forEach(function(ch){
                        var dLi = document.createElement('li');
                        if(!ch.children || !ch.children.length){
                            if(isNavigableHref(ch.node.href)){
                                var da = buildAnchorEl('pa-mega-sublink', ch.node, ch.node.label);
                                dLi.appendChild(da);
                                bindCrumb(da, chosen.group.node.label + ' › ' + ch.node.label + '  —  ' + shortUrlPath(ch.node.href));
                            } else {
                                var ds = document.createElement('span');
                                ds.className = 'pa-mega-sublink';
                                ds.textContent = ch.node.label;
                                dLi.appendChild(ds);
                            }
                        } else {
                            var dl4Box = document.createElement('div');
                            dl4Box.className = 'pa-mega-sub3-group';
                            var dl4Head = document.createElement('div');
                            dl4Head.className = 'pa-mega-sub3-head';
                            var dl4Btn = null;
                            if(isNavigableHref(ch.node.href)){
                                var dl4Link = buildAnchorEl('pa-mega-sublink', ch.node, ch.node.label);
                                dl4Head.appendChild(dl4Link);
                                bindCrumb(dl4Link, chosen.group.node.label + ' › ' + ch.node.label + '  —  ' + shortUrlPath(ch.node.href));
                                dl4Btn = document.createElement('button');
                                dl4Btn.type = 'button';
                                dl4Btn.className = 'pa-mega-sub3-toggle';
                                dl4Btn.setAttribute('aria-expanded', 'false');
                                dl4Btn.setAttribute('aria-label', 'Tampilkan sub-menu ' + ch.node.label);
                                dl4Btn.appendChild(makeChevronSvg());
                                dl4Head.appendChild(dl4Btn);
                            } else {
                                dl4Btn = document.createElement('button');
                                dl4Btn.type = 'button';
                                dl4Btn.className = 'pa-mega-sub3-trigger';
                                dl4Btn.setAttribute('aria-expanded', 'false');
                                var dl4Ico = makeNavIconEl(ch.node);
                                if(dl4Ico) dl4Btn.appendChild(dl4Ico);
                                var dl4Txt = document.createElement('span');
                                dl4Txt.className = 'pa-mega-card-label';
                                dl4Txt.textContent = ch.node.label;
                                var dl4Meta = document.createElement('span');
                                dl4Meta.className = 'pa-mega-group-meta';
                                var dl4Cnt = document.createElement('span');
                                dl4Cnt.className = 'pa-mega-group-cnt';
                                dl4Cnt.textContent = String(ch.children.length);
                                dl4Meta.appendChild(dl4Cnt);
                                dl4Meta.appendChild(makeChevronSvg());
                                dl4Btn.appendChild(dl4Txt);
                                dl4Btn.appendChild(dl4Meta);
                                dl4Head.appendChild(dl4Btn);
                            }
                            var dl4Wrap = document.createElement('div');
                            dl4Wrap.className = 'pa-mega-subwrap';
                            dl4Wrap.setAttribute('aria-hidden', 'true');
                            var dl4Inner = document.createElement('div');
                            dl4Inner.className = 'pa-mega-subwrap-inner';
                            var dl4Ul = document.createElement('ul');
                            dl4Ul.className = 'pa-mega-sublist is-level4';
                            ch.children.forEach(function(gg){
                                var ggLi = document.createElement('li');
                                if(isNavigableHref(gg.href)){
                                    var ggA = buildAnchorEl('pa-mega-sublink', gg, gg.label);
                                    ggLi.appendChild(ggA);
                                    bindCrumb(ggA, ch.node.label + ' › ' + gg.label + '  —  ' + shortUrlPath(gg.href));
                                } else {
                                    var ggS = document.createElement('span');
                                    ggS.className = 'pa-mega-sublink';
                                    ggS.textContent = gg.label;
                                    ggLi.appendChild(ggS);
                                }
                                dl4Ul.appendChild(ggLi);
                            });
                            dl4Inner.appendChild(dl4Ul);
                            dl4Wrap.appendChild(dl4Inner);
                            dl4Box.appendChild(dl4Head);
                            dl4Box.appendChild(dl4Wrap);
                            bindCollapsibleGroup(dl4Box, dl4Btn, dl4Wrap, detailList, ':scope > li > .pa-mega-sub3-group.is-sub-open', detailResets);
                            dLi.appendChild(dl4Box);
                        }
                        detailList.appendChild(dLi);
                    });
                }

                groups.forEach(function(g){
                    var cardLi = document.createElement('li');
                    if(!g.children.length){
                        if(isNavigableHref(g.node.href)){
                            var cardA = buildAnchorEl('pa-mega-card-link', g.node, '');
                            while(cardA.firstChild) cardA.removeChild(cardA.firstChild);
                            var cIco = makeNavIconEl(g.node);
                            if(cIco) cardA.appendChild(cIco);
                            if(isInlineBar && g.node.desc){
                                var cTxtWrap = document.createElement('span');
                                cTxtWrap.className = 'pa-mega-card-text';
                                var lbl = document.createElement('span');
                                lbl.className = 'pa-mega-card-label';
                                lbl.textContent = g.node.label;
                                var cDesc = document.createElement('span');
                                cDesc.className = 'pa-mega-card-desc';
                                cDesc.textContent = g.node.desc;
                                cTxtWrap.appendChild(lbl);
                                cTxtWrap.appendChild(cDesc);
                                cardA.appendChild(cTxtWrap);
                            } else {
                                var lbl2 = document.createElement('span');
                                lbl2.className = 'pa-mega-card-label';
                                lbl2.textContent = g.node.label;
                                cardA.appendChild(lbl2);
                            }
                            cardLi.appendChild(cardA);
                            bindCrumb(cardA, g.node.label + '  —  ' + shortUrlPath(g.node.href));
                        } else {
                            var cardS = document.createElement('span');
                            cardS.className = 'pa-mega-card-link is-static';
                            var sIco = makeNavIconEl(g.node);
                            if(sIco) cardS.appendChild(sIco);
                            if(isInlineBar && g.node.desc){
                                var sTxtWrap = document.createElement('span');
                                sTxtWrap.className = 'pa-mega-card-text';
                                var sLbl = document.createElement('span');
                                sLbl.className = 'pa-mega-card-label';
                                sLbl.textContent = g.node.label;
                                var sDesc = document.createElement('span');
                                sDesc.className = 'pa-mega-card-desc';
                                sDesc.textContent = g.node.desc;
                                sTxtWrap.appendChild(sLbl);
                                sTxtWrap.appendChild(sDesc);
                                cardS.appendChild(sTxtWrap);
                            } else {
                                var sLbl2 = document.createElement('span');
                                sLbl2.className = 'pa-mega-card-label';
                                sLbl2.textContent = g.node.label;
                                cardS.appendChild(sLbl2);
                            }
                            cardLi.appendChild(cardS);
                        }
                    } else {
                        var grpBox = document.createElement('div');
                        grpBox.className = 'pa-mega-group-card';
                        var grpHead = document.createElement('div');
                        grpHead.className = 'pa-mega-group-head';
                        var grpBtn = null;
                        if(isNavigableHref(g.node.href)){
                            var gLink = buildAnchorEl('pa-mega-group-link', g.node, g.node.label);
                            grpHead.appendChild(gLink);
                            bindCrumb(gLink, g.node.label + '  —  ' + shortUrlPath(g.node.href));

                            grpBtn = document.createElement('button');
                            grpBtn.type = 'button';
                            grpBtn.className = 'pa-mega-group-toggle';
                            grpBtn.setAttribute('aria-expanded', 'false');
                            grpBtn.setAttribute('aria-label', 'Tampilkan sub-menu ' + g.node.label);
                            var gCnt = document.createElement('span');
                            gCnt.className = 'pa-mega-group-cnt';
                            gCnt.textContent = String(g.children.length);
                            grpBtn.appendChild(gCnt);
                            grpBtn.appendChild(makeChevronSvg());
                            grpHead.appendChild(grpBtn);
                        } else {
                            grpBtn = document.createElement('button');
                            grpBtn.type = 'button';
                            grpBtn.className = 'pa-mega-group-trigger';
                            grpBtn.setAttribute('aria-expanded', 'false');
                            var grpIco = makeNavIconEl(g.node);
                            if(grpIco){
                                grpBtn.classList.add('has-pa-ico');
                                grpBtn.appendChild(grpIco);
                            }
                            var gSpan = document.createElement('span');
                            if(isInlineBar && g.node.desc){
                                gSpan.className = 'pa-mega-card-text';
                                var gLbl = document.createElement('span');
                                gLbl.className = 'pa-mega-card-label';
                                gLbl.textContent = g.node.label;
                                var gDsc = document.createElement('span');
                                gDsc.className = 'pa-mega-card-desc';
                                gDsc.textContent = g.node.desc;
                                gSpan.appendChild(gLbl);
                                gSpan.appendChild(gDsc);
                            } else {
                                gSpan.className = 'pa-mega-card-label';
                                gSpan.textContent = g.node.label;
                            }
                            var gMeta = document.createElement('span');
                            gMeta.className = 'pa-mega-group-meta';
                            var gCnt2 = document.createElement('span');
                            gCnt2.className = 'pa-mega-group-cnt';
                            gCnt2.textContent = String(g.children.length);
                            gMeta.appendChild(gCnt2);
                            gMeta.appendChild(makeChevronSvg());
                            grpBtn.appendChild(gSpan);
                            grpBtn.appendChild(gMeta);
                            grpHead.appendChild(grpBtn);
                            bindCrumb(grpBtn, g.node.label + '  —  ' + g.children.length + ' sub-menu');
                        }

                        var subWrap = document.createElement('div');
                        subWrap.className = 'pa-mega-subwrap';
                        subWrap.setAttribute('aria-hidden', 'true');
                        var subInner = document.createElement('div');
                        subInner.className = 'pa-mega-subwrap-inner';
                        var subUl = document.createElement('ul');
                        subUl.className = 'pa-mega-sublist';

                        g.children.forEach(function(ch){
                            var subLi = document.createElement('li');
                            if(!ch.children || !ch.children.length){
                                if(isNavigableHref(ch.node.href)){
                                    var subA = buildAnchorEl('pa-mega-sublink', ch.node, ch.node.label);
                                    subLi.appendChild(subA);
                                    bindCrumb(subA, g.node.label + ' › ' + ch.node.label + '  —  ' + shortUrlPath(ch.node.href));
                                } else {
                                    var subS = document.createElement('span');
                                    subS.className = 'pa-mega-sublink';
                                    subS.textContent = ch.node.label;
                                    subLi.appendChild(subS);
                                }
                            } else {
                                var l4Box = document.createElement('div');
                                l4Box.className = 'pa-mega-sub3-group';
                                var l4Head = document.createElement('div');
                                l4Head.className = 'pa-mega-sub3-head';
                                var l4Btn = null;
                                if(isNavigableHref(ch.node.href)){
                                    var l4Link = buildAnchorEl('pa-mega-sublink', ch.node, ch.node.label);
                                    l4Head.appendChild(l4Link);
                                    bindCrumb(l4Link, g.node.label + ' › ' + ch.node.label + '  —  ' + shortUrlPath(ch.node.href));
                                    l4Btn = document.createElement('button');
                                    l4Btn.type = 'button';
                                    l4Btn.className = 'pa-mega-sub3-toggle';
                                    l4Btn.setAttribute('aria-expanded', 'false');
                                    l4Btn.setAttribute('aria-label', 'Tampilkan sub-menu ' + ch.node.label);
                                    l4Btn.appendChild(makeChevronSvg());
                                    l4Head.appendChild(l4Btn);
                                } else {
                                    l4Btn = document.createElement('button');
                                    l4Btn.type = 'button';
                                    l4Btn.className = 'pa-mega-sub3-trigger';
                                    l4Btn.setAttribute('aria-expanded', 'false');
                                    var l4Ico = makeNavIconEl(ch.node);
                                    if(l4Ico) l4Btn.appendChild(l4Ico);
                                    var l4Txt = document.createElement('span');
                                    l4Txt.className = 'pa-mega-card-label';
                                    l4Txt.textContent = ch.node.label;
                                    var l4Meta = document.createElement('span');
                                    l4Meta.className = 'pa-mega-group-meta';
                                    var l4Cnt = document.createElement('span');
                                    l4Cnt.className = 'pa-mega-group-cnt';
                                    l4Cnt.textContent = String(ch.children.length);
                                    l4Meta.appendChild(l4Cnt);
                                    l4Meta.appendChild(makeChevronSvg());
                                    l4Btn.appendChild(l4Txt);
                                    l4Btn.appendChild(l4Meta);
                                    l4Head.appendChild(l4Btn);
                                    bindCrumb(l4Btn, g.node.label + ' › ' + ch.node.label + '  —  ' + ch.children.length + ' item');
                                }
                                var l4Wrap = document.createElement('div');
                                l4Wrap.className = 'pa-mega-subwrap';
                                l4Wrap.setAttribute('aria-hidden', 'true');
                                var l4Inner = document.createElement('div');
                                l4Inner.className = 'pa-mega-subwrap-inner';
                                var l4Ul = document.createElement('ul');
                                l4Ul.className = 'pa-mega-sublist is-level4';
                                ch.children.forEach(function(gg){
                                    var ggLi = document.createElement('li');
                                    if(isNavigableHref(gg.href)){
                                        var ggA = buildAnchorEl('pa-mega-sublink', gg, gg.label);
                                        ggLi.appendChild(ggA);
                                        bindCrumb(ggA, ch.node.label + ' › ' + gg.label + '  —  ' + shortUrlPath(gg.href));
                                    } else {
                                        var ggS = document.createElement('span');
                                        ggS.className = 'pa-mega-sublink';
                                        ggS.textContent = gg.label;
                                        ggLi.appendChild(ggS);
                                    }
                                    l4Ul.appendChild(ggLi);
                                });
                                l4Inner.appendChild(l4Ul);
                                l4Wrap.appendChild(l4Inner);
                                l4Box.appendChild(l4Head);
                                l4Box.appendChild(l4Wrap);
                                bindCollapsibleGroup(l4Box, l4Btn, l4Wrap, subUl, ':scope > li > .pa-mega-sub3-group.is-sub-open', subGroupResets);
                                subLi.appendChild(l4Box);
                            }
                            subUl.appendChild(subLi);
                        });
                        subInner.appendChild(subUl);
                        subWrap.appendChild(subInner);
                        grpBox.appendChild(grpHead);
                        grpBox.appendChild(subWrap);
                        bindCollapsibleGroup(grpBox, grpBtn, subWrap, grid, ':scope > li > .pa-mega-group-card.is-sub-open', subGroupResets);

                        var nIdx = nestedEntries.length;
                        nestedEntries.push({ group: g, box: grpBox, pill: null });
                        grpBox.addEventListener('mouseenter', function(){
                            if(isDesktopSplit()) showDetailGroup(nIdx);
                        });
                        grpBox.addEventListener('focusin', function(){
                            if(isDesktopSplit()) showDetailGroup(nIdx);
                        });
                        if(grpBtn){
                            grpBtn.addEventListener('click', function(){
                                if(isDesktopSplit()) showDetailGroup(nIdx);
                            });
                        }

                        cardLi.appendChild(grpBox);
                    }
                    grid.appendChild(cardLi);
                });

                grid.addEventListener('mouseleave', function(){
                    crumbTxt.textContent = defaultCrumb;
                });

                if(hasNested && nestedEntries.length){
                    var splitBox = document.createElement('div');
                    splitBox.className = 'pa-mega-split';
                    var masterCol = document.createElement('div');
                    masterCol.className = 'pa-mega-master';
                    masterCol.appendChild(grid);

                    detailPane = document.createElement('div');
                    detailPane.className = 'pa-mega-detail';
                    detailPane.setAttribute('aria-label', 'Rincian sub-menu');

                    detailPills = document.createElement('div');
                    detailPills.className = 'pa-mega-detail-pills';
                    nestedEntries.forEach(function(ne, pIdx){
                        var pillBtn = document.createElement('button');
                        pillBtn.type = 'button';
                        pillBtn.className = 'pa-mega-detail-pill';
                        pillBtn.textContent = ne.group.node.label + ' (' + ne.group.children.length + ')';
                        pillBtn.addEventListener('mouseenter', function(){ showDetailGroup(pIdx); });
                        pillBtn.addEventListener('click', function(){ showDetailGroup(pIdx); });
                        ne.pill = pillBtn;
                        detailPills.appendChild(pillBtn);
                    });
                    detailHead = document.createElement('div');
                    detailHead.className = 'pa-mega-detail-head';
                    detailList = document.createElement('ul');
                    detailList.className = 'pa-mega-detail-list';

                    detailPane.appendChild(detailPills);
                    detailPane.appendChild(detailHead);
                    detailPane.appendChild(detailList);
                    splitBox.appendChild(masterCol);
                    splitBox.appendChild(detailPane);
                    bodyLi.appendChild(splitBox);
                    showDetailGroup(0);
                } else {
                    bodyLi.appendChild(grid);
                }

                sub.appendChild(headLi);
                sub.appendChild(bodyLi);
                sub.appendChild(footLi);

                function alignMegaViewport(){
                    if(isInlineBar){
                        sub.style.setProperty('--pa-mega-shift', '0px');
                        return;
                    }
                    sub.style.setProperty('transition', 'none', 'important');
                    sub.style.setProperty('--pa-mega-shift', '0px');
                    try {
                        var rect = sub.getBoundingClientRect();
                        var vw = window.innerWidth || document.documentElement.clientWidth || 1024;
                        var shift = 0;
                        if(rect.left < 16) shift = 16 - rect.left;
                        else if(rect.right > vw - 16) shift = (vw - 16) - rect.right;
                        if(Math.abs(shift) > 1) sub.style.setProperty('--pa-mega-shift', Math.round(shift) + 'px');
                    } catch(err){}
                    void sub.offsetHeight;
                    sub.style.removeProperty('transition');
                }

                var entry = {
                    li: li,
                    trigger: trigger,
                    sub: sub,
                    crumbTxt: crumbTxt,
                    totalCount: totalCount,
                    timer: null,
                    alignViewport: alignMegaViewport,
                    resetSubGroups: function(){
                        subGroupResets.forEach(function(fn){ fn(); });
                        if(hasNested && nestedEntries.length) showDetailGroup(0);
                    }
                };
                megaEntries.push(entry);

                function openThis(){
                    clearTimeout(entry.timer);
                    clearTimeout(megaLingerTimer);
                    closeAllExcept(entry, false);
                    li.classList.remove('is-mega-closed');
                    li.classList.add('is-mega-open');
                    navUl.classList.add('has-mega-active');
                    trigger.setAttribute('aria-expanded', 'true');
                    alignMegaViewport();
                }
                function closeThis(withGuard){
                    clearTimeout(entry.timer);
                    li.classList.remove('is-mega-open');
                    if(withGuard) li.classList.add('is-mega-closed');
                    trigger.setAttribute('aria-expanded', 'false');
                    entry.resetSubGroups();
                    if(!navUl.querySelector(':scope > li.is-mega-open')){
                        clearTimeout(megaLingerTimer);
                        megaLingerTimer = setTimeout(function(){
                            if(!navUl.querySelector(':scope > li.is-mega-open')){
                                navUl.classList.remove('has-mega-active');
                            }
                        }, 160);
                    }
                }

                li.addEventListener('mouseenter', function(){
                    var mobileBp = navUl.classList.contains('pa-shell-menu') ? 960 : 921;
                    if(window.innerWidth <= mobileBp) return;
                    openThis();
                });
                li.addEventListener('focusin', function(){
                    var mobileBp = navUl.classList.contains('pa-shell-menu') ? 960 : 921;
                    if(window.innerWidth <= mobileBp) return;
                    alignMegaViewport();
                });
                li.addEventListener('mouseleave', function(){
                    var mobileBp = navUl.classList.contains('pa-shell-menu') ? 960 : 921;
                    if(window.innerWidth <= mobileBp) return;
                    clearTimeout(entry.timer);
                    entry.timer = setTimeout(function(){
                        closeThis(false);
                        li.classList.remove('is-mega-closed');
                        resetEntry(entry);
                    }, 150);
                });
                trigger.addEventListener('click', function(e){
                    var rawHref = (trigger.getAttribute('href') || '').trim();
                    var mobileBp = navUl.classList.contains('pa-shell-menu') ? 960 : 921;
                    var isMobile = window.innerWidth <= mobileBp;
                    var isNoNav = !rawHref || rawHref.charAt(0) === '#';
                    if(!isNoNav && !isMobile) return;
                    e.preventDefault();
                    if((isMobile || isNoNav) && li.classList.contains('is-mega-open')){
                        closeThis(true);
                        resetEntry(entry);
                    } else {
                        openThis();
                    }
                });
                sub.addEventListener('keydown', function(e){
                    if(e.key === 'Escape'){
                        e.stopPropagation();
                        closeThis(true);
                        resetEntry(entry);
                        trigger.focus();
                    }
                });
            });
        });

        megaEntries.forEach(function(en){
            if(en.alignViewport) en.alignViewport();
        });
        window.addEventListener('resize', function(){
            megaEntries.forEach(function(en){
                if(en.alignViewport){
                    en.alignViewport();
                }
            });
        }, { passive: true });
        document.addEventListener('click', function(e){
            if(!e.target.closest('#ast-hf-menu-1, .pa-shell-menu')){
                megaEntries.forEach(function(en){
                    clearTimeout(en.timer);
                    en.li.classList.remove('is-mega-open');
                    en.trigger.setAttribute('aria-expanded', 'false');
                    resetEntry(en);
                });
                navLists.forEach(function(ul){ ul.classList.remove('has-mega-active'); });
            }
        });
        document.addEventListener('keydown', function(e){
            if(e.key === 'Escape'){
                megaEntries.forEach(function(en){
                    if(en.li.classList.contains('is-mega-open')){
                        clearTimeout(en.timer);
                        en.li.classList.remove('is-mega-open');
                        en.li.classList.add('is-mega-closed');
                        en.trigger.setAttribute('aria-expanded', 'false');
                        resetEntry(en);
                        en.trigger.focus();
                    }
                });
                navLists.forEach(function(ul){ ul.classList.remove('has-mega-active'); });
            }
        });
    });

    safeInit(function initPaMobileMenuUX(){
        var mobLists = document.querySelectorAll('#ast-hf-mobile-menu, .ast-mobile-popup-drawer .main-header-menu, #pa-shell-menu-list');
        if(!mobLists.length) return;
        var hasCmdk = !!document.getElementById('pa-cmdk-dialog');
        var svgNs = 'http://www.w3.org/2000/svg';

        mobLists.forEach(function(ul){
            var host = ul.parentNode;
            if(hasCmdk && host && !host.querySelector(':scope > .pa-mobile-quick-search-wrap')){
                var wrap = document.createElement('div');
                wrap.className = 'pa-mobile-quick-search-wrap';
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'pa-mobile-quick-search';
                btn.setAttribute('aria-label', 'Cari layanan, dokumen, berita');
                var svg = document.createElementNS(svgNs, 'svg');
                svg.setAttribute('width', '16');
                svg.setAttribute('height', '16');
                svg.setAttribute('viewBox', '0 0 24 24');
                svg.setAttribute('fill', 'none');
                svg.setAttribute('stroke', 'currentColor');
                svg.setAttribute('stroke-width', '2.2');
                svg.setAttribute('aria-hidden', 'true');
                var cir = document.createElementNS(svgNs, 'circle');
                cir.setAttribute('cx', '11');
                cir.setAttribute('cy', '11');
                cir.setAttribute('r', '7');
                var pth = document.createElementNS(svgNs, 'path');
                pth.setAttribute('d', 'M21 21l-4.35-4.35');
                svg.appendChild(cir);
                svg.appendChild(pth);
                var lbl = document.createElement('span');
                lbl.textContent = 'Cari layanan, dokumen, berita...';
                btn.appendChild(svg);
                btn.appendChild(lbl);
                btn.addEventListener('click', function(){
                    var openTrig = document.getElementById('pa-cmdk-open');
                    if(openTrig){ openTrig.click(); }
                });
                wrap.appendChild(btn);
                host.insertBefore(wrap, ul);
            }
            if(ul.id === 'pa-shell-menu-list') return;
            ul.querySelectorAll('li.menu-item-has-children > a.menu-link, li.menu-item-has-children > a').forEach(function(a){
                a.addEventListener('click', function(e){
                    var href = (a.getAttribute('href') || '').trim();
                    var tgl = a.parentElement ? a.parentElement.querySelector(':scope > button.ast-menu-toggle') : null;
                    if(tgl && (href === '#' || href.indexOf('#top-') === 0 || href === '')){
                        e.preventDefault();
                        e.stopPropagation();
                        if(e.stopImmediatePropagation) e.stopImmediatePropagation();
                        tgl.click();
                    }
                }, true);
            });
        });
    });

    safeInit(function initPaAutoIframes(){
        var frames = Array.prototype.slice.call(document.querySelectorAll('iframe[data-pa-iframe-auto="1"]'));
        if(!frames.length) return;
        function applyH(fr, val){
            var h = Math.ceil(Number(val) || 0);
            if(h < 180 || h > 4000) return;
            if(Math.abs((fr.offsetHeight || 0) - h) > 2){
                fr.style.height = h + 'px';
            }
        }
        function measureSameOrigin(fr){
            try{
                var doc = fr.contentDocument || (fr.contentWindow && fr.contentWindow.document);
                if(!doc || !doc.documentElement || !doc.body) return false;
                doc.documentElement.style.overflowY = 'hidden';
                doc.body.style.overflowY = 'hidden';
                var h = Math.max(
                    doc.body.scrollHeight || 0,
                    doc.body.offsetHeight || 0,
                    doc.documentElement.offsetHeight || 0
                );
                if(h > 0) applyH(fr, h);
                return doc;
            }catch(e){
                return false;
            }
        }
        function bindFrame(fr){
            var doc = measureSameOrigin(fr);
            if(doc){
                if(fr._paRo){
                    try{ fr._paRo.disconnect(); }catch(_){}
                    fr._paRo = null;
                }
                if('ResizeObserver' in window){
                    try{
                        var ro = new ResizeObserver(function(){ measureSameOrigin(fr); });
                        ro.observe(doc.body);
                        ro.observe(doc.documentElement);
                        fr._paRo = ro;
                    }catch(_){}
                }
                return true;
            }
            try{
                var orig = new URL(fr.getAttribute('src') || '', window.location.href).origin;
                if(orig && orig !== 'null' && fr.contentWindow){
                    fr.contentWindow.postMessage({ type: 'pa-sinova-request-height' }, orig);
                }
            }catch(_){}
            return false;
        }
        window.addEventListener('message', function(e){
            if(!e || !e.source) return;
            var target = null;
            for(var i = 0; i < frames.length; i++){
                if(frames[i].contentWindow === e.source){
                    target = frames[i];
                    break;
                }
            }
            if(!target) return;
            var data = e.data;
            var h = 0;
            if(typeof data === 'string'){
                if(data.indexOf('[iFrameSizer]') === 0){
                    var ms = data.match(/^\[iFrameSizer\][^:]*:(\d+)/);
                    if(ms) h = Number(ms[1]) || 0;
                } else if(data.charAt(0) === '{'){
                    try{ data = JSON.parse(data); }catch(_){ return; }
                } else {
                    return;
                }
            }
            if(!h && data && typeof data === 'object'){
                if(data.type === 'MEASURE' && data.details && Number(data.details.height) > 0){
                    h = Number(data.details.height);
                } else if(data.message === 'height' && Number(data.value) > 0){
                    h = Number(data.value);
                } else if(
                    data.type === 'pa-sinova-iframe-resize'
                    || data.type === 'pa-iframe-height'
                    || data.type === 'iframe-resize'
                    || data.type === 'setHeight'
                    || data.type === 'resize'
                    || data.type === 'embed-size'
                    || (!data.type && (data.paSinova || data.iframeHeight))
                ){
                    h = Number(data.height || data.iframeHeight || 0);
                }
            }
            if(h > 0) applyH(target, h);
        });
        frames.forEach(function(fr){
            fr.addEventListener('load', function(){ bindFrame(fr); });
            bindFrame(fr);
        });
    });

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var rafLock = false;
    var heroHeight = heroEl ? Math.max(360, heroEl.offsetHeight + 180) : 0;
    var docH = 1;
    function updateDocHeight(){
        docH = Math.max(1, root.scrollHeight - window.innerHeight);
    }
    updateDocHeight();
    window.addEventListener('resize', updateDocHeight, { passive: true });
    window.addEventListener('load', updateDocHeight, { passive: true });
    if('ResizeObserver' in window && document.body){
        try{ new ResizeObserver(updateDocHeight).observe(document.body); }catch(e){}
    }

    var mastheadEl = document.getElementById('masthead');
    var brandRowEl = mastheadEl ? mastheadEl.querySelector('#ast-desktop-header .site-header-primary-section-left:not(.pa-nav-menu-section), #ast-desktop-header .ast-above-header-wrap') : null;
    var menuRowEl  = mastheadEl ? mastheadEl.querySelector('#ast-desktop-header .pa-nav-menu-section, #ast-desktop-header .site-header-primary-section-right, #ast-desktop-header .site-header-primary-section-center') : document.querySelector('.pa-shell-navwrap');
    var navStickThreshold = 110;
    function syncStickyNavMetrics(){
        var wpBar = document.getElementById('wpadminbar');
        var wpBarH = (wpBar && wpBar.offsetHeight) ? wpBar.offsetHeight : 0;
        root.style.setProperty('--pa-wpbar-h', wpBarH + 'px');
        var isMaNav = document.body && (document.body.classList.contains('pa-nav-style-ma_centered') || document.body.classList.contains('pa-nav-style-inline_bar'));
        if(mastheadEl && brandRowEl && window.innerWidth > 921 && !isMaNav){
            var bh = Math.round(brandRowEl.getBoundingClientRect().height || brandRowEl.offsetHeight || 0);
            mastheadEl.style.setProperty('--pa-brand-h', bh + 'px');
            var topbarEl = document.querySelector('.pa-shell-topbar');
            var tbH = topbarEl ? (topbarEl.offsetHeight || 0) : 0;
            navStickThreshold = Math.max(40, tbH + bh - 2);
        } else {
            if(mastheadEl) mastheadEl.style.setProperty('--pa-brand-h', '0px');
            var tbOnly = document.querySelector('.pa-shell-topbar');
            navStickThreshold = Math.max(30, tbOnly ? (tbOnly.offsetHeight || 36) : 36);
        }
        var mh = menuRowEl ? Math.round(menuRowEl.getBoundingClientRect().height || menuRowEl.offsetHeight || 56) : 56;
        root.style.setProperty('--pa-sticky-offset', (mh + 16) + 'px');
    }
    syncStickyNavMetrics();
    window.addEventListener('resize', syncStickyNavMetrics, { passive: true });
    window.addEventListener('load', syncStickyNavMetrics, { passive: true });
    if('ResizeObserver' in window && brandRowEl){
        try{ new ResizeObserver(syncStickyNavMetrics).observe(brandRowEl); }catch(e){}
    }

    function applyScrollEffects(){
        rafLock = false;
        var y = window.scrollY || window.pageYOffset || 0;
        if(scrollBar) scrollBar.style.transform = 'scaleX(' + Math.min(1, Math.max(0, y / docH)).toFixed(4) + ')';
        root.classList.toggle('pa-is-scrolled', y > 50);
        root.classList.toggle('pa-nav-stuck', y >= navStickThreshold);
        if(btnTop) btnTop.classList.toggle('is-visible', y > 360);
        var bEl = document.body;
        var allowParallax = bEl && !bEl.classList.contains('pa-scroll-fx-off') && !bEl.classList.contains('pa-scroll-fx-reveal') && window.innerWidth >= 768;
        if(heroEl && allowParallax && !reduceMotion && root.getAttribute('data-pa-nomotion') !== '1' && y <= heroHeight){
            heroEl.style.setProperty('--pa-py', (y * 0.22).toFixed(1) + 'px');
            heroEl.style.setProperty('--pa-py-rev', (-y * 0.14).toFixed(1) + 'px');
            heroEl.style.setProperty('--pa-py-fg', (y * 0.06).toFixed(1) + 'px');
            if(bEl.classList.contains('pa-scroll-fx-parallax')){
                heroEl.style.setProperty('--pa-py-media', (-Math.min(28, y * 0.05)).toFixed(1) + 'px');
            }
        }
    }
    window.addEventListener('scroll', function(){
        if(!rafLock){
            rafLock = true;
            window.requestAnimationFrame(applyScrollEffects);
        }
    }, { passive: true });
    applyScrollEffects();
    if(btnTop){
        btnTop.addEventListener('click', function(){
            window.scrollTo({ top: 0, behavior: (reduceMotion || root.getAttribute('data-pa-nomotion') === '1') ? 'auto' : 'smooth' });
        });
    }

    function pingVisit(){
        if(!window.fetch || !paCfg.visitUrl) return;
        fetch(paCfg.visitUrl, { method: 'POST', credentials: 'same-origin' })
            .then(function(r){ return r.ok ? r.json() : null; })
            .then(function(d){
                if(!d || typeof d.total === 'undefined') return;
                var fmt = function(n){ return Number(n).toLocaleString('id-ID'); };
                ['today','month','total'].forEach(function(k){
                    var f = document.getElementById('pa-vis-' + k);
                    var p = document.getElementById('pa-page-vis-' + k);
                    if(f) f.textContent = fmt(d[k]);
                    if(p) p.textContent = fmt(d[k]);
                });
            }).catch(function(){});
    }
    if('requestIdleCallback' in window){
        window.requestIdleCallback(pingVisit, { timeout: 2500 });
    } else {
        setTimeout(pingVisit, 1200);
    }

    if(menuToggle && menuList){
        menuToggle.addEventListener('click', function(){
            var open = menuList.classList.toggle('is-open');
            if(menuList.parentNode){ menuList.parentNode.classList.toggle('is-menu-open', open); }
            menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    document.querySelectorAll('.pa-starter-survey').forEach(function(panel){
        panel.querySelectorAll('.survey-dot').forEach(function(btn){
            btn.addEventListener('click', function(){
                var idx = btn.getAttribute('data-target');
                panel.querySelectorAll('.survey-dot').forEach(function(b){
                    var on = b === btn;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                panel.querySelectorAll('.survey-slide').forEach(function(s){
                    s.classList.toggle('is-active', s.getAttribute('data-slide') === idx);
                });
            });
        });
    });

    function syncState(){
        var dark = root.getAttribute('data-pa-theme') === 'dark';
        var hi = root.getAttribute('data-pa-contrast') === 'high';
        if(btnDark){ btnDark.setAttribute('aria-pressed', dark ? 'true' : 'false'); btnDark.textContent = dark ? '☀️ Mode Terang' : '🌙 Mode Gelap'; }
        if(btnTopTheme){ btnTopTheme.setAttribute('aria-pressed', dark ? 'true' : 'false'); btnTopTheme.textContent = dark ? '☀️ Mode Terang' : '🌙 Mode Gelap'; }
        if(btnContrast){ btnContrast.setAttribute('aria-pressed', hi ? 'true' : 'false'); }
        if(btnReadable){ btnReadable.setAttribute('aria-pressed', root.getAttribute('data-pa-readable') === '1' ? 'true' : 'false'); }
        if(btnLinks){ btnLinks.setAttribute('aria-pressed', root.getAttribute('data-pa-links') === '1' ? 'true' : 'false'); }
        if(btnGray){ btnGray.setAttribute('aria-pressed', root.getAttribute('data-pa-grayscale') === '1' ? 'true' : 'false'); }
        if(btnNoMotion){ btnNoMotion.setAttribute('aria-pressed', root.getAttribute('data-pa-nomotion') === '1' ? 'true' : 'false'); }
    }
    function toggleDarkMode(){
        var next = root.getAttribute('data-pa-theme') === 'dark' ? '' : 'dark';
        if(next) root.setAttribute('data-pa-theme', next); else root.removeAttribute('data-pa-theme');
        try{ localStorage.setItem('pa_starter_theme', next); }catch(e){}
        syncState();
    }
    function bindFlagToggle(btn, attr, storeKey){
        if(!btn) return;
        btn.addEventListener('click', function(){
            var next = root.getAttribute(attr) === '1' ? '' : '1';
            if(next) root.setAttribute(attr, '1'); else root.removeAttribute(attr);
            try{ localStorage.setItem(storeKey, next); }catch(e){}
            syncState();
        });
    }
    if(btnDark){ btnDark.addEventListener('click', toggleDarkMode); }
    if(btnTopTheme){ btnTopTheme.addEventListener('click', toggleDarkMode); }
    if(btnContrast){
        btnContrast.addEventListener('click', function(){
            var next = root.getAttribute('data-pa-contrast') === 'high' ? '' : 'high';
            if(next) root.setAttribute('data-pa-contrast', next); else root.removeAttribute('data-pa-contrast');
            try{ localStorage.setItem('pa_starter_contrast', next); }catch(e){}
            syncState();
        });
    }
    bindFlagToggle(btnReadable, 'data-pa-readable', 'pa_starter_readable');
    bindFlagToggle(btnLinks, 'data-pa-links', 'pa_starter_links');
    bindFlagToggle(btnGray, 'data-pa-grayscale', 'pa_starter_grayscale');
    bindFlagToggle(btnNoMotion, 'data-pa-nomotion', 'pa_starter_nomotion');

    if(btnUp){
        btnUp.addEventListener('click', function(){
            var cur = parseFloat(getComputedStyle(root).fontSize) || 16;
            var nxt = Math.min(22, cur + 2) + 'px';
            root.style.fontSize = nxt;
            try{ localStorage.setItem('pa_starter_zoom', nxt); }catch(e){}
            updateDocHeight();
        });
    }
    if(btnDown){
        btnDown.addEventListener('click', function(){
            var cur = parseFloat(getComputedStyle(root).fontSize) || 16;
            var nxt = Math.max(12, cur - 2) + 'px';
            root.style.fontSize = nxt;
            try{ localStorage.setItem('pa_starter_zoom', nxt); }catch(e){}
            updateDocHeight();
        });
    }
    var btnSpeakPick = document.getElementById('pa-btn-speak-pick');
    var ttsBar = document.getElementById('pa-tts-bar');
    var ttsPlay = document.getElementById('pa-tts-play');
    var ttsPrev = document.getElementById('pa-tts-prev');
    var ttsNext = document.getElementById('pa-tts-next');
    var ttsRate = document.getElementById('pa-tts-rate');
    var ttsStatus = document.getElementById('pa-tts-status');
    var ttsStop = document.getElementById('pa-tts-stop');
    var ttsState = { queue: [], idx: 0, rate: 1, playing: false, paused: false, pickMode: false, curEl: null };

    function ttsClearHighlight(){
        if(ttsState.curEl){ ttsState.curEl.classList.remove('pa-tts-reading'); ttsState.curEl = null; }
    }
    function ttsPickIdVoice(){
        if(!('speechSynthesis' in window) || !window.speechSynthesis.getVoices) return null;
        var voices = window.speechSynthesis.getVoices() || [];
        for(var i=0;i<voices.length;i++){ if(/^id[-_]/i.test(voices[i].lang || '') || /^id$/i.test(voices[i].lang || '')) return voices[i]; }
        for(var j=0;j<voices.length;j++){ if(/indonesia/i.test(voices[j].name || '')) return voices[j]; }
        for(var k=0;k<voices.length;k++){ if(/^ms[-_]/i.test(voices[k].lang || '')) return voices[k]; }
        return null;
    }
    function ttsStopAll(){
        ttsState.playing = false;
        ttsState.paused = false;
        ttsClearHighlight();
        if('speechSynthesis' in window) try{ window.speechSynthesis.cancel(); }catch(e){}
        if(window.responsiveVoice && window.responsiveVoice.cancel) try{ window.responsiveVoice.cancel(); }catch(e){}
        if(ttsBar) ttsBar.setAttribute('hidden', '');
        if(btnSpeak){ btnSpeak.setAttribute('aria-pressed', 'false'); btnSpeak.textContent = '🔊 Bacakan'; }
        if(ttsPlay) ttsPlay.textContent = '▶ Lanjut';
    }
    function ttsSpeakChunk(i){
        if(!ttsState.playing || i < 0 || i >= ttsState.queue.length){ ttsStopAll(); return; }
        ttsState.idx = i;
        ttsState.paused = false;
        var item = ttsState.queue[i];
        ttsClearHighlight();
        if(item.el){
            ttsState.curEl = item.el;
            item.el.classList.add('pa-tts-reading');
            if(root.getAttribute('data-pa-nomotion') !== '1'){
                try{ item.el.scrollIntoView({ behavior: 'smooth', block: 'center' }); }catch(e){}
            }
        }
        if(ttsBar) ttsBar.removeAttribute('hidden');
        if(ttsStatus) ttsStatus.textContent = 'Paragraf ' + (i + 1) + ' / ' + ttsState.queue.length;
        if(ttsPlay) ttsPlay.textContent = '⏸ Jeda';
        if(btnSpeak){ btnSpeak.setAttribute('aria-pressed', 'true'); btnSpeak.textContent = '⏹ Stop Suara'; }

        if(window.responsiveVoice && typeof window.responsiveVoice.speak === 'function'){
            try{
                window.responsiveVoice.speak(item.text, 'Indonesian Female', {
                    rate: ttsState.rate,
                    onend: function(){ if(ttsState.playing && !ttsState.paused) ttsSpeakChunk(ttsState.idx + 1); }
                });
                return;
            }catch(e){}
        }
        if(!('speechSynthesis' in window)){ ttsStopAll(); return; }
        try{ window.speechSynthesis.cancel(); }catch(e){}
        var utter = new SpeechSynthesisUtterance(item.text);
        var idVoice = ttsPickIdVoice();
        if(idVoice) utter.voice = idVoice;
        utter.lang = 'id-ID';
        utter.rate = ttsState.rate;
        utter.onend = function(){ if(ttsState.playing && !ttsState.paused) ttsSpeakChunk(ttsState.idx + 1); };
        utter.onerror = function(){ if(ttsState.playing && !ttsState.paused) ttsSpeakChunk(ttsState.idx + 1); };
        window.speechSynthesis.speak(utter);
    }
    function ttsBuildQueue(startEl){
        var selText = window.getSelection ? String(window.getSelection()).trim() : '';
        if(!startEl && selText.length > 2){
            return [{ el: null, text: selText.replace(/\s+/g, ' ').slice(0, 1500) }];
        }
        var container = document.querySelector('.pa-inner-main, main, article, .entry-content, .pa-starter-showcase');
        if(!container) return [{ el: null, text: document.title }];
        var nodes = Array.prototype.slice.call(container.querySelectorAll('h1, h2, h3, p, li'));
        var queue = [], startIdx = 0;
        nodes.forEach(function(nd){
            if(nd.closest('nav, .pa-breadcrumb, .pa-fe-admin-shortcut, #pa-tts-bar, #pa-a11y-dock, #pa-a11y-wrap')) return;
            var t = (nd.innerText || nd.textContent || '').replace(/\s+/g, ' ').trim();
            if(t.length < 4) return;
            if(startEl && (nd === startEl || nd.contains(startEl))) startIdx = queue.length;
            queue.push({ el: nd, text: t.slice(0, 1400) });
        });
        if(!queue.length) return [{ el: null, text: (container.textContent || document.title).replace(/\s+/g, ' ').trim().slice(0, 1200) }];
        return queue.slice(startIdx);
    }
    if(btnSpeak){
        btnSpeak.addEventListener('click', function(){
            if(ttsState.playing){ ttsStopAll(); return; }
            ttsState.queue = ttsBuildQueue(null);
            if(!ttsState.queue.length) return;
            ttsState.playing = true;
            ttsSpeakChunk(0);
        });
    }
    if(btnSpeakPick){
        btnSpeakPick.addEventListener('click', function(){
            ttsState.pickMode = !ttsState.pickMode;
            btnSpeakPick.setAttribute('aria-pressed', ttsState.pickMode ? 'true' : 'false');
            if(ttsState.pickMode) root.setAttribute('data-pa-tts-pick', '1'); else root.removeAttribute('data-pa-tts-pick');
        });
    }
    document.addEventListener('click', function(e){
        if(!ttsState.pickMode) return;
        var tgt = e.target.closest('p, h1, h2, h3, li');
        if(!tgt || tgt.closest('#pa-a11y-dock, #pa-a11y-wrap, #pa-tts-bar')) return;
        e.preventDefault();
        ttsState.pickMode = false;
        if(btnSpeakPick) btnSpeakPick.setAttribute('aria-pressed', 'false');
        root.removeAttribute('data-pa-tts-pick');
        ttsState.queue = ttsBuildQueue(tgt);
        if(ttsState.queue.length){ ttsState.playing = true; ttsSpeakChunk(0); }
    }, true);
    if(ttsPlay){
        ttsPlay.addEventListener('click', function(){
            if(!ttsState.playing) return;
            ttsState.paused = !ttsState.paused;
            if(ttsState.paused){
                if('speechSynthesis' in window) try{ window.speechSynthesis.cancel(); }catch(e){}
                if(window.responsiveVoice && window.responsiveVoice.cancel) try{ window.responsiveVoice.cancel(); }catch(e){}
                ttsPlay.textContent = '▶ Lanjut';
                if(ttsStatus) ttsStatus.textContent = 'Dijeda (' + (ttsState.idx + 1) + '/' + ttsState.queue.length + ')';
            } else {
                ttsSpeakChunk(ttsState.idx);
            }
        });
    }
    if(ttsPrev){ ttsPrev.addEventListener('click', function(){ if(ttsState.playing) ttsSpeakChunk(Math.max(0, ttsState.idx - 1)); }); }
    if(ttsNext){ ttsNext.addEventListener('click', function(){ if(ttsState.playing) ttsSpeakChunk(Math.min(ttsState.queue.length - 1, ttsState.idx + 1)); }); }
    if(ttsRate){
        ttsRate.addEventListener('change', function(){
            ttsState.rate = parseFloat(ttsRate.value || '1') || 1;
            if(ttsState.playing && !ttsState.paused) ttsSpeakChunk(ttsState.idx);
        });
    }
    if(ttsStop){ ttsStop.addEventListener('click', ttsStopAll); }
    if(btnReset){
        btnReset.addEventListener('click', function(){
            root.style.fontSize = '';
            ['data-pa-theme','data-pa-contrast','data-pa-readable','data-pa-links','data-pa-grayscale','data-pa-nomotion','data-pa-tts-pick'].forEach(function(a){ root.removeAttribute(a); });
            ttsState.pickMode = false;
            if(btnSpeakPick) btnSpeakPick.setAttribute('aria-pressed', 'false');
            ttsStopAll();
            try{
                ['pa_starter_zoom','pa_starter_theme','pa_starter_contrast','pa_starter_readable','pa_starter_links','pa_starter_grayscale','pa_starter_nomotion'].forEach(function(k){ localStorage.removeItem(k); });
            }catch(e){}
            syncState();
            updateDocHeight();
        });
    }
    syncState();

    // Filter Tab Pegawai (ARIA + Keyboard) + Pencarian Langsung & Tabel Data Operasional
    var pegBoard = document.getElementById('pa-pegawai-board');
    if(pegBoard){
        var pegTabs = Array.prototype.slice.call(pegBoard.querySelectorAll('.pa-ops-tab'));
        var pegStatus = document.getElementById('pa-pegawai-status');
        var pegSearch = document.getElementById('pa-pegawai-search');
        var pegEmpty = document.getElementById('pa-pegawai-empty');
        var activePegGroup = 'semua';
        var activePegLabel = 'Semua';

        function applyPegFilter(){
            var q = pegSearch ? (pegSearch.value || '').trim().toLowerCase() : '';
            var shown = 0;
            pegBoard.querySelectorAll('.pa-pegawai-card').forEach(function(c){
                var g = (c.getAttribute('data-group') || '').toLowerCase();
                var hay = (c.getAttribute('data-search') || c.textContent || '').toLowerCase();
                var matchGrp = (activePegGroup === 'semua') || (g.indexOf(activePegGroup) !== -1);
                var matchQ = !q || (hay.indexOf(q) !== -1);
                var hide = !(matchGrp && matchQ);
                c.classList.toggle('is-hidden', hide);
                if(!hide) shown++;
            });
            if(pegEmpty){ pegEmpty.hidden = (shown > 0); }
            if(pegStatus){ pegStatus.textContent = 'Menampilkan ' + shown + ' profil pegawai pada kelompok ' + activePegLabel; }
        }
        function activatePegTab(tab){
            activePegGroup = (tab.getAttribute('data-pegawai-filter') || 'Semua').toLowerCase();
            activePegLabel = (tab.getAttribute('data-pegawai-label') || tab.getAttribute('data-pegawai-filter') || 'Semua');
            pegTabs.forEach(function(t){
                var on = t === tab;
                t.classList.toggle('is-active', on);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
                t.setAttribute('tabindex', on ? '0' : '-1');
            });
            applyPegFilter();
        }
        pegTabs.forEach(function(tab, idx){
            tab.addEventListener('click', function(){ activatePegTab(tab); });
            tab.addEventListener('keydown', function(e){
                var next = -1;
                if(e.key === 'ArrowRight') next = (idx + 1) % pegTabs.length;
                else if(e.key === 'ArrowLeft') next = (idx - 1 + pegTabs.length) % pegTabs.length;
                else if(e.key === 'Home') next = 0;
                else if(e.key === 'End') next = pegTabs.length - 1;
                if(next !== -1){
                    e.preventDefault();
                    activatePegTab(pegTabs[next]);
                    pegTabs[next].focus();
                }
            });
        });
        if(pegSearch){
            pegSearch.addEventListener('input', applyPegFilter);
        }
    }
    document.querySelectorAll('.pa-ops-search[data-ops-table]').forEach(function(inp){
        inp.addEventListener('input', function(){
            var tbl = document.getElementById(inp.getAttribute('data-ops-table'));
            if(!tbl) return;
            var q = (inp.value || '').trim().toLowerCase();
            tbl.querySelectorAll('tbody tr').forEach(function(tr){
                tr.style.display = (!q || (tr.textContent || '').toLowerCase().indexOf(q) !== -1) ? '' : 'none';
            });
        });
    });

    document.querySelectorAll('.pa-yur-map-card').forEach(function(card){
        var tabBtns = Array.prototype.slice.call(card.querySelectorAll('[data-yur-map-tab]'));
        var panes   = Array.prototype.slice.call(card.querySelectorAll('[data-yur-map-pane]'));
        if(!tabBtns.length || !panes.length) return;
        tabBtns.forEach(function(btn){
            btn.addEventListener('click', function(){
                var target = btn.getAttribute('data-yur-map-tab');
                tabBtns.forEach(function(b){
                    var on = (b === btn);
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                panes.forEach(function(p){
                    if(p.getAttribute('data-yur-map-pane') === target){
                        p.removeAttribute('hidden');
                    } else {
                        p.setAttribute('hidden', 'hidden');
                    }
                });
            });
        });
    });

    document.querySelectorAll('.pa-yur-wrap[data-yur-widget]').forEach(function(wrap){
        var tbl       = wrap.querySelector('#pa-table-yurisdiksi');
        var searchInp = wrap.querySelector('.pa-yur-search[data-yur-search]');
        var summaryEl = wrap.querySelector('.pa-yur-summary');
        var radBtns   = Array.prototype.slice.call(wrap.querySelectorAll('.pa-yur-rad-btn'));
        var emptyBody = tbl ? tbl.querySelector('tbody.pa-yur-empty-state') : null;
        if(!tbl) return;

        var groups = Array.prototype.slice.call(tbl.querySelectorAll('tbody.pa-yur-group')).map(function(tbody){
            return {
                tbody: tbody,
                noCell: tbody.querySelector('.pa-yur-no-cell'),
                kecCell: tbody.querySelector('.pa-yur-kec-cell'),
                kecHay: (tbody.getAttribute('data-kec-search') || '').toLowerCase(),
                rows: Array.prototype.slice.call(tbody.querySelectorAll('tr.pa-yur-row'))
            };
        });
        if(!groups.length) return;

        var activeRad = '';

        function applyYurFilter(){
            var q = searchInp ? (searchInp.value || '').trim().toLowerCase() : '';
            var visGroups = 0;
            var visDesa   = 0;

            groups.forEach(function(g){
                var kecMatchesQ = q !== '' && g.kecHay.indexOf(q) !== -1;
                var visRows = [];

                g.rows.forEach(function(tr){
                    var rowRad = (tr.getAttribute('data-rad') || '').toLowerCase();
                    var radOk  = !activeRad || rowRad === activeRad;
                    var rowHay = (tr.textContent || '').toLowerCase() + ' ' + g.kecHay;
                    var qOk    = !q || kecMatchesQ || rowHay.indexOf(q) !== -1;
                    var show   = radOk && qOk;
                    if(show){
                        tr.removeAttribute('hidden');
                        visRows.push(tr);
                    } else {
                        tr.setAttribute('hidden', 'hidden');
                    }
                });

                if(!visRows.length){
                    g.tbody.setAttribute('hidden', 'hidden');
                    return;
                }

                g.tbody.removeAttribute('hidden');
                visGroups += 1;

                var firstVis = visRows[0];
                if(g.kecCell && firstVis){
                    if(g.kecCell.parentElement !== firstVis){
                        firstVis.insertBefore(g.kecCell, firstVis.firstChild);
                    }
                    g.kecCell.rowSpan = visRows.length;
                }
                if(g.noCell && firstVis){
                    if(g.noCell.parentElement !== firstVis){
                        firstVis.insertBefore(g.noCell, g.kecCell || firstVis.firstChild);
                    }
                    g.noCell.rowSpan = visRows.length;
                    g.noCell.textContent = String(visGroups);
                }

                visRows.forEach(function(tr){
                    var c = parseInt(tr.getAttribute('data-desa-count') || '0', 10);
                    visDesa += (isNaN(c) || c <= 0) ? 1 : c;
                });
            });

            if(emptyBody){
                if(visGroups === 0) emptyBody.removeAttribute('hidden');
                else emptyBody.setAttribute('hidden', 'hidden');
            }
            if(summaryEl){
                if(!q && !activeRad){
                    var totK = summaryEl.getAttribute('data-total-kec') || String(groups.length);
                    var totD = summaryEl.getAttribute('data-total-desa') || String(visDesa);
                    summaryEl.textContent = totK + ' Kecamatan · ' + totD + ' Kel./Desa';
                } else {
                    summaryEl.textContent = visGroups + ' Kecamatan · ' + visDesa + ' Kel./Desa';
                }
            }
        }

        if(searchInp){
            searchInp.addEventListener('input', applyYurFilter);
        }
        radBtns.forEach(function(btn){
            btn.addEventListener('click', function(){
                activeRad = (btn.getAttribute('data-rad-filter') || '').toLowerCase();
                radBtns.forEach(function(b){
                    var on = (b === btn);
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                applyYurFilter();
            });
        });
    });

    function safeHref(u){
        var s = String(u || '').trim();
        return /^(\/(?!\/)|https?:\/\/)/i.test(s) ? s : '#';
    }

    // Hydrate Official RSS Feeds via DOM API (Trusted Types Safe)
    function makeFeedLi(it, phIco){
        var li = document.createElement('li');
        li.className = 'pa-feed-item';
        var a = document.createElement('a');
        a.setAttribute('href', safeHref(it.link || it.url));
        a.setAttribute('target', '_blank');
        a.setAttribute('rel', 'noopener noreferrer');
        if(it.title) a.setAttribute('title', it.title);
        var th = document.createElement('span');
        if(it.thumb && safeHref(it.thumb) !== '#'){
            th.className = 'pa-feed-thumb has-img';
            var fb = document.createElement('span');
            fb.className = 'pa-feed-thumb-fb';
            fb.setAttribute('aria-hidden', 'true');
            fb.textContent = phIco || '📰';
            var im = document.createElement('img');
            im.setAttribute('src', safeHref(it.thumb));
            im.setAttribute('alt', '');
            im.setAttribute('loading', 'lazy');
            im.setAttribute('decoding', 'async');
            im.setAttribute('referrerpolicy', 'no-referrer');
            im.addEventListener('load', function(){ fb.hidden = true; }, { once: true });
            im.addEventListener('error', function(){ im.hidden = true; fb.hidden = false; }, { once: true });
            th.appendChild(fb);
            th.appendChild(im);
        } else {
            th.className = 'pa-feed-thumb pa-feed-thumb-ph';
            th.setAttribute('aria-hidden', 'true');
            th.textContent = phIco || '📰';
        }
        a.appendChild(th);
        var contentSpan = document.createElement('span');
        contentSpan.className = 'pa-feed-content';
        var dtTxt = it.date_label || it.date || '';
        if(dtTxt){
            var dt = document.createElement('span');
            dt.className = 'pa-feed-date';
            dt.textContent = String(dtTxt).replace(/\s+\d{4}$/, '').trim();
            contentSpan.appendChild(dt);
        }
        var ttl = document.createElement('span');
        ttl.className = 'pa-feed-title';
        ttl.textContent = it.title || '';
        contentSpan.appendChild(ttl);
        a.appendChild(contentSpan);
        var ext = document.createElement('span');
        ext.className = 'pa-feed-ext';
        ext.setAttribute('aria-hidden', 'true');
        ext.textContent = '↗';
        a.appendChild(ext);
        li.appendChild(a);
        return li;
    }
    function makeSmartCoverDom(it, agencyKey, phLbl){
        var sc = document.createElement('div');
        sc.className = 'pa-smart-cover is-' + (agencyKey || 'satker');
        sc.setAttribute('aria-hidden', 'true');
        var seal = document.createElement('span');
        seal.className = 'pa-sc-seal';
        var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('width', '20');
        svg.setAttribute('height', '20');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '1.8');
        ['M12 3v18','M5 7h14','M3 14l2-7 2 7a2.5 2.5 0 0 1-4 0z','M17 14l2-7 2 7a2.5 2.5 0 0 1-4 0z','M8 21h8'].forEach(function(dStr){
            var p = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            p.setAttribute('d', dStr);
            svg.appendChild(p);
        });
        seal.appendChild(svg);
        var body = document.createElement('div');
        body.className = 'pa-sc-body';
        var kicker = document.createElement('span');
        kicker.className = 'pa-sc-kicker';
        kicker.textContent = (it && it.category) ? String(it.category).toUpperCase() : 'PENGUMUMAN RESMI';
        var st = document.createElement('strong');
        st.className = 'pa-sc-title';
        st.textContent = (it && it.title) ? it.title : (phLbl || 'Pengumuman Resmi');
        var org = document.createElement('span');
        org.className = 'pa-sc-org';
        org.textContent = phLbl || '';
        body.appendChild(kicker);
        body.appendChild(st);
        body.appendChild(org);
        sc.appendChild(seal);
        sc.appendChild(body);
        return sc;
    }
    function makeSpotEl(it, phIco, phLbl, agencyKey){
        var art = document.createElement('article');
        art.className = 'pa-ann-spotlight';
        var a = document.createElement('a');
        a.setAttribute('href', safeHref(it.link || it.url));
        a.setAttribute('target', '_blank');
        a.setAttribute('rel', 'noopener noreferrer');
        if(it.title) a.setAttribute('title', it.title);
        var med = document.createElement('div');
        var hasTh = it.thumb && safeHref(it.thumb) !== '#';
        med.className = 'pa-ann-spot-media' + (hasTh ? '' : ' is-placeholder');
        var coverNode = makeSmartCoverDom(it, agencyKey || 'satker', phLbl);
        if(hasTh){
            var fbWrap = document.createElement('div');
            fbWrap.className = 'pa-ann-spot-fb';
            fbWrap.setAttribute('aria-hidden', 'true');
            fbWrap.appendChild(coverNode);
            med.appendChild(fbWrap);
            var im = document.createElement('img');
            im.className = 'pa-ann-spot-img';
            im.setAttribute('src', safeHref(it.thumb));
            im.setAttribute('alt', '');
            im.setAttribute('loading', 'lazy');
            im.setAttribute('decoding', 'async');
            im.setAttribute('referrerpolicy', 'no-referrer');
            im.addEventListener('load', function(){
                im.classList.add('is-loaded');
                fbWrap.hidden = true;
            }, { once: true });
            im.addEventListener('error', function(){
                im.hidden = true;
                fbWrap.hidden = false;
            }, { once: true });
            med.appendChild(im);
        } else {
            med.appendChild(coverNode);
        }
        var bdg = document.createElement('span');
        bdg.className = 'pa-ann-spot-badge';
        var dtTxt = it.date_label || it.date || '';
        bdg.textContent = 'TERBARU' + (dtTxt ? ' · ' + dtTxt : '');
        med.appendChild(bdg);
        var body = document.createElement('div');
        body.className = 'pa-ann-spot-body';
        var ttl = document.createElement('strong');
        ttl.className = 'pa-ann-spot-title';
        ttl.textContent = it.title || '';
        body.appendChild(ttl);
        if(it.excerpt){
            var ex = document.createElement('p');
            ex.className = 'pa-ann-spot-ex';
            ex.textContent = it.excerpt;
            body.appendChild(ex);
        }
        a.appendChild(med);
        a.appendChild(body);
        art.appendChild(a);
        return art;
    }

    safeInit(function(){
    var feedSec = document.querySelector('.pa-feeds-section[data-pa-feeds-hydrate="1"]');
    var annSecs = document.querySelectorAll('[data-pa-ann-hydrate="1"]');
    if((feedSec || annSecs.length) && window.fetch && paCfg.feedsUrl){
        fetch(paCfg.feedsUrl, { credentials: 'same-origin' })
            .then(function(r){ return r.ok ? r.json() : null; })
            .then(function(d){
                if(!d) return;
                if(feedSec){
                    var fLimit = parseInt(feedSec.getAttribute('data-pa-feeds-limit') || '4', 10) || 4;
                    function paintFull(spotId, listId, arr, phIco, phLbl, agencyKey){
                        if(!Array.isArray(arr) || !arr.length) return;
                        var sp = document.getElementById(spotId);
                        if(sp) sp.replaceChildren(makeSpotEl(arr[0], phIco, phLbl, agencyKey));
                        var ul = document.getElementById(listId);
                        if(ul){
                            var frag = document.createDocumentFragment();
                            arr.slice(1, fLimit).forEach(function(it){ frag.appendChild(makeFeedLi(it, phIco)); });
                            ul.replaceChildren(frag);
                        }
                    }
                    paintFull('pa-feed-spot-ma', 'pa-feed-list-ma', d.ma, '⚖', 'Mahkamah Agung RI', 'ma');
                    paintFull('pa-feed-spot-badilag', 'pa-feed-list-badilag', d.badilag, '🏛', 'Ditjen Badilag MA RI', 'badilag');
                }
                if(annSecs.length){
                    annSecs.forEach(function(annSec){
                        var aLimit = parseInt(annSec.getAttribute('data-pa-feeds-limit') || '5', 10) || 5;
                        function paintCompact(key, arr, phIco, phLbl){
                            if(!Array.isArray(arr) || !arr.length) return;
                            var sp = annSec.querySelector('[data-pa-ann-spot="' + key + '"]');
                            if(sp){
                                var nextSpot = makeSpotEl(arr[0], phIco, phLbl, key);
                                nextSpot.setAttribute('data-pa-ann-spot', key);
                                if(sp.tagName === 'ARTICLE') sp.replaceWith(nextSpot);
                                else sp.replaceChildren(nextSpot);
                            }
                            var ul = annSec.querySelector('[data-pa-ann-list="' + key + '"]');
                            if(ul){
                                var frag = document.createDocumentFragment();
                                arr.slice(1, aLimit).forEach(function(it){ frag.appendChild(makeFeedLi(it, phIco)); });
                                ul.replaceChildren(frag);
                            }
                        }
                        paintCompact('ma', d.ma, '⚖', 'Mahkamah Agung RI');
                        paintCompact('badilag', d.badilag, '🏛', 'Ditjen Badilag MA RI');
                        if(Array.isArray(d.pta) && d.pta.length){
                            paintCompact('pta', d.pta, '⚖', d.pta_label || 'PTA');
                        }
                    });
                }
            }).catch(function(){});
    }
    });

    // Hydrate Direktori Putusan Satker RSS via DOM API (Trusted Types Safe)
    var dirputSecs = document.querySelectorAll('.pa-dirput-card[data-pa-dirput-hydrate="1"]');
    if(dirputSecs.length && window.fetch && paCfg.dirputUrl){
        fetch(paCfg.dirputUrl, { credentials: 'same-origin' })
            .then(function(r){ return r.ok ? r.json() : null; })
            .then(function(d){
                if(!d || !Array.isArray(d.items) || !d.items.length) return;
                dirputSecs.forEach(function(sec){
                    if (sec.getAttribute('data-pa-dirput-source') !== d.source_key) return;
                    var box = sec.querySelector('[data-pa-dirput-list]');
                    if(!box) return;
                    var lim = parseInt(sec.getAttribute('data-pa-dirput-limit') || '6', 10) || 6;
                    var frag = document.createDocumentFragment();
                    d.items.slice(0, lim).forEach(function(it){
                        var li = document.createElement('li');
                        li.className = 'pa-dirput-item';
                        var a = document.createElement('a');
                        a.setAttribute('href', safeHref(it.link));
                        a.setAttribute('target', '_blank');
                        a.setAttribute('rel', 'noopener noreferrer');
                        var main = document.createElement('div');
                        main.className = 'pa-dirput-row-main';
                        var meta = document.createElement('div');
                        meta.className = 'pa-dirput-row-meta';
                        var bdg = document.createElement('span');
                        bdg.className = 'pa-dirput-badge';
                        bdg.textContent = it.badge || 'PUTUSAN';
                        var dt = document.createElement('span');
                        dt.className = 'pa-dirput-date';
                        dt.textContent = it.date_label || 'Putusan';
                        meta.appendChild(bdg);
                        meta.appendChild(dt);
                        var ttl = document.createElement('strong');
                        ttl.className = 'pa-dirput-title';
                        ttl.textContent = it.title || '';
                        main.appendChild(meta);
                        main.appendChild(ttl);
                        if(it.excerpt){
                            var ex = document.createElement('p');
                            ex.className = 'pa-dirput-ex';
                            ex.textContent = it.excerpt;
                            main.appendChild(ex);
                        }
                        var cta = document.createElement('span');
                        cta.className = 'pa-dirput-cta';
                        cta.textContent = it.cta || 'Buka Salinan ↗';
                        a.appendChild(main);
                        a.appendChild(cta);
                        li.appendChild(a);
                        frag.appendChild(li);
                    });
                    box.replaceChildren(frag);
                });
            }).catch(function(){});
    }

    // Command Palette Ctrl+K (Trusted Types Safe)
    var cmdDlg = document.getElementById('pa-cmdk-dialog');
    var cmdForm = document.getElementById('pa-cmdk-form');
    var cmdInput = document.getElementById('pa-cmdk-input');
    var cmdRes = document.getElementById('pa-cmdk-results');
    var cmdClose = document.getElementById('pa-cmdk-close');
    var cmdTimer = null;
    var quickUrl = paCfg.quickUrl || '';

    function getMenuMatches(q){
        var needle = (q || '').trim().toLowerCase();
        if(!needle) return [];
        var matches = [];
        var seen = {};
        document.querySelectorAll('#ast-hf-menu-1 a, .pa-shell-menu a').forEach(function(a){
            var href = a.getAttribute('href') || '';
            if(!href || href === '#' || href.indexOf('#') === 0) return;
            var lbl = a.querySelector('.pa-mega-card-label');
            var text = (lbl ? lbl.textContent : a.textContent || '').replace(/[▾→\s]+/g, ' ').trim();
            if(!text || text.toLowerCase().indexOf(needle) === -1) return;
            var k = text.toLowerCase() + '|' + href;
            if(seen[k]) return;
            seen[k] = true;
            matches.push({ type: 'menu', badge: 'Menu', title: text, url: href, desc: 'Navigasi Portal' });
        });
        return matches.slice(0, 6);
    }

    function renderCmdItems(list){
        if(!cmdRes) return;
        if(!list || !list.length){
            var empty = document.createElement('div');
            empty.className = 'pa-cmdk-empty';
            empty.textContent = 'Tidak ditemukan hasil instan. Tekan Enter untuk mencari seluruh artikel & halaman.';
            cmdRes.replaceChildren(empty);
            return;
        }
        var frag = document.createDocumentFragment();
        list.forEach(function(it){
            var a = document.createElement('a');
            a.className = 'pa-cmdk-item';
            var href = safeHref(it.url);
            a.setAttribute('href', href);
            if(it.type === 'doc' && /^https?:\/\//i.test(href)){
                a.setAttribute('target', '_blank');
                a.setAttribute('rel', 'noopener noreferrer');
            }
            var box = document.createElement('div');
            var strong = document.createElement('strong');
            strong.textContent = it.title || '';
            var small = document.createElement('small');
            small.textContent = it.desc || '';
            box.appendChild(strong);
            box.appendChild(small);
            var badge = document.createElement('span');
            badge.className = 'pa-cmdk-badge';
            badge.textContent = it.badge || it.type || 'Halaman';
            a.appendChild(box);
            a.appendChild(badge);
            frag.appendChild(a);
        });
        cmdRes.replaceChildren(frag);
    }
    function fetchCmd(q){
        var menuHits = getMenuMatches(q);
        if(menuHits.length){
            renderCmdItems(menuHits);
        }
        if(!window.fetch) return;
        fetch(quickUrl + (quickUrl.indexOf('?') !== -1 ? '&' : '?') + 'q=' + encodeURIComponent(q || ''), { credentials: 'same-origin' })
            .then(function(r){ return r.ok ? r.json() : null; })
            .then(function(d){
                var apiItems = (d && Array.isArray(d.items)) ? d.items : [];
                var merged = [];
                var seen = {};
                menuHits.concat(apiItems).forEach(function(it){
                    var k = String(it.title || '').toLowerCase() + '|' + String(it.url || '');
                    if(seen[k]) return;
                    seen[k] = true;
                    merged.push(it);
                });
                renderCmdItems(merged.slice(0, 14));
            })
            .catch(function(){ if(menuHits.length) renderCmdItems(menuHits); });
    }
    function openCmd(){
        if(!cmdDlg || typeof cmdDlg.showModal !== 'function') return;
        if(!cmdDlg.open) cmdDlg.showModal();
        if(cmdInput){
            cmdInput.focus();
            fetchCmd(cmdInput.value || '');
        }
    }
    if(cmdForm && cmdInput){
        cmdForm.addEventListener('submit', function(e){
            if(!(cmdInput.value || '').trim()){
                e.preventDefault();
                cmdInput.focus();
            }
        });
    }
    document.querySelectorAll('#pa-cmdk-open, .pa-nav-ma-search-btn').forEach(function(b){ b.addEventListener('click', openCmd); });
    if(cmdClose && cmdDlg){ cmdClose.addEventListener('click', function(){ cmdDlg.close(); }); }
    if(cmdDlg){
        cmdDlg.addEventListener('click', function(e){ if(e.target === cmdDlg) cmdDlg.close(); });
    }
    if(cmdInput){
        cmdInput.addEventListener('input', function(){
            clearTimeout(cmdTimer);
            cmdTimer = setTimeout(function(){ fetchCmd(cmdInput.value || ''); }, 180);
        });
    }
    safeInit(function(){
    document.querySelectorAll('[data-pa-hero-slider]').forEach(function(slider){
        var slides = Array.prototype.slice.call(slider.querySelectorAll('[data-hs-slide]'));
        var dots = Array.prototype.slice.call(slider.querySelectorAll('[data-hs-to]'));
        if(slides.length < 2) return;
        var cur = 0;
        function showSlide(i){
            cur = (i + slides.length) % slides.length;
            slides.forEach(function(s, idx){
                var on = (idx === cur);
                s.classList.toggle('is-active', on);
                s.setAttribute('aria-hidden', on ? 'false' : 'true');
                if(on) s.removeAttribute('hidden'); else s.setAttribute('hidden', '');
            });
            dots.forEach(function(d, idx){
                var on = (idx === cur);
                d.classList.toggle('is-active', on);
                d.setAttribute('aria-pressed', on ? 'true' : 'false');
                if(on) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current');
            });
            var kNode = slider.querySelector('[data-pa-hp-kicker]');
            if(kNode && slides[cur]){
                var nk = slides[cur].getAttribute('data-hs-kicker') || '';
                if(nk) kNode.textContent = nk;
            }
            var pFill = slider.querySelector('.pa-hp-prog-fill');
            if(pFill){
                pFill.style.animation = 'none';
                void pFill.offsetWidth;
                pFill.style.animation = '';
            }
        }
        slider.querySelectorAll('[data-hs-dir]').forEach(function(btn){
            btn.addEventListener('click', function(){ showSlide(cur + (parseInt(btn.getAttribute('data-hs-dir'), 10) || 1)); });
        });
        dots.forEach(function(d){
            d.addEventListener('click', function(){ showSlide(parseInt(d.getAttribute('data-hs-to'), 10) || 0); });
        });
        slider.addEventListener('keydown', function(e){
            if(e.key === 'ArrowLeft'){ e.preventDefault(); showSlide(cur - 1); }
            else if(e.key === 'ArrowRight'){ e.preventDefault(); showSlide(cur + 1); }
        });
        var touchStartX = 0;
        slider.addEventListener('touchstart', function(e){
            if(e.changedTouches && e.changedTouches[0]) touchStartX = e.changedTouches[0].clientX;
        }, { passive: true });
        slider.addEventListener('touchend', function(e){
            if(!e.changedTouches || !e.changedTouches[0]) return;
            var dx = e.changedTouches[0].clientX - touchStartX;
            if(Math.abs(dx) > 42) showSlide(cur + (dx < 0 ? 1 : -1));
        }, { passive: true });
        var autoSec = parseInt(slider.getAttribute('data-autoplay') || '0', 10) || 0;
        var reduceM = (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) || document.documentElement.getAttribute('data-pa-nomotion') === '1';
        if(autoSec > 0 && !reduceM){
            var slPaused = false;
            var slOffscreen = false;
            slider.addEventListener('mouseenter', function(){ slPaused = true; });
            slider.addEventListener('mouseleave', function(){ slPaused = false; });
            slider.addEventListener('focusin', function(){ slPaused = true; });
            slider.addEventListener('focusout', function(){ slPaused = false; });
            if('IntersectionObserver' in window){
                var slIo = new IntersectionObserver(function(entries){
                    entries.forEach(function(en){ slOffscreen = !en.isIntersecting; });
                }, { threshold: 0.1 });
                slIo.observe(slider);
            }
            setInterval(function(){ if(!slPaused && !slOffscreen && !document.hidden) showSlide(cur + 1); }, autoSec * 1000);
        }
    });
    });

    safeInit(function(){
    var tickerBars = document.querySelectorAll('.pa-ticker-bar');
    document.querySelectorAll('.pa-ticker-ctrl').forEach(function(btn){
        btn.addEventListener('click', function(){
            var bar = btn.closest('.pa-ticker-bar');
            if(!bar) return;
            var paused = bar.classList.toggle('is-paused');
            btn.setAttribute('aria-pressed', paused ? 'true' : 'false');
            btn.setAttribute('aria-label', paused ? 'Jalankan teks berjalan' : 'Jeda teks berjalan');
            btn.textContent = paused ? '▶' : '⏸';
        });
    });
    if(tickerBars.length && 'IntersectionObserver' in window){
        var tickIo = new IntersectionObserver(function(entries){
            entries.forEach(function(en){
                en.target.classList.toggle('is-auto-paused', !en.isIntersecting);
            });
        }, { threshold: 0.01 });
        tickerBars.forEach(function(bar){ tickIo.observe(bar); });
    }
    if(tickerBars.length){
        document.addEventListener('visibilitychange', function(){
            var hidden = document.hidden;
            tickerBars.forEach(function(bar){
                bar.classList.toggle('is-auto-paused', hidden);
            });
        });
    }

    var pegDlg = document.getElementById('pa-pegawai-dlg');
    function openPegDetailFromBtn(btn){
        if(!pegDlg || typeof pegDlg.showModal !== 'function' || !btn) return;
        var raw = btn.getAttribute('data-peg-detail') || '{}';
        var info;
        try { info = JSON.parse(raw); } catch(err) { return; }
        var titleEl = document.getElementById('pa-peg-dlg-name');
        var bodyEl = document.getElementById('pa-peg-dlg-body');
        if(!titleEl || !bodyEl) return;
        titleEl.textContent = info.name || 'Profil Pegawai';
        bodyEl.replaceChildren();

        var top = document.createElement('div');
        top.className = 'pa-peg-dlg-row';
        if(info.photo){
            var img = document.createElement('img');
            img.className = 'pa-peg-dlg-avatar is-zoomable';
            img.src = info.photo;
            img.alt = info.name || '';
            img.tabIndex = 0;
            img.setAttribute('role', 'button');
            img.setAttribute('title', 'Klik untuk memperbesar foto');
            img.setAttribute('aria-label', 'Perbesar foto ' + (info.name || 'pegawai'));
            img.setAttribute('referrerpolicy', 'no-referrer');
            var openAvatarZoom = function(){
                var lb = document.getElementById('pa-kd-lightbox-dlg');
                var lbIm = document.getElementById('pa-kd-lb-img');
                var lbCp = document.getElementById('pa-kd-lb-cap');
                if(!lb || !lbIm) return;
                lbIm.setAttribute('src', safeHref(info.photo_full || info.photo));
                lbIm.setAttribute('alt', info.name || '');
                if(lbCp) lbCp.textContent = [info.name || '', info.role || ''].filter(Boolean).join(' — ');
                if(!lb.open && typeof lb.showModal === 'function') lb.showModal();
            };
            img.addEventListener('click', openAvatarZoom);
            img.addEventListener('keydown', function(ev){
                if(ev.key === 'Enter' || ev.key === ' '){
                    ev.preventDefault();
                    openAvatarZoom();
                }
            });
            top.appendChild(img);
        } else {
            var av = document.createElement('span');
            av.className = 'pa-peg-dlg-avatar';
            av.textContent = info.init || 'PA';
            top.appendChild(av);
        }
        var sum = document.createElement('div');
        var rEl = document.createElement('strong');
        rEl.textContent = info.role || '-';
        var gEl = document.createElement('div');
        gEl.style.fontSize = '12px';
        gEl.style.opacity = '0.82';
        gEl.textContent = (info.group || 'Aparatur') + (info.satker ? (' · ' + info.satker) : '');
        sum.appendChild(rEl); sum.appendChild(gEl);
        top.appendChild(sum);
        bodyEl.appendChild(top);

        var dl = document.createElement('dl');
        dl.className = 'pa-peg-dlg-kv';
        var ttlBirth = [info.tempat_lahir || '', info.tgl_lahir || ''].filter(Boolean).join(', ');
        [
            ['NIP', info.nip, false],
            ['Pangkat / Gol', info.gol, false],
            ['TMT Jabatan', info.tmt, false],
            ['Tempat, Tgl Lahir', ttlBirth, false],
            ['Pendidikan', info.edu, false],
            ['Riwayat Pendidikan', info.r_edu, true],
            ['Riwayat Jabatan', info.r_jab, true]
        ].forEach(function(entry){
            if(!entry[1]) return;
            var dt = document.createElement('dt'); dt.textContent = entry[0];
            var dd = document.createElement('dd');
            var rawVal = String(entry[1]);
            var lines = entry[2] ? rawVal.split(/\r?\n+/).map(function(s){ return s.trim(); }).filter(Boolean) : [];
            if(lines.length > 1){
                var ol = document.createElement('ol');
                ol.className = 'pa-peg-dlg-ol';
                lines.forEach(function(line){
                    var li = document.createElement('li');
                    li.textContent = line;
                    ol.appendChild(li);
                });
                dd.appendChild(ol);
            } else {
                dd.textContent = rawVal;
            }
            dl.appendChild(dt); dl.appendChild(dd);
        });
        if(Array.isArray(info.lhkpn) && info.lhkpn.length){
            var lDt = document.createElement('dt'); lDt.textContent = 'Kepatuhan LHKPN';
            var lDd = document.createElement('dd');
            info.lhkpn.slice(0, 6).forEach(function(item){
                var pill = document.createElement('span');
                pill.className = 'pa-peg-lhkpn-pill';
                pill.style.marginRight = '6px';
                pill.style.marginBottom = '4px';
                pill.textContent = typeof item === 'string' ? item : ((item && (item.tahun || item.tanggal || item.jenis)) ? [item.tahun, item.jenis || 'LHKPN', item.status || 'Terlapor'].filter(Boolean).join(' · ') : 'Terlapor');
                lDd.appendChild(pill);
            });
            dl.appendChild(lDt); dl.appendChild(lDd);
        }
        if(dl.children.length > 0){
            bodyEl.appendChild(dl);
        } else {
            var emptyNote = document.createElement('p');
            emptyNote.style.margin = '0';
            emptyNote.style.fontSize = '12.5px';
            emptyNote.style.opacity = '0.75';
            emptyNote.textContent = 'Informasi rincian tambahan disembunyikan sesuai kebijakan privasi satuan kerja.';
            bodyEl.appendChild(emptyNote);
        }
        pegDlg.showModal();
    }
    if(pegDlg && typeof pegDlg.showModal === 'function'){
        if(!('closedBy' in HTMLDialogElement.prototype)){
            var pOut = false;
            var isPOut = function(e){
                var r = pegDlg.getBoundingClientRect();
                return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
            };
            pegDlg.addEventListener('pointerdown', function(e){ pOut = isPOut(e); });
            pegDlg.addEventListener('pointerup', function(e){ if(pOut && isPOut(e)) pegDlg.close(); });
        }
        document.querySelectorAll('[data-peg-detail]').forEach(function(btn){
            if(btn.hasAttribute('data-cf-select')) return;
            btn.addEventListener('click', function(){ openPegDetailFromBtn(btn); });
        });
    }

    safeInit(function initPaCoverflow3D(){
        document.querySelectorAll('[data-pa-coverflow]').forEach(function(cf){
            var cards = Array.prototype.slice.call(cf.querySelectorAll('.pa-cf3d-card'));
            var total = cards.length;
            if(!total) return;
            var counterEl = cf.querySelector('.pa-cf3d-counter');
            var activeIdx = 0;

            function mapRel(idx){
                if(total <= 1) return '0';
                var rel = ((idx - activeIdx) % total + total) % total;
                if(rel > Math.floor(total / 2)) rel -= total;
                if(rel >= -2 && rel <= 2) return String(rel);
                return rel < 0 ? '-off' : '+off';
            }
            function render(){
                cards.forEach(function(card, idx){
                    var pos = mapRel(idx);
                    var onCenter = (pos === '0');
                    var visible = (pos === '-2' || pos === '-1' || pos === '0' || pos === '1' || pos === '2');
                    card.setAttribute('data-cf-pos', pos);
                    card.classList.toggle('is-active', onCenter);
                    card.setAttribute('aria-hidden', visible ? 'false' : 'true');
                });
                if(counterEl) counterEl.textContent = (activeIdx + 1) + ' / ' + total;
            }
            function step(delta){
                if(total < 2) return;
                activeIdx = (activeIdx + delta + total) % total;
                render();
            }

            cards.forEach(function(card, idx){
                var hit = card.querySelector('[data-cf-select]');
                if(!hit) return;
                hit.addEventListener('click', function(){
                    if(idx === activeIdx){
                        openPegDetailFromBtn(hit);
                    } else {
                        activeIdx = idx;
                        render();
                    }
                });
            });
            cf.querySelectorAll('[data-cf-dir]').forEach(function(btn){
                btn.addEventListener('click', function(){
                    step(parseInt(btn.getAttribute('data-cf-dir') || '1', 10));
                });
            });
            var openActiveBtn = cf.querySelector('[data-cf-open-active]');
            if(openActiveBtn){
                openActiveBtn.addEventListener('click', function(){
                    var actCard = cards[activeIdx];
                    var hit = actCard ? actCard.querySelector('[data-cf-select]') : null;
                    if(hit) openPegDetailFromBtn(hit);
                });
            }
            var stage = cf.querySelector('.pa-cf3d-stage');
            if(stage){
                stage.addEventListener('keydown', function(e){
                    if(e.key === 'ArrowLeft'){ e.preventDefault(); step(-1); }
                    else if(e.key === 'ArrowRight'){ e.preventDefault(); step(1); }
                });
                var sx = 0, swiping = false;
                stage.addEventListener('pointerdown', function(e){ sx = e.clientX; swiping = true; });
                stage.addEventListener('pointerup', function(e){
                    if(!swiping) return;
                    swiping = false;
                    var dx = e.clientX - sx;
                    if(Math.abs(dx) > 42) step(dx < 0 ? 1 : -1);
                });
                stage.addEventListener('pointercancel', function(){ swiping = false; });
            }
            render();
        });
    });
    });

    safeInit(function(){
    document.querySelectorAll('[data-pa-sched-hub]').forEach(function(hub){
        var tabs = Array.prototype.slice.call(hub.querySelectorAll('[data-sched-tab]'));
        var panels = Array.prototype.slice.call(hub.querySelectorAll('[data-sched-panel]'));
        if(tabs.length < 2) return;
        function activateSchedTab(targetKey, moveFocus){
            tabs.forEach(function(t){
                var on = (t.getAttribute('data-sched-tab') === targetKey);
                t.classList.toggle('is-active', on);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
                t.setAttribute('tabindex', on ? '0' : '-1');
                if(on && moveFocus) t.focus();
            });
            panels.forEach(function(p){
                var on = (p.getAttribute('data-sched-panel') === targetKey);
                if(on) p.removeAttribute('hidden'); else p.setAttribute('hidden', '');
            });
        }
        tabs.forEach(function(tab, idx){
            tab.addEventListener('click', function(){
                activateSchedTab(tab.getAttribute('data-sched-tab'), false);
            });
            tab.addEventListener('keydown', function(e){
                var nextIdx = -1;
                if(e.key === 'ArrowRight') nextIdx = (idx + 1) % tabs.length;
                else if(e.key === 'ArrowLeft') nextIdx = (idx - 1 + tabs.length) % tabs.length;
                else if(e.key === 'Home') nextIdx = 0;
                else if(e.key === 'End') nextIdx = tabs.length - 1;
                if(nextIdx >= 0){
                    e.preventDefault();
                    activateSchedTab(tabs[nextIdx].getAttribute('data-sched-tab'), true);
                }
            });
        });
    });
    });

    safeInit(function(){
    var acoFloat = document.getElementById('pa-aco-float');
    var acoImg = document.querySelector('#pa-aco-float .pa-aco-float-img');
    var acoStatic = document.querySelector('#pa-aco-float .pa-aco-float-static');
    if(acoImg){
        var acoTriedFallback = false;
        var handleAcoImgErr = function(){
            var fb = acoImg.getAttribute('data-aco-fallback') || '';
            if(!acoTriedFallback && fb && acoImg.getAttribute('src') !== fb){
                acoTriedFallback = true;
                acoImg.setAttribute('src', fb);
                return;
            }
            acoImg.setAttribute('hidden', '');
            if(acoStatic) acoStatic.classList.add('is-fallback');
        };
        acoImg.addEventListener('error', handleAcoImgErr);
        if(acoImg.complete && acoImg.naturalWidth === 0){
            handleAcoImgErr();
        }
    }

    if(acoFloat && acoFloat.getAttribute('data-aco-draggable') === '1'){
        var acoStoreKey = 'pa_aco_pos_v1';
        try {
            var savedPos = JSON.parse(localStorage.getItem(acoStoreKey) || 'null');
            if(savedPos && typeof savedPos.left === 'number' && typeof savedPos.top === 'number'){
                var maxL = Math.max(8, window.innerWidth - (acoFloat.offsetWidth || 64) - 8);
                var maxT = Math.max(8, window.innerHeight - (acoFloat.offsetHeight || 56) - 8);
                acoFloat.classList.add('is-custom-pos');
                acoFloat.style.left = Math.min(maxL, Math.max(8, savedPos.left)) + 'px';
                acoFloat.style.top = Math.min(maxT, Math.max(8, savedPos.top)) + 'px';
                acoFloat.style.right = 'auto';
                acoFloat.style.bottom = 'auto';
            }
        } catch(e){}
        var acoDragging = false, acoMoved = false, sx = 0, sy = 0, ox = 0, oy = 0;
        acoFloat.addEventListener('pointerdown', function(e){
            if(e.button !== 0) return;
            var rect = acoFloat.getBoundingClientRect();
            acoDragging = true; acoMoved = false;
            sx = e.clientX; sy = e.clientY;
            ox = rect.left; oy = rect.top;
            if(acoFloat.setPointerCapture) acoFloat.setPointerCapture(e.pointerId);
        });
        acoFloat.addEventListener('pointermove', function(e){
            if(!acoDragging) return;
            var dx = e.clientX - sx, dy = e.clientY - sy;
            if(!acoMoved && (Math.abs(dx) > 6 || Math.abs(dy) > 6)){
                acoMoved = true;
                acoFloat.classList.add('is-dragging', 'is-custom-pos');
                acoFloat.style.right = 'auto';
                acoFloat.style.bottom = 'auto';
            }
            if(acoMoved){
                var maxL = Math.max(8, window.innerWidth - acoFloat.offsetWidth - 8);
                var maxT = Math.max(8, window.innerHeight - acoFloat.offsetHeight - 8);
                acoFloat.style.left = Math.min(maxL, Math.max(8, ox + dx)) + 'px';
                acoFloat.style.top = Math.min(maxT, Math.max(8, oy + dy)) + 'px';
            }
        });
        var endAcoDrag = function(){
            if(!acoDragging) return;
            acoDragging = false;
            acoFloat.classList.remove('is-dragging');
            if(acoMoved){
                var rect = acoFloat.getBoundingClientRect();
                try { localStorage.setItem(acoStoreKey, JSON.stringify({ left: Math.round(rect.left), top: Math.round(rect.top) })); } catch(e){}
                setTimeout(function(){ acoMoved = false; }, 80);
            }
        };
        acoFloat.addEventListener('pointerup', endAcoDrag);
        acoFloat.addEventListener('pointercancel', endAcoDrag);
        acoFloat.addEventListener('click', function(e){ if(acoMoved) e.preventDefault(); });
    }
    });

    safeInit(function(){
    document.querySelectorAll('.pa-dirput-search').forEach(function(form){
        form.addEventListener('submit', function(e){
            var qInp = form.querySelector('input[type="search"]');
            if(!qInp) return;
            var rawQ = (qInp.value || '').trim();
            if(!rawQ) return;
            var hint = (form.getAttribute('data-court-hint') || '').trim();
            var hash = (form.getAttribute('data-court-hash') || '').trim();
            var scopeChk = form.querySelector('.pa-dirput-scope-chk');
            var useScope = (!scopeChk || scopeChk.checked);
            var finalQ = rawQ;
            if(useScope && hint && !hash){
                var lowQ = rawQ.toLowerCase();
                var lowH = hint.toLowerCase();
                if(lowQ.indexOf(lowH) === -1 && !/pdt\.|pa\.|ms\.|pta\./i.test(rawQ)){
                    finalQ = rawQ + ' ' + hint;
                }
            }
            e.preventDefault();
            var targetUrl = 'https://putusan3.mahkamahagung.go.id/search.html?q=' + encodeURIComponent(finalQ);
            if(hash){ targetUrl += '&court=' + encodeURIComponent(hash); }
            window.open(targetUrl, '_blank', 'noopener,noreferrer');
        });
    });

    document.querySelectorAll('.pa-st-form[data-pa-case-tracker="1"]').forEach(function(form){
        form.addEventListener('submit', function(e){
            e.preventDefault();
            var qInp = form.querySelector('.pa-st-input');
            var resId = form.getAttribute('data-results-id');
            var resBox = resId ? document.getElementById(resId) : null;
            if(!qInp || !resBox) return;
            var q = (qInp.value || '').trim();
            if(q.length < 2) return;
            var sec = form.closest('.pa-sipp-tracker');
            var sippBase = (sec ? (sec.getAttribute('data-sipp-url') || '') : '').replace(/\/+$/, '');
            resBox.hidden = false;
            var loading = document.createElement('div');
            loading.className = 'pa-st-empty';
            loading.textContent = 'Menelusuri perkara "' + q + '"...';
            resBox.replaceChildren(loading);
            if(!paCfg.caseUrl) return;
            fetch(paCfg.caseUrl + (paCfg.caseUrl.indexOf('?') !== -1 ? '&' : '?') + 'q=' + encodeURIComponent(q), { credentials: 'same-origin' })
                .then(function(r){ return r.ok ? r.json() : null; })
                .then(function(d){
                    var frag = document.createDocumentFragment();
                    if(d && Array.isArray(d.items) && d.items.length){
                        d.items.forEach(function(it){
                            var a = document.createElement('a');
                            a.className = 'pa-st-res-item';
                            a.setAttribute('href', safeHref(it.url));
                            var left = document.createElement('div');
                            left.className = 'pa-st-res-meta';
                            var st = document.createElement('strong');
                            st.textContent = it.title || '';
                            var sp = document.createElement('span');
                            var parts = [it.subtitle, it.category, it.date].filter(Boolean);
                            sp.textContent = parts.join(' · ');
                            left.appendChild(st);
                            left.appendChild(sp);
                            var tag = document.createElement('span');
                            tag.className = 'pa-st-res-tag';
                            tag.textContent = it.type_label || 'Perkara';
                            a.appendChild(left);
                            a.appendChild(tag);
                            frag.appendChild(a);
                        });
                    } else {
                        var emp = document.createElement('div');
                        emp.className = 'pa-st-empty';
                        var msg = document.createElement('span');
                        msg.textContent = 'Belum ditemukan di agenda/putusan lokal portal. Lanjutkan pencarian langsung di SIPP Satker.';
                        emp.appendChild(msg);
                        if(sippBase){
                            var lk = document.createElement('a');
                            lk.className = 'pa-st-pill';
                            lk.setAttribute('href', safeHref(sippBase + '/list_perkara'));
                            lk.setAttribute('target', '_blank');
                            lk.setAttribute('rel', 'noopener noreferrer');
                            lk.textContent = 'Buka SIPP Satker ↗';
                            emp.appendChild(lk);
                        }
                        frag.appendChild(emp);
                    }
                    resBox.replaceChildren(frag);
                })
                .catch(function(){
                    var err = document.createElement('div');
                    err.className = 'pa-st-empty';
                    err.textContent = 'Gagal menghubungi layanan pencarian portal.';
                    resBox.replaceChildren(err);
                });
        });
    });
    });

    safeInit(function(){
    var bEl = document.body;
    if(!bEl || bEl.classList.contains('pa-scroll-fx-off') || reduceMotion || root.getAttribute('data-pa-nomotion') === '1'){
        return;
    }
    var targets = Array.prototype.slice.call(document.querySelectorAll('.pa-home-grid-12 > .pa-hg-slot, .pa-home-grid-12 ~ .pa-section-block'));
    if(!targets.length || !('IntersectionObserver' in window)){
        return;
    }
    var vh = window.innerHeight || 800;
    var obsList = [];
    targets.forEach(function(el, idx){
        if(idx < 2) return;
        var rect = el.getBoundingClientRect();
        if(rect.top < vh * 0.92) return;
        el.classList.add('pa-fx-reveal');
        obsList.push(el);
    });
    if(!obsList.length) return;
    root.classList.add('pa-fx-ready');
    var io = new IntersectionObserver(function(entries){
        entries.forEach(function(entry){
            if(entry.isIntersecting){
                entry.target.classList.add('is-inview');
                io.unobserve(entry.target);
            }
        });
    }, { threshold: 0.05, rootMargin: '0px 0px -24px 0px' });
    obsList.forEach(function(el){ io.observe(el); });
    setTimeout(function(){
        obsList.forEach(function(el){
            if(!el.classList.contains('is-inview')) el.classList.add('is-inview');
        });
    }, 1400);
    });

    safeInit(function(){
    document.querySelectorAll('[data-pa-kinetic-stats]').forEach(function(deck){
        var tabs = Array.prototype.slice.call(deck.querySelectorAll('[data-pa-kd-tab]'));
        var panels = Array.prototype.slice.call(deck.querySelectorAll('[data-pa-kd-panel]'));
        tabs.forEach(function(tab){
            tab.addEventListener('click', function(){
                var target = tab.getAttribute('data-pa-kd-tab') || 'monthly';
                tabs.forEach(function(t){
                    var on = (t === tab);
                    t.classList.toggle('is-active', on);
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                    t.setAttribute('tabindex', on ? '0' : '-1');
                });
                panels.forEach(function(p){
                    if((p.getAttribute('data-pa-kd-panel') || '') === target) p.removeAttribute('hidden');
                    else p.setAttribute('hidden', '');
                });
            });
        });

        var isoSvg = deck.querySelector('.pa-kd-iso-svg');
        if(isoSvg){
            var cols = Array.prototype.slice.call(isoSvg.querySelectorAll('[data-pa-kd-col]'));
            var fMo = deck.querySelector('[data-pa-kd-f="month"]');
            var fIn = deck.querySelector('[data-pa-kd-f="in"]');
            var fOut = deck.querySelector('[data-pa-kd-f="out"]');
            var fRem = deck.querySelector('[data-pa-kd-f="rem"]');
            var fPct = deck.querySelector('[data-pa-kd-f="pct"]');
            function activateCol(col){
                isoSvg.classList.add('has-hover');
                cols.forEach(function(c){ c.classList.toggle('is-hovered', c === col); });
                if(fMo) fMo.textContent = col.getAttribute('data-m-label') || '';
                if(fIn) fIn.textContent = col.getAttribute('data-m-in') || '0';
                if(fOut) fOut.textContent = col.getAttribute('data-m-out') || '0';
                if(fRem) fRem.textContent = col.getAttribute('data-m-rem') || '0';
                if(fPct) fPct.textContent = col.getAttribute('data-m-pct') || '0%';
            }
            cols.forEach(function(col){
                col.addEventListener('mouseenter', function(){ activateCol(col); });
                col.addEventListener('focus', function(){ activateCol(col); });
            });
            isoSvg.addEventListener('mouseleave', function(){ isoSvg.classList.remove('has-hover'); });
        }

        var radSvg = deck.querySelector('.pa-kd-radial-svg');
        if(radSvg){
            var items = Array.prototype.slice.call(radSvg.querySelectorAll('.pa-kd-radial-item'));
            items.forEach(function(it){
                function onIt(){
                    radSvg.classList.add('has-hover');
                    items.forEach(function(x){ x.classList.toggle('is-hovered', x === it); });
                }
                it.addEventListener('mouseenter', onIt);
                it.addEventListener('focus', onIt);
            });
            radSvg.addEventListener('mouseleave', function(){
                radSvg.classList.remove('has-hover');
                items.forEach(function(x){ x.classList.remove('is-hovered'); });
            });
        }
    });
    });

    safeInit(function(){
    var showcase = document.querySelector('.pa-starter-showcase.has-arch-rails');
    if(!showcase) return;
    var grid = showcase.querySelector('.pa-home-grid-12');
    var svg = showcase.querySelector('.pa-arch-rails-svg');
    if(!grid || !svg) return;
    var pOuter = svg.querySelector('.pa-arch-rail-outer');
    var pInner = svg.querySelector('.pa-arch-rail-inner');
    var pGold = svg.querySelector('.pa-arch-rail-tracer.is-gold');
    var pEm = svg.querySelector('.pa-arch-rail-tracer.is-emerald');
    function roundedPolylinePath(pts, rad){
        if(pts.length < 2) return '';
        var d = 'M ' + pts[0][0] + ' ' + pts[0][1];
        for(var i = 1; i < pts.length - 1; i++){
            var a = pts[i - 1], b = pts[i], c = pts[i + 1];
            var v1x = a[0] - b[0], v1y = a[1] - b[1];
            var v2x = c[0] - b[0], v2y = c[1] - b[1];
            var l1 = Math.hypot(v1x, v1y) || 1;
            var l2 = Math.hypot(v2x, v2y) || 1;
            var r = Math.min(rad, l1 * 0.45, l2 * 0.45);
            var sx = (b[0] + (v1x / l1) * r).toFixed(1);
            var sy = (b[1] + (v1y / l1) * r).toFixed(1);
            var ex = (b[0] + (v2x / l2) * r).toFixed(1);
            var ey = (b[1] + (v2y / l2) * r).toFixed(1);
            d += ' L ' + sx + ' ' + sy + ' Q ' + b[0] + ' ' + b[1] + ' ' + ex + ' ' + ey;
        }
        var last = pts[pts.length - 1];
        d += ' L ' + last[0] + ' ' + last[1];
        return d;
    }
    var rafId = 0;
    function drawRails(){
        if(window.innerWidth < 1080) return;
        var w = Math.max(600, Math.round(grid.clientWidth + 36));
        var h = Math.max(400, Math.round(grid.scrollHeight + 16));
        svg.setAttribute('viewBox', '0 0 ' + w + ' ' + h);
        var slots = Array.prototype.slice.call(grid.querySelectorAll('.pa-hg-slot'));
        var yMid1 = Math.round(h * 0.34);
        var yMid2 = Math.round(h * 0.68);
        if(slots.length >= 4){
            var gTop = grid.getBoundingClientRect().top;
            var sRect = slots[Math.min(2, slots.length - 1)].getBoundingClientRect();
            yMid1 = Math.max(180, Math.round((sRect.bottom - gTop) + 8));
            var s2Rect = slots[Math.min(6, slots.length - 1)].getBoundingClientRect();
            yMid2 = Math.max(yMid1 + 220, Math.round((s2Rect.bottom - gTop) + 8));
        }
        var ptsOut = [[8, 90], [8, yMid1], [w - 8, yMid1], [w - 8, yMid2], [8, yMid2], [8, h - 14]];
        var ptsIn  = [[14, 90], [14, yMid1 + 6], [w - 14, yMid1 + 6], [w - 14, yMid2 + 6], [14, yMid2 + 6], [14, h - 14]];
        var ptsCtr = [[11, 90], [11, yMid1 + 3], [w - 11, yMid1 + 3], [w - 11, yMid2 + 3], [11, yMid2 + 3], [11, h - 14]];
        if(pOuter) pOuter.setAttribute('d', roundedPolylinePath(ptsOut, 22));
        if(pInner) pInner.setAttribute('d', roundedPolylinePath(ptsIn, 20));
        var dCtr = roundedPolylinePath(ptsCtr, 21);
        if(pGold) pGold.setAttribute('d', dCtr);
        if(pEm) pEm.setAttribute('d', dCtr);
    }
    function scheduleDraw(){
        if(rafId) cancelAnimationFrame(rafId);
        rafId = requestAnimationFrame(drawRails);
    }
    scheduleDraw();
    window.addEventListener('resize', scheduleDraw, { passive: true });
    if('ResizeObserver' in window){
        var ro = new ResizeObserver(scheduleDraw);
        ro.observe(grid);
    }
    });

    safeInit(function(){
    var wraps = document.querySelectorAll('.pa-sipp-frame-wrap[data-sipp-fit]');
    if(!wraps.length) return;
    function fitOneWrap(wrap){
        var iframe = wrap.querySelector('.pa-sipp-frame');
        if(!iframe) return;
        var mode = wrap.getAttribute('data-sipp-fit') || 'auto';
        var baseH = parseInt(wrap.getAttribute('data-sipp-h') || '480', 10) || 480;
        var w = wrap.clientWidth || wrap.getBoundingClientRect().width || 0;
        if(w <= 0) return;
        var scale = 1;
        if(mode === '75') scale = 0.75;
        else if(mode === '60') scale = 0.60;
        else if(mode === 'auto'){
            if(w < 980){
                scale = Math.max(0.42, Math.min(1, w / 1040));
            } else {
                scale = 1;
            }
        }
        if(scale < 0.99){
            var targetVisH = Math.round(baseH * Math.min(1, scale + 0.08));
            var visH = (w < 640)
                ? Math.max(240, Math.min(baseH, Math.round(w * 0.78)))
                : Math.max(270, Math.min(baseH, targetVisH));
            wrap.style.height = visH + 'px';
            wrap.classList.add('is-scaled');
            iframe.style.width = (100 / scale).toFixed(2) + '%';
            iframe.style.height = Math.round(visH / scale) + 'px';
            iframe.style.transform = 'scale(' + scale.toFixed(4) + ')';
        } else {
            wrap.classList.remove('is-scaled');
            wrap.style.height = '';
            iframe.style.width = '';
            iframe.style.height = 'clamp(300px, 46vh, ' + baseH + 'px)';
            iframe.style.transform = '';
        }
    }
    wraps.forEach(fitOneWrap);
    if('ResizeObserver' in window){
        try{
            var ro = new ResizeObserver(function(entries){
                entries.forEach(function(e){ fitOneWrap(e.target); });
            });
            wraps.forEach(function(wrap){ ro.observe(wrap); });
        }catch(e){}
    }
    window.addEventListener('resize', function(){ wraps.forEach(fitOneWrap); }, { passive: true });
    });

    var footerCredit = document.querySelector('.pa-footer-ver-wrap');
    if(footerCredit){
        footerCredit.addEventListener('mouseleave', function(){ footerCredit.classList.remove('is-dismissed'); });
        footerCredit.addEventListener('focusout', function(e){
            if(!footerCredit.contains(e.relatedTarget)) footerCredit.classList.remove('is-dismissed');
        });
    }

    safeInit(function(){
    var defIframes = document.querySelectorAll('iframe[data-pa-defer-src]');
    if(!defIframes.length) return;
    function hydrateFrame(iframe){
        if(!iframe) return;
        var src = iframe.getAttribute('data-pa-defer-src');
        if(!src) return;
        iframe.removeAttribute('data-pa-defer-src');
        iframe.setAttribute('src', safeHref(src));
        var wrap = iframe.closest('.pa-sipp-frame-wrap');
        var facade = wrap ? wrap.querySelector('[data-pa-sipp-facade]') : null;
        if(facade){
            var hideFacade = function(){ facade.setAttribute('hidden', ''); };
            iframe.addEventListener('load', hideFacade, { once: true });
            setTimeout(hideFacade, 900);
        }
    }
    defIframes.forEach(function(ifr){
        var wrap = ifr.closest('.pa-sipp-frame-wrap');
        var btn = wrap ? wrap.querySelector('[data-pa-sipp-load]') : null;
        if(btn){
            btn.addEventListener('click', function(){ hydrateFrame(ifr); });
        }
        var hub = ifr.closest('[data-pa-sched-hub]');
        var sippTab = hub ? hub.querySelector('[data-sched-tab="sipp"]') : null;
        if(sippTab){
            sippTab.addEventListener('click', function(){ hydrateFrame(ifr); });
        }
    });
    var userInteracted = false;
    var visibleSet = [];
    function flushVisible(){
        if(!userInteracted) return;
        visibleSet.forEach(hydrateFrame);
        visibleSet = [];
    }
    function onInteract(){
        userInteracted = true;
        flushVisible();
        ['scroll','pointerdown','keydown','touchstart'].forEach(function(ev){
            window.removeEventListener(ev, onInteract);
        });
    }
    ['scroll','pointerdown','keydown','touchstart'].forEach(function(ev){
        window.addEventListener(ev, onInteract, { once: true, passive: true });
    });
    if('IntersectionObserver' in window){
        var io = new IntersectionObserver(function(entries){
            entries.forEach(function(entry){
                if(entry.isIntersecting){
                    var ifr = entry.target;
                    io.unobserve(ifr);
                    if(userInteracted){
                        hydrateFrame(ifr);
                    } else if(visibleSet.indexOf(ifr) === -1){
                        visibleSet.push(ifr);
                    }
                }
            });
        }, { rootMargin: '200px 0px' });
        defIframes.forEach(function(ifr){ io.observe(ifr); });
    } else {
        defIframes.forEach(function(ifr){ visibleSet.push(ifr); });
    }
    });

    safeInit(function(){
    document.querySelectorAll('.pa-news-section .pa-cat-tabs').forEach(function(tabBar){
        var sec = tabBar.closest('.pa-news-section');
        if(!sec) return;
        var lim = parseInt(sec.getAttribute('data-cat-limit') || '4', 10) || 4;
        var cards = Array.prototype.slice.call(sec.querySelectorAll('.pa-news-card'));
        var btns = Array.prototype.slice.call(tabBar.querySelectorAll('.pa-cat-tab-btn'));
        var allLink = sec.querySelector('.pa-news-all');
        btns.forEach(function(btn){
            btn.addEventListener('click', function(){
                var slug = btn.getAttribute('data-cat-slug') || '';
                btns.forEach(function(b){
                    var on = (b === btn);
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                var shown = 0;
                cards.forEach(function(c){
                    var slugs = (c.getAttribute('data-pa-cats') || '').split(',');
                    var match = (!slug || slugs.indexOf(slug) !== -1);
                    var vis = match && shown < lim;
                    c.hidden = !vis;
                    if(vis) shown++;
                });
                sec.setAttribute('data-news-count', String(Math.max(1, shown)));
                if(allLink){
                    var nextUrl = btn.getAttribute('data-cat-url') || allLink.getAttribute('data-default-href') || '';
                    var nextLbl = btn.getAttribute('data-cat-label') || allLink.getAttribute('data-default-label') || '';
                    if(nextUrl) allLink.setAttribute('href', nextUrl);
                    if(nextLbl) allLink.textContent = nextLbl;
                }
            });
        });
    });
    });

    safeInit(function initPaYouTubePlaylists(){
        function loadYtEmbed(panel, videoId, vidTitle){
            if(!/^[A-Za-z0-9_-]{11}$/.test(videoId || '')) return;
            var player = panel.querySelector('[data-yt-player]');
            if(!player) return;
            while(player.firstChild) player.removeChild(player.firstChild);
            var ifr = document.createElement('iframe');
            ifr.setAttribute('src', 'https://www.youtube-nocookie.com/embed/' + videoId + '?autoplay=1&rel=0');
            ifr.setAttribute('title', vidTitle || 'Pemutar Video YouTube');
            ifr.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture');
            ifr.setAttribute('allowfullscreen', '');
            ifr.setAttribute('loading', 'lazy');
            player.appendChild(ifr);
        }
        document.querySelectorAll('.pa-yt-panel').forEach(function(panel){
            var player = panel.querySelector('[data-yt-player]');
            var trigger = panel.querySelector('[data-yt-trigger]');
            var poster = panel.querySelector('img.pa-yt-poster[data-yt-fb]');
            if(poster){
                function swapPosterFb(){
                    var fb = poster.getAttribute('data-yt-fb') || '';
                    if(fb){
                        poster.setAttribute('src', fb);
                        poster.removeAttribute('data-yt-fb');
                    }
                }
                if(poster.complete && poster.naturalWidth <= 120){
                    swapPosterFb();
                } else {
                    poster.addEventListener('error', swapPosterFb, { once: true });
                    poster.addEventListener('load', function(){
                        if(poster.naturalWidth <= 120) swapPosterFb();
                    }, { once: true });
                }
            }
            if(trigger && player){
                trigger.addEventListener('click', function(){
                    var act = panel.querySelector('.pa-yt-item.is-active');
                    var vid = (act && act.getAttribute('data-yt-select')) || player.getAttribute('data-yt-id') || '';
                    var ttl = (act && act.getAttribute('data-yt-item-title')) || player.getAttribute('data-yt-title') || '';
                    loadYtEmbed(panel, vid, ttl);
                });
            }
            panel.querySelectorAll('[data-yt-select]').forEach(function(item, sIdx, allYt){
                item.addEventListener('click', function(){
                    allYt.forEach(function(b){
                        var on = (b === item);
                        b.classList.toggle('is-active', on);
                        b.setAttribute('aria-pressed', on ? 'true' : 'false');
                    });
                    var selVid = item.getAttribute('data-yt-select') || '';
                    var selTitle = item.getAttribute('data-yt-item-title') || '';
                    var metaTitle = panel.querySelector('[data-yt-meta-title]');
                    var metaStep = panel.querySelector('[data-yt-meta-step]');
                    var watchLink = panel.querySelector('[data-yt-watch-link]');
                    if(metaTitle && selTitle) metaTitle.textContent = selTitle;
                    if(metaStep){
                        var pad = function(n){ return n < 10 ? ('0' + n) : String(n); };
                        metaStep.textContent = 'VIDEO ' + pad(sIdx + 1) + ' / ' + pad(allYt.length) + ' · SEDANG DIPUTAR';
                    }
                    if(watchLink && /^[A-Za-z0-9_-]{11}$/.test(selVid)){
                        watchLink.setAttribute('href', 'https://www.youtube.com/watch?v=' + selVid);
                    }
                    loadYtEmbed(panel, selVid, selTitle);
                });
            });
            panel.querySelectorAll('[data-edu-select]').forEach(function(item){
                item.addEventListener('click', function(){
                    panel.querySelectorAll('[data-edu-select]').forEach(function(b){
                        var on = (b === item);
                        b.classList.toggle('is-active', on);
                        b.setAttribute('aria-pressed', on ? 'true' : 'false');
                    });
                    var eduTitle = panel.querySelector('[data-edu-active-title]');
                    var eduImg   = panel.querySelector('[data-edu-img]');
                    var eduLink  = panel.querySelector('[data-edu-link]');
                    var nxtTitle = item.getAttribute('data-edu-item-title') || '';
                    var nxtImg   = item.getAttribute('data-edu-item-img') || '';
                    var nxtUrl   = item.getAttribute('data-edu-item-url') || '';
                    if(eduTitle && nxtTitle) eduTitle.textContent = nxtTitle;
                    if(eduImg && nxtImg){
                        eduImg.setAttribute('src', nxtImg);
                        if(nxtTitle) eduImg.setAttribute('alt', nxtTitle);
                    }
                    if(eduLink && nxtUrl) eduLink.setAttribute('href', nxtUrl);
                });
            });
        });
    });

    safeInit(function initPaImageFallbacks(){
        function handleBrokenInnoImg(img){
            if(!img) return;
            img.hidden = true;
            var wrap = img.closest('.pa-ino-top');
            var fb = wrap ? wrap.querySelector('.pa-ino-ico-fallback') : null;
            if(fb) fb.hidden = false;
        }
        document.querySelectorAll('.pa-ino-img').forEach(function(img){
            if(img.complete && img.naturalWidth === 0){
                handleBrokenInnoImg(img);
            } else {
                img.addEventListener('error', function(){ handleBrokenInnoImg(img); }, { once: true });
            }
        });
        document.querySelectorAll('.pa-sf-media img').forEach(function(img){
            function hideBrokenSf(){ img.style.display = 'none'; }
            if(img.complete && img.naturalWidth === 0){
                hideBrokenSf();
            } else {
                img.addEventListener('error', hideBrokenSf, { once: true });
            }
        });
        document.querySelectorAll('.pa-ann-spot-media img.pa-ann-spot-img').forEach(function(img){
            var wrap = img.closest('.pa-ann-spot-media');
            var fb = wrap ? wrap.querySelector('.pa-ann-spot-fb') : null;
            function onOk(){
                img.classList.add('is-loaded');
                if(fb) fb.hidden = true;
            }
            function onErr(){
                img.hidden = true;
                if(fb) fb.hidden = false;
            }
            if(img.complete){
                if(img.naturalWidth > 0) onOk();
                else onErr();
            } else {
                img.addEventListener('load', onOk, { once: true });
                img.addEventListener('error', onErr, { once: true });
            }
        });
        document.querySelectorAll('.pa-feed-thumb img').forEach(function(img){
            var wrap = img.closest('.pa-feed-thumb');
            var fb = wrap ? wrap.querySelector('.pa-feed-thumb-fb') : null;
            function onOk(){ if(fb) fb.hidden = true; }
            function onErr(){ img.hidden = true; if(fb) fb.hidden = false; }
            if(img.complete){
                if(img.naturalWidth > 0) onOk();
                else onErr();
            } else {
                img.addEventListener('load', onOk, { once: true });
                img.addEventListener('error', onErr, { once: true });
            }
        });
    });

    safeInit(function initPaInovasiSliders(){
        document.querySelectorAll('[data-pa-ino-slider]').forEach(function(wrap){
            var track = wrap.querySelector('[data-ino-track]');
            var prevBtn = wrap.querySelector('[data-ino-prev]');
            var nextBtn = wrap.querySelector('[data-ino-next]');
            var dotsBox = wrap.querySelector('[data-ino-dots]');
            if(!track) return;

            var scrollTick = 0;
            var resizeTick = 0;
            function prefersReduced(){
                return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            }
            function scrollToX(x){
                var maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
                var clamped = Math.max(0, Math.min(maxScroll, x));
                if(typeof track.scrollTo === 'function'){
                    track.scrollTo({ left: clamped, behavior: prefersReduced() ? 'auto' : 'smooth' });
                } else {
                    track.scrollLeft = clamped;
                }
            }
            function stepAmount(){
                var firstCard = track.querySelector('.pa-ino-card');
                if(!firstCard) return Math.max(220, Math.round(track.clientWidth * 0.85));
                var cardW = firstCard.getBoundingClientRect().width + 14;
                if(cardW < 40) return Math.max(220, Math.round(track.clientWidth * 0.85));
                var perView = Math.max(1, Math.floor((track.clientWidth + 14) / cardW));
                return Math.max(cardW, perView * cardW);
            }
            function pageCount(){
                var vw = Math.max(1, track.clientWidth);
                if(track.scrollWidth <= vw + 6) return 1;
                return Math.max(2, Math.ceil((track.scrollWidth - 4) / vw));
            }
            function buildDots(){
                if(!dotsBox) return;
                while(dotsBox.firstChild) dotsBox.removeChild(dotsBox.firstChild);
                var pages = pageCount();
                if(pages <= 1) return;
                for(var i = 0; i < pages; i++){
                    (function(idx){
                        var dot = document.createElement('button');
                        dot.type = 'button';
                        dot.className = 'pa-ino-dot' + (idx === 0 ? ' is-active' : '');
                        dot.setAttribute('aria-label', 'Halaman inovasi ' + (idx + 1));
                        dot.addEventListener('click', function(){
                            var maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
                            var target = (idx >= pages - 1) ? maxScroll : Math.round((maxScroll / Math.max(1, pages - 1)) * idx);
                            scrollToX(target);
                        });
                        dotsBox.appendChild(dot);
                    })(i);
                }
            }
            function syncControls(){
                var maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
                var sl = track.scrollLeft;
                if(prevBtn) prevBtn.disabled = (sl <= 4);
                if(nextBtn) nextBtn.disabled = (maxScroll <= 4 || sl >= maxScroll - 4);
                if(dotsBox){
                    var dots = dotsBox.querySelectorAll('.pa-ino-dot');
                    var activeIdx = 0;
                    if(dots.length > 1 && maxScroll > 4){
                        activeIdx = Math.min(dots.length - 1, Math.max(0, Math.round((sl / maxScroll) * (dots.length - 1))));
                    }
                    dots.forEach(function(d, idx){
                        var on = (idx === activeIdx);
                        d.classList.toggle('is-active', on);
                        d.setAttribute('aria-current', on ? 'true' : 'false');
                    });
                }
            }

            if(prevBtn){
                prevBtn.addEventListener('click', function(){
                    scrollToX(track.scrollLeft - stepAmount());
                });
            }
            if(nextBtn){
                nextBtn.addEventListener('click', function(){
                    scrollToX(track.scrollLeft + stepAmount());
                });
            }
            track.addEventListener('keydown', function(e){
                if(e.key === 'ArrowRight'){
                    e.preventDefault();
                    scrollToX(track.scrollLeft + stepAmount());
                } else if(e.key === 'ArrowLeft'){
                    e.preventDefault();
                    scrollToX(track.scrollLeft - stepAmount());
                }
            });
            track.addEventListener('scroll', function(){
                if(scrollTick) return;
                scrollTick = requestAnimationFrame(function(){
                    scrollTick = 0;
                    syncControls();
                });
            }, { passive: true });
            window.addEventListener('resize', function(){
                if(resizeTick) clearTimeout(resizeTick);
                resizeTick = setTimeout(function(){
                    buildDots();
                    syncControls();
                }, 120);
            });

            buildDots();
            syncControls();
        });
    });

    safeInit(function initPaAcoChannels(){
        document.querySelectorAll('.pa-aco-panel').forEach(function(panel){
            var stage = panel.querySelector('.pa-aco-stage');
            var facade = panel.querySelector('.pa-aco-facade');
            var poster = panel.querySelector('.pa-aco-poster');
            var livebar = panel.querySelector('.pa-aco-livebar');
            var loadBtn = panel.querySelector('[data-aco-load]');
            var stopBtn = panel.querySelector('[data-aco-stop]');
            if(!stage || !loadBtn) return;

            loadBtn.addEventListener('click', function(){
                var rawUrl = (stage.getAttribute('data-aco-url') || '').trim();
                if(!/^https:\/\//i.test(rawUrl)) return;
                if(stage.querySelector('iframe.pa-aco-iframe')) return;
                var ttl = stage.getAttribute('data-aco-title') || 'Access CCTV Online (ACO) Badilag';
                var h = parseInt(stage.getAttribute('data-aco-height') || '380', 10) || 380;
                h = Math.max(260, Math.min(900, h));
                if(facade) facade.hidden = true;
                if(poster) poster.hidden = true;
                var ifr = document.createElement('iframe');
                ifr.className = 'pa-aco-iframe';
                ifr.setAttribute('src', rawUrl);
                ifr.setAttribute('title', ttl);
                ifr.setAttribute('loading', 'lazy');
                ifr.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
                ifr.setAttribute('allow', 'autoplay; fullscreen');
                ifr.setAttribute('allowfullscreen', '');
                ifr.style.height = h + 'px';
                stage.appendChild(ifr);
                if(livebar) livebar.hidden = false;
            });

            if(stopBtn){
                stopBtn.addEventListener('click', function(){
                    var ifr = stage.querySelector('iframe.pa-aco-iframe');
                    if(ifr && ifr.parentNode) ifr.parentNode.removeChild(ifr);
                    if(facade) facade.hidden = false;
                    if(poster) poster.hidden = false;
                    if(livebar) livebar.hidden = true;
                    loadBtn.focus();
                });
            }
        });
    });

    safeInit(function initKdBuilderProInteractive(){
        document.querySelectorAll('.pa-kd-tabs').forEach(function(tabsEl){
            var btns = Array.prototype.slice.call(tabsEl.querySelectorAll('.pa-kd-tab-btn'));
            var panels = Array.prototype.slice.call(tabsEl.querySelectorAll('.pa-kd-tab-panel'));
            btns.forEach(function(btn, idx){
                btn.addEventListener('click', function(){
                    btns.forEach(function(b, bIdx){ b.classList.toggle('is-active', bIdx === idx); b.setAttribute('aria-selected', bIdx === idx ? 'true' : 'false'); });
                    panels.forEach(function(p, pIdx){ if(pIdx === idx) p.removeAttribute('hidden'); else p.setAttribute('hidden', ''); });
                });
            });
        });
        var lbDlg = document.getElementById('pa-kd-lightbox-dlg');
        var lbImg = document.getElementById('pa-kd-lb-img');
        var lbCap = document.getElementById('pa-kd-lb-cap');
        var lbClose = document.getElementById('pa-kd-lb-close');
        if(lbDlg && lbImg){
            document.querySelectorAll('.pa-kd-gal-item').forEach(function(btn){
                btn.addEventListener('click', function(){
                    var im = btn.querySelector('img');
                    var cap = btn.querySelector('.pa-kd-gal-cap');
                    if(!im) return;
                    lbImg.setAttribute('src', im.getAttribute('src') || '');
                    lbImg.setAttribute('alt', im.getAttribute('alt') || '');
                    if(lbCap) lbCap.textContent = cap ? cap.textContent : '';
                    if(!lbDlg.open && lbDlg.showModal) lbDlg.showModal();
                });
            });
            if(lbClose) lbClose.addEventListener('click', function(){ lbDlg.close(); });
            lbDlg.addEventListener('click', function(e){ if(e.target === lbDlg) lbDlg.close(); });
        }
        var statNums = Array.prototype.slice.call(document.querySelectorAll('.pa-kd-stat-val[data-kd-target]'));
        if(statNums.length && 'IntersectionObserver' in window){
            var cio = new IntersectionObserver(function(entries){
                entries.forEach(function(en){
                    if(!en.isIntersecting) return;
                    cio.unobserve(en.target);
                    var raw = en.target.getAttribute('data-kd-target') || '';
                    var suf = en.target.getAttribute('data-kd-suffix') || '';
                    var num = parseFloat(raw);
                    if(isNaN(num) || num <= 0) return;
                    var isFloat = raw.indexOf('.') !== -1;
                    var t0 = performance.now();
                    function stepCnt(now){
                        var p = Math.min(1, (now - t0) / 700);
                        var cur = num * (1 - Math.pow(1 - p, 3));
                        en.target.textContent = (isFloat ? cur.toFixed(2) : String(Math.round(cur))) + suf;
                        if(p < 1) requestAnimationFrame(stepCnt);
                    }
                    requestAnimationFrame(stepCnt);
                });
            }, { threshold: 0.3 });
            statNums.forEach(function(el){ cio.observe(el); });
        }
    });

    safeInit(function initPaSchedFeedToggle(){
        document.querySelectorAll('[data-pa-sched-feed]').forEach(function(card){
            var btn = card.querySelector('[data-pa-sf-toggle]');
            if(!btn) return;
            btn.addEventListener('click', function(){
                var paused = card.classList.toggle('is-paused');
                btn.setAttribute('aria-pressed', paused ? 'true' : 'false');
                btn.textContent = paused ? 'Lanjut' : 'Jeda';
            });
        });
    });

    safeInit(function initPromoPopupModal(){
        var pop = document.getElementById('pa-promo-popup');
        if(!pop || !pop.showModal) return;
        var freq = pop.getAttribute('data-popup-freq') || 'daily';
        var key = 'pa_promo_seen_' + freq;
        var today = (new Date()).toISOString().slice(0, 10);
        try {
            if(freq === 'session' && sessionStorage.getItem(key)) return;
            if(freq === 'daily' && localStorage.getItem(key) === today) return;
        } catch(e){}
        setTimeout(function(){
            try { pop.showModal(); } catch(e){}
        }, 700);
        function markSeen(){
            try {
                if(freq === 'session') sessionStorage.setItem(key, '1');
                else if(freq === 'daily') localStorage.setItem(key, today);
            } catch(e){}
            if(pop.open) pop.close();
        }
        var cBtn = document.getElementById('pa-promo-close');
        if(cBtn) cBtn.addEventListener('click', markSeen);
        pop.addEventListener('close', markSeen);
        pop.addEventListener('click', function(e){ if(e.target === pop) markSeen(); });
    });

    safeInit(function initPaRelaasModal(){
        var dlg = document.getElementById('pa-relaas-modal');
        if(!dlg || dlg.dataset.paBound === '1') return;
        dlg.dataset.paBound = '1';

        var kickerEl = document.getElementById('pa-relaas-dlg-kicker');
        var titleEl = document.getElementById('pa-relaas-dlg-title');
        var metaGrid = document.getElementById('pa-relaas-meta-grid');
        var mNomor = document.getElementById('pa-relaas-m-nomor');
        var mJenis = document.getElementById('pa-relaas-m-jenis');
        var mPihak = document.getElementById('pa-relaas-m-pihak');
        var mTgl = document.getElementById('pa-relaas-m-tanggal');
        var driveNote = document.getElementById('pa-relaas-drive-note');
        var adminHint = document.getElementById('pa-relaas-admin-hint');
        var loader = document.getElementById('pa-relaas-loader');
        var frm = document.getElementById('pa-relaas-frame');
        var imgWrap = document.getElementById('pa-relaas-img-wrap');
        var imgEl = document.getElementById('pa-relaas-img');
        var fbCard = document.getElementById('pa-relaas-fallback');
        var fbTitle = document.getElementById('pa-relaas-fb-title');
        var fbDesc = document.getElementById('pa-relaas-fb-desc');
        var fbInlineBtn = document.getElementById('pa-relaas-fb-inline-btn');
        var fbOpen = document.getElementById('pa-relaas-fb-open');
        var archLink = document.getElementById('pa-relaas-archive-link');
        var extBtn = document.getElementById('pa-relaas-dlg-ext');
        var closeTop = document.getElementById('pa-relaas-dlg-close');
        var closeFoot = document.getElementById('pa-relaas-dlg-close-foot');

        var lastTrigger = null;
        var loadTimer = 0;
        var pendingInlineUrl = '';

        function clearStage(){
            if(loadTimer){ clearTimeout(loadTimer); loadTimer = 0; }
            pendingInlineUrl = '';
            if(loader) loader.hidden = true;
            if(frm){ frm.hidden = true; frm.setAttribute('src', 'about:blank'); }
            if(imgWrap) imgWrap.hidden = true;
            if(imgEl) imgEl.removeAttribute('src');
            if(fbCard) fbCard.hidden = true;
            if(fbInlineBtn) fbInlineBtn.hidden = true;
            if(driveNote) driveNote.hidden = true;
            if(adminHint) adminHint.hidden = true;
        }

        function closeModal(){
            if(typeof dlg.close === 'function' && dlg.open) dlg.close();
            else dlg.removeAttribute('open');
            clearStage();
            if(lastTrigger && typeof lastTrigger.focus === 'function'){
                try { lastTrigger.focus(); } catch(e){}
            }
            lastTrigger = null;
        }

        function isMobilePdfEnv(){
            var mq = window.matchMedia && window.matchMedia('(max-width: 768px)').matches;
            var ua = String(navigator.userAgent || '');
            return mq || /Android|iPhone|iPad|iPod|Mobile/i.test(ua);
        }

        function canEmbedInFrame(rawUrl){
            try {
                var u = new URL(rawUrl, window.location.origin);
                if(window.location.protocol === 'https:' && u.protocol !== 'https:') return false;
                if(u.origin === window.location.origin) return true;
                var mode = String(paCfg.cspMode || 'off');
                var origins = Array.isArray(paCfg.frameOrigins) ? paCfg.frameOrigins : [];
                if(mode === 'off' || !origins.length) return true;
                var uOrigin = u.origin.toLowerCase();
                var uHost = u.hostname.toLowerCase();
                for(var i = 0; i < origins.length; i++){
                    var tok = String(origins[i] || '').trim().toLowerCase();
                    if(!tok) continue;
                    if(tok === "'self'" && u.origin === window.location.origin) return true;
                    if(tok === uOrigin) return true;
                    var wc = tok.match(/^(https?:)\/\/\*\.([a-z0-9.-]+)$/);
                    if(wc && u.protocol === wc[1] && (uHost === wc[2] || uHost.slice(-(wc[2].length + 1)) === ('.' + wc[2]))){
                        return true;
                    }
                }
                return false;
            } catch(e){
                return false;
            }
        }

        function loadIntoFrame(url){
            if(!frm) return;
            var safe = safeHref(url);
            if(safe === '#') return;
            if(fbCard) fbCard.hidden = true;
            if(imgWrap) imgWrap.hidden = true;
            if(loader) loader.hidden = false;
            frm.hidden = false;
            frm.setAttribute('src', safe);
            if(loadTimer) clearTimeout(loadTimer);
            loadTimer = setTimeout(function(){
                if(loader) loader.hidden = true;
            }, 4000);
        }

        if(frm){
            frm.addEventListener('load', function(){
                if(loadTimer){ clearTimeout(loadTimer); loadTimer = 0; }
                if(loader) loader.hidden = true;
            });
        }
        if(imgEl){
            imgEl.addEventListener('load', function(){
                if(loader) loader.hidden = true;
            });
            imgEl.addEventListener('error', function(){
                if(loader) loader.hidden = true;
                if(imgWrap) imgWrap.hidden = true;
                if(fbCard) fbCard.hidden = false;
                if(fbTitle) fbTitle.textContent = 'Pratinjau Gambar Tidak Dapat Dimuat';
                if(fbDesc) fbDesc.textContent = 'Klik tombol di bawah untuk membuka berkas gambar langsung di tab baru.';
            });
        }
        if(fbInlineBtn){
            fbInlineBtn.addEventListener('click', function(){
                if(pendingInlineUrl) loadIntoFrame(pendingInlineUrl);
            });
        }

        function inferKind(prevUrl, openUrl){
            var p = String(prevUrl || '');
            var o = String(openUrl || prevUrl || '');
            if(/drive\.google\.com\/(?:drive\/)?folders\//i.test(o)) return 'folder';
            if(/drive\.google\.com\/file\/.*\/preview/i.test(p)) return 'gdrive';
            if(/docs\.google\.com\/.*\/preview/i.test(p)) return 'gdocs';
            if(/\.(?:jpe?g|png|webp|gif|avif|svg)(?:$|\?|\#)/i.test(p)) return 'image';
            if(/\.pdf(?:$|\?|\#)/i.test(p) || p !== '') return 'pdf';
            return o !== '' ? 'external' : 'none';
        }

        function openRelaas(info, triggerEl){
            clearStage();
            lastTrigger = triggerEl || null;
            var isDocFallback = !!info._docFallback;
            var safePrev = info.preview_url ? safeHref(info.preview_url) : '#';
            var safeOpen = info.open_url ? safeHref(info.open_url) : (safePrev !== '#' ? safePrev : '#');
            if(safePrev === '#') safePrev = '';
            if(safeOpen === '#') safeOpen = '';
            var kind = info.preview_kind || inferKind(safePrev, safeOpen);

            if(kickerEl){
                kickerEl.textContent = isDocFallback
                    ? 'Keterbukaan Informasi Publik · Pratinjau Dokumen'
                    : ((info.jenis_relaas || 'Panggilan Ghaib') + (info.jenis_perkara ? (' · ' + info.jenis_perkara) : ''));
            }
            if(titleEl) titleEl.textContent = info.title || 'Pratinjau Relaas';

            if(metaGrid){
                metaGrid.hidden = isDocFallback;
                if(!isDocFallback){
                    if(mNomor) mNomor.textContent = info.nomor || '-';
                    if(mJenis) mJenis.textContent = info.upload_relaas || info.jenis_relaas || '-';
                    var pihakTxt = info.status_pihak || info.pihak || info.ket || '-';
                    if(info.pihak && info.status_pihak && info.pihak.toLowerCase() !== info.status_pihak.toLowerCase()){
                        pihakTxt = info.status_pihak + ' — ' + info.pihak;
                    }
                    if(mPihak) mPihak.textContent = pihakTxt;
                    var tglParts = [info.tanggal || ''].filter(Boolean);
                    if(info.status_hukum) tglParts.push(info.status_hukum);
                    if(mTgl) mTgl.textContent = tglParts.length ? tglParts.join(' · ') : '-';
                }
            }

            if(archLink){
                var safeArch = info.archive_url ? safeHref(info.archive_url) : '#';
                var onGhaibPage = /\/panggilan-ghaib(?:\/|$)/i.test(String(window.location.pathname || ''));
                archLink.hidden = isDocFallback || onGhaibPage || safeArch === '#';
                if(!archLink.hidden) archLink.setAttribute('href', safeArch);
            }

            if(extBtn){
                extBtn.hidden = (safeOpen === '');
                if(safeOpen !== ''){
                    extBtn.setAttribute('href', safeOpen);
                    extBtn.textContent = (kind === 'folder') ? 'Buka Folder Drive ↗' : 'Buka / Unduh Relaas ↗';
                }
            }
            if(fbOpen){
                fbOpen.hidden = (safeOpen === '');
                if(safeOpen !== ''){
                    fbOpen.setAttribute('href', safeOpen);
                    fbOpen.textContent = (kind === 'folder') ? 'Buka Folder Drive ↗' : 'Buka / Baca Dokumen ↗';
                }
            }

            if(kind === 'image' && safePrev !== ''){
                if(loader) loader.hidden = false;
                if(imgWrap) imgWrap.hidden = false;
                if(imgEl){
                    imgEl.setAttribute('alt', info.title || 'Pratinjau Relaas');
                    imgEl.setAttribute('src', safePrev);
                }
            } else if((kind === 'gdrive' || kind === 'gdocs') && safePrev !== ''){
                if(!canEmbedInFrame(safePrev)){
                    if(fbCard) fbCard.hidden = false;
                    if(fbTitle) fbTitle.textContent = isDocFallback ? 'Dokumen Siap Dibuka di Tab Baru' : 'Berkas Relaas Siap Dibuka';
                    if(fbDesc) fbDesc.textContent = 'Pratinjau disematkan dibatasi oleh kebijakan keamanan halaman. Klik tombol di bawah untuk membuka atau mengunduh dokumen resmi secara langsung.';
                } else {
                    if(driveNote) driveNote.hidden = false;
                    if(adminHint && document.getElementById('wpadminbar')) adminHint.hidden = false;
                    loadIntoFrame(safePrev);
                }
            } else if(kind === 'pdf' && safePrev !== ''){
                if(!canEmbedInFrame(safePrev)){
                    if(fbCard) fbCard.hidden = false;
                    if(fbTitle) fbTitle.textContent = isDocFallback ? 'Dokumen Siap Dibuka di Tab Baru' : 'Berkas Relaas Siap Dibuka';
                    if(fbDesc) fbDesc.textContent = 'Berkas disimpan pada server eksternal di luar domain portal. Klik tombol di bawah untuk membuka atau mengunduh dokumen resmi secara langsung.';
                } else if(isMobilePdfEnv()){
                    pendingInlineUrl = safePrev;
                    if(fbCard) fbCard.hidden = false;
                    if(fbTitle) fbTitle.textContent = 'Pratinjau PDF (Mode Mobile)';
                    if(fbDesc) fbDesc.textContent = 'Agar teks mudah dibaca dan tidak terpotong di layar ponsel, buka berkas langsung atau tampilkan di dalam jendela ini.';
                    if(fbInlineBtn) fbInlineBtn.hidden = false;
                } else {
                    loadIntoFrame(safePrev);
                }
            } else {
                var isPostOnly = (kind === 'none' && !!info.post_url && safeOpen !== '');
                if(extBtn && isPostOnly) extBtn.textContent = 'Baca Pengumuman Lengkap ↗';
                if(fbOpen && isPostOnly) fbOpen.textContent = 'Baca Pengumuman Lengkap ↗';
                if(fbCard) fbCard.hidden = false;
                if(fbTitle){
                    fbTitle.textContent = kind === 'folder'
                        ? 'Lampiran Berupa Folder Google Drive'
                        : (isPostOnly
                            ? ('Rincian Pengumuman ' + (info.jenis_relaas || 'Relaas'))
                            : (safeOpen !== '' ? 'Berkas Relaas Siap Dibuka' : 'Rincian Pengumuman Relaas'));
                }
                if(fbDesc){
                    fbDesc.textContent = kind === 'folder'
                        ? 'Tautan relaas ini mengarah ke folder Google Drive yang tidak dapat disematkan langsung. Klik tombol di bawah untuk membuka daftar berkas resmi.'
                        : (isPostOnly
                            ? (info.ket || 'Buka halaman pengumuman untuk membaca informasi selengkapnya.')
                            : (safeOpen !== ''
                                ? (info.ket || 'Berkas resmi relaas dapat dibuka atau diunduh melalui tautan di bawah ini.')
                                : (info.ket || 'Lampiran berkas relaas belum diunggah. Pantau pembaruan pada daftar resmi pengadilan.')));
                }
            }

            if(typeof dlg.showModal === 'function'){
                if(!dlg.open) dlg.showModal();
            } else {
                dlg.setAttribute('open', 'open');
            }
        }

        document.addEventListener('click', function(e){
            if(e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
            var target = e.target && e.target.closest ? e.target.closest('[data-pa-relaas-trigger], .pa-ghaib-prev-btn, .pa-doc-preview-trigger') : null;
            if(!target) return;

            if(target.classList.contains('pa-doc-preview-trigger') && !target.hasAttribute('data-pa-relaas-trigger')){
                var dPrev = target.getAttribute('data-preview-url') || '';
                if(!dPrev) return;
                e.preventDefault();
                openRelaas({
                    _docFallback: true,
                    title: target.getAttribute('data-preview-title') || 'Pratinjau Dokumen',
                    preview_url: dPrev,
                    open_url: target.getAttribute('data-open-url') || dPrev
                }, target);
                return;
            }

            var rawJson = target.getAttribute('data-pa-relaas') || '';
            var payload = null;
            if(rawJson){
                try { payload = JSON.parse(rawJson); } catch(err) { payload = null; }
            }
            if(!payload){
                var legacyUrl = target.getAttribute('data-url') || '';
                var legacyRaw = target.getAttribute('data-raw') || legacyUrl;
                if(!legacyUrl && !legacyRaw) return;
                payload = {
                    title: target.getAttribute('data-title') || 'Pratinjau Relaas',
                    preview_url: legacyUrl,
                    open_url: legacyRaw
                };
            }
            e.preventDefault();
            openRelaas(payload, target);
        });

        if(closeTop) closeTop.addEventListener('click', closeModal);
        if(closeFoot) closeFoot.addEventListener('click', closeModal);
        dlg.addEventListener('close', function(){
            clearStage();
            if(lastTrigger && typeof lastTrigger.focus === 'function'){
                try { lastTrigger.focus(); } catch(e){}
            }
            lastTrigger = null;
        });
        dlg.addEventListener('click', function(e){
            if(e.target === dlg) closeModal();
        });
    });

    document.addEventListener('keydown', function(e){
        if((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')){
            e.preventDefault();
            if(cmdDlg && cmdDlg.open) cmdDlg.close(); else openCmd();
        } else if(e.key === 'Escape'){
            if(a11yPanel && !a11yPanel.hasAttribute('hidden')){
                setA11yOpen(false);
                if(a11yToggle) a11yToggle.focus();
            } else if(footerCredit && (footerCredit.matches(':hover') || footerCredit.contains(document.activeElement))){
                footerCredit.classList.add('is-dismissed');
            }
        }
    });
})();
<?php
    $jsRaw     = trim((string) ob_get_clean());
    $jsKey     = substr(md5((defined('PA_SINOVA_STARTER_BUILD') ? PA_SINOVA_STARTER_BUILD : '3.3.0') . '|' . md5($jsRaw)), 0, 10);
    $jsUrl     = pa_sinova_write_cached_asset('pa-a11y-' . $jsKey . '-min.js', $jsRaw);
    $jsNonce   = function_exists('pa_starter_csp_nonce') ? (string) pa_starter_csp_nonce() : '';
    $jsNonceAt = $jsNonce !== '' ? ' nonce="' . esc_attr($jsNonce) . '"' : '';
    $navCfg    = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    if (((string) ($navCfg['submenu_icons_enabled'] ?? '0')) === '1' && !empty($GLOBALS['pa_nav_used_icons']) && function_exists('pa_sinova_menu_icon_pack_catalog')) {
        $fullCat  = pa_sinova_menu_icon_pack_catalog();
        $usedBodies = array();
        foreach (array_keys((array) $GLOBALS['pa_nav_used_icons']) as $uSlug) {
            if (isset($fullCat[$uSlug]['body'])) {
                $usedBodies[$uSlug] = $fullCat[$uSlug]['body'];
            }
        }
        if (!empty($usedBodies)) {
            $jsonBodies = str_replace('</', '<\\/', (string) wp_json_encode($usedBodies));
            echo '<script id="pa-nav-icons-map" type="application/json"' . $jsNonceAt . '>' . $jsonBodies . "</script>\n";
        }
    }
    if ($jsUrl !== '') : ?>
<script id="pa-a11y-js" src="<?php echo esc_url($jsUrl); ?>" defer></script>
    <?php else : ?>
<script id="pa-a11y-js"<?php echo $jsNonceAt; ?>><?php echo $jsRaw; ?></script>
    <?php endif;
}, 95);

// 8. Widget Native WordPress: Pos / Berita berdasarkan Kategori (Sidebar, Footer, maupun Block Widget Area)
if (class_exists('WP_Widget') && !class_exists('PA_Sinova_Category_Posts_Widget')) {
    class PA_Sinova_Category_Posts_Widget extends WP_Widget {
        public function __construct() {
            parent::__construct(
                'pa_sinova_category_posts',
                'PA SINOVA — Pos per Kategori',
                array(
                    'description'                 => 'Menampilkan daftar berita, artikel, atau pos berdasarkan kategori WordPress secara ringan.',
                    'customize_selective_refresh' => true,
                )
            );
        }

        public function widget($args, $instance): void {
            $title      = trim((string) ($instance['title'] ?? ''));
            $catSlug    = trim((string) ($instance['category'] ?? ''));
            $count      = max(1, min(12, (int) ($instance['count'] ?? 5)));
            $layRaw     = (string) ($instance['layout'] ?? 'list');
            $layout     = in_array($layRaw, array('list', 'grid', 'bento', 'magazine'), true) ? $layRaw : 'list';
            $colsRaw    = (string) ($instance['columns'] ?? 'auto');
            $columns    = in_array($colsRaw, array('auto', '2', '3', '4'), true) ? $colsRaw : 'auto';
            $ordRaw     = (string) ($instance['orderby'] ?? 'date');
            $orderBy    = in_array($ordRaw, array('date', 'modified', 'rand'), true) ? $ordRaw : 'date';
            $showThumb  = !isset($instance['show_thumb']) || !empty($instance['show_thumb']) ? '1' : '0';
            $showDate   = !isset($instance['show_date']) || !empty($instance['show_date']) ? '1' : '0';
            $showEx     = !empty($instance['show_excerpt']) ? '1' : '0';
            $showBadge  = !isset($instance['show_badge']) || !empty($instance['show_badge']) ? '1' : '0';
            $showMore   = !isset($instance['show_more']) || !empty($instance['show_more']) ? '1' : '0';

            $html = function_exists('pa_sinova_render_posts_collection')
                ? pa_sinova_render_posts_collection(array(
                    'category'            => $catSlug,
                    'count'               => $count,
                    'layout'              => $layout,
                    'columns'             => $columns,
                    'orderby'             => $orderBy,
                    'show_thumb'          => $showThumb,
                    'show_date'           => $showDate,
                    'show_excerpt'        => $showEx,
                    'show_badge'          => $showBadge,
                    'show_more'           => $showMore,
                    'show_header'         => ($title === '') ? '1' : '0',
                    'force_category_mode' => true,
                    'empty_text'          => 'Belum ada publikasi pada kategori ini.',
                ))
                : '';

            if ($html === '') {
                return;
            }
            echo (string) ($args['before_widget'] ?? '');
            if ($title !== '') {
                echo (string) ($args['before_title'] ?? '') . esc_html(apply_filters('widget_title', $title, $instance, $this->id_base)) . (string) ($args['after_title'] ?? '');
            }
            echo $html;
            echo (string) ($args['after_widget'] ?? '');
        }

        public function form($instance): void {
            $title      = (string) ($instance['title'] ?? 'Berita Pilihan');
            $category   = (string) ($instance['category'] ?? '');
            $count      = max(1, min(12, (int) ($instance['count'] ?? 5)));
            $layout     = (string) ($instance['layout'] ?? 'list');
            $columns    = (string) ($instance['columns'] ?? 'auto');
            $orderBy    = (string) ($instance['orderby'] ?? 'date');
            $showThumb  = !isset($instance['show_thumb']) || !empty($instance['show_thumb']);
            $showDate   = !isset($instance['show_date']) || !empty($instance['show_date']);
            $showEx     = !empty($instance['show_excerpt']);
            $showBadge  = !isset($instance['show_badge']) || !empty($instance['show_badge']);
            $showMore   = !isset($instance['show_more']) || !empty($instance['show_more']);
            $cats       = function_exists('get_categories') ? get_categories(array('hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC')) : array();
            ?>
            <p>
                <label for="<?php echo esc_attr($this->get_field_id('title')); ?>"><strong>Judul Widget:</strong></label>
                <input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>" name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text" value="<?php echo esc_attr($title); ?>">
            </p>
            <p>
                <label for="<?php echo esc_attr($this->get_field_id('category')); ?>"><strong>Kategori WordPress (slug/ID, pisah koma bila lebih dari satu):</strong></label>
                <select class="widefat pa-wcat-pick" style="margin-bottom:4px;" onchange="if(this.value){var n=this.nextElementSibling;if(n)n.value=this.value;}">
                    <option value="">— Pilih cepat kategori (opsional) —</option>
                    <?php if (is_array($cats)) :
                        foreach ($cats as $cat) :
                            if (!is_object($cat)) continue; ?>
                            <option value="<?php echo esc_attr((string) $cat->slug); ?>" <?php selected($category, (string) $cat->slug); ?>><?php echo esc_html((string) $cat->name . ' (' . (int) $cat->count . ')'); ?></option>
                        <?php endforeach;
                    endif; ?>
                </select>
                <input class="widefat" id="<?php echo esc_attr($this->get_field_id('category')); ?>" name="<?php echo esc_attr($this->get_field_name('category')); ?>" type="text" value="<?php echo esc_attr($category); ?>" placeholder="mis. berita, artikel atau kosong = semua">
            </p>
            <p>
                <label for="<?php echo esc_attr($this->get_field_id('count')); ?>"><strong>Jumlah Tampil (1–12):</strong></label>
                <input class="small-text" id="<?php echo esc_attr($this->get_field_id('count')); ?>" name="<?php echo esc_attr($this->get_field_name('count')); ?>" type="number" min="1" max="12" value="<?php echo esc_attr((string) $count); ?>">
            </p>
            <p>
                <label for="<?php echo esc_attr($this->get_field_id('layout')); ?>"><strong>Tata Letak:</strong></label>
                <select class="widefat" id="<?php echo esc_attr($this->get_field_id('layout')); ?>" name="<?php echo esc_attr($this->get_field_name('layout')); ?>">
                    <option value="list" <?php selected($layout, 'list'); ?>>Daftar Ringkas (List Sidebar)</option>
                    <option value="grid" <?php selected($layout, 'grid'); ?>>Grid Kartu Sejajar</option>
                    <option value="bento" <?php selected($layout, 'bento'); ?>>Sorotan Bento</option>
                    <option value="magazine" <?php selected($layout, 'magazine'); ?>>Majalah (Lead + Kartu)</option>
                </select>
            </p>
            <p>
                <label for="<?php echo esc_attr($this->get_field_id('columns')); ?>"><strong>Jumlah Kolom (Mode Grid):</strong></label>
                <select class="widefat" id="<?php echo esc_attr($this->get_field_id('columns')); ?>" name="<?php echo esc_attr($this->get_field_name('columns')); ?>">
                    <option value="auto" <?php selected($columns, 'auto'); ?>>Otomatis</option>
                    <option value="2" <?php selected($columns, '2'); ?>>2 Kolom</option>
                    <option value="3" <?php selected($columns, '3'); ?>>3 Kolom</option>
                    <option value="4" <?php selected($columns, '4'); ?>>4 Kolom</option>
                </select>
            </p>
            <p>
                <label for="<?php echo esc_attr($this->get_field_id('orderby')); ?>"><strong>Urutan:</strong></label>
                <select class="widefat" id="<?php echo esc_attr($this->get_field_id('orderby')); ?>" name="<?php echo esc_attr($this->get_field_name('orderby')); ?>">
                    <option value="date" <?php selected($orderBy, 'date'); ?>>Terbaru (Tanggal Terbit)</option>
                    <option value="modified" <?php selected($orderBy, 'modified'); ?>>Terakhir Diperbarui</option>
                    <option value="rand" <?php selected($orderBy, 'rand'); ?>>Acak</option>
                </select>
            </p>
            <p>
                <label><input type="checkbox" name="<?php echo esc_attr($this->get_field_name('show_thumb')); ?>" value="1" <?php checked($showThumb); ?>> Tampilkan Gambar</label><br>
                <label><input type="checkbox" name="<?php echo esc_attr($this->get_field_name('show_date')); ?>" value="1" <?php checked($showDate); ?>> Tampilkan Tanggal</label><br>
                <label><input type="checkbox" name="<?php echo esc_attr($this->get_field_name('show_badge')); ?>" value="1" <?php checked($showBadge); ?>> Tampilkan Badge Kategori</label><br>
                <label><input type="checkbox" name="<?php echo esc_attr($this->get_field_name('show_excerpt')); ?>" value="1" <?php checked($showEx); ?>> Tampilkan Ringkasan</label><br>
                <label><input type="checkbox" name="<?php echo esc_attr($this->get_field_name('show_more')); ?>" value="1" <?php checked($showMore); ?>> Tampilkan Tombol Lihat Semua</label>
            </p>
            <?php
        }

        public function update($new_instance, $old_instance): array {
            $out                 = array();
            $out['title']        = sanitize_text_field((string) ($new_instance['title'] ?? ''));
            $out['category']     = sanitize_text_field((string) ($new_instance['category'] ?? ''));
            $out['count']        = max(1, min(12, (int) ($new_instance['count'] ?? 5)));
            $layRaw              = (string) ($new_instance['layout'] ?? 'list');
            $colsRaw             = (string) ($new_instance['columns'] ?? 'auto');
            $ordRaw              = (string) ($new_instance['orderby'] ?? 'date');
            $out['layout']       = in_array($layRaw, array('list', 'grid', 'bento', 'magazine'), true) ? $layRaw : 'list';
            $out['columns']      = in_array($colsRaw, array('auto', '2', '3', '4'), true) ? $colsRaw : 'auto';
            $out['orderby']      = in_array($ordRaw, array('date', 'modified', 'rand'), true) ? $ordRaw : 'date';
            $out['show_thumb']   = !empty($new_instance['show_thumb']) ? 1 : 0;
            $out['show_date']    = !empty($new_instance['show_date']) ? 1 : 0;
            $out['show_excerpt'] = !empty($new_instance['show_excerpt']) ? 1 : 0;
            $out['show_badge']   = !empty($new_instance['show_badge']) ? 1 : 0;
            $out['show_more']    = !empty($new_instance['show_more']) ? 1 : 0;
            return $out;
        }
    }
}

add_action('widgets_init', static function () {
    if (function_exists('register_sidebar')) {
        register_sidebar(array(
            'name'          => 'PA SINOVA — Sidebar Artikel & Laman',
            'id'            => 'pa-sinova-post-sidebar',
            'description'   => 'Area widget dinamis di samping kanan/kiri artikel berita dan laman WordPress.',
            'before_widget' => '<section id="%1$s" class="pa-sb-card pa-sb-custom-widget %2$s"><div style="padding:12px;">',
            'after_widget'  => '</div></section>',
            'before_title'  => '<div class="pa-sidebar-head" style="margin:-12px -12px 10px;">',
            'after_title'   => '</div>',
        ));
    }
    if (class_exists('PA_Sinova_Category_Posts_Widget') && function_exists('register_widget')) {
        register_widget('PA_Sinova_Category_Posts_Widget');
    }
});

add_action('add_meta_boxes', static function () {
    if (!function_exists('add_meta_box')) {
        return;
    }
    foreach (array('post', 'page') as $pt) {
        add_meta_box(
            'pa_sinova_sidebar_box',
            'PA SINOVA — Tata Letak Sidebar',
            static function ($post) {
                wp_nonce_field('pa_sinova_sidebar_meta_save', 'pa_sinova_sidebar_meta_nonce');
                $val = (string) get_post_meta((int) $post->ID, '_pa_sinova_sidebar_mode', true);
                if (!in_array($val, array('default', 'right', 'left', 'none'), true)) {
                    $val = 'default';
                }
                ?>
                <p style="margin:0 0 8px;">Atur posisi sidebar khusus untuk konten ini:</p>
                <select name="pa_sinova_sidebar_mode" style="width:100%;">
                    <option value="default" <?php selected($val, 'default'); ?>>Ikuti Pengaturan Global Hub</option>
                    <option value="right" <?php selected($val, 'right'); ?>>Sidebar di Kanan Konten</option>
                    <option value="left" <?php selected($val, 'left'); ?>>Sidebar di Kiri Konten</option>
                    <option value="none" <?php selected($val, 'none'); ?>>Lebar Penuh (Tanpa Sidebar)</option>
                </select>
                <?php
            },
            $pt,
            'side',
            'default'
        );
    }
});

add_action('save_post', static function ($postId) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (wp_is_post_revision((int) $postId)) {
        return;
    }
    if (!isset($_POST['pa_sinova_sidebar_meta_nonce']) || !wp_verify_nonce((string) wp_unslash($_POST['pa_sinova_sidebar_meta_nonce']), 'pa_sinova_sidebar_meta_save')) {
        return;
    }
    if (!current_user_can('edit_post', (int) $postId)) {
        return;
    }
    $raw = isset($_POST['pa_sinova_sidebar_mode']) ? sanitize_key((string) wp_unslash($_POST['pa_sinova_sidebar_mode'])) : 'default';
    if (!in_array($raw, array('default', 'right', 'left', 'none'), true)) {
        $raw = 'default';
    }
    update_post_meta((int) $postId, '_pa_sinova_sidebar_mode', $raw);
});
