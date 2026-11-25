# HMT Interactive SVG Map Başlatma Koruması 0.1.0

25 Kasım 2026 · Staging için kurulabilir aday · [Kök neden raporu](https://github.com/duranberna1993-cmyk/hello-my-turkiye/blob/5538702582fb460b1955d2997b6c6c6713d7f5b5/reference/zonguldak-audit-validation/root-causes-dentistry-tr-390/KOK-NEDEN-RAPORU.md)

## Değişiklik

Interactive SVG Map 3.0.0, sayfada `#vmap` bulunmasa bile başlatıcıyı çalıştırabiliyor. Boş jQuery seçimi kitaplığa tanımsız ölçü veriyor. Sonuç SVG `width/height=undefined` ve `scale(NaN)`.

- Eklenti, WordPress `script_loader_src` filtresiyle yalnız `map-frontend-handler` kaynak URL’sini değiştirir. Orijinal handle, bağımlılık sırası, inline yapılandırma ve diğer JS işlemleri korunur.
- İzinli kapsam yalnız `https://hellomyturkiye.com/hmt-test/` ön yüz ana sayfası ve `is_page(6984)` + `hmt_konu=dentistry` koşuludur. Yönetim ekranı, canlı site, EN ve diğer konular filtre dışıdır.
- Kaynak URL tam olarak Interactive SVG Map’in arşivde gözlenen `interactive-map.js?ver=2.0.0` adresiyle eşleşmelidir. Üst eklenti yeni URL veya sürüm üretirse filtre özgün kaynağı geçirir. Güncelleme sonrası uyumluluk yeniden doğrulanmalı.
- Geçerli tek kapsayıcı, pozitif sonlu kapsayıcı ve veri boyutları, kayıtlı harita yolları ve görünürlük aranır. Gizli/sıfır boyutlu kapsayıcı boyut, görünürlük veya pencere değişiminden sonra başlatılabilir. Zamanlayıcı, polling veya sınırsız yeniden deneme yok. Bir başarıdan sonra gözlemciler ayrılır. Tekrar yüklenen başlatıcı mevcut örneği veya bekleyen başlatmayı paylaşır.
- Zoom, renk, seçim ve harita ayarları özgün başlatıcıyla aynı. `jquery.vmap.js`, Türkiye harita verisi, şehir bağlantıları ve tıklama işleyicileri pakette değiştirilmez.

## Yedek ve geri alma

[`reference/interactive-map.original.js`](reference/interactive-map.original.js), kurulu başlatıcının byte düzeyinde yedeği. SHA-256 `c9a5ca2a88aa17bbc3abfdb16d3de80535111aa606af0536dc1331f079d312ae`. Normal geri alma işlemi, ayrı onayla bu köprü eklentisini devre dışı bırakmaktır. Özgün Interactive SVG Map dosyaları yerinde kaldığından WordPress tekrar özgün kaynağı kullanır. Varsa yalnız staging önbelleğinde bu iki hedefe ait eski HTML/JS girişleri temizlenebilir. Orijinal dosyayı geri kopyalamak gerekmez.

## Yerel regresyon sonuçları

| Kontrol | Sonuç |
| --- | --- |
| Özgün başlatıcı ve haritasız DOM | Değiştirilmemiş motorla `undefined` ve `NaN` yeniden üretildi. Aday sıfır çağrı ve sıfır hata verdi. |
| Geçerli harita | Özgün ve adayın JQVMap seçenekleri ve başlangıç SVG ölçüleri eşit. Sentetik bölge tıklaması, bölge seçimi ve zoom iki sürümde de çalıştı, transform eşleşti. |
| Hatalı giriş | Çift kapsayıcı, eksik veri ve sonlu olmayan harita ölçüleri başlatılmadı. |
| Geç görünürlük ve tekrar | Atanın display/visibility ile gizlenmesi ve sıfır boyut ayrı denendi. Görünür olduktan sonra bir SVG ve bir başlatma. Yeniden çalıştırma aynı harita nesnesini korudu. |
| Responsive | Aynı nesne 1440, 768 ve 390 px’de yeni SVG genişliğini aldı. Transform sonlu kaldı. |
| PHP 7.4 | 2 dosya sözdizimi kontrolü ve 11 filtre doğrulaması geçti. Staging ana sayfa/Diş Sağlığı değişimi, motor/veri handle’ları, farklı upstream sürümü, canlı, yönetim ve kapsam dışı konular denendi. |

Chromium 158 ve jQuery 3.7.1 ile **5/5** tarayıcı testi geçti. Test gerçek, byte değiştirilmemiş `jquery.vmap.js` dosyasını ve sentetik iki bölgeyi kullanır. Harici navigasyon engelli. PHP testi WordPress hook ve URL yardımcılarını taklit eder. WordPress üzerinde kurulum, etkinleştirme ve gerçek Türkiye haritası saha kabulü yapılmadı.

Yerelde tekrarlamak için `php tests/loader.test.php` çalıştırılabilir. Chromium testinde `HMT_JQUERY_FILE` ve `HMT_JQVMAP_FILE` tanımlanır. Gerekirse `HMT_CHROMIUM` ve `HMT_PLAYWRIGHT_MODULE` ile yerel yürütülebilir dosya ve Playwright modülü seçilir. Komut `node --test tests/map.test.cjs`. Test dosyaları GitHub kaynaklarında bulunur.

## Ayrı onaydan sonra Mac saha kabulü

ZIP, WordPress’e yüklenebilir bir eklenti paketidir. Etkinleştirme ancak ayrı onaydan sonra staging’de yapılmalı. Mac’te iki ayrı yetkilendirilmiş kontrol yapılacak. Diş Sağlığı TR / 390 px’de ilgili üç SVG konsol hatasının kaybolduğu, Türkiye ana sayfasında il renkleri, şehir bağlantıları, tıklama, zoom ve mobil/masaüstü yeniden boyutlandırmanın korunduğu doğrulanmalı. Ağ kaydında doğru başlatıcı sürümü görülmeli. Beklenmeyen sonuçta yalnız köprü devre dışı bırakılmalı.
