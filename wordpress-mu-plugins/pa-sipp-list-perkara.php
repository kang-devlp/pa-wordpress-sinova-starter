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
            $tglRaw = $clean($cells[2]);
            $tglYmd = ($tglRaw !== '' && function_exists('pa_portal_excel_serial_to_ymd'))
                ? pa_portal_excel_serial_to_ymd($tglRaw, false)
                : '';
            $items[] = array(
                'no'            => $clean($cells[0]),
                'nomor'         => $nomor,
                'tanggal'       => $tglRaw,
                'tanggal_ymd'   => $tglYmd,
                'klasifikasi'   => $clean($cells[3]),
                'jenis_perkara' => (stripos($nomor, 'Pdt.P') !== false) ? 'Permohonan' : 'Gugatan',
                'pihak'         => $clean($cells[4]),
                'status'        => $clean($cells[5]),
                'lama'          => isset($cells[6]) ? $clean($cells[6]) : '',
                'detail_url'    => esc_url_raw($detailUrl, array('http', 'https')),
            );
            if (count($items) >= $limit) {
                break;
            }
        }
        return $items;
    }
}

if (!function_exists('pa_sipp_list_perkara_format_id_date')) {
    function pa_sipp_list_perkara_format_id_date(string $ymd, string $rawFallback = ''): string {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m)) {
            $mMap = array(
                1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
                'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
            );
            $mon = (int) $m[2];
            return $m[3] . ' ' . ($mMap[$mon] ?? $m[2]) . ' ' . $m[1];
        }
        return trim($rawFallback) !== '' ? trim($rawFallback) : '—';
    }
}

if (!function_exists('pa_sipp_list_perkara_mask_parties')) {
    /**
     * Samarkan nama perseorangan para pihak menjadi inisial untuk menjaga privasi sesuai SK KMA 2-144/2022.
     */
    function pa_sipp_list_perkara_mask_parties(string $raw): string {
        $s = trim((string) preg_replace('/[\x{00A0}\s]+/u', ' ', $raw));
        if ($s === '' || $s === '—' || $s === '-') {
            return $s;
        }
        $rolesPreserve = array(
            'penggugat', 'tergugat', 'pemohon', 'termohon', 'pelawan', 'terlawan',
            'pembanding', 'terbanding', 'pemerkasa', 'termohon eksekusi', 'turut',
            'kuasa', 'pihak', 'wali', 'ahli', 'waris',
        );
        $connPreserve = array(
            'bin', 'binti', 'bt', 'bn', 'alias', 'als', 'a.l.', 'dkk', 'cs', 'dan',
            'yang', 'diwakili', 'oleh', 'cq', 'c.q', 'pt', 'cv', 'ud', 'pd', 'bank',
            'koperasi', 'yayasan', 'bpr', 'bprs',
        );
        $parts = preg_split('/\s+/u', $s) ?: array();
        $out   = array();
        foreach ($parts as $tok) {
            if ($tok === '·' || $tok === '/' || $tok === '-') {
                $out[] = $tok;
                continue;
            }
            if (substr($tok, -1) === ':') {
                $out[] = $tok;
                continue;
            }
            $numPrefix = '';
            $body      = $tok;
            if (preg_match('/^(\d+[.)])(.+)$/u', $tok, $nm)) {
                $numPrefix = $nm[1];
                $body      = $nm[2];
            } elseif (preg_match('/^\d+[.)]?$/', $tok)) {
                $out[] = $tok;
                continue;
            }
            $lowClean = strtolower(rtrim($body, '.,;:()'));
            if ($lowClean === '' || in_array($lowClean, $rolesPreserve, true) || in_array($lowClean, $connPreserve, true)) {
                $out[] = $numPrefix . $body;
                continue;
            }
            if (preg_match('/^([^A-Za-zÀ-ÖØ-öø-ÿ]*)([A-Za-zÀ-ÖØ-öø-ÿ])([A-Za-zÀ-ÖØ-öø-ÿ.\'-]*)(.*)$/u', $body, $wm)) {
                $lead = $wm[1];
                $ch   = $wm[2];
                $rest = $wm[3];
                $tail = $wm[4];
                if ($rest === '' && mb_strlen($ch, 'UTF-8') === 1 && strpos($tail, '.') !== false) {
                    $out[] = $numPrefix . $body;
                } else {
                    $out[] = $numPrefix . $lead . $ch . '***' . rtrim($tail, ',;');
                }
            } else {
                $out[] = $tok;
            }
        }
        return trim(implode(' ', $out));
    }
}

if (!function_exists('pa_sipp_list_perkara_parse_spreadsheet')) {
    /**
     * Urai berkas Daftar Perkara dari ekspor LIPA 1 SIPP (.xls HTML / .xlsx / .csv), cetak_form.xls, atau template Daftar Perkara.
     */
    function pa_sipp_list_perkara_parse_spreadsheet(array $rows, int $limit = 2500, bool $maskParties = true): array {
        if (empty($rows)) {
            return array('status' => 'error', 'format' => '', 'items' => array(), 'message' => 'Berkas daftar perkara kosong.');
        }

        $isLipa1   = false;
        $hasPihak  = false;
        $headerIdx = -1;
        $dataStart = 0;
        $colMap    = array();
        $satker    = '';
        $period    = '';

        $mapFlatHeaders = static function (array $row): array {
            $m = array();
            foreach ($row as $ci => $cell) {
                $h = strtolower(trim((string) preg_replace('/[\x{00A0}\s]+/u', ' ', (string) $cell)));
                if ($h === '') {
                    continue;
                }
                if (!isset($m['no']) && preg_match('/^(?:no\.?|nomor\s*urut)$/', $h)) {
                    $m['no'] = (int) $ci;
                } elseif (!isset($m['nomor']) && preg_match('/^(?:no\.?\s*perkara|nomor\s*perkara|no_perkara|perkara)$/', $h)) {
                    $m['nomor'] = (int) $ci;
                } elseif (!isset($m['kode']) && preg_match('/^(?:kode\s*perkara|klasifikasi(?:\s*perkara)?|jenis\s*perkara)$/', $h)) {
                    $m['kode'] = (int) $ci;
                } elseif (!isset($m['majelis']) && preg_match('/^(?:nama\s*)?majelis(?:\s*hakim)?$/', $h)) {
                    $m['majelis'] = (int) $ci;
                } elseif (!isset($m['pp']) && preg_match('/^(?:nama\s*)?(?:pp|panitera\s*pengganti)$/', $h)) {
                    $m['pp'] = (int) $ci;
                } elseif (!isset($m['pihak']) && preg_match('/^(?:para\s*pihak|pihak|majelis\s*\/\s*info)$/', $h)) {
                    $m['pihak'] = (int) $ci;
                } elseif (!isset($m['penerimaan']) && preg_match('/^(?:(?:tgl|tanggal)\.?\s*)?(?:penerimaan|pendaftaran|daftar|register|registrasi|tanggal)$/', $h)) {
                    $m['penerimaan'] = (int) $ci;
                } elseif (!isset($m['pmh']) && preg_match('/^(?:(?:tgl|tanggal)\.?\s*)?pmh$/', $h)) {
                    $m['pmh'] = (int) $ci;
                } elseif (!isset($m['phs']) && preg_match('/^(?:(?:tgl|tanggal)\.?\s*)?phs$/', $h)) {
                    $m['phs'] = (int) $ci;
                } elseif (!isset($m['sidang1']) && preg_match('/^(?:(?:tgl|tanggal)\.?\s*)?(?:sidang\s*(?:i|1|pertama))$/', $h)) {
                    $m['sidang1'] = (int) $ci;
                } elseif (!isset($m['diputus']) && preg_match('/^(?:(?:tgl|tanggal)\.?\s*)?(?:diputus|putusan|tgl\s*putus)$/', $h)) {
                    $m['diputus'] = (int) $ci;
                } elseif (!isset($m['jenis_putusan']) && preg_match('/^(?:jenis\s*putusan|amar(?:\s*putusan)?)$/', $h)) {
                    $m['jenis_putusan'] = (int) $ci;
                } elseif (!isset($m['tahapan']) && preg_match('/^tahapan(?:\s*perkara)?$/', $h)) {
                    $m['tahapan'] = (int) $ci;
                } elseif (!isset($m['status']) && preg_match('/^status(?:\s*perkara)?$/', $h)) {
                    $m['status'] = (int) $ci;
                } elseif (!isset($m['lama']) && preg_match('/^(?:lama(?:\s*proses|\s*perkara)?|durasi)$/', $h)) {
                    $m['lama'] = (int) $ci;
                } elseif (!isset($m['belum_dibagi']) && preg_match('/^belum\s*dibagi$/', $h)) {
                    $m['belum_dibagi'] = (int) $ci;
                } elseif (!isset($m['belum_diputus']) && preg_match('/^belum\s*diputus$/', $h)) {
                    $m['belum_diputus'] = (int) $ci;
                } elseif (!isset($m['keterangan']) && preg_match('/^(?:keterangan|catatan)$/', $h)) {
                    $m['keterangan'] = (int) $ci;
                } elseif (!isset($m['detail_url']) && preg_match('/^(?:tautan|link|url|detail_url)$/', $h)) {
                    $m['detail_url'] = (int) $ci;
                }
            }
            return $m;
        };

        for ($ri = 0; $ri < min(15, count($rows)); $ri++) {
            $r = is_array($rows[$ri]) ? $rows[$ri] : array();
            $m = $mapFlatHeaders($r);
            if (!isset($m['nomor'])) {
                continue;
            }
            // Cek header 2-baris khas Cetak Excel LIPA 1 SIPP TERLEBIH DAHULU (karena baris atas sudah memuat "Jenis Putusan")
            $nextRow = isset($rows[$ri + 1]) && is_array($rows[$ri + 1]) ? $rows[$ri + 1] : array();
            $nextLow = strtolower(trim((string) preg_replace('/[\x{00A0}\s]+/u', ' ', implode(' | ', $nextRow))));
            if (strpos($nextLow, 'penerimaan') !== false && (strpos($nextLow, 'diputus') !== false || strpos($nextLow, 'pmh') !== false)) {
                $isLipa1   = true;
                $headerIdx = $ri;
                $tStart    = 5;
                foreach ($r as $ci => $cell) {
                    $cNorm = trim((string) preg_replace('/[\x{00A0}\s]+/u', ' ', (string) $cell));
                    if (preg_match('/^(?:tgl|tanggal)$/i', $cNorm)) {
                        $tStart = (int) $ci;
                        break;
                    }
                }
                $colMap = array(
                    'no'            => $m['no'] ?? 0,
                    'nomor'         => $m['nomor'] ?? 1,
                    'kode'          => $m['kode'] ?? 2,
                    'majelis'       => $m['majelis'] ?? ($tStart >= 4 ? 3 : -1),
                    'pp'            => $m['pp'] ?? ($tStart >= 5 ? 4 : -1),
                    'penerimaan'    => $tStart,
                    'pmh'           => $tStart + 1,
                    'phs'           => $tStart + 2,
                    'sidang1'       => $tStart + 3,
                    'diputus'       => $tStart + 4,
                    'jenis_putusan' => $tStart + 5,
                    'belum_dibagi'  => $tStart + 6,
                    'belum_diputus' => $tStart + 7,
                    'keterangan'    => $tStart + 8,
                );
                $dataStart = $ri + 2;
                break;
            }
            if (isset($m['penerimaan']) || isset($m['diputus']) || isset($m['status']) || isset($m['tahapan']) || isset($m['jenis_putusan'])) {
                $headerIdx = $ri;
                $colMap    = $m;
                $dataStart = $ri + 1;
                if (isset($m['jenis_putusan']) || isset($m['pmh']) || isset($m['belum_diputus'])) {
                    $isLipa1 = true;
                }
                break;
            }
        }

        if ($headerIdx < 0 || !isset($colMap['nomor'])) {
            return array(
                'status'  => 'error',
                'format'  => '',
                'items'   => array(),
                'message' => 'Header "Nomor Perkara" tidak ditemukan. Gunakan berkas Cetak Excel LIPA 1 dari SIPP (.xls) atau Template Daftar Perkara (.xlsx / .csv).',
            );
        }

        // Pindai judul/periode HANYA pada baris sebelum header agar baris data tidak mencemari $period
        for ($ri = 0; $ri < $headerIdx; $ri++) {
            $r      = is_array($rows[$ri]) ? $rows[$ri] : array();
            $joined = trim(preg_replace('/\s+/', ' ', implode(' ', $r)));
            $low    = strtolower($joined);
            if ($satker === '' && preg_match('/PENGADILAN\s+AGAMA\s+.+/i', $joined)) {
                $satker = $joined;
            }
            if ($period === '' && preg_match('/\b(Januari|Februari|Pebruari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Nopember|Desember)\s+(20\d{2}|19\d{2})\b/i', $joined, $pm)) {
                $period = ucfirst(strtolower($pm[1])) . ' ' . $pm[2];
            }
            if (strpos($low, 'laporan keadaan perkara') !== false) {
                $isLipa1 = true;
            }
        }

        if (isset($rows[$dataStart]) && is_array($rows[$dataStart]) && count($rows[$dataStart]) >= 4) {
            $chk = $rows[$dataStart];
            if (trim((string) ($chk[0] ?? '')) === '1' && trim((string) ($chk[1] ?? '')) === '2' && trim((string) ($chk[2] ?? '')) === '3') {
                $dataStart++;
            }
        }

        $hasPihak  = isset($colMap['pihak']);
        $todayYmd  = wp_date('Y-m-d');
        $seenIdx   = array();
        $seenScore = array();
        $items     = array();
        $skipped   = 0;
        $orderSeq  = 0;

        $calcDays = static function (string $startYmd, string $endYmd): string {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startYmd) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endYmd)) {
                return '';
            }
            if ($endYmd < $startYmd) {
                return '';
            }
            try {
                $d1 = new DateTimeImmutable($startYmd . ' 00:00:00', new DateTimeZone('UTC'));
                $d2 = new DateTimeImmutable($endYmd . ' 00:00:00', new DateTimeZone('UTC'));
                return (string) ((int) $d1->diff($d2)->days) . ' hari';
            } catch (Throwable $e) {
                return '';
            }
        };

        for ($ri = $dataStart; $ri < count($rows); $ri++) {
            $r = is_array($rows[$ri]) ? $rows[$ri] : array();
            if (empty($r)) {
                continue;
            }
            $nomorIdx = (int) $colMap['nomor'];
            $nomor    = sanitize_text_field((string) ($r[$nomorIdx] ?? ''));
            if ($nomor === '' || preg_match('/^(?:jumlah|total|nomor\s*perkara|no\.?\s*perkara|2)$/i', $nomor)) {
                $skipped++;
                continue;
            }
            if (strpos($nomor, '/') === false && count($r) < 3) {
                $skipped++;
                continue;
            }

            $dedupKey = strtolower((string) preg_replace('/\s+/', '', $nomor));

            $cellStr = static function (string $key) use ($colMap, $r): string {
                if (!isset($colMap[$key]) || (int) $colMap[$key] < 0) {
                    return '';
                }
                return sanitize_text_field((string) ($r[(int) $colMap[$key]] ?? ''));
            };
            $parseDate = static function (string $key) use ($cellStr): array {
                $raw = $cellStr($key);
                $ymd = ($raw !== '' && function_exists('pa_portal_excel_serial_to_ymd'))
                    ? pa_portal_excel_serial_to_ymd($raw, false)
                    : '';
                return array('raw' => $raw, 'ymd' => $ymd);
            };

            $noUrut       = $cellStr('no') ?: (string) (count($items) + 1);
            $kode         = $cellStr('kode');
            $majelis      = $cellStr('majelis');
            $pp           = $cellStr('pp');
            $pihakExp     = $cellStr('pihak');
            $dTerima      = $parseDate('penerimaan');
            $dPmh         = $parseDate('pmh');
            $dPhs         = $parseDate('phs');
            $dSidang1     = $parseDate('sidang1');
            $dPutus       = $parseDate('diputus');
            $jenisPutusan = $cellStr('jenis_putusan');
            $tahapanExp   = $cellStr('tahapan');
            $statusExp    = $cellStr('status');
            $lamaExp      = $cellStr('lama');
            $belumDibagi  = $cellStr('belum_dibagi');
            $belumDiputus = $cellStr('belum_diputus');
            $ket          = $cellStr('keterangan');
            $detailRaw    = $cellStr('detail_url');
            $detailUrl    = ($detailRaw !== '' && preg_match('#^https?://#i', $detailRaw))
                ? esc_url_raw($detailRaw, array('http', 'https'))
                : '';

            if ($kode === '') {
                $kode = (stripos($nomor, 'Pdt.P') !== false) ? 'Permohonan' : ((stripos($nomor, 'Pdt.G') !== false) ? 'Gugatan' : 'Perkara');
            }

            if ($pihakExp !== '') {
                $pihakRaw = $maskParties ? pa_sipp_list_perkara_mask_parties($pihakExp) : $pihakExp;
                $pihak    = mb_substr($pihakRaw, 0, 180, 'UTF-8');
            } elseif ($majelis !== '') {
                $majClean = trim((string) preg_replace('/(?<=[^\s])(Hakim\s+(?:Anggota|Ketua|Tunggal))/i', ' · $1', $majelis));
                $majClean = trim((string) preg_replace('/[\x{00A0}\s]+/u', ' ', $majClean));
                $pihak    = mb_substr($majClean, 0, 120, 'UTF-8');
            } elseif ($pp !== '') {
                $pihak = 'PP: ' . mb_substr($pp, 0, 100, 'UTF-8');
            } elseif ($ket !== '') {
                $pihak = mb_substr($ket, 0, 100, 'UTF-8');
            } else {
                $pihak = '—';
            }

            if ($statusExp !== '' && $tahapanExp !== '') {
                $status = (stripos($statusExp, $tahapanExp) !== false) ? $statusExp : ($tahapanExp . ' — ' . $statusExp);
            } elseif ($statusExp !== '') {
                $status = $statusExp;
            } elseif ($tahapanExp !== '') {
                $status = $tahapanExp;
            } elseif ($dPutus['ymd'] !== '' || $dPutus['raw'] !== '' || $jenisPutusan !== '') {
                $status = $jenisPutusan !== '' ? ('Putus — ' . $jenisPutusan) : 'Diputus';
            } elseif ($dSidang1['ymd'] !== '' || $dSidang1['raw'] !== '') {
                $status = 'Persidangan';
            } elseif ($dPhs['ymd'] !== '' || $dPhs['raw'] !== '') {
                $status = 'Penetapan Hari Sidang';
            } elseif ($dPmh['ymd'] !== '' || $dPmh['raw'] !== '') {
                $status = 'Penunjukan Majelis Hakim';
            } elseif ($belumDibagi !== '' && $belumDibagi !== '-' && $belumDibagi !== '0') {
                $status = 'Pendaftaran / Belum Dibagi';
            } elseif ($belumDiputus !== '' && $belumDiputus !== '-' && $belumDiputus !== '0') {
                $status = 'Dalam Proses';
            } elseif ($dTerima['ymd'] !== '' || $dTerima['raw'] !== '') {
                $status = 'Terdaftar';
            } else {
                $status = 'Dalam Proses';
            }

            if ($lamaExp !== '') {
                $lama = is_numeric($lamaExp) ? ((int) $lamaExp . ' hari') : $lamaExp;
            } elseif ($dTerima['ymd'] !== '') {
                $endYmd = ($dPutus['ymd'] !== '' && $dPutus['ymd'] >= $dTerima['ymd']) ? $dPutus['ymd'] : $todayYmd;
                $lama   = $calcDays($dTerima['ymd'], $endYmd);
            } else {
                $lama = '';
            }

            $isDoneProgress = ($dPutus['ymd'] !== '' || $dPutus['raw'] !== '' || $jenisPutusan !== ''
                || (!preg_match('/\bbelum\b/i', $status) && (bool) preg_match('/(minutasi|putus|dikabulkan|ditolak|selesai|cabut|gugur|verstek)/i', $status)));
            $progressScore = 0;
            if ($isDoneProgress) {
                $progressScore += 1000;
            }
            if ($jenisPutusan !== '') {
                $progressScore += 200;
            }
            if ($dSidang1['ymd'] !== '' || $dSidang1['raw'] !== '') {
                $progressScore += 100;
            }
            if ($dPhs['ymd'] !== '' || $dPhs['raw'] !== '') {
                $progressScore += 50;
            }
            if ($dPmh['ymd'] !== '' || $dPmh['raw'] !== '') {
                $progressScore += 25;
            }
            if ($majelis !== '' || $pihakExp !== '') {
                $progressScore += 10;
            }
            if ($ket !== '') {
                $progressScore += 5;
            }

            $newItem = array(
                'no'            => $noUrut,
                'nomor'         => $nomor,
                'tanggal'       => pa_sipp_list_perkara_format_id_date($dTerima['ymd'], $dTerima['raw']),
                'tanggal_ymd'   => $dTerima['ymd'],
                'putus_ymd'     => $dPutus['ymd'],
                'putus_tanggal' => ($dPutus['ymd'] !== '' || $dPutus['raw'] !== '') ? pa_sipp_list_perkara_format_id_date($dPutus['ymd'], $dPutus['raw']) : '',
                'klasifikasi'   => $kode,
                'jenis_perkara' => (stripos($nomor, 'Pdt.P') !== false) ? 'Permohonan' : 'Gugatan',
                'jenis_putusan' => $jenisPutusan,
                'pihak'         => $pihak,
                'status'        => $status,
                'lama'          => $lama,
                'detail_url'    => $detailUrl,
                '_seq'          => $orderSeq++,
            );

            if (isset($seenIdx[$dedupKey])) {
                $skipped++;
                $exIdx     = $seenIdx[$dedupKey];
                $prevScore = $seenScore[$dedupKey] ?? 0;
                $prevPutus = (string) ($items[$exIdx]['putus_ymd'] ?? '');
                if ($progressScore > $prevScore || ($progressScore === $prevScore && $dPutus['ymd'] >= $prevPutus)) {
                    $newItem['no']        = $items[$exIdx]['no'];
                    $items[$exIdx]        = $newItem;
                    $seenScore[$dedupKey] = $progressScore;
                }
                continue;
            }

            $seenIdx[$dedupKey]   = count($items);
            $seenScore[$dedupKey] = $progressScore;
            $items[]              = $newItem;
        }

        if (empty($items)) {
            return array(
                'status'  => 'error',
                'format'  => $isLipa1 ? 'lipa1' : 'daftar_perkara',
                'items'   => array(),
                'message' => 'Header terbaca, tetapi tidak ditemukan baris perkara yang valid.',
            );
        }

        // Jika berkas datar tidak memuat banner periode, simpulkan rentang bulan aktif tahun terbaru
        if ($period === '') {
            $maxYr  = 0;
            $curLim = (int) wp_date('Y') + 1;
            foreach ($items as $itTmp) {
                foreach (array((string) ($itTmp['putus_ymd'] ?? ''), (string) ($itTmp['tanggal_ymd'] ?? '')) as $ymdTmp) {
                    if (preg_match('/^(\d{4})-\d{2}-\d{2}$/', $ymdTmp, $ymTmp)) {
                        $yy = (int) $ymTmp[1];
                        if ($yy >= 1990 && $yy <= $curLim && $yy > $maxYr) {
                            $maxYr = $yy;
                        }
                    }
                }
            }
            if ($maxYr > 0) {
                $actMonths = array();
                foreach ($items as $itTmp) {
                    foreach (array((string) ($itTmp['putus_ymd'] ?? ''), (string) ($itTmp['tanggal_ymd'] ?? '')) as $ymdTmp) {
                        if (preg_match('/^(\d{4})-(\d{2})-\d{2}$/', $ymdTmp, $ymTmp) && (int) $ymTmp[1] === $maxYr) {
                            $moNum = (int) $ymTmp[2];
                            if ($moNum >= 1 && $moNum <= 12) {
                                $actMonths[$moNum] = true;
                            }
                        }
                    }
                }
                if (!empty($actMonths)) {
                    $mKeys = array_keys($actMonths);
                    sort($mKeys, SORT_NUMERIC);
                    $idMonths = array(
                        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
                    );
                    $firstM = $idMonths[$mKeys[0]] ?? '';
                    $lastM  = $idMonths[$mKeys[count($mKeys) - 1]] ?? '';
                    if ($firstM !== '') {
                        $period = ($mKeys[0] === $mKeys[count($mKeys) - 1])
                            ? ($firstM . ' ' . $maxYr)
                            : ($firstM . ' – ' . $lastM . ' ' . $maxYr);
                    }
                }
            }
        }

        usort($items, static function (array $a, array $b): int {
            $da = (string) ($a['tanggal_ymd'] ?? '');
            $db = (string) ($b['tanggal_ymd'] ?? '');
            if ($da !== $db) {
                if ($da === '') {
                    return 1;
                }
                if ($db === '') {
                    return -1;
                }
                return strcmp($db, $da);
            }
            $numA = preg_match('/^0*(\d+)\//', (string) ($a['nomor'] ?? ''), $ma) ? (int) $ma[1] : 0;
            $numB = preg_match('/^0*(\d+)\//', (string) ($b['nomor'] ?? ''), $mb) ? (int) $mb[1] : 0;
            if ($numA !== $numB) {
                return $numB <=> $numA;
            }
            return ((int) ($b['_seq'] ?? 0)) <=> ((int) ($a['_seq'] ?? 0));
        });

        $totalValid = count($items);
        $items      = array_slice($items, 0, max(1, min(5000, $limit)));
        foreach ($items as &$it) {
            unset($it['_seq']);
        }
        unset($it);

        $fmtCode = $isLipa1 ? 'lipa1' : (($hasPihak && isset($colMap['tahapan'])) ? 'cetak_form' : 'daftar_perkara');
        $fmtLbl  = ($fmtCode === 'lipa1') ? 'Format LIPA 1' : (($fmtCode === 'cetak_form') ? 'Daftar Perkara SIPP' : 'Daftar Perkara');
        return array(
            'status'    => 'ok',
            'format'    => $fmtCode,
            'has_pihak' => $hasPihak,
            'period'    => $period,
            'satker'    => $satker,
            'items'     => $items,
            'total'     => $totalValid,
            'skipped'   => $skipped,
            'message'   => sprintf(
                'Berhasil membaca %d perkara terbaru dari %d baris (%s%s).',
                count($items),
                $totalValid,
                $fmtLbl,
                $period !== '' ? (' · Periode ' . $period) : ''
            ),
        );
    }
}

if (!function_exists('pa_sipp_list_perkara_get_imported')) {
    function pa_sipp_list_perkara_get_imported(): array {
        $raw = get_option('pa_sipp_lp_imported_v1', array());
        if (!is_array($raw) || empty($raw['items']) || !is_array($raw['items'])) {
            return array();
        }
        return $raw;
    }
}

if (!function_exists('pa_sipp_list_perkara_save_imported')) {
    function pa_sipp_list_perkara_save_imported(array $parsed, string $origFilename = ''): array {
        $tzZone     = function_exists('pa_sinova_timezone_info') ? (string) (pa_sinova_timezone_info()['zone'] ?? 'WIB') : 'WIB';
        $importedAt = function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d M Y H:i') : (wp_date('d M Y H:i') . ' ' . $tzZone);
        $payload    = array(
            'ok'            => true,
            'source'        => 'lipa1_import',
            'source_format' => (string) ($parsed['format'] ?? 'lipa1'),
            'has_pihak'     => !empty($parsed['has_pihak']),
            'period'        => (string) ($parsed['period'] ?? ''),
            'satker'        => (string) ($parsed['satker'] ?? ''),
            'file'          => $origFilename !== '' ? (function_exists('sanitize_file_name') ? sanitize_file_name($origFilename) : basename($origFilename)) : '',
            'total'         => (int) ($parsed['total'] ?? count((array) ($parsed['items'] ?? array()))),
            'imported_at'   => $importedAt,
            'timestamp'     => time(),
            'items'         => array_values((array) ($parsed['items'] ?? array())),
        );
        update_option('pa_sipp_lp_imported_v1', $payload, false);
        if (function_exists('pa_home_page_cache_mark_stale')) {
            pa_home_page_cache_mark_stale();
        }
        if (function_exists('pa_sinova_purge_html_cache_files')) {
            pa_sinova_purge_html_cache_files();
        }
        return $payload;
    }
}

if (!function_exists('pa_sipp_list_perkara_clear_imported')) {
    function pa_sipp_list_perkara_clear_imported(): void {
        delete_option('pa_sipp_lp_imported_v1');
        if (function_exists('pa_home_page_cache_mark_stale')) {
            pa_home_page_cache_mark_stale();
        }
        if (function_exists('pa_sinova_purge_html_cache_files')) {
            pa_sinova_purge_html_cache_files();
        }
    }
}

if (!function_exists('pa_sipp_list_perkara_template_rows')) {
    function pa_sipp_list_perkara_template_rows(): array {
        $yr     = wp_date('Y');
        $prevYr = (int) $yr - 1;
        return array(
            array('No.', 'Nomor Perkara', 'Kode Perkara', 'Nama Majelis Hakim', 'Nama PP', 'Penerimaan', 'PMH', 'PHS', 'Sidang I', 'Diputus', 'Jenis Putusan', 'Keterangan'),
            array('1', '0101/Pdt.G/' . $yr . '/PA.Cth', 'Cerai Gugat', 'Hakim Ketua: Dr. H. Ahmad Contoh, S.H., M.H.', 'Rina Kartika, S.E., M.M.', '05/01/' . $yr, '06/01/' . $yr, '07/01/' . $yr, '15/01/' . $yr, '28/01/' . $yr, 'Dikabulkan', ''),
            array('2', '0108/Pdt.G/' . $yr . '/PA.Cth', 'Kewarisan', 'Hakim Ketua: Dra. Hj. Siti Amanah, M.H.', 'H. Budi Santoso, S.Ag., M.H.', '08/01/' . $yr, '09/01/' . $yr, '10/01/' . $yr, '20/01/' . $yr, '', '', 'Pembuktian'),
            array('3', '0042/Pdt.P/' . $yr . '/PA.Cth', 'Dispensasi Kawin', 'Hakim Tunggal: Dra. Hj. Siti Amanah, M.H.', 'Rina Kartika, S.E., M.M.', '19/01/' . $yr, '19/01/' . $yr, '22/01/' . $yr, '', '', '', 'Panggilan Sidang'),
            array('4', '0412/Pdt.G/' . $prevYr . '/PA.Cth', 'Cerai Talak', 'Hakim Ketua: Dr. H. Ahmad Contoh, S.H., M.H.', 'H. Budi Santoso, S.Ag., M.H.', '12/12/' . $prevYr, '15/12/' . $prevYr, '16/12/' . $prevYr, '29/12/' . $prevYr, '14/01/' . $yr, 'Dikabulkan', ''),
        );
    }
}

if (!function_exists('pa_sipp_list_perkara_build_template_xlsx')) {
    function pa_sipp_list_perkara_build_template_xlsx(): string {
        if (!function_exists('pa_portal_build_simple_xlsx')) {
            return '';
        }
        $sheets = array(
            'Daftar Perkara LIPA 1' => pa_sipp_list_perkara_template_rows(),
            'Petunjuk' => array(
                array('Petunjuk Impor Daftar Perkara (Format LIPA 1) PA SINOVA'),
                array('1. Satker dapat langsung mengunggah berkas Cetak Excel LIPA 1 (.xls) asli dari SIPP tanpa ubah format.'),
                array('2. Atau isi sheet "Daftar Perkara LIPA 1" (.xlsx / .csv) sesuai kolom standar LIPA 1 di atas.'),
                array('3. Demi privasi para pihak, LIPA 1 tidak mencantumkan nama pihak dan menampilkan informasi perkara resmi secara ringkas.'),
                array('4. Satu unggahan LIPA 1 (.xls) dapat sekaligus memperbarui Daftar Perkara dan Statistik Perkara.'),
            ),
        );
        return pa_portal_build_simple_xlsx($sheets);
    }
}

if (!function_exists('pa_sipp_list_perkara_build_template_csv')) {
    function pa_sipp_list_perkara_build_template_csv(): string {
        $fp = fopen('php://temp', 'r+');
        if ($fp === false) {
            return '';
        }
        fwrite($fp, "\xEF\xBB\xBF");
        foreach (pa_sipp_list_perkara_template_rows() as $row) {
            $safeRow = function_exists('pa_sinova_csv_safe_cell') ? array_map('pa_sinova_csv_safe_cell', $row) : $row;
            fputcsv($fp, $safeRow);
        }
        rewind($fp);
        $csv = (string) stream_get_contents($fp);
        fclose($fp);
        return $csv;
    }
}

if (!function_exists('pa_sipp_list_perkara_fetch')) {
    function pa_sipp_list_perkara_fetch(string $overrideUrl = '', int $limit = 5, bool $allowSyncFetch = false, bool $force = false): array {
        $cfg        = function_exists('pa_sinova_get_settings') ? pa_sinova_get_settings() : array();
        $sourceMode = sanitize_key((string) ($cfg['sipp_list_source_mode'] ?? 'auto'));
        if (!in_array($sourceMode, array('auto', 'imported_first', 'sipp_only'), true)) {
            $sourceMode = 'auto';
        }
        $imported    = ($overrideUrl === '') ? pa_sipp_list_perkara_get_imported() : array();
        $hasImported = !empty($imported['items']);
        $targetUrl   = pa_sipp_list_perkara_resolve_url($overrideUrl);

        $formatImportedResult = static function () use ($imported, $targetUrl, $limit): array {
            return array(
                'ok'            => true,
                'source'        => 'lipa1_import',
                'source_format' => (string) ($imported['source_format'] ?? 'lipa1'),
                'has_pihak'     => !empty($imported['has_pihak']),
                'period'        => (string) ($imported['period'] ?? ''),
                'url'           => $targetUrl,
                'items'         => array_slice((array) $imported['items'], 0, max(1, $limit)),
                'fetched_at'    => (string) ($imported['imported_at'] ?? ''),
                'pending'       => false,
                'error'         => '',
            );
        };

        if ($overrideUrl === '' && $sourceMode === 'imported_first' && $hasImported && !$force) {
            return $formatImportedResult();
        }

        if ($targetUrl === '') {
            if ($overrideUrl === '' && $sourceMode !== 'sipp_only' && $hasImported) {
                return $formatImportedResult();
            }
            return array('ok' => false, 'source' => 'live_sipp', 'url' => '', 'items' => array(), 'fetched_at' => '', 'pending' => false, 'error' => 'URL SIPP belum diatur pada Identitas Satker.');
        }

        $urlHash  = md5($targetUrl);
        $cacheKey = 'pa_sipp_lp_v3_' . $urlHash;
        $errKey   = 'pa_sipp_lp_err_' . $urlHash;

        if (!$force) {
            $cached = get_transient($cacheKey);
            if (is_array($cached) && !empty($cached['items'])) {
                $cached['source']  = 'live_sipp';
                $cached['items']   = array_slice((array) $cached['items'], 0, max(1, $limit));
                $cached['pending'] = false;
                return $cached;
            }
        }

        $persisted         = get_option('pa_sipp_lp_persisted_v1', array());
        $hasPersisted      = is_array($persisted) && ($persisted['url_hash'] ?? '') === $urlHash && !empty($persisted['items']);
        $preferImportedNow = ($overrideUrl === '' && $sourceMode === 'auto' && $hasImported
            && (!$hasPersisted || (int) ($imported['timestamp'] ?? 0) >= (int) ($persisted['timestamp'] ?? 0)));

        if (!$force && (!$allowSyncFetch || get_transient($errKey))) {
            if (!get_transient($errKey) && function_exists('wp_next_scheduled') && !wp_next_scheduled('pa_sipp_lp_cron_refresh')) {
                wp_schedule_single_event(time() + 1, 'pa_sipp_lp_cron_refresh');
            }
            if ($preferImportedNow) {
                return $formatImportedResult();
            }
            if ($hasPersisted) {
                return array(
                    'ok'         => true,
                    'source'     => 'live_sipp',
                    'url'        => $targetUrl,
                    'items'      => array_slice((array) $persisted['items'], 0, max(1, $limit)),
                    'fetched_at' => (string) ($persisted['fetched_at'] ?? (function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d M Y H:i') : wp_date('d M Y H:i') . ' WIB')),
                    'pending'    => !get_transient($errKey),
                    'stale'      => true,
                    'error'      => '',
                );
            }
            if ($overrideUrl === '' && $sourceMode === 'auto' && $hasImported) {
                return $formatImportedResult();
            }
            return array(
                'ok'         => false,
                'source'     => 'live_sipp',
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
        $reqArgs = array(
            'timeout'     => 6,
            'redirection' => 3,
            'sslverify'   => true,
            'headers'     => array('User-Agent' => 'Mozilla/5.0 (compatible; PA-SINOVA-SIPP/3.2)'),
        );
        $resp = wp_remote_get($targetUrl, $reqArgs);
        if (is_wp_error($resp) && stripos($targetUrl, 'https://') === 0 && function_exists('pa_portal_find_system_ca_bundle')) {
            $sysCa = pa_portal_find_system_ca_bundle();
            if ($sysCa !== '') {
                $retryArgs                    = $reqArgs;
                $retryArgs['sslverify']       = true;
                $retryArgs['sslcertificates'] = $sysCa;
                $resp                         = wp_remote_get($targetUrl, $retryArgs);
            }
        }
        if (is_wp_error($resp)) {
            set_transient($errKey, 1, 5 * MINUTE_IN_SECONDS);
            if ($preferImportedNow) {
                return $formatImportedResult();
            }
            if ($hasPersisted) {
                $fallback = array(
                    'ok'         => true,
                    'source'     => 'live_sipp',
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
            if ($overrideUrl === '' && $sourceMode === 'auto' && $hasImported) {
                return $formatImportedResult();
            }
            return array('ok' => false, 'source' => 'live_sipp', 'url' => $targetUrl, 'items' => array(), 'fetched_at' => (function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d M Y H:i') : wp_date('d M Y H:i') . ' WIB'), 'pending' => false, 'error' => 'SIPP Web tidak dapat dijangkau sementara.');
        }

        $code   = (int) wp_remote_retrieve_response_code($resp);
        $body   = (string) wp_remote_retrieve_body($resp);
        $isWaf  = in_array($code, array(468, 403, 429, 503), true)
            || stripos($body, '/.safeline/') !== false
            || stripos($body, 'cf-challenge') !== false;
        $items  = ($code >= 200 && $code < 400 && !$isWaf) ? pa_sipp_list_perkara_parse_html($body, $baseUrl, 50) : array();
        $nowWib = function_exists('pa_sinova_format_now_local') ? pa_sinova_format_now_local('d M Y H:i') : (wp_date('d M Y H:i') . ' WIB');

        update_option('pa_sipp_lp_last_diag', array(
            'code' => $code,
            'waf'  => $isWaf,
            'at'   => $nowWib,
            'url'  => $targetUrl,
        ), false);

        if (!empty($items)) {
            delete_transient($errKey);
            $full = array(
                'ok'          => true,
                'source'      => 'live_sipp',
                'url'         => $targetUrl,
                'url_hash'    => $urlHash,
                'items'       => $items,
                'fetched_at'  => $nowWib,
                'timestamp'   => time(),
                'pending'     => false,
                'waf_blocked' => false,
                'http_code'   => $code,
                'error'       => '',
            );
            set_transient($cacheKey, $full, 15 * MINUTE_IN_SECONDS);
            update_option('pa_sipp_lp_persisted_v1', $full, false);
            $full['items'] = array_slice($items, 0, max(1, $limit));
            return $full;
        }

        set_transient($errKey, 1, 5 * MINUTE_IN_SECONDS);
        if ($preferImportedNow) {
            return $formatImportedResult();
        }
        if ($hasPersisted) {
            $fallback = array(
                'ok'          => true,
                'source'      => 'live_sipp',
                'url'         => $targetUrl,
                'items'       => array_slice((array) $persisted['items'], 0, max(1, $limit)),
                'fetched_at'  => (string) ($persisted['fetched_at'] ?? $nowWib),
                'pending'     => false,
                'stale'       => true,
                'waf_blocked' => $isWaf,
                'http_code'   => $code,
                'error'       => '',
            );
            return $fallback;
        }
        if ($overrideUrl === '' && $sourceMode === 'auto' && $hasImported) {
            return $formatImportedResult();
        }

        return array(
            'ok'          => false,
            'source'      => 'live_sipp',
            'url'         => $targetUrl,
            'items'       => array(),
            'fetched_at'  => $nowWib,
            'pending'     => false,
            'waf_blocked' => $isWaf,
            'http_code'   => $code,
            'error'       => $isWaf
                ? 'Akses otomatis server ke SIPP dibatasi proteksi keamanan WAF (HTTP ' . $code . ').'
                : 'Belum ada data perkara publik yang terbaca dari SIPP.',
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
            $lim  = ($lim >= 3 && $lim <= 200) ? $lim : 25;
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
        $fetchLimit   = max(100, $defaultLimit);
        $data         = pa_sipp_list_perkara_fetch((string) $a['url'], $fetchLimit, false);
        $items        = (array) ($data['items'] ?? array());
        $sippUrl      = (string) ($data['url'] ?? '');
        $uid          = 'pa-sipp-lp-' . wp_rand(1000, 9999);
        $needsHyd     = (empty($items) && !empty($data['pending']) && $sippUrl !== '' && trim((string) $a['url']) === '');
        $isLipaImport = (($data['source'] ?? '') === 'lipa1_import');
        $infoColLabel = ($isLipaImport && empty($data['has_pihak'])) ? 'Majelis / Info' : 'Para Pihak';
        $hasDetailCol = false;
        foreach ($items as $ckIt) {
            if (!empty($ckIt['detail_url'])) {
                $hasDetailCol = true;
                break;
            }
        }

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
                .pa-slp-live.is-lipa{background:#fefce8;border-color:#fde68a;color:#854d0e}
                .pa-slp-ext{display:inline-flex;align-items:center;gap:5px;padding:6px 13px;border-radius:8px;background:#056e4f;color:#fff !important;font-size:12px;font-weight:700;text-decoration:none !important;transition:background-color .15s}
                .pa-slp-ext:hover{background:#043927}
                .pa-slp-bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px 10px;margin-bottom:12px}
                .pa-slp-controls-left{display:flex;flex-wrap:wrap;align-items:center;gap:8px;flex:1 1 260px}
                .pa-slp-search{flex:1;min-width:190px;max-width:320px;padding:7px 11px;border:1px solid #cbd5e1;border-radius:8px;font-size:12.5px;background:#f8fafc;color:#0f172a}
                .pa-slp-search:focus{outline:none;border-color:#056e4f;background:#fff}
                .pa-slp-limit-wrap{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border:1px solid #cbd5e1;border-radius:8px;background:#f8fafc;color:#334155;font-size:12px;font-weight:700;white-space:nowrap}
                .pa-slp-limit{border:0;background:transparent;color:#043927;font-size:12px;font-weight:800;cursor:pointer;padding:2px 4px}
                .pa-slp-limit:focus{outline:none}
                .pa-slp-tick-btn{display:inline-flex;align-items:center;gap:4px;padding:6px 10px;border:1px solid #cbd5e1;border-radius:8px;background:#ecfdf5;color:#065f46;font-size:11.5px;font-weight:700;cursor:pointer;white-space:nowrap;transition:background-color 150ms ease,border-color 150ms ease,color 150ms ease,transform 140ms cubic-bezier(.23,1,.32,1)}
                .pa-slp-tick-btn:active{transform:scale(.97)}
                .pa-slp-tick-btn:hover{border-color:#056e4f}
                .pa-slp-tick-btn.is-paused{background:#f8fafc;color:#475569}
                .pa-slp-pills{display:flex;flex-wrap:wrap;gap:5px}
                .pa-slp-pill{padding:5px 10px;border-radius:999px;border:1px solid #cbd5e1;background:#fff;color:#334155;font-size:11.5px;font-weight:700;cursor:pointer;transition:background-color 150ms ease,border-color 150ms ease,color 150ms ease,transform 140ms cubic-bezier(.23,1,.32,1)}
                .pa-slp-pill:active{transform:scale(.97)}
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
                .pa-slp-detil{display:inline-flex;align-items:center;padding:4px 10px;border-radius:6px;border:1px solid #056e4f;color:#056e4f !important;font-size:11.5px;font-weight:700;text-decoration:none !important;white-space:nowrap;transition:background-color 140ms ease,border-color 140ms ease,color 140ms ease,transform 140ms cubic-bezier(.23,1,.32,1)}
                .pa-slp-detil:active{transform:scale(.97)}
                .pa-slp-detil:hover{background:#056e4f;color:#fff !important}
                .pa-slp-foot{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;margin-top:10px;font-size:11.5px;color:#64748b}
                .pa-slp-portal-card{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px 20px;padding:16px 18px;border:1px solid #d5e6dc;border-radius:12px;background:linear-gradient(180deg,#f6fbf8 0%,#edf6f1 100%)}
                .pa-slp-portal-info{flex:1 1 320px;min-width:0}
                .pa-slp-portal-info strong{display:block;font-size:14px;font-weight:800;color:#043927;margin-bottom:4px}
                .pa-slp-portal-info p{margin:0;font-size:12.8px;line-height:1.5;color:#475569}
                .pa-slp-portal-actions{display:flex;flex-wrap:wrap;align-items:center;gap:8px;flex:0 1 auto}
                .pa-slp-pbtn{display:inline-flex;align-items:center;gap:5px;padding:8px 13px;border-radius:9px;border:1px solid #cbd5e1;background:#fff;color:#043927 !important;font-size:12.2px;font-weight:700;text-decoration:none !important;white-space:nowrap;transition:background-color 150ms ease,border-color 150ms ease,transform 120ms cubic-bezier(.23,1,.32,1)}
                .pa-slp-pbtn:hover{background:#ecfdf5;border-color:#056e4f}
                .pa-slp-pbtn:active{transform:scale(.97)}
                .pa-slp-pbtn.is-primary{background:#056e4f;border-color:#056e4f;color:#fff !important}
                .pa-slp-pbtn.is-primary:hover{background:#043927;border-color:#043927}
                .pa-slp-admin-diag{margin-top:10px;padding:9px 12px;border-radius:9px;background:#fffbeb;border:1px solid #fcd34d;color:#78350f;font-size:12px;line-height:1.5}
                [data-pa-theme="dark"] .pa-slp-portal-card{background:#12241d;border-color:#264639}
                [data-pa-theme="dark"] .pa-slp-portal-info strong{color:#d1fae5}
                [data-pa-theme="dark"] .pa-slp-portal-info p{color:#cbd5e1}
                [data-pa-theme="dark"] .pa-slp-pbtn{background:#0d1c16;border-color:#2c5243;color:#e2e8f0 !important}
                [data-pa-theme="dark"] .pa-slp-pbtn.is-primary{background:#056e4f;border-color:#056e4f;color:#fff !important}
                [data-pa-theme="dark"] .pa-slp-admin-diag{background:#2d220a;border-color:#92400e;color:#fde68a}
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
                [data-pa-theme="dark"] .pa-slp-live.is-lipa{background:#3b2f10;border-color:#92400e;color:#fde68a}
                [data-pa-theme="dark"] .pa-slp-search,[data-pa-theme="dark"] .pa-slp-pill,[data-pa-theme="dark"] .pa-slp-limit-wrap{background:#132822;border-color:#1f3a31;color:#e2e8f0}
                [data-pa-theme="dark"] .pa-slp-tick-btn{background:#123428;border-color:#2c5243;color:#a7f3d0}
                [data-pa-theme="dark"] .pa-slp-tick-btn.is-paused{background:#132822;color:#94a3b8}
                [data-pa-theme="dark"] .pa-slp-limit{color:#a7f3d0}
                [data-pa-theme="dark"] .pa-slp-tbl td{color:#e2e8f0;border-color:#1f3a31}
                [data-pa-theme="dark"] .pa-slp-tbl tbody tr:nth-child(even){background:#132822}
                [data-pa-theme="dark"] .pa-slp-tbl tbody tr:hover{background:#1a352c}
                @media(max-width:680px){[data-pa-theme="dark"] .pa-slp-tbl tbody tr{background:#132822 !important;border-color:#264639}}
            </style>
        <?php endif; ?>

        <?php
        $slpHeading = trim((string) preg_replace('/\s*(?:\(\s*Live\s+SIPP\s*\)|(?:&|dan)?\s*Live\s+SIPP)\s*$/iu', '', (string) $a['title']));
        if ($slpHeading === '') {
            $slpHeading = (string) $a['title'];
        }
        $srcFmt     = (string) ($data['source_format'] ?? '');
        $badgeLabel = $isLipaImport
            ? ($srcFmt === 'lipa1' ? '● Data LIPA 1' : ($srcFmt === 'cetak_form' ? '● Daftar Perkara SIPP' : '● Impor Excel'))
            : '● Live SIPP';
        $footSource = $isLipaImport
            ? ('Sumber: ' . ($srcFmt === 'lipa1' ? 'Laporan Keadaan Perkara (LIPA 1)' : ($srcFmt === 'cetak_form' ? 'Daftar Perkara SIPP (Impor Resmi)' : 'Data Perkara Resmi Satker'))
                . (!empty($data['period']) ? (' · Periode ' . (string) $data['period']) : ''))
            : 'Sumber: Sistem Informasi Penelusuran Perkara (SIPP)';
        ?>
        <section class="pa-slp-wrap" id="<?php echo esc_attr($uid); ?>" data-slp-hydrate="<?php echo $needsHyd ? '1' : '0'; ?>" data-slp-default-limit="<?php echo (int) $defaultLimit; ?>" aria-label="<?php echo esc_attr($slpHeading); ?>">
            <div class="pa-slp-head">
                <div class="pa-slp-title-grp">
                    <h2 class="pa-slp-title"><?php echo esc_html($slpHeading); ?></h2>
                    <span class="pa-slp-live<?php echo $isLipaImport ? ' is-lipa' : ''; ?>"><?php echo esc_html($badgeLabel); ?></span>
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
                                <th><?php echo esc_html($infoColLabel); ?></th>
                                <th>Status Perkara</th>
                                <th>Lama</th>
                                <?php if ($hasDetailCol) : ?>
                                    <th style="text-align:right;">Tautan</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $rowIdx => $it) :
                                $stLow    = strtolower((string) ($it['status'] ?? ''));
                                $isDone   = !preg_match('/\bbelum\b/i', $stLow) && (bool) preg_match('/(minutasi|putus|dikabulkan|ditolak|selesai|cabut|gugur|verstek)/i', $stLow);
                                $isSidang = (!$isDone && (strpos($stLow, 'sidang') !== false || strpos($stLow, 'penetapan') !== false || strpos($stLow, 'pmh') !== false || strpos($stLow, 'phs') !== false));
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
                                    <td data-label="<?php echo esc_attr($infoColLabel); ?>"><span class="pa-slp-pihak"><?php echo esc_html($it['pihak']); ?></span></td>
                                    <td data-label="Status"><span class="pa-slp-status<?php echo esc_attr($stCls); ?>"><?php echo esc_html($it['status']); ?></span></td>
                                    <td data-label="Lama"><span class="pa-slp-lama"><?php echo esc_html($it['lama'] ?: '—'); ?></span></td>
                                    <?php if ($hasDetailCol) : ?>
                                        <td data-label="Tautan" style="text-align:right;">
                                            <?php if (!empty($it['detail_url'])) : ?>
                                                <a class="pa-slp-detil" href="<?php echo esc_url($it['detail_url']); ?>" target="_blank" rel="noopener noreferrer">Detil ↗</a>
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

                <div class="pa-slp-foot">
                    <span><?php echo esc_html($footSource . (!empty($data['fetched_at']) ? (' · Diperbarui ' . (string) $data['fetched_at']) : '')); ?></span>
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
            <?php else :
                $sippBase = $sippUrl !== '' ? rtrim((string) preg_replace('#/list_perkara/?$#i', '', $sippUrl), '/') : '';
                $diagOpt  = get_option('pa_sipp_lp_last_diag', array());
                $diagCode = (int) ($data['http_code'] ?? (is_array($diagOpt) ? ($diagOpt['code'] ?? 0) : 0));
                $diagWaf  = !empty($data['waf_blocked']) || (is_array($diagOpt) && !empty($diagOpt['waf']));
                $isAdmin  = function_exists('current_user_can') && current_user_can('manage_options');
            ?>
                <div class="pa-slp-empty-box">
                    <?php if ($sippBase !== '') : ?>
                        <div class="pa-slp-portal-card">
                            <div class="pa-slp-portal-info">
                                <strong>Akses Langsung Portal SIPP Resmi</strong>
                                <p>Data perkara publik terhubung langsung ke Sistem Informasi Penelusuran Perkara (SIPP) resmi satuan kerja. Gunakan pintasan berikut untuk menelusuri register perkara, jadwal sidang, dan statistik perkara real-time.</p>
                            </div>
                            <div class="pa-slp-portal-actions">
                                <a class="pa-slp-pbtn is-primary" href="<?php echo esc_url($sippUrl); ?>" target="_blank" rel="noopener noreferrer">Daftar Perkara Terbaru ↗</a>
                                <a class="pa-slp-pbtn" href="<?php echo esc_url($sippBase . '/list_jadwal_sidang'); ?>" target="_blank" rel="noopener noreferrer">Jadwal Sidang SIPP ↗</a>
                                <a class="pa-slp-pbtn" href="<?php echo esc_url($sippBase . '/statistik_perkara'); ?>" target="_blank" rel="noopener noreferrer">Statistik Perkara SIPP ↗</a>
                            </div>
                        </div>
                        <?php if ($isAdmin && $diagWaf) : ?>
                            <div class="pa-slp-admin-diag">
                                <strong>Catatan Admin:</strong> Server SIPP mengembalikan <strong>Firewall Anti-Bot (HTTP <?php echo (int) $diagCode; ?> / SafeLine WAF)</strong> untuk pengambilan otomatis server-ke-server. Untuk menampilkan tabel langsung di beranda, silakan: (1) masukkan IP server web ke <em>allowlist</em> SafeLine WAF untuk jalur <code>/list_perkara</code>, atau (2) unggah berkas <strong>Cetak Excel LIPA 1 (.xls)</strong> pada <strong>SINOVA Hub → Data Operasional</strong>.
                            </div>
                        <?php endif; ?>
                    <?php else : ?>
                        <div style="margin:0;padding:12px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;color:#475569;">
                            <span class="pa-slp-empty-msg"><?php echo esc_html((string) ($data['error'] ?: 'Data perkara belum tersedia.')); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if ($needsHyd) : ?>
                    <script<?php echo $nonceAttr; ?>>
                    (function(){
                        var root = document.getElementById(<?php echo wp_json_encode($uid); ?>);
                        if (!root || !window.fetch) return;
                        var restUrl = <?php echo wp_json_encode(add_query_arg('limit', (int) $defaultLimit, rest_url('pa-portal/v1/sipp-perkara'))); ?>;
                        fetch(restUrl, { credentials: 'same-origin' }).then(function(r){ return r.ok ? r.json() : null; }).then(function(d){
                            if (!d || !Array.isArray(d.items) || !d.items.length) return;
                            var box = root.querySelector('.pa-slp-empty-box');
                            if (!box) return;
                            var infoLbl = (d.source === 'lipa1_import' && !d.has_pihak) ? 'Majelis / Ket.' : 'Para Pihak';
                            var hasDet = d.items.some(function(x){ return Boolean(x && x.detail_url && /^https?:\/\//i.test(x.detail_url)); });
                            var cols = ['Nomor Perkara', 'Klasifikasi', infoLbl, 'Status Perkara', 'Lama'];
                            if (hasDet) cols.push('Tautan');
                            var wrap = document.createElement('div');
                            wrap.className = 'pa-slp-tbl-wrap';
                            var tbl = document.createElement('table');
                            tbl.className = 'pa-slp-tbl';
                            var thead = document.createElement('thead');
                            var htr = document.createElement('tr');
                            cols.forEach(function(lbl, i){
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
                                var td3 = document.createElement('td'); td3.setAttribute('data-label', infoLbl);
                                var spP = document.createElement('span'); spP.className = 'pa-slp-pihak'; spP.textContent = it.pihak || '';
                                td3.appendChild(spP);
                                var td4 = document.createElement('td'); td4.setAttribute('data-label', 'Status');
                                var stRaw = String(it.status || '');
                                var isDone = !/\bbelum\b/i.test(stRaw) && /(minutasi|putus|dikabulkan|ditolak|selesai|cabut|gugur|verstek)/i.test(stRaw);
                                var isSid = !isDone && /(sidang|penetapan|pmh|phs)/i.test(stRaw);
                                var spS = document.createElement('span'); spS.className = 'pa-slp-status' + (isDone ? ' is-done' : (isSid ? ' is-sidang' : '')); spS.textContent = stRaw;
                                td4.appendChild(spS);
                                var td5 = document.createElement('td'); td5.setAttribute('data-label', 'Lama');
                                var spL = document.createElement('span'); spL.className = 'pa-slp-lama'; spL.textContent = it.lama || '—';
                                td5.appendChild(spL);
                                tr.appendChild(td1); tr.appendChild(td2); tr.appendChild(td3); tr.appendChild(td4); tr.appendChild(td5);
                                if (hasDet) {
                                    var td6 = document.createElement('td'); td6.setAttribute('data-label', 'Tautan'); td6.style.textAlign = 'right';
                                    if (it.detail_url && /^https?:\/\//i.test(it.detail_url)) {
                                        var a = document.createElement('a'); a.className = 'pa-slp-detil'; a.href = it.detail_url; a.target = '_blank'; a.rel = 'noopener noreferrer'; a.textContent = 'Detil ↗';
                                        td6.appendChild(a);
                                    } else {
                                        td6.textContent = '—';
                                    }
                                    tr.appendChild(td6);
                                }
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
