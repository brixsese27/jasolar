import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const root = path.resolve(__dirname, '..');
const releaseDir = path.join(root, 'dist', 'jasolar-release');

const EXCLUDED_FILES = new Set([
  'router.php',
  'environment.local.php',
  'database.local.php',
  'storage',
]);

function copyFiltered(srcDir, destDir) {
  fs.mkdirSync(destDir, { recursive: true });
  const entries = fs.readdirSync(srcDir, { withFileTypes: true });

  for (const entry of entries) {
    if (EXCLUDED_FILES.has(entry.name)) {
      continue;
    }
    const srcPath = path.join(srcDir, entry.name);
    const destPath = path.join(destDir, entry.name);

    if (entry.isDirectory()) {
      if (entry.name === 'uploads') {
        fs.mkdirSync(destPath, { recursive: true });
        continue;
      }
      copyFiltered(srcPath, destPath);
    } else if (entry.isFile()) {
      fs.copyFileSync(srcPath, destPath);
    }
  }
}

if (fs.existsSync(releaseDir)) {
  fs.rmSync(releaseDir, { recursive: true, force: true });
}

copyFiltered(path.join(root, 'app'), path.join(releaseDir, 'app'));
copyFiltered(path.join(root, 'public'), path.join(releaseDir, 'public'));
if (fs.existsSync(path.join(root, 'database'))) {
  copyFiltered(path.join(root, 'database'), path.join(releaseDir, 'database'));
}
fs.mkdirSync(path.join(releaseDir, 'app', 'storage'), { recursive: true });
fs.mkdirSync(path.join(releaseDir, 'public', 'uploads'), { recursive: true });

const rootHtaccess = path.join(root, '.htaccess');
if (fs.existsSync(rootHtaccess)) {
  fs.copyFileSync(rootHtaccess, path.join(releaseDir, '.htaccess'));
}

console.log(`Release package created at: ${path.relative(root, releaseDir)}`);
