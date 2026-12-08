/**
 * Tablet preview (DESIGN.md §1, §3): a tap opens this bottom drawer with Open and Download.
 */
import { Drawer, DrawerContent, DrawerDescription, DrawerTitle } from '@/components/ui/drawer';
import { useExplorer } from '@/hooks/useExplorer';
import { AppSummary } from './AppSummary';

export default function PreviewDrawer() {
  const { preview, setPreview } = useExplorer();
  const app = preview?.kind === 'app' ? preview.app : null;

  return (
    <Drawer open={Boolean(app)} onOpenChange={(open) => !open && setPreview(null)}>
      <DrawerContent>
        {app && (
          <div className="mx-auto w-full max-w-md p-4 pb-6">
            <DrawerTitle className="sr-only">{app.title}</DrawerTitle>
            <DrawerDescription className="sr-only">App preview</DrawerDescription>
            <AppSummary app={app} headingLevel={3} onOpen={() => setPreview(null)} />
          </div>
        )}
      </DrawerContent>
    </Drawer>
  );
}
