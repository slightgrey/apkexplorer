/**
 * Light / dark / system theme (DESIGN.md §4.1, §6), stored in localStorage as `apkx-theme`.
 * inc/Assets.php applies the saved choice before the first paint, so there is no flash.
 */
import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';

const KEY = 'apkx-theme';
const ThemeContext = createContext({ mode: 'system', resolved: 'light', setMode() {} });

const MODES = ['system', 'light', 'dark'];

const media = () => window.matchMedia('(prefers-color-scheme: dark)');

/** The site default (Theme Settings → General → Default colour mode), left on <html> by inc/Assets.php. */
function siteDefault() {
  const v = document.documentElement.getAttribute('data-apkx-color-mode');
  return MODES.includes(v) ? v : 'system';
}

/** The visitor's saved choice, else the site default. */
function read() {
  try {
    const v = localStorage.getItem(KEY);
    return MODES.includes(v) ? v : siteDefault();
  } catch {
    return siteDefault();
  }
}

export function ThemeProvider({ children }) {
  const [mode, setModeState] = useState(read);
  const [systemDark, setSystemDark] = useState(() => media().matches);

  useEffect(() => {
    const mq = media();
    const onChange = (e) => setSystemDark(e.matches);
    mq.addEventListener('change', onChange);
    return () => mq.removeEventListener('change', onChange);
  }, []);

  const resolved = mode === 'system' ? (systemDark ? 'dark' : 'light') : mode;

  useEffect(() => {
    document.documentElement.classList.toggle('dark', resolved === 'dark');
    document.documentElement.style.colorScheme = resolved;
  }, [resolved]);

  const setMode = useCallback((next) => {
    setModeState(next);
    try {
      // "system" is saved too: it is a real choice when the site default is Light or Dark.
      localStorage.setItem(KEY, next);
    } catch {
      // Private mode: the choice lasts for this visit only.
    }
  }, []);

  const value = useMemo(() => ({ mode, resolved, setMode }), [mode, resolved, setMode]);
  return <ThemeContext.Provider value={value}>{children}</ThemeContext.Provider>;
}

export const useThemeMode = () => useContext(ThemeContext);
