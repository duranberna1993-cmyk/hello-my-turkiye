# Merkezî SEO ve mevcut SEO sekmesi · 12 Aralık 2026

**Ön kabul. Staging kurulumu ve kayıtlı HTTP kabulü kullanıcı onayını bekliyor.**

- Kurulu Registry SEO sınıfı sunucudaki HMT-GUNCEL-SEO-KAYNAKLARI.tar.gz ile eşleşti. Panel arşivde yoktu. cPanel’den alınan kurulu sürüm GitHub’dan farklıydı ve önce 10ffe6a ile kaydedildi. BASE.sha256 ve NEW.sha256 iki hedefi listeler.
- Kurulum öncesi Chrome örnekleri Bartın TR Planlayıcı, EN Diş Sağlığı, Zonguldak EN Planlayıcı ve TR Plajlar. Dördünde noindex, iki dil bağlantısı, OG/Twitter görselleri ve JSON-LD bulundu. Canonical 0/4, meta açıklaması 2/4. Mevcut panel salt okunurdu.
- Registry artık doğrulanmış sayfa, dil çifti ve konu sağlayıcısını kullanıyor. Planlayıcı kapsam dışı bırakılmıyor. Sağlık üst konusu ve kıyı/iç il yönlendirmesi mevcut anahtarlarla çözülüyor. Sitemap için il adına bağlı onay muafiyeti kaldırıldı. Noindex ortamında konu eklenmez. Mevcut staging sınırı korunur.
- SEO sekmesindeki hmt_dc_seo_overrides seçeneğinde il veya _shared → etkin konu → title/description → tr/en. Ortak şablonlarda {city} zorunlu, {topic} isteğe bağlı. Boşalan alan alt önceliğe döner. Medya mevcut kapaktan gelir. Kayıt için manage_options, seçim ve sürüme bağlı nonce gerekir.
- Yerel PHP 8.3.37 ile kurulu Registry V2 ve registry.json üzerinden 81 × (1 + 15 + 7) × 2 = 3.726 farklı değer okundu. Yerel WordPress taklitleriyle form, yetki, dil ve il izolasyonu, eksik veri, HTML, sitemap ve planlayıcı sınandı. Düzce kıyı anahtarı beaches. Gerçek içerik hazırlığı veya 81 il HTTP kabulü anlamına gelmez.
- Sunucuda tek PHP CLI işleminde kurulu WordPress ile bellekteki aday sınıf kullanıldı. Bartın ve Zonguldak TR/EN home, holiday_planner, health, dentistry ve beaches sağlayıcıları 20/20. Bartın TR Planlayıcı wp_head çıktısında geçici seçenek filtresiyle bir başlık, bir meta açıklaması, bir canonical, iki hreflang ve noindex görüldü. Site veritabanına test değeri kaydedilmedi.
- Yerel geçici dizinde yanlış DB ile check/apply reddi, geçerli check, zorlanmış hata sonrası otomatik dönüş, apply ve manuel rollback doğrulandı. Paket SHA-256 `186ba015bf7684ecda5e0d0c29721242ea829f98ba3953a52efdd0777e02ec5d`. Kurulum paketi depo kökündeki SEO-81-ON-KABUL.tar.gz dosyasıdır. Yalnız iki PHP dosyasını değiştirir. Registry ve diğer eklentilerin depo sürümlerini sunucuya kopyalamayın.

## Devam

Onay sonrası web kökü dışında paket hash doğrulaması, ardından `bash kur.sh --check` ve `bash kur.sh --apply`. Yedek kökü `/home/hellomyt/.hmt-seo-81-backups`. Kurulum sırasında dosya veya son kimlik/API kontrolü hatası otomatik geri dönüş başlatır. Kurulumdan sonraki tarayıcı kabulünde hata olursa `bash kur.sh --rollback YEDEK_KIMLIGI`. Dosya geri dönüşü SEO seçeneklerini değiştirmez.

Panelde seçimin, kayıt ve temizleme işleminin gerçek TR/EN HTTP çıktısına etkisini izole bir değerle doğrula ve seçeneği önceki haline getir. Mevcut noindex’i koru. XML üretimi yalnızca yerel senaryoda sınandı. Canlı yayın ve Site Kit kapsam dışı.
