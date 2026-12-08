/**
 * The selected app's quick facts (DESIGN.md §4.7): used by the details pane and the tablet drawer.
 */
import { Download, ExternalLink } from 'lucide-react';
import { Link } from 'react-router-dom';
import { Button } from '@/components/ui/button';
import { useData } from '@/lib/data';
import { countLabel, formatDate, formatNumber, isNew, sdkLabel } from '@/lib/format';
import AppIcon from '@/components/explorer/AppIcon';
import FolderIcon from '@/components/explorer/FolderIcon';

export function Facts({ rows }) {
  return (
    <dl className="grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-2 text-sm">
      {rows
        .filter(([, v]) => v !== null && v !== undefined && v !== '')
        .map(([label, value]) => (
          <div key={label} className="contents">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="truncate text-right font-mono text-xs leading-5" title={typeof value === 'string' ? value : undefined}>
              {value}
            </dd>
          </div>
        ))}
    </dl>
  );
}

export function AppSummary({ app, onOpen, headingLevel = 2 }) {
  const { settings } = useData();
  const H = `h${headingLevel}`;
  return (
    <div className="flex flex-col gap-4">
      <div className="flex flex-col items-center gap-3 text-center">
        <AppIcon app={app} size={96} imgClassName="shadow-lg" fresh={isNew(app, settings.explorer.newDays)} />
        <div className="min-w-0">
          <H className="text-lg font-semibold break-words">{app.title}</H>
          {app.excerpt && <p className="mt-1 line-clamp-3 text-sm text-muted-foreground">{app.excerpt}</p>}
        </div>
      </div>
      <Facts
        rows={[
          ['Type', 'APK file'],
          ['Version', app.version ? `${app.version}${app.version_code ? ` (${app.version_code})` : ''}` : '—'],
          ['Size', app.size_human || '—'],
          ['Package', app.package || '—'],
          ['Min Android', sdkLabel(app.min_sdk)],
          ['Updated', formatDate(app.modified)],
          ['Downloads', formatNumber(app.download_count)],
        ]}
      />
      <div className="flex flex-col gap-2">
        {app.download_url ? (
          <Button asChild className="w-full">
            <a href={app.download_url} rel="nofollow" data-no-spa="">
              <Download /> Download APK
            </a>
          </Button>
        ) : (
          <Button className="w-full" disabled>
            <Download /> No APK yet
          </Button>
        )}
        <Button variant="outline" className="w-full" asChild>
          <Link to={app.link} onClick={onOpen}>
            <ExternalLink /> Open
          </Link>
        </Button>
      </div>
    </div>
  );
}

export function FolderSummary({ folder, apps, folders, label }) {
  return (
    <div className="flex flex-col items-center gap-3 pt-4 text-center">
      <FolderIcon folder={folder} className="size-24" />
      <div>
        <h2 className="text-lg font-semibold">{label}</h2>
        <p className="mt-1 font-mono text-xs text-muted-foreground">{countLabel(apps, folders)}</p>
        {folder?.description && <p className="mt-3 text-sm text-muted-foreground">{folder.description}</p>}
      </div>
    </div>
  );
}
