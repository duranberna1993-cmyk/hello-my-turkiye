import {test} from 'node:test';
import assert from 'node:assert/strict';
import {createHash} from 'node:crypto';
import worker from './worker.mjs';
import {InferenceQuota, MODELS} from './quota.mjs';

const staging = 'https://hellomyturkiye.com/hmt-test/';
const token = 'offline-fixture-token';
const supply = (env, path, auth = token) => worker.fetch(new Request('https://worker.example' + path, {
  method: 'POST', headers: {'X-HMT-Test-Token': auth},
}), env);

function fixture(changeProof = proof => proof) {
  const data = new Map();
  let lock = Promise.resolve();
  const calls = [];
  const env = {
    HMT_TEST_TOKEN: token,
    HMT_AI_ENABLED: '1',
    HMT_STAGE_COMPOSE_ENABLED: '1',
    GEMINI_API_KEY: 'offline-fixture-key',
    AI: {run: async model => {
      calls.push(model);
      return {response: 'Verified test response.'};
    }},
    get HMT_FREE_PROFILE() {
      const make = engine => changeProof({staging, model: MODELS[engine], checkedAt: Date.now(),
        freePlan: true, billingDisabled: true, projectNumber: '1234', accountId: 'f'.repeat(32),
        keyFingerprint: createHash('sha256').update(this.GEMINI_API_KEY).digest('hex')});
      return JSON.stringify({gemini: make('gemini'), cloudflare: make('cloudflare')});
    },
  };
  const guard = new InferenceQuota({storage: {
    transaction(callback) {
      const operation = lock.then(() => callback({
        get: async key => data.get(key),
        put: async values => Object.entries(values).forEach(([key, value]) => data.set(key, value)),
      }));
      lock = operation.catch(() => {});
      return operation;
    },
  }}, env);
  env.HMT_INFERENCE_QUOTA = {
    idFromName: name => (assert.equal(name, staging), name),
    get: () => ({fetch: (url, options) => guard.fetch(new Request(url, options))}),
  };
  return {env, calls, data};
}

test('shared reservation caps concurrent Cloudflare and Gemini at ten attempts', async t => {
  const {env, calls} = fixture();
  t.mock.method(globalThis, 'fetch', async () => {
    calls.push(MODELS.gemini);
    return Response.json({candidates: [{content: {parts: [{text: 'Gemini.'}]}}]});
  });
  assert.equal((await supply(env, '/test-gemini')).status, 200);
  const responses = await Promise.all(Array.from({length: 29}, (_, i) =>
    supply(env, i % 2 ? '/test-gemini' : '/test-cloudflare')));
  assert.equal(responses.filter(r => r.ok).length, 9);
  assert.equal(calls.length, 10);
  assert.ok(calls.includes(MODELS.gemini) && calls.includes(MODELS.cloudflare));
});

test('genuine primary adapter 503 consumes a slot and fallback consumes another', async t => {
  const {env, calls, data} = fixture();
  t.mock.method(globalThis, 'fetch', async () => {
    calls.push(MODELS.gemini);
    return new Response(null, {status: 503});
  });
  const response = await supply(env, '/test');
  assert.equal(response.status, 200);
  assert.equal((await response.json()).yedek_motor, true);
  assert.deepEqual(calls, [MODELS.gemini, MODELS.cloudflare]);
  assert.equal(data.get('attempts').length, 2);
});

test('rolling rate cap survives a wall clock minute boundary', async t => {
  const {env, calls} = fixture();
  const clock = t.mock.method(Date, 'now', () => 119_999);
  for (let i = 0; i < 10; i++) assert.equal((await supply(env, '/test-cloudflare')).status, 200);
  clock.mock.mockImplementation(() => 120_001);
  assert.equal((await supply(env, '/test-cloudflare')).status, 502);
  clock.mock.mockImplementation(() => 179_999);
  assert.equal((await supply(env, '/test-cloudflare')).status, 200);
  assert.equal(calls.length, 11);
});

test('local daily cap cannot reset when fresh entitlement arrives', async t => {
  const {env, calls} = fixture();
  let time = 10 * 60_000;
  t.mock.method(Date, 'now', () => time);
  for (let i = 0; i < 20; i++) {
    time += 60_000;
    assert.equal((await supply(env, '/test-cloudflare')).status, 200);
  }
  time += 60_000;
  assert.equal((await supply(env, '/test-cloudflare')).status, 502);
  assert.equal(calls.length, 20);
});

test('missing, stale, wrong and chargeable entitlement never calls an uncertified adapter', async t => {
  const fetchSpy = t.mock.method(globalThis, 'fetch', async () => { throw new Error('network'); });
  const falsify = [
    proof => ({...proof, checkedAt: Date.now() - 86_400_000}),
    proof => ({...proof, staging: 'https://hellomyturkiye.com/'}),
    proof => ({...proof, billingDisabled: false}),
    proof => ({...proof, projectNumber: null}),
    proof => ({...proof, keyFingerprint: 'f'.repeat(64)}),
  ];
  for (const change of falsify) {
    const {env, calls} = fixture(change);
    assert.equal((await supply(env, '/test-gemini')).status, 502);
    assert.deepEqual(calls, []);
  }
  const {env, calls} = fixture();
  delete env.HMT_FREE_PROFILE;
  assert.equal((await supply(env, '/test')).status, 502);
  assert.equal((await supply(env, '/test-cloudflare', 'invalid')).status, 401);
  assert.equal(fetchSpy.mock.callCount(), 0);
  assert.deepEqual(calls, []);
});

test('manual free-plan flag and an unavailable quota namespace never authorize a call', async () => {
  const {env, calls} = fixture();
  env.HMT_FREE_PLANS_CONFIRMED = '1';
  delete env.HMT_INFERENCE_QUOTA;
  assert.equal((await supply(env, '/test-cloudflare')).status, 502);
  assert.deepEqual(calls, []);
});

test('composition requires a separate server credential', async () => {
  const {env, calls} = fixture();
  const compose = key => worker.fetch(new Request('https://worker.example/compose', {
    method: 'POST',
    headers: {'X-HMT-Compose-Token': key, 'Content-Type': 'application/json'},
    body: '{}',
  }), env);
  env.HMT_COMPOSE_TOKEN = token;
  assert.equal((await compose(token)).status, 401);
  env.HMT_COMPOSE_TOKEN = 'fixture-exclusive-compose-token';
  assert.equal((await compose(token)).status, 401);
  assert.equal((await compose(env.HMT_COMPOSE_TOKEN)).status, 400);
  assert.deepEqual(calls, []);
});

test('estimated Neuron budget rejects high-input calls before any account debit', async t => {
  const {env, data} = fixture();
  let time = 360_000;
  t.mock.method(Date, 'now', () => time);
  const stub = env.HMT_INFERENCE_QUOTA.get(staging);
  for (let i = 0; i < 5; i++) {
    time += 60_000;
    const reservation = await stub.fetch('https://quota.example/reserve', {method: 'POST',
      body: JSON.stringify({engine: 'cloudflare', model: MODELS.cloudflare, inputBytes: 16000})});
    assert.equal(reservation.status, i < 4 ? 204 : 429);
  }
  const balance = data.get('cloudflare:day:0');
  assert.equal(balance.count, 4);
  assert.ok(balance.units <= 6_000);
});

test('composition uses a single fallback and fails closed when neither provider is eligible', async t => {
  const compose = env => worker.fetch(new Request('https://worker.example/compose', {
    method: 'POST',
    headers: {'X-HMT-Compose-Token': env.HMT_COMPOSE_TOKEN, 'Content-Type': 'application/json'},
    body: JSON.stringify({message: 'Plan a family trip', language: 'en', city: 'zonguldak',
      topic: 'places', plan_days: 2, mode: 'intro', verified_text: 'Verified guide entry.'}),
  }), env);
  const {env, calls} = fixture();
  env.HMT_COMPOSE_TOKEN = 'fixture-exclusive-compose-token';
  const outbound = t.mock.method(globalThis, 'fetch', async () => new Response(null, {status: 503}));
  let response = await compose(env);
  assert.equal(response.status, 200);
  assert.equal((await response.json()).yedek_motor, true);
  assert.equal(outbound.mock.callCount(), 1);
  assert.deepEqual(calls, [MODELS.cloudflare]);
  const blocked = fixture(proof => ({...proof, billingDisabled: false}));
  blocked.env.HMT_COMPOSE_TOKEN = env.HMT_COMPOSE_TOKEN;
  response = await compose(blocked.env);
  assert.equal(response.status, 502);
  assert.deepEqual(blocked.calls, []);
  assert.equal(outbound.mock.callCount(), 1);
});

test('pilot and emergency switches prevent any model or reservation', async t => {
  const {env, calls, data} = fixture();
  const gemini = t.mock.method(globalThis, 'fetch', async () => {
    throw new Error('unexpected outbound request');
  });
  env.HMT_COMPOSE_TOKEN = 'fixture-exclusive-compose-token';
  env.HMT_STAGE_COMPOSE_ENABLED = '0';
  const compose = await worker.fetch(new Request('https://worker.example/compose', {
    method: 'POST',
    headers: {'X-HMT-Compose-Token': env.HMT_COMPOSE_TOKEN},
  }), env);
  assert.equal(compose.status, 503);
  env.HMT_AI_ENABLED = '0';
  assert.equal((await supply(env, '/test-fallback')).status, 503);
  const stub = env.HMT_INFERENCE_QUOTA.get(staging);
  assert.equal((await stub.fetch('https://quota.example/reserve', {method: 'POST'})).status, 503);
  assert.equal(gemini.mock.callCount(), 0);
  assert.deepEqual(calls, []);
  assert.equal(data.size, 0);
});

test('paid or failed attempt is not refunded and credential data never persists', async t => {
  const {env, calls, data} = fixture();
  t.mock.method(globalThis, 'fetch', async () => {
    throw new DOMException('timed out', 'TimeoutError');
  });
  const response = await supply(env, '/test');
  assert.equal(response.status, 200);
  assert.equal((await response.json()).gemini_hata_kodu, 504);
  assert.deepEqual(calls, [MODELS.cloudflare]);
  const attempts = data.get('attempts');
  assert.deepEqual(attempts.map(entry => entry.engine), ['gemini', 'cloudflare']);
  assert.deepEqual(Object.keys(attempts[0]).sort(), ['engine','time','units']);
  assert.equal(JSON.stringify(attempts).includes(env.GEMINI_API_KEY), false);
});

test('controlled fallback makes and counts both adapter calls before simulating failure', async t => {
  const {env, calls, data} = fixture();
  const primary = t.mock.method(globalThis, 'fetch', async () =>
    Response.json({candidates: [{content: {parts: [{text: 'Hello from Gemini.'}]}}]}));
  const response = await supply(env, '/test-fallback');
  assert.equal(response.status, 200);
  const body = await response.json();
  assert.equal(body.simulasyon, true);
  assert.equal(body.yedek_motor, true);
  assert.equal(primary.mock.callCount(),1);
  assert.deepEqual(calls, [MODELS.cloudflare]);
  assert.deepEqual(data.get('attempts').map(entry => entry.engine), ['gemini','cloudflare']);
});

test('private pilot exercises durable reservations without hitting a model', async t => {
  const {env, calls, data} = fixture();
  const primary = t.mock.method(globalThis, 'fetch', async () => {
    throw new Error('unexpected outbound request');
  });
  env.HMT_STAGE_COMPOSE_ENABLED = '0';
  const results = await Promise.all(Array.from({length:30}, () => supply(env,'/test-quota')));
  assert.equal(results.filter(r => r.status===200).length,10);
  assert.equal(results.filter(r => r.status===429).length,20);
  assert.equal(primary.mock.callCount(),0);
  assert.deepEqual(calls,[]);
  assert.equal(data.get('attempts').length,10);
  env.HMT_STAGE_COMPOSE_ENABLED='1';
  assert.equal((await supply(env,'/test-quota')).status,409);
});

test('Gemini request uses minimal thinking and rejects a truncated completion', async t => {
  const {env, calls, data} = fixture();
  const primary = t.mock.method(globalThis, 'fetch', async (url, options) => {
    assert.equal(url, 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-lite:generateContent');
    assert.equal(options.redirect, 'error');
    assert.equal(options.headers['x-goog-api-key'], env.GEMINI_API_KEY);
    const payload = JSON.parse(options.body);
    assert.deepEqual(payload.generationConfig.thinkingConfig, {thinkingLevel:'minimal'});
    assert.equal(Object.hasOwn(payload,'tools'),false);
    return Response.json({candidates:[{finishReason:'MAX_TOKENS',content:{parts:[{text:'Truncated'}]}}]});
  });
  const response = await supply(env, '/test');
  const answer = await response.json();
  assert.equal(response.status, 200);
  assert.equal(answer.cevap,'Verified test response.');
  assert.equal(answer.yedek_motor,true);
  assert.equal(primary.mock.callCount(),1);
  assert.deepEqual(calls,[MODELS.cloudflare]);
  assert.deepEqual(data.get('attempts').map(entry=>entry.engine),['gemini','cloudflare']);
});
