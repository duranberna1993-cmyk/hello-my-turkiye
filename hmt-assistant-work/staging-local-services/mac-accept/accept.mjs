import assert from 'node:assert/strict';
import {createRequire} from 'node:module';
import {mkdir,readFile,writeFile} from 'node:fs/promises';
import {join,resolve} from 'node:path';
import {fileURLToPath} from 'node:url';
import {fontPolicy,pinJakartaEvidence} from './cdn.mjs';

const origin='https://hellomyturkiye.com';
const stage=origin+'/hmt-test';
const target=stage+'/sehirler/zonguldak/';
const endpoint=stage+'/wp-json/hmt-chat/v1/message';
const widths=[320,390,768,1440];
const assets=/^\/hmt-test\/(?:wp-content\/(?:plugins|themes|uploads)|wp-includes)\/[^?]+\.(?:css|m?js|png|jpe?g|webp|avif|gif|svg|ico|woff2?|ttf|otf)$/i;
export function stageRequest(raw,method,type,mainFrame=false) {
  let url;
  try {url=new URL(raw);} catch {return false;}
  if(url.origin!==origin||url.username||url.password||/%|\\/.test(url.pathname))return false;
  if(type==='document')return method==='GET'&&mainFrame&&url.href===target;
  if(method==='POST')return ['fetch','xhr'].includes(type)&&url.href===endpoint;
  return method==='GET'&&['stylesheet','script','image','font'].includes(type)&&assets.test(url.pathname);
}
export function affiliateHost(raw,expected) {
  try {
    const u=new URL(raw);
    return ['www.bilet.com','www.getyourguide.com'].includes(expected)&&u.protocol==='https:'&&u.host===expected&&
      !u.username&&!u.password&&!u.hash&&Boolean(u.search);
  } catch {return false;}
}

async function browserContext(browser,width,pins,issues) {
  const context=await browser.newContext({viewport:{width,height:900},serviceWorkers:'block',acceptDownloads:false});
  const fonts=fontPolicy(undefined,pins);
  const page=await context.newPage();
  await context.routeWebSocket('**/*',ws=>ws.close());
  await context.route('**/*',async route=>{
    const req=route.request(),url=req.url(),method=req.method(),type=req.resourceType();
    let main=false;
    if(type==='document'){try{main=req.frame()===page.mainFrame();}catch{}}
    try{
      if(fonts.permits(url,method,req.isNavigationRequest(),type)){
        const result={};
        await route.fulfill(await fonts.load(url,type,result));
      }else if(stageRequest(url,method,type,main)){
        const response=await route.fetch({maxRedirects:0,maxRetries:0,timeout:20000});
        try{
          if(response.status()>=300&&response.status()<400)throw Error('redirect blocked');
          if(!response.ok())issues.push({type,status:response.status(),kind:'http'});
          await route.fulfill({response});
        }finally{await response.dispose();}
      }else{
        // Do not save URLs or request bodies, which can contain tracking or private information.
        issues.push({type,kind:'blocked'});await route.abort('blockedbyclient');
      }
    }catch(error){issues.push({type,kind:'transport',reason:String(error.message).split('\n')[0].replace(/https?:\/\/\S+/g,'[url]')});await route.abort('failed').catch(()=>{});}
  });
  return {page,context};
}
const panel=page=>page.locator('#hmt-chat-panel');
async function open(page){
  const deny=page.locator('.cmplz-cookiebanner .cmplz-deny').first();
  if(await deny.isVisible())await deny.click();
  if(!await panel(page).isVisible())await page.locator('#hmt-chat-launch').click();
  await panel(page).waitFor();
}
async function ask(page,message){
  const input=panel(page).locator('textarea, input[type=text]').first();
  const replies=panel(page).locator('.hmt-msg:not(.hmt-user)');
  const countBefore=await replies.count();
  await input.fill(message);
  const wait=page.waitForResponse(r=>r.url()===endpoint&&r.request().method()==='POST'&&
    r.request().postDataJSON()?.message===message);
  await input.press('Enter');
  const res=await wait;
  assert.equal(res.status(),200);
  const data=await res.json();
  assert.equal(typeof data.answer,'string');
  const firstLine=data.answer.split('\n').find(line=>line.trim())?.trim()
    .replace(/^\s*(?:[-*]|\d+\.)\s+/,'');
  assert.ok(firstLine,'response has no assistant text');
  const normalize=text=>text.replace(/\*\*/g,'').replace(/\s+/g,' ').trim();
  const answer=replies.nth(countBefore);
  await panel(page).locator('#hmt-chat-send:not([disabled])').waitFor();
  await answer.waitFor();
  assert.equal(await replies.count(),countBefore+1,'expected exactly one new assistant response');
  assert.ok(normalize(await answer.innerText()).includes(normalize(firstLine)),
    'new assistant response does not match the submitted message response');
  return {data,answer};
}
async function checkAffiliate(page,prompt,host){
  const {data,answer}=await ask(page,prompt);
  assert.ok(affiliateHost(data.booking?.url,host),'expected tracked provider');
  const link=answer.locator('a[rel~="sponsored"]').first();
  assert.equal(await link.getAttribute('href'),data.booking.url,'tracking URL changed');
  await link.evaluate(el=>{el.addEventListener('click',event=>{
    event.preventDefault();
    el.dataset.hmtAcceptanceClick=event.isTrusted?'trusted':'untrusted';
  },{once:true});});
  await link.click();
  assert.equal(await link.getAttribute('data-hmt-acceptance-click'),'trusted');
  assert.equal(page.url(),target);
}
async function checkState(page){
  await checkAffiliate(page,'Zonguldak otobüs bileti almak istiyorum','www.bilet.com');
  const lang=page.locator('#hmt-chat-lang');
  const city=page.locator('#hmt-chat-city');
  await lang.selectOption('en');
  assert.equal(await panel(page).getAttribute('lang'),'en');
  assert.equal(await panel(page).locator('a[rel~="sponsored"]').filter({hasText:'Bilet.com'}).count()>0,true);
  await checkAffiliate(page,'Book a tour','www.getyourguide.com');
  await city.selectOption('bartin');
  assert.ok(await page.locator('.hmt-msg.hmt-user').count()>=2,'city change deleted visible history');
  await page.reload({waitUntil:'domcontentloaded'});
  await open(page);
  assert.equal(await city.inputValue(),'bartin');
  assert.equal(await lang.inputValue(),'en');
  for(const host of ['www.bilet.com','www.getyourguide.com']){
    const links=await panel(page).locator('a[rel~="sponsored"]').evaluateAll(nodes=>nodes.map(a=>a.href));
    assert.ok(links.some(u=>affiliateHost(u,host)),'booking missing after reload');
  }
  await city.selectOption('zonguldak');
  await lang.selectOption('tr');
  const {data}=await ask(page,"Karadeniz Ereğli’de nerede yemek yiyebilirim?");
  assert.ok(data.verified&&data.url?.startsWith(stage+'/sehirler/zonguldak/'));
  const rows=data.answer.split('\n').filter(l=>/^\s*-\s+/.test(l));
  assert.ok(rows.length>=1&&rows.length<=5,'directory response missing or above five');
  const plan=await ask(page,'Düzce’den Zonguldak’a çocuklarla iki günlük gezi planı hazırlar mısın?');
  assert.equal(plan.data.city,'zonguldak');
  assert.ok(plan.data.verified&&/1\s*\.\s*Gün/i.test(plan.data.answer)&&/2\s*\.\s*Gün/i.test(plan.data.answer),'verified two-day destination plan missing');
  await lang.selectOption('en');
  const unknown=await ask(page,'What is the exact current price and availability of a time machine?');
  assert.equal(unknown.data.verified,false);
  assert.equal(unknown.data.lang,'en');
  assert.match(unknown.data.answer,/verified information/i);
  assert.doesNotMatch(unknown.data.answer,/(?:₺|€|\$)\s*\d|\b\d+\s*(?:TRY|USD|EUR)\b/i);
  // These are presentation checks. Campaign precedence requires WordPress evidence.
  await page.locator('#hmt-chat-clear').click();
  assert.equal(await panel(page).locator('.hmt-msg.hmt-user').count(),0);
  await page.reload({waitUntil:'domcontentloaded'});
  await open(page);
  assert.equal(await panel(page).locator('.hmt-msg.hmt-user').count(),0);
  assert.equal(await panel(page).locator('a[rel~="sponsored"]').count(),0);
  return {matchedDirectoryRows:rows.length};
}

async function main(){
  const directory=resolve(process.argv[2]||'');
  assert.ok(process.argv.length===3,'node accept.mjs KANIT_DIZINI');
  process.umask(0o077);
  await mkdir(directory);
  const req=createRequire(resolve(process.cwd(),'package.json'));
  const {chromium}=req('playwright');
  const css=process.env.HMT_JAKARTA_CSS;
  const pins=css?pinJakartaEvidence(await readFile(css,'utf8')):undefined;
  const browser=await chromium.launch({executablePath:process.env.HMT_CHROMIUM_PATH||undefined,args:[
    '--dns-prefetch-disable','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE hellomyturkiye.com',
    '--force-webrtc-ip-handling-policy=disable_non_proxied_udp',
  ]});
  const report={target,version:'1.0.1',rows:[],browser:browser.version()};
  try{
    for(const width of widths){
      const row={width,status:'failed',network:[]};report.rows.push(row);
      let context;
      try{
        const fixture=await browserContext(browser,width,pins,row.network);
        const {page}=fixture;context=fixture.context;
        const response=await page.goto(target,{waitUntil:'domcontentloaded',timeout:30000});
        assert.equal(response?.status(),200);
        await open(page);
        await page.evaluate(()=>Promise.race([document.fonts.ready,new Promise(r=>setTimeout(r,5000))]));
        const box=await panel(page).boundingBox();
        assert.ok(box&&box.x>=-1&&box.x+box.width<=width+1&&box.y>=-1&&box.y+box.height<=901,'chat panel clipped');
        row.documentOverflow=await page.evaluate(()=>Math.max(0,document.documentElement.scrollWidth-innerWidth));
        assert.ok(row.documentOverflow<=1,'document overflow');
        await panel(page).locator('textarea').focus();
        assert.ok(await panel(page).locator('textarea').isEditable(),'message field is not editable');
        await panel(page).locator('#hmt-chat-close').click();
        await panel(page).waitFor({state:'hidden'});
        await open(page);
        await page.screenshot({path:join(directory,`chat-${width}.png`),animations:'disabled',timeout:12000});
        if(width===390)row.behavior=await checkState(page);
        const critical=row.network.filter(x=>['document','stylesheet','font'].includes(x.type));
        assert.deepEqual(critical,[],'critical resource denied or failed');
        row.status='passed';
      }catch(error){row.error=String(error.message).split('\n')[0].replace(/https?:\/\/\S+/g,'[url]');}
      finally{await context?.close();}
      console.log(width,row.status,row.error??'');
    }
  }finally{
    await browser.close();
    await writeFile(join(directory,'result.json'),JSON.stringify(report,null,2));
  }
  if(report.rows.some(x=>x.status!=='passed'))process.exitCode=1;
}
if(process.argv[1]&&resolve(process.argv[1])===fileURLToPath(import.meta.url))main().catch(e=>{console.error(e);process.exitCode=1;});
