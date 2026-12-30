(function () {
  'use strict';

  var toastTimer = null;

  function showToast(message) {
    var toast = document.getElementById('toast');
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('is-visible');
    if (toastTimer) {
      window.clearTimeout(toastTimer);
    }
    toastTimer = window.setTimeout(function () {
      toast.classList.remove('is-visible');
    }, 3200);
  }

  function applyTheme(theme) {
    var root = document.documentElement;
    var isDark = theme === 'dark';
    root.dataset.theme = isDark ? 'dark' : 'light';
    var btn = document.getElementById('theme-toggle');
    if (btn) {
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
      var lbl = btn.querySelector('[data-theme-label]');
      if (lbl) {
        lbl.textContent = isDark ? 'Terang' : 'Gelap';
      }
    }
  }

  function initTheme() {
    var saved = null;
    try {
      saved = window.localStorage.getItem('sinova_theme');
    } catch (e) {
      saved = null;
    }
    var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    applyTheme(saved || (prefersDark ? 'dark' : 'light'));

    var btn = document.getElementById('theme-toggle');
    if (!btn) return;
    btn.addEventListener('click', function () {
      var next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
      applyTheme(next);
      try {
        window.localStorage.setItem('sinova_theme', next);
      } catch (e) {
        // Ignore storage restrictions
      }
    });
  }

  function initDrawer() {
    var openBtn = document.getElementById('nav-toggle');
    var drawer = document.getElementById('mobile-drawer');
    var closeBtn = document.getElementById('drawer-close');
    if (!openBtn || !drawer || !closeBtn) return;

    function setOpen(open) {
      if (open) {
        drawer.removeAttribute('hidden');
        openBtn.setAttribute('aria-expanded', 'true');
        closeBtn.focus();
      } else {
        drawer.setAttribute('hidden', '');
        openBtn.setAttribute('aria-expanded', 'false');
      }
    }

    openBtn.addEventListener('click', function () {
      setOpen(true);
    });
    closeBtn.addEventListener('click', function () {
      setOpen(false);
      openBtn.focus();
    });
    drawer.addEventListener('click', function (ev) {
      if (ev.target === drawer || (ev.target && ev.target.closest('a'))) {
        setOpen(false);
      }
    });
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && !drawer.hasAttribute('hidden')) {
        setOpen(false);
        openBtn.focus();
      }
    });
  }

  function initPreviewSwitch() {
    var viewport = document.getElementById('hero-preview-viewport');
    var btnDesktop = document.getElementById('preview-btn-desktop');
    var btnMobile = document.getElementById('preview-btn-mobile');
    var btnToneLight = document.getElementById('preview-tone-light');
    var btnToneDark = document.getElementById('preview-tone-dark');
    if (!viewport || !btnDesktop || !btnMobile) return;

    function setMode(mode) {
      var isMobile = mode === 'mobile';
      viewport.classList.toggle('is-mobile', isMobile);
      viewport.classList.toggle('is-desktop', !isMobile);
      btnDesktop.setAttribute('aria-pressed', isMobile ? 'false' : 'true');
      btnMobile.setAttribute('aria-pressed', isMobile ? 'true' : 'false');
    }

    function setTone(dark) {
      viewport.classList.toggle('is-preview-dark', !!dark);
      if (btnToneLight) btnToneLight.setAttribute('aria-pressed', dark ? 'false' : 'true');
      if (btnToneDark) btnToneDark.setAttribute('aria-pressed', dark ? 'true' : 'false');
    }

    btnDesktop.addEventListener('click', function () { setMode('desktop'); });
    btnMobile.addEventListener('click', function () { setMode('mobile'); });
    if (btnToneLight) btnToneLight.addEventListener('click', function () { setTone(false); });
    if (btnToneDark) btnToneDark.addEventListener('click', function () { setTone(true); });

    var presetBtns = document.querySelectorAll('[data-preset-pick]');
    var urlEl = document.getElementById('preview-preset-url');
    var navPill = document.getElementById('m-nav-pill');
    var kickerEl = document.getElementById('m-hero-kicker');
    var titleEl = document.getElementById('m-hero-title');
    var subEl = document.getElementById('m-hero-sub');
    var z1TitleEl = document.getElementById('m-z1-title');
    var z1c1 = document.getElementById('m-z1-c1');
    var z1c2 = document.getElementById('m-z1-c2');
    var z2TitleEl = document.getElementById('m-z2-title');
    var badgeEl = document.getElementById('m-preset-badge');

    var fullDemoEl = document.getElementById('preview-open-full-demo');

    var PRESET_META = {
      altair: {
        url: 'pa-contoh.go.id · Opsi A Altair',
        pill: 'Navbar Klasik Zamrud-Emas',
        kicker: 'Opsi A · Altair · Minimalis Publik',
        title: 'The Judicial Registry — Portal Formal',
        sub: 'Sambutan PTSP di Atas Berita · Pimpinan Kompak + YouTube',
        z1Title: 'Layanan Cepat & The Judicial Registry',
        z1c1: 'The Judicial Registry',
        z1c2: 'Live SIPP 5 Baris',
        z2Title: 'Pimpinan & Kabar Satker',
        badge: 'Style: Altair →'
      },
      baham: {
        url: 'pa-contoh.go.id · Opsi B Baham',
        pill: 'Navbar Klasik Zamrud-Oranye',
        kicker: 'Opsi B · Baham · Bento Produktif',
        title: 'Ledger Layanan 01–08 & Live PTSP',
        sub: 'Kontras #056e4f + #ff9900 · Pimpinan & YouTube Sejajar',
        z1Title: 'Civic Ledger Nomor 01–08',
        z1c1: 'Ledger Nomor 01–08',
        z1c2: 'Statistik Perkara',
        z2Title: 'Pimpinan & Kanal Berita',
        badge: 'Style: Baham →'
      },
      canopus: {
        url: 'pa-contoh.go.id · Opsi C Canopus',
        pill: 'Logo Tengah · Khusus Canopus',
        kicker: 'Opsi C · Canopus · Editorial Slider',
        title: 'Slider Editorial & Band Zamrud Layanan',
        sub: 'Sambutan PTSP di Atas Berita · Coverflow 3D + YouTube Playlist',
        z1Title: 'Layanan Cepat & Live PTSP',
        z1c1: 'Band Zamrud Canopus',
        z1c2: 'Live SIPP 5 Baris',
        z2Title: 'Coverflow Pimpinan + YouTube',
        badge: 'Style: Canopus →'
      },
      elnath: {
        url: 'pa-contoh.go.id · Opsi E Elnath',
        pill: 'Header Satu Baris + Mega-Menu Zamrud',
        kicker: 'Opsi E · Elnath · Satu Baris Eksekutif',
        title: 'Identitas Kiri & Rel Navigasi Satu Baris + Kalender Kegiatan',
        sub: '8 Kartu Clean Civic · Feed Jadwal · Mega-Menu Zamrud Lebar Penuh',
        z1Title: '8 Kartu Clean Civic + Kalender Satker',
        z1c1: 'Header Satu Baris',
        z1c2: 'Kalender & Live SIPP',
        z2Title: 'Mega-Menu & Statistik',
        badge: 'Gaya: Elnath ✓'
      },
      fomalhaut: {
        url: 'pa-contoh.go.id · Opsi F Fomalhaut',
        pill: 'Panorama HUD + Rel Garis Bercahaya',
        kicker: 'Opsi F · Fomalhaut · Baru v3.3.8',
        title: 'Banner Gambar Panorama, Dock Mengambang & Statistik 3D/Radial',
        sub: 'Rel arsitektural ganda bercahaya · Pembatas garis-putus kembar · Grafik perkara interaktif',
        z1Title: 'Floating Dock + Panggung Statistik Hidup',
        z1c1: '3D Isometric + Radial SVG',
        z1c2: 'Sparkline & Wave Bars',
        z2Title: 'Rel Garis Ganda & Survei',
        badge: 'Baru v3.3.8: Fomalhaut ✓'
      },
      sirius: {
        url: 'pa-contoh.go.id · Sirius Edisi Spesial',
        pill: 'Navbar Putih Rata Kiri (Dark Mode Hijau)',
        kicker: 'Sirius ★ Edisi Spesial · Putih Adaptif',
        title: 'Bar Menu Putih Rata Kiri, 8 Kartu Dwi-Warna & Feed Jadwal',
        sub: 'Otomatis hijau zamrud saat Dark Mode · Termasuk EAC & SIWAS + Statistik Perkara Modern',
        z1Title: '8 Kartu Clean Civic + Feed Jadwal',
        z1c1: 'Clean Civic (EAC & SIWAS)',
        z1c2: 'Feed Jadwal Beranimasi',
        z2Title: 'Keadaan Perkara & Explore',
        badge: 'Spesial: Sirius ✓'
      },
      custom: {
        url: 'pa-contoh.go.id · Custom Satker',
        pill: 'Warna & Susunan Bebas Diubah',
        kicker: 'Custom Satker · Tahan Update',
        title: 'Tata Letak & Palet Warna Pilihan Satuan Kerja',
        sub: 'Tersimpan permanen sebagai snapshot JSON — tidak pernah tertimpa saat plugin diperbarui',
        z1Title: 'Blok Grid 12-Kolom Pilihan Admin',
        z1c1: 'Palet Warna Kustom',
        z1c2: 'Transparansi Hero',
        z2Title: 'Snapshot Tahan Update',
        badge: 'Style: Custom ✓'
      }
    };

    function applyPreset(key) {
      if (key === 'deneb') key = 'sirius';
      if (key === 'vega') key = 'elnath';
      var m = PRESET_META[key] || PRESET_META.sirius;
      viewport.setAttribute('data-preset', key);
      presetBtns.forEach(function (b) {
        b.setAttribute('aria-pressed', b.getAttribute('data-preset-pick') === key ? 'true' : 'false');
      });
      if (urlEl) urlEl.textContent = m.url;
      if (navPill) navPill.textContent = m.pill;
      if (kickerEl) kickerEl.textContent = m.kicker;
      if (titleEl) titleEl.textContent = m.title;
      if (subEl) subEl.textContent = m.sub;
      if (z1TitleEl) z1TitleEl.textContent = m.z1Title;
      if (z1c1) z1c1.textContent = m.z1c1;
      if (z1c2) z1c2.textContent = m.z1c2;
      if (z2TitleEl) z2TitleEl.textContent = m.z2Title;
      if (badgeEl) badgeEl.textContent = m.badge;
      if (fullDemoEl) fullDemoEl.setAttribute('href', './demo.html?preset=' + encodeURIComponent(key));
    }

    presetBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        applyPreset(btn.getAttribute('data-preset-pick') || 'sirius');
      });
    });

    // Custom Satker instant color swatch demo
    var swatchBtns = document.querySelectorAll('[data-custom-swatch]');
    swatchBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var accent = btn.getAttribute('data-custom-swatch') || 'emerald';
        viewport.setAttribute('data-custom-accent', accent);
        swatchBtns.forEach(function (b) {
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
      });
    });

    // Sirius Edisi Spesial & Elnath schedule feed interactive ticker & Pause toggle
    var feedBtn = document.getElementById('m-feed-pause-btn');
    var feedRows = document.getElementById('m-feed-rows');
    var FEED_SETS = [
      [
        { no: '371/Pdt.P/2026', badge: 'Dispensasi', agenda: 'Sidang Pertama', room: 'Ruang 1' },
        { no: '594/Pdt.G/2026', badge: 'Cerai Talak', agenda: 'Pembuktian', room: 'Ruang 2' },
        { no: '612/Pdt.G/2026', badge: 'Cerai Gugat', agenda: 'Mediasi', room: 'Mediasi' }
      ],
      [
        { no: '369/Pdt.P/2026', badge: 'Isbat Nikah', agenda: 'Pembacaan Penetapan', room: 'Ruang 1' },
        { no: '601/Pdt.G/2026', badge: 'Kewarisan', agenda: 'Replik / Duplik', room: 'Ruang 1' },
        { no: '618/Pdt.G/2026', badge: 'Hadhanah', agenda: 'Putusan Akhir', room: 'Ruang 2' }
      ]
    ];
    var feedPaused = false;
    var feedTickIdx = 0;
    function renderFeedRows(items) {
      if (!feedRows) return;
      while (feedRows.firstChild) feedRows.removeChild(feedRows.firstChild);
      items.forEach(function (it) {
        var row = document.createElement('div');
        row.className = 'm-feed-row';
        var b = document.createElement('span');
        b.className = 'm-feed-badge';
        b.textContent = it.badge;
        var txt = document.createElement('span');
        txt.textContent = it.no + ' · ' + it.agenda;
        var rm = document.createElement('span');
        rm.className = 'm-feed-room';
        rm.textContent = it.room;
        row.appendChild(b);
        row.appendChild(txt);
        row.appendChild(rm);
        feedRows.appendChild(row);
      });
    }
    if (feedBtn && feedRows) {
      renderFeedRows(FEED_SETS[0]);
      feedBtn.addEventListener('click', function () {
        feedPaused = !feedPaused;
        feedBtn.setAttribute('aria-pressed', feedPaused ? 'true' : 'false');
        feedBtn.textContent = feedPaused ? 'Lanjut ▶' : 'Jeda ❚❚';
      });
      var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (!prefersReduced) {
        window.setInterval(function () {
          var curP = viewport.getAttribute('data-preset');
          if (feedPaused || (curP !== 'sirius' && curP !== 'elnath')) return;
          feedTickIdx = (feedTickIdx + 1) % FEED_SETS.length;
          renderFeedRows(FEED_SETS[feedTickIdx]);
        }, 3800);
      }
    }

    applyPreset(viewport.getAttribute('data-preset') || 'sirius');
  }

  function initV32Showcase() {
    // 1. Statistik Perkara interactive year toggle + SVG chart (pure createElementNS DOM)
    var YEAR_DATA = {
      '2026': {
        sisaLalu: '57', masuk: '1.047', putus: '1.019', ecourt: '1.047', ecourtPct: '100,0%', sisa: '85', ratioPct: '92,3%',
        months: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov'],
        mMasuk: [105, 62, 139, 98, 92, 102, 121, 118, 124, 96, 68],
        mPutus: [54, 65, 95, 89, 89, 116, 117, 113, 114, 105, 98],
        mSisa:  [108, 105, 68, 111, 120, 124, 107, 109, 114, 124, 85]
      },
      '2025': {
        sisaLalu: '42', masuk: '1.180', putus: '1.165', ecourt: '1.124', ecourtPct: '95,3%', sisa: '57', ratioPct: '95,3%',
        months: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'],
        mMasuk: [98, 88, 102, 110, 95, 104, 108, 99, 92, 101, 96, 87],
        mPutus: [76, 84, 98, 104, 96, 101, 112, 102, 95, 98, 101, 102],
        mSisa:  [64, 68, 72, 78, 77, 80, 76, 73, 70, 73, 68, 57]
      }
    };

    function renderStatChart(d) {
      var svg = document.getElementById('demo-stat-svg');
      if (!svg) return;
      while (svg.firstChild) svg.removeChild(svg.firstChild);
      var ns = 'http://www.w3.org/2000/svg';
      var n = d.months.length;
      var w = 680;
      var h = 210;
      var padL = 36;
      var padR = 16;
      var padT = 16;
      var padB = 30;
      var plotW = w - padL - padR;
      var plotH = h - padT - padB;
      var maxV = 150;
      svg.setAttribute('viewBox', '0 0 ' + w + ' ' + h);

      [0, 50, 100, 150].forEach(function (tick) {
        var y = padT + plotH - (tick / maxV) * plotH;
        var ln = document.createElementNS(ns, 'line');
        ln.setAttribute('x1', String(padL));
        ln.setAttribute('x2', String(w - padR));
        ln.setAttribute('y1', String(y));
        ln.setAttribute('y2', String(y));
        ln.setAttribute('stroke', 'rgba(100,116,139,0.22)');
        svg.appendChild(ln);
        var tx = document.createElementNS(ns, 'text');
        tx.setAttribute('x', String(padL - 6));
        tx.setAttribute('y', String(y + 4));
        tx.setAttribute('text-anchor', 'end');
        tx.setAttribute('font-size', '10');
        tx.setAttribute('fill', '#64748b');
        tx.textContent = String(tick);
        svg.appendChild(tx);
      });

      var pts = [];
      var grpW = plotW / n;
      var barW = Math.max(8, Math.min(14, grpW * 0.25));
      d.months.forEach(function (lbl, i) {
        var cx = padL + grpW * i + grpW * 0.5;
        var yM = padT + plotH - (d.mMasuk[i] / maxV) * plotH;
        var yP = padT + plotH - (d.mPutus[i] / maxV) * plotH;
        var yS = padT + plotH - (d.mSisa[i] / maxV) * plotH;

        var r1 = document.createElementNS(ns, 'rect');
        r1.setAttribute('x', String(cx - barW - 2));
        r1.setAttribute('y', String(yM));
        r1.setAttribute('width', String(barW));
        r1.setAttribute('height', String(padT + plotH - yM));
        r1.setAttribute('rx', '3');
        r1.setAttribute('fill', '#056e4f');
        svg.appendChild(r1);

        var r2 = document.createElementNS(ns, 'rect');
        r2.setAttribute('x', String(cx + 2));
        r2.setAttribute('y', String(yP));
        r2.setAttribute('width', String(barW));
        r2.setAttribute('height', String(padT + plotH - yP));
        r2.setAttribute('rx', '3');
        r2.setAttribute('fill', '#d97706');
        svg.appendChild(r2);

        pts.push(cx.toFixed(1) + ',' + yS.toFixed(1));

        var mx = document.createElementNS(ns, 'text');
        mx.setAttribute('x', String(cx));
        mx.setAttribute('y', String(h - 8));
        mx.setAttribute('text-anchor', 'middle');
        mx.setAttribute('font-size', '10.5');
        mx.setAttribute('fill', '#475569');
        mx.textContent = lbl;
        svg.appendChild(mx);
      });

      var pl = document.createElementNS(ns, 'polyline');
      pl.setAttribute('fill', 'none');
      pl.setAttribute('stroke', '#dc2626');
      pl.setAttribute('stroke-width', '2.4');
      pl.setAttribute('points', pts.join(' '));
      svg.appendChild(pl);

      pts.forEach(function (pt) {
        var xy = pt.split(',');
        var dot = document.createElementNS(ns, 'circle');
        dot.setAttribute('cx', xy[0]);
        dot.setAttribute('cy', xy[1]);
        dot.setAttribute('r', '3.5');
        dot.setAttribute('fill', '#ffffff');
        dot.setAttribute('stroke', '#dc2626');
        dot.setAttribute('stroke-width', '2');
        svg.appendChild(dot);
      });
    }

    var statBtns = document.querySelectorAll('[data-stat-year]');
    function setStatYear(yr) {
      var d = YEAR_DATA[yr] || YEAR_DATA['2026'];
      statBtns.forEach(function (b) {
        b.setAttribute('aria-pressed', b.getAttribute('data-stat-year') === yr ? 'true' : 'false');
      });
      var map = {
        'stat-sisa-lalu': d.sisaLalu,
        'stat-masuk': d.masuk,
        'stat-putus': d.putus,
        'stat-ecourt': d.ecourt,
        'stat-ecourt-sub': d.ecourtPct + ' e-Court',
        'stat-sisa': d.sisa,
        'stat-ratio-txt': d.ratioPct,
        'stat-ecourt-txt': d.ecourtPct
      };
      Object.keys(map).forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.textContent = map[id];
      });
      var barRatio = document.getElementById('stat-ratio-bar');
      var barEcourt = document.getElementById('stat-ecourt-bar');
      if (barRatio) barRatio.style.width = d.ratioPct.replace(',', '.');
      if (barEcourt) barEcourt.style.width = d.ecourtPct.replace(',', '.');
      renderStatChart(d);
    }
    if (statBtns.length) {
      statBtns.forEach(function (b) {
        b.addEventListener('click', function () { setStatYear(b.getAttribute('data-stat-year') || '2026'); });
      });
      setStatYear('2026');
    }

    // 2. Folder Explorer search + area filter
    var expSearch = document.getElementById('demo-exp-search');
    var expAreaBtns = document.querySelectorAll('[data-exp-area]');
    var expRows = document.querySelectorAll('.exp-row');
    var activeArea = 'all';
    function filterExplorer() {
      var q = expSearch ? expSearch.value.trim().toLowerCase() : '';
      expRows.forEach(function (row) {
        var area = row.getAttribute('data-area') || '';
        var txt = (row.textContent || '').toLowerCase();
        var matchArea = activeArea === 'all' || area === activeArea;
        var matchSearch = !q || txt.indexOf(q) !== -1;
        if (matchArea && matchSearch) row.removeAttribute('hidden');
        else row.setAttribute('hidden', '');
      });
    }
    expAreaBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        activeArea = btn.getAttribute('data-exp-area') || 'all';
        expAreaBtns.forEach(function (b) {
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
        filterExplorer();
      });
    });
    if (expSearch) expSearch.addEventListener('input', filterExplorer);

    // 3. SIMTEPA Struktur vs Statistik toggle
    var simModeBtns = document.querySelectorAll('[data-sim-mode]');
    var simTreePanel = document.getElementById('sim-panel-tree');
    var simStatPanel = document.getElementById('sim-panel-stats');
    simModeBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var mode = btn.getAttribute('data-sim-mode') || 'tree';
        simModeBtns.forEach(function (b) {
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
        if (simTreePanel && simStatPanel) {
          if (mode === 'tree') {
            simTreePanel.removeAttribute('hidden');
            simStatPanel.setAttribute('hidden', '');
          } else {
            simStatPanel.removeAttribute('hidden');
            simTreePanel.setAttribute('hidden', '');
          }
        }
      });
    });
  }

  function initTabGroups() {
    var groups = document.querySelectorAll('[data-tabs]');
    groups.forEach(function (group) {
      var tabs = Array.prototype.slice.call(group.querySelectorAll('[role="tab"]'));
      var panels = Array.prototype.slice.call(group.querySelectorAll('[role="tabpanel"]'));
      if (!tabs.length || !panels.length) return;

      function activate(tab, shouldFocus) {
        var targetId = tab.getAttribute('aria-controls');
        tabs.forEach(function (t) {
          var active = t === tab;
          t.setAttribute('aria-selected', active ? 'true' : 'false');
          t.setAttribute('tabindex', active ? '0' : '-1');
        });
        panels.forEach(function (p) {
          if (p.id === targetId) {
            p.removeAttribute('hidden');
          } else {
            p.setAttribute('hidden', '');
          }
        });
        if (shouldFocus) {
          tab.focus();
        }
      }

      tabs.forEach(function (tab, idx) {
        tab.addEventListener('click', function () {
          activate(tab, false);
        });
        tab.addEventListener('keydown', function (ev) {
          var nextIdx = idx;
          if (ev.key === 'ArrowRight') nextIdx = (idx + 1) % tabs.length;
          else if (ev.key === 'ArrowLeft') nextIdx = (idx - 1 + tabs.length) % tabs.length;
          else if (ev.key === 'Home') nextIdx = 0;
          else if (ev.key === 'End') nextIdx = tabs.length - 1;
          else return;
          ev.preventDefault();
          activate(tabs[nextIdx], true);
        });
      });
    });
  }

  function initCopyButtons() {
    var buttons = document.querySelectorAll('[data-copy-text]');
    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var text = btn.getAttribute('data-copy-text') || '';
        if (!text) return;
        var okMsg = btn.getAttribute('data-copy-feedback') || 'Teks berhasil disalin ke papan klip.';
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).then(function () {
            showToast(okMsg);
          }).catch(function () {
            fallbackCopy(text, okMsg);
          });
        } else {
          fallbackCopy(text, okMsg);
        }
      });
    });
  }

  function fallbackCopy(text, okMsg) {
    var area = document.createElement('textarea');
    area.value = text;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.left = '-9999px';
    document.body.appendChild(area);
    area.select();
    try {
      document.execCommand('copy');
      showToast(okMsg);
    } catch (e) {
      showToast('Gagal menyalin otomatis. Salin manual dari daftar langkah.');
    }
    document.body.removeChild(area);
  }

  function syncVersionMetadata() {
    if (!window.fetch) return;
    window.fetch('./version.json', { cache: 'no-store' })
      .then(function (res) {
        return res.ok ? res.json() : null;
      })
      .then(function (data) {
        if (!data || typeof data !== 'object') return;
        var ver = typeof data.version === 'string' ? data.version.trim() : '';
        var codename = typeof data.codename === 'string' ? data.codename.trim() : '';
        var build = typeof data.build === 'string' ? data.build.trim() : '';
        var released = typeof data.released_at === 'string' ? data.released_at.trim() : '';
        var dl = typeof data.download_url === 'string' ? data.download_url.trim() : '';

        if (ver) {
          document.querySelectorAll('[data-sinova-version]').forEach(function (el) {
            el.textContent = el.getAttribute('data-prefix-v') === 'true' ? ('v' + ver) : ver;
          });
        }
        if (codename) {
          document.querySelectorAll('[data-sinova-codename]').forEach(function (el) {
            el.textContent = codename;
          });
        }
        if (build) {
          document.querySelectorAll('[data-sinova-build]').forEach(function (el) {
            el.textContent = build;
          });
        }
        if (released) {
          document.querySelectorAll('[data-sinova-released]').forEach(function (el) {
            el.textContent = released;
          });
        }
        if (dl && /^https:\/\/github\.com\/kang-devlp\//.test(dl)) {
          document.querySelectorAll('[data-sinova-download]').forEach(function (el) {
            el.setAttribute('href', dl);
          });
        }
      })
      .catch(function () {
        // Static HTML defaults remain intact when version.json is absent
      });
  }

  function initReveal() {
    var nodes = document.querySelectorAll('.reveal');
    if (!nodes.length) return;
    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduced || !('IntersectionObserver' in window)) {
      nodes.forEach(function (el) { el.classList.add('is-visible'); });
      return;
    }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08 });
    nodes.forEach(function (el) { io.observe(el); });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initTheme();
    initDrawer();
    initPreviewSwitch();
    initV32Showcase();
    initTabGroups();
    initCopyButtons();
    syncVersionMetadata();
    initReveal();
  });
})();
