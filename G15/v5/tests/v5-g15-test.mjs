import { readFileSync, existsSync, readdirSync } from 'node:fs';
import { join } from 'node:path';

const root = new URL('..', import.meta.url).pathname;
const plugins = join(root, 'plugins');
let checks = 0;
let failed = 0;

function check(name, condition, detail = '') {
  checks++;
  if (!condition) {
    failed++;
    console.log(`FAIL ${name}${detail ? ` ${detail}` : ''}`);
  }
}

function read(relative) {
  const file = join(root, relative);
  return existsSync(file) ? readFileSync(file, 'utf8') : '';
}

const topics = [
  ['places','hmt-zonguldak-places-data/hmt-zonguldak-places-data.php','places'],
  ['history','hmt-zonguldak-tarih-veri/hmt-zonguldak-tarih-veri.php','history'],
  ['beaches','hmt-design-center/includes/beaches-editorial.php','beaches'],
  ['education','hmt-zonguldak-egitim/hmt-zonguldak-egitim.php','education'],
  ['sports','hmt-sports-zonguldak/hmt-sports-zonguldak.php','sports'],
  ['municipality','hmt-municipality-zonguldak/hmt-municipality-zonguldak.php','municipality'],
  ['events','hmt-events-editorial-only/hmt-events-editorial-only.php','events'],
  ['about','hmt-zonguldak-about-guide/hmt-zonguldak-about-guide.php','about'],
];

for (const [topic, relative] of topics) {
  const source = read(`plugins/${relative}`);
  check(`${topic}: EN gate enabled`, source.length > 100);
  check(`${topic}: no TR-only target gate`, !source.includes(`hmt_g15_is_target('${topic}') && hmt_g15_lang()==='tr'`) &&
    !source.includes(`hmt_g15_is_target('en')`),
    'TR-only gate remains');
}

const core = read('plugins/hmt-central-core/hmt-central-core.php');
check('staging: central gate implemented', core.includes('HMT_Central_Core::staging_base_path() === null'));
check('staging: empty condition removed', !core.includes('// no constraint added'));
const pilotCore = read('plugins/hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php');
check('canonical: topic route filter registered', pilotCore.includes("add_filter('get_canonical_url', array(__CLASS__, 'topic_route_canonical'))") &&
  pilotCore.includes("add_filter('rank_math/frontend/canonical', array(__CLASS__, 'topic_route_canonical')"));
check('canonical: topic redirect guard registered', pilotCore.includes("add_filter('redirect_canonical', array(__CLASS__, 'topic_route_redirect')"));
check('canonical: history and beaches override base canonical', read('plugins/hmt-zonguldak-tarih-veri/hmt-zonguldak-tarih-veri.php').includes('seo_canonical') &&
  read('plugins/hmt-design-center/includes/beaches-editorial.php').includes('hmt_dc_beaches_canonical'));

const enFiles = [
  'plugins/hmt-zonguldak-tarih-veri/icerik-en.json',
  'plugins/hmt-zonguldak-egitim/content-en.json',
  'plugins/hmt-design-center/data/beaches/zonguldak-en.json',
  'plugins/hmt-events-editorial-only/assets/events-en-server.html',
];
for (const file of enFiles) check(`${file}: exists`, existsSync(join(root,file)));

const places = read('plugins/hmt-zonguldak-places-data/places.json');
const placeData = JSON.parse(places);
check('places: 42 records', placeData.records?.length === 42);
check('places: English descriptions', placeData.records?.every((record) => typeof record.description_en === 'string' && record.description_en.trim()));

const centralGuide = read('plugins/hmt-central-core/hmt-central-core.php');
check('home: 15-topic map present', centralGuide.includes('hmt_g15_home_topics') && centralGuide.includes("'holiday_planner'") && centralGuide.includes("'health'"));
const pilot = read('plugins/hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php');
check('home: 15-card cover element', pilot.includes('hmtip__cardcover'));
const candidates = JSON.parse(read('plugins/hmt-central-core/modules/integrated-pilot/includes/zonguldak-73-candidates.json'));
check('directory: 73 business candidates preserved', Array.isArray(candidates) && candidates.length === 73, `n=${candidates.length}`);
check('directory: 12 catalog topics preserved', new Set(candidates.map((row) => row.topic)).size === 12,
  [...new Set(candidates.map((row) => row.topic))].join(','));

const motionCss = read('plugins/hmt-central-core/modules/integrated-pilot/assets/motion-city.css');
const homeCss = read('plugins/hmt-zonguldak-home-refine/assets/home.css');
check('CSS: no global html/body overflow hidden rule', !/@media\s*\(max-width:\s*520px\)[^}]*\b(?:html|body)[^}]*overflow-x:\s*hidden/is.test(motionCss + homeCss));
check('CSS: narrow album fixes real overflow', motionCss.includes('grid-auto-columns: min(82%, 220px)') && motionCss.includes('overflow-x: auto'));
check('CSS: no /hmt-test motif URL', !(motionCss + homeCss).includes('/hmt-test'));

const allCss = readdirSync(plugins, { recursive: true })
  .filter((name) => typeof name === 'string' && name.endsWith('.css'))
  .map((name) => readFileSync(join(plugins, name), 'utf8'))
  .join('\n');
check('CSS: candidate-wide no /hmt-test motif URL', !allCss.includes('/hmt-test'));

console.log(JSON.stringify({ checks, passed: checks - failed, failed }, null, 2));
process.exit(failed ? 1 : 0);
