import assert from 'node:assert/strict';
import { isDeepStrictEqual } from 'node:util';
import { fontPolicy } from './cdn.mjs';
import { createHash } from 'node:crypto';
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { createRequire } from 'node:module';
import { resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const origin = 'https://hellomyturkiye.com';
const targets = {
  tr: origin + '/hmt-test/sehirler/zonguldak/?hmt_konu=dentistry',
  en: origin + '/hmt-test/en/cities/zonguldak/?hmt_konu=dentistry',
};
const control = url => url + '&hmt_acceptance_control=1';
const scopeControls = {
  'bartin-tr': origin + '/hmt-test/sehirler/bartin/',
  'zonguldak-egitim-tr': origin + '/hmt-test/sehirler/zonguldak/?hmt_konu=education',
};
const documents = new Set([
  ...Object.values(targets).flatMap(url => [url, control(url)]),
  ...Object.values(scopeControls),
]);
const widths = [390, 768, 1440];
const social = ['twitter:title', 'twitter:card', 'og:locale', 'og:site_name'];
const hash = body => createHash('sha256').update(body).digest('hex');

export function permits(raw, method, navigation, resource) {
  let url;
  try { url = new URL(raw); } catch { return false; }
  if (url.origin !== origin || url.username || url.password || method !== 'GET') return false;
  if (/%|\\/.test(url.pathname)) return false;
  if (navigation || resource === 'document') return documents.has(url.href);
  const asset = /^\/hmt-test\/(?:wp-content\/(?:plugins|themes|uploads)|wp-includes)\/[^?]+\.(?:css|m?js|png|jpe?g|webp|avif|gif|svg|ico|woff2?|ttf|otf)$/i;
  return ['stylesheet', 'script', 'image', 'font'].includes(resource) && asset.test(url.pathname);
}

function collect(html) {
  const doc = html === null ? document : new DOMParser().parseFromString(html, 'text/html');
  const all = selector => [...doc.querySelectorAll(selector)];
  const attr = (selector, name) => all(selector).map(e => e.getAttribute(name));
  const clean = e => e.textContent.replace(/\s+/g, ' ').trim();
  const meta = {};
  for (const element of all('head meta')) {
    const k = element.getAttribute('name') || element.getAttribute('property') || '';
    if (/^(?:description$|robots$|og:|twitter:)/i.test(k)) (meta[k.toLowerCase()] ??= []).push(element.content);
  }
  const hero = doc.querySelector('.hmtmotion__cover');
  const heading = hero?.querySelector('h1,h2');
  const box = heading?.getBoundingClientRect();
  const css = html === null && heading ? getComputedStyle(heading) : null;
  const cards = all('article.hmtfood__card[id]').map(e => [e.id, clean(e)]);
  return {
    title: all('head title').map(clean), h1: all('h1').map(clean), meta,
    canonical: attr('head link[rel="canonical"]', 'href'),
    hreflang: all('head link[hreflang]').map(e => [e.hreflang, e.getAttribute('href')]).sort(),
    ld: all('script[type="application/ld+json"]').map(e => {
      try { return JSON.parse(e.textContent); } catch { return null; }
    }),
    owner: all('#hmt-topic-seo-owner').length,
    cover: hero?.querySelector('img')?.getAttribute('src') ?? null,
    heading: heading ? clean(heading) : null,
    cards,
    visual: css ? {
      font: css.fontFamily, size: css.fontSize, weight: css.fontWeight, color: css.color,
      width: Math.round(box.width), height: Math.round(box.height),
      visible: box.height > 0 && css.visibility !== 'hidden' && css.display !== 'none',
      overflow: doc.documentElement.scrollWidth - innerWidth,
    } : null,
  };
}

const seo = ({title,h1,meta,canonical,hreflang,ld,owner,cover,heading,cards}) =>
  ({title,h1,meta,canonical,hreflang,ld,owner,cover,heading,cards});

export function seoDifferences(initial, dom) {
  const a = seo(initial), b = seo(dom);
  const diffs = [];
  const add = (field, before, after) => {
    if (!isDeepStrictEqual(before,after)) diffs.push({field,initial:before,dom:after});
  };
  for (const key of Object.keys(a)) if (key !== 'meta') add(key,a[key],b[key]);
  for (const key of [...new Set([...Object.keys(a.meta),...Object.keys(b.meta)])].sort())
    add('meta.'+key,a.meta[key]??[],b.meta[key]??[]);
  return diffs;
}

const educationImageFields = new Set(['meta.og:image','meta.twitter:image']);
export function checkSeoLayers(e, before, education=false) {
  const differences = seoDifferences(e.initial,e.dom);
  if (before) {
    assert.deepEqual(seo(e.initial),seo(before.initial),'İlk HTML başlangıç imzası değişti');
    assert.deepEqual(seo(e.dom),seo(before.dom),'Render DOM başlangıç imzası değişti');
    assert.equal(e.xRobotsTag,before.xRobotsTag,'X-Robots-Tag değişti');
  }
  assert.ok(differences.every(d => education && educationImageFields.has(d.field)),
    'İlk HTML ile DOM imzası arasında beklenmeyen SEO farkı');
  return differences;
}

function compareBaseline(e, previous) {
  const snapshot = e.initial;
  assert.deepEqual(snapshot.title, [previous.title]);
  assert.deepEqual(snapshot.h1, previous.h1);
  assert.deepEqual(snapshot.canonical, [previous.canonical]);
  assert.deepEqual(snapshot.hreflang, [...previous.hreflang].sort());
  assert.equal(snapshot.meta.robots?.join(', '), previous.robots);
  assert.equal(snapshot.ld.length, previous.schemaBlocks);
  assert.equal(snapshot.cards.length, previous.visibleBusinessCards);
  for (const key of social) assert.equal(snapshot.meta[key]?.length, 2, key);
  assert.equal(snapshot.owner, 0);
}

function verifyPilot(e, before) {
  const s = e.initial;
  assert.equal(s.owner, 1);
  assert.equal(s.title.length, 1);
  assert.deepEqual(s.title, before.initial.title);
  assert.deepEqual(s.canonical, [e.url]);
  assert.deepEqual(s.hreflang, Object.entries(targets).sort());
  assert.deepEqual(s.h1, [before.initial.heading]);
  assert.ok(e.dom.visual?.visible);
  assert.deepEqual(s.cards, before.initial.cards);
  assert.equal(s.cover, before.initial.cover);
  assert.ok(s.cover && !s.cover.includes('Unknown-1.jpeg'));
  for (const key of ['description', 'robots', ...social, 'og:title', 'og:description', 'og:url', 'og:image', 'twitter:description', 'twitter:image']) {
    assert.equal(s.meta[key]?.length, 1, key);
    assert.ok(s.meta[key][0].trim(), key);
  }
  for (const [key, values] of Object.entries(s.meta)) {
    if (key !== 'og:locale:alternate') assert.equal(values.length, 1, key);
  }
  assert.equal(s.meta['og:url'][0], e.url);
  for (const key of ['og:title','twitter:title']) assert.equal(s.meta[key][0],s.title[0]);
  for (const key of ['og:description','twitter:description']) assert.equal(s.meta[key][0],s.meta.description[0]);
  const lang = e.url === targets.tr ? 'tr' : 'en';
  assert.equal(s.meta['og:locale'][0],lang === 'tr' ? 'tr_TR' : 'en_US');
  assert.deepEqual(s.meta['og:locale:alternate'],[lang === 'tr' ? 'en_US' : 'tr_TR']);
  assert.equal(s.meta['twitter:card'][0],'summary_large_image');
  assert.equal(s.meta['og:image'][0], s.cover);
  assert.equal(s.meta['twitter:image'][0], s.cover);
  const robots = s.meta.robots[0].toLowerCase().split(/\s*,\s*/);
  assert.ok(robots.includes('noindex') && robots.includes('nofollow'));
  assert.ok(!robots.includes('index') && !robots.includes('follow'));
  assert.ok(s.ld.length > 0 && s.ld.every(Boolean));
  const nodes = s.ld.flatMap(block => block['@graph'] ?? [block]);
  const pages = nodes.filter(n => [].concat(n['@type']).some(t => ['WebPage','CollectionPage'].includes(t)));
  assert.equal(pages.length, 1);
  assert.equal(pages[0]['@type'], 'CollectionPage');
  assert.equal(pages[0].url, e.url);
  const images = nodes.filter(n => n['@id'] === pages[0].primaryImageOfPage?.['@id']);
  assert.equal(images.length, 1);
  assert.equal(images[0].url, s.cover);
  const lists = nodes.filter(n => n['@type'] === 'ItemList' && n['@id'] === e.url + '#business-list');
  if (s.cards.length) {
    assert.equal(lists.length, 1);
    assert.equal(lists[0].numberOfItems, s.cards.length);
    assert.equal(lists[0].itemListElement.length, s.cards.length);
    const itemUrls = lists[0].itemListElement.map(row => row.item?.['@id'] ?? row.item?.url ?? row.url);
    assert.deepEqual(itemUrls, s.cards.map(([id]) => e.url + '#' + id));
  } else {
    assert.equal(lists.length, 0);
  }
  const vis = e.dom.visual;
  const old = before.dom.visual;
  assert.ok(vis && old && /Tienne/i.test(vis.font));
  for (const key of ['font', 'size', 'weight', 'color']) assert.equal(vis[key], old[key], key);
  for (const key of ['width', 'height']) assert.ok(Math.abs(vis[key] - old[key]) <= 2, key);
  assert.ok(vis.overflow <= Math.max(old.overflow, 1));
}

export async function measure(browser, width, url, directory, request = {
  fetch: route => route.fetch({maxRedirects:0, maxRetries:0, timeout:15000}),
  fulfill: (route,response) => route.fulfill({response}),
}) {
  const context = await browser.newContext({viewport:{width,height:900}, serviceWorkers:'block', acceptDownloads:false});
  const blocked = [], assetErrors = [], cdnResponses = [], pending = new Set();
  const cdn = fontPolicy(request.cdnTransport);
  try {
    await context.routeWebSocket('**/*', ws => ws.close());
    await context.route('**/*', async route => {
      const task = (async () => {
        const req = route.request();
        const u = req.url();
        const type = req.resourceType();
        if (cdn.permits(u,req.method(),req.isNavigationRequest(),type)) {
          const record = {url:u,type,status:null};
          cdnResponses.push(record);
          try {
            await route.fulfill(await cdn.load(u,type,record));
          } catch (error) {
            const reason = String(error.message ?? error);
            record.error = reason;
            assetErrors.push({url:u,type,status:record.status,reason});
            await route.abort('failed').catch(() => {});
          }
          return;
        }
        if (!permits(u, req.method(), req.isNavigationRequest(), type)) {
          blocked.push({url:u, type});
          await route.abort('blockedbyclient').catch(() => {});
          return;
        }
        try {
          const res = await request.fetch(route);
          if (res.status() >= 300 && res.status() < 400) {
            assetErrors.push({url:u,status:res.status(),type,reason:'redirect blocked'});
            await res.dispose();
            await route.abort('blockedbyclient');
            return;
          }
          try {
            if (!res.ok()) assetErrors.push({url:u,status:res.status(),type});
            await request.fulfill(route,res);
          } finally { await res.dispose(); }
        } catch (error) {
          assetErrors.push({url:u,type,reason:String(error).split('\n')[0]});
          await route.abort('failed').catch(() => {});
        }
      })();
      pending.add(task);
      try { await task; } finally { pending.delete(task); }
    });
    const page = await context.newPage();
    const response = await page.goto(url, {waitUntil:'load', timeout:40000});
    assert.equal(response?.status(), 200);
    assert.equal(page.url(), url);
    assert.equal(new URL(response.url()).href, url);
    const body = await response.body();
    const html = body.toString('utf8');
    await writeFile(resolve(directory,'initial.html'),body);
    const initial = await page.evaluate(collect, html);
    await page.evaluate(() => document.fonts.ready.then(() => true));
    const png = await page.screenshot({path:resolve(directory,'viewport.png'),timeout:12000});
    const screenshot = await page.evaluate(async data => {
      const bytes = Uint8Array.from(atob(data), c => c.charCodeAt(0));
      const bitmap = await createImageBitmap(new Blob([bytes],{type:'image/png'}));
      const size = [bitmap.width, bitmap.height]; bitmap.close(); return size;
    }, png.toString('base64'));
    assert.deepEqual(screenshot,[width,900]);
    const dom = await page.evaluate(collect, null);
    await writeFile(resolve(directory,'rendered.html'), await page.content());
    const loaded = !dom.cover || await page.locator('.hmtmotion__cover img').first()
      .evaluate(e => e.complete && e.naturalWidth > 0);
    const fonts = await page.evaluate(() => [...document.fonts].map(({family,weight,status})=>({family,weight,status})));
    const critical = new Set(['stylesheet','font','document']);
    const networkIssues = [...blocked,...assetErrors].filter(x => critical.has(x.type));
    if (!loaded) networkIssues.push({type:'image',url:dom.cover,reason:'Kapak görseli yüklenmedi'});
    const e = {url,width,initial,dom,status:response.status(),xRobotsTag:await response.headerValue('x-robots-tag'),
      htmlSha256:hash(body),screenshotSha256:hash(png),screenshot,blocked,assetErrors,cdnResponses,fonts,
      networkIssues,seoDifferences:seoDifferences(initial,dom)};
    await writeFile(resolve(directory,'evidence.json'),JSON.stringify(e,null,2));
    return e;
  } finally {
    await context.close();
    await Promise.allSettled([...pending]);
    await writeFile(resolve(directory,'requests.json'),JSON.stringify({blocked,assetErrors,cdnResponses},null,2));
  }
}

async function main() {
  const [phase, output] = process.argv.slice(2);
  assert.ok(['baseline','pilot','rollback'].includes(phase) && output, 'node accept.mjs baseline|pilot|rollback KANIT_DIZINI');
  process.umask(0o077);
  const base = resolve(output);
  await mkdir(base,{recursive:true});
  await mkdir(resolve(base,phase)); // Never overwrite an earlier run.
  const baseline = JSON.parse(await readFile(new URL('./BASELINE-9C.json',import.meta.url)));
  const req = createRequire(resolve(process.cwd(),'package.json'));
  const { chromium } = req('playwright');
  const result = {suiteVersion:'1.1.1',phase,time:new Date().toISOString(),browser:null,measurements:[]};
  for (const [lang,url] of Object.entries(targets)) for (const width of widths)
    for (const mode of ['pilot-target','scope-control'])
      result.measurements.push({lang,width,mode,status:'pending'});
  for (const [target,url] of Object.entries(scopeControls))
    for (const width of widths)
      result.measurements.push({lang:'tr',target,url,width,mode:'scope-control',status:'pending'});
  let browser;
  try {
    if (phase !== 'baseline') {
      const registered = JSON.parse(await readFile(resolve(base,'baseline','result.json')));
      const { measurements, suiteVersion } = registered;
      const signature = rows => rows.map(({lang,target,width,mode,url}) => [lang,target,width,mode,url]);
      assert.equal(suiteVersion,result.suiteVersion,'1.1.1 başlangıç koşusu gerekli');
      assert.deepEqual(signature(measurements),signature(result.measurements),'Başlangıç kapsamı eşleşmedi');
      assert.ok(measurements.every(m => m.status === 'completed'),'Başlangıç koşusu tamamlanmamış');
    }
    browser = await chromium.launch({
      executablePath:process.env.HMT_CHROMIUM_PATH || undefined,
      args:['--dns-prefetch-disable','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE hellomyturkiye.com',
        '--force-webrtc-ip-handling-policy=disable_non_proxied_udp'],
    });
    result.browser = browser.version();
    for (const row of result.measurements) {
      const id = [row.target ?? row.lang,row.width,row.mode].join('-');
      try {
        const folder = resolve(base,phase,id);
        await mkdir(folder);
        const url = row.url ?? (row.mode === 'scope-control' ? control(targets[row.lang]) : targets[row.lang]);
        const e = await measure(browser,row.width,url,folder);
        const education = row.target === 'zonguldak-egitim-tr';
        const before = phase === 'baseline' ? null :
          JSON.parse(await readFile(resolve(base,'baseline',id,'evidence.json')));
        row.httpStatus=e.status;
        row.networkIssues=e.networkIssues;
        row.seoDifferences=e.seoDifferences;
        if (education) row.educationFinding = {state:'open',observed:e.seoDifferences.filter(d=>educationImageFields.has(d.field))};
        const seoErrors=[];
        try {
          checkSeoLayers(e,phase === 'pilot' && row.mode === 'pilot-target' ? null : before,education);
          if (phase === 'baseline') {
            if (row.mode === 'pilot-target') compareBaseline(e,baseline[row.lang]);
            else {
              assert.equal(e.initial.owner,0);
              assert.equal(e.initial.title.length,1,'Kontrol belgesi başlıksız');
              if (row.target) {
                assert.equal(e.initial.canonical.length,1,'Kontrol belgesi canonical taşımıyor');
                assert.equal(new URL(e.initial.canonical[0]).pathname,new URL(url).pathname,'Kontrol sayfası farklı');
              }
            }
          } else {
            if (phase === 'pilot' && row.mode === 'pilot-target') verifyPilot(e,before);
            else assert.equal(e.initial.owner,0);
          }
        } catch (error) { seoErrors.push(error.message); }
        row.seoErrors=seoErrors;
        row.status=e.networkIssues.length || seoErrors.length ? 'failed' : 'completed';
      } catch (error) {
        row.status='failed';
        row.error=String(error.stack ?? error);
      }
      console.log(row.target ?? row.lang,row.width,row.mode,row.status);
    }
  } catch (error) {
    result.error = String(error.stack ?? error);
    throw error;
  } finally {
    await browser?.close();
    await writeFile(resolve(base,phase,'result.json'),JSON.stringify(result,null,2));
  }
  if (result.measurements.some(row => row.status !== 'completed')) process.exitCode=1;
}

if (process.argv[1] && fileURLToPath(import.meta.url) === resolve(process.argv[1])) {
  main().catch(error=>{console.error(error); process.exitCode=1;});
}
