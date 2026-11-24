# Zonguldak Alışveriş Rehberi – 24.11.2026 Devir ve Test Raporu

**Kapsam:** Yalnızca \`/hmt-test/sehirler/zonguldak/?hmt_konu=shopping\`; diğer konu, il, canlı alan ve Tatil Planlayıcı kapsam dışı.

## Koruma / geri alma
- Başlangıçta WordPress #6984 iki blok içeriyordu: \`core/shortcode\` ve \`core/html\` (ana sayfa giriş düzeni).
- Değişiklik öncesi tam içerik: \`reference/zonguldak-shopping-before-2026-11-24.txt\`.
- Yeni eklenti adayı: \`reference/zonguldak-shopping-premium-2026-11-24.html\`. WordPress #6984'te **üçüncü** \`core/html\` bloğu olarak eklendi. **Diğer iki blok değiştirilmedi.**
- Geri alma: WordPress #6984'te yalnız **3. bloğu (indeks 2)** kaldır; kısa kod ve ana sayfa resim düzenleme bloğuna dokunma.

## İçerik ve tasarım
- Tienne tipografisi; bordo \`#A3263A\`, krem \`#FFF8F4\`; AVM, çarşı, baston, dokuma, yöresel ürünler için ayrı motif ve süslemeler.
- Geniş fotoğraflı hero, kartlı AVM rehberi, yerel dükkânlar, gerçek Devrek bastonu ve elpek fotoğrafları, Pexels temsili butik/pazar fotoğrafları.
- AVM adlandırması: \`Esas 67 Burda / Demirpark\` (aynı AVM). Diğerleri WestaLife, Özdemirpark, Ereylin, Ay City.
- 3 alışveriş rota metni, SSS, geçerli ücretsiz işletme kaydı ve işletme girişi butonları.
- SEO: yalnız alışveriş URL'sinde tarayıcı tarafı title/description/OpenGraph/Twitter kartı ve CollectionPage JSON-LD oluşturulur; odak ifade "Zonguldak alışveriş rehberi". Rank Math'in sunucu tarafı konu özel focus keyword/canonical kaydı bu düzenlemeyle değiştirilmedi.
- Mevcut banner verisini silmez. Eski rehber içinde banner düğümü tespit edilirse muhafaza edilir.

## WordPress medya
- #9815: Pexels AVM iç mekân, 2560×1441 (temsili, şehirde gerçek AVM olduğu iddia edilmez)
- #9816: Pexels giyim butiği, 1709×2560 (temsili)
- #9817: Pexels Türkiye pazarı, 2048×2560 (temsili)
- #9798: Devrek bastonu gerçek ürün
- #9694: Ereğli elpek bezi gerçek örnek
- Medya açıklamalarında kaynak bilgisi tutulur; ziyaretçi metninde kaynak etiketleri yok.

## Yapılan teknik kontroller
- 24.11.2026 15:45 TRT WordPress kaydı başarılı; \`_content_warnings: []\`.
- WordPress yeniden okuma: sıra \`core/shortcode\`, \`core/html\`, \`core/html\`; orijinal kısa kod blok hash'i değişmemiş.
- Önceki Zonguldak ana sayfa fotoğrafı ayarı korunmuş.
- Yeni CSS, inert HTML template ve JS WordPress render yanıtında bulunuyor.
- JavaScript sözdizimi \`new Function(...)\` ile geçerli bulundu.
- Rehber bölümlerinin ID'leri, görsel URL'leri ve iki CTA href'i ham içerikte kontrol edildi.
- İşletme kayıt sayfası #1917 ve giriş sayfası #1934 WordPress'te yayımlanmış.
- Gerçek tarayıcı masaüstü/mobil kabul ve gerçek tıklama testleri **YAPILMADI**. Browser bağlantısı "originating browser context" eksikliği nedeniyle çalışmadı. Harici public HTML tarama da bu oturumda kullanılamadı. WordPress REST render içeriği JS çalışmasını doğrulamaz.
- Google tarafından JS sonrası indexleme, sunucu canonical/hreflang ve Rank Math konuya özel focus alanları **henüz doğrulanmadı**. Genel indeksleme kararı değiştirilmedi.

## Açık kabul adımları
1. Alışveriş URL'sinde hero fotoğrafı, Tienne, bordo-krem, kartlar ve motiflerin gerçek görünümüne bak.
2. Mobil 375px/768px ve masaüstü 1440px görünümlerini test et; taşma, kırpılma, motif, hover/focus ve erişilebilirlik kontrolü.
3. \`#hmtip-topic-guide\` içinde banner korunması ve içerik tekrarlarını incele.
4. "İşletmeni Ücretsiz Ekle" ve "İşletme Girişi" CTA'larını tıkla, formu doğrula (veri gönderme).
5. Yerel işletme/AVM saat ve açık işletme durumlarını yeniden doğrula.
6. SEO'nun sunucu tarafındaki topic canonical/hreflang, Rank Math focus ve arama sonuçlarını ayrı pilotta ele al.

**ÖNEMLİ:** Canlı dağıtım yapılmadı. Tasarımın tarayıcı kabulü henüz başarılı olarak işaretlenmemeli.
