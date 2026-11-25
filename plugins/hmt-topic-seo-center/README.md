# HMT Merkezî Konu SEO — 0.1.0 staging adayı

25 Kasım 2026 · [Önceki kök neden raporu](../../reference/zonguldak-audit-validation/root-causes-dentistry-tr-390/KOK-NEDEN-RAPORU.md) · Kurulum ve etkinleştirme yapılmadı.

## Kapsam ve model

Tek çıktı sahibi ve tek profil tablosu. Anahtarlar il → konu → dil. Profilde doğrulanmış sayfa ID’si, şehir kökü, dil, title, description ve ortak kapak var. Yalnız `/hmt-test` WordPress kurulumunda, tam GET yolu ve tespit edilen sayfa ID’si eşleştiğinde çalışır. Şu an kayıtlı iki hedef Zonguldak Diş Sağlığı TR **6984** ve EN **6985**. Ek sorgular, canlı, yönetim, REST, preview, diğer sayfalar ve konular kapsam dışı. 81 il için yeni eklentiler gerekmez. Yeni profiller mevcut merkezî envanterde doğrulanmalı. Bugün başka profil etkinleştirilmedi.

Aday `template_redirect` öncelik -10000 ile son HTML için dış tampon kurar. Erişilen legacy Diş Sağlığı 1.0.0 kaynağının öncelik 0 tamponundan dışta kalması amaçlanır. Mevcut SEO üreticileri etkin çalışmaya devam eder. Çakışan **çıktı** yalnız izinli iki konuda merkezî katmanda tekleştirilir. Bilinmeyen/bozuk şablonda, beklenmeyen kapakta veya mevcut robots koruması eksikse tüm yanıt olduğu gibi gönderilir. Etkin kurulu PHP doğrulandıktan sonra eklenti hook'ları belirlenip bu uyumluluk tamponu kalıcı entegrasyonda daha dar filtrelerle değiştirilebilir.

## Kurulu sürüm ve kök neden kanıtı

WordPress staging envanteri Diş Sağlığı **1.0.1**, Rank Math **1.0.283**, ThinkRank **2.23.1**, Merkezî Kayıt **0.4.17** gösterdi. Staging yönetimindeki eklenti kaynak dosyası salt okunur görüntüleme isteği **erişim reddi** aldı. 1.0.1’in birebir PHP arşivi de bulunamadı. Kurulu callback’in tam gövdesi ve önceliği doğrulanmadı. 1.0.0 arşivindeki öncelikler 1.0.1’e kesin olarak atfedilmedi.

- Güncel staging TR/EN başlık blokları Rank Math ve ThinkRank kaynaklarını işaretliyor. İki dilde de Twitter başlığı/kartı, OG locale ve site adı ikişer kez. Canonical ve TR/EN hreflang doğru konu URL’sine gidiyor.
- [Merkezî Kayıt GitHub kaynağı](https://github.com/duranberna1993-cmyk/hello-my-turkiye/blob/dev/hmt-site-audit-bartin/hmt-central-registry/includes/class-hmt-topic-seo.php) staging konu callback’iyle canonical ve Polylang hreflang’ı uyumlar. Mevcut çıktıda ThinkRank JSON-LD WebPage hâlâ şehir kökünü kullanıyor. Rank Math, konu URL’sine sahip ayrı WebPage üretiyor. TR’de Diş Sağlığı ayrıca aynı konu `#webpage` kimliğine CollectionPage yazıyor.
- Rank Math’ın sayfa `primaryImageOfPage` alanı ve BlogPosting görseli `Unknown-1.jpeg` kullanıyor. Aynı dosya marka/yayıncı logosu olarak da geçiyor. Kök WordPress ayar anahtarı doğrulanamadı. Aday yalnız konu görselini düzeltiyor. Yayıncı logosu korunuyor.
- Central Core 5.3.5 arşivindeki motion-city.php:97–105 işaretine uyan HTML’de Astra `h1.entry-title` şehir adını, görünen hero `h2` konu adını içeriyor. Aday görünür metni tek H1’e yükseltiyor ve gizli Astra başlığını H1 olmaktan çıkarıyor. CSS yalnız yeni heading sınıfını eski sunuma eşliyor.
- TR mevcut konu title/description’ı korunuyor. EN title korunuyor. EN’de yakalanan açıklama Gökgöl, Filyos ve şehir turizmi hakkındaydı. Aday İngilizce diş sağlığı açıklamasını profile ekliyor. Görünen body metni değişmiyor.

## Çıktı sözleşmesi

Her iki dil bir canonical, iki karşılıklı hreflang, bir WebPage türü olan CollectionPage, konusu ve kapağı tutarlı OG/Twitter, mevcut `nofollow, noindex` ve tek görünür H1 alır. Ham ve render DOM SEO imzaları karşılaştırılır. Üretilen şemada yayıncı, site ve kişi varlıkları korunur, konu breadcrumb’ı ve doğru primary image eklenir. İçerik bir dizin olduğu için yerini alan Rank Math BlogPosting kaldırılır. TR Diş Sağlığı’nın dokuz maddelik bölüm ItemList’i korunur. Görünür üç işletme kartından ayrı ItemList üretilir. Mevcut EN HTML’de **0 işletme** olduğundan EN için liste uydurulmaz.

## Test ve geri alma

- PHP 7.4 sözdizimi, sentetik [regresyon](tests/regression.php), kapsam ve noindex/kapak güvenli geri dönüşleri geçti. Tekrar uygulanınca çıktı aynı kalır.
- Gerçek staging’den alınan iki HTML anlık görüntüsünün yerel dönüşümünde [meta/şema kontrolleri](tests/metadata-evidence.json) geçti. Canonical ve hreflang değerleri değişmedi. Başlık etiketleri eski haline getirildiğinde iki body byte düzeyinde eşleşti. İşletme, banner, motif ve altbilgi HTML’sinde değişiklik yok.
- Chromium 158’de yerel HTML replay, izinli staging CSS/JS ile [390/768/1440 px](tests/browser-evidence.json) her iki dilde ölçüldü. Aday için ilk HTML ve render SEO imzaları eşleşti. Görünen başlığın ölçülen kutu ve 12 tipografi/stil değeri eşleşti. Giriş başlığı kapsayıcısı her ölçümde 0 px kaldı. Görseller ve harici font istekleri bu düzen testinde engellendi. Staging’e kurulmuş adayın tam görsel veya hook kabulü değildir.
- Yerel PHP testi: `php tests/regression.php`. Ham staging HTML’leri paylaşılmadı.
- Etkinleştirme ayrı onay gerektirir. Önce erişilemeyen **kurulu 1.0.1 PHP’yi** kullanıcıya ait yetkili yedekten doğrula ve callback’lerin tampon/öncelik sırasını incele. Ardından yalnız iki staging URL’de HTTP 200, robots, kanonik, karşılıklı dil, şema, H1 ve görsel regresyonu kontrol et. Gerilemede yalnız bu aday eklentiyi devre dışı bırak. Eski SEO sahipleri, mevcut konu eklentisi, SVG koruması ve harita yerinde kalır. Tema/eklenti dosyalarını üzerine kopyalama.

## Görev 9B güncellemesi

GitHub 1.0.1 kopyası bulundu ve adayla birlikte yerel tampon sırası regresyonu geçti. Sunucu PHP dosyasının birebir kopyası henüz alınmadı. [Kurulum öncesi doğrulama ve cPanel dosya yolu](../../reference/zonguldak-audit-validation/seo-preinstall/GOREV-9B-DOGRULAMA.md).
