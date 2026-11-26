import assert from 'node:assert/strict';
import {test} from 'node:test';
import {permits,visualTargets,measure} from './session.mjs';
import {captureSection,sections} from './visual.mjs';

test('document allowlist is exactly the two staging dentistry targets',async()=>{
  for(const url of Object.values(visualTargets)) assert.ok(permits(url,'GET',true,'document'));
  for(const url of [
    visualTargets.tr.replace('/hmt-test',''),visualTargets.tr+'&hmt_acceptance_control=1',
    visualTargets.tr.replace('dentistry','hospital'),visualTargets.tr.replace('dentistry','holiday_planner'),
    visualTargets.tr.replace('dentistry','education'),visualTargets.tr.replace('zonguldak','bartin'),
  ]) assert.equal(permits(url,'GET',true,'document'),false);
  await assert.rejects(measure({},390,visualTargets.tr.replace('/hmt-test',''),'/tmp'),/Unauthorized document/);
  assert.equal(permits(visualTargets.en,'POST',true,'document'),false);
  assert.equal(permits(visualTargets.en,'GET',false,'xhr'),false);
});
test('reports absent selectors, hidden matches, and screenshot failures separately',async()=>{
  const facade=items=>({locator:()=>({count:async()=>items.length,nth:i=>items[i]})});
  const hidden={isVisible:async()=>false};
  const visible={isVisible:async()=>true,boundingBox:async()=>({x:0,y:0,width:123,height:12})};
  const error={...visible,screenshot:async()=>{throw Error('fixture failure')}};
  const okay={...visible,screenshot:async(opts)=>{
    assert.equal(opts.animations,'disabled');
    assert.match(opts.style,/visibility:hidden/);
    return Buffer.from('fixture');
  }};
  assert.equal((await captureSection(facade([]),sections.footer,'footer','/tmp')).status,'not_found');
  const result=await captureSection(facade([hidden,error,okay]),sections.footer,'footer','/tmp');
  assert.equal(result.status,'not_captured');
  assert.deepEqual(result.items.map(i=>i.status),['not_captured','not_captured','captured']);
  assert.equal(result.items[0].reason,'hidden');
  assert.equal(result.items[1].reason,'fixture failure');
  assert.equal(result.items[2].file,'footer-3.png');
});
test('section map includes all requested region types',()=>{
  assert.deepEqual(Object.keys(sections),['banner-top','banner-bottom','business-cards','motifs','district-filters','guides-15','footer']);
});

test('restricted session blocks alternate document, iframe and websocket without fetching them',async()=>{
  const {mkdtemp,rm}=await import('node:fs/promises');
  const {tmpdir}=await import('node:os');
  const {join}=await import('node:path');
  const dir=await mkdtemp(join(tmpdir(),'hmt-9h-'));
  const mainFrame={};
  let handler,ws,fetches=0,aborts=0,closed=0;
  const route=(url,frame)=>({
    request:()=>({url:()=>url,resourceType:()=>'document',isNavigationRequest:()=>true,method:()=>'GET',frame:()=>frame}),
    abort:async()=>{aborts++},
  });
  const page={
    mainFrame:()=>mainFrame,
    goto:async()=>{
      await ws({close:()=>{closed++}});
      await handler(route(visualTargets.en,mainFrame));
      await handler(route(visualTargets.tr,{}));
      await handler(route(visualTargets.tr,mainFrame));
      throw Error('fixture navigation stopped');
    },
  };
  const browser={newContext:async opts=>{
    assert.equal(opts.serviceWorkers,'block');
    return {newPage:async()=>page,routeWebSocket:async(_,fn)=>{ws=fn},route:async(_,fn)=>{handler=fn},close:async()=>{}};
  }};
  try {
    await assert.rejects(measure(browser,390,visualTargets.tr,dir,{
      fetch:async()=>{fetches++;return {status:()=>302,dispose:async()=>{}}}
    }),/fixture navigation stopped/);
    assert.deepEqual({fetches,aborts,closed},{fetches:1,aborts:3,closed:1});
  } finally {await rm(dir,{recursive:true,force:true});}
});
