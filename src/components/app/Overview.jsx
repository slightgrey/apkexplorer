/**
 * Overview tab (DESIGN.md §5): content, feature chips and screenshots.
 */
import { useState } from 'react';
import { Carousel, CarouselContent, CarouselItem, CarouselNext, CarouselPrevious } from '@/components/ui/carousel';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { useSpaLinks } from '@/pages/WpPage';

function Screenshots({ app }) {
  const [open, setOpen] = useState(null);
  const shots = app.screenshots || [];
  if (!shots.length) return null;
  return (
    <section aria-labelledby="apkx-shots" className="mt-6">
      <h2 id="apkx-shots" className="mb-2 text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
        Screenshots
      </h2>
      <Carousel opts={{ align: 'start', dragFree: true }} className="relative" aria-label="Screenshots">
        <CarouselContent className="-ml-3">
          {shots.map((s, i) => (
            <CarouselItem key={s.url} className="basis-auto pl-3">
              <button
                type="button"
                className="block overflow-hidden rounded-xl border outline-none focus-visible:ring-2 focus-visible:ring-ring"
                onClick={() => setOpen(i)}
                aria-label={`Screenshot ${i + 1} of ${shots.length}: open larger`}
              >
                <img src={s.thumb || s.url} alt="" loading="lazy" decoding="async" className="aspect-[9/19.5] w-36 bg-muted object-cover" />
              </button>
            </CarouselItem>
          ))}
        </CarouselContent>
        {shots.length > 3 && (
          <>
            <CarouselPrevious className="left-1 hidden sm:inline-flex" />
            <CarouselNext className="right-1 hidden sm:inline-flex" />
          </>
        )}
      </Carousel>
      <Dialog open={open !== null} onOpenChange={(o) => !o && setOpen(null)}>
        <DialogContent className="max-h-[92dvh] w-auto max-w-[92vw] p-2 sm:max-w-fit">
          <DialogTitle className="sr-only">
            {app.title}: screenshot {(open ?? 0) + 1} of {shots.length}
          </DialogTitle>
          <DialogDescription className="sr-only">Use the arrow buttons to move between screenshots.</DialogDescription>
          {open !== null && (
            <div className="flex flex-col items-center gap-2">
              <img src={shots[open].url} alt={`${app.title} screenshot ${open + 1}`} className="max-h-[80dvh] w-auto rounded-lg object-contain" />
              {shots.length > 1 && (
                <div className="flex items-center gap-3 font-mono text-xs text-muted-foreground">
                  <button type="button" className="rounded px-2 py-1 hover:bg-accent" onClick={() => setOpen((open - 1 + shots.length) % shots.length)} aria-label="Previous screenshot">
                    ←
                  </button>
                  {open + 1} / {shots.length}
                  <button type="button" className="rounded px-2 py-1 hover:bg-accent" onClick={() => setOpen((open + 1) % shots.length)} aria-label="Next screenshot">
                    →
                  </button>
                </div>
              )}
            </div>
          )}
        </DialogContent>
      </Dialog>
    </section>
  );
}

export default function Overview({ app }) {
  const ref = useSpaLinks();
  return (
    <div>
      {app.content_html ? (
        <div ref={ref} className="prose prose-sm max-w-none dark:prose-invert prose-a:text-primary" dangerouslySetInnerHTML={{ __html: app.content_html }} />
      ) : (
        app.excerpt && <p className="text-sm text-muted-foreground">{app.excerpt}</p>
      )}
      {app.features.length > 0 && (
        <ul className="mt-5 flex flex-wrap gap-2" aria-label="Features">
          {app.features.map((f) => (
            <li key={f} className="rounded-full border px-3 py-1 text-xs">
              {f}
            </li>
          ))}
        </ul>
      )}
      <Screenshots app={app} />
    </div>
  );
}
