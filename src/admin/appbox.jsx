/**
 * App details meta box (DESIGN.md §10.3–10.4), on the Apps add/edit screen.
 *
 * The fields are the `app` section of config/fields.php, drawn with the Theme Settings
 * controls. Every change is written as JSON to a hidden input, which the classic editor's
 * form posts with the rest of the app; APKX\Admin\AppMetaBox sanitises and saves it.
 */
import './admin.css';
import { useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { FieldContext, FieldTable } from './fields';

const cfg = window.APKXAppBox;

function split(media) {
  const images = {};
  const files = {};
  Object.entries(media || {}).forEach(([id, m]) => {
    if (m.url) images[id] = m.url;
    if (m.name) files[id] = { name: m.name, size: m.size, sha: m.sha };
  });
  return { images, files };
}

function AppBox() {
  const initial = useMemo(() => split(cfg.media), []);
  const [values, setValues] = useState(cfg.values);
  const [images, setImages] = useState(initial.images);
  const [files, setFiles] = useState(initial.files);
  const saved = useRef(JSON.stringify(cfg.values));
  const submitting = useRef(false);

  // Keep the posted field in step with the controls.
  useEffect(() => {
    const input = document.getElementById(cfg.field);
    if (input) input.value = JSON.stringify(values);
  }, [values]);

  // Warn before leaving with unsaved app details (the editor's own check only sees the content).
  useEffect(() => {
    const form = document.getElementById('post');
    const onSubmit = () => {
      submitting.current = true;
    };
    const onBeforeUnload = (e) => {
      if (submitting.current || JSON.stringify(values) === saved.current) return;
      e.preventDefault();
      e.returnValue = '';
    };
    form?.addEventListener('submit', onSubmit);
    window.addEventListener('beforeunload', onBeforeUnload);
    return () => {
      form?.removeEventListener('submit', onSubmit);
      window.removeEventListener('beforeunload', onBeforeUnload);
    };
  }, [values]);

  const ctx = useMemo(
    () => ({
      images,
      files,
      cfg: {},
      setImage: (id, url) => setImages((m) => ({ ...m, [id]: url })),
      setFile: (id, info) => setFiles((m) => ({ ...m, [id]: info })),
    }),
    [images, files],
  );

  return (
    <FieldContext.Provider value={ctx}>
      <FieldTable fields={cfg.fields} values={values} onChange={(key, v) => setValues((vals) => ({ ...vals, [key]: v }))} base="apkx_app" />
    </FieldContext.Provider>
  );
}

const el = document.getElementById('apkx-appbox-root');
if (el && cfg) {
  createRoot(el).render(<AppBox />);
}
