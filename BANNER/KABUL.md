# Merkezî banner staging onarımı · 5 Aralık 2026

- Kurulu kaynak: `f8aef02108a4e17fac4673ef8a756670c43b33e2`, `BANNER/staging-source/wp-content/plugins/hmt-central-banner/hmt-central-banner.php`.
- Kurulu SHA-256: `d56fbce0f6135af3f31b0c1346154d583973c4266c3b36cd43141ad73560f611`. PHP staging sözdizimi PASS.
- Geri dönüş: `/home/hellomyt/HMT-BANNER-CONTACT.bTPQjA3c/hmt-central-banner.before.php` SHA-256 `c7333964e0b831b88296dac1f68602ff65913690dfc58c3a1e2684d22c65f3a6`. Yalnız `/home/hellomyt/public_html/hmt-test/wp-content/plugins/hmt-central-banner/hmt-central-banner.php` üzerine aynı izinlerle atomik olarak geri yükle. Aday 07 kaynağı `/home/hellomyt/HMT-BANNER-07.ecSVee1C/aday/`, Aday 07 öncesi yedek `/home/hellomyt/HMT-BANNER-07-ROLLBACK.vqnb6jik`.
- Önbelleksiz gerçek HTTP 200 yanıtında güncel seçicinin altı `data-hmtcb-business` işareti ve sıfır iletişim butonu görüldü. Altı özgün kaydın `_phone`, `_phone2`, `_address`, `_manual_lat`, `_manual_lng` alanları boş. Önce geçerli telefon, yoksa ikinci telefon kullanılır. Haritada geçerli koordinat çifti, yoksa kaydedilmiş adres kullanılır. PHP süreç içi örneklerinde ikinci telefon, koordinat, adres ve boş veri PASS. Veritabanı yazımı, gerçek arama veya rezervasyon yok.
- Chrome Zonguldak ana sayfa TR/EN: işletme sırası, fotoğraflar ve üç renk eşleşti. Bordo #A3263A, yeşil #275B46, altın #937022, Tienne. Geçerli ödeme doğrulaması zaten bulunan dört atama korundu. EN karşılığı bulunmayan 9202, Chrome’da gözlenen İngilizce Özel Klinikler rehber kartına bağlandı. Restoranlar TR/EN: 6/6 farklı işletme, fotoğraf/sıra/renk eşitliği. Dört ücretli alan ÖRNEK/SAMPLE; gerçek sponsorluk işareti kullanılmadı. EN ücretsiz 9158 doğru rehber kartına bağlandı.
- Chrome Tatil Planlayıcı EN: iki üçlü banner ve kişisel planlayıcı bölümü gözlendi. Plan üretimi yeniden test edilmedi. Yönetim ekranlarında kayıt veya ödeme işlemi yapılmadı.
- Bu onarım yalnız staging’deki merkezî PHP dosyasında. Onaylı CSS/motif, reklam takvimi ve Tasarım Merkezi kaynakları, Directorist kayıtları ve canlı site korunuyor.

Aday 07 doğrulanmış bileşen SHA-256 değerleri:

```text
a46e5cf784bd59a10a7b8cee5cb3d78c923a3f2abac950a2b39f2392d059ca6c  hmt-central-banner/assets/banner-visual-06.css
e13a3f377a1e5393c73bd2b04adc6a3bf01f958075b217e51daa3b1706d30594  hmt-central-banner/assets/banner-ornaments-06.json
792fd9c30c24ceb0c263c18aef45091d3cdc546b6bce28e2d73fe733c4e8c86f  hmt-banner-planlayici/hmt-banner-planlayici.php
fc16ecf8b927235be0edff4e5cf1c5475ca62a6795f9a156c773824c5e601f0b  hmt-design-center/hmt-design-center.php
```
