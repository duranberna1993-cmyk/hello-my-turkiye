// TR/EN content-equality test over kaynak pool shards for the 8 G15 topics (Zonguldak).
import { readFileSync, readdirSync } from 'node:fs';
import { join } from 'node:path';

const K = process.env.KAYNAK || '/Users/suki/HMT-G15-OPENCODE.RnwppKEb/kaynak';
const DATA = join(K, 'hmt-central-core', 'modules', 'integrated-pilot', 'data');
const TOPICS = ['places','history','beaches','education','sports','municipality','events','about'];

let checks = 0, failed = 0;
function check(name, cond, detail = '') { checks++; if (!cond) { failed++; console.log('FAIL', name, detail); } }

for (const topic of TOPICS) {
  const dir = join(DATA, topic);
  let rec = null, which = null;
  for (const f of readdirSync(dir).filter((x) => x.endsWith('.json')).sort()) {
    const d = JSON.parse(readFileSync(join(dir, f), 'utf8'));
    if (d.cities && d.cities.zonguldak) { rec = d.cities.zonguldak; which = f; break; }
  }
  check(`${topic}: zonguldak record`, !!rec, which || '');
  if (!rec) continue;
  const tr = rec.tr, en = rec.en;
  check(`${topic}: tr present`, !!tr); check(`${topic}: en present`, !!en);
  if (!tr || !en) continue;
  check(`${topic}: tr approved`, tr.editorial_status === 'approved');
  check(`${topic}: en approved`, en.editorial_status === 'approved');
  for (const [lang, r] of [['tr', tr], ['en', en]]) {
    check(`${topic}:${lang} title`, typeof r.title === 'string' && r.title.trim() !== '');
    check(`${topic}:${lang} summary`, typeof r.summary === 'string' && r.summary.trim() !== '');
    check(`${topic}:${lang} content`, typeof r.content === 'string' && r.content.trim() !== '');
    check(`${topic}:${lang} sources non-empty`, Array.isArray(r.sources) && r.sources.length > 0);
    check(`${topic}:${lang} sources https`, (r.sources || []).every((s) => /^https:\/\//.test(s)));
    check(`${topic}:${lang} no fabricated hmt-test source`, !(r.sources || []).some((s) => s.includes('hmt-test')));
  }
  // structural equality
  check(`${topic}: sections count equal`, (tr.sections || []).length === (en.sections || []).length, `${(tr.sections || []).length} vs ${(en.sections || []).length}`);
  check(`${topic}: sources equal`, JSON.stringify([...(tr.sources || [])].sort()) === JSON.stringify([...(en.sources || [])].sort()));
  // section headings parallel (TR vs EN translations, counts equal)
  check(`${topic}: section paragraphs parallel`, JSON.stringify((tr.sections || []).map((s) => (s.paragraphs || []).length)) === JSON.stringify((en.sections || []).map((s) => (s.paragraphs || []).length)));
}

console.log(JSON.stringify({ checks, failed }, null, 2));
process.exit(failed ? 1 : 0);
