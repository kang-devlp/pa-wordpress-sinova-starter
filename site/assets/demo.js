(function () {
  'use strict';

  var PRESETS = {
    altair: {
      label: 'Opsi A · Altair (Klasik Ringkas)',
      hdr: 'emerald',
      hdrLabel: 'Hijau Zamrud Klasik',
      nav: 'classic',
      hero: 'classic',
      svc: 'cards',
      svcLabel: 'Kartu 4 Kolom Standar',
      sched: 'classic',
      sippStrip: false,
      cfMode: 'single',
      accent: 'emerald'
    },
    baham: {
      label: 'Opsi B · Baham (Modern Institusional)',
      hdr: 'emerald',
      hdrLabel: 'Hijau Zamrud Institusional',
      nav: 'classic',
      hero: 'split',
      svc: 'judicial_registry',
      svcLabel: 'The Judicial Registry (01–08)',
      sched: 'classic',
      sippStrip: true,
      cfMode: 'coverflow',
      accent: 'emerald'
    },
    canopus: {
      label: 'Opsi C · Canopus (Editorial Zamrud Premium)',
      hdr: 'emerald',
      hdrLabel: 'Navbar Logo Tengah + Aksentuasi Oranye',
      nav: 'ma_centered',
      hero: 'editorial_slider',
      svc: 'emerald_band',
      svcLabel: 'Band Zamrud Kontras Tinggi',
      sched: 'classic',
      sippStrip: true,
      cfMode: 'coverflow',
      accent: 'orange'
    },
    elnath: {
      label: 'Opsi E · Elnath (Header Satu Baris Eksekutif & Mega-Menu)',
      hdr: 'white_auto_dark',
      hdrLabel: 'Satu Baris Terpadu + Aksen Oranye (Adaptif Dark Mode)',
      nav: 'inline_bar',
      hero: 'split',
      svc: 'clean_civic',
      svcLabel: '8 Kartu Clean Civic (termasuk EAC & SIWAS)',
      sched: 'clean_feed',
      sippStrip: true,
      cfMode: 'coverflow',
      accent: 'orange'
    },
    fomalhaut: {
      label: 'Opsi F · Fomalhaut (Panorama, Garis Elegan & Statistik 3D/Radial)',
      hdr: 'white_auto_dark',
      hdrLabel: 'Putih Adaptif + Rel Garis Ganda Bercahaya',
      nav: 'clean_flat',
      hero: 'panorama_dock',
      svc: 'floating_dock',
      svcLabel: 'Dock Kartu Mengambang Kaki Hero (8 Kartu)',
      sched: 'kinetic_deck',
      sippStrip: false,
      cfMode: 'coverflow',
      accent: 'emerald'
    },
    sirius: {
      label: 'Sirius ★ Edisi Spesial (Putih Bersih Presisi Tengah & Adaptif Dark Mode)',
      hdr: 'white_auto_dark',
      hdrLabel: 'Putih Bersih Rata Kiri (Gelap Otomatis di Dark Mode)',
      nav: 'clean_flat',
      hero: 'editorial_slider',
      svc: 'clean_civic',
      svcLabel: '8 Kartu Clean Civic (termasuk EAC & SIWAS)',
      sched: 'clean_feed',
      sippStrip: false,
      cfMode: 'coverflow',
      accent: 'emerald'
    },
    custom: {
      label: 'Custom Satker (Uji Palet & Susunan Sendiri)',
      hdr: 'white_auto_dark',
      hdrLabel: 'Kustom Pilihan Admin Satker',
      nav: 'clean_flat',
      hero: 'editorial_slider',
      svc: 'clean_civic',
      svcLabel: 'Clean Civic (Kustom)',
      sched: 'clean_feed',
      sippStrip: true,
      cfMode: 'coverflow',
      accent: 'emerald'
    }
  };

  var HERO_SLIDES = [
    {
      kicker: 'PELAYANAN PERADILAN CEPAT, SEDERHANA & BIAYA RINGAN',
      title: 'Portal Resmi Pengadilan Agama Contoh',
      sub: 'Akses langsung informasi jadwal sidang, pendaftaran perkara e-Court, direktori putusan, dan keterbukaan informasi publik dalam satu portal ringan.'
    },
    {
      kicker: 'AKSES KEADILAN INKLUSIF',
      title: 'Layanan Ramah Kelompok Rentan & Disabilitas',
      sub: 'Menyediakan sarana aksesibel, antrean prioritas PTSP, pendampingan juru bahasa, serta layanan bantuan hukum cuma-cuma (Prodeo & Posbakum).'
    },
    {
      kicker: 'AKUNTABILITAS & ZONA INTEGRITAS',
      title: 'Transparansi DIPA, LIPA 1–18 & Dokumen KIP',
      sub: 'Seluruh dokumen kinerja, anggaran, dan pemenuhan 6 area Zona Integritas WBK/WBBM tertata rapi di Explorer Dokumen tanpa plugin berat.'
    }
  ];

  var SERVICES = [
    { title: 'Statistik Perkara', desc: 'Grafik keadaan perkara', key: 'chart' },
    { title: 'Penelusuran Perkara', desc: 'Cek status perkara di SIPP', key: 'search' },
    { title: 'e-Court', desc: 'Daftar & bayar perkara online', key: 'ecourt' },
    { title: 'Direktori Putusan', desc: 'Salinan putusan pengadilan', key: 'doc' },
    { title: 'Biaya Perkara', desc: 'Rincian & kalkulator panjar', key: 'fee' },
    { title: 'Prosedur Berperkara', desc: 'Langkah pengajuan perkara', key: 'guide' },
    { title: 'EAC', desc: 'Elektronik Akta Cerai', key: 'eac' },
    { title: 'Pengaduan', desc: 'Laporkan melalui SIWAS MA', key: 'siwas' }
  ];

  var SIPP_CASES = [
    { no: '142/Pdt.G/2026/PA.Cth', jenis: 'Cerai Gugat', tahap: 'Putus / Minutasi', tgl: '09 Des 2026' },
    { no: '371/Pdt.P/2026/PA.Cth', jenis: 'Dispensasi Kawin', tahap: 'Sidang Pertama', tgl: '09 Des 2026' },
    { no: '594/Pdt.G/2026/PA.Cth', jenis: 'Cerai Talak', tahap: 'Pembuktian', tgl: '08 Des 2026' },
    { no: '369/Pdt.P/2026/PA.Cth', jenis: 'Permohonan', tahap: 'Penetapan e-Court', tgl: '08 Des 2026' },
    { no: '612/Pdt.G/2026/PA.Cth', jenis: 'Cerai Gugat', tahap: 'Mediasi', tgl: '07 Des 2026' }
  ];

  var SCHEDULE_ROWS = [
    { tgl: '09 DES', no: '371/Pdt.P/2026/PA.Cth', jenis: 'Dispensasi Kawin', agenda: 'Sidang Pertama', ruang: 'Ruang Sidang 1' },
    { tgl: '09 DES', no: '594/Pdt.G/2026/PA.Cth', jenis: 'Cerai Talak', agenda: 'Pembuktian Saksi', ruang: 'Ruang Sidang 2' },
    { tgl: '09 DES', no: '612/Pdt.G/2026/PA.Cth', jenis: 'Cerai Gugat', agenda: 'Laporan Hasil Mediasi', ruang: 'Ruang Mediasi' },
    { tgl: '09 DES', no: '369/Pdt.P/2026/PA.Cth', jenis: 'Isbat Nikah', agenda: 'Upload Penetapan e-Court', ruang: 'Ruang Sidang 1' },
    { tgl: '09 DES', no: '618/Pdt.G/2026/PA.Cth', jenis: 'Kewarisan', agenda: 'Replik / Duplik Elektronik', ruang: 'Ruang Sidang 2' }
  ];

  var NEWS_ITEMS = [
    { tag: 'KEGIATAN', title: 'Rapat Evaluasi Kinerja Layanan PTSP Triwulan IV', date: '08 Des 2026' },
    { tag: 'ZI WBK/WBBM', title: 'Sidang Keliling & Layanan Prioritas Kelompok Rentan', date: '05 Des 2026' },
    { tag: 'INOVASI', title: 'Sosialisasi Pendaftaran e-Court bagi Masyarakat Pencari Keadilan', date: '02 Des 2026' },
    { tag: 'TEKNOLOGI', title: 'Optimalisasi Keamanan Website & Transparansi KIP Berbasis SINOVA', date: '29 Nov 2026' }
  ];

  var ANNOUNCEMENTS = {
    satker: [
      { title: 'Pengumuman Seleksi Posbakum Tahun Anggaran 2027', date: '08 Des 2026' },
      { title: 'Jadwal Sidang Keliling Kecamatan Periode Desember', date: '04 Des 2026' },
      { title: 'Pemberitahuan Jam Layanan PTSP Akhir Tahun', date: '01 Des 2026' }
    ],
    ghaib: [
      { title: 'Panggilan Ghaib Perkara 580/Pdt.G/2026/PA.Cth', date: '07 Des 2026' },
      { title: 'Panggilan Ghaib Perkara 541/Pdt.G/2026/PA.Cth', date: '02 Des 2026' }
    ],
    ma: [
      { title: 'Surat Edaran Mahkamah Agung tentang Administrasi Perkara Elektronik', date: '06 Des 2026' },
      { title: 'Pengumuman Resmi Pembaruan Aplikasi Direktori Putusan MA RI', date: '28 Nov 2026' }
    ],
    badilag: [
      { title: 'Pedoman Penilaian Kinerja Website Satker (SINOVA SK 2722/2026)', date: '05 Des 2026' },
      { title: 'Sinkronisasi Data SIMTEPA & Statistik Perkara Terpadu', date: '25 Nov 2026' }
    ]
  };

  var LEADERS = [
    { name: 'Drs. H. Ahmad Fauzi, S.H., M.H.', role: 'Ketua Pengadilan', rank: 'Pembina Utama Muda (IV/c)' },
    { name: 'Dra. Siti Aminah, S.H., M.H.', role: 'Wakil Ketua', rank: 'Pembina Tk. I (IV/b)' },
    { name: 'H. Rahmat Hidayat, S.Ag., M.H.', role: 'Panitera & Sekretaris', rank: 'Pembina (IV/a)' }
  ];

  var YOUTUBE_VIDEOS = [
    { id: 'v1', title: 'Panduan Lengkap Pendaftaran Perkara Online via e-Court', dur: '04:32' },
    { id: 'v2', title: 'Profil Layanan PTSP & Fasilitas Ramah Disabilitas', dur: '03:18' },
    { id: 'v3', title: 'Alur Pengambilan Produk Pengadilan & Akta Cerai (EAC)', dur: '02:55' },
    { id: 'v4', title: 'Komitmen Pembangunan Zona Integritas WBK / WBBM', dur: '05:10' }
  ];

  var ZI_ITEMS = [
    { area: 'area1', title: '1. SK Tim Kerja Zona Integritas Tahun Berjalan', tag: 'Area I' },
    { area: 'area1', title: '2. Rencana Kerja Pembangunan WBK / WBBM', tag: 'Area I' },
    { area: 'area6', title: '1. Standar Pelayanan & Maklumat PTSP Resmi', tag: 'Area VI' },
    { area: 'area6', title: '2. Laporan Indeks Kepuasan (SKM & SPAK)', tag: 'Area VI' },
    { area: 'kip', title: '1. DIPA, LRA & Realisasi Anggaran Triwulan IV', tag: 'DIPA/LRA' },
    { area: 'kip', title: '2. Laporan Perkara LIPA 1–18 & Biaya Panjar', tag: 'LIPA' }
  ];

  var TICKERS = [
    'Pendaftaran perkara e-Court buka 24 jam · Bebas biaya melalui Posbakum & Prodeo · Layanan prioritas disabilitas tersedia di meja PTSP.',
    'Seluruh biaya panjar resmi dibayarkan melalui rekening bank/virtual account resmi pengadilan tanpa pungutan tambahan.',
    'Laporkan dugaan pelanggaran integritas melalui SIWAS Mahkamah Agung RI (siwas.mahkamahagung.go.id).'
  ];

  function normalizePresetKey(k) {
    var key = String(k || '').toLowerCase();
    if (key === 'deneb') return 'sirius';
    if (key === 'vega') return 'elnath';
    return PRESETS[key] ? key : 'sirius';
  }

  var state = {
    preset: 'sirius',
    tone: 'light',
    vp: 'desktop',
    slideIdx: 0,
    feedPaused: false,
    tickerIdx: 0,
    sippFilter: 'semua',
    annTab: 'satker',
    cfCenter: 0,
    ytIdx: 0,
    ziArea: 'all',
    ziQuery: ''
  };

  function el(tag, cls, txt) {
    var node = document.createElement(tag);
    if (cls) node.className = cls;
    if (typeof txt === 'string') node.textContent = txt;
    return node;
  }

  function clearNode(node) {
    while (node && node.firstChild) node.removeChild(node.firstChild);
  }

  function showToast(msg) {
    var t = document.getElementById('demo-toast');
    if (!t) return;
    t.textContent = msg;
    t.classList.add('is-visible');
    window.setTimeout(function () { t.classList.remove('is-visible'); }, 2600);
  }

  function makeCourtSvg() {
    var ns = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 360 210');
    svg.setAttribute('width', '360');
    svg.setAttribute('height', '210');
    svg.setAttribute('aria-hidden', 'true');
    svg.style.width = '100%';
    svg.style.height = 'auto';

    var rects = [
      { x: 10, y: 12, w: 340, h: 186, rx: 14, fill: 'rgba(255,255,255,0.08)', stroke: 'rgba(243,214,120,0.45)' },
      { x: 55, y: 80, w: 250, h: 98, rx: 4, fill: 'rgba(255,255,255,0.14)', stroke: '#f3d678' },
      { x: 78, y: 98, w: 22, h: 66, rx: 2, fill: '#f3d678' },
      { x: 124, y: 98, w: 22, h: 66, rx: 2, fill: '#f3d678' },
      { x: 214, y: 98, w: 22, h: 66, rx: 2, fill: '#f3d678' },
      { x: 260, y: 98, w: 22, h: 66, rx: 2, fill: '#f3d678' },
      { x: 162, y: 112, w: 36, h: 66, rx: 4, fill: '#022c22', stroke: '#f3d678' },
      { x: 42, y: 176, w: 276, h: 10, rx: 3, fill: '#f3d678' }
    ];
    rects.forEach(function (r) {
      var rect = document.createElementNS(ns, 'rect');
      rect.setAttribute('x', String(r.x));
      rect.setAttribute('y', String(r.y));
      rect.setAttribute('width', String(r.w));
      rect.setAttribute('height', String(r.h));
      rect.setAttribute('rx', String(r.rx));
      rect.setAttribute('fill', r.fill);
      if (r.stroke) rect.setAttribute('stroke', r.stroke);
      svg.appendChild(rect);
    });

    var roof = document.createElementNS(ns, 'polygon');
    roof.setAttribute('points', '180,32 45,80 315,80');
    roof.setAttribute('fill', '#f3d678');
    svg.appendChild(roof);
    return svg;
  }

  function makeServiceIcon(key) {
    var icons = {
      chart: '📊',
      search: '🔍',
      ecourt: '💻',
      doc: '⚖️',
      fee: '💰',
      guide: '📋',
      eac: 'EAC',
      siwas: '✔'
    };
    return icons[key] || '★';
  }

  function renderHero() {
    var mount = document.getElementById('dp-hero-mount');
    var kpiMount = document.getElementById('dp-kpi-mount');
    var portal = document.getElementById('demo-portal');
    if (!mount || !portal) return;
    clearNode(mount);
    if (kpiMount) clearNode(kpiMount);

    var mode = portal.getAttribute('data-hero') || 'editorial_slider';
    var slide = HERO_SLIDES[state.slideIdx % HERO_SLIDES.length];

    if (mode === 'classic') {
      var wrap = el('div', 'hero-classic');
      wrap.appendChild(el('span', 'dp-pill-badge', 'Opsi A · Altair · Klasik Ringkas'));
      wrap.appendChild(el('h1', '', 'Portal Resmi Pengadilan Agama Contoh'));
      wrap.appendChild(el('p', '', 'Tata letak klasik generasi pertama yang akrab bagi masyarakat, dilengkapi layanan e-Court, jadwal sidang, dan informasi KIP SK KMA 2-144/2022.'));
      var btns = el('div', 'dp-hero-btns');
      var b1 = el('a', 'dp-btn-light', 'Pendaftaran e-Court →');
      b1.href = '#dp-services-sec';
      var b2 = el('a', 'dp-btn-outline', 'Jadwal Sidang →');
      b2.href = '#dp-sched-sec';
      btns.appendChild(b1);
      btns.appendChild(b2);
      wrap.appendChild(btns);
      mount.appendChild(wrap);
      return;
    }

    if (mode === 'split') {
      var split = el('div', 'hero-split');
      var left = el('div', '');
      var isElnath = state.preset === 'elnath';
      var isCustomSplit = state.preset === 'custom';
      left.appendChild(el('span', 'dp-pill-badge', isElnath
        ? 'Opsi E · Elnath · Satu Baris Eksekutif'
        : (isCustomSplit ? 'Custom Satker · Gaya Hero Split' : 'Opsi B · Baham · Modern Institusional')));
      left.appendChild(el('h1', '', isElnath
        ? 'Identitas Satu Baris, Mega-Menu Zamrud & Kalender Kegiatan'
        : 'Portal Layanan Peradilan Transparan & Terpadu'));
      left.appendChild(el('p', '', isElnath
        ? 'Header satu baris terpadu dengan rel navigasi aksen oranye, dipadukan Hero Split gedung satker, 8 kartu layanan Clean Civic, feed jadwal sidang, dan kalender agenda.'
        : 'Tata letak split berwibawa dengan ringkasan KPI kinerja layanan langsung di bawah hero, kartu bernomor 01–08, dan Live SIPP terbaru.'));
      var sBtns = el('div', 'dp-hero-btns');
      var sb1 = el('a', 'dp-btn-light', 'Cek Jadwal & Perkara →');
      sb1.href = '#dp-sched-sec';
      var sb2 = el('a', 'dp-btn-outline', 'Dokumen KIP →');
      sb2.href = '#dp-zi-sec';
      sBtns.appendChild(sb1);
      sBtns.appendChild(sb2);
      left.appendChild(sBtns);
      var art = el('div', 'hero-split-art');
      art.appendChild(makeCourtSvg());
      split.appendChild(left);
      split.appendChild(art);
      mount.appendChild(split);

      if (kpiMount && !isElnath) {
        var strip = el('div', 'kpi-strip');
        [
          { lbl: 'Rasio Penyelesaian', val: '92,3%' },
          { lbl: 'Adopsi e-Court', val: '100,0%' },
          { lbl: 'Indeks SKM', val: '96,40' },
          { lbl: 'Standar SINOVA', val: '35 / 35' }
        ].forEach(function (k) {
          var card = el('div', 'kpi-card');
          card.appendChild(el('span', '', k.lbl));
          card.appendChild(el('strong', '', k.val));
          strip.appendChild(card);
        });
        kpiMount.appendChild(strip);
      }
      return;
    }

    if (mode === 'panorama_dock') {
      var pano = el('div', 'hero-slider hero-panorama-demo');
      var hud = el('div', 'dp-hp-hud');
      var hLeft = el('span', 'dp-hp-hud-l');
      hLeft.appendChild(el('span', 'dp-hp-dot', ''));
      hLeft.appendChild(el('span', '', 'Opsi F · Fomalhaut · Panorama & Statistik Hidup'));
      hud.appendChild(hLeft);
      var prog = el('span', 'dp-hp-prog');
      prog.appendChild(el('span', 'dp-hp-prog-fill', ''));
      hud.appendChild(prog);
      hud.appendChild(el('span', 'dp-hp-court', 'PA Contoh'));
      pano.appendChild(hud);

      var pGrid = el('div', 'hero-slide-grid');
      var pCopy = el('div', '');
      pCopy.appendChild(el('span', 'dp-pill-badge', 'SINTESIS ELEGAN · BARU v3.3.8'));
      var h1 = el('h1', '', 'Portal Peradilan Modern ');
      h1.appendChild(el('span', 'dp-gold-txt', 'Transparan & Hidup'));
      pCopy.appendChild(h1);
      pCopy.appendChild(el('p', '', 'Banner gambar panorama ber-HUD progres, dock layanan mengambang di kaki hero, rel garis arsitektural ganda bercahaya, serta grafik statistik 3D isometrik & cincin radial.'));
      var pBtns = el('div', 'dp-hero-btns');
      var pb1 = el('a', 'dp-btn-light dp-btn-gold', 'Jelajahi Layanan →');
      pb1.href = '#dp-services-sec';
      var pb2 = el('a', 'dp-btn-outline', 'Lihat Grafik 3D →');
      pb2.href = '#dp-sched-sec';
      pBtns.appendChild(pb1);
      pBtns.appendChild(pb2);
      pCopy.appendChild(pBtns);
      var pArt = el('div', 'hero-split-art');
      pArt.appendChild(makeCourtSvg());
      pGrid.appendChild(pCopy);
      pGrid.appendChild(pArt);
      pano.appendChild(pGrid);
      mount.appendChild(pano);
      return;
    }

    // editorial_slider (Canopus / Sirius Edisi Spesial / Custom)
    var slider = el('div', 'hero-slider');
    var grid = el('div', 'hero-slide-grid');
    var sLeft = el('div', '');
    sLeft.appendChild(el('span', 'dp-pill-badge', slide.kicker));
    sLeft.appendChild(el('h1', '', slide.title));
    sLeft.appendChild(el('p', '', slide.sub));
    var hBtns = el('div', 'dp-hero-btns');
    var hb1 = el('a', 'dp-btn-light', 'Layanan Utama →');
    hb1.href = '#dp-services-sec';
    var hb2 = el('a', 'dp-btn-outline', 'Statistik Perkara →');
    hb2.href = '#dp-sched-sec';
    hBtns.appendChild(hb1);
    hBtns.appendChild(hb2);
    sLeft.appendChild(hBtns);
    var sArt = el('div', 'hero-split-art');
    sArt.appendChild(makeCourtSvg());
    grid.appendChild(sLeft);
    grid.appendChild(sArt);
    slider.appendChild(grid);

    var ctrl = el('div', 'hero-controls');
    var prev = el('button', 'hero-arrow', '‹');
    prev.type = 'button';
    prev.setAttribute('aria-label', 'Slide sebelumnya');
    prev.addEventListener('click', function () {
      state.slideIdx = (state.slideIdx + HERO_SLIDES.length - 1) % HERO_SLIDES.length;
      renderHero();
    });
    ctrl.appendChild(prev);
    HERO_SLIDES.forEach(function (_, idx) {
      var dot = el('button', 'hero-dot', '');
      dot.type = 'button';
      dot.setAttribute('aria-label', 'Slide ' + (idx + 1));
      dot.setAttribute('aria-pressed', idx === state.slideIdx ? 'true' : 'false');
      dot.addEventListener('click', function () {
        state.slideIdx = idx;
        renderHero();
      });
      ctrl.appendChild(dot);
    });
    var next = el('button', 'hero-arrow', '›');
    next.type = 'button';
    next.setAttribute('aria-label', 'Slide berikutnya');
    next.addEventListener('click', function () {
      state.slideIdx = (state.slideIdx + 1) % HERO_SLIDES.length;
      renderHero();
    });
    ctrl.appendChild(next);
    slider.appendChild(ctrl);
    mount.appendChild(slider);
  }

  function renderServices() {
    var mount = document.getElementById('dp-services-mount');
    var portal = document.getElementById('demo-portal');
    var pill = document.getElementById('dp-svc-style-pill');
    if (!mount || !portal) return;
    clearNode(mount);

    var style = portal.getAttribute('data-svc') || 'clean_civic';
    if (pill) {
      var labels = {
        clean_civic: 'Gaya: Clean Civic (8 Kartu Dwi-Warna)',
        floating_dock: 'Gaya: Floating Dock Mengambang (Fomalhaut)',
        emerald_band: 'Gaya: Emerald Band (Canopus)',
        judicial_registry: 'Gaya: The Judicial Registry (01–08)',
        cards: 'Gaya: Kartu Klasik (Altair)'
      };
      pill.textContent = labels[style] || labels.clean_civic;
    }

    var grid = el('div', 'svc-grid' + (style === 'floating_dock' ? ' is-floating-dock' : ''));
    SERVICES.forEach(function (svc, idx) {
      var a = el('a', '');
      a.href = '#dp-sched-sec';
      if (style === 'clean_civic' || style === 'floating_dock') {
        a.className = (style === 'floating_dock' ? 'svc-card-dock' : 'svc-card-clean') + (svc.key === 'eac' ? ' is-eac' : (svc.key === 'siwas' ? ' is-siwas' : ''));
        var ico = el('span', 'svc-ico-box', makeServiceIcon(svc.key));
        var txtWrap = el('div', '');
        txtWrap.appendChild(el('strong', '', svc.title));
        txtWrap.appendChild(el('span', '', svc.desc));
        a.appendChild(ico);
        a.appendChild(txtWrap);
      } else if (style === 'emerald_band') {
        a.className = 'svc-card-band';
        a.appendChild(el('strong', '', makeServiceIcon(svc.key) + ' ' + svc.title));
        a.appendChild(el('span', '', svc.desc));
      } else if (style === 'judicial_registry') {
        a.className = 'svc-card-reg';
        a.appendChild(el('span', 'svc-reg-num', (idx + 1 < 10 ? '0' : '') + (idx + 1)));
        a.appendChild(el('strong', '', svc.title));
        a.appendChild(el('span', '', svc.desc));
      } else {
        a.className = 'svc-card-altair';
        a.appendChild(el('strong', '', makeServiceIcon(svc.key) + ' ' + svc.title));
        a.appendChild(el('span', '', svc.desc));
      }
      grid.appendChild(a);
    });

    if (style === 'emerald_band') {
      var wrap = el('div', 'svc-wrap-band');
      wrap.appendChild(grid);
      mount.appendChild(wrap);
    } else {
      mount.appendChild(grid);
    }
  }

  function renderSippStrip(visible) {
    var sec = document.getElementById('dp-sipp-sec');
    var mount = document.getElementById('dp-sipp-mount');
    if (!sec || !mount) return;
    if (!visible) {
      sec.setAttribute('hidden', '');
      clearNode(mount);
      return;
    }
    sec.removeAttribute('hidden');
    clearNode(mount);

    var head = el('div', 'dp-sec-head dp-compact-head');
    var titleBox = el('div', '');
    titleBox.appendChild(el('span', 'dp-kicker', 'Pemantauan Perkara Transparan'));
    titleBox.appendChild(el('h2', '', 'Daftar Perkara Terbaru (Live SIPP / LIPA 1)'));
    head.appendChild(titleBox);

    var tabs = el('div', 'dp-tab-row');
    ['semua', 'Cerai Gugat', 'Cerai Talak', 'Permohonan'].forEach(function (f) {
      var b = el('button', 'dp-tab-btn', f === 'semua' ? 'Semua' : f);
      b.type = 'button';
      b.setAttribute('aria-pressed', state.sippFilter === f ? 'true' : 'false');
      b.setAttribute('aria-selected', state.sippFilter === f ? 'true' : 'false');
      b.addEventListener('click', function () {
        state.sippFilter = f;
        renderSippStrip(true);
      });
      tabs.appendChild(b);
    });
    head.appendChild(tabs);

    var card = el('div', 'dp-card');
    card.appendChild(head);
    var tableWrap = el('div', 'svg-chart-wrap');
    var tbl = el('table', 'sipp-table');
    var thead = el('thead', '');
    var htr = el('tr', '');
    ['Nomor Perkara', 'Jenis Perkara', 'Tahapan Terakhir', 'Tanggal'].forEach(function (h) {
      htr.appendChild(el('th', '', h));
    });
    thead.appendChild(htr);
    tbl.appendChild(thead);

    var tbody = el('tbody', '');
    SIPP_CASES.filter(function (c) {
      return state.sippFilter === 'semua' || c.jenis.indexOf(state.sippFilter) !== -1;
    }).forEach(function (c) {
      var tr = el('tr', '');
      tr.appendChild(el('td', '', c.no));
      var tdJenis = el('td', '');
      tdJenis.appendChild(el('span', 'case-pill', c.jenis));
      tr.appendChild(tdJenis);
      tr.appendChild(el('td', '', c.tahap));
      tr.appendChild(el('td', '', c.tgl));
      tbody.appendChild(tr);
    });
    tbl.appendChild(tbody);
    tableWrap.appendChild(tbl);
    card.appendChild(tableWrap);
    mount.appendChild(card);
  }

  function buildMonthlyChartSvg() {
    var ns = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 680 190');
    svg.setAttribute('width', '680');
    svg.setAttribute('height', '190');
    svg.setAttribute('role', 'img');
    svg.setAttribute('aria-label', 'Grafik Perkembangan Perkara per Bulan');

    var months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    var masuk = [96, 82, 74, 128, 92, 88, 95, 114, 110, 118, 90, 68];
    var putus = [60, 72, 66, 94, 84, 82, 108, 104, 102, 109, 98, 76];
    var sisa = [76, 74, 58, 86, 92, 96, 83, 88, 90, 96, 85, 85];

    var linePts = [];
    months.forEach(function (m, i) {
      var x = 42 + i * 52;
      var hIn = Math.round((masuk[i] / 140) * 120);
      var hOut = Math.round((putus[i] / 140) * 120);

      var b1 = document.createElementNS(ns, 'rect');
      b1.setAttribute('x', String(x));
      b1.setAttribute('y', String(145 - hIn));
      b1.setAttribute('width', '15');
      b1.setAttribute('height', String(hIn));
      b1.setAttribute('rx', '3');
      b1.setAttribute('fill', '#056e4f');
      svg.appendChild(b1);

      var b2 = document.createElementNS(ns, 'rect');
      b2.setAttribute('x', String(x + 17));
      b2.setAttribute('y', String(145 - hOut));
      b2.setAttribute('width', '15');
      b2.setAttribute('height', String(hOut));
      b2.setAttribute('rx', '3');
      b2.setAttribute('fill', '#d97706');
      svg.appendChild(b2);

      var lbl = document.createElementNS(ns, 'text');
      lbl.setAttribute('x', String(x + 16));
      lbl.setAttribute('y', '166');
      lbl.setAttribute('text-anchor', 'middle');
      lbl.setAttribute('font-size', '11');
      lbl.setAttribute('fill', 'currentColor');
      lbl.textContent = m;
      svg.appendChild(lbl);

      linePts.push((x + 16) + ',' + (145 - Math.round((sisa[i] / 140) * 120)));
    });

    var poly = document.createElementNS(ns, 'polyline');
    poly.setAttribute('points', linePts.join(' '));
    poly.setAttribute('fill', 'none');
    poly.setAttribute('stroke', '#dc2626');
    poly.setAttribute('stroke-width', '2.5');
    svg.appendChild(poly);

    return svg;
  }

  function renderScheduleAndStats(schedMode) {
    var mount = document.getElementById('dp-sched-stats-mount');
    if (!mount) return;
    clearNode(mount);

    var schedCard = el('div', 'dp-card');
    var sHead = el('div', 'dp-sec-head dp-compact-head');
    var sTitle = el('div', '');
    sTitle.appendChild(el('span', 'dp-kicker', 'Agenda Persidangan Terpadu'));
    sTitle.appendChild(el('h2', '', 'Jadwal Sidang Hari Ini (5 Perkara)'));
    sHead.appendChild(sTitle);
    var pauseBtn = el('button', 'dp-mini-btn', state.feedPaused ? 'Lanjut ▶' : 'Jeda ❚❚');
    pauseBtn.type = 'button';
    pauseBtn.style.borderColor = 'var(--p-border)';
    pauseBtn.style.background = 'var(--p-surface-alt)';
    pauseBtn.style.color = 'var(--p-ink)';
    pauseBtn.addEventListener('click', function () {
      state.feedPaused = !state.feedPaused;
      renderScheduleAndStats(schedMode);
    });
    sHead.appendChild(pauseBtn);
    schedCard.appendChild(sHead);

    var feed = el('div', 'feed-list');
    SCHEDULE_ROWS.forEach(function (r) {
      var row = el('div', 'feed-row');
      row.appendChild(el('span', 'feed-date', r.tgl));
      var mid = el('div', 'feed-main');
      mid.appendChild(el('strong', '', r.no + ' · '));
      mid.appendChild(el('span', 'case-pill', r.jenis));
      mid.appendChild(el('span', '', r.agenda));
      row.appendChild(mid);
      row.appendChild(el('span', 'feed-room', r.ruang));
      feed.appendChild(row);
    });
    schedCard.appendChild(feed);

    if (schedMode === 'kinetic_deck') {
      var kWrap = el('div', 'sched-feed-wrap is-fomalhaut-deck');
      var kCard = el('div', 'dp-card dp-kd-demo');
      var kHead = el('div', 'dp-sec-head dp-compact-head');
      var kTit = el('div', '');
      kTit.appendChild(el('span', 'dp-kicker', 'Grafik Hidup · 3D Isometrik & Cincin Radial'));
      kTit.appendChild(el('h2', '', 'Statistik & Komposisi Perkara 2026'));
      kHead.appendChild(kTit);
      kHead.appendChild(el('span', 'dp-tag-pill', 'Opsi F · Strict-CSP'));
      kCard.appendChild(kHead);

      var kSvgWrap = el('div', 'svg-chart-wrap');
      var nsK = 'http://www.w3.org/2000/svg';
      var iso = document.createElementNS(nsK, 'svg');
      iso.setAttribute('viewBox', '0 0 760 220');
      iso.setAttribute('width', '760');
      iso.setAttribute('height', '220');
      iso.setAttribute('role', 'img');
      iso.setAttribute('aria-label', 'Simulasi Grafik 3D Isometrik Perkara');
      var floor = document.createElementNS(nsK, 'polygon');
      floor.setAttribute('points', '32,188 86,144 736,144 708,204 48,204');
      floor.setAttribute('fill', '#eef6f2');
      floor.setAttribute('stroke', '#d5e5de');
      iso.appendChild(floor);
      var kBars = [92, 74, 80, 118, 86, 102, 95, 112, 88, 124, 96, 78];
      var kMos = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
      var kClrs = [['#056e4f', '#034a35', '#15936d'], ['#0f291e', '#071710', '#1e4234'], ['#d99316', '#a96c07', '#f2b134']];
      kBars.forEach(function (bh, i) {
        var cx = 78 + i * 56;
        var cy = (i % 2 === 0) ? 164 : 186;
        var mid = cy - Math.round(bh * 0.56);
        var top = mid - Math.round(bh * 0.44);
        var c = kClrs[i % 3];
        var hw = 12, hd = 6;
        function poly(pts, fill) {
          var p = document.createElementNS(nsK, 'polygon');
          p.setAttribute('points', pts);
          p.setAttribute('fill', fill);
          iso.appendChild(p);
        }
        poly((cx - hw) + ',' + cy + ' ' + cx + ',' + (cy + hd) + ' ' + cx + ',' + (mid + hd) + ' ' + (cx - hw) + ',' + mid, '#fff');
        poly(cx + ',' + (cy + hd) + ' ' + (cx + hw) + ',' + cy + ' ' + (cx + hw) + ',' + mid + ' ' + cx + ',' + (mid + hd), '#e6eeea');
        poly((cx - hw) + ',' + mid + ' ' + cx + ',' + (mid + hd) + ' ' + cx + ',' + (top + hd) + ' ' + (cx - hw) + ',' + top, c[0]);
        poly(cx + ',' + (mid + hd) + ' ' + (cx + hw) + ',' + mid + ' ' + (cx + hw) + ',' + top + ' ' + cx + ',' + (top + hd), c[1]);
        poly(cx + ',' + (top - hd) + ' ' + (cx + hw) + ',' + top + ' ' + cx + ',' + (top + hd) + ' ' + (cx - hw) + ',' + top, c[2]);
        var t = document.createElementNS(nsK, 'text');
        t.setAttribute('x', String(cx));
        t.setAttribute('y', String(i % 2 === 0 ? top - 14 : cy + 20));
        t.setAttribute('text-anchor', 'middle');
        t.setAttribute('font-size', '10');
        t.setAttribute('font-weight', '700');
        t.setAttribute('fill', 'currentColor');
        t.textContent = kMos[i];
        iso.appendChild(t);
      });
      kSvgWrap.appendChild(iso);
      kCard.appendChild(kSvgWrap);

      var kIns = el('div', 'dp-kd-ins-row');
      var i1 = el('div', 'dp-kd-ins');
      i1.appendChild(el('span', '', 'Perkara Dominan'));
      i1.appendChild(el('strong', '', 'Cerai Gugat · 55,8%'));
      var wBars = el('div', 'dp-kd-wave');
      wBars.appendChild(el('span', '')); wBars.appendChild(el('span', '')); wBars.appendChild(el('span', ''));
      i1.appendChild(wBars);
      var i2 = el('div', 'dp-kd-ins');
      i2.appendChild(el('span', '', 'Rasio Penyelesaian'));
      i2.appendChild(el('strong', 'is-gold', '92,3% Putus / Beban'));
      kIns.appendChild(i1);
      kIns.appendChild(i2);
      kCard.appendChild(kIns);

      kWrap.appendChild(kCard);
      kWrap.appendChild(schedCard);
      mount.appendChild(kWrap);
      return;
    }

    if (schedMode === 'clean_feed') {
      var wrap = el('div', 'sched-feed-wrap');
      wrap.appendChild(schedCard);

      var statCard = el('div', 'dp-card');
      var stHead = el('div', 'dp-sec-head dp-compact-head');
      var stTitle = el('div', '');
      stTitle.appendChild(el('span', 'dp-kicker', 'Data Perkara Real-Time · SIPP / Rekap Excel'));
      stTitle.appendChild(el('h2', '', 'Keadaan & Perkembangan Perkara Tahun 2026'));
      stHead.appendChild(stTitle);
      stHead.appendChild(el('span', 'dp-tag-pill', 'SVG Murni Strict-CSP'));
      statCard.appendChild(stHead);

      var g5 = el('div', 'stats5-grid');
      [
        { lbl: '1. Sisa Tahun Lalu', val: '57', hi: false },
        { lbl: '2. Perkara Masuk', val: '1.047', hi: false },
        { lbl: '3. Perkara Putus', val: '1.019', hi: true },
        { lbl: '4. Perkara e-Court', val: '1.047', hi: false },
        { lbl: '5. Sisa Saat Ini', val: '85', hi: false }
      ].forEach(function (t) {
        var tile = el('div', 'stat-tile' + (t.hi ? ' is-highlight' : ''));
        tile.appendChild(el('span', '', t.lbl));
        tile.appendChild(el('strong', '', t.val));
        g5.appendChild(tile);
      });
      statCard.appendChild(g5);

      var bars = el('div', 'ratio-bars');
      [
        { lbl: 'Rasio Penyelesaian', pct: '92.3%', txt: '92,3%', gold: true },
        { lbl: 'Adopsi e-Court', pct: '100%', txt: '100,0%', gold: false }
      ].forEach(function (rb) {
        var row = el('div', 'ratio-row');
        row.appendChild(el('span', '', rb.lbl));
        var track = el('div', 'ratio-track');
        var fill = el('div', 'ratio-fill' + (rb.gold ? ' is-gold' : ''));
        fill.style.width = rb.pct;
        track.appendChild(fill);
        row.appendChild(track);
        row.appendChild(el('strong', '', rb.txt));
        bars.appendChild(row);
      });
      statCard.appendChild(bars);

      var chWrap = el('div', 'svg-chart-wrap');
      chWrap.appendChild(buildMonthlyChartSvg());
      statCard.appendChild(chWrap);

      wrap.appendChild(statCard);
      mount.appendChild(wrap);
      return;
    }

    // Classic 7 + 5 layout (Altair / Baham / Canopus)
    var twoCol = el('div', 'sched-stats-classic');
    twoCol.appendChild(schedCard);

    var compactCard = el('div', 'dp-card');
    compactCard.appendChild(el('span', 'dp-kicker', 'Ringkasan Kinerja'));
    compactCard.appendChild(el('h2', '', 'Statistik Perkara Klasik'));
    var g2 = el('div', 'stats-compact-grid');
    [
      { lbl: 'Diterima', val: '1.047', hi: false },
      { lbl: 'Diputus', val: '1.019', hi: false },
      { lbl: 'Sisa', val: '85', hi: false },
      { lbl: 'Penyelesaian', val: '92,3%', hi: true }
    ].forEach(function (t) {
      var tile = el('div', 'stat-tile' + (t.hi ? ' is-highlight' : ''));
      tile.appendChild(el('span', '', t.lbl));
      tile.appendChild(el('strong', '', t.val));
      g2.appendChild(tile);
    });
    compactCard.appendChild(g2);
    twoCol.appendChild(compactCard);
    mount.appendChild(twoCol);
  }

  function renderNewsAndAnnouncements() {
    var nMount = document.getElementById('dp-news-mount');
    var aMount = document.getElementById('dp-ann-list');
    if (nMount) {
      clearNode(nMount);
      NEWS_ITEMS.forEach(function (n) {
        var card = el('article', 'news-card');
        var thumb = el('div', 'news-thumb');
        thumb.appendChild(el('span', '', n.tag));
        thumb.appendChild(el('span', '', 'WebP'));
        card.appendChild(thumb);
        var body = el('div', 'news-body');
        body.appendChild(el('strong', '', n.title));
        body.appendChild(el('span', '', n.date + ' · Humas PA Contoh'));
        card.appendChild(body);
        nMount.appendChild(card);
      });
    }
    if (aMount) {
      clearNode(aMount);
      var rows = ANNOUNCEMENTS[state.annTab] || ANNOUNCEMENTS.satker;
      rows.forEach(function (r) {
        var li = el('li', '');
        li.appendChild(el('span', '', r.title));
        li.appendChild(el('small', '', r.date));
        aMount.appendChild(li);
      });
    }
  }

  function renderLeaders(mode) {
    var mount = document.getElementById('dp-leader-mount');
    var ctrl = document.getElementById('dp-cf-controls');
    if (!mount) return;
    clearNode(mount);

    if (mode === 'single') {
      if (ctrl) ctrl.style.display = 'none';
      var single = el('div', 'leader-single');
      single.appendChild(el('div', 'dp-pill-badge', 'KETUA'));
      var box = el('div', '');
      box.appendChild(el('strong', '', LEADERS[0].name));
      box.appendChild(el('p', 'dp-muted', LEADERS[0].role + ' · ' + LEADERS[0].rank));
      single.appendChild(box);
      mount.appendChild(single);
      return;
    }

    if (ctrl) ctrl.style.display = 'flex';
    var cf = el('div', 'leader-cf');
    LEADERS.forEach(function (ld, idx) {
      var card = el('div', 'leader-cf-card' + (idx === state.cfCenter ? ' is-center' : ''));
      card.setAttribute('tabindex', '0');
      card.appendChild(el('span', 'dp-tag-pill', ld.role));
      card.appendChild(el('strong', '', ld.name));
      card.appendChild(el('span', '', ld.rank));
      card.addEventListener('click', function () {
        state.cfCenter = idx;
        renderLeaders(mode);
      });
      cf.appendChild(card);
    });
    mount.appendChild(cf);
  }

  function renderYoutube() {
    var mount = document.getElementById('dp-yt-mount');
    if (!mount) return;
    clearNode(mount);

    var active = YOUTUBE_VIDEOS[state.ytIdx % YOUTUBE_VIDEOS.length];
    var stage = el('div', 'yt-stage');
    var info = el('div', '');
    info.appendChild(el('span', 'dp-pill-badge', 'Video · ' + active.dur));
    info.appendChild(el('h3', '', active.title));
    stage.appendChild(info);
    var play = el('button', 'yt-play-btn', '▶');
    play.type = 'button';
    play.setAttribute('aria-label', 'Putar pratinjau video');
    play.addEventListener('click', function () {
      showToast('Di situs WordPress asli, video dimuat on-click (tanpa memperlambat muat awal).');
    });
    stage.appendChild(play);
    mount.appendChild(stage);

    var thumbs = el('div', 'yt-thumbs');
    YOUTUBE_VIDEOS.forEach(function (v, idx) {
      var b = el('button', 'yt-thumb-btn', v.title);
      b.type = 'button';
      b.setAttribute('aria-pressed', idx === state.ytIdx ? 'true' : 'false');
      b.addEventListener('click', function () {
        state.ytIdx = idx;
        renderYoutube();
      });
      thumbs.appendChild(b);
    });
    mount.appendChild(thumbs);
  }

  function renderZiExplorer() {
    var mount = document.getElementById('dp-zi-list');
    if (!mount) return;
    clearNode(mount);
    var q = state.ziQuery.toLowerCase().trim();
    var filtered = ZI_ITEMS.filter(function (it) {
      var areaOk = state.ziArea === 'all' || it.area === state.ziArea;
      var qOk = q === '' || it.title.toLowerCase().indexOf(q) !== -1 || it.tag.toLowerCase().indexOf(q) !== -1;
      return areaOk && qOk;
    });
    if (!filtered.length) {
      var empty = el('li', '');
      empty.appendChild(el('span', '', 'Tidak ada dokumen yang cocok dengan kata kunci.'));
      mount.appendChild(empty);
      return;
    }
    filtered.forEach(function (it) {
      var li = el('li', '');
      li.appendChild(el('span', '', '📁 ' + it.title));
      li.appendChild(el('small', '', it.tag));
      mount.appendChild(li);
    });
  }

  function applyPreset(key, skipUrlUpdate) {
    key = normalizePresetKey(key);
    state.preset = key;
    var p = PRESETS[key];
    var portal = document.getElementById('demo-portal');
    var customBar = document.getElementById('demo-custom-bar');
    var activeLbl = document.getElementById('sb-active-label');
    var hdrTag = document.getElementById('dp-hdr-mode-tag');

    if (portal) {
      portal.setAttribute('data-preset', key);
      portal.setAttribute('data-hdr', p.hdr);
      portal.setAttribute('data-nav', p.nav);
      portal.setAttribute('data-hero', p.hero);
      portal.setAttribute('data-svc', p.svc);
      portal.setAttribute('data-accent', p.accent);
    }
    if (customBar) {
      if (key === 'custom') customBar.removeAttribute('hidden');
      else customBar.setAttribute('hidden', '');
    }
    if (activeLbl) activeLbl.textContent = p.label;
    if (hdrTag) hdrTag.textContent = 'Mode Header: ' + p.hdrLabel;

    document.querySelectorAll('[data-demo-preset]').forEach(function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-demo-preset') === key ? 'true' : 'false');
    });
    document.querySelectorAll('[data-custom-accent]').forEach(function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-custom-accent') === p.accent ? 'true' : 'false');
    });
    document.querySelectorAll('[data-custom-hdr]').forEach(function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-custom-hdr') === p.hdr ? 'true' : 'false');
    });
    document.querySelectorAll('[data-custom-nav]').forEach(function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-custom-nav') === p.nav ? 'true' : 'false');
    });
    document.querySelectorAll('[data-custom-svc]').forEach(function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-custom-svc') === p.svc ? 'true' : 'false');
    });

    if (!skipUrlUpdate && window.history && window.history.replaceState) {
      try {
        var nextUrl = new URL(window.location.href);
        nextUrl.searchParams.set('preset', key);
        window.history.replaceState(null, '', nextUrl.toString());
      } catch (e) {
        // Ignore URL API restrictions
      }
    }

    renderHero();
    renderServices();
    renderSippStrip(p.sippStrip);
    renderScheduleAndStats(p.sched);
    renderLeaders(p.cfMode);
  }

  function applyTone(tone) {
    state.tone = tone === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-tone', state.tone);
    document.querySelectorAll('[data-demo-tone]').forEach(function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-demo-tone') === state.tone ? 'true' : 'false');
    });
    var pBtn = document.getElementById('dp-portal-tone-btn');
    if (pBtn) {
      pBtn.setAttribute('aria-pressed', state.tone === 'dark' ? 'true' : 'false');
      pBtn.textContent = state.tone === 'dark' ? 'Light Mode' : 'Dark Mode';
    }
  }

  function applyViewport(vp) {
    state.vp = vp === 'mobile' || vp === 'tablet' ? vp : 'desktop';
    var stage = document.getElementById('demo-stage');
    if (stage) stage.setAttribute('data-vp', state.vp);
    document.querySelectorAll('[data-demo-vp]').forEach(function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-demo-vp') === state.vp ? 'true' : 'false');
    });
  }

  function syncVersionMetadata() {
    if (!window.fetch) return;
    window.fetch('./version.json', { cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d || typeof d !== 'object') return;
        if (typeof d.version === 'string') {
          document.querySelectorAll('[data-sinova-version]').forEach(function (elNode) {
            elNode.textContent = elNode.getAttribute('data-prefix-v') === 'true' ? ('v' + d.version) : d.version;
          });
        }
        if (typeof d.codename === 'string') {
          document.querySelectorAll('[data-sinova-codename]').forEach(function (elNode) {
            elNode.textContent = d.codename;
          });
        }
        if (typeof d.download_url === 'string' && /^https:\/\/github\.com\/kang-devlp\//.test(d.download_url)) {
          document.querySelectorAll('[data-sinova-download]').forEach(function (elNode) {
            elNode.setAttribute('href', d.download_url);
          });
        }
      })
      .catch(function () {});
  }

  function init() {
    var params = new URLSearchParams(window.location.search || '');
    var hashPreset = (window.location.hash || '').replace(/^#/, '').toLowerCase();
    var initial = normalizePresetKey(params.get('preset') || hashPreset || 'sirius');

    document.querySelectorAll('[data-demo-preset]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        applyPreset(btn.getAttribute('data-demo-preset') || 'sirius', false);
      });
    });

    document.querySelectorAll('[data-demo-vp]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        applyViewport(btn.getAttribute('data-demo-vp') || 'desktop');
      });
    });

    document.querySelectorAll('[data-demo-tone]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        applyTone(btn.getAttribute('data-demo-tone') || 'light');
      });
    });

    var pToneBtn = document.getElementById('dp-portal-tone-btn');
    if (pToneBtn) {
      pToneBtn.addEventListener('click', function () {
        applyTone(state.tone === 'dark' ? 'light' : 'dark');
      });
    }

    var mMenuBtn = document.getElementById('dp-mobile-menu-btn');
    var mDrawer = document.getElementById('dp-mobile-menu-drawer');
    if (mMenuBtn && mDrawer) {
      mMenuBtn.addEventListener('click', function () {
        var isHidden = mDrawer.hasAttribute('hidden');
        if (isHidden) {
          mDrawer.removeAttribute('hidden');
          mMenuBtn.setAttribute('aria-expanded', 'true');
        } else {
          mDrawer.setAttribute('hidden', '');
          mMenuBtn.setAttribute('aria-expanded', 'false');
        }
      });
    }

    var tickerBtn = document.getElementById('dp-ticker-next');
    var tickerTxt = document.getElementById('dp-ticker-text');
    if (tickerBtn && tickerTxt) {
      tickerBtn.addEventListener('click', function () {
        state.tickerIdx = (state.tickerIdx + 1) % TICKERS.length;
        tickerTxt.textContent = TICKERS[state.tickerIdx];
      });
    }

    document.querySelectorAll('[data-ann-tab]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        state.annTab = btn.getAttribute('data-ann-tab') || 'satker';
        document.querySelectorAll('[data-ann-tab]').forEach(function (b) {
          b.setAttribute('aria-selected', b === btn ? 'true' : 'false');
        });
        renderNewsAndAnnouncements();
      });
    });

    var cfPrev = document.getElementById('dp-cf-prev');
    var cfNext = document.getElementById('dp-cf-next');
    if (cfPrev) {
      cfPrev.addEventListener('click', function () {
        state.cfCenter = (state.cfCenter + LEADERS.length - 1) % LEADERS.length;
        renderLeaders((PRESETS[state.preset] || PRESETS.sirius).cfMode);
      });
    }
    if (cfNext) {
      cfNext.addEventListener('click', function () {
        state.cfCenter = (state.cfCenter + 1) % LEADERS.length;
        renderLeaders((PRESETS[state.preset] || PRESETS.sirius).cfMode);
      });
    }

    var ziInput = document.getElementById('dp-zi-search');
    if (ziInput) {
      ziInput.addEventListener('input', function () {
        state.ziQuery = ziInput.value || '';
        renderZiExplorer();
      });
    }
    document.querySelectorAll('[data-zi-area]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        state.ziArea = btn.getAttribute('data-zi-area') || 'all';
        document.querySelectorAll('[data-zi-area]').forEach(function (b) {
          b.setAttribute('aria-selected', b === btn ? 'true' : 'false');
        });
        renderZiExplorer();
      });
    });

    // Opsi E Custom Satker live bindings
    var portal = document.getElementById('demo-portal');
    document.querySelectorAll('[data-custom-accent]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var val = btn.getAttribute('data-custom-accent') || 'emerald';
        if (portal) portal.setAttribute('data-accent', val);
        document.querySelectorAll('[data-custom-accent]').forEach(function (b) {
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
      });
    });
    document.querySelectorAll('[data-custom-hdr]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var val = btn.getAttribute('data-custom-hdr') || 'white_auto_dark';
        if (portal) portal.setAttribute('data-hdr', val);
        document.querySelectorAll('[data-custom-hdr]').forEach(function (b) {
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
      });
    });
    document.querySelectorAll('[data-custom-nav]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var val = btn.getAttribute('data-custom-nav') || 'classic';
        if (portal) portal.setAttribute('data-nav', val);
        document.querySelectorAll('[data-custom-nav]').forEach(function (b) {
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
      });
    });
    document.querySelectorAll('[data-custom-svc]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var val = btn.getAttribute('data-custom-svc') || 'clean_civic';
        if (portal) portal.setAttribute('data-svc', val);
        document.querySelectorAll('[data-custom-svc]').forEach(function (b) {
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
        renderServices();
      });
    });

    var copyBtn = document.getElementById('demo-copy-link');
    if (copyBtn) {
      copyBtn.addEventListener('click', function () {
        var url = window.location.href;
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(url).then(function () {
            showToast('Link pratinjau preset ' + state.preset + ' disalin!');
          });
        } else {
          showToast(url);
        }
      });
    }

    var searchPill = document.getElementById('dp-search-pill');
    if (searchPill) {
      searchPill.addEventListener('click', function () {
        showToast('Pintasan pencarian Ctrl+K di WordPress memindai layanan, agenda sidang, dokumen KIP, dan berita.');
      });
    }

    var clock = document.getElementById('dp-clock');
    if (clock) {
      var now = new Date();
      clock.textContent = now.toLocaleDateString('id-ID', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
    }

    renderNewsAndAnnouncements();
    renderYoutube();
    renderZiExplorer();
    applyPreset(initial, true);
    applyTone('light');
    applyViewport('desktop');
    syncVersionMetadata();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
