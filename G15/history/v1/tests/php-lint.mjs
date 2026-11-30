// PHP lint for candidate + kaynak using php-parser (real PHP grammar, PHP 8.3 target).
// No PHP binary exists in this environment; real `php -l` on PHP 8.3.37 staging is a NOT-performed test.
import { createRequire } from 'node:module';
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { join } from 'node:path';
const require = createRequire(import.meta.url);
const { Engine } = require('php-parser');

const parser = new Engine({ parser: { extractDoc: true, phpVersion: '8.3' }, ast: { withPositions: true } });

function walk(dir, out = []) {
  for (const name of readdirSync(dir)) {
    const p = join(dir, name);
    const st = statSync(p);
    if (st.isDirectory()) { if (name === 'node_modules' || name === '.git') continue; walk(p, out); }
    else if (p.endsWith('.php')) out.push(p);
  }
  return out;
}

const targets = process.argv.slice(2);
const files = [];
for (const t of targets) { const st = statSync(t); if (st.isDirectory()) walk(t, files); else files.push(t); }

let ok = 0, bad = 0;
for (const f of files) {
  const src = readFileSync(f, 'utf8');
  try { parser.parseCode(src, f); ok++; }
  catch (e) { bad++; console.log('PHP_LINT_FAIL', f, '::', e.message); }
}
console.log(JSON.stringify({ php_files: files.length, lint_ok: ok, lint_fail: bad, engine: 'php-parser (PHP 8.3 grammar)', note: 'real `php -l` (PHP 8.3.37) not performed offline' }, null, 2));
process.exit(bad ? 1 : 0);
