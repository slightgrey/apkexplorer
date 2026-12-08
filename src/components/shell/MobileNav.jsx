/**
 * Phones (DESIGN.md §3): the sidebar lives in a Sheet opened from the title bar.
 */
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { useData } from '@/lib/data';
import { useExplorer } from '@/hooks/useExplorer';
import Sidebar from './Sidebar';

export default function MobileNav() {
  const { site } = useData();
  const { navOpen, setNavOpen } = useExplorer();
  return (
    <Sheet open={navOpen} onOpenChange={setNavOpen}>
      <SheetContent side="left" className="w-72 gap-0 bg-pane p-0">
        <SheetHeader className="border-b px-4 py-3">
          <SheetTitle className="text-sm">{site.name}</SheetTitle>
          <SheetDescription className="sr-only">Folders and pages</SheetDescription>
        </SheetHeader>
        <div className="min-h-0 flex-1">
          <Sidebar />
        </div>
      </SheetContent>
    </Sheet>
  );
}
