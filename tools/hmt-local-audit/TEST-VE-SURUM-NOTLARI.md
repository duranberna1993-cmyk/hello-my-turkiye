# HMT Yerel Denetim 1.0.0-rc.2 test ve sürüm kaydı

25 Kasım 2026 · Önceki doğrulama [10abbad](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/10abbadbf12a4bf812f9f776670271c32e2f12d0). Siteye yeni istek gönderilmedi. Denetim dışındaki proje dosyaları ve WordPress işlemleri kapsam dışı tutuldu.

## Önce ve sonra

| Kontrol | rc.1 doğrulaması | rc.2 yerel kabulü |
| --- | --- | --- |
| TypeScript | Geçti | Geçti |
| Var olan birim testleri | 28/28 geçti | 28/28 geçti |
| Yerel sentetik gruplar | 3/3 geçti. Reset sonrası zaman aşımı, hata davranışını belgeleyen beklenen sonuçtu. | 3/3 geçti. Aynı tür kaynak reseti ve sentetik fulfill hatası navigasyonu bekletmedi. |
| Eski HTML, JSON, CSV | 44 görünüm, 176 plan, 175 ölçüm. 240 bulgu, 296 engel, 18 aday. | Aynı arşiv yeniden çapraz doğrulandı. Eski kanıt dosyaları değişmedi. |
| Tam koşu planı | Başlamamış görünümler ara raporda başarısız sayılabiliyordu. | Sentetik tam planda 176 pending ve 0 failed. Dört geçerli ölçüm sonrası 4 completed, 172 pending ve 0 failed. Eksik, başarısız veya tekrarlı viewport kabul edilmedi. |
| Kanıt dosyaları | Görüntü yolları listeleniyordu. | PNG decode/CRC kontrolü geçti. Silinen ve bozulan PNG HTML/JSON’da ayrı gösterildi ve kabul düştü. Dosyalar geri yüklendiğinde kabul tekrar hesaplandı. |

Node 24.22.3, TypeScript 5.9.3, Playwright 1.65.1 ve Chromium 158.0.8127.0 kullanıldı. Test grupları URL güvenliği ve hedefli CLI önkoşulları, loopback HTTP, Chromium tarayıcı ve raporlama davranışını kapsar. Tarayıcı dış ağ için kapalı loopback proxy ile başlatıldı. Playwright taşıma adaptörü kaynak isteklerini yalnızca loopback’e yöneltti. HTTP, reset/timeout ve yönlendirme senaryolarında gerçek yerel HTTP sunucusu kullanıldı. Fulfill hatası, kapatılmış context mesajı, tarayıcı açılış hatası ve render zaman aşımı denetimli fixture ile tetiklendi.

## Düzeltilen davranışlar

| Alan | Değişiklik ve somut test kanıtı |
| --- | --- |
| İstek yönetimi | Fetch/fulfill hatası route abort ile sonuçlandırılıyor. Her browser isteğinde sayfa, viewport, aşama ve sonuç kaydı var. Fixture aynı sayfada 3 politika engeli, 1 HTTP 404, 1 bağlantı reseti ve 1 araç fulfill hatasını ayrı saydı. İptal ve disposed kayıtları bağlantı sayacına girmedi. Dış ve kapsam içi tarayıcı yönlendirmelerinin hedeflerine gidilmedi. |
| Durum ve sürüm | Tüm plan ilk checkpoint’te yazılıyor, her viewport sonrasında atomik güncelleniyor. Çıkış öncesi HTML/JSON/CSV üretiliyor. Araç sürümü, kaynak+kilit SHA-256 özeti ve ölçülen Chromium sürümü raporda yer alıyor. ZIP, kaynak commit SHA’sını `RELEASE-COMMIT` ile taşır. Git kaynak dizininden doğrudan çalıştırmada bu paket işareti boş olabilir. |
| SEO | Her viewport’un ilk tarayıcı yanıtı ve DOM’u ayrı HTML ve SEO JSON olarak saklanıyor. Sentetik testte `İlk` → `Render` başlık değişimi gözlem olarak raporlandı. Yeniden ana doküman isteği gerçekleşirse karşılaştırma bastırılıyor. Bağımsız HTTP kanıtı ayrı tutuluyor. Open Graph, Twitter, canonical, hreflang, robots, title, H1 ve görsel listeleri ayrı alanlar. |
| SVG, taşma ve font | Yerel Chromium iki `undefined` ve bir `NaN` SVG kaydı üretti. Konum varsa konsol URL/satırı saklanıyor. 390 px’de kırpılmış dekoratif motif ve yerel kaydırılan tablo ayırt edildi. 320 px’de içerik belgeyi 430 px’e genişletti. CSS’teki Tienne bildirimi görünürken yüklü Tienne yüzü ve kullanılan Tienne glifi olmadığını fixture doğru bildirdi. |
| Açılış kareleri | Screencast navigasyon öncesinde başlatılıyor. Sentetik gecikmeli script, navigasyon başladıktan sonra ve DOMContentLoaded öncesinde en az bir doğrulanabilir PNG üretti. Hızlı veya engelli gerçek sayfalarda erken kare alınamayabilir ve rapor bunu açıkça belirtir. |

## Tamamlanan, başarısız ve eksik

- **Tamamlandı:** Kaynak düzeltmeleri, çevrimdışı regresyon, eski raporun üç biçimde çapraz kontrolü ve ayrı sürüm paketi.
- **Başarısız:** Son yerel koşuda başarısız test yok. Regresyonların bilerek ürettiği reset, fulfill, kapanış, load timeout ve eksik/bozuk dosya senaryoları beklenen şekilde sınıflandı.
- **Eksik:** Diş Sağlığı TR / 390 px gerçek staging ölçümü, gerçek sayfada Tienne glifleri, Eğitim TR SEO farkı, SVG kaynağı ve mobil piksel kabulü bu aşamada doğrulanmadı. Arşivdeki PNG referanslarının gerçek dosyaları bu çalışmada bulunmadı.

Kurulum, geri alma ve ayrı saha onayı sonrasında kullanılabilecek tek hedefli komut [README.md](README.md) dosyasındadır.
