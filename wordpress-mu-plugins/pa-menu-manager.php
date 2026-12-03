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
        foreach (array('primary', 'primary_menu', 'main-menu', 'header-menu') as $lk) {
            if (!empty($locs[$lk])) {
                $t = wp_get_nav_menu_object((int) $locs[$lk]);
                if ($t instanceof WP_Term) {
                    return $t;
                }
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
            $canRaw = current_user_can('unfiltered_html') || current_user_can('manage_options');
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
     * Mengikat ID menu WordPress ke seluruh lokasi navigasi tema (primary, secondary_menu, mobile_menu).
     */
    function pa_sinova_mm_assign_locations(int $menuId): void {
        if ($menuId <= 0) {
            return;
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
            );
        }
        return array(
            'saved_at'  => function_exists('wp_date') ? (wp_date('d/m/Y H:i') . ' WIB') : gmdate('Y-m-d H:i') . ' UTC',
            'menu_id'   => $menuId,
            'menu_name' => $term instanceof WP_Term ? (string) $term->name : 'Menu Utama',
            'count'     => count($snapItems),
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
                } else {
                    $args['menu-item-type'] = 'custom';
                    $args['menu-item-url']  = ($url === '#' || $url === '') ? '#' : esc_url_raw($url, array('http', 'https'));
                }

                $newId = wp_update_nav_menu_item($menuId, 0, $args);
                if (!is_wp_error($newId) && (int) $newId > 0) {
                    $newIdByIdx[$idx] = (int) $newId;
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
        pa_sinova_mm_purge_caches();
        $okCount = count(array_filter($newIdByIdx));
        return array('ok' => $okCount > 0, 'restored' => $okCount);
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
            $res = pa_sinova_run_starter_seeder(false, true);
            pa_sinova_mm_purge_caches();
            return sprintf(
                'Struktur 6 Menu Default berhasil dipulihkan (%d item).%s',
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

            $updated = 0;
            $errMsgs = array();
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
                $updated++;
            }
            pa_sinova_mm_purge_caches();
            if (!empty($errMsgs)) {
                return sprintf('Berhasil menyimpan %d item menu, namun ada catatan URL/target: %s', $updated, implode(' | ', array_slice($errMsgs, 0, 3)));
            }
            return sprintf('Berhasil menyimpan %d item menu, sub-menu & target laman/tautan (cache dibersihkan).', $updated);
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
                $finalUrl = $url !== '' ? $url : '#';
                wp_update_nav_menu_item($menuId, 0, array(
                    'menu-item-title'     => $title,
                    'menu-item-url'       => $finalUrl === '#' ? '#' : esc_url_raw($finalUrl, array('http', 'https')),
                    'menu-item-type'      => 'custom',
                    'menu-item-parent-id' => $parentId,
                    'menu-item-status'    => 'publish',
                ));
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

if (!function_exists('pa_sinova_mm_render_fold_controls')) {
    /**
     * Merender kontrol lipat "Atur Target Laman / Kategori / URL / Mode Iframe" secara konsisten.
     */
    function pa_sinova_mm_render_fold_controls(int $kid, array $kMeta, array $allPages, string $rawUrl = '', array $allCats = array()): void {
        $mode     = (string) ($kMeta['mode'] ?? 'default');
        $objId    = (int) ($kMeta['object_id'] ?? 0);
        $isCustom = !empty($kMeta['is_custom']);
        $isCat    = !empty($kMeta['is_cat']);
        $showUrl  = in_array($mode, array('redirect_same', 'redirect', 'iframe_only', 'iframe_top'), true);
        $showH    = in_array($mode, array('iframe_only', 'iframe_top'), true);
        $showHtml = ($mode === 'custom_html');
        $summary  = $isCustom && $rawUrl !== '' && $rawUrl !== '#'
            ? wp_parse_url($rawUrl, PHP_URL_PATH) ?: $rawUrl
            : ($kMeta['url'] !== '' ? (wp_parse_url($kMeta['url'], PHP_URL_HOST) ?: $kMeta['url']) : '');
        ?>
        <details class="pa-mm-subfold"<?php echo ($mode !== 'default' && !$isCustom) ? ' open' : ''; ?>>
            <summary>⚙ Atur Target Laman / Kategori / URL<?php echo $summary !== '' ? ' · ' . esc_html((string) $summary) : ''; ?></summary>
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
                    <select name="mm_target_page[<?php echo $kid; ?>]" style="width:100%;font-size:11.5px;">
                        <?php pa_sinova_mm_render_page_options($allPages, $isCat ? 0 : $objId); ?>
                    </select>
                </div>
                <div class="pa-mm-ctl-cat" data-row="<?php echo $kid; ?>" hidden>
                    <select name="mm_target_cat[<?php echo $kid; ?>]" style="width:100%;font-size:11.5px;">
                        <?php pa_sinova_mm_render_cat_options($allCats, $isCat ? $objId : 0); ?>
                    </select>
                </div>
                <div class="pa-mm-ctl-url" data-row="<?php echo $kid; ?>"<?php echo $showUrl ? '' : ' hidden'; ?>>
                    <input type="text" name="mm_embed_url[<?php echo $kid; ?>]" value="<?php echo esc_attr($kMeta['url']); ?>" placeholder="https://... atau /slug-halaman/" style="width:100%;font-size:11.5px;">
                </div>
                <div class="pa-mm-ctl-h" data-row="<?php echo $kid; ?>"<?php echo $showH ? '' : ' hidden'; ?>>
                    <input type="number" name="mm_embed_height[<?php echo $kid; ?>]" value="<?php echo esc_attr((string) $kMeta['height']); ?>" min="260" max="1400" title="Tinggi iframe (px)" style="width:100%;font-size:11.5px;">
                </div>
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
     * Merender satu baris edit sub-menu Level 2 maupun Level 3 tanpa duplikasi markup.
     */
    function pa_sinova_mm_render_subrow(object $kd, int $parentId, bool $isLevel3 = false, array $allPages = array(), array $allCats = array()): void {
        $kid     = (int) $kd->ID;
        $kCustom = ((string) ($kd->type ?? '') === 'custom');
        $kMeta   = pa_sinova_mm_item_mode_badge($kd);
        ?>
        <div class="pa-mm-row-wrap" data-mm-item="<?php echo $kid; ?>" style="background:<?php echo $isLevel3 ? '#fff' : '#f8fafc'; ?>;padding:7px 9px;border-radius:6px;border:1px solid <?php echo $isLevel3 ? '#dbe3de' : '#e2e8f0'; ?>;">
            <div style="display:grid;grid-template-columns:1fr <?php echo $kCustom ? '1fr ' : 'auto '; ?>56px auto;gap:6px;align-items:center;">
                <input type="text" name="mm_title[<?php echo $kid; ?>]" value="<?php echo esc_attr((string) $kd->title); ?>" style="font-size:12.5px;width:100%;">
                <?php if ($kCustom) : ?>
                    <input type="text" name="mm_url[<?php echo $kid; ?>]" value="<?php echo esc_attr((string) $kd->url); ?>" style="font-size:11.5px;width:100%;">
                <?php else : ?>
                    <span class="pa-mm-badge" style="background:<?php echo esc_attr($kMeta['bg']); ?>;color:<?php echo esc_attr($kMeta['color']); ?>;"><?php echo esc_html($kMeta['label']); ?></span>
                <?php endif; ?>
                <input type="number" name="mm_order[<?php echo $kid; ?>]" value="<?php echo esc_attr((string) $kd->menu_order); ?>" title="Urutan" style="width:100%;font-size:12px;">
                <input type="hidden" name="mm_parent[<?php echo $kid; ?>]" value="<?php echo $parentId; ?>">
                <button type="button" class="button button-small pa-mm-del-btn" data-id="<?php echo $kid; ?>" data-title="<?php echo esc_attr((string) $kd->title); ?>" style="color:#b91c1c;">&times;</button>
            </div>
            <?php pa_sinova_mm_render_fold_controls($kid, $kMeta, $allPages, (string) ($kd->url ?? ''), $allCats); ?>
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
                <select name="ifr_target_page[<?php echo $id; ?>]" id="pa-ifr-page-<?php echo $id; ?>" style="width:100%;font-size:12px;" hidden>
                    <?php pa_sinova_mm_render_page_options($allPages, $isCat ? 0 : (int) ($meta['object_id'] ?? 0)); ?>
                </select>
                <select name="ifr_target_cat[<?php echo $id; ?>]" id="pa-ifr-cat-<?php echo $id; ?>" style="width:100%;font-size:12px;" hidden>
                    <?php pa_sinova_mm_render_cat_options($allCats, $isCat ? (int) ($meta['object_id'] ?? 0) : 0); ?>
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
    function pa_sinova_mm_render_tab(): void {
        $menu      = pa_sinova_mm_get_primary_menu();
        $allMenus  = wp_get_nav_menus();
        $backup    = get_option('pa_sinova_menu_backup_v1', array());
        $hasBackup = is_array($backup) && !empty($backup['items']);
        $ifrTabUrl = admin_url('admin.php?page=pa-sinova-starter&tab=iframes');
        ?>
        <style>
            .pa-mm-safetybar{background:#fff;border:1px solid #d5dfd9;border-left:4px solid #043927;border-radius:10px;padding:13px 16px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px}
            .pa-mm-safety-acts{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
            .pa-mm-add-grid{display:grid;grid-template-columns:1fr 1fr 1fr 1.2fr 1fr auto;gap:10px;align-items:end}
            @media(max-width:1180px){.pa-mm-add-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
            @media(max-width:640px){.pa-mm-add-grid{grid-template-columns:1fr}}
            .pa-mm-badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;font-size:10.5px;font-weight:700;white-space:nowrap}
            .pa-mm-subfold{margin-top:4px;font-size:11.5px;color:#475569}
            .pa-mm-subfold summary{cursor:pointer;color:#056e4f;font-weight:700;list-style:none;display:inline-flex;align-items:center;gap:4px}
            .pa-mm-subfold summary::-webkit-details-marker{display:none}
            .pa-mm-subfold-body{margin-top:6px;padding:8px;background:#fff;border:1px solid #cbd5e1;border-radius:6px;display:grid;grid-template-columns:1fr 1.2fr 64px;gap:6px;align-items:center}
            .pa-mm-ctl-page,.pa-mm-ctl-cat,.pa-mm-ctl-url{grid-column:2 / 3}
            @media(max-width:640px){.pa-mm-subfold-body{grid-template-columns:1fr}.pa-mm-ctl-page,.pa-mm-ctl-cat,.pa-mm-ctl-url{grid-column:auto}}
            .pa-mm-lvl3-wrap{margin-top:6px;margin-left:14px;padding-left:10px;border-left:2px solid rgba(201,162,39,.6);display:flex;flex-direction:column;gap:6px}
            .pa-mm-lvl3-lbl{font-size:10px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:#8a6d14}
        </style>
        <div style="display:grid;grid-template-columns:1fr;gap:18px;">
            <div class="pa-mm-safetybar">
                <div>
                    <div style="font-size:13.5px;font-weight:800;color:#043927;display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                        <span>Pengaman &amp; Pemulihan Struktur Menu</span>
                        <?php echo function_exists('pa_sinova_info_tip') ? pa_sinova_info_tip('Bebas berkreasi mengubah menu dari sini atau Customizer WP. Sebelum mereset ke 6 Menu Default, sistem otomatis mencadangkan susunan lama Anda agar tetap bisa dipulihkan kapan saja.', 'Info Pemulihan Menu') : ''; ?>
                    </div>
                    <div style="font-size:12px;color:#475569;margin-top:3px;">
                        Menu terpasang saat ini: <strong><?php echo esc_html($menu instanceof WP_Term ? $menu->name : 'Belum terpasang'); ?></strong>
                        <?php if ($hasBackup) : ?>
                            &middot; Cadangan tersimpan: <strong><?php echo esc_html((string) ($backup['menu_name'] ?? 'Menu')); ?></strong> (<?php echo (int) ($backup['count'] ?? count($backup['items'])); ?> item, <?php echo esc_html((string) ($backup['saved_at'] ?? '-')); ?>)
                        <?php endif; ?>
                    </div>
                </div>
                <div class="pa-mm-safety-acts">
                    <?php if (is_array($allMenus) && count($allMenus) > 1) : ?>
                        <form method="post" style="margin:0;display:inline-flex;gap:4px;align-items:center;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="mm_switch_primary">
                            <select name="mm_switch_menu_id" aria-label="Pilih Menu Utama WP" style="font-size:12px;">
                                <?php foreach ($allMenus as $mn) : ?>
                                    <option value="<?php echo esc_attr((string) $mn->term_id); ?>" <?php selected($menu instanceof WP_Term ? (int) $menu->term_id : 0, (int) $mn->term_id); ?>><?php echo esc_html((string) $mn->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="button button-secondary button-small">Pakai Menu Ini</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($menu instanceof WP_Term) : ?>
                        <form method="post" style="margin:0;">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="mm_backup_now">
                            <button type="submit" class="button button-secondary button-small">&#128190; Simpan Cadangan</button>
                        </form>
                    <?php endif; ?>
                    <form method="post" style="margin:0;" onsubmit="return confirm('Kembalikan tampilan navigasi ke 6 Menu Default PA SINOVA? Menu Anda sekarang akan dicadangkan otomatis terlebih dahulu (halaman/berita tetap aman).');">
                        <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                        <input type="hidden" name="pa_sinova_action" value="mm_reset_default">
                        <button type="submit" class="button button-secondary button-small">&#8634; Kembalikan ke 6 Menu Default</button>
                    </form>
                    <?php if ($hasBackup) : ?>
                        <form method="post" style="margin:0;" onsubmit="return confirm('Pulihkan susunan menu dari cadangan terakhir? Menu saat ini akan digantikan oleh isi cadangan.');">
                            <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                            <input type="hidden" name="pa_sinova_action" value="mm_restore_backup">
                            <button type="submit" class="button button-primary button-small">&#8617; Pulihkan Cadangan Menu</button>
                        </form>
                    <?php endif; ?>
                    <a href="<?php echo esc_url(admin_url('nav-menus.php')); ?>" class="button button-secondary button-small" title="Buka editor drag &amp; drop standar WordPress">&#9881; Modif Manual WP &#8599;</a>
                </div>
            </div>
        <?php
        if (!$menu) {
            echo '<div class="notice notice-warning inline"><p>Menu utama belum terpasang. Klik <strong>Kembalikan ke 6 Menu Default</strong> di atas atau jalankan <strong>Seeder 1-Klik</strong> di Pengaturan Lanjutan (IT) → Setup Awal, Seeder &amp; Migrasi.</p></div></div>';
            return;
        }
        $grouped  = pa_sinova_mm_grouped_items((int) $menu->term_id);
        $parents  = $grouped['parents'];
        $children = $grouped['children'];
        $pages    = get_pages(array('post_status' => 'publish', 'sort_column' => 'post_title', 'sort_order' => 'ASC'));
        $cats     = get_categories(array('hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC'));
        ?>
            <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #C9A227;border-radius:10px;padding:16px 18px;">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                    <h2 style="margin:0;color:#056e4f;font-size:16px;">
                        + Tambah Menu Utama / Sub-Menu Baru
                        <?php echo function_exists('pa_sinova_info_tip') ? pa_sinova_info_tip('Pilih Menu Induk (atau Sub-Menu untuk menambah Level 3), lalu pilih apakah menu akan membuka Laman WP, Link Langsung, atau langsung dibuatkan Halaman Iframe Portal (Anti-Block ✨).', 'Info Tambah Menu') : ''; ?>
                    </h2>
                    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                        <span style="padding:3px 10px;border-radius:999px;background:#ecfdf5;color:#065f46;font-size:11.5px;font-weight:700;">Menu Aktif: <?php echo esc_html($menu->name); ?></span>
                        <a href="<?php echo esc_url($ifrTabUrl); ?>" class="button button-secondary button-small">🖥 Buka Menu Sematan Iframe →</a>
                    </div>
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
                        <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">Laman WP (Opsional)</label>
                        <select name="mm_new_page_id" style="width:100%;">
                            <option value="0">-- Buat Baru / Link URL --</option>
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
                        <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">URL Tujuan / Link Iframe</label>
                        <input type="text" name="mm_new_url" placeholder="https://capaian.pa-...go.id/..." style="width:100%;">
                    </div>
                    <div>
                        <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">Cara Buka Tujuan</label>
                        <select name="mm_new_open_mode" style="width:100%;">
                            <option value="normal">Normal (Laman / Link Luar)</option>
                            <option value="iframe">🖥 Iframe Portal (Anti-Block)</option>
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
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                    <h2 style="margin:0;color:#056e4f;font-size:16px;">
                        Struktur Menu Utama &amp; Sub-Menu (<?php echo count($parents); ?> Induk)
                        <?php echo function_exists('pa_sinova_info_tip') ? pa_sinova_info_tip('Ubah nama menu, urutan, atau klik "⚙ Atur Target Laman / URL / Iframe" pada menu/sub-menu untuk mengarahkan ke Laman WP lain, URL baru, Tab Baru, maupun Iframe Portal.', 'Info Edit Menu') : ''; ?>
                    </h2>
                    <button type="submit" class="button button-primary button-large">Simpan Semua Perubahan Menu</button>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(430px,1fr));gap:14px;">
                    <?php foreach ($parents as $pr) :
                        $pid      = (int) $pr->ID;
                        $kids     = $children[$pid] ?? array();
                        $isCustom = ((string) $pr->type === 'custom');
                        $pMeta    = pa_sinova_mm_item_mode_badge($pr);
                    ?>
                        <div class="pa-mm-row-wrap" data-mm-item="<?php echo $pid; ?>" style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:14px 16px;">
                            <div style="display:grid;grid-template-columns:1fr 64px auto;gap:8px;align-items:center;margin-bottom:8px;">
                                <input type="text" name="mm_title[<?php echo $pid; ?>]" value="<?php echo esc_attr((string) $pr->title); ?>" style="font-weight:800;color:#043927;width:100%;">
                                <input type="number" name="mm_order[<?php echo $pid; ?>]" value="<?php echo esc_attr((string) $pr->menu_order); ?>" title="Urutan" style="width:100%;">
                                <button type="button" class="button button-small pa-mm-del-btn" data-id="<?php echo $pid; ?>" data-title="<?php echo esc_attr((string) $pr->title); ?>" style="color:#b91c1c;">Hapus</button>
                            </div>
                            <input type="hidden" name="mm_parent[<?php echo $pid; ?>]" value="0">
                            <?php if ($isCustom) : ?>
                                <input type="text" name="mm_url[<?php echo $pid; ?>]" value="<?php echo esc_attr((string) $pr->url); ?>" placeholder="URL menu utama" style="width:100%;font-size:12px;margin-bottom:6px;color:#475569;">
                            <?php else : ?>
                                <div style="font-size:11.5px;color:#64748b;margin-bottom:6px;word-break:break-all;">Laman: <?php echo esc_html((string) $pr->url); ?></div>
                            <?php endif; ?>
                            <?php pa_sinova_mm_render_fold_controls($pid, $pMeta, $pages, (string) ($pr->url ?? ''), $cats); ?>

                            <?php if (!empty($kids)) : ?>
                                <div style="border-top:1px dashed #cbd5e1;margin-top:10px;padding-top:10px;display:flex;flex-direction:column;gap:8px;">
                                    <?php foreach ($kids as $kd) :
                                        $kid       = (int) $kd->ID;
                                        $grandkids = $children[$kid] ?? array();
                                        pa_sinova_mm_render_subrow($kd, $pid, false, $pages, $cats);
                                        if (!empty($grandkids)) : ?>
                                            <div class="pa-mm-lvl3-wrap">
                                                <span class="pa-mm-lvl3-lbl">Sub-Menu Lv.3 di bawah &ldquo;<?php echo esc_html((string) $kd->title); ?>&rdquo;</span>
                                                <?php foreach ($grandkids as $gk) {
                                                    pa_sinova_mm_render_subrow($gk, $kid, true, $pages, $cats);
                                                } ?>
                                            </div>
                                        <?php endif;
                                    endforeach; ?>
                                </div>
                            <?php else : ?>
                                <div style="font-size:12px;color:#94a3b8;font-style:italic;margin-top:8px;">Belum ada sub-menu (tambahkan lewat form di atas).</div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </form>

            <form method="post" id="pa-mm-del-form" style="display:none;">
                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                <input type="hidden" name="pa_sinova_action" value="mm_delete_item">
                <input type="hidden" name="mm_delete_id" id="pa-mm-del-id" value="0">
            </form>
            <script>
            (function(){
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
                    if (pg) pg.hidden = (v !== 'switch_page');
                    if (ct) ct.hidden = (v !== 'switch_category');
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
                var saveForm = document.getElementById('pa-mm-save-form');
                if (saveForm) {
                    saveForm.addEventListener('submit', function(){
                        var items = [];
                        saveForm.querySelectorAll('.pa-mm-row-wrap[data-mm-item]').forEach(function(box){
                            var id = parseInt(box.getAttribute('data-mm-item') || '0', 10);
                            if (!id) return;
                            var g = function(n){ return box.querySelector('[name="' + n + '[' + id + ']"]'); };
                            var tEl = g('mm_title'), uEl = g('mm_url'), oEl = g('mm_order'), pEl = g('mm_parent');
                            var mEl = g('mm_embed_mode'), euEl = g('mm_embed_url'), ehEl = g('mm_embed_height');
                            var tpEl = g('mm_target_page'), tcEl = g('mm_target_cat'), htEl = g('mm_embed_html');
                            var row = {
                                id: id,
                                title: tEl ? tEl.value : '',
                                url: uEl ? uEl.value : '',
                                order: oEl ? parseInt(oEl.value || '0', 10) : 0,
                                parent: pEl ? parseInt(pEl.value || '0', 10) : 0,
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
                            saveForm.querySelectorAll('input[name^="mm_title["],input[name^="mm_url["],input[name^="mm_order["],input[name^="mm_parent["],select[name^="mm_embed_mode["],input[name^="mm_embed_url["],input[name^="mm_embed_height["],select[name^="mm_target_page["],select[name^="mm_target_cat["],textarea[name^="mm_embed_html["]').forEach(function(el){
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
            })();
            </script>
        </div>
        <?php
    }
}

if (!function_exists('pa_sinova_mm_render_iframes_tab')) {
    function pa_sinova_mm_render_iframes_tab(): void {
        $menu = pa_sinova_mm_get_primary_menu();
        if (!$menu) {
            echo '<div class="notice notice-warning"><p>Menu utama belum tersedia. Jalankan <strong>Seeder 1-Klik</strong> di Pengaturan Lanjutan (IT) → Setup Awal, Seeder &amp; Migrasi terlebih dahulu.</p></div>';
            return;
        }
        $grouped   = pa_sinova_mm_grouped_items((int) $menu->term_id);
        $parents   = $grouped['parents'];
        $children  = $grouped['children'];
        $pages     = get_pages(array('post_status' => 'publish', 'sort_column' => 'post_title', 'sort_order' => 'ASC'));
        $cats      = get_categories(array('hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC'));
        $testedUrl = isset($_POST['ifr_test_url_val']) ? trim(wp_unslash((string) $_POST['ifr_test_url_val'])) : '';
        ?>
        <style>
            .pa-ifr-grid{display:grid;grid-template-columns:1fr 1fr 1.3fr 84px auto;gap:10px;align-items:end}
            @media(max-width:1100px){.pa-ifr-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
            @media(max-width:640px){.pa-ifr-grid{grid-template-columns:1fr}}
            .pa-ifr-tbl{width:100%;border-collapse:collapse;font-size:12.5px}
            .pa-ifr-tbl th{background:#f1f5f9;color:#043927;text-align:left;padding:9px 10px;border-bottom:2px solid #cbd5e1;font-size:12px}
            .pa-ifr-tbl td{padding:8px 10px;border-bottom:1px solid #e2e8f0;vertical-align:middle}
            .pa-ifr-parent-row td{background:#f8fbf9;font-weight:800;color:#043927}
        </style>
        <div style="display:grid;grid-template-columns:1fr;gap:18px;">
            <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #C9A227;border-radius:10px;padding:16px 18px;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
                    <h2 style="margin:0;color:#056e4f;font-size:16px;">
                        + Buat Menu / Sub-Menu Iframe Portal (1-Klik Anti-Blokir)
                        <?php echo function_exists('pa_sinova_info_tip') ? pa_sinova_info_tip('Buat sub-menu baru yang menampilkan link aplikasi satker (misal Capaian Statistik Perkara / SIPP / Looker Studio) rapi di dalam bingkai portal ber-sidebar tanpa error "This content is blocked".', 'Info Buat Menu Iframe') : ''; ?>
                    </h2>
                    <span class="pa-sec-pill is-ok">🛡 Auto CSP *.go.id + Smart Fallback</span>
                </div>
                <p style="margin:0 0 12px;font-size:12.5px;color:#475569;">
                    Setiap tautan yang dipasang di menu ini otomatis diizinkan oleh <em>Content Security Policy (CSP)</em> halaman, termasuk pada akses admin/non-cache. Bila server tujuan mengaktifkan header anti-iframe (<code>X-Frame-Options: SAMEORIGIN</code>), Smart Iframe otomatis menampilkan Kartu Portal elegan + tombol Tab Baru agar pengunjung tidak melihat kotak abu-abu <em>&ldquo;This content is blocked&rdquo;</em>.
                </p>

                <form method="post" class="pa-ifr-grid" style="margin-bottom:14px;">
                    <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                    <input type="hidden" name="pa_sinova_action" value="ifr_create_menu_page">
                    <input type="hidden" name="mm_new_open_mode" value="iframe">
                    <div>
                        <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">Masuk ke Menu Induk</label>
                        <select name="mm_new_parent" style="width:100%;">
                            <?php pa_sinova_mm_render_parent_options($parents, $children); ?>
                        </select>
                    </div>
                    <div>
                        <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">Label Menu / Sub-Menu</label>
                        <input type="text" name="mm_new_title" required placeholder="Contoh: Capaian Statistik 2026" style="width:100%;">
                    </div>
                    <div>
                        <label style="display:block;font-weight:700;font-size:12px;margin-bottom:4px;">URL Iframe (HTTPS)</label>
                        <input type="url" name="mm_new_url" required placeholder="https://capaian.pa-...go.id/statistik_publik.php?tahun=2026" style="width:100%;">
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
                    <strong style="font-size:12px;color:#043927;">🔍 Uji URL Sebelum Dipasang:</strong>
                    <input type="url" name="ifr_test_url_val" value="<?php echo esc_attr($testedUrl); ?>" required placeholder="https://capaian.pa-muarateweh.go.id/statistik_publik.php?tahun=2026" style="flex:1;min-width:260px;">
                    <button type="submit" class="button button-secondary">Cek Status Iframe</button>
                </form>
            </div>

            <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:16px 18px;">
                <form method="post" id="pa-ifr-save-form">
                    <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                    <input type="hidden" name="pa_sinova_action" value="ifr_save_mappings">
                    <input type="hidden" name="ifr_payload_json" id="pa-ifr-payload-json" value="">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                        <div>
                            <h2 style="margin:0;color:#056e4f;font-size:16px;">Atur Semua Menu &amp; Sub-Menu (Jadikan Laman, Iframe, atau Link Luar)</h2>
                            <p style="margin:3px 0 0;font-size:12px;color:#64748b;">Ubah sub-menu mana pun agar menunjuk ke Laman WP lain, menampilkan Iframe URL eksternal dengan sidebar kiri tetap aktif, atau langsung mengarah ke link luar.</p>
                        </div>
                        <button type="submit" class="button button-primary button-large">Simpan Semua Pengaturan Iframe &amp; Menu</button>
                    </div>

                    <div class="pa-table-responsive">
                        <table class="pa-ifr-tbl">
                            <thead>
                                <tr>
                                    <th style="width:24%;">Menu / Sub-Menu</th>
                                    <th style="width:15%;">Status Aktif</th>
                                    <th style="width:20%;">Mode Tampilan</th>
                                    <th style="width:30%;">Laman WP / URL Iframe / Link Tujuan</th>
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
                <script>
                (function(){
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
                        if (p) p.hidden = (v !== 'switch_page');
                        if (c) c.hidden = (v !== 'switch_category');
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
                })();
                </script>
            </div>

            <div style="background:#f8fbf9;border:1px solid #c7e0d4;border-left:4px solid #056e4f;border-radius:10px;padding:14px 16px;">
                <strong style="color:#043927;font-size:13.5px;display:block;margin-bottom:4px;">Tips Sematan Manual (Shortcode Anti-Blokir &amp; KangDevlp Builder)</strong>
                <p style="margin:0;font-size:12.5px;color:#334155;line-height:1.55;">
                    Untuk menyematkan aplikasi di dalam isi artikel, halaman Elementor, atau akun non-administrator tanpa terhapus WordPress, gunakan shortcode:<br>
                    <code>[pa_iframe url="https://capaian.pa-muarateweh.go.id/statistik_publik.php?tahun=2026" title="Statistik Perkara 2026" height="760"]</code><br>
                    atau pakai widget <strong>Sematan Iframe</strong> langsung di visual builder <strong>Edit with KangDevlp</strong>.
                </p>
            </div>
        </div>
        <?php
    }
}
