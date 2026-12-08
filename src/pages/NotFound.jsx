/**
 * 404 (DESIGN.md §2): "This folder is empty or doesn't exist". The HTTP status stays 404.
 */
import { FolderOpen } from 'lucide-react';
import { useData } from '@/lib/data';
import EmptyState from '@/components/explorer/EmptyState';

export default function NotFound() {
  const { homeUrl } = useData();
  return (
    <div className="p-4">
      <h1 className="sr-only">Not found</h1>
      <EmptyState icon={FolderOpen} title="This folder is empty or doesn’t exist" action={{ to: homeUrl, label: 'Go to This Device' }}>
        Check the address, or search for the app with Ctrl K.
      </EmptyState>
    </div>
  );
}
