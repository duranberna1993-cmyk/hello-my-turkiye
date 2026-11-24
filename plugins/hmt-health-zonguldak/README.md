# HMT Zonguldak Sağlık — Premium 1.0.2

## Hedef URL
`https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=health`

Yalnızca Zonguldak ana WordPress sayfası #6984 ve `hmt_konu=health` için özel CSS/JS ve SEO ayarları. Ortak `[hmt_integrated_province province="zonguldak" lang="tr" layout="motion"]` kısa kodu, diğer il/konu sayfaları, Tatil Planlayıcı, Gezilecek Yerler ve Medikal eklentisi değiştirilmez.

## Görsel sistem
- Aynı onaylı #a3263a bordo/kremsi kart paleti, Tienne başlık tipografisi, 17 sağlık temalı SVG motif, hover hareketleri ve `prefers-reduced-motion` desteği.
- Medikal cihaz/hastane bağlamı olan gerçek sağlık fotoğrafı ile canlı ama okunaklı hero.
- Gerçek kurum adları doğrulanmış üç özel hastane tanıtım kartı. İki kartta site medya kütüphanesindeki fotoğraflar; üçüncüde fotoğraf yerine tematik SVG. Kartlar için ödeme/sponsor iddiası yoktur.
- İki ayrı bordo banner, 21 özgün konu bağlantısı ve mevcut site footer'ı korunur.

## İçerik
Sağlık hizmetini bulma, devlet/üniversite/özel hastaneler, aile hekimliği, poliklinikler, kadın ve çocuk sağlığı, özellikli sağlık hizmetleri, evde sağlık (444 38 33), tahliller, MHRS/e-Nabız/e-Devlet/İl Sağlık Müdürlüğü, 112/182, koruyucu sağlık, hasta hakları/SGK. Sekiz sağlık temalı ilçe kartı; turistik açıklama, müze/yayla rotası yerine sağlık kuruluşlarına erişim. Harita düğmesi yalnızca **ilçe merkezlerine** yönelir, yanlış kurum adresi önerilmez. İlgili sekiz sağlık rehberi, 10 farklı SSS, kompakt işletme ekleme/giriş şeridi ve 21 konu bağlantısı.

## SEO ve sınırlar
Başlık, meta açıklaması, canonical ve sosyal meta etiketleri yalnızca Sağlık görünümüne özgüdür; ortak sayfanın Rank Math focus keyword post-meta kaydı değiştirilmez. Test sitesinin noindex/nofollow ayarı korunur. İçeriğin büyük kısmı JS ile oluşturulduğundan arama motorunda indeksleme/render QA gerçek yayımdan önce ayrıca gerekir. Web sayfasında kaynakça veya dipnot gösterilmez; resmî hizmet butonları doğrudan doğrulanmış kurum sayfalarına açılır.

## Geri alma
WordPress Eklentiler panelinde `hmt-health-zonguldak` eklentisini kapatın. Veritabanı ve ortak şablon yazımı yok; orijinal Sağlık kısa kod görünümü geri gelir.

## Sürüm 1.0.2 testleri
- PHP lint ve Node JavaScript syntax başarılı.
- Masaüstü ve 390px mobil Chrome/Playwright: yatay taşma yok, hero fotoğrafı yükleniyor, banner kartlarında gerçek iki kurum fotoğrafı ve üçüncü özgün motif görünüyor.
- 8 ilçenin medikal bağlamlı açıklaması ve 3'er butonu var, eski turizm metni yok. 21 konu korunuyor.
- 1.0.1: Eski pusula ikonu sağlık binası SVG'ye dönüştürüldü, yerleşik önizleme '+' süsü temizlendi; reklam/ödeme iddiası metni kaldırıldı.
- 1.0.2: İlçe rehberi, 8 ilgili sağlık başlığı / FAQ / işletme kayıt kartından **önce** yer alacak biçimde sıralandı.
