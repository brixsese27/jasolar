import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const root = path.resolve(__dirname, '..');
const cssDir = path.join(root, 'public', 'assets', 'css');
const jsDir = path.join(root, 'public', 'assets', 'js');

const CSS_FILES = [
  'tokens.css',
  'base.css',
  'layouts.css',
  'components.css',
  'pages.css',
  'responsive.css',
];

const CORE_JS_FILES = [
  'navigation.js',
  'main.js',
  'analytics.js',
];

const PAGE_JS_FILES = [
  'animations.js',
  'hero-video.js',
  'testimonials.js',
  'load-calculator.js',
  'forms.js',
  'gallery.js',
];

function minifyCss(source) {
  let out = '';
  let i = 0;
  const len = source.length;
  let inQuote = null;
  let inComment = false;

  while (i < len) {
    const ch = source[i];
    const next = source[i + 1];

    if (inComment) {
      if (ch === '*' && next === '/') {
        inComment = false;
        i += 2;
      } else {
        i += 1;
      }
      continue;
    }

    if (inQuote) {
      out += ch;
      if (ch === '\\' && i + 1 < len) {
        out += source[i + 1];
        i += 2;
        continue;
      }
      if (ch === inQuote) {
        inQuote = null;
      }
      i += 1;
      continue;
    }

    if (ch === '/' && next === '*') {
      inComment = true;
      i += 2;
      continue;
    }

    if (ch === '"' || ch === "'") {
      inQuote = ch;
      out += ch;
      i += 1;
      continue;
    }

    if (ch === '\r' || ch === '\n' || ch === '\t' || ch === ' ') {
      while (i < len && (source[i] === '\r' || source[i] === '\n' || source[i] === '\t' || source[i] === ' ')) {
        i += 1;
      }
      const prevChar = out[out.length - 1] || '';
      const nextChar = source[i] || '';
      const noSpaceAround = '{}:;,>';
      if (prevChar && nextChar && !noSpaceAround.includes(prevChar) && !noSpaceAround.includes(nextChar)) {
        out += ' ';
      }
      continue;
    }

    if (ch === ';') {
      let j = i + 1;
      while (j < len && (source[j] === ' ' || source[j] === '\r' || source[j] === '\n' || source[j] === '\t')) {
        j += 1;
      }
      if (source[j] === '}') {
        i += 1;
        continue;
      }
    }

    out += ch;
    i += 1;
  }

  return out.trim();
}

function minifyJsSafe(source) {
  let out = '';
  let i = 0;
  const len = source.length;
  let state = 'code';
  let quoteChar = '';
  let prevNonSpace = '';

  const regexPredecessors = '=(!&|?:;,+-*%<>~^[{\n(';

  while (i < len) {
    const ch = source[i];
    const next = source[i + 1];

    if (state === 'line-comment') {
      if (ch === '\n') {
        state = 'code';
        out += '\n';
        prevNonSpace = '\n';
      }
      i += 1;
      continue;
    }

    if (state === 'block-comment') {
      if (ch === '*' && next === '/') {
        state = 'code';
        i += 2;
      } else {
        i += 1;
      }
      continue;
    }

    if (state === 'string') {
      out += ch;
      if (ch === '\\' && i + 1 < len) {
        out += source[i + 1];
        i += 2;
        continue;
      }
      if (ch === quoteChar) {
        state = 'code';
        prevNonSpace = ch;
      }
      i += 1;
      continue;
    }

    if (state === 'regex') {
      out += ch;
      if (ch === '\\' && i + 1 < len) {
        out += source[i + 1];
        i += 2;
        continue;
      }
      if (ch === '[') {
        i += 1;
        while (i < len) {
          out += source[i];
          if (source[i] === '\\' && i + 1 < len) {
            out += source[i + 1];
            i += 2;
            continue;
          }
          if (source[i] === ']') {
            i += 1;
            break;
          }
          i += 1;
        }
        continue;
      }
      if (ch === '/') {
        state = 'code';
        prevNonSpace = '/';
      }
      i += 1;
      continue;
    }

    if (ch === '/' && next === '/') {
      state = 'line-comment';
      i += 2;
      continue;
    }

    if (ch === '/' && next === '*') {
      state = 'block-comment';
      i += 2;
      continue;
    }

    if (ch === '"' || ch === "'" || ch === '`') {
      state = 'string';
      quoteChar = ch;
      out += ch;
      i += 1;
      continue;
    }

    if (ch === '/' && (prevNonSpace === '' || regexPredecessors.includes(prevNonSpace))) {
      state = 'regex';
      out += ch;
      i += 1;
      continue;
    }

    if (ch === '\r') {
      i += 1;
      continue;
    }

    out += ch;
    if (ch !== ' ' && ch !== '\t') {
      prevNonSpace = ch;
    }
    i += 1;
  }

  return out
    .split('\n')
    .map((line) => line.trim())
    .filter((line) => line.length > 0)
    .join('\n')
    .trim();
}

const cssBundleRaw = CSS_FILES.map((file) => fs.readFileSync(path.join(cssDir, file), 'utf8')).join('\n');
const cssBundleMin = minifyCss(cssBundleRaw);
const cssOutPath = path.join(cssDir, 'site.min.css');
fs.writeFileSync(cssOutPath, `${cssBundleMin}\n`, 'utf8');
console.log(`Built ${path.relative(root, cssOutPath)} (${Buffer.byteLength(cssBundleRaw)} -> ${Buffer.byteLength(cssBundleMin)} bytes)`);

const coreRaw = CORE_JS_FILES.map((file) => fs.readFileSync(path.join(jsDir, file), 'utf8')).join('\n;\n');
const coreMin = minifyJsSafe(coreRaw);
const coreOutPath = path.join(jsDir, 'core.min.js');
fs.writeFileSync(coreOutPath, `${coreMin}\n`, 'utf8');
execFileSync('node', ['--check', coreOutPath], { stdio: 'inherit' });
console.log(`Built ${path.relative(root, coreOutPath)} (${Buffer.byteLength(coreRaw)} -> ${Buffer.byteLength(coreMin)} bytes)`);

for (const file of PAGE_JS_FILES) {
  const raw = fs.readFileSync(path.join(jsDir, file), 'utf8');
  const min = minifyJsSafe(raw);
  const outName = file.replace(/\.js$/, '.min.js');
  const outPath = path.join(jsDir, outName);
  fs.writeFileSync(outPath, `${min}\n`, 'utf8');
  execFileSync('node', ['--check', outPath], { stdio: 'inherit' });
  console.log(`Built ${path.relative(root, outPath)} (${Buffer.byteLength(raw)} -> ${Buffer.byteLength(min)} bytes)`);
}
