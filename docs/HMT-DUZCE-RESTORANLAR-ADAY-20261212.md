# Düzce Restoranlar TR/EN — staging adayı

Durum: kurulum ve Birol görsel onayı bekliyor. Tamamlandı olarak işaretlenmedi.

Qoder kaynak commit: `31a63bcd61de80c31c902990c6e0908003cba568`. Seçili 50 kayıt korunmuştur. Kaynak kimlikleri, adres, telefon, ilçe ve kategori eski WordPress dışa aktarımı ile eşleşir. Konuralp/Beyköy → Merkez normalizasyonu; seçilmemiş 17 kayıt aktarılmadı. Güncel faaliyet teyit edilmedi. 50 gerçek işletme fotoğrafı ve 3 yerel yemek fotoğrafı eksik; başka işletme fotoğrafı atanmadı. Mevcut kapak 1954.

Mevcut ortak renderer ve Directorist/Polylang/sahiplenme köprüsü kullanılır. Aday üç dar ortak düzeltme içerir: doğrulanmış durumdan vitrin seçimi, EN kategori karşılıkları, bulunmayan hero img ekleme. Yeni şehir şablonu yok. 8 ilçe, 50 temel kayıt, 50 karşılıklı EN eşlemesi, gerçek TR/EN HTTP, 15 ana konu, banner, SEO/noindex, yerel görsel yanıtları kurulum kabul kapılarıdır. Canlı korumalı; geri alınabilir staging kurulumu. Mükerrer veya beklenmeyen kaynak halinde durur. Yerel test: PHP lint, shell lint, 50 kayıt kaynak eşleşmesi, gerçek ortak renderer kaynakları + taklit WP ortamında TR/EN Düzce ve farklı sentetik şehir verisi PASS. Gerçek staging kabulü henüz çalıştırılmadı.

Teslim edilen ZIP: `HMT-DUZCE-RESTORANLAR.zip` (ChatGPT teslim dosyası; ZIP bu commit'e yüklenmedi). SHA-256 `9e92940c2f34ec1a1412234664ee9e0604f41dcfeaeea77ba862be519112371a`.

İçerik SHA-256:
- kur.php d007e83e27414319a19c32fc4038381a4fffe37edd6b7482068b34094b066ca8
- kur.sh 9095c156df8fdc86184908df336d0f579f781aa7f9886806f908fe74cbcf16e4
- http-check.php 82289bbd797906948ab445018cd7a007016565d0bb311322d0b82eb72e7596a9
- shared-patches.json 5ab62848cf667814797246cf1ebd1179477269b514d598bfeea733486e1369d8
- data/businesses.json 17e867f5de6b21f8bcfdc7273dcb09e99aa39f808504f9f24028dc7b201cbec3
- data/duzce.en.json 661922f1f788eccdf3a740ac8ae42bc025ad41b2d7360dbc5941ea85524819cf
- data/duzce.json a86f67a6d392e196df9ca2323a845d06f4858b1e2cfba27a5fcaf3f5991311f0
- data/pool-city.json 0f6898636228d3f1db71974e8d71d1c3290df2eca7a6172d3ae05130cf6c802c

Kurulum: arşivi doğrula, ayrı dizine çıkar, `bash kur.sh --apply`. Yedek yolu konsolda bildirilir. Gerçek kabul başarısızsa kendi adayını geri alır. Görsel onay Birol'da.
