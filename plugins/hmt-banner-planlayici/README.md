# HMT Reklam Rezervasyon Motoru 0.1.0

- Directorist işletmeleri kaynak kabul edilir, yeni işletme oluşturulmaz.
- WordPress yönetiminde `HMT Reklam Takvimi` formu: işletme ID, il, ilçe, konu/otomatik, süre, başlangıç, onay.
- Aynı kampanya tek uygun vitrine atanır; doluysa ileri tarihe kuyruklanır.
- HMT Merkezi Banner'ın `get_option` anahtarlarını yalnız **aktif** kampanyalarda `pre_option` ile besler. Aksi halde banner düzeni aynen korunur.
- Hakkımızda, İletişim, yasal sayfalar ve tatil planlayıcı kodları değişmez.
- `hmt-test` kapsamı dışında görüntüleme filtresi çalışmaz.
- Merkezi Banner 0.4.x Zonguldak sayfa çıktısına bağlıdır. Bu motor, **tek başına 81 ilde banner render etmez**; 81 il kapasitesi için Core'da ortak il-konu sunucusu ve Banner'ın il-bağımsız render etmesi ayrıca gerekir.
- Fotoğraf mevcut değilse yeni aktif sponsor kartına boş fotoğraf konulmaz; yönetimde uyarı verir.
- Ödeme tahsilatı yapılmaz; onay manuel yönetilir.


## 0.1.1 — Canlı veritabanı doğrulaması
- Eklenti yeniden etkinleştirildiğinde yalnız bir kez iki **2099 tarihli** test reklam rezervasyonu oluşturur.
- Directorist #9172 (gerçek yayımlı Zonguldak konaklama kaydı) yalnız referans olarak kullanılır, düzenlenmez.
- Taslak-yayın geçişi, iki reklamın aynı alanda sıraya girmesi, ileri tarih ve tüm test kayıtlarının silinmesi kontrol edilir.
- Sonuç `hmtb_probe_011` içinde raporlanır ve `[hmtb_test_report]` kısa koduyla salt okunur gösterilebilir.
- Geçmiş / mevcut gerçek reklamlar ve HMT Merkezi Banner kodu değiştirilmez.
