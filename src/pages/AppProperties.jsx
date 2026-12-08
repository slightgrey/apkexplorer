/**
 * Single app: the "Properties" view (DESIGN.md §5). Tabs follow the URL hash.
 */
import { useState } from 'react';
import { useLocation, useNavigate } from 'react-router-dom';
import { Skeleton } from '@/components/ui/skeleton';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useData } from '@/lib/data';
import { useRoute } from '@/hooks/useRoute';
import { useBreakpoint } from '@/hooks/useMedia';
import AppHeader, { DownloadButton } from '@/components/app/AppHeader';
import PropertiesCard from '@/components/app/PropertiesCard';
import Overview from '@/components/app/Overview';
import InstallSteps from '@/components/app/InstallSteps';
import VersionsTable from '@/components/app/VersionsTable';
import Changelog from '@/components/app/Changelog';
import CommentsTab from '@/components/app/CommentsTab';
import ReportProblemDialog from '@/components/app/ReportProblemDialog';

function TabSkeleton() {
  return (
    <div className="grid gap-3" aria-label="Loading">
      <Skeleton className="h-4 w-3/4" />
      <Skeleton className="h-4 w-2/3" />
      <Skeleton className="h-4 w-1/2" />
    </div>
  );
}

export default function AppProperties() {
  const { route } = useRoute();
  const { settings } = useData();
  const location = useLocation();
  const navigate = useNavigate();
  const bp = useBreakpoint();
  const [report, setReport] = useState(false);
  const app = route.app;
  const full = !route.partial;
  const mobile = bp === 'mobile';

  const tabs = [
    ['overview', 'Overview'],
    ['install', 'How to install'],
    ['downloads', 'Downloads'],
    ['changelog', 'Changelog'],
  ];
  if (app.comments_open && settings.appPage.showComments) tabs.push(['comments', `Comments${app.comment_count ? ` (${app.comment_count})` : ''}`]);

  const hash = location.hash.replace(/^#/, '');
  const tab = tabs.some(([k]) => k === hash) ? hash : 'overview';
  const setTab = (k) => navigate({ pathname: location.pathname, search: location.search, hash: k === 'overview' ? '' : `#${k}` }, { replace: true });

  const panel = (key, node) => (
    <TabsContent value={key} className="mt-4 focus-visible:outline-none">
      {full ? node : <TabSkeleton />}
    </TabsContent>
  );

  return (
    <div className={`mx-auto w-full max-w-6xl p-4 md:p-6 ${mobile ? 'pb-24' : ''}`}>
      <AppHeader app={app} mobile={mobile} />

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
        <Tabs value={tab} onValueChange={setTab} className="min-w-0">
          {/* Scrolls sideways on narrow screens; the scrollbar is hidden (touch and trackpads still scroll). */}
          <div className="-mx-4 overflow-x-auto overflow-y-hidden px-4 [scrollbar-width:none] md:mx-0 md:px-0 [&::-webkit-scrollbar]:hidden">
            <TabsList className="w-max">
              {tabs.map(([k, label]) => (
                <TabsTrigger key={k} value={k}>
                  {label}
                </TabsTrigger>
              ))}
            </TabsList>
          </div>
          {panel('overview', <Overview app={app} />)}
          {panel('install', <InstallSteps app={app} />)}
          {panel('downloads', <VersionsTable app={app} />)}
          {panel('changelog', <Changelog app={app} />)}
          {tabs.some(([k]) => k === 'comments') && panel('comments', <CommentsTab app={app} />)}
        </Tabs>

        <PropertiesCard app={app} onReport={() => setReport(true)} />
      </div>

      {mobile && (
        <div className="fixed inset-x-0 bottom-0 z-20 border-t bg-background/95 p-3 backdrop-blur">
          <DownloadButton app={app} full />
        </div>
      )}

      {settings.contact.reportProblem && <ReportProblemDialog app={app} open={report} onOpenChange={setReport} />}
    </div>
  );
}
