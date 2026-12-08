/**
 * Site data from the boot JSON (APKX\Boot::data()), plus lookups the views share:
 * folders by path and id, apps by slug, and the URL helpers.
 */
import { createContext, useContext, useMemo } from 'react';

const DataContext = createContext(null);

/** Path prefix when WordPress lives in a subfolder ('' at the domain root). */
export function basePath(home) {
  try {
    return new URL(home, window.location.href).pathname.replace(/\/$/, '');
  } catch {
    return '';
  }
}

function index(boot) {
  const base = basePath(boot.site.home);
  const folders = [];
  const byPath = new Map();
  const byId = new Map();
  const walk = (nodes, parent) => {
    nodes.forEach((node) => {
      const item = { ...node, parentNode: parent };
      folders.push(item);
      byPath.set(node.path, item);
      byId.set(node.id, item);
      walk(node.children || [], item);
    });
  };
  walk(boot.tree || [], null);

  const apps = boot.apps || [];
  const bySlug = new Map(apps.map((a) => [a.slug, a]));
  const byAppId = new Map(apps.map((a) => [a.id, a]));

  const url = (p) => `${base}${p}`;

  return {
    ...boot,
    base,
    apps,
    folders,
    folderByPath: (p) => byPath.get(String(p || '').replace(/^\/+|\/+$/g, '')) || null,
    folderById: (id) => byId.get(Number(id)) || null,
    appBySlug: (slug) => bySlug.get(slug) || null,
    appById: (id) => byAppId.get(Number(id)) || null,
    /** Apps filed directly in a folder (not in its subfolders). */
    appsIn: (folderId) => apps.filter((a) => a.categories.some((c) => c.id === folderId)),
    /** The folder chain from the root to this folder. */
    ancestors: (folder) => {
      const out = [];
      for (let f = folder; f; f = f.parentNode) out.unshift(f);
      return out;
    },
    url,
    folderUrl: (path) => (path ? url(`/folder/${path}/`) : url('/')),
    homeUrl: url('/'),
  };
}

export function DataProvider({ boot, children }) {
  const value = useMemo(() => index(boot), [boot]);
  return <DataContext.Provider value={value}>{children}</DataContext.Provider>;
}

export function useData() {
  const ctx = useContext(DataContext);
  if (!ctx) throw new Error('useData outside DataProvider');
  return ctx;
}
