import test from "node:test";
import assert from "node:assert/strict";
import { fetchInitialHtml } from "./http.js";

const originalFetch = globalThis.fetch;

test.afterEach(() => {
  globalThis.fetch = originalFetch;
});

test("HTML yanıtını ve aynı test kökündeki yönlendirme zincirini kaydeder", async () => {
  const requests: string[] = [];
  globalThis.fetch = (async (input: string | URL | Request) => {
    const url = String(input);
    requests.push(url);

    if (requests.length === 1) {
      return new Response(null, {
        status: 302,
        headers: { location: "/hmt-test/sehirler/zonguldak/" },
      });
    }

    return new Response("<html><title>Test</title></html>", {
      status: 200,
      headers: { "content-type": "text/html" },
    });
  }) as typeof fetch;

  const result = await fetchInitialHtml(
    "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak",
  );

  assert.equal(result.status, 200);
  assert.equal(result.redirectChain.length, 1);
  assert.match(result.html, /<title>Test<\/title>/);
});

test("kapsam dışına çıkan yönlendirme reddedilir ve takip edilmez", async () => {
  let calls = 0;
  globalThis.fetch = (async () => {
    calls += 1;
    return new Response(null, {
      status: 302,
      headers: { location: "https://example.org/outside" },
    });
  }) as typeof fetch;

  await assert.rejects(
    fetchInitialHtml("https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/"),
    /Kapsam dışı yönlendirme/,
  );
  assert.equal(calls, 1);
});

test("redirect Location eksikse yönlendirme başarısız sayılır", async () => {
  globalThis.fetch = (async () =>
    new Response(null, { status: 301 })) as typeof fetch;

  await assert.rejects(
    fetchInitialHtml("https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/"),
    /Location başlığı yok/,
  );
});

test("Tatil Planlayıcı URL'sine ilk istek gönderilmez", async () => {
  let calls = 0;
  globalThis.fetch = (async () => {
    calls += 1;
    return new Response("no");
  }) as typeof fetch;

  await assert.rejects(
    fetchInitialHtml(
      "https://hellomyturkiye.com/hmt-test/tatil-planlayici/",
    ),
  );
  assert.equal(calls, 0);
});
