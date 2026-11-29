// Reusable equivalent of the separate browser measurements. Not run in this handoff.
import { chromium } from 'playwright';
import assert from 'node:assert/strict';

const origin = 'https://staging.hellomyturkiye.com';
const browser = await chromium.launch({ args: ['--disable-features=Translate'] });
try {
  for (const [lang, path] of [['en','/en/cities/zonguldak/'], ['tr','/sehirler/zonguldak/']]) {
    const page = await browser.newPage({ viewport: { width: 390, height: 844 }, locale: lang });
    const response = await page.goto(origin + path + '?hmt_konu=hearing_aids', { waitUntil: 'load', timeout: 30000 });
    assert.equal(response?.status(), 200);
    assert.ok(page.url().startsWith(origin + path), page.url());
    await page.locator('[data-hmt-guide-first="hearing_aids"]').waitFor({ state: 'attached', timeout: 10000 });
    await page.evaluate(() => document.fonts.ready.then(() => null));
    const metrics = await page.evaluate(() => {
      const guide = document.querySelector('[data-hmt-guide-first="hearing_aids"]');
      const headline = guide.querySelector('.hmtip__hero h2');
      const hero = guide.querySelector('.hmtip__hero img');
      const motifs = [...guide.querySelectorAll('[class*="hmt-hear-art"]')]
        .map(el => getComputedStyle(el).backgroundImage).filter(value => value !== 'none');
      return {
        lang: document.documentElement.lang,
        translated: /\btranslated-/.test(document.documentElement.className),
        headline: headline?.textContent.trim(),
        titleFont: headline && getComputedStyle(headline).fontFamily,
        tienne: [...document.fonts].filter(f => /Tienne/i.test(f.family) && f.status === 'loaded').map(f => f.weight),
        hero: hero?.naturalWidth || 0,
        motifs: new Set(motifs).size,
        css: !!document.querySelector('link[href*="/hearing.css"]'),
        common: document.body.classList.contains('hmt-registry-health'),
        placements: [...guide.querySelectorAll('[data-hmtcb-placement]')].map(e => e.dataset.hmtcbPlacement),
        ids: [...new Set([...guide.querySelectorAll('#hmtfood-list a[href*="listing_id="]')]
          .map(a => new URL(a.href).searchParams.get('listing_id')))],
        width: innerWidth,
        overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth,
      };
    });
    console.log(JSON.stringify(metrics));
    assert.equal(metrics.width, 390);
    assert.ok(!metrics.translated && metrics.lang.toLowerCase().startsWith(lang));
    assert.ok(metrics.css && metrics.common && !metrics.overflow);
    assert.deepEqual(metrics.ids, ['9214','9215','9216']);
    assert.match(metrics.titleFont, /Tienne/);
    assert.ok(metrics.hero && metrics.motifs);
    if (lang === 'en') assert.match(metrics.headline, /hearing/i);
    if (lang === 'en' && process.env.HMT_REQUIRE_BANNER === '1') assert.ok(metrics.placements.length);
    await page.close();
  }
} finally {
  await browser.close();
}
