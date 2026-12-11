#!/usr/bin/env bash
# HMT Registry targeted install / rollback (staging only).
#
# Manages only:
#   wp-content/plugins/hmt-central-registry/includes/class-hmt-registry.php
#
# It never changes the database, caches, staging lock, production, health-family
# plugins or the Holiday Planner. Backups live outside public_html.
#
# Usage:
#   ./kurulum-registry.sh --root /path/to/wordpress --check
#   ./kurulum-registry.sh --root /path/to/wordpress --apply
#   ./kurulum-registry.sh --root /path/to/wordpress --rollback /path/to/backup

set -euo pipefail

REGISTRY_REL="wp-content/plugins/hmt-central-registry/includes/class-hmt-registry.php"

# Real staging identity (see hmt-design-center/tools/hmt-acceptance-audit.php).
STAGING_ROOT="/home/hellomyt/public_html/hmt-test"
STAGING_DB_NAME="hellomyt_hmttest"
STAGING_TABLE_PREFIX="wpjm_"
STAGING_HOME="https://staging.hellomyturkiye.com"
STAGING_SITEURL="https://staging.hellomyturkiye.com"
STAGING_BLOG_PUBLIC="0"

# FROM = staging file before this package; TO = this package.
FROM_REGISTRY="cc81e38ceb97c117d72e859d884f31432b5e0fc68c939e69e6f99aa7a156fd7e"
TO_REGISTRY="2525ebd0ad09b1ebc27a10dff8850a96722ba7f2894e8315b3a0809ba4a5d573"
APPROVED_CATALOG="039fa2505f533cc0a4d7c5ab3d99189e5edcc510496e1ca21838f52df37d639b"

ROOT=""
PACKAGE=""
SOURCE=""
ACTION="check"
BACKUP=""
LOCK_DIR=""
LOCK_OWNED=0
APPLYING=0
ROLLBACK_DIR=""
PHP_BIN=""

usage() { sed -n '2,18p' "$0" | sed 's/^# \{0,1\}//'; exit "${1:-0}"; }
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
PUBLIC_HTML="$(dirname "$STAGING_ROOT_REAL")"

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
    LOCK_DIR="${TMPDIR:-/tmp}/hmt-registry-install-$(id -u)-$(printf '%s' "$ROOT" | cksum | awk '{print $1}').lock"
    mkdir "$LOCK_DIR" 2>/dev/null \
        || die "another install/rollback is running (lock: $LOCK_DIR); if stale, verify no process is running and remove it manually"
    printf '%s\n' "$$" > "$LOCK_DIR/pid"
    LOCK_OWNED=1
}
release_lock() {
    [ "$LOCK_OWNED" -eq 1 ] || return 0
    if [ -f "$LOCK_DIR/pid" ] && [ "$(cat "$LOCK_DIR/pid")" = "$$" ]; then
        rm -rf "$LOCK_DIR"
    else
        note "Lock $LOCK_DIR is not owned by this process; leaving it in place."
    fi
    LOCK_OWNED=0
}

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

recheck_staging_identity() {
    local identity
    identity="$(read_identity 2>/dev/null)" || { note "staging identity re-check failed: WordPress could not be loaded"; return 1; }
    identity="$(printf '%s' "$identity" | sed -n 's/.*__HMT_IDENTITY__\(.*\)__HMT_IDENTITY_END__.*/\1/p' | tail -n 1)"
    [ -n "$identity" ] || { note "staging identity re-check failed: no identity output"; return 1; }
    if ! check_identity "$identity" >/dev/null 2>&1; then
        note "staging identity re-check failed: this is not the verified staging install"
        return 1
    fi
    note "Staging identity re-checked before rollback."
    return 0
}

resolve_package() {
    if [ -z "$PACKAGE" ]; then
        local script_dir
        script_dir="$(cd "$(dirname "$0")" && pwd)"
        if [ -d "$script_dir/source/plugins/hmt-central-registry" ]; then
            PACKAGE="$script_dir"
        elif [ -d "$script_dir/../plugins/hmt-central-registry" ]; then
            PACKAGE="$(cd "$script_dir/.." && pwd)"
        else
            die "package source not found; pass --package /path/to/package"
        fi
    fi
    if [ -d "$PACKAGE/source/plugins/hmt-central-registry" ]; then
        SOURCE="$PACKAGE/source/plugins/hmt-central-registry"
    else
        SOURCE="$PACKAGE/plugins/hmt-central-registry"
    fi
    [ -d "$SOURCE" ] || die "source directory missing: $SOURCE"
}

check_server_state() {
    local plugin="$ROOT/$REGISTRY_REL" identity
    note "WordPress root: $ROOT"
    note "Package source: $SOURCE"
    identity="$(read_identity)" || die "could not read the WordPress identity"
    identity="$(printf '%s' "$identity" | sed -n 's/.*__HMT_IDENTITY__\(.*\)__HMT_IDENTITY_END__.*/\1/p' | tail -n 1)"
    [ -n "$identity" ] || die "could not parse the WordPress identity"
    check_identity "$identity" || die "this is not the verified staging install; production install is blocked"
    expect_hash "$plugin" "$FROM_REGISTRY" "staging class-hmt-registry.php"
    expect_hash "$ROOT/wp-content/plugins/hmt-central-registry/data/registry.json" "$APPROVED_CATALOG" "registry.json (must not change)"
    expect_hash "$SOURCE/includes/class-hmt-registry.php" "$TO_REGISTRY" "package class-hmt-registry.php"
    lint_php "$SOURCE/includes/class-hmt-registry.php"
    note "CHECK OK: staging identity, deployed state, catalog, lint and package hash match."
}

install_file() { # source destination expected
    local src="$1" dest="$2" expected="$3"
    mkdir -p "$(dirname "$dest")"
    cp "$src" "$dest.tmp.$$"
    chmod 644 "$dest.tmp.$$"
    lint_php "$dest.tmp.$$"
    mv "$dest.tmp.$$" "$dest"
    expect_hash "$dest" "$expected" "installed $(basename "$dest")"
}

create_backup() {
    local backup_root="${HMT_REGISTRY_BACKUP_ROOT:-$HOME/.hmt-registry-backups}"
    [ -n "${HOME:-}" ] || die "HOME is not set; cannot place the backup outside public_html"
    mkdir -p "$backup_root"
    backup_root="$(cd "$backup_root" && pwd -P)"
    case "$backup_root/" in
        "$PUBLIC_HTML/"*) die "backup root must be outside public_html: $backup_root" ;;
    esac
    case "$backup_root" in
        */public_html|*/public_html/*) die "backup root must be outside public_html: $backup_root" ;;
    esac
    BACKUP="$backup_root/$(date +%Y%m%d-%H%M%S)"
    [ ! -e "$BACKUP" ] || die "backup path already exists: $BACKUP"
    mkdir -p "$BACKUP/includes"
    cp -p "$ROOT/$REGISTRY_REL" "$BACKUP/includes/class-hmt-registry.php"
    expect_hash "$BACKUP/includes/class-hmt-registry.php" "$FROM_REGISTRY" "backup class-hmt-registry.php"
    {
        printf 'created=%s\n' "$(date -u +%Y-%m-%dT%H:%M:%SZ)"
        printf 'root=%s\n' "$ROOT"
        printf 'from_registry=%s\n' "$FROM_REGISTRY"
        printf 'to_registry=%s\n' "$TO_REGISTRY"
    } > "$BACKUP/backup-info.txt"
}

rollback_from() {
    local dir="$1" plugin="$ROOT/$REGISTRY_REL" actual
    [ -d "$dir" ] || { note "backup directory missing: $dir"; return 1; }
    recheck_staging_identity || { note "rollback blocked: staging identity could not be re-verified"; return 1; }
    verify_hash "$dir/includes/class-hmt-registry.php" "$FROM_REGISTRY" "backup class-hmt-registry.php" || return 1
    if [ -f "$plugin" ]; then
        actual="$(SHA_CMD "$plugin")"
        if [ "$actual" != "$FROM_REGISTRY" ] && [ "$actual" != "$TO_REGISTRY" ]; then
            note "unexpected hash in $plugin; refusing to overwrite"
            return 1
        fi
    fi
    cp -p "$dir/includes/class-hmt-registry.php" "$plugin"
    verify_hash "$plugin" "$FROM_REGISTRY" "restored class-hmt-registry.php" || return 1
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
        install_file "$SOURCE/includes/class-hmt-registry.php" "$ROOT/$REGISTRY_REL" "$TO_REGISTRY"
        lint_php "$ROOT/$REGISTRY_REL"
        APPLYING=0
        note "APPLIED. Backup: $BACKUP"
        note "Rollback: $0 --root $ROOT --rollback $BACKUP"
        note "Test: php $ROOT/wp-content/plugins/hmt-central-registry/tests/registry-memo.php"
        note "No database or cache changes were made."
        ;;
    rollback)
        [ -n "$BACKUP" ] || die "--rollback needs a backup directory"
        rollback_from "$BACKUP" || die "rollback verification failed; nothing was changed"
        note "ROLLED BACK to the previous class-hmt-registry.php."
        note "No database or cache changes were made."
        ;;
esac
