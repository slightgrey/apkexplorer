/**
 * Formatting helpers: bytes, dates, Android SDK levels (DESIGN.md §14).
 */

/** API level → Android version name. */
const ANDROID = {
  21: '5.0',
  22: '5.1',
  23: '6.0',
  24: '7.0',
  25: '7.1',
  26: '8.0',
  27: '8.1',
  28: '9',
  29: '10',
  30: '11',
  31: '12',
  32: '12L',
  33: '13',
  34: '14',
  35: '15',
  36: '16',
};

/** "Android 8.0" for 26, or '' when unknown. */
export function androidName(sdk) {
  const n = Number(sdk);
  if (!n) return '';
  return ANDROID[n] ? `Android ${ANDROID[n]}` : `API ${n}`;
}

/** "Android 8.0 (26)". */
export function sdkLabel(sdk) {
  const n = Number(sdk);
  if (!n) return '—';
  return ANDROID[n] ? `Android ${ANDROID[n]} (${n})` : `API ${n}`;
}

/** "Android 8.0+". */
export function minAndroid(sdk) {
  const name = androidName(sdk);
  return name ? `${name}+` : '';
}

export function formatBytes(bytes) {
  const n = Number(bytes);
  if (!n) return '—';
  const units = ['B', 'KB', 'MB', 'GB'];
  let i = 0;
  let v = n;
  while (v >= 1024 && i < units.length - 1) {
    v /= 1024;
    i += 1;
  }
  return `${v >= 10 || i === 0 ? Math.round(v) : v.toFixed(1)} ${units[i]}`;
}

const dateFmt = new Intl.DateTimeFormat(undefined, { year: 'numeric', month: 'short', day: 'numeric' });

/** "Dec 8, 2026" from an ISO date or YYYY-MM-DD. */
export function formatDate(value) {
  if (!value) return '—';
  // A bare date is a calendar day: read it as local time, not UTC midnight.
  const d = /^\d{4}-\d{2}-\d{2}$/.test(value) ? new Date(`${value}T00:00:00`) : new Date(value);
  return Number.isNaN(d.getTime()) ? '—' : dateFmt.format(d);
}

const rtf = new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' });

/** "3 days ago". */
export function relativeDate(value) {
  const d = new Date(value);
  if (Number.isNaN(d.getTime())) return '';
  const seconds = Math.round((d.getTime() - Date.now()) / 1000);
  const steps = [
    [60, 'second'],
    [60, 'minute'],
    [24, 'hour'],
    [7, 'day'],
    [4.35, 'week'],
    [12, 'month'],
    [Infinity, 'year'],
  ];
  let v = seconds;
  for (const [size, unit] of steps) {
    if (Math.abs(v) < size) return rtf.format(Math.round(v), unit);
    v /= size;
  }
  return '';
}

/** Updated within the last `days` days (0 turns the badge off). */
export function isNew(app, days) {
  if (!days || !app?.modified) return false;
  return Date.now() - new Date(app.modified).getTime() < days * 86400000;
}

export const formatNumber = (n) => Number(n || 0).toLocaleString();

/** "Moaning Bird.apk". */
export const fileName = (app) => `${app.title}.apk`;

/** "3 apps · 1 folder". */
export function countLabel(apps, folders = 0) {
  const parts = [];
  parts.push(`${apps} ${apps === 1 ? 'app' : 'apps'}`);
  if (folders) parts.push(`${folders} ${folders === 1 ? 'folder' : 'folders'}`);
  return parts.join(' · ');
}

/** "3f9a…c21". */
export const shortHash = (hash) => (hash && hash.length > 16 ? `${hash.slice(0, 8)}…${hash.slice(-6)}` : hash || '');
