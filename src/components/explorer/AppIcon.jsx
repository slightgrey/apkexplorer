/**
 * App icon (DESIGN.md §4.4, §9): the app's icon, or the generic APK tile when it has none.
 */
import { Package } from 'lucide-react';
import { cn } from '@/lib/utils';

const radius = (size) => (size >= 96 ? 'rounded-3xl' : size >= 40 ? 'rounded-2xl' : size >= 28 ? 'rounded-lg' : 'rounded-md');

export default function AppIcon({ app, size = 64, badge = false, fresh = false, className, imgClassName }) {
  const r = radius(size);
  return (
    <span className={cn('relative inline-flex shrink-0', className)} style={{ width: size, height: size }}>
      {app?.icon_url ? (
        <img
          src={app.icon_url}
          width={size}
          height={size}
          alt=""
          loading="lazy"
          decoding="async"
          draggable="false"
          className={cn('size-full bg-muted object-cover ring-1 ring-border', r, imgClassName)}
        />
      ) : (
        <span className={cn('flex size-full flex-col items-center justify-center gap-0.5 bg-muted text-muted-foreground ring-1 ring-border', r, imgClassName)} aria-hidden="true">
          <Package style={{ width: Math.max(12, size * 0.42), height: Math.max(12, size * 0.42) }} strokeWidth={1.5} />
          {size >= 40 && <span className="font-mono text-[9px] leading-none">.apk</span>}
        </span>
      )}
      {badge && (
        <span className="absolute -right-1 -bottom-1 rounded bg-primary px-1 font-mono text-[9px] leading-4 font-medium text-primary-foreground" aria-hidden="true">
          APK
        </span>
      )}
      {fresh && (
        <span className="absolute -top-0.5 -right-0.5 size-2.5 rounded-full bg-primary ring-2 ring-background">
          <span className="sr-only">New</span>
        </span>
      )}
    </span>
  );
}
