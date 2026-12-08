/**
 * Details pane (DESIGN.md §3, §4.7): the selected app or folder, else a summary of the folder.
 */
import { ScrollArea } from '@/components/ui/scroll-area';
import { useExplorer } from '@/hooks/useExplorer';
import { AppSummary, FolderSummary } from './AppSummary';

export default function DetailsPane() {
  const { selected, listing } = useExplorer();

  let body = null;
  if (selected?.kind === 'app') {
    body = <AppSummary app={selected.app} />;
  } else if (selected?.kind === 'folder') {
    const f = selected.folder;
    body = <FolderSummary folder={f} label={f.name} apps={f.count} folders={(f.children || []).length} />;
  } else if (listing) {
    body = <FolderSummary folder={listing.folder} label={listing.label} apps={listing.appCount} folders={listing.folderCount} />;
  }

  return (
    <aside className="h-full" aria-label="Details">
      <ScrollArea className="h-full">
        <div className="p-4" aria-live="polite">
          {body}
        </div>
      </ScrollArea>
    </aside>
  );
}
