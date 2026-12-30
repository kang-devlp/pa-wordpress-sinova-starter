/**
 * PA SINOVA Community Directory Worker (Opt-In Sukarela)
 *
 * Sumber terbuka & transparan — hanya mencatat metadata publik situs yang
 * secara eksplisit memilih "Setuju & Daftarkan" di WP Admin (default OFF):
 *   1. Nama Satker (satker_name)
 *   2. Domain situs (domain)
 *   3. Versi, build & paket tampilan PA SINOVA (version, build, runtime_mode, theme_preset, navbar_style)
 *   4. Versi PHP & WordPress (php_version, wp_version)
 *
 * TIDAK menyimpan alamat IP, kredensial, isi database perkara, maupun akses balik.
 */

const REPO_URL = "https://github.com/kang-devlp/pa-wordpress-sinova-starter";
const COOKIE_NAME = "pa_sinova_dash";
const MAX_BODY_BYTES = 4096;
const RECORD_TTL_SECONDS = 180 * 86400; // 180 hari otomatis kadaluarsa jika tidak aktif
const SYNC_MAX_SITES_PER_RUN = 15; // Jaga tetap di bawah batas 50 subrequest Workers Free
const STAGING_SUBDOMAIN_PREFIXES = new Set([
  "migrasi", "staging", "dev", "baru", "new", "new-web", "beta", "demo",
  "test", "web", "website", "portal", "wp", "wd", "abw", "blog",
  "latihan", "nova", "sinova", "lama", "old", "simulasi", "trial",
]);

const VALID_THEME_PRESETS = new Set([
  "altair", "baham", "canopus", "elnath", "fomalhaut", "sirius", "custom", "adoption",
]);

const THEME_LABELS = {
  altair: "Opsi A · Altair",
  baham: "Opsi B · Baham",
  canopus: "Opsi C · Canopus",
  elnath: "Opsi E · Elnath",
  fomalhaut: "Opsi F · Fomalhaut",
  sirius: "Sirius ★ Spesial",
  custom: "Custom Satker",
  adoption: "Mode Adopsi",
};

function normalizeThemePreset(raw) {
  const k = String(raw ?? "").trim().toLowerCase().replace(/[^a-z0-9_-]/g, "");
  if (k === "deneb") return "sirius";
  if (k === "vega") return "elnath";
  return VALID_THEME_PRESETS.has(k) ? k : "";
}

function getThemeLabel(presetKey) {
  const norm = normalizeThemePreset(presetKey);
  return norm ? (THEME_LABELS[norm] || norm) : "Belum Terdeteksi";
}

function detectThemeFromHtml(html, isSinova) {
  const src = String(html || "");
  if (!src) return "";
  const bodyMatch = src.match(/<body\b[^>]*class\s*=\s*(?:"([^"]*)"|'([^']*)')[^>]*>/i);
  const bodyCls = bodyMatch ? String(bodyMatch[1] || bodyMatch[2] || "") : "";
  if (!bodyCls) return "";

  const mPreset = bodyCls.match(/\bpa-preset-(altair|baham|canopus|elnath|fomalhaut|sirius|custom|deneb|vega)\b/i);
  if (mPreset) {
    const p = normalizeThemePreset(mPreset[1]);
    if (p) return p;
  }
  if (/\bpa-nav-style-inline_bar\b/i.test(bodyCls)) return "elnath";
  if (/\bpa-nav-style-clean_flat\b/i.test(bodyCls)) return "sirius";
  if (/\bpa-nav-style-ma_centered\b/i.test(bodyCls)) return "canopus";
  if (/\bpa-custom-colors\b/i.test(bodyCls)) return "custom";
  if (/\bpa-nav-style-classic\b/i.test(bodyCls) && /\bpa-scroll-fx-reveal\b/i.test(bodyCls)) return "altair";
  if (/\bpa-nav-style-classic\b/i.test(bodyCls)) return "baham";
  if (isSinova && !/\bpa-sinova-portal\b/i.test(bodyCls)) return "adoption";
  return "";
}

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

async function fetchAllSites(env, includeSiteId = false) {
  const items = [];
  let cursor;
  let pages = 0;
  do {
    const page = await env.SINOVA_KV.list({ prefix: "site:", cursor, limit: 1000 });
    for (const key of page.keys) {
      let rec = (!includeSiteId && key.metadata && typeof key.metadata === "object") ? key.metadata : null;
      if (!rec || !rec.domain) {
        rec = await env.SINOVA_KV.get(key.name, "json");
      }
      if (rec && rec.domain) {
        const out = {
          domain: String(rec.domain),
          satker_name: String(rec.satker_name || rec.domain),
          version: String(rec.version || "-"),
          build: String(rec.build || ""),
          php_version: String(rec.php_version || "-"),
          wp_version: String(rec.wp_version || "-"),
          runtime_mode: String(rec.runtime_mode || "plugin"),
          theme_preset: normalizeThemePreset(rec.theme_preset),
          navbar_style: cleanText(rec.navbar_style, 24),
          first_seen: String(rec.first_seen || ""),
          last_seen: String(rec.last_seen || ""),
          ping_count: Number(rec.ping_count || 1),
          migrated_from: String(rec.migrated_from || ""),
          live_status: String(rec.live_status || ""),
          last_checked: String(rec.last_checked || ""),
          site_id_hash: String(rec.site_id_hash || ""),
        };
        if (includeSiteId && rec.site_id) {
          out.site_id = String(rec.site_id);
        }
        items.push(out);
      }
    }
    cursor = page.list_complete ? undefined : page.cursor;
    pages++;
  } while (cursor && pages < 5);

  items.sort((a, b) => (b.last_seen || "").localeCompare(a.last_seen || ""));
  return items;
}

function isStagingSubdomain(domain) {
  const labels = String(domain || "").split(".").filter(Boolean);
  if (labels.length < 4) return false;
  if (STAGING_SUBDOMAIN_PREFIXES.has(labels[0])) return true;
  return String(domain || "").endsWith(".go.id") && labels[0] !== "www" && labels[0] !== "ppid";
}

function getParentDomainCandidates(domain) {
  const d = normalizeDomain(domain);
  const labels = d.split(".").filter(Boolean);
  if (labels.length < 4 || labels[0] === "www") return [];
  if (!STAGING_SUBDOMAIN_PREFIXES.has(labels[0]) && !d.endsWith(".go.id")) {
    return [];
  }
  const parent = labels.slice(1).join(".");
  if (!parent || isLocalDevHost(parent)) return [];
  return [parent, `www.${parent}`];
}

function buildMetaRecord(fullRec) {
  return {
    domain: String(fullRec.domain),
    satker_name: String(fullRec.satker_name || fullRec.domain),
    version: String(fullRec.version || "unknown"),
    build: String(fullRec.build || ""),
    php_version: String(fullRec.php_version || "-"),
    wp_version: String(fullRec.wp_version || "-"),
    runtime_mode: fullRec.runtime_mode === "mu-plugin" ? "mu-plugin" : "plugin",
    theme_preset: normalizeThemePreset(fullRec.theme_preset),
    navbar_style: cleanText(fullRec.navbar_style, 24),
    first_seen: String(fullRec.first_seen || ""),
    last_seen: String(fullRec.last_seen || ""),
    ping_count: Number(fullRec.ping_count || 1),
    migrated_from: String(fullRec.migrated_from || ""),
    live_status: String(fullRec.live_status || ""),
    last_checked: String(fullRec.last_checked || ""),
    site_id_hash: String(fullRec.site_id_hash || ""),
  };
}

async function saveSiteRecord(env, domain, fullRec, siteIdHash) {
  const record = { ...fullRec, domain, site_id_hash: siteIdHash || String(fullRec.site_id_hash || "") };
  const metaRecord = buildMetaRecord(record);
  await env.SINOVA_KV.put(`site:${domain}`, JSON.stringify(record), {
    expirationTtl: RECORD_TTL_SECONDS,
    metadata: metaRecord,
  });
  if (record.site_id_hash) {
    await env.SINOVA_KV.put(
      `sid:${record.site_id_hash}`,
      JSON.stringify({ domain, updated_at: record.last_seen || new Date().toISOString() }),
      { expirationTtl: RECORD_TTL_SECONDS }
    );
  }
}

function mergeSiteRecords(targetRec, sourceRec, newDomain, migratedFrom) {
  const tSeen = String(targetRec?.last_seen || "");
  const sSeen = String(sourceRec?.last_seen || "");
  const newer = sSeen > tSeen ? sourceRec : targetRec;
  const tFirst = String(targetRec?.first_seen || "");
  const sFirst = String(sourceRec?.first_seen || "");
  const firstSeen = (tFirst && sFirst) ? (tFirst < sFirst ? tFirst : sFirst) : (tFirst || sFirst);
  const tName = String(targetRec?.satker_name || "");
  const sName = String(sourceRec?.satker_name || "");
  const pickName = (tName && tName !== targetRec?.domain) ? tName : (sName && sName !== sourceRec?.domain ? sName : (tName || sName || newDomain));
  const combinedCount = Number(targetRec?.ping_count || 0) + Number(sourceRec?.ping_count || 0);

  return {
    domain: newDomain,
    satker_name: pickName,
    version: String(newer?.version || "unknown"),
    build: String(newer?.build || ""),
    php_version: String(newer?.php_version || "-"),
    wp_version: String(newer?.wp_version || "-"),
    runtime_mode: newer?.runtime_mode === "mu-plugin" ? "mu-plugin" : "plugin",
    theme_preset: normalizeThemePreset(newer?.theme_preset) || normalizeThemePreset(targetRec?.theme_preset) || normalizeThemePreset(sourceRec?.theme_preset),
    navbar_style: cleanText(newer?.navbar_style || targetRec?.navbar_style || sourceRec?.navbar_style, 24),
    first_seen: firstSeen,
    last_seen: sSeen > tSeen ? sSeen : tSeen,
    ping_count: Math.max(1, combinedCount),
    site_id: String(targetRec?.site_id || sourceRec?.site_id || ""),
    site_id_hash: String(targetRec?.site_id_hash || sourceRec?.site_id_hash || ""),
    migrated_from: String(migratedFrom || targetRec?.migrated_from || sourceRec?.migrated_from || ""),
    live_status: String(targetRec?.live_status || ""),
    last_checked: String(targetRec?.last_checked || ""),
  };
}

async function findPriorDomainsForSite(env, siteId, siteIdHash, newDomain, previousDomainHint, hasExistingTarget) {
  const found = new Set();
  const sidRec = await env.SINOVA_KV.get(`sid:${siteIdHash}`, "json");
  if (sidRec && sidRec.domain) {
    const d = normalizeDomain(sidRec.domain);
    if (d && d !== newDomain) found.add(d);
  }
  if (previousDomainHint && previousDomainHint !== newDomain && !isLocalDevHost(previousDomainHint)) {
    const prevRec = await env.SINOVA_KV.get(`site:${previousDomainHint}`, "json");
    if (prevRec && prevRec.site_id && (await timingSafeMatches(siteId, String(prevRec.site_id)))) {
      found.add(previousDomainHint);
    }
  }
  if (!hasExistingTarget && found.size === 0) {
    const page = await env.SINOVA_KV.list({ prefix: "site:", limit: 200 });
    for (const key of page.keys) {
      const dom = normalizeDomain(key.name.slice(5));
      if (!dom || dom === newDomain) continue;
      const metaHash = key.metadata && typeof key.metadata === "object" ? String(key.metadata.site_id_hash || "") : "";
      if (metaHash) {
        if (metaHash === siteIdHash) found.add(dom);
        continue;
      }
      const rec = await env.SINOVA_KV.get(key.name, "json");
      if (rec && rec.site_id && (await timingSafeMatches(siteId, String(rec.site_id)))) {
        found.add(dom);
      }
    }
  }
  return Array.from(found);
}

async function readPartialBodyText(response, maxBytes = 24576) {
  if (!response.body) return "";
  const reader = response.body.getReader();
  const chunks = [];
  let total = 0;
  try {
    while (total < maxBytes) {
      const { done, value } = await reader.read();
      if (done) break;
      chunks.push(value);
      total += value.byteLength;
    }
    if (total >= maxBytes) {
      await reader.cancel().catch(() => {});
    }
  } finally {
    reader.releaseLock();
  }
  const merged = new Uint8Array(Math.min(total, maxBytes));
  let offset = 0;
  for (const chunk of chunks) {
    const take = Math.min(chunk.byteLength, merged.byteLength - offset);
    if (take <= 0) break;
    merged.set(chunk.subarray(0, take), offset);
    offset += take;
  }
  return new TextDecoder().decode(merged);
}

async function probeSinovaDomain(domain) {
  const ctrl = new AbortController();
  const timer = setTimeout(() => ctrl.abort(), 5000);
  try {
    const res = await fetch(`https://${domain}/`, {
      method: "GET",
      redirect: "follow",
      headers: { "User-Agent": "Mozilla/5.0 (compatible; PA-SINOVA-Directory/1.0; +https://github.com/kang-devlp/pa-wordpress-sinova-starter)" },
      signal: ctrl.signal,
    });
    const finalUrl = res.url || `https://${domain}/`;
    let finalDomain = domain;
    try {
      finalDomain = normalizeDomain(new URL(finalUrl).hostname) || domain;
    } catch {
      finalDomain = domain;
    }
    const csp = String(res.headers.get("content-security-policy") || "");
    const headerHit = Boolean(
      res.headers.get("x-pa-homepage-cache") ||
      res.headers.get("x-pa-cache-age") ||
      /simtepa\.mahkamahagung\.go\.id|putusan3\.mahkamahagung\.go\.id/i.test(csp)
    );
    let isSinova = headerHit;
    let detectedPreset = "";
    if (res.ok) {
      const snippet = await readPartialBodyText(res, 196608);
      if (!isSinova) {
        isSinova = /pa-sinova|pa-starter|pa-shell-nav|pa-a11y|wp-content\/plugins\/pa-sinova-starter/i.test(snippet);
      }
      if (isSinova) {
        detectedPreset = detectThemeFromHtml(snippet, isSinova);
      }
    } else if (res.body) {
      await res.body.cancel().catch(() => {});
    }
    return { reachable: res.ok, status: res.status, finalDomain, isSinova, detectedPreset };
  } catch {
    return { reachable: false, status: 0, finalDomain: domain, isSinova: false, detectedPreset: "" };
  } finally {
    clearTimeout(timer);
  }
}

function summarizeSites(sites) {
  const byVersion = {};
  const byPhp = {};
  const byTheme = {};
  for (const s of sites) {
    const verKey = s.build ? `${s.version} (${s.build})` : s.version;
    byVersion[verKey] = (byVersion[verKey] || 0) + 1;
    const phpKey = s.php_version || "-";
    byPhp[phpKey] = (byPhp[phpKey] || 0) + 1;
    const thKey = getThemeLabel(s.theme_preset);
    byTheme[thKey] = (byTheme[thKey] || 0) + 1;
  }
  const sortEntries = (obj) =>
    Object.entries(obj).sort((a, b) => b[1] - a[1] || a[0].localeCompare(b[0]));

  return {
    total: sites.length,
    target_milestone: 5,
    target_reached: sites.length > 5,
    by_version: Object.fromEntries(sortEntries(byVersion)),
    by_theme: Object.fromEntries(sortEntries(byTheme)),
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

function renderDashboardHtml(sites, summary, flashInfo = null) {
  const total = summary.total;
  const pct = Math.min(100, Math.round((total / 6) * 100));
  const targetHit = total > 5;
  const topVer = Object.entries(summary.by_version)[0]?.[0] || "-";
  const topTheme = Object.entries(summary.by_theme || {})[0]?.[0] || "-";
  const topPhp = Object.entries(summary.by_php)[0]?.[0] || "-";

  let flashHtml = "";
  if (flashInfo && flashInfo.type === "synced" && flashInfo.sync) {
    const sy = flashInfo.sync;
    const detList = Array.isArray(sy.details) && sy.details.length
      ? `<ul style="margin:6px 0 0 18px;padding:0;font-size:12px;">${sy.details.map((d) => `<li>${escapeHtml(d)}</li>`).join("")}</ul>`
      : "";
    flashHtml = `<div class="flash ok"><strong>Sinkronisasi domain selesai:</strong> ${Number(sy.checked || 0)} satker diperiksa · ${Number(sy.active || 0)} aktif · ${Number(sy.migrated || 0)} dipindah · ${Number(sy.merged_dupes || 0)} duplikat digabung · ${Number(sy.inactive || 0)} perlu cek.${detList}</div>`;
  } else if (flashInfo && flashInfo.type === "renamed") {
    flashHtml = `<div class="flash ok"><strong>Domain diperbarui:</strong> <code>${escapeHtml(flashInfo.from)}</code> → <code>${escapeHtml(flashInfo.to)}</code>.</div>`;
  } else if (flashInfo && flashInfo.type === "rename_err") {
    flashHtml = `<div class="flash err"><strong>Gagal mengubah domain:</strong> ${escapeHtml(flashInfo.message || "Domain tidak valid.")}</div>`;
  }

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

  const renderStatusPill = (s) => {
    if (!s.live_status) return "";
    if (s.live_status === "active") return '<span class="st-pill is-ok" title="Terverifikasi aktif PA SINOVA">Aktif</span>';
    if (s.live_status === "non_sinova") return '<span class="st-pill is-warn" title="Domain aktif namun bukan PA SINOVA">Non-SINOVA</span>';
    return '<span class="st-pill is-off" title="Tidak dapat dijangkau saat pengecekan">Offline</span>';
  };

  const renderThemePill = (s) => {
    const norm = normalizeThemePreset(s.theme_preset);
    const cls = norm || "unknown";
    const lbl = getThemeLabel(norm);
    return `<span class="th-pill is-${escapeHtml(cls)}">${escapeHtml(lbl)}</span>`;
  };

  const rowsHtml = sites.length
    ? sites
        .map(
          (s, idx) => {
            const thLbl = getThemeLabel(s.theme_preset);
            return `<tr data-search="${escapeHtml((s.satker_name + " " + s.domain + " " + s.migrated_from + " " + s.version + " " + s.php_version + " " + s.theme_preset + " " + thLbl).toLowerCase())}">
            <td>${idx + 1}</td>
            <td><strong>${escapeHtml(s.satker_name)}</strong></td>
            <td>
              <a href="https://${escapeHtml(s.domain)}/" target="_blank" rel="noopener noreferrer">${escapeHtml(s.domain)} ↗</a>
              ${renderStatusPill(s)}
              ${s.migrated_from ? `<div class="muted" style="margin-top:2px;">ex: ${escapeHtml(s.migrated_from)}</div>` : ""}
            </td>
            <td><span class="ver-pill">v${escapeHtml(s.version)}</span>${s.build ? ` <small class="muted">${escapeHtml(s.build)}</small>` : ""}</td>
            <td>${renderThemePill(s)}</td>
            <td><code>${escapeHtml(s.runtime_mode)}</code></td>
            <td>PHP ${escapeHtml(s.php_version)} · WP ${escapeHtml(s.wp_version)}</td>
            <td>${escapeHtml(formatWib(s.first_seen))}</td>
            <td>${escapeHtml(formatWib(s.last_seen))}</td>
            <td style="white-space:nowrap;">
              <button type="button" class="btn-ren" data-domain="${escapeHtml(s.domain)}" title="Ubah domain manual">✎</button>
              <form method="post" action="/dashboard/delete" style="display:inline;margin:0" onsubmit="return confirm('Hapus ${escapeHtml(s.domain)} dari daftar direktori?');">
                <input type="hidden" name="domain" value="${escapeHtml(s.domain)}">
                <button type="submit" class="btn-del" title="Hapus entri">✕</button>
              </form>
            </td>
          </tr>`;
          }
        )
        .join("")
    : '<tr><td colspan="10" style="text-align:center;padding:28px;color:#64748b;">Belum ada satker yang menekan <strong>Setuju &amp; Daftarkan</strong> pada banner Direktori Komunitas PA SINOVA.</td></tr>';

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
  .top-acts{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
  .btn{display:inline-flex;align-items:center;gap:5px;padding:7px 13px;border-radius:9px;border:1px solid rgba(255,255,255,.3);background:rgba(255,255,255,.12);color:#fff;font-size:12.5px;font-weight:700;text-decoration:none;cursor:pointer}
  .btn:hover{background:rgba(255,255,255,.22)}
  .btn-gold{background:linear-gradient(135deg,#f3d06b,#C9A227);color:#022c22;border-color:#fde68a}
  .main{padding:20px 18px 42px}
  .flash{border-radius:10px;padding:12px 16px;margin-bottom:14px;font-size:12.5px;line-height:1.5}
  .flash.ok{background:#ecfdf5;border:1px solid #86efac;border-left:4px solid #16a34a;color:#14532d}
  .flash.err{background:#fef2f2;border:1px solid #fca5a5;border-left:4px solid #dc2626;color:#991b1b}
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
  .bar-fill.teal{background:#0d9488}
  .grid3{display:grid;grid-template-columns:repeat(auto-fit,minmax(270px,1fr));gap:14px;margin-bottom:16px}
  .th-pill{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:800;white-space:nowrap;border:1px solid #cbd5e1;background:#f1f5f9;color:#334155}
  .th-pill.is-altair{background:#f1f5f9;color:#334155;border-color:#cbd5e1}
  .th-pill.is-baham{background:#e0f2fe;color:#075985;border-color:#bae6fd}
  .th-pill.is-canopus{background:#fef3c7;color:#92400e;border-color:#fcd34d}
  .th-pill.is-elnath{background:#ffedd5;color:#9a3412;border-color:#fdba74}
  .th-pill.is-fomalhaut{background:#fef9c3;color:#854d0e;border-color:#fde047}
  .th-pill.is-sirius{background:#d1fae5;color:#065f46;border-color:#6ee7b7}
  .th-pill.is-custom{background:#ede9fe;color:#5b21b6;border-color:#ddd6fe}
  .th-pill.is-adoption{background:#f1f5f9;color:#475569;border-color:#cbd5e1}
  .th-pill.is-unknown{background:#f8fafc;color:#64748b;border-color:#e2e8f0}
  .tbl-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}
  .search{padding:8px 12px;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;min-width:240px}
  .tbl-wrap{overflow-x:auto}
  table{width:100%;border-collapse:collapse;font-size:12.5px}
  th,td{padding:10px 9px;border-bottom:1px solid #e2e8f0;text-align:left;vertical-align:middle}
  th{background:#f8fafc;font-size:11.5px;color:#475569;text-transform:uppercase;letter-spacing:.03em}
  a{color:#056e4f;font-weight:700;text-decoration:none}
  a:hover{text-decoration:underline}
  .ver-pill{display:inline-block;padding:2px 8px;border-radius:999px;background:#ecfdf5;border:1px solid #86efac;color:#043927;font-weight:800;font-size:11.5px}
  .st-pill{display:inline-block;margin-left:5px;padding:1px 6px;border-radius:999px;font-size:10px;font-weight:800;vertical-align:middle}
  .st-pill.is-ok{background:#dcfce7;color:#166534;border:1px solid #86efac}
  .st-pill.is-warn{background:#fef3c7;color:#92400e;border:1px solid #fcd34d}
  .st-pill.is-off{background:#f1f5f9;color:#475569;border:1px solid #cbd5e1}
  .muted{color:#64748b;font-size:11px}
  .btn-ren{border:1px solid #cbd5e1;background:#f8fafc;color:#0f172a;border-radius:6px;width:26px;height:26px;cursor:pointer;font-weight:800;margin-right:3px}
  .btn-ren:hover{background:#ecfdf5;border-color:#056e4f;color:#043927}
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
        <form method="post" action="/dashboard/sync-domains" style="margin:0"><button type="submit" class="btn btn-gold" title="Deduplikasi site_id dan deteksi otomatis perpindahan subdomain ke domain utama">🔍 Cek &amp; Sinkronkan Domain Aktif</button></form>
        <a href="/dashboard" class="btn">↻ Muat Ulang</a>
        <form method="post" action="/dashboard/logout" style="margin:0"><button type="submit" class="btn">Keluar</button></form>
      </div>
    </div>
  </header>
  <main class="wrap main">
    ${flashHtml}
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
      <div class="kpi"><small>Tema Dominan</small><strong style="font-size:18px">${escapeHtml(topTheme)}</strong></div>
      <div class="kpi"><small>Versi PHP Dominan</small><strong style="font-size:20px">${topPhp === "-" ? "-" : `PHP ${escapeHtml(topPhp)}`}</strong></div>
      <div class="kpi"><small>Retensi Data Aktif</small><strong style="font-size:20px">180 Hari</strong></div>
    </section>

    <section class="grid3">
      <div class="panel"><h2>📦 Sebaran Versi PA SINOVA</h2>${renderBars(summary.by_version, "")}</div>
      <div class="panel"><h2>🎨 Sebaran Paket Tampilan</h2>${renderBars(summary.by_theme || {}, "teal")}</div>
      <div class="panel"><h2>🐘 Sebaran Versi PHP Server</h2>${renderBars(summary.by_php, "gold")}</div>
    </section>

    <section class="panel">
      <div class="tbl-head">
        <h2 style="margin:0;">📋 Daftar Satker Pengadilan Agama (${total})</h2>
        <input type="search" id="pa-filter" class="search" placeholder="Cari nama PA, domain, tema, atau versi...">
      </div>
      <div class="tbl-wrap">
        <table>
          <thead><tr><th>#</th><th>Nama Satker</th><th>Domain</th><th>Versi &amp; Build</th><th>Paket Tampilan</th><th>Mode</th><th>Lingkungan</th><th>Pertama Daftar</th><th>Aktif Terakhir</th><th>Aksi</th></tr></thead>
          <tbody id="pa-rows">${rowsHtml}</tbody>
        </table>
      </div>
    </section>
  </main>
  <form method="post" action="/dashboard/rename" id="pa-ren-form" style="display:none">
    <input type="hidden" name="old_domain" id="pa-ren-old">
    <input type="hidden" name="new_domain" id="pa-ren-new">
  </form>
  <script>
    (function(){
      var inp = document.getElementById('pa-filter');
      var rows = Array.from(document.querySelectorAll('#pa-rows tr[data-search]'));
      if (inp && rows.length) {
        inp.addEventListener('input', function(){
          var q = (inp.value || '').trim().toLowerCase();
          rows.forEach(function(tr){
            tr.style.display = (!q || tr.getAttribute('data-search').indexOf(q) !== -1) ? '' : 'none';
          });
        });
      }
      var renForm = document.getElementById('pa-ren-form');
      var renOld = document.getElementById('pa-ren-old');
      var renNew = document.getElementById('pa-ren-new');
      document.querySelectorAll('.btn-ren').forEach(function(btn){
        btn.addEventListener('click', function(){
          var cur = btn.getAttribute('data-domain') || '';
          var nxt = window.prompt('Masukkan domain utama baru untuk ' + cur + ':', cur.replace(/^(migrasi|staging|dev|baru|new|new-web|beta|demo|test|web|website|portal|wp|wd|abw|blog|latihan|nova|sinova|lama|old|simulasi|trial)\./i, ''));
          if (!nxt || !nxt.trim() || nxt.trim().toLowerCase() === cur.toLowerCase()) return;
          if (renOld && renNew && renForm) {
            renOld.value = cur;
            renNew.value = nxt.trim();
            renForm.submit();
          }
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
          stored_fields: ["satker_name", "domain", "version", "build", "php_version", "wp_version", "runtime_mode", "theme_preset", "navbar_style", "first_seen", "last_seen"],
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

        const siteIdHash = await sha256Hex(siteId);
        const previousDomainHint = normalizeDomain(body.previous_domain);
        const key = `site:${domain}`;
        const existing = await env.SINOVA_KV.get(key, "json");
        const nowIso = new Date().toISOString();
        const modeRaw = cleanText(body.runtime_mode, 16);
        const runtimeMode = modeRaw === "mu-plugin" ? "mu-plugin" : "plugin";

        const priorDomains = await findPriorDomainsForSite(
          env,
          siteId,
          siteIdHash,
          domain,
          previousDomainHint,
          Boolean(existing)
        );
        let mergedFirstSeen = existing && existing.first_seen ? String(existing.first_seen) : nowIso;
        let mergedPingCount = (existing && Number(existing.ping_count)) ? Number(existing.ping_count) : 0;
        let migratedFrom = existing && existing.migrated_from ? String(existing.migrated_from) : "";

        for (const oldDom of priorDomains) {
          const oldRec = await env.SINOVA_KV.get(`site:${oldDom}`, "json");
          if (oldRec) {
            const oldFirst = oldRec.first_seen ? String(oldRec.first_seen) : "";
            if (oldFirst && oldFirst < mergedFirstSeen) mergedFirstSeen = oldFirst;
            mergedPingCount += Number(oldRec.ping_count || 1);
            migratedFrom = oldDom;
            await env.SINOVA_KV.delete(`site:${oldDom}`);
          }
        }

        const incomingTheme = normalizeThemePreset(body.theme_preset);
        const existingTheme = existing ? normalizeThemePreset(existing.theme_preset) : "";
        const fullRecord = {
          domain,
          satker_name: cleanText(body.satker_name, 120) || domain,
          version: cleanText(body.version, 24) || "unknown",
          build: cleanText(body.build, 24),
          php_version: cleanText(body.php_version, 16) || "-",
          wp_version: cleanText(body.wp_version, 16) || "-",
          runtime_mode: runtimeMode,
          theme_preset: incomingTheme || existingTheme,
          navbar_style: cleanText(body.navbar_style, 24) || (existing ? cleanText(existing.navbar_style, 24) : ""),
          first_seen: mergedFirstSeen,
          last_seen: nowIso,
          ping_count: mergedPingCount + 1,
          site_id: siteId,
          site_id_hash: siteIdHash,
          migrated_from: migratedFrom,
          live_status: "active",
          last_checked: existing && existing.last_checked ? String(existing.last_checked) : "",
        };

        await saveSiteRecord(env, domain, fullRecord, siteIdHash);

        console.log(JSON.stringify({
          event: "satker_ping",
          domain,
          migrated_from: migratedFrom || undefined,
          version: fullRecord.version,
          build: fullRecord.build,
          php: fullRecord.php_version,
        }));
        return jsonResponse({
          ok: true,
          registered: true,
          domain,
          migrated_from: migratedFrom || undefined,
          version: fullRecord.version,
          last_seen: nowIso,
        });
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
        await env.SINOVA_KV.delete(`sid:${await sha256Hex(siteId)}`);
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
          const existing = await env.SINOVA_KV.get(`site:${domain}`, "json");
          await env.SINOVA_KV.delete(`site:${domain}`);
          if (existing && existing.site_id) {
            await env.SINOVA_KV.delete(`sid:${await sha256Hex(String(existing.site_id))}`);
          }
          console.log(JSON.stringify({ event: "dashboard_delete", domain }));
        }
        return new Response(null, {
          status: 303,
          headers: { Location: "/dashboard", ...SECURITY_HEADERS },
        });
      }

      if (path === "/dashboard/rename" && request.method === "POST") {
        if (!(await isAuthorized(request, env))) {
          return htmlResponse(renderLoginHtml("Sesi habis, silakan masuk ulang."), 401);
        }
        const raw = await readBoundedText(request, 2048);
        const params = new URLSearchParams(raw);
        const oldDomain = normalizeDomain(params.get("old_domain"));
        const newDomain = normalizeDomain(params.get("new_domain"));
        if (!oldDomain || !newDomain || isLocalDevHost(newDomain) || oldDomain === newDomain) {
          return new Response(null, {
            status: 303,
            headers: { Location: "/dashboard?rename_err=invalid", ...SECURITY_HEADERS },
          });
        }
        const oldRec = await env.SINOVA_KV.get(`site:${oldDomain}`, "json");
        if (!oldRec) {
          return new Response(null, {
            status: 303,
            headers: { Location: "/dashboard?rename_err=not_found", ...SECURITY_HEADERS },
          });
        }
        const targetRec = await env.SINOVA_KV.get(`site:${newDomain}`, "json");
        const merged = targetRec
          ? mergeSiteRecords(targetRec, oldRec, newDomain, oldDomain)
          : { ...oldRec, domain: newDomain, migrated_from: oldDomain, live_status: "", last_checked: "" };
        const sidHash = merged.site_id ? await sha256Hex(String(merged.site_id)) : String(merged.site_id_hash || "");
        await saveSiteRecord(env, newDomain, merged, sidHash);
        await env.SINOVA_KV.delete(`site:${oldDomain}`);
        console.log(JSON.stringify({ event: "dashboard_rename", from: oldDomain, to: newDomain }));
        return new Response(null, {
          status: 303,
          headers: {
            Location: `/dashboard?renamed=1&from=${encodeURIComponent(oldDomain)}&to=${encodeURIComponent(newDomain)}`,
            ...SECURITY_HEADERS,
          },
        });
      }

      if (path === "/dashboard/sync-domains" && request.method === "POST") {
        if (!(await isAuthorized(request, env))) {
          return htmlResponse(renderLoginHtml("Sesi habis, silakan masuk ulang."), 401);
        }
        const nowIso = new Date().toISOString();
        const allFull = await fetchAllSites(env, true);
        const byDomain = new Map();
        for (const s of allFull) byDomain.set(s.domain, s);

        let mergedDupes = 0;
        let migrated = 0;
        let active = 0;
        let inactive = 0;
        const details = [];

        // Step A: Deduplicate entries sharing the same site_id
        const bySiteId = new Map();
        for (const rec of byDomain.values()) {
          if (!rec.site_id) continue;
          const sid = String(rec.site_id);
          if (!bySiteId.has(sid)) bySiteId.set(sid, []);
          bySiteId.get(sid).push(rec);
        }
        for (const [sid, group] of bySiteId.entries()) {
          if (group.length < 2) continue;
          group.sort((a, b) => {
            const sa = isStagingSubdomain(a.domain) ? 1 : 0;
            const sb = isStagingSubdomain(b.domain) ? 1 : 0;
            if (sa !== sb) return sa - sb;
            return (b.last_seen || "").localeCompare(a.last_seen || "");
          });
          let canonical = group[0];
          const sidHash = await sha256Hex(sid);
          for (let i = 1; i < group.length; i++) {
            const dup = group[i];
            canonical = mergeSiteRecords(canonical, dup, canonical.domain, dup.domain);
            await env.SINOVA_KV.delete(`site:${dup.domain}`);
            byDomain.delete(dup.domain);
            mergedDupes++;
            details.push(`Duplikat digabung: ${dup.domain} → ${canonical.domain}`);
          }
          await saveSiteRecord(env, canonical.domain, canonical, sidHash);
          byDomain.set(canonical.domain, canonical);
        }

        // Step B: Live HTTP probe (oldest/unchecked first, capped to respect Worker subrequest budget)
        const toProbe = Array.from(byDomain.values())
          .sort((a, b) => (a.last_checked || "").localeCompare(b.last_checked || ""))
          .slice(0, SYNC_MAX_SITES_PER_RUN);

        const batchSize = 6;
        for (let i = 0; i < toProbe.length; i += batchSize) {
          const chunk = toProbe.slice(i, i + batchSize);
          await Promise.all(
            chunk.map(async (rec) => {
              const curDomain = rec.domain;
              const liveRec = byDomain.get(curDomain);
              if (!liveRec) return;
              const sidHash = liveRec.site_id ? await sha256Hex(String(liveRec.site_id)) : String(liveRec.site_id_hash || "");
              const probe = await probeSinovaDomain(curDomain);

              if (
                probe.reachable &&
                probe.isSinova &&
                probe.finalDomain &&
                !isLocalDevHost(probe.finalDomain) &&
                probe.finalDomain !== curDomain
              ) {
                const targetDom = probe.finalDomain;
                const existingTarget = byDomain.get(targetDom) || (await env.SINOVA_KV.get(`site:${targetDom}`, "json"));
                const updated = existingTarget
                  ? mergeSiteRecords(existingTarget, liveRec, targetDom, curDomain)
                  : { ...liveRec, domain: targetDom, migrated_from: curDomain };
                updated.live_status = "active";
                if (probe.detectedPreset) updated.theme_preset = probe.detectedPreset;
                updated.last_checked = nowIso;
                await saveSiteRecord(env, targetDom, updated, sidHash);
                await env.SINOVA_KV.delete(`site:${curDomain}`);
                byDomain.delete(curDomain);
                byDomain.set(targetDom, updated);
                migrated++;
                active++;
                details.push(`Redirect: ${curDomain} → ${targetDom}`);
                return;
              }

              if (!probe.reachable || !probe.isSinova) {
                const parents = getParentDomainCandidates(curDomain);
                for (const cand of parents) {
                  const pProbe = await probeSinovaDomain(cand);
                  if (pProbe.reachable && pProbe.isSinova) {
                    const targetDom = (pProbe.finalDomain && !isLocalDevHost(pProbe.finalDomain)) ? pProbe.finalDomain : cand;
                    const existingTarget = byDomain.get(targetDom) || (await env.SINOVA_KV.get(`site:${targetDom}`, "json"));
                    const updated = existingTarget
                      ? mergeSiteRecords(existingTarget, liveRec, targetDom, curDomain)
                      : { ...liveRec, domain: targetDom, migrated_from: curDomain };
                    updated.live_status = "active";
                    if (pProbe.detectedPreset) updated.theme_preset = pProbe.detectedPreset;
                    updated.last_checked = nowIso;
                    await saveSiteRecord(env, targetDom, updated, sidHash);
                    await env.SINOVA_KV.delete(`site:${curDomain}`);
                    byDomain.delete(curDomain);
                    byDomain.set(targetDom, updated);
                    migrated++;
                    active++;
                    details.push(`Pindah domain: ${curDomain} → ${targetDom}`);
                    return;
                  }
                }
              }

              if (probe.reachable && probe.isSinova) {
                liveRec.live_status = "active";
                if (probe.detectedPreset) liveRec.theme_preset = probe.detectedPreset;
                active++;
              } else if (probe.reachable && !probe.isSinova) {
                liveRec.live_status = "non_sinova";
                inactive++;
                details.push(`Non-SINOVA: ${curDomain} (HTTP ${probe.status})`);
              } else {
                liveRec.live_status = "unreachable";
                inactive++;
                details.push(`Offline/gagal: ${curDomain}`);
              }
              liveRec.last_checked = nowIso;
              await saveSiteRecord(env, curDomain, liveRec, sidHash);
            })
          );
        }

        const syncSummary = {
          checked: toProbe.length,
          migrated,
          merged_dupes: mergedDupes,
          active,
          inactive,
          at: nowIso,
          details: details.slice(0, 20),
        };
        await env.SINOVA_KV.put("meta:last_sync", JSON.stringify(syncSummary), { expirationTtl: 3600 });
        console.log(JSON.stringify({ event: "dashboard_sync_domains", ...syncSummary }));
        return new Response(null, {
          status: 303,
          headers: { Location: "/dashboard?synced=1", ...SECURITY_HEADERS },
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
        let flashInfo = null;
        if (url.searchParams.get("synced") === "1") {
          const syncRec = await env.SINOVA_KV.get("meta:last_sync", "json");
          if (syncRec) flashInfo = { type: "synced", sync: syncRec };
        } else if (url.searchParams.get("renamed") === "1") {
          flashInfo = {
            type: "renamed",
            from: normalizeDomain(url.searchParams.get("from") || ""),
            to: normalizeDomain(url.searchParams.get("to") || ""),
          };
        } else if (url.searchParams.get("rename_err")) {
          const errCode = url.searchParams.get("rename_err");
          flashInfo = {
            type: "rename_err",
            message: errCode === "not_found" ? "Entri domain asal tidak ditemukan." : "Domain baru tidak valid atau sama dengan domain lama.",
          };
        }
        const sites = await fetchAllSites(env);
        const summary = summarizeSites(sites);
        return htmlResponse(renderDashboardHtml(sites, summary, flashInfo));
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
