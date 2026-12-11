#!/usr/bin/env bash
# HMT Tatil Planlayıcı targeted install / rollback (staging only).
#
# Manages only:
#   wp-content/plugins/hmt-zonguldak-holiday-bridge
#
# It never changes the database, caches, staging lock, production, other
# plugins or LiteSpeed settings. Backups live outside public_html.
#
# Usage:
#   ./kurulum-tatil-planlayici.sh --root /path/to/wordpress --check
#   ./kurulum-tatil-planlayici.sh --root /path/to/wordpress --apply
#   ./kurulum-tatil-planlayici.sh --root /path/to/wordpress --rollback /path/to/backup

set -euo pipefail
umask 077

PLUGIN_REL="wp-content/plugins/hmt-zonguldak-holiday-bridge"

# Real staging identity (same contract as REGISTRY/kurulum-registry.sh).
STAGING_ROOT="/home/hellomyt/public_html/hmt-test"
STAGING_DB_NAME="hellomyt_hmttest"
STAGING_TABLE_PREFIX="wpjm_"
STAGING_HOME="https://staging.hellomyturkiye.com"
STAGING_SITEURL="https://staging.hellomyturkiye.com"
STAGING_BLOG_PUBLIC="0"

# Deployed baseline before this package (FROM) and this package (TO).
FROM_PHP="bf5eb39d8b1885ddc8bf88ca538240e39623f47a156a8e5b5f475e6dce1f49a7"
FROM_PLANNER_JS="8b52de1fb0d2b02b3ecf8eeeaaf920f9bcaeb8b08965ffe95fe40d4aba3ffdb9"
FROM_ROUTES_JS="76198139fed028aa95206a7c34b0face4d25ec7d5f655ed8bf3a3ce79f8f3f9c"
FROM_PLANNER_CSS="f36cc27389655759803cfb680cfce866440c9321011234dfbdbbcc1d22bb68c2"
FROM_PLANNER_FORM="df4bbe16039ce385fcad36f03affab785d205381a3f349569556988f8179af1a"

TO_PHP="f76145f4ee3d5d4d32c81f517b5ae896375fabc953c08d0a9ba33dc64a8f9066"
TO_PLANNER_JS="18863a7daba175730ac3b9eadd313504d12afb7d090e2d48a76ba37da4f83908"
TO_PLANNER_FORM="3fb35e97cfd71cfe1885ed308375a6b04125ffeb6c52ba51db23e9d440b31c84"
TO_HOLIDAY_CSS="278f8a281d11c9ad1cc35672a1cfb21cfa352c1a7c6f957a9c12abf66b763eef"
TO_CITY_ZONGULDAK="da5234896ca24f18d3936ac8a5a4471c5d3a20da7e6928e2a8b1f78911f82383"
TO_CITY_BARTIN="813a50fd4a3d4dc11c69e1bafe87556a58946d2e50b7d50da0ea6614353c7d5e"

ROOT=""
SOURCE=""
ACTION="check"
BACKUP=""
LOCK_DIR=""
LOCK_OWNED=0
APPLYING=0
AUTO_ROLLBACK=0
ROLLBACK_DIR=""
PHP_BIN=""

usage() { sed -n '2,16p' "$0" | sed 's/^# \{0,1\}//'; exit "${1:-0}"; }
die() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }
note() { printf '%s\n' "$*"; }

while [ $# -gt 0 ]; do
    case "$1" in
        --root) [ $# -ge 2 ] || die "--root needs a value"; ROOT="$2"; shift 2 ;;
        --source) [ $# -ge 2 ] || die "--source needs a value"; SOURCE="$2"; shift 2 ;;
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
[ "$STAGING_ROOT_REAL" = "$STAGING_ROOT" ] || die "staging root must be a physical path"
[ "$ROOT" = "$STAGING_ROOT_REAL" ] || die "physical path mismatch: $ROOT is not the staging root $STAGING_ROOT_REAL"
PUBLIC_HTML="$(dirname "$STAGING_ROOT_REAL")"

PHP_BIN="$(command -v php || true)"
[ -n "$PHP_BIN" ] || die "native PHP CLI is required (php not found)"
"$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "7.4", ">=") ? 0 : 1);' \
    || die "PHP 7.4 or newer is required"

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
    LOCK_DIR="${TMPDIR:-/tmp}/hmt-holiday-install-$(id -u)-$(printf '%s' "$ROOT" | cksum | awk '{print $1}').lock"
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
            "home" => untrailingslashit((string) get_option("home")),
            "siteurl" => untrailingslashit((string) get_option("siteurl")),
            "blog_public" => (string) get_option("blog_public"),
            "planner_registry_ready" => function_exists("pll_get_post_language") && function_exists("pll_get_post")
                && is_callable(array("HMT_Central_Core", "staging_base_path"))
                && !array_filter(array("province_for_page","province","verified_page_id","translation_id","topic"), static function ($method) {
                    return !is_callable(array("HMT_Registry", $method));
                }),
        )) . "__HMT_IDENTITY_END__\n";
    '
}

check_identity() {
    local identity="$1" result
    result="$(HMT_IDENTITY="$identity" \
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
        echo "verified-staging";
    ')" || return 1
    [ "$result" = "verified-staging" ] || return 1
    note "Staging identity OK (path, DB, prefix, home/siteurl, noindex)."
}

recheck_staging_identity() {
    local identity
    if ! identity="$(read_identity 2>/dev/null)"; then
        note "staging identity re-check failed: WordPress could not be loaded (PHP bootstrap)"
        return 2
    fi
    identity="$(printf '%s' "$identity" | sed -n 's/.*__HMT_IDENTITY__\(.*\)__HMT_IDENTITY_END__.*/\1/p' | tail -n 1)"
    [ -n "$identity" ] || { note "staging identity re-check failed: no identity output"; return 2; }
    if ! check_identity "$identity" >/dev/null 2>&1; then
        note "staging identity re-check failed: this is not the verified staging install"
        return 1
    fi
    note "Staging identity re-checked before rollback."
    return 0
}

resolve_source() {
    if [ -z "$SOURCE" ]; then
        local script_dir
        script_dir="$(cd "$(dirname "$0")" && pwd)"
        if [ -d "$script_dir/../plugins/hmt-zonguldak-holiday-bridge" ]; then
            SOURCE="$(cd "$script_dir/.." && pwd)/plugins/hmt-zonguldak-holiday-bridge"
        elif [ -d "$script_dir/source/plugins/hmt-zonguldak-holiday-bridge" ]; then
            SOURCE="$script_dir/source/plugins/hmt-zonguldak-holiday-bridge"
        else
            die "package source not found; pass --source /path/to/hmt-zonguldak-holiday-bridge"
        fi
    fi
    [ -d "$SOURCE" ] || die "source directory missing: $SOURCE"
    SOURCE="$(cd "$SOURCE" && pwd -P)"
}

# Installed files: relative path expected-hash
installed_files() {
    printf '%s\n' \
        "hmt-zonguldak-holiday-bridge.php $TO_PHP" \
        "assets/planner.js $TO_PLANNER_JS" \
        "assets/planner-form.html $TO_PLANNER_FORM" \
        "assets/holiday-layout.css $TO_HOLIDAY_CSS" \
        "assets/cities/zonguldak.json $TO_CITY_ZONGULDAK" \
        "assets/cities/bartin.json $TO_CITY_BARTIN"
}
new_files() {
    printf '%s\n' \
        "assets/holiday-layout.css" \
        "assets/cities/zonguldak.json" \
        "assets/cities/bartin.json"
}
created_files() { new_files; }
baseline_files() {
    printf '%s\n' \
        "hmt-zonguldak-holiday-bridge.php $FROM_PHP" \
        "assets/planner.js $FROM_PLANNER_JS" \
        "assets/planner.css $FROM_PLANNER_CSS" \
        "assets/planner-form.html $FROM_PLANNER_FORM" \
        "assets/routes.js $FROM_ROUTES_JS"
}
# Files this package overwrites; rollback restores only these.
rollback_changed_files() {
    printf '%s\n' \
        "hmt-zonguldak-holiday-bridge.php $FROM_PHP" \
        "assets/planner.js $FROM_PLANNER_JS" \
        "assets/planner-form.html $FROM_PLANNER_FORM"
}
# Files this package removes; rollback restores them.
rollback_removed_files() {
    printf '%s\n' "assets/routes.js $FROM_ROUTES_JS"
}
rollback_restore_files() {
    rollback_changed_files
    rollback_removed_files
}

check_server_state() {
    local plugin="$ROOT/$PLUGIN_REL" rel hash identity runtime
    if ! identity="$(read_identity)"; then die "staging WordPress bootstrap failed"; fi
    identity="$(printf '%s' "$identity" | sed -n 's/.*__HMT_IDENTITY__\(.*\)__HMT_IDENTITY_END__.*/\1/p' | tail -n 1)"
    check_identity "$identity" || die "staging identity not verified"
    runtime="$(HMT_IDENTITY="$identity" "$PHP_BIN" -r '
        $identity = json_decode(getenv("HMT_IDENTITY"), true);
        if (($identity["planner_registry_ready"] ?? false) === true) { echo "verified-registry-v2"; }
    ')" || die "Registry V2, Polylang or Central Core planner API unavailable"
    [ "$runtime" = "verified-registry-v2" ] || die "Registry V2, Polylang or Central Core planner API unavailable"
    note "Registry V2 and Polylang planner API OK."
    note "WordPress root: $ROOT"
    note "Package source: $SOURCE"
    [ -d "$plugin" ] || die "plugin directory missing on the server: $plugin"

    while read -r rel hash; do
        [ -n "$rel" ] || continue
        expect_hash "$plugin/$rel" "$hash" "staging $rel"
    done <<< "$(baseline_files)"

    while read -r rel; do
        [ -n "$rel" ] || continue
        [ ! -e "$plugin/$rel" ] || die "unexpected existing file (would be overwritten): $plugin/$rel"
    done <<< "$(created_files)"

    while read -r rel hash; do
        [ -n "$rel" ] || continue
        expect_hash "$SOURCE/$rel" "$hash" "package $rel"
    done <<< "$(installed_files)"

    lint_php "$SOURCE/hmt-zonguldak-holiday-bridge.php"
    note "CHECK OK: staging identity, deployed baseline, absent created files, package hashes and lint match."
}

install_file() { # source destination expected
    local src="$1" dest="$2" expected="$3"
    mkdir -p "$(dirname "$dest")"
    cp "$src" "$dest.tmp.$$"
    chmod 644 "$dest.tmp.$$"
    case "$dest" in *.php) lint_php "$dest.tmp.$$" ;; esac
    mv "$dest.tmp.$$" "$dest"
    expect_hash "$dest" "$expected" "installed $(basename "$dest")"
}

create_backup() {
    local backup_root="${HMT_HOLIDAY_BACKUP_ROOT:-$HOME/.hmt-holiday-planner-backups}"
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
    mkdir -p "$BACKUP"
    cp -Rp "$ROOT/$PLUGIN_REL/." "$BACKUP/"
    local rel hash
    while read -r rel hash; do
        [ -n "$rel" ] || continue
        expect_hash "$BACKUP/$rel" "$hash" "backup $rel"
    done <<< "$(baseline_files)"
    {
        printf 'created=%s\n' "$(date -u +%Y-%m-%dT%H:%M:%SZ)"
        printf 'root=%s\n' "$ROOT"
        printf 'plugin=%s\n' "$PLUGIN_REL"
        printf 'from_php=%s\n' "$FROM_PHP"
        printf 'to_php=%s\n' "$TO_PHP"
    } > "$BACKUP/backup-info.txt"
}

rollback_from() {
    local dir="$1" plugin="$ROOT/$PLUGIN_REL" rel hash actual identity_status=0
    [ -d "$dir" ] || { note "backup directory missing: $dir"; return 1; }

    # Physical staging path is enforced even when WordPress cannot boot.
    if [ -z "${STAGING_ROOT_REAL:-}" ] || [ "$ROOT" != "$STAGING_ROOT_REAL" ]; then
        note "rollback blocked: physical staging path mismatch ($ROOT)"
        return 1
    fi

    recheck_staging_identity || identity_status=$?
    if [ "$identity_status" -eq 1 ]; then
        note "rollback blocked: staging identity mismatch"
        return 1
    fi
    if [ "$identity_status" -eq 2 ]; then
        if [ "$AUTO_ROLLBACK" -ne 1 ]; then
            note "rollback blocked: staging identity could not be read; retry once WordPress boots"
            return 1
        fi
        note "WARNING: WordPress did not boot; continuing automatic rollback because the physical staging path and backup hashes are verified."
    fi

    # Preflight every source and every managed file before changing anything.
    while read -r rel hash; do
        [ -n "$rel" ] || continue
        verify_hash "$dir/$rel" "$hash" "backup $rel" || return 1
    done <<< "$(rollback_restore_files)"

    while read -r rel hash; do
        [ -n "$rel" ] || continue
        if [ ! -f "$plugin/$rel" ]; then
            note "rollback blocked: managed file is missing: $plugin/$rel"
            return 1
        fi
        actual="$(SHA_CMD "$plugin/$rel")"
        if [ "$actual" != "$hash" ] && ! installed_hash_matches "$rel" "$actual"; then
            note "rollback blocked: unexpected hash in $plugin/$rel; refusing to overwrite later changes"
            return 1
        fi
    done <<< "$(rollback_changed_files)"

    while read -r rel hash; do
        [ -n "$rel" ] || continue
        if [ -f "$plugin/$rel" ]; then
            actual="$(SHA_CMD "$plugin/$rel")"
            if [ "$actual" != "$hash" ]; then
                note "rollback blocked: unexpected hash in $plugin/$rel; refusing to overwrite later changes"
                return 1
            fi
        fi
    done <<< "$(rollback_removed_files)"

    while read -r rel; do
        [ -n "$rel" ] || continue
        if [ -f "$plugin/$rel" ]; then
            actual="$(SHA_CMD "$plugin/$rel")"
            if ! installed_hash_matches "$rel" "$actual"; then
                note "rollback blocked: unexpected hash in $plugin/$rel; refusing to remove later changes"
                return 1
            fi
        fi
    done <<< "$(created_files)"

    # Restore only the files this package changed or removed, via temp + rename.
    while read -r rel hash; do
        [ -n "$rel" ] || continue
        if [ -f "$plugin/$rel" ] && [ "$(SHA_CMD "$plugin/$rel")" = "$hash" ]; then
            continue
        fi
        mkdir -p "$(dirname "$plugin/$rel")"
        cp -p "$dir/$rel" "$plugin/$rel.rollback.$$"
        if ! verify_hash "$plugin/$rel.rollback.$$" "$hash" "staged $rel"; then
            rm -f "$plugin/$rel.rollback.$$"
            return 1
        fi
        mv "$plugin/$rel.rollback.$$" "$plugin/$rel"
    done <<< "$(rollback_restore_files)"

    # Remove only the files this package created.
    while read -r rel; do
        [ -n "$rel" ] || continue
        [ ! -f "$plugin/$rel" ] || rm -f "$plugin/$rel"
    done <<< "$(created_files)"
    rmdir "$plugin/assets/cities" 2>/dev/null || true

    while read -r rel hash; do
        [ -n "$rel" ] || continue
        verify_hash "$plugin/$rel" "$hash" "restored $rel" || return 1
    done <<< "$(rollback_restore_files)"
    while read -r rel; do
        [ -n "$rel" ] || continue
        [ ! -e "$plugin/$rel" ] || { note "rollback incomplete: $plugin/$rel still exists"; return 1; }
    done <<< "$(created_files)"
    return 0
}

installed_hash_matches() { # rel actual
    local rel="$1" actual="$2" r h
    while read -r r h; do
        [ "$r" = "$rel" ] || continue
        [ "$actual" = "$h" ] && return 0
    done <<< "$(installed_files)"
    return 1
}

install_all() {
    local rel hash
    while read -r rel hash; do
        [ -n "$rel" ] || continue
        install_file "$SOURCE/$rel" "$ROOT/$PLUGIN_REL/$rel" "$hash"
    done <<< "$(installed_files)"
}

cleanup() {
    local status=$?
    trap - EXIT
    set +e
    if [ "$APPLYING" -eq 1 ]; then
        note "ERROR: install failed; starting automatic rollback from $ROLLBACK_DIR"
        APPLYING=0
        AUTO_ROLLBACK=1
        if rollback_from "$ROLLBACK_DIR"; then
            note "AUTOMATIC ROLLBACK OK"
        else
            note "CRITICAL: automatic rollback failed; backup kept at $ROLLBACK_DIR"
            status=1
        fi
    fi
    if [ -n "${ROOT:-}" ] && [ -n "${PLUGIN_REL:-}" ]; then
        find "$ROOT/$PLUGIN_REL" -maxdepth 5 \( -name "*.tmp.$$" -o -name "*.rollback.$$" \) -type f -delete 2>/dev/null || true
    fi
    release_lock
    exit "$status"
}
trap cleanup EXIT

for target in "$ROOT/$PLUGIN_REL" "$ROOT/$PLUGIN_REL/assets" "$ROOT/$PLUGIN_REL/assets/cities"; do
    [ ! -L "$target" ] || die "symbolic link in deployment path: $target"
    if [ -d "$target" ]; then
        [ "$(cd "$target" && pwd -P)" = "$target" ] || die "deployment path escapes staging: $target"
    fi
done
acquire_lock

case "$ACTION" in
    check)
        resolve_source
        check_server_state
        note "No files changed. Use --apply to install."
        ;;
    apply)
        resolve_source
        check_server_state
        create_backup
        APPLYING=1
        ROLLBACK_DIR="$BACKUP"
        install_all
        expect_hash "$ROOT/$PLUGIN_REL/assets/routes.js" "$FROM_ROUTES_JS" "old routes.js before removal"
        rm -f "$ROOT/$PLUGIN_REL/assets/routes.js"
        [ ! -e "$ROOT/$PLUGIN_REL/assets/routes.js" ] || die "old routes.js could not be removed"
        lint_php "$ROOT/$PLUGIN_REL/hmt-zonguldak-holiday-bridge.php"
        APPLYING=0
        note "APPLIED. Backup: $BACKUP"
        note "Rollback: $0 --root $ROOT --rollback $BACKUP"
        note "No database, cache or LiteSpeed changes were made."
        ;;
    rollback)
        [ -n "$BACKUP" ] || die "--rollback needs a backup directory"
        rollback_from "$BACKUP" || die "rollback verification failed; nothing was changed"
        note "ROLLED BACK to the previous holiday planner plugin."
        note "No database, cache or LiteSpeed changes were made."
        ;;
esac
