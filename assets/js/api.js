/* ═══════════════════════════════════════════════════
   BARMS PRO — api.js
   API Layer — all fetch calls to PHP backend
   Depends on: db-local.js (load before this)
═══════════════════════════════════════════════════ */

// ── CSRF token helper ─────────────────────────────
function getCsrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute('content') : '';
}

// ── JWT token helper ──────────────────────────────
async function getJwtToken() {
  try {
    const rec = await dbGet('auth', 'jwt_token');
    return rec ? rec.token : null;
  } catch(e) {
    return null;
  }
}

// ── Build headers ─────────────────────────────────
async function buildHeaders(includeContentType = true) {
  const headers = {};
  if (includeContentType) headers['Content-Type'] = 'application/json';

  // Always read CSRF token fresh from DOM
  const csrf = getCsrfToken();
  if (csrf) headers['X-CSRF-Token'] = csrf;

  // Attach JWT if available
  try {
    const jwt = await getJwtToken();
    if (jwt) headers['Authorization'] = `Bearer ${jwt}`;
  } catch(e) {}

  return headers;
}

async function api(endpoint, action, data=null, method='POST'){
  const url = `api/${endpoint}.php?action=${action}`;
  const headers = await buildHeaders(true);
  const opts = { method: 'POST', headers };
  if (data) opts.body = JSON.stringify(data);

  try {
    const res = await fetch(url, opts);
    return await res.json();
  } catch(e) {
    console.error('API error', endpoint, action, e);
    return { ok: false, error: 'offline' };
  }
}

async function apiGet(endpoint, action, params={}) {
  const qs = new URLSearchParams({ action, ...params }).toString();
  const headers = await buildHeaders(false);

  try {
    const res = await fetch(`api/${endpoint}.php?${qs}`, { method: 'GET', headers });
    return await res.json();
  } catch(e) {
    return { ok: false, error: 'offline' };
  }
}
