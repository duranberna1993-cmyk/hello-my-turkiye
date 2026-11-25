"""Run with Python 3 and the archived report directory as the only argument."""
import csv
import json
import re
import sys
from collections import Counter
from pathlib import Path

folder = Path(sys.argv[1])
run = json.loads((folder / "progress.json").read_text(encoding="utf-8"))
pages = run["pages"]
expected = {1440, 768, 390, 320}
rows = [(page["id"], viewport) for page in pages for viewport in page["viewports"]]
actual = {(page_id, view["width"]) for page_id, view in rows}
missing = {(page["id"], width) for page in pages for width in expected} - actual
completed = sum(page["status"] == "completed" and
                len(page["viewports"]) == 4 and
                {view["width"] for view in page["viewports"]} == expected
                for page in pages)
findings = Counter(finding["category"] for page in pages for finding in page["findings"])
errors = Counter()
for page in pages:
    errors.update({key: len(values) for key, values in page["errors"].items()})

assert len(pages) == len({page["id"] for page in pages}) == 44
assert Counter(page["language"] for page in pages) == {"tr": 22, "en": 22}
assert len(actual) == len(rows) == 175
assert missing == {("zonguldak-dentistry-tr", 390)}
dentistry = next(page for page in pages if page["id"] == "zonguldak-dentistry-tr")
assert dentistry["status"] == "failed" and dentistry["httpStatus"] == 200
assert any("390px" in finding["title"] and "Timeout 45000ms" in finding["detail"]
           for finding in dentistry["findings"])
assert run["passed"] is False
assert findings == {"info": 176, "blocked": 44, "suspicious": 19, "untestable": 1}
assert run["summary"] == {
    "pageCount": 44, "completedCount": completed, "failedCount": 44 - completed,
    "findingCount": sum(findings.values()), "blockedRequestCount": errors["blockedRequests"],
    "realNetworkErrorCount": errors["failedRequests"] + errors["resourceErrors"],
}
assert completed == 43
assert errors["blockedRequests"] == 296 and errors["resourceErrors"] == 0
network = Counter()
for page in pages:
    for item in page["errors"]["failedRequests"]:
        error = item["error"]
        network.update(["ECONNRESET" if "ECONNRESET" in error else error.splitlines()[0]])
assert network == {"ECONNRESET": 14, "net::ERR_ABORTED": 3,
                   "route.fetch: Request context disposed.": 1}
assert not any(view["horizontalOverflow"] for _, view in rows)
assert sum(bool(view["offenders"]) for _, view in rows if view["width"] in (390, 320)) == 9

education = next(page for page in pages if page["id"] == "zonguldak-education-tr")
assert [diff.split(":")[0] for diff in education["seoDifferences"]] == [
    "openGraph", "twitter", "imageSources"]
svg_pattern = re.compile(r"attribute (width|height|transform):.*(undefined|NaN)")
assert all(sum(bool(svg_pattern.search(item["text"])) for item in page["errors"]["console"]) == 3
           for page in pages)
assert sum(len(page["screenshots"]) for page in pages) == 570

html = (folder / "report.html").read_text(encoding="utf-8")
assert run["runId"] in html and html.count('<section class="page">') == 44
assert re.search(r"Sayfa:</strong> 44;\s+tamamlanan: 43;\s+başarısız: 1", html)
assert re.search(r"Bulgu:</strong> 240;\s+güvenlik engeli: 296;\s+ağ/kaynak hata kaydı \(aday\): 18", html)
with (folder / "report.csv").open(encoding="utf-8-sig", newline="") as stream:
    header, *records = csv.reader(stream)
assert header[0] == "Tarama" and all(record[0] == run["runId"] for record in records)
assert len(records) == sum(len(page["viewports"]) * len(page["findings"]) for page in pages) == 953
assert {(record[2], int(record[8])) for record in records} == actual
print("44 views, 176 planned, 175 stored, 1 failed viewport.")
print("240 findings, 296 blocks, 18 network candidates, 953 CSV data rows.")
print("HTML, CSV and JSON reconciliation passed.")
