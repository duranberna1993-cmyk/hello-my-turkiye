#!/usr/bin/env bash
# HMT Cities targeted install / rollback (staging only).
#
# Touches only these files under the staging WordPress root:
#   wp-content/plugins/hmt-shared-design-shell/includes/cities.php
#   wp-content/plugins/hmt-shared-design-shell/assets/cities.css
#   wp-content/plugins/hmt-shared-design-shell/tools/cities-diagnose.php   (new)
#
# It never changes the database, caches, staging lock, production, health-family
# plugins or the Holiday Planner. Backups live outside public_html.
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

# Real staging identity (see hmt-design-center/tools/hmt-acceptance-audit.php).
STAGING_ROOT="/home/hellomyt/public_html/hmt-test"
STAGING_DB_NAME="hellomyt_hmttest"
STAGING_TABLE_PREFIX="wpjm_"
STAGING_HOME="https://staging.hellomyturkiye.com"
STAGING_SITEURL="https://staging.hellomyturkiye.com"
STAGING_BLOG_PUBLIC="0"

# FROM = the real staging files this package installs over.
FROM_CITIES_PHP="2189af1cf16177aa2cd61f58d7af59ed294e2c89128c5190664ae65fccd1d712"
FROM_CITIES_CSS="0010c5cce10b372b8e9fd3907b0abb66ac4c274bae574c52120fa85ee19dd3f1"
# TO = files in this package.
TO_CITIES_PHP="4d825226337540a36301ac05353fa67bfff553c7f1dcf1633b87f78a067933cd"
TO_CITIES_CSS="2b9a630e31d52a0938fbb06375713557eece305280957a69f321aee3f44a91db"
TO_DIAGNOSE="fda07ff22feae959971874674d53e95a01785e3d4bdfd1254a40f26509863152"
# Read-only checks: these approved files must not have changed.
APPROVED_CITIES_JS="c930c2b40aa4d9668a3a648572b7cdd712d35629f62f2a86d26963e5de400b15"
APPROVED_CITIES_JSON="6a733467c92603c1eeeb193953713e0f1561df47a2fb1f869dd7a39c3086b611"

ROOT=""
PACKAGE=""
SOURCE=""
ACTION="check"
BACKUP=""
LOCK_DIR=""
APPLYING=0
ROLLBACK_DIR=""
PHP_BIN=""

usage() {
    sed -n '2,23p' "$0" | sed 's/^# \{0,1\}//'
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
ROOT="$(cd "$ROOT" && pwd -P)"

[ -d "$STAGING_ROOT" ] || die "staging root not found on this server: $STAGING_ROOT"
STAGING_ROOT_REAL="$(cd "$STAGING_ROOT" && pwd -P)"
[ "$ROOT" = "$STAGING_ROOT_REAL" ] || die "physical path mismatch: $ROOT is not the staging root $STAGING_ROOT_REAL"

PHP_BIN="$(command -v php || true)"
[ -n "$PHP_BIN" ] || die "native PHP CLI is required (php not found)"
"$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.3", ">=") ? 0 : 1);' \
    || die "PHP 8.3 or newer is required"

if command -v sha256sum >/dev/null 2>&1; then
    SHA_CMD() { sha256sum "$1" | awk '{print $1}'; }
else
    SHA_CMD() { shasum -a 256 "$1" | awk '{print $1}'; }
fi

verify_hash() { # file expected label
    local file="$1" expected="$2" label="$3" actual
    if [ ! -f "$file" ]; then note "$label missing: $file"; return 1; fi
    actual="$(SHA_CMD "$file")"
    if [ "$actual" != "$expected" ]; then
        note "$label hash mismatch: expected $expected, got $actual"
        return 1
    fi
    return 0
}
expect_hash() { verify_hash "$@" || exit 1; }

lint_php() { # file
    [ -f "$1" ] || die "lint target missing: $1"
    if ! "$PHP_BIN" -l "$1" >/dev/null; then die "PHP lint failed: $1"; fi
    note "PHP lint OK: $1"
}

acquire_lock() {
    LOCK_DIR="${TMPDIR:-/tmp}/hmt-cities-install-$(id -u)-$(printf '%s' "$ROOT" | cksum | awk '{print $1}').lock"
    if ! mkdir "$LOCK_DIR" 2>/dev/null; then
        if [ -f "$LOCK_DIR/pid" ] && ! kill -0 "$(cat "$LOCK_DIR/pid")" 2>/dev/null; then
            rm -rf "$LOCK_DIR"
            mkdir "$LOCK_DIR" || die "could not acquire install lock: $LOCK_DIR"
        else
            die "another install/rollback is running (lock: $LOCK_DIR)"
        fi
    fi
    printf '%s\n' "$$" > "$LOCK_DIR/pid"
}
release_lock() { [ -n "$LOCK_DIR" ] && rm -rf "$LOCK_DIR"; }

read_identity() {
    HMT_WP_ROOT="$ROOT" "$PHP_BIN" -r '
        require getenv("HMT_WP_ROOT") . "/wp-load.php";
        global $wpdb;
        echo "\n__HMT_IDENTITY__" . wp_json_encode(array(
            "db_name" => defined("DB_NAME") ? DB_NAME : "",
            "table_prefix" => is_object($wpdb) ? $wpdb->prefix : "",
            "home" => untrailingslashit(home_url("/")),
            "siteurl" => untrailingslashit(site_url("/")),
            "blog_public" => (string) get_option("blog_public"),
        )) . "__HMT_IDENTITY_END__\n";
    '
}

check_identity() {
    local identity="$1"
    HMT_IDENTITY="$identity" \
    HMT_WANT_DB="$STAGING_DB_NAME" HMT_WANT_PREFIX="$STAGING_TABLE_PREFIX" \
    HMT_WANT_HOME="$STAGING_HOME" HMT_WANT_SITEURL="$STAGING_SITEURL" \
    HMT_WANT_BLOG_PUBLIC="$STAGING_BLOG_PUBLIC" \
    "$PHP_BIN" -r '
        $d = json_decode(getenv("HMT_IDENTITY"), true);
        if (!is_array($d)) { fwrite(STDERR, "identity JSON invalid\n"); exit(1); }
        $want = array(
            "db_name" => getenv("HMT_WANT_DB"),
            "table_prefix" => getenv("HMT_WANT_PREFIX"),
            "home" => getenv("HMT_WANT_HOME"),
            "siteurl" => getenv("HMT_WANT_SITEURL"),
            "blog_public" => getenv("HMT_WANT_BLOG_PUBLIC"),
        );
        $bad = array();
        foreach ($want as $key => $value) {
            if (($d[$key] ?? "") !== $value) { $bad[] = $key . "=" . ($d[$key] ?? ""); }
        }
        if ($bad) { fwrite(STDERR, "identity mismatch: " . implode(", ", $bad) . "\n"); exit(1); }
        echo "Staging identity OK (path, DB, prefix, home/siteurl, noindex).\n";
    '
}

resolve_package() {
    if [ -z "$PACKAGE" ]; then
        local script_dir
        script_dir="$(cd "$(dirname "$0")" && pwd)"
        if [ -d "$script_dir/source/plugins/hmt-shared-design-shell" ]; then
            PACKAGE="$script_dir"
        elif [ -d "$script_dir/../plugins/hmt-shared-design-shell" ]; then
            PACKAGE="$(cd "$script_dir/.." && pwd)"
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
}

check_server_state() {
    local plugin="$ROOT/$SHELL_PLUGIN_REL" identity photo
    note "WordPress root: $ROOT"
    note "Package source: $SOURCE"
    identity="$(read_identity)" || die "could not read the WordPress identity"
    identity="$(printf '%s' "$identity" | sed -n 's/.*__HMT_IDENTITY__\(.*\)__HMT_IDENTITY_END__.*/\1/p' | tail -n 1)"
    [ -n "$identity" ] || die "could not parse the WordPress identity"
    check_identity "$identity" || die "this is not the verified staging install; production install is blocked"
    expect_hash "$plugin/includes/cities.php" "$FROM_CITIES_PHP" "staging cities.php"
    expect_hash "$plugin/assets/cities.css" "$FROM_CITIES_CSS" "staging cities.css"
    [ ! -e "$plugin/tools/cities-diagnose.php" ] || die "tools/cities-diagnose.php already exists; refusing to overwrite"
    expect_hash "$plugin/assets/cities.js" "$APPROVED_CITIES_JS" "approved cities.js"
    expect_hash "$plugin/data/cities-content.json" "$APPROVED_CITIES_JSON" "approved cities-content.json"
    grep -q "require_once __DIR__ . '/includes/home.php';" "$plugin/hmt-shared-design-shell.php" \
        || die "home include missing from hmt-shared-design-shell.php; do not proceed"
    grep -q "banner_language" "$plugin/includes/home.php" \
        || die "banner_language bridge missing from home.php; do not proceed"
    for photo in frontend/assets/cities/tur065.jpg frontend/assets/cities/tur078.jpg; do
        [ -r "$ROOT/wp-content/plugins/hmt-central-map/$photo" ] \
            || die "central-map photo not readable: $photo"
    done
    expect_hash "$SOURCE/includes/cities.php" "$TO_CITIES_PHP" "package cities.php"
    expect_hash "$SOURCE/assets/cities.css" "$TO_CITIES_CSS" "package cities.css"
    expect_hash "$SOURCE/tools/cities-diagnose.php" "$TO_DIAGNOSE" "package cities-diagnose.php"
    lint_php "$SOURCE/includes/cities.php"
    lint_php "$SOURCE/tools/cities-diagnose.php"
    note "CHECK OK: staging identity, deployed state, home integration, photos, lint and package hashes match."
}

install_file() { # source destination expected
    local src="$1" dest="$2" expected="$3"
    mkdir -p "$(dirname "$dest")"
    cp "$src" "$dest.tmp.$$"
    chmod 644 "$dest.tmp.$$"
    mv "$dest.tmp.$$" "$dest"
    expect_hash "$dest" "$expected" "installed $(basename "$dest")"
}

create_backup() {
    local backup_root="${HMT_CITIES_BACKUP_ROOT:-$HOME/.hmt-cities-backups}"
    [ -n "${HOME:-}" ] || die "HOME is not set; cannot place the backup outside public_html"
    mkdir -p "$backup_root"
    backup_root="$(cd "$backup_root" && pwd -P)"
    case "$backup_root/" in
        "$ROOT/"*) die "backup root must be outside public_html: $backup_root" ;;
    esac
    BACKUP="$backup_root/$(date +%Y%m%d-%H%M%S)"
    [ ! -e "$BACKUP" ] || die "backup path already exists: $BACKUP"
    mkdir -p "$BACKUP/includes" "$BACKUP/assets"
    cp -p "$ROOT/$SHELL_PLUGIN_REL/includes/cities.php" "$BACKUP/includes/cities.php"
    cp -p "$ROOT/$SHELL_PLUGIN_REL/assets/cities.css" "$BACKUP/assets/cities.css"
    expect_hash "$BACKUP/includes/cities.php" "$FROM_CITIES_PHP" "backup cities.php"
    expect_hash "$BACKUP/assets/cities.css" "$FROM_CITIES_CSS" "backup cities.css"
    {
        printf 'created=%s\n' "$(date -u +%Y-%m-%dT%H:%M:%SZ)"
        printf 'root=%s\n' "$ROOT"
        printf 'from_cities_php=%s\n' "$FROM_CITIES_PHP"
        printf 'from_cities_css=%s\n' "$FROM_CITIES_CSS"
        printf 'to_cities_php=%s\n' "$TO_CITIES_PHP"
        printf 'to_cities_css=%s\n' "$TO_CITIES_CSS"
        printf 'to_diagnose=%s\n' "$TO_DIAGNOSE"
    } > "$BACKUP/backup-info.txt"
}

rollback_from() {
    local dir="$1" plugin="$ROOT/$SHELL_PLUGIN_REL" tool="$ROOT/$SHELL_PLUGIN_REL/tools/cities-diagnose.php"
    local current actual from to
    [ -d "$dir" ] || { note "backup directory missing: $dir"; return 1; }
    verify_hash "$dir/includes/cities.php" "$FROM_CITIES_PHP" "backup cities.php" || return 1
    verify_hash "$dir/assets/cities.css" "$FROM_CITIES_CSS" "backup cities.css" || return 1
    for current in "$plugin/includes/cities.php" "$plugin/assets/cities.css"; do
        [ -f "$current" ] || continue
        if [ "$current" = "$plugin/includes/cities.php" ]; then
            from="$FROM_CITIES_PHP"; to="$TO_CITIES_PHP"
        else
            from="$FROM_CITIES_CSS"; to="$TO_CITIES_CSS"
        fi
        actual="$(SHA_CMD "$current")"
        if [ "$actual" != "$from" ] && [ "$actual" != "$to" ]; then
            note "unexpected hash in $current; refusing to overwrite"
            return 1
        fi
    done
    if [ -f "$tool" ]; then
        verify_hash "$tool" "$TO_DIAGNOSE" "installed cities-diagnose.php" || return 1
    fi
    cp -p "$dir/includes/cities.php" "$plugin/includes/cities.php"
    cp -p "$dir/assets/cities.css" "$plugin/assets/cities.css"
    if [ -f "$tool" ]; then rm -f "$tool"; fi
    verify_hash "$plugin/includes/cities.php" "$FROM_CITIES_PHP" "restored cities.php" || return 1
    verify_hash "$plugin/assets/cities.css" "$FROM_CITIES_CSS" "restored cities.css" || return 1
    return 0
}

cleanup() {
    local status=$?
    trap - EXIT
    set +e
    if [ "$APPLYING" -eq 1 ]; then
        note "ERROR: install failed; starting automatic rollback from $ROLLBACK_DIR"
        APPLYING=0
        if rollback_from "$ROLLBACK_DIR"; then
            note "AUTOMATIC ROLLBACK OK"
        else
            note "CRITICAL: automatic rollback failed; backup kept at $ROLLBACK_DIR"
            status=1
        fi
    fi
    release_lock
    exit "$status"
}
trap cleanup EXIT

acquire_lock

case "$ACTION" in
    check)
        resolve_package
        check_server_state
        note "No files changed. Use --apply to install."
        ;;
    apply)
        resolve_package
        check_server_state
        create_backup
        APPLYING=1
        ROLLBACK_DIR="$BACKUP"
        install_file "$SOURCE/includes/cities.php" "$ROOT/$SHELL_PLUGIN_REL/includes/cities.php" "$TO_CITIES_PHP"
        install_file "$SOURCE/assets/cities.css" "$ROOT/$SHELL_PLUGIN_REL/assets/cities.css" "$TO_CITIES_CSS"
        install_file "$SOURCE/tools/cities-diagnose.php" "$ROOT/$SHELL_PLUGIN_REL/tools/cities-diagnose.php" "$TO_DIAGNOSE"
        lint_php "$ROOT/$SHELL_PLUGIN_REL/includes/cities.php"
        lint_php "$ROOT/$SHELL_PLUGIN_REL/tools/cities-diagnose.php"
        APPLYING=0
        note "APPLIED. Backup: $BACKUP"
        note "Rollback: $0 --root $ROOT --rollback $BACKUP"
        note "Diagnose: php $ROOT/$SHELL_PLUGIN_REL/tools/cities-diagnose.php --id=1738"
        note "No database or cache changes were made."
        ;;
    rollback)
        [ -n "$BACKUP" ] || die "--rollback needs a backup directory"
        rollback_from "$BACKUP" || die "rollback verification failed; nothing was changed"
        note "ROLLED BACK to the previous cities.php and cities.css; cities-diagnose.php removed."
        note "No database or cache changes were made."
        ;;
esac
