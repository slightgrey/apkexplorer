/**
 * REST client for the public endpoints (DESIGN.md §11.3): cookie auth + X-WP-Nonce.
 */
let config = { rest: '/wp-json/apkx/v1/', nonce: '', wpRest: '/wp-json/' };

export function configureApi(boot) {
  const rest = boot.rest || '/wp-json/apkx/v1/';
  config = { rest, nonce: boot.nonce || '', wpRest: rest.replace(/apkx\/v1\/?$/, '') };
}

/** Error with the server's message, HTTP status and per-field messages. */
export class ApiError extends Error {
  constructor(message, status, fields = {}) {
    super(message);
    this.status = status;
    this.fields = fields;
  }
}

async function request(url, { method = 'GET', body, signal } = {}) {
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
    const message =
      res.status === 429 ? 'Too many attempts. Please try again in a few minutes.' : (json && json.message) || `Request failed (${res.status}).`;
    throw new ApiError(message, res.status, json?.data?.fields || {});
  }
  return json;
}

export const api = (path, opts) => request(config.rest + path, opts);

export const getComments = (appId, signal) => api(`comments/${appId}`, { signal });
export const postComment = (appId, body) => api(`comments/${appId}`, { method: 'POST', body });
export const postContact = (body) => api('contact', { method: 'POST', body });

/** Core pages search, for the search dialog's Pages group. */
export const searchPages = (q, signal) =>
  request(`${config.wpRest}wp/v2/pages?search=${encodeURIComponent(q)}&per_page=5&_fields=id,title,link`, { signal });
