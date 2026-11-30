/**
 * PA SINOVA Community Directory Worker (Opt-In Sukarela)
 *
 * Sumber terbuka & transparan — hanya mencatat 4 metadata publik situs yang
 * secara eksplisit memilih "Setuju & Daftarkan" di WP Admin (default OFF):
 *   1. Nama Satker (satker_name)
 *   2. Domain situs (domain)
 *   3. Versi & build PA SINOVA (version, build, runtime_mode)
 *   4. Versi PHP & WordPress (php_version, wp_version)
 *
 * TIDAK menyimpan alamat IP, kredensial, isi database perkara, maupun akses balik.
 */

const REPO_URL = "https://github.com/kang-devlp/pa-wordpress-sinova-starter";
const COOKIE_NAME = "pa_sinova_dash";
const MAX_BODY_BYTES = 4096;
const RECORD_TTL_SECONDS = 180 * 86400; // 180 hari otomatis kadaluarsa jika tidak aktif

const SECURITY_HEADERS = {
  "X-Content-Type-Options": "nosniff",
  "X-Frame-Options": "DENY",
  "Referrer-Policy": "no-referrer",
  "Cache-Control": "no-store, max-age=0",
};

function jsonResponse(data, status = 200, extraHeaders = {}) {
  return new Response(JSON.stringify(data, null, 2), {
    status,
    headers: {
      "Content-Type": "application/json; charset=UTF-8",
      ...SECURITY_HEADERS,
      ...extraHeaders,
    },
  });
}

function htmlResponse(html, status = 200, extraHeaders = {}) {
  return new Response(html, {
    status,
    headers: {
      "Content-Type": "text/html; charset=UTF-8",
      "Content-Security-Policy": "default-src 'none'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none';",
      ...SECURITY_HEADERS,
      ...extraHeaders,
    },
  });
}

function escapeHtml(val) {
  return String(val ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

function cleanText(val, maxLen) {
  return String(val ?? "")
    .replace(/[\x00-\x1F\x7F<>]/g, " ")
    .replace(/\s+/g, " ")
    .trim()
    .slice(0, maxLen);
}

function normalizeDomain(raw) {
  let s = String(raw ?? "").trim().toLowerCase();
  s = s.replace(/^https?:\/\//, "").split("/")[0].split("?")[0].split("#")[0];
  s = s.replace(/:\d+$/, "").replace(/\.+$/, "");
  if (s.length < 3 || s.length > 190) return "";
  if (!/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/.test(s)) {
    return "";
  }
  return s;
}

function isLocalDevHost(domain) {
  if (!domain) return true;
  if (domain === "localhost" || domain === "127.0.0.1" || domain === "::1") return true;
  if (!domain.includes(".")) return true;
  if (/\.(local|localhost|test|invalid|internal)$/i.test(domain)) return true;
  if (/^(10\.|192\.168\.|127\.|172\.(1[6-9]|2\d|3[01])\.)/.test(domain)) return true;
  return false;
}

async function readBoundedText(request, maxBytes = MAX_BODY_BYTES) {
  const lenHdr = Number(request.headers.get("Content-Length") || "0");
  if (Number.isFinite(lenHdr) && lenHdr > maxBytes) {
    throw Object.assign(new Error("Payload too large"), { httpStatus: 413 });
  }
  if (!request.body) return "";
  const reader = request.body.getReader();
  const chunks = [];
  let total = 0;
  try {
    while (true) {
      const { done, value } = await reader.read();
      if (done) break;
      total += value.byteLength;
      if (total > maxBytes) {
        await reader.cancel();
        throw Object.assign(new Error("Payload too large"), { httpStatus: 413 });
      }
      chunks.push(value);
    }
  } finally {
    reader.releaseLock();
  }
  const merged = new Uint8Array(total);
  let offset = 0;
  for (const chunk of chunks) {
    merged.set(chunk, offset);
    offset += chunk.byteLength;
  }
  return new TextDecoder().decode(merged);
}

async function readBoundedJson(request) {
  const raw = await readBoundedText(request, MAX_BODY_BYTES);
  if (!raw.trim()) return {};
  try {
    const parsed = JSON.parse(raw);
    return parsed && typeof parsed === "object" && !Array.isArray(parsed) ? parsed : {};
  } catch {
    throw Object.assign(new Error("Invalid JSON"), { httpStatus: 400 });
  }
}

async function sha256Bytes(text) {
  const buf = await crypto.subtle.digest("SHA-256", new TextEncoder().encode(String(text)));
  return new Uint8Array(buf);
}

async function sha256Hex(text) {
  const bytes = await sha256Bytes(text);
  return Array.from(bytes).map((b) => b.toString(16).padStart(2, "0")).join("");
}

async function timingSafeMatches(provided, expected) {
  if (!expected || !provided) return false;
  const [a, b] = await Promise.all([sha256Bytes(provided), sha256Bytes(expected)]);
  return crypto.subtle.timingSafeEqual(a, b);
}

function getCookie(request, name) {
  const hdr = request.headers.get("Cookie") || "";
  for (const part of hdr.split(";")) {
    const idx = part.indexOf("=");
    if (idx === -1) continue;
    const k = part.slice(0, idx).trim();
    if (k === name) {
      return decodeURIComponent(part.slice(idx + 1).trim());
    }
  }
  return "";
}

async function expectedSessionToken(env) {
  const key = String(env.DASHBOARD_KEY || "");
  if (!key) return "";
  return sha256Hex("pa-sinova-dash-v1:" + key);
}

async function isAuthorized(request, env) {
  const expectedKey = String(env.DASHBOARD_KEY || "");
  if (!expectedKey) return false;

  const auth = request.headers.get("Authorization") || "";
  if (auth.startsWith("Bearer ")) {
    const bearer = auth.slice(7).trim();
    if (await timingSafeMatches(bearer, expectedKey)) return true;
  }

  const cookieVal = getCookie(request, COOKIE_NAME);
  if (cookieVal) {
    const expectedCookie = await expectedSessionToken(env);
    if (await timingSafeMatches(cookieVal, expectedCookie)) return true;
  }
  return false;
}

async function fetchAllSites(env) {
  const items = [];
  let cursor;
  let pages = 0;
  do {
    const page = await env.SINOVA_KV.list({ prefix: "site:", cursor, limit: 1000 });
    for (const key of page.keys) {
      let rec = key.metadata && typeof key.metadata === "object" ? key.metadata : null;
      if (!rec || !rec.domain) {
        rec = await env.SINOVA_KV.get(key.name, "json");
      }
      if (rec && rec.domain) {
        items.push({
          domain: String(rec.domain),
          satker_name: String(rec.satker_name || rec.domain),
          version: String(rec.version || "-"),
          build: String(rec.build || ""),
          php_version: String(rec.php_version || "-"),
          wp_version: String(rec.wp_version || "-"),
          runtime_mode: String(rec.runtime_mode || "plugin"),
          first_seen: String(rec.first_seen || ""),
          last_seen: String(rec.last_seen || ""),
          ping_count: Number(rec.ping_count || 1),
        });
      }
    }
    cursor = page.list_complete ? undefined : page.cursor;
    pages++;
  } while (cursor && pages < 5);

  items.sort((a, b) => (b.last_seen || "").localeCompare(a.last_seen || ""));
  return items;
}

function summarizeSites(sites) {
  const byVersion = {};
  const byPhp = {};
  for (const s of sites) {
    const verKey = s.build ? `${s.version} (${s.build})` : s.version;
    byVersion[verKey] = (byVersion[verKey] || 0) + 1;
    const phpKey = s.php_version || "-";
    byPhp[phpKey] = (byPhp[phpKey] || 0) + 1;
  }
  const sortEntries = (obj) =>
    Object.entries(obj).sort((a, b) => b[1] - a[1] || a[0].localeCompare(b[0]));

  return {
    total: sites.length,
    target_milestone: 5,
    target_reached: sites.length > 5,
    by_version: Object.fromEntries(sortEntries(byVersion)),
    by_php: Object.fromEntries(sortEntries(byPhp)),
  };
}

function formatWib(isoStr) {
  if (!isoStr) return "-";
  const d = new Date(isoStr);
  if (Number.isNaN(d.getTime())) return isoStr;
  return (
    new Intl.DateTimeFormat("id-ID", {
      timeZone: "Asia/Jakarta",
      day: "2-digit",
      month: "short",
      year: "numeric",
      hour: "2-digit",
      minute: "2-digit",
      hour12: false,
    }).format(d) + " WIB"
  );
}

function renderLoginHtml(errMsg = "") {
  return `<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Masuk · Dashboard Direktori PA SINOVA</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:linear-gradient(135deg,#022c22 0%,#043927 55%,#065f46 100%);color:#0f172a}
  .card{width:100%;max-width:410px;background:#fff;border-radius:16px;border:1px solid #C9A227;border-top:5px solid #C9A227;padding:26px 24px;box-shadow:0 24px 54px rgba(0,0,0,.35)}
  .badge{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;background:#ecfdf5;border:1px solid #86efac;color:#043927;font-size:11px;font-weight:800;letter-spacing:.04em;margin-bottom:10px}
  h1{margin:0 0 6px;font-size:20px;color:#043927}
  p{margin:0 0 18px;font-size:13px;color:#475569;line-height:1.5}
  label{display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:6px}
  input[type=password]{width:100%;padding:11px 13px;border:1.5px solid #cbd5e1;border-radius:10px;font-size:14px;outline:none}
  input[type=password]:focus{border-color:#056e4f;box-shadow:0 0 0 3px rgba(5,110,79,.16)}
  button{width:100%;margin-top:14px;padding:11px 16px;border:none;border-radius:10px;background:linear-gradient(135deg,#033022 0%,#056e4f 100%);color:#fde68a;font-size:14px;font-weight:800;cursor:pointer;border:1px solid #C9A227}
  button:hover{filter:brightness(1.08)}
  .err{margin-bottom:14px;padding:10px 12px;border-radius:9px;background:#fef2f2;border:1px solid #fca5a5;color:#991b1b;font-size:12.5px;font-weight:600}
  .foot{margin-top:16px;padding-top:12px;border-top:1px solid #e2e8f0;font-size:11.5px;color:#64748b}
  a{color:#056e4f;font-weight:700;text-decoration:none}
</style>
</head>
<body>
  <main class="card">
    <span class="badge">🛡️ OPT-IN KOMUNITAS PA SINOVA</span>
    <h1>Dashboard Pemantauan Satker</h1>
    <p>Masukkan kunci akses rahasia Anda untuk memantau jumlah satker Pengadilan Agama dan sebaran versi PA SINOVA yang mendaftar secara sukarela.</p>
    ${errMsg ? `<div class="err">${escapeHtml(errMsg)}</div>` : ""}
    <form method="post" action="/dashboard/login">
      <label for="dash-key">Kunci Dashboard (DASHBOARD_KEY)</label>
      <input id="dash-key" name="key" type="password" required autocomplete="current-password" placeholder="Masukkan kunci rahasia...">
      <button type="submit">Buka Dashboard Pemantauan →</button>
    </form>
    <div class="foot">Endpoint publik transparan: <a href="/health">/health</a> · Kode sumber terbuka di GitHub.</div>
  </main>
</body>
</html>`;
}

function renderDashboardHtml(sites, summary) {
  const total = summary.total;
  const pct = Math.min(100, Math.round((total / 6) * 100));
  const targetHit = total > 5;
  const topVer = Object.entries(summary.by_version)[0]?.[0] || "-";
  const topPhp = Object.entries(summary.by_php)[0]?.[0] || "-";

  const renderBars = (obj, colorClass) => {
    const entries = Object.entries(obj);
    if (!entries.length) {
      return '<p style="margin:0;color:#64748b;font-size:12.5px;">Belum ada satker yang mendaftar sukarela.</p>';
    }
    const maxVal = Math.max(1, ...entries.map(([, c]) => c));
    return entries
      .map(([lbl, count]) => {
        const w = Math.max(6, Math.round((count / maxVal) * 100));
        return `<div class="bar-row">
          <div class="bar-meta"><strong>${escapeHtml(lbl)}</strong><span>${count} satker</span></div>
          <div class="bar-track"><div class="bar-fill ${colorClass}" style="width:${w}%"></div></div>
        </div>`;
      })
      .join("");
  };

  const rowsHtml = sites.length
    ? sites
        .map(
          (s, idx) => `<tr data-search="${escapeHtml((s.satker_name + " " + s.domain + " " + s.version + " " + s.php_version).toLowerCase())}">
            <td>${idx + 1}</td>
            <td><strong>${escapeHtml(s.satker_name)}</strong></td>
            <td><a href="https://${escapeHtml(s.domain)}/" target="_blank" rel="noopener noreferrer">${escapeHtml(s.domain)} ↗</a></td>
            <td><span class="ver-pill">v${escapeHtml(s.version)}</span>${s.build ? ` <small class="muted">${escapeHtml(s.build)}</small>` : ""}</td>
            <td><code>${escapeHtml(s.runtime_mode)}</code></td>
            <td>PHP ${escapeHtml(s.php_version)} · WP ${escapeHtml(s.wp_version)}</td>
            <td>${escapeHtml(formatWib(s.first_seen))}</td>
            <td>${escapeHtml(formatWib(s.last_seen))}</td>
            <td>
              <form method="post" action="/dashboard/delete" style="margin:0" onsubmit="return confirm('Hapus ${escapeHtml(s.domain)} dari daftar direktori?');">
                <input type="hidden" name="domain" value="${escapeHtml(s.domain)}">
                <button type="submit" class="btn-del" title="Hapus entri">✕</button>
              </form>
            </td>
          </tr>`
        )
        .join("")
    : '<tr><td colspan="9" style="text-align:center;padding:28px;color:#64748b;">Belum ada satker yang menekan <strong>Setuju &amp; Daftarkan</strong> pada banner Direktori Komunitas PA SINOVA.</td></tr>';

  return `<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard Direktori Satker · PA SINOVA</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f1f5f3;color:#0f172a}
  .top{background:linear-gradient(135deg,#022c22 0%,#056e4f 100%);color:#fff;border-bottom:4px solid #C9A227;padding:18px 22px}
  .wrap{max-width:1200px;margin:0 auto}
  .top-in{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px}
  .top h1{margin:0;font-size:20px;display:flex;align-items:center;gap:8px}
  .top p{margin:4px 0 0;font-size:12.5px;color:#a7f3d0}
  .top-acts{display:flex;gap:8px;align-items:center}
  .btn{display:inline-flex;align-items:center;gap:5px;padding:7px 13px;border-radius:9px;border:1px solid rgba(255,255,255,.3);background:rgba(255,255,255,.12);color:#fff;font-size:12.5px;font-weight:700;text-decoration:none;cursor:pointer}
  .btn:hover{background:rgba(255,255,255,.22)}
  .btn-gold{background:linear-gradient(135deg,#f3d06b,#C9A227);color:#022c22;border-color:#fde68a}
  .main{padding:20px 18px 42px}
  .milestone{background:#fff;border:1.5px solid ${targetHit ? "#16a34a" : "#C9A227"};border-left:5px solid ${targetHit ? "#16a34a" : "#C9A227"};border-radius:12px;padding:14px 18px;margin-bottom:16px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px}
  .m-track{width:240px;max-width:100%;height:10px;background:#e2e8f0;border-radius:999px;overflow:hidden;margin-top:6px}
  .m-fill{height:100%;background:${targetHit ? "#16a34a" : "linear-gradient(90deg,#056e4f,#C9A227)"};width:${pct}%}
  .kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:16px}
  .kpi{background:#fff;border:1px solid #cbd5e1;border-top:3px solid #056e4f;border-radius:12px;padding:14px 16px}
  .kpi small{display:block;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:#64748b}
  .kpi strong{display:block;font-size:26px;font-weight:900;color:#043927;margin-top:4px}
  .grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px;margin-bottom:16px}
  .panel{background:#fff;border:1px solid #cbd5e1;border-radius:12px;padding:16px 18px}
  .panel h2{margin:0 0 12px;font-size:14.5px;color:#043927}
  .bar-row{margin-bottom:9px}
  .bar-meta{display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px}
  .bar-track{height:8px;border-radius:999px;background:#e2e8f0;overflow:hidden}
  .bar-fill{height:100%;border-radius:999px;background:#056e4f}
  .bar-fill.gold{background:#C9A227}
  .tbl-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}
  .search{padding:8px 12px;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;min-width:240px}
  .tbl-wrap{overflow-x:auto}
  table{width:100%;border-collapse:collapse;font-size:12.5px}
  th,td{padding:10px 9px;border-bottom:1px solid #e2e8f0;text-align:left;vertical-align:middle}
  th{background:#f8fafc;font-size:11.5px;color:#475569;text-transform:uppercase;letter-spacing:.03em}
  a{color:#056e4f;font-weight:700;text-decoration:none}
  a:hover{text-decoration:underline}
  .ver-pill{display:inline-block;padding:2px 8px;border-radius:999px;background:#ecfdf5;border:1px solid #86efac;color:#043927;font-weight:800;font-size:11.5px}
  .muted{color:#64748b;font-size:11px}
  .btn-del{border:1px solid #fecaca;background:#fef2f2;color:#b91c1c;border-radius:6px;width:26px;height:26px;cursor:pointer;font-weight:800}
  .btn-del:hover{background:#dc2626;color:#fff;border-color:#dc2626}
</style>
</head>
<body>
  <header class="top">
    <div class="wrap top-in">
      <div>
        <h1>🏛️ Direktori Komunitas PA SINOVA</h1>
        <p>Pemantauan sebaran versi sukarela (Opt-In Murni · Cloudflare Workers + KV Gratis · Tanpa IP/Data Sensitif)</p>
      </div>
      <div class="top-acts">
        <a href="/dashboard" class="btn btn-gold">↻ Muat Ulang</a>
        <form method="post" action="/dashboard/logout" style="margin:0"><button type="submit" class="btn">Keluar</button></form>
      </div>
    </div>
  </header>
  <main class="wrap main">
    <section class="milestone">
      <div>
        <strong style="font-size:15px;color:${targetHit ? "#15803d" : "#78350f"}">${targetHit ? `🎉 Target > 5 Satker Tercapai! (${total} Satker Aktif)` : `🎯 Target Penyemangat: ${total} dari 6 Satker (> 5 Satker)`}</strong>
        <div style="font-size:12.5px;color:#475569;margin-top:2px;">Hanya satker Pengadilan Agama yang secara sukarela mengklik <em>Setuju &amp; Daftarkan</em> di SINOVA Hub yang muncul di sini.</div>
      </div>
      <div>
        <div style="font-size:11.5px;font-weight:800;color:#475569;text-align:right;">Progress: ${total} satker</div>
        <div class="m-track"><div class="m-fill"></div></div>
      </div>
    </section>

    <section class="kpis">
      <div class="kpi"><small>Total Satker Terdaftar</small><strong>${total}</strong></div>
      <div class="kpi"><small>Versi Paling Banyak</small><strong style="font-size:20px">${escapeHtml(topVer)}</strong></div>
      <div class="kpi"><small>Versi PHP Dominan</small><strong style="font-size:20px">${topPhp === "-" ? "-" : `PHP ${escapeHtml(topPhp)}`}</strong></div>
      <div class="kpi"><small>Retensi Data Aktif</small><strong style="font-size:20px">180 Hari</strong></div>
    </section>

    <section class="grid2">
      <div class="panel"><h2>📦 Sebaran Versi PA SINOVA</h2>${renderBars(summary.by_version, "")}</div>
      <div class="panel"><h2>🐘 Sebaran Versi PHP Server</h2>${renderBars(summary.by_php, "gold")}</div>
    </section>

    <section class="panel">
      <div class="tbl-head">
        <h2 style="margin:0;">📋 Daftar Satker Pengadilan Agama (${total})</h2>
        <input type="search" id="pa-filter" class="search" placeholder="Cari nama PA, domain, atau versi...">
      </div>
      <div class="tbl-wrap">
        <table>
          <thead><tr><th>#</th><th>Nama Satker</th><th>Domain</th><th>Versi &amp; Build</th><th>Mode</th><th>Lingkungan</th><th>Pertama Daftar</th><th>Aktif Terakhir</th><th>Aksi</th></tr></thead>
          <tbody id="pa-rows">${rowsHtml}</tbody>
        </table>
      </div>
    </section>
  </main>
  <script>
    (function(){
      var inp = document.getElementById('pa-filter');
      var rows = Array.from(document.querySelectorAll('#pa-rows tr[data-search]'));
      if (!inp || !rows.length) return;
      inp.addEventListener('input', function(){
        var q = (inp.value || '').trim().toLowerCase();
        rows.forEach(function(tr){
          tr.style.display = (!q || tr.getAttribute('data-search').indexOf(q) !== -1) ? '' : 'none';
        });
      });
    })();
  </script>
</body>
</html>`;
}

export default {
  async fetch(request, env, ctx) {
    try {
      const url = new URL(request.url);
      const path = url.pathname.replace(/\/+$/, "") || "/";

      if (path === "/" || path === "/health") {
        return jsonResponse({
          ok: true,
          service: "pa-sinova-directory",
          policy: "strict-opt-in-only (default OFF in WP plugin)",
          stored_fields: ["satker_name", "domain", "version", "build", "php_version", "wp_version", "runtime_mode", "first_seen", "last_seen"],
          excluded_data: ["ip_address", "passwords", "database_content", "user_accounts", "remote_access"],
          retention_days: 180,
          source: REPO_URL,
          dashboard: "/dashboard",
        });
      }

      if (path === "/v1/ping" && request.method === "POST") {
        const body = await readBoundedJson(request);
        const domain = normalizeDomain(body.domain);
        if (!domain) {
          return jsonResponse({ ok: false, error: "Invalid domain" }, 400);
        }
        if (isLocalDevHost(domain)) {
          return jsonResponse({ ok: true, skipped: "local_dev", domain });
        }
        const siteId = cleanText(body.site_id, 64).replace(/[^a-zA-Z0-9_-]/g, "");
        if (siteId.length < 8) {
          return jsonResponse({ ok: false, error: "Invalid site_id" }, 400);
        }

        const key = `site:${domain}`;
        const existing = await env.SINOVA_KV.get(key, "json");
        const nowIso = new Date().toISOString();
        const modeRaw = cleanText(body.runtime_mode, 16);
        const runtimeMode = modeRaw === "mu-plugin" ? "mu-plugin" : "plugin";

        const metaRecord = {
          domain,
          satker_name: cleanText(body.satker_name, 120) || domain,
          version: cleanText(body.version, 24) || "unknown",
          build: cleanText(body.build, 24),
          php_version: cleanText(body.php_version, 16) || "-",
          wp_version: cleanText(body.wp_version, 16) || "-",
          runtime_mode: runtimeMode,
          first_seen: existing && existing.first_seen ? String(existing.first_seen) : nowIso,
          last_seen: nowIso,
          ping_count: (existing && Number(existing.ping_count)) ? Number(existing.ping_count) + 1 : 1,
        };

        const fullRecord = { ...metaRecord, site_id: siteId };
        await env.SINOVA_KV.put(key, JSON.stringify(fullRecord), {
          expirationTtl: RECORD_TTL_SECONDS,
          metadata: metaRecord,
        });

        console.log(JSON.stringify({ event: "satker_ping", domain, version: metaRecord.version, build: metaRecord.build, php: metaRecord.php_version }));
        return jsonResponse({ ok: true, registered: true, domain, version: metaRecord.version, last_seen: nowIso });
      }

      if (path === "/v1/unregister" && request.method === "POST") {
        const body = await readBoundedJson(request);
        const domain = normalizeDomain(body.domain);
        const siteId = cleanText(body.site_id, 64).replace(/[^a-zA-Z0-9_-]/g, "");
        if (!domain || siteId.length < 8) {
          return jsonResponse({ ok: false, error: "Invalid request" }, 400);
        }
        const key = `site:${domain}`;
        const existing = await env.SINOVA_KV.get(key, "json");
        if (!existing) {
          return jsonResponse({ ok: true, unregistered: false, reason: "not_found" });
        }
        if (!(await timingSafeMatches(siteId, String(existing.site_id || "")))) {
          return jsonResponse({ ok: false, error: "Forbidden" }, 403);
        }
        await env.SINOVA_KV.delete(key);
        console.log(JSON.stringify({ event: "satker_unregister", domain }));
        return jsonResponse({ ok: true, unregistered: true, domain });
      }

      if (path === "/dashboard/login" && request.method === "POST") {
        const raw = await readBoundedText(request, 2048);
        const params = new URLSearchParams(raw);
        const provided = String(params.get("key") || "");
        const expected = String(env.DASHBOARD_KEY || "");
        if (!(await timingSafeMatches(provided, expected))) {
          return htmlResponse(renderLoginHtml("Kunci dashboard tidak cocok."), 401);
        }
        const tok = await expectedSessionToken(env);
        return new Response(null, {
          status: 303,
          headers: {
            Location: "/dashboard",
            "Set-Cookie": `${COOKIE_NAME}=${encodeURIComponent(tok)}; HttpOnly; Secure; SameSite=Strict; Path=/; Max-Age=2592000`,
            ...SECURITY_HEADERS,
          },
        });
      }

      if (path === "/dashboard/logout" && request.method === "POST") {
        return new Response(null, {
          status: 303,
          headers: {
            Location: "/dashboard",
            "Set-Cookie": `${COOKIE_NAME}=; HttpOnly; Secure; SameSite=Strict; Path=/; Max-Age=0`,
            ...SECURITY_HEADERS,
          },
        });
      }

      if (path === "/dashboard/delete" && request.method === "POST") {
        if (!(await isAuthorized(request, env))) {
          return htmlResponse(renderLoginHtml("Sesi habis, silakan masuk ulang."), 401);
        }
        const raw = await readBoundedText(request, 2048);
        const params = new URLSearchParams(raw);
        const domain = normalizeDomain(params.get("domain"));
        if (domain) {
          await env.SINOVA_KV.delete(`site:${domain}`);
          console.log(JSON.stringify({ event: "dashboard_delete", domain }));
        }
        return new Response(null, {
          status: 303,
          headers: { Location: "/dashboard", ...SECURITY_HEADERS },
        });
      }

      if (path === "/api/stats" && request.method === "GET") {
        if (!(await isAuthorized(request, env))) {
          return jsonResponse({ ok: false, error: "Unauthorized" }, 401);
        }
        const sites = await fetchAllSites(env);
        const summary = summarizeSites(sites);
        return jsonResponse({ ok: true, ...summary, sites });
      }

      if (path === "/dashboard" && request.method === "GET") {
        const qKey = url.searchParams.get("key") || "";
        if (qKey) {
          if (await timingSafeMatches(qKey, String(env.DASHBOARD_KEY || ""))) {
            const tok = await expectedSessionToken(env);
            return new Response(null, {
              status: 302,
              headers: {
                Location: "/dashboard",
                "Set-Cookie": `${COOKIE_NAME}=${encodeURIComponent(tok)}; HttpOnly; Secure; SameSite=Strict; Path=/; Max-Age=2592000`,
                ...SECURITY_HEADERS,
              },
            });
          }
          return htmlResponse(renderLoginHtml("Kunci akses dari URL tidak valid."), 401);
        }

        if (!(await isAuthorized(request, env))) {
          return htmlResponse(renderLoginHtml());
        }
        const sites = await fetchAllSites(env);
        const summary = summarizeSites(sites);
        return htmlResponse(renderDashboardHtml(sites, summary));
      }

      return jsonResponse({ ok: false, error: "Not found" }, 404);
    } catch (err) {
      const status = err && err.httpStatus ? err.httpStatus : 500;
      const msg = err instanceof Error ? err.message : "Internal error";
      console.error(JSON.stringify({ event: "worker_error", status, error: msg }));
      return jsonResponse({ ok: false, error: status === 500 ? "Internal server error" : msg }, status);
    }
  },
};
