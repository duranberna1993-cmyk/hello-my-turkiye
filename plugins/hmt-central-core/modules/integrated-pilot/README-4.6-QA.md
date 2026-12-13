# HMT 4.6 — İlçe konumu onay öncesi hazırlık denetimi

- 4.5 salt okunur coğrafi kanıt tablosuna ilave olarak, sekiz ilçe için **onay öncesi hazırlık** raporu gösterilir.
- Kontroller: il kökü ve Polylang dili; ilçe terim ID; yinelenen ID; önceki yapısal denetim; gerçek terim ID, üst il, dil, ad ve slug.
- `eligible_for_manual_geographic_review` **onay değildir**. Tüm satırlarda `geographically_approved=false`, `safe_for_public_filter=false`.
- İşletme veya ilçe kayıtları **kaydedilmez, yayımlanmaz, filtrelere bağlanmaz**. Kullanıcıya açık hizmet sunumu yoktur.
- Gerçek Directorist terimlerinin coğrafi kimliği ve işletmelerin adresleri yalnızca canlıya eşdeğer test ortamında manuel kontrolle doğrulanabilir.
- Mevcut 42 Zonguldak taslağı, sayfalar, Polylang eşleşmeleri, tatil planlayıcı ve önceki denetim raporları korunur.
- Test: `php tests/test-directorist-approval-readiness.php`; diğer PHP testleri ve Python testleri de çalıştırılmalıdır.
