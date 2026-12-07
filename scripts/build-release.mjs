import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const root = path.resolve(__dirname, '..');
const releaseDir = path.join(root, 'dist', 'jasolar-release');

const EXCLUDED_NAMES = new Set([
  'environment.local.php',
  'database.local.php',
  'mail.local.php',
  'storage',
]);

function copyFiltered(srcDir, destDir, relPrefix = '') {
  fs.mkdirSync(destDir, { recursive: true });
  const entries = fs.readdirSync(srcDir, { withFileTypes: true });

  for (const entry of entries) {
    const relPath = relPrefix ? `${relPrefix}/${entry.name}` : entry.name;
    if (EXCLUDED_NAMES.has(entry.name) || relPath === 'public/router.php') {
      continue;
    }
    const srcPath = path.join(srcDir, entry.name);
    const destPath = path.join(destDir, entry.name);

    if (entry.isDirectory()) {
      if (entry.name === 'uploads') {
        fs.mkdirSync(destPath, { recursive: true });
        // Security (SEC-06): Preserve uploads/.htaccess & .gitkeep in release builds while omitting local uploaded photos.
        for (const guardFile of ['.htaccess', '.gitkeep']) {
          const guardSrc = path.join(srcPath, guardFile);
          if (fs.existsSync(guardSrc)) {
            fs.copyFileSync(guardSrc, path.join(destPath, guardFile));
          }
        }
        continue;
      }
      copyFiltered(srcPath, destPath, relPath);
    } else if (entry.isFile()) {
      fs.copyFileSync(srcPath, destPath);
    }
  }
}

if (fs.existsSync(releaseDir)) {
  fs.rmSync(releaseDir, { recursive: true, force: true });
}

copyFiltered(path.join(root, 'app'), path.join(releaseDir, 'app'), 'app');
copyFiltered(path.join(root, 'public'), path.join(releaseDir, 'public'), 'public');
if (fs.existsSync(path.join(root, 'database'))) {
  copyFiltered(path.join(root, 'database'), path.join(releaseDir, 'database'), 'database');
}
fs.mkdirSync(path.join(releaseDir, 'app', 'storage'), { recursive: true });
fs.mkdirSync(path.join(releaseDir, 'public', 'uploads'), { recursive: true });

const rootHtaccess = path.join(root, '.htaccess');
if (fs.existsSync(rootHtaccess)) {
  fs.copyFileSync(rootHtaccess, path.join(releaseDir, '.htaccess'));
}

console.log(`Release package created at: ${path.relative(root, releaseDir)}`);
