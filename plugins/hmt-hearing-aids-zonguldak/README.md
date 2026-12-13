# HMT Zonguldak İşitme Cihazları — 1.0.0

**Kapsam:** `https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=hearing_aids` yalnız bu konu görünümüne özel. WordPress Zonguldak şehir sayfası #6984 ve ortak `[hmt_integrated_province province="zonguldak" lang="tr" layout="motion"]` kısa kodu değiştirilmez. Kök tema, içerik havuzu, Directorist kayıtları, Polylang ve Tatil Planlayıcıya müdahale edilmez.

**Fotoğraf:** Kullanıcının gönderdiği 1600×1000 WebP, WordPress medya ID **9752**: `/wp-content/uploads/2026/11/hmt-zonguldak-isitme-cihazlari-kapak.webp`. İlgili Zonguldak işletmesine ait olduğu iddia edilmez; kapağın ve sosyal paylaşımın görselidir.

**Tasarım:** HMT'nin mevcut bordo `#a3263a`–krem premium tıbbi tasarım dili; işitme, ses dalgası, batarya, kulak bakımı gibi SVG motifleri; hover animasyonları, 390px mobil grid, reduced motion. Fotoğraftaki kulak ve cihaz modelleri sağ tarafta; sol yazı bordo geçiş üstünde okunur.

**Korumalar ve kapsam kararları:**
- Kayıtlı üç işletme ve orijinal Directorist kartları: A Plus İşitme Cihazları Merkezi, Herkül İşitme Cihazları, Ramses İşitme Cihazları. İsimler, adresler, telefon, harita ve sahiplenme linkleri değiştirilmez. Yalnız görünen bölüm başlığı yeniden düzenlenir.
- Yalnızca konunun **ilk** mevcut üçlü merkezi bannerı korunur. Alt Optikler bannerı bu görünümden çıkarılır; merkezi banner verileri silinmez. Ücretli üyelik/sponsorluk iddiaları eklenmez ve mevcut etiketler değiştirilmez.
- Orijinal ilçe filtre DOM elemanları yeni motifli rehber paneline taşınır; fonksiyon korunur. Ayrı turistik `Zonguldak İlçelerini Keşfet` kutusu ve gömülü eski rehber çıkarılır; 21 konu/footer korunur.
- Kullanıcı butonları: `İşletmeleri Keşfet → #hmtfood-list`, `İşletmeni Tanıt → /hmt-test/iletisim/`. Altta ücretsiz kayıt ve işletme giriş butonları ayrıca yer alır.
- 8 işitme cihazı türü ve kullanım kartı, KBB ve işitme testi, 4 satın alma kontrolü, SGK/2026 sözleşmesi/ÜTS, 3 bakım kartı, 4 resmî portal, 112/184, 8 açık SSS, 7 ilgili sağlık rehberi (kendisine bağlantı vermez).
- Kamu KBB: Zonguldak Atatürk Devlet Hastanesi resmî KBB sayfası. Diğer ilçelerde doğrulanmamış cihaz merkezleri veya hastane branşları uydurulmaz.
- Sayfada kaynakça/dipnot görünmez. Kullanıcıyı resmî sistemlere yönlendiren ilgili bordo butonlar bulunur.

**SEO ve odak:**
- SEO başlığı: `Zonguldak İşitme Cihazı Merkezleri | SGK ve Uygulama Rehberi`.
- Focus ifadesi `Zonguldak işitme cihazı merkezleri`; ikincil ifadeler `Zonguldak işitme cihazları`, `işitme cihazı SGK`, `işitme testi`, `işitme cihazı uygulama merkezi`.
- Konuya özel title, meta description, canonical, OG/Twitter ve JSON-LD CollectionPage/BreadcrumbList/ItemList. İki SEO eklentisinin mükerrer başlık/metaları sadece ilgili sayfada temizlenir.
- Şehir sayfası 21 konu arasında paylaşıldığı için küresel Rank Math odak anahtar kelimesi post-meta alanı değiştirilmez. Test ortamının `noindex,nofollow` ayarına müdahale edilmez; içerik ve SEO çalışması Google indeksi ya da AdSense onayı garantisi değildir.

**Test/geri alma:** PHP lint ve JS syntax kontrol edildi. Canlı DOM ve mobil piksel kontrol sonuçları ayrı kaydedilmelidir. WordPress Eklentiler panelinden `hmt-hearing-aids-zonguldak` kapatılırsa önceki görünüm geri gelir, kayıt verisi korunur.
