import { createRequire } from 'node:module';
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';
import { measure, visualTargets, restaurantTargets } from './session.mjs';
import { pinJakartaEvidence } from './cdn.mjs';
import { homeParityIssues } from './home-parity.mjs';
import { englishRestaurantIssues } from './restaurants-acceptance.mjs';

const standardWidths = [320,390,768,1440];
const [phase, root] = process.argv.slice(2);
if (!['baseline','candidate','rollback','diagnose'].includes(phase) || !root || process.argv.length !== 4)
  throw Error('node field.mjs baseline|candidate|rollback|diagnose KANIT_DIZINI');

const diagnose=phase==='diagnose';
const homeOnly=phase==='candidate' && process.env.HMT_CANDIDATE_SCOPE==='home';
const dentistryEnOnly=phase==='candidate' && process.env.HMT_CANDIDATE_SCOPE==='dentistry-en';
const sharedLanguage=phase==='candidate' && process.env.HMT_CANDIDATE_SCOPE==='shared-language';
const restaurantPilot=phase==='baseline' && process.env.HMT_BASELINE_SCOPE==='restaurants';
const restaurantTarget=process.env.HMT_RESTAURANT_TARGET;
const acceptRestaurant=restaurantPilot && restaurantTarget==='en';
const restaurantReference=acceptRestaurant ? JSON.parse(await readFile(new URL('./restaurants-tr-reference.json',import.meta.url),'utf8')) : null;
if (restaurantTarget!==undefined && (!restaurantPilot || !['tr','en'].includes(restaurantTarget)))
  throw Error('HMT_RESTAURANT_TARGET yalnız Restoranlar başlangıç kipinde tr veya en olabilir.');
if (phase==='candidate' && process.env.HMT_CANDIDATE_SCOPE && !homeOnly && !dentistryEnOnly && !sharedLanguage)
  throw Error('HMT_CANDIDATE_SCOPE yalnız home, dentistry-en veya shared-language olabilir.');
if (process.env.HMT_BASELINE_SCOPE && !restaurantPilot)
  throw Error('HMT_BASELINE_SCOPE yalnız baseline restaurants olabilir.');
const requestedWidth=process.env.HMT_HOME_WIDTH;
if (requestedWidth!==undefined && (!homeOnly || !standardWidths.map(String).includes(requestedWidth)))
  throw Error('HMT_HOME_WIDTH yalnız home adayında 320, 390, 768 veya 1440 olabilir.');
const widths=dentistryEnOnly || restaurantPilot ? [390] : requestedWidth===undefined ? standardWidths : [Number(requestedWidth)];
const homeRemaining=process.env.HMT_HOME_INTERACTIONS==='remaining';
const homeInteractions=process.env.HMT_HOME_INTERACTIONS==='1' || homeRemaining;
if (homeInteractions && (!homeOnly || requestedWidth===undefined))
  throw Error('HMT_HOME_INTERACTIONS için tek ana sayfa genişliği gerekli.');
const diagnosticTarget=diagnose ? process.env.HMT_DIAG_TARGET : undefined;
if (diagnosticTarget && !['home-tr','dentistry-tr'].includes(diagnosticTarget))
  throw Error('HMT_DIAG_TARGET yalnız home-tr veya dentistry-tr olabilir.');
const previewTicket=phase==='candidate' || diagnose ? process.env.HMT_PREVIEW_TICKET : undefined;
if ((phase==='candidate' || diagnose) && !/^[0-9a-f]{64}$/.test(previewTicket ?? ''))
  throw Error('Aday koşusu için yönetim ekranından alınan geçici HMT_PREVIEW_TICKET gerekli.');
delete process.env.HMT_PREVIEW_TICKET;

const capture = async (page, folder, initialHTML) => {
  const observations = await page.evaluate(async source => {
    const settled = await Promise.race([
      document.fonts.ready.then(() => true),
      new Promise(resolve => setTimeout(() => resolve(false),6000)),
    ]);
    const heroSelector = 'header.hmtmotion__cover';
    const headings = doc => Array.from(doc.querySelectorAll('h1'), h => ({
      text:h.textContent.trim(),
      visible:doc === document ? h.getBoundingClientRect().height > 0 && getComputedStyle(h).visibility === 'visible' : null,
      topic:h.classList.contains('hmt-seo-topic-heading'),
    }));
    function read(doc) {
      const hero = doc.querySelector(heroSelector);
      const documentLink = selector => Array.from(doc.querySelectorAll(selector), a => ({
        url:a.getAttribute('href'), lang:a.getAttribute('hreflang'),
      }));
      const banners = Array.from(doc.querySelectorAll('[data-hmtcb-position]'), zone => ({
        placement:zone.getAttribute('data-hmtcb-position'),
        title:zone.querySelector('h2')?.textContent.trim(),
        businesses:Array.from(zone.querySelectorAll('.hmtcb-card'), card => ({
          title:card.querySelector('h3')?.textContent.trim() ?? '',
          href:card.querySelector('.hmtcb-link')?.getAttribute('href') ?? '',
          badge:card.querySelector('.hmtcb-badge')?.textContent.trim() ?? '',
        })),
      }));
      const schema = Array.from(doc.querySelectorAll('script[type="application/ld+json"]'), script => {
        try {
          const datum = JSON.parse(script.textContent);
          const entities = datum['@graph'] ?? (Array.isArray(datum) ? datum : [datum]);
          if (!Array.isArray(entities)) return {invalid:true};
          return {entities:entities.map(n=>({type:n['@type'] ?? null,id:n['@id'] ?? null,url:n.url ?? null,
            image:n.primaryImageOfPage ?? n.image ?? null}))};
        } catch { return {invalid:true}; }
      });
      return {lang:doc.documentElement.lang, H1:headings(doc), schema,
        canonical:documentLink('link[rel="canonical"]'), hreflang:documentLink('link[hreflang]'),
        robots:Array.from(doc.querySelectorAll('meta[name="robots" i]'), node => node.content),
        consent:Array.from(doc.querySelectorAll('.cmplz-cookiebanner button.cmplz-btn'),node=>node.textContent.trim()),
        footerLinks:Array.from(doc.querySelectorAll('.hmtmotion__footer a[href]'),node=>node.getAttribute('href')),
        sharedLanguage:doc.querySelectorAll('#hmt-preview-language-css').length,
        restaurant:doc.querySelector('#hmtfood-list') ? {
          cardIds:Array.from(doc.querySelectorAll('#hmtfood-list article.hmtfood__card[id]'),node=>node.id),
          filters:doc.querySelectorAll('.hmtfood__filter button[data-filter]').length,
          showcase:doc.querySelectorAll('#hmtip-topic-guide :is(.hmtfood__featured-card,.hmtcb-card)').length,
          filterKeys:Array.from(doc.querySelectorAll('#hmtip-topic-guide .hmtfood__filter button[data-filter]'),node=>[node.closest('[data-group]')?.dataset.group,node.dataset.filter]),
          sections:Array.from(doc.querySelectorAll('#hmtip-topic-guide > :is(section,aside)[class]'),node=>node.classList[0])
            .filter(cls=>cls!=='hmtcb-zone'),
          titles:Array.from(doc.querySelectorAll('head title'),node=>node.textContent.trim()),
          cards:Array.from(doc.querySelectorAll('#hmtfood-list article.hmtfood__card[id]'),node=>({
            id:node.id,tier:node.classList.contains('hmtfood__card--basic')?'basic':node.classList.contains('hmtfood__card--enhanced')?'enhanced':'unknown',
            grant:[...(node.querySelector('.hmtfood__listing-label')?.classList??[])].find(cls=>cls.startsWith('hmtfood__listing-label--'))?.slice('hmtfood__listing-label--'.length)??'',
            detailLinks:node.querySelectorAll('.hmtfood__action--detail').length,
            websiteLinks:node.querySelectorAll('.hmtfood__web a').length,
            paidRibbon:Boolean(node.querySelector('.hmtfood__ribbon--paid')),
          })),

        } : null,
        hero:{image:hero?.querySelector('img')?.getAttribute('src') ?? null,
          heading:hero?.querySelector('h1,h2')?.textContent.trim() ?? null,
          login:hero?.querySelector('.hmt-hero-login')?.getAttribute('href') ?? null},
        homeFAQ:doc.querySelectorAll('#hmth-home-faq').length,
        homeQuestions:Array.from(doc.querySelectorAll('#hmth-home-faq summary'), node=>node.textContent.trim()),
        homePhotos:Array.from(doc.querySelectorAll('#hmtip-profile .hmth-story-photo img'), node=>node.getAttribute('src')),
        social:Object.fromEntries(['description','og:title','og:locale','og:site_name','og:image','twitter:title','twitter:card','twitter:image']
          .map(key=>[key,Array.from(doc.querySelectorAll(`meta[name="${key}"], meta[property="${key}"]`), node=>node.content)])),
        banners, guides:Array.from(doc.querySelectorAll('#hmtip-topics a[href], .hmt-guide15__grid a[href]'),
          a=>a.getAttribute('href')),
      };
    }
    const hero = document.querySelector(heroSelector);
    const heading = hero?.querySelector('h1,h2');
    const motifNodes = Array.from(document.querySelectorAll('header.hmtmotion__cover, .hmt-dental-heading, [data-hmtcb-position], .hmtmotion__footer'));
    const motifs = motifNodes.slice(0,50).map(node=>({
      className:node.className,
      layers:[...['::before','::after'].map(pseudo=>{
        const style=getComputedStyle(node,pseudo);
        return {pseudo,content:style.content, background:style.backgroundImage,mask:style.maskImage};
      })],
    }));
    return {initial:read(new DOMParser().parseFromString(source,'text/html')), rendered:read(document),
      font:{settled, family:heading ? getComputedStyle(heading).fontFamily : null,
        samples:[400,700].map(weight=>({weight,coversTR:document.fonts.check(weight+' 16px Tienne','ÇĞİÖŞÜçğıöşü')})),
        faces:Array.from(document.fonts).filter(face=>face.family.replace(/['"]/g,'').toLowerCase()==='tienne')
          .map(face=>({weight:face.weight,status:face.status,unicodeRange:face.unicodeRange})),
      },
      motifs, width:innerWidth, overflow:Math.max(0,document.documentElement.scrollWidth-innerWidth),
      timeline:window.hmtAcceptanceTimeline ?? [],
    };
  }, initialHTML);
  const screenshot = await page.screenshot({path:resolve(folder,'viewport.png'), timeout:12000});
  if (!screenshot.length) throw Error('Viewport PNG missing');
  const full = await page.screenshot({path:resolve(folder,'full-page.png'),fullPage:true,timeout:16000});
  if (!full.length) throw Error('Full-page PNG missing');
  return observations;
};

async function checkRestaurantFilters(page, directory) {
  const rows=[];
  try {
    const deny=page.locator('.cmplz-cookiebanner .cmplz-deny').first();
    if (await deny.isVisible()) await deny.click({timeout:3500});
    const cards=await page.locator('#hmtfood-list article.hmtfood__card[id]').evaluateAll(nodes=>
      nodes.map(n=>({id:n.id,district:n.dataset.district,food:n.dataset.food})));
    const visible=()=>page.locator('#hmtfood-list article.hmtfood__card[id]').evaluateAll(nodes=>
      nodes.filter(n=>!n.hidden).map(n=>n.id));
    const filter=(group,value)=>page.locator('.hmtfood__filter').getByRole('button').and(
      page.locator('[data-group="'+group+'"] button[data-filter="'+value+'"]'));
    for (const group of ['district','food']) {
      const key=cards.find(c=>/^[a-z0-9-]+$/.test(c[group]??'') && c[group]!=='all' &&
        cards.some(other=>other[group]!==c[group]))?.[group];
      if (!key) throw Error('No representative '+group+' filter');
      await filter(group,key).click({timeout:5000});
      const actual=await visible();
      const expected=cards.filter(c=>c[group]===key).map(c=>c.id);
      rows.push({group,key,actual,expected,passed:JSON.stringify(actual)===JSON.stringify(expected)&&
        await filter(group,key).getAttribute('aria-pressed')==='true'});
      await filter(group,'all').click({timeout:5000});
      rows.push({group,key:'all',passed:JSON.stringify(await visible())===JSON.stringify(cards.map(c=>c.id))});
    }
  } catch (error) {
    rows.push({passed:false,error:String(error.message).split('\n')[0]});
  }
  await writeFile(resolve(directory,'restaurant-filters.json'),JSON.stringify(rows,null,2));
  return rows.length===4 && rows.every(row=>row.passed) ? [] : ['restaurant-filter-interaction'];
}

async function checkEnglishConsent(page) {
  const state={};
    const consent=page.locator('.cmplz-cookiebanner[role="dialog"]').first();
    try {
      await consent.locator('.cmplz-view-preferences').click({timeout:5000});
      await consent.locator('.cmplz-save-preferences').waitFor({state:'visible',timeout:3500});
      state.preferences=true;
      const choice=async (action,value)=>{
        await consent.locator('.cmplz-'+action).click({timeout:5000});
        await page.waitForFunction(expected=>document.cookie.split(';').some(cookie=>
          cookie.trim()==='cmplz_marketing='+expected),value,{timeout:5000});
        await consent.waitFor({state:'hidden',timeout:5000});
        state[action]=true;
      };
      await choice('deny','deny');
      const reopen=page.locator('#cmplz-manage-consent button[aria-controls].cmplz-show');
      await reopen.waitFor({state:'visible',timeout:5000});
      state.reopenVisible=true;
      await reopen.click({timeout:5000});
      await consent.waitFor({state:'visible',timeout:5000});
      state.reopened=true;
      await choice('accept','allow');
    } catch (error) {
      state.error=String(error.message).split('\n')[0];
    }
  return state;
}

async function checkHomeInteractions(page, folder, url) {
  const checks={images:[],consent:{},login:[],sectorLabels:[]};
  const failures=[];
  const images=page.locator('.hmtip--motion img[loading="lazy"]');
  for (const image of homeRemaining ? [] : await images.all()) {
    const source=await image.getAttribute('src');
    try {
      await image.scrollIntoViewIfNeeded({timeout:4000});
      const decoded=await image.evaluate(img=>Promise.race([
        img.decode().then(()=>img.complete && img.naturalWidth>0,()=>false),
        new Promise(resolve=>setTimeout(()=>resolve(false),5000)),
      ]));
      checks.images.push({source,loaded:decoded});
    } catch {
      checks.images.push({source,loaded:false});
    }
  }
  if (!homeRemaining && (!checks.images.length || checks.images.some(im=>!im.loaded))) failures.push('lazy-images');
  if (new URL(url).pathname.includes('/en/')) {
    checks.sectorLabels=await page.locator('[data-hmtcb-position] .hmtcb-type').allTextContents();
    const expected=['Private Clinics','Economy & Industrial Zones','Pharmacies','Transport','Accommodation','Restaurants'];
    if (checks.sectorLabels.length!==expected.length ||
        expected.some(label=>!checks.sectorLabels.map(text=>text.trim()).includes(label))) failures.push('sector-labels');
    checks.consent=await checkEnglishConsent(page);
    if (!checks.consent.accept) failures.push('consent-controls');
    const loginTargets=[
      ['hero','.hmt-hero-login','/hmt-test/sign-in-2/'],
      ['business-banner','.hmth-cta-login','/hmt-test/sign-in-2/'],
      ['footer','.hmtmotion__footer .hmtmotion__button--outline','/hmt-test/kontrol-paneli/'],
    ];
    for (const [placement,selector,path] of homeRemaining ? [] : loginTargets) {
      const anchor=page.locator(selector);
      let clicked=false;
      try {
        const href=new URL(await anchor.getAttribute('href'),url);
        if (href.href!==new URL(path,url).href) throw Error('unexpected login target');
        await anchor.evaluate(el=>el.addEventListener('click',event=>{
          event.preventDefault();
          if (event.isTrusted) el.dataset.hmtAcceptanceClicked='1';
        },{once:true,capture:true}));
        await anchor.click({timeout:5000});
        clicked=await anchor.getAttribute('data-hmt-acceptance-clicked')==='1' && page.url()===url;
      } catch {}
      checks.login.push({placement,path,clicked});
    }
    if (checks.login.some(link=>!link.clicked)) failures.push('business-login-controls');
  }
  await writeFile(resolve(folder,'interaction.json'),JSON.stringify(checks,null,2));
  return failures;
}

process.umask(0o077);
await mkdir(resolve(root),{recursive:true});
const out=resolve(root,phase);
await mkdir(out);
const getLibrary=createRequire(resolve(process.cwd(),'package.json'));
const {chromium}=getLibrary('playwright');
const jakartaPins=!diagnose && process.env.HMT_JAKARTA_CSS ? pinJakartaEvidence(await readFile(process.env.HMT_JAKARTA_CSS,'utf8')) : undefined;
const browser=await chromium.launch({executablePath:process.env.HMT_CHROMIUM_PATH||undefined,
  args:['--dns-prefetch-disable','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE hellomyturkiye.com',
    '--force-webrtc-ip-handling-policy=disable_non_proxied_udp']});
const results=[];
const homeCandidate=new Map();
try {
  for (const [target,url] of Object.entries(restaurantPilot ? restaurantTargets : visualTargets).filter(([key])=>
    restaurantPilot ? !restaurantTarget || key==='restaurants-'+restaurantTarget :
    sharedLanguage ? ['home-en','dentistry-en','dentistry-tr'].includes(key) :
    dentistryEnOnly ? key==='dentistry-en' : homeRemaining ? key==='home-en' : homeOnly ? key.startsWith('home-') :
    (!diagnose || (diagnosticTarget ? key===diagnosticTarget : ['home-tr','dentistry-tr'].includes(key)))))
    for (const width of diagnose?[390]:widths) {
    if (sharedLanguage && ((target==='dentistry-tr' && width!==390) || (target==='home-en' && width===390))) continue;
    const folder=resolve(out,target+'-'+width);
    await mkdir(folder);
    try {
      const afterCapture=acceptRestaurant ? checkRestaurantFilters : homeInteractions ? (page,dir)=>checkHomeInteractions(page,dir,url)
        : sharedLanguage && target==='dentistry-en' && width===390 ? async (page,dir)=>{
          const consent=await checkEnglishConsent(page);
          await writeFile(resolve(dir,'interaction.json'),JSON.stringify({consent},null,2));
          return consent.accept ? [] : ['consent-controls'];
        } : undefined;
      const e=await measure(browser,width,url,folder,{jakartaPins,capture,previewTicket,diagnose,afterCapture,restaurantPilot});
      if (diagnose) {
        results.push({target,width,status:'diagnosed',...e});
        console.log(JSON.stringify({target,...e}));
        continue;
      }
      const failures=[...(e.interactionFailures??[])];
      if (e.criticalIssues.length) failures.push('critical-resource');
      if (e.width!==width || e.overflow>0) failures.push('viewport-or-overflow');
      if (sharedLanguage) {
        const en=target.endsWith('-en');
        for (const layer of [e.initial,e.rendered]) {
          if (layer.sharedLanguage!==(en?1:0)) failures.push('shared-presentation-scope');
          const labels=en?['Accept','Deny','View preferences','Save preferences']:
            ['Kabul et','Reddet','Tercihleri görüntüle','Tercihleri kaydet'];
          if (labels.some(label=>!layer.consent.includes(label))) failures.push('shared-consent-language');
          const paths=en?['/en/privacy-policy/','/en/cookie-policy/','/en/terms-and-conditions/','/en/about-us/','/en/contact-us/']:
            ['/gizlilik-politikasi/','/cerez-politikasi-ab/','/kullanim-kosullari/','/hakkimizda/','/iletisim/'];
          if (paths.some(path=>layer.footerLinks.filter(href=>href==='https://hellomyturkiye.com/hmt-test'+path).length!==1))
            failures.push('shared-footer-links');
        }
      }
      if (restaurantPilot) {
        for (const layer of [e.initial,e.rendered]) {
          const restaurant=layer.restaurant;
          if (!restaurant?.filters || !restaurant.showcase) failures.push('restaurants-renderer');
          if (!restaurant?.cardIds.length) failures.push('restaurants-directory-empty');
          else if (new Set(restaurant.cardIds).size!==restaurant.cardIds.length) failures.push('restaurants-directory-duplicate');
        }
        if (JSON.stringify(e.initial.restaurant?.cardIds)!==JSON.stringify(e.rendered.restaurant?.cardIds))
          failures.push('restaurants-directory-first-html');
        if (acceptRestaurant) failures.push(...englishRestaurantIssues(e,restaurantReference,restaurantTargets));
        results.push({target,width,status:failures.length?'needs-review':'captured',failures,htmlSha256:e.htmlSha256});
        console.log(target,width,results.at(-1).status);
        continue;
      }
      if (homeRemaining) {
        results.push({target,width,status:failures.length?'needs-review':'captured',failures,htmlSha256:e.htmlSha256});
        console.log(target,width,results.at(-1).status);
        continue;
      }
      if (!e.font.settled || !/Tienne/i.test(e.font.family ?? '') || ![400,700].every(weight=>e.font.faces.some(f=>f.status==='loaded' && Number(f.weight)===weight))) failures.push('font');
      if (!e.initial.robots.some(value=>/\bnoindex\b/i.test(value))) failures.push('robots');
      for (const layer of [e.initial,e.rendered]) {
        if (layer.lang.toLowerCase().split('-')[0]!==target.split('-').at(-1)) failures.push('document-language');
        if (layer.canonical.length!==1 || layer.canonical[0].url!==url) failures.push('canonical');
        const family=target.split('-')[0];
        for (const lang of ['tr','en']) {
          const entries=layer.hreflang.filter(link=>link.lang?.toLowerCase().split('-')[0]===lang);
          if (entries.length!==1 || entries[0].url!==visualTargets[family+'-'+lang]) failures.push('hreflang-'+lang);
        }
        if (layer.schema.some(block=>block.invalid)) failures.push('schema-json');
        if (phase==='candidate' && family==='dentistry') {
          const pages=layer.schema.flatMap(block=>block.entities ?? []).filter(entity=>
            [entity.type].flat().some(type=>['WebPage','CollectionPage'].includes(type)));
          if (pages.length!==1 || pages[0].url!==url) failures.push('dentistry-schema-page-owner');
          for (const [key,values] of Object.entries(layer.social)) {
            if (values.length!==1 || !values[0].trim()) failures.push('dentistry-social-'+key);
          }
          if (['og:image','twitter:image'].some(key=>layer.social[key][0]!==layer.hero.image))
            failures.push('dentistry-social-cover');
        }
      }
      if (phase==='candidate' && target.startsWith('dentistry-')) {
        if (e.initial.H1.length!==1 || !e.initial.H1[0].topic || e.rendered.H1.filter(h=>h.visible && h.topic).length!==1)
          failures.push('candidate-dentistry-h1');
      }
      if (phase==='candidate' && target.startsWith('home-')) {
        homeCandidate.set(target+'-'+width,e);
        if (e.initial.H1.length!==1 || e.rendered.H1.filter(h=>h.visible).length!==1)
          failures.push('candidate-home-h1');
        for (const layer of [e.initial,e.rendered]) {
          const pages=layer.schema.flatMap(block=>block.entities??[]).filter(entity=>
            [entity.type].flat().some(type=>['WebPage','CollectionPage'].includes(type)));
          if (pages.length!==1 || pages[0].url!==url ||
              pages[0].image!==layer.hero.image) failures.push('candidate-home-schema');
          for (const [key,values] of Object.entries(layer.social)) {
            if (values.length!==1 || !values[0].trim()) failures.push('home-social-'+key);
          }
          if (['og:image','twitter:image'].some(key=>layer.social[key][0]!==layer.hero.image))
            failures.push('home-social-cover');
        }
        if (e.initial.homeFAQ!==1 || !e.initial.hero.login || !e.initial.hero.image?.includes('hmt-zonguldak-ana-kapak-neslihan.jpg') ||
            !['middle','bottom'].every(position=>e.initial.banners.filter(b=>b.placement===position).length===1))
          failures.push('candidate-home-first-html');
      }
      results.push({target,width,status:failures.length?'needs-review':'captured',failures:[...new Set(failures)],htmlSha256:e.htmlSha256});
    } catch(error) {
      results.push({target,width,status:'failed',error:(previewTicket ? String(error.message).split(previewTicket).join('[preview key removed]') : String(error.message)).split('\n')[0]});
    }
    console.log(target,width,results.at(-1).status);
  }
} finally {
  await browser.close();
  if (phase==='candidate' && !homeRemaining && !dentistryEnOnly && !sharedLanguage) {
    for (const width of widths) {
      const issues=homeParityIssues(homeCandidate.get('home-tr-'+width),homeCandidate.get('home-en-'+width));
      if (!issues.length) continue;
      for (const row of results.filter(r=>r.width===width&&r.target.startsWith('home-')&&r.status!=='failed')) {
        row.status='needs-review';
        row.failures=[...new Set([...row.failures,...issues])];
      }
      console.log('home-pair',width,'needs-review',issues.join(', '));
    }
  }
  await writeFile(resolve(out,'result.json'),JSON.stringify({phase,browser:browser.version(),widths:diagnose?[390]:widths,results,
    acceptance:'manual-visual-and-schema-review-required'},null,2));
}
if (results.some(r=>r.status!==(diagnose?'diagnosed':'captured'))) process.exitCode=1;
