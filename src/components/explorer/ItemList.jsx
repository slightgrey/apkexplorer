/**
 * List view (DESIGN.md §4.5, §8): a table with a sticky header, sortable columns and
 * selectable rows (role="grid", roving tabindex).
 */
import { ArrowDown, ArrowUp } from 'lucide-react';
import { useData } from '@/lib/data';
import { fileName, formatDate, formatNumber, isNew } from '@/lib/format';
import { cn } from '@/lib/utils';
import AppIcon from './AppIcon';
import FolderIcon from './FolderIcon';
import ItemContextMenu from './ItemContextMenu';

const COLUMNS = [
  { key: 'name', label: 'Name', sort: 'name' },
  { key: 'version', label: 'Version' },
  { key: 'category', label: 'Category', className: 'hidden lg:table-cell' },
  { key: 'size', label: 'Size', sort: 'size' },
  { key: 'modified', label: 'Date modified', sort: 'modified', className: 'hidden lg:table-cell' },
  { key: 'downloads', label: 'Downloads', sort: 'downloads', className: 'hidden xl:table-cell text-right' },
];

function Row({ item, selected, tabbable, onActivate, onOpen }) {
  const { settings } = useData();
  const app = item.kind === 'app' ? item.app : null;
  const cell = 'px-2 font-mono text-xs whitespace-nowrap';

  return (
    <ItemContextMenu item={item}>
      <tr
        id={`apkx-item-${item.key}`}
        data-key={item.key}
        aria-selected={selected}
        tabIndex={tabbable ? 0 : -1}
        className={cn(
          'h-10 cursor-default border-b outline-none transition-colors duration-150 select-none motion-reduce:transition-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset',
          selected ? 'bg-primary/10' : 'hover:bg-accent/50',
        )}
        onClick={() => onActivate(item)}
        onDoubleClick={() => onOpen(item)}
      >
        <td className="w-full max-w-0 px-2" role="gridcell">
          <span className="flex min-w-0 items-center gap-2 font-sans text-sm">
            {app ? <AppIcon app={app} size={24} fresh={isNew(app, settings.explorer.newDays)} /> : <FolderIcon folder={item.folder} className="size-5" />}
            <span className="truncate">{app ? fileName(app) : item.folder.name}</span>
          </span>
        </td>
        <td className={cell} role="gridcell">
          {app?.version || '—'}
        </td>
        <td className={cn(cell, 'hidden max-w-40 truncate font-sans lg:table-cell')} role="gridcell">
          {app ? app.categories.map((c) => c.name).join(', ') || '—' : 'Folder'}
        </td>
        <td className={cell} role="gridcell">
          {app?.size_human || '—'}
        </td>
        <td className={cn(cell, 'hidden lg:table-cell')} role="gridcell">
          {app ? formatDate(app.modified) : '—'}
        </td>
        <td className={cn(cell, 'hidden text-right xl:table-cell')} role="gridcell">
          {app ? formatNumber(app.download_count) : `${item.folder.count} apps`}
        </td>
      </tr>
    </ItemContextMenu>
  );
}

export default function ItemList({ label, items, selectedKey, onActivate, onOpen, onKeyDown, containerRef, sort, setSort }) {
  const tabKey = items.some((i) => i.key === selectedKey) ? selectedKey : items[0]?.key;

  const header = (col) => {
    if (!col.sort) return col.label;
    const active = sort.key === col.sort;
    const Arrow = sort.dir === 'asc' ? ArrowUp : ArrowDown;
    return (
      <button
        type="button"
        className="inline-flex items-center gap-1 rounded-sm outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring"
        onClick={() => setSort({ key: col.sort, dir: active && sort.dir === 'asc' ? 'desc' : 'asc' })}
      >
        {col.label}
        {active && <Arrow className="size-3" aria-hidden="true" />}
      </button>
    );
  };

  return (
    <table ref={containerRef} role="grid" aria-label={label} aria-rowcount={items.length + 1} onKeyDown={onKeyDown} className="w-full text-sm">
      <thead className="sticky top-0 z-10 bg-background/95 backdrop-blur">
        <tr className="border-b">
          {COLUMNS.map((col) => (
            <th
              key={col.key}
              scope="col"
              aria-sort={col.sort && sort.key === col.sort ? (sort.dir === 'asc' ? 'ascending' : 'descending') : undefined}
              className={cn('h-9 px-2 text-left text-xs font-medium whitespace-nowrap text-muted-foreground', col.className)}
            >
              {header(col)}
            </th>
          ))}
        </tr>
      </thead>
      <tbody>
        {items.map((item) => (
          <Row key={item.key} item={item} selected={item.key === selectedKey} tabbable={item.key === tabKey} onActivate={onActivate} onOpen={onOpen} />
        ))}
      </tbody>
    </table>
  );
}
