/**
 * Global shortcuts (DESIGN.md §8). Arrow keys and Enter inside the item views are handled by
 * the views themselves (pages/Explorer.jsx).
 */
import { useEffect, useRef } from 'react';
import { useNavigate } from 'react-router-dom';
import { useData } from '@/lib/data';
import { parentFor } from '@/lib/crumbs';
import { useExplorer } from './useExplorer';
import { useRoute } from './useRoute';

/** Focus is in a text field, select or contenteditable. */
export function isTyping(target) {
  if (!(target instanceof Element)) return false;
  return Boolean(target.closest('input, textarea, select, [contenteditable=""], [contenteditable="true"]'));
}

export const dialogOpen = () => Boolean(document.querySelector('[role="dialog"][data-state="open"], [role="alertdialog"][data-state="open"]'));

/** Routes whose arrow keys move the item selection (pages/Explorer.jsx) instead of scrolling. */
const EXPLORER_ROUTES = ['home', 'folder', 'recent', 'popular', 'search'];

/**
 * The page scrolls inside #apkx-main, not the document, so scroll keys pressed while nothing has
 * focus (e.g. right after a full page load) would go nowhere. Scroll the pane instead, and move
 * focus into it so the following key presses use the browser's own scrolling.
 *
 * @param {KeyboardEvent} e
 * @param {boolean} arrows Also handle the arrow keys, Home and End (not on explorer views).
 */
function scrollMain(e, arrows) {
  const main = document.getElementById('apkx-main');
  if (!main) return;
  const page = main.clientHeight * 0.9;
  const by = {
    PageDown: page,
    PageUp: -page,
    ' ': e.shiftKey ? -page : page,
    ...(arrows && { ArrowDown: 40, ArrowUp: -40, Home: -main.scrollHeight, End: main.scrollHeight }),
  }[e.key];
  if (by === undefined) return;
  e.preventDefault();
  main.focus({ preventScroll: true });
  main.scrollBy({ top: by, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
}

export function useKeyboardNav() {
  const data = useData();
  const navigate = useNavigate();
  const { route } = useRoute();
  const explorer = useExplorer();
  const state = useRef({});
  state.current = { data, navigate, route, explorer };

  useEffect(() => {
    const onKey = (e) => {
      const { data: d, navigate: go, route: r, explorer: ex } = state.current;
      const mod = e.ctrlKey || e.metaKey;

      // Ctrl/⌘+K opens search from anywhere.
      if (mod && !e.altKey && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        ex.setSearchOpen(true);
        return;
      }
      if (e.defaultPrevented || isTyping(e.target) || dialogOpen()) return;

      if (e.key === '/' && !mod && !e.altKey) {
        e.preventDefault();
        ex.setSearchOpen(true);
      } else if (e.altKey && !mod && e.key === 'ArrowLeft') {
        e.preventDefault();
        go(-1);
      } else if (e.altKey && !mod && e.key === 'ArrowRight') {
        e.preventDefault();
        go(1);
      } else if ((e.key === 'Backspace' && !mod && !e.altKey) || (e.altKey && !mod && e.key === 'ArrowUp')) {
        const up = parentFor(r, d);
        if (up) {
          e.preventDefault();
          go(up);
        }
      } else if (e.shiftKey && !mod && !e.altKey && (e.key === 'D' || e.key === 'd')) {
        const app = ex.selected?.kind === 'app' ? ex.selected.app : r.type === 'app' ? r.app : null;
        if (app) {
          e.preventDefault();
          ex.download(app);
        }
      } else if (e.key === 'Escape' && ex.selectedKey) {
        ex.select(null);
      } else if (!mod && !e.altKey && (e.target === document.body || e.target === document.documentElement)) {
        scrollMain(e, !EXPLORER_ROUTES.includes(r.type));
      }
    };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, []);
}
