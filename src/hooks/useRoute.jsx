/**
 * What the current URL shows (DESIGN.md §2, §11.1).
 *
 * The first route comes from the boot JSON. On every later navigation the view is worked out
 * at once from the loaded data where possible (explorer views, apps), and confirmed by fetching
 * the real URL with X-APKX-Spa: 1 (inc/Spa.php). The server's answer wins: it carries the full
 * app payload, 404s, redirects, and the title and meta tags for the head.
 */
import { createContext, useContext, useEffect, useRef, useState } from 'react';
import { useLocation, useNavigate } from 'react-router-dom';
import { useData } from '@/lib/data';
import { fetchRoute, navigated, pathOf, syncHead } from '@/lib/navigation';

const RouteContext = createContext(null);

/** The route for a path from the loaded data alone, or null when only the server knows. */
export function localRoute(path, data) {
  const url = new URL(path, window.location.origin);
  let p = url.pathname;
  if (data.base && p.startsWith(data.base)) p = p.slice(data.base.length);
  p = p.replace(/\/+$/, '') || '/';

  if (p === '/') return { type: 'home' };
  if (p === '/recent' || p === '/popular') return { type: p.slice(1), q: '' };
  if (p === '/search') return { type: 'search', q: url.searchParams.get('q') || '' };

  let m = p.match(/^\/folder\/(.+)$/);
  if (m) {
    const folder = data.folderByPath(decodeURIComponent(m[1]));
    return folder ? { type: 'folder', id: folder.id, path: folder.path } : null;
  }
  m = p.match(/^\/app\/([^/]+)$/);
  if (m) {
    const app = data.appBySlug(decodeURIComponent(m[1]));
    return app ? { type: 'app', id: app.id, app, partial: true } : null;
  }
  return null;
}

export function RouteProvider({ children }) {
  const data = useData();
  const location = useLocation();
  const navigate = useNavigate();
  const path = location.pathname + location.search;
  const initial = useRef(path);
  const moved = useRef(false);
  const current = useRef(path);
  const [state, setState] = useState(() => ({ path, route: data.route, pending: false }));

  useEffect(() => {
    current.current = path;
    if (!moved.current && path === initial.current) {
      // The server-rendered page: its route is in the boot JSON.
      return;
    }
    moved.current = true;

    const local = localRoute(path, data);
    setState((prev) => ({ path, route: local ?? prev.route, pending: !local, waiting: !local }));

    fetchRoute(path)
      .then((res) => {
        if (current.current !== path) return;
        syncHead(res);
        if (res.path && res.path !== path) {
          navigate(res.path + location.hash, { replace: true });
        }
        setState({ path: res.path || path, route: res.route, pending: false });
        navigated();
      })
      .catch(() => {
        // Not JSON (e.g. a plugin page) or offline: let the browser load it.
        if (current.current === path) window.location.assign(path + location.hash);
      });
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [path]);

  return <RouteContext.Provider value={state}>{children}</RouteContext.Provider>;
}

/** { route, path, pending, waiting }: waiting = nothing to show until the server answers. */
export const useRoute = () => useContext(RouteContext);

export { pathOf };
