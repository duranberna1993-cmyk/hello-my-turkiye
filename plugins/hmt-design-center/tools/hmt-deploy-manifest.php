<?php
/**
 * HMT staging dağıtım manifesti ve atomik kurulum aracı (PHP CLI, WP gerektirmez).
 *
 * Kullanım:
 *   php hmt-deploy-manifest.php --mode=PRE_PATCH  --root=/home/hellomyt/public_html/hmt-test --files=dosyalar.list --out=pre-patch.json
 *   php hmt-deploy-manifest.php --mode=CANDIDATE  --repo=/yol/repo --files=dosyalar.list --out=candidate.json
 *   php hmt-deploy-manifest.php --mode=PROTECTED  --root=/home/hellomyt/public_html/hmt-test --out=protected.json
 *   php hmt-deploy-manifest.php --mode=INSTALL    --repo=/yol/repo --root=/home/hellomyt/public_html/hmt-test --files=dosyalar.list \
 *                                 --pre-patch=pre-patch.json --candidate=candidate.json --protected=protected.json --backup=/yol/yedek
 *   php hmt-deploy-manifest.php --mode=ROLLBACK   --root=/home/hellomyt/public_html/hmt-test --backup=/yol/yedek/<islem-id> [--pre-patch=pre-patch.json]
 *   php hmt-deploy-manifest.php --mode=VERIFY     --root=/home/hellomyt/public_html/hmt-test --files=dosyalar.list --manifest=candidate.json
 *
 * Güvenlik modeli:
 * - GERÇEK STAGING DOĞRULAMASI (sunucuya dokunan her modda zorunlu):
 *   kök birebir /home/hellomyt/public_html/hmt-test; wp-config.php'den
 *   DB_NAME=hellomyt_hmttest ve prefix=wpjm_ çözülür; home/siteurl birebir
 *   https://staging.hellomyturkiye.com ve blog_public=0 wp_options'tan
 *   (mysqli) doğrulanır. Uyuşmazlıkta exit(1), hiçbir dosyaya dokunulmaz.
 * - YOL EŞLEME: repo yolları plugins/, mu-plugins/, themes/ önekli olmalıdır
 *   ve staging'te wp-content/ altına eşlenir. '..', mutlak yol, ters eğik
 *   çizgi ve hedef kök dışına çıkan sembolik bağlantı reddedilir.
 * - PROTECTED SHA-256 manifesti: PROTECTED modu korunur dosyaların hash'ini
 *   üretir; INSTALL kurulumdan ÖNCE sunucuda korunan hiçbir dosyanın
 *   değişmediğini bu manifestle kanıtlar.
 * - INSTALL ön koşulları: sunucu PRE_PATCH manifestiyle birebir eşleşmeli
 *   (sürüklenme yok), repo CANDIDATE manifestiyle eşleşmeli, korunan dosyalar
 *   PROTECTED manifestiyle eşleşmeli ve HER aday .php dosyası gerçek PHP CLI
 *   (PHP_BINARY -l) ile lint edilmelidir. Aksi halde kurulum başlamaz.
 * - İKİ FAZLI ATOMİK KURULUM: Faz A tüm adayları hedef kök içindeki geçici
 *   işlemin kendi dizinine kopyalar ve SHA-256 doğrular (hedefe dokunulmaz).
 *   Faz B yalnız rename() ile yerleştirir; her yerleştirme işlem kaydına
 *   yazılır. Herhangi bir hata/kesinti durumunda shutdown kapanışı yalnız BU
 *   işlemin yaptığı değişiklikleri (yerleştirilenleri geri alır, eklenenleri
 *   kaldırır) geri alır ve geçici dizini temizler.
 * - Kilit (flock), benzersiz işlem yedeği ve tx.json işlem kaydı vardır;
 *   ROLLBACK yalnız tx.json'daki dosyaları geri yükler, eklenenleri kaldırır.
 * - PRE_PATCH kaynağı ea811e8 gerçek staging referansıdır; sonradan GitHub'a
 *   eklenen dört etkinlik HTML dosyası gerçek staging'de zaten mevcut
 *   olduğundan PRE_PATCH bunları mevcut sunucu dosyası olarak kaydeder.
 * - Bu araç bu aşamada ÇALIŞTIRILMAZ; ChatGPT son kaynak denetiminden önce
 *   sunucuda hiçbir kurulum yapılmaz.
 */

if (PHP_SAPI !== 'cli') { exit(2); }

const HMT_PROTECTED_PREFIXES = array(
    'plugins/directorist',
    'plugins/polylang',
    'plugins/hmt-holiday-planner',
    'plugins/hmt-hospitals',
    'plugins/hmt-medical-zonguldak',
    'plugins/hmt-hospital-15-demo',
    'plugins/hmt-health-zonguldak',
    'plugins/hmt-asistan-veri-koprusu',
    'plugins/hmt-asistan-sohbet',
    'plugins/hmt-zonguldak-holiday-bridge',
    'plugins/hmt-travelpayouts-drive',
    'plugins/hmt-topic-seo-center',
    'plugins/hmt-seo-source-audit',
    'plugins/hmt-central-banner',
    'plugins/hmt-banner-audit',
    'plugins/hmt-banner-planlayici',
    'plugins/hmt-footer-bridge',
    'plugins/hmt-central-map',
    'plugins/hmt-svg-map-init-guard',
    'plugins/hmt-shared-design-shell',
    'plugins/hmt-directorist-konu-senkronu',
    'plugins/hmt-directorist-photo-bridge',
    'themes/',
);
const HMT_EXPECTED_ROOT = '/home/hellomyt/public_html/hmt-test';
const HMT_EXPECTED_URL = 'https://staging.hellomyturkiye.com';
const HMT_EXPECTED_DB = 'hellomyt_hmttest';
const HMT_EXPECTED_PREFIX = 'wpjm_';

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
/** Repo yolunu staging hedefine eşler ve gezinme/sembolik bağlantı saldırılarını reddeder. */
function hmt_dep_target(string $root, string $rel): string {
    if ($rel === '' || preg_match('~[\\\\]~', $rel) || preg_match('~(^|/)\.\.(/|$)~', $rel)) {
        fwrite(STDERR, "GÜVENLİK: güvenli olmayan yol reddedildi: $rel\n");
        exit(2);
    }
    if (!preg_match('~^(plugins|mu-plugins|themes)/~', $rel)) {
        fwrite(STDERR, "GÜVENLİK: yalnız plugins/, mu-plugins/ veya themes/ önekli yollar kabul edilir: $rel\n");
        exit(2);
    }
    $dst = $root . '/wp-content/' . $rel;
    $base = realpath($root . '/wp-content');
    $real = realpath(dirname($dst));
    if ($base === false || $real === false || strpos($real, $base) !== 0) {
        fwrite(STDERR, "GÜVENLİK: hedef kök wp-content dışına çıkıyor: $rel\n");
        exit(2);
    }
    return $dst;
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
function hmt_dep_load_manifest(string $path): array {
    $man = json_decode((string) file_get_contents($path), true);
    if (!is_array($man) || !is_array($man['files'] ?? null) || ($man['algo'] ?? '') !== 'sha256') {
        fwrite(STDERR, "HATA: manifest okunamadı/geçersiz: $path\n");
        exit(2);
    }
    return $man['files'];
}
/** Gerçek staging doğrulaması: kök + wp-config + wp_options (mysqli). */
function hmt_dep_verify_staging(string $root): bool {
    $ok = true;
    $real = realpath($root);
    $checks = array('kök (kesin)' => $real === HMT_EXPECTED_ROOT, 'wp-config.php' => is_readable($root . '/wp-config.php'));
    foreach ($checks as $label => $c) { hmt_dep($c ? 'PASS' : 'FAIL', "Staging: $label"); if (!$c) { $ok = false; } }
    if (!$ok) { return false; }
    $cfg = (string) file_get_contents($root . '/wp-config.php');
    $def = function (string $name) use ($cfg): string {
        if (preg_match("~define\\s*\\(\\s*'$name'\\s*,\\s*'([^']*)'~", $cfg, $m)) { return (string) $m[1]; }
        if (preg_match('~define\\s*\\(\\s*"' . $name . '"\\s*,\\s*"([^"]*)"~', $cfg, $m)) { return (string) $m[1]; }
        if (defined($name)) { return (string) constant($name); }
        return '';
    };
    $db = $def('DB_NAME'); $user = $def('DB_USER'); $pass = $def('DB_PASSWORD'); $host = $def('DB_HOST') ?: 'localhost';
    hmt_dep($db === HMT_EXPECTED_DB ? 'PASS' : 'FAIL', 'Staging: DB_NAME (kesin)');
    if ($db !== HMT_EXPECTED_DB) { return false; }
    if (preg_match('~\$table_prefix\s*=\s*\'([^\']*)\'~', $cfg, $m)) {
        hmt_dep($m[1] === HMT_EXPECTED_PREFIX ? 'PASS' : 'FAIL', 'Staging: table_prefix (kesin)');
        if ($m[1] !== HMT_EXPECTED_PREFIX) { return false; }
    }
    if (!class_exists('mysqli')) {
        hmt_dep('FAIL', 'Staging: mysqli yok — home/siteurl/blog_public doğrulanamaz, kurulum reddedildi');
        return false;
    }
    $mysqli = @new mysqli($host, $user, $pass, $db);
    if ($mysqli->connect_error) {
        hmt_dep('FAIL', 'Staging: veritabanına bağlanılamadı — kurulum reddedildi');
        return false;
    }
    global $table_prefix;
    $prefix = ($m[1] ?? '') !== '' ? $m[1] : (isset($table_prefix) ? (string) $table_prefix : HMT_EXPECTED_PREFIX);
    $opts = array();
    $res = $mysqli->query("SELECT option_name, option_value FROM `{$prefix}options` WHERE option_name IN ('home','siteurl','blog_public')");
    if ($res) { while ($row = $res->fetch_assoc()) { $opts[$row['option_name']] = (string) $row['option_value']; } $res->close(); }
    $mysqli->close();
    $c2 = array(
        'home (kesin)' => rtrim($opts['home'] ?? '', '/') === HMT_EXPECTED_URL,
        'siteurl (kesin)' => rtrim($opts['siteurl'] ?? '', '/') === HMT_EXPECTED_URL,
        'blog_public = 0' => ($opts['blog_public'] ?? '1') === '0',
    );
    foreach ($c2 as $label => $c) { hmt_dep($c ? 'PASS' : 'FAIL', "Staging: $label"); if (!$c) { $ok = false; } }
    return $ok;
}

$mode = ''; $root = ''; $repo = ''; $files = ''; $out = ''; $backup = ''; $manifest = '';
$pre_patch = ''; $candidate = ''; $protected = '';
for ($i = 1; $i < $argc; $i++) {
    $a = (string) $argv[$i];
    if (preg_match('~^--mode=([A-Z_]+)$~', $a, $m)) { $mode = $m[1]; }
    elseif (preg_match('~^--root=(.+)$~', $a, $m)) { $root = rtrim($m[1], '/'); }
    elseif (preg_match('~^--repo=(.+)$~', $a, $m)) { $repo = rtrim($m[1], '/'); }
    elseif (preg_match('~^--files=(.+)$~', $a, $m)) { $files = $m[1]; }
    elseif (preg_match('~^--out=(.+)$~', $a, $m)) { $out = $m[1]; }
    elseif (preg_match('~^--backup=(.+)$~', $a, $m)) { $backup = rtrim($m[1], '/'); }
    elseif (preg_match('~^--manifest=(.+)$~', $a, $m)) { $manifest = $m[1]; }
    elseif (preg_match('~^--pre-patch=(.+)$~', $a, $m)) { $pre_patch = $m[1]; }
    elseif (preg_match('~^--candidate=(.+)$~', $a, $m)) { $candidate = $m[1]; }
    elseif (preg_match('~^--protected=(.+)$~', $a, $m)) { $protected = $m[1]; }
}
if ($mode === '' || $root === '') { fwrite(STDERR, "HATA: --mode ve --root zorunludur.\n"); exit(2); }

switch ($mode) {
    case 'PRE_PATCH':
        if ($files === '' || $out === '') { fwrite(STDERR, "HATA: PRE_PATCH için --files ve --out zorunludur.\n"); exit(2); }
        if (!hmt_dep_verify_staging($root)) { hmt_dep('FAIL', 'PRE_PATCH: staging doğrulaması başarısız — manifest üretilmedi.'); exit(1); }
        $map = array();
        foreach (hmt_dep_files($files) as $rel) {
            $path = hmt_dep_target($root, $rel);
            $map[$rel] = is_readable($path) && !is_link($path) ? hash_file('sha256', $path) : null;
        }
        file_put_contents($out, hmt_dep_manifest($map));
        hmt_dep('PASS', "PRE_PATCH manifesti yazıldı: $out (" . count($map) . " dosya; staging'de var olanlar dahil)");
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

    case 'PROTECTED':
        if ($out === '') { fwrite(STDERR, "HATA: PROTECTED için --out zorunludur.\n"); exit(2); }
        if (!hmt_dep_verify_staging($root)) { hmt_dep('FAIL', 'PROTECTED: staging doğrulaması başarısız.'); exit(1); }
        $map = array();
        $wp_content = $root . '/wp-content';
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($wp_content, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (!$f->isFile() || $f->isLink()) { continue; }
            $path = (string) $f->getPathname();
            $rel = ltrim(substr($path, strlen($wp_content) + 1), '/');
            foreach (HMT_PROTECTED_PREFIXES as $p) {
                if (strpos($rel, $p) === 0) { $map[$rel] = hash_file('sha256', $path); break; }
            }
        }
        ksort($map);
        file_put_contents($out, hmt_dep_manifest($map));
        hmt_dep('PASS', "PROTECTED manifesti yazıldı: $out (" . count($map) . " korunur dosya)");
        break;

    case 'INSTALL':
        if ($repo === '' || $files === '' || $backup === '' || $pre_patch === '' || $candidate === '' || $protected === '') {
            fwrite(STDERR, "HATA: INSTALL için --repo, --files, --backup, --pre-patch, --candidate ve --protected zorunludur.\n");
            exit(2);
        }
        if (!hmt_dep_verify_staging($root)) { hmt_dep('FAIL', 'INSTALL: staging doğrulaması başarısız — kurulum BAŞLAMADI.'); exit(1); }

        $list = hmt_dep_files($files);
        $pre_files = hmt_dep_load_manifest($pre_patch);
        $cand_files = hmt_dep_load_manifest($candidate);
        $prot_files = hmt_dep_load_manifest($protected);

        /* Ön koşul 1: sunucu PRE_PATCH ile birebir (sürüklenme yok).
         * manifest değeri null = referans anında dosya YOKTU; array_key_exists
         * ile 'kayıt yok' ile 'null kaydı' ayrıştırılır. */
        $drift = 0;
        foreach ($list as $rel) {
            $path = hmt_dep_target($root, $rel);
            $has_ref = array_key_exists($rel, $pre_files);
            if (is_readable($path)) {
                $want = $has_ref ? $pre_files[$rel] : false;
                if (!is_string($want) || hash_file('sha256', $path) !== $want) {
                    hmt_dep('FAIL', "PRE_PATCH sapması: $rel — kurulum başlamaz"); $drift++;
                }
            } elseif ($has_ref && $pre_files[$rel] !== null) {
                hmt_dep('FAIL', "PRE_PATCH'te var olan dosya sunucuda kayıp: $rel — kurulum başlamaz"); $drift++;
            }
        }
        /* Ön koşul 2: repo CANDIDATE ile birebir. */
        foreach ($list as $rel) {
            $sha = is_readable($repo . '/' . $rel) ? hash_file('sha256', $repo . '/' . $rel) : null;
            if ($sha === null || ($cand_files[$rel] ?? '') !== $sha) { hmt_dep('FAIL', "CANDIDATE sapması: $rel — kurulum başlamaz"); $drift++; }
        }
        /* Ön koşul 3: korunan dosyalar PROTECTED manifestiyle birebir. */
        foreach ($prot_files as $rel => $want) {
            $path = $root . '/wp-content/' . $rel;
            if (!is_readable($path) || is_link($path) || hash_file('sha256', $path) !== $want) {
                hmt_dep('FAIL', "KORUNAN dosya değişmiş: $rel — kurulum başlamaz"); $drift++;
            }
        }
        if ($drift > 0) { hmt_dep('FAIL', "INSTALL iptal: $drift ön koşul hatası. Hiçbir dosyaya dokunulmadı."); exit(1); }

        /* Ön koşul 4: her aday .php gerçek PHP CLI ile lint edilir. */
        foreach ($list as $rel) {
            if (strtolower(pathinfo($rel, PATHINFO_EXTENSION)) !== 'php') { continue; }
            $src = $repo . '/' . $rel;
            $cmd = escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($src) . ' 2>&1';
            $lint = shell_exec($cmd);
            if (strpos((string) $lint, 'No syntax errors') === false) {
                hmt_dep('FAIL', "PHP lint başarısız: $rel — kurulum BAŞLAMADI: " . trim((string) $lint));
                exit(1);
            }
            hmt_dep('PASS', "PHP lint: $rel (PHP " . PHP_VERSION . ")");
        }

        /* Faz A: tüm adaylar işlem dizinine kopyalanır ve doğrulanır. */
        $tx_id = gmdate('Ymd-His') . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
        $tx_dir = $root . '/.hmt-deploy-' . $tx_id;
        if (!is_dir($tx_dir) && !@mkdir($tx_dir, 0755, true)) { hmt_dep('FAIL', "İşlem dizini açılamadı: $tx_dir"); exit(1); }
        $stage = array();
        $fatal = false;
        foreach ($list as $rel) {
            $src = $repo . '/' . $rel;
            $sha = hash_file('sha256', $src);
            $tmp = $tx_dir . '/' . str_replace('/', '__', $rel);
            if (!@copy($src, $tmp) || !is_file($tmp) || hash_file('sha256', $tmp) !== $sha) {
                @unlink($tmp);
                hmt_dep('FAIL', "Faz A: aday kopyalanamadı/doğrulanamadı: $rel — kurulum iptal");
                $fatal = true;
                break;
            }
            $stage[] = array('rel' => $rel, 'sha' => $sha, 'tmp' => $tmp);
        }
        if ($fatal) {
            foreach ($stage as $s) { @unlink($s['tmp']); }
            @rmdir($tx_dir);
            exit(1);
        }
        hmt_dep('PASS', 'Faz A: ' . count($stage) . ' aday geçici dizine kopyalandı ve SHA-256 doğrulandı (hedefe dokunulmadı)');

        /* ORTAK SABİT kilit: bütün kurulum ve rollback işlemleri aynı kilidi kullanır. */
        $lock_path = $root . '/.hmt-deploy.lock';
        $lock = fopen($lock_path, 'w');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) { hmt_dep('FAIL', "Kurulum kilidi alınamadı: $lock_path — başka bir işlem sürüyor olabilir."); exit(1); }
        $bdir = rtrim($backup, '/') . '/' . $tx_id;
        if (!is_dir($bdir) && !@mkdir($bdir, 0755, true)) { hmt_dep('FAIL', "Yedek dizini açılamadı: $bdir"); flock($lock, LOCK_UN); fclose($lock); @rmdir($tx_dir); exit(1); }
        $tx_file = $bdir . '/tx.json';
        $tx = array('tx_id' => $tx_id, 'started' => gmdate('c'), 'root' => $root, 'committed' => false, 'operations' => array());
        file_put_contents($tx_file, json_encode($tx, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $rolled_back = false;
        $tx_failures = 0;
        /* Başarısız geri yükleme halinde işlem kaydı ve yedekler SİLİNMEZ —
         * manuel kurtarma için korunur; yalnız geçici sahne temizlenir. */
        $rollback_all = function () use (&$tx, $tx_file, $tx_dir, &$rolled_back, &$tx_failures) {
            if ($rolled_back) { return; }
            $rolled_back = true;
            foreach (array_reverse($tx['operations']) as $op) {
                if ($op['action'] === 'replaced' && is_readable($op['backup'])) {
                    $tmp = $op['dst'] . '.hmt-rb-' . getmypid();
                    $ok = @copy($op['backup'], $tmp) && @rename($tmp, $op['dst']);
                    if ($ok && isset($op['sha_old'])) { $ok = hash_file('sha256', $op['dst']) === $op['sha_old']; }
                    if ($ok && !empty($op['perms_old'])) { @chmod($op['dst'], (int) $op['perms_old']); }
                    if (!$ok) { $tx_failures++; }
                } elseif ($op['action'] === 'added') {
                    if (!@unlink($op['dst']) && is_file($op['dst'])) { $tx_failures++; }
                }
            }
            $tx['rolled_back'] = true;
            $tx['rollback_failures'] = $tx_failures;
            file_put_contents($tx_file, json_encode($tx, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            foreach (glob($tx_dir . '/*') ?: array() as $f) { @unlink((string) $f); }
            @rmdir($tx_dir);
        };
        register_shutdown_function(function () use (&$tx, $tx_file, $rollback_all) {
            if (!$tx['committed']) { $rollback_all(); }
        });

        /* Faz B: yalnız rename() ile yerleştirme; her adım tx.json'a yazılır. */
        foreach ($stage as $s) {
            $rel = $s['rel'];
            $dst = hmt_dep_target($root, $rel);
            $dir = dirname($dst);
            if (!is_dir($dir) && !@mkdir($dir, 0755, true)) { hmt_dep('FAIL', "Hedef dizin açılamadı: $rel — işlem geri alınıyor"); $rollback_all(); exit(1); }
            $existed = is_file($dst) && !is_link($dst);
            if ($existed) {
                /* ÖNCE doğrulanmış yedek KOPYASI, SONRA atomik rename — hedef
                 * asla boşluk/kaldırılmış durumda kalmaz. */
                $bpath = $bdir . '/' . $rel;
                $bfile_dir = dirname($bpath);
                if (!is_dir($bfile_dir) && !@mkdir($bfile_dir, 0755, true)) { hmt_dep('FAIL', "Yedek alt dizini açılamadı: $rel"); $rollback_all(); exit(1); }
                $sha_old = hash_file('sha256', $dst);
                $perms_old = fileperms($dst);
                if (!@copy($dst, $bpath) || hash_file('sha256', $bpath) !== $sha_old) {
                    hmt_dep('FAIL', "Yedek kopyası doğrulanamadı: $rel — işlem geri alınıyor (hedefe dokunulmadı)");
                    $rollback_all();
                    exit(1);
                }
                if (!@rename($s['tmp'], $dst)) {
                    hmt_dep('FAIL', "Atomik yerleştirme başarısız (hedef değişmedi): $rel — işlem geri alınıyor");
                    $rollback_all();
                    exit(1);
                }
                $tx['operations'][] = array('action' => 'replaced', 'rel' => $rel, 'dst' => $dst, 'backup' => $bpath, 'sha_old' => $sha_old, 'sha_new' => $s['sha'], 'perms_old' => $perms_old === false ? null : substr(sprintf('%o', $perms_old), -4));
                if (hash_file('sha256', $dst) !== $s['sha']) {
                    hmt_dep('FAIL', "Kurulum sonrası hash doğrulaması: $rel — işlem geri alınıyor");
                    $rollback_all();
                    exit(1);
                }
                if ($perms_old !== false) { @chmod($dst, $perms_old); }
            } else {
                if (!@rename($s['tmp'], $dst)) { hmt_dep('FAIL', "Yeni dosya yerleştirilemedi: $rel — işlem geri alınıyor"); $rollback_all(); exit(1); }
                $tx['operations'][] = array('action' => 'added', 'rel' => $rel, 'dst' => $dst, 'sha_new' => $s['sha'], 'perms' => substr(sprintf('%o', fileperms($dst)), -4));
                if (hash_file('sha256', $dst) !== $s['sha']) {
                    hmt_dep('FAIL', "Kurulum sonrası hash doğrulaması: $rel — işlem geri alınıyor");
                    $rollback_all();
                    exit(1);
                }
                @chmod($dst, 0644);
            }
            file_put_contents($tx_file, json_encode($tx, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            hmt_dep('PASS', "Kuruldu: $rel (sha256={$s['sha']}, hash+izin doğrulandı, " . ($existed ? 'doğrulanmış yedek' : 'yeni dosya') . ')');
        }

        $tx['committed'] = true;
        $tx['finished'] = gmdate('c');
        file_put_contents($tx_file, json_encode($tx, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        foreach (glob($tx_dir . '/*') ?: array() as $f) { @unlink((string) $f); }
        @rmdir($tx_dir);
        flock($lock, LOCK_UN);
        fclose($lock);
        hmt_dep('PASS', "INSTALL tamamlandı: işlem $tx_id; geri dönüş için --mode=ROLLBACK --backup=$bdir");
        break;

    case 'ROLLBACK':
        if ($backup === '') { fwrite(STDERR, "HATA: ROLLBACK için --backup zorunludur (işlem yedeği: yedek/<tx_id>).\n"); exit(2); }
        if (!hmt_dep_verify_staging($root)) { hmt_dep('FAIL', 'ROLLBACK: staging doğrulaması başarısız.'); exit(1); }
        $tx = json_decode((string) file_get_contents(rtrim($backup, '/') . '/tx.json'), true);
        if (!is_array($tx) || !is_array($tx['operations'] ?? null)) { fwrite(STDERR, "HATA: tx.json okunamadı: $backup\n"); exit(2); }
        $lock_path = $root . '/.hmt-deploy.lock';
        $lock = fopen($lock_path, 'w');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) { hmt_dep('FAIL', "İşlem kilidi alınamadı: $lock_path — başka bir işlem sürüyor olabilir."); exit(1); }
        $rb_failures = 0;
        if (!empty($tx['committed']) && empty($tx['rolled_back'])) {
            foreach (array_reverse($tx['operations']) as $op) {
                $rel = (string) $op['rel'];
                if (hmt_dep_protected($rel)) { hmt_dep('FAIL', "Korunan yol işlem kaydında: $rel — geri yüklenmedi"); $rb_failures++; continue; }
                $dst = hmt_dep_target($root, $rel);
                if ($op['action'] === 'replaced' && is_readable((string) $op['backup'])) {
                    $tmp = $dst . '.hmt-rb-' . getmypid();
                    $okrb = @copy((string) $op['backup'], $tmp) && @rename($tmp, $dst);
                    if ($okrb && isset($op['sha_old'])) { $okrb = hash_file('sha256', $dst) === $op['sha_old']; }
                    if ($okrb && !empty($op['perms_old'])) { @chmod($dst, octdec((string) $op['perms_old'])); }
                    if (!$okrb) { $rb_failures++; }
                    hmt_dep($okrb ? 'PASS' : 'FAIL', "Geri yüklendi (hash+izin doğrulamalı): $rel");
                } elseif ($op['action'] === 'added') {
                    $okrm = is_file($dst) && @unlink($dst);
                    if (!$okrm) { $rb_failures++; }
                    hmt_dep($okrm ? 'PASS' : 'FAIL', "Kurulumda eklenen dosya kaldırıldı: $rel");
                }
            }
            if ($rb_failures === 0) {
                $tx['rolled_back'] = true;
                file_put_contents(rtrim($backup, '/') . '/tx.json', json_encode($tx, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            } else {
                /* Başarısız geri yükleme: tx.json ve yedekler SİLİNMEZ. */
                hmt_dep('FAIL', "$rb_failures geri yükleme başarısız — tx.json ve yedekler manuel kurtarma için korundu: $backup");
            }
            if ($pre_patch !== '') {
                $pre_files = hmt_dep_load_manifest($pre_patch);
                foreach (array_reverse($tx['operations']) as $op) {
                    $rel = (string) $op['rel'];
                    $want = $pre_files[$rel] ?? null;
                    if ($want === null) { continue; }
                    $sha = hash_file('sha256', hmt_dep_target($root, $rel));
                    hmt_dep($sha === $want ? 'PASS' : 'FAIL', "PRE_PATCH karşılaştırması: $rel");
                }
            }
        } else {
            hmt_dep('NOT RUN', 'Bu işlem zaten geri alınmış veya tamamlanmamış: ' . (string) ($tx['tx_id'] ?? '?'));
        }
        flock($lock, LOCK_UN);
        fclose($lock);
        break;

    case 'VERIFY':
        if ($files === '' || $manifest === '') { fwrite(STDERR, "HATA: VERIFY için --files ve --manifest zorunludur.\n"); exit(2); }
        if (!hmt_dep_verify_staging($root)) { hmt_dep('FAIL', 'VERIFY: staging doğrulaması başarısız.'); exit(1); }
        $man = hmt_dep_load_manifest($manifest);
        foreach (hmt_dep_files($files) as $rel) {
            $path = hmt_dep_target($root, $rel);
            $want = $man[$rel] ?? false;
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
