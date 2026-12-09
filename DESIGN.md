# DESIGN.md — android.vincelayte.me "APK Explorer" Theme

A WordPress theme whose front end is a React SPA styled like a desktop **file explorer**. Categories are folders, apps are `.apk` files, and the single app page works like a **Properties** window with tabs.

Stack: **React 19 + Vite + React Router + Tailwind CSS v4 + shadcn/ui + lucide-react**. WordPress serves the SPA shell (`index.php` enqueues the Vite build), the REST API and a React **Theme Settings** app in wp-admin.

**No plugins and no ACF.** The theme registers its own post type, taxonomy, post meta, settings, mail, captcha and performance options. Everything uses core WordPress APIs.

The visual reference is `apk-explorer-mockup.html`, which ships next to this file. Match its layout and spacing. The data shown in it is sample data. Where the mockup and this file disagree, this file wins. The mockup still uses the older token format; the values in §6 are the ones to use.

The wp-admin settings architecture is copied from the James Kellie (React) theme (`laragon/www/jameskellie/wp-content/themes/jameskellie`). See §12.

---

## Author & credits

```
Theme Name:   APK Explorer
Theme URI:    https://android.vincelayte.me/
Author:       Vincent Layte
Author URI:   https://vincelayte.me/
Author email: 34967213+slightgrey@users.noreply.github.com
Text Domain:  apkexplorer
Requires at least: 6.6
Requires PHP: 8.1
License:      GNU General Public License v2 or later
```

- `style.css` uses these headers. It has no email header, so the email goes in `README.md` and `package.json`.
- PHP file docblocks: `@author Vincent Layte (https://vincelayte.me/)`.
- `package.json` → `"author": "Vincent Layte <34967213+slightgrey@users.noreply.github.com> (https://vincelayte.me/)"`.
- The Theme Settings header in wp-admin shows "by Vincent Layte", linked to https://vincelayte.me/.
- Code ported from the James Kellie theme is renamed throughout (`JK\` → `APKX\`, `jk_` → `apkx_`, `jk/v1` → `apkx/v1`, "James Kellie" → "APK Explorer"). No James Kellie branding carries over.

---

## 1. Concept

| Explorer metaphor | WordPress source |
|---|---|
| Drive / root ("This Device") | Home `/` (all apps) |
| Folder (tree, nested) | `app_category` taxonomy (hierarchical), shown in wp-admin as **Folders** |
| File (`MoaningBird.apk`) | `apk_app` post, shown in wp-admin as **Apps** |
| File icon / thumbnail | The app's `icon` field (fallback: generic APK tile) |
| Details pane (right) | Quick preview of the selected file |
| Properties window | Single app page `/app/:slug` |
| Address bar | Breadcrumb of the current route |
| Status bar | Item count, plus the selected item's size |

Rules:
- On desktop, a **single click selects** the item (fills the details pane). A **double click or Enter opens** it.
- On phones (<768px) a tap opens the item.
- On tablets (768–1023px) a tap opens a bottom **Drawer** preview, which has **Open** and **Download** buttons.
- Navigating between routes never reloads the page. The one exception is `/download/…` links, which are plain links the router must not intercept.

---

## 2. Routes

Every SPA route matches a real WordPress URL, so a direct visit or a shared link gets the right HTTP status, `<title>` and OG tags (see §11).

| Route | View |
|---|---|
| `/` | Explorer showing every app (root), plus the "Quick access" strip (the latest N updated; N comes from Settings → Explorer) |
| `/folder/:path*` | Explorer filtered to that folder, e.g. `/folder/games/arcade`. Subfolders are listed first as folder items |
| `/recent` | Explorer with all apps, sorted by date modified (newest first) |
| `/popular` | Explorer with all apps, sorted by downloads (most first) |
| `/app/:slug` | Properties view (single app). Tabs are synced to the URL hash |
| `/search?q=` | Explorer showing results, with a "Search results in: This Device" banner |
| `/contact` | A WP page using the **Contact** page template: page content plus the contact form |
| `/:slug` | A normal WP page (About, Privacy), rendered inside the explorer frame |
| `*` | 404, shown as "This folder is empty or doesn't exist" (HTTP status stays 404) |

Not SPA routes: `/download/:slug/[:version/]` (file download, §11) and `wp-login.php`.

---

## 3. App shell layout (desktop ≥1024px)

```
┌──────────────────────────────────────────────────────────────────────┐
│ TITLE BAR  ●●● [logo] APK Explorer — Android apps by Vince  [☀/☾][GH]│ h-12
├──────────────────────────────────────────────────────────────────────┤
│ TOOLBAR  [←][→][↑]  [ This Device › Games › Moaning Bird.apk ] [🔍 ⌘K]│ h-12
│                                         [Sort ▾] [▦ Grid|☰ List]     │
├────────────┬───────────────────────────────────────┬─────────────────┤
│ SIDEBAR    │ MAIN PANE                             │ DETAILS PANE    │
│ w-60       │ flex-1, scrolls                       │ w-80            │
│            │                                       │                 │
│ QUICK      │ FOLDERS (subcategories)               │ [icon 96px]     │
│ ★ Recent   │ ▢ Arcade                              │ Moaning Bird    │
│ ⬇ Popular  │                                       │ short desc…     │
│ THIS DEVICE│ FILES                                 │ ─────────────   │
│ 🖥 All apps│ [icon] [icon] [icon] [icon]           │ Type  APK file  │
│ ▾ 📂 Games │ name   name   name   name             │ Ver   1.2.0     │
│    📁 Arc… │                                       │ Size  18.4 MB   │
│ ▸ 📁 Tools │                                       │ Min   Android 8 │
│ ▸ 📁 Util… │                                       │ Updated …       │
│ ───────    │                                       │ [⬇ Download]    │
│ PAGES      │                                       │ [Open →]        │
│ 📄 About   │                                       │                 │
│ ✉ Contact  │                                       │                 │
├────────────┴───────────────────────────────────────┴─────────────────┤
│ STATUS BAR  12 items · 1 item selected · 18.4 MB      Android 8.0+   │ h-8
└──────────────────────────────────────────────────────────────────────┘
```

- The shell is fixed at the viewport height (`h-dvh`). Only the main pane, sidebar and details pane scroll.
- Separate the panes with 1px borders. Use the shadcn **Resizable** component for the sidebar and details pane, with widths saved in `localStorage`. The default widths are the ones shown above.
- When nothing is selected, the details pane shows a summary of the current folder: icon, name, item count ("3 apps · 1 folder") and the folder description.

### Tablet (768–1023px)
- The details pane is hidden. Tapping an item opens the bottom **Drawer** preview (same content as the details pane).
- The sidebar stays visible at `w-56`.

### Mobile (<768px)
- The sidebar moves into a **Sheet** opened from a hamburger button (`Menu` icon) in the title bar.
- The address bar shows only the last 2 crumbs, with a `…` dropdown for the rest.
- List view is the default, and a tap opens the item.
- The status bar is hidden. The Download button becomes a sticky bottom bar on the Properties view.

---

## 4. Components

### 4.1 Title bar
- Shows the logo (Settings → General → Logo, or the coded `APK` glyph), the site name, and the subtitle from Settings → General (default "Android apps by Vince", hidden below `sm`).
- Right side: a theme toggle (light/dark/system, stored in `localStorage`) and a GitHub link (Settings → General → GitHub URL; hidden when empty).
- Decoration: three window dots (`size-3 rounded-full`) on the far left. They don't do anything, and Settings → General can turn them off.

### 4.2 Toolbar
- **Back / Forward / Up** are icon buttons (`ghost`, `size-8`).
  - The app keeps its own history stack (index + entries), updated on every navigation. That way Back and Forward know when they should be disabled, which `navigate(-1)` alone can't tell. They call `navigate(-1)` / `navigate(1)`.
  - Up goes to the parent: app → its first folder, folder → parent folder or `/`, any other page → `/`.
- **Address bar** is a shadcn **Breadcrumb** inside an `Input`-styled container (`h-9 rounded-md border bg-muted/40 px-3 font-mono text-xs`). On an app page the last crumb is `Moaning Bird.apk`.
  - Clicking the empty space switches it to an editable path input, pre-filled with the folder path (`games/arcade`). Enter navigates to `/folder/games/arcade`. An unknown path shows the 404 view. Esc cancels.
- **Search** is a button that shows `Search apps… ⌘K` and opens a **Command** dialog.
  - It has three groups: Apps, Folders and Pages.
  - Apps and Folders filter the already-loaded data on the client. Pages queries `/wp/v2/pages?search=` (debounced 250ms).
  - Enter on the input with no item highlighted goes to `/search?q=`.
- **Sort** is a **DropdownMenu** with Name, Date modified, Size and Downloads, plus Asc/Desc. The defaults come from Settings → Explorer.
- **View** is a **ToggleGroup** with Grid (`LayoutGrid`) and List (`List`). The choice is stored in `localStorage`, and the default comes from Settings → Explorer.

### 4.3 Sidebar (folder tree)
- Sections, each with a small uppercase heading (`text-[11px] uppercase tracking-wider text-muted-foreground`):
  - **Quick access**: Recent (`Clock`), Most downloaded (`Download`)
  - **This Device**: "All apps" (`Monitor`, links to `/`), then the folder tree
  - Separator
  - **Pages**: WP `primary` menu items (`FileText`); the Contact page uses `Mail`
- Tree items: `h-8 px-2 rounded-md text-sm`, with a chevron + `Folder` / `FolderOpen` icon in the `folder` colour (or the folder's own colour, §10). The item count shows right-aligned in `text-muted-foreground text-xs`. **Counts include apps in subfolders.**
- The active folder uses `bg-accent text-accent-foreground font-medium` and `aria-current="page"`. Its ancestors are auto-expanded.
- Expanded state is stored in `localStorage`. Use the shadcn **Collapsible** for nested folders. Chevron buttons carry `aria-expanded`.

### 4.4 Main pane: grid view
- Layout: `grid grid-cols-[repeat(auto-fill,minmax(120px,1fr))] gap-2 p-4`, with "Folders" and "Files" headings above each group.
- **Folder tile**: a large `Folder` icon (`size-14`, folder-colour fill), the name below it, and an item count on a second line.
- **File tile**:
  - The app icon is 64px with `rounded-2xl` (Android adaptive look) and a 1px ring.
  - A small `APK` badge overlays the bottom-right of the icon: `text-[9px] font-mono bg-primary text-primary-foreground rounded px-1`.
  - The name sits below and is clamped to 2 lines. The version shows as `v1.2.0` in mono muted text (`text-[11px]`).
- Tile states:
  - Default: `rounded-lg p-3 border border-transparent`
  - Hover: `bg-accent/50`
  - Selected: `bg-primary/10 border-primary/40`
  - Focus-visible: `ring-2 ring-ring`
- Show a "NEW" dot (`size-2.5 rounded-full bg-primary ring-2 ring-background`, top-right of the icon) when the app was updated within the last N days (Settings → Explorer, default 14; 0 turns it off).

### 4.5 Main pane: list view
- Use the shadcn **Table** with a sticky header.
- Columns: **Name** (icon 24px + `Name.apk`), **Version**, **Category** (`lg+`), **Size**, **Date modified** (`lg+`), **Downloads** (`xl+`).
- Clicking a column header sorts by it and shows a sort arrow.
- Rows are `h-10`, with the same hover and selected styles as the grid tiles. Cells use `font-mono text-xs`; the name cell uses `font-sans text-sm`.
- Folders are listed first, with `—` in the Version and Size columns.

### 4.6 Context menu (right-click on an item)
- Uses the shadcn **ContextMenu**.
- Items: Open · Download APK · Copy link · Copy package name · separator · Properties.

### 4.7 Details pane
- When an app is selected:
  - Icon at 96px, `rounded-3xl`, with `shadow-lg`.
  - Name in `text-lg font-semibold` and the short description from the excerpt, clamped to 3 lines.
  - Below that, a key/value list in `text-sm`:
    - Labels in muted text, values in mono (`text-xs`).
    - Fields: Type, Version, Size, Package, Min Android, Updated, Downloads.
- Buttons:
  - Primary: **Download APK** (`Download` icon), full width.
  - Secondary: **Open** (shows the Properties view).

### 4.8 Status bar
- `h-8 border-t px-3 text-xs text-muted-foreground font-mono`, using flex with space between.
- Left side: `{n} items`, and when an app is selected, `· 1 item selected · 18.4 MB`.
- Right side: the selected app's min Android ("Android 8.0+"), or the tagline (Settings → General, else the WP tagline) when nothing is selected.

---

## 5. Single app page: "Properties" view (`/app/:slug`)

The page renders inside the same shell, with the sidebar still visible and the details pane hidden. Content is centred at `max-w-6xl` with `p-4 md:p-6`.

```
┌ Header card ──────────────────────────────────────────────────┐
│ [featured image banner — 21:9, max-h-64, gradient at bottom]   │
│ [icon 112] Moaning Bird            [⧉ Copy link] [⬇ Download v1.2.0 ▾]│
│            Games › Arcade · v1.2.0 · 18.4 MB · Android 8.0+    │
└────────────────────────────────────────────────────────────────┘
[ Overview | How to install | Downloads | Changelog | Comments ]   ← Tabs
┌ Tab content (1fr) ──────────────────┐ ┌ Properties (w-72) ────┐
│                                     │ │ General               │
│                                     │ │  Package  com.vince…  │
│                                     │ │  Version  1.2.0 (12)  │
│                                     │ │  Size     18.4 MB     │
│                                     │ │  Min SDK  26 (8.0)    │
│                                     │ │  Updated  Dec 8, 2026 │
│                                     │ │  Downloads 120        │
│                                     │ │ Integrity             │
│                                     │ │  SHA-256  3f9a…c21 ⧉  │
│                                     │ │ Source                │
│                                     │ │  GitHub ↗             │
│                                     │ │ [⚑ Report a problem]  │
└─────────────────────────────────────┘ └───────────────────────┘
```

- **Header**:
  - If a featured image exists, show it as a banner with `rounded-xl`, `aspect-[21/9] max-h-64` and a `from-background` gradient at the bottom. The 112px icon (`rounded-3xl shadow-lg ring-4 ring-background`) overlaps the banner's bottom-left by about 48px. Without a featured image, use a `bg-muted` banner with a subtle dot-grid pattern.
  - Meta line (mono, muted): the full folder path (`Games › Arcade`), version, size and min Android.
  - Primary CTA: the label from Settings → App page (default `Download v{version}`), plus the size in a muted mono span. A split-button chevron opens a DropdownMenu listing older versions.
  - Secondary: **Copy link**.
- **Tabs** (shadcn **Tabs**, synced to the URL hash `#overview`, `#install`, `#downloads`, `#changelog`, `#comments`; horizontally scrollable on mobile):
  1. **Overview**
     - Post content rendered with `prose dark:prose-invert`.
     - Feature chips from the `features` list (`rounded-full border px-3 py-1 text-xs`).
     - Screenshot gallery: a horizontal **Carousel** of phone-ratio images (`w-36 aspect-[9/19.5] rounded-xl border`). Clicking a screenshot opens a **Dialog** lightbox.
  2. **How to install**
     - An **Alert** at the top, with text from Settings → App page (default: "Installing APKs from outside the Play Store requires allowing your browser to install unknown apps.").
     - A numbered stepper from the app's `install_steps`: a number in a `bg-primary` circle, a title, a description, and an optional image.
     - If the app has no steps, use the default steps from Settings → App page.
  3. **Downloads**
     - A **Table** of all rows in `versions`, newest first.
     - Columns: Version, Date, Size, SHA-256 (`md+`, truncated + copy), and a Download button. Version notes appear on the Changelog tab.
     - The first row gets a `Latest` badge and a primary Download button; older rows get outline buttons.
     - The SHA-256 column is hidden when Settings → App page → Show SHA-256 is off.
  4. **Changelog**: the `changelog` field if it's filled in. Otherwise, the per-version notes grouped as `v1.2.0 · 2026-12-08` headings with bullet lists.
  5. **Comments**: shown only when comments are open on the app *and* Settings → App page → Show Comments tab is on. See §5.1.
- **Properties sidebar**: a Card (`rounded-xl border bg-card p-4 text-xs`) with section headings in `uppercase tracking-wider text-muted-foreground`. Copy buttons show a **Sonner** toast that says "Copied".
  - At the bottom: a ghost **Report a problem** button (`Flag`), shown when Settings → Contact form → "Report a problem" is on. See §5.2.
- Mobile:
  - The Properties sidebar moves below the tabs.
  - The Download CTA becomes a sticky bottom bar: `fixed inset-x-0 bottom-0 border-t bg-background/95 backdrop-blur p-3`.

### 5.1 Comments tab
- Lists approved comments (threaded to the WP "Discussion" depth). Each one shows the author name, a relative date and the text.
- The form under the list has Name, Email (both required when WP's "Comment author must fill out name and email" is on; skipped for logged-in users), Comment, the captcha (if ticked for Comments, §12) and Submit.
- After posting: a held comment shows "Your comment is awaiting moderation." An approved comment is added to the list.
- It posts to `apkx/v1/comments/{id}` (§11), never to `wp-comments-post.php`.

### 5.2 Contact form and "Report a problem"
- The same `ContactForm` component is used on the `/contact` page and inside the **Report a problem** Dialog.
- Fields: Name, Email, Topic (Select, options from Settings → Contact form), Message, a honeypot field (hidden), and the captcha (if ticked for the Contact form, §12).
- From Report a problem, the topic is preset to the "problem" topic from Settings, and the app is sent along with the message (hidden `app_id`). The dialog title is "Report a problem with Moaning Bird".
- On success, the form is replaced by the success message from Settings. On error, the error message shows above the Submit button and the form keeps its values.

---

## 6. Design tokens

Tailwind v4 with shadcn's v4 theming: full colour values in CSS variables, mapped to utilities with `@theme inline`. Base colour is **Zinc**, and the accent is a mint green that points to Android without copying its brand.

```css
@import "tailwindcss";
@custom-variant dark (&:is(.dark *));

:root {
  --background: hsl(0 0% 100%);
  --foreground: hsl(240 10% 4%);
  --card: hsl(0 0% 100%);
  --card-foreground: hsl(240 10% 4%);
  --popover: hsl(0 0% 100%);
  --popover-foreground: hsl(240 10% 4%);
  --primary: hsl(152 62% 30%);          /* mint green #1d7c50 — white text 5.2:1 */
  --primary-foreground: hsl(0 0% 100%);
  --secondary: hsl(240 5% 96%);
  --secondary-foreground: hsl(240 6% 10%);
  --muted: hsl(240 5% 96%);
  --muted-foreground: hsl(240 4% 46%);
  --accent: hsl(240 5% 94%);
  --accent-foreground: hsl(240 6% 10%);
  --destructive: hsl(0 72% 51%);
  --border: hsl(240 6% 90%);
  --input: hsl(240 6% 90%);
  --ring: hsl(152 62% 30%);
  /* explorer-specific */
  --pane: hsl(240 5% 98%);              /* sidebar / details bg */
  --folder: hsl(43 96% 56%);            /* folder icon fill (amber) */
}
.dark {
  --background: hsl(240 10% 5%);
  --foreground: hsl(0 0% 96%);
  --card: hsl(240 8% 8%);
  --card-foreground: hsl(0 0% 96%);
  --popover: hsl(240 8% 8%);
  --popover-foreground: hsl(0 0% 96%);
  --primary: hsl(152 58% 48%);          /* near-black text 8.6:1 */
  --primary-foreground: hsl(240 10% 4%);
  --secondary: hsl(240 4% 14%);
  --secondary-foreground: hsl(0 0% 96%);
  --muted: hsl(240 5% 12%);
  --muted-foreground: hsl(240 5% 62%);
  --accent: hsl(240 4% 14%);
  --accent-foreground: hsl(0 0% 96%);
  --destructive: hsl(0 70% 60%);
  --border: hsl(240 4% 16%);
  --input: hsl(240 4% 16%);
  --ring: hsl(152 58% 48%);
  --pane: hsl(240 8% 7%);
  --folder: hsl(43 90% 52%);
}

@theme inline {
  --color-background: var(--background);
  --color-foreground: var(--foreground);
  --color-card: var(--card);
  --color-card-foreground: var(--card-foreground);
  --color-popover: var(--popover);
  --color-popover-foreground: var(--popover-foreground);
  --color-primary: var(--primary);
  --color-primary-foreground: var(--primary-foreground);
  --color-secondary: var(--secondary);
  --color-secondary-foreground: var(--secondary-foreground);
  --color-muted: var(--muted);
  --color-muted-foreground: var(--muted-foreground);
  --color-accent: var(--accent);
  --color-accent-foreground: var(--accent-foreground);
  --color-destructive: var(--destructive);
  --color-border: var(--border);
  --color-input: var(--input);
  --color-ring: var(--ring);
  --color-pane: var(--pane);
  --color-folder: var(--folder);
  --font-sans: "Inter", system-ui, sans-serif;
  --font-mono: "JetBrains Mono", ui-monospace, monospace;
}
```

- Selection colours use opacity modifiers on primary (`bg-primary/10`, `border-primary/40`). There is no separate selection token.
- The radius scale is Tailwind's default (it isn't remapped), so `rounded-lg` = 8px, `rounded-xl` = 12px, `rounded-2xl` = 16px and `rounded-3xl` = 24px.
- **Fonts** (self-hosted `.woff2` in `assets/fonts/`, no Google Fonts request):
  - UI: `Inter` 400/500/600, falling back to `system-ui`.
  - Metadata, paths, versions, hashes and the status bar: `JetBrains Mono` 400/500.
  - The two critical weights are preloaded when Settings → Performance → Preload fonts is on.
- **Type scale**:
  - Body and UI: 14px (`text-sm`).
  - Pane headings: 11px uppercase with tracking.
  - App title: 24px (desktop) / 20px (mobile) at weight 600.
- **Spacing**: pane padding 16px; tile gap 8px; toolbar height 48px.
- **Radius**:
  - Tiles: 8px (`rounded-lg`).
  - Cards and banner: 12px (`rounded-xl`).
  - App icons: 16px (`rounded-2xl`, 64px icon) / 24px (`rounded-3xl`, 96px+ icon).
- **Shadows**: none on panes (borders only). Only the app icons in the details pane and Properties header get `shadow-lg`.
- **Motion**:
  - Hover and selection: 150ms.
  - Route change: the main pane fades and shifts 4px over 150ms.
  - Respect `prefers-reduced-motion`.
- **Default theme**: Theme Settings → General → **Default colour mode** (System, Light or Dark; default System, which follows the device). A visitor's own choice from the title-bar menu (System included) is saved in `localStorage` and wins over the site default. Dark mode should look like a native dark explorer.
- **Contrast**: every text/background pair is at least 4.5:1 (3:1 for large text and icons that carry meaning). Re-check if the tokens change.

---

## 7. shadcn/ui components to install

`button input textarea label select badge breadcrumb card table tabs dropdown-menu context-menu command dialog sheet drawer collapsible resizable scroll-area separator skeleton toggle-group tooltip carousel alert sonner`

Icons come from `lucide-react`: Folder, FolderOpen, ChevronRight, ChevronDown, ArrowLeft, ArrowRight, ArrowUp, Search, SearchX, LayoutGrid, List, Download, Copy, ExternalLink, Smartphone, ShieldCheck, Package, Star, Clock, Sun, Moon, Laptop, Menu, Monitor, FileText, Mail, Flag, MessageSquare.

GitHub link: lucide has deprecated its brand icons, so use a small inline SVG mark (or `Github` only while it still ships).

---

## 8. Keyboard

| Key | Action |
|---|---|
| ← → ↑ ↓ | Move selection (grid and list). In the grid, ↑/↓ move by the current column count |
| Enter | Open the selected item |
| Backspace / Alt+↑ | Go up one level |
| Alt+← / Alt+→ | Back / Forward |
| `/` or Ctrl/⌘+K | Open search |
| Shift+D | Download the selected app (Ctrl/⌘+D is left alone: it's the browser's bookmark shortcut) |
| Esc | Clear the selection / close the dialog |

- Shortcuts are ignored while focus is in an `input`, `textarea`, `select` or `contenteditable`, or while a dialog is open (except Esc).
- Semantics:
  - **Grid view**: `role="listbox"` (labelled by the folder name) with `role="option"` tiles and `aria-selected`. This fits a single-select set of tiles whose column count changes with the width.
  - **List view**: the table gets `role="grid"`, and rows carry `aria-selected`.
  - Both use roving tabindex: only the selected (or first) item is in the tab order.

---

## 9. States

- **Loading**: skeleton tiles in the same grid layout (icon square + 2 text lines), skeleton tree rows in the sidebar, and a skeleton header on the Properties view.
- **Empty folder**: a large outlined `FolderOpen` icon with the text "This folder is empty" and a secondary link "Go to This Device".
- **No search results**: a `SearchX` icon with the text "No apps match '{q}'".
- **Missing icon**: a generic APK tile (rounded square in `bg-muted` with the `Package` icon and `.apk` in mono). It's robot-free on purpose.
- **Download error**: a toast with a retry action.
- **Forms (contact, comments)**: the Submit button shows a spinner and is disabled while sending. Field errors show under each field. Captcha failure shows "The spam check failed. Please try again." Rate-limited: "Too many attempts. Please try again in a few minutes."
- **Comments**: none yet → "No comments yet. Be the first."; comments closed → the tab is hidden.

---

## 10. WordPress data model

Everything is registered by the theme. No plugins, no ACF.

### 10.1 Post type `apk_app` ("Apps")
- `public: true`, `show_in_rest: true`, `rest_base: apk_app`, `menu_icon: dashicons-smartphone`.
- Rewrite: slug `app`, `with_front: false`. `has_archive: false` (the SPA root lists the apps).
- Supports: title, editor (Overview text), excerpt (short description), thumbnail (the banner), comments, revisions.

### 10.2 Taxonomy `app_category` ("Folders")
- Hierarchical, `show_in_rest: true`, `show_admin_column: true`.
- Rewrite: slug **`folder`**, `hierarchical: true` (URLs like `/folder/games/arcade/`). It isn't `category`, because core post categories already use `/category/`.
- Uses the term description (shown in the details pane), plus term meta `apkx_folder_color` (hex). It's registered with `register_term_meta` and edited with a colour input on the term add/edit screens. Empty uses `--folder`.

### 10.3 App fields (post meta)
All the app's fields live in **one object meta, `_apkx_app`**. It's registered with `register_post_meta` (`single`, `type: object`, `show_in_rest: false`, `auth_callback`: `edit_post`) and defined as a schema section with `storage => 'meta'` in `config/fields.php` (§12). The same schema renders the meta box, sanitises the input and fills the defaults.

| Field | Type | Notes |
|---|---|---|
| `icon` | image | 512×512 PNG; empty shows the generic APK tile |
| `package` | text | `com.vincelayte.moaningbird` |
| `github_url` | url | Optional; shown under "Source" |
| `features` | list | One per line; shown as chips |
| `screenshots` | **gallery** (new type) | Attachment IDs in order; phone screenshots |
| `install_steps` | repeater: `title` text, `body` textarea, `image` image | Optional; empty uses Settings → App page defaults |
| `versions` | repeater: `version` text, `version_code` number, `date` **date** (new type), `file` **file** (new type, `.apk` only), `url` url (an https download URL, e.g. a GitHub release asset; used when `file` is empty), `min_sdk` select (21…35), `notes` textarea | **Row 1 is the latest version.** No top-level version fields exist, so there's only one source of truth |
| `changelog` | editor | If filled in, it wins over the per-version notes |

- **Min SDK** is stored as an int (`26`). `src/lib/format.js` turns it into "Android 8.0 (26)", "26 (8.0)" or "Android 8.0+" as each spot needs.
- **Computed, never typed in**: when an APK attachment is first used in a `versions` row, the theme stores its SHA-256 in attachment meta `_apkx_sha256` (computed once with `hash_file`). The size is read with `filesize( get_attached_file() )`. Neither is part of the form, so the meta box can't overwrite them.
- **Remote APKs** (`url` rows, `inc/RemoteApk.php`): nothing is stored on the site. When the app is saved, the theme looks each new URL up once and keeps the result in the app's post meta `_apkx_remote` (`md5(url) → { url, size, sha256, checked }`). For `github.com/{owner}/{repo}/releases/download/{tag}/{name}` (or `…/releases/latest/download/{name}`) it reads the asset's `size` and `digest` from the GitHub REST API. For other hosts it reads only the size, from `Content-Length` on a HEAD request. `/releases/latest/` URLs are looked up again on every save. Pages never make these requests.
- **`_apkx_downloads`** (int) is separate meta, so saving the meta box never resets it. It's registered with `register_post_meta` with `show_in_rest: false`, and only the download route (§11) changes it.
- **Uploads**:
  - `upload_mimes` adds `apk => application/vnd.android.package-archive` for users who can `edit_posts`.
  - An APK is a ZIP, so PHP's file-type check may report `application/zip` or `application/java-archive`. The `wp_check_filetype_and_ext` filter must accept those for the `.apk` extension, or the upload is refused.
  - Every `.apk` upload (Media Library or sideload) goes to `uploads/apk/` (an `upload_dir` filter, active only for that upload). The theme writes `uploads/apk/.htaccess` on activation, and again after an upload if it's missing (§11).

### 10.4 Adding an app (wp-admin walkthrough)
1. **Apps → Add New.** The app screen uses the **classic editor** (`use_block_editor_for_post_type`), so the App details box sits under a plain editor. The title is the app name ("Moaning Bird"). The editor is the Overview text, the excerpt is the short description in the details pane, and the featured image is the banner.
2. **Folders** box (right sidebar): tick one or more folders, the same way you tick categories on a post.
3. **App details** box (below the editor):
   - Icon, package name, GitHub URL, features and screenshots.
   - **Versions**: **Add version** puts a new row at the top. **Select APK** opens the Media Library, where you upload the `.apk`. Fill in the version, version code, date, min Android and notes. Row 1 is the latest; drag rows to reorder.
   - Install steps (optional) and changelog.
4. **Publish.** Size and SHA-256 come from the file, and downloads are counted by the theme.

To release an update, open the app, add a new row at the top of **Versions** with the new APK, and click Update. Older versions stay listed on the Downloads tab.

The meta box keeps the James Kellie `AppointmentMetaBox` save rules (a nonce, autosave/revision guards, an `edit_post` capability check, saved through `Sanitizer::section( 'app', … )`), but the form itself is React: `src/admin/appbox.jsx` renders the `app` schema with the same `fields.jsx` components as Theme Settings, and writes the values as JSON into a hidden `apkx_app_json` input on every change. There is no PHP `FieldRenderer`. Leaving the screen with unsaved changes asks for confirmation.

#### 10.4.1 Fetch From GitHub and Update from GitHub
- **Apps → Fetch From GitHub** (`inc/Admin/GitHubImport.php`, page slug `apkx_github_fetch`, not `apkx-…`, because `Menu::highlight()` claims those slugs). It's a PHP-rendered page driven by plain JS, `assets/js/github-import.js`, with no build step; its config is in `window.APKXGitHubImport`.
  - A textarea takes one repository per line: a URL, `owner/repo`, or any text with `(owner/repo)`. Lines are de-duplicated, and wildcards are flagged.
  - The script posts each repository in turn to **`POST apkx/v1/github/import`** `{ repo, folder }` (`inc/Rest/GitHubController.php`; `wp_rest` nonce; `edit_posts` + `upload_files`). One request per repo keeps each request short and lets the page show per-repo progress.
  - Responses: 201 with `{ id, title, edit, versions, screenshots, icon, rate }`. Errors map to 400 (URL), 403 (private), 404, 409 (already on the site, `data.edit`), 422 (no APK) and 429 (rate limit); anything else is 502. A 429 stops the queue.
  - A non-JSON reply or a 180 s client timeout (for example a proxy 504) is reported as "may still have finished". A rerun is safe because duplicates come back as 409.
  - **`GET apkx/v1/github/limits`** (GitHub `rate_limit`, which isn't counted) shows the remaining requests and warns before a list that needs more (4 per repo).
  - `GitHubImporter::import()` checks the remaining limit after the repo call and refuses (429) if fewer than 3 calls are left. The tree and README calls are optional and fail quietly, so running out mid-import would otherwise leave a half-empty draft.
- **Data sources** (`inc/GitHubImporter.php`, HTTP through `inc/GitHub.php`): one recursive Git Trees call lists the repo's files (without `build/`, `.git/` and similar), which drives everything below. Fastlane/F-Droid metadata (`fastlane/metadata/android/en-US`, `metadata/en-US`) gives the title, short and full description, `featureGraphic` and `phoneScreenshots`. Screenshots otherwise come from a `screenshots/`/`screens/` folder, ordered by where the README mentions them. The icon is the first match, in order: fastlane `icon.png`, `ic_launcher-playstore.png`, `mipmap-*/ic_launcher` (highest density first), or an image named `icon`/`logo`. It must be at least 96 px and roughly square (ratio 0.8–1.25). There is **no avatar fallback**: vector-only launcher icons leave the icon empty, so the generic tile shows; the README rendered by GitHub (relative URLs rewritten to raw/blob URLs, then `wp_kses_post`); `app/build.gradle(.kts)` regexes for `applicationId`/`namespace` and `minSdk`; topics as features.
- **Versions:** the newest 10 non-draft, non-pre-release releases with an `.apk` asset. The chosen asset goes into the row's `url` (`file` = 0). Its `size` and `digest` are written straight to `_apkx_remote` with `RemoteApk::remember()`, so no lookup is needed. Min SDK falls back to the `''` "Unknown" choice (the front end shows "—").
- **Repo link:** post meta `_apkx_github_repo` (lower-case `owner/repo`), set on import and sync. A second import of the same repo is refused; apps found by meta or by their `github_url` field count.
- **Update from GitHub:** a side meta box on apps whose `github_url` is a github.com repo, with a nonce link to `admin-post.php?action=apkx_github_sync`. `GitHubImporter::sync()` prepends releases whose cleaned version isn't in Versions yet and touches `post_modified`. Nothing else changes.
- **Cost:** 4 API calls per import (repo, releases, tree, readme) and 1 per sync. Raw files come from `raw.githubusercontent.com`, which isn't API-limited. `APKX_GITHUB_TOKEN` is sent when it's defined.

### 10.5 REST additions
`register_rest_field` on `apk_app` keeps the payload flat, so the SPA needs no extra calls:

```json
{
  "icon_url": "…/icon-512.png",
  "featured_image_url": "…",
  "version": "1.2.0",
  "version_code": 12,
  "package": "com.vincelayte.moaningbird",
  "min_sdk": 26,
  "size_bytes": 19293798,
  "size_human": "18.4 MB",
  "download_url": "/download/moaning-bird/",
  "sha256": "3f9a…",
  "download_count": 120,
  "categories": [{ "id": 3, "name": "Arcade", "slug": "arcade", "path": "games/arcade", "parent": 2 }],
  "versions": [{ "version": "1.2.0", "version_code": 12, "date": "2026-12-08", "min_sdk": 26, "size_bytes": 19293798, "sha256": "…", "notes": "…", "download_url": "/download/moaning-bird/1.2.0/" }],
  "screenshots": [{ "url": "…", "w": 1080, "h": 2340 }],
  "install_steps": [{ "title": "…", "body": "…", "image_url": "…" }],
  "features": ["Sound-controlled", "Offline"],
  "changelog_html": "…",
  "comments_open": true,
  "comment_count": 4
}
```

- The top-level `version`, `size_*`, `sha256`, `min_sdk` and `download_url` all come from `versions[0]`.
- **All apps are embedded in the boot JSON** (`apps` in `Boot::print_data()`, cached and flushed when an app or folder changes), so the SPA sorts, filters and counts on the client with no extra request. The same shape is also on `/wp/v2/apk_app` through `register_rest_field`. If the catalogue grows past a few hundred apps, move the list to a paged REST fetch.

---

## 11. Server routing and endpoints

### 11.1 Serving the SPA
- `index.php` is the only real template. It prints:
  - `wp_head()`
  - `<div id="apkx-root">`
  - the boot JSON (`APKX\Boot::print_data()`: `{ site, tree, menu, settings, route }`)
  - a `<noscript>` fallback: the app list as links, or on an app page the excerpt and a Download link.
- Page templates `templates/page-contact.php` and others only `include` `index.php`, as in James Kellie. `route.template` tells the SPA which one is active.
- **Rewrites**: `/app/…` and `/folder/…` come from the post type and taxonomy. The theme adds:
  - `^recent/?$` and `^popular/?$` → query var `apkx_view` (status 200)
  - `^search/?$` → `apkx_view=search`, mapping `q` to `s` (status 200, `noindex`)
  - `^download/([^/]+)(?:/([^/]+))?/?$` → the download handler
  - Flush the rewrite rules on theme switch.
- Any URL WordPress can't resolve keeps **HTTP 404** and gets `route.type = 404`.
- **SPA navigation** (copied from James Kellie `inc/Spa.php` + `src/lib/navigation.js`): the client fetches the real URL with header `X-APKX-Spa: 1`. The server returns `{ route, title, head, bodyClass }` as JSON instead of HTML, so redirects, 404s, titles and OG tags stay correct. The client syncs `<title>` and the meta tags from `head`.
- The boot JSON and the SPA JSON **never** contain captcha secrets, the SMTP password or Custom Code.

### 11.2 Downloads: `GET /download/:slug/[:version/]`
1. Find the app by slug. The version, if given, must match a `versions` row. Otherwise return 404. Never accept a file path, attachment ID or download URL from the request.
2. Count the download (`_apkx_downloads + 1`) only for a `GET` request that isn't from a bot (the user agent matches `bot|crawl|spider|preview`) and isn't from a user who can edit the app.
3. Send a `302` to the attachment URL (or, for a row without an uploaded file, the row's saved https `url`) with `Cache-Control: no-store` and `X-Robots-Tag: noindex`.

- The file headers are set by `uploads/apk/.htaccess` (written by the theme on activation, Apache):
  ```apache
  AddType application/vnd.android.package-archive .apk
  <FilesMatch "\.apk$">
    Header set Content-Disposition attachment
    Header set X-Content-Type-Options nosniff
  </FilesMatch>
  ```
  On nginx, the README documents the matching `types` and `add_header` lines.
- Download links in the SPA are plain `<a href>` with `rel="nofollow"`, and React Router doesn't intercept them.

### 11.3 REST routes (`apkx/v1`)

| Route | Method | Who | What |
|---|---|---|---|
| `tree` | GET | public | Folder tree with nested `children`, `count` (including subfolders), `path` and `color`. It's also in the boot JSON |
| `menu` | GET | public | The `primary` menu for the sidebar Pages section. It's also in the boot JSON |
| `contact` | POST | public | Contact form (§5.2): REST nonce, honeypot, minimum fill time (3s), captcha (if ticked), and two per-IP limits per 10 minutes (5 sent, 15 attempts). Fields are length-capped. It saves an `apkx_enquiry`, emails the recipients through `wp_mail` (Mail settings), and includes the app link when `app_id` is set |
| `comments/(?P<id>\d+)` | GET | public | Approved comments for an app, nested to the WP thread depth |
| `comments/(?P<id>\d+)` | POST | public | Nonce and captcha (if ticked), then `wp_handle_comment_submission()`. That keeps core moderation, the "comments open" check, flood control and the required name/email rules |
| `admin/…` | — | `manage_options` | Theme Settings (§12.4) |

**Nonces behind a page cache.** The boot JSON's `nonce` and `user` are baked into the page HTML. A shared page cache (nginx, Cloudflare "Cache Everything", a caching plugin) can serve that HTML to a different visitor, or long after the nonce's 12–24 hour life. A logged-in visitor then sends a logged-out nonce with their login cookie, and core answers "Cookie check failed". So the comment and contact calls first ask `APKX\Session` for the visitor's own `{ nonce, user }`. That's the admin-ajax action `apkx_session`, POST only and sent with no-cache headers, so no cache keeps it. It runs once per page load (`refreshSession()` in `src/lib/api.js`). The comment form shows `user` from it, not from the boot JSON. If a request still fails with `rest_cookie_invalid_nonce` or `apkx_bad_nonce`, the client refreshes and retries once. Both nonce checks run before the captcha is verified, so the retry reuses the same captcha token.

---

## 12. Theme Settings (wp-admin)

The settings work like the James Kellie (React) theme's Theme Settings: the same architecture, files and behaviour, renamed `APKX` / `apkx_` / `apkx/v1`. Port these files and adapt them:

| James Kellie file | Role in APK Explorer |
|---|---|
| `config/fields.php` + `config/defaults.php` | One schema per section that drives the admin UI, sanitising and defaults. Sections can have `groups` (titled cards with a dashicon and help text), `columns` (1 or 2), fields with `show_if: { key: value }`, and `storage => 'meta'` (used by the `app` section, §10.3) |
| `inc/Schema.php` | Loads the schema and defaults once per request; `option_name( $section )` → `apkx_{section}` |
| `inc/Settings.php` | `Settings::get( 'explorer.new_days' )` dot-path reader. Saved values are merged over the defaults with the same rules (toggles and numbers win when present, lists and repeaters win once the key exists, empty text falls back) |
| `inc/Admin/SettingsRegistry.php` | One `register_setting` per option section, with `sanitize_callback` → `Sanitizer::option()`. Also registers `_apkx_app` |
| `inc/Admin/Sanitizer.php` | Per-type sanitising. `code` fields save only for users with `unfiltered_html`; `password` fields keep the value as typed (only control characters are stripped). Add the new types `file` (attachment ID that must be an `.apk`), `gallery` (list of image IDs), `date` (`Y-m-d`) and `color` (hex) |
| `inc/Admin/AppMetaBox.php` + `src/admin/appbox.jsx` | The App details meta box: the `app` section rendered by the same React field components |
| `inc/Admin/Menu.php` | The menu, the hidden section pages and `config()` → `window.APKXSettings` |
| `inc/Admin/ImportExport.php` | Settings export/import (JSON) |
| `inc/Rest/SettingsController.php` | Admin REST routes (§12.4). The live-preview routes are dropped |
| `src/admin/AdminApp.jsx`, `fields.jsx`, `api.js`, `admin.css` | The React admin app. Same layout, restyled with the §6 tokens; Tailwind with the `tw:` prefix so it doesn't clash with wp-admin CSS. No live preview |

### 12.1 Menu and layout
- A top-level menu **"APK Explorer"** (`manage_options`, `dashicons-admin-customizer`). The submenu shows only **Theme Settings** (General) and **Enquiries** (last). Every other section is a hidden page (`admin.php?page=apkx-{section}`), so it still loads, reloads and works with back/forward, and the menu stays highlighted (`Menu::highlight()`).
- The screen layout follows the James Kellie screenshot (`docs/screenshots/theme-settings.png`):
  - **Header band**: logo, "APK Explorer — Theme settings", "by Vincent Layte" (linked), an **Enquiries** button with an unread count, and **View site ↗**.
  - **Left sidebar**: the section list in groups (below), each with a dashicon.
  - **Main column**: the section title, a description and the fields (grouped cards where the section defines `groups`).
  - **Sticky bottom bar**: "{Section}: all changes saved / unsaved changes", **Reset to defaults** and **Save changes**. Leaving with unsaved changes asks for confirmation.
  - **Status panel** (General screen): PHP version, object cache, assets (Built / Vite dev server / Missing), and the JS and CSS bundle sizes.
  - **Import / Export** (General screen): export downloads `apkx-settings-{date}.json`; import accepts files up to 1 MB. A warning says export files contain the captcha secret keys and the SMTP password.

### 12.2 Sections

Sidebar groups. More theme options are added later as new sections or fields in `config/fields.php`; no new PHP is needed for a new section.

**Site**

| Section | Fields (default) |
|---|---|
| **General** | *Brand*: Logo (image; empty = coded `APK` glyph), Title-bar subtitle ("Android apps by Vince"), GitHub URL (empty hides the button), Show window dots (on). *Status bar*: Tagline (empty = WP tagline). *SEO & sharing*: Home description, Home share image (1200×630). Both are used only when no SEO plugin (Yoast, Rank Math) is active. *Misc*: room for small extras |
| **Explorer** | Default view (Grid / List; phones always start in List), Default sort (Name / Date modified / Size / Downloads; "Date modified") and direction ("Desc"), "NEW" badge days (14; 0 = off), Quick access count (6; 0 hides the strip), Default folder colour (empty = `--folder`) |
| **App page** | Download button label ("Download v{version}"), Install alert text, Default install steps (repeater: title, body; the four standard sideload steps), Show SHA-256 (on), Show Comments tab (on) |
| **Contact form** | Enquiry recipient(s) (comma-separated; empty = admin email), Intro text, Topics (list: "General question", "Problem with an app", "Feature request"), "Report a problem" topic ("Problem with an app"), Show "Report a problem" on app pages (on), Success message, Error message |

**Advanced**

| Section | Fields (default) |
|---|---|
| **Performance** | Two columns of grouped cards, ported from James Kellie. *WordPress clean-up*: Disable emojis (on), Disable oEmbed / wp-embed (on), Remove block library CSS (on), Remove jQuery on the front end (on; skipped automatically when an enqueued script needs it), Disable Dashicons for visitors (on), Clean `<head>` (on), Disable XML-RPC (on), Keep RSS feed links (on). *Speed & loading*: Minify HTML (on), Preload critical fonts (on), Preconnect origins (list; empty), Delay Custom Code footer scripts until interaction (off). *Navigation*: Prefetch app data on hover (on). *Heartbeat*: Heartbeat on the front end (off), Admin interval in seconds (60; 15–120). James Kellie's "SPA navigation" and "Lazy-load Calendly" are dropped: this theme is always a SPA and has no Calendly |
| **Captcha** | Provider (Off / Cloudflare Turnstile / Google reCAPTCHA), Turnstile site key + secret key (shown for Turnstile), reCAPTCHA version (Invisible v3 / Checkbox v2) + site key + secret key (shown for reCAPTCHA). The same provider and keys apply to every form. *Protect these forms*: one enable/disable tick each for **Login**, **Register**, **Lost password**, **Comments** and **Contact form**. An unticked form shows no captcha |
| **Mail** | Send email with (PHP mail / SMTP), From email, From name, SMTP host, port (587), encryption (TLS / SSL / None), username, password (SMTP fields shown only for SMTP), plus a **Send test email** button (defaults to your own address). Constants `APKX_SMTP_HOST`, `APKX_SMTP_PORT`, `APKX_SMTP_SECURE`, `APKX_SMTP_USER`, `APKX_SMTP_PASS`, `APKX_MAIL_FROM` and `APKX_MAIL_FROM_NAME` in `wp-config.php` override the saved values, and the screen says so when one is set |
| **Custom Code** | Head, After `<body>`, Footer (code editor fields). Only users with `unfiltered_html` can change them; others see them read-only |

**Enquiries**: the private post type `apkx_enquiry` sits in the same menu. Every capability maps to `manage_options` (administrators only), because enquiries hold personal data. It has a list with topic and app filters and a read-only view screen (port James Kellie `inc/Enquiries.php`, `EnquiryList.php`, `EnquiryView.php`).

### 12.3 How the Advanced sections work
- **Performance** (`inc/Performance.php`, `inc/Minify.php`): runs on `init`, touches only the front end (except the admin heartbeat interval and the admin emoji script), and is a straight port of the James Kellie class.
- **Captcha** (`inc/Captcha.php`, `inc/LoginCaptcha.php`, `src/lib/captcha.js`):
  - `Captcha::provider()` returns `none` unless the provider has both keys, or when `APKX_CAPTCHA_DISABLED` is defined in `wp-config.php` (the emergency kill switch).
  - `Captcha::enabled_for( $form )` combines the provider with that form's tick.
  - **Login / Register / Lost password** (ticks): the widget prints on `login_form`, `register_form` and `lostpassword_form`. The token is verified in the `authenticate` filter (priority 30), `registration_errors` and `lostpassword_post`. Failures show one generic error.
  - **Comments / Contact form** (ticks): the SPA loads the widget the first time the form gets focus (`useCaptcha`). The endpoints in §11.3 call `Captcha::verify()` before anything else.
  - The browser only ever receives `{ provider, siteKey, version, forms }`, never a secret.
- **Mail** (`inc/Mail.php`): `phpmailer_init` switches to SMTP when selected and a host is set; `wp_mail_from` / `wp_mail_from_name` set the sender (From email → the SMTP username if it's an email → the WP default; From name → the site title). `wp_mail_failed` keeps the last error for the test-email message. This covers all WordPress mail, not only the contact form.
- **Custom Code** (`inc/CustomCode.php`): prints on `wp_head` (priority 99), `wp_body_open` (priority 1) and `wp_footer` (priority 99). When Performance → Delay Custom Code is on, footer `<script>` tags are made inert and run on the first scroll, click or keydown, or after 5 seconds. JSON-LD and other non-JS script types run as normal.

### 12.4 Admin REST routes (`apkx/v1/admin/…`, all `manage_options`, cookie auth + `X-WP-Nonce`)

| Route | Method | What |
|---|---|---|
| `settings/{section}` | GET | The section's values merged with defaults, plus image previews |
| `settings/{section}` | POST | Save through `update_option`, so the registered sanitiser runs |
| `settings/{section}/reset` | POST | Write the section's defaults back |
| `mail/test` | POST | Send a test email with the saved Mail settings |
| `export` | GET | All option sections as JSON |
| `import` | POST | Import an export file (≤1 MB, validated against the schema) |

Security rules (kept from James Kellie): a capability check on every write, the REST nonce on every admin request, sanitising through the schema, and secrets kept out of the boot JSON, SPA JSON and page HTML.

---

## 13. Theme scaffold, SEO and rules

### 13.1 Files
```
apkexplorer/
  style.css  functions.php  index.php  README.md  DESIGN.md  apk-explorer-mockup.html
  templates/page-contact.php           # includes index.php
  config/fields.php  config/defaults.php
  inc/
    Theme.php  Boot.php  Spa.php  Assets.php  Schema.php  Settings.php
    PostTypes.php  AppData.php  Routes.php  Download.php  Seo.php
    Performance.php  Minify.php  Captcha.php  LoginCaptcha.php  Mail.php  CustomCode.php
    Enquiries.php  SecurityHeaders.php  Updater.php
    Admin/  Menu.php  SettingsRegistry.php  Sanitizer.php
            AppMetaBox.php  TermColor.php  ImportExport.php  EnquiryList.php  EnquiryView.php
    Rest/   SettingsController.php  ContactController.php  CommentsController.php  TreeController.php
  src/      (front end, §14)  src/admin/ (Theme Settings app + appbox.jsx)
  assets/fonts/                         # Inter + JetBrains Mono woff2
```

### 13.2 Build
- Vite has four entries: the front end `src/main.jsx`, the admin `src/admin/main.jsx`, the meta box `src/admin/appbox.jsx` and the shared admin stylesheet `src/admin/admin.css`. The output goes to `dist/` with `manifest.json`.
- `inc/Assets.php` (ported) reads the manifest. While `npm run dev` runs, it writes a `hot` file, and PHP enqueues from the Vite dev server (HMR) instead.
- Fonts are copied from `@fontsource/inter` and `@fontsource/jetbrains-mono` into `assets/fonts/` by a small script (as James Kellie's `scripts/copy-fonts.js` does).
- Scripts: `npm run dev`, `npm run build`, `npm run fonts`, `npm run version:patch|minor|major`, `npm run bundle`, `npm run release` (as in James Kellie).
- **Versioning and updates (ported from James Kellie):** the version lives in `style.css`, `APKX_VERSION` and `package.json`, and `scripts/version.js` bumps all three. `scripts/bundle.js` makes `releases/apkexplorer-vX.Y.Z.zip` (runtime files only). `scripts/release.js` publishes it as a GitHub release. `inc/Updater.php` answers `update_themes_github.com` for `Update URI: https://github.com/slightgrey/apkexplorer`, so sites update from **Dashboard → Updates**.
- `scripts/sample-content.php` adds or removes (`--remove`) demo folders and apps. It's a dev tool and isn't in the release zip. PHP linting: `phpcs` with WPCS, using `phpcs.xml.dist`.

### 13.3 SEO
- `inc/Seo.php` prints the title, description, canonical, Open Graph and Twitter tags for each route, but only when no SEO plugin is active. On an app page, the share image is the featured image, then the icon.
- App pages also print `SoftwareApplication` JSON-LD: name, `operatingSystem` ("Android 8.0+"), `applicationCategory`, `softwareVersion`, `fileSize`, `downloadUrl`, `image` and `datePublished` / `dateModified`.
- `/search` sends `noindex`. Download URLs send `X-Robots-Tag: noindex`.
- Security headers (`X-Frame-Options: SAMEORIGIN`, `nosniff`, `Referrer-Policy`) are ported from James Kellie `inc/SecurityHeaders.php`.

### 13.4 Rules
- PHP 8.1+, namespace `APKX\`, WordPress Coding Standards: escape output, sanitise input, and check capabilities on every write.
- React 19, Tailwind v4, shadcn/ui on the front end. (React 19 because the current shadcn/ui components no longer use `forwardRef`, which breaks nested `asChild` refs on React 18.) The admin app uses Tailwind with the `tw:` prefix and its own small components (as in James Kellie), not shadcn, so wp-admin styles don't clash.
- **No plugins, no ACF, no jQuery on the front end.**
- Tailwind class scanning: keep utility classes as whole words in string literals (`'a b' + (x ? ' c' : '')`). Never build them from template fragments.
- Schema changes go in `config/fields.php`, with defaults in `config/defaults.php`.

---

## 14. Suggested front-end structure

```
src/
  main.jsx  App.jsx           # providers, shell, resizable desktop panes
  lib/api.js                 # fetch client + the endpoints above
      data.jsx               # DataProvider: apps, folders, lookups, URLs
      format.js              # bytes, dates, sdk → Android name
      navigation.js          # SPA fetch with X-APKX-Spa + head sync
      captcha.js             # useCaptcha (Turnstile / reCAPTCHA)
      crumbs.js              # breadcrumbs, parent folder, address-bar path
  hooks/useRoute.jsx useExplorer.jsx useKeyboardNav.js useViewPrefs.js useHistoryStack.js
        useTheme.jsx useMedia.js useLocalStorage.js
  components/
    shell/TitleBar.jsx Toolbar.jsx AddressBar.jsx Sidebar.jsx FolderTree.jsx AppSummary.jsx
          DetailsPane.jsx PreviewDrawer.jsx StatusBar.jsx SearchCommand.jsx MobileNav.jsx
    explorer/ItemGrid.jsx ItemList.jsx ItemContextMenu.jsx AppIcon.jsx FolderIcon.jsx
             EmptyState.jsx Skeletons.jsx
    app/AppHeader.jsx PropertiesCard.jsx Overview.jsx InstallSteps.jsx VersionsTable.jsx
        Changelog.jsx CommentsTab.jsx ReportProblemDialog.jsx
    forms/ContactForm.jsx CommentForm.jsx FormBits.jsx
    ui/                      # shadcn
  pages/Explorer.jsx (/, /folder/*, /recent, /popular, /search)  AppProperties.jsx  WpPage.jsx (incl. Contact)  NotFound.jsx
  admin/main.jsx AdminApp.jsx fields.jsx api.js admin.css appbox.jsx useSortable.js
```
