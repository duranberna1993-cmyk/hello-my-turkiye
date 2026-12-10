<?php
/**
 * HMT Registry kalıcı slot kimliği migrasyon aracı (staging, PHP CLI).
 *
 * Kullanım (sunucuda WP-CLI yoktur):
 *   /opt/cpanel/ea-php83/root/usr/bin/php hmt-registry-slot-migration.php \
 *     --wp-load=/home/hellomyt/public_html/hmt-test/wp-load.php \
 *     [--map=/yol/slot-ids.json] [--write] [--city=slug] [--topic=slug]
 *
 * Güvenlik modeli:
 * - Varsayılan mod SALT OKUNUR KURUDUR (dry-run): yalnız rapor üretir.
 * - Yazma yalnız --write ile ve staging doğrulaması geçilirse çalışır:
 *   ABSPATH birebir /home/hellomyt/public_html/hmt-test,
 *   home/siteurl birebir https://staging.hellomyturkiye.com,
 *   DB_NAME=hellomyt_hmttest, prefix=wpjm_, blog_public=0.
 * - Kalıcı kimlikler ARAC ÜRETMEZ; yalnız --map dosyasındaki kesin
 *   (city,topic,lang,section,attachment) eşleşmeleri uygulanır. Tek slot bile
 *   eşleşmezse o kayda hiç yazılmaz (kısmi taşıma yoktur).
 * - image_ids dizisi hiç değiştirilmez; yalnız paralel image_slots eklenir.
 * - Eski kayıtlar (image_slots yok) dokunulmadan desteklenir.
 * - Çalıştırılmayan her adım NOT RUN olarak bildirilir; exit kodu tam sayıdır.
 */

if (PHP_SAPI !== 'cli') { exit(2); }

$FAIL = 0; $WARN = 0; $PASS = 0; $NOTRUN = 0;
function hmt_mig(string $status, string $msg): void {
    global $FAIL, $WARN, $PASS, $NOTRUN;
    if ($status === 'FAIL') { $FAIL++; }
    elseif ($status === 'WARN') { $WARN++; }
    elseif ($status === 'PASS') { $PASS++; }
    else { $NOTRUN++; }
    echo "[$status] $msg\n";
}

$wp_load = null; $map_file = null; $write = false; $only_city = null; $only_topic = null;
for ($i = 1; $i < $argc; $i++) {
    $a = (string) $argv[$i];
    if (preg_match('~^--wp-load=(.+)$~', $a, $m)) { $wp_load = $m[1]; }
    elseif (preg_match('~^--map=(.+)$~', $a, $m)) { $map_file = $m[1]; }
    elseif (preg_match('~^--city=([a-z0-9-]+)$~', $a, $m)) { $only_city = $m[1]; }
    elseif (preg_match('~^--topic=([a-z0-9_]+)$~', $a, $m)) { $only_topic = $m[1]; }
    elseif ($a === '--write') { $write = true; }
}
if ($wp_load === null || !is_readable($wp_load)) {
    fwrite(STDERR, "HATA: wp-load.php bulunamadı. --wp-load=/yol/wp-load.php ile belirtin.\n");
    exit(2);
}
require $wp_load;
if (!defined('ABSPATH')) { fwrite(STDERR, "HATA: WordPress yüklenemedi.\n"); exit(2); }

echo "== HMT Registry Slot Kimliği Migrasyonu ==\n";
echo "Mod: " . ($write ? "YAZMA (--write)" : "SALT OKUNUR (dry-run)") . "\n";

/* ---- Staging kapısı (kesin eşleşme) ---- */
global $wpdb;
$expected_root = '/home/hellomyt/public_html/hmt-test';
$expected_url = 'https://staging.hellomyturkiye.com';
$home = rtrim((string) get_option('home'), '/');
$siteurl = rtrim((string) get_option('siteurl'), '/');
$checks = array(
    'ABSPATH kökü' => rtrim(ABSPATH, '/') === $expected_root,
    'home' => $home === $expected_url,
    'siteurl' => $siteurl === $expected_url,
    'DB_NAME' => defined('DB_NAME') && DB_NAME === 'hellomyt_hmttest',
    'table_prefix' => $wpdb->prefix === 'wpjm_',
    'blog_public' => (string) get_option('blog_public') === '0',
);
$staging_ok = true;
foreach ($checks as $label => $ok) {
    hmt_mig($ok ? 'PASS' : 'FAIL', "Staging: $label");
    if (!$ok) { $staging_ok = false; }
}
if (!$staging_ok) {
    hmt_mig('FAIL', 'Staging doğrulaması başarısız: migrasyon çalıştırılmadı.');
    exit(1);
}

$map = array();
if ($map_file !== null) {
    if (!is_readable($map_file)) {
        hmt_mig('FAIL', "Harita dosyası okunamadı: $map_file");
        exit(1);
    }
    $decoded = json_decode((string) file_get_contents($map_file), true);
    if (!is_array($decoded)) {
        hmt_mig('FAIL', 'Harita dosyası geçerli JSON değil.');
        exit(1);
    }
    $map = $decoded;
    hmt_mig('PASS', 'Kimlik haritası yüklü: ' . count($map) . ' bölüm girdisi');
} else {
    hmt_mig('NOT RUN', 'Kimlik haritası verilmedi (--map=...): yalnız durum raporu üretilir');
}

/* ---- Tarama ---- */
global $wpdb;
$rows = $wpdb->get_results("SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'hmt_registry_content_%'", ARRAY_A);
if (!is_array($rows) || !$rows) {
    hmt_mig('NOT RUN', 'Veritabanında hmt_registry_content_* option bulunamadı');
    exit($FAIL > 0 ? 1 : 0);
}
$scanned = 0; $with_slots = 0; $legacy = 0; $misaligned = 0; $candidates = 0; $migrated = 0; $skipped = 0;
foreach ($rows as $row) {
    if (!preg_match('~^hmt_registry_content_([a-z0-9-]+)_([a-z0-9_]+)_(tr|en)$~', (string) $row['option_name'], $m)) { continue; }
    list(, $city, $topic, $lang) = $m;
    if ($only_city !== null && $city !== $only_city) { continue; }
    if ($only_topic !== null && $topic !== $only_topic) { continue; }
    $records = json_decode((string) $row['option_value'], true);
    if (!is_array($records)) { hmt_mig('WARN', "$city/$topic/$lang: option içerği dizi değil"); continue; }
    $changed = false;
    foreach ($records as $idx => $record) {
        if (!is_array($record)) { continue; }
        $section = sanitize_key((string) ($record['section'] ?? ''));
        if ($section === '') { continue; }
        $scanned++;
        $ids = array_values((array) ($record['image_ids'] ?? array()));
        $slots = array_values((array) ($record['image_slots'] ?? array()));
        if ($slots && count($slots) !== count($ids)) {
            $misaligned++;
            hmt_mig('WARN', "$city/$topic/$lang '$section': image_slots/image_ids uzunlukları farklı (" . count($slots) . '/' . count($ids) . ") — hizalama düzeltilene kadar pozisyonel fallback kullanılır");
            continue;
        }
        if ($slots) { $with_slots++; continue; }
        $legacy++;
        $key = "$city/$topic/$lang/$section";
        if (!$map) { continue; }
        $want = (array) ($map[$key] ?? array());
        if (!$want) { continue; }
        if (count($want) !== count($ids)) {
            $skipped++;
            hmt_mig('WARN', "$key: harita " . count($want) . " slot içeriyor, kayıt " . count($ids) . " — kesin eşleşme yok, yazılmadı");
            continue;
        }
        $ok = true; $new_slots = array();
        foreach ($want as $i => $entry) {
            $att = absint(is_array($entry) ? ($entry['attachment'] ?? 0) : 0);
            $id = sanitize_key((string) (is_array($entry) ? ($entry['id'] ?? '') : ''));
            if ($id === '' || $att < 1 || $att !== absint($ids[$i] ?? 0)) { $ok = false; break; }
            $new_slots[] = array('id' => $id, 'attachment' => $att);
        }
        if (!$ok) {
            $skipped++;
            hmt_mig('WARN', "$key: attachment kesin eşleşmesi yok — yazılmadı");
            continue;
        }
        $candidates++;
        if ($write) {
            $records[$idx]['image_slots'] = $new_slots;
            $changed = true;
            $migrated++;
            hmt_mig('PASS', "$key: image_slots eklendi (" . implode(', ', array_column($new_slots, 'id')) . ")");
        } else {
            hmt_mig('NOT RUN', "$key: eşleşme var; --write olmadan yazılmadı");
        }
    }
    if ($changed) { update_option((string) $row['option_name'], $records, false); }
}
hmt_mig('PASS', "Tarama: $scanned kayıt | kimlikli: $with_slots | eski: $legacy | hizasız: $misaligned | eşleşen: $candidates | yazılan: $migrated | atlanan: $skipped");
if (!$write) {
    hmt_mig('NOT RUN', 'Yazma adımı: --write verilmedi (dry-run). Hiçbir option değişmedi.');
}
exit($FAIL > 0 ? 1 : 0);
