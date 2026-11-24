# HMT Zonguldak Özel Klinikler 1.0.1

Yalnızca https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=private_clinics görünümünde çalışır.

Kapsam:
- Kullanıcının sağladığı gerçek klinik fotoğrafı, WordPress medya ID 9736
- Mevcut 3 Directorist işletme kaydı ve İLK Merkezi Banner (3 işletme) korunur
- İKİNCİ banner bu görünümde gösterilmez; bannerın kayıtları değiştirilmez
- Gömülü 'Bu konuyla ilgili ayrıntılı rehber' ve 'Zonguldak İlçelerini Keşfet' bu görünümde kaldırılır
- Gerçek ilçe filtreleri DOM düğümleriyle taşınır; ayrı ilçe sayfası oluşturulmaz
- 8 uzmanlık ve klinik türü, kurum seçimi, SGK/ücret, hasta hakları, resmî sistem, 112/184, 8 FAQ, 7 ilgili sağlık rehberi
- Bordo/krem marka renkleri, 10 özgün/yeniden kullanılan tıbbi SVG motifi, responsive kartlar
- SEO title/description/canonical/OG/Twitter ve CollectionPage BreadcrumbList ItemList
- Test robots noindex politikası değiştirilmez; ortak il WP meta focus keyword değiştirilmez
- Resmî butonlar: Zonguldak İl Sağlık Müdürlüğü, e-Nabız, MHRS (kamu randevusu), e-Devlet, SGK, 112, 184
- Randevu, fiyat veya belirli branşın herhangi bir firmada bulunduğu iddia edilmez
- Geri alma: Sadece hmt-private-clinics-zonguldak eklentisini kapatın

- Hero ikinci buton: İşletmeni Tanıt → `/hmt-test/iletisim/` (kullanıcının sağladığı link). Alt işletme paneli ücretsiz kayıt ve giriş bağlantılarını korur.
