/**
 * Properties sidebar (DESIGN.md §5): General, Integrity, Source and "Report a problem".
 */
import { Copy, ExternalLink, Flag } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useData } from '@/lib/data';
import { formatDate, formatNumber, sdkLabel, shortHash } from '@/lib/format';
import { copyText } from '@/hooks/useExplorer';

function Section({ title, children }) {
  return (
    <section className="grid gap-2">
      <h2 className="text-[11px] font-medium tracking-wider text-muted-foreground uppercase">{title}</h2>
      {children}
    </section>
  );
}

function Row({ label, children }) {
  return (
    <div className="flex items-baseline justify-between gap-3">
      <dt className="shrink-0 text-muted-foreground">{label}</dt>
      <dd className="min-w-0 truncate text-right font-mono">{children}</dd>
    </div>
  );
}

export default function PropertiesCard({ app, onReport }) {
  const { settings } = useData();
  return (
    <aside className="grid min-w-0 content-start gap-5 rounded-xl border bg-card p-4 text-xs text-card-foreground" aria-label="Properties">
      <Section title="General">
        <dl className="grid gap-1.5">
          <Row label="Package">
            <span title={app.package}>{app.package || '—'}</span>
          </Row>
          <Row label="Version">{app.version ? `${app.version}${app.version_code ? ` (${app.version_code})` : ''}` : '—'}</Row>
          <Row label="Size">{app.size_human || '—'}</Row>
          <Row label="Min SDK">{sdkLabel(app.min_sdk)}</Row>
          <Row label="Updated">{formatDate(app.modified)}</Row>
          <Row label="Downloads">{formatNumber(app.download_count)}</Row>
        </dl>
      </Section>

      {settings.appPage.showSha && app.sha256 && (
        <Section title="Integrity">
          <dl className="grid gap-1.5">
            <div className="flex items-center justify-between gap-2">
              <dt className="text-muted-foreground">SHA-256</dt>
              <dd className="flex min-w-0 items-center gap-1 font-mono">
                <span className="truncate" title={app.sha256}>
                  {shortHash(app.sha256)}
                </span>
                <Button variant="ghost" size="icon-xs" aria-label="Copy SHA-256" onClick={() => copyText(app.sha256, 'SHA-256 copied')}>
                  <Copy />
                </Button>
              </dd>
            </div>
          </dl>
        </Section>
      )}

      {app.github_url && (
        <Section title="Source">
          <a href={app.github_url} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-1 text-sm text-primary underline-offset-4 hover:underline">
            GitHub <ExternalLink className="size-3.5" aria-hidden="true" />
          </a>
        </Section>
      )}

      {settings.contact.reportProblem && (
        <Button variant="ghost" size="sm" className="justify-start" onClick={onReport}>
          <Flag /> Report a problem
        </Button>
      )}
    </aside>
  );
}
