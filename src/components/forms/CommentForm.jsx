/**
 * Comment form (DESIGN.md §5.1). Posts to apkx/v1/comments/{id}, never wp-comments-post.php.
 */
import { useId, useState } from 'react';
import { MessageSquare, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useData } from '@/lib/data';
import { postComment, useSessionUser } from '@/lib/api';
import { useCaptcha } from '@/lib/captcha';
import { FieldWrap, FormError, Spinner, errorProps } from './FormBits';

export default function CommentForm({ appId, parent = null, onCancelReply, onPosted }) {
  const { user: bootUser, comments: rules, captcha: captchaCfg } = useData();
  const user = useSessionUser(bootUser);
  const uid = useId();
  const id = (name) => `${uid}-${name}`;
  const captcha = useCaptcha(captchaCfg, 'comments');
  const guest = !user.loggedIn;
  const required = guest && rules.requireNameEmail;

  const [values, setValues] = useState({ author: '', email: '', comment: '' });
  const [errors, setErrors] = useState({});
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [busy, setBusy] = useState(false);

  const set = (key) => (e) => setValues((s) => ({ ...s, [key]: e.target.value }));

  const submit = async (e) => {
    e.preventDefault();
    if (busy) return;
    const local = {};
    if (required && values.author.trim().length < 1) local.author = 'Please enter your name.';
    if (required && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(values.email.trim())) local.email = 'Please enter a valid email address.';
    if (values.comment.trim().length < 2) local.comment = 'Please write a comment.';
    setErrors(local);
    setError('');
    setNotice('');
    if (Object.keys(local).length) {
      document.getElementById(id(Object.keys(local)[0]))?.focus();
      return;
    }
    setBusy(true);
    try {
      const body = { ...values, parent: parent?.id || 0 };
      if (captcha.enabled) body[captcha.field] = await captcha.getToken();
      const res = await postComment(appId, body);
      setValues((s) => ({ ...s, comment: '' }));
      setNotice(res.message);
      onPosted?.(res);
    } catch (err) {
      setErrors(err.fields || {});
      setError(err.message);
      captcha.reset();
    } finally {
      setBusy(false);
    }
  };

  return (
    <form noValidate onSubmit={submit} onFocus={captcha.ensure} className="grid gap-4 rounded-xl border bg-card p-4" aria-busy={busy} aria-labelledby={id('title')}>
      <div className="flex items-center justify-between gap-2">
        <h3 id={id('title')} className="text-sm font-semibold">
          {parent ? `Reply to ${parent.author}` : 'Leave a comment'}
        </h3>
        {parent && (
          <Button type="button" variant="ghost" size="xs" onClick={onCancelReply}>
            <X /> Cancel reply
          </Button>
        )}
      </div>
      {guest ? (
        <div className="grid gap-4 sm:grid-cols-2">
          <FieldWrap id={id('author')} label="Name" error={errors.author} required={required}>
            <Input id={id('author')} autoComplete="name" maxLength={245} value={values.author} onChange={set('author')} {...errorProps(id('author'), errors.author)} />
          </FieldWrap>
          <FieldWrap id={id('email')} label="Email (not published)" error={errors.email} required={required}>
            <Input
              id={id('email')}
              type="email"
              autoComplete="email"
              maxLength={100}
              value={values.email}
              onChange={set('email')}
              {...errorProps(id('email'), errors.email)}
            />
          </FieldWrap>
        </div>
      ) : (
        <p className="text-xs text-muted-foreground">Commenting as {user.name}.</p>
      )}
      <FieldWrap id={id('comment')} label="Comment" error={errors.comment} required>
        <Textarea id={id('comment')} rows={4} maxLength={65525} value={values.comment} onChange={set('comment')} {...errorProps(id('comment'), errors.comment)} />
      </FieldWrap>
      {captcha.needsBox && <div ref={captcha.boxRef} />}
      <FormError>{error}</FormError>
      {notice && (
        <p role="status" className="rounded-md bg-primary/10 px-3 py-2 text-sm">
          {notice}
        </p>
      )}
      <div>
        <Button type="submit" disabled={busy}>
          {busy ? <Spinner /> : <MessageSquare />}
          {busy ? 'Posting…' : 'Post comment'}
        </Button>
      </div>
    </form>
  );
}
