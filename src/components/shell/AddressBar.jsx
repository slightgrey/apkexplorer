/**
 * Address bar (DESIGN.md §4.2): breadcrumbs that turn into an editable folder path when the
 * empty space is clicked. Enter goes to /folder/{path}/ (unknown paths show the 404 view).
 */
import { Fragment, useEffect, useRef, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Monitor } from 'lucide-react';
import { Breadcrumb, BreadcrumbEllipsis, BreadcrumbItem, BreadcrumbLink, BreadcrumbList, BreadcrumbPage, BreadcrumbSeparator } from '@/components/ui/breadcrumb';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useData } from '@/lib/data';
import { crumbsFor, editablePath } from '@/lib/crumbs';
import { useRoute } from '@/hooks/useRoute';
import { useBreakpoint } from '@/hooks/useMedia';
import { cn } from '@/lib/utils';

export default function AddressBar({ className }) {
  const data = useData();
  const { route } = useRoute();
  const bp = useBreakpoint();
  const navigate = useNavigate();
  const [editing, setEditing] = useState(false);
  const [value, setValue] = useState('');
  const inputRef = useRef(null);

  const crumbs = crumbsFor(route, data);
  // Phones: the last two crumbs, the rest behind "…".
  const hidden = bp === 'mobile' && crumbs.length > 2 ? crumbs.slice(0, -2) : [];
  const shown = hidden.length ? crumbs.slice(-2) : crumbs;

  useEffect(() => {
    if (editing) {
      inputRef.current?.focus();
      inputRef.current?.select();
    }
  }, [editing]);

  const startEdit = (e) => {
    if (e.target.closest('a,button')) return;
    setValue(editablePath(route, data));
    setEditing(true);
  };

  const submit = (e) => {
    e.preventDefault();
    const path = value
      .trim()
      .replace(/^\/*(folder\/)?/, '')
      .replace(/\/+$/, '')
      .split('/')
      .map((s) => encodeURIComponent(s.trim().toLowerCase()))
      .filter(Boolean)
      .join('/');
    setEditing(false);
    navigate(path ? data.url(`/folder/${path}/`) : data.homeUrl);
  };

  const box = 'flex h-9 min-w-0 items-center rounded-md border bg-muted/40 px-3 font-mono text-xs';

  if (editing) {
    return (
      <form onSubmit={submit} className={cn('min-w-0', className)} role="search" aria-label="Go to folder">
        <label htmlFor="apkx-address" className="sr-only">
          Folder path
        </label>
        <input
          ref={inputRef}
          id="apkx-address"
          value={value}
          onChange={(e) => setValue(e.target.value)}
          onKeyDown={(e) => {
            if (e.key === 'Escape') {
              e.preventDefault();
              setEditing(false);
            }
          }}
          onBlur={() => setEditing(false)}
          placeholder="games/arcade"
          spellCheck={false}
          autoComplete="off"
          className={cn(box, 'w-full text-foreground outline-none focus-visible:ring-2 focus-visible:ring-ring')}
        />
      </form>
    );
  }

  return (
    <div className={cn(box, 'cursor-text gap-2', className)} onClick={startEdit} title="Click to type a folder path">
      <Monitor className="size-3.5 shrink-0 text-muted-foreground" aria-hidden="true" />
      <Breadcrumb className="min-w-0 flex-1">
        <BreadcrumbList className="flex-nowrap gap-1 text-xs sm:gap-1">
          {hidden.length > 0 && (
            <>
              <BreadcrumbItem>
                <DropdownMenu>
                  <DropdownMenuTrigger className="flex items-center rounded-sm outline-none focus-visible:ring-2 focus-visible:ring-ring" aria-label="Show the full path">
                    <BreadcrumbEllipsis className="size-5" />
                  </DropdownMenuTrigger>
                  <DropdownMenuContent align="start">
                    {hidden.map((c) => (
                      <DropdownMenuItem key={c.to || c.label} asChild>
                        <Link to={c.to}>{c.label}</Link>
                      </DropdownMenuItem>
                    ))}
                  </DropdownMenuContent>
                </DropdownMenu>
              </BreadcrumbItem>
              <BreadcrumbSeparator />
            </>
          )}
          {shown.map((c, i) => {
            const last = i === shown.length - 1;
            return (
              <Fragment key={`${c.label}-${i}`}>
                <BreadcrumbItem className="min-w-0">
                  {last || !c.to ? (
                    <BreadcrumbPage className="truncate font-mono text-xs">{c.label}</BreadcrumbPage>
                  ) : (
                    <BreadcrumbLink asChild>
                      <Link to={c.to} className="truncate">
                        {c.label}
                      </Link>
                    </BreadcrumbLink>
                  )}
                </BreadcrumbItem>
                {!last && <BreadcrumbSeparator />}
              </Fragment>
            );
          })}
        </BreadcrumbList>
      </Breadcrumb>
    </div>
  );
}
