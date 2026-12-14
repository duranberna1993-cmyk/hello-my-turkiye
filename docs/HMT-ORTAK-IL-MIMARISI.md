# HMT ortak il ana sayfası mimarisi

Durum: **kalıcı geliştirme kuralı** · 14 Aralık 2026

Bu belge il ana sayfaları için bağlayıcı mimari kararı kaydeder. Tek tek il
geliştirme dönemi kapanmıştır.

## Karar

- Düzce yalnızca onaylanan görsel düzenin referansıdır. Teknik kaynak, ana
  şablon veya veri merkezi değildir. Düzce'ye bağımlı hiçbir sistem kurulmaz.
- Ortak şablon mevcut **HMT Tasarım Merkezi** tarafından yönetilir.
- İl, dil, içerik, görsel, video, ilçe, rota, işletme, banner ve SEO verileri
  mevcut merkezî sistemlerden dinamik olarak alınır.
- Hiçbir ilin sayfa kimliğine, slug değerine veya adına bağımlı tasarım kodu
  yazılmaz. Bir ilde tespit edilen yazılım hatası ortak sistemde düzeltilir.
- Yeni bir il açıldığında PHP, CSS, HTML, JavaScript veya eklenti değişikliği
  gerekmez.
- Bir ilde içerik eksikliği diğer illeri etkilemez. Düzce'nin içeriği veya
  ayarları değiştiğinde diğer illerin içeriği ve görünümü değişmez.
- Yeni merkezî sistem kurulmaz; mevcut merkezî sistemler bütünleştirilir.
- **Zonguldak'ın mevcut onaylı sistemi korunur.**

## Uygulama kuralları

1. Ortak davranış `hmt-central-core`, `hmt-central-registry`, `hmt-design-center`,
   `hmt-central-banner` ve ortak ana sayfa katmanında düzeltilir.
2. İl adı, Düzce'nin sınıfı veya bir ilin sayfa ID'si yeni kodda koşul olarak
   kullanılmaz. İstisna yalnız Zonguldak'ın korunmuş mevcut yoludur.
3. Eksik veri “hazır” sayılmaz. Doğrulanmamış hedef için sahte bağlantı, başka
   ilin fotoğrafı veya uydurma metin gösterilmez.
4. Eski kayıtlar yalnız veri kaynağıdır. Eski HTML/CSS/JS ziyaretçiye
   döndürülmez ve çalıştırılmaz.
5. Her düzeltme tek ve geri alınabilir bir kod adayı olarak hazırlanır; test ve
   canlıya kurulum kullanıcı onayıyla yapılır.

## Doğrulama

- Aynı şablon ve aynı merkezî okuyucu, Zonguldak hariç bütün illerde
  çalışmalıdır.
- TR/EN karşılıkları yalnız karşılıklı doğrulanmış Polylang çiftiyle açılır.
- 15 rehber kartının her biri gerçek hedefe gider veya açıkça “hazırlanıyor”
  durumunda kalır.
- İki işletme vitrini birer kez, yalnız o ile ait Directorist kayıtlarıyla
  üretilir; atama yoksa dürüstçe boş gösterilir.
- Zonguldak, Şehirler dizini, Alışveriş ve Tatil Planlayıcı regresyon kontrolü
  ayrı yapılır.
