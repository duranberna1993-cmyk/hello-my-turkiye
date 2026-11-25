import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import { fileURLToPath } from "node:url";
import { createServer } from "node:http";
import { mkdtemp, readFile, rm, writeFile } from "node:fs/promises";
import { tmpdir } from "node:os";
import { join } from "node:path";
import test from "node:test";
import { chromium } from "playwright";
import { emptyResult, scanBrowserPage } from "./browser.js";
import { buildReport, refreshScreenshotChecks, renderHtmlReport } from "./report.js";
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
.local{overflow:auto;width:100%}.local table{width:600px}
.motif{position:absolute;left:110%;width:40px;height:10px;background:red}
@media(max-width:350px){.content{width:430px}}</style>
<h1 style="font-family:Tienne, sans-serif">Yerel sayfa</h1><div class=clipped><i class=motif></i></div><main><p class=content>Metin</p></main><div class=local><table><tr><td>Tablo</td></tr></table></div>
<svg width="undefined" height="undefined"><g transform="scale(NaN)"></g></svg>
<script>document.title="Render";</script><script src="${asset}opening.js"></script>`;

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
  const cli = fileURLToPath(new URL("./cli.js", import.meta.url));
  for (const args of [
    ["target", "zonguldak-dentistry-tr", "390"],
    ["target", "zonguldak-dentistry-tr", "320", "--authorize-staging"],
    ["target", "zonguldak-hospitals-tr", "390", "--authorize-staging"],
  ]) {
    const denied = spawnSync(process.execPath, [cli, ...args], {encoding: "utf8", timeout: 4000});
    assert.equal(denied.status, 1, denied.stderr);
    assert.match(denied.stderr, /Hedefli koşu/);
  }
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
  } else if (url.pathname.endsWith("/opening.js")) {
    setTimeout(() => response.writeHead(200, {"content-type": "text/javascript"}).end(""), 400);
  } else if (url.pathname.endsWith("/missing.jpg")) {
    response.writeHead(404).end();
  } else if (url.pathname.endsWith(".js")) {
    response.writeHead(200, { "content-type": "text/javascript" }).end("");
  } else {
    const extra = browserScenario === "diagnostics"
      ? `<script src="${asset}redirect.js"></script><script src="${asset}same.js"></script>
         <img src="https://example.invalid/blocked.png"><script src="${asset}reset.js"></script>
         <script src="${asset}fulfill.js"></script><img src="${asset}missing.jpg">`
      : browserScenario === "aborted" ? `<img src="${asset}cancel.jpg">`
        : browserScenario === "reload" ? `<script>if (!sessionStorage.fixtureReloaded) {
           sessionStorage.fixtureReloaded = "1"; setTimeout(() => location.reload(), 200);
         }</script>` : "";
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
    if (browserScenario === "launch-failure") throw new Error("fixture launch failure");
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
        const fulfill = route.fulfill.bind(route);
        route.fulfill = options => {
          if (route.request().url().endsWith("/fulfill.js")) throw new Error("fixture fulfill failure");
          return fulfill(options);
        };
        route.fetch = async fetchOptions => {
          const url = new URL(route.request().url());
          assert.equal(url.origin, new URL(item.url).origin);
          assert.equal(fetchOptions.maxRedirects, 0);
          assert.equal(fetchOptions.timeout, 30_000);
          if (url.pathname.endsWith("/cancel.jpg")) {
            throw new Error("net::ERR_ABORTED");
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
        const waitForLoadState = page.waitForLoadState.bind(page);
        page.waitForLoadState = (state, options) => {
          if (browserScenario === "load-timeout") {
            assert.equal(state, "load");
            assert.equal(options.timeout, 15_000);
            throw new Error("fixture load timeout");
          }
          return waitForLoadState(state, options);
        };
        return page;
      };
      return context;
    };
    return browser;
  };
  try {
    const scanFolder = () => join(outputDir, browserScenario);
    const scan = (widths) => scanBrowserPage(item, { outputDir: scanFolder(), runId: "offline" }, widths);
    const good = await scan();
    assert.equal(good.status, "completed", JSON.stringify({findings: good.findings, errors: good.errors}));
    assert.equal(good.viewports.length, 4);
    const at = width => good.viewports.find(view => view.width === width);
    assert.equal(at(390).horizontalOverflow, false);
    assert.deepEqual(at(390).overflowElements.find(element => element.selector === "i.motif"),
      {selector: "i.motif", decorative: true, container: "clipped"});
    assert.ok(at(390).overflowElements.some(element => element.selector === "table" && element.container === "local-scroll"));
    assert.equal(at(390).tienne.cssUsesTienne, true);
    assert.equal(at(390).tienne.loadedFaces, 0);
    assert.equal(at(390).tienne.renderedTienne, false);
    assert.ok(at(390).tienne.renderedSamples.find(sample => sample.selector === "h1").fonts.some(font => font.glyphCount > 0));
    assert.ok(good.openingFrames.some(frame => frame.phase === "before-domcontentloaded" && frame.elapsedMs >= 0),
      JSON.stringify(good.openingFrames));
    assert.ok(good.screenshotChecks.every(check => check.status === "verified"));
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
    assert.deepEqual(good.svgErrors.filter(error => error.width === 390).map(error => error.kind).sort(),
      ["NaN", "undefined", "undefined"]);
    const pair = JSON.parse(await readFile(join(scanFolder(), item.id, "390px", "seo-comparison.json"), "utf8"));
    assert.equal(pair.seoComparable, true);
    assert.deepEqual(pair.sourceSeo.title, ["İlk"]);
    assert.deepEqual(pair.renderedSeo.title, ["Render"]);
    assert.ok(good.findings.some(finding => finding.title.includes("SEO farkı") && finding.category === "info"));
    assert.deepEqual((await readFile(join(scanFolder(), at(390).firstScreen))).subarray(0, 8),
      Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]));

    browserScenario = "diagnostics";
    const reset = await scan([390]);
    assert.ok(reset.errors.blockedRequests.some(entry => entry.url.endsWith("forbidden.js")));
    assert.ok(reset.errors.blockedRequests.some(entry => entry.url.endsWith("target.js")));
    assert.ok(reset.errors.blockedRequests.some(entry => entry.url.endsWith("blocked.png")));
    assert.ok(!hits.includes(asset + "target.js"));
    assert.ok(reset.errors.failedRequests.some(entry => /ECONNRESET|socket hang up/i.test(entry.error)));
    assert.equal(reset.status, "completed", JSON.stringify(reset.measurements));
    assert.ok(!reset.findings.some(entry => /goto: Timeout/.test(entry.detail)));
    assert.ok(reset.requests.some(record => record.outcome === "tool" && record.stage === "fulfill" && record.width === 390));
    assert.ok(reset.requests.some(record => record.outcome === "connection" && record.stage === "fetch" && record.pageId === item.id));
    assert.ok(reset.requests.some(record => record.outcome === "http" && record.status === 404));
    assert.ok(!reset.requests.some(record => record.outcome !== "blocked" && /redirect\.js|same\.js|blocked\.png/.test(record.url)));
    console.log("Reset ve fulfill hatası sonlandırıldı: bloklayan scriptlere rağmen navigasyon tamamlandı.");

    browserScenario = "aborted";
    const aborted = await scan([390]);
    assert.equal(aborted.status, "completed");
    assert.ok(aborted.requests.some(record => record.outcome === "cancelled" && /ERR_ABORTED/.test(record.detail)));
    assert.equal(aborted.errors.failedRequests.length, 0);

    browserScenario = "disposed";
    const disposed = await scan([390]);
    assert.equal(disposed.status, "failed");
    assert.ok(disposed.requests.some(record => record.outcome === "context-closed" && /disposed/i.test(record.detail)));
    assert.equal(disposed.errors.failedRequests.length, 0);
    assert.ok(disposed.measurements.some(entry => entry.width === 390 && entry.status === "failed" && !/Timeout/.test(entry.detail)));

    browserScenario = "reload";
    const reloaded = await scan([390]);
    assert.equal(reloaded.status, "completed");
    assert.equal(reloaded.measurements[0].seoDifferences, undefined);
    assert.ok(reloaded.findings.some(entry => entry.title.includes("SEO karşılaştırılamadı")));

    browserScenario = "load-timeout";
    const loadTimeout = await scan([390]);
    assert.equal(loadTimeout.status, "failed");
    assert.equal(loadTimeout.measurements[0].stage, "render");

    browserScenario = "launch-failure";
    const failedLaunch = await scan([390]);
    assert.deepEqual(failedLaunch.measurements, [{width: 390, status: "failed", stage: "launch", detail: "fixture launch failure"}]);

    const metadata = {toolVersion: "fixture", codeSha256: "fixture", releaseCommit: null};
    const pendingPages = expectedPages("full").map(page => emptyResult(page));
    const pending = buildReport("fixture", "full", pendingPages, metadata);
    assert.equal(pending.passed, false);
    assert.deepEqual(pending.summary.measurements, {planned: 176, pending: 176, failed: 0, completed: 0});
    assert.equal(pending.summary.failedCount, 0);
    const full = buildReport("fixture", "full", [good, ...pendingPages.slice(1)], metadata);
    assert.equal(full.passed, false);
    assert.deepEqual(full.summary.measurements, {planned: 176, pending: 172, failed: 0, completed: 4});
    const report = buildReport("fixture", "target", [reset], metadata);
    assert.equal(report.passed, true);
    assert.equal(report.summary.blockedRequestCount, 3);
    assert.equal(report.summary.httpErrorCount, 1);
    assert.equal(report.summary.realNetworkErrorCount, 1);
    assert.equal(report.summary.toolErrorCount, 1);
    const badWidth = {...reset, measurements: [...reset.measurements, ...reset.measurements]};
    assert.equal(buildReport("fixture", "target", [badWidth], metadata).passed, false);
    assert.equal(buildReport("fixture", "target", [disposed], metadata).passed, false);
    const first = join(outputDir, "diagnostics", reset.viewports[0].firstScreen);
    const fullPage = join(outputDir, "diagnostics", reset.viewports[0].fullPage);
    const [firstPng, fullPng] = await Promise.all([readFile(first), readFile(fullPage)]);
    await rm(first);
    await writeFile(fullPage, "broken");
    await refreshScreenshotChecks(report, join(outputDir, "diagnostics"));
    assert.equal(report.passed, false);
    assert.equal(report.summary.screenshotIssueCount, 2);
    assert.match(renderHtmlReport(report), /Dosya eksik/);
    assert.match(renderHtmlReport(report), /Açılamıyor/);
    await Promise.all([writeFile(first, firstPng), writeFile(fullPage, fullPng)]);
    await refreshScreenshotChecks(report, join(outputDir, "diagnostics"));
    assert.equal(report.summary.screenshotIssueCount, 0);
    assert.equal(report.passed, true);
    console.log("176 plan satırı, SVG/font/taşma, aynı yanıt SEO ve eksik/bozuk PNG doğrulandı.");
  } finally {
    chromium.launch = launch;
    await rm(outputDir, { recursive: true, force: true });
  }
});
