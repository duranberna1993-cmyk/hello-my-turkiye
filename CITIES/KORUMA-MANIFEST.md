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
| `plugins/hmt-shared-design-shell/includes/cities.php` | Şehirler renderer'ı + ana sayfa köprüsü + hedefli teşhis | `8b28971cf14203b38928e3859d82acb1259bfaf86a84c9a86cf7015844f2e2c9` | `5770dcf6bcea6ddd80fc0e71068d4f0865b6cd636d09fdc6a54203c8f9177780` | Onaylı taban + gerekli köprü + bu dalın kontrollü eklemeleri. Dosyayı eski sürümle değiştirme. |
| `plugins/hmt-shared-design-shell/hmt-shared-design-shell.php` | Ortak kabuk; `home.php` include'u | `dd51d50041afd60b5a3a4ab13bf01e3201e3951a3638f0e2fedebb9423825f4d` | `83a0ec5d690df3b31c48198b7d3bbada90d91ec74ea502e2ab97dfa8145862e9` | Tek fark `require_once includes/home.php`. Bu satır korunur. |
| `plugins/hmt-shared-design-shell/includes/home.php` | Ana sayfa renderer'ı; `$banner_language` köprüsü | Şehirler snapshot'ında yok | `97b777a9b6f0607a3bd9bff137fbedf7707dd9df822ac903355b3c9495408d33` | Gerekli ana sayfa entegrasyonu. Kaldırma. |
| `plugins/hmt-shared-design-shell/assets/cities.css` | Şehirler tasarımı + 81 il düğme hizalaması | `0010c5cce10b372b8e9fd3907b0abb66ac4c274bae574c52120fa85ee19dd3f1` | `200fba806da0b66ae5544974b26756ef9241ea0b2e9c37e5cf9fedf9ea9a99ed` | Onaylı tasarım + yalnız hizalama bloğu. Renk/motif/font değişmedi. |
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

**Yasak:** `cities.php` veya `hmt-shared-design-shell.php` dosyasını onaylı eski sürümle bütünüyle değiştirmek. Bu, ana sayfa banner/affiliate/footer/places davranışını bozar.

## 5. Bu dalın kontrollü değişiklikleri

### 5.1 81 il düğme hizalaması

- Yalnız `cities.css` içindeki `.hmt-city-links` ve `.ht-region-text/.ht-region-foot` blokları değişti.
- Düğmeler artık `display:grid` ve `repeat(3, minmax(0, 1fr))` ile eşit izlere oturuyor.
- Her düğme `width:100%`, `min-height:2.5rem`, ortalı metin ve eşit satır yüksekliği kullanıyor.
- Bölge kartları `align-items:stretch` ile eşit yüksekliğe getiriliyor; metin alanı flex column ve `İller` bloğu `margin-top:auto` ile kartın altına hizalanıyor.
- Masaüstünde 3 sütun; 550px altında 2 sütun. Uzun il adları satır içinde kırılabiliyor.
- Renkler, motifler, Tienne, fotoğraflar, başlıklar, açıklamalar, kartlar, şehir sıraları ve bağlantılar değişmedi.
- Ana sayfada 81'li düğme ızgarası yok; şehir seçimi merkezî harita iframe'i ile yapılıyor. Haritanın `#city-results button` stilleri zaten `display:block; width:100%;` ve tutarlı. Bu nedenle ana sayfada ek CSS değişikliği yapılmadı; yeni bir 81'li ızgara eklemek yeniden tasarım olurdu.

### 5.2 Dış fotoğraf kaynakları

- `memorable-places` içindeki iki dış hotlink hedeflendi:
  - `keyifkurdu.com` — Van Gölü/Akdamar
  - `www.yaserturizm.com` — Safranbolu
- Medya arşivi taraması (462 erişilebilir öğe): `akdamar`, `safranbolu`, `van gölü` için uygun kayıt **yok**. Karabük için `karabuk-gezilecek-yerler.webp` var; ancak görsel, gerçek Safranbolu fotoğrafı değil, stilize/kompozit bir görsel olduğu için kullanılmadı.
- Bunun yerine HMT Merkezi Harita'nın doğrulanmış il fotoğrafları kullanıldı:
  - Van: `hmt-central-map/frontend/assets/cities/tur065.jpg` — Akdamar Kilisesi + Van Gölü + Süphan Dağı; 1024×704; SHA-256 `6e3cb6bb9c7c87971fcdbe5af0d2e27e1a97ad29e98ae7f64f07fe5d791bd32c`.
  - Karabük: `hmt-central-map/frontend/assets/cities/tur078.jpg` — Safranbolu geleneksel evleri; 1024×704; SHA-256 `5c11cfbf61d1b71197ee32a66fadf2e6e7a1eb3c0a1d3e5201dbca6e79909b67`.
- Her iki dosya da staging'de HTTP 200 ve `image/jpeg` olarak doğrulandı.
- Bu iki JPG bu Git dalında **izlenmiyor**; staging'deki mevcut `hmt-central-map` çalışma dosyalarıdır. Deploy öncesi `photo_overrides.van.readable` ve `photo_overrides.karabuk.readable` mutlaka `true` olmalıdır. Değilse override devre dışı kalır, eski dış hotlink korunur ve deploy kabul edilmemelidir.
- Override yalnız `PHOTO_OVERRIDES` dizisindeki `van` ve `karabuk` için çalışır; diğer 10 anıtsal yer fotoğrafı ve tüm diğer görseller değişmez.
- Dosya okunamazsa override devre dışı kalır ve eski görsel korunur; kırık görsel üretilmez.

### 5.3 Sessiz fallback teşhisi

- `render()` içindeki altı sessiz `return $fallback` noktası `self::blocked($reason, ...)` üzerinden `hmt_cities_render_blocked` action'ını tetikler. Varsayılan dinleyici yoktur; ziyaretçi çıktısı değişmez.
- `HMT_Shell_Cities::diagnose()` yalnız WP-CLI'de çalışır. Ziyaretçiye açık URL, REST route veya HTML çıktısı yoktur. İçerik değiştirmez; gerçek render yolunu çalıştırdığı için mevcut banner transient cache'ini ısıtabilir.
- Komutlar:
  - `wp hmt cities diagnose --id=1738`
  - `wp hmt cities diagnose --id=1519`
- Çıktı: `language_gate.reason`, `render_gate.reason`, `assets`, `home_bridge`, `photo_overrides`, `markers` (13 bölüm, banner kartı, harita, footer, `hmt-home-monthly` sızıntısı).
- İsteğe bağlı log: yalnız `wp-config.php` içinde `define('HMT_CITIES_DIAGNOSTIC', true);` tanımlanırsa çalışır; aynı reason/ID/dil için saatte en fazla bir kez yazar. Varsayılan olarak tamamen sessizdir.
- Teşhis, gerçek render yolunu çağırdığı için "hangi kapı geçti/geçmedi" sorusunu tahminle değil, aynı kod yoluyla yanıtlar.

## 6. Korunacak çıktı sözleşmesi

Deploy sonrası Şehirler TR/EN için beklenen:

- HTTP 200, `hmt-cities-view` = 1.
- `data-cities-section` = 13; sıra:
  `story, regions, travel-styles, memorable-places, civilizations, nature, routes, seasons, food, local-life, local-products, travel-guide, responsible-travel`.
- 89 kart/article; 7 bölge, 12 anıtsal yer, 7 mutfak, 16 seyahat rehberi.
- Üst 3 + alt 3 banner kartı.
- Harita iframe'i ve `/wp-json/hmt-map/v1/cities` 200.
- Footer, TR/EN menü, Tienne, 130 ornament referansı, `hmt-dc-food-heading`.
- `hmt-home-monthly` Şehirler HTML'inde **0** olmalı (ana sayfa köprüsü sızmamalı).
- Van/Karabük kartlarında `tur065.jpg` / `tur078.jpg`; `keyifkurdu.com` ve `yaserturizm.com` **0**.
- Ana sayfada `hmt-home-active`, `hmt-home-monthly` ve 3 banner kartı korunmalı.

## 7. Doğrulama kontrol listesi

1. `wp hmt cities diagnose --id=1738` → `ok: true`, `editorial_sections: 13`.
2. `wp hmt cities diagnose --id=1519` → `ok: true`, `editorial_sections: 13`.
3. `photo_overrides.van.readable` ve `photo_overrides.karabuk.readable` → `true`.
4. `home_bridge.home_class`, `banner_language_method`, `home_include` → `true`.
5. Şehirler TR/EN normal ziyaretçi (çerezsiz, parametresiz) → 200 + 13 bölüm.
6. Ana sayfa TR/EN → `hmt-home-monthly` + 3 kart.
7. `curl -I` ile `tur065.jpg` ve `tur078.jpg` → 200, `image/jpeg`.
8. Rendered Şehirler HTML'inde dış hotlink yok; diğer 47 görsel 200.
9. Masaüstü/tablet/mobilde düğme ızgarası: 3 / 2–3 / 2 sütun; taşma yok.

## 8. Geri alma sınırı

- **Yanlış:** `cities.php` veya `hmt-shared-design-shell.php` dosyasını onaylı eski sürümle değiştirmek.
- **Doğru:** Yalnız bu commit'teki hizalama CSS bloğunu geri al; `PHOTO_OVERRIDES` iki satırını kaldır; teşhis bloğunu kaldır. Ana sayfa köprüsü ve `require_once` yerinde kalır.
- `cities.js` ve `cities-content.json` onaylı sürümden farklıysa önce hash doğrula; içerik değişikliği varsa körü körüne geri yükleme.
- Sağlık ailesi (`hmt-health-*`) ve Tatil Planlayıcı bu manifestin kapsamı dışındadır; dokunulmaz.

## 9. Dağıtım sınırı

- Bu dal sunucuya uygulanmadı.
- Global staging kilidi (`staging_base_path()`, host kontrolü) kaldırılmadı.
- Canlı siteye dokunulmadı; canlı hâlâ ayrı eski WordPress kurulumudur.
- Canlıya geçiş ancak ayrı onay, hash doğrulaması ve smoke test ile yapılır.
- Yeni eklenti veya yeni merkezî sistem oluşturulmadı; tüm değişiklikler mevcut shell ve central-map dosyaları içindedir.
