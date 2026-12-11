# Tatil Planlayıcı ortak motoru + Bartın TR/EN

## Amaç

Zonguldak Tatil Planlayıcı'nın onaylı tasarımını ve davranışını koruyup tek bir
ortak PHP/JS motoru çıkarmak; ardından Bartın'ı doğrulanmış yerel verilerle,
Zonguldak sızıntısı olmadan TR/EN olarak yayına hazırlamak.

## Dal ve çalışma alanı

- Bağımsız worktree: `/Users/suki/HMT-HOLIDAY-PLANNER`
- Dal: `feature/hmt-shared-holiday-planner`
- Başlangıç: `751f2b9` (HMT Registry staging kurulum/rollback commit'i)
- VibeCode ağacındaki izlenen dosyalar değiştirilmedi.

## Yapılan değişiklikler

### Ortak motor

- `hmt-zonguldak-holiday-bridge.php` 2.0.0: rota çözümü artık
  `HMT_Registry::province_for_page()`, `verified_page_id()`,
  `translation_id()` ve `topic('holiday_planner')` üzerinden yapılıyor;
  sabit sayfa kimlikleri (`6984`/`6985`) kaldırıldı.
- Şehir verisi `assets/cities/{slug}.json` kayıtlarında tutuluyor. Ortak PHP/JS
  içinde şehir adı, rota, ilçe veya mekân sabiti yok. Eklenti dizini ve text
  domain adı tarihsel olarak `hmt-zonguldak-holiday-bridge` kalıyor; bu yalnızca
  bir yol/adlandırma, veri bağımlılığı değil.
- `assets/planner-form.html` onaylı formun birebir tokenize edilmiş halidir.
  Zonguldak'ın eski işaretçi öneki
  `<section class="hmtz-planner" data-hmt-zonguldak-planner="1"` korunur;
  `{{legacy_attributes}}` sınıf adından hemen sonra gelir.
- Şehir JS yapılandırması içerikte inline `<script>` olarak değil,
  `wp_add_inline_script` ile `window.HMT_CITY_PLANNER` olarak veriliyor.
- `planner.js`: rota/ilçe/anahtar kelime/arayüz metinleri şehir kaydından
  okunuyor; gönderim olayı delege edilir, tek dinleyici bağlanır; eksik veya
  uyuşmayan şehir verisinde kapalı başarısız olur.
- `hmt_bridge_content` filtresi (öncelik 9) Bartın'ın onaylı tatil konusunu
  ortak havuza yazmadan sağlar.

### Yerleşim

- `assets/holiday-layout.css` onaylı editoryal hiyerarşiyi (kicker, başlık,
  ipuçları, rota ızgarası, ilçe bloğu, üst banner aralığı) yeniden üretir.
  Yalnızca köprünün kendi ürettiği `.hmt-holiday-generic` sınıflarına ve
  `body.hmt-holiday-city` kapsamına uygulanır.
- Tasarım katmanı daha önce bir yerleşim ürettiyse
  (`<!-- hmt-dc-holiday-layout-v1 -->`) köprü adaptörü hiç çalışmaz.
- Köprü adaptörü öncelik `3001`'de çalışır; Design Center `3000`'de kazanır.

### Bartın

- `assets/cities/bartin.json`: 30 rota; merkezdeki doğrulanmış 31 mekân ve
  plaj kayıtlarından üretildi. İlçeler: Merkez, Amasra, Ulus, Kurucaşile.
- Yemek/konaklama metinleri işletme adı, fiyat, süre veya müsaitlik
  uydurmadan genel ifadelerle yazıldı; yetersiz veri dürüstçe belirtilir.
- TR/EN konu kaydı, yerleşim metinleri ve kaynaklar şehir kaydında; ortak
  havuz parçaları ve VibeCode içerik dosyaları değiştirilmedi.

## Korunan Zonguldak davranışı

- Form işaretçisi, `id="hmtZCreatePlanBtn"`, 1–30 gün seçenekleri, gün
  şablonu, ilçe gruplaması, tekrar etmeyen rota seçimi, akordeonlar ve
  afiliye bağlantı akışı korundu.
- Eski motor ile yeni motor 64 senaryoda karşılaştırıldı (TR/EN ×
  1/3/7/15/30 gün × tüm tarz/ilgi/konaklama/bütçe/ulaşım/seyahat grubu
  seçenekleri): üretilen plan HTML'i birebir aynı.
- Design Center'ın Zonguldak tatil yerleşimi hâlâ öncelikli; köprü onun
  çıktısını değiştirmiyor.

## Testler

| Test | Komut / yöntem | Sonuç |
| --- | --- | --- |
| JS sözdizimi | `node --check planner.js` | geçti |
| Şehir JSON doğrulaması | 30 rota, ilçe, TR/EN onaylı konu, HTTPS kaynak | geçti |
| Planner DOM matrisi | `tests/planner-dom.test.js` (jsdom) | geçti |
| Zonguldak regresyonu | `tests/zonguldak-regression.test.js` (64 karşılaştırma) | geçti |
| PHP sözdizimi | `php-parser` ile statik ayrıştırma | geçti |
| PHP yerleşim adaptörü | `tests/php/layout-adapter-test.php` (PHP 7.4.33, wasm CLI) | geçti |
| Bash sözdizimi | `bash -n PAKET/kurulum-tatil-planlayici.sh` | geçti |
| Kurulum/geri dönüş mantığı | sandbox: seçmeli geri yükleme/kaldırma, ret senaryoları, kimlik hataları, yedek | 24 kontrol geçti |
| WordPress entegrasyonu | wp-load + gerçek sayfalar | çalıştırılamadı: bu ortamda WordPress yok |
| Gerçek tarayıcı | Chrome headless | çalıştırılamadı: Chrome bu ortamda çöküyor |
| Mobil/masaüstü görsel | gerçek tarayıcı | çalıştırılamadı |

Not: DOM testleri gerçek tarayıcı testi değildir. PHP testi gerçek bir PHP
7.4 yorumlayıcısında (WebAssembly CLI) çalıştırıldı; WordPress entegrasyonu,
görsel ve mobil/masaüstü doğrulaması kurulum sonrası tarayıcıda yapılmalıdır.

## Kurulum paketi

`PAKET/`:

- `kurulum-tatil-planlayici.sh` — yalnızca
  `wp-content/plugins/hmt-zonguldak-holiday-bridge` dizinini yönetir;
  staging kimliği (fiziksel yol, veritabanı, tablo öneki, `get_option('home')`,
  `get_option('siteurl')`, noindex) doğrulanır, `--check` / `--apply` /
  `--rollback` desteklenir, yedek `public_html` dışına alınır, hata halinde
  otomatik geri dönülür.
- `BASE.sha256` — paket öncesi sunucu dosyalarının özetleri; sunucuda zaten
  bulunan `assets/planner-form.html` de yedeklenen ve geri yüklenen tabana
  dahildir.
- `SHA256SUMS` — paketle kurulacak dosyaların özetleri.

Geri dönüş yalnızca bu paketin değiştirdiği (PHP, `planner.js`,
`planner-form.html`) veya kaldırdığı (`routes.js`) dosyaları geri yükler ve
paketin oluşturduğu dosyaları kaldırır; eklenti dizini toptan kopyalanmaz.
Dönüş öncesinde yedek kaynakları ve mevcut dosya özetleri doğrulanır; kısmi
bir durumda ya da sonraki değişikliklerin üzerine yazma riski varsa işlem
reddedilir. WordPress PHP bootstrap hatası verirse otomatik dönüş, fiziksel
staging yolu ve yedek özetleri doğrulanmış olmak koşuluyla devam eder.

Bu paket **kurulmadı**; staging'e uygulanmadı ve LiteSpeed ayarlarına
dokunulmadı.

## Ortak kaynak çakışmaları (kayıt)

1. **Design Center tatil adaptörü** yalnızca Zonguldak'ı tanır (sabit form
   öneki ve `Tatil Planlayıcı · Zonguldak` başlığı). Bartın bu adaptörden
   geçmez; köprünün genel yerleşimi kullanılır. Köprü adaptörü aynı içerikte
   ikinci kez çalışmaz.
2. **Ortak havuz**: `holiday_planner/part-05.json` içinde Zonguldak kaydı
   duruyor; Bartın kaydı havuza yazılmadı, `hmt_bridge_content` ile
   sağlanıyor. `hmt_bridge_content` sırası: çekirdek onaylı içerik 8, havuz
   9, köprü 9, çekirdek köprü 10; hepsi mevcut diziyi aynen döndürür.
3. **LiteSpeed**: JS geciktirme hariç tutma listesindeki eski
   `routes.js` yolu kaldırıldı; `planner.js` korunuyor. LiteSpeed
   ayarlarına müdahale edilmedi.
4. **Registry**: Şehir yönlendirmesi yalnızca Registry/Polylang üzerinden;
   sabit sayfa kimliği kalmadı.

## Bartın sayfa yüzeyi

- Hiçbir yeni WordPress sayfası/eklentisi oluşturulmadı, hiçbir sayfa
  değiştirilmedi.
- Registry'de Bartın kökleri TR `7349`, EN `7351`; 21 konu tanımlı.
- Onaylı 44 Bartın sayfasının canlı dökümü bu ortamdan ağ erişimi olmadığı
  için sunucuya karşı yeniden sayılamadı; sayfa envanteri bu paketle
  değişmiyor.

## Sıradaki adımlar

1. Paketi staging'e `--check` ile doğrula, onay sonrası `--apply` ile kur.
2. WordPress entegrasyon testlerini ve gerçek tarayıcı (mobil/masaüstü)
   kontrollerini çalıştır.
3. Bartın TR/EN ve Zonguldak regresyonunu canlı staging sayfalarında doğrula.
4. Ancak sonrasında G18'e geç.
