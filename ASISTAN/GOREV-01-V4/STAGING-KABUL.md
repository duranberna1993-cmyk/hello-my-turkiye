# HMT Asistan Görev 01 V4 · Staging kabulü · 5 Aralık 2026

**Durum:** Staging kurulumu doğrulandı. İşletme ayrıntıları için kabul açık.

| Dosya | Kurulum öncesi SHA-256 | Kurulu SHA-256 |
| --- | --- | --- |
| `hmt-asistan-sohbet.php` | `679683ebb4cb48b66f44dbde315893353722b41493601dd07ab265984aedc27c` | `29f85e60b334e2c9a342c4e16dc3aba9d4d9f43b43b6a5824d6f6c6fddc83f2b` |
| `local-services.php` | `0d147982a0df0bb56447c4f2b7dc37cf73c6f4d0eedfa69871b3ad6a2db482d2` | `0d147982a0df0bb56447c4f2b7dc37cf73c6f4d0eedfa69871b3ad6a2db482d2` |

ZIP SHA-256: `15443435ed4442506fba085db12ef6507e372b63da25ab39a651017f32dfb1e7`. Paketin farkı tersine yürütülünce beklenen özgün PHP hash'i üretildi. Sunucuda iki temel hash eşleşti. Ana PHP sunucu sözdizimi kontrolünden geçti ve atomik olarak kuruldu. `local-services.php` yeniden yüklenmedi. Paketin önceki 122 PHP ve 6 JS test sonucu [özgün raporda](TEST-RAPORU-V4.txt) saklandı; bu kabulde tekrar çalıştırılmadı.

## Gerçek Chrome kontrolü

| Senaryo | Sonuç |
| --- | --- |
| Türkiye ana sayfası soru kutusu | Türkçe soru mevcut asistan panelinde açıldı ve 2 günlük Zonguldak planı ile mevcut Tatil Planlayıcı bağlantısı döndü. |
| Çok turlu sohbet, restoran ve konaklama | İkinci soruda şehir adı verilmeden Zonguldak bağlamı korundu. Gerçek restoran ve otel adları ayrı başlıklarda listelendi. |
| Tek işletmenin adresi, telefonu ve detay bağlantısı | **Başarısız.** Dedeman Zonguldak adı listelendi. Adres ve telefon yerine konaklama rehberi bağlantısı verildi. İşletmenin bireysel detay bağlantısı dönmedi. V4 liste satırlarında yalnızca işletme adı ve varsa yerleşim etiketi sunuluyor. |
| Zonguldak TR/EN panelleri ve dil algılama | İki panel açıldı. EN sayfası İngilizce başladı. Panel geçici olarak Türkçe seçiliyken İngilizce soru otomatik EN yanıt ve EN rehber bağlantısı üretti. |
| Şehir değişimi | EN panelinde Bolu seçildikten sonra Bolu şehir rehberi döndü. Yanıtta Zonguldak verisi görünmedi. Bolu için doğrulanmış gezi içeriği bulunamadığı bildirildi. |
| Kalkış, varış ve geçmiş tarih | Zonguldak → Ankara ve 01.12.2026 sorusunda geçmiş tarih doğrudan aramaya geçirilmedi. Asistan yeni tarih istedi ve sağlayıcının genel ortaklık bağlantısını gösterdi. Açık bir “geçmiş tarih” açıklaması üretmedi. |
| Gelecek tarih, bağlam ve Bilet.com | Sonraki mesajda yalnız 20.12.2026 yazıldı. Önceki rota hatırlandı. Üretilen doğrudan Bilet.com sayfası Chrome'da Zonguldak, Ankara ve 20 Aralık 2026 değerlerini gösterdi; URL'de `referrer=B69AC2F93` korundu. Satın alma veya başvuru yapılmadı. |
| AI kapalıyken yerel yanıt | Sunucu kontrolü mevcut dış compose yolunu `disabled` olarak gösterdi. Yukarıdaki cevaplar bu durumda döndü. Ücretli API kullanılmadı. |

## Geri dönüş

Özgün dosyalar `/home/hellomyt/HMT-ASISTAN-V4.wRL02rCs/` dizininde. Yalnız staging'de `/home/hellomyt/public_html/hmt-test/wp-content/plugins/hmt-asistan-sohbet/hmt-asistan-sohbet.php` dosyasını, yedekteki eş adlı dosyayla izinleri koruyarak atomik olarak değiştir. Kurulum öncesi SHA-256 değerini doğrula. Eklentiyi devre dışı bırakıp açmaya gerek yok. WordPress seçenekleri, kota ayarları, API anahtarları ve canlı siteye müdahale edilmedi. Ziyaretçi soruları mevcut kota akışından geçti.
