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
    if (!viewport || !btnDesktop || !btnMobile) return;

    function setMode(mode) {
      var isMobile = mode === 'mobile';
      viewport.classList.toggle('is-mobile', isMobile);
      viewport.classList.toggle('is-desktop', !isMobile);
      btnDesktop.setAttribute('aria-pressed', isMobile ? 'false' : 'true');
      btnMobile.setAttribute('aria-pressed', isMobile ? 'true' : 'false');
    }

    btnDesktop.addEventListener('click', function () { setMode('desktop'); });
    btnMobile.addEventListener('click', function () { setMode('mobile'); });

    var presetBtns = document.querySelectorAll('[data-preset-pick]');
    var urlEl = document.getElementById('preview-preset-url');
    var navPill = document.getElementById('m-nav-pill');
    var kickerEl = document.getElementById('m-hero-kicker');
    var titleEl = document.getElementById('m-hero-title');
    var subEl = document.getElementById('m-hero-sub');
    var z1c1 = document.getElementById('m-z1-c1');
    var badgeEl = document.getElementById('m-preset-badge');

    var PRESET_META = {
      altair: {
        url: 'pa-satker.go.id · Opsi A Altair',
        pill: 'Navbar Klasik Zamrud-Emas',
        kicker: 'Opsi A · Altair · Minimalis Publik',
        title: 'The Judicial Registry — Portal Formal',
        sub: 'Sambutan PTSP di Atas Berita · Pimpinan Kompak + YouTube',
        z1c1: 'The Judicial Registry',
        badge: 'Style: Altair →'
      },
      baham: {
        url: 'pa-satker.go.id · Opsi B Baham',
        pill: 'Navbar Klasik Zamrud-Oranye',
        kicker: 'Opsi B · Baham · Bento Produktif',
        title: 'Ledger Layanan 01–08 & Live PTSP',
        sub: 'Kontras #056e4f + #ff9900 · Pimpinan & YouTube Sejajar',
        z1c1: 'Ledger Nomor 01–08',
        badge: 'Style: Baham →'
      },
      canopus: {
        url: 'pa-satker.go.id · Opsi C Canopus',
        pill: 'Logo Tengah · Khusus Canopus',
        kicker: 'Opsi C · Canopus · Editorial Slider',
        title: 'Slider Editorial & Band Zamrud Layanan',
        sub: 'Sambutan PTSP di Atas Berita · Pimpinan Kompak + YouTube Playlist',
        z1c1: 'Band Zamrud Canopus',
        badge: 'Style: Canopus →'
      }
    };

    presetBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var key = btn.getAttribute('data-preset-pick') || 'canopus';
        var m = PRESET_META[key] || PRESET_META.canopus;
        viewport.setAttribute('data-preset', key);
        presetBtns.forEach(function (b) {
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
        if (urlEl) urlEl.textContent = m.url;
        if (navPill) navPill.textContent = m.pill;
        if (kickerEl) kickerEl.textContent = m.kicker;
        if (titleEl) titleEl.textContent = m.title;
        if (subEl) subEl.textContent = m.sub;
        if (z1c1) z1c1.textContent = m.z1c1;
        if (badgeEl) badgeEl.textContent = m.badge;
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
    initTabGroups();
    initCopyButtons();
    syncVersionMetadata();
    initReveal();
  });
})();
