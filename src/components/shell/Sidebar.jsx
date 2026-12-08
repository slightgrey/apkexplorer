/**
 * Sidebar (DESIGN.md §4.3): Quick access, This Device (All apps + folder tree), Pages.
 */
import { Clock, Download, FileText, Mail, Monitor } from 'lucide-react';
import { NavLink } from 'react-router-dom';
import { ScrollArea } from '@/components/ui/scroll-area';
import { Separator } from '@/components/ui/separator';
import { useData } from '@/lib/data';
import { useRoute } from '@/hooks/useRoute';
import FolderTree from './FolderTree';
import { itemClass } from './itemClass';

function Heading({ children, id }) {
  return (
    <h2 id={id} className="mb-1 px-2 text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
      {children}
    </h2>
  );
}

function SideLink({ to, icon: Icon, children, active, count }) {
  return (
    <NavLink to={to} className={itemClass(active)} aria-current={active ? 'page' : undefined}>
      <Icon className="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
      <span className="flex-1 truncate">{children}</span>
      {count !== undefined && <span className="font-mono text-xs text-muted-foreground">{count}</span>}
    </NavLink>
  );
}

/** Same page, ignoring the base path and trailing slash. */
const samePath = (a, b) => (a || '').replace(/\/+$/, '') === (b || '').replace(/\/+$/, '');

export default function Sidebar() {
  const data = useData();
  const { route, path } = useRoute();
  const pathname = path.split('?')[0];

  return (
    <ScrollArea className="h-full">
      <nav className="flex flex-col gap-4 p-2 pt-3" aria-label="Folders and pages">
        <section aria-labelledby="apkx-quick">
          <Heading id="apkx-quick">Quick access</Heading>
          <SideLink to={data.url('/recent/')} icon={Clock} active={route.type === 'recent'}>
            Recent
          </SideLink>
          <SideLink to={data.url('/popular/')} icon={Download} active={route.type === 'popular'}>
            Most downloaded
          </SideLink>
        </section>

        <section aria-labelledby="apkx-device">
          <Heading id="apkx-device">This Device</Heading>
          <SideLink to={data.homeUrl} icon={Monitor} active={route.type === 'home'} count={data.apps.length}>
            All apps
          </SideLink>
          <FolderTree />
        </section>

        {data.menu.length > 0 && (
          <>
            <Separator />
            <section aria-labelledby="apkx-pages">
              <Heading id="apkx-pages">Pages</Heading>
              {data.menu.map((item) => {
                const local = item.url.startsWith('/');
                const Icon = item.contact ? Mail : FileText;
                const active = local && samePath(item.url, pathname);
                return local ? (
                  <SideLink key={item.url} to={item.url} icon={Icon} active={active}>
                    {item.title}
                  </SideLink>
                ) : (
                  <a key={item.url} href={item.url} className={itemClass(false)} target="_blank" rel="noopener noreferrer">
                    <Icon className="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                    <span className="flex-1 truncate">{item.title}</span>
                  </a>
                );
              })}
            </section>
          </>
        )}
      </nav>
    </ScrollArea>
  );
}
