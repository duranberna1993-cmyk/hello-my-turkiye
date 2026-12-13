# Hello My Türkiye 5.3.3 · Zonguldak Gezi Rehberi

HMT Central Core 5.3.2 güncellemesi. Mevcut, aynı klasör adlı eklentinin üzerine yüklenir. HMT Directory Template 1.0 ayrı bir yönetici önizlemesidir.

Önce daha önce oluşturulan Zonguldak pilot taslağında aynı kısa kodla önizleyin:

```text
[hmt_integrated_province province="zonguldak" lang="tr" layout="motion" preview="yes"]
```

Günlük İhtiyaçlar bölümü sayfanın sonunda, kaynakçanın hemen üstündedir. Altı hızlı erişim kartı konu kartlarına gider. Harici konu sayfası bağlantıları, mevcut 5.2.0 doğrulanmış eşleştirme kurallarıyla gösterilir. Sekiz ilçe aynı sayfada açılır. Yol tarifi bağlantısı seçilen gezi durağını veya ilçe merkezini açar. Resmî Web Sitesi düğmesi ilçeye ait belediye, kaymakamlık veya resmî kurum sayfasına gider. İşletmeni Ekle düğmesi mevcut Directorist sayfa eşleştirmesini kullanır. Yeni ilçe sayfası veya işletme oluşturulmaz.

## Zonguldak için arama ayarları

| Ayar | Türkçe #6984 | İngilizce #6985 |
| --- | --- | --- |
| Başlık | Zonguldak Gezi Rehberi: Gezilecek Yerler ve İlçeler | Zonguldak Travel Guide: Places to Visit & Districts |
| Odak ifade | Zonguldak gezilecek yerler | places to visit in Zonguldak |
| Meta açıklama | Zonguldak’ta gezilecek yerleri ve sekiz ilçeyi keşfedin. Maden Müzesi, Gökgöl Mağarası, Filyos, yöresel yemekler ve ulaşım için öneriler bulun. | Plan a trip to Zonguldak. Explore its eight districts, the mining museum, Gökgöl Cave, Filyos, local food and transport options. |

Başlık ve açıklama yalnızca ilgili yayımlanmış Zonguldak sayfasında, hareketli kısa kod kullanıldığında devreye girer. Yoast ve Rank Math için mevcut sayfaya özel başlık ve dolu meta açıklaması önceliklidir. Odak ifade, varsa SEO eklentisinin editör alanına girilebilecek referans değerdir. Eklenti yüklenirken editör ayarı yazılmaz. Kalıcı adresler ve Polylang dil eşleştirmesi WordPress’teki mevcut işleyişten gelir. Yayımlanmış sayfa kısa kodunda `preview="yes"` kullanılmaz.

Kaynaklar rehber sonunda bulunur. Canlı WordPress çıktısı, Search Console ve AdSense değerlendirmesi canlı site üzerinden ayrıca kontrol edilir.

## Gezi rotaları ve ortaklıklar

Bir günlük Zonguldak merkez rotası ve iki günlük Ereğli–Filyos rotası bulunur. Bilet.com bağlantısı, verilen `referrer` parametresiyle ve ortaklık etiketiyle yönetici önizlemesinde gösterilir. Ziyaretçi tarafında `hmt_ip_zonguldak_bilet_tracking_verified` filtresi varsayılan olarak kapalıdır. Uçtan uca takip doğrulandıktan sonra merkezden etkinleştirilebilir. GetYourGuide, şehir ve konu için doğrulanmış teklif sağlayıcısı ve izinli alan adı varsa mevcut sponsorlu bağlantı bölümünü kullanabilir. Paket takip betiği veya widget yüklemez.

## Yayın ve konu yönlendirmesi

- Zonguldak için Türkçe ve İngilizce 21 konu kaydı yayıma açıldı. Merkezi katalog 81 il ve 21 konu için aynı veri yolunu kullanır.
- İl kartı, doğrulanmış ayrı konu sayfasına bağlanır. Ayrı sayfa henüz eşlenmemişse, yayıma açık konu mevcut ilin URL’sinde `?hmt_konu=history` gibi ayrı bir konu görünümüne açılır. Her konu görünümü içeriği ilgili il, dil ve havuzdan okur. Aynı konuya sonradan doğrulanmış WordPress sayfası bağlanabilir.
- Dört Zonguldak fotoğrafının kaynak ve lisansı, rehberin sonundaki Fotoğraf kredileri bölümünde görünür.
