<?php
/**
 * Module Name: PA SINOVA — Pengelola Menu, Sub-Menu & Sematan Iframe Portal
 * Description: Ubah nama menu utama, tambah/edit/hapus sub-menu, arahkan menu ke tautan eksternal atau sematkan sebagai Iframe Portal Anti-Blokir langsung dari SINOVA Hub.
 * Version: 2.5.6.1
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

if (!function_exists('pa_sinova_mm_save_page_embed')) {
    function pa_sinova_mm_save_page_embed(int $pageId, string $mode, string $rawUrl, int $height = 740, string $rawHtml = ''): array {
        if ($pageId <= 0 || get_post_type($pageId) !== 'page') {
            return array('ok' => false, 'error' => 'Laman WP tidak ditemukan.');
        }
        $mode    = in_array($mode, array('default', 'iframe_only', 'iframe_top', 'redirect', 'custom_html'), true) ? $mode : 'default';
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

        if ($mode === 'redirect') {
            $ext = esc_url_raw($trimmed, array('http', 'https'));
            if ($ext === '') {
                return array('ok' => false, 'error' => 'URL tujuan link eksternal tidak valid.');
            }
            update_post_meta($pageId, '_pa_page_embed_mode', 'redirect');
            update_post_meta($pageId, '_pa_page_embed_url', $ext);
            delete_post_meta($pageId, '_pa_page_embed_height');
            delete_post_meta($pageId, '_pa_page_embed_html');
            return array('ok' => true);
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

        $menu = pa_sinova_mm_get_primary_menu();
        if (!$menu) {
            return 'Gagal: Menu utama belum ditemukan. Jalankan Seeder 1-Klik di Pengaturan Lanjutan (IT) terlebih dahulu.';
        }
        $menuId = (int) $menu->term_id;

        if ($action === 'mm_save_all') {
            $titles   = isset($_POST['mm_title']) && is_array($_POST['mm_title']) ? $_POST['mm_title'] : array();
            $urls     = isset($_POST['mm_url']) && is_array($_POST['mm_url']) ? $_POST['mm_url'] : array();
            $orders   = isset($_POST['mm_order']) && is_array($_POST['mm_order']) ? $_POST['mm_order'] : array();
            $parents  = isset($_POST['mm_parent']) && is_array($_POST['mm_parent']) ? $_POST['mm_parent'] : array();
            $embModes = isset($_POST['mm_embed_mode']) && is_array($_POST['mm_embed_mode']) ? $_POST['mm_embed_mode'] : array();
            $embUrls  = isset($_POST['mm_embed_url']) && is_array($_POST['mm_embed_url']) ? $_POST['mm_embed_url'] : array();
            $embHs    = isset($_POST['mm_embed_height']) && is_array($_POST['mm_embed_height']) ? $_POST['mm_embed_height'] : array();
            $updated  = 0;
            $errMsgs  = array();

            foreach ($titles as $rawId => $rawTitle) {
                $itemId = (int) $rawId;
                if ($itemId <= 0 || get_post_type($itemId) !== 'nav_menu_item') {
                    continue;
                }
                $newTitle  = sanitize_text_field(wp_unslash((string) $rawTitle));
                $newUrl    = isset($urls[$rawId]) ? trim(wp_unslash((string) $urls[$rawId])) : '';
                $newOrder  = isset($orders[$rawId]) ? max(0, (int) $orders[$rawId]) : 0;
                $newParent = isset($parents[$rawId]) ? max(0, (int) $parents[$rawId]) : 0;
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
                $objId    = (int) get_post_meta($itemId, '_menu_item_object_id', true);
                $objType  = (string) get_post_meta($itemId, '_menu_item_object', true);

                if ($itemType === 'custom' && $newUrl !== '') {
                    update_post_meta($itemId, '_menu_item_url', esc_url_raw($newUrl));
                } elseif ($itemType === 'post_type' && $objType === 'page' && $objId > 0 && isset($embModes[$rawId])) {
                    $eMode = sanitize_key(wp_unslash((string) $embModes[$rawId]));
                    $eUrl  = isset($embUrls[$rawId]) ? trim(wp_unslash((string) $embUrls[$rawId])) : '';
                    $eH    = isset($embHs[$rawId]) ? (int) $embHs[$rawId] : 740;
                    if ($eMode === 'custom_html') {
                        $existingHtml = (string) get_post_meta($objId, '_pa_page_embed_html', true);
                        $eRes = pa_sinova_mm_save_page_embed($objId, 'custom_html', '', $eH, $existingHtml);
                    } else {
                        $eRes = pa_sinova_mm_save_page_embed($objId, $eMode, $eUrl, $eH);
                    }
                    if (empty($eRes['ok']) && !empty($eRes['error'])) {
                        $errMsgs[] = $newTitle . ': ' . $eRes['error'];
                    }
                }
                $updated++;
            }
            pa_sinova_mm_purge_caches();
            if (!empty($errMsgs)) {
                return sprintf('Berhasil menyimpan %d item menu, namun ada catatan URL: %s', $updated, implode(' | ', array_slice($errMsgs, 0, 3)));
            }
            return sprintf('Berhasil menyimpan %d item menu, sub-menu & pengaturan iframe/tautan (cache dibersihkan).', $updated);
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
            $modes   = isset($_POST['ifr_mode']) && is_array($_POST['ifr_mode']) ? $_POST['ifr_mode'] : array();
            $urls    = isset($_POST['ifr_url']) && is_array($_POST['ifr_url']) ? $_POST['ifr_url'] : array();
            $htmls   = isset($_POST['ifr_html']) && is_array($_POST['ifr_html']) ? $_POST['ifr_html'] : array();
            $heights = isset($_POST['ifr_height']) && is_array($_POST['ifr_height']) ? $_POST['ifr_height'] : array();
            $saved   = 0;
            $warns   = array();

            foreach ($modes as $rawId => $rawMode) {
                $itemId = (int) $rawId;
                if ($itemId <= 0 || get_post_type($itemId) !== 'nav_menu_item') {
                    continue;
                }
                $mode     = sanitize_key(wp_unslash((string) $rawMode));
                $url      = isset($urls[$rawId]) ? trim(wp_unslash((string) $urls[$rawId])) : '';
                $htmlBody = isset($htmls[$rawId]) ? wp_unslash((string) $htmls[$rawId]) : '';
                $height   = isset($heights[$rawId]) ? max(260, min(1400, (int) $heights[$rawId])) : 740;
                $itemType = (string) get_post_meta($itemId, '_menu_item_type', true);
                $objType  = (string) get_post_meta($itemId, '_menu_item_object', true);
                $objId    = (int) get_post_meta($itemId, '_menu_item_object_id', true);
                $lbl      = (string) get_post_field('post_title', $itemId);

                if ($itemType === 'post_type' && $objType === 'page' && $objId > 0) {
                    $sv = pa_sinova_mm_save_page_embed($objId, $mode, $url, $height, $htmlBody);
                    if (empty($sv['ok']) && !empty($sv['error'])) {
                        $warns[] = ($lbl ?: ('ID ' . $itemId)) . ': ' . $sv['error'];
                    } else {
                        $saved++;
                    }
                } elseif ($itemType === 'custom' && $url !== '') {
                    if ($mode === 'iframe_only') {
                        $cr = pa_sinova_mm_create_iframe_page($lbl ?: 'Layanan Portal', $url, $height);
                        if (!empty($cr['ok'])) {
                            update_post_meta($itemId, '_menu_item_type', 'post_type');
                            update_post_meta($itemId, '_menu_item_object', 'page');
                            update_post_meta($itemId, '_menu_item_object_id', (string) $cr['page_id']);
                            update_post_meta($itemId, '_menu_item_url', '');
                            $saved++;
                        } elseif (!empty($cr['error'])) {
                            $warns[] = ($lbl ?: ('ID ' . $itemId)) . ': ' . $cr['error'];
                        }
                    } else {
                        update_post_meta($itemId, '_menu_item_url', $url === '#' ? '#' : esc_url_raw($url, array('http', 'https')));
                        $saved++;
                    }
                }
            }
            pa_sinova_mm_purge_caches();
            if (!empty($warns)) {
                return sprintf('Pengaturan %d menu/sub-menu diperbarui dengan catatan: %s', $saved, implode(' | ', array_slice($warns, 0, 3)));
            }
            return sprintf('Berhasil menyimpan mode Iframe/Tautan untuk %d menu & sub-menu (cache dibersihkan).', $saved);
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
                $items = wp_get_nav_menu_items($menuId) ?: array();
                foreach ($items as $it) {
                    if ((int) $it->menu_item_parent === $delId) {
                        wp_delete_post((int) $it->ID, true);
                    }
                }
                wp_delete_post($delId, true);
                pa_sinova_mm_purge_caches();
                return 'Item menu berhasil dihapus.';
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
        $isCustom = ((string) ($item->type ?? '') === 'custom');
        if ($isCustom) {
            $url      = (string) ($item->url ?? '');
            $urlHost  = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
            $siteHost = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
            $isExt    = ($urlHost !== '' && $siteHost !== '' && $urlHost !== $siteHost);
            $isLink   = ($url !== '' && $url !== '#' && strpos($url, 'http') === 0);
            return array(
                'mode'   => 'custom',
                'url'    => $url,
                'height' => 740,
                'label'  => $isExt ? '↗ Link Eksternal' : ($isLink ? '🔗 Tautan Internal' : '• Induk / Tautan'),
                'bg'     => $isExt ? '#fef3c7' : '#f1f5f9',
                'color'  => $isExt ? '#92400e' : '#475569',
            );
        }
        $objId = (int) ($item->object_id ?? 0);
        $mode  = $objId > 0 ? sanitize_key((string) get_post_meta($objId, '_pa_page_embed_mode', true)) : 'default';
        $url   = $objId > 0 ? trim((string) get_post_meta($objId, '_pa_page_embed_url', true)) : '';
        $html  = $objId > 0 ? (string) get_post_meta($objId, '_pa_page_embed_html', true) : '';
        $h     = $objId > 0 ? (int) get_post_meta($objId, '_pa_page_embed_height', true) : 740;
        if ($h < 260 || $h > 1400) {
            $h = 740;
        }
        if ($mode === 'custom_html' && trim($html) !== '') {
            return array('mode' => 'custom_html', 'url' => '', 'html' => $html, 'height' => $h, 'label' => '🧩 Custom HTML', 'bg' => '#f3e8ff', 'color' => '#6b21a8');
        }
        if ($mode === 'iframe_only' && $url !== '') {
            return array('mode' => 'iframe_only', 'url' => $url, 'html' => '', 'height' => $h, 'label' => '🖥 Iframe Penuh', 'bg' => '#dcfce7', 'color' => '#14532d');
        }
        if ($mode === 'iframe_top' && $url !== '') {
            return array('mode' => 'iframe_top', 'url' => $url, 'html' => '', 'height' => $h, 'label' => '🖥 Iframe + Konten', 'bg' => '#dbeafe', 'color' => '#1e3a8a');
        }
        if ($mode === 'redirect' && $url !== '') {
            return array('mode' => 'redirect', 'url' => $url, 'html' => '', 'height' => $h, 'label' => '↗ Link Luar', 'bg' => '#fef3c7', 'color' => '#92400e');
        }
        return array('mode' => 'default', 'url' => '', 'html' => '', 'height' => $h, 'label' => '📄 Laman WP', 'bg' => '#f1f5f9', 'color' => '#475569');
    }
}

if (!function_exists('pa_sinova_mm_render_tab')) {
    function pa_sinova_mm_render_tab(): void {
        $menu = pa_sinova_mm_get_primary_menu();
        if (!$menu) {
            echo '<div class="notice notice-warning"><p>Menu utama belum tersedia. Jalankan <strong>Seeder 1-Klik</strong> di Pengaturan Lanjutan (IT) → Setup Awal, Seeder &amp; Migrasi terlebih dahulu.</p></div>';
            return;
        }
        $grouped  = pa_sinova_mm_grouped_items((int) $menu->term_id);
        $parents  = $grouped['parents'];
        $children = $grouped['children'];
        $pages    = get_pages(array('post_status' => 'publish', 'sort_column' => 'post_title', 'sort_order' => 'ASC'));
        $ifrTabUrl = admin_url('admin.php?page=pa-sinova-starter&tab=iframes');
        ?>
        <style>
            .pa-mm-add-grid{display:grid;grid-template-columns:1fr 1fr 1fr 1.2fr 1fr auto;gap:10px;align-items:end}
            @media(max-width:1180px){.pa-mm-add-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
            @media(max-width:640px){.pa-mm-add-grid{grid-template-columns:1fr}}
            .pa-mm-badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;font-size:10.5px;font-weight:700;white-space:nowrap}
            .pa-mm-subfold{margin-top:4px;font-size:11.5px;color:#475569}
            .pa-mm-subfold summary{cursor:pointer;color:#056e4f;font-weight:700;list-style:none;display:inline-flex;align-items:center;gap:4px}
            .pa-mm-subfold summary::-webkit-details-marker{display:none}
            .pa-mm-subfold-body{margin-top:6px;padding:8px;background:#fff;border:1px solid #cbd5e1;border-radius:6px;display:grid;grid-template-columns:1fr 1.3fr 64px;gap:6px;align-items:center}
            @media(max-width:640px){.pa-mm-subfold-body{grid-template-columns:1fr}}
        </style>
        <div style="display:grid;grid-template-columns:1fr;gap:18px;">
            <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #C9A227;border-radius:10px;padding:16px 18px;">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                    <h2 style="margin:0;color:#056e4f;font-size:16px;">
                        + Tambah Menu Utama / Sub-Menu Baru
                        <?php echo function_exists('pa_sinova_info_tip') ? pa_sinova_info_tip('Pilih Menu Induk, lalu pilih apakah menu akan membuka Laman WP, Link Langsung, atau langsung dibuatkan Halaman Iframe Portal (Anti-Block ✨) seperti halaman Capaian / SIPP satker.', 'Info Tambah Menu') : ''; ?>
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
                            <option value="0">— Menu Utama (Induk) —</option>
                            <?php foreach ($parents as $pr) : ?>
                                <option value="<?php echo esc_attr((string) $pr->ID); ?>">↳ Sub-menu: <?php echo esc_html((string) $pr->title); ?></option>
                            <?php endforeach; ?>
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

            <form method="post">
                <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                <input type="hidden" name="pa_sinova_action" value="mm_save_all">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                    <h2 style="margin:0;color:#056e4f;font-size:16px;">
                        Struktur Menu Utama &amp; Sub-Menu (<?php echo count($parents); ?> Induk)
                        <?php echo function_exists('pa_sinova_info_tip') ? pa_sinova_info_tip('Ubah nama menu, urutan, atau klik "⚙ Atur Link / Iframe" pada sub-menu (misal Statistik Perkara) untuk menyematkan URL luar sebagai Iframe Portal atau Link Tab Baru.', 'Info Edit Menu') : ''; ?>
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
                        <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #056e4f;border-radius:10px;padding:14px 16px;">
                            <div style="display:grid;grid-template-columns:1fr 64px auto;gap:8px;align-items:center;margin-bottom:8px;">
                                <input type="text" name="mm_title[<?php echo $pid; ?>]" value="<?php echo esc_attr((string) $pr->title); ?>" style="font-weight:800;color:#043927;width:100%;">
                                <input type="number" name="mm_order[<?php echo $pid; ?>]" value="<?php echo esc_attr((string) $pr->menu_order); ?>" title="Urutan" style="width:100%;">
                                <button type="button" class="button button-small pa-mm-del-btn" data-id="<?php echo $pid; ?>" data-title="<?php echo esc_attr((string) $pr->title); ?>" style="color:#b91c1c;">Hapus</button>
                            </div>
                            <input type="hidden" name="mm_parent[<?php echo $pid; ?>]" value="0">
                            <?php if ($isCustom) : ?>
                                <input type="text" name="mm_url[<?php echo $pid; ?>]" value="<?php echo esc_attr((string) $pr->url); ?>" placeholder="URL menu utama" style="width:100%;font-size:12px;margin-bottom:10px;color:#475569;">
                            <?php else : ?>
                                <div style="font-size:11.5px;color:#64748b;margin-bottom:10px;word-break:break-all;">Laman: <?php echo esc_html((string) $pr->url); ?></div>
                            <?php endif; ?>

                            <?php if (!empty($kids)) : ?>
                                <div style="border-top:1px dashed #cbd5e1;padding-top:10px;display:flex;flex-direction:column;gap:8px;">
                                    <?php foreach ($kids as $kd) :
                                        $kid     = (int) $kd->ID;
                                        $kCustom = ((string) $kd->type === 'custom');
                                        $kMeta   = pa_sinova_mm_item_mode_badge($kd);
                                    ?>
                                        <div style="background:#f8fafc;padding:7px 9px;border-radius:6px;border:1px solid #e2e8f0;">
                                            <div style="display:grid;grid-template-columns:1fr <?php echo $kCustom ? '1fr ' : 'auto '; ?>56px auto;gap:6px;align-items:center;">
                                                <input type="text" name="mm_title[<?php echo $kid; ?>]" value="<?php echo esc_attr((string) $kd->title); ?>" style="font-size:12.5px;width:100%;">
                                                <?php if ($kCustom) : ?>
                                                    <input type="text" name="mm_url[<?php echo $kid; ?>]" value="<?php echo esc_attr((string) $kd->url); ?>" style="font-size:11.5px;width:100%;">
                                                <?php else : ?>
                                                    <span class="pa-mm-badge" style="background:<?php echo esc_attr($kMeta['bg']); ?>;color:<?php echo esc_attr($kMeta['color']); ?>;"><?php echo esc_html($kMeta['label']); ?></span>
                                                <?php endif; ?>
                                                <input type="number" name="mm_order[<?php echo $kid; ?>]" value="<?php echo esc_attr((string) $kd->menu_order); ?>" title="Urutan" style="width:100%;font-size:12px;">
                                                <input type="hidden" name="mm_parent[<?php echo $kid; ?>]" value="<?php echo $pid; ?>">
                                                <button type="button" class="button button-small pa-mm-del-btn" data-id="<?php echo $kid; ?>" data-title="<?php echo esc_attr((string) $kd->title); ?>" style="color:#b91c1c;">&times;</button>
                                            </div>
                                            <?php if (!$kCustom) : ?>
                                                <details class="pa-mm-subfold"<?php echo $kMeta['mode'] !== 'default' ? ' open' : ''; ?>>
                                                    <summary>⚙ Atur Link / Mode Iframe<?php echo $kMeta['url'] !== '' ? ' · ' . esc_html(wp_parse_url($kMeta['url'], PHP_URL_HOST) ?: '') : ''; ?></summary>
                                                    <div class="pa-mm-subfold-body">
                                                        <select name="mm_embed_mode[<?php echo $kid; ?>]" style="width:100%;font-size:11.5px;">
                                                            <option value="default" <?php selected($kMeta['mode'], 'default'); ?>>Laman WP Bawaan</option>
                                                            <option value="iframe_only" <?php selected($kMeta['mode'], 'iframe_only'); ?>>🖥 Iframe Penuh</option>
                                                            <option value="iframe_top" <?php selected($kMeta['mode'], 'iframe_top'); ?>>🖥 Iframe + Konten</option>
                                                            <option value="custom_html" <?php selected($kMeta['mode'], 'custom_html'); ?>>🧩 Custom HTML (Edit di Sematan Menu)</option>
                                                            <option value="redirect" <?php selected($kMeta['mode'], 'redirect'); ?>>↗ Link Tab Baru</option>
                                                        </select>
                                                        <input type="url" name="mm_embed_url[<?php echo $kid; ?>]" value="<?php echo esc_attr($kMeta['url']); ?>" placeholder="https://capaian.pa-...go.id/..." style="width:100%;font-size:11.5px;">
                                                        <input type="number" name="mm_embed_height[<?php echo $kid; ?>]" value="<?php echo esc_attr((string) $kMeta['height']); ?>" min="260" max="1400" title="Tinggi iframe (px)" style="width:100%;font-size:11.5px;">
                                                    </div>
                                                </details>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else : ?>
                                <div style="font-size:12px;color:#94a3b8;font-style:italic;">Belum ada sub-menu (tambahkan lewat form di atas).</div>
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
                document.querySelectorAll('.pa-mm-del-btn').forEach(function(btn){
                    btn.addEventListener('click', function(){
                        var t = btn.getAttribute('data-title') || 'item ini';
                        if (!confirm('Hapus menu "' + t + '"?')) return;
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
                            <option value="0">— Menu Utama (Induk) —</option>
                            <?php foreach ($parents as $pr) : ?>
                                <option value="<?php echo esc_attr((string) $pr->ID); ?>">↳ <?php echo esc_html((string) $pr->title); ?></option>
                            <?php endforeach; ?>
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
                <form method="post">
                    <?php wp_nonce_field('pa_sinova_starter_nonce'); ?>
                    <input type="hidden" name="pa_sinova_action" value="ifr_save_mappings">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                        <div>
                            <h2 style="margin:0;color:#056e4f;font-size:16px;">Atur Semua Menu &amp; Sub-Menu (Jadikan Laman, Iframe, atau Link Luar)</h2>
                            <p style="margin:3px 0 0;font-size:12px;color:#64748b;">Ubah sub-menu mana pun (termasuk <strong>Statistik Perkara</strong>, <strong>Direktori Putusan Satker</strong>, atau <strong>Agenda Sidang</strong>) agar menampilkan Iframe URL eksternal dengan sidebar kiri tetap aktif, atau langsung mengarah ke link luar.</p>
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
                                    <th style="width:30%;">URL Iframe / Link Tujuan (HTTPS)</th>
                                    <th style="width:11%;">Tinggi / Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($parents as $pr) :
                                    $pid   = (int) $pr->ID;
                                    $pMeta = pa_sinova_mm_item_mode_badge($pr);
                                    $kids  = $children[$pid] ?? array();
                                ?>
                                    <tr class="pa-ifr-parent-row">
                                        <td><?php echo esc_html((string) $pr->title); ?></td>
                                        <td><span class="pa-mm-badge" style="background:<?php echo esc_attr($pMeta['bg']); ?>;color:<?php echo esc_attr($pMeta['color']); ?>;"><?php echo esc_html($pMeta['label']); ?></span></td>
                                        <td>
                                            <?php if ($pMeta['mode'] === 'custom') : ?>
                                                <select name="ifr_mode[<?php echo $pid; ?>]" class="pa-ifr-mode-sel" data-row="<?php echo $pid; ?>" style="width:100%;font-size:12px;">
                                                    <option value="redirect" selected>Tautan Langsung</option>
                                                    <option value="iframe_only">Konversi ke Iframe Portal</option>
                                                </select>
                                            <?php else : ?>
                                                <select name="ifr_mode[<?php echo $pid; ?>]" class="pa-ifr-mode-sel" data-row="<?php echo $pid; ?>" style="width:100%;font-size:12px;">
                                                    <option value="default" <?php selected($pMeta['mode'], 'default'); ?>>Laman WP Bawaan</option>
                                                    <option value="iframe_only" <?php selected($pMeta['mode'], 'iframe_only'); ?>>🖥 Iframe Penuh</option>
                                                    <option value="iframe_top" <?php selected($pMeta['mode'], 'iframe_top'); ?>>🖥 Iframe + Konten</option>
                                                    <option value="custom_html" <?php selected($pMeta['mode'], 'custom_html'); ?>>🧩 Custom HTML / Embed</option>
                                                    <option value="redirect" <?php selected($pMeta['mode'], 'redirect'); ?>>↗ Link Tab Baru</option>
                                                </select>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <input type="text" name="ifr_url[<?php echo $pid; ?>]" id="pa-ifr-url-<?php echo $pid; ?>" value="<?php echo esc_attr($pMeta['url']); ?>" placeholder="https://... (kosong = bawaan)" style="width:100%;font-size:12px;"<?php echo $pMeta['mode'] === 'custom_html' ? ' hidden' : ''; ?>>
                                            <textarea name="ifr_html[<?php echo $pid; ?>]" id="pa-ifr-html-<?php echo $pid; ?>" rows="3" placeholder="Tempel Custom HTML / <iframe ...> / [shortcode]" style="width:100%;font-family:monospace;font-size:11.5px;"<?php echo $pMeta['mode'] === 'custom_html' ? '' : ' hidden'; ?>><?php echo esc_textarea((string) ($pMeta['html'] ?? '')); ?></textarea>
                                        </td>
                                        <td>
                                            <div style="display:flex;gap:4px;align-items:center;">
                                                <input type="number" name="ifr_height[<?php echo $pid; ?>]" value="<?php echo esc_attr((string) $pMeta['height']); ?>" min="260" max="1400" style="width:68px;font-size:12px;">
                                                <?php if ((string) $pr->url !== '' && (string) $pr->url !== '#') : ?>
                                                    <a href="<?php echo esc_url((string) $pr->url); ?>" target="_blank" rel="noopener noreferrer" class="button button-small" title="Buka">↗</a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php foreach ($kids as $kd) :
                                        $kid   = (int) $kd->ID;
                                        $kMeta = pa_sinova_mm_item_mode_badge($kd);
                                    ?>
                                        <tr>
                                            <td style="padding-left:22px;">↳ <?php echo esc_html((string) $kd->title); ?></td>
                                            <td><span class="pa-mm-badge" style="background:<?php echo esc_attr($kMeta['bg']); ?>;color:<?php echo esc_attr($kMeta['color']); ?>;"><?php echo esc_html($kMeta['label']); ?></span></td>
                                            <td>
                                                <?php if ($kMeta['mode'] === 'custom') : ?>
                                                    <select name="ifr_mode[<?php echo $kid; ?>]" class="pa-ifr-mode-sel" data-row="<?php echo $kid; ?>" style="width:100%;font-size:12px;">
                                                        <option value="redirect" selected>↗ Tautan Kustom (Link)</option>
                                                        <option value="iframe_only">🖥 Konversi → Halaman Iframe</option>
                                                    </select>
                                                <?php else : ?>
                                                    <select name="ifr_mode[<?php echo $kid; ?>]" class="pa-ifr-mode-sel" data-row="<?php echo $kid; ?>" style="width:100%;font-size:12px;">
                                                        <option value="default" <?php selected($kMeta['mode'], 'default'); ?>>📄 Laman WP Bawaan</option>
                                                        <option value="iframe_only" <?php selected($kMeta['mode'], 'iframe_only'); ?>>🖥 Sematkan Iframe Penuh</option>
                                                        <option value="iframe_top" <?php selected($kMeta['mode'], 'iframe_top'); ?>>🖥 Iframe di Atas Konten</option>
                                                        <option value="custom_html" <?php selected($kMeta['mode'], 'custom_html'); ?>>🧩 Custom HTML / Embed Bebas</option>
                                                        <option value="redirect" <?php selected($kMeta['mode'], 'redirect'); ?>>↗ Link Luar (Tab Baru)</option>
                                                    </select>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <input type="text" name="ifr_url[<?php echo $kid; ?>]" id="pa-ifr-url-<?php echo $kid; ?>" value="<?php echo esc_attr($kMeta['url']); ?>" placeholder="https://capaian.pa-...go.id/..." style="width:100%;font-size:12px;"<?php echo $kMeta['mode'] === 'custom_html' ? ' hidden' : ''; ?>>
                                                <textarea name="ifr_html[<?php echo $kid; ?>]" id="pa-ifr-html-<?php echo $kid; ?>" rows="3" placeholder="Tempel Custom HTML / <iframe ...> / [shortcode]" style="width:100%;font-family:monospace;font-size:11.5px;"<?php echo $kMeta['mode'] === 'custom_html' ? '' : ' hidden'; ?>><?php echo esc_textarea((string) ($kMeta['html'] ?? '')); ?></textarea>
                                            </td>
                                            <td>
                                                <div style="display:flex;gap:4px;align-items:center;">
                                                    <input type="number" name="ifr_height[<?php echo $kid; ?>]" value="<?php echo esc_attr((string) $kMeta['height']); ?>" min="260" max="1400" title="Tinggi iframe (px)" style="width:68px;font-size:12px;">
                                                    <?php if ($kMeta['mode'] === 'custom' && $kMeta['url'] !== '' && $kMeta['url'] !== '#') : ?>
                                                        <button type="button" class="button button-small pa-ifr-conv-btn" data-id="<?php echo $kid; ?>" title="Konversi instan tautan ini ke Laman Iframe Portal">🖥</button>
                                                    <?php endif; ?>
                                                    <?php if ((string) $kd->url !== '' && (string) $kd->url !== '#') : ?>
                                                        <a href="<?php echo esc_url((string) $kd->url); ?>" target="_blank" rel="noopener noreferrer" class="button button-small" title="Buka halaman/link">↗</a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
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
                    document.querySelectorAll('.pa-ifr-conv-btn').forEach(function(btn){
                        btn.addEventListener('click', function(){
                            if (!confirm('Konversi tautan menu ini menjadi Halaman Iframe Portal (dengan sidebar navigasi & perlindungan anti-block)?')) return;
                            document.getElementById('pa-ifr-conv-id').value = btn.getAttribute('data-id') || '0';
                            document.getElementById('pa-ifr-conv-form').submit();
                        });
                    });
                    document.querySelectorAll('.pa-ifr-mode-sel').forEach(function(sel){
                        sel.addEventListener('change', function(){
                            var id = sel.getAttribute('data-row');
                            if (!id) return;
                            var isHtml = sel.value === 'custom_html';
                            var u = document.getElementById('pa-ifr-url-' + id);
                            var h = document.getElementById('pa-ifr-html-' + id);
                            if (u) u.hidden = isHtml;
                            if (h) h.hidden = !isHtml;
                        });
                    });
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
