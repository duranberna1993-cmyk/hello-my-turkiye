# HMT 4.3 — Yönetim ekranında salt okunur ilçe ID incelemesi

- Araçlar → HMT Konum Denetimi altında Zonguldak 8 ilçe için elle terim ID giriş tablosu.
- TR/EN ve il kök terim ID bilgisi açıkça girilir; isimden otomatik eşleştirme yapılmaz.
- `manage_options` yetkisi ve WordPress nonce kontrolü vardır; POST verisi veritabanına yazılmaz.
- Sonuçlar yapısal durum, uyarılar ve **Halka açık filtre: Kapalı** gösterir.
- Eksik, yanlış üst, yanlış dil ve yinelenen ID durumları önceki 4.2 denetiminden gelir.
- Mevcut Directorist işletme envanteri ve sayfa başına 50 terim sınırı korunur.
- Yönetim tablosunda daha önce eksik olan **İşlem** başlığı eklendi.
- Gerçek Directorist verisi / canlı WordPress testi yapılmadı. Staging doğrulaması gereklidir.
- Hiçbir işletme, sayfa, çeviri, içerik taslağı veya konum kaydı değiştirilmez.
