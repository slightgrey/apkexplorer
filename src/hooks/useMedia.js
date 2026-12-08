/**
 * Layout breakpoints (DESIGN.md §3): mobile < 768px, tablet 768–1023px, desktop ≥ 1024px.
 */
import { useSyncExternalStore } from 'react';

const TABLET = '(min-width: 768px)';
const DESKTOP = '(min-width: 1024px)';

function subscribe(cb) {
  const a = window.matchMedia(TABLET);
  const b = window.matchMedia(DESKTOP);
  a.addEventListener('change', cb);
  b.addEventListener('change', cb);
  return () => {
    a.removeEventListener('change', cb);
    b.removeEventListener('change', cb);
  };
}

const snapshot = () => (window.matchMedia(DESKTOP).matches ? 'desktop' : window.matchMedia(TABLET).matches ? 'tablet' : 'mobile');

/** 'mobile' | 'tablet' | 'desktop'. */
export function useBreakpoint() {
  return useSyncExternalStore(subscribe, snapshot, () => 'desktop');
}

export const prefersReducedMotion = () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
