#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")"
repo="${1:?Kullanim: bash kur.sh <repo-koku>}"
[[ -e "$repo/plugins/hmt-central-registry/includes/class-hmt-health-first-content.php" ]]
source ./kurulum-ortak.sh

[[ ! -e BACKUP-original && ! -e INSTALLED ]]
for file in "${changed[@]}" "${created[@]}"; do cmp -s "payload/$file" "$repo/$file"; done
(cd "$wp"; sha256sum --strict -c "$package/BASE.sha256")
(cd "$package/payload"; sha256sum --strict -c "$package/PAYLOAD.sha256")
verify_banner
"$php" staging.php "$root"
run_php_lint() {
    local out
    out=$("$php" -l "$1" 2>&1) || { printf '%s\n' "$out"; return 1; }
    grep -q 'No syntax errors detected' <<<"$out" || { printf '%s\n' "$out"; return 1; }
}
for file in "${changed[@]}" "${created[@]}"; do
    if [[ "$file" == *.php ]]; then run_php_lint "payload/$file"; fi
done
mkdir -m 700 BACKUP-original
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
(cd "$wp"; sha256sum --strict -c "$package/CANDIDATE.sha256")
verify_banner
"$php" staging.php "$root"
"$php" "$package/shared-editorial-test.php" "$wp"
touch INSTALLED
trap - ERR INT TERM
echo "PASS hmt-central-content kurulum, kurulum sonrasi SHA-256 ve canli kabul testi"
