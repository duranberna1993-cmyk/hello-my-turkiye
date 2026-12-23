# R60 / R60B / R60C Deniz & Plajlar — 23 Aralık 2026
Kullanıcı görsel kabulü: Zonguldak ve Bartın 12:54 TRT, Düzce 13:02 TRT ("evet tamam simdi"). R60 9/9 mantık testi; R60B gerçek katalog 162/162, 28 kıyı ve 53 iç il; R60C 7/7. Bu canlı HTTP kabulünün tamamı değildir.
- Zonguldak'ın onaylı TR/EN 12 kartı, 3 hikâyesi, mevcut görselleri, güvenlik/ulaşım/karşılaştırma verisi aynı ortak JSON'a aktarıldı. Bartın 20, Düzce 16 kart. 48 mevcut görsel dosyası doğrulandı, tekrar kopyalanmadı. Bolu iç il, plaj kartı gösterilmez; doğrulanmış kayıt varsa doğa ve su rotaları, yoksa hazırlanıyor. Mevcut URL biçimi korunur.
- Zonguldak'a özgü G15/ID kapıları ve banner işletme fotoğrafı JS müdahalesi kaldırıldı, gerçek merkezî bannerlar korunur. Fotoğraf hareketleri ortak JS; CSS şehir özel sayfa-ID seçicilerinden arındırıldı.
- R60B: Katalogda 27 değil 28 kıyı ili bulunduğu için sabit sayı kapısı tüm tasarımı engelliyordu. Sabit sayı kaldırıldı, gerçek Registry listesine göre 162/162 doğrulama. 
- R60C: Düzce #10547 medya kaydı Preview'da yoktu ama onaylı Ceneviz Kalesi dosyası mevcuttu. Kapak ve ilk karta göreli medya adresi eklendi; kapakta eski img yoksa ortak sağlayıcı mevcut doğru fotoğrafı yerleştirir; farklı/eksik kapak HTML'i tüm plaj kartlarını engellemez. Veri dışında il özel runtime koşulu yok.
- Yedekler: HMT-R60-BEACHES.tDVsRye4; HMT-R60B-COAST.L35exCc1; HMT-R60C-BEACHES.Ck4IpRV2. Staging ve canlı yazılmadı. Preview noindex korunur.
## Son SHA-256
- hmt-design-center/includes/beaches-editorial.php 3149f486d96d3582d60a032e0cd8a08238ff9b5ee1d98cfda2a10a839ea12f24
- hmt-design-center/assets/beaches-editorial.css 332a2a3a5cd4cd2c97fb4dc7174f219cd722e5f6c89e1ab3450af9d5018fb0ef
- hmt-design-center/assets/beaches-photo-deck.js cf1f1ea805a80b2d16582397cbfc8ea6fb80e38bfeaeb76749586c47dfd92ee0
- hmt-central-core/modules/integrated-pilot/data/beaches/zonguldak.json 46663b8c8dfcb8a1f5ceeaacd2a6e811a6bd44b7511083fd93d201425aa7a1b2
- hmt-central-core/modules/integrated-pilot/data/beaches/duzce.json fdc43f2ee1eb8401f72906af55c3e55e0ade64d04ef198e74ad692464b9de9f0
- Bartın/Bolu verileri değişmedi.
Sırada Ekonomi & OSB, sağlık ailesi, merkezî veri aktarımı, sistem ve canlı geçiş kabulü. Bu belge kurulum paketi değildir.
