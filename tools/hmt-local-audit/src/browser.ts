import { mkdir, writeFile } from "node:fs/promises";
import { resolve } from "node:path";
import { chromium, type BrowserContext, type Page, type Route } from "playwright";
import { inspectScreenshot } from "./evidence.js";
import { WIDTHS } from "./scope.js";
import { compareSeo, extractSeo } from "./seo.js";
import {
  classifyRequest,
  isAllowedRequest,
  isSameAuditPage,
} from "./safety.js";
import type {
  Finding, ElementOverflow, FontEvidence, RequestOutcome, ViewportMeasurement,
  InventoryPage,
  PageResult,
  ViewportResult,
} from "./types.js";

const HEIGHT = 960;
const READY_MS = 1_200;

type RunOptions = {
  outputDir: string;
  runId: string;
};

export function emptyResult(page: InventoryPage, widths: readonly number[] = WIDTHS): PageResult {
  return {
    id: page.id,
    name: page.name,
    language: page.language,
    topic: page.topic,
    requestedUrl: page.url,
    finalUrl: null,
    status: "pending",
    httpStatus: null,
    redirectChain: [],
    sourceSeo: null,
    renderedSeo: null,
    seoDifferences: [],
    findings: [],
    viewports: [],
    screenshots: [],
    measurements: widths.map(width => ({ width, status: "pending" })),
    requests: [],
    svgErrors: [],
    openingFrames: [],
    errors: {
      blockedRequests: [],
      failedRequests: [],
      resourceErrors: [],
      brokenImages: [],
      console: [],
      pageErrors: [],
      webSockets: [],
    },
    lcp: { valueMs: null, method: "Ölçülemedi" },
    cls: { value: null, method: "Ölçülemedi" },
    error: null,
  };
}

function addFinding(result: PageResult, finding: Finding): void {
  result.findings.push(finding);
}

function uniquePush<T>(array: T[], value: T): void {
  if (!array.some((item) => JSON.stringify(item) === JSON.stringify(value))) {
    array.push(value);
  }
}

async function prepareContext(width: number): Promise<BrowserContext> {
  const browser = await chromium.launch({
    headless: true,
    ...(process.env.HMT_CHROMIUM ? { executablePath: process.env.HMT_CHROMIUM } : {}),
  });

  // Her genişlikte ayrı tarayıcı süreci ve context.
  try {
    return await browser.newContext({
      viewport: { width, height: HEIGHT },
      deviceScaleFactor: 1,
      serviceWorkers: "block",
      acceptDownloads: false,
      ignoreHTTPSErrors: false,
    });
  } catch (error) {
    await browser.close().catch(() => {});
    throw error;
  }
}

async function closeContext(context: BrowserContext): Promise<void> {
  const browser = context.browser();
  await context.close().catch(() => {});
  await browser?.close().catch(() => {});
}

function messageOf(error: unknown): string {
  return error instanceof Error ? error.message : String(error);
}

function requestErrorOutcome(error: string, closing: boolean, phase: string): RequestOutcome {
  if (closing || /context disposed|target page, context or browser has been closed/i.test(error)) return "context-closed";
  if (/ERR_ABORTED/i.test(error)) return "cancelled";
  if (phase !== "fulfill" && /ECONNRESET|ECONNREFUSED|ERR_(?:CONNECTION|NETWORK|NAME_NOT_RESOLVED|TIMED_OUT)|socket hang up|timeout|ENOTFOUND/i.test(error)) return "connection";
  return "tool";
}

async function installGuards(context: BrowserContext, result: PageResult, measurement: ViewportMeasurement) {
  const handled = new WeakSet<object>();
  const active = new Set<Promise<void>>();
  let closing = false;

  await context.routeWebSocket("**/*", (socketRoute) => {
    const url = socketRoute.url();
    result.requests!.push({pageId: result.id, width: measurement.width, stage: "websocket", method: "CONNECT", url, outcome: "blocked"});
    uniquePush(result.errors.webSockets, { url, status: "blocked" });
    socketRoute.close({ code: 1008, reason: "Audit WebSocket trafiği kapalı" });
  });

  async function processRoute(route: Route) {
    const request = route.request();
    const url = request.url();
    const method = request.method();
    const kind = classifyRequest(request.resourceType(), url);
    const navigation = request.isNavigationRequest();
    const key = {pageId: result.id, width: measurement.width, url, method};
    let phase = "policy";

    async function block(reason: string, detailUrl = url) {
      handled.add(request);
      result.requests!.push({...key, stage: phase, outcome: "blocked", detail: reason + " " + detailUrl});
      uniquePush(result.errors.blockedRequests, { url: detailUrl, method, reason });
      await route.abort("blockedbyclient");
    }

    try {
      if (closing) {
        await route.abort("aborted");
        result.requests!.push({...key, stage: "policy", outcome: "context-closed"});
        return;
      }

      if (method !== "GET" && method !== "HEAD") {
        await block("Salt okunur denetimde GET/HEAD dışındaki metotlar engellendi.");
        return;
      }
      if (!isAllowedRequest(kind, url) || (navigation && !isSameAuditPage(result.requestedUrl, url))) {
        await block(navigation ? "Navigasyon yalnızca onaylı görünümde yapılabilir." : `Kapsam dışı ${kind} kaynağı engellendi.`);
        return;
      }

      phase = "fetch";
      const response = await route.fetch({ maxRedirects: 0, timeout: 30_000 });
      try {
        const status = response.status();
        const location = response.headers().location;
        if (status >= 300 && status < 400 && location) {
          phase = "redirect";
          const next = new URL(location, url).href;
          const allowed = isAllowedRequest(kind, next) && (!navigation || isSameAuditPage(url, next));
          await block(allowed ? "Tarayıcı yönlendirmesi güvenlik nedeniyle takip edilmedi" : "Kapsam dışı yönlendirme", next);
          return;
        }
        phase = "fulfill";
        await route.fulfill({ response });
        result.requests!.push({...key, stage: phase, outcome: "http", status});
        if (status >= 400) uniquePush(result.errors.resourceErrors, { url, status, type: request.resourceType() });
      } finally {
        await response.dispose().catch(() => {});
      }
    } catch (error) {
      const detail = messageOf(error);
      const outcome = requestErrorOutcome(detail, closing, phase);
      handled.add(request);
      result.requests!.push({...key, stage: phase, outcome, detail});
      if (outcome === "connection") uniquePush(result.errors.failedRequests, {url, error: detail});
      try {
        await route.abort("failed");
      } catch (abortError) {
        const detail = messageOf(abortError);
        result.requests!.push({...key, stage: "abort", outcome: requestErrorOutcome(detail, closing, "abort"), detail});
      }
    }
  }

  await context.route("**/*", (route) => {
    const task = processRoute(route);
    active.add(task);
    return task.finally(() => active.delete(task));
  });

  context.on("requestfailed", (request) => {
    const detail = request.failure()?.errorText ?? "Bilinmeyen ağ hatası";
    if (handled.has(request) || /blockedbyclient/i.test(detail)) return;
    const outcome = requestErrorOutcome(detail, closing, "browser");
    result.requests!.push({pageId: result.id, width: measurement.width, stage: "browser", url: request.url(), method: request.method(), outcome, detail});
    if (outcome === "connection") uniquePush(result.errors.failedRequests, {url: request.url(), error: detail});
  });

  return async () => {
    closing = true;
    await closeContext(context);
    await Promise.allSettled(active);
  };
}

async function collectLayout(page: Page): Promise<{
  documentWidth: number;
  viewportWidth: number;
  offenders: string[];
  overflowElements: ElementOverflow[];
  fontEvidence: Omit<FontEvidence, "renderedSamples" | "renderedTienne">;
  visibleImages: Array<{ src: string; loaded: boolean; naturalWidth: number }>;
  fontFamilies: string[];
  colorSamples: Array<{ selector: string; color: string; background: string }>;
  motifSamples: Array<{ selector: string; description: string }>;
}> {
  return page.evaluate(() => {
    const visible = (element: Element) => {
      const rect = element.getBoundingClientRect();
      const style = getComputedStyle(element);
      return rect.width > 1 && rect.height > 1 &&
        style.display !== "none" &&
        style.visibility !== "hidden" &&
        Number(style.opacity) > 0;
    };

    const overflowElements = [...document.querySelectorAll("body *")]
      .filter(visible)
      .filter((element) => {
        const rect = element.getBoundingClientRect();
        return rect.left < -2 || rect.right > innerWidth + 2;
      })
      .slice(0, 30)
      .map((element) => {
        const className =
          typeof element.className === "string"
            ? element.className
            : element.getAttribute("class") ?? "";
        const selector = `${element.tagName.toLowerCase()}${className ? `.${className.trim().replace(/\s+/g, ".")}` : ""}`;
        const bounds = element.getBoundingClientRect();
        let container: ElementOverflow["container"] = "viewport";
        for (let parent = element.parentElement; parent && parent !== document.body; parent = parent.parentElement) {
          const style = getComputedStyle(parent);
          const parentBounds = parent.getBoundingClientRect();
          if (bounds.left >= parentBounds.left && bounds.right <= parentBounds.right) continue;
          if (["hidden", "clip"].includes(style.overflowX)) {
            container = "clipped";
            break;
          }
          if (["auto", "scroll"].includes(style.overflowX) && parent.scrollWidth > parent.clientWidth) {
            container = "local-scroll";
            break;
          }
        }
        return { selector, decorative: element.closest('[aria-hidden="true"]') !== null ||
          /motif|ornament|decor|pattern|shine/i.test(className), container };
      });

    const images = [...document.querySelectorAll("img")]
      .filter(visible)
      .map((image) => ({
        src: (image as HTMLImageElement).currentSrc ||
          (image as HTMLImageElement).src,
        loaded: (image as HTMLImageElement).complete,
        naturalWidth: (image as HTMLImageElement).naturalWidth,
      }));

    const fontFamilies = [
      ...new Set(
        [...document.querySelectorAll("body, body *")]
          .filter(visible)
          .slice(0, 100)
          .map((element) => getComputedStyle(element).fontFamily)
          .filter(Boolean),
      ),
    ];

    const selectors = [
      "body",
      "header",
      "main",
      "h1",
      "h2",
      "footer",
      '[class*="pattern"]',
      '[class*="motif"]',
      '[class*="ornament"]',
      '[class*="decor"]',
    ];

    const colorSamples = selectors.flatMap((selector) => {
      const element = document.querySelector(selector);
      if (!element || !visible(element)) return [];
      const style = getComputedStyle(element);
      return [{
        selector,
        color: style.color,
        background: style.backgroundColor,
      }];
    });

    const motifSamples = [
      ...document.querySelectorAll(
        '[class*="pattern"],[class*="motif"],[class*="ornament"],[class*="decor"],[class*="shape"],[class*="flower"]',
      ),
    ]
      .filter(visible)
      .slice(0, 50)
      .map((element) => {
        const style = getComputedStyle(element);
        return {
          selector: `${element.tagName.toLowerCase()}.${String(
            (element as HTMLElement).className ?? "",
          ).trim().replace(/\s+/g, ".")}`,
          description:
            `backgroundImage=${style.backgroundImage}; ` +
            `backgroundColor=${style.backgroundColor}; ` +
            `maskImage=${style.maskImage}; ` +
            `pseudo-elements require manual visual review`,
        };
      });

    return {
      documentWidth: Math.max(
        document.documentElement.scrollWidth,
        document.body?.scrollWidth ?? 0,
      ),
      viewportWidth: innerWidth,
      offenders: overflowElements.map(element => element.selector),
      overflowElements,
      fontEvidence: {
        cssUsesTienne: fontFamilies.some(family => /\bTienne\b/i.test(family)),
        loadedFaces: [...document.fonts].filter(face => /\bTienne\b/i.test(face.family) && face.status === "loaded").length,
      },
      visibleImages: images,
      fontFamilies,
      colorSamples,
      motifSamples,
    };
  });
}

async function installVitals(page: Page): Promise<void> {
  await page.addInitScript(() => {
    const state = {
      lcp: null as number | null,
      cls: 0,
    };

    Object.defineProperty(window, "__hmtVitals", {
      value: state,
      configurable: false,
    });

    try {
      new PerformanceObserver((list) => {
        const entries = list.getEntries();
        const last = entries.at(-1);
        if (last) state.lcp = last.startTime;
      }).observe({ type: "largest-contentful-paint", buffered: true });
    } catch {
      // Tarayıcı desteği yoksa raporda ölçülemedi olarak kalır.
    }

    try {
      new PerformanceObserver((list) => {
        for (const entry of list.getEntries() as Array<
          PerformanceEntry & { hadRecentInput?: boolean; value?: number }
        >) {
          if (!entry.hadRecentInput) state.cls += entry.value ?? 0;
        }
      }).observe({ type: "layout-shift", buffered: true });
    } catch {
      // Tarayıcı desteği yoksa raporda ölçülemedi olarak kalır.
    }
  });
}

async function sampleVitals(page: Page, result: PageResult): Promise<void> {
  const values = await page.evaluate(() => {
    const state = (
      window as Window & {
        __hmtVitals?: { lcp: number | null; cls: number };
      }
    ).__hmtVitals;

    return state
      ? { lcp: state.lcp, cls: state.cls }
      : { lcp: null, cls: null };
  });

  result.lcp = {
    valueMs: values.lcp,
    method: values.lcp === null
      ? "Largest Contentful Paint PerformanceObserver; ölçüm alınamadı."
      : "Largest Contentful Paint PerformanceObserver; yaklaşık değer.",
  };
  result.cls = {
    value: null,
    method: values.cls === null
      ? "Layout Shift PerformanceObserver; ölçüm alınamadı."
      : "Standart CLS ölçülmedi.",
  };
}

async function writeShot(
  page: Page,
  folder: string,
  pageId: string,
  width: number,
  suffix: string,
  fullPage: boolean,
): Promise<string> {
  const directory = resolve(folder, pageId, `${width}px`);
  await mkdir(directory, { recursive: true });

  const filename = `${suffix}.png`;
  const fullPath = resolve(directory, filename);

  await page.screenshot({
    path: fullPath,
    type: "png",
    fullPage,
    animations: "disabled",
    timeout: 30_000,
  });

  return `${pageId}/${width}px/${filename}`;
}

async function readPlatformFonts(context: BrowserContext, page: Page) {
  const session = await context.newCDPSession(page);
  try {
    await session.send("DOM.enable");
    await session.send("CSS.enable");
    const {root} = await session.send("DOM.getDocument");
    const samples: FontEvidence["renderedSamples"] = [];
    for (const selector of ["h1", "main p", "footer a"]) {
      const {nodeId} = await session.send("DOM.querySelector", {nodeId: root.nodeId, selector});
      if (nodeId) {
        const {fonts} = await session.send("CSS.getPlatformFontsForNode", {nodeId});
        samples.push({selector, fonts});
      }
    }
    return samples;
  } finally {
    await session.detach();
  }
}

async function startOpeningTrace(context: BrowserContext, page: Page) {
  const session = await context.newCDPSession(page);
  const frames: Array<{data: string; timestamp?: number}> = [];
  session.on("Page.screencastFrame", ({data, metadata, sessionId}) => {
    if (frames.length < 12) frames.push({data, timestamp: metadata.timestamp});
    void session.send("Page.screencastFrameAck", {sessionId}).catch(() => {});
  });
  try {
    await session.send("Page.startScreencast", {format: "png", maxWidth: 1440, maxHeight: HEIGHT});
  } catch (error) {
    await session.detach().catch(() => {});
    throw error;
  }

  return async (folder: string, pageId: string, width: number) => {
    await session.send("Page.stopScreencast");
    await session.detach();
    const timing = await page.evaluate(() => {
      const navigation = performance.getEntriesByType("navigation")[0] as PerformanceNavigationTiming | undefined;
      return {origin: performance.timeOrigin, dcl: navigation?.domContentLoadedEventStart ?? 0};
    });
    await mkdir(resolve(folder, pageId, `${width}px`), {recursive: true});
    return Promise.all(frames.map(async ({data, timestamp}, index) => {
      const path = `${pageId}/${width}px/opening-${String(index + 1).padStart(2, "0")}.png`;
      await writeFile(resolve(folder, path), Buffer.from(data, "base64"));
      const elapsedMs = timestamp === undefined ? null : timestamp * 1000 - timing.origin;
      const phase = elapsedMs === null || elapsedMs < 0 || timing.dcl === 0 ? "unknown" :
        elapsedMs < timing.dcl ? "before-domcontentloaded" : "after-domcontentloaded";
      return {path, elapsedMs, phase} as const;
    }));
  };
}

async function scanAtViewport(
  item: InventoryPage,
  measurement: ViewportMeasurement,
  options: RunOptions,
  result: PageResult,
): Promise<ViewportResult | null> {
  const {width} = measurement;
  let context: BrowserContext | undefined;
  let close: (() => Promise<void>) | undefined;
  const firstWidth = result.measurements![0].width === width;
  measurement.stage = "launch";
  try {
    context = await prepareContext(width);
    measurement.browserVersion = context.browser()?.version();
    measurement.stage = "setup";
    close = await installGuards(context, result, measurement);
    const page = await context.newPage();

    await installVitals(page);

    page.on("console", (message) => {
      const text = message.text().slice(0, 2_000);
      uniquePush(result.errors.console, { type: message.type(), text });
      const token = /<(?:svg|g|path|rect|circle|line|use|polygon|polyline|ellipse)\b[^>]*> attribute [^:]+: [^\n]*\b(undefined|NaN)\b/i.exec(text)?.[1];
      if (message.type() === "error" && token) {
        const location = message.location();
        uniquePush(result.svgErrors!, {width, kind: token.toLowerCase() === "nan" ? "NaN" : "undefined", text,
          ...(location.url ? {url: location.url, line: location.lineNumber + 1} : {})});
      }
    });

    page.on("pageerror", (error) => {
      uniquePush(result.errors.pageErrors, error.message.slice(0, 2_000));
    });

    const stopTrace = firstWidth ? await startOpeningTrace(context, page).catch(error => {
      addFinding(result, {category: "untestable", title: "Açılış kareleri alınamadı", detail: messageOf(error)});
      return undefined;
    }) : undefined;
    let mainDocumentResponses = 0;
    page.on("response", response => {
      const request = response.request();
      if (request.isNavigationRequest() && request.frame() === page.mainFrame()) mainDocumentResponses++;
    });
    measurement.stage = "navigation";
    const response = await page.goto(item.url, {waitUntil: "domcontentloaded", timeout: 45_000});
    measurement.httpStatus = response?.status();
    measurement.finalUrl = page.url();
    if (firstWidth) {
      result.httpStatus = measurement.httpStatus ?? null;
      result.finalUrl = page.url();
    }
    if (!response || response.status() < 200 || response.status() >= 300) {
      throw new Error(`Tarayıcı HTTP: ${response?.status() ?? "yanıt yok"}`);
    }
    measurement.stage = "browser-source";
    const initialHtml = (await response.body()).toString("utf8");
    const viewportDir = resolve(options.outputDir, item.id, `${width}px`);
    await mkdir(viewportDir, {recursive: true});
    await writeFile(resolve(viewportDir, "browser-initial.html"), initialHtml, "utf8");
    const sourceSeo = extractSeo(initialHtml, response.url());
    if (firstWidth) result.sourceSeo = sourceSeo;

    measurement.stage = "render";
    await page.waitForLoadState("load", { timeout: 15_000 });
    await page.waitForTimeout(READY_MS);
    await page.evaluate(async () => {
      if (document.fonts?.ready) {
        await Promise.race([
          document.fonts.ready,
          new Promise((resolve) => setTimeout(resolve, 3_000)),
        ]);
      }
    });

    // Trigger lazy-loaded content. Navigation remains scoped by the installed
    // route, including any redirects initiated by scripts.
    await page.evaluate(async () => {
      const max = Math.min(document.documentElement.scrollHeight, 12_000);
      for (let y = 0; y < max; y += 700) {
        window.scrollTo(0, y);
        await new Promise((resolve) => setTimeout(resolve, 60));
      }
      window.scrollTo(0, 0);
    });
    await page.waitForTimeout(400);

    if (stopTrace) {
      try {
        const frames = await stopTrace(options.outputDir, item.id, width);
        result.openingFrames!.push(...frames);
        result.screenshots.push(...frames.map(frame => frame.path));
      } catch (error) {
        addFinding(result, {category: "untestable", title: "Açılış kareleri alınamadı", detail: messageOf(error)});
      }
    }
    if (firstWidth && !result.openingFrames!.some(frame => frame.phase === "before-domcontentloaded")) {
      addFinding(result, {category: "untestable", title: "DOMContentLoaded öncesi kare yok", detail: "Screencast navigasyondan önce başlatıldı, tarayıcı bu aşamada doğrulanabilir kare vermedi."});
    }
    const layout = await collectLayout(page);
    const renderedSamples = await readPlatformFonts(context, page).catch(error => {
      addFinding(result, {category: "untestable", title: `${width}px gerçek font kullanımı ölçülemedi`, detail: messageOf(error)});
      return [];
    });
    measurement.stage = "screenshots";
    await mkdir(resolve(options.outputDir, item.id, `${width}px`), { recursive: true });
    await writeFile(resolve(options.outputDir, item.id, `${width}px`, "http.json"), JSON.stringify({status: response.status(), finalUrl: page.url()}, null, 2));
    const firstScreen = `${item.id}/${width}px/first-screen.png`;
    const fullPage = `${item.id}/${width}px/full-page.png`;
    result.screenshots.push(firstScreen, fullPage);
    await writeShot(
      page,
      options.outputDir,
      item.id,
      width,
      "first-screen",
      false,
    );
    await writeShot(
      page,
      options.outputDir,
      item.id,
      width,
      "full-page",
      true,
    );

    const renderedHtml = await page.content();
    await writeFile(resolve(viewportDir, "rendered.html"), renderedHtml, "utf8");
    const renderedSeo = extractSeo(renderedHtml, page.url());
    const seoComparable = mainDocumentResponses === 1;
    const seoDifferences = seoComparable ? compareSeo(sourceSeo, renderedSeo) : undefined;
    await writeFile(resolve(viewportDir, "seo-comparison.json"),
      JSON.stringify({sourceSeo, renderedSeo, seoComparable, mainDocumentResponses, seoDifferences}, null, 2));
    measurement.seoDifferences = seoDifferences;
    if (!seoComparable) {
      addFinding(result, {category: "untestable", title: `${width}px SEO karşılaştırılamadı`,
        detail: "Ölçümde tek bir ana doküman yanıtı doğrulanamadı."});
    }

    const viewportResult: ViewportResult = {
      width,
      documentWidth: layout.documentWidth,
      horizontalOverflow: layout.documentWidth > layout.viewportWidth + 2,
      offenders: layout.offenders,
      overflowElements: layout.overflowElements,
      tienne: {...layout.fontEvidence, renderedSamples,
        renderedTienne: renderedSamples.some(sample => sample.fonts.some(font => /\bTienne\b/i.test(font.familyName) && font.glyphCount > 0))},
      firstScreen,
      fullPage,
    };


    const imageFailures = layout.visibleImages
      .filter((image) => image.loaded && image.naturalWidth === 0)
      .map((image) => image.src);
    for (const image of imageFailures) {
      uniquePush(result.errors.brokenImages, image);
    }

    if (firstWidth) {
      result.renderedSeo = renderedSeo;
      result.seoDifferences = seoDifferences ?? [];

      await sampleVitals(page, result);

      if (layout.fontFamilies.length === 0) {
        addFinding(result, {
          category: "untestable",
          title: "Yazı tipi ölçülemedi",
          detail: "Görünür içerik için hesaplanmış font-family alınamadı.",
        });
      } else {
        addFinding(result, {
          category: "info",
          title: "Hesaplanmış yazı tipleri",
          detail: layout.fontFamilies.join("\n"),
        });
      }

      addFinding(result, {
        category: "info",
        title: "Renk örnekleri",
        detail: JSON.stringify(layout.colorSamples, null, 2),
      });
      addFinding(result, {
        category: "info",
        title: "Motif ve dekoratif öğe adayları",
        detail: JSON.stringify(layout.motifSamples, null, 2),
      });

      if (imageFailures.length) {
        addFinding(result, {
          category: "suspicious",
          title: "Görünür görseller yüklenemedi (engellenen kaynaklar dahil olabilir)",
          detail: imageFailures.join("\n"),
        });
      }

      if (result.seoDifferences.length) {
        addFinding(result, {
          category: "info",
          title: "Aynı tarayıcı yanıtı ve render DOM arasında SEO farkı",
          detail: result.seoDifferences.join("\n"),
        });
      }
    }

    if (viewportResult.horizontalOverflow) {
      addFinding(result, {
        category: "confirmed",
        title: `${width}px yatay taşma`,
        detail:
          `Belge genişliği ${layout.documentWidth}px; viewport ` +
          `${layout.viewportWidth}px.\nAday öğeler: ${layout.offenders.join(", ")}`,
      });
    }

    for (const path of [firstScreen, fullPage]) {
      const check = await inspectScreenshot(options.outputDir, path);
      if (check.status !== "verified") throw new Error(`Ekran görüntüsü ${check.status}: ${path}`);
    }
    measurement.status = "completed";
    measurement.stage = "complete";
    result.viewports.push(viewportResult);
    return viewportResult;
  } catch (error) {
    const message = error instanceof Error ? error.message : String(error);
    addFinding(result, { category: "untestable", title: `${width}px ölçüm tamamlanamadı`, detail: message });

    measurement.status = "failed";
    measurement.detail = message;
    if (firstWidth) result.error = message;

    return null;
  } finally {
    if (close) await close();
    else if (context) await closeContext(context);
  }
}

export async function scanBrowserPage(
  item: InventoryPage,
  options: RunOptions,
  widths: readonly number[] = WIDTHS,
  onViewport?: (result: PageResult) => Promise<void>,
): Promise<PageResult> {
  const result = emptyResult(item, widths);

  await mkdir(resolve(options.outputDir, item.id), { recursive: true });

  for (const measurement of result.measurements!) {
    console.log(`  ${measurement.width}px ölçülüyor`);
    await scanAtViewport(item, measurement, options, result);
    await onViewport?.(result);
  }

  if (result.sourceSeo) {
    const missingH1 = result.sourceSeo.h1.length !== 1;
    if (missingH1) {
      addFinding(result, {
        category: "suspicious",
        title: "Kaynak HTML H1 sayısı beklenen tek değer değil",
        detail: `Kaynak HTML'de ${result.sourceSeo.h1.length} H1 bulundu: ${result.sourceSeo.h1.join(" | ")}`,
      });
    }
  }

  if (result.errors.resourceErrors.length) {
    addFinding(result, {
      category: "confirmed",
      title: "Gerçek kaynak HTTP hataları",
      detail: result.errors.resourceErrors
        .map((item) => `${item.status} ${item.type} ${item.url}`)
        .join("\n"),
    });
  }

  if (result.errors.failedRequests.length) {
    addFinding(result, {
      category: "suspicious",
      title: "Bağlantı hatası kayıtları",
      detail: result.errors.failedRequests
        .map((item) => `${item.url}: ${item.error}`)
        .join("\n"),
    });
  }

  if (result.errors.blockedRequests.length) {
    addFinding(result, {
      category: "blocked",
      title: "Güvenlik kapsamı nedeniyle engellenen istekler",
      detail: result.errors.blockedRequests
        .map((item) => `${item.method} ${item.url} — ${item.reason}`)
        .join("\n"),
    });
  }

  if (result.errors.webSockets.length) {
    addFinding(result, {
      category: "blocked",
      title: "WebSocket bağlantıları engellendi",
      detail: result.errors.webSockets.map((item) => item.url).join("\n"),
    });
  }

  if (result.errors.console.length) {
    addFinding(result, {
      category: "info",
      title: "Tarayıcı konsol mesajları",
      detail: result.errors.console
        .map((item) => `[${item.type}] ${item.text}`)
        .join("\n"),
    });
  }

  if (result.errors.pageErrors.length) {
    addFinding(result, {
      category: "suspicious",
      title: "JavaScript sayfa hataları",
      detail: result.errors.pageErrors.join("\n"),
    });
  }

  result.status =
    result.httpStatus !== null && result.httpStatus >= 200 && result.httpStatus < 300 &&
    result.measurements!.every(measurement => measurement.status === "completed")
      ? "completed"
      : "failed";

  result.screenshotChecks = await Promise.all(result.screenshots.map(path => inspectScreenshot(options.outputDir, path)));
  const evidencePath = resolve(options.outputDir, item.id, "browser-evidence.json");
  await writeFile(evidencePath, JSON.stringify(result, null, 2), "utf8");

  return result;
}
