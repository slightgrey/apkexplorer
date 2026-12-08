/**
 * Grid/list view and sort order (DESIGN.md §4.2). Defaults come from Settings → Explorer;
 * the visitor's choice is kept in localStorage. Phones default to the list view.
 */
import { useMemo } from 'react';
import { useData } from '@/lib/data';
import { useLocalStorage } from './useLocalStorage';
import { useBreakpoint } from './useMedia';

export const SORT_KEYS = {
  name: 'Name',
  modified: 'Date modified',
  size: 'Size',
  downloads: 'Downloads',
};

export function useViewPrefs() {
  const { settings } = useData();
  const bp = useBreakpoint();
  const ex = settings.explorer;
  const [view, setView] = useLocalStorage('apkx-view', null);
  const [sort, setSort] = useLocalStorage('apkx-sort', null);
  const defaultSort = useMemo(
    () => ({ key: SORT_KEYS[ex.defaultSort] ? ex.defaultSort : 'modified', dir: ex.sortDir === 'asc' ? 'asc' : 'desc' }),
    [ex.defaultSort, ex.sortDir],
  );

  return {
    view: view ?? (bp === 'mobile' ? 'list' : ex.defaultView === 'list' ? 'list' : 'grid'),
    setView,
    sort: sort && SORT_KEYS[sort.key] ? sort : defaultSort,
    setSort,
  };
}

const collator = new Intl.Collator(undefined, { numeric: true, sensitivity: 'base' });

/** Sort app payloads in place-safe fashion. */
export function sortApps(apps, { key, dir }) {
  const sign = dir === 'asc' ? 1 : -1;
  const value = {
    name: (a) => a.title,
    modified: (a) => a.modified,
    size: (a) => a.size_bytes || 0,
    downloads: (a) => a.download_count || 0,
  }[key];
  return [...apps].sort((a, b) => {
    const x = value(a);
    const y = value(b);
    const c = typeof x === 'number' ? x - y : key === 'name' ? collator.compare(x, y) : String(x).localeCompare(String(y));
    return c !== 0 ? c * sign : collator.compare(a.title, b.title);
  });
}

export function sortFolders(folders, { key, dir }) {
  const sign = key === 'name' && dir === 'desc' ? -1 : 1;
  return [...folders].sort((a, b) => collator.compare(a.name, b.name) * sign);
}
