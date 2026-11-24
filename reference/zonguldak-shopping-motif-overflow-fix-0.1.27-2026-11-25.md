# Zonguldak Shopping — motif taşması düzeltmesi (0.1.27)
**25.11.2026** · **Kapsam:** yalnız `/hmt-test/sehirler/zonguldak/?hmt_konu=shopping`

Kullanıcı, 0.1.26 süsleme düzenlemesinde motiflerin kart ve bannerların sınırından taştığını bildirdi. 0.1.26 ZIP'in gerçek CSS/PHP kaynakları açıldı. 0.1.27'de yalnız `assets/shop-native.css` üzerinde, kapsamı shopping ile sınırlı şu düzenlemeler yapıldı:

- Açılış rehberi, konu kartları, işletme kartları ve iki banner bölümü `position:relative`, `overflow:hidden`, `isolation:isolate` ile güvenli çizim sınırlarına alındı.
- Sorun çıkaran dekoratif `::before` ve `::after` katmanları kapatıldı: açılış SVG katmanı, bannerın büyük köşe motifi, işletme banner kartı üstü motifi, rehber görsel çerçevesi, başlıktaki desen şeridi, işletme görsel pseudo çerçevesi.
- Her rehber metin kartında yalnız 34x34px, işletme kartında 30x30px, banner başlığında 36x36px (mobilde 28x28px) boyutlu SVG motif bırakıldı. Bunlar kapsayıcı içinde kalır.
- Tienne, bordo #A3263A, krem #FFF8F4; mevcut 13 bölüm, işletmeler, üst/alt banner ve footer öncesi alt banner konumu korundu.
- Sürüm `0.1.27` oldu; WordPress CSS cache bust için eklenti sürümü güncellendi. Asıl shopping 0.2.0 ve başka konulara dokunulmadı.

## Test
- `php -l` başarılı, `tinycss2` hata 0, ZIP arşiv testi başarılı.
- Yerel Chromium HTML/CSS düzen testi, **canlı sayfa değil**: 1440px 3 sütun, 820px 2 sütun, 390px 1 sütun. Üçünde de yatay taşma yok; 13 bölüm, görsel sırası ve footer öncesi alt banner korunuyor. Dekoratif pseudo-elementlerin computed content değeri `none`.
- WordPress `wpcom_plugin_upload` ile `/hmt-test` üzerinde **0.1.27 active** doğrulandı.
- WP shopping normal sayfası HTTP 200, tek H1, 13 bölüm, 3 işletme, eksik ALT 0. `hmtshop_probe=qa-20261124` ile **10/10 yes**, bottom_showcase_moved=yes.
- Restoranlar ve Tatil Planlayıcı HTTP 200, shopping başlığı yok.
- **Canlı tarayıcı pikselleri üzerinden son görsel kabul yapılmadı; bitmiş görsel kabul iddia edilmez.**

**Geri alma:** `hmt-shopping-native-bridge-0.1.26.zip` üzerinden yalnız bu köprü eklentisini overwrite=true geri yüklemek veya devre dışı bırakmak.

**Yüklenen ZIP:** `/mnt/data/hmt-shopping-native-bridge-0.1.27.zip`.
