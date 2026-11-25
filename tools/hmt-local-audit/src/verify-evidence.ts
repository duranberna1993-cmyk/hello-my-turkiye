import { readFile } from "node:fs/promises";
import { resolve } from "node:path";
import { refreshScreenshotChecks, saveReport, type AuditReport } from "./report.js";

const directory = process.argv[2];
if (!directory || process.argv.length !== 3) {
  throw new Error("Kullanım: npm run verify-evidence -- runs/<koşu>");
}
const report = JSON.parse(await readFile(resolve(directory, "report.json"), "utf8")) as AuditReport;
if (report.schemaVersion !== "2.0") throw new Error("Bu komut yalnız 2.0 şemalı raporları günceller.");
await refreshScreenshotChecks(report, directory);
await saveReport(report, directory);
const issues = report.summary.screenshotIssueCount ?? 0;
console.log(`Eksik veya açılamayan PNG: ${issues}`);
if (issues) process.exitCode = 2;
