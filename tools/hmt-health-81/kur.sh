#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")"
repo="${1:?Kullanim: bash kur.sh <repo-koku>}"
[[ -e "$repo/tools/hmt-health-81/test-shared-layout.php" && -e "$repo/tools/hmt-health-81/test-local.php" ]]
source ./kurulum-ortak.sh

[[ ! -e BACKUP-original && ! -e INSTALLED ]]
(cd "$wp"; sha256sum --strict -c "$package/BASE.sha256")
(cd "$wp"; sha256sum --strict -c "$package/REQUIRED.sha256")
deps_tmp=$(mktemp) || exit 1
grep -v 'class-hmt-health-first-content.php$' "$package/TEST-DEPS.sha256" > "$deps_tmp"
(cd "$wp" && sha256sum --strict -c "$deps_tmp")
rm -f -- "$deps_tmp"
for file in "${created[@]}"; do [[ ! -e "$wp/$file" ]]; done
"$php" staging.php "$root"
run_php_lint() {
    local out
    out=$("$php" -l "$1" 2>&1) || { printf '%s\n' "$out"; return 1; }
    grep -q 'No syntax errors detected' <<<"$out" || { printf '%s\n' "$out"; return 1; }
}
for file in "${changed[@]}" "${created[@]}"; do
    if [[ "$file" == *.php ]]; then run_php_lint "payload/$file"; fi
done
(cd payload && sha256sum --strict -c "$package/PAYLOAD.sha256")
for file in "${changed[@]}" "${created[@]}"; do cmp -s "payload/$file" "$repo/$file"; done
for test in test-shared-layout.php test-local.php; do
    expected=$(grep " $test\$" "$package/SHA256SUMS" | cut -d' ' -f1)
    actual=$(sha256sum "$repo/tools/hmt-health-81/$test" | cut -d' ' -f1)
    [[ "$expected" == "$actual" ]]
done
(cd "$repo" && sha256sum --strict -c "$package/TEST-DEPS.sha256")
run_php_test() {
    local out expected
    out=$("$php" "$1" 2>&1) || { printf '%s\n' "$out"; return 1; }
    if grep -q '^FAIL' <<<"$out"; then printf '%s\n' "$out"; return 1; fi
    shift
    for expected in "$@"; do
        if ! grep -qE -- "$expected" <<<"$out"; then printf '%s\n' "$out"; return 1; fi
    done
    printf '%s\n' "$out"
}
run_php_test "$repo/tools/hmt-health-81/test-shared-layout.php" '^OK$' '^PASS '
run_php_test "$repo/tools/hmt-health-81/test-local.php" 'PASS 1296 registry routes and city/topic/language data contexts' 'PASS missing data, unknown locale/province, invalid topic and broken Polylang pair.'
script_mode=$(stat -c '%a' "$wp/$public_script")
[[ "$script_mode" == 600 || "$script_mode" == 644 ]]
mkdir -m 700 BACKUP-original
printf '%s\n' "$script_mode" > "$mode_backup"
for file in "${changed[@]}"; do
    mkdir -p "BACKUP-original/$(dirname "$file")"
    cp -p -- "$wp/$file" "BACKUP-original/$file"
done
(cd BACKUP-original; sha256sum --strict -c "$package/BACKUP.sha256")
trap 'status=$?; trap - ERR INT TERM; restore; exit "$status"' ERR
trap 'trap - ERR INT TERM; restore; exit 1' INT TERM
for file in "${changed[@]}"; do replace_file "payload/$file" "$wp/$file"; done
for file in "${created[@]}"; do
    mkdir -p "$(dirname "$wp/$file")"
    replace_file "payload/$file" "$wp/$file"
done
chmod 0644 "$wp/$public_script"
(cd "$wp"; sha256sum --strict -c "$package/CANDIDATE.sha256")
"$php" staging.php "$root"
touch INSTALLED
trap - ERR INT TERM
echo "PASS staging install and installed SHA-256"
