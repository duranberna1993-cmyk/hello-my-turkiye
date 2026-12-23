# HMT R71 — İşletme formunun canlıya taşınabilir eşleşmesi
23.12.2026, yalnız Preview; Staging/canlıya dokunulmadı. Önceki form, yönetici onayı ve iş kayıtları korundu.
- Gerçek veritabanı denetimi: 707 yayınlanmış + 1 pending (R70); Directorist kategori 603, il/ilçe 2108, 162 kök (TR/EN). 81/81 il, iki dilde 973'er ilçe; merkezî 266 iş türü, eksik kategori ID=0, ilçe parent hatası=0, karşılıklı Polylang çifti hatası=0.
- Önceki MU işletme bileşenleri zaten kurulu (account, form, validation, details, profile, map, password, ownership). R20 mevcut yeni ilan/işletme sahibi düzenleme onay ve yetki korumaları korunmuştur. Uçtan uca yeni gerçek kayıt ve edit onayı henüz test edilmedi.
- Form ve validation içindeki [62346,2780], EN edit route 62346 sabitleri tek merkezî page_pair('listing') / page_id üzerinden çözülür. Katalog ve ayrıntılar kararlı term slug/taxonomy, karşılıklı Polylang çifti ve ilçe parent ilişkisiyle mevcut ortamın ID'leri yeniden çözer. Mevcut sayısal ID'ler JSON'da referans olarak korunmuştur fakat yeni resolver onları kullanmaz. Hiçbir DB terimi veya işletmesi değiştirilmedi.
- R71_KATALOG_266_81_973_OK, FARKLI_ID_TEST_OK, GECERSIZ_ESLESME_RED_OK; tüm PHP lint geçti. Kullanıcı gerçek formda il/ilçe seçimlerinin doğru geldiğini onayladı. Haritada Bul adres araması Bolu/Düzce için bulunamadı; ayrı R72 incelemesi.
- Yedek /home/hellomyt/HMT-R71-PORTABLE-FORM.2VLoMmrD
- hmt-business-form-r15.php: cc4360a454952b7da7f834d578fdb9e7d8e013adc5fe5f90189a18c0147f2af7 -> 4909e6e972a97ed3e29d65c70897d37aa9a375710833cc3d6556c54dbca1f393
- hmt-business-form-r15-validation.php: 3aa0f88f7334eeacfe0bcb8aae6bf6bece2f197439a80006345a9cabb4c04f51 -> 53561b040e1153724d4cf1c7bb5e0accb8a028617da65100fb2285ad2d413829
- hmt-business-details-r18.php: 5bb6e14bf525d525eecf737b02bee4821cdfea0ad7a3aa592a901d3ee6c4b8a4 -> ed636a5c898b55ee0885f9e73f3947156287d9aa1a4aeea676e8db6521856b19
- hmt-business-edit-route-r15.php: db7917da2dc7c050f0f2e2faf2f21af965b58d14e61bd1920da8849d666e1d23 -> eebf9bdfd9e1cbabd2748701277e589e318c301a9a80871b70e5ca6bd0aecc60
- business-form-data.json: 00f473f066792824bfd6b0866c545a48b5bf35760c4576810dc662bdcb39b858 -> 4516b082da05320b0b4f42d40b3d489472946d517fe7f2384a2888de51932232
