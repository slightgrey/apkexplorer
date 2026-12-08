/**
 * Properties view header (DESIGN.md §5): banner, icon, title, meta line, Download split button
 * and Copy link.
 */
import { ChevronDown, Copy, Download } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useData } from '@/lib/data';
import { formatDate, minAndroid } from '@/lib/format';
import { absoluteUrl, copyText } from '@/hooks/useExplorer';
import AppIcon from '@/components/explorer/AppIcon';

export function downloadLabel(template, app) {
  return (template || 'Download v{version}').replace(/\{version\}/g, app.version || '').replace(/\s+v?$/, '').trim() || 'Download';
}

export function DownloadButton({ app, className, full = false }) {
  const { settings } = useData();
  const older = app.versions.slice(1).filter((v) => v.has_file);

  if (!app.download_url) {
    return (
      <Button disabled className={className}>
        <Download /> No APK yet
      </Button>
    );
  }

  return (
    <div className={`inline-flex ${full ? 'w-full' : ''} ${className || ''}`}>
      <Button asChild className={`${older.length ? 'rounded-r-none' : ''} ${full ? 'flex-1' : ''}`}>
        <a href={app.download_url} rel="nofollow" data-no-spa="">
          <Download />
          {downloadLabel(settings.appPage.downloadLabel, app)}
          {app.size_human && <span className="font-mono text-xs opacity-80">{app.size_human}</span>}
        </a>
      </Button>
      {older.length > 0 && (
        <DropdownMenu>
          <DropdownMenuTrigger asChild>
            <Button className="rounded-l-none border-l border-primary-foreground/20 px-2" aria-label="Older versions">
              <ChevronDown />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end" className="w-60">
            <DropdownMenuLabel className="text-xs text-muted-foreground">Older versions</DropdownMenuLabel>
            {older.map((v) => (
              <DropdownMenuItem key={v.version} asChild>
                <a href={v.download_url} rel="nofollow" data-no-spa="" className="flex justify-between gap-3 font-mono text-xs">
                  <span>v{v.version}</span>
                  <span className="text-muted-foreground">
                    {v.date ? formatDate(v.date) : ''} {v.size_human}
                  </span>
                </a>
              </DropdownMenuItem>
            ))}
          </DropdownMenuContent>
        </DropdownMenu>
      )}
    </div>
  );
}

export default function AppHeader({ app, mobile }) {
  const data = useData();
  const cat = app.categories[0];
  const folder = cat ? data.folderById(cat.id) : null;
  const path = folder ? data.ancestors(folder).map((f) => f.name).join(' › ') : cat?.name || '';
  const line = [path, app.version && `v${app.version}`, app.size_human, minAndroid(app.min_sdk)].filter(Boolean);

  return (
    <header className="mb-4">
      {app.featured_image_url ? (
        <div className="relative aspect-[21/9] max-h-64 w-full overflow-hidden rounded-xl bg-muted">
          <img src={app.featured_image_url} alt="" className="size-full object-cover" decoding="async" />
          <div className="absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-background to-transparent" />
        </div>
      ) : (
        <div
          className="aspect-[21/9] max-h-40 w-full rounded-xl bg-muted sm:max-h-48"
          style={{ backgroundImage: 'radial-gradient(color-mix(in oklab, var(--muted-foreground) 25%, transparent) 1px, transparent 1px)', backgroundSize: '16px 16px' }}
          aria-hidden="true"
        />
      )}
      <div className="-mt-12 flex flex-col gap-4 px-2 sm:px-4 md:flex-row md:items-end">
        <AppIcon app={app} size={112} className="relative" imgClassName="shadow-lg ring-4 ring-background" />
        <div className="min-w-0 flex-1 md:pb-1">
          <h1 className="text-xl font-semibold tracking-tight break-words md:text-2xl">{app.title}</h1>
          {line.length > 0 && <p className="mt-1 font-mono text-xs text-muted-foreground">{line.join(' · ')}</p>}
        </div>
        <div className="flex flex-wrap items-center gap-2 md:pb-1">
          <Button variant="outline" onClick={() => copyText(absoluteUrl(app.link), 'Link copied')}>
            <Copy /> Copy link
          </Button>
          {!mobile && <DownloadButton app={app} />}
        </div>
      </div>
    </header>
  );
}
