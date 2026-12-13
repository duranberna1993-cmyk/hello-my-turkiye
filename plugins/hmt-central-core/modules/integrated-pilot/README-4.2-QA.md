# HMT 4.2 — Directorist ilçe terim ID incelemesi (salt okunur)

- `HMT_IP_District_Review_420::inspect($assignments, $province_term_id, $language)` yalnızca **açıkça verilen** terim ID eşleştirmelerini inceler.
- Zonguldak sekiz ilçesi için kayıt döndürür. Eksik, yinelenen, yanlış üst terim ve yanlış Polylang dilini raporlar.
- Polylang terim dili API yoksa veya il kökü doğrulanamazsa başarısız-kapalı davranır.
- Yapısal tutarlılık **coğrafi kimlik doğrulaması değildir**; bütün sonuçlarda `verified=false`, `safe_for_public_filter=false`.
- Bu sürümde canlı işletme filtrelemesi **bilerek etkinleştirilmez**. Gerçek terim ID'leri sağlanmadan otomatik eşleştirme yapılmaz.
- Mevcut sayfalar, taslaklar ve Directorist verileri değiştirilmez.
- Test: `php tests/test-directorist-district-review.php`; mevcut testler ayrıca çalıştırılmalıdır.
- Canlı WordPress testi yapılmamıştır; staging onayı gerekir.
