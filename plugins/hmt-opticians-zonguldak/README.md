# Zonguldak Optikler — İzole Premium Rehber 1.0.1

**Canlı sayfa:** https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=opticians

**WordPress:** `hmt-opticians-zonguldak` 1.0.1 aktif. Tam eklenti kaynakları kullanıcıya verilen `hmt-opticians-zonguldak-1.0.1.zip` paketindedir. Bu GitHub raporu içerik ve uygulama envanteridir; ZIP içindeki PHP/JS/CSS dosyalarının kendisi henüz bu dizinde ayrıca commit edilmemiştir.

## Sabit kapsam
- Kullanıcı görseli: `hmt-zonguldak-optikler-kapak-pexels-saliemolini-13430474.jpg`, WordPress medya ID 9747, 2048×950; hem hero hem OG görseli.
- Korunan gerçek işletmeler: Vural Optik, Zonguldak Karadeniz Optik, CCA Optik. Directorist kartları ve işletme veritabanı değişmez. İlçe filtre tuşları gerçek DOM düğümleri taşınarak korunur.
- Yalnız üst Merkezi Banner'da 3 optik işletmesi kalır. Alttaki 3 işitme cihazı kartlı banner bu görünümde kaldırılır; banner veri kaydı silinmez.
- Turistik `Zonguldak İlçelerini Keşfet` kutusu ve gömülü eski ayrıntılı rehber kaldırılır. Ayrı ilçe sayfası oluşturulmaz.
- Marka renkleri #a3263a bordo/beyaz/krem ve mevcut premium tasarım; gözlük/lens/güneş/ölçü/kılıf için konuya özgü SVG motifler.
- Ana giriş: 3 kayıt · 8 ilçe, İşletmeleri Keşfet → #hmtfood-list, İşletmeni Tanıt → /hmt-test/iletisim/.

## İçerik
- 8 özgün optik bilgi kartı: tek odaklı camlar, progresif, reçete değerleri, çerçeve seçimi, kaplamalar, UV korumalı güneş gözlüğü, kontakt lens, çocuk gözlükleri.
- Zonguldak Atatürk Devlet Hastanesi Göz Hastalıkları birimi/MHRS ve Zonguldak İl Sağlık Müdürlüğü bağlantıları; her ilçede ayrı göz hastanesi bulunduğu iddia edilmez.
- Gözlük alışverişinden önce 4 kontrol; SGK optik ödeme, e-Devlet MEDULA optik sorgusu, TİTCK ruhsat mevzuatı; 3 bakım kartı; e-Nabız, MHRS, e-Devlet ve il müdürlüğü; 112/184 hatları; 8 açık FAQ; Optikler hariç 7 ilişkili sağlık konusu.
- Optisyenlik müessesesi göz hekimi muayenesinin yerine geçmez; kesin stok, SGK ödemesi, fiyat veya garanti vaat edilmez.
- Reklam veya üyelik etiketi değiştirilmez; olmayan sponsor anlaşması iddia edilmez.

## Teknik ve SEO
- Sadece Zonguldak sayfa ID 6984 + `hmt_konu=opticians` eşleşince CSS/JS ve SEO filtreleri çalışır.
- Title: `Zonguldak Optikler ve Gözlükçüler | Cam, Çerçeve ve SGK Rehberi`
- Meta açıklama optik ürünler, 8 ilçe, SGK, reçete ve yerel işletmeler için özelleştirilmiş.
- Konu odak ifadesi: `Zonguldak optikler`; ikincil: `Zonguldak gözlükçüler`, `Zonguldak optik mağazaları`, `Zonguldak gözlük camı`.
- Canonical `/sehirler/zonguldak/?hmt_konu=opticians`; OG/Twitter kullanıcı fotoğrafı. `CollectionPage`, `BreadcrumbList` ve `ItemList` JSON-LD. Ortak WordPress şehir sayfasının Rank Math odak kelime meta alanına dokunulmaz.
- Test ortamı robots `noindex,nofollow` korunur. SEO hazır olması Google indekslendiği veya AdSense onaylandığı anlamına gelmez.

## Kontrol, geri alma
- PHP lint, JS syntax, ZIP 1.0.1 doğrulandı; WordPress eklentisi yüklenip etkinleşti.
- WordPress server-side SEO çıktısı HTTP 200, doğru title/meta/canonical/OG ile doğrulandı. 1440px masaüstü ve 390px mobil ekran yakalama hizmeti sayfa görüntüsü üretti; bu, piksel seviyesinde son görsel kabul veya tıklayarak filtre testi yapıldığı anlamına gelmez. Firecrawl canlı browser kredi sınırına takıldı.
- Diğer 21 konu ve Tatil Planlayıcıya doğrudan veri/şablon yazılmadı.
- **Geri alma:** WordPress'te yalnız `hmt-opticians-zonguldak` eklentisini devre dışı bırak. Ortak kısa kod ve Directory verileri korunur.
