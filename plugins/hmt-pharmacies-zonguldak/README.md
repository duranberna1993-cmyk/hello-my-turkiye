# Zonguldak Eczaneler · 1.0.1

**Kapsam:** `https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=pharmacies` adresine özel. WordPress Zonguldak il sayfası #6984, ortak `[hmt_integrated_province province="zonguldak" lang="tr" layout="motion"]` kısa kodu ve diğer 21 konu değiştirilmez.

## Tasarım ve içerik

- Medikal 1.2.5 ve Sağlık 1.0.2 tasarımından türetilen bordo `#a3263a`, krem işletme kartları, Tienne başlıkları, 9 farklı eczane/sağlık motif dosyası ve hareketli kartlar.
- Eczane ortamını gösteren mevcut konu görseli, açık fotoğraf ve solda okunabilir bordo geçiş, yalnızca girişte **3 kayıt · 8 ilçe**; işletme keşif, resmî nöbet ve ücretsiz kayıt bağlantıları.
- Tek panelde eczane arama açıklaması + gerçek ilçe filtre düğümleri. Eski tekrar eden rehber girişi silinir.
- **Nöbetçi eczaneler** için Zonguldak Eczacı Odasının güncel resmî sitesi; hiçbir statik kayıt nöbetçi olarak etiketlenmez. İlçe ve tarih önemlidir.
- 6 ayrı ilaç/e-Reçete danışma kartı, 4 eczaneye gitmeden kontrol maddesi, 4 resmî portal ve SGK açıklaması.
- Gökmen Eczanesi, Ada Eczanesi ve Bizim Eczane mevcut adres/telefon/harita/sahiplenme bağlantılarıyla korunur.
- Üstte 3 eczane, altta 3 farklı sağlık/medikal işletmesi olan **iki Merkezi Banner'ın mevcut orijinal düğümleri taşınır**, içerik/veri/ödeme iddiası değiştirilmez. Kullanıcıya gösterilen yegâne alt banner 21 konu bölümünden sonra kalır.
- Sekiz ilçede eski turistik gezi metinleri ve müze/yayla rota bağlantıları temizlenir; eczane erişimi, ilçe merkezine yol tarifi ve nöbet sorgulama butonları gelir.
- Gömülü ayrıntılı rehber `details.hmtfood__supplement` kaldırılır. 8 açık FAQ kartı; 4 sağlık konu bağlantısı; kompakt kayıt/sahiplenme alanı.
- 21 konu bağlantısı ve global footer değiştirilmez.

## SEO

- **Focus keyword:** Zonguldak eczaneleri. Yan ifadeler: Zonguldak nöbetçi eczane, Zonguldak eczane adresleri, Zonguldak eczane telefonları, Zonguldak e-Reçete.
- Konuya özel title/description/canonical/OG/Twitter ve `CollectionPage`/`BreadcrumbList`/`ItemList` JSON-LD.
- ThinkRank ve Rank Math kaynaklı mükerrer meta etiketleri **yalnızca bu görünüm için** tekilleştirilmiştir.
- Ortak şehrin post meta focus keyword alanına yazılmaz: aksi durumda 21 konu SEO'su etkilenebilir. Mevcut test `noindex,nofollow` politikası korundu; üretim indekslenebilirlik ve Google JS rendering ayrı denetlenmelidir.

## Test · 24 Kasım 2026

- WordPress plugin **1.0.1 etkin**, PHP lint / JavaScript syntax hatasız.
- Gerçek tarayıcı: Merkez filtresi iki gerçek kayıt, Kozlu filtresi bir kayıt, Tümü üç kayıt gösterir.
- 3 dizin işletmesi, üst-alt 3'er banner, 6 konu kartı, 4 kontrol, 4 portal, 8 ilçe, 8 açık FAQ, 21 konu doğrulandı. Eski turizm metinleri kalmadı.
- 1440px masaüstü ve 390px mobilde gerçek ekran görüntüsü; yatay taşma sıfır. Mobil ana CTA'nın bordo zemindeki kontrastı 1.0.1'de artırıldı.
- **Geri alma:** WordPress'te `hmt-pharmacies-zonguldak` eklentisini devre dışı bırak; veritabanında veya ortak kısa kodda kalıcı değişiklik yok.

## Kaynak dosyaları

`hmt-pharmacies-zonguldak.php`, `assets/pharmacies.js`, `assets/pharmacies.css`, `assets/motifs/*.svg`. GitHub geliştirme dalı dosyaları WordPress'e otomatik dağıtılmaz.
