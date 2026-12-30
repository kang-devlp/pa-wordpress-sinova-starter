<?php
/**
 * Plugin Name: PA Starter - Official RSS Feeds (MA RI & Badilag), Data Operasional, Quick Search & SEO JSON-LD
 * Description: Mengambil dan menayangkan pengumuman resmi MA RI, Ditjen Badilag & PTA via RSS, SIMTEPA plug-and-play, Feed Media Sosial ringan, Tab Artikel Hukum & Panggilan Ghaib, serta Pencarian Kilat & JSON-LD.
 * Version: 3.1
 */

defined('ABSPATH') || exit;

define('PA_PORTAL_RECORDS_DB_VER', '1.0');

// ============================================================================
// 1. SSRF-SAFE REMOTE FETCHER & RSS FEED RESMI MA RI / DITJEN BADILAG
// ============================================================================

function pa_portal_find_system_ca_bundle(): string {
    $candidates = array(
        '/etc/pki/tls/certs/ca-bundle.crt',
        '/etc/ssl/certs/ca-certificates.crt',
        '/etc/ssl/cert.pem',
        '/etc/pki/ca-trust/extracted/pem/tls-ca-bundle.pem',
        '/usr/local/etc/openssl@3/cert.pem',
    );
    foreach ($candidates as $caPath) {
        if (is_file($caPath) && is_readable($caPath) && (int) @filesize($caPath) > 10000) {
            return $caPath;
        }
    }
    return '';
}

function pa_portal_is_public_ip(string $ip): bool {
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return false;
    }
    if (strpos($ip, '169.254.') === 0 || preg_match('/^(?:fc|fd|fe80:)/i', $ip)) {
        return false;
    }
    return true;
}

function pa_portal_ssrf_validate_url(string $targetUrl, array $allowedSuffixes = array('mahkamahagung.go.id', 'badilag.net', 'go.id')): array {
    $targetUrl = trim($targetUrl);
    $scheme    = strtolower((string) parse_url($targetUrl, PHP_URL_SCHEME));
    $host      = strtolower((string) parse_url($targetUrl, PHP_URL_HOST));

    if (!in_array($scheme, array('http', 'https'), true) || $host === '') {
        return array('ok' => false, 'error' => 'Skema atau host URL tidak valid.');
    }

    if (!empty($allowedSuffixes)) {
        $hostOk = false;
        foreach ($allowedSuffixes as $sfx) {
            $sfx = ltrim(strtolower((string) $sfx), '.');
            if ($sfx === '') {
                continue;
            }
            if ($host === $sfx || (strlen($host) > strlen($sfx) && substr($host, -strlen($sfx) - 1) === '.' . $sfx)) {
                $hostOk = true;
                break;
            }
        }
        if (!$hostOk) {
            return array('ok' => false, 'error' => 'Host berada di luar daftar domain resmi yang diizinkan.');
        }
    }

    $ips = array();
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        $ips[] = $host;
    } else {
        $v4 = @gethostbynamel($host);
        if (is_array($v4)) {
            $ips = array_merge($ips, $v4);
        }
        if (function_exists('dns_get_record')) {
            $v6 = @dns_get_record($host, DNS_AAAA);
            if (is_array($v6)) {
                foreach ($v6 as $rec) {
                    if (!empty($rec['ipv6'])) {
                        $ips[] = (string) $rec['ipv6'];
                    }
                }
            }
        }
    }

    $ips = array_values(array_unique($ips));
    if (empty($ips)) {
        return array('ok' => false, 'error' => 'Host tidak dapat diresolusi.');
    }
    foreach ($ips as $ip) {
        if (!pa_portal_is_public_ip((string) $ip)) {
            return array('ok' => false, 'error' => 'Alamat IP privat/lokal ditolak oleh pelindung SSRF.');
        }
    }
    return array('ok' => true, 'error' => '');
}

function pa_portal_ssrf_safe_get(string $url, array $allowedSuffixes = array('mahkamahagung.go.id', 'badilag.net', 'go.id'), int $timeout = 5, array $headers = array(), int $maxBytes = 2097152): array {
    $currentUrl = trim($url);
    for ($hop = 0; $hop <= 2; $hop++) {
        $chk = pa_portal_ssrf_validate_url($currentUrl, $allowedSuffixes);
        if (empty($chk['ok'])) {
            return array('ok' => false, 'body' => '', 'error' => (string) $chk['error']);
        }

        $reqArgs = array(
            'timeout'             => $timeout,
            'redirection'         => 0,
            'sslverify'           => true,
            'limit_response_size' => max(65536, min(8388608, $maxBytes)),
            'user-agent'          => 'PA-SINOVA-Portal/' . (defined('PA_SINOVA_STARTER_VERSION') ? PA_SINOVA_STARTER_VERSION : '3.3.0'),
        );
        if (!empty($headers)) {
            $reqArgs['headers'] = $headers;
        }
        $resp = wp_remote_get($currentUrl, $reqArgs);
        if (is_wp_error($resp)) {
            $errMsg = (string) $resp->get_error_message();
            if (preg_match('/cURL error 60|SSL certificate|unable to get local issuer/i', $errMsg)) {
                $sysCa = pa_portal_find_system_ca_bundle();
                if ($sysCa !== '') {
                    $retryArgs                    = $reqArgs;
                    $retryArgs['sslverify']       = true;
                    $retryArgs['sslcertificates'] = $sysCa;
                    $resp                         = wp_remote_get($currentUrl, $retryArgs);
                }
            }
            if (is_wp_error($resp)) {
                return array('ok' => false, 'body' => '', 'code' => 0, 'error' => $resp->get_error_message());
            }
        }
        $code = (int) wp_remote_retrieve_response_code($resp);
        if (in_array($code, array(301, 302, 303, 307, 308), true)) {
            $loc = (string) wp_remote_retrieve_header($resp, 'location');
            if ($loc === '' || $hop === 2) {
                return array('ok' => false, 'body' => '', 'code' => $code, 'error' => 'Redirect tidak valid atau terlalu banyak.');
            }
            if (strpos($loc, '//') === 0) {
                $loc = (parse_url($currentUrl, PHP_URL_SCHEME) ?: 'https') . ':' . $loc;
            } elseif (strpos($loc, '/') === 0) {
                $p   = parse_url($currentUrl);
                $loc = ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '') . (!empty($p['port']) ? ':' . $p['port'] : '') . $loc;
            }
            $currentUrl = $loc;
            continue;
        }
        $body = (string) wp_remote_retrieve_body($resp);
        if ($code !== 200 || $body === '') {
            return array('ok' => false, 'body' => '', 'code' => $code, 'error' => 'HTTP ' . $code);
        }
        return array('ok' => true, 'body' => $body, 'code' => 200, 'error' => '');
    }

    return array('ok' => false, 'body' => '', 'code' => 0, 'error' => 'Terlalu banyak pengalihan.');
}

function pa_portal_ssrf_safe_post(string $url, array $postBody = array(), array $allowedSuffixes = array('mahkamahagung.go.id', 'badilag.net', 'go.id'), int $timeout = 10, array $headers = array(), int $maxBytes = 2097152): array {
    $currentUrl = trim($url);
    $reqArgs    = array(
        'timeout'             => $timeout,
        'redirection'         => 0,
        'sslverify'           => true,
        'limit_response_size' => max(65536, min(8388608, $maxBytes)),
        'user-agent'          => 'PA-SINOVA-Portal/' . (defined('PA_SINOVA_STARTER_VERSION') ? PA_SINOVA_STARTER_VERSION : '3.3.0'),
        'body'                => $postBody,
    );
    if (!empty($headers)) {
        $reqArgs['headers'] = $headers;
    }

    for ($hop = 0; $hop < 4; $hop++) {
        $chk = pa_portal_ssrf_validate_url($currentUrl, $allowedSuffixes);
        if (empty($chk['ok'])) {
            return array('ok' => false, 'body' => '', 'code' => 0, 'error' => (string) $chk['error']);
        }

        $resp = wp_remote_post($currentUrl, $reqArgs);
        if (is_wp_error($resp)) {
            $errMsg = (string) $resp->get_error_message();
            if (preg_match('/cURL error 60|SSL certificate|unable to get local issuer/i', $errMsg)) {
                $sysCa = pa_portal_find_system_ca_bundle();
                if ($sysCa !== '') {
                    $retryArgs                    = $reqArgs;
                    $retryArgs['sslverify']       = true;
                    $retryArgs['sslcertificates'] = $sysCa;
                    $resp                         = wp_remote_post($currentUrl, $retryArgs);
                }
            }
            if (is_wp_error($resp)) {
                return array('ok' => false, 'body' => '', 'code' => 0, 'error' => $resp->get_error_message());
            }
        }

        $code = (int) wp_remote_retrieve_response_code($resp);
        if ($code >= 300 && $code < 400) {
            $loc = trim((string) wp_remote_retrieve_header($resp, 'location'));
            if ($loc === '') {
                return array('ok' => false, 'body' => '', 'code' => $code, 'error' => 'Pengalihan HTTP ' . $code . ' tanpa tujuan.');
            }
            if (strpos($loc, '//') === 0) {
                $loc = ((string) parse_url($currentUrl, PHP_URL_SCHEME) ?: 'https') . ':' . $loc;
            } elseif (!preg_match('#^https?://#i', $loc)) {
                $baseParts = parse_url($currentUrl);
                $origin    = (string) ($baseParts['scheme'] ?? 'https') . '://' . (string) ($baseParts['host'] ?? '');
                if (!empty($baseParts['port'])) {
                    $origin .= ':' . (int) $baseParts['port'];
                }
                if (strpos($loc, '/') === 0) {
                    $loc = $origin . $loc;
                } else {
                    $basePath = (string) ($baseParts['path'] ?? '/');
                    $baseDir  = substr($basePath, -1) === '/' ? $basePath : rtrim(dirname($basePath), '/\\') . '/';
                    $loc      = $origin . $baseDir . ltrim($loc, '/');
                }
            }
            $currentUrl = $loc;
            continue;
        }

        $body = (string) wp_remote_retrieve_body($resp);
        if ($code !== 200 || $body === '') {
            return array('ok' => false, 'body' => '', 'code' => $code, 'error' => 'HTTP ' . $code);
        }
        return array('ok' => true, 'body' => $body, 'code' => 200, 'error' => '');
    }

    return array('ok' => false, 'body' => '', 'code' => 0, 'error' => 'Terlalu banyak pengalihan.');
}

function pa_portal_trim_text(string $text, int $max = 140): string {
    $clean = trim((string) preg_replace('/\s+/', ' ', wp_strip_all_tags($text)));
    if ($clean === '') {
        return '';
    }
    $len = function_exists('mb_strlen') ? mb_strlen($clean, 'UTF-8') : strlen($clean);
    if ($len <= $max) {
        return $clean;
    }
    $cut = function_exists('mb_substr') ? mb_substr($clean, 0, $max - 3, 'UTF-8') : substr($clean, 0, $max - 3);
    return rtrim($cut) . '...';
}

function pa_portal_format_id_date(int $ts): string {
    if ($ts <= 0) {
        return '';
    }
    $mons = array(1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des');
    $wib  = $ts + 7 * 3600;
    $m    = (int) gmdate('n', $wib);
    return gmdate('d', $wib) . ' ' . ($mons[$m] ?? gmdate('M', $wib)) . ' ' . gmdate('Y', $wib);
}

/**
 * Ekstrak struktur tabel HTML (rows/cells/img/link) menggunakan DOMDocument bila aktif,
 * dengan fallback tokenizer PHP murni agar hosting tanpa ext-dom tetap bisa sinkronisasi.
 *
 * @return array<int, array<int, array<string, mixed>>>
 */
function pa_portal_extract_html_tables(string $html, bool $preserveBr = false, bool $forceFallback = false): array {
    $clean = preg_replace('/^\xEF\xBB\xBF/', '', $html);
    $clean = (string) $clean;
    if ($preserveBr) {
        $clean = (string) preg_replace('/<br\s*\/?>/i', ' · ', $clean);
    }
    if (trim($clean) === '') {
        return array();
    }

    $normText = static function (string $txt) use ($preserveBr): string {
        $t = html_entity_decode($txt, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $t = trim((string) preg_replace('/[\x{00A0}\s]+/u', ' ', $t));
        if ($preserveBr) {
            $t = trim((string) preg_replace('/(?:\s*·\s*){2,}/u', ' · ', $t));
            $t = trim($t, " \t\n\r\0\x0B·");
            $t = trim((string) preg_replace('/:\s*·\s*/u', ': ', $t));
        }
        return $t;
    };

    if (!$forceFallback && class_exists('DOMDocument') && function_exists('libxml_use_internal_errors')) {
        $prevErr = libxml_use_internal_errors(true);
        $dom     = new DOMDocument();
        $loaded  = @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $clean, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErr);
        if ($loaded) {
            $xpath  = new DOMXPath($dom);
            $tables = $xpath->query('//table');
            $out    = array();
            if ($tables && $tables->length > 0) {
                foreach ($tables as $tbl) {
                    $trs     = $xpath->query('.//tr', $tbl);
                    $tblRows = array();
                    if ($trs) {
                        foreach ($trs as $tr) {
                            $cells   = array();
                            $rowImgs = array();
                            $rowLnks = array();
                            foreach ($tr->childNodes as $child) {
                                if (!$child instanceof DOMElement) {
                                    continue;
                                }
                                $tag = strtolower($child->tagName);
                                if ($tag !== 'td' && $tag !== 'th') {
                                    continue;
                                }
                                $cImgs = array();
                                $cLnks = array();
                                $imNodes = $xpath->query('.//img[@src]', $child);
                                if ($imNodes) {
                                    foreach ($imNodes as $imn) {
                                        $src = trim((string) $imn->getAttribute('src'));
                                        if ($src !== '') {
                                            $cImgs[]   = $src;
                                            $rowImgs[] = $src;
                                        }
                                    }
                                }
                                $lnNodes = $xpath->query('.//a[@href]', $child);
                                if ($lnNodes) {
                                    foreach ($lnNodes as $lnn) {
                                        $href = trim((string) $lnn->getAttribute('href'));
                                        if ($href !== '') {
                                            $cLnks[]   = $href;
                                            $rowLnks[] = $href;
                                        }
                                    }
                                }
                                $cells[] = array(
                                    'tag'   => $tag,
                                    'text'  => $normText((string) $child->textContent),
                                    'imgs'  => $cImgs,
                                    'links' => $cLnks,
                                );
                            }
                            if (!empty($cells)) {
                                $tblRows[] = array(
                                    'cells' => $cells,
                                    'imgs'  => $rowImgs,
                                    'links' => $rowLnks,
                                );
                            }
                        }
                    }
                    $out[] = $tblRows;
                }
            }
            return $out;
        }
    }

    // Pure-PHP HTML table stack fallback (aman untuk tabel bersarang & tanpa ext-dom/libxml)
    $stripped = (string) preg_replace('#<(script|style|noscript)\b[^>]*>[\s\S]*?</\1>#i', '', $clean);
    if (!preg_match_all('/<\/?(?:table|tr|td|th)\b[^>]*>/i', $stripped, $tokens, PREG_OFFSET_CAPTURE)) {
        return array();
    }

    $tablesOut = array();
    $stack     = array();
    $len       = strlen($stripped);

    $closeCell = static function (array &$top, int $closePos) use ($stripped, $normText): void {
        if ($top['cell'] === null || $top['row'] === null) {
            return;
        }
        $inner = substr($stripped, $top['cell']['start'], max(0, $closePos - $top['cell']['start']));
        $cImgs = array();
        $cLnks = array();
        if (preg_match_all('/<img\b[^>]*\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $inner, $imMatches, PREG_SET_ORDER)) {
            foreach ($imMatches as $im) {
                $src = html_entity_decode(trim((string) ($im[1] !== '' ? $im[1] : ($im[2] !== '' ? $im[2] : ($im[3] ?? '')))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if ($src !== '') {
                    $cImgs[]                 = $src;
                    $top['row']['imgs'][]    = $src;
                }
            }
        }
        if (preg_match_all('/<a\b[^>]*\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $inner, $lnMatches, PREG_SET_ORDER)) {
            foreach ($lnMatches as $ln) {
                $href = html_entity_decode(trim((string) ($ln[1] !== '' ? $ln[1] : ($ln[2] !== '' ? $ln[2] : ($ln[3] ?? '')))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if ($href !== '') {
                    $cLnks[]                  = $href;
                    $top['row']['links'][]    = $href;
                }
            }
        }
        $txt = $normText(strip_tags(str_replace(array('<br>', '<br/>', '<br />'), ' ', $inner)));
        $top['row']['cells'][] = array(
            'tag'   => $top['cell']['tag'],
            'text'  => $txt,
            'imgs'  => $cImgs,
            'links' => $cLnks,
        );
        $top['cell'] = null;
    };

    $closeRow = static function (array &$top, int $closePos) use ($closeCell): void {
        if ($top['row'] === null) {
            return;
        }
        $closeCell($top, $closePos);
        if (!empty($top['row']['cells'])) {
            $top['rows'][] = $top['row'];
        }
        $top['row'] = null;
    };

    foreach ($tokens[0] as $tk) {
        $rawTag = $tk[0];
        $pos    = (int) $tk[1];
        $endPos = $pos + strlen($rawTag);
        $isClose = strpos($rawTag, '</') === 0;
        if (!preg_match('/^<\/?\s*(table|tr|td|th)\b/i', $rawTag, $tm)) {
            continue;
        }
        $name = strtolower($tm[1]);

        if ($name === 'table') {
            if (!$isClose) {
                $stack[] = array('rows' => array(), 'row' => null, 'cell' => null);
            } elseif (!empty($stack)) {
                $idx = count($stack) - 1;
                $closeRow($stack[$idx], $pos);
                $done        = array_pop($stack);
                $tablesOut[] = $done['rows'];
            }
            continue;
        }
        if (empty($stack)) {
            continue;
        }
        $idx = count($stack) - 1;
        if ($name === 'tr') {
            if (!$isClose) {
                $closeRow($stack[$idx], $pos);
                $stack[$idx]['row'] = array('cells' => array(), 'imgs' => array(), 'links' => array());
            } else {
                $closeRow($stack[$idx], $pos);
            }
        } elseif ($name === 'td' || $name === 'th') {
            if (!$isClose) {
                if ($stack[$idx]['row'] === null) {
                    $stack[$idx]['row'] = array('cells' => array(), 'imgs' => array(), 'links' => array());
                }
                $closeCell($stack[$idx], $pos);
                $stack[$idx]['cell'] = array('tag' => $name, 'start' => $endPos);
            } else {
                $closeCell($stack[$idx], $pos);
            }
        }
    }
    while (!empty($stack)) {
        $idx = count($stack) - 1;
        $closeRow($stack[$idx], $len);
        $done        = array_pop($stack);
        $tablesOut[] = $done['rows'];
    }
    return $tablesOut;
}

/**
 * Parser RSS 2.0 / Atom XML berbasis PHP murni sebagai fallback saat SimpleXML/DOMDocument nonaktif.
 *
 * @return array<int, array<string, mixed>>
 */
function pa_portal_parse_xml_feed_items_raw(string $xml, int $limit = 10): array {
    $xml = trim($xml);
    if ($xml === '') {
        return array();
    }
    $blocks = array();
    if (preg_match_all('/<item\b[^>]*>([\s\S]*?)<\/item>/i', $xml, $rm) && !empty($rm[1])) {
        $blocks = $rm[1];
    } elseif (preg_match_all('/<entry\b[^>]*>([\s\S]*?)<\/entry>/i', $xml, $am) && !empty($am[1])) {
        $blocks = $am[1];
    }
    if (empty($blocks)) {
        return array();
    }

    $decodeText = static function (string $rawVal): string {
        $v = trim($rawVal);
        if (preg_match('/^<!\[CDATA\[([\s\S]*?)\]\]>$/', $v, $cm)) {
            $v = $cm[1];
        }
        return html_entity_decode(trim($v), ENT_QUOTES | ENT_XML1, 'UTF-8');
    };

    $extractTag = static function (string $blk, array $tagNames) use ($decodeText): string {
        foreach ($tagNames as $tn) {
            if (preg_match('/<' . $tn . '\b[^>]*>([\s\S]*?)<\/' . $tn . '>/i', $blk, $tm)) {
                return $decodeText((string) $tm[1]);
            }
        }
        return '';
    };

    $items = array();
    foreach ($blocks as $blk) {
        $title = trim(strip_tags($extractTag($blk, array('title'))));
        $link  = '';
        if (preg_match_all('/<link\b([^>]*)>(?:([\s\S]*?)<\/link>)?/i', $blk, $lm, PREG_SET_ORDER)) {
            foreach ($lm as $lMatch) {
                $attrStr = (string) ($lMatch[1] ?? '');
                $inner   = $decodeText((string) ($lMatch[2] ?? ''));
                if ($attrStr !== '' && preg_match('/\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrStr, $hm)) {
                    $href = html_entity_decode(trim((string) ($hm[1] !== '' ? $hm[1] : ($hm[2] ?? ''))), ENT_QUOTES | ENT_XML1, 'UTF-8');
                    if ($href !== '') {
                        $link = $href;
                        break;
                    }
                }
                if ($inner !== '' && preg_match('#^https?://#i', $inner)) {
                    $link = $inner;
                    break;
                }
            }
        }
        $link = esc_url_raw(trim($link), array('http', 'https'));
        if ($title === '' && $link === '') {
            continue;
        }
        $pubRaw  = $extractTag($blk, array('pubDate', 'published', 'updated', 'dc:date'));
        $ts      = $pubRaw !== '' ? (strtotime($pubRaw) ?: 0) : 0;
        $encoded = $extractTag($blk, array('content:encoded', 'encoded'));
        $desc    = $extractTag($blk, array('description', 'summary', 'content'));
        $cat     = trim(strip_tags($extractTag($blk, array('category'))));
        $vidId   = preg_replace('/[^a-zA-Z0-9_-]/', '', $extractTag($blk, array('yt:videoId', 'videoId')));

        $thumb = '';
        if (preg_match_all('/<(?:media:thumbnail|media:content|enclosure)\b([^>]*)>/i', $blk, $mm, PREG_SET_ORDER)) {
            foreach ($mm as $mMatch) {
                $attrs = (string) ($mMatch[1] ?? '');
                if (!preg_match('/\burl\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrs, $um)) {
                    continue;
                }
                $candU = html_entity_decode(trim((string) ($um[1] !== '' ? $um[1] : ($um[2] ?? ''))), ENT_QUOTES | ENT_XML1, 'UTF-8');
                $candT = preg_match('/\btype\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrs, $tym) ? strtolower((string) ($tym[1] ?: ($tym[2] ?? ''))) : '';
                $candM = preg_match('/\bmedium\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrs, $mdm) ? strtolower((string) ($mdm[1] ?: ($mdm[2] ?? ''))) : '';
                if ($candU !== '' && !preg_match('#youtube\.com/v/#i', $candU)
                    && ($candM === 'image' || strpos($candT, 'image/') === 0 || ($candT === '' && preg_match('/\.(?:jpe?g|png|webp|gif)(?:\?|$)/i', $candU)) || stripos($mMatch[0], 'thumbnail') !== false)
                ) {
                    $thumb = $candU;
                    break;
                }
            }
        }
        if ($thumb === '') {
            $searchHtml = trim($encoded . ' ' . $desc);
            if ($searchHtml !== '' && preg_match_all('/<img\b[^>]*\bsrc=["\']([^"\']+)["\']/i', $searchHtml, $imMatches)) {
                foreach ($imMatches[1] as $rawSrc) {
                    $s = html_entity_decode(trim((string) $rawSrc), ENT_QUOTES, 'UTF-8');
                    if ($s === '' || preg_match('/^(?:data|javascript):/i', $s) || preg_match('/(?:spacer|pixel|1x1|blank)\.(?:gif|png)$/i', $s)) {
                        continue;
                    }
                    $thumb = $s;
                    break;
                }
            }
        }
        if (($thumb === '' || preg_match('#youtube\.com/v/#i', $thumb)) && $vidId !== '') {
            $thumb = 'https://i.ytimg.com/vi/' . $vidId . '/hqdefault.jpg';
        }
        if ($thumb !== '') {
            if (strpos($thumb, '//') === 0) {
                $thumb = 'https:' . $thumb;
            } elseif (!preg_match('#^https?://#i', $thumb) && $link !== '') {
                $p = wp_parse_url($link);
                if (!empty($p['host'])) {
                    $thumb = ($p['scheme'] ?? 'https') . '://' . $p['host'] . '/' . ltrim($thumb, '/');
                }
            }
            $thumb = (string) preg_replace('#^http://((?:[a-z0-9-]+\.)?(?:mahkamahagung\.go\.id|badilag\.net))#i', 'https://$1', $thumb);
            $thumb = esc_url_raw($thumb, array('http', 'https'));
        }

        $items[] = array(
            'title'      => $title,
            'link'       => $link,
            'date_ts'    => (int) $ts,
            'date_label' => $ts > 0 ? pa_portal_format_id_date((int) $ts) : '',
            'excerpt'    => pa_portal_trim_text(html_entity_decode($desc !== '' ? $desc : $encoded, ENT_QUOTES, 'UTF-8'), 140),
            'category'   => sanitize_text_field($cat),
            'thumb'      => $thumb,
            'video_id'   => $vidId,
            'desc_raw'   => ($desc !== '' ? $desc : $encoded),
        );
    }

    return array_slice($items, 0, max(1, $limit * 2));
}

function pa_portal_parse_rss_xml(string $xml, int $limit = 10): array {
    $xml = trim($xml);
    if ($xml === '') {
        return array();
    }

    $doc = null;
    if (function_exists('simplexml_load_string') && function_exists('libxml_use_internal_errors')) {
        $prevErr = libxml_use_internal_errors(true);
        $doc     = @simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErr);
    }

    if (!$doc instanceof SimpleXMLElement) {
        $fbItems = array();
        foreach (pa_portal_parse_xml_feed_items_raw($xml, $limit) as $fb) {
            if (($fb['title'] ?? '') === '' || ($fb['link'] ?? '') === '' || !preg_match('#^https?://#i', (string) $fb['link'])) {
                continue;
            }
            $fbItems[] = array(
                'title'      => (string) $fb['title'],
                'link'       => (string) $fb['link'],
                'date_ts'    => (int) $fb['date_ts'],
                'date_label' => pa_portal_format_id_date((int) $fb['date_ts']),
                'excerpt'    => (string) $fb['excerpt'],
                'category'   => (string) $fb['category'],
                'thumb'      => (string) $fb['thumb'],
            );
        }
        usort($fbItems, static fn (array $a, array $b): int => $b['date_ts'] <=> $a['date_ts']);
        return array_slice($fbItems, 0, max(1, $limit));
    }

    $extractThumb = static function (SimpleXMLElement $node, string $htmlDesc, string $itemLink): string {
        $cand = '';
        $mediaNs = $node->children('http://search.yahoo.com/mrss/');
        if ($mediaNs) {
            foreach (array('content', 'thumbnail') as $mTag) {
                if (!isset($mediaNs->$mTag)) {
                    continue;
                }
                foreach ($mediaNs->$mTag as $mEl) {
                    $attrs = $mEl->attributes();
                    $mUrl  = trim((string) ($attrs['url'] ?? ''));
                    $mType = strtolower((string) ($attrs['type'] ?? ''));
                    $mMed  = strtolower((string) ($attrs['medium'] ?? ''));
                    if ($mUrl !== '' && ($mMed === 'image' || strpos($mType, 'image/') === 0 || preg_match('/\.(?:jpe?g|png|webp|gif)(?:\?|$)/i', $mUrl))) {
                        $cand = $mUrl;
                        break 2;
                    }
                }
            }
        }
        if ($cand === '' && isset($node->enclosure)) {
            foreach ($node->enclosure as $enc) {
                $attrs = $enc->attributes();
                $eUrl  = trim((string) ($attrs['url'] ?? ''));
                $eType = strtolower((string) ($attrs['type'] ?? ''));
                if ($eUrl !== '' && (strpos($eType, 'image/') === 0 || preg_match('/\.(?:jpe?g|png|webp|gif)(?:\?|$)/i', $eUrl))) {
                    $cand = $eUrl;
                    break;
                }
            }
        }
        if ($cand === '') {
            $searchHtml = $htmlDesc;
            $contentNs  = $node->children('http://purl.org/rss/1.0/modules/content/');
            if ($contentNs && isset($contentNs->encoded)) {
                $searchHtml = (string) $contentNs->encoded . ' ' . $searchHtml;
            }
            if ($searchHtml !== '' && preg_match_all('/<img\b[^>]*\bsrc=["\']([^"\']+)["\']/i', $searchHtml, $imMatches)) {
                foreach ($imMatches[1] as $rawSrc) {
                    $s = html_entity_decode(trim((string) $rawSrc), ENT_QUOTES, 'UTF-8');
                    if ($s === '' || preg_match('/^(?:data|javascript):/i', $s) || preg_match('/(?:spacer|pixel|1x1|blank)\.(?:gif|png)$/i', $s)) {
                        continue;
                    }
                    $cand = $s;
                    break;
                }
            }
        }
        if ($cand === '') {
            return '';
        }
        if (strpos($cand, '//') === 0) {
            $cand = 'https:' . $cand;
        } elseif (!preg_match('#^https?://#i', $cand)) {
            $p = wp_parse_url($itemLink);
            if (!empty($p['host'])) {
                $base = ($p['scheme'] ?? 'https') . '://' . $p['host'];
                $cand = $base . '/' . ltrim($cand, '/');
            }
        }
        $cand = preg_replace('#^http://((?:[a-z0-9-]+\.)?(?:mahkamahagung\.go\.id|badilag\.net))#i', 'https://$1', $cand);
        return esc_url_raw((string) $cand, array('http', 'https'));
    };

    $items = array();
    if (isset($doc->channel->item)) {
        foreach ($doc->channel->item as $node) {
            $title = trim((string) $node->title);
            $link  = esc_url_raw(trim((string) $node->link), array('http', 'https'));
            if ($title === '' || $link === '' || !preg_match('#^https?://#i', $link)) {
                continue;
            }
            $ts      = strtotime((string) $node->pubDate) ?: 0;
            $desc    = (string) ($node->description ?? '');
            $cat     = trim((string) ($node->category ?? ''));
            $items[] = array(
                'title'      => html_entity_decode($title, ENT_QUOTES, 'UTF-8'),
                'link'       => $link,
                'date_ts'    => (int) $ts,
                'date_label' => pa_portal_format_id_date((int) $ts),
                'excerpt'    => pa_portal_trim_text(html_entity_decode($desc, ENT_QUOTES, 'UTF-8'), 140),
                'category'   => sanitize_text_field($cat),
                'thumb'      => $extractThumb($node, $desc, $link),
            );
        }
    } elseif (isset($doc->entry)) {
        foreach ($doc->entry as $entry) {
            $title = trim((string) $entry->title);
            $href  = '';
            foreach ($entry->link as $lnk) {
                $attrs = $lnk->attributes();
                if (!empty($attrs['href'])) {
                    $href = (string) $attrs['href'];
                    break;
                }
            }
            $link = esc_url_raw(trim($href), array('http', 'https'));
            if ($title === '' || $link === '' || !preg_match('#^https?://#i', $link)) {
                continue;
            }
            $ts      = strtotime((string) ($entry->updated ?: $entry->published)) ?: 0;
            $desc    = (string) ($entry->summary ?: $entry->content);
            $items[] = array(
                'title'      => html_entity_decode($title, ENT_QUOTES, 'UTF-8'),
                'link'       => $link,
                'date_ts'    => (int) $ts,
                'date_label' => pa_portal_format_id_date((int) $ts),
                'excerpt'    => pa_portal_trim_text(html_entity_decode($desc, ENT_QUOTES, 'UTF-8'), 140),
                'category'   => '',
                'thumb'      => $extractThumb($entry, $desc, $link),
            );
        }
    }

    usort($items, static fn (array $a, array $b): int => $b['date_ts'] <=> $a['date_ts']);
    return array_slice($items, 0, max(1, $limit));
}

/**
 * Optimalkan thumbnail item feed resmi agar otomatis memakai salinan WebP lokal ringan di cache/pa-img.
 */
function pa_portal_optimize_feed_item_thumbs(array $items, bool $allowFetch = false, int $maxItems = 6): array {
    if (empty($items) || !function_exists('pa_sinova_optimize_remote_official_image_url')) {
        return $items;
    }
    $count = 0;
    foreach ($items as $idx => $it) {
        if (!is_array($it)) {
            continue;
        }
        $thumb = trim((string) ($it['thumb'] ?? ''));
        if ($thumb !== '') {
            if ($allowFetch && $count >= $maxItems) {
                break;
            }
            $items[$idx]['thumb'] = pa_sinova_optimize_remote_official_image_url($thumb, 640, 78, $allowFetch);
            $count++;
        }
    }
    return $items;
}

function pa_portal_refresh_official_feeds(): array {
    $cfg        = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $maUrl      = trim((string) ($cfg['rss_ma_url'] ?? 'https://kepaniteraan.mahkamahagung.go.id/?format=feed&type=rss'));
    $badilagUrl = trim((string) ($cfg['rss_badilag_url'] ?? 'https://badilag.mahkamahagung.go.id/pengumuman-elektronik?format=feed&type=rss'));
    $ptaAllowed = function_exists('pa_sinova_is_pta_announcements_enabled') ? pa_sinova_is_pta_announcements_enabled($cfg) : (trim((string) ($cfg['rss_pta_url'] ?? '')) !== '');
    $ptaUrl     = $ptaAllowed ? trim((string) ($cfg['rss_pta_url'] ?? '')) : '';
    $ptaLabel   = trim((string) ($cfg['rss_pta_label'] ?? 'PTA')) ?: 'PTA';

    $prev = get_option('pa_official_feeds_cache', array());
    if (!is_array($prev)) {
        $prev = array('ma' => array(), 'badilag' => array(), 'pta' => array(), 'updated_at' => 0);
    }

    $allowedSuffixes = array('mahkamahagung.go.id', 'badilag.net', 'go.id');

    $maItems      = is_array($prev['ma'] ?? null) ? $prev['ma'] : array();
    $badilagItems = is_array($prev['badilag'] ?? null) ? $prev['badilag'] : array();
    $ptaItems     = ($ptaUrl !== '' && is_array($prev['pta'] ?? null)) ? $prev['pta'] : array();

    $prevHash = md5(wp_json_encode(array(
        $prev['ma'] ?? array(),
        $prev['badilag'] ?? array(),
        $prev['pta'] ?? array(),
    )) ?: '');
    $anySuccess = false;

    if ($maUrl !== '') {
        $rMa = pa_portal_ssrf_safe_get($maUrl, $allowedSuffixes, 6);
        if ($rMa['ok']) {
            $parsed = pa_portal_parse_rss_xml($rMa['body'], 10);
            if (!empty($parsed)) {
                $maItems    = $parsed;
                $anySuccess = true;
            }
        }
    }

    if ($badilagUrl !== '') {
        $rBad = pa_portal_ssrf_safe_get($badilagUrl, $allowedSuffixes, 6);
        if (!$rBad['ok'] && strpos($badilagUrl, 'pengumuman-elektronik') !== false) {
            $rBad = pa_portal_ssrf_safe_get('https://badilag.mahkamahagung.go.id/seputar-ditjen-badilag?format=feed&type=rss', $allowedSuffixes, 6);
        }
        if ($rBad['ok']) {
            $parsed = pa_portal_parse_rss_xml($rBad['body'], 10);
            if (!empty($parsed)) {
                $badilagItems = $parsed;
                $anySuccess   = true;
            }
        }
    }

    if ($ptaUrl !== '') {
        $rPta = pa_portal_ssrf_safe_get($ptaUrl, $allowedSuffixes, 6);
        if ($rPta['ok']) {
            $parsed = pa_portal_parse_rss_xml($rPta['body'], 10);
            if (!empty($parsed)) {
                $ptaItems   = $parsed;
                $anySuccess = true;
            }
        }
    }

    $maItems      = pa_portal_optimize_feed_item_thumbs($maItems, true, 4);
    $badilagItems = pa_portal_optimize_feed_item_thumbs($badilagItems, true, 4);
    $ptaItems     = pa_portal_optimize_feed_item_thumbs($ptaItems, true, 4);

    $payload = array(
        'ma'         => $maItems,
        'badilag'    => $badilagItems,
        'pta'        => $ptaItems,
        'pta_label'  => $ptaLabel,
        'has_thumbs' => 2,
        'updated_at' => time(),
    );
    update_option('pa_official_feeds_cache', $payload, false);
    set_transient('pa_official_feeds_fresh_v2', 1, 3600);
    if (!$anySuccess) {
        set_transient('pa_official_feeds_err_backoff', 1, 600);
    } else {
        delete_transient('pa_official_feeds_err_backoff');
    }
    $newHash = md5(wp_json_encode(array($maItems, $badilagItems, $ptaItems)) ?: '');
    if ($newHash !== $prevHash && function_exists('pa_home_page_cache_mark_stale')) {
        pa_home_page_cache_mark_stale();
    }
    return $payload;
}
add_action('pa_official_feeds_cron_refresh', 'pa_portal_refresh_official_feeds');

function pa_portal_get_official_feeds(bool $allowSyncIfEmpty = false): array {
    $cfg        = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $ptaAllowed = function_exists('pa_sinova_is_pta_announcements_enabled') ? pa_sinova_is_pta_announcements_enabled($cfg) : (trim((string) ($cfg['rss_pta_url'] ?? '')) !== '');
    $ptaUrl     = $ptaAllowed ? trim((string) ($cfg['rss_pta_url'] ?? '')) : '';
    $ptaLabel   = trim((string) ($cfg['rss_pta_label'] ?? 'PTA')) ?: 'PTA';
    $cache    = get_option('pa_official_feeds_cache', array());
    if (!is_array($cache)) {
        $cache = array();
    }
    $ma      = is_array($cache['ma'] ?? null) ? $cache['ma'] : array();
    $badilag = is_array($cache['badilag'] ?? null) ? $cache['badilag'] : array();
    $pta     = ($ptaUrl !== '' && is_array($cache['pta'] ?? null)) ? $cache['pta'] : array();
    $empty   = (empty($ma) && empty($badilag)) || ($ptaUrl !== '' && empty($pta));
    $staleTh = ((int) ($cache['has_thumbs'] ?? 0)) < 2;
    $hasRemoteUncached = false;
    foreach (array($ma, $badilag, $pta) as $chanList) {
        foreach (array_slice($chanList, 0, 3) as $cItem) {
            if (!is_array($cItem)) {
                continue;
            }
            $tUrl = trim((string) ($cItem['thumb'] ?? ''));
            if ($tUrl !== '' && preg_match('#^https?://#i', $tUrl) && strpos($tUrl, '/cache/pa-img/') === false) {
                $hasRemoteUncached = true;
                break 2;
            }
        }
    }

    if ($allowSyncIfEmpty && !get_transient('pa_official_feeds_err_backoff') && ($empty || ($staleTh && !get_transient('pa_official_feeds_fresh_v2')))) {
        return pa_portal_refresh_official_feeds();
    }

    if (!get_transient('pa_official_feeds_fresh_v2') || $staleTh || ($hasRemoteUncached && !get_transient('pa_official_feeds_img_retry'))) {
        if (!get_transient('pa_official_feeds_err_backoff') && function_exists('wp_next_scheduled') && !wp_next_scheduled('pa_official_feeds_cron_refresh')) {
            if ($hasRemoteUncached) {
                set_transient('pa_official_feeds_img_retry', 1, 900);
            }
            if (function_exists('wp_schedule_single_event')) {
                wp_schedule_single_event(time() + 1, 'pa_official_feeds_cron_refresh');
            }
        }
    }

    return array(
        'ma'         => pa_portal_optimize_feed_item_thumbs($ma, false),
        'badilag'    => pa_portal_optimize_feed_item_thumbs($badilag, false),
        'pta'        => pa_portal_optimize_feed_item_thumbs($pta, false),
        'pta_label'  => $ptaLabel,
        'pta_url'    => $ptaUrl,
        'updated_at' => (int) ($cache['updated_at'] ?? 0),
    );
}

/**
 * Smart Fallback Cover 16:9 bergaya dokumen peradilan resmi bila pengumuman/artikel tidak menyertakan gambar thumbnail.
 */
function pa_portal_render_smart_cover(array $item, string $agencyKey = 'satker', string $agencyLabel = 'Pengumuman Resmi', bool $compact = false): string {
    $keyMap = array(
        'satker'  => 'is-satker',
        'ghaib'   => 'is-satker',
        'ma'      => 'is-ma',
        'badilag' => 'is-badilag',
        'pta'     => 'is-pta',
        'artikel' => 'is-artikel',
    );
    $cls     = $keyMap[$agencyKey] ?? 'is-satker';
    $title   = trim((string) ($item['title'] ?? ''));
    $kind    = trim((string) ($item['category'] ?? ($item['kind'] ?? '')));
    $url     = strtolower((string) ($item['url'] ?? ($item['link'] ?? '')));
    $docTag  = 'DOKUMEN RESMI';
    if (strpos($url, '.pdf') !== false || stripos($title, 'pdf') !== false || stripos($title, 'pengumuman') !== false) {
        $docTag = 'DOKUMEN PDF · RESMI';
    } elseif (stripos($title, 'edaran') !== false || stripos($title, 'se ') !== false) {
        $docTag = 'SURAT EDARAN RESMI';
    } elseif ($agencyKey === 'artikel') {
        $docTag = $kind !== '' ? strtoupper($kind) : 'EDUKASI HUKUM';
    } elseif ($kind !== '' && !in_array(strtolower($kind), array('post', 'emergency', 'ghaib'), true)) {
        $docTag = strtoupper($kind);
    }
    $shortTitle = pa_portal_trim_text($title !== '' ? $title : $agencyLabel, $compact ? 68 : 88);

    ob_start();
    ?>
    <div class="pa-smart-cover <?php echo esc_attr($cls); ?><?php echo $compact ? ' is-compact' : ''; ?>" aria-hidden="true">
        <span class="pa-sc-seal">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v18"/><path d="M5 7h14"/><path d="M3 14l2-7 2 7a2.5 2.5 0 0 1-4 0z"/><path d="M17 14l2-7 2 7a2.5 2.5 0 0 1-4 0z"/><path d="M8 21h8"/></svg>
        </span>
        <div class="pa-sc-body">
            <span class="pa-sc-kicker"><?php echo esc_html($docTag); ?></span>
            <strong class="pa-sc-title"><?php echo esc_html($shortTitle); ?></strong>
            <span class="pa-sc-org"><?php echo esc_html($agencyLabel); ?></span>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
}

add_action('rest_api_init', static function () {
    register_rest_route('pa-portal/v1', '/official-feeds', array(
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'callback'            => static function () {
            $data = pa_portal_get_official_feeds(true);
            return new WP_REST_Response($data, 200);
        },
    ));
});

function pa_portal_extract_post_thumb(WP_Post $post, string $size = 'medium_large'): string {
    $res = '';
    if (function_exists('get_the_post_thumbnail_url')) {
        $featured = get_the_post_thumbnail_url($post->ID, $size);
        if (is_string($featured) && $featured !== '') {
            $res = esc_url_raw($featured, array('http', 'https'));
        }
    }
    $fromContent = false;
    if ($res === '' && preg_match('/<img\b[^>]*\bsrc=["\']([^"\']+)["\']/i', (string) $post->post_content, $m)) {
        $src = html_entity_decode(trim((string) $m[1]), ENT_QUOTES, 'UTF-8');
        if (strpos($src, '//') === 0) {
            $src = 'https:' . $src;
        } elseif (strpos($src, '/') === 0) {
            $src = home_url($src);
        } elseif ($src !== '' && !preg_match('#^(?:https?:|data:|javascript:|mailto:|tel:|about:|blob:)#i', $src)) {
            $rel = ltrim((string) preg_replace('#^(?:\./)+#', '', $src), '/');
            if ($rel !== '') {
                $src = home_url('/' . $rel);
            }
        }
        $clean = esc_url_raw($src, array('http', 'https'));
        if ($clean !== '' && !preg_match('/^(?:javascript|data):/i', $clean)) {
            $res         = $clean;
            $fromContent = true;
        }
    }
    if ($fromContent && $res !== '' && function_exists('wp_upload_dir')) {
        $cleanPath = (string) strtok($res, '?');
        if (preg_match('/-(\d+)x(\d+)\.(jpe?g|png|webp)$/i', $cleanPath, $dimM) && (int) $dimM[1] < 500) {
            $up      = wp_upload_dir();
            $baseUrl = rtrim((string) ($up['baseurl'] ?? ''), '/');
            $baseDir = rtrim((string) ($up['basedir'] ?? ''), '/\\');
            if ($baseUrl !== '' && $baseDir !== '') {
                $normRes  = preg_replace('#^https?://#i', '//', $cleanPath);
                $normBase = preg_replace('#^https?://#i', '//', $baseUrl);
                if (is_string($normRes) && is_string($normBase) && stripos($normRes, $normBase . '/') === 0) {
                    $relPath  = ltrim(substr($normRes, strlen($normBase)), '/');
                    $origRel  = (string) preg_replace('/-\d+x\d+(\.(?:jpe?g|png|webp))$/i', '$1', $relPath);
                    $sclRel   = (string) preg_replace('/(\.(?:jpe?g|png|webp))$/i', '-scaled$1', $origRel);
                    $baseReal = realpath($baseDir);
                    if ($baseReal !== false) {
                        foreach (array($sclRel, $origRel) as $candRel) {
                            if ($candRel === '' || $candRel === $relPath) {
                                continue;
                            }
                            $candReal = realpath($baseDir . DIRECTORY_SEPARATOR . $candRel);
                            if ($candReal !== false && strpos($candReal, $baseReal . DIRECTORY_SEPARATOR) === 0 && is_file($candReal) && is_readable($candReal)) {
                                $res = $baseUrl . '/' . ltrim($candRel, '/');
                                break;
                            }
                        }
                    }
                }
            }
        }
    }
    if ($res !== '' && function_exists('pa_sinova_optimize_local_image_url')) {
        return pa_sinova_optimize_local_image_url($res, 640, 78);
    }
    return $res;
}

/**
 * Bangun payload modal terpadu untuk entri Panggilan Ghaib / Relaas & PBT.
 */
function pa_portal_build_ghaib_modal_payload(array $gr, array $meta = array()): array {
    $svcLbl     = function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label() : 'Panggilan Ghaib';
    $archiveUrl = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('panggilan-ghaib') : home_url('/panggilan-ghaib/');
    $nomor      = trim((string) ($gr['title'] ?? ''));
    $jRel       = trim((string) ($meta['jenis_relaas'] ?? ''));
    $isPbt      = ($jRel !== '' && (stripos($jRel, 'pemberitahuan') !== false || stripos($jRel, 'pbt') !== false));
    if ($jRel === '') {
        $jRel = $isPbt ? 'Relaas Pemberitahuan Putusan Ghoib' : 'Relaas Panggilan Ghoib';
    }
    $jPerkara = trim((string) ($meta['jenis_perkara'] ?? ''));
    if ($jPerkara === '') {
        $catRaw   = trim((string) ($gr['category'] ?? ''));
        $jPerkara = (stripos($nomor . ' ' . $catRaw, 'Pdt.P') !== false || stripos($catRaw, 'permohonan') !== false)
            ? 'Permohonan'
            : ($catRaw !== '' ? $catRaw : 'Gugatan');
    }
    $sub         = trim((string) ($gr['subtitle'] ?? ''));
    $pihak       = trim((string) ($meta['pihak'] ?? ''));
    $statusPihak = trim((string) ($meta['status_pihak'] ?? ''));
    if ($statusPihak === '') {
        $statusPihak = $sub !== '' ? $sub : ($pihak !== '' ? $pihak : '-');
    }
    $statHukum  = trim((string) ($meta['status_hukum'] ?? ''));
    $uRelaas    = trim((string) ($meta['upload_relaas'] ?? ''));
    $evDateRaw  = trim((string) ($meta['tanggal_relaas'] ?? ($gr['event_date'] ?? '')));
    $evTs       = $evDateRaw !== '' ? strtotime($evDateRaw) : false;
    $dateDisp   = $evTs ? pa_portal_format_id_date($evTs) : ($evDateRaw !== '' ? $evDateRaw : '-');
    $rawDoc     = trim((string) ($meta['doc_url'] ?? ''));
    $docUrl     = $rawDoc !== '' ? esc_url_raw($rawDoc, array('http', 'https')) : '';

    if (function_exists('pa_sinova_resolve_doc_preview_info')) {
        $prevInfo = pa_sinova_resolve_doc_preview_info($docUrl, false);
    } else {
        $prevUrlFallback = '';
        $kindFallback    = $docUrl !== '' ? 'external' : 'none';
        $srcFallback     = $docUrl !== '' ? 'Tautan Resmi' : '';
        if ($docUrl !== '' && preg_match('#drive\.google\.com/(?:drive/(?:u/\d+/)?)?folders/#i', $docUrl)) {
            $kindFallback = 'folder';
            $srcFallback  = 'Folder Google Drive';
        } elseif ($docUrl !== '' && preg_match('#drive\.google\.com/(?:file/(?:u/\d+/)?d/|(?:u/\d+/)?open\?id=|(?:u/\d+/)?uc\?(?:[^\#]*&)?id=)([A-Za-z0-9_-]{5,})#i', $docUrl, $dm)) {
            $kindFallback    = 'gdrive';
            $prevUrlFallback = 'https://drive.google.com/file/d/' . $dm[1] . '/preview';
            $srcFallback     = 'Google Drive';
        } elseif ($docUrl !== '' && preg_match('/\.(?:jpe?g|png|webp|gif)(?:$|\?|\#)/i', $docUrl)) {
            $kindFallback    = 'image';
            $prevUrlFallback = $docUrl;
            $srcFallback     = 'Gambar Relaas';
        } elseif ($docUrl !== '' && preg_match('/\.pdf(?:$|\?|\#)/i', $docUrl)) {
            $kindFallback    = 'pdf';
            $prevUrlFallback = $docUrl;
            $srcFallback     = 'Dokumen PDF';
        }
        $prevInfo = array(
            'kind'         => $kindFallback,
            'preview_url'  => $prevUrlFallback,
            'open_url'     => $docUrl,
            'source_label' => $srcFallback,
        );
    }

    $pfx   = $isPbt ? 'PBT Putusan Ghaib' : $svcLbl;
    $title = trim($pfx . ' ' . $nomor);

    return array(
        'title'         => $title !== '' ? $title : $svcLbl,
        'nomor'         => $nomor !== '' ? $nomor : '-',
        'jenis_relaas'  => $jRel,
        'is_pbt'        => $isPbt,
        'jenis_perkara' => $jPerkara,
        'status_pihak'  => $statusPihak,
        'pihak'         => $pihak,
        'status_hukum'  => $statHukum,
        'upload_relaas' => $uRelaas,
        'tanggal'       => $dateDisp,
        'ket'           => $sub,
        'doc_url'       => $docUrl,
        'preview_url'   => (string) ($prevInfo['preview_url'] ?? ''),
        'open_url'      => (string) (($prevInfo['open_url'] ?? '') !== '' ? $prevInfo['open_url'] : $docUrl),
        'preview_kind'  => (string) ($prevInfo['kind'] ?? 'none'),
        'source_label'  => (string) ($prevInfo['source_label'] ?? ''),
        'archive_url'   => $archiveUrl,
        'post_url'      => '',
    );
}

/**
 * Bangun payload modal terpadu untuk pos WordPress kategori panggilan-ghaib / ghaib.
 */
function pa_portal_build_ghaib_post_modal_payload(WP_Post $gp): array {
    $svcLbl     = function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label() : 'Panggilan Ghaib';
    $archiveUrl = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('panggilan-ghaib') : home_url('/panggilan-ghaib/');
    $postUrl    = function_exists('get_permalink') ? (string) get_permalink($gp) : $archiveUrl;
    $title      = trim((string) get_the_title($gp)) ?: $svcLbl;
    $ts         = strtotime((string) ($gp->post_date ?? ''));
    $dtLbl      = $ts ? pa_portal_format_id_date($ts) : 'Ghaib';
    $excerpt    = wp_trim_words(wp_strip_all_tags((string) (($gp->post_excerpt ?? '') ?: ($gp->post_content ?? ''))), 24, '...');
    $rawDoc     = '';
    $body       = (string) ($gp->post_content ?? '');
    if ($body !== '' && preg_match('#https?://(?:drive\.google\.com|docs\.google\.com|drive\.usercontent\.google\.com)/[^\s"\'<>)\]]+#i', $body, $dm)) {
        $rawDoc = html_entity_decode((string) $dm[0], ENT_QUOTES, 'UTF-8');
    } elseif ($body !== '' && preg_match('#https?://[^\s"\'<>)\]]+\.(?:pdf|jpe?g|png|webp)(?:\?[^\s"\'<>)\]]*)?#i', $body, $pm)) {
        $rawDoc = html_entity_decode((string) $pm[0], ENT_QUOTES, 'UTF-8');
    } elseif ($body !== '' && preg_match('#(?:href|src)\s*=\s*["\'](/(?!/)\S+?\.(?:pdf|jpe?g|png|webp)(?:\?[^"\'\s<>]*)?)["\']#i', $body, $rm)) {
        $relPath = html_entity_decode((string) $rm[1], ENT_QUOTES, 'UTF-8');
        $rawDoc  = function_exists('home_url') ? (string) home_url($relPath) : $relPath;
    } elseif (function_exists('get_the_post_thumbnail_url')) {
        $featUrl = trim((string) get_the_post_thumbnail_url($gp, 'full'));
        if ($featUrl !== '') {
            $rawDoc = $featUrl;
        }
    }
    if ($rawDoc === '' && function_exists('pa_portal_extract_post_thumb')) {
        $thumbFallback = trim((string) pa_portal_extract_post_thumb($gp, 'full'));
        if ($thumbFallback !== '') {
            $rawDoc = $thumbFallback;
        }
    }
    $docUrl   = $rawDoc !== '' ? esc_url_raw($rawDoc, array('http', 'https')) : '';
    $prevInfo = function_exists('pa_sinova_resolve_doc_preview_info')
        ? pa_sinova_resolve_doc_preview_info($docUrl, false)
        : array('kind' => ($docUrl !== '' ? 'external' : 'none'), 'preview_url' => '', 'open_url' => $docUrl, 'source_label' => '');

    return array(
        'title'         => $title,
        'nomor'         => $title,
        'jenis_relaas'  => $svcLbl,
        'is_pbt'        => (stripos($title, 'pbt') !== false || stripos($title, 'pemberitahuan') !== false),
        'jenis_perkara' => '',
        'status_pihak'  => '',
        'pihak'         => '',
        'status_hukum'  => '',
        'upload_relaas' => '',
        'tanggal'       => $dtLbl,
        'ket'           => $excerpt,
        'doc_url'       => $docUrl,
        'preview_url'   => (string) ($prevInfo['preview_url'] ?? ''),
        'open_url'      => (string) (($prevInfo['open_url'] ?? '') !== '' ? $prevInfo['open_url'] : ($docUrl !== '' ? $docUrl : $postUrl)),
        'preview_kind'  => (string) ($prevInfo['kind'] ?? 'none'),
        'source_label'  => (string) ($prevInfo['source_label'] ?? ''),
        'archive_url'   => $archiveUrl,
        'post_url'      => $postUrl,
    );
}

/**
 * Ambil daftar khusus Panggilan Ghaib dari data terstruktur maupun pos kategori panggilan-ghaib.
 */
function pa_portal_get_ghaib_announcements(int $limit = 5): array {
    if (function_exists('pa_sinova_is_ghaib_enabled') && !pa_sinova_is_ghaib_enabled()) {
        return array();
    }
    $limit     = max(1, min(15, $limit));
    $ghaibList = array();
    $ghaibUrl  = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('panggilan-ghaib') : home_url('/panggilan-ghaib/');

    if (function_exists('pa_portal_get_records')) {
        $ghaibRecs = pa_portal_get_records('ghaib', $limit);
        foreach ($ghaibRecs as $gr) {
            $meta = json_decode((string) ($gr['meta_json'] ?? ''), true);
            if (!is_array($meta)) {
                $meta = array();
            }
            $svcLbl  = function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label() : 'Panggilan Ghaib';
            $jRel    = trim((string) ($meta['jenis_relaas'] ?? ''));
            $pfx     = stripos($jRel, 'pemberitahuan') !== false ? 'PBT Putusan Ghaib' : $svcLbl;
            $pihak   = trim((string) ($meta['pihak'] ?? ''));
            $tsEv    = !empty($gr['event_date']) ? strtotime((string) $gr['event_date']) : 0;
            $dtLbl   = $tsEv ? pa_portal_format_id_date($tsEv) : 'Ghaib';
            $payload = pa_portal_build_ghaib_modal_payload((array) $gr, $meta);
            $ghaibList[] = array(
                'title'         => $pfx . ' ' . (string) ($gr['title'] ?? '') . ($pihak !== '' ? ' — ' . $pihak : ''),
                'link'          => $ghaibUrl,
                'url'           => $ghaibUrl,
                'doc_url'       => (string) ($payload['doc_url'] ?? ''),
                'date_label'    => $dtLbl,
                'date'          => $dtLbl,
                'thumb'         => '',
                'excerpt'       => trim((string) ($gr['subtitle'] ?? '')),
                'kind'          => 'ghaib',
                'category'      => $jRel !== '' ? $jRel : $svcLbl,
                'ghaib_payload' => $payload,
            );
        }
    }

    if (count($ghaibList) < $limit && function_exists('get_posts')) {
        $gPosts = get_posts(array(
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'category_name'  => 'panggilan-ghaib,ghaib',
            'posts_per_page' => $limit - count($ghaibList),
            'orderby'        => 'date',
            'order'          => 'DESC',
        ));
        foreach ((array) $gPosts as $gp) {
            if (!$gp instanceof WP_Post) {
                continue;
            }
            $ts      = strtotime((string) ($gp->post_date ?? ''));
            $dtLbl   = $ts ? pa_portal_format_id_date($ts) : 'Ghaib';
            $svcLbl  = function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label() : 'Panggilan Ghaib';
            $payload = pa_portal_build_ghaib_post_modal_payload($gp);
            $ghaibList[] = array(
                'title'         => (string) get_the_title($gp),
                'link'          => (string) get_permalink($gp),
                'url'           => (string) get_permalink($gp),
                'doc_url'       => (string) ($payload['doc_url'] ?? ''),
                'date_label'    => $dtLbl,
                'date'          => $dtLbl,
                'thumb'         => pa_portal_extract_post_thumb($gp, 'medium_large'),
                'excerpt'       => wp_trim_words(wp_strip_all_tags((string) (($gp->post_excerpt ?? '') ?: ($gp->post_content ?? ''))), 16, '...'),
                'kind'          => 'ghaib',
                'category'      => $svcLbl,
                'ghaib_payload' => $payload,
            );
        }
    }

    return array_slice($ghaibList, 0, $limit);
}

function pa_portal_get_satker_announcements(int $limit = 5): array {
    $limit      = max(1, min(12, $limit));
    $satkerList = array();

    if (function_exists('get_posts')) {
        $annPosts = get_posts(array(
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'category_name'  => 'pengumuman,pengumuman-satker',
            'posts_per_page' => $limit,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ));
        foreach ((array) $annPosts as $ap) {
            if (!$ap instanceof WP_Post) {
                continue;
            }
            $ts    = strtotime((string) ($ap->post_date ?? ''));
            $dtLbl = $ts ? pa_portal_format_id_date($ts) : '';
            $satkerList[] = array(
                'title'      => (string) get_the_title($ap),
                'link'       => (string) get_permalink($ap),
                'url'        => (string) get_permalink($ap),
                'date_label' => $dtLbl,
                'date'       => $dtLbl,
                'thumb'      => pa_portal_extract_post_thumb($ap, 'medium_large'),
                'excerpt'    => wp_trim_words(wp_strip_all_tags((string) (($ap->post_excerpt ?? '') ?: ($ap->post_content ?? ''))), 16, '...'),
                'kind'       => 'post',
            );
        }
    }

    if (count($satkerList) < $limit && function_exists('pa_sinova_get_settings')) {
        $cfgS   = pa_sinova_get_settings();
        $emgTxt = trim((string) ($cfgS['emergency_notice'] ?? ''));
        if ($emgTxt !== '') {
            $emgHref = trim((string) ($cfgS['emergency_notice_url'] ?? ''));
            if ($emgHref === '') {
                $emgHref = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('informasi-serta-merta') : home_url('/informasi-serta-merta/');
            }
            array_unshift($satkerList, array(
                'title'      => $emgTxt,
                'link'       => $emgHref,
                'url'        => $emgHref,
                'date_label' => 'Serta-Merta',
                'date'       => 'Serta-Merta',
                'thumb'      => '',
                'kind'       => 'emergency',
            ));
        }
    }

    $ghaibOn = !function_exists('pa_sinova_is_ghaib_enabled') || pa_sinova_is_ghaib_enabled();
    if ($ghaibOn && count($satkerList) < $limit && function_exists('pa_portal_get_records')) {
        $ghaibUrl  = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('panggilan-ghaib') : home_url('/panggilan-ghaib/');
        $ghaibRecs = pa_portal_get_records('ghaib', $limit);
        foreach ($ghaibRecs as $gr) {
            if (count($satkerList) >= $limit) {
                break;
            }
            $meta = json_decode((string) ($gr['meta_json'] ?? ''), true);
            if (!is_array($meta)) {
                $meta = array();
            }
            $svcLbl = function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label() : 'Panggilan Ghaib';
            $jRel   = trim((string) ($meta['jenis_relaas'] ?? ''));
            $pfx    = stripos($jRel, 'pemberitahuan') !== false ? 'PBT Putusan Ghaib' : $svcLbl;
            $pihak  = trim((string) ($meta['pihak'] ?? ''));
            $tsEv    = !empty($gr['event_date']) ? strtotime((string) $gr['event_date']) : 0;
            $dtLbl   = $tsEv ? pa_portal_format_id_date($tsEv) : 'Ghaib';
            $payload = pa_portal_build_ghaib_modal_payload((array) $gr, $meta);
            $satkerList[] = array(
                'title'         => $pfx . ' ' . (string) ($gr['title'] ?? '') . ($pihak !== '' ? ' — ' . $pihak : ''),
                'link'          => $ghaibUrl,
                'url'           => $ghaibUrl,
                'doc_url'       => (string) ($payload['doc_url'] ?? ''),
                'date_label'    => $dtLbl,
                'date'          => $dtLbl,
                'thumb'         => '',
                'excerpt'       => trim((string) ($gr['subtitle'] ?? '')),
                'kind'          => 'ghaib',
                'ghaib_payload' => $payload,
            );
        }
    }

    return array_slice($satkerList, 0, $limit);
}

add_shortcode('pa_official_announcements', static function ($atts) {
    $cfgAtts  = shortcode_atts(array('limit' => 4, 'title' => '', 'subtitle' => ''), $atts, 'pa_official_announcements');
    $limit    = max(1, min(10, (int) $cfgAtts['limit']));
    $rawTitle = trim((string) $cfgAtts['title']);
    $secTitle = ($rawTitle !== '' && $rawTitle !== 'Pengumuman & Panggilan Ghaib')
        ? $rawTitle
        : 'PENGUMUMAN SATKER, MA RI & DITJEN BADILAG';
    $secSub   = trim((string) $cfgAtts['subtitle']) ?: 'Pengumuman Resmi Satuan Kerja serta Sindikasi Langsung Mahkamah Agung RI dan Ditjen Badilag';
    $feeds    = pa_portal_get_official_feeds(false);
    $maList   = array_slice((array) ($feeds['ma'] ?? array()), 0, $limit);
    $bdList   = array_slice((array) ($feeds['badilag'] ?? array()), 0, $limit);
    $ptaUrl   = trim((string) ($feeds['pta_url'] ?? ''));
    $ptaLabel = trim((string) ($feeds['pta_label'] ?? 'PTA')) ?: 'PTA';
    $ptaList  = $ptaUrl !== '' ? array_slice((array) ($feeds['pta'] ?? array()), 0, $limit) : array();
    $needsHydrate = (empty($maList) && empty($bdList)) || ($ptaUrl !== '' && empty($ptaList));

    $satkerList    = pa_portal_get_satker_announcements($limit);
    $satkerPostCnt = 0;
    foreach ($satkerList as $slItem) {
        if (($slItem['kind'] ?? '') === 'post') {
            $satkerPostCnt++;
        }
    }

    $ghaibOn       = !function_exists('pa_sinova_is_ghaib_enabled') || pa_sinova_is_ghaib_enabled();
    $ghaibLbl      = function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label() : 'Panggilan Ghaib';
    $satkerMoreUrl = function_exists('pa_sinova_resolve_page_url')
        ? pa_sinova_resolve_page_url($ghaibOn ? 'panggilan-ghaib' : 'pengumuman-resmi')
        : home_url($ghaibOn ? '/panggilan-ghaib/' : '/pengumuman-resmi/');
    $satkerFallbackLbl = $ghaibOn ? $ghaibLbl : 'Pengumuman Satker';
    if ($satkerPostCnt > 0 && function_exists('get_category_by_slug') && function_exists('get_category_link')) {
        $pCat = get_category_by_slug('pengumuman');
        if ($pCat && !is_wp_error($pCat)) {
            $satkerMoreUrl = (string) get_category_link((int) $pCat->term_id);
        }
    }

    $renderItems = static function (array $list, string $fallbackLabel, string $fallbackUrl, bool $isExternal = true, string $phIcon = '📣'): string {
        if (empty($list)) {
            $attr = $isExternal ? ' target="_blank" rel="noopener noreferrer"' : '';
            $arr  = $isExternal ? '&#8599;' : '&#8594;';
            return '<li class="pa-feed-empty">Belum ada pengumuman terbaru. <a href="' . esc_url($fallbackUrl) . '"' . $attr . '>' . esc_html($fallbackLabel) . ' ' . $arr . '</a></li>';
        }
        $html = '';
        $attr = $isExternal ? ' target="_blank" rel="noopener noreferrer"' : '';
        $arr  = $isExternal ? '&#8599;' : '&#8594;';
        foreach ($list as $it) {
            $dtRaw   = trim((string) ($it['date_label'] ?? ($it['date'] ?? '')));
            $dtShort = $dtRaw !== '' ? trim((string) preg_replace('/\s+\d{4}$/', '', $dtRaw)) : '';
            $dt      = $dtShort !== '' ? '<span class="pa-feed-date">' . esc_html($dtShort) . '</span>' : '';
            $title   = (string) ($it['title'] ?? '');
            $thumb   = trim((string) ($it['thumb'] ?? ''));
            $gPay    = (!empty($it['ghaib_payload']) && is_array($it['ghaib_payload'])) ? $it['ghaib_payload'] : null;
            $trigAtr = $gPay !== null
                ? (' data-pa-relaas-trigger="1" data-pa-relaas="' . esc_attr((string) wp_json_encode($gPay, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . '" aria-haspopup="dialog"')
                : '';
            $thumbHtml = $thumb !== ''
                ? '<span class="pa-feed-thumb has-img"><img src="' . esc_url($thumb) . '" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer"><span class="pa-feed-thumb-fb" aria-hidden="true">' . $phIcon . '</span></span>'
                : '<span class="pa-feed-thumb pa-feed-thumb-ph" aria-hidden="true">' . $phIcon . '</span>';
            $html .= '<li class="pa-feed-item">'
                . '<a href="' . esc_url((string) $it['link']) . '"' . $attr . $trigAtr . ' title="' . esc_attr($title) . '">'
                . $thumbHtml
                . '<span class="pa-feed-content">'
                . $dt
                . '<span class="pa-feed-title">' . esc_html($title) . '</span>'
                . '</span>'
                . '<span class="pa-feed-ext" aria-hidden="true">' . ($gPay !== null ? '&#128065;' : $arr) . '</span>'
                . '</a>'
                . '</li>';
        }
        return $html;
    };

    $renderSpotlight = static function (array $list, bool $isExternal, string $phTitle, string $phIcon, string $agencyKey = 'satker') {
        if (empty($list)) {
            return '';
        }
        $spot      = $list[0];
        $attr      = $isExternal ? ' target="_blank" rel="noopener noreferrer"' : '';
        $spotTitle = (string) ($spot['title'] ?? '');
        $spotUrl   = (string) ($spot['url'] ?? ($spot['link'] ?? '#'));
        $spotDate  = trim((string) ($spot['date'] ?? ($spot['date_label'] ?? '')));
        $spotThumb = trim((string) ($spot['thumb'] ?? ''));
        $spotEx    = trim((string) ($spot['excerpt'] ?? ''));
        $spotPay   = (!empty($spot['ghaib_payload']) && is_array($spot['ghaib_payload'])) ? $spot['ghaib_payload'] : null;
        $spotTrig  = $spotPay !== null
            ? (' data-pa-relaas-trigger="1" data-pa-relaas="' . esc_attr((string) wp_json_encode($spotPay, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . '" aria-haspopup="dialog"')
            : '';
        ob_start();
        ?>
        <article class="pa-ann-spotlight">
            <a href="<?php echo esc_url($spotUrl); ?>"<?php echo $attr . $spotTrig; ?> title="<?php echo esc_attr($spotTitle); ?>">
                <div class="pa-ann-spot-media<?php echo $spotThumb === '' ? ' is-placeholder' : ''; ?>">
                    <?php if ($spotThumb !== '') : ?>
                        <div class="pa-ann-spot-fb" aria-hidden="true"><?php echo pa_portal_render_smart_cover($spot, $agencyKey, $phTitle, false); ?></div>
                        <img class="pa-ann-spot-img" src="<?php echo esc_url($spotThumb); ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                    <?php else : ?>
                        <?php echo pa_portal_render_smart_cover($spot, $agencyKey, $phTitle, false); ?>
                    <?php endif; ?>
                    <span class="pa-ann-spot-badge">TERBARU<?php echo $spotDate !== '' ? ' · ' . esc_html($spotDate) : ''; ?></span>
                </div>
                <div class="pa-ann-spot-body">
                    <strong class="pa-ann-spot-title"><?php echo esc_html($spotTitle); ?></strong>
                    <?php if ($spotEx !== '') : ?>
                        <p class="pa-ann-spot-ex"><?php echo esc_html($spotEx); ?></p>
                    <?php endif; ?>
                    <?php if ($spotPay !== null) : ?>
                        <span class="pa-ann-relaas-cta">👁 Pratinjau Relaas</span>
                    <?php endif; ?>
                </div>
            </a>
        </article>
        <?php
        return (string) ob_get_clean();
    };

    ob_start();
    ?>
    <section class="pa-section-block pa-feeds-section" aria-label="<?php echo esc_attr($secTitle); ?>" data-pa-feeds-hydrate="<?php echo $needsHydrate ? '1' : '0'; ?>" data-pa-feeds-limit="<?php echo esc_attr((string) $limit); ?>">
        <h2 class="pa-starter-heading"><?php echo esc_html(strtoupper($secTitle)); ?> <span class="pa-hint-i" aria-hidden="true">i</span></h2>
        <p class="pa-starter-sub"><?php echo esc_html($secSub); ?></p>
        <div class="pa-feeds-grid">
            <article class="pa-feed-card is-satker">
                <header class="pa-feed-card-head">
                    <div class="pa-feed-head-left">
                        <span class="pa-feed-dot" aria-hidden="true"></span>
                        <h3>Pengumuman Satker</h3>
                        <span class="pa-feed-pill">SATKER</span>
                    </div>
                    <a class="pa-feed-more" href="<?php echo esc_url($satkerMoreUrl); ?>">Semua &#8594;</a>
                </header>
                <?php echo $renderSpotlight($satkerList, false, 'Pengumuman Resmi Satker', '📣', 'satker'); ?>
                <ul class="pa-feed-list" id="pa-feed-list-satker">
                    <?php echo count($satkerList) > 1 ? $renderItems(array_slice($satkerList, 1), $satkerFallbackLbl, $satkerMoreUrl, false, '📣') : (empty($satkerList) ? $renderItems(array(), $satkerFallbackLbl, $satkerMoreUrl, false, '📣') : ''); ?>
                </ul>
            </article>

            <article class="pa-feed-card is-ma">
                <header class="pa-feed-card-head">
                    <div class="pa-feed-head-left">
                        <span class="pa-feed-dot" aria-hidden="true"></span>
                        <h3>Mahkamah Agung RI</h3>
                        <span class="pa-feed-pill">RSS</span>
                    </div>
                    <a class="pa-feed-more" href="https://www.mahkamahagung.go.id/id/pengumuman" target="_blank" rel="noopener noreferrer">Portal MA &#8599;</a>
                </header>
                <div id="pa-feed-spot-ma"><?php echo $renderSpotlight($maList, true, 'Mahkamah Agung RI', '⚖', 'ma'); ?></div>
                <ul class="pa-feed-list" id="pa-feed-list-ma">
                    <?php echo count($maList) > 1 ? $renderItems(array_slice($maList, 1), 'Portal MA RI', 'https://www.mahkamahagung.go.id/id/pengumuman', true, '⚖') : (empty($maList) ? $renderItems(array(), 'Portal MA RI', 'https://www.mahkamahagung.go.id/id/pengumuman', true, '⚖') : ''); ?>
                </ul>
            </article>

            <article class="pa-feed-card is-badilag">
                <header class="pa-feed-card-head">
                    <div class="pa-feed-head-left">
                        <span class="pa-feed-dot" aria-hidden="true"></span>
                        <h3>Ditjen Badilag MA RI</h3>
                        <span class="pa-feed-pill">RSS</span>
                    </div>
                    <a class="pa-feed-more" href="https://badilag.mahkamahagung.go.id/pengumuman-elektronik" target="_blank" rel="noopener noreferrer">Badilag &#8599;</a>
                </header>
                <div id="pa-feed-spot-badilag"><?php echo $renderSpotlight($bdList, true, 'Ditjen Badilag MA RI', '🏛', 'badilag'); ?></div>
                <ul class="pa-feed-list" id="pa-feed-list-badilag">
                    <?php echo count($bdList) > 1 ? $renderItems(array_slice($bdList, 1), 'Pengumuman Badilag', 'https://badilag.mahkamahagung.go.id/pengumuman-elektronik', true, '🏛') : (empty($bdList) ? $renderItems(array(), 'Pengumuman Badilag', 'https://badilag.mahkamahagung.go.id/pengumuman-elektronik', true, '🏛') : ''); ?>
                </ul>
            </article>
            <?php if ($ptaUrl !== '') :
                $ptaPortal = (string) (preg_replace('#/\?format=feed.*$#i', '', $ptaUrl) ?: $ptaUrl);
            ?>
            <article class="pa-feed-card is-pta">
                <header class="pa-feed-card-head">
                    <div class="pa-feed-head-left">
                        <span class="pa-feed-dot" aria-hidden="true"></span>
                        <h3><?php echo esc_html($ptaLabel); ?></h3>
                        <span class="pa-feed-pill">PTA</span>
                    </div>
                    <a class="pa-feed-more" href="<?php echo esc_url($ptaPortal); ?>" target="_blank" rel="noopener noreferrer">Portal PTA &#8599;</a>
                </header>
                <div id="pa-feed-spot-pta"><?php echo $renderSpotlight($ptaList, true, $ptaLabel, '⚖', 'pta'); ?></div>
                <ul class="pa-feed-list" id="pa-feed-list-pta">
                    <?php echo count($ptaList) > 1 ? $renderItems(array_slice($ptaList, 1), $ptaLabel, $ptaPortal, true, '⚖') : (empty($ptaList) ? $renderItems(array(), $ptaLabel, $ptaPortal, true, '⚖') : ''); ?>
                </ul>
            </article>
            <?php endif; ?>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
});

// ============================================================================
// 1B. DIREKTORI PUTUSAN SATKER (RSS FEED PUTUSAN3.MAHKAMAHAGUNG.GO.ID)
// ============================================================================

function pa_portal_dirput_resolve_urls(string $rawDirUrl = '', string $rawRssUrl = ''): array {
    $cfg = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $dir = trim($rawDirUrl !== '' ? $rawDirUrl : (string) ($cfg['direktori_url'] ?? ''));
    $rss = trim($rawRssUrl !== '' ? $rawRssUrl : (string) ($cfg['dirput_rss_url'] ?? ''));

    $slug = '';
    foreach (array($dir, $rss) as $candidate) {
        if ($candidate === '') {
            continue;
        }
        if (preg_match('#/(?:pengadilan/profil/pengadilan|direktori/index/pengadilan|rss/pengadilan|rss/index/pengadilan)/([a-z0-9-]+?)(?:\.html|/|(?:\?|$))#i', $candidate, $m)) {
            $slug = strtolower(preg_replace('/[^a-z0-9-]/', '', $m[1]));
            break;
        }
        if (preg_match('/^((?:pa|pta|ms|pn|pt|ptun|dilmil)-[a-z0-9-]+)$/i', $candidate, $m)) {
            $slug = strtolower($m[1]);
            break;
        }
    }

    if ($slug !== '') {
        $profileUrl   = 'https://putusan3.mahkamahagung.go.id/pengadilan/profil/pengadilan/' . $slug . '.html';
        $directoryUrl = 'https://putusan3.mahkamahagung.go.id/direktori/index/pengadilan/' . $slug . '.html';
        $pilihanRssUrl = 'https://putusan3.mahkamahagung.go.id/rss/pengadilan/' . $slug . '/pilihan.html';
        $autoRssUrl   = 'https://putusan3.mahkamahagung.go.id/rss/pengadilan/' . $slug . '.html';
        $courtLabel   = strtoupper(str_replace('-', ' ', $slug));
    } else {
        $profileUrl   = ($dir !== '' && preg_match('#^https?://#i', $dir)) ? esc_url_raw($dir, array('http', 'https')) : 'https://putusan3.mahkamahagung.go.id/';
        $directoryUrl = $profileUrl;
        $pilihanRssUrl = '';
        $autoRssUrl   = '';
        $courtLabel   = '';
    }

    $finalRss  = ($rss !== '' && preg_match('#^https?://#i', $rss)) ? esc_url_raw($rss, array('http', 'https')) : ($pilihanRssUrl !== '' ? $pilihanRssUrl : $autoRssUrl);
    $courtHash = strtolower(trim((string) ($cfg['dirput_court_hash'] ?? '')));
    if (!preg_match('/^[a-f0-9]{32}$/', $courtHash)) {
        $courtHash = '';
        if (preg_match('/[?&]court=([a-f0-9]{32})/i', $dir, $cm)) {
            $courtHash = strtolower($cm[1]);
        }
    }
    $courtSearchHint = '';
    if ($slug !== '') {
        if (preg_match('/^(pa|pta|ms|pn|pt|ptun|dilmil)-(.+)$/i', $slug, $sm)) {
            $courtSearchHint = strtoupper($sm[1]) . ' ' . ucwords(str_replace('-', ' ', $sm[2]));
        } else {
            $courtSearchHint = $courtLabel;
        }
    } elseif (!empty($cfg['satker_name']) && stripos((string) $cfg['satker_name'], 'contoh') === false) {
        $courtSearchHint = trim((string) preg_replace('/\s+kelas\s+.*/i', '', (string) $cfg['satker_name']));
    }

    return array(
        'slug'              => $slug,
        'court_label'       => $courtLabel,
        'court_hash'        => $courtHash,
        'court_search_hint' => $courtSearchHint,
        'profile_url'       => $profileUrl,
        'directory_url'     => $directoryUrl,
        'rss_url'           => $finalRss,
        'pilihan_rss_url'   => $pilihanRssUrl,
        'default_rss_url'   => $autoRssUrl,
        'search_url'        => 'https://putusan3.mahkamahagung.go.id/search.html',
    );
}

function pa_portal_parse_dirput_html_fallback(string $html, int $limit = 10): array {
    if ($html === '' || !preg_match_all('/<a\b[^>]*href=["\']([^"\']*\/direktori\/putusan\/[^"\']+)["\'][^>]*>(.*?)<\/a>/is', $html, $matches, PREG_SET_ORDER)) {
        return array();
    }
    $items = array();
    $seen  = array();
    foreach ($matches as $m) {
        $href = html_entity_decode(trim((string) $m[1]), ENT_QUOTES, 'UTF-8');
        if (strpos($href, '/') === 0) {
            $href = 'https://putusan3.mahkamahagung.go.id' . $href;
        }
        $link = esc_url_raw($href, array('http', 'https'));
        if ($link === '' || isset($seen[$link])) {
            continue;
        }
        $title = pa_portal_trim_text(html_entity_decode((string) $m[2], ENT_QUOTES, 'UTF-8'), 120);
        if ($title === '' || strlen($title) < 6) {
            continue;
        }
        $seen[$link] = true;
        $items[] = array(
            'title'      => $title,
            'link'       => $link,
            'date_ts'    => 0,
            'date_label' => 'Putusan',
            'excerpt'    => '',
            'category'   => 'Direktori Putusan',
        );
        if (count($items) >= $limit) {
            break;
        }
    }
    return $items;
}

function pa_portal_refresh_dirput_feed(string $overrideUrl = ''): array {
    $resolved = pa_portal_dirput_resolve_urls($overrideUrl);
    $rssUrl   = (string) ($resolved['rss_url'] ?? '');
    $dirUrl   = (string) ($resolved['directory_url'] ?? '');
    $cacheKey = md5($rssUrl . '|' . $dirUrl);

    $prev = get_option('pa_dirput_feed_cache', array());
    if (!is_array($prev) || ($prev['source_key'] ?? '') !== $cacheKey) {
        $prev = array('source_key' => $cacheKey, 'items' => array(), 'updated_at' => 0, 'status' => 'empty');
    }

    $items = array();
    $source = '';
    $rssError = '';
    $directoryError = '';
    $allowedSuffixes = array('mahkamahagung.go.id', 'go.id');

    foreach (array_unique(array_filter(array($rssUrl, (string) ($resolved['pilihan_rss_url'] ?? ''), (string) ($resolved['default_rss_url'] ?? '')))) as $candidate) {
        $resp = pa_portal_ssrf_safe_get($candidate, $allowedSuffixes, 7);
        if ($resp['ok']) {
            $items = pa_portal_parse_rss_xml($resp['body'], 12);
            if ($items) {
                $source = 'rss';
                $rssError = '';
                break;
            }
        }
        $rssError = $resp['ok'] ? 'RSS kosong atau format tidak terbaca' : (string) $resp['error'];
    }

    if (empty($items) && $dirUrl !== '' && strpos($dirUrl, '/direktori/index/pengadilan/') !== false) {
        $respHtml = pa_portal_ssrf_safe_get($dirUrl, $allowedSuffixes, 7);
        if ($respHtml['ok']) {
            $items = pa_portal_parse_dirput_html_fallback($respHtml['body'], 12);
        }
        if ($items) {
            $source = 'directory';
        } else {
            $directoryError = $respHtml['ok'] ? 'Daftar putusan belum ditemukan' : (string) $respHtml['error'];
        }
    }

    $now = time();
    $status = 'ok';
    $lastSuccess = $now;
    if (!$items) {
        $items = is_array($prev['items'] ?? null) ? $prev['items'] : array();
        $status = $items ? 'stale' : 'unavailable';
        $source = (string) ($prev['source'] ?? '');
        $lastSuccess = $items ? (int) ($prev['updated_at'] ?? 0) : 0;
    }
    $payload = array(
        'source_key' => $cacheKey,
        'resolved'   => $resolved,
        'items'      => $items,
        'status'     => $status,
        'source'     => $source,
        'updated_at' => $lastSuccess,
        'checked_at' => $now,
        'rss_error'  => $rssError,
        'directory_error' => $directoryError,
    );
    update_option('pa_dirput_feed_cache', $payload, false);
    set_transient('pa_dirput_feed_fresh_' . substr($cacheKey, 0, 12), 1, 3600);
    if (($prev['items'] ?? array()) !== $items && function_exists('pa_home_page_cache_mark_stale')) {
        pa_home_page_cache_mark_stale();
    }
    return $payload;
}
add_action('pa_dirput_feed_cron_refresh', static function () {
    pa_portal_refresh_dirput_feed();
});

function pa_portal_get_dirput_feed(bool $allowSyncIfEmpty = false, string $overrideUrl = ''): array {
    $resolved = pa_portal_dirput_resolve_urls($overrideUrl);
    $cacheKey = md5(((string) ($resolved['rss_url'] ?? '')) . '|' . ((string) ($resolved['directory_url'] ?? '')));
    $cache    = get_option('pa_dirput_feed_cache', array());
    $matched  = is_array($cache) && (($cache['source_key'] ?? '') === $cacheKey);
    $items    = ($matched && is_array($cache['items'] ?? null)) ? $cache['items'] : array();
    $freshKey = 'pa_dirput_feed_fresh_' . substr($cacheKey, 0, 12);

    if ($allowSyncIfEmpty && empty($items) && ($resolved['rss_url'] ?? '') !== '' && !get_transient($freshKey)) {
        return pa_portal_refresh_dirput_feed($overrideUrl);
    }

    if (!get_transient($freshKey) && ($resolved['rss_url'] ?? '') !== '') {
        if (!wp_next_scheduled('pa_dirput_feed_cron_refresh')) {
            wp_schedule_single_event(time() + 2, 'pa_dirput_feed_cron_refresh');
        }
    }

    return array(
        'source_key' => $cacheKey,
        'resolved'   => $resolved,
        'items'      => $items,
        'status'     => !empty($items) ? (string) ($cache['status'] ?? 'ok') : (get_transient($freshKey) ? 'unavailable' : 'pending'),
        'updated_at' => $matched ? (int) ($cache['updated_at'] ?? 0) : 0,
    );
}

add_action('rest_api_init', static function () {
    register_rest_route('pa-portal/v1', '/dirput', array(
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'callback'            => static function () {
            $data = pa_portal_get_dirput_feed(true);
            return new WP_REST_Response(array(
                'ok'         => true,
                'status'     => (string) ($data['status'] ?? 'empty'),
                'source_key' => $data['source_key'] ?? '',
                'resolved'   => $data['resolved'] ?? array(),
                'items'      => array_slice((array) ($data['items'] ?? array()), 0, 12),
                'updated_at' => (int) ($data['updated_at'] ?? 0),
            ), 200);
        },
    ));
});

function pa_portal_render_dirput_widget(string $title = '', int $limit = 6, string $overrideUrl = ''): string {
    $limit     = max(2, min(12, $limit));
    $data      = pa_portal_get_dirput_feed(false, $overrideUrl);
    $resolved  = is_array($data['resolved'] ?? null) ? $data['resolved'] : pa_portal_dirput_resolve_urls($overrideUrl);
    $items     = array_slice((array) ($data['items'] ?? array()), 0, $limit);
    $slug      = (string) ($resolved['slug'] ?? '');
    $courtLbl  = (string) ($resolved['court_label'] ?? '');
    $courtHash = (string) ($resolved['court_hash'] ?? '');
    $courtHint = (string) ($resolved['court_search_hint'] ?? '');
    $profUrl   = (string) ($resolved['profile_url'] ?? 'https://putusan3.mahkamahagung.go.id/');
    $dirUrl    = (string) ($resolved['directory_url'] ?? 'https://putusan3.mahkamahagung.go.id/');
    $rssUrl    = (string) ($resolved['rss_url'] ?? '');
    $needsHyd  = (empty($items) && $rssUrl !== '' && ($data['status'] ?? '') === 'pending');
    $heading   = $title !== '' ? $title : 'Direktori Putusan Terbaru';

    // Jalur Hybrid v2.5.4: jika RSS putusan3.mahkamahagung.go.id diblokir Cloudflare 403, tampilkan Putusan Pilihan satker (kecuali data dummy PA.Cth), lalu fallback otomatis ke Live SIPP satker
    $cfgNow      = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $isRealSite  = stripos((string) ($cfgNow['satker_name'] ?? ''), 'contoh') === false;
    if (empty($items) && function_exists('pa_portal_get_records')) {
        foreach (pa_portal_get_records('putusan', $limit) as $pr) {
            $pTitle = (string) ($pr['title'] ?? '');
            if ($isRealSite && stripos($pTitle, 'PA.Cth') !== false) {
                continue;
            }
            $pm     = json_decode((string) ($pr['meta_json'] ?? ''), true);
            $pm     = is_array($pm) ? $pm : array();
            $pUrl   = esc_url_raw((string) ($pm['doc_url'] ?? ''), array('http', 'https'));
            $pStat  = trim((string) ($pm['status_hukum'] ?? ''));
            $pCat   = trim((string) ($pr['category'] ?? ''));
            $pSub   = trim((string) ($pr['subtitle'] ?? ''));
            $exPart = array_filter(array($pCat, $pSub, $pStat));
            $items[] = array(
                'title'      => $pTitle,
                'link'       => ($pUrl !== '' ? $pUrl : $dirUrl),
                'date_label' => !empty($pr['event_date']) ? wp_date('d M Y', strtotime((string) $pr['event_date'])) : 'Putusan',
                'excerpt'    => implode(' · ', $exPart),
                'badge'      => 'PUTUSAN SATKER',
            );
        }
    }
    if (empty($items) && function_exists('pa_sipp_list_perkara_fetch')) {
        $sippData = pa_sipp_list_perkara_fetch('', 20, false);
        $sippRows = is_array($sippData['items'] ?? null) ? $sippData['items'] : array();
        if (!empty($sippRows)) {
            $prioritized = array();
            foreach ($sippRows as $sr) {
                $st           = strtolower((string) ($sr['status'] ?? ''));
                $hasPutusDate = trim((string) ($sr['putus_ymd'] ?? '')) !== '';
                $isDecided    = $hasPutusDate || (
                    !preg_match('/\bbelum\b/i', $st)
                    && (bool) preg_match('/(putus|minutasi|dikabulkan|ditolak|selesai|cabut|gugur|verstek|tidak\s+dapat\s+diterima|\bbht\b)/i', $st)
                );
                if ($isDecided) {
                    $prioritized[] = $sr;
                }
            }
            $picked = array_slice($prioritized, 0, min(6, $limit));
            foreach ($picked as $sr) {
                $noPerkara = trim((string) ($sr['nomor'] ?? ''));
                if ($noPerkara === '') {
                    continue;
                }
                $searchLink = 'https://putusan3.mahkamahagung.go.id/search.html?q=' . rawurlencode($noPerkara);
                if ($courtHash !== '') {
                    $searchLink .= '&court=' . rawurlencode($courtHash);
                }
                $items[] = array(
                    'title'      => $noPerkara,
                    'link'       => $searchLink,
                    'date_label' => !empty($sr['putus_tanggal']) ? ('Putus ' . (string) $sr['putus_tanggal']) : (string) ($sr['tanggal'] ?? 'Putus'),
                    'excerpt'    => implode(' · ', array_filter(array((string) ($sr['klasifikasi'] ?? ''), (string) ($sr['status'] ?? '')))),
                    'badge'      => 'DIRPUT MA',
                    'cta'        => 'Cari Salinan ↗',
                );
            }
        }
    }

    ob_start();
    ?>
    <section class="pa-dirput-card pa-hg-fullh" aria-label="<?php echo esc_attr($heading); ?>" data-pa-dirput-hydrate="<?php echo $needsHyd ? '1' : '0'; ?>" data-pa-dirput-source="<?php echo esc_attr((string) ($data['source_key'] ?? '')); ?>" data-pa-dirput-limit="<?php echo (int) $limit; ?>">
        <header class="pa-dirput-head">
            <div class="pa-dirput-head-title">
                <span class="pa-dirput-kicker">DIREKTORI PUTUSAN MA RI<?php echo $courtLbl !== '' ? ' · ' . esc_html($courtLbl) : ''; ?></span>
                <h3><?php echo esc_html($heading); ?></h3>
            </div>
            <div class="pa-dirput-actions">
                <a class="pa-dirput-btn-ghost" href="<?php echo esc_url($profUrl); ?>" target="_blank" rel="noopener noreferrer">Profil Satker ↗</a>
                <a class="pa-dirput-btn-primary" href="<?php echo esc_url($dirUrl); ?>" target="_blank" rel="noopener noreferrer">Semua Putusan ↗</a>
            </div>
        </header>

        <form class="pa-dirput-search" action="https://putusan3.mahkamahagung.go.id/search.html" method="get" target="_blank" rel="noopener noreferrer" role="search" data-court-hint="<?php echo esc_attr($courtHint); ?>" data-court-hash="<?php echo esc_attr($courtHash); ?>">
            <label class="screen-reader-text" for="pa-dirput-q-<?php echo esc_attr($slug ?: 'ma'); ?>">Cari Nomor Perkara atau Kata Kunci Putusan</label>
            <input id="pa-dirput-q-<?php echo esc_attr($slug ?: 'ma'); ?>" type="search" name="q" placeholder="Cari nomor perkara, jenis perkara, atau kata kunci putusan<?php echo $courtLbl !== '' ? ' (' . esc_attr($courtLbl) . ')' : ''; ?>..." required>
            <?php if ($courtHash !== '') : ?>
                <input type="hidden" name="court" value="<?php echo esc_attr($courtHash); ?>">
            <?php endif; ?>
            <button type="submit">Cari Putusan</button>
            <?php if ($courtHint !== '' && $courtHash === '') : ?>
                <label class="pa-dirput-scope" for="pa-dirput-scope-<?php echo esc_attr($slug ?: 'ma'); ?>">
                    <input type="checkbox" id="pa-dirput-scope-<?php echo esc_attr($slug ?: 'ma'); ?>" name="pa_dirput_scope" class="pa-dirput-scope-chk" checked>
                    <span>Fokus pencarian di <strong><?php echo esc_html($courtHint); ?></strong></span>
                </label>
            <?php endif; ?>
        </form>

        <?php if (($data['status'] ?? '') === 'stale' && !empty($data['updated_at'])) : ?>
            <p class="pa-dirput-date">Data terakhir diterima <?php echo esc_html(wp_date('d M Y, H:i', (int) $data['updated_at'])); ?></p>
        <?php endif; ?>
        <?php if (!empty($items)) : ?>
            <ul class="pa-dirput-list" data-pa-dirput-list>
                <?php foreach ($items as $it) :
                    $dtRaw   = trim((string) ($it['date_label'] ?? ''));
                    $dtLabel = $dtRaw !== '' ? $dtRaw : 'Putusan';
                    $itTitle = (string) ($it['title'] ?? '');
                    $itEx    = (string) ($it['excerpt'] ?? '');
                    $itCta   = (string) ($it['cta'] ?? 'Buka Salinan ↗');
                ?>
                    <li class="pa-dirput-item">
                        <a href="<?php echo esc_url((string) ($it['link'] ?? $dirUrl)); ?>" target="_blank" rel="noopener noreferrer">
                            <div class="pa-dirput-row-main">
                                <div class="pa-dirput-row-meta">
                                    <span class="pa-dirput-badge"><?php echo esc_html((string) ($it['badge'] ?? 'PUTUSAN')); ?></span>
                                    <span class="pa-dirput-date"><?php echo esc_html($dtLabel); ?></span>
                                </div>
                                <strong class="pa-dirput-title"><?php echo esc_html($itTitle); ?></strong>
                                <?php if ($itEx !== '') : ?>
                                    <p class="pa-dirput-ex"><?php echo esc_html($itEx); ?></p>
                                <?php endif; ?>
                            </div>
                            <span class="pa-dirput-cta"><?php echo esc_html($itCta); ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else : ?>
            <div class="pa-dirput-list" data-pa-dirput-list>
                <div class="pa-dirput-fallback">
                    <div class="pa-dirput-fb-icon" aria-hidden="true">⚖</div>
                    <div class="pa-dirput-fb-body">
                        <strong><?php echo $slug !== '' ? 'Portal Resmi Direktori Putusan ' . esc_html($courtLbl) : 'Portal Direktori Putusan Mahkamah Agung RI'; ?><?php
                            if ($slug === '' && function_exists('pa_sinova_frontend_admin_tip')) {
                                echo ' ' . pa_sinova_frontend_admin_tip('Tempelkan URL profil Direktori Putusan satker pada WP Admin → SINOVA Hub → Identitas Satker.', 'settings');
                            }
                        ?></strong>
                        <p>
                            <?php if ($slug !== '') : ?>
                                Daftar otomatis belum tersedia. Buka Direktori Putusan MA untuk melihat putusan satker.
                            <?php else : ?>
                                Akses langsung salinan putusan dan informasi perkara resmi melalui Portal Direktori Putusan Mahkamah Agung Republik Indonesia.
                            <?php endif; ?>
                        </p>
                        <div class="pa-dirput-fb-links">
                            <a href="<?php echo esc_url($dirUrl); ?>" target="_blank" rel="noopener noreferrer" class="pa-dirput-chip">Buka Daftar Putusan ↗</a>
                            <a href="<?php echo esc_url($profUrl); ?>" target="_blank" rel="noopener noreferrer" class="pa-dirput-chip">Statistik &amp; Profil Pengadilan ↗</a>
                            <a href="https://putusan3.mahkamahagung.go.id/search.html" target="_blank" rel="noopener noreferrer" class="pa-dirput-chip">Pencarian Lanjutan MA RI ↗</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </section>
    <?php
    return (string) ob_get_clean();
}

add_shortcode('pa_direktori_putusan', static function ($atts) {
    $a = shortcode_atts(array(
        'title' => 'Direktori Putusan Terbaru',
        'limit' => 6,
        'url'   => '',
    ), $atts, 'pa_direktori_putusan');
    return pa_portal_render_dirput_widget((string) $a['title'], (int) $a['limit'], (string) $a['url']);
});

// ============================================================================
// 2. DATA OPERASIONAL TERSTRUKTUR (PEGAWAI, JADWAL SIDANG, GHAIB, STATISTIK)
// ============================================================================

function pa_portal_records_table(): string {
    global $wpdb;
    return $wpdb->prefix . 'pa_portal_records';
}

function pa_portal_records_ensure_table(): void {
    global $wpdb;
    $table = pa_portal_records_table();
    if (get_option('pa_portal_records_db_ver') === PA_PORTAL_RECORDS_DB_VER) {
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
    $sql     = "CREATE TABLE {$table} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        record_type varchar(24) NOT NULL,
        title varchar(220) NOT NULL,
        subtitle varchar(220) NOT NULL DEFAULT '',
        category varchar(80) NOT NULL DEFAULT '',
        event_date date DEFAULT NULL,
        meta_json text DEFAULT NULL,
        sort_order int(11) NOT NULL DEFAULT 0,
        status varchar(20) NOT NULL DEFAULT 'published',
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY idx_type_status (record_type, status, sort_order)
    ) {$charset};";
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
    $created = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
    if ($created === $table) {
        update_option('pa_portal_records_db_ver', PA_PORTAL_RECORDS_DB_VER, false);
        pa_portal_seed_sample_records();
    }
}

function pa_portal_delete_sample_records(): int {
    pa_portal_records_ensure_table();
    global $wpdb;
    $table = pa_portal_records_table();
    $sampleTitles = array(
        'Dr. H. Ahmad Contoh, S.H., M.H.',
        'Dra. Hj. Siti Amanah, M.H.',
        'H. Budi Santoso, S.Ag., M.H.',
        'Rina Kartika, S.E., M.M.',
        '0101/Pdt.G/2026/PA.Cth',
        '0118/Pdt.G/2026/PA.Cth',
        '0042/Pdt.P/2026/PA.Cth',
        '0214/Pdt.G/2026/PA.Cth',
        '0229/Pdt.G/2026/PA.Cth',
        '0156/Pdt.G/2026/PA.Cth',
        '0089/Pdt.P/2026/PA.Cth',
        '0204/Pdt.G/2026/PA.Cth',
        'SIPANTAU — Pantau Antrean Sidang & PTSP',
        'SIAKTA Keliling — Pengambilan Akta Cerai Terjadwal',
        'E-PANJAR — Simulasi & Taksiran Panjar Biaya',
        'SI-RENTAN — Layanan Prioritas Disabilitas & Lansia',
    );
    $placeholders = implode(',', array_fill(0, count($sampleTitles), '%s'));
    $deleted = (int) $wpdb->query($wpdb->prepare(
        "DELETE FROM `{$table}` WHERE title IN ({$placeholders}) OR (record_type = 'statistik' AND subtitle = 'Rekapitulasi Bulanan Perkara' AND ((title = 'Oktober 2026' AND meta_json LIKE %s) OR (title = 'September 2026' AND meta_json LIKE %s) OR (title = 'Agustus 2026' AND meta_json LIKE %s)))",
        ...array_merge($sampleTitles, array('%"diterima":145,"diputus":138,"sisa":42%', '%"diterima":152,"diputus":149,"sisa":35%', '%"diterima":134,"diputus":130,"sisa":32%'))
    ));
    if ($deleted > 0 && function_exists('pa_home_page_cache_mark_stale')) {
        pa_home_page_cache_mark_stale();
    }
    return $deleted;
}

function pa_portal_seed_sample_records(): void {
    global $wpdb;
    $table = pa_portal_records_table();
    $count = (int) $wpdb->get_var("SELECT COUNT(*) FROM `{$table}`");
    if ($count > 0) {
        return;
    }

    $now     = current_time('mysql');
    $today   = wp_date('Y-m-d');
    $tzZone  = function_exists('pa_sinova_timezone_info') ? (string) (pa_sinova_timezone_info()['zone'] ?? 'WIB') : 'WIB';
    $seeds   = array(
        // Pegawai (4 contoh posisi resmi satker)
        array('pegawai', 'Dr. H. Ahmad Contoh, S.H., M.H.', 'Ketua Pengadilan Agama', 'Pimpinan', null, array('nip' => '19700101 199503 1 001', 'gol' => 'Pembina Utama Muda (IV/c)', 'edu' => 'S3 Ilmu Hukum'), 1),
        array('pegawai', 'Dra. Hj. Siti Amanah, M.H.', 'Wakil Ketua Pengadilan Agama', 'Pimpinan', null, array('nip' => '19720512 199803 2 002', 'gol' => 'Pembina Tk. I (IV/b)', 'edu' => 'S2 Hukum Islam'), 2),
        array('pegawai', 'H. Budi Santoso, S.Ag., M.H.', 'Panitera Pengadilan Agama', 'Kepaniteraan', null, array('nip' => '19750817 200003 1 003', 'gol' => 'Pembina Tk. I (IV/b)', 'edu' => 'S2 Ilmu Hukum'), 3),
        array('pegawai', 'Rina Kartika, S.E., M.M.', 'Sekretaris Pengadilan Agama', 'Kesekretariatan', null, array('nip' => '19800321 200604 2 004', 'gol' => 'Pembina (IV/a)', 'edu' => 'S2 Manajemen'), 4),
        // Jadwal Sidang (3 contoh)
        array('jadwal', '0101/Pdt.G/2026/PA.Cth', 'Sidang Pertama / Mediasi', 'Ruang Sidang Utama', $today, array('jam' => '09.00 ' . $tzZone), 1),
        array('jadwal', '0118/Pdt.G/2026/PA.Cth', 'Pemeriksaan Saksi', 'Ruang Sidang II', $today, array('jam' => '09.30 ' . $tzZone), 2),
        array('jadwal', '0042/Pdt.P/2026/PA.Cth', 'Pembacaan Penetapan', 'Ruang Sidang I', $today, array('jam' => '10.30 ' . $tzZone), 3),
        // Panggilan Ghaib (2 contoh)
        array('ghaib', '0214/Pdt.G/2026/PA.Cth', 'Pihak Tergugat (Alamat Tidak Diketahui)', 'Sidang I · Pasal 27 PP 9/1975', wp_date('Y-m-d', time() + 14 * 86400), array('pihak' => 'Sdr. Fulan bin Contoh', 'doc_url' => ''), 1),
        array('ghaib', '0229/Pdt.G/2026/PA.Cth', 'Pihak Termohon (Alamat Tidak Diketahui)', 'Sidang I · Pasal 27 PP 9/1975', wp_date('Y-m-d', time() + 21 * 86400), array('pihak' => 'Sdri. Fulana binti Contoh', 'doc_url' => ''), 2),
        // Statistik Perkara (3 bulan contoh)
        array('statistik', 'Oktober 2026', 'Rekapitulasi Bulanan Perkara', '2026', '2026-10-01', array('diterima' => 145, 'diputus' => 138, 'sisa' => 42), 1),
        array('statistik', 'September 2026', 'Rekapitulasi Bulanan Perkara', '2026', '2026-09-01', array('diterima' => 152, 'diputus' => 149, 'sisa' => 35), 2),
        array('statistik', 'Agustus 2026', 'Rekapitulasi Bulanan Perkara', '2026', '2026-08-01', array('diterima' => 134, 'diputus' => 130, 'sisa' => 32), 3),
    );

    foreach ($seeds as $s) {
        $wpdb->insert($table, array(
            'record_type' => $s[0],
            'title'       => $s[1],
            'subtitle'    => $s[2],
            'category'    => $s[3],
            'event_date'  => $s[4],
            'meta_json'   => wp_json_encode($s[5]),
            'sort_order'  => $s[6],
            'status'      => 'published',
            'updated_at'  => $now,
        ));
    }
    pa_portal_seed_v25_samples();
}

function pa_portal_seed_v25_samples(): void {
    pa_portal_records_ensure_table();
    global $wpdb;
    $table = pa_portal_records_table();
    $now   = current_time('mysql');

    $putCount = (int) $wpdb->get_var("SELECT COUNT(*) FROM `{$table}` WHERE record_type = 'putusan'");
    if ($putCount === 0) {
        $putSeeds = array(
            array('0156/Pdt.G/2026/PA.Cth', 'Dikabulkan Sebagian — Cerai Gugat & Hak Asuh Anak', 'Cerai Gugat', wp_date('Y-m-d', time() - 3 * 86400), array('doc_url' => '', 'majelis' => 'Majelis Hakim I', 'status_hukum' => 'Berkekuatan Hukum Tetap'), 1),
            array('0089/Pdt.P/2026/PA.Cth', 'Dikabulkan — Penetapan Ahli Waris & Dispensasi', 'Permohonan (Voluntair)', wp_date('Y-m-d', time() - 7 * 86400), array('doc_url' => '', 'majelis' => 'Hakim Tunggal', 'status_hukum' => 'Berkekuatan Hukum Tetap'), 2),
            array('0204/Pdt.G/2026/PA.Cth', 'Dikabulkan — Cerai Talak (Putusan e-Litigasi)', 'Cerai Talak', wp_date('Y-m-d', time() - 12 * 86400), array('doc_url' => '', 'majelis' => 'Majelis Hakim II', 'status_hukum' => 'Berkekuatan Hukum Tetap'), 3),
        );
        foreach ($putSeeds as $ps) {
            $wpdb->insert($table, array(
                'record_type' => 'putusan',
                'title'       => $ps[0],
                'subtitle'    => $ps[1],
                'category'    => $ps[2],
                'event_date'  => $ps[3],
                'meta_json'   => wp_json_encode($ps[4]),
                'sort_order'  => $ps[5],
                'status'      => 'published',
                'updated_at'  => $now,
            ));
        }
    }

    $inoCount = (int) $wpdb->get_var("SELECT COUNT(*) FROM `{$table}` WHERE record_type = 'inovasi'");
    if ($inoCount === 0) {
        $inoSeeds = array(
            array('SIPANTAU — Pantau Antrean Sidang & PTSP', 'Pantauan antrean ruang sidang dan progres layanan PTSP secara real-time dari ponsel para pihak.', 'PTSP Digital', null, array('app_url' => home_url('/agenda-jadwal-persidangan/'), 'icon_url' => '', 'badge' => 'Real-Time'), 1),
            array('SIAKTA Keliling — Pengambilan Akta Cerai Terjadwal', 'Layanan penjadwalan pengambilan atau pengantaran akta cerai & salinan putusan tanpa antre.', 'Layanan Keliling', null, array('app_url' => home_url('/prosedur-berperkara/'), 'icon_url' => '', 'badge' => 'PTSP Cepat'), 2),
            array('E-PANJAR — Simulasi & Taksiran Panjar Biaya', 'Transparansi rincian radius wilayah serta estimasi panjar biaya perkara sesuai SK Ketua.', 'Transparansi Biaya', null, array('app_url' => home_url('/biaya-proses-berperkara/'), 'icon_url' => '', 'badge' => 'Akuntabel'), 3),
            array('SI-RENTAN — Layanan Prioritas Disabilitas & Lansia', 'Pendampingan khusus, antrean prioritas, serta akses ramah difabel di seluruh area layanan.', 'Layanan Inklusif', null, array('app_url' => home_url('/disabilitas/'), 'icon_url' => '', 'badge' => 'Inklusif'), 4),
        );
        foreach ($inoSeeds as $is) {
            $wpdb->insert($table, array(
                'record_type' => 'inovasi',
                'title'       => $is[0],
                'subtitle'    => $is[1],
                'category'    => $is[2],
                'event_date'  => $is[3],
                'meta_json'   => wp_json_encode($is[4]),
                'sort_order'  => $is[5],
                'status'      => 'published',
                'updated_at'  => $now,
            ));
        }
    }
    update_option('pa_portal_v25_samples_seeded', '1', false);
}

add_action('init', static function () {
    if (get_option('pa_portal_v25_samples_seeded') !== '1') {
        pa_portal_seed_v25_samples();
    }
}, 25);

function pa_portal_get_records(string $type, int $limit = 100): array {
    pa_portal_records_ensure_table();
    global $wpdb;
    $table = pa_portal_records_table();
    $rows  = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM `{$table}` WHERE record_type = %s AND status = 'published' ORDER BY sort_order ASC, id DESC LIMIT %d",
        $type, $limit
    ), ARRAY_A);
    return is_array($rows) ? $rows : array();
}

/**
 * Parsing tahun dan bulan dari judul periode statistik (contoh: "November 2026", "Agustus 2026", "Triwulan III 2026")
 * agar urutan bulan selalu akurat secara kronologis meskipun admin mengisi tidak berurutan atau tanggal default hari ini.
 */
function pa_portal_statistik_period_info(array $row): array {
    $title = strtolower(trim((string) ($row['title'] ?? '')));
    $cat   = trim((string) ($row['category'] ?? ''));
    $ev    = trim((string) ($row['event_date'] ?? ''));

    $year = 0;
    if (preg_match('/\b(19\d{2}|20\d{2})\b/', $title, $ym)) {
        $year = (int) $ym[1];
    } elseif (preg_match('/\b(19\d{2}|20\d{2})\b/', $cat, $ym)) {
        $year = (int) $ym[1];
    } elseif (preg_match('/^(19\d{2}|20\d{2})-(\d{2})/', $ev, $ym)) {
        $year = (int) $ym[1];
    }

    $monthMap = array(
        'januari' => 1, 'january' => 1, 'jan' => 1,
        'februari' => 2, 'pebruari' => 2, 'february' => 2, 'feb' => 2, 'peb' => 2,
        'maret' => 3, 'march' => 3, 'mar' => 3,
        'april' => 4, 'apr' => 4,
        'mei' => 5, 'may' => 5,
        'juni' => 6, 'june' => 6, 'jun' => 6,
        'juli' => 7, 'july' => 7, 'jul' => 7,
        'agustus' => 8, 'august' => 8, 'agu' => 8, 'ags' => 8, 'aug' => 8,
        'september' => 9, 'sept' => 9, 'sep' => 9,
        'oktober' => 10, 'october' => 10, 'okt' => 10, 'oct' => 10,
        'november' => 11, 'nopember' => 11, 'nov' => 11, 'nop' => 11,
        'desember' => 12, 'december' => 12, 'des' => 12, 'dec' => 12,
    );

    $month = 0;
    foreach ($monthMap as $name => $num) {
        if (preg_match('/\b' . preg_quote($name, '/') . '\b/u', $title)) {
            $month = $num;
            break;
        }
    }
    if ($month === 0 && preg_match('/\b(?:triwulan|tw|q)\s*(iv|iii|ii|i|[1-4])\b/i', $title, $qm)) {
        $qMap  = array('i' => 3, '1' => 3, 'ii' => 6, '2' => 6, 'iii' => 9, '3' => 9, 'iv' => 12, '4' => 12);
        $month = $qMap[strtolower($qm[1])] ?? 0;
    }
    if ($month === 0 && preg_match('/\b(?:semester|smt)\s*(ii|i|[1-2])\b/i', $title, $sm)) {
        $month = in_array(strtolower($sm[1]), array('ii', '2'), true) ? 12 : 6;
    }
    if ($month === 0 && preg_match('/\b(1[0-2]|0?[1-9])\s*[-\/]\s*(?:19|20)\d{2}\b/', $title, $mm)) {
        $month = (int) $mm[1];
    }
    if ($month === 0 && preg_match('/^(?:bulan\s*)?(1[0-2]|0?[1-9])(?:\s+(?:19|20)\d{2})?$/i', $title, $bm)) {
        $month = (int) $bm[1];
    }
    if ($month === 0 && preg_match('/^(?:19|20)\d{2}-(\d{2})/', $ev, $em)) {
        $month = (int) $em[1];
    }

    return array(
        'year'     => $year,
        'month'    => $month,
        'sort_key' => ($year * 100) + $month,
    );
}

function pa_portal_sort_statistik_rows(array $rows, string $direction = 'desc'): array {
    usort($rows, static function (array $a, array $b) use ($direction): int {
        $pa = pa_portal_statistik_period_info($a);
        $pb = pa_portal_statistik_period_info($b);
        $cmp = ($pa['sort_key'] <=> $pb['sort_key']);
        if ($cmp === 0) {
            $cmp = strcmp((string) ($a['event_date'] ?? ''), (string) ($b['event_date'] ?? ''));
        }
        if ($cmp === 0) {
            $cmp = ((int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0));
        }
        return ($direction === 'asc') ? $cmp : -$cmp;
    });
    return $rows;
}

function pa_portal_filter_statistik_latest_year(array $sortedDescRows): array {
    if (empty($sortedDescRows)) {
        return array('rows' => array(), 'year' => 0);
    }
    $topInfo = pa_portal_statistik_period_info($sortedDescRows[0]);
    $topYear = (int) $topInfo['year'];
    if ($topYear <= 0) {
        return array('rows' => $sortedDescRows, 'year' => 0);
    }
    $filtered = array_values(array_filter($sortedDescRows, static function (array $r) use ($topYear): bool {
        $info = pa_portal_statistik_period_info($r);
        return ((int) $info['year'] === $topYear || (int) $info['year'] === 0);
    }));
    return array('rows' => $filtered, 'year' => $topYear);
}

// ============================================================================
// 2A. SINKRONISASI PEJABAT & PEGAWAI (SIMTEPA / SIKEP: API/URL + CSV + PUSH)
// ============================================================================

function pa_portal_simtepa_normalize_url(string $rawUrl): string {
    $u = trim(html_entity_decode($rawUrl, ENT_QUOTES, 'UTF-8'));
    if ($u === '') {
        return '';
    }
    if (preg_match('#^(https?://simtepa\.mahkamahagung\.go\.id/share/[a-z0-9_-]+/)html(/[a-z0-9_-]+/?)$#i', $u, $m)) {
        $u = 'https://' . preg_replace('#^https?://#i', '', $m[1]) . 'json' . $m[2];
    }
    $clean = esc_url_raw($u, array('http', 'https'));
    return is_string($clean) ? $clean : '';
}

function pa_portal_simtepa_resolve_photo_url(string $photoRaw, string $fieldHint = 'fotoformal', string $baseUrl = ''): string {
    $photoRaw = trim($photoRaw);
    if ($photoRaw === '' || $photoRaw === '-' || strtolower($photoRaw) === 'null') {
        return '';
    }
    if (preg_match('#^https?://#i', $photoRaw)) {
        return esc_url_raw($photoRaw, array('http', 'https'));
    }
    if (preg_match('/^[a-zA-Z0-9._-]+\.(?:jpe?g|png|webp)$/i', $photoRaw) && strpos($photoRaw, '/') === false) {
        $bucket = (stripos($fieldHint, 'pegawai') !== false) ? 'foto_pegawai' : 'foto_formal';
        return 'https://img.badilag.net/cache/' . $bucket . '/300/' . rawurlencode($photoRaw);
    }
    if ($baseUrl !== '') {
        $bp = parse_url($baseUrl);
        if (!empty($bp['scheme']) && !empty($bp['host'])) {
            $org = $bp['scheme'] . '://' . $bp['host'] . (!empty($bp['port']) ? ':' . $bp['port'] : '');
            return (strpos($photoRaw, '/') === 0)
                ? esc_url_raw($org . $photoRaw, array('http', 'https'))
                : esc_url_raw(rtrim($baseUrl, '/') . '/' . ltrim($photoRaw, '/'), array('http', 'https'));
        }
    }
    return '';
}

function pa_portal_simtepa_clean_history_list(string $raw): string {
    $s = trim($raw);
    if ($s === '' || $s === '-' || strtolower($s) === 'null') {
        return '';
    }
    $s = html_entity_decode($s, ENT_QUOTES, 'UTF-8');
    $s = (string) preg_replace('#<\s*(?:/li|/p|br\s*/?)\s*>#i', "\n", $s);
    $s = (string) preg_replace('#<\s*li[^>]*>#i', '', $s);
    $s = wp_strip_all_tags($s);
    $lines = array();
    foreach (preg_split('/[\r\n]+/', $s) ?: array() as $ln) {
        $cleanLine = trim((string) preg_replace('/[ \t]+/', ' ', $ln));
        if ($cleanLine !== '' && $cleanLine !== '-') {
            $lines[] = sanitize_text_field($cleanLine);
        }
    }
    return implode("\n", $lines);
}

function pa_portal_simtepa_extract_latest_edu(string $cleanHistory): string {
    if ($cleanHistory === '') {
        return '';
    }
    $lines = array_values(array_filter(array_map('trim', explode("\n", $cleanHistory)), static fn (string $l): bool => $l !== ''));
    if (empty($lines)) {
        return '';
    }
    $best = '';
    $bestRank = -1;
    foreach ($lines as $ln) {
        $rank = 1;
        if (preg_match('/\b(S3|Doktor)\b/i', $ln)) {
            $rank = 5;
        } elseif (preg_match('/\b(S2|Magister)\b/i', $ln)) {
            $rank = 4;
        } elseif (preg_match('/\b(S1|Sarjana|D4)\b/i', $ln)) {
            $rank = 3;
        } elseif (preg_match('/\b(D3|Diploma|SMA|MA)\b/i', $ln)) {
            $rank = 2;
        }
        if ($rank >= $bestRank) {
            $bestRank = $rank;
            $best     = $ln;
        }
    }
    return $best !== '' ? $best : end($lines);
}

function pa_portal_pegawai_group_config(array $cfg = array()): array {
    if (empty($cfg) && function_exists('pa_sinova_get_settings')) {
        $cfg = pa_sinova_get_settings();
    }
    $canonical = array('Pimpinan', 'Hakim', 'Kepaniteraan', 'Kesekretariatan', 'Fungsional', 'Pelaksana', 'PPNPN');
    $ppnpnLbl  = sanitize_text_field((string) ($cfg['pegawai_ppnpn_label'] ?? 'PPNPN'));
    $ppnpnLbl  = trim($ppnpnLbl);
    if ($ppnpnLbl === '') {
        $ppnpnLbl = 'PPNPN';
    } else {
        $ppnpnLbl = function_exists('mb_substr') ? mb_substr($ppnpnLbl, 0, 40, 'UTF-8') : substr($ppnpnLbl, 0, 40);
    }

    $labels = array();
    foreach ($canonical as $cg) {
        $labels[$cg] = ($cg === 'PPNPN') ? $ppnpnLbl : $cg;
    }

    $rawVis = $cfg['pegawai_visible_groups'] ?? implode(',', $canonical);
    $visArr = is_array($rawVis) ? $rawVis : explode(',', (string) $rawVis);
    $lookup = array();
    foreach ($canonical as $cg) {
        $lookup[strtolower($cg)] = $cg;
    }
    $visible = array();
    foreach ($visArr as $vItem) {
        $vk = strtolower(trim((string) $vItem));
        if ($vk !== '' && isset($lookup[$vk]) && !in_array($lookup[$vk], $visible, true)) {
            $visible[] = $lookup[$vk];
        }
    }
    if (empty($visible)) {
        $visible = $canonical;
    }

    $hideEmpty = (($cfg['pegawai_hide_empty_groups'] ?? '1') !== '0');
    return array(
        'canonical'   => $canonical,
        'labels'      => $labels,
        'visible'     => $visible,
        'visible_map' => array_flip($visible),
        'hide_empty'  => $hideEmpty,
        'ppnpn_label' => $ppnpnLbl,
    );
}

function pa_portal_pegawai_field_catalog(): array {
    return array(
        'nip'   => array('label' => 'NIP', 'scope' => 'Kartu, Pencarian & Modal'),
        'ttl'   => array('label' => 'Tempat & Tanggal Lahir', 'scope' => 'Modal Profil'),
        'gol'   => array('label' => 'Pangkat / Golongan', 'scope' => 'Kartu & Modal'),
        'tmt'   => array('label' => 'TMT Jabatan', 'scope' => 'Kartu & Modal'),
        'edu'   => array('label' => 'Pendidikan Terakhir', 'scope' => 'Kartu & Modal'),
        'lhkpn' => array('label' => 'Kepatuhan LHKPN', 'scope' => 'Kartu & Modal'),
        'r_edu' => array('label' => 'Riwayat Pendidikan', 'scope' => 'Modal Profil'),
        'r_jab' => array('label' => 'Riwayat Jabatan', 'scope' => 'Modal Profil'),
    );
}

function pa_portal_pegawai_field_visibility_config(array $cfg = array()): array {
    if (empty($cfg) && function_exists('pa_sinova_get_settings')) {
        $cfg = pa_sinova_get_settings();
    }
    $catalog = pa_portal_pegawai_field_catalog();
    $rawHide = $cfg['pegawai_hidden_fields'] ?? '';
    $hideArr = is_array($rawHide) ? $rawHide : explode(',', (string) $rawHide);

    $hiddenMap = array();
    foreach ($hideArr as $hItem) {
        $hk = sanitize_key((string) $hItem);
        if ($hk !== '' && isset($catalog[$hk])) {
            $hiddenMap[$hk] = true;
        }
    }

    $hidden     = array();
    $visible    = array();
    $visibleMap = array();
    foreach (array_keys($catalog) as $fk) {
        if (isset($hiddenMap[$fk])) {
            $hidden[] = $fk;
        } else {
            $visible[]       = $fk;
            $visibleMap[$fk] = true;
        }
    }

    return array(
        'catalog'     => $catalog,
        'hidden'      => $hidden,
        'hidden_map'  => array_flip($hidden),
        'visible'     => $visible,
        'visible_map' => $visibleMap,
    );
}

function pa_portal_pegawai_filter_public_detail(array $detail, array $fieldCfg = array()): array {
    if (empty($fieldCfg)) {
        $fieldCfg = pa_portal_pegawai_field_visibility_config();
    }
    $vis = isset($fieldCfg['visible_map']) && is_array($fieldCfg['visible_map']) ? $fieldCfg['visible_map'] : array();
    foreach (array('nip', 'gol', 'tmt', 'edu', 'r_edu', 'r_jab') as $strKey) {
        if (empty($vis[$strKey]) && array_key_exists($strKey, $detail)) {
            $detail[$strKey] = '';
        }
    }
    if (empty($vis['ttl'])) {
        if (array_key_exists('tempat_lahir', $detail)) {
            $detail['tempat_lahir'] = '';
        }
        if (array_key_exists('tgl_lahir', $detail)) {
            $detail['tgl_lahir'] = '';
        }
    }
    if (empty($vis['lhkpn']) && array_key_exists('lhkpn', $detail)) {
        $detail['lhkpn'] = array();
    }
    return $detail;
}

function pa_portal_simtepa_infer_group(string $jabatan, string $rawGroup = '', string $urlHint = ''): string {
    $isFungsionalJabatan = '/pranata\s+komputer|arsiparis|pranata\s+keuangan|analis\s+pengelolaan\s+keuangan|analis\s+sdm|perencana|pustakawan|auditor|analis\s+kebijakan|analis\s+hukum|pengelola\s+pengadaan|penata\s+kelola\s+sistem|fungsional/i';

    $g = strtolower(trim($rawGroup));
    if ($g !== '') {
        if (strpos($g, 'pimpin') !== false || strpos($g, 'ketua') !== false) {
            return 'Pimpinan';
        }
        if (strpos($g, 'hakim') !== false) {
            return 'Hakim';
        }
        if (strpos($g, 'panit') !== false || strpos($g, 'jurusita') !== false) {
            return 'Kepaniteraan';
        }
        if (strpos($g, 'fungsional') !== false || strpos($g, 'jft') !== false || strpos($g, 'jabfung') !== false) {
            return 'Fungsional';
        }
        if (strpos($g, 'pelaksana') !== false || strpos($g, 'staf') !== false || strpos($g, 'klerek') !== false) {
            return 'Pelaksana';
        }
        if (strpos($g, 'ppnpn') !== false || strpos($g, 'outsourc') !== false || strpos($g, 'pppk') !== false || strpos($g, 'honorer') !== false || strpos($g, 'non') !== false || strpos($g, 'kontrak') !== false || strpos($g, 'pendukung') !== false) {
            return 'PPNPN';
        }
        if (strpos($g, 'sekret') !== false || strpos($g, 'kasub') !== false || strpos($g, 'kesek') !== false || strpos($g, 'umum') !== false || strpos($g, 'ptip') !== false || strpos($g, 'kepeg') !== false) {
            return 'Kesekretariatan';
        }
    }

    $uLow = strtolower(trim($urlHint));
    if ($uLow !== '') {
        if (preg_match('#profil_(?:ketua|wakil|pimpinan)#', $uLow)) {
            return 'Pimpinan';
        }
        if (strpos($uLow, 'profil_hakim') !== false) {
            return 'Hakim';
        }
        if (preg_match('#profil_(?:kepaniteraan|panitera|panmud|pp\b|jurusita)#', $uLow)) {
            return 'Kepaniteraan';
        }
        if (preg_match('#profil_(?:kesekretariatan|sekretaris|kasubbag)#', $uLow)) {
            return 'Kesekretariatan';
        }
        if (preg_match('#profil_(?:fungsional|jft|jabfung|jf\b)#', $uLow)) {
            return 'Fungsional';
        }
        if (strpos($uLow, 'profil_pelaksana') !== false) {
            return preg_match($isFungsionalJabatan, $jabatan) ? 'Fungsional' : 'Pelaksana';
        }
        if (preg_match('#profil_(?:ppnpn|outsourc|honorer|tenaga)#', $uLow)) {
            return 'PPNPN';
        }
    }

    $j = strtolower(trim($jabatan));
    if (preg_match('/^(?:ketua|wakil\s+ketua)\b/i', $j) || strpos($j, 'ketua pengadilan') !== false) {
        return 'Pimpinan';
    }
    if (strpos($j, 'hakim') !== false) {
        return 'Hakim';
    }
    if (preg_match('/panitera|jurusita|juru\s*sita|pp\b|kepaniteraan/i', $j)) {
        return 'Kepaniteraan';
    }
    if (preg_match('/sekretaris|kasubbag|kepala\s+sub\s*bagian|kesekretariatan/i', $j)) {
        return 'Kesekretariatan';
    }
    if (preg_match($isFungsionalJabatan, $j)) {
        return 'Fungsional';
    }
    if (preg_match('/analis\s+perkara|dokumentalis|penelaah\s+teknis|penata\s+layanan|operator\s+layanan|pengadministrasi|pengelola\s+perkara|teknisi\s+sarana|pelaksana|klerek|bendahara|verifikator|pengolah\s+data/i', $j)) {
        return 'Pelaksana';
    }
    if (preg_match('/ppnpn|outsourc|pramubakti|satpam|pengemudi|supir|tenaga\s+kontrak|cleaning|security/i', $j)) {
        return 'PPNPN';
    }
    return 'Kesekretariatan';
}

function pa_portal_simtepa_normalize_row(array $raw, string $baseUrl = ''): ?array {
    $lower = array();
    foreach ($raw as $k => $v) {
        $normKey = strtolower(preg_replace('/[^a-z0-9]+/i', '_', trim((string) $k)));
        $normKey = trim((string) $normKey, '_');
        if ($normKey !== '' && !isset($lower[$normKey])) {
            $lower[$normKey] = $v;
        }
    }
    $pick = static function (array $keys) use ($lower): string {
        foreach ($keys as $k) {
            if (!isset($lower[$k])) {
                continue;
            }
            $val = $lower[$k];
            if (is_array($val)) {
                $flat = array();
                foreach ($val as $sub) {
                    if (is_scalar($sub) && trim((string) $sub) !== '') {
                        $flat[] = trim((string) $sub);
                    }
                }
                if (!empty($flat)) {
                    return implode('; ', $flat);
                }
                continue;
            }
            $s = trim((string) $val);
            if ($s !== '' && $s !== '-' && strtolower($s) !== 'null') {
                return $s;
            }
        }
        return '';
    };

    $hasFullTitledName = false;
    $name = $pick(array('nama_gelar', 'namagelar'));
    if ($name !== '') {
        $hasFullTitledName = true;
    } else {
        $name = $pick(array('nama_lengkap', 'namalengkap', 'nama_pegawai', 'nama', 'name', 'full_name'));
    }
    if ($name !== '' && !$hasFullTitledName) {
        $gd = $pick(array('gelar_depan', 'gelardepan'));
        $gb = $pick(array('gelar_belakang', 'gelarbelakang'));
        if ($gd !== '' && stripos($name, $gd) !== 0) {
            $name = rtrim($gd) . ' ' . $name;
        }
        if ($gb !== '' && stripos($name, $gb) === false) {
            $name = rtrim($name, ', ') . ', ' . ltrim($gb, ', ');
        }
    }
    $name = sanitize_text_field($name);
    if ($name === '' || strlen($name) < 2) {
        return null;
    }

    $jabatan = sanitize_text_field($pick(array('nama_jabatan_lengkap', 'namajabatanlengkap', 'nama_jabatan', 'jabatan', 'role', 'position', 'subtitle')));
    $rawGrp  = $pick(array('kelompok', 'group', 'unit', 'unit_kerja', 'bagian', 'category', 'kategori'));
    $group   = pa_portal_simtepa_infer_group($jabatan, $rawGrp, $baseUrl);

    $nip     = sanitize_text_field($pick(array('nip_baru', 'nipbaru', 'nip', 'nrp', 'nik')));
    $gol     = sanitize_text_field($pick(array('pangkat_golongan', 'pangkatgolongan', 'pangkat_gol', 'gol_ruang', 'golongan', 'gol')));
    $pangkat = sanitize_text_field($pick(array('pangkat_ruang', 'pangkatruang', 'pangkat', 'nama_pangkat')));
    if ($pangkat !== '' && $gol !== '' && stripos($gol, $pangkat) === false) {
        $gol = $pangkat . ' (' . $gol . ')';
    } elseif ($gol === '' && $pangkat !== '') {
        $gol = $pangkat;
    }

    $rEdu = pa_portal_simtepa_clean_history_list($pick(array('riwayat_pendidikan', 'riwayatpendidikan')));
    $rJab = pa_portal_simtepa_clean_history_list($pick(array('riwayat_jabatan', 'riwayatjabatan', 'riwayat_pekerjaan', 'riwayatpekerjaan', 'riwayat_diklat')));
    $edu  = sanitize_text_field($pick(array('pendidikan_terakhir', 'pendidikanterakhir', 'pendidikan', 'tingkat_pendidikan', 'edu')));
    if ($edu === '' && $rEdu !== '') {
        $edu = pa_portal_simtepa_extract_latest_edu($rEdu);
    }
    $tmt  = sanitize_text_field($pick(array('tmt_jabatan_terakhir', 'tmtjabatanterakhir', 'tmt_jabatan', 'tmtjabatan', 'tmt_pangkat', 'tmt')));

    $photo = '';
    foreach (array(
        'fotoformal', 'foto_formal', 'foto_url', 'url_foto', 'fotopegawai', 'foto_pegawai', 'foto', 'photo', 'photo_url', 'avatar', 'gambar'
    ) as $pKey) {
        $cand = $pick(array($pKey));
        if ($cand !== '') {
            $resolvedPhoto = pa_portal_simtepa_resolve_photo_url($cand, $pKey, $baseUrl);
            if ($resolvedPhoto !== '') {
                $photo = $resolvedPhoto;
                break;
            }
        }
    }

    $satker      = sanitize_text_field($pick(array('nama_satker', 'satker')));
    $tempatLahir = sanitize_text_field($pick(array('tempat_lahir', 'tempatlahir')));
    $tglLahir    = sanitize_text_field($pick(array('tgl_lahir', 'tanggal_lahir', 'tgllahir')));
    $lhkpnList   = array();
    foreach (array('link_lhkpn_tahun1', 'link_lhkpn_tahun2', 'link_lhkpn') as $lk) {
        $lv = $pick(array($lk));
        if ($lv !== '') {
            $lhkpnList[] = sanitize_text_field($lv);
        }
    }

    return array(
        'title'    => $name,
        'subtitle' => $jabatan !== '' ? $jabatan : 'Aparatur Pengadilan',
        'category' => $group,
        'meta'     => array(
            'nip'                => $nip,
            'gol'                => $gol,
            'edu'                => $edu,
            'photo'              => $photo,
            'tmt'                => $tmt,
            'satker'             => $satker,
            'tempat_lahir'       => $tempatLahir,
            'tgl_lahir'          => $tglLahir,
            'lhkpn'              => $lhkpnList,
            'riwayat_pendidikan' => $rEdu,
            'riwayat_jabatan'    => $rJab,
        ),
    );
}

function pa_portal_parse_simtepa_payload(string $body, string $baseUrl = '', int $limit = 200): array {
    $raw = trim($body);
    if ($raw === '') {
        return array('status' => 'error', 'items' => array(), 'message' => 'Respons dari endpoint SIMTEPA kosong.');
    }

    // 1. Coba parse JSON (Web Service SIKEP/SIMTEPA MA RI atau bridge JSON satker).
    $firstCh = substr($raw, 0, 1);
    if ($firstCh === '{' || $firstCh === '[') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $rows = array();
            if (array_keys($decoded) === range(0, count($decoded) - 1)) {
                $rows = $decoded;
            } else {
                foreach (array('data', 'pegawai', 'items', 'results', 'rows', 'list') as $listKey) {
                    if (isset($decoded[$listKey]) && is_array($decoded[$listKey])) {
                        $rows = $decoded[$listKey];
                        break;
                    }
                }
                if (empty($rows) && (isset($decoded['nama_gelar']) || isset($decoded['nama_lengkap']) || isset($decoded['nama']) || isset($decoded['name']))) {
                    $rows = array($decoded);
                }
            }
            $items = array();
            $seen  = array();
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $norm = pa_portal_simtepa_normalize_row($row, $baseUrl);
                if ($norm === null) {
                    continue;
                }
                $dk = strtolower(($norm['meta']['nip'] !== '' ? $norm['meta']['nip'] : $norm['title']));
                if (isset($seen[$dk])) {
                    continue;
                }
                $seen[$dk] = true;
                $items[]   = $norm;
                if (count($items) >= $limit) {
                    break;
                }
            }
            if (!empty($items)) {
                return array(
                    'status'  => 'ok',
                    'items'   => $items,
                    'message' => 'Berhasil membaca ' . count($items) . ' profil pegawai (JSON SIMTEPA/SIKEP).',
                );
            }
            return array(
                'status'  => 'empty',
                'items'   => array(),
                'message' => 'Endpoint JSON SIMTEPA terhubung tetapi daftar pegawai kosong atau struktur kolom tidak dikenali.',
            );
        }
    }

    // 2. Deteksi halaman login SSO Badilag / Cloudflare tanpa mencoba melewati autentikasi.
    if (
        stripos($raw, 'cf-browser-verification') !== false ||
        stripos($raw, 'challenges.cloudflare.com') !== false ||
        (stripos($raw, '<title>Just a moment') !== false && stripos($raw, 'nip') === false)
    ) {
        return array(
            'status'  => 'blocked',
            'items'   => array(),
            'message' => 'URL SIMTEPA diblokir verifikasi Cloudflare/WAF. Gunakan Impor CSV ekspor SIMTEPA atau Push API HMAC.',
        );
    }
    if (
        preg_match('/<input[^>]+type=["\']password["\']/i', $raw) &&
        stripos($raw, '<table') === false
    ) {
        return array(
            'status'  => 'auth_required',
            'items'   => array(),
            'message' => 'URL SIMTEPA memerlukan login SSO Badilag. Gunakan endpoint JSON/Token satker, Push API HMAC, atau Impor CSV dari ekspor SIMTEPA.',
        );
    }

    // 3. Fallback parse tabel HTML publik (halaman profil pegawai satker / bridge HTML SIMTEPA), aman dengan/tanpa ext-dom.
    $tables = pa_portal_extract_html_tables($raw, false);
    $items  = array();
    $seen   = array();
    if (!empty($tables)) {
        foreach ($tables as $tblRows) {
            if (count($tblRows) < 2) {
                continue;
            }
            $colMap    = array();
            $headerIdx = -1;
            $hdrCheck  = min(3, count($tblRows));
            for ($ri = 0; $ri < $hdrCheck; $ri++) {
                $cells = $tblRows[$ri]['cells'] ?? array();
                if (count($cells) < 2) {
                    continue;
                }
                $tmp = array();
                foreach ($cells as $ci => $cObj) {
                    $ht = strtolower((string) ($cObj['text'] ?? ''));
                    if (preg_match('/nama/', $ht)) {
                        $tmp['nama'] = $ci;
                    } elseif (preg_match('/jabatan/', $ht)) {
                        $tmp['jabatan'] = $ci;
                    } elseif (preg_match('/\bnip\b/', $ht)) {
                        $tmp['nip'] = $ci;
                    } elseif (preg_match('/pangkat|gol/', $ht)) {
                        $tmp['pangkat_gol'] = $ci;
                    } elseif (preg_match('/pendidikan/', $ht)) {
                        $tmp['pendidikan'] = $ci;
                    } elseif (preg_match('/kelompok|unit|bagian/', $ht)) {
                        $tmp['kelompok'] = $ci;
                    } elseif (preg_match('/tmt/', $ht)) {
                        $tmp['tmt'] = $ci;
                    } elseif (preg_match('/foto|photo/', $ht)) {
                        $tmp['foto'] = $ci;
                    }
                }
                if (isset($tmp['nama']) && (isset($tmp['jabatan']) || isset($tmp['nip']))) {
                    $colMap    = $tmp;
                    $headerIdx = $ri;
                    break;
                }
            }
            if (empty($colMap)) {
                continue;
            }
            $rowCount = count($tblRows);
            for ($ri = $headerIdx + 1; $ri < $rowCount; $ri++) {
                $trRow  = $tblRows[$ri];
                $tdOnly = array_values(array_filter((array) ($trRow['cells'] ?? array()), static fn (array $c): bool => ($c['tag'] ?? 'td') === 'td'));
                if (count($tdOnly) < 2) {
                    continue;
                }
                $rowArr = array();
                foreach ($colMap as $field => $ci) {
                    if ($ci >= count($tdOnly)) {
                        continue;
                    }
                    if ($field === 'foto') {
                        if (!empty($tdOnly[$ci]['imgs'][0])) {
                            $rowArr['foto'] = (string) $tdOnly[$ci]['imgs'][0];
                        }
                    } else {
                        $rowArr[$field] = (string) ($tdOnly[$ci]['text'] ?? '');
                    }
                }
                if (empty($rowArr['foto']) && !empty($trRow['imgs'][0])) {
                    $rowArr['foto'] = (string) $trRow['imgs'][0];
                }
                $norm = pa_portal_simtepa_normalize_row($rowArr, $baseUrl);
                if ($norm === null) {
                    continue;
                }
                $dk = strtolower(($norm['meta']['nip'] !== '' ? $norm['meta']['nip'] : $norm['title']));
                if (isset($seen[$dk])) {
                    continue;
                }
                $seen[$dk] = true;
                $items[]   = $norm;
                if (count($items) >= $limit) {
                    break 2;
                }
            }
        }
    }

    if (!empty($items)) {
        return array(
            'status'  => 'ok',
            'items'   => $items,
            'message' => 'Berhasil membaca ' . count($items) . ' profil pegawai dari tabel HTML SIMTEPA.',
        );
    }

    return array(
        'status'  => 'error',
        'items'   => array(),
        'message' => 'Format data pegawai SIMTEPA tidak dikenali (bukan JSON/tabel profil standar). Gunakan Impor CSV ekspor SIMTEPA atau Input Manual.',
    );
}

function pa_portal_parse_simtepa_csv(string $csvContent, int $limit = 250): array {
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $csvContent);
    $raw = str_replace(array("\r\n", "\r"), "\n", (string) $raw);
    $lines = array_values(array_filter(explode("\n", $raw), static function ($l) {
        return trim($l) !== '';
    }));
    if (count($lines) < 2) {
        return array('status' => 'error', 'items' => array(), 'message' => 'Berkas CSV kosong atau hanya berisi header tanpa baris pegawai.');
    }

    $firstLine = $lines[0];
    $delim     = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
    $headers   = array_map('trim', str_getcsv($firstLine, $delim));
    if (count($headers) < 2) {
        return array('status' => 'error', 'items' => array(), 'message' => 'Kolom CSV tidak terbaca. Pastikan pemisah koma (,) atau titik koma (;).');
    }

    $items = array();
    $seen  = array();
    for ($i = 1; $i < count($lines); $i++) {
        $cols = str_getcsv($lines[$i], $delim);
        if (empty($cols)) {
            continue;
        }
        $assoc = array();
        foreach ($headers as $idx => $hName) {
            if ($hName !== '' && array_key_exists($idx, $cols)) {
                $assoc[$hName] = trim((string) $cols[$idx]);
            }
        }
        $norm = pa_portal_simtepa_normalize_row($assoc, '');
        if ($norm === null) {
            continue;
        }
        $dk = strtolower(($norm['meta']['nip'] !== '' ? $norm['meta']['nip'] : $norm['title']));
        if (isset($seen[$dk])) {
            continue;
        }
        $seen[$dk] = true;
        $items[]   = $norm;
        if (count($items) >= $limit) {
            break;
        }
    }

    if (empty($items)) {
        return array('status' => 'error', 'items' => array(), 'message' => 'Tidak ada baris pegawai valid di CSV. Pastikan terdapat kolom "Nama" dan "Jabatan".');
    }

    return array(
        'status'  => 'ok',
        'items'   => $items,
        'message' => 'Berhasil membaca ' . count($items) . ' data pegawai dari berkas CSV SIMTEPA.',
    );
}

/**
 * Mengurai baris tabel Excel (.xlsx/.xls) atau CSV multi-baris untuk data pegawai SIMTEPA/SIKEP.
 */
function pa_portal_parse_simtepa_spreadsheet(array $rows, int $limit = 250): array {
    if (count($rows) < 2) {
        return array('status' => 'error', 'items' => array(), 'message' => 'Berkas spreadsheet pegawai kosong atau tidak memiliki baris data.');
    }

    $headerIdx = -1;
    $scanMax   = min(10, count($rows));
    for ($i = 0; $i < $scanMax; $i++) {
        if (!is_array($rows[$i])) {
            continue;
        }
        $rowVals  = array_map(static fn ($v): string => trim((string) $v), $rows[$i]);
        $nonEmpty = count(array_filter($rowVals, static fn (string $v): bool => $v !== ''));
        if ($nonEmpty < 2) {
            continue;
        }
        $joined = implode(' | ', $rowVals);
        $hasNameCol = (bool) preg_match('/(?:^|\b)(?:nama(?:_?(?:gelar|lengkap|pegawai))?|name)(?:\b|$)/i', $joined);
        $hasInfoCol = (bool) preg_match('/(?:^|\b)(?:jabatan|nip|pangkat|gol(?:ongan)?|kelompok|unit|pendidikan|tmt|foto)/i', $joined);
        if ($hasNameCol && $hasInfoCol) {
            $headerIdx = $i;
            break;
        }
    }
    if ($headerIdx < 0) {
        for ($i = 0; $i < $scanMax; $i++) {
            if (!is_array($rows[$i])) {
                continue;
            }
            $nonEmpty = count(array_filter(array_map(static fn ($v): string => trim((string) $v), $rows[$i]), static fn (string $v): bool => $v !== ''));
            if ($nonEmpty >= 2) {
                $headerIdx = $i;
                break;
            }
        }
    }
    if ($headerIdx < 0 || !is_array($rows[$headerIdx])) {
        return array('status' => 'error', 'items' => array(), 'message' => 'Header kolom pegawai tidak ditemukan. Pastikan terdapat kolom Nama dan Jabatan.');
    }

    $headers = array_map(static fn ($v): string => trim((string) $v), $rows[$headerIdx]);
    $items   = array();
    $seen    = array();
    $total   = count($rows);
    for ($r = $headerIdx + 1; $r < $total; $r++) {
        if (!is_array($rows[$r])) {
            continue;
        }
        $assoc  = array();
        $hasVal = false;
        foreach ($headers as $cIdx => $hName) {
            if ($hName === '') {
                continue;
            }
            $val = array_key_exists($cIdx, $rows[$r]) ? trim((string) $rows[$r][$cIdx]) : '';
            if ($val !== '') {
                $hasVal = true;
            }
            $assoc[$hName] = $val;
        }
        if (!$hasVal) {
            continue;
        }
        $norm = pa_portal_simtepa_normalize_row($assoc, '');
        if ($norm === null) {
            continue;
        }
        $dk = strtolower(($norm['meta']['nip'] !== '' ? $norm['meta']['nip'] : $norm['title']));
        if (isset($seen[$dk])) {
            continue;
        }
        $seen[$dk] = true;
        $items[]   = $norm;
        if (count($items) >= $limit) {
            break;
        }
    }

    if (empty($items)) {
        return array('status' => 'error', 'items' => array(), 'message' => 'Tidak ada baris pegawai valid di berkas Excel/CSV SIMTEPA. Pastikan terdapat kolom "Nama" dan "Jabatan".');
    }

    return array(
        'status'  => 'ok',
        'items'   => $items,
        'message' => 'Berhasil membaca ' . count($items) . ' data pegawai dari berkas Excel/CSV SIMTEPA.',
    );
}

function pa_portal_upsert_simtepa_records(array $items, string $source = 'simtepa', bool $replaceOldSync = true): int {
    if (empty($items)) {
        return 0;
    }
    pa_portal_records_ensure_table();
    global $wpdb;
    $rTable = pa_portal_records_table();
    $nowSql = current_time('mysql');

    // Bersihkan data pegawai contoh bawaan (Ahmad Contoh / Siti Amanah / Budi Santoso) saat sinkronisasi berhasil.
    $wpdb->query(
        "DELETE FROM `{$rTable}` WHERE record_type = 'pegawai' AND (title LIKE '%Ahmad Contoh%' OR title LIKE '%Siti Amanah%' OR meta_json LIKE '%19700101 199503 1 001%' OR meta_json LIKE '%19720512 199803 2 002%' OR meta_json LIKE '%19750817 200003 1 003%')"
    );
    if ($replaceOldSync) {
        $wpdb->query($wpdb->prepare(
            "DELETE FROM `{$rTable}` WHERE record_type = 'pegawai' AND meta_json LIKE %s",
            '%"source":"' . $wpdb->esc_like($source) . '"%'
        ));
    }

    $groupRank = array(
        'Pimpinan'        => 10,
        'Hakim'           => 20,
        'Kepaniteraan'    => 30,
        'Kesekretariatan' => 40,
        'Fungsional'      => 45,
        'Pelaksana'       => 50,
        'PPNPN'           => 60,
    );

    $saved = 0;
    foreach ($items as $idx => $it) {
        $meta           = is_array($it['meta'] ?? null) ? $it['meta'] : array();
        $meta['source'] = $source;
        $grp            = (string) ($it['category'] ?? 'Kesekretariatan');
        $subLow         = strtolower((string) ($it['subtitle'] ?? ''));
        $subOffset      = 50;
        if (preg_match('/^ketua\b|ketua\s+pengadilan/i', $subLow)) {
            $subOffset = 1;
        } elseif (strpos($subLow, 'wakil ketua') !== false) {
            $subOffset = 2;
        } elseif (strpos($subLow, 'panitera muda') !== false) {
            $subOffset = 12;
        } elseif (strpos($subLow, 'panitera pengganti') !== false) {
            $subOffset = 18;
        } elseif (preg_match('/^panitera\b/i', $subLow)) {
            $subOffset = 10;
        } elseif (preg_match('/^sekretaris\b/i', $subLow)) {
            $subOffset = 10;
        } elseif (strpos($subLow, 'kasubbag') !== false || strpos($subLow, 'kepala sub') !== false) {
            $subOffset = 15;
        }
        $sort  = (int) ($groupRank[$grp] ?? 60) * 100 + $subOffset * 10 + min(9, $idx);
        $title = (string) ($it['title'] ?? '');
        $nip   = (string) ($meta['nip'] ?? '');

        $existingId = 0;
        if (!$replaceOldSync) {
            if ($nip !== '') {
                $existingId = (int) $wpdb->get_var($wpdb->prepare(
                    "SELECT id FROM `{$rTable}` WHERE record_type = 'pegawai' AND meta_json LIKE %s LIMIT 1",
                    '%"nip":"' . $wpdb->esc_like($nip) . '"%'
                ));
            }
            if ($existingId <= 0) {
                $existingId = (int) $wpdb->get_var($wpdb->prepare(
                    "SELECT id FROM `{$rTable}` WHERE record_type = 'pegawai' AND title = %s LIMIT 1",
                    $title
                ));
            }
        }

        $photoRemote = trim((string) ($meta['photo'] ?? ''));
        if ($photoRemote !== '' && preg_match('#^https?://#i', $photoRemote)) {
            $meta['photo_remote'] = $photoRemote;
            if (function_exists('pa_sinova_optimize_remote_official_image_url')) {
                $localPhoto = pa_sinova_optimize_remote_official_image_url($photoRemote, 260, 82, true, 120);
                if ($localPhoto !== '' && strpos($localPhoto, '/cache/pa-img/') !== false) {
                    $meta['photo_local'] = $localPhoto;
                    $meta['photo']       = $localPhoto;
                }
            }
        }

        $rowPayload = array(
            'record_type' => 'pegawai',
            'title'       => $title,
            'subtitle'    => (string) ($it['subtitle'] ?? 'Aparatur Pengadilan'),
            'category'    => $grp,
            'event_date'  => wp_date('Y-m-d'),
            'meta_json'   => wp_json_encode($meta) ?: '{}',
            'sort_order'  => $sort,
            'status'      => 'published',
            'updated_at'  => $nowSql,
        );

        if ($existingId > 0) {
            $wpdb->update($rTable, $rowPayload, array('id' => $existingId));
            $saved++;
        } elseif ($wpdb->insert($rTable, $rowPayload)) {
            $saved++;
        }
    }

    if (function_exists('pa_sinova_purge_html_cache_files')) {
        pa_sinova_purge_html_cache_files();
    } elseif (function_exists('pa_home_page_cache_mark_stale')) {
        pa_home_page_cache_mark_stale();
    }
    return $saved;
}

function pa_portal_get_simtepa_sync_status(): array {
    $st = get_option('pa_simtepa_sync_status', array());
    return is_array($st) ? $st : array();
}

function pa_portal_sync_simtepa_remote(bool $manual = false): array {
    $cfg      = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $rawList  = array();
    $multiRaw = trim((string) ($cfg['simtepa_urls'] ?? ''));
    if ($multiRaw !== '') {
        foreach (preg_split('/[\r\n]+/', $multiRaw) ?: array() as $ln) {
            $nu = pa_portal_simtepa_normalize_url((string) $ln);
            if ($nu !== '') {
                $rawList[] = $nu;
            }
        }
    }
    $singleRaw = trim((string) ($cfg['simtepa_url'] ?? ''));
    if ($singleRaw !== '') {
        $nu = pa_portal_simtepa_normalize_url($singleRaw);
        if ($nu !== '') {
            $rawList[] = $nu;
        }
    }
    $urls     = array_values(array_unique($rawList));
    $url      = $urls[0] ?? '';
    $token    = trim((string) ($cfg['simtepa_token'] ?? ''));
    $nowLabel = function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d-m-Y H:i') : (wp_date('d-m-Y H:i') . ' WIB');

    if (empty($urls)) {
        $payload = array(
            'status'     => 'unconfigured',
            'count'      => 0,
            'source_url' => '',
            'synced_at'  => $nowLabel,
            'timestamp'  => time(),
            'message'    => 'Tautan SIMTEPA/SIKEP belum diisi. Tempel URL /share/.../json/... SIMTEPA, gunakan Impor CSV, atau isi secara manual.',
        );
        update_option('pa_simtepa_sync_status', $payload, false);
        return $payload;
    }

    $headers = array(
        'Accept' => 'application/json, text/html;q=0.9',
    );
    if ($token !== '') {
        $headers['Authorization'] = 'Bearer ' . $token;
        $headers['token']         = $token;
    }

    $mergedItems = array();
    $seenKeys    = array();
    $urlErrors   = array();
    $lastStatus  = 'error';
    foreach ($urls as $uIdx => $targetUrl) {
        if (preg_match('#/share/(struktur_organisasi|statistik_ttntt)/#i', $targetUrl, $wrongEp)) {
            $epKind = strtolower((string) ($wrongEp[1] ?? ''));
            $urlErrors[] = ($epKind === 'struktur_organisasi')
                ? 'Tautan /share/struktur_organisasi/ digunakan pada tab Struktur Organisasi -> Mode Sinkron SIMTEPA, bukan di daftar Pegawai JSON.'
                : 'Tautan /share/statistik_ttntt/ digunakan pada kolom Tautan Statistik Pegawai SIMTEPA di bawah, bukan di daftar Pegawai JSON.';
            continue;
        }
        if ($uIdx > 0) {
            usleep(250000);
        }
        $res = pa_portal_ssrf_safe_get($targetUrl, array('mahkamahagung.go.id', 'badilag.net', 'go.id'), 15, $headers);
        if (empty($res['ok'])) {
            $retryCode = (int) ($res['code'] ?? 0);
            $retryErr  = (string) ($res['error'] ?? '');
            if ($retryCode >= 500 || preg_match('/cURL error 28|timed?\s*out/i', $retryErr)) {
                usleep(600000);
                $res = pa_portal_ssrf_safe_get($targetUrl, array('mahkamahagung.go.id', 'badilag.net', 'go.id'), 15, $headers);
            }
        }
        if (empty($res['ok'])) {
            $code   = (int) ($res['code'] ?? 0);
            $rawErr = (string) ($res['error'] ?? 'Gagal menghubungi endpoint SIMTEPA.');
            if (preg_match('/cURL error 60|SSL certificate|certificate has expired|unable to get local issuer/i', $rawErr)) {
                $lastStatus  = 'ssl_error';
                $errHost     = (string) parse_url($targetUrl, PHP_URL_HOST) ?: 'simtepa.mahkamahagung.go.id';
                $urlErrors[] = 'Verifikasi TLS server (' . $errHost . ') gagal di lingkungan PHP/WordPress ini (' . $rawErr . ') — bukan dari isi website. Perbarui sertifikat CA WordPress (wp-includes/certificates/ca-bundle.crt) atau gunakan Impor JSON/CSV/Excel SIMTEPA.';
            } else {
                if ($code === 401 || $code === 403) {
                    $lastStatus = 'auth_required';
                }
                $urlErrors[] = $rawErr;
            }
            continue;
        }
        $parsed = pa_portal_parse_simtepa_payload((string) $res['body'], $targetUrl, 200);
        if (($parsed['status'] ?? '') === 'ok' && !empty($parsed['items'])) {
            foreach ($parsed['items'] as $it) {
                $dk = strtolower((!empty($it['meta']['nip']) ? (string) $it['meta']['nip'] : ($it['title'] . '|' . $it['subtitle'])));
                if (isset($seenKeys[$dk])) {
                    continue;
                }
                $seenKeys[$dk] = true;
                $mergedItems[] = $it;
            }
        } else {
            $lastStatus  = (string) ($parsed['status'] ?? 'error');
            $urlErrors[] = (string) ($parsed['message'] ?? 'Format SIMTEPA tidak dikenali.');
        }
    }

    if (!empty($mergedItems)) {
        $saved = pa_portal_upsert_simtepa_records($mergedItems, 'simtepa', empty($urlErrors));
        // Opsional: sinkronkan Ketua PA ke blok Sambutan Beranda bila diaktifkan
        if (($cfg['simtepa_sync_leader'] ?? '0') === '1' && is_array($cfg)) {
            $ketuaRow = null;
            foreach ($mergedItems as $mi) {
                $sub = strtolower((string) ($mi['subtitle'] ?? ''));
                if ($sub === 'ketua' || preg_match('/^ketua(?:\s+pengadilan)?$/i', trim((string) ($mi['subtitle'] ?? '')))) {
                    $ketuaRow = $mi;
                    break;
                }
            }
            if ($ketuaRow === null && count($mergedItems) === 1) {
                $ketuaRow = $mergedItems[0];
            }
            if (is_array($ketuaRow)) {
                $stored = get_option('pa_sinova_starter_settings', array());
                if (!is_array($stored)) {
                    $stored = array();
                }
                $stored['leader_name'] = (string) $ketuaRow['title'];
                $satkerName = trim((string) ($ketuaRow['meta']['satker'] ?? ($cfg['satker_name'] ?? '')));
                $roleStr    = trim((string) ($ketuaRow['subtitle'] ?? 'Ketua'));
                $stored['leader_title'] = (stripos($roleStr, 'pengadilan') === false && $satkerName !== '')
                    ? ($roleStr . ' ' . $satkerName)
                    : $roleStr;
                if (!empty($ketuaRow['meta']['photo'])) {
                    $stored['leader_photo_url'] = (string) $ketuaRow['meta']['photo'];
                }
                update_option('pa_sinova_starter_settings', $stored, false);
            }
        }
        $msg = "Berhasil menyinkronkan {$saved} profil pejabat & pegawai dari SIMTEPA" . (count($urls) > 1 ? ' (' . count($urls) . ' tautan)' : '') . '.';
        if (!empty($urlErrors)) {
            $msg .= ' Sebagian tautan dilewati: ' . implode('; ', array_slice($urlErrors, 0, 2));
        }
        $payload = array(
            'status'     => 'ok',
            'count'      => $saved,
            'source_url' => $url,
            'synced_at'  => $nowLabel,
            'timestamp'  => time(),
            'message'    => $msg,
        );
        update_option('pa_simtepa_sync_status', $payload, false);
        set_transient('pa_simtepa_sync_fresh', 1, DAY_IN_SECONDS);
        return $payload;
    }

    $payload = array(
        'status'     => $lastStatus,
        'count'      => 0,
        'source_url' => $url,
        'synced_at'  => $nowLabel,
        'timestamp'  => time(),
        'message'    => !empty($urlErrors) ? implode(' · ', array_slice($urlErrors, 0, 2)) : 'Gagal memproses data SIMTEPA (entri lama dipertahankan).',
    );
    update_option('pa_simtepa_sync_status', $payload, false);
    set_transient('pa_simtepa_sync_fresh', 1, $manual ? 300 : HOUR_IN_SECONDS * 6);
    return $payload;
}

add_action('pa_simtepa_cron_sync', static function () {
    $cfg = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $hasUrls = trim((string) ($cfg['simtepa_urls'] ?? '')) !== '' || trim((string) ($cfg['simtepa_url'] ?? '')) !== '';
    if (($cfg['simtepa_autosync'] ?? '1') === '0' || !$hasUrls) {
        return;
    }
    pa_portal_sync_simtepa_remote(false);
});

function pa_portal_maybe_schedule_simtepa_sync(): void {
    $cfg     = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $hasUrls = trim((string) ($cfg['simtepa_urls'] ?? '')) !== '' || trim((string) ($cfg['simtepa_url'] ?? '')) !== '';
    $on      = (($cfg['simtepa_autosync'] ?? '1') !== '0') && $hasUrls;
    $nxt     = wp_next_scheduled('pa_simtepa_cron_sync');
    if (!$on) {
        if ($nxt) {
            wp_unschedule_event($nxt, 'pa_simtepa_cron_sync');
        }
        return;
    }
    if (!$nxt) {
        wp_schedule_event(time() + 300, 'daily', 'pa_simtepa_cron_sync');
    }
}
add_action('init', static function () {
    if (wp_doing_ajax()) {
        return;
    }
    if (!is_admin() && get_transient('pa_sinova_cron_checked_v31')) {
        return;
    }
    pa_portal_maybe_schedule_simtepa_sync();
}, 31);

add_shortcode('pa_pegawai_grid', static function ($atts = array()) {
    $cfgAtts = shortcode_atts(array('view' => 'grid'), is_array($atts) ? $atts : array(), 'pa_pegawai_grid');
    if ($cfgAtts['view'] === 'coverflow' && function_exists('pa_sinova_render_pimpinan_coverflow')) {
        return pa_sinova_render_pimpinan_coverflow(array(
            'source' => 'pegawai',
            'title'  => 'Profil Pejabat & Pegawai',
            'limit'  => 15,
        ));
    }
    $rows        = pa_portal_get_records('pegawai', 250);
    $gCfg        = pa_portal_pegawai_group_config();
    $fCfg        = pa_portal_pegawai_field_visibility_config();
    $fVis        = $fCfg['visible_map'];
    $canonGroups = $gCfg['canonical'];
    $visMap      = $gCfg['visible_map'];
    $grpLabels   = $gCfg['labels'];
    $groupCounts = array('Semua' => 0);
    foreach ($canonGroups as $cg) {
        $groupCounts[$cg] = 0;
    }
    $visibleRows = array();
    $hasSimtepa  = false;
    foreach ($rows as $r) {
        $rawCat   = trim((string) ($r['category'] ?? ''));
        $roleTxt  = trim((string) ($r['subtitle'] ?? ''));
        $canonGrp = in_array($rawCat, $canonGroups, true)
            ? $rawCat
            : pa_portal_simtepa_infer_group($roleTxt, $rawCat);
        if (!isset($visMap[$canonGrp])) {
            continue;
        }
        $groupCounts['Semua']++;
        $groupCounts[$canonGrp]++;
        $m = json_decode((string) ($r['meta_json'] ?? ''), true);
        if (is_array($m) && in_array((string) ($m['source'] ?? ''), array('simtepa', 'simtepa_csv', 'simtepa_push'), true)) {
            $hasSimtepa = true;
        }
        $r['_canon_group'] = $canonGrp;
        $r['_disp_group']  = $grpLabels[$canonGrp] ?? $canonGrp;
        $visibleRows[]     = $r;
    }
    $renderTabs = array('Semua');
    foreach ($gCfg['visible'] as $vg) {
        if (!empty($gCfg['hide_empty']) && ($groupCounts[$vg] ?? 0) === 0) {
            continue;
        }
        $renderTabs[] = $vg;
    }
    ob_start();
    ?>
    <div class="pa-ops-wrap pa-pegawai-dir" id="pa-pegawai-board">
        <div class="pa-peg-toolbar">
            <div class="pa-ops-filter-tabs pa-peg-tabs" role="tablist" aria-label="Filter Kelompok Pegawai">
                <?php foreach ($renderTabs as $idx => $g) :
                    $tid     = 'pa-peg-tab-' . sanitize_key($g);
                    $cnt     = (int) ($groupCounts[$g] ?? 0);
                    $tabText = ($g === 'Semua') ? 'Semua' : ($grpLabels[$g] ?? $g);
                ?>
                    <button type="button" role="tab" id="<?php echo esc_attr($tid); ?>" aria-selected="<?php echo $idx === 0 ? 'true' : 'false'; ?>" tabindex="<?php echo $idx === 0 ? '0' : '-1'; ?>" class="pa-ops-tab<?php echo $idx === 0 ? ' is-active' : ''; ?>" data-pegawai-filter="<?php echo esc_attr($g); ?>" data-pegawai-label="<?php echo esc_attr($tabText); ?>">
                        <span><?php echo esc_html($tabText); ?></span>
                        <span class="pa-peg-tab-cnt"><?php echo $cnt; ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
            <div class="pa-peg-tools-right">
                <?php
                $searchPlaceholder = !empty($fVis['nip'])
                    ? 'Cari nama, jabatan, atau NIP...'
                    : (!empty($fVis['gol']) ? 'Cari nama, jabatan, atau pangkat...' : 'Cari nama atau jabatan pegawai...');
                $searchAriaLabel = !empty($fVis['nip'])
                    ? 'Cari nama, jabatan, NIP, atau pangkat pegawai'
                    : (!empty($fVis['gol']) ? 'Cari nama, jabatan, atau pangkat pegawai' : 'Cari nama atau jabatan pegawai');
                ?>
                <input type="search" id="pa-pegawai-search" class="pa-ops-search pa-peg-search" aria-label="<?php echo esc_attr($searchAriaLabel); ?>" placeholder="<?php echo esc_attr($searchPlaceholder); ?>">
                <?php if ($hasSimtepa) : ?>
                    <span class="pa-ops-badge pa-peg-sync-badge">Tersinkron SIMTEPA</span>
                <?php endif; ?>
            </div>
        </div>
        <p id="pa-pegawai-status" class="screen-reader-text" aria-live="polite"></p>
        <div class="pa-pegawai-grid" role="tabpanel">
            <?php foreach ($visibleRows as $r) :
                $meta = json_decode((string) ($r['meta_json'] ?? ''), true);
                if (!is_array($meta)) {
                    $meta = array();
                }
                $name      = trim((string) ($r['title'] ?? ''));
                $role      = trim((string) ($r['subtitle'] ?? ''));
                $group     = (string) ($r['_canon_group'] ?? 'Aparatur');
                $dispGroup = (string) ($r['_disp_group'] ?? $group);
                $grpSlug   = sanitize_key($group);
                $initials  = function_exists('pa_sinova_build_pegawai_initials')
                    ? pa_sinova_build_pegawai_initials($name)
                    : strtoupper(substr((string) (($words = preg_split('/\s+/', trim((string) preg_replace('/^(?:(?:Prof\.|Dr\.|Dra\.|Drs\.|H\.|Hj\.|Ir\.|K\.H\.|K\.M\.)\s*)+/iu', '', $name))))[0] ?? 'P'), 0, 1) . substr((string) ($words[1] ?? ''), 0, 1));
                $photoLocal = esc_url_raw((string) ($meta['photo_local'] ?? ''), array('http', 'https'));
                $photoRaw   = esc_url_raw((string) ($meta['photo'] ?? ''), array('http', 'https'));
                $photoSrc   = $photoRaw !== '' ? $photoRaw : esc_url_raw((string) ($meta['photo_remote'] ?? ''), array('http', 'https'));
                if ($photoLocal !== '' && strpos($photoLocal, '/cache/pa-img/') !== false) {
                    $photo = $photoLocal;
                } elseif ($photoSrc !== '' && function_exists('pa_sinova_optimize_remote_official_image_url')) {
                    $photo = pa_sinova_optimize_remote_official_image_url($photoSrc, 260, 82, false);
                } else {
                    $photo = $photoSrc;
                }
                $photoFull = $photoSrc !== '' ? $photoSrc : $photo;
                $nip       = !empty($fVis['nip']) ? trim((string) ($meta['nip'] ?? '')) : '';
                $gol       = !empty($fVis['gol']) ? trim((string) ($meta['gol'] ?? '')) : '';
                $edu       = !empty($fVis['edu']) ? trim((string) ($meta['edu'] ?? '')) : '';
                $tmt       = !empty($fVis['tmt']) ? trim((string) ($meta['tmt'] ?? '')) : '';
                $searchHay = strtolower($name . ' ' . $role . ' ' . $group . ' ' . $dispGroup . ' ' . $nip . ' ' . $gol . ' ' . $edu);
            ?>
                <article class="pa-pegawai-card" data-group="<?php echo esc_attr($group); ?>" data-grp-key="<?php echo esc_attr($grpSlug); ?>" data-search="<?php echo esc_attr($searchHay); ?>">
                    <header class="pa-peg-head">
                        <div class="pa-pegawai-avatar">
                            <?php if ($photo !== '') : ?>
                                <img src="<?php echo esc_url($photo); ?>" alt="<?php echo esc_attr($name); ?>" width="64" height="64" loading="lazy" decoding="async">
                            <?php else : ?>
                                <span aria-hidden="true"><?php echo esc_html($initials ?: 'PA'); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="pa-pegawai-info">
                            <span class="pa-pegawai-cat is-grp-<?php echo esc_attr($grpSlug); ?>"><?php echo esc_html($dispGroup); ?></span>
                            <h3><?php echo esc_html($name); ?></h3>
                            <p class="pa-pegawai-role"><?php echo esc_html($role ?: 'Aparatur Pengadilan'); ?></p>
                        </div>
                    </header>
                    <?php $lhkpnArr = (!empty($fVis['lhkpn']) && is_array($meta['lhkpn'] ?? null)) ? $meta['lhkpn'] : array(); ?>
                    <dl class="pa-peg-meta">
                        <?php if ($nip !== '') : ?>
                            <div class="pa-peg-meta-row"><dt>NIP</dt><dd class="pa-peg-nip"><?php echo esc_html($nip); ?></dd></div>
                        <?php endif; ?>
                        <?php if ($gol !== '') : ?>
                            <div class="pa-peg-meta-row"><dt>Pangkat / Gol.</dt><dd><?php echo esc_html($gol); ?></dd></div>
                        <?php endif; ?>
                        <?php if ($tmt !== '') : ?>
                            <div class="pa-peg-meta-row"><dt>TMT Jabatan</dt><dd><?php echo esc_html($tmt); ?></dd></div>
                        <?php endif; ?>
                        <?php if ($edu !== '') : ?>
                            <div class="pa-peg-meta-row"><dt>Pendidikan</dt><dd><?php echo esc_html($edu); ?></dd></div>
                        <?php endif; ?>
                        <?php if (!empty($lhkpnArr)) : ?>
                            <div class="pa-peg-meta-row"><dt>Kepatuhan LHKPN</dt><dd><span class="pa-peg-lhkpn-pill">Terlapor (<?php echo count($lhkpnArr); ?> berkas)</span></dd></div>
                        <?php endif; ?>
                        <?php if ($nip === '' && $gol === '' && $edu === '' && $tmt === '' && empty($lhkpnArr)) : ?>
                            <div class="pa-peg-meta-row"><dt>Unit Kerja</dt><dd><?php echo esc_html($dispGroup); ?></dd></div>
                        <?php endif; ?>
                    </dl>
                    <footer class="pa-peg-foot">
                        <?php
                        $detailPayload = pa_portal_pegawai_filter_public_detail(array(
                            'name'         => $name,
                            'role'         => $role,
                            'group'        => $dispGroup,
                            'photo'        => $photo,
                            'photo_full'   => $photoFull,
                            'init'         => $initials ?: 'PA',
                            'nip'          => $nip,
                            'gol'          => $gol,
                            'tmt'          => $tmt,
                            'edu'          => $edu,
                            'satker'       => (string) ($meta['satker'] ?? ''),
                            'tempat_lahir' => (string) ($meta['tempat_lahir'] ?? ''),
                            'tgl_lahir'    => (string) ($meta['tgl_lahir'] ?? ''),
                            'lhkpn'        => $lhkpnArr,
                            'r_edu'        => (string) ($meta['riwayat_pendidikan'] ?? ''),
                            'r_jab'        => (string) ($meta['riwayat_jabatan'] ?? ''),
                        ), $fCfg);
                        ?>
                        <button type="button" class="pa-peg-detail-btn" data-peg-detail="<?php echo esc_attr(wp_json_encode($detailPayload) ?: '{}'); ?>">Lihat Profil &amp; Riwayat<span class="screen-reader-text"> <?php echo esc_html($name); ?></span> <span aria-hidden="true">→</span></button>
                    </footer>
                </article>
            <?php endforeach; ?>
        </div>
        <p id="pa-pegawai-empty" class="pa-peg-empty" hidden>Tidak ada profil pejabat atau pegawai yang sesuai dengan filter atau pencarian Anda.</p>
        <?php
        if (function_exists('pa_sinova_maybe_render_pegawai_dialog_once')) {
            echo pa_sinova_maybe_render_pegawai_dialog_once();
        } else {
            ?>
            <dialog id="pa-pegawai-dlg" class="pa-peg-dlg" closedby="any" aria-labelledby="pa-peg-dlg-name">
                <div class="pa-peg-dlg-head">
                    <h1 id="pa-peg-dlg-name">Profil Pejabat / Pegawai</h1>
                    <form method="dialog"><button type="submit" class="pa-peg-dlg-close" aria-label="Tutup profil">✕</button></form>
                </div>
                <div class="pa-peg-dlg-body" id="pa-peg-dlg-body"></div>
            </dialog>
            <?php
        }
        ?>
    </div>
    <?php
    return (string) ob_get_clean();
});

function pa_portal_fetch_sipp_hearings_today(): array {
    if (!defined('PA_SIPP_DB_HOST') || !defined('PA_SIPP_DB_NAME') || !defined('PA_SIPP_DB_USER')) {
        return array();
    }
    $cached = get_transient('pa_sipp_hearings_today');
    if (is_array($cached)) {
        return $cached;
    }
    $out = array();
    try {
        if (!class_exists('mysqli')) {
            return array();
        }
        $conn = @mysqli_init();
        if ($conn) {
            @mysqli_options($conn, MYSQLI_OPT_CONNECT_TIMEOUT, 3);
            $ok = @mysqli_real_connect(
                $conn,
                (string) PA_SIPP_DB_HOST,
                (string) PA_SIPP_DB_USER,
                defined('PA_SIPP_DB_PASS') ? (string) PA_SIPP_DB_PASS : '',
                (string) PA_SIPP_DB_NAME,
                defined('PA_SIPP_DB_PORT') ? (int) PA_SIPP_DB_PORT : 3306
            );
            if ($ok) {
                $today = wp_date('Y-m-d');
                $stmt  = @mysqli_prepare(
                    $conn,
                    "SELECT DATE_FORMAT(j.jam_sidang, '%H:%i') AS jam, p.nomor_perkara AS nomor, j.agenda AS agenda, j.ruangan AS ruang FROM perkara_jadwal_sidang j JOIN perkara p ON p.perkara_id = j.perkara_id WHERE j.tanggal_sidang = ? ORDER BY j.jam_sidang ASC LIMIT 120"
                );
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 's', $today);
                    if (@mysqli_stmt_execute($stmt)) {
                        $res    = mysqli_stmt_get_result($stmt);
                        $tzZone = function_exists('pa_sinova_timezone_info') ? (string) (pa_sinova_timezone_info()['zone'] ?? 'WIB') : 'WIB';
                        while ($res && ($row = mysqli_fetch_assoc($res))) {
                            $out[] = array(
                                'title'      => (string) ($row['nomor'] ?? ''),
                                'subtitle'   => (string) ($row['agenda'] ?? ''),
                                'category'   => (string) ($row['ruang'] ?? '-'),
                                'event_date' => $today,
                                'jam'        => ((string) ($row['jam'] ?? '')) . ' ' . $tzZone,
                            );
                        }
                    }
                    mysqli_stmt_close($stmt);
                }
                mysqli_close($conn);
            }
        }
    } catch (\Throwable $e) {
        $out = array();
    }
    set_transient('pa_sipp_hearings_today', $out, 300);
    return $out;
}

// ============================================================================
// 2B. AUTO-SYNC JADWAL SIDANG DARI URL PUBLIK SIPP WEB (list_jadwal_sidang)
// ============================================================================

function pa_portal_sipp_resolve_schedule_urls(string $overrideUrl = ''): array {
    $cfg    = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $rawUrl = trim($overrideUrl !== '' ? $overrideUrl : (string) ($cfg['sipp_url'] ?? ''));
    if ($rawUrl === '') {
        return array(
            'valid'       => false,
            'base_url'    => '',
            'primary_url' => '',
            'candidates'  => array(),
            'reason'      => 'URL SIPP Satker belum diisi di menu Identitas & Seeder.',
        );
    }

    $parts  = parse_url($rawUrl);
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host   = strtolower((string) ($parts['host'] ?? ''));
    if (!in_array($scheme, array('http', 'https'), true) || $host === '') {
        return array(
            'valid'       => false,
            'base_url'    => '',
            'primary_url' => '',
            'candidates'  => array(),
            'reason'      => 'Format URL SIPP tidak valid. Gunakan format https://sipp.pa-satker.go.id/.',
        );
    }
    if (stripos($host, 'pa-contoh') !== false || stripos($host, 'example.') !== false) {
        return array(
            'valid'       => false,
            'base_url'    => $scheme . '://' . $host,
            'primary_url' => $scheme . '://' . $host . '/list_jadwal_sidang',
            'candidates'  => array(),
            'reason'      => 'URL SIPP masih memakai contoh (pa-contoh.go.id). Lengkapi URL SIPP resmi satker di Identitas & Seeder.',
        );
    }

    $port     = !empty($parts['port']) ? ':' . (int) $parts['port'] : '';
    $path     = trim((string) ($parts['path'] ?? ''), '/');
    $basePath = '';
    if ($path !== '') {
        $cleanPath = preg_replace('#/(?:index\.php/)?(?:list_jadwal_sidang|jadwal_sidang|list_perkara|Slide_sidang|slide_sidang)(?:/.*)?$#i', '', '/' . $path);
        $cleanPath = preg_replace('#^/(?:index\.php/)?(?:list_jadwal_sidang|jadwal_sidang|list_perkara|Slide_sidang|slide_sidang)(?:/.*)?$#i', '', (string) $cleanPath);
        $basePath  = rtrim((string) $cleanPath, '/');
    }
    $origin = $scheme . '://' . $host . $port . $basePath;

    $candidates = array();
    if (preg_match('#(?:list_jadwal_sidang|jadwal_sidang)#i', $rawUrl)) {
        $candidates[] = $rawUrl;
    }
    $candidates[] = $origin . '/list_jadwal_sidang';
    $candidates[] = $origin . '/jadwal_sidang';
    $candidates[] = $origin . '/index.php/list_jadwal_sidang';
    $candidates   = array_values(array_unique($candidates));

    return array(
        'valid'       => true,
        'base_url'    => $origin,
        'primary_url' => $candidates[0],
        'candidates'  => $candidates,
        'reason'      => '',
    );
}

function pa_portal_parse_id_schedule_date(string $raw): string {
    $clean = trim(preg_replace('/\s+/', ' ', $raw));
    if ($clean === '') {
        return wp_date('Y-m-d');
    }
    if (preg_match('/\b(20\d{2})[-\/.](\d{1,2})[-\/.](\d{1,2})\b/', $clean, $m)) {
        return sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
    }
    if (preg_match('/\b(\d{1,2})[-\/.](\d{1,2})[-\/.](20\d{2})\b/', $clean, $m)) {
        return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
    }
    $months = array(
        'jan' => 1, 'januari' => 1, 'january' => 1,
        'feb' => 2, 'februari' => 2, 'february' => 2,
        'mar' => 3, 'maret' => 3, 'march' => 3,
        'apr' => 4, 'april' => 4,
        'mei' => 5, 'may' => 5,
        'jun' => 6, 'juni' => 6, 'june' => 6,
        'jul' => 7, 'juli' => 7, 'july' => 7,
        'agu' => 8, 'agt' => 8, 'agustus' => 8, 'aug' => 8, 'august' => 8,
        'sep' => 9, 'sept' => 9, 'september' => 9,
        'okt' => 10, 'oktober' => 10, 'oct' => 10, 'october' => 10,
        'nov' => 11, 'nop' => 11, 'november' => 11,
        'des' => 12, 'desember' => 12, 'dec' => 12, 'december' => 12,
    );
    if (preg_match('/\b(\d{1,2})\s+([A-Za-z]{3,10})\.?\s+(20\d{2})\b/', $clean, $m)) {
        $monKey = strtolower($m[2]);
        if (isset($months[$monKey])) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], $months[$monKey], (int) $m[1]);
        }
    }
    return wp_date('Y-m-d');
}

function pa_portal_parse_sipp_web_html(string $html, string $baseUrl = '', int $limit = 120): array {
    $raw = trim($html);
    if ($raw === '') {
        return array('status' => 'error', 'items' => array(), 'message' => 'Respons HTML dari SIPP Web kosong.');
    }

    // Deteksi halus halaman tantangan Cloudflare / WAF (tidak mencoba melewati proteksi).
    $isChallenge = (
        stripos($raw, 'cf-browser-verification') !== false ||
        stripos($raw, 'challenges.cloudflare.com') !== false ||
        stripos($raw, '__cf_chl_') !== false ||
        (stripos($raw, '<title>Just a moment') !== false && stripos($raw, 'nomor perkara') === false) ||
        (stripos($raw, 'Attention Required! | Cloudflare') !== false && stripos($raw, 'nomor perkara') === false)
    );
    if ($isChallenge) {
        return array(
            'status'  => 'blocked',
            'items'   => array(),
            'message' => 'SIPP Web dilindungi verifikasi Cloudflare/WAF terhadap akses server hosting. Gunakan Push API SIPP atau Input Manual (fallback).',
        );
    }

    $tables = pa_portal_extract_html_tables($raw, false);
    if (empty($tables)) {
        return array(
            'status'  => 'error',
            'items'   => array(),
            'message' => 'Tabel jadwal sidang tidak ditemukan pada halaman SIPP Web (kemungkinan dirender via JavaScript/AJAX atau halaman berbeda).',
        );
    }

    $items          = array();
    $seen           = array();
    $foundSchedule  = false;
    $emptyConfirmed = false;
    $baseParts      = $baseUrl !== '' ? parse_url($baseUrl) : array();
    $origin         = (!empty($baseParts['scheme']) && !empty($baseParts['host']))
        ? $baseParts['scheme'] . '://' . $baseParts['host'] . (!empty($baseParts['port']) ? ':' . $baseParts['port'] : '')
        : '';

    foreach ($tables as $tblRows) {
        if (empty($tblRows)) {
            continue;
        }

        $colMap    = array();
        $headerIdx = -1;
        $hdrCheck  = min(3, count($tblRows));
        for ($ri = 0; $ri < $hdrCheck; $ri++) {
            $cells = $tblRows[$ri]['cells'] ?? array();
            if (count($cells) < 3) {
                continue;
            }
            $tmpMap = array();
            foreach ($cells as $ci => $cObj) {
                $hTxt = strtolower((string) ($cObj['text'] ?? ''));
                if (preg_match('/nomor\s*perkara|no\.?\s*perkara/', $hTxt)) {
                    $tmpMap['nomor'] = $ci;
                } elseif (preg_match('/tanggal|tgl\.?\s*sidang/', $hTxt)) {
                    $tmpMap['tanggal'] = $ci;
                } elseif (preg_match('/\bjam\b|waktu|pukul/', $hTxt)) {
                    $tmpMap['jam'] = $ci;
                } elseif (preg_match('/ruang|ruangan/', $hTxt)) {
                    $tmpMap['ruang'] = $ci;
                } elseif (preg_match('/agenda|acara|tahapan/', $hTxt)) {
                    $tmpMap['agenda'] = $ci;
                } elseif (preg_match('/keliling/', $hTxt)) {
                    $tmpMap['keliling'] = $ci;
                }
            }
            if (isset($tmpMap['nomor']) && (isset($tmpMap['agenda']) || isset($tmpMap['ruang']) || isset($tmpMap['tanggal']))) {
                $colMap        = $tmpMap;
                $headerIdx     = $ri;
                $foundSchedule = true;
                break;
            }
        }

        $startRow = ($headerIdx >= 0) ? ($headerIdx + 1) : 0;
        $rowCount = count($tblRows);
        for ($ri = $startRow; $ri < $rowCount; $ri++) {
            $trRow  = $tblRows[$ri];
            $tdOnly = array_values(array_filter((array) ($trRow['cells'] ?? array()), static fn (array $c): bool => ($c['tag'] ?? 'td') === 'td'));
            if (empty($tdOnly)) {
                continue;
            }
            if (count($tdOnly) === 1) {
                $onlyTxt = strtolower((string) ($tdOnly[0]['text'] ?? ''));
                if ($foundSchedule && preg_match('/tidak ada|kosong|belum ada|tidak ditemukan|no data/', $onlyTxt)) {
                    $emptyConfirmed = true;
                }
                continue;
            }

            $vals = array();
            foreach ($tdOnly as $ci => $cObj) {
                $vals[$ci] = (string) ($cObj['text'] ?? '');
            }

            $nomor   = '';
            $tanggal = '';
            $jam     = '';
            $ruang   = '';
            $agenda  = '';
            $kelil   = '';

            if (!empty($colMap)) {
                $nomor   = (string) ($vals[$colMap['nomor'] ?? -1] ?? '');
                $tanggal = (string) ($vals[$colMap['tanggal'] ?? -1] ?? '');
                $jam     = (string) ($vals[$colMap['jam'] ?? -1] ?? '');
                $ruang   = (string) ($vals[$colMap['ruang'] ?? -1] ?? '');
                $agenda  = (string) ($vals[$colMap['agenda'] ?? -1] ?? '');
                $kelil   = (string) ($vals[$colMap['keliling'] ?? -1] ?? '');
            } else {
                // Fallback deteksi pola nomor perkara SIPP standar (mis. 123/Pdt.G/2026/PA.Smdg).
                $nIdx = -1;
                foreach ($vals as $ci => $v) {
                    if (preg_match('/\b\d{1,5}\/[A-Za-z.]+\/20\d{2}\/[A-Za-z0-9._-]+\b/', $v)) {
                        $nIdx  = $ci;
                        $nomor = $v;
                        break;
                    }
                }
                if ($nIdx < 0) {
                    continue;
                }
                $foundSchedule = true;
                if ($nIdx > 0) {
                    $tanggal = (string) ($vals[$nIdx - 1] ?? '');
                }
                $after = array_slice($vals, $nIdx + 1);
                foreach ($after as $av) {
                    $up = strtoupper($av);
                    if ($up === 'YA' || $up === 'TIDAK') {
                        $kelil = $up;
                    } elseif ($jam === '' && preg_match('/^\d{1,2}[:.]\d{2}(?:\s*WIB|WITA|WIT)?$/i', $av)) {
                        $jam = $av;
                    } elseif ($ruang === '' && preg_match('/ruang|sidang\s*\d|utama|mediasi|aula/i', $av)) {
                        $ruang = $av;
                    } elseif ($agenda === '' && $av !== '' && !preg_match('/^(?:detil|detail|lihat)$/i', $av)) {
                        $agenda = $av;
                    }
                }
            }

            $nomor = sanitize_text_field($nomor);
            if ($nomor === '' || strlen($nomor) < 5) {
                continue;
            }
            if (preg_match('/^(?:no\.?|nomor\s*perkara)$/i', $nomor)) {
                continue;
            }

            $tzZone    = function_exists('pa_sinova_timezone_info') ? (string) (pa_sinova_timezone_info()['zone'] ?? 'WIB') : 'WIB';
            $eventDate = pa_portal_parse_id_schedule_date($tanggal);
            if ($jam === '' && preg_match('/\b(\d{1,2}[:.]\d{2})\b/', $tanggal . ' ' . $agenda, $jm)) {
                $jam = $jm[1] . ' ' . $tzZone;
            }
            $jam = sanitize_text_field($jam !== '' ? $jam : ('09.00 ' . $tzZone));
            if ($jam !== '' && stripos($jam, 'WI') === false && preg_match('/\d{1,2}[:.]\d{2}/', $jam)) {
                $jam .= ' ' . $tzZone;
            }

            $agenda = sanitize_text_field($agenda !== '' ? $agenda : 'Persidangan');
            if (strtoupper(trim($kelil)) === 'YA' && stripos($agenda, 'keliling') === false) {
                $agenda .= ' · Sidang Keliling';
            }
            $ruang = sanitize_text_field($ruang !== '' ? $ruang : 'Ruang Sidang');

            // Ambil tautan detil perkara bila tersedia pada baris.
            $detailUrl = '';
            $links     = (array) ($trRow['links'] ?? array());
            if (!empty($links)) {
                $href = trim((string) end($links));
                if ($href !== '' && stripos($href, 'javascript:') !== 0 && $href !== '#') {
                    if (preg_match('#^https?://#i', $href)) {
                        $detailUrl = esc_url_raw($href);
                    } elseif (strpos($href, '/') === 0 && $origin !== '') {
                        $detailUrl = esc_url_raw($origin . $href);
                    } elseif ($baseUrl !== '') {
                        $detailUrl = esc_url_raw(rtrim($baseUrl, '/') . '/' . ltrim($href, '/'));
                    }
                }
            }

            $dedupKey = strtolower($nomor . '|' . $eventDate . '|' . $agenda);
            if (isset($seen[$dedupKey])) {
                continue;
            }
            $seen[$dedupKey] = true;

            $items[] = array(
                'title'      => $nomor,
                'subtitle'   => $agenda,
                'category'   => $ruang,
                'event_date' => $eventDate,
                'jam'        => $jam,
                'detail_url' => $detailUrl,
            );
            if (count($items) >= $limit) {
                break 2;
            }
        }
    }

    if (!empty($items)) {
        return array(
            'status'  => 'ok',
            'items'   => $items,
            'message' => 'Berhasil membaca ' . count($items) . ' agenda sidang dari SIPP Web.',
        );
    }

    if ($foundSchedule || $emptyConfirmed) {
        return array(
            'status'  => 'empty',
            'items'   => array(),
            'message' => 'SIPP Web terhubung, namun saat ini belum ada agenda sidang terjadwal pada tabel publik.',
        );
    }

    return array(
        'status'  => 'error',
        'items'   => array(),
        'message' => 'Halaman SIPP Web terbuka tetapi tabel jadwal sidang tidak dikenali (kemungkinan dimuat via AJAX atau tema kustom). Gunakan Push API SIPP atau Input Manual.',
    );
}

function pa_portal_get_sipp_web_sync_status(): array {
    $st = get_option('pa_sipp_web_sync_status', array());
    return is_array($st) ? $st : array();
}

function pa_portal_sync_sipp_web_schedule(bool $manual = false, string $overrideUrl = ''): array {
    $resolved = pa_portal_sipp_resolve_schedule_urls($overrideUrl);
    $tzZone   = function_exists('pa_sinova_timezone_info') ? (string) (pa_sinova_timezone_info()['zone'] ?? 'WIB') : 'WIB';
    $nowLabel = function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d-m-Y H:i') : (wp_date('d-m-Y H:i') . ' ' . $tzZone);

    if (empty($resolved['valid'])) {
        $payload = array(
            'status'     => 'unconfigured',
            'count'      => 0,
            'source_url' => (string) ($resolved['primary_url'] ?? ''),
            'synced_at'  => $nowLabel,
            'timestamp'  => time(),
            'message'    => (string) ($resolved['reason'] ?? 'URL SIPP Satker belum diatur.'),
        );
        update_option('pa_sipp_web_sync_status', $payload, false);
        set_transient('pa_sipp_web_sync_fresh', 1, 1800);
        return $payload;
    }

    $lastError  = '';
    $lastUrl    = (string) $resolved['primary_url'];
    $parsedBest = null;

    foreach ((array) $resolved['candidates'] as $candUrl) {
        $lastUrl = (string) $candUrl;
        $resp    = pa_portal_ssrf_safe_get($lastUrl, array('go.id', 'mahkamahagung.go.id'), 10);
        if (empty($resp['ok'])) {
            $err = (string) ($resp['error'] ?? 'Gagal menghubungi SIPP Web.');
            if (preg_match('/HTTP\s*(403|503|429)/', $err)) {
                $lastError = "Akses ke {$lastUrl} ditolak ({$err} — kemungkinan proteksi Cloudflare atau firewall IP server SIPP).";
            } else {
                $lastError = "Tidak dapat mengakses {$lastUrl} ({$err}).";
            }
            continue;
        }

        $parsed = pa_portal_parse_sipp_web_html((string) $resp['body'], (string) $resolved['base_url'], 120);
        if (($parsed['status'] ?? '') === 'ok') {
            $parsedBest = $parsed;
            break;
        }
        if (($parsed['status'] ?? '') === 'blocked') {
            $parsedBest = $parsed;
            break;
        }
        if (($parsed['status'] ?? '') === 'empty' && $parsedBest === null) {
            $parsedBest = $parsed;
        } else {
            $lastError = (string) ($parsed['message'] ?? $lastError);
        }
    }

    if ($parsedBest !== null && ($parsedBest['status'] ?? '') === 'ok') {
        pa_portal_records_ensure_table();
        global $wpdb;
        $rTable = pa_portal_records_table();
        $nowSql = current_time('mysql');

        // Ganti hanya entri hasil Auto-Sync SIPP Web & data contoh bawaan (PA.Cth); entri manual/Push SIPP tetap aman.
        $wpdb->query(
            "DELETE FROM `{$rTable}` WHERE record_type = 'jadwal' AND (meta_json LIKE '%\"source\":\"sipp_web\"%' OR title LIKE '%/PA.Cth%')"
        );

        $inserted = 0;
        $sort     = 1;
        foreach ((array) $parsedBest['items'] as $it) {
            $meta = array(
                'jam'    => (string) ($it['jam'] ?? ('09.00 ' . $tzZone)),
                'source' => 'sipp_web',
            );
            if (!empty($it['detail_url'])) {
                $meta['detail_url'] = (string) $it['detail_url'];
            }
            $ok = $wpdb->insert($rTable, array(
                'record_type' => 'jadwal',
                'title'       => (string) $it['title'],
                'subtitle'    => (string) $it['subtitle'],
                'category'    => (string) $it['category'],
                'event_date'  => (string) $it['event_date'],
                'meta_json'   => wp_json_encode($meta) ?: '{}',
                'sort_order'  => $sort++,
                'status'      => 'published',
                'updated_at'  => $nowSql,
            ));
            if ($ok) {
                $inserted++;
            }
        }

        delete_transient('pa_sipp_hearings_today');
        if (function_exists('pa_home_page_cache_mark_stale')) {
            pa_home_page_cache_mark_stale();
        }

        $payload = array(
            'status'     => 'ok',
            'count'      => $inserted,
            'source_url' => $lastUrl,
            'synced_at'  => $nowLabel,
            'timestamp'  => time(),
            'message'    => "Berhasil menyinkronkan {$inserted} jadwal sidang otomatis dari SIPP Web.",
        );
        update_option('pa_sipp_web_sync_status', $payload, false);
        set_transient('pa_sipp_web_sync_fresh', 1, 1800);
        return $payload;
    }

    if ($parsedBest !== null && in_array((string) ($parsedBest['status'] ?? ''), array('empty', 'blocked'), true)) {
        $payload = array(
            'status'     => (string) $parsedBest['status'],
            'count'      => 0,
            'source_url' => $lastUrl,
            'synced_at'  => $nowLabel,
            'timestamp'  => time(),
            'message'    => (string) $parsedBest['message'],
        );
        update_option('pa_sipp_web_sync_status', $payload, false);
        set_transient('pa_sipp_web_sync_fresh', 1, 1800);
        return $payload;
    }

    $payload = array(
        'status'     => 'error',
        'count'      => 0,
        'source_url' => $lastUrl,
        'synced_at'  => $nowLabel,
        'timestamp'  => time(),
        'message'    => $lastError !== '' ? $lastError : 'Gagal menarik jadwal sidang dari SIPP Web. Pastikan URL SIPP dapat diakses server hosting atau gunakan Input Manual (fallback).',
    );
    update_option('pa_sipp_web_sync_status', $payload, false);
    set_transient('pa_sipp_web_sync_fresh', 1, $manual ? 300 : 1800);
    return $payload;
}

add_filter('cron_schedules', static function ($schedules) {
    if (!is_array($schedules)) {
        $schedules = array();
    }
    if (!isset($schedules['pa_every_30min'])) {
        $schedules['pa_every_30min'] = array(
            'interval' => 1800,
            'display'  => 'Setiap 30 Menit (PA SINOVA SIPP Auto-Sync)',
        );
    }
    return $schedules;
});

add_action('pa_sipp_web_cron_sync', static function () {
    $cfg = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    if (($cfg['sipp_web_autosync'] ?? '1') === '0') {
        return;
    }
    pa_portal_sync_sipp_web_schedule(false);
});

function pa_portal_maybe_schedule_sipp_web_sync(): void {
    $cfg = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    if (($cfg['sipp_web_autosync'] ?? '1') === '0') {
        $next = wp_next_scheduled('pa_sipp_web_cron_sync');
        if ($next) {
            wp_unschedule_event($next, 'pa_sipp_web_cron_sync');
        }
        return;
    }
    $resolved = pa_portal_sipp_resolve_schedule_urls();
    if (empty($resolved['valid'])) {
        return;
    }
    if (!wp_next_scheduled('pa_sipp_web_cron_sync')) {
        wp_schedule_event(time() + 120, 'pa_every_30min', 'pa_sipp_web_cron_sync');
    }
    if (!get_transient('pa_sipp_web_sync_fresh') && !wp_next_scheduled('pa_sipp_web_single_sync')) {
        wp_schedule_single_event(time() + 5, 'pa_sipp_web_single_sync');
    }
}
add_action('pa_sipp_web_single_sync', static function () {
    $cfg = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    if (($cfg['sipp_web_autosync'] ?? '1') !== '0') {
        pa_portal_sync_sipp_web_schedule(false);
    }
});
add_action('init', static function () {
    if (wp_doing_ajax()) {
        return;
    }
    if (!is_admin() && get_transient('pa_sinova_cron_checked_v31')) {
        return;
    }
    pa_portal_maybe_schedule_sipp_web_sync();
    if (function_exists('pa_portal_maybe_schedule_social_feed')) {
        pa_portal_maybe_schedule_social_feed();
    }
    set_transient('pa_sinova_cron_checked_v31', 1, 6 * HOUR_IN_SECONDS);
}, 30);

add_shortcode('pa_jadwal_sidang', static function () {
    pa_portal_maybe_schedule_sipp_web_sync();
    $cfg      = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $sippUrl  = trim((string) ($cfg['sipp_url'] ?? 'https://sipp.pa-contoh.go.id/'));
    $sippRows = pa_portal_fetch_sipp_hearings_today();
    $source   = !empty($sippRows) ? 'Koneksi Read-Only SIPP' : 'Data Jadwal Portal';

    if (empty($sippRows)) {
        $hasSippWeb  = false;
        $hasSippPush = false;
        $hasExcel    = false;
        $tzZone      = function_exists('pa_sinova_timezone_info') ? (string) (pa_sinova_timezone_info()['zone'] ?? 'WIB') : 'WIB';
        foreach (pa_portal_get_records('jadwal', 100) as $r) {
            $meta = json_decode((string) ($r['meta_json'] ?? ''), true);
            if (!is_array($meta)) {
                $meta = array();
            }
            $src = (string) ($meta['source'] ?? '');
            if ($src === 'sipp_web') {
                $hasSippWeb = true;
            } elseif ($src === 'sipp_push') {
                $hasSippPush = true;
            } elseif ($src === 'excel_import') {
                $hasExcel = true;
            }
            $sippRows[] = array(
                'title'      => (string) $r['title'],
                'subtitle'   => (string) $r['subtitle'],
                'category'   => (string) $r['category'],
                'event_date' => (string) ($r['event_date'] ?? wp_date('Y-m-d')),
                'jam'        => (string) ($meta['jam'] ?? ('09.00 ' . $tzZone)),
                'detail_url' => (string) ($meta['detail_url'] ?? ''),
            );
        }
        if ($hasSippWeb) {
            $source = 'Auto-Sync SIPP Web';
        } elseif ($hasSippPush) {
            $source = 'Push Otomatis SIPP';
        } elseif ($hasExcel) {
            $source = 'Impor Excel Jadwal';
        }
    }

    ob_start();
    if (function_exists('pa_portal_render_sipp_tracker')) {
        echo pa_portal_render_sipp_tracker('Penelusuran Perkara Cepat', true);
    }
    ?>
    <div class="pa-ops-wrap">
        <div class="pa-ops-toolbar">
            <input type="search" class="pa-ops-search" data-ops-table="pa-table-jadwal" aria-label="Saring jadwal sidang berdasarkan nomor perkara, agenda, atau ruang" placeholder="Cari nomor perkara, agenda, atau ruang sidang...">
            <div class="pa-ops-meta">
                <span class="pa-ops-badge"><?php echo esc_html($source); ?></span>
                <?php if ($sippUrl !== '') : ?>
                    <a class="pa-ops-link-btn" href="<?php echo esc_url($sippUrl); ?>" target="_blank" rel="noopener noreferrer">Buka SIPP Lengkap ↗</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="pa-table-scroll">
            <table class="pa-ops-table" id="pa-table-jadwal">
                <caption class="screen-reader-text">Jadwal Persidangan Harian Pengadilan Agama</caption>
                <thead>
                    <tr><th scope="col">Tanggal</th><th scope="col">Jam</th><th scope="col">Nomor Perkara</th><th scope="col">Agenda Sidang</th><th scope="col">Ruang</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($sippRows)) : ?>
                        <tr><td colspan="5">Belum ada jadwal persidangan terjadwal.</td></tr>
                    <?php else : foreach ($sippRows as $row) :
                        $detU = esc_url_raw((string) ($row['detail_url'] ?? ''), array('http', 'https'));
                    ?>
                        <tr>
                            <td><?php echo esc_html($row['event_date'] ?: wp_date('Y-m-d')); ?></td>
                            <td><strong><?php echo esc_html($row['jam']); ?></strong></td>
                            <td>
                                <?php if ($detU !== '') : ?>
                                    <a href="<?php echo esc_url($detU); ?>" target="_blank" rel="noopener noreferrer"><strong><?php echo esc_html($row['title']); ?></strong> ↗</a>
                                <?php else : ?>
                                    <strong><?php echo esc_html($row['title']); ?></strong>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html($row['subtitle']); ?></td>
                            <td><?php echo esc_html($row['category']); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
});

/**
 * Cetak dialog modal terpadu Relaas & Panggilan Ghaib sekali saja di luar .entry-content.
 */
function pa_portal_emit_relaas_modal_markup(): void {
    if (!empty($GLOBALS['pa_relaas_modal_emitted'])) {
        return;
    }
    $GLOBALS['pa_relaas_modal_emitted'] = true;
    $svcLbl     = function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label() : 'Panggilan Ghaib';
    $archiveUrl = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('panggilan-ghaib') : home_url('/panggilan-ghaib/');
    ?>
    <dialog id="pa-relaas-modal" class="pa-relaas-dlg" aria-labelledby="pa-relaas-dlg-title">
        <div class="pa-relaas-head">
            <div class="pa-relaas-head-text">
                <span class="pa-relaas-kicker" id="pa-relaas-dlg-kicker"><?php echo esc_html($svcLbl . ' · Pasal 27 PP 9/1975'); ?></span>
                <strong class="pa-relaas-title" id="pa-relaas-dlg-title"><?php echo esc_html('Pratinjau Relaas ' . $svcLbl); ?></strong>
            </div>
            <button type="button" id="pa-relaas-dlg-close" class="pa-relaas-close" aria-label="Tutup pratinjau relaas">✕</button>
        </div>
        <div class="pa-relaas-meta-grid" id="pa-relaas-meta-grid">
            <div class="pa-relaas-meta-item">
                <span>Nomor Perkara</span>
                <strong id="pa-relaas-m-nomor">-</strong>
            </div>
            <div class="pa-relaas-meta-item">
                <span>Jenis Relaas</span>
                <strong id="pa-relaas-m-jenis">-</strong>
            </div>
            <div class="pa-relaas-meta-item">
                <span>Status &amp; Pihak</span>
                <strong id="pa-relaas-m-pihak">-</strong>
            </div>
            <div class="pa-relaas-meta-item">
                <span>Tanggal &amp; Status Hukum</span>
                <strong id="pa-relaas-m-tanggal">-</strong>
            </div>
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
            <div class="pa-relaas-img-wrap" id="pa-relaas-img-wrap" hidden>
                <img id="pa-relaas-img" alt="Pratinjau Relaas">
            </div>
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
            <a id="pa-relaas-archive-link" class="pa-relaas-archive-btn" href="<?php echo esc_url($archiveUrl); ?>">Semua Daftar <?php echo esc_html($svcLbl); ?> →</a>
            <div class="pa-relaas-foot-actions">
                <a id="pa-relaas-dlg-ext" class="pa-relaas-ext-btn" data-pa-no-pdfcard="1" href="about:blank" target="_blank" rel="noopener noreferrer">Buka / Unduh Relaas ↗</a>
                <button type="button" id="pa-relaas-dlg-close-foot" class="pa-relaas-foot-close">Tutup</button>
            </div>
        </div>
    </dialog>
    <?php
}

/**
 * Renderer tabel & filter publik Panggilan Ghaib / Panggilan Relaas & PBT (dipakai [pa_panggilan_ghaib] & [pa_panggilan_relaas]).
 */
function pa_portal_render_panggilan_relaas_table(array $atts = array()): string {
    $svcLbl = function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label() : 'Panggilan Ghaib';
    if (function_exists('pa_sinova_is_ghaib_enabled') && !pa_sinova_is_ghaib_enabled()) {
        return '<p class="pa-ops-empty">Layanan ' . esc_html($svcLbl) . ' tidak diaktifkan pada satuan kerja ini.</p>';
    }

    static $instCount       = 0;
    static $cssEmitted      = false;
    static $filterJsEmitted = false;
    static $modalHooked     = false;
    $instCount++;
    if (!$modalHooked && function_exists('add_action')) {
        $modalHooked = true;
        add_action('wp_footer', static function () {
            if (empty($GLOBALS['pa_relaas_modal_emitted'])) {
                pa_portal_emit_relaas_modal_markup();
            }
        }, 98);
    }
    $tblId    = $instCount === 1 ? 'pa-table-ghaib' : ('pa-table-ghaib-' . $instCount);
    $jenisDef = strtolower(trim((string) ($atts['jenis'] ?? 'all')));
    if (!in_array($jenisDef, array('all', 'panggilan', 'pbt'), true)) {
        $jenisDef = 'all';
    }
    $limit    = max(10, min(200, (int) ($atts['limit'] ?? 100)));
    $allRows  = pa_portal_get_records('ghaib', $limit);
    $todayTs  = strtotime(wp_date('Y-m-d'));

    $rows = array();
    $cntPanggilan = 0;
    $cntPbt       = 0;
    foreach ($allRows as $r) {
        $meta    = json_decode((string) ($r['meta_json'] ?? ''), true);
        $meta    = is_array($meta) ? $meta : array();
        $jRelaas = trim((string) ($meta['jenis_relaas'] ?? ''));
        $isPbt   = stripos($jRelaas, 'pemberitahuan') !== false || stripos($jRelaas, 'pbt') !== false;
        if ($isPbt) {
            $cntPbt++;
        } else {
            $cntPanggilan++;
        }
        if ($jenisDef === 'panggilan' && $isPbt) {
            continue;
        }
        if ($jenisDef === 'pbt' && !$isPbt) {
            continue;
        }
        $rows[] = array('row' => $r, 'meta' => $meta, 'is_pbt' => $isPbt);
    }

    $filterTabs = array(
        array('k' => 'all', 'l' => 'Semua (' . count($rows) . ')'),
        array('k' => 'panggilan', 'l' => 'Relaas Panggilan Ghoib (' . $cntPanggilan . ')'),
        array('k' => 'pbt', 'l' => 'Relaas Pemberitahuan Putusan / PBT (' . $cntPbt . ')'),
    );

    ob_start();
    if (!$cssEmitted) :
        $cssEmitted = true;
    ?>
    <style id="pa-relaas-table-css">
        .pa-relaas-perkara-filter{min-height:38px;border:1px solid #cbd5e1;border-radius:10px;padding:0 10px;font-size:13px;background:#fff;color:#0f172a;transition:border-color 150ms ease,background-color 150ms ease,color 150ms ease}
        .pa-relaas-pills{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 10px}
        .pa-relaas-pill{padding:6px 12px;border-radius:999px;font-size:12px;font-weight:700;cursor:pointer;border:1px solid #cbd5e1;background:#fff;color:#0f172a;transition:background-color 150ms ease,color 150ms ease,border-color 150ms ease}
        .pa-relaas-pill:hover{border-color:#056e4f;background:#ecfdf5;color:#043927}
        .pa-relaas-pill.is-active{border-color:#043927;background:#043927;color:#fff}
        .pa-relaas-state{display:inline-block;padding:1px 7px;border-radius:999px;font-size:10.5px;font-weight:700}
        .pa-relaas-state.is-active{background:#dcfce7;color:#166534}
        .pa-relaas-state.is-done{background:#f1f5f9;color:#475569}
        .pa-relaas-jperkara{display:inline-block;padding:1px 7px;border-radius:999px;font-size:10.5px;font-weight:700;background:#eef2ff;color:#3730a3}
        .pa-relaas-jkind{display:inline-block;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:700}
        .pa-relaas-jkind.is-pbt{background:#fef3c7;color:#92400e}
        .pa-relaas-jkind.is-call{background:#ecfdf5;color:#065f46}
        .pa-relaas-pihak-sub{font-size:11.5px;color:#334155;font-weight:600}
        .pa-relaas-pihak-note{font-size:11.5px;color:#64748b}
        .pa-relaas-hukum-pill{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:#f1f5f9;color:#0f172a}
        .pa-relaas-upload-note{font-size:10.5px;color:#475569;margin-bottom:3px;white-space:normal;max-width:190px}
        .pa-relaas-empty-filter td{text-align:center;padding:18px 12px;color:#64748b;font-style:italic}
        html[data-pa-theme="dark"] .pa-relaas-perkara-filter{background:#0f241c;border-color:#2c4a3b;color:#e6f4ee}
        html[data-pa-theme="dark"] .pa-relaas-pill{background:#0f241c;border-color:#2c4a3b;color:#d1fae5}
        html[data-pa-theme="dark"] .pa-relaas-pill:hover{background:#183a2d;border-color:#10b981;color:#fff}
        html[data-pa-theme="dark"] .pa-relaas-pill.is-active{background:#056e4f;border-color:#C9A227;color:#fde68a}
        html[data-pa-theme="dark"] .pa-relaas-state.is-active{background:rgba(16,185,129,.22);color:#6ee7b7}
        html[data-pa-theme="dark"] .pa-relaas-state.is-done{background:#1e293b;color:#cbd5e1}
        html[data-pa-theme="dark"] .pa-relaas-jperkara{background:rgba(99,102,241,.24);color:#c7d2fe}
        html[data-pa-theme="dark"] .pa-relaas-jkind.is-pbt{background:rgba(245,158,11,.22);color:#fcd34d}
        html[data-pa-theme="dark"] .pa-relaas-jkind.is-call{background:rgba(16,185,129,.2);color:#6ee7b7}
        html[data-pa-theme="dark"] .pa-relaas-pihak-sub{color:#e2e8f0}
        html[data-pa-theme="dark"] .pa-relaas-pihak-note,html[data-pa-theme="dark"] .pa-relaas-upload-note,html[data-pa-theme="dark"] .pa-relaas-empty-filter td{color:#94a3b8}
        html[data-pa-theme="dark"] .pa-relaas-hukum-pill{background:#1e293b;color:#e2e8f0}
    </style>
    <?php
    endif;
    ?>
    <div class="pa-ops-wrap pa-relaas-wrap" data-pa-relaas-wrap="<?php echo esc_attr($tblId); ?>">
        <div class="pa-ops-toolbar" style="flex-wrap:wrap;gap:8px;">
            <input type="search" class="pa-ops-search" data-ops-table="<?php echo esc_attr($tblId); ?>" aria-label="<?php echo esc_attr('Saring ' . $svcLbl); ?>" placeholder="Cari nomor perkara, nama/status pihak, atau status hukum...">
            <select class="pa-relaas-perkara-filter" data-pa-relaas-perkara="<?php echo esc_attr($tblId); ?>" aria-label="Filter Jenis Perkara">
                <option value="all">Semua Jenis Perkara</option>
                <option value="Gugatan">Gugatan</option>
                <option value="Permohonan">Permohonan</option>
            </select>
            <span class="pa-ops-badge"><?php echo esc_html($svcLbl); ?> · Pasal 27 PP 9/1975</span>
        </div>
        <?php if ($jenisDef === 'all') : ?>
            <div class="pa-relaas-pills" role="group" aria-label="Filter Jenis Relaas">
                <?php foreach ($filterTabs as $ftIdx => $ft) : ?>
                    <button type="button" class="pa-relaas-pill<?php echo $ftIdx === 0 ? ' is-active' : ''; ?>" data-pa-relaas-pill="<?php echo esc_attr($ft['k']); ?>" data-pa-relaas-target="<?php echo esc_attr($tblId); ?>" aria-pressed="<?php echo $ftIdx === 0 ? 'true' : 'false'; ?>"><?php echo esc_html($ft['l']); ?></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="pa-table-scroll">
            <table class="pa-ops-table" id="<?php echo esc_attr($tblId); ?>">
                <caption class="screen-reader-text"><?php echo esc_html('Daftar Pengumuman ' . $svcLbl); ?></caption>
                <thead>
                    <tr>
                        <th scope="col">No. Urut</th>
                        <th scope="col">Nomor Perkara</th>
                        <th scope="col">Jenis Relaas</th>
                        <th scope="col">Status &amp; Pihak</th>
                        <th scope="col">Status Hukum</th>
                        <th scope="col">Tanggal Relaas</th>
                        <th scope="col">Relaas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)) : ?>
                        <tr><td colspan="7">Belum ada pengumuman <?php echo esc_html(strtolower($svcLbl)); ?> aktif.</td></tr>
                    <?php else : $seq = 0; foreach ($rows as $entry) :
                        $seq++;
                        $r    = $entry['row'];
                        $meta = $entry['meta'];
                        $isPbt = (bool) $entry['is_pbt'];
                        $noUrut = (int) ($meta['nomor_urut'] ?? ($r['sort_order'] ?? 0));
                        if ($noUrut <= 0) {
                            $noUrut = $seq;
                        }
                        $jRelaas = trim((string) ($meta['jenis_relaas'] ?? ''));
                        if ($jRelaas === '') {
                            $jRelaas = $isPbt ? 'Relaas Pemberitahuan Putusan Ghoib' : 'Relaas Panggilan Ghoib';
                        }
                        $statusPihak = trim((string) ($meta['status_pihak'] ?? ''));
                        $sub         = trim((string) ($r['subtitle'] ?? ''));
                        $pihakNama   = trim((string) ($meta['pihak'] ?? ''));
                        if ($statusPihak === '') {
                            $statusPihak = $sub !== '' ? $sub : ($pihakNama !== '' ? $pihakNama : '-');
                        }
                        $jPerkara = trim((string) ($meta['jenis_perkara'] ?? ''));
                        if ($jPerkara === '') {
                            $catRaw   = trim((string) ($r['category'] ?? ''));
                            $jPerkara = stripos((string) $r['title'] . ' ' . $catRaw, 'Pdt.P') !== false || stripos($catRaw, 'permohonan') !== false
                                ? 'Permohonan'
                                : ($catRaw !== '' ? $catRaw : 'Gugatan');
                        }
                        $uRelaas   = trim((string) ($meta['upload_relaas'] ?? ''));
                        $statHukum = trim((string) ($meta['status_hukum'] ?? ''));
                        $doc       = esc_url_raw((string) ($meta['doc_url'] ?? ''), array('http', 'https'));
                        $evDate    = trim((string) ($meta['tanggal_relaas'] ?? ($r['event_date'] ?? '')));
                        $evTs      = $evDate !== '' ? strtotime($evDate) : false;
                        $dateDisp  = $evTs ? wp_date('d M Y', $evTs) : ($evDate !== '' ? $evDate : '-');
                        $isActive    = (!$evTs || $evTs >= $todayTs);
                        $payload     = pa_portal_build_ghaib_modal_payload((array) $r, $meta);
                        $previewUrl  = (string) ($payload['preview_url'] ?? '');
                        $payloadJson = (string) wp_json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                    ?>
                        <tr data-relaas-kind="<?php echo $isPbt ? 'pbt' : 'panggilan'; ?>" data-jenis-perkara="<?php echo esc_attr($jPerkara); ?>">
                            <td style="text-align:center;font-weight:700;color:#475569;"><?php echo (int) $noUrut; ?></td>
                            <td>
                                <button type="button" class="pa-relaas-case-btn" data-pa-relaas-trigger="1" data-pa-relaas="<?php echo esc_attr($payloadJson); ?>" aria-haspopup="dialog">
                                    <strong><?php echo esc_html((string) $r['title']); ?></strong>
                                </button>
                                <div style="margin-top:3px;display:flex;flex-wrap:wrap;gap:4px;">
                                    <span class="pa-relaas-state <?php echo $isActive ? 'is-active' : 'is-done'; ?>"><?php echo $isActive ? '● Aktif' : 'Selesai'; ?></span>
                                    <span class="pa-relaas-jperkara"><?php echo esc_html($jPerkara); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="pa-relaas-jkind <?php echo $isPbt ? 'is-pbt' : 'is-call'; ?>"><?php echo esc_html($jRelaas); ?></span>
                            </td>
                            <td>
                                <strong><?php echo esc_html($statusPihak); ?></strong>
                                <?php if ($pihakNama !== '' && strcasecmp($pihakNama, $statusPihak) !== 0 && strcasecmp($pihakNama, $sub) !== 0) : ?>
                                    <div class="pa-relaas-pihak-sub"><?php echo esc_html($pihakNama); ?></div>
                                <?php endif; ?>
                                <?php if ($sub !== '' && strcasecmp($sub, $statusPihak) !== 0) : ?>
                                    <div class="pa-relaas-pihak-note"><?php echo esc_html($sub); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($statHukum !== '') : ?>
                                    <span class="pa-relaas-hukum-pill"><?php echo esc_html($statHukum); ?></span>
                                <?php else : ?>
                                    <span style="color:#94a3b8;">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td style="white-space:nowrap;"><?php echo esc_html($dateDisp); ?></td>
                            <td style="white-space:nowrap;">
                                <?php if ($doc !== '') : ?>
                                    <?php if ($uRelaas !== '') : ?>
                                        <div class="pa-relaas-upload-note"><?php echo esc_html($uRelaas); ?></div>
                                    <?php endif; ?>
                                    <div style="display:inline-flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                        <?php if ($previewUrl !== '') : ?>
                                            <button type="button" class="pa-ghaib-prev-btn" data-pa-relaas-trigger="1" data-pa-relaas="<?php echo esc_attr($payloadJson); ?>" data-url="<?php echo esc_attr($previewUrl); ?>" data-raw="<?php echo esc_attr($doc); ?>" data-title="<?php echo esc_attr(($uRelaas !== '' ? $uRelaas : 'Relaas') . ' · ' . (string) $r['title']); ?>" aria-haspopup="dialog">👁 Pratinjau</button>
                                        <?php endif; ?>
                                        <a href="<?php echo esc_url($doc); ?>" class="pa-relaas-dl-btn" data-pa-no-pdfcard="1" target="_blank" rel="noopener noreferrer"><?php echo $previewUrl !== '' ? 'Unduh ↗' : 'Buka Tautan ↗'; ?></a>
                                    </div>
                                <?php else : ?>
                                    <span style="color:#94a3b8;">&mdash;</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                        <tr class="pa-relaas-empty-filter" data-relaas-empty-row="1" style="display:none;"><td colspan="7">Tidak ada data pengumuman yang cocok dengan filter atau pencarian ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
    if (!$filterJsEmitted) :
        $filterJsEmitted = true;
        $ghaibNonce      = function_exists('pa_starter_csp_nonce') ? (string) pa_starter_csp_nonce() : '';
        $ghaibNonceAttr  = $ghaibNonce !== '' ? ' nonce="' . esc_attr($ghaibNonce) . '"' : '';
    ?>
    <script<?php echo $ghaibNonceAttr; ?>>
        (function(){
            if (!window.__paRelaasFilterBound) {
                window.__paRelaasFilterBound = true;
                function applyRelaasFilters(tblId){
                    var tbl = document.getElementById(tblId);
                    if (!tbl) return;
                    var wrap = tbl.closest('[data-pa-relaas-wrap]') || document;
                    var activePill = wrap.querySelector('.pa-relaas-pill.is-active[data-pa-relaas-target="' + tblId + '"]');
                    var kind = activePill ? (activePill.getAttribute('data-pa-relaas-pill') || 'all') : 'all';
                    var sel = wrap.querySelector('[data-pa-relaas-perkara="' + tblId + '"]');
                    var perkara = sel ? sel.value : 'all';
                    var qIn = wrap.querySelector('.pa-ops-search[data-ops-table="' + tblId + '"]');
                    var q = qIn ? (qIn.value || '').toLowerCase() : '';
                    var trs = tbl.querySelectorAll('tbody tr[data-relaas-kind]');
                    var visCount = 0;
                    for (var i = 0; i < trs.length; i++) {
                        var tr = trs[i];
                        var kOk = (kind === 'all' || tr.getAttribute('data-relaas-kind') === kind);
                        var pOk = (perkara === 'all' || (tr.getAttribute('data-jenis-perkara') || '').toLowerCase() === perkara.toLowerCase());
                        var qOk = (q === '' || (tr.textContent || '').toLowerCase().indexOf(q) !== -1);
                        var show = (kOk && pOk && qOk);
                        tr.style.display = show ? '' : 'none';
                        if (show) visCount++;
                    }
                    var emptyRow = tbl.querySelector('tbody tr[data-relaas-empty-row]');
                    if (emptyRow) emptyRow.style.display = visCount === 0 ? '' : 'none';
                }
                document.addEventListener('click', function(e){
                    var pill = e.target.closest ? e.target.closest('.pa-relaas-pill[data-pa-relaas-target]') : null;
                    if (!pill) return;
                    var tid = pill.getAttribute('data-pa-relaas-target') || '';
                    var wrap = pill.closest('[data-pa-relaas-wrap]') || document;
                    var peers = wrap.querySelectorAll('.pa-relaas-pill[data-pa-relaas-target="' + tid + '"]');
                    for (var j = 0; j < peers.length; j++) {
                        peers[j].classList.remove('is-active');
                        peers[j].setAttribute('aria-pressed', 'false');
                    }
                    pill.classList.add('is-active');
                    pill.setAttribute('aria-pressed', 'true');
                    applyRelaasFilters(tid);
                });
                document.addEventListener('change', function(e){
                    var sel = e.target.closest ? e.target.closest('[data-pa-relaas-perkara]') : null;
                    if (!sel) return;
                    applyRelaasFilters(sel.getAttribute('data-pa-relaas-perkara') || '');
                });
                document.addEventListener('input', function(e){
                    var qIn = e.target.closest ? e.target.closest('.pa-ops-search[data-ops-table]') : null;
                    if (!qIn) return;
                    applyRelaasFilters(qIn.getAttribute('data-ops-table') || '');
                });
            }
        })();
    </script>
    <?php
    endif;
    return (string) ob_get_clean();
}

add_shortcode('pa_panggilan_ghaib', static function ($atts = array()) {
    $cfgAtts = shortcode_atts(array('jenis' => 'all', 'limit' => 100), (array) $atts, 'pa_panggilan_ghaib');
    return pa_portal_render_panggilan_relaas_table($cfgAtts);
});

add_shortcode('pa_panggilan_relaas', static function ($atts = array()) {
    $cfgAtts = shortcode_atts(array('jenis' => 'all', 'limit' => 100), (array) $atts, 'pa_panggilan_relaas');
    return pa_portal_render_panggilan_relaas_table($cfgAtts);
});

add_shortcode('pa_statistik_perkara', static function () {
    $resolved   = pa_portal_resolve_statistik_data();
    $srcMode    = (string) ($resolved['mode'] ?? 'auto');
    $srcUsed    = (string) ($resolved['source'] ?? 'empty');
    $iframeUrl  = (string) ($resolved['iframe_url'] ?? '');

    if ($srcMode === 'iframe' && $iframeUrl !== '') {
        ob_start();
        ?>
        <section class="pa-ops-wrap pa-stat-iframe-wrap" aria-label="Statistik Perkara SIPP">
            <div class="pa-stat-if-head">
                <div>
                    <strong>Statistik Perkara Langsung (SIPP)</strong>
                    <span class="pa-stat-src-pill">Mode Iframe / Embed</span>
                </div>
                <a class="pa-sipp-btn-open" href="<?php echo esc_url($iframeUrl); ?>" target="_blank" rel="noopener noreferrer">Buka Langsung di Tab Baru ↗</a>
            </div>
            <div class="pa-sipp-frame-wrap" style="border-radius:12px;overflow:hidden;border:1px solid #d5e6dc;">
                <iframe class="pa-sipp-frame" src="<?php echo esc_url($iframeUrl); ?>" title="Statistik Perkara" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="fullscreen" style="width:100%;min-height:560px;height:68vh;border:0;background:#fff;"></iframe>
            </div>
        </section>
        <?php
        return (string) ob_get_clean();
    }

    $rows       = is_array($resolved['rows'] ?? null) ? $resolved['rows'] : array();
    $monthNames = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    );
    $monthShort = array(1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des');

    $byYear        = array();
    $yearsFound    = array();
    $hasSisaLalu   = false;
    $hasAnyKode    = false;
    $hasAnyPutusan = false;

    foreach ($rows as $r) {
        $m = json_decode((string) ($r['meta_json'] ?? ''), true);
        if (!is_array($m)) {
            $m = array();
        }
        $info = pa_portal_statistik_period_info($r);
        $y    = (int) ($info['year'] ?? 0);
        $mo   = (int) ($info['month'] ?? 0);
        if ($y <= 0) {
            $y = (int) wp_date('Y');
        }
        $yearsFound[$y] = true;
        $sisaLalu = max(0, (int) ($m['sisa_lalu'] ?? 0));
        $in       = max(0, (int) ($m['diterima'] ?? 0));
        $out      = max(0, (int) ($m['diputus'] ?? 0));
        $ec       = max(0, (int) ($m['ecourt'] ?? 0));
        $rem      = max(0, (int) ($m['sisa'] ?? 0));
        $beban    = ($sisaLalu > 0 || isset($m['beban'])) ? max(0, (int) ($m['beban'] ?? ($sisaLalu + $in))) : $in;
        if ($sisaLalu > 0) {
            $hasSisaLalu = true;
        }
        $kodeRow = array();
        if (!empty($m['kode_perkara']) && is_array($m['kode_perkara'])) {
            foreach ($m['kode_perkara'] as $kk => $kv) {
                $kName = trim((string) $kk);
                if ($kName !== '' && (int) $kv > 0) {
                    $kodeRow[$kName] = (int) $kv;
                }
            }
            if (!empty($kodeRow)) {
                $hasAnyKode = true;
            }
        }
        $jpRow = array();
        if (!empty($m['jenis_putusan']) && is_array($m['jenis_putusan'])) {
            foreach ($m['jenis_putusan'] as $jk => $jv) {
                $jName = trim((string) $jk);
                if ($jName !== '' && (int) $jv > 0) {
                    $jpRow[$jName] = (int) $jv;
                }
            }
            if (!empty($jpRow)) {
                $hasAnyPutusan = true;
            }
        }
        $moKey = $mo >= 1 && $mo <= 12 ? $mo : (count($byYear[$y] ?? array()) + 1);
        $byYear[$y][$moKey] = array(
            'month'         => $moKey,
            'label'         => (string) ($r['title'] ?? (($monthNames[$moKey] ?? ('Bln ' . $moKey)) . ' ' . $y)),
            'short'         => $monthShort[$moKey] ?? ('B' . $moKey),
            'sisa_lalu'     => $sisaLalu,
            'diterima'      => $in,
            'diputus'       => $out,
            'ecourt'        => $ec,
            'sisa'          => $rem,
            'beban'         => $beban,
            'gugatan'       => max(0, (int) ($m['gugatan'] ?? 0)),
            'permohonan'    => max(0, (int) ($m['permohonan'] ?? 0)),
            'kode_perkara'  => $kodeRow,
            'jenis_putusan' => $jpRow,
            'source'        => (string) ($m['source'] ?? $srcUsed),
        );
    }
    $yearList = array_keys($yearsFound);
    rsort($yearList);
    foreach ($byYear as $yk => $mArr) {
        ksort($mArr);
        $byYear[$yk] = $mArr;
    }

    $activeYear  = !empty($yearList) ? (int) $yearList[0] : (int) wp_date('Y');
    $activeYrMap = $byYear[$activeYear] ?? array();
    $maxAvailMo  = !empty($activeYrMap) ? max(array_keys($activeYrMap)) : (int) wp_date('n');
    $initSummary = pa_portal_summarize_statistik_ytd($activeYrMap, $maxAvailMo);

    // Ambil komposisi jenis perkara dari bulan terbaru pada tahun aktif, dan akumulasi jenis putusan 1..maxAvailMo
    $latestKodeMap   = array();
    $latestGug       = 0;
    $latestPerm      = 0;
    $latestBeban     = 0;
    $latestKodeLabel = '';
    $putusanAgg      = array();
    foreach ($activeYrMap as $mKey => $mData) {
        if ((int) $mKey > $maxAvailMo) {
            continue;
        }
        if (!empty($mData['kode_perkara'])) {
            $latestKodeMap   = (array) $mData['kode_perkara'];
            $latestGug       = (int) ($mData['gugatan'] ?? 0);
            $latestPerm      = (int) ($mData['permohonan'] ?? 0);
            $latestBeban     = (int) ($mData['beban'] ?? 0);
            $latestKodeLabel = (string) ($mData['label'] ?? '');
        }
        if (!empty($mData['jenis_putusan'])) {
            foreach ((array) $mData['jenis_putusan'] as $jpKey => $jpCnt) {
                $k = trim((string) $jpKey);
                if ($k !== '') {
                    $putusanAgg[$k] = ($putusanAgg[$k] ?? 0) + (int) $jpCnt;
                }
            }
        }
    }
    arsort($latestKodeMap);
    arsort($putusanAgg);

    $caseListData = pa_portal_resolve_statistik_case_list();
    $caseItems    = (array) ($caseListData['items'] ?? array());
    $caseCountAll = count($caseItems);
    $caseIsLipa   = (($caseListData['source'] ?? '') === 'lipa1_import');
    $caseSrcFmt   = (string) ($caseListData['source_format'] ?? '');
    $caseInfoLbl  = ($caseIsLipa && empty($caseListData['has_pihak'])) ? 'Majelis / Info' : 'Para Pihak';
    $caseHasUrl   = false;
    $caseHasEc    = false;
    $caseKlasSet  = array();
    foreach ($caseItems as $ciTmp) {
        if (!empty($ciTmp['url'])) {
            $caseHasUrl = true;
        }
        if (!empty($ciTmp['ec'])) {
            $caseHasEc = true;
        }
        $kTmp = trim((string) ($ciTmp['klas'] ?? ''));
        if ($kTmp !== '') {
            $caseKlasSet[$kTmp] = ($caseKlasSet[$kTmp] ?? 0) + 1;
        }
    }
    arsort($caseKlasSet);
    $caseBadgeLbl = $caseIsLipa
        ? ($caseSrcFmt === 'lipa1' ? '● Data LIPA 1' : ($caseSrcFmt === 'cetak_form' ? '● Daftar Perkara SIPP' : '● Impor Excel'))
        : (!empty($caseItems) ? '● Live SIPP' : '● Belum Tersedia');
    $caseFootSrc  = $caseIsLipa
        ? ('Sumber: ' . ($caseSrcFmt === 'lipa1' ? 'Laporan Keadaan Perkara (LIPA 1)' : ($caseSrcFmt === 'cetak_form' ? 'Daftar Perkara SIPP (Impor Resmi)' : 'Data Perkara Resmi Satker'))
            . (!empty($caseListData['period']) ? (' · Periode ' . (string) $caseListData['period']) : ''))
        : (!empty($caseItems) ? 'Sumber: Sistem Informasi Penelusuran Perkara (SIPP)' : 'Belum ada data perkara');

    $srcLabelMap = array(
        'excel_manual' => 'Laporan LIPA 1 / Excel',
        'sipp_web'     => 'Sinkron Otomatis SIPP Web',
        'hybrid'       => 'LIPA 1 / Excel + SIPP Web',
        'empty'        => 'Belum Tersedia',
    );
    $srcBadge = $srcLabelMap[$srcUsed] ?? 'Data Portal';
    $uidStat  = 'pa-stat-' . substr(md5((string) count($rows) . $activeYear . $maxAvailMo . $caseCountAll), 0, 6);
    $nonceAttr = function_exists('pa_starter_csp_nonce') ? ' nonce="' . esc_attr((string) pa_starter_csp_nonce()) . '"' : '';
    $jsPayload = array(
        'byYear'     => $byYear,
        'monthNames' => $monthNames,
        'cases'      => $caseListData,
    );
    ob_start();
    ?>
    <div class="pa-ops-wrap pa-st-dash" id="<?php echo esc_attr($uidStat); ?>" data-pa-stat-dash="1">
        <?php if (!empty($rows)) : ?>
            <div class="pa-st-filter-bar">
                <div class="pa-st-filter-group">
                    <label for="<?php echo esc_attr($uidStat . '-yr'); ?>">Tahun</label>
                    <select id="<?php echo esc_attr($uidStat . '-yr'); ?>" class="pa-st-select" data-st-year>
                        <?php foreach ($yearList as $yv) : ?>
                            <option value="<?php echo esc_attr((string) $yv); ?>" <?php selected($yv, $activeYear); ?>><?php echo esc_html((string) $yv); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="pa-st-filter-group">
                    <label for="<?php echo esc_attr($uidStat . '-mo'); ?>">S.d. Bulan</label>
                    <select id="<?php echo esc_attr($uidStat . '-mo'); ?>" class="pa-st-select" data-st-month>
                        <?php for ($mi = 1; $mi <= 12; $mi++) :
                            if (!isset($activeYrMap[$mi]) && $mi > $maxAvailMo) {
                                continue;
                            }
                        ?>
                            <option value="<?php echo (int) $mi; ?>" <?php selected($mi, $maxAvailMo); ?>><?php echo esc_html($monthNames[$mi]); ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <a class="pa-st-jump-btn" href="#daftar-perkara">Daftar Perkara (<span data-st-case-count><?php echo (int) $caseCountAll; ?></span>) ↓</a>
                <span class="pa-stat-src-pill"><?php echo esc_html($srcBadge); ?></span>
            </div>

            <section class="pa-st-panel" aria-label="Keadaan Perkara Kumulatif">
                <div class="pa-st-panel-head">
                    <h3 data-st-cum-title>Keadaan Perkara s.d. Bulan <?php echo esc_html(($monthNames[$maxAvailMo] ?? '') . ' ' . $activeYear); ?></h3>
                    <span class="pa-st-hint-pill">Sorot untuk pratinjau · klik untuk lihat daftar perkara</span>
                </div>
                <div class="pa-st-kpis">
                    <div class="pa-st-kpi is-slate" role="button" tabindex="0" data-st-drill-bucket="sisa_lalu" aria-label="Sisa Perkara Tahun Lalu. Klik untuk lihat daftar perkara.">
                        <span class="pa-st-kpi-idx">1</span>
                        <span class="pa-st-kpi-lbl">Sisa Perkara Tahun Lalu</span>
                        <strong class="pa-st-kpi-val" data-st-val="sisa_lalu"><?php echo esc_html(number_format($initSummary['sisa_lalu'], 0, ',', '.')); ?></strong>
                        <span class="pa-st-kpi-cta">Lihat daftar →</span>
                    </div>
                    <div class="pa-st-kpi is-emerald" role="button" tabindex="0" data-st-drill-bucket="diterima" aria-label="Perkara Masuk. Klik untuk lihat daftar perkara.">
                        <span class="pa-st-kpi-idx">2</span>
                        <span class="pa-st-kpi-lbl">Perkara Masuk</span>
                        <strong class="pa-st-kpi-val" data-st-val="diterima"><?php echo esc_html(number_format($initSummary['diterima'], 0, ',', '.')); ?></strong>
                        <span class="pa-st-kpi-cta">Lihat daftar →</span>
                    </div>
                    <div class="pa-st-kpi is-amber" role="button" tabindex="0" data-st-drill-bucket="diputus" aria-label="Perkara Putus. Klik untuk lihat daftar perkara.">
                        <span class="pa-st-kpi-idx">3</span>
                        <span class="pa-st-kpi-lbl">Perkara Putus</span>
                        <strong class="pa-st-kpi-val" data-st-val="diputus"><?php echo esc_html(number_format($initSummary['diputus'], 0, ',', '.')); ?></strong>
                        <span class="pa-st-kpi-cta">Lihat daftar →</span>
                    </div>
                    <div class="pa-st-kpi is-teal" role="button" tabindex="0" data-st-drill-bucket="ecourt" aria-label="Perkara E-Court. Klik untuk lihat daftar perkara.">
                        <span class="pa-st-kpi-idx">4</span>
                        <span class="pa-st-kpi-lbl">Perkara E-Court</span>
                        <strong class="pa-st-kpi-val" data-st-val="ecourt"><?php echo $initSummary['has_ecourt'] ? esc_html(number_format($initSummary['ecourt'], 0, ',', '.')) : '—'; ?></strong>
                        <small class="pa-st-kpi-sub" data-st-ecourt-sub><?php echo $initSummary['has_ecourt'] ? esc_html(number_format($initSummary['ecourt_pct'], 1, ',', '.') . '% dari perkara masuk') : 'Belum tercatat'; ?></small>
                        <span class="pa-st-kpi-cta">Lihat daftar →</span>
                    </div>
                    <div class="pa-st-kpi is-terra" role="button" tabindex="0" data-st-drill-bucket="sisa" aria-label="Sisa Perkara. Klik untuk lihat daftar perkara.">
                        <span class="pa-st-kpi-idx">5</span>
                        <span class="pa-st-kpi-lbl">Sisa Perkara</span>
                        <strong class="pa-st-kpi-val" data-st-val="sisa"><?php echo esc_html(number_format($initSummary['sisa'], 0, ',', '.')); ?></strong>
                        <span class="pa-st-kpi-cta">Lihat daftar →</span>
                    </div>
                </div>

                <div class="pa-st-hbars" data-st-hbars>
                    <?php
                    $barMax = max(1, $initSummary['diterima'], $initSummary['diputus'], $initSummary['ecourt'], $initSummary['sisa_lalu'], $initSummary['sisa']);
                    $hRows  = array(
                        array('key' => 'sisa_lalu', 'label' => 'Sisa Perkara Tahun Lalu', 'val' => $initSummary['sisa_lalu'], 'cls' => 'is-slate'),
                        array('key' => 'diterima',  'label' => 'Perkara Masuk',           'val' => $initSummary['diterima'],  'cls' => 'is-emerald'),
                        array('key' => 'diputus',   'label' => 'Perkara Putus',           'val' => $initSummary['diputus'],   'cls' => 'is-amber'),
                        array('key' => 'ecourt',    'label' => 'Perkara E-Court',         'val' => $initSummary['ecourt'],    'cls' => 'is-teal'),
                        array('key' => 'sisa',      'label' => 'Sisa Perkara',            'val' => $initSummary['sisa'],      'cls' => 'is-terra'),
                    );
                    foreach ($hRows as $hr) :
                        $wPct = $hr['val'] > 0 ? max(3, min(100, round(($hr['val'] / $barMax) * 100, 1))) : 0;
                    ?>
                        <div class="pa-st-hbar-row" role="button" tabindex="0" data-st-hbar="<?php echo esc_attr($hr['key']); ?>" data-st-drill-bucket="<?php echo esc_attr($hr['key']); ?>" aria-label="<?php echo esc_attr($hr['label'] . '. Klik untuk lihat daftar perkara.'); ?>">
                            <span class="pa-st-hbar-lbl"><?php echo esc_html($hr['label']); ?></span>
                            <div class="pa-st-hbar-track"><span class="<?php echo esc_attr($hr['cls']); ?>" style="width:<?php echo esc_attr((string) $wPct); ?>%;"></span></div>
                            <strong class="pa-st-hbar-num"><?php echo ($hr['key'] === 'ecourt' && !$initSummary['has_ecourt']) ? '—' : esc_html(number_format($hr['val'], 0, ',', '.')); ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <p class="pa-st-ratio-note" data-st-ratio-note>
                    Rasio penyelesaian: <strong><?php echo esc_html(number_format($initSummary['ratio'], 1, ',', '.') . '%'); ?></strong> (perkara putus dibanding beban perkara<?php echo $initSummary['beban'] > 0 ? (' ' . number_format($initSummary['beban'], 0, ',', '.')) : ''; ?>)
                    <?php if ($initSummary['has_ecourt']) : ?>
                        · Perkara masuk via e-Court: <strong><?php echo esc_html(number_format($initSummary['ecourt_pct'], 1, ',', '.') . '%'); ?></strong>
                    <?php endif; ?>
                </p>
            </section>

            <section class="pa-st-panel pa-st-chart-panel" aria-label="Perkembangan Perkara per Bulan">
                <div class="pa-st-panel-head pa-st-chart-head">
                    <h3 data-st-chart-title>Perkembangan Perkara per Bulan <?php echo esc_html((string) $activeYear); ?></h3>
                    <div class="pa-st-legend">
                        <span class="pa-st-leg"><i class="is-emerald"></i> Perkara Masuk</span>
                        <span class="pa-st-leg"><i class="is-amber"></i> Perkara Putus</span>
                        <span class="pa-st-leg" data-st-leg-ec<?php echo $initSummary['has_ecourt'] ? '' : ' hidden'; ?>><i class="is-teal"></i> Perkara E-Court</span>
                        <span class="pa-st-leg"><i class="is-line-terra"></i> Sisa Perkara (akhir bulan)</span>
                    </div>
                </div>
                <div class="pa-st-svg-wrap" data-st-svg-wrap>
                    <?php echo pa_portal_render_statistik_svg_chart($activeYrMap, $activeYear, $maxAvailMo); ?>
                </div>
            </section>
        <?php else : ?>
            <div class="pa-ops-empty-box">
                <strong>Data statistik perkara belum tersedia.<?php
                    if (function_exists('pa_sinova_frontend_admin_tip')) {
                        echo ' ' . pa_sinova_frontend_admin_tip('Aktifkan integrasi SIPP Web atau unggah Excel LIPA 1 melalui SINOVA Hub → Data Operasional → Statistik Perkara.', 'data');
                    }
                ?></strong>
                <p>Rekapitulasi statistik perkara periode berjalan sedang dalam proses pembaruan berkala.</p>
            </div>
        <?php endif; ?>

        <?php if (!empty($rows)) : ?>
            <details class="pa-st-table-acc" open>
                <summary>Rincian Tabel Bulanan (<?php echo count($rows); ?> Periode) ▾</summary>
                <div class="pa-table-scroll" style="margin-top:10px;">
                    <table class="pa-ops-table">
                        <caption class="screen-reader-text">Rekapitulasi Statistik Perkara Bulanan</caption>
                        <thead>
                            <tr>
                                <th scope="col">Periode</th>
                                <?php if ($hasSisaLalu) : ?><th scope="col">Sisa Lalu</th><?php endif; ?>
                                <th scope="col">Diterima</th>
                                <?php if ($hasSisaLalu) : ?><th scope="col">Beban</th><?php endif; ?>
                                <th scope="col">Diputus</th>
                                <th scope="col">E-Court</th>
                                <th scope="col">Sisa</th>
                                <th scope="col">Penyelesaian</th>
                                <th scope="col" class="pa-st-col-act">Daftar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r) :
                                $m        = json_decode((string) ($r['meta_json'] ?? ''), true);
                                if (!is_array($m)) $m = array();
                                $sisaLalu = max(0, (int) ($m['sisa_lalu'] ?? 0));
                                $in       = max(0, (int) ($m['diterima'] ?? 0));
                                $beban    = ($sisaLalu > 0 || isset($m['beban'])) ? max(0, (int) ($m['beban'] ?? ($sisaLalu + $in))) : $in;
                                $out      = max(0, (int) ($m['diputus'] ?? 0));
                                $ec       = max(0, (int) ($m['ecourt'] ?? 0));
                                $rem      = max(0, (int) ($m['sisa'] ?? 0));
                                $denom    = $beban > 0 ? $beban : $in;
                                $pct      = $denom > 0 ? min(100, round(($out / $denom) * 100, 1)) : 0;
                                $pInfo    = pa_portal_statistik_period_info($r);
                                $rYr      = (int) ($pInfo['year'] ?? 0);
                                $rMo      = (int) ($pInfo['month'] ?? 0);
                            ?>
                                <tr data-stat-row-yr="<?php echo esc_attr((string) $rYr); ?>" data-stat-row-mo="<?php echo (int) $rMo; ?>"<?php echo ($rYr !== (int) $activeYear) ? ' style="display:none;"' : ''; ?>>
                                    <td><strong><?php echo esc_html((string) $r['title']); ?></strong></td>
                                    <?php if ($hasSisaLalu) : ?>
                                        <td class="pa-st-td-drill" role="button" tabindex="0" data-st-drill-month="<?php echo (int) $rMo; ?>" data-st-drill-bucket="sisa_lalu"><?php echo esc_html(number_format($sisaLalu, 0, ',', '.')); ?></td>
                                    <?php endif; ?>
                                    <td class="pa-st-td-drill" role="button" tabindex="0" data-st-drill-month="<?php echo (int) $rMo; ?>" data-st-drill-bucket="diterima"><?php echo esc_html(number_format($in, 0, ',', '.')); ?></td>
                                    <?php if ($hasSisaLalu) : ?>
                                        <td class="pa-st-td-drill" role="button" tabindex="0" data-st-drill-month="<?php echo (int) $rMo; ?>" data-st-drill-bucket="all"><strong><?php echo esc_html(number_format($beban, 0, ',', '.')); ?></strong></td>
                                    <?php endif; ?>
                                    <td class="pa-st-td-drill" role="button" tabindex="0" data-st-drill-month="<?php echo (int) $rMo; ?>" data-st-drill-bucket="diputus"><?php echo esc_html(number_format($out, 0, ',', '.')); ?></td>
                                    <td class="pa-st-td-drill" role="button" tabindex="0" data-st-drill-month="<?php echo (int) $rMo; ?>" data-st-drill-bucket="ecourt"><?php echo $ec > 0 ? esc_html(number_format($ec, 0, ',', '.')) : '—'; ?></td>
                                    <td class="pa-st-td-drill" role="button" tabindex="0" data-st-drill-month="<?php echo (int) $rMo; ?>" data-st-drill-bucket="sisa"><?php echo esc_html(number_format($rem, 0, ',', '.')); ?></td>
                                    <td>
                                        <div class="pa-prog-wrap">
                                            <div class="pa-prog-bar" role="progressbar" aria-valuenow="<?php echo esc_attr((string) $pct); ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?php echo esc_attr('Kinerja penyelesaian ' . (string) $r['title']); ?>"><span style="width:<?php echo esc_attr((string) $pct); ?>%;"></span></div>
                                            <small><?php echo esc_html((string) $pct); ?>%</small>
                                        </div>
                                    </td>
                                    <td class="pa-st-col-act">
                                        <button type="button" class="pa-st-row-drill-btn" data-st-drill-month="<?php echo (int) $rMo; ?>" data-st-drill-bucket="all">Daftar →</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        <?php endif; ?>

        <?php if (!empty($rows) && ($hasAnyKode || $hasAnyPutusan)) : ?>
            <div class="pa-stat-breakdown-grid" data-st-bd-grid>
                <section class="pa-stat-bd-card" aria-label="Komposisi Jenis Perkara" data-st-kode-card<?php echo empty($latestKodeMap) ? ' hidden' : ''; ?>>
                    <div class="pa-stat-bd-head">
                        <h3>Komposisi Jenis Perkara</h3>
                        <span data-st-kode-lbl><?php echo esc_html($latestKodeLabel); ?></span>
                    </div>
                    <div class="pa-stat-bd-pills" data-st-kode-pills<?php echo ($latestGug > 0 || $latestPerm > 0) ? '' : ' hidden'; ?>>
                        <button type="button" class="pa-stat-pill is-interactive" data-st-drill-jenis="Gugatan">Gugatan (Pdt.G): <strong><?php echo esc_html(number_format($latestGug, 0, ',', '.')); ?></strong></button>
                        <button type="button" class="pa-stat-pill is-interactive" data-st-drill-jenis="Permohonan">Permohonan (Pdt.P): <strong><?php echo esc_html(number_format($latestPerm, 0, ',', '.')); ?></strong></button>
                    </div>
                    <div class="pa-stat-bd-list" data-st-kode-list>
                        <?php
                        $kodeDenom = $latestBeban > 0 ? $latestBeban : max(1, (int) array_sum($latestKodeMap));
                        foreach (array_slice($latestKodeMap, 0, 10, true) as $kName => $kCnt) :
                            $kPct = $kodeDenom > 0 ? min(100, round(((int) $kCnt / $kodeDenom) * 100, 1)) : 0;
                        ?>
                            <div class="pa-stat-bd-row is-interactive" role="button" tabindex="0" data-st-drill-klas="<?php echo esc_attr((string) $kName); ?>" aria-label="<?php echo esc_attr('Lihat perkara klasifikasi ' . (string) $kName); ?>">
                                <div class="pa-stat-bd-lbl">
                                    <span><?php echo esc_html((string) $kName); ?></span>
                                    <strong><?php echo esc_html(number_format((int) $kCnt, 0, ',', '.')); ?> <small>(<?php echo esc_html((string) $kPct); ?>%)</small></strong>
                                </div>
                                <div class="pa-prog-bar"><span style="width:<?php echo esc_attr((string) $kPct); ?>%;"></span></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="pa-stat-bd-card" aria-label="Komposisi Jenis Putusan" data-st-jp-card<?php echo empty($putusanAgg) ? ' hidden' : ''; ?>>
                    <div class="pa-stat-bd-head">
                        <h3>Komposisi Jenis Putusan</h3>
                        <span data-st-jp-lbl><?php echo esc_html('Tahun ' . $activeYear); ?></span>
                    </div>
                    <div class="pa-stat-bd-list" data-st-jp-list>
                        <?php
                        $putTotal = max(1, (int) array_sum($putusanAgg));
                        foreach (array_slice($putusanAgg, 0, 10, true) as $pName => $pCnt) :
                            $pPct = min(100, round(((int) $pCnt / $putTotal) * 100, 1));
                        ?>
                            <div class="pa-stat-bd-row is-interactive" role="button" tabindex="0" data-st-drill-jp="<?php echo esc_attr((string) $pName); ?>" aria-label="<?php echo esc_attr('Lihat perkara jenis putusan ' . (string) $pName); ?>">
                                <div class="pa-stat-bd-lbl">
                                    <span><?php echo esc_html((string) $pName); ?></span>
                                    <strong><?php echo esc_html(number_format((int) $pCnt, 0, ',', '.')); ?> <small>(<?php echo esc_html((string) $pPct); ?>%)</small></strong>
                                </div>
                                <div class="pa-prog-bar"><span style="width:<?php echo esc_attr((string) $pPct); ?>%;"></span></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>
        <?php endif; ?>

        <?php if (!empty($rows) || !empty($caseItems)) : ?>
            <section class="pa-st-panel pa-st-cases-panel" id="daftar-perkara" aria-label="Rincian Daftar Perkara">
                <div class="pa-st-panel-head pa-st-cases-head">
                    <div class="pa-st-cases-title-grp">
                        <h3>Rincian Daftar Perkara</h3>
                        <span class="pa-slp-live<?php echo $caseIsLipa ? ' is-lipa' : ''; ?>"><?php echo esc_html($caseBadgeLbl); ?></span>
                    </div>
                    <?php if (!empty($caseListData['sipp_url'])) : ?>
                        <a class="pa-slp-ext" href="<?php echo esc_url((string) $caseListData['sipp_url']); ?>" target="_blank" rel="noopener noreferrer">Buka SIPP Lengkap ↗</a>
                    <?php endif; ?>
                </div>

                <?php if (!empty($caseItems)) : ?>
                    <div class="pa-st-chips" data-st-chips aria-live="polite"></div>

                    <div class="pa-st-case-toolbar">
                        <input type="search" id="<?php echo esc_attr($uidStat . '-cq'); ?>" class="pa-slp-search pa-st-case-q" data-st-case-q placeholder="Cari nomor perkara, klasifikasi, majelis/PP, atau status..." aria-label="Cari rincian daftar perkara">
                        <div class="pa-st-case-selects">
                            <select class="pa-st-select pa-st-case-sel" data-st-case-klas aria-label="Saring klasifikasi perkara">
                                <option value="">Semua Klasifikasi</option>
                                <?php foreach ($caseKlasSet as $kLabel => $kTotal) : ?>
                                    <option value="<?php echo esc_attr($kLabel); ?>"><?php echo esc_html($kLabel . ' (' . $kTotal . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select class="pa-st-select pa-st-case-sel" data-st-case-perpage aria-label="Jumlah baris per halaman">
                                <option value="10">10 / hal</option>
                                <option value="15" selected>15 / hal</option>
                                <option value="25">25 / hal</option>
                                <option value="50">50 / hal</option>
                                <option value="100">100 / hal</option>
                            </select>
                        </div>
                    </div>

                    <div class="pa-slp-pills pa-st-bucket-pills" role="group" aria-label="Filter status kategori perkara">
                        <button type="button" class="pa-slp-pill is-active" data-st-bucket-btn="all">Semua</button>
                        <button type="button" class="pa-slp-pill" data-st-bucket-btn="sisa_lalu">Sisa Lalu</button>
                        <button type="button" class="pa-slp-pill" data-st-bucket-btn="diterima">Perkara Masuk</button>
                        <button type="button" class="pa-slp-pill" data-st-bucket-btn="diputus">Perkara Putus</button>
                        <?php if ($caseHasEc) : ?>
                            <button type="button" class="pa-slp-pill" data-st-bucket-btn="ecourt">e-Court</button>
                        <?php endif; ?>
                        <button type="button" class="pa-slp-pill" data-st-bucket-btn="sisa">Sisa Perkara</button>
                    </div>

                    <div class="pa-st-case-notice" data-st-case-notice hidden></div>

                    <div class="pa-slp-tbl-wrap pa-st-case-tbl-wrap">
                        <table class="pa-slp-tbl pa-st-case-tbl">
                            <thead>
                                <tr>
                                    <th scope="col">Nomor &amp; Tgl Daftar</th>
                                    <th scope="col">Klasifikasi</th>
                                    <th scope="col"><?php echo esc_html($caseInfoLbl); ?></th>
                                    <th scope="col">Status &amp; Putusan</th>
                                    <th scope="col">Lama</th>
                                    <?php if ($caseHasUrl) : ?>
                                        <th scope="col" style="text-align:right;">Tautan</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody data-st-case-tbody>
                                <?php foreach (array_slice($caseItems, 0, 15) as $it) :
                                    $stLow    = strtolower((string) ($it['st'] ?? ''));
                                    $isDone   = !preg_match('/\bbelum\b/i', $stLow) && (bool) preg_match('/(minutasi|putus|dikabulkan|ditolak|selesai|cabut|gugur|verstek)/i', $stLow);
                                    $isSidang = (!$isDone && (strpos($stLow, 'sidang') !== false || strpos($stLow, 'penetapan') !== false || strpos($stLow, 'pmh') !== false || strpos($stLow, 'phs') !== false));
                                    $stCls    = $isDone ? ' is-done' : ($isSidang ? ' is-sidang' : '');
                                ?>
                                    <tr>
                                        <td data-label="Nomor Perkara">
                                            <div>
                                                <span class="pa-slp-no"><?php echo esc_html((string) $it['no']); ?></span>
                                                <span class="pa-slp-date"><?php echo esc_html((string) ($it['tgl'] ?: '—')); ?></span>
                                            </div>
                                        </td>
                                        <td data-label="Klasifikasi"><span class="pa-slp-klas"><?php echo esc_html((string) $it['klas']); ?></span></td>
                                        <td data-label="<?php echo esc_attr($caseInfoLbl); ?>"><span class="pa-slp-pihak"><?php echo esc_html((string) ($it['info'] ?: '—')); ?></span></td>
                                        <td data-label="Status & Putusan">
                                            <div>
                                                <span class="pa-slp-status<?php echo esc_attr($stCls); ?>"><?php echo esc_html((string) $it['st']); ?></span>
                                                <?php if (!empty($it['ptgl'])) : ?>
                                                    <span class="pa-slp-date">Putus: <?php echo esc_html((string) $it['ptgl']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td data-label="Lama"><span class="pa-slp-lama"><?php echo esc_html((string) ($it['lama'] ?: '—')); ?></span></td>
                                        <?php if ($caseHasUrl) : ?>
                                            <td data-label="Tautan" style="text-align:right;">
                                                <?php if (!empty($it['url'])) : ?>
                                                    <a class="pa-slp-detil" href="<?php echo esc_url((string) $it['url']); ?>" target="_blank" rel="noopener noreferrer">Detil ↗</a>
                                                <?php else : ?>
                                                    —
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="pa-st-case-pager" data-st-case-pager>
                        <span class="pa-st-case-summary" data-st-case-summary>Menampilkan <?php echo min(15, $caseCountAll); ?> dari <?php echo (int) $caseCountAll; ?> perkara</span>
                        <div class="pa-st-pager-btns">
                            <button type="button" class="pa-st-pg-btn" data-st-pg-prev disabled>‹ Sebelumnya</button>
                            <span class="pa-st-pg-info" data-st-pg-info>Hal 1 / <?php echo max(1, (int) ceil($caseCountAll / 15)); ?></span>
                            <button type="button" class="pa-st-pg-btn" data-st-pg-next<?php echo $caseCountAll <= 15 ? ' disabled' : ''; ?>>Berikutnya ›</button>
                        </div>
                    </div>

                    <div class="pa-slp-foot pa-st-case-foot">
                        <span><?php echo esc_html($caseFootSrc . (!empty($caseListData['fetched_at']) ? (' · Diperbarui ' . (string) $caseListData['fetched_at']) : '')); ?></span>
                        <span><?php echo $caseIsLipa && empty($caseListData['has_pihak']) ? 'Mode privasi LIPA 1 (tanpa nama para pihak)' : 'Nama pihak disamarkan sesuai SK KMA 2-144/2022'; ?></span>
                    </div>
                <?php else : ?>
                    <div class="pa-ops-empty-box" style="margin:0;">
                        <strong>Rincian daftar perkara belum tersedia.<?php
                            if (function_exists('pa_sinova_frontend_admin_tip')) {
                                echo ' ' . pa_sinova_frontend_admin_tip('Unggah berkas LIPA 1 (.xls / .xlsx / .csv) melalui SINOVA Hub → Kepaniteraan → Statistik Perkara atau Daftar Perkara.', 'data');
                            }
                        ?></strong>
                        <p>Setelah data LIPA 1 diimpor atau Live SIPP terhubung, seluruh kartu KPI, grafik bulanan, dan komposisi perkara di atas dapat disorot dan diklik untuk menyaring daftar perkara di sini.</p>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <div class="pa-st-hover-tip" data-st-hover-tip hidden role="status" aria-live="polite"></div>
    </div>
    <?php if (!empty($rows) || !empty($caseItems)) : ?>
    <script<?php echo $nonceAttr; ?>>
        (function(){
            var root = document.getElementById('<?php echo esc_js($uidStat); ?>');
            if (!root) return;
            var payload = <?php echo wp_json_encode($jsPayload); ?>;
            var byYear = (payload && payload.byYear) ? payload.byYear : {};
            var monthNames = (payload && payload.monthNames) ? payload.monthNames : {};
            var caseMeta = (payload && payload.cases) ? payload.cases : { items: [], source: 'empty', has_pihak: false };
            var allCases = Array.isArray(caseMeta.items) ? caseMeta.items : [];
            var hasDetailCol = allCases.some(function(c){ return c && c.url && /^https?:\/\//i.test(c.url); });
            var infoColLabel = (caseMeta.source === 'lipa1_import' && !caseMeta.has_pihak) ? 'Majelis / Info' : 'Para Pihak';

            var yrSel = root.querySelector('[data-st-year]');
            var moSel = root.querySelector('[data-st-month]');
            var tipEl = root.querySelector('[data-st-hover-tip]');
            var panelEl = root.querySelector('#daftar-perkara');
            var chipsEl = root.querySelector('[data-st-chips]');
            var tbodyEl = root.querySelector('[data-st-case-tbody]');
            var qInp = root.querySelector('[data-st-case-q]');
            var klasSel = root.querySelector('[data-st-case-klas]');
            var ppSel = root.querySelector('[data-st-case-perpage]');
            var noticeEl = root.querySelector('[data-st-case-notice]');
            var sumEl = root.querySelector('[data-st-case-summary]');
            var pgInfoEl = root.querySelector('[data-st-pg-info]');
            var pgPrev = root.querySelector('[data-st-pg-prev]');
            var pgNext = root.querySelector('[data-st-pg-next]');
            var countBadge = root.querySelector('[data-st-case-count]');

            var bucketLabels = {
                all: 'Semua Perkara',
                sisa_lalu: 'Sisa Tahun Lalu',
                diterima: 'Perkara Masuk',
                diputus: 'Perkara Putus',
                ecourt: 'Perkara E-Court',
                sisa: 'Sisa Perkara'
            };

            var yearKeys = Object.keys(byYear).map(function(k){ return parseInt(k, 10); }).filter(Boolean).sort(function(a,b){ return b - a; });
            var initYr = yrSel ? (parseInt(yrSel.value, 10) || (yearKeys[0] || new Date().getFullYear())) : (yearKeys[0] || new Date().getFullYear());
            var initMo = moSel ? (parseInt(moSel.value, 10) || 12) : 12;

            var state = {
                month: 0,
                bucket: 'all',
                klas: '',
                jenis: '',
                jp: '',
                q: '',
                page: 1,
                perPage: ppSel ? (parseInt(ppSel.value, 10) || 15) : 15,
                ignorePeriod: false
            };

            function clearEl(el){
                if (!el) return;
                while (el.firstChild) { el.removeChild(el.firstChild); }
            }
            function mkEl(tag, attrs, txt){
                var el = document.createElement(tag);
                if (attrs) {
                    Object.keys(attrs).forEach(function(k){
                        if (k === 'className') el.className = String(attrs[k]);
                        else el.setAttribute(k, String(attrs[k]));
                    });
                }
                if (txt !== undefined && txt !== null) el.textContent = String(txt);
                return el;
            }
            function svgEl(tag, attrs, txt){
                var el = document.createElementNS('http://www.w3.org/2000/svg', tag);
                if (attrs) {
                    Object.keys(attrs).forEach(function(k){ el.setAttribute(k, String(attrs[k])); });
                }
                if (typeof txt === 'string') el.textContent = txt;
                return el;
            }
            function fmt(n){ return Number(n || 0).toLocaleString('id-ID'); }
            function fmtPct(v){ return Number(v || 0).toFixed(1).replace('.', ',') + '%'; }
            function pad2(n){ return (n < 10 ? '0' : '') + String(n); }
            function lastDayOf(yr, mo){
                var d = new Date(Date.UTC(yr, mo, 0));
                return yr + '-' + pad2(mo) + '-' + pad2(d.getUTCDate());
            }
            function isDoneStatus(st){
                var s = String(st || '').toLowerCase();
                if (/\bbelum\b/.test(s)) return false;
                return /(minutasi|putus|dikabulkan|ditolak|selesai|cabut|gugur|verstek)/.test(s);
            }
            function isSidangStatus(st){
                var s = String(st || '').toLowerCase();
                return !isDoneStatus(s) && (s.indexOf('sidang') !== -1 || s.indexOf('penetapan') !== -1 || s.indexOf('pmh') !== -1 || s.indexOf('phs') !== -1);
            }
            function curYear(){ return yrSel ? (parseInt(yrSel.value, 10) || initYr) : initYr; }
            function curMaxMo(){ return moSel ? (parseInt(moSel.value, 10) || initMo) : initMo; }
            function hasPeriodStats(){ return Boolean(yrSel && moSel && yearKeys.length > 0); }

            function getWindow(overrideMo){
                var yr = curYear();
                var maxMo = curMaxMo();
                var useMo = (overrideMo !== undefined && overrideMo !== null) ? overrideMo : state.month;
                if (useMo > 0) {
                    return { yr: yr, mo: useMo, start: yr + '-' + pad2(useMo) + '-01', end: lastDayOf(yr, useMo) };
                }
                return { yr: yr, mo: 0, start: yr + '-01-01', end: lastDayOf(yr, maxMo) };
            }

            function filterCases(opts){
                var o = opts || {};
                var ignorePer = (o.ignorePeriod !== undefined) ? o.ignorePeriod : state.ignorePeriod;
                var useMo = (o.month !== undefined) ? o.month : state.month;
                var bucket = (o.bucket !== undefined) ? o.bucket : state.bucket;
                var klas = String((o.klas !== undefined) ? o.klas : state.klas).toLowerCase();
                var jenis = String((o.jenis !== undefined) ? o.jenis : state.jenis).toLowerCase();
                var jp = String((o.jp !== undefined) ? o.jp : state.jp).toLowerCase();
                var q = String((o.q !== undefined) ? o.q : state.q).trim().toLowerCase();
                var win = getWindow(useMo);
                var applyPer = hasPeriodStats() && !ignorePer;

                return allCases.filter(function(c){
                    var tymd = c.tymd || '';
                    var pymd = c.pymd || '';
                    var isSisaLalu = false;
                    var isDiterima = false;
                    var isBeban = false;
                    var isDiputus = false;
                    var isSisa = false;

                    if (applyPer && tymd) {
                        isSisaLalu = (tymd < win.start && (!pymd || pymd >= win.start));
                        isDiterima = (tymd >= win.start && tymd <= win.end);
                        isBeban = isSisaLalu || isDiterima;
                        isDiputus = isBeban && (pymd ? (pymd >= win.start && pymd <= win.end) : isDoneStatus(c.st));
                        isSisa = isBeban && (pymd ? (pymd > win.end) : !isDoneStatus(c.st));
                        if (!isBeban) return false;
                    } else {
                        isBeban = true;
                        isSisaLalu = tymd ? (tymd < win.start) : false;
                        isDiterima = tymd ? (tymd >= win.start && tymd <= win.end) : true;
                        isDiputus = Boolean(pymd) || isDoneStatus(c.st);
                        isSisa = !isDiputus;
                    }

                    if (bucket === 'sisa_lalu' && !isSisaLalu) return false;
                    if (bucket === 'diterima' && !isDiterima) return false;
                    if (bucket === 'diputus' && !isDiputus) return false;
                    if (bucket === 'sisa' && !isSisa) return false;
                    if (bucket === 'ecourt' && !c.ec) return false;

                    if (klas && String(c.klas || '').toLowerCase() !== klas) return false;
                    if (jenis && String(c.jns || '').toLowerCase() !== jenis) return false;
                    if (jp) {
                        var cJp = String(c.jp || '').toLowerCase();
                        var cSt = String(c.st || '').toLowerCase();
                        if (cJp !== jp && cSt.indexOf(jp) === -1) return false;
                    }
                    if (q) {
                        var hay = (String(c.no || '') + ' ' + String(c.klas || '') + ' ' + String(c.info || '') + ' ' + String(c.st || '') + ' ' + String(c.tgl || '') + ' ' + String(c.ptgl || '')).toLowerCase();
                        if (hay.indexOf(q) === -1) return false;
                    }
                    return true;
                });
            }

            function renderActiveHighlights(){
                root.querySelectorAll('[data-st-drill-bucket].is-drill-active').forEach(function(el){
                    el.classList.remove('is-drill-active');
                });
                if (state.bucket && state.bucket !== 'all') {
                    root.querySelectorAll('.pa-st-kpi[data-st-drill-bucket="' + state.bucket + '"], .pa-st-hbar-row[data-st-drill-bucket="' + state.bucket + '"]').forEach(function(el){
                        el.classList.add('is-drill-active');
                    });
                }
                root.querySelectorAll('[data-st-bucket-btn]').forEach(function(btn){
                    var b = btn.getAttribute('data-st-bucket-btn') || 'all';
                    btn.classList.toggle('is-active', b === (state.bucket || 'all'));
                });
                root.querySelectorAll('[data-st-drill-klas]').forEach(function(el){
                    el.classList.toggle('is-drill-active', Boolean(state.klas) && (el.getAttribute('data-st-drill-klas') || '').toLowerCase() === state.klas.toLowerCase());
                });
                root.querySelectorAll('[data-st-drill-jenis]').forEach(function(el){
                    el.classList.toggle('is-drill-active', Boolean(state.jenis) && (el.getAttribute('data-st-drill-jenis') || '').toLowerCase() === state.jenis.toLowerCase());
                });
                root.querySelectorAll('[data-st-drill-jp]').forEach(function(el){
                    el.classList.toggle('is-drill-active', Boolean(state.jp) && (el.getAttribute('data-st-drill-jp') || '').toLowerCase() === state.jp.toLowerCase());
                });
            }

            function renderChips(){
                if (!chipsEl) return;
                clearEl(chipsEl);
                var yr = curYear();
                var maxMo = curMaxMo();
                var makeChip = function(label, onRemove){
                    var chip = mkEl('span', { className: 'pa-st-chip' });
                    chip.appendChild(document.createTextNode(label));
                    if (onRemove) {
                        var btn = mkEl('button', { type: 'button', className: 'pa-st-chip-x', 'aria-label': 'Hapus filter ' + label }, '×');
                        btn.addEventListener('click', onRemove);
                        chip.appendChild(btn);
                    }
                    chipsEl.appendChild(chip);
                };
                if (hasPeriodStats() && !state.ignorePeriod) {
                    if (state.month > 0) {
                        makeChip('Bulan: ' + (monthNames[state.month] || ('Bln ' + state.month)) + ' ' + yr, function(){
                            state.month = 0; state.page = 1; renderCaseTable();
                        });
                    } else {
                        makeChip('Periode: s.d. ' + (monthNames[maxMo] || ('Bln ' + maxMo)) + ' ' + yr, null);
                    }
                } else if (state.ignorePeriod) {
                    makeChip('Rentang: Semua Data Tersedia', function(){
                        state.ignorePeriod = false; state.page = 1; renderCaseTable();
                    });
                }
                if (state.bucket && state.bucket !== 'all') {
                    makeChip('Kategori: ' + (bucketLabels[state.bucket] || state.bucket), function(){
                        state.bucket = 'all'; state.page = 1; renderCaseTable();
                    });
                }
                if (state.jenis) {
                    makeChip('Jenis: ' + state.jenis, function(){
                        state.jenis = ''; state.page = 1; renderCaseTable();
                    });
                }
                if (state.klas) {
                    makeChip('Klasifikasi: ' + state.klas, function(){
                        state.klas = ''; if (klasSel) klasSel.value = ''; state.page = 1; renderCaseTable();
                    });
                }
                if (state.jp) {
                    makeChip('Putusan: ' + state.jp, function(){
                        state.jp = ''; state.page = 1; renderCaseTable();
                    });
                }
                if (state.q.trim() !== '') {
                    makeChip('Cari: "' + state.q.trim() + '"', function(){
                        state.q = ''; if (qInp) qInp.value = ''; state.page = 1; renderCaseTable();
                    });
                }
                var hasAnyReset = (state.month > 0 || state.bucket !== 'all' || state.jenis || state.klas || state.jp || state.q.trim() !== '' || state.ignorePeriod);
                if (hasAnyReset) {
                    var rst = mkEl('button', { type: 'button', className: 'pa-st-chip-reset' }, 'Reset Filter');
                    rst.addEventListener('click', function(){
                        state.month = 0; state.bucket = 'all'; state.jenis = ''; state.klas = ''; state.jp = ''; state.q = ''; state.ignorePeriod = false; state.page = 1;
                        if (qInp) qInp.value = '';
                        if (klasSel) klasSel.value = '';
                        renderCaseTable();
                    });
                    chipsEl.appendChild(rst);
                }
            }

            function renderCaseTable(){
                renderActiveHighlights();
                renderChips();
                if (!tbodyEl) return;

                var matched = filterCases();
                if (countBadge) countBadge.textContent = String(filterCases({ month: 0, bucket: 'all', klas: '', jenis: '', jp: '', q: '' }).length);

                if (noticeEl) {
                    clearEl(noticeEl);
                    if (matched.length === 0 && allCases.length > 0 && hasPeriodStats() && !state.ignorePeriod && caseMeta.source !== 'lipa1_import') {
                        noticeEl.hidden = false;
                        noticeEl.appendChild(document.createTextNode('Tidak ada perkara Live SIPP dalam rentang bulan yang dipilih. '));
                        var showAllBtn = mkEl('button', { type: 'button', className: 'pa-st-pg-btn' }, 'Tampilkan Semua Perkara Terbaru Live SIPP (' + allCases.length + ')');
                        showAllBtn.addEventListener('click', function(){
                            state.ignorePeriod = true; state.month = 0; state.page = 1; renderCaseTable();
                        });
                        noticeEl.appendChild(showAllBtn);
                    } else {
                        noticeEl.hidden = true;
                    }
                }

                var total = matched.length;
                var totalPages = Math.max(1, Math.ceil(total / state.perPage));
                if (state.page > totalPages) state.page = totalPages;
                if (state.page < 1) state.page = 1;
                var startIdx = (state.page - 1) * state.perPage;
                var slice = matched.slice(startIdx, startIdx + state.perPage);

                clearEl(tbodyEl);
                if (!slice.length) {
                    var colSpan = hasDetailCol ? 6 : 5;
                    var emptyTr = mkEl('tr');
                    var emptyTd = mkEl('td', { colspan: String(colSpan), className: 'pa-st-case-empty' }, 'Tidak ada perkara yang cocok dengan filter aktif.');
                    emptyTr.appendChild(emptyTd);
                    tbodyEl.appendChild(emptyTr);
                } else {
                    slice.forEach(function(it){
                        var tr = mkEl('tr');
                        var td1 = mkEl('td', { 'data-label': 'Nomor Perkara' });
                        var d1 = mkEl('div');
                        d1.appendChild(mkEl('span', { className: 'pa-slp-no' }, it.no || ''));
                        d1.appendChild(mkEl('span', { className: 'pa-slp-date' }, it.tgl || '—'));
                        td1.appendChild(d1);

                        var td2 = mkEl('td', { 'data-label': 'Klasifikasi' });
                        td2.appendChild(mkEl('span', { className: 'pa-slp-klas' }, it.klas || '—'));

                        var td3 = mkEl('td', { 'data-label': infoColLabel });
                        td3.appendChild(mkEl('span', { className: 'pa-slp-pihak' }, it.info || '—'));

                        var td4 = mkEl('td', { 'data-label': 'Status & Putusan' });
                        var d4 = mkEl('div');
                        var stCls = 'pa-slp-status' + (isDoneStatus(it.st) ? ' is-done' : (isSidangStatus(it.st) ? ' is-sidang' : ''));
                        d4.appendChild(mkEl('span', { className: stCls }, it.st || '—'));
                        if (it.ptgl) {
                            d4.appendChild(mkEl('span', { className: 'pa-slp-date' }, 'Putus: ' + it.ptgl));
                        }
                        td4.appendChild(d4);

                        var td5 = mkEl('td', { 'data-label': 'Lama' });
                        td5.appendChild(mkEl('span', { className: 'pa-slp-lama' }, it.lama || '—'));

                        tr.appendChild(td1); tr.appendChild(td2); tr.appendChild(td3); tr.appendChild(td4); tr.appendChild(td5);
                        if (hasDetailCol) {
                            var td6 = mkEl('td', { 'data-label': 'Tautan', style: 'text-align:right;' });
                            if (it.url && /^https?:\/\//i.test(it.url)) {
                                td6.appendChild(mkEl('a', { className: 'pa-slp-detil', href: it.url, target: '_blank', rel: 'noopener noreferrer' }, 'Detil ↗'));
                            } else {
                                td6.textContent = '—';
                            }
                            tr.appendChild(td6);
                        }
                        tbodyEl.appendChild(tr);
                    });
                }

                if (sumEl) {
                    if (total === 0) {
                        sumEl.textContent = 'Menampilkan 0 perkara';
                    } else {
                        sumEl.textContent = 'Menampilkan ' + fmt(startIdx + 1) + '–' + fmt(Math.min(startIdx + slice.length, total)) + ' dari ' + fmt(total) + ' perkara cocok';
                    }
                }
                if (pgInfoEl) pgInfoEl.textContent = 'Hal ' + state.page + ' / ' + totalPages;
                if (pgPrev) pgPrev.disabled = (state.page <= 1);
                if (pgNext) pgNext.disabled = (state.page >= totalPages);
            }

            function getDrillSpec(el){
                if (!el || !el.getAttribute) return null;
                var moAttr = el.getAttribute('data-st-drill-month');
                var bAttr = el.getAttribute('data-st-drill-bucket');
                var kAttr = el.getAttribute('data-st-drill-klas');
                var jAttr = el.getAttribute('data-st-drill-jenis');
                var jpAttr = el.getAttribute('data-st-drill-jp');
                if (moAttr === null && bAttr === null && kAttr === null && jAttr === null && jpAttr === null) return null;
                return {
                    month: moAttr !== null ? (parseInt(moAttr, 10) || 0) : null,
                    bucket: bAttr !== null ? bAttr : null,
                    klas: kAttr !== null ? kAttr : null,
                    jenis: jAttr !== null ? jAttr : null,
                    jp: jpAttr !== null ? jpAttr : null
                };
            }

            function applyDrill(spec, shouldScroll){
                if (!spec) return;
                state.ignorePeriod = false;
                state.month = (spec.month !== null) ? spec.month : 0;
                state.bucket = (spec.bucket !== null) ? spec.bucket : (spec.jp ? 'diputus' : 'all');
                state.klas = (spec.klas !== null) ? spec.klas : '';
                state.jenis = (spec.jenis !== null) ? spec.jenis : '';
                state.jp = (spec.jp !== null) ? spec.jp : '';
                state.page = 1;
                if (klasSel) klasSel.value = state.klas;
                renderCaseTable();
                if (shouldScroll && panelEl && typeof panelEl.scrollIntoView === 'function') {
                    panelEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }

            function hideTip(){
                if (tipEl) tipEl.hidden = true;
            }
            function showTipFor(el, clientX, clientY){
                if (!tipEl) return;
                var spec = getDrillSpec(el);
                if (!spec) { hideTip(); return; }
                var previewOpts = {
                    month: (spec.month !== null) ? spec.month : 0,
                    bucket: (spec.bucket !== null) ? spec.bucket : (spec.jp ? 'diputus' : 'all'),
                    klas: (spec.klas !== null) ? spec.klas : '',
                    jenis: (spec.jenis !== null) ? spec.jenis : '',
                    jp: (spec.jp !== null) ? spec.jp : '',
                    q: '',
                    ignorePeriod: false
                };
                var matches = filterCases(previewOpts);
                var titleParts = [];
                if (spec.month !== null && spec.month > 0) titleParts.push((monthNames[spec.month] || ('Bln ' + spec.month)) + ' ' + curYear());
                if (spec.klas) titleParts.push(spec.klas);
                if (spec.jenis) titleParts.push(spec.jenis);
                if (spec.jp) titleParts.push('Putusan: ' + spec.jp);
                if (!titleParts.length || (spec.bucket && spec.bucket !== 'all')) {
                    titleParts.push(bucketLabels[previewOpts.bucket] || 'Semua Perkara');
                }
                clearEl(tipEl);
                tipEl.appendChild(mkEl('div', { className: 'pa-st-tip-title' }, titleParts.join(' · ')));
                tipEl.appendChild(mkEl('div', { className: 'pa-st-tip-cnt' }, allCases.length ? (fmt(matches.length) + ' perkara cocok pada daftar impor/SIPP') : 'Belum ada rincian daftar perkara terhubung'));
                if (matches.length) {
                    var ul = mkEl('ul', { className: 'pa-st-tip-list' });
                    matches.slice(0, 3).forEach(function(mc){
                        ul.appendChild(mkEl('li', null, mc.no + (mc.klas ? (' — ' + mc.klas) : '')));
                    });
                    tipEl.appendChild(ul);
                }
                tipEl.appendChild(mkEl('div', { className: 'pa-st-tip-cta' }, 'Klik untuk membuka & menyaring tabel Daftar Perkara ↓'));
                tipEl.hidden = false;

                var rect = el.getBoundingClientRect();
                var x = (typeof clientX === 'number' && clientX > 0) ? (clientX + 14) : (rect.left + rect.width / 2 - 120);
                var y = (typeof clientY === 'number' && clientY > 0) ? (clientY + 14) : (rect.bottom + 8);
                var tw = tipEl.offsetWidth || 260;
                var th = tipEl.offsetHeight || 110;
                if (x + tw > window.innerWidth - 12) x = Math.max(12, window.innerWidth - tw - 12);
                if (y + th > window.innerHeight - 12) y = Math.max(12, (rect.top > th + 12 ? rect.top - th - 8 : window.innerHeight - th - 12));
                tipEl.style.left = Math.round(x) + 'px';
                tipEl.style.top = Math.round(y) + 'px';
            }

            function rebuildMonths(yr){
                if (!moSel) return;
                var ym = byYear[yr] || {};
                var keys = Object.keys(ym).map(function(k){ return parseInt(k, 10); }).sort(function(a,b){ return a - b; });
                var maxM = keys.length ? keys[keys.length - 1] : 12;
                var prevM = parseInt(moSel.value, 10) || maxM;
                clearEl(moSel);
                for (var m = 1; m <= 12; m++) {
                    if (!ym[m] && m > maxM) continue;
                    var opt = mkEl('option', { value: String(m) }, monthNames[m] || ('Bulan ' + m));
                    moSel.appendChild(opt);
                }
                moSel.value = ym[prevM] ? String(prevM) : String(maxM);
            }

            function renderSvg(yr, maxMo){
                var ym = byYear[yr] || {};
                var wrap = root.querySelector('[data-st-svg-wrap]');
                if (!wrap) return;
                var ms = [];
                var maxV = 10;
                var hasEc = false;
                for (var m = 1; m <= maxMo; m++) {
                    var row = ym[m] || { month: m, short: (['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'])[m], diterima: 0, diputus: 0, ecourt: 0, sisa: 0 };
                    ms.push(row);
                    if (row.ecourt > 0) hasEc = true;
                    maxV = Math.max(maxV, row.diterima, row.diputus, row.ecourt, row.sisa);
                }
                var niceMax = Math.max(10, Math.ceil(maxV / 10) * 10);
                var step = Math.ceil(niceMax / 4 / 5) * 5;
                niceMax = step * 4;

                var W = 880, H = 290, padL = 46, padR = 20, padT = 20, padB = 34;
                var cw = W - padL - padR, ch = H - padT - padB;
                var slot = cw / Math.max(1, ms.length);
                var barCount = hasEc ? 3 : 2;
                var bw = Math.min(20, Math.max(7, Math.floor((slot * 0.66) / barCount)));
                var svg = svgEl('svg', { 'class': 'pa-st-svg', viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': 'Grafik Perkembangan Perkara per Bulan' });
                for (var g = 0; g <= 4; g++) {
                    var yVal = g * step;
                    var yPos = (padT + ch - (yVal / niceMax) * ch).toFixed(1);
                    svg.appendChild(svgEl('line', { x1: padL, y1: yPos, x2: W - padR, y2: yPos, 'class': 'pa-st-gridline' }));
                    svg.appendChild(svgEl('text', { x: padL - 8, y: (parseFloat(yPos) + 4).toFixed(1), 'text-anchor': 'end', 'class': 'pa-st-axis-lbl' }, String(yVal)));
                }
                var linePts = [];
                ms.forEach(function(r, idx){
                    var mNum = idx + 1;
                    var cx = padL + slot * idx + slot / 2;
                    var vals = hasEc ? [r.diterima, r.diputus, r.ecourt] : [r.diterima, r.diputus];
                    var cols = hasEc ? ['#056e4f', '#d99316', '#1d8496'] : ['#056e4f', '#d99316'];
                    var labels = hasEc ? ['Masuk', 'Putus', 'e-Court'] : ['Masuk', 'Putus'];
                    var buckets = hasEc ? ['diterima', 'diputus', 'ecourt'] : ['diterima', 'diputus'];
                    var totW = vals.length * bw + (vals.length - 1) * 3;
                    var startX = cx - totW / 2;
                    vals.forEach(function(v, vi){
                        var bh = Math.max(0, (v / niceMax) * ch);
                        var bx = (startX + vi * (bw + 3)).toFixed(1);
                        var by = (padT + ch - bh).toFixed(1);
                        var tipTx = r.short + ' — ' + labels[vi] + ': ' + fmt(v);
                        var rect = svgEl('rect', {
                            x: bx, y: by, width: bw, height: bh.toFixed(1), rx: '3', fill: cols[vi],
                            'class': 'pa-st-bar-hit', tabindex: '0', role: 'button',
                            'data-st-drill-month': String(mNum),
                            'data-st-drill-bucket': buckets[vi],
                            'aria-label': tipTx + '. Klik untuk lihat daftar perkara.'
                        });
                        rect.appendChild(svgEl('title', null, tipTx));
                        svg.appendChild(rect);
                    });
                    var ly = (padT + ch - (r.sisa / niceMax) * ch).toFixed(1);
                    linePts.push([cx.toFixed(1), ly, r.sisa, r.short, mNum]);
                    var axLbl = svgEl('text', {
                        x: cx.toFixed(1), y: H - 10, 'text-anchor': 'middle',
                        'class': 'pa-st-axis-lbl is-clickable', tabindex: '0', role: 'button',
                        'data-st-drill-month': String(mNum),
                        'data-st-drill-bucket': 'all',
                        'aria-label': 'Lihat daftar perkara bulan ' + r.short + ' ' + yr
                    }, r.short);
                    svg.appendChild(axLbl);
                });
                if (linePts.length > 1) {
                    svg.appendChild(svgEl('polyline', { fill: 'none', stroke: '#b5453a', 'stroke-width': '2.4', points: linePts.map(function(p){ return p[0] + ',' + p[1]; }).join(' ') }));
                }
                linePts.forEach(function(p){
                    var tipTx = p[3] + ' — Sisa Perkara: ' + fmt(p[2]);
                    var circ = svgEl('circle', {
                        cx: p[0], cy: p[1], r: '4.5', fill: '#ffffff', stroke: '#b5453a', 'stroke-width': '2.2',
                        'class': 'pa-st-pt-hit', tabindex: '0', role: 'button',
                        'data-st-drill-month': String(p[4]),
                        'data-st-drill-bucket': 'sisa',
                        'aria-label': tipTx + '. Klik untuk lihat daftar perkara.'
                    });
                    circ.appendChild(svgEl('title', null, tipTx));
                    svg.appendChild(circ);
                });
                clearEl(wrap);
                wrap.appendChild(svg);
            }

            function renderBreakdowns(yr, maxMo){
                var ym = byYear[yr] || {};
                var kodeCard = root.querySelector('[data-st-kode-card]');
                var kodeLbl = root.querySelector('[data-st-kode-lbl]');
                var kodePills = root.querySelector('[data-st-kode-pills]');
                var kodeList = root.querySelector('[data-st-kode-list]');
                var jpCard = root.querySelector('[data-st-jp-card]');
                var jpLbl = root.querySelector('[data-st-jp-lbl]');
                var jpList = root.querySelector('[data-st-jp-list]');

                var latestKode = null, latestGug = 0, latestPerm = 0, latestBeban = 0, latestLbl = '';
                var jpAgg = {};
                for (var m = 1; m <= maxMo; m++) {
                    var row = ym[m];
                    if (!row) continue;
                    if (row.kode_perkara && Object.keys(row.kode_perkara).length) {
                        latestKode = row.kode_perkara;
                        latestGug = row.gugatan || 0;
                        latestPerm = row.permohonan || 0;
                        latestBeban = row.beban || 0;
                        latestLbl = row.label || ((monthNames[m] || '') + ' ' + yr);
                    }
                    if (row.jenis_putusan) {
                        Object.keys(row.jenis_putusan).forEach(function(k){
                            jpAgg[k] = (jpAgg[k] || 0) + (row.jenis_putusan[k] || 0);
                        });
                    }
                }

                if (kodeCard && kodeList) {
                    if (!latestKode) {
                        kodeCard.hidden = true;
                    } else {
                        kodeCard.hidden = false;
                        if (kodeLbl) kodeLbl.textContent = latestLbl;
                        if (kodePills) {
                            clearEl(kodePills);
                            if (latestGug > 0 || latestPerm > 0) {
                                kodePills.hidden = false;
                                var pG = mkEl('button', { type: 'button', className: 'pa-stat-pill is-interactive', 'data-st-drill-jenis': 'Gugatan' }, 'Gugatan (Pdt.G): ');
                                pG.appendChild(mkEl('strong', null, fmt(latestGug)));
                                var pP = mkEl('button', { type: 'button', className: 'pa-stat-pill is-interactive', 'data-st-drill-jenis': 'Permohonan' }, 'Permohonan (Pdt.P): ');
                                pP.appendChild(mkEl('strong', null, fmt(latestPerm)));
                                kodePills.appendChild(pG);
                                kodePills.appendChild(pP);
                            } else {
                                kodePills.hidden = true;
                            }
                        }
                        var kEntries = Object.keys(latestKode).map(function(k){ return [k, latestKode[k]]; }).sort(function(a,b){ return b[1] - a[1]; }).slice(0, 10);
                        var kSum = kEntries.reduce(function(acc, pair){ return acc + pair[1]; }, 0);
                        var kDenom = latestBeban > 0 ? latestBeban : Math.max(1, kSum);
                        clearEl(kodeList);
                        kEntries.forEach(function(pair){
                            var pct = Math.min(100, (pair[1] / kDenom) * 100);
                            var rowEl = mkEl('div', { className: 'pa-stat-bd-row is-interactive', role: 'button', tabindex: '0', 'data-st-drill-klas': pair[0], 'aria-label': 'Lihat perkara klasifikasi ' + pair[0] });
                            var lblEl = mkEl('div', { className: 'pa-stat-bd-lbl' });
                            lblEl.appendChild(mkEl('span', null, pair[0]));
                            var stEl = mkEl('strong', null, fmt(pair[1]) + ' ');
                            stEl.appendChild(mkEl('small', null, '(' + fmtPct(pct) + ')'));
                            lblEl.appendChild(stEl);
                            var bar = mkEl('div', { className: 'pa-prog-bar' });
                            bar.appendChild(mkEl('span', { style: 'width:' + pct.toFixed(1) + '%;' }));
                            rowEl.appendChild(lblEl);
                            rowEl.appendChild(bar);
                            kodeList.appendChild(rowEl);
                        });
                    }
                }

                if (jpCard && jpList) {
                    var jpEntries = Object.keys(jpAgg).map(function(k){ return [k, jpAgg[k]]; }).sort(function(a,b){ return b[1] - a[1]; }).slice(0, 10);
                    if (!jpEntries.length) {
                        jpCard.hidden = true;
                    } else {
                        jpCard.hidden = false;
                        if (jpLbl) jpLbl.textContent = 's.d. ' + (monthNames[maxMo] || ('Bln ' + maxMo)) + ' ' + yr;
                        var jpTot = Math.max(1, jpEntries.reduce(function(acc, p){ return acc + p[1]; }, 0));
                        clearEl(jpList);
                        jpEntries.forEach(function(pair){
                            var pct = Math.min(100, (pair[1] / jpTot) * 100);
                            var rowEl = mkEl('div', { className: 'pa-stat-bd-row is-interactive', role: 'button', tabindex: '0', 'data-st-drill-jp': pair[0], 'aria-label': 'Lihat perkara jenis putusan ' + pair[0] });
                            var lblEl = mkEl('div', { className: 'pa-stat-bd-lbl' });
                            lblEl.appendChild(mkEl('span', null, pair[0]));
                            var stEl = mkEl('strong', null, fmt(pair[1]) + ' ');
                            stEl.appendChild(mkEl('small', null, '(' + fmtPct(pct) + ')'));
                            lblEl.appendChild(stEl);
                            var bar = mkEl('div', { className: 'pa-prog-bar' });
                            bar.appendChild(mkEl('span', { style: 'width:' + pct.toFixed(1) + '%;' }));
                            rowEl.appendChild(lblEl);
                            rowEl.appendChild(bar);
                            jpList.appendChild(rowEl);
                        });
                    }
                }
            }

            function refreshView(){
                if (!hasPeriodStats()) {
                    renderCaseTable();
                    return;
                }
                var yr = curYear();
                var maxMo = curMaxMo();
                var ym = byYear[yr] || {};
                var sisaLalu = 0, diterima = 0, diputus = 0, ecourt = 0, sisa = 0, foundFirst = false;
                for (var m = 1; m <= maxMo; m++) {
                    if (!ym[m]) continue;
                    var row = ym[m];
                    if (!foundFirst) {
                        sisaLalu = row.sisa_lalu || 0;
                        foundFirst = true;
                    }
                    diterima += row.diterima || 0;
                    diputus += row.diputus || 0;
                    ecourt += row.ecourt || 0;
                    sisa = row.sisa || 0;
                }
                var hasEc = ecourt > 0;
                var beban = (sisaLalu > 0 ? sisaLalu : 0) + diterima;
                var ratio = beban > 0 ? Math.min(100, (diputus / beban) * 100) : 0;
                var ecPct = diterima > 0 ? Math.min(100, (ecourt / diterima) * 100) : 0;

                var moName = monthNames[maxMo] || '';
                var cTit = root.querySelector('[data-st-cum-title]');
                var gTit = root.querySelector('[data-st-chart-title]');
                if (cTit) cTit.textContent = 'Keadaan Perkara s.d. Bulan ' + moName + ' ' + yr;
                if (gTit) gTit.textContent = 'Perkembangan Perkara per Bulan ' + yr;

                var setVal = function(k, val, txt){
                    var el = root.querySelector('[data-st-val="' + k + '"]');
                    if (el) el.textContent = txt || fmt(val);
                };
                setVal('sisa_lalu', sisaLalu);
                setVal('diterima', diterima);
                setVal('diputus', diputus);
                setVal('ecourt', ecourt, hasEc ? fmt(ecourt) : '—');
                setVal('sisa', sisa);
                var ecSub = root.querySelector('[data-st-ecourt-sub]');
                if (ecSub) ecSub.textContent = hasEc ? (fmtPct(ecPct) + ' dari perkara masuk') : 'Belum tercatat';

                var legEc = root.querySelector('[data-st-leg-ec]');
                if (legEc) {
                    if (hasEc) legEc.removeAttribute('hidden'); else legEc.setAttribute('hidden', '');
                }

                var barMax = Math.max(1, sisaLalu, diterima, diputus, ecourt, sisa);
                [['sisa_lalu', sisaLalu], ['diterima', diterima], ['diputus', diputus], ['ecourt', ecourt], ['sisa', sisa]].forEach(function(pair){
                    var rowEl = root.querySelector('[data-st-hbar="' + pair[0] + '"]');
                    if (!rowEl) return;
                    var sp = rowEl.querySelector('.pa-st-hbar-track > span');
                    var nm = rowEl.querySelector('.pa-st-hbar-num');
                    var wPct = pair[1] > 0 ? Math.max(3, Math.min(100, (pair[1] / barMax) * 100)) : 0;
                    if (sp) sp.style.width = wPct.toFixed(1) + '%';
                    if (nm) nm.textContent = (pair[0] === 'ecourt' && !hasEc) ? '—' : fmt(pair[1]);
                });

                var rn = root.querySelector('[data-st-ratio-note]');
                if (rn) {
                    clearEl(rn);
                    rn.appendChild(document.createTextNode('Rasio penyelesaian: '));
                    rn.appendChild(mkEl('strong', null, fmtPct(ratio)));
                    rn.appendChild(document.createTextNode(' (perkara putus dibanding beban perkara ' + fmt(beban) + ')'));
                    if (hasEc) {
                        rn.appendChild(document.createTextNode(' · Perkara masuk via e-Court: '));
                        rn.appendChild(mkEl('strong', null, fmtPct(ecPct)));
                    }
                }

                root.querySelectorAll('tr[data-stat-row-yr]').forEach(function(tr){
                    tr.style.display = (tr.getAttribute('data-stat-row-yr') === String(yr)) ? '' : 'none';
                });

                if (state.month > maxMo) state.month = 0;
                renderSvg(yr, maxMo);
                renderBreakdowns(yr, maxMo);
                renderCaseTable();
            }

            if (yrSel) {
                yrSel.addEventListener('change', function(){
                    state.month = 0; state.page = 1;
                    rebuildMonths(parseInt(yrSel.value, 10));
                    refreshView();
                });
            }
            if (moSel) {
                moSel.addEventListener('change', function(){
                    state.month = 0; state.page = 1;
                    refreshView();
                });
            }

            if (qInp) {
                qInp.addEventListener('input', function(){
                    state.q = qInp.value || ''; state.page = 1; renderCaseTable();
                });
            }
            if (klasSel) {
                klasSel.addEventListener('change', function(){
                    state.klas = klasSel.value || ''; state.page = 1; renderCaseTable();
                });
            }
            if (ppSel) {
                ppSel.addEventListener('change', function(){
                    state.perPage = parseInt(ppSel.value, 10) || 15; state.page = 1; renderCaseTable();
                });
            }
            root.querySelectorAll('[data-st-bucket-btn]').forEach(function(btn){
                btn.addEventListener('click', function(){
                    state.bucket = btn.getAttribute('data-st-bucket-btn') || 'all'; state.page = 1; renderCaseTable();
                });
            });
            if (pgPrev) pgPrev.addEventListener('click', function(){ state.page--; renderCaseTable(); });
            if (pgNext) pgNext.addEventListener('click', function(){ state.page++; renderCaseTable(); });

            var drillSelector = '[data-st-drill-bucket],[data-st-drill-month],[data-st-drill-klas],[data-st-drill-jenis],[data-st-drill-jp]';
            root.addEventListener('click', function(e){
                var trg = e.target && e.target.closest ? e.target.closest(drillSelector) : null;
                if (!trg || !root.contains(trg)) return;
                hideTip();
                applyDrill(getDrillSpec(trg), true);
            });
            root.addEventListener('keydown', function(e){
                if (e.key === 'Escape') { hideTip(); return; }
                if (e.key !== 'Enter' && e.key !== ' ') return;
                var trg = e.target && e.target.closest ? e.target.closest(drillSelector) : null;
                if (!trg || !root.contains(trg)) return;
                if (trg.tagName && trg.tagName.toLowerCase() === 'button') return;
                e.preventDefault();
                hideTip();
                applyDrill(getDrillSpec(trg), true);
            });
            root.addEventListener('mouseover', function(e){
                var trg = e.target && e.target.closest ? e.target.closest(drillSelector) : null;
                if (!trg || !root.contains(trg)) return;
                showTipFor(trg, e.clientX, e.clientY);
            });
            root.addEventListener('mousemove', function(e){
                var trg = e.target && e.target.closest ? e.target.closest(drillSelector) : null;
                if (!trg || !root.contains(trg)) { hideTip(); return; }
                if (tipEl && !tipEl.hidden) showTipFor(trg, e.clientX, e.clientY);
            });
            root.addEventListener('mouseout', function(e){
                var trg = e.target && e.target.closest ? e.target.closest(drillSelector) : null;
                if (!trg) return;
                var rel = e.relatedTarget;
                if (!rel || !trg.contains(rel)) hideTip();
            });
            root.addEventListener('focusin', function(e){
                var trg = e.target && e.target.closest ? e.target.closest(drillSelector) : null;
                if (!trg || !root.contains(trg)) return;
                showTipFor(trg, 0, 0);
            });
            root.addEventListener('focusout', function(){ hideTip(); });

            // Baca parameter deep-link URL (?perkara_bucket=..., ?perkara_q=..., dll.)
            var params = (window.URLSearchParams) ? new URLSearchParams(window.location.search || '') : null;
            var didDeepLink = false;
            if (params) {
                var pYr = parseInt(params.get('perkara_year') || '', 10);
                if (pYr && yrSel && byYear[pYr]) {
                    yrSel.value = String(pYr);
                    rebuildMonths(pYr);
                    didDeepLink = true;
                }
                var pMo = parseInt(params.get('perkara_month') || '', 10);
                if (pMo >= 1 && pMo <= 12) { state.month = pMo; didDeepLink = true; }
                var pB = params.get('perkara_bucket');
                if (pB && bucketLabels[pB]) { state.bucket = pB; didDeepLink = true; }
                var pK = params.get('perkara_klas');
                if (pK) { state.klas = pK; if (klasSel) klasSel.value = pK; didDeepLink = true; }
                var pJ = params.get('perkara_jenis');
                if (pJ === 'Gugatan' || pJ === 'Permohonan') { state.jenis = pJ; didDeepLink = true; }
                var pJp = params.get('perkara_jp');
                if (pJp) { state.jp = pJp; didDeepLink = true; }
                var pQ = params.get('perkara_q');
                if (pQ) { state.q = pQ; if (qInp) qInp.value = pQ; didDeepLink = true; }
            }

            if (hasPeriodStats()) {
                refreshView();
            } else {
                renderCaseTable();
            }
            if ((didDeepLink || window.location.hash === '#daftar-perkara') && panelEl && typeof panelEl.scrollIntoView === 'function') {
                window.setTimeout(function(){ panelEl.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 120);
            }
        })();
    </script>
    <?php endif; ?>
    <?php
    return (string) ob_get_clean();
});

// Strip Ringkasan Kinerja (KPI Bar) 4 Indikator Utama
function pa_portal_render_kpi_bar(string $title = ''): string {
    $cfg      = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $resolved = pa_portal_resolve_statistik_data();
    $sorted   = is_array($resolved['rows'] ?? null) ? $resolved['rows'] : array();
    $yrData   = pa_portal_filter_statistik_latest_year($sorted);
    $rows     = !empty($yrData['rows']) ? $yrData['rows'] : $sorted;
    $totIn    = 0;
    $totOut   = 0;
    foreach ($rows as $r) {
        $m = json_decode((string) ($r['meta_json'] ?? ''), true);
        if (!is_array($m)) {
            $m = array();
        }
        $totIn  += (int) ($m['diterima'] ?? 0);
        $totOut += (int) ($m['diputus'] ?? 0);
    }
    $ratio    = $totIn > 0 ? round(($totOut / $totIn) * 100, 1) : 0;
    $skm      = trim((string) ($cfg['home_survey_skm'] ?? '4.00 / 4.00')) ?: '4.00 / 4.00';
    $skmPer   = trim((string) ($cfg['home_survey_period'] ?? 'Triwulan III')) ?: 'Triwulan III';
    $statUrl  = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('statistik-perkara') : home_url('/statistik-perkara/');
    $survUrl  = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('survei-pelayanan') : home_url('/survei-pelayanan/');

    ob_start();
    ?>
    <section class="pa-kpi-bar pa-hg-flush" aria-label="<?php echo esc_attr($title ?: 'Ringkasan Kinerja Pelayanan'); ?>">
        <a class="pa-kpi-bar-item" href="<?php echo esc_url($statUrl); ?>">
            <span class="pa-kb-lbl">Perkara Diterima</span>
            <strong class="pa-kb-val"><?php echo esc_html(number_format($totIn, 0, ',', '.')); ?></strong>
            <span class="pa-kb-sub">Akumulasi rekapitulasi</span>
        </a>
        <a class="pa-kpi-bar-item" href="<?php echo esc_url($statUrl); ?>">
            <span class="pa-kb-lbl">Perkara Diputus</span>
            <strong class="pa-kb-val"><?php echo esc_html(number_format($totOut, 0, ',', '.')); ?></strong>
            <span class="pa-kb-sub">Putusan &amp; penetapan</span>
        </a>
        <a class="pa-kpi-bar-item is-highlight" href="<?php echo esc_url($statUrl); ?>">
            <span class="pa-kb-lbl">Rasio Penyelesaian</span>
            <strong class="pa-kb-val"><?php echo esc_html((string) $ratio); ?>%</strong>
            <span class="pa-kb-sub">Kinerja penyelesaian perkara</span>
        </a>
        <a class="pa-kpi-bar-item" href="<?php echo esc_url($survUrl); ?>">
            <span class="pa-kb-lbl">Indeks Kepuasan (SKM)</span>
            <strong class="pa-kb-val"><?php echo esc_html($skm); ?></strong>
            <span class="pa-kb-sub"><?php echo esc_html($skmPer); ?> · Mutu Pelayanan</span>
        </a>
    </section>
    <?php
    return (string) ob_get_clean();
}
add_shortcode('pa_kpi_bar', static function ($atts = array()) {
    $a = shortcode_atts(array('title' => 'Ringkasan Kinerja Pelayanan'), $atts, 'pa_kpi_bar');
    return pa_portal_render_kpi_bar((string) $a['title']);
});

// Blok Khusus Inovasi Layanan Satker
function pa_portal_render_inovasi_grid(string $title = 'Inovasi Layanan Satker', int $limit = 12): string {
    $limit    = max(2, min(20, $limit));
    $rows     = pa_portal_get_records('inovasi', $limit);
    $isSample = empty($rows);
    $adminTip = function_exists('pa_sinova_frontend_admin_tip')
        ? pa_sinova_frontend_admin_tip(
            $isSample
                ? 'Menampilkan kartu layanan standar karena daftar Inovasi Layanan belum diisi. Tambahkan inovasi unggulan satker melalui SINOVA Hub → Data Operasional → Inovasi Layanan.'
                : 'Kelola atau perbarui kartu inovasi layanan melalui SINOVA Hub → Data Operasional → Inovasi Layanan.',
            'data'
        )
        : '';
    if ($isSample) {
        $resolveU = static function (string $slug): string {
            return function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url($slug) : home_url('/' . ltrim($slug, '/') . '/');
        };
        $rows = array(
            array(
                'title'     => 'PTSP Terpadu & Informasi Publik',
                'subtitle'  => 'Pelayanan administrasi perkara, pengambilan produk pengadilan, & meja informasi satu pintu.',
                'category'  => 'Layanan Utama',
                'meta_json' => wp_json_encode(array('app_url' => $resolveU('prosedur-berperkara'), 'badge' => 'PTSP Resmi')),
            ),
            array(
                'title'     => 'Pendaftaran Perkara Online (e-Court)',
                'subtitle'  => 'Kemudahan pendaftaran perkara, taksiran panjar elektronik (e-Payment), & e-Litigasi.',
                'category'  => 'Layanan Elektronik',
                'meta_json' => wp_json_encode(array('app_url' => $resolveU('e-court'), 'badge' => 'e-Court MA')),
            ),
            array(
                'title'     => 'Bantuan Hukum Prodeo & Posbakum',
                'subtitle'  => 'Layanan pembebasan biaya perkara & konsultasi hukum cuma-cuma bagi masyarakat kurang mampu.',
                'category'  => 'Akses Keadilan',
                'meta_json' => wp_json_encode(array('app_url' => $resolveU('prodeo-posbakum'), 'badge' => 'Prodeo & Posbakum')),
            ),
            array(
                'title'     => 'Layanan Ramah Kelompok Rentan',
                'subtitle'  => 'Sarana aksesibel, pendampingan prioritas, dan fasilitas ramah disabilitas di lingkungan pengadilan.',
                'category'  => 'Inklusif',
                'meta_json' => wp_json_encode(array('app_url' => $resolveU('layanan-disabilitas'), 'badge' => 'Ramah Rentan')),
            ),
        );
    }
    $rowCount = count($rows);
    $isSlider = ($rowCount > 4);
    ob_start();
    ?>
    <section class="pa-section-block pa-inovasi-sec pa-hg-flush" aria-label="<?php echo esc_attr($title ?: 'Inovasi Layanan Satker'); ?>">
        <h2 class="pa-starter-heading"><?php echo esc_html(strtoupper($title ?: 'INOVASI LAYANAN SATKER')); ?> <span class="pa-hint-i" aria-hidden="true">i</span><?php echo $adminTip; ?></h2>
        <p class="pa-starter-sub">Inovasi Layanan Digital, Prioritas Rentan, &amp; Ciri Khas Pelayanan Satuan Kerja</p>
        <?php if ($isSlider) : ?>
        <div class="pa-ino-slider-wrap" data-pa-ino-slider>
        <?php endif; ?>
        <div class="pa-inovasi-grid<?php echo $isSlider ? ' is-slider' : ''; ?>"<?php echo $isSlider ? ' data-ino-track tabindex="0" role="region" aria-label="' . esc_attr($title ?: 'Inovasi Layanan Satker') . '"' : ''; ?>>
            <?php foreach ($rows as $r) :
                $m      = json_decode((string) ($r['meta_json'] ?? ''), true);
                $m      = is_array($m) ? $m : array();
                $appUrl = esc_url_raw((string) ($m['app_url'] ?? ''), array('http', 'https'));
                $icoUrl = esc_url_raw((string) ($m['icon_url'] ?? ''), array('http', 'https'));
                $badge  = trim((string) ($m['badge'] ?? ($r['category'] ?: 'Inovasi Satker')));
                $isExt  = ($appUrl !== '' && stripos($appUrl, home_url('/')) !== 0);
            ?>
                <article class="pa-ino-card">
                    <div class="pa-ino-top">
                        <?php if ($icoUrl !== '') : ?>
                            <img class="pa-ino-img" src="<?php echo esc_url($icoUrl); ?>" alt="" loading="lazy" decoding="async">
                            <span class="pa-ino-ico pa-ino-ico-fallback" aria-hidden="true" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l2.6 5.3L20.5 8l-4.2 4.1L17.3 18 12 15.2 6.7 18l1-5.9L3.5 8l5.9-.7z"/></svg></span>
                        <?php else : ?>
                            <span class="pa-ino-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l2.6 5.3L20.5 8l-4.2 4.1L17.3 18 12 15.2 6.7 18l1-5.9L3.5 8l5.9-.7z"/></svg></span>
                        <?php endif; ?>
                        <span class="pa-ino-badge"><?php echo esc_html($badge); ?></span>
                    </div>
                    <h3><?php echo esc_html((string) $r['title']); ?></h3>
                    <?php if (!empty($r['subtitle'])) : ?>
                        <p><?php echo esc_html((string) $r['subtitle']); ?></p>
                    <?php endif; ?>
                    <?php if ($appUrl !== '') : ?>
                        <a class="pa-ino-link" href="<?php echo esc_url($appUrl); ?>"<?php echo $isExt ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>Buka Layanan <?php echo $isExt ? '↗' : '→'; ?></a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if ($isSlider) : ?>
            <div class="pa-ino-slider-nav" aria-label="Navigasi slider inovasi">
                <button type="button" class="pa-ino-nav-btn" data-ino-prev aria-label="Inovasi sebelumnya" disabled><span aria-hidden="true">&#8249;</span></button>
                <div class="pa-ino-dots" data-ino-dots role="group" aria-label="Halaman inovasi"></div>
                <button type="button" class="pa-ino-nav-btn" data-ino-next aria-label="Inovasi berikutnya"><span aria-hidden="true">&#8250;</span></button>
                <span class="pa-ino-count" data-ino-count><?php echo esc_html((string) $rowCount); ?> Inovasi</span>
            </div>
        </div>
        <?php endif; ?>
    </section>
    <?php
    return (string) ob_get_clean();
}
add_shortcode('pa_inovasi_satker', static function ($atts = array()) {
    $a = shortcode_atts(array('title' => 'Inovasi Layanan Satker', 'limit' => 12), $atts, 'pa_inovasi_satker');
    return pa_portal_render_inovasi_grid((string) $a['title'], (int) $a['limit']);
});

// Widget Penelusuran Perkara Cepat (SIPP + Data Portal Lokal + Pintasan)
function pa_portal_render_sipp_tracker(string $title = 'Penelusuran Perkara Cepat (SIPP)', bool $compact = false): string {
    $cfg     = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $sippUrl = trim((string) ($cfg['sipp_url'] ?? 'https://sipp.pa-contoh.go.id/'));
    $sippBase = $sippUrl !== '' ? rtrim($sippUrl, '/') : '';
    $ecourtU = trim((string) ($cfg['ecourt_url'] ?? 'https://ecourt.mahkamahagung.go.id/'));
    $dirputU = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('direktori-putusan') : home_url('/direktori-putusan/');
    $schedU  = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('agenda-jadwal-persidangan') : home_url('/agenda-jadwal-persidangan/');
    $uid     = 'pa-sipp-tr-' . substr(md5($title . ($compact ? 'c' : 'f')), 0, 6);

    ob_start();
    ?>
    <section class="pa-sipp-tracker<?php echo $compact ? ' is-compact' : ''; ?> pa-hg-fullh" aria-label="<?php echo esc_attr($title); ?>" data-sipp-url="<?php echo esc_attr($sippUrl); ?>">
        <div class="pa-st-head">
            <div>
                <span class="pa-st-kicker">LAYANAN INFORMASI PERKARA</span>
                <h2 class="pa-st-title"><?php echo esc_html($title); ?></h2>
            </div>
            <div class="pa-st-links">
                <?php if ($sippBase !== '') : ?>
                    <a class="pa-st-pill" href="<?php echo esc_url($sippBase . '/list_perkara'); ?>" target="_blank" rel="noopener noreferrer">Daftar Perkara SIPP ↗</a>
                    <a class="pa-st-pill" href="<?php echo esc_url($sippBase . '/list_jadwal_sidang'); ?>" target="_blank" rel="noopener noreferrer">Jadwal Sidang SIPP ↗</a>
                <?php endif; ?>
                <a class="pa-st-pill" href="<?php echo esc_url($ecourtU); ?>" target="_blank" rel="noopener noreferrer">e-Court ↗</a>
                <?php if (!$compact) : ?>
                    <a class="pa-st-pill" href="<?php echo esc_url($dirputU); ?>">Direktori Putusan →</a>
                <?php else : ?>
                    <a class="pa-st-pill" href="<?php echo esc_url($schedU); ?>">Refresh Jadwal</a>
                <?php endif; ?>
            </div>
        </div>
        <form class="pa-st-form" data-pa-case-tracker="1" data-results-id="<?php echo esc_attr($uid . '-res'); ?>" role="search">
            <label class="screen-reader-text" for="<?php echo esc_attr($uid . '-q'); ?>">Cari nomor perkara, pihak, ruang sidang, atau amar putusan</label>
            <?php $ghaibSearchOn = !function_exists('pa_sinova_is_ghaib_enabled') || pa_sinova_is_ghaib_enabled(); ?>
            <input id="<?php echo esc_attr($uid . '-q'); ?>" type="search" class="pa-st-input" placeholder="<?php echo esc_attr($ghaibSearchOn ? 'Ketik nomor perkara (mis. 0101/Pdt.G), agenda sidang, atau nama pihak ghaib...' : 'Ketik nomor perkara (mis. 0101/Pdt.G), agenda sidang, atau putusan...'); ?>" required minlength="2">
            <button type="submit" class="pa-st-btn">Telusuri Perkara</button>
        </form>
        <div id="<?php echo esc_attr($uid . '-res'); ?>" class="pa-st-results" aria-live="polite" hidden></div>
    </section>
    <?php
    return (string) ob_get_clean();
}
add_shortcode('pa_penelusuran_perkara', static function ($atts = array()) {
    $a = shortcode_atts(array('title' => 'Penelusuran Perkara Cepat (SIPP)'), $atts, 'pa_penelusuran_perkara');
    return pa_portal_render_sipp_tracker((string) $a['title'], false);
});

add_action('rest_api_init', static function () {
    register_rest_route('pa-portal/v1', '/case-lookup', array(
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'callback'            => static function (WP_REST_Request $req) {
            if (function_exists('pa_starter_rate_limit') && !pa_starter_rate_limit('caselookup', 45, 60)) {
                return new WP_Error('rate_limited', 'Terlalu banyak permintaan penelusuran perkara.', array('status' => 429));
            }
            pa_portal_records_ensure_table();
            $q = trim(sanitize_text_field((string) $req->get_param('q')));
            $q = function_exists('mb_substr') ? mb_substr($q, 0, 60, 'UTF-8') : substr($q, 0, 60);
            if (strlen($q) < 2) {
                return new WP_REST_Response(array('ok' => true, 'query' => $q, 'count' => 0, 'items' => array()), 200);
            }

            global $wpdb;
            $rTable = pa_portal_records_table();
            $like   = '%' . $wpdb->esc_like($q) . '%';
            $ghaibLookupOn = !function_exists('pa_sinova_is_ghaib_enabled') || pa_sinova_is_ghaib_enabled();
            $recTypeSql    = $ghaibLookupOn ? "('jadwal', 'ghaib', 'putusan')" : "('jadwal', 'putusan')";
            $rows   = $wpdb->get_results($wpdb->prepare(
                "SELECT record_type, title, subtitle, category, event_date, meta_json FROM `{$rTable}` WHERE status = 'published' AND record_type IN {$recTypeSql} AND (title LIKE %s OR subtitle LIKE %s OR category LIKE %s OR meta_json LIKE %s) ORDER BY event_date DESC, id DESC LIMIT 12",
                $like, $like, $like, $like
            ), ARRAY_A);

            $typeLblMap = array(
                'jadwal'  => 'Jadwal Sidang',
                'ghaib'   => function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label() : 'Panggilan Ghaib',
                'putusan' => 'Putusan Satker',
            );
            $urlMap = array(
                'jadwal'  => function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('agenda-jadwal-persidangan') : home_url('/agenda-jadwal-persidangan/'),
                'ghaib'   => function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('panggilan-ghaib') : home_url('/panggilan-ghaib/'),
                'putusan' => function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('direktori-putusan') : home_url('/direktori-putusan/'),
            );

            $items = array();
            $seenKeys = array();
            foreach ((array) $rows as $r) {
                $rt = (string) ($r['record_type'] ?? 'jadwal');
                $m  = json_decode((string) ($r['meta_json'] ?? ''), true);
                $m  = is_array($m) ? $m : array();
                $u  = (string) ($urlMap[$rt] ?? home_url('/'));
                if (!empty($m['doc_url'])) {
                    $u = esc_url_raw((string) $m['doc_url'], array('http', 'https')) ?: $u;
                }
                $extra = array_filter(array(
                    (string) ($r['category'] ?? ''),
                    (string) ($m['jam'] ?? ''),
                    (string) ($m['pihak'] ?? ''),
                    (string) ($m['status_hukum'] ?? ''),
                ));
                $rTitle = (string) ($r['title'] ?? '');
                $seenKeys[strtolower($rt . '|' . $rTitle)] = true;
                $items[] = array(
                    'type'       => $rt,
                    'type_label' => (string) ($typeLblMap[$rt] ?? ucfirst($rt)),
                    'title'      => $rTitle,
                    'subtitle'   => (string) ($r['subtitle'] ?? ''),
                    'category'   => implode(' · ', $extra),
                    'date'       => !empty($r['event_date']) ? wp_date('d M Y', strtotime((string) $r['event_date'])) : '',
                    'url'        => $u,
                );
            }

            if (count($items) < 12 && function_exists('pa_portal_resolve_statistik_case_list')) {
                $caseBundle  = pa_portal_resolve_statistik_case_list();
                $statPageUrl = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('statistik-perkara') : home_url('/statistik-perkara/');
                $qLower      = strtolower($q);
                foreach ((array) ($caseBundle['items'] ?? array()) as $c) {
                    if (count($items) >= 12) {
                        break;
                    }
                    $cNo   = (string) ($c['no'] ?? '');
                    $cKlas = (string) ($c['klas'] ?? '');
                    $cInfo = (string) ($c['info'] ?? '');
                    $cSt   = (string) ($c['st'] ?? '');
                    if ($cNo === '') {
                        continue;
                    }
                    $hay = strtolower($cNo . ' ' . $cKlas . ' ' . $cInfo . ' ' . $cSt);
                    if (strpos($hay, $qLower) === false) {
                        continue;
                    }
                    $dk = strtolower('perkara|' . $cNo);
                    if (isset($seenKeys[$dk])) {
                        continue;
                    }
                    $seenKeys[$dk] = true;
                    $items[] = array(
                        'type'       => 'perkara',
                        'type_label' => 'Daftar Perkara',
                        'title'      => $cNo,
                        'subtitle'   => trim($cKlas . ($cSt !== '' ? (' · ' . $cSt) : '')),
                        'category'   => $cInfo,
                        'date'       => !empty($c['ptgl']) ? (string) $c['ptgl'] : (string) ($c['tgl'] ?? ''),
                        'url'        => add_query_arg('perkara_q', $cNo, $statPageUrl) . '#daftar-perkara',
                    );
                }
            }

            return new WP_REST_Response(array(
                'ok'    => true,
                'query' => $q,
                'count' => count($items),
                'items' => $items,
            ), 200);
        },
    ));
});

// Helper Statistik Perkara untuk blok Beranda (mendukung SIPP Web, Excel LIPA 1, & Iframe), aman tanpa ext-dom
function pa_portal_parse_sipp_web_statistik_html(string $html, int $month, int $year): array {
    $raw = trim($html);
    if ($raw === '') {
        return array('status' => 'error', 'item' => null, 'message' => 'Respons HTML SIPP Web statistik kosong.');
    }
    if (stripos($raw, 'cf-browser-verification') !== false || stripos($raw, 'challenges.cloudflare.com') !== false) {
        return array('status' => 'blocked', 'item' => null, 'message' => 'Halaman SIPP Web Statistik dilindungi Cloudflare/WAF.');
    }

    $tables = pa_portal_extract_html_tables($raw, false);
    if (empty($tables)) {
        return array('status' => 'error', 'item' => null, 'message' => 'Tabel statistik perkara tidak ditemukan pada SIPP Web.');
    }

    $toInt = static function (string $val): int {
        $clean = preg_replace('/[^\d]/', '', $val);
        return $clean !== '' ? (int) $clean : 0;
    };

    $sisaLalu   = 0;
    $diterima   = 0;
    $diputus    = 0;
    $minutasi   = 0;
    $sisa       = 0;
    $ecourt     = 0;
    $gugatan    = 0;
    $permohonan = 0;
    $kodeMap    = array();
    $foundRows  = 0;

    foreach ($tables as $tblRows) {
        if (count($tblRows) < 2) {
            continue;
        }
        $colMap    = array();
        $headerIdx = -1;
        $hdrCheck  = min(3, count($tblRows));
        for ($ri = 0; $ri < $hdrCheck; $ri++) {
            $cells = $tblRows[$ri]['cells'] ?? array();
            if (count($cells) < 4) {
                continue;
            }
            $tmpMap = array();
            foreach ($cells as $ci => $cObj) {
                $hTxt = strtolower((string) ($cObj['text'] ?? ''));
                if (preg_match('/klasifikasi|jenis\s*perkara/', $hTxt)) {
                    $tmpMap['klas'] = $ci;
                } elseif (preg_match('/sisa.*(?:lalu|awal)/', $hTxt)) {
                    $tmpMap['sisa_lalu'] = $ci;
                } elseif (preg_match('/perkara\s*masuk|diterima/', $hTxt)) {
                    $tmpMap['diterima'] = $ci;
                } elseif (preg_match('/^putus$|diputus/', $hTxt)) {
                    $tmpMap['diputus'] = $ci;
                } elseif (preg_match('/^minutasi$/', $hTxt)) {
                    $tmpMap['minutasi'] = $ci;
                } elseif (preg_match('/e-?court/', $hTxt)) {
                    $tmpMap['ecourt'] = $ci;
                } elseif (preg_match('/^sisa(?:\s*akhir)?$/', $hTxt)) {
                    $tmpMap['sisa'] = $ci;
                }
            }
            if (isset($tmpMap['klas'], $tmpMap['diterima'], $tmpMap['diputus'])) {
                $colMap    = $tmpMap;
                $headerIdx = $ri;
                break;
            }
        }
        if ($headerIdx < 0) {
            continue;
        }

        $rowCount = count($tblRows);
        for ($ri = $headerIdx + 1; $ri < $rowCount; $ri++) {
            $cells = $tblRows[$ri]['cells'] ?? array();
            if (count($cells) < 5) {
                continue;
            }
            $vals = array();
            foreach ($cells as $ci => $cObj) {
                $vals[$ci] = (string) ($cObj['text'] ?? '');
            }
            $klas = (string) ($vals[$colMap['klas']] ?? '');
            if ($klas === '' || preg_match('/^(?:jumlah|total|klasifikasi)$/i', $klas)) {
                continue;
            }
            $firstCell = strtolower(trim((string) ($vals[0] ?? '')));
            if ($firstCell === 'jumlah' || $firstCell === 'total') {
                continue;
            }

            $rSl = isset($colMap['sisa_lalu']) ? $toInt((string) ($vals[$colMap['sisa_lalu']] ?? '0')) : 0;
            $rIn = $toInt((string) ($vals[$colMap['diterima']] ?? '0'));
            $rOut = $toInt((string) ($vals[$colMap['diputus']] ?? '0'));
            $rMin = isset($colMap['minutasi']) ? $toInt((string) ($vals[$colMap['minutasi']] ?? '0')) : 0;
            $rEc  = isset($colMap['ecourt']) ? $toInt((string) ($vals[$colMap['ecourt']] ?? '0')) : 0;
            $rRem = isset($colMap['sisa']) ? $toInt((string) ($vals[$colMap['sisa']] ?? '0')) : max(0, ($rSl + $rIn) - $rOut);

            $sisaLalu += $rSl;
            $diterima += $rIn;
            $diputus  += $rOut;
            $minutasi += $rMin;
            $ecourt   += $rEc;
            $sisa     += $rRem;
            $foundRows++;

            if (stripos($klas, 'permohonan') !== false) {
                $permohonan += $rIn;
            } elseif (stripos($klas, 'gugat') !== false || stripos($klas, 'talak') !== false || stripos($klas, 'cerai') !== false || stripos($klas, 'perlawanan') !== false || stripos($klas, 'bantahan') !== false || stripos($klas, 'jinayat') !== false) {
                $gugatan += $rIn;
            }
            if ($rIn > 0 || $rSl > 0 || $rOut > 0) {
                $kodeMap[sanitize_text_field($klas)] = $rSl + $rIn;
            }
        }
        break;
    }

    if ($foundRows === 0) {
        return array('status' => 'empty', 'item' => null, 'message' => 'Tidak ada baris klasifikasi pada halaman SIPP Web tersebut.');
    }

    $idMonthNames = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    );
    $month      = max(1, min(12, $month));
    $periodName = ($idMonthNames[$month] ?? ('Bulan ' . $month)) . ' ' . $year;
    $lastDay    = (int) gmdate('t', (int) strtotime(sprintf('%04d-%02d-01', $year, $month)));
    $eventDate  = sprintf('%04d-%02d-%02d', $year, $month, $lastDay);
    $beban      = $sisaLalu + $diterima;
    if ($sisa === 0 && $beban > $diputus) {
        $sisa = max(0, $beban - $diputus);
    }

    $meta = array(
        'sisa_lalu'    => $sisaLalu,
        'diterima'     => $diterima,
        'beban'        => $beban,
        'diputus'      => $diputus,
        'minutasi'     => $minutasi,
        'ecourt'       => $ecourt,
        'sisa'         => $sisa,
        'gugatan'      => $gugatan,
        'permohonan'   => $permohonan,
        'kode_perkara' => $kodeMap,
        'source'       => 'sipp_web',
    );

    return array(
        'status' => ($diterima > 0 || $diputus > 0 || $sisa > 0 || $sisaLalu > 0) ? 'ok' : 'zero',
        'item'   => array(
            'id'          => 0,
            'record_type' => 'statistik',
            'title'       => $periodName,
            'subtitle'    => sprintf('Sinkron SIPP Web · Sisa Lalu %d · Beban %d', $sisaLalu, $beban),
            'category'    => (string) $year,
            'event_date'  => $eventDate,
            'meta_json'   => wp_json_encode($meta) ?: '{}',
        ),
        'message' => 'Berhasil membaca ' . $periodName . ' dari SIPP Web.',
    );
}

function pa_portal_get_sipp_statistik_status(): array {
    $st = get_option('pa_sinova_sipp_statistik_status_v1', array());
    return is_array($st) ? $st : array();
}

function pa_portal_sync_sipp_web_statistik(bool $manual = false, int $targetYear = 0): array {
    $cfg      = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $sippRaw  = trim((string) ($cfg['sipp_url'] ?? ''));
    $nowLabel = function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d-m-Y H:i') : (wp_date('d-m-Y H:i') . ' WIB');

    if ($sippRaw === '' || stripos($sippRaw, 'pa-contoh') !== false || !preg_match('#^https?://#i', $sippRaw)) {
        $st = array(
            'status'    => 'unconfigured',
            'count'     => 0,
            'synced_at' => $nowLabel,
            'timestamp' => time(),
            'message'   => 'URL SIPP Satker belum diatur. Atur pada tab Pengaturan agar Statistik Perkara dapat ditarik otomatis.',
        );
        update_option('pa_sinova_sipp_statistik_status_v1', $st, false);
        return $st;
    }

    $sippParts = parse_url($sippRaw);
    $sippOrigin = (!empty($sippParts['scheme']) && !empty($sippParts['host']))
        ? (strtolower((string) $sippParts['scheme']) . '://' . (string) $sippParts['host'] . (!empty($sippParts['port']) ? ':' . (int) $sippParts['port'] : ''))
        : rtrim($sippRaw, '/');
    $endpoint = rtrim($sippOrigin, '/') . '/statistik_perkara';
    $curY     = (int) wp_date('Y');
    $curM     = (int) wp_date('n');
    $curDay   = (int) wp_date('j');
    $yr       = ($targetYear >= 2000 && $targetYear <= 2099) ? $targetYear : $curY;
    $maxMonth = ($yr === $curY) ? $curM : 12;

    $existingCache = get_option('pa_sinova_sipp_statistik_cache_v1', array());
    $cachedMonthsCurYr = array();
    $hasPrevDec = false;
    if (is_array($existingCache)) {
        foreach ($existingCache as $exRow) {
            if (!is_array($exRow)) {
                continue;
            }
            $info = pa_portal_statistik_period_info($exRow);
            if ((int) ($info['year'] ?? 0) === $yr && !empty($info['month'])) {
                $cachedMonthsCurYr[(int) $info['month']] = true;
            }
            if ((int) ($info['year'] ?? 0) === ($curY - 1) && (int) ($info['month'] ?? 0) === 12) {
                $hasPrevDec = true;
            }
        }
    }

    // Pada cron otomatis: jika bulan-bulan sebelumnya sudah ada di cache, cukup segarkan 2 bulan terakhir (+ Desember tahun lalu di awal Januari).
    $startMonth = (!$manual && count($cachedMonthsCurYr) >= max(1, $maxMonth - 1))
        ? max(1, $maxMonth - 1)
        : 1;
    $deadline = microtime(true) + 20.0;

    $items     = array();
    $lastError = '';
    $sawZero   = false;
    if ($yr === $curY && $curM === 1 && $curDay <= 7 && !$hasPrevDec) {
        $prevDecResp = pa_portal_ssrf_safe_post(
            $endpoint,
            array('bulan' => '12', 'tahun' => (string) ($curY - 1)),
            array('mahkamahagung.go.id', 'badilag.net', 'go.id'),
            6
        );
        if (!empty($prevDecResp['ok'])) {
            $prevParsed = pa_portal_parse_sipp_web_statistik_html((string) $prevDecResp['body'], 12, $curY - 1);
            if (($prevParsed['status'] ?? '') === 'ok' && !empty($prevParsed['item'])) {
                $items[] = $prevParsed['item'];
            }
        }
    }

    for ($m = $startMonth; $m <= $maxMonth; $m++) {
        if (microtime(true) >= $deadline) {
            break;
        }
        if ($m > $startMonth) {
            usleep(100000);
        }
        $resp = pa_portal_ssrf_safe_post(
            $endpoint,
            array('bulan' => sprintf('%02d', $m), 'tahun' => (string) $yr),
            array('mahkamahagung.go.id', 'badilag.net', 'go.id'),
            6
        );
        if (empty($resp['ok'])) {
            $lastError = (string) ($resp['error'] ?? 'Gagal mengakses /statistik_perkara SIPP Web.');
            if ($m === $startMonth) {
                break;
            }
            continue;
        }
        $parsed = pa_portal_parse_sipp_web_statistik_html((string) $resp['body'], $m, $yr);
        if (($parsed['status'] ?? '') === 'blocked') {
            $lastError = (string) ($parsed['message'] ?? 'Diblokir WAF/Cloudflare.');
            break;
        }
        if (($parsed['status'] ?? '') === 'zero') {
            $sawZero = true;
        }
        if (($parsed['status'] ?? '') === 'ok' && !empty($parsed['item'])) {
            $items[] = $parsed['item'];
        }
    }

    if (!empty($items)) {
        $byPeriodKey = array();
        if (is_array($existingCache)) {
            foreach ($existingCache as $exRow) {
                if (!is_array($exRow)) {
                    continue;
                }
                $info = pa_portal_statistik_period_info($exRow);
                if (!empty($info['sort_key'])) {
                    $byPeriodKey[(int) $info['sort_key']] = $exRow;
                }
            }
        }
        foreach ($items as $it) {
            $info = pa_portal_statistik_period_info($it);
            if (!empty($info['sort_key'])) {
                $byPeriodKey[(int) $info['sort_key']] = $it;
            }
        }
        $mergedList = array_values($byPeriodKey);
        update_option('pa_sinova_sipp_statistik_cache_v1', $mergedList, false);
        set_transient('pa_sinova_sipp_statistik_fresh', 1, 12 * HOUR_IN_SECONDS);
        if (function_exists('pa_sinova_purge_html_cache_files')) {
            pa_sinova_purge_html_cache_files();
        }
        $st = array(
            'status'     => 'ok',
            'count'      => count($items),
            'year'       => $yr,
            'source_url' => $endpoint,
            'synced_at'  => $nowLabel,
            'last_ok_at' => $nowLabel,
            'timestamp'  => time(),
            'message'    => sprintf('Berhasil menyinkronkan %d bulan statistik perkara tahun %d dari SIPP Web.', count($items), $yr),
        );
        update_option('pa_sinova_sipp_statistik_status_v1', $st, false);
        return $st;
    }

    $prevSt = pa_portal_get_sipp_statistik_status();
    if ($sawZero && $yr === $curY && $curM === 1 && $lastError === '') {
        $st = array(
            'status'     => 'ok',
            'count'      => 0,
            'year'       => $yr,
            'source_url' => $endpoint,
            'synced_at'  => $nowLabel,
            'last_ok_at' => (string) ($prevSt['last_ok_at'] ?: $nowLabel),
            'timestamp'  => time(),
            'message'    => 'Awal tahun ' . $yr . ' belum mencatat perkara masuk di SIPP Web (cache tahun sebelumnya tetap dipertahankan).',
        );
        update_option('pa_sinova_sipp_statistik_status_v1', $st, false);
        set_transient('pa_sinova_sipp_statistik_fresh', 1, 12 * HOUR_IN_SECONDS);
        return $st;
    }
    $st = array(
        'status'     => 'error',
        'count'      => 0,
        'year'       => $yr,
        'source_url' => $endpoint,
        'synced_at'  => $nowLabel,
        'last_ok_at' => (string) ($prevSt['last_ok_at'] ?? ''),
        'timestamp'  => time(),
        'message'    => $lastError !== '' ? $lastError : 'Belum ada angka statistik bulanan di SIPP Web tahun ini (cache lama tetap dipertahankan).',
    );
    update_option('pa_sinova_sipp_statistik_status_v1', $st, false);
    set_transient('pa_sinova_sipp_statistik_fresh', 1, $manual ? 300 : 2 * HOUR_IN_SECONDS);
    return $st;
}

add_action('pa_sipp_statistik_cron_sync', static function () {
    $cfg = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $mode = sanitize_key((string) ($cfg['statistik_source_mode'] ?? 'auto'));
    if (($cfg['statistik_sipp_autosync'] ?? '1') === '0' || !in_array($mode, array('auto', 'sipp_web'), true)) {
        return;
    }
    pa_portal_sync_sipp_web_statistik(false);
});

function pa_portal_maybe_schedule_sipp_statistik_sync(): void {
    $cfg  = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $mode = sanitize_key((string) ($cfg['statistik_source_mode'] ?? 'auto'));
    $sipp = trim((string) ($cfg['sipp_url'] ?? ''));
    $on   = (($cfg['statistik_sipp_autosync'] ?? '1') !== '0')
        && in_array($mode, array('auto', 'sipp_web'), true)
        && $sipp !== ''
        && stripos($sipp, 'pa-contoh') === false;
    $nxt  = wp_next_scheduled('pa_sipp_statistik_cron_sync');
    if (!$on) {
        if ($nxt) {
            wp_unschedule_event($nxt, 'pa_sipp_statistik_cron_sync');
        }
        return;
    }
    if (!$nxt) {
        wp_schedule_event(time() + 180, 'daily', 'pa_sipp_statistik_cron_sync');
    }
}
add_action('init', static function () {
    if (wp_doing_ajax() || (!is_admin() && get_transient('pa_sinova_cron_checked_v32'))) {
        return;
    }
    pa_portal_maybe_schedule_sipp_statistik_sync();
    set_transient('pa_sinova_cron_checked_v32', 1, HOUR_IN_SECONDS);
}, 35);

function pa_portal_resolve_statistik_data(): array {
    $cfg  = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $mode = sanitize_key((string) ($cfg['statistik_source_mode'] ?? 'auto'));
    if (!in_array($mode, array('auto', 'sipp_web', 'excel_manual', 'iframe'), true)) {
        $mode = 'auto';
    }

    $iframeRaw = trim((string) ($cfg['statistik_iframe_url'] ?? ''));
    if ($iframeRaw === '' && $mode === 'iframe') {
        $sippRaw = trim((string) ($cfg['sipp_url'] ?? ''));
        if ($sippRaw !== '' && stripos($sippRaw, 'pa-contoh') === false && preg_match('#^https?://#i', $sippRaw)) {
            $iframeRaw = rtrim($sippRaw, '/') . '/statistik_perkara';
        }
    }
    $validIframe = '';
    if ($iframeRaw !== '') {
        if (function_exists('pa_sinova_sanitize_https_embed_url')) {
            $chk = pa_sinova_sanitize_https_embed_url($iframeRaw);
            if (!empty($chk['valid']) && !empty($chk['url'])) {
                $validIframe = (string) $chk['url'];
            }
        } elseif (stripos($iframeRaw, 'https://') === 0) {
            $validIframe = esc_url_raw($iframeRaw, array('https'));
        }
    }

    $dbRows   = pa_portal_get_records('statistik', 120);
    $sippRows = get_option('pa_sinova_sipp_statistik_cache_v1', array());
    if (!is_array($sippRows)) {
        $sippRows = array();
    }

    if ($mode === 'iframe') {
        return array(
            'mode'        => 'iframe',
            'source'      => 'iframe',
            'rows'        => pa_portal_sort_statistik_rows(!empty($dbRows) ? $dbRows : $sippRows, 'desc'),
            'iframe_url'  => $validIframe,
            'sync_status' => pa_portal_get_sipp_statistik_status(),
        );
    }

    if ($mode === 'excel_manual') {
        return array(
            'mode'        => 'excel_manual',
            'source'      => !empty($dbRows) ? 'excel_manual' : 'empty',
            'rows'        => pa_portal_sort_statistik_rows($dbRows, 'desc'),
            'iframe_url'  => $validIframe,
            'sync_status' => pa_portal_get_sipp_statistik_status(),
        );
    }

    if ($mode === 'sipp_web') {
        if (empty($sippRows) && !is_admin() && !wp_doing_cron() && !get_transient('pa_sinova_sipp_stat_bg_scheduled')) {
            $sippUrl = trim((string) ($cfg['sipp_url'] ?? ''));
            if ($sippUrl !== '' && stripos($sippUrl, 'pa-contoh') === false) {
                set_transient('pa_sinova_sipp_stat_bg_scheduled', 1, 600);
                wp_schedule_single_event(time() + 2, 'pa_sipp_statistik_cron_sync');
            }
        }
        return array(
            'mode'        => 'sipp_web',
            'source'      => !empty($sippRows) ? 'sipp_web' : 'empty',
            'rows'        => pa_portal_sort_statistik_rows($sippRows, 'desc'),
            'iframe_url'  => $validIframe,
            'sync_status' => pa_portal_get_sipp_statistik_status(),
        );
    }

    // Mode 'auto': utamakan DB (LIPA 1 / Manual), lengkapi bulan yang kosong dari SIPP Web bila ada, atau fallback ke SIPP Web penuh.
    if (empty($dbRows) && empty($sippRows) && !is_admin() && !wp_doing_cron() && !get_transient('pa_sinova_sipp_stat_bg_scheduled')) {
        $sippUrl = trim((string) ($cfg['sipp_url'] ?? ''));
        if ($sippUrl !== '' && stripos($sippUrl, 'pa-contoh') === false) {
            set_transient('pa_sinova_sipp_stat_bg_scheduled', 1, 600);
            wp_schedule_single_event(time() + 2, 'pa_sipp_statistik_cron_sync');
        }
    }

    if (empty($dbRows)) {
        return array(
            'mode'        => 'auto',
            'source'      => !empty($sippRows) ? 'sipp_web' : 'empty',
            'rows'        => pa_portal_sort_statistik_rows($sippRows, 'desc'),
            'iframe_url'  => $validIframe,
            'sync_status' => pa_portal_get_sipp_statistik_status(),
        );
    }

    $byKey = array();
    foreach ($dbRows as $dr) {
        if (!is_array($dr)) {
            continue;
        }
        $info = pa_portal_statistik_period_info($dr);
        $k    = (!empty($info['sort_key'])) ? ('k:' . $info['sort_key']) : ('t:' . strtolower(trim((string) ($dr['title'] ?? ''))));
        $byKey[$k] = $dr;
    }
    $addedSipp = false;
    foreach ($sippRows as $sr) {
        if (!is_array($sr)) {
            continue;
        }
        $info = pa_portal_statistik_period_info($sr);
        $k    = (!empty($info['sort_key'])) ? ('k:' . $info['sort_key']) : ('t:' . strtolower(trim((string) ($sr['title'] ?? ''))));
        if (!isset($byKey[$k])) {
            $byKey[$k] = $sr;
            $addedSipp = true;
        }
    }

    return array(
        'mode'        => 'auto',
        'source'      => $addedSipp ? 'hybrid' : 'excel_manual',
        'rows'        => pa_portal_sort_statistik_rows(array_values($byKey), 'desc'),
        'iframe_url'  => $validIframe,
        'sync_status' => pa_portal_get_sipp_statistik_status(),
    );
}

function pa_portal_summarize_statistik_ytd(array $yearMonthMap, int $maxMonth = 12): array {
    $sisaLalu   = 0;
    $diterima   = 0;
    $diputus    = 0;
    $ecourt     = 0;
    $sisa       = 0;
    $foundFirst = false;
    ksort($yearMonthMap);
    foreach ($yearMonthMap as $mNum => $row) {
        if ((int) $mNum > $maxMonth) {
            continue;
        }
        if (!$foundFirst) {
            $sisaLalu   = max(0, (int) ($row['sisa_lalu'] ?? 0));
            $foundFirst = true;
        }
        $diterima += max(0, (int) ($row['diterima'] ?? 0));
        $diputus  += max(0, (int) ($row['diputus'] ?? 0));
        $ecourt   += max(0, (int) ($row['ecourt'] ?? 0));
        $sisa      = max(0, (int) ($row['sisa'] ?? 0));
    }
    $beban      = $sisaLalu + $diterima;
    $ratio      = $beban > 0 ? min(100, round(($diputus / $beban) * 100, 1)) : 0.0;
    $hasEcourt  = ($ecourt > 0);
    $ecourtPct  = ($diterima > 0 && $hasEcourt) ? min(100, round(($ecourt / $diterima) * 100, 1)) : 0.0;
    return array(
        'sisa_lalu'  => $sisaLalu,
        'diterima'   => $diterima,
        'diputus'    => $diputus,
        'ecourt'     => $ecourt,
        'sisa'       => $sisa,
        'beban'      => $beban,
        'ratio'      => $ratio,
        'has_ecourt' => $hasEcourt,
        'ecourt_pct' => $ecourtPct,
    );
}

function pa_portal_render_statistik_svg_chart(array $yearMonthMap, int $year, int $maxMonth = 12): string {
    $monthShort = array(1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des');
    $months     = array();
    $maxVal     = 10;
    $hasEc      = false;
    for ($m = 1; $m <= max(1, min(12, $maxMonth)); $m++) {
        $row = $yearMonthMap[$m] ?? array('diterima' => 0, 'diputus' => 0, 'ecourt' => 0, 'sisa' => 0);
        $in  = max(0, (int) ($row['diterima'] ?? 0));
        $out = max(0, (int) ($row['diputus'] ?? 0));
        $ec  = max(0, (int) ($row['ecourt'] ?? 0));
        $rem = max(0, (int) ($row['sisa'] ?? 0));
        if ($ec > 0) {
            $hasEc = true;
        }
        $maxVal = max($maxVal, $in, $out, $ec, $rem);
        $months[] = array(
            'short' => $monthShort[$m] ?? ('B' . $m),
            'in'    => $in,
            'out'   => $out,
            'ec'    => $ec,
            'rem'   => $rem,
        );
    }

    $niceMax = max(10, (int) (ceil($maxVal / 10) * 10));
    $step    = max(5, (int) (ceil(($niceMax / 4) / 5) * 5));
    $niceMax = $step * 4;

    $w     = 880;
    $h     = 290;
    $padL  = 46;
    $padR  = 20;
    $padT  = 20;
    $padB  = 34;
    $cw    = $w - $padL - $padR;
    $ch    = $h - $padT - $padB;
    $slot  = $cw / max(1, count($months));
    $bCnt  = $hasEc ? 3 : 2;
    $bw    = min(20, max(7, (int) floor(($slot * 0.66) / $bCnt)));

    $svg = '<svg class="pa-st-svg" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . esc_attr('Grafik Perkembangan Perkara per Bulan Tahun ' . $year) . '">';
    for ($g = 0; $g <= 4; $g++) {
        $yVal = $g * $step;
        $yPos = round($padT + $ch - (($yVal / $niceMax) * $ch), 1);
        $svg .= '<line x1="' . $padL . '" y1="' . $yPos . '" x2="' . ($w - $padR) . '" y2="' . $yPos . '" class="pa-st-gridline"/>';
        $svg .= '<text x="' . ($padL - 8) . '" y="' . ($yPos + 4) . '" text-anchor="end" class="pa-st-axis-lbl">' . (int) $yVal . '</text>';
    }

    $pts = array();
    foreach ($months as $idx => $mr) {
        $mNum = $idx + 1;
        $cx   = $padL + ($slot * $idx) + ($slot / 2);
        $vals = $hasEc
            ? array(
                array($mr['in'], '#056e4f', 'Masuk', 'diterima'),
                array($mr['out'], '#d99316', 'Putus', 'diputus'),
                array($mr['ec'], '#1d8496', 'e-Court', 'ecourt'),
            )
            : array(
                array($mr['in'], '#056e4f', 'Masuk', 'diterima'),
                array($mr['out'], '#d99316', 'Putus', 'diputus'),
            );
        $totW   = count($vals) * $bw + (count($vals) - 1) * 3;
        $startX = $cx - ($totW / 2);
        foreach ($vals as $vi => $vTuple) {
            $bh    = round(($vTuple[0] / $niceMax) * $ch, 1);
            $bx    = round($startX + $vi * ($bw + 3), 1);
            $by    = round($padT + $ch - $bh, 1);
            $tipTx = $mr['short'] . ' — ' . $vTuple[2] . ': ' . number_format($vTuple[0], 0, ',', '.');
            $svg  .= '<rect x="' . $bx . '" y="' . $by . '" width="' . $bw . '" height="' . $bh . '" rx="3" fill="' . $vTuple[1] . '"'
                . ' class="pa-st-bar-hit" tabindex="0" role="button"'
                . ' data-st-drill-month="' . $mNum . '" data-st-drill-bucket="' . $vTuple[3] . '"'
                . ' aria-label="' . esc_attr($tipTx . '. Klik untuk lihat daftar perkara.') . '">'
                . '<title>' . esc_html($tipTx) . '</title></rect>';
        }
        $ly    = round($padT + $ch - (($mr['rem'] / $niceMax) * $ch), 1);
        $pts[] = array(round($cx, 1), $ly, $mr['rem'], $mr['short'], $mNum);
        $svg  .= '<text x="' . round($cx, 1) . '" y="' . ($h - 10) . '" text-anchor="middle" class="pa-st-axis-lbl is-clickable"'
            . ' tabindex="0" role="button" data-st-drill-month="' . $mNum . '" data-st-drill-bucket="all"'
            . ' aria-label="' . esc_attr('Lihat daftar perkara bulan ' . $mr['short'] . ' ' . $year) . '">'
            . esc_html($mr['short']) . '</text>';
    }
    if (count($pts) > 1) {
        $ptStr = implode(' ', array_map(static fn (array $p): string => $p[0] . ',' . $p[1], $pts));
        $svg  .= '<polyline fill="none" stroke="#b5453a" stroke-width="2.4" points="' . esc_attr($ptStr) . '"/>';
    }
    foreach ($pts as $p) {
        $tipTx = $p[3] . ' — Sisa Perkara: ' . number_format((int) $p[2], 0, ',', '.');
        $svg  .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="4.5" fill="#ffffff" stroke="#b5453a" stroke-width="2.2"'
            . ' class="pa-st-pt-hit" tabindex="0" role="button"'
            . ' data-st-drill-month="' . (int) $p[4] . '" data-st-drill-bucket="sisa"'
            . ' aria-label="' . esc_attr($tipTx . '. Klik untuk lihat daftar perkara.') . '">'
            . '<title>' . esc_html($tipTx) . '</title></circle>';
    }
    $svg .= '</svg>';
    return $svg;
}

function pa_portal_resolve_statistik_case_list(): array {
    $cfg        = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $sourceMode = sanitize_key((string) ($cfg['sipp_list_source_mode'] ?? 'auto'));
    $sippUrl    = function_exists('pa_sipp_list_perkara_resolve_url') ? pa_sipp_list_perkara_resolve_url('') : '';
    $rawData    = array('ok' => false, 'source' => 'empty', 'source_format' => '', 'has_pihak' => false, 'period' => '', 'fetched_at' => '', 'items' => array(), 'url' => $sippUrl);

    if ($sourceMode !== 'sipp_only' && function_exists('pa_sipp_list_perkara_get_imported')) {
        $imp = pa_sipp_list_perkara_get_imported();
        if (!empty($imp['items']) && is_array($imp['items'])) {
            $rawData = array(
                'ok'            => true,
                'source'        => 'lipa1_import',
                'source_format' => (string) ($imp['source_format'] ?? 'lipa1'),
                'has_pihak'     => !empty($imp['has_pihak']),
                'period'        => (string) ($imp['period'] ?? ''),
                'fetched_at'    => (string) ($imp['imported_at'] ?? ''),
                'items'         => array_values((array) $imp['items']),
                'url'           => $sippUrl,
            );
        }
    }

    if (empty($rawData['items']) && function_exists('pa_sipp_list_perkara_fetch')) {
        $fetched = pa_sipp_list_perkara_fetch('', 200, false);
        if (!empty($fetched['items']) && is_array($fetched['items'])) {
            $rawData = array(
                'ok'            => true,
                'source'        => (string) ($fetched['source'] ?? 'live_sipp'),
                'source_format' => (string) ($fetched['source_format'] ?? ''),
                'has_pihak'     => !empty($fetched['has_pihak']),
                'period'        => (string) ($fetched['period'] ?? ''),
                'fetched_at'    => (string) ($fetched['fetched_at'] ?? ''),
                'items'         => array_values((array) $fetched['items']),
                'url'           => (string) ($fetched['url'] ?? $sippUrl),
            );
        }
    }

    $normalized = array();
    foreach ((array) ($rawData['items'] ?? array()) as $it) {
        if (!is_array($it)) {
            continue;
        }
        $nomor = trim((string) ($it['nomor'] ?? ''));
        if ($nomor === '') {
            continue;
        }
        $tglRaw = trim((string) ($it['tanggal'] ?? ''));
        $tYmd   = trim((string) ($it['tanggal_ymd'] ?? ''));
        if ($tYmd === '' && $tglRaw !== '' && function_exists('pa_portal_excel_serial_to_ymd')) {
            $tYmd = pa_portal_excel_serial_to_ymd($tglRaw, false);
        }
        $pYmd   = trim((string) ($it['putus_ymd'] ?? ''));
        $pTgl   = trim((string) ($it['putus_tanggal'] ?? ''));
        if ($pTgl === '' && $pYmd !== '' && function_exists('pa_sipp_list_perkara_format_id_date')) {
            $pTgl = pa_sipp_list_perkara_format_id_date($pYmd, '');
        }
        $st     = trim((string) ($it['status'] ?? ''));
        $jp     = trim((string) ($it['jenis_putusan'] ?? ''));
        if ($jp === '' && preg_match('/^putus\s*[—–-]\s*(.+)$/iu', $st, $jpm)) {
            $jp = trim((string) $jpm[1]);
        }
        $jns = trim((string) ($it['jenis_perkara'] ?? ''));
        if ($jns !== 'Permohonan' && $jns !== 'Gugatan') {
            $jns = (stripos($nomor, 'Pdt.P') !== false) ? 'Permohonan' : 'Gugatan';
        }
        $info   = trim((string) ($it['pihak'] ?? ''));
        $isEc   = (preg_match('/\be-?court\b/i', $st . ' ' . $info) ? 1 : 0);
        $detail = esc_url_raw((string) ($it['detail_url'] ?? ''), array('http', 'https'));

        $normalized[] = array(
            'no'   => $nomor,
            'tgl'  => $tglRaw,
            'tymd' => $tYmd,
            'ptgl' => $pTgl,
            'pymd' => $pYmd,
            'klas' => trim((string) ($it['klasifikasi'] ?? '')),
            'jns'  => $jns,
            'info' => $info,
            'st'   => $st,
            'jp'   => $jp,
            'lama' => trim((string) ($it['lama'] ?? '')),
            'url'  => $detail,
            'ec'   => $isEc,
        );
    }

    return array(
        'ok'            => !empty($normalized),
        'source'        => (string) ($rawData['source'] ?? 'empty'),
        'source_format' => (string) ($rawData['source_format'] ?? ''),
        'has_pihak'     => !empty($rawData['has_pihak']),
        'period'        => (string) ($rawData['period'] ?? ''),
        'fetched_at'    => (string) ($rawData['fetched_at'] ?? ''),
        'sipp_url'      => (string) ($rawData['url'] ?? $sippUrl),
        'total'         => count($normalized),
        'items'         => $normalized,
    );
}

function pa_portal_render_statistik_kinetic_deck(string $heading, array $rows, int $activeYr, string $statUrl, string $source): string {
    $monthShort = array(1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des');
    $monthNames = array(1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
    $monthMap   = array();
    for ($m = 1; $m <= 12; $m++) {
        $monthMap[$m] = array('sisa_lalu' => 0, 'diterima' => 0, 'diputus' => 0, 'ecourt' => 0, 'sisa' => 0, 'gugatan' => 0, 'permohonan' => 0);
    }
    $hasAnyRow = false;
    $maxMo     = 0;
    foreach ($rows as $r) {
        $m    = json_decode((string) ($r['meta_json'] ?? ''), true);
        $m    = is_array($m) ? $m : array();
        $info = pa_portal_statistik_period_info($r);
        $mo   = (int) ($info['month'] ?? 0);
        if ($mo < 1 || $mo > 12) {
            continue;
        }
        $hasAnyRow = true;
        $maxMo     = max($maxMo, $mo);
        $monthMap[$mo] = array(
            'sisa_lalu'  => max(0, (int) ($m['sisa_lalu'] ?? 0)),
            'diterima'   => max(0, (int) ($m['diterima'] ?? 0)),
            'diputus'    => max(0, (int) ($m['diputus'] ?? 0)),
            'ecourt'     => max(0, (int) ($m['ecourt'] ?? 0)),
            'sisa'       => max(0, (int) ($m['sisa'] ?? 0)),
            'gugatan'    => max(0, (int) ($m['gugatan'] ?? 0)),
            'permohonan' => max(0, (int) ($m['permohonan'] ?? 0)),
        );
    }

    $caseList = function_exists('pa_portal_resolve_statistik_case_list') ? pa_portal_resolve_statistik_case_list() : array('items' => array());
    $caseItems = is_array($caseList['items'] ?? null) ? $caseList['items'] : array();
    if (!$hasAnyRow && !empty($caseItems)) {
        foreach ($caseItems as $ci) {
            $tymd = (string) ($ci['tymd'] ?? '');
            if (preg_match('/^(\d{4})-(\d{2})-\d{2}/', $tymd, $dm)) {
                $mo = (int) $dm[2];
                if ($mo >= 1 && $mo <= 12) {
                    $monthMap[$mo]['diterima']++;
                    if (!empty($ci['pymd']) || stripos((string) ($ci['st'] ?? ''), 'putus') !== false) {
                        $monthMap[$mo]['diputus']++;
                    } else {
                        $monthMap[$mo]['sisa']++;
                    }
                    if (!empty($ci['ec'])) {
                        $monthMap[$mo]['ecourt']++;
                    }
                    if (($ci['jns'] ?? '') === 'Permohonan') {
                        $monthMap[$mo]['permohonan']++;
                    } else {
                        $monthMap[$mo]['gugatan']++;
                    }
                    $maxMo     = max($maxMo, $mo);
                    $hasAnyRow = true;
                }
            }
        }
    }
    if ($maxMo < 1) {
        $maxMo = max(1, min(12, (int) wp_date('n')));
    }

    $sum = pa_portal_summarize_statistik_ytd($monthMap, $maxMo);
    $activeInspectorMo = $maxMo;
    for ($m = $maxMo; $m >= 1; $m--) {
        if ($monthMap[$m]['diterima'] > 0 || $monthMap[$m]['diputus'] > 0) {
            $activeInspectorMo = $m;
            break;
        }
    }
    $inspRow = $monthMap[$activeInspectorMo] ?? array('diterima' => 0, 'diputus' => 0, 'sisa' => 0);
    $inspPct = ($inspRow['diterima'] > 0) ? min(100, (int) round(($inspRow['diputus'] / $inspRow['diterima']) * 100)) : 0;

    // 5-Ring Concentric Radial items (from real classification counts when available, fallback to operational breakdown)
    $klasCounts = array();
    foreach ($caseItems as $ci) {
        $kLbl = trim((string) ($ci['klas'] ?? ''));
        if ($kLbl === '') {
            continue;
        }
        $klasCounts[$kLbl] = ($klasCounts[$kLbl] ?? 0) + 1;
    }
    arsort($klasCounts);
    $radialItems = array();
    $otherPills  = array();
    $radialTotal = 0;
    if (count($klasCounts) >= 2) {
        $radialTotal = max(1, array_sum($klasCounts));
        $sliceIdx    = 0;
        foreach ($klasCounts as $kName => $kVal) {
            if ($sliceIdx < 5) {
                $radialItems[] = array(
                    'label' => $kName,
                    'count' => (int) $kVal,
                    'pct'   => round(($kVal / $radialTotal) * 100, 1),
                );
            } elseif ($sliceIdx < 10) {
                $otherPills[] = array('label' => $kName, 'count' => (int) $kVal);
            }
            $sliceIdx++;
        }
    } else {
        $sumGug  = 0;
        $sumPerm = 0;
        foreach ($monthMap as $mr) {
            $sumGug  += (int) $mr['gugatan'];
            $sumPerm += (int) $mr['permohonan'];
        }
        $radialTotal = max(1, ($sum['beban'] > 0 ? $sum['beban'] : ($sum['diterima'] > 0 ? $sum['diterima'] : 1)));
        $rawPairs    = array();
        if ($sumGug > 0) {
            $rawPairs[] = array('label' => 'Perkara Gugatan', 'count' => $sumGug);
        }
        if ($sumPerm > 0) {
            $rawPairs[] = array('label' => 'Perkara Permohonan', 'count' => $sumPerm);
        }
        $rawPairs[] = array('label' => 'Perkara Masuk', 'count' => (int) $sum['diterima']);
        $rawPairs[] = array('label' => 'Perkara Diputus', 'count' => (int) $sum['diputus']);
        if ($sum['has_ecourt']) {
            $rawPairs[] = array('label' => 'Melalui e-Court', 'count' => (int) $sum['ecourt']);
        }
        $rawPairs[] = array('label' => 'Dalam Proses / Sisa', 'count' => (int) $sum['sisa']);
        foreach (array_slice($rawPairs, 0, 5) as $rp) {
            $radialItems[] = array(
                'label' => $rp['label'],
                'count' => (int) $rp['count'],
                'pct'   => $sum['diterima'] > 0 || $sum['beban'] > 0 ? min(100, round(($rp['count'] / $radialTotal) * 100, 1)) : 0.0,
            );
        }
    }
    $ringPalette = array('#d99316', '#056e4f', '#0f291e', '#0d9488', '#eab308');
    $ringRadii   = array(138, 118, 98, 78, 58);

    // 3D Isometric 12-month geometry
    $maxMonthVal = 10;
    for ($m = 1; $m <= 12; $m++) {
        $maxMonthVal = max($maxMonthVal, $monthMap[$m]['diterima'], $monthMap[$m]['diputus']);
    }
    $barPalette = array('#056e4f', '#0f291e', '#d99316');
    $baseXs     = array();
    $baseYs     = array();
    for ($i = 0; $i < 12; $i++) {
        $baseXs[$i] = 88 + ($i * 66);
        $baseYs[$i] = ($i % 2 === 0) ? 250 : 284;
    }

    // Insight sparkline points from 12 months diterima
    $sparkVals = array();
    for ($m = 1; $m <= max(2, $maxMo); $m++) {
        $sparkVals[] = (int) $monthMap[$m]['diterima'];
    }
    $sparkMax = max(1, max($sparkVals));
    $sparkPts = array();
    $spCount  = count($sparkVals);
    foreach ($sparkVals as $si => $sv) {
        $sx = round(8 + (($si / max(1, $spCount - 1)) * 108), 1);
        $sy = round(42 - (($sv / $sparkMax) * 30), 1);
        $sparkPts[] = array($sx, $sy, $sv);
    }
    $sparkLineD = '';
    foreach ($sparkPts as $si => $sp) {
        $sparkLineD .= ($si === 0 ? 'M ' : ' L ') . $sp[0] . ' ' . $sp[1];
    }
    $sparkLastX = $sparkPts[$spCount - 1][0];
    $sparkLastY = $sparkPts[$spCount - 1][1];
    $sparkAreaD = $sparkLineD . ' L ' . $sparkLastX . ' 48 L ' . $sparkPts[0][0] . ' 48 Z';

    $topInsight    = $radialItems[0] ?? array('label' => 'Perkara Masuk', 'count' => (int) $sum['diterima'], 'pct' => 0);
    $statAllUrl    = $statUrl . '#daftar-perkara';
    $uid           = 'pa-kd-' . substr(md5($heading . (string) $activeYr . (string) $sum['diterima']), 0, 6);
    $srcLabel      = ($source === 'sipp_web') ? 'SIPP Web' : 'LIPA 1 / Portal';
    $displayTotRad = count($klasCounts) >= 2 ? $radialTotal : (int) $sum['diterima'];
    ob_start();
    ?>
    <section class="pa-grid-panel pa-stats-panel pa-kd-panel-wrap" data-pa-kinetic-stats aria-label="<?php echo esc_attr($heading); ?>">
        <div class="pa-gp-head pa-kd-head">
            <h2 class="pa-gp-title"><?php echo esc_html($heading); ?> <small class="pa-kd-yr-pill"><?php echo (int) $activeYr; ?></small></h2>
            <div class="pa-kd-head-r">
                <div class="pa-kd-tabs" role="tablist" aria-label="Mode Grafik Statistik Perkara">
                    <button type="button" role="tab" id="<?php echo esc_attr($uid . '-t-monthly'); ?>" aria-controls="<?php echo esc_attr($uid . '-p-monthly'); ?>" aria-selected="true" tabindex="0" class="pa-kd-tab is-active" data-pa-kd-tab="monthly">Tren Bulanan</button>
                    <button type="button" role="tab" id="<?php echo esc_attr($uid . '-t-radial'); ?>" aria-controls="<?php echo esc_attr($uid . '-p-radial'); ?>" aria-selected="false" tabindex="-1" class="pa-kd-tab" data-pa-kd-tab="radial">Jenis &amp; Komposisi</button>
                </div>
                <a class="pa-gp-more" href="<?php echo esc_url($statAllUrl); ?>">Detail &amp; Daftar →</a>
            </div>
        </div>

        <div class="pa-kd-stage" role="tabpanel" id="<?php echo esc_attr($uid . '-p-monthly'); ?>" aria-labelledby="<?php echo esc_attr($uid . '-t-monthly'); ?>" data-pa-kd-panel="monthly">
            <div class="pa-kd-inspector" aria-live="polite">
                <strong class="pa-kd-insp-mo" data-pa-kd-f="month"><?php echo esc_html(($monthNames[$activeInspectorMo] ?? 'Bulan') . ' ' . $activeYr); ?></strong>
                <div class="pa-kd-insp-metrics">
                    <span>Diterima: <b data-pa-kd-f="in"><?php echo esc_html(number_format((int) $inspRow['diterima'], 0, ',', '.')); ?></b></span>
                    <span>Diputus: <b class="is-gold" data-pa-kd-f="out"><?php echo esc_html(number_format((int) $inspRow['diputus'], 0, ',', '.')); ?></b></span>
                    <span>Sisa: <b class="is-muted" data-pa-kd-f="rem"><?php echo esc_html(number_format((int) $inspRow['sisa'], 0, ',', '.')); ?></b></span>
                    <span class="pa-kd-insp-pill">Selesai: <b data-pa-kd-f="pct"><?php echo (int) $inspPct; ?>%</b></span>
                </div>
            </div>

            <div class="pa-kd-svg-scroll">
                <svg class="pa-kd-iso-svg" viewBox="0 0 900 368" role="img" aria-label="<?php echo esc_attr('Grafik 3D Isometrik Perkembangan Perkara per Bulan Tahun ' . $activeYr); ?>">
                    <defs>
                        <linearGradient id="<?php echo esc_attr($uid . '-floor'); ?>" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#f1f7f4"/>
                            <stop offset="100%" stop-color="#e4eee9"/>
                        </linearGradient>
                    </defs>
                    <polygon points="40,290 112,226 872,226 840,318 60,318" fill="url(#<?php echo esc_attr($uid . '-floor'); ?>)" stroke="#d5e5de" stroke-width="1"/>
                    <line x1="68" y1="252" x2="862" y2="252" stroke="#dce7e2" stroke-width="1" stroke-dasharray="4 5"/>
                    <line x1="56" y1="286" x2="852" y2="286" stroke="#cbdbd3" stroke-width="1"/>
                    <?php
                    $hw = 15;
                    $hd = 8;
                    for ($i = 0; $i < 12; $i++) :
                        $mNum    = $i + 1;
                        $mr      = $monthMap[$mNum];
                        $cx      = $baseXs[$i];
                        $cy      = $baseYs[$i];
                        $totH    = $mr['diterima'] > 0 ? max(38, (int) round(($mr['diterima'] / $maxMonthVal) * 168)) : 20;
                        $doneRat = $mr['diterima'] > 0 ? min(1, $mr['diputus'] / $mr['diterima']) : 0.0;
                        $lowH    = max(10, (int) round($totH * max(0.32, $doneRat * 0.72)));
                        $capH    = max(14, $totH - $lowH);
                        $colHex  = $barPalette[$i % 3];
                        $colDark = ($i % 3 === 0) ? '#034a35' : (($i % 3 === 1) ? '#071710' : '#a96c07');
                        $colTop  = ($i % 3 === 0) ? '#15936d' : (($i % 3 === 1) ? '#1e4234' : '#f2b134');
                        $mPct    = $mr['diterima'] > 0 ? min(100, (int) round(($mr['diputus'] / $mr['diterima']) * 100)) : 0;
                        $midY    = $cy - $lowH;
                        $topY    = $midY - $capH;
                        $isOdd   = ($i % 2 === 0);
                        $lblY    = $isOdd ? max(28, $topY - 34) : min(344, $cy + 36);
                        $tickY1  = $isOdd ? ($topY - $hd - 4) : ($cy + $hd + 2);
                        $tickY2  = $isOdd ? ($lblY + 14) : ($lblY - 12);
                        $isActCol = ($mNum === $activeInspectorMo);
                    ?>
                        <g class="pa-kd-iso-col<?php echo $isActCol ? ' is-hovered' : ''; ?>"
                           tabindex="0"
                           role="button"
                           data-pa-kd-col="<?php echo (int) $mNum; ?>"
                           data-m-label="<?php echo esc_attr(($monthNames[$mNum] ?? '') . ' ' . $activeYr); ?>"
                           data-m-in="<?php echo esc_attr(number_format((int) $mr['diterima'], 0, ',', '.')); ?>"
                           data-m-out="<?php echo esc_attr(number_format((int) $mr['diputus'], 0, ',', '.')); ?>"
                           data-m-rem="<?php echo esc_attr(number_format((int) $mr['sisa'], 0, ',', '.')); ?>"
                           data-m-pct="<?php echo (int) $mPct; ?>%"
                           data-st-drill-month="<?php echo (int) $mNum; ?>"
                           data-st-drill-bucket="all"
                           aria-label="<?php echo esc_attr(($monthNames[$mNum] ?? '') . ' ' . $activeYr . ': Diterima ' . $mr['diterima'] . ', Diputus ' . $mr['diputus'] . ', Sisa ' . $mr['sisa']); ?>">
                            <!-- Lower pedestal (settled share) -->
                            <polygon points="<?php echo ($cx - $hw) . ',' . $cy . ' ' . $cx . ',' . ($cy + $hd) . ' ' . $cx . ',' . ($midY + $hd) . ' ' . ($cx - $hw) . ',' . $midY; ?>" fill="#ffffff" stroke="#d5e2dc" stroke-width="0.8"/>
                            <polygon points="<?php echo $cx . ',' . ($cy + $hd) . ' ' . ($cx + $hw) . ',' . $cy . ' ' . ($cx + $hw) . ',' . $midY . ' ' . $cx . ',' . ($midY + $hd); ?>" fill="#e6eeea" stroke="#d5e2dc" stroke-width="0.8"/>
                            <!-- Upper colored 3D prism -->
                            <polygon points="<?php echo ($cx - $hw) . ',' . $midY . ' ' . $cx . ',' . ($midY + $hd) . ' ' . $cx . ',' . ($topY + $hd) . ' ' . ($cx - $hw) . ',' . $topY; ?>" fill="<?php echo esc_attr($colHex); ?>"/>
                            <polygon points="<?php echo $cx . ',' . ($midY + $hd) . ' ' . ($cx + $hw) . ',' . $midY . ' ' . ($cx + $hw) . ',' . $topY . ' ' . $cx . ',' . ($topY + $hd); ?>" fill="<?php echo esc_attr($colDark); ?>"/>
                            <polygon points="<?php echo $cx . ',' . ($topY - $hd) . ' ' . ($cx + $hw) . ',' . $topY . ' ' . $cx . ',' . ($topY + $hd) . ' ' . ($cx - $hw) . ',' . $topY; ?>" fill="<?php echo esc_attr($colTop); ?>"/>
                            <text x="<?php echo $cx; ?>" y="<?php echo (int) ($topY + 4); ?>" text-anchor="middle" class="pa-kd-cap-txt"><?php echo esc_html(strtoupper($monthShort[$mNum] ?? '')); ?></text>
                            <line x1="<?php echo $cx; ?>" y1="<?php echo $tickY1; ?>" x2="<?php echo $cx; ?>" y2="<?php echo $tickY2; ?>" stroke="#9eb3aa" stroke-width="1" stroke-dasharray="2 2"/>
                            <text x="<?php echo $cx; ?>" y="<?php echo $lblY; ?>" text-anchor="middle" class="pa-kd-mo-lbl"><?php echo esc_html($monthShort[$mNum] ?? ''); ?></text>
                            <text x="<?php echo $cx; ?>" y="<?php echo $lblY + 12; ?>" text-anchor="middle" class="pa-kd-mo-val"><?php echo esc_html($mr['diterima'] . ' / ' . $mr['diputus']); ?></text>
                            <title><?php echo esc_html(($monthNames[$mNum] ?? '') . ' — Masuk: ' . $mr['diterima'] . ', Putus: ' . $mr['diputus'] . ', Sisa: ' . $mr['sisa']); ?></title>
                        </g>
                    <?php endfor; ?>
                </svg>
            </div>
        </div>

        <div class="pa-kd-stage" role="tabpanel" id="<?php echo esc_attr($uid . '-p-radial'); ?>" aria-labelledby="<?php echo esc_attr($uid . '-t-radial'); ?>" data-pa-kd-panel="radial" hidden>
            <div class="pa-kd-svg-scroll">
                <svg class="pa-kd-radial-svg" viewBox="0 0 880 344" role="img" aria-label="<?php echo esc_attr('Diagram Cincin Radial Komposisi Perkara Tahun ' . $activeYr); ?>">
                    <?php
                    $rcx = 588;
                    $rcy = 172;
                    foreach ($radialItems as $ri => $item) :
                        $rad     = $ringRadii[$ri] ?? 58;
                        $clr     = $ringPalette[$ri] ?? '#056e4f';
                        $circ    = 2 * M_PI * $rad;
                        $arcFrac = max(0.08, min(0.84, ($item['pct'] > 0 ? ($item['pct'] / 100) * 0.84 + 0.12 : 0.14)));
                        $dashLen = round($circ * $arcFrac, 1);
                        $dashGap = round($circ, 1);
                        $ly      = 46 + ($ri * 62);
                        $anchorY = $rcy - $rad;
                        $elbowX  = 392 - ($ri * 14);
                        $pctStr  = number_format((float) $item['pct'], 1, ',', '.') . '%';
                        $nmShort = mb_strlen($item['label'], 'UTF-8') > 34 ? (mb_substr($item['label'], 0, 32, 'UTF-8') . '…') : $item['label'];
                    ?>
                        <g class="pa-kd-radial-item" tabindex="0">
                            <circle cx="<?php echo $rcx; ?>" cy="<?php echo $rcy; ?>" r="<?php echo $rad; ?>" fill="none" stroke="#e5eee9" stroke-width="12"/>
                            <circle cx="<?php echo $rcx; ?>" cy="<?php echo $rcy; ?>" r="<?php echo $rad; ?>" fill="none" stroke="<?php echo esc_attr($clr); ?>" stroke-width="12" stroke-linecap="round" stroke-dasharray="<?php echo $dashLen . ' ' . $dashGap; ?>" transform="rotate(-90 <?php echo $rcx . ' ' . $rcy; ?>)"/>
                            <polyline points="<?php echo '88,' . $ly . ' ' . $elbowX . ',' . $ly . ' ' . $rcx . ',' . $anchorY; ?>" fill="none" stroke="#94a3b8" stroke-width="1.25" class="pa-kd-leader"/>
                            <circle cx="<?php echo $rcx; ?>" cy="<?php echo $anchorY; ?>" r="3.4" fill="<?php echo esc_attr($clr); ?>" stroke="#ffffff" stroke-width="1.5"/>
                            <circle cx="58" cy="<?php echo $ly - 8; ?>" r="14" fill="#f8fbf9" stroke="<?php echo esc_attr($clr); ?>" stroke-width="1.8"/>
                            <text x="58" y="<?php echo $ly - 4; ?>" text-anchor="middle" class="pa-kd-ring-num" fill="<?php echo esc_attr($clr); ?>"><?php echo esc_html(str_pad((string) ($ri + 1), 2, '0', STR_PAD_LEFT)); ?></text>
                            <text x="88" y="<?php echo $ly - 8; ?>" class="pa-kd-ring-pct" fill="<?php echo esc_attr($clr); ?>"><?php echo esc_html($pctStr); ?></text>
                            <text x="88" y="<?php echo $ly + 14; ?>" class="pa-kd-ring-lbl"><?php echo esc_html($nmShort . ' · ' . number_format((int) $item['count'], 0, ',', '.') . ' Perkara'); ?></text>
                        </g>
                    <?php endforeach; ?>
                    <circle cx="<?php echo $rcx; ?>" cy="<?php echo $rcy; ?>" r="44" fill="#ffffff" stroke="#d5e5de" stroke-width="1.4"/>
                    <text x="<?php echo $rcx; ?>" y="<?php echo $rcy - 8; ?>" text-anchor="middle" class="pa-kd-hub-kicker">TOTAL</text>
                    <text x="<?php echo $rcx; ?>" y="<?php echo $rcy + 12; ?>" text-anchor="middle" class="pa-kd-hub-val"><?php echo esc_html(number_format($displayTotRad, 0, ',', '.')); ?></text>
                    <text x="<?php echo $rcx; ?>" y="<?php echo $rcy + 26; ?>" text-anchor="middle" class="pa-kd-hub-sub">Tahun <?php echo (int) $activeYr; ?></text>
                </svg>
            </div>
            <?php if (!empty($otherPills)) : ?>
                <div class="pa-kd-others">
                    <span class="pa-kd-others-lbl">Lainnya:</span>
                    <?php foreach ($otherPills as $op) : ?>
                        <span class="pa-kd-other-pill"><?php echo esc_html($op['label']); ?> <b><?php echo (int) $op['count']; ?></b></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="pa-kd-insights">
            <article class="pa-kd-ins-card">
                <div class="pa-kd-ins-txt">
                    <span class="pa-kd-ins-kicker">Sorotan Dominan</span>
                    <strong class="pa-kd-ins-name"><?php echo esc_html((string) $topInsight['label']); ?></strong>
                    <b class="pa-kd-ins-num"><?php echo esc_html(number_format((int) $topInsight['count'], 0, ',', '.')); ?></b>
                    <small><?php echo esc_html(number_format((float) $topInsight['pct'], 1, ',', '.') . '% dari total tercatat'); ?></small>
                </div>
                <div class="pa-kd-wave-bars" aria-hidden="true">
                    <span></span><span></span><span></span>
                </div>
            </article>
            <article class="pa-kd-ins-card">
                <div class="pa-kd-ins-txt">
                    <span class="pa-kd-ins-kicker">Rasio Penyelesaian</span>
                    <strong class="pa-kd-ins-name">Perkara Putus / Beban</strong>
                    <b class="pa-kd-ins-num is-gold"><?php echo esc_html(number_format((float) $sum['ratio'], 1, ',', '.') . '%'); ?></b>
                    <small><?php echo esc_html($sum['has_ecourt'] ? ('e-Court: ' . number_format((float) $sum['ecourt_pct'], 1, ',', '.') . '% dari perkara masuk') : ('Diputus ' . number_format((int) $sum['diputus'], 0, ',', '.') . ' dari beban ' . number_format((int) $sum['beban'], 0, ',', '.'))); ?></small>
                </div>
                <svg class="pa-kd-spark" viewBox="0 0 124 52" aria-hidden="true" focusable="false">
                    <defs>
                        <linearGradient id="<?php echo esc_attr($uid . '-spg'); ?>" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#f59e0b" stop-opacity="0.34"/>
                            <stop offset="100%" stop-color="#f59e0b" stop-opacity="0.02"/>
                        </linearGradient>
                    </defs>
                    <path class="pa-kd-spark-area" d="<?php echo esc_attr($sparkAreaD); ?>" fill="url(#<?php echo esc_attr($uid . '-spg'); ?>)"/>
                    <path d="<?php echo esc_attr($sparkLineD); ?>" fill="none" stroke="#fde68a" stroke-width="1.6" stroke-dasharray="3 3"/>
                    <path id="<?php echo esc_attr($uid . '-sppath'); ?>" class="pa-kd-spark-draw" pathLength="100" d="<?php echo esc_attr($sparkLineD); ?>" fill="none" stroke="#d97706" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="<?php echo $sparkLastX; ?>" cy="<?php echo $sparkLastY; ?>" r="6" class="pa-kd-spark-halo" fill="#f59e0b"/>
                    <circle cx="<?php echo $sparkLastX; ?>" cy="<?php echo $sparkLastY; ?>" r="2.8" fill="#ffffff" stroke="#b45309" stroke-width="1.8"/>
                    <?php foreach (array_slice($sparkPts, 0, 4) as $di => $dp) : ?>
                        <circle cx="<?php echo $dp[0]; ?>" cy="<?php echo $dp[1]; ?>" r="2.3" class="pa-kd-spark-dot d<?php echo (int) ($di + 1); ?>" fill="#056e4f"/>
                    <?php endforeach; ?>
                </svg>
            </article>
        </div>

        <div class="pa-stats-panel-foot">
            <span>Sumber resmi: <strong><?php echo esc_html($srcLabel); ?></strong> · Periode <?php echo (int) $activeYr; ?> (s.d. <?php echo esc_html($monthNames[$maxMo] ?? ''); ?>)</span>
            <a href="<?php echo esc_url($statAllUrl); ?>">Lihat Grafik &amp; Daftar Perkara →</a>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
}

function pa_portal_render_stats_widget(string $heading = 'Statistik Perkara', int $widthCols = 5, string $statsStyle = 'auto'): string {
    $resolved   = pa_portal_resolve_statistik_data();
    $sorted     = is_array($resolved['rows'] ?? null) ? $resolved['rows'] : array();
    $yrData     = pa_portal_filter_statistik_latest_year($sorted);
    $rows       = !empty($yrData['rows']) ? $yrData['rows'] : $sorted;
    $activeYr   = !empty($yrData['year']) ? (int) $yrData['year'] : (int) wp_date('Y');
    $statUrl    = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('statistik-perkara') : home_url('/statistik-perkara/');
    $styleNorm  = in_array($statsStyle, array('auto', 'compact', 'wide_chart', 'kinetic_deck'), true) ? $statsStyle : 'auto';
    $cfgPreset  = function_exists('pa_sinova_get_settings') ? (string) (pa_sinova_get_settings()['active_theme_preset'] ?? '') : '';
    if ($styleNorm === 'kinetic_deck' || ($styleNorm === 'auto' && $cfgPreset === 'fomalhaut')) {
        return pa_portal_render_statistik_kinetic_deck($heading, $rows, $activeYr, $statUrl, (string) ($resolved['source'] ?? 'portal'));
    }
    $useWide    = ($styleNorm === 'wide_chart') || ($styleNorm === 'auto' && $widthCols >= 9);

    // Tata letak lebar (>=9 kolom atau mode wide_chart): tampilkan Keadaan Perkara + Grafik Perkembangan Bulanan
    if ($useWide && !empty($rows)) {
        $monthMap  = array();
        $monthNames = array(1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
        foreach ($rows as $r) {
            $m    = json_decode((string) ($r['meta_json'] ?? ''), true);
            $m    = is_array($m) ? $m : array();
            $info = pa_portal_statistik_period_info($r);
            $mo   = (int) ($info['month'] ?? 0);
            if ($mo < 1 || $mo > 12) {
                continue;
            }
            $monthMap[$mo] = array(
                'sisa_lalu' => max(0, (int) ($m['sisa_lalu'] ?? 0)),
                'diterima'  => max(0, (int) ($m['diterima'] ?? 0)),
                'diputus'   => max(0, (int) ($m['diputus'] ?? 0)),
                'ecourt'    => max(0, (int) ($m['ecourt'] ?? 0)),
                'sisa'      => max(0, (int) ($m['sisa'] ?? 0)),
            );
        }
        $maxMo = !empty($monthMap) ? max(array_keys($monthMap)) : (int) wp_date('n');
        $sum   = pa_portal_summarize_statistik_ytd($monthMap, $maxMo);
        $statAllUrl = $statUrl . '#daftar-perkara';
        $kpiHref    = static function (string $bucket) use ($statUrl): string {
            return add_query_arg('perkara_bucket', $bucket, $statUrl) . '#daftar-perkara';
        };
        ob_start();
        ?>
        <section class="pa-grid-panel pa-stats-panel pa-stats-wide" aria-label="<?php echo esc_attr($heading); ?>">
            <div class="pa-gp-head">
                <h2 class="pa-gp-title">Keadaan Perkara s.d. Bulan <?php echo esc_html(($monthNames[$maxMo] ?? '') . ' ' . $activeYr); ?></h2>
                <a class="pa-gp-more" href="<?php echo esc_url($statAllUrl); ?>">Grafik &amp; Daftar →</a>
            </div>
            <div class="pa-st-kpis">
                <a class="pa-st-kpi is-slate is-widget-link" href="<?php echo esc_url($kpiHref('sisa_lalu')); ?>" title="Klik untuk melihat daftar sisa perkara tahun lalu"><span class="pa-st-kpi-idx">1</span><span class="pa-st-kpi-lbl">Sisa Tahun Lalu</span><strong class="pa-st-kpi-val"><?php echo esc_html(number_format($sum['sisa_lalu'], 0, ',', '.')); ?></strong><span class="pa-st-kpi-cta">Lihat daftar →</span></a>
                <a class="pa-st-kpi is-emerald is-widget-link" href="<?php echo esc_url($kpiHref('diterima')); ?>" title="Klik untuk melihat daftar perkara masuk"><span class="pa-st-kpi-idx">2</span><span class="pa-st-kpi-lbl">Perkara Masuk</span><strong class="pa-st-kpi-val"><?php echo esc_html(number_format($sum['diterima'], 0, ',', '.')); ?></strong><span class="pa-st-kpi-cta">Lihat daftar →</span></a>
                <a class="pa-st-kpi is-amber is-widget-link" href="<?php echo esc_url($kpiHref('diputus')); ?>" title="Klik untuk melihat daftar perkara putus"><span class="pa-st-kpi-idx">3</span><span class="pa-st-kpi-lbl">Perkara Putus</span><strong class="pa-st-kpi-val"><?php echo esc_html(number_format($sum['diputus'], 0, ',', '.')); ?></strong><span class="pa-st-kpi-cta">Lihat daftar →</span></a>
                <?php if ($sum['has_ecourt']) : ?>
                    <a class="pa-st-kpi is-teal is-widget-link" href="<?php echo esc_url($kpiHref('ecourt')); ?>" title="Klik untuk melihat daftar perkara e-Court"><span class="pa-st-kpi-idx">4</span><span class="pa-st-kpi-lbl">Perkara E-Court</span><strong class="pa-st-kpi-val"><?php echo esc_html(number_format($sum['ecourt'], 0, ',', '.')); ?></strong><small class="pa-st-kpi-sub"><?php echo esc_html(number_format($sum['ecourt_pct'], 1, ',', '.') . '% masuk'); ?></small></a>
                <?php else : ?>
                    <div class="pa-st-kpi is-teal"><span class="pa-st-kpi-idx">4</span><span class="pa-st-kpi-lbl">Perkara E-Court</span><strong class="pa-st-kpi-val">—</strong><small class="pa-st-kpi-sub">Belum tercatat</small></div>
                <?php endif; ?>
                <a class="pa-st-kpi is-terra is-widget-link" href="<?php echo esc_url($kpiHref('sisa')); ?>" title="Klik untuk melihat daftar sisa perkara"><span class="pa-st-kpi-idx">5</span><span class="pa-st-kpi-lbl">Sisa Perkara</span><strong class="pa-st-kpi-val"><?php echo esc_html(number_format($sum['sisa'], 0, ',', '.')); ?></strong><span class="pa-st-kpi-cta">Lihat daftar →</span></a>
            </div>
            <div class="pa-st-svg-wrap" style="margin-top:4px;">
                <?php echo pa_portal_render_statistik_svg_chart($monthMap, $activeYr, $maxMo); ?>
            </div>
            <div class="pa-stats-panel-foot">
                <span>Rasio penyelesaian: <strong><?php echo esc_html(number_format($sum['ratio'], 1, ',', '.') . '%'); ?></strong> · Sumber: <?php echo ($resolved['source'] === 'sipp_web') ? 'SIPP Web' : 'LIPA 1 / Portal'; ?></span>
                <a href="<?php echo esc_url($statAllUrl); ?>">Lihat Grafik &amp; Daftar Perkara →</a>
            </div>
        </section>
        <?php
        return (string) ob_get_clean();
    }

    $totIn = 0; $totOut = 0; $lastRem = 0; $lastLabel = '';
    $hasSisaLalu = false;
    $earliestSisaLalu = 0;
    $latestGug = 0; $latestPerm = 0;
    $chrono = array_reverse($rows);
    if (!empty($chrono)) {
        $cm0 = json_decode((string) ($chrono[0]['meta_json'] ?? ''), true);
        if (is_array($cm0)) {
            $earliestSisaLalu = max(0, (int) ($cm0['sisa_lalu'] ?? 0));
        }
    }
    foreach ($rows as $idx => $r) {
        $m = json_decode((string) ($r['meta_json'] ?? ''), true);
        if (!is_array($m)) $m = array();
        $sisaLalu = max(0, (int) ($m['sisa_lalu'] ?? 0));
        if ($sisaLalu > 0) {
            $hasSisaLalu = true;
        }
        $totIn  += (int) ($m['diterima'] ?? 0);
        $totOut += (int) ($m['diputus'] ?? 0);
        if ($idx === 0) {
            $lastRem    = (int) ($m['sisa'] ?? 0);
            $lastLabel  = (string) ($r['title'] ?? '');
            $latestGug  = (int) ($m['gugatan'] ?? 0);
            $latestPerm = (int) ($m['permohonan'] ?? 0);
        }
    }
    $totBeban = $hasSisaLalu ? ($earliestSisaLalu + $totIn) : $totIn;
    $ratio    = $totBeban > 0 ? min(100, round(($totOut / $totBeban) * 100, 1)) : 0;
    $statAllUrl = $statUrl . '#daftar-perkara';
    $kpiHref    = static function (string $bucket) use ($statUrl): string {
        return add_query_arg('perkara_bucket', $bucket, $statUrl) . '#daftar-perkara';
    };
    ob_start();
    ?>
    <section class="pa-grid-panel pa-stats-panel" aria-label="<?php echo esc_attr($heading); ?>">
        <div class="pa-gp-head">
            <h2 class="pa-gp-title"><?php echo esc_html($heading); ?><?php echo !empty($yrData['year']) ? ' <small style="font-size:12px;font-weight:700;color:#64748b;">(' . esc_html((string) $yrData['year']) . ')</small>' : ''; ?></h2>
            <a class="pa-gp-more" href="<?php echo esc_url($statAllUrl); ?>">Detail →</a>
        </div>
        <div class="pa-stats-mini-kpis">
            <a class="pa-smk is-widget-link" href="<?php echo esc_url($kpiHref('diterima')); ?>" title="Klik untuk melihat daftar perkara masuk"><span>Diterima</span><strong><?php echo esc_html(number_format($totIn, 0, ',', '.')); ?></strong></a>
            <a class="pa-smk is-widget-link" href="<?php echo esc_url($kpiHref('diputus')); ?>" title="Klik untuk melihat daftar perkara putus"><span>Diputus</span><strong><?php echo esc_html(number_format($totOut, 0, ',', '.')); ?></strong></a>
            <a class="pa-smk is-widget-link" href="<?php echo esc_url($kpiHref('sisa')); ?>" title="Klik untuk melihat daftar sisa perkara"><span>Sisa<?php echo $lastLabel !== '' ? ' · ' . esc_html($lastLabel) : ''; ?></span><strong><?php echo esc_html(number_format($lastRem, 0, ',', '.')); ?></strong></a>
            <a class="pa-smk pa-smk-accent is-widget-link" href="<?php echo esc_url($statAllUrl); ?>" title="Klik untuk melihat grafik dan daftar perkara"><span>Penyelesaian</span><strong><?php echo esc_html((string) $ratio); ?>%</strong></a>
        </div>
        <?php if (!empty($rows)) : ?>
            <div class="pa-stats-mini-bars">
                <?php foreach (array_slice($rows, 0, 12) as $r) :
                    $m        = json_decode((string) ($r['meta_json'] ?? ''), true);
                    if (!is_array($m)) $m = array();
                    $in       = (int) ($m['diterima'] ?? 0);
                    $sisaLalu = max(0, (int) ($m['sisa_lalu'] ?? 0));
                    $beban    = ($sisaLalu > 0 || isset($m['beban'])) ? max(0, (int) ($m['beban'] ?? ($sisaLalu + $in))) : $in;
                    $out      = (int) ($m['diputus'] ?? 0);
                    $denom    = $beban > 0 ? $beban : $in;
                    $pct      = $denom > 0 ? min(100, round(($out / $denom) * 100, 1)) : 0;
                ?>
                    <div class="pa-smb-row">
                        <div class="pa-smb-top">
                            <strong><?php echo esc_html((string) $r['title']); ?></strong>
                            <span><?php echo esc_html("{$out}/{$denom} ({$pct}%)"); ?></span>
                        </div>
                        <div class="pa-prog-bar" role="progressbar" aria-label="<?php echo esc_attr('Rasio penyelesaian perkara ' . (string) $r['title']); ?>" aria-valuenow="<?php echo esc_attr((string) $pct); ?>" aria-valuemin="0" aria-valuemax="100"><span style="width:<?php echo esc_attr((string) $pct); ?>%;"></span></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="pa-stats-panel-foot">
                <span><?php echo count($rows); ?> periode<?php echo ($latestGug > 0 || $latestPerm > 0) ? (' · Gugatan ' . number_format($latestGug, 0, ',', '.') . ' · Permohonan ' . number_format($latestPerm, 0, ',', '.')) : ''; ?></span>
                <a href="<?php echo esc_url($statAllUrl); ?>">Lihat Grafik &amp; Daftar Perkara →</a>
            </div>
        <?php else : ?>
            <p class="pa-sched-empty">Data statistik perkara periode berjalan sedang dalam proses pembaruan berkala.<?php
                if (function_exists('pa_sinova_frontend_admin_tip')) {
                    echo ' ' . pa_sinova_frontend_admin_tip('Aktifkan sinkronisasi SIPP Web atau impor Excel LIPA 1 di SINOVA Hub → Data Operasional.', 'data');
                }
            ?></p>
        <?php endif; ?>
    </section>
    <?php
    return (string) ob_get_clean();
}

/**
 * Selesaikan urutan tab dan tab aktif pertama untuk panel Pengumuman & Panggilan Ghaib.
 */
function pa_portal_resolve_announcement_tabs(array $tabItemsMap, string $rawOrder = '', string $defaultTab = 'auto', array $opts = array()): array {
    $allKeys    = array('satker', 'ghaib', 'ma', 'badilag', 'pta');
    $orderParts = array_values(array_unique(array_intersect(
        array_map('sanitize_key', explode(',', $rawOrder !== '' ? $rawOrder : 'satker,ghaib,ma,badilag,pta')),
        $allKeys
    )));
    foreach ($allKeys as $k) {
        if (!in_array($k, $orderParts, true)) {
            $orderParts[] = $k;
        }
    }

    $ptaLabel     = trim((string) ($opts['pta_label'] ?? 'PTA')) ?: 'PTA';
    $ptaEnabled   = !empty($opts['pta_enabled']);
    $ptaDisabled  = !empty($opts['pta_disabled']);
    $ghaibEnabled = array_key_exists('ghaib_enabled', $opts)
        ? !empty($opts['ghaib_enabled'])
        : (!function_exists('pa_sinova_is_ghaib_enabled') || pa_sinova_is_ghaib_enabled());
    $ghaibLbl     = trim((string) ($opts['ghaib_label'] ?? (function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label() : 'Panggilan Ghaib'))) ?: 'Panggilan Ghaib';
    $defs       = array(
        'satker'  => array('key' => 'satker',  'label' => 'Pengumuman',    'ext' => false, 'ph_ico' => '📣', 'ph_lbl' => 'Pengumuman Resmi Satker'),
        'ghaib'   => array('key' => 'ghaib',   'label' => $ghaibLbl,       'ext' => false, 'ph_ico' => '📜', 'ph_lbl' => $ghaibLbl . ' Satker'),
        'ma'      => array('key' => 'ma',      'label' => 'MA RI',         'ext' => true,  'ph_ico' => '⚖',  'ph_lbl' => 'Mahkamah Agung RI'),
        'badilag' => array('key' => 'badilag', 'label' => 'Badilag',       'ext' => true,  'ph_ico' => '🏛', 'ph_lbl' => 'Ditjen Badilag MA RI'),
        'pta'     => array('key' => 'pta',     'label' => $ptaLabel,       'ext' => true,  'ph_ico' => '⚖',  'ph_lbl' => $ptaLabel),
    );

    $orderedTabs = array();
    foreach ($orderParts as $k) {
        if ($k === 'ghaib' && !$ghaibEnabled) {
            continue;
        }
        if ($k === 'pta' && ($ptaDisabled || (!$ptaEnabled && empty($tabItemsMap['pta']) && $defaultTab !== 'pta'))) {
            continue;
        }
        $meta           = $defs[$k];
        $meta['items']  = array_values((array) ($tabItemsMap[$k] ?? array()));
        $orderedTabs[]  = $meta;
    }

    $activeKey = '';
    $reqDef    = sanitize_key($defaultTab);
    if ($reqDef !== '' && $reqDef !== 'auto') {
        foreach ($orderedTabs as $tb) {
            if ($tb['key'] === $reqDef) {
                $activeKey = $reqDef;
                break;
            }
        }
    }
    if ($activeKey === '') {
        foreach ($orderedTabs as $tb) {
            if (!empty($tb['items'])) {
                $activeKey = $tb['key'];
                break;
            }
        }
    }
    if ($activeKey === '' && !empty($orderedTabs)) {
        $activeKey = $orderedTabs[0]['key'];
    }

    return array(
        'tabs'       => $orderedTabs,
        'active_key' => $activeKey,
    );
}

// Helper Pengumuman & Panggilan Ghaib ringkas (tab Satker / Panggilan Ghaib / MA RI / Badilag / PTA) dengan urutan & tab aktif kustom
function pa_portal_render_announcements_compact(string $heading = 'Pengumuman & Panggilan Ghaib', int $limit = 5, array $opts = array()): string {
    $limit    = max(2, min(10, $limit));
    $cfg      = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $ghaibOn  = !function_exists('pa_sinova_is_ghaib_enabled') || pa_sinova_is_ghaib_enabled($cfg);
    $ghaibLbl = function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label($cfg) : 'Panggilan Ghaib';
    $ptaOff   = ((string) ($cfg['enable_pta_announcements'] ?? '1')) === '0';
    if ($heading === 'Pengumuman & Panggilan Ghaib') {
        $heading = $ghaibOn ? ('Pengumuman & ' . $ghaibLbl) : 'Pengumuman Resmi';
    }
    $satkerIt = function_exists('pa_portal_get_satker_announcements') ? pa_portal_get_satker_announcements($limit) : array();
    $ghaibIt  = ($ghaibOn && function_exists('pa_portal_get_ghaib_announcements')) ? pa_portal_get_ghaib_announcements($limit) : array();
    $feeds    = function_exists('pa_portal_get_official_feeds') ? pa_portal_get_official_feeds(false) : array('ma' => array(), 'badilag' => array(), 'pta' => array(), 'pta_url' => '', 'pta_label' => 'PTA');
    $maIt     = array_slice((array) ($feeds['ma'] ?? array()), 0, $limit);
    $bdIt     = array_slice((array) ($feeds['badilag'] ?? array()), 0, $limit);
    $ptaUrl   = $ptaOff ? '' : trim((string) ($feeds['pta_url'] ?? ''));
    $ptaLabel = trim((string) ($feeds['pta_label'] ?? 'PTA')) ?: 'PTA';
    $ptaIt    = $ptaUrl !== '' ? array_slice((array) ($feeds['pta'] ?? array()), 0, $limit) : array();
    $needsHyd = (empty($maIt) && empty($bdIt)) || ($ptaUrl !== '' && empty($ptaIt));
    $allUrl   = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('pengumuman-resmi') : home_url('/pengumuman-resmi/');

    $tabOrder   = trim((string) ($opts['tab_order'] ?? ($cfg['announcements_tab_order'] ?? 'satker,ghaib,ma,badilag,pta')));
    $defaultTab = trim((string) ($opts['default_tab'] ?? ($cfg['announcements_default_tab'] ?? 'auto')));
    $resolved   = pa_portal_resolve_announcement_tabs(
        array('satker' => $satkerIt, 'ghaib' => $ghaibIt, 'ma' => $maIt, 'badilag' => $bdIt, 'pta' => $ptaIt),
        $tabOrder,
        $defaultTab,
        array('pta_label' => $ptaLabel, 'pta_enabled' => ($ptaUrl !== ''), 'pta_disabled' => $ptaOff, 'ghaib_enabled' => $ghaibOn, 'ghaib_label' => $ghaibLbl)
    );
    $groups    = $resolved['tabs'];
    $activeKey = $resolved['active_key'];
    $uid       = 'pa-ann-' . substr(md5($heading . (string) $limit . $tabOrder . $defaultTab), 0, 5);
    ob_start();
    ?>
    <section class="pa-grid-panel pa-ann-compact" data-pa-sched-hub data-default-tab="<?php echo esc_attr($activeKey); ?>" data-pa-ann-hydrate="<?php echo $needsHyd ? '1' : '0'; ?>" data-pa-feeds-limit="<?php echo (int) $limit; ?>" aria-label="<?php echo esc_attr($heading); ?>">
        <div class="pa-gp-head">
            <h2 class="pa-gp-title"><?php echo esc_html($heading); ?></h2>
            <a class="pa-gp-more" href="<?php echo esc_url($allUrl); ?>">Semua →</a>
        </div>
        <div class="pa-ann-tabs" role="tablist" aria-label="Sumber Pengumuman">
            <?php foreach ($groups as $g) :
                $k      = $g['key'];
                $tid    = $uid . '-t-' . $k;
                $pid    = $uid . '-p-' . $k;
                $isAct  = ($k === $activeKey);
            ?>
                <button type="button" role="tab" id="<?php echo esc_attr($tid); ?>" aria-controls="<?php echo esc_attr($pid); ?>" aria-selected="<?php echo $isAct ? 'true' : 'false'; ?>" tabindex="<?php echo $isAct ? '0' : '-1'; ?>" class="pa-ann-tab<?php echo $isAct ? ' is-active' : ''; ?>" data-sched-tab="<?php echo esc_attr($k); ?>">
                    <span><?php echo esc_html($g['label']); ?></span>
                    <?php if ($k === 'ghaib' && !empty($g['items'])) : ?>
                        <span class="pa-ann-tab-cnt"><?php echo count($g['items']); ?></span>
                    <?php endif; ?>
                </button>
            <?php endforeach; ?>
        </div>
        <?php
        foreach ($groups as $g) :
            $k      = $g['key'];
            $tid    = $uid . '-t-' . $k;
            $pid    = $uid . '-p-' . $k;
            $isAct  = ($k === $activeKey);
            $gItems = (array) $g['items'];
            $spot   = !empty($gItems) ? $gItems[0] : null;
            $rest   = count($gItems) > 1 ? array_slice($gItems, 1) : array();
            $extAtr = $g['ext'] ? 'target="_blank" rel="noopener noreferrer"' : '';
        ?>
            <div role="tabpanel" id="<?php echo esc_attr($pid); ?>" aria-labelledby="<?php echo esc_attr($tid); ?>" data-sched-panel="<?php echo esc_attr($k); ?>" <?php echo !$isAct ? 'hidden' : ''; ?>>
                <?php if ($spot) :
                    $sTitle   = (string) ($spot['title'] ?? '');
                    $sUrl     = (string) ($spot['url'] ?? ($spot['link'] ?? '#'));
                    $sDate    = trim((string) ($spot['date'] ?? ($spot['date_label'] ?? '')));
                    $sThumb   = trim((string) ($spot['thumb'] ?? ''));
                    $sEx      = trim((string) ($spot['excerpt'] ?? ''));
                    $sPay     = (!empty($spot['ghaib_payload']) && is_array($spot['ghaib_payload'])) ? $spot['ghaib_payload'] : null;
                    $sTrigAtr = $sPay !== null
                        ? (' data-pa-relaas-trigger="1" data-pa-relaas="' . esc_attr((string) wp_json_encode($sPay, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . '" aria-haspopup="dialog"')
                        : '';
                ?>
                    <article class="pa-ann-spotlight" data-pa-ann-spot="<?php echo esc_attr($k); ?>">
                        <a href="<?php echo esc_url($sUrl); ?>" <?php echo $extAtr . $sTrigAtr; ?>>
                            <div class="pa-ann-spot-media<?php echo $sThumb === '' ? ' is-placeholder' : ''; ?>">
                                <?php if ($sThumb !== '') : ?>
                                    <div class="pa-ann-spot-fb" aria-hidden="true"><?php echo pa_portal_render_smart_cover($spot, $k, $g['ph_lbl'], true); ?></div>
                                    <img class="pa-ann-spot-img" src="<?php echo esc_url($sThumb); ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                                <?php else : ?>
                                    <?php echo pa_portal_render_smart_cover($spot, $k, $g['ph_lbl'], true); ?>
                                <?php endif; ?>
                                <span class="pa-ann-spot-badge">TERBARU<?php echo $sDate !== '' ? ' · ' . esc_html($sDate) : ''; ?></span>
                            </div>
                            <div class="pa-ann-spot-body">
                                <strong class="pa-ann-spot-title"><?php echo esc_html($sTitle); ?></strong>
                                <?php if ($sEx !== '') : ?>
                                    <p class="pa-ann-spot-ex"><?php echo esc_html($sEx); ?></p>
                                <?php endif; ?>
                                <?php if ($sPay !== null) : ?>
                                    <span class="pa-ann-relaas-cta">👁 Pratinjau Relaas</span>
                                <?php endif; ?>
                            </div>
                        </a>
                    </article>
                <?php elseif ($g['ext']) : ?>
                    <div data-pa-ann-spot="<?php echo esc_attr($k); ?>"></div>
                <?php endif; ?>

                <ul class="pa-feed-list" data-pa-ann-list="<?php echo esc_attr($k); ?>">
                    <?php if (empty($gItems)) : ?>
                        <li class="pa-feed-empty">Belum ada <?php echo $k === 'ghaib' ? esc_html(strtolower($ghaibLbl)) : 'pengumuman'; ?> terbaru.</li>
                    <?php else : foreach ($rest as $it) :
                        $title    = (string) ($it['title'] ?? '');
                        $url      = (string) ($it['url'] ?? ($it['link'] ?? '#'));
                        $date     = trim((string) ($it['date'] ?? ($it['date_label'] ?? '')));
                        $thumb    = trim((string) ($it['thumb'] ?? ''));
                        $itPay    = (!empty($it['ghaib_payload']) && is_array($it['ghaib_payload'])) ? $it['ghaib_payload'] : null;
                        $itTrig   = $itPay !== null
                            ? (' data-pa-relaas-trigger="1" data-pa-relaas="' . esc_attr((string) wp_json_encode($itPay, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . '" aria-haspopup="dialog"')
                            : '';
                    ?>
                        <li class="pa-feed-item">
                            <a href="<?php echo esc_url($url); ?>" <?php echo $extAtr . $itTrig; ?>>
                                <?php if ($thumb !== '') : ?>
                                    <span class="pa-feed-thumb has-img"><img src="<?php echo esc_url($thumb); ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer"><span class="pa-feed-thumb-fb" aria-hidden="true"><?php echo $g['ph_ico']; ?></span></span>
                                <?php else : ?>
                                    <span class="pa-feed-thumb pa-feed-thumb-ph" aria-hidden="true"><?php echo $g['ph_ico']; ?></span>
                                <?php endif; ?>
                                <span class="pa-feed-content">
                                    <?php if ($date !== '') : ?><span class="pa-feed-date"><?php echo esc_html($date); ?></span><?php endif; ?>
                                    <span class="pa-feed-title"><?php echo esc_html($title); ?></span>
                                </span>
                            </a>
                        </li>
                    <?php endforeach; endif; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </section>
    <?php
    return (string) ob_get_clean();
}

/**
 * Shortcode [pa_central_feeds]: Zona 3 — Kanal Informasi Resmi Peradilan Pusat (MA RI, Ditjen Badilag, & PTA Wilayah).
 */
add_shortcode('pa_central_feeds', static function ($atts) {
    $cfgAtts = shortcode_atts(array(
        'style' => 'tabs',
        'limit' => 3,
        'title' => 'Kanal Peradilan Pusat',
    ), $atts, 'pa_central_feeds');
    $style    = ($cfgAtts['style'] === 'tri_column') ? 'tri_column' : 'tabs';
    $limit    = max(2, min(8, (int) $cfgAtts['limit']));
    $title    = trim((string) $cfgAtts['title']) ?: 'Kanal Peradilan Pusat';
    $feeds    = pa_portal_get_official_feeds(false);
    $maIt     = array_slice((array) ($feeds['ma'] ?? array()), 0, $limit);
    $bdIt     = array_slice((array) ($feeds['badilag'] ?? array()), 0, $limit);
    $ptaUrl   = trim((string) ($feeds['pta_url'] ?? ''));
    $ptaLabel = trim((string) ($feeds['pta_label'] ?? 'PTA')) ?: 'PTA';
    $ptaIt    = $ptaUrl !== '' ? array_slice((array) ($feeds['pta'] ?? array()), 0, $limit) : array();
    $needsHyd = (empty($maIt) && empty($bdIt)) || ($ptaUrl !== '' && empty($ptaIt));
    $moreUrl  = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('pengumuman-resmi') : home_url('/pengumuman-resmi/');
    $uid      = 'pa-cf-' . substr(md5($title . $style . (string) $limit), 0, 5);

    $channels = array(
        array('key' => 'ma',      'label' => 'Mahkamah Agung RI',    'pill' => 'MA RI',   'items' => $maIt, 'ico' => '⚖',  'url' => 'https://www.mahkamahagung.go.id/id/pengumuman'),
        array('key' => 'badilag', 'label' => 'Ditjen Badilag MA RI', 'pill' => 'BADILAG', 'items' => $bdIt, 'ico' => '🏛', 'url' => 'https://badilag.mahkamahagung.go.id/pengumuman-elektronik'),
    );
    if ($ptaUrl !== '') {
        $ptaPageUrl = (string) (preg_replace('#/\?format=feed.*$#i', '', $ptaUrl) ?: $ptaUrl);
        $channels[] = array('key' => 'pta', 'label' => $ptaLabel, 'pill' => 'PTA', 'items' => $ptaIt, 'ico' => '⚖', 'url' => $ptaPageUrl);
    }

    ob_start();
    ?>
    <section class="pa-grid-panel pa-central-feeds pa-cf-<?php echo esc_attr($style); ?>" <?php echo $style === 'tabs' ? 'data-pa-sched-hub ' : ''; ?>data-pa-ann-hydrate="<?php echo $needsHyd ? '1' : '0'; ?>" data-pa-feeds-limit="<?php echo (int) $limit; ?>" aria-label="<?php echo esc_attr($title); ?>">
        <div class="pa-gp-head">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <span class="pa-cf-zone-tag">PERADILAN PUSAT</span>
                <h2 class="pa-gp-title"><?php echo esc_html($title); ?></h2>
            </div>
            <a class="pa-gp-more" href="<?php echo esc_url($moreUrl); ?>">Semua Siaran Resmi →</a>
        </div>

        <?php if ($style === 'tabs') : ?>
            <div class="pa-ann-tabs pa-cf-tabs" role="tablist" aria-label="Pilih Kanal Peradilan Pusat">
                <?php foreach ($channels as $cIdx => $ch) : ?>
                    <button type="button" role="tab" id="<?php echo esc_attr($uid . '-t-' . $ch['key']); ?>" aria-controls="<?php echo esc_attr($uid . '-p-' . $ch['key']); ?>" aria-selected="<?php echo $cIdx === 0 ? 'true' : 'false'; ?>" tabindex="<?php echo $cIdx === 0 ? '0' : '-1'; ?>" class="pa-ann-tab<?php echo $cIdx === 0 ? ' is-active' : ''; ?>" data-sched-tab="<?php echo esc_attr($ch['key']); ?>"><?php echo esc_html($ch['label']); ?></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="<?php echo $style === 'tri_column' ? ('pa-cf-tri-grid' . (count($channels) === 2 ? ' is-2col' : '')) : 'pa-cf-tab-panels'; ?>">
            <?php foreach ($channels as $cIdx => $ch) :
                $items = (array) $ch['items'];
                $spot  = !empty($items) ? $items[0] : null;
                $rest  = count($items) > 1 ? array_slice($items, 1) : array();
            ?>
                <div <?php echo $style === 'tabs' ? ('role="tabpanel" id="' . esc_attr($uid . '-p-' . $ch['key']) . '" aria-labelledby="' . esc_attr($uid . '-t-' . $ch['key']) . '" data-sched-panel="' . esc_attr($ch['key']) . '" ' . ($cIdx > 0 ? 'hidden' : '')) : 'class="pa-cf-col"'; ?>>
                    <?php if ($style === 'tri_column') : ?>
                        <div class="pa-cf-col-head">
                            <strong><?php echo esc_html($ch['label']); ?></strong>
                            <a href="<?php echo esc_url($ch['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($ch['pill']); ?> ↗</a>
                        </div>
                    <?php endif; ?>
                    <div class="pa-cf-col-layout<?php echo $style === 'tabs' ? ' is-tabbed' : ''; ?>">
                        <?php if ($spot) :
                            $sTitle = (string) ($spot['title'] ?? '');
                            $sUrl   = (string) ($spot['url'] ?? ($spot['link'] ?? '#'));
                            $sDate  = trim((string) ($spot['date'] ?? ($spot['date_label'] ?? '')));
                            $sThumb = trim((string) ($spot['thumb'] ?? ''));
                            $sEx    = trim((string) ($spot['excerpt'] ?? ''));
                        ?>
                            <article class="pa-ann-spotlight pa-cf-spot" data-pa-ann-spot="<?php echo esc_attr($ch['key']); ?>">
                                <a href="<?php echo esc_url($sUrl); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr($sTitle); ?>">
                                    <div class="pa-ann-spot-media<?php echo $sThumb === '' ? ' is-placeholder' : ''; ?>">
                                        <?php if ($sThumb !== '') : ?>
                                            <div class="pa-ann-spot-fb" aria-hidden="true"><?php echo pa_portal_render_smart_cover($spot, $ch['key'], $ch['label'], true); ?></div>
                                            <img class="pa-ann-spot-img" src="<?php echo esc_url($sThumb); ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                                        <?php else : ?>
                                            <?php echo pa_portal_render_smart_cover($spot, $ch['key'], $ch['label'], true); ?>
                                        <?php endif; ?>
                                        <span class="pa-ann-spot-badge"><?php echo esc_html($ch['pill']); ?><?php echo $sDate !== '' ? ' · ' . esc_html($sDate) : ''; ?></span>
                                    </div>
                                    <div class="pa-ann-spot-body">
                                        <strong class="pa-ann-spot-title"><?php echo esc_html($sTitle); ?></strong>
                                        <?php if ($sEx !== '') : ?><p class="pa-ann-spot-ex"><?php echo esc_html($sEx); ?></p><?php endif; ?>
                                    </div>
                                </a>
                            </article>
                        <?php else : ?>
                            <div data-pa-ann-spot="<?php echo esc_attr($ch['key']); ?>"></div>
                        <?php endif; ?>

                        <ul class="pa-feed-list" data-pa-ann-list="<?php echo esc_attr($ch['key']); ?>">
                            <?php if (empty($items)) : ?>
                                <li class="pa-feed-empty">Belum ada pengumuman terbaru dari <?php echo esc_html($ch['label']); ?>.</li>
                            <?php else : foreach ($rest as $it) :
                                $itTitle = (string) ($it['title'] ?? '');
                                $itUrl   = (string) ($it['url'] ?? ($it['link'] ?? '#'));
                                $itDate  = trim((string) ($it['date_label'] ?? ($it['date'] ?? '')));
                                $itThumb = trim((string) ($it['thumb'] ?? ''));
                            ?>
                                <li class="pa-feed-item">
                                    <a href="<?php echo esc_url($itUrl); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr($itTitle); ?>">
                                        <?php if ($itThumb !== '') : ?>
                                            <span class="pa-feed-thumb has-img"><img src="<?php echo esc_url($itThumb); ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer"><span class="pa-feed-thumb-fb" aria-hidden="true"><?php echo $ch['ico']; ?></span></span>
                                        <?php else : ?>
                                            <span class="pa-feed-thumb pa-feed-thumb-ph" aria-hidden="true"><?php echo $ch['ico']; ?></span>
                                        <?php endif; ?>
                                        <span class="pa-feed-content">
                                            <?php if ($itDate !== '') : ?><span class="pa-feed-date"><?php echo esc_html($itDate); ?></span><?php endif; ?>
                                            <span class="pa-feed-title"><?php echo esc_html($itTitle); ?></span>
                                        </span>
                                        <span class="pa-feed-ext" aria-hidden="true">&#8599;</span>
                                    </a>
                                </li>
                            <?php endforeach; endif; ?>
                        </ul>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
});

/**
 * Shortcode [pa_sinova_articles]: Zona 3/4 — Tab Pojok Edukasi & Artikel Hukum Satuan Kerja.
 */
add_shortcode('pa_sinova_articles', static function ($atts) {
    $cfgAtts = shortcode_atts(array(
        'count'           => 6,
        'layout'          => 'tabs',
        'category'        => 'artikel,edukasi,opini,tulisan-hukum',
        'title'           => 'Pojok Edukasi & Artikel Hukum',
        'fallback_berita' => '0',
    ), is_array($atts) ? $atts : array(), 'pa_sinova_articles');
    $count          = max(1, min(12, (int) $cfgAtts['count']));
    $layout         = in_array((string) $cfgAtts['layout'], array('tabs', 'grid', 'editorial', 'guide', 'list'), true) ? (string) $cfgAtts['layout'] : 'tabs';
    $title          = trim((string) $cfgAtts['title']) ?: 'Pojok Edukasi & Artikel Hukum';
    $cats           = array_values(array_unique(array_filter(array_map('sanitize_title', explode(',', (string) $cfgAtts['category'])))));
    $allowFallback  = ((string) $cfgAtts['fallback_berita'] === '1');

    $catObjs = array();
    $catIds  = array();
    if (!empty($cats) && function_exists('get_category_by_slug')) {
        foreach ($cats as $cs) {
            $cObj = get_category_by_slug($cs);
            if ($cObj && !is_wp_error($cObj)) {
                $catIds[]       = (int) $cObj->term_id;
                $catObjs[$cs]   = $cObj;
            }
        }
    }

    $qArgs = array(
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => $count,
        'orderby'        => 'date',
        'order'          => 'DESC',
    );
    if (!empty($catIds)) {
        $qArgs['category__in'] = $catIds;
    }
    $posts      = !empty($catIds) ? get_posts($qArgs) : array();
    $isFallback = false;
    if (empty($posts) && $allowFallback) {
        $isFallback = true;
        unset($qArgs['category__in']);
        if (function_exists('get_category_by_slug')) {
            $annCat = get_category_by_slug('pengumuman');
            if ($annCat && !is_wp_error($annCat)) {
                $qArgs['category__not_in'] = array((int) $annCat->term_id);
            }
        }
        $posts = get_posts($qArgs);
    }

    $moreUrl = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('artikel-hukum') : (function_exists('pa_sinova_news_archive_url') ? pa_sinova_news_archive_url() : home_url('/?post_type=post'));
    foreach ($catObjs as $cObj) {
        if ((int) ($cObj->count ?? 0) > 0 && function_exists('get_category_link')) {
            $moreUrl = (string) get_category_link((int) $cObj->term_id);
            break;
        }
    }

    if (empty($posts)) {
        $artAdminTip = function_exists('pa_sinova_frontend_admin_tip')
            ? pa_sinova_frontend_admin_tip('Publikasikan pos dengan kategori Artikel, Edukasi Hukum, Opini, atau Tulisan Hukum melalui menu WP Admin → Posts.', '')
            : '';
        return '<section class="pa-grid-panel pa-articles-wrap pa-art-empty-public" aria-label="' . esc_attr($title) . '"><div class="pa-gp-head"><div><span class="pa-art-zone-tag">POJOK EDUKASI HUKUM</span><h2 class="pa-gp-title">' . esc_html($title) . $artAdminTip . '</h2></div><a class="pa-gp-more" href="' . esc_url($moreUrl) . '">Indeks Artikel →</a></div><p class="pa-sched-empty">Belum ada publikasi artikel atau kajian hukum pada kategori ini.</p></section>';
    }

    $renderArticleCard = static function ($p, int $idx, string $mode, bool $fb): string {
        $permalink = (string) get_permalink($p);
        $dateStr   = get_the_date('d M Y', $p);
        $plainBody = trim(wp_strip_all_tags((string) ($p->post_excerpt ?: $p->post_content)));
        $wordCnt   = str_word_count($plainBody);
        $readMins  = max(1, (int) ceil($wordCnt / 180));
        $excerpt   = wp_trim_words($plainBody, ($mode === 'editorial' && $idx === 0) ? 24 : 16, '...');
        $thumbUrl  = pa_portal_extract_post_thumb($p, 'medium_large');
        $postCats  = function_exists('get_the_category') ? get_the_category($p->ID) : array();
        $catLbl    = (!empty($postCats) && !is_wp_error($postCats)) ? (string) $postCats[0]->name : ($fb ? 'Wawasan Peradilan' : 'Artikel Hukum');
        ob_start();
        ?>
        <article class="pa-art-card<?php echo ($mode === 'editorial' && $idx === 0) ? ' is-featured' : ''; ?>">
            <a class="pa-art-thumb" href="<?php echo esc_url($permalink); ?>" tabindex="-1" aria-hidden="true">
                <?php if ($thumbUrl !== '') : ?>
                    <img src="<?php echo esc_url($thumbUrl); ?>" alt="" loading="lazy" decoding="async">
                <?php else : ?>
                    <?php echo pa_portal_render_smart_cover(array('title' => get_the_title($p), 'category' => $catLbl), 'artikel', 'Artikel & Edukasi Hukum', $mode !== 'editorial' || $idx > 0); ?>
                <?php endif; ?>
            </a>
            <div class="pa-art-body">
                <div class="pa-art-meta">
                    <span class="pa-art-cat"><?php echo esc_html($catLbl); ?></span>
                    <span class="pa-art-time"><?php echo esc_html($dateStr); ?> · <?php echo (int) $readMins; ?> mnt baca</span>
                </div>
                <h3><a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html(get_the_title($p)); ?></a></h3>
                <?php if ($excerpt !== '') : ?>
                    <p><?php echo esc_html($excerpt); ?></p>
                <?php endif; ?>
            </div>
        </article>
        <?php
        return (string) ob_get_clean();
    };

    $tabGroups = array();
    if ($layout === 'tabs') {
        $tabGroups['all'] = array('key' => 'all', 'label' => 'Semua Artikel', 'posts' => $posts);
        foreach ($catObjs as $cSlug => $cObj) {
            $cPosts = get_posts(array(
                'post_type'      => 'post',
                'post_status'    => 'publish',
                'cat'            => (int) $cObj->term_id,
                'posts_per_page' => $count,
                'orderby'        => 'date',
                'order'          => 'DESC',
            ));
            if (!empty($cPosts)) {
                $tabGroups['cat-' . $cSlug] = array(
                    'key'   => 'cat-' . $cSlug,
                    'label' => (string) $cObj->name,
                    'posts' => $cPosts,
                );
            }
        }
    }
    $uid = 'pa-art-' . substr(md5($title . $layout . (string) $count), 0, 5);

    ob_start();
    ?>
    <section class="pa-grid-panel pa-articles-wrap pa-art-<?php echo esc_attr($layout); ?>" <?php echo $layout === 'tabs' ? 'data-pa-sched-hub data-default-tab="all" ' : ''; ?>aria-label="<?php echo esc_attr($title); ?>">
        <div class="pa-gp-head">
            <div>
                <span class="pa-art-zone-tag">POJOK EDUKASI HUKUM</span>
                <h2 class="pa-gp-title"><?php echo esc_html($title); ?></h2>
            </div>
            <a class="pa-gp-more" href="<?php echo esc_url($moreUrl); ?>">Semua Artikel →</a>
        </div>
        <?php if ($layout === 'tabs' && count($tabGroups) > 1) : ?>
            <div class="pa-ann-tabs pa-art-tabs" role="tablist" aria-label="Kategori Artikel Hukum">
                <?php $tgIdx = 0; foreach ($tabGroups as $tg) :
                    $isFirst = ($tgIdx === 0);
                    $tid     = $uid . '-t-' . $tg['key'];
                    $pid     = $uid . '-p-' . $tg['key'];
                ?>
                    <button type="button" role="tab" id="<?php echo esc_attr($tid); ?>" aria-controls="<?php echo esc_attr($pid); ?>" aria-selected="<?php echo $isFirst ? 'true' : 'false'; ?>" tabindex="<?php echo $isFirst ? '0' : '-1'; ?>" class="pa-ann-tab<?php echo $isFirst ? ' is-active' : ''; ?>" data-sched-tab="<?php echo esc_attr($tg['key']); ?>">
                        <span><?php echo esc_html($tg['label']); ?></span>
                        <span class="pa-ann-tab-cnt"><?php echo count($tg['posts']); ?></span>
                    </button>
                <?php $tgIdx++; endforeach; ?>
            </div>
            <div class="pa-art-tab-panels">
                <?php $tgIdx = 0; foreach ($tabGroups as $tg) :
                    $isFirst = ($tgIdx === 0);
                    $tid     = $uid . '-t-' . $tg['key'];
                    $pid     = $uid . '-p-' . $tg['key'];
                ?>
                    <div role="tabpanel" id="<?php echo esc_attr($pid); ?>" aria-labelledby="<?php echo esc_attr($tid); ?>" data-sched-panel="<?php echo esc_attr($tg['key']); ?>" <?php echo !$isFirst ? 'hidden' : ''; ?>>
                        <div class="pa-art-list pa-art-layout-grid">
                            <?php foreach ($tg['posts'] as $idx => $p) {
                                echo $renderArticleCard($p, (int) $idx, 'grid', $isFallback);
                            } ?>
                        </div>
                    </div>
                <?php $tgIdx++; endforeach; ?>
            </div>
        <?php else : ?>
            <div class="pa-art-list pa-art-layout-<?php echo esc_attr($layout === 'tabs' ? 'grid' : $layout); ?>">
                <?php foreach ($posts as $idx => $p) {
                    echo $renderArticleCard($p, (int) $idx, $layout === 'tabs' ? 'grid' : $layout, $isFallback);
                } ?>
            </div>
        <?php endif; ?>
    </section>
    <?php
    return (string) ob_get_clean();
});

// ============================================================================
// 5. FEED MEDIA SOSIAL RINGAN (INSTAGRAM RSS/BEHOLD, YOUTUBE RSS, TIKTOK/FB/X, MANUAL)
// ============================================================================

function pa_portal_normalize_youtube_feed_url(string $input): string {
    $val = trim($input);
    if ($val === '') {
        return '';
    }
    if (preg_match('/^(?:PL|UU|OLAK|FL)[a-zA-Z0-9_-]{12,48}$/', $val)) {
        return 'https://www.youtube.com/feeds/videos.xml?playlist_id=' . $val;
    }
    if (preg_match('/[?&]list=((?:PL|UU|OLAK|FL)[a-zA-Z0-9_-]{12,48})/i', $val, $m)) {
        return 'https://www.youtube.com/feeds/videos.xml?playlist_id=' . $m[1];
    }
    if (preg_match('/^(UC[a-zA-Z0-9_-]{16,32})$/', $val, $m)) {
        return 'https://www.youtube.com/feeds/videos.xml?channel_id=' . $m[1];
    }
    if (preg_match('#youtube\.com/channel/(UC[a-zA-Z0-9_-]{16,32})#i', $val, $m)) {
        return 'https://www.youtube.com/feeds/videos.xml?channel_id=' . $m[1];
    }
    if (preg_match('#^https://(?:www\.)?youtube\.com/feeds/videos\.xml\?#i', $val)) {
        return esc_url_raw($val, array('https'));
    }
    return '';
}

function pa_portal_extract_youtube_video_id(string $raw): string {
    $s = trim($raw);
    if ($s === '') {
        return '';
    }
    if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $s)) {
        return $s;
    }
    if (preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/))([a-zA-Z0-9_-]{11})~i', $s, $m)) {
        return $m[1];
    }
    return '';
}

function pa_portal_resolve_youtube_oembed_title(string $vidId): string {
    if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $vidId)) {
        return '';
    }
    $tKey   = 'pa_yt_oe_' . $vidId;
    $cached = get_transient($tKey);
    if (is_string($cached)) {
        return $cached;
    }
    $oeUrl = 'https://www.youtube.com/oembed?url=' . rawurlencode('https://www.youtube.com/watch?v=' . $vidId) . '&format=json';
    $resp  = function_exists('wp_safe_remote_get')
        ? wp_safe_remote_get($oeUrl, array('timeout' => 3, 'redirection' => 2, 'sslverify' => true))
        : wp_remote_get($oeUrl, array('timeout' => 3, 'redirection' => 2, 'sslverify' => true));
    $title = '';
    if (!is_wp_error($resp) && (int) wp_remote_retrieve_response_code($resp) === 200) {
        $data = json_decode((string) wp_remote_retrieve_body($resp), true);
        if (is_array($data) && !empty($data['title']) && is_string($data['title'])) {
            $title = sanitize_text_field($data['title']);
        }
    }
    set_transient($tKey, $title, $title !== '' ? (30 * DAY_IN_SECONDS) : HOUR_IN_SECONDS);
    return $title;
}

function pa_portal_fetch_youtube_playlist(string $source = '', int $limit = 6, string $manualRaw = ''): array {
    $cfg          = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $limit        = max(1, min(10, $limit));
    $effSource    = trim($source) !== '' ? trim($source) : (trim((string) ($cfg['youtube_playlist_id'] ?? '')) ?: trim((string) ($cfg['social_feed_yt_channel'] ?? '')));
    $effManual    = trim($manualRaw) !== '' ? trim($manualRaw) : trim((string) ($cfg['youtube_manual_urls'] ?? ''));
    $socialYtUrl  = trim((string) ($cfg['social_youtube'] ?? ''));
    $channelUrl   = esc_url_raw($socialYtUrl, array('http', 'https'));

    if ($channelUrl === '' && $effSource !== '') {
        if (preg_match('/^(?:PL|UU|OLAK|FL)[a-zA-Z0-9_-]{12,48}$/', $effSource)) {
            $channelUrl = 'https://www.youtube.com/playlist?list=' . $effSource;
        } elseif (preg_match('/^(UC[a-zA-Z0-9_-]{16,32})$/', $effSource)) {
            $channelUrl = 'https://www.youtube.com/channel/' . $effSource;
        } elseif (preg_match('#^https?://(?:www\.)?youtube\.com/#i', $effSource)) {
            $channelUrl = esc_url_raw($effSource, array('https'));
        }
    }

    $items   = array();
    $seenIds = array();

    if ($effManual !== '') {
        foreach (preg_split('/[\r\n]+/', $effManual) ?: array() as $idx => $line) {
            $line = trim((string) $line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line, 2));
            $vidId = pa_portal_extract_youtube_video_id((string) ($parts[0] ?? ''));
            if ($vidId === '' || isset($seenIds[$vidId])) {
                continue;
            }
            $seenIds[$vidId] = true;
            $vidTitle        = sanitize_text_field((string) ($parts[1] ?? ''));
            if ($vidTitle === '' && function_exists('pa_portal_resolve_youtube_oembed_title')) {
                $vidTitle = pa_portal_resolve_youtube_oembed_title($vidId);
            }
            $items[]         = array(
                'video_id'   => $vidId,
                'title'      => $vidTitle !== '' ? $vidTitle : sprintf('Dokumentasi & Informasi Layanan #%d', count($items) + 1),
                'thumb_url'  => 'https://i.ytimg.com/vi/' . $vidId . '/hqdefault.jpg',
                'thumb_hd'   => 'https://i.ytimg.com/vi/' . $vidId . '/maxresdefault.jpg',
                'watch_url'  => 'https://www.youtube.com/watch?v=' . $vidId,
                'date_label' => 'Playlist Satker',
            );
            if (count($items) >= $limit) {
                break;
            }
        }
    }

    $feedUrl = pa_portal_normalize_youtube_feed_url($effSource);
    if ($feedUrl !== '' && count($items) < $limit) {
        $cacheKey = 'pa_sinova_ytpl_' . md5($feedUrl);
        $staleKey = 'pa_sinova_ytpl_stale_' . md5($feedUrl);
        $cached   = get_transient($cacheKey);
        if (!is_array($cached)) {
            $resp = pa_portal_ssrf_safe_get($feedUrl, array('youtube.com'), 5, array('Accept' => 'application/atom+xml, application/xml, text/xml;q=0.9'));
            if (!empty($resp['ok']) && !empty($resp['body'])) {
                $parsed = pa_portal_parse_social_feed_payload((string) $resp['body'], 'YouTube', 10);
                $fresh  = array();
                foreach ($parsed as $row) {
                    $vidId = pa_portal_extract_youtube_video_id((string) ($row['link_url'] ?? ''));
                    if ($vidId === '' && preg_match('#/vi/([a-zA-Z0-9_-]{11})/#', (string) ($row['image_url'] ?? ''), $tm)) {
                        $vidId = $tm[1];
                    }
                    if ($vidId === '') {
                        continue;
                    }
                    $fresh[] = array(
                        'video_id'   => $vidId,
                        'title'      => (string) ($row['caption'] ?? 'Video Satker'),
                        'thumb_url'  => 'https://i.ytimg.com/vi/' . $vidId . '/hqdefault.jpg',
                        'thumb_hd'   => 'https://i.ytimg.com/vi/' . $vidId . '/maxresdefault.jpg',
                        'watch_url'  => 'https://www.youtube.com/watch?v=' . $vidId,
                        'date_label' => (string) ($row['date_label'] ?? ''),
                    );
                }
                if (!empty($fresh)) {
                    $cached = $fresh;
                    set_transient($cacheKey, $cached, HOUR_IN_SECONDS);
                    update_option($staleKey, $cached, false);
                }
            }
            if (!is_array($cached)) {
                $stale = get_option($staleKey, array());
                $cached = is_array($stale) ? $stale : array();
                set_transient($cacheKey, $cached, 10 * MINUTE_IN_SECONDS);
            }
        }
        foreach ($cached as $cItem) {
            $vidId = (string) ($cItem['video_id'] ?? '');
            if ($vidId === '' || isset($seenIds[$vidId])) {
                continue;
            }
            $seenIds[$vidId] = true;
            if (empty($cItem['thumb_hd'])) {
                $cItem['thumb_hd'] = 'https://i.ytimg.com/vi/' . $vidId . '/maxresdefault.jpg';
            }
            $items[]         = $cItem;
            if (count($items) >= $limit) {
                break;
            }
        }
    }

    return array(
        'items'          => $items,
        'channel_url'    => $channelUrl,
        'feed_url'       => $feedUrl,
        'is_configured'  => !empty($items) || $feedUrl !== '' || $channelUrl !== '',
    );
}

function pa_portal_parse_social_manual_items(string $raw): array {
    $raw   = trim($raw);
    $items = array();
    if ($raw === '') {
        return array();
    }
    foreach (preg_split('/[\r\n]+/', $raw) ?: array() as $idx => $line) {
        $line = trim((string) $line);
        if ($line === '') {
            continue;
        }
        $parts = array_map('trim', explode('|', $line));
        if (count($parts) === 2 && preg_match('#^https?://#i', $parts[0])) {
            $platform = 'Instagram';
            $imgUrl   = $parts[0];
            $caption  = $parts[1];
            $linkUrl  = '';
        } elseif (count($parts) >= 3 && preg_match('#^https?://#i', $parts[1])) {
            $platform = sanitize_text_field($parts[0]) ?: 'Instagram';
            $imgUrl   = $parts[1];
            $caption  = $parts[2];
            $linkUrl  = $parts[3] ?? '';
        } else {
            continue;
        }
        $cleanImg = esc_url_raw($imgUrl, array('http', 'https'));
        if ($cleanImg === '') {
            continue;
        }
        $cleanLink = $linkUrl !== '' ? esc_url_raw($linkUrl, array('http', 'https')) : '';
        $items[]   = array(
            'platform'   => $platform,
            'image_url'  => $cleanImg,
            'caption'    => pa_portal_trim_text($caption, 115),
            'link_url'   => $cleanLink,
            'date_label' => 'Sorotan',
            'date_ts'    => time() - ($idx * 60),
        );
    }
    return $items;
}

function pa_portal_normalize_social_feed_url(string $raw): string {
    $u = trim($raw);
    if ($u === '') {
        return '';
    }
    if (!preg_match('#^[a-z][a-z0-9+.-]*://#i', $u) && preg_match('#^[a-z0-9.-]+\.[a-z]{2,}(?:/|\?|$)#i', $u)) {
        $u = 'https://' . $u;
    }
    return esc_url_raw($u, array('https'));
}

function pa_portal_parse_social_feed_payload(string $body, string $platform = 'Instagram', int $limit = 8): array {
    $raw = trim($body);
    if ($raw === '') {
        return array();
    }
    $items   = array();
    $firstCh = substr($raw, 0, 1);

    // 1. JSON Feeds (Behold.so Instagram JSON / RSS.app JSON Feed / JSON v1.1)
    if ($firstCh === '{' || $firstCh === '[') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $rows = array();
            if (array_keys($decoded) === range(0, count($decoded) - 1)) {
                $rows = $decoded;
            } else {
                foreach (array('posts', 'items', 'data', 'entries') as $lk) {
                    if (isset($decoded[$lk]) && is_array($decoded[$lk])) {
                        $rows = $decoded[$lk];
                        break;
                    }
                }
            }
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $img = trim((string) ($row['thumbnailUrl'] ?? ($row['mediaUrl'] ?? ($row['image'] ?? ($row['media_url'] ?? '')))));
                if ($img === '' && !empty($row['sizes']['medium']['mediaUrl'])) {
                    $img = (string) $row['sizes']['medium']['mediaUrl'];
                }
                if ($img === '' && !empty($row['attachments'][0]['url'])) {
                    $img = (string) $row['attachments'][0]['url'];
                }
                $img = esc_url_raw($img, array('https', 'http'));
                if ($img === '') {
                    continue;
                }
                $capRaw = (string) ($row['prunedCaption'] ?? ($row['caption'] ?? ($row['title'] ?? ($row['content_text'] ?? ($row['summary'] ?? '')))));
                $lnk    = esc_url_raw((string) ($row['permalink'] ?? ($row['url'] ?? ($row['link'] ?? ''))), array('https', 'http'));
                $dtRaw  = (string) ($row['timestamp'] ?? ($row['date_published'] ?? ($row['pubDate'] ?? '')));
                $ts     = $dtRaw !== '' ? (int) strtotime($dtRaw) : 0;
                $items[] = array(
                    'platform'   => $platform,
                    'image_url'  => $img,
                    'caption'    => pa_portal_trim_text(html_entity_decode($capRaw, ENT_QUOTES, 'UTF-8'), 115),
                    'link_url'   => $lnk,
                    'date_label' => $ts > 0 ? pa_portal_format_id_date($ts) : '',
                    'date_ts'    => $ts,
                );
                if (count($items) >= $limit) {
                    break;
                }
            }
            return $items;
        }
    }

    // 2. RSS 2.0 & Atom / YouTube XML (dengan pure-PHP fallback bila ext-dom/libxml nonaktif)
    $dom    = null;
    $loaded = false;
    if (class_exists('DOMDocument') && function_exists('libxml_use_internal_errors')) {
        $prevErr = libxml_use_internal_errors(true);
        $dom     = new DOMDocument();
        $loaded  = @$dom->loadXML($raw, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErr);
    }
    if (!$loaded || !$dom instanceof DOMDocument) {
        foreach (pa_portal_parse_xml_feed_items_raw($raw, $limit) as $fb) {
            $cleanImg  = esc_url_raw((string) ($fb['thumb'] ?? ''), array('https', 'http'));
            $cleanLink = esc_url_raw((string) ($fb['link'] ?? ''), array('https', 'http'));
            if ($cleanImg === '') {
                continue;
            }
            $titleText  = (string) ($fb['title'] ?? '');
            $descRaw    = (string) ($fb['desc_raw'] ?? '');
            $captionSrc = ($titleText !== '' && stripos($platform, 'YouTube') !== false)
                ? $titleText
                : ($descRaw !== '' ? $descRaw : $titleText);
            $ts         = (int) ($fb['date_ts'] ?? 0);
            $items[]    = array(
                'platform'   => $platform,
                'image_url'  => $cleanImg,
                'caption'    => pa_portal_trim_text(html_entity_decode($captionSrc, ENT_QUOTES, 'UTF-8'), 115),
                'link_url'   => $cleanLink,
                'date_label' => $ts > 0 ? pa_portal_format_id_date($ts) : '',
                'date_ts'    => $ts,
            );
            if (count($items) >= $limit) {
                break;
            }
        }
        return $items;
    }

    $xpath = new DOMXPath($dom);
    $nodes = $xpath->query('//*[local-name()="item" or local-name()="entry"]');
    if (!$nodes || $nodes->length === 0) {
        return array();
    }

    foreach ($nodes as $node) {
        $titleText = '';
        $tNodes    = $xpath->query('./*[local-name()="title"]', $node);
        if ($tNodes && $tNodes->length > 0) {
            $titleText = trim((string) $tNodes->item(0)->textContent);
        }

        $linkUrl = '';
        $lNodes  = $xpath->query('./*[local-name()="link"]', $node);
        if ($lNodes && $lNodes->length > 0) {
            foreach ($lNodes as $ln) {
                $href = trim((string) $ln->getAttribute('href'));
                if ($href !== '') {
                    $linkUrl = $href;
                    break;
                }
                $txtLnk = trim((string) $ln->textContent);
                if ($txtLnk !== '') {
                    $linkUrl = $txtLnk;
                    break;
                }
            }
        }

        $dtStr  = '';
        $dNodes = $xpath->query('./*[local-name()="pubDate" or local-name()="published" or local-name()="updated"]', $node);
        if ($dNodes && $dNodes->length > 0) {
            $dtStr = trim((string) $dNodes->item(0)->textContent);
        }
        $ts = $dtStr !== '' ? (int) strtotime($dtStr) : 0;

        $descRaw = '';
        $cNodes  = $xpath->query('./*[local-name()="description" or local-name()="summary" or local-name()="content" or local-name()="encoded"]', $node);
        if ($cNodes && $cNodes->length > 0) {
            $descRaw = (string) $cNodes->item(0)->textContent;
        }

        $imgUrl = '';
        $thumbNodes = $xpath->query('.//*[local-name()="thumbnail"][@url]', $node);
        if ($thumbNodes && $thumbNodes->length > 0) {
            foreach ($thumbNodes as $tn) {
                $candU = trim((string) $tn->getAttribute('url'));
                if ($candU !== '') {
                    $imgUrl = $candU;
                    break;
                }
            }
        }
        if ($imgUrl === '') {
            $contentMediaNodes = $xpath->query('.//*[local-name()="content"][@url]', $node);
            if ($contentMediaNodes && $contentMediaNodes->length > 0) {
                foreach ($contentMediaNodes as $tn) {
                    $candU = trim((string) $tn->getAttribute('url'));
                    $candM = strtolower(trim((string) $tn->getAttribute('medium')));
                    $candT = strtolower(trim((string) $tn->getAttribute('type')));
                    if ($candU === '' || preg_match('#youtube\.com/v/#i', $candU)) {
                        continue;
                    }
                    if ($candT !== '' && strpos($candT, 'image/') !== 0) {
                        continue;
                    }
                    if ($candM === '' || $candM === 'image' || strpos($candT, 'image/') === 0) {
                        $imgUrl = $candU;
                        break;
                    }
                }
            }
        }
        if ($imgUrl === '') {
            $encNodes = $xpath->query('./*[local-name()="enclosure"][@url]', $node);
            if ($encNodes && $encNodes->length > 0) {
                $encType = strtolower(trim((string) $encNodes->item(0)->getAttribute('type')));
                if ($encType === '' || strpos($encType, 'image/') === 0) {
                    $imgUrl = trim((string) $encNodes->item(0)->getAttribute('url'));
                }
            }
        }
        if ($imgUrl === '' || preg_match('#youtube\.com/v/#i', $imgUrl)) {
            $ytVidNodes = $xpath->query('.//*[local-name()="videoId"]', $node);
            if ($ytVidNodes && $ytVidNodes->length > 0) {
                $vidId = preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string) $ytVidNodes->item(0)->textContent));
                if ($vidId !== '') {
                    $imgUrl = 'https://i.ytimg.com/vi/' . $vidId . '/hqdefault.jpg';
                }
            }
        }
        if ($imgUrl === '' && stripos($platform, 'YouTube') !== false && $linkUrl !== '') {
            $ytIdFromLink = pa_portal_extract_youtube_video_id($linkUrl);
            if ($ytIdFromLink !== '') {
                $imgUrl = 'https://i.ytimg.com/vi/' . $ytIdFromLink . '/hqdefault.jpg';
            }
        }
        if ($imgUrl === '' && $descRaw !== '' && preg_match('/<img\b[^>]*\bsrc\s*=\s*["\']([^"\']+)["\']/i', $descRaw, $im)) {
            $imgUrl = html_entity_decode(trim((string) $im[1]), ENT_QUOTES, 'UTF-8');
        }

        $cleanImg  = esc_url_raw($imgUrl, array('https', 'http'));
        $cleanLink = esc_url_raw($linkUrl, array('https', 'http'));
        if ($cleanImg === '') {
            continue;
        }
        $captionSrc = ($titleText !== '' && stripos($platform, 'YouTube') !== false)
            ? $titleText
            : ($descRaw !== '' ? $descRaw : $titleText);

        $items[] = array(
            'platform'   => $platform,
            'image_url'  => $cleanImg,
            'caption'    => pa_portal_trim_text(html_entity_decode($captionSrc, ENT_QUOTES, 'UTF-8'), 115),
            'link_url'   => $cleanLink,
            'date_label' => $ts > 0 ? pa_portal_format_id_date($ts) : '',
            'date_ts'    => $ts,
        );
        if (count($items) >= $limit) {
            break;
        }
    }

    return $items;
}

function pa_portal_refresh_social_feeds(bool $force = false): array {
    $cfg     = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $sources = array();

    $igUrl = pa_portal_normalize_social_feed_url((string) ($cfg['social_feed_ig_rss'] ?? ''));
    if ($igUrl !== '') {
        $sources[] = array('platform' => 'Instagram', 'url' => $igUrl);
    }
    $ytUrl = pa_portal_normalize_youtube_feed_url((string) ($cfg['social_feed_yt_channel'] ?? ''));
    if ($ytUrl !== '') {
        $sources[] = array('platform' => 'YouTube', 'url' => $ytUrl);
    }
    $ttUrl = pa_portal_normalize_social_feed_url((string) ($cfg['social_feed_tt_rss'] ?? ''));
    if ($ttUrl !== '') {
        $sources[] = array('platform' => 'TikTok', 'url' => $ttUrl);
    }
    $fbUrl = pa_portal_normalize_social_feed_url((string) ($cfg['social_feed_fb_rss'] ?? ''));
    if ($fbUrl !== '') {
        $sources[] = array('platform' => 'Facebook', 'url' => $fbUrl);
    }
    $xUrl = pa_portal_normalize_social_feed_url((string) ($cfg['social_feed_x_rss'] ?? ''));
    if ($xUrl !== '') {
        $sources[] = array('platform' => 'X', 'url' => $xUrl);
    }

    $manualItems = pa_portal_parse_social_manual_items((string) ($cfg['social_feed_manual_items'] ?? ''));
    $remoteItems = array();
    $errors      = array();

    foreach ($sources as $src) {
        $res = pa_portal_ssrf_safe_get(
            $src['url'],
            array(),
            8,
            array('Accept' => 'application/rss+xml, application/atom+xml, application/xml, text/xml, application/json;q=0.9, */*;q=0.8')
        );
        if (empty($res['ok'])) {
            $errors[] = $src['platform'] . ': ' . (string) ($res['error'] ?? 'gagal');
            continue;
        }
        $parsed = pa_portal_parse_social_feed_payload((string) $res['body'], $src['platform'], 8);
        if (!empty($parsed)) {
            $remoteItems = array_merge($remoteItems, $parsed);
        } else {
            $errors[] = $src['platform'] . ': feed terbaca tetapi belum memuat postingan bergambar.';
        }
    }

    $prevCache = get_option('pa_sinova_social_feed_cache_v1', array());
    $prevItems = is_array($prevCache['items'] ?? null) ? $prevCache['items'] : array();
    if (empty($remoteItems) && !empty($prevItems) && !empty($sources)) {
        $remoteItems = $prevItems;
    }

    $combined = array_merge($remoteItems, $manualItems);
    usort($combined, static fn (array $a, array $b): int => ((int) ($b['date_ts'] ?? 0)) <=> ((int) ($a['date_ts'] ?? 0)));
    $combined = array_slice($combined, 0, 12);

    $cachePayload = array(
        'items'      => $combined,
        'updated_at' => time(),
        'errors'     => $errors,
    );
    update_option('pa_sinova_social_feed_cache_v1', $cachePayload, false);
    set_transient('pa_sinova_social_feed_fresh', 1, empty($remoteItems) && !empty($errors) ? 900 : 3600);
    if ($combined !== $prevItems && function_exists('pa_sinova_purge_html_cache_files')) {
        pa_sinova_purge_html_cache_files();
    }
    return $cachePayload;
}
add_action('pa_portal_cron_social_refresh', 'pa_portal_refresh_social_feeds');

function pa_portal_maybe_schedule_social_feed(): void {
    $cfg     = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $enabled = (($cfg['social_feed_enabled'] ?? '0') === '1');
    if (!$enabled && function_exists('pa_sinova_get_home_blocks')) {
        foreach (pa_sinova_get_home_blocks() as $hb) {
            if (!empty($hb['enabled']) && (string) ($hb['type'] ?? '') === 'social_feed') {
                $enabled = true;
                break;
            }
        }
    }
    $hasRemote = (
        pa_portal_normalize_social_feed_url((string) ($cfg['social_feed_ig_rss'] ?? '')) !== ''
        || pa_portal_normalize_youtube_feed_url((string) ($cfg['social_feed_yt_channel'] ?? '')) !== ''
        || pa_portal_normalize_social_feed_url((string) ($cfg['social_feed_tt_rss'] ?? '')) !== ''
        || pa_portal_normalize_social_feed_url((string) ($cfg['social_feed_fb_rss'] ?? '')) !== ''
        || pa_portal_normalize_social_feed_url((string) ($cfg['social_feed_x_rss'] ?? '')) !== ''
    );
    $nxt = wp_next_scheduled('pa_portal_cron_social_refresh');
    if (!$enabled || !$hasRemote) {
        if ($nxt) {
            wp_unschedule_event($nxt, 'pa_portal_cron_social_refresh');
        }
        return;
    }
    if (!$nxt) {
        wp_schedule_event(time() + 180, 'hourly', 'pa_portal_cron_social_refresh');
    }
}

add_shortcode('pa_social_feed', static function ($atts = array()) {
    $cfg     = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $cfgAtts = shortcode_atts(array(
        'count' => (int) ($cfg['social_feed_count'] ?? 4),
        'title' => (string) ($cfg['social_feed_title'] ?? 'Sorotan Media Sosial'),
        'force' => '0',
    ), is_array($atts) ? $atts : array(), 'pa_social_feed');

    if (($cfg['social_feed_enabled'] ?? '0') !== '1' && (string) $cfgAtts['force'] !== '1') {
        return '';
    }

    $count = max(2, min(8, (int) $cfgAtts['count']));
    $title = trim((string) $cfgAtts['title']) ?: 'Sorotan Media Sosial';
    $cache = get_option('pa_sinova_social_feed_cache_v1', array());
    $items = is_array($cache['items'] ?? null) ? $cache['items'] : array();
    if (empty($items) && !get_transient('pa_sinova_social_feed_fresh')) {
        $hasRemoteSrc = (
            pa_portal_normalize_social_feed_url((string) ($cfg['social_feed_ig_rss'] ?? '')) !== ''
            || pa_portal_normalize_youtube_feed_url((string) ($cfg['social_feed_yt_channel'] ?? '')) !== ''
            || pa_portal_normalize_social_feed_url((string) ($cfg['social_feed_tt_rss'] ?? '')) !== ''
            || pa_portal_normalize_social_feed_url((string) ($cfg['social_feed_fb_rss'] ?? '')) !== ''
            || pa_portal_normalize_social_feed_url((string) ($cfg['social_feed_x_rss'] ?? '')) !== ''
        );
        if ($hasRemoteSrc) {
            $fresh = pa_portal_refresh_social_feeds(false);
            $items = is_array($fresh['items'] ?? null) ? $fresh['items'] : array();
        }
    }
    if (empty($items)) {
        $items = pa_portal_parse_social_manual_items((string) ($cfg['social_feed_manual_items'] ?? ''));
    }
    $items = array_slice($items, 0, $count);
    if (empty($items)) {
        return '';
    }

    $profileLinks = array_filter(array(
        'Instagram' => esc_url_raw((string) ($cfg['social_instagram'] ?? ''), array('https', 'http')),
        'YouTube'   => esc_url_raw((string) ($cfg['social_youtube'] ?? ''), array('https', 'http')),
        'TikTok'    => esc_url_raw((string) ($cfg['social_tiktok'] ?? ''), array('https', 'http')),
    ));

    ob_start();
    ?>
    <section class="pa-grid-panel pa-social-feed-wrap" aria-label="<?php echo esc_attr($title); ?>">
        <div class="pa-gp-head">
            <div>
                <span class="pa-art-zone-tag">MEDIA SOSIAL RESMI</span>
                <h2 class="pa-gp-title"><?php echo esc_html($title); ?></h2>
            </div>
            <?php if (!empty($profileLinks)) : ?>
                <div class="pa-sf-links">
                    <?php foreach ($profileLinks as $plName => $plHref) : ?>
                        <a class="pa-gp-more" href="<?php echo esc_url($plHref); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($plName); ?> ↗</a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="pa-sf-grid" data-sf-count="<?php echo count($items); ?>">
            <?php foreach ($items as $it) :
                $img  = esc_url_raw((string) ($it['image_url'] ?? ''), array('https', 'http'));
                if ($img !== '' && preg_match('#youtube\.com/v/([a-zA-Z0-9_-]{11})#i', $img, $ytm)) {
                    $img = 'https://i.ytimg.com/vi/' . $ytm[1] . '/hqdefault.jpg';
                }
                if ($img === '') {
                    continue;
                }
                $cap  = trim((string) ($it['caption'] ?? ''));
                $href = esc_url_raw((string) ($it['link_url'] ?? ''), array('https', 'http'));
                $plat = trim((string) ($it['platform'] ?? 'Media Sosial'));
                $dt   = trim((string) ($it['date_label'] ?? ''));
            ?>
                <article class="pa-sf-card">
                    <?php if ($href !== '') : ?><a class="pa-sf-card-link" href="<?php echo esc_url($href); ?>" target="_blank" rel="noopener noreferrer"><?php endif; ?>
                        <div class="pa-sf-media">
                            <img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($cap !== '' ? $cap : $plat); ?>" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                            <span class="pa-sf-plat"><?php echo esc_html($plat); ?></span>
                        </div>
                        <?php if ($cap !== '' || $dt !== '') : ?>
                            <div class="pa-sf-body">
                                <?php if ($cap !== '') : ?><p class="pa-sf-cap"><?php echo esc_html($cap); ?></p><?php endif; ?>
                                <?php if ($dt !== '') : ?><span class="pa-sf-date"><?php echo esc_html($dt); ?></span><?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php if ($href !== '') : ?></a><?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
});

// Shortcode [pa_yurisdiksi_grid]: Peta Wilayah & Tabel Wilayah Yurisdiksi Dikelompokkan per Kecamatan (Merged Cell)
add_shortcode('pa_yurisdiksi_grid', static function () {
    $rows = pa_portal_get_records('yurisdiksi', 500);
    $cfg  = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();

    $mapRaw          = trim((string) ($cfg['yurisdiksi_map_url'] ?? ''));
    $usedFallbackMap = false;
    if ($mapRaw === '') {
        $mapRaw          = trim((string) ($cfg['maps_url'] ?? ''));
        $usedFallbackMap = ($mapRaw !== '');
    }
    $mapResolved = $usedFallbackMap ? '' : trim((string) ($cfg['yurisdiksi_map_resolved'] ?? ''));
    $mapImageUrl = esc_url_raw(trim((string) ($cfg['yurisdiksi_map_image_url'] ?? '')), array('http', 'https'));
    $satkerName  = trim((string) ($cfg['satker_name'] ?? 'Pengadilan Agama'));
    $mapTitle    = trim((string) ($cfg['yurisdiksi_map_title'] ?? '')) ?: ('Peta Wilayah Hukum ' . $satkerName);
    $mapHeight   = max(280, min(680, (int) ($cfg['yurisdiksi_map_height'] ?? 420)));

    $parsedMap = ($mapRaw !== '' && function_exists('pa_sinova_parse_map_embed'))
        ? pa_sinova_parse_map_embed($mapRaw, $mapResolved, $satkerName)
        : array('embed_url' => '', 'open_url' => '', 'provider' => '', 'is_fallback_embed' => false);

    $embedUrl   = esc_url_raw((string) ($parsedMap['embed_url'] ?? ''), array('https'));
    $openUrl    = esc_url_raw((string) ($parsedMap['open_url'] ?? ''), array('http', 'https'));
    $mapProv    = trim((string) ($parsedMap['provider'] ?? ''));
    $hasEmbed   = ($embedUrl !== '');
    $hasImage   = ($mapImageUrl !== '');
    $hasOpen    = ($openUrl !== '');
    $showMapBox = ($hasEmbed || $hasImage || $hasOpen);
    if (!$hasEmbed && $hasImage && $mapProv === '') {
        $mapProv = 'Peta Administrasi';
    }

    $normKec = static function (string $name): string {
        $s = strtolower(trim((string) preg_replace('/\s+/', ' ', $name)));
        $s = (string) preg_replace('/^(?:kecamatan|kec\.?)\s+/i', '', $s);
        return trim($s);
    };

    $groups    = array();
    $radiiMap  = array();
    $totalDesa = 0;

    foreach ($rows as $r) {
        $m = json_decode((string) ($r['meta_json'] ?? ''), true);
        if (!is_array($m)) {
            $m = array();
        }
        $rawTitle = trim((string) preg_replace('/\s+/', ' ', (string) ($r['title'] ?? '')));
        $key      = $normKec($rawTitle);
        if ($key === '') {
            $key      = '__lainnya';
            $rawTitle = $rawTitle !== '' ? $rawTitle : 'Wilayah Lainnya';
        }
        if (!isset($groups[$key])) {
            $groups[$key] = array(
                'label'      => $rawTitle,
                'subtitles'  => array(),
                'items'      => array(),
                'desa_count' => 0,
            );
        } elseif (stripos($groups[$key]['label'], 'kecamatan ') !== 0 && stripos($rawTitle, 'kecamatan ') === 0) {
            $groups[$key]['label'] = $rawTitle;
        }
        $sub = trim((string) ($r['subtitle'] ?? ''));
        if ($sub !== '' && !in_array($sub, $groups[$key]['subtitles'], true)) {
            $groups[$key]['subtitles'][] = $sub;
        }

        $radRaw   = trim((string) ($r['category'] ?? ''));
        $radLabel = $radRaw !== '' ? $radRaw : 'Radius';
        $radKey   = strtolower($radLabel);
        if (!isset($radiiMap[$radKey])) {
            $radiiMap[$radKey] = $radLabel;
        }

        $desaRaw   = trim((string) ($m['desa'] ?? ''));
        $desaChips = array();
        if ($desaRaw !== '' && preg_match('/[,;\r\n]/', $desaRaw)) {
            $parts = preg_split('/\s*[,;\r\n]+\s*/', $desaRaw);
            if (is_array($parts)) {
                $parts = array_values(array_filter(array_map('trim', $parts), static function (string $v): bool {
                    return $v !== '' && $v !== '-';
                }));
                if (count($parts) >= 2) {
                    $desaChips = $parts;
                }
            }
        }
        $itemDesaCount = count($desaChips) >= 2 ? count($desaChips) : (($desaRaw !== '' && $desaRaw !== '-') ? 1 : 0);
        $groups[$key]['desa_count'] += $itemDesaCount;

        $groups[$key]['items'][] = array(
            'desa_raw'   => $desaRaw,
            'desa_chips' => $desaChips,
            'radius'     => $radLabel,
            'radius_key' => $radKey,
            'jarak'      => trim((string) ($m['jarak'] ?? '')),
            'biaya'      => trim((string) ($m['biaya'] ?? '')),
            'subtitle'   => $sub,
        );
    }

    foreach ($groups as &$grpRef) {
        if ($grpRef['desa_count'] <= 0) {
            $grpRef['desa_count'] = count($grpRef['items']);
        }
        $totalDesa += (int) $grpRef['desa_count'];
    }
    unset($grpRef);

    $radiiList = array_values($radiiMap);
    usort($radiiList, 'strnatcasecmp');
    $totalKec  = count($groups);
    $mapUid    = 'pa-yur-map-' . wp_rand(100, 9999);

    ob_start();
    ?>
    <div class="pa-ops-wrap pa-yur-wrap" data-yur-widget="1">
        <?php if ($showMapBox) : ?>
            <section class="pa-yur-map-card" id="<?php echo esc_attr($mapUid); ?>" aria-label="<?php echo esc_attr($mapTitle); ?>">
                <div class="pa-yur-map-head">
                    <div class="pa-yur-map-title-wrap">
                        <span class="pa-yur-map-ico" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        </span>
                        <div>
                            <h3 class="pa-yur-map-title"><?php echo esc_html($mapTitle); ?></h3>
                            <?php if ($mapProv !== '' || !empty($parsedMap['is_fallback_embed'])) : ?>
                                <p class="pa-yur-map-sub">
                                    <?php if ($mapProv !== '') : ?>
                                        <span class="pa-yur-map-prov"><?php echo esc_html($mapProv); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($parsedMap['is_fallback_embed'])) : ?>
                                        <span>Pratinjau area satker · gunakan tombol kanan untuk membuka lokasi persis</span>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="pa-yur-map-actions">
                        <?php if ($hasEmbed && $hasImage) : ?>
                            <div class="pa-yur-map-tabs" role="group" aria-label="Mode tampilan peta">
                                <button type="button" class="pa-yur-map-tab-btn is-active" data-yur-map-tab="iframe" aria-pressed="true">Peta Interaktif</button>
                                <button type="button" class="pa-yur-map-tab-btn" data-yur-map-tab="image" aria-pressed="false">Peta Statis</button>
                            </div>
                        <?php endif; ?>
                        <?php if ($hasOpen) : ?>
                            <a href="<?php echo esc_url($openUrl); ?>" target="_blank" rel="noopener noreferrer" class="pa-yur-map-ext-btn">Buka di Google Maps ↗</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($hasEmbed) : ?>
                    <div class="pa-yur-map-frame-wrap" data-yur-map-pane="iframe">
                        <iframe
                            src="<?php echo esc_url($embedUrl); ?>"
                            class="pa-yur-map-iframe"
                            title="<?php echo esc_attr($mapTitle); ?>"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen
                            style="height:<?php echo (int) $mapHeight; ?>px;"></iframe>
                    </div>
                <?php endif; ?>
                <?php if ($hasImage) : ?>
                    <div class="pa-yur-map-frame-wrap" data-yur-map-pane="image" <?php echo $hasEmbed ? 'hidden' : ''; ?>>
                        <figure class="pa-yur-map-fig">
                            <a href="<?php echo esc_url($mapImageUrl); ?>" target="_blank" rel="noopener noreferrer">
                                <img src="<?php echo esc_url($mapImageUrl); ?>" alt="<?php echo esc_attr($mapTitle); ?>" loading="lazy" decoding="async">
                            </a>
                            <figcaption>Klik peta untuk memperbesar gambar di tab baru</figcaption>
                        </figure>
                    </div>
                <?php endif; ?>
                <?php if (!$hasEmbed && !$hasImage && $hasOpen) : ?>
                    <div class="pa-yur-map-link-fallback">
                        <p>Peta wilayah yurisdiksi siap dibuka langsung pada layanan peta interaktif Google Maps.</p>
                        <a href="<?php echo esc_url($openUrl); ?>" target="_blank" rel="noopener noreferrer" class="pa-ops-link-btn">Lihat Peta Wilayah Hukum ↗</a>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <div class="pa-ops-toolbar pa-yur-toolbar">
            <input type="search" class="pa-ops-search pa-yur-search" data-yur-search="pa-table-yurisdiksi" aria-label="Cari kecamatan, desa/kelurahan, atau radius" placeholder="Cari kecamatan, kelurahan/desa, atau radius...">
            <div class="pa-ops-meta">
                <span class="pa-ops-badge pa-yur-summary" data-yur-summary="pa-table-yurisdiksi" data-total-kec="<?php echo (int) $totalKec; ?>" data-total-desa="<?php echo (int) $totalDesa; ?>"><?php echo (int) $totalKec; ?> Kecamatan · <?php echo (int) $totalDesa; ?> Kel./Desa</span>
            </div>
        </div>

        <?php if (count($radiiList) >= 2) : ?>
            <div class="pa-yur-rad-filters" role="group" aria-label="Filter menurut Radius wilayah">
                <button type="button" class="pa-yur-rad-btn is-active" data-rad-filter="" aria-pressed="true">Semua Radius</button>
                <?php foreach ($radiiList as $radLbl) : ?>
                    <button type="button" class="pa-yur-rad-btn" data-rad-filter="<?php echo esc_attr(strtolower($radLbl)); ?>" aria-pressed="false"><?php echo esc_html($radLbl); ?></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="pa-table-scroll pa-yur-table-scroll">
            <table class="pa-ops-table pa-yur-table" id="pa-table-yurisdiksi">
                <caption class="screen-reader-text">Wilayah Yurisdiksi Pengadilan Agama (dikelompokkan per Kecamatan)</caption>
                <thead>
                    <tr>
                        <th scope="col" style="width:48px;text-align:center;">No</th>
                        <th scope="col">Kecamatan</th>
                        <th scope="col">Desa / Kelurahan</th>
                        <th scope="col">Radius</th>
                        <th scope="col">Jarak / Ket. Biaya</th>
                    </tr>
                </thead>
                <?php if (empty($groups)) : ?>
                    <tbody>
                        <tr><td colspan="5">Informasi rincian wilayah yurisdiksi dan radius biaya perkara sedang dalam proses pembaruan. Silakan hubungi meja PTSP untuk informasi lebih lanjut.<?php
                            if (function_exists('pa_sinova_frontend_admin_tip')) {
                                echo ' ' . pa_sinova_frontend_admin_tip('Lengkapi daftar Kecamatan, Desa, dan Radius Biaya Panggilan melalui SINOVA Hub → Data Operasional → Wilayah Yurisdiksi.', 'data');
                            }
                        ?></td></tr>
                    </tbody>
                <?php else :
                    $gIdx = 0;
                    foreach ($groups as $grp) :
                        $gIdx++;
                        $rowSpan   = count($grp['items']);
                        $kecSearch = strtolower(trim($grp['label'] . ' ' . implode(' ', $grp['subtitles'])));
                ?>
                    <tbody class="pa-yur-group" data-kec-search="<?php echo esc_attr($kecSearch); ?>">
                        <?php foreach ($grp['items'] as $iIdx => $item) :
                            $radLower = strtolower((string) $item['radius']);
                            $radClass = 'is-rad-khusus';
                            if (preg_match('/\b(iii|3)\b/', $radLower)) {
                                $radClass = 'is-rad-3';
                            } elseif (preg_match('/\b(ii|2)\b/', $radLower)) {
                                $radClass = 'is-rad-2';
                            } elseif (preg_match('/\b(i|1)\b/', $radLower)) {
                                $radClass = 'is-rad-1';
                            }
                            $infoParts = array();
                            if ($item['jarak'] !== '') {
                                $infoParts[] = $item['jarak'];
                            }
                            if ($item['biaya'] !== '') {
                                $infoParts[] = $item['biaya'];
                            }
                            $desaBadgeCnt = count($item['desa_chips']) >= 2 ? count($item['desa_chips']) : (($item['desa_raw'] !== '' && $item['desa_raw'] !== '-') ? 1 : 0);
                        ?>
                            <tr class="pa-yur-row" data-rad="<?php echo esc_attr($item['radius_key']); ?>" data-desa-count="<?php echo (int) $desaBadgeCnt; ?>">
                                <?php if ($iIdx === 0) : ?>
                                    <td class="pa-yur-no-cell" rowspan="<?php echo (int) $rowSpan; ?>"><?php echo (int) $gIdx; ?></td>
                                    <td class="pa-yur-kec-cell" rowspan="<?php echo (int) $rowSpan; ?>">
                                        <div class="pa-yur-kec-main">
                                            <div class="pa-yur-kec-name"><?php echo esc_html($grp['label']); ?></div>
                                            <?php if (!empty($grp['subtitles'])) : ?>
                                                <div class="pa-yur-kec-sub"><?php echo esc_html(implode(' · ', $grp['subtitles'])); ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <span class="pa-yur-kec-meta"><?php echo (int) $grp['desa_count']; ?> Kel./Desa</span>
                                    </td>
                                <?php endif; ?>
                                <td class="pa-yur-desa-cell" data-label="Desa / Kelurahan">
                                    <?php if (count($item['desa_chips']) >= 2) : ?>
                                        <div class="pa-yur-chips">
                                            <?php foreach ($item['desa_chips'] as $chip) : ?>
                                                <span class="pa-yur-chip"><?php echo esc_html($chip); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else : ?>
                                        <span class="pa-yur-desa-name"><?php echo esc_html($item['desa_raw'] !== '' ? $item['desa_raw'] : '-'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="pa-yur-rad-cell" data-label="Radius">
                                    <span class="pa-yur-rad-badge <?php echo esc_attr($radClass); ?>"><?php echo esc_html($item['radius']); ?></span>
                                </td>
                                <td class="pa-yur-info-cell" data-label="Jarak / Biaya">
                                    <?php if (!empty($infoParts)) : ?>
                                        <?php if ($item['jarak'] !== '') : ?>
                                            <span class="pa-yur-jarak"><?php echo esc_html($item['jarak']); ?></span>
                                        <?php endif; ?>
                                        <?php if ($item['biaya'] !== '') : ?>
                                            <span class="pa-yur-biaya"><?php echo esc_html(($item['jarak'] !== '' ? ' · ' : '') . $item['biaya']); ?></span>
                                        <?php endif; ?>
                                    <?php else : ?>
                                        <span class="pa-yur-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php endforeach; endif; ?>
                <tbody class="pa-yur-empty-state" hidden>
                    <tr><td colspan="5">Tidak ada wilayah yang cocok dengan pencarian atau filter radius tersebut.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
});

// Helper ekstrak YouTube ID aman untuk Galeri Video (youtube-nocookie.com)
function pa_portal_extract_youtube_id(string $url): string {
    if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
        return $m[1];
    }
    return '';
}

// Shortcode [pa_video_gallery limit="4"]: Galeri Video Satker
add_shortcode('pa_video_gallery', static function ($atts = array()) {
    $a    = shortcode_atts(array('limit' => 4, 'title' => 'Galeri Video'), $atts, 'pa_video_gallery');
    $rows = pa_portal_get_records('video', max(1, min(12, (int) $a['limit'])));
    ob_start();
    ?>
    <section class="pa-grid-panel pa-video-panel" aria-label="<?php echo esc_attr((string) $a['title']); ?>">
        <div class="pa-gp-head">
            <h2 class="pa-gp-title"><?php echo esc_html((string) $a['title']); ?></h2>
        </div>
        <?php if (empty($rows)) : ?>
            <p class="pa-sched-empty">Belum ada video terpublikasi.</p>
        <?php else : ?>
            <div class="pa-media-grid">
                <?php foreach ($rows as $r) :
                    $m    = json_decode((string) ($r['meta_json'] ?? ''), true);
                    $vUrl = is_array($m) ? esc_url_raw((string) ($m['video_url'] ?? ''), array('https')) : '';
                    $ytId = pa_portal_extract_youtube_id($vUrl);
                ?>
                    <article class="pa-video-card">
                        <?php if ($ytId !== '') : ?>
                            <div class="pa-video-embed">
                                <iframe src="<?php echo esc_url('https://www.youtube-nocookie.com/embed/' . $ytId); ?>" title="<?php echo esc_attr((string) $r['title']); ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="fullscreen" allowfullscreen></iframe>
                            </div>
                        <?php elseif ($vUrl !== '') : ?>
                            <a class="pa-video-link-box" href="<?php echo esc_url($vUrl); ?>" target="_blank" rel="noopener noreferrer">▶ Putar Video ↗</a>
                        <?php endif; ?>
                        <div class="pa-video-body">
                            <strong><?php echo esc_html((string) $r['title']); ?></strong>
                            <?php if (!empty($r['subtitle'])) : ?><p><?php echo esc_html((string) $r['subtitle']); ?></p><?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php
    return (string) ob_get_clean();
});

// Shortcode [pa_ucapan_board limit="4"]: Papan Ucapan & Belasungkawa Satker
add_shortcode('pa_ucapan_board', static function ($atts = array()) {
    $a    = shortcode_atts(array('limit' => 4, 'title' => 'Ucapan & Belasungkawa'), $atts, 'pa_ucapan_board');
    $rows = pa_portal_get_records('ucapan', max(1, min(12, (int) $a['limit'])));
    ob_start();
    ?>
    <section class="pa-grid-panel pa-ucapan-panel" aria-label="<?php echo esc_attr((string) $a['title']); ?>">
        <div class="pa-gp-head">
            <h2 class="pa-gp-title"><?php echo esc_html((string) $a['title']); ?></h2>
        </div>
        <?php if (empty($rows)) : ?>
            <p class="pa-sched-empty">Belum ada papan ucapan atau belasungkawa.</p>
        <?php else : ?>
            <div class="pa-ucapan-grid">
                <?php foreach ($rows as $r) :
                    $m       = json_decode((string) ($r['meta_json'] ?? ''), true);
                    $badge   = is_array($m) ? (string) ($m['badge'] ?? ($r['category'] ?: 'Ucapan Selamat')) : (string) ($r['category'] ?: 'Ucapan Selamat');
                    $sender  = is_array($m) ? (string) ($m['sender'] ?? 'Keluarga Besar Pengadilan Agama') : '';
                    $photo   = is_array($m) ? esc_url_raw((string) ($m['photo_url'] ?? ''), array('http', 'https')) : '';
                    $isDuka  = (stripos($badge . ' ' . (string) $r['category'], 'duka') !== false || stripos($badge . ' ' . (string) $r['category'], 'belasungkawa') !== false);
                ?>
                    <article class="pa-ucapan-card<?php echo $isDuka ? ' is-duka' : ''; ?>">
                        <span class="pa-ucapan-badge"><?php echo esc_html($badge); ?></span>
                        <?php if ($photo !== '') : ?>
                            <img class="pa-ucapan-img" src="<?php echo esc_url($photo); ?>" alt="<?php echo esc_attr((string) $r['title']); ?>" loading="lazy" decoding="async">
                        <?php endif; ?>
                        <strong><?php echo esc_html((string) $r['title']); ?></strong>
                        <?php if (!empty($r['subtitle'])) : ?><p><?php echo esc_html((string) $r['subtitle']); ?></p><?php endif; ?>
                        <?php if ($sender !== '') : ?><small><?php echo esc_html($sender); ?></small><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php
    return (string) ob_get_clean();
});

// ============================================================================
// 3. COMMAND PALETTE INSTANT SEARCH API (CTRL+K)
// ============================================================================

add_action('rest_api_init', static function () {
    register_rest_route('pa-portal/v1', '/quick-search', array(
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'callback'            => static function (WP_REST_Request $req) {
            if (function_exists('pa_starter_rate_limit') && !pa_starter_rate_limit('qsearch', 45, 60)) {
                return new WP_Error('rate_limited', 'Terlalu banyak permintaan pencarian.', array('status' => 429));
            }
            $q     = trim(sanitize_text_field((string) $req->get_param('q')));
            $q     = function_exists('mb_substr') ? mb_substr($q, 0, 60, 'UTF-8') : substr($q, 0, 60);
            $ql    = strtolower($q);
            $items = array();

            $ghaibQuickOn = !function_exists('pa_sinova_is_ghaib_enabled') || pa_sinova_is_ghaib_enabled();
            $quickServices = array(
                array('Jadwal Sidang & SIPP', 'agenda-jadwal-persidangan', 'Layanan', 'Agenda persidangan harian & integrasi SIPP'),
                array('Kalender Kegiatan Satker', 'kalender-kegiatan', 'Agenda', 'Jadwal rapat, pembinaan, zoom & kegiatan resmi satker'),
                array('Pendaftaran e-Court', 'e-court', 'Layanan', 'Pendaftaran perkara, pembayaran, & sidang elektronik'),
                array('Direktori Putusan', 'direktori-putusan', 'Layanan', 'Publikasi putusan Mahkamah Agung RI'),
                array('Statistik & Daftar Perkara', 'statistik-perkara', 'Data Perkara', 'Rekapitulasi keadaan perkara bulanan & daftar perkara SIPP/LIPA 1'),
                array('Panjar & Radius Biaya', 'biaya-proses-berperkara', 'Layanan', 'SK Ketua tentang taksiran panjar & radius panggilan'),
                array('Layanan Kelompok Rentan & Disabilitas', 'disabilitas', 'Inklusif', 'Fasilitas layanan prioritas & aksesibilitas disabilitas'),
                array('Informasi Serta-Merta', 'informasi-serta-merta', 'KMA 2-144', 'Pemberitahuan segera kondisi layanan & utilitas'),
                array('Layanan Pengaduan & SIWAS', 'layanan-pengaduan', 'Pengaduan', 'Saluran pengaduan masyarakat & Whistleblowing'),
                array('Pengumuman MA RI & Badilag', 'pengumuman-resmi', 'Resmi', 'Sindikasi informasi Mahkamah Agung & Ditjen Badilag'),
                array('Survei Pelayanan (SKM/SPAK/SPKP)', 'survei-pelayanan', 'Survei', 'Hasil indeks pelayanan publik per triwulan'),
            );
            if ($ghaibQuickOn) {
                $ghaibQuickLbl = function_exists('pa_sinova_ghaib_label') ? pa_sinova_ghaib_label() : 'Panggilan Ghaib';
                array_splice($quickServices, 4, 0, array(array($ghaibQuickLbl, 'panggilan-ghaib', 'Pengumuman', 'Relaas panggilan & pemberitahuan putusan ghaib')));
            }

            foreach ($quickServices as $qs) {
                if ($ql === '' || stripos($qs[0] . ' ' . $qs[3], $ql) !== false) {
                    $url     = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url($qs[1]) : home_url('/' . $qs[1] . '/');
                    $items[] = array('type' => 'layanan', 'badge' => $qs[2], 'title' => $qs[0], 'url' => $url, 'desc' => $qs[3]);
                }
            }

            if ($ql !== '' && function_exists('pa_sinova_module_catalog')) {
                foreach (pa_sinova_module_catalog() as $slug => $cfgMod) {
                    if (stripos($cfgMod['title'] . ' ' . $slug . ' ' . $cfgMod['category'], $ql) !== false) {
                        $url     = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url($slug) : home_url('/' . $slug . '/');
                        $items[] = array('type' => 'modul', 'badge' => 'Arsip', 'title' => $cfgMod['title'], 'url' => $url, 'desc' => $cfgMod['category']);
                    }
                    if (count($items) >= 10) {
                        break;
                    }
                }
            }

            if ($ql !== '') {
                global $wpdb;
                $like    = '%' . $wpdb->esc_like($q) . '%';
                $wpPosts = $wpdb->get_results($wpdb->prepare(
                    "SELECT ID, post_title, post_type FROM `{$wpdb->posts}` WHERE post_status = 'publish' AND post_type IN ('page', 'post') AND (post_title LIKE %s OR post_content LIKE %s) ORDER BY post_date DESC LIMIT 8",
                    $like, $like
                ), ARRAY_A);
                foreach ((array) $wpPosts as $wp) {
                    $url     = (string) get_permalink((int) $wp['ID']);
                    $badge   = ($wp['post_type'] === 'post') ? 'Berita' : 'Halaman';
                    $items[] = array('type' => 'wp', 'badge' => $badge, 'title' => (string) $wp['post_title'], 'url' => $url, 'desc' => $url);
                }

                if (function_exists('pa_sinova_table_name')) {
                    $docTable = pa_sinova_table_name();
                    $docs     = $wpdb->get_results($wpdb->prepare(
                        "SELECT title, page_slug, year, doc_url FROM `{$docTable}` WHERE status = 'published' AND (title LIKE %s OR page_slug LIKE %s OR sub_group LIKE %s) ORDER BY year DESC, id DESC LIMIT 6",
                        $like, $like, $like
                    ), ARRAY_A);
                    foreach ((array) $docs as $d) {
                        $rawDocUrl = trim((string) ($d['doc_url'] ?? ''));
                        $docCand   = ($rawDocUrl !== '' && strpos($rawDocUrl, '/') === 0 && strpos($rawDocUrl, '//') !== 0)
                            ? home_url($rawDocUrl)
                            : $rawDocUrl;
                        $safeDocUrl = esc_url_raw($docCand, array('http', 'https'));
                        if ($safeDocUrl === '') {
                            $safeDocUrl = function_exists('pa_sinova_resolve_page_url')
                                ? pa_sinova_resolve_page_url((string) $d['page_slug'])
                                : home_url('/' . ltrim((string) $d['page_slug'], '/') . '/');
                        }
                        $items[] = array(
                            'type'  => 'doc',
                            'badge' => 'Dokumen ' . (string) $d['year'],
                            'title' => (string) $d['title'],
                            'url'   => $safeDocUrl,
                            'desc'  => 'Modul: ' . (string) $d['page_slug'],
                        );
                    }
                }

                if (strlen($q) >= 2 && function_exists('pa_portal_resolve_statistik_case_list')) {
                    $caseBundle = pa_portal_resolve_statistik_case_list();
                    $statUrl    = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('statistik-perkara') : home_url('/statistik-perkara/');
                    $caseAdded  = 0;
                    foreach ((array) ($caseBundle['items'] ?? array()) as $c) {
                        if ($caseAdded >= 4) {
                            break;
                        }
                        $cNo   = trim((string) ($c['no'] ?? ''));
                        $cKlas = trim((string) ($c['klas'] ?? ''));
                        $cInfo = trim((string) ($c['info'] ?? ''));
                        $cSt   = trim((string) ($c['st'] ?? ''));
                        if ($cNo === '') {
                            continue;
                        }
                        if (strpos(strtolower($cNo . ' ' . $cKlas . ' ' . $cInfo . ' ' . $cSt), $ql) === false) {
                            continue;
                        }
                        $items[] = array(
                            'type'  => 'perkara',
                            'badge' => 'Perkara',
                            'title' => $cNo,
                            'url'   => add_query_arg('perkara_q', $cNo, $statUrl) . '#daftar-perkara',
                            'desc'  => trim($cKlas . ($cSt !== '' ? (' · ' . $cSt) : '')),
                        );
                        $caseAdded++;
                    }
                }
            }

            $dedup = array();
            $out   = array();
            foreach ($items as $it) {
                $k = strtolower((string) $it['url'] . '|' . (string) $it['title']);
                if (isset($dedup[$k])) {
                    continue;
                }
                $dedup[$k] = true;
                $out[]     = $it;
                if (count($out) >= 14) {
                    break;
                }
            }

            return new WP_REST_Response(array('items' => $out), 200);
        },
    ));
});

// ============================================================================
// 4. ENTERPRISE SEO: META DESCRIPTION, MANIFEST, FAVICON, OPEN GRAPH + JSON-LD
// ============================================================================

function pa_sinova_guess_icon_mime(string $url): string {
    $path = strtolower((string) parse_url($url, PHP_URL_PATH));
    if (preg_match('/\.svg$/', $path)) {
        return 'image/svg+xml';
    }
    if (preg_match('/\.ico$/', $path)) {
        return 'image/x-icon';
    }
    if (preg_match('/\.webp$/', $path)) {
        return 'image/webp';
    }
    if (preg_match('/\.jpe?g$/', $path)) {
        return 'image/jpeg';
    }
    if (preg_match('/\.gif$/', $path)) {
        return 'image/gif';
    }
    return 'image/png';
}

function pa_sinova_resolve_favicon_meta(): array {
    $cfg     = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $favUrl  = trim((string) ($cfg['favicon_url'] ?? ''));
    $logoUrl = trim((string) ($cfg['logo_url'] ?? ''));
    if ($favUrl !== '') {
        return array('url' => $favUrl, 'mime' => pa_sinova_guess_icon_mime($favUrl), 'is_custom' => true);
    }
    if (function_exists('has_site_icon') && has_site_icon()) {
        return array('url' => '', 'mime' => '', 'is_custom' => false);
    }
    if ($logoUrl !== '') {
        return array('url' => $logoUrl, 'mime' => pa_sinova_guess_icon_mime($logoUrl), 'is_custom' => false);
    }
    return array('url' => home_url('/favicon.svg'), 'mime' => 'image/svg+xml', 'is_custom' => false);
}

function pa_sinova_emit_favicon_tags(array $fav): void {
    if (empty($fav['url'])) {
        return;
    }
    $url  = esc_url((string) $fav['url']);
    $mime = esc_attr((string) ($fav['mime'] ?: 'image/png'));
    echo '<link rel="icon" href="' . $url . '" type="' . $mime . '">' . "\n";
    echo '<link rel="shortcut icon" href="' . $url . '" type="' . $mime . '">' . "\n";
    echo '<link rel="apple-touch-icon" href="' . $url . '">' . "\n";
}

add_action('wp_head', static function () {
    $fav = pa_sinova_resolve_favicon_meta();
    if (!empty($fav['is_custom'])) {
        remove_action('wp_head', 'wp_site_icon', 99);
    }
}, 1);

add_action('admin_head', static function () {
    $fav = pa_sinova_resolve_favicon_meta();
    if (!empty($fav['is_custom'])) {
        remove_action('admin_head', 'wp_site_icon', 99);
    }
    if (!empty($fav['url'])) {
        pa_sinova_emit_favicon_tags($fav);
    }
}, 20);

add_action('wp_head', static function () {
    if (is_admin() || (defined('PA_SERVING_CUSTOM_LOGIN') && PA_SERVING_CUSTOM_LOGIN)) {
        return;
    }
    $cfg     = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $satker  = $cfg['satker_name'] ?? (get_bloginfo('name') ?: 'Pengadilan Agama');
    $homeUrl = trailingslashit(home_url('/'));
    $pageUrl = is_singular() ? (string) get_permalink() : $homeUrl;
    $title   = is_front_page() ? $satker : wp_get_document_title();

    $rawDesc = '';
    if (is_singular() && !is_front_page()) {
        $postObj = get_queried_object();
        if ($postObj instanceof WP_Post) {
            if (has_excerpt($postObj)) {
                $rawDesc = (string) $postObj->post_excerpt;
            } elseif (
                preg_match('/\[pa_sinova_docs\b[^\]]*slug=["\']([a-z0-9_-]+)["\']/i', (string) $postObj->post_content, $dm)
                && function_exists('pa_sinova_module_config')
            ) {
                $modCfg  = pa_sinova_module_config(sanitize_key($dm[1]));
                $rawDesc = trim((string) ($modCfg['title'] ?? '') . ' — ' . (string) ($modCfg['subtitle'] ?? ''));
            } else {
                $rawDesc = trim(wp_strip_all_tags(strip_shortcodes((string) $postObj->post_content)));
            }
            if ($rawDesc === '') {
                $rawDesc = get_the_title($postObj) . ' — Portal resmi informasi layanan dan transparansi ' . $satker . '.';
            }
        }
    }
    if ($rawDesc === '') {
        $rawDesc = trim((string) ($cfg['leader_welcome'] ?? 'Portal resmi keterbukaan informasi dan layanan peradilan agama.'));
    }
    $desc = pa_portal_trim_text($rawDesc, 155);

    echo '<meta name="theme-color" content="#043927" media="(prefers-color-scheme: light)">' . "\n";
    echo '<meta name="theme-color" content="#0b141a" media="(prefers-color-scheme: dark)">' . "\n";
    $permStruct = (string) get_option('permalink_structure', '');
    $manifestHref = ($permStruct === '' || strpos($permStruct, 'index.php') !== false)
        ? add_query_arg('pa_manifest', '1', home_url('/'))
        : home_url('/manifest.webmanifest');
    echo '<link rel="manifest" href="' . esc_url($manifestHref) . '">' . "\n";
    pa_sinova_emit_favicon_tags(pa_sinova_resolve_favicon_meta());

    $seoPluginActive = defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION');
    if (!$seoPluginActive) {
        $ogImg = '';
        if (is_singular() && has_post_thumbnail()) {
            $thumb = (string) get_the_post_thumbnail_url(null, 'large');
            if ($thumb !== '' && !preg_match('/\.gif(?:$|\?)/i', $thumb)) {
                $ogImg = $thumb;
            }
        }
        if ($ogImg === '' && !empty($cfg['logo_url']) && !preg_match('/\.gif(?:$|\?)/i', (string) $cfg['logo_url'])) {
            $ogImg = (string) $cfg['logo_url'];
        }
        echo '<meta name="description" content="' . esc_attr($desc) . '">' . "\n";
        echo '<meta property="og:locale" content="id_ID">' . "\n";
        echo '<meta property="og:site_name" content="' . esc_attr($satker) . '">' . "\n";
        echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
        echo '<meta property="og:description" content="' . esc_attr($desc) . '">' . "\n";
        echo '<meta property="og:type" content="' . (is_single() ? 'article' : 'website') . '">' . "\n";
        echo '<meta property="og:url" content="' . esc_url($pageUrl) . '">' . "\n";
        if ($ogImg !== '') {
            echo '<meta property="og:image" content="' . esc_url($ogImg) . '">' . "\n";
        }
        echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr($title) . '">' . "\n";
        echo '<meta name="twitter:description" content="' . esc_attr($desc) . '">' . "\n";
        if ($ogImg !== '') {
            echo '<meta name="twitter:image" content="' . esc_url($ogImg) . '">' . "\n";
        }
    }

    $orgNode = array(
        '@type'       => 'GovernmentOrganization',
        '@id'         => $homeUrl . '#organization',
        'name'        => $satker,
        'url'         => $homeUrl,
        'telephone'   => (string) ($cfg['phone'] ?? ''),
        'email'       => (string) ($cfg['email'] ?? ''),
        'address'     => array(
            '@type'         => 'PostalAddress',
            'streetAddress' => (string) ($cfg['address'] ?? ''),
            'addressCountry'=> 'ID',
        ),
        'openingHoursSpecification' => array(
            array(
                '@type'     => 'OpeningHoursSpecification',
                'dayOfWeek' => array('Monday', 'Tuesday', 'Wednesday', 'Thursday'),
                'opens'     => '08:00',
                'closes'    => '16:30',
            ),
            array(
                '@type'     => 'OpeningHoursSpecification',
                'dayOfWeek' => array('Friday'),
                'opens'     => '08:00',
                'closes'    => '17:00',
            ),
        ),
    );
    if (!empty($cfg['logo_url'])) {
        $orgNode['logo'] = (string) $cfg['logo_url'];
    }

    $graph = array(
        $orgNode,
        array(
            '@type'           => 'WebSite',
            '@id'             => $homeUrl . '#website',
            'url'             => $homeUrl,
            'name'            => $satker,
            'inLanguage'      => 'id-ID',
            'publisher'       => array('@id' => $homeUrl . '#organization'),
            'potentialAction' => array(
                '@type'       => 'SearchAction',
                'target'      => $homeUrl . '?s={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ),
        ),
    );

    if (!is_front_page() && is_singular()) {
        $graph[] = array(
            '@type'           => 'BreadcrumbList',
            'itemListElement' => array(
                array('@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $homeUrl),
                array('@type' => 'ListItem', 'position' => 2, 'name' => wp_strip_all_tags((string) get_the_title()), 'item' => $pageUrl),
            ),
        );
        if (is_single()) {
            $postObj = get_queried_object();
            if ($postObj instanceof WP_Post) {
                $graph[] = array(
                    '@type'            => 'NewsArticle',
                    'headline'         => wp_strip_all_tags((string) get_the_title($postObj)),
                    'description'      => $desc,
                    'datePublished'    => get_the_date('c', $postObj),
                    'dateModified'     => get_the_modified_date('c', $postObj),
                    'mainEntityOfPage' => $pageUrl,
                    'author'           => array('@id' => $homeUrl . '#organization'),
                    'publisher'        => array('@id' => $homeUrl . '#organization'),
                );
            }
        }
    }

    echo '<script type="application/ld+json">' . wp_json_encode(array('@context' => 'https://schema.org', '@graph' => $graph), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
}, 5);

// ============================================================================
// 8. SHORTCODE [pa_struktur_organisasi] (Gambar / Auto Pegawai / Custom HTML)
// ============================================================================

if (!function_exists('pa_sinova_default_struktur_html_sample')) {
    function pa_sinova_default_struktur_html_sample(string $satker = 'Pengadilan Agama'): string {
        return '<div class="pa-str-tree">'
            . '<div class="pa-str-tier"><div class="pa-str-node is-top"><strong>KETUA</strong><span>' . esc_html($satker) . '</span></div></div>'
            . '<div class="pa-str-line"></div>'
            . '<div class="pa-str-tier"><div class="pa-str-node is-sub"><strong>WAKIL KETUA</strong><span>Koordinator Pengawasan &amp; ZI</span></div></div>'
            . '<div class="pa-str-cols">'
            . '<div class="pa-str-col"><h4>Hakim</h4><div class="pa-str-node">Kelompok Jabatan Fungsional Hakim</div></div>'
            . '<div class="pa-str-col"><h4>Kepaniteraan</h4><div class="pa-str-node"><strong>PANITERA</strong><span>Panmud Permohonan · Gugatan · Hukum</span></div></div>'
            . '<div class="pa-str-col"><h4>Kesekretariatan</h4><div class="pa-str-node"><strong>SEKRETARIS</strong><span>Kasubbag PTIP · Kepegawaian · Umum &amp; Keuangan</span></div></div>'
            . '</div></div>';
    }
}

function pa_portal_parse_simtepa_struktur_html(string $html, string $sourceUrl = ''): array {
    $raw = trim($html);
    if ($raw === '') {
        return array('status' => 'error', 'tree' => array(), 'total_nodes' => 0, 'message' => 'Respons HTML Struktur Organisasi SIMTEPA kosong.');
    }

    $emptyTree = array(
        'ketua'      => array(),
        'wakil'      => array(),
        'hakim'      => array(),
        'panitera'   => array(),
        'panmud'     => array(),
        'pan_staff'  => array(),
        'sekretaris' => array(),
        'kasubbag'   => array(),
        'sek_staff'  => array(),
        'fungsional' => array(),
        'other'      => array(),
    );
    $baseParts = $sourceUrl !== '' ? parse_url($sourceUrl) : array();
    $baseOrig  = (!empty($baseParts['scheme']) && !empty($baseParts['host'])) ? ($baseParts['scheme'] . '://' . $baseParts['host']) : 'https://simtepa.mahkamahagung.go.id';

    $classifyEntry = static function (array &$tree, array &$seen, array $entry, string $branchHint = ''): void {
        $rLow = strtolower($entry['role']);
        $nLow = strtolower($entry['name']);
        $dk   = $rLow . '|' . $nLow . '|' . $entry['id_pegawai'];
        if (isset($seen[$dk]) || $entry['name'] === '') {
            return;
        }
        $seen[$dk] = true;
        if (preg_match('/^wakil\s+ketua/', $rLow)) {
            $tree['wakil'][] = $entry;
        } elseif (preg_match('/^ketua\b/', $rLow)) {
            $tree['ketua'][] = $entry;
        } elseif (strpos($rLow, 'hakim') !== false) {
            $tree['hakim'][] = $entry;
        } elseif (preg_match('/^panitera\b/', $rLow) && strpos($rLow, 'muda') === false && strpos($rLow, 'pengganti') === false) {
            $tree['panitera'][] = $entry;
        } elseif (strpos($rLow, 'panitera muda') !== false || strpos($rLow, 'panmud') !== false) {
            $tree['panmud'][] = $entry;
        } elseif (preg_match('/^sekretaris\b/', $rLow)) {
            $tree['sekretaris'][] = $entry;
        } elseif (strpos($rLow, 'kasubbag') !== false || strpos($rLow, 'kepala sub') !== false) {
            $tree['kasubbag'][] = $entry;
        } elseif (strpos($rLow, 'fungsional') !== false) {
            $tree['fungsional'][] = $entry;
        } elseif ($branchHint === 'panitera' || strpos($rLow, 'panitera') !== false || strpos($rLow, 'jurusita') !== false) {
            $tree['pan_staff'][] = $entry;
        } elseif ($branchHint === 'sekretaris') {
            $tree['sek_staff'][] = $entry;
        } elseif (strpos($rLow, 'pelaksana') !== false || strpos($rLow, 'staf') !== false) {
            $tree['sek_staff'][] = $entry;
        } else {
            $tree['other'][] = $entry;
        }
    };

    $dom    = null;
    $loaded = false;
    if (class_exists('DOMDocument') && function_exists('libxml_use_internal_errors')) {
        $prevErr = libxml_use_internal_errors(true);
        $dom     = new DOMDocument();
        $loaded  = @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $raw, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErr);
    }

    if (!$loaded || !$dom instanceof DOMDocument) {
        // Pure-PHP .tree fallback saat ext-dom nonaktif
        $treeBlock = $raw;
        if (preg_match('/<div\b[^>]*class=["\'][^"\']*\btree\b[^"\']*["\'][^>]*>([\s\S]*)/i', $raw, $tm)) {
            $treeBlock = $tm[1];
        }
        $tree = $emptyTree;
        $seen = array();
        if (preg_match_all('/<li\b(?![^>]*hidden-hakim)[^>]*>([\s\S]*?)<\/li>/i', $treeBlock, $lis)) {
            foreach ($lis[1] as $liInner) {
                $liHead = (string) preg_replace('/<ul\b[\s\S]*$/i', '', $liInner);
                $role   = preg_match('/<span\b[^>]*>([\s\S]*?)<\/span>/i', $liHead, $rm) ? trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($rm[1]))) : '';
                if (preg_match_all('/<font\b[^>]*class=["\'][^"\']*\bdetail\b[^"\']*["\'][^>]*>([\s\S]*?)<\/font>/i', $liHead, $fms, PREG_SET_ORDER)) {
                    foreach ($fms as $fm) {
                        $fAttr  = $fm[0];
                        $idPeg  = preg_match('/data-id_pegawai=["\']([^"\']*)["\']/i', $fAttr, $idm) ? trim($idm[1]) : '';
                        $fHtml  = (string) preg_replace('/<\s*br\s*\/?>/i', "\n", $fm[1]);
                        $lines  = array_values(array_filter(array_map(static fn ($x) => trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($x))), explode("\n", $fHtml))));
                        $pName  = $lines[0] ?? '';
                        if ($pName === '') {
                            continue;
                        }
                        $detail = count($lines) > 1 ? implode(' · ', array_slice($lines, 1)) : '';
                        $photo  = preg_match('/<img\b[^>]*\bsrc=["\']([^"\']+)["\']/i', $liHead, $pm) ? trim($pm[1]) : '';
                        if ($photo !== '' && strpos($photo, '/') === 0) {
                            $photo = esc_url_raw($baseOrig . $photo, array('http', 'https'));
                        } elseif ($photo !== '') {
                            $photo = esc_url_raw($photo, array('http', 'https'));
                        } elseif ($idPeg !== '' && preg_match('/^\d+$/', $idPeg)) {
                            $photo = 'https://img.badilag.net/cache/foto_formal/300/' . $idPeg . '.jpg';
                        }
                        $classifyEntry($tree, $seen, array(
                            'role'       => sanitize_text_field($role),
                            'name'       => sanitize_text_field($pName),
                            'detail'     => sanitize_text_field($detail),
                            'photo'      => $photo,
                            'id_pegawai' => $idPeg,
                        ));
                    }
                }
            }
        }
        $totalNodes = count($seen);
        if ($totalNodes === 0) {
            return array('status' => 'error', 'tree' => array(), 'total_nodes' => 0, 'message' => 'Tidak ada simpul jabatan yang terbaca dari HTML SIMTEPA.');
        }
        return array(
            'status'      => 'ok',
            'tree'        => $tree,
            'total_nodes' => $totalNodes,
            'message'     => sprintf('Berhasil membaca %d simpul jabatan dari SIMTEPA.', $totalNodes),
        );
    }

    $xpath = new DOMXPath($dom);
    // Abaikan elemen spacer duplikat .hidden-hakim dari template SIMTEPA agar Hakim tidak terhitung ganda.
    $anchors = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' tree ')]//li[not(contains(concat(' ', normalize-space(@class), ' '), ' hidden-hakim '))]/a | //div[contains(concat(' ', normalize-space(@class), ' '), ' tree ')]//li[not(contains(concat(' ', normalize-space(@class), ' '), ' hidden-hakim '))]/div[not(.//a)]");
    if (!$anchors || $anchors->length === 0) {
        return array('status' => 'error', 'tree' => array(), 'total_nodes' => 0, 'message' => 'Struktur bagan SIMTEPA (.tree) tidak ditemukan pada tautan tersebut.');
    }

    $tree = $emptyTree;
    $seen = array();

    $extractNode = static function ($anchor) use ($xpath, $baseOrig): array {
        $role = '';
        $spans = $xpath->query('.//span', $anchor);
        if ($spans && $spans->length > 0) {
            $role = trim(preg_replace('/\s+/', ' ', (string) $spans->item(0)->textContent));
        }

        $font = $xpath->query(".//font[contains(concat(' ', normalize-space(@class), ' '), ' detail ')]", $anchor);
        $personName = '';
        $detailLine = '';
        $idPeg      = '';
        if ($font && $font->length > 0) {
            $fNode = $font->item(0);
            $idPeg = trim((string) $fNode->getAttribute('data-id_pegawai'));
            $innerHtml = '';
            foreach ($fNode->childNodes as $cn) {
                $innerHtml .= $fNode->ownerDocument->saveHTML($cn);
            }
            $innerHtml = preg_replace('/<\s*br\s*\/?>/i', "\n", $innerHtml);
            $lines     = array_values(array_filter(array_map(static fn ($x) => trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($x))), explode("\n", (string) $innerHtml))));
            if (!empty($lines)) {
                $personName = $lines[0];
                if (count($lines) > 1) {
                    $detailLine = implode(' · ', array_slice($lines, 1));
                }
            }
        }

        if ($personName === '') {
            $fullTxt = trim(preg_replace('/\s+/', ' ', (string) $anchor->textContent));
            if ($role !== '' && stripos($fullTxt, $role) === 0) {
                $personName = trim(substr($fullTxt, strlen($role)));
            } else {
                $personName = $fullTxt;
            }
        }

        $photoUrl = '';
        $imgs     = $xpath->query('.//img[@src]', $anchor);
        if ($imgs && $imgs->length > 0) {
            $src = trim((string) $imgs->item(0)->getAttribute('src'));
            if ($src !== '') {
                if (preg_match('#^https?://#i', $src)) {
                    $photoUrl = esc_url_raw($src, array('http', 'https'));
                } elseif (strpos($src, '/') === 0) {
                    $photoUrl = esc_url_raw($baseOrig . $src, array('http', 'https'));
                }
            }
        }
        if ($photoUrl === '' && $idPeg !== '' && preg_match('/^\d+$/', $idPeg)) {
            $photoUrl = 'https://img.badilag.net/cache/foto_formal/300/' . $idPeg . '.jpg';
        }

        // Kumpulkan semua teks terpisah di dalam card bila SIMTEPA membungkus staf berurutan dalam satu node.
        $items = array();
        $multiFonts = $xpath->query(".//font[contains(concat(' ', normalize-space(@class), ' '), ' detail ')]", $anchor);
        if ($multiFonts && $multiFonts->length > 1) {
            foreach ($multiFonts as $mf) {
                $mId  = trim((string) $mf->getAttribute('data-id_pegawai'));
                $mHtml = '';
                foreach ($mf->childNodes as $cn) {
                    $mHtml .= $mf->ownerDocument->saveHTML($cn);
                }
                $mHtml = preg_replace('/<\s*br\s*\/?>/i', "\n", $mHtml);
                $mLines = array_values(array_filter(array_map(static fn ($x) => trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($x))), explode("\n", (string) $mHtml))));
                $mName = $mLines[0] ?? '';
                if ($mName === '') {
                    continue;
                }
                $mDet = count($mLines) > 1 ? implode(' · ', array_slice($mLines, 1)) : '';
                $mImg = '';
                $mImgs = $xpath->query('.//img[@src]', $mf);
                if ($mImgs && $mImgs->length > 0) {
                    $mImg = esc_url_raw(trim((string) $mImgs->item(0)->getAttribute('src')), array('http', 'https'));
                } elseif ($mId !== '' && preg_match('/^\d+$/', $mId)) {
                    $mImg = 'https://img.badilag.net/cache/foto_formal/300/' . $mId . '.jpg';
                }
                $items[] = array(
                    'role'       => sanitize_text_field($role),
                    'name'       => sanitize_text_field($mName),
                    'detail'     => sanitize_text_field($mDet),
                    'photo'      => $mImg,
                    'id_pegawai' => $mId,
                );
            }
        }
        if (empty($items) && $personName !== '') {
            $items[] = array(
                'role'       => sanitize_text_field($role),
                'name'       => sanitize_text_field($personName),
                'detail'     => sanitize_text_field($detailLine),
                'photo'      => $photoUrl,
                'id_pegawai' => $idPeg,
            );
        }
        return $items;
    };

    $detectBranch = static function ($node) use ($xpath): string {
        $ancestors = $xpath->query('ancestor::li', $node);
        if (!$ancestors) {
            return '';
        }
        $txt = '';
        for ($i = $ancestors->length - 1; $i >= 0; $i--) {
            $sp = $xpath->query('./a/span | ./span', $ancestors->item($i));
            if ($sp && $sp->length > 0) {
                $t = strtolower(trim((string) $sp->item(0)->textContent));
                $txt .= ' ' . $t;
            }
        }
        if (strpos($txt, 'panitera') !== false) {
            return 'panitera';
        }
        if (strpos($txt, 'sekretaris') !== false || strpos($txt, 'kasubbag') !== false || strpos($txt, 'kepala sub') !== false) {
            return 'sekretaris';
        }
        return '';
    };

    foreach ($anchors as $anc) {
        $branchHint = $detectBranch($anc);
        $extracted  = $extractNode($anc);
        foreach ($extracted as $entry) {
            $rLow = strtolower($entry['role']);
            $nLow = strtolower($entry['name']);
            $dk   = $rLow . '|' . $nLow . '|' . $entry['id_pegawai'];
            if (isset($seen[$dk]) || $entry['name'] === '') {
                continue;
            }
            $seen[$dk] = true;

            if (preg_match('/^wakil\s+ketua/', $rLow)) {
                $tree['wakil'][] = $entry;
            } elseif (preg_match('/^ketua\b/', $rLow)) {
                $tree['ketua'][] = $entry;
            } elseif (strpos($rLow, 'hakim') !== false) {
                $tree['hakim'][] = $entry;
            } elseif (preg_match('/^panitera\b/', $rLow) && strpos($rLow, 'muda') === false && strpos($rLow, 'pengganti') === false) {
                $tree['panitera'][] = $entry;
            } elseif (strpos($rLow, 'panitera muda') !== false || strpos($rLow, 'panmud') !== false) {
                $tree['panmud'][] = $entry;
            } elseif (preg_match('/^sekretaris\b/', $rLow)) {
                $tree['sekretaris'][] = $entry;
            } elseif (strpos($rLow, 'kasubbag') !== false || strpos($rLow, 'kepala sub') !== false) {
                $tree['kasubbag'][] = $entry;
            } elseif (strpos($rLow, 'fungsional') !== false) {
                $tree['fungsional'][] = $entry;
            } elseif ($branchHint === 'panitera' || strpos($rLow, 'panitera') !== false || strpos($rLow, 'jurusita') !== false) {
                $tree['pan_staff'][] = $entry;
            } elseif ($branchHint === 'sekretaris') {
                $tree['sek_staff'][] = $entry;
            } elseif (strpos($rLow, 'pelaksana') !== false || strpos($rLow, 'staf') !== false) {
                $tree['sek_staff'][] = $entry;
            } else {
                $tree['other'][] = $entry;
            }
        }
    }

    $totalNodes = count($seen);
    if ($totalNodes === 0) {
        return array('status' => 'error', 'tree' => array(), 'total_nodes' => 0, 'message' => 'Tidak ada node pejabat/pegawai yang terbaca dari HTML SIMTEPA.');
    }

    return array(
        'status'      => 'ok',
        'tree'        => $tree,
        'total_nodes' => $totalNodes,
        'message'     => sprintf('Berhasil membaca %d simpul jabatan dari SIMTEPA.', $totalNodes),
    );
}

function pa_portal_get_simtepa_struktur_status(): array {
    $st = get_option('pa_sinova_simtepa_struktur_status_v1', array());
    return is_array($st) ? $st : array();
}

function pa_portal_sync_simtepa_struktur(bool $manual = false): array {
    $cfg      = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $url      = esc_url_raw(trim((string) ($cfg['struktur_simtepa_url'] ?? '')), array('http', 'https'));
    $nowLabel = function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d-m-Y H:i') : (wp_date('d-m-Y H:i') . ' WIB');

    if ($url === '' || !preg_match('#^https?://#i', $url)) {
        $st = array('status' => 'unconfigured', 'total_nodes' => 0, 'synced_at' => $nowLabel, 'timestamp' => time(), 'message' => 'Tautan Struktur Organisasi SIMTEPA belum diisi.');
        update_option('pa_sinova_simtepa_struktur_status_v1', $st, false);
        return $st;
    }

    $res = pa_portal_ssrf_safe_get($url, array('mahkamahagung.go.id', 'badilag.net', 'go.id'), 15, array('Accept' => 'text/html,application/xhtml+xml;q=0.9'));
    if (empty($res['ok'])) {
        usleep(500000);
        $res = pa_portal_ssrf_safe_get($url, array('mahkamahagung.go.id', 'badilag.net', 'go.id'), 15, array('Accept' => 'text/html,application/xhtml+xml;q=0.9'));
    }

    $prev = pa_portal_get_simtepa_struktur_status();
    if (empty($res['ok'])) {
        $st = array(
            'status'      => 'error',
            'total_nodes' => 0,
            'synced_at'   => $nowLabel,
            'last_ok_at'  => (string) ($prev['last_ok_at'] ?? ''),
            'timestamp'   => time(),
            'message'     => (string) ($res['error'] ?? 'Gagal menghubungi SIMTEPA (bagan lama tetap dipertahankan).'),
        );
        update_option('pa_sinova_simtepa_struktur_status_v1', $st, false);
        return $st;
    }

    $parsed = pa_portal_parse_simtepa_struktur_html((string) $res['body'], $url);
    if (($parsed['status'] ?? '') !== 'ok' || empty($parsed['tree'])) {
        $st = array(
            'status'      => 'error',
            'total_nodes' => 0,
            'synced_at'   => $nowLabel,
            'last_ok_at'  => (string) ($prev['last_ok_at'] ?? ''),
            'timestamp'   => time(),
            'message'     => (string) ($parsed['message'] ?? 'Format Struktur Organisasi SIMTEPA tidak dikenali.'),
        );
        update_option('pa_sinova_simtepa_struktur_status_v1', $st, false);
        return $st;
    }

    $tree = $parsed['tree'];
    // Mirror semua foto ke cache WebP lokal agar tahan saat SIMTEPA / img.badilag.net gangguan.
    if (function_exists('pa_sinova_optimize_remote_official_image_url')) {
        foreach ($tree as $grpKey => $nodes) {
            if (!is_array($nodes)) {
                continue;
            }
            foreach ($nodes as $nIdx => $node) {
                if (!empty($node['photo'])) {
                    $loc = pa_sinova_optimize_remote_official_image_url((string) $node['photo'], 220, 80, true, 120);
                    $tree[$grpKey][$nIdx]['photo_remote'] = (string) $node['photo'];
                    $tree[$grpKey][$nIdx]['photo']        = $loc;
                }
            }
        }
    }

    update_option('pa_sinova_simtepa_struktur_cache_v1', array(
        'synced_at'   => $nowLabel,
        'source_url'  => $url,
        'total_nodes' => (int) $parsed['total_nodes'],
        'tree'        => $tree,
    ), false);
    if (function_exists('pa_sinova_purge_html_cache_files')) {
        pa_sinova_purge_html_cache_files();
    }

    $st = array(
        'status'      => 'ok',
        'total_nodes' => (int) $parsed['total_nodes'],
        'synced_at'   => $nowLabel,
        'last_ok_at'  => $nowLabel,
        'timestamp'   => time(),
        'message'     => sprintf('Berhasil menyinkronkan %d pejabat/pegawai ke Bagan Struktur Organisasi (cache lokal aktif).', (int) $parsed['total_nodes']),
    );
    update_option('pa_sinova_simtepa_struktur_status_v1', $st, false);
    set_transient('pa_simtepa_struktur_fresh', 1, DAY_IN_SECONDS);
    return $st;
}

add_action('pa_simtepa_struktur_cron_sync', static function () {
    $cfg = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    if (($cfg['struktur_mode'] ?? 'image') !== 'simtepa' || ($cfg['struktur_simtepa_autosync'] ?? '1') === '0') {
        return;
    }
    pa_portal_sync_simtepa_struktur(false);
});

function pa_portal_maybe_schedule_simtepa_struktur_sync(): void {
    $cfg = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $on  = (($cfg['struktur_mode'] ?? 'image') === 'simtepa')
        && (($cfg['struktur_simtepa_autosync'] ?? '1') !== '0')
        && trim((string) ($cfg['struktur_simtepa_url'] ?? '')) !== '';
    $nxt = wp_next_scheduled('pa_simtepa_struktur_cron_sync');
    if (!$on) {
        if ($nxt) {
            wp_unschedule_event($nxt, 'pa_simtepa_struktur_cron_sync');
        }
        return;
    }
    if (!$nxt) {
        wp_schedule_event(time() + 240, 'daily', 'pa_simtepa_struktur_cron_sync');
    }
}
add_action('init', static function () {
    if (!wp_doing_ajax() && (is_admin() || !get_transient('pa_sinova_cron_checked_v32'))) {
        pa_portal_maybe_schedule_simtepa_struktur_sync();
    }
}, 33);

function pa_portal_render_simtepa_org_node_card(array $node, string $headerRole = ''): string {
    $role   = $headerRole !== '' ? $headerRole : trim((string) ($node['role'] ?? 'Jabatan'));
    $name   = trim((string) ($node['name'] ?? '-'));
    $detail = trim((string) ($node['detail'] ?? ''));
    $photo  = esc_url_raw((string) ($node['photo'] ?? ''), array('http', 'https'));
    if ($photo !== '' && function_exists('pa_sinova_optimize_remote_official_image_url')) {
        $photo = pa_sinova_optimize_remote_official_image_url($photo, 220, 80, false);
    }
    $words = preg_split('/\s+/', trim((string) preg_replace('/^(?:Prof\.|Dr\.|Dra\.|Drs\.|H\.|Hj\.)\s*/i', '', $name)));
    $init  = strtoupper(substr((string) ($words[0] ?? 'P'), 0, 1) . substr((string) ($words[1] ?? ''), 0, 1));
    $av    = $photo !== ''
        ? '<img src="' . esc_url($photo) . '" alt="' . esc_attr($name) . '" loading="lazy" decoding="async">'
        : '<span>' . esc_html($init ?: 'PA') . '</span>';

    return '<div class="pa-org-card">'
        . '<div class="pa-org-card-head">' . esc_html(strtoupper($role)) . '</div>'
        . '<div class="pa-org-card-body">'
        . '<div class="pa-org-av">' . $av . '</div>'
        . '<div class="pa-org-info">'
        . '<strong>' . esc_html($name) . '</strong>'
        . ($detail !== '' ? '<small>' . esc_html($detail) . '</small>' : '')
        . '</div></div></div>';
}

function pa_portal_render_simtepa_org_chart(array $tree, string $satker, string $syncedAt = ''): string {
    $hakimNodes = (array) ($tree['hakim'] ?? array());
    $halfHakim  = (int) ceil(count($hakimNodes) / 2);
    $hakimLeft  = array_slice($hakimNodes, 0, max(1, $halfHakim));
    $hakimRight = array_slice($hakimNodes, max(1, $halfHakim));
    $ketuaNodes = (array) ($tree['ketua'] ?? array());
    $wakilNodes = (array) ($tree['wakil'] ?? array());
    $panitera   = (array) ($tree['panitera'] ?? array());
    $panmud     = (array) ($tree['panmud'] ?? array());
    $panStaff   = (array) ($tree['pan_staff'] ?? array());
    $sekretaris = (array) ($tree['sekretaris'] ?? array());
    $kasubbag   = (array) ($tree['kasubbag'] ?? array());
    $sekStaff   = array_merge((array) ($tree['sek_staff'] ?? array()), (array) ($tree['other'] ?? array()));
    $fungsional = (array) ($tree['fungsional'] ?? array());

    $renderGroupCard = static function (string $heading, array $items): string {
        if (empty($items)) {
            return '';
        }
        $rows = '';
        foreach ($items as $it) {
            $photo = esc_url_raw((string) ($it['photo'] ?? ''), array('http', 'https'));
            if ($photo !== '' && function_exists('pa_sinova_optimize_remote_official_image_url')) {
                $photo = pa_sinova_optimize_remote_official_image_url($photo, 220, 80, false);
            }
            $name = trim((string) ($it['name'] ?? '-'));
            $det  = trim((string) ($it['detail'] ?? ''));
            $role = trim((string) ($it['role'] ?? ''));
            $av   = $photo !== ''
                ? '<img src="' . esc_url($photo) . '" alt="' . esc_attr($name) . '" loading="lazy" decoding="async">'
                : '<span>' . esc_html(strtoupper(substr($name, 0, 2))) . '</span>';
            $rows .= '<div class="pa-org-mini-row">'
                . '<div class="pa-org-av is-sm">' . $av . '</div>'
                . '<div class="pa-org-info">'
                . '<strong>' . esc_html($name) . '</strong>'
                . ($role !== '' && stripos($heading, $role) === false ? '<span class="pa-org-subrole">' . esc_html($role) . '</span>' : '')
                . ($det !== '' ? '<small>' . esc_html($det) . '</small>' : '')
                . '</div></div>';
        }
        return '<div class="pa-org-card is-list-card"><div class="pa-org-card-head">' . esc_html(strtoupper($heading)) . '</div><div class="pa-org-mini-list">' . $rows . '</div></div>';
    };

    $uidOrg    = 'pa-org-' . substr(md5($satker . $syncedAt), 0, 5);
    $nonceAttr = function_exists('pa_starter_csp_nonce') ? ' nonce="' . esc_attr((string) pa_starter_csp_nonce()) . '"' : '';
    ob_start();
    ?>
    <div class="pa-org-stage" id="<?php echo esc_attr($uidOrg); ?>" data-pa-org-chart>
        <div class="pa-org-toolbar">
            <span class="pa-org-sync-pill">
                <span class="pa-sipp-live-dot" aria-hidden="true"></span>
                Tersinkron SIMTEPA<?php echo $syncedAt !== '' ? (' · ' . esc_html($syncedAt)) : ''; ?>
            </span>
            <div class="pa-org-zoom-ctrls" role="group" aria-label="Kontrol perbesaran bagan">
                <button type="button" class="pa-org-zbtn" data-org-zoom="-0.1" aria-label="Perkecil bagan">−</button>
                <span class="pa-org-zlbl" data-org-zpct>100%</span>
                <button type="button" class="pa-org-zbtn" data-org-zoom="0.1" aria-label="Perbesar bagan">+</button>
                <button type="button" class="pa-org-zbtn" data-org-zoom="reset">Reset</button>
            </div>
        </div>

        <div class="pa-org-scroll">
            <div class="pa-org-canvas" data-org-canvas>
                <!-- TIER 1: Hakim (Kiri) --- Ketua & Wakil Ketua --- Hakim (Kanan) -->
                <div class="pa-org-top-tier">
                    <div class="pa-org-side">
                        <?php echo $renderGroupCard('Hakim', $hakimLeft); ?>
                    </div>
                    <?php if (!empty($hakimLeft)) : ?><div class="pa-org-dotted" aria-hidden="true"></div><?php endif; ?>

                    <div class="pa-org-center-stack">
                        <?php if (!empty($ketuaNodes) || !empty($wakilNodes)) : ?>
                            <div class="pa-org-card is-pimpinan">
                                <?php foreach ($ketuaNodes as $kn) :
                                    $pPhoto = esc_url_raw((string) ($kn['photo'] ?? ''), array('http', 'https'));
                                    $pAv    = $pPhoto !== '' ? '<img src="' . esc_url($pPhoto) . '" alt="' . esc_attr($kn['name']) . '">' : '<span>KT</span>';
                                ?>
                                    <div class="pa-org-card-head"><?php echo esc_html(strtoupper($kn['role'] ?: 'KETUA')); ?></div>
                                    <div class="pa-org-card-body">
                                        <div class="pa-org-av"><?php echo $pAv; ?></div>
                                        <div class="pa-org-info">
                                            <strong><?php echo esc_html($kn['name']); ?></strong>
                                            <?php if ($kn['detail'] !== '') : ?><small><?php echo esc_html($kn['detail']); ?></small><?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                <?php foreach ($wakilNodes as $wn) :
                                    $wPhoto = esc_url_raw((string) ($wn['photo'] ?? ''), array('http', 'https'));
                                    $wAv    = $wPhoto !== '' ? '<img src="' . esc_url($wPhoto) . '" alt="' . esc_attr($wn['name']) . '">' : '<span>WK</span>';
                                ?>
                                    <div class="pa-org-card-head is-subhead"><?php echo esc_html(strtoupper($wn['role'] ?: 'WAKIL KETUA')); ?></div>
                                    <div class="pa-org-card-body">
                                        <div class="pa-org-av"><?php echo $wAv; ?></div>
                                        <div class="pa-org-info">
                                            <strong><?php echo esc_html($wn['name']); ?></strong>
                                            <?php if ($wn['detail'] !== '') : ?><small><?php echo esc_html($wn['detail']); ?></small><?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($hakimRight)) : ?><div class="pa-org-dotted" aria-hidden="true"></div><?php endif; ?>
                    <div class="pa-org-side">
                        <?php echo $renderGroupCard('Hakim', $hakimRight); ?>
                    </div>
                </div>

                <!-- TIER 2 & 3: Cabang Kepaniteraan & Kesekretariatan -->
                <div class="pa-org-stem-down" aria-hidden="true"></div>
                <div class="pa-org-branches">
                    <div class="pa-org-branch">
                        <div class="pa-org-branch-head">
                            <?php foreach ($panitera as $pn) { echo pa_portal_render_simtepa_org_node_card($pn, 'Panitera'); } ?>
                        </div>
                        <?php if (!empty($panmud)) : ?>
                            <div class="pa-org-stem-sm" aria-hidden="true"></div>
                            <div class="pa-org-subcols">
                                <?php foreach ($panmud as $pm) { echo pa_portal_render_simtepa_org_node_card($pm); } ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($panStaff)) : ?>
                            <div class="pa-org-staff-wrap">
                                <?php echo $renderGroupCard('Panitera Pengganti, Jurusita & Staf Kepaniteraan', $panStaff); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="pa-org-branch">
                        <div class="pa-org-branch-head">
                            <?php foreach ($sekretaris as $sk) { echo pa_portal_render_simtepa_org_node_card($sk, 'Sekretaris'); } ?>
                        </div>
                        <?php if (!empty($kasubbag)) : ?>
                            <div class="pa-org-stem-sm" aria-hidden="true"></div>
                            <div class="pa-org-subcols">
                                <?php foreach ($kasubbag as $ks) { echo pa_portal_render_simtepa_org_node_card($ks); } ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($sekStaff)) : ?>
                            <div class="pa-org-staff-wrap">
                                <?php echo $renderGroupCard('Staf Pelaksana Kesekretariatan', $sekStaff); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($fungsional)) : ?>
                    <div class="pa-org-func-row">
                        <?php echo $renderGroupCard('Kelompok Jabatan Fungsional', $fungsional); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script<?php echo $nonceAttr; ?>>
        (function(){
            var root = document.getElementById('<?php echo esc_js($uidOrg); ?>');
            if(!root) return;
            var canvas = root.querySelector('[data-org-canvas]');
            var pctLbl = root.querySelector('[data-org-zpct]');
            var zoom   = 1;
            root.querySelectorAll('[data-org-zoom]').forEach(function(btn){
                btn.addEventListener('click', function(){
                    var act = btn.getAttribute('data-org-zoom');
                    if(act === 'reset') zoom = 1;
                    else zoom = Math.max(0.6, Math.min(1.3, +(zoom + parseFloat(act)).toFixed(2)));
                    if(canvas) canvas.style.zoom = String(zoom);
                    if(pctLbl) pctLbl.textContent = Math.round(zoom * 100) + '%';
                });
            });
        })();
    </script>
    <?php
    return (string) ob_get_clean();
}

function pa_portal_parse_simtepa_statistik_html(string $html, string $sourceUrl = ''): array {
    $raw = trim($html);
    if ($raw === '') {
        return array('status' => 'error', 'data' => array(), 'message' => 'Respons HTML Statistik Pegawai SIMTEPA kosong.');
    }

    $tables = pa_portal_extract_html_tables($raw, false);
    $toInt  = static function (string $s): int {
        $d = preg_replace('/[^\d]/', '', $s);
        return $d !== '' ? (int) $d : 0;
    };

    $gender    = array('Laki-laki' => 0, 'Perempuan' => 0);
    $age       = array('< 30 Th' => 0, '30–39 Th' => 0, '40–49 Th' => 0, '50–59 Th' => 0, '≥ 60 Th' => 0);
    $education = array('< S1' => 0, 'S1' => 0, 'S2' => 0, 'S3' => 0);
    $golongan  = array('Gol. I' => 0, 'Gol. II' => 0, 'Gol. III' => 0, 'Gol. IV' => 0, 'PPPK / Lain' => 0);
    $jabMatrix = array();
    $totalPeg  = 0;

    if (!empty($tables) && count($tables[0]) >= 2) {
        foreach ($tables[0] as $trRow) {
            $tdCells = array_values(array_filter((array) ($trRow['cells'] ?? array()), static fn (array $c): bool => ($c['tag'] ?? 'td') === 'td'));
            if (count($tdCells) < 6) {
                continue;
            }
            $vals = array();
            foreach ($tdCells as $cObj) {
                $vals[] = (string) ($cObj['text'] ?? '');
            }
                $jab = (string) ($vals[0] ?? '');
                if ($jab === '' || is_numeric($jab)) {
                    $jab = trim((string) ($vals[1] ?? $jab));
                    if (is_numeric($vals[0] ?? '')) {
                        array_shift($vals);
                    }
                }
                if ($jab === '' || preg_match('/^(?:jabatan|no|total|jumlah)$/i', $jab)) {
                    continue;
                }

                // Matriks SIMTEPA standar statistik_ttntt: Jabatan | Jumlah | Pria | Wanita | <30 | 30-39 | 40-49 | 50-59 | >60 | <S1 | S1 | S2 | S3 | I | II | III | IV | Lainnya
                $jml = $toInt((string) ($vals[1] ?? '0'));
                $l   = $toInt((string) ($vals[2] ?? '0'));
                $p   = $toInt((string) ($vals[3] ?? '0'));
                if ($jml === 0) {
                    $jml = $l + $p;
                }
                $a1  = $toInt((string) ($vals[4] ?? '0'));
                $a2  = $toInt((string) ($vals[5] ?? '0'));
                $a3  = $toInt((string) ($vals[6] ?? '0'));
                $a4  = $toInt((string) ($vals[7] ?? '0'));
                $a5  = $toInt((string) ($vals[8] ?? '0'));
                $e0  = $toInt((string) ($vals[9] ?? '0'));
                $e1  = $toInt((string) ($vals[10] ?? '0'));
                $e2  = $toInt((string) ($vals[11] ?? '0'));
                $e3  = $toInt((string) ($vals[12] ?? '0'));
                $g1  = $toInt((string) ($vals[13] ?? '0'));
                $g2  = $toInt((string) ($vals[14] ?? '0'));
                $g3  = $toInt((string) ($vals[15] ?? '0'));
                $g4  = $toInt((string) ($vals[16] ?? '0'));
                $gL  = $toInt((string) ($vals[17] ?? '0'));

                $totalPeg += $jml;
                $gender['Laki-laki'] += $l;
                $gender['Perempuan'] += $p;
                $age['< 30 Th']      += $a1;
                $age['30–39 Th']     += $a2;
                $age['40–49 Th']     += $a3;
                $age['50–59 Th']     += $a4;
                $age['≥ 60 Th']      += $a5;
                $education['< S1']   += $e0;
                $education['S1']     += $e1;
                $education['S2']     += $e2;
                $education['S3']     += $e3;
                $golongan['Gol. I']      += $g1;
                $golongan['Gol. II']     += $g2;
                $golongan['Gol. III']    += $g3;
                $golongan['Gol. IV']     += $g4;
                $golongan['PPPK / Lain'] += $gL;

                $jabMatrix[] = array(
                    'jabatan'    => sanitize_text_field($jab),
                    'jumlah'     => $jml,
                    'pria'       => $l,
                    'wanita'     => $p,
                    'education'  => array('<S1' => $e0, 'S1' => $e1, 'S2' => $e2, 'S3' => $e3),
                    'golongan'   => array('I' => $g1, 'II' => $g2, 'III' => $g3, 'IV' => $g4, 'Lain' => $gL),
                );
        }
    }

    // Fallback: ekstrak pasangan data grafik inline JS bila tabel utama tidak terbaca penuh
    if ($totalPeg === 0 && preg_match_all('/\[\s*[\'"]([^\'"]{2,40})[\'"]\s*,\s*(\d+)\s*\]/', $raw, $jsMatches, PREG_SET_ORDER)) {
        foreach ($jsMatches as $jm) {
            $kLow = strtolower(trim($jm[1]));
            $val  = (int) $jm[2];
            if ($kLow === 'pria' || strpos($kLow, 'laki') !== false) {
                $gender['Laki-laki'] = $val;
            } elseif ($kLow === 'wanita' || strpos($kLow, 'perempuan') !== false) {
                $gender['Perempuan'] = $val;
            } elseif (strpos($kLow, '< 30') !== false || strpos($kLow, '<30') !== false) {
                $age['< 30 Th'] = $val;
            } elseif (strpos($kLow, '30') !== false) {
                $age['30–39 Th'] = $val;
            } elseif (strpos($kLow, '40') !== false) {
                $age['40–49 Th'] = $val;
            } elseif (strpos($kLow, '50') !== false) {
                $age['50–59 Th'] = $val;
            } elseif (strpos($kLow, '60') !== false) {
                $age['≥ 60 Th'] = $val;
            } elseif (strpos($kLow, 'dibawah') !== false || strpos($kLow, 'sma') !== false || strpos($kLow, 'd3') !== false) {
                $education['< S1'] += $val;
            } elseif ($kLow === 's1' || strpos($kLow, 's1') !== false) {
                $education['S1'] = $val;
            } elseif ($kLow === 's2' || strpos($kLow, 's2') !== false) {
                $education['S2'] = $val;
            } elseif ($kLow === 's3' || strpos($kLow, 's3') !== false) {
                $education['S3'] = $val;
            }
        }
        $totalPeg = $gender['Laki-laki'] + $gender['Perempuan'];
    }

    if ($totalPeg === 0) {
        return array('status' => 'error', 'data' => array(), 'message' => 'Tidak ada angka statistik pegawai yang valid pada halaman SIMTEPA tersebut.');
    }

    return array(
        'status' => 'ok',
        'data'   => array(
            'total_pegawai'  => $totalPeg,
            'gender'         => $gender,
            'age'            => $age,
            'education'      => $education,
            'golongan'       => $golongan,
            'jabatan_matrix' => $jabMatrix,
        ),
        'message' => sprintf('Berhasil menyinkronkan statistik %d pegawai dari SIMTEPA.', $totalPeg),
    );
}

function pa_portal_get_simtepa_statistik_status(): array {
    $st = get_option('pa_sinova_simtepa_statistik_status_v1', array());
    return is_array($st) ? $st : array();
}

function pa_portal_sync_simtepa_statistik(bool $manual = false): array {
    $cfg      = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $url      = esc_url_raw(trim((string) ($cfg['simtepa_statistik_url'] ?? '')), array('http', 'https'));
    $nowLabel = function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d-m-Y H:i') : (wp_date('d-m-Y H:i') . ' WIB');

    if ($url === '' || !preg_match('#^https?://#i', $url)) {
        $st = array('status' => 'unconfigured', 'total' => 0, 'synced_at' => $nowLabel, 'timestamp' => time(), 'message' => 'Tautan Statistik Pegawai SIMTEPA belum diisi.');
        update_option('pa_sinova_simtepa_statistik_status_v1', $st, false);
        return $st;
    }

    $res = pa_portal_ssrf_safe_get($url, array('mahkamahagung.go.id', 'badilag.net', 'go.id'), 15, array('Accept' => 'text/html,application/xhtml+xml;q=0.9'));
    if (empty($res['ok'])) {
        usleep(500000);
        $res = pa_portal_ssrf_safe_get($url, array('mahkamahagung.go.id', 'badilag.net', 'go.id'), 15, array('Accept' => 'text/html,application/xhtml+xml;q=0.9'));
    }

    $prev = pa_portal_get_simtepa_statistik_status();
    if (empty($res['ok'])) {
        $st = array(
            'status'     => 'error',
            'total'      => 0,
            'synced_at'  => $nowLabel,
            'last_ok_at' => (string) ($prev['last_ok_at'] ?? ''),
            'timestamp'  => time(),
            'message'    => (string) ($res['error'] ?? 'Gagal menghubungi endpoint statistik SIMTEPA (data lama dipertahankan).'),
        );
        update_option('pa_sinova_simtepa_statistik_status_v1', $st, false);
        return $st;
    }

    $parsed = pa_portal_parse_simtepa_statistik_html((string) $res['body'], $url);
    if (($parsed['status'] ?? '') !== 'ok' || empty($parsed['data'])) {
        $st = array(
            'status'     => 'error',
            'total'      => 0,
            'synced_at'  => $nowLabel,
            'last_ok_at' => (string) ($prev['last_ok_at'] ?? ''),
            'timestamp'  => time(),
            'message'    => (string) ($parsed['message'] ?? 'Format Statistik Pegawai SIMTEPA tidak dikenali.'),
        );
        update_option('pa_sinova_simtepa_statistik_status_v1', $st, false);
        return $st;
    }

    update_option('pa_sinova_simtepa_statistik_cache_v1', array(
        'synced_at'  => $nowLabel,
        'source_url' => $url,
        'data'       => $parsed['data'],
    ), false);
    if (function_exists('pa_sinova_purge_html_cache_files')) {
        pa_sinova_purge_html_cache_files();
    }

    $total = (int) ($parsed['data']['total_pegawai'] ?? 0);
    $st    = array(
        'status'     => 'ok',
        'total'      => $total,
        'synced_at'  => $nowLabel,
        'last_ok_at' => $nowLabel,
        'timestamp'  => time(),
        'message'    => sprintf('Berhasil menyinkronkan statistik %d pegawai dari SIMTEPA (cache lokal aman gangguan).', $total),
    );
    update_option('pa_sinova_simtepa_statistik_status_v1', $st, false);
    set_transient('pa_simtepa_statistik_fresh', 1, DAY_IN_SECONDS);
    return $st;
}

add_action('pa_simtepa_statistik_cron_sync', static function () {
    $cfg = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    if (($cfg['simtepa_statistik_autosync'] ?? '1') === '0' || trim((string) ($cfg['simtepa_statistik_url'] ?? '')) === '') {
        return;
    }
    pa_portal_sync_simtepa_statistik(false);
});

function pa_portal_maybe_schedule_simtepa_statistik_sync(): void {
    $cfg = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $on  = (($cfg['simtepa_statistik_autosync'] ?? '1') !== '0') && trim((string) ($cfg['simtepa_statistik_url'] ?? '')) !== '';
    $nxt = wp_next_scheduled('pa_simtepa_statistik_cron_sync');
    if (!$on && $nxt) {
        wp_unschedule_event($nxt, 'pa_simtepa_statistik_cron_sync');
    } elseif ($on && !$nxt) {
        wp_schedule_event(time() + 360, 'daily', 'pa_simtepa_statistik_cron_sync');
    }
}
add_action('init', static function () {
    if (wp_doing_ajax() || (!is_admin() && get_transient('pa_sinova_cron_checked_v32'))) {
        return;
    }
    pa_portal_maybe_schedule_simtepa_statistik_sync();
}, 34);

add_shortcode('pa_statistik_pegawai', static function ($atts = array()) {
    $cfgAtts  = shortcode_atts(array('title' => '', 'subtitle' => ''), is_array($atts) ? $atts : array(), 'pa_statistik_pegawai');
    $spgTitle = trim((string) $cfgAtts['title']) ?: 'Statistik Aparatur & Pegawai';
    $spgSub   = trim((string) $cfgAtts['subtitle']) ?: 'Ringkasan komposisi SDM peradilan berdasarkan profil kepangkatan, pendidikan, usia, dan jenis kelamin.';
    $cache    = get_option('pa_sinova_simtepa_statistik_cache_v1', array());
    $data     = (is_array($cache) && !empty($cache['data']) && is_array($cache['data'])) ? $cache['data'] : array();
    $syncedAt = is_array($cache) ? (string) ($cache['synced_at'] ?? '') : '';
    $srcNote  = 'Tersinkron SIMTEPA';

    // Fallback cerdas: jika tautan statistik SIMTEPA belum diisi, hitung otomatis dari direktori pegawai lokal!
    if (empty($data)) {
        $srcNote = 'Agregasi Data Pegawai Portal';
        $staff   = pa_portal_get_records('pegawai', 160);
        $eduMap  = array('< S1' => 0, 'S1' => 0, 'S2' => 0, 'S3' => 0);
        $golMap  = array('Gol. I' => 0, 'Gol. II' => 0, 'Gol. III' => 0, 'Gol. IV' => 0, 'PPPK / Lain' => 0);
        $grpRows = array();
        foreach ($staff as $st) {
            $m   = json_decode((string) ($st['meta_json'] ?? ''), true);
            $m   = is_array($m) ? $m : array();
            $edu = strtoupper((string) ($m['edu'] ?? ''));
            $gol = strtoupper((string) ($m['gol'] ?? ''));
            $grp = trim((string) ($st['category'] ?? 'Aparatur')) ?: 'Aparatur';
            if (strpos($edu, 'S3') !== false || strpos($edu, 'DOKTOR') !== false) $eduMap['S3']++;
            elseif (strpos($edu, 'S2') !== false || strpos($edu, 'MAGISTER') !== false) $eduMap['S2']++;
            elseif (strpos($edu, 'S1') !== false || strpos($edu, 'SARJANA') !== false || strpos($edu, 'D4') !== false) $eduMap['S1']++;
            elseif ($edu !== '') $eduMap['< S1']++;

            if (strpos($gol, 'IV/') !== false) $golMap['Gol. IV']++;
            elseif (strpos($gol, 'III/') !== false) $golMap['Gol. III']++;
            elseif (strpos($gol, 'II/') !== false) $golMap['Gol. II']++;
            elseif (strpos($gol, 'I/') !== false) $golMap['Gol. I']++;
            else $golMap['PPPK / Lain']++;

            $grpRows[$grp] = ($grpRows[$grp] ?? 0) + 1;
        }
        $mat = array();
        foreach ($grpRows as $gName => $gCnt) {
            $mat[] = array('jabatan' => $gName, 'jumlah' => $gCnt, 'pria' => 0, 'wanita' => 0);
        }
        $data = array(
            'total_pegawai'  => count($staff),
            'gender'         => array(),
            'age'            => array(),
            'education'      => $eduMap,
            'golongan'       => $golMap,
            'jabatan_matrix' => $mat,
        );
    }

    $tot    = max(0, (int) ($data['total_pegawai'] ?? 0));
    $gender = is_array($data['gender'] ?? null) ? $data['gender'] : array();
    $age    = is_array($data['age'] ?? null) ? $data['age'] : array();
    $edu    = is_array($data['education'] ?? null) ? $data['education'] : array();
    $gol    = is_array($data['golongan'] ?? null) ? $data['golongan'] : array();
    $matrix = is_array($data['jabatan_matrix'] ?? null) ? $data['jabatan_matrix'] : array();

    $pria   = (int) ($gender['Laki-laki'] ?? 0);
    $wanita = (int) ($gender['Perempuan'] ?? 0);
    $gSum   = max(1, $pria + $wanita);
    $pPct   = round(($pria / $gSum) * 100, 1);
    $wPct   = round(($wanita / $gSum) * 100, 1);
    $circ   = 251.2;
    $pDash  = round(($pPct / 100) * $circ, 1);

    $topEdu = ($tot > 0 && !empty($edu) && max($edu) > 0) ? array_keys($edu, max($edu))[0] : '—';
    $topGol = ($tot > 0 && !empty($gol) && max($gol) > 0) ? array_keys($gol, max($gol))[0] : '—';

    $renderBars = static function (array $map, string $fillHex): string {
        $maxV = max(1, (int) max($map ?: array(0)));
        $html = '<div class="pa-spg-bars">';
        foreach ($map as $lbl => $cnt) {
            $w = $cnt > 0 ? max(4, round(((int) $cnt / $maxV) * 100, 1)) : 0;
            $html .= '<div class="pa-spg-brow">'
                . '<span class="pa-spg-blbl">' . esc_html((string) $lbl) . '</span>'
                . '<div class="pa-spg-btrack"><span style="width:' . $w . '%;background:' . esc_attr($fillHex) . ';"></span></div>'
                . '<strong class="pa-spg-bnum">' . (int) $cnt . '</strong>'
                . '</div>';
        }
        $html .= '</div>';
        return $html;
    };

    ob_start();
    ?>
    <section class="pa-ops-wrap pa-spg-dash" aria-label="<?php echo esc_attr($spgTitle); ?>">
        <div class="pa-spg-head">
            <div>
                <h2 class="pa-spg-title"><?php echo esc_html($spgTitle); ?></h2>
                <p class="pa-spg-sub"><?php echo esc_html($spgSub); ?></p>
            </div>
            <span class="pa-stat-src-pill"><?php echo esc_html($srcNote . ($syncedAt !== '' ? (' · ' . $syncedAt) : '')); ?></span>
        </div>

        <div class="pa-kpi-grid" style="margin-top:12px;">
            <div class="pa-kpi-box"><span>Total Aparatur</span><strong><?php echo esc_html(number_format($tot, 0, ',', '.')); ?></strong></div>
            <div class="pa-kpi-box"><span>Laki-laki / Perempuan</span><strong><?php echo ($pria + $wanita) > 0 ? esc_html($pria . ' / ' . $wanita) : '—'; ?></strong></div>
            <div class="pa-kpi-box"><span>Pendidikan Terbanyak</span><strong><?php echo esc_html((string) $topEdu); ?></strong></div>
            <div class="pa-kpi-box"><span>Golongan Dominan</span><strong><?php echo esc_html((string) $topGol); ?></strong></div>
        </div>

        <div class="pa-spg-grid">
            <?php if (($pria + $wanita) > 0) : ?>
            <article class="pa-spg-card">
                <h3>Komposisi Jenis Kelamin</h3>
                <div class="pa-spg-donut-wrap">
                    <svg viewBox="0 0 100 100" class="pa-spg-donut" aria-hidden="true">
                        <circle cx="50" cy="50" r="40" fill="none" stroke="#d99316" stroke-width="14"/>
                        <circle cx="50" cy="50" r="40" fill="none" stroke="#056e4f" stroke-width="14" stroke-dasharray="<?php echo $pDash; ?> <?php echo $circ; ?>" transform="rotate(-90 50 50)"/>
                        <text x="50" y="54" text-anchor="middle" font-size="16" font-weight="900" fill="currentColor"><?php echo (int) $tot; ?></text>
                    </svg>
                    <div class="pa-spg-dleg">
                        <div><i style="background:#056e4f;"></i> <span>Laki-laki</span> <strong><?php echo $pria; ?> (<?php echo $pPct; ?>%)</strong></div>
                        <div><i style="background:#d99316;"></i> <span>Perempuan</span> <strong><?php echo $wanita; ?> (<?php echo $wPct; ?>%)</strong></div>
                    </div>
                </div>
            </article>
            <?php endif; ?>

            <?php if (!empty($age) && array_sum($age) > 0) : ?>
            <article class="pa-spg-card">
                <h3>Kelompok Usia Pegawai</h3>
                <?php echo $renderBars($age, '#1d8496'); ?>
            </article>
            <?php endif; ?>

            <?php if (!empty($edu)) : ?>
            <article class="pa-spg-card">
                <h3>Tingkat Pendidikan</h3>
                <?php echo $renderBars($edu, '#056e4f'); ?>
            </article>
            <?php endif; ?>

            <?php if (!empty($gol)) : ?>
            <article class="pa-spg-card">
                <h3>Golongan Ruang</h3>
                <?php echo $renderBars($gol, '#d99316'); ?>
            </article>
            <?php endif; ?>
        </div>

        <?php if (!empty($matrix)) : ?>
            <details class="pa-st-table-acc" style="margin-top:16px;">
                <summary>Matriks Rekapitulasi per Jabatan / Kelompok (<?php echo count($matrix); ?>) ▾</summary>
                <div class="pa-table-scroll" style="margin-top:10px;">
                    <table class="pa-ops-table">
                        <thead>
                            <tr><th scope="col">Jabatan / Kelompok</th><th scope="col">Jumlah</th><?php if (($pria + $wanita) > 0) : ?><th scope="col">Laki-laki</th><th scope="col">Perempuan</th><?php endif; ?></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($matrix as $mr) : ?>
                                <tr>
                                    <td><strong><?php echo esc_html((string) ($mr['jabatan'] ?? '-')); ?></strong></td>
                                    <td><?php echo (int) ($mr['jumlah'] ?? 0); ?></td>
                                    <?php if (($pria + $wanita) > 0) : ?>
                                        <td><?php echo (int) ($mr['pria'] ?? 0); ?></td>
                                        <td><?php echo (int) ($mr['wanita'] ?? 0); ?></td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        <?php endif; ?>
    </section>
    <?php
    return (string) ob_get_clean();
});

add_shortcode('pa_struktur_organisasi', static function () {
    $cfg    = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $satker = trim((string) ($cfg['satker_name'] ?? (get_bloginfo('name') ?: 'Pengadilan Agama'))) ?: 'Pengadilan Agama';
    $mode   = sanitize_key((string) ($cfg['struktur_mode'] ?? 'image'));
    if (!in_array($mode, array('image', 'auto_pegawai', 'simtepa', 'custom_html'), true)) {
        $mode = 'image';
    }
    $imgUrl  = esc_url_raw(trim((string) ($cfg['struktur_image_url'] ?? '')), array('http', 'https'));
    $caption = trim((string) ($cfg['struktur_caption'] ?? ''));
    $rawHtml = trim((string) ($cfg['struktur_custom_html'] ?? ''));
    $isDummy = ($mode === 'image' && $imgUrl === '');
    if ($isDummy) {
        $imgUrl = function_exists('pa_sinova_asset_url') ? pa_sinova_asset_url('dummy-struktur-organisasi.svg') : '';
    }

    ob_start();
    ?>
    <section class="pa-struktur-wrap" aria-label="<?php echo esc_attr('Struktur Organisasi ' . $satker); ?>">
        <div class="pa-struktur-head">
            <div>
                <span class="pa-struktur-kicker">Profil Kelembagaan · <?php echo esc_html($satker); ?></span>
                <h3>Struktur Organisasi Pengadilan Agama<?php
                    if ($isDummy && function_exists('pa_sinova_frontend_admin_tip')) {
                        echo ' ' . pa_sinova_frontend_admin_tip('Sedang menampilkan bagan standar. Unggah bagan resmi atau sinkronkan URL SIMTEPA di SINOVA Hub → Struktur Organisasi.', 'data');
                    }
                ?></h3>
            </div>
            <?php if ($mode === 'image' && $imgUrl !== '') : ?>
                <div class="pa-struktur-actions">
                    <?php if ($isDummy && function_exists('is_user_logged_in') && is_user_logged_in() && function_exists('current_user_can') && current_user_can('manage_options')) : ?>
                        <span class="pa-struktur-dummy-pill">Bagan Standar</span>
                    <?php endif; ?>
                    <a href="<?php echo esc_url($imgUrl); ?>" target="_blank" rel="noopener noreferrer" class="pa-struktur-btn">Buka Penuh ↗</a>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($mode === 'custom_html') : ?>
            <div class="pa-struktur-custom">
                <?php echo $rawHtml !== '' ? do_shortcode($rawHtml) : pa_sinova_default_struktur_html_sample($satker); ?>
            </div>
        <?php elseif ($mode === 'simtepa') :
            $strCache = get_option('pa_sinova_simtepa_struktur_cache_v1', array());
            $strTree  = (is_array($strCache) && !empty($strCache['tree']) && is_array($strCache['tree'])) ? $strCache['tree'] : array();
            if (!empty($strTree)) :
                echo pa_portal_render_simtepa_org_chart($strTree, $satker, (string) ($strCache['synced_at'] ?? ''));
            else :
                $staff = function_exists('pa_portal_get_records') ? pa_portal_get_records('pegawai', 120) : array();
                if (!empty($staff)) :
                    if (function_exists('pa_sinova_frontend_admin_tip')) {
                        echo '<p style="font-size:12px;color:#475569;margin-top:0;">Menampilkan susunan dari Data Pegawai ' . pa_sinova_frontend_admin_tip('Tempel tautan SIMTEPA dan klik Sinkronkan pada SINOVA Hub → Struktur Organisasi untuk menampilkan bagan SIMTEPA langsung.', 'data') . '</p>';
                    }
                    $mode = 'auto_pegawai';
                else :
                    echo pa_sinova_default_struktur_html_sample($satker);
                endif;
            endif;
        endif;
        if ($mode === 'auto_pegawai') :
            $staff = function_exists('pa_portal_get_records') ? pa_portal_get_records('pegawai', 120) : array();
            if (empty($staff)) :
                echo pa_sinova_default_struktur_html_sample($satker);
            else :
                $gCfg   = pa_portal_pegawai_group_config();
                $visMap = $gCfg['visible_map'];
                $gLbls  = $gCfg['labels'];
                $groups = array();
                foreach ($gCfg['canonical'] as $cg) {
                    $groups[$cg] = array();
                }
                foreach ($staff as $st) {
                    $rawG = trim((string) ($st['category'] ?? 'Kesekretariatan'));
                    $subG = trim((string) ($st['subtitle'] ?? ''));
                    $g    = in_array($rawG, $gCfg['canonical'], true) ? $rawG : pa_portal_simtepa_infer_group($subG, $rawG);
                    $groups[$g][] = $st;
                }
        ?>
                <div class="pa-str-auto-tree">
                    <?php if (!empty($groups['Pimpinan']) && isset($visMap['Pimpinan'])) : ?>
                        <div class="pa-str-tier">
                            <?php foreach ($groups['Pimpinan'] as $p) : ?>
                                <div class="pa-str-node is-top">
                                    <strong><?php echo esc_html((string) ($p['subtitle'] ?: 'Pimpinan')); ?></strong>
                                    <span><?php echo esc_html((string) ($p['title'] ?? '')); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="pa-str-line"></div>
                    <?php endif; ?>
                    <div class="pa-str-cols">
                        <?php foreach (array('Hakim', 'Kepaniteraan', 'Kesekretariatan', 'Fungsional', 'Pelaksana', 'PPNPN') as $grpName) :
                            if (empty($groups[$grpName]) || !isset($visMap[$grpName])) {
                                continue;
                            }
                        ?>
                            <div class="pa-str-col">
                                <div class="pa-str-list">
                                    <?php foreach ($groups[$grpName] as $m) : ?>
                                        <div class="pa-str-node">
                                            <strong><?php echo esc_html((string) ($m['subtitle'] ?: ($gLbls[$grpName] ?? $grpName))); ?></strong>
                                            <span><?php echo esc_html((string) ($m['title'] ?? '')); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php elseif ($mode === 'image') : ?>
            <?php if ($imgUrl !== '') : ?>
                <figure class="pa-struktur-figure">
                    <a href="<?php echo esc_url($imgUrl); ?>" target="_blank" rel="noopener noreferrer" title="Klik untuk memperbesar bagan di tab baru">
                        <img src="<?php echo esc_url($imgUrl); ?>" alt="<?php echo esc_attr('Bagan Struktur Organisasi ' . $satker); ?>" loading="lazy" decoding="async">
                    </a>
                    <?php if ($caption !== '' || $isDummy) : ?>
                        <figcaption><?php echo esc_html($caption !== '' ? $caption : 'Bagan Struktur Organisasi Standar Pengadilan Agama'); ?></figcaption>
                    <?php endif; ?>
                </figure>
            <?php else : ?>
                <?php echo pa_sinova_default_struktur_html_sample($satker); ?>
            <?php endif; ?>
        <?php endif; ?>
    </section>
    <style id="pa-struktur-css">
        .pa-struktur-wrap{background:#fff;border:1px solid #d5e6dc;border-top:4px solid #056e4f;border-radius:14px;padding:18px;margin:14px 0 24px;box-shadow:0 8px 22px rgba(4,57,39,.06)}
        .pa-struktur-head{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid #e2e8f0}
        .pa-struktur-kicker{display:inline-block;padding:2px 9px;border-radius:999px;background:#ecfdf5;border:1px solid #a7f3d0;color:#056e4f;font-size:11px;font-weight:800;margin-bottom:4px}
        .pa-struktur-head h3{margin:0;color:#043927;font-size:1.15rem;font-weight:800}
        .pa-struktur-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        .pa-struktur-dummy-pill{padding:3px 10px;border-radius:999px;background:#fffbeb;border:1px solid #fcd34d;color:#92400e;font-size:11px;font-weight:800}
        .pa-struktur-btn{display:inline-flex;align-items:center;padding:6px 12px;border-radius:8px;background:#056e4f;color:#fff!important;border:1px solid #C9A227;font-size:12px;font-weight:700;text-decoration:none!important}
        .pa-struktur-figure{margin:0;text-align:center}
        .pa-struktur-figure img{max-width:100%;height:auto;border-radius:10px;border:1px solid #cbd5e1;display:block;margin:0 auto}
        .pa-struktur-figure figcaption{margin-top:8px;font-size:12px;color:#475569;font-style:italic}
        .pa-str-tier{display:flex;justify-content:center;flex-wrap:wrap;gap:12px;margin:8px 0}
        .pa-str-line{width:2px;height:18px;background:#056e4f;margin:0 auto}
        .pa-str-cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-top:12px}
        .pa-str-col{background:#f8fbf9;border:1px solid #d5e6dc;border-radius:10px;padding:12px}
        .pa-str-col h4{margin:0 0 8px;padding-bottom:6px;border-bottom:2px solid #C9A227;color:#056e4f;font-size:13px;font-weight:800;text-transform:uppercase}
        .pa-str-list{display:flex;flex-direction:column;gap:8px}
        .pa-str-node{background:#fff;border:1.5px solid #cbd5e1;border-left:4px solid #056e4f;border-radius:9px;padding:9px 12px;font-size:12.5px}
        .pa-str-node strong{display:block;color:#043927;font-weight:800}
        .pa-str-node span{display:block;color:#475569;font-size:12px;margin-top:2px}
        .pa-str-node.is-top{background:linear-gradient(135deg,#043927,#056e4f);border-color:#C9A227;border-left-width:1.5px;min-width:220px;text-align:center}
        .pa-str-node.is-top strong{color:#E5C158}
        .pa-str-node.is-top span{color:#fff}
        .pa-str-node.is-sub{border-color:#C9A227;background:#fffbeb;text-align:center}
        .pa-org-stage{display:flex;flex-direction:column;gap:12px}
        .pa-org-toolbar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:8px 12px;border-radius:10px;background:#f4faf7;border:1px solid #d5e6dc}
        .pa-org-sync-pill{display:inline-flex;align-items:center;gap:7px;font-size:12px;font-weight:700;color:#043927}
        .pa-org-zoom-ctrls{display:inline-flex;align-items:center;gap:5px}
        .pa-org-zbtn{padding:4px 10px;border-radius:7px;border:1px solid #cbd5e1;background:#fff;color:#043927;font-size:12px;font-weight:700;cursor:pointer}
        .pa-org-zbtn:hover{background:#056e4f;border-color:#056e4f;color:#fff}
        .pa-org-zlbl{min-width:44px;text-align:center;font-size:12px;font-weight:800;color:#475569;font-variant-numeric:tabular-nums}
        .pa-org-scroll{overflow-x:auto;padding:12px 4px 16px;background:radial-gradient(circle at top center,#fdfbf4 0%,#ffffff 65%);border-radius:12px;border:1px solid #e6efea}
        .pa-org-canvas{min-width:860px;padding:8px 14px;display:flex;flex-direction:column;align-items:center}
        .pa-org-top-tier{width:100%;display:flex;align-items:flex-start;justify-content:center;gap:0}
        .pa-org-side{flex:1 1 240px;max-width:290px;min-width:200px}
        .pa-org-center-stack{flex:0 0 280px}
        .pa-org-dotted{flex:0 0 36px;height:2px;margin-top:46px;border-top:2px dashed #64748b}
        .pa-org-stem-down{width:2px;height:26px;background:#475569}
        .pa-org-stem-sm{width:2px;height:18px;background:#64748b;margin:0 auto}
        .pa-org-branches{width:100%;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:26px;padding-top:16px;border-top:2px solid #475569;position:relative}
        .pa-org-branch{display:flex;flex-direction:column;align-items:center}
        .pa-org-branch-head{width:100%;max-width:300px}
        .pa-org-subcols{width:100%;display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;padding-top:12px;border-top:2px solid #94a3b8}
        .pa-org-staff-wrap,.pa-org-func-row{width:100%;margin-top:12px}
        .pa-org-card{background:#ffffff;border:1px solid #d5e6dc;border-radius:11px;overflow:hidden;box-shadow:0 4px 14px rgba(2,44,34,.06);text-align:left}
        .pa-org-card-head{padding:7px 12px;background:#056e4f;border-bottom:2px solid #C9A227;color:#ffffff;font-size:11px;font-weight:800;letter-spacing:.04em;text-align:center}
        .pa-org-card-head.is-subhead{border-top:1px solid #e2e8f0}
        .pa-org-card-body{display:flex;align-items:center;gap:10px;padding:10px 12px}
        .pa-org-mini-list{display:flex;flex-direction:column}
        .pa-org-mini-row{display:flex;align-items:center;gap:10px;padding:8px 11px;border-bottom:1px solid #f1f5f9}
        .pa-org-mini-row:last-child{border-bottom:0}
        .pa-org-av{width:46px;height:56px;border-radius:8px;overflow:hidden;background:#f1f5f9;border:1px solid #cbd5e1;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-weight:800;color:#056e4f;font-size:13px}
        .pa-org-av.is-sm{width:38px;height:46px;border-radius:7px;font-size:11px}
        .pa-org-av img{width:100%;height:100%;object-fit:cover;display:block}
        .pa-org-info{display:flex;flex-direction:column;gap:2px;min-width:0}
        .pa-org-info strong{font-size:12.5px;font-weight:800;color:#0f172a;line-height:1.25;overflow-wrap:anywhere}
        .pa-org-subrole{font-size:11px;font-weight:700;color:#056e4f}
        .pa-org-info small{font-size:11px;color:#64748b;line-height:1.3}
        @media (max-width:860px){
            .pa-org-canvas{min-width:0;padding:4px}
            .pa-org-top-tier{flex-direction:column;align-items:stretch;gap:12px}
            .pa-org-side,.pa-org-center-stack{max-width:100%;flex:1 1 auto}
            .pa-org-dotted,.pa-org-stem-down{display:none}
            .pa-org-branches{grid-template-columns:1fr;border-top:0;padding-top:8px;gap:16px}
        }
        html[data-pa-theme="dark"] .pa-struktur-wrap{background:#182a20;border-color:#355241;color:#e6f4ee}
        html[data-pa-theme="dark"] .pa-struktur-head{border-bottom-color:#2c4637}
        html[data-pa-theme="dark"] .pa-struktur-head h3{color:#E5C158}
        html[data-pa-theme="dark"] .pa-str-col{background:#122018;border-color:#355241}
        html[data-pa-theme="dark"] .pa-str-node{background:#1c3226;border-color:#355241;border-left-color:#C9A227}
        html[data-pa-theme="dark"] .pa-str-node strong{color:#E5C158}
        html[data-pa-theme="dark"] .pa-str-node span,html[data-pa-theme="dark"] .pa-struktur-wrap figcaption{color:#cbd5e1}
        html[data-pa-theme="dark"] .pa-org-toolbar,html[data-pa-theme="dark"] .pa-org-scroll{background:#101f17;border-color:#2c4637}
        html[data-pa-theme="dark"] .pa-org-sync-pill,html[data-pa-theme="dark"] .pa-org-info strong{color:#f1f5f9}
        html[data-pa-theme="dark"] .pa-org-card{background:#182a20;border-color:#355241}
        html[data-pa-theme="dark"] .pa-org-mini-row{border-bottom-color:#264031}
        html[data-pa-theme="dark"] .pa-org-info small{color:#cbd5e1}
        html[data-pa-theme="dark"] .pa-org-subrole{color:#6ee7b7}
        html[data-pa-theme="dark"] .pa-org-zbtn{background:#182a20;border-color:#355241;color:#e6f4ee}
    </style>
    <?php
    return (string) ob_get_clean();
});

// ============================================================================
// 6. KANAL YOUTUBE & PLAYLIST SATKER ([pa_youtube_playlist]) — LITE FACADE
// ============================================================================
add_shortcode('pa_youtube_playlist', static function ($atts = array()): string {
    $a = shortcode_atts(array(
        'source' => '',
        'limit'  => 6,
        'manual' => '',
        'title'  => '',
        'narrow' => '0',
    ), is_array($atts) ? $atts : array(), 'pa_youtube_playlist');

    $isNarrow = ((string) $a['narrow'] === '1');
    $cfg      = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $satker   = trim((string) ($cfg['satker_name'] ?? 'Pengadilan Agama'));
    $secTitle = trim((string) $a['title']) ?: (trim((string) ($cfg['youtube_section_title'] ?? '')) ?: 'Kanal YouTube & Playlist Satker');
    $data     = pa_portal_fetch_youtube_playlist((string) $a['source'], (int) $a['limit'], (string) $a['manual']);
    $items    = $data['items'];
    $chUrl    = (string) ($data['channel_url'] ?? '');

    $adminYtTip = (empty($items) && function_exists('pa_sinova_frontend_admin_tip'))
        ? pa_sinova_frontend_admin_tip('Kanal YouTube belum dihubungkan (saat ini tampil Galeri Panduan Edukasi Layanan). Isi Channel ID, Playlist ID, atau URL YouTube satker pada SINOVA Hub → Identitas Satker → Integrasi & Medsos.', 'settings')
        : '';

    ob_start();
    ?>
    <section class="pa-yt-panel" aria-label="<?php echo esc_attr($secTitle); ?>">
        <div class="pa-yt-head">
            <div>
                <span class="pa-yt-kicker">Kanal Multimedia</span>
                <h3><?php echo esc_html($secTitle); ?><?php echo $adminYtTip; ?></h3>
            </div>
            <?php if ($chUrl !== '') : ?>
                <a class="pa-yt-chbtn" href="<?php echo esc_url($chUrl); ?>" target="_blank" rel="noopener noreferrer">Kunjungi Kanal ↗</a>
            <?php endif; ?>
        </div>

        <?php if (!empty($items)) :
            $first   = $items[0];
            $cnt     = count($items);
            $plMode  = ($cnt <= 1) ? 'single' : (($cnt <= 3 || $isNarrow) ? 'bottom' : 'side');
            $firstHd = !empty($first['thumb_hd']) ? (string) $first['thumb_hd'] : ('https://i.ytimg.com/vi/' . (string) ($first['video_id'] ?? '') . '/maxresdefault.jpg');
            if ($firstHd === '') {
                $firstHd = (string) ($first['thumb_url'] ?? '');
            }
        ?>
            <div class="pa-yt-stage is-<?php echo esc_attr($plMode); ?>">
                <div class="pa-yt-main-col">
                    <div class="pa-yt-player" data-yt-player data-yt-id="<?php echo esc_attr($first['video_id']); ?>" data-yt-title="<?php echo esc_attr($first['title']); ?>">
                        <img class="pa-yt-poster" src="<?php echo esc_url($firstHd ?: $first['thumb_url']); ?>" data-yt-fb="<?php echo esc_attr($first['thumb_url']); ?>" alt="<?php echo esc_attr($first['title']); ?>" width="640" height="360" loading="lazy" decoding="async">
                        <button type="button" class="pa-yt-play" data-yt-trigger aria-label="<?php echo esc_attr('Putar video: ' . $first['title']); ?>">
                            <span class="pa-yt-play-ico" aria-hidden="true">▶</span>
                        </button>
                        <div class="pa-yt-nowcap">
                            <span class="pa-yt-nowtag">DIPUTAR</span>
                            <strong data-yt-active-title><?php echo esc_html($first['title']); ?></strong>
                        </div>
                    </div>
                    <?php if ($plMode === 'side') : ?>
                        <div class="pa-yt-meta-card" data-yt-total="<?php echo (int) $cnt; ?>">
                            <div class="pa-yt-meta-top">
                                <span class="pa-yt-meta-badge" data-yt-meta-step><?php echo esc_html(sprintf('VIDEO 01 / %02d · KANAL RESMI', $cnt)); ?></span>
                                <strong class="pa-yt-meta-title" data-yt-meta-title><?php echo esc_html($first['title']); ?></strong>
                                <p class="pa-yt-meta-desc">Publikasi video edukasi hukum, inovasi layanan, dan dokumentasi kegiatan resmi <?php echo esc_html($satker); ?>.</p>
                            </div>
                            <div class="pa-yt-meta-actions">
                                <a class="pa-yt-watch-btn" data-yt-watch-link href="<?php echo esc_url('https://www.youtube.com/watch?v=' . $first['video_id']); ?>" target="_blank" rel="noopener noreferrer">Tonton di YouTube ↗</a>
                                <?php if ($chUrl !== '') : ?>
                                    <a class="pa-yt-sub-link" href="<?php echo esc_url($chUrl); ?>" target="_blank" rel="noopener noreferrer">Kanal Resmi →</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($cnt > 1) : ?>
                    <div class="pa-yt-playlist is-<?php echo esc_attr($plMode); ?>" role="group" aria-label="Daftar Playlist Video <?php echo esc_attr($satker); ?>">
                        <div class="pa-yt-pl-bar">
                            <span>Playlist Video (<?php echo (int) $cnt; ?>)</span>
                            <span>Klik untuk memutar</span>
                        </div>
                        <div class="pa-yt-list">
                            <?php foreach ($items as $idx => $it) : ?>
                                <button type="button"
                                        class="pa-yt-item<?php echo $idx === 0 ? ' is-active' : ''; ?>"
                                        data-yt-select="<?php echo esc_attr($it['video_id']); ?>"
                                        data-yt-item-title="<?php echo esc_attr($it['title']); ?>"
                                        data-yt-thumb="<?php echo esc_attr($it['thumb_url']); ?>"
                                        aria-pressed="<?php echo $idx === 0 ? 'true' : 'false'; ?>">
                                    <span class="pa-yt-num" aria-hidden="true"><?php echo esc_html(str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT)); ?></span>
                                    <span class="pa-yt-imeta">
                                        <strong><?php echo esc_html($it['title']); ?></strong>
                                        <?php if (!empty($it['date_label'])) : ?><small><?php echo esc_html($it['date_label']); ?></small><?php endif; ?>
                                    </span>
                                    <span class="pa-yt-state" aria-hidden="true">▶</span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php else :
            $eduItems = array();
            if (function_exists('pa_sinova_flyer_catalog') && function_exists('pa_sinova_asset_url')) {
                foreach (pa_sinova_flyer_catalog() as $fl) {
                    $tSlug      = (string) ($fl['target_slug'] ?? 'prosedur-berperkara');
                    $targetLink = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url($tSlug) : home_url('/' . $tSlug . '/');
                    $eduItems[] = array(
                        'title' => (string) ($fl['title'] ?? 'Panduan Layanan'),
                        'desc'  => (string) ($fl['caption'] ?? 'Panduan layanan informasi resmi peradilan untuk masyarakat pencari keadilan.'),
                        'img'   => pa_sinova_asset_url((string) ($fl['file'] ?? 'flyer-alur-berperkara.svg')),
                        'url'   => $targetLink,
                    );
                }
            }
            if (empty($eduItems)) {
                $fallbackAsset = function_exists('pa_sinova_asset_url') ? pa_sinova_asset_url('flyer-alur-berperkara.svg') : '';
                $eduItems[]    = array(
                    'title' => 'Alur Pendaftaran & Berperkara Resmi',
                    'desc'  => 'Panduan lengkap pendaftaran e-Court, pembayaran panjar resmi, dan jadwal persidangan.',
                    'img'   => $fallbackAsset,
                    'url'   => function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('prosedur-berperkara') : home_url('/prosedur-berperkara/'),
                );
            }
            $firstEdu = $eduItems[0];
            $eduCnt   = count($eduItems);
            $eduMode  = ($eduCnt <= 1) ? 'single' : (($eduCnt <= 3 || $isNarrow) ? 'bottom' : 'side');
        ?>
            <div class="pa-yt-stage is-<?php echo esc_attr($eduMode); ?>">
                <div class="pa-yt-player pa-yt-edu-stage" data-edu-player>
                    <?php if ($firstEdu['img'] !== '') : ?>
                        <img class="pa-yt-poster" data-edu-img src="<?php echo esc_url($firstEdu['img']); ?>" alt="<?php echo esc_attr($firstEdu['title']); ?>" width="640" height="360" loading="lazy" decoding="async">
                    <?php endif; ?>
                    <div class="pa-yt-nowcap pa-yt-educap">
                        <span class="pa-yt-nowtag">PANDUAN LAYANAN</span>
                        <strong data-edu-active-title><?php echo esc_html($firstEdu['title']); ?></strong>
                        <a class="pa-yt-edubtn" data-edu-link href="<?php echo esc_url($firstEdu['url']); ?>">Buka Panduan →</a>
                    </div>
                </div>

                <?php if ($eduCnt > 1) : ?>
                    <div class="pa-yt-playlist is-<?php echo esc_attr($eduMode); ?>" role="group" aria-label="Galeri Edukasi Layanan <?php echo esc_attr($satker); ?>">
                        <div class="pa-yt-pl-bar">
                            <span>Panduan Publik (<?php echo (int) $eduCnt; ?>)</span>
                            <span>Pilih topik</span>
                        </div>
                        <div class="pa-yt-list">
                            <?php foreach ($eduItems as $eIdx => $eIt) : ?>
                                <button type="button"
                                        class="pa-yt-item<?php echo $eIdx === 0 ? ' is-active' : ''; ?>"
                                        data-edu-select="<?php echo (int) $eIdx; ?>"
                                        data-edu-item-title="<?php echo esc_attr($eIt['title']); ?>"
                                        data-edu-item-img="<?php echo esc_url($eIt['img']); ?>"
                                        data-edu-item-url="<?php echo esc_url($eIt['url']); ?>"
                                        aria-pressed="<?php echo $eIdx === 0 ? 'true' : 'false'; ?>">
                                    <span class="pa-yt-num" aria-hidden="true"><?php echo esc_html(str_pad((string) ($eIdx + 1), 2, '0', STR_PAD_LEFT)); ?></span>
                                    <span class="pa-yt-imeta">
                                        <strong><?php echo esc_html($eIt['title']); ?></strong>
                                        <small>Panduan layanan publik</small>
                                    </span>
                                    <span class="pa-yt-state" aria-hidden="true">▶</span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php
    return (string) ob_get_clean();
});

// ============================================================================
// 5. IMPOR EXCEL JADWAL SIDANG & LAPORAN KEADAAN PERKARA (LIPA 1) / STATISTIK (v3.1.2)
// ============================================================================

/**
 * Konversi huruf kolom spreadsheet (A, B, ..., AA) ke indeks 0-based.
 */
function pa_portal_excel_col_to_index(string $letters): int {
    $letters = strtoupper(preg_replace('/[^A-Z]/i', '', $letters));
    if ($letters === '') {
        return 0;
    }
    $idx = 0;
    $len = strlen($letters);
    for ($i = 0; $i < $len; $i++) {
        $idx = ($idx * 26) + (ord($letters[$i]) - 64);
    }
    return max(0, $idx - 1);
}

/**
 * Konversi tanggal Excel serial atau string tanggal Indonesia/ISO ke format YYYY-MM-DD.
 */
function pa_portal_excel_serial_to_ymd($raw, bool $fallbackToday = false): string {
    $s = trim(preg_replace('/\s+/', ' ', (string) $raw));
    if ($s === '') {
        return $fallbackToday ? wp_date('Y-m-d') : '';
    }
    if (is_numeric($s)) {
        $num = (float) $s;
        if ($num >= 25569 && $num <= 90000) {
            $ts = (int) round(($num - 25569) * 86400);
            return gmdate('Y-m-d', $ts);
        }
    }
    if (preg_match('/^(20\d{2}|19\d{2})[-\/.](\d{1,2})[-\/.](\d{1,2})(?:\b|\s|$)/', $s, $m)) {
        $y = (int) $m[1];
        $mon = (int) $m[2];
        $d = (int) $m[3];
        if (checkdate($mon, $d, $y)) {
            return sprintf('%04d-%02d-%02d', $y, $mon, $d);
        }
    }
    if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](20\d{2}|19\d{2})(?:\b|\s|$)/', $s, $m)) {
        $d = (int) $m[1];
        $mon = (int) $m[2];
        $y = (int) $m[3];
        if (checkdate($mon, $d, $y)) {
            return sprintf('%04d-%02d-%02d', $y, $mon, $d);
        }
    }
    $months = array(
        'jan' => 1, 'januari' => 1, 'january' => 1,
        'feb' => 2, 'februari' => 2, 'pebruari' => 2, 'february' => 2,
        'mar' => 3, 'maret' => 3, 'march' => 3,
        'apr' => 4, 'april' => 4,
        'mei' => 5, 'may' => 5,
        'jun' => 6, 'juni' => 6, 'june' => 6,
        'jul' => 7, 'juli' => 7, 'july' => 7,
        'agu' => 8, 'agt' => 8, 'ags' => 8, 'agustus' => 8, 'aug' => 8, 'august' => 8,
        'sep' => 9, 'sept' => 9, 'september' => 9,
        'okt' => 10, 'oktober' => 10, 'oct' => 10, 'october' => 10,
        'nov' => 11, 'nop' => 11, 'november' => 11, 'nopember' => 11,
        'des' => 12, 'desember' => 12, 'dec' => 12, 'december' => 12,
    );
    if (preg_match('/\b(\d{1,2})\s+([A-Za-z]{3,12})\.?\s+(20\d{2}|19\d{2})\b/', $s, $m)) {
        $mk = strtolower($m[2]);
        if (isset($months[$mk]) && checkdate($months[$mk], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], $months[$mk], (int) $m[1]);
        }
    }
    return $fallbackToday ? wp_date('Y-m-d') : '';
}

/**
 * Baca isi entry ZIP dengan batas ukuran tak terkompresi agar aman dari zip bomb.
 */
function pa_portal_zip_read_safe(ZipArchive $zip, string $entryName, int $maxBytes = 8388608): string {
    $stat = $zip->statName($entryName);
    if (!is_array($stat)) {
        return '';
    }
    if ((int) ($stat['size'] ?? 0) > $maxBytes) {
        return '';
    }
    $raw = $zip->getFromName($entryName);
    return is_string($raw) ? $raw : '';
}

/**
 * Baca sheet dari berkas Excel .xlsx (OOXML) secara native tanpa library eksternal.
 */
function pa_portal_read_xlsx_rows(string $filePath, array $preferredSheets = array()): array {
    if (!class_exists('ZipArchive') || !function_exists('simplexml_load_string')) {
        return array('ok' => false, 'sheet' => '', 'rows' => array(), 'message' => 'Ekstensi PHP ZipArchive / SimpleXML diperlukan untuk membaca berkas .xlsx.');
    }
    $zip = new ZipArchive();
    if ($zip->open($filePath) !== true) {
        return array('ok' => false, 'sheet' => '', 'rows' => array(), 'message' => 'Berkas .xlsx tidak dapat dibuka atau rusak.');
    }

    $mainNs = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $relNs  = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    $sharedStrings = array();
    $ssXmlStr      = pa_portal_zip_read_safe($zip, 'xl/sharedStrings.xml');
    if ($ssXmlStr !== '') {
        $prevErr = libxml_use_internal_errors(true);
        $ssXml   = simplexml_load_string($ssXmlStr, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErr);
        if ($ssXml instanceof SimpleXMLElement) {
            $siList = $ssXml->children($mainNs)->si;
            if (!$siList || count($siList) === 0) {
                $siList = $ssXml->si;
            }
            foreach ($siList as $si) {
                $txt     = '';
                $tDirect = $si->children($mainNs)->t;
                if ($tDirect && count($tDirect) > 0) {
                    foreach ($tDirect as $tNode) {
                        $txt .= (string) $tNode;
                    }
                } else {
                    $rRuns = $si->children($mainNs)->r;
                    if ($rRuns && count($rRuns) > 0) {
                        foreach ($rRuns as $rRun) {
                            $rT = $rRun->children($mainNs)->t;
                            if ($rT) {
                                foreach ($rT as $tNode) {
                                    $txt .= (string) $tNode;
                                }
                            }
                        }
                    } else {
                        $txt = (string) $si;
                    }
                }
                $sharedStrings[] = $txt;
            }
        }
    }

    $relsMap = array();
    $relsStr = pa_portal_zip_read_safe($zip, 'xl/_rels/workbook.xml.rels');
    if ($relsStr !== '') {
        $prevErr = libxml_use_internal_errors(true);
        $relsXml = simplexml_load_string($relsStr, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErr);
        if ($relsXml instanceof SimpleXMLElement) {
            foreach ($relsXml->children() as $rel) {
                $attrs = $rel->attributes();
                $id    = (string) ($attrs['Id'] ?? '');
                $tgt   = ltrim((string) ($attrs['Target'] ?? ''), '/');
                if ($id !== '' && $tgt !== '') {
                    if (stripos($tgt, 'xl/') !== 0) {
                        $tgt = 'xl/' . $tgt;
                    }
                    $relsMap[$id] = $tgt;
                }
            }
        }
    }

    $sheetsMeta = array();
    $wbStr      = pa_portal_zip_read_safe($zip, 'xl/workbook.xml');
    if ($wbStr !== '') {
        $prevErr = libxml_use_internal_errors(true);
        $wbXml   = simplexml_load_string($wbStr, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErr);
        if ($wbXml instanceof SimpleXMLElement) {
            $sheetsParent = $wbXml->children($mainNs)->sheets;
            $sheetNodes   = $sheetsParent ? $sheetsParent->children($mainNs)->sheet : array();
            if (!$sheetNodes || count($sheetNodes) === 0) {
                $sheetNodes = $wbXml->sheets->sheet ?? array();
            }
            $seq = 1;
            foreach ($sheetNodes as $sh) {
                $attrs  = $sh->attributes();
                $rAttrs = $sh->attributes($relNs);
                $shName = (string) ($attrs['name'] ?? ('Sheet' . $seq));
                $rId    = (string) ($rAttrs['id'] ?? ($attrs['id'] ?? ''));
                $shPath = ($rId !== '' && isset($relsMap[$rId])) ? $relsMap[$rId] : ('xl/worksheets/sheet' . $seq . '.xml');
                $sheetsMeta[] = array('name' => $shName, 'path' => $shPath);
                $seq++;
            }
        }
    }
    if (empty($sheetsMeta)) {
        $sheetsMeta[] = array('name' => 'Sheet1', 'path' => 'xl/worksheets/sheet1.xml');
    }

    $chosen = $sheetsMeta[0];
    if (!empty($preferredSheets)) {
        $prefLower = array_map('strtolower', $preferredSheets);
        foreach ($sheetsMeta as $sm) {
            $nm = strtolower(trim($sm['name']));
            if (in_array($nm, $prefLower, true)) {
                $chosen = $sm;
                break;
            }
        }
        if ($chosen === $sheetsMeta[0]) {
            foreach ($sheetsMeta as $sm) {
                $nm = strtolower(trim($sm['name']));
                foreach ($prefLower as $pf) {
                    if ($pf !== '' && strpos($nm, $pf) !== false) {
                        $chosen = $sm;
                        break 2;
                    }
                }
            }
        }
    }

    $sheetXmlStr = pa_portal_zip_read_safe($zip, $chosen['path']);
    $zip->close();
    if ($sheetXmlStr === '') {
        return array('ok' => false, 'sheet' => $chosen['name'], 'rows' => array(), 'message' => 'Data worksheet tidak ditemukan di dalam berkas .xlsx.');
    }

    $prevErr  = libxml_use_internal_errors(true);
    $sheetXml = simplexml_load_string($sheetXmlStr, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();
    libxml_use_internal_errors($prevErr);
    if (!($sheetXml instanceof SimpleXMLElement)) {
        return array('ok' => false, 'sheet' => $chosen['name'], 'rows' => array(), 'message' => 'Struktur XML worksheet .xlsx tidak dapat diurai.');
    }

    $sheetData = $sheetXml->children($mainNs)->sheetData;
    $rowNodes  = $sheetData ? $sheetData->children($mainNs)->row : ($sheetXml->sheetData->row ?? array());
    $rows      = array();
    foreach ($rowNodes as $rNode) {
        $rowArr = array();
        $maxCol = -1;
        $cNodes = $rNode->children($mainNs)->c;
        if (!$cNodes || count($cNodes) === 0) {
            $cNodes = $rNode->c ?? array();
        }
        foreach ($cNodes as $cNode) {
            $cAttrs = $cNode->attributes();
            $ref    = (string) ($cAttrs['r'] ?? '');
            $type   = (string) ($cAttrs['t'] ?? '');
            $colIdx = ($ref !== '' && preg_match('/^([A-Za-z]+)\d+$/', $ref, $rm))
                ? pa_portal_excel_col_to_index($rm[1])
                : ($maxCol + 1);
            $val   = '';
            $vNode = $cNode->children($mainNs)->v;
            if ($type === 's' && $vNode !== null && (string) $vNode !== '') {
                $sIdx = (int) (string) $vNode;
                $val  = $sharedStrings[$sIdx] ?? '';
            } elseif ($type === 'inlineStr') {
                $isNode = $cNode->children($mainNs)->is;
                if ($isNode) {
                    $tDirect = $isNode->children($mainNs)->t;
                    if ($tDirect && count($tDirect) > 0) {
                        foreach ($tDirect as $tPart) {
                            $val .= (string) $tPart;
                        }
                    } else {
                        foreach ($isNode->children($mainNs)->r as $rRun) {
                            foreach ($rRun->children($mainNs)->t as $tPart) {
                                $val .= (string) $tPart;
                            }
                        }
                    }
                }
            } elseif ($type === 'b') {
                $val = ((string) $vNode === '1') ? 'YA' : 'TIDAK';
            } elseif ($vNode !== null && (string) $vNode !== '') {
                $val = (string) $vNode;
            }
            while ($maxCol + 1 < $colIdx) {
                $maxCol++;
                $rowArr[$maxCol] = '';
            }
            $rowArr[$colIdx] = trim(preg_replace('/\s+/', ' ', $val));
            $maxCol          = max($maxCol, $colIdx);
        }
        if (!empty($rowArr) && implode('', $rowArr) !== '') {
            ksort($rowArr);
            $rows[] = array_values($rowArr);
        }
    }

    return array('ok' => true, 'sheet' => $chosen['name'], 'rows' => $rows, 'message' => '');
}

/**
 * Baca tabel HTML ekspor Excel SIPP (.xls berbasis HTML table), aman tanpa ext-dom.
 */
function pa_portal_read_html_xls_rows(string $rawHtml): array {
    $tables = pa_portal_extract_html_tables($rawHtml, true);
    if (empty($tables)) {
        return array('ok' => false, 'sheet' => 'HTML', 'rows' => array(), 'message' => 'Tabel data tidak ditemukan pada berkas .xls.');
    }

    $bestTbl = $tables[0];
    $bestCnt = count($bestTbl);
    foreach ($tables as $tblRows) {
        $cnt = count($tblRows);
        if ($cnt > $bestCnt) {
            $bestCnt = $cnt;
            $bestTbl = $tblRows;
        }
    }

    $rows = array();
    foreach ($bestTbl as $trRow) {
        $row        = array();
        $hasContent = false;
        foreach ((array) ($trRow['cells'] ?? array()) as $cObj) {
            $txt = (string) ($cObj['text'] ?? '');
            if ($txt !== '') {
                $hasContent = true;
            }
            $row[] = $txt;
        }
        if ($hasContent) {
            $rows[] = $row;
        }
    }

    return array('ok' => true, 'sheet' => 'HTML Table', 'rows' => $rows, 'message' => '');
}

/**
 * Baca berkas CSV (otomatis mendeteksi pemisah koma, titik koma, atau tab).
 */
function pa_portal_read_csv_rows(string $rawCsv): array {
    $clean = preg_replace('/^\xEF\xBB\xBF/', '', $rawCsv);
    $lines = preg_split("/\r\n|\n|\r/", trim((string) $clean)) ?: array();
    if (empty($lines)) {
        return array('ok' => false, 'sheet' => 'CSV', 'rows' => array(), 'message' => 'Berkas CSV kosong.');
    }
    $first = '';
    foreach ($lines as $ln) {
        if (trim($ln) !== '') {
            $first = $ln;
            break;
        }
    }
    $delim = ',';
    if (substr_count($first, ';') > substr_count($first, ',')) {
        $delim = ';';
    } elseif (substr_count($first, "\t") > substr_count($first, ',') && substr_count($first, "\t") > substr_count($first, ';')) {
        $delim = "\t";
    }
    $fp = fopen('php://temp', 'r+');
    if ($fp === false) {
        return array('ok' => false, 'sheet' => 'CSV', 'rows' => array(), 'message' => 'Gagal membuka buffer CSV.');
    }
    fwrite($fp, (string) $clean);
    rewind($fp);
    $rows = array();
    while (($cols = fgetcsv($fp, 0, $delim)) !== false) {
        $trimmed = array_map(static function ($v): string {
            return trim((string) $v);
        }, $cols);
        if (implode('', $trimmed) !== '') {
            $rows[] = $trimmed;
        }
    }
    fclose($fp);
    return array('ok' => true, 'sheet' => 'CSV', 'rows' => $rows, 'message' => '');
}

/**
 * Deteksi dan baca berkas spreadsheet (.xlsx, .xls HTML SIPP, atau .csv) secara aman.
 */
function pa_portal_read_spreadsheet_rows(string $filePath, string $origFilename, array $preferredSheets = array(), int $maxBytes = 12582912): array {
    if (!is_file($filePath) || !is_readable($filePath)) {
        return array('ok' => false, 'sheet' => '', 'rows' => array(), 'message' => 'Berkas unggahan tidak ditemukan.');
    }
    $size = (int) filesize($filePath);
    if ($size <= 0) {
        return array('ok' => false, 'sheet' => '', 'rows' => array(), 'message' => 'Berkas unggahan kosong.');
    }
    if ($maxBytes < 5242880) {
        $maxBytes = 5242880;
    }
    if ($size > $maxBytes) {
        return array('ok' => false, 'sheet' => '', 'rows' => array(), 'message' => 'Ukuran berkas maksimal ' . (int) round($maxBytes / 1048576) . ' MB.');
    }

    $fh   = fopen($filePath, 'rb');
    $head = $fh ? (string) fread($fh, 512) : '';
    if ($fh) {
        fclose($fh);
    }

    if (strncmp($head, "PK\x03\x04", 4) === 0) {
        return pa_portal_read_xlsx_rows($filePath, $preferredSheets);
    }
    if (strncmp($head, "\xD0\xCF\x11\xE0", 4) === 0) {
        return array(
            'ok'      => false,
            'sheet'   => '',
            'rows'    => array(),
            'message' => 'Berkas berformat Excel biner lama (.xls 97-2003). Simpan ulang (Save As) sebagai .xlsx atau .csv di Microsoft Excel / LibreOffice, atau gunakan ekspor Cetak Excel langsung dari SIPP.',
        );
    }

    $raw = (string) file_get_contents($filePath);
    if (stripos($head, '<html') !== false || stripos($head, '<table') !== false || stripos($head, '<!doctype') !== false || stripos($raw, '<table') !== false) {
        return pa_portal_read_html_xls_rows($raw);
    }

    $ext = strtolower(pathinfo($origFilename, PATHINFO_EXTENSION));
    if ($ext === 'xlsx') {
        return array('ok' => false, 'sheet' => '', 'rows' => array(), 'message' => 'Berkas .xlsx tidak valid atau bukan arsip OOXML.');
    }
    return pa_portal_read_csv_rows($raw);
}

/**
 * Susun berkas .xlsx multi-sheet ringan tanpa dependensi eksternal untuk unduhan template admin.
 */
function pa_portal_build_simple_xlsx(array $sheets): string {
    if (!class_exists('ZipArchive') || empty($sheets)) {
        return '';
    }
    $tmp = tempnam(sys_get_temp_dir(), 'paxlsx_');
    if ($tmp === false) {
        return '';
    }
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
        @unlink($tmp);
        return '';
    }

    $xmlEsc = static function (string $s): string {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    };
    $colName = static function (int $idx): string {
        $n   = $idx + 1;
        $out = '';
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $out = chr(65 + $rem) . $out;
            $n   = (int) (($n - 1) / 26);
        }
        return $out;
    };

    $overrideXml = '';
    $wbSheetsXml = '';
    $wbRelsXml   = '';
    $sIdx        = 1;

    foreach ($sheets as $rawName => $rows) {
        $safeName     = preg_replace('/[\\\\\/\?\*\[\]:]+/', ' ', (string) $rawName);
        $safeName     = mb_substr(trim((string) $safeName) ?: ('Sheet' . $sIdx), 0, 31, 'UTF-8');
        $overrideXml .= '<Override PartName="/xl/worksheets/sheet' . $sIdx . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $wbSheetsXml .= '<sheet name="' . $xmlEsc($safeName) . '" sheetId="' . $sIdx . '" r:id="rId' . $sIdx . '"/>';
        $wbRelsXml   .= '<Relationship Id="rId' . $sIdx . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $sIdx . '.xml"/>';

        $wsBody = '';
        $rNum   = 1;
        foreach ((array) $rows as $row) {
            $wsBody .= '<row r="' . $rNum . '">';
            $cNum    = 0;
            foreach ((array) $row as $cellVal) {
                $safeVal = function_exists('pa_sinova_csv_safe_cell') ? pa_sinova_csv_safe_cell((string) $cellVal) : (string) $cellVal;
                $ref     = $colName($cNum) . $rNum;
                $style   = ($rNum === 1) ? ' s="1"' : '';
                $wsBody .= '<c r="' . $ref . '" t="inlineStr"' . $style . '><is><t>' . $xmlEsc($safeVal) . '</t></is></c>';
                $cNum++;
            }
            $wsBody .= '</row>';
            $rNum++;
        }

        $wsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>' . $wsBody . '</sheetData>'
            . '</worksheet>';
        $zip->addFromString('xl/worksheets/sheet' . $sIdx . '.xml', $wsXml);
        $sIdx++;
    }

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . $overrideXml
        . '</Types>';

    $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $wbXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets>' . $wbSheetsXml . '</sheets>'
        . '</workbook>';

    $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . $wbRelsXml
        . '<Relationship Id="rId' . $sIdx . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
        . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF056E4F"/><bgColor indexed="64"/></patternFill></fill></fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
        . '</styleSheet>';

    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rootRels);
    $zip->addFromString('xl/workbook.xml', $wbXml);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
    $zip->addFromString('xl/styles.xml', $stylesXml);
    $zip->close();

    $bytes = (string) @file_get_contents($tmp);
    @unlink($tmp);
    return $bytes;
}

/**
 * Urai baris Excel/CSV menjadi daftar jadwal sidang siap simpan.
 */
function pa_portal_parse_jadwal_spreadsheet(array $rows, string $defaultJam = '', string $tzZone = '', int $limit = 300): array {
    $tzZone     = $tzZone !== '' ? strtoupper(trim($tzZone)) : (function_exists('pa_sinova_timezone_info') ? (string) (pa_sinova_timezone_info()['zone'] ?? 'WIB') : 'WIB');
    $defaultJam = trim($defaultJam) !== '' ? sanitize_text_field($defaultJam) : ('09.00 ' . $tzZone);
    if (stripos($defaultJam, 'WI') === false && preg_match('/\d/', $defaultJam)) {
        $defaultJam .= ' ' . $tzZone;
    }

    if (empty($rows)) {
        return array('status' => 'error', 'items' => array(), 'dates' => array(), 'skipped' => 0, 'message' => 'Tabel jadwal kosong.');
    }

    $headerIdx = -1;
    $colMap    = array();
    for ($ri = 0; $ri < min(12, count($rows)); $ri++) {
        $r = $rows[$ri];
        if (!is_array($r) || count($r) < 2) {
            continue;
        }
        $tmpMap = array();
        foreach ($r as $ci => $cell) {
            $h = strtolower(trim(preg_replace('/\s+/', ' ', (string) $cell)));
            if ($h === '') {
                continue;
            }
            if (!isset($tmpMap['nomor']) && preg_match('/^(?:no\.?\s*perkara|nomor\s*perkara|no_perkara|perkara)$/', $h)) {
                $tmpMap['nomor'] = (int) $ci;
            } elseif (!isset($tmpMap['tanggal']) && preg_match('/^(?:tanggal(?:\s*sidang)?|tgl(?:\s*sidang)?|hari\/?tanggal)$/', $h)) {
                $tmpMap['tanggal'] = (int) $ci;
            } elseif (!isset($tmpMap['agenda']) && preg_match('/^(?:agenda(?:\s*sidang)?|acara|tahapan)$/', $h)) {
                $tmpMap['agenda'] = (int) $ci;
            } elseif (!isset($tmpMap['ruang']) && preg_match('/^(?:ruang(?:\s*sidang)?|ruangan)$/', $h)) {
                $tmpMap['ruang'] = (int) $ci;
            } elseif (!isset($tmpMap['jam']) && preg_match('/^(?:jam(?:\s*sidang)?|waktu|pukul)$/', $h)) {
                $tmpMap['jam'] = (int) $ci;
            } elseif (!isset($tmpMap['catatan']) && preg_match('/^(?:keterangan|catatan|sidang\s*keliling)$/', $h)) {
                $tmpMap['catatan'] = (int) $ci;
            }
        }
        if (isset($tmpMap['nomor']) && (isset($tmpMap['agenda']) || isset($tmpMap['ruang']) || isset($tmpMap['tanggal']))) {
            $headerIdx = $ri;
            $colMap    = $tmpMap;
            break;
        }
    }

    if ($headerIdx < 0) {
        return array(
            'status'  => 'error',
            'items'   => array(),
            'dates'   => array(),
            'skipped' => 0,
            'message' => 'Kolom header wajib ("Nomor Perkara" bersama "Tanggal", "Agenda Sidang", atau "Ruang") tidak ditemukan pada berkas.',
        );
    }

    $items   = array();
    $dates   = array();
    $seen    = array();
    $skipped = 0;

    for ($ri = $headerIdx + 1; $ri < count($rows); $ri++) {
        $r = $rows[$ri];
        if (!is_array($r)) {
            continue;
        }
        $nomor = sanitize_text_field((string) ($r[$colMap['nomor']] ?? ''));
        if ($nomor === '' || preg_match('/^(?:nomor\s*perkara|no\.?\s*perkara)$/i', $nomor)) {
            $skipped++;
            continue;
        }
        $rawDate   = isset($colMap['tanggal']) ? (string) ($r[$colMap['tanggal']] ?? '') : '';
        $eventDate = pa_portal_excel_serial_to_ymd($rawDate, true);
        $agenda    = isset($colMap['agenda']) ? sanitize_text_field((string) ($r[$colMap['agenda']] ?? '')) : '';
        $ruang     = isset($colMap['ruang']) ? sanitize_text_field((string) ($r[$colMap['ruang']] ?? '')) : '';
        $jam       = isset($colMap['jam']) ? sanitize_text_field((string) ($r[$colMap['jam']] ?? '')) : '';
        $catatan   = isset($colMap['catatan']) ? sanitize_text_field((string) ($r[$colMap['catatan']] ?? '')) : '';

        if ($agenda === '') {
            $agenda = 'Persidangan';
        }
        if ($ruang === '') {
            $ruang = 'Ruang Sidang';
        }
        if ($jam === '') {
            $jam = $defaultJam;
        } elseif (stripos($jam, 'WI') === false && preg_match('/^\d{1,2}[:.]\d{2}$/', $jam)) {
            $jam .= ' ' . $tzZone;
        }
        if ($catatan !== '' && stripos($catatan, 'ya') === 0 && stripos($agenda, 'keliling') === false) {
            $agenda .= ' · Sidang Keliling';
        }

        $dk = strtolower($eventDate . '|' . $nomor);
        if (isset($seen[$dk])) {
            $skipped++;
            continue;
        }
        $seen[$dk]         = true;
        $dates[$eventDate] = true;
        $items[]           = array(
            'title'      => mb_substr($nomor, 0, 220, 'UTF-8'),
            'subtitle'   => mb_substr($agenda, 0, 220, 'UTF-8'),
            'category'   => mb_substr($ruang, 0, 80, 'UTF-8'),
            'event_date' => $eventDate,
            'jam'        => $jam,
            'catatan'    => $catatan,
        );
        if (count($items) >= $limit) {
            break;
        }
    }

    if (empty($items)) {
        return array('status' => 'error', 'items' => array(), 'dates' => array(), 'skipped' => $skipped, 'message' => 'Tidak ada baris jadwal sidang valid yang dapat diimpor.');
    }

    $dateList = array_keys($dates);
    sort($dateList);
    return array(
        'status'  => 'ok',
        'items'   => $items,
        'dates'   => $dateList,
        'skipped' => $skipped,
        'message' => sprintf('Berhasil membaca %d jadwal sidang (%d tanggal).', count($items), count($dateList)),
    );
}

/**
 * Simpan jadwal sidang hasil impor Excel ke tabel pa_portal_records.
 */
function pa_portal_upsert_jadwal_excel(array $items, string $replaceMode = 'by_date'): array {
    pa_portal_records_ensure_table();
    global $wpdb;
    $rTable   = pa_portal_records_table();
    $nowSql   = current_time('mysql');
    $mode     = in_array($replaceMode, array('by_date', 'replace_all', 'append'), true) ? $replaceMode : 'by_date';
    $tzZone   = function_exists('pa_sinova_timezone_info') ? (string) (pa_sinova_timezone_info()['zone'] ?? 'WIB') : 'WIB';
    $replaced = 0;

    $dateSet = array();
    foreach ($items as $it) {
        if (!empty($it['event_date'])) {
            $dateSet[(string) $it['event_date']] = true;
        }
    }
    $dates = array_keys($dateSet);
    sort($dates);

    if ($mode === 'replace_all') {
        $res      = $wpdb->query("DELETE FROM `{$rTable}` WHERE record_type = 'jadwal'");
        $replaced = is_numeric($res) ? (int) $res : 0;
    } elseif ($mode === 'by_date' && !empty($dates)) {
        $placeholders = implode(',', array_fill(0, count($dates), '%s'));
        $res          = $wpdb->query($wpdb->prepare(
            "DELETE FROM `{$rTable}` WHERE record_type = 'jadwal' AND (event_date IN ({$placeholders}) OR title LIKE '%/PA.Cth%')",
            ...$dates
        ));
        $replaced = is_numeric($res) ? (int) $res : 0;
    }

    $existingKeys = array();
    if ($mode === 'append') {
        $existing = $wpdb->get_results("SELECT title, event_date FROM `{$rTable}` WHERE record_type = 'jadwal'", ARRAY_A);
        if (is_array($existing)) {
            foreach ($existing as $ex) {
                $existingKeys[strtolower(((string) ($ex['event_date'] ?? '')) . '|' . ((string) ($ex['title'] ?? '')))] = true;
            }
        }
    }

    $inserted = 0;
    $sort     = 1;
    foreach ($items as $it) {
        $dk = strtolower(((string) ($it['event_date'] ?? '')) . '|' . ((string) ($it['title'] ?? '')));
        if ($mode === 'append' && isset($existingKeys[$dk])) {
            continue;
        }
        $meta = array(
            'jam'    => (string) ($it['jam'] ?? ('09.00 ' . $tzZone)),
            'source' => 'excel_import',
        );
        if (!empty($it['catatan'])) {
            $meta['catatan'] = (string) $it['catatan'];
        }
        $ok = $wpdb->insert($rTable, array(
            'record_type' => 'jadwal',
            'title'       => (string) $it['title'],
            'subtitle'    => (string) $it['subtitle'],
            'category'    => (string) $it['category'],
            'event_date'  => (string) $it['event_date'],
            'meta_json'   => wp_json_encode($meta) ?: '{}',
            'sort_order'  => $sort++,
            'status'      => 'published',
            'updated_at'  => $nowSql,
        ));
        if ($ok) {
            $inserted++;
        }
    }

    if (function_exists('pa_home_page_cache_mark_stale')) {
        pa_home_page_cache_mark_stale();
    }

    return array('inserted' => $inserted, 'replaced' => $replaced, 'dates' => $dates);
}

/**
 * Urai berkas Excel Laporan Keadaan Perkara (LIPA 1 SIPP) maupun Rekap Bulanan Statistik Perkara.
 */
function pa_portal_parse_statistik_spreadsheet(array $rows, string $overridePeriod = '', int $overrideYear = 0): array {
    if (empty($rows)) {
        return array('status' => 'error', 'format' => '', 'items' => array(), 'message' => 'Berkas statistik / laporan perkara kosong.');
    }

    $idMonthNames = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    );
    $monthLookup = array(
        'januari' => 1, 'january' => 1, 'jan' => 1,
        'februari' => 2, 'pebruari' => 2, 'february' => 2, 'feb' => 2,
        'maret' => 3, 'march' => 3, 'mar' => 3,
        'april' => 4, 'apr' => 4,
        'mei' => 5, 'may' => 5,
        'juni' => 6, 'june' => 6, 'jun' => 6,
        'juli' => 7, 'july' => 7, 'jul' => 7,
        'agustus' => 8, 'august' => 8, 'agu' => 8, 'ags' => 8, 'agt' => 8, 'aug' => 8,
        'september' => 9, 'sept' => 9, 'sep' => 9,
        'oktober' => 10, 'october' => 10, 'okt' => 10, 'oct' => 10,
        'november' => 11, 'nopember' => 11, 'nov' => 11, 'nop' => 11,
        'desember' => 12, 'december' => 12, 'des' => 12, 'dec' => 12,
    );

    $isLipa1  = false;
    $rekapHdr = -1;
    $rekapMap = array();

    for ($ri = 0; $ri < min(12, count($rows)); $ri++) {
        $rowLine = strtolower(implode(' | ', (array) $rows[$ri]));
        if (strpos($rowLine, 'laporan keadaan perkara') !== false
            || (strpos($rowLine, 'nomor perkara') !== false && (strpos($rowLine, 'kode perkara') !== false || strpos($rowLine, 'jenis putusan') !== false))) {
            $isLipa1 = true;
            break;
        }
        $tmp = array();
        foreach ((array) $rows[$ri] as $ci => $cell) {
            $h = strtolower(trim(preg_replace('/\s+/', ' ', (string) $cell)));
            if ($h === '') {
                continue;
            }
            if (!isset($tmp['periode']) && preg_match('/^(?:periode|bulan)$/', $h)) {
                $tmp['periode'] = (int) $ci;
            } elseif (!isset($tmp['tahun']) && preg_match('/^tahun$/', $h)) {
                $tmp['tahun'] = (int) $ci;
            } elseif (!isset($tmp['sisa_lalu']) && preg_match('/^sisa\s*(?:bulan\s*)?lalu$/', $h)) {
                $tmp['sisa_lalu'] = (int) $ci;
            } elseif (!isset($tmp['diterima']) && preg_match('/^(?:jumlah\s*)?diterima$/', $h)) {
                $tmp['diterima'] = (int) $ci;
            } elseif (!isset($tmp['diputus']) && preg_match('/^(?:jumlah\s*)?diputus$/', $h)) {
                $tmp['diputus'] = (int) $ci;
            } elseif (!isset($tmp['ecourt']) && preg_match('/^(?:jumlah\s*)?(?:perkara\s*)?e-?court$/', $h)) {
                $tmp['ecourt'] = (int) $ci;
            } elseif (!isset($tmp['sisa']) && preg_match('/^(?:jumlah\s*)?sisa(?:\s*akhir)?$/', $h)) {
                $tmp['sisa'] = (int) $ci;
            } elseif (!isset($tmp['ket']) && preg_match('/^(?:keterangan|catatan)$/', $h)) {
                $tmp['ket'] = (int) $ci;
            }
        }
        if (isset($tmp['periode'], $tmp['diterima'], $tmp['diputus'])) {
            $rekapHdr = $ri;
            $rekapMap = $tmp;
            break;
        }
    }

    if ($isLipa1) {
        $ovMonth     = 0;
        $ovYear      = ($overrideYear >= 1990 && $overrideYear <= 2099) ? $overrideYear : 0;
        $bannerMonth = 0;
        $bannerYear  = 0;
        $satker      = '';

        if (trim($overridePeriod) !== '') {
            if (preg_match('/\b(20\d{2}|19\d{2})\b/', $overridePeriod, $ym)) {
                $ovYear = (int) $ym[1];
            }
            foreach ($monthLookup as $mKey => $mNum) {
                if (preg_match('/\b' . preg_quote($mKey, '/') . '\b/i', $overridePeriod)) {
                    $ovMonth = $mNum;
                    break;
                }
            }
        }

        // 1. Cari baris header & awal data terlebih dahulu
        $headerRowIdx = -1;
        $dataStart    = 0;
        $colNomor = 1; $colKode = 2; $colTerima = 5; $colPutus = 9; $colJenisPut = 10; $colEcourt = -1;
        for ($ri = 0; $ri < min(15, count($rows)); $ri++) {
            $r = (array) $rows[$ri];
            foreach ($r as $ci => $cTxt) {
                if (preg_match('/e-?court|elektronik/i', (string) $cTxt)) {
                    $colEcourt = (int) $ci;
                }
            }
            if (count($r) >= 6 && ($r[0] ?? '') === '1' && ($r[1] ?? '') === '2' && ($r[2] ?? '') === '3') {
                if ($headerRowIdx < 0) {
                    $headerRowIdx = max(0, $ri - 1);
                }
                $dataStart = $ri + 1;
                break;
            }
            $rLow = strtolower(implode(' ', $r));
            if (strpos($rLow, 'nomor perkara') !== false) {
                if ($headerRowIdx < 0) {
                    $headerRowIdx = $ri;
                }
                $dataStart = $ri + 1;
            } elseif ($dataStart === 0 && count($r) >= 10 && isset($r[1]) && preg_match('/\d+\/[A-Za-z.]+\/\d{4}\//', (string) $r[1])) {
                if ($headerRowIdx < 0) {
                    $headerRowIdx = $ri;
                }
                $dataStart = $ri;
                break;
            }
        }

        // 2. Pindai nama satker & periode HANYA dari baris banner sebelum header (jangan pernah memindai baris data!)
        $bannerLimit = ($headerRowIdx > 0) ? $headerRowIdx : 0;
        for ($ri = 0; $ri < $bannerLimit; $ri++) {
            $joined = trim(implode(' ', (array) $rows[$ri]));
            if ($satker === '' && preg_match('/PENGADILAN\s+AGAMA\s+.+/i', $joined)) {
                $satker = $joined;
            }
            if ($bannerYear === 0 && preg_match('/\b(20\d{2}|19\d{2})\b/', $joined, $ym)) {
                $bannerYear = (int) $ym[1];
            }
            if ($bannerMonth === 0) {
                foreach ($monthLookup as $mKey => $mNum) {
                    if (preg_match('/\b' . preg_quote($mKey, '/') . '\b/i', $joined)) {
                        $bannerMonth = $mNum;
                        break;
                    }
                }
            }
        }

        // 3. Kumpulkan perkara unik dengan aturan deduplikasi Latest-Progress-Wins
        $cases      = array();
        $totalRows  = 0;
        for ($ri = $dataStart; $ri < count($rows); $ri++) {
            $r = (array) $rows[$ri];
            if (count($r) < 10) {
                continue;
            }
            $nomor = trim((string) ($r[$colNomor] ?? ''));
            if ($nomor === '' || preg_match('/^(?:jumlah|total|nomor\s*perkara)$/i', $nomor)) {
                continue;
            }
            if (!is_numeric(trim((string) ($r[0] ?? ''))) && strpos($nomor, '/') === false) {
                continue;
            }

            $totalRows++;
            $kode    = trim((string) ($r[$colKode] ?? '')) ?: 'Lainnya';
            $tTerima = pa_portal_excel_serial_to_ymd((string) ($r[$colTerima] ?? ''), false);
            $tPutus  = pa_portal_excel_serial_to_ymd((string) ($r[$colPutus] ?? ''), false);
            $jPutus  = trim((string) ($r[$colJenisPut] ?? ''));
            $isEc    = false;
            if ($colEcourt >= 0) {
                $ecCell = strtolower(trim((string) ($r[$colEcourt] ?? '')));
                $isEc   = in_array($ecCell, array('1', 'ya', 'yes', 'true', 'e-court', 'ecourt'), true);
            }
            $score = 0;
            if ($tPutus !== '' || $jPutus !== '') {
                $score += 1000;
            }
            if ($jPutus !== '') {
                $score += 200;
            }
            if (trim((string) ($r[8] ?? '')) !== '') {
                $score += 100;
            }
            if (trim((string) ($r[7] ?? '')) !== '') {
                $score += 50;
            }
            if (trim((string) ($r[6] ?? '')) !== '') {
                $score += 25;
            }
            if (trim((string) ($r[3] ?? '')) !== '') {
                $score += 10;
            }
            if (trim((string) ($r[11] ?? '')) !== '') {
                $score += 5;
            }

            $dedupKey = strtolower((string) preg_replace('/\s+/', '', $nomor));
            if (isset($cases[$dedupKey])) {
                $prev = $cases[$dedupKey];
                if ($score < $prev['score'] || ($score === $prev['score'] && $tPutus < $prev['tPutus'])) {
                    continue;
                }
            }
            $cases[$dedupKey] = array(
                'nomor'   => $nomor,
                'kode'    => $kode,
                'tTerima' => $tTerima,
                'tPutus'  => $tPutus,
                'jPutus'  => $jPutus,
                'ecourt'  => $isEc,
                'score'   => $score,
            );
        }

        if (empty($cases)) {
            return array('status' => 'error', 'format' => 'lipa1', 'items' => array(), 'message' => 'Header Laporan Keadaan Perkara terdeteksi, tetapi tidak ada baris perkara valid.');
        }

        // 4a. Mode satu bulan eksplisit (banner Excel LIPA 1 memuat nama bulan atau override_period diisi)
        if ($ovMonth > 0 || $bannerMonth > 0) {
            $repMonth = $ovMonth > 0 ? $ovMonth : $bannerMonth;
            $repYear  = ($overrideYear >= 1990 && $overrideYear <= 2099)
                ? $overrideYear
                : ($ovYear > 0 ? $ovYear : ($bannerYear > 0 ? $bannerYear : (int) wp_date('Y')));

            $periodStart = sprintf('%04d-%02d-01', $repYear, $repMonth);
            $lastDay     = (int) gmdate('t', (int) strtotime($periodStart));
            $periodEnd   = sprintf('%04d-%02d-%02d', $repYear, $repMonth, $lastDay);
            $periodLabel = ($idMonthNames[$repMonth] ?? 'Januari') . ' ' . $repYear;

            $sisaLalu   = 0;
            $diterima   = 0;
            $diputus    = 0;
            $ecourt     = 0;
            $gugatan    = 0;
            $permohonan = 0;
            $kodeMap    = array();
            $putusanMap = array();

            foreach ($cases as $c) {
                if (stripos($c['nomor'], 'Pdt.P') !== false) {
                    $permohonan++;
                } else {
                    $gugatan++;
                }
                if ($c['tTerima'] !== '' && $c['tTerima'] < $periodStart) {
                    $sisaLalu++;
                } else {
                    $diterima++;
                    if (!empty($c['ecourt'])) {
                        $ecourt++;
                    }
                }
                if ($c['tPutus'] !== '' && $c['tPutus'] <= $periodEnd) {
                    $diputus++;
                    $jpKey              = $c['jPutus'] !== '' ? $c['jPutus'] : 'Diputus';
                    $putusanMap[$jpKey] = ($putusanMap[$jpKey] ?? 0) + 1;
                }
                $kodeMap[$c['kode']] = ($kodeMap[$c['kode']] ?? 0) + 1;
            }

            arsort($kodeMap);
            arsort($putusanMap);
            $beban = $sisaLalu + $diterima;
            $sisa  = max(0, $beban - $diputus);

            $item = array(
                'title'      => $periodLabel,
                'subtitle'   => sprintf('LIPA 1 · Sisa Lalu %d · Beban %d (%d Gugatan, %d Permohonan)', $sisaLalu, $beban, $gugatan, $permohonan),
                'category'   => (string) $repYear,
                'event_date' => $periodEnd,
                'meta'       => array(
                    'sisa_lalu'     => $sisaLalu,
                    'diterima'      => $diterima,
                    'beban'         => $beban,
                    'diputus'       => $diputus,
                    'ecourt'        => $ecourt,
                    'sisa'          => $sisa,
                    'gugatan'       => $gugatan,
                    'permohonan'    => $permohonan,
                    'kode_perkara'  => array_slice($kodeMap, 0, 20, true),
                    'jenis_putusan' => array_slice($putusanMap, 0, 20, true),
                    'satker_excel'  => $satker,
                    'source'        => 'lipa_excel',
                ),
            );

            return array(
                'status'  => 'ok',
                'format'  => 'lipa1',
                'items'   => array($item),
                'summary' => sprintf('%s: Sisa Lalu %d, Diterima %d (Beban %d), Diputus %d, Sisa Akhir %d.', $periodLabel, $sisaLalu, $diterima, $beban, $diputus, $sisa),
                'message' => sprintf('Berhasil menghitung rekap LIPA 1 %s dari %d perkara unik (%d baris).', $periodLabel, count($cases), $totalRows),
            );
        }

        // 4b. Mode auto-period / CSV datar multi-bulan tanpa banner judul
        $targetYear = 0;
        if ($overrideYear >= 1990 && $overrideYear <= 2099) {
            $targetYear = $overrideYear;
        } elseif ($ovYear > 0) {
            $targetYear = $ovYear;
        } elseif ($bannerYear > 0) {
            $targetYear = $bannerYear;
        } else {
            $yrCap = (int) wp_date('Y') + 1;
            foreach ($cases as $c) {
                foreach (array($c['tPutus'], $c['tTerima']) as $dStr) {
                    if (preg_match('/^(\d{4})-\d{2}-\d{2}$/', $dStr, $ym)) {
                        $yy = (int) $ym[1];
                        if ($yy >= 1990 && $yy <= $yrCap && $yy > $targetYear) {
                            $targetYear = $yy;
                        }
                    }
                }
            }
            if ($targetYear === 0) {
                $targetYear = (int) wp_date('Y');
            }
        }

        $activeMonths = array();
        foreach ($cases as $c) {
            foreach (array($c['tTerima'], $c['tPutus']) as $dStr) {
                if (preg_match('/^(\d{4})-(\d{2})-\d{2}$/', $dStr, $ym) && (int) $ym[1] === $targetYear) {
                    $mn = (int) $ym[2];
                    if ($mn >= 1 && $mn <= 12) {
                        $activeMonths[$mn] = true;
                    }
                }
            }
        }
        $minM = !empty($activeMonths) ? min(array_keys($activeMonths)) : (int) wp_date('n');
        $maxM = !empty($activeMonths) ? max(array_keys($activeMonths)) : $minM;

        $itemsOut  = array();
        $sumParts  = array();
        for ($m = $minM; $m <= $maxM; $m++) {
            $pStart      = sprintf('%04d-%02d-01', $targetYear, $m);
            $lastDay     = (int) gmdate('t', (int) strtotime($pStart));
            $pEnd        = sprintf('%04d-%02d-%02d', $targetYear, $m, $lastDay);
            $periodLabel = ($idMonthNames[$m] ?? ('Bulan ' . $m)) . ' ' . $targetYear;

            $sisaLalu   = 0;
            $diterima   = 0;
            $diputus    = 0;
            $ecourt     = 0;
            $gugatan    = 0;
            $permohonan = 0;
            $kodeMap    = array();
            $putusanMap = array();

            foreach ($cases as $c) {
                $isCarry = ($c['tTerima'] !== '' && $c['tTerima'] < $pStart && ($c['tPutus'] === '' || $c['tPutus'] >= $pStart));
                $isNew   = ($c['tTerima'] !== '' && $c['tTerima'] >= $pStart && $c['tTerima'] <= $pEnd) || ($c['tTerima'] === '' && $m === $maxM);
                if (!$isCarry && !$isNew) {
                    continue;
                }
                if ($isCarry) {
                    $sisaLalu++;
                } else {
                    $diterima++;
                    if (!empty($c['ecourt'])) {
                        $ecourt++;
                    }
                }
                if (stripos($c['nomor'], 'Pdt.P') !== false) {
                    $permohonan++;
                } else {
                    $gugatan++;
                }
                $kodeMap[$c['kode']] = ($kodeMap[$c['kode']] ?? 0) + 1;
                if ($c['tPutus'] !== '' && $c['tPutus'] >= $pStart && $c['tPutus'] <= $pEnd) {
                    $diputus++;
                    $jpKey              = $c['jPutus'] !== '' ? $c['jPutus'] : 'Diputus';
                    $putusanMap[$jpKey] = ($putusanMap[$jpKey] ?? 0) + 1;
                }
            }

            arsort($kodeMap);
            arsort($putusanMap);
            $beban = $sisaLalu + $diterima;
            $sisa  = max(0, $beban - $diputus);

            $itemsOut[] = array(
                'title'      => $periodLabel,
                'subtitle'   => sprintf('LIPA 1 · Sisa Lalu %d · Beban %d (%d Gugatan, %d Permohonan)', $sisaLalu, $beban, $gugatan, $permohonan),
                'category'   => (string) $targetYear,
                'event_date' => $pEnd,
                'meta'       => array(
                    'sisa_lalu'     => $sisaLalu,
                    'diterima'      => $diterima,
                    'beban'         => $beban,
                    'diputus'       => $diputus,
                    'ecourt'        => $ecourt,
                    'sisa'          => $sisa,
                    'gugatan'       => $gugatan,
                    'permohonan'    => $permohonan,
                    'kode_perkara'  => array_slice($kodeMap, 0, 20, true),
                    'jenis_putusan' => array_slice($putusanMap, 0, 20, true),
                    'satker_excel'  => $satker,
                    'source'        => 'lipa_excel',
                ),
            );
            $sumParts[] = sprintf('%s (Sisa Lalu %d, Masuk %d, Beban %d, Putus %d, Sisa %d)', $periodLabel, $sisaLalu, $diterima, $beban, $diputus, $sisa);
        }

        return array(
            'status'  => 'ok',
            'format'  => 'lipa1',
            'items'   => $itemsOut,
            'summary' => implode('; ', $sumParts) . '.',
            'message' => sprintf('Berhasil membagi %d perkara unik (%d baris) menjadi %d periode LIPA 1.', count($cases), $totalRows, count($itemsOut)),
        );
    }

    if ($rekapHdr >= 0) {
        $items = array();
        for ($ri = $rekapHdr + 1; $ri < count($rows); $ri++) {
            $r      = (array) $rows[$ri];
            $perRaw = trim((string) ($r[$rekapMap['periode']] ?? ''));
            if ($perRaw === '' || preg_match('/^(?:total|jumlah|periode|bulan)$/i', $perRaw)) {
                continue;
            }
            $yrCol = isset($rekapMap['tahun']) ? (int) preg_replace('/\D/', '', (string) ($r[$rekapMap['tahun']] ?? '')) : 0;
            $yr    = ($yrCol >= 1990 && $yrCol <= 2099) ? $yrCol : ($overrideYear >= 1990 && $overrideYear <= 2099 ? $overrideYear : 0);
            if ($yr === 0 && preg_match('/\b(20\d{2}|19\d{2})\b/', $perRaw, $ym)) {
                $yr = (int) $ym[1];
            }
            if ($yr === 0) {
                $yr = (int) wp_date('Y');
            }
            $mon = 0;
            if (is_numeric($perRaw) && (int) $perRaw >= 1 && (int) $perRaw <= 12) {
                $mon      = (int) $perRaw;
                $perTitle = ($idMonthNames[$mon] ?? $perRaw) . ' ' . $yr;
            } else {
                foreach ($monthLookup as $mKey => $mNum) {
                    if (preg_match('/\b' . preg_quote($mKey, '/') . '\b/i', $perRaw)) {
                        $mon = $mNum;
                        break;
                    }
                }
                $perTitle = preg_match('/\b(20\d{2}|19\d{2})\b/', $perRaw) ? $perRaw : ($perRaw . ' ' . $yr);
            }

            $sisaLalu = isset($rekapMap['sisa_lalu']) ? max(0, (int) preg_replace('/\D/', '', (string) ($r[$rekapMap['sisa_lalu']] ?? '0'))) : 0;
            $diterima = max(0, (int) preg_replace('/\D/', '', (string) ($r[$rekapMap['diterima']] ?? '0')));
            $diputus  = max(0, (int) preg_replace('/\D/', '', (string) ($r[$rekapMap['diputus']] ?? '0')));
            $ecourt   = isset($rekapMap['ecourt']) ? max(0, (int) preg_replace('/\D/', '', (string) ($r[$rekapMap['ecourt']] ?? '0'))) : 0;
            $beban    = $sisaLalu + $diterima;
            $sisa     = isset($rekapMap['sisa']) && trim((string) ($r[$rekapMap['sisa']] ?? '')) !== ''
                ? max(0, (int) preg_replace('/\D/', '', (string) $r[$rekapMap['sisa']]))
                : max(0, $beban - $diputus);
            $ket      = isset($rekapMap['ket']) ? sanitize_text_field((string) ($r[$rekapMap['ket']] ?? '')) : '';
            $evDate   = ($mon >= 1 && $mon <= 12) ? sprintf('%04d-%02d-%02d', $yr, $mon, (int) gmdate('t', (int) strtotime(sprintf('%04d-%02d-01', $yr, $mon)))) : ($yr . '-01-01');

            $meta = array(
                'diterima' => $diterima,
                'diputus'  => $diputus,
                'sisa'     => $sisa,
                'source'   => 'excel_import',
            );
            if ($ecourt > 0) {
                $meta['ecourt'] = $ecourt;
            }
            if ($sisaLalu > 0) {
                $meta['sisa_lalu'] = $sisaLalu;
                $meta['beban']     = $beban;
            }
            if ($ket === '') {
                $ket = $sisaLalu > 0 ? sprintf('Rekap Bulanan · Sisa Lalu %d · Beban %d', $sisaLalu, $beban) : 'Rekapitulasi Bulanan Perkara';
            }

            $items[] = array(
                'title'      => mb_substr($perTitle, 0, 220, 'UTF-8'),
                'subtitle'   => mb_substr($ket, 0, 220, 'UTF-8'),
                'category'   => (string) $yr,
                'event_date' => $evDate,
                'meta'       => $meta,
            );
        }

        if (empty($items)) {
            return array('status' => 'error', 'format' => 'rekap', 'items' => array(), 'message' => 'Tidak ada baris statistik valid yang dapat dibaca.');
        }
        return array(
            'status'  => 'ok',
            'format'  => 'rekap',
            'items'   => $items,
            'summary' => sprintf('%d periode statistik siap disimpan.', count($items)),
            'message' => sprintf('Berhasil membaca %d baris rekap statistik bulanan.', count($items)),
        );
    }

    return array(
        'status'  => 'error',
        'format'  => '',
        'items'   => array(),
        'message' => 'Format Excel tidak dikenali. Gunakan ekspor Cetak Excel Laporan Keadaan Perkara (LIPA 1) dari SIPP atau Template Rekap Bulanan (kolom Periode, Diterima, Diputus, Sisa).',
    );
}

/**
 * Simpan hasil impor Statistik Perkara / LIPA 1 ke tabel pa_portal_records (dedup berdasarkan periode).
 */
function pa_portal_upsert_statistik_excel(array $items, bool $updateSamePeriod = true): array {
    pa_portal_records_ensure_table();
    global $wpdb;
    $rTable = pa_portal_records_table();
    $nowSql = current_time('mysql');

    $existing = $wpdb->get_results("SELECT id, title, category, event_date FROM `{$rTable}` WHERE record_type = 'statistik'", ARRAY_A);
    $byKey    = array();
    $byTitle  = array();
    if (is_array($existing)) {
        foreach ($existing as $ex) {
            $info = pa_portal_statistik_period_info($ex);
            if (!empty($info['sort_key']) && (int) $info['year'] > 0 && (int) $info['month'] > 0) {
                $byKey[(int) $info['sort_key']] = (int) $ex['id'];
            }
            $byTitle[strtolower(trim((string) ($ex['title'] ?? '')))] = (int) $ex['id'];
        }
    }

    $inserted = 0;
    $updated  = 0;
    $sort     = 1;
    foreach ($items as $it) {
        $payload = array(
            'record_type' => 'statistik',
            'title'       => (string) $it['title'],
            'subtitle'    => (string) $it['subtitle'],
            'category'    => (string) $it['category'],
            'event_date'  => (string) $it['event_date'],
            'meta_json'   => wp_json_encode($it['meta'] ?? array()) ?: '{}',
            'sort_order'  => $sort++,
            'status'      => 'published',
            'updated_at'  => $nowSql,
        );
        $info    = pa_portal_statistik_period_info($payload);
        $matchId = 0;
        if ($updateSamePeriod) {
            if ((int) $info['year'] > 0 && (int) $info['month'] > 0 && isset($byKey[(int) $info['sort_key']])) {
                $matchId = $byKey[(int) $info['sort_key']];
            } elseif (isset($byTitle[strtolower(trim($payload['title']))])) {
                $matchId = $byTitle[strtolower(trim($payload['title']))];
            }
        }
        if ($matchId > 0) {
            if ($wpdb->update($rTable, $payload, array('id' => $matchId)) !== false) {
                $updated++;
            }
        } else {
            if ($wpdb->insert($rTable, $payload)) {
                $inserted++;
            }
        }
    }

    if (function_exists('pa_home_page_cache_mark_stale')) {
        pa_home_page_cache_mark_stale();
    }

    return array('inserted' => $inserted, 'updated' => $updated);
}

/**
 * Bangun berkas template Excel (.xlsx) untuk impor Jadwal Sidang.
 */
function pa_portal_build_jadwal_template_xlsx(): string {
    $today  = wp_date('Y-m-d');
    $tzZone = function_exists('pa_sinova_timezone_info') ? (string) (pa_sinova_timezone_info()['zone'] ?? 'WIB') : 'WIB';
    $sheets = array(
        'Jadwal' => array(
            array('Tanggal', 'Jam', 'Nomor Perkara', 'Agenda Sidang', 'Ruang'),
            array($today, '09.00 ' . $tzZone, '0101/Pdt.G/2026/PA.Cth', 'Sidang Pertama / Mediasi', 'Ruang Sidang Utama'),
            array($today, '09.30 ' . $tzZone, '0118/Pdt.G/2026/PA.Cth', 'Pembuktian Penggugat', 'Ruang Sidang II'),
            array($today, '10.00 ' . $tzZone, '0042/Pdt.P/2026/PA.Cth', 'Pengucapan Penetapan', 'Ruang Sidang I'),
        ),
        'Petunjuk' => array(
            array('Petunjuk Pengisian Template Jadwal Sidang PA SINOVA'),
            array('1. Kolom Tanggal diisi format YYYY-MM-DD (misal: ' . $today . ').'),
            array('2. Kolom Jam bersifat opsional. Jika dikosongkan, sistem otomatis memakai Jam Bawaan pada form impor.'),
            array('3. Kolom Nomor Perkara, Agenda Sidang, dan Ruang mengikuti hasil ekspor laporan jadwal sidang SIPP/Antrian.'),
        ),
    );
    return pa_portal_build_simple_xlsx($sheets);
}

/**
 * Bangun berkas template Excel (.xlsx) untuk impor Rekap Statistik Perkara bulanan.
 */
function pa_portal_build_statistik_template_xlsx(): string {
    $yr = wp_date('Y');
    $sheets = array(
        'Statistik' => array(
            array('Periode', 'Tahun', 'Sisa Lalu', 'Diterima', 'Diputus', 'E-Court', 'Sisa', 'Keterangan'),
            array('Januari ' . $yr, $yr, '40', '141', '51', '141', '130', 'Rekapitulasi Perkara Januari ' . $yr),
            array('Februari ' . $yr, $yr, '130', '118', '126', '118', '122', 'Rekapitulasi Perkara Februari ' . $yr),
            array('Maret ' . $yr, $yr, '122', '135', '142', '135', '115', 'Rekapitulasi Perkara Maret ' . $yr),
        ),
        'Petunjuk' => array(
            array('Petunjuk Pengisian Rekap Bulanan Statistik Perkara'),
            array('1. Untuk file LIPA 1 asli dari SIPP (Cetak Excel .xls), langsung unggah tanpa perlu mengubah format.'),
            array('2. Untuk input ringkasan manual lintas bulan, isi kolom Periode, Tahun, Sisa Lalu (opsional), Diterima, Diputus, dan Sisa.'),
        ),
    );
    return pa_portal_build_simple_xlsx($sheets);
}

/**
 * Bangun contoh berkas Laporan Keadaan Perkara (LIPA 1) format Cetak Excel SIPP (.xls HTML).
 */
function pa_portal_build_lipa_dummy_xls(): string {
    $yr     = wp_date('Y');
    $prevYr = (int) $yr - 1;
    $rows   = array(
        array('1', '412/Pdt.G/' . $prevYr . '/PA.Cth', 'Cerai Gugat', 'Hakim Ketua: Dr. H. Ahmad Contoh, S.H., M.H.', 'H. Budi Santoso, S.Ag., M.H.', '12/12/' . $prevYr, '15/12/' . $prevYr, '16/12/' . $prevYr, '29/12/' . $prevYr, '14/01/' . $yr, 'Dikabulkan', '', '', ''),
        array('2', '425/Pdt.G/' . $prevYr . '/PA.Cth', 'Cerai Talak', 'Hakim Ketua: Dra. Hj. Siti Amanah, M.H.', 'H. Budi Santoso, S.Ag., M.H.', '18/12/' . $prevYr, '20/12/' . $prevYr, '21/12/' . $prevYr, '05/01/' . $yr, '12/02/' . $yr, 'Dikabulkan', '', '', ''),
        array('3', '10/Pdt.G/' . $yr . '/PA.Cth', 'Cerai Gugat', 'Hakim Ketua: Dr. H. Ahmad Contoh, S.H., M.H.', 'Rina Kartika, S.E., M.M.', '05/01/' . $yr, '06/01/' . $yr, '07/01/' . $yr, '15/01/' . $yr, '28/01/' . $yr, 'Dikabulkan', '', '', ''),
        array('4', '14/Pdt.G/' . $yr . '/PA.Cth', 'Kewarisan', 'Hakim Ketua: Dra. Hj. Siti Amanah, M.H.', 'H. Budi Santoso, S.Ag., M.H.', '08/01/' . $yr, '09/01/' . $yr, '10/01/' . $yr, '20/01/' . $yr, '', '', '', '1', ''),
        array('5', '5/Pdt.P/' . $yr . '/PA.Cth', 'Pengesahan Perkawinan/Istbat Nikah', 'Hakim Ketua: Dr. H. Ahmad Contoh, S.H., M.H.', 'Rina Kartika, S.E., M.M.', '12/01/' . $yr, '12/01/' . $yr, '13/01/' . $yr, '22/01/' . $yr, '29/01/' . $yr, 'Dikabulkan', '', '', ''),
        array('6', '8/Pdt.P/' . $yr . '/PA.Cth', 'Dispensasi Kawin', 'Hakim Tunggal: Dra. Hj. Siti Amanah, M.H.', 'Rina Kartika, S.E., M.M.', '19/01/' . $yr, '19/01/' . $yr, '20/01/' . $yr, '27/01/' . $yr, '30/01/' . $yr, 'Ditolak', '', '', ''),
    );

    $body = '';
    foreach ($rows as $r) {
        $body .= '<tr>';
        foreach ($r as $cell) {
            $body .= '<td>' . htmlspecialchars($cell, ENT_QUOTES, 'UTF-8') . '</td>';
        }
        $body .= '</tr>';
    }

    return '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">'
        . '<meta http-equiv="content-type" content="application/vnd.ms-excel; charset=UTF-8">'
        . '<head><title>Contoh Laporan Keadaan Perkara LIPA 1</title></head><body><table>'
        . '<tr><td colspan="14">LAPORAN KEADAAN PERKARA</td></tr>'
        . '<tr><td colspan="14">PENGADILAN AGAMA CONTOH</td></tr>'
        . '<tr><td colspan="14">Bulan Januari ' . htmlspecialchars($yr, ENT_QUOTES, 'UTF-8') . '</td></tr>'
        . '<tr><td rowspan="2">No.</td><td rowspan="2">Nomor Perkara</td><td rowspan="2">Kode Perkara</td><td rowspan="2">Nama Majelis Hakim</td><td rowspan="2">Nama PP</td><td colspan="5">Tanggal</td><td rowspan="2">Jenis Putusan</td><td colspan="2">Sisa Akhir Bulan</td><td rowspan="2">Keterangan</td></tr>'
        . '<tr><td>Penerimaan</td><td>PMH</td><td>PHS</td><td>Sidang I</td><td>Diputus</td><td>Belum Dibagi</td><td>Belum Diputus</td></tr>'
        . '<tr><td>1</td><td>2</td><td>3</td><td>4</td><td>5</td><td>6</td><td>7</td><td>8</td><td>9</td><td>10</td><td>11</td><td>12</td><td>13</td><td>14</td></tr>'
        . $body
        . '</table></body></html>';
}

/**
 * Bangun berkas template Excel (.xlsx) untuk impor data Pejabat & Pegawai SIMTEPA/SIKEP.
 */
function pa_portal_build_simtepa_template_xlsx(): string {
    $sheets = array(
        'Pegawai' => array(
            array('Nama', 'Jabatan', 'Kelompok', 'NIP', 'Pangkat_Golongan', 'Pendidikan', 'TMT', 'Foto_URL', 'Riwayat_Pendidikan', 'Riwayat_Jabatan'),
            array('Dr. H. Ahmad Contoh, S.H., M.H.', 'Ketua Pengadilan Agama', 'Pimpinan', '19700101 199503 1 001', 'Pembina Utama Muda (IV/c)', 'S3 Ilmu Hukum', '01-04-2024', '', 'S1 Syariah; S2 Ilmu Hukum; S3 Ilmu Hukum', 'Ketua PA (2024)'),
            array('Dra. Hj. Siti Amanah, M.H.', 'Wakil Ketua Pengadilan Agama', 'Pimpinan', '19720512 199803 2 002', 'Pembina Tk. I (IV/b)', 'S2 Hukum Islam', '01-04-2024', '', 'S1 Syariah; S2 Hukum Islam', 'Wakil Ketua PA (2024)'),
        ),
        'Petunjuk' => array(
            array('Petunjuk Impor Data Pegawai / SIMTEPA PA SINOVA'),
            array('1. Isi data pegawai pada sheet "Pegawai" mulai baris ke-2 tanpa menghapus baris header.'),
            array('2. Kolom Kelompok boleh diisi Pimpinan, Hakim, Kepaniteraan, Kesekretariatan, Fungsional, Pelaksana, atau PPNPN (atau dikosongkan agar dikelompokkan otomatis dari Jabatan).'),
            array('3. Berkas .xlsx maupun .csv dapat langsung diunggah pada SINOVA Hub -> Data Operasional -> Impor Cepat CSV / Excel / JSON SIMTEPA.'),
        ),
    );
    return pa_portal_build_simple_xlsx($sheets);
}

// ============================================================================
// KALENDER KEGIATAN SATKER (INPUT MANUAL + GOOGLE CALENDAR / iCAL .ICS SYNC)
// ============================================================================

/**
 * Validasi & normalisasi URL `.ics` / Google Calendar Embed / Google Calendar ID menjadi URL `.ics` HTTPS aman (anti-SSRF).
 */
function pa_portal_normalize_calendar_ics_url(string $rawInput): array {
    $raw = trim(wp_strip_all_tags($rawInput));
    if ($raw === '') {
        return array('valid' => true, 'url' => '', 'provider' => '', 'error' => '');
    }

    // Jika admin menempel kode <iframe> embed Google Calendar, ekstrak atribut src terlebih dahulu.
    if (stripos($raw, '<iframe') !== false && preg_match('/<iframe\b[^>]*\bsrc\s*=\s*(?:"([^"]+)"|\'([^\']+)\'|([^\s>]+))/i', $raw, $mIf)) {
        $raw = trim((string) html_entity_decode($mIf[1] ?: ($mIf[2] ?: ($mIf[3] ?? '')), ENT_QUOTES, 'UTF-8'));
    }

    // Deteksi Google Calendar ID mentah (mis. nama@gmail.com atau xxx@group.calendar.google.com).
    if (strpos($raw, '://') === false && strpos($raw, ' ') === false && preg_match('/^[A-Za-z0-9._%+\-#]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/', $raw)) {
        return array(
            'valid'    => true,
            'url'      => 'https://calendar.google.com/calendar/ical/' . rawurlencode($raw) . '/public/basic.ics',
            'provider' => 'google_calendar',
            'error'    => '',
        );
    }

    if (preg_match('#^http://calendar\.google\.com/#i', $raw)) {
        $raw = 'https://' . substr($raw, 7);
    }

    $parts = wp_parse_url($raw);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return array('valid' => false, 'url' => '', 'provider' => '', 'error' => 'Format tautan kalender tidak dikenali. Gunakan URL .ics HTTPS, URL embed Google Calendar, atau Google Calendar ID.');
    }
    $scheme = strtolower((string) $parts['scheme']);
    if ($scheme !== 'https') {
        return array('valid' => false, 'url' => '', 'provider' => '', 'error' => 'Tautan kalender wajib memakai protokol aman HTTPS (https://...).');
    }

    $host   = strtolower((string) $parts['host']);
    $ipHost = trim($host, '[]');
    // Cegah SSRF ke host lokal atau IP privat (IPv4 maupun IPv6).
    if (
        $host === 'localhost'
        || substr($host, -6) === '.local'
        || substr($host, -10) === '.localhost'
        || (filter_var($ipHost, FILTER_VALIDATE_IP) !== false && filter_var($ipHost, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false)
    ) {
        return array('valid' => false, 'url' => '', 'provider' => '', 'error' => 'Alamat host lokal atau IP privat tidak diizinkan.');
    }

    $path = (string) ($parts['path'] ?? '');
    if (in_array($host, array('calendar.google.com', 'www.calendar.google.com'), true)) {
        $qParams = array();
        if (!empty($parts['query'])) {
            parse_str((string) $parts['query'], $qParams);
        }
        if (stripos($path, '/calendar/ical/') !== false) {
            $cleanIcs = esc_url_raw($raw, array('https'));
            return $cleanIcs !== ''
                ? array('valid' => true, 'url' => $cleanIcs, 'provider' => 'google_calendar', 'error' => '')
                : array('valid' => false, 'url' => '', 'provider' => '', 'error' => 'URL iCal Google Calendar tidak valid.');
        }
        $calId = '';
        if (!empty($qParams['src']) && is_string($qParams['src'])) {
            $calId = trim($qParams['src']);
        } elseif (!empty($qParams['cid']) && is_string($qParams['cid'])) {
            $dec = base64_decode($qParams['cid'], true);
            if (is_string($dec) && strpos($dec, '@') !== false) {
                $calId = trim($dec);
            }
        }
        if ($calId !== '' && preg_match('/^[A-Za-z0-9._%+\-#]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/', $calId)) {
            return array(
                'valid'    => true,
                'url'      => 'https://calendar.google.com/calendar/ical/' . rawurlencode($calId) . '/public/basic.ics',
                'provider' => 'google_calendar',
                'error'    => '',
            );
        }
        return array('valid' => false, 'url' => '', 'provider' => '', 'error' => 'Parameter src/cid pada tautan Google Calendar tidak ditemukan. Salin "Alamat publik dalam format iCal" atau Calendar ID.');
    }

    $clean = esc_url_raw($raw, array('https'));
    if ($clean === '') {
        return array('valid' => false, 'url' => '', 'provider' => '', 'error' => 'URL iCal (.ics) tidak valid.');
    }
    return array('valid' => true, 'url' => $clean, 'provider' => 'ical', 'error' => '');
}

/**
 * Unescape teks properti iCalendar (RFC 5545).
 */
function pa_portal_ics_unescape(string $text): string {
    return trim(strtr($text, array(
        '\\r\\n' => "\n",
        '\\n'    => "\n",
        '\\N'    => "\n",
        '\\,'    => ',',
        '\\;'    => ';',
        '\\\\'   => '\\',
    )));
}

/**
 * Deteksi apakah sebuah URL mengarah ke ruang rapat daring tertutup (Zoom / Meet / Teams / Webex).
 */
function pa_portal_is_private_meeting_url(string $url): bool {
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    if ($host === '') {
        return false;
    }
    foreach (array('zoom.us', 'meet.google.com', 'teams.microsoft.com', 'teams.live.com', 'webex.com') as $dom) {
        if ($host === $dom || substr($host, -strlen('.' . $dom)) === '.' . $dom) {
            return true;
        }
    }
    return false;
}

/**
 * Parser kalender RFC 5545 (.ics) murni PHP tanpa ekstensi tambahan.
 * Mendukung line folding, UTC/TZID ke zona waktu satker, acara seharian multi-hari, dan ekstraksi link Zoom/Meet/YouTube.
 */
function pa_portal_parse_ics_events(
    string $icsRaw,
    string $tzName = 'Asia/Jakarta',
    string $tzZoneLabel = 'WIB',
    bool $hideMeetingLinksForPublic = true,
    ?int $nowTs = null
): array {
    if ($icsRaw === '' || stripos($icsRaw, 'BEGIN:VEVENT') === false) {
        return array();
    }
    try {
        $targetTz = new DateTimeZone($tzName !== '' ? $tzName : 'Asia/Jakarta');
    } catch (Throwable $e) {
        $targetTz = new DateTimeZone('Asia/Jakarta');
    }
    $refNow    = $nowTs !== null ? $nowTs : time();
    $minCutoff = gmdate('Y-m-d', $refNow - (185 * 86400));
    $maxCutoff = gmdate('Y-m-d', $refNow + (370 * 86400));

    $normalized = str_replace(array("\r\n", "\r"), "\n", $icsRaw);
    $unfolded   = (string) preg_replace("/\n[ \t]/", '', $normalized);

    if (!preg_match_all('/BEGIN:VEVENT\n(.*?)\nEND:VEVENT/s', $unfolded, $matches)) {
        return array();
    }

    $parseDateVal = static function (string $paramStr, string $val) use ($targetTz): array {
        $v = trim($val);
        if (stripos($paramStr, 'VALUE=DATE') !== false || preg_match('/^\d{8}$/', $v)) {
            if (preg_match('/^(\d{4})(\d{2})(\d{2})/', $v, $dm)) {
                return array('date' => $dm[1] . '-' . $dm[2] . '-' . $dm[3], 'time' => '', 'all_day' => true);
            }
            return array('date' => '', 'time' => '', 'all_day' => true);
        }
        $isUtc   = (substr($v, -1) === 'Z' || substr($v, -1) === 'z');
        $srcTz   = $isUtc ? new DateTimeZone('UTC') : $targetTz;
        if (!$isUtc && preg_match('/TZID=([^;:]+)/i', $paramStr, $tzm)) {
            $tzCandidate = trim($tzm[1], "\" \t");
            try {
                $srcTz = new DateTimeZone($tzCandidate);
            } catch (Throwable $e) {
                $srcTz = $targetTz;
            }
        }
        if (preg_match('/^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})?/', $v, $tm)) {
            $sec = $tm[6] ?? '00';
            try {
                $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', "{$tm[1]}-{$tm[2]}-{$tm[3]} {$tm[4]}:{$tm[5]}:{$sec}", $srcTz);
                if ($dt instanceof DateTimeImmutable) {
                    $locDt = $dt->setTimezone($targetTz);
                    return array('date' => $locDt->format('Y-m-d'), 'time' => $locDt->format('H.i'), 'all_day' => false);
                }
            } catch (Throwable $e) {
                return array('date' => '', 'time' => '', 'all_day' => false);
            }
        }
        return array('date' => '', 'time' => '', 'all_day' => false);
    };

    $events = array();
    $seen   = array();
    foreach ($matches[1] as $block) {
        $props = array();
        foreach (explode("\n", $block) as $line) {
            $colon    = false;
            $inQuotes = false;
            $lineLen  = strlen($line);
            for ($ci = 0; $ci < $lineLen; $ci++) {
                $ch = $line[$ci];
                if ($ch === '"') {
                    $inQuotes = !$inQuotes;
                } elseif ($ch === ':' && !$inQuotes) {
                    $colon = $ci;
                    break;
                }
            }
            if ($colon === false) {
                continue;
            }
            $head   = substr($line, 0, $colon);
            $val    = substr($line, $colon + 1);
            $semi   = strpos($head, ';');
            $name   = strtoupper(trim($semi !== false ? substr($head, 0, $semi) : $head));
            $params = ($semi !== false) ? substr($head, $semi + 1) : '';
            if (!isset($props[$name])) {
                $props[$name] = array('params' => $params, 'value' => $val);
            }
        }

        $status = strtoupper(trim((string) ($props['STATUS']['value'] ?? '')));
        if ($status === 'CANCELLED') {
            continue;
        }
        $title = sanitize_text_field(pa_portal_ics_unescape((string) ($props['SUMMARY']['value'] ?? '')));
        if ($title === '' || empty($props['DTSTART']['value'])) {
            continue;
        }

        $startParsed = $parseDateVal((string) ($props['DTSTART']['params'] ?? ''), (string) $props['DTSTART']['value']);
        if ($startParsed['date'] === '') {
            continue;
        }
        $startDate = $startParsed['date'];
        $endDate   = $startDate;
        $endTime   = '';
        if (!empty($props['DTEND']['value'])) {
            $endParsed = $parseDateVal((string) ($props['DTEND']['params'] ?? ''), (string) $props['DTEND']['value']);
            if ($endParsed['date'] !== '') {
                if ($startParsed['all_day'] && $endParsed['all_day']) {
                    // RFC 5545: DTEND VALUE=DATE bersifat exclusive (H+1).
                    $endObj = DateTimeImmutable::createFromFormat('Y-m-d', $endParsed['date'], $targetTz);
                    if ($endObj instanceof DateTimeImmutable) {
                        $adj = $endObj->modify('-1 day')->format('Y-m-d');
                        if ($adj >= $startDate) {
                            $endDate = $adj;
                        }
                    }
                } else {
                    if ($endParsed['date'] >= $startDate) {
                        $endDate = $endParsed['date'];
                    }
                    $endTime = $endParsed['time'];
                }
            }
        }

        if ($endDate < $minCutoff || $startDate > $maxCutoff) {
            continue;
        }

        $jam = $startParsed['all_day']
            ? 'Seharian'
            : ($startParsed['time'] . ($endTime !== '' && $endTime !== $startParsed['time'] ? ('–' . $endTime) : '') . ' ' . $tzZoneLabel);

        $location = sanitize_text_field(pa_portal_ics_unescape((string) ($props['LOCATION']['value'] ?? '')));
        $descRaw  = pa_portal_ics_unescape((string) ($props['DESCRIPTION']['value'] ?? ''));
        $urlProp  = trim(pa_portal_ics_unescape((string) ($props['URL']['value'] ?? '')));
        $uid      = sanitize_text_field((string) ($props['UID']['value'] ?? md5($title . '|' . $startDate . '|' . $jam)));

        $dedupKey = $uid . '|' . $startDate;
        if (isset($seen[$dedupKey])) {
            continue;
        }
        $seen[$dedupKey] = true;

        $meetUrl = '';
        if ($urlProp !== '' && preg_match('#^https?://#i', $urlProp)) {
            $meetUrl = esc_url_raw($urlProp, array('http', 'https'));
        }
        if ($meetUrl === '') {
            $haystack = $location . "\n" . $descRaw;
            if (preg_match('#https?://(?:[a-z0-9\-]+\.)*(?:zoom\.us|meet\.google\.com|teams\.microsoft\.com|teams\.live\.com|webex\.com|youtube\.com|youtu\.be)/[^\s<>"\')]+#i', $haystack, $um)) {
                $meetUrl = esc_url_raw(rtrim((string) $um[0], '.,;)'), array('http', 'https'));
            }
        }

        $isOnline = ($meetUrl !== '' && pa_portal_is_private_meeting_url($meetUrl))
            || (bool) preg_match('/\b(zoom|daring|virtual|online|webinar|google\s+meet|teleconference)\b/i', $title . ' ' . $location);
        $category = $isOnline ? 'Zoom / Daring' : 'Agenda Google Calendar';

        $isInternalLink = ($meetUrl !== '' && $hideMeetingLinksForPublic && pa_portal_is_private_meeting_url($meetUrl));
        $descPlain      = sanitize_text_field((string) preg_replace('/\s+/', ' ', wp_strip_all_tags($descRaw)));
        if (mb_strlen($descPlain, 'UTF-8') > 220) {
            $descPlain = rtrim(mb_substr($descPlain, 0, 217, 'UTF-8')) . '…';
        }

        $events[] = array(
            'id'              => 'ics_' . substr(md5($dedupKey), 0, 10),
            'source'          => 'gcal_ics',
            'title'           => $title,
            'location'        => $location,
            'category'        => $category,
            'start_date'      => $startDate,
            'end_date'        => $endDate,
            'jam'             => $jam,
            'all_day'         => $startParsed['all_day'],
            'meeting_url'     => $meetUrl,
            'link_visibility' => $isInternalLink ? 'internal' : 'public',
            'notes'           => $descPlain,
            'is_online'       => $isOnline,
        );
    }

    usort($events, static function (array $a, array $b): int {
        $c = strcmp((string) $a['start_date'], (string) $b['start_date']);
        if ($c !== 0) {
            return $c;
        }
        return strcmp((string) $a['jam'], (string) $b['jam']);
    });

    return array_slice($events, 0, 250);
}

/**
 * Ambil daftar kegiatan hasil sinkronisasi Google Calendar / iCal `.ics` (cached transient 30 menit).
 */
function pa_portal_get_synced_ics_events(bool $forceRefresh = false): array {
    $cfg    = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
    $rawUrl = trim((string) ($cfg['calendar_ics_url'] ?? ''));
    if ($rawUrl === '') {
        return array();
    }
    $norm = pa_portal_normalize_calendar_ics_url($rawUrl);
    if (empty($norm['valid']) || $norm['url'] === '') {
        if ($forceRefresh) {
            update_option('pa_portal_gcal_sync_status', array(
                'status'     => 'error',
                'count'      => 0,
                'updated_at' => function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d M Y H:i') : wp_date('d M Y H:i'),
                'error'      => (string) ($norm['error'] ?? 'URL iCal tidak valid.'),
            ), false);
        }
        return array();
    }

    $tKey = 'pa_portal_gcal_ics_v1';
    if (!$forceRefresh) {
        $cached = get_transient($tKey);
        if (is_array($cached)) {
            return $cached;
        }
    }

    $httpFn = function_exists('wp_safe_remote_get') ? 'wp_safe_remote_get' : 'wp_remote_get';
    $resp   = $httpFn($norm['url'], array(
        'timeout'             => 10,
        'redirection'         => 3,
        'limit_response_size' => 1048576,
        'sslverify'           => true,
        'user-agent'          => 'PA-SINOVA-CalendarSync/' . (defined('PA_SINOVA_STARTER_VERSION') ? PA_SINOVA_STARTER_VERSION : '3.3.7'),
    ));
    $nowLbl = function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d M Y H:i') : wp_date('d M Y H:i');
    if (is_wp_error($resp)) {
        update_option('pa_portal_gcal_sync_status', array(
            'status'     => 'error',
            'count'      => 0,
            'updated_at' => $nowLbl,
            'error'      => $resp->get_error_message(),
        ), false);
        set_transient($tKey, array(), 10 * MINUTE_IN_SECONDS);
        return array();
    }
    $httpCode = (int) wp_remote_retrieve_response_code($resp);
    $body     = (string) wp_remote_retrieve_body($resp);
    if ($httpCode !== 200 || $body === '' || stripos($body, 'BEGIN:VCALENDAR') === false) {
        update_option('pa_portal_gcal_sync_status', array(
            'status'     => 'error',
            'count'      => 0,
            'updated_at' => $nowLbl,
            'error'      => 'Feed iCal (.ics) tidak valid atau kalender belum disetel Publik (HTTP ' . $httpCode . ').',
        ), false);
        set_transient($tKey, array(), 10 * MINUTE_IN_SECONDS);
        return array();
    }

    $tzInfo      = function_exists('pa_sinova_timezone_info') ? pa_sinova_timezone_info() : array('tz' => 'Asia/Jakarta', 'zone' => 'WIB');
    $hideMeeting = ((string) ($cfg['calendar_hide_external_meeting_links'] ?? '1') !== '0');
    $events      = pa_portal_parse_ics_events($body, (string) ($tzInfo['tz'] ?? 'Asia/Jakarta'), (string) ($tzInfo['zone'] ?? 'WIB'), $hideMeeting);

    set_transient($tKey, $events, 30 * MINUTE_IN_SECONDS);
    update_option('pa_portal_gcal_sync_status', array(
        'status'     => 'ok',
        'count'      => count($events),
        'updated_at' => $nowLbl,
        'error'      => '',
    ), false);

    return $events;
}

/**
 * Gabungkan kegiatan manual (`record_type='kegiatan'`) + feed Google Calendar `.ics` dengan filter privasi link Zoom internal.
 */
function pa_portal_get_calendar_events(bool $isManagerLoggedIn = false): array {
    $rows = function_exists('pa_portal_get_records') ? pa_portal_get_records('kegiatan', 200) : array();
    $tz   = function_exists('pa_sinova_timezone_info') ? (string) (pa_sinova_timezone_info()['zone'] ?? 'WIB') : 'WIB';

    $combined = array();
    foreach ((array) $rows as $r) {
        $startDate = trim((string) ($r['event_date'] ?? ''));
        if ($startDate === '') {
            continue;
        }
        $meta    = !empty($r['meta_json']) ? json_decode((string) $r['meta_json'], true) : array();
        $meta    = is_array($meta) ? $meta : array();
        $endDate = trim((string) ($meta['end_date'] ?? ''));
        if ($endDate === '' || $endDate < $startDate) {
            $endDate = $startDate;
        }
        $jam      = trim((string) ($meta['jam'] ?? '')) ?: ('08.30 ' . $tz);
        $meetUrl  = trim((string) ($meta['meeting_url'] ?? ''));
        $vis      = (($meta['link_visibility'] ?? 'public') === 'internal') ? 'internal' : 'public';
        $category = trim((string) ($r['category'] ?? '')) ?: 'Kegiatan Satker';
        $isOnline = (stripos($category, 'zoom') !== false || stripos($category, 'daring') !== false || stripos($category, 'virtual') !== false || ($meetUrl !== '' && pa_portal_is_private_meeting_url($meetUrl)));

        $combined[] = array(
            'id'              => 'rec_' . (int) ($r['id'] ?? 0),
            'source'          => 'manual',
            'title'           => (string) ($r['title'] ?? ''),
            'location'        => (string) ($r['subtitle'] ?? ''),
            'category'        => $category,
            'start_date'      => $startDate,
            'end_date'        => $endDate,
            'jam'             => $jam,
            'all_day'         => (stripos($jam, 'seharian') !== false),
            'meeting_url'     => $meetUrl,
            'link_visibility' => $vis,
            'notes'           => (string) ($meta['notes'] ?? ''),
            'is_online'       => $isOnline,
        );
    }

    foreach (pa_portal_get_synced_ics_events(false) as $icsEv) {
        if (is_array($icsEv)) {
            $combined[] = $icsEv;
        }
    }

    // Terapkan filter privasi link rapat internal agar URL/passcode Zoom internal tidak bocor ke HTML publik.
    $sanitized = array();
    foreach ($combined as $ev) {
        $isInternal = (($ev['link_visibility'] ?? 'public') === 'internal');
        $rawUrl     = (string) ($ev['meeting_url'] ?? '');
        $sanitized[] = array(
            'id'               => (string) ($ev['id'] ?? ''),
            'source'           => (string) ($ev['source'] ?? 'manual'),
            'title'            => (string) ($ev['title'] ?? ''),
            'location'         => (string) ($ev['location'] ?? ''),
            'category'         => (string) ($ev['category'] ?? 'Kegiatan Satker'),
            'start_date'       => (string) ($ev['start_date'] ?? ''),
            'end_date'         => (string) ($ev['end_date'] ?? ($ev['start_date'] ?? '')),
            'jam'              => (string) ($ev['jam'] ?? ''),
            'all_day'          => !empty($ev['all_day']),
            'meeting_url'      => ($isInternal && !$isManagerLoggedIn) ? '' : $rawUrl,
            'is_internal_link' => $isInternal && $rawUrl !== '',
            'is_online'        => !empty($ev['is_online']),
            'notes'            => (string) ($ev['notes'] ?? ''),
        );
    }

    usort($sanitized, static function (array $a, array $b): int {
        $c = strcmp($a['start_date'], $b['start_date']);
        if ($c !== 0) {
            return $c;
        }
        return strcmp($a['jam'], $b['jam']);
    });

    return $sanitized;
}

/**
 * Render widget/halaman interaktif Kalender Kegiatan & Agenda Satker (`[pa_kalender_kegiatan]`).
 * Patuh Strict CSP & Trusted Types (nonce script + manipulasi DOM murni tanpa innerHTML).
 */
function pa_portal_render_kalender_kegiatan($atts = array()): string {
    $a = shortcode_atts(array(
        'title'  => 'Kalender Kegiatan & Agenda Resmi',
        'limit'  => '12',
        'layout' => 'split',
    ), is_array($atts) ? $atts : array(), 'pa_kalender_kegiatan');

    $isMgr    = function_exists('pa_sinova_current_user_can_manage_portal') && pa_sinova_current_user_can_manage_portal();
    $events   = pa_portal_get_calendar_events($isMgr);
    $tzInfo   = function_exists('pa_sinova_timezone_info') ? pa_sinova_timezone_info() : array('tz' => 'Asia/Jakarta', 'zone' => 'WIB');
    $todayIso = function_exists('wp_date') ? wp_date('Y-m-d', null, new DateTimeZone((string) ($tzInfo['tz'] ?? 'Asia/Jakarta'))) : gmdate('Y-m-d');
    $limit    = max(2, min(40, (int) $a['limit']));
    $isCmp    = (strtolower((string) $a['layout']) === 'compact');
    $uid      = 'pa-kcal-' . wp_rand(1000, 9999);
    $nonceAtt = function_exists('pa_starter_csp_nonce') ? ' nonce="' . esc_attr((string) pa_starter_csp_nonce()) . '"' : '';
    $satker   = function_exists('pa_sinova_satker_name') ? pa_sinova_satker_name() : (get_bloginfo('name') ?: 'Pengadilan Agama');

    $monthsId = array(1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
    $tY = (int) substr($todayIso, 0, 4);
    $tM = (int) substr($todayIso, 5, 2);
    $curMonthLabel = ($monthsId[$tM] ?? 'Januari') . ' ' . $tY;

    $cats = array();
    foreach ($events as $ev) {
        $c = trim((string) ($ev['category'] ?? ''));
        if ($c !== '') {
            $cats[$c] = true;
        }
    }
    $catList = array_keys($cats);

    static $cssPrinted = false;
    $jsonPayload = wp_json_encode(array(
        'today'  => $todayIso,
        'limit'  => $limit,
        'tz'     => (string) ($tzInfo['zone'] ?? 'WIB'),
        'events' => array_values($events),
    ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

    ob_start();
    if (!$cssPrinted) {
        $cssPrinted = true;
        ?>
        <style id="pa-kcal-css">
            .pa-kcal-wrap{font-family:'Inter',system-ui,-apple-system,sans-serif;background:#fff;border:1px solid #d5e6dc;border-radius:16px;padding:18px;box-shadow:0 8px 24px -16px rgba(2,44,34,.18);margin:0 0 18px}
            .pa-kcal-head{display:flex;flex-wrap:wrap;align-items:baseline;justify-content:space-between;gap:8px;margin-bottom:14px;padding-bottom:10px;border-bottom:2px solid #e2ece6}
            .pa-kcal-title{margin:0;font-size:clamp(1.08rem,1.8vw,1.35rem);font-weight:800;color:#043927}
            .pa-kcal-sub{margin:2px 0 0;font-size:12.5px;color:#475569}
            .pa-kcal-grid-layout{display:grid;grid-template-columns:minmax(270px,360px) minmax(0,1fr);gap:18px;align-items:stretch}
            .pa-kcal-right-pane{display:flex;flex-direction:column;min-width:0;height:100%}
            .pa-kcal-upcoming{margin-top:14px;padding-top:12px;border-top:1px dashed #d5e6dc}
            .pa-kcal-upcoming-lbl{margin:0 0 8px;font-size:11px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:#64748b}
            .pa-kcal-upcoming-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(215px,1fr));gap:8px}
            .pa-kcal-up-item{display:flex;align-items:center;gap:10px;width:100%;padding:9px 11px;border:1px solid #e2ece6;border-radius:10px;background:#f8fbf9;color:#0f172a;text-align:left;cursor:pointer;font:inherit;transition:border-color 150ms ease,background-color 150ms ease,transform 120ms cubic-bezier(.23,1,.32,1)}
            .pa-kcal-up-item:hover{border-color:#056e4f;background:#ecfdf5}
            .pa-kcal-up-item:active{transform:scale(.98)}
            .pa-kcal-up-date{display:inline-flex;flex-direction:column;align-items:center;justify-content:center;min-width:44px;padding:4px 6px;border-radius:8px;background:#fff;border:1px solid #d5e6dc;color:#043927;line-height:1.1;flex-shrink:0}
            .pa-kcal-up-date strong{font-size:14px;font-weight:900;font-variant-numeric:tabular-nums}
            .pa-kcal-up-date span{font-size:9.5px;font-weight:700;text-transform:uppercase;color:#056e4f}
            .pa-kcal-up-meta{min-width:0;display:flex;flex-direction:column;gap:2px}
            .pa-kcal-up-meta strong{font-size:12.2px;font-weight:700;color:#0f172a;line-height:1.3;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
            .pa-kcal-up-meta small{font-size:11px;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
            .pa-kcal-pane-foot{margin-top:auto;padding-top:12px;border-top:1px dashed #d5e6dc;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;font-size:12px;color:#475569}
            .pa-kcal-full-link{font-weight:700;color:#056e4f !important;text-decoration:none !important;white-space:nowrap}
            .pa-kcal-full-link:hover{text-decoration:underline !important}
            html[data-pa-theme="dark"] .pa-kcal-upcoming,html[data-pa-theme="dark"] .pa-kcal-pane-foot{border-color:#2c4637;color:#cbd5e1}
            html[data-pa-theme="dark"] .pa-kcal-up-item{background:#172920;border-color:#2c4637;color:#e6f4ee}
            html[data-pa-theme="dark"] .pa-kcal-up-item:hover{background:#1f382b;border-color:#6ee7b7}
            html[data-pa-theme="dark"] .pa-kcal-up-date{background:#0d1a14;border-color:#355241;color:#E5C158}
            html[data-pa-theme="dark"] .pa-kcal-up-meta strong{color:#f0fdf4}
            html[data-pa-theme="dark"] .pa-kcal-up-meta small,html[data-pa-theme="dark"] .pa-kcal-upcoming-lbl{color:#94a3b8}
            html[data-pa-theme="dark"] .pa-kcal-full-link{color:#6ee7b7 !important}
            html[data-pa-contrast="high"] .pa-kcal-up-item{border-color:#000 !important;background:#fff !important;color:#000 !important}
            .pa-kcal-wrap.is-compact .pa-kcal-grid-layout{grid-template-columns:1fr}
            @media(max-width:860px){.pa-kcal-grid-layout{grid-template-columns:1fr}}
            .pa-kcal-card{background:#f8fbf9;border:1px solid #d5e6dc;border-radius:14px;padding:14px}
            .pa-kcal-nav{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:12px}
            .pa-kcal-month-lbl{font-size:15px;font-weight:800;color:#043927;text-align:center;flex:1}
            .pa-kcal-nav-btn{width:32px;height:32px;border-radius:999px;border:1px solid #cbd5e1;background:#fff;color:#043927;font-size:15px;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;transition:background-color .15s ease,transform .12s cubic-bezier(.23,1,.32,1)}
            .pa-kcal-nav-btn:hover{background:#ecfdf5;border-color:#056e4f}
            .pa-kcal-nav-btn:active{transform:scale(.94)}
            .pa-kcal-today-btn{padding:4px 10px;border-radius:999px;border:1px solid #cbd5e1;background:#fff;color:#056e4f;font-size:11.5px;font-weight:700;cursor:pointer}
            .pa-kcal-today-btn:hover{background:#ecfdf5}
            .pa-kcal-dow,.pa-kcal-days{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px;text-align:center}
            .pa-kcal-dow span{font-size:11px;font-weight:700;color:#64748b;padding:4px 0}
            .pa-kcal-day{position:relative;aspect-ratio:1/1;min-height:36px;border-radius:9px;border:1px solid transparent;background:transparent;color:#0f172a;font-size:13px;font-weight:600;cursor:pointer;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;padding:2px;font-variant-numeric:tabular-nums;transition:background-color .14s ease,border-color .14s ease,transform .1s cubic-bezier(.23,1,.32,1)}
            .pa-kcal-day:hover{background:#e6f4ee}
            .pa-kcal-day:active{transform:scale(.95)}
            .pa-kcal-day.is-out{color:#94a3b8;font-weight:500}
            .pa-kcal-day.is-today{background:#056e4f;color:#fff;font-weight:800}
            .pa-kcal-day.is-selected{border-color:#C9A227;box-shadow:0 0 0 2px rgba(201,162,39,.3)}
            .pa-kcal-dot{width:5px;height:5px;border-radius:50%;background:#C9A227;display:block}
            .pa-kcal-day.is-today .pa-kcal-dot{background:#fde68a}
            .pa-kcal-legend{display:flex;flex-wrap:wrap;gap:12px;margin-top:12px;padding-top:10px;border-top:1px solid #e2ece6;font-size:11.5px;color:#475569}
            .pa-kcal-leg-item{display:inline-flex;align-items:center;gap:5px}
            .pa-kcal-leg-dot{width:8px;height:8px;border-radius:50%;background:#C9A227;display:inline-block}
            .pa-kcal-leg-today{width:8px;height:8px;border-radius:3px;background:#056e4f;display:inline-block}
            .pa-kcal-agenda-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px}
            .pa-kcal-agenda-lbl{margin:0;font-size:12px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:#056e4f}
            .pa-kcal-reset-btn{border:0;background:none;padding:0;font-size:12px;font-weight:700;color:#056e4f;text-decoration:underline;cursor:pointer}
            .pa-kcal-cats{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px}
            .pa-kcal-cat-btn{padding:4px 10px;border-radius:999px;border:1px solid #cbd5e1;background:#fff;color:#334155;font-size:11.5px;font-weight:600;cursor:pointer}
            .pa-kcal-cat-btn.is-active{background:#056e4f;border-color:#056e4f;color:#fff}
            .pa-kcal-list{display:flex;flex-direction:column;gap:10px}
            .pa-kcal-item{display:grid;grid-template-columns:56px minmax(0,1fr);gap:12px;padding:12px;border:1px solid #d5e6dc;border-radius:12px;background:#fff;transition:border-color .15s ease}
            .pa-kcal-item:hover{border-color:#056e4f}
            .pa-kcal-date-box{display:flex;flex-direction:column;align-items:center;justify-content:center;border-radius:10px;background:#ecfdf5;border:1px solid #bbf7d0;color:#043927;padding:6px 4px;text-align:center}
            .pa-kcal-date-box strong{font-size:18px;font-weight:900;line-height:1.1;font-variant-numeric:tabular-nums}
            .pa-kcal-date-box span{font-size:10.5px;font-weight:700;text-transform:uppercase;color:#056e4f}
            .pa-kcal-item-title{margin:0 0 4px;font-size:14px;font-weight:800;color:#0f172a;line-height:1.35}
            .pa-kcal-meta{display:flex;flex-wrap:wrap;gap:6px 12px;font-size:12px;color:#475569}
            .pa-kcal-badges{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}
            .pa-kcal-badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;font-size:10.5px;font-weight:700;background:#f1f5f9;color:#334155;border:1px solid #e2e8f0}
            .pa-kcal-badge.is-online{background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe}
            .pa-kcal-badge.is-gcal{background:#f0fdf4;color:#166534;border-color:#bbf7d0}
            .pa-kcal-badge.is-internal{background:#fffbeb;color:#92400e;border-color:#fcd34d}
            .pa-kcal-notes{margin:6px 0 0;font-size:12px;color:#475569;line-height:1.45}
            .pa-kcal-item-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}
            .pa-kcal-act-link{display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:7px;border:1px solid #cbd5e1;background:#f8fafc;color:#043927 !important;font-size:11.5px;font-weight:700;text-decoration:none !important}
            .pa-kcal-act-link:hover{background:#ecfdf5;border-color:#056e4f}
            .pa-kcal-act-link.is-zoom{background:#056e4f;border-color:#045a40;color:#fff !important}
            .pa-kcal-empty{padding:20px 14px;border:1px dashed #cbd5e1;border-radius:12px;background:#f8fafc;text-align:center;color:#475569;font-size:13px}
            html[data-pa-theme="dark"] .pa-kcal-wrap{background:#122019;border-color:#2c4637;color:#e6f4ee}
            html[data-pa-theme="dark"] .pa-kcal-title,html[data-pa-theme="dark"] .pa-kcal-month-lbl,html[data-pa-theme="dark"] .pa-kcal-item-title{color:#f0fdf4}
            html[data-pa-theme="dark"] .pa-kcal-card,html[data-pa-theme="dark"] .pa-kcal-item{background:#172920;border-color:#2c4637}
            html[data-pa-theme="dark"] .pa-kcal-day{color:#e2e8f0}
            html[data-pa-theme="dark"] .pa-kcal-day.is-out{color:#64748b}
            html[data-pa-theme="dark"] .pa-kcal-day:hover{background:#1f382b}
            html[data-pa-theme="dark"] .pa-kcal-nav-btn,html[data-pa-theme="dark"] .pa-kcal-today-btn,html[data-pa-theme="dark"] .pa-kcal-cat-btn,html[data-pa-theme="dark"] .pa-kcal-act-link{background:#0d1a14;border-color:#355241;color:#e6f4ee !important}
            html[data-pa-theme="dark"] .pa-kcal-date-box{background:#0d1a14;border-color:#355241;color:#E5C158}
            html[data-pa-theme="dark"] .pa-kcal-meta,html[data-pa-theme="dark"] .pa-kcal-sub,html[data-pa-theme="dark"] .pa-kcal-notes,html[data-pa-theme="dark"] .pa-kcal-legend{color:#cbd5e1}
            html[data-pa-theme="dark"] .pa-kcal-empty{background:#0f1d16;border-color:#355241;color:#cbd5e1}
            html[data-pa-contrast="high"] .pa-kcal-wrap,html[data-pa-contrast="high"] .pa-kcal-card,html[data-pa-contrast="high"] .pa-kcal-item{border-color:#000 !important;background:#fff !important;color:#000 !important}
        </style>
        <?php
    }
    ?>
    <section class="pa-kcal-wrap<?php echo $isCmp ? ' is-compact' : ''; ?>" id="<?php echo esc_attr($uid); ?>" aria-label="<?php echo esc_attr((string) $a['title']); ?>">
        <div class="pa-kcal-head">
            <div>
                <h2 class="pa-kcal-title"><?php echo esc_html((string) $a['title']); ?></h2>
                <p class="pa-kcal-sub">Jadwal kegiatan dan agenda resmi <?php echo esc_html($satker); ?>.</p>
            </div>
            <button type="button" class="pa-kcal-today-btn" data-kcal-today="1">Hari Ini</button>
        </div>

        <div class="pa-kcal-grid-layout">
            <div class="pa-kcal-card">
                <div class="pa-kcal-nav">
                    <button type="button" class="pa-kcal-nav-btn" data-kcal-nav="-1" aria-label="Bulan sebelumnya">&#8249;</button>
                    <span class="pa-kcal-month-lbl" data-kcal-month-lbl="1"><?php echo esc_html($curMonthLabel); ?></span>
                    <button type="button" class="pa-kcal-nav-btn" data-kcal-nav="1" aria-label="Bulan berikutnya">&#8250;</button>
                </div>
                <div class="pa-kcal-dow" aria-hidden="true">
                    <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                </div>
                <div class="pa-kcal-days" data-kcal-days="1"></div>
                <div class="pa-kcal-legend">
                    <span class="pa-kcal-leg-item"><span class="pa-kcal-leg-dot"></span>Ada kegiatan</span>
                    <span class="pa-kcal-leg-item"><span class="pa-kcal-leg-today"></span>Hari ini</span>
                </div>
            </div>

            <div class="pa-kcal-right-pane">
                <div class="pa-kcal-agenda-head">
                    <h3 class="pa-kcal-agenda-lbl" data-kcal-agenda-lbl="1">Agenda Terjadwal</h3>
                    <button type="button" class="pa-kcal-reset-btn" data-kcal-clear-date="1" hidden>Tampilkan satu bulan</button>
                </div>
                <?php if (count($catList) > 1) : ?>
                    <div class="pa-kcal-cats" data-kcal-cats="1">
                        <button type="button" class="pa-kcal-cat-btn is-active" data-kcal-cat="">Semua</button>
                        <?php foreach ($catList as $catLbl) : ?>
                            <button type="button" class="pa-kcal-cat-btn" data-kcal-cat="<?php echo esc_attr($catLbl); ?>"><?php echo esc_html($catLbl); ?></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="pa-kcal-list" data-kcal-list="1">
                    <?php
                    $monthsShortId = array(1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des');
                    $mFirstIso     = sprintf('%04d-%02d-01', $tY, $tM);
                    $mLastIso      = sprintf('%04d-%02d-%02d', $tY, $tM, (int) gmdate('t', strtotime($mFirstIso)));
                    $ssrEvents     = array();
                    foreach ($events as $evItem) {
                        $sIso = (string) ($evItem['start_date'] ?? '');
                        $eIso = (string) ($evItem['end_date'] ?? $sIso);
                        if ($sIso !== '' && $sIso <= $mLastIso && $eIso >= $mFirstIso) {
                            $ssrEvents[] = $evItem;
                            if (count($ssrEvents) >= $limit) {
                                break;
                            }
                        }
                    }
                    if (empty($ssrEvents)) : ?>
                        <div class="pa-kcal-empty"><?php echo empty($events) ? 'Belum ada agenda kegiatan yang dipublikasikan pada kalender ini.' : ('Belum ada kegiatan terjadwal pada bulan ' . esc_html($curMonthLabel) . '.'); ?></div>
                    <?php else :
                        foreach ($ssrEvents as $evItem) :
                            $sParts = explode('-', (string) ($evItem['start_date'] ?? ''));
                            $sDay   = isset($sParts[2]) ? (int) $sParts[2] : 0;
                            $sMon   = isset($sParts[1]) ? ($monthsShortId[(int) $sParts[1]] ?? '') : '';
                            $eIso   = (string) ($evItem['end_date'] ?? '');
                            $sIso   = (string) ($evItem['start_date'] ?? '');
                            $evCat  = (string) ($evItem['category'] ?? '');
                            $evUrl  = (string) ($evItem['meeting_url'] ?? '');
                    ?>
                        <article class="pa-kcal-item">
                            <div class="pa-kcal-date-box">
                                <strong><?php echo esc_html($sDay > 0 ? (string) $sDay : '-'); ?></strong>
                                <span><?php echo esc_html($sMon); ?></span>
                            </div>
                            <div>
                                <h4 class="pa-kcal-item-title"><?php echo esc_html((string) ($evItem['title'] ?? 'Kegiatan')); ?></h4>
                                <div class="pa-kcal-meta">
                                    <?php if (!empty($evItem['jam'])) : ?><span>🕒 <?php echo esc_html((string) $evItem['jam']); ?></span><?php endif; ?>
                                    <?php if ($eIso !== '' && $eIso !== $sIso) :
                                        $eParts = explode('-', $eIso);
                                        $eLabel = (isset($eParts[2]) ? (int) $eParts[2] : '') . ' ' . ($monthsShortId[(int) ($eParts[1] ?? 1)] ?? '') . ' ' . ($eParts[0] ?? '');
                                    ?><span>📅 s.d. <?php echo esc_html(trim($eLabel)); ?></span><?php endif; ?>
                                    <?php if (!empty($evItem['location'])) : ?><span>📍 <?php echo esc_html((string) $evItem['location']); ?></span><?php endif; ?>
                                </div>
                                <div class="pa-kcal-badges">
                                    <?php if ($evCat !== '') : ?><span class="pa-kcal-badge<?php echo !empty($evItem['is_online']) ? ' is-online' : ''; ?>"><?php echo !empty($evItem['is_online']) ? ('💻 ' . esc_html($evCat)) : esc_html($evCat); ?></span><?php endif; ?>
                                    <?php if (($evItem['source'] ?? '') === 'gcal_ics') : ?><span class="pa-kcal-badge is-gcal">Google Calendar</span><?php endif; ?>
                                    <?php if (!empty($evItem['is_internal_link'])) : ?><span class="pa-kcal-badge is-internal"><?php echo $evUrl !== '' ? '🔒 Link Internal (Admin)' : '🔒 Tautan Rapat Internal'; ?></span><?php endif; ?>
                                </div>
                                <?php if (!empty($evItem['notes'])) : ?><p class="pa-kcal-notes"><?php echo esc_html((string) $evItem['notes']); ?></p><?php endif; ?>
                                <?php if ($evUrl !== '' && preg_match('#^https?://#i', $evUrl)) : ?>
                                    <div class="pa-kcal-item-actions">
                                        <a class="pa-kcal-act-link is-zoom" href="<?php echo esc_url($evUrl); ?>" target="_blank" rel="noopener noreferrer"><?php echo !empty($evItem['is_online']) ? 'Buka Tautan / Zoom ↗' : 'Info / Tautan ↗'; ?></a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; endif; ?>
                </div>
                <?php
                $ssrOthers = array();
                if (count($ssrEvents) < 3 && count($events) > count($ssrEvents)) {
                    $seenSsr = array();
                    foreach ($ssrEvents as $se) {
                        $seenSsr[(string) ($se['start_date'] ?? '') . '|' . (string) ($se['title'] ?? '')] = true;
                    }
                    $upBucket = array();
                    $pastBucket = array();
                    foreach ($events as $evO) {
                        $okKey = (string) ($evO['start_date'] ?? '') . '|' . (string) ($evO['title'] ?? '');
                        if (isset($seenSsr[$okKey])) {
                            continue;
                        }
                        if ((string) ($evO['start_date'] ?? '') >= $todayIso) {
                            $upBucket[] = $evO;
                        } else {
                            $pastBucket[] = $evO;
                        }
                    }
                    usort($upBucket, static function (array $a, array $b): int {
                        return strcmp((string) ($a['start_date'] ?? ''), (string) ($b['start_date'] ?? ''));
                    });
                    usort($pastBucket, static function (array $a, array $b): int {
                        return strcmp((string) ($b['start_date'] ?? ''), (string) ($a['start_date'] ?? ''));
                    });
                    $ssrOthers = array_slice(array_merge($upBucket, $pastBucket), 0, 3);
                }
                $calFullPageUrl = function_exists('pa_sinova_resolve_page_url') ? pa_sinova_resolve_page_url('kalender-kegiatan') : home_url('/kalender-kegiatan/');
                $isCalPageNow   = function_exists('is_page') && is_page('kalender-kegiatan');
                ?>
                <div class="pa-kcal-upcoming" data-kcal-upcoming="1"<?php echo empty($ssrOthers) ? ' hidden' : ''; ?>>
                    <h4 class="pa-kcal-upcoming-lbl">Agenda Lainnya / Mendatang</h4>
                    <div class="pa-kcal-upcoming-list" data-kcal-upcoming-list="1">
                        <?php foreach ($ssrOthers as $ov) :
                            $oParts = explode('-', (string) ($ov['start_date'] ?? ''));
                            $oYear  = $oParts[0] ?? '';
                            $oDay   = isset($oParts[2]) ? (int) $oParts[2] : 0;
                            $oMon   = isset($oParts[1]) ? ($monthsShortId[(int) $oParts[1]] ?? '') : '';
                            $oLoc   = trim((string) ($ov['location'] ?? ($ov['category'] ?? '')));
                            $oSub   = trim(($oYear !== '' ? $oYear . ' · ' : '') . $oLoc, ' ·');
                        ?>
                            <button type="button" class="pa-kcal-up-item" data-kcal-jump="<?php echo esc_attr((string) ($ov['start_date'] ?? '')); ?>">
                                <span class="pa-kcal-up-date"><strong><?php echo esc_html($oDay > 0 ? (string) $oDay : '-'); ?></strong><span><?php echo esc_html($oMon); ?></span></span>
                                <span class="pa-kcal-up-meta"><strong><?php echo esc_html((string) ($ov['title'] ?? 'Agenda')); ?></strong><small><?php echo esc_html($oSub); ?></small></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="pa-kcal-pane-foot">
                    <span data-kcal-total-lbl="1"><?php echo esc_html(sprintf('Total %d agenda tercatat', count($events))); ?></span>
                    <?php if (!$isCalPageNow && $calFullPageUrl !== '') : ?>
                        <a class="pa-kcal-full-link" href="<?php echo esc_url($calFullPageUrl); ?>">Lihat Halaman Kalender Penuh →</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <script type="application/json" class="pa-kcal-data"><?php echo $jsonPayload ?: '{}'; ?></script>
    </section>
    <script<?php echo $nonceAtt; ?>>
    (function(){
        var root = document.getElementById(<?php echo wp_json_encode($uid); ?>);
        if (!root) return;
        var dataEl = root.querySelector('.pa-kcal-data');
        if (!dataEl) return;
        var payload = {};
        try { payload = JSON.parse(dataEl.textContent || '{}'); } catch (e) { payload = {}; }
        var events = Array.isArray(payload.events) ? payload.events : [];
        var today = String(payload.today || '');
        var limit = parseInt(payload.limit || 12, 10) || 12;
        var months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        var monthsShort = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

        var ty = parseInt(today.slice(0,4), 10) || new Date().getFullYear();
        var tm = (parseInt(today.slice(5,7), 10) || (new Date().getMonth() + 1)) - 1;
        var curY = ty, curM = tm, selectedDate = '', selectedCat = '';

        var daysBox = root.querySelector('[data-kcal-days]');
        var mLbl = root.querySelector('[data-kcal-month-lbl]');
        var listBox = root.querySelector('[data-kcal-list]');
        var upBox = root.querySelector('[data-kcal-upcoming]');
        var upList = root.querySelector('[data-kcal-upcoming-list]');
        var aLbl = root.querySelector('[data-kcal-agenda-lbl]');
        var clearBtn = root.querySelector('[data-kcal-clear-date]');

        function pad2(n){ return n < 10 ? ('0' + n) : String(n); }
        function isoOf(y, m, d){ return y + '-' + pad2(m + 1) + '-' + pad2(d); }
        function coversDate(ev, iso){
            var s = String(ev.start_date || ''), e = String(ev.end_date || s);
            return s !== '' && iso >= s && iso <= e;
        }
        function inMonth(ev, y, m){
            var first = isoOf(y, m, 1);
            var lastDay = new Date(y, m + 1, 0).getDate();
            var last = isoOf(y, m, lastDay);
            var s = String(ev.start_date || ''), e = String(ev.end_date || s);
            return s !== '' && s <= last && e >= first;
        }
        function gcalAddUrl(ev){
            var s = String(ev.start_date || '').replace(/-/g, '');
            var e = String(ev.end_date || ev.start_date || '').replace(/-/g, '');
            var nextDay = e;
            if (e.length === 8) {
                var dt = new Date(parseInt(e.slice(0,4),10), parseInt(e.slice(4,6),10)-1, parseInt(e.slice(6,8),10) + 1);
                nextDay = dt.getFullYear() + pad2(dt.getMonth()+1) + pad2(dt.getDate());
            }
            var qs = 'action=TEMPLATE&text=' + encodeURIComponent(String(ev.title || '')) +
                '&dates=' + encodeURIComponent(s + '/' + nextDay) +
                (ev.location ? ('&location=' + encodeURIComponent(String(ev.location))) : '') +
                (ev.notes ? ('&details=' + encodeURIComponent(String(ev.notes))) : '');
            return 'https://calendar.google.com/calendar/render?' + qs;
        }
        function clearEl(el){ while (el.firstChild) el.removeChild(el.firstChild); }
        function mk(tag, cls, txt){
            var el = document.createElement(tag);
            if (cls) el.className = cls;
            if (txt !== undefined && txt !== null) el.textContent = String(txt);
            return el;
        }

        function renderCalendar(){
            if (!daysBox) return;
            clearEl(daysBox);
            if (mLbl) mLbl.textContent = months[curM] + ' ' + curY;
            var firstDow = new Date(curY, curM, 1).getDay();
            var offset = (firstDow + 6) % 7;
            var dim = new Date(curY, curM + 1, 0).getDate();
            var prevDim = new Date(curY, curM, 0).getDate();
            var cells = 42;

            for (var i = 0; i < cells; i++) {
                var cy = curY, cm = curM, cd = 1, isOut = false;
                if (i < offset) {
                    isOut = true; cd = prevDim - offset + 1 + i;
                    cm = curM - 1; if (cm < 0) { cm = 11; cy = curY - 1; }
                } else if (i >= offset + dim) {
                    isOut = true; cd = i - (offset + dim) + 1;
                    cm = curM + 1; if (cm > 11) { cm = 0; cy = curY + 1; }
                } else {
                    cd = i - offset + 1;
                }
                var iso = isoOf(cy, cm, cd);
                var hasEv = events.some(function(ev){
                    if (selectedCat && String(ev.category || '') !== selectedCat) return false;
                    return coversDate(ev, iso);
                });
                var btn = mk('button', 'pa-kcal-day');
                btn.type = 'button';
                if (isOut) btn.classList.add('is-out');
                if (iso === today) btn.classList.add('is-today');
                if (iso === selectedDate) btn.classList.add('is-selected');
                btn.setAttribute('aria-label', cd + ' ' + months[cm] + ' ' + cy + (hasEv ? ' (ada kegiatan)' : ''));
                btn.appendChild(mk('span', '', cd));
                if (hasEv) btn.appendChild(mk('span', 'pa-kcal-dot'));
                (function(targetIso, yVal, mVal, outFlag){
                    btn.addEventListener('click', function(){
                        if (outFlag) { curY = yVal; curM = mVal; }
                        selectedDate = (selectedDate === targetIso) ? '' : targetIso;
                        renderCalendar();
                        renderList();
                    });
                })(iso, cy, cm, isOut);
                daysBox.appendChild(btn);
            }
        }

        function renderList(){
            if (!listBox) return;
            clearEl(listBox);
            if (aLbl) {
                if (selectedDate) {
                    var dp = selectedDate.split('-');
                    aLbl.textContent = 'Agenda ' + parseInt(dp[2],10) + ' ' + months[parseInt(dp[1],10)-1] + ' ' + dp[0];
                } else {
                    aLbl.textContent = 'Agenda ' + months[curM] + ' ' + curY;
                }
            }
            if (clearBtn) clearBtn.hidden = !selectedDate;

            var filtered = events.filter(function(ev){
                if (selectedCat && String(ev.category || '') !== selectedCat) return false;
                return selectedDate ? coversDate(ev, selectedDate) : inMonth(ev, curY, curM);
            }).slice(0, limit);

            if (!filtered.length) {
                listBox.appendChild(mk('div', 'pa-kcal-empty', selectedDate ? 'Tidak ada kegiatan terjadwal pada tanggal ini.' : 'Belum ada kegiatan terjadwal pada bulan ' + months[curM] + ' ' + curY + '.'));
            } else {
                filtered.forEach(function(ev){
                    var item = mk('article', 'pa-kcal-item');
                    var sd = String(ev.start_date || '').split('-');
                    var dBox = mk('div', 'pa-kcal-date-box');
                    dBox.appendChild(mk('strong', '', sd[2] ? parseInt(sd[2],10) : '-'));
                    dBox.appendChild(mk('span', '', sd[1] ? monthsShort[parseInt(sd[1],10)-1] : ''));
                    item.appendChild(dBox);

                    var body = mk('div', '');
                    body.appendChild(mk('h4', 'pa-kcal-item-title', ev.title || 'Kegiatan'));

                    var meta = mk('div', 'pa-kcal-meta');
                    if (ev.jam) meta.appendChild(mk('span', '', '🕒 ' + ev.jam));
                    if (ev.end_date && ev.end_date !== ev.start_date) {
                        var ed = String(ev.end_date).split('-');
                        meta.appendChild(mk('span', '', '📅 s.d. ' + parseInt(ed[2],10) + ' ' + monthsShort[parseInt(ed[1],10)-1] + ' ' + ed[0]));
                    }
                    if (ev.location) meta.appendChild(mk('span', '', '📍 ' + ev.location));
                    body.appendChild(meta);

                    var badges = mk('div', 'pa-kcal-badges');
                    if (ev.category) badges.appendChild(mk('span', 'pa-kcal-badge' + (ev.is_online ? ' is-online' : ''), ev.is_online ? ('💻 ' + ev.category) : ev.category));
                    if (ev.source === 'gcal_ics') badges.appendChild(mk('span', 'pa-kcal-badge is-gcal', 'Google Calendar'));
                    if (ev.is_internal_link) {
                        badges.appendChild(mk('span', 'pa-kcal-badge is-internal', ev.meeting_url ? '🔒 Link Internal (Admin)' : '🔒 Tautan Rapat Internal'));
                    }
                    body.appendChild(badges);

                    if (ev.notes) body.appendChild(mk('p', 'pa-kcal-notes', ev.notes));

                    var acts = mk('div', 'pa-kcal-item-actions');
                    if (ev.meeting_url) {
                        var safeU = String(ev.meeting_url);
                        if (/^https?:\/\//i.test(safeU)) {
                            var zoomA = mk('a', 'pa-kcal-act-link is-zoom', ev.is_online ? 'Buka Tautan / Zoom ↗' : 'Info / Tautan ↗');
                            zoomA.href = safeU;
                            zoomA.target = '_blank';
                            zoomA.rel = 'noopener noreferrer';
                            acts.appendChild(zoomA);
                        }
                    }
                    var addCal = mk('a', 'pa-kcal-act-link', '+ Google Calendar');
                    addCal.href = gcalAddUrl(ev);
                    addCal.target = '_blank';
                    addCal.rel = 'noopener noreferrer';
                    acts.appendChild(addCal);
                    body.appendChild(acts);

                    item.appendChild(body);
                    listBox.appendChild(item);
                });
            }

            if (upBox && upList) {
                clearEl(upList);
                var shownKeys = {};
                filtered.forEach(function(ev){ shownKeys[(ev.start_date || '') + '|' + (ev.title || '')] = true; });
                var pool = events.filter(function(ev){
                    if (selectedCat && String(ev.category || '') !== selectedCat) return false;
                    return !shownKeys[(ev.start_date || '') + '|' + (ev.title || '')];
                });
                if (filtered.length < 3 && pool.length) {
                    var upArr = pool.filter(function(ev){ return String(ev.start_date || '') >= today; }).sort(function(a,b){ return String(a.start_date || '').localeCompare(String(b.start_date || '')); });
                    var pastArr = pool.filter(function(ev){ return String(ev.start_date || '') < today; }).sort(function(a,b){ return String(b.start_date || '').localeCompare(String(a.start_date || '')); });
                    var picks = upArr.concat(pastArr).slice(0, 3);
                    picks.forEach(function(ov){
                        var sp = String(ov.start_date || '').split('-');
                        var b = mk('button', 'pa-kcal-up-item');
                        b.type = 'button';
                        var db = mk('span', 'pa-kcal-up-date');
                        db.appendChild(mk('strong', '', sp[2] ? parseInt(sp[2], 10) : '-'));
                        db.appendChild(mk('span', '', sp[1] ? monthsShort[parseInt(sp[1], 10) - 1] : ''));
                        var mt = mk('span', 'pa-kcal-up-meta');
                        mt.appendChild(mk('strong', '', ov.title || 'Agenda'));
                        var subTxt = (sp[0] ? (sp[0] + ' · ') : '') + (ov.location || ov.category || '');
                        mt.appendChild(mk('small', '', subTxt.replace(/\s*·\s*$/, '')));
                        b.appendChild(db);
                        b.appendChild(mt);
                        b.addEventListener('click', function(){
                            if (sp.length === 3) {
                                curY = parseInt(sp[0], 10) || curY;
                                curM = (parseInt(sp[1], 10) || 1) - 1;
                                selectedDate = String(ov.start_date || '');
                                renderCalendar();
                                renderList();
                            }
                        });
                        upList.appendChild(b);
                    });
                    upBox.hidden = false;
                } else {
                    upBox.hidden = true;
                }
            }
        }

        root.querySelectorAll('[data-kcal-nav]').forEach(function(btn){
            btn.addEventListener('click', function(){
                var step = parseInt(btn.getAttribute('data-kcal-nav') || '0', 10);
                curM += step;
                if (curM < 0) { curM = 11; curY--; }
                if (curM > 11) { curM = 0; curY++; }
                selectedDate = '';
                renderCalendar();
                renderList();
            });
        });
        var tBtn = root.querySelector('[data-kcal-today]');
        if (tBtn) {
            tBtn.addEventListener('click', function(){
                curY = ty; curM = tm; selectedDate = today;
                renderCalendar();
                renderList();
            });
        }
        if (clearBtn) {
            clearBtn.addEventListener('click', function(){
                selectedDate = '';
                renderCalendar();
                renderList();
            });
        }
        root.querySelectorAll('[data-kcal-cat]').forEach(function(btn){
            btn.addEventListener('click', function(){
                selectedCat = btn.getAttribute('data-kcal-cat') || '';
                root.querySelectorAll('[data-kcal-cat]').forEach(function(x){ x.classList.remove('is-active'); });
                btn.classList.add('is-active');
                renderCalendar();
                renderList();
            });
        });

        renderCalendar();
        renderList();
    })();
    </script>
    <?php
    return (string) ob_get_clean();
}
add_shortcode('pa_kalender_kegiatan', 'pa_portal_render_kalender_kegiatan');
