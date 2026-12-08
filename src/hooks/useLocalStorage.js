import { useCallback, useState } from 'react';

/** useState that persists to localStorage as JSON (falls back to memory in private mode). */
export function useLocalStorage(key, initial) {
  const [value, setValue] = useState(() => {
    try {
      const raw = localStorage.getItem(key);
      return raw === null ? (typeof initial === 'function' ? initial() : initial) : JSON.parse(raw);
    } catch {
      return typeof initial === 'function' ? initial() : initial;
    }
  });

  const set = useCallback(
    (next) => {
      setValue((prev) => {
        const v = typeof next === 'function' ? next(prev) : next;
        try {
          localStorage.setItem(key, JSON.stringify(v));
        } catch {
          // Ignore quota and private-mode errors.
        }
        return v;
      });
    },
    [key],
  );

  return [value, set];
}
