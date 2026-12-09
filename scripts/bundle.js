// Builds the assets and packages the theme for upload: releases/apkexplorer-vX.Y.Z.zip
//   npm run bundle
// The zip holds only what the live site needs; src/, node_modules/, scripts/ (incl. the
// sample content tool), the mockup and the design notes stay out.
import archiver from 'archiver';
import { execSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');

// Version from style.css (source of truth).
const styleFile = fs.readFileSync(path.join(ROOT, 'style.css'), 'utf8');
const versionMatch = styleFile.match(/^Version:\s+(.+)$/m);
const version = versionMatch ? versionMatch[1].trim() : '0.0.0';

// Folder name inside the zip: must be "apkexplorer", the Vite `base` in vite.config.js
// (/wp-content/themes/apkexplorer/dist/) points there, and the updater matches it.
const THEME_DIR = 'apkexplorer';
const zipName = `${THEME_DIR}-v${version}.zip`;
// Zips go in releases/ (gitignored), not the theme root.
const RELEASES_DIR = path.join(ROOT, 'releases');
const zipPath = path.join(RELEASES_DIR, zipName);

console.log(`\n📦 Bundling APK Explorer v${version}...\n`);

// 1. Refuse to bundle while the dev server runs: `hot` makes PHP load assets from localhost.
if (fs.existsSync(path.join(ROOT, 'hot'))) {
  console.error('  ✖ Found "hot" file. Stop "npm run dev" (or delete hot) before bundling.');
  process.exit(1);
}

// 2. The version must agree everywhere (npm run version:* keeps them in step).
const php = fs.readFileSync(path.join(ROOT, 'functions.php'), 'utf8');
const phpVersion = (php.match(/define\(\s*'APKX_VERSION',\s*'([^']+)'/) || [])[1];
const pkgVersion = JSON.parse(fs.readFileSync(path.join(ROOT, 'package.json'), 'utf8')).version;
if (phpVersion !== version || pkgVersion !== version) {
  console.error(`  ✖ Version mismatch: style.css ${version}, APKX_VERSION ${phpVersion}, package.json ${pkgVersion}.`);
  console.error('    Use "npm run version:patch|minor|major" to change the version.');
  process.exit(1);
}

// 3. Build assets (fresh, so no stale hashed files from earlier builds end up in the zip).
console.log('  → Building assets...');
fs.rmSync(path.join(ROOT, 'dist'), { recursive: true, force: true });
execSync('npm run build', { cwd: ROOT, stdio: 'inherit' });

// 4. Verify dist was produced.
if (!fs.existsSync(path.join(ROOT, 'dist/.vite/manifest.json'))) {
  console.error('  ✖ Build failed: dist/.vite/manifest.json not found.');
  process.exit(1);
}

// 5. Make releases/ if needed, and remove an old zip of the same version.
fs.mkdirSync(RELEASES_DIR, { recursive: true });
if (fs.existsSync(zipPath)) fs.unlinkSync(zipPath);

// 6. Create the zip.
console.log(`\n  → Creating releases/${zipName}...`);

const output = fs.createWriteStream(zipPath);
// Files are 0644 in the zip: built on Windows they would otherwise unzip world-writable (0666).
const archive = archiver('zip', { zlib: { level: 9 } });
let files = 0;

archive.on('entry', () => files++);
archive.on('warning', (err) => console.warn(`  ⚠ ${err.message}`));
archive.on('error', (err) => {
  throw err;
});

output.on('close', () => {
  const kb = (archive.pointer() / 1024).toFixed(1);
  console.log(`\n✅ Done! releases/${zipName} (${kb} KB, ${files} files)\n`);
  console.log('   Install via WordPress Admin → Appearance → Themes → Add New → Upload Theme');
  console.log('   (or upload the apkexplorer folder over SFTP to wp-content/themes/).\n');
});

archive.pipe(output);

// Folders the theme needs at runtime.
const dirs = [
  'inc', // PHP classes
  'config', // settings schema and defaults
  'templates', // page templates (Contact)
  'assets', // self-hosted fonts
  'dist', // built React apps and CSS
  'languages', // translations, if any
];

for (const dir of dirs) {
  const full = path.join(ROOT, dir);
  if (!fs.existsSync(full)) {
    if (dir !== 'languages') console.warn(`  ⚠ Skipping missing: ${dir}/`);
    continue;
  }
  // Folders need 0755: a 0644 folder can't be entered, so PHP can't load the classes inside
  // (unzip on the server keeps these modes). Files get 0644.
  archive.directory(full, `${THEME_DIR}/${dir}`, (entry) => ({
    ...entry,
    mode: entry.type === 'directory' || entry.stats?.isDirectory() ? 0o755 : 0o644,
  }));
}

// style.css, every root PHP template and the optional extras.
for (const file of fs.readdirSync(ROOT)) {
  const extra = ['screenshot.png', 'screenshot.jpg', 'readme.txt', 'README.md', 'LICENSE'].includes(file);
  if (file === 'style.css' || file.endsWith('.php') || extra) {
    archive.file(path.join(ROOT, file), { name: `${THEME_DIR}/${file}`, mode: 0o644 });
  }
}

archive.finalize();
