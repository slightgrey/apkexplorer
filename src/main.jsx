/**
 * APK Explorer front end (DESIGN.md §14). index.php prints the boot JSON this reads.
 */
import './styles/app.css';
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter } from 'react-router-dom';
import App from './App';
import { configureApi } from './lib/api';

const el = document.getElementById('apkx-root');
const script = document.getElementById('apkx-data');

if (el && script) {
  let boot = null;
  try {
    boot = JSON.parse(script.textContent || '{}');
  } catch {
    boot = null;
  }
  if (boot && boot.site) {
    configureApi(boot);
    createRoot(el).render(
      <StrictMode>
        <BrowserRouter>
          <App boot={boot} />
        </BrowserRouter>
      </StrictMode>,
    );
  }
}
