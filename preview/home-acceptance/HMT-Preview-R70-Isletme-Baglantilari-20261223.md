# HMT R70 — İşletme ortak bağlantı kabulü (23.12.2026)
Preview yalnız. Staging/canlı değişmedi. Directorist kaydı, formu ve sahiplenme eklentisi yeniden kurulmadı.

Önceki çalışma raporu (kullanıcı tarafından sağlandı): 21–23 Kasım Directorist kayıt/giriş, kontrol paneli, sahiplenme, pending onay, 266 işletme türü, fotoğraf ve reklam rezervasyonu. Geçmişte başarılı olan pilot testleri son Preview'ın gerçek kabulü sayılmamalı.

R70 read-only bulguları:
- 707 yayınlanmış, 1 pending işletme.
- Geçerli sayfa çiftleri: add TR 62346 / EN 2780; login TR 62353 / EN 9967; dashboard TR 62352 / EN 62364; claim TR 62359 / EN 62360. Directorist sayfa seçenekleri TR kökler; kısa kodlar mevcut.
- Central Core motion-city business_pages fonksiyonunda EN giriş Staging koşuluna bağlı, giriş için TR kontrol paneli fallback'i vardı. Footer Bridge ek bir giriş filtresi ve TR footer yeniden yazımı içeriyordu.
- HMT_Central_Core::page_id('listing'/'login', dil) mevcut ortak çözümü yeniden kullanıldı. Oturum açıksa Directorist user_dashboard seçeneğinden doğrulanmış karşılıklı Polylang çevirisi; kapalıysa aynı dilde giriş. Dış host ve yanlış dil reddedilir. Footer Bridge ortak resolver kullanır; ikinci filtre kaldırıldı.
- Lint geçti, 5/5 izole mantık testi (TR/EN giriş/panel ve yabancı adres reddi) geçti. Kullanıcı gerçek sayfada “evet sikinti yok” kabulü verdi. Yeni işletme oluşturulmadı, giriş/şifre sıfırlama/claim onayı uçtan uca henüz test edilmedi.
- Yedek /home/hellomyt/HMT-R70-BUSINESS-ROUTES.tfGySnO9
- motion-city.php 0949d1295b48712a1c2f0dfd4001695b791f9cec97798991d3078554891dc4ef -> 31a90e8982837d4f79d601d1e15b5f12d11ec5ef3666edf24944f2b3563005d5
- hmt-footer-bridge.php 4aef98f9a38a239f9d1aa9ae277de8cd2e239a9d5038f285a7db0d18cd4ef76c -> 6ec8ab495c919cdd4b17570f3c32734cf5d23d7b9e550f2ac0ad5472ec86290c

Sırada: Directorist formunda kategori ve il/ilçe, pending/moderasyon, sahiplenmede güvenli yetki ve dil, profil/fotoğraf yönetimi, sponsor rezervasyonu ve canlı uyumluluğu. Ödeme yalnız ayrı izin ve gerçek sistem hazırlığıyla.
