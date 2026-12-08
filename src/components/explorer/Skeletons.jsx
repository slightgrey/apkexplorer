/**
 * Loading states (DESIGN.md §9).
 */
import { Skeleton } from '@/components/ui/skeleton';

export function TileSkeletons({ count = 12 }) {
  return (
    <div className="grid grid-cols-[repeat(auto-fill,minmax(120px,1fr))] gap-2" aria-hidden="true">
      {Array.from({ length: count }, (_, i) => (
        <div key={i} className="flex flex-col items-center gap-2 p-3">
          <Skeleton className="size-16 rounded-2xl" />
          <Skeleton className="h-3 w-20" />
          <Skeleton className="h-2.5 w-10" />
        </div>
      ))}
    </div>
  );
}

export function TreeSkeleton({ rows = 5 }) {
  return (
    <div className="space-y-1.5 px-2" aria-hidden="true">
      {Array.from({ length: rows }, (_, i) => (
        <Skeleton key={i} className="h-6" style={{ marginLeft: (i % 3) * 12 }} />
      ))}
    </div>
  );
}

export function HeaderSkeleton() {
  return (
    <div aria-hidden="true">
      <Skeleton className="aspect-[21/9] max-h-64 w-full rounded-xl" />
      <div className="-mt-12 flex items-end gap-4 px-4">
        <Skeleton className="size-28 rounded-3xl ring-4 ring-background" />
        <div className="flex-1 space-y-2 pb-2">
          <Skeleton className="h-6 w-48" />
          <Skeleton className="h-3 w-64" />
        </div>
      </div>
    </div>
  );
}

export function PageSkeleton() {
  return (
    <div className="space-y-4 p-4 md:p-6" role="status" aria-label="Loading">
      <Skeleton className="h-7 w-56" />
      <TileSkeletons count={8} />
    </div>
  );
}
