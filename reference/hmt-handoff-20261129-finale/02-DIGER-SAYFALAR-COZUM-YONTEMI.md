# Diğer sayfalar — Kanıta göre karar

İşitme özel düzeltmesi başka hiçbir konuya otomatik uygulanmaz. İşitme EN onarımı, yalnız iki sayfa token’ı için doğrulanmış TR kimliğini seçer. Katalog sorgusunu, üyelik sistemini ve banner’ı etkilemez.

| Sayfa | Mevcut kanıt / açık durum | Dosya ve ölçülecek ilk eşik | İş ve kabul |
| --- | --- | --- | --- |
| Medikal EN | TR tasarımı ve kayıtları referans. EN TR-katalog seçimi önceki köprüde İşitme/Restoranlar için açıktı. Medikal EN canlı çalışma zamanı kök nedeni kanıtlanmadı. | `hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php`, `hmt-medical-zonguldak` EN/TR JSON ve Registry `load_layout()`. | İlk HTML katalog bağlamı, yayımlanmış TR şehir/kategori terimleri ve gerçek kart referansı. Yalnız boşluk burada kanıtlanırsa konuya dar kapsamlı sorgu eşlemesi. EN tasarımını ayrı kabul et. Kimlik/sıra, sahiplenme, ilçe+hizmet filtreleri, kapak/rehber/motif ve doğru tanıtım statüleri korunur. |
| Optikler EN | TR özgün tasarım ve üç kart kabul edildi. EN görünümünün son durumu ve olası katalog/yerleşim nedeni kanıtlanmadı. | Aynı Directorist köprüsü, `hmt-opticians-zonguldak` EN/TR JSON, Registry. | TR referansındaki geçerli kart kimliği ve sırası, EN ilçe filtresi, özgün kapak/motif, sahiplenme ve ilk HTML. İşitme token reçetesi ancak aynı çözülemeyen token ölçülürse. |
| Eczaneler EN | TR ilk HTML ve filtre kabulü korunuyor. Yeni staging EN özel tasarım kabulü açık. | `hmt-pharmacies-zonguldak` JSON/eklenti, Registry. | Webde kaynak yolunu ve ret nedenini ölç. Uygun kayıt ve yerel bilgi, ilçe, nöbetçi eczane ve sahiplenme bağlantıları korunmalı. İngilizce içerik, CSS, motif ve kart düzeni ilk HTML'de. |
| Özel Klinikler EN | TR üç gerçek hastane, üst banner ve filtre kabulü var. EN kök neden kanıtlanmadı. | `hmt-private-clinics-zonguldak`, Registry, katalog gerektiğinde Directorist. | EN ilk HTML, üç gerçek TR referans kaydı ve aynı kimlik/sıra, ilçe filtresi, doğru CTA ve üst banner beklentisi. |
| Diş Sağlığı EN | Korunan EN ilk HTML: ortak dil katmanı sonrası dört genişlik kabulü geçmişti. Güncel staging hash sapması olmadıkça bunu tekrar görev açma. | `hmt-dentistry-zonguldak`, Registry, korumalı önizleme ve ortak dil katmanı. | İşitme düzeltmesini taşımayın. Yeni kaynak veya somut regresyon olursa hedefli HTML/SEO, çerez ve istenen UI kontrolü. |
| Psikoloji EN | TR kapak, üç kayıt ve filtre kabulü var. EN özel tasarım/katalog nedeni açık. | `hmt-psychology-zonguldak`, Registry ve gerektiğinde Directorist. | Kapak, kayıt kimliği/sırası, mevcut etiketler, ilçe filtresi, EN kamu/iletişim bağlantıları ve ilk HTML. |
| Sağlık ana rehberi EN | TR ortak PHP/ilk HTML kabul edilmişti. EN ayrı görsel/ilk HTML kabulü açık. | `hmt-health-zonguldak/health-sections*.json`, ortak Registry. | Katalog düzeltmesi uygulama. EN kapak, sekiz ilçe, on SSS, rehber gezinmesi ve SEO; TR bölüm sırası korunur. |
| İşitme EN | İlk HTML/CSS/sahiplenme onarıldı. | Banner ayrı çalışma. | Sadece EN banner ve çevirisiz 390 px birleşik kabul açık. |
| Restoranlar EN / diğer kataloglar | Restoranlar EN 20/20 sahiplenme ve doğru sıra geçti. Tam EN görsel/içerik/SEO kabulü açık. Diğer kataloglarda aynı varsayım yapılmaz. | Core/Directorist köprüsü, konu kaynağı, banner. | Başarılı sahiplenme yamasını tekrarlama. Konu bazında kart kaynağı, filtre, render, tanıtım başlığı ve ilk HTML karşılaştırması; sonraki pilot Konaklama kendi kanıtına göre. |

## İzlenecek sıra

1. Yetkili staging’de yalnız çalışılan rota için gerçek dosya/hook, dil, sorgu ve SHA’yı ölç. İlk HTML’yi Chrome DOM’undan ayır. Chrome çevirisini kapat.
2. Tasarım işareti veya CSS yoksa `guard()`, `en_scope()`, `source_path()`, `load_layout()` ve son DOM zincirindeki ilk farkı bul. Daha sonra template sahibi, veri ve görsel beklentisini kontrol et.
3. Katalog boşsa şablon yaması yapmadan önce Directorist bağlamını ayrıştır. Yayımlanmış TR taksonomisini ve karşılıklı dil eşlemesini mevcut kayıtlarla doğrula; TR/EN kayıt çoğaltma.
4. Her değişikliğe dar konu/dil koşulu, web kökü dışında yedek ve hash ekle. Yeni adayı yalnız sorunlu EN rota ve aynı TR referansıyla kabul et.
