<?php
/**
 * Module Name: PA SINOVA — Daftar Perkara Live SIPP (Elegan, Cepat & Responsif)
 * Description: Menampilkan daftar perkara terbaru secara elegan (default 7 perkara) langsung dari {sipp_url}/list_perkara dengan cache persisten non-blokir, WP-Cron 15 menit, pencarian instan, dan tampilan kartu mobile.
 * Version: 3.1
 */

defined('ABSPATH') || exit;

if (!function_exists('pa_sipp_list_perkara_resolve_url')) {
    function pa_sipp_list_perkara_resolve_url(string $overrideUrl = ''): string {
        $raw = trim($overrideUrl);
        if ($raw === '' && function_exists('pa_sinova_get_settings')) {
            $cfg = pa_sinova_get_settings();
            $raw = trim((string) ($cfg['sipp_url'] ?? ''));
        }
        if ($raw === '' || stripos($raw, 'pa-contoh') !== false) {
            return '';
        }
        $clean = esc_url_raw($raw, array('http', 'https'));
        if ($clean === '') {
            return '';
        }
        $parts = wp_parse_url($clean);
        if (empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }
        $base = $parts['scheme'] . '://' . $parts['host'] . (!empty($parts['port']) ? ':' . (int) $parts['port'] : '');
        if (stripos($clean, 'list_perkara') !== false) {
            return $clean;
        }
        return rtrim($base, '/') . '/list_perkara';
    }
}

if (!function_exists('pa_sipp_list_perkara_parse_html')) {
    function pa_sipp_list_perkara_parse_html(string $html, string $baseUrl, int $limit = 50): array {
        $items = array();
        if (trim($html) === '') {
            return $items;
        }
        $tblHtml = '';
        if (preg_match('/<table[^>]*id=["\']tablePerkaraAll["\'][^>]*>(.*?)<\/table>/is', $html, $m)) {
            $tblHtml = $m[1];
        } elseif (preg_match('/<table[^>]*>(.*?)<\/table>/is', $html, $m)) {
            $tblHtml = $m[1];
        }
        if ($tblHtml === '') {
            return $items;
        }
        if (!preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $tblHtml, $trMatches)) {
            return $items;
        }
        foreach ($trMatches[1] as $idx => $tr) {
            if ($idx === 0 && stripos($tr, '<th') !== false) {
                continue;
            }
            if (!preg_match_all('/<td[^>]*>(.*?)<\/td>/is', $tr, $tdMatches)) {
                continue;
            }
            $cells = $tdMatches[1];
            if (count($cells) < 6) {
                continue;
            }
            $clean = static function (string $s): string {
                $t = wp_strip_all_tags(html_entity_decode($s, ENT_QUOTES, 'UTF-8'));
                return trim((string) preg_replace('/\s+/', ' ', $t));
            };
            $nomor = $clean($cells[1]);
            if ($nomor === '' || stripos($nomor, 'nomor perkara') !== false) {
                continue;
            }
            $detailUrl = '';
            $lastCell  = $cells[count($cells) - 1];
            if (preg_match('/href=["\']([^"\']+)["\']/i', $lastCell, $hm)) {
                $href = trim(html_entity_decode($hm[1], ENT_QUOTES, 'UTF-8'));
                if (preg_match('#^https?://[a-z0-9.-]+\.[a-z]{2,}(?::\d+)?(?:/|\?|$)#i', $href)) {
                    $detailUrl = $href;
                } elseif (strpos($href, '//') === 0 && preg_match('#^//[a-z0-9.-]+\.[a-z]{2,}#i', $href)) {
                    $scheme    = (string) (wp_parse_url($baseUrl, PHP_URL_SCHEME) ?: 'https');
                    $detailUrl = $scheme . ':' . $href;
                } else {
                    $rel       = (string) preg_replace('#^https?:/+#i', '', $href);
                    $detailUrl = rtrim($baseUrl, '/') . '/' . ltrim($rel, '/');
                }
            }
            $items[] = array(
                'no'          => $clean($cells[0]),
                'nomor'       => $nomor,
                'tanggal'     => $clean($cells[2]),
                'klasifikasi' => $clean($cells[3]),
                'pihak'       => $clean($cells[4]),
                'status'      => $clean($cells[5]),
                'lama'        => isset($cells[6]) ? $clean($cells[6]) : '',
                'detail_url'  => esc_url_raw($detailUrl, array('http', 'https')),
            );
            if (count($items) >= $limit) {
                break;
            }
        }
        return $items;
    }
}

if (!function_exists('pa_sipp_list_perkara_fetch')) {
    function pa_sipp_list_perkara_fetch(string $overrideUrl = '', int $limit = 5, bool $allowSyncFetch = false, bool $force = false): array {
        $targetUrl = pa_sipp_list_perkara_resolve_url($overrideUrl);
        if ($targetUrl === '') {
            return array('ok' => false, 'url' => '', 'items' => array(), 'fetched_at' => '', 'pending' => false, 'error' => 'URL SIPP belum diatur pada Identitas Satker.');
        }

        $urlHash  = md5($targetUrl);
        $cacheKey = 'pa_sipp_lp_v3_' . $urlHash;
        $errKey   = 'pa_sipp_lp_err_' . $urlHash;

        if (!$force) {
            $cached = get_transient($cacheKey);
            if (is_array($cached) && isset($cached['items'])) {
                $cached['items']   = array_slice((array) $cached['items'], 0, max(1, $limit));
                $cached['pending'] = false;
                return $cached;
            }
        }

        $persisted    = get_option('pa_sipp_lp_persisted_v1', array());
        $hasPersisted = is_array($persisted) && ($persisted['url_hash'] ?? '') === $urlHash && !empty($persisted['items']);

        if (!$force && (!$allowSyncFetch || get_transient($errKey))) {
            if (!get_transient($errKey) && function_exists('wp_next_scheduled') && !wp_next_scheduled('pa_sipp_lp_cron_refresh')) {
                wp_schedule_single_event(time() + 1, 'pa_sipp_lp_cron_refresh');
            }
            if ($hasPersisted) {
                return array(
                    'ok'         => true,
                    'url'        => $targetUrl,
                    'items'      => array_slice((array) $persisted['items'], 0, max(1, $limit)),
                    'fetched_at' => (string) ($persisted['fetched_at'] ?? (function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d M Y H:i') : wp_date('d M Y H:i') . ' WIB')),
                    'pending'    => !get_transient($errKey),
                    'stale'      => true,
                    'error'      => '',
                );
            }
            return array(
                'ok'         => false,
                'url'        => $targetUrl,
                'items'      => array(),
                'fetched_at' => '',
                'pending'    => !get_transient($errKey),
                'error'      => get_transient($errKey)
                    ? 'SIPP Web sedang tidak dapat dijangkau sementara.'
                    : 'Memuat data perkara terbaru dari SIPP...',
            );
        }

        $parts   = wp_parse_url($targetUrl);
        $baseUrl = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '');
        $resp    = wp_remote_get($targetUrl, array(
            'timeout'     => 6,
            'redirection' => 3,
            'sslverify'   => false,
            'headers'     => array('User-Agent' => 'Mozilla/5.0 (compatible; PA-SINOVA-SIPP/3.1)'),
        ));
        if (is_wp_error($resp)) {
            set_transient($errKey, 1, 5 * MINUTE_IN_SECONDS);
            if ($hasPersisted) {
                $fallback = array(
                    'ok'         => true,
                    'url'        => $targetUrl,
                    'items'      => array_slice((array) $persisted['items'], 0, max(1, $limit)),
                    'fetched_at' => (string) ($persisted['fetched_at'] ?? ''),
                    'pending'    => false,
                    'stale'      => true,
                    'error'      => '',
                );
                set_transient($cacheKey, array_merge($fallback, array('items' => (array) $persisted['items'])), 5 * MINUTE_IN_SECONDS);
                return $fallback;
            }
            return array('ok' => false, 'url' => $targetUrl, 'items' => array(), 'fetched_at' => (function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d M Y H:i') : wp_date('d M Y H:i') . ' WIB'), 'pending' => false, 'error' => 'SIPP Web tidak dapat dijangkau sementara.');
        }

        $code  = (int) wp_remote_retrieve_response_code($resp);
        $body  = (string) wp_remote_retrieve_body($resp);
        $items = ($code >= 200 && $code < 400) ? pa_sipp_list_perkara_parse_html($body, $baseUrl, 50) : array();
        $nowWib = function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d M Y H:i') : (wp_date('d M Y H:i') . ' WIB');

        if (!empty($items)) {
            delete_transient($errKey);
            $full = array(
                'ok'         => true,
                'url'        => $targetUrl,
                'url_hash'   => $urlHash,
                'items'      => $items,
                'fetched_at' => $nowWib,
                'pending'    => false,
                'error'      => '',
            );
            set_transient($cacheKey, $full, 15 * MINUTE_IN_SECONDS);
            update_option('pa_sipp_lp_persisted_v1', $full, false);
            $full['items'] = array_slice($items, 0, max(1, $limit));
            return $full;
        }

        set_transient($errKey, 1, 5 * MINUTE_IN_SECONDS);
        if ($hasPersisted) {
            $fallback = array(
                'ok'         => true,
                'url'        => $targetUrl,
                'items'      => array_slice((array) $persisted['items'], 0, max(1, $limit)),
                'fetched_at' => (string) ($persisted['fetched_at'] ?? $nowWib),
                'pending'    => false,
                'stale'      => true,
                'error'      => '',
            );
            return $fallback;
        }

        return array(
            'ok'         => false,
            'url'        => $targetUrl,
            'items'      => array(),
            'fetched_at' => $nowWib,
            'pending'    => false,
            'error'      => 'Belum ada data perkara publik yang terbaca dari SIPP.',
        );
    }
}

add_action('pa_sipp_lp_cron_refresh', static function () {
    pa_sipp_list_perkara_fetch('', 50, true, true);
});

add_action('rest_api_init', static function () {
    register_rest_route('pa-portal/v1', '/sipp-perkara', array(
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'callback'            => static function ($request) {
            $lim  = (is_object($request) && method_exists($request, 'get_param')) ? (int) $request->get_param('limit') : 25;
            $lim  = ($lim >= 3 && $lim <= 50) ? $lim : 25;
            $data = pa_sipp_list_perkara_fetch('', $lim, true, false);
            return new WP_REST_Response($data, 200);
        },
    ));
});

if (!function_exists('pa_sipp_list_perkara_render')) {
    function pa_sipp_list_perkara_render(array $atts = array()): string {
        $a = shortcode_atts(array(
            'limit'    => 5,
            'title'    => 'Daftar Perkara Terbaru (Live SIPP)',
            'url'      => '',
            'ticker'   => '1',
            'interval' => 3200,
        ), $atts, 'pa_sipp_list_perkara');

        $defaultLimit = max(3, min(25, (int) $a['limit']));
        $tickerOn     = ((string) $a['ticker'] !== '0');
        $intervalMs   = max(1800, min(10000, (int) $a['interval']));
        $fetchLimit   = max(25, $defaultLimit);
        $data         = pa_sipp_list_perkara_fetch((string) $a['url'], $fetchLimit, false);
        $items        = (array) ($data['items'] ?? array());
        $sippUrl      = (string) ($data['url'] ?? '');
        $uid          = 'pa-sipp-lp-' . wp_rand(1000, 9999);
        $needsHyd     = (empty($items) && !empty($data['pending']) && $sippUrl !== '' && trim((string) $a['url']) === '');

        $limitChoices = array(5, 7, 10, 15, 20, 25);
        if (!in_array($defaultLimit, $limitChoices, true)) {
            $limitChoices[] = $defaultLimit;
            sort($limitChoices, SORT_NUMERIC);
        }
        $shownInit = min($defaultLimit, count($items));

        $klasSet = array();
        foreach ($items as $it) {
            if (!empty($it['klasifikasi'])) {
                $klasSet[$it['klasifikasi']] = ($klasSet[$it['klasifikasi']] ?? 0) + 1;
            }
        }
        arsort($klasSet);
        $topKlas   = array_slice(array_keys($klasSet), 0, 5);
        $nonceAttr = function_exists('pa_starter_csp_nonce') ? ' nonce="' . esc_attr(pa_starter_csp_nonce()) . '"' : '';

        static $cssEmitted = false;
        ob_start();
        if (!$cssEmitted) :
            $cssEmitted = true;
            ?>
            <style id="pa-sipp-lp-css">
                .pa-slp-wrap{background:#fff;border:1px solid #d5e6dc;border-top:4px solid #056e4f;border-radius:14px;padding:16px 18px;box-shadow:0 10px 26px -18px rgba(2,44,34,.22)}
                .pa-slp-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}
                .pa-slp-title-grp{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
                .pa-slp-title{margin:0;font-size:17px;font-weight:800;color:#043927;letter-spacing:-.01em}
                .pa-slp-live{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:999px;background:#ecfdf5;border:1px solid #86efac;color:#065f46;font-size:11px;font-weight:800}
                .pa-slp-ext{display:inline-flex;align-items:center;gap:5px;padding:6px 13px;border-radius:8px;background:#056e4f;color:#fff !important;font-size:12px;font-weight:700;text-decoration:none !important;transition:background-color .15s}
                .pa-slp-ext:hover{background:#043927}
                .pa-slp-bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px 10px;margin-bottom:12px}
                .pa-slp-controls-left{display:flex;flex-wrap:wrap;align-items:center;gap:8px;flex:1 1 260px}
                .pa-slp-search{flex:1;min-width:190px;max-width:320px;padding:7px 11px;border:1px solid #cbd5e1;border-radius:8px;font-size:12.5px;background:#f8fafc;color:#0f172a}
                .pa-slp-search:focus{outline:none;border-color:#056e4f;background:#fff}
                .pa-slp-limit-wrap{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border:1px solid #cbd5e1;border-radius:8px;background:#f8fafc;color:#334155;font-size:12px;font-weight:700;white-space:nowrap}
                .pa-slp-limit{border:0;background:transparent;color:#043927;font-size:12px;font-weight:800;cursor:pointer;padding:2px 4px}
                .pa-slp-limit:focus{outline:none}
                .pa-slp-tick-btn{display:inline-flex;align-items:center;gap:4px;padding:6px 10px;border:1px solid #cbd5e1;border-radius:8px;background:#ecfdf5;color:#065f46;font-size:11.5px;font-weight:700;cursor:pointer;white-space:nowrap;transition:all .15s}
                .pa-slp-tick-btn:hover{border-color:#056e4f}
                .pa-slp-tick-btn.is-paused{background:#f8fafc;color:#475569}
                .pa-slp-pills{display:flex;flex-wrap:wrap;gap:5px}
                .pa-slp-pill{padding:5px 10px;border-radius:999px;border:1px solid #cbd5e1;background:#fff;color:#334155;font-size:11.5px;font-weight:700;cursor:pointer;transition:all .15s}
                .pa-slp-pill.is-active,.pa-slp-pill:hover{background:#056e4f;border-color:#056e4f;color:#fff}
                .pa-slp-tbl-wrap{width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch;border:1px solid #e2e8f0;border-radius:10px}
                .pa-slp-tbl-wrap.is-ticker{overflow-y:hidden;position:relative;transition:max-height .32s ease}
                .pa-slp-tbl{width:100%;border-collapse:collapse;font-size:12.8px;font-variant-numeric:tabular-nums}
                .pa-slp-tbl thead{position:relative;z-index:3}
                .pa-slp-tbl th{background:#043927;color:#fff;font-weight:700;text-align:left;padding:9px 12px;font-size:11.5px;letter-spacing:.03em;text-transform:uppercase;white-space:nowrap;position:sticky;top:0;z-index:3}
                .pa-slp-tbl td{padding:8px 12px;border-bottom:1px solid #edf2f7;vertical-align:middle;color:#1e293b}
                .pa-slp-tbl tbody tr:last-child td{border-bottom:0}
                .pa-slp-tbl tbody tr:nth-child(even){background:#f9fcfa}
                .pa-slp-tbl tbody tr:hover{background:#ecfdf5}
                .pa-slp-no{font-weight:800;color:#043927;white-space:nowrap;display:block;font-size:13px}
                .pa-slp-date{font-size:11px;color:#64748b;display:block;margin-top:2px}
                .pa-slp-klas{display:inline-block;padding:2px 8px;border-radius:6px;background:#fefce8;border:1px solid #f3dfa0;color:#854d0e;font-size:11px;font-weight:700;white-space:nowrap}
                .pa-slp-pihak{max-width:250px;font-size:12.2px;color:#475569;line-height:1.4}
                .pa-slp-status{display:inline-block;padding:3px 9px;border-radius:999px;background:#e0f2fe;color:#075985;font-size:11px;font-weight:700}
                .pa-slp-status.is-done{background:#dcfce7;color:#166534}
                .pa-slp-status.is-sidang{background:#fef3c7;color:#92400e}
                .pa-slp-lama{font-weight:700;color:#475569;white-space:nowrap;font-size:12px}
                .pa-slp-detil{display:inline-flex;align-items:center;padding:4px 10px;border-radius:6px;border:1px solid #056e4f;color:#056e4f !important;font-size:11.5px;font-weight:700;text-decoration:none !important;white-space:nowrap;transition:all .14s}
                .pa-slp-detil:hover{background:#056e4f;color:#fff !important}
                .pa-slp-foot{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;margin-top:10px;font-size:11.5px;color:#64748b}
                @media(max-width:680px){
                    .pa-slp-wrap{padding:14px}
                    .pa-slp-tbl-wrap{border:0;overflow-x:visible}
                    .pa-slp-tbl,.pa-slp-tbl tbody,.pa-slp-tbl tr,.pa-slp-tbl td{display:block;width:100%;box-sizing:border-box}
                    .pa-slp-tbl thead{display:none}
                    .pa-slp-tbl tbody tr{background:#fff !important;border:1px solid #d5e6dc;border-left:4px solid #056e4f;border-radius:10px;padding:10px 12px;margin-bottom:10px;box-shadow:0 3px 10px -8px rgba(2,44,34,.25)}
                    .pa-slp-tbl td{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;padding:5px 0;border-bottom:1px dashed #e2e8f0;text-align:right}
                    .pa-slp-tbl td:last-child{border-bottom:0;padding-top:7px}
                    .pa-slp-tbl td::before{content:attr(data-label);font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;text-align:left;flex-shrink:0}
                    .pa-slp-pihak{max-width:none}
                }
                [data-pa-theme="dark"] .pa-slp-wrap{background:#0f1f1a;border-color:#1f3a31}
                [data-pa-theme="dark"] .pa-slp-title,[data-pa-theme="dark"] .pa-slp-no{color:#a7f3d0}
                [data-pa-theme="dark"] .pa-slp-search,[data-pa-theme="dark"] .pa-slp-pill,[data-pa-theme="dark"] .pa-slp-limit-wrap{background:#132822;border-color:#1f3a31;color:#e2e8f0}
                [data-pa-theme="dark"] .pa-slp-tick-btn{background:#123428;border-color:#2c5243;color:#a7f3d0}
                [data-pa-theme="dark"] .pa-slp-tick-btn.is-paused{background:#132822;color:#94a3b8}
                [data-pa-theme="dark"] .pa-slp-limit{color:#a7f3d0}
                [data-pa-theme="dark"] .pa-slp-tbl td{color:#e2e8f0;border-color:#1f3a31}
                [data-pa-theme="dark"] .pa-slp-tbl tbody tr:nth-child(even){background:#132822}
                @media(max-width:680px){[data-pa-theme="dark"] .pa-slp-tbl tbody tr{background:#132822 !important;border-color:#264639}}
            </style>
        <?php endif; ?>

        <?php
        $slpHeading = trim((string) preg_replace('/\s*(?:\(\s*Live\s+SIPP\s*\)|(?:&|dan)?\s*Live\s+SIPP)\s*$/iu', '', (string) $a['title']));
        if ($slpHeading === '') {
            $slpHeading = (string) $a['title'];
        }
        ?>
        <section class="pa-slp-wrap" id="<?php echo esc_attr($uid); ?>" data-slp-hydrate="<?php echo $needsHyd ? '1' : '0'; ?>" data-slp-default-limit="<?php echo (int) $defaultLimit; ?>" aria-label="<?php echo esc_attr($slpHeading); ?>">
            <div class="pa-slp-head">
                <div class="pa-slp-title-grp">
                    <h2 class="pa-slp-title"><?php echo esc_html($slpHeading); ?></h2>
                    <span class="pa-slp-live">● Live SIPP</span>
                </div>
                <?php if ($sippUrl !== '') : ?>
                    <a class="pa-slp-ext" href="<?php echo esc_url($sippUrl); ?>" target="_blank" rel="noopener noreferrer">Buka SIPP Lengkap ↗</a>
                <?php endif; ?>
            </div>

            <?php if (!empty($items)) : ?>
                <div class="pa-slp-bar">
                    <div class="pa-slp-controls-left">
                        <input type="search" id="<?php echo esc_attr($uid . '-q'); ?>" name="pa_slp_q" class="pa-slp-search" placeholder="Cari nomor perkara, klasifikasi, atau status..." aria-label="Cari perkara">
                        <label class="pa-slp-limit-wrap" for="<?php echo esc_attr($uid . '-lim'); ?>">
                            <span>Tampilkan</span>
                            <select id="<?php echo esc_attr($uid . '-lim'); ?>" name="pa_slp_limit" class="pa-slp-limit" aria-label="Jumlah perkara terbaru ditampilkan">
                                <?php foreach ($limitChoices as $lc) : ?>
                                    <option value="<?php echo (int) $lc; ?>" <?php selected($defaultLimit, $lc); ?>><?php echo (int) $lc; ?> perkara</option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <?php if ($tickerOn && count($items) > $defaultLimit) : ?>
                            <button type="button" class="pa-slp-tick-btn" aria-pressed="false" title="Jeda atau jalankan daftar perkara berjalan ke atas">⏸ Auto</button>
                        <?php endif; ?>
                    </div>
                    <div class="pa-slp-pills">
                        <button type="button" class="pa-slp-pill is-active" data-klas="">Semua (<?php echo count($items); ?>)</button>
                        <?php foreach ($topKlas as $kl) : ?>
                            <button type="button" class="pa-slp-pill" data-klas="<?php echo esc_attr(strtolower($kl)); ?>"><?php echo esc_html($kl); ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="pa-slp-tbl-wrap">
                    <table class="pa-slp-tbl">
                        <thead>
                            <tr>
                                <th>Nomor Perkara</th>
                                <th>Klasifikasi</th>
                                <th>Para Pihak</th>
                                <th>Status Perkara</th>
                                <th>Lama</th>
                                <th style="text-align:right;">Tautan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $rowIdx => $it) :
                                $stLow    = strtolower((string) ($it['status'] ?? ''));
                                $isDone   = (bool) preg_match('/(minutasi|putus|selesai|cabut)/i', $stLow);
                                $isSidang = (!$isDone && strpos($stLow, 'sidang') !== false);
                                $stCls    = $isDone ? ' is-done' : ($isSidang ? ' is-sidang' : '');
                                $searchHay = strtolower($it['nomor'] . ' ' . $it['klasifikasi'] . ' ' . $it['pihak'] . ' ' . $it['status'] . ' ' . $it['tanggal']);
                            ?>
                                <tr data-search="<?php echo esc_attr($searchHay); ?>" data-klas="<?php echo esc_attr(strtolower($it['klasifikasi'])); ?>"<?php echo ($rowIdx >= $defaultLimit) ? ' style="display:none;"' : ''; ?>>
                                    <td data-label="Nomor Perkara">
                                        <div>
                                            <span class="pa-slp-no"><?php echo esc_html($it['nomor']); ?></span>
                                            <span class="pa-slp-date"><?php echo esc_html($it['tanggal']); ?></span>
                                        </div>
                                    </td>
                                    <td data-label="Klasifikasi"><span class="pa-slp-klas"><?php echo esc_html($it['klasifikasi']); ?></span></td>
                                    <td data-label="Para Pihak"><span class="pa-slp-pihak"><?php echo esc_html($it['pihak']); ?></span></td>
                                    <td data-label="Status"><span class="pa-slp-status<?php echo esc_attr($stCls); ?>"><?php echo esc_html($it['status']); ?></span></td>
                                    <td data-label="Lama"><span class="pa-slp-lama"><?php echo esc_html($it['lama'] ?: '—'); ?></span></td>
                                    <td data-label="Tautan" style="text-align:right;">
                                        <?php if ($it['detail_url'] !== '') : ?>
                                            <a class="pa-slp-detil" href="<?php echo esc_url($it['detail_url']); ?>" target="_blank" rel="noopener noreferrer">Detil ↗</a>
                                        <?php else : ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="pa-slp-foot">
                    <span>Sumber: Sistem Informasi Penelusuran Perkara (SIPP) · Diperbarui <?php echo esc_html((string) $data['fetched_at']); ?></span>
                    <span class="pa-slp-count">Menampilkan <?php echo (int) $shownInit; ?> dari <?php echo count($items); ?> perkara terbaru</span>
                </div>

                <script<?php echo $nonceAttr; ?>>
                (function(){
                    var root = document.getElementById(<?php echo wp_json_encode($uid); ?>);
                    if (!root) return;
                    var inp = root.querySelector('.pa-slp-search');
                    var limSel = root.querySelector('.pa-slp-limit');
                    var tickBtn = root.querySelector('.pa-slp-tick-btn');
                    var pills = root.querySelectorAll('.pa-slp-pill');
                    var tblWrap = root.querySelector('.pa-slp-tbl-wrap');
                    var thead = root.querySelector('.pa-slp-tbl thead');
                    var tbody = root.querySelector('.pa-slp-tbl tbody');
                    var cntEl = root.querySelector('.pa-slp-count');
                    var curKlas = '';
                    var defaultLim = <?php echo (int) $defaultLimit; ?>;
                    var tickerCfg = <?php echo $tickerOn ? 'true' : 'false'; ?>;
                    var intervalMs = <?php echo (int) $intervalMs; ?>;
                    var userPaused = false;
                    var hoverPaused = false;
                    var offscreenPaused = false;
                    var animating = false;
                    var timerId = 0;

                    function reduceMotion() {
                        return (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)
                            || document.documentElement.getAttribute('data-pa-nomotion') === '1';
                    }
                    function getRows() {
                        return tbody ? Array.prototype.slice.call(tbody.querySelectorAll('tr')) : [];
                    }
                    function curLimitVal() {
                        return limSel ? (parseInt(limSel.value, 10) || defaultLim) : defaultLim;
                    }
                    function rowOuterHeight(tr) {
                        if (!tr) return 0;
                        var h = tr.getBoundingClientRect().height || 0;
                        var mb = parseFloat(window.getComputedStyle(tr).marginBottom || '0') || 0;
                        return h + mb;
                    }
                    function updateViewportHeight() {
                        if (!tblWrap || !tbody) return;
                        var curLimit = curLimitVal();
                        var visRows = getRows().filter(function(tr){ return tr.style.display !== 'none'; });
                        if (!visRows.length) { tblWrap.style.maxHeight = ''; return; }
                        var headH = (thead && window.getComputedStyle(thead).display !== 'none') ? (thead.getBoundingClientRect().height || 0) : 0;
                        var rowsH = 0;
                        var n = Math.min(curLimit, visRows.length);
                        for (var i = 0; i < n; i++) rowsH += rowOuterHeight(visRows[i]);
                        if (rowsH > 0) tblWrap.style.maxHeight = Math.ceil(headH + rowsH) + 'px';
                    }
                    function canTick() {
                        if (!tickerCfg || !tbody || !tblWrap || userPaused || reduceMotion()) return false;
                        var q = (inp ? inp.value : '').trim();
                        if (q !== '' || curKlas !== '') return false;
                        return getRows().length > curLimitVal();
                    }
                    function filter() {
                        var q = (inp ? inp.value : '').trim().toLowerCase();
                        var curLimit = curLimitVal();
                        var rows = getRows();
                        var vis = 0;
                        var matched = 0;
                        var tickActive = canTick();
                        if (tbody) {
                            tbody.style.transition = '';
                            tbody.style.transform = '';
                        }
                        animating = false;
                        rows.forEach(function(tr){
                            var okQ = !q || (tr.getAttribute('data-search') || '').indexOf(q) !== -1;
                            var okK = !curKlas || (tr.getAttribute('data-klas') || '') === curKlas;
                            if (okQ && okK) {
                                matched++;
                                if (tickActive) {
                                    tr.style.display = '';
                                    if (vis < curLimit) vis++;
                                } else {
                                    var show = vis < curLimit;
                                    tr.style.display = show ? '' : 'none';
                                    if (show) vis++;
                                }
                            } else {
                                tr.style.display = 'none';
                            }
                        });
                        if (tblWrap) {
                            if (tickActive) {
                                tblWrap.classList.add('is-ticker');
                                updateViewportHeight();
                            } else {
                                tblWrap.classList.remove('is-ticker');
                                tblWrap.style.maxHeight = '';
                            }
                        }
                        if (tickBtn) {
                            tickBtn.hidden = (q !== '' || curKlas !== '' || rows.length <= curLimit);
                        }
                        if (cntEl) {
                            cntEl.textContent = (q || curKlas)
                                ? ('Menampilkan ' + vis + ' dari ' + matched + ' perkara cocok')
                                : ('Menampilkan ' + vis + ' dari ' + rows.length + ' perkara terbaru' + (tickActive ? ' · gulir otomatis' : ''));
                        }
                    }
                    function stepOnce() {
                        if (animating || hoverPaused || offscreenPaused || document.hidden || !canTick()) return;
                        var rows = getRows();
                        if (rows.length <= curLimitVal()) return;
                        var first = rows[0];
                        var stepH = rowOuterHeight(first);
                        if (!(stepH > 0)) return;
                        animating = true;
                        tbody.style.transition = 'transform 0.62s cubic-bezier(0.22, 1, 0.36, 1)';
                        tbody.style.transform = 'translate3d(0, -' + stepH + 'px, 0)';
                        var done = false;
                        var finish = function() {
                            if (done) return;
                            done = true;
                            tbody.removeEventListener('transitionend', finish);
                            tbody.style.transition = 'none';
                            tbody.style.transform = 'none';
                            tbody.appendChild(first);
                            void tbody.offsetHeight;
                            updateViewportHeight();
                            animating = false;
                        };
                        tbody.addEventListener('transitionend', finish);
                        window.setTimeout(finish, 720);
                    }
                    function syncTimer() {
                        if (timerId) { window.clearInterval(timerId); timerId = 0; }
                        if (canTick()) {
                            timerId = window.setInterval(stepOnce, intervalMs);
                        }
                    }
                    if (inp) inp.addEventListener('input', function(){ filter(); syncTimer(); });
                    if (limSel) limSel.addEventListener('change', function(){ filter(); syncTimer(); });
                    if (tickBtn) {
                        tickBtn.addEventListener('click', function(){
                            userPaused = !userPaused;
                            tickBtn.classList.toggle('is-paused', userPaused);
                            tickBtn.setAttribute('aria-pressed', userPaused ? 'true' : 'false');
                            tickBtn.textContent = userPaused ? '▶ Auto' : '⏸ Auto';
                            filter();
                            syncTimer();
                        });
                    }
                    pills.forEach(function(btn){
                        btn.addEventListener('click', function(){
                            pills.forEach(function(b){ b.classList.remove('is-active'); });
                            btn.classList.add('is-active');
                            curKlas = btn.getAttribute('data-klas') || '';
                            filter();
                            syncTimer();
                        });
                    });
                    if (tblWrap) {
                        tblWrap.addEventListener('mouseenter', function(){ hoverPaused = true; });
                        tblWrap.addEventListener('mouseleave', function(){ hoverPaused = false; });
                        tblWrap.addEventListener('focusin', function(){ hoverPaused = true; });
                        tblWrap.addEventListener('focusout', function(){ hoverPaused = false; });
                    }
                    if ('IntersectionObserver' in window) {
                        var io = new IntersectionObserver(function(entries){
                            entries.forEach(function(en){ offscreenPaused = !en.isIntersecting; });
                        }, { threshold: 0.05 });
                        io.observe(root);
                    }
                    window.addEventListener('resize', function(){ if (canTick()) updateViewportHeight(); });
                    filter();
                    syncTimer();
                })();
                </script>
            <?php else : ?>
                <div class="pa-slp-empty-box" style="margin:0;padding:12px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;color:#475569;">
                    <span class="pa-slp-empty-msg"><?php echo esc_html((string) ($data['error'] ?: 'Data perkara belum tersedia.')); ?></span>
                    <?php if ($sippUrl !== '') : ?>
                        <a href="<?php echo esc_url($sippUrl); ?>" target="_blank" rel="noopener noreferrer" style="font-weight:700;color:#056e4f;margin-left:6px;">Lihat langsung di SIPP ↗</a>
                    <?php endif; ?>
                </div>
                <?php if ($needsHyd) : ?>
                    <script<?php echo $nonceAttr; ?>>
                    (function(){
                        var root = document.getElementById(<?php echo wp_json_encode($uid); ?>);
                        if (!root || !window.fetch) return;
                        var restUrl = <?php echo wp_json_encode(rest_url('pa-portal/v1/sipp-perkara?limit=' . (int) $defaultLimit)); ?>;
                        fetch(restUrl, { credentials: 'same-origin' }).then(function(r){ return r.ok ? r.json() : null; }).then(function(d){
                            if (!d || !Array.isArray(d.items) || !d.items.length) return;
                            var box = root.querySelector('.pa-slp-empty-box');
                            if (!box) return;
                            var wrap = document.createElement('div');
                            wrap.className = 'pa-slp-tbl-wrap';
                            var tbl = document.createElement('table');
                            tbl.className = 'pa-slp-tbl';
                            var thead = document.createElement('thead');
                            var htr = document.createElement('tr');
                            ['Nomor Perkara','Klasifikasi','Para Pihak','Status Perkara','Lama','Tautan'].forEach(function(lbl, i){
                                var th = document.createElement('th');
                                th.textContent = lbl;
                                if (i === 5) th.style.textAlign = 'right';
                                htr.appendChild(th);
                            });
                            thead.appendChild(htr);
                            var tbody = document.createElement('tbody');
                            d.items.slice(0, <?php echo (int) $defaultLimit; ?>).forEach(function(it){
                                var tr = document.createElement('tr');
                                var td1 = document.createElement('td'); td1.setAttribute('data-label', 'Nomor Perkara');
                                var spN = document.createElement('span'); spN.className = 'pa-slp-no'; spN.textContent = it.nomor || '';
                                var spD = document.createElement('span'); spD.className = 'pa-slp-date'; spD.textContent = it.tanggal || '';
                                td1.appendChild(spN); td1.appendChild(spD);
                                var td2 = document.createElement('td'); td2.setAttribute('data-label', 'Klasifikasi');
                                var spK = document.createElement('span'); spK.className = 'pa-slp-klas'; spK.textContent = it.klasifikasi || '';
                                td2.appendChild(spK);
                                var td3 = document.createElement('td'); td3.setAttribute('data-label', 'Para Pihak');
                                var spP = document.createElement('span'); spP.className = 'pa-slp-pihak'; spP.textContent = it.pihak || '';
                                td3.appendChild(spP);
                                var td4 = document.createElement('td'); td4.setAttribute('data-label', 'Status');
                                var spS = document.createElement('span'); spS.className = 'pa-slp-status' + (/(minutasi|putus|selesai|cabut)/i.test(it.status || '') ? ' is-done' : ''); spS.textContent = it.status || '';
                                td4.appendChild(spS);
                                var td5 = document.createElement('td'); td5.setAttribute('data-label', 'Lama');
                                var spL = document.createElement('span'); spL.className = 'pa-slp-lama'; spL.textContent = it.lama || '—';
                                td5.appendChild(spL);
                                var td6 = document.createElement('td'); td6.setAttribute('data-label', 'Tautan'); td6.style.textAlign = 'right';
                                if (it.detail_url && /^https?:\/\//i.test(it.detail_url)) {
                                    var a = document.createElement('a'); a.className = 'pa-slp-detil'; a.href = it.detail_url; a.target = '_blank'; a.rel = 'noopener noreferrer'; a.textContent = 'Detil ↗';
                                    td6.appendChild(a);
                                } else {
                                    td6.textContent = '—';
                                }
                                tr.appendChild(td1); tr.appendChild(td2); tr.appendChild(td3); tr.appendChild(td4); tr.appendChild(td5); tr.appendChild(td6);
                                tbody.appendChild(tr);
                            });
                            tbl.appendChild(thead); tbl.appendChild(tbody);
                            wrap.appendChild(tbl);
                            box.replaceWith(wrap);
                        }).catch(function(){});
                    })();
                    </script>
                <?php endif; ?>
            <?php endif; ?>
        </section>
        <?php
        return (string) ob_get_clean();
    }
}
add_shortcode('pa_sipp_list_perkara', 'pa_sipp_list_perkara_render');
