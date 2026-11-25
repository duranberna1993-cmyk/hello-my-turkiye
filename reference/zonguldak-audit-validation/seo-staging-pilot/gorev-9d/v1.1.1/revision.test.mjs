import assert from 'node:assert/strict';
import {test} from 'node:test';
import https from 'node:https';
import {EventEmitter} from 'node:events';
import {fontPolicy} from './cdn.mjs';
import {checkSeoLayers, permits} from './accept.mjs';

const jakarta='https://fonts.googleapis.com/css?family=Plus+Jakarta+Sans:400%2C%2C600&display=swap&ver=4.14.1';
const tienne='https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap';
const font='https://fonts.gstatic.com/s/tienne/v20/example-name.woff2';
const css=`/* latin */ @font-face {
 font-family: 'Tienne'; font-style: normal; font-weight: 400; font-display: swap;
 src: url(${font}) format('woff2'); unicode-range: U+0000-00FF, U+0131;
}`;
const response=(body,status=200,contentType='text/css')=>({status,contentType,body:Buffer.from(body)});

test('exact CDN URLs, GET and subresource types only',()=>{
  const p=fontPolicy();
  for (const url of [jakarta,tienne,tienne+'&ver=7.1.5']) assert.ok(p.permits(url,'GET',false,'stylesheet'));
  for (const url of [tienne+'&text=x',tienne+'&ver=8',tienne.replace('https:','http:'),
    tienne.replace('.com/','.com:443/'),tienne.replace('https://','https://user@'),
    jakarta.replace('%2C%2C','%2C'),font]) assert.ok(!p.permits(url,'GET',false,'stylesheet'));
  for(const type of ['fetch','xhr','websocket','document','script','image']) assert.ok(!p.permits(tienne,'GET',false,type));
  assert.ok(!p.permits(tienne,'POST',false,'stylesheet'));
  assert.ok(!p.permits(tienne,'GET',true,'stylesheet'));
  assert.ok(!permits('https://hellomyturkiye.com/wp-content/a.css','GET',false,'stylesheet'));
});

test('verified CSS grants exact WOFF2 URL only in its measurement',async()=>{
  const woff=Buffer.alloc(48);woff.write('wOF2');woff.writeUInt32BE(48,8);
  const p=fontPolicy(async(_,type)=>type==='font'?response(woff,200,'font/woff2'):response(css));
  assert.ok(!p.permits(font,'GET',false,'font'));
  await p.load(tienne,'stylesheet',{});
  assert.ok(p.permits(font,'GET',false,'font'));
  assert.ok(!p.permits(font+'?v=1','GET',false,'font'));
  assert.ok(!p.permits(font,'GET',false,'script'));
  assert.ok(!fontPolicy().permits(font,'GET',false,'font'));
  const output=await p.load(font,'font',{});
  assert.equal(output.headers['content-type'],'font/woff2');
  const bad=fontPolicy(async(_,type)=>type==='font'?response('not a font',200,'font/woff2'):response(css));
  await bad.load(tienne,'stylesheet',{});
  await assert.rejects(bad.load(font,'font',{}),/WOFF2/);
});

test('rejects imports, injected dependencies, unrelated fonts and CSS MIME mismatch',async()=>{
  for(const body of ['@import "https://evil.example";'+css,
    css.replace(font,'https://hellomyturkiye.com/file.woff2'),
    css.replace('/s/tienne/','/s/plusjakartasans/'),
    css.replace('font-display: swap','font-display: url(https://evil.example)'),
    css+' body{background:url(https://evil.example)}']) {
    const p=fontPolicy(async()=>response(body));
    await assert.rejects(p.load(tienne,'stylesheet',{}));
    assert.ok(!p.permits(font,'GET',false,'font'));
  }
  await assert.rejects(fontPolicy(async()=>response(css,200,'text/html')).load(tienne,'stylesheet',{}),/content type/);
});

test('isolated HTTPS transport retains malformed query, records HTTP and never follows Location',async t=>{
  const seen=[];
  t.mock.method(https,'get',(url,options,callback)=>{
    seen.push({url,options});
    const req=new EventEmitter();
    const res=new EventEmitter();
    res.statusCode=seen.length===1?400:302;
    res.headers={'content-type':'text/html',location:'https://hellomyturkiye.com/', 'set-cookie':'x=y'};
    res.destroy=()=>req.emit('close');
    queueMicrotask(()=>callback(res));
    return req;
  });
  const p=fontPolicy();
  const a={}, b={};
  await assert.rejects(p.load(jakarta,'stylesheet',a),/HTTP 400/);
  await assert.rejects(p.load(tienne,'stylesheet',b),/redirect blocked/);
  assert.equal(a.status,400);assert.equal(b.status,302);
  assert.deepEqual(seen.map(x=>x.url),[jakarta,tienne]);
  for(const {options} of seen) {
    assert.equal(options.rejectUnauthorized,true);
    assert.deepEqual(Object.keys(options.headers).sort(),['Accept','Accept-Encoding','User-Agent']);
  }
});

const layer=(image)=>({title:['Education'],h1:['Education'],meta:{'og:image':[image],'twitter:image':[image]},owner:0});
test('Education mismatch remains open, each layer must match its own baseline',()=>{
  const base={initial:layer('a'),dom:layer('b'),xRobotsTag:'noindex'};
  assert.equal(checkSeoLayers(base,undefined,true).length,2);
  assert.equal(checkSeoLayers(base,base,true).length,2);
  assert.throws(()=>checkSeoLayers({...base,dom:layer('c')},base,true),/Render DOM/);
  assert.throws(()=>checkSeoLayers({...base,initial:layer('b')},base,true),/İlk HTML başlangıç/);
  assert.throws(()=>checkSeoLayers(base,undefined,false),/beklenmeyen SEO/);
  assert.throws(()=>checkSeoLayers({...base,dom:{...base.dom,title:['Changed']}},undefined,true),/beklenmeyen SEO/);
  assert.throws(()=>checkSeoLayers({...base,xRobotsTag:'index'},base,true),/X-Robots-Tag/);
});
