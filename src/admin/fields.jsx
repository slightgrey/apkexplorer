/**
 * Field controls for Theme Settings and the App details box. One component per field type in
 * config/fields.php. Values are plain JSON; the server sanitises them again
 * (APKX\Admin\Sanitizer).
 */
import { createContext, useContext, useEffect, useRef, useState } from 'react';
import { arrayMove, useSortable } from './useSortable';

/**
 * images: attachment id → thumbnail URL. files: attachment id → { name, size, sha }.
 */
export const FieldContext = createContext({ images: {}, setImage() {}, files: {}, setFile() {}, cfg: {} });

/** Types whose label is not tied to a single input. */
const GROUP_TYPES = ['repeater', 'order', 'toggle', 'link', 'image', 'editor', 'file', 'gallery'];
const WIDE_TYPES = ['repeater', 'code', 'editor', 'gallery'];

const htmlId = (raw) => raw.replace(/[^A-Za-z0-9_-]+/g, '-').toLowerCase();

/** A field with `show_if: { key: value }` only shows while those sibling values match. */
const visible = (field, values) => !field.show_if || Object.entries(field.show_if).every(([key, want]) => values[key] === want);

const COLUMNS = 'tw:md:grid-cols-[minmax(0,240px)_minmax(0,1fr)]';

/** One label / control row. */
function FieldRow({ field, base, values, onChange }) {
  const id = htmlId(`${base}-${field.key}`);
  const label = field.label ?? field.key;
  const wide = WIDE_TYPES.includes(field.type);
  return (
    <div className={`apkx-field-row tw:grid tw:gap-x-10 tw:gap-y-3 tw:py-6 ${wide ? 'is-wide' : COLUMNS}`} data-type={field.type}>
      <div className="tw:min-w-0">
        {GROUP_TYPES.includes(field.type) ? (
          <span className="tw:block tw:text-[13px] tw:font-semibold tw:text-neutral-900">{label}</span>
        ) : (
          <label className="tw:block tw:text-[13px] tw:font-semibold tw:text-neutral-900" htmlFor={id}>
            {label}
          </label>
        )}
        {field.help && <p className="tw:mt-1 tw:mb-0 tw:text-xs tw:leading-relaxed tw:text-neutral-500">{field.help}</p>}
      </div>
      <div className="tw:min-w-0">
        <Field field={field} id={id} value={values[field.key]} onChange={(v) => onChange(field.key, v)} />
      </div>
    </div>
  );
}

/**
 * Label / control rows for a section. With `groups` (config/fields.php → 'groups'), fields are
 * shown under titled blocks in that order, with jump links at the top; ungrouped fields come first.
 * compact: the fields column beside the live preview; admin.css (.apkx-fields-compact) stacks
 * labels above inputs at ≥1280px.
 */
export function FieldTable({ fields, values, onChange, base, compact = false, groups = null, columns = 1 }) {
  const shown = fields.filter((field) => visible(field, values));
  const rows = (list) => list.map((field) => <FieldRow key={field.key} field={field} base={base} values={values} onChange={onChange} />);
  const cls = `apkx-fields${compact ? ' apkx-fields-compact' : ''}`;

  if (!groups || !Object.keys(groups).length) {
    // columns: 2 → side by side on wide screens (admin.css .apkx-fields-cols-2); wide fields span both.
    if (columns === 2 && !compact) return <div className={`${cls} apkx-fields-cols-2`}>{rows(shown)}</div>;
    return <div className={`${cls} tw:divide-y tw:divide-neutral-200`}>{rows(shown)}</div>;
  }

  if (columns === 2 && !compact) return <GroupCards cls={cls} shown={shown} groups={groups} base={base} rows={rows} />;
  return <GroupedFields cls={cls} shown={shown} groups={groups} base={base} rows={rows} />;
}

/** Group heading: icon tile, title and note. Shared by the stacked groups and the cards. */
function GroupHead({ id, icon, title, help }) {
  return (
    <header className="apkx-field-group-head">
      {icon && (
        <span className="apkx-field-group-icon" aria-hidden="true">
          <span className={`dashicons ${icon}`}></span>
        </span>
      )}
      <div>
        <h2 id={id} tabIndex={-1}>
          {title}
        </h2>
        {help && <p>{help}</p>}
      </div>
    </header>
  );
}

/**
 * Groups as cards in two stacks (sections with 'columns' => 2, e.g. Performance).
 * Each group's 'column' (1 or 2) picks its stack; on narrow screens the stacks run one after
 * the other. Every card is short, so no jump nav is needed.
 */
function GroupCards({ cls, shown, groups, base, rows }) {
  const blocks = Object.entries(groups)
    .map(([key, g]) => ({ key, ...g, fields: shown.filter((f) => f.group === key) }))
    .filter((b) => b.fields.length);
  const ungrouped = shown.filter((f) => !f.group || !groups[f.group]);
  const stack = (n) => blocks.filter((b) => (Number(b.column) === 2 ? 2 : 1) === n);
  const card = (b) => {
    const id = htmlId(`${base}-group-${b.key}`);
    return (
      <section key={b.key} id={id} className="apkx-group-card" aria-labelledby={`${id}-title`}>
        <GroupHead id={`${id}-title`} icon={b.icon} title={b.title} help={b.help} />
        <div className="apkx-group-card-rows">{rows(b.fields)}</div>
      </section>
    );
  };
  return (
    <div className={`${cls} apkx-group-cards-wrap`}>
      {ungrouped.length > 0 && <div className="tw:divide-y tw:divide-neutral-200">{rows(ungrouped)}</div>}
      <div className="apkx-group-cards">
        <div className="apkx-group-stack">{stack(1).map(card)}</div>
        <div className="apkx-group-stack">{stack(2).map(card)}</div>
      </div>
    </div>
  );
}

/** wp-admin bar height (32px, 46px on small screens), from core's own CSS variable. */
const adminBarHeight = () => {
  const v = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--wp-admin--admin-bar--height'), 10);
  return Number.isFinite(v) ? v : document.getElementById('wpadminbar') ? 32 : 0;
};

/**
 * Titled field groups with a sticky jump nav. The nav sticks under the wp-admin bar while the
 * section scrolls, and highlights the group currently in view.
 */
function GroupedFields({ cls, shown, groups, base, rows }) {
  const navRef = useRef(null);
  const ungrouped = shown.filter((f) => !f.group || !groups[f.group]);
  const blocks = Object.entries(groups)
    .map(([key, g]) => ({ key, ...g, fields: shown.filter((f) => f.group === key) }))
    .filter((b) => b.fields.length);
  const groupId = (key) => htmlId(`${base}-group-${key}`);
  const [active, setActive] = useState(blocks[0]?.key ?? '');
  const withNav = blocks.length > 2;

  // Space taken at the top of the window: the admin bar plus the sticky nav.
  const topOffset = () => adminBarHeight() + (navRef.current?.offsetHeight ?? 0) + 12;

  // Scrollspy: the active group is the last one whose heading has passed under the nav.
  const keys = blocks.map((b) => b.key).join('|');
  useEffect(() => {
    if (!withNav) return undefined;
    let frame = 0;
    const update = () => {
      frame = 0;
      const line = topOffset() + 8;
      let current = blocks[0]?.key ?? '';
      for (const b of blocks) {
        const el = document.getElementById(groupId(b.key));
        if (el && el.getBoundingClientRect().top <= line) current = b.key;
      }
      // At the very bottom the last group can't reach the line, so treat it as active.
      if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2) current = blocks[blocks.length - 1].key;
      setActive(current);
    };
    const onScroll = () => {
      if (!frame) frame = requestAnimationFrame(update);
    };
    update();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    return () => {
      cancelAnimationFrame(frame);
      window.removeEventListener('scroll', onScroll);
      window.removeEventListener('resize', onScroll);
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [keys, withNav]);

  const jump = (e, key) => {
    e.preventDefault();
    const el = document.getElementById(groupId(key));
    if (!el) return;
    window.scrollTo({ top: el.getBoundingClientRect().top + window.scrollY - topOffset(), behavior: 'smooth' });
    setActive(key);
    // Keyboard users land on the group heading.
    el.querySelector('h2')?.focus({ preventScroll: true });
  };

  return (
    <div className={cls}>
      {withNav && (
        <nav ref={navRef} className="apkx-group-nav" aria-label="Jump to a group">
          {blocks.map((b) => (
            <a key={b.key} href={`#${groupId(b.key)}`} aria-current={active === b.key ? 'true' : undefined} onClick={(e) => jump(e, b.key)}>
              {b.icon && <span className={`dashicons ${b.icon}`} aria-hidden="true"></span>}
              {b.title}
            </a>
          ))}
        </nav>
      )}
      {ungrouped.length > 0 && <div className="tw:divide-y tw:divide-neutral-200">{rows(ungrouped)}</div>}
      {blocks.map((b) => (
        <section key={b.key} id={groupId(b.key)} className="apkx-field-group" aria-labelledby={`${groupId(b.key)}-title`}>
          <GroupHead id={`${groupId(b.key)}-title`} icon={b.icon} title={b.title} help={b.help} />
          <div className="tw:divide-y tw:divide-neutral-200">{rows(b.fields)}</div>
        </section>
      ))}
    </div>
  );
}

/** One control by type. */
export function Field({ field, id, value, onChange, withHelp = false }) {
  const ctx = useContext(FieldContext);
  let control = null;

  switch (field.type) {
    case 'text':
    case 'slug':
    case 'tel':
    case 'email':
      control = (
        <input
          type="text"
          id={id}
          value={value ?? ''}
          inputMode={field.type === 'tel' ? 'tel' : field.type === 'email' ? 'email' : undefined}
          onChange={(e) => onChange(e.target.value)}
        />
      );
      break;

    case 'password':
      control = <SecretField id={id} value={value ?? ''} onChange={onChange} />;
      break;

    case 'url':
      control = <input type="text" inputMode="url" className="code" id={id} value={value ?? ''} placeholder="https://" onChange={(e) => onChange(e.target.value)} />;
      break;

    case 'number':
      control = (
        <input
          type="number"
          id={id}
          value={value ?? ''}
          min={field.min}
          max={field.max}
          onChange={(e) => onChange(e.target.value === '' ? '' : Number(e.target.value))}
        />
      );
      break;

    case 'textarea':
      control = <textarea rows={4} id={id} value={value ?? ''} onChange={(e) => onChange(e.target.value)} />;
      break;

    case 'list':
      control = (
        <>
          <textarea rows={5} id={id} value={Array.isArray(value) ? value.join('\n') : ''} onChange={(e) => onChange(e.target.value.split(/\r\n|\r|\n/))} />
          <p className="description">One item per line.</p>
        </>
      );
      break;

    case 'code':
      control = (
        <>
          <CodeField id={id} value={value ?? ''} onChange={onChange} settings={ctx.cfg.codeEditor} />
          {!ctx.cfg.unfiltered && <p className="description">Your account cannot save raw HTML, so changes here will be ignored.</p>}
        </>
      );
      break;

    case 'editor':
      control = <EditorField id={id.replace(/-/g, '_')} value={value ?? ''} onChange={onChange} />;
      break;

    case 'toggle':
      control = (
        <label className="apkx-switch" htmlFor={id}>
          <input type="checkbox" id={id} checked={Boolean(value)} onChange={(e) => onChange(e.target.checked)} />
          <span className="apkx-switch-ui" aria-hidden="true"></span>
          <span className="apkx-switch-text" data-on="On" data-off="Off" aria-hidden="true"></span>
        </label>
      );
      break;

    case 'select':
      control = (
        <select id={id} value={value ?? ''} onChange={(e) => onChange(e.target.value)}>
          {Object.entries(field.choices || {}).map(([key, label]) => (
            <option key={key} value={key}>
              {label}
            </option>
          ))}
        </select>
      );
      break;

    case 'link': {
      const v = value && typeof value === 'object' ? value : {};
      control = (
        <div className="apkx-link">
          <label>
            <span>Label</span>
            <input type="text" value={v.label ?? ''} onChange={(e) => onChange({ ...v, label: e.target.value })} />
          </label>
          <label>
            <span>Link</span>
            <input type="text" inputMode="url" className="code" value={v.url ?? ''} placeholder="/page/ or #section" onChange={(e) => onChange({ ...v, url: e.target.value })} />
          </label>
        </div>
      );
      break;
    }

    case 'image':
      control = <ImageField id={id} value={Number(value) || 0} onChange={onChange} />;
      break;

    case 'file':
      control = <FileField id={id} field={field} value={Number(value) || 0} onChange={onChange} />;
      break;

    case 'gallery':
      control = <GalleryField id={id} value={Array.isArray(value) ? value.map(Number).filter(Boolean) : []} onChange={onChange} />;
      break;

    case 'date':
      control = <input type="date" id={id} value={value ?? ''} onChange={(e) => onChange(e.target.value)} />;
      break;

    case 'color':
      control = (
        <span className="tw:inline-flex tw:items-center tw:gap-3">
          <input type="color" id={id} className="apkx-color" value={/^#[0-9a-f]{6}$/i.test(value ?? '') ? value : '#000000'} onChange={(e) => onChange(e.target.value)} />
          <code className="tw:text-xs">{value || '—'}</code>
        </span>
      );
      break;

    case 'order':
      control = <OrderField field={field} value={Array.isArray(value) ? value : []} onChange={onChange} />;
      break;

    case 'repeater':
      control = <RepeaterField field={field} id={id} rows={Array.isArray(value) ? value : []} onChange={onChange} />;
      break;

    default:
      control = null;
  }

  return (
    <>
      {control}
      {withHelp && field.help && <p className="description">{field.help}</p>}
    </>
  );
}

/* ------------------------------------------------------------ password (secret key) */

function SecretField({ id, value, onChange }) {
  const [shown, setShown] = useState(false);
  return (
    <div className="tw:flex tw:items-center tw:gap-2">
      <input
        type={shown ? 'text' : 'password'}
        id={id}
        value={value}
        autoComplete="new-password"
        spellCheck={false}
        className="code tw:flex-1"
        onChange={(e) => onChange(e.target.value)}
      />
      <button type="button" className="apkx-button apkx-button-ghost" aria-pressed={shown ? 'true' : 'false'} onClick={() => setShown((s) => !s)}>
        {shown ? 'Hide' : 'Show'}
      </button>
    </div>
  );
}

/* ------------------------------------------------------------- code (CodeMirror) */

function CodeField({ id, value, onChange, settings }) {
  const ref = useRef(null);
  const cm = useRef(null);
  const latest = useRef(onChange);
  latest.current = onChange;

  useEffect(() => {
    const wp = window.wp;
    if (!settings || !wp?.codeEditor || !ref.current) return undefined;
    const editor = wp.codeEditor.initialize(ref.current, settings);
    cm.current = editor.codemirror;
    cm.current.on('change', (inst) => latest.current(inst.getValue()));
    return () => {
      cm.current?.toTextArea();
      cm.current = null;
    };
  }, [settings]);

  // Without CodeMirror the textarea is controlled directly.
  if (!settings || !window.wp?.codeEditor) {
    return <textarea className="code apkx-code" rows={8} id={id} value={value} onChange={(e) => onChange(e.target.value)} />;
  }
  return <textarea ref={ref} className="code apkx-code" rows={8} id={id} defaultValue={value} />;
}

/* -------------------------------------------------------- editor (TinyMCE teeny) */

function EditorField({ id, value, onChange }) {
  const ref = useRef(null);
  const latest = useRef(onChange);
  latest.current = onChange;

  useEffect(() => {
    const wp = window.wp;
    const textarea = ref.current;
    if (!textarea) return undefined;
    const onInput = () => latest.current(textarea.value);
    textarea.addEventListener('input', onInput);

    if (wp?.editor?.initialize) {
      wp.editor.initialize(id, {
        tinymce: {
          wpautop: true,
          toolbar1: 'bold,italic,link,bullist,numlist,undo,redo',
          setup(ed) {
            ed.on('change input keyup undo redo', () => latest.current(ed.getContent()));
          },
        },
        quicktags: { buttons: 'strong,em,link,ul,ol,li' },
        mediaButtons: false,
      });
    }
    return () => {
      textarea.removeEventListener('input', onInput);
      if (wp?.editor?.remove) wp.editor.remove(id);
    };
    // The editor owns the content after mount; the parent re-keys it to reload.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [id]);

  return <textarea ref={ref} id={id} rows={8} defaultValue={value} className="tw:w-full" />;
}

/* ------------------------------------------------------------- image (wp.media) */

function ImageField({ id, value, onChange }) {
  const { images, setImage } = useContext(FieldContext);
  const frame = useRef(null);

  const choose = () => {
    const wp = window.wp;
    if (!wp?.media) return;
    if (!frame.current) {
      frame.current = wp.media({ title: 'Choose image', button: { text: 'Use this image' }, library: { type: 'image' }, multiple: false });
    }
    frame.current.off('select');
    frame.current.on('select', () => {
      const att = frame.current.state().get('selection').first().toJSON();
      const thumb = att.sizes?.thumbnail?.url || att.sizes?.medium?.url || att.url;
      setImage(att.id, thumb);
      onChange(att.id);
    });
    frame.current.open();
  };

  const preview = value ? images[value] : '';

  return (
    <div className="apkx-image">
      <div className="apkx-image-preview" id={id}>
        {preview ? <img src={preview} alt="" /> : null}
      </div>
      <div className="tw:flex tw:flex-wrap tw:gap-2">
        <button type="button" className="apkx-button apkx-button-ghost" onClick={choose}>
          Choose image
        </button>
        {value > 0 && (
          <button type="button" className="apkx-button apkx-button-ghost apkx-button-danger" onClick={() => onChange(0)}>
            Remove
          </button>
        )}
      </div>
    </div>
  );
}

/* ------------------------------------------------------- file (wp.media, e.g. APK) */

function FileField({ id, field, value, onChange }) {
  const { files, setFile } = useContext(FieldContext);
  const frame = useRef(null);
  const apk = field.accept === 'apk';
  const [error, setError] = useState('');

  const choose = () => {
    const wp = window.wp;
    if (!wp?.media) return;
    if (!frame.current) {
      frame.current = wp.media({
        title: apk ? 'Select APK' : 'Select file',
        button: { text: apk ? 'Use this APK' : 'Use this file' },
        multiple: false,
      });
    }
    frame.current.off('select');
    frame.current.on('select', () => {
      const att = frame.current.state().get('selection').first().toJSON();
      const name = att.filename || att.title || `#${att.id}`;
      if (apk && !/\.apk$/i.test(name)) {
        setError(`${name} is not an .apk file.`);
        return;
      }
      setError('');
      setFile(att.id, { name, size: att.filesizeHumanReadable || '', sha: '' });
      onChange(att.id);
    });
    frame.current.open();
  };

  const info = value ? files[value] : null;

  return (
    <div className="apkx-file" id={id}>
      {value > 0 && (
        <div className="apkx-file-card">
          <span className="dashicons dashicons-media-archive" aria-hidden="true"></span>
          <span className="tw:min-w-0">
            <span className="apkx-file-name">{info?.name || `Attachment #${value}`}</span>
            <span className="apkx-file-meta">
              {[info?.size, info?.sha ? `SHA-256 ${info.sha.slice(0, 12)}…` : 'SHA-256 is computed on save'].filter(Boolean).join(' · ')}
            </span>
          </span>
        </div>
      )}
      <div className="tw:flex tw:flex-wrap tw:gap-2">
        <button type="button" className="apkx-button apkx-button-ghost" onClick={choose}>
          {value ? (apk ? 'Replace APK' : 'Replace file') : apk ? 'Select APK' : 'Select file'}
        </button>
        {value > 0 && (
          <button type="button" className="apkx-button apkx-button-ghost apkx-button-danger" onClick={() => onChange(0)}>
            Remove
          </button>
        )}
      </div>
      {error && (
        <p className="description tw:text-red-700" role="alert">
          {error}
        </p>
      )}
    </div>
  );
}

/* --------------------------------------------------------- gallery (wp.media) */

function GalleryField({ id, value, onChange }) {
  const { images, setImage } = useContext(FieldContext);
  const frame = useRef(null);
  const move = (from, to) => to >= 0 && to < value.length && onChange(arrayMove(value, from, to));
  const { dragging, item, handle } = useSortable(move);

  const add = () => {
    const wp = window.wp;
    if (!wp?.media) return;
    if (!frame.current) {
      frame.current = wp.media({ title: 'Add screenshots', button: { text: 'Add to gallery' }, library: { type: 'image' }, multiple: 'add' });
    }
    frame.current.off('select');
    frame.current.on('select', () => {
      const picked = frame.current
        .state()
        .get('selection')
        .toJSON()
        .map((att) => {
          setImage(att.id, att.sizes?.thumbnail?.url || att.sizes?.medium?.url || att.url);
          return att.id;
        });
      onChange([...new Set([...value, ...picked])]);
    });
    frame.current.open();
  };

  return (
    <div className="apkx-gallery" id={id}>
      {value.length > 0 && (
        <ul className="apkx-gallery-list">
          {value.map((imgId, i) => (
            <li key={imgId} className={`apkx-gallery-item${dragging === i ? ' is-dragging' : ''}`} {...item(i)} {...handle(i)}>
              {images[imgId] ? <img src={images[imgId]} alt="" /> : <span className="apkx-gallery-missing">#{imgId}</span>}
              <span className="apkx-gallery-tools">
                <MoveButtons label={`screenshot ${i + 1}`} onUp={() => move(i, i - 1)} onDown={() => move(i, i + 1)} />
                <button type="button" className="apkx-icon-btn" aria-label={`Remove screenshot ${i + 1}`} onClick={() => onChange(value.filter((x) => x !== imgId))}>
                  <span className="dashicons dashicons-no-alt" aria-hidden="true"></span>
                </button>
              </span>
            </li>
          ))}
        </ul>
      )}
      <button type="button" className="apkx-button apkx-button-ghost" onClick={add}>
        <span className="dashicons dashicons-format-gallery" aria-hidden="true"></span>
        {value.length ? 'Add more' : 'Add screenshots'}
      </button>
    </div>
  );
}

/* ----------------------------------------------------------------- shared bits */

function MoveButtons({ label, onUp, onDown }) {
  return (
    <span className="apkx-move">
      <button type="button" className="apkx-icon-btn" aria-label={`Move ${label} up`} onClick={onUp}>
        <span className="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span>
      </button>
      <button type="button" className="apkx-icon-btn" aria-label={`Move ${label} down`} onClick={onDown}>
        <span className="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
      </button>
    </span>
  );
}

/* ------------------------------------------------------------ order (Home layout) */

function OrderField({ field, value, onChange }) {
  const choices = field.choices || {};
  const known = Object.keys(choices);
  const keys = [...new Set([...value.filter((k) => known.includes(k)), ...known])];
  const move = (from, to) => to >= 0 && to < keys.length && onChange(arrayMove(keys, from, to));
  const { dragging, item, handle } = useSortable(move);

  return (
    <ul className="apkx-order">
      {keys.map((key, i) => (
        <li key={key} className={`apkx-order-item${dragging === i ? ' is-dragging' : ''}`} {...item(i)} {...handle(i)}>
          <span className="apkx-handle dashicons dashicons-menu" aria-hidden="true"></span>
          <span className="apkx-order-num" aria-hidden="true"></span>
          <span className="apkx-order-label">{choices[key]}</span>
          <MoveButtons label={choices[key]} onUp={() => move(i, i - 1)} onDown={() => move(i, i + 1)} />
        </li>
      ))}
    </ul>
  );
}

/* --------------------------------------------------------------------- repeater */

let rowSeq = 0;
const newKey = () => `r${++rowSeq}`;

function rowTitle(field, row) {
  const key = field.row_title;
  if (!key || row[key] === undefined || row[key] === null || typeof row[key] === 'object') return '';
  const sub = field.fields.find((f) => f.key === key);
  const raw = String(row[key]);
  if (sub && sub.type === 'select' && sub.choices && sub.choices[raw]) return sub.choices[raw];
  return raw;
}

function emptyRow(field) {
  const row = {};
  field.fields.forEach((sub) => {
    if (sub.type === 'toggle') row[sub.key] = false;
    else if (sub.type === 'list') row[sub.key] = [];
    else if (sub.type === 'link') row[sub.key] = { label: '', url: '' };
    else if (sub.type === 'image' || sub.type === 'file' || sub.type === 'number') row[sub.key] = 0;
    else if (sub.type === 'gallery') row[sub.key] = [];
    else if (sub.type === 'date') row[sub.key] = new Date().toISOString().slice(0, 10);
    else if (sub.type === 'select') row[sub.key] = Object.keys(sub.choices || {})[0] ?? '';
    else row[sub.key] = '';
  });
  return row;
}

function RepeaterField({ field, id, rows, onChange }) {
  const max = Number(field.max || 0);
  // Stable React keys and open/closed state, kept alongside the plain row values.
  const [meta, setMeta] = useState(() => rows.map(() => ({ key: newKey(), open: false })));
  const rowRefs = useRef({});

  // Keep meta in step if rows arrive from outside (load, reset, import).
  const synced = meta.length === rows.length ? meta : rows.map((_, i) => meta[i] ?? { key: newKey(), open: false });
  if (synced !== meta) setMeta(synced);

  const move = (from, to) => {
    if (to < 0 || to >= rows.length) return;
    setMeta((m) => arrayMove(m, from, to));
    onChange(arrayMove(rows, from, to));
  };
  const { dragging, item, handle } = useSortable(move);

  // 'add_to' => 'top' (e.g. Versions, where row 1 is the latest release).
  const top = field.add_to === 'top';
  const add = () => {
    if (max && rows.length >= max) return;
    const m = { key: newKey(), open: true };
    setMeta((list) => (top ? [m, ...list] : [...list, m]));
    onChange(top ? [emptyRow(field), ...rows] : [...rows, emptyRow(field)]);
  };
  const remove = (i) => {
    if (!window.confirm('Remove this row?')) return;
    setMeta((m) => m.filter((_, j) => j !== i));
    onChange(rows.filter((_, j) => j !== i));
  };
  const toggle = (i) => setMeta((m) => m.map((x, j) => (j === i ? { ...x, open: !x.open } : x)));
  const setSub = (i, key, v) => onChange(rows.map((row, j) => (j === i ? { ...row, [key]: v } : row)));

  const foot = (
    <p className="apkx-repeater-foot">
      <button type="button" className="apkx-button apkx-add" onClick={add} disabled={Boolean(max) && rows.length >= max}>
        <span className="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
        {field.add_label || 'Add row'}
      </button>
      <span>{max ? `Up to ${max}. Drag to reorder.` : 'Drag to reorder.'}</span>
    </p>
  );

  return (
    <div className="apkx-repeater">
      {top && foot}
      <div className="apkx-rows">
        {rows.map((row, i) => {
          const m = synced[i];
          const title = rowTitle(field, row);
          const bodyId = `${id}-${m.key}-body`;
          return (
            <div key={m.key} ref={(el) => (rowRefs.current[m.key] = el)} className={`apkx-row${m.open ? '' : ' is-collapsed'}${dragging === i ? ' is-dragging' : ''}`} {...item(i)}>
              <div className="apkx-row-head">
                <span className="apkx-handle dashicons dashicons-menu" aria-hidden="true" {...handle(i, () => rowRefs.current[m.key])}></span>
                <button type="button" className="apkx-row-toggle" aria-expanded={m.open ? 'true' : 'false'} aria-controls={bodyId} onClick={() => toggle(i)}>
                  <span className="apkx-row-title">{title !== '' ? title : '(new row)'}</span>
                </button>
                <MoveButtons label={title !== '' ? title : 'row'} onUp={() => move(i, i - 1)} onDown={() => move(i, i + 1)} />
                <button type="button" className="apkx-remove" onClick={() => remove(i)}>
                  Remove
                </button>
              </div>
              <div className="apkx-row-body" id={bodyId}>
                {field.fields.map((sub) => {
                  const subId = `${id}-${m.key}-${sub.key}`;
                  return (
                    <div key={sub.key} className="apkx-sub">
                      {GROUP_TYPES.includes(sub.type) ? (
                        <span className="apkx-sub-label">{sub.label ?? sub.key}</span>
                      ) : (
                        <label className="apkx-sub-label" htmlFor={subId}>
                          {sub.label ?? sub.key}
                        </label>
                      )}
                      <Field field={sub} id={subId} value={row[sub.key]} onChange={(v) => setSub(i, sub.key, v)} withHelp />
                    </div>
                  );
                })}
              </div>
            </div>
          );
        })}
      </div>
      {!top && foot}
    </div>
  );
}
