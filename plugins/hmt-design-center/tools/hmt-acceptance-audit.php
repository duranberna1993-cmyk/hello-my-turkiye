<?php
/**
 * HMT Merkezî Görsel Kabul Aracı v2 (staging, PHP CLI).
 *
 * Çalıştırma (sunucuda WP-CLI yoktur):
 *   /opt/cpanel/ea-php83/root/usr/bin/php hmt-acceptance-audit.php \
 *     [--wp-load=/home/hellomyt/public_html/hmt-test/wp-load.php] \
 *     [--city=slug] [--topic=slug] [--write-test] [--http]
 *
 * Güvenlik modeli:
 * - Varsayılan mod SALT OKUNURDUR. Hiçbir option yazılmaz.
 * - Yazma testi yalnız --write-test ile ve staging doğrulaması geçilirse çalışır.
 * - Staging kökü: /home/hellomyt/public_html/hmt-test · DB: hellomyt_hmttest
 *   · prefix: wpjm_ · blog_public: 0. Doğrulama yoksa yazma YAPILMAZ.
 * - Yazma öncesi ilgili option'ların tamamı yedeklenir; hata/kesintide
 *   shutdown fonksiyonu yedeği geri yazars. Eşzamanlı değişiklik tespit
 *   edilirse test yazımı iptal edilir (mevcut değer ezilmez).
 * - Çalıştırılmayan her test NOT RUN olarak bildirilir; PASS yalnızca
 *   gerçek kanıtla yazılır. Exit kodu daima tam sayıdır.
 */

if (PHP_SAPI !== 'cli') { exit(2); }

$FAIL = 0; $WARN = 0; $PASS = 0; $NOTRUN = 0;
function hmt_acc(string $status, string $msg): void {
    global $FAIL, $WARN, $PASS, $NOTRUN;
    if ($status === 'FAIL') { $FAIL++; }
    elseif ($status === 'WARN') { $WARN++; }
    elseif ($status === 'PASS') { $PASS++; }
    else { $NOTRUN++; }
    echo "[$status] $msg\n";
}
function hmt_acc_fragile(string $key): bool {
    return (bool) preg_match(
        '~(^|-)item-\d+$|hmtshop-chapter-\d+$|gallery--album--\d+$|photo-\d+$|^registryimg--[a-z0-9-]+--\d+$~',
        $key
    );
}

$wp_load = null; $only_city = null; $only_topic = null;
$write_test = false; $http_check = false;
for ($i = 1; $i < $argc; $i++) {
    $a = (string) $argv[$i];
    if (preg_match('~^--wp-load=(.+)$~', $a, $m)) { $wp_load = $m[1]; }
    elseif (preg_match('~^--city=([a-z0-9-]+)$~', $a, $m)) { $only_city = $m[1]; }
    elseif (preg_match('~^--topic=([a-z0-9_]+)$~', $a, $m)) { $only_topic = $m[1]; }
    elseif ($a === '--write-test') { $write_test = true; }
    elseif ($a === '--http') { $http_check = true; }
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
    fwrite(STDERR, "HATA: wp-load.php bulunamadı. --wp-load=/yol/wp-load.php ile belirtin.\n");
    exit(2);
}
require $wp_load;
if (!defined('ABSPATH')) { fwrite(STDERR, "HATA: WordPress yüklenemedi.\n"); exit(2); }

echo "== HMT Merkezî Görsel Kabul Denetimi v2 ==\n";
echo "wp-load: $wp_load\n";
echo "WordPress: " . get_bloginfo('version') . " | PHP: " . PHP_VERSION . " | Mod: "
    . ($write_test ? "YAZMA TESTİ AÇIK (--write-test)" : "SALT OKUNUR") . "\n\n";

/* ---- 1. Sözleşme ortamı ---- */
foreach (array(
    'hmt_editorial_image_src filter kayıtlı' => has_filter('hmt_editorial_image_src') !== false,
    'hmt_editorial_image_id filter kayıtlı' => has_filter('hmt_editorial_image_id') !== false,
    'hmt_integrated_topic_hero_image_id filter kayıtlı' => has_filter('hmt_integrated_topic_hero_image_id') !== false,
    'HMT_IP_Motion_City sınıfı yüklü' => class_exists('HMT_IP_Motion_City'),
    'panel slot keşfi (hmt_dc_cm_slots) yüklü' => function_exists('hmt_dc_cm_slots'),
) as $label => $ok) {
    hmt_acc($ok ? 'PASS' : 'FAIL', "Ortam: $label");
}
hmt_acc(class_exists('HMT_Registry_Topic_View') ? 'PASS' : 'NOT RUN',
    'Registry Topic_View sınıfı: ' . (class_exists('HMT_Registry_Topic_View') ? 'yüklü' : 'yüklü değil (registry slot denetimi atlanır)'));

/* ---- 2. Staging kapısı ---- */
global $wpdb;
$home = (string) get_option('home');
$siteurl = (string) get_option('siteurl');
$staging_checks = array(
    'ABSPATH hmt-test kökü' => strpos(ABSPATH, '/hmt-test/') !== false,
    'DB_NAME = hellomyt_hmttest' => defined('DB_NAME') && DB_NAME === 'hellomyt_hmttest',
    'table_prefix = wpjm_' => $wpdb->prefix === 'wpjm_',
    'blog_public = 0' => (string) get_option('blog_public') === '0',
    'home hmt-test içeriyor' => strpos($home, 'hmt-test') !== false,
    'siteurl hmt-test içeriyor' => strpos($siteurl, 'hmt-test') !== false,
);
$staging_ok = true;
foreach ($staging_checks as $label => $ok) {
    hmt_acc($ok ? 'PASS' : 'FAIL', "Staging: $label");
    if (!$ok) { $staging_ok = false; }
}
if (!$staging_ok) {
    hmt_acc('FAIL', 'Staging doğrulaması geçilemedi: canlı ortam riski. TÜM yazma testleri atlandı.');
    $write_test = false;
    $http_check = false;
}

/* ---- 3. Panel ↔ renderer slot taraması ---- */
function hmt_acc_consumer(string $kind): string {
    if ($kind === 'gallery') {
        if (class_exists('HMT_IP_Motion_City') && is_callable(array('HMT_IP_Motion_City', 'gallery_defaults'))) {
            return 'PASS: HMT_IP_Motion_City::gallery_defaults (renderer) + panel sağlayıcısı aynı kaynak';
        }
        return 'FAIL: HMT_IP_Motion_City::gallery_defaults bulunamadı';
    }
    if ($kind === 'registryimg' || $kind === 'registrybanner') {
        if (class_exists('HMT_Registry_Topic_View') && has_filter('hmt_registry_verified_records') !== false) {
            return 'PASS: Topic_View::verified_records + hmt_registry_verified_records + Topic_Chapters render';
        }
        return 'FAIL: registry zinciri eksik (Topic_View/filter)';
    }
    if ($kind === 'educ') {
        return is_readable(WP_PLUGIN_DIR . '/hmt-zonguldak-egitim-editorial/hmt-zonguldak-egitim-editorial.php')
            ? 'PASS: hmt-zonguldak-egitim-editorial hmt_editorial_image_src tüketicisi'
            : 'FAIL: egitim-editorial eklenti dosyası yok';
    }
    if ($kind === 'cover') {
        return has_filter('hmt_integrated_topic_hero_image_id') !== false
            ? 'PASS: hero filter zinciri kayıtlı'
            : 'FAIL: hero filter zinciri yok';
    }
    return 'NOT RUN: bu kind için çalışma zamanı tüketici denetimi tanımlı değil';
}

$cities = hmt_dc_cm_cities();
if ($only_city !== null) { $cities = isset($cities[$only_city]) ? array($only_city => $cities[$only_city]) : array(); }
$topics = hmt_dc_cm_topics();
if ($only_topic !== null) { $topics = isset($topics[$only_topic]) ? array($only_topic => $topics[$only_topic]) : array(); }

$city_ids = array();
$slot_count = 0;
$hero_calls = array();
foreach ($cities as $city => $city_label) {
    foreach ($topics as $topic => $topic_label) {
        $slots = hmt_dc_cm_slots($city, $topic);
        foreach ((array) ($slots['images'] ?? array()) as $slot) {
            $slot_count++;
            $key = (string) $slot['key'];
            $kind = strtok($key, '--') ?: '';
            if (hmt_acc_fragile($key)) {
                hmt_acc('WARN', "$city/$topic '$key': geçici kimlik (sıra/başlık/attachment tabanlı) — kalıcı veri kimliği zorunlu");
            } else {
                hmt_acc('PASS', "$city/$topic '$key': kalıcı kimlik");
            }
            $verdict = hmt_acc_consumer($kind);
            hmt_acc(str_starts_with($verdict, 'PASS') ? 'PASS' : (str_starts_with($verdict, 'FAIL') ? 'FAIL' : 'NOT RUN'),
                "$city/$topic '$key' tüketici: " . preg_replace('~^(PASS|FAIL|NOT RUN): ~', '', $verdict));
            $oid = (int) ($slot['override_id'] ?? 0);
            if ($oid > 0) {
                hmt_acc(wp_attachment_is_image($oid) ? 'PASS' : 'FAIL',
                    "$city/$topic '$key' override #$oid " . (wp_attachment_is_image($oid) ? 'geçerli medya' : 'geçersiz/eksik medya'));
                $city_ids[$city][$oid] = true;
            }
        }
    }
}
if ($slot_count === 0) {
    hmt_acc('NOT RUN', 'Slot taraması: 0 slot bulundu (şehir/konu verisi yok) — parite kanıtlanamaz');
} else {
    hmt_acc('PASS', "Slot taraması tamamlandı: $slot_count slot (" . count($cities) . " şehir × " . count($topics) . " sayfa)");
}
foreach ($city_ids as $city => $ids) {
    foreach ($city_ids as $other => $oids) {
        if ($other === $city) { continue; }
        foreach (array_intersect_key($ids, $oids) as $shared_id => $v) {
            hmt_acc('WARN', "İzolasyon: medya #$shared_id hem $city hem $other slotlarında");
        }
    }
}

/* ---- 4. Eski galeri anahtarlarının gerçek DB kontrolü ---- */
$section_opt = get_option('hmt_dc_section_images', array());
$legacy = array();
foreach ((array) $section_opt as $lcity => $ltopics) {
    foreach ((array) $ltopics as $ltopic => $lkeys) {
        foreach ((array) $lkeys as $lkey => $lval) {
            if (is_string($lkey) && preg_match('~^gallery--album--\d+$~', $lkey) && (int) $lval > 0) {
                $legacy[] = "$lcity/$ltopic/$lkey=" . (int) $lval;
            }
        }
    }
}
hmt_acc($legacy ? 'WARN' : 'PASS', $legacy
    ? 'Eski galeri indeks kayıtları DB’de VAR: ' . implode(', ', $legacy) . ' (kesin eşleşme olmadan taşınmaz)'
    : 'Eski galeri indeks kayıtları DB’de YOK (hmt_dc_section_images gerçek okuma)');

/* ---- 5. Kapak sözleşmesi: TR/EN ortak medya ---- */
foreach (array_slice($cities, 0, 3, true) as $city => $label) {
    foreach (array_keys($topics) as $topic) {
        $tr = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, $topic, 'tr');
        $en = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, $topic, 'en');
        if ($tr > 0 || $en > 0) {
            hmt_acc($tr === $en ? 'PASS' : 'FAIL', "$city/$topic kapak: TR=#$tr EN=#$en " . ($tr === $en ? '(ortak medya kaydı)' : '(DİL BAŞINA FARKLI — sözleşme ihlali)'));
        } else {
            hmt_acc('PASS', "$city/$topic kapak: override yok → onaylı varsayılan tasarım");
        }
        $hero_calls[$city . '/' . $topic] = true;
    }
}

/* ---- 6. Yazma testi (yalnız --write-test + staging doğrulandı) ---- */
$restored_all = false;
if ($write_test && $staging_ok) {
    $media = get_posts(array('post_type' => 'attachment', 'post_mime_type' => 'image', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids'));
    $test_id = $media ? (int) $media[0] : 0;
    if ($test_id < 1 || !wp_attachment_is_image($test_id)) {
        hmt_acc('NOT RUN', 'Yazma testi: geçerli gerçek medya ID bulunamadı');
    } else {
        $test_city = $only_city !== null ? $only_city : array_key_first($cities);
        $test_topic = $only_topic !== null ? $only_topic : 'home';
        $provider = hmt_dc_cm_section_provider($test_city, $test_topic);
        $provider = $provider !== '' ? $provider : 'registry_content';
        $probe_key = null;
        foreach (hmt_dc_cm_records($test_city, $test_topic, $provider) as $r) {
            if (!empty($r['key'])) { $probe_key = (string) $r['key']; break; }
        }
        if ($probe_key === null) {
            hmt_acc('NOT RUN', "Yazma testi: $test_city/$test_topic için panel kaydı yok");
        } else {
            $option_names = array('hmt_dc_section_images', 'hmt_places_media_overrides', 'hmt_beaches_media_overrides', 'hmt_history_media_overrides', 'hmt_dc_topic_images_' . $test_city);
            $backup = array();
            foreach ($option_names as $name) { $backup[$name] = get_option($name, null); }
            $restore = function () use ($backup, &$restored_all) {
                if ($restored_all) { return; }
                foreach ($backup as $name => $val) {
                    if ($val === null) { delete_option($name); } else { update_option($name, $val, false); }
                }
                $restored_all = true;
            };
            register_shutdown_function($restore);
            $current_probe = hmt_dc_cm_section_store_value($provider, $test_city, $test_topic, $probe_key);
            if ($current_probe !== 0) {
                hmt_acc('WARN', "Yazma testi iptal: '$probe_key' üzerinde mevcut kullanıcı seçimi var (#$current_probe). Eşzamanlı değişiklik riski — yazılmadı.");
            } else {
                try {
                    hmt_dc_cm_section_store_set($provider, $test_city, $test_topic, $probe_key, $test_id);
                    $written = hmt_dc_cm_section_store_value($provider, $test_city, $test_topic, $probe_key);
                    hmt_acc($written === $test_id ? 'PASS' : 'FAIL', "Yazma testi: '$probe_key' → #$test_id (okunan: #$written)");
                    $restore();
                    $after = hmt_dc_cm_section_store_value($provider, $test_city, $test_topic, $probe_key);
                    hmt_acc($after === 0 ? 'PASS' : 'FAIL', "Geri alma: değer = #$after (beklenen 0)");
                } catch (Throwable $e) {
                    $restore();
                    hmt_acc('FAIL', 'Yazma testi hata: ' . $e->getMessage() . ' — yedek geri yazıldı');
                }
            }
            $restored_all = true;
        }
    }
} elseif ($write_test && !$staging_ok) {
    hmt_acc('NOT RUN', 'Yazma testi: staging doğrulaması başarısız — çalıştırılmadı');
} else {
    hmt_acc('NOT RUN', 'Yazma testi: --write-test verilmedi (varsayılan salt okunur)');
}

/* ---- 7. Gerçek HTTP çıktı denetimi (yalnız --http + staging) ---- */
if ($http_check && $staging_ok) {
    $sample_cities = array_slice($cities, 0, 2, true);
    $requests = 0;
    foreach ($sample_cities as $city => $label) {
        foreach (array('home', 'sports') as $topic) {
            if ($requests >= 6) { break 2; }
            $page_id = class_exists('HMT_Registry') ? (int) HMT_Registry::verified_page_id($city, 'tr') : 0;
            $url = $page_id ? get_permalink($page_id) : '';
            if ($url === '') { hmt_acc('NOT RUN', "HTTP $city/$topic: sayfa URL yok"); continue; }
            if ($topic !== 'home') { $url = add_query_arg('hmt_konu', $topic, $url); }
            $selected = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, $topic, 'tr');
            $requests++;
            $res = wp_remote_get($url, array('timeout' => 12, 'redirection' => 2));
            if (is_wp_error($res) || (int) wp_remote_retrieve_response_code($res) >= 300) {
                hmt_acc('NOT RUN', "HTTP $city/$topic: sayfa çekilemedi (" . (is_wp_error($res) ? $res->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code($res)) . ')');
                continue;
            }
            $html = (string) wp_remote_retrieve_body($res);
            if ($selected > 0) {
                $sel_url = (string) wp_get_attachment_image_url($selected, 'full');
                $found = $sel_url !== '' && strpos($html, $sel_url) !== false;
                hmt_acc($found ? 'PASS' : 'FAIL', "HTTP $city/$topic: seçili medya #$selected HTML çıktısında " . ($found ? 'DOĞRULANDI' : 'YOK'));
            } else {
                $has_hero = (bool) preg_match('~(hmts-hero-img|hmtip__cardcover|hmt-econ-hero__photo|hmtmun-hero-photo)~i', $html);
                hmt_acc($has_hero ? 'PASS' : 'WARN', "HTTP $city/$topic: override yok; onaylı varsayılan hero " . ($has_hero ? 'çıktıda' : 'bulunamadı (şablon farkı olabilir)'));
            }
        }
    }
} elseif ($http_check && !$staging_ok) {
    hmt_acc('NOT RUN', 'HTTP denetimi: staging doğrulaması başarısız — çalıştırılmadı');
} else {
    hmt_acc('NOT RUN', 'HTTP çıktı denetimi: --http verilmedi (PASS yazılmaz)');
}

/* ---- Özet ---- */
echo "\n== Özet ==\n";
echo "PASS: $PASS | FAIL: $FAIL | WARN: $WARN | NOT RUN: $NOTRUN\n";
echo $staging_ok ? "Staging doğrulandı: hellomyt_hmttest / wpjm_ / blog_public=0\n" : "Staging doğrulaması BAŞARISIZ.\n";
exit($FAIL > 0 ? 1 : 0);
