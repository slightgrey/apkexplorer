# APK Explorer

A WordPress theme for publishing Android apps (APKs), laid out like a desktop file explorer. Folders are app categories, each app opens a "Properties" view with tabs, and the whole front end is a React single-page app.

![APK Explorer: the explorer view in dark mode](docs/screenshots/explorer-dark.png)

| Light mode | App page |
|---|---|
| ![The explorer in light mode](docs/screenshots/explorer-light.png) | ![An app page with banner, tabs and properties](docs/screenshots/app-page-dark.png) |
| **Downloads tab** | **Details pane** |
| ![Every version with size and SHA-256](docs/screenshots/app-downloads-light.png) | ![A selected app in the details pane](docs/screenshots/folder-details-dark.png) |

<p align="center">
  <img src="docs/screenshots/mobile-explorer.png" alt="The explorer on a phone" width="260">
  &nbsp;
  <img src="docs/screenshots/mobile-app.png" alt="An app page on a phone" width="260">
</p>

The colour mode follows the visitor's device (System) until they pick Light or Dark from the title bar. You can change the site default under **Theme Settings → General → Default colour mode**.

*Screenshots show the [sample content](#sample-content).*

## Install

1. Download `apkexplorer-vX.Y.Z.zip` from the [latest release](https://github.com/slightgrey/apkexplorer/releases/latest) and upload it under **Appearance → Themes → Add New → Upload Theme**. (Not GitHub's green "Code → Download ZIP": that's the source without the built `dist/` folder.)
2. Activate it under **Appearance → Themes**. Activating it:
   - registers the **Apps** post type and the **Folders** taxonomy;
   - creates `wp-content/uploads/apk/` with an `.htaccess` that serves APKs as downloads;
   - flushes the rewrite rules.
3. Set **Settings → Permalinks** to anything other than "Plain". The explorer URLs (`/folder/…`, `/app/…`, `/download/…`, `/search/`) need pretty permalinks.
4. Open **APK Explorer → Theme Settings** to set the logo, GitHub link, explorer defaults, contact form, captcha and mail.

Installing from a git clone instead? Run `npm install && npm run build` first, because `dist/` isn't in the repository.

## Updates

The theme updates itself from this repository's GitHub releases, like a WordPress.org theme. `style.css` declares `Update URI: https://github.com/slightgrey/apkexplorer`. When a newer release is published, it shows under **Dashboard → Updates** and **Appearance → Themes** within about 12 hours, or straight away after **Check again**. **Update now** installs the release zip.

Optional `wp-config.php` constants:

| Constant | Effect |
|---|---|
| `APKX_UPDATER_DISABLED` | `true` turns update checks off |
| `APKX_UPDATER_REPO` | `owner/repo` to take releases from (default `slightgrey/apkexplorer`), e.g. for a fork |
| `APKX_GITHUB_TOKEN` | A GitHub token for the API call, for a higher rate limit or a private fork |

## Sample content

To see the theme working before you add real apps, load the sample content. It makes 12 fictional apps in 6 folders, with generated icons, screenshots and banners, placeholder `.apk` files (not installable), a few comments and a Contact page:

```bash
php scripts/sample-content.php --url=https://your-site.test           # add
php scripts/sample-content.php --url=https://your-site.test --remove  # remove it all again
```

Run it from the theme folder of a git clone, because the release zip doesn't include `scripts/`. Everything it makes is marked, and `--remove` deletes only those items. Use `--wp=/path/to/wordpress` if the theme isn't in that site's `wp-content/themes/`.

## Adding an app

1. **Apps → Add New.** The title is the app name, the editor is the Overview text, the excerpt is the short description, and the featured image is the banner.
2. **Folders** box: tick one or more folders.
3. **App details** box (under the editor): icon, package name, GitHub URL, features and screenshots.
   - **Versions:** **Add version** adds a row at the top. **Select APK** opens the Media Library, where you upload the `.apk`. Row 1 is always the latest version.
   - Install steps (optional; empty uses the defaults from Theme Settings → App page) and changelog.
4. **Publish.** File size and SHA-256 are read from the APK, and the theme counts downloads.

To release an update, add a new row at the top of **Versions** with the new APK and click **Update**. Older versions stay on the app's Downloads tab.

Folder colours are set on **Apps → Folders** (add or edit a folder → **Folder colour**).

## Downloads

- Download links look like `/download/{app}/` (latest) or `/download/{app}/{version}/`. They redirect to the file in `uploads/apk/` and count one download per real GET request. Bots, HEAD requests and editors aren't counted.
- **Apache / LiteSpeed:** the theme writes `uploads/apk/.htaccess`, so nothing else is needed:

  ```apache
  AddType application/vnd.android.package-archive .apk
  <IfModule mod_headers.c>
    <FilesMatch "\.apk$">
      Header set Content-Disposition attachment
      Header set X-Content-Type-Options nosniff
    </FilesMatch>
  </IfModule>
  ```

- **nginx** ignores `.htaccess`. Add this to the server block:

  ```nginx
  location ~* ^/wp-content/uploads/apk/.+\.apk$ {
      types { application/vnd.android.package-archive apk; }
      add_header Content-Disposition "attachment" always;
      add_header X-Content-Type-Options "nosniff" always;
  }
  ```

  The PHP-FPM rules you already use for WordPress stay the same.

## wp-config.php constants (optional)

| Constant | Effect |
|---|---|
| `APKX_SMTP_HOST`, `APKX_SMTP_PORT`, `APKX_SMTP_SECURE`, `APKX_SMTP_USER`, `APKX_SMTP_PASS` | Override the SMTP settings in Theme Settings → Mail, so the password doesn't have to be stored in the database |
| `APKX_MAIL_FROM`, `APKX_MAIL_FROM_NAME` | Override the From address and name |
| `APKX_CAPTCHA_DISABLED` | `true` turns every captcha off (e.g. when the provider is down and you're locked out of wp-login) |

## Settings export

**Export / Import settings** (in Theme Settings) saves every section as JSON. The export includes the captcha secret keys and the SMTP password, so keep exported files private and don't commit them to a repository.

## Development

Needs Node 20+.

```bash
npm install
npm run fonts   # copy Inter + JetBrains Mono into assets/fonts/ (already committed)
npm run dev     # Vite dev server with HMR; PHP loads assets from it while it runs
npm run build   # production build into dist/
```

### Versioning and releases

The version lives in `style.css` (the source of truth), `APKX_VERSION` in `functions.php` and `package.json`. The scripts keep them in step:

```bash
npm run version:patch   # 1.0.0 → 1.0.1 (also version:minor, version:major)
npm run bundle          # clean build + releases/apkexplorer-vX.Y.Z.zip (gitignored)
git commit -am "chore: release vX.Y.Z" && git push
npm run release         # GitHub release vX.Y.Z with the zip attached (needs the gh CLI)
```

- `bundle` refuses to run while the Vite dev server is running, or when the three version numbers differ. The zip holds only what a live site needs: `inc/`, `config/`, `templates/`, `assets/`, `dist/`, the root PHP files, `style.css`, `screenshot.png`, `README.md` and `LICENSE`.
- `release` refuses to run if there are uncommitted changes, if `HEAD` isn't pushed, or if the tag already exists. Sites pick the release up through the updater above.

### Notes

- While `npm run dev` runs, Vite writes a `hot` file and the theme loads assets from the dev server. Stop it (the file is removed) to go back to `dist/`.
- PHP coding standards: `phpcs` with WordPress Coding Standards, using `phpcs.xml.dist`.
- Stack: React 19, React Router 7, Vite 6, Tailwind CSS v4, shadcn/ui, lucide-react. The wp-admin app uses Tailwind with the `tw:` prefix so it doesn't clash with wp-admin styles.
- Settings are schema-driven: add a field or a whole section in `config/fields.php`, with its default in `config/defaults.php`. The admin UI, sanitising and defaults follow from it with no new PHP.

## Credits

Theme by [Vincent Layte](https://vincelayte.me/). Fonts: Inter (Rasmus Andersson) and JetBrains Mono (JetBrains), both under the SIL Open Font License.
