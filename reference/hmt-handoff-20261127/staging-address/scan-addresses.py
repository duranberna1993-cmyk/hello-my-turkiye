"""Inventory address-related source lines without exporting values or opening WordPress."""
import argparse
import csv
import re
import subprocess
import zipfile
from pathlib import Path

PATTERNS = {
    "physical-path": r"(?:/public_html/|\bABSPATH\b.{0,80}hmt-test)",
    "old-web-base": r"(?:https?:)?//(?:www\.)?hellomyturkiye\.com/hmt-test(?=[/'\"?#\s]|$)",
    "new-web-base": r"(?:https?:)?//staging\.hellomyturkiye\.com(?=[/'\"?#\s]|$)",
    "hmt-test-prefix": r"/hmt-test(?=[/'\"?#\s]|$)",
    "home-url": r"\bhome_url\s*\(",
    "site-url": r"\bsite_url\s*\(",
    "wp-address-options": r"\b(?:get_option|update_option)\s*\(\s*['\"](?:home|siteurl)['\"]",
    "request-context": r"\b(?:REQUEST_URI|HTTP_HOST|SERVER_NAME|wp_parse_url)\b",
    "environment": r"\b(?:WP_HOME|WP_SITEURL|WP_ENVIRONMENT_TYPE|wp_get_environment_type|test_installation|STAGING_HOME|DB_NAME|COOKIE_DOMAIN|WP_CACHE_KEY_SALT)\b",
    "local-path-api": r"\b(?:WP_CONTENT_DIR|WP_PLUGIN_DIR|plugin_dir_path|__DIR__|DOCUMENT_ROOT)\b",
    "transport": r"\b(?:http://(?:[^/]*\.)?hellomyturkiye\.com|WP_CONTENT_URL|UPLOADS)\b",
}
RULES = {key: re.compile(value, re.IGNORECASE) for key, value in PATTERNS.items()}
EXTENSIONS = {".php", ".js", ".mjs", ".json", ".css", ".html", ".htm", ".xml", ".svg"}
FIRST_PARTY = {"interactive-svg-map", "html5-maps"}

def eligible(path, first_party_only=False):
    if Path(path).suffix.lower() not in EXTENSIONS:
        return False
    parts = path.split("/")
    return not first_party_only or (
        len(parts) > 2 and (parts[1].startswith("hmt-") or parts[1] in FIRST_PARTY)
    )

def inspect(label, path, text):
    matches = {key: [] for key in RULES}
    for number, line in enumerate(text.splitlines(), 1):
        line = line.replace(r"\/", "/")
        for key, pattern in RULES.items():
            if pattern.search(line):
                matches[key].append(str(number))
    for key, lines in matches.items():
        if lines:
            yield (label, path, key, len(lines), " ".join(lines))

def main():
    p = argparse.ArgumentParser(description=__doc__)
    p.add_argument("plugin_archive", type=Path)
    p.add_argument("git_snapshot", type=Path)
    p.add_argument("branch_files", type=Path)
    p.add_argument("installed_updates", type=Path)
    p.add_argument("output", type=Path)
    args = p.parse_args()
    def scan(writer, label, items):
        files = rows = 0
        for path, data in items:
            files += 1
            for row in inspect(label, path, data.decode("utf-8", errors="replace")):
                writer.writerow(row)
                rows += 1
        print(f"{label}: {files} files scanned, {rows} file/category pairs")

    with zipfile.ZipFile(args.plugin_archive) as archive, args.output.open("w", newline="") as out:
        writer = csv.writer(out)
        writer.writerow(("snapshot", "path", "kind", "matching_lines", "lines"))
        scan(writer, "plugins-snapshot", (
            (name, archive.read(name)) for name in sorted(archive.namelist()) if eligible(name, True)
        ))
        revision = subprocess.check_output(["git", "-C", str(args.git_snapshot), "rev-parse", "HEAD"], text=True).strip()
        tracked = subprocess.check_output(["git", "-C", str(args.git_snapshot), "ls-tree", "-r", "--name-only", "-z", revision])
        scan(writer, f"local-git-{revision[:7]}", (
            (name, subprocess.check_output(["git", "-C", str(args.git_snapshot), "show", f"{revision}:{name}"]))
            for name in tracked.decode().split("\0") if eligible(name)
        ))
        for label, root in [
            ("branch-63dd97b-selected", args.branch_files),
            ("verified-installed-pilot", args.installed_updates),
        ]:
            scan(writer, label, (
                (file.relative_to(root).as_posix(), file.read_bytes())
                for file in sorted(root.rglob("*")) if file.is_file() and eligible(file.name)
            ))

if __name__ == "__main__":
    main()
