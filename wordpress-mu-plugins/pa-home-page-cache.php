<?php
/**
 * Plugin Name: PA SINOVA Starter - Safe Page HTML Cache (Early-Serve + Stale-While-Revalidate)
 * Description: Menyajikan cache HTML beranda & halaman publik statis sejak fase mu-plugins dengan TTL segar 30 menit, Stale-While-Revalidate 24 jam, dan shortcode [waktu_render] real-time.
 * Version: 3.1
 */

defined('ABSPATH') || exit;

defined('PA_HOME_CACHE_FRESH_TTL') || define('PA_HOME_CACHE_FRESH_TTL', 1800);
defined('PA_HOME_CACHE_STALE_TTL') || define('PA_HOME_CACHE_STALE_TTL', 86400);

add_action('init', static function () {
    if (!shortcode_exists('waktu_render')) {
        add_shortcode('waktu_render', static function () {
            return 'Rendering : ' . timer_stop(0, 3) . ' detik.';
        });
    }
}, 20);

function pa_home_page_cache_request_path(): string {
    $uri  = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
    $path = parse_url($uri, PHP_URL_PATH);
    if (!is_string($path)) {
        return '';
    }
    return $path === '' ? '/' : $path;
}

function pa_home_page_cache_request_host_and_scheme_ok(): bool {
    if (!function_exists('home_url')) {
        return true;
    }
    $homeRaw = (string) home_url('/');
    $homeParts = parse_url($homeRaw);
    if (!is_array($homeParts) || empty($homeParts['host'])) {
        return true;
    }
    $expectedHost = strtolower((string) $homeParts['host']);
    if (!empty($homeParts['port'])) {
        $p = (int) $homeParts['port'];
        if ($p !== 80 && $p !== 443) {
            $expectedHost .= ':' . $p;
        }
    }
    $reqHostRaw = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($reqHostRaw === '') {
        return false;
    }
    $reqHost = strtolower($reqHostRaw);
    $reqHost = (string) preg_replace('/:80$|:443$/', '', $reqHost);
    if (!hash_equals($expectedHost, $reqHost)) {
        return false;
    }

    $expectedScheme = strtolower((string) ($homeParts['scheme'] ?? 'http'));
    $cfVisitor      = strtolower((string) ($_SERVER['HTTP_CF_VISITOR'] ?? ''));
    $isReqHttps     = (
        (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        || (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_SSL']) === 'on')
        || ($cfVisitor !== '' && strpos($cfVisitor, '"https"') !== false)
    );
    $reqScheme = $isReqHttps ? 'https' : 'http';
    return $expectedScheme === $reqScheme;
}

function pa_home_page_cache_pages_dir(): string {
    return WP_CONTENT_DIR . '/cache/pa-pages';
}

function pa_home_page_cache_file(?string $path = null): string {
    $dir = WP_CONTENT_DIR . '/cache';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $path = $path ?? pa_home_page_cache_request_path();
    if ($path === '' || $path === '/') {
        return $dir . '/pa-homepage.html';
    }
    $pagesDir = pa_home_page_cache_pages_dir();
    if (!is_dir($pagesDir)) {
        @mkdir($pagesDir, 0755, true);
    }
    return $pagesDir . '/page-' . md5($path) . '.html';
}

function pa_home_page_cache_is_error_subrequest(): bool {
    foreach (array('REDIRECT_STATUS', 'REDIRECT_REDIRECT_STATUS') as $rk) {
        if (isset($_SERVER[$rk]) && $_SERVER[$rk] !== '') {
            $st = (int) $_SERVER[$rk];
            if ($st >= 400) {
                return true;
            }
        }
    }
    if (function_exists('http_response_code')) {
        $cur = http_response_code();
        if (is_int($cur) && $cur >= 400) {
            return true;
        }
    }
    return false;
}

function pa_home_page_cache_is_early_eligible(): bool {
    if (PHP_SAPI === 'cli' || (defined('WP_ADMIN') && WP_ADMIN)) {
        return false;
    }
    if (pa_home_page_cache_is_error_subrequest()) {
        return false;
    }
    if ((defined('DOING_AJAX') && DOING_AJAX) || (defined('DOING_CRON') && DOING_CRON) || (defined('REST_REQUEST') && REST_REQUEST) || (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST)) {
        return false;
    }
    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
    if ($method !== 'GET' && $method !== 'HEAD') {
        return false;
    }
    $query = isset($_SERVER['QUERY_STRING']) ? trim((string) $_SERVER['QUERY_STRING']) : '';
    if ($query !== '') {
        $qParams = array();
        parse_str($query, $qParams);
        $allowedTracking = array('fbclid', 'gclid', 'igshid', 'ref', 'gbraid', 'wbraid', 'msclkid');
        foreach (array_keys($qParams) as $qKey) {
            $kStr       = strtolower((string) $qKey);
            $isTracking = ($kStr !== '' && (strpos($kStr, 'utm_') === 0 || strpos($kStr, 'mc_') === 0 || in_array($kStr, $allowedTracking, true)));
            if (!$isTracking) {
                return false;
            }
        }
    }

    $path = pa_home_page_cache_request_path();
    if ($path === '' || !pa_home_page_cache_request_host_and_scheme_ok()) {
        return false;
    }
    if (function_exists('pa_sinova_custom_login_slug')) {
        $customLoginSlug = pa_sinova_custom_login_slug();
        if ($customLoginSlug !== '' && preg_match('#/' . preg_quote($customLoginSlug, '#') . '(?:/|$)#i', $path)) {
            return false;
        }
    }
    if ($path !== '/') {
        if (substr($path, -1) !== '/') {
            return false;
        }
        // Dukung instalasi WordPress di root maupun subfolder (misal /web_pa/feed/, /web_pa/author/)
        if (preg_match('#/(?:wp-admin|wp-content|wp-includes|wp-json|wp-login|xmlrpc|feed|author|comments|cart|checkout|my-account)(?:/|$)#i', $path)) {
            return false;
        }
        if (preg_match('/(?:sitemap|\.[a-z0-9]{2,5}\/?$)/i', $path)) {
            return false;
        }
    }

    if (!empty($_COOKIE) && is_array($_COOKIE)) {
        foreach (array_keys($_COOKIE) as $cName) {
            if (preg_match('/^(?:wordpress_logged_in_|wp-postpass_|comment_author_|wp_woocommerce_session_)/i', (string) $cName)) {
                return false;
            }
        }
    }
    return true;
}

function pa_home_page_cache_is_eligible(): bool {
    if (!pa_home_page_cache_is_early_eligible()) {
        return false;
    }
    if (function_exists('is_admin') && is_admin()) {
        return false;
    }
    if (function_exists('is_user_logged_in') && is_user_logged_in()) {
        return false;
    }
    if (defined('DONOTCACHEPAGE') && DONOTCACHEPAGE) {
        return false;
    }
    if ((function_exists('is_404') && is_404()) || (function_exists('is_search') && is_search()) || (function_exists('is_feed') && is_feed()) || (function_exists('is_preview') && is_preview())) {
        return false;
    }
    if (function_exists('post_password_required') && post_password_required()) {
        return false;
    }
    return true;
}

function pa_home_page_cache_stamp_render_time(string $html): string {
    global $timestart;
    $origin = (isset($timestart) && is_numeric($timestart))
        ? (float) $timestart
        : (isset($_SERVER['REQUEST_TIME_FLOAT']) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : microtime(true));
    $elapsed = max(0.001, microtime(true) - $origin);
    $label   = 'Rendering : ' . number_format($elapsed, 3, '.', '') . ' detik.';

    $updated = preg_replace('/Rendering\s*:\s*[0-9]+(?:[.,][0-9]+)?\s*detik\./i', $label, $html, 1);
    return is_string($updated) ? $updated : $html;
}

function pa_home_page_cache_mark_stale(): void {
    $staleAt = time() - (PA_HOME_CACHE_FRESH_TTL + 10);
    $home    = WP_CONTENT_DIR . '/cache/pa-homepage.html';
    if (is_file($home)) {
        @touch($home, $staleAt);
    }
    $pagesDir = pa_home_page_cache_pages_dir();
    if (is_dir($pagesDir)) {
        $files = @glob($pagesDir . '/page-*.html');
        if (is_array($files)) {
            foreach ($files as $f) {
                if (is_file($f)) {
                    @touch($f, $staleAt);
                }
            }
        }
    }
    if (function_exists('headers_sent') && !headers_sent()) {
        @header('X-LiteSpeed-Purge: *');
    }
}
function pa_home_page_cache_purge_now(): void {
    if (function_exists('pa_sinova_purge_html_cache_files')) {
        pa_sinova_purge_html_cache_files();
        return;
    }
    $home = WP_CONTENT_DIR . '/cache/pa-homepage.html';
    if (is_file($home)) {
        @unlink($home);
    }
    $pagesDir = pa_home_page_cache_pages_dir();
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
    if (function_exists('headers_sent') && !headers_sent()) {
        @header('X-LiteSpeed-Purge: *');
    }
}

add_action('save_post', 'pa_home_page_cache_mark_stale');
$pa_meta_cache_purge_cb = static function ($metaId, $objectId, $metaKey) {
    $key = (string) $metaKey;
    if (in_array($key, array('_elementor_edit_mode', '_wp_page_template'), true)) {
        pa_home_page_cache_purge_now();
    } elseif (in_array($key, array('_elementor_data', '_pa_kd_blocks', '_pa_kd_builder_json', '_pa_page_embed_url', '_pa_page_embed_mode', '_pa_page_embed_height', '_pa_page_embed_html', '_pa_mm_mode', '_pa_mm_url', '_pa_mm_icon', '_pa_mm_icon_url', '_thumbnail_id'), true)) {
        pa_home_page_cache_mark_stale();
    }
};
add_action('added_post_meta', $pa_meta_cache_purge_cb, 10, 3);
add_action('updated_post_meta', $pa_meta_cache_purge_cb, 10, 3);
add_action('deleted_post_meta', static function ($metaIds, $objectId, $metaKey) {
    $key = (string) $metaKey;
    if (in_array($key, array('_elementor_edit_mode', '_wp_page_template', '_et_pb_use_builder', '_fl_builder_enabled'), true)) {
        pa_home_page_cache_purge_now();
    } elseif (in_array($key, array('_elementor_data', '_pa_kd_blocks', '_pa_kd_builder_json', '_pa_page_embed_url', '_pa_page_embed_mode', '_pa_page_embed_height', '_pa_page_embed_html', '_pa_mm_mode', '_pa_mm_url', '_pa_mm_icon', '_pa_mm_icon_url', '_thumbnail_id'), true)) {
        pa_home_page_cache_mark_stale();
    }
}, 10, 3);
add_action('update_option_pa_sinova_starter_settings', 'pa_home_page_cache_purge_now');
add_action('add_option_pa_sinova_home_blocks', 'pa_home_page_cache_purge_now');
add_action('update_option_pa_sinova_home_blocks', 'pa_home_page_cache_purge_now');
add_action('delete_option_pa_sinova_home_blocks', 'pa_home_page_cache_purge_now');
add_action('add_option_pa_sinova_module_overrides_v1', 'pa_home_page_cache_purge_now');
add_action('update_option_pa_sinova_module_overrides_v1', 'pa_home_page_cache_purge_now');
add_action('delete_option_pa_sinova_module_overrides_v1', 'pa_home_page_cache_purge_now');
add_action('update_option_page_on_front', 'pa_home_page_cache_purge_now');
add_action('update_option_show_on_front', 'pa_home_page_cache_purge_now');
add_action('wp_update_nav_menu', 'pa_home_page_cache_mark_stale');
add_action('customize_save_after', 'pa_home_page_cache_mark_stale');

function pa_home_page_cache_send_body(string $html, bool $isHead): void {
    if ($isHead) {
        return;
    }
    $isLiteSpeed = function_exists('litespeed_finish_request') || stripos((string) ($_SERVER['SERVER_SOFTWARE'] ?? ''), 'litespeed') !== false;
    $acceptEnc   = strtolower((string) ($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''));
    $zlibOn      = ini_get('zlib.output_compression');
    $canGzip     = !$isLiteSpeed
        && (!$zlibOn || strtolower((string) $zlibOn) === 'off')
        && strpos($acceptEnc, 'gzip') !== false
        && function_exists('gzencode')
        && strlen($html) > 1024;

    if ($canGzip && !headers_sent()) {
        $gz = @gzencode($html, 6);
        if (is_string($gz) && $gz !== '') {
            header('Content-Encoding: gzip');
            header('Content-Length: ' . strlen($gz));
            echo $gz;
            return;
        }
    }
    echo $html;
}

(static function () {
    // Layer 2 Anti-AI Crawler Bot & Pencarian Flood: hentikan sedini mungkin sebelum query/WordPress berjalan (hemat CPU & EP hosting).
    if (PHP_SAPI !== 'cli' && !(defined('WP_ADMIN') && WP_ADMIN) && !(defined('DOING_CRON') && DOING_CRON)) {
        $hasLoggedInCookie = false;
        if (!empty($_COOKIE) && is_array($_COOKIE)) {
            foreach (array_keys($_COOKIE) as $cName) {
                if (strpos((string) $cName, 'wordpress_logged_in_') === 0) {
                    $hasLoggedInCookie = true;
                    break;
                }
            }
        }
        if (!$hasLoggedInCookie && function_exists('pa_starter_ai_bot_enabled') && pa_starter_ai_bot_enabled()
            && function_exists('pa_starter_is_blocked_ai_bot') && pa_starter_is_blocked_ai_bot()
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
    }

    if (!pa_home_page_cache_is_early_eligible()) {
        return;
    }
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua !== '' && preg_match('#\b(sqlmap|nikto|acunetix|havij|wpscan|masscan)\b#i', $ua)) {
        if (!headers_sent()) {
            status_header(403);
            header('Content-Type: application/json; charset=UTF-8');
            header('X-PA-WAF-Block: scanner-ua');
        }
        echo json_encode(array('ok' => false, 'code' => 403, 'reason' => 'scanner-ua'));
        exit;
    }

    $file = pa_home_page_cache_file();
    if (!is_readable($file)) {
        return;
    }
    $mtime = @filemtime($file);
    $size  = @filesize($file);
    if (!$mtime || !$size || $size < 4000) {
        return;
    }
    $age    = time() - $mtime;
    $isHead = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'HEAD';
    $etag   = 'W/"pa-' . dechex((int) $mtime) . '-' . dechex((int) $size) . '"';
    $nonce  = function_exists('pa_starter_csp_nonce') ? pa_starter_csp_nonce() : null;

    if ($age <= PA_HOME_CACHE_FRESH_TTL) {
        $isStrictCsp = function_exists('pa_starter_effective_csp_mode') && pa_starter_effective_csp_mode() === 'strict';
        $ifNoneMatch = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
        // Never reply 304 under Strict CSP so the browser never reuses HTML carrying an expired nonce.
        $isNotMod    = (!$isStrictCsp && $ifNoneMatch !== '' && strpos($ifNoneMatch, $etag) !== false);
        $html        = (!$isHead && !$isNotMod) ? @file_get_contents($file) : false;
        if (is_string($html) && $html !== '') {
            $GLOBALS['pa_early_cache_html'] = $html;
        }
        if (!headers_sent()) {
            if (!$isNotMod) {
                if (function_exists('status_header')) {
                    status_header(200);
                } else {
                    header('HTTP/1.1 200 OK', true, 200);
                }
            }
            if (function_exists('pa_starter_emit_security_headers')) {
                pa_starter_emit_security_headers(true, $nonce);
            }
            header('X-PA-Homepage-Cache: HIT-EARLY');
            header('X-PA-Cache-Age: ' . max(0, $age));
            header('Vary: Accept-Encoding');
            if ($isStrictCsp) {
                header('Cache-Control: private, no-store, no-cache, must-revalidate');
                header('X-LiteSpeed-Cache-Control: no-cache');
            } else {
                header('ETag: ' . $etag);
                header('Cache-Control: public, max-age=60, s-maxage=120, stale-while-revalidate=300');
                header('X-LiteSpeed-Cache-Control: public,max-age=1800');
                header('X-LiteSpeed-Tag: pa_sinova_page');
            }
            header('Content-Type: text/html; charset=UTF-8');
        }
        unset($GLOBALS['pa_early_cache_html']);

        if ($isNotMod) {
            if (!headers_sent()) {
                status_header(304);
            }
            exit;
        }

        if (!$isHead && is_string($html) && $html !== '') {
            $html = pa_home_page_cache_stamp_render_time($html);
            if (
                $nonce !== null
                && function_exists('pa_starter_effective_csp_mode')
                && pa_starter_effective_csp_mode() === 'strict'
                && function_exists('pa_starter_inject_csp_nonce_into_html')
            ) {
                $html = pa_starter_inject_csp_nonce_into_html($html, $nonce);
            }
            pa_home_page_cache_send_body($html, false);
        }
        exit;
    }

    if ($age <= PA_HOME_CACHE_STALE_TTL && (function_exists('litespeed_finish_request') || function_exists('fastcgi_finish_request'))) {
        $lockFile  = $file . '.lock';
        $lockMtime = @filemtime($lockFile);
        $hasLock   = ($lockMtime !== false && (time() - (int) $lockMtime) < 300);
        if (!$hasLock) {
            @touch($file, time() - (PA_HOME_CACHE_FRESH_TTL - 45));
            @file_put_contents($lockFile, (string) time(), LOCK_EX);
            $GLOBALS['pa_home_bg_lock_file'] = $lockFile;
        }
        $html = !$isHead ? @file_get_contents($file) : false;
        if (is_string($html) && $html !== '') {
            $GLOBALS['pa_early_cache_html'] = $html;
        }
        if (!headers_sent()) {
            $isStrictCsp = function_exists('pa_starter_effective_csp_mode') && pa_starter_effective_csp_mode() === 'strict';
            if (function_exists('status_header')) {
                status_header(200);
            } else {
                header('HTTP/1.1 200 OK', true, 200);
            }
            if (function_exists('pa_starter_emit_security_headers')) {
                pa_starter_emit_security_headers(true, $nonce);
            }
            header('X-PA-Homepage-Cache: ' . ($hasLock ? 'STALE-LOCKED' : 'STALE-REVALIDATE'));
            header('X-PA-Cache-Age: ' . max(0, $age));
            header('Vary: Accept-Encoding');
            if ($isStrictCsp) {
                header('Cache-Control: private, no-store, no-cache, must-revalidate');
                header('X-LiteSpeed-Cache-Control: no-cache');
            } else {
                header('ETag: ' . $etag);
                header('Cache-Control: public, max-age=30, s-maxage=60, stale-while-revalidate=120');
                header('X-LiteSpeed-Cache-Control: public,max-age=1800');
                header('X-LiteSpeed-Tag: pa_sinova_page');
            }
            header('Content-Type: text/html; charset=UTF-8');
        }
        unset($GLOBALS['pa_early_cache_html']);
        if (!$isHead && is_string($html) && $html !== '') {
            $html = pa_home_page_cache_stamp_render_time($html);
            if (
                $nonce !== null
                && function_exists('pa_starter_effective_csp_mode')
                && pa_starter_effective_csp_mode() === 'strict'
                && function_exists('pa_starter_inject_csp_nonce_into_html')
            ) {
                $html = pa_starter_inject_csp_nonce_into_html($html, $nonce);
            }
            pa_home_page_cache_send_body($html, false);
        }
        if ($hasLock) {
            exit;
        }
        @ignore_user_abort(true);
        if (function_exists('litespeed_finish_request')) {
            @litespeed_finish_request();
        } elseif (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
        }
        $GLOBALS['pa_home_bg_revalidate'] = true;
    }
})();

if (function_exists('add_filter')) {
    add_filter('redirect_canonical', static function ($redirectUrl) {
        return !empty($GLOBALS['pa_home_bg_revalidate']) ? false : $redirectUrl;
    }, 999);
    add_filter('wp_redirect', static function ($location) {
        return !empty($GLOBALS['pa_home_bg_revalidate']) ? false : $location;
    }, 999);
}

function pa_home_page_cache_start(): void {
    $isEligible    = pa_home_page_cache_is_eligible();
    $needStrictCsp = (!is_admin() && function_exists('pa_starter_effective_csp_mode') && pa_starter_effective_csp_mode() === 'strict');
    if (function_exists('headers_sent') && !headers_sent()) {
        if ($isEligible && !$needStrictCsp) {
            @header('X-LiteSpeed-Cache-Control: public,max-age=1800');
            @header('X-LiteSpeed-Tag: pa_sinova_page');
        } else {
            @header('X-LiteSpeed-Cache-Control: no-cache');
        }
    }
    if ($isEligible || !empty($GLOBALS['pa_home_bg_revalidate']) || $needStrictCsp) {
        ob_start('pa_home_page_cache_store');
    }
}
add_action('template_redirect', 'pa_home_page_cache_start', -999);

function pa_home_page_cache_store($html) {
    if (!is_string($html) || $html === '' || stripos($html, '</html>') === false) {
        return $html;
    }

    $code = function_exists('http_response_code') ? (int) http_response_code() : 200;
    $isBg = !empty($GLOBALS['pa_home_bg_revalidate']);

    $hasSensitiveForm = (
        stripos($html, 'id="loginform"') !== false ||
        stripos($html, 'name="wp-submit"') !== false ||
        stripos($html, 'cf-turnstile') !== false ||
        stripos($html, 'post-password-form') !== false ||
        stripos($html, 'name="post_password"') !== false ||
        stripos($html, 'name="_wpnonce"') !== false ||
        stripos($html, 'wpApiSettings') !== false ||
        stripos($html, 'pa_sinova_nonce') !== false
    );

    $hasBrokenOutput = (bool) preg_match('/\[pa_[a-z0-9_]+(?:\s+[^\]]*)?\]|<b>(?:Fatal|Parse) error<\/b>:/i', $html);
    $canCache = ($code === 200 && !pa_home_page_cache_is_error_subrequest() && !$hasSensitiveForm && !$hasBrokenOutput && pa_home_page_cache_is_eligible());

    if ($canCache) {
        $optimized = preg_replace_callback('/<style\b([^>]*)>([\s\S]*?)<\/style>/i', static function ($m) {
            $css = $m[2];
            $css = preg_replace('/\/\*[\s\S]*?\*\//', '', $css);
            $css = preg_replace('/\s*\r?\n\s*/', '', $css);
            $css = preg_replace('/\s{2,}/', ' ', $css);
            $css = str_replace(array(' {', '{ ', ' }', '; ', ': '), array('{', '{', '}', ';', ':'), $css);
            return '<style' . $m[1] . '>' . trim($css) . '</style>';
        }, $html);
        if (is_string($optimized) && $optimized !== '') {
            $html = $optimized;
        }
        $strippedComments = preg_replace('/<(script|style|textarea)\b[^>]*>[\s\S]*?<\/\1>(*SKIP)(*FAIL)|<!--(?!\s*\[if\b)[\s\S]*?-->/i', '', $html);
        if (is_string($strippedComments) && $strippedComments !== '') {
            $html = $strippedComments;
        }

        $cacheHtml = function_exists('pa_starter_strip_csp_nonce_from_html')
            ? pa_starter_strip_csp_nonce_from_html($html)
            : $html;

        $file = pa_home_page_cache_file();
        $tmp  = $file . '.tmp.' . getmypid();
        if (@file_put_contents($tmp, $cacheHtml, LOCK_EX) !== false) {
            @rename($tmp, $file);
        } else {
            @unlink($tmp);
        }
        @unlink($file . '.lock');
    }

    if (!empty($GLOBALS['pa_home_bg_lock_file']) && is_string($GLOBALS['pa_home_bg_lock_file'])) {
        @unlink($GLOBALS['pa_home_bg_lock_file']);
        unset($GLOBALS['pa_home_bg_lock_file']);
    }

    if ($isBg) {
        return '';
    }

    if (!is_admin() && !headers_sent() && stripos($html, '<iframe') !== false && function_exists('pa_starter_emit_security_headers')) {
        $finalNonce = function_exists('pa_starter_csp_nonce') ? pa_starter_csp_nonce() : null;
        pa_starter_emit_security_headers(true, $finalNonce, $html);
    }

    if (
        !is_admin()
        && function_exists('pa_starter_effective_csp_mode')
        && pa_starter_effective_csp_mode() === 'strict'
        && function_exists('pa_starter_csp_nonce')
        && function_exists('pa_starter_inject_csp_nonce_into_html')
    ) {
        $html = pa_starter_inject_csp_nonce_into_html($html, pa_starter_csp_nonce());
    }

    return $html;
}
