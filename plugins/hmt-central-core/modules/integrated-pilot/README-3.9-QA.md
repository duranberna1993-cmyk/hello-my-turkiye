# HMT 3.9 — Directorist Zonguldak konum adayları

- 3.8 yönetici ekranındaki **gösterilmeyen hiyerarşi denetimi** sütunu düzeltildi; bayraklar artık her satırda görünür.
- Zonguldak il adı ve sekiz ilçe için **yalnızca ad ipucu** oluşturuldu; `term_id` değerleri otomatik doğrulanmaz, eşleştirme kalıcı kaydedilmez.
- Ad ipuçları coğrafi kanıt değildir; özellikle `Merkez` ve `Ereğli` birden çok ilde olabilir. Hiçbir işletme bu ipuçlarına göre filtrelenmez.
- Gerçek Directorist kayıtları ve ilçe üst ilişkileri canlı ortamda kontrol edilmedi.
- Test: `php tests/test-directorist-candidates.php`; eski testler de çalıştırılmalıdır.
- Canlıya yüklemeden önce staging ve yedek gereklidir.
