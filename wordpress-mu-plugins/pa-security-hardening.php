<?php
/**
 * Plugin Name: PA SINOVA Starter - Security Hardening, Anti-Judol WAF, Rate Limiter, TOTP MFA & Hidden Login
 * Description: Pengamanan berlapis portal Pengadilan Agama: Brute-Force Rate Limiter, TOTP MFA RFC 6238 bawaan, idle timeout 60 menit, kebijakan password kuat, Hidden Login URL 404, OWASP Headers, proteksi folder .htaccess, Anti-Judol WAF, & CAPTCHA login.
 * Version: 3.1
 */

defined('ABSPATH') || exit;

defined('DISALLOW_FILE_EDIT') || define('DISALLOW_FILE_EDIT', true);
@ini_set('display_errors', '0');

if (function_exists('header_remove') && !headers_sent()) {
    @header_remove('X-Powered-By');
}

add_filter('xmlrpc_enabled', '__return_false');
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'wp_shortlink_wp_head');
remove_action('wp_head', 'rest_output_link_wp_head', 10);
remove_action('wp_head', 'wp_oembed_add_discovery_links', 10);
add_filter('the_generator', '__return_empty_string');
add_filter('elementor/frontend/print_generator_tag', '__return_false', 999);

function pa_starter_client_ip_hash(): string {
    $ip   = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $salt = function_exists('wp_salt') ? wp_salt('auth') : __FILE__;
    return substr(hash_hmac('sha256', $ip, $salt), 0, 24);
}

function pa_starter_security_log(string $event, string $detail = ''): void {
    if (!function_exists('get_option') || !function_exists('update_option')) {
        return;
    }
    $logs = get_option('pa_starter_security_logs', array());
    if (!is_array($logs)) {
        $logs = array();
    }
    array_unshift($logs, array(
        'at'      => gmdate('Y-m-d H:i:s') . ' UTC',
        'event'   => sanitize_key($event),
        'detail'  => substr(preg_replace('/[\r\n]+/', ' ', $detail), 0, 140),
        'ip_hash' => substr(pa_starter_client_ip_hash(), 0, 12),
    ));
    if (count($logs) > 40) {
        $logs = array_slice($logs, 0, 40);
    }
    update_option('pa_starter_security_logs', $logs, false);
}

add_action('wp_head', static function () {
    if (!is_admin()) ob_start();
}, -9999);

add_action('wp_head', static function () {
    if (!is_admin() && ob_get_level() > 0) {
        $head = (string) ob_get_clean();
        $head = preg_replace('/<meta\s+name=["\']generator["\'][^>]*>\s*/i', '', $head);
        echo $head;
    }
}, 99999);

function pa_starter_is_admin_or_login_request(): bool {
    $scriptBase = strtolower(basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')));
    return (function_exists('is_admin') && is_admin())
        || (defined('PA_SERVING_CUSTOM_LOGIN') && PA_SERVING_CUSTOM_LOGIN)
        || $scriptBase === 'wp-login.php'
        || (function_exists('is_customize_preview') && is_customize_preview());
}

add_filter('wp_headers', static function ($headers) {
    if (!is_array($headers)) {
        $headers = array();
    }
    unset($headers['X-Pingback'], $headers['x-pingback'], $headers['X-Powered-By']);
    $isAdminOrLogin = pa_starter_is_admin_or_login_request();
    if (function_exists('pa_starter_security_headers_map')) {
        $nonce = (!$isAdminOrLogin && function_exists('pa_starter_csp_nonce')) ? pa_starter_csp_nonce() : null;
        foreach (pa_starter_security_headers_map(!$isAdminOrLogin, $nonce) as $k => $v) {
            $headers[$k] = $v;
        }
    }
    return $headers;
});

// Re-emit CSP header setelah query_posts() selesai (wp_headers berjalan sebelum query_posts di WP::main)
// sehingga origin iframe pada post_content / Elementor / synced block ikut terizinkan pada hit pertama & saat admin login.
add_action('template_redirect', static function () {
    if (headers_sent() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST) || is_feed() || is_robots()) {
        return;
    }
    if (pa_starter_is_admin_or_login_request()) {
        return;
    }
    if (function_exists('pa_starter_emit_security_headers')) {
        $nonce = function_exists('pa_starter_csp_nonce') ? pa_starter_csp_nonce() : null;
        pa_starter_emit_security_headers(true, $nonce);
    }
}, -1000);

function pa_starter_rate_limit(string $bucket, int $maxHits, int $windowSec): bool {
    if (PHP_SAPI === 'cli' || !function_exists('get_transient')) {
        return true;
    }
    $key  = 'pa_rl_' . sanitize_key($bucket) . '_' . pa_starter_client_ip_hash();
    $now  = time();
    $data = get_transient($key);
    if (!is_array($data) || empty($data['e']) || (int) $data['e'] <= $now) {
        $data = array('c' => 1, 'e' => $now + max(10, $windowSec));
        set_transient($key, $data, max(10, $windowSec));
        return true;
    }
    if ((int) ($data['c'] ?? 0) >= $maxHits) {
        return false;
    }
    $data['c'] = (int) $data['c'] + 1;
    set_transient($key, $data, max(1, (int) $data['e'] - $now));
    return true;
}

add_filter('comments_open', '__return_false', 20, 2);
add_filter('pings_open', '__return_false', 20, 2);
add_filter('feed_links_show_comments_feed', '__return_false');

add_filter('robots_txt', static function ($output, $public) {
    if ((string) $public === '0') {
        return $output;
    }
    $out = (string) $output;
    if (stripos($out, 'Disallow: /?s=') === false) {
        $out .= "\nDisallow: /?s=\nDisallow: /search/\n";
    }
    if (stripos($out, 'Sitemap:') === false) {
        $out .= "\nSitemap: " . esc_url_raw(home_url('/wp-sitemap.xml')) . "\n";
    }
    if (!function_exists('pa_starter_ai_bot_enabled') || pa_starter_ai_bot_enabled()) {
        $aiAgents = array(
            'GPTBot', 'OAI-SearchBot', 'ChatGPT-User',
            'ClaudeBot', 'Claude-Web', 'anthropic-ai',
            'Google-Extended', 'Applebot-Extended',
            'Bytespider', 'Amazonbot', 'Meta-ExternalAgent', 'FacebookBot',
            'CCBot', 'PerplexityBot', 'PetalBot',
            'SemrushBot', 'AhrefsBot', 'MJ12bot', 'DotBot', 'BLEXBot', 'DataForSeoBot',
            'Baiduspider', 'SERankingBacklinksBot', 'SpiceHarvester', 'ElevenlabsCrawler',
        );
        $out .= "\n# PA SINOVA Anti-AI Crawler & Scraper Guard\n";
        foreach ($aiAgents as $ag) {
            if (stripos($out, 'User-agent: ' . $ag) === false) {
                $out .= "User-agent: {$ag}\nDisallow: /\n\n";
            }
        }
    }
    return $out;
}, 20, 2);

add_action('wp_loaded', static function () {
    if (PHP_SAPI === 'cli' || (defined('DOING_CRON') && DOING_CRON)) {
        return;
    }
    $reqUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $path   = strtolower(trim((string) parse_url($reqUri, PHP_URL_PATH), '/'));
    $base   = trim((string) parse_url((string) get_option('home', '/'), PHP_URL_PATH), '/');
    if ($base !== '' && stripos($path, $base) === 0) {
        $path = trim(substr($path, strlen($base)), '/');
    }

    if ($path === '.well-known/security.txt' || $path === 'security.txt') {
        if (!headers_sent()) {
            status_header(200);
            if (function_exists('pa_starter_emit_security_headers')) {
                pa_starter_emit_security_headers(false);
            }
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: public, max-age=86400');
            header('X-LiteSpeed-Cache-Control: public,max-age=86400');
        }
        $cfg   = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
        $email = sanitize_email((string) ($cfg['email'] ?? '')) ?: 'admin@pengadilan.go.id';
        echo "# Kebijakan Pengungkapan Kerentanan Keamanan (RFC 9116)\n";
        echo "Contact: mailto:{$email}\n";
        echo 'Expires: ' . gmdate('Y-m-d\TH:i:s\Z', time() + 180 * 86400) . "\n";
        echo "Preferred-Languages: id, en\n";
        echo 'Canonical: ' . esc_url_raw(home_url('/.well-known/security.txt')) . "\n";
        echo 'Policy: ' . esc_url_raw(home_url('/informasi-serta-merta/')) . "\n";
        exit;
    }

    if ($path === 'llms.txt') {
        if (!headers_sent()) {
            status_header(200);
            if (function_exists('pa_starter_emit_security_headers')) {
                pa_starter_emit_security_headers(false);
            }
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: public, max-age=86400');
            header('X-LiteSpeed-Cache-Control: public,max-age=86400');
        }
        $satker  = function_exists('pa_sinova_satker_name') ? pa_sinova_satker_name() : (get_bloginfo('name') ?: 'Pengadilan Agama');
        $cfg     = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
        $tzInfo  = function_exists('pa_sinova_timezone_info') ? pa_sinova_timezone_info() : array('zone' => 'WIB');
        $tzZone  = (string) ($tzInfo['zone'] ?? 'WIB');
        $addr    = trim((string) ($cfg['address'] ?? ''));
        $phone   = trim((string) ($cfg['phone'] ?? ''));
        $email   = trim((string) ($cfg['email'] ?? ''));
        $resolve = static function (string $slug): string {
            return function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url($slug) : home_url('/' . ltrim($slug, '/') . '/');
        };
        echo "# {$satker}\n\n";
        echo "> Portal Resmi Keterbukaan Informasi Publik & Layanan Peradilan ({$satker}).\n\n";
        echo "## Informasi Kontak & Layanan\n";
        echo '- Situs Resmi: ' . esc_url_raw(home_url('/')) . "\n";
        if ($addr !== '') {
            echo "- Alamat: {$addr}\n";
        }
        if ($phone !== '') {
            echo "- Telepon / WA PTSP: {$phone}\n";
        }
        if ($email !== '') {
            echo "- Email Resmi: {$email}\n";
        }
        if (function_exists('pa_sinova_ptsp_schedule')) {
            $ptspInfo = pa_sinova_ptsp_schedule($cfg);
            echo "- Jam Layanan PTSP: Senin–Kamis {$ptspInfo['mon_thu_text']} | Jumat {$ptspInfo['fri_text']}\n\n";
        } else {
            echo "- Jam Layanan PTSP: Senin–Kamis 08.00–16.30 {$tzZone} | Jumat 08.00–17.00 {$tzZone}\n\n";
        }
        echo "## Layanan Publik Utama\n";
        $services = array(
            'Jadwal Sidang & SIPP'      => 'agenda-jadwal-persidangan',
            'Pendaftaran e-Court'       => 'e-court',
            'Direktori Putusan'         => 'direktori-putusan',
            'Panjar & Radius Biaya'     => 'biaya-proses-berperkara',
            'Pengumuman Resmi'          => 'pengumuman-resmi',
            'Wilayah Yurisdiksi'        => 'wilayah-yurisdiksi',
            'Survei Pelayanan'          => 'survei-pelayanan',
            'Zona Integritas WBK/WBBM'  => 'zona-integritas',
        );
        if (!function_exists('pa_sinova_is_ghaib_enabled') || pa_sinova_is_ghaib_enabled($cfg)) {
            $services = array_slice($services, 0, 4, true)
                + array('Panggilan Ghaib' => 'panggilan-ghaib')
                + array_slice($services, 4, null, true);
        }
        foreach ($services as $lbl => $sl) {
            echo '- [' . $lbl . '](' . esc_url_raw($resolve($sl)) . ")\n";
        }
        echo "\n## Peta Situs & Kebijakan\n";
        echo '- Sitemap XML: ' . esc_url_raw(home_url('/wp-sitemap.xml')) . "\n";
        echo '- Security Policy: ' . esc_url_raw(home_url('/.well-known/security.txt')) . "\n";
        exit;
    }

    if ($path === 'sitemap.xml' && get_option('blog_public', '1') !== '0') {
        wp_safe_redirect(home_url('/wp-sitemap.xml'), 301);
        exit;
    }

    if ($path === 'manifest.webmanifest' || (isset($_GET['pa_manifest']) && $_GET['pa_manifest'] === '1')) {
        if (!headers_sent()) {
            status_header(200);
            if (function_exists('pa_starter_emit_security_headers')) {
                pa_starter_emit_security_headers(false);
            }
            header('Content-Type: application/manifest+json; charset=UTF-8');
            header('Cache-Control: public, max-age=86400');
            header('X-LiteSpeed-Cache-Control: public,max-age=86400');
        }
        $satker = function_exists('pa_sinova_satker_name') ? pa_sinova_satker_name() : (get_bloginfo('name') ?: 'Pengadilan Agama');
        $cfg    = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
        $iconSrc = trim((string) ($cfg['favicon_url'] ?? ''));
        if ($iconSrc === '') {
            $iconSrc = trim((string) ($cfg['logo_url'] ?? ''));
        }
        if ($iconSrc === '') {
            $iconSrc = home_url('/favicon.svg');
        }
        $iconType  = function_exists('pa_sinova_guess_icon_mime') ? pa_sinova_guess_icon_mime($iconSrc) : (preg_match('/\.svg(?:$|\?)/i', $iconSrc) ? 'image/svg+xml' : 'image/png');
        $iconSizes = ($iconType === 'image/svg+xml') ? 'any' : '512x512';
        echo wp_json_encode(array(
            'name'             => $satker,
            'short_name'       => mb_substr($satker, 0, 28, 'UTF-8'),
            'description'      => 'Portal Resmi Keterbukaan Informasi & Layanan Peradilan',
            'lang'             => 'id-ID',
            'start_url'        => trailingslashit(home_url('/')),
            'scope'            => trailingslashit(home_url('/')),
            'display'          => 'browser',
            'theme_color'      => '#043927',
            'background_color' => '#f4faf7',
            'icons'            => array(
                array(
                    'src'     => $iconSrc,
                    'sizes'   => $iconSizes,
                    'type'    => $iconType,
                    'purpose' => 'any maskable',
                ),
            ),
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($path === 'favicon.svg') {
        if (!headers_sent()) {
            status_header(200);
            if (function_exists('pa_starter_emit_security_headers')) {
                pa_starter_emit_security_headers(false);
            }
            header('Content-Type: image/svg+xml; charset=UTF-8');
            header('Cache-Control: public, max-age=604800');
            header('X-LiteSpeed-Cache-Control: public,max-age=86400');
        }
        echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="#043927"/><path d="M32 8L52 15V31C52 44 43.2 53.2 32 57C20.8 53.2 12 44 12 31V15L32 8Z" fill="#056e4f" stroke="#E5C158" stroke-width="3"/><path d="M32 18V43M21 25H43M21 25L17 34H25L21 25ZM43 25L39 34H47L43 25ZM26 43H38" stroke="#E5C158" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" fill="none"/></svg>';
        exit;
    }

    $assetName = '';
    if ($path === 'pa-aco-cctv.gif' || !empty($_GET['pa_aco_asset'])) {
        $assetName = 'cctv-aco.gif';
    } elseif (!empty($_GET['pa_sinova_asset'])) {
        $reqAsset = basename(sanitize_file_name((string) wp_unslash($_GET['pa_sinova_asset'])));
        $allowedAssets = array(
            'cctv-aco.gif',
            'dummy-gedung-pa.svg',
            'dummy-pimpinan.svg',
            'dummy-berita-1.svg',
            'dummy-berita-2.svg',
            'dummy-berita-3.svg',
            'dummy-struktur-organisasi.svg',
            'flyer-alur-berperkara.svg',
            'flyer-layanan-disabilitas.svg',
            'flyer-panjar-biaya.svg',
            'flyer-pengaduan-siwas.svg',
            'flyer-prodeo-posbakum.svg',
        );
        if (in_array($reqAsset, $allowedAssets, true)) {
            $assetName = $reqAsset;
        }
    }

    if ($assetName !== '') {
        $candidates = array();
        if (defined('PA_SINOVA_ASSETS_DIR')) {
            $candidates[] = rtrim((string) PA_SINOVA_ASSETS_DIR, '/\\') . '/' . $assetName;
        }
        $candidates[] = __DIR__ . '/assets/' . $assetName;
        if (defined('WPMU_PLUGIN_DIR')) {
            $candidates[] = rtrim((string) WPMU_PLUGIN_DIR, '/\\') . '/assets/' . $assetName;
        }
        if (defined('WP_PLUGIN_DIR')) {
            $candidates[] = rtrim((string) WP_PLUGIN_DIR, '/\\') . '/pa-sinova-starter/wordpress-mu-plugins/assets/' . $assetName;
        }
        $assetPath = '';
        foreach ($candidates as $cand) {
            if (is_file($cand) && is_readable($cand)) {
                $assetPath = $cand;
                break;
            }
        }
        if ($assetPath !== '') {
            $mtime = (int) (@filemtime($assetPath) ?: time());
            $size  = (int) (@filesize($assetPath) ?: 0);
            $etag  = '"' . md5($mtime . ':' . $size . ':' . $assetName) . '"';
            $isSvg = (strtolower((string) pathinfo($assetName, PATHINFO_EXTENSION)) === 'svg');
            if (!headers_sent()) {
                if (function_exists('pa_starter_emit_security_headers')) {
                    pa_starter_emit_security_headers(false);
                }
                header('Content-Type: ' . ($isSvg ? 'image/svg+xml; charset=UTF-8' : 'image/gif'));
                header('Cache-Control: public, max-age=604800');
                header('ETag: ' . $etag);
            }
            $ifNoneMatch = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
            if ($ifNoneMatch !== '' && strpos($ifNoneMatch, $etag) !== false) {
                status_header(304);
                exit;
            }
            if (!headers_sent()) {
                status_header(200);
                if ($size > 0) {
                    header('Content-Length: ' . $size);
                }
            }
            @readfile($assetPath);
            exit;
        }
    }
}, 0);

add_filter('rest_pre_dispatch', static function ($result, $server, $request) {
    if (!is_user_logged_in() && $request instanceof WP_REST_Request) {
        $route = (string) $request->get_route();
        if (
            $route === '/wp/v2/users'
            || strpos($route, '/wp/v2/users/') === 0
            || $route === '/wp/v2/comments'
            || strpos($route, '/wp/v2/comments/') === 0
            || strpos($route, '/oembed/1.0/proxy') === 0
        ) {
            return new WP_Error('rest_cannot_list_users', 'Akses endpoint dibatasi kebijakan keamanan.', array('status' => 403));
        }
    }
    return $result;
}, 10, 3);

add_action('template_redirect', static function () {
    if (is_admin() || is_user_logged_in()) return;
    if (is_author() || (isset($_GET['author']) && $_GET['author'] !== '')) {
        wp_safe_redirect(home_url('/'), 301);
        exit;
    }
}, 1);

// Amankan direktori dokumen agar tidak bisa mengeksekusi PHP ataupun directory listing
add_action('admin_init', static function () {
    if (get_option('pa_starter_uploads_hardened') === '1') {
        return;
    }
    $docsRoot = WP_CONTENT_DIR . '/uploads/sinova-docs';
    if (!is_dir($docsRoot)) {
        wp_mkdir_p($docsRoot);
    }
    $hta = $docsRoot . '/.htaccess';
    if (is_dir($docsRoot) && !is_file($hta)) {
        $rules = "Options -Indexes\n"
            . "<FilesMatch \"\\.(php[0-9]*|phtml|phar|pht|cgi|pl|py|sh|asp|aspx)$\">\n"
            . "  <IfModule mod_authz_core.c>\n    Require all denied\n  </IfModule>\n"
            . "  <IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n  </IfModule>\n"
            . "</FilesMatch>\n"
            . "<IfModule mod_headers.c>\n  Header set X-Content-Type-Options \"nosniff\"\n</IfModule>\n";
        @file_put_contents($hta, $rules, LOCK_EX);
    }
    if (is_dir($docsRoot) && !is_file($docsRoot . '/index.php')) {
        @file_put_contents($docsRoot . '/index.php', "<?php // Silence is golden.\n", LOCK_EX);
    }
    update_option('pa_starter_uploads_hardened', '1', false);
});

// Layer 1 WAF: Anti-Judol & Webshell Probes
(static function () {
    if (PHP_SAPI === 'cli') {
        return;
    }
    $rawUri  = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $reqPath = (string) parse_url($rawUri, PHP_URL_PATH);
    $isAdminPath = ($reqPath !== '' && preg_match('#^/(?:[^/]+/)?wp-admin(?:/|$)#i', $reqPath));
    $rawQs   = (string) ($_SERVER['QUERY_STRING'] ?? '');
    $ua      = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $decoded = strtolower(rawurldecode($rawUri . ' ' . $rawQs));

    $block = static function ($reason) use ($rawUri) {
        if (!headers_sent()) {
            status_header(403);
            header('Content-Type: application/json; charset=UTF-8');
            header('X-PA-WAF-Block: ' . $reason);
        }
        echo json_encode(array('ok' => false, 'code' => 403, 'reason' => $reason));
        exit;
    };

    if (preg_match('#/(wp-comments-post|wp-trackback)\.php\b#i', $rawUri)) {
        $block('comments-trackback-disabled');
    }
    if (preg_match('#\b(alfa|wso|c99|r57|b374k|adminer|filemanager)\.php\b#i', $decoded)
        || preg_match('#(eval\s*\(\s*base64_decode|passthru\s*\(|shell_exec\s*\()#i', $decoded)
    ) {
        $block('webshell-probe');
    }
    if (!$isAdminPath) {
        if (preg_match('#(\bunion\b[\s+/%]+(?:all[\s+/%]+)?\bselect\b|information_schema|\.\./\.\./etc/passwd|<script\b|javascript\s*:)#i', $decoded)) {
            $block('sqli-lfi-xss');
        }
        if (preg_match('#(slot[\s_-]*gacor|situs[\s_-]*judi|togel[\s_-]*online|mahjong[\s_-]*ways|gates[\s_-]*of[\s_-]*olympus|\bmaxwin\b|rtp[\s_-]*slot|\bsbobet\b|pragmatic[\s_-]*play|bandar[\s_-]*togel)#i', $decoded)) {
            $block('anti-judol-uri');
        }
    }
    if ($ua !== '' && preg_match('#\b(sqlmap|nikto|acunetix|havij|wpscan|masscan)\b#i', $ua)) {
        $block('scanner-ua');
    }
    if ($ua !== '' && !(defined('DOING_CRON') && DOING_CRON)
        && !$isAdminPath
        && function_exists('pa_starter_ai_bot_enabled') && pa_starter_ai_bot_enabled()
        && function_exists('pa_starter_is_blocked_ai_bot') && pa_starter_is_blocked_ai_bot($ua)
    ) {
        if (!headers_sent()) {
            status_header(403);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Retry-After: 86400');
            header('X-Robots-Tag: noindex, nofollow');
            header('X-PA-WAF-Block: ai-crawler-bot');
        }
        echo "403 Forbidden - AI/Scraper Crawler Blocked by PA SINOVA Anti-Bot Guard.\n";
        exit;
    }
})();

// Rate-limiter ringan untuk kueri pencarian publik (/?s=...) agar bot search flood tidak membebani database
add_action('init', static function () {
    if (PHP_SAPI === 'cli' || is_admin() || is_user_logged_in() || wp_doing_cron()) {
        return;
    }
    if (!isset($_GET['s']) || trim((string) $_GET['s']) === '') {
        return;
    }
    if (!pa_starter_rate_limit('pub_search', 20, 60)) {
        if (!headers_sent()) {
            status_header(429);
            header('Retry-After: 60');
            header('X-Robots-Tag: noindex, nofollow');
            header('Content-Type: text/plain; charset=UTF-8');
        }
        echo "429 Too Many Requests - Terlalu banyak permintaan pencarian beruntun. Silakan coba 1 menit lagi.\n";
        exit;
    }
}, 1);

// Layer 2: Database Content Guard (dinamis memakai domain site saat ini)
function pa_starter_content_guard_violation(string $title, string $content): ?array {
    $combined = $title . "\n" . $content;
    // Hindari false-positive berita resmi PA (misal: "Perceraian Akibat Judi Online"); blokir hanya frasa promosi spam judol
    if (preg_match('/\b(slot\s+gacor|situs\s+judi\s+online|situs\s+toto|bandar\s+togel|rtp\s+live|daftar\s+slot|maxwin\s+hari\s+ini|link\s+slot\s+gacor|agen\s+slot\s+terpercaya)\b/i', $combined)) {
        return array(
            'event'   => 'content-judol-blocked',
            'message' => 'Penyimpanan dibatalkan oleh Anti-Judol Guard.',
        );
    }
    $host = preg_quote((string) parse_url(home_url('/'), PHP_URL_HOST), '/');
    // Batasi deteksi cloaking hanya di dalam blok tersembunyi yang sama sambil mengizinkan tautan resmi & layanan media tepercaya
    if ($host !== '' && preg_match('/<(div|span|p|section)\b[^>]*style=["\'][^"\']*(?:display\s*:\s*none|visibility\s*:\s*hidden|left\s*:\s*-\d{3,}px)[^"\']*["\'][^>]*>(?:(?!<\/\1>).){0,400}<a\s+[^>]*href=["\']https?:\/\/(?!(?:[a-z0-9.-]*\.)?(?:' . $host . '|mahkamahagung\.go\.id|badilag\.net|go\.id|drive\.google\.com|docs\.google\.com|youtube\.com|youtu\.be|wa\.me)\b)/is', $content)) {
        return array(
            'event'   => 'content-cloaking-blocked',
            'message' => 'Penyimpanan dibatalkan oleh Cloaking Guard.',
        );
    }
    return null;
}

add_filter('wp_insert_post_data', static function ($data) {
    if (!is_array($data)) return $data;
    // Izinkan proses impor resmi WordPress/Joomla (FG Joomla to WordPress / WXR Importer) dan handler REST yang memiliki filter WP_Error sendiri
    if ((defined('WP_IMPORTING') && WP_IMPORTING) || (defined('REST_REQUEST') && REST_REQUEST)) {
        return $data;
    }
    $violation = pa_starter_content_guard_violation((string) ($data['post_title'] ?? ''), (string) ($data['post_content'] ?? ''));
    if ($violation !== null) {
        pa_starter_security_log($violation['event'], (string) ($data['post_title'] ?? ''));
        wp_die(esc_html($violation['message']), 'Blokir Keamanan', array('response' => 403));
    }
    return $data;
}, 10, 1);

foreach (array('rest_pre_insert_post', 'rest_pre_insert_page') as $paRestHook) {
    add_filter($paRestHook, static function ($preparedPost, $request) {
        if (!is_object($preparedPost)) {
            return $preparedPost;
        }
        $title     = (string) ($preparedPost->post_title ?? '');
        $content   = (string) ($preparedPost->post_content ?? '');
        $violation = pa_starter_content_guard_violation($title, $content);
        if ($violation !== null) {
            pa_starter_security_log($violation['event'], $title);
            return new WP_Error('pa_security_guard', $violation['message'], array('status' => 403));
        }
        return $preparedPost;
    }, 10, 2);
}

add_filter('wp_handle_upload_prefilter', static function ($file) {
    if (!is_array($file) || empty($file['name'])) return $file;
    if (preg_match('/\.(php[0-9]*|phtml|phar|pht|cgi|pl|py|sh|asp|aspx|htaccess)(\.|$)/i', (string) $file['name'])) {
        pa_starter_security_log('upload-ext-blocked', (string) $file['name']);
        $file['error'] = 'Ekstensi berkas ditolak kebijakan keamanan.';
    }
    return $file;
});

// Layer 3: Brute-Force Login Rate Limiter (5x gagal / 15 menit) + Dual-Mode Login CAPTCHA
function pa_starter_is_valid_turnstile_key(string $key): bool {
    $k = trim($key);
    if ($k === '') {
        return false;
    }
    // Kunci resmi Cloudflare Turnstile diawali 0x4... (produksi) atau 1x/2x/3x... (kunci uji resmi Cloudflare).
    return (bool) preg_match('/^[0-3]x[A-Za-z0-9_-]{18,128}$/', $k);
}

function pa_starter_turnstile_disabled(?bool $override = null): bool {
    if ($override !== null) {
        return $override;
    }
    return defined('PA_DISABLE_TURNSTILE') && PA_DISABLE_TURNSTILE;
}

function pa_starter_turnstile_verification_hash(string $siteKey, string $secretKey, string $host = ''): string {
    $resolvedHost = strtolower(trim($host !== '' ? $host : (string) wp_parse_url(home_url('/'), PHP_URL_HOST)));
    return hash_hmac('sha256', trim($siteKey) . '|' . $resolvedHost, trim($secretKey));
}

function pa_starter_probe_turnstile_secret(string $secretKey, string $testToken = ''): array {
    $secret = trim($secretKey);
    if ($secret === '' || !pa_starter_is_valid_turnstile_key($secret)) {
        return array(
            'ok'            => false,
            'live_verified' => false,
            'code'          => 'invalid_format',
            'message'       => 'Format Turnstile Secret Key tidak valid.',
        );
    }
    $token = trim($testToken);
    $res   = wp_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify', array(
        'timeout' => 8,
        'body'    => array(
            'secret'   => $secret,
            'response' => ($token !== '' ? $token : 'XXXX.DUMMY.TOKEN.XXXX'),
        ),
    ));
    if (is_wp_error($res)) {
        return array(
            'ok'            => false,
            'live_verified' => false,
            'code'          => 'network_error',
            'message'       => 'Server hosting gagal menghubungi Cloudflare Turnstile (siteverify). Turnstile ditahan agar admin tidak terkunci.',
        );
    }
    $httpCode = (int) wp_remote_retrieve_response_code($res);
    $json     = json_decode((string) wp_remote_retrieve_body($res), true);
    if ($httpCode !== 200 || !is_array($json)) {
        return array(
            'ok'            => false,
            'live_verified' => false,
            'code'          => 'network_error',
            'message'       => 'Respons server Cloudflare Turnstile tidak valid (HTTP ' . $httpCode . '). Turnstile ditahan agar admin tidak terkunci.',
        );
    }
    $errCodes = (!empty($json['error-codes']) && is_array($json['error-codes'])) ? array_map('strval', $json['error-codes']) : array();
    if (in_array('invalid-input-secret', $errCodes, true)) {
        return array(
            'ok'            => false,
            'live_verified' => false,
            'code'          => 'invalid_secret',
            'message'       => 'Secret Key ditolak Cloudflare (invalid-input-secret). Pastikan Site Key & Secret Key tidak tertukar.',
        );
    }
    if ($token !== '') {
        if (!empty($json['success'])) {
            $respHost = strtolower(trim((string) ($json['hostname'] ?? '')));
            $siteHost = strtolower(trim((string) wp_parse_url(home_url('/'), PHP_URL_HOST)));
            $hostOk   = ($respHost === '' || $siteHost === '' || $respHost === $siteHost || in_array($respHost, array('localhost', '127.0.0.1'), true));
            if ($hostOk) {
                return array(
                    'ok'            => true,
                    'live_verified' => true,
                    'code'          => 'verified',
                    'hostname'      => $respHost,
                    'message'       => '',
                );
            }
            return array(
                'ok'            => true,
                'live_verified' => false,
                'code'          => 'hostname_mismatch',
                'hostname'      => $respHost,
                'message'       => 'Hostname widget Turnstile (' . $respHost . ') berbeda dengan domain situs ini (' . $siteHost . ').',
            );
        }
        return array(
            'ok'            => true,
            'live_verified' => false,
            'code'          => 'token_unverified',
            'message'       => 'Secret Key dikenali, tetapi token uji widget belum terverifikasi.',
        );
    }
    return array(
        'ok'            => true,
        'live_verified' => false,
        'code'          => 'secret_valid',
        'message'       => '',
    );
}

function pa_starter_turnstile_config_status(?array $cfgOverride = null, ?bool $disableOverride = null): array {
    if (pa_starter_turnstile_disabled($disableOverride)) {
        return array(
            'status'     => 'disabled',
            'site_key'   => '',
            'secret_key' => '',
            'reason'     => 'Dinonaktifkan sementara melalui konstanta PA_DISABLE_TURNSTILE di wp-config.php.',
        );
    }
    $cfg = is_array($cfgOverride)
        ? $cfgOverride
        : (function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array());
    $siteKey   = trim((string) ($cfg['turnstile_site_key'] ?? ''));
    $secretKey = trim((string) ($cfg['turnstile_secret_key'] ?? ''));
    if ($siteKey === '' && $secretKey === '') {
        return array('status' => 'off', 'site_key' => '', 'secret_key' => '', 'reason' => '');
    }
    if ($siteKey === '' || $secretKey === '') {
        return array(
            'status'     => 'invalid',
            'site_key'   => '',
            'secret_key' => '',
            'reason'     => 'Turnstile Site Key dan Secret Key harus diisi keduanya (bukan hanya salah satu).',
        );
    }
    if (!pa_starter_is_valid_turnstile_key($siteKey) || !pa_starter_is_valid_turnstile_key($secretKey)) {
        return array(
            'status'     => 'invalid',
            'site_key'   => '',
            'secret_key' => '',
            'reason'     => 'Format Turnstile Site Key / Secret Key tidak valid (kemungkinan terisi autofill username/password browser). Kunci Cloudflare Turnstile harus berawalan 0x4... dan minimal 20 karakter.',
        );
    }
    if (hash_equals($siteKey, $secretKey)) {
        return array(
            'status'     => 'invalid',
            'site_key'   => '',
            'secret_key' => '',
            'reason'     => 'Turnstile Site Key dan Secret Key tidak boleh bernilai sama.',
        );
    }
    $hasConstOverride = (defined('PA_TURNSTILE_SITE_KEY') && trim((string) PA_TURNSTILE_SITE_KEY) !== '')
        || (defined('PA_TURNSTILE_SECRET_KEY') && trim((string) PA_TURNSTILE_SECRET_KEY) !== '');
    if ($cfgOverride === null && !$hasConstOverride && isset($cfg['turnstile_verified_hash']) && (string) $cfg['turnstile_verified_hash'] === 'pending') {
        return array(
            'status'     => 'unverified',
            'site_key'   => '',
            'secret_key' => '',
            'reason'     => 'Widget Turnstile belum lulus uji muat di domain ini; halaman login tetap memakai CAPTCHA offline bawaan agar admin tidak terkunci.',
        );
    }
    return array(
        'status'     => 'active',
        'site_key'   => $siteKey,
        'secret_key' => $secretKey,
        'reason'     => '',
    );
}

function pa_starter_login_turnstile(?array $cfgOverride = null, ?bool $disableOverride = null): ?array {
    $st = pa_starter_turnstile_config_status($cfgOverride, $disableOverride);
    if (($st['status'] ?? '') === 'active') {
        return array('site_key' => $st['site_key'], 'secret_key' => $st['secret_key']);
    }
    return null;
}

function pa_starter_has_third_party_turnstile_login(): bool {
    if (function_exists('cfturnstile_field_login') || class_exists('Simple_Cloudflare_Turnstile') || defined('SIMPLE_CLOUDFLARE_TURNSTILE_VERSION')) {
        return true;
    }
    if (function_exists('get_option')) {
        $activePlugins = get_option('active_plugins', array());
        if (is_array($activePlugins)) {
            foreach ($activePlugins as $plugFile) {
                if (is_string($plugFile) && preg_match('/(?:^|\/)(?:simple-cloudflare-turnstile|wp-cloudflare-turnstile|cf-turnstile|easy-cloudflare-turnstile)(?:\/|\.php$)/i', $plugFile)) {
                    return true;
                }
            }
        }
    }
    $wpScripts = $GLOBALS['wp_scripts'] ?? null;
    if (is_object($wpScripts) && !empty($wpScripts->registered) && is_array($wpScripts->registered)) {
        foreach ($wpScripts->registered as $handle => $dep) {
            if ((string) $handle === 'cf-turnstile' || !is_object($dep)) {
                continue;
            }
            $src = (string) ($dep->src ?? '');
            if ($src !== '' && stripos($src, 'challenges.cloudflare.com/turnstile/') !== false) {
                return true;
            }
        }
    }
    return false;
}

function pa_starter_generate_math_captcha_challenge(): array {
    $a     = wp_rand(2, 9);
    $b     = wp_rand(1, 9);
    $exp   = (string) (time() + 900);
    $nonce = wp_generate_password(12, false, false);
    $sig   = hash_hmac('sha256', ($a + $b) . '|' . $exp . '|' . $nonce . '|' . pa_starter_client_ip_hash(), wp_salt('auth'));
    return array(
        'a'     => $a,
        'b'     => $b,
        'token' => base64_encode($exp . '|' . $nonce . '|' . $sig),
    );
}

function pa_starter_verify_math_captcha_submission(string $ansField = 'pa_captcha_ans', string $tokField = 'pa_captcha_token') {
    $ans   = trim((string) ($_POST[$ansField] ?? ''));
    $raw   = base64_decode((string) ($_POST[$tokField] ?? ''), true);
    $parts = is_string($raw) ? explode('|', $raw) : array();
    $ipHash = pa_starter_client_ip_hash();
    if (count($parts) !== 3 || !ctype_digit($parts[0]) || (int) $parts[0] < time() || !preg_match('/^[a-zA-Z0-9_-]{6,64}$/', $parts[1])) {
        return new WP_Error('pa_captcha_expired', '<strong>Keamanan:</strong> Sesi CAPTCHA kedaluwarsa, muat ulang halaman.');
    }
    $expected = hash_hmac('sha256', $ans . '|' . $parts[0] . '|' . $parts[1] . '|' . $ipHash, wp_salt('auth'));
    if (!hash_equals($expected, $parts[2])) {
        return new WP_Error('pa_captcha_wrong', '<strong>Keamanan:</strong> Jawaban verifikasi salah.');
    }
    $usedKey = 'pa_cap_used_' . md5($parts[1] . '|' . $ipHash);
    if (get_transient($usedKey)) {
        return new WP_Error('pa_captcha_expired', '<strong>Keamanan:</strong> Sesi CAPTCHA sudah digunakan, muat ulang halaman.');
    }
    set_transient($usedKey, 1, 900);
    return true;
}

add_action('login_enqueue_scripts', static function () {
    if (pa_starter_login_turnstile() !== null && !pa_starter_has_third_party_turnstile_login()) {
        wp_enqueue_script('cf-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, true);
    }
    echo '<style>.pa-captcha-box{margin:0 0 16px;padding:12px 14px;border:1.5px solid #C9A227;border-radius:8px;background:#f4faf7}.pa-captcha-box label{display:block;font-weight:700;color:#056e4f;margin-bottom:6px;font-size:13px}.pa-captcha-box input[type="text"]{width:100%;margin-bottom:0!important;font-size:16px;padding:6px 10px;border:1px solid #056e4f;border-radius:6px}.pa-ts-head{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px}.pa-ts-head label{margin:0}.pa-ts-reload,.pa-ts-fb-trigger{background:none;border:0;padding:0;color:#056e4f;font-size:12px;font-weight:700;cursor:pointer;text-decoration:underline}.pa-ts-note{margin:6px 0 0;font-size:12px;line-height:1.45;color:#92400e}.pa-ts-fb-wrap{margin-top:10px;padding-top:10px;border-top:1px dashed #d97706}.pa-hp-wrap{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;opacity:0}</style>';
});

add_action('login_form', static function () {
    $ts = pa_starter_login_turnstile();
    echo '<div class="pa-hp-wrap" aria-hidden="true"><label for="pa_hp_website">Website</label><input type="text" name="pa_hp_website" id="pa_hp_website" value="" tabindex="-1" autocomplete="off"></div>';
    if ($ts !== null) {
        if (pa_starter_has_third_party_turnstile_login()) {
            return;
        }
        $fb = pa_starter_generate_math_captcha_challenge();
        $nonceAttr = function_exists('pa_starter_csp_nonce') ? ' nonce="' . esc_attr((string) pa_starter_csp_nonce()) . '"' : '';
        echo '<div class="pa-captcha-box" id="pa-ts-box">';
        echo '<div class="pa-ts-head"><label>Verifikasi Cloudflare Turnstile</label><button type="button" class="pa-ts-reload" id="pa-ts-reload-btn">&#8635; Muat Ulang</button></div>';
        echo '<div class="cf-turnstile" id="pa-cf-turnstile-box" data-sitekey="' . esc_attr($ts['site_key']) . '" data-theme="light" data-action="login" data-callback="paSinovaTsOk" data-error-callback="paSinovaTsErr" data-expired-callback="paSinovaTsExp"></div>';
        echo '<input type="hidden" name="pa_ts_fallback_reason" id="pa_ts_fallback_reason" value="">';
        echo '<p class="pa-ts-note" id="pa-ts-status" hidden></p>';
        echo '<div class="pa-ts-fb-wrap" id="pa-ts-fallback-math" hidden>';
        echo '<p class="pa-ts-note" style="margin:0 0 8px;">Widget Cloudflare Turnstile gagal dimuat di jaringan/domain ini. Gunakan verifikasi hitung cadangan berikut agar tetap dapat login:</p>';
        echo '<label for="pa_ts_fb_ans">Verifikasi Cadangan: Berapa hasil <strong>' . esc_html($fb['a'] . ' + ' . $fb['b']) . '</strong>?</label>';
        echo '<input type="text" id="pa_ts_fb_ans" name="pa_ts_fb_ans" inputmode="numeric" pattern="[0-9]*" autocomplete="off">';
        echo '<input type="hidden" name="pa_ts_fb_token" value="' . esc_attr($fb['token']) . '">';
        echo '</div>';
        echo '</div>';
        echo '<script' . $nonceAttr . '>(function(){'
            . 'var ok=false,fbOn=false,box=document.getElementById("pa-ts-fallback-math"),ans=document.getElementById("pa_ts_fb_ans"),rsn=document.getElementById("pa_ts_fallback_reason"),st=document.getElementById("pa-ts-status"),rl=document.getElementById("pa-ts-reload-btn"),frm=document.getElementById("loginform");'
            . 'function showFb(reason){if(fbOn)return;fbOn=true;if(rsn)rsn.value=reason||"client_fallback";if(box)box.hidden=false;if(ans)ans.required=true;if(st){st.hidden=true;}}'
            . 'function setStatus(txt,withBtn){if(!st)return;st.textContent="";st.appendChild(document.createTextNode(txt+" "));if(withBtn){var b=document.createElement("button");b.type="button";b.className="pa-ts-fb-trigger";b.textContent="Gunakan Verifikasi Hitung Cadangan";b.addEventListener("click",function(){showFb("manual_fallback");});st.appendChild(b);}st.hidden=false;}'
            . 'window.paSinovaTsOk=function(){ok=true;if(st)st.hidden=true;};'
            . 'window.paSinovaTsErr=function(code){ok=false;showFb("err:"+(code||"widget_error"));};'
            . 'window.paSinovaTsExp=function(){ok=false;if(window.turnstile&&typeof window.turnstile.reset==="function"){try{window.turnstile.reset("#pa-cf-turnstile-box");}catch(e){showFb("expired_reset_fail");}}};'
            . 'if(rl){rl.addEventListener("click",function(){ok=false;if(window.turnstile&&typeof window.turnstile.reset==="function"){try{window.turnstile.reset("#pa-cf-turnstile-box");setStatus("Memuat ulang verifikasi Turnstile...",true);}catch(e){showFb("reload_error");}}else{showFb("script_unavailable");}});}'
            . 'setTimeout(function(){if(ok||fbOn)return;var inp=frm?frm.querySelector("input[name=\"cf-turnstile-response\"]"):null;if(inp&&inp.value){ok=true;return;}if(typeof window.turnstile==="undefined"){showFb("script_blocked");}else{setStatus("Verifikasi Turnstile belum selesai.",true);}},6500);'
            . 'if(frm){frm.addEventListener("submit",function(ev){if(fbOn)return;var inp=frm.querySelector("input[name=\"cf-turnstile-response\"]");if(!inp||!inp.value){ev.preventDefault();setStatus("Harap tunggu verifikasi Turnstile selesai atau:",true);}});}'
            . '})();</script>';
        return;
    }
    $ch = pa_starter_generate_math_captcha_challenge();
    echo '<div class="pa-captcha-box"><label for="pa_captcha_ans">Verifikasi Keamanan: Berapa hasil <strong>' . esc_html("{$ch['a']} + {$ch['b']}") . '</strong>?</label><input type="text" id="pa_captcha_ans" name="pa_captcha_ans" inputmode="numeric" pattern="[0-9]*" autocomplete="off" required><input type="hidden" name="pa_captcha_token" value="' . esc_attr($ch['token']) . '"></div>';
});

add_filter('authenticate', static function ($user) {
    if ((defined('WP_CLI') && WP_CLI) || (defined('REST_REQUEST') && REST_REQUEST) || (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST) || wp_doing_cron()) return $user;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset($_POST['log'], $_POST['pwd'])) return $user;

    $reject = static function (string $code, string $msg): WP_Error {
        remove_filter('authenticate', 'wp_authenticate_username_password', 20);
        remove_filter('authenticate', 'wp_authenticate_email_password', 20);
        return new WP_Error($code, $msg);
    };

    $ipHash = pa_starter_client_ip_hash();
    if (get_transient('pa_bf_lock_' . $ipHash)) {
        return $reject('pa_rate_limited', '<strong>Keamanan:</strong> Terlalu banyak percobaan login gagal. Silakan tunggu 15 menit.');
    }
    if (!empty($_POST['pa_hp_website'])) {
        pa_starter_security_log('login-honeypot', sanitize_user((string) $_POST['log']));
        return $reject('pa_captcha_failed', '<strong>Keamanan:</strong> Verifikasi anti-bot gagal.');
    }

    $ts = pa_starter_login_turnstile();
    if ($ts !== null) {
        if (pa_starter_has_third_party_turnstile_login() && !isset($_POST['pa_ts_fallback_reason'])) {
            return $user;
        }
        $resp     = sanitize_text_field(wp_unslash((string) ($_POST['cf-turnstile-response'] ?? '')));
        $fbReason = sanitize_text_field(wp_unslash((string) ($_POST['pa_ts_fallback_reason'] ?? '')));
        $hasFbAns = isset($_POST['pa_ts_fb_ans'], $_POST['pa_ts_fb_token']) && trim((string) $_POST['pa_ts_fb_ans']) !== '';
        if ($resp === '') {
            if ($fbReason !== '' && $hasFbAns) {
                $fbCheck = pa_starter_verify_math_captcha_submission('pa_ts_fb_ans', 'pa_ts_fb_token');
                if ($fbCheck === true) {
                    pa_starter_security_log('login-turnstile-client-fallback', sanitize_user((string) $_POST['log']) . ' (' . $fbReason . ')');
                    set_transient('pa_sinova_ts_runtime_warn', $fbReason, DAY_IN_SECONDS);
                    return $user;
                }
                return $reject($fbCheck->get_error_code(), $fbCheck->get_error_message());
            }
            return $reject('pa_turnstile_missing', '<strong>Keamanan:</strong> Harap selesaikan verifikasi Turnstile.');
        }
        $res = wp_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify', array(
            'timeout' => 8,
            'body'    => array('secret' => $ts['secret_key'], 'response' => $resp),
        ));
        $tsJson = !is_wp_error($res) ? json_decode((string) wp_remote_retrieve_body($res), true) : null;
        if (is_wp_error($res) || !is_array($tsJson) || empty($tsJson['success'])) {
            $errCodes = (is_array($tsJson) && !empty($tsJson['error-codes']) && is_array($tsJson['error-codes']))
                ? array_map('sanitize_key', array_slice($tsJson['error-codes'], 0, 3))
                : array();
            $tsErr = is_wp_error($res)
                ? ('http:' . $res->get_error_code())
                : (!empty($errCodes) ? implode(',', $errCodes) : 'verify-failed');
            $serverRecoverable = is_wp_error($res)
                || in_array('invalid-input-secret', $errCodes, true)
                || in_array('timeout-or-duplicate', $errCodes, true)
                || in_array('internal-error', $errCodes, true)
                || ($fbReason !== '' && $hasFbAns);
            if ($serverRecoverable && $hasFbAns && pa_starter_verify_math_captcha_submission('pa_ts_fb_ans', 'pa_ts_fb_token') === true) {
                pa_starter_security_log('login-turnstile-server-fallback', sanitize_user((string) $_POST['log']) . ' (' . ($tsErr ?: $fbReason) . ')');
                set_transient('pa_sinova_ts_runtime_warn', ($tsErr !== '' ? $tsErr : $fbReason), DAY_IN_SECONDS);
                return $user;
            }
            pa_starter_security_log('login-turnstile-fail', sanitize_user((string) $_POST['log']) . ' (' . $tsErr . ')');
            return $reject('pa_turnstile_failed', '<strong>Keamanan:</strong> Token Turnstile tidak valid.');
        }
        return $user;
    }

    $mathCheck = pa_starter_verify_math_captcha_submission('pa_captcha_ans', 'pa_captcha_token');
    if ($mathCheck !== true) {
        if ($mathCheck->get_error_code() === 'pa_captcha_wrong') {
            pa_starter_security_log('login-captcha-wrong', sanitize_user((string) $_POST['log']));
        }
        return $reject($mathCheck->get_error_code(), $mathCheck->get_error_message());
    }
    return $user;
}, 15);

add_action('wp_login_failed', static function ($username, $error = null) {
    if ($error instanceof WP_Error && in_array($error->get_error_code(), array('pa_turnstile_missing', 'pa_captcha_expired'), true)) {
        return;
    }
    $ipHash = pa_starter_client_ip_hash();
    $fails  = (int) get_transient('pa_bf_fail_' . $ipHash) + 1;
    set_transient('pa_bf_fail_' . $ipHash, $fails, 900);
    if ($fails >= 5) {
        set_transient('pa_bf_lock_' . $ipHash, 1, 900);
        pa_starter_security_log('login-ratelimit-lock', (string) $username . " ({$fails}x gagal)");
    }
}, 10, 2);

add_filter('send_auth_cookies', static function ($send, $expire = 0, $expiration = 0, $userId = 0, $scheme = '', $token = '') {
    if (!$send || PHP_SAPI === 'cli' || defined('PA_MFA_COMPLETING')) {
        return $send;
    }
    if ((defined('REST_REQUEST') && REST_REQUEST) || (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST) || wp_doing_ajax() || wp_doing_cron()) {
        return $send;
    }
    $uid = (int) $userId;
    if ($uid > 0 && !pa_starter_mfa_disabled() && get_user_meta($uid, 'pa_totp_enabled', true) === '1') {
        $secret = (string) get_user_meta($uid, 'pa_totp_secret', true);
        if ($secret !== '') {
            if (class_exists('WP_Session_Tokens') && is_string($token) && $token !== '') {
                WP_Session_Tokens::get_instance($uid)->destroy($token);
            }
            return false;
        }
    }
    return $send;
}, 10, 6);

add_action('wp_login', static function ($userLogin = '', $user = null) {
    $ipHash = pa_starter_client_ip_hash();
    delete_transient('pa_bf_fail_' . $ipHash);
    delete_transient('pa_bf_lock_' . $ipHash);

    if (!$user instanceof WP_User || PHP_SAPI === 'cli' || defined('PA_MFA_COMPLETING')) {
        return;
    }
    if ((defined('REST_REQUEST') && REST_REQUEST) || (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST) || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }

    update_user_meta((int) $user->ID, 'pa_last_admin_seen', time());

    if (!pa_starter_mfa_disabled() && get_user_meta((int) $user->ID, 'pa_totp_enabled', true) === '1') {
        $secret = (string) get_user_meta((int) $user->ID, 'pa_totp_secret', true);
        if ($secret !== '') {
            $token      = bin2hex(random_bytes(24));
            $remember   = !empty($_POST['rememberme']);
            $redirectTo = !empty($_REQUEST['redirect_to']) ? esc_url_raw(wp_unslash((string) $_REQUEST['redirect_to'])) : admin_url();
            set_transient('pa_mfa_chal_' . $token, array(
                'user_id'     => (int) $user->ID,
                'remember'    => $remember,
                'redirect_to' => $redirectTo,
                'tries'       => 0,
            ), 300);
            $hsFile = '';
            $hsLine = 0;
            if (!headers_sent($hsFile, $hsLine)) {
                wp_clear_auth_cookie();
                setcookie('pa_mfa_chal', $token, array(
                    'expires'  => time() + 300,
                    'path'     => defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/',
                    'domain'   => defined('COOKIE_DOMAIN') ? COOKIE_DOMAIN : '',
                    'secure'   => is_ssl(),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ));
                pa_starter_safe_redirect(add_query_arg('pa_mfa', '1', wp_login_url()));
            }
            pa_starter_log_headers_already_sent('wp_login_mfa', (string) $hsFile, (int) $hsLine);
            wp_clear_auth_cookie();
            if (function_exists('wp_set_current_user')) {
                wp_set_current_user(0);
            }
            $srcLbl = $hsFile !== '' ? (basename((string) $hsFile) . ':' . (int) $hsLine) : 'output awal PHP/plugin';
            pa_starter_render_mfa_screen(
                '',
                '',
                $token,
                'Mode fallback aktif karena header HTTP sudah terkirim oleh ' . $srcLbl . '. Periksa berkas tersebut bila kuki login/MFA sering terblokir.'
            );
        }
    }
}, 5, 2);

// Layer 4: Menyembunyikan Halaman Login Admin (Custom Login URL + Stealth 404 pada wp-login.php / wp-admin)
function pa_starter_active_login_slug(): string {
    if (defined('PA_DISABLE_CUSTOM_LOGIN') && PA_DISABLE_CUSTOM_LOGIN) {
        return '';
    }
    if (function_exists('pa_sinova_custom_login_slug')) {
        return pa_sinova_custom_login_slug();
    }
    return '';
}

function pa_starter_rel_request_path(): string {
    $reqUri  = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $reqPath = trim((string) parse_url($reqUri, PHP_URL_PATH), '/');
    $homeRaw = function_exists('get_option') ? (string) get_option('home', '/') : '/';
    $base    = trim((string) parse_url($homeRaw, PHP_URL_PATH), '/');
    if ($base !== '' && stripos($reqPath, $base) === 0) {
        $reqPath = trim(substr($reqPath, strlen($base)), '/');
    }
    return strtolower($reqPath);
}

function pa_starter_rewrite_login_url(string $url, string $slug, ?string $scheme = null): string {
    if ($slug === '' || strpos($url, 'wp-login.php') === false) {
        return $url;
    }
    $target = trailingslashit(home_url('/' . $slug));
    if ($scheme !== null && ($scheme === 'https' || $scheme === 'login' || $scheme === 'login_post') && is_ssl()) {
        $target = set_url_scheme($target, 'https');
    } elseif (stripos($url, 'https://') === 0) {
        $target = set_url_scheme($target, 'https');
    }
    $query = (string) parse_url($url, PHP_URL_QUERY);
    return $query !== '' ? ($target . '?' . $query) : $target;
}

function pa_starter_send_stealth_404(): void {
    if (!headers_sent()) {
        if (function_exists('nocache_headers')) {
            nocache_headers();
        }
        if (function_exists('pa_starter_emit_security_headers')) {
            pa_starter_emit_security_headers(false);
        }
        if (function_exists('status_header')) {
            status_header(404);
        } else {
            header('HTTP/1.1 404 Not Found', true, 404);
        }
        header('X-Robots-Tag: noindex, nofollow');
        header('Content-Type: text/html; charset=UTF-8');
    }
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="robots" content="noindex,nofollow"><title>404 Tidak Ditemukan</title><style>body{font-family:system-ui,-apple-system,sans-serif;background:#f8fafc;color:#1e293b;display:flex;align-items:center;justify-content:center;min-height:90vh;margin:0}main{max-width:460px;padding:28px;background:#fff;border:1px solid #cbd5e1;border-radius:12px;text-align:center}h1{margin:0 0 8px;font-size:22px;color:#043927}p{margin:0;color:#475569;font-size:14px}</style></head><body><main><h1>404 Halaman Tidak Ditemukan</h1><p>Tautan yang Anda tuju tidak tersedia pada portal ini.</p></main></body></html>';
    exit;
}

// ============================================================================
// Layer 5: Built-in TOTP MFA (RFC 6238), Session Idle Timeout, & Password Policy
// ============================================================================

defined('PA_ADMIN_IDLE_SECONDS') || define('PA_ADMIN_IDLE_SECONDS', 3600);

function pa_starter_mfa_disabled(): bool {
    return defined('PA_DISABLE_CUSTOM_MFA') && PA_DISABLE_CUSTOM_MFA;
}

function pa_starter_base32_encode(string $bytes): string {
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits  = '';
    $len   = strlen($bytes);
    for ($i = 0; $i < $len; $i++) {
        $bits .= str_pad(decbin(ord($bytes[$i])), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        if (strlen($chunk) < 5) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
        }
        $out .= $alpha[bindec($chunk)];
    }
    return $out;
}

function pa_starter_base32_decode(string $b32): string {
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $clean = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $b32));
    $bits  = '';
    $len   = strlen($clean);
    for ($i = 0; $i < $len; $i++) {
        $pos = strpos($alpha, $clean[$i]);
        if ($pos === false) {
            continue;
        }
        $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) {
            $out .= chr(bindec($byte));
        }
    }
    return $out;
}

function pa_starter_totp_generate_secret(int $bytes = 20): string {
    return pa_starter_base32_encode(random_bytes(max(16, $bytes)));
}

function pa_starter_totp_code(string $secret, ?int $timeSlice = null): string {
    $key   = pa_starter_base32_decode($secret);
    $slice = $timeSlice ?? (int) floor(time() / 30);
    $time  = pack('N2', ($slice >> 32) & 0xffffffff, $slice & 0xffffffff);
    $hm    = hash_hmac('sha1', $time, $key, true);
    $off   = ord(substr($hm, -1)) & 0x0f;
    $part  = substr($hm, $off, 4);
    $val   = unpack('N', $part);
    $num   = ($val[1] & 0x7fffffff) % 1000000;
    return str_pad((string) $num, 6, '0', STR_PAD_LEFT);
}

function pa_starter_totp_verify(string $secret, string $code, int $window = 1, int $userId = 0): bool {
    $clean = preg_replace('/\D+/', '', $code);
    if (strlen($clean) !== 6) {
        return false;
    }
    $nowSlice = (int) floor(time() / 30);
    $lastStep = $userId > 0 ? (int) get_user_meta($userId, 'pa_totp_last_step', true) : -1;

    for ($i = -$window; $i <= $window; $i++) {
        $slice = $nowSlice + $i;
        if ($userId > 0 && $lastStep > 0 && $slice <= $lastStep) {
            continue;
        }
        if (hash_equals(pa_starter_totp_code($secret, $slice), $clean)) {
            if ($userId > 0) {
                update_user_meta($userId, 'pa_totp_last_step', $slice);
            }
            return true;
        }
    }
    return false;
}

function pa_starter_totp_generate_recovery_codes(int $count = 8): array {
    $alpha  = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $maxIdx = strlen($alpha) - 1;
    $plain  = array();
    $hashes = array();
    for ($i = 0; $i < $count; $i++) {
        $raw = '';
        for ($j = 0; $j < 10; $j++) {
            $raw .= $alpha[random_int(0, $maxIdx)];
        }
        $plain[]  = substr($raw, 0, 5) . '-' . substr($raw, 5, 5);
        $hashes[] = wp_hash_password($raw);
    }
    return array('plain' => $plain, 'hashes' => $hashes);
}

function pa_starter_totp_consume_recovery(int $userId, string $code): bool {
    $norm = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
    if (strlen($norm) < 8) {
        return false;
    }
    $hashes = get_user_meta($userId, 'pa_totp_recovery_hashes', true);
    if (!is_array($hashes) || empty($hashes)) {
        return false;
    }
    foreach ($hashes as $idx => $hash) {
        if (is_string($hash) && wp_check_password($norm, $hash)) {
            unset($hashes[$idx]);
            update_user_meta($userId, 'pa_totp_recovery_hashes', array_values($hashes));
            return true;
        }
    }
    return false;
}

function pa_starter_totp_provisioning_uri(WP_User $user, string $secret): string {
    $rawIssuer = function_exists('pa_sinova_satker_name') ? pa_sinova_satker_name() : (get_bloginfo('name') ?: 'PA Portal');
    $issuer    = trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[^A-Za-z0-9 ._-]/', '', $rawIssuer)));
    if (strlen($issuer) > 22) {
        $issuer = (string) preg_replace('/^Pengadilan Tinggi Agama\b/i', 'PTA', $issuer);
        $issuer = (string) preg_replace('/^Pengadilan Agama\b/i', 'PA', $issuer);
        $issuer = (string) preg_replace('/^Mahkamah Syari?yah\b/i', 'MS', $issuer);
        $issuer = trim((string) preg_replace('/\s+Kelas\s+[IVX]+(?:[- ][AB])?$/i', '', $issuer));
        if (strlen($issuer) > 26) {
            $cut = substr($issuer, 0, 26);
            $sp  = strrpos($cut, ' ');
            $issuer = trim(($sp !== false && $sp >= 10) ? substr($cut, 0, $sp) : $cut);
        }
    }
    if ($issuer === '') {
        $issuer = 'PAPortal';
    }
    $login     = substr((string) preg_replace('/[^A-Za-z0-9._@-]/', '', (string) $user->user_login), 0, 18) ?: 'operator';
    $label     = rawurlencode($issuer . ':' . $login);
    return 'otpauth://totp/' . $label . '?secret=' . rawurlencode($secret) . '&issuer=' . rawurlencode($issuer);
}

function pa_starter_log_headers_already_sent(string $context, string $file, int $line): void {
    $shortLoc  = ($file !== '' ? basename($file) : '(unknown)') . ':' . $line;
    $throtKey  = 'pa_hs_log_' . md5($context . '|' . $shortLoc);
    if (function_exists('get_transient') && get_transient($throtKey)) {
        return;
    }
    if (function_exists('set_transient')) {
        set_transient($throtKey, '1', 300);
    }
    pa_starter_security_log('headers-already-sent', $context . ' -> ' . $shortLoc);
}

function pa_starter_sanitize_safe_redirect_url(string $url): string {
    $fallback = function_exists('admin_url') ? admin_url() : '/';
    $clean    = trim((string) preg_replace('/[\x00-\x1f\x7f]+/', '', $url));
    if ($clean === '' || strpos($clean, '\\') !== false || strpos($clean, '//') === 0) {
        return $fallback;
    }
    if (function_exists('wp_validate_redirect')) {
        $validated = wp_validate_redirect($clean, $fallback);
        return ($validated !== '' && strpos($validated, '//') !== 0) ? $validated : $fallback;
    }
    $parts = parse_url($clean);
    if (!is_array($parts)) {
        return $fallback;
    }
    if (!empty($parts['scheme'])) {
        $scheme = strtolower((string) $parts['scheme']);
        if (!in_array($scheme, array('http', 'https'), true)) {
            return $fallback;
        }
        $host         = strtolower((string) ($parts['host'] ?? ''));
        $allowedHosts = array();
        foreach (array($fallback, function_exists('home_url') ? home_url('/') : '/') as $baseU) {
            $bHost = strtolower((string) parse_url((string) $baseU, PHP_URL_HOST));
            if ($bHost !== '') {
                $allowedHosts[$bHost] = true;
            }
        }
        if ($host === '' || empty($allowedHosts[$host])) {
            return $fallback;
        }
        return $clean;
    }
    if (!empty($parts['host'])) {
        return $fallback;
    }
    return $clean;
}

function pa_starter_redirect_fallback_html(string $url): string {
    $safeUrl = pa_starter_sanitize_safe_redirect_url($url);
    $jsUrl   = function_exists('wp_json_encode')
        ? (wp_json_encode($safeUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '""')
        : ('"' . addslashes($safeUrl) . '"');
    $escUrl  = esc_url($safeUrl);
    $attrUrl = esc_attr($safeUrl);
    $nonceAttr = function_exists('pa_starter_csp_nonce') ? ' nonce="' . esc_attr((string) pa_starter_csp_nonce()) . '"' : '';
    return "<!DOCTYPE html>\n<html lang=\"id\">\n<head>\n"
        . "<meta charset=\"utf-8\">\n"
        . "<meta name=\"viewport\" content=\"width=device-width,initial-scale=1\">\n"
        . "<meta name=\"robots\" content=\"noindex,nofollow\">\n"
        . "<meta http-equiv=\"refresh\" content=\"0;url=" . $attrUrl . "\">\n"
        . "<title>Mengalihkan Halaman · PA SINOVA</title>\n"
        . "<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#022c22;font-family:system-ui,-apple-system,sans-serif;padding:16px;color:#0f172a}.box{width:100%;max-width:420px;background:#fff;border-radius:16px;border:2px solid #C9A227;padding:24px;box-shadow:0 16px 36px rgba(0,0,0,.28);text-align:center}h1{margin:0 0 8px;font-size:18px;color:#043927}p{margin:0 0 16px;font-size:13.5px;line-height:1.5;color:#475569}.btn{display:inline-block;padding:11px 18px;border-radius:10px;background:linear-gradient(135deg,#043927,#056e4f);color:#E5C158;font-size:13.5px;font-weight:800;text-decoration:none}</style>\n"
        . "</head>\n<body>\n"
        . "<main class=\"box\"><h1>Mengalihkan Halaman…</h1><p>Jika halaman tidak berpindah otomatis dalam 2 detik, klik tombol di bawah ini.</p>"
        . "<a class=\"btn\" href=\"" . $escUrl . "\">Lanjutkan →</a></main>\n"
        . "<script" . $nonceAttr . ">window.location.replace(" . $jsUrl . ");</script>\n"
        . "</body>\n</html>\n";
}

function pa_starter_safe_redirect(string $url, int $status = 302): void {
    $safeUrl = pa_starter_sanitize_safe_redirect_url($url);
    $hsFile  = '';
    $hsLine  = 0;
    if (!headers_sent($hsFile, $hsLine)) {
        wp_safe_redirect($safeUrl, $status);
        exit;
    }
    pa_starter_log_headers_already_sent('redirect', (string) $hsFile, (int) $hsLine);
    echo pa_starter_redirect_fallback_html($safeUrl);
    exit;
}

function pa_starter_clear_mfa_cookie(): void {
    if (headers_sent()) {
        return;
    }
    setcookie('pa_mfa_chal', '', array(
        'expires'  => time() - 3600,
        'path'     => defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/',
        'domain'   => defined('COOKIE_DOMAIN') ? COOKIE_DOMAIN : '',
        'secure'   => is_ssl(),
        'httponly' => true,
        'samesite' => 'Lax',
    ));
}

function pa_starter_render_mfa_screen(string $errorMsg = '', string $loginBackUrl = '', string $challengeToken = '', string $headersNotice = ''): void {
    if (!headers_sent()) {
        nocache_headers();
        if (function_exists('pa_starter_emit_security_headers')) {
            pa_starter_emit_security_headers(false);
        }
        status_header(200);
        header('X-Robots-Tag: noindex, nofollow');
        header('Content-Type: text/html; charset=UTF-8');
    }
    $back = $loginBackUrl ?: wp_login_url();
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <meta name="robots" content="noindex,nofollow">
        <title>Verifikasi MFA (TOTP) · Portal Operator</title>
        <style>
            body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#022c22,#056e4f);font-family:system-ui,-apple-system,sans-serif;padding:16px}
            .box{width:100%;max-width:420px;background:#fff;border-radius:16px;border:2px solid #C9A227;padding:28px;box-shadow:0 18px 42px rgba(0,0,0,.35)}
            .badge{display:inline-block;padding:4px 10px;border-radius:999px;background:#ecfdf5;border:1px solid #056e4f;color:#056e4f;font-size:11px;font-weight:800;text-transform:uppercase;margin-bottom:8px}
            h1{margin:0 0 8px;font-size:20px;color:#043927}
            p{margin:0 0 16px;font-size:13.5px;line-height:1.5;color:#475569}
            .err{padding:10px 12px;margin-bottom:14px;border-radius:8px;background:#fef2f2;border:1px solid #ef4444;color:#991b1b;font-size:13px;font-weight:600}
            .warn{padding:10px 12px;margin-bottom:14px;border-radius:8px;background:#fffbeb;border:1px solid #f59e0b;color:#92400e;font-size:12.5px;line-height:1.45;font-weight:600}
            label{display:block;font-size:12.5px;font-weight:700;color:#043927;margin-bottom:6px}
            input[type="text"]{width:100%;box-sizing:border-box;padding:11px 12px;font-size:18px;letter-spacing:.12em;text-align:center;border:1.5px solid #056e4f;border-radius:10px;margin-bottom:14px}
            button{width:100%;padding:12px;border:none;border-radius:10px;background:linear-gradient(135deg,#043927,#056e4f);color:#E5C158;font-size:14px;font-weight:800;cursor:pointer}
            .back{display:block;text-align:center;margin-top:14px;font-size:12.5px;color:#056e4f;font-weight:700;text-decoration:none}
        </style>
    </head>
    <body>
        <main class="box">
            <span class="badge">Autentikasi Dua Faktor (MFA)</span>
            <h1>Masukkan Kode Verifikasi</h1>
            <p>Buka aplikasi <strong>2FA Authenticator</strong> (ekstensi browser) atau <strong>Google / Microsoft Authenticator</strong> lalu masukkan kode 6 digit (spasi otomatis diabaikan), atau gunakan <em>Recovery Code</em>.</p>
            <?php if ($headersNotice !== '') : ?>
                <div class="warn"><?php echo esc_html($headersNotice); ?></div>
            <?php endif; ?>
            <?php if ($errorMsg !== '') : ?>
                <div class="err"><?php echo esc_html($errorMsg); ?></div>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url(add_query_arg('pa_mfa', '1', $back)); ?>">
                <?php wp_nonce_field('pa_mfa_verify_action', 'pa_mfa_nonce'); ?>
                <?php if ($challengeToken !== '') : ?>
                    <input type="hidden" name="pa_mfa_token" value="<?php echo esc_attr($challengeToken); ?>">
                <?php endif; ?>
                <label for="mfa_code">Kode TOTP (6 Digit) atau Recovery Code</label>
                <input type="text" id="mfa_code" name="mfa_code" autocomplete="one-time-code" autofocus required>
                <button type="submit">Verifikasi &amp; Masuk Dashboard</button>
            </form>
            <a class="back" href="<?php echo esc_url($back); ?>">← Kembali ke Halaman Login</a>
        </main>
    </body>
    </html>
    <?php
    exit;
}

function pa_starter_handle_mfa_gate(): void {
    if (empty($_GET['pa_mfa']) || pa_starter_mfa_disabled()) {
        return;
    }
    $cookieTok = sanitize_text_field((string) ($_COOKIE['pa_mfa_chal'] ?? ''));
    $postTok   = sanitize_text_field(wp_unslash((string) ($_POST['pa_mfa_token'] ?? '')));
    $token     = (preg_match('/^[a-f0-9]{48}$/', $cookieTok) === 1) ? $cookieTok : $postTok;
    $chal      = ($token !== '' && preg_match('/^[a-f0-9]{48}$/', $token) === 1) ? get_transient('pa_mfa_chal_' . $token) : false;
    if (!is_array($chal) || empty($chal['user_id'])) {
        pa_starter_clear_mfa_cookie();
        pa_starter_safe_redirect(home_url('/'));
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['mfa_code'])) {
        $nonce = sanitize_text_field(wp_unslash((string) ($_POST['pa_mfa_nonce'] ?? '')));
        if (!wp_verify_nonce($nonce, 'pa_mfa_verify_action')) {
            pa_starter_render_mfa_screen('Sesi formulir tidak valid, silakan muat ulang.', '', $token);
        }
        $uid = (int) $chal['user_id'];
        if (!pa_starter_rate_limit('mfa_verify_' . $uid, 10, 900)) {
            pa_starter_security_log('mfa-rate-limited', 'UID ' . $uid);
            pa_starter_render_mfa_screen('Terlalu banyak percobaan verifikasi MFA. Tunggu 15 menit lalu coba lagi.', '', $token);
        }
        $code   = sanitize_text_field(wp_unslash((string) $_POST['mfa_code']));
        $secret = (string) get_user_meta($uid, 'pa_totp_secret', true);
        $valid  = ($secret !== '' && pa_starter_totp_verify($secret, $code, 1, $uid)) || pa_starter_totp_consume_recovery($uid, $code);

        if ($valid) {
            $hsFile = '';
            $hsLine = 0;
            if (headers_sent($hsFile, $hsLine)) {
                pa_starter_log_headers_already_sent('mfa_auth_cookie', (string) $hsFile, (int) $hsLine);
                $srcLbl = $hsFile !== '' ? (basename((string) $hsFile) . ':' . (int) $hsLine) : 'output awal PHP/plugin';
                pa_starter_render_mfa_screen(
                    'Kode MFA benar, tetapi kuki sesi login tidak dapat dikirim browser karena header HTTP sudah terkirim lebih dulu oleh: ' . $srcLbl . '. Nonaktifkan/perbaiki berkas tersebut atau cek menu Audit Keamanan.',
                    '',
                    $token
                );
            }
            delete_transient('pa_mfa_chal_' . $token);
            pa_starter_clear_mfa_cookie();
            define('PA_MFA_COMPLETING', true);
            update_user_meta($uid, 'pa_last_admin_seen', time());
            wp_set_auth_cookie($uid, !empty($chal['remember']));
            pa_starter_security_log('mfa-login-ok', 'UID ' . $uid);
            pa_starter_safe_redirect(!empty($chal['redirect_to']) ? (string) $chal['redirect_to'] : admin_url());
        }

        $tries = (int) ($chal['tries'] ?? 0) + 1;
        if ($tries >= 5) {
            delete_transient('pa_mfa_chal_' . $token);
            pa_starter_clear_mfa_cookie();
            pa_starter_security_log('mfa-failed-lock', 'UID ' . $uid);
            pa_starter_render_mfa_screen('Terlalu banyak kode MFA salah (5x). Silakan login ulang dari awal.');
        }
        $chal['tries'] = $tries;
        set_transient('pa_mfa_chal_' . $token, $chal, 300);
        pa_starter_render_mfa_screen('Kode verifikasi tidak cocok. Sisa percobaan: ' . (5 - $tries) . '.', '', $token);
    }

    pa_starter_render_mfa_screen('', '', $token);
}

add_action('admin_init', static function () {
    if (PHP_SAPI === 'cli' || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    $uid = get_current_user_id();
    if ($uid <= 0) {
        return;
    }
    $last = (int) get_user_meta($uid, 'pa_last_admin_seen', true);
    if ($last > 0 && (time() - $last) > PA_ADMIN_IDLE_SECONDS) {
        update_user_meta($uid, 'pa_last_admin_seen', 0);
        pa_starter_security_log('session-idle-timeout', 'UID ' . $uid);
        wp_logout();
        pa_starter_safe_redirect(add_query_arg('pa_idle', '1', wp_login_url()));
    }
    if ((time() - $last) > 60) {
        update_user_meta($uid, 'pa_last_admin_seen', time());
    }
}, 5);

add_action('admin_notices', static function () {
    if (pa_starter_mfa_disabled() || !function_exists('pa_sinova_get_settings')) {
        return;
    }
    $cfg = pa_sinova_get_settings();
    if (empty($cfg['enforce_mfa']) || (string) $cfg['enforce_mfa'] !== '1') {
        return;
    }
    $uid = get_current_user_id();
    if ($uid > 0 && (current_user_can('manage_options') || current_user_can('pa_access_sinova_hub')) && get_user_meta($uid, 'pa_totp_enabled', true) !== '1') {
        $secUrl = admin_url('admin.php?page=pa-sinova-starter&tab=security');
        echo '<div class="notice notice-warning"><p><strong>Kebijakan Keamanan:</strong> Akun Anda belum mengaktifkan Autentikasi Dua Faktor (MFA TOTP). <a href="' . esc_url($secUrl) . '">Aktifkan MFA sekarang →</a></p></div>';
    }
});

add_action('admin_notices', static function () {
    if (!current_user_can('manage_options') || !function_exists('pa_starter_turnstile_config_status')) {
        return;
    }
    $tsSt = pa_starter_turnstile_config_status();
    $advUrl = admin_url('admin.php?page=pa-sinova-starter&tab=advanced');
    if (($tsSt['status'] ?? '') === 'invalid') {
        echo '<div class="notice notice-warning"><p><strong>Peringatan Cloudflare Turnstile (PA SINOVA):</strong> '
            . esc_html((string) ($tsSt['reason'] ?? 'Konfigurasi Turnstile tidak valid.'))
            . ' Demi mencegah admin terkunci, halaman login sementara dialihkan otomatis ke <strong>CAPTCHA offline bawaan</strong>. '
            . '<a href="' . esc_url($advUrl) . '"><strong>Bersihkan atau perbarui di Pengaturan Lanjutan (IT) →</strong></a></p></div>';
    } elseif (($tsSt['status'] ?? '') === 'unverified') {
        echo '<div class="notice notice-warning"><p><strong>Cloudflare Turnstile Tertahan Aman:</strong> '
            . esc_html((string) ($tsSt['reason'] ?? 'Widget Turnstile belum lulus uji di domain ini.'))
            . ' <a href="' . esc_url($advUrl) . '"><strong>Selesaikan Uji Widget di Pengaturan Lanjutan (IT) →</strong></a></p></div>';
    } else {
        $rtWarn = get_transient('pa_sinova_ts_runtime_warn');
        if (is_string($rtWarn) && $rtWarn !== '') {
            echo '<div class="notice notice-warning"><p><strong>Peringatan Turnstile Login:</strong> Halaman login sempat beralih ke CAPTCHA Hitung cadangan (kode: <code>'
                . esc_html($rtWarn)
                . '</code>). Periksa Site Key, domain Cloudflare, atau plugin Turnstile ganda di <a href="' . esc_url($advUrl) . '"><strong>Pengaturan Lanjutan (IT) →</strong></a></p></div>';
        }
    }
});

// Admin-only per-user MFA reset section on WP User Edit screen
add_action('edit_user_profile', static function ($user) {
    if (!current_user_can('manage_options') || !($user instanceof WP_User)) {
        return;
    }
    $enabled = (string) get_user_meta((int) $user->ID, 'pa_totp_enabled', true) === '1';
    ?>
    <h2>Keamanan MFA TOTP (PA SINOVA)</h2>
    <table class="form-table" role="presentation">
        <tr>
            <th><label for="pa_reset_user_mfa">Reset MFA Pengguna</label></th>
            <td>
                <?php wp_nonce_field('pa_mfa_admin_reset_' . (int) $user->ID, 'pa_mfa_admin_reset_nonce'); ?>
                <p style="margin:0 0 8px;">Status MFA saat ini: <strong><?php echo $enabled ? 'Aktif' : 'Nonaktif'; ?></strong></p>
                <?php if ($enabled) : ?>
                    <label><input type="checkbox" name="pa_reset_user_mfa" id="pa_reset_user_mfa" value="1"> Nonaktifkan &amp; reset MFA TOTP pengguna ini (misalnya bila perangkat autentikator hilang).</label>
                <?php endif; ?>
            </td>
        </tr>
    </table>
    <?php
});

add_action('edit_user_profile_update', static function (int $userId) {
    if (!current_user_can('manage_options') || empty($_POST['pa_reset_user_mfa'])) {
        return;
    }
    $nonce = sanitize_text_field(wp_unslash((string) ($_POST['pa_mfa_admin_reset_nonce'] ?? '')));
    if (!wp_verify_nonce($nonce, 'pa_mfa_admin_reset_' . $userId)) {
        return;
    }
    delete_user_meta($userId, 'pa_totp_secret');
    delete_user_meta($userId, 'pa_totp_enabled');
    delete_user_meta($userId, 'pa_totp_recovery_hashes');
    delete_user_meta($userId, 'pa_totp_pending_secret');
    pa_starter_security_log('mfa-admin-reset', 'Target UID ' . $userId . ' by UID ' . get_current_user_id());
});

add_filter('login_message', static function ($msg) {
    if (!empty($_GET['pa_idle'])) {
        $msg .= '<div id="login_error"><strong>Sesi Berakhir:</strong> Anda keluar otomatis setelah 60 menit tidak aktif demi keamanan. Silakan masuk kembali.</div>';
    }
    return $msg;
});

function pa_starter_check_password_policy(string $pass): ?string {
    if (strlen($pass) < 10) {
        return 'Password operator wajib minimal 10 karakter.';
    }
    if (!preg_match('/[a-z]/', $pass) || !preg_match('/[A-Z]/', $pass) || !preg_match('/\d/', $pass) || !preg_match('/[^a-zA-Z0-9]/', $pass)) {
        return 'Password operator harus memuat kombinasi huruf kecil, huruf besar, angka, dan simbol.';
    }
    return null;
}

add_action('user_profile_update_errors', static function ($errors, $update, $user) {
    if (empty($_POST['pass1'])) {
        return;
    }
    $role     = is_object($user) && !empty($user->role) ? (string) $user->role : '';
    $isPriv   = in_array($role, array('administrator', 'editor', 'author', 'pa_kepaniteraan', 'pa_kesekretariatan', 'pa_humas'), true)
        || (is_object($user) && !empty($user->ID) && (user_can((int) $user->ID, 'manage_options') || user_can((int) $user->ID, 'edit_pages') || user_can((int) $user->ID, 'edit_posts')));
    if (!$isPriv) {
        return;
    }
    $err = pa_starter_check_password_policy((string) wp_unslash($_POST['pass1']));
    if ($err !== null && $errors instanceof WP_Error) {
        $errors->add('pa_weak_password', '<strong>Keamanan Password:</strong> ' . $err);
    }
}, 10, 3);

add_action('validate_password_reset', static function ($errors, $user) {
    if (empty($_POST['pass1']) || !$user instanceof WP_User) {
        return;
    }
    if (user_can((int) $user->ID, 'manage_options') || user_can((int) $user->ID, 'edit_pages') || user_can((int) $user->ID, 'edit_posts')) {
        $err = pa_starter_check_password_policy((string) wp_unslash($_POST['pass1']));
        if ($err !== null && $errors instanceof WP_Error) {
            $errors->add('pa_weak_password', '<strong>Keamanan Password:</strong> ' . $err);
        }
    }
}, 10, 2);

add_action('init', static function () {
    if (pa_starter_active_login_slug() !== '') {
        remove_action('template_redirect', 'wp_redirect_admin_locations', 1000);
    }
}, 20);

add_action('wp_loaded', static function () {
    if (PHP_SAPI === 'cli' || (defined('DOING_CRON') && DOING_CRON)) {
        return;
    }

    pa_starter_handle_mfa_gate();

    $slug = pa_starter_active_login_slug();
    if ($slug === '') {
        return;
    }

    $rel        = pa_starter_rel_request_path();
    $scriptBase = strtolower(basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')));

    if ($rel === $slug) {
        defined('DONOTCACHEPAGE') || define('DONOTCACHEPAGE', true);
        defined('PA_SERVING_CUSTOM_LOGIN') || define('PA_SERVING_CUSTOM_LOGIN', true);
        global $pagenow, $error, $interim_login, $action, $user_login, $errors, $redirect_to, $wp_error, $http_post, $secure_cookie, $reauth, $user;
        $pagenow = 'wp-login.php';
        $hsFile  = '';
        $hsLine  = 0;
        if (!headers_sent($hsFile, $hsLine)) {
            nocache_headers();
            status_header(200);
        } else {
            pa_starter_log_headers_already_sent('custom_login', (string) $hsFile, (int) $hsLine);
        }
        require_once ABSPATH . 'wp-login.php';
        exit;
    }

    if (!defined('PA_SERVING_CUSTOM_LOGIN') && ($scriptBase === 'wp-login.php' || $rel === 'wp-login.php')) {
        $reqAction = sanitize_key((string) ($_REQUEST['action'] ?? ''));
        if (!in_array($reqAction, array('postpass', 'confirmaction'), true)) {
            pa_starter_security_log('hidden-login-probe', (string) ($_SERVER['REQUEST_URI'] ?? '/wp-login.php'));
            pa_starter_send_stealth_404();
        }
    }

    if (!is_user_logged_in()) {
        $allowedAdminScripts = array('admin-ajax.php', 'admin-post.php', 'install.php', 'upgrade.php');
        $isWpAdminReq        = ((function_exists('is_admin') && is_admin()) || $rel === 'wp-admin' || strpos($rel, 'wp-admin/') === 0);
        if ($isWpAdminReq && !wp_doing_ajax() && !in_array($scriptBase, $allowedAdminScripts, true)) {
            pa_starter_security_log('hidden-admin-probe', (string) ($_SERVER['REQUEST_URI'] ?? '/wp-admin/'));
            pa_starter_send_stealth_404();
        }
    }
}, 1);

add_filter('site_url', static function ($url, $path, $scheme) {
    $slug = pa_starter_active_login_slug();
    return $slug !== '' ? pa_starter_rewrite_login_url((string) $url, $slug, is_string($scheme) ? $scheme : null) : $url;
}, 10, 3);

add_filter('network_site_url', static function ($url, $path, $scheme) {
    $slug = pa_starter_active_login_slug();
    return $slug !== '' ? pa_starter_rewrite_login_url((string) $url, $slug, is_string($scheme) ? $scheme : null) : $url;
}, 10, 3);

add_filter('wp_redirect', static function ($location) {
    $slug = pa_starter_active_login_slug();
    return $slug !== '' ? pa_starter_rewrite_login_url((string) $location, $slug) : $location;
}, 10, 1);

// ============================================================================
// RELEASE INTEGRITY (ED25519 + SHA-256) & SIGNED GITHUB 1-CLICK UPDATER
// ============================================================================

/**
 * Payload JSON kanonik manifes rilis untuk verifikasi tanda tangan Ed25519.
 */
function pa_sinova_release_canonical_payload(array $manifest): string {
    $filesSha = array();
    if (!empty($manifest['files_sha256']) && is_array($manifest['files_sha256'])) {
        foreach ($manifest['files_sha256'] as $rel => $hex) {
            $k = (string) $rel;
            $v = strtolower(trim((string) $hex));
            if ($k !== '' && $v !== '') {
                $filesSha[$k] = $v;
            }
        }
        ksort($filesSha, SORT_STRING);
    }
    $payload = array(
        'build'        => (string) ($manifest['build'] ?? ''),
        'files_sha256' => (object) $filesSha,
        'repo'         => (string) ($manifest['repo'] ?? ''),
        'version'      => (string) ($manifest['version'] ?? ''),
        'zip_sha256'   => strtolower(trim((string) ($manifest['zip_sha256'] ?? ''))),
    );
    ksort($payload, SORT_STRING);
    return (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

/**
 * Daftar public key Ed25519 (raw binary 32-byte) tepercaya untuk memverifikasi rilis PA SINOVA.
 */
function pa_sinova_release_public_keys(?string $overrideCsv = null): array {
    $rawCsv = $overrideCsv !== null
        ? $overrideCsv
        : (defined('PA_SINOVA_RELEASE_PUBKEYS_B64') ? (string) PA_SINOVA_RELEASE_PUBKEYS_B64 : '');
    $out    = array();
    $expLen = defined('SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES') ? (int) SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES : 32;
    foreach (explode(',', $rawCsv) as $part) {
        $b64 = trim($part);
        if ($b64 === '') {
            continue;
        }
        $bin = base64_decode($b64, true);
        if (is_string($bin) && strlen($bin) === $expLen) {
            $out[] = $bin;
        }
    }
    return $out;
}

/**
 * Verifikasi tanda tangan kriptografis Ed25519 pada manifes version.json.
 */
function pa_sinova_verify_manifest_signature(array $manifest, ?array $pubKeys = null): array {
    $allowUnsigned = defined('PA_SINOVA_ALLOW_UNSIGNED_UPDATE') && PA_SINOVA_ALLOW_UNSIGNED_UPDATE === true;
    $keys          = $pubKeys ?? pa_sinova_release_public_keys();
    if (empty($keys)) {
        if ($allowUnsigned) {
            return array(
                'ok'       => true,
                'verified' => false,
                'algo'     => '',
                'reason'   => 'Public key rilis belum dikonfigurasi (diizinkan oleh konstanta override).',
            );
        }
        return array(
            'ok'       => false,
            'verified' => false,
            'algo'     => 'ed25519',
            'reason'   => 'Kunci publik Ed25519 rilis tidak tersedia atau tidak valid.',
        );
    }

    $sigB64 = trim((string) ($manifest['signature_ed25519'] ?? ''));
    if ($sigB64 === '') {
        if ($allowUnsigned) {
            return array(
                'ok'       => true,
                'verified' => false,
                'algo'     => '',
                'reason'   => 'Manifes belum bertanda tangan (diizinkan oleh konstanta override).',
            );
        }
        return array(
            'ok'       => false,
            'verified' => false,
            'algo'     => 'ed25519',
            'reason'   => 'Manifes rilis tidak memiliki tanda tangan Ed25519.',
        );
    }

    if (!function_exists('sodium_crypto_sign_verify_detached')) {
        if ($allowUnsigned) {
            return array(
                'ok'       => true,
                'verified' => false,
                'algo'     => 'ed25519',
                'reason'   => 'Ekstensi PHP sodium tidak aktif.',
            );
        }
        return array(
            'ok'       => false,
            'verified' => false,
            'algo'     => 'ed25519',
            'reason'   => 'Ekstensi PHP sodium dibutuhkan untuk verifikasi tanda tangan Ed25519.',
        );
    }

    $sigLen = defined('SODIUM_CRYPTO_SIGN_BYTES') ? (int) SODIUM_CRYPTO_SIGN_BYTES : 64;
    $sigRaw = base64_decode($sigB64, true);
    if (!is_string($sigRaw) || strlen($sigRaw) !== $sigLen) {
        return array(
            'ok'       => false,
            'verified' => false,
            'algo'     => 'ed25519',
            'reason'   => 'Format tanda tangan Ed25519 pada manifes rilis tidak valid.',
        );
    }

    $canonical = pa_sinova_release_canonical_payload($manifest);
    foreach ($keys as $pk) {
        if (!is_string($pk)) {
            continue;
        }
        try {
            if (sodium_crypto_sign_verify_detached($sigRaw, $canonical, $pk)) {
                return array(
                    'ok'       => true,
                    'verified' => true,
                    'algo'     => 'ed25519',
                    'reason'   => 'Tanda tangan Ed25519 rilis resmi valid.',
                );
            }
        } catch (\Throwable $_e) {
            continue;
        }
    }

    return array(
        'ok'       => false,
        'verified' => false,
        'algo'     => 'ed25519',
        'reason'   => 'Tanda tangan Ed25519 tidak cocok dengan public key resmi PA SINOVA!',
    );
}

/**
 * Verifikasi digest SHA-256 berkas hasil unduhan terhadap daftar files_sha256 di manifes bertanda tangan.
 */
function pa_sinova_verify_asset_sha256(string $remoteRel, string $rawBytes, array $filesSha256): array {
    if (empty($filesSha256)) {
        return array('ok' => false, 'reason' => 'Daftar files_sha256 manifes rilis kosong.');
    }
    if (!isset($filesSha256[$remoteRel]) || !is_string($filesSha256[$remoteRel])) {
        return array('ok' => false, 'reason' => 'Berkas ' . basename($remoteRel) . ' tidak terdaftar di manifes bertanda tangan.');
    }
    $expected = strtolower(trim($filesSha256[$remoteRel]));
    if (!preg_match('/^[0-9a-f]{64}$/', $expected)) {
        return array('ok' => false, 'reason' => 'Format hash SHA-256 tidak valid untuk ' . basename($remoteRel) . '.');
    }
    $actual = strtolower(hash('sha256', $rawBytes));
    if (!hash_equals($expected, $actual)) {
        return array('ok' => false, 'reason' => 'Hash SHA-256 berkas ' . basename($remoteRel) . ' tidak cocok dengan manifes resmi!');
    }
    return array('ok' => true, 'sha256' => $actual);
}

/**
 * Daftar lengkap aset statis bawaan PA SINOVA (ikon, flyer layanan, dan ilustrasi awal).
 */
function pa_sinova_starter_asset_files(): array {
    return array(
        'cctv-aco.gif',
        'dummy-gedung-pa.svg',
        'dummy-pimpinan.svg',
        'dummy-berita-1.svg',
        'dummy-berita-2.svg',
        'dummy-berita-3.svg',
        'dummy-struktur-organisasi.svg',
        'flyer-alur-berperkara.svg',
        'flyer-layanan-disabilitas.svg',
        'flyer-prodeo-posbakum.svg',
        'flyer-panjar-biaya.svg',
        'flyer-pengaduan-siwas.svg',
    );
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
        if (
            strlen($body) < 100
            || stripos($body, '<svg') === false
            || stripos($body, '<script') !== false
            || preg_match('/\son[a-z]+\s*=/i', $body)
            || preg_match('/javascript\s*:/i', $body)
        ) {
            return array('ok' => false, 'message' => 'Gagal validasi aset SVG ' . $name . '. Pembaruan dibatalkan.');
        }
    } elseif ($ext === 'csv') {
        if (strlen($body) < 20 || strpos($body, "\0") !== false || preg_match('/<\?(?:php|=)/i', $body)) {
            return array('ok' => false, 'message' => 'Gagal validasi berkas CSV ' . $name . '. Pembaruan dibatalkan.');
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
 * Cek versi terbaru PA SINOVA Starter Kit langsung dari GitHub resmi (cached 6 jam).
 */
function pa_sinova_github_check_update(bool $forceRefresh = false, bool $cacheOnly = false): array {
    $repo         = defined('PA_SINOVA_GITHUB_REPO') ? (string) PA_SINOVA_GITHUB_REPO : 'kang-devlp/pa-wordpress-sinova-starter';
    $current      = defined('PA_SINOVA_STARTER_VERSION') ? (string) PA_SINOVA_STARTER_VERSION : '3.1';
    $currentBuild = defined('PA_SINOVA_STARTER_BUILD') ? (string) PA_SINOVA_STARTER_BUILD : '';
    $tKey         = 'pa_sinova_remote_manifest_v1';

    if (!$forceRefresh) {
        $cached = get_transient($tKey);
        if (is_array($cached) && (!empty($cached['latest']) || (array_key_exists('ok', $cached) && !$cached['ok']))) {
            $cached['current']       = $current;
            $cached['current_build'] = $currentBuild;
            $cachedBuild           = preg_replace('/[^0-9A-Za-z._-]/', '', (string) ($cached['build'] ?? ''));
            $cached['has_update']  = (!empty($cached['ok']) && !empty($cached['latest']))
                ? (
                    version_compare((string) $cached['latest'], $current, '>')
                    || ((string) $cached['latest'] === $current && $cachedBuild !== '' && $currentBuild !== '' && version_compare($cachedBuild, $currentBuild, '>'))
                )
                : false;
            if (!empty($cached['ok']) && (empty($cached['sig_status']) || !is_array($cached['sig_status']))) {
                $cached['sig_status'] = pa_sinova_verify_manifest_signature($cached);
            }
            return $cached;
        }
        if ($cacheOnly) {
            return array(
                'ok'            => false,
                'current'       => $current,
                'current_build' => $currentBuild,
                'latest'        => $current,
                'has_update'    => false,
                'cache_miss'    => true,
            );
        }
    }

    $manifestUrl = 'https://raw.githubusercontent.com/' . $repo . '/main/version.json';
    $resp        = wp_remote_get($manifestUrl, array(
        'timeout'    => $forceRefresh ? 10 : 3,
        'user-agent' => 'PA-SINOVA-Starter/' . $current . '; ' . home_url('/'),
        'headers'    => array('Accept' => 'application/json'),
    ));

    if (is_wp_error($resp)) {
        $errOut = array(
            'ok'         => false,
            'current'    => $current,
            'latest'     => $current,
            'has_update' => false,
            'checked_at' => function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d M Y H:i') : (wp_date('d M Y H:i') . ' WIB'),
            'error'      => 'Gagal menghubungi GitHub: ' . $resp->get_error_message(),
        );
        set_transient($tKey, $errOut, 30 * MINUTE_IN_SECONDS);
        return $errOut;
    }
    $code = (int) wp_remote_retrieve_response_code($resp);
    $body = json_decode((string) wp_remote_retrieve_body($resp), true);
    if ($code !== 200 || !is_array($body) || empty($body['version'])) {
        $errOut = array(
            'ok'         => false,
            'current'    => $current,
            'latest'     => $current,
            'has_update' => false,
            'checked_at' => function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d M Y H:i') : (wp_date('d M Y H:i') . ' WIB'),
            'error'      => 'Manifest version.json tidak ditemukan di repositori GitHub (HTTP ' . $code . ').',
        );
        set_transient($tKey, $errOut, 30 * MINUTE_IN_SECONDS);
        return $errOut;
    }

    $latest      = preg_replace('/[^0-9A-Za-z._-]/', '', (string) $body['version']);
    $remoteBuild = preg_replace('/[^0-9A-Za-z._-]/', '', (string) ($body['build'] ?? ''));
    $noticeTitle = sanitize_text_field((string) ($body['notice_title'] ?? ''));
    $noticeBadge = sanitize_text_field((string) ($body['notice_badge'] ?? ''));
    $rawHl       = (isset($body['notice_highlights']) && is_array($body['notice_highlights'])) ? array_slice($body['notice_highlights'], 0, 5) : array();
    $noticeHl    = array_values(array_filter(array_map('sanitize_text_field', $rawHl)));
    $hasUpdate   = version_compare($latest, $current, '>')
        || ($latest === $current && $remoteBuild !== '' && $currentBuild !== '' && version_compare($remoteBuild, $currentBuild, '>'));
    $filesSha    = (isset($body['files_sha256']) && is_array($body['files_sha256'])) ? $body['files_sha256'] : array();
    $sigStatus   = pa_sinova_verify_manifest_signature($body);

    $out = array(
        'ok'                => true,
        'current'           => $current,
        'current_build'     => $currentBuild,
        'version'           => $latest,
        'repo'              => sanitize_text_field((string) ($body['repo'] ?? $repo)),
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
        'zip_sha256'        => strtolower(trim((string) ($body['zip_sha256'] ?? ''))),
        'files_sha256'      => $filesSha,
        'sig_algo'          => sanitize_key((string) ($body['sig_algo'] ?? '')),
        'signature_ed25519' => trim((string) ($body['signature_ed25519'] ?? '')),
        'signed_at'         => sanitize_text_field((string) ($body['signed_at'] ?? '')),
        'sig_status'        => $sigStatus,
        'checked_at'        => function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d M Y H:i') : (wp_date('d M Y H:i') . ' WIB'),
        'error'             => '',
    );
    set_transient($tKey, $out, 6 * HOUR_IN_SECONDS);
    return $out;
}

/**
 * Terapkan pembaruan 1-Klik langsung dari GitHub resmi ke direktori aktif (mu-plugins atau plugin).
 * Aman & atomik: manifes diverifikasi Ed25519 & tiap berkas diverifikasi SHA-256 sebelum mengganti file aktif.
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

    $sigRes = (isset($check['sig_status']) && is_array($check['sig_status']))
        ? $check['sig_status']
        : pa_sinova_verify_manifest_signature($check);
    if (empty($sigRes['ok'])) {
        return array(
            'ok'      => false,
            'message' => 'Pembaruan dibatalkan demi keamanan: ' . (string) ($sigRes['reason'] ?? 'Verifikasi tanda tangan Ed25519 gagal.'),
        );
    }
    $sigVerified = !empty($sigRes['verified']);
    $filesSha    = (!empty($check['files_sha256']) && is_array($check['files_sha256'])) ? $check['files_sha256'] : array();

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
    );
    if (function_exists('pa_sinova_admin_lazy_subfiles')) {
        foreach (pa_sinova_admin_lazy_subfiles() as $subRel) {
            $allowMap['wordpress-mu-plugins/' . $subRel] = $targetDir . '/' . $subRel;
        }
    }
    foreach (pa_sinova_starter_asset_files() as $assetRel) {
        $allowMap['wordpress-mu-plugins/assets/' . $assetRel] = $targetDir . '/assets/' . $assetRel;
    }

    if (defined('PA_SINOVA_RUNTIME_MODE') && PA_SINOVA_RUNTIME_MODE === 'plugin' && defined('PA_SINOVA_PLUGIN_FILE')) {
        $wrapPath = (string) PA_SINOVA_PLUGIN_FILE;
        if (is_writable($wrapPath)) {
            $allowMap['wordpress-plugin-wrapper/pa-sinova-starter.php'] = $wrapPath;
        }
        $rootDir = dirname($wrapPath);
        if (is_dir($rootDir) && is_writable($rootDir)) {
            $allowMap['version.json'] = $rootDir . '/version.json';
            if (is_dir($rootDir . '/docs') && is_writable($rootDir . '/docs')) {
                $allowMap['docs/SINOVA-URL-MAP.csv'] = $rootDir . '/docs/SINOVA-URL-MAP.csv';
            }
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
        $rawBody = (string) wp_remote_retrieve_body($resp);
        if ($sigVerified && $remoteRel !== 'version.json') {
            $shaCheck = pa_sinova_verify_asset_sha256($remoteRel, $rawBody, $filesSha);
            if (empty($shaCheck['ok'])) {
                return array('ok' => false, 'message' => (string) ($shaCheck['reason'] ?? 'Gagal verifikasi SHA-256 ' . basename($remoteRel)) . ' Pembaruan dibatalkan.');
            }
        }
        $val = pa_sinova_validate_remote_asset($remoteRel, $rawBody);
        if (empty($val['ok'])) {
            return array('ok' => false, 'message' => (string) ($val['message'] ?? 'Gagal validasi berkas ' . basename($remoteRel) . '.'));
        }
        $staged[$destPath] = (string) $val['body'];
    }

    $assetsDir = $targetDir . '/assets';
    if (!is_dir($assetsDir)) {
        wp_mkdir_p($assetsDir);
    }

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
                'at'           => function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d/m/Y H:i') : (wp_date('d/m/Y H:i') . ' WIB'),
                'dismissed'    => false,
                'files'        => $backupMap,
            ), false);
        }
        $rawSettings = get_option('pa_sinova_starter_settings', array());
        $optSnapshot = array(
            'snapshot_at' => gmdate('Y-m-d H:i:s') . ' UTC',
            'from_ver'    => PA_SINOVA_STARTER_VERSION,
            'to_ver'      => (string) $check['latest'],
            'settings'    => $rawSettings,
            'home_blocks' => get_option('pa_sinova_home_blocks', array()),
            'menu_ovr'    => get_option('pa_sinova_menu_overrides', array()),
        );
        update_option('pa_sinova_last_update_options_snapshot', $optSnapshot, false);
        $redactedSettings = is_array($rawSettings) ? $rawSettings : array();
        foreach (array('hmac_secret', 'custom_login_slug', 'turnstile_secret_key', 'simtepa_token') as $secK) {
            if (!empty($redactedSettings[$secK])) {
                $redactedSettings[$secK] = '[REDACTED]';
            }
        }
        if (!empty($redactedSettings['calendar_ics_url']) && stripos((string) $redactedSettings['calendar_ics_url'], 'private-') !== false) {
            $redactedSettings['calendar_ics_url'] = '[REDACTED]';
        }
        $optSnapshotSafe = $optSnapshot;
        $optSnapshotSafe['settings'] = $redactedSettings;
        @file_put_contents($backupDir . '/satker-options-snapshot.json', wp_json_encode($optSnapshotSafe, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    $written = 0;
    foreach ($staged as $destPath => $bytes) {
        if (!is_dir(dirname($destPath))) {
            wp_mkdir_p(dirname($destPath));
        }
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
    if (function_exists('pa_starter_fim_current_hashes')) {
        update_option('pa_starter_fim_baseline', array(
            'recorded_at' => gmdate('Y-m-d H:i:s') . ' UTC',
            'hashes'      => pa_starter_fim_current_hashes(),
        ), false);
    }

    if (function_exists('pa_sinova_telemetry_is_enabled') && pa_sinova_telemetry_is_enabled() && function_exists('pa_sinova_telemetry_send_ping')) {
        pa_sinova_telemetry_send_ping(false);
    }

    return array(
        'ok'      => true,
        'message' => sprintf(
            'Pembaruan berhasil ke v%s (%d berkas diperbarui%s, cadangan rollback tersimpan, cache & FIM disegarkan).',
            $check['latest'],
            $written,
            $sigVerified ? ', terverifikasi Ed25519 + SHA-256' : ''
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
    if (function_exists('pa_starter_fim_current_hashes')) {
        update_option('pa_starter_fim_baseline', array(
            'recorded_at' => gmdate('Y-m-d H:i:s') . ' UTC',
            'hashes'      => pa_starter_fim_current_hashes(),
        ), false);
    }

    if (function_exists('pa_sinova_telemetry_is_enabled') && pa_sinova_telemetry_is_enabled() && function_exists('pa_sinova_telemetry_send_ping')) {
        pa_sinova_telemetry_send_ping(false);
    }

    return array(
        'ok'      => true,
        'message' => sprintf('Rollback berhasil ke v%s (%d berkas dipulihkan, cache & FIM disegarkan).', (string) ($meta['from_version'] ?? 'sebelumnya'), $restored),
    );
}

/**
 * Banner notifikasi pembaruan 1-klik ringkas & tenang di WP Dashboard & SINOVA Hub.
 */
function pa_sinova_render_unique_update_banner(array $upd, string $context = 'wp', string $returnTab = 'dashboard'): string {
    $latest  = preg_replace('/[^0-9A-Za-z._-]/', '', (string) ($upd['latest'] ?? ''));
    $current = (string) ($upd['current'] ?? (defined('PA_SINOVA_STARTER_VERSION') ? PA_SINOVA_STARTER_VERSION : '3.1'));
    if ($latest === '') {
        return '';
    }
    $badge      = trim((string) ($upd['notice_badge'] ?? '')) ?: ('Pembaruan v' . $latest);
    $rawTitle   = trim((string) ($upd['notice_title'] ?? ''));
    $compactLbl = 'PA SINOVA ' . pa_sinova_format_version_label($latest) . ' tersedia';
    $hasLongSub = ($rawTitle !== '' && (mb_strlen($rawTitle, 'UTF-8') > 90 || strpos($rawTitle, '(') !== false));
    $title      = ($rawTitle !== '' && !$hasLongSub) ? $rawTitle : $compactLbl;
    $highlights = (isset($upd['notice_highlights']) && is_array($upd['notice_highlights'])) ? array_values(array_filter(array_map('strval', $upd['notice_highlights']))) : array();
    $secUrl     = admin_url('admin.php?page=pa-sinova-starter&tab=security');
    $ghLogUrl   = 'https://github.com/' . (defined('PA_SINOVA_GITHUB_REPO') ? (string) PA_SINOVA_GITHUB_REPO : 'kang-devlp/pa-wordpress-sinova-starter') . '/commits/main';
    $confirmMsg = 'Perbarui PA SINOVA ke ' . pa_sinova_format_version_label($latest) . ' sekarang? Data, berita, dokumen & tampilan tetap aman.';
    $hasFold    = ($hasLongSub || !empty($highlights));

    static $cssPrinted = false;
    ob_start();
    if (!$cssPrinted) {
        $cssPrinted = true;
        ?>
        <style id="pa-sinova-upd-banner-css">
            div.notice.pa-upd-hero,.pa-upd-hero{position:relative;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px 14px;background:#ffffff !important;border:1px solid #cbd5e1 !important;border-left:4px solid #056e4f !important;border-radius:10px !important;padding:10px 14px !important;margin:10px 0 12px !important;color:#0f172a !important;box-shadow:0 1px 3px rgba(15,23,42,.06) !important}
            div.notice.pa-upd-hero{margin:12px 20px 10px 0 !important}
            [data-hub-mode="dark"] .pa-upd-hero{background:#111c24 !important;border-color:#263645 !important;border-left-color:#10b981 !important;color:#f1f5f9 !important}
            .pa-upd-hero-main{flex:1 1 360px;min-width:0}
            .pa-upd-row{display:flex;flex-wrap:wrap;align-items:center;gap:6px 10px}
            .pa-upd-badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;background:#ecfdf5;border:1px solid #a7f3d0;color:#047857;font-size:11px;font-weight:700;letter-spacing:.01em;white-space:nowrap}
            [data-hub-mode="dark"] .pa-upd-badge{background:rgba(16,185,129,.16);border-color:rgba(16,185,129,.4);color:#6ee7b7}
            div.notice.pa-upd-hero p.pa-upd-title,.pa-upd-hero p.pa-upd-title{margin:0 !important;padding:0 !important;font-size:13px !important;font-weight:700 !important;line-height:1.4 !important;color:#0f172a !important}
            [data-hub-mode="dark"] .pa-upd-hero p.pa-upd-title{color:#f1f5f9 !important}
            .pa-upd-ver-chip{display:inline-flex;align-items:center;padding:2px 7px;border-radius:6px;background:#f1f5f9;border:1px solid #e2e8f0;color:#475569;font-size:11px;font-weight:600;white-space:nowrap}
            .pa-upd-ver-chip.is-sig{background:#f0fdf4;border-color:#bbf7d0;color:#166534}
            .pa-upd-ver-chip.is-bad{background:#fef2f2;border-color:#fecaca;color:#991b1b}
            [data-hub-mode="dark"] .pa-upd-ver-chip{background:#1e293b;border-color:#334155;color:#cbd5e1}
            [data-hub-mode="dark"] .pa-upd-ver-chip.is-sig{background:rgba(22,101,52,.25);border-color:#166534;color:#86efac}
            .pa-upd-inline-link{font-size:12px;font-weight:600;color:#056e4f !important;text-decoration:none !important;white-space:nowrap}
            .pa-upd-inline-link:hover{text-decoration:underline !important}
            [data-hub-mode="dark"] .pa-upd-inline-link{color:#6ee7b7 !important}
            .pa-upd-fold{margin-top:6px;width:100%}
            .pa-upd-fold>summary{display:inline-flex;align-items:center;gap:4px;font-size:11.5px;font-weight:600;color:#475569;cursor:pointer;list-style:none}
            .pa-upd-fold>summary::-webkit-details-marker{display:none}
            .pa-upd-fold>summary::before{content:"▸";font-size:10px;transition:transform 150ms cubic-bezier(.23,1,.32,1)}
            .pa-upd-fold[open]>summary::before{transform:rotate(90deg)}
            [data-hub-mode="dark"] .pa-upd-fold>summary{color:#94a3b8}
            .pa-upd-list{margin:6px 0 0 16px;padding:0;list-style:disc;font-size:12px;line-height:1.48;color:#334155}
            [data-hub-mode="dark"] .pa-upd-list{color:#cbd5e1}
            .pa-upd-list li{margin:2px 0}
            .pa-upd-sub{margin:4px 0 0;font-size:11.5px;line-height:1.4;color:#475569}
            [data-hub-mode="dark"] .pa-upd-sub{color:#94a3b8}
            .pa-upd-actions{display:flex;flex-wrap:wrap;align-items:center;gap:6px;flex-shrink:0}
            .pa-upd-cta-btn{display:inline-flex !important;align-items:center;gap:5px;padding:6px 13px !important;height:auto !important;min-height:30px !important;line-height:1.25 !important;border-radius:7px !important;border:1px solid #045a40 !important;background:#056e4f !important;color:#ffffff !important;font-size:12.5px !important;font-weight:700 !important;cursor:pointer;text-decoration:none !important;box-shadow:none !important;transition:transform 150ms cubic-bezier(.23,1,.32,1),background-color 150ms ease}
            .pa-upd-cta-btn:hover,.pa-upd-cta-btn:focus-visible{background:#045a40 !important;color:#ffffff !important;outline:2px solid #056e4f;outline-offset:1px}
            .pa-upd-cta-btn:active{transform:scale(.97)}
            .pa-upd-sec-link{display:inline-flex;align-items:center;padding:5px 10px;min-height:30px;box-sizing:border-box;border-radius:7px;border:1px solid #cbd5e1;background:#f8fafc;color:#334155 !important;font-size:12px;font-weight:600;text-decoration:none !important;transition:background-color 150ms ease,transform 150ms cubic-bezier(.23,1,.32,1)}
            .pa-upd-sec-link:hover{background:#f1f5f9;color:#0f172a !important}
            .pa-upd-sec-link:active{transform:scale(.97)}
            [data-hub-mode="dark"] .pa-upd-sec-link{background:#1e293b;border-color:#334155;color:#e2e8f0 !important}
        </style>
        <?php
    }
    ?>
    <div class="<?php echo $context === 'wp' ? 'notice pa-upd-hero' : 'pa-upd-hero'; ?>" role="region" aria-label="Notifikasi Pembaruan PA SINOVA">
        <div class="pa-upd-hero-main">
            <div class="pa-upd-row">
                <span class="pa-upd-badge"><?php echo esc_html($badge); ?></span>
                <p class="pa-upd-title"><?php echo esc_html($title); ?></p>
                <?php if ($latest !== $current) : ?>
                    <span class="pa-upd-ver-chip"><?php echo esc_html(pa_sinova_format_version_label($current)); ?> &rarr; <?php echo esc_html(pa_sinova_format_version_label($latest)); ?></span>
                <?php endif; ?>
                <?php if (!empty($upd['sig_status']['verified'])) : ?>
                    <span class="pa-upd-ver-chip is-sig" title="Tanda tangan kriptografis rilis resmi valid">&#10004; Ed25519</span>
                <?php elseif (!empty($upd['sig_status']) && empty($upd['sig_status']['ok'])) : ?>
                    <span class="pa-upd-ver-chip is-bad">&#9888; Tanda Tangan Tidak Valid</span>
                <?php endif; ?>
                <a href="<?php echo esc_url($ghLogUrl); ?>" target="_blank" rel="noopener noreferrer" class="pa-upd-inline-link">GitHub &#8599;</a>
            </div>
            <?php if ($hasFold) : ?>
                <details class="pa-upd-fold">
                    <summary>Lihat rincian perubahan<?php echo !empty($highlights) ? (' (' . count(array_slice($highlights, 0, 5)) . ')') : ''; ?></summary>
                    <?php if ($hasLongSub) : ?>
                        <p class="pa-upd-sub"><?php echo esc_html($rawTitle); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($highlights)) : ?>
                        <ul class="pa-upd-list">
                            <?php foreach (array_slice($highlights, 0, 5) as $hl) : ?>
                                <li><?php echo esc_html((string) $hl); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </details>
            <?php endif; ?>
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
    $obStartLevel = ob_get_level();
    ob_start();
    $res = function_exists('pa_sinova_github_apply_update')
        ? pa_sinova_github_apply_update()
        : array('ok' => false, 'message' => 'Gagal: Pembaru GitHub belum tersedia.');
    while (ob_get_level() > $obStartLevel) {
        @ob_end_clean();
    }
    set_transient('pa_sinova_quick_upd_msg_' . get_current_user_id(), (string) ($res['message'] ?? 'Pembaruan selesai.'), 120);
    pa_starter_safe_redirect(admin_url('admin.php?page=pa-sinova-starter&tab=compliance'));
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

    if (function_exists('pa_sinova_admin_lazy_subfiles')) {
        foreach (pa_sinova_admin_lazy_subfiles() as $subRel) {
            $dest = __DIR__ . '/' . $subRel;
            if (!is_file($dest)) {
                $needMap['wordpress-mu-plugins/' . $subRel] = $dest;
            }
        }
    }

    $assets = pa_sinova_starter_asset_files();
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

    $allowUnsigned = defined('PA_SINOVA_ALLOW_UNSIGNED_UPDATE') && PA_SINOVA_ALLOW_UNSIGNED_UPDATE === true;
    $manCheck      = function_exists('pa_sinova_github_check_update') ? pa_sinova_github_check_update(false) : array();
    if (
        empty($manCheck['ok'])
        || empty($manCheck['sig_status']['ok'])
        || (empty($manCheck['sig_status']['verified']) && !$allowUnsigned)
        || (string) ($manCheck['version'] ?? '') !== PA_SINOVA_STARTER_VERSION
    ) {
        pa_starter_security_log('selfheal-aborted', 'Manifest signature/version mismatch on self-heal');
        return;
    }
    $manFiles = (!empty($manCheck['files_sha256']) && is_array($manCheck['files_sha256']))
        ? $manCheck['files_sha256']
        : array();
    if (empty($manFiles) && !$allowUnsigned) {
        return;
    }

    foreach ($needMap as $remoteRel => $destPath) {
        if ($remoteRel !== 'version.json' && !isset($manFiles[$remoteRel])) {
            continue;
        }
        $resp = wp_remote_get($rawBase . $remoteRel, array(
            'timeout'    => 15,
            'user-agent' => 'PA-SINOVA-SelfHeal/' . PA_SINOVA_STARTER_VERSION,
        ));
        if (is_wp_error($resp) || (int) wp_remote_retrieve_response_code($resp) !== 200) {
            continue;
        }
        $rawSh = (string) wp_remote_retrieve_body($resp);
        if ($remoteRel === 'version.json') {
            $vjDecoded = json_decode($rawSh, true);
            $vjSig     = is_array($vjDecoded) ? pa_sinova_verify_manifest_signature($vjDecoded) : array('ok' => false);
            if (
                !is_array($vjDecoded)
                || (string) ($vjDecoded['version'] ?? '') !== PA_SINOVA_STARTER_VERSION
                || empty($vjSig['ok'])
                || (empty($vjSig['verified']) && !$allowUnsigned)
            ) {
                continue;
            }
        } else {
            $shaOk = pa_sinova_verify_asset_sha256($remoteRel, $rawSh, $manFiles);
            if (empty($shaOk['ok'])) {
                continue;
            }
        }
        $val = pa_sinova_validate_remote_asset($remoteRel, $rawSh);
        if (empty($val['ok'])) {
            continue;
        }
        if (!is_dir(dirname($destPath))) {
            wp_mkdir_p(dirname($destPath));
        }
        if (pa_sinova_atomic_write_file($destPath, (string) $val['body'], 'sh')) {
            if (strpos($remoteRel, 'wordpress-mu-plugins/') === 0
                && strpos($remoteRel, 'wordpress-mu-plugins/admin/') !== 0
                && substr($destPath, -4) === '.php'
            ) {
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
        $migUrl      = admin_url('admin.php?page=pa-sinova-starter&tab=migration');
        $builderList = !empty($autoAdopt['builders']) && is_array($autoAdopt['builders'])
            ? ' &amp; page builder <strong>' . esc_html(implode(', ', array_map('strval', $autoAdopt['builders']))) . '</strong>'
            : '';
        echo '<div class="notice notice-info is-dismissible"><p><strong>PA SINOVA Starter Kit — Mode Adopsi Aktif Otomatis:</strong> Terdeteksi website WordPress yang sudah berisi <strong>'
            . (int) ($autoAdopt['posts'] ?? 0) . ' berita &amp; ' . (int) ($autoAdopt['pages'] ?? 0)
            . ' halaman</strong>' . $builderList . '. Desain, menu tema lama, font, dan Elementor Anda otomatis dilindungi serta <strong>CSP Mode Compat</strong> diaktifkan agar plugin pihak ketiga tetap berjalan normal. Panduan migrasi bertahap tersedia di <a href="'
            . esc_url($migUrl) . '"><strong>SINOVA Hub → Setup &amp; Migrasi</strong></a>.</p></div>';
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
