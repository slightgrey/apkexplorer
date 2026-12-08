/**
 * Folder icon in the folder colour (DESIGN.md §4.3–4.4): the folder's own colour, the
 * Settings → Explorer fallback, or the --folder token.
 */
import { Folder, FolderOpen } from 'lucide-react';
import { cn } from '@/lib/utils';

export default function FolderIcon({ folder, open = false, className }) {
  const Icon = open ? FolderOpen : Folder;
  const color = folder?.color || undefined;
  return (
    <Icon
      aria-hidden="true"
      strokeWidth={1.5}
      className={cn('shrink-0 text-folder', !open && 'fill-folder/80', className)}
      style={color ? { color, fill: open ? undefined : `color-mix(in oklab, ${color} 80%, transparent)` } : undefined}
    />
  );
}
