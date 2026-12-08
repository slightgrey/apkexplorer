/**
 * Right-click menu on an item (DESIGN.md §4.6).
 */
import { Copy, Download, ExternalLink, FolderOpen, Info, Package } from 'lucide-react';
import { ContextMenu, ContextMenuContent, ContextMenuItem, ContextMenuSeparator, ContextMenuTrigger } from '@/components/ui/context-menu';
import { absoluteUrl, copyText, useExplorer } from '@/hooks/useExplorer';
import { useData } from '@/lib/data';

export default function ItemContextMenu({ item, children }) {
  const data = useData();
  const { open, download, select } = useExplorer();
  const app = item.kind === 'app' ? item.app : null;
  const link = app ? app.link : data.folderUrl(item.folder.path);

  return (
    <ContextMenu onOpenChange={(o) => o && select(item.key)}>
      <ContextMenuTrigger asChild>{children}</ContextMenuTrigger>
      <ContextMenuContent className="w-52">
        <ContextMenuItem onSelect={() => open(item)}>
          {app ? <ExternalLink /> : <FolderOpen />} Open
        </ContextMenuItem>
        {app && (
          <ContextMenuItem onSelect={() => download(app)} disabled={!app.download_url}>
            <Download /> Download APK
          </ContextMenuItem>
        )}
        <ContextMenuItem onSelect={() => copyText(absoluteUrl(link), 'Link copied')}>
          <Copy /> Copy link
        </ContextMenuItem>
        {app && (
          <ContextMenuItem onSelect={() => copyText(app.package, 'Package name copied')} disabled={!app.package}>
            <Package /> Copy package name
          </ContextMenuItem>
        )}
        {app && (
          <>
            <ContextMenuSeparator />
            <ContextMenuItem onSelect={() => open(item)}>
              <Info /> Properties
            </ContextMenuItem>
          </>
        )}
      </ContextMenuContent>
    </ContextMenu>
  );
}
