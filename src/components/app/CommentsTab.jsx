/**
 * Comments tab (DESIGN.md §5.1): approved comments, threaded to the WP depth, and the form.
 */
import { useEffect, useState } from 'react';
import { Reply } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { useData } from '@/lib/data';
import { getComments } from '@/lib/api';
import { formatDate, relativeDate } from '@/lib/format';
import CommentForm from '@/components/forms/CommentForm';

function Comment({ c, depth, maxDepth, onReply }) {
  return (
    <li className="grid gap-3">
      <article className="rounded-lg border bg-card p-3" aria-labelledby={`apkx-c-${c.id}`}>
        <header className="flex flex-wrap items-baseline gap-x-2 text-sm">
          <h3 id={`apkx-c-${c.id}`} className="font-medium">
            {c.author}
          </h3>
          <time dateTime={c.date} title={formatDate(c.date)} className="font-mono text-xs text-muted-foreground">
            {relativeDate(c.date)}
          </time>
        </header>
        <div className="prose prose-sm mt-1 max-w-none dark:prose-invert" dangerouslySetInnerHTML={{ __html: c.content }} />
        {depth < maxDepth && (
          <Button variant="ghost" size="xs" className="mt-1 -ml-2 text-muted-foreground" onClick={() => onReply(c)}>
            <Reply /> Reply
          </Button>
        )}
      </article>
      {c.children?.length > 0 && (
        <ul className="grid gap-3 border-l pl-4">
          {c.children.map((child) => (
            <Comment key={child.id} c={child} depth={depth + 1} maxDepth={maxDepth} onReply={onReply} />
          ))}
        </ul>
      )}
    </li>
  );
}

/** Add an approved comment under its parent (or at the end). */
function insert(list, comment) {
  const node = { ...comment, children: [] };
  if (!comment.parent) return [...list, node];
  let found = false;
  const walk = (items) =>
    items.map((it) => {
      if (it.id === comment.parent) {
        found = true;
        return { ...it, children: [...(it.children || []), node] };
      }
      return it.children?.length ? { ...it, children: walk(it.children) } : it;
    });
  const out = walk(list);
  return found ? out : [...list, node];
}

export default function CommentsTab({ app }) {
  const { comments: rules } = useData();
  const [state, setState] = useState({ loading: true, comments: [], error: '' });
  const [replyTo, setReplyTo] = useState(null);

  useEffect(() => {
    const ctrl = new AbortController();
    getComments(app.id, ctrl.signal)
      .then((res) => setState({ loading: false, comments: res.comments || [], error: '' }))
      .catch((err) => {
        if (err.name !== 'AbortError') setState({ loading: false, comments: [], error: err.message });
      });
    return () => ctrl.abort();
  }, [app.id]);

  const reply = (c) => {
    setReplyTo(c);
    requestAnimationFrame(() => document.getElementById('apkx-comment-form')?.querySelector('textarea, input')?.focus());
  };

  return (
    <div className="grid gap-6">
      {state.loading ? (
        <div className="grid gap-3" aria-label="Loading comments">
          <Skeleton className="h-16" />
          <Skeleton className="h-16" />
        </div>
      ) : state.error ? (
        <p role="alert" className="text-sm text-destructive">
          {state.error}
        </p>
      ) : state.comments.length ? (
        <ul className="grid gap-3">
          {state.comments.map((c) => (
            <Comment key={c.id} c={c} depth={1} maxDepth={rules.threadDepth} onReply={reply} />
          ))}
        </ul>
      ) : (
        <p className="text-sm text-muted-foreground">No comments yet. Be the first.</p>
      )}
      <div id="apkx-comment-form">
        <CommentForm
          appId={app.id}
          parent={replyTo}
          onCancelReply={() => setReplyTo(null)}
          onPosted={(res) => {
            if (res.approved) setState((s) => ({ ...s, comments: insert(s.comments, res.comment) }));
            setReplyTo(null);
          }}
        />
      </div>
    </div>
  );
}
