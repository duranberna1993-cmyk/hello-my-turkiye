import test from "node:test";
import assert from "node:assert/strict";
import { readFile } from "node:fs/promises";
import { expectedPages, assertExactInventory, hasAllWidths, ROOTS } from "./scope.js";
import { isAllowedTestUrl, isAllowedRequest, isSameAuditPage } from "./safety.js";
import { fetchInitialHtml } from "./http.js";
import type { Inventory } from "./types.js";
test("44 sabit TR/EN görünüm, eksiksiz ve benzersiz", async () => {
  const inventory = JSON.parse(await readFile(new URL("../inventory-full.json", import.meta.url), "utf8")) as Inventory;
  assertExactInventory(inventory, "full");
  assert.equal(inventory.pages.length, 44);
  assert.equal(new Set(inventory.pages.map(p => p.url)).size, 44);
  assert.equal(new Set(inventory.pages.map(p => p.id)).size, 44);
  assert(inventory.pages.every(p => isAllowedTestUrl(p.url)));
  assert.equal(inventory.pages.filter(p => p.language === "tr").length, 22);
  assert.equal(inventory.pages.filter(p => p.language === "en").length, 22);
});
test("eksik, değişmiş veya tekrarlı envanter reddedilir", () => {
  const pages = expectedPages("full");
  assert.throws(() => assertExactInventory({name:"x", pages:pages.slice(1)}, "full"));
  assert.throws(() => assertExactInventory({name:"x", pages:[...pages.slice(1),pages[1]!]}, "full"));
  assert.throws(() => assertExactInventory({name:"x", pages:pages.map((p,i)=>i===0?{...p,topic:"hospitals"}:p)}, "full"));
});
test("Hastaneler, Tatil Planlayıcı, bilinmeyen ve çift parametre engellenir", () => {
  for (const root of Object.values(ROOTS)) {
    for (const q of ["hospitals", "hospital", "holiday_planner", "holiday-planner", "tatil-planlayici", "unknown", "%68ospitals", "health&hmt_konu=hospitals", "health&lang=en", "health&x=1"]) {
      const url = root+"?hmt_konu="+q;
      assert.equal(isAllowedTestUrl(url),false,url);
      assert.equal(isAllowedRequest("navigation",url),false,url);
    }
    assert.equal(isAllowedTestUrl(root+"?hmt_konu=health"),true);
  }
  assert.equal(isAllowedTestUrl("https://hellomyturkiye.com/hmt-test/sehirler/bartin/"),false);
  assert.equal(isAllowedRequest("script", "https://hellomyturkiye.com/hmt-test/wp-content/plugins/x/holiday_planner.js"),false);
  assert.equal(isAllowedRequest("image", "https://hellomyturkiye.com/hmt-test/wp-content/uploads/hospitals.jpg"),false);
});
test("navigasyon aynı konu ve dilde kalır; pilot diğer konulara geçemez", () => {
  assert(isSameAuditPage(ROOTS.tr,ROOTS.tr.slice(0,-1)));
  assert(!isSameAuditPage(ROOTS.tr,ROOTS.tr+"?hmt_konu=health"));
  assert(!isSameAuditPage(ROOTS.tr,ROOTS.en));
  assert(!isSameAuditPage(ROOTS.tr+"?hmt_konu=health", ROOTS.tr+"?hmt_konu=medical"));
});
test("ham HTTP farklı onaylı konuya yönlendirmeyi de takip etmez", async () => {
  const old=globalThis.fetch; let calls=0;
  try {
    globalThis.fetch=(async()=>{calls++; return new Response(null,{status:302,headers:{location:ROOTS.tr+"?hmt_konu=medical"}});}) as typeof fetch;
    await assert.rejects(fetchInitialHtml(ROOTS.tr+"?hmt_konu=health"),/Kapsam dışı yönlendirme/);
    assert.equal(calls,1);
  } finally {globalThis.fetch=old;}
});
test("tekrarlı ya da eksik ekran genişliği kabul edilmez", () => {
  assert(hasAllWidths([1440,768,390,320].map(width=>({width}))));
  assert(!hasAllWidths([1440,768,390,390].map(width=>({width}))));
});
