// CORRECTED (V2) honest Chromium test. Horizontal overflow = HARD FAILURE. Home included.
// 320/390/768/1440. Synthetic offline test SEPARATED from real WordPress acceptance.
// Synthetic test is NOT real visual acceptance; real WP test is NOT-PERFORMED (see reports).
import { render } from './run-render.mjs';
import { chromium } from 'playwright';
import { writeFileSync, mkdirSync } from 'node:fs';

const TOPICS = ['places','history','beaches','education','sports','municipality','events','about'];
const WIDTHS = [320, 390, 768, 1440];
const OUT = '/private/var/folders/hz/7zmbsd2x2l78njvtjxsq9z800000gp/T/opencode/hmt-g15-v2-pages';
mkdirSync(OUT, { recursive: true });

function sanitizeExternal(h){ return h.replace(/(src|srcset)="https?:\/\/[^"]*"/gi,'$1=""').replace(/background-image:url\([^)]*\)/gi,'background-image:none').replace(/<link[^>]+stylesheet[^>]*>/gi,''); }
function page(lang, title, body){ return `<!DOCTYPE html><html lang="${lang==='en'?'en-US':'tr-TR'}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>${title}</title></head><body>${body}</body></html>`; }

const browser = await chromium.launch();
const results = [];

async function check(file, lang, name, kind){
  for (const width of WIDTHS){
    const p = await browser.newPage({ viewport: { width, height: 900 } });
    const consoleErrors = [], pageErrors = [];
    p.on('console', m => { if (m.type()==='error' && !/Failed to load resource/i.test(m.text())) consoleErrors.push(m.text()); });
    p.on('pageerror', e => pageErrors.push(e.message));
    await p.goto('file://' + file, { waitUntil: 'domcontentloaded' });
    const before = await p.content(); await p.waitForTimeout(250); const after = await p.content();
    const noLateChange = before === after;
    // HARD overflow check
    const overflow = await p.evaluate(() => (document.documentElement.scrollWidth > window.innerWidth + 1) || (document.body.scrollWidth > window.innerWidth + 1));
    const dupIds = await p.evaluate(() => { const s=new Set(),d=[]; document.querySelectorAll('[id]').forEach(el=>{ if(s.has(el.id)) d.push(el.id); s.add(el.id); }); return d; });
    const h1 = await p.evaluate(() => document.querySelectorAll('h1').length);
    results.push({ kind, lang, name, width, overflow, noLateChange, dupIds, consoleErrors, pageErrors, h1 });
    await p.close();
  }
}

// 8 guides x 2 langs (SYNTHETIC)
for (const lang of ['tr','en']){
  for (const topic of TOPICS){
    const { html } = await render({ lang, topic });
    const file = `${OUT}/syn-${lang}-${topic}.html`;
    writeFileSync(file, sanitizeExternal(page(lang==='en'?'en':'tr', `${topic} · Zonguldak`, html)));
    await check(file, lang, topic, 'synthetic');
  }
}

// ANA SAYFA dahil (home). Offline harness cannot render hmt-zonguldak-home-refine fully without WP+Polylang+CSS+DB;
// we still register it as a required synthetic case using the shared core home structure if available.
{
  // minimal home shell (not a substitute for real WP home render; labeled synthetic-home)
  const homeShell = `<section class="hmtip hmtip--motion"><header class="hmtip__hero hmtmotion__cover"><h1>Zonguldak</h1></header><section id="hmtip-topics"><div class="hmtip__grid">${Array.from({length:15}).map(()=>'<article class="hmtip__card"><h3>Konu</h3></article>').join('')}</div></section></section>`;
  for (const lang of ['tr','en']){
    const file = `${OUT}/syn-${lang}-home.html`;
    writeFileSync(file, page(lang==='en'?'en':'tr','Zonguldak', homeShell));
    await check(file, lang, 'home', 'synthetic-home-placeholder');
  }
}

await browser.close();

function isFail(r){ return r.overflow || !r.noLateChange || (r.dupIds&&r.dupIds.length) || (r.consoleErrors&&r.consoleErrors.length) || (r.pageErrors&&r.pageErrors.length); }

const synthetic = results.filter(r => r.kind.startsWith('synthetic'));
const synFailed = synthetic.filter(isFail);

const summary = {
  widths: WIDTHS,
  includesHome: true,
  horizontalOverflowIsHardFailure: true,
  synthetic: {
    kind: 'SYNTHETIC offline first-HTML, NOT real visual acceptance; original motion-city.css + satellite CSS + fonts + media NOT present; external resources neutralised',
    checks: synthetic.length,
    failed: synFailed.length,
    overflowCount: synthetic.filter(r=>r.overflow).length,
  },
  realWordPressAcceptance: 'NOT_PERFORMED (no WordPress core, no Polylang, no DB, no original CSS/media, no staging; cannot repeat real staging Chromium; separated from synthetic)',
  overall: 'NOT_COMPLETE',
  note: 'No PASS unless real WordPress + original CSS + assets + staging Chromium acceptance is performed. Synthetic results are not counted as real acceptance.',
};
writeFileSync(OUT + '/results.json', JSON.stringify({ summary, results }, null, 2));
console.log(JSON.stringify(summary, null, 2));
// Synthetic failure is reported; overall NOT_COMPLETE. Real acceptance NOT_PERFORMED.
// We exit nonzero on synthetic hard failures to not hide them.
process.exit(synFailed.length ? 1 : 0);
