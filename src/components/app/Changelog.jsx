/**
 * Changelog tab (DESIGN.md §5): the changelog field, or the per-version notes.
 */
import { formatDate } from '@/lib/format';

export default function Changelog({ app }) {
  if (app.changelog_html) {
    return <div className="prose prose-sm max-w-none dark:prose-invert" dangerouslySetInnerHTML={{ __html: app.changelog_html }} />;
  }
  const rows = app.versions.filter((v) => v.notes.trim());
  if (!rows.length) return <p className="text-sm text-muted-foreground">No changes have been noted yet.</p>;

  return (
    <div className="grid gap-6">
      {rows.map((v, i) => (
        <section key={`${v.version}-${i}`} aria-label={`Version ${v.version}`}>
          <h3 className="font-mono text-sm font-medium">
            v{v.version}
            {v.date && <span className="text-muted-foreground"> · {formatDate(v.date)}</span>}
          </h3>
          <ul className="mt-2 list-disc space-y-1 pl-5 text-sm">
            {v.notes
              .split(/\r?\n/)
              .map((line) => line.replace(/^\s*[-*•]\s*/, '').trim())
              .filter(Boolean)
              .map((line, j) => (
                <li key={j}>{line}</li>
              ))}
          </ul>
        </section>
      ))}
    </div>
  );
}
