# HMT 4.4 — Salt okunur ilçe işletme durum raporu

- Yönetici, Zonguldak için TR veya EN il kök terimini ve sekiz ilçe terimini **elle** girip nonce korumalı denetimi çalıştırır.
- 4.2 yapısal denetiminden geçmeyen, mükerrer veya eksik terimler için sorgu yapılmaz; sayılar `—` gösterilir.
- Yapısal olarak tutarlı terimlerde `at_biz_dir` için `publish`, `draft`, `pending`, `private` sayıları alınır. `include_children=false` ve `posts_per_page=1` ile sorgular sınırlıdır.
- **Yapısal tutarlılık coğrafi doğrulama değildir.** Sayılan kayıtlar ziyaretçiye gösterilmez, eşleştirme veya yayın onayı verilmez.
- En fazla sekiz terim, 32 sorgu. Yalnızca yönetici isteğiyle çalışır; ilk sayfa yüklemesinde genel tarama yoktur.
- Canlı WordPress/Directorist verileri ve Polylang terim dili staging ortamında ayrıca doğrulanmalıdır.
- Mevcut sayfalar, taslaklar, menüler, Polylang bağlantıları ve tatil planlayıcı değiştirilmez.
