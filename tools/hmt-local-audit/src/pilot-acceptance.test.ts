import test from "node:test";
import assert from "node:assert/strict";
import type { AuditReport } from "./report.js";
import type { PageResult } from "./types.js";

function page(id: string, widths: number[], status: "completed" | "failed" = "completed"): PageResult {
  return {
    id,
    name: id,
    language: "tr",
    topic: "main",
    requestedUrl: "https://hellomyturkiye.com/hmt-test/page/",
    finalUrl: "https://hellomyturkiye.com/hmt-test/page/",
    status,
    httpStatus: 200,
    redirectChain: [],
    sourceSeo: null,
    renderedSeo: null,
    seoDifferences: [],
    findings: [],
    viewports: widths.map((width) => ({
      width,
      documentWidth: width,
      horizontalOverflow: false,
      offenders: [],
      firstScreen: `page/${width}/first-screen.png`,
      fullPage: `page/${width}/full-page.png`,
    })),
    screenshots: [],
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

function technicalPilotAccepted(
  report: { pages: AuditReport["pages"]; summary: Pick<AuditReport["summary"], "completedCount"> },
  expected: number,
): boolean {
  return report.pages.length === expected &&
    report.summary.completedCount === expected &&
    report.pages.every((item) =>
      item.status === "completed" &&
      item.viewports.length === 4 &&
      [1440, 768, 390, 320].every((width) =>
        item.viewports.some((viewport) => viewport.width === width),
      ),
    );
}

test("pilot kabulü dört viewport'un da bulunmasını gerektirir", () => {
  const complete = page("test", [1440, 768, 390, 320]);
  const report = {
    pages: [complete],
    summary: { completedCount: 1 },
  };
  assert.equal(technicalPilotAccepted(report, 1), true);
});

test("bir viewport eksikse pilot teknik olarak kabul edilmez", () => {
  const incomplete = page("test", [1440, 768, 390]);
  const report = {
    pages: [incomplete],
    summary: { completedCount: 1 },
  };
  assert.equal(technicalPilotAccepted(report, 1), false);
});

test("teknik pilot kabulü site kalitesinin hatasız olduğuna dair iddia değildir", () => {
  const technicallyComplete = page("test", [1440, 768, 390, 320]);
  technicallyComplete.findings.push({
    category: "confirmed",
    title: "Örnek gerçek ölçüm bulgusu",
    detail: "Teknik tarama tamamlanmış olsa da bulgu mevcut olabilir.",
  });

  const report = {
    pages: [technicallyComplete],
    summary: { completedCount: 1 },
  };

  assert.equal(technicalPilotAccepted(report, 1), true);
  assert.equal(report.pages[0]?.findings.length, 1);
});

test("başarısız sayfa tam pilot kabulünü engeller", () => {
  const failed = page("test", [1440, 768, 390, 320], "failed");
  const report = {
    pages: [failed],
    summary: { completedCount: 0 },
  };
  assert.equal(technicalPilotAccepted(report, 1), false);
});
