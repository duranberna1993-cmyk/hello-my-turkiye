import assert from 'node:assert/strict';
import { fontPolicy } from './cdn.mjs';
import { createHash } from 'node:crypto';
import { writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const origin = 'https://hellomyturkiye.com';
const targets = {
  tr: origin + '/hmt-test/sehirler/zonguldak/?hmt_konu=dentistry',
  en: origin + '/hmt-test/en/cities/zonguldak/?hmt_konu=dentistry',
};
export const visualTargets = Object.freeze(targets);
const documents = new Set(Object.values(targets));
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

export async function measure(browser, width, url, directory, request = {}) {
  assert.ok(documents.has(url),'Unauthorized document');
  const fetchResource = request.fetch ?? (route => route.fetch({maxRedirects:0,maxRetries:0,timeout:15000}));
  const fulfillResource = request.fulfill ?? ((route,response) => route.fulfill({response}));
  const context = await browser.newContext({viewport:{width,height:900}, serviceWorkers:'block', acceptDownloads:false, reducedMotion:'reduce', deviceScaleFactor:1, colorScheme:'light'});
  const blocked = [], assetErrors = [], cdnResponses = [], pending = new Set();
  const cdn = fontPolicy(request.cdnTransport, request.jakartaPins);
  try {
    const page = await context.newPage();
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
        if (!permits(u, req.method(), req.isNavigationRequest(), type) ||
            ((req.isNavigationRequest() || type==='document') && (u!==url || !isMainFrame(req,page)))) {
          blocked.push({url:u, type});
          await route.abort('blockedbyclient').catch(() => {});
          return;
        }
        try {
          const res = await fetchResource(route);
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
          assetErrors.push({url:u,type,reason:String(error).split('\n')[0]});
          await route.abort('failed').catch(() => {});
        }
      })();
      pending.add(task);
      try { await task; } finally { pending.delete(task); }
    });
    const response = await page.goto(url, {waitUntil:'load', timeout:40000});
    assert.equal(response?.status(), 200);
    assert.equal(page.url(), url);
    assert.equal(new URL(response.url()).href, url);
    const html = await response.text();
    const marker = await page.evaluate(source=>({
      initial:new DOMParser().parseFromString(source,'text/html').querySelectorAll('#hmt-topic-seo-owner').length,
      rendered:document.querySelectorAll('#hmt-topic-seo-owner').length,
    }),html);
    const expected = request.phase==='pilot'?1:0;
    assert.deepEqual(marker,{initial:expected,rendered:expected},'SEO marker does not match the selected phase');
    const visuals=await request.capture(page,directory);
    const critical = new Set(['stylesheet','font','document']);
    const issues=[...blocked,...assetErrors].filter(x=>critical.has(x.type));
    const evidence={url,width,marker,status:response.status(),htmlSha256:hash(html),...visuals,criticalIssues:issues};
    await writeFile(resolve(directory,'evidence.json'),JSON.stringify(evidence,null,2));
    return evidence;
  } finally {
    await context.close();
    await Promise.allSettled([...pending]);
    await writeFile(resolve(directory,'requests.json'),JSON.stringify({blocked,assetErrors,cdnResponses},null,2));
  }
}

function isMainFrame(req,page) {
  try { return req.frame()===page.mainFrame(); }
  catch { return false; }
}
