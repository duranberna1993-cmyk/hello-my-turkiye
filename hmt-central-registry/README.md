# HMT Merkezî Kayıt Sistemi

İlk geliştirme sürümü, 81 il ve 21 konu için kararlı anahtarları mevcut Core 5.3.5 ile aynı sırada sunar. WordPress sayfa kimlikleri test sitesindeki yayımlanmış kök sayfalardan alınmıştır. Polylang eşlemesi kullanım anında iki yönde doğrulanır. İngilizce Malatya adayları #6072 ve #6073 olduğu için kesin kimlik atanmamıştır.

## Kaynak ve kapsam

| Kaynak | Kullanılan bölüm |
|---|---|
| Core 5.3.5, `core/class-hmt-central-core.php` | `provinces()` ve `topics()` anahtarları, etiketler ve sıra |
| Core 5.3.5, `modules/integrated-pilot/hmt-integrated-pilot.php` | `boot()` kısa kod kaydı, `shortcode()`, `routed_topic()`, canonical filtresi ve konu kartı çıktısı |
| Tasarım Merkezi 1.6.1, `hmt-design-center.php` | `hmt_dc_saved_topic_images()` ile mevcut editör seçimi. `hmt_dc_reuse_core_topic_navigation()` arşiv Core’da bulunmayan bir metodu bekliyor. |
| Tasarım Merkezi 1.6.1, `data/shared/topic-design-registry.json` | Konu motif profilleri |
| WordPress test sitesi | TR #1738 ve EN #1519 köklerindeki yayımlanmış il sayfaları, Zonguldak #6984 ana kart çıktısı |
| Bartın pilotu 0.3.10 arşivi | Pilot JSON örnek içerik olarak işaretli ve işletme kaynağı Zonguldak. Site 0.3.12 gösteriyor. Bu arşivden içerik veya işletme aktarılmadı. |

## İzole deneme

WordPress kopyasında eklentiyi etkinleştir. Zonguldak TR ana sayfa uyarlamasını açmak için kopyanın yapılandırmasında `define('HMT_REGISTRY_ZONGULDAK_PREVIEW', true);` ekle. Örnek yayın verisi oluşturmayan ve veritabanına yazmayan uyarlama, bildirilen HTML yapısında 21 kartı bir bütün olarak değiştirir. Kart bağlantılarını ve mevcut Design Center medya seçimini kullanır. WordPress kopyasında değişiklik görünmezse 0.2.4 Fotoğraf Bağlayıcı’nın çıktı kancasının sırasını doğrula.

PHP testlerini `php tests/run.php` ile çalıştır. İsteğe bağlı ilk argüman kaydedilmiş herkese açık konu bölümü HTML’i, ikinci argüman `../reference/hmt-central-core-5.3.5/class-hmt-central-core.php` ve üçüncü argüman dönüştürülmüş HTML dosyasıdır. Directorist ve Polylang testlerinde WordPress fonksiyonları taklit edilir.

Geri alma için önizleme sabitini kapat veya eklentiyi devre dışı bırak. Paylaşılan içerik ve SEO adaptörlerinin üretime bağlanması, Bartın 0.3.12 ve Fotoğraf Bağlayıcı 0.2.4 kaynaklarının ve WordPress kopyasındaki entegrasyonun doğrulanmasına bağlıdır.

## 24 Kasım 2026 teslim notu

- PHP 8.4.11 üzerinde 23 kontrol geçti. Gerçek sayfadan alınmış kart HTML’i dönüştürüldü, 21 bağlantı aynen kaldı ve Belediyecilik kartına `municipality.webp` atandı. Core’un il ve konu sırası ile karşılaştırıldı.
- İzole tarayıcı oturumunda dönüştürülen bölüm mevcut sayfanın DOM’una eklendi. 1280 ve 390 piksel genişliklerde 21 görselin tamamı yüklendi ve kareye oturdu. Yinelenen albüm görünümü kaldırıldı, fotoğraf ızgarası ve tek H1 tarayıcıda doğrulandı.
- Mevcut sitede 21 TR konu adresi ve seçilen 21 görsel HTTP 200 döndürdü. 7 TR konu canonical etiketi ilgili konuyu, 14’ü il kökünü gösterdi. 21 İngilizce alternatif etiketi il köküne gidiyordu. İngilizce Gezilecek Yerler ve Tatil Planlayıcı görünümünde de canonical il köküydü. İndeksleme kararı bu sürümde uygulanmadı.
- Bartın 0.3.12 Restoranlar pilotu tarayıcıda örnek içerik ve `data-directory-province="zonguldak"` döndürdü. Yeni adaptörün il sınırı test verisinde doğrulandı. Canlı Directorist sorgusu ve pilot entegrasyonu için ilgili aktif paketlerin kaynağı ve WordPress kopyası gerekiyor.
