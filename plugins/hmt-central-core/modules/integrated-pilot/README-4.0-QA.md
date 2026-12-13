# HMT 4.0 — Directorist kontrollü kanıt denetimi

- 3.9 yönetim tablosunda başlıkları bulunup satırda eksik kalan **Hiyerarşi denetimi** ve **Zonguldak adayı** hücreleri gerçekten ekrana basılır.
- `review_evidence()` ile terim ID, beklenen il üst terimi ve dilin tutarlılığı **salt okunur** olarak değerlendirilir.
- Tüm sonuçlarda `verified=false` ve `safe_for_public_filter=false`: coğrafi kimlik ve gerçek işletme bağlantısı canlı kayıtlarla ayrıca teyit edilmeden otomatik eşleştirme yoktur.
- 42 Zonguldak taslağı, sayfalar, Polylang ve 1–30 gün planlayıcı korunur.
- Gerçek Directorist konum ID ve dil metaverisi bu pakette mevcut değildir; eşleştirmeler yapılmadı.
- Test: `php tests/test-directorist-evidence.php`; ayrıca bütün önceki testler.
- Canlıya kurulum öncesi yedek ve staging testi gereklidir.
