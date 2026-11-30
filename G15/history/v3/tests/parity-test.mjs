// TEST-ONLY offline TR/EN parity + first-HTML + structure test. Not shipped in candidate.
import { render } from './run-render.mjs';

const TOPICS = ['places','history','beaches','education','sports','municipality','events','about'];

function ids(html) {
  const out = [];
  const re = /\bid\s*=\s*"([^"]+)"/g; let m;
  while ((m = re.exec(html))) out.push(m[1]);
  return out;
}
function countClass(html, cls) {
  const esc = cls.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  const re = new RegExp('class="(?:[^"]*\\s)?' + esc + '(?=\\s|")[^"]*"', 'g');
  return (html.match(re) || []).length;
}
function tagCount(html, tag) { return (html.match(new RegExp('<' + tag + '[\\s>]', 'g')) || []).length; }

const checks = [];
function check(name, cond, detail = '') { checks.push({ name, pass: !!cond, detail }); }

for (const topic of TOPICS) {
  const tr = (await render({ lang: 'tr', topic })).html;
  const en = (await render({ lang: 'en', topic })).html;

  check(`${topic}: TR rendered`, tr.length > 500, `len=${tr.length}`);
  check(`${topic}: EN rendered`, en.length > 500, `len=${en.length}`);

  // shared template
  check(`${topic}: shared hmtip--motion hmtip--topic TR`, tr.includes('hmtip hmtip--motion hmtip--topic'));
  check(`${topic}: shared hmtip--motion hmtip--topic EN`, en.includes('hmtip hmtip--motion hmtip--topic'));
  check(`${topic}: lang attr tr`, /<section[^>]*lang="tr"/.test(tr));
  check(`${topic}: lang attr en`, /<section[^>]*lang="en"/.test(en));

  // structural parity: same components
  const shared = ['hmtmotion__bar','hmtmotion__cover','hmtip__hero','hmtip__eyebrow','hmtip__sectiontitle','hmtmotion__topicbody','hmtip-topic-guide','hmtmotion__languages','hmtmotion__footer','hmtmotion__discover-card','hmtmotion__compact-topics','hmtip-district-guide','hmtmotion__district-card','hmtmotion__district-grid','hmtmotion-more-guides','hmtmotion__context-ad','hmtip__card','hmtmotion__button'];
  for (const cls of shared) {
    const a = countClass(tr, cls), b = countClass(en, cls);
    check(`${topic}: parity ${cls} (tr=${a} en=${b})`, a === b, `tr=${a} en=${b}`);
  }

  // counts
  check(`${topic}: topic nav parity`, countClass(tr, 'hmtmotion__discover-card') === countClass(en, 'hmtmotion__discover-card'),
    `tr=${countClass(tr, 'hmtmotion__discover-card')} en=${countClass(en, 'hmtmotion__discover-card')}`);
  check(`${topic}: 8 districts`, countClass(tr, 'hmtmotion__district-card') === 8 && countClass(en, 'hmtmotion__district-card') === 8,
    `tr=${countClass(tr, 'hmtmotion__district-card')} en=${countClass(en, 'hmtmotion__district-card')}`);
  check(`${topic}: keşfetmeye devam`, tr.includes('KEŞFETMEYE DEVAM ET') && en.includes('KEEP EXPLORING'));
  check(`${topic}: slogan`, tr.includes('81 İL. SINIRSIZ KEŞİF.') && en.includes('81 PROVINCES. ENDLESS DISCOVERY.'));

  // no duplicate ids
  const idtr = ids(tr), iden = ids(en);
  const dup = (arr) => arr.filter((v, i) => arr.indexOf(v) !== i);
  check(`${topic}: no duplicate id TR`, dup(idtr).length === 0, dup(idtr).join(','));
  check(`${topic}: no duplicate id EN`, dup(iden).length === 0, dup(iden).join(','));

  // language switch present both directions
  check(`${topic}: hreflang tr+en`, (tr.match(/hreflang="tr"/g) || []).length >= 1 && (tr.match(/hreflang="en"/g) || []).length >= 1);
  check(`${topic}: hreflang tr+en EN`, (en.match(/hreflang="tr"/g) || []).length >= 1 && (en.match(/hreflang="en"/g) || []).length >= 1);

  // no old /hmt-test links
  check(`${topic}: no /hmt-test link TR`, !/(href|src|action|content)="[^"]*hmt-test/.test(tr));
  check(`${topic}: no /hmt-test link EN`, !/(href|src|action|content)="[^"]*hmt-test/.test(en));

  // first-HTML: content present without JS; no late-content injection markers
  check(`${topic}: no <script> injection in fragment`, !/<script\b/i.test(tr) && !/<script\b/i.test(en));
  check(`${topic}: no FOUC hiding`, !/display\s*:\s*none[^;]*!important/i.test(tr) && !/\bhidden\b[^>]*class="hmtmotion__topicbody/.test(tr));

  // staging noindex not altered (we never emit robots here)
  check(`${topic}: no noindex injected`, !/noindex/i.test(tr) && !/noindex/i.test(en));
}

const failed = checks.filter((c) => !c.pass);
const total = checks.length;
console.log(JSON.stringify({ total, passed: total - failed.length, failed: failed.length }, null, 2));
for (const f of failed) console.log('FAIL', f.name, f.detail);
process.exit(failed.length ? 1 : 0);
