/**
 * REST client for the public endpoints (DESIGN.md §11.3): cookie auth + X-WP-Nonce.
 */
import { useEffect, useState } from 'react';

let config = { rest: '/wp-json/apkx/v1/', nonce: '', wpRest: '/wp-json/', ajax: '/wp-admin/admin-ajax.php' };

export function configureApi(boot) {
  const rest = boot.rest || '/wp-json/apkx/v1/';
  config = { rest, nonce: boot.nonce || '', wpRest: rest.replace(/apkx\/v1\/?$/, ''), ajax: boot.ajax || '/wp-admin/admin-ajax.php' };
}

/** Error with the server's message, HTTP status and per-field messages. */
export class ApiError extends Error {
  constructor(message, status, fields = {}) {
    super(message);
    this.status = status;
    this.fields = fields;
  }
}

/*
 * The page's nonce and user come from the boot JSON, and a page cache (nginx, Cloudflare) may
 * have served that HTML to someone else or long ago. refreshSession() asks APKX\Session for this
 * visitor's own, by a POST no cache keeps. One request per page load, shared by every form.
 */
let session = null;

export function refreshSession(force = false) {
  if (!session || force) {
    session = fetch(config.ajax, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'action=apkx_session',
    })
      .then((res) => (res.ok ? res.json() : null))
      .then((json) => {
        if (!json?.success || !json.data?.nonce) return null;
        config.nonce = json.data.nonce;
        return json.data;
      })
      .catch(() => null);
  }
  return session;
}

/** The signed-in user, starting from the boot JSON and corrected by refreshSession(). */
export function useSessionUser(initial) {
  const [user, setUser] = useState(initial);
  useEffect(() => {
    let live = true;
    refreshSession().then((s) => {
      if (live && s?.user) setUser(s.user);
    });
    return () => {
      live = false;
    };
  }, []);
  return user;
}

/** Core's "Cookie check failed" and the theme's own nonce check. */
const NONCE_ERRORS = ['rest_cookie_invalid_nonce', 'apkx_bad_nonce'];

async function request(url, { method = 'GET', body, signal } = {}, retried = false) {
  let res;
  try {
    res = await fetch(url, {
      method,
      signal,
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        ...(config.nonce ? { 'X-WP-Nonce': config.nonce } : {}),
        ...(body !== undefined ? { 'Content-Type': 'application/json' } : {}),
      },
      body: body !== undefined ? JSON.stringify(body) : undefined,
    });
  } catch (err) {
    if (err.name === 'AbortError') throw err;
    throw new ApiError('Network error. Check your connection and try again.', 0);
  }
  let json = null;
  try {
    json = await res.json();
  } catch {
    json = null;
  }
  if (!res.ok) {
    // A stale or someone else's nonce: get this visitor's own and try once more. Both checks run
    // before the captcha is verified, so the captcha token is still unused.
    if (!retried && NONCE_ERRORS.includes(json?.code) && (await refreshSession(true))) {
      return request(url, { method, body, signal }, true);
    }
    const message =
      res.status === 429 ? 'Too many attempts. Please try again in a few minutes.' : (json && json.message) || `Request failed (${res.status}).`;
    throw new ApiError(message, res.status, json?.data?.fields || {});
  }
  return json;
}

export const api = (path, opts) => request(config.rest + path, opts);

/** api() after the session refresh, for the calls whose answer depends on who is asking. */
const withSession = async (path, opts) => {
  await refreshSession();
  return api(path, opts);
};

export const getComments = (appId, signal) => withSession(`comments/${appId}`, { signal });
export const postComment = (appId, body) => withSession(`comments/${appId}`, { method: 'POST', body });
export const postContact = (body) => withSession('contact', { method: 'POST', body });

/** Core pages search, for the search dialog's Pages group. */
export const searchPages = (q, signal) =>
  request(`${config.wpRest}wp/v2/pages?search=${encodeURIComponent(q)}&per_page=5&_fields=id,title,link`, { signal });
