// TEST-ONLY Chromium acceptance on offline-rendered first-HTML. Not shipped in candidate.
import { render } from './run-render.mjs';
import { chromium } from 'playwright';
import { writeFileSync, mkdirSync } from 'node:fs';

const TOPICS = ['places','history','beaches','education','sports','municipality','events','about'];
const WIDTHS = [320, 390, 768, 1440];
const OUT = '/private/var/folders/hz/7zmbsd2x2l78njvtjxsq9z800000gp/T/opencode/hmt-g15-pages';
mkdirSync(OUT, { recursive: true });

function sanitizeExternal(h){ return h.replace(/(src|srcset)="https?:\/\/[^"]*"/gi,'$1=""').replace(/background-image:url\([^)]*\)/gi,'background-image:none').replace(/<link[^>]+stylesheet[^>]*>/gi,''); }
function page(lang, title, body) {
  return `<!DOCTYPE html><html lang="${lang === 'en' ? 'en-US' : 'tr-TR'}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>${title}</title></head><body>${body}</body></html>`;
}

const browser = await chromium.launch();
const results = [];
let totalConsole = 0, totalPageErr = 0;

for (const lang of ['tr', 'en']) {
  for (const topic of TOPICS) {
    const { html, err } = await render({ lang, topic });
    if (err) results.push({ kind: 'render-error', lang, topic, err: err.slice(0, 300) });
    const file = `${OUT}/${lang}-${topic}.html`;
    writeFileSync(file, sanitizeExternal(page(lang === 'en' ? 'en' : 'tr', `${topic} · Zonguldak`, html)));
    for (const width of WIDTHS) {
      const p = await browser.newPage({ viewport: { width, height: 900 } });
      const consoleErrors = [], pageErrors = [];
      p.on('console', (m) => { if (m.type() === 'error' && !/Failed to load resource/i.test(m.text())) consoleErrors.push(m.text()); });
      p.on('pageerror', (e) => pageErrors.push(e.message));
      await p.goto('file://' + file, { waitUntil: 'domcontentloaded' });
      // capture DOM before any timers; ensure no late changes
      const before = await p.content();
      await p.waitForTimeout(300);
      const after = await p.content();
      const noLateChange = before === after;
      const overflow = await p.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1 || document.body.scrollWidth > window.innerWidth + 1);
      const dupIds = await p.evaluate(() => {
        const seen = new Set(); const dups = [];
        document.querySelectorAll('[id]').forEach((el) => { if (seen.has(el.id)) dups.push(el.id); seen.add(el.id); });
        return dups;
      });
      totalConsole += consoleErrors.length; totalPageErr += pageErrors.length;
      results.push({ lang, topic, width, overflow, noLateChange, dupIds, consoleErrors, pageErrors });
      await p.close();
    }
  }
}
await browser.close();

const fails = results.filter((r) => !r.noLateChange || (r.dupIds && r.dupIds.length) || (r.consoleErrors && r.consoleErrors.length) || (r.pageErrors && r.pageErrors.length) || r.kind === 'render-error');
const summary = {
  checks: results.length,
  widths: WIDTHS,
  failed: fails.length,
  totalConsoleErrors: totalConsole,
  totalPageErrors: totalPageErr,
  note: 'Synthetic offline first-HTML pages WITHOUT real motion-city.css (absent from kaynak); external resources neutralised. Checks no-late-change + no-duplicate-id + no-JS-errors. NOT a real-asset/overflow acceptance; horizontal overflow fields recorded but NOT asserted without production CSS. Resource-load console noise filtered.',
};
writeFileSync(OUT + '/results.json', JSON.stringify({ summary, results }, null, 2));
console.log(JSON.stringify(summary, null, 2));
for (const f of fails.slice(0, 20)) console.log('FAIL', JSON.stringify(f));
process.exit(fails.length ? 1 : 0);
