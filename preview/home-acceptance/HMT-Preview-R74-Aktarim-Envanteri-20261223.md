# HMT R74 — Staging → Preview ana ve alt konu veri aktarımı denetimi
23.12.2026. Salt okunur; hiçbir dosya/veritabanı değiştirilmedi.
## Ana sayfalar
- Registry: 81 il her iki ortamda.
- Preview Şehirler TR 1738, Cities EN 1519. Altında 81 yayınlanmış/parolasız TR, 81 yayınlanmış/parolasız EN WordPress sayfası, 81/81 karşılıklı Polylang çiftleri (SQL ile). Bu sayfaların her birinin gerçek HTTP görsel/SEO kabulü değildir.
- Staging'in 80 standart homepage veri objesinin 80'i Preview ile birebir aynı. Zonguldak ayrı eski referans kaynağı üzerinden korunmuş, bu 80 veri karşılaştırmasının dışında.
## Alt konu dosyaları
Yerel konu dosyaları (merkezî dizinler, native transport/holiday, paired shopping/restaurants/accommodation, sağlık layout'ları): Staging 75 dosya; Preview'da 75/75 var. 63 aynı SHA-256, 12 fark; eksik 0. Zonguldak'ın sonradan ortak dosyaya çıkarılmış ekstra verileri bu 75 kaynak sayısına dahil değil.
- Zonguldak Konaklama TR/EN: yalnız 8 district_slug alanı eklendi, içerik silinmedi.
- Düzce Deniz & Plajlar: 4 taşınabilir yerel görsel yolu eklendi.
- Bartın Alışveriş TR/EN: yalnız 7 bölüm görsel dosyası ve media_id alanları, 14 ek alan.
- Bolu ve Bartın belediye: staging adresi yerel dosya yolu / shared-municipality referansı.
- Bartın spor: onaylı yerel spor kapağı.
- Bolu hakkında: 4 eski staging URL'si yerel medya yoluna dönüştü.
- Zonguldak tatil planlayıcı: 7 adet eregli -> karadeniz-eregli rota/alan kimliği eşlemesi.
- Bolu Alışveriş TR/EN: 7→5 bölüm, fakat her dil 18→18 item; 2 boş bölüm çıkarılmış, nav sadeleştirilmiş, attachment ID'leri yerel dosya referansına dönüştürülmüş, kapak/medya ve gap alanları düzenlenmiş. Kullanıcı önceki R54 görsel kabulünde bu sadeleştirmeyi istemiş ve kabul etmişti.
## Sınır
Bu sonuç yerel dosya ve 162 kök sayfa eşleşmesi envanteridir; bütün eski fiziksel sayfalar, tüm genel havuz kayıtları, fotoğraf dosyaları, her gerçek HTTP sayfa ve SEO/redirect kabulü henüz toplu doğrulanmadı. Hazırlanmamış alt konular hazırlanmış sayılmaz. Canlı siteye müdahale edilmedi.
