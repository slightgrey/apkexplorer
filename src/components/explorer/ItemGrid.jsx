/**
 * Grid view (DESIGN.md §4.4, §8): a listbox of folder and file tiles, with roving tabindex.
 */
import { useData } from '@/lib/data';
import { fileName, isNew } from '@/lib/format';
import { cn } from '@/lib/utils';
import AppIcon from './AppIcon';
import FolderIcon from './FolderIcon';
import ItemContextMenu from './ItemContextMenu';

export const tileState = (selected) =>
  cn(
    'rounded-lg border p-3 outline-none transition-colors duration-150 motion-reduce:transition-none select-none',
    'focus-visible:ring-2 focus-visible:ring-ring',
    selected ? 'border-primary/40 bg-primary/10' : 'border-transparent hover:bg-accent/50',
  );

function Tile({ item, selected, tabbable, onActivate, onOpen }) {
  const { settings } = useData();
  const app = item.kind === 'app' ? item.app : null;
  const label = app ? fileName(app) : item.folder.name;

  return (
    <ItemContextMenu item={item}>
      <div
        role="option"
        id={`apkx-item-${item.key}`}
        data-key={item.key}
        aria-selected={selected}
        tabIndex={tabbable ? 0 : -1}
        title={label}
        className={cn(tileState(selected), 'flex cursor-default flex-col items-center gap-2 text-center')}
        onClick={() => onActivate(item)}
        onDoubleClick={() => onOpen(item)}
      >
        {app ? (
          <AppIcon app={app} size={64} badge fresh={isNew(app, settings.explorer.newDays)} />
        ) : (
          <span className="flex size-16 items-center justify-center">
            <FolderIcon folder={item.folder} className="size-14" />
          </span>
        )}
        <span className="line-clamp-2 w-full text-sm leading-tight break-words">{app ? app.title : item.folder.name}</span>
        <span className="font-mono text-[11px] text-muted-foreground">
          {app ? (app.version ? `v${app.version}` : '—') : `${item.folder.count} ${item.folder.count === 1 ? 'item' : 'items'}`}
        </span>
      </div>
    </ItemContextMenu>
  );
}

function Group({ id, title, items, selectedKey, tabKey, onActivate, onOpen }) {
  if (!items.length) return null;
  return (
    <div role="group" aria-labelledby={id} className="mb-4">
      <h2 id={id} className="mb-1 px-1 text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
        {title}
      </h2>
      <div className="grid grid-cols-[repeat(auto-fill,minmax(120px,1fr))] gap-2">
        {items.map((item) => (
          <Tile key={item.key} item={item} selected={item.key === selectedKey} tabbable={item.key === tabKey} onActivate={onActivate} onOpen={onOpen} />
        ))}
      </div>
    </div>
  );
}

export default function ItemGrid({ label, items, selectedKey, onActivate, onOpen, onKeyDown, containerRef }) {
  const folders = items.filter((i) => i.kind === 'folder');
  const files = items.filter((i) => i.kind === 'app');
  const tabKey = items.some((i) => i.key === selectedKey) ? selectedKey : items[0]?.key;

  return (
    <div ref={containerRef} role="listbox" aria-label={label} aria-orientation="horizontal" onKeyDown={onKeyDown} className="outline-none">
      <Group id="apkx-grid-folders" title="Folders" items={folders} selectedKey={selectedKey} tabKey={tabKey} onActivate={onActivate} onOpen={onOpen} />
      <Group id="apkx-grid-files" title="Files" items={files} selectedKey={selectedKey} tabKey={tabKey} onActivate={onActivate} onOpen={onOpen} />
    </div>
  );
}
