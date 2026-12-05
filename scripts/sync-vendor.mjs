import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const root = path.resolve(__dirname, '..');

function ensureDir(dirPath) {
  fs.mkdirSync(dirPath, { recursive: true });
}

function copyFile(src, dest) {
  if (!fs.existsSync(src)) {
    throw new Error(`Missing source vendor file: ${src}`);
  }
  ensureDir(path.dirname(dest));
  fs.copyFileSync(src, dest);
  console.log(`Copied: ${path.relative(root, dest)}`);
}

// 1. GSAP + ScrollTrigger
const gsapDir = path.join(root, 'node_modules', 'gsap', 'dist');
const gsapOut = path.join(root, 'public', 'assets', 'vendor', 'gsap');
copyFile(path.join(gsapDir, 'gsap.min.js'), path.join(gsapOut, 'gsap.min.js'));
copyFile(path.join(gsapDir, 'ScrollTrigger.min.js'), path.join(gsapOut, 'ScrollTrigger.min.js'));

// 2. Local WOFF2 fonts (latin subset only for performance)
const fontsOut = path.join(root, 'public', 'assets', 'fonts');
const fontSpecs = [
  { pkg: '@fontsource/manrope', weights: [500, 600, 700, 800], prefix: 'manrope' },
  { pkg: '@fontsource/inter', weights: [400, 500, 600, 700], prefix: 'inter' },
];

for (const spec of fontSpecs) {
  const pkgFilesDir = path.join(root, 'node_modules', ...spec.pkg.split('/'), 'files');
  for (const weight of spec.weights) {
    const fileName = `${spec.prefix}-latin-${weight}-normal.woff2`;
    const src = path.join(pkgFilesDir, fileName);
    const dest = path.join(fontsOut, `${spec.prefix}-${weight}.woff2`);
    copyFile(src, dest);
  }
}

console.log('Vendor sync complete.');
