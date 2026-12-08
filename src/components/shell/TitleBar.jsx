/**
 * Title bar (DESIGN.md §4.1): window dots, logo, site name, subtitle, theme and GitHub.
 */
import { Laptop, Menu, Moon, Sun } from 'lucide-react';
import { Link } from 'react-router-dom';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuLabel, DropdownMenuRadioGroup, DropdownMenuRadioItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { useData } from '@/lib/data';
import { useThemeMode } from '@/hooks/useTheme';
import { useExplorer } from '@/hooks/useExplorer';
import { useBreakpoint } from '@/hooks/useMedia';

function GitHubMark(props) {
  return (
    <svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" {...props}>
      <path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27s1.36.09 2 .27c1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.01 8.01 0 0 0 16 8c0-4.42-3.58-8-8-8" />
    </svg>
  );
}

function ThemeMenu() {
  const { mode, resolved, setMode } = useThemeMode();
  const Icon = resolved === 'dark' ? Moon : Sun;
  return (
    <DropdownMenu>
      <Tooltip>
        <TooltipTrigger asChild>
          <DropdownMenuTrigger asChild>
            <Button variant="ghost" size="icon-sm" aria-label="Theme">
              <Icon />
            </Button>
          </DropdownMenuTrigger>
        </TooltipTrigger>
        <TooltipContent>Theme</TooltipContent>
      </Tooltip>
      <DropdownMenuContent align="end" className="w-40">
        <DropdownMenuLabel className="text-xs text-muted-foreground">Theme</DropdownMenuLabel>
        <DropdownMenuRadioGroup value={mode} onValueChange={setMode}>
          <DropdownMenuRadioItem value="light">
            <Sun /> Light
          </DropdownMenuRadioItem>
          <DropdownMenuRadioItem value="dark">
            <Moon /> Dark
          </DropdownMenuRadioItem>
          <DropdownMenuRadioItem value="system">
            <Laptop /> System
          </DropdownMenuRadioItem>
        </DropdownMenuRadioGroup>
      </DropdownMenuContent>
    </DropdownMenu>
  );
}

export default function TitleBar() {
  const { site, settings, homeUrl } = useData();
  const { setNavOpen } = useExplorer();
  const bp = useBreakpoint();
  const g = settings.general;

  return (
    <header className="flex h-12 shrink-0 items-center gap-3 bg-pane px-3">
      {g.windowDots && bp !== 'mobile' && (
        <span className="flex items-center gap-1.5" aria-hidden="true">
          <span className="size-3 rounded-full bg-[#ff5f57]" />
          <span className="size-3 rounded-full bg-[#febc2e]" />
          <span className="size-3 rounded-full bg-[#28c840]" />
        </span>
      )}
      {bp === 'mobile' && (
        <Button variant="ghost" size="icon-sm" aria-label="Open folders" onClick={() => setNavOpen(true)}>
          <Menu />
        </Button>
      )}
      <Link to={homeUrl} className="flex min-w-0 items-center gap-2 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-ring">
        {site.logo ? (
          <img src={site.logo} alt="" width={24} height={24} className="size-6 rounded-md object-contain" />
        ) : (
          <span className="flex h-6 items-center rounded-md bg-primary px-1.5 font-mono text-[10px] font-semibold text-primary-foreground" aria-hidden="true">
            APK
          </span>
        )}
        <span className="truncate text-sm font-semibold">{site.name}</span>
      </Link>
      {g.subtitle && (
        <span className="hidden truncate text-sm text-muted-foreground sm:inline">
          <span aria-hidden="true">— </span>
          {g.subtitle}
        </span>
      )}
      <span className="ml-auto flex items-center gap-1">
        <ThemeMenu />
        {g.githubUrl && (
          <Tooltip>
            <TooltipTrigger asChild>
              <Button variant="ghost" size="icon-sm" asChild>
                <a href={g.githubUrl} target="_blank" rel="noopener noreferrer" aria-label="GitHub">
                  <GitHubMark className="size-4" />
                </a>
              </Button>
            </TooltipTrigger>
            <TooltipContent>GitHub</TooltipContent>
          </Tooltip>
        )}
      </span>
    </header>
  );
}
