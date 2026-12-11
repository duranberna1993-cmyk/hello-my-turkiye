const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const { JSDOM } = require('jsdom');

const ROOT = path.join(__dirname, '..');
const BASELINE_REF = process.env.HMT_BASELINE_REF || '751f2b9';
const gitShow = (ref) => execFileSync('git', ['show', ref], { cwd: ROOT, encoding: 'utf8' });

const newPlanner = fs.readFileSync(path.join(ROOT, 'plugins/hmt-zonguldak-holiday-bridge/assets/planner.js'), 'utf8');
const oldPlanner = gitShow(`${BASELINE_REF}:plugins/hmt-zonguldak-holiday-bridge/assets/planner.js`);
const routesRaw = gitShow(`${BASELINE_REF}:plugins/hmt-zonguldak-holiday-bridge/assets/routes.js`);
const routes = JSON.parse(routesRaw.slice(routesRaw.indexOf('=') + 1).trim().replace(/;$/, ''));
const city = JSON.parse(fs.readFileSync(path.join(ROOT, 'plugins/hmt-zonguldak-holiday-bridge/assets/cities/zonguldak.json'), 'utf8'));

function configFor(lang) {
  return {
    city: 'zonguldak', lang, name: 'Zonguldak',
    areaOrder: city.areas.map((a) => a.key),
    areas: Object.fromEntries(city.areas.map((a) => [a.key, a.name[lang] || a.name.tr])),
    keywords: city.keywords.tr,
    routes: city.routes.map((row) => ({
      name: row.name[lang] || row.name.tr, type: row.type, area: row.area,
      search: row.name.tr + ' ' + row.places.tr.join(' '),
      places: row.places[lang] || row.places.tr,
      breakfast: row.breakfast[lang] || row.breakfast.tr,
      lunch: row.lunch[lang] || row.lunch.tr,
      dinner: row.dinner[lang] || row.dinner.tr,
      hotel: row.hotel[lang] || row.hotel.tr,
      bungalow: row.bungalow[lang] || row.bungalow.tr,
      camp: row.camp[lang] || row.camp.tr,
      nature: row.nature[lang] || row.nature.tr,
    })),
  };
}

function form(cityValue) {
  const days = Array.from({ length: 30 }, (_, i) => `<option value="${i + 1}"${i === 3 ? ' selected' : ''}>${i + 1}</option>`).join('');
  const sel = (id, values, selected) => `<select id="${id}">${values.map(([v, l]) => `<option value="${v}"${v === selected ? ' selected' : ''}>${l}</option>`).join('')}</select>`;
  return `<section class="hmtz-planner" data-hmt-holiday-planner="1" data-hmt-zonguldak-planner="1" data-hmt-city="zonguldak" lang="LANG">
  <form class="hmtz-planner-form" id="hmtZPlannerForm">
    <select id="hmtZCity"><option value="${cityValue}" selected>Zonguldak</option></select>
    <select id="hmtZDays">${days}</select>
    ${sel('hmtZStyle', [['mixed','Karışık'],['nature','Doğa'],['culture','Tarih & kültür'],['food','Yeme-içme'],['relax','Dinlenme']], 'mixed')}
    ${sel('hmtZAccommodation', [['any','Fark etmez'],['hotel','Otel'],['bungalow','Bungalov'],['camp','Kamp'],['nature','Doğa konaklaması']], 'any')}
    ${sel('hmtZBudget', [['any','Fark etmez'],['economic','Ekonomik'],['medium','Orta'],['comfort','Konforlu'],['premium','Premium']], 'any')}
    ${sel('hmtZTransport', [['car','Kendi aracım'],['rental','Kiralık araç'],['bus','Otobüs'],['train','Tren'],['mixed','Toplu taşıma + diğer'],['any','Fark etmez']], 'car')}
    ${sel('hmtZTravelers', [['family','Ailemle'],['couple','Çift olarak'],['friends','Arkadaşlarımla'],['solo','Tek başıma']], 'family')}
    ${sel('hmtZInterest', [['mixed','Her şeyden biraz'],['nature','Doğa & manzara'],['sea','Deniz & plaj'],['history','Tarih & kültür'],['food','Yemek & gastronomi'],['adventure','Macera & aktivite'],['photo','Fotoğraf & keşif'],['relax','Huzur & dinlenme']], 'mixed')}
    <button id="hmtZCreatePlanBtn" type="submit">Plan</button>
  </form>
  <p id="hmtZLoadStatus"></p><div class="hmtz-plan-result" id="hmtZPlanResult" role="region" tabindex="-1"></div><p id="hmtZAnnounce"></p>
  </section>`;
}

function page(planner, lang, cityValue, config) {
  const data = config ? `<script>window.HMT_CITY_PLANNER = ${JSON.stringify(config)};</script>` : `<script>window.HMTZ_PILOT_ROUTES = ${JSON.stringify(routes)};</script>`;
  return `<!doctype html><html lang="${lang}"><body>${form(cityValue).replace('LANG', lang)}${data}<script>${planner.replace(/<\/script/gi, '<\\/script')}</script></body></html>`;
}

async function boot(html) {
  const dom = new JSDOM(html, { runScripts: 'dangerously', url: 'https://staging.hellomyturkiye.com/' });
  dom.window.HTMLElement.prototype.scrollIntoView = function () {};
  await new Promise((r) => { dom.window.addEventListener('load', r, { once: true }); setTimeout(r, 300); });
  return dom;
}
function submit(dom, v) {
  const d = dom.window.document;
  for (const [id, val] of Object.entries(v)) { const el = d.getElementById(id); if (el) el.value = String(val); }
  d.getElementById('hmtZPlannerForm').dispatchEvent(new dom.window.Event('submit', { bubbles: true, cancelable: true }));
  return d.getElementById('hmtZPlanResult').innerHTML;
}

function cases() {
  const base = { hmtZDays: 7, hmtZStyle: 'mixed', hmtZInterest: 'mixed', hmtZAccommodation: 'any', hmtZBudget: 'any', hmtZTransport: 'car', hmtZTravelers: 'family' };
  const list = [];
  for (const days of [1, 3, 7, 15, 30]) list.push({ ...base, hmtZDays: days });
  for (const style of ['nature', 'culture', 'food', 'relax']) list.push({ ...base, hmtZStyle: style });
  for (const interest of ['nature', 'sea', 'history', 'food', 'adventure', 'photo', 'relax']) list.push({ ...base, hmtZInterest: interest });
  for (const accommodation of ['hotel', 'bungalow', 'camp', 'nature']) list.push({ ...base, hmtZAccommodation: accommodation });
  for (const budget of ['economic', 'medium', 'comfort', 'premium']) list.push({ ...base, hmtZBudget: budget });
  for (const transport of ['rental', 'bus', 'train', 'mixed', 'any']) list.push({ ...base, hmtZTransport: transport });
  for (const travelers of ['couple', 'friends', 'solo']) list.push({ ...base, hmtZTravelers: travelers });
  return list;
}

(async () => {
  const diffs = [];
  let comparisons = 0;
  for (const lang of ['tr', 'en']) {
    const oldDom = await boot(page(oldPlanner, lang, 'Zonguldak', null));
    const newDom = await boot(page(newPlanner, lang, 'zonguldak', configFor(lang)));
    for (const values of cases()) {
      const a = submit(oldDom, values);
      const b = submit(newDom, values);
      comparisons++;
      if (a !== b) {
        let i = 0; while (i < a.length && a[i] === b[i]) i++;
        diffs.push({ lang, values, at: i, old: a.slice(Math.max(0, i - 120), i + 300), new: b.slice(Math.max(0, i - 120), i + 300) });
        break;
      }
      newDom.window.document.getElementById('hmtZPlanResult').innerHTML = '';
      oldDom.window.document.getElementById('hmtZPlanResult').innerHTML = '';
    }
    oldDom.window.close(); newDom.window.close();
  }
  if (diffs.length) {
    console.log(JSON.stringify({ ok: false, comparisons, diffs }, null, 2));
    process.exit(1);
  }
  console.log(JSON.stringify({ ok: true, comparisons, baseline: BASELINE_REF, scope: 'Zonguldak TR/EN old vs new plan HTML: day lengths, styles, interests, accommodation, budget, transport, travellers' }, null, 2));
})();
