import { createRequire } from 'node:module';
import { writeFile, mkdir } from 'node:fs/promises';
import assert from 'node:assert/strict';

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.HMT_PLAYWRIGHT_MODULE || 'playwright');
const home = 'https://hellomyturkiye.com/hmt-test/';
const root = new URL(home);
const out = process.env.HMT_EVIDENCE_DIR || 'home-evidence';
const headless = await chromium.launch({
    executablePath: process.env.HMT_CHROMIUM || undefined,
    proxy: {server: 'http://127.0.0.1:1'},
    args: ['--disable-background-networking', '--disable-features=Prerender2,SpeculationRules']
});
const ctx = await headless.newContext({viewport: {width: 1440, height: 1000}, serviceWorkers: 'block'});
const page = await ctx.newPage();
const evidence = {scope: home, browser: headless.version(), requestTransport: 'Node GET, manual redirects, Chromium fulfillment', allowedRequests: [], blockedNavigations: [], svgErrors: [], viewports: []};
const responses = new Map();
let allowFirstNavigation = true;
function isResource(u, kind) {
    if (u.origin === root.origin) {
        if (kind === 'script' && u.pathname === '/hmt-test/index.php') {
            return u.searchParams.get('freemap_js_data') === 'true'
                && u.searchParams.get('map_id') === '0'
                && [...u.searchParams.keys()].every(k => ['freemap_js_data', 'map_id', 'r'].includes(k));
        }
        return ['script', 'stylesheet', 'font', 'image'].includes(kind)
            && /^\/hmt-test\/wp-(?:content|includes)\/[^?#]+\.(?:m?js|css|png|jpe?g|webp|gif|svg|ico|woff2?|ttf|avif)$/i.test(u.pathname);
    }
    return (kind === 'script' && u.origin === 'https://cdn.html5maps.com'
        && ['/3d_party/raphael.min.js','/libs/locator/2.4.7/turkey/map.js'].includes(u.pathname))
        || (kind === 'stylesheet' && u.origin === 'https://fonts.googleapis.com')
        || (kind === 'font' && u.origin === 'https://fonts.gstatic.com');
}
function fetchOnce(url, accept) {
    if (!responses.has(url)) responses.set(url, (async () => {
        const res = await fetch(url, {
            redirect: 'manual',
            signal: AbortSignal.timeout(25000),
            headers: {accept: accept || '*/*', 'user-agent': 'Mozilla/5.0 Chrome/158.0.0.0 Safari/537.36'}
        });
        const headers = Object.fromEntries(res.headers);
        for (const name of ['content-encoding','content-length','transfer-encoding','set-cookie','connection','link','refresh']) delete headers[name];
        return {status:res.status, headers, body:Buffer.from(await res.arrayBuffer())};
    })());
    return responses.get(url);
}
await ctx.routeWebSocket('**/*', socket => socket.close());
await ctx.route('**/*', async route => {
    const req = route.request(), url = new URL(req.url()), kind = req.resourceType();
    const nav = req.isNavigationRequest() || kind === 'document';
    let allowed = req.method() === 'GET' && isResource(url, kind);
    if (nav) {
        allowed = req.method() === 'GET' && allowFirstNavigation && url.href === home;
        if (allowed) allowFirstNavigation = false;
        else evidence.blockedNavigations.push({url:url.href, method:req.method()});
    }
    if (!allowed) return nav ? route.fulfill({status:204,body:''}) : route.abort('blockedbyclient');
    try {
        const result=await fetchOnce(url.href, req.headers().accept);
        evidence.allowedRequests.push({url:url.href, kind,status:result.status});
        if (result.status >= 300 && result.status < 400) return route.abort('blockedbyclient');
        return await route.fulfill(result);
    } catch (error) {
        evidence.allowedRequests.push({url:url.href,kind,error:error.message});
        await route.abort().catch(()=>{});
    }
});
const svgPattern = /(?:<svg>|<g>).*attribute (?:width|height|transform).*?(?:undefined|NaN)/i;
page.on('console', m=>{if(svgPattern.test(m.text()))evidence.svgErrors.push(m.text());});
page.on('pageerror', e=>{if(svgPattern.test(e.message))evidence.svgErrors.push(e.message);});
await mkdir(out,{recursive:true});
try {
    const response = await page.goto(home,{waitUntil:'domcontentloaded',timeout:60000});
    assert.equal(response?.status(),200);
    await page.waitForFunction(()=>document.querySelectorAll('#map-container-0 svg path').length===81,{},{timeout:60000});
    evidence.bootstrap = await page.evaluate(()=>{
        const m=document.querySelector('#map-container-0');
        const paths=[...m.querySelectorAll('svg path')];
        return { keys:Object.keys(window.map0||{}).filter(k=>/map|stat|zoom|info/i.test(k)),
            mapData:Object.entries(window.map0?.mapConfig?.map_data??{}).map(([key,x])=>({key,name:x.name??x.title??null,link:x.link??null,color:x.color_map??null,hover:x.color_map_over??null})),
            sample:paths.slice(0,3).map(p=>p.outerHTML.slice(0,120)),
            controls:[...m.querySelectorAll('button,a,[title],[aria-label]')].slice(0,20).map(n=>({tag:n.tagName,title:n.getAttribute('title'),label:n.getAttribute('aria-label'),text:(n.textContent??'').trim().slice(0,40)}))};
    });
    const cfgRequest = evidence.allowedRequests.find(x=>x.status===200 && x.url.includes('freemap_js_data=true'));
    assert.ok(cfgRequest,'Fla-shop map configuration response missing');
    const cfgAsset=await responses.get(cfgRequest.url);
    const parsed=cfgAsset.body.toString('utf8').match(/\bmap_cfg\s*=\s*({[\s\S]*?})\s*;/);
    assert.ok(parsed,'Fla-shop map configuration is not a JSON assignment');
    const rawData=JSON.parse(parsed[1]).map_data;
    for(const province of evidence.bootstrap.mapData) {
        province.color=rawData[province.key]?.color_map??null;
        province.hover=rawData[province.key]?.color_map_over??null;
    }
    for (const width of [1440,768,390]) {
        await page.setViewportSize({width,height:1000});
        await page.waitForFunction(w=>innerWidth===w&&document.querySelector('#map-container-0 svg')?.getBoundingClientRect().width>0,width);
        await page.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))));
        const data=await page.evaluate(()=>{
            const map=document.querySelector('#map-container-0'), svg=map.querySelector('svg');
            const p=[...svg.querySelectorAll('path')];
            return {width:innerWidth,svgWidth:Math.round(svg.getBoundingClientRect().width),paths:p.length,
                fills:p.map(node=>node.getAttribute('fill')),
                guard:[...document.scripts].filter(s=>s.src.includes('/hmt-svg-map-init-guard/assets/interactive-map.js')).map(s=>s.src),
                originalCount:[...document.scripts].filter(s=>s.src.includes('/interactive-svg-map/assets/js/interactive-map.js')).length};
        });
        evidence.viewports.push(data);
        const firstRegion = page.locator('#map-container-0 svg path').first();
        await firstRegion.scrollIntoViewIfNeeded();
        const position = await firstRegion.evaluate(p => {
            const b = p.getBBox(), transform=p.getScreenCTM();
            for (let x=1;x<10;x++) for (let y=1;y<10;y++) {
                const candidate=new DOMPoint(b.x+b.width*x/10,b.y+b.height*y/10);
                if (p.isPointInFill(candidate)) {
                    const screen=candidate.matrixTransform(transform);
                    if (document.elementFromPoint(screen.x,screen.y)===p) return {x:screen.x,y:screen.y};
                }
            }
            return null;
        });
        const interaction = {width,hover:null,zoom:null};
        if (position) {
            await page.mouse.move(position.x,position.y);
            await page.waitForFunction((fill)=>document.querySelector('#map-container-0 svg path')?.getAttribute('fill')?.toLowerCase()===fill,evidence.bootstrap.mapData[0].hover.toLowerCase(),{timeout:3000});
            interaction.hover=await firstRegion.getAttribute('fill');
            await page.mouse.move(0,0);
            await page.waitForFunction((fill)=>document.querySelector('#map-container-0 svg path')?.getAttribute('fill')?.toLowerCase()===fill,evidence.bootstrap.mapData[0].color.toLowerCase(),{timeout:3000});
        }
        const map = page.locator('#map-container-0');
        const zoomIn=map.getByText('+',{exact:true}), zoomOut=map.getByText('−',{exact:true});
        if (await zoomIn.count()===1 && await zoomOut.count()===1 && await zoomIn.isVisible() && await zoomOut.isVisible()) {
            const shape=()=>firstRegion.evaluate(p=>Math.round(p.getBoundingClientRect().width*100)/100);
            const before=await shape();
            await zoomIn.click({timeout:5000});
            await page.waitForFunction(v=>document.querySelector('#map-container-0 svg path').getBoundingClientRect().width>v+0.5,before,{timeout:5000}).catch(()=>{});
            const zoomed=await shape();
            await zoomOut.click({timeout:5000});
            await page.waitForFunction(v=>document.querySelector('#map-container-0 svg path').getBoundingClientRect().width<v-0.5,zoomed,{timeout:5000}).catch(()=>{});
            const restored=await shape();
            interaction.zoom={status:'exercised',before,zoomed,restored};
        } else {
            interaction.zoom={status:'controls-not-visible',plus:await zoomIn.count(),minus:await zoomOut.count()};
        }
        (evidence.interactions??=[]).push(interaction);
    }
    await page.setViewportSize({width:1440,height:1000});
    const mapData=evidence.bootstrap.mapData;
    evidence.links=[];
    for (const [index, province] of mapData.entries()) {
        if (!province.link) continue;
        const target = new URL(province.link,home);
        assert.ok(target.origin===root.origin&&target.pathname.startsWith('/hmt-test/'));
        const before=evidence.blockedNavigations.length;
        await page.locator('#map-container-0 svg path').nth(index).dispatchEvent('click');
        for(let i=0;i<20&&evidence.blockedNavigations.length===before;i++) await new Promise(r=>setTimeout(r,25));
        evidence.links.push({province:province.name,target:target.href,actual:evidence.blockedNavigations.slice(before).map(x=>x.url)});
    }
    const beforeUnlinked=evidence.blockedNavigations.length;
    await page.locator('#map-container-0 svg path').nth(mapData.findIndex(x=>!x.link)).dispatchEvent('click');
    await new Promise(r=>setTimeout(r,150));
    evidence.unlinked={province:mapData.find(x=>!x.link)?.name,blocked:evidence.blockedNavigations.slice(beforeUnlinked)};
    assert.equal(page.url(),home);
    assert.ok(evidence.allowedRequests.some(x=>x.url===home+'wp-content/plugins/hmt-svg-map-init-guard/assets/interactive-map.js?ver=0.1.0' && x.status===200));
    assert.equal(evidence.svgErrors.length,0);
    assert.ok(evidence.viewports.every(x=>x.paths===81&&x.guard.length===1&&x.originalCount===0));
    assert.equal(mapData.length,81);
    assert.ok(evidence.viewports.every(x=>x.fills.every((color,i)=>color?.toLowerCase()===mapData[i].color?.toLowerCase())), 'province colors differ from rendered map config');
    assert.ok(evidence.links.length>0&&evidence.links.every(x=>x.actual.length===1&&x.actual[0]===x.target), 'click destination differs from configured target');
    assert.equal(evidence.unlinked.blocked.length,0);
    assert.ok(evidence.interactions.every(x=>x.hover?.toLowerCase()===mapData[0].hover?.toLowerCase()), 'sample hover did not reach configured color');
    assert.ok(evidence.interactions.every(x=>x.zoom?.status==='controls-not-visible'||(x.zoom?.zoomed>x.zoom?.before&&Math.abs(x.zoom.restored-x.zoom.before)<1)), 'zoom did not enlarge and restore the map');
} catch(e) {
    evidence.failure=e.message;
    process.exitCode=1;
} finally {
    await writeFile(out+'/home-acceptance.json',JSON.stringify(evidence,null,2)+'\n');
    console.log(JSON.stringify({failure:evidence.failure,viewports:evidence.viewports.map(x=>[x.width,x.svgWidth,x.paths,new Set(x.fills).size]),data:evidence.bootstrap?.mapData?.length,controls:evidence.bootstrap?.controls,blocked:evidence.blockedNavigations.length}));
    await headless.close().catch(()=>{});
}
