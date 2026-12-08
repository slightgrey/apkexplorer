import { cn } from '@/lib/utils';

/** Sidebar row (DESIGN.md §4.3): h-8 px-2 rounded-md text-sm; active = bg-accent. */
export const itemClass = (active) =>
  cn(
    'flex h-8 w-full min-w-0 items-center gap-2 rounded-md px-2 text-sm outline-none transition-colors duration-150',
    'hover:bg-accent/60 focus-visible:ring-2 focus-visible:ring-ring',
    active ? 'bg-accent font-medium text-accent-foreground' : 'text-foreground/90',
  );
