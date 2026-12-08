/**
 * Downloads tab (DESIGN.md §5): every version, newest first.
 */
import { Copy, Download } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useData } from '@/lib/data';
import { formatDate, shortHash } from '@/lib/format';
import { copyText } from '@/hooks/useExplorer';

export default function VersionsTable({ app }) {
  const { settings } = useData();
  const sha = settings.appPage.showSha;
  if (!app.versions.length) return <p className="text-sm text-muted-foreground">No versions yet.</p>;

  return (
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Version</TableHead>
          <TableHead>Date</TableHead>
          <TableHead>Size</TableHead>
          {sha && <TableHead className="hidden md:table-cell">SHA-256</TableHead>}
          <TableHead className="text-right">
            <span className="sr-only">Download</span>
          </TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        {app.versions.map((v, i) => (
          <TableRow key={`${v.version}-${i}`}>
            <TableCell className="font-mono text-xs">
              <span className="inline-flex items-center gap-2">
                v{v.version}
                {i === 0 && <Badge>Latest</Badge>}
              </span>
            </TableCell>
            <TableCell className="font-mono text-xs">{formatDate(v.date)}</TableCell>
            <TableCell className="font-mono text-xs">{v.size_human || '—'}</TableCell>
            {sha && (
              <TableCell className="hidden font-mono text-xs md:table-cell">
                {v.sha256 ? (
                  <span className="inline-flex items-center gap-1">
                    <span title={v.sha256}>{shortHash(v.sha256)}</span>
                    <Button variant="ghost" size="icon-xs" aria-label={`Copy SHA-256 of v${v.version}`} onClick={() => copyText(v.sha256, 'SHA-256 copied')}>
                      <Copy />
                    </Button>
                  </span>
                ) : (
                  '—'
                )}
              </TableCell>
            )}
            <TableCell className="text-right">
              {v.has_file ? (
                <Button size="sm" variant={i === 0 ? 'default' : 'outline'} asChild>
                  <a href={v.download_url} rel="nofollow" data-no-spa="" aria-label={`Download v${v.version}`}>
                    <Download /> Download
                  </a>
                </Button>
              ) : (
                <span className="text-xs text-muted-foreground">No file</span>
              )}
            </TableCell>
          </TableRow>
        ))}
      </TableBody>
    </Table>
  );
}
