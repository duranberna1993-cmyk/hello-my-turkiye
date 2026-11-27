# MacBook başlangıç doğrulaması · 27 Kasım 2026

Arşiv SHA-256 `09348b24b9b806497654c9babef5edb4ce5632d4765d1eaa84b40df23647fce8`. Chromium 159.0.8154.6. Dört hedef ve dört genişlikte 16 HTTP 200. Arşiv CRC, 16 ham HTML SHA-256 eşleşmesi ve tam sayfa/viewport görüntülerine ait 32 PNG boyut ve kod çözümleme denetimi başarılı. Tüm satırlarda 0 px yatay taşma, 0 kritik ağ sorunu ve yüklenmiş 400/700 Tienne yüzleri doğrulandı. İlk HTML ve DOM'da oturum çubuğu yok. İngilizce belgeler `en-US`. [Dosya ve bulgu manifesti](manifest.json).

| Sayfa | Bulgular |
| --- | --- |
| TR ana sayfa | İlk HTML eski ulaşım fotoğrafını kullanıyor. DOM'da hedef fotoğrafla değişiyor. İki vitrinde üçer kayıt, beş içerik görseli ve SSS var. |
| EN ana sayfa | Hedef kapak ilk HTML'de var. Mevcut İngilizce metinler var. Beş içerik görseli, iki vitrin ve SSS eksik. Açılışta kapak kontrastı TR ile farklı. |
| TR Diş Sağlığı | Bir gizli şehir H1'i, iki WebPage ve bir CollectionPage tanımı, yinelenen Twitter etiketleri. Üst vitrin var. |
| EN Diş Sağlığı | Bir gizli şehir H1'i, iki WebPage tanımı, yinelenen OG başlığı ve Twitter etiketleri. Merkezî vitrin görünmüyor. |

Dört hedefte tek doğru canonical, karşılıklı hreflang ve `nofollow, noindex` korunuyor. 390 px TR ana sayfa ilk boyaması 1052 ms, DOMContentLoaded 1471 ms. Zaman damgaları ilk kare kaydı sağlamıyor. Eski ve yeni görselin URL farkı ilk HTML/DOM karşılaştırmasından doğrulanıyor.

Diş Sağlığı atomik adayında yeni arşivdeki iki HTML bayt dizisiyle, PHP 8.3 üzerinde 2/2 çevrimdışı çıktı üretildi. Daha önce görülen hero ve Schema kaynak imzaları aynı. Tam belge SHA-256 değerleri yeni arşive ait. [Tekrar üretim kaydı](seo-replay.jsonl).

Ana sayfa adayında mevcut EN metinlerini koruyan beş fotoğraf ve ortak profil kart yapısı, gerçek arşiv HTML'i üzerinde PHP stand-in'leriyle sınandı. 8/8 yeni kontrol başarılı. Burada işletme veritabanı çağrıları taklit edildi. [Tekrar üretim kaydı](home-replay.txt).

`replay.php` ve `replay-home.php` ayrı çevrimdışı kanıt betikleridir. MacBook arşivindeki dört `initial.html` dosyasını `/mac/{home,dentistry}-{tr,en}-initial.html` olarak, ana sayfa/banner adaylarını eklenti dizinleriyle `/home` altında ve Diş Sağlığı inceleme sınıflarını kurulu doğrulanmış `class-safe-head.php` ile birlikte `/seo-overlay` altında beklerler. WordPress yönetim onayı oluşturmazlar. Ham HTML, ekran görüntüleri ve kaynak ZIP GitHub'a alınmadı.

**Aday gerçek staging kabulü 0/16.** Başlangıç ve çevrimdışı kanıtın ardından mevcut çift onay ve korumalı aday aşaması gerekiyor. Ana sayfa H1/Schema ve EN Diş Sağlığı tasarım eşitliği sonraki aday koşusunda ayrıca doğrulanmalı.
