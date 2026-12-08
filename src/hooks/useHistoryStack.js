/**
 * Back/Forward availability (DESIGN.md §4.2). React Router keeps the entry index in
 * history.state.idx; this tracks the furthest index still reachable with Forward. A push
 * cuts the forward entries off, as the browser does.
 */
import { useEffect, useState } from 'react';
import { useLocation, useNavigationType } from 'react-router-dom';

const KEY = 'apkx-history-max';

const readMax = () => {
  try {
    return Number(sessionStorage.getItem(KEY)) || 0;
  } catch {
    return 0;
  }
};

export function useHistoryStack() {
  const location = useLocation();
  const type = useNavigationType();
  const [state, setState] = useState(() => {
    const idx = window.history.state?.idx ?? 0;
    return { idx, max: Math.max(idx, readMax()) };
  });

  useEffect(() => {
    const idx = window.history.state?.idx ?? 0;
    setState((prev) => {
      const max = type === 'PUSH' ? idx : Math.max(prev.max, idx);
      try {
        sessionStorage.setItem(KEY, String(max));
      } catch {
        // Ignore.
      }
      return { idx, max };
    });
  }, [location.key, type]);

  return { canBack: state.idx > 0, canForward: state.idx < state.max };
}
