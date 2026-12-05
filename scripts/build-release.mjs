/**
 * Build a clean Z.com cPanel deployment release inside `dist/jasolar-release/`.
 * Excludes all development, testing, source asset, and node_modules files.
 */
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
  'environment.local.php.example',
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

const rootHtaccess = path.join(root, '.htaccess');
if (fs.existsSync(rootHtaccess)) {
  fs.copyFileSync(rootHtaccess, path.join(releaseDir, '.htaccess'));
}

console.log(`Release package created at: ${path.relative(root, releaseDir)}`);
