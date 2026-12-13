# HMT Zonguldak Ekonomi & OSB — Premium 1.1.1

## V1.1.1 düzenleme: Sağlık sayfaları standardında bütüncül yerleşim
- Çalışma kapsamı sadece Zonguldak WP #6984, `?hmt_konu=economy` (TR). Diğer iller/konular değiştirilmez.
- Her zaman gerçek lisanslı fotoğraflar: Erdemir tesisleri (hero, Medya #9759), Bağlık Kapı (#9760) ve Zonguldak eski limanı (#9761); eski liman asla Filyos Limanı diye sunulmaz. Fotoğrafçı/lisans atıfları korunmuştur.
- CSS `body.hmt-econ-premium .hmtip--topic` altında izoledir. Bordo `#a3263a`, krem `#fff8f4`, Tienne/Georgia, sanayi/kömür/liman/istihdam/oda/harita temalı gerçek SVG motifler.
- PHP ilk HTML çıktısında son düzeni verir. JavaScript ile sayfanın geç yüklenip yeniden dizilmesine ihtiyaç yoktur; mümkün olduğunca FOUC ve CLS önlenir.
- Bölümler mevcut native DOM düğümleri etrafına dağıtılır: yeni giriş + bölümler navigasyonu + resmî rakamlar + OSB → orijinal üst banner → şirketler → orijinal Directorist → Filyos & istihdam → orijinal alt banner → odalar, ilçeler, SSS ve kaynakça → orijinal 15/21 konu & footer.
- Gömülü eski tek cümlelik ekonomi açıklaması ile konu dışı eski kapak ekranı yalnız bu görünümde gizlenir. Gerçek filtreler ve işletme kartlarının tıklama bağlayıcıları olduğu gibi bırakılır.
- SSS native `<details>` ile erişilebilir akordeon, resmî veri ve fotoğraf kaynakları ayrı açılır liste. SEO meta/canonical/OG gerçek Erdemir fotoğrafı ve konuya özgü CollectionPage şeması mevcut 1.0.2 seviyesinde korunur.
- PHP sunucu çıkışı anchor kontrolü yapar; HMT şablonu değişirse yalnızca tamamı aynı anda bulunabilen 4 yerleşim noktasında ekleme yapar. Eksikte orijinal HTML'ye döner, yarım tasarım üretmez.
- Orijinal 1.0.2 ZIP geri yükleme yedeğidir. Eski sürüm kurulu olarak kalmaz; bu eklenti üzerine güncellenir.

## Test ve kabul notları
- Kaynak PHP lint başarılı; CSS parser 0 hata.
- Yerel mock HTML ile Playwright 1440 / 768 / 390 px CSS kırılım testleri yapıldı; taşma yok. Gerçek WordPress sayfası kabulü ayrı yapılır.
- Gerçek WordPress kontrolünde PHP SSR bölüm sırası, 2 orijinal banner, işlevsel filtreler, fotoğraf kaynakları, mobil ve masaüstü, SEO ve diğer sayfaların regresyonu kontrol edilmelidir. Görüntü oluşturma `ready` dönüşü piksel düzeyinde test sayılmaz.

# HMT Zonguldak Ekonomi & OSB — Premium 1.0.2

**Target:** `https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=economy`

## Kapsam
- Yalnız Zonguldak ana sayfası #6984, `hmt_konu=economy`.
- Mevcut `[hmt_integrated_province ...]` shortcode'u, bütün Directorist kayıtları, iki Merkezi Banner ve 15/21 konu bağlantıları bozulmadan korunur.
- Yeni ekonomi editorial içeriği ilk PHP HTML çıktısında eklenir (JS DOM değiştirme yok). Dönüşüm `template_redirect` sonrası output buffer ile ve sadece hedef görünümde gerçekleştirilir. HTML kök ankrajları değişirse içerik enjeksiyonu güvenle düşer ve orijinal sayfa korunur.
- Orijinal turistik ilçe bloğu yalnız bu görünümde gizlenerek ekonomik ilçe kartları gösterilir. Diğer ilçe sayfaları açılmaz.
- Tüm stil `body.hmt-econ-premium .hmtip--topic` ile sınırlı.
- Test sitesi mevcut `noindex,nofollow` ayarı değiştirilmez. Ortak sayfanın Rank Math `focus_keyword` post-meta kaydı değiştirilmez: 15/21 konunun SEO'sunu bozar. Odak anahtar kelime: **Zonguldak ekonomi ve OSB**. İlgili kelimeler: Zonguldak sanayi, Zonguldak fabrikaları, Zonguldak organize sanayi bölgeleri, Filyos Limanı.

## Görseller / lisans
- WordPress medya #9759: gerçek Erdemir tesisi (foto: Dr. Blofeld, CC BY-SA 3.0). Kaynak: https://commons.wikimedia.org/wiki/File:Erdemir_Demir.jpg
- WordPress medya #9760: gerçek Erdemir Bağlık Kapı (foto: Allen Turner, CC BY-SA 3.0). Kaynak: https://commons.wikimedia.org/wiki/File:Erdemir_-_panoramio.jpg
- WordPress medya #9761: gerçek Zonguldak eski sanayi limanı (foto: Dosseman, CC BY-SA 4.0). Kaynak: https://commons.wikimedia.org/wiki/File:Zonguldak_harbour_area_7904.jpg . **Bu görsel Filyos Limanı değildir**, görsel açıklamasında doğru etiketlenmiştir.
- Fotoğraflar WordPress medya dosyalarına kaydedildi; attribution ve CC lisans linkleri sayfada bulunur. Filyos Limanı için izinsiz resim kullanımı yerine resmî proje fotoğraf sayfasına bağlantı vardır.

## Sayılar
- 2021 Zonguldak İl Sanayi Durum Raporu: 627 sanayi işletmesi; 36.160 sanayi çalışanı; 24.441 imalat, 10.129 madencilik, 1.590 enerji. Kaynak Bakanlık, 2021 raporu.
- 2022 BAKKA TR81 sanayi tesisleri 1.373, Zonguldak payı %49,5 (=yaklaşık 680). Farklı kapsama/yıl nedeniyle 627 ile birleştirilmemeli. **2026 fabrika sayısı diye sunulmaz**.
- 2025 TTK gerçekleşen üretim: 703.861 ton.
- Erdemir açıklanan kurumsal kapasite ~4 milyon ton ham çelik, ~5 milyon ton nihai ürün. Tatmetal ~1,5 milyon ton üstü kapasite (ayrıca farklı üretim hatları var).
- OSBÜK dört işletmede (Çaycuma Sera TDİ dahil), Gökçebey planlama.
- 2024 il GSYH yaklaşık 215,2 milyar TL (TÜİK 2024 il bülteni tutarını aktaran yerel haber); TÜİK 2024 ulusal GSYH 44 trilyon 587,225 milyar TL. Bölme ile yaklaşık %0,48 Türkiye payı. Sitenin kaynağında TÜİK bülteni ve tutarı aktaran yerel yayın ayrı ayrı belirtilir; değer iki defa doğrulanıp revizyonları takip edilmelidir.

## Test / geri alma
- PHP `php -l` lint ve ZIP yapı testi yerelde yapılır. WordPress'e yüklenmeden görsel/DOM testi yapıldı denemez.
- Dağıtımdan sonra URL 200, konuya özel title-description-canonical-OG, orijinal banner ve işletme sayıları, 8 ilçe, 1440/768/390 ekran, yavaş bağlantı ve başka 2 konu regresyonları gerçek tarayıcıda denetlenmeli.
- Geri alma: sadece `hmt-economy-zonguldak` eklentisini devre dışı bırak. İlgisiz sayfalara veya ortak kısa koda veritabanı yazımı yapılmaz.


## 1.0.2 doğrulama ve süslemeler
- İlk 1.0.0 paketinde output handler içinde tekrar `ob_start()` açılması nedeniyle boş sayfa oluştu: devre dışı bırakılarak sayfa geri getirildi. 1.0.1 içerikleri buffer açılmadan hesaplıyor ve sayfa/SEO doğrulaması yapıldı.
- 1.0.2: Sanayi bölümleri için 8 özgün gerçek SVG ikonu, şirket fotoğrafı tekrarını önlemek için Erdemir Bağlık Kapı ikinci fotoğrafı ve fotoğrafçı adı, doğrulanan Alaplı Kaymakamlığı/Çaycuma Sera OSB bağlantıları.
- Sera OTB 2026 Bakanlık ilk ihracat haberi kaynaklar bölümüne eklendi.

- 1.1.1: Şirketler bölümünün yeri, mevcut üst bannerın arkasındaki gerçek `hmtfood__directory-intro` DOM düğümü baz alınarak düzeltildi. İki aynı banner başlığı sunucu HTML çıktısında birbirinden ayrıldı; banner veri kayıtları değişmedi.


## 1.1.2 — Sağlık tasarım düzeyine görsel uyarlama (24 Kasım 2026)
- Kullanıcının üç gerçek ekran görüntüsündeki eleştirileri: kopuk bölüm boşlukları, dev başlıklar, Erdemir koyu fotoğrafta koyu metin, dekor eksik banner ve işletme listesi, kaynak kalabalığı.
- Fotoğraf üzerindeki `h3` ve `p` için özgüllük çakışması giderildi; beyaz, yüksek kontrastlı yazılar.
- Erdemir kartı ikinci tam genişlik hero yerine iki sütunlu kurumsal kart gridine alındı.
- Her iki özgün Merkezi Banner alanı ve işletme rehberi Sağlık ailesine uygun bordo-krem tasarımlı motifli yüzeylere bağlandı; gerçek işletme DOM kayıtları değiştirilmedi.
- Eski filtre butonları korunarak daha küçük, okunaklı ve entegre panel içinde stillendi.
- İstatistiklerin yıl/kapsam açıklamaları korunarak kısa dipnota indirildi; uzun kaynaklar sayfa sonundaki kapalı bölüme taşındı. Fotoğraf lisansları yine erişilebilir.
- Değişiklik sadece Zonguldak ekonomi görünümünde. Diğer konu ve 81 il kayıtları değişmez.
- Canlı DOM ve görsel kabul testleri tamamlanmadan kesin başarı raporlanmaz.

## 1.1.3 — İlçe/OSB birleştirme (24.11.2026)
- Ayrı 5 OSB kartı ve tekrar eden 8 ilçe kartı, 8 ilçelik tek "İlçeler, OSB'ler ve üretim" alanında birleştirildi.
- Çaycuma iki, Ereğli/Alaplı birer ve Gökçebey planlanan OSB'yi kendi ilçesi içinde gösterir; diğer ilçelere OSB uydurulmaz.
- Kullanıcı istemediği için uzun kaynak/lisans paneli kaldırıldı. CC BY-SA fotoğraf atıfları fotoğrafların yanında kısa bağlantı olarak kalır; doğrulanmış resmî bağlantılar ilgili içerikte kalır.
- Alt bannerın mevcut DOM düğümü, mümkünse 15 konu navigasyonunun hemen önüne sunucu çıktısında taşınır. Orijinal kayıt ve butonlar korunur.
- Dış il/sayfa kapsamı yok; yalnız Zonguldak ekonomi görünümü.

## 1.1.4 — Tasarım kabuğu ve gerçek işletme kartı eşlemesi
- Core'un kendi koyu navigasyonunun ortada görünme sebebini azaltmak için konu hero ekleme noktası orijinal hero öncesine alındı; sabit giriş yapısı başarısızsa eski güvenli ekleme noktasına döner.
- Üst/alt native bannerin sadece dış alanı değil `.hmtcb-zone` iç gövdesi bordo yapılır; başlık ve açıklamalar beyaz, kartlar krem görünür.
- Gerçek `.hmtfood__grid`, `.hmtfood__listing-label`, `.hmtfood__card-media`, başlık ve butonları sağlık referansındaki gibi biçimlendirilir.
- Business data, gerçek filtre düğümleri, reklam kayıtları değişmedi.

## 1.1.5 — OSB işlem düğmesi kontrastı ve editoryal metin
- Yerel 1440/768/390 tarayıcı hesaplanmış CSS testinde OSB bağlantısının bordo yazısının bordo zeminde kaybolduğu bulundu; beyaz kontrastlı link rengi açıkça düzeltildi.
- İlçe-OSB bölüm açıklaması kısaltıldı, kullanıcıya dönük doğal editoryal ifade kullanıldı.

## 1.1.6 — Tam genişlikte kapak, oda projeleri, açık rehber kartları (24.11.2026)
- Kullanıcının isteğiyle girişteki üç ekonomi kapsül etiketi ve görünür uzun fotoğraf atıf satırı kaldırıldı. CC BY-SA 3.0 gereği fotoğraf yaratıcısı ve lisansı sağ alttaki erişilebilir küçük bilgi düğmesinde korunur. Görsel tam ekran genişlikte, düz ve köşesizdir.
- Sık tekrarlanan istatistik/fabrika/istihdam/OSB soru-cevapları çıkarıldı. Yerine başvuru amacı odaklı altı görünür (akordeon olmayan) renkli rehber kartı kondu; her kartta doğrudan resmî kurum bağlantısı vardır.
- Zonguldak, Ereğli, Çaycuma, Alaplı, Devrek TSO için gerçek proje ve rol açıklamaları, projeyi inceleme ve oda web sitesi bağlantıları eklendi. Girişim Sanayi Sitesi, Aydınlar OSB, Sera OSB, ahşap yat imalatı ve Devrek Modern Dönüşüm Sanayi Sitesi; yalnızca kaynağın desteklediği durum düzeyinde anlatılır.
- Daha önce düzeltilen 8 ilçe/OSB birleşimi, işletmeler, bannerlar, filtreler, 15 ana konu, orijinal ek görseller, SEO ve diğer görünüm izolasyonu korunur.
- 1440/768/390 yerel tarayıcı ve sunucu HTML testi gerekli.
