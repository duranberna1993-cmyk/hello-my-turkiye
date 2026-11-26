export const MODELS = Object.freeze({
  gemini: 'gemini-3.1-flash-lite',
  cloudflare: '@cf/meta/llama-3.1-8b-instruct-fast',
});
const staging = 'https://hellomyturkiye.com/hmt-test/';
const minuteMs = 60_000;
const dayMs = 86_400_000;
const profileLifetime = dayMs;
export const OUTPUT_TOKENS = Object.freeze({gemini: 512, cloudflare: 384});
const MAX_INPUT_BYTES = 16_000;
const estimatedUnits = (engine, inputBytes) => {
  const input = inputBytes + 512;
  if (engine === 'gemini') return input + OUTPUT_TOKENS.gemini;
  // Budget estimate for this alias. Cloudflare account usage remains authoritative.
  return Math.ceil(input * 80_000 / 1_000_000 +
    OUTPUT_TOKENS.cloudflare * 300_000 / 1_000_000);
};

export class InferenceQuota {
  constructor(state, env) {
    this.storage = state.storage;
    this.env = env;
  }

  async fetch(request) {
    if (request.method !== 'POST' || new URL(request.url).pathname !== '/reserve') {
      return new Response(null, {status: 404});
    }
    if (this.env.HMT_AI_ENABLED !== '1') return new Response(null, {status: 503});
    try {
      const {engine, model, keyFingerprint, inputBytes} = await request.json();
      if (!Object.hasOwn(MODELS, engine) || model !== MODELS[engine] ||
          !Number.isSafeInteger(inputBytes) || inputBytes < 1 || inputBytes > MAX_INPUT_BYTES) {
        return new Response(null, {status: 403});
      }
      // Private deployment configuration records a verified provider account.
      // Provider-enforced Free/billing-disabled status prevents paid calls.
      const proof = JSON.parse(this.env.HMT_FREE_PROFILE ?? '{}')?.[engine];
      const now = Date.now();
      if (!proof || proof.staging !== staging || proof.model !== model ||
          proof.freePlan !== true || proof.billingDisabled !== true ||
          !Number.isSafeInteger(proof.checkedAt) || proof.checkedAt > now ||
          now - proof.checkedAt >= profileLifetime ||
          (engine === 'gemini' && (!/^\d+$/.test(proof.projectNumber ?? '') ||
            !/^[a-f0-9]{64}$/.test(keyFingerprint) || proof.keyFingerprint !== keyFingerprint)) ||
          (engine === 'cloudflare' && !/^[a-f0-9]{32}$/.test(proof.accountId ?? ''))) {
        return new Response(null, {status: 403});
      }
      const units = estimatedUnits(engine, inputBytes);
      // A conservative local attempts budget, independent of provider token/Neuron debits.
      // Enforce both possible Pacific offsets for Gemini and UTC for Cloudflare.
      const dayOffset = engine === 'gemini' ? [7, 8].map(hours => hours * 3_600_000) : [0];
      const allowed = await this.storage.transaction(async txn => {
        const [storedAttempts, ...storedDays] = await Promise.all([
          txn.get('attempts'),
          ...dayOffset.map(offset => txn.get(engine + ':day:' + offset)),
        ]);
        const time = Date.now();
        if (time < now || time - proof.checkedAt >= profileLifetime) return false;
        const attempts = storedAttempts ?? [];
        if (!Array.isArray(attempts) ||
            attempts.some(attempt => !attempt || !Number.isSafeInteger(attempt.time) || attempt.time > time ||
              !Object.hasOwn(MODELS, attempt.engine) || !Number.isSafeInteger(attempt.units) || attempt.units < 1)) return false;
        const recent = attempts.filter(attempt => time - attempt.time < minuteMs);
        if (recent.length >= 10) return false;
        if (engine === 'gemini' && recent.filter(attempt => attempt.engine === engine)
          .reduce((sum, attempt) => sum + attempt.units, units) > 180_000) return false;
        const accounts = dayOffset.map((offset, i) => {
          const day = Math.floor((time - offset) / dayMs);
          const stored = storedDays[i];
          if (stored && (!Number.isSafeInteger(stored.day) || stored.day > day ||
              !Number.isSafeInteger(stored.count) || stored.count < 0 ||
              !Number.isSafeInteger(stored.units) || stored.units < 0)) return null;
          return {day, count: stored?.day === day ? stored.count : 0,
            units: stored?.day === day ? stored.units : 0};
        });
        const dayLimit = engine === 'gemini' ? 200 : 20;
        const unitLimit = engine === 'gemini' ? 2_000_000 : 6_000;
        if (accounts.some(entry => !entry || entry.count >= dayLimit ||
            entry.units + units > unitLimit)) return false;
        await txn.put({
          attempts: [...recent, {time, engine, units}],
          ...Object.fromEntries(dayOffset.map((offset, i) => [
            engine + ':day:' + offset, {...accounts[i], count: accounts[i].count + 1, units: accounts[i].units + units},
          ])),
        });
        return true;
      });
      return new Response(null, {status: allowed ? 204 : 429});
    } catch {
      return new Response(null, {status: 503});
    }
  }
}

export async function requireInferenceQuota(env, engine, inputBytes) {
  if (env.HMT_AI_ENABLED !== '1') throw Object.assign(new Error('INFERENCE_DISABLED'), {status: 503});
  let status;
  try {
    let keyFingerprint = null;
    if (engine === 'gemini') {
      const bytes = new TextEncoder().encode(env.GEMINI_API_KEY);
      const digest = new Uint8Array(await crypto.subtle.digest('SHA-256', bytes));
      keyFingerprint = Array.from(digest, byte => byte.toString(16).padStart(2, '0')).join('');
    }
    const quota = env.HMT_INFERENCE_QUOTA.get(env.HMT_INFERENCE_QUOTA.idFromName(staging));
    const response = await quota.fetch('https://hmt-quota.internal/reserve', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({engine, model: MODELS[engine], keyFingerprint, inputBytes}),
    });
    status = response.status;
  } catch {
    status = 503;
  }
  if (status !== 204) {
    throw Object.assign(new Error('INFERENCE_QUOTA_DENIED'), {status: status === 429 ? 429 : 503});
  }
}
