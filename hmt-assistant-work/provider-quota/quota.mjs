export const MODELS = Object.freeze({
  gemini: 'gemini-3.1-flash-lite',
  cloudflare: '@cf/meta/llama-3.1-8b-instruct-fast',
});
const staging = 'https://hellomyturkiye.com/hmt-test/';
const minuteMs = 60_000;
const dayMs = 86_400_000;

export class InferenceQuota {
  constructor(state, env) {
    this.storage = state.storage;
    this.env = env;
  }

  async fetch(request) {
    if (request.method !== 'POST' || new URL(request.url).pathname !== '/reserve') {
      return new Response(null, {status: 404});
    }
    try {
      const {engine, model, keyFingerprint} = await request.json();
      if (!Object.hasOwn(MODELS, engine) || model !== MODELS[engine]) {
        return new Response(null, {status: 403});
      }

      // This private service must verify plan, mapped credential, and exclusive use.
      // No browser input, dashboard flag, or Worker environment string proves eligibility.
      const response = await this.env.HMT_FREE_ENTITLEMENT.fetch('https://hmt-entitlement.internal/verify', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({staging, engine, model, keyFingerprint}),
      });
      if (!response.ok) return new Response(null, {status: 403});
      const proof = await response.json();
      const now = Date.now();
      if (proof.staging !== staging || proof.engine !== engine || proof.model !== model ||
          proof.freePlan !== true || proof.paidCallsBlocked !== true || proof.exclusive !== true ||
          !Number.isSafeInteger(proof.checkedAt) || proof.checkedAt > now ||
          now - proof.checkedAt >= minuteMs ||
          (engine === 'gemini' && (!/^[a-f0-9]{64}$/.test(keyFingerprint) ||
            proof.keyFingerprint !== keyFingerprint))) {
        return new Response(null, {status: 403});
      }
      // A conservative local attempts budget, independent of provider token/Neuron debits.
      // Enforce both possible Pacific offsets for Gemini and UTC for Cloudflare.
      const dayOffset = engine === 'gemini' ? [7, 8].map(hours => hours * 3_600_000) : [0];
      const allowed = await this.storage.transaction(async txn => {
        const [storedAttempts, ...storedDays] = await Promise.all([
          txn.get('attempts'),
          ...dayOffset.map(offset => txn.get(engine + ':day:' + offset)),
        ]);
        const time = Date.now();
        if (time < now || time - proof.checkedAt >= minuteMs) return false;
        const attempts = storedAttempts ?? [];
        if (!Array.isArray(attempts) ||
            attempts.some(attempt => !Number.isSafeInteger(attempt) || attempt > time)) return false;
        const recent = attempts.filter(attempt => time - attempt < minuteMs);
        if (recent.length >= 10) return false;
        const counts = dayOffset.map((offset, i) => {
          const day = Math.floor((time - offset) / dayMs);
          const stored = storedDays[i];
          if (stored && (!Number.isSafeInteger(stored.day) || stored.day > day ||
              !Number.isSafeInteger(stored.count) || stored.count < 0)) return null;
          return {day, count: stored?.day === day ? stored.count : 0};
        });
        if (counts.some(entry => !entry || entry.count >= 20)) return false;
        await txn.put({
          attempts: [...recent, time],
          ...Object.fromEntries(dayOffset.map((offset, i) => [
            engine + ':day:' + offset, {day: counts[i].day, count: counts[i].count + 1},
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

export async function requireInferenceQuota(env, engine) {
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
      body: JSON.stringify({engine, model: MODELS[engine], keyFingerprint}),
    });
    status = response.status;
  } catch {
    status = 503;
  }
  if (status !== 204) {
    throw Object.assign(new Error('INFERENCE_QUOTA_DENIED'), {status: status === 429 ? 429 : 503});
  }
}
