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
function executableScripts(html) {
  const withoutJsonLd = html.replace(/<script\b[^>]*\btype=["']application\/ld\+json["'][^>]*>[\s\S]*?<\/script>/gi, '');
  return (withoutJsonLd.match(/<script\b/gi) || []).length;
}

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
  const districtClass = topic === 'sports' ? 'hmts-district' : 'hmtmotion__district-card';
  check(`${topic}: 8 districts`, countClass(tr, districtClass) === 8 && countClass(en, districtClass) === 8,
    `tr=${countClass(tr, districtClass)} en=${countClass(en, districtClass)}`);
  check(`${topic}: keşfetmeye devam`, tr.includes('KEŞFETMEYE DEVAM ET') && en.includes('KEEP EXPLORING'));
  check(`${topic}: slogan`, tr.includes('81 İL. SINIRSIZ KEŞİF.') && en.includes('81 PROVINCES. ENDLESS DISCOVERY.'));

  // no duplicate ids
  const idtr = ids(tr), iden = ids(en);
  const dup = (arr) => arr.filter((v, i) => arr.indexOf(v) !== i);
  check(`${topic}: no duplicate id TR`, dup(idtr).length === 0, dup(idtr).join(','));
  check(`${topic}: no duplicate id EN`, dup(iden).length === 0, dup(iden).join(','));

  // language switch present both directions with topic-preserving routes
  check(`${topic}: hreflang tr+en`, (tr.match(/hreflang="tr"/g) || []).length >= 1 && (tr.match(/hreflang="en"/g) || []).length >= 1);
  check(`${topic}: hreflang tr+en EN`, (en.match(/hreflang="tr"/g) || []).length >= 1 && (en.match(/hreflang="en"/g) || []).length >= 1);
  const langBlock = (html) => (html.match(/<div class="hmtmotion__languages"[^>]*>([\s\S]*?)<\/div>/) || [])[1] || '';
  const trSwitch = langBlock(tr), enSwitch = langBlock(en);
  check(`${topic}: TR switch keeps topic`, trSwitch.includes(`/sehirler/zonguldak/?hmt_konu=${topic}`) && trSwitch.includes(`/en/cities/zonguldak/?hmt_konu=${topic}`), trSwitch);
  check(`${topic}: EN switch keeps topic`, enSwitch.includes(`/sehirler/zonguldak/?hmt_konu=${topic}`) && enSwitch.includes(`/en/cities/zonguldak/?hmt_konu=${topic}`), enSwitch);

  // no old /hmt-test links
  check(`${topic}: no /hmt-test link TR`, !/(href|src|action|content)="[^"]*hmt-test/.test(tr));
  check(`${topic}: no /hmt-test link EN`, !/(href|src|action|content)="[^"]*hmt-test/.test(en));

  // first-HTML: content present without JS; no late-content injection markers
  check(`${topic}: no executable <script> in fragment`, executableScripts(tr) === 0 && executableScripts(en) === 0,
    `tr=${executableScripts(tr)} en=${executableScripts(en)}`);
  check(`${topic}: no FOUC hiding`, !/display\s*:\s*none[^;]*!important/i.test(tr) && !/\bhidden\b[^>]*class="hmtmotion__topicbody/.test(tr));

  // staging noindex not altered (we never emit robots here)
  check(`${topic}: no noindex injected`, !/noindex/i.test(tr) && !/noindex/i.test(en));
}

// Homepage 15 topic cards must use the exact cover of their own subpage header.
{
  const homeTopics = ['places','holiday_planner','events','restaurants','accommodation','beaches','transport','history','shopping','education','health','economy','municipality','sports','about'];
  const photoCovers = {
    history: 9685, beaches: 9577, education: 9676, sports: 9790,
    municipality: 9658, events: 9439, about: 9658,
  };
  const thematicCovers = {
    places: 'places.webp', holiday_planner: 'holiday_planner.webp',
    restaurants: 'restaurants.webp', accommodation: 'accommodation.webp',
    transport: 'transport.webp', shopping: 'shopping.webp',
    economy: 'economy.webp', health: 'medical.webp',
  };
  const pathOf = (url) => { try { return new URL(url).pathname; } catch (e) { return url; } };
  const firstHeaderImage = (html) => {
    const hero = html.match(/<(?:header|section|div)\b[^>]*\bclass="[^"]*\b(?:hmtip__hero|hmts-hero|hmta-hero|hmtedu2-hero|hmtmotion__cover)\b[^"]*"[^>]*>/i);
    if (hero) {
      const image = html.slice(hero.index).match(/<img\b[^>]*\bsrc="([^"]+)"/i);
      if (image) return image[1];
    }
    return '';
  };
  for (const lang of ['tr', 'en']) {
    const home = (await render({ lang, topic: 'home', mode: 'province' })).html;
    const cards = new Map([...home.matchAll(/<article class="hmtip__card" id="hmtip-topic-([a-z_]+)"[\s\S]*?<img class="hmtip__cardcover" src="([^"]+)"/g)].map((m) => [m[1], m[2]]));
    check(`home ${lang}: 15 card covers`, cards.size === 15, `n=${cards.size}`);
    for (const topic of homeTopics) {
      const card = cards.get(topic) || '';
      const header = firstHeaderImage((await render({ lang, topic })).html);
      check(`home ${lang}: ${topic} card matches own header`, !!card && !!header && pathOf(card) === pathOf(header),
        `card=${card} header=${header}`);
      if (photoCovers[topic]) {
        check(`home ${lang}: ${topic} uses guide photo #${photoCovers[topic]}`,
          card.split('/').pop() === `test-media-${photoCovers[topic]}.jpg`, card);
      } else {
        check(`home ${lang}: ${topic} uses thematic ${thematicCovers[topic]}`,
          card.split('/').pop() === thematicCovers[topic], card);
      }
    }
  }
}

// Health main guide and all seven sub-topics keep their routes, images and shell.
for (const topic of ['health', 'medical', 'pharmacies', 'private_clinics', 'dentistry', 'psychology', 'opticians', 'hearing_aids']) {
  for (const lang of ['tr', 'en']) {
    const html = (await render({ lang, topic })).html;
    const hero = (html.match(/<header class="hmtip__hero[^>]*>[\s\S]*?<img[^>]+src="([^"]+)"/) || [])[1] || '';
    check(`health ${topic} ${lang}: renders topic shell`, html.includes('hmtip--motion') && html.includes('hmtip__hero'), `len=${html.length}`);
    check(`health ${topic} ${lang}: keeps one cover`, !!hero, hero);
  }
}

const failed = checks.filter((c) => !c.pass);
const total = checks.length;
console.log(JSON.stringify({ total, passed: total - failed.length, failed: failed.length }, null, 2));
for (const f of failed) console.log('FAIL', f.name, f.detail);
process.exit(failed.length ? 1 : 0);
