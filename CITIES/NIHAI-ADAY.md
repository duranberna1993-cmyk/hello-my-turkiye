# Şehirler TR/EN aday kayıt ve doğrulama

- Kurulu önceki sürüm ve geri dönüş kaydı: `4cf4e08166d2501a7efa548d962c953ffe371598`, `CITIES/KABUL.md`.
- Son aday kaynakları: `bbbefa1aeacc81b031b486532850fa378892cfad`, `CITIES/staging-source/wp-content/plugins/`.
- `cities.php` son yerel düzenlemesi kaydedildi. Ulusal vitrindeki temsilî işletmeler kaldırıldı. Atanmamış yuvalar mevcut boş kart üreticisine dönüyor.
- Ortak kapsam koruması: Şehirler kimlikleri 1738 ve 1519, karşılıklı Polylang eşleşmesi ve doğrulanmış staging ana makinesi. Restoranlar CSS'inde yalnız Şehirler seçicisi genişletildi. O seçici çıkarıldığında önceki Restoranlar kaynağı birebir eşleşti. Mevcut Zonguldak affiliate kapsamı ve banner dalı korunuyor.

## Test durumu

- Önceki yerel PHP 8.3.36 sözdizimi kontrolleri ve örnek veriyle iki dilde 15/15 yapı kontrolü yeniden çalıştırılmadı. İkinci kontrol tek H1, 7 bölge, 12 destinasyon, 9 rota, 4 mevsim, 6 ulaşım kartı, ortak arama ve harita yerleşimini kapsadı.
- Temsilî kartların kaldırılmasından sonra yalnız değişen banner PHP dosyası PHP 8.3.36 ile yeniden ayrıştırıldı ve geçti.
- Yedekleme, staging kurulumu ve 320/390/768/1440 px gerçek Chrome kabulü bu adayda henüz yapılmadı. Bağlı Chrome mevcut cPanel sekmesini listelemiyor. Bu aşamaya kadar sunucuda değişiklik yapılmadı.
- Staging erişimi sağlandığında adayın yedi dosyasından mevcut olanları önce sunucunun özel yedek dizinine kopyala ve hashlerini doğrula. Yeni `hmt-shared-design-shell/data/cities-content.json` dosyasının başlangıçta bulunup bulunmadığını kaydet. Geri dönüşte yedek dosyaları geri yükle ve başlangıçta bulunmayan dosyayı özel yedek klasörüne taşı. Kurulum sadece doğrulanmış staging eklenti kökünde yapılmalı.

## Ayrı bekleyen doğrulamalar

- Editoryal: Yerel gezi ayrıntıları, mevsimsel hasat ve etkinlik tarihleri, ziyaret ve ulaşım koşulları. Resmî UNESCO, Kültür Portalı, BTK, Dışişleri ve mevzuat kaynakları üzerinden yapılan hedefli kontroller tüm metin için tam doğrulama sayılmadı.
- Fotoğraflar: Aday, mevcut onaylı fotoğrafları kullanır. Yeni bölümlere eklenecek fotoğrafların konu eşleşmesi ve kullanım hakları ayrıca doğrulanacak.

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
