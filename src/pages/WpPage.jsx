/**
 * A normal WordPress page inside the explorer frame (DESIGN.md §2). Pages using the Contact
 * template also get the contact form (§5.2).
 */
import { useCallback, useEffect, useRef } from 'react';
import { useNavigate } from 'react-router-dom';
import { useData } from '@/lib/data';
import { spaUrl } from '@/lib/navigation';
import { useRoute } from '@/hooks/useRoute';
import ContactForm from '@/components/forms/ContactForm';

/**
 * Ref callback for HTML from WordPress: same-site links in it go through the router.
 */
export function useSpaLinks() {
  const navigate = useNavigate();
  const nodeRef = useRef(null);

  const onClick = useCallback(
    (e) => {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      const a = e.target instanceof Element ? e.target.closest('a') : null;
      const url = a ? spaUrl(a) : null;
      if (!url) return;
      // In-page anchors keep the browser's default behaviour.
      if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;
      e.preventDefault();
      navigate(url.pathname + url.search + url.hash);
    },
    [navigate],
  );

  useEffect(() => () => nodeRef.current?.removeEventListener('click', onClick), [onClick]);

  return useCallback(
    (node) => {
      nodeRef.current?.removeEventListener('click', onClick);
      nodeRef.current = node;
      node?.addEventListener('click', onClick);
    },
    [onClick],
  );
}

export default function WpPage() {
  const { route } = useRoute();
  const { settings } = useData();
  const ref = useSpaLinks();
  const contact = route.template === 'contact';

  return (
    <article className="mx-auto w-full max-w-3xl p-4 md:p-8">
      <h1 className="mb-4 text-xl font-semibold tracking-tight md:text-2xl">{route.title}</h1>
      {route.content && <div ref={ref} className="prose prose-sm max-w-none dark:prose-invert prose-a:text-primary md:prose-base" dangerouslySetInnerHTML={{ __html: route.content }} />}
      {contact && (
        <section aria-label="Contact form" className="mt-8">
          {settings.contact.intro && <p className="mb-4 text-sm text-muted-foreground">{settings.contact.intro}</p>}
          <ContactForm />
        </section>
      )}
    </article>
  );
}
