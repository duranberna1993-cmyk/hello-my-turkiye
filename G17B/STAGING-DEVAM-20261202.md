# G17-B staging uygulama kaydı

2 Aralık 2026. G17-B kaynak düzeltmeleri uygulandı. G17-C nihai karşılaştırma ve ölçümler sırada.

- EN Zonguldak footer ve iki Gezilecek Yerler CSS bloğu gerçek kurulu üreticide etkinleştirildi. TR hero CSS'si EN ana sayfada aynı kaynaktan basılıyor. EN ana sayfada orijinal `en-US`, hero stil kimliği ve footer stil kimliği gerçek Chrome'da görüldü.
- Tienne 400/700, rehberdeki system-ui kaynağı, bozuk font URL'si ve Complianz görünürken Asistan launcher yerleşimi staging kapsamına alındı. Computed font ve taşma kabulü G17-C'de.
- Diş, İşitme, Optikler, Eczaneler, Özel Klinikler ve Psikoloji TR ilk HTML veri dosyalarında 67 eski URL değiştirildi. İlk kurulum sonuç satırındaki değişken adı çakışması otomatik geri alındı ve düzeltilen betik yeniden kuruldu. Altı JSON doğrulandı.
- Mevcut EN fotoğraf bağlayıcısının eski staging ortam kapısı düzeltildi. Restoranlar ve Konaklama için ayrı ayrı beş mevcut onaylı kart kuralı etkin. Tekil kart görsellerinde sabit işletme kimliği taşıyan dosya adı kullanılıyor. Eşlenen yerel görsellere kaynak genişlik ve yükseklik ekleniyor.
- Ana sayfa konu kartları mevcut konu sayfası kapak çözücüsünü önce çağırıyor. Üretici ve kapsam sabit. Kart/kapak ve TR/EN fotoğraf eşitliği G17-C'de.
- Kurulum hash ve PHP lint PASS. Yeni gerçek CLS kabulü henüz yok. Alt sayfalardaki bütün görsellere boyut atanmış olduğu iddia edilmiyor.

| Kurulu dosya | SHA-256 |
| --- | --- |
| hmt-zonguldak-g17b.php | 27238901fec735dc772fe5b97e77848fd943f0dafc4aee6af35486886c5459ab |
| hmt-footer-bridge.php | 316de05a18a5c8d0c66a42191b053e8ce56aab3a32b30e1a88d48a9b0efc3317 |
| hmt-design-center/legacy/ornament.php | d65fbd42232653d3aebbf262b9789d78d11b6c13698222df56ebdb8f40377e55 |
| hmt-design-center/legacy/editorial.php | 66f0dd5b09d3520b893916a4a9b6f68842eed62f1149a2d2574cad08651731b9 |
| all-businesses-zonguldak.css | 0238ab674195e4c37015a032fc400280d1228ea77a9b5eacb7fdf5900fdbb155 |
| class-hmt-zonguldak-en-images.php | 36090217daf10b13158610690e30bc54df2284bde1a8bd6701bff36feab63536 |
| hmt-integrated-pilot.php | f1b960509584661a0c93a1b782e859cfa9db7271fb7378470b302476bc56e49f |

Geri dönüş kopyaları, `/home/hellomyt/hmt-g15-backups/` altında `g17b-styles.8mDzQ2rD`, `g17b-health.p4eBwHuP`, `g17b-images.wCP66k0Y` ve `g17b-topic-cards.2N3VgyFg` dizinlerinde. Her dizindeki `original/` içerir. Yeni MU dosyasının geri alınması, hash doğrulandıktan sonra dosyanın web kökü dışına taşınmasıyla yapılır.

G17-C gerçek tarayıcı karşılaştırması, çerez etkileşimleri, rehber ve sahiplenme akışı, ilk HTML ve CLS kabulü. G18 ve canlı dağıtım kapsam dışı.

## G17-C sırasında doğrulanan düzeltmeler

- EN motiflerini çalışma anında `hmt-design-center/legacy/` dosyalarının ürettiği PHP Reflection ile belirlendi. Aktif iki dosya yamalandı. İlk düzenlenen etkin olmayan kopyalar hash doğrulamasıyla geri alındı. Gerçek EN sayfada iki motif stil kimliği de bulundu.
- Tema başlıklarındaki Plus Jakarta Sans, rehber ve sahiplenme ekranı için ortak katmanın 1.0.1 sürümünde Tienne'e çevrildi. EN rehber 390 px gerçek computed style `Tienne, serif` ve 700. Hatalı Plus Jakarta isteği bu rehberde görünmedi.
- Ek geri dönüş dizinleri `g17b-active-motifs.Z9TKIhnD` ve `g17b-fonts.cm8Nho0G`. İlki etkin motiflerin özgün dosyalarını, ikincisi özgün MU stil dosyasını içeriyor.
