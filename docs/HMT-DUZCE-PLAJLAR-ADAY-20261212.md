# Düzce Deniz ve Plajlar — aday, onaylanmadı

12.12.2026. Eski Düzce sayfa 999'da bulunan 15 kıyı kaydı + Martı Plajı. TR/EN 16 eşleşen kayıt. Melenağzı yüzme önerisi değil. 2026 Mavi Bayrak kaynağı: https://duzce.ktb.gov.tr/TR-456763/akcakocada-mavi-bayrakli-plaj-sayisi-uce-yukseldi.html

Aday ZIP: HMT-DUZCE-PLAJLAR-ADAY.zip; SHA-256 8fa09bb30acf0a8c0b9b0631832c3059f382025890cec08c6f5ab2f285c77a4c. ZIP bu commit'e eklenmemiştir, sohbetten teslim edilmiştir.

- duzce.json SHA-256 672427a92dd1c0ba3d38204953453ed1326d9b9e5a1a84d9c32b679eac811424
- duzce-pool-slot.json SHA-256 a7a127679bfb1c5b308f4d8465c1f9a7524766162d50e1d80d1197a3c9edec1e
- kur.php SHA-256 10b79e250bd43241849d0d496993a5261522e35a94313d60e4a575b7eb73ae75
- http-check.php SHA-256 610d121c9d6f1cd5da7a49790e8928a6e2a43c7d6ae8176c1a8cd0f9e7e58767

Ortak plaj şablonu değiştirilmedi. Paket aktif manifest shard'ına yalnız Düzce kaydını ekler. Medya ID 10547 staging medya sorgusuyla doğrulandı, kapak ve Ceneviz Kalesi kartında; 15 kartta fotoğraf henüz bulunamadı. Başka il veya ikame fotoğraf kullanılmadı. Aktif eski Düzce 999/5039 eşleştirmesi varsa mevcut topic-pages.php dosyasından yalnız ilgili iki eşleştirme dar geçiş düzeltmesiyle kaldırılır; diğer değişiklikler korunur. Bu eski sayfalar silinmez. Mevcut farklı kapak varsa durur.

Arşivlenmiş gerçek ortak renderer/pool provider fonksiyonlarında izole PHP testleri: Düzce TR/EN 16/16, sentetik farklı şehir TR/EN 1/1, izolasyon ve provider TR/EN PASS. WP stubları ile; gerçek staging testi değil. JSON kimlik eşleşmesi, PHP lint, bash -n, SHA-256 ve ZIP arşiv testi PASS. Aktif staging ve görsel kabul bekliyor. Paket gerçek HTTP TR/EN kabulü, 15 konu, 2 üçlü banner, yerel görünür kapak, canonical, OG/Twitter/CollectionPage, noindex ve ana sayfa içeriği sızıntısını kontrol eder, başarısızlıkta kendi değişikliklerini geri alır. Eşzamanlı kaynak değişikliği varsa otomatik geri dönüş durur. Başka şehir açılmadı, canlıya dokunulmadı. Birol'un görsel onayı olmadan tamamlandı veya referans sayılmaz.
