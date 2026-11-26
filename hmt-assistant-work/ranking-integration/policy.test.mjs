import {test} from 'node:test';
import assert from 'node:assert/strict';
import {rankBusinesses,affiliateLink,authorizeModel} from './policy.mjs';
import worker from './worker.mjs';

const zng={city:'zonguldak',topic:'restaurants',district:'merkez'};
const today='20261126';
const names=Array.from({length:10},(_,i)=>({id:i+1,name:'Case '+(i+1),...zng}));
const campaign=(id,type,data={})=>({id,type,verified:true,start:'20261101',end:'20261130',...zng,...data});

test('verified editorial, active sponsor and monthly precede free; maximum five and no duplicate',()=>{
 const result=rankBusinesses([...names,names[1]],[campaign(8,'curated'),campaign(7,'sponsor'),campaign(6,'monthly'),
   campaign(8,'monthly'),campaign(9,'sponsor',{end:'20261125'}),campaign(10,'sponsor',{verified:false})],{...zng,today});
 assert.deepEqual(result.map(r=>[r.id,r.placement]),[[8,'curated'],[7,'sponsor'],[6,'monthly'],[1,'free'],[2,'free']]);
});

test('city, topic and district replace irrelevant campaign priority',()=>{
 const campaigns=[campaign(6,'curated',{city:'bartin'}),campaign(7,'sponsor',{topic:'places'}),campaign(8,'monthly',{district:'kozlu'})];
 const result=rankBusinesses([...names,{...names[0],id:20,city:'bartin'}],campaigns,{...zng,today});
 assert.deepEqual(result.map(x=>x.id),[1,2,3,4,5]);
});

test('affiliate switch retains tracking and only uses verified HTTPS origins',()=>{
 const base={service:'bus',languages:['tr'],active:true,verified:true,priority:1,parameterMap:{destination:'to'}};
 const a={...base,name:'A',url:'https://alpha.example/?ref=keep',verifiedOrigin:'https://alpha.example'};
 const b={...base,name:'B',url:'https://beta.example/',verifiedOrigin:'https://beta.example',priority:2};
 assert.equal(affiliateLink([a,b],{service:'bus',language:'tr',parameters:{destination:'Zonguldak'}}).url,'https://alpha.example/?ref=keep&to=Zonguldak');
 assert.equal(affiliateLink([{...a,active:false},b],{service:'bus',language:'tr'}).provider,'B');
 assert.equal(affiliateLink([{...a,url:'https://wrong.example/'}],{service:'bus',language:'tr'}),null);
 assert.equal(affiliateLink([a],{service:'flight',language:'tr'}),null);
});

test('paid or missing provider evidence fails closed',async()=>{
 assert.equal(await authorizeModel({},'gemini'),false);
 const guard=HMT_FREE_USAGE_GUARD=>({HMT_FREE_USAGE_GUARD:{fetch:HMT_FREE_USAGE_GUARD}});
 assert.equal(await authorizeModel(guard(async()=>Response.json({engine:'gemini',freePlanConfirmed:true,budgetReserved:false})),'gemini'),false);
 assert.equal(await authorizeModel(guard(async()=>Response.json({engine:'gemini',freePlanConfirmed:true,budgetReserved:true})),'cloudflare'),false);
 assert.equal(await authorizeModel(guard(async()=>Response.json({engine:'gemini',freePlanConfirmed:true,budgetReserved:true})),'gemini'),true);
});

test('Worker denies missing test auth and performs no inference without usage guard',async t=>{
 t.mock.method(globalThis,'fetch',async()=>{throw Error('unexpected outbound request')});
 const url='https://local.example/test';
 const env={HMT_TEST_TOKEN:'fixture',GEMINI_API_KEY:'fixture',AI:{run(){throw Error('unexpected inference')}}};
 const denied=await worker.fetch(new Request(url,{method:'POST'}),env);
 assert.equal(denied.status,401);
 const closed=await worker.fetch(new Request(url,{method:'POST',headers:{'X-HMT-Test-Token':'fixture'}}),env);
 assert.equal(closed.status,503);
 assert.equal((await closed.json()).durum,'UCRETSIZ_KULLANIM_DOGRULANMADI');
 assert.equal(fetch.mock.callCount(),0);
});

test('authenticated Worker consumes verified staging records and labels server ranking',async t=>{
 const rows=names.map(x=>({...x}));
 t.mock.method(globalThis,'fetch',async (url,options)=>{
   assert.equal(url.pathname,'/hmt-test/wp-json/hmt-assistant/v1/context');
   assert.equal(url.searchParams.get('city'),'zonguldak');
   assert.equal(options.redirect,'manual');
   return Response.json({version:'0.1.8',...zng,lang:'tr',
     city_url:'https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/',
     topic_url:'https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=restaurants',
     listings:rows,records:[],directory_status:'registry_verified',local_date:today,
     campaigns:[campaign(9,'curated'),campaign(7,'sponsor')]});
 });
 const res=await worker.fetch(new Request('https://local.example/chat',{method:'POST',
   headers:{'X-HMT-Test-Token':'fixture','Content-Type':'application/json'},
   body:JSON.stringify({message:"Zonguldak’ta nerede yemek yiyebiliriz?",language:'tr',city:'bartin'})}),
   {HMT_TEST_TOKEN:'fixture',HMT_BRIDGE_KEY:'1'.repeat(64)});
 assert.equal(res.status,200);
 const body=await res.json();
 assert.deepEqual(body.hmt.listings.map(x=>x.id),[9,7,1,2,3]);
 assert.match(body.cevap,/HELLO MY ÖNERİYOR/);
 assert.match(body.cevap,/Sponsorlu Tanıtım/);
 assert.match(body.hmt.topic_url,/hmt_konu=restaurants/);
});

test('follow-up reuses latest explicit conversation province ahead of selector',async t=>{
 let city;
 t.mock.method(globalThis,'fetch',async (url)=>{
   city=url.searchParams.get('city');
   return new Response('',{status:404});
 });
 const res=await worker.fetch(new Request('https://local.example/chat',{method:'POST',
   headers:{'X-HMT-Test-Token':'fixture','Content-Type':'application/json'},
   body:JSON.stringify({message:'Peki nerede yemek yiyebiliriz?',language:'tr',city:'zonguldak',
     history:[{role:'user',content:'Trabzon’da nereye gidelim?'}]})}),
   {HMT_TEST_TOKEN:'fixture',HMT_BRIDGE_KEY:'1'.repeat(64)});
 assert.equal(city,'trabzon');
 assert.equal((await res.json()).durum,'HMT_VERISI_YOK');
});

test('Worker requests ranked contract and forwards a selected district',async t=>{
 t.mock.method(globalThis,'fetch',async url=>{
   assert.equal(url.searchParams.get('contract'),'ranked-v1');
   assert.equal(url.searchParams.get('district'),'karadeniz-eregli');
   return Response.json({version:'0.1.8',city:'zonguldak',topic:'restaurants',lang:'tr',
     district:'karadeniz-eregli',city_url:'https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/',
     listings:[{id:13,name:'Fixture',placement:'sponsor'}],records:[],directory_status:'server_ranked'});
 });
 const req=new Request('https://local.example/chat',{method:'POST',headers:{'X-HMT-Test-Token':'fixture','Content-Type':'application/json'},
   body:JSON.stringify({message:'Nerede yemek yiyebiliriz?',city:'zonguldak',district:'karadeniz-eregli',language:'tr'})});
 const response=await worker.fetch(req,{HMT_TEST_TOKEN:'fixture',HMT_BRIDGE_KEY:'1'.repeat(64)});
 assert.equal(response.status,200);
 assert.match((await response.json()).cevap,/Sponsorlu Tanıtım/);
});

test('serialized concurrent reservations enforce visitor limits and free entitlement',async()=>{
 const {reserveUsage}=await import('./quota.mjs');
 const data=new Map();let tail=Promise.resolve();
 const storage={transaction(run){
   const next=tail.then(()=>run({get:async k=>data.get(k),
     put:async entries=>Object.entries(entries).forEach(([k,v])=>data.set(k,v))}));
   tail=next.catch(()=>{});return next;
 }};
 const input={visitor:'1'.repeat(64),operation:'message'};
 const now=Date.UTC(2026,10,26);
 const runs=await Promise.all(Array.from({length:15},()=>reserveUsage(storage,input,null,now)));
 assert.equal(runs.filter(x=>x.allowed).length,5);
 const inference={...input,operation:'inference',engine:'gemini',units:3};
 assert.equal((await reserveUsage(storage,inference,null,now)).allowed,false);
 const proof={engine:'gemini',freePlanConfirmed:true,expiresAt:now+10,remaining:5,windowId:'fixture'};
 assert.equal((await reserveUsage(storage,inference,proof,now)).allowed,true);
 assert.equal((await reserveUsage(storage,inference,proof,now)).allowed,false);
 assert.equal((await reserveUsage(storage,inference,proof,now+10)).allowed,false);
});

test('bus request returns the existing affiliate target without AI or invented search parameters',async t=>{
 const url='https://www.bilet.com/?referrer=fixture';
 t.mock.method(globalThis,'fetch',async request=>{
   assert.equal(request.searchParams.get('city'),'zonguldak');
   assert.equal(request.searchParams.get('topic'),'transport');
   return Response.json({version:'0.1.8',city:'zonguldak',topic:'transport',lang:'tr',
     city_url:'https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/',
     listings:[],records:[],directory_status:'server_ranked',
     affiliates:[{url,verifiedOrigin:'https://www.bilet.com',name:'Bilet.com',
       service:'bus',languages:['tr','en'],active:true,verified:true,priority:1}]});
 });
 const req=new Request('https://local.example/chat',{method:'POST',headers:{'X-HMT-Test-Token':'fixture','Content-Type':'application/json'},
   body:JSON.stringify({message:"İstanbul'dan Zonguldak'a otobüs bileti almak istiyorum",city:'zonguldak',language:'tr'})});
 const response=await worker.fetch(req,{HMT_TEST_TOKEN:'fixture',HMT_BRIDGE_KEY:'1'.repeat(64)});
 const body=await response.json();
 assert.equal(response.status,200);
 assert.equal(body.booking.url,url);
 assert.equal(fetch.mock.callCount(),1);
});
