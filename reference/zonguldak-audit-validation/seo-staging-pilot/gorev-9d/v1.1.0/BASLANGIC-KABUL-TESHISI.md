# Görev 9D · Başlangıç kabulü teknik teşhisi

25 Kasım 2026 · 1.1.0 · Salt okunur inceleme

## Bulgular

Mac sonucu kullanıcı bildirimiyle 18 ölçüm, 3 tamamlandı, 15 başarısız. Diş Sağlığı TR/EN hedefleri ve sorgu kontrolleri 12 ölçümde zorunlu kaynak engeline takıldı. Eğitim TR üç genişlikte ilk HTML ile DOM arasındaki og:image ve twitter:image farkında durdu. Bartın TR üç ölçümü tamamlandı. Başarısız 15 ölçümde bildirilen üç stylesheet engeli mevcut. assetErrors=0, engellenen kaynakların HTTP yanıtının başarılı olduğunu göstermez.

[accept.mjs](accept.mjs) izin kuralı staging origin dışında kalan URL'leri istek yapılmadan reddediyor. Kritik kaynak ve HTML/DOM eşitlik kontrolleri art arda assert kullanıyor. Eğitim'de SEO assert'i çalışmayı durdurduğu için aynı satırda kritik kaynak engeli ikinci hata olarak görünmüyor. Chromium başlatma ayarı ayrıca yalnız staging ana makinesini DNS kuralından muaf tutuyor. Akış route.fetch ve browser ağ katmanı farklı olabileceğinden, ilerideki değişiklikte her iki katman ayrı doğrulanmalı.

9C Diş Sağlığı TR ve EN ilk HTML kopyalarında bulunan tam CSS URL'leri:

- `https://fonts.googleapis.com/css?family=Plus+Jakarta+Sans:400%2C%2C600&display=swap&ver=4.14.1`
- `https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap&ver=7.1.5`
- `https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap`

Bunlar bildirilen üç kaynakla örtüşüyor. Plus Jakarta Sans parametresi çözülünce `400,,600` çıkıyor. Bunun CSS servisi yanıtına etkisi bilinmiyor. İstek yeniden yazılmamalı ve gerçek HTTP hatası oluşursa ayrı kaydedilmeli. CDN yanıtları ve font URL'leri bu görevde çevrimiçi doğrulanmadı.

## Önerilen dar izin

Koşullu olarak güvenli. En küçük izin tam üç HTTPS CSS URL'siyle ve yalnız doğrulanmış CSS içindeki gerekli font dosyalarıyla sınırlı olmalı. Genel Google Fonts alan adı izni verilmemeli.

- Sadece GET, alt kaynak ve beklenen Playwright türü. CSS için `stylesheet`, font için `font`. Ana belge veya iframe navigasyonu, port varyantı, kimlik bilgili URL, ek sorgu anahtarı, `text=`, başka path ve host reddedilmeli. Tam URL ve sorgu değerleri 1.1.0 Mac requests.json ile son kez karşılaştırılmalı.
- Onaylı CSS için HTTPS doğrulaması, kısa zaman aşımı, gövde boyutu sınırı ve text/css doğrulaması. CSS'i güvenli ayrıştırıp yalnız beklenen @font-face aile/ağırlık tanımlarındaki HTTPS `fonts.gstatic.com` font dosyalarını belirle. Dosya izinleri tam URL olarak aynı ölçüm bağlamında türetilmeli ve gerektiğinde önceden gözden geçirilip sabitlenmeli. @import, beklenmeyen URL bağımlılıkları ve keyfî CDN dosyaları reddedilmeli. Font türü/biçimi ve boyutu doğrulanmalı.
- CDN isteğinde staging çerezleri, Authorization, Referer veya sayfa içeriği taşınmamalı. Çerezi boş ayrı taşıma bağlamı, başlık izin listesi, CDN Set-Cookie aktarımının engellenmesi ve gerekirse yalnız font için gerekli CORS başlıkları gözden geçirilmeli. Harici sağlayıcı IP, istek URL'si ve istemci bilgisi görebilir. Chromium DNS kısıtında değişiklik gerekirse yalnız iki doğrulanmış CDN hostuyla sınırlı ve yetkili Mac koşusunda doğrulanmış olmalı.
- Mevcut staging belge ve varlık sınırları korunmalı. `maxRedirects:0` ve tüm 3xx yanıtlarını fulfillment öncesi durdurma her istekte geçerli kalmalı. Canlı WordPress, POST, AJAX/fetch, WebSocket ve service worker engelleri korunmalı. Yeni negatif testlerde izinli CDN URL'sinden canlı veya başka bir hedefe yönlendirme, yanlış kaynak türü, keyfî gstatic fontu ve sorgu değişikliği denenmeli. Google Fonts hatası ile politika engeli ayrı raporlanmalı.
- Bir CSS bağlantısının gerekli sayılması yüklenen fontla desteklenmeli. Ağ yanıtı, FontFace durumu ve kullanılan aile/ağırlık birlikte ölçülmeli. CSS HTTP 200 tek başına fontun kullanıldığını kanıtlamaz.

Belgeler: https://playwright.dev/docs/api/class-route · https://playwright.dev/docs/api/class-page · https://developers.google.com/fonts/docs/getting_started

## Eğitim TR için bağımsız başlangıç bulgusu

Aday pasifken görüldüğü bildirilen `og:image` ve `twitter:image` ayrışması ayrı açık bulgu olarak kalmalı. Başlangıçta ilk HTML aynı navigasyon yanıtından geliyor. DOM, sayfa yükleme sonrası alınıyor. Bu fark pilot kaynaklı sayılamaz. Hangi kodun görseli değiştirdiği eldeki özetten kesinleşmiyor. Her genişlik için gerçek değerler, tekrar sayıları ve sırası `evidence.json` ile doğrulanmalı. CSS engelleri giderilince farkın aynı koşullarda sürüp sürmediği ayrıca gözlenmeli.

Öneri: Başlangıçtan her URL/genişlik için **ilk HTML imzası**, **render DOM imzası** ve **alan bazında fark kümesi** ayrı kaydedilsin. Başlangıç farkında her iki değerin tam dizisi, tekrar sayısı ve yönü kanıt olarak kalsın. Pilot ve geri almada kapsam dışı sayfada her katman kendi başlangıç katmanıyla karşılaştırılsın. Yeni alan, değer, tekrar veya değişen fark yönü gerileme sayılsın. Fark aynı kalırsa kapsam testi geçebilir, fakat Eğitim bulgusu açık ve görünür kalır. Katmanlar arasında eşitlik pilot hedefleri için sıkı kalmalı. Aday işareti ve X-Robots-Tag karşılaştırması da korunmalı. Kaynak hataları ve SEO farkları aynı ölçümde bağımsız kaydedilmeli. Eksik HTML, DOM veya ağ kanıtı kapsam geçişi sayılmamalı.

## Durum

Teşhis ve çözüm önerisi tamamlandı. Uygulama, yeni test koşusu ve saha doğrulaması yapılmadı. SEO 0.1.0'a, WordPress'e veya yedeklere müdahale edilmedi.
