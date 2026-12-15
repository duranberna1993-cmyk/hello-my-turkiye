# Hello My Türkiye — Eski sistem temizliği kaydı

**15 Aralık 2026, Türkiye saati · Yalnız staging.** Bu belge bir kurulum veya silme talimatı değil. Sohbetteki terminal çıktılarından hangi işlemlerin gerçekten gerçekleştiğini, hangi bulguların yalnızca aday olduğunu ve hangi işlerin açık kaldığını ayırır. Bu GitHub kaydı WordPress veritabanındaki işlemleri yeniden uygulamaz.

## 1. Sonuç

**13 Code Snippets kaydı pasif, 1 WPCode kaydı taslak: toplam 14 eski kod devreden çıktı.** Kod veya WordPress sayfası silinmedi; bu temizlik kapsamında canlıya işlem yapıldığına dair kayıt yok. Eski Core ve Veri Motoru geçişi, sayfa yığını temizliği ve tam görsel/işlevsel kabul tamamlanmadı.

## 2. İşlem sırası ve kanıt

1. **Önce salt okunur envanter.** Yayımlanmış sayfalardaki eski kısa kodlar, iki snippet eklentisi, normal ve MU eklentileri, TR/EN sayfa kökleri, eski tasarım izleri ve veri bağımlılıkları incelendi. İlk kaynak dosyasında 14 Code Snippets kaydı ve 9 MU PHP dosyası incelendiği bildirildi; bu inceleme sayısı, son pasifleştirilen 14 kayıtla aynı ölçüm değildir. Bazı eski kodlar yönetim ekranı/önizleme içindi; hepsi ziyaretçi şablonunu çalıştırmıyordu. Özel önizleme, güvenli başlık ve diş sağlığı SEO bağlantıları korunacak. [Kaynak incelemesi](https://chatgpt.com/c/6af991de-921c-83ed-b41e-196484bfcc04?messageId=86676a52-ff2a-410b-9170-c734d7724871)
2. **03:00’te temizlik öncesi yedek.** Sunucudaki `HMT-LEGACY-CLEANUP.qKNcztOv` klasörü: `staging.sql.gz` (9,6 MB), `hmt-sources.tar.gz` (90 MB), `SHA256SUMS`. Terminal iki dosya için de `OK` verdi. Bu, yedek dosyalarının bütünlük kontrolüdür; geri yükleme tatbikatı değil. Tam hosting kopyası değildir. [Yedek çıktısı](https://chatgpt.com/c/6af991de-921c-83ed-b41e-196484bfcc04?messageId=3c420d5b-72f3-4735-8c07-5dd42ac1340f)
3. **Birinci grup: 5 eski denetim kodu.** Önce `snippets-phase-a.json` ve kaynak özetleri kaydedildi, sonra yalnız aşağıdaki beş kayıt `ACTIVE=0` oldu. Code Snippets aktif sayısı 18 → 13. [Pasifleştirme çıktısı](https://chatgpt.com/c/6af991de-921c-83ed-b41e-196484bfcc04?messageId=6cced101-8ca9-4148-b3f8-ed786ea253e5)
4. **İlk grup sonrası erişim/önbellek.** 12/12 HTTP 200: Şehirler, Bolu, Bartın, Düzce ve Zonguldak TR/EN; ayrıca Zonguldak Tatil Planlayıcı ve Restoranlar TR. Code Snippets 4.1.0 için beş ilgili anahtar kontrol edildi ve PHP CLI’de bulunmadı; CLI nesne önbelleği pasifti. Bu çıktı web ortamında da önbellek pasif demek değildir. [HTTP çıktısı](https://chatgpt.com/c/6af991de-921c-83ed-b41e-196484bfcc04?messageId=3df0a241-f9e0-4e62-954e-c57770bca5b7) · [Önbellek çıktısı](https://chatgpt.com/c/6af991de-921c-83ed-b41e-196484bfcc04?messageId=dda6d29a-0e01-4bd8-8af7-aad95116d727)
5. **İkinci grup: 8 eski tasarım, kontrol ve pilot kodu.** `snippets-phase-b.json` yedeği alındı. Terminal işlemi yalnız 8 hedefin aktiflik alanını değiştirdiğini ve diğer satırların aynı kaldığını kontrol etti; Code Snippets için ilgili anahtarları temizlemeyi çağırdı. 13 → 5 aktif kod. Üç HTTP kontrolü 200: Bolu TR (12,25 sn), Bartın EN (6,70 sn), Düzce Restoranlar TR (16,27 sn). Bunlar erişim ve yönlendirme kontrolü; görünüm, kartlar veya işlevlerin eksiksiz kabulü değil. [Pasifleştirme](https://chatgpt.com/c/6af991de-921c-83ed-b41e-196484bfcc04?messageId=dfeed95a-2a01-4003-b9b7-dacf09c825fa) · [HTTP](https://chatgpt.com/c/6af991de-921c-83ed-b41e-196484bfcc04?messageId=ffcf9607-9290-4438-bf87-7e088564873c)
6. **WPCode 1951, ayrı kayıt.** İlk salt okunur kontrolde “HMT Düzce Restoranlar Tasarımı” `publish`, otomatik ekleme açık ve öncelik 10 idi. Önbellek seçeneğinde ID görünüyordu; bu tek başına bir ziyaretçi isteğinde yürütüldüğünü kanıtlamıyordu. Yönetim arayüzünde yalnız bu kayıt pasifleştirildi; takip eden terminal sorgusu `post_type=wpcode`, `post_status=draft` gösterdi. WPCode eklentisinin tamamı kapatılmadı. Bu değişiklikten **önceki** 3/3 HTTP sonucunu, WPCode sonrası görsel kabul olarak sayma. [Son DB çıktısı](https://chatgpt.com/c/6af991de-921c-83ed-b41e-196484bfcc04?messageId=9d1c93f6-ce8d-49dc-92e0-1cd535370852)
7. **Kalan kaynaklar ayrıştırıldı, kurulum hazırlanmadı.** Staging terminali `HMT-MOTOR-DEVIR.Wr0SZpGe.tar.gz` arşivini üretti (60 MB). İçinde eski 35/42/50 kaynakları, ilçe kataloğu ve kurulu Central Core/Registry kaynak arşivi var. İçeride 5/5 SHA-256 doğrulaması terminalde geçti. Arşiv SHA-256: `747b5f91fecd6f2e3341b3dad487ac72e27bcc6cf98274e7e7eb352bb15bfab6`. Arşiv önceki sohbete yüklendi ve eşleştiği o sohbette bildirildi; bu rapor yayımlanırken yeni bir arşiv açma ya da sunucu testi yapılmadı. **Arşiv salt kaynak devridir; geçiş yaması/commit’i/kurulumu değildir.** [Terminal](https://chatgpt.com/c/6af991de-921c-83ed-b41e-196484bfcc04?messageId=12f9702e-093a-4ebd-986f-2b09b47d1e59) · [Son durum](https://chatgpt.com/c/6af991de-921c-83ed-b41e-196484bfcc04?messageId=a9c2e0da-79b0-42e9-be8e-8e36319511f8)

## 3. Pasifleştirilenlerin tam listesi

| Grup | ID | Kayıt | Doğrulanmış son durum |
|---|---:|---|---|
| Code Snippets A | 30 | HMT Yapı Denetimi 1.0.0 | Pasif |
| Code Snippets A | 31 | HMT Akıllı Sayfa Tarayıcı 1.6 | Pasif |
| Code Snippets A | 32 | HMT Bağımsız Denetim 1.0.0 | Pasif |
| Code Snippets A | 33 | HMT Zonguldak Salt Okunur Denetim 1.2.0 | Pasif |
| Code Snippets A | 34 | HMT İçerik ve Yapı Denetimi 1.3.0 | Pasif |
| Code Snippets B | 36 | HMT Design 1.0 – Merkezi Tasarım Sistemi | Pasif |
| Code Snippets B | 37 | HMT Design Components 1.1 | Pasif |
| Code Snippets B | 39 | HMT Topic Template 1.0 – Merkezi Konu Sayfası | Pasif |
| Code Snippets B | 40 | HMT Directory Template 1.0 – Merkezi İşletme Rehberi | Pasif |
| Code Snippets B | 41 | HMT General Discovery 1.0 – Merkezi Ana Sayfa | Pasif |
| Code Snippets B | 43 | HMT Merkezi Kontrol 1.1.1 | Pasif |
| Code Snippets B | 51 | HMT 81 İl Ortak Tasarım Preview 1.0 | Pasif |
| Code Snippets B | 52 | HMT Isparta Master Pilot 0.1.0 | Pasif |
| WPCode | 1951 | HMT Düzce Restoranlar Tasarımı | Taslak |

ID 26–29, önceki envantere göre zaten kapalıydı; bu 14 yeni işleme dahil değil. ID 28 kapalı olsa da eski HMT motoru hâlâ `hmt_sehir_sayfasi` ve `hmt_alt_sayfa` kısa kodlarını kaydediyordu. İkisini aynı şey sayıp eski eklentiyi genelden kapatma.

## 4. Korunanlar ve açık bağımlılıklar

| Code Snippets ID | Son görülen durum ve karar |
|---|---|
| **12** | Aktif. Tatil Planlayıcı; dokunma. |
| **24** | Aktif. Google AdSense; koru. |
| **35** | Aktif. Eski Core. Önceki taramada yedi kaynak dosyasında eski Core referansı raporlandı; örnekler Registry’nin altı eski eşleştirme raporunda `hmt_core_v1_get_provinces()` ve/veya `hmt_core_v1_get_topics()`. Referansın bulunması her dosyanın ziyaretçi isteğinde çalıştığını kanıtlamaz. Gerçek çağrıları ayırmadan kapatma. |
| **42** | Son terminalde aktif. Kaynak incelemesi yalnız yönetici ekranı bulduğunu ve Bilet.com/GetYourGuide bağlantılarının ayrı ortak kaynakta bulunduğunu bildirdi. Pasifleştirme adayıdır; kapatıldığına veya takip/satış işlevinin test edildiğine dair kayıt yok. |
| **50** | Aktif. Eski Veri Motoru. Yeni Core’daki `central-approval.php`, `hmt_central_item` kayıt türünü kullanıyor. İçerik düzenleme/onay, ilçe aktarımı, içe aktarma ve sayfa eşleme davranışlarını doğrulamadan kapatma. |

İlçe kataloğu (20.527 bayt) arşivlendi. Dört merkezî taslak kayıt: **9068** Düzce Gezilecek Yerler TR, **9078** Konya Tarih ve Kültür TR, **9080/9081** Zonguldak Gezilecek Yerler TR/EN. Bu dört kayıtta il ve konu anahtarları zaten mevcut; yalnız onlar için sayısal il kimliğini dönüştürme ihtiyacı görülmedi. Önceki envanterde 652 yayındaki Directorist, 1 Directorist taslağı ve ağırlıkla Düzce’ye ait 85 eski konaklama kaydı görüldü. Konaklama kayıtları olası tekrarlar içerir; Directorist’le karşılaştırılmadan silinmedi/birleştirilmedi. Korunan diğer kapsam: il ana sayfaları, 15 ana konu ve sağlık alt rehberleri, Polylang, SEO, banner/footer, reklam ve ortaklık bağlantıları.

## 5. Sayfa temizliği: envanter çıkarıldı, uygulanmadı

- Raporlanan taban: 4.769 yayımlanmış WordPress sayfası; Şehirler/Cities altında 164 il ana sayfası kaydı (81 TR + 83 EN), bunlara doğrudan bağlı 4.532 alt sayfa. 114 yayımlanmış sayfada eski ana sayfa kısa kodu ve 4.506’da eski alt sayfa kısa kodu metin eşleşmesi. Bunlar ziyaretçi görünümünde çalıştıklarının kanıtı değil.
- Fazla İngilizce kök adayları: Malatya **6072 / 6073**, Bolu **5180 / 1515**. Bolu’daki iki kayıt farklı adres/içerik biçimi gösteriyor. Doğru hedef Polylang, parent, kanonik adres, içerik, medya ve mevcut bağlantılarla kanıtlanmadan hiçbirine müdahale etme.
- Gruplama: **3.242 fazlalık adayı** (TR 7, EN 3.235), **574 aday grup**. 573 grupta kayıtlı gövde aynı; 416 grupta taranan meta, 455 grupta terimler aynı; 318 grupta taranan gövde/meta/terim/üst sayfa birlikte eşleşti. 256 grup ayrıca incelenecek (255 diğer fark, 1 farklı içerik). **318 bile silme listesi değil.** Canlı URL, kanonik/SEO, doğru dil eşi, medya ve yönlendirme ayrı doğrulanacak. [Sayısal terminal kanıtı](https://chatgpt.com/c/6af991de-921c-83ed-b41e-196484bfcc04?messageId=cbbc2135-3f90-44ee-99fa-d85fe3b81e5a)
- Henüz sayfa silme, toplu çöp kutusu, yönlendirme, yeniden eşleme veya işletme aktarımı yok. Numaralı URL tek başına kopya kanıtı değil.

## 6. Devam ve geri dönüş

**Sıradaki iş geniş bir tarama değil.** Son motor arşivindeki kurulu kaynakları baz al; 35 ve 50’nin hâlâ gereken gerçek çağrılarını göster ve yalnız gereken işlevleri mevcut Core/Registry’ye bağlayan, geri alınabilir bir yama hazırla. İki motoru birden kapatma. Önce salt okunur kontrol ve kod adayı; ardından onaylı staging kabulünde il/dil eşlemesi, içerik onayı/kaydetme, yerel ilçe kataloğu, eski kısa kodlu gerçek ziyaretçi sayfaları ve korunan işlevler ayrı ayrı geçmeli. 42 için yönetim ekranı ve ortaklık hedefleri/takip kontrolü ayrı tutulur. Sayfa kopyası temizliği de ayrı ve geri alınabilir iştir.

Sorun çıkarsa son değişen grubu kendi önceki durumu/JSON kaydıyla hedefli geri al; WPCode 1951 için önceki durumu yalnız geri dönüş gerekiyorsa yönetim arayüzünde doğrula. Temizlik öncesi tüm veritabanını otomatik geri yükleme; arada yapılan başka işleri ezebilir. Canlıya uygulama yok.

Bu GitHub dosyası dokümantasyondur. SQL dökümü, yedekler, snippet kaynakları ve erişim bilgileri GitHub’a yüklenmedi. [Önceki il ana sayfası devri](HMT-OPENCODE-DEVIR-2026-12-14.md) ve [il ana sayfası kaynak commit’i 6af68f6](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/6af68f63666b1e4b08fa0cde2cd6a0c03a18192a) bu temizlik ve motor geçişinden ayrı kayıtlardır.


## 7. Mükerrer sayfa kontrolü — durduğumuz yer (15 Aralık, 03:40 TSİ)

- **Aday listesi çıkarıldı.** Önceki sorgu tam eşleşen 318 grubun yalnız sayısını veriyordu. Yeniden yapılan salt okunur staging sorgusu bunların ID ve adres parçalarını listeledi: İngilizce sayfa ağacının altında 58 ilde **318 grup, 2.105 farklı kayıt**. Her grupta bir doğru kayıt korunursa aradaki **1.787 kayıt** fazlalık adayıdır; silme listesi değildir. 25 grupta numarasız adres yok. Zonguldak’ın eczane, medikal, optik ve restoran grupları aday dökümünde bulundu; genel temizlik denemesine dahil edilmedi.
- **Üç Spor grubunda gerçek çeviri bağlantısı doğrulandı.** Her grupta 6 EN kayıt vardı. İl ana sayfalarının TR/EN eşleri ve Spor sayfalarının karşılıklı Polylang bağları sorgulandı. Aşağıdaki üç EN kayıt, hem karşılıklı çeviri eşi hem de gerçek ziyaretçi görünümünde Spor kartının tek hedefi. Üç hedef de HTTP 200 döndü.

| İl | TR Spor ID | Korunacak EN ID ve adres parçası | Diğer beş aday ID (işlem yapılmadı) |
|---|---:|---|---|
| Bilecik | 5127 | **7982** · `bilecik-spor-6` | 5129, 5310, 5928, 6805, 7413 |
| Burdur | 5223 | **8080** · `burdur-spor-6` | 5224, 5372, 6026, 6910, 7565 |
| Çanakkale | 5269 | **8119** · `canakkale-spor-6` | 5272, 5409, 6095, 6950, 7634 |

- 15 adayda yayımlanmış WordPress menü nesnesi referansı ve aktif alt sayfa bulunmadı. Bu, başka bir sayfa metninden, özel menü bağlantısından veya başka bir kanaldan gelen bağlantının bulunmadığını ispatlamaz.
- HTTP kontrolü üç Spor kartını doğru buldu. Üç hedefin HTML’inde `rel="canonical"` etiketi bulunmadığından birleşik test `UYUM HAYIR` yazdı. **Kart hedefi 3/3 doğru; canonical ayrı bir ölçüm.** Etiketin neden bulunmadığı veya eski URL’lere gelen diğer bağlantılar henüz doğrulanmadı.
- **Burada duruldu.** Sayfa silinmedi veya çöpe taşınmadı; yönlendirme, WordPress ya da şablon değişikliği yapılmadı. Devam edilirse ilk açık adım bu 15 adayın diğer iç bağlantı ve adres referanslarının kontrolü; henüz uygulanacak temizlik listesi yok.
