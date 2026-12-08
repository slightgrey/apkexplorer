import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import cfg, { api } from './api';
import { FieldContext, FieldTable } from './fields';

const sectionInfo = (key) => {
  for (const group of cfg.groups) {
    const found = group.items.find((it) => it.key === key);
    if (found) return found;
  }
  return { key, title: key, icon: 'dashicons-admin-generic', description: '' };
};

/** wp-admin's submenu has one "Theme Settings" item (apkx-general) for every section: keep it current. */
function syncWpMenu() {
  document.querySelectorAll('#toplevel_page_apkx-general .wp-submenu li').forEach((li) => {
    const a = li.querySelector('a');
    const on = Boolean(a && new URL(a.href, window.location.href).searchParams.get('page') === 'apkx-general');
    li.classList.toggle('current', on);
    a?.classList.toggle('current', on);
    if (on) a?.setAttribute('aria-current', 'page');
    else a?.removeAttribute('aria-current');
  });
}

function Notice({ notice, onClose }) {
  if (!notice) return null;
  return (
    <div className={`notice notice-${notice.type} is-dismissible`} role={notice.type === 'error' ? 'alert' : 'status'}>
      <p>{notice.text}</p>
      <button type="button" className="notice-dismiss" onClick={onClose}>
        <span className="screen-reader-text">Dismiss this notice.</span>
      </button>
    </div>
  );
}

function Header() {
  return (
    <div className="apkx-dark tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-4 tw:rounded-2xl tw:bg-ink tw:px-6 tw:py-5 tw:text-white">
      <div className="tw:flex tw:items-center tw:gap-4">
        <span className="tw:flex tw:size-11 tw:items-center tw:justify-center tw:rounded-xl tw:bg-brand tw:font-mono tw:text-[13px] tw:leading-none tw:font-semibold tw:text-white" aria-hidden="true">
          APK
        </span>
        <div>
          <p className="tw:m-0 tw:text-[15px] tw:font-semibold tw:text-white">APK Explorer</p>
          <p className="tw:m-0 tw:text-xs tw:text-neutral-400">Theme settings</p>
        </div>
      </div>
      <div className="tw:flex tw:flex-wrap tw:gap-2">
        <a className="apkx-button apkx-button-outline-light" href={cfg.apps.url}>
          Apps
          {cfg.apps.count > 0 && (
            <span className="tw:rounded-full tw:bg-white tw:px-2 tw:py-0.5 tw:text-[11px] tw:font-bold tw:text-ink">{cfg.apps.count.toLocaleString()}</span>
          )}
        </a>
        <a className="apkx-button apkx-button-outline-light" href={cfg.apps.new}>
          Add app
        </a>
        <a className="apkx-button apkx-button-outline-light" href={cfg.enquiries.url}>
          Enquiries
          {cfg.enquiries.count > 0 && (
            <span className="tw:rounded-full tw:bg-white tw:px-2 tw:py-0.5 tw:text-[11px] tw:font-bold tw:text-ink">{cfg.enquiries.count.toLocaleString()}</span>
          )}
        </a>
        <a className="apkx-button apkx-button-light" href={cfg.homeUrl} target="_blank" rel="noopener">
          View site <span aria-hidden="true">↗</span>
        </a>
      </div>
    </div>
  );
}

function Sidebar({ current, onSelect }) {
  return (
    <nav
      className="tw:flex tw:flex-wrap tw:gap-1 tw:min-[961px]:sticky tw:min-[961px]:top-12 tw:min-[961px]:flex-col tw:min-[961px]:flex-nowrap tw:min-[961px]:gap-5"
      aria-label="Theme settings sections"
    >
      {cfg.groups.map((group) => (
        <div key={group.label} className="tw:contents tw:min-[961px]:block">
          <p className="tw:m-0 tw:mb-1.5 tw:hidden tw:px-3 tw:text-[11px] tw:font-semibold tw:tracking-[0.12em] tw:text-neutral-400 tw:uppercase tw:min-[961px]:block">{group.label}</p>
          <ul className="tw:m-0 tw:contents tw:min-[961px]:flex tw:min-[961px]:flex-col tw:min-[961px]:gap-0.5">
            {group.items.map((it) => {
              return (
                <li key={it.key} className="tw:m-0 tw:list-none">
                  <a
                    className="apkx-nav-link"
                    href={`${cfg.adminUrl}?page=apkx-${it.key}`}
                    aria-current={it.key === current ? 'page' : undefined}
                    onClick={(e) => {
                      if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
                      e.preventDefault();
                      onSelect(it.key);
                    }}
                  >
                    <span className={`dashicons ${it.icon}`} aria-hidden="true"></span>
                    <span className="tw:flex-1">{it.title}</span>
                  </a>
                </li>
              );
            })}
          </ul>
        </div>
      ))}
    </nav>
  );
}

function StatusPanel() {
  return (
    <div className="tw:grid tw:grid-cols-2 tw:gap-3 tw:border-b tw:border-neutral-200 tw:bg-neutral-50 tw:px-8 tw:py-6 tw:sm:grid-cols-3 tw:xl:grid-cols-4">
      {cfg.status.map(([label, value]) => (
        <div key={label} className="tw:rounded-xl tw:border tw:border-neutral-200 tw:bg-white tw:px-4 tw:py-3">
          <p className="tw:m-0 tw:text-[11px] tw:font-semibold tw:tracking-[0.1em] tw:text-neutral-400 tw:uppercase">{label}</p>
          <p className="tw:mt-1 tw:mb-0 tw:text-base tw:font-semibold tw:text-ink">{value}</p>
        </div>
      ))}
    </div>
  );
}

function ImportExport({ onImported, notify }) {
  const fileRef = useRef(null);
  const [busy, setBusy] = useState('');
  const card = 'tw:flex tw:flex-col tw:gap-3 tw:rounded-xl tw:border tw:border-neutral-200 tw:p-5';
  const title = 'tw:m-0 tw:text-sm tw:font-semibold tw:text-ink';
  const text = 'tw:m-0 tw:text-xs tw:leading-relaxed tw:text-neutral-500';

  const exportFile = async () => {
    setBusy('export');
    try {
      const { filename, data } = await api('export');
      const blob = new Blob([JSON.stringify(data, null, 4)], { type: 'application/json' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      document.body.append(a);
      a.click();
      a.remove();
      setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch (err) {
      notify('error', err.message);
    } finally {
      setBusy('');
    }
  };

  const importFile = async (e) => {
    e.preventDefault();
    const file = fileRef.current?.files?.[0];
    if (!file) return;
    if (!window.confirm('Importing replaces the current settings. Continue?')) return;
    setBusy('import');
    try {
      let data;
      try {
        data = JSON.parse(await file.text());
      } catch {
        throw new Error('Import failed: the file is not a valid APK Explorer settings export.');
      }
      const res = await api('import', { method: 'POST', body: data });
      fileRef.current.value = '';
      onImported();
      notify('success', 'Settings imported.');
    } catch (err) {
      notify('error', err.message);
    } finally {
      setBusy('');
    }
  };

  return (
    <section className="tw:mt-6 tw:rounded-2xl tw:border tw:border-neutral-200 tw:bg-white tw:px-8 tw:py-7 tw:shadow-sm">
      <p className="tw:m-0 tw:text-lg tw:font-bold tw:text-ink tw:font-display">Export / Import settings</p>
      <p className="tw:mt-1 tw:mb-5 tw:text-sm tw:text-neutral-500">Move every theme setting between sites (e.g. Laragon → live). Apps are content: use Tools → Export for those. The file holds the captcha secret keys and the SMTP password, so keep it private.</p>
      <div className="tw:grid tw:gap-4 tw:md:grid-cols-2">
        <div className={card}>
          <p className={title}>Export</p>
          <p className={text}>Downloads a .json file of the current settings.</p>
          <span>
            <button type="button" className="apkx-button apkx-button-ghost" onClick={exportFile} disabled={busy !== ''}>
              {busy === 'export' ? 'Preparing…' : 'Download export'}
            </button>
          </span>
        </div>
        <form className={card} onSubmit={importFile}>
          <p className={title}>Import</p>
          <label className={text} htmlFor="apkx-import-file">
            Choose an export file. It replaces the current settings.
          </label>
          <input ref={fileRef} type="file" id="apkx-import-file" accept="application/json,.json" required className="tw:text-xs" />
          <span>
            <button type="submit" className="apkx-button apkx-button-ghost" disabled={busy !== ''}>
              {busy === 'import' ? 'Importing…' : 'Import settings'}
            </button>
          </span>
        </form>
      </div>
    </section>
  );
}

/** Mail → Send test email (uses the saved settings, so it is off while there are unsaved changes). */
function MailTest({ dirty }) {
  const [to, setTo] = useState(cfg.userEmail || '');
  const [busy, setBusy] = useState(false);
  const [result, setResult] = useState(null); // { type: 'success' | 'error', text }

  const send = async (e) => {
    e.preventDefault();
    if (busy || dirty) return;
    setBusy(true);
    setResult(null);
    try {
      const res = await api('mail/test', { method: 'POST', body: { to } });
      setResult({ type: 'success', text: `Test email sent to ${res.to} with ${res.mailer}. Check the inbox (and spam folder).` });
    } catch (err) {
      setResult({ type: 'error', text: err.message });
    } finally {
      setBusy(false);
    }
  };

  return (
    <section className="tw:mt-6 tw:rounded-2xl tw:border tw:border-neutral-200 tw:bg-white tw:px-8 tw:py-7 tw:shadow-sm">
      <p className="tw:m-0 tw:text-lg tw:font-bold tw:text-ink tw:font-display">Send test email</p>
      <p className="tw:mt-1 tw:mb-5 tw:text-sm tw:text-neutral-500">Sends a short test message with the saved settings above, so you can check delivery before relying on the contact form.</p>
      <form className="tw:flex tw:flex-wrap tw:items-center tw:gap-3" onSubmit={send}>
        <label className="screen-reader-text" htmlFor="apkx-mail-test-to">
          Send the test to
        </label>
        <input type="email" id="apkx-mail-test-to" className="regular-text" value={to} onChange={(e) => setTo(e.target.value)} placeholder="you@example.com" required />
        <button type="submit" className="apkx-button apkx-button-ghost" disabled={busy || dirty}>
          {busy ? 'Sending…' : 'Send test email'}
        </button>
      </form>
      {dirty && <p className="tw:mt-3 tw:mb-0 tw:text-xs tw:text-amber-800">Save your changes first: the test uses the saved settings.</p>}
      {result && (
        <p
          role={result.type === 'error' ? 'alert' : 'status'}
          className={`tw:mt-4 tw:mb-0 tw:rounded-xl tw:px-4 tw:py-3 tw:text-sm ${result.type === 'error' ? 'tw:bg-red-50 tw:text-red-700' : 'tw:bg-emerald-50 tw:text-emerald-700'}`}
        >
          {result.text}
        </p>
      )}
    </section>
  );
}

/** Theme author credit (from the style.css header). */
function Credits() {
  const { name, url, version } = cfg.author || {};
  if (!name) return null;
  return (
    <p className="tw:mt-8 tw:mb-24 tw:text-xs tw:text-neutral-500">
      APK Explorer {version && `v${version}`} by{' '}
      {url ? (
        <a href={url} target="_blank" rel="noopener">
          {name}
        </a>
      ) : (
        name
      )}
    </p>
  );
}

/**
 * Theme Settings: one screen per apkx_* section, switched in-app.
 */
export default function AdminApp() {
  const [section, setSection] = useState(cfg.section);
  const [values, setValues] = useState(null);
  const [saved, setSaved] = useState('');
  const [images, setImages] = useState({});
  const [status, setStatus] = useState('loading'); // loading | ready | saving | error
  const [notice, setNotice] = useState(null);
  const [version, setVersion] = useState(0); // re-keys the fields after load/reset/import
  const [flash, setFlash] = useState(null); // { type: 'success' | 'error', text }

  const info = sectionInfo(section);
  const fields = cfg.fields[section] || [];
  const dirty = values !== null && JSON.stringify(values) !== saved;
  const dirtyRef = useRef(false);
  dirtyRef.current = dirty;

  const notify = useCallback((type, text) => setNotice({ type, text }), []);

  const apply = useCallback((res) => {
    setValues(res.values);
    setSaved(JSON.stringify(res.values));
    setImages((imgs) => ({ ...imgs, ...res.images }));
    setVersion((v) => v + 1);
  }, []);

  const load = useCallback(
    async (key) => {
      setStatus('loading');
      try {
        apply(await api(`settings/${key}`));
        setStatus('ready');
      } catch (err) {
        setStatus('error');
        notify('error', err.message);
      }
    },
    [apply, notify],
  );

  useEffect(() => {
    load(section);
    syncWpMenu();
  }, [section, load]);

  // Browser back/forward between sections.
  useEffect(() => {
    const onPop = () => {
      const page = new URLSearchParams(window.location.search).get('page') || 'apkx-general';
      const key = page.replace(/^apkx-/, '');
      if (cfg.fields[key]) setSection(key);
    };
    window.addEventListener('popstate', onPop);
    return () => window.removeEventListener('popstate', onPop);
  }, []);

  // Unsaved-changes warning when leaving wp-admin.
  useEffect(() => {
    const onBeforeUnload = (e) => {
      if (!dirtyRef.current) return;
      e.preventDefault();
      e.returnValue = '';
    };
    window.addEventListener('beforeunload', onBeforeUnload);
    return () => window.removeEventListener('beforeunload', onBeforeUnload);
  }, []);

  // wp-admin's own APK Explorer submenu links switch sections in-app too.
  useEffect(() => {
    const onClick = (e) => {
      const a = e.target instanceof Element ? e.target.closest('#toplevel_page_apkx-general a') : null;
      if (!a || e.metaKey || e.ctrlKey || e.shiftKey) return;
      const key = (new URL(a.href, window.location.href).searchParams.get('page') || '').replace(/^apkx-/, '');
      if (!cfg.fields[key]) return;
      e.preventDefault();
      select(key);
    };
    document.addEventListener('click', onClick);
    return () => document.removeEventListener('click', onClick);
  });

  const select = (key) => {
    if (key === section) return;
    if (dirtyRef.current && !window.confirm('You have unsaved changes. Leave this section without saving?')) return;
    setNotice(null);
    window.history.pushState({}, '', `${cfg.adminUrl}?page=apkx-${key}`);
    setSection(key);
    window.scrollTo(0, 0);
  };

  const onChange = (key, v) => setValues((vals) => ({ ...vals, [key]: v }));

  // Short confirmation in the floating save bar (the top notice may be scrolled out of view).
  const flashTimer = useRef(0);
  const showFlash = useCallback((type, text) => {
    clearTimeout(flashTimer.current);
    setFlash({ type, text });
    if (type !== 'error') flashTimer.current = setTimeout(() => setFlash(null), 2500);
  }, []);
  useEffect(() => () => clearTimeout(flashTimer.current), []);

  const save = async (e) => {
    e?.preventDefault();
    if (status === 'saving' || status === 'loading' || !values) return;
    setStatus('saving');
    try {
      apply(await api(`settings/${section}`, { method: 'POST', body: { values } }));
      notify('success', 'Settings saved.');
      showFlash('success', 'Saved');
      setStatus('ready');
    } catch (err) {
      setStatus('ready');
      notify('error', err.message);
      showFlash('error', 'Not saved: see the message at the top');
    }
  };

  const reset = async () => {
    if (!window.confirm('Reset this section to its default content? Your changes will be lost.')) return;
    setStatus('saving');
    try {
      apply(await api(`settings/${section}/reset`, { method: 'POST' }));
      notify('success', 'Section reset to defaults.');
      showFlash('success', 'Reset to defaults');
      setStatus('ready');
    } catch (err) {
      setStatus('ready');
      notify('error', err.message);
      showFlash('error', 'Not reset: see the message at the top');
    }
  };

  // Ctrl+S / ⌘S saves the current section.
  const saveRef = useRef(save);
  saveRef.current = save;
  useEffect(() => {
    const onKey = (e) => {
      if ((e.ctrlKey || e.metaKey) && !e.altKey && e.key.toLowerCase() === 's') {
        e.preventDefault();
        saveRef.current();
      }
    };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, []);

  const ctx = useMemo(
    () => ({ images, files: {}, setFile() {}, cfg, setImage: (id, url) => setImages((imgs) => ({ ...imgs, [id]: url })) }),
    [images],
  );

  const busy = status === 'loading' || status === 'saving';

  return (
    <FieldContext.Provider value={ctx}>
      <Notice notice={notice} onClose={() => setNotice(null)} />
      <Header />

      <div className="tw:mt-6 tw:grid tw:items-start tw:gap-6 tw:min-[961px]:grid-cols-[232px_minmax(0,1fr)]">
        <Sidebar current={section} onSelect={select} />

        <div className="tw:min-w-0">
          <div className="tw:min-w-0">
          <section className="apkx-card tw:rounded-2xl tw:border tw:border-neutral-200 tw:bg-white tw:shadow-sm">
            <header className="tw:flex tw:flex-wrap tw:items-start tw:justify-between tw:gap-4 tw:border-b tw:border-neutral-200 tw:px-8 tw:py-7">
              <div className="tw:flex tw:items-start tw:gap-4">
                <span className="tw:flex tw:size-11 tw:flex-none tw:items-center tw:justify-center tw:rounded-xl tw:bg-neutral-100 tw:text-ink" aria-hidden="true">
                  <span className={`dashicons ${info.icon}`}></span>
                </span>
                <div>
                  <p className="tw:m-0 tw:text-2xl tw:leading-tight tw:font-bold tw:tracking-tight tw:text-ink tw:font-display">{info.title}</p>
                  {info.description && <p className="tw:mt-1 tw:mb-0 tw:max-w-xl tw:text-sm tw:text-neutral-500">{info.description}</p>}
                </div>
              </div>
            </header>

            {section === 'general' && <StatusPanel />}

            <form id="apkx-settings-form" onSubmit={save} aria-busy={busy ? 'true' : 'false'} className={status === 'loading' ? 'tw:opacity-50' : undefined}>
              <div className="tw:px-8">
                {values ? (
                  <FieldTable key={`${section}-${version}`} fields={fields} values={values} onChange={onChange} base={`apkx_${section}`} groups={cfg.fieldGroups?.[section] ?? null} columns={cfg.columns?.[section] ?? 1} />
                ) : (
                  <p className="tw:py-8 tw:text-sm tw:text-neutral-500">{status === 'error' ? 'The settings could not be loaded.' : 'Loading…'}</p>
                )}
              </div>
            </form>

          </section>

          {section === 'mail' && values && <MailTest dirty={dirty} />}

          {section === 'general' && (
            <ImportExport
              notify={notify}
              onImported={() => load(section)}
            />
          )}

          <Credits />
          </div>
        </div>
      </div>
      {/* Floating save bar: always in view, so you can save and move on from anywhere on the page. */}
      <div className="apkx-savebar" role="region" aria-label="Save settings">
        <span className="apkx-savebar-status" aria-live="polite">
          {flash ? (
            <span className={`tw:inline-flex tw:items-center tw:gap-2 ${flash.type === 'error' ? 'tw:text-red-700' : 'tw:text-emerald-700'}`}>
              <span className={`dashicons ${flash.type === 'error' ? 'dashicons-warning' : 'dashicons-yes-alt'}`} aria-hidden="true"></span>
              {flash.text}
            </span>
          ) : dirty ? (
            <span className="tw:inline-flex tw:items-center tw:gap-2 tw:text-neutral-600">
              <span className="tw:size-2 tw:rounded-full tw:bg-amber-500" aria-hidden="true"></span>Unsaved changes
            </span>
          ) : (
            <span className="tw:text-neutral-400">
              {info.title}: all changes saved
            </span>
          )}
        </span>
        <span className="tw:flex tw:flex-wrap tw:gap-2">
          <button type="button" className="apkx-button apkx-button-ghost" onClick={reset} disabled={busy || !values}>
            Reset to defaults
          </button>
          <button
            type="submit"
            form="apkx-settings-form"
            className="apkx-button apkx-button-primary"
            disabled={busy || !values}
            title="Save changes (Ctrl+S)"
            aria-keyshortcuts="Control+S Meta+S"
          >
            {status === 'saving' ? 'Saving…' : 'Save changes'}
          </button>
        </span>
      </div>
    </FieldContext.Provider>
  );
}
