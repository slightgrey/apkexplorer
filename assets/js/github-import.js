/**
 * Apps → Fetch From GitHub: imports a pasted list of repositories one at a time through
 * apkx/v1/github/import, with a progress bar and a status per repository.
 * Plain JS on purpose (no build step); config comes from window.APKXGitHubImport.
 *
 * @package apkexplorer
 */
(() => {
  const cfg = window.APKXGitHubImport;
  const $ = (id) => document.getElementById(id);
  const form = $('apkx-gh-form');
  if (!cfg || !form) return;

  const t = cfg.i18n;
  const els = {
    repos: $('apkx-gh-repos'),
    folder: $('apkx-gh-folder'),
    found: $('apkx-gh-found'),
    start: $('apkx-gh-start'),
    stop: $('apkx-gh-stop'),
    rate: $('apkx-gh-rate'),
    run: $('apkx-gh-run'),
    bar: $('apkx-gh-bar'),
    count: $('apkx-gh-count'),
    message: $('apkx-gh-message'),
    rows: $('apkx-gh-rows'),
  };
  const REQUEST_TIMEOUT = 180000; // ms; a big repo with many screenshots can take a while.
  let running = false;
  let stopping = false;
  let limits = null;

  /** printf-style: %d, %s, %1$d, %2$s … */
  const format = (text, ...args) => {
    let i = 0;
    return text.replace(/%(?:(\d+)\$)?[ds]/g, (_, n) => String(args[n ? Number(n) - 1 : i++]));
  };

  const time = (unix) => new Date(unix * 1000).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

  /* ------------------------------------------------------------- parsing */

  const NAME = '[A-Za-z0-9_.-]+';
  const URL_RE = new RegExp(`github\\.com/(${NAME})/(${NAME}|\\*)`, 'i');
  const PAREN_RE = new RegExp(`\\((${NAME})/(${NAME}|\\*)\\)`, 'g');
  const BARE_RE = new RegExp(`^(${NAME})/(${NAME}|\\*)$`);

  /** Repositories in the textarea: [{ key, url, label, wildcard }], de-duplicated. */
  function parse(text) {
    const seen = new Set();
    const out = [];
    for (const raw of text.split(/\r?\n/)) {
      const line = raw.trim();
      if (!line) continue;
      let m = line.match(URL_RE);
      if (!m) {
        const parens = [...line.matchAll(PAREN_RE)];
        m = parens.length ? parens[parens.length - 1] : line.match(BARE_RE);
      }
      if (!m) continue;
      const owner = m[1];
      const repo = m[2].replace(/\.git$/i, '');
      const key = `${owner}/${repo}`.toLowerCase();
      if (seen.has(key)) continue;
      seen.add(key);
      out.push({ key, label: `${owner}/${repo}`, url: `https://github.com/${owner}/${repo}`, wildcard: repo === '*' });
    }
    return out;
  }

  function preview() {
    const items = parse(els.repos.value);
    const ok = items.filter((i) => !i.wildcard);
    const bad = items.filter((i) => i.wildcard);
    els.found.textContent = ok.length ? format(t.found, ok.length) : t.none;
    if (bad.length) els.found.textContent += ` · ${bad.map((i) => `${i.label}: ${t.wildcard}`).join(', ')}`;
    return ok;
  }

  /* --------------------------------------------------------------- limits */

  function showRate(rate) {
    if (!rate || !rate.limit) return;
    limits = { ...(limits || {}), ...rate };
    els.rate.textContent = format(t.rate, rate.remaining, rate.limit, time(rate.reset));
  }

  async function loadLimits() {
    try {
      const res = await fetch(cfg.limits, { headers: { 'X-WP-Nonce': cfg.nonce }, credentials: 'same-origin' });
      if (res.ok) showRate(await res.json());
    } catch {
      // Not important: the page works without it.
    }
  }

  /* ---------------------------------------------------------------- table */

  function addRow(item) {
    const tr = document.createElement('tr');
    const name = document.createElement('td');
    const link = document.createElement('a');
    link.href = item.url;
    link.target = '_blank';
    link.rel = 'noopener noreferrer';
    link.className = 'code';
    link.textContent = item.label;
    name.append(link);
    const status = document.createElement('td');
    status.textContent = t.waiting;
    tr.append(name, status);
    els.rows.append(tr);
    return status;
  }

  /** Status cell: an icon, the text and an optional Edit link. */
  function setStatus(cell, kind, text, edit) {
    const icons = { working: 'update', done: 'yes-alt', exists: 'info-outline', failed: 'warning', skipped: 'minus' };
    const colors = { done: '#00a32a', exists: '#2271b1', failed: '#d63638', skipped: '#787c82' };
    cell.textContent = '';
    const icon = document.createElement('span');
    icon.className = `dashicons dashicons-${icons[kind] || 'clock'}`;
    icon.setAttribute('aria-hidden', 'true');
    if (colors[kind]) icon.style.color = colors[kind];
    if (kind === 'working') icon.style.animation = 'rotation 2s infinite linear';
    cell.append(icon, ' ', text);
    if (edit) {
      const a = document.createElement('a');
      a.href = edit;
      a.textContent = t.open;
      cell.append(' · ', a);
    }
  }

  function message(kind, text) {
    els.message.className = `notice inline notice-${kind}`;
    els.message.querySelector('p').textContent = text;
    els.message.hidden = false;
  }

  /* --------------------------------------------------------------- import */

  async function importOne(item, folder) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), REQUEST_TIMEOUT);
    try {
      const res = await fetch(cfg.import, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
        credentials: 'same-origin',
        body: JSON.stringify({ repo: item.url, folder }),
        signal: controller.signal,
      });
      let body = null;
      try {
        body = await res.json();
      } catch {
        // A proxy timeout or PHP error page: not JSON.
      }
      return { status: res.status, ok: res.ok && body, body };
    } catch {
      return { status: 0, ok: false, body: null };
    } finally {
      clearTimeout(timer);
    }
  }

  async function run(items) {
    const folder = Number(els.folder.value) > 0 ? Number(els.folder.value) : 0;
    const total = items.length;
    const cells = [];
    const tally = { done: 0, exists: 0, failed: 0 };

    els.rows.textContent = '';
    els.message.hidden = true;
    els.run.hidden = false;
    items.forEach((item) => cells.push(addRow(item)));
    els.bar.max = total;
    els.bar.value = 0;
    els.count.textContent = format(t.progress, 0, total);

    running = true;
    stopping = false;
    els.start.disabled = true;
    els.repos.readOnly = true;
    els.folder.disabled = true;
    els.stop.hidden = false;
    els.stop.disabled = false;

    let end = null;
    for (let i = 0; i < total; i++) {
      if (stopping) {
        end = { kind: 'warning', text: t.stopped };
        cells.slice(i).forEach((c) => setStatus(c, 'skipped', t.skipped));
        break;
      }
      setStatus(cells[i], 'working', t.working);
      cells[i].closest('tr').scrollIntoView({ block: 'nearest' });

      const { status, ok, body } = await importOne(items[i], folder);
      const data = (body && body.data) || {};
      showRate(ok ? body.rate : data.rate);

      if (ok) {
        tally.done++;
        let text = `${t.done}: ${body.title} (${format(t.details, body.versions, body.screenshots)}`;
        text += body.icon ? ')' : `; ${t.noIcon})`;
        setStatus(cells[i], 'done', text, body.edit);
      } else if (status === 409) {
        tally.exists++;
        setStatus(cells[i], 'exists', t.exists, data.edit);
      } else if (status === 429) {
        tally.failed++;
        setStatus(cells[i], 'failed', (body && body.message) || t.failed);
        cells.slice(i + 1).forEach((c) => setStatus(c, 'skipped', t.skipped));
        end = { kind: 'error', text: `${t.rateStop} ${(body && body.message) || ''}`.trim() };
        els.bar.value = i + 1;
        els.count.textContent = format(t.progress, i + 1, total);
        break;
      } else {
        tally.failed++;
        setStatus(cells[i], 'failed', body && body.message ? `${t.failed}: ${body.message}` : t.timeout);
      }
      els.bar.value = i + 1;
      els.count.textContent = format(t.progress, i + 1, total);
    }

    running = false;
    els.start.disabled = false;
    els.repos.readOnly = false;
    els.folder.disabled = false;
    els.stop.hidden = true;

    const summary = format(t.summary, tally.done, tally.exists, tally.failed);
    if (end) message(end.kind, `${end.text} ${summary}`);
    else message(tally.failed ? 'warning' : 'success', summary);
  }

  /* --------------------------------------------------------------- events */

  els.repos.addEventListener('input', preview);
  els.stop.addEventListener('click', () => {
    stopping = true;
    els.stop.disabled = true;
  });
  window.addEventListener('beforeunload', (e) => {
    if (!running) return;
    e.preventDefault();
    e.returnValue = t.leave;
  });

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    if (running) return;
    const items = preview();
    if (!items.length) {
      els.repos.focus();
      return;
    }
    let question = format(t.confirm, items.length);
    const need = items.length * cfg.calls;
    if (limits && !limits.token && need > limits.remaining) {
      question += `\n\n${format(t.rateNeed, need, limits.remaining, time(limits.reset))}`;
    }
    // eslint-disable-next-line no-alert
    if (window.confirm(question)) run(items);
  });

  preview();
  loadLimits();
})();
