# Şehirler TR/EN aday kayıt ve doğrulama

- Kurulu önceki sürüm ve geri dönüş kaydı: `4cf4e08166d2501a7efa548d962c953ffe371598`, `CITIES/KABUL.md`.
- Son aday kaynakları: `bbbefa1aeacc81b031b486532850fa378892cfad`, `CITIES/staging-source/wp-content/plugins/`.
- `cities.php` son yerel düzenlemesi kaydedildi. Ulusal vitrindeki temsilî işletmeler kaldırıldı. Atanmamış yuvalar mevcut boş kart üreticisine dönüyor.
- Ortak kapsam koruması: Şehirler kimlikleri 1738 ve 1519, karşılıklı Polylang eşleşmesi ve doğrulanmış staging ana makinesi. Restoranlar CSS'inde yalnız Şehirler seçicisi genişletildi. O seçici çıkarıldığında önceki Restoranlar kaynağı birebir eşleşti. Mevcut Zonguldak affiliate kapsamı ve banner dalı korunuyor.

## Test durumu

- Önceki yerel PHP 8.3.36 sözdizimi kontrolleri ve örnek veriyle iki dilde 15/15 yapı kontrolü yeniden çalıştırılmadı. İkinci kontrol tek H1, 7 bölge, 12 destinasyon, 9 rota, 4 mevsim, 6 ulaşım kartı, ortak arama ve harita yerleşimini kapsadı.
- Temsilî kartların kaldırılmasından sonra yalnız değişen banner PHP dosyası PHP 8.3.36 ile yeniden ayrıştırıldı ve geçti.
- Staging kurulumu ve doğrudan Chrome kabulü tamamlandı. Kullanıcı görsel onayı 5 Aralık 2026 tarihinde verildi.
- Staging erişimi sağlandığında adayın yedi dosyasından mevcut olanları önce sunucunun özel yedek dizinine kopyala ve hashlerini doğrula. Yeni `hmt-shared-design-shell/data/cities-content.json` dosyasının başlangıçta bulunup bulunmadığını kaydet. Geri dönüşte yedek dosyaları geri yükle ve başlangıçta bulunmayan dosyayı özel yedek klasörüne taşı. Kurulum sadece doğrulanmış staging eklenti kökünde yapılmalı.

## Ayrı bekleyen doğrulamalar

- Editoryal: Yerel gezi ayrıntıları, mevsimsel hasat ve etkinlik tarihleri, ziyaret ve ulaşım koşulları. Resmî UNESCO, Kültür Portalı, BTK, Dışişleri ve mevzuat kaynakları üzerinden yapılan hedefli kontroller tüm metin için tam doğrulama sayılmadı.
- Fotoğraflar: Aday, mevcut onaylı fotoğrafları kullanır. Yeni bölümlere eklenecek fotoğrafların konu eşleşmesi ve kullanım hakları ayrıca doğrulanacak.

## Staging kurulumu ve Chrome kabulü

- Kaynak aday `bbbefa1aeacc81b031b486532850fa378892cfad`. Staging WordPress ortamı doğrulandı. Mevcut altı dosyanın hash'leri önceki kayıtla eşleşti. Yeni JSON hedefinin önceki sürümde bulunmadığı doğrulandı.
- Geri dönüş dizini `/home/hellomyt/HMT-CITIES-FINAL.8QcChB9Z/`. Özgün dosyalar eklentiye göre aynı göreli yollarla `before/` altında. `sha256.json` önceki ve yeni değerleri, `install.log` kurulum sonucunu içeriyor. PHP staging lint 4/4. Kurulumdan sonra aşağıdaki yedi SHA-256 değeri 7/7 eşleşti.
- Geri dönüş gerekirse yalnız `/home/hellomyt/public_html/hmt-test/wp-content/plugins/` altında `before/` dosyalarını göreli yollarında atomik olarak geri yükle. Yeni `hmt-shared-design-shell/data/cities-content.json` dosyasını yedek dizinine taşı. `sha256.json` içindeki önceki değerleri doğrula. Veritabanı geri yüklemesi gerekmiyor.
- Chrome 320/390/768/1440 px, TR/EN toplam sekiz görünüm. Belge genişlikleri sırasıyla 305/375/753/1425 px ve aynı değerlerde kaydırma genişliği. Her iki dilde 13 editoryal bölüm aynı sırada, 30 mevcut fotoğraf adresi aynı, 7 bölge, 12 destinasyon, 4 mevsim, 6 ulaşım kartı, 9 rota. Kalan editoryal ve görsel lisans doğrulamaları yukarıda ayrı tutuluyor.
- Chrome'da ortak menü bölüm hedefleri, footer araması, Tienne, bordo #A3263A, krem başlık panelleri, işlemeli madalyon ve arabesk ayırıcılar gözlendi. 1440 px TR gastronomi paneli ve 390 px EN bölge paneli ekran görüntüsüyle incelendi. Başlık ölçümlerinde taşma görülmedi.
- Ara ve Search gerçek düğme tıklamaları Ankara için sırasıyla `/?s=Ankara` ve `/en/?s=Ankara` adreslerine ulaştı. 81'er benzersiz seçici hedefi staging ve ilgili dil kapsamıyla eşleşti. EN Business Login `/en/business-login/` adresini gösterdi. Her dilde üst ve alt üçlü boş vitrin ve ardından mevcut harita ile footer gözlendi. İki harita da 81/81 yükledi. Staging noindex iki sayfada mevcut.
- [Şehirler TR](https://staging.hellomyturkiye.com/sehirler/) ve [Cities EN](https://staging.hellomyturkiye.com/en/cities/) Chrome'da açıldı. Son sekme sabitleme isteğini Chrome eklentisi güncelleme uyarısıyla reddetti. Canlı ortama işlem yapılmadı.

## Aday SHA-256

```text
56d2bde643759ac5e087815a2350141800553508c2379a3196b4d71fa99f3fc1  hmt-shared-design-shell/includes/cities.php
401354b4a66370ca2e92f4fb4df05c5581d17511b4e5a1a1391581e18a137436  hmt-shared-design-shell/assets/cities.css
da41be665b88e7055c4b5a061d68e665a28bd4b2f8df2da689d5756b8086ad46  hmt-shared-design-shell/hmt-shared-design-shell.php
1efc1656882131f4659356323edef64a8c80f2d17aaebffcbe97d8f5833ef9bd  hmt-shared-design-shell/data/cities-content.json
6915bc84f294cbc0eaa13275354b9013f45692d59088421955926238850421d8  hmt-design-center/assets/restaurant-ornaments.css
322c2216bc5b092c938aa5f34bf53901ba32edc07b3cc8ad58da2c1304aedbd8  hmt-central-core/modules/integrated-pilot/includes/motion-city.php
b0fb7634e94afa4f4a8ae83beeef5863f6b741c3e37fa6e5c066d0040c8d603f  hmt-central-banner/hmt-central-banner.php
```


## Son görsel düzeltmeler

Staging kaynak kaydı `beb3b1be883b8cff9c08f3321cfbcafaaa7fd7b6`. Önceki kurulum ve kabul için `cb7a701a2dcb76973ef5ba7b472a3f3ac57f94a9` kaydına bakın. Son düzeltme yalnız Şehirler TR/EN kapsamındadır.

- Geri dönüş dizini `/home/hellomyt/HMT-CITIES-VISUAL.TiIxxdCk/`. SHA-256 değerleri `sha256.json` dosyasındadır. Dört eski kaynağın özgün kopyaları `before/` altındadır. Beşinci dosyanın özgün kopyası `before-followup/hmt-shared-design-shell/hmt-shared-design-shell.php` altındadır. Geri dönüşte bunları yalnız staging eklenti dizinindeki aynı göreli yollara geri yükleyin. `before-followup` altındaki ara `cities.php` dosyasını tam geri dönüşte kullanmayın. Bu tura ait aktarma ve kurulum geçicileri kaldırıldı. Yedekler ve ilk kurulum günlüğü korundu.
- Son sunucu hash kontrolü 5/5. Değişen PHP dosyaları staging sözdizimi denetiminden geçti. Şehirler’e özel CSS önbellek anahtarı dosya zamanı ile güncelleniyor.
- Gerçek Chrome TR/EN, 1440/768/390 px. Düzen 3/2/1 sütun. Altı ilgi kartı, 12 tatil tarzı, 8 medeniyet kartı, 3 görselli doğa kartı ve korunan kuş gözlemi notu, 9 numaralı rota, 7 yerel yaşam, 9 ürün, 10 pratik seyahat ve 8 istatistik kartı. Her dilde 81 bordo bölge düğmesi, iki üçlü ve açıkça etiketli örnek işletme vitrini, iki mevcut sponsorlu ulaşım bağlantısı gözlendi. Aynı 64 yeni kart/vitrin görsel öğesi iki dilde eşleşti. Mevcut arşivden doğrulanabilen tek yerel görsel tekrar kullanımı ve diğer alanlarda mevcut tematik çizimler. Yatay taşma görülmedi. Bölüm aralıkları 48 px masaüstü, 25 px tablet/mobil. Mobil rota ve masaüstü bölge kartları ekran görüntüsüyle incelendi.
- İstatistiklerin mevcut kaynakları `TÜİK 53899`, İçişleri Bakanlığı Valilikler ve Kaymakamlıklar ve UNESCO Türkiye Dünya Mirası sayfası. 922 değeri ilçe kaymakamlığı etiketiyle gösterildi. Yeni doğrulanmamış fotoğraf eklenmedi. Mevcut fotoğraflar korundu. Gerçek işletme ataması bulunmayan yuvalardaki örnekler Directorist kaydı veya sponsor statüsü oluşturmaz.
- [Şehirler TR](https://staging.hellomyturkiye.com/sehirler/) ve [Cities EN](https://staging.hellomyturkiye.com/en/cities/) Chrome’da açık bırakıldı. Kullanıcı görsel onayı kaydedildi.

```text
8b28971cf14203b38928e3859d82acb1259bfaf86a84c9a86cf7015844f2e2c9  hmt-shared-design-shell/includes/cities.php
0010c5cce10b372b8e9fd3907b0abb66ac4c274bae574c52120fa85ee19dd3f1  hmt-shared-design-shell/assets/cities.css
6a733467c92603c1eeeb193953713e0f1561df47a2fb1f869dd7a39c3086b611  hmt-shared-design-shell/data/cities-content.json
54725bc875f157e91d3727dc35dc384974e6343491a4d4e72046f57b9996f3e9  hmt-central-banner/hmt-central-banner.php
dd51d50041afd60b5a3a4ab13bf01e3201e3951a3638f0e2fedebb9423825f4d  hmt-shared-design-shell/hmt-shared-design-shell.php
```


## Kullanıcı görsel onayı · 5 Aralık 2026

- Kabul referansı `8cb19e08ffa8f6b34653b06958066560f5bcbc44`. Kullanıcı Şehirler TR/EN sayfalarının mevcut genel tasarımını, süslemelerini, konu başlıklarını ve içerik yerleşimini onayladı. Onaylanan staging tasarımı korunacak.
- Banner tasarımları daha sonra tüm site için merkezî olarak düzenlenecek.

### Yayın öncesi açık işler

- **Editoryal bilgiler.** Yerel gezi ayrıntılarını, etkinlik ve mevsimsel hasat tarihlerini, ziyaret ve ulaşım koşullarını güncel resmî kaynaklarla doğrula.
- **Fotoğraflar.** Kalan görsellerin konu ve destinasyon eşleşmesini, kullanım haklarını ve gerekiyorsa kaynak atfını doğrula.

Bu kayıt yalnız kullanıcı görsel onayını ve kalan işleri belgeler. Canlı yayın onayı verilmedi.
