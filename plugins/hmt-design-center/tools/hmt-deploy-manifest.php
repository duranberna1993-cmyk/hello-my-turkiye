<?php
/**
 * HMT staging dağıtım manifesti ve atomik kurulum aracı (PHP CLI, WP gerektirmez).
 *
 * Kullanım:
 *   php hmt-deploy-manifest.php --mode=PRE_PATCH  --root=/home/hellomyt/public_html/hmt-test --files=dosyalar.list --out=pre-patch.json
 *   php hmt-deploy-manifest.php --mode=CANDIDATE  --repo=/yol/repo --files=dosyalar.list --out=candidate.json
 *   php hmt-deploy-manifest.php --mode=INSTALL    --repo=/yol/repo --root=/home/hellomyt/public_html/hmt-test --files=dosyalar.list --backup=/yol/yedek
 *   php hmt-deploy-manifest.php --mode=ROLLBACK   --root=/home/hellomyt/public_html/hmt-test --backup=/yol/yedek
 *   php hmt-deploy-manifest.php --mode=VERIFY     --root=/home/hellomyt/public_html/hmt-test --files=dosyalar.list --manifest=candidate.json
 *
 * Güvenlik modeli:
 * - PROTECTED önekleri (aşağıda) hiçbir modda değiştirilemez; INSTALL bunları reddeder.
 * - INSTALL atomiktir: aday dosya hedef dizinde geçici adla yazılır, SHA-256
 *   doğrulanır, mevcut dosya yedeğe taşınır, sonra rename() ile üstüne yazılır.
 *   Herhangi bir adım başarısız olursa o dosya için hedef değişmeden durur.
 * - ROLLBACK yalnız yedek dizinindeki dosyaları geri kopyalar.
 * - Bu araç bu aşamada ÇALIŞTIRILMAZ; ChatGPT son kaynak denetiminden önce
 *   sunucuda hiçbir kurulum yapılmaz.
 */

if (PHP_SAPI !== 'cli') { exit(2); }

const HMT_PROTECTED_PREFIXES = array(
    'plugins/directorist',
    'plugins/polylang',
    'plugins/hmt-holiday-planner',
    'plugins/hmt-hospitals',
    'themes/',
    'plugins/hmt-asistan-veri-koprusu',
);

$FAIL = 0; $PASS = 0; $NOTRUN = 0;
function hmt_dep(string $status, string $msg): void {
    global $FAIL, $PASS, $NOTRUN;
    if ($status === 'FAIL') { $FAIL++; }
    elseif ($status === 'PASS') { $PASS++; }
    else { $NOTRUN++; }
    echo "[$status] $msg\n";
}
function hmt_dep_protected(string $rel): bool {
    foreach (HMT_PROTECTED_PREFIXES as $prefix) {
        if (strpos($rel, $prefix) === 0) { return true; }
    }
    return false;
}
function hmt_dep_files(string $list): array {
    $out = array();
    foreach (file($list, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: array() as $line) {
        $line = trim((string) $line, "/ \t");
        if ($line === '' || $line[0] === '#') { continue; }
        if (hmt_dep_protected($line)) { fwrite(STDERR, "KORUNAN yol dosya listesinde olamaz: $line\n"); exit(2); }
        $out[] = $line;
    }
    return array_values(array_unique($out));
}
function hmt_dep_manifest(array $base_map): string {
    return json_encode(array('algo' => 'sha256', 'generated' => gmdate('c'), 'files' => $base_map), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}

$mode = ''; $root = ''; $repo = ''; $files = ''; $out = ''; $backup = ''; $manifest = '';
for ($i = 1; $i < $argc; $i++) {
    $a = (string) $argv[$i];
    if (preg_match('~^--mode=([A-Z_]+)$~', $a, $m)) { $mode = $m[1]; }
    elseif (preg_match('~^--root=(.+)$~', $a, $m)) { $root = rtrim($m[1], '/'); }
    elseif (preg_match('~^--repo=(.+)$~', $a, $m)) { $repo = rtrim($m[1], '/'); }
    elseif (preg_match('~^--files=(.+)$~', $a, $m)) { $files = $m[1]; }
    elseif (preg_match('~^--out=(.+)$~', $a, $m)) { $out = $m[1]; }
    elseif (preg_match('~^--backup=(.+)$~', $a, $m)) { $backup = rtrim($m[1], '/'); }
    elseif (preg_match('~^--manifest=(.+)$~', $a, $m)) { $manifest = $m[1]; }
}
if ($mode === '' || $root === '') { fwrite(STDERR, "HATA: --mode ve --root zorunludur.\n"); exit(2); }

switch ($mode) {
    case 'PRE_PATCH':
        if ($files === '' || $out === '') { fwrite(STDERR, "HATA: PRE_PATCH için --files ve --out zorunludur.\n"); exit(2); }
        $map = array();
        foreach (hmt_dep_files($files) as $rel) {
            $path = $root . '/' . $rel;
            $map[$rel] = is_readable($path) ? hash_file('sha256', $path) : null;
        }
        file_put_contents($out, hmt_dep_manifest($map));
        hmt_dep('PASS', "PRE_PATCH manifesti yazıldı: $out (" . count($map) . " dosya)");
        break;

    case 'CANDIDATE':
        if ($repo === '' || $files === '' || $out === '') { fwrite(STDERR, "HATA: CANDIDATE için --repo, --files ve --out zorunludur.\n"); exit(2); }
        $map = array();
        foreach (hmt_dep_files($files) as $rel) {
            $path = $repo . '/' . $rel;
            if (!is_readable($path)) { hmt_dep('FAIL', "Aday dosya repoda yok: $rel"); continue; }
            $map[$rel] = hash_file('sha256', $path);
        }
        file_put_contents($out, hmt_dep_manifest($map));
        hmt_dep('PASS', "CANDIDATE manifesti yazıldı: $out (" . count($map) . " dosya)");
        break;

    case 'INSTALL':
        if ($repo === '' || $files === '' || $backup === '') { fwrite(STDERR, "HATA: INSTALL için --repo, --files ve --backup zorunludur.\n"); exit(2); }
        if (!is_dir($backup)) { @mkdir($backup, 0755, true); }
        foreach (hmt_dep_files($files) as $rel) {
            $src = $repo . '/' . $rel;
            $dst = $root . '/' . $rel;
            if (!is_readable($src)) { hmt_dep('FAIL', "Aday yok: $rel"); continue; }
            $sha = hash_file('sha256', $src);
            $dir = dirname($dst);
            if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
            $tmp = $dst . '.hmt-new-' . getmypid();
            if (!@copy($src, $tmp) || hash_file('sha256', $tmp) !== $sha) {
                @unlink($tmp);
                hmt_dep('FAIL', "Aday kopyalanamadı/doğrulanamadı: $rel");
                continue;
            }
            $bdir = $backup . '/' . dirname($rel);
            if (!is_dir($bdir)) { @mkdir($bdir, 0755, true); }
            if (file_exists($dst)) {
                $bpath = $backup . '/' . $rel;
                if (!@rename($dst, $bpath)) {
                    @unlink($tmp);
                    hmt_dep('FAIL', "Mevcut dosya yedeğe taşınamadı: $rel");
                    continue;
                }
            } else {
                $bpath = null;
            }
            if (!@rename($tmp, $dst)) {
                if ($bpath !== null) { @rename($bpath, $dst); }
                @unlink($tmp);
                hmt_dep('FAIL', "Atomik yerleştirme başarısız (hedef geri alındı): $rel");
                continue;
            }
            hmt_dep('PASS', "Kuruldu: $rel (sha256=$sha, yedek=" . ($bpath !== null ? 'var' : 'yeni dosya') . ')');
        }
        break;

    case 'ROLLBACK':
        if ($backup === '') { fwrite(STDERR, "HATA: ROLLBACK için --backup zorunludur.\n"); exit(2); }
        $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($backup, FilesystemIterator::SKIP_DOTS));
        foreach ($rii as $f) {
            if (!$f->isFile()) { continue; }
            $rel = ltrim(substr($f->getPathname(), strlen($backup)), '/');
            $dst = $root . '/' . $rel;
            if (hmt_dep_protected($rel)) { hmt_dep('FAIL', "Korunan yol geri yüklenemez: $rel"); continue; }
            $dir = dirname($dst);
            if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
            hmt_dep(@copy($f->getPathname(), $dst) ? 'PASS' : 'FAIL', "Geri yüklendi: $rel");
        }
        break;

    case 'VERIFY':
        if ($files === '' || $manifest === '') { fwrite(STDERR, "HATA: VERIFY için --files ve --manifest zorunludur.\n"); exit(2); }
        $man = json_decode((string) file_get_contents($manifest), true);
        if (!is_array($man['files'] ?? null)) { fwrite(STDERR, "HATA: manifest okunamadı.\n"); exit(2); }
        foreach (hmt_dep_files($files) as $rel) {
            $path = $root . '/' . $rel;
            $want = $man['files'][$rel] ?? false;
            if ($want === false) { hmt_dep('FAIL', "Manifestte yok: $rel"); continue; }
            if (!is_readable($path)) { hmt_dep('FAIL', "Sunucuda yok: $rel"); continue; }
            hmt_dep(hash_file('sha256', $path) === $want ? 'PASS' : 'FAIL', "SHA-256: $rel");
        }
        break;

    default:
        fwrite(STDERR, "HATA: bilinmeyen mod $mode\n");
        exit(2);
}
exit($FAIL > 0 ? 1 : 0);
