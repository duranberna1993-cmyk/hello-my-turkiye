// V3 REAL-CSS Chromium test. Uses original motion-city.css + province.css (now provided).
// Separated from synthetic-without-CSS test AND from real WordPress acceptance.
// overflow = hard failure. 320/390/768/1440. home included. NOT real WP acceptance (no WP/Polylang/DB).
import { render } from './run-render.mjs';
import { chromium } from 'playwright';
import { writeFileSync, mkdirSync, copyFileSync } from 'node:fs';
import { join } from 'node:path';
import { createServer } from 'node:http';
import { readFileSync, existsSync } from 'node:fs';

const TOPICS=['places','history','beaches','education','sports','municipality','events','about'];
const WIDTHS=[320,390,768,1440];
const OUT='/private/var/folders/hz/7zmbsd2x2l78njvtjxsq9z800000gp/T/opencode/hmt-g15-v3-realcss';
mkdirSync(OUT,{recursive:true});
const ASSETS=join(new URL('..',import.meta.url).pathname,'plugins','hmt-central-core','modules','integrated-pilot','assets');
const PLUGINS=join(new URL('..',import.meta.url).pathname,'plugins');
const cssMotion=readFileSync(join(ASSETS,'motion-city.css'),'utf8');
const cssProv=readFileSync(join(ASSETS,'province.css'),'utf8');
const HOMECSS=join(new URL('..',import.meta.url).pathname,'plugins','hmt-zonguldak-home-refine','assets','home.css');
const cssHome=existsSync(HOMECSS)?readFileSync(HOMECSS,'utf8'):'';
const guideCss={
  places:[],
  history:['hmt-zonguldak-tarih-veri/assets/history.css'],
  beaches:['hmt-design-center/assets/beaches-editorial.css'],
  education:['hmt-design-center/assets/beaches-editorial.css','hmt-zonguldak-egitim/assets/education.css','hmt-zonguldak-egitim-editorial/assets/education.css'],
  sports:['hmt-sports-zonguldak/assets/sports.css'],
  municipality:['hmt-municipality-zonguldak/assets/municipality.css'],
  events:['hmt-events-editorial-only/assets/events-intro.css','hmt-events-editorial-only/assets/events-sections.css','hmt-events-editorial-only/assets/events-next-five.css','hmt-events-editorial-only/assets/events-hero-seo.css','hmt-events-editorial-only/assets/events-last-two.css'],
  about:['hmt-zonguldak-about-guide/assets/about.css']
};
function topicCss(topic){
  return (guideCss[topic]||[]).map(f=>existsSync(join(PLUGINS,f))?readFileSync(join(PLUGINS,f),'utf8'):'').join('\n');
}
function page(lang,title,body,extra=''){
  return `<!DOCTYPE html><html lang="${lang==='en'?'en-US':'tr-TR'}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>${title}</title><style>${cssProv}\n${cssMotion}\n${cssHome}\n${extra}</style></head><body>${body}</body></html>`;
}
// strip external resources (images/fonts/links) to avoid network; keep structure + CSS
function san(h){ return h.replace(/(src|srcset)="https?:\/\/[^"]*"/gi,'$1=""').replace(/background-image:url\([^)]*\)/gi,'background-image:none'); }

const browser=await chromium.launch(); const results=[];

async function check(file,lang,name,kind){
  for(const width of WIDTHS){
    const p=await browser.newPage({viewport:{width,height:900}});
    const consoleErrors=[],pageErrors=[];
    p.on('console',m=>{if(m.type()==='error'&&!/Failed to load resource/i.test(m.text()))consoleErrors.push(m.text());});
    p.on('pageerror',e=>pageErrors.push(e.message));
    await p.goto('file://'+file,{waitUntil:'domcontentloaded'});
    const before=await p.content(); await p.waitForTimeout(200); const after=await p.content();
    const noLateChange=before===after;
    const overflow=await p.evaluate(()=>document.documentElement.scrollWidth>window.innerWidth+1||document.body.scrollWidth>window.innerWidth+1);
    const dupIds=await p.evaluate(()=>{const s=new Set(),d=[];document.querySelectorAll('[id]').forEach(el=>{if(s.has(el.id))d.push(el.id);s.add(el.id);});return d;});
    results.push({kind,lang,name,width,overflow,noLateChange,dupIds,consoleErrors,pageErrors});
    await p.close();
  }
}

for(const lang of ['tr','en']){for(const topic of TOPICS){
  const {html}=await render({lang,topic}); const f=`${OUT}/rc-${lang}-${topic}.html`;
  writeFileSync(f,san(page(lang==='en'?'en':'tr',`${topic}`,html,topicCss(topic)))); await check(f,lang,topic,'real-css-offline');
}}
// REAL home render (hmt_integrated_province province shortcode + the_content chain), NOT fake 'Konu' cards
for(const lang of ['tr','en']){
  const { html } = await render({ lang, topic: 'home', mode: 'province' });
  const f=`${OUT}/rc-${lang}-home.html`; writeFileSync(f,san(page(lang==='en'?'en':'tr','Zonguldak',html))); await check(f,lang,'home','real-css-offline-real-home');
}
await browser.close();
function isFail(r){return r.overflow||!r.noLateChange||(r.dupIds&&r.dupIds.length)||(r.consoleErrors&&r.consoleErrors.length)||(r.pageErrors&&r.pageErrors.length);}
const failed=results.filter(isFail);
const summary={kind:'REAL original CSS (motion-city.css+province.css+guide CSS) offline; NOT real WordPress; external media neutralised; home included',widths:WIDTHS,horizontalOverflowIsHardFailure:true,checks:results.length,failed:failed.length,overflowCount:results.filter(r=>r.overflow).length,realWordPressAcceptance:'NOT_PERFORMED',overall:'NOT_COMPLETE'};
writeFileSync(OUT+'/results.json',JSON.stringify({summary,results},null,2));console.log(JSON.stringify(summary,null,2));
process.exit(failed.length?1:0);
