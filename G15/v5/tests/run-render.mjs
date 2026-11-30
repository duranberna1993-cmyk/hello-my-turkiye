// TEST-ONLY harness runner (not shipped in candidate). Loads candidate hmt-central-core
// + hmt-g15-parity under php-wasm with a WP stub and renders a G15 topic.
import { PhpNode } from 'php-wasm/PhpNode';
import { readFileSync, readdirSync, statSync, mkdirSync, writeFileSync, existsSync } from 'node:fs';
import { join, dirname } from 'node:path';

const ROOT = new URL('..', import.meta.url).pathname; // tests/.. => HMT-G15-ADAY
const ADAY = ROOT.replace(/\/$/, '');
const SRC = process.env.HMT_SRC || (existsSync(join(ADAY, 'plugins')) ? join(ADAY, 'plugins') : join(ADAY, '..', 'kaynak'));

function walk(dir, base, out = []) {
  for (const name of readdirSync(dir)) {
    const p = join(dir, name);
    const st = statSync(p);
    if (st.isDirectory()) walk(p, base, out);
    else out.push(p);
  }
  return out;
}

export async function render({ lang = 'tr', topic = 'places', src = SRC, mode = 'topic', diagnostics = false } = {}) {
  const php = new PhpNode({ version: '8.3' });
  // build filesystem
  try { await php.mkdir('/app'); } catch (e) {}
  try { await php.mkdir('/app/tests'); } catch (e) {}
  try { await php.mkdir('/app/tests/harness'); } catch (e) {}
  // harness files
  const harnessDir = join(ADAY, 'tests', 'harness');
  for (const f of readdirSync(harnessDir)) {
    await php.writeFile('/app/tests/harness/' + f, readFileSync(join(harnessDir, f)));
  }
  // plugins: only what's needed for G15 core render
  const pluginRoot = src;
  try { await php.mkdir('/app/plugins'); } catch (e) {}
  // G15: load the ORIGINAL satellite renderers too (not just core), so original Turkish design + renderer chain is exercised.
  const needed = ['hmt-central-core','hmt-central-banner','hmt-zonguldak-places-data','hmt-zonguldak-tarih-veri','hmt-design-center','hmt-zonguldak-egitim','hmt-zonguldak-egitim-editorial','hmt-zonguldak-egitim-gorsel','hmt-sports-zonguldak','hmt-municipality-zonguldak','hmt-events-editorial-only','hmt-zonguldak-about-guide','hmt-zonguldak-home-refine'];
  for (const plug of needed) {
    const pdir = join(pluginRoot, plug);
    if (!existsSync(pdir)) continue;
    for (const file of walk(pdir, pdir)) {
      const rel = file.slice(pdir.length + 1).split('\\').join('/');
      const target = '/app/plugins/' + plug + '/' + rel;
      // ensure parent dirs
      const parts = dirname(target).split('\\').join('/').split('/');
      let cur = '';
      for (const part of parts) { if (!part) { cur = '/'; continue; } cur += (cur.endsWith('/') ? '' : '/') + part; try { await php.mkdir(cur); } catch (e) {} }
      await php.writeFile(target, readFileSync(file));
    }
  }
  let out = '';
  let err = '';
  php.addEventListener('output', (e) => { out += e.detail.join(''); });
  php.addEventListener('error', (e) => { err += (e.detail || '').toString(); });
  const code = readFileSync(join(harnessDir, 'render.php'));
  const argvLang = JSON.stringify(lang);
  const argvTopic = JSON.stringify(topic);
  // inject argv
  const phpCode = '<?php $argv=["cli",' + argvLang + ',' + argvTopic + ']; ' + (mode ? ('$_GET["hmt_mode"]=' + JSON.stringify(mode) + '; ') : '') + (diagnostics ? '$_GET["hmt_test_diagnostics"]=true; ' : '') + code.toString().replace(/^<\?php/, '');
  let ret = 0;
  try { ret = await php.run(phpCode); } catch (e) { err += 'RUN_THROW: ' + e.message; }
  return { html: out, err, ret };
}

if (import.meta.url === `file://${process.argv[1]}`) {
  const lang = process.argv[2] || 'tr';
  const topic = process.argv[3] || 'places';
  const r = await render({ lang, topic });
  if (r.err) console.error('STDERR:', r.err);
  process.stdout.write(r.html);
}
