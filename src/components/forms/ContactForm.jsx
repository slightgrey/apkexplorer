/**
 * Contact form (DESIGN.md §5.2): on /contact and in "Report a problem". Posts to apkx/v1/contact.
 */
import { useEffect, useId, useRef, useState } from 'react';
import { CircleCheck, Send } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useData } from '@/lib/data';
import { postContact, refreshSession } from '@/lib/api';
import { useCaptcha } from '@/lib/captcha';
import { FieldWrap, FormError, Honeypot, Spinner, errorProps } from './FormBits';

export default function ContactForm({ app = null, defaultTopic = '', onSent }) {
  const { settings, captcha: captchaCfg } = useData();
  const c = settings.contact;
  const topics = c.topics.length ? c.topics : ['General question'];
  const uid = useId();
  const id = (name) => `${uid}-${name}`;
  const started = useRef(Date.now());
  const captcha = useCaptcha(captchaCfg, 'contact');

  // The page may be a cached copy: fetch this visitor's own nonce before they submit.
  useEffect(() => {
    refreshSession();
  }, []);

  const [values, setValues] = useState({
    name: '',
    email: '',
    topic: topics.includes(defaultTopic) ? defaultTopic : topics[0],
    message: '',
    website: '',
  });
  const [errors, setErrors] = useState({});
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const [sent, setSent] = useState(false);

  const set = (key) => (v) => setValues((s) => ({ ...s, [key]: v }));

  const validate = () => {
    const out = {};
    if (values.name.trim().length < 2) out.name = 'Please enter your name.';
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(values.email.trim())) out.email = 'Please enter a valid email address.';
    if (values.message.trim().length < 10) out.message = 'Please enter a message (at least 10 characters).';
    return out;
  };

  const submit = async (e) => {
    e.preventDefault();
    if (busy) return;
    const local = validate();
    setErrors(local);
    setError('');
    if (Object.keys(local).length) {
      document.getElementById(id(Object.keys(local)[0]))?.focus();
      return;
    }
    setBusy(true);
    try {
      const body = {
        ...values,
        app_id: app?.id || 0,
        page: window.location.pathname,
        elapsed: (Date.now() - started.current) / 1000,
      };
      if (captcha.enabled) body[captcha.field] = await captcha.getToken();
      await postContact(body);
      setSent(true);
      onSent?.();
    } catch (err) {
      setErrors(err.fields || {});
      setError(err.message || c.error);
      captcha.reset();
    } finally {
      setBusy(false);
    }
  };

  if (sent) {
    return (
      <div role="status" className="flex flex-col items-center gap-3 rounded-xl border bg-card px-4 py-10 text-center">
        <CircleCheck className="size-10 text-primary" aria-hidden="true" />
        <p className="max-w-sm text-sm">{c.success}</p>
      </div>
    );
  }

  return (
    <form noValidate onSubmit={submit} onFocus={captcha.ensure} className="relative grid gap-4" aria-busy={busy}>
      <div className="grid gap-4 sm:grid-cols-2">
        <FieldWrap id={id('name')} label="Name" error={errors.name} required>
          <Input id={id('name')} autoComplete="name" maxLength={100} value={values.name} onChange={(e) => set('name')(e.target.value)} {...errorProps(id('name'), errors.name)} />
        </FieldWrap>
        <FieldWrap id={id('email')} label="Email" error={errors.email} required>
          <Input
            id={id('email')}
            type="email"
            autoComplete="email"
            maxLength={200}
            value={values.email}
            onChange={(e) => set('email')(e.target.value)}
            {...errorProps(id('email'), errors.email)}
          />
        </FieldWrap>
      </div>
      <FieldWrap id={id('topic')} label="Topic">
        <Select value={values.topic} onValueChange={set('topic')}>
          <SelectTrigger id={id('topic')} className="w-full">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            {topics.map((t) => (
              <SelectItem key={t} value={t}>
                {t}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
      </FieldWrap>
      <FieldWrap id={id('message')} label="Message" error={errors.message} required>
        <Textarea
          id={id('message')}
          rows={6}
          maxLength={5000}
          value={values.message}
          onChange={(e) => set('message')(e.target.value)}
          placeholder={app ? `What went wrong with ${app.title}?` : ''}
          {...errorProps(id('message'), errors.message)}
        />
      </FieldWrap>
      <Honeypot value={values.website} onChange={set('website')} />
      {captcha.needsBox && <div ref={captcha.boxRef} className="min-h-0" />}
      <FormError>{error}</FormError>
      <div>
        <Button type="submit" disabled={busy}>
          {busy ? <Spinner /> : <Send />}
          {busy ? 'Sending…' : 'Send message'}
        </Button>
      </div>
    </form>
  );
}
