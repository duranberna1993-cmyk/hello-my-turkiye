# Düzce Tatil Planlayıcı R2 son düzeltmesi

Özgün Library arşivinin SHA-256 değeri `40da8c0f2377c96a840aa2bb26ae76fc6ac7cc5e547e98712753b66e92755bcd`. İncelenen Git tabanı `feature/hmt-shared-holiday-planner`, `f4e13da7065406feb90e15fd3dd5d6bcbace8231`. Bu taban R2 kurulumundan önceki eklentiyi içeriyor. Tek dosyalık CLI aracı, staging'de kurulu R2 PHP dosyasında yalnız konu bölümü seçicisini değiştirir.

## HTTP gözlemi

| Kontrol | TR | EN |
|---|---:|---:|
| Temel düzen işareti | 1 | 1 |
| Premium işareti (önce) | 0 | 0 |
| tips, grid, district | 1, 1, 1 | 1, 1, 1 |
| topics (eski kimlik) | 0 | 0 |
| bottom, hero | 1, 1 | 1, 1 |
| Konu sayfasının gerçek keşif bölümü | 1 | 1 |

Girişler [TR](https://staging.hellomyturkiye.com/sehirler/duzce/?hmt_konu=holiday_planner) ve [EN](https://staging.hellomyturkiye.com/en/cities/duzce/?hmt_konu=holiday_planner). TR kaydının SHA-256 değeri `486f56196d03da0e4d5a2ea10dfb1e38285d1a5e1ac3683a2acb0d7eb4484fde`, EN kaydınınki `542501d2dd13c17e0ef607508b28a9711e719bd6dd42ed6f2832132e307b9eaa`.

Core konu sayfası üreticisi `HMT_IP_Motion_City::topic_navigation` ile `section#hmtmotion-more-guides` döndürüyor. R2 yalnızca `section#hmtip-topics` bekliyor. Depodaki banner kancası 1100, temel düzen kancası 3001 önceliğinde. Registry, çıktı tamponunda konu gezinmesini daha sonra dönüştürebiliyor. Tablodaki değerler son HTTP gövdesinden alındı. Araç, gerçek premium fonksiyonunun altı ara sonucunu ve alternatif kimliği her iki dilde ayrı ölçer. Tam olarak 1,1,1,0,1,1,1 elde edilirse tekil ve dengeli bölüm kontrolünü koruyan seçiciyi uygular.

## Yerel sonuç ve staging kabulü

PHP 8.4 lint, hem CLI aracında hem değiştirilmiş renderer'da geçti. İki gerçek HTTP kaydı özgün PHP renderer'ından düzeltmeyle geçirildi. WordPress medya ve URL işlevleri bu yerel testte taklit edildi. TR ve EN için 11 bölüm sırası, kart sayıları, uyarı ve dört SSS, iki üçlü banner, 15 konu ve footer doğrulandı. Aynı düzenin ikinci kez uygulanmaması, iki ayrı konu bölümü bulunduğunda işlemin reddedilmesi ve premium verisi olmayan girdinin korunması da geçti. Medya kimliklerinin etkin WordPress kayıtlarıyla karşılaştırılması ve değişiklik sonrası gerçek HTTP kabulü sunucuda yapılmalı. Görsel kabul Birol'a ait.

## cPanel

`r2-premium-onar.php` dosyasını cPanel Dosya Yöneticisi ile web kökü dışında `/home/hellomyt/r2-premium-onar.php` olarak kaydedin. Terminalde şu tek komutu çalıştırın.

```sh
php /home/hellomyt/r2-premium-onar.php
```

Araç WordPress kökü, veritabanı, alan adı, noindex, etkin fonksiyonların dosyası ve özgün renderer'ı doğrular. Her yazımdan önce lint çalıştırır. Etkin PHP dosyasını web kökü dışında özel dizine yedekler ve yedeğin yoluyla SHA-256 değerini yazdırır. Geçici ölçümden sonra son PHP ile iki gerçek HTTP isteği yapar. Kapak ve vitrin görsellerini beklenen WordPress medya URL'leriyle karşılaştırır. Hata oluşursa kendi değişikliğini geri alır ve kaynak içeriğini doğrular. Eşzamanlı dış değişiklik algılanırsa yazmayı durdurur. Başarı çıktısında iki dil için ayrı HTTP kabul satırı bulunur. Sunucuya bu çalışma oturumundan yönetim erişimi sağlanamadığı için uygulama, sunucu yedeği ve son HTTP kabulü bekliyor.

## Ek dar karşılaştırma

Depodaki Bartın şehir JSON’unda `layout.premium` yok. Düzeltilmiş PHP fonksiyonuna bu kayıtla verilen HTML bayt düzeyinde aynı döndü. Eski Düzce snippet’inin güncel etkinlik kaydı ve kancaları bu oturumdan görülemedi. Çakışma kanıtı bulunmadığı için snippet üzerinde işlem yapılmadı.
