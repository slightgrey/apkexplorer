/**
 * The explorer window (DESIGN.md §3): title bar, toolbar, sidebar | main | details, status bar.
 */
import { useEffect, useRef } from 'react';
import { TooltipProvider } from '@/components/ui/tooltip';
import { Toaster } from '@/components/ui/sonner';
import { ResizableHandle, ResizablePanel, ResizablePanelGroup } from '@/components/ui/resizable';
import { DataProvider } from '@/lib/data';
import { ThemeProvider } from '@/hooks/useTheme';
import { RouteProvider, useRoute } from '@/hooks/useRoute';
import { ExplorerProvider } from '@/hooks/useExplorer';
import { useBreakpoint } from '@/hooks/useMedia';
import { useKeyboardNav } from '@/hooks/useKeyboardNav';
import TitleBar from '@/components/shell/TitleBar';
import Toolbar from '@/components/shell/Toolbar';
import Sidebar from '@/components/shell/Sidebar';
import DetailsPane from '@/components/shell/DetailsPane';
import StatusBar from '@/components/shell/StatusBar';
import SearchCommand from '@/components/shell/SearchCommand';
import PreviewDrawer from '@/components/shell/PreviewDrawer';
import MobileNav from '@/components/shell/MobileNav';
import Explorer from '@/pages/Explorer';
import AppProperties from '@/pages/AppProperties';
import WpPage from '@/pages/WpPage';
import NotFound from '@/pages/NotFound';
import { PageSkeleton } from '@/components/explorer/Skeletons';

export const EXPLORER_TYPES = ['home', 'folder', 'recent', 'popular', 'search'];

export default function App({ boot }) {
  return (
    <DataProvider boot={boot}>
      <ThemeProvider>
        <RouteProvider>
          <ExplorerProvider>
            <TooltipProvider delayDuration={400}>
              <Shell />
              <Toaster position="bottom-right" />
            </TooltipProvider>
          </ExplorerProvider>
        </RouteProvider>
      </ThemeProvider>
    </DataProvider>
  );
}

function View() {
  const { route, waiting } = useRoute();
  if (waiting) return <PageSkeleton />;
  if (EXPLORER_TYPES.includes(route.type)) return <Explorer />;
  if (route.type === 'app') return <AppProperties />;
  if (route.type === 'page') return <WpPage />;
  return <NotFound />;
}

/** The scrolling main pane. Scrolls to the top and takes focus on every new location. */
function Main() {
  const { path } = useRoute();
  const ref = useRef(null);
  const first = useRef(true);

  useEffect(() => {
    if (first.current) {
      first.current = false;
      return;
    }
    const el = ref.current;
    if (!el) return;
    el.scrollTop = 0;
    // Screen readers start reading the new view; keyboard focus moves into it.
    if (!el.contains(document.activeElement)) el.focus({ preventScroll: true });
  }, [path]);

  return (
    <main id="apkx-main" ref={ref} tabIndex={-1} className="h-full overflow-y-auto overscroll-contain bg-background outline-none" aria-live="off">
      <div key={path} className="min-h-full animate-in fade-in-0 slide-in-from-bottom-1 duration-150 motion-reduce:animate-none">
        <View />
      </div>
    </main>
  );
}

function readLayout(key) {
  try {
    return JSON.parse(localStorage.getItem(key) || 'null') || undefined;
  } catch {
    return undefined;
  }
}

function saveLayout(key, layout) {
  try {
    localStorage.setItem(key, JSON.stringify(layout));
  } catch {
    // Ignore.
  }
}

/** Desktop: resizable sidebar and details pane, widths saved in localStorage. */
function DesktopPanes({ details }) {
  const key = details ? 'apkx-layout-3' : 'apkx-layout-2';
  return (
    <ResizablePanelGroup key={key} id={key} orientation="horizontal" defaultLayout={readLayout(key)} onLayoutChanged={(layout) => saveLayout(key, layout)}>
      <ResizablePanel id="sidebar" defaultSize={240} minSize={180} maxSize={420} groupResizeBehavior="preserve-pixel-size" className="bg-pane">
        <Sidebar />
      </ResizablePanel>
      <ResizableHandle />
      <ResizablePanel id="main" minSize={320}>
        <Main />
      </ResizablePanel>
      {details && (
        <>
          <ResizableHandle />
          <ResizablePanel id="details" defaultSize={320} minSize={260} maxSize={480} groupResizeBehavior="preserve-pixel-size" className="bg-pane">
            <DetailsPane />
          </ResizablePanel>
        </>
      )}
    </ResizablePanelGroup>
  );
}

function Shell() {
  const bp = useBreakpoint();
  const { route } = useRoute();
  useKeyboardNav();
  const explorer = EXPLORER_TYPES.includes(route.type);

  return (
    // The window fills the viewport below the WordPress admin bar (core sets its height as a CSS
    // variable when it shows), so the document itself never scrolls.
    <div className="flex h-[calc(100dvh-var(--wp-admin--admin-bar--height,0px))] flex-col overflow-hidden bg-background text-foreground">
      <a
        href="#apkx-main"
        className="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-primary focus:px-3 focus:py-2 focus:text-primary-foreground"
      >
        Skip to content
      </a>
      <TitleBar />
      <Toolbar />
      <div className="flex min-h-0 flex-1 border-t">
        {bp === 'desktop' ? (
          <DesktopPanes details={explorer} />
        ) : (
          <>
            {bp === 'tablet' && (
              <aside className="w-56 shrink-0 border-r bg-pane" aria-label="Folders">
                <Sidebar />
              </aside>
            )}
            <div className="min-w-0 flex-1">
              <Main />
            </div>
          </>
        )}
      </div>
      {bp !== 'mobile' && <StatusBar />}
      <SearchCommand />
      {bp === 'tablet' && <PreviewDrawer />}
      {bp === 'mobile' && <MobileNav />}
    </div>
  );
}
