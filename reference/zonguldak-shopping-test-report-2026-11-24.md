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

## 24 Kasım 2026 16:02 — kullanıcı geri bildirimi doğrultusunda onarım

- Yalnızca Zonguldak TR `?hmt_konu=shopping` görünümü için giriş üst yazısı `HELLO MY TÜRKİYE · ZONGULDAK`, başlık `Zonguldak Alışveriş Rehberi`, açıklama `Çarşıların renkleri, ustaların emeği, Karadeniz’in yöresel ürünleri` olarak değiştirildi.
- Girişte iki CTA eklendi: `İşletmeleri keşfet` → `#hmtfood-list`; `İşletmeni tanıt` → `/hmt-test/iletisim/`. Hedef tespit edilemezse anchor `#hmtip-services` başlangıcında oluşturulur.
- Tienne ve alt çizgisiz linkler için ilave sıkı CSS; `Zonguldak’ın Alışveriş İşletmeleri` listesindeki kartların kırmızı arka planını krem renge döndüren sınırlı stil; `YEREL ESNAFA DESTEK` promosyonu bordo-krem olarak stillendi.
- Eski `Bu konuyla ilgili ayrıntılı rehber` ve shopping kaynak ayrıntılarının ziyaretçi görünümünde gizlenmesine özel kod eklendi; asıl Core içerik silinmedi.
- Genel butik fotoğrafı Zonguldak kent sokaklarının gerçek fotoğrafı (#9657), Türkiye pazar fotoğrafı Zonguldak'taki yöresel ürün işletmesi fotoğrafı (#9274) ile değiştirildi.
- WordPress kayıt sonrası okuma: #6984 üç blok; orijinal shortcode hash'i değişmedi. WordPress değişiklik zamanı 2026-11-24 16:02:52. Eklenen JS kodları sözdizimi testini geçti.
- Hedef sayfalar WordPress'te yayımlanmış: `/iletisim/` #1202 form içeriyor; `/listeleme-ekle/` #1917 form içeriyor; `/sign-in-2/` #1934 giriş kısa kodu içeriyor. **Gerçek tarayıcı tıklaması doğrulanmadı.**
- **Önemli engel:** Kullanıcının son iletisindeki yeni resim, bu oturumda dosya kataloğuna yüklenmiş/sunulmuş görünmedi. Mevcut shopping hero arşiv fotoğrafı değiştirilmedi; yeni fotoğraf uygulandı iddiasında bulunulmaz. Kullanıcının önceki iletisindeki genel Zonguldak pano resmi ayrı olarak medya #9812'de mevcuttur, fakat bu son resimle aynı olduğu doğrulanmadı.
- Browser connector `originating browser context` hatası verdiği için gerçek görsel kabul, dinamik JavaScript davranışı ve mobil tarayıcı testi açık. **Test yapılmadan tamamlandı denmez.**

## 24 Kasım 2026 22:48 — kullanıcı isteği üzerine giriş fotoğrafı düzeltmesi

- Kullanıcının doğrudan gönderdiği renkli dokuma vitrini fotoğrafı WordPress test ortamına başarıyla yüklendi: **medya #9821**, 2048×1149, `hmt-zonguldak-shopping-giris-kullanici-pexels-37077190.jpg`.
- Shopping bloğunun CSS arka planı ve JS HERO değişkeni, sosyal paylaşım görseli bu yeni dosyayı gösterecek şekilde değiştirildi (üç referans). Image alt metni doğru ürüne göre yenilendi.
- Yalnız shopping görünümüne özgü koşul korundu; TR Zonguldak ana shortcode ve başka konu içerikleri değiştirilmedi.
- WordPress kaydı başarılı ve tekrar okuma doğruladı: #6984 modified **2026-11-24T22:48:49**, yeni resim URL'si render edilmiş WP REST içeriğinde üç kez bulunuyor; tüm buton href'leri mevcut. Medya kaydı #9821 2048×1149.
- İletişim #1202, ücretsiz ilan ekle #1917 ve giriş #1934 sayfaları yayın durumunda doğrulandı. Bu **butonların tarayıcıda gerçekten çalıştığı anlamına gelmez**.
- **Önemli bulgu:** WordPress REST sayfa HTML'sindeki Core shortcode sunucu tarafı ilk hero hâlâ `about.webp` ve eski `ŞEHİR REHBERİ` metniyle geliyor; shopping başlığı ve fotoğrafı JS/CSS ile sonradan değişiyor. Bu nedenle önbellek, script hatası veya yükleme problemi söz konusu olursa kullanıcının eski hero görmesi mümkündür. Gerçek tarayıcıda görsel doğrulanamadı.
- Tarayıcı konektörü orijinal bağlam hatası verdi; Firecrawl kullanılabilir kredi durumu -20, halka açık web fetch ve container DNS de başarısız. Bu yüzden gerçek ekran görüntüsü/mobil/tıklama kabulü **BEKLEMEDE**. Başarı olarak raporlanmamalı.

## 24 Kasım 2026 22:57 — kalıcı ilk giriş düzenleme denemesi (WordPress test)

- Kullanıcı mevcut sayfada eski şehrin hero bölümünün kaldığını bildirdi. WordPress REST çıktısında eski `about.webp` / `ŞEHİR REHBERİ` gerçekten Core kısa kodunda kalıyordu; shopping değişikliği önceki üçüncü HTML bloktaki sayfa sonu JavaScript'e bağımlıydı.
- Değişiklikten hemen önce tam sayfa yedeği: `reference/zonguldak-shopping-wordpress-backup-2026-11-24-2247.txt`.
- Çözüm: shopping'e özel ilk ekran HTML+CSS+erken JavaScript bloğu en başa eklendi; kaynak `reference/zonguldak-shopping-first-paint-v2-2026-11-24.html`. Doğrudan görünecek kapakta kullanıcı tarafından seçilmiş medya #9821 resim, istenen başlık, açıklama ve iki giriş CTA'sı var. Yalnız `/hmt-test/sehirler/zonguldak/?hmt_konu=shopping` için `html.hmt-shopping-active` sınıfı eklenir; eski Core hero gizlenir, diğer sayfalarda yeni blok görünmez.
- Shopping görünümündeki eski kaynak listeleri, ilave ayrıntı bloğu, kırmızı işletme kartları ve yerel esnaf promosyonu için sınırlı CSS düzeltmeleri eklendi.
- WP #6984 kayıt sonrası doğrulama: 4 blok sırası `core/html`, `core/shortcode`, `core/html`, `core/html`; orijinal shortcode hash'i **e8336ac3c6114d3d5390fbb6279fb536e03173cd** değişmedi. Düzenleme zamanı `2026-11-24T22:57:10`.
- İlk görünümde WordPress'e kayıtlı sabit HTML mevcut (eski şehir hero yalnız shopping URL'de erken CSS/JS ile gizlenir). Diğer konular, il ana sayfası, Tatil Planlayıcı ve canlı dağıtım değiştirilmedi.
- Gerçek tarayıcı görüntüsü/JS çalışma/görsel kabul testini bu oturumda yapamadık: bağlı Browser yalnız kaynak tarayıcı bağlamını açabiliyor, o bağlam erişilebilir değil; harici kontrol kotası da yok. WordPress kaynak ve REST doğrulaması **başarılı**, gerçek tarayıcı kabulü **bekliyor**.
- **Geri alma:** WordPress Zonguldak #6984'te yalnızca en üst `core/html` (indeks 0, `hmt-shopping-first-paint-v2`) bloğunu kaldırmak, önceki duruma döndürür. Canlıya dağıtım yok.
