# HMT Zonguldak Events v0.5.0 — Bölüm 11 ve 12

Kapsam: Yalnızca `/hmt-test/sehirler/zonguldak/?hmt_konu=events` ve WordPress TR sayfa #6984.

- 11: Zonguldak’ta Akşam Ne Yapılır? (kültür, sahil, tiyatro, bilet duyurusu bağlantıları)
- 12: Mevsimlere Göre Zonguldak Etkinlikleri (ilkbahar, yaz, sonbahar, kış; rehber bağlantıları)
- İki Pixabay görseli WP medya ID 9452 ve 9453, sayfada küçük kopyaları kullanılır.
- İki yeni kartın HTML’si `the_content` filtresinde yalnızca `events` rotasına eklenir; JS yalnızca doğru konuma taşır.
- 1–10 kartları, ilçe/21 konu bölümü, vitrin, Tatil Planlayıcı ve diğer sayfalarda değişiklik yoktur.
- 07/09 görsel düzeni CSS düzeltmesi korunmuştur.
- Özel stiller sadece `#hmt-events-last-two` altında. Masaüstü iki sütun; mobil tek sütun.
- Fotoğraflar Zonguldak’tan değildir ve temsili olarak `alt` içinde açıklanır. Ziyaretçi sayfasına kaynakça eklenmez.


## 0.6.0: etkinlik hero ve Rank Math route SEO
- Fotoğraf: WordPress #9455, Pixabay Filyos deniz feneri, 1280x853 px, 159 KB. Ziyaretçi sayfasında kaynak yazısı yok.
- Yeni slogan: KARAELMASIN ŞEHRİ · KARADENİZ’İN RİTMİ.
- Yeni açıklama, CTA ve fotoğraf yalnızca #6984? hmt_konu=events üzerinde uygulanır.
- Rank Math title/description/canonical/OpenGraph/twitter/route focus değeri yalnız bu query'de değiştirilir. 20 diğer query'ye dokunulmaz.
- /hmt-test noindex aynen kalır; 90/100 Rank Math editor skoru garanti edilmez, bu sorgu fiziksel WP sayfası değildir.
- 0.5.0'un diğer tüm rehber HTML/CSS/JS dosyaları değiştirilmemiştir.

## 0.6.1: WordPress `<head>` alanındaki SEO çakışması
- Aktif Rank Math+ThinkRank birlikte jenerik meta açıklaması / kök canonical / çift OG üretiyordu.
- Sadece `events` için `wp_head` çıktısında canonical, description, OG/Twitter title+desc birer kez yazılır.
- Robots/noindex, önceki eklenti çıktıları ve başka 20 konu kesinlikle değiştirilmez.

## 0.6.2: son SEO kalite düzeni
- Aynı routeda tekrar üretilen og:type, og:locale, og:site_name ve twitter:card meta etiketleri tekilleştirildi.
- Filyos fotoğrafının erişilebilir alt yazısı ekran okuyucularında korunuyor; 1280×853 boyutu belirtildi.


## 0.6.3 — Two translucent hero labels and background fallback
- City heading Zonguldak becomes a light translucent independent plate.
- Karaelmas slogan becomes a separate translucent burgundy plate.
- Existing uploaded Filyos image is set both via stylesheet fallback and a high-priority responsive image.
- Only the Zonguldak Turkish events query is modified; 12 content sections and SEO output preserved.


## 0.6.5 — Only events H1 and relevant festival photo
- Replaced hero H1 Zonguldak with a semantic span city label.
- Replaced topic hero H2 with the single H1 "Zonguldak Etkinlikleri ve Festivalleri" in server HTML and JS fallback.
- Event hero now uses existing Pixabay concert photo in the site media library (attachment #9439, 1280x853). Not depicted as a real Zonguldak event.
- Responsive image sizes, contained hero aspect and independent translucent city/theme badges.
- Existing 12 topics, restaurants, district navigation, canonical, staging noindex left untouched.

## 0.6.6 — Astra extra H1 fix
Scoped `astra_the_title_enabled` filter removes the theme-generated Zonguldak H1 only on the events query, leaving the new hero H1. No global theme changes.
