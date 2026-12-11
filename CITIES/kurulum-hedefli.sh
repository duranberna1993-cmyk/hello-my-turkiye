#!/usr/bin/env bash
# HMT Cities targeted install / rollback.
#
# Touches only these files under wp-content/plugins/hmt-shared-design-shell:
#   includes/cities.php
#   assets/cities.css
#   tools/cities-diagnose.php   (new file)
#
# It never changes the database, caches, staging lock, production, health-family
# plugins or the Holiday Planner. Run --check first; --apply is explicit.
#
# Usage:
#   ./kurulum-hedefli.sh --root /path/to/wordpress --check
#   ./kurulum-hedefli.sh --root /path/to/wordpress --apply
#   ./kurulum-hedefli.sh --root /path/to/wordpress --rollback /path/to/backup
#
# In the review ZIP the script sits next to source/. In the Git repository it
# sits in CITIES/ and reads ../plugins/. --package overrides the detection.

set -euo pipefail

SHELL_PLUGIN_REL="wp-content/plugins/hmt-shared-design-shell"
FROM_CITIES_PHP="5770dcf6bcea6ddd80fc0e71068d4f0865b6cd636d09fdc6a54203c8f9177780"
FROM_CITIES_CSS="200fba806da0b66ae5544974b26756ef9241ea0b2e9c37e5cf9fedf9ea9a99ed"
TO_CITIES_PHP="2c6dfb85b101dace560a527e61888c27e8809ec482ffd4d671cd4d3dd4699ba6"
TO_CITIES_CSS="2b9a630e31d52a0938fbb06375713557eece305280957a69f321aee3f44a91db"
TO_DIAGNOSE="fda07ff22feae959971874674d53e95a01785e3d4bdfd1254a40f26509863152"
APPROVED_CITIES_JS="c930c2b40aa4d9668a3a648572b7cdd712d35629f62f2a86d26963e5de400b15"
APPROVED_CITIES_JSON="6a733467c92603c1eeeb193953713e0f1561df47a2fb1f869dd7a39c3086b611"

ROOT=""
PACKAGE=""
ACTION="check"
BACKUP=""

usage() {
    sed -n '2,24p' "$0" | sed 's/^# \{0,1\}//'
    exit "${1:-0}"
}
die() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }
note() { printf '%s\n' "$*"; }

while [ $# -gt 0 ]; do
    case "$1" in
        --root) [ $# -ge 2 ] || die "--root needs a value"; ROOT="$2"; shift 2 ;;
        --package) [ $# -ge 2 ] || die "--package needs a value"; PACKAGE="$2"; shift 2 ;;
        --check) ACTION="check"; shift ;;
        --apply) ACTION="apply"; shift ;;
        --rollback) [ $# -ge 2 ] || die "--rollback needs a value"; ACTION="rollback"; BACKUP="$2"; shift 2 ;;
        -h|--help) usage 0 ;;
        *) die "unknown argument: $1" ;;
    esac
done

[ -n "$ROOT" ] || die "--root is required"
[ -f "$ROOT/wp-load.php" ] || die "not a WordPress root (wp-load.php missing): $ROOT"
ROOT="$(cd "$ROOT" && pwd)"

if [ -z "$PACKAGE" ]; then
    SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
    if [ -d "$SCRIPT_DIR/source/plugins/hmt-shared-design-shell" ]; then
        PACKAGE="$SCRIPT_DIR"
    elif [ -d "$SCRIPT_DIR/../plugins/hmt-shared-design-shell" ]; then
        PACKAGE="$(cd "$SCRIPT_DIR/.." && pwd)"
    else
        die "package source not found; pass --package /path/to/package"
    fi
fi

if [ -d "$PACKAGE/source/plugins/hmt-shared-design-shell" ]; then
    SOURCE="$PACKAGE/source/plugins/hmt-shared-design-shell"
else
    SOURCE="$PACKAGE/plugins/hmt-shared-design-shell"
fi
[ -d "$SOURCE" ] || die "source directory missing: $SOURCE"

if command -v sha256sum >/dev/null 2>&1; then
    SHA_CMD() { sha256sum "$1" | awk '{print $1}'; }
else
    SHA_CMD() { shasum -a 256 "$1" | awk '{print $1}'; }
fi

expect_hash() { # file expected label
    local file="$1" expected="$2" label="$3"
    [ -f "$file" ] || die "$label missing: $file"
    local actual
    actual="$(SHA_CMD "$file")"
    [ "$actual" = "$expected" ] || die "$label hash mismatch: expected $expected, got $actual"
}

check_server_state() {
    local plugin="$ROOT/$SHELL_PLUGIN_REL"
    note "WordPress root: $ROOT"
    note "Package source: $SOURCE"
    expect_hash "$plugin/includes/cities.php" "$FROM_CITIES_PHP" "deployed cities.php"
    expect_hash "$plugin/assets/cities.css" "$FROM_CITIES_CSS" "deployed cities.css"
    [ ! -e "$plugin/tools/cities-diagnose.php" ] || die "tools/cities-diagnose.php already exists; refusing to overwrite"
    expect_hash "$plugin/assets/cities.js" "$APPROVED_CITIES_JS" "approved cities.js"
    expect_hash "$plugin/data/cities-content.json" "$APPROVED_CITIES_JSON" "approved cities-content.json"
    grep -q "require_once __DIR__ . '/includes/home.php';" "$plugin/hmt-shared-design-shell.php" \
        || die "home include missing from hmt-shared-design-shell.php; do not proceed"
    grep -q "banner_language" "$plugin/includes/home.php" \
        || die "banner_language bridge missing from home.php; do not proceed"
    local photo
    for photo in frontend/assets/cities/tur065.jpg frontend/assets/cities/tur078.jpg; do
        [ -r "$ROOT/wp-content/plugins/hmt-central-map/$photo" ] \
            || die "central-map photo not readable: $photo"
    done
    expect_hash "$SOURCE/includes/cities.php" "$TO_CITIES_PHP" "package cities.php"
    expect_hash "$SOURCE/assets/cities.css" "$TO_CITIES_CSS" "package cities.css"
    expect_hash "$SOURCE/tools/cities-diagnose.php" "$TO_DIAGNOSE" "package cities-diagnose.php"
    note "CHECK OK: deployed state, home integration, photos and package hashes all match."
}

install_file() { # source destination expected
    local src="$1" dest="$2" expected="$3"
    mkdir -p "$(dirname "$dest")"
    cp "$src" "$dest.tmp.$$"
    chmod 644 "$dest.tmp.$$"
    mv "$dest.tmp.$$" "$dest"
    expect_hash "$dest" "$expected" "installed $(basename "$dest")"
}

case "$ACTION" in
    check)
        check_server_state
        note "No files changed. Use --apply to install."
        ;;
    apply)
        check_server_state
        BACKUP="${HMT_CITIES_BACKUP_DIR:-$ROOT/.hmt-cities-backups/$(date +%Y%m%d-%H%M%S)}"
        [ ! -e "$BACKUP" ] || die "backup path already exists: $BACKUP"
        mkdir -p "$BACKUP/includes" "$BACKUP/assets"
        cp -p "$ROOT/$SHELL_PLUGIN_REL/includes/cities.php" "$BACKUP/includes/cities.php"
        cp -p "$ROOT/$SHELL_PLUGIN_REL/assets/cities.css" "$BACKUP/assets/cities.css"
        expect_hash "$BACKUP/includes/cities.php" "$FROM_CITIES_PHP" "backup cities.php"
        expect_hash "$BACKUP/assets/cities.css" "$FROM_CITIES_CSS" "backup cities.css"
        {
            printf 'created=%s\n' "$(date -u +%Y-%m-%dT%H:%M:%SZ)"
            printf 'from_cities_php=%s\n' "$FROM_CITIES_PHP"
            printf 'from_cities_css=%s\n' "$FROM_CITIES_CSS"
            printf 'to_cities_php=%s\n' "$TO_CITIES_PHP"
            printf 'to_cities_css=%s\n' "$TO_CITIES_CSS"
            printf 'to_diagnose=%s\n' "$TO_DIAGNOSE"
        } > "$BACKUP/backup-info.txt"
        install_file "$SOURCE/includes/cities.php" "$ROOT/$SHELL_PLUGIN_REL/includes/cities.php" "$TO_CITIES_PHP"
        install_file "$SOURCE/assets/cities.css" "$ROOT/$SHELL_PLUGIN_REL/assets/cities.css" "$TO_CITIES_CSS"
        install_file "$SOURCE/tools/cities-diagnose.php" "$ROOT/$SHELL_PLUGIN_REL/tools/cities-diagnose.php" "$TO_DIAGNOSE"
        note "APPLIED. Backup: $BACKUP"
        note "Rollback: $0 --root $ROOT --rollback $BACKUP"
        note "Diagnose: php $ROOT/$SHELL_PLUGIN_REL/tools/cities-diagnose.php --id=1738"
        note "No database or cache changes were made."
        ;;
    rollback)
        [ -n "$BACKUP" ] || die "--rollback needs a backup directory"
        [ -d "$BACKUP" ] || die "backup directory missing: $BACKUP"
        expect_hash "$BACKUP/includes/cities.php" "$FROM_CITIES_PHP" "backup cities.php"
        expect_hash "$BACKUP/assets/cities.css" "$FROM_CITIES_CSS" "backup cities.css"
        expect_hash "$ROOT/$SHELL_PLUGIN_REL/includes/cities.php" "$TO_CITIES_PHP" "installed cities.php"
        expect_hash "$ROOT/$SHELL_PLUGIN_REL/assets/cities.css" "$TO_CITIES_CSS" "installed cities.css"
        cp -p "$BACKUP/includes/cities.php" "$ROOT/$SHELL_PLUGIN_REL/includes/cities.php"
        cp -p "$BACKUP/assets/cities.css" "$ROOT/$SHELL_PLUGIN_REL/assets/cities.css"
        expect_hash "$ROOT/$SHELL_PLUGIN_REL/includes/cities.php" "$FROM_CITIES_PHP" "restored cities.php"
        expect_hash "$ROOT/$SHELL_PLUGIN_REL/assets/cities.css" "$FROM_CITIES_CSS" "restored cities.css"
        if [ -e "$ROOT/$SHELL_PLUGIN_REL/tools/cities-diagnose.php" ]; then
            expect_hash "$ROOT/$SHELL_PLUGIN_REL/tools/cities-diagnose.php" "$TO_DIAGNOSE" "installed cities-diagnose.php"
            rm -f "$ROOT/$SHELL_PLUGIN_REL/tools/cities-diagnose.php"
        fi
        note "ROLLED BACK to the previous cities.php and cities.css; cities-diagnose.php removed."
        note "No database or cache changes were made."
        ;;
esac
