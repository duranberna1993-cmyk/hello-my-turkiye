<?php
/**
 * HMT Merkezî Görsel Kabul Aracı (staging, PHP CLI).
 *
 * Çalıştırma (sunucuda WP-CLI yoktur):
 *   /opt/cpanel/ea-php83/root/usr/bin/php hmt-acceptance-audit.php \
 *       [--wp-load=/home/USER/public_html/wp-load.php] [--city=slug] [--topic=slug]
 *
 * Salt okunur denetler; tek istisna "kaydet→geri al" turudur: test option
 * değeri yazılır, ölçülür ve eski değeriyle birebir geri yazılır.
 * Çıktı: satır satır PASS/FAIL/WARN kanıtı. Exit code: FAIL varsa 1.
 */

if (PHP_SAPI !== 'cli') { exit("Yalnızca PHP CLI.\n"); }

$wp_load = null;
$only_city = null;
$only_topic = null;
for ($i = 1; $i < $argc; $i++) {
    $a = (string) $argv[$i];
    if (preg_match('~^--wp-load=(.+)$~', $a, $m)) { $wp_load = $m[1]; }
    elseif (preg_match('~^--city=([a-z0-9-]+)$~', $a, $m)) { $only_city = $m[1]; }
    elseif (preg_match('~^--topic=([a-z0-9_]+)$~', $a, $m)) { $only_topic = $m[1]; }
}

if ($wp_load === null) {
    $dir = __DIR__;
    for ($i = 0; $i < 6; $i++) {
        if (file_exists($dir . '/wp-load.php')) { $wp_load = $dir . '/wp-load.php'; break; }
        $parent = dirname($dir);
        if ($parent === $dir) { break; }
        $dir = $parent;
    }
}
if ($wp_load === null || !is_readable($wp_load)) {
    exit("HATA: wp-load.php bulunamadı. --wp-load=/yol/wp-load.php ile belirtin.\n");
}
require $wp_load;
if (!defined('ABSPATH')) { exit("HATA: WordPress yüklenemedi.\n"); }

$fail = 0;
$warn = 0;
function hmt_acc(string $status, string $msg): void {
    global $fail, $warn;
    if ($status === 'FAIL') { $fail++; }
    if ($status === 'WARN') { $warn++; }
    echo "[$status] $msg\n";
}
function hmt_acc_fragile(string $key): bool {
    return (bool) preg_match('~(^|-)item-\d+$|hmtshop-chapter-\d+$|gallery--album--\d+$~', $key);
}

echo "== HMT Merkezî Görsel Kabul Denetimi ==\n";
echo "wp-load: $wp_load\n";
echo "WordPress: " . get_bloginfo('version') . " | PHP: " . PHP_VERSION . "\n\n";

/* 1. Ortam ve sözleşme varlığı */
$env_ok = true;
foreach (array(
    'hmt_editorial_image_src filter'   => has_filter('hmt_editorial_image_src') !== false,
    'hmt_editorial_image_id filter'    => has_filter('hmt_editorial_image_id') !== false,
    'hmt_integrated_topic_hero_image_id filter' => has_filter('hmt_integrated_topic_hero_image_id') !== false,
    'HMT_IP_Motion_City class'         => class_exists('HMT_IP_Motion_City'),
    'hmt_dc_cm_slots function'         => function_exists('hmt_dc_cm_slots'),
    'hmt_dc_cm_records function'       => function_exists('hmt_dc_cm_records'),
) as $label => $ok) {
    hmt_acc($ok ? 'PASS' : 'FAIL', "Ortam: $label");
    if (!$ok) { $env_ok = false; }
}
if (!$env_ok) { exit(1); }

/* 2. Panel ↔ renderer parite ve kalıcı kimlik */
$consumer_map = array(
    'gallery'       => 'HMT_IP_Motion_City::gallery() (motion-city.php) → hmt_editorial_image_src',
    'registryimg'   => 'HMT_Registry_Topic_View::verified_records + hmt_registry_verified_records + Topic_Chapters render',
    'registrybanner'=> 'HMT_Registry_Topic_View::render banner (class-hmt-topic-view.php)',
    'educ'          => 'hmt-zonguldak-egitim-editorial.php → hmt_editorial_image_src',
    'cover'         => 'hmt_integrated_topic_hero_image_id zinciri (Design Center + places/beaches/history sağlayıcıları)',
);
$cities = hmt_dc_cm_cities();
if ($only_city !== null) { $cities = isset($cities[$only_city]) ? array($only_city => $cities[$only_city]) : array(); }
$topics = hmt_dc_cm_topics();
if ($only_topic !== null) { $topics = isset($topics[$only_topic]) ? array($only_topic => $topics[$only_topic]) : array(); }

$city_ids = array();
$total_slots = 0;
foreach ($cities as $city => $city_label) {
    foreach ($topics as $topic => $topic_label) {
        $slots = hmt_dc_cm_slots($city, $topic);
        foreach ((array) ($slots['images'] ?? array()) as $slot) {
            $total_slots++;
            $key = (string) $slot['key'];
            $kind = strtok($key, '--') ?: '';
            if (hmt_acc_fragile($key)) {
                hmt_acc('WARN', "$city/$topic slot '$key': sıra/başlık tabanlı geçici kimlik (kalıcı veri kimliği eklenmeli)");
            } else {
                hmt_acc('PASS', "$city/$topic slot '$key': kalıcı kimlik");
            }
            if (isset($consumer_map[$kind])) {
                hmt_acc('PASS', "$city/$topic slot '$key': renderer tüketici → " . $consumer_map[$kind]);
            } else {
                hmt_acc('FAIL', "$city/$topic slot '$key': bilinen renderer tüketici yok (kind=$kind)");
            }
            $oid = (int) ($slot['override_id'] ?? 0);
            if ($oid > 0) {
                $valid = wp_attachment_is_image($oid);
                hmt_acc($valid ? 'PASS' : 'FAIL', "$city/$topic slot '$key': override #$oid " . ($valid ? 'geçerli medya' : 'geçersiz/eksik medya'));
                $city_ids[$city][$oid] = true;
            }
        }
    }
}
hmt_acc('PASS', "Toplam taranan slot: $total_slots (" . count($cities) . " şehir × " . count($topics) . " sayfa)");

/* 3. Şehirler arası izolasyon */
foreach ($city_ids as $city => $ids) {
    foreach ($city_ids as $other => $oids) {
        if ($other === $city) { continue; }
        foreach (array_intersect_key($ids, $oids) as $shared_id => $v) {
            hmt_acc('WARN', "İzolasyon: medya #$shared_id hem $city hem $other slotlarında seçilmiş (aynı fotoğraf iki şehirde)");
        }
    }
}

/* 4. Kapak sözleşmesi: TR/EN ortak medya kimliği */
$check_topics = array_keys($topics);
foreach (array_slice($cities, 0, 3, true) as $city => $label) {
    foreach ($check_topics as $topic) {
        $tr = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, $topic, 'tr');
        $en = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, $topic, 'en');
        if ($tr > 0 || $en > 0) {
            hmt_acc($tr === $en ? 'PASS' : 'FAIL', "$city/$topic kapak: TR=#$tr EN=#$en " . ($tr === $en ? '(ortak medya kaydı)' : '(DİL BAŞINA FARKLI — sözleşme ihlali)'));
        } else {
            hmt_acc('PASS', "$city/$topic kapak: override yok, onaylı varsayılan tasarım kullanılıyor");
        }
    }
}

/* 5. Kaydet → oku → geri al turu (gerçek option üzerinde, kalıcı iz bırakmadan) */
$test_city = $only_city !== null ? $only_city : array_key_first($cities);
$test_topic = 'home';
$provider = hmt_dc_cm_section_provider($test_city, $test_topic);
$provider = $provider !== '' ? $provider : 'registry_content';
$probe_key = null;
foreach (hmt_dc_cm_records($test_city, $test_topic, $provider) as $r) {
    if (!empty($r['key'])) { $probe_key = (string) $r['key']; break; }
}
if ($probe_key !== null) {
    $old = hmt_dc_cm_section_store_value($provider, $test_city, $test_topic, $probe_key);
    hmt_dc_cm_section_store_set($provider, $test_city, $test_topic, $probe_key, 987654);
    $written = hmt_dc_cm_section_store_value($provider, $test_city, $test_topic, $probe_key);
    hmt_dc_cm_section_store_set($provider, $test_city, $test_topic, $probe_key, $old);
    $restored = hmt_dc_cm_section_store_value($provider, $test_city, $test_topic, $probe_key);
    hmt_acc($written === 987654 ? 'PASS' : 'FAIL', "Kaydet turu: $test_city/$test_topic '$probe_key' yazma=" . var_export($written === 987654, true));
    hmt_acc($restored === $old ? 'PASS' : 'FAIL', "Geri alma turu: değer $old → $restored " . ($restored === $old ? '(birebir geri alındı)' : '(GERİ ALINAMADI)'));
} else {
    hmt_acc('WARN', "Kaydet/geri al turu: $test_city/$test_topic için panel kaydı bulunamadı (atlandı)");
}

/* 6. Varsayılan galeri paritesi: panel sağlayıcısı ile renderer kaynağı aynı fonksiyon */
if (class_exists('HMT_IP_Motion_City') && is_callable(array('HMT_IP_Motion_City', 'gallery_defaults'))) {
    foreach (array_slice($cities, 0, 3, true) as $city => $label) {
        $defaults = HMT_IP_Motion_City::gallery_defaults(array(), $city, 'tr');
        $panel = hmt_dc_cm_records($city, 'home', 'home_gallery');
        $panel_keys = array_map('strval', array_column($panel, 'key'));
        $default_keys = array();
        foreach ($defaults as $slot) {
            $default_keys[] = function_exists('hmt_dc_cm_editorial_key') ? hmt_dc_cm_editorial_key(hmt_dc_cm_ctx_gallery($city, (string) $slot['identity'])) : '';
        }
        $missing = array_diff(array_filter($default_keys), $panel_keys);
        hmt_acc($missing ? 'FAIL' : 'PASS', "Galeri paritesi $city: renderer varsayılanları panelde " . ($missing ? 'EKSİK: ' . implode(',', $missing) : 'birebir mevcut (' . count($default_keys) . ' slot)'));
    }
}

echo "\n== Özet ==\n";
echo "FAIL: $fail | WARN: $warn\n";
exit($fail > 0 ? 1 : 0);
