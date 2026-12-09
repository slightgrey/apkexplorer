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
| `APKX_GITHUB_TOKEN` | A GitHub token for the API calls (theme updates, Fetch From GitHub, release size/SHA-256 lookups), for a higher rate limit or a private fork. A fine-grained token with read-only access to public repositories is enough |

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
   - **Versions:** **Add version** adds a row at the top. Row 1 is always the latest version. Each row gets its APK in one of two ways:
     - **Select APK** opens the Media Library, where you upload the `.apk`, or
     - **Or download URL** takes a link to an APK hosted somewhere else, usually a GitHub release asset. Nothing is stored on your site. See [Hosting APKs on GitHub releases](#hosting-apks-on-github-releases).
   - Install steps (optional; empty uses the defaults from Theme Settings → App page) and changelog.
4. **Publish.** The theme reads the file size and SHA-256 (from the uploaded APK, or from GitHub for a release URL) and counts downloads.

To release an update, add a new row at the top of **Versions** with the new APK or download URL and click **Update**. Older versions stay on the app's Downloads tab.

Folder colours are set on **Apps → Folders** (add or edit a folder → **Folder colour**).

### Fetch an app from GitHub

**Apps → Fetch From GitHub** creates apps from public GitHub repositories, including other people's, in batches. Each app is imported in its own background (AJAX) request, so a long list doesn't time out the page.

**Batch import, step by step:**

1. **Paste the list** into **GitHub repositories**, one repository per line. Each line can be:
   - a URL: `https://github.com/TeamNewPipe/NewPipe` (extra path such as `/releases` is fine)
   - `owner/repo`: `beemdevelopment/Aegis`
   - any line with `(owner/repo)` in it: `Seal: video downloader (JunkFood02/Seal)`. So a list copied from a README or a chat works as it is; headings, blank lines and other text are ignored.

   As you type, the page shows how many repositories it found. Duplicates (in any letter case) are dropped. Wildcards like `FossifyOrg/*` are flagged and skipped, because they aren't one repository: add each repository of such a project as its own line.
2. **Pick a folder.** Every app in the list goes into it, so import each category as its own list (or pick **— No folder —** and sort them later).
3. **Click Fetch and create drafts** and confirm. If the list needs more GitHub requests than are left this hour, the confirmation says so first (see the rate limit below).
4. **Keep the tab open** while it runs. The repositories are imported one at a time, with a progress bar ("3 of 24") and a status for each:
   - **Draft created**, with an **Edit** link and the number of versions and screenshots (and "no icon image in the repo" when none was found);
   - **Already on the site**, with a link to that app;
   - **Failed**, with the reason (for example, no release has an `.apk`, or the repository is private or doesn't exist). The list carries on with the next one;
   - **Not started**, for the rest of the list after you stop it or the rate limit is reached.

   **Stop after this one** finishes the repository being imported, then stops. Leaving the page during an import asks first. At the end, a summary shows how many were created, already on the site and failed.
5. **Review the drafts** under **Apps** (filter by **Drafts**). Check the title, description, icon and screenshots, fill in anything left empty (often the package name), then click **Publish**.
6. **Run the same list again** whenever you like: after a rate-limit stop, after a failure you've fixed, or to pick up new apps added to the list. Apps that are already on the site are skipped, so nothing is duplicated.

An import usually takes 10–60 seconds, depending on how many images the repository has. The page waits up to 3 minutes for each one. If the server doesn't answer in time, the row says it may still have finished: check **Apps**, then run the list again. The server must allow each request enough time: the importer raises PHP's time limit to at least 120 seconds when it can (it never lowers a higher one), and the web server's timeout (for example nginx `fastcgi_read_timeout`) should be at least as long.

| App field | Comes from |
|---|---|
| Title, short description | Fastlane / F-Droid metadata (`fastlane/metadata/android/en-US/title.txt`, `short_description.txt`), else the repository name and description |
| Overview | The README as GitHub renders it (relative links and images point back to GitHub), else fastlane `full_description.txt` |
| Icon | Fastlane `images/icon.png`, else Android Studio's `ic_launcher-playstore.png`, else the largest `mipmap-*/ic_launcher` PNG/WebP, else an image named `icon` or `logo`. It must be roughly square and at least 96 px. Apps whose launcher icon is only a vector drawing (XML) have no usable image, so the icon stays empty and the generic APK tile shows until you upload one |
| Banner, screenshots | Fastlane `images/featureGraphic.png`; up to 8 screenshots from fastlane `images/phoneScreenshots/`, else from a `screenshots/` (or `screens/`) folder, in the order the README shows them |
| Package, Min Android | `applicationId` and `minSdk` in `app/build.gradle(.kts)` when they're written as plain values; otherwise empty or "Unknown" |
| Features | The repository topics, without generic ones such as `android` or `kotlin` |
| Versions | The newest 10 releases that have an `.apk` attached (drafts and pre-releases skipped), with their notes, date, size and SHA-256 |

- Versions use download URLs, so APKs are never stored on your site. When a release has several APKs, the theme picks a `universal` build, then one without a CPU type in its name, then `arm64`, then the largest.
- Images (icon, banner, screenshots) are copied into the Media Library.
- A repository that is already on the site is refused, with a link to that app.

**Update from GitHub:** every app with a GitHub URL gets a **GitHub** box beside the editor. **Update from GitHub** adds any new releases (from the newest 10) to the top of Versions and changes nothing else, so your edits to the text, images and folders stay. Save your edits before you click it.

GitHub allows 60 API requests an hour without a token (per server IP, shared with anything else on it). An import uses 4 and an update uses 1, so about 15 imports an hour. The page shows how many requests are left, warns before a list that won't fit, and stops cleanly when the limit is reached: an app is never half-imported. Run the same list again after the reset time shown. Define `APKX_GITHUB_TOKEN` (see [Updates](#updates)) for 5,000 an hour.

When you republish someone else's app, follow the project's license and keep the GitHub link, which shows as the app's source.

## Downloads

- Download links look like `/download/{app}/` (latest) or `/download/{app}/{version}/`. They count one download per real GET request, then redirect to the uploaded file in `uploads/apk/` or to the version's download URL. Bots, HEAD requests and logged-in users who can edit the app aren't counted, so test counting in a private window.
- The server rules below are only needed for **uploaded** APKs. Downloads from GitHub get their headers from GitHub.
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

### Hosting APKs on GitHub releases

APK uploads fill up the server's storage as you add apps and versions. Instead, attach each APK to a GitHub release of the app's repository and link to it. Visitors still use your `/download/…` links, so downloads are still counted. The file itself comes from GitHub.

**Add a version:**

1. In the app's repository, create a release (for example tag `v1.2.0`) and attach the `.apk` as a release asset.
2. Copy the asset's link from the release page. It looks like:
   `https://github.com/{owner}/{repo}/releases/download/v1.2.0/MyApp-1.2.0.apk`
3. In the app, click **Add version**, fill in the version details, paste the link into **Or download URL**, leave **Select APK** empty, and click **Update**.

When you click **Update**, the theme looks the link up once in the GitHub API and saves the asset's size and SHA-256 (GitHub's `digest`). Nothing is downloaded, and pages never call GitHub.

**Good to know:**

- If a row has both an uploaded APK and a URL, the uploaded APK is used. To switch a row to GitHub, remove its APK.
- The URL must be `https`. Any other host works too, but the theme only reads the size, from the `Content-Length` header, and the SHA-256 shows "—".
- A `…/releases/latest/download/{file}` link always points to the newest release, so it's looked up again every time you save the app. Links to a specific tag are looked up once.
- The repository must be public. GitHub doesn't serve release assets from private repositories to visitors.
- The lookup uses GitHub's API without a token, which allows 60 requests an hour from your server's IP. Each new link is one request when you save, which is plenty for normal use.
- If you delete a release on GitHub, its download link on your site breaks.

**Move existing apps off uploads:** for each version, upload the same APK to a GitHub release, paste the asset link into **Or download URL**, remove the APK from the row and click **Update**. Check that the size and SHA-256 on the Downloads tab haven't changed. Then delete the APK from the Media Library to free the space. Download counts are kept, because they're stored on the app.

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
