# Zonguldak İşitme Cihazları — Premium 1.0.0

**Canlı test sayfası:** https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=hearing_aids

**WordPress:** `hmt-hearing-aids-zonguldak` eklentisi 1.0.0 aktif. Eklenti ZIP'i `hmt-hearing-aids-zonguldak-1.0.0.zip` olarak üretildi. Bu GitHub README uygulamanın envanteridir; PHP/CSS/JS kaynaklarının ZIP içindeki tam sürümlerinin bu dizine ayrıca commit edilmesi henüz tamamlanmadı. Eklentinin etkin kodu WordPress test sitesinde yüklüdür; `/wp-content/plugins/hmt-hearing-aids-zonguldak/`.

## Korunan tasarım ve veriler
- **Kullanıcının gönderdiği görsel:** `/hmt-test/wp-content/uploads/2026/11/hmt-zonguldak-isitme-cihazlari-kapak.webp`, medya ID **9752**, 1600×1000. Hem ana giriş hem OG/Twitter görseli.
- **Kapsam izolasyonu:** WordPress il sayfası #6984 ve yalnızca `?hmt_konu=hearing_aids`. Ortak `[hmt_integrated_province province="zonguldak" lang="tr" layout="motion"]` ve 21 farklı konu, Tatil Planlayıcı, Polylang, SEO post-meta, Directory kayıtları veya banner veritabanı değiştirilmedi.
- **Gerçek işletmeler:** A Plus İşitme Cihazları Merkezi, Herkül İşitme Cihazları ve Ramses İşitme Cihazları. Üç Directorist kartının adres, telefon, harita ve sahiplenme bağlantılarına müdahale edilmez. Orijinal ilçe filtre düğümleri yeni rehber paneline taşınır.
- **Tek banner:** Orijinal ilk 3 işletmeli Merkezi Banner korunur. Alt Optikler bannerı bu konu görünümünde çıkarılır; kendi kaynak verisi ve diğer sayfalardaki görünümü korunur.
- Ayrı `Zonguldak İlçelerini Keşfet` turizm paneli ve `Bu konuyla ilgili ayrıntılı rehber` gömülü kutusu kaldırılır. İşletme arama ve ilçe filtresi tek premium panelde birleştirilir.
- Bordo `#a3263a`, krem kartlar, Tienne başlıkları, işitme cihazı ve ses dalgası temalı SVG motifler, responsive kart ve hover animasyonları. Giriş butonları: `İşletmeleri Keşfet → #hmtfood-list`; `İşletmeni Tanıt → /hmt-test/iletisim/`. Alt işletme yönetimi butonları ayrıca korunur.

## Özgün içerikler
- 8 cihaz türü ve uygulama kartı: BTE, RIC, kulak içi, şarj/pil, kalabalık ortam dinleme, çocuk işitmesi, bağlantı ve aksesuarlar, kişiye özel programlama.
- KBB muayenesi ve işitme testi: Zonguldak Atatürk Devlet Hastanesi resmî KBB sayfası ve MHRS; her ilçede var olmayan klinik/cihaz merkezi uydurulmaz.
- 4 satın alma kontrolü; SGK temin ve 2026 sözleşme duyurusu, ÜTS; üç bakım/takip kartı; 4 resmî portal; 112/184 acil ve iletişim farkı; 8 açık soru-cevap.
- 7 diğer sağlık rehberi: Medikal, Sağlık, Eczaneler, Özel Klinikler, Diş Sağlığı, Psikoloji, Optikler. İşitme Cihazları sayfası kendisine bağlanmaz.
- Kaynakça/dipnot kullanıcı arayüzüne konulmaz; doğrulanmış resmî kurumlar yalnızca ilgili bordo butonlarla bağlanır. Belirli ürünü stokta bulundurma, SGK anlaşması, fiyat veya tedavi sonucu iddiası eklenmez.

## SEO ve test
- **Odak kelime:** `Zonguldak işitme cihazı merkezleri`. Yan ifadeler: Zonguldak işitme cihazları, işitme cihazı SGK, işitme testi, işitme cihazı uygulama merkezi.
- Title: `Zonguldak İşitme Cihazı Merkezleri | SGK ve Uygulama Rehberi`. Konuya özel meta açıklaması ve canonical, özgün OG/Twitter başlığı/görseli ve `CollectionPage` / `BreadcrumbList` / `ItemList` JSON-LD.
- Test sitesinin `noindex,nofollow` politikası korunur. Ortak WordPress sayfasının Rank Math focus meta alanı değiştirilmez; 21 konu arasındaki SEO çakışması önlenir.
- PHP lint ve JavaScript syntax kontrolü başarılı; ZIP sha256: `94156ddb1a1ca9e2057d3f99122ceed0763ae8ccaeac29e1643659fcde219ce2`.
- WordPress eklentisi etkin ve SEO sunucu testi HTTP 200, title/meta/canonical/OG doğrulandı; masaüstü/mobil screenshot servisi sayfayı yakaladı. **Firecrawl kredi sınırı nedeniyle DOM filtre tıklama ve piksel kabul testleri tamamlanmadı.**
- Geri alma: sadece `hmt-hearing-aids-zonguldak` eklentisini WP Eklentiler panelinden devre dışı bırakın.
