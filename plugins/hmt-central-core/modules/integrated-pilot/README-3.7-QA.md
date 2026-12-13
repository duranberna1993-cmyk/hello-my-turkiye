# HMT 3.7 — Directorist Konum Envanteri (salt okunur)

- Araçlar > HMT Konum Denetimi ekranı, `at_biz_dir-location` terimlerini ID, ad, slug, üst terim ve kayıt sayısı ile gösterir.
- Tüm kayıtlar **doğrulanmamış aday** olarak etiketlenir. İl/ilçe eşleştirmesi veya işletme doğrulaması otomatik yapılmaz.
- En fazla 50 terim/sayfa, yalnızca yönetici yetkisi. Kayıt, sayfa, taksonomi, Polylang veya mevcut harita değişmez.
- 3.6 ilçe hizmet filtresi ve 42 taslak korunur. Gerçek WordPress/Directorist ortamında doğrulanmadı.
- Test: `php tests/test-directorist-audit.php`.
