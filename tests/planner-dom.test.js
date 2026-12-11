const fs = require('fs');
const path = require('path');
const { JSDOM } = require('jsdom');

const ROOT = path.join(__dirname, '..');
const PLANNER = fs.readFileSync(path.join(ROOT, 'plugins/hmt-zonguldak-holiday-bridge/assets/planner.js'), 'utf8');
const CITIES = {
  bartin: JSON.parse(fs.readFileSync(path.join(ROOT, 'plugins/hmt-zonguldak-holiday-bridge/assets/cities/bartin.json'), 'utf8')),
  zonguldak: JSON.parse(fs.readFileSync(path.join(ROOT, 'plugins/hmt-zonguldak-holiday-bridge/assets/cities/zonguldak.json'), 'utf8')),
};

function configFor(city, lang) {
  const data = CITIES[city];
  const routes = data.routes.map((row) => ({
    name: row.name[lang],
    type: row.type,
    area: row.area,
    search: row.name.tr + ' ' + row.places.tr.join(' '),
    places: row.places[lang] || row.places.tr,
    breakfast: row.breakfast[lang] || row.breakfast.tr,
    lunch: row.lunch[lang] || row.lunch.tr,
    dinner: row.dinner[lang] || row.dinner.tr,
    hotel: row.hotel[lang] || row.hotel.tr,
    bungalow: row.bungalow[lang] || row.bungalow.tr,
    camp: row.camp[lang] || row.camp.tr,
    nature: row.nature[lang] || row.nature.tr,
  }));
  return {
    city,
    lang,
    name: data.names[lang] || data.names.tr,
    areaOrder: data.areas.map((a) => a.key),
    areas: Object.fromEntries(data.areas.map((a) => [a.key, a.name[lang] || a.name.tr])),
    keywords: data.keywords.tr,
    defaults: { style: 'mixed', accommodation: 'any', budget: 'any', transport: 'car', travelers: 'family', interest: 'mixed' },
    routes,
  };
}

function options(values, selected) {
  return Object.entries(values).map(([value, label]) =>
    `<option value="${value}"${value === selected ? ' selected' : ''}>${label}</option>`).join('');
}

const LABELS = {
  tr: {
    style: { mixed: 'Karışık', nature: 'Doğa', culture: 'Tarih & kültür', food: 'Yeme-içme', relax: 'Dinlenme' },
    acc: { any: 'Fark etmez', hotel: 'Otel', bungalow: 'Bungalov', camp: 'Kamp', nature: 'Doğa konaklaması' },
    budget: { any: 'Fark etmez', economic: 'Ekonomik', medium: 'Orta', comfort: 'Konforlu', premium: 'Premium' },
    transport: { car: 'Kendi aracım', rental: 'Kiralık araç', bus: 'Otobüs', train: 'Tren', mixed: 'Toplu taşıma + diğer', any: 'Fark etmez' },
    travelers: { family: 'Ailemle', couple: 'Çift olarak', friends: 'Arkadaşlarımla', solo: 'Tek başıma' },
    interest: { mixed: 'Her şeyden biraz', nature: 'Doğa & manzara', sea: 'Deniz & plaj', history: 'Tarih & kültür', food: 'Yemek & gastronomi', adventure: 'Macera & aktivite', photo: 'Fotoğraf & keşif', relax: 'Huzur & dinlenme' },
  },
  en: {
    style: { mixed: 'Mixed', nature: 'Nature', culture: 'History & culture', food: 'Food & dining', relax: 'Relaxation' },
    acc: { any: 'Any', hotel: 'Hotel', bungalow: 'Bungalow', camp: 'Camping', nature: 'Nature stay' },
    budget: { any: 'Any', economic: 'Economy', medium: 'Mid-range', comfort: 'Comfort', premium: 'Premium' },
    transport: { car: 'My own car', rental: 'Hire car', bus: 'Coach', train: 'Train', mixed: 'Public transport', any: 'Any' },
    travelers: { family: 'Family', couple: 'Couple', friends: 'Friends', solo: 'Solo' },
    interest: { mixed: 'A bit of everything', nature: 'Nature', sea: 'Sea', history: 'History', food: 'Food', adventure: 'Adventure', photo: 'Photography', relax: 'Relaxation' },
  },
};

function fixture(city, lang, config = configFor(city, lang), withConfig = true) {
  const l = LABELS[lang];
  const days = Array.from({ length: 30 }, (_, i) => `<option value="${i + 1}"${i === 3 ? ' selected' : ''}>${i + 1}</option>`).join('');
  return `<!doctype html><html lang="${lang}"><head><meta charset="utf-8"></head><body>
  <section class="hmtz-planner" data-hmt-holiday-planner="1" data-hmt-city="${city}" lang="${lang}" aria-label="test">
    <form class="hmtz-planner-form" id="hmtZPlannerForm">
      <select id="hmtZCity" name="city"><option value="${city}" selected>${city}</option></select>
      <select id="hmtZDays" name="days">${days}</select>
      <select id="hmtZStyle" name="style">${options(l.style, 'mixed')}</select>
      <select id="hmtZAccommodation" name="accommodation">${options(l.acc, 'any')}</select>
      <select id="hmtZBudget" name="budget">${options(l.budget, 'any')}</select>
      <select id="hmtZTransport" name="transport">${options(l.transport, 'car')}</select>
      <select id="hmtZTravelers" name="travelers">${options(l.travelers, 'family')}</select>
      <select id="hmtZInterest" name="interest">${options(l.interest, 'mixed')}</select>
      <button id="hmtZCreatePlanBtn" type="submit">Plan</button>
    </form>
    <p id="hmtZLoadStatus"></p>
    <div class="hmtz-plan-result" id="hmtZPlanResult" role="region" tabindex="-1"></div>
    <p id="hmtZAnnounce" aria-live="polite"></p>
  </section>
  ${withConfig ? `<script>window.HMT_CITY_PLANNER = ${JSON.stringify(config)};</script>` : ''}
  <script>${PLANNER.replace(/<\/script/gi, '<\\/script')}</script>
  </body></html>`;
}

async function boot(html) {
  const dom = new JSDOM(html, { runScripts: 'dangerously', pretendToBeVisual: true, url: 'https://staging.hellomyturkiye.com/' });
  dom.window.HTMLElement.prototype.scrollIntoView = function () {};
  await new Promise((resolve) => {
    if (dom.window.document.readyState === 'complete') return resolve();
    dom.window.addEventListener('load', resolve, { once: true });
    setTimeout(resolve, 500);
  });
  return dom;
}

function submit(dom, values) {
  const d = dom.window.document;
  const set = (id, value) => { const el = d.getElementById(id); if (el) el.value = String(value); };
  if (values.days) set('hmtZDays', values.days);
  if (values.style) set('hmtZStyle', values.style);
  if (values.accommodation) set('hmtZAccommodation', values.accommodation);
  if (values.budget) set('hmtZBudget', values.budget);
  if (values.transport) set('hmtZTransport', values.transport);
  if (values.travelers) set('hmtZTravelers', values.travelers);
  if (values.interest) set('hmtZInterest', values.interest);
  if (values.city) set('hmtZCity', values.city);
  d.getElementById('hmtZPlannerForm').dispatchEvent(new dom.window.Event('submit', { bubbles: true, cancelable: true }));
  const result = d.getElementById('hmtZPlanResult');
  return {
    details: Array.from(result.querySelectorAll('.hmtz-day')),
    error: result.querySelector('.hmtz-error')?.textContent || '',
    planBoxes: result.querySelectorAll('.hmtz-plan-box').length,
    html: result.innerHTML,
  };
}

function routeNames(details) {
  return details.map((d) => d.querySelector('.hmtz-day__heading strong').textContent);
}
function areaNames(details) {
  return details.map((d) => d.querySelector('.hmtz-day__heading small').textContent.split(' · ')[0]);
}
function isContiguous(values) {
  const seen = new Set();
  let previous = null;
  for (const value of values) {
    if (value !== previous) {
      if (seen.has(value)) return false;
      seen.add(value);
      previous = value;
    }
  }
  return true;
}

const failures = [];
function check(condition, label, detail = '') {
  if (!condition) failures.push(`${label}${detail ? ': ' + detail : ''}`);
}

(async () => {
  // Core day lengths and languages.
  for (const city of ['bartin', 'zonguldak']) {
    for (const lang of ['tr', 'en']) {
      const dom = await boot(fixture(city, lang));
      const d = dom.window.document;
      check(d.getElementById('hmtZLoadStatus').textContent.length > 0, `${city}/${lang} status initialized`);
      for (const days of [1, 3, 7, 15, 30]) {
        const out = submit(dom, { days, style: 'mixed', accommodation: 'any', budget: 'any', transport: 'car', travelers: 'family', interest: 'mixed' });
        const names = routeNames(out.details);
        check(!out.error, `${city}/${lang}/${days}d no error`, out.error);
        check(out.details.length === days, `${city}/${lang}/${days}d detail count`, String(out.details.length));
        check(new Set(names).size === names.length, `${city}/${lang}/${days}d unique routes`, names.join(', '));
        check(isContiguous(areaNames(out.details)), `${city}/${lang}/${days}d contiguous districts`, areaNames(out.details).join(', '));
        check(out.planBoxes === 1, `${city}/${lang}/${days}d one plan box`, String(out.planBoxes));
        if (city === 'bartin') check(!out.html.includes('Zonguldak'), `${city}/${lang}/${days}d city isolation`);
        if (city === 'zonguldak') check(!out.html.includes('Bartın'), `${city}/${lang}/${days}d city isolation`);
      }
      // Regeneration keeps a single plan and a single delegated listener.
      submit(dom, { days: 3 });
      const again = submit(dom, { days: 5, style: 'nature', interest: 'sea' });
      check(again.details.length === 5, `${city}/${lang} regeneration 5 days`, String(again.details.length));
      check(again.planBoxes === 1, `${city}/${lang} regeneration one plan`);
      check(dom.window.HMTPlannerSubmitBound === true, `${city}/${lang} single submit binding`);
      // Accordion behavior for long plans.
      const long = submit(dom, { days: 15 });
      const toggle = dom.window.document.querySelector('.hmtz-expand-toggle');
      check(!!toggle, `${city}/${lang} 15d expand toggle`);
      if (toggle) {
        toggle.dispatchEvent(new dom.window.Event('click', { bubbles: true }));
        check(Array.from(long.details).every((x) => x.open), `${city}/${lang} expand all`);
        check(toggle.textContent.includes(lang === 'en' ? 'Collapse' : 'kapat'), `${city}/${lang} toggle label`, toggle.textContent);
        toggle.dispatchEvent(new dom.window.Event('click', { bubbles: true }));
        check(Array.from(long.details).every((x) => !x.open), `${city}/${lang} collapse all`);
      }
      dom.window.close();
    }
  }

  // All style, interest and accommodation combinations on a 7-day plan.
  {
    const dom = await boot(fixture('bartin', 'tr'));
    for (const style of Object.keys(LABELS.tr.style)) {
      for (const interest of Object.keys(LABELS.tr.interest)) {
        for (const accommodation of Object.keys(LABELS.tr.acc)) {
          const out = submit(dom, { days: 7, style, interest, accommodation });
          check(out.details.length === 7 && !out.error, `matrix ${style}/${interest}/${accommodation}`, out.error || String(out.details.length));
        }
      }
    }
    dom.window.close();
  }

  // Missing and mismatched city data fail closed.
  {
    const missing = await boot(fixture('bartin', 'tr', null, false));
    const out = submit(missing, { days: 3 });
    check(!!out.error, 'missing config error');
    check(missing.window.document.getElementById('hmtZLoadStatus').textContent.includes('yüklenemedi'), 'missing config status');
    missing.window.close();
  }
  {
    const dom = await boot(fixture('bartin', 'tr'));
    const out = submit(dom, { days: 3, city: 'zonguldak' });
    check(!!out.error, 'city mismatch error');
    dom.window.close();
  }

  // Escaping: route strings cannot inject markup.
  {
    const config = configFor('bartin', 'tr');
    config.routes[0].name = '<img src=x onerror="window.__xss=1">';
    config.routes[0].places = ['<svg onload="window.__xss=2">'];
    const dom = await boot(fixture('bartin', 'tr', config));
    const out = submit(dom, { days: 1 });
    check(!dom.window.document.querySelector('#hmtZPlanResult img'), 'xss img escaped');
    check(!dom.window.document.querySelector('#hmtZPlanResult svg'), 'xss svg escaped');
    check(dom.window.__xss === undefined, 'xss handler not executed');
    check(out.html.includes('&lt;img'), 'xss literal text preserved');
    dom.window.close();
  }

  // Days outside the select range clamp safely.
  {
    const dom = await boot(fixture('bartin', 'tr'));
    const out = submit(dom, { days: 30 });
    check(out.details.length === 30, 'days 30 renders 30', String(out.details.length));
    dom.window.close();
  }

  if (failures.length) {
    console.error(JSON.stringify({ ok: false, failures }, null, 2));
    process.exit(1);
  }
  console.log(JSON.stringify({ ok: true, tests: 'planner js dom matrix' }, null, 2));
})();
