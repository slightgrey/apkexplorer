/**
 * Breadcrumbs for a route (address bar) and the parent for the Up button.
 */
import { fileName } from './format';

/** [{ label, to }] from "This Device" to the current location. */
export function crumbsFor(route, data) {
  const root = { label: 'This Device', to: data.homeUrl };
  const folderCrumbs = (folder) => data.ancestors(folder).map((f) => ({ label: f.name, to: data.folderUrl(f.path), folder: f }));

  switch (route.type) {
    case 'home':
      return [root];
    case 'recent':
      return [root, { label: 'Recent', to: data.url('/recent/') }];
    case 'popular':
      return [root, { label: 'Most downloaded', to: data.url('/popular/') }];
    case 'search':
      return [root, { label: route.q ? `Search: ${route.q}` : 'Search', to: data.url(`/search/?q=${encodeURIComponent(route.q || '')}`) }];
    case 'folder': {
      const folder = data.folderById(route.id) || data.folderByPath(route.path);
      return folder ? [root, ...folderCrumbs(folder)] : [root];
    }
    case 'app': {
      const app = route.app;
      const cat = app?.categories?.[0];
      const folder = cat ? data.folderById(cat.id) : null;
      return [root, ...(folder ? folderCrumbs(folder) : []), { label: app ? fileName(app) : 'App', to: app?.link }];
    }
    case 'page':
      return [root, { label: route.title, to: route.path }];
    default:
      return [root, { label: 'Not found' }];
  }
}

/** Where Up goes: app → its first folder, folder → parent or root, anything else → root. */
export function parentFor(route, data) {
  if (route.type === 'home') return null;
  if (route.type === 'app') {
    const cat = route.app?.categories?.[0];
    const folder = cat ? data.folderById(cat.id) : null;
    return folder ? data.folderUrl(folder.path) : data.homeUrl;
  }
  if (route.type === 'folder') {
    const folder = data.folderById(route.id);
    return folder?.parentNode ? data.folderUrl(folder.parentNode.path) : data.homeUrl;
  }
  return data.homeUrl;
}

/** The folder path the address bar edits ("games/arcade"). */
export function editablePath(route, data) {
  if (route.type === 'folder') return route.path || data.folderById(route.id)?.path || '';
  if (route.type === 'app') {
    const cat = route.app?.categories?.[0];
    return cat ? cat.path : '';
  }
  return '';
}
