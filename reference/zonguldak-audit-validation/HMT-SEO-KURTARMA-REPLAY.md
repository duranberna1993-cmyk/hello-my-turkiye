# 27 Kasım 2026 — kaynak kurtarma adayı arşiv kabulü

Kaynak kurtarma adayındaki class-safe-head.php doğrudan PHP ile, 26 Kasım tarihli Diş Sağlığı TR/EN ham HTML arşivinde çalıştırıldı. 8 dosya, 2 benzersiz SHA-256. Eski 0.1.0 profil metinleri ve arşivden ölçülen hero hash'i yalnızca replay fixture olarak kullanıldı; gerçek yayın onayı veya 0.2.7 runtime kabulü değildir.

- TR: 6 metadata alanı önce 5/6, adayda 6/6. EN: önce 1/6, adayda 6/6.
- Sekiz çıktının tümünde canonical tek ve doğru konu adresine gidiyor; TR/EN hreflang karşılıklı; og:type tek website.
- Head sonrasındaki tüm baytlar, JSON-LD içerikleri ve robots değerleri değişmedi.
- H1 ve JSON-LD alan çakışmaları bu işlemle düzeltilmedi; ayrı renderer/schema entegrasyonu açık.

Kurulu 0.2.7 tam dosya ağacı ve geri dönüş kopyası erişilebilir olmadan güncelleme yapılmadı. Bu çalışma yeni tarayıcı veya HTTP testi değildir. Asistan, staging ve canlı site değiştirilmedi. Work/Codex kullanılmadı.
