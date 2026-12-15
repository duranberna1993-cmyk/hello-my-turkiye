# HMT — Esnek içerik, metin ve görsel yönetimi

15 Aralık 2026. Kullanıcı talimatı; uygulama veya kabul kaydı değildir.

## Kullanıcı kararı
- Tarih ve Kültür gibi esnek editoryal sayfalarda en az 5 bölüm, yapay üst sınır yok. Başlıklar ve içerik şehir verisinden gelir, Zonguldak'ın sabit 15 anlatımı tüm illere zorlanmaz. Beşten az gerçek kayıt varsa kalan bölüm yer tutucudur; tarihî bilgi uydurulmaz.
- Gezilecek Yerler'deki kart yönetimi örnek alınarak mevcut Merkezî Tasarım ve İçerik Yönetimi panelinden şehir ve konu seçilip başlık, giriş, bölüm başlığı, açıklama/paragraflar, görsel, alternatif metin, bağlantı ve düğme metinleri, sıra, bölüm ekleme ve gizleme/düzenleme yönetilebilmeli. SEO ayrı mevcut sekmede korunur. TR/EN metinler bağımsız, fotoğraf ve değişmez bölüm kimliği ortak; sıralama değişince fotoğraf başka bölüme taşınmaz. Silmek yerine gizleme ve geri alma tercih edilir; en az beş görünür tasarım yuvası korunur. Ortak tasarım, sağ-sol dönüşüm ve mobil düzen korunur.
- Veri yok, kısmi veri ve tamamlanmış veri aynı konu renderer'ını kullanır. Boş veya kısmi alan başka ilin verisiyle tamamlanmaz. Fiziksel ve sorgu adresi için tek doğrulanmış şehir/konu/dil bağlamı; mevcut URL/SEO/Polylang/Directorist davranışı korunur.
- R4 işletme daveti, ortak footer ve 15 rehber, üst/alt üçlü vitrin, 973 ilçe sistemi ve 1–30 gün Tatil Planlayıcı motoru korunur. Zonguldak ve Bartın'ın onaylı bölümleri kaybolmadan, özgün kaynaklar ve var olan kayıtlar korunarak ilerlenir. Yeni eklenti veya il bazlı PHP/CSS yok; mevcut merkezi depolar kullanılmalı.

## İncelenen gerçek kaynaklar
- `hmt-design-center/includes/central-content-management.php`: Metinler sekmesi Alışveriş, Gezilecek Yerler ve ana sayfa için özel form kullanıyor; Tarih ve Kültür genel planlanan sekmeye düşüyor. `hmt_dc_cm_save_section_images()` ve tasarım görselleri tablosu `hmt_dc_standard_sections()` sözleşmesinin sabit ID'lerini kullanıyor.
- `hmt-design-center/includes/page-standard.php`: `hmt_dc_standard_chapter_bounds()` ve `hmt_dc_standard_chapter_errors()` değişken içerik listesi desteği içeriyor. `hmt_dc_section_image_id()` mevcut il/konu/bölüm görsel alanını okuyor.
- `hmt-zonguldak-places-data/includes/places-card-management.php`: `hmt_pcm_records`, `hmt_pcm_save`, `hmt_pcm_panel` kimlikli kartlar, sıralama, gizleme ve düzenleme örneği; ayrı kategori/konum mantığı tarih sayfasına kopyalanmamalı.
- Kurulu Tarih Boş Tasarım R1 aday kaynağı SHA256 ccdf41bb174fe328ab70c0308b85b7827519d3fdf7b255c0a541f688ad4aa00d: `empty_history_chapters()` yalnız boş ortak sorgu bağlamını işler. Dolu içerik daha önceki metin yoluna düşer; tek renderer henüz tamamlanmadı.
- Bolu gerçek tarayıcı kontrolü: `hero` ve `narrative_03` için WP medya 1702 seçilmiş, TR/EN'de doğru iki farklı alanda görünmüş. Yeni dinamik kimlik düzeninde bu mevcut eşleşmeler açıkça korunmalı; indeks kaydırarak fotoğraf aktarma yok.

## Kabul koşulları
1. Kaynak/kurulu SHA doğrula, staging kimliği ve noindex doğrula. Sunucuda Python yasak, WP-CLI yok. Bash/PHP CLI 8.3; yedek ve geri dönüş. Yoğun/paralel HTTP testi yok.
2. Boş, kısmi, dolu içerik; 5 ve 15'ten fazla bölüm; ekleme, sıralama, gizleme/geri alma; bağımsız TR/EN metin ve ortak fotoğraf; hatalı medya ve çakışan ID reddi; mevcut kayıtların saklanması.
3. Örnek TR/EN fiziksel ve sorgu adresleri; panel kaydı gerçek çıktıya yansır; Zonguldak ve Bartın korunur. Önceki başarılı fotoğraf seçimi tekrar edilmez, yalnız değişen kimlik ve düzenleme işlevi kontrol edilir.
4. Kullanıcı onayı olmadan canlı siteye geçilmez. Bu belge tek başına kod uygulanmış veya test edilmiş anlamına gelmez.
