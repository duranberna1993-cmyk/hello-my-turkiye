# Hello My Türkiye — Zonguldak Ulaşım Rehberi (1.0.4)

**Hedef:** Yalnızca `https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=transport` görünümü. WordPress #6984 sayfasını, HMT Central Core'un kısa kodunu, 21 konu bağlantılarını, footer ve merkezi banner/Directorist verilerini değiştirmez.

## Kurulum
1. Önce mevcut `hmt-central-core`, `hmt-design-center` ve ilgili banner köprülerinin yedeğini alın.
2. WordPress > Eklentiler > Yeni Eklenti > Eklenti Yükle üzerinden bu ZIP'i yükleyip etkinleştirin.
3. **Yalnızca** `?hmt_konu=transport` adresini masaüstü ve mobilde açın; diğer `beaches`, `places`, `holiday_planner`, `events` görünümlerinin değişmediğini doğrulayın.
4. İçerik değiştirmek için `content.json` dosyasındaki `sections` ve `faqs` kayıtlarını düzenleyin. Renkler/motifler `assets/transport.css`, Bilet.com formu `assets/transport.js` dosyasındadır.
5. Eklentiyi devre dışı bırakınca eski ulaşım görünümü geri gelir; WordPress sayfa içeriği/depolanan verileri değişmez.

## Uygulama
- 15 ayrı, doğal anlatımlı ulaşım bölümü, altı SSS, 8 ilçe kartı, gerçek resmî web sitesi bağlantıları, mobil uyumlu düzen ve hafif CSS animasyonları.
- ZonKart Android/iPhone bağlantıları, resmî belediye iletişim sayfası ve Çarşı Otobüs Durağı kart noktası için tarihli doğrulama notu.
- BiTaksi/Martı TAG, Zonguldak'ın resmî hizmet kapsamında doğrulanmadığı için aktif taksi çağırma butonu olarak sunulmaz.
- Bilet.com ortaklık URL'si tam olarak `https://www.bilet.com/?referrer=B69AC2F93`. Kullanıcı kalkış/varış/tarihi burada doldurur. Doğrulanmış entegrasyon olmadığı için bilgilerin Bilet.com'a aktarıldığı iddia edilmez; ortaklık sitesi açılır, kullanıcı veriyi yeniden girer. Fiyat/rezervasyon HMT'de yapılmaz.
- SEO başlığı ve açıklaması yalnızca hedef rotada Rank Math filtreleri üzerinden değiştirilir. Test sitesinin `noindex` ayarını değiştirmez.

## Sınırlar
- Bu paket bağımsızdır; HMT ortak verisini veya tema dosyalarını değiştirmez.
- Sunucuda mevcut HMT Core `hmtip-topic-guide` işaretlemesini değiştirirse güvenli biçimde eski görünümü olduğu gibi bırakır.
- HMT Core'un `the_content` çıktısı daha sonra başka eklentilerce dönüştürülüyorsa ayrıca uyumluluk testi gerekir.
- Güncel tarifeler, gerçek zamanlı taksi müsaitliği, otobüs ücretleri ve güncel seferleri HMT'de otomatik sağlanmaz.
- Harita yol tarifi bağlantıları mevcut Google Maps yönlendirmelerine dayanır; süre veya mesafe uydurulmaz.

## v1.0.4 düzeltmesi
- PHP `preg_match_all()` çağrısında hatalı altıncı argüman kaldırıldı (ilk kurulumda 500 hatası).

## v1.0.4
- Yalnızca transport için canonical, Open Graph URL ve SEO açıklaması geç aşama Rank Math filtreleri ile ayrıştırıldı.

## v1.0.4
- Sadece transport wp_head içinde birden fazla üretilen description/canonical etiketleri tekilleştirilir; robots/OG etiketi ve diğer sayfalar değiştirilmez.

## v1.0.4
- Ulaşım vitrininde #9217 / #9218 / #9219 yayımlanmış Directorist kayıtlarından canlı başlık, bağlantı ve kayıtlı görseller gösterilir. Temsili görsel bilgisi açıklanır.

## 2.2.0 son düzen: Deniz & Plajlar içeriğindeki kart bilgisi kutuları ve motifler kullanıldı; yinelenen giriş başlığı ayrıştırıldı; özgün işletme listesini koruyarak tekrarsız görünüm için açılır panele alındı. Yalnız transport rotası.
