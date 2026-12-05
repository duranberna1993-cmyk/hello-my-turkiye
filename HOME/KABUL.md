# Türkiye ana sayfa TR/EN · Staging kabulü · 5 Aralık 2026

Kapsam: `https://staging.hellomyturkiye.com/` (TR 377) ve `https://staging.hellomyturkiye.com/en/` (EN 1498). Mevcut Polylang ilişkileri, WordPress sayfa içerikleri, tema, SEO, harita, asistan, Directorist, ödeme, reklam ve ortaklık kaynakları korunmuştur. Yeni render yalnız staging alan adı, doğrulanmış sayfa kimlikleri ve eşleşen dillerde çalışır.

## Kurulu SHA-256

| Dosya (`wp-content/plugins` altında) | Önce | Kurulu |
| --- | --- | --- |
| hmt-shared-design-shell/hmt-shared-design-shell.php | dd51d50041afd60b5a3a4ab13bf01e3201e3951a3638f0e2fedebb9423825f4d | 83a0ec5d690df3b31c48198b7d3bbada90d91ec74ea502e2ab97dfa8145862e9 |
| hmt-shared-design-shell/includes/cities.php | 8b28971cf14203b38928e3859d82acb1259bfaf86a84c9a86cf7015844f2e2c9 | 2189af1cf16177aa2cd61f58d7af59ed294e2c89128c5190664ae65fccd1d712 |
| hmt-central-core/modules/integrated-pilot/includes/motion-city.php | 322c2216bc5b092c938aa5f34bf53901ba32edc07b3cc8ad58da2c1304aedbd8 | 41121dc85b6dfaacd999f40d3e362d157f524f4e20bceafe622f3c1105a905aa |
| hmt-design-center/hmt-design-center.php | fc16ecf8b927235be0edff4e5cf1c5475ca62a6795f9a156c773824c5e601f0b | 955c67901457ad3f988f0905f9d4a3ce6baadaea18b318ab689b947d55139b64 |
| hmt-shared-design-shell/includes/home.php | yeni | 8fdebc560f2fab589f2ac85f4a532d6649a8d22ebd81c805dc92494c64fef8eb |
| hmt-shared-design-shell/assets/home.css | yeni | 59fff73138cac9bd5d61caad5d07d5ebf468a362d20c0b6efdd8059288587b24 |

## Kabul

- Beş PHP dosyası sunucuda PHP 8.3 sözdizimi kontrolünden geçti. Son CSS kontrast düzeltmesinin sunucu hash’i ve Chrome’daki computed sonucu doğrulandı.
- Gerçek bağlı, WordPress oturumu açık Chrome’da TR ve EN sayfaları 320, 390, 768, 1440 px ölçüldü. Her dilde sayfa iç ve kaydırma genişlikleri sırasıyla 305/305, 375/375, 753/753 ve 1425/1425 px. Kart sütunları 1 / 1 / 2 / 3. Ortak menü, dil bağlantıları ve footer göründü. 14/14 motif iki dilde yüklendi. Her dilde bir H1, kendi canonical adresi ve staging noindex gözlendi.
- Arama düğmesine gerçek tıklamayla Ankara sorgusu TR ve EN arama sayfalarına ulaştı. Her iki dilde 10 sonuç görünür durumdaydı. Karşılıklı dil geçişi yapıldı. Haritadan Seç gerçek tıklamayla mevcut harita çerçevesine ulaştı. Asistan açma düğmesi mevcut asistan panelini açtı. Haritada il tıklaması ve asistan yanıtı ayrıca denenmedi.
- Altı keşif kartı ve fotoğraf/motif kaynakları eşleşti. Doğa ve sağlık kartlarında mevcut motif kullanıldı. Ulaşım ve konaklama bağlantıları Zonguldak rehberine, yerel esnaf Şehirler yerel yaşam bölümüne gider. Bilet.com ve GetYourGuide mevcut ortaklık hedefleri korundu. Otobüs ve uçak Bilet.com ortaklık girişini paylaşır. Dış sağlayıcılarda satın alma veya rezervasyon denenmedi.
- Her dilde üst ve alt üçlü merkezî reklam alanı ve doğru dilde ücretsiz işletme kayıt hedefi görüldü. Ulusal EN üst reklam alanındaki 9202 numaralı işletmenin EN detay eşi yok ve mevcut reklam renderer’ı TR hedefini dili işaretleyerek gösteriyor. Reklam kaynağı ve işletme kaydı bu ana sayfa görevi kapsamında değiştirilmedi.
- Tasarım Merkezi formu WordPress PHP ortamında açıldı. 76 TR/EN metin alanı, il listesi (81 seçenek) ve kaydetme düğmesi üretildi. Mevcut ayarlarda değişiklik yapılmadı ve formun kayıt işlemi uygulanmadı. İlgili bir ilin rehber bağlantısı her istekte doğrulanır.

## Geri dönüş

Yedek: `/home/hellomyt/HMT-TURKIYE-HOME.q4ioNgeh/before/`. Yalnızca `/home/hellomyt/public_html/hmt-test/wp-content/plugins/` içindeki dört mevcut dosyayı ilgili yedeklerinden, izinleri koruyarak geri yükle. Önceki hash’leri tabloya göre doğrula. Ardından bu görevde eklenen `includes/home.php` ve `assets/home.css` dosyalarını kaldır. Eski WordPress sayfa içerikleri zaten yerinde. `hmt_shared_home_design` ayarı bu kurulumda kaydedilmedi. Canlı siteye kurulum yapılmadı.
