/**
 * Folder tree (DESIGN.md §4.3). Counts include subfolders; the active folder's ancestors are
 * expanded; expanded folders are kept in localStorage.
 */
import { useEffect, useMemo } from 'react';
import { Link } from 'react-router-dom';
import { ChevronRight } from 'lucide-react';
import { Collapsible, CollapsibleContent } from '@/components/ui/collapsible';
import { useData } from '@/lib/data';
import { useRoute } from '@/hooks/useRoute';
import { useLocalStorage } from '@/hooks/useLocalStorage';
import { cn } from '@/lib/utils';
import FolderIcon from '@/components/explorer/FolderIcon';
import { itemClass } from './itemClass';

function activeFolderId(route) {
  if (route.type === 'folder') return route.id;
  if (route.type === 'app') return route.app?.categories?.[0]?.id ?? null;
  return null;
}

function Node({ node, depth, expanded, toggle, activeId }) {
  const data = useData();
  const kids = node.children || [];
  const open = expanded.includes(node.id);
  const active = node.id === activeId;

  return (
    <li>
      <Collapsible open={open} onOpenChange={() => toggle(node.id)}>
        <div className={cn(itemClass(active), 'gap-1 pr-2')} style={{ paddingLeft: 4 + depth * 14 }}>
          {kids.length > 0 ? (
            <button
              type="button"
              className="flex size-5 shrink-0 items-center justify-center rounded-sm text-muted-foreground outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring"
              aria-expanded={open}
              aria-label={`${open ? 'Collapse' : 'Expand'} ${node.name}`}
              onClick={() => toggle(node.id)}
            >
              <ChevronRight className={cn('size-3.5 transition-transform duration-150 motion-reduce:transition-none', open && 'rotate-90')} />
            </button>
          ) : (
            <span className="size-5 shrink-0" aria-hidden="true" />
          )}
          <Link
            to={data.folderUrl(node.path)}
            className="flex min-w-0 flex-1 items-center gap-2 self-stretch rounded-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
            aria-current={active ? 'page' : undefined}
          >
            <FolderIcon folder={node} open={active || open} className="size-4" />
            <span className="flex-1 truncate">{node.name}</span>
            <span className="font-mono text-xs text-muted-foreground">{node.count}</span>
          </Link>
        </div>
        {kids.length > 0 && (
          <CollapsibleContent asChild>
            <ul>
              {kids.map((child) => (
                <Node key={child.id} node={child} depth={depth + 1} expanded={expanded} toggle={toggle} activeId={activeId} />
              ))}
            </ul>
          </CollapsibleContent>
        )}
      </Collapsible>
    </li>
  );
}

export default function FolderTree() {
  const data = useData();
  const { route } = useRoute();
  const [expanded, setExpanded] = useLocalStorage('apkx-tree', []);
  const activeId = activeFolderId(route);

  // Expand the ancestors of the active folder.
  const chain = useMemo(() => {
    const folder = activeId ? data.folderById(activeId) : null;
    return folder ? data.ancestors(folder).slice(0, -1).map((f) => f.id) : [];
  }, [activeId, data]);

  useEffect(() => {
    if (chain.length && chain.some((id) => !expanded.includes(id))) {
      setExpanded((list) => [...new Set([...list, ...chain])]);
    }
  }, [chain, expanded, setExpanded]);

  const toggle = (id) => setExpanded((list) => (list.includes(id) ? list.filter((x) => x !== id) : [...list, id]));

  if (!data.tree.length) return null;

  return (
    <ul className="mt-0.5 flex flex-col gap-0.5" aria-label="Folders">
      {data.tree.map((node) => (
        <Node key={node.id} node={node} depth={0} expanded={expanded} toggle={toggle} activeId={activeId} />
      ))}
    </ul>
  );
}
