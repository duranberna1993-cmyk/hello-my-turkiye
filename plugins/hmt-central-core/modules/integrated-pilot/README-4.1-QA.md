# HMT 4.1 — Directorist salt okunur işletme envanteri

- Araçlar > HMT Konum Denetimi tablosuna **İşletmeleri incele** bağlantısı eklenir.
- Yalnızca kullanıcı tarafından seçilen **tek terim** için dört durum sayılır: `publish`, `draft`, `pending`, `private`.
- `at_biz_dir` işletme türü ve `at_biz_dir-location` taksonomisi aranır; yoksa hiçbir sonuç uydurulmaz.
- Yalnızca doğrudan terime bağlı işletmeler sayılır (`include_children=false`); yayımlanmış ilk 10 işletmenin ID ve başlığı gösterilir.
- Sayım için dört WP_Query çalışır, yalnızca yönetici seçili terim incelemesini açtığında; ana tablo yüklenirken çalışmaz.
- Hiçbir konum, işletme, Polylang bağlantısı veya yayın durumu değiştirilmez; hiçbir eşleştirme otomatik onaylanmaz.
- İşletme sayıları **canlı WordPress'te henüz ölçülmedi**; yerel sahte WP_Query ile davranış testi yapıldı.
- `php tests/test-directorist-business-inventory.php` ile test edilir.
- Güvenli kurulum için önce staging ortamında Directorist sürümü ve işletme türü teyit edilmelidir.
