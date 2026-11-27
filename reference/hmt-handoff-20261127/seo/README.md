# HMT SEO — Kurulu kaynaklarla doğrulanmış birleştirme adayı

Kaynak: 27 Kasım 2026 tarihinde yüklenen `plugins (1).zip`. Arşivde Merkezi Kayıt 0.4.17, SEO 0.2.8, Diş Sağlığı 1.0.1, Ana Sayfa 1.0.2 ve Core 5.3.5 sürüm başlıkları mevcut. WordPress bağlantısı SEO 0.2.8 ve ilgili diğer sürümleri aktif olarak gösterdi; eski Merkezi Konu SEO 0.1.0 pasif.

- Ön kontrol: SOURCE_MATCH_REVIEW_ONLY; 3 PHP blob referansı ve 3 CSS giriş/çıkış SHA-256 eşleşti; sorun yok.
- Değişiklik: 3 CSS, 1 mevcut PHP ve 4 yeni yardımcı PHP dosyası. 5/5 PHP lint başarılı.
- Önceki ham sunucu HTML arşiviyle gerçek kurulu Safe Head dosyası kullanılarak 2/2 atomik dönüşüm başarılı (yalnız offline_preview_only).
- `review-overlay/` inceleme adayları, `rollback-files/` mevcut değişen dosyaların orijinal kopyalarıdır. Yeni dört dosyanın geri alma listesi report.json içindedir.
- Bu bir kurulum ZIP'i değildir. Tam HTML ve aday hash'ine bağlı mevcut onay mekanizması, istekler arasında değişken HTML varsa kapalı kalır. Çift onay, kapsam ve noindex korumaları gevşetilmedi. Gerçek WordPress çalıştırma ve etkileşimli tarayıcı kabulü yapılmadı.
- Ana sayfa 1.0.2 kaynakta yalnızca TR 6984 sayfasını hedefliyor; EN eşleştirmesi ayrı düzeltmedir.
- Sunucuda değişiklik yok. Canlı dağıtım NO-GO. Arşive yalnız SEO adayının gerekli dosyaları, geri alma kopyaları ve hash/test raporları alındı; bütün plugins arşivi kopyalanmadı.
