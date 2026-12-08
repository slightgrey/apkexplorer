/**
 * Toolbar (DESIGN.md §4.2): Back / Forward / Up, address bar, search, sort and view.
 */
import { ArrowDown, ArrowLeft, ArrowRight, ArrowUp, ArrowUpDown, LayoutGrid, List, Search } from 'lucide-react';
import { useNavigate } from 'react-router-dom';
import { Button } from '@/components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuLabel,
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { useData } from '@/lib/data';
import { parentFor } from '@/lib/crumbs';
import { useRoute } from '@/hooks/useRoute';
import { useExplorer } from '@/hooks/useExplorer';
import { useHistoryStack } from '@/hooks/useHistoryStack';
import { useBreakpoint } from '@/hooks/useMedia';
import { SORT_KEYS } from '@/hooks/useViewPrefs';
import AddressBar from './AddressBar';

const isMac = typeof navigator !== 'undefined' && /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);

function NavButton({ label, shortcut, onClick, disabled, children }) {
  return (
    <Tooltip>
      <TooltipTrigger asChild>
        {/* A span keeps the tooltip working while the button is disabled. */}
        <span className="inline-flex">
          <Button variant="ghost" size="icon-sm" aria-label={label} aria-keyshortcuts={shortcut} onClick={onClick} disabled={disabled}>
            {children}
          </Button>
        </span>
      </TooltipTrigger>
      <TooltipContent>{label}</TooltipContent>
    </Tooltip>
  );
}

function SortMenu() {
  const { sort, setSort } = useExplorer();
  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <Button variant="ghost" size="sm" className="gap-1.5 text-xs">
          <ArrowUpDown />
          <span className="hidden lg:inline">{SORT_KEYS[sort.key]}</span>
          <span className="sr-only lg:hidden">Sort: {SORT_KEYS[sort.key]}</span>
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end" className="w-44">
        <DropdownMenuLabel className="text-xs text-muted-foreground">Sort by</DropdownMenuLabel>
        <DropdownMenuRadioGroup value={sort.key} onValueChange={(key) => setSort({ ...sort, key })}>
          {Object.entries(SORT_KEYS).map(([key, label]) => (
            <DropdownMenuRadioItem key={key} value={key}>
              {label}
            </DropdownMenuRadioItem>
          ))}
        </DropdownMenuRadioGroup>
        <DropdownMenuSeparator />
        <DropdownMenuRadioGroup value={sort.dir} onValueChange={(dir) => setSort({ ...sort, dir })}>
          <DropdownMenuRadioItem value="asc">
            <ArrowUp /> Ascending
          </DropdownMenuRadioItem>
          <DropdownMenuRadioItem value="desc">
            <ArrowDown /> Descending
          </DropdownMenuRadioItem>
        </DropdownMenuRadioGroup>
      </DropdownMenuContent>
    </DropdownMenu>
  );
}

const EXPLORER_TYPES = ['home', 'folder', 'recent', 'popular', 'search'];

export default function Toolbar() {
  const data = useData();
  const { route } = useRoute();
  const navigate = useNavigate();
  const { canBack, canForward } = useHistoryStack();
  const { view, setView, setSearchOpen } = useExplorer();
  const bp = useBreakpoint();
  const up = parentFor(route, data);
  const explorer = EXPLORER_TYPES.includes(route.type);

  return (
    <div className="flex h-12 shrink-0 items-center gap-1 border-t bg-background px-2 sm:gap-2 sm:px-3" role="toolbar" aria-label="Navigation">
      <span className="flex items-center">
        <NavButton label="Back" shortcut="Alt+ArrowLeft" onClick={() => navigate(-1)} disabled={!canBack}>
          <ArrowLeft />
        </NavButton>
        {bp !== 'mobile' && (
          <NavButton label="Forward" shortcut="Alt+ArrowRight" onClick={() => navigate(1)} disabled={!canForward}>
            <ArrowRight />
          </NavButton>
        )}
        <NavButton label="Up one level" shortcut="Alt+ArrowUp" onClick={() => up && navigate(up)} disabled={!up}>
          <ArrowUp />
        </NavButton>
      </span>

      <AddressBar className="flex-1" />

      <Button
        variant="outline"
        size="sm"
        className="h-9 gap-2 px-2 text-muted-foreground sm:w-56 sm:justify-start sm:px-3"
        onClick={() => setSearchOpen(true)}
        aria-label="Search apps"
        aria-keyshortcuts="Control+K Meta+K /"
      >
        <Search />
        <span className="hidden flex-1 text-left text-xs sm:inline">Search apps…</span>
        <kbd className="pointer-events-none hidden rounded border bg-muted px-1.5 font-mono text-[10px] font-medium sm:inline">{isMac ? '⌘K' : 'Ctrl K'}</kbd>
      </Button>

      {explorer && (
        <span className="flex items-center gap-1">
          {bp !== 'mobile' && <SortMenu />}
          <ToggleGroup
            type="single"
            size="sm"
            variant="outline"
            value={view}
            onValueChange={(v) => v && setView(v)}
            aria-label="View"
            className="hidden sm:flex"
          >
            <ToggleGroupItem value="grid" aria-label="Grid view" title="Grid view">
              <LayoutGrid />
            </ToggleGroupItem>
            <ToggleGroupItem value="list" aria-label="List view" title="List view">
              <List />
            </ToggleGroupItem>
          </ToggleGroup>
        </span>
      )}
    </div>
  );
}
