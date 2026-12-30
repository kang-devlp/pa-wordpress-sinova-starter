<?php
/**
 * Module Name: PA SINOVA — Pengelola Menu, Sub-Menu & Sematan Iframe Portal
 * Description: Ubah nama menu utama, tambah/edit/hapus sub-menu hingga 3 tingkat, cadangkan & kembalikan ke 6 Menu Default, atau arahkan menu ke tautan/Iframe Portal langsung dari SINOVA Hub.
 * Version: 3.1
 */

defined('ABSPATH') || exit;

if (!function_exists('pa_sinova_mm_get_primary_menu')) {
    function pa_sinova_mm_get_primary_menu(): ?WP_Term {
        $locs = get_nav_menu_locations();
        if (!is_array($locs)) {
            $locs = array();
        }
        $candidates = function_exists('pa_sinova_primary_menu_location_candidates')
            ? pa_sinova_primary_menu_location_candidates()
            : array('primary', 'primary_menu', 'primary-menu', 'menu-1', 'main-menu', 'header-menu', 'top', 'header', 'main', 'navigation');

        foreach ($candidates as $lk) {
            if (!empty($locs[$lk])) {
                $t = wp_get_nav_menu_object((int) $locs[$lk]);
                if ($t instanceof WP_Term) {
                    return $t;
                }
            }
        }
        foreach ($locs as $locKey => $menuId) {
            if (empty($menuId)) {
                continue;
            }
            $locKeyStr = (string) $locKey;
            if (function_exists('pa_sinova_is_non_primary_menu_location') && pa_sinova_is_non_primary_menu_location($locKeyStr)) {
                continue;
            }
            $t = wp_get_nav_menu_object((int) $menuId);
            if ($t instanceof WP_Term) {
                return $t;
            }
        }
        $byName = wp_get_nav_menu_object('Menu Utama SINOVA');
        if ($byName instanceof WP_Term) {
            return $byName;
        }
        $all = wp_get_nav_menus();
        return !empty($all) && $all[0] instanceof WP_Term ? $all[0] : null;
    }
}

if (!function_exists('pa_sinova_mm_purge_caches')) {
    function pa_sinova_mm_purge_caches(): void {
        if (function_exists('pa_sinova_purge_html_cache_files')) {
            pa_sinova_purge_html_cache_files();
        }
        if (function_exists('pa_home_page_cache_mark_stale')) {
            pa_home_page_cache_mark_stale();
        }
    }
}

if (!function_exists('pa_sinova_mm_normalize_iframe_url')) {
    function pa_sinova_mm_normalize_iframe_url(string $rawUrl): array {
        $raw = trim($rawUrl);
        if ($raw === '') {
            return array('url' => '', 'valid' => true, 'error' => '');
        }
        if (stripos($raw, 'http://') === 0) {
            $host = strtolower((string) wp_parse_url($raw, PHP_URL_HOST));
            if ($host !== '' && (substr($host, -6) === '.go.id' || substr($host, -12) === '.badilag.net')) {
                $raw = 'https://' . substr($raw, 7);
            } else {
                return array('url' => '', 'valid' => false, 'error' => 'URL Iframe wajib memakai HTTPS (https://...) agar tidak diblokir browser sebagai mixed content.');
            }
        }
        if (function_exists('pa_sinova_sanitize_https_embed_url')) {
            $chk = pa_sinova_sanitize_https_embed_url($raw);
            if (empty($chk['valid']) || $chk['url'] === '') {
                return array('url' => '', 'valid' => false, 'error' => 'URL Iframe tidak valid; pastikan memakai alamat https:// yang benar.');
            }
            return array('url' => (string) $chk['url'], 'valid' => true, 'error' => '');
        }
        $esc = esc_url_raw($raw, array('https'));
        return $esc !== ''
            ? array('url' => $esc, 'valid' => true, 'error' => '')
            : array('url' => '', 'valid' => false, 'error' => 'URL Iframe wajib memakai HTTPS.');
    }
}

if (!function_exists('pa_sinova_mm_normalize_link_url')) {
    /**
     * Menormalkan URL tujuan menu/redirect agar mendukung URL penuh HTTPS/HTTP,
     * domain telanjang (tanpa https://), maupun path relatif internal WordPress.
     */
    function pa_sinova_mm_normalize_link_url(string $rawUrl): string {
        $raw = trim(wp_strip_all_tags(str_replace(array("\r", "\n", "\t"), '', $rawUrl)));
        if ($raw === '' || preg_match('/^(?:javascript|data|vbscript)\s*:/i', $raw)) {
            return '';
        }
        if (strpos($raw, '#') === 0 || strpos($raw, '?') === 0) {
            return sanitize_text_field($raw);
        }
        if (strpos($raw, '//') === 0) {
            return esc_url_raw('https:' . $raw, array('http', 'https'));
        }
        if (strpos($raw, '/') === 0) {
            return '/' . ltrim($raw, '/');
        }
        if (preg_match('/^(?:https?|mailto|tel):/i', $raw)) {
            return esc_url_raw($raw, array('http', 'https', 'mailto', 'tel'));
        }
        if (preg_match('/^[a-z0-9.-]+\.[a-z]{2,}(?:[\/:?#].*)?$/i', $raw)) {
            return esc_url_raw('https://' . $raw, array('http', 'https'));
        }
        return '/' . ltrim($raw, '/');
    }
}

if (!function_exists('pa_sinova_mm_resolve_internal_page_id')) {
    /**
     * Mencoba memetakan URL internal WordPress ke ID Laman (page) terbit agar item menu tetap terhubung sebagai post_type/page dan sidebar pilar selalu aktif.
     */
    function pa_sinova_mm_resolve_internal_page_id(string $rawUrl, string $siteHomeUrl = ''): int {
        $norm = pa_sinova_mm_normalize_link_url($rawUrl);
        if ($norm === '' || $norm === '#' || strpos($norm, '#') === 0 || preg_match('/^(?:mailto|tel)\s*:/i', $norm)) {
            return 0;
        }

        $parts = wp_parse_url($norm);
        if (!is_array($parts) || !empty($parts['fragment'])) {
            return 0;
        }

        $qArr = array();
        if (!empty($parts['query'])) {
            parse_str((string) $parts['query'], $qArr);
            $extraKeys = array_diff(array_keys($qArr), array('page_id'));
            if (!empty($extraKeys)) {
                return 0;
            }
        }

        $siteHomeUrl  = $siteHomeUrl !== '' ? $siteHomeUrl : (function_exists('home_url') ? (string) home_url('/') : '');
        $siteParts    = wp_parse_url($siteHomeUrl);
        $siteHostBare = is_array($siteParts)
            ? (string) preg_replace('/^www\./i', '', strtolower((string) ($siteParts['host'] ?? '')))
            : '';
        $siteBasePath = is_array($siteParts)
            ? trim(strtolower((string) ($siteParts['path'] ?? '')), '/')
            : '';
        $siteOrigin   = (is_array($siteParts) && !empty($siteParts['scheme']) && !empty($siteParts['host']))
            ? ($siteParts['scheme'] . '://' . $siteParts['host'] . (!empty($siteParts['port']) ? ':' . (int) $siteParts['port'] : ''))
            : rtrim($siteHomeUrl, '/');

        $itemHost = strtolower((string) ($parts['host'] ?? ''));
        if ($itemHost !== '') {
            $itemHostBare = (string) preg_replace('/^www\./i', '', $itemHost);
            if ($siteHostBare !== '' && $itemHostBare !== $siteHostBare) {
                return 0;
            }
        }

        $isPublishedPage = static function (int $pid): bool {
            if ($pid <= 0) {
                return false;
            }
            if (function_exists('get_post_type') && get_post_type($pid) !== 'page') {
                return false;
            }
            if (function_exists('get_post_status') && get_post_status($pid) !== 'publish') {
                return false;
            }
            return true;
        };

        if (!empty($qArr['page_id'])) {
            $qPid = (int) $qArr['page_id'];
            return $isPublishedPage($qPid) ? $qPid : 0;
        }

        $rawPath = rawurldecode((string) ($parts['path'] ?? ''));
        $relPath = trim((string) preg_replace('#/+#', '/', $rawPath), '/');
        $relPath = (string) preg_replace('#^index\.php(?:/|$)#i', '', $relPath);
        if ($siteBasePath !== '') {
            if (strcasecmp($relPath, $siteBasePath) === 0) {
                $relPath = '';
            } elseif (stripos($relPath, $siteBasePath . '/') === 0) {
                $relPath = substr($relPath, strlen($siteBasePath) + 1);
            }
        }
        $relPath = trim((string) preg_replace('#^index\.php(?:/|$)#i', '', $relPath), '/');
        if ($relPath === '') {
            return 0;
        }

        if (function_exists('url_to_postid')) {
            $candUrls = array(
                (strpos($norm, '/') === 0) ? ($siteOrigin . $norm) : $norm,
                rtrim($siteHomeUrl, '/') . '/' . $relPath . '/',
            );
            foreach (array_unique($candUrls) as $candUrl) {
                $foundId = (int) url_to_postid($candUrl);
                if ($isPublishedPage($foundId)) {
                    return $foundId;
                }
            }
        }

        if (function_exists('get_page_by_path')) {
            $objConst = defined('OBJECT') ? OBJECT : 'OBJECT';
            $pg       = get_page_by_path($relPath, $objConst, 'page');
            if ($pg instanceof WP_Post && (string) ($pg->post_status ?? '') === 'publish' && !empty($pg->ID)) {
                return (int) $pg->ID;
            }
        }

        return 0;
    }
}

if (!function_exists('pa_sinova_mm_save_page_embed')) {
    function pa_sinova_mm_save_page_embed(int $pageId, string $mode, string $rawUrl, int $height = 740, string $rawHtml = ''): array {
        if ($pageId <= 0 || get_post_type($pageId) !== 'page') {
            return array('ok' => false, 'error' => 'Laman WP tidak ditemukan.');
        }
        if ($mode === 'link_same') {
            $mode = 'redirect_same';
        }
        $mode    = in_array($mode, array('default', 'iframe_only', 'iframe_top', 'redirect', 'redirect_same', 'custom_html'), true) ? $mode : 'default';
        $height  = max(260, min(1400, $height));
        $trimmed = trim($rawUrl);

        if ($mode === 'custom_html') {
            $canRaw = current_user_can('unfiltered_html');
            $clean  = trim((string) str_ireplace(array('<?php', '<?='), '', $rawHtml));
            if (!$canRaw) {
                $clean = wp_kses_post($clean);
            }
            if ($clean === '') {
                return array('ok' => false, 'error' => 'Isi Custom HTML tidak boleh kosong saat mode Custom HTML dipilih.');
            }
            update_post_meta($pageId, '_pa_page_embed_mode', 'custom_html');
            update_post_meta($pageId, '_pa_page_embed_html', $clean);
            delete_post_meta($pageId, '_pa_page_embed_url');
            delete_post_meta($pageId, '_pa_page_embed_height');
            return array('ok' => true);
        }

        if ($mode === 'default' || $trimmed === '') {
            delete_post_meta($pageId, '_pa_page_embed_mode');
            delete_post_meta($pageId, '_pa_page_embed_url');
            delete_post_meta($pageId, '_pa_page_embed_height');
            delete_post_meta($pageId, '_pa_page_embed_html');
            return array('ok' => true);
        }

        if ($mode === 'redirect' || $mode === 'redirect_same') {
            $ext = pa_sinova_mm_normalize_link_url($trimmed);
            if ($ext === '') {
                return array('ok' => false, 'error' => 'URL tujuan link tidak valid.');
            }
            update_post_meta($pageId, '_pa_page_embed_mode', $mode);
            update_post_meta($pageId, '_pa_page_embed_url', $ext);
            delete_post_meta($pageId, '_pa_page_embed_height');
            delete_post_meta($pageId, '_pa_page_embed_html');
            return array('ok' => true, 'url' => $ext);
        }

        $norm = pa_sinova_mm_normalize_iframe_url($trimmed);
        if (empty($norm['valid']) || $norm['url'] === '') {
            return array('ok' => false, 'error' => (string) ($norm['error'] ?? 'URL Iframe wajib HTTPS.'));
        }
        update_post_meta($pageId, '_pa_page_embed_mode', $mode);
        update_post_meta($pageId, '_pa_page_embed_url', $norm['url']);
        update_post_meta($pageId, '_pa_page_embed_height', $height);
        delete_post_meta($pageId, '_pa_page_embed_html');
        return array('ok' => true, 'url' => $norm['url']);
    }
}

if (!function_exists('pa_sinova_mm_save_item_override')) {
    /**
     * Menyimpan target menu secara terisolasi pada nav_menu_item (pindah Laman WP,
     * arahkan URL tab sama/baru, Iframe, atau Custom HTML) tanpa merusak Laman WP lain.
     */
    function pa_sinova_mm_save_item_override(int $itemId, string $mode, array $opts = array()): array {
        if ($itemId <= 0 || get_post_type($itemId) !== 'nav_menu_item') {
            return array('ok' => false, 'error' => 'Item menu tidak valid.');
        }
        if ($mode === 'link_same') {
            $mode = 'redirect_same';
        }
        $allowed = array('default', 'switch_page', 'switch_category', 'redirect_same', 'redirect', 'iframe_only', 'iframe_top', 'custom_html');
        if (!in_array($mode, $allowed, true)) {
            $mode = 'default';
        }
        $itemType   = (string) get_post_meta($itemId, '_menu_item_type', true);
        $objType    = (string) get_post_meta($itemId, '_menu_item_object', true);
        $objId      = (int) get_post_meta($itemId, '_menu_item_object_id', true);
        $rawUrl     = trim((string) ($opts['url'] ?? ''));
        $rawHtml    = (string) ($opts['html'] ?? '');
        $height     = max(260, min(1400, (int) ($opts['height'] ?? 740)));
        $targetPage = max(0, (int) ($opts['target_page'] ?? 0));
        $targetCat  = max(0, (int) ($opts['target_cat'] ?? 0));
        $title      = trim((string) ($opts['title'] ?? ''));
        if ($title === '') {
            $title = sanitize_text_field((string) get_post_field('post_title', $itemId)) ?: 'Layanan Portal';
        }

        if ($mode === 'switch_page') {
            if ($targetPage <= 0 || get_post_type($targetPage) !== 'page') {
                return array('ok' => false, 'error' => 'Pilih Laman WordPress tujuan terlebih dahulu.');
            }
            update_post_meta($itemId, '_menu_item_type', 'post_type');
            update_post_meta($itemId, '_menu_item_object', 'page');
            update_post_meta($itemId, '_menu_item_object_id', (string) $targetPage);
            update_post_meta($itemId, '_menu_item_url', '');
            update_post_meta($itemId, '_menu_item_target', '');
            delete_post_meta($itemId, '_pa_mm_mode');
            delete_post_meta($itemId, '_pa_mm_url');
            return array('ok' => true);
        }

        if ($mode === 'switch_category') {
            $catOk = ($targetCat > 0);
            if ($catOk && function_exists('get_term')) {
                $termObj = get_term($targetCat, 'category');
                $catOk   = (is_object($termObj) && !is_wp_error($termObj) && !empty($termObj->term_id));
            }
            if (!$catOk) {
                return array('ok' => false, 'error' => 'Pilih Kategori Pos WordPress tujuan terlebih dahulu.');
            }
            update_post_meta($itemId, '_menu_item_type', 'taxonomy');
            update_post_meta($itemId, '_menu_item_object', 'category');
            update_post_meta($itemId, '_menu_item_object_id', (string) $targetCat);
            update_post_meta($itemId, '_menu_item_url', '');
            update_post_meta($itemId, '_menu_item_target', '');
            delete_post_meta($itemId, '_pa_mm_mode');
            delete_post_meta($itemId, '_pa_mm_url');
            return array('ok' => true);
        }

        if ($mode === 'default') {
            $hadItemOverride = ((string) get_post_meta($itemId, '_pa_mm_mode', true) !== '');
            delete_post_meta($itemId, '_pa_mm_mode');
            delete_post_meta($itemId, '_pa_mm_url');
            update_post_meta($itemId, '_menu_item_target', '');
            if ($itemType === 'custom' && $rawUrl !== '') {
                $norm = pa_sinova_mm_normalize_link_url($rawUrl);
                if ($norm !== '') {
                    update_post_meta($itemId, '_menu_item_url', $norm);
                }
            } elseif (!$hadItemOverride && $itemType === 'post_type' && $objType === 'page' && $objId > 0) {
                pa_sinova_mm_save_page_embed($objId, 'default', '');
            }
            return array('ok' => true);
        }

        if ($mode === 'redirect_same' || $mode === 'redirect') {
            if ($rawUrl === '' && $itemType === 'custom') {
                $rawUrl = trim((string) get_post_meta($itemId, '_menu_item_url', true));
            }
            $norm = pa_sinova_mm_normalize_link_url($rawUrl);
            if ($norm === '') {
                return array('ok' => false, 'error' => 'URL tujuan tidak boleh kosong saat mode arahkan URL dipilih.');
            }
            if ($itemType === 'custom') {
                update_post_meta($itemId, '_menu_item_url', $norm);
                update_post_meta($itemId, '_pa_mm_mode', $mode);
                update_post_meta($itemId, '_pa_mm_url', $norm);
                update_post_meta($itemId, '_menu_item_target', $mode === 'redirect' ? '_blank' : '');
            } else {
                update_post_meta($itemId, '_pa_mm_mode', $mode);
                update_post_meta($itemId, '_pa_mm_url', $norm);
                update_post_meta($itemId, '_menu_item_target', $mode === 'redirect' ? '_blank' : '');
            }
            return array('ok' => true, 'url' => $norm);
        }

        // Mode iframe_only, iframe_top, custom_html
        delete_post_meta($itemId, '_pa_mm_mode');
        delete_post_meta($itemId, '_pa_mm_url');
        update_post_meta($itemId, '_menu_item_target', '');

        if ($itemType === 'post_type' && $objType === 'page' && $objId > 0) {
            if ($mode === 'custom_html' && !array_key_exists('html', $opts)) {
                $rawHtml = (string) get_post_meta($objId, '_pa_page_embed_html', true);
            }
            return pa_sinova_mm_save_page_embed($objId, $mode, $rawUrl, $height, $rawHtml);
        }

        // Item custom / taxonomy / non-page diubah ke Iframe atau Custom HTML: buatkan laman WP terdedikasi.
        if ($mode === 'iframe_only') {
            $cr = pa_sinova_mm_create_iframe_page($title, $rawUrl, $height);
            if (empty($cr['ok']) || empty($cr['page_id'])) {
                return array('ok' => false, 'error' => (string) ($cr['error'] ?? 'Gagal membuat laman Iframe.'));
            }
            $newPageId = (int) $cr['page_id'];
        } else {
            $newPageId = wp_insert_post(array(
                'post_type'    => 'page',
                'post_status'  => 'publish',
                'post_title'   => $title,
                'post_content' => '',
            ), true);
            if (is_wp_error($newPageId) || (int) $newPageId <= 0) {
                return array('ok' => false, 'error' => 'Gagal membuat laman WP untuk sematan menu.');
            }
            $newPageId = (int) $newPageId;
            $sv = pa_sinova_mm_save_page_embed($newPageId, $mode, $rawUrl, $height, $rawHtml);
            if (empty($sv['ok'])) {
                wp_delete_post($newPageId, true);
                return $sv;
            }
        }
        update_post_meta($itemId, '_menu_item_type', 'post_type');
        update_post_meta($itemId, '_menu_item_object', 'page');
        update_post_meta($itemId, '_menu_item_object_id', (string) $newPageId);
        update_post_meta($itemId, '_menu_item_url', '');
        return array('ok' => true, 'page_id' => $newPageId);
    }
}

if (!function_exists('pa_sinova_mm_create_iframe_page')) {
    function pa_sinova_mm_create_iframe_page(string $title, string $rawUrl, int $height = 740): array {
        $norm = pa_sinova_mm_normalize_iframe_url($rawUrl);
        if (empty($norm['valid']) || $norm['url'] === '') {
            return array('ok' => false, 'error' => (string) ($norm['error'] ?? 'URL Iframe wajib memakai HTTPS.'));
        }
        $cleanTitle = sanitize_text_field($title) ?: 'Layanan Portal';
        $height     = max(260, min(1400, $height));
        $scUrl      = str_replace(array('[', ']'), array('&#91;', '&#93;'), esc_attr($norm['url']));
        $scTitle    = str_replace(array('[', ']'), array('&#91;', '&#93;'), esc_attr($cleanTitle));
        $pageId     = wp_insert_post(array(
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => $cleanTitle,
            'post_content' => sprintf('[pa_iframe url="%s" title="%s" height="%d"]', $scUrl, $scTitle, $height),
        ), true);
        if (is_wp_error($pageId) || (int) $pageId <= 0) {
            return array('ok' => false, 'error' => 'Gagal membuat laman WordPress baru untuk sematan iframe.');
        }
        pa_sinova_mm_save_page_embed((int) $pageId, 'iframe_only', $norm['url'], $height);
        return array('ok' => true, 'page_id' => (int) $pageId, 'url' => $norm['url']);
    }
}

if (!function_exists('pa_sinova_mm_assign_locations')) {
    /**
     * Mengikat ID menu WordPress ke seluruh lokasi navigasi utama tema aktif tanpa menimpa lokasi footer/sosial.
     */
    function pa_sinova_mm_assign_locations(int $menuId): void {
        if ($menuId <= 0) {
            return;
        }
        $locations = get_theme_mod('nav_menu_locations', array());
        if (!is_array($locations)) {
            $locations = array();
        }
        $targetLocs = function_exists('pa_sinova_resolve_theme_primary_locations')
            ? pa_sinova_resolve_theme_primary_locations()
            : array('primary', 'secondary_menu', 'mobile_menu');
        foreach ($targetLocs as $locKey) {
            $locations[$locKey] = $menuId;
        }
        set_theme_mod('nav_menu_locations', $locations);
    }
}

if (!function_exists('pa_sinova_mm_export_snapshot')) {
    /**
     * Mengekspor seluruh struktur menu (termasuk Level 2 & 3 serta pengaturan sematan laman) ke snapshot cadangan.
     */
    function pa_sinova_mm_export_snapshot(int $menuId): array {
        $term  = wp_get_nav_menu_object($menuId);
        $items = wp_get_nav_menu_items($menuId, array('post_status' => 'publish,draft')) ?: array();
        $idxById = array();
        foreach ($items as $idx => $it) {
            $idxById[(int) $it->ID] = $idx;
        }
        $snapItems = array();
        foreach ($items as $idx => $it) {
            $pid     = (int) ($it->menu_item_parent ?? 0);
            $objType = (string) ($it->type ?? 'custom');
            $object  = (string) ($it->object ?? 'custom');
            $objId   = (int) ($it->object_id ?? 0);
            $embed   = array();
            if ($objType === 'post_type' && $object === 'page' && $objId > 0) {
                $eMode = (string) get_post_meta($objId, '_pa_page_embed_mode', true);
                if ($eMode !== '') {
                    $embed = array(
                        'mode'   => $eMode,
                        'url'    => (string) get_post_meta($objId, '_pa_page_embed_url', true),
                        'height' => (int) get_post_meta($objId, '_pa_page_embed_height', true),
                        'html'   => (string) get_post_meta($objId, '_pa_page_embed_html', true),
                    );
                }
            }
            $itemMeta = array(
                'mm_mode'     => (string) get_post_meta((int) $it->ID, '_pa_mm_mode', true),
                'mm_url'      => (string) get_post_meta((int) $it->ID, '_pa_mm_url', true),
                'mm_icon'     => (string) get_post_meta((int) $it->ID, '_pa_mm_icon', true),
                'mm_icon_url' => (string) get_post_meta((int) $it->ID, '_pa_mm_icon_url', true),
            );
            $snapItems[] = array(
                'title'      => (string) ($it->title ?? ''),
                'type'       => $objType,
                'object'     => $object,
                'object_id'  => $objId,
                'url'        => (string) ($it->url ?? ''),
                'target'     => (string) ($it->target ?? ''),
                'menu_order' => (int) ($it->menu_order ?? ($idx + 1)),
                'parent_idx' => ($pid > 0 && isset($idxById[$pid])) ? $idxById[$pid] : -1,
                'embed'      => $embed,
                'item_meta'  => array_filter($itemMeta, static fn ($v): bool => $v !== ''),
            );
        }
        $curLocations = get_theme_mod('nav_menu_locations', array());
        return array(
            'saved_at'  => function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d/m/Y H:i') : (function_exists('wp_date') ? (wp_date('d/m/Y H:i') . ' WIB') : gmdate('Y-m-d H:i') . ' UTC'),
            'menu_id'   => $menuId,
            'menu_name' => $term instanceof WP_Term ? (string) $term->name : 'Menu Utama',
            'count'     => count($snapItems),
            'locations' => is_array($curLocations) ? $curLocations : array(),
            'items'     => $snapItems,
        );
    }
}

if (!function_exists('pa_sinova_mm_restore_snapshot')) {
    /**
     * Memulihkan snapshot cadangan menu secara topologis agar hierarki Level 1, 2, dan 3 utuh kembali.
     */
    function pa_sinova_mm_restore_snapshot(int $menuId, array $snap): array {
        $items = isset($snap['items']) && is_array($snap['items']) ? $snap['items'] : array();
        if ($menuId <= 0 || empty($items)) {
            return array('ok' => false, 'restored' => 0, 'error' => 'Data cadangan menu kosong atau tidak valid.');
        }

        $oldItems = wp_get_nav_menu_items($menuId, array('post_status' => 'publish,draft')) ?: array();
        foreach ($oldItems as $old) {
            wp_delete_post((int) $old->ID, true);
        }

        $newIdByIdx = array();
        $total      = count($items);
        $passes     = 0;
        while (count($newIdByIdx) < $total && $passes < 6) {
            $progressed = false;
            foreach ($items as $idx => $row) {
                if (isset($newIdByIdx[$idx]) || !is_array($row)) {
                    continue;
                }
                $pIdx = isset($row['parent_idx']) ? (int) $row['parent_idx'] : -1;
                if ($pIdx >= 0 && !isset($newIdByIdx[$pIdx])) {
                    if ($passes < 5) {
                        continue;
                    }
                    $parentNewId = 0;
                } else {
                    $parentNewId = ($pIdx >= 0 && isset($newIdByIdx[$pIdx])) ? (int) $newIdByIdx[$pIdx] : 0;
                }

                $type   = (string) ($row['type'] ?? 'custom');
                $obj    = (string) ($row['object'] ?? 'custom');
                $objId  = (int) ($row['object_id'] ?? 0);
                $url    = (string) ($row['url'] ?? '#');
                $args   = array(
                    'menu-item-title'     => sanitize_text_field((string) ($row['title'] ?? 'Menu')),
                    'menu-item-parent-id' => $parentNewId,
                    'menu-item-position'  => max(1, (int) ($row['menu_order'] ?? ($idx + 1))),
                    'menu-item-target'    => sanitize_text_field((string) ($row['target'] ?? '')),
                    'menu-item-status'    => 'publish',
                );
                if ($type === 'post_type' && $objId > 0 && get_post_status($objId)) {
                    $args['menu-item-type']      = 'post_type';
                    $args['menu-item-object']    = $obj ?: 'page';
                    $args['menu-item-object-id'] = $objId;
                    if (!empty($row['embed']) && is_array($row['embed']) && $obj === 'page') {
                        $emb = $row['embed'];
                        pa_sinova_mm_save_page_embed(
                            $objId,
                            (string) ($emb['mode'] ?? 'default'),
                            (string) ($emb['url'] ?? ''),
                            max(260, (int) ($emb['height'] ?? 740)),
                            (string) ($emb['html'] ?? '')
                        );
                    }
                } elseif ($type === 'taxonomy' && $objId > 0) {
                    $args['menu-item-type']      = 'taxonomy';
                    $args['menu-item-object']    = $obj ?: 'category';
                    $args['menu-item-object-id'] = $objId;
                } else {
                    $args['menu-item-type'] = 'custom';
                    $args['menu-item-url']  = (pa_sinova_mm_normalize_link_url($url) ?: '#');
                }

                $newId = wp_update_nav_menu_item($menuId, 0, $args);
                if (!is_wp_error($newId) && (int) $newId > 0) {
                    $newIdInt = (int) $newId;
                    $newIdByIdx[$idx] = $newIdInt;
                    if (!empty($row['item_meta']) && is_array($row['item_meta'])) {
                        $im          = $row['item_meta'];
                        $iconCatalog = function_exists('pa_sinova_menu_icon_pack_catalog') ? pa_sinova_menu_icon_pack_catalog() : array();
                        $mmMode      = sanitize_key((string) ($im['mm_mode'] ?? ''));
                        if (in_array($mmMode, array('redirect_same', 'redirect'), true)) {
                            update_post_meta($newIdInt, '_pa_mm_mode', $mmMode);
                        }
                        $mmUrlRaw = trim((string) ($im['mm_url'] ?? ''));
                        if ($mmUrlRaw !== '') {
                            $mmUrlNorm = pa_sinova_mm_normalize_link_url($mmUrlRaw);
                            if ($mmUrlNorm !== '') {
                                update_post_meta($newIdInt, '_pa_mm_url', $mmUrlNorm);
                            }
                        }
                        $mmIcon = sanitize_key((string) ($im['mm_icon'] ?? ''));
                        if ($mmIcon === 'none' || $mmIcon === 'custom' || ($mmIcon !== '' && isset($iconCatalog[$mmIcon]))) {
                            update_post_meta($newIdInt, '_pa_mm_icon', $mmIcon);
                        }
                        $mmIconUrlRaw = trim((string) ($im['mm_icon_url'] ?? ''));
                        if ($mmIconUrlRaw !== '') {
                            $mmIconUrlSafe = esc_url_raw($mmIconUrlRaw, array('http', 'https'));
                            if ($mmIconUrlSafe !== '') {
                                update_post_meta($newIdInt, '_pa_mm_icon_url', $mmIconUrlSafe);
                            }
                        }
                    }
                } else {
                    $newIdByIdx[$idx] = 0;
                }
                $progressed = true;
            }
            if (!$progressed) {
                break;
            }
            $passes++;
        }

        pa_sinova_mm_assign_locations($menuId);
        if (!empty($snap['locations']) && is_array($snap['locations'])) {
            $curLocs = get_theme_mod('nav_menu_locations', array());
            if (!is_array($curLocs)) {
                $curLocs = array();
            }
            $origSnapMenuId = (int) ($snap['menu_id'] ?? 0);
            foreach ($snap['locations'] as $locKey => $locMenuId) {
                $locKeyStr = (string) $locKey;
                $locIdInt  = (int) $locMenuId;
                if ($locKeyStr === '' || $locIdInt <= 0) {
                    continue;
                }
                if ($origSnapMenuId > 0 && $locIdInt === $origSnapMenuId) {
                    $curLocs[$locKeyStr] = $menuId;
                } elseif (empty($curLocs[$locKeyStr])) {
                    $curLocs[$locKeyStr] = $locIdInt;
                }
            }
            set_theme_mod('nav_menu_locations', $curLocs);
        }
        pa_sinova_mm_purge_caches();
        $okCount = count(array_filter($newIdByIdx));
        return array('ok' => $okCount > 0, 'restored' => $okCount);
    }
}

if (!function_exists('pa_sinova_mm_detect_page_module_slug')) {
    /**
     * Mendeteksi slug modul [pa_sinova_docs] yang terhubung ke sebuah Laman WordPress.
     */
    function pa_sinova_mm_detect_page_module_slug(int $pageId): string {
        if ($pageId <= 0 || !function_exists('get_post')) {
            return '';
        }
        $pg = get_post($pageId);
        if (!$pg instanceof WP_Post) {
            return '';
        }
        $content = (string) ($pg->post_content ?? '');
        if ($content !== '' && preg_match('/\[pa_sinova_docs\b[^\]]*\b(?:slug|module)\s*=\s*["\']?([a-z0-9-]+)["\']?/i', $content, $mm)) {
            $slug = sanitize_key((string) $mm[1]);
            if ($slug !== '') {
                return $slug;
            }
        }
        $seeded = get_option('pa_sinova_seeded_pages', array());
        if (is_array($seeded)) {
            foreach ($seeded as $k => $pid) {
                if (strpos((string) $k, 'mod:') === 0 && (int) $pid === $pageId) {
                    $slug = sanitize_key(substr((string) $k, 4));
                    if ($slug !== '') {
                        return $slug;
                    }
                }
            }
        }
        $postSlug = sanitize_key((string) ($pg->post_name ?? ''));
        if ($postSlug !== '') {
            $catalog = function_exists('pa_sinova_module_default_catalog')
                ? pa_sinova_module_default_catalog()
                : (function_exists('pa_sinova_module_catalog') ? pa_sinova_module_catalog(false) : array());
            if (isset($catalog[$postSlug])) {
                return $postSlug;
            }
        }
        return '';
    }
}

if (!function_exists('pa_sinova_mm_sync_linked_page_title')) {
    /**
     * Menyelaraskan judul Laman WP & override banner modul dokumen dari label menu tanpa mengubah slug URL.
     */
    function pa_sinova_mm_sync_linked_page_title(int $itemId, string $newTitle): bool {
        $newTitle = trim(sanitize_text_field($newTitle));
        if ($itemId <= 0 || $newTitle === '') {
            return false;
        }
        if ((string) get_post_meta($itemId, '_menu_item_type', true) !== 'post_type'
            || (string) get_post_meta($itemId, '_menu_item_object', true) !== 'page') {
            return false;
        }
        $objId = (int) get_post_meta($itemId, '_menu_item_object_id', true);
        if ($objId <= 0 || $objId === (int) get_option('page_on_front', 0)) {
            return false;
        }
        $pg = get_post($objId);
        if (!$pg instanceof WP_Post) {
            return false;
        }
        $changed = false;
        if (trim((string) ($pg->post_title ?? '')) !== $newTitle) {
            wp_update_post(array(
                'ID'         => $objId,
                'post_title' => $newTitle,
            ));
            $changed = true;
        }
        $modSlug = pa_sinova_mm_detect_page_module_slug($objId);
        if ($modSlug !== '' && function_exists('pa_sinova_save_module_override')) {
            $curOv    = function_exists('pa_sinova_get_module_overrides') ? pa_sinova_get_module_overrides() : array();
            $curCfg   = function_exists('pa_sinova_module_config') ? pa_sinova_module_config($modSlug) : array();
            $curTitle = !empty($curOv[$modSlug]['title'])
                ? (string) $curOv[$modSlug]['title']
                : (string) ($curCfg['title'] ?? '');
            if ($curTitle !== $newTitle) {
                pa_sinova_save_module_override($modSlug, array('title' => $newTitle));
                $changed = true;
            }
        }
        return $changed;
    }
}

if (!function_exists('pa_sinova_mm_handle_action')) {
    function pa_sinova_mm_handle_action(string $action): ?string {
        if (!current_user_can('manage_options')) {
            return 'Gagal: Hanya Administrator yang dapat mengelola menu dan sematan iframe.';
        }

        if ($action === 'ifr_test_url') {
            $rawUrl = trim(wp_unslash((string) ($_POST['ifr_test_url_val'] ?? '')));
            $norm   = pa_sinova_mm_normalize_iframe_url($rawUrl);
            if (empty($norm['valid']) || $norm['url'] === '') {
                return 'Gagal: ' . (string) ($norm['error'] ?? 'Masukkan URL https:// yang valid untuk diuji.');
            }
            if (!function_exists('pa_sinova_check_iframe_blocked_by_target')) {
                return 'Status URL valid: ' . $norm['url'];
            }
            $chk = pa_sinova_check_iframe_blocked_by_target($norm['url'], true);
            if (!empty($chk['blocked'])) {
                return sprintf(
                    'Hasil Cek (%s): Server tujuan mengirim proteksi anti-iframe (%s). Jika dipasang sebagai Iframe Portal di SINOVA, Smart Iframe otomatis menampilkan Kartu Portal + tombol Tab Baru agar pengunjung TIDAK melihat error "This content is blocked".',
                    $norm['url'],
                    (string) ($chk['reason'] ?? 'X-Frame-Options/CSP')
                );
            }
            return sprintf('Hasil Cek (%s): AMAN — Server tujuan mengizinkan sematan Iframe langsung di halaman PA SINOVA (CSP frame-src otomatis diizinkan).', $norm['url']);
        }

        if ($action === 'mm_switch_primary') {
            $targetId = max(0, (int) ($_POST['mm_switch_menu_id'] ?? 0));
            $term     = $targetId > 0 ? wp_get_nav_menu_object($targetId) : false;
            if (!$term instanceof WP_Term) {
                return 'Gagal: Menu tujuan tidak ditemukan.';
            }
            pa_sinova_mm_assign_locations((int) $term->term_id);
            pa_sinova_mm_purge_caches();
            return sprintf('Menu utama aktif beralih ke "%s" (cache dibersihkan).', (string) $term->name);
        }

        if ($action === 'mm_reset_default') {
            $curMenu = pa_sinova_mm_get_primary_menu();
            $hadSnap = false;
            if ($curMenu instanceof WP_Term) {
                $snap = pa_sinova_mm_export_snapshot((int) $curMenu->term_id);
                if (!empty($snap['items'])) {
                    update_option('pa_sinova_menu_backup_v1', $snap, false);
                    $hadSnap = true;
                }
            }
            if (!function_exists('pa_sinova_run_starter_seeder')) {
                return 'Gagal: Modul Seeder menu belum dimuat.';
            }
            $res = pa_sinova_run_starter_seeder(null, true, true);
            pa_sinova_mm_purge_caches();
            return sprintf(
                'Struktur 6 Menu Default berhasil dipulihkan (%d item, halaman Beranda/post eksisting aman tidak diubah).%s',
                (int) ($res['menu_items'] ?? 0),
                $hadSnap ? ' Susunan menu Anda sebelumnya otomatis dicadangkan — gunakan "Pulihkan Cadangan Menu" jika ingin kembali.' : ''
            );
        }

        if ($action === 'mm_restore_backup') {
            $snap = get_option('pa_sinova_menu_backup_v1', array());
            if (!is_array($snap) || empty($snap['items'])) {
                return 'Gagal: Belum ada cadangan menu yang tersimpan.';
            }
            $snapMenuId = !empty($snap['menu_id']) ? (int) $snap['menu_id'] : 0;
            $targetTerm = $snapMenuId > 0 ? wp_get_nav_menu_object($snapMenuId) : false;
            if (!$targetTerm instanceof WP_Term) {
                $targetTerm = pa_sinova_mm_get_primary_menu();
            }
            if (!$targetTerm instanceof WP_Term) {
                $newId = (int) wp_create_nav_menu((string) ($snap['menu_name'] ?? 'Menu Utama SINOVA'));
                if ($newId <= 0) {
                    return 'Gagal: Tidak dapat membuat wadah menu untuk pemulihan cadangan.';
                }
                $targetTerm = wp_get_nav_menu_object($newId);
            }
            $rRes = pa_sinova_mm_restore_snapshot((int) $targetTerm->term_id, $snap);
            if (empty($rRes['ok'])) {
                return 'Gagal: ' . (string) ($rRes['error'] ?? 'Tidak dapat memulihkan cadangan menu.');
            }
            return sprintf('Cadangan menu "%s" (%d item) berhasil dipulihkan ke tampilan utama.', (string) $targetTerm->name, (int) ($rRes['restored'] ?? 0));
        }

        $menu = pa_sinova_mm_get_primary_menu();
        if (!$menu) {
            return 'Gagal: Menu utama belum ditemukan. Klik "Kembalikan ke 6 Menu Default" atau jalankan Seeder 1-Klik terlebih dahulu.';
        }
        $menuId = (int) $menu->term_id;

        if ($action === 'mm_backup_now') {
            $snap = pa_sinova_mm_export_snapshot($menuId);
            if (empty($snap['items'])) {
                return 'Gagal: Menu aktif belum memiliki item untuk dicadangkan.';
            }
            update_option('pa_sinova_menu_backup_v1', $snap, false);
            return sprintf('Cadangan menu "%s" tersimpan (%d item pada %s).', (string) $snap['menu_name'], (int) $snap['count'], (string) $snap['saved_at']);
        }

        if ($action === 'mm_toggle_submenu_icons') {
            $nextOn = trim((string) ($_POST['mm_submenu_icons_enabled'] ?? '0')) === '1' ? '1' : '0';
            $curOpt = get_option('pa_sinova_starter_settings', array());
            if (!is_array($curOpt)) {
                $curOpt = array();
            }
            $curOpt['submenu_icons_enabled'] = $nextOn;
            update_option('pa_sinova_starter_settings', $curOpt, false);
            unset($GLOBALS['pa_sinova_settings_memo']);
            pa_sinova_mm_purge_caches();
            return $nextOn === '1'
                ? 'Ikon Sub-Menu Navbar DIAKTIFKAN (hanya SVG ringan yang dipakai di menu yang dikirim ke halaman).'
                : 'Ikon Sub-Menu Navbar DINONAKTIFKAN (navigasi kembali ke mode teks bersih standar).';
        }

        if ($action === 'mm_save_all') {
            $rows      = array();
            $rawJson   = isset($_POST['mm_payload_json']) ? trim(wp_unslash((string) $_POST['mm_payload_json'])) : '';
            if ($rawJson !== '') {
                $decoded = json_decode($rawJson, true);
                if (is_array($decoded)) {
                    $rows = $decoded;
                }
            }
            if (empty($rows)) {
                $titles    = isset($_POST['mm_title']) && is_array($_POST['mm_title']) ? $_POST['mm_title'] : array();
                $urls      = isset($_POST['mm_url']) && is_array($_POST['mm_url']) ? $_POST['mm_url'] : array();
                $orders    = isset($_POST['mm_order']) && is_array($_POST['mm_order']) ? $_POST['mm_order'] : array();
                $parents   = isset($_POST['mm_parent']) && is_array($_POST['mm_parent']) ? $_POST['mm_parent'] : array();
                $icons     = isset($_POST['mm_icon']) && is_array($_POST['mm_icon']) ? $_POST['mm_icon'] : array();
                $iconUrls  = isset($_POST['mm_icon_url']) && is_array($_POST['mm_icon_url']) ? $_POST['mm_icon_url'] : array();
                $embModes  = isset($_POST['mm_embed_mode']) && is_array($_POST['mm_embed_mode']) ? $_POST['mm_embed_mode'] : array();
                $embUrls   = isset($_POST['mm_embed_url']) && is_array($_POST['mm_embed_url']) ? $_POST['mm_embed_url'] : array();
                $embHs     = isset($_POST['mm_embed_height']) && is_array($_POST['mm_embed_height']) ? $_POST['mm_embed_height'] : array();
                $embPages  = isset($_POST['mm_target_page']) && is_array($_POST['mm_target_page']) ? $_POST['mm_target_page'] : array();
                $embCats   = isset($_POST['mm_target_cat']) && is_array($_POST['mm_target_cat']) ? $_POST['mm_target_cat'] : array();
                $embHtmls  = isset($_POST['mm_embed_html']) && is_array($_POST['mm_embed_html']) ? $_POST['mm_embed_html'] : array();
                foreach ($titles as $rawId => $rawTitle) {
                    $rowData = array(
                        'id'          => (int) $rawId,
                        'title'       => wp_unslash((string) $rawTitle),
                        'url'         => isset($urls[$rawId]) ? wp_unslash((string) $urls[$rawId]) : '',
                        'order'       => isset($orders[$rawId]) ? (int) $orders[$rawId] : 0,
                        'parent'      => isset($parents[$rawId]) ? (int) $parents[$rawId] : 0,
                        'icon'        => isset($icons[$rawId]) ? wp_unslash((string) $icons[$rawId]) : '',
                        'icon_url'    => isset($iconUrls[$rawId]) ? wp_unslash((string) $iconUrls[$rawId]) : '',
                        'has_mode'    => isset($embModes[$rawId]),
                        'mode'        => isset($embModes[$rawId]) ? wp_unslash((string) $embModes[$rawId]) : '',
                        'embed_url'   => isset($embUrls[$rawId]) ? wp_unslash((string) $embUrls[$rawId]) : '',
                        'embed_h'     => isset($embHs[$rawId]) ? (int) $embHs[$rawId] : 740,
                        'target_page' => isset($embPages[$rawId]) ? (int) $embPages[$rawId] : 0,
                        'target_cat'  => isset($embCats[$rawId]) ? (int) $embCats[$rawId] : 0,
                    );
                    if (isset($embHtmls[$rawId])) {
                        $rowData['html'] = wp_unslash((string) $embHtmls[$rawId]);
                    }
                    $rows[] = $rowData;
                }
            }

            $syncTitles = isset($_POST['mm_sync_titles_present'])
                ? !empty($_POST['mm_sync_page_titles'])
                : (((string) ((function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array())['mm_sync_page_titles'] ?? '1')) === '1');
            $curOptMm = get_option('pa_sinova_starter_settings', array());
            if (!is_array($curOptMm)) {
                $curOptMm = array();
            }
            $curOptMm['mm_sync_page_titles'] = $syncTitles ? '1' : '0';
            update_option('pa_sinova_starter_settings', $curOptMm, false);
            unset($GLOBALS['pa_sinova_settings_memo']);

            $pageRefCounts = array();
            foreach ($rows as $rCnt) {
                if (!is_array($rCnt)) {
                    continue;
                }
                $rId = (int) ($rCnt['id'] ?? 0);
                if ($rId <= 0 || get_post_type($rId) !== 'nav_menu_item') {
                    continue;
                }
                $rMode = sanitize_key((string) ($rCnt['mode'] ?? ''));
                if ($rMode === 'switch_page' && !empty($rCnt['target_page'])) {
                    $refPid = (int) $rCnt['target_page'];
                } elseif ((string) get_post_meta($rId, '_menu_item_type', true) === 'post_type'
                    && (string) get_post_meta($rId, '_menu_item_object', true) === 'page') {
                    $refPid = (int) get_post_meta($rId, '_menu_item_object_id', true);
                } else {
                    $refPid = 0;
                }
                if ($refPid > 0) {
                    $pageRefCounts[$refPid] = ($pageRefCounts[$refPid] ?? 0) + 1;
                }
            }

            $iconCatalog = function_exists('pa_sinova_menu_icon_pack_catalog') ? pa_sinova_menu_icon_pack_catalog() : array();
            $updated     = 0;
            $syncedCount = 0;
            $errMsgs     = array();
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $itemId = (int) ($row['id'] ?? 0);
                if ($itemId <= 0 || get_post_type($itemId) !== 'nav_menu_item') {
                    continue;
                }
                $newTitle  = sanitize_text_field((string) ($row['title'] ?? ''));
                $newUrl    = trim((string) ($row['url'] ?? ''));
                $newOrder  = max(0, (int) ($row['order'] ?? 0));
                $newParent = max(0, (int) ($row['parent'] ?? 0));
                if ($newTitle === '') {
                    continue;
                }
                $prevRawItemTitle = trim((string) get_post_field('post_title', $itemId));
                $prevObjId        = (int) get_post_meta($itemId, '_menu_item_object_id', true);
                $prevEffTitle     = $prevRawItemTitle !== ''
                    ? $prevRawItemTitle
                    : ($prevObjId > 0 ? trim((string) get_post_field('post_title', $prevObjId)) : '');
                wp_update_post(array(
                    'ID'         => $itemId,
                    'post_title' => $newTitle,
                    'menu_order' => $newOrder,
                ));
                update_post_meta($itemId, '_menu_item_menu_item_parent', (string) $newParent);
                $itemType = (string) get_post_meta($itemId, '_menu_item_type', true);
                $origUrl  = ($itemType === 'custom') ? trim((string) get_post_meta($itemId, '_menu_item_url', true)) : '';
                $eUrl     = trim((string) ($row['embed_url'] ?? ''));

                if ($itemType === 'custom' && $newUrl !== '') {
                    $normCustom = pa_sinova_mm_normalize_link_url($newUrl);
                    if ($normCustom !== '') {
                        update_post_meta($itemId, '_menu_item_url', $normCustom);
                    }
                    if ($newUrl !== $origUrl && ($eUrl === '' || $eUrl === $origUrl)) {
                        $eUrl = $newUrl;
                    }
                }

                $hasMode = !empty($row['has_mode']) || isset($row['mode']);
                if ($hasMode && (string) ($row['mode'] ?? '') !== '') {
                    $eMode = sanitize_key((string) ($row['mode'] ?? 'default'));
                    if ($eUrl === '' && $newUrl !== '') {
                        $eUrl = $newUrl;
                    }
                    $opts = array(
                        'title'       => $newTitle,
                        'url'         => $eUrl,
                        'height'      => (int) ($row['embed_h'] ?? 740),
                        'target_page' => (int) ($row['target_page'] ?? 0),
                        'target_cat'  => (int) ($row['target_cat'] ?? 0),
                    );
                    if (array_key_exists('html', $row)) {
                        $opts['html'] = (string) $row['html'];
                    }
                    $eRes = pa_sinova_mm_save_item_override($itemId, $eMode, $opts);
                    if (empty($eRes['ok']) && !empty($eRes['error'])) {
                        $errMsgs[] = $newTitle . ': ' . $eRes['error'];
                    }
                }
                if ($syncTitles
                    && (string) get_post_meta($itemId, '_menu_item_type', true) === 'post_type'
                    && (string) get_post_meta($itemId, '_menu_item_object', true) === 'page'
                    && (string) get_post_meta($itemId, '_pa_mm_mode', true) === '') {
                    $curObjId = (int) get_post_meta($itemId, '_menu_item_object_id', true);
                    if ($curObjId > 0 && ($newTitle !== $prevEffTitle || ($pageRefCounts[$curObjId] ?? 0) <= 1)) {
                        if (pa_sinova_mm_sync_linked_page_title($itemId, $newTitle)) {
                            $syncedCount++;
                        }
                    }
                }
                if (array_key_exists('icon', $row)) {
                    $rawIco = sanitize_key((string) ($row['icon'] ?? ''));
                    $rawIcoUrl = trim((string) ($row['icon_url'] ?? ''));
                    if ($rawIco === '' || $rawIco === 'auto') {
                        delete_post_meta($itemId, '_pa_mm_icon');
                        delete_post_meta($itemId, '_pa_mm_icon_url');
                    } elseif ($rawIco === 'none') {
                        update_post_meta($itemId, '_pa_mm_icon', 'none');
                        delete_post_meta($itemId, '_pa_mm_icon_url');
                    } elseif ($rawIco === 'custom') {
                        $safeIcoUrl = '';
                        if ($rawIcoUrl !== '') {
                            if (strpos($rawIcoUrl, '/') === 0) {
                                $safeIcoUrl = esc_url_raw(home_url($rawIcoUrl), array('http', 'https'));
                            } else {
                                $safeIcoUrl = esc_url_raw($rawIcoUrl, array('http', 'https'));
                            }
                        }
                        if ($safeIcoUrl !== '') {
                            update_post_meta($itemId, '_pa_mm_icon', 'custom');
                            update_post_meta($itemId, '_pa_mm_icon_url', $safeIcoUrl);
                        } else {
                            delete_post_meta($itemId, '_pa_mm_icon');
                            delete_post_meta($itemId, '_pa_mm_icon_url');
                        }
                    } elseif (isset($iconCatalog[$rawIco])) {
                        update_post_meta($itemId, '_pa_mm_icon', $rawIco);
                        delete_post_meta($itemId, '_pa_mm_icon_url');
                    }
                }
                $updated++;
            }
            pa_sinova_mm_purge_caches();
            $syncNote = $syncedCount > 0 ? sprintf(' (%d judul halaman/banner modul turut diselaraskan, URL tetap aman).', $syncedCount) : '';
            if (!empty($errMsgs)) {
                return sprintf('Berhasil menyimpan %d item menu%s, namun ada catatan URL/target: %s', $updated, $syncNote, implode(' | ', array_slice($errMsgs, 0, 3)));
            }
            return sprintf('Berhasil menyimpan %d item menu, sub-menu & target laman/tautan%s (cache dibersihkan).', $updated, $syncNote);
        }

        if ($action === 'mm_add_item' || $action === 'ifr_create_menu_page') {
            $parentId = max(0, (int) ($_POST['mm_new_parent'] ?? 0));
            $pageId   = max(0, (int) ($_POST['mm_new_page_id'] ?? 0));
            $title    = sanitize_text_field(wp_unslash((string) ($_POST['mm_new_title'] ?? '')));
            $url      = trim(wp_unslash((string) ($_POST['mm_new_url'] ?? '')));
            $openMode = sanitize_key((string) ($_POST['mm_new_open_mode'] ?? ($action === 'ifr_create_menu_page' ? 'iframe' : 'normal')));
            $height   = max(260, min(1400, (int) ($_POST['mm_new_height'] ?? 740)));

            if ($openMode === 'iframe') {
                if ($url === '' && $pageId <= 0) {
                    return 'Gagal: Masukkan URL HTTPS tujuan untuk dijadikan Menu Iframe Portal.';
                }
                if ($pageId > 0) {
                    $pg = get_post($pageId);
                    if (!$pg) {
                        return 'Gagal: Laman yang dipilih tidak ditemukan.';
                    }
                    $label = $title !== '' ? $title : (string) $pg->post_title;
                    if ($url !== '') {
                        $sv = pa_sinova_mm_save_page_embed($pageId, 'iframe_only', $url, $height);
                        if (empty($sv['ok'])) {
                            return 'Gagal: ' . (string) ($sv['error'] ?? 'URL Iframe tidak valid.');
                        }
                    }
                    wp_update_nav_menu_item($menuId, 0, array(
                        'menu-item-title'     => $label,
                        'menu-item-object'    => 'page',
                        'menu-item-object-id' => $pageId,
                        'menu-item-type'      => 'post_type',
                        'menu-item-parent-id' => $parentId,
                        'menu-item-status'    => 'publish',
                    ));
                    pa_sinova_mm_purge_caches();
                    return 'Sub-menu Iframe Portal berhasil dihubungkan ke laman dan siap tampil tanpa blokir CSP.';
                }
                if ($title === '') {
                    return 'Gagal: Label Menu wajib diisi untuk membuat Halaman Iframe baru.';
                }
                $cr = pa_sinova_mm_create_iframe_page($title, $url, $height);
                if (empty($cr['ok'])) {
                    return 'Gagal: ' . (string) ($cr['error'] ?? 'Tidak dapat membuat halaman iframe.');
                }
                wp_update_nav_menu_item($menuId, 0, array(
                    'menu-item-title'     => $title,
                    'menu-item-object'    => 'page',
                    'menu-item-object-id' => (int) $cr['page_id'],
                    'menu-item-type'      => 'post_type',
                    'menu-item-parent-id' => $parentId,
                    'menu-item-status'    => 'publish',
                ));
                pa_sinova_mm_purge_caches();
                $chk = function_exists('pa_sinova_check_iframe_blocked_by_target') ? pa_sinova_check_iframe_blocked_by_target((string) $cr['url'], true) : array('blocked' => false);
                if (!empty($chk['blocked'])) {
                    return sprintf('Halaman & menu "%s" berhasil dibuat. Catatan: situs tujuan menolak sematan langsung, sehingga Smart Iframe SINOVA otomatis menampilkan Kartu Portal + tombol Tab Baru (bukan pesan blocked).', $title);
                }
                return sprintf('Halaman & menu Iframe Portal "%s" berhasil dibuat dan dipasang (CSP frame-src diizinkan otomatis).', $title);
            }

            if ($pageId > 0) {
                $pg = get_post($pageId);
                if (!$pg) {
                    return 'Gagal: Laman yang dipilih tidak ditemukan.';
                }
                $label = $title !== '' ? $title : (string) $pg->post_title;
                wp_update_nav_menu_item($menuId, 0, array(
                    'menu-item-title'     => $label,
                    'menu-item-object'    => 'page',
                    'menu-item-object-id' => $pageId,
                    'menu-item-type'      => 'post_type',
                    'menu-item-parent-id' => $parentId,
                    'menu-item-status'    => 'publish',
                ));
            } else {
                if ($title === '') {
                    return 'Gagal: Judul menu/sub-menu wajib diisi.';
                }
                $normUrl        = $url !== '' ? pa_sinova_mm_normalize_link_url($url) : '';
                $finalUrl       = $normUrl !== '' ? $normUrl : '#';
                $resolvedPageId = ($finalUrl !== '#') ? pa_sinova_mm_resolve_internal_page_id($finalUrl) : 0;
                if ($resolvedPageId > 0) {
                    wp_update_nav_menu_item($menuId, 0, array(
                        'menu-item-title'     => $title,
                        'menu-item-object'    => 'page',
                        'menu-item-object-id' => $resolvedPageId,
                        'menu-item-type'      => 'post_type',
                        'menu-item-parent-id' => $parentId,
                        'menu-item-status'    => 'publish',
                    ));
                } else {
                    wp_update_nav_menu_item($menuId, 0, array(
                        'menu-item-title'     => $title,
                        'menu-item-url'       => $finalUrl,
                        'menu-item-type'      => 'custom',
                        'menu-item-parent-id' => $parentId,
                        'menu-item-status'    => 'publish',
                    ));
                }
            }

            pa_sinova_mm_purge_caches();
            return $parentId > 0 ? 'Sub-menu baru berhasil ditambahkan.' : 'Menu utama baru berhasil ditambahkan.';
        }

        if ($action === 'ifr_save_mappings') {
            $rows    = array();
            $rawJson = isset($_POST['ifr_payload_json']) ? trim(wp_unslash((string) $_POST['ifr_payload_json'])) : '';
            if ($rawJson !== '') {
                $decoded = json_decode($rawJson, true);
                if (is_array($decoded)) {
                    $rows = $decoded;
                }
            }
            if (empty($rows)) {
                $modes   = isset($_POST['ifr_mode']) && is_array($_POST['ifr_mode']) ? $_POST['ifr_mode'] : array();
                $urls    = isset($_POST['ifr_url']) && is_array($_POST['ifr_url']) ? $_POST['ifr_url'] : array();
                $htmls   = isset($_POST['ifr_html']) && is_array($_POST['ifr_html']) ? $_POST['ifr_html'] : array();
                $heights = isset($_POST['ifr_height']) && is_array($_POST['ifr_height']) ? $_POST['ifr_height'] : array();
                $tPages  = isset($_POST['ifr_target_page']) && is_array($_POST['ifr_target_page']) ? $_POST['ifr_target_page'] : array();
                $tCats   = isset($_POST['ifr_target_cat']) && is_array($_POST['ifr_target_cat']) ? $_POST['ifr_target_cat'] : array();
                foreach ($modes as $rawId => $rawMode) {
                    $rows[] = array(
                        'id'          => (int) $rawId,
                        'mode'        => wp_unslash((string) $rawMode),
                        'url'         => isset($urls[$rawId]) ? wp_unslash((string) $urls[$rawId]) : '',
                        'html'        => isset($htmls[$rawId]) ? wp_unslash((string) $htmls[$rawId]) : '',
                        'height'      => isset($heights[$rawId]) ? (int) $heights[$rawId] : 740,
                        'target_page' => isset($tPages[$rawId]) ? (int) $tPages[$rawId] : 0,
                        'target_cat'  => isset($tCats[$rawId]) ? (int) $tCats[$rawId] : 0,
                    );
                }
            }

            $saved = 0;
            $warns = array();
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $itemId = (int) ($row['id'] ?? 0);
                if ($itemId <= 0 || get_post_type($itemId) !== 'nav_menu_item') {
                    continue;
                }
                $mode     = sanitize_key((string) ($row['mode'] ?? 'default'));
                $lbl      = (string) get_post_field('post_title', $itemId);
                $sv       = pa_sinova_mm_save_item_override($itemId, $mode, array(
                    'title'       => $lbl,
                    'url'         => (string) ($row['url'] ?? ''),
                    'html'        => (string) ($row['html'] ?? ''),
                    'height'      => (int) ($row['height'] ?? 740),
                    'target_page' => (int) ($row['target_page'] ?? 0),
                    'target_cat'  => (int) ($row['target_cat'] ?? 0),
                ));
                if (empty($sv['ok']) && !empty($sv['error'])) {
                    $warns[] = ($lbl ?: ('ID ' . $itemId)) . ': ' . $sv['error'];
                } else {
                    $saved++;
                }
            }
            pa_sinova_mm_purge_caches();
            if (!empty($warns)) {
                return sprintf('Pengaturan %d menu/sub-menu diperbarui dengan catatan: %s', $saved, implode(' | ', array_slice($warns, 0, 3)));
            }
            return sprintf('Berhasil menyimpan target laman & mode Iframe/Tautan untuk %d menu & sub-menu (cache dibersihkan).', $saved);
        }

        if ($action === 'ifr_convert_custom') {
            $itemId = max(0, (int) ($_POST['ifr_item_id'] ?? 0));
            $height = max(260, min(1400, (int) ($_POST['ifr_item_height'] ?? 740)));
            if ($itemId <= 0 || get_post_type($itemId) !== 'nav_menu_item') {
                return 'Gagal: Item menu tidak ditemukan.';
            }
            $rawUrl = trim((string) get_post_meta($itemId, '_menu_item_url', true));
            $title  = sanitize_text_field((string) get_post_field('post_title', $itemId)) ?: 'Layanan Portal';
            $cr     = pa_sinova_mm_create_iframe_page($title, $rawUrl, $height);
            if (empty($cr['ok'])) {
                return 'Gagal: ' . (string) ($cr['error'] ?? 'Gagal mengonversi tautan ke Iframe.');
            }
            update_post_meta($itemId, '_menu_item_type', 'post_type');
            update_post_meta($itemId, '_menu_item_object', 'page');
            update_post_meta($itemId, '_menu_item_object_id', (string) $cr['page_id']);
            update_post_meta($itemId, '_menu_item_url', '');
            pa_sinova_mm_purge_caches();
            return sprintf('Menu "%s" berhasil dikonversi menjadi Halaman Iframe Portal (dengan sidebar navigasi otomatis & anti-block CSP).', $title);
        }

        if ($action === 'mm_delete_item') {
            $delId = max(0, (int) ($_POST['mm_delete_id'] ?? 0));
            if ($delId > 0 && get_post_type($delId) === 'nav_menu_item') {
                $items    = wp_get_nav_menu_items($menuId, array('post_status' => 'publish,draft')) ?: array();
                $queue    = array($delId);
                $toDelete = array($delId => true);
                while (!empty($queue)) {
                    $curId = (int) array_shift($queue);
                    foreach ($items as $it) {
                        $childId = (int) $it->ID;
                        if ((int) $it->menu_item_parent === $curId && !isset($toDelete[$childId])) {
                            $toDelete[$childId] = true;
                            $queue[]            = $childId;
                        }
                    }
                }
                foreach (array_keys($toDelete) as $rmId) {
                    wp_delete_post((int) $rmId, true);
                }
                pa_sinova_mm_purge_caches();
                $cnt = count($toDelete);
                return $cnt > 1 ? sprintf('Item menu beserta %d sub-item turunannya berhasil dihapus.', $cnt - 1) : 'Item menu berhasil dihapus.';
            }
            return 'Gagal: Item menu tidak ditemukan.';
        }

        return null;
    }
}

if (!function_exists('pa_sinova_mm_grouped_items')) {
    function pa_sinova_mm_grouped_items(int $menuId): array {
        $items    = wp_get_nav_menu_items($menuId, array('post_status' => 'publish,draft')) ?: array();
        $parents  = array();
        $children = array();
        foreach ($items as $it) {
            $pid = (int) $it->menu_item_parent;
            if ($pid === 0) {
                $parents[] = $it;
            } else {
                $children[$pid][] = $it;
            }
        }
        return array('parents' => $parents, 'children' => $children);
    }
}

if (!function_exists('pa_sinova_mm_item_mode_badge')) {
    function pa_sinova_mm_item_mode_badge(object $item): array {
        $itemId     = (int) ($item->ID ?? 0);
        $isCustom   = ((string) ($item->type ?? '') === 'custom');
        $isTaxCat   = ((string) ($item->type ?? '') === 'taxonomy' && (string) ($item->object ?? '') === 'category');
        $objId      = (int) ($item->object_id ?? 0);
        $itemMmMode = $itemId > 0 ? sanitize_key((string) get_post_meta($itemId, '_pa_mm_mode', true)) : '';
        $itemMmUrl  = $itemId > 0 ? trim((string) get_post_meta($itemId, '_pa_mm_url', true)) : '';

        if ($itemMmMode === 'redirect_same' && $itemMmUrl !== '') {
            return array('mode' => 'redirect_same', 'is_custom' => $isCustom, 'is_cat' => $isTaxCat, 'object_id' => $objId, 'url' => $itemMmUrl, 'html' => '', 'height' => 740, 'label' => '🔗 Arahkan URL', 'bg' => '#e0f2fe', 'color' => '#075985');
        }
        if ($itemMmMode === 'redirect' && $itemMmUrl !== '') {
            return array('mode' => 'redirect', 'is_custom' => $isCustom, 'is_cat' => $isTaxCat, 'object_id' => $objId, 'url' => $itemMmUrl, 'html' => '', 'height' => 740, 'label' => '↗ Tab Baru', 'bg' => '#fef3c7', 'color' => '#92400e');
        }

        if ($isTaxCat) {
            return array(
                'mode'      => 'default',
                'is_custom' => false,
                'is_cat'    => true,
                'object_id' => $objId,
                'url'       => '',
                'html'      => '',
                'height'    => 740,
                'label'     => '🏷 Kategori WP',
                'bg'        => '#ecfdf5',
                'color'     => '#065f46',
            );
        }

        if ($isCustom) {
            $url      = (string) ($item->url ?? '');
            $urlHost  = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
            $siteHost = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
            $isExt    = ($urlHost !== '' && $siteHost !== '' && $urlHost !== $siteHost);
            $isBlank  = ((string) ($item->target ?? '') === '_blank');
            $isLink   = ($url !== '' && $url !== '#');
            return array(
                'mode'      => $isBlank ? 'redirect' : ($isLink ? 'redirect_same' : 'default'),
                'is_custom' => true,
                'is_cat'    => false,
                'object_id' => 0,
                'url'       => $url,
                'html'      => '',
                'height'    => 740,
                'label'     => $isExt ? '↗ Link Eksternal' : ($isLink ? '🔗 Tautan Kustom' : '• Induk / Tautan'),
                'bg'        => $isExt ? '#fef3c7' : '#f1f5f9',
                'color'     => $isExt ? '#92400e' : '#475569',
            );
        }

        $mode = $objId > 0 ? sanitize_key((string) get_post_meta($objId, '_pa_page_embed_mode', true)) : 'default';
        $url  = $objId > 0 ? trim((string) get_post_meta($objId, '_pa_page_embed_url', true)) : '';
        $html = $objId > 0 ? (string) get_post_meta($objId, '_pa_page_embed_html', true) : '';
        $h    = $objId > 0 ? (int) get_post_meta($objId, '_pa_page_embed_height', true) : 740;
        if ($h < 260 || $h > 1400) {
            $h = 740;
        }
        if ($mode === 'custom_html' && trim($html) !== '') {
            return array('mode' => 'custom_html', 'is_custom' => false, 'object_id' => $objId, 'url' => '', 'html' => $html, 'height' => $h, 'label' => '🧩 Custom HTML', 'bg' => '#f3e8ff', 'color' => '#6b21a8');
        }
        if ($mode === 'iframe_only' && $url !== '') {
            return array('mode' => 'iframe_only', 'is_custom' => false, 'object_id' => $objId, 'url' => $url, 'html' => '', 'height' => $h, 'label' => '🖥 Iframe Penuh', 'bg' => '#dcfce7', 'color' => '#14532d');
        }
        if ($mode === 'iframe_top' && $url !== '') {
            return array('mode' => 'iframe_top', 'is_custom' => false, 'object_id' => $objId, 'url' => $url, 'html' => '', 'height' => $h, 'label' => '🖥 Iframe + Konten', 'bg' => '#dbeafe', 'color' => '#1e3a8a');
        }
        if ($mode === 'redirect_same' && $url !== '') {
            return array('mode' => 'redirect_same', 'is_custom' => false, 'object_id' => $objId, 'url' => $url, 'html' => '', 'height' => $h, 'label' => '🔗 Arahkan URL', 'bg' => '#e0f2fe', 'color' => '#075985');
        }
        if ($mode === 'redirect' && $url !== '') {
            return array('mode' => 'redirect', 'is_custom' => false, 'object_id' => $objId, 'url' => $url, 'html' => '', 'height' => $h, 'label' => '↗ Link Luar', 'bg' => '#fef3c7', 'color' => '#92400e');
        }
        return array('mode' => 'default', 'is_custom' => false, 'object_id' => $objId, 'url' => '', 'html' => '', 'height' => $h, 'label' => '📄 Laman WP', 'bg' => '#f1f5f9', 'color' => '#475569');
    }
}

if (!function_exists('pa_sinova_mm_render_parent_options')) {
    /**
     * Merender opsi induk Level 1 dan Sub-Menu Level 2 untuk menambah item hingga kedalaman Level 3.
     */
    function pa_sinova_mm_render_parent_options(array $parents, array $children): void {
        echo '<option value="0">— Menu Utama (Induk) —</option>';
        foreach ($parents as $pr) {
            $pid = (int) $pr->ID;
            echo '<option value="' . esc_attr((string) $pid) . '">↳ Sub-menu: ' . esc_html((string) $pr->title) . '</option>';
            foreach ($children[$pid] ?? array() as $kd) {
                echo '<option value="' . esc_attr((string) $kd->ID) . '">&nbsp;&nbsp;↳↳ Sub-sub (Lv.3): ' . esc_html((string) $pr->title . ' › ' . (string) $kd->title) . '</option>';
            }
        }
    }
}

if (!function_exists('pa_sinova_mm_render_page_options')) {
    /**
     * Merender pilihan Laman WordPress terbit untuk pemilih target menu.
     */
    function pa_sinova_mm_render_page_options(array $allPages, int $selectedId = 0): void {
        echo '<option value="0">— Pilih Laman WP Tujuan —</option>';
        foreach ($allPages as $pg) {
            $pgId   = (int) $pg->ID;
            $pgSlug = (string) $pg->post_name;
            $sel    = selected($selectedId, $pgId, false);
            echo '<option value="' . esc_attr((string) $pgId) . '"' . $sel . '>' . esc_html((string) $pg->post_title . ($pgSlug !== '' ? ' (/' . $pgSlug . '/)' : '')) . '</option>';
        }
    }
}

if (!function_exists('pa_sinova_mm_render_cat_options')) {
    /**
     * Merender pilihan Kategori Pos WordPress untuk menu arsip per kategori.
     */
    function pa_sinova_mm_render_cat_options(array $allCats, int $selectedId = 0): void {
        echo '<option value="0">— Pilih Kategori Pos WP Tujuan —</option>';
        foreach ($allCats as $ct) {
            $ctId = (int) ($ct->term_id ?? 0);
            if ($ctId <= 0) {
                continue;
            }
            $sel = selected($selectedId, $ctId, false);
            echo '<option value="' . esc_attr((string) $ctId) . '"' . $sel . '>' . esc_html((string) $ct->name . ' (' . (int) ($ct->count ?? 0) . ' pos)') . '</option>';
        }
    }
}

if (!function_exists('pa_sinova_mm_render_lazy_page_option')) {
    /**
     * Merender opsi awal ringan (default + pilihan aktif saja) untuk lazy hydration via <template>.
     */
    function pa_sinova_mm_render_lazy_page_option(array $allPages, int $selectedId = 0): void {
        echo '<option value="0">— Pilih Laman WP Tujuan —</option>';
        if ($selectedId > 0) {
            foreach ($allPages as $pg) {
                if ((int) $pg->ID === $selectedId) {
                    $pgSlug = (string) $pg->post_name;
                    echo '<option value="' . esc_attr((string) $selectedId) . '" selected="selected">' . esc_html((string) $pg->post_title . ($pgSlug !== '' ? ' (/' . $pgSlug . '/)' : '')) . '</option>';
                    break;
                }
            }
        }
    }
}

if (!function_exists('pa_sinova_mm_render_lazy_cat_option')) {
    /**
     * Merender opsi awal ringan kategori (default + pilihan aktif saja) untuk lazy hydration via <template>.
     */
    function pa_sinova_mm_render_lazy_cat_option(array $allCats, int $selectedId = 0): void {
        echo '<option value="0">— Pilih Kategori Pos WP Tujuan —</option>';
        if ($selectedId > 0) {
            foreach ($allCats as $ct) {
                if ((int) ($ct->term_id ?? 0) === $selectedId) {
                    echo '<option value="' . esc_attr((string) $selectedId) . '" selected="selected">' . esc_html((string) $ct->name . ' (' . (int) ($ct->count ?? 0) . ' pos)') . '</option>';
                    break;
                }
            }
        }
    }
}

if (!function_exists('pa_sinova_mm_render_fold_controls')) {
    /**
     * Merender kontrol lipat "Atur Target Laman / Kategori / URL / Mode Iframe" secara konsisten.
     */
    function pa_sinova_mm_render_fold_controls(int $kid, array $kMeta, array $allPages, string $rawUrl = '', array $allCats = array(), int $parentId = 0, array $parentsList = array()): void {
        $mode     = (string) ($kMeta['mode'] ?? 'default');
        $objId    = (int) ($kMeta['object_id'] ?? 0);
        $isCustom = !empty($kMeta['is_custom']);
        $isCat    = !empty($kMeta['is_cat']);
        $showUrl  = in_array($mode, array('redirect_same', 'redirect', 'iframe_only', 'iframe_top'), true);
        $showH    = in_array($mode, array('iframe_only', 'iframe_top'), true);
        $showHtml = ($mode === 'custom_html');
        $summary  = $isCustom && $rawUrl !== '' && $rawUrl !== '#'
            ? (wp_parse_url($rawUrl, PHP_URL_PATH) ?: $rawUrl)
            : ($kMeta['url'] !== '' ? (wp_parse_url($kMeta['url'], PHP_URL_HOST) ?: $kMeta['url']) : '');
        ?>
        <details class="pa-mm-subfold"<?php echo ($mode !== 'default' && !$isCustom) ? ' open' : ''; ?>>
            <summary>⚙ Target &amp; Sematan<?php echo $summary !== '' ? ' · ' . esc_html((string) $summary) : ''; ?></summary>
            <div class="pa-mm-subfold-body" data-mm-row="<?php echo $kid; ?>">
                <select name="mm_embed_mode[<?php echo $kid; ?>]" class="pa-mm-mode-sel" data-row="<?php echo $kid; ?>" style="width:100%;font-size:11.5px;">
                    <option value="default" <?php selected($mode, 'default'); ?>>📄 Target Saat Ini (Bawaan)</option>
                    <option value="switch_page" <?php selected($mode, 'switch_page'); ?>>📑 Arahkan ke Laman WP Lain</option>
                    <option value="switch_category" <?php selected($mode, 'switch_category'); ?>>🏷 Arahkan ke Kategori Pos WP</option>
                    <option value="redirect_same" <?php selected($mode, 'redirect_same'); ?>>🔗 Arahkan ke URL Lain (Tab Sama)</option>
                    <option value="redirect" <?php selected($mode, 'redirect'); ?>>↗ Arahkan ke URL / Link Luar (Tab Baru)</option>
                    <option value="iframe_only" <?php selected($mode, 'iframe_only'); ?>>🖥 Iframe Penuh</option>
                    <option value="iframe_top" <?php selected($mode, 'iframe_top'); ?>>🖥 Iframe + Konten</option>
                    <option value="custom_html" <?php selected($mode, 'custom_html'); ?>>🧩 Custom HTML / Embed</option>
                </select>
                <div class="pa-mm-ctl-page" data-row="<?php echo $kid; ?>" hidden>
                    <?php $selPageId = $isCat ? 0 : $objId; ?>
                    <select name="mm_target_page[<?php echo $kid; ?>]" data-mm-lazy="pages" data-selected="<?php echo esc_attr((string) $selPageId); ?>" style="width:100%;font-size:11.5px;">
                        <?php pa_sinova_mm_render_lazy_page_option($allPages, $selPageId); ?>
                    </select>
                </div>
                <div class="pa-mm-ctl-cat" data-row="<?php echo $kid; ?>" hidden>
                    <?php $selCatId = $isCat ? $objId : 0; ?>
                    <select name="mm_target_cat[<?php echo $kid; ?>]" data-mm-lazy="cats" data-selected="<?php echo esc_attr((string) $selCatId); ?>" style="width:100%;font-size:11.5px;">
                        <?php pa_sinova_mm_render_lazy_cat_option($allCats, $selCatId); ?>
                    </select>
                </div>
                <div class="pa-mm-ctl-url" data-row="<?php echo $kid; ?>"<?php echo $showUrl ? '' : ' hidden'; ?>>
                    <input type="text" name="mm_embed_url[<?php echo $kid; ?>]" value="<?php echo esc_attr($kMeta['url']); ?>" placeholder="https://... atau /slug-halaman/" style="width:100%;font-size:11.5px;">
                </div>
                <div class="pa-mm-ctl-h" data-row="<?php echo $kid; ?>"<?php echo $showH ? '' : ' hidden'; ?>>
                    <input type="number" name="mm_embed_height[<?php echo $kid; ?>]" value="<?php echo esc_attr((string) $kMeta['height']); ?>" min="260" max="1400" title="Tinggi iframe (px)" style="width:100%;font-size:11.5px;">
                </div>
                <?php if ($parentId > 0 && !empty($parentsList)) : ?>
                    <div class="pa-mm-ctl-parent" data-row="<?php echo $kid; ?>" style="grid-column:1 / -1;display:flex;align-items:center;gap:6px;font-size:11px;color:#475569;">
                        <span>Pindah ke Induk:</span>
                        <select class="pa-mm-reparent-sel" data-row="<?php echo $kid; ?>" style="font-size:11.5px;flex:1;">
                            <?php foreach ($parentsList as $pOpt) : ?>
                                <option value="<?php echo (int) $pOpt->ID; ?>" <?php selected($parentId, (int) $pOpt->ID); ?>><?php echo esc_html((string) $pOpt->title); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="pa-mm-ctl-html" data-row="<?php echo $kid; ?>" style="grid-column:1 / -1;"<?php echo $showHtml ? '' : ' hidden'; ?>>
                    <textarea name="mm_embed_html[<?php echo $kid; ?>]" rows="3" placeholder="Tempel Custom HTML / <iframe> / [shortcode]" style="width:100%;font-family:monospace;font-size:11.5px;"><?php echo esc_textarea((string) ($kMeta['html'] ?? '')); ?></textarea>
                </div>
            </div>
        </details>
        <?php
    }
}

if (!function_exists('pa_sinova_mm_render_subrow')) {
    /**
     * Merender satu baris edit sub-menu Level 2 maupun Level 3 yang mendukung drag & drop.
     */
    function pa_sinova_mm_render_subrow(object $kd, int $parentId, bool $isLevel3 = false, array $allPages = array(), array $allCats = array(), array $parentsList = array()): void {
        $kid     = (int) $kd->ID;
        $kCustom = ((string) ($kd->type ?? '') === 'custom');
        $kMeta   = pa_sinova_mm_item_mode_badge($kd);
        $curIco  = sanitize_key((string) get_post_meta($kid, '_pa_mm_icon', true));
        $curIcoUrl = trim((string) get_post_meta($kid, '_pa_mm_icon_url', true));
        $catalog   = function_exists('pa_sinova_menu_icon_pack_catalog') ? pa_sinova_menu_icon_pack_catalog() : array();
        $guessKey  = function_exists('pa_sinova_guess_menu_icon_key') ? pa_sinova_guess_menu_icon_key((string) $kd->title, (string) ($kd->url ?? ''), (string) ($kd->object ?? '')) : 'file-text';
        $effKey    = ($curIco !== '' && isset($catalog[$curIco])) ? $curIco : $guessKey;
        $previewHtml = '';
        if ($curIco === 'none') {
            $previewHtml = '<span style="font-size:11px;color:#94a3b8;font-weight:700;">—</span>';
        } elseif ($curIco === 'custom' && $curIcoUrl !== '') {
            $previewHtml = '<img src="' . esc_url($curIcoUrl) . '" alt="" style="width:16px;height:16px;object-fit:contain;display:block;">';
        } elseif (isset($catalog[$effKey])) {
            $previewHtml = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $catalog[$effKey]['body'] . '</svg>';
        } else {
            $previewHtml = '<span style="font-size:12px;">✨</span>';
        }
        $icoTipTitle = $curIco === 'none'
            ? 'Tanpa ikon — klik untuk pilih dari 48 ikon atau unggah'
            : ($curIco === 'custom' ? 'Ikon kustom — klik untuk ganti' : (($curIco !== '' && isset($catalog[$curIco])) ? 'Ikon: ' . $catalog[$curIco]['label'] : 'Otomatis (' . ($catalog[$guessKey]['label'] ?? $guessKey) . ') — klik untuk ganti'));
        ?>
        <div class="pa-mm-row-wrap <?php echo $isLevel3 ? 'pa-mm-lvl3-item' : 'pa-mm-sub-item'; ?>" data-mm-item="<?php echo $kid; ?>" data-mm-level="<?php echo $isLevel3 ? '3' : '2'; ?>" data-mm-mode="<?php echo esc_attr((string) $kMeta['mode']); ?>">
            <div class="pa-mm-row-head">
                <button type="button" class="pa-mm-grip" title="Seret untuk memindahkan posisi atau induk" aria-label="Seret untuk mengurutkan">&#8942;&#8942;</button>
                <button type="button" class="pa-mm-ico-pick-btn<?php echo $curIco !== '' && $curIco !== 'none' ? ' is-custom' : ''; ?>" data-row="<?php echo $kid; ?>" data-guess="<?php echo esc_attr($guessKey); ?>" title="<?php echo esc_attr($icoTipTitle); ?>" aria-label="<?php echo esc_attr('Pilih ikon sub-menu ' . (string) $kd->title); ?>"><?php echo $previewHtml; ?></button>
                <input type="text" class="pa-mm-title-inp" name="mm_title[<?php echo $kid; ?>]" value="<?php echo esc_attr((string) $kd->title); ?>" placeholder="Label sub-menu">
                <?php if ($kCustom) : ?>
                    <input type="text" class="pa-mm-url-inp" name="mm_url[<?php echo $kid; ?>]" value="<?php echo esc_attr((string) $kd->url); ?>" placeholder="https://... atau /slug/">
                <?php else : ?>
                    <span class="pa-mm-badge" style="background:<?php echo esc_attr($kMeta['bg']); ?>;color:<?php echo esc_attr($kMeta['color']); ?>;"><?php echo esc_html($kMeta['label']); ?></span>
                <?php endif; ?>
                <div class="pa-mm-row-acts">
                    <button type="button" class="button button-small pa-mm-move-btn" data-dir="-1" title="Geser naik" aria-label="Geser naik">&uarr;</button>
                    <button type="button" class="button button-small pa-mm-move-btn" data-dir="1" title="Geser turun" aria-label="Geser turun">&darr;</button>
                    <button type="button" class="button button-small pa-mm-del-btn" data-id="<?php echo $kid; ?>" data-title="<?php echo esc_attr((string) $kd->title); ?>" title="Hapus" style="color:#b91c1c;">&times;</button>
                </div>
                <input type="hidden" name="mm_order[<?php echo $kid; ?>]" value="<?php echo esc_attr((string) $kd->menu_order); ?>">
                <input type="hidden" name="mm_parent[<?php echo $kid; ?>]" value="<?php echo $parentId; ?>">
                <input type="hidden" name="mm_icon[<?php echo $kid; ?>]" value="<?php echo esc_attr($curIco); ?>">
                <input type="hidden" name="mm_icon_url[<?php echo $kid; ?>]" value="<?php echo esc_attr($curIcoUrl); ?>">
            </div>
            <?php pa_sinova_mm_render_fold_controls($kid, $kMeta, $allPages, (string) ($kd->url ?? ''), $allCats, $isLevel3 ? 0 : $parentId, $parentsList); ?>
        </div>
        <?php
    }
}

if (!function_exists('pa_sinova_mm_render_iframe_row')) {
    /**
     * Merender satu baris tabel pada tab Sematan Iframe Menu untuk Level 1, 2, maupun 3.
     */
    function pa_sinova_mm_render_iframe_row(object $item, int $level = 1, array $allPages = array(), array $allCats = array()): void {
        $id    = (int) $item->ID;
        $meta  = pa_sinova_mm_item_mode_badge($item);
        $isCat = !empty($meta['is_cat']);
        $pad   = $level === 3 ? 'padding-left:42px;' : ($level === 2 ? 'padding-left:22px;' : '');
        $pfx   = $level === 3 ? '↳↳ ' : ($level === 2 ? '↳ ' : '');
        ?>
        <tr data-ifr-item="<?php echo $id; ?>"<?php echo $level === 1 ? ' class="pa-ifr-parent-row"' : ''; ?>>
            <td style="<?php echo esc_attr($pad); ?>"><?php echo esc_html($pfx . (string) $item->title); ?></td>
            <td><span class="pa-mm-badge" style="background:<?php echo esc_attr($meta['bg']); ?>;color:<?php echo esc_attr($meta['color']); ?>;"><?php echo esc_html($meta['label']); ?></span></td>
            <td>
                <select name="ifr_mode[<?php echo $id; ?>]" class="pa-ifr-mode-sel" data-row="<?php echo $id; ?>" style="width:100%;font-size:12px;">
                    <option value="default" <?php selected($meta['mode'], 'default'); ?>>📄 Target Saat Ini</option>
                    <option value="switch_page" <?php selected($meta['mode'], 'switch_page'); ?>>📑 Pindah ke Laman WP Lain</option>
                    <option value="switch_category" <?php selected($meta['mode'], 'switch_category'); ?>>🏷 Arahkan ke Kategori Pos WP</option>
                    <option value="redirect_same" <?php selected($meta['mode'], 'redirect_same'); ?>>🔗 Arahkan ke URL (Tab Sama)</option>
                    <option value="redirect" <?php selected($meta['mode'], 'redirect'); ?>>↗ Link Luar (Tab Baru)</option>
                    <option value="iframe_only" <?php selected($meta['mode'], 'iframe_only'); ?>>🖥 Sematkan Iframe Penuh</option>
                    <option value="iframe_top" <?php selected($meta['mode'], 'iframe_top'); ?>>🖥 Iframe di Atas Konten</option>
                    <option value="custom_html" <?php selected($meta['mode'], 'custom_html'); ?>>🧩 Custom HTML / Embed</option>
                </select>
            </td>
            <td>
                <span id="pa-ifr-def-<?php echo $id; ?>" style="font-size:11.5px;color:#64748b;"<?php echo $meta['mode'] === 'default' ? '' : ' hidden'; ?>>Memakai target bawaan (pilih mode di kiri untuk ganti target)</span>
                <?php $selIfrPageId = $isCat ? 0 : (int) ($meta['object_id'] ?? 0); $selIfrCatId = $isCat ? (int) ($meta['object_id'] ?? 0) : 0; ?>
                <select name="ifr_target_page[<?php echo $id; ?>]" id="pa-ifr-page-<?php echo $id; ?>" data-mm-lazy="pages" data-selected="<?php echo esc_attr((string) $selIfrPageId); ?>" style="width:100%;font-size:12px;" hidden>
                    <?php pa_sinova_mm_render_lazy_page_option($allPages, $selIfrPageId); ?>
                </select>
                <select name="ifr_target_cat[<?php echo $id; ?>]" id="pa-ifr-cat-<?php echo $id; ?>" data-mm-lazy="cats" data-selected="<?php echo esc_attr((string) $selIfrCatId); ?>" style="width:100%;font-size:12px;" hidden>
                    <?php pa_sinova_mm_render_lazy_cat_option($allCats, $selIfrCatId); ?>
                </select>
                <input type="text" name="ifr_url[<?php echo $id; ?>]" id="pa-ifr-url-<?php echo $id; ?>" value="<?php echo esc_attr($meta['url']); ?>" placeholder="<?php echo $level === 1 ? 'https://... atau /slug/' : 'https://capaian.pa-...go.id/... atau /slug/'; ?>" style="width:100%;font-size:12px;"<?php echo in_array($meta['mode'], array('default', 'custom_html', 'switch_page', 'switch_category'), true) ? ' hidden' : ''; ?>>
                <textarea name="ifr_html[<?php echo $id; ?>]" id="pa-ifr-html-<?php echo $id; ?>" rows="3" placeholder="Tempel Custom HTML / <iframe ...> / [shortcode]" style="width:100%;font-family:monospace;font-size:11.5px;"<?php echo $meta['mode'] === 'custom_html' ? '' : ' hidden'; ?>><?php echo esc_textarea((string) ($meta['html'] ?? '')); ?></textarea>
            </td>
            <td>
                <div style="display:flex;gap:4px;align-items:center;">
                    <input type="number" name="ifr_height[<?php echo $id; ?>]" value="<?php echo esc_attr((string) $meta['height']); ?>" min="260" max="1400" title="Tinggi iframe (px)" style="width:68px;font-size:12px;">
                    <?php if ($level > 1 && !empty($meta['is_custom']) && $meta['url'] !== '' && $meta['url'] !== '#') : ?>
                        <button type="button" class="button button-small pa-ifr-conv-btn" data-id="<?php echo $id; ?>" title="Konversi instan tautan ini ke Laman Iframe Portal">🖥</button>
                    <?php endif; ?>
                    <?php if ((string) $item->url !== '' && (string) $item->url !== '#') : ?>
                        <a href="<?php echo esc_url((string) $item->url); ?>" target="_blank" rel="noopener noreferrer" class="button button-small" title="Buka halaman/link">↗</a>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <?php
    }
}

if (!function_exists('pa_sinova_mm_render_tab')) {
    function pa_sinova_mm_render_tab(string $initialSubTab = 'tree'): void {
        $subTab    = in_array($initialSubTab, array('tree', 'iframes'), true) ? $initialSubTab : 'tree';
        $menu      = pa_sinova_mm_get_primary_menu();
        $allMenus  = wp_get_nav_menus();
        $backup    = get_option('pa_sinova_menu_backup_v1', array());
        $hasBackup = is_array($backup) && !empty($backup['items']);
        $testedUrl = isset($_POST['ifr_test_url_val']) ? trim(wp_unslash((string) $_POST['ifr_test_url_val'])) : '';
        if (isset($_POST['pa_sinova_action']) && strpos((string) $_POST['pa_sinova_action'], 'ifr_') === 0) {
            $subTab = 'iframes';
        }
        ?>
        <style>
            .pa-mm-shell{display:grid;grid-template-columns:1fr;gap:14px}
            .pa-mm-safetybar{background:#fff;border:1px solid #d5dfd9;border-left:4px solid #056e4f;border-radius:10px;padding:12px 16px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px}
            .pa-mm-safety-acts{display:flex;flex-wrap:wrap;align-items:center;gap:6px}
            .pa-mm-segtabs{display:flex;flex-wrap:wrap;gap:6px;background:#e2ebe6;padding:5px;border-radius:10px;align-items:center}
            .pa-mm-segtab{border:0;background:transparent;color:#123d30;font-weight:700;font-size:12.5px;padding:8px 14px;border-radius:7px;cursor:pointer;display:inline-flex;align-items:center;gap:6px;transition:background-color 140ms cubic-bezier(.23,1,.32,1),color 140ms ease,box-shadow 140ms ease}
            .pa-mm-segtab.is-active{background:#fff;color:#043927;box-shadow:0 2px 6px rgba(2,44,34,.1)}
            .pa-mm-toolbar{background:#fff;border:1px solid #d5dfd9;border-radius:10px;padding:10px 14px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between}
            .pa-mm-add-card{background:#fff;border:1px solid #cbd5e1;border-top:3px solid #ff9900;border-radius:10px;padding:14px 16px}
            .pa-mm-add-grid{display:grid;grid-template-columns:1fr 1fr 1fr 1.2fr 1fr auto;gap:10px;align-items:end}
            @media(max-width:1180px){.pa-mm-add-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
            @media(max-width:640px){.pa-mm-add-grid{grid-template-columns:1fr}}
            .pa-mm-tree-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(420px,1fr));gap:14px;align-items:start}
            @media(max-width:520px){.pa-mm-tree-grid{grid-template-columns:1fr}}
            .pa-mm-parent-card{background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:12px 14px;transition:border-color .15s,box-shadow .15s,opacity .15s}
            .pa-mm-parent-card.is-dragging,.pa-mm-sub-wrap.is-dragging,.pa-mm-lvl3-item.is-dragging{opacity:.48;border-style:dashed}
            .pa-mm-drop-target{outline:2px dashed #ff9900;outline-offset:2px;background:#fffbeb !important}
            .pa-mm-phead{display:grid;grid-template-columns:auto 1fr auto;gap:8px;align-items:center;margin-bottom:6px}
            .pa-mm-grip{cursor:grab;border:1px solid #cbd5e1;background:#f8fafc;color:#475569;border-radius:6px;padding:4px 7px;font-size:12px;line-height:1;font-weight:900;user-select:none}
            .pa-mm-grip:hover{border-color:#056e4f;color:#056e4f;background:#ecfdf5}
            .pa-mm-grip:active{cursor:grabbing}
            .pa-mm-children-list{border-top:1px dashed #cbd5e1;margin-top:8px;padding-top:8px;display:flex;flex-direction:column;gap:7px;min-height:28px;border-radius:6px}
            .pa-mm-sub-wrap{display:flex;flex-direction:column;gap:5px}
            .pa-mm-sub-item{background:#f8fafc;padding:7px 9px;border-radius:7px;border:1px solid #e2e8f0}
            .pa-mm-lvl3-item{background:#fff;padding:6px 8px;border-radius:6px;border:1px solid #dbe3de}
            .pa-mm-row-head{display:grid;grid-template-columns:auto auto minmax(100px,1fr) auto auto;gap:6px;align-items:center}
            .pa-mm-ico-pick-btn{width:28px;height:28px;padding:0;border-radius:7px;border:1px solid #cbd5e1;background:#fff;color:#056e4f;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background-color 140ms ease,border-color 140ms ease,color 140ms ease,transform 140ms cubic-bezier(.23,1,.32,1)}
            .pa-mm-ico-pick-btn:active{transform:scale(.96)}
            .pa-mm-ico-pick-btn:hover{border-color:#056e4f;background:#ecfdf5;transform:translateY(-1px)}
            .pa-mm-ico-pick-btn.is-custom{background:#ecfdf5;border-color:#056e4f}
            .pa-mm-ico-dlg{width:min(680px,95vw);max-height:84vh;padding:0;border:1px solid #056e4f;border-radius:14px;overflow:hidden;box-shadow:0 24px 60px rgba(2,44,34,.35)}
            .pa-mm-ico-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(92px,1fr));gap:7px;max-height:46vh;overflow:auto;padding:4px 2px}
            .pa-mm-ico-choice{display:flex;flex-direction:column;align-items:center;gap:5px;padding:9px 6px;border-radius:9px;border:1px solid #e2e8f0;background:#fff;color:#0f172a;font-size:11px;font-weight:600;cursor:pointer;text-align:center;line-height:1.25}
            .pa-mm-ico-choice:hover,.pa-mm-ico-choice.is-picked{border-color:#056e4f;background:#ecfdf5;color:#043927}
            .pa-mm-row-acts{display:inline-flex;gap:3px;align-items:center}
            .pa-mm-title-inp{font-size:12.5px;width:100%}
            .pa-mm-url-inp{font-size:11.5px;width:100%}
            @media(max-width:640px){.pa-mm-row-head{grid-template-columns:auto auto 1fr auto}.pa-mm-url-inp,.pa-mm-badge{grid-column:2 / 5}}
            .pa-mm-badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;font-size:10.5px;font-weight:700;white-space:nowrap}
            .pa-mm-subfold{margin-top:4px;font-size:11.5px;color:#475569}
            .pa-mm-subfold summary{cursor:pointer;color:#056e4f;font-weight:700;list-style:none;display:inline-flex;align-items:center;gap:4px}
            .pa-mm-subfold summary::-webkit-details-marker{display:none}
            .pa-mm-subfold-body{margin-top:6px;padding:8px;background:#fff;border:1px solid #cbd5e1;border-radius:6px;display:grid;grid-template-columns:1fr 1.2fr 64px;gap:6px;align-items:center}
            .pa-mm-ctl-page,.pa-mm-ctl-cat,.pa-mm-ctl-url{grid-column:2 / 3}
            @media(max-width:640px){.pa-mm-subfold-body{grid-template-columns:1fr}.pa-mm-ctl-page,.pa-mm-ctl-cat,.pa-mm-ctl-url{grid-column:auto}}
            .pa-mm-lvl3-wrap{margin-left:16px;padding-left:10px;border-left:2px solid #ff9900;display:flex;flex-direction:column;gap:5px}
            .pa-mm-lvl3-lbl{font-size:10px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:#64748b}
            .pa-ifr-grid{display:grid;grid-template-columns:1fr 1fr 1.3fr 84px auto;gap:10px;align-items:end}
            @media(max-width:1100px){.pa-ifr-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
            @media(max-width:640px){.pa-ifr-grid{grid-template-columns:1fr}}
            .pa-ifr-tbl{width:100%;border-collapse:collapse;font-size:12.5px}
            .pa-ifr-tbl th{background:#f1f5f9;color:#043927;text-align:left;padding:9px 10px;border-bottom:2px solid #cbd5e1;font-size:12px}
            .pa-ifr-tbl td{padding:8px 10px;border-bottom:1px solid #e2e8f0;vertical-align:middle}
            .pa-ifr-parent-row td{background:#f8fbf9;font-weight:800;color:#043927}
        </style>
        <div class="pa-mm-shell">
            <div class="pa-mm-safetybar">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <strong style="font-size:13.5px;color:#043927;">Pengelola Menu, Sub-Menu &amp; Sematan</strong>
                    <?php echo function_exists('pa_sinova_info_tip') ? pa_sinova_info_tip('Seret tombol titik (⋮⋮) untuk mengurutkan menu induk maupun memindahkan sub-menu ke kategori induk lain. Sebelum mereset ke 6 Menu Default, susunan lama otomatis dicadangkan.', 'Cara Pakai Menu Manager') : ''; ?>
                    <span class="pa-mm-badge" style="background:#ecfdf5;color:#065f46;"><?php echo esc_html($menu instanceof WP_Term ? $menu->name : 'Belum terpasang'); ?></span>
                    <?php if ($hasBackup) : ?>
                        <span class="pa-mm-badge" style="background:#f1f5f9;color:#475569;">Cadangan: <?php echo esc_html((string) ($backup['saved_at'] ?? '-')); ?></span>
                    <?php endif; ?>
                </div>
                <div class="pa-mm-safety-acts">
                    <?php if (is_array($allMenus) && count($allMenus) > 1) : ?>
                        <form method="post" style="margin:0;display:inline-flex;gap:4px;align-items:center;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="mm_switch_primary">
                            <select name="mm_switch_menu_id" aria-label="Pilih Menu Utama WP" style="font-size:12px;">
                                <?php foreach ($allMenus as $mn) : ?>
                                    <option value="<?php echo esc_attr((string) $mn->term_id); ?>" <?php selected($menu instanceof WP_Term ? (int) $mn->term_id : 0, (int) $mn->term_id); ?>><?php echo esc_html((string) $mn->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="button button-secondary button-small">Pakai</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($menu instanceof WP_Term) : ?>
                        <form method="post" style="margin:0;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="mm_backup_now">
                            <button type="submit" class="button button-secondary button-small">Cadangkan</button>
                        </form>
                    <?php endif; ?>
                    <form method="post" style="margin:0;" onsubmit="return confirm('Kembalikan tampilan navigasi ke 6 Menu Default PA SINOVA? Susunan menu saat ini otomatis dicadangkan dan halaman Beranda serta post/laman eksisting tidak akan ditimpa.');">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="mm_reset_default">
                        <button type="submit" class="button button-secondary button-small">↺ 6 Menu Default</button>
                    </form>
                    <?php if ($hasBackup) : ?>
                        <form method="post" style="margin:0;" onsubmit="return confirm('Pulihkan susunan menu dari cadangan terakhir?');">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="mm_restore_backup">
                            <button type="submit" class="button button-primary button-small">Pulihkan Cadangan</button>
                        </form>
                    <?php endif; ?>
                    <a href="<?php echo esc_url(admin_url('nav-menus.php')); ?>" class="button button-secondary button-small">WP Native &#8599;</a>
                </div>
            </div>

            <?php
            if (!$menu) {
                echo '<div class="notice notice-warning inline"><p>Menu utama belum terpasang. Klik <strong>↺ 6 Menu Default</strong> di atas atau jalankan Seeder 1-Klik pada Pengaturan Lanjutan (IT).</p></div></div>';
                return;
            }
            $grouped  = pa_sinova_mm_grouped_items((int) $menu->term_id);
            $parents  = $grouped['parents'];
            $children = $grouped['children'];
            $pages    = get_pages(array('post_status' => 'publish', 'sort_column' => 'post_title', 'sort_order' => 'ASC'));
            $cats     = get_categories(array('hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC'));
            ?>
            <template id="pa-mm-tpl-pages"><?php pa_sinova_mm_render_page_options($pages, 0); ?></template>
            <template id="pa-mm-tpl-cats"><?php pa_sinova_mm_render_cat_options($cats, 0); ?></template>

            <div class="pa-mm-segtabs" role="tablist" aria-label="Mode Pengelolaan Menu">
                <button type="button" role="tab" class="pa-mm-segtab<?php echo $subTab === 'tree' ? ' is-active' : ''; ?>" data-mm-subtab="tree" aria-selected="<?php echo $subTab === 'tree' ? 'true' : 'false'; ?>">🔀 Susun Menu &amp; Sub-Menu (Drag &amp; Drop)</button>
                <button type="button" role="tab" class="pa-mm-segtab<?php echo $subTab === 'iframes' ? ' is-active' : ''; ?>" data-mm-subtab="iframes" aria-selected="<?php echo $subTab === 'iframes' ? 'true' : 'false'; ?>">🖥 Sematan Iframe &amp; Uji URL</button>
            </div>

            <div id="pa-mm-pane-tree"<?php echo $subTab === 'tree' ? '' : ' hidden'; ?>>
                <div class="pa-mm-toolbar" style="margin-bottom:12px;">
                    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                        <input type="search" id="pa-mm-search" placeholder="Cari menu atau sub-menu..." aria-label="Cari menu" style="min-width:210px;">
                        <button type="button" id="pa-mm-toggle-add" class="button" aria-expanded="false" aria-controls="pa-mm-add-drawer">+ Tambah Menu / Iframe</button>
                    </div>
                    <?php
                    $mmCfg        = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
                    $subIconsOn   = ((string) ($mmCfg['submenu_icons_enabled'] ?? '0')) === '1';
                    $syncTitlesOn = ((string) ($mmCfg['mm_sync_page_titles'] ?? '1')) !== '0';
                    $nextIconsVal = $subIconsOn ? '0' : '1';
                    ?>
                    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                        <input type="hidden" name="mm_sync_titles_present" value="1" form="pa-mm-save-form">
                        <label style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;color:#043927;padding:5px 9px;background:#f4faf7;border:1px solid #d5e6dc;border-radius:7px;cursor:pointer;">
                            <input type="checkbox" name="mm_sync_page_titles" value="1" form="pa-mm-save-form" <?php checked($syncTitlesOn); ?>>
                            <span>Selaraskan Judul Halaman &amp; Banner Modul</span>
                            <?php echo function_exists('pa_sinova_info_tip') ? pa_sinova_info_tip('Saat nama menu diubah lalu disimpan, judul Laman WP (breadcrumb) dan banner hijau modul dokumen otomatis ikut berubah. Slug URL (mis. /biaya-perkara/) tetap dikunci agar skor 35 kriteria & update tetap 100% aman.', 'Info Sinkronisasi Judul') : ''; ?>
                        </label>
                        <button type="button" id="pa-mm-ico-toggle-submit" class="button button-secondary" data-next="<?php echo esc_attr($nextIconsVal); ?>" title="Aktifkan atau nonaktifkan ikon SVG ringan di sub-menu navbar depan">
                            <?php echo $subIconsOn ? '✨ Ikon Sub-Menu: AKTIF (Klik Nonaktifkan)' : '✨ Ikon Sub-Menu: NONAKTIF (Klik Aktifkan)'; ?>
                        </button>
                        <button type="submit" form="pa-mm-save-form" class="button button-primary">Simpan Semua Perubahan Menu</button>
                    </div>
                </div>

                <div id="pa-mm-add-drawer" class="pa-mm-add-card" hidden style="margin-bottom:14px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                        <strong style="color:#043927;font-size:14px;">Tambah Menu Utama / Sub-Menu Baru <?php echo function_exists('pa_sinova_info_tip') ? pa_sinova_info_tip('Pilih Menu Induk atau Sub-Menu Lv.2, lalu hubungkan ke Laman WP, Link Langsung, atau langsung buat Laman Iframe Portal anti-blokir.', 'Info Tambah Menu') : ''; ?></strong>
                        <button type="button" id="pa-mm-close-add" class="button button-small">&times; Tutup</button>
                    </div>
                    <form method="post" class="pa-mm-add-grid">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="mm_add_item">
                        <div>
                            <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">Posisi Menu</label>
                            <select name="mm_new_parent" style="width:100%;">
                                <?php pa_sinova_mm_render_parent_options($parents, $children); ?>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">Laman WP</label>
                            <select name="mm_new_page_id" style="width:100%;">
                                <option value="0">-- Pakai URL / Buat Iframe --</option>
                                <?php foreach ($pages as $pg) : ?>
                                    <option value="<?php echo esc_attr((string) $pg->ID); ?>"><?php echo esc_html($pg->post_title); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">Label Menu</label>
                            <input type="text" name="mm_new_title" placeholder="Contoh: Statistik Capaian" style="width:100%;">
                        </div>
                        <div>
                            <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">URL Tujuan / Iframe</label>
                            <input type="text" name="mm_new_url" placeholder="https://capaian.pa-...go.id/..." style="width:100%;">
                        </div>
                        <div>
                            <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">Cara Buka</label>
                            <select name="mm_new_open_mode" style="width:100%;">
                                <option value="normal">Normal (Laman / Link)</option>
                                <option value="iframe">🖥 Iframe Portal</option>
                            </select>
                        </div>
                        <div>
                            <button type="submit" class="button button-primary">+ Tambah</button>
                        </div>
                    </form>
                </div>

                <form method="post" id="pa-mm-save-form">
                    <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                    <input type="hidden" name="pa_sinova_action" value="mm_save_all">
                    <input type="hidden" name="mm_payload_json" id="pa-mm-payload-json" value="">

                    <div id="pa-mm-tree" class="pa-mm-tree-grid">
                        <?php foreach ($parents as $pr) :
                            $pid      = (int) $pr->ID;
                            $kids     = $children[$pid] ?? array();
                            $isCustom = ((string) $pr->type === 'custom');
                            $pMeta    = pa_sinova_mm_item_mode_badge($pr);
                        ?>
                            <div class="pa-mm-row-wrap pa-mm-parent-card" data-mm-item="<?php echo $pid; ?>" data-mm-level="1">
                                <div class="pa-mm-phead">
                                    <button type="button" class="pa-mm-grip" title="Seret untuk mengurutkan menu induk" aria-label="Seret menu induk">&#8942;&#8942;</button>
                                    <input type="text" name="mm_title[<?php echo $pid; ?>]" value="<?php echo esc_attr((string) $pr->title); ?>" style="font-weight:800;color:#043927;width:100%;">
                                    <div class="pa-mm-row-acts">
                                        <button type="button" class="button button-small pa-mm-move-parent" data-dir="-1" title="Geser kiri / atas">&larr;</button>
                                        <button type="button" class="button button-small pa-mm-move-parent" data-dir="1" title="Geser kanan / bawah">&rarr;</button>
                                        <button type="button" class="button button-small pa-mm-del-btn" data-id="<?php echo $pid; ?>" data-title="<?php echo esc_attr((string) $pr->title); ?>" style="color:#b91c1c;" title="Hapus">&times;</button>
                                    </div>
                                    <input type="hidden" name="mm_order[<?php echo $pid; ?>]" value="<?php echo esc_attr((string) $pr->menu_order); ?>">
                                    <input type="hidden" name="mm_parent[<?php echo $pid; ?>]" value="0">
                                </div>
                                <?php if ($isCustom) : ?>
                                    <input type="text" name="mm_url[<?php echo $pid; ?>]" value="<?php echo esc_attr((string) $pr->url); ?>" placeholder="URL menu utama" style="width:100%;font-size:12px;margin-bottom:4px;color:#475569;">
                                <?php endif; ?>
                                <?php pa_sinova_mm_render_fold_controls($pid, $pMeta, $pages, (string) ($pr->url ?? ''), $cats, 0, array()); ?>

                                <div class="pa-mm-children-list" data-mm-parent-box="<?php echo $pid; ?>">
                                    <?php if (!empty($kids)) : ?>
                                        <?php foreach ($kids as $kd) :
                                            $kid       = (int) $kd->ID;
                                            $grandkids = $children[$kid] ?? array();
                                        ?>
                                            <div class="pa-mm-sub-wrap" data-mm-subwrap="<?php echo $kid; ?>">
                                                <?php pa_sinova_mm_render_subrow($kd, $pid, false, $pages, $cats, $parents); ?>
                                                <?php if (!empty($grandkids)) : ?>
                                                    <div class="pa-mm-lvl3-wrap" data-mm-lvl3-box="<?php echo $kid; ?>">
                                                        <span class="pa-mm-lvl3-lbl">Sub-Menu Lv.3 &ldquo;<?php echo esc_html((string) $kd->title); ?>&rdquo;</span>
                                                        <?php foreach ($grandkids as $gk) {
                                                            pa_sinova_mm_render_subrow($gk, $kid, true, $pages, $cats, array());
                                                        } ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else : ?>
                                        <div class="pa-mm-empty-drop" style="font-size:11.5px;color:#94a3b8;font-style:italic;padding:4px 0;">Seret sub-menu ke sini atau tambah lewat tombol di atas.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </form>

                <form method="post" id="pa-mm-del-form" style="display:none;">
                    <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                    <input type="hidden" name="pa_sinova_action" value="mm_delete_item">
                    <input type="hidden" name="mm_delete_id" id="pa-mm-del-id" value="0">
                </form>
            </div>

            <div id="pa-mm-pane-iframes"<?php echo $subTab === 'iframes' ? '' : ' hidden'; ?> style="display:<?php echo $subTab === 'iframes' ? 'grid' : 'none'; ?>;grid-template-columns:1fr;gap:14px;">
                <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #ff9900;border-radius:10px;padding:16px 18px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                        <strong style="color:#056e4f;font-size:15px;display:inline-flex;align-items:center;gap:6px;">
                            + Buat Menu / Sub-Menu Iframe Portal
                            <?php echo function_exists('pa_sinova_info_tip') ? pa_sinova_info_tip('Otomatis mengizinkan domain di Content Security Policy (CSP) halaman dan menampilkan Smart Iframe Fallback bila server tujuan membatasi frame.', 'Info Menu Iframe') : ''; ?>
                        </strong>
                        <span class="pa-mm-badge" style="background:#dcfce7;color:#14532d;">🛡 Auto CSP *.go.id</span>
                    </div>

                    <form method="post" class="pa-ifr-grid" style="margin-bottom:12px;">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="ifr_create_menu_page">
                        <input type="hidden" name="mm_new_open_mode" value="iframe">
                        <div>
                            <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">Menu Induk</label>
                            <select name="mm_new_parent" style="width:100%;">
                                <?php pa_sinova_mm_render_parent_options($parents, $children); ?>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">Label Menu</label>
                            <input type="text" name="mm_new_title" required placeholder="Contoh: Capaian Statistik 2026" style="width:100%;">
                        </div>
                        <div>
                            <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">URL Iframe (HTTPS)</label>
                            <input type="url" name="mm_new_url" required placeholder="https://capaian.pa-...go.id/statistik.php" style="width:100%;">
                        </div>
                        <div>
                            <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">Tinggi (px)</label>
                            <input type="number" name="mm_new_height" value="760" min="260" max="1400" style="width:100%;">
                        </div>
                        <div>
                            <button type="submit" class="button button-primary">+ Buat Menu Iframe</button>
                        </div>
                    </form>

                    <form method="post" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding-top:10px;border-top:1px dashed #cbd5e1;">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="ifr_test_url">
                        <strong style="font-size:12px;color:#043927;">🔍 Uji URL:</strong>
                        <input type="url" name="ifr_test_url_val" value="<?php echo esc_attr($testedUrl); ?>" required placeholder="https://capaian.pa-...go.id/..." style="flex:1;min-width:240px;">
                        <button type="submit" class="button button-secondary">Cek Status Iframe</button>
                    </form>
                </div>

                <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:16px 18px;">
                    <form method="post" id="pa-ifr-save-form">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="ifr_save_mappings">
                        <input type="hidden" name="ifr_payload_json" id="pa-ifr-payload-json" value="">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                            <strong style="color:#056e4f;font-size:15px;">Pemetaan Massal Target &amp; Sematan Menu <?php echo function_exists('pa_sinova_info_tip') ? pa_sinova_info_tip('Atur sekaligus apakah setiap menu/sub-menu menunjuk ke Laman WP lain, Arsip Kategori Pos, URL luar, Iframe Penuh, atau Custom HTML.', 'Info Pemetaan Massal') : ''; ?></strong>
                            <button type="submit" class="button button-primary">Simpan Semua Pengaturan Iframe &amp; Menu</button>
                        </div>

                        <div class="pa-table-responsive">
                            <table class="pa-ifr-tbl">
                                <thead>
                                    <tr>
                                        <th style="width:24%;">Menu / Sub-Menu</th>
                                        <th style="width:15%;">Status Aktif</th>
                                        <th style="width:20%;">Mode Tampilan</th>
                                        <th style="width:30%;">Laman WP / URL Iframe / Tujuan</th>
                                        <th style="width:11%;">Tinggi / Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($parents as $pr) :
                                        $pid  = (int) $pr->ID;
                                        $kids = $children[$pid] ?? array();
                                        pa_sinova_mm_render_iframe_row($pr, 1, $pages, $cats);
                                        foreach ($kids as $kd) :
                                            $kid       = (int) $kd->ID;
                                            $grandkids = $children[$kid] ?? array();
                                            pa_sinova_mm_render_iframe_row($kd, 2, $pages, $cats);
                                            foreach ($grandkids as $gk) {
                                                pa_sinova_mm_render_iframe_row($gk, 3, $pages, $cats);
                                            }
                                        endforeach;
                                    endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </form>

                    <form method="post" id="pa-ifr-conv-form" style="display:none;">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="ifr_convert_custom">
                        <input type="hidden" name="ifr_item_id" id="pa-ifr-conv-id" value="0">
                        <input type="hidden" name="ifr_item_height" value="760">
                    </form>
                </div>
            </div>

            <script>
            (function(){
                var segTabs = Array.prototype.slice.call(document.querySelectorAll('.pa-mm-segtab'));
                var pTree   = document.getElementById('pa-mm-pane-tree');
                var pIfr    = document.getElementById('pa-mm-pane-iframes');
                segTabs.forEach(function(tab){
                    tab.addEventListener('click', function(){
                        var key = tab.getAttribute('data-mm-subtab') || 'tree';
                        segTabs.forEach(function(t){
                            var on = (t === tab);
                            t.classList.toggle('is-active', on);
                            t.setAttribute('aria-selected', on ? 'true' : 'false');
                        });
                        if (pTree) pTree.hidden = (key !== 'tree');
                        if (pIfr) {
                            pIfr.hidden = (key !== 'iframes');
                            pIfr.style.display = (key === 'iframes') ? 'grid' : 'none';
                        }
                    });
                });

                var addBtn = document.getElementById('pa-mm-toggle-add');
                var clsBtn = document.getElementById('pa-mm-close-add');
                var addBox = document.getElementById('pa-mm-add-drawer');
                if (addBtn && addBox) {
                    addBtn.addEventListener('click', function(){
                        var open = addBox.hidden;
                        addBox.hidden = !open;
                        addBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                    });
                }
                if (clsBtn && addBox && addBtn) {
                    clsBtn.addEventListener('click', function(){
                        addBox.hidden = true;
                        addBtn.setAttribute('aria-expanded', 'false');
                    });
                }

                function hydrateMmSelect(sel){
                    if (!sel || sel.dataset.mmHydrated === '1') return;
                    var kind = sel.getAttribute('data-mm-lazy');
                    var tpl  = document.getElementById(kind === 'cats' ? 'pa-mm-tpl-cats' : 'pa-mm-tpl-pages');
                    if (!tpl || !tpl.content) return;
                    var curVal = sel.value || sel.getAttribute('data-selected') || '0';
                    sel.innerHTML = '';
                    sel.appendChild(tpl.content.cloneNode(true));
                    sel.value = curVal;
                    sel.dataset.mmHydrated = '1';
                }
                ['pointerdown', 'mousedown', 'focusin'].forEach(function(evName){
                    document.addEventListener(evName, function(e){
                        var hit = (e.target && e.target.closest) ? e.target.closest('select[data-mm-lazy]') : null;
                        if (hit) hydrateMmSelect(hit);
                    }, true);
                });

                function syncMmRow(sel){
                    var row = sel.getAttribute('data-row');
                    var wrap = document.querySelector('.pa-mm-subfold-body[data-mm-row="' + row + '"]');
                    if (!wrap) return;
                    var v = sel.value || 'default';
                    var pg = wrap.querySelector('.pa-mm-ctl-page');
                    var ct = wrap.querySelector('.pa-mm-ctl-cat');
                    var ur = wrap.querySelector('.pa-mm-ctl-url');
                    var hh = wrap.querySelector('.pa-mm-ctl-h');
                    var ht = wrap.querySelector('.pa-mm-ctl-html');
                    if (pg) {
                        pg.hidden = (v !== 'switch_page');
                        if (!pg.hidden) hydrateMmSelect(pg.querySelector('select[data-mm-lazy]'));
                    }
                    if (ct) {
                        ct.hidden = (v !== 'switch_category');
                        if (!ct.hidden) hydrateMmSelect(ct.querySelector('select[data-mm-lazy]'));
                    }
                    if (ur) ur.hidden = (v !== 'redirect_same' && v !== 'redirect' && v !== 'iframe_only' && v !== 'iframe_top');
                    if (hh) hh.hidden = (v !== 'iframe_only' && v !== 'iframe_top');
                    if (ht) ht.hidden = (v !== 'custom_html');
                }
                document.querySelectorAll('.pa-mm-mode-sel').forEach(function(sel){
                    syncMmRow(sel);
                    sel.addEventListener('change', function(){ syncMmRow(sel); });
                });
                document.querySelectorAll('.pa-mm-row-wrap[data-mm-item]').forEach(function(box){
                    var id = box.getAttribute('data-mm-item');
                    if (!id) return;
                    var uTop = box.querySelector('[name="mm_url[' + id + ']"]');
                    var uSub = box.querySelector('[name="mm_embed_url[' + id + ']"]');
                    if (uTop && uSub) {
                        uTop.addEventListener('input', function(){ uSub.value = uTop.value; });
                        uSub.addEventListener('input', function(){ uTop.value = uSub.value; });
                    }
                });

                function recomputeHierarchyOrders(){
                    var orderIdx = 1;
                    var tree = document.getElementById('pa-mm-tree');
                    if (!tree) return;
                    Array.prototype.slice.call(tree.querySelectorAll(':scope > .pa-mm-parent-card')).forEach(function(pCard){
                        var pid = parseInt(pCard.getAttribute('data-mm-item') || '0', 10);
                        var pOrd = pCard.querySelector(':scope > .pa-mm-phead input[name="mm_order[' + pid + ']"]');
                        var pPar = pCard.querySelector(':scope > .pa-mm-phead input[name="mm_parent[' + pid + ']"]');
                        if (pOrd) pOrd.value = String(orderIdx++);
                        if (pPar) pPar.value = '0';

                        var childBox = pCard.querySelector(':scope > .pa-mm-children-list');
                        if (!childBox) return;
                        var subWraps = Array.prototype.slice.call(childBox.querySelectorAll(':scope > .pa-mm-sub-wrap'));
                        var emptyHint = childBox.querySelector('.pa-mm-empty-drop');
                        if (emptyHint) emptyHint.hidden = subWraps.length > 0;
                        subWraps.forEach(function(sw){
                            var subItem = sw.querySelector(':scope > .pa-mm-sub-item');
                            if (!subItem) return;
                            var kid = parseInt(subItem.getAttribute('data-mm-item') || '0', 10);
                            var kOrd = subItem.querySelector('input[name="mm_order[' + kid + ']"]');
                            var kPar = subItem.querySelector('input[name="mm_parent[' + kid + ']"]');
                            var kRep = subItem.querySelector('.pa-mm-reparent-sel[data-row="' + kid + '"]');
                            if (kOrd) kOrd.value = String(orderIdx++);
                            if (kPar) kPar.value = String(pid);
                            if (kRep) kRep.value = String(pid);

                            var l3Box = sw.querySelector(':scope > .pa-mm-lvl3-wrap');
                            if (l3Box) {
                                Array.prototype.slice.call(l3Box.querySelectorAll(':scope > .pa-mm-lvl3-item')).forEach(function(l3Item){
                                    var gkId = parseInt(l3Item.getAttribute('data-mm-item') || '0', 10);
                                    var gOrd = l3Item.querySelector('input[name="mm_order[' + gkId + ']"]');
                                    var gPar = l3Item.querySelector('input[name="mm_parent[' + gkId + ']"]');
                                    if (gOrd) gOrd.value = String(orderIdx++);
                                    if (gPar) gPar.value = String(kid);
                                });
                            }
                        });
                    });
                }

                // Reparent via dropdown (mobile/keyboard friendly)
                document.querySelectorAll('.pa-mm-reparent-sel').forEach(function(sel){
                    sel.addEventListener('change', function(){
                        var kid = sel.getAttribute('data-row');
                        var newPid = sel.value;
                        var sw = sel.closest('.pa-mm-sub-wrap');
                        var targetBox = document.querySelector('.pa-mm-children-list[data-mm-parent-box="' + newPid + '"]');
                        if (sw && targetBox && targetBox !== sw.parentElement) {
                            targetBox.appendChild(sw);
                            recomputeHierarchyOrders();
                        }
                    });
                });

                // Accessible arrow buttons for reordering
                var treeEl = document.getElementById('pa-mm-tree');
                if (treeEl) {
                    treeEl.addEventListener('click', function(e){
                        var pBtn = e.target.closest ? e.target.closest('.pa-mm-move-parent') : null;
                        if (pBtn) {
                            var card = pBtn.closest('.pa-mm-parent-card');
                            var dir = parseInt(pBtn.getAttribute('data-dir') || '1', 10);
                            if (card && card.parentNode) {
                                if (dir < 0 && card.previousElementSibling) card.parentNode.insertBefore(card, card.previousElementSibling);
                                else if (dir > 0 && card.nextElementSibling) card.parentNode.insertBefore(card.nextElementSibling, card);
                                recomputeHierarchyOrders();
                            }
                            return;
                        }
                        var mBtn = e.target.closest ? e.target.closest('.pa-mm-move-btn') : null;
                        if (mBtn) {
                            var dirM = parseInt(mBtn.getAttribute('data-dir') || '1', 10);
                            var rowEl = mBtn.closest('.pa-mm-lvl3-item') || mBtn.closest('.pa-mm-sub-wrap');
                            if (rowEl && rowEl.parentNode) {
                                if (dirM < 0 && rowEl.previousElementSibling && rowEl.previousElementSibling.hasAttribute('data-mm-subwrap') || (dirM < 0 && rowEl.classList.contains('pa-mm-lvl3-item') && rowEl.previousElementSibling && rowEl.previousElementSibling.classList.contains('pa-mm-lvl3-item'))) {
                                    rowEl.parentNode.insertBefore(rowEl, rowEl.previousElementSibling);
                                } else if (dirM > 0 && rowEl.nextElementSibling && (rowEl.nextElementSibling.hasAttribute('data-mm-subwrap') || (rowEl.classList.contains('pa-mm-lvl3-item') && rowEl.nextElementSibling.classList.contains('pa-mm-lvl3-item')))) {
                                    rowEl.parentNode.insertBefore(rowEl.nextElementSibling, rowEl);
                                }
                                recomputeHierarchyOrders();
                            }
                        }
                    });
                }

                // HTML5 Drag & Drop on grip handles (inputs stay cleanly editable)
                var dragEl = null;
                var dragKind = '';
                document.querySelectorAll('#pa-mm-tree .pa-mm-grip').forEach(function(grip){
                    grip.addEventListener('pointerdown', function(){
                        var target = grip.closest('.pa-mm-lvl3-item') || grip.closest('.pa-mm-sub-wrap') || grip.closest('.pa-mm-parent-card');
                        if (target) target.setAttribute('draggable', 'true');
                    });
                    grip.addEventListener('pointerup', function(){
                        var target = grip.closest('[draggable="true"]');
                        if (target) target.removeAttribute('draggable');
                    });
                });
                if (treeEl) {
                    treeEl.addEventListener('dragstart', function(e){
                        var el = e.target.closest('[draggable="true"]');
                        if (!el) return;
                        dragEl = el;
                        if (el.classList.contains('pa-mm-parent-card')) dragKind = 'parent';
                        else if (el.classList.contains('pa-mm-lvl3-item')) dragKind = 'lvl3';
                        else if (el.classList.contains('pa-mm-sub-wrap')) dragKind = 'sub';
                        el.classList.add('is-dragging');
                        if (e.dataTransfer) { e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', 'mm'); }
                    });
                    treeEl.addEventListener('dragend', function(){
                        if (dragEl) {
                            dragEl.classList.remove('is-dragging');
                            dragEl.removeAttribute('draggable');
                        }
                        treeEl.querySelectorAll('.pa-mm-drop-target').forEach(function(x){ x.classList.remove('pa-mm-drop-target'); });
                        dragEl = null;
                        dragKind = '';
                        recomputeHierarchyOrders();
                    });
                    treeEl.addEventListener('dragover', function(e){
                        if (!dragEl) return;
                        if (dragKind === 'parent') {
                            var pTgt = e.target.closest('.pa-mm-parent-card');
                            if (pTgt && pTgt !== dragEl) {
                                e.preventDefault();
                                var rectP = pTgt.getBoundingClientRect();
                                var afterP = (e.clientY > rectP.top + rectP.height / 2) || (e.clientX > rectP.left + rectP.width / 2);
                                treeEl.insertBefore(dragEl, afterP ? pTgt.nextElementSibling : pTgt);
                            }
                        } else if (dragKind === 'sub') {
                            var sTgt = e.target.closest('.pa-mm-sub-wrap');
                            var cBox = e.target.closest('.pa-mm-children-list');
                            if (sTgt && sTgt !== dragEl) {
                                e.preventDefault();
                                var rectS = sTgt.getBoundingClientRect();
                                var afterS = e.clientY > rectS.top + rectS.height / 2;
                                sTgt.parentNode.insertBefore(dragEl, afterS ? sTgt.nextElementSibling : sTgt);
                            } else if (cBox) {
                                e.preventDefault();
                                cBox.classList.add('pa-mm-drop-target');
                                cBox.appendChild(dragEl);
                            }
                        } else if (dragKind === 'lvl3') {
                            var l3Tgt = e.target.closest('.pa-mm-lvl3-item');
                            if (l3Tgt && l3Tgt !== dragEl && l3Tgt.parentNode === dragEl.parentNode) {
                                e.preventDefault();
                                var rect3 = l3Tgt.getBoundingClientRect();
                                var after3 = e.clientY > rect3.top + rect3.height / 2;
                                l3Tgt.parentNode.insertBefore(dragEl, after3 ? l3Tgt.nextElementSibling : l3Tgt);
                            }
                        }
                    });
                }

                // Instant Search filter
                var srch = document.getElementById('pa-mm-search');
                if (srch && treeEl) {
                    srch.addEventListener('input', function(){
                        var q = (srch.value || '').trim().toLowerCase();
                        treeEl.querySelectorAll('.pa-mm-parent-card').forEach(function(card){
                            if (!q) {
                                card.style.display = '';
                                card.querySelectorAll('.pa-mm-sub-wrap').forEach(function(sw){ sw.style.display = ''; });
                                return;
                            }
                            var pTitle = (card.querySelector('.pa-mm-phead input[type="text"]') || {}).value || '';
                            var matchParent = pTitle.toLowerCase().indexOf(q) !== -1;
                            var anyKid = false;
                            card.querySelectorAll('.pa-mm-sub-wrap').forEach(function(sw){
                                var txt = Array.prototype.slice.call(sw.querySelectorAll('input[type="text"]')).map(function(i){ return i.value; }).join(' ').toLowerCase();
                                var ok = matchParent || txt.indexOf(q) !== -1;
                                sw.style.display = ok ? '' : 'none';
                                if (ok) anyKid = true;
                            });
                            card.style.display = (matchParent || anyKid) ? '' : 'none';
                        });
                    });
                }

                var saveForm = document.getElementById('pa-mm-save-form');
                if (saveForm) {
                    saveForm.addEventListener('submit', function(){
                        recomputeHierarchyOrders();
                        var items = [];
                        saveForm.querySelectorAll('.pa-mm-row-wrap[data-mm-item]').forEach(function(box){
                            var id = parseInt(box.getAttribute('data-mm-item') || '0', 10);
                            if (!id) return;
                            var g = function(n){ return box.querySelector('[name="' + n + '[' + id + ']"]'); };
                            var tEl = g('mm_title'), uEl = g('mm_url'), oEl = g('mm_order'), pEl = g('mm_parent');
                            var iEl = g('mm_icon'), iuEl = g('mm_icon_url');
                            var mEl = g('mm_embed_mode'), euEl = g('mm_embed_url'), ehEl = g('mm_embed_height');
                            var tpEl = g('mm_target_page'), tcEl = g('mm_target_cat'), htEl = g('mm_embed_html');
                            var row = {
                                id: id,
                                title: tEl ? tEl.value : '',
                                url: uEl ? uEl.value : '',
                                order: oEl ? parseInt(oEl.value || '0', 10) : 0,
                                parent: pEl ? parseInt(pEl.value || '0', 10) : 0,
                                icon: iEl ? iEl.value : '',
                                icon_url: iuEl ? iuEl.value : '',
                                has_mode: !!mEl,
                                mode: mEl ? mEl.value : 'default',
                                embed_url: euEl ? euEl.value : '',
                                embed_h: ehEl ? parseInt(ehEl.value || '740', 10) : 740,
                                target_page: tpEl ? parseInt(tpEl.value || '0', 10) : 0,
                                target_cat: tcEl ? parseInt(tcEl.value || '0', 10) : 0
                            };
                            if (htEl && row.mode === 'custom_html') {
                                row.html = htEl.value;
                            }
                            items.push(row);
                        });
                        var payloadEl = document.getElementById('pa-mm-payload-json');
                        if (payloadEl && items.length) {
                            payloadEl.value = JSON.stringify(items);
                            saveForm.querySelectorAll('input[name^="mm_title["],input[name^="mm_url["],input[name^="mm_order["],input[name^="mm_parent["],input[name^="mm_icon["],input[name^="mm_icon_url["],select[name^="mm_embed_mode["],input[name^="mm_embed_url["],input[name^="mm_embed_height["],select[name^="mm_target_page["],select[name^="mm_target_cat["],textarea[name^="mm_embed_html["]').forEach(function(el){
                                el.removeAttribute('name');
                            });
                        }
                    });
                }
                document.querySelectorAll('.pa-mm-del-btn').forEach(function(btn){
                    btn.addEventListener('click', function(){
                        var t = btn.getAttribute('data-title') || 'item ini';
                        if (!confirm('Hapus menu "' + t + '" (termasuk sub-item di bawahnya bila ada)?')) return;
                        document.getElementById('pa-mm-del-id').value = btn.getAttribute('data-id') || '0';
                        document.getElementById('pa-mm-del-form').submit();
                    });
                });

                function syncIfrRow(sel){
                    var id = sel.getAttribute('data-row');
                    if (!id) return;
                    var v = sel.value || 'default';
                    var d = document.getElementById('pa-ifr-def-' + id);
                    var u = document.getElementById('pa-ifr-url-' + id);
                    var h = document.getElementById('pa-ifr-html-' + id);
                    var p = document.getElementById('pa-ifr-page-' + id);
                    var c = document.getElementById('pa-ifr-cat-' + id);
                    if (d) d.hidden = (v !== 'default');
                    if (p) {
                        p.hidden = (v !== 'switch_page');
                        if (!p.hidden) hydrateMmSelect(p);
                    }
                    if (c) {
                        c.hidden = (v !== 'switch_category');
                        if (!c.hidden) hydrateMmSelect(c);
                    }
                    if (h) h.hidden = (v !== 'custom_html');
                    if (u) u.hidden = (v === 'default' || v === 'custom_html' || v === 'switch_page' || v === 'switch_category');
                }
                document.querySelectorAll('.pa-ifr-conv-btn').forEach(function(btn){
                    btn.addEventListener('click', function(){
                        if (!confirm('Konversi tautan menu ini menjadi Halaman Iframe Portal (dengan sidebar navigasi & perlindungan anti-block)?')) return;
                        document.getElementById('pa-ifr-conv-id').value = btn.getAttribute('data-id') || '0';
                        document.getElementById('pa-ifr-conv-form').submit();
                    });
                });
                document.querySelectorAll('.pa-ifr-mode-sel').forEach(function(sel){
                    syncIfrRow(sel);
                    sel.addEventListener('change', function(){ syncIfrRow(sel); });
                });
                var ifrForm = document.getElementById('pa-ifr-save-form');
                if (ifrForm) {
                    ifrForm.addEventListener('submit', function(){
                        var items = [];
                        ifrForm.querySelectorAll('tr[data-ifr-item]').forEach(function(tr){
                            var id = parseInt(tr.getAttribute('data-ifr-item') || '0', 10);
                            if (!id) return;
                            var g = function(n){ return tr.querySelector('[name="' + n + '[' + id + ']"]'); };
                            var mEl = g('ifr_mode'), uEl = g('ifr_url'), hEl = g('ifr_html'), hgEl = g('ifr_height'), pEl = g('ifr_target_page'), cEl = g('ifr_target_cat');
                            items.push({
                                id: id,
                                mode: mEl ? mEl.value : 'default',
                                url: uEl ? uEl.value : '',
                                html: hEl ? hEl.value : '',
                                height: hgEl ? parseInt(hgEl.value || '740', 10) : 740,
                                target_page: pEl ? parseInt(pEl.value || '0', 10) : 0,
                                target_cat: cEl ? parseInt(cEl.value || '0', 10) : 0
                            });
                        });
                        var payloadEl = document.getElementById('pa-ifr-payload-json');
                        if (payloadEl && items.length) {
                            payloadEl.value = JSON.stringify(items);
                            ifrForm.querySelectorAll('select[name^="ifr_mode["],select[name^="ifr_target_page["],select[name^="ifr_target_cat["],input[name^="ifr_url["],textarea[name^="ifr_html["],input[name^="ifr_height["]').forEach(function(el){
                                el.removeAttribute('name');
                            });
                        }
                    });
                }

                // Ikon Sub-Menu toggle & 48-icon + custom icon picker
                var icoTogBtn = document.getElementById('pa-mm-ico-toggle-submit');
                var icoTogForm = document.getElementById('pa-mm-ico-toggle-form');
                if (icoTogBtn && icoTogForm) {
                    icoTogBtn.addEventListener('click', function(){
                        var nxt = icoTogBtn.getAttribute('data-next') || '0';
                        var hi = document.getElementById('pa-mm-ico-toggle-val');
                        if (hi) hi.value = nxt;
                        icoTogForm.submit();
                    });
                }

                var icoDlg = document.getElementById('pa-mm-icon-dlg');
                var icoSearch = document.getElementById('pa-mm-ico-search');
                var icoCustomUrl = document.getElementById('pa-mm-ico-custom-url');
                var icoActiveRow = 0;

                function applyIconChoice(rowId, iconSlug, customUrl, previewHtml){
                    var iEl = document.querySelector('input[name="mm_icon[' + rowId + ']"]');
                    var iuEl = document.querySelector('input[name="mm_icon_url[' + rowId + ']"]');
                    var btn = document.querySelector('.pa-mm-ico-pick-btn[data-row="' + rowId + '"]');
                    if (iEl) iEl.value = iconSlug;
                    if (iuEl) iuEl.value = customUrl || '';
                    if (btn) {
                        btn.innerHTML = previewHtml;
                        btn.classList.toggle('is-custom', iconSlug !== '' && iconSlug !== 'none');
                    }
                    if (icoDlg && icoDlg.open) icoDlg.close();
                }

                if (icoDlg) {
                    document.querySelectorAll('.pa-mm-ico-pick-btn').forEach(function(btn){
                        btn.addEventListener('click', function(){
                            icoActiveRow = parseInt(btn.getAttribute('data-row') || '0', 10);
                            var iEl = document.querySelector('input[name="mm_icon[' + icoActiveRow + ']"]');
                            var iuEl = document.querySelector('input[name="mm_icon_url[' + icoActiveRow + ']"]');
                            var curSlug = iEl ? iEl.value : '';
                            if (icoCustomUrl) icoCustomUrl.value = iuEl ? iuEl.value : '';
                            if (icoSearch) { icoSearch.value = ''; }
                            icoDlg.querySelectorAll('.pa-mm-ico-choice').forEach(function(c){
                                c.style.display = '';
                                c.classList.toggle('is-picked', c.getAttribute('data-slug') === curSlug);
                            });
                            if (typeof icoDlg.showModal === 'function') icoDlg.showModal();
                        });
                    });
                    if (icoSearch) {
                        icoSearch.addEventListener('input', function(){
                            var q = (icoSearch.value || '').toLowerCase();
                            icoDlg.querySelectorAll('.pa-mm-ico-choice').forEach(function(c){
                                var hay = (c.getAttribute('data-hay') || '').toLowerCase();
                                c.style.display = (q === '' || hay.indexOf(q) !== -1) ? '' : 'none';
                            });
                        });
                    }
                    icoDlg.querySelectorAll('.pa-mm-ico-choice[data-slug]').forEach(function(ch){
                        ch.addEventListener('click', function(){
                            if (!icoActiveRow) return;
                            var slug = ch.getAttribute('data-slug') || '';
                            var svgEl = ch.querySelector('svg');
                            var prev = svgEl ? svgEl.outerHTML : '<span style="font-size:12px;">✨</span>';
                            applyIconChoice(icoActiveRow, slug, '', prev);
                        });
                    });
                    var btnAuto = document.getElementById('pa-mm-ico-auto');
                    var btnNone = document.getElementById('pa-mm-ico-none');
                    var btnUp = document.getElementById('pa-mm-ico-upload');
                    var btnUseUrl = document.getElementById('pa-mm-ico-use-url');
                    var btnClose = document.getElementById('pa-mm-ico-close');
                    if (btnAuto) {
                        btnAuto.addEventListener('click', function(){
                            if (!icoActiveRow) return;
                            var rowBtn = document.querySelector('.pa-mm-ico-pick-btn[data-row="' + icoActiveRow + '"]');
                            var gSlug = rowBtn ? (rowBtn.getAttribute('data-guess') || 'file-text') : 'file-text';
                            var match = icoDlg.querySelector('.pa-mm-ico-choice[data-slug="' + gSlug + '"] svg');
                            applyIconChoice(icoActiveRow, '', '', match ? match.outerHTML : '<span style="font-size:12px;">✨</span>');
                        });
                    }
                    if (btnNone) {
                        btnNone.addEventListener('click', function(){
                            if (!icoActiveRow) return;
                            applyIconChoice(icoActiveRow, 'none', '', '<span style="font-size:11px;color:#94a3b8;font-weight:700;">—</span>');
                        });
                    }
                    if (btnUseUrl && icoCustomUrl) {
                        btnUseUrl.addEventListener('click', function(){
                            if (!icoActiveRow) return;
                            var u = (icoCustomUrl.value || '').trim();
                            if (!u) return;
                            var im = document.createElement('img');
                            im.src = u;
                            im.alt = '';
                            im.style.cssText = 'width:16px;height:16px;object-fit:contain;display:block;';
                            applyIconChoice(icoActiveRow, 'custom', u, im.outerHTML);
                        });
                    }
                    if (btnUp) {
                        btnUp.addEventListener('click', function(){
                            if (!icoActiveRow || !window.wp || !window.wp.media) {
                                alert('Silakan tempel URL gambar/SVG ikon di kolom sebelah kanan atau aktifkan WP Media.');
                                return;
                            }
                            var frame = window.wp.media({ title: 'Pilih / Unggah Ikon Sub-Menu (SVG / PNG / WebP)', button: { text: 'Gunakan Ikon Ini' }, multiple: false });
                            frame.on('select', function(){
                                var att = frame.state().get('selection').first().toJSON();
                                if (att && att.url) {
                                    if (icoCustomUrl) icoCustomUrl.value = att.url;
                                    var im = document.createElement('img');
                                    im.src = att.url;
                                    im.alt = '';
                                    im.style.cssText = 'width:16px;height:16px;object-fit:contain;display:block;';
                                    applyIconChoice(icoActiveRow, 'custom', att.url, im.outerHTML);
                                }
                            });
                            frame.open();
                        });
                    }
                    if (btnClose) btnClose.addEventListener('click', function(){ icoDlg.close(); });
                    icoDlg.addEventListener('click', function(e){ if (e.target === icoDlg) icoDlg.close(); });
                }
            })();
            </script>
            <form method="post" id="pa-mm-ico-toggle-form" style="display:none;">
                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                <input type="hidden" name="pa_sinova_action" value="mm_toggle_submenu_icons">
                <input type="hidden" name="mm_submenu_icons_enabled" id="pa-mm-ico-toggle-val" value="<?php echo esc_attr($nextIconsVal); ?>">
            </form>
            <dialog id="pa-mm-icon-dlg" class="pa-mm-ico-dlg">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 16px;background:#033022;color:#fff;">
                    <strong style="font-size:14px;">Pilih Ikon Sub-Menu (48 Ikon SVG Ringan + Kustom)</strong>
                    <button type="button" id="pa-mm-ico-close" style="background:rgba(255,255,255,.16);color:#fff;border:0;border-radius:6px;padding:4px 10px;font-weight:800;cursor:pointer;">✕</button>
                </div>
                <div style="padding:14px 16px;background:#f8fafc;">
                    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px;align-items:center;">
                        <input type="search" id="pa-mm-ico-search" placeholder="Cari ikon (misal: sidang, biaya, dokumen, disabilitas...)" style="flex:1;min-width:200px;">
                        <button type="button" id="pa-mm-ico-auto" class="button button-secondary button-small">✨ Otomatis</button>
                        <button type="button" id="pa-mm-ico-none" class="button button-secondary button-small">🚫 Tanpa Ikon</button>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px;padding:8px 10px;background:#fff;border:1px solid #cbd5e1;border-radius:8px;align-items:center;">
                        <button type="button" id="pa-mm-ico-upload" class="button button-secondary button-small">📁 Upload / Media WP</button>
                        <input type="url" id="pa-mm-ico-custom-url" placeholder="Atau tempel URL ikon SVG/PNG (https://...)" style="flex:1;min-width:190px;font-size:12px;">
                        <button type="button" id="pa-mm-ico-use-url" class="button button-primary button-small">Pakai URL</button>
                    </div>
                    <div class="pa-mm-ico-grid">
                        <?php
                        $dlgCatalog = function_exists('pa_sinova_menu_icon_pack_catalog') ? pa_sinova_menu_icon_pack_catalog() : array();
                        foreach ($dlgCatalog as $icSlug => $icData) :
                            $hay = $icSlug . ' ' . ($icData['label'] ?? '') . ' ' . ($icData['cat'] ?? '');
                        ?>
                            <button type="button" class="pa-mm-ico-choice" data-slug="<?php echo esc_attr($icSlug); ?>" data-hay="<?php echo esc_attr($hay); ?>">
                                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#056e4f" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $icData['body']; ?></svg>
                                <span><?php echo esc_html((string) ($icData['label'] ?? $icSlug)); ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <p style="font-size:11px;color:#64748b;margin:8px 0 0;">Tip: Jangan lupa klik <strong>Simpan Semua Perubahan Menu</strong> setelah mengganti ikon item.</p>
                </div>
            </dialog>
        </div>
        <?php
    }
}

if (!function_exists('pa_sinova_mm_render_iframes_tab')) {
    function pa_sinova_mm_render_iframes_tab(): void {
        pa_sinova_mm_render_tab('iframes');
    }
}
