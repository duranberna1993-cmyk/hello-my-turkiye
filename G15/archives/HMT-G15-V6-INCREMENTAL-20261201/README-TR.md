# HMT-G15 V6 — Artımlı Düzeltme Paketi (2026-12-01)

## Kapsam

Gerçek staging kabulünde (fc35a24 doğrulayıcısı, 374 kontrol) kalan **114 FAIL**
içinden kök nedeni kanıtlanan **102 SEO kontrolü** (88 hreflang + 14 canonical)
ve **2 kapak kontrolü** (beaches TR/EN) merkezi katmanda düzeltildi.

* Paket: **3 değişen dosya, 0 yeni dosya.**
* BEFORE durumu = kurulu V5 adayının dosya durumudur (commit `fc35a24` eklenti
  ağacı; `ee2bde9` ve `fc35a24` yalnız kurulum betikleri/doğrulayıcıyı değiştirdi,
  eklenti kaynaklarına dokunmadı).
* 374 kabul koşulu gevşetilmedi; `staging-verify.sh` V6'da değişmedi.
* Başarılı 260 kontrolün davranışı korundu (aşağıdaki regresyon kanıtları).
* Sunucuya kurulum YAPILMADI; canlı siteye ve veritabanına dokunulmadı.

## Değişen dosyalar ve SHA-256

| Dosya | BEFORE (kurulu V5) | AFTER (V6) |
|---|---|---|
| `hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php` | `3e66144629f0089ab42403019f9a4cbdee427b98c92d9115e1ce20ad75ee1021` | `5e784a0198cb35f74a7fb0fa879dc3512986514f2528420a8960460961882219` |
| `hmt-central-registry/includes/class-hmt-topic-seo.php` | `67dc20ad43fb972c2e2ab2f1258da3187e1bf3b3abe27c675b5ec71983bde16e` | `6d31562d9357ba40204b1f463f11f182ab388a5368dd3649752c7741203e7479` |
| `hmt-design-center/includes/beaches-editorial.php` | `9cf7116cf2e781695850562075e11e5aa0280157455c1ed4e848c176ad8ba209` | `83de7506b36b1b5bb215256c120270116f868157cb1384e8454c69ead58d7f39` |

Not: `class-hmt-topic-seo.php` V5 fark paketinde hiç yer almamıştı; sunucudaki
kopyası original ile birebir aynıdır (`67dc20ad…`). BEFORE bu gerçeğe göre kuruldu.

## Kök nedenler ve kanıtlar

### 1) Hreflang — 88 kontrol (44 alt sayfa × TR/EN)

* Tek hreflang üreticisi Polylang'ın `pll_rel_hreflang_attributes` filtresidir;
  şehir kök adreslerini basar, `hmt_konu` taşımaz.
* Bunu düzelten merkezi katman `HMT_Registry_Topic_SEO` idi; ancak kapı
  `home_url() === 'https://hellomyturkiye.com/hmt-test'` (eski staging modeli)
  karşılaştırması gerçek staging alan adında (`staging.hellomyturkiye.com`)
  **her zaman başarısız** oluyor ve PHP_INT_MAX düzeltmeleri hiç kaydolmuyordu.
* Pilot'ta (`hmt-integrated-pilot.php`) V5'te hreflang filtresi **hiç yoktu**.

Düzeltme (merkezi):
* Registry kapısı artık `HMT_Central_Core::staging_base_url()` kullanır
  (DB adı + home/siteurl + istek host'u). Her iki doğrulanmış staging adresinde
  aynı davranış; canlıda ve yanlış DB'de fail-closed.
* Pilot'a `pll_rel_hreflang_attributes` (PHP_INT_MAX) eklendi: doğrulanmış konu
  rotasında her `tr`/`en`/`x-default` adresine kendi `hmt_konu` değeri eklenir.
* Yeni `seo_route()` çözümlemesi, editoryal doğrulama gerektiren içerik
  yolundan (`routed_topic()`) ayrıldı: SEO üretimi, havuz içeriği editoryal
  onaylı olmasa bile doğrulanmış şehir kökü + bilinen konu anahtarı + kısa kod
  varlığında çalışır. İçerik/başlık enjeksiyonu eski sıkı yolda kalır.
* Değerler `hmt_g15_canonical()` ile aynı kök+parametre biçimindedir; WordPress
  `add_query_arg` aynı anahtarı değiştirir (çoğaltmaz). Mükerrer/çelişkili etiket
  oluşmaz; ana sayfada (`hmt_konu` yok) hiçbir üretici dokunmaz.

### 2) Canonical — 14 kontrol

* Aynı devre dışı registry katmanı + pilot'un `rank_math/frontend/canonical`
  önceliği 20 idi; 9999 öncelikli üreticiler (rehber SEO/ThinkRank) son sözü
  alıp parametresiz kökü basıyordu. Pilot'ta `thinkrank_canonical_url` kancası
  yoktu.
* Düzeltme: pilot `rank_math/frontend/canonical` ve `thinkrank_canonical_url`
  PHP_INT_MAX'a alındı; registry aynı değerleri PHP_INT_MAX ile üretir.
  `wpseo_canonical` (20) ve `get_canonical_url` (10) davranışı korunur.
* Tatil Planlayıcı kodu/tasarımı/işlevleri değişmedi; yalnız ortak SEO çıktısı.

### 3) Kapak — beaches TR/EN (12 hatanın 2'si)

* Ana sayfa kartı merkezi `HMT_IP_Motion_City::topic_hero_url('zonguldak',
  'beaches', …)` ile **tam boy** (`full`, eklenti 9577) çözer.
* `beaches-editorial.php` hero'yu ayrı bir `wp_get_attachment_image(9577,'large')`
  çağrısıyla basıyordu → aynı fotoğrafın **1024x683 türevi** → yol eşitliği
  kontrolü FAIL. Görsel kimliği kanıtı: TR ve EN beaches JSON'larında hero
  `image_id` her ikisinde de **9577**; yerel boyut-duyarlı testte `large` ve
  `full` URL farkı yeniden üretildi ve düzeltmeyle eşitlik kanıtlandı.
* Düzeltme: editorial hero artık merkezi çözücüden gelir (Design Center medya
  seçimi dahil); çözücü boşsa eski davranışa güvenli fallback. CSS seçicileri
  (`.hmt-dc-beach-hero>img`, `.hmt-beach-photo`) ve `og:image` (9577 full) ile
  tutarlı. Yeni şehre özel hardcoded yama yok.

## Kalan 10 kapak hatası — RAPOR (kod değişikliği yok)

Kullanıcı talimatı gereği kök nedeni kanıtlanmayan hatalara kör yama yapılmadı:

1. **health TR/EN (2):** Doğrulayıcı sabit tematik `medical.webp` bekler; oysa
   onaylanmış hero fotoğrafı farklı bir kimliktir (sunucu tarafı sağlık hero
   yeniden yazımı, eklenti 9134 ailesi). Tematik beklenti ile onaylanmış tasarım
   **çelişir**; sadece test geçsin diye tasarım değiştirilmedi. Karar kullanıcıya
   aittir: ya beklenti güncellenir ya da onaylı hero korunur (mevcut durumda
   `health one cover` gibi geçen kontroller bozulur).
2. **accommodation / transport / shopping TR+EN (6), restaurants TR (1),
   education EN (1):** Kök neden ancak gerçek raporun FAIL ayrıntı satırlarıyla
   (`card=… header=…`) kanıtlanabilir. Olası nedenler: Design Center medya
   seçimi (sunucu option'ı) ile sabit tematik beklenti farkı veya sunucuya özgü
   hero durumu. Kod analizinde education EN'nin geçmesi beklenir; sunucu
   durumu bilinmiyor. **İstenen kanıt:** `/home/hellomyt/hmt-g15-results-20261201-120905.txt`
   içindeki bu 10 kontrolün FAIL satırları. Bu satırlar olmadan kaynak
   değiştirilmedi.

## Testler (yalnız değişikliklerle ilgili)

* **V6 hedefli regresyon:** `v5/tests/v6-target-test.mjs` — 53 senaryo,
  **297/297 PASS**: 44 konu × TR/EN canonical (get_canonical_url, rank_math,
  thinkrank; 9999 öncelikli parametre silen rakip üretici simülasyonuyla) +
  3 hreflang; ana sayfa dokunulmazlığı (2 dil); registry kapısı (staging TR/EN,
  eski model, canlı-red, yanlış-DB-red); beaches kart=hero eşitliği (TR/EN,
  boyut-duyarlı medya) ve large/full kök-neden yeniden üretimi.
* **Mevcut küçük suite'ler:** `v5-g15-test.mjs` 35/35, `tr-en-data-test.mjs`
  160/160 (stub sadakat değişikliklerinin regresyonu).
* **PHP 8.3 lint:** 3/3 değişen dosya (`php -l`, 8.3.37).
* **Paket güvenliği:** `test-install.sh` — 9/9 sandbox senaryosu (dry-run,
  kurulum, rollback, canlı-kök reddi, yanlış BEFORE reddi, symlink reddi,
  enjekte yazma hatasında otomatik rollback, mevcut yedeğin yeniden kullanım
  reddi, rollback dry-run).
* 406 parite ve 72 Chromium testleri talimat gereği **topluca tekrarlanmadı**.
* Test altyapısı notu: `wp-stub.php` içinde `add_query_arg` gerçek WP
  davranışına (anahtar değiştirme) getirildi ve isteğe bağlı boyut-duyarlı
  medya URL'si eklendi (varsayılan kapalı; mevcut testler etkilenmez).

## Korunan sistemler

Tienne yazı tipi; bordo-krem tasarım ve motifler; 73 işletme ve 12 katalog;
Directorist ve işletme sahiplenme; Tatil Planlayıcı; Hastaneler; Harita;
Asistan; Seyahat Merkezi; affiliate bağlantıları; noindex; canlı site ve
veritabanı. V6 payload'ında bu sistemlere ait dosya yoktur.

## Kurulum (sunucuda, yalnız staging)

Ön koşul: kurulu V5 (BEFORE hash'leri birebir eşleşmeli). PHP 8.3 CLI gerekir;
WP-CLI kullanılmaz. Betikler canlı kökü, symlink kaçışlarını ve hash uyuşmazlığını
reddeder; yedeği web kökü dışında taze oluşturur; yazma hatasında doğrulanmış
yedekten otomatik geri alır.

```sh
sh install.sh \
  --web-root /home/hellomyt/public_html/hmt-test \
  --plugins /home/hellomyt/public_html/hmt-test/wp-content/plugins \
  --backup /home/hellomyt/hmt-g15-backups/<yeni-damga> \
  --php-bin /usr/bin/php8.3 --dry-run      # önce kuru koşu
# çıktı PREFLIGHT OK ise aynı komutu --dry-run olmadan çalıştırın
```

Geri alma:

```sh
sh rollback.sh \
  --web-root /home/hellomyt/public_html/hmt-test \
  --plugins /home/hellomyt/public_html/hmt-test/wp-content/plugins \
  --backup /home/hellomyt/hmt-g15-backups/<damga>
```

Kurulumdan sonra kabul: `HMT_BASIC_AUTH='…' sh staging-verify.sh
https://staging.hellomyturkiye.com` (V5'teki fc35a24 doğrulayıcısı, 374 kontrol).
Beklenen: 102 SEO kontrolü ve beaches TR/EN eşitliği düzelir; kalan 10 kapak
kontrolü yukarıdaki rapor bölümündeki karar/kanıt beklenmektedir.

## Paket içeriği

* `files/install/plugins/` — 3 yeni dosya (AFTER)
* `files/rollback/plugins/` — 3 BEFORE kopyası (referans/yeniden tohumlama)
* `SHA256-BEFORE.txt`, `SHA256-AFTER.txt`, `SHA256-PAYLOAD.txt`, `CHANGED-FILES.tsv`
* `NEW-FILES.txt` — boş (0 yeni dosya)
* `install.sh`, `rollback.sh`, `test-install.sh`
* `README-TR.md` — bu rapor