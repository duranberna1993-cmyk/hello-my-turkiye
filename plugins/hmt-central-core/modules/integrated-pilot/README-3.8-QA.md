# HMT 3.8 — Directorist hiyerarşi denetimi (salt okunur)

- 3.7 yönetici envanterine **Hiyerarşi denetimi** sütunu eklendi.
- Kök aday, mevcut üst zincir, bulunamayan üst, döngü ve 12 basamak sınırı ayrıştırılır.
- Hiçbir terim il/ilçe olarak **coğrafi doğrulanmış** kabul edilmez; işletme filtrelerine otomatik bağlanmaz.
- Sayfa başına 50 terim; üst zinciri en fazla 12 adım. Gerçek sunucuda sonuçlar incelenmedi.
- Test: `php tests/test-directorist-hierarchy.php`.
- Canlı WordPress'te kullanmadan önce yedek/staging üzerinde kontrol gerekir.
