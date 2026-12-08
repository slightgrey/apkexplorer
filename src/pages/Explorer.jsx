/**
 * Explorer views (DESIGN.md §2): /, /folder/*, /recent, /popular, /search.
 *
 * Desktop: a click selects, a double click or Enter opens. Tablet: a tap selects and opens the
 * preview drawer (folders open at once). Phone: a tap opens.
 */
import { useCallback, useEffect, useMemo, useRef } from 'react';
import { Link } from 'react-router-dom';
import { FolderOpen, SearchX } from 'lucide-react';
import { useData } from '@/lib/data';
import { useRoute } from '@/hooks/useRoute';
import { appItem, folderItem, useExplorer } from '@/hooks/useExplorer';
import { useBreakpoint } from '@/hooks/useMedia';
import { dialogOpen, isTyping } from '@/hooks/useKeyboardNav';
import { sortApps, sortFolders } from '@/hooks/useViewPrefs';
import { isNew } from '@/lib/format';
import ItemGrid from '@/components/explorer/ItemGrid';
import ItemList from '@/components/explorer/ItemList';
import AppIcon from '@/components/explorer/AppIcon';
import EmptyState from '@/components/explorer/EmptyState';

const norm = (s) =>
  String(s || '')
    .toLocaleLowerCase()
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '');

/** Every word of the query appears in the app's name, description, package, features or folders. */
function matches(app, words) {
  const hay = norm([app.title, app.excerpt, app.package, ...app.features, ...app.categories.map((c) => c.name)].join(' '));
  return words.every((w) => hay.includes(w));
}

/** The view's folder, label and contents. */
function useContents(route, data) {
  return useMemo(() => {
    switch (route.type) {
      case 'folder': {
        const folder = data.folderById(route.id) || data.folderByPath(route.path);
        if (!folder) return { label: 'Not found', folder: null, folders: [], apps: [] };
        return { label: folder.name, folder, folders: folder.children || [], apps: data.appsIn(folder.id) };
      }
      case 'recent':
        return { label: 'Recent', folder: null, folders: [], apps: data.apps };
      case 'popular':
        return { label: 'Most downloaded', folder: null, folders: [], apps: data.apps };
      case 'search': {
        const words = norm(route.q).split(/\s+/).filter(Boolean);
        if (!words.length) return { label: 'Search', folder: null, folders: [], apps: [], q: '' };
        return {
          label: `Search results for “${route.q}”`,
          folder: null,
          folders: data.folders.filter((f) => words.every((w) => norm(`${f.name} ${f.path}`).includes(w))),
          apps: data.apps.filter((a) => matches(a, words)),
          q: route.q,
        };
      }
      default:
        return { label: 'This Device', folder: null, folders: data.tree, apps: data.apps };
    }
  }, [route, data]);
}

/** The option nearest in the arrow's direction (works across groups and any column count). */
function nextByGeometry(container, current, key) {
  const nodes = [...container.querySelectorAll('[data-key]')];
  const cur = current ? container.querySelector(`[data-key="${CSS.escape(current)}"]`) : null;
  if (!cur) return nodes[0]?.dataset.key ?? null;
  const i = nodes.indexOf(cur);
  if (key === 'ArrowLeft') return nodes[Math.max(0, i - 1)].dataset.key;
  if (key === 'ArrowRight') return nodes[Math.min(nodes.length - 1, i + 1)].dataset.key;
  if (key === 'Home') return nodes[0].dataset.key;
  if (key === 'End') return nodes[nodes.length - 1].dataset.key;

  const r = cur.getBoundingClientRect();
  const cx = r.left + r.width / 2;
  const down = key === 'ArrowDown';
  const rows = nodes
    .map((n) => ({ n, rect: n.getBoundingClientRect() }))
    .filter(({ rect }) => (down ? rect.top >= r.bottom - 2 : rect.bottom <= r.top + 2));
  if (!rows.length) return current;
  const edge = down ? Math.min(...rows.map((x) => x.rect.top)) : Math.max(...rows.map((x) => x.rect.top));
  const row = rows.filter((x) => Math.abs(x.rect.top - edge) < 4);
  row.sort((a, b) => Math.abs(a.rect.left + a.rect.width / 2 - cx) - Math.abs(b.rect.left + b.rect.width / 2 - cx));
  return row[0].n.dataset.key;
}

function QuickAccess({ apps }) {
  const { settings } = useData();
  if (!apps.length) return null;
  return (
    <section aria-labelledby="apkx-quick-access" className="mb-5">
      <h2 id="apkx-quick-access" className="mb-2 px-1 text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
        Quick access
      </h2>
      {/* Phones: one row that scrolls sideways (scrollbar hidden). Wider screens: a wrapping grid. */}
      <ul className="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 [scrollbar-width:none] sm:mx-0 sm:grid sm:grid-cols-[repeat(auto-fill,minmax(13rem,1fr))] sm:overflow-visible sm:px-0 [&::-webkit-scrollbar]:hidden">
        {apps.map((app) => (
          <li key={app.id} className="shrink-0">
            <Link
              to={app.link}
              className="flex w-56 items-center sm:w-auto gap-3 rounded-lg border bg-card p-2.5 outline-none transition-colors duration-150 hover:bg-accent/50 focus-visible:ring-2 focus-visible:ring-ring"
            >
              <AppIcon app={app} size={40} fresh={isNew(app, settings.explorer.newDays)} />
              <span className="min-w-0">
                <span className="block truncate text-sm font-medium">{app.title}</span>
                <span className="block truncate font-mono text-[11px] text-muted-foreground">{app.version ? `v${app.version}` : '—'}</span>
              </span>
            </Link>
          </li>
        ))}
      </ul>
    </section>
  );
}

export default function Explorer() {
  const data = useData();
  const { route } = useRoute();
  const bp = useBreakpoint();
  const ex = useExplorer();
  const { sort, view, setSort, setListing, selectedKey, select, open, setPreview } = ex;
  const containerRef = useRef(null);
  const contents = useContents(route, data);

  const items = useMemo(
    () => [...sortFolders(contents.folders, sort).map(folderItem), ...sortApps(contents.apps, sort).map(appItem)],
    [contents, sort],
  );

  useEffect(() => {
    setListing({
      items,
      folder: contents.folder,
      label: contents.label,
      appCount: contents.folder ? contents.folder.count : contents.apps.length,
      folderCount: contents.folders.length,
    });
  }, [items, contents, setListing]);
  useEffect(() => () => setListing(null), [setListing]);

  const quick = useMemo(() => {
    const n = Number(data.settings.explorer.quickAccess) || 0;
    if (route.type !== 'home' || !n) return [];
    return sortApps(data.apps, { key: 'modified', dir: 'desc' }).slice(0, n);
  }, [route.type, data]);

  const activate = useCallback(
    (item) => {
      if (bp === 'mobile') {
        open(item);
      } else if (bp === 'tablet') {
        if (item.kind === 'folder') open(item);
        else {
          select(item.key);
          setPreview(item);
        }
      } else {
        select(item.key);
      }
    },
    [bp, open, select, setPreview],
  );

  const focusItem = (key) => {
    const el = containerRef.current?.querySelector(`[data-key="${CSS.escape(key)}"]`);
    el?.focus({ preventScroll: false });
    el?.scrollIntoView({ block: 'nearest' });
  };

  const onKeyDown = (e) => {
    if (e.altKey || e.ctrlKey || e.metaKey || isTyping(e.target)) return;
    const container = containerRef.current;
    if (!container) return;
    if (e.key === 'Enter') {
      const item = items.find((i) => i.key === selectedKey);
      if (item) {
        e.preventDefault();
        open(item);
      }
      return;
    }
    if (e.key === ' ' && !selectedKey && items[0]) {
      e.preventDefault();
      select(items[0].key);
      return;
    }
    if (!['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) return;
    e.preventDefault();
    let next;
    if (view === 'list') {
      const i = items.findIndex((it) => it.key === selectedKey);
      if (e.key === 'Home') next = items[0]?.key;
      else if (e.key === 'End') next = items[items.length - 1]?.key;
      else if (e.key === 'ArrowDown') next = items[Math.min(items.length - 1, i + 1)]?.key;
      else if (e.key === 'ArrowUp') next = items[Math.max(0, i - 1)]?.key;
      else return;
    } else {
      next = nextByGeometry(container, selectedKey, e.key);
    }
    if (next) {
      select(next);
      focusItem(next);
    }
  };

  // Arrow keys with nothing focused start in the items.
  const keyRef = useRef(onKeyDown);
  keyRef.current = onKeyDown;
  useEffect(() => {
    const onDocKey = (e) => {
      if (e.defaultPrevented || dialogOpen()) return;
      const t = e.target;
      const idle = t === document.body || t === document.getElementById('apkx-main');
      if (!idle || !['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'Enter'].includes(e.key)) return;
      keyRef.current(e);
    };
    document.addEventListener('keydown', onDocKey);
    return () => document.removeEventListener('keydown', onDocKey);
  }, []);

  const showHeading = route.type !== 'home';
  const empty = items.length === 0;

  return (
    <div className="p-4">
      {route.type === 'search' && (
        <p className="mb-4 rounded-md border bg-muted/40 px-3 py-2 font-mono text-xs text-muted-foreground">
          Search results in: <span className="text-foreground">This Device</span>
          {contents.q && <> · {items.length} found</>}
        </p>
      )}
      {quick.length > 0 && <QuickAccess apps={quick} />}
      {showHeading && <h1 className="mb-3 px-1 text-base font-semibold">{contents.label}</h1>}
      {!showHeading && <h1 className="sr-only">{contents.label}</h1>}

      {empty ? (
        route.type === 'search' ? (
          <EmptyState icon={SearchX} title={contents.q ? `No apps match “${contents.q}”` : 'Type to search the apps'} />
        ) : (
          <EmptyState icon={FolderOpen} title="This folder is empty" action={route.type !== 'home' ? { to: data.homeUrl, label: 'Go to This Device' } : null} />
        )
      ) : view === 'list' ? (
        <ItemList
          label={contents.label}
          items={items}
          selectedKey={selectedKey}
          onActivate={activate}
          onOpen={open}
          onKeyDown={onKeyDown}
          containerRef={containerRef}
          sort={sort}
          setSort={setSort}
        />
      ) : (
        <ItemGrid label={contents.label} items={items} selectedKey={selectedKey} onActivate={activate} onOpen={open} onKeyDown={onKeyDown} containerRef={containerRef} />
      )}
    </div>
  );
}
