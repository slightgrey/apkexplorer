/**
 * Empty folder, no search results, 404 (DESIGN.md §9).
 */
import { Link } from 'react-router-dom';
import { cn } from '@/lib/utils';

export default function EmptyState({ icon: Icon, title, children, action, className }) {
  return (
    <div className={cn('flex flex-col items-center justify-center gap-3 px-4 py-16 text-center', className)}>
      <Icon className="size-16 text-muted-foreground/60" strokeWidth={1.25} aria-hidden="true" />
      <p className="text-base font-medium">{title}</p>
      {children && <div className="max-w-sm text-sm text-muted-foreground">{children}</div>}
      {action && (
        <Link to={action.to} className="text-sm text-primary underline-offset-4 hover:underline">
          {action.label}
        </Link>
      )}
    </div>
  );
}
