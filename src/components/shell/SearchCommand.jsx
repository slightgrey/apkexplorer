/**
 * Search dialog (DESIGN.md §4.2): Apps and Folders filter the loaded data; Pages asks
 * /wp/v2/pages (debounced 250ms). "Show all results" goes to /search/?q=.
 */
import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { FileText, Search } from 'lucide-react';
import { CommandDialog, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList, CommandSeparator } from '@/components/ui/command';
import { useData } from '@/lib/data';
import { searchPages } from '@/lib/api';
import { minAndroid } from '@/lib/format';
import { useExplorer } from '@/hooks/useExplorer';
import AppIcon from '@/components/explorer/AppIcon';
import FolderIcon from '@/components/explorer/FolderIcon';

export default function SearchCommand() {
  const data = useData();
  const navigate = useNavigate();
  const { searchOpen, setSearchOpen } = useExplorer();
  const [q, setQ] = useState('');
  const [pages, setPages] = useState([]);

  useEffect(() => {
    if (!searchOpen) setQ('');
  }, [searchOpen]);

  useEffect(() => {
    const term = q.trim();
    if (term.length < 2) {
      setPages([]);
      return undefined;
    }
    const ctrl = new AbortController();
    const t = setTimeout(() => {
      searchPages(term, ctrl.signal)
        .then((rows) => setPages(Array.isArray(rows) ? rows : []))
        .catch(() => {});
    }, 250);
    return () => {
      clearTimeout(t);
      ctrl.abort();
    };
  }, [q]);

  const go = (to) => {
    setSearchOpen(false);
    navigate(to);
  };

  const pagePath = (link) => {
    try {
      const u = new URL(link, window.location.href);
      return u.origin === window.location.origin ? u.pathname + u.search : null;
    } catch {
      return null;
    }
  };

  const term = q.trim();

  return (
    <CommandDialog open={searchOpen} onOpenChange={setSearchOpen} title="Search" description="Search apps, folders and pages">
      <CommandInput placeholder="Search apps, folders and pages…" value={q} onValueChange={setQ} />
      <CommandList>
        <CommandEmpty>No apps match “{term}”.</CommandEmpty>
        {term && (
          <CommandGroup heading="Search">
            <CommandItem value={`__all ${term}`} keywords={[term]} onSelect={() => go(data.url(`/search/?q=${encodeURIComponent(term)}`))}>
              <Search />
              Show all results for “{term}”
            </CommandItem>
          </CommandGroup>
        )}
        <CommandGroup heading="Apps">
          {data.apps.map((app) => (
            <CommandItem
              key={app.id}
              value={`app-${app.id} ${app.title}`}
              keywords={[app.package, ...app.features, ...app.categories.map((c) => c.name)].filter(Boolean)}
              onSelect={() => go(app.link)}
            >
              <AppIcon app={app} size={24} />
              <span className="flex-1 truncate">{app.title}</span>
              <span className="font-mono text-[11px] text-muted-foreground">
                {app.version && `v${app.version}`} {minAndroid(app.min_sdk)}
              </span>
            </CommandItem>
          ))}
        </CommandGroup>
        {data.folders.length > 0 && (
          <>
            <CommandSeparator />
            <CommandGroup heading="Folders">
              {data.folders.map((f) => (
                <CommandItem key={f.id} value={`folder-${f.id} ${f.name}`} keywords={[f.path]} onSelect={() => go(data.folderUrl(f.path))}>
                  <FolderIcon folder={f} className="size-4" />
                  <span className="flex-1 truncate">{f.name}</span>
                  <span className="font-mono text-[11px] text-muted-foreground">{f.path}</span>
                </CommandItem>
              ))}
            </CommandGroup>
          </>
        )}
        {pages.length > 0 && (
          <>
            <CommandSeparator />
            <CommandGroup heading="Pages">
              {pages.map((p) => {
                const to = pagePath(p.link);
                const title = new DOMParser().parseFromString(p.title?.rendered || '', 'text/html').body.textContent || p.link;
                return (
                  <CommandItem
                    key={p.id}
                    value={`page-${p.id} ${title}`}
                    keywords={[term]}
                    onSelect={() => (to ? go(to) : window.location.assign(p.link))}
                  >
                    <FileText />
                    {title}
                  </CommandItem>
                );
              })}
            </CommandGroup>
          </>
        )}
      </CommandList>
    </CommandDialog>
  );
}
