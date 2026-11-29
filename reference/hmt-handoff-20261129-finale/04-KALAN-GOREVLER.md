# Zonguldak — Son durum ve kalan işler

**Tamamlandı ve yeniden görev açılmayacak:** İşitme EN ilk HTML/SSR/CSS, İşitme TR karşı kontrolü, İşitme EN 3/3 ve Restoranlar EN 20/20 sahiplenme, önceki Zonguldak TR sağlık ilk HTML dönüşümü, korumalı 1.0.4 ana sayfa 8/8 ölçümü ve 1.0.5 hedefli kanıtları, kabul edilen EN Diş Sağlığı/ortak dil ölçümleri. Bunlar korumalı aday veya kaydedilmiş sürüm için kanıttır; yeni varsayılan staging ile karıştırılmamalıdır.

| Durum | Kalan iş |
| --- | --- |
| Açık / neden bulundu | İşitme EN Merkezî Banner TR sayfa kapısına takılıyor. Sağlık tasarım onarımından bağımsız. Çevirisiz 390 px birleşik kabul açık. |
| Açık / kısmi kanıt | TR/EN ana sayfa vitrinlerini mevcut varsayılan staging’de onaylı korumalı adayla ilişkilendir. Önceki kayıt EN ana sayfa ve konu vitrinlerinin ilk HTML’de eksik olduğunu, etkin ana sayfa kaynağının TR #6984’e sınırlı olduğunu gösteriyor. 1.0.4/1.0.5 aday başarılarını tekrarlama. |
| Açık / kısmi kanıt | Affiliate: Bilet.com ve GetYourGuide onaylı aday URL/parametreleri karşılaştırılmıştı. Yalnız varsayılan yeni staging'deki onaylı görünürlük ve hedef farklarını kapat. Yeni satış/arama ürünü bu devrin kapsamı dışı. |
| Açık / henüz neden kanıtlanmadı | Medikal ve Optikler EN katalog ve tasarımı. Sonra diğer açık sağlık rehberleri. İşitme/Restoranlar sahiplenme sonuçlarını yeniden yapma. |
| Açık / kısmi kanıt | Restoranlar TR/EN 390 görsel/SEO pilot kararını tamamla. Önceki 1 needs-review ve 1 captured kayıtları kabul değildir. Konaklama sonraki katalog pilotudur. |
| Açık / kaynak kısmen biliniyor | Fiziksel `/hmt-test` bağlantılarının yeni staging origin’de eski adrese gitmesini konu/bağlantı bazında çöz. Kaynak işaretleri: TR sağlık JSON’ları ve Ulaşım `content.json` içindeki `#hmtip-services`; toplu DB veya metin dönüşümü yapma. |
| Açık / kısmi kanıt | Yeni staging sayfalarında daha önce HTML noindex görüldü, alt rota `X-Robots-Tag` kapsamı açık. Örneğin Restoranlar için görünen H1, çift OG, schema sahipliği, EN açıklaması ve TR OG görseli önceki inceleme konuları. Yalnız sapma bulunan rota için SEO kabulü. |
| Açık / kısmi kanıt | Footer ve çerez: onaylı EN ortak dil katmanı kanıtını koru. Genel yeni staging İşitme EN’de çerez diyalogu Türkçe gözlendi. Kalan görev, etkin ortak katmanın kapsadığı EN rotaları netleştirmek ve yerelleştirme boşluğunu ayrı gidermek. |
| Başarısız / yerini yeni kanıt aldı | İşitme EN önce HTTP 200/MISS iken marker/CSS yoktu; bu hata a1aadb6’da onarıldı. İlk staging geçişindeki erişim/timeout ve eski 0/9 genel pilot kabulünü güncel İşitme EN sonucu sayma. İlk yükleme ve eksik görsel matris diğer rotalarda konu bazında açık. |
| Henüz test edilmedi | Yeni/sorunlu EN rotalarda çevirisiz 390, gerektiğinde kalan 320/768/1440 ve başlangıçta ilk HTML/FOUC. Geçmişte başarılı aynı sürüm ve kapsam yeniden ölçülmez. |
| Geçiş şartı | Zonguldak TR/EN ilk HTML, tasarım/yerel veri ve korunan modül kabulünü kapat; kaynak hash ve geri dönüş kaydı hazır olsun. Sonra ayrı onayla Bartın pilotu. Bartın’da yerel veri/eşleme, görseller ve TR/EN kabulü tamamlanmadan 81 ile yayılım yok. 81 il önce aşamalı kayıt/başlık eşlemesini doğrular; mevcut şehirler ve 73 işletme korunur. |

[Birleşik proje kaydı](https://github.com/duranberna1993-cmyk/hello-my-turkiye/blob/dev/hmt-central-registry/HMT-NIHAI-TAMAMLAMA-VE-KABUL.md) · [Önceki teknik devir](https://github.com/duranberna1993-cmyk/hello-my-turkiye/blob/dev/hmt-central-registry/HMT-DEVAM-RAPORU.md)
