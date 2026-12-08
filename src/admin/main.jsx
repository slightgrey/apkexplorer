import './admin.css';
import { createRoot } from 'react-dom/client';
import AdminApp from './AdminApp';

const el = document.getElementById('apkx-admin-root');
if (el && window.APKXSettings) {
  createRoot(el).render(<AdminApp />);
}
