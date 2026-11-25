import assert from "node:assert/strict";
import { createServer } from "node:http";
import { mkdtemp, readFile, rm, writeFile } from "node:fs/promises";
import { tmpdir } from "node:os";
import { join } from "node:path";
import test from "node:test";
import { chromium } from "playwright";
import { scanBrowserPage } from "./browser.js";
import { fetchInitialHtml } from "./http.js";
import { compareSeo, extractSeo } from "./seo.js";
import { isAllowedRequest, isAllowedTestUrl } from "./safety.js";
import { expectedPages } from "./scope.js";

const [item] = expectedPages("full");
const originalFetch = globalThis.fetch;
const asset = "/hmt-test/wp-content/audit-fixture/";
const documentHtml = `<!doctype html><meta charset=utf-8><title>İlk</title>
<link rel=canonical href="/hmt-test/sehirler/zonguldak/">
<style>body{margin:0}.clipped{position:relative;overflow:hidden;width:100%;height:20px}
.motif{position:absolute;left:110%;width:40px;height:10px;background:red}
@media(max-width:350px){.content{width:430px}}</style>
<h1>Yerel sayfa</h1><div class=clipped><i class=motif></i></div><p class=content>Metin</p>
<svg width="undefined" height="undefined"><g transform="scale(NaN)"></g></svg>
<script>document.title="Render";</script>`;

test("URL policy checks the 44 pages and rejects excluded navigation and resources", () => {
  assert.equal(expectedPages("full").length, 44);
  assert.ok(expectedPages("full").every(page => isAllowedTestUrl(page.url)));
  for (const url of [
    item.url.replace("/hmt-test", ""),
    item.url.replace("zonguldak", "bartin"),
    item.url + "?hmt_konu=hospitals",
    item.url + "?hmt_konu=holiday_planner",
    item.url.replace("https:", "http:"),
    "https://example.invalid/",
  ]) assert.equal(isAllowedTestUrl(url), false, url);
  assert.ok(isAllowedRequest("image", new URL(asset + "motif.svg?ver=1", item.url).href));
  assert.equal(isAllowedRequest("other", new URL(asset + "request", item.url).href), false);
});

let local;
let localApi;
const hits = [];
let httpScenario = "ok";
let browserScenario = "ok";
const server = createServer((request, response) => {
  const url = new URL(request.url, local);
  hits.push(url.pathname);
  if (url.pathname.endsWith("/reset.js") || httpScenario === "reset") {
    request.socket.destroy();
  } else if (url.pathname.endsWith("/hang.js") || httpScenario === "timeout") {
    return; // The client timeout owns cancellation.
  } else if (url.pathname.endsWith("/redirect.js")) {
    response.writeHead(302, { location: "https://example.invalid/forbidden.js" }).end();
  } else if (url.pathname.endsWith("/same.js")) {
    response.writeHead(302, { location: asset + "target.js" }).end();
  } else if (httpScenario === "canonical" && !url.pathname.endsWith("/")) {
    response.writeHead(302, { location: url.pathname + "/" }).end();
  } else if (httpScenario === "outside") {
    response.writeHead(302, { location: "https://example.invalid/outside" }).end();
  } else if (url.pathname.endsWith(".js")) {
    response.writeHead(200, { "content-type": "text/javascript" }).end("");
  } else {
    const extra = browserScenario === "diagnostics"
      ? `<script src="${asset}redirect.js"></script><script src="${asset}same.js"></script>
         <img src="https://example.invalid/blocked.png"><script src="${asset}reset.js"></script>`
      : browserScenario === "aborted" ? `<img src="${asset}cancel.jpg">` : "";
    response.writeHead(200, { "content-type": "text/html; charset=utf-8" }).end(documentHtml + extra);
  }
});
test.before(async () => {
  await new Promise((resolve, reject) => server.listen(0, "127.0.0.1", resolve).once("error", reject));
  local = `http://127.0.0.1:${server.address().port}`;
});
test.after(async () => {
  await localApi?.dispose();
  server.closeAllConnections();
  await new Promise(resolve => server.close(resolve));
});

test("production HTTP transport handles canonical redirect, denied redirect, timeout and reset on loopback", async () => {
  const savedTimeout = AbortSignal.timeout;
  globalThis.fetch = (input, options) => {
    const url = new URL(input);
    assert.equal(url.origin, new URL(item.url).origin, "unexpected outbound fetch");
    assert.equal(options.redirect, "manual");
    return originalFetch(local + url.pathname + url.search, options);
  };
  try {
    httpScenario = "canonical";
    const raw = await fetchInitialHtml(item.url.slice(0, -1));
    assert.equal(raw.redirectChain.length, 1);
    assert.equal(raw.finalUrl, item.url);
    assert.match(raw.html, /<title>İlk/);
    httpScenario = "outside";
    const before = hits.length;
    await assert.rejects(fetchInitialHtml(item.url), /Kapsam dışı yönlendirme/);
    assert.equal(hits.length - before, 1);
    httpScenario = "timeout";
    AbortSignal.timeout = ms => {
      assert.equal(ms, 30_000);
      return savedTimeout(200);
    };
    await assert.rejects(fetchInitialHtml(item.url), { name: "TimeoutError" });
    AbortSignal.timeout = savedTimeout;
    httpScenario = "reset";
    await assert.rejects(fetchInitialHtml(item.url), error =>
      ["UND_ERR_SOCKET", "ECONNRESET"].includes(error.cause?.code));
  } finally {
    httpScenario = "ok";
    globalThis.fetch = originalFetch;
    AbortSignal.timeout = savedTimeout;
  }
});

test("production Playwright scanner captures SVG, SEO and true versus clipped overflow", { timeout: 85_000 }, async () => {
  const { request } = await import("playwright");
  localApi = await request.newContext();
  const outputDir = await mkdtemp(join(tmpdir(), "hmt-offline-"));
  const launch = chromium.launch.bind(chromium);
  chromium.launch = async options => {
    // Chromium cannot reach the network directly. Only the adapter below contacts loopback.
    const browser = await launch({
      ...options,
      ...(process.env.HMT_CHROMIUM ? { executablePath: process.env.HMT_CHROMIUM } : {}),
      proxy: { server: "http://127.0.0.1:1" },
      args: ["--disable-background-networking"],
    });
    const newContext = browser.newContext.bind(browser);
    browser.newContext = async contextOptions => {
      const context = await newContext(contextOptions);
      const register = context.route.bind(context);
      context.route = (pattern, handler) => register(pattern, route => {
        route.fetch = async fetchOptions => {
          const url = new URL(route.request().url());
          assert.equal(url.origin, new URL(item.url).origin);
          assert.equal(fetchOptions.maxRedirects, 0);
          assert.equal(fetchOptions.timeout, 30_000);
          if (url.pathname.endsWith("/cancel.jpg")) {
            await route.abort("aborted");
            return;
          }
          if (browserScenario === "disposed" && contextOptions.viewport.width === 390) {
            const disposed = await request.newContext();
            await disposed.dispose();
            try {
              return await disposed.get(local + url.pathname);
            } catch (error) {
              assert.match(String(error), /closed|disposed/i);
              // Playwright versions use different wording for this lifecycle error.
              throw new Error("route.fetch: Request context disposed.", { cause: error });
            }
          }
          return localApi.get(local + url.pathname + url.search, {
            ...fetchOptions,
            timeout: 1000,
          });
        };
        return handler(route);
      });
      // Use an actual Playwright navigation timeout at a shorter fixture deadline.
      const newPage = context.newPage.bind(context);
      context.newPage = async () => {
        const page = await newPage();
        const goto = page.goto.bind(page);
        page.goto = (url, options) => {
          assert.equal(options.timeout, 45_000);
          return goto(url, { ...options, timeout: 2500 });
        };
        return page;
      };
      return context;
    };
    return browser;
  };
  try {
    const scan = () => scanBrowserPage(item, { outputDir, runId: "offline" });
    const good = await scan();
    assert.equal(good.status, "completed", JSON.stringify({findings: good.findings, errors: good.errors}));
    assert.equal(good.viewports.length, 4);
    const at = width => good.viewports.find(view => view.width === width);
    assert.equal(at(390).horizontalOverflow, false);
    assert.ok(at(390).offenders.includes("i.motif"));
    assert.equal(at(320).documentWidth, 430);
    assert.equal(at(320).horizontalOverflow, true);
    assert.ok(at(320).offenders.includes("p.content"));
    assert.equal(good.sourceSeo.title[0], "İlk");
    assert.equal(good.renderedSeo.title[0], "Render");
    assert.deepEqual(good.seoDifferences, ["title: ilk HTML ve render edilmiş DOM farklı."]);
    assert.deepEqual(compareSeo(good.sourceSeo, extractSeo(documentHtml, item.url)), []);
    assert.ok(good.errors.console.some(entry => /svg.*width.*undefined/.test(entry.text)));
    assert.ok(good.errors.console.some(entry => /svg.*height.*undefined/.test(entry.text)));
    assert.ok(good.errors.console.some(entry => /transform.*NaN/.test(entry.text)));
    console.log("SVG: 3 console signatures; SEO: title changed; 390px clipped / 320px document 430px.");
    assert.equal(good.findings.filter(finding => /svg|NaN/.test(finding.title)).length, 0);
    assert.deepEqual((await readFile(join(outputDir, at(390).firstScreen))).subarray(0, 8),
      Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]));

    browserScenario = "diagnostics";
    const reset = await scan();
    assert.ok(reset.errors.blockedRequests.some(entry => entry.url.endsWith("forbidden.js")));
    assert.ok(reset.errors.blockedRequests.some(entry => entry.url.endsWith("target.js")));
    assert.ok(reset.errors.blockedRequests.some(entry => entry.url.endsWith("blocked.png")));
    assert.ok(!hits.includes(asset + "target.js"));
    assert.ok(reset.errors.failedRequests.some(entry => /ECONNRESET|socket hang up/i.test(entry.error)));
    assert.equal(reset.status, "failed", "unsettled blocking script times out with the current catch");
    assert.ok(reset.findings.some(entry => /goto: Timeout/.test(entry.detail)));
    console.log("Redirects blocked before target request; reset leaves a navigation timeout.");

    browserScenario = "aborted";
    const aborted = await scan();
    assert.equal(aborted.status, "completed");
    assert.ok(aborted.errors.failedRequests.some(entry => entry.error.includes("ERR_ABORTED")));

    browserScenario = "disposed";
    const disposed = await scan();
    assert.equal(disposed.status, "failed");
    assert.equal(disposed.httpStatus, 200);
    assert.deepEqual(disposed.viewports.map(view => view.width), [1440, 768, 320]);
    assert.ok(disposed.errors.failedRequests.some(entry => /disposed/i.test(entry.error)));
    assert.ok(disposed.findings.some(entry => entry.title.includes("390px") && /Timeout/.test(entry.detail)));

    console.log("ERR_ABORTED captured; disposed context leaves only the 390px viewport incomplete.");

    // Load the actual CLI report builder without executing its live entry point.
    const source = await readFile(new URL("./cli.js", import.meta.url), "utf8");
    const entry = source.lastIndexOf("\nrun().catch(");
    assert.ok(entry > 0);
    const moduleFile = new URL(`./.offline-report-${process.pid}.mjs`, import.meta.url);
    await writeFile(moduleFile, source.slice(0, entry) + "\nexport { createReport };\n", { flag: "wx" });
    try {
      const { createReport } = await import(moduleFile.href);
      assert.equal(createReport("fixture", "pilot", [good], 1).passed, true);
      assert.equal(createReport("fixture", "pilot", [disposed], 1).passed, false);
      assert.equal(createReport("fixture", "pilot", [good], 2).passed, false);
      assert.equal(createReport("fixture", "pilot", [good], 2).summary.failedCount, 1);
      assert.equal(createReport("fixture", "pilot", [{ ...good, viewports: [at(390), at(390), at(390), at(390)] }], 1).passed, false);
      console.log("CLI acceptance rejects a failed, a missing, and a duplicate viewport case.");
    } finally {
      await rm(moduleFile);
    }
  } finally {
    chromium.launch = launch;
    await rm(outputDir, { recursive: true, force: true });
  }
});
