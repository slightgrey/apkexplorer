/**
 * Status bar (DESIGN.md §4.8): item count and selection on the left; min Android or the
 * tagline on the right.
 */
import { useData } from '@/lib/data';
import { minAndroid } from '@/lib/format';
import { useExplorer } from '@/hooks/useExplorer';
import { useRoute } from '@/hooks/useRoute';

export default function StatusBar() {
  const { site, settings } = useData();
  const { route } = useRoute();
  const { listing, selected } = useExplorer();
  const explorer = ['home', 'folder', 'recent', 'popular', 'search'].includes(route.type);
  const app = selected?.kind === 'app' ? selected.app : route.type === 'app' ? route.app : null;

  const left = [];
  if (explorer && listing) {
    const n = listing.items.length;
    left.push(`${n} ${n === 1 ? 'item' : 'items'}`);
    if (selected) {
      left.push('1 item selected');
      if (app?.size_human) left.push(app.size_human);
    }
  } else if (route.type === 'app' && app) {
    left.push(app.title);
    if (app.version) left.push(`v${app.version}`);
    if (app.size_human) left.push(app.size_human);
  }

  const right = (app && minAndroid(app.min_sdk)) || settings.general.tagline || site.tagline;

  return (
    <footer className="flex h-8 shrink-0 items-center justify-between gap-4 border-t bg-pane px-3 font-mono text-xs text-muted-foreground">
      <span className="truncate" aria-live="polite">
        {left.join(' · ')}
      </span>
      <span className="truncate">{right}</span>
    </footer>
  );
}
