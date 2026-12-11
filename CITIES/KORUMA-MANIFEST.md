# HMT Şehirler TR/EN — Güncel Kaynak Koruma Manifesti

**Tarih:** 11 Aralık 2026  
**Durum:** Hazırlandı; sunucuya uygulanmadı, canlıya dokunulmadı.  
**Dal:** `dev/hmt-cities-protection-20261211`  
**Kapsam:** Yalnız Şehirler TR (`/sehirler/`, ID 1738) ve EN (`/en/cities/`, ID 1519) ile bunların mevcut ortak kabuk ve ana sayfa entegrasyonu.

## 1. Amaç

Bu manifest, onaylı Şehirler tasarımını ve sonradan eklenen **gerekli** ana sayfa entegrasyonunu birlikte korur. Eski dosyaları körü körüne geri yükleyen bir "rollback" talimatı değildir. Her dosyanın rolü, onaylı hash'i, güncel hash'i ve geri alma sınırı ayrı ayrı kayıtlıdır.

## 2. Onaylı kaynak ve birleşim

- **Onaylı Şehirler kaynağı:** GitHub `duranberna1993-cmyk/hello-my-turkiye`, dal `dev/hmt-cities-final-content`, commit `8cb19e08ffa8f6b34653b06958066560f5bcbc44`.
- **Onaylı olmayan ara sürüm:** `b2e1ed1b7ee6`, `65b30b47` ön-fix sürümüne aittir; final onayı değildir. Hiçbir geri yükleme bu commit'e dayandırılmamalıdır.
- **Ana sayfa entegrasyonu:** `HOME/staging-source` kaynağındaki `includes/home.php` ve kabuktaki `require_once includes/home.php` satırı. Bu entegrasyon Şehirler için değil, ana sayfanın kendi banner/affiliate/footer/places çıktısı için gereklidir.
- **Güncel korunan kaynak:** Bu dalın HEAD'i. Aşağıdaki hash'ler bu HEAD için geçerlidir.

## 3. Dosya durumu

| Dosya | Rol | Onaylı SHA-256 | Güncel SHA-256 | Koruma politikası |
|---|---|---|---|---|
| `plugins/hmt-shared-design-shell/includes/cities.php` | Şehirler renderer'ı + ana sayfa köprüsü + hedefli teşhis | `8b28971cf14203b38928e3859d82acb1259bfaf86a84c9a86cf7015844f2e2c9` | `4d825226337540a36301ac05353fa67bfff553c7f1dcf1633b87f78a067933cd` | Onaylı taban + gerekli köprü + bu dalın kontrollü eklemeleri. Dosyayı eski sürümle değiştirme. |
| `plugins/hmt-shared-design-shell/hmt-shared-design-shell.php` | Ortak kabuk; `home.php` include'u | `dd51d50041afd60b5a3a4ab13bf01e3201e3951a3638f0e2fedebb9423825f4d` | `83a0ec5d690df3b31c48198b7d3bbada90d91ec74ea502e2ab97dfa8145862e9` | Tek fark `require_once includes/home.php`. Bu satır korunur. |
| `plugins/hmt-shared-design-shell/includes/home.php` | Ana sayfa renderer'ı; `$banner_language` köprüsü | Şehirler snapshot'ında yok | `97b777a9b6f0607a3bd9bff137fbedf7707dd9df822ac903355b3c9495408d33` | Gerekli ana sayfa entegrasyonu. Kaldırma. |
| `plugins/hmt-shared-design-shell/assets/cities.css` | Şehirler tasarımı + 81 il düğme hizalaması | `0010c5cce10b372b8e9fd3907b0abb66ac4c274bae574c52120fa85ee19dd3f1` | `2b9a630e31d52a0938fbb06375713557eece305280957a69f321aee3f44a91db` | Onaylı tasarım + yalnız hizalama bloğu. Renk/motif/font değişmedi. |
| `plugins/hmt-shared-design-shell/tools/cities-diagnose.php` | WP-CLI'siz PHP CLI teşhis girişi | Yok | `fda07ff22feae959971874674d53e95a01785e3d4bdfd1254a40f26509863152` | Yeni yardımcı araç; eklenti veya merkezî sistem değil. Ziyaretçiye açık değil. |
| `plugins/hmt-shared-design-shell/assets/cities.js` | Şehirler etkileşimi | `c930c2b40aa4d9668a3a648572b7cdd712d35629f62f2a86d26963e5de400b15` | `c930c2b40aa4d9668a3a648572b7cdd712d35629f62f2a86d26963e5de400b15` | Onaylı sürüm; değiştirme. |
| `plugins/hmt-shared-design-shell/data/cities-content.json` | 15 kayıtlı TR/EN editoryal veri | `6a733467c92603c1eeeb193953713e0f1561df47a2fb1f869dd7a39c3086b611` | `6a733467c92603c1eeeb193953713e0f1561df47a2fb1f869dd7a39c3086b611` | Onaylı sürüm; değiştirme. |
| `plugins/hmt-central-banner/hmt-central-banner.php` | Ana sayfa/Şehirler banner tüketicisi | Şehirler snapshot'ından sonra değişti | `1e77e31799ffaa5eeb4a85e691c868b97fcec1ee41d52560c03177a50e0b4f6a` | Sonraki ortak rehber/kampanya değişikliği. Körü körüne geri yükleme. |
| `plugins/hmt-central-core/modules/integrated-pilot/includes/motion-city.php` | Ulusal affiliate + ortak hareket kabuğu | Şehirler snapshot'ından sonra değişti | `4641ae2630d7d73aa932c9edaf072a71bcaf874a177368e786696ac5623be544` | Sonraki değişiklik. Körü körüne geri yükleme. |
| `plugins/hmt-footer-bridge/hmt-footer-bridge.php` | Footer köprüsü; `HMT_Shell_Cities::language()` tüketicisi | Şehirler snapshot'ından sonra değişti | `8677b14bfc2855f655258e006993999de1b5503d8445f31a547d147909377bdf` | Sonraki değişiklik. Körü körüne geri yükleme. |
| `plugins/hmt-places-fullwidth/hmt-places-fullwidth.php` | Places genişlik köprüsü; `HMT_Shell_Cities::language()` tüketicisi | Şehirler snapshot'ından sonra değişti | `eb3d469997edcbc9d90fd8ec5d1b368dd6e3182fc099a56e8b6328a34d94011c` | Sonraki değişiklik. Körü körüne geri yükleme. |

## 4. Korunacak ana sayfa entegrasyon sözleşmesi

1. `hmt-shared-design-shell.php` içinde `require_once __DIR__ . '/includes/home.php';` kalır.
2. `HMT_Shell_Home::content()` banner üretirken `self::$banner_language` değerini set eder ve `finally` ile temizler (`home.php:435-443`).
3. `HMT_Shell_Cities::language()` / `language_gate()` içindeki köprü, ana sayfa render'ı sırasında `HMT_Shell_Home::banner_language($id)` sonucunu döndürür.
4. Bu köprü olmadan:
   - `hmt-central-banner.php:665-668` içindeki `national_lang` boş kalır; ana sayfa ulusal/aylık banner'ı render edilmez.
   - `motion-city.php:6-7` ulusal affiliate teklifleri boş kalır.
   - `hmt-footer-bridge` ve `hmt-places-fullwidth` gibi `HMT_Shell_Cities::language()` tüketicileri etkilenebilir.
5. Şehirler sayfasında `HMT_Shell_Home::language()` ön sayfa/Polylang korumalı olduğu için `home.php` Şehirler çıktısına karışmaz; yine de köprü sözleşmesi korunur.
6. Teşhis çıktısındaki `home_bridge.shell_requires_home` ve `home_bridge.home_include` değerleri `true` olmalıdır.

**Yasak:** `cities.php` veya `hmt-shared-design-shell.php` dosyasını onaylı eski sürümle bütünüyle değiştirmek. Bu, ana sayfa banner/affiliate/footer/places davranışını bozar.

## 5. Bu dalın kontrollü değişiklikleri

### 5.1 81 il düğme hizalaması

- Yalnız `cities.css` içindeki `.hmt-city-links`, `.hmt-city-button` ve `.ht-region-text/.ht-region-foot` blokları değişti.
- Düğmeler `display:grid` ve `repeat(3, minmax(0, 1fr))` ile eşit izlere oturuyor; satırlar `grid-auto-rows: 2.75rem` ile sabit.
- Her düğme `width:100%`, `height:100%`, `min-height:2.75rem`, ortalı metin ve `line-height:1.08` kullanıyor. Uzun il adları `overflow-wrap:anywhere` ile kırılabiliyor.
- "Rehber yayında değil" etiketi artık satır içi (`display:inline`, `.55rem`) ve sabit satır yüksekliğini büyütmüyor.
- Bölge kartları `align-items:stretch` ile eşit yüksekliğe getiriliyor; metin alanı flex column ve `İller` bloğu `margin-top:auto` ile kartın altına hizalanıyor.
- Masaüstünde 3 sütun; 550px altında 2 sütun.

**Gerçek yerleşim ölçümü (WebKit, Tienne yüklü, 81 düğme):**

| Görünüm genişliği | Bölge kartı sütunu | İl düğmesi sütunu | Düğme genişliği | Düğme yüksekliği | Taşma | Sayfa yatay taşması |
|---:|---:|---:|---:|---:|---:|---:|
| 320 px | 1 | 2 | 108.6 px | 44 px | 0 | Yok (320/320) |
| 390 px | 1 | 2 | 143.6 px | 44 px | 0 | Yok (390/390) |
| 768 px | 2 | 3 | 99.6 px | 44 px | 0 | Yok (768/768) |
| 1024 px | 3 | 3 | 83.5 px | 44 px | 0 | Yok (1024/1024) |
| 1440 px | 3 | 3 | 109.4 px | 44 px | 0 | Yok (1440/1440) |

- Her genişlikte 81 düğmenin tamamı aynı yükseklikte ve her bölge bloğu içinde aynı genişliktedir; hiçbir düğmede metin taşması yoktur. Uzun adlar ve "yayında değil" etiketi satır yüksekliğini değiştirmez.
- Renkler, motifler, Tienne, fotoğraflar, başlıklar, açıklamalar, kartlar, şehir sıraları ve bağlantılar değişmedi.
- Ana sayfada 81'li düğme ızgarası yok; şehir seçimi merkezî harita iframe'i ile yapılıyor. Haritanın `#city-results button` stilleri zaten `display:block; width:100%;` ve tutarlı. Bu nedenle ana sayfada ek CSS değişikliği yapılmadı; yeni bir 81'li ızgara eklemek yeniden tasarım olurdu.

### 5.2 Dış fotoğraf kaynakları ve öncelik sırası

`memorable-places` içindeki iki dış hotlink hedeflendi:

- `keyifkurdu.com` — Van Gölü/Akdamar
- `www.yaserturizm.com` — Safranbolu

Fotoğraf önceliği (yüksekten düşüğe):

1. **HMT Tasarım Merkezi (Gezilecek Yerler kapak medyası):** `hmt_cities_memorable_photo_url` filtresi `HMT_Shell_Cities::design_center_photo()` üzerinden `hmt_places_media_overrides[il]['_cover']` değerini okur.
2. **HMT Merkezi Harita fotoğraf yönetimi:** İlin `hmt_cmap_city_overrides[code][image_id]` değeri varsa ve `hmt_cmap_public_image_url()` güvenli bir URL üretirse o kullanılır. Bu, mevcut "Şehir Fotoğrafı" yönetim ekranından değiştirilebilir.
3. **Harita arşivi güvenli yedek:** `hmt-central-map/frontend/assets/cities/tur065.jpg` (Van/Akdamar) veya `tur078.jpg` (Safranbolu) okunabilirse kullanılır.
4. **Özgün arşiv fotoğrafı:** Hiçbiri yoksa eski dış hotlink korunur; kırık görsel üretilmez.

**Filtrenin Tasarım Merkezi'ne gerçek bağlantısı (kaynak kanıtı):**

- `plugins/hmt-shared-design-shell/includes/cities.php:766` → `add_filter('hmt_cities_memorable_photo_url', array('HMT_Shell_Cities', 'design_center_photo'), 10, 3);`
- `plugins/hmt-shared-design-shell/includes/cities.php:286` → `design_center_photo()`, `hmt_places_media_overrides()` (veya aynı `hmt_places_media_overrides` option'ı) içinden ilin `_cover` medya ID'sini okur.
- `plugins/hmt-zonguldak-places-data/hmt-zonguldak-places-data.php:20` → `hmt_places_media_overrides()` köprüsü.
- `plugins/hmt-design-center/includes/central-content-management.php:334` → `hmt_dc_cm_cover_set()`, Zonguldak dışındaki illerde Gezilecek Yerler kapağını `hmt_places_media_overrides[$city]['_cover']` olarak yazar. Bu değer Tasarım Merkezi'nin Görseller sekmesinden seçilir.

Yani filtre ölü bir kanca değildir: aynı option'ı Tasarım Merkezi yazar, Şehirler okur. Tasarım Merkezi seçimi varsa harita arşivinden önce gelir.

- Medya arşivi taraması (462 erişilebilir öğe): `akdamar`, `safranbolu`, `van gölü` için uygun kayıt **yok**. Karabük için `karabuk-gezilecek-yerler.webp` var; ancak gerçek Safranbolu fotoğrafı olmadığı için kullanılmadı.
- Harita arşivi dosyaları: Van `tur065.jpg` 1024×704, SHA-256 `6e3cb6bb9c7c87971fcdbe5af0d2e27e1a97ad29e98ae7f64f07fe5d791bd32c`; Karabük `tur078.jpg` 1024×704, SHA-256 `5c11cfbf61d1b71197ee32a66fadf2e6e7a1eb3c0a1d3e5201dbca6e79909b67`. İkisi de staging'de HTTP 200 ve `image/jpeg`.
- Bu iki JPG bu Git dalında **izlenmiyor**; staging'deki mevcut `hmt-central-map` çalışma dosyalarıdır. Hedefli kurulum her iki dosyanın okunabilir olmasını şart koşar.
- Override yalnız `PHOTO_OVERRIDES` dizisindeki `van` ve `karabuk` için çalışır; diğer 10 anıtsal yer fotoğrafı ve tüm diğer görseller değişmez.

### 5.3 Sessiz fallback teşhisi ve kabul koşulları

- `render()` içindeki altı sessiz `return $fallback` noktası `self::blocked($reason, ...)` üzerinden `hmt_cities_render_blocked` action'ını tetikler. Varsayılan dinleyici yoktur; ziyaretçi çıktısı değişmez.
- `HMT_Shell_Cities::diagnose()` artık **WP-CLI zorunlu değildir**: WP-CLI varsa `wp hmt cities diagnose`, yoksa düz PHP CLI ile `php tools/cities-diagnose.php` çalışır. Web isteğinde guard nedeniyle hiç çalışmaz ve çıktı üretmez.
- Komutlar:
  - `wp hmt cities diagnose --id=1738`
  - `wp hmt cities diagnose --id=1519`
  - `php tools/cities-diagnose.php --id=1738`
  - `php tools/cities-diagnose.php --id=1519 --lang=en`
- **Başarı yalnız "fallback oluşmadı" değildir.** `ok: true` için tüm kabul koşulları gerekir:
  - `cities_view = 1`
  - `editorial_sections = 13`
  - `banner_cards = 6` (üst 3 + alt 3)
  - `banner_top = 3`, `banner_bottom = 3`
  - `map >= 1`
  - `footer >= 1`
  - `home_monthly_leak = 0`
  - `home_active_leak = 0`
- İstenen dil (`--lang`) ile çözümlenen dil uyuşmazsa `ok: false` döner, `render_gate.reason = language_mismatch:requested=...:resolved=...` olur ve render hiç çalışmaz. Örnek: `--id=1738 --lang=en` başarı veremez.
- Çıktı: `language_gate.reason`, `language_matches`, `render_gate.reason`, `last_block_reason`, `assets`, `home_bridge`, `photo_overrides.effective_source`, `markers`, `acceptance`.
- Bölüm ve banner sayıları mümkün olduğunda DOM üzerinden sayılır; inline CSS içindeki sınıf adları yanlış sayılmaz.
- İsteğe bağlı log: yalnız `wp-config.php` içinde `define('HMT_CITIES_DIAGNOSTIC', true);` tanımlanırsa çalışır; aynı reason/ID/dil için saatte en fazla bir kez yazar. Varsayılan olarak tamamen sessizdir.

### 5.4 Hedefli kurulum ve geri dönüş

- `CITIES/kurulum-hedefli.sh` (pakette kök dizinde) yalnız şu üç dosyayı yönetir:
  - `wp-content/plugins/hmt-shared-design-shell/includes/cities.php`
  - `wp-content/plugins/hmt-shared-design-shell/assets/cities.css`
  - `wp-content/plugins/hmt-shared-design-shell/tools/cities-diagnose.php` (yeni)
- **Gerçek staging BASE değerleri** (V1 adayının değil, sunucudaki mevcut dosyaların):
  - `cities.php`: `2189af1cf16177aa2cd61f58d7af59ed294e2c89128c5190664ae65fccd1d712`
  - `cities.css`: `0010c5cce10b372b8e9fd3907b0abb66ac4c274bae574c52120fa85ee19dd3f1`
  - Paket sonrası: `cities.php` `4d825226337540a36301ac05353fa67bfff553c7f1dcf1633b87f78a067933cd`, `cities.css` `2b9a630e31d52a0938fbb06375713557eece305280957a69f321aee3f44a91db`, `cities-diagnose.php` `fda07ff22feae959971874674d53e95a01785e3d4bdfd1254a40f26509863152`.
- **Staging kimliği zorunlu:** fiziksel kök `/home/hellomyt/public_html/hmt-test`, `DB_NAME=hellomyt_hmttest`, `table_prefix=wpjm_`, `home/siteurl=https://staging.hellomyturkiye.com`, `blog_public=0` (noindex). Herhangi biri uyuşmazsa betik hiçbir yazma yapmadan durur; canlıya kurulum engellenir.
- Kullanım:
  - `./kurulum-hedefli.sh --root /path/to/wordpress --check`
  - `./kurulum-hedefli.sh --root /path/to/wordpress --apply`
  - `./kurulum-hedefli.sh --root /path/to/wordpress --rollback /path/to/backup`
- `--check` şunları doğrular: staging kimliği, sunucudaki iki dosyanın BASE hash'leri, `cities.js`/`cities-content.json` onaylı hash'leri, ana sayfa include'u, `banner_language` köprüsü, iki harita fotoğrafının okunabilirliği, paket dosyalarının "sonra" hash'leri ve zorunlu `php -l` lint'i.
- `--apply`:
  - Atomik `mkdir` kilidi alır; aynı anda ikinci kurulum/geri dönüş çalışamaz.
  - Yalnız iki mevcut dosyayı `$HOME/.hmt-cities-backups/<zaman damgası>/` altına yedekler. Yedek kökü `public_html` içindeyse durur.
  - Dosyaları geçici ada yazıp `mv` ile atomik değiştirir, hash'leri ve `php -l` sonucunu doğrular.
  - Yedekleme sonrası herhangi bir hata olursa EXIT tuzağı otomatik geri dönüş yapar.
  - Veritabanına, cache'e, başka eklentiye dokunmaz.
- `--rollback` yazmadan önce **tüm yönetilen dosyaların** hash'lerini doğrular: yedek `cities.php/css` BASE ile, kurulu `cities.php/css` bilinen BASE veya TO ile, `cities-diagnose.php` TO ile eşleşmelidir. Beklenmeyen bir hash varsa hiçbir şeyi ezmez.
- Betik geçici bir WordPress kökünde (yerel stub'larla) `--check → --apply → --rollback` ve kasıtlı hata sonrası otomatik geri dönüş olarak sınandı; sunucuda çalıştırılmadı.

## 6. Korunacak çıktı sözleşmesi

Deploy sonrası Şehirler TR/EN için beklenen:

- HTTP 200, `hmt-cities-view` = 1.
- `data-cities-section` = 13; sıra:
  `story, regions, travel-styles, memorable-places, civilizations, nature, routes, seasons, food, local-life, local-products, travel-guide, responsible-travel`.
- 89 kart/article; 7 bölge, 12 anıtsal yer, 7 mutfak, 16 seyahat rehberi.
- Üst 3 + alt 3 banner kartı.
- Harita iframe'i ve `/wp-json/hmt-map/v1/cities` 200.
- Footer, TR/EN menü, Tienne, 130 ornament referansı, `hmt-dc-food-heading`.
- `hmt-home-monthly` ve `hmt-home-active` Şehirler HTML'inde **0** olmalı (ana sayfa köprüsü sızmamalı).
- Van/Karabük kartlarında en yüksek öncelikli kaynak; varsayılan durumda `tur065.jpg` / `tur078.jpg`; `keyifkurdu.com` ve `yaserturizm.com` yalnız hiçbir yedek yoksa korunur.
- Ana sayfada `hmt-home-active`, `hmt-home-monthly` ve 3 banner kartı korunmalı.

## 7. Doğrulama kontrol listesi

1. `wp hmt cities diagnose --id=1738` veya `php tools/cities-diagnose.php --id=1738` → `ok: true`.
2. `wp hmt cities diagnose --id=1519` veya `php tools/cities-diagnose.php --id=1519 --lang=en` → `ok: true`.
3. `acceptance.editorial_sections`, `banner_top`, `banner_bottom`, `map`, `footer`, `home_*_leak` → tümü `true`.
4. Negatif dil testi: `--id=1738 --lang=en` → `ok: false`, `render_gate.reason` `language_mismatch` ile başlar; render çalışmaz.
5. `photo_overrides.van.effective_source` ve `karabuk.effective_source` → `design_center_filter`, `central_map_managed`, `map_archive` veya `original_archive`; asla kırık URL değil.
6. `home_bridge.home_class`, `banner_language_method`, `home_include`, `shell_requires_home` → `true`.
7. Şehirler TR/EN normal ziyaretçi (çerezsiz, parametresiz) → 200 + 13 bölüm.
8. Ana sayfa TR/EN → `hmt-home-monthly` + 3 kart.
9. `curl -I` ile `tur065.jpg` ve `tur078.jpg` → 200, `image/jpeg`.
10. Rendered Şehirler HTML'inde dış hotlink yok; diğer 47 görsel 200.
11. 320/390/768/1024/1440 px: il düğmeleri eşit genişlik/yükseklik, taşma yok (bkz. 5.1 ölçümleri).
12. `kurulum-hedefli.sh --check` → `CHECK OK` (staging kimliği + zorunlu PHP lint); uygulama ayrı onayla.

## 8. Geri alma sınırı

- **Yanlış:** `cities.php` veya `hmt-shared-design-shell.php` dosyasını onaylı eski sürümle değiştirmek.
- **Doğru:** `kurulum-hedefli.sh --rollback <yedek>` ile yalnız bu paketin değiştirdiği iki dosyayı geri al ve yeni teşhis aracını kaldır. Betik yazmadan önce yedek ve kurulu tüm dosyaların hash'lerini doğrular; beklenmeyen bir hash varsa hiçbir şeyi ezmez. Ana sayfa köprüsü ve `require_once` yerinde kalır.
- `cities.js` ve `cities-content.json` onaylı sürümden farklıysa önce hash doğrula; içerik değişikliği varsa körü körüne geri yükleme.
- Sağlık ailesi (`hmt-health-*`) ve Tatil Planlayıcı bu manifestin kapsamı dışındadır; dokunulmaz.

## 9. Dağıtım sınırı

- Bu dal sunucuya uygulanmadı.
- Global staging kilidi (`staging_base_path()`, host kontrolü) kaldırılmadı.
- Canlı siteye dokunulmadı; canlı hâlâ ayrı eski WordPress kurulumudur.
- Cache temizlenmedi, veritabanı değiştirilmedi, hiçbir şey kurulmadı.
- Canlıya geçiş ancak ayrı onay, hash doğrulaması ve smoke test ile yapılır.
- Yeni eklenti veya yeni merkezî sistem oluşturulmadı; tüm değişiklikler mevcut shell, central-map ve mevcut Tasarım Merkezi entegrasyon noktaları içindedir.
