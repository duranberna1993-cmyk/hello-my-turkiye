import test from "node:test";
import assert from "node:assert/strict";
import {
  classifyRequest,
  isAllowedRequest,
  isAllowedTestUrl,
  isAllowedWebSocket,
  isPlannerUrl,
} from "./safety.js";

test("yalnızca HMT test kökündeki sayfa navigasyonu kabul edilir", () => {
  assert.equal(
    isAllowedTestUrl("https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/"),
    true,
  );
  assert.equal(isAllowedTestUrl("https://hellomyturkiye.com/"), false);
  assert.equal(
    isAllowedTestUrl("https://hellomyturkiye.com/hmt-test/../wp-admin/"),
    false,
  );
  assert.equal(
    isAllowedTestUrl("https://example.org/hmt-test/page/"),
    false,
  );
});

test("Tatil Planlayıcı URL'leri her kaynak türünde yasaktır", () => {
  const planner = "https://hellomyturkiye.com/hmt-test/tatil-planlayici/";
  assert.equal(isPlannerUrl(planner), true);
  assert.equal(isAllowedTestUrl(planner), false);
  assert.equal(isAllowedRequest("stylesheet", planner), false);
});

test("normal WordPress CSS ve JS ver parametresi kabul edilir", () => {
  assert.equal(
    isAllowedRequest(
      "stylesheet",
      "https://hellomyturkiye.com/hmt-test/wp-content/themes/site/style.css?ver=6.2",
    ),
    true,
  );
  assert.equal(
    isAllowedRequest(
      "script",
      "https://hellomyturkiye.com/hmt-test/wp-content/plugins/site/app.js?ver=1.4",
    ),
    true,
  );
});

test("yalnızca Google Fonts font/CSS kaynakları gereken türde kabul edilir", () => {
  assert.equal(
    isAllowedRequest(
      "stylesheet",
      "https://fonts.googleapis.com/css2?family=Tienne",
    ),
    true,
  );
  assert.equal(
    isAllowedRequest(
      "font",
      "https://fonts.gstatic.com/s/tienne/v1/font.woff2",
    ),
    true,
  );
  assert.equal(
    isAllowedRequest(
      "script",
      "https://fonts.googleapis.com/anything.js",
    ),
    false,
  );
});

test("test kökü içindeki görsel, font, CSS ve JS kabul edilir", () => {
  const root = "https://hellomyturkiye.com/hmt-test/wp-content/uploads/";
  assert.equal(isAllowedRequest("image", `${root}cover.jpg`), true);
  assert.equal(isAllowedRequest("font", `${root}font.woff2`), true);
  assert.equal(isAllowedRequest("stylesheet", `${root}site.css?ver=1`), true);
  assert.equal(isAllowedRequest("script", `${root}site.js?ver=1`), true);
});

test("yazma metotları ve kapsam dışı kaynaklar güvenli kabul edilmez", () => {
  assert.equal(
    isAllowedRequest("other", "https://example.org/collect"),
    false,
  );
  assert.equal(
    isAllowedRequest(
      "image",
      "https://hellomyturkiye.com/hmt-test/wp-admin/image.jpg",
    ),
    false,
  );
});

test("WebSocket'ler izinli değildir", () => {
  assert.equal(
    isAllowedWebSocket("wss://hellomyturkiye.com/hmt-test/socket"),
    false,
  );
  // Tüm WebSocket hedefleri engellenir.
  assert.equal(
    isAllowedWebSocket("wss://example.org/socket"),
    false,
  );
});

test("kaynak türü CSS/JS/font/görsel olarak sınıflandırılır", () => {
  assert.equal(classifyRequest("stylesheet", "https://x.test/a.css"), "stylesheet");
  assert.equal(classifyRequest("script", "https://x.test/a.js"), "script");
  assert.equal(classifyRequest("font", "https://x.test/a.woff2"), "font");
  assert.equal(classifyRequest("image", "https://x.test/a.jpg"), "image");
});
