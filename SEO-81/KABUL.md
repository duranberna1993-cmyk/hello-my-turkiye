# Merkezî SEO ve mevcut SEO sekmesi · 12 Aralık 2026

## İlk aday 07f3eaa · geri alındı

- Kurulu Registry SEO sınıfı sunucudaki HMT-GUNCEL-SEO-KAYNAKLARI.tar.gz ile eşleşti. Panel arşivde yoktu. cPanel’den alınan kurulu sürüm GitHub’dan farklıydı ve önce 10ffe6a ile kaydedildi. BASE.sha256 ve NEW.sha256 iki hedefi listeler.
- Kurulum öncesi Chrome örnekleri Bartın TR Planlayıcı, EN Diş Sağlığı, Zonguldak EN Planlayıcı ve TR Plajlar. Dördünde noindex, iki dil bağlantısı, OG/Twitter görselleri ve JSON-LD bulundu. Canonical 0/4, meta açıklaması 2/4. Mevcut panel salt okunurdu.
- Registry artık doğrulanmış sayfa, dil çifti ve konu sağlayıcısını kullanıyor. Planlayıcı kapsam dışı bırakılmıyor. Sağlık üst konusu ve kıyı/iç il yönlendirmesi mevcut anahtarlarla çözülüyor. Sitemap için il adına bağlı onay muafiyeti kaldırıldı. Noindex ortamında konu eklenmez. Mevcut staging sınırı korunur.
- SEO sekmesindeki hmt_dc_seo_overrides seçeneğinde il veya _shared → etkin konu → title/description → tr/en. Ortak şablonlarda {city} zorunlu, {topic} isteğe bağlı. Boşalan alan alt önceliğe döner. Medya mevcut kapaktan gelir. Kayıt için manage_options, seçim ve sürüme bağlı nonce gerekir.
- Yerel PHP 8.3.37 ile kurulu Registry V2 ve registry.json üzerinden 81 × (1 + 15 + 7) × 2 = 3.726 farklı değer okundu. Yerel WordPress taklitleriyle form, yetki, dil ve il izolasyonu, eksik veri, HTML, sitemap ve planlayıcı sınandı. Düzce kıyı anahtarı beaches. Gerçek içerik hazırlığı veya 81 il HTTP kabulü anlamına gelmez.
- Sunucuda tek PHP CLI işleminde kurulu WordPress ile bellekteki aday sınıf kullanıldı. Bartın ve Zonguldak TR/EN home, holiday_planner, health, dentistry ve beaches sağlayıcıları 20/20. Bartın TR Planlayıcı wp_head çıktısında geçici seçenek filtresiyle bir başlık, bir meta açıklaması, bir canonical, iki hreflang ve noindex görüldü. Site veritabanına test değeri kaydedilmedi.
- Yerel geçici dizinde yanlış DB ile check/apply reddi, geçerli check, zorlanmış hata sonrası otomatik dönüş, apply ve manuel rollback doğrulandı. Paket SHA-256 `186ba015bf7684ecda5e0d0c29721242ea829f98ba3953a52efdd0777e02ec5d`. Kurulum paketi depo kökündeki SEO-81-ON-KABUL.tar.gz dosyasıdır. Yalnız iki PHP dosyasını değiştirir. Registry ve diğer eklentilerin depo sürümlerini sunucuya kopyalamayın.

## Staging kabulü ve geri dönüş

- 07f3eaa paketi sunucuda SHA-256, --check ve --apply kontrollerinden geçti. Yedek `/home/hellomyt/.hmt-seo-81-backups/20261212-125959-UIM9pw`.
- SEO sekmesinde 81 il göründü. Bartın Tatil Planlayıcı TR/EN başlık ve açıklamaları panelden kaydedildi. Oturumsuz iki HTTP 200 yanıtında doğru dilde geçici değerler, tek canonical, karşılıklı tr/en, noindex, eşleşen OG/Twitter ve WebPage JSON-LD görüldü. Zonguldak EN planlayıcı 200, tek canonical, tr/en, OG/Twitter ve Schema kontrol edildi.
- Test alanları panelden temizlendi. Başlangıçta bulunmayan hmt_dc_seo_overrides satırı yalnızca beklenen boş yapı doğrulandıktan sonra kaldırıldı. Veritabanı başlangıç durumuyla eşleşti. Bartın TR tekrar özgün başlık/açıklamayı verdi, test işareti 0.
- İç il URL kabulü başarısız. Ankara TR 3002 için WordPress wp kancası öncesi ve sonrasında istek anahtarı beaches kaldı. Panel nature_water_routes seçiyor, eski SEO onay kodu doğrudan beaches arıyordu. Ortak kısa kodlu iç il TR sayfası 0. Gerçek onaylı iç il içerik kabulü bekliyor.
- --rollback OK. Her iki başlangıç dosya hash’i ve staging kimliği doğrulandı. Staging’de başlangıç sürümü etkin.

## Düzeltilmiş aday · kurulum onayı bekliyor

Panel ve ön yüz aynı seo_key işlevini kullanır. İç il SEO kaydı nature_water_routes, genel URL beaches. Canonical, hreflang, sitemap ve önbellek temizleme aynı genel adresi izler. PHP 8.3’te yalnızca ilgili sentetik TR/EN URL, eksik çeviri, kıyı ayrımı ve XML testi geçti. Sunucuya uygulanmadı.

Paket SHA-256 `f9cefd220822540921a2ea542a8390c6aa1822ebb09189de0607c7c25462ba5c`. Onay sonrası ayrı dizinde hash, --check, --apply ve değişiklikten etkilenen eşleştirmeler kontrol edilmeli. Hata durumunda o kuruluma ait yedekle --rollback uygulanmalı.
