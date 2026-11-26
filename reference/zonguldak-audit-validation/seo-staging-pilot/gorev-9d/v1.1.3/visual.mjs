import {createHash} from 'node:crypto';
import {mkdir,readFile,writeFile} from 'node:fs/promises';
import {createRequire} from 'node:module';
import {resolve} from 'node:path';
import {fileURLToPath} from 'node:url';
import {measure,visualTargets} from './session.mjs';
import {pinJakartaEvidence} from './cdn.mjs';

export const sections = {
  'banner-top':'[data-hmtcb-position="top"], .hmtcb-zone--top',
  'banner-bottom':'[data-hmtcb-position="bottom"], .hmtcb-zone--bottom',
  'business-cards':'#hmtfood-list article.hmtfood__card, #hmtfood-list article[id^="hmt-zng-"]',
  'motifs':'.hmtmotion__cover, .hmt-ds-motif, .hmt-guide15__hero, .hmtmotion__footer',
  'district-filters':'.hmtfood__filter',
  'guides-15':'.hmt-guide15__grid',
  'footer':'.hmtmotion__footer',
};
const shotOptions={animations:'disabled',caret:'hide',timeout:12000,scale:'css',
  style:'.cmplz-cookiebanner, .cmplz-manage-consent { visibility:hidden !important; } * { scroll-behavior:auto !important; }'};
const sha=bytes=>createHash('sha256').update(bytes).digest('hex');

export async function captureSection(page,selector,name,directory) {
  const nodes=page.locator(selector);
  const count=await nodes.count();
  if (!count) return {status:'not_found',count,items:[]};
  const items=[];
  for(let i=0;i<count;i++){
    const node=nodes.nth(i);
    try {
      if (!(await node.isVisible())) { items.push({status:'not_captured',reason:'hidden'});continue; }
      const box=await node.boundingBox();
      if (!box || box.height<1 || box.width<1) { items.push({status:'not_captured',reason:'zero-area'});continue; }
      const file=name+'-'+(i+1)+'.png';
      const png=await node.screenshot({...shotOptions,path:resolve(directory,file)});
      items.push({status:'captured',file,sha256:sha(png),box});
    } catch(error) { items.push({status:'not_captured',reason:String(error.message).split('\n')[0]}); }
  }
  return {status:items.every(x=>x.status==='captured')?'captured':'not_captured',count,items};
}

export async function capture(page,directory) {
  await page.addStyleTag({content:'* { scroll-behavior:auto !important; }'});
  const preparation=await page.evaluate(async()=>{
    const next=()=>new Promise(r=>requestAnimationFrame(()=>requestAnimationFrame(r)));
    const scrolling=document.scrollingElement;
    let steps=0;
    for(let y=0;y<=scrolling.scrollHeight;y+=600){
      if(++steps>160)throw Error('Scroll coverage limit exceeded');
      window.scrollTo(0,y);await next();
    }
    const imgs=[...document.images].filter(x=>x.getClientRects().length);
    const done=await Promise.race([
      Promise.allSettled([document.fonts.ready,...imgs.map(x=>x.decode())]).then(()=>true),
      new Promise(r=>setTimeout(()=>r(false),5000)),
    ]);
    window.scrollTo(0,0);await next();
    return {settled:done,overflow:Math.max(0,scrolling.scrollWidth-innerWidth),
      unloadedImages:imgs.filter(i=>!i.complete || !i.naturalWidth).map(i=>i.currentSrc||i.getAttribute('src')),
      fonts:[...document.fonts].map(({family,weight,status})=>({family,weight,status})),
      consentTreatment:'visual-hide-only-no-click'};
  });
  const full=await page.screenshot({...shotOptions,fullPage:true,path:resolve(directory,'full-page.png')});
  const regions={};
  for (const [name,selector] of Object.entries(sections)) regions[name]=await captureSection(page,selector,name,directory);
  return {preparation,fullPage:{file:'full-page.png',sha256:sha(full)},regions};
}

async function main() {
  const [phase,root]=process.argv.slice(2);
  if (!['baseline','pilot','rollback'].includes(phase)||!root||process.argv.length!==4)
    throw Error('node visual.mjs baseline|pilot|rollback KANIT_DIZINI');
  process.umask(0o077);
  const directory=resolve(root,phase);
  await mkdir(resolve(root),{recursive:true});
  await mkdir(directory);
  const req=createRequire(resolve(process.cwd(),'package.json'));
  const {chromium}=req('playwright');
  const path=process.env.HMT_JAKARTA_CSS;
  const jakartaPins=path ? pinJakartaEvidence(await readFile(path,'utf8')) : undefined;
  const rows=[];
  const browser=await chromium.launch({executablePath:process.env.HMT_CHROMIUM_PATH||undefined,
    args:['--dns-prefetch-disable','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE hellomyturkiye.com',
      '--force-webrtc-ip-handling-policy=disable_non_proxied_udp']});
  try {
    for (const [lang,url] of Object.entries(visualTargets)) for (const width of [390,768,1440]) {
      const row={lang,width};
      rows.push(row);
      try {
        const out=resolve(directory,`${lang}-${width}`);
        await mkdir(out);
        const evidence=await measure(browser,width,url,out,{phase,jakartaPins,capture});
        const statuses=Object.values(evidence.regions).map(x=>x.status);
        row.status=evidence.criticalIssues.length||!evidence.preparation.settled||
          evidence.preparation.unloadedImages.length||statuses.includes('not_captured')?'incomplete':'captured';
        row.regions=Object.fromEntries(Object.entries(evidence.regions).map(([k,v])=>[k,v.status]));
      } catch(error) { row.status='failed';row.error=String(error.message); }
      console.log(lang,width,row.status);
    }
  } finally {
    await browser.close();
    await writeFile(resolve(directory,'result.json'),JSON.stringify({version:'1.1.3',phase,rows},null,2));
  }
  if(rows.some(r=>r.status!=='captured'))process.exitCode=1;
}

if(process.argv[1] && fileURLToPath(import.meta.url)===resolve(process.argv[1]))
  main().catch(error=>{console.error(error);process.exitCode=1;});
