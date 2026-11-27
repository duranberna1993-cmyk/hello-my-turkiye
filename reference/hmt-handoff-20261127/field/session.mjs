import assert from 'node:assert/strict';
import { fontPolicy } from './cdn.mjs';
import { createHash, randomBytes } from 'node:crypto';
import { writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const origin = 'https://hellomyturkiye.com';
const targets = {
  'home-tr': origin + '/hmt-test/sehirler/zonguldak/',
  'home-en': origin + '/hmt-test/en/cities/zonguldak/',
  'dentistry-tr': origin + '/hmt-test/sehirler/zonguldak/?hmt_konu=dentistry',
  'dentistry-en': origin + '/hmt-test/en/cities/zonguldak/?hmt_konu=dentistry',
};
export const visualTargets = Object.freeze(targets);
const documents = new Set(Object.values(targets));
export const restaurantTargets = Object.freeze({
  'restaurants-tr': targets['home-tr']+'?hmt_konu=restaurants',
  'restaurants-en': targets['home-en']+'?hmt_konu=restaurants',
});
const restaurantDocuments = new Set(Object.values(restaurantTargets));
const hash = body => createHash('sha256').update(body).digest('hex');

export function permits(raw, method, navigation, resource, restaurantPilot = false) {
  let url;
  try { url = new URL(raw); } catch { return false; }
  if (url.origin !== origin || url.username || url.password || method !== 'GET') return false;
  if (/%|\\/.test(url.pathname)) return false;
  if (navigation || resource === 'document') return (restaurantPilot ? restaurantDocuments : documents).has(url.href);
  const asset = /^\/hmt-test\/(?:wp-content\/(?:plugins|themes|uploads)|wp-includes)\/[^?]+\.(?:css|m?js|png|jpe?g|webp|avif|gif|svg|ico|woff2?|ttf|otf)$/i;
  return ['stylesheet', 'script', 'image', 'font'].includes(resource) && asset.test(url.pathname);
}

export async function measure(browser, width, url, directory, request = {}) {
  const restaurantPilot = request.restaurantPilot === true;
  assert.ok((restaurantPilot ? restaurantDocuments : documents).has(url),'Unauthorized document');
  assert.ok(!restaurantPilot || (!request.previewTicket && !request.diagnose),'Restaurant baseline must be read-only');
  const fetchResource = request.fetch ?? ((route, headers, url) => route.fetch({headers,url,maxRedirects:0,maxRetries:0,timeout:15000}));
  const ticket = request.previewTicket;
  const diagnose = request.diagnose === true;
  assert.ok(!diagnose || (ticket && [targets['home-tr'],targets['dentistry-tr']].includes(url)), 'Unexpected diagnostic target');
  const observed = {};
  const observeSource = Boolean(ticket && url===targets['dentistry-tr']);
  const sourceHashes = headers => {
    const diag=headers['x-hmt-dentistry-diag']??'';
    const find=key=>diag.match(new RegExp('(?:^|;)'+key+'=([a-f0-9]{64})(?=;|$)'))?.[1]??null;
    return {phpSourceSha256:find('sha'),reviewClassSha256:find('loaded')};
  };
  const recordHeaders = (response, headers) => {
    const keys=['x-hmt-preview-trace','x-hmt-preview-state','cache-control','vary','age',
      'x-litespeed-cache','x-litespeed-cache-control','x-qc-cache','cf-cache-status','x-cache','server'];
    return {status:response.status(),headers:Object.fromEntries(keys.filter(key=>headers[key])
      .map(key=>[key,sanitize(headers[key]).slice(0,256)]))};
  };
  const sanitize = value => ticket ? String(value).split(ticket).join('[preview key removed]') : String(value);
  const fulfillResource = request.fulfill ?? ((route,response) => route.fulfill({response}));
  const context = await browser.newContext({viewport:{width,height:900}, serviceWorkers:'block', acceptDownloads:false, reducedMotion:'reduce', deviceScaleFactor:1, colorScheme:'light'});
  const blocked = [], assetErrors = [], cdnResponses = [], pending = new Set();
  const cdn = fontPolicy(request.cdnTransport, request.jakartaPins);
  try {
    const page = await context.newPage();
    await page.addInitScript(() => {
      window.hmtAcceptanceTimeline = [];
      const record = name => {
        const hero = document.querySelector('header.hmtmotion__cover');
        window.hmtAcceptanceTimeline.push({name,time:performance.now(),hero:hero?.querySelector('img')?.getAttribute('src') ?? null,heading:hero?.querySelector('h1,h2')?.textContent?.trim() ?? null});
      };
      document.addEventListener('DOMContentLoaded', () => record('DOMContentLoaded'), {once:true});
      window.addEventListener('load', () => record('load'), {once:true});
      const paint = new PerformanceObserver(entries => {
        for (const e of entries.getEntries()) window.hmtAcceptanceTimeline.push({name:e.name,time:e.startTime});
      });
      paint.observe({type:'paint',buffered:true});
      const shifts = new PerformanceObserver(entries => {
        for (const e of entries.getEntries()) if (!e.hadRecentInput) window.hmtAcceptanceTimeline.push({name:'layout-shift',time:e.startTime,value:e.value});
      });
      shifts.observe({type:'layout-shift',buffered:true});
    });
    await context.routeWebSocket('**/*', ws => ws.close());
    await context.route('**/*', async route => {
      const task = (async () => {
        const req = route.request();
        const u = req.url();
        const type = req.resourceType();
        if (diagnose && type !== 'document') {
          await route.abort('blockedbyclient').catch(() => {});
          return;
        }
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
        if (!permits(u, req.method(), req.isNavigationRequest(), type, restaurantPilot) ||
            ((req.isNavigationRequest() || type==='document') && (u!==url || !isMainFrame(req,page)))) {
          blocked.push({url:u, type});
          await route.abort('blockedbyclient').catch(() => {});
          return;
        }
        try {
          const headers = ticket && type==='document' && u===url
            ? {...req.headers(),'x-hmt-preview':ticket,'cache-control':'no-cache, no-store',...(diagnose?{'x-hmt-preview-probe':'1'}:{})}
            : undefined;
          if (diagnose && type==='document') observed.previewHeaderAdded=Boolean(headers?.['x-hmt-preview']);
          let transportURL;
          if (headers?.['x-hmt-preview']) {
            const scoped = new URL(url);
            scoped.searchParams.set('hmt_preview_request', randomBytes(16).toString('hex'));
            transportURL = scoped.href;
          }
          const res = await fetchResource(route,headers,transportURL);
          if ((diagnose || observeSource) && type==='document') {
            const responseHeaders=res.headers();
            observed.upstream=recordHeaders(res,responseHeaders);
            if (observeSource) {
              observed.source={...sourceHashes(responseHeaders),upstreamBodySha256:null};
              try { observed.source.upstreamBodySha256=hash(await res.body()); } catch {}
            }
          }
          if (res.status() >= 300 && res.status() < 400) {
            assetErrors.push({url:u,status:res.status(),type,reason:'redirect blocked'});
            await res.dispose();
            await route.abort('blockedbyclient');
            return;
          }
          try {
            if (!res.ok()) assetErrors.push({url:u,status:res.status(),type});
            await fulfillResource(route,res);
          } finally { await res.dispose(); }
        } catch (error) {
          assetErrors.push({url:u,type,reason:sanitize(error).split('\n')[0]});
          await route.abort('failed').catch(() => {});
        }
      })();
      pending.add(task);
      try { await task; } finally { pending.delete(task); }
    });
    const response = await page.goto(url, {waitUntil:'load', timeout:40000});
    if (observeSource) {
      observed.browser=response ? recordHeaders(response,response.headers()) : null;
      await writeFile(resolve(directory,'preview-observation.json'),JSON.stringify(observed,null,2),{mode:0o600});
    }
    if (diagnose) {
      assert.ok(response && response.url()===url, 'Unexpected diagnostic response');
      const bytes=await response.body();
      const body=bytes.toString('utf8');
      const browserResponse=recordHeaders(response,response.headers());
      const upstream=observed.upstream;
      const sourceHold=url===targets['dentistry-tr'] && response.status()===200 && upstream?.status===200 &&
        upstream.headers['x-hmt-preview-trace']==='authorized-template' &&
        upstream.headers['x-hmt-preview-state']==='dentistry-source-hash-hold' &&
        /\bprivate\b/i.test(upstream.headers['cache-control']??'') &&
        /\bno-store\b/i.test(upstream.headers['cache-control']??'') &&
        !['x-litespeed-cache','x-cache','x-qc-cache','cf-cache-status'].some(
          key=>/\bhit\b/i.test(upstream.headers[key]??''));
      let source=null;
      if (sourceHold) {
        assert.ok(!bytes.includes(ticket), 'Source unexpectedly contains preview key');
        const file='source-hold.html';
        await writeFile(resolve(directory,file),bytes,{flag:'wx',mode:0o600});
        source={file,sha256:hash(bytes),bytes:bytes.length};
      }
      const evidence={url,...observed,browser:browserResponse,source,
        candidateMarkers:{homeCSS:body.includes('hmth-home-preview.css'),
          dentistryHeading:body.includes('class="hmt-seo-topic-heading"'),dentistryCSS:body.includes('motion-city-hmt-preview.css')}};
      await writeFile(resolve(directory,'diagnostic.json'),JSON.stringify(evidence,null,2));
      return evidence;
    }
    assert.equal(response?.status(), 200);
    assert.equal(page.url(), url);
    assert.equal(new URL(response.url()).href, url);
    const previewState = response.headers()['x-hmt-preview-state'] ?? null;
    const cacheControl = response.headers()['cache-control'] ?? '';
    if (ticket) {
      assert.ok(!['x-litespeed-cache','x-cache','x-qc-cache','cf-cache-status'].some(
        key=>/\bhit\b/i.test(response.headers()[key]??'')), 'Protected response served from cache');
      assert.equal(previewState, url.includes('?hmt_konu=') ? 'dentistry' : 'home', 'Protected candidate not rendered');
      assert.match(cacheControl, /\bno-store\b/i, 'Protected response not marked private for caching');
      assert.match(cacheControl, /\bprivate\b/i, 'Protected response missing private cache directive');
      assert.match(response.headers()['vary'] ?? '', /(?:^|,)\s*x-hmt-preview\s*(?:,|$)/i, 'Protected response missing preview variance');
    }
    const html = await response.body();
    await writeFile(resolve(directory,'initial.html'), html);
    const visuals=await request.capture(page,directory,html.toString('utf8'));
    await writeFile(resolve(directory,'rendered.html'), await page.content());
    const interactionFailures=request.afterCapture ? await request.afterCapture(page,directory) : undefined;
    const critical = new Set(['stylesheet','font','document']);
    const issues=[...blocked,...assetErrors].filter(x=>critical.has(x.type));
    const evidence={url,width,status:response.status(),previewState,htmlSha256:hash(html),...visuals,criticalIssues:issues,
      ...(interactionFailures ? {interactionFailures} : {})};
    await writeFile(resolve(directory,'evidence.json'),JSON.stringify(evidence,null,2));
    return evidence;
  } finally {
    await context.close();
    await Promise.allSettled([...pending]);
    await writeFile(resolve(directory,'requests.json'),JSON.stringify({blocked,assetErrors,cdnResponses,...(diagnose?{diagnostic:observed}:{})},null,2));
  }
}

function isMainFrame(req,page) {
  try { return req.frame()===page.mainFrame(); }
  catch { return false; }
}
