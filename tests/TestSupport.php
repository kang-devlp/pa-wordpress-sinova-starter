<?php
/**
 * Test bootstrap & dual-mode TestCase for PA SINOVA Starter Kit.
 * Supports both PHPUnit and the zero-dependency standalone runner (scripts/run-tests.php).
 */

declare(strict_types=1);

if (!defined('PA_SINOVA_ROOT')) {
    define('PA_SINOVA_ROOT', realpath(__DIR__ . '/..'));
}
if (!defined('ABSPATH')) {
    define('ABSPATH', PA_SINOVA_ROOT . '/');
}
if (!defined('WP_CONTENT_DIR')) {
    define('WP_CONTENT_DIR', sys_get_temp_dir() . '/pa-sinova-wp-content');
}
if (!defined('HOUR_IN_SECONDS')) {
    define('HOUR_IN_SECONDS', 3600);
}
if (!defined('DAY_IN_SECONDS')) {
    define('DAY_IN_SECONDS', 86400);
}
if (!defined('MINUTE_IN_SECONDS')) {
    define('MINUTE_IN_SECONDS', 60);
}

$GLOBALS['pa_test_options']    = array();
$GLOBALS['pa_test_transients'] = array();
$GLOBALS['pa_test_shortcodes'] = array();

if (!function_exists('add_action')) {
    function add_action($hook, $cb, $prio = 10, $args = 1) { return true; }
}
if (!function_exists('remove_action')) {
    function remove_action($hook, $cb, $prio = 10) { return true; }
}
if (!function_exists('did_action')) {
    function did_action($hook) { return 0; }
}
if (!function_exists('add_filter')) {
    function add_filter($hook, $cb, $prio = 10, $args = 1) { return true; }
}
if (!function_exists('add_shortcode')) {
    function add_shortcode($tag, $cb) {
        $GLOBALS['pa_test_shortcodes'][(string) $tag] = $cb;
    }
}
if (!function_exists('shortcode_exists')) {
    function shortcode_exists($tag) {
        return isset($GLOBALS['pa_test_shortcodes'][(string) $tag]);
    }
}
if (!function_exists('do_shortcode')) {
    function do_shortcode($content) {
        if (!is_string($content)) {
            return '';
        }
        return (string) preg_replace_callback('/\[([a-zA-Z0-9_-]+)([^\]]*)\]/', static function ($m) {
            $tag = (string) $m[1];
            if (!isset($GLOBALS['pa_test_shortcodes'][$tag])) {
                return $m[0];
            }
            $atts = array();
            if (preg_match_all('/([a-zA-Z0-9_-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s]+))/', (string) $m[2], $am, PREG_SET_ORDER)) {
                foreach ($am as $pair) {
                    $atts[strtolower($pair[1])] = (isset($pair[2]) && $pair[2] !== '') ? $pair[2] : ((isset($pair[3]) && $pair[3] !== '') ? $pair[3] : ($pair[4] ?? ''));
                }
            }
            return (string) call_user_func($GLOBALS['pa_test_shortcodes'][$tag], $atts, '');
        }, $content);
    }
}
if (!function_exists('shortcode_atts')) {
    function shortcode_atts($pairs, $atts, $shortcode = '') {
        $atts = is_array($atts) ? $atts : array();
        $out  = array();
        foreach ((array) $pairs as $name => $default) {
            $out[$name] = array_key_exists($name, $atts) ? $atts[$name] : $default;
        }
        return $out;
    }
}
if (!function_exists('register_rest_route')) {
    function register_rest_route($ns, $route, $args = array()) { return true; }
}
if (!function_exists('__return_false')) {
    function __return_false() { return false; }
}
if (!function_exists('__return_empty_string')) {
    function __return_empty_string() { return ''; }
}
if (!function_exists('wp_salt')) {
    function wp_salt($scheme = 'auth') { return 'pa-sinova-unit-test-salt-' . $scheme; }
}
if (!function_exists('get_option')) {
    function get_option($name, $default = false) {
        return array_key_exists((string) $name, $GLOBALS['pa_test_options'])
            ? $GLOBALS['pa_test_options'][(string) $name]
            : $default;
    }
}
if (!function_exists('update_option')) {
    function update_option($name, $val, $autoload = null) {
        $GLOBALS['pa_test_options'][(string) $name] = $val;
        return true;
    }
}
if (!function_exists('delete_option')) {
    function delete_option($name) {
        unset($GLOBALS['pa_test_options'][(string) $name]);
        return true;
    }
}
if (!function_exists('get_transient')) {
    function get_transient($key) {
        return $GLOBALS['pa_test_transients'][(string) $key] ?? false;
    }
}
if (!function_exists('set_transient')) {
    function set_transient($key, $val, $exp = 0) {
        $GLOBALS['pa_test_transients'][(string) $key] = $val;
        return true;
    }
}
if (!function_exists('delete_transient')) {
    function delete_transient($key) {
        unset($GLOBALS['pa_test_transients'][(string) $key]);
        return true;
    }
}
if (!function_exists('get_bloginfo')) {
    function get_bloginfo($show = '') {
        return $show === 'name' ? 'Pengadilan Agama Contoh' : '';
    }
}
if (!function_exists('home_url')) {
    function home_url($path = '') {
        $p = '/' . ltrim((string) $path, '/');
        return 'https://pa-satker.go.id' . ($p === '/' ? '/' : $p);
    }
}
if (!function_exists('site_url')) {
    function site_url($path = '') {
        return home_url($path);
    }
}
if (!function_exists('admin_url')) {
    function admin_url($path = '') {
        return 'https://pa-satker.go.id/wp-admin/' . ltrim((string) $path, '/');
    }
}
if (!function_exists('content_url')) {
    function content_url($path = '') {
        return 'https://pa-satker.go.id/wp-content/' . ltrim((string) $path, '/');
    }
}
if (!function_exists('wp_make_link_relative')) {
    function wp_make_link_relative($url) {
        return (string) preg_replace('#^https?://[^/]+#i', '', (string) $url);
    }
}
if (!function_exists('wp_parse_url')) {
    function wp_parse_url($url, $component = -1) {
        return parse_url((string) $url, $component);
    }
}
if (!function_exists('sanitize_key')) {
    function sanitize_key($key) {
        return (string) preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key));
    }
}
if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field($str) {
        $s = strip_tags((string) $str);
        return trim((string) preg_replace('/[\r\n\t ]+/', ' ', $s));
    }
}
if (!function_exists('sanitize_textarea_field')) {
    function sanitize_textarea_field($str) {
        return trim(strip_tags((string) $str));
    }
}
if (!function_exists('sanitize_title')) {
    function sanitize_title($title) {
        $t = strtolower(trim((string) $title));
        $t = (string) preg_replace('/[^a-z0-9\-_]+/', '-', $t);
        return trim($t, '-');
    }
}
if (!function_exists('sanitize_email')) {
    function sanitize_email($email) {
        $e = trim((string) $email);
        return filter_var($e, FILTER_VALIDATE_EMAIL) ? $e : '';
    }
}
if (!function_exists('esc_html')) {
    function esc_html($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_attr')) {
    function esc_attr($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_js')) {
    function esc_js($text) {
        $safe = str_replace(array('\\', "'", '"', "\r", "\n"), array('\\\\', "\\'", '\\"', '', '\\n'), (string) $text);
        return $safe;
    }
}
if (!function_exists('add_query_arg')) {
    function add_query_arg(...$args) {
        if (empty($args)) {
            return '';
        }
        if (is_array($args[0])) {
            $params = $args[0];
            $url    = (string) ($args[1] ?? '');
        } else {
            $params = array((string) $args[0] => (string) ($args[1] ?? ''));
            $url    = (string) ($args[2] ?? '');
        }
        $frag = '';
        $hashPos = strpos($url, '#');
        if ($hashPos !== false) {
            $frag = substr($url, $hashPos);
            $url  = substr($url, 0, $hashPos);
        }
        $base = $url;
        $qs   = array();
        $qPos = strpos($url, '?');
        if ($qPos !== false) {
            $base = substr($url, 0, $qPos);
            parse_str(substr($url, $qPos + 1), $qs);
        }
        foreach ($params as $k => $v) {
            if ($v === false) {
                unset($qs[$k]);
            } else {
                $qs[$k] = (string) $v;
            }
        }
        $qStr = http_build_query($qs);
        return $base . ($qStr !== '' ? ('?' . $qStr) : '') . $frag;
    }
}
if (!function_exists('esc_url')) {
    function esc_url($url) {
        return esc_url_raw($url);
    }
}
if (!function_exists('esc_url_raw')) {
    function esc_url_raw($url, $protocols = null) {
        $u = trim((string) $url);
        if ($u === '') {
            return '';
        }
        $u = str_replace(array("\r", "\n", "\0"), '', $u);
        $allowed = is_array($protocols) ? $protocols : array('http', 'https');
        if (strpos($u, '/') === 0) {
            return $u;
        }
        $scheme = strtolower((string) parse_url($u, PHP_URL_SCHEME));
        if ($scheme === '' || !in_array($scheme, array_map('strtolower', $allowed), true)) {
            return '';
        }
        return $u;
    }
}
if (!function_exists('get_the_date')) {
    function get_the_date($format = 'd M Y', $post = null) {
        return '31 Des 2026';
    }
}
if (!function_exists('get_the_post_thumbnail_url')) {
    function get_the_post_thumbnail_url($post = null, $size = 'post-thumbnail') {
        return '';
    }
}
if (!function_exists('wp_json_encode')) {
    function wp_json_encode($data, $flags = 0, $depth = 512) {
        return json_encode($data, $flags, $depth);
    }
}
if (!function_exists('wp_date')) {
    function wp_date($format, $timestamp = null) {
        return date((string) $format, $timestamp ?? time());
    }
}
if (!function_exists('wp_normalize_path')) {
    function wp_normalize_path($path) {
        return str_replace('\\', '/', (string) $path);
    }
}
if (!function_exists('wp_unslash')) {
    function wp_unslash($value) {
        return is_array($value) ? array_map('wp_unslash', $value) : (is_string($value) ? stripslashes($value) : $value);
    }
}
if (!function_exists('current_time')) {
    function current_time($type, $gmt = 0) {
        if ($type === 'timestamp' || $type === 'U') {
            return time();
        }
        return date($type === 'mysql' ? 'Y-m-d H:i:s' : (string) $type);
    }
}
if (!function_exists('wp_strip_all_tags')) {
    function wp_strip_all_tags($string, $remove_breaks = false) {
        $s = strip_tags((string) $string);
        return $remove_breaks ? trim((string) preg_replace('/[\r\n\t ]+/', ' ', $s)) : trim($s);
    }
}
if (!function_exists('wp_mkdir_p')) {
    function wp_mkdir_p($target) {
        return is_dir((string) $target) || @mkdir((string) $target, 0755, true);
    }
}
if (!function_exists('current_user_can')) {
    function current_user_can($cap) { return false; }
}
if (!function_exists('is_admin')) {
    function is_admin() { return false; }
}
if (!function_exists('wp_doing_ajax')) {
    function wp_doing_ajax() { return false; }
}
if (!function_exists('is_ssl')) {
    function is_ssl() { return true; }
}

if (!function_exists('wp_kses_post')) {
    function wp_kses_post($data) {
        $s = preg_replace('/<script\b[^>]*>[\s\S]*?<\/script>/i', '', (string) $data);
        $s = preg_replace('/\bon[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', (string) $s);
        $s = preg_replace('/(?:javascript|vbscript)\s*:/i', '', (string) $s);
        return (string) $s;
    }
}
if (!function_exists('wp_slash')) {
    function wp_slash($value) { return $value; }
}
if (!function_exists('get_post')) {
    function get_post($post = null) {
        $id = (int) $post;
        if (!isset($GLOBALS['pa_test_posts'][$id])) {
            return null;
        }
        $row = $GLOBALS['pa_test_posts'][$id];
        if ($row instanceof WP_Post) {
            return $row;
        }
        $p = new WP_Post();
        $p->ID = $id;
        $p->post_type = (string) ($row['post_type'] ?? 'page');
        $p->post_title = (string) ($row['post_title'] ?? '');
        $p->post_content = (string) ($row['post_content'] ?? '');
        $p->post_status = (string) ($row['post_status'] ?? 'publish');
        $p->post_name = (string) ($row['post_name'] ?? '');
        return $p;
    }
}
if (!class_exists('WP_Error')) {
    class WP_Error {
        public string $code;
        public string $message;
        public array $data;
        public function __construct($code = '', $message = '', $data = array()) {
            $this->code    = (string) $code;
            $this->message = (string) $message;
            $this->data    = is_array($data) ? $data : array();
        }
        public function get_error_code(): string { return $this->code; }
        public function get_error_message(): string { return $this->message; }
    }
}
if (!function_exists('is_wp_error')) {
    function is_wp_error($thing) { return $thing instanceof WP_Error; }
}

if (!class_exists('WP_Post')) {
    class WP_Post {
        public int $ID = 0;
        public string $post_type = 'page';
        public string $post_content = '';
        public string $post_excerpt = '';
        public string $post_status = 'publish';
        public string $post_title = '';
        public string $post_name = '';
    }
}
if (!class_exists('WP_REST_Request')) {
    class WP_REST_Request {
        public function get_header($k) { return ''; }
        public function get_body() { return ''; }
    }
}

require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/00-pa-sinova-config.php';
require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-security-hardening.php';
require_once PA_SINOVA_ROOT . '/wordpress-mu-plugins/pa-sinova-hub.php';

if (class_exists('\PHPUnit\Framework\TestCase')) {
    abstract class PA_Sinova_TestCase extends \PHPUnit\Framework\TestCase {}
} else {
    class PA_Sinova_AssertionFailed extends \RuntimeException {}

    abstract class PA_Sinova_TestCase {
        public int $assertionCount = 0;

        public function setUp(): void {}

        protected function fail(string $message = ''): void {
            throw new PA_Sinova_AssertionFailed($message !== '' ? $message : 'Assertion failed.');
        }

        protected function assertTrue($cond, string $message = ''): void {
            $this->assertionCount++;
            if ($cond !== true) {
                $this->fail($message !== '' ? $message : 'Expected true, got ' . var_export($cond, true));
            }
        }

        protected function assertFalse($cond, string $message = ''): void {
            $this->assertionCount++;
            if ($cond !== false) {
                $this->fail($message !== '' ? $message : 'Expected false, got ' . var_export($cond, true));
            }
        }

        protected function assertSame($expected, $actual, string $message = ''): void {
            $this->assertionCount++;
            if ($expected !== $actual) {
                $this->fail(($message !== '' ? $message . ': ' : '') . 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
            }
        }

        protected function assertEquals($expected, $actual, string $message = ''): void {
            $this->assertionCount++;
            if ($expected != $actual) {
                $this->fail(($message !== '' ? $message . ': ' : '') . 'Expected equality with ' . var_export($expected, true));
            }
        }

        protected function assertNotEmpty($val, string $message = ''): void {
            $this->assertionCount++;
            if (empty($val)) {
                $this->fail($message !== '' ? $message : 'Expected non-empty value.');
            }
        }

        protected function assertCount(int $expected, $haystack, string $message = ''): void {
            $this->assertionCount++;
            $actual = is_countable($haystack) ? count($haystack) : -1;
            if ($actual !== $expected) {
                $this->fail(($message !== '' ? $message . ': ' : '') . "Expected count {$expected}, got {$actual}");
            }
        }

        protected function assertGreaterThan($expected, $actual, string $message = ''): void {
            $this->assertionCount++;
            if (!($actual > $expected)) {
                $this->fail(($message !== '' ? $message . ': ' : '') . "Expected {$actual} > {$expected}");
            }
        }

        protected function assertLessThan($expected, $actual, string $message = ''): void {
            $this->assertionCount++;
            if (!($actual < $expected)) {
                $this->fail(($message !== '' ? $message . ': ' : '') . "Expected {$actual} < {$expected}");
            }
        }

        protected function assertStringContainsString(string $needle, string $haystack, string $message = ''): void {
            $this->assertionCount++;
            if (strpos($haystack, $needle) === false) {
                $this->fail(($message !== '' ? $message . ': ' : '') . "String does not contain '{$needle}'");
            }
        }

        protected function assertStringNotContainsString(string $needle, string $haystack, string $message = ''): void {
            $this->assertionCount++;
            if (strpos($haystack, $needle) !== false) {
                $this->fail(($message !== '' ? $message . ': ' : '') . "String unexpectedly contains '{$needle}'");
            }
        }
    }
}
