import assert from 'node:assert/strict';
import {readFile,mkdtemp,rm} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
import {test} from 'node:test';
import {createHash} from 'node:crypto';
import {englishRestaurantIssues} from './restaurants-acceptance.mjs';
import {measure,restaurantTargets,visualTargets} from './session.mjs';

const ref=JSON.parse(await readFile(new URL('restaurants-tr-reference.json',import.meta.url),'utf8'));
test('accepts matching catalogue and identifies independent metadata, layout, and card violations',()=>{
  const url=restaurantTargets['restaurants-en'];
  const layer={
    restaurant:{cardIds:ref.cardIds,filterKeys:ref.filterKeys,showcase:6,sections:ref.sections,
      cards:ref.tiers.map(([id,tier,grant])=>({id,tier,grant,detailLinks:0,websiteLinks:0,paidRibbon:false})),
      titles:['Restaurants in Zonguldak']},
    lang:'en-US',canonical:[{url}],hreflang:['en','tr'].map(lang=>({lang,url:restaurantTargets['restaurants-'+lang]})),
    robots:['noindex, nofollow'],social:{description:['Find restaurants in Zonguldak'],'og:title':['Local restaurants'],'og:image':['cover.jpg']},
    hero:{image:'cover.jpg'},schema:[{entities:[{type:'WebPage',url}]}],H1:[{text:'Restaurants',visible:true}],
  };
  const evidence={initial:layer,rendered:structuredClone(layer),font:{family:'Tienne',faces:[400,700].map(weight=>({weight,status:'loaded'}))}};
  assert.deepEqual(englishRestaurantIssues(evidence,ref,restaurantTargets),[]);
  const changed=evidence.rendered;
  changed.restaurant.cardIds=ref.cardIds.slice().reverse();
  changed.restaurant.sections=['hmtfood__list'];
  changed.restaurant.cards.find(c=>c.tier==='basic').detailLinks=1;
  changed.restaurant.cards.find(c=>c.grant==='publisher_funded_promotion').paidRibbon=true;
  changed.social['og:title'].push('Zonguldak');
  assert.deepEqual(new Set(englishRestaurantIssues(evidence,ref,restaurantTargets)),new Set([
    'restaurant-tr-catalog-order','restaurant-layout-parity','restaurant-basic-card-policy','restaurant-publisher-grant-policy','restaurant-og-title',
  ]));
});

test('records bounded failed TR preview evidence before assertion, without ticket or raw source',async()=>{
  const dir=await mkdtemp(join(tmpdir(),'hmt-observe-'));
  const url=visualTargets['dentistry-tr'];
  const ticket='a'.repeat(64),source='b'.repeat(64),review='c'.repeat(64);
  const body=Buffer.from('synthetic source');
  const headers={'x-hmt-preview-state':'dentistry-source-hash-hold','x-hmt-preview-trace':'authorized-template',
    'x-hmt-dentistry-diag':'stage=hold-fixture;sha='+source+';loaded='+review+';file=/private/fixture.php',
    'cache-control':'private, no-store','vary':'X-HMT-Preview'};
  const response={headers:()=>headers,status:()=>200,url:()=>url,body:async()=>body,ok:()=>true,dispose:async()=>{}};
  let handler;
  const frame={};
  const req={url:()=>url,resourceType:()=>'document',isNavigationRequest:()=>true,method:()=>'GET',headers:()=>({}),frame:()=>frame};
  const ctx={newPage:async()=>page,routeWebSocket:async()=>{},route:async(_,fn)=>{handler=fn;},close:async()=>{}};
  const page={addInitScript:async()=>{},mainFrame:()=>frame,url:()=>url,
    goto:async()=>{await handler({request:()=>req,fulfill:async()=>{},abort:async()=>{}});return response;}};
  try {
    await assert.rejects(measure({newContext:async()=>ctx},390,url,dir,{
      previewTicket:ticket,fetch:async()=>response,capture:()=>assert.fail('held candidate must not be accepted'),
    }),/Protected candidate not rendered/);
    const saved=await readFile(join(dir,'preview-observation.json'),'utf8');
    const observation=JSON.parse(saved);
    assert.equal(observation.upstream.headers['x-hmt-preview-state'],'dentistry-source-hash-hold');
    assert.equal(observation.browser.headers['x-hmt-preview-trace'],'authorized-template');
    assert.deepEqual(observation.source,{phpSourceSha256:source,reviewClassSha256:review,
      upstreamBodySha256:createHash('sha256').update(body).digest('hex')});
    assert.ok(!saved.includes(ticket)&&!saved.includes('/private/')&&!saved.includes(body.toString()));
  } finally {
    await rm(dir,{recursive:true,force:true});
  }
});
