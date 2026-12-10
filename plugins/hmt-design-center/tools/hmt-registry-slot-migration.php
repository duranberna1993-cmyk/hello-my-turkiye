<?php
/**
 * HMT Registry kalıcı slot kimliği envanter + migrasyon aracı (staging, PHP CLI).
 *
 * Kullanım (sunucuda WP-CLI yoktur):
 *   /opt/cpanel/ea-php83/root/usr/bin/php hmt-registry-slot-migration.php \
 *     --wp-load=/home/hellomyt/public_html/hmt-test/wp-load.php \
 *     [--inventory=/yol/envanter.json] [--map=/yol/slot-ids.json] [--write]
 *     [--city=slug] [--topic=slug]
 *
 * Modlar:
 * - VARSAYILAN (--map yok): SALT OKUNUR JSON ENVANTER. Harita GEREKTİRMEZ;
 *   şehir/konu/dil/bölüm, mevcut image_ids ve image_slots, fotoğraf kayıt
 *   bilgileri, eski kullanıcı override anahtarları ve TR/EN kesin
 *   eşleşme/belirsizlik durumunu raporlar. --inventory ile dosyaya yazılır.
 * - --map verlirse MİGRASYON: varsayılan dry-run; --write ile yazma.
 *
 * Güvenlik modeli:
 * - Yazma yalnız --write ile ve staging doğrulaması geçilirse çalışır:
 *   ABSPATH birebir /home/hellomyt/public_html/hmt-test,
 *   home/siteurl birebir https://staging.hellomyturkiye.com,
 *   DB_NAME=hellomyt_hmttest, prefix=wpjm_, blog_public=0.
 * - Kalıcı kimlikler ARAÇ ÜRETMEZ; envanter yalnız öneri alanı içerir
 *   (ChatGPT envanteri denetlemeden öneriler haritaya yazılmamalıdır).
 *   Yalnız --map dosyasındaki kesin (city,topic,lang,section,attachment)
 *   eşleşmeler uygulanır. Tek slot bile eşleşmezse o kayda hiç yazılmaz
 *   (kısmi taşıma yoktur).
 * - image_ids dizisi hiç değiştirilmez; yalnız paralel image_slots eklenir.
 * - Eski override seçimleri kaybolmaz: --write sırasında slotun pozisyonel
 *   eski anahtarındaki (registryimg--<section>--<i>) seçim, yeni kalıcı id
 *   anahtarına (registryimg--<section>--<id>) KOPYALANIR (taşınmaz); eski
 *   anahtar yerinde kalır.
 * - Kayıtlar get_option() ile okunur (update_option PHP-serialize uyumlu).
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

$wp_load = null; $map_file = null; $inv_file = null; $write = false; $only_city = null; $only_topic = null;
for ($i = 1; $i < $argc; $i++) {
    $a = (string) $argv[$i];
    if (preg_match('~^--wp-load=(.+)$~', $a, $m)) { $wp_load = $m[1]; }
    elseif (preg_match('~^--map=(.+)$~', $a, $m)) { $map_file = $m[1]; }
    elseif (preg_match('~^--inventory=(.+)$~', $a, $m)) { $inv_file = $m[1]; }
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

$migration_mode = $map_file !== null;
echo "== HMT Registry Slot Kimliği " . ($migration_mode ? 'Migrasyonu' : 'Envanteri') . " ==\n";
echo "Mod: " . ($migration_mode ? ($write ? "MİGRASYON YAZMA (--write)" : "MİGRASYON DRY-RUN") : "SALT OKUNUR ENVANTER") . "\n";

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
    hmt_mig('FAIL', 'Staging doğrulaması başarısız: işlem çalıştırılmadı.');
    exit(1);
}

/* ---- Harita yükleme (yalnız migrasyon modu) ----
 * Mevcut Registry verileri için migrasyon YAPILMAYACAKTIR; --map yalnız
 * gelecekteki JSON yüklemelerinin kalıcı kimlik altyapısı içindir. */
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

/* ---- Option tarama (get_option ile gerçek kayıt) ---- */
$names = $wpdb->get_col("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'hmt_registry_content_%'");
if (!is_array($names) || !$names) {
    hmt_mig('NOT RUN', 'Veritabanında hmt_registry_content_* option bulunamadı');
    exit($FAIL > 0 ? 1 : 0);
}
$ov_all = function_exists('hmt_dc_cm_option_array') && defined('HMT_DC_CM_SECTION_OPTION')
    ? hmt_dc_cm_option_array(HMT_DC_CM_SECTION_OPTION) : array();

$inventory = array();
$scanned = 0; $with_slots = 0; $legacy = 0; $misaligned = 0; $candidates = 0; $migrated = 0; $skipped = 0; $overrides_carried = 0;
$changed = false;

foreach ($names as $name) {
    if (!preg_match('~^hmt_registry_content_([a-z0-9-]+)_([a-z0-9_]+)_(tr|en)$~', (string) $name, $m)) { continue; }
    list(, $city, $topic, $lang) = $m;
    if ($only_city !== null && $city !== $only_city) { continue; }
    if ($only_topic !== null && $topic !== $only_topic) { continue; }
    $records = get_option((string) $name, array());
    if (!is_array($records)) { hmt_mig('WARN', "$city/$topic/$lang: get_option dizi döndürmedi (serialize bozuk?)"); continue; }

    foreach ($records as $idx => $record) {
        if (!is_array($record)) { continue; }
        $section = sanitize_key((string) ($record['section'] ?? $idx));
        if ($section === '') { continue; }
        $scanned++;
        $ids = array_values((array) ($record['image_ids'] ?? array()));
        $slots_raw = array_values((array) ($record['image_slots'] ?? array()));

        $ov_keys = array();
        $city_ov = (array) ($ov_all[$city][$topic] ?? array());
        $prefix_key = 'registryimg--' . $section . '--';
        $plen = strlen($prefix_key);
        foreach ($city_ov as $k => $v) {
            if (is_string($k) && strpos($k, $prefix_key) === 0 && (int) $v > 0) {
                $ov_keys[] = array('key' => (string) $k, 'slot_part' => substr($k, $plen), 'attachment' => (int) $v);
            }
        }

        $photos = array();
        foreach ($ids as $pi => $att) {
            $att = absint($att);
            $sid = '';
            if (isset($slots_raw[$pi])) {
                $s = $slots_raw[$pi];
                $sid = is_array($s) ? sanitize_key((string) ($s['id'] ?? '')) : sanitize_key((string) $s);
            }
            $photos[] = array(
                'index' => (int) $pi,
                'attachment' => $att,
                'valid_media' => $att > 0 && function_exists('wp_attachment_is_image') ? wp_attachment_is_image($att) : null,
                'slot_id' => $sid,
                'override_keys' => array_values(array_filter($ov_keys, function ($o) use ($pi, $sid) {
                    return $o['slot_part'] === (string) $pi || ($sid !== '' && $o['slot_part'] === $sid);
                })),
            );
        }

        $dup = array();
        foreach (array_count_values(array_filter($ids, function ($v) { return absint($v) > 0; })) as $att => $c) {
            if ((int) $c > 1) { $dup[] = (int) $att; }
        }

        $entry = array(
            'city' => $city, 'topic' => $topic, 'lang' => $lang, 'section' => $section,
            'title' => (string) ($record['title'] ?? ''),
            'image_ids' => array_map('absint', $ids),
            'image_slots' => $slots_raw,
            'photos' => $photos,
            'legacy_overrides' => $ov_keys,
            'ambiguities' => array(),
        );
        if ($dup) { $entry['ambiguities'][] = 'aynı attachment kayıt içinde birden fazla kez: #' . implode(', #', $dup); }
        if ($slots_raw && count($slots_raw) !== count($ids)) {
            $entry['ambiguities'][] = 'image_slots/image_ids uzunlukları farklı (' . count($slots_raw) . '/' . count($ids) . ')';
        }
        $inventory["$city/$topic/$lang/$section"] = $entry;

        if ($migration_mode) {
            if ($slots_raw && count($slots_raw) !== count($ids)) {
                $misaligned++;
                hmt_mig('WARN', "$city/$topic/$lang '$section': image_slots/image_ids uzunlukları farklı — hizalama düzeltilene kadar pozisyonel fallback kullanılır, yazılmadı");
                continue;
            }
            if ($slots_raw) { $with_slots++; continue; }
            $legacy++;
            $key = "$city/$topic/$lang/$section";
            $want = (array) ($map[$key] ?? array());
            if (!$want) { continue; }
            if (count($want) !== count($ids)) {
                $skipped++;
                hmt_mig('WARN', "$key: harita " . count($want) . " slot içeriyor, kayıt " . count($ids) . " — kesin eşleşme yok, yazılmadı");
                continue;
            }
            $ok = true; $new_slots = array();
            foreach ($want as $wi => $entry_m) {
                $att = absint(is_array($entry_m) ? ($entry_m['attachment'] ?? 0) : 0);
                $id = sanitize_key((string) (is_array($entry_m) ? ($entry_m['id'] ?? '') : ''));
                if ($id === '' || $att < 1 || $att !== absint($ids[$wi] ?? 0)) { $ok = false; break; }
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
                foreach ($new_slots as $wi => $s) {
                    $pos_key = 'registryimg--' . $section . '--' . (string) $wi;
                    $old_v = absint($city_ov[$pos_key] ?? 0);
                    $new_key = 'registryimg--' . $section . '--' . $s['id'];
                    if ($old_v > 0 && absint($city_ov[$new_key] ?? 0) === 0 && function_exists('hmt_dc_cm_section_store_set')) {
                        hmt_dc_cm_section_store_set('registry_content', $city, $topic, $new_key, $old_v);
                        $city_ov[$new_key] = $old_v;
                        $overrides_carried++;
                        hmt_mig($old_v === $s['attachment'] ? 'PASS' : 'WARN',
                            "$key: eski seçim #$old_v '$pos_key' → '$new_key' kopyalandı" . ($old_v === $s['attachment'] ? '' : ' (slot attachment\'ından farklı — kullanıcı seçimi korundu)'));
                    }
                }
            } else {
                hmt_mig('NOT RUN', "$key: eşleşme var; --write olmadan yazılmadı");
            }
        }
    }

    if ($migration_mode && $write && $changed) {
        update_option((string) $name, $records, false);
        $changed = false;
    }
}

if ($migration_mode) {
    hmt_mig('PASS', "Tarama: $scanned kayıt | kimlikli: $with_slots | eski: $legacy | hizasız: $misaligned | eşleşen: $candidates | yazılan: $migrated | taşınan eski seçim: $overrides_carried | atlanan: $skipped");
    if (!$write) {
        hmt_mig('NOT RUN', 'Yazma adımı: --write verilmedi (dry-run). Hiçbir option değişmedi.');
    }
    exit($FAIL > 0 ? 1 : 0);
}

/* ---- Envanter modu: TR/EN karşılaştırma + deterministik öneri ---- */
$suggested = 0;
foreach ($inventory as $key => &$entry) {
    list($city, $topic, $lang, $section) = explode('/', $key);
    $other_lang = $lang === 'tr' ? 'en' : 'tr';
    $other = isset($inventory["$city/$topic/$other_lang/$section"]) ? $inventory["$city/$topic/$other_lang/$section"] : null;
    if ($other === null) {
        $entry['tr_en'] = array('status' => 'missing_pair', 'note' => "$other_lang kaydı yok");
    } else {
        $a = $entry['image_ids']; $b = $other['image_ids'];
        if ($a === $b) {
            $entry['tr_en'] = array('status' => 'exact', 'note' => 'attachment dizileri birebir aynı');
        } elseif (count($a) !== count($b)) {
            $entry['tr_en'] = array('status' => 'mismatch_count', 'note' => count($a) . ' vs ' . count($b) . ' slot');
        } else {
            $diff = array();
            foreach ($a as $i => $v) { if ((int) $v !== (int) $b[$i]) { $diff[] = (int) $i; } }
            $entry['tr_en'] = array('status' => 'mismatch_slots', 'slots' => $diff);
        }
    }
    if (empty($entry['image_slots']) && !empty($entry['image_ids']) && empty($entry['ambiguities'])
        && (!isset($entry['tr_en']) || in_array($entry['tr_en']['status'], array('exact', 'missing_pair'), true))) {
        $entry['suggested_ids'] = array();
        foreach ($entry['image_ids'] as $i => $att) {
            $entry['suggested_ids'][] = absint($att) < 1 ? '' : $section . '-foto-' . sprintf('%02d', $i + 1);
        }
        $entry['suggested_ids_note'] = 'ÖNERİDİR; ChatGPT envanter denetiminden geçmeden haritaya yazılmamalıdır';
        if (!in_array('', $entry['suggested_ids'], true)) { $suggested++; }
    }
}
unset($entry);

$payload = array(
    'generated' => gmdate('c'),
    'mode' => 'inventory (salt okunur)',
    'option_names_scanned' => count($names),
    'sections_scanned' => $scanned,
    'sections_with_slots' => count(array_filter($inventory, function ($e) { return !empty($e['image_slots']); })),
    'legacy_sections' => count(array_filter($inventory, function ($e) { return empty($e['image_slots']) && !empty($e['image_ids']); })),
    'sections_with_suggestion' => $suggested,
    'sections' => $inventory,
);
$json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
if ($inv_file !== null) {
    if (@file_put_contents($inv_file, $json . "\n") === false) {
        hmt_mig('FAIL', "Envanter dosyası yazılamadı: $inv_file");
        exit(1);
    }
    hmt_mig('PASS', "Envanter yazıldı: $inv_file ($scanned bölüm)");
} else {
    echo $json . "\n";
    hmt_mig('PASS', "Envanter üretildi ($scanned bölüm); dosyaya yazmak için --inventory=/yol/envanter.json");
}
hmt_mig('NOT RUN', 'Migrasyon: envanter modunda veritabanına YAZILMADI; denetlenmiş harita ile --map/--write kullanın.');
exit($FAIL > 0 ? 1 : 0);
