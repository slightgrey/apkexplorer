/**
 * State shared by the explorer views and the shell around them: the items on screen (for the
 * status bar), the selected item (details pane, preview drawer) and open/download actions.
 *
 * Items are { kind: 'folder', key, folder } or { kind: 'app', key, app }.
 */
import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { toast } from 'sonner';
import { useData } from '@/lib/data';
import { useRoute } from './useRoute';
import { useViewPrefs } from './useViewPrefs';

/** Recent and Most downloaded have their own order until the visitor picks another. */
const ROUTE_SORT = {
  recent: { key: 'modified', dir: 'desc' },
  popular: { key: 'downloads', dir: 'desc' },
};

const ExplorerContext = createContext(null);

export const folderItem = (folder) => ({ kind: 'folder', key: `f${folder.id}`, folder });
export const appItem = (app) => ({ kind: 'app', key: `a${app.id}`, app });

export async function copyText(text, label = 'Copied') {
  try {
    await navigator.clipboard.writeText(text);
    toast.success(label);
  } catch {
    toast.error('Copy failed: your browser blocked the clipboard.');
  }
}

export const absoluteUrl = (path) => new URL(path, window.location.origin).href;

export function ExplorerProvider({ children }) {
  const data = useData();
  const navigate = useNavigate();
  const { path, route } = useRoute();
  const prefs = useViewPrefs();
  const [localSort, setLocalSort] = useState(null);
  const [listing, setListing] = useState(null); // { items, folder, label }
  const [selectedKey, setSelectedKey] = useState(null);
  const [preview, setPreview] = useState(null); // item shown in the tablet drawer
  const [searchOpen, setSearchOpen] = useState(false);
  const [navOpen, setNavOpen] = useState(false); // mobile sidebar sheet

  // A new location starts with nothing selected.
  useEffect(() => {
    setSelectedKey(null);
    setPreview(null);
    setNavOpen(false);
    setLocalSort(null);
  }, [path]);

  const override = ROUTE_SORT[route.type];
  const sort = localSort ?? override ?? prefs.sort;
  const { setSort: savePrefSort } = prefs;
  const setSort = useCallback((next) => (override ? setLocalSort(next) : savePrefSort(next)), [override, savePrefSort]);

  const selected = useMemo(() => listing?.items.find((i) => i.key === selectedKey) ?? null, [listing, selectedKey]);

  const open = useCallback(
    (item) => {
      if (!item) return;
      setPreview(null);
      navigate(item.kind === 'folder' ? data.folderUrl(item.folder.path) : item.app.link);
    },
    [navigate, data],
  );

  /** Start the download of an app (a plain navigation, so the router never sees it). */
  const download = useCallback((app) => {
    if (!app?.download_url) {
      toast.error('This app has no APK to download yet.');
      return;
    }
    window.location.assign(app.download_url);
  }, []);

  const value = useMemo(
    () => ({
      listing,
      setListing,
      selected,
      selectedKey,
      select: setSelectedKey,
      preview,
      setPreview,
      open,
      download,
      searchOpen,
      setSearchOpen,
      navOpen,
      setNavOpen,
      view: prefs.view,
      setView: prefs.setView,
      sort,
      setSort,
    }),
    [listing, selected, selectedKey, preview, open, download, searchOpen, navOpen, prefs.view, prefs.setView, sort, setSort],
  );

  return <ExplorerContext.Provider value={value}>{children}</ExplorerContext.Provider>;
}

export function useExplorer() {
  const ctx = useContext(ExplorerContext);
  if (!ctx) throw new Error('useExplorer outside ExplorerProvider');
  return ctx;
}
