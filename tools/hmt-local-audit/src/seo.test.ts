import test from "node:test";
import assert from "node:assert/strict";
import { compareSeo, duplicateFindings, extractSeo } from "./seo.js";

const base = "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/";

test("ham HTML'den temel SEO alanları ve mutlak bağlantılar çıkarılır", () => {
  const seo = extractSeo(`<!doctype html>
    <html><head>
      <title>Zonguldak</title>
      <meta name="description" content="Şehir hakkında">
      <link rel="canonical" href="/hmt-test/sehirler/zonguldak/">
      <link rel="alternate" hreflang="en" href="/hmt-test/en/cities/zonguldak/">
      <meta property="og:title" content="OG başlık">
      <meta name="twitter:card" content="summary">
      <script type="application/ld+json">{"@type":"Place"}</script>
    </head><body>
      <h1>Zonguldak</h1><img src="/hmt-test/cover.jpg" alt="Kapak">
    </body></html>`, base);

  assert.deepEqual(seo.title, ["Zonguldak"]);
  assert.deepEqual(seo.h1, ["Zonguldak"]);
  assert.equal(
    seo.canonical[0],
    "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/",
  );
  assert.equal(seo.hreflang[0]?.language, "en");
  assert.equal(
    seo.imageSources[0]?.src,
    "https://hellomyturkiye.com/hmt-test/cover.jpg",
  );
  assert.equal(seo.jsonLd.length, 1);
});

test("JSON-LD parse hatası veri olarak kaydedilir, test süreci çökmez", () => {
  const seo = extractSeo(
    '<script type="application/ld+json">{bad}</script>',
    base,
  );
  assert.deepEqual(seo.jsonLd, [{ invalidJsonLd: true }]);
});

test("mükerrer tekil SEO etiketlerini bulur", () => {
  const seo = extractSeo(`
    <title>A</title><title>B</title>
    <meta name="description" content="1">
    <meta name="description" content="2">
    <link rel="canonical" href="/a">
    <link rel="canonical" href="/b">
    <meta property="og:title" content="1">
    <meta property="og:title" content="2">
  `, base);

  const findings = duplicateFindings(seo);
  assert(findings.some((value) => value.includes("Mükerrer title")));
  assert(findings.some((value) => value.includes("Mükerrer description")));
  assert(findings.some((value) => value.includes("Mükerrer canonical")));
  assert(findings.some((value) => value.includes("og:title")));
});

test("serialize edilmiş alan farklıysa karşılaştırma fark döndürür", () => {
  const before = extractSeo("<title>Önce</title>", base);
  const after = extractSeo("<title>Sonra</title>", base);
  assert(compareSeo(before, after).some((item) => item.startsWith("title:")));
});
