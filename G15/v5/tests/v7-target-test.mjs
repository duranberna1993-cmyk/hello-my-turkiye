// TEST-ONLY V7 targeted regression runner (not shipped). Exercises only the V7
// changes: central approved cover identities for cards/heroes, the education EN
// reference identity, and the staging-gated SEO behavior. Does not rerun the
// 406 parity / 72 browser suites.
import { PhpNode } from 'php-wasm/PhpNode';
import { readFileSync, readdirSync, statSync, existsSync } from 'node:fs';
import { join, dirname } from 'node:path';

const ROOT = new URL('..', import.meta.url).pathname;
const ADAY = ROOT.replace(/\/$/, '');
const SRC = process.env.HMT_SRC || join(ADAY, 'plugins');
const harnessDir = join(ADAY, 'tests', 'harness');

function walk(dir, out = []) {
  for (const name of readdirSync(dir)) {
    const p = join(dir, name);
    if (statSync(p).isDirectory()) walk(p, out);
    else out.push(p);
  }
  return out;
}

async function runScenario(args) {
  const php = new PhpNode({ version: '8.3' });
  for (const d of ['/app', '/app/tests', '/app/tests/harness', '/app/plugins']) {
    try { await php.mkdir(d); } catch (e) {}
  }
  for (const f of readdirSync(harnessDir)) {
    await php.writeFile('/app/tests/harness/' + f, readFileSync(join(harnessDir, f)));
  }
  for (const plug of ['hmt-central-core', 'hmt-central-registry', 'hmt-design-center', 'hmt-zonguldak-egitim-gorsel']) {
    const pdir = join(SRC, plug);
    if (!existsSync(pdir)) continue;
    for (const file of walk(pdir)) {
      const rel = file.slice(pdir.length + 1).split('\\').join('/');
      const target = '/app/plugins/' + plug + '/' + rel;
      const parts = dirname(target).split('/');
      let cur = '';
      for (const part of parts) {
        if (!part) { cur = '/'; continue; }
        cur += (cur.endsWith('/') ? '' : '/') + part;
        try { await php.mkdir(cur); } catch (e) {}
      }
      await php.writeFile(target, readFileSync(file));
    }
  }
  let out = '';
  let err = '';
  php.addEventListener('output', (e) => { out += e.detail.join(''); });
  php.addEventListener('error', (e) => { err += (e.detail || '').toString(); });
  const code = readFileSync(join(harnessDir, 'v7-target.php')).toString();
  const phpCode = '<?php $argv=["cli",' + args.map((a) => JSON.stringify(a)).join(',') + ']; '
    + code.replace(/^<\?php/, '');
  let ret = 0;
  try { ret = await php.run(phpCode); } catch (e) { err += 'RUN_THROW: ' + e.message; }
  const line = out.trim().split('\n').filter((l) => l.startsWith('{')).pop();
  let parsed = null;
  try { parsed = line ? JSON.parse(line) : null; } catch (e) {}
  return { args, ret, err, parsed, out };
}

const coverTopics = ['restaurants', 'accommodation', 'transport', 'shopping', 'health',
  'education', 'beaches', 'places', 'economy', 'holiday_planner'];

const scenarios = [];
for (const lang of ['tr', 'en']) {
  for (const topic of coverTopics) scenarios.push(['covers', lang, topic]);
  scenarios.push(['gorsel', lang]);
}
scenarios.push(['seogate', 'tr', 'restaurants', 'staging']);
scenarios.push(['seogate', 'en', 'health', 'staging']);
scenarios.push(['seogate', 'tr', 'restaurants', 'live']);
scenarios.push(['seogate', 'en', 'education', 'live']);
scenarios.push(['seogate', 'tr', 'health', 'wrongdb']);
scenarios.push(['home', 'tr', 'places', 'staging']);
scenarios.push(['home', 'tr', 'places', 'live']);

let total = 0;
let failed = 0;
let broken = 0;
const filter = process.argv[2];
const run = filter === '--raw' ? [process.argv.slice(3)]
  : filter ? scenarios.filter((s) => s.join(' ').includes(filter)) : scenarios;
for (const args of run) {
  const r = await runScenario(args);
  const label = args.join(' ');
  if (!r.parsed || r.ret !== 0) {
    broken += 1;
    console.log(`BROKEN ${label} ret=${r.ret} err=${r.err.slice(0, 400)} out=${r.out.slice(-400)}`);
    continue;
  }
  for (const c of r.parsed.checks) {
    total += 1;
    if (!c.pass) {
      failed += 1;
      console.log(`FAIL ${label} :: ${c.name} :: ${c.detail}`);
    }
  }
}
console.log(`V7 TARGET RESULT scenarios=${run.length} broken=${broken} checks=${total} failed=${failed}`);
if (failed || broken) process.exit(1);
console.log('V7 TARGETED REGRESSION OK');