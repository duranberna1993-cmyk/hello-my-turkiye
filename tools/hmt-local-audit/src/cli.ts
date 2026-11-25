import { randomUUID, createHash } from "node:crypto";
import { mkdir, readFile, readdir, rename, writeFile } from "node:fs/promises";
import { basename, resolve } from "node:path";
import { fileURLToPath } from "node:url";
import { emptyResult, scanBrowserPage } from "./browser.js";
import { fetchInitialHtml } from "./http.js";
import {
  assertAllowedTestUrl,
  isPlannerUrl,
} from "./safety.js";
import { extractSeo } from "./seo.js";
import { buildReport, refreshScreenshotChecks, saveReport, type AuditReport } from "./report.js";
import type { Inventory, InventoryPage, PageResult, RequestOutcome } from "./types.js";
import { assertExactInventory, expectedPages, hasAllWidths, WIDTHS } from "./scope.js";

const ROOT = resolve(fileURLToPath(new URL("..", import.meta.url)));
const DEFAULT_INVENTORY = resolve(ROOT, "inventory-pilot.json");
const OUTPUT_ROOT = resolve(ROOT, "runs");

const SAFE_ID = /^[a-zA-Z0-9][a-zA-Z0-9_-]{0,79}$/;
const ALLOWED_TOP_LEVEL = new Set([
  "inventory-pilot.json",
  "inventory-full.json",
]);

function safePageId(id: string): string {
  if (!SAFE_ID.test(id) || id === "." || id === "..") {
    throw new Error(`Envanter kimliği güvenli dosya adı değil: ${id}`);
  }
  return id;
}

function validateInventory(value: unknown): Inventory {
  if (!value || typeof value !== "object" || Array.isArray(value)) {
    throw new Error("Envanter JSON'u nesne olmalı.");
  }

  const candidate = value as Partial<Inventory>;
  if (!Array.isArray(candidate.pages) || candidate.pages.length === 0) {
    throw new Error("Envanter en az bir sayfa içermeli.");
  }

  const ids = new Set<string>();
  const urls = new Set<string>();

  for (const page of candidate.pages as InventoryPage[]) {
    if (
      !page ||
      typeof page.id !== "string" ||
      typeof page.name !== "string" ||
      typeof page.url !== "string" ||
      !["tr", "en"].includes(page.language) ||
      typeof page.topic !== "string"
    ) {
      throw new Error("Envanter sayfa kaydı gerekli alanları içermiyor.");
    }

    safePageId(page.id);
    assertAllowedTestUrl(page.url);

    if (isPlannerUrl(page.url)) {
      throw new Error(`Tatil Planlayıcı kapsam dışıdır: ${page.url}`);
    }
    if (ids.has(page.id)) {
      throw new Error(`Tekrarlanan envanter kimliği: ${page.id}`);
    }
    if (urls.has(page.url)) {
      throw new Error(`Tekrarlanan envanter adresi: ${page.url}`);
    }

    ids.add(page.id);
    urls.add(page.url);
  }

  return {
    name: typeof candidate.name === "string" ? candidate.name : "HMT denetimi",
    pages: candidate.pages as InventoryPage[],
  };
}

async function loadInventory(filename: string): Promise<Inventory> {
  const absolute = resolve(filename);
  const raw = await readFile(absolute, "utf8");
  return validateInventory(JSON.parse(raw) as unknown);
}

function timestampId(): string {
  const stamp = new Date().toISOString().replaceAll(":", "-");
  return `${stamp}-${randomUUID()}`;
}

async function saveRawHtmlEvidence(
  page: InventoryPage,
  runDirectory: string,
) {
  const response = await fetchInitialHtml(page.url);
  const directory = resolve(runDirectory, safePageId(page.id));
  await mkdir(directory, { recursive: true });

  await writeFile(
    resolve(directory, "initial-response.html"),
    response.html,
    "utf8",
  );
  await writeFile(
    resolve(directory, "initial-response.json"),
    JSON.stringify({
      requestedUrl: response.requestedUrl,
      finalUrl: response.finalUrl,
      status: response.status,
      headers: Object.fromEntries(Object.entries(response.headers).filter(([key]) => !/cookie|authorization|token/i.test(key))),
      redirectChain: response.redirectChain,
    }, null, 2),
    "utf8",
  );

  // Kaydedilmiş ham yanıt üzerinden alınan SEO gerçek kaynak HTML ölçümüdür.
  const seo = extractSeo(response.html, response.finalUrl);
  await writeFile(
    resolve(directory, "initial-seo.json"),
    JSON.stringify(seo, null, 2),
    "utf8",
  );

  return { status: response.status, finalUrl: response.finalUrl, seo, redirectChain: response.redirectChain };
}


async function buildMetadata() {
  const packageJson = JSON.parse(await readFile(resolve(ROOT, "package.json"), "utf8"));
  const hash = createHash("sha256");
  hash.update(await readFile(resolve(ROOT, "package-lock.json")));
  for (const name of (await readdir(resolve(ROOT, "src"))).filter(file => file.endsWith(".ts") && !file.endsWith(".test.ts")).sort()) {
    hash.update(name + "\0").update(await readFile(resolve(ROOT, "src", name))).update("\0");
  }
  const release = await readFile(resolve(ROOT, "RELEASE-COMMIT"), "utf8").catch(() => "");
  return {toolVersion: String(packageJson.version), codeSha256: hash.digest("hex"),
    releaseCommit: /^[a-f0-9]{40}$/.test(release.trim()) ? release.trim() : null};
}

async function run(): Promise<void> {
  const [mode, inventoryArg, widthArg, authorization, ...extra] = process.argv.slice(2);
  if (mode !== "pilot" && mode !== "full" && mode !== "target") {
    throw new Error("Kullanım: pilot, full inventory-full.json veya target zonguldak-dentistry-tr 390 --authorize-staging");
  }

  let inventory: Inventory;
  let widths: readonly number[] = WIDTHS;
  if (mode === "target") {
    if (inventoryArg !== "zonguldak-dentistry-tr" || widthArg !== "390" || authorization !== "--authorize-staging" || extra.length) {
      throw new Error("Hedefli koşu yalnız açık yetkiyle Diş Sağlığı TR 390 px için kullanılabilir.");
    }
    inventory = {name: "Diş Sağlığı TR 390 px", pages: expectedPages("full").filter(page => page.id === inventoryArg)};
    widths = [390];
  } else {
    const inventoryPath = inventoryArg ? resolve(process.cwd(), inventoryArg) : DEFAULT_INVENTORY;
    if (widthArg || (mode === "full" && (!inventoryArg || inventoryPath !== resolve(ROOT, "inventory-full.json"))) ||
        !ALLOWED_TOP_LEVEL.has(basename(inventoryPath)) || (mode === "pilot" && inventoryPath !== DEFAULT_INVENTORY)) {
      throw new Error("Yalnızca yerel sabit pilot veya tam envanter kabul edilir.");
    }
    inventory = await loadInventory(inventoryPath);
    assertExactInventory(inventory, mode);
  }

  if (mode === "full") {
    const pilotPath = DEFAULT_INVENTORY;
    const pilotInventory = await loadInventory(pilotPath);
    const latestPilotPath = resolve(OUTPUT_ROOT, "latest-pilot.json");

    let previousPilot: AuditReport;
    try {
      previousPilot = JSON.parse(
        await readFile(latestPilotPath, "utf8"),
      ) as AuditReport;
    } catch {
      throw new Error(
        "Önce pilotu çalıştırın. Başarılı teknik pilot raporu bulunamadı; tam denetim başlatılmadı.",
      );
    }

    if (
      previousPilot.scope !== "pilot" ||
      !previousPilot.passed ||
      previousPilot.summary.pageCount !== pilotInventory.pages.length ||
      previousPilot.pages.length !== 2 ||
      pilotInventory.pages.some(p => !previousPilot.pages.some(q => q.id === p.id && q.requestedUrl === p.url && q.status === "completed" && hasAllWidths(q.viewports)))
    ) {
      throw new Error(
        "Pilot teknik kabul ölçütlerini karşılamadı. Tam denetim başlatılmadı.",
      );
    }
  }

  const runId = timestampId();
  const runDirectory = resolve(OUTPUT_ROOT, runId);
  await mkdir(OUTPUT_ROOT, { recursive: true });
  await mkdir(runDirectory, { recursive: false });

  await writeFile(
    resolve(runDirectory, "run.json"),
    JSON.stringify({
      runId,
      scope: mode,
      startedAt: new Date().toISOString(),
      inventoryName: inventory.name,
      pageIds: inventory.pages.map((page) => page.id),
      note:
        "Teknik tamamlanma sitenin hatasız olduğu anlamına gelmez. " +
        "Kapsam dışı istekler hata olarak değerlendirilmez.",
    }, null, 2),
    "utf8",
  );

  const pages = inventory.pages.map(item => emptyResult(item, widths));
  const build = await buildMetadata();
  const checkpoint = async () => {
    const report = buildReport(runId, mode, pages, build);
    const path = resolve(runDirectory, "progress.json");
    await writeFile(path + ".tmp", JSON.stringify(report, null, 2), "utf8");
    await rename(path + ".tmp", path);
  };
  await checkpoint();
  for (const [index, item] of inventory.pages.entries()) {
    console.log(`[${index + 1}/${inventory.pages.length}] ${item.name} (${item.language.toUpperCase()})`);
    let independent: Awaited<ReturnType<typeof saveRawHtmlEvidence>> | undefined;
    let independentError: string | undefined;
    try {
      independent = await saveRawHtmlEvidence(item, runDirectory);
    } catch (error) {
      independentError = error instanceof Error ? error.message : String(error);
    }

    const page = await scanBrowserPage(item, {outputDir: runDirectory, runId}, widths, async measured => {
      pages[index] = measured;
      await checkpoint();
    });
    const request = {pageId: item.id, width: null, stage: "independent-http", method: "GET"};
    if (independent) {
      page.independentHttp = independent;
      page.redirectChain = independent.redirectChain;
      for (const hop of independent.redirectChain) {
        page.requests!.push({...request, url: hop.from, status: hop.status, outcome: "http"});
      }
      page.requests!.push({...request, url: independent.finalUrl, status: independent.status, outcome: "http"});
      if (independent.status >= 400) page.findings.push({category: "suspicious", title: "Bağımsız HTTP yanıt hatası", detail: String(independent.status)});
    } else if (independentError) {
      const outcome: RequestOutcome = /Kapsam dışı/.test(independentError) ? "blocked" :
        /fetch failed|TimeoutError|aborted|timeout/i.test(independentError) ? "connection" : "tool";
      page.requests!.push({...request, url: item.url, outcome, detail: independentError});
      page.findings.push({category: outcome === "blocked" ? "blocked" : "untestable",
        title: "Bağımsız HTTP kanıtı alınamadı", detail: independentError});
    }
    pages[index] = page;
    await checkpoint();
    console.log(`  Sonuç: ${page.status}`);
  }

  const report = buildReport(runId, mode, pages, build);
  await refreshScreenshotChecks(report, runDirectory);
  await saveReport(report, runDirectory);

  if (mode === "pilot") {
    await mkdir(OUTPUT_ROOT, { recursive: true });
    await writeFile(
      resolve(OUTPUT_ROOT, "latest-pilot.json"),
      JSON.stringify(report, null, 2),
      "utf8",
    );
  }

  const csv = renderCsv(report);
  await writeFile(resolve(runDirectory, "report.csv"), csv, "utf8");

  const zipPath = "Otomatik ZIP kapalı; önce yerel kanıtları gizlilik açısından inceleyin.";
  await writeFile(
    resolve(runDirectory, "package-location.txt"),
    `${zipPath}\n`,
    "utf8",
  );

  console.log(`Tarama klasörü: ${runDirectory}`);
  console.log(`HTML rapor: ${resolve(runDirectory, "report.html")}`);
  console.log(`CSV rapor: ${resolve(runDirectory, "report.csv")}`);
  console.log(`ZIP paket: ${zipPath}`);
  console.log(
    report.passed
      ? `${mode === "pilot" ? "Pilot" : "Tam denetim"} teknik olarak tamamlandı. Bu, sitenin hatasız olduğu anlamına gelmez.`
      : "Tarama teknik kabul ölçütlerini karşılamadı. Sonuçlar eksik/başarısız olarak saklandı.",
  );

  if (!report.passed) process.exitCode = 2;
}

function csvCell(value: unknown): string {
  const text = String(value ?? "");
  return `"${text.replaceAll('"', '""')}"`;
}

function renderCsv(report: AuditReport): string {
  const rows: unknown[][] = [[
    "Tarama", "Kapsam", "Sayfa kimliği", "Dil", "URL", "Sayfa durumu",
    "Genişlik", "Ölçüm durumu", "Aşama", "HTTP", "Belge genişliği", "Yatay taşma",
    "Açıklama", "Araç sürümü", "Kod SHA-256", "Tarayıcı",
  ]];
  for (const page of report.pages) {
    for (const measurement of page.measurements ?? []) {
      const viewport = page.viewports.find(item => item.width === measurement.width);
      rows.push([report.runId, report.scope, page.id, page.language, page.requestedUrl, page.status,
        measurement.width, measurement.status, measurement.stage, measurement.httpStatus,
        viewport?.documentWidth, viewport ? (viewport.horizontalOverflow ? "Evet" : "Hayır") : "",
        measurement.detail, report.build?.toolVersion, report.build?.codeSha256, measurement.browserVersion]);
    }
  }
  return "\uFEFF" + rows.map(row => row.map(csvCell).join(",")).join("\r\n");
}

run().catch((error: unknown) => {
  console.error(
    error instanceof Error ? error.message : String(error),
  );
  process.exitCode = 1;
});
