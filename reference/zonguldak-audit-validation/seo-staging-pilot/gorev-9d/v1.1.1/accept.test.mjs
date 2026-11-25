import assert from 'node:assert/strict';
import { test } from 'node:test';
import { mkdtemp, readFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { createRequire } from 'node:module';
import { measure, permits } from './accept.mjs';

const origin = 'https://hellomyturkiye.com';
const tr = origin + '/hmt-test/sehirler/zonguldak/?hmt_konu=dentistry';
const en = origin + '/hmt-test/en/cities/zonguldak/?hmt_konu=dentistry';
const css = origin + '/hmt-test/wp-content/plugins/example/style.css?ver=1';
const live = origin + '/wp-content/plugins/example/style.css';
const req = createRequire(import.meta.url);

test('only explicit TR/EN documents, their control variants and staging assets', () => {
  for (const url of [tr,en,tr+'&hmt_acceptance_control=1',en+'&hmt_acceptance_control=1'])
    assert.ok(permits(url,'GET',true,'document'));
  assert.ok(permits(css,'GET',false,'stylesheet'));
  for (const url of [
    origin,origin+'/hmt-test/',tr.replace('dentistry','hospital'),
    tr.replace('dentistry','holiday_planner'),tr.replace('zonguldak','bartin'),
    tr.replace('/hmt-test',''),tr.replace('https:','http:'),
    tr.replace('hellomyturkiye.com','external.example'),tr+'&preview=true',
    tr.replace('/sehirler/','/%73ehirler/'),
  ]) assert.equal(permits(url,'GET',true,'document'),false,url);
  for (const url of [live,css.replace('hmt-test','hmt-test-other'),
    origin+'/hmt-test/wp-content/uploads/../../../wp-content/a.css',
    origin+'/hmt-test/wp-content/uploads/%2f..%2f..%2fa.css',
    origin+'/hmt-test/wp-admin/admin-ajax.php',
  ]) assert.equal(permits(url,'GET',false,'stylesheet'),false,url);
  assert.equal(permits(css,'POST',false,'stylesheet'),false);
  assert.equal(permits(css,'GET',false,'fetch'),false);
  assert.equal(permits(css,'GET',true,'document'),false);
});

async function fixture(status, html, fn) {
  const browser = await req('playwright').chromium.launch({
    executablePath:process.env.HMT_CHROMIUM_PATH || undefined,
    // All fixtures are supplied through routing. Block any unintended DNS.
    args:['--host-resolver-rules=MAP * ~NOTFOUND'],
  });
  const root = await mkdtemp(join(tmpdir(),'hmt-9d-fixture-'));
  const attempted = [];
  const request = {
    fetch: async route => {
      attempted.push(route.request().url());
      return {status:()=>status,ok:()=>status===200,dispose:async()=>{}};
    },
    fulfill: route => route.fulfill({status,contentType:'text/html; charset=utf-8',body:html}),
  };
  try {
    await fn(browser,root,attempted,request);
  } finally {
    await browser.close();
    await rm(root,{recursive:true,force:true});
  }
}

test('Chromium redirect is aborted instead of following destination', async () => {
  await fixture(302,'',async (browser,root, attempted, request) => {
    await assert.rejects(measure(browser,390,tr,root,request),/ERR_BLOCKED_BY_CLIENT/);
    assert.deepEqual(attempted,[tr]);
  });
});

test('Chromium keeps the initial HTML, DOM and a decodable screenshot', async () => {
  const body = '<!doctype html><html><head><meta charset=utf-8><title>Örnek</title></head><body><h1>Örnek</h1><img src="'+live+'"></body></html>';
  await fixture(200,body,async (browser,root,attempted,request) => {
    const e = await measure(browser,390,tr,root,request);
    assert.deepEqual(attempted,[tr]);
    assert.ok(e.blocked.some(x=>x.url===live));
    assert.deepEqual(e.initial.h1,['Örnek']);
    assert.deepEqual(e.dom.h1,['Örnek']);
    assert.deepEqual(e.screenshot,[390,900]);
    assert.equal(await readFile(join(root,'initial.html'),'utf8'),body);
  });
});

test('1.1 scope adds only Bartın TR root and Zonguldak Education TR', () => {
  const city = origin + '/hmt-test/sehirler/bartin/';
  const education = origin + '/hmt-test/sehirler/zonguldak/?hmt_konu=education';
  for (const url of [city,education]) assert.ok(permits(url,'GET',true,'document'));
  for (const url of [
    city+'?hmt_konu=education', city+'?hmt_konu=restaurants',
    education.replace('zonguldak','bartin'), education.replace('/hmt-test',''),
    education.replace('education','hospital'),education.replace('education','holiday_planner'),
    education+'&hmt_konu=hospital',
  ]) assert.equal(permits(url,'GET',true,'document'),false,url);
});
