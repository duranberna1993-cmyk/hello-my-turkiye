import { mkdir, writeFile } from "node:fs/promises";
import { resolve } from "node:path";
import { inspectScreenshot } from "./evidence.js";
import { WIDTHS } from "./scope.js";
import type { Finding, MeasurementStatus, PageResult, ViewportMeasurement } from "./types.js";

export interface AuditReport {
  schemaVersion: "1.0" | "2.0";
  runId: string;
  createdAt: string;
  scope: "pilot" | "full" | "target";
  build?: {toolVersion: string; codeSha256: string; releaseCommit: string | null; browserVersions: string[]};
  pages: PageResult[];
  passed: boolean;
  summary: {
    pageCount: number;
    completedCount: number;
    failedCount: number;
    findingCount: number;
    blockedRequestCount: number;
    realNetworkErrorCount: number;
    pendingCount?: number;
    measurements?: Record<MeasurementStatus, number> & {planned: number};
    httpErrorCount?: number;
    toolErrorCount?: number;
    contextClosedCount?: number;
    cancelledCount?: number;
    screenshotIssueCount?: number;
  };
}

function measurementRows(page: PageResult): ViewportMeasurement[] {
  return page.measurements ?? WIDTHS.map(width => ({
    width, status: page.viewports.some(view => view.width === width) ? "completed" : "pending",
  }));
}

export function buildReport(
  runId: string,
  scope: AuditReport["scope"],
  pages: PageResult[],
  metadata: Omit<NonNullable<AuditReport["build"]>, "browserVersions">,
): AuditReport {
  const measurements = {planned: 0, pending: 0, completed: 0, failed: 0};
  const browserVersions = new Set<string>();
  const summary = {
    pageCount: pages.length, completedCount: 0, failedCount: 0, pendingCount: 0,
    findingCount: 0, blockedRequestCount: 0, realNetworkErrorCount: 0,
    httpErrorCount: 0, toolErrorCount: 0, contextClosedCount: 0, cancelledCount: 0,
    screenshotIssueCount: 0, measurements,
  };
  for (const page of pages) {
    const rows = measurementRows(page);
    const expected = scope === "target" ? [390] : WIDTHS;
    const byWidth = new Map(rows.map(row => [row.width, row]));
    const validRows = rows.length === expected.length && byWidth.size === expected.length;
    const measured = new Set(page.viewports.map(view => view.width));
    const complete = validRows && expected.every(width => byWidth.get(width)?.status === "completed" && measured.has(width));
    if (page.status === "completed" && complete) summary.completedCount++;
    else if (page.status === "failed" || rows.some(row => row.status === "failed")) summary.failedCount++;
    else summary.pendingCount++;
    for (const width of expected) {
      const row = byWidth.get(width);
      measurements.planned++;
      measurements[row?.status ?? "pending"]++;
      if (row?.browserVersion) browserVersions.add(row.browserVersion);
    }
    summary.findingCount += page.findings.length;
    for (const request of page.requests ?? []) {
      switch (request.outcome) {
        case "http": if ((request.status ?? 0) >= 400) summary.httpErrorCount++; break;
        case "blocked": summary.blockedRequestCount++; break;
        case "connection": summary.realNetworkErrorCount++; break;
        case "tool": summary.toolErrorCount++; break;
        case "context-closed": summary.contextClosedCount++; break;
        case "cancelled": summary.cancelledCount++; break;
      }
    }
    summary.screenshotIssueCount += page.screenshotChecks?.filter(item => item.status !== "verified").length ?? 0;
  }
  const expectedPages = scope === "target" ? 1 : scope === "pilot" ? 2 : 44;
  return {
    schemaVersion: "2.0", runId, scope, pages, summary, createdAt: new Date().toISOString(),
    build: {...metadata, browserVersions: [...browserVersions]},
    passed: pages.length === expectedPages && new Set(pages.map(page => page.id)).size === expectedPages &&
      summary.completedCount === expectedPages && summary.screenshotIssueCount === 0,
  };
}

export async function refreshScreenshotChecks(report: AuditReport, directory: string) {
  let issues = 0;
  for (const page of report.pages) {
    const paths = new Set([...page.screenshots, ...page.viewports.flatMap(view => [view.firstScreen, view.fullPage])]);
    page.screenshotChecks = await Promise.all([...paths].map(path => inspectScreenshot(directory, path)));
    issues += page.screenshotChecks.filter(item => item.status !== "verified").length;
  }
  report.summary.screenshotIssueCount = issues;
  if (report.build) {
    report.passed = buildReport(report.runId, report.scope, report.pages, report.build).passed;
  } else if (issues) {
    report.passed = false;
  }
}

function escapeHtml(value: unknown): string {
  return String(value)
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#39;");
}

function findingClass(finding: Finding): string {
  return `finding-${finding.category}`;
}

function renderFindings(page: PageResult): string {
  if (!page.findings.length) {
    return `<p class="empty">Bu sayfada kaydedilmiş bulgu yok.</p>`;
  }

  return page.findings
    .map(
      (finding) => `
        <article class="finding ${findingClass(finding)}">
          <h4>${escapeHtml(finding.title)} <small>${escapeHtml(finding.category)}</small></h4>
          <pre>${escapeHtml(finding.detail)}</pre>
        </article>`,
    )
    .join("\n");
}

function renderPage(page: PageResult): string {
  const viewportRows = measurementRows(page)
    .map(
      (item) => {
        const view = page.viewports.find(view => view.width === item.width);
        return `
        <tr>
          <td>${item.width}px</td>
          <td>${escapeHtml(item.status)} ${escapeHtml(item.stage ?? "")} ${escapeHtml(item.detail ?? "")}</td>
          <td>${view ? `${view.documentWidth}px` : "—"}</td>
          <td>${view ? (view.horizontalOverflow ? "Var" : "Yok") : "—"}</td>
          <td>${escapeHtml(view?.overflowElements?.map(element => `${element.selector} (${element.container}${element.decorative ? ", dekoratif" : ""})`).join(", ") || "—")}</td>
        </tr>`;
      },
    )
    .join("");

  const screenshots = (page.screenshotChecks ?? page.screenshots.map(path => ({path, status: "kontrol edilmedi"})))
    .map(({path, status}) => {
      const relative = path.replaceAll("\\", "/");
      if (status !== "verified") return `<li class="error">${escapeHtml(path)} — ${status === "missing" ? "Dosya eksik" : status === "invalid" ? "Açılamıyor" : "Doğrulanmadı"}</li>`;
      return `<li><a href="${escapeHtml(relative)}">${escapeHtml(relative)}</a></li>`;
    })
    .join("");

  return `
    <section class="page">
      <h2>${escapeHtml(page.name)} (${escapeHtml(page.language.toUpperCase())})</h2>
      <p><strong>İstenen adres:</strong> <a href="${escapeHtml(page.requestedUrl)}">${escapeHtml(page.requestedUrl)}</a></p>
      <p><strong>Son adres:</strong> ${escapeHtml(page.finalUrl ?? "Ölçülemedi")}</p>
      <p><strong>Sonuç:</strong> ${escapeHtml(page.status)}; HTTP ${escapeHtml(page.httpStatus ?? "bilinmiyor")}</p>
      ${page.error ? `<p class="error">${escapeHtml(page.error)}</p>` : ""}
      <h3>Viewport ve yatay taşma</h3>
      <table>
        <thead><tr><th>Genişlik</th><th>Durum</th><th>Belge</th><th>Taşma</th><th>Aday öğeler</th></tr></thead>
        <tbody>${viewportRows}</tbody>
      </table>
      <h3>Görüntü kanıtları</h3>
      <ul>${screenshots || "<li>Kanıt yok</li>"}</ul>
      <details><summary>Açılış karelerinin zamanlaması</summary><pre>${escapeHtml(JSON.stringify(page.openingFrames ?? [], null, 2))}</pre></details>
      <details><summary>Tienne ve gerçekten kullanılan font örnekleri</summary><pre>${escapeHtml(JSON.stringify(page.viewports.map(view => ({width: view.width, tienne: view.tienne})), null, 2))}</pre></details>
      <h3>SEO gözlemleri</h3>
      <p>Aynı viewport tarayıcı yanıtı ve DOM karşılaştırması</p>
      <pre>${escapeHtml(measurementRows(page).map(item => `${item.width}px — ${item.seoDifferences?.join("\n") || (item.seoDifferences ? "Fark yok" : "Ölçülemedi")}`).join("\n"))}</pre>
      <details><summary>Bağımsız HTTP kanıtı</summary><pre>${escapeHtml(JSON.stringify(page.independentHttp ?? null, null, 2))}</pre></details>
      <details><summary>SVG undefined ve NaN</summary><pre>${escapeHtml(JSON.stringify(page.svgErrors ?? [], null, 2))}</pre></details>
      <h3>Bulgu ve ölçüm notları</h3>
      ${renderFindings(page)}
      <details>
        <summary>Hata ve kapsam kayıtları</summary>
        <h4>Güvenlik nedeniyle engellenen istekler</h4>
        <pre>${escapeHtml(JSON.stringify(page.errors.blockedRequests, null, 2))}</pre>
        <h4>İstek günlüğü (viewport, aşama ve sonuç)</h4>
        <pre>${escapeHtml(JSON.stringify(page.requests ?? [], null, 2))}</pre>
        <h4>Bağlantı hataları</h4>
        <pre>${escapeHtml(JSON.stringify(page.errors.failedRequests, null, 2))}</pre>
        <h4>HTTP kaynak hataları</h4>
        <pre>${escapeHtml(JSON.stringify(page.errors.resourceErrors, null, 2))}</pre>
        <h4>WebSocket bağlantıları</h4>
        <pre>${escapeHtml(JSON.stringify(page.errors.webSockets, null, 2))}</pre>
        <h4>Konsol</h4>
        <pre>${escapeHtml(JSON.stringify(page.errors.console, null, 2))}</pre>
        <h4>JavaScript hataları</h4>
        <pre>${escapeHtml(JSON.stringify(page.errors.pageErrors, null, 2))}</pre>
      </details>
    </section>`;
}

export function renderHtmlReport(report: AuditReport): string {
  const pageHtml = report.pages.map(renderPage).join("\n");
  const label = report.scope === "pilot" ? "Pilot" : report.scope === "target" ? "Hedefli denetim" : "Tam denetim";
  const status = report.passed ? `${label} teknik olarak tamamlandı` : `${label} başarısız veya eksik`;

  return `<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>HMT Yerel Denetim — ${escapeHtml(report.runId)}</title>
  <style>
    :root { color-scheme: light; font-family: system-ui, sans-serif; color: #292321; background: #f7f2e8; }
    body { max-width: 1100px; margin: 0 auto; padding: 24px; }
    h1, h2, h3 { color: #672b38; }
    .summary, .page { background: white; border: 1px solid #ded3c7; border-radius: 12px; padding: 20px; margin: 18px 0; }
    .page { overflow-wrap: anywhere; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    pre { white-space: pre-wrap; overflow-wrap: anywhere; background: #f6f4f1; padding: 10px; border-radius: 6px; }
    .finding { border-left: 5px solid #999; padding: 8px 12px; margin: 10px 0; }
    .finding-confirmed { border-color: #a52b38; }
    .finding-suspicious { border-color: #d58a23; }
    .finding-blocked { border-color: #615d83; }
    .finding-untestable { border-color: #777; }
    .finding-info { border-color: #548273; }
    .error { color: #a52b38; font-weight: 700; }
    .empty { color: #666; }
    small { font-weight: normal; }
  </style>
</head>
<body>
  <h1>HMT yerel salt okunur denetimi</h1>
  <section class="summary">
    <h2>${escapeHtml(status)}</h2>
    <p><strong>Tarama kimliği:</strong> ${escapeHtml(report.runId)}</p>
    <p><strong>Zaman:</strong> ${escapeHtml(report.createdAt)}</p>
    <p><strong>Kapsam:</strong> ${escapeHtml(report.scope)}</p>
    <p>Araç ${escapeHtml(report.build?.toolVersion ?? "bilinmiyor")} · Kod SHA-256 ${escapeHtml(report.build?.codeSha256 ?? "bilinmiyor")} · Git ${escapeHtml(report.build?.releaseCommit ?? "bilinmiyor")} · Chromium ${escapeHtml(report.build?.browserVersions.join(", ") || "ölçülemedi")}</p>
    <p>Ölçümler · planlanan ${report.summary.measurements?.planned ?? "—"} · tamamlanan ${report.summary.measurements?.completed ?? "—"} · başarısız ${report.summary.measurements?.failed ?? "—"} · bekleyen ${report.summary.measurements?.pending ?? "—"}</p>
    <p>HTTP hatası ${report.summary.httpErrorCount ?? 0} · bağlantı ${report.summary.realNetworkErrorCount} · araç ${report.summary.toolErrorCount ?? 0} · context kapanışı ${report.summary.contextClosedCount ?? 0} · iptal ${report.summary.cancelledCount ?? 0} · eksik/geçersiz PNG ${report.summary.screenshotIssueCount ?? 0}</p>
    <p><strong>Sayfa:</strong> ${report.summary.pageCount};
      tamamlanan: ${report.summary.completedCount};
      başarısız: ${report.summary.failedCount} · bekleyen ${report.summary.pendingCount ?? "—"}</p>
    <p><strong>Bulgu:</strong> ${report.summary.findingCount};
      güvenlik engeli: ${report.summary.blockedRequestCount}</p>
    <p>Engellenen kapsam dışı istekler gerçek site arızası olarak sayılmaz.
       Görsel, motif, renk ve yazı tipi kayıtları otomatik kanıttır; tasarım
       uygunluğu için insan incelemesi gerekir.</p>
  </section>
  ${pageHtml}
</body>
</html>`;
}

export async function saveReport(
  report: AuditReport,
  outputDir: string,
): Promise<void> {
  await mkdir(outputDir, { recursive: true });
  await writeFile(
    resolve(outputDir, "report.json"),
    JSON.stringify(report, null, 2),
    "utf8",
  );
  await writeFile(
    resolve(outputDir, "report.html"),
    renderHtmlReport(report),
    "utf8",
  );
}
