// REAL PHP 8.3 parser syntax lint via php-wasm (token_get_all TOKEN_PARSE; no execution, no DB).
// This is closer to `php -l` than a JS grammar; the target server PHP is 8.3.37 (not performed offline).
import { PhpNode } from 'php-wasm/PhpNode';
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { join } from 'node:path';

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

const php = new PhpNode({ version: '8.3' });

let ok = 0, bad = 0;
for (const f of files) {
  const code = readFileSync(f, 'utf8');
  const b64 = Buffer.from(code, 'utf8').toString('base64');
  const snippet = `<?php
$code = base64_decode(${JSON.stringify(b64)});
try { token_get_all($code, TOKEN_PARSE); echo 'OK'; }
catch (\\ParseError $e) { echo 'FAIL::' . $e->getMessage(); }
`;
  let out = '';
  const handler = (e) => { out += e.detail.join(''); };
  php.addEventListener('output', handler);
  try { await php.run(snippet); } catch (e) { out += 'FAIL::RUN_THROW::' + e.message; }
  php.removeEventListener('output', handler);
  if (out.startsWith('OK')) { ok++; }
  else { bad++; console.log('PHP_LINT_FAIL', f, '::', out.slice(0, 300)); }
}
console.log(JSON.stringify({ php_files: files.length, lint_ok: ok, lint_fail: bad, engine: 'php-wasm PHP 8.3.11 token_get_all(TOKEN_PARSE)', target: 'PHP 8.3.37 staging; real `php -l` not performed offline' }, null, 2));
process.exit(bad ? 1 : 0);
