# HMT nihai tamamlama ve kabul

## 27 Kasım 2026 TSİ — bağımlılık envanteri ve staging yerel arama

- **TAMAMLANDI — çalışma zamanı sahipliği:** 54 HMT eklentisi, 44 etkin sürüm, 441 kayıtlı hook callback'i, 14 shortcode, 3 REST rotası. Aktif hook/shortcode/REST callback'leri Reflection ile kaynak eklentiye bağlandı. CSS/JS sayıları mevcut dosya varlığıdır; rotada yüklenme sayısı değildir. Statik PHP işaretleri veri, renderer ve enqueue adaylarıdır; callback erişilebilirliğini kanıtlamaz. `the_content` 18 HMT sahibinde, `wp_head` 25 HMT sahibinde görünüyor. Ortak şehir shortcode'u HMT Sistem, entegre il/konu shortcode'ları Core, Bartın 21 pilotu ayrı shortcode. Envanter eklentilerin silinmesi veya birleştirilmesi için tek başına yeterli değildir. [Çalışma zamanı ve kaynak envanteri](reference/hmt-staging-runtime-inventory.json).
- **TAMAMLANDI — ortak renderer yerel şehir araması:** Staging `hmt-sistem/hmt-sistem.php` içindeki boş footer bağlantısı gerçek arama formuna bağlandı, form üçüncü taraf Google yerine mevcut WordPress ana aramasını kullanıyor. TR/EN hedefi mevcut sayfanın Polylang dilinden alınıyor. WP veri tabanı aramasında aksansız `Bartin` önce Bartın TR sayfasını bulmuyordu. Yalnız doğrulanmış tam şehir adı eşleşmeleri mevcut Merkezî Kayıt'taki yerelleştirilmiş arama adına dönüştürülüyor. Bartın TR/EN formu ve Bartın/Bartin, Düzce/Duzce sonuçları hem adayda hem kurulu PHP'de 6/6 geçti. `php -l` geçti. Kaynak sürüm başlığı 9.1, kurulu dosya SHA-256 `6353635e46eb307e2bc936c58269d11d64e70b18fa4c00c923a97bc18cb387e4`. İlçe, konu, işletme, ziyaretçi tıklaması ve dört genişlik hâlâ açık. Gerçek arama sonuç rotasını WordPress HTML bağlayıcısı kabul etmedi; PHP doğrulaması Chromium kabulü değildir.
- **Geri alma:** Web kökü dışında `hmt-wave-accept.XRqUlkig` içindeki `SEARCH.SHA256SUMS` manifestini doğrula. Yalnız `hmt-sistem.before.php` dosyasını staging `hmt-sistem.php` yoluna atomik olarak geri koy. Önceki sürüm hash'i `51500911ec9841420069ae5ee865fe8d29148ac23511e39ebd10a7c7b5296d9f`. Önceki üç sayfanın yanlış görsel düzeltmesi bu yedekte bulunur.
- **Sıradaki kesin görev:** Diş Sağlığı TR/EN ham HTML'inde H1 ve Schema sahipliğini hedefli eşle, onay kapıları açık olmadan aday regresyonunu tamamla. Ardından ortak renderer aramasında ilçe/konu/işletme ve gerçek tarayıcı sonuçlarını doğrula. Bu tur SEO, Worker, canlı site ve korunan sistemler değiştirilmedi. **Canlı NO-GO.**

27 Kasım 2026 TSİ · **Canlı yayın NO-GO** · Yalnız ayrı `/hmt-test` ortamı.

Bu envanter, projenin önceki kabulünü, bu koşudaki gerçek uygulamaları ve açık testleri bir arada tutar. Yeni WordPress eklenti envanteri, merkezî devir raporu, Asistan nihai kabulü, 9H görsel yardımcı aracının koşulları ve SEO kurtarma arşivi kullanıldı. Dallar birleştirilmedi.

## Gerçek uygulamalar

| İş | Durum | Neden, çözüm, test ve geri alma |
| --- | --- | --- |
| SEO 0.2.7 kaynak kurtarma | **TAMAMLANDI VE GERÇEK TESTİ BAŞARILI** | WordPress `WP_PLUGIN_DIR`, staging home/siteurl ve etkin 0.2.7 doğrulandı. Tam sekiz dosya web kökü dışına arşivlendi, izole klasörde açıldı, dosya ağacı ve SHA-256 manifesti doğrulandı. Arşiv SHA-256 `f40ff30c44e4104d46244f0d7f2c33a3702582aa60fabc812ae346999d3bb519`. Özel yedek `hmt-seo-027-recovery.XuztJKrd`. Sadece sekiz kaynak dosyası SEO dalına kaydedildi. [Kaynak commit'i](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/d193375d7d261e0d6fd085e1adfde8d79ce50300). |
| SEO 0.2.8 kaynak çözümleyici | **TAMAMLANDI VE GERÇEK TESTİ BAŞARILI** | Merkezî kayıt yokluğunda kurulu resolver onaylı Core içeriğini hiç kabul etmiyordu. Kayıt önceliği korundu. Core için onaylı, hash'i doğrulanmış kaynak ve iki ayrı kanıt gerekiyor: sayfa gözlemi ve staging medya kütüphanesindeki tam eşleşen kapak URL'si. Gerçek staging verisi + geçmiş HTML gözlemiyle iki dil aday üretimi ve dört ret senaryosu 5/5. PHP 8.3 lint, kurulum sonrası 0.2.8 bootstrap ve `NOINDEX_PUBLISH_OFF` geçti. Giriş dosyası ve resolver dışında dosya değiştirilmedi. Yeni dosya SHA-256 değerleri sırasıyla `0ca2b78aee2bfbf31430929054cf0e7343c2c999a4c96e37b278c47f8c41c5ba` ve `10c1214f143757478b268782239ad31ee76165b10d6e108c6b4353a40e5ad70b`. Geri almada özel yedeğin manifestini doğrula ve yalnız bu iki dosyanın 0.2.7 kopyasını atomik olarak geri koy. [Giriş commit'i](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/e05e32d1a1b3150c071b974317f6cf6331435f02) · [Resolver commit'i](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/dde1452c7ff7d31933c9510e4bd792dd09074bbf). |
| Bolu TR başlığı | **TAMAMLANDI VE GERÇEK TESTİ BAŞARILI** | Sayfa 211'in Rank Math başlığı şehir adı yerine kuruluş URL'si değişkenlerini kullanıyordu. Sadece `rank_math_title` → `Bolu Gezi Rehberi | Hello My Türkiye`. Staging WordPress bağlayıcısında yeni başlık HTTP 200 görüldü, canonical ve noindex/nofollow korundu. EN 5180 HTTP 200 ve başlığı `Bolu - Hello My Türkiye`. Eski değerin özel `bolu-tr-title-211.json` yedek SHA-256 değeri `1900fa8165d0d36f57918bdfa4444eafeba43e4852b54195e1bd7009319762dc`. Geri alma JSON'daki tek meta alanını WordPress API ile geri yüklemektir. |
| İlgili kurulu eklentiler | **TAMAMLANDI VE GERÇEK TESTİ BAŞARILI** | Staging WordPress bağlantısı, 54 HMT eklentisi gösterdi. 44 etkin, 10 pasif. Aşağıdaki liste 0.2.8 kurulumundan önce alındı, SEO sürümü kurulum sonrası kanıtla güncellendi. Pasif olmak kaldırılabilirliğin kanıtı değildir. |
| Directorist kayıt sayısı | **TAMAMLANDI VE GERÇEK TESTİ BAŞARILI** | Staging `wp_count_posts('at_biz_dir')` 73 yayımlanmış kayıt ve 1 taslak gösterdi. 73 yayımlanmış referans değişmedi. Hiçbir işletme silinmedi, oluşturulmadı veya statüsü değiştirilmedi. |
| İlk HTML dar örneklem | **TAMAMLANDI VE GERÇEK TESTİ BAŞARILI** | WordPress rendered-page bağlayıcısı ile Zonguldak kök TR/EN, Diş Sağlığı TR/EN, Bartın Ulaşım TR/EN, Düzce TR ve Bolu TR/EN HTTP 200. Tüm örneklerde noindex/nofollow. Bu, görsel kabul veya metadata tekilliği kanıtı değildir. |

| Bartın TR/EN ve Bolu EN yanlış kapak | **TAMAMLANDI VE GERÇEK TESTİ BAŞARILI** | Gerçek WordPress shortcode kaydı `hmt_sehir_sayfasi` → `hmt-sistem/hmt-sistem.php:165`. Prototip 0.3.12 yalnız ayrı 9596 sayfasını hedefler; gerçek Bartın 7349/7351 ona bağlı değil. Gerçek Bartın TR/EN ve Bolu EN 5180 sayfalarında öne çıkan görsel yok ve renderer dörder kez canlı Denizli/Pamukkale görseli üretiyordu. Yalnız bu üç staging sayfasında görselsiz bordo geçiş uygulandı. PHP lint ve `php master-hero-smoke.php before/candidate/installed` çalıştı. Üç kurulu shortcode çıktısında yanlış URL 4 → 0, nötr arka plan 0 → 4. Üç etkilenen gerçek HTTP rotası 200, noindex/nofollow korundu. Yeni fotoğraf kullanılmadı. 9.1 sürüm başlığı aynı, dosya patch ile ayrışıyor. Önce SHA-256 `1146bfc3d8db3c1c61558f6439d9253a3443f6c2f96c095aa54ffc62a7a89ad4`; sonra `51500911ec9841420069ae5ee865fe8d29148ac23511e39ebd10a7c7b5296d9f`. Geri alma özel yedekteki `MASTER.SHA256SUMS`'ı doğrulayıp yalnız `hmt-sistem.before.php` dosyasını staging yoluna atomik geri koymaktır. Piksel kabulü açık. [Uygulanan yama](reference/staging-city-neutral-hero.patch) · commit `62c558a`. |

## Açık kabul ve regresyon envanteri

| Alan | Son durum | Kanıt ve kalan işlem |
| --- | --- | --- |
| Diş Sağlığı metadata yayın akışı | **BAŞARISIZ** | Gerçek EN canonical konu yerine şehir kökü. TR konu canonical doğru, sosyal metadata tekrarı var. 0.2.8 kaynak aşamasını kapattı; canlı staging görünümünde yayın anahtarı ve çift onay kapalı. Taze iki dilli ham HTML ve kapak hash'i, mevcut onay akışı ve yalnız pilot karşılaştırması gerekiyor. Arşiv 6/6 iki dil sonucu gerçek HTTP kabulü değildir. |
| Merkezi H1 ve Schema | **BAŞARISIZ** | Diş Sağlığı EN gerçek ilk H1 Zonguldak, konu başlığı H2. Kurulu Astra `inc/core/common-functions.php:1177` uygulaması `astra_the_title` üzerinden başlık metnini alıyor; bu genel bir H1 kaldırma filtresi değildir. Tarihî TR/EN arşivinde Rank Math konu WebPage'i, ThinkRank şehir WebPage'i ve TR'de ayrı CollectionPage saptandı. Organization, WebSite, BreadcrumbList, BlogPosting ve CollectionPage sahipliği ve referansları için ayrı hedefli entegrasyon gerekir. Bu koşuda genel title filtresi ve Schema ameliyatı uygulanmadı. |
| Temiz konu URL'leri, karşılıklı hreflang ve görsel meta | **BAŞARISIZ** | Staging konu rotalarının yerleşik sorgu adresleri korunuyor. Yeni rewrite/redirect ve canonical geçişi, mevcut URL'ler ve diller için doğrulanmış eşleme ve aşamalı kabul gerektiriyor. Diş EN canonical ve Eğitim sosyal görsel farkı açık. |
| 9H ve responsive görsel kabul | **DIŞ ENGEL NEDENİYLE TAMAMLANAMADI** | 9H mevcut yardımcı yalnız Diş Sağlığı TR/EN 390/768/1440 koşusunu kapsar; 320 ve genişletilmiş bütün proje matrisi açık. MacBook Chromium çalıştırma erişimi yok, önceki ortak origin tarayıcı güvenlik sınırı korunuyor. Eski PNG'ler yeni kabul değildir. |
| Asistan, katalog ve güvenli temel | **TAMAMLANDI VE GERÇEK TESTİ BAŞARILI** | Kurulu 0.2.3/0.1.8, önceki 81/81, Malatya 6072, 13/13 PHP, 11/11 REST, 5/5 yerel/affiliate, 7/7 süreç içi kayıt yenileme, 24 saat sınırı, gerçek Cloudflare ve gerçek 10/20 kota kabulü korunuyor. [Asistan raporu](https://github.com/duranberna1993-cmyk/hello-my-turkiye/blob/dev/hmt-asistan-work-integration/hmt-assistant-work/staging-conversation-022/HMT-ASISTAN-NIHAI-KABUL.md). |
| Asistan kalıcı kayıt ve gerçek ziyaretçi | **DIŞ ENGEL NEDENİYLE TAMAMLANAMADI** | Süreç içi 7/7 test kalıcı Redis/DB → ziyaretçi zinciri yerine geçmez. Mac aracındaki güvenlik testleri gerçek 320/390/768/1440, mobil klavye, kaydırma, dil ve bağlantı UX kabulü yerine geçmez. Gemini ücretsiz üretim kotası doğrulanmadı. Yeni model çağrısı yapılmadı, ziyaretçi AI kapalı. |
| Merkezî kayıt, Page Mapping ve eski renderer | **BAŞARISIZ** | Etkin Core 5.3.5, Kayıt 0.4.17, Tasarım Merkezi 1.6.1 ve fotoğraf köprüsü 0.2.4 envanterde. 81 il eşleşmesi önceki kabulde doğrulandı. Kalıcı güncellemelerin template/renderer'lara yansıması, 15 ana konu ile eski 21 katmanının geçişi ve eklenti çift sahipliği tüm rotalarda kabul edilmedi. Kaynak eşleme doğrulanmadan pasif eklenti kaldırılmadı. |
| Zonguldak ana sayfa ve rehberler | **BAŞARISIZ** | Ana sayfa iki dilde 200; TR ilk HTML'de çift OG site/locale/type doğrulandı. 42 yer doğrulaması; tüm 15 rehber ile sağlık alt ailesinde Tienne, iki banner konumu, motif, 320/390 taşma, ilk kare/FOUC, CSS/JS ve bağlantı matrisi açık. Tatil Planlayıcı ve Hastaneler hariç. |
| Bartın aktarımı ve Ulaşım | **BAŞARISIZ** | Gerçek TR 7349/EN 7351 karşılıklı Polylang. Ulaşım iki dilde 200; canonical şehir kökü, çift H1 ve çift OG title. EN ilk HTML'de Türkçe ulaşım ve tarih başlıkları var. Sayfalar prototip 9596 yerine `hmt-sistem` shortcode'u ile işleniyor. Yanlış şehir fotoğrafı düzeltildi; yazılı ulaşım verisinde başka şehre ait ayrıntı için başlıklar tek başına yeterli kanıt sağlamadı. Gerçek Bartın medya, işletme, ilçe, ortak tasarım, arama ve mobil kabulü açık. |
| Düzce/Bolu geçişi | **BAŞARISIZ** | Düzce 219/1723, Bolu 211/5180 çiftleri karşılıklı doğrulandı. Düzce TR ve Bolu iki dil kök erişimi kanıtlandı. Eski alt güncel içerik aktarımı ve ortak sistem geçişi, Zonguldak/Bartın kabulüne bağlı. |
| Harita | **DIŞ ENGEL NEDENİYLE TAMAMLANAMADI** | 0.1.0 başlatıcı korumasının önceki saha kanıtı ve etkin sürümü korunuyor. 81 hedef/görsel/kaynak ile mobil ve masaüstü güncel matris bu koşuda alınmadı. |
| Görseller, banner, işletme, affiliate | **BAŞARISIZ** | 73 sayı ve önceki Asistan affiliate kanıtı var. Şehir/ilçe/konu özel görsel lisans eşleşmesi, kampanya önceliği, gerçek ödeme işaretleri, sahiplenme/ücretsiz kayıt akışı, dashboard, sağlayıcı paneli ve sayfa bağlamlı tıklama matrisi tamamlanmadı. Planlayıcı, harita ve firma kayıtlarına dokunulmadı. |
| Menü, footer, site araması ve teknik kalite | **DIŞ ENGEL NEDENİYLE TAMAMLANAMADI** | Örnek HTTP 200 ve başlıklar etkileşim kanıtı değil. Gerçek arama, dil hedefleri, 404 taraması, klavye odağı, kontrast, ekran matrisi, soğuk açılış ve ağ/console kabulü açık. |
| 81 il kontrollü yayılımı ve canlı dağıtım | **KULLANICI ONAYI BEKLİYOR** | 81/81 eşleme mevcut. Her il için doğrulanmış içerik, tasarım, işletme ve lisans kabulü yok. Zonguldak/Bartın tamamlanmadan yayılım yapılmadı. Kullanıcı onayı canlı dağıtım için gerekir. |

## Staging HMT eklenti envanteri

| Eklenti | Dosya anahtarı | Sürüm | Durum |
| --- | --- | --- | --- |
| HMT Asistan Sohbet | hmt-asistan-sohbet/hmt-asistan-sohbet | 0.2.3 | Etkin |
| HMT Asistan Veri Köprüsü | hmt-asistan-veri-koprusu/hmt-asistan-veri-koprusu | 0.1.8 | Etkin |
| HMT Banner Rezervasyon ve Esleme Motoru | hmt-banner-planlayici/hmt-banner-planlayici | 0.1.1 | Etkin |
| HMT Bartın — 21 Konu Kaynak Sistemi Pilotu | hmt-bartin-21-pilot/hmt-bartin-21-pilot | 0.3.12 | Etkin |
| HMT Central Core | hmt-central-core/hmt-central-core | 5.3.5 | Etkin |
| HMT Directorist Fotoğraf Bağlayıcı - Zonguldak Pilot | hmt-directorist-photo-bridge/hmt-directorist-photo-bridge | 0.2.4 | Etkin |
| HMT Directorist Konu Rehberi Köprüsü | hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu | 1.3.2 | Etkin |
| HMT Events Giriş Düzeni — Zonguldak Test | hmt-events-editorial-only/hmt-events-editorial-only | 0.6.6 | Etkin |
| HMT Footer Bridge — Staging Test | hmt-footer-bridge/hmt-footer-bridge | 0.1.4 | Etkin |
| HMT Gallery Audit - Zonguldak (Read Only) | hmt-gallery-audit/hmt-gallery-audit | 0.1.0 | Pasif |
| HMT Hakkımızda — Motifli Editoryal Tasarım ve SEO | hmt-about-editorial/hmt-about-editorial | 1.0.3 | Etkin |
| HMT Interactive SVG Map Başlatma Koruması | hmt-svg-map-init-guard/hmt-svg-map-init-guard | 0.1.0 | Etkin |
| HMT Merkezi Banner - Zonguldak Pilot | hmt-central-banner/hmt-central-banner | 0.4.4 | Etkin |
| HMT Merkezi Harita | hmt-central-map/hmt-central-map | 0.1.6 | Etkin |
| HMT Merkezi Sistem Motoru (Enterprise 81 İl Denizli Standart Master Engine) | hmt-sistem/hmt-sistem | 9.1 | Etkin |
| HMT Merkezî Kayıt Sistemi | hmt-central-registry/hmt-central-registry | 0.4.17 | Etkin |
| HMT Merkezî Konu SEO — Staging Adayı | hmt-topic-seo-center/hmt-topic-seo-center | 0.1.0 | Pasif |
| HMT Ortak Tasarım Kabuğu — 5 Kurumsal Sayfa | hmt-shared-design-shell/hmt-shared-design-shell | 1.3.0 | Etkin |
| HMT SEO Kaynak Denetimi — Kontrollü Staging Adayı | hmt-seo-source-audit/hmt-seo-source-audit | 0.2.8 | Etkin |
| HMT Tasarım Merkezi — Zonguldak Pilot | hmt-design-center/hmt-design-center | 1.6.1 | Etkin |
| HMT Transport Visual Probe (Read-only) | hmt-transport-probe/hmt-transport-probe | 0.0.3 | Pasif |
| HMT Travelpayouts Drive — Tek Merkez | hmt-travelpayouts-drive/hmt-travelpayouts-drive | 1.0.0 | Etkin |
| HMT Zonguldak Alışveriş — Native Editorial Bridge | hmt-shopping-native-bridge/hmt-shopping-native-bridge | 0.1.29 | Etkin |
| HMT Zonguldak Alışveriş — Restoran Düzeni — İzole Aday | hmt-shopping-zonguldak/hmt-shopping-zonguldak | 0.2.0 | Etkin |
| HMT Zonguldak Ana Sayfa — Premium Düzen ve Vitrin | hmt-zonguldak-home-refine/hmt-zonguldak-home-refine | 1.0.2 | Etkin |
| HMT Zonguldak Banner Audit (Read Only) | hmt-banner-audit/hmt-banner-audit | 0.1.2 | Pasif |
| HMT Zonguldak Belediyecilik & Projeler — İzole Rehber | hmt-municipality-zonguldak/hmt-municipality-zonguldak | 1.0.3 | Etkin |
| HMT Zonguldak Diş Sağlığı — İzole Premium Rehber | hmt-dentistry-zonguldak/hmt-dentistry-zonguldak | 1.0.1 | Etkin |
| HMT Zonguldak Eczaneler — İzole Premium Rehber | hmt-pharmacies-zonguldak/hmt-pharmacies-zonguldak | 1.0.7 | Etkin |
| HMT Zonguldak Ekonomi & OSB — Resmî Verili Premium Rehber | hmt-economy-zonguldak/hmt-economy-zonguldak | 1.1.6 | Etkin |
| HMT Zonguldak Eğitim — Editoryal İçerik Katmanı | hmt-zonguldak-egitim-editorial/hmt-zonguldak-egitim-editorial | 1.2.2 | Etkin |
| HMT Zonguldak Eğitim — Üç Fotoğraf Eşleştirme | hmt-zonguldak-egitim-gorsel/hmt-zonguldak-egitim-gorsel | 1.0.4 | Etkin |
| HMT Zonguldak Eğitim — İzole Tasarım ve SEO | hmt-zonguldak-egitim/hmt-zonguldak-egitim | 1.2.0 | Etkin |
| HMT Zonguldak Geneli — Tienne Font Kontrolü | hmt-tienne-preview/hmt-tienne-preview | 2.0.0 | Pasif |
| HMT Zonguldak Gezi Bütün Sayfa Dekoru ve Sıralama (Geri Alınabilir) | hmt-places-ornament/hmt-places-ornament | 2.1.0 | Pasif |
| HMT Zonguldak Gezilecek Yerler Veri Köprüsü | hmt-zonguldak-places-data/hmt-zonguldak-places-data | 1.4.0 | Etkin |
| HMT Zonguldak Gezi İki Açıklama Düzeni | hmt-places-two-notes/hmt-places-two-notes | 1.4.0 | Pasif |
| HMT Zonguldak Hakkında — Premium Şehir Rehberi | hmt-zonguldak-about-guide/hmt-zonguldak-about-guide | 1.0.1 | Etkin |
| HMT Zonguldak Medikal — Görsel ve Etiket Düzeltmesi | hmt-medical-live-fix/hmt-medical-live-fix | 1.0.1 | Pasif |
| HMT Zonguldak Medikal — İzole Tasarım Katmanı | hmt-medical-zonguldak/hmt-medical-zonguldak | 1.2.7 | Etkin |
| HMT Zonguldak Mobile Test Probe - Temporary | hmt-mobile-audit/hmt-mobile-audit | 0.1.3 | Pasif |
| HMT Zonguldak Optikler — İzole Premium Rehber | hmt-opticians-zonguldak/hmt-opticians-zonguldak | 1.0.3 | Etkin |
| HMT Zonguldak Psikoloji — İzole Premium Rehber | hmt-psychology-zonguldak/hmt-psychology-zonguldak | 1.0.2 | Etkin |
| HMT Zonguldak Sağlık — İzole Premium Rehber | hmt-health-zonguldak/hmt-health-zonguldak | 1.1.1 | Etkin |
| HMT Zonguldak Spor — Premium Rehber | hmt-sports-zonguldak/hmt-sports-zonguldak | 1.0.3 | Etkin |
| HMT Zonguldak Tarih - Yalnız İçerik Verisi | hmt-zonguldak-tarih-veri/hmt-zonguldak-tarih-veri | 1.1.1 | Etkin |
| HMT Zonguldak Tatil Planlayıcı Köprüsü | hmt-zonguldak-holiday-bridge/hmt-zonguldak-holiday-bridge | 1.0.0 | Etkin |
| HMT Zonguldak Ulaşım — Deniz & Plajlar Tasarım Eşlemesi | hmt-zonguldak-ulasim-rehberi/hmt-zonguldak-ulasim-rehberi | 2.2.2 | Etkin |
| HMT Zonguldak Özel Klinikler — Premium Rehber | hmt-private-clinics-zonguldak/hmt-private-clinics-zonguldak | 1.0.2 | Etkin |
| HMT Zonguldak İşitme Cihazları — İzole Premium Rehber | hmt-hearing-aids-zonguldak/hmt-hearing-aids-zonguldak | 1.0.1 | Etkin |
| HMT Zonguldak — 15 Ana Konu Hastane Demo | hmt-hospital-15-demo/hmt-hospital-15-demo | 0.1.5 | Etkin |
| HMT Zonguldak — Responsive Tam Genişlik ve Bordo Dekor | hmt-places-fullwidth/hmt-places-fullwidth | 1.1.0 | Pasif |
| HMT İletişim — Merkezi Tasarım ve SEO | hmt-contact-editorial/hmt-contact-editorial | 1.0.2 | Etkin |
| HMT İşletme Sahiplenme – Yönetici Onaylı | hmt-isletme-sahiplenme/hmt-isletme-sahiplenme | 1.1.0 | Etkin |

## Çalışma ve doğrulama

- Staging PHP 8.3 `php -l`, özel kapsam-giriş betiği, `sha256sum -c SHA256SUMS`, izole `tar -xzf` ve kaynak ağacı karşılaştırması kullanıldı.
- WordPress rendered-page bağlayıcısı staging site ID `258759328` üzerinden yalnız `/hmt-test` yollarını okudu. İlk path-URL site seçimi hata verdi; staging numeric site ID ile sorgular doğrulandı.
- Önceki kabul ve devir kaynakları: [Merkezî proje devir raporu](HMT-DEVAM-RAPORU.md), [SEO arşiv kabulü](https://github.com/duranberna1993-cmyk/hello-my-turkiye/blob/audit/hmt-seo-026-replay-20261126/reference/zonguldak-audit-validation/HMT-SEO-KURTARMA-REPLAY.md).

## 27 Kasım 2026 — Tek görev devrinin kaynak ve SEO kontrolü

| Aşama | Durum | Kanıt |
| --- | --- | --- |
| Başlangıç ve kaynak arşivleri | **BAŞARILI** | GitHub ana çalışma dalı devir noktasında `5e8c3f65b9a6526553e8defad40c9c58bb72b606` idi. Girdi manifestinde 7/7 boyut ve SHA-256, SEO paketi içinde 16/16 SHA-256 ve kurulu arşivde 4/4 geri alma dosyası eşleşti. |
| Gerçek staging kaynak kontrolü | **BAŞARILI, salt okunur** | cPanel PHP ile staging yolu, home, siteurl, WordPress kökü, eklenti dizini ve tablo öneki doğrulandı. Core 5.3.5, Merkezî Kayıt 0.4.17, SEO 0.2.8, Ana Sayfa 1.0.2 ve Diş Sağlığı 1.0.1 etkin. Doğrulanan sekiz dosya arasında SEO runtime ve Safe Head, üç CSS, ana sayfa profili ve iki Core renderer dosyası var. Atomik uygulama bayrağı ve atomik inceleme kaydı yok. |
| Diş Sağlığı SEO mevcut durum | **BAŞARILI, arşiv kanıtı** | İki HTTP 200 yanıtında konu canonical ve TR/EN hreflang doğru. TR'de yinelenen sosyal etiketler, EN'de şehir açıklaması, iki dilde sayfa şeması çakışması ve yanlış birincil şema görseli mevcut. Önceki Chromium 159 çekimleri iki dil × dört genişlikte görünür H1 sayısını sıfır gösteriyor. Bunlar başlangıç çekimleri. |
| SEO birleşimi | **BAŞARILI, çevrimdışı aday** | Kurulu Safe Head PHP dosyasıyla çalıştırılan altı sözdizimi kontrolü ve 18/18 regresyon doğrulaması geçti. Her dilde H1, canonical, dil eşleşmesi, sosyal etiketler ve robots ayrıca kontrol edildi. Yanlış şema ve aday hash'i, değişen HTML ve kapsam dışı rota orijinal çıktıyı döndürdü. [Kaynak, rollback listesi ve test](reference/hmt-handoff-20261127/seo/README.md). |
| SEO gerçek pilot kabulü | **EKSİK, NO-GO** | Adayın kendi uygulama kapısı yönetici onayı, güncel tam HTML/imza ve iki dilde aday görsel kanıtı istiyor. Arşivdeki başlangıç çekimleri bu onayı karşılamıyor. Staging'e dosya yüklenmedi ve onay üretilmedi. |
| Zonguldak ana sayfa temel kanıtı | **BAŞARILI, salt okunur** | 6984 ve 6985 yayımlanmış. TR içerik 5.994 bayt, SHA-256 `a1881c0b8615d256221aeb5a5a6b6ffbee55c061739115ba6051f2ed90db37eb` ve bir inline script. Depodaki `reference/zonguldak-shopping-before-2026-11-24.txt` aynı hash'e sahip. EN içerik 117 bayt, SHA-256 `a009556b1ff491381acc0f55cb9be2122219708b1b4870d2c31fdaf561d03d51` ve inline script yok. |
| OpenCode geçmişi | **BAŞARILI, yerel kaynak doğrulaması** | Ana yedek ve iki artımlı bundle ile `97ce316 → feaea1a → a47cde22831c3e90863e1383ecdc6f8cbec642c8` zinciri izole klonda açıldı. 0.5.1 ana dosyası 0.4.17'deki EN görsel kaydı, audit/design ve staging SEO hook'larını taşımıyor. Toptan birleştirme bu yüzden uygun değil. |
| Zonguldak ana sayfa ilk HTML ve EN vitrinleri | **BAŞARILI, yerel aday** | Ana Sayfa 1.0.3 ve Merkezi Banner 0.4.5 inceleme farkı hazır. 23/23 yerel davranış kontrolü geçti. TR/EN ilk HTML'de kapak, CTA ve SSS, merkezî iki vitrin, işletme sırası ve kapsam dışı rotalar sınandı. Kurulu üç giriş dosyası SHA-256 ile eşleşti. Gerçek staging'de TR/EN Polylang çifti ve merkezî banner etkin. Yayımlanmış EN işletme giriş çevirisi yok. [Aday, test ve geri alma](reference/hmt-handoff-20261127/home/README.md). |
| Zonguldak gerçek tarayıcı ve uygulama | **EKSİK, NO-GO** | WordPress rendered-page bağlayıcısı iki kök özet isteğini `INVALID_ARGUMENT` ile reddetti. Önceden reddedilen staging tarayıcı erişimi için alternatif ağ yolu kullanılmadı. 320/390/768/1440 ölçüleri, font, banner etkileşimi ve açılış kareleri aday üzerinde henüz yok. TR inline bloğu korunuyor. |
| OpenCode seçici aktarım bağlantısı | **BAŞARILI, salt okunur yerel aday** | 0.4.17 üzerine 0.4.18 inceleme farkı hazır. 15/15 yerel davranış kontrolü geçti. Gerçek Bartın V2 paketinden 4 doğrulanmış statülü kayıt ve 76 atlanan taslak. Dört kaydın bağımsız ilçe eşleşmesi açık. Varsayılan kapalı, yazma ve rollback girişleri kilitli. [Fark, test ve geri alma](reference/hmt-handoff-20261127/transfer/README.md). |
| Merkezî aktarım yazma kabulü | **EKSİK, NO-GO** | Staging'e toplu veri yazılması kapsam dışı. İzole WordPress ve gerçek veritabanında kilit, stale preview, rollback sonrası geçmiş ve kayıt kaybı senaryoları bekliyor. |
| Malatya ve Bartın gerçek sayfa eşleşmeleri | **BAŞARILI, salt okunur** | Kurulu Registry ve Polylang Malatya 6071↔6072 ve Bartın 7349↔7351 çiftlerini doğruladı. 6073 yayımlanmış EN içerik olup hiçbir TR karşılığı yok. Hiçbir sayfa değişmedi. Bartın renderer geçişi ve diğer rehberlerin Chromium kabulü açık. |

**Sıradaki adım.** Zonguldak Diş Sağlığı ve ana sayfa TR/EN için izinli dört genişlikli Chromium kabulünde önce uygulamasız temel çekimleri aday görsellerinden ayır. Diş Sağlığı için mevcut çift onay kapısına yalnız adayın güncel görüntü ve tam içerik hash kanıtlarını taşı. Ana sayfa ilk HTML eşdeğerliği doğrulanınca TR inline bloğunun kaldırılması ayrı bir kaynak değişikliği olarak sınanabilir. Aktarım için önce Bartın bağımsız ilçe otoritesini doğrula, ardından izole WordPress/veritabanı yazma testini işlet.

## 27 Kasım 2026 — Gerçek staging kabulü bekleniyor

`a585002` üzerinden devam edildi. Önceki 56 yerel kontrol yeniden çalıştırılmadı. Bağlı Chrome oturumunda yetkili `/hmt-test/` sekmesi ve staging yönetim sekmesi görünmedi. Önceki staging gezinme engeli sürdüğü için alternatif ağ rotası kullanılmadı. Diş Sağlığı atomik adayında gerçek aday görsel kanıtı ve mevcut onay zinciri hâlâ gerekli. Ana Sayfa/Banner için de dört genişlikte gerçek aday ve geri alma kanıtı oluşmadı. Her iki alanın uygulama kararı **NO-GO**. Staging ve canlı ortamda dosya, ayar ve içerik değişikliği yapılmadı.

[MacBook saha kanıtı aracı](reference/hmt-handoff-20261127/field/README.md) dört kesin belgeyi dört genişlikte ölçer. İlk HTML, çalışmış DOM ve tarayıcı kanıtı ayrıdır. Yeni iki ağ kapsam testi ve JavaScript sözdizimi kontrolü başarılı. Gerçek saha kabulü **0/16**. Merkezî veri aktarımı yazma güvenliği ve izole WordPress testleri OpenCode'a bırakıldı. Diğer Zonguldak rehberlerinin saha kabulü, önce bu iki aşamanın tamamlanmasına bağlı olarak bekliyor.

## 27 Kasım 2026 — Açık Chrome oturumunda staging gözlemi

`4e03a00` üzerinden kullanıcının açtığı staging yönetim ve Zonguldak sekmeleri doğrulandı. Yalnız dört hedef belge okundu. İki Diş Sağlığı gezinme çağrısı zaman aşımına rağmen sekmeler sonradan tam hedef URL'de açıldı ve DOM okundu. Aşağıdaki dört ölçüm, **giriş yapılmış Chrome oturumunda 1265 px belge genişliğindeki başlangıç gözlemleridir**.

| Hedef | Başlık ve vitrin | Staging SEO |
| --- | --- | --- |
| Ana Sayfa TR | Görünür konu başlığı H2. Orta ve alt vitrinlerin her birinde üç kayıt var. SSS görünüyor. | Tek doğru canonical, TR/EN alternatifleri, `nofollow, noindex`. |
| Ana Sayfa EN | Görünür başlık H2. İki vitrin ve SSS eksik. | Tek doğru canonical, TR/EN alternatifleri, `nofollow, noindex`. Chrome çevirisi aktifti. |
| Diş Sağlığı TR | Görünür başlık H2; görünür H1 bulunmadı. Üst vitrinde üç kayıt var. | Tek doğru canonical, TR/EN alternatifleri ve `nofollow, noindex`. Üç WebPage/CollectionPage tanımı, biri şehir kökünü gösteriyor. |
| Diş Sağlığı EN | Görünür başlık H2; görünür H1 ve merkezî vitrin bulunmadı. | Tek doğru canonical, TR/EN alternatifleri ve `nofollow, noindex`. İki WebPage tanımı, biri şehir kökünü gösteriyor. |

Dört DOM'da kapak başlığının hesaplanan font listesi Tienne ile başlıyor. Gerçek font dosyası yüklenmesi, ilk HTML ve ilk yükleme zaman çizelgesi bu oturumda doğrulanmadı. Dört belgeye uygulanan genişlik talepleri DOM'da 1265 px olarak kaldı. Bu nedenle gözlemler 320/390/768/1440 px matrisine eklenmedi. EN kökünde `translated-ltr`, çeviri düğümü, EN rehber işareti ve `en_US` OG locale birlikte görüldü. Chrome'un çeviriyle oluşturduğu `lang=tr`, sunucu dil hatası olarak değerlendirilmedi.

**Sonuç:** Dört gerçek başlangıç DOM gözlemi. Aday kabulü **0/16, NO-GO**. Bu Chrome oturumu oturumsuz ve ağ kapsamı denetimli MacBook ölçüm çalıştırmasını sağlamadı. SEO pilot menüsü yönetimde görünüyordu, onay sayfasına ayrı açılış zaman aşımına uğradı. Yeni onay, pilot veya dağıtım yapılmadı. Mevcut geri alma kopyaları korunuyor. Sonraki kanıt, `reference/hmt-handoff-20261127/field/field.mjs` aracının MacBook üzerinde üreteceği başlangıç koşusu. Başlangıç başarılı olsa dahi aday koşusu ve mevcut onay kapısı ayrı uygulanır. Diğer rehberler bekliyor.

## 27 Kasım 2026 — MacBook başlangıç arşivi ve dar kapsamlı EN profil adayı

| Aşama | Sonuç |
| --- | --- |
| Gerçek başlangıç | **16/16** oturumsuz Chromium ölçümü. 16 HTML hash ve 32 PNG doğrulandı. Dört genişlikte taşma 0 px, kritik ağ sorunu 0. TR/EN belge dilleri ve Tienne 400/700 doğrulandı. [Kanıt manifesti](reference/hmt-handoff-20261127/field/mac-baseline/manifest.json). |
| İlk HTML ve içerik | TR ana sayfa ilk HTML'deki eski kapak URL'sini DOM'da değiştiriyor. EN ana sayfa ilk HTML'de hedef kapağı taşıyor, beş içerik görseli, iki vitrin ve SSS yok. EN Diş Sağlığı vitrini yok ve ekran görüntülerinde TR ile farklı kaplama düzeni var. |
| Diş Sağlığı SEO | Yeni arşivdeki gerçek HTML ile mevcut birleşim adayı **2/2 çevrimdışı çıktı** üretti. İki dilde tek konu H1 ve uyumlu Schema için dönüşüm mevcut. Eski yönetici onayı, kaynak/HTML hash ve aday görsel kapıları korunuyor. [Replay](reference/hmt-handoff-20261127/field/mac-baseline/seo-replay.jsonl). |
| Ana Sayfa 1.0.3 / Banner 0.4.5 | 1.0.3 inceleme farkı mevcut EN beş kart metnini koruyarak TR referans fotoğraflarını ve kart sınıflarını bağlıyor. Arşiv HTML'i ve yerel WordPress stand-in'leriyle **8/8 yeni çevrimdışı kontrol**. 0.4.5 değişmedi. [Kaynak farkı ve geri alma](reference/hmt-handoff-20261127/home/README.md). |
| Aday gerçek staging kabulü | **0/16, NO-GO**. ZIP başlangıç kanıtıdır. Adayın sürüm ve koşul doğrulaması, dört genişlikte ayrı aday çekimleri ve onay zinciri gerekir. Staging ve canlı siteye değişiklik uygulanmadı. |

Başlangıç ZIP SHA-256 `09348b24b9b806497654c9babef5edb4ce5632d4765d1eaa84b40df23647fce8`. Güncel ana sayfa yaması SHA-256 `ceb7c9035b4da7fcdb9b1a1f06c06560703136965eacd671e10f29d125e6638b`. Önceki 56 yerel kontrol tekrar çalıştırılmadı. Geri alma manifestine özgün `includes/profile.php` eklendi.

**Devam sırası.** Mevcut onay zinciriyle Diş Sağlığı ve ana sayfa adaylarının gerçek ölçümleri, ardından yalnız staging uygulaması. Ana sayfa görünür H1/Schema ve EN Diş Sağlığı tasarım eşliği ayrı açık bulgular. Restoranlar SEO pilotu, diğer rehberler, temiz URL ve Bartın bundan sonra gelir. OpenCode veri aktarımı çalışması bu aşamaya dahil edilmedi.

## 27 Kasım 2026 — Pilot onayı ve aday ölçümü kapısı

`084f222` üzerinden devam edildi. Yetkili staging WordPress yönetiminde `/hmt-test/wp-admin/tools.php?page=hmt-seo-pilot-approval` ekranı doğrulandı. **Sunucu çalışma izni kapalı (varsayılan), son onay yok.** Mevcut Diş Sağlığı inceleme kodu iki dilde dört genişlikte **aday** görsel kanıtı ile eşleşen HTML, hero, Schema, CSS ve aday imzalarını, süreli ikili onayı ve sunucu bayraklarını birlikte gerektirir. 16/16 başlangıç kaydı bu koşulu karşılamaz. Bu oturumda staging yönetim erişimi doğrulandı, ayrı onaylı aday önizleme bağlantısı veya yetkili hosting oturumu görülmedi.

Aday ölçüm aracında TR/EN ana sayfa kapak ve beş içerik fotoğrafı, dört yerelleştirilmiş SSS, orta/alt vitrinlerde aynı altı işletme ve sıra, ilk HTML–DOM kapak farkı zorunlu kontrol oldu. Diş Sağlığı sosyal etiket tekilliği ve gerçek kapak ilişkisi kontrol edilir. Belge dili ve Tienne 400/700 yükü ölçülür. Üç yeni odaklı karşılaştırma testi ve JS sözdizimi kontrolü başarılı. Önceki başlangıç ölçümleri ve çevrimdışı dönüşüm testleri tekrarlanmadı.

**Aday saha kabulü 0/16.** Mevcut sunucu ve yönetici kapıları korundu. Aday yüklemesi, onay kaydı veya staging uygulaması yapılmadı. Canlı site değişmedi. Sıradaki bağımlılık, yalnız izinli staging yolları için mevcut onay akışına bağlı korumalı aday önizlemesinin açılması. Sonrasında mevcut ölçüm aracının `candidate` koşusu, görsel kabul ve onay işlemleri yapılabilir. Restoranlar ve diğer rehberler ilk pilot kabulünden sonra gelir.

### Korumalı aday önizlemesi

Kalıcı onay ve aday görüntüleme ayrıldı. Hazırlanan geçici staging katmanı WordPress yönetici yetkisi ve nonce ile 15 dakikalık anahtar üretir. Mevcut MacBook aracı anahtarı yalnız dört kesin staging belgesinin ana isteğine ekler. Önizleme, kalıcı uygulama bayrakları kapalıyken çalışır, SEO onay kaydı oluşturmaz ve mevcut dosyaların üzerine yazmaz. Bu eşiğe yönelik dokuz PHP 8.3 sentetik kontrol, dokuz dosyanın PHP sözdizimi, kabuk ve JavaScript sözdizimi, paket bütünlüğü başarılı. Önceki kabul testleri tekrar çalıştırılmadı. [Staging kurulum ve kaldırma adımları](reference/hmt-handoff-20261127/preview/README.md).

Gerçek kurulum ve 16 aday ölçümü yetkili staging hosting dosya erişimini bekliyor. Canlı siteye ve staging'deki mevcut eklenti, içerik ve onay kayıtlarına değişiklik yapılmadı. Paket SHA-256 `13a595ce6766e44fa7e268101cba977fcfa4bfc3c7d6517943ffc1b36575bfd9`.

### 27 Kasım 2026 — İki istekli korumalı önizleme teşhisi

Kullanıcı arşivinde 16/16 `Protected candidate not rendered` var. Arşivde 16 istek özeti ve sonuç dosyası bulunuyor. İlk çalışma 200 HTTP doğrulamasından sonra durduğu için gerçek yanıt başlıklarını veya aday HTML'ini saklamadı. `280e491` başlangıç dalı doğrulandı. CPanel'de staging kökü, etkin MU eklentisi ve kurulu orijinal SHA-256 `2adb8934b53183aff1031f210d6b80f970614a243b94ebc76d0d39dcbd8c0d07` doğrulandı. LiteSpeed eklentisi, WP_CACHE ve CacheLookup etkin. Staging .htaccess'te önizleme başlığına özel kural görülmedi. Bu tek başına HTTP cache isabeti kanıtlamaz. Kontrol anında geçerli önizleme anahtarı yoktu.

Yalnız staging MU eklentisine, giriş başlığını ve yetki sonrası şablon aşamasını ayıran teşhis işareti eklendi. Sürüm SHA-256 `6d5197481993ef75c2aeb13d51f6d214cd5bd99f6f30d57a237171d0e7ecc0ff`. CPanel'de PHP lint ve SHA doğrulandı, önceki dosya web kökü dışında özel `hmt-preview-diag.eyTvyIIX/original.php` kopyasına alındı. Erişim anahtarı, süre, yetki ve kalıcı onay koşulları korunuyor. Önbellek ayarları ve .htaccess değiştirilmedi. Canlı siteye dokunulmadı.

[Mevcut MacBook aracının](reference/hmt-handoff-20261127/field/README.md) `diagnose` kipi bir TR ana sayfa ve bir TR Diş Sağlığı isteği yapar. Anahtarı yazmadan gerçek yukarı akış ve Chromium yanıt başlıklarını karşılaştırır. Bağlı tarayıcı alan adı erişimini otomatik inceleme reddetti ve bu oturumda geçerli anahtar yok. İki gerçek isteğin sonucu bekleniyor. Önceki başlangıç ve 16 aday koşusu tekrarlanmadı.

### 27 Kasım 2026 — Korumalı önizleme için dar staging cache istisnası

Kullanıcıdan gelen iki teşhis sonucu HTTP 200, `x-litespeed-cache: hit` ve `x-cache: HIT`. İstemci özel başlığı eklemişti. MU işareti ve aday HTML işaretleri yoktu. Yanıtlar önizleme PHP'sine ulaşmadan cache katmanından geldi.

Staging'e, yalnız dört kesin Zonguldak yolu + GET + korumalı başlık + rastgele cache ayracı koşullarında çalışan LiteSpeed istisnası uygulandı. MacBook aracı her korumalı ana isteğe benzersiz, gizli olmayan cache ayracı ekler. MU, mevcut geçici anahtar ve uygulama kapılarını kontrol ettikten sonra ayracı WordPress'e geçirmeden temizler. Önizleme başlığı olmayan özel ayracı taşıyan istek aday göndermez. Normal URL'ler ile canlı site yapılandırması değişmedi. Genel purge yapılmadı.

Staging PHP lint ve yeni MU hash doğrulaması başarılı. Staging'deki yeni MU SHA-256 `c31c514effb012b9f94b40216b7a111229a8afe7e3d1980c1f18d6662d5c5f7d`. Özgün MU ve staging .htaccess, web kökü dışındaki özel `hmt-preview-cache.hlKWrXSE` dizinine yedeklendi. [Cache kuralı](reference/hmt-handoff-20261127/preview/staging-cache-rule.conf).

**İki gerçek doğrulama isteği bekliyor.** Bağlı tarayıcı önceki erişim reddi kapsamındaki ortak alan adına kullanılmadı. İki isteğin yeni başlıkları ve aday işaretleri sağlanmadan 16 ölçüm, kalıcı uygulama veya sonraki rehber genişlemesi başlatılmadı.

### 27 Kasım 2026 — Zonguldak ana sayfa TR/EN adayı 1.0.4

**Yerel doğrulama tamamlandı. Staging kabulü bekliyor.** Başlangıç yanıtı TR'de ulaşım kapağını ve bunu tarayıcıda değiştiren `hmt-zonguldak-hero-script-20261124` betiğini gösterdi. EN'de iki vitrin, altı işletme kartı, SSS ve giriş bağlantısı eksikti. Ana Sayfa 1.0.3 ve Merkezi Banner 0.4.5'in mevcut EN düzeni, paylaşılan medya ve işletme sırası korundu. 1.0.4 görünür H1'i ve doğru şehir kapağını ilk HTML'e aldı, TR'deki bilinen betiği yalnız yeni başlık üretilebildiğinde kaldırdı, kök sayfa sosyal etiketlerini ve tanınan çakışan şemayı düzeltti. Staging robots ve hreflang korunuyor.

- Arşiv HTML'i ile PHP 8.3: **8/8**, gerçek tarayıcı kabulü sayılmaz. EN görünür H1, sosyal etiketler ve canonical, tekil sayfa şeması ve robots, vitrin/SSS/profil/giriş; TR doğru kapak ve görünür H1, bilinen inline betiğin kaldırılması, kök sayfa şeması ve kapsam dışı konu kontrolü.
- Dört özgün kaynak SHA-256 doğrulandı, yama kuru uygulaması ve `node --check field.mjs` başarılı.
- Korumalı aday PHP SHA-256 `7ac58c4501444cedb6e92b76c7a554ef4822cf03fe70084c0807e31a1f90997f`, CSS SHA-256 `ff75fae67cf862fa95848c55e1de3ded1d8cf9b1b24014033e4014024aff4a50`. [Yama ve hash manifestleri](reference/hmt-handoff-20261127/home/README.md).
- cPanel Terminal oturumu sonlandı, bağlantı yenilemesinde HTTP 401 alındı. Staging'e dosya yazılmadı, kalıcı uygulama bayrağı açılmadı. 320/390/768/1440 px TR/EN aday ölçümleri henüz yapılmadı.
- Devam noktası, yetkili cPanel Terminal oturumunda iki mevcut önizleme dosyasını hash ile karşılaştırıp web kökü dışında yedeklemek, yalnız bu iki dosyayı güncellemek ve [sekiz ana sayfa ölçümünü](reference/hmt-handoff-20261127/field/README.md#yalnız-ana-sayfa-adayı) almak. Geri alma iki önceki dosyanın hash doğrulamalı kopyasına dönmektir. OpenCode'un Diş Sağlığı ve 0.4.22 dosyaları bu değişiklikte yoktur. Restoranlar ikinci pilotu ve diğer rehberler ana sayfa kabulünden sonra gelir.

#### Korumalı ana sayfa adayı staging'e alındı

cPanel oturumu yeniden açıldı. WordPress `home`, `siteurl`, tablo öneki, dosya kökü ve eklenti yolu staging ile eşleşti. Ana Sayfa 1.0.4'ün yalnız korumalı `hmt-candidate.php` ve `assets/hmth-home-preview.css` dosyaları güncellendi. Önceki iki dosyanın SHA-256 değerleri eşleşti, web kökü dışındaki özel geri alma kopyaları doğrulandı. Sunucu PHP sözdizimi kontrolü ve iki yeni dosyanın SHA-256 doğrulaması başarılı. Merkezi Banner 0.4.5'e, WordPress veritabanına, onay bayraklarına ve OpenCode dosyalarına yazılmadı.

Geri alma kopyası `hmt-home-preview.5Nxauvtc`. Önceki dosyaların SHA-256 değerleri sırasıyla `60a81d4ac0267af0b991039c0ef522d21ce2e7d19d83d14d9cb28421809d0daa` ve `18c08382102b53da98a8adc31adfb9e1b58b1bd48a64c8c3c6810c672b787f7d`. Geri alma iki dosyayı hash kontrolüyle yerlerine koymaktır.

**Gerçek aday kabulü bekliyor.** GitHub kaynak commit'i `7bf5d3c`. [Ana sayfa kapsamlı MacBook komutu](reference/hmt-handoff-20261127/field/README.md#yalnız-ana-sayfa-adayı) yalnız TR/EN ana sayfalarını 320, 390, 768 ve 1440 px'de ölçer. 27 Kasım başlangıç ve navigasyon belgeleri bu adayın kabulü sayılmaz. Geçici WordPress önizleme anahtarı yönetim ekranında oluşturulur. Sürekli uygulama ve Restoranlar pilotu için ana sayfa kabulü henüz alınmadı.

#### MacBook Chromium aday ölçümü: 8/8, 0 hata

Kullanıcının sağladığı [aday sonuç JSON'u](reference/hmt-handoff-20261127/field/mac-home-104/result.json), Chromium `159.0.8154.6` ile TR/EN ana sayfanın 320, 390, 768 ve 1440 px'de sekiz benzersiz `captured` sonucunu içeriyor. Sekiz satırın hata listesi boş ve her satırda ilk HTML SHA-256 değeri var. Sonuç dosyasının SHA-256 değeri `0a458bae08ca3287e571524a3c9fc6ff0a58e40822c508f72d2928b9434662fb`. Koşu tekrarlanmadı.

- **Otomatik kabul geçti.** Ölçüm kodu görünür H1'i, canonical ve karşılıklı hreflang'i, geçerli JSON-LD ile tek sayfa varlığını ve doğru kapak eşleşmesini, sosyal etiketleri, Tienne 400/700 yüklenmesini ve yatay taşma olmamasını denetliyor. İlk HTML ve DOM'da ortak kapak, beş profil fotoğrafı, dört yerelleştirilmiş SSS ve iki vitrinde altı sıralı işletme doğrulandı. Otomatik robots kontrolü ilk HTML'deki noindex'i kapsıyor.
- **Affiliate kaynak kontrolü.** Arşiv EN ilk HTML ve çevrimdışı aday HTML'inde Bilet.com `referrer` ve GetYourGuide `partner_id` içeren iki hedefin tam URL'leri aynı. TR arşivinde bu iki sağlayıcı için bağlantı bulunmadı. Kaynakta TR adayının eski ticari bloğu kaldırdığı görüldüğünden güncel TR/EN aday belgeleri üzerinden link doğrulaması açık. Sağlayıcı sayfalarına yeni istek gönderilmedi.
- **Görsel ve ayrıntılı Schema kabulü açık.** JSON `manual-visual-and-schema-review-required` durumunu taşıyor. Güncel aday PNG'leri, ilk ve işlenmiş HTML ile satır kanıtları henüz paylaşılmadı. Bu dosyalar renk, motif, kart düzeni, dil eşitliğinin görsel kısmı, şema ilişkileri, nofollow ve güncel affiliate hedeflerini sonuçlandırmak için gerekli. MacBook'taki mevcut `candidate` dizini yeterli.
- **Korunan kapsam.** Sonuçta yalnız iki ana sayfa var. Önizleme güncellemesi iki ana sayfa aday dosyasıyla sınırlıydı. Korunan sistemlerin bu koşuda çalışma zamanı ölçümü yok. Kalıcı uygulama ve Restoranlar pilotu nihai kabulü bekliyor.

### 27 Kasım 2026 — Zonguldak ana sayfa görsel kabulü ve 1.0.5 düzeltmesi

1.0.4 gerçek Chromium koşusu tekrar edilmedi. Kanıt ZIP SHA-256 `c994bd4be3c804bc0b84031c614a8899581d0c9bea4e5f0d225b99db0a956cae`. Sekiz ilk HTML hash’i sonuçla eşleşti, 16 PNG açıldı, sekiz ölçümde Tienne 400/700 yüklü ve yatay taşma 0 px. İlk ve işlenmiş 16 HTML'de tek CollectionPage, doğru şehir kapağı/URL, geçerli breadcrumb bağlantısı ve noindex/nofollow doğrulandı. Altı işletme görseli ve beş profil görseli eşleşti. İngilizce sayfada aynı üç temsilî kategori görseli ayrıca kullanılıyordu. Tienne'nin yüklenmesi tek tek gliflerin raster kullanımını kanıtlamaz.

Görsel incelemede EN çerez seçenekleri ve kapsam metni Türkçeydi. EN footer'da üç hukuki bağlantı ile Hakkımızda ve İletişim eksikti. EN'de Bilet.com ve GetYourGuide takipli bağlantıları ilk HTML ve DOM'da mevcut, TR'de sıfırdı. 1.0.4'te TR ticari bloğu tamamıyla kaldırılırken EN'de kalıyordu. Vitrinlerde ücretli ve aylık yerleşim için EN aynı genel etiketi kullanıyordu. Rank Math grafiğinde eski sayfa görselinin ayrıca tek başına bir düğümü kalmıştı. Marka logo şemasındaki aynı dosya ayrı bir referanstı.

1.0.5, mevcut Core affiliate ve editoryal bloklarını iki dilde koruyarak doğrulanmış boş reklam yerlerini kaldırıyor. WordPress'te yayımlanmış EN Polylang eşlerinden footer'ı tamamlıyor. Complianz'ın `cmplz_banner_html` filtresi üzerinden bilinen EN etiketleri ve açıklamalarını yerelleştiriyor. İzin işlemleri, düğme öznitelikleri, tercihler ve kayıtlar değişmiyor. Vitrinde iki tanıtım yerleşimi birbirinden ayrıldı. Bu etiketler ödeme doğrulaması sayılmaz. Eski sayfa görseli düğümü, başka şema varlığı o kimliği kullanmıyorsa kaldırılır, marka logosu korunur. Kapak, profil ve işletme medya kimlikleri yeniden eşlenmedi.

**Yerel 10/10.** EN izin metinleri, kontrol öznitelikleri, beş footer yolu ve yayından kaldırılmış eşin dışlanması, iki affiliate hedefinin tam URL eşitliği, boş yerlerin kaldırılması, etiketler, ilişkisiz sayfa görseli, TR izin metni ve alt konu kapsam kontrolü geçti. TR affiliate geri dönüşü ve EN panel etkileşimi gerçek tarayıcı kabulü bekliyor. Yalnız korumalı staging adayına üç dosya uygulandı. İki PHP lint ve üç SHA-256 geçti.

Geri alma kopyası web kökü dışında `hmt-home-105.TdPrFHPF`. Aşağıdaki sıraya göre `original-0.php`, `original-1.css`, `original-2.php` dosyaları önceki hash'leriyle geri yüklenir.

| Korumalı dosya | Önceki SHA-256 | Yeni SHA-256 |
| --- | --- | --- |
| `hmt-zonguldak-home-refine/hmt-candidate.php` | `7ac58c4501444cedb6e92b76c7a554ef4822cf03fe70084c0807e31a1f90997f` | `1a330fb211ca3de76f8bce0e730a939af8135da3fcbe7b8042b390638341ad86` |
| `hmt-zonguldak-home-refine/assets/hmth-home-preview.css` | `ff75fae67cf862fa95848c55e1de3ded1d8cf9b1b24014033e4014024aff4a50` | `3ddb517361f91c8a01824369dfa051baf71d92b5f8671a448435de4103e45c76` |
| `hmt-central-banner/hmt-candidate.php` | `e89df5d1574a5401bd0f167ccd983d39aa9c17ad184c80cb115631727d910173` | `7e2ea591efb18d85e188dbb38cb376b9d66b4326d6a6d4afd5b5889e6d4024f4` |

**1.0.5 nihai kabul bekliyor.** Önce mevcut araçla birer TR ve EN 390 px kanıtı, ardından yalnız etkilenen cihaz kontrolleri. Restoranlar pilotu ana sayfa ve Diş Sağlığı kabulünden sonra.

### OpenCode devir kaydı

- **Diş Sağlığı TR seçici aktarım.** Staging'de etkin sınıfın SHA-256 değeri `dde1544e54825282cfa74a2db650e9e057167de16794c0adeebbc4ea6e448b96`. Bu, paketteki kabul edilmiş TR sınıfıyla aynı. OpenCode'un mevcut gerçek sunucu kanıtı HTTP 200, `dentistry` önizleme durumu, `hash-accepted` ve `private, no-store` gösteriyor. Yalnız doğrulanmış TR sınıfı, manifest satırı ve temizlenmiş kanıt GitHub'a alındı. Sunucudaki TR dosyasına yazılmadı, 55 TR testi tekrar edilmedi. Önceki referans GitHub revizyonunda saklanıyor.
- **Diş Sağlığı EN durdu.** Sunucuda EN teşhis sürümü ve EN ham yakalama dosyası bulunmadı. Aynı isimli erişilebilir ZIP SHA-256 `3046f1907145aa3547affec243380e6b774eb767fc4274dcb768f627467a744c`, içindeki EN sınıfı `15f5292d9474bc5a000c57e248e328ca566c96f80125a931c115ba5046160f3b`. Devirde beklenen ZIP `2554f4aafcac3e4eedd51d9a692c7326ea1384405120852ebdfa13dcd3a66918`, EN sınıfı `dad330352b1f9084dbd8fbfe8d9444936df6e670922227a4570abc63a5594b11`. Yanlış paket kurulmadı. EN baseline hash'i `43721f361228150235040779d9e37bcb01bdb3fb8379ba89c8a0a8816f38416a` doğrulandı. Kesin paket ve yetkili EN yakalama sonrasında byte karşılaştırması yapılabilir. OpenCode yerel commit'i `338478beeacea62dd66db6fa7fd4e714da2147f4` ve dalı yerel devir referansları olarak kaydedildi. Dal birleştirmesi yapılmadı.
- **Merkezi Kayıt 0.4.22 teslimi doğrulandı.** ZIP `53bc70b4dedc73d52bb43998039c2916dad2b966b2114cc12992d5a3c261dc8d`, iki aday dosya ve 48 korunan kaynak dosyası teslim manifestiyle eşleşti. Mevcut kanıtlarda 67+67 başarılı test var. Testler tekrarlanmadı. Devir commit'i `68710c64813edcc9cd960f90f1f080fe5c20dd27`. WordPress kurulumu, Bartın aktarımı ve 76 taslak kayıt beklemede.
- **MacBook 1.0.5 ilk doğrulama.** Geçici önizleme anahtarıyla mevcut `field.mjs` aday kipinde `HMT_CANDIDATE_SCOPE=home HMT_HOME_WIDTH=390` ayarlanır. Bu yalnız iki değişmiş ana sayfa görünümünü ölçer. Varsayılan dört genişlik ve diğer komutlar aynı. JavaScript sözdizimi doğrulandı.

### 27 Kasım 2026 — 1.0.5 hedefli son kabul ve EN Diş Sağlığı yakalama

**Ana Sayfa 1.0.5 mevcut gerçek aday ölçümü 2/2, 0 hata.** [Chromium özeti](reference/hmt-handoff-20261127/field/mac-home-105/result.json). Kanıt ZIP SHA-256 `5839df007278496af43efe2e7555742007d13f8d01cef7e25be36154aa6af32f`. Kullanıcının bağımsız görsel incelemesi iki dilde takipli affiliate bağlantıları, EN izin metinleri, beş footer yolu, tanıtım düzeyleri ve Schema düzeltmelerini kabul etti. Aynı ölçüm tekrarlanmadı.

Arşivdeki altı EN işletme kartı Türkçe sektör metni gösteriyordu. Ortak Banner'ın yalnız Zonguldak EN ana sayfa çıktı etiketlerine altı çeviri eklendi. Kategori kimlikleri ve Türkçe etiketler değişmedi. 7/7 odaklı yerel kontrol, yama kuru uygulaması, Node sözdizimi ve staging PHP lint geçti. Korumalı Banner PHP SHA-256 `8e7adf9689e194d3221695879582215ad581942ba2c243f08f2d7a7395d1ce41`. Geri alma, web kökü dışındaki `hmt-sector.tkLoVJKh/original.php` dosyasını önceki `7e2ea591efb18d85e188dbb38cb376b9d66b4326d6a6d4afd5b5889e6d4024f4` hash’iyle yalnız korumalı Banner adayının yerine koymaktır.

Mevcut ölçüm aracında isteğe bağlı `HMT_HOME_INTERACTIONS=1`, tek ana sayfa genişliğinde aşağı kaydırıp lazy görsellerin decode sonucunu, EN sektör etiketlerini, çerez tercih açma/ret/yeniden açma/kabul işlemlerini ve üç işletme giriş bağlantısının gerçek tıklama olayını kaydeder. Giriş bağlantısının hedefi doğrulanır, hedefe navigasyon tarama politikasınca engelli kalır. Giriş formu veya oturum açma ölçülmüş sayılmaz. Gerçek koşu bekliyor.

**Diş Sağlığı EN doğru paket ve geçici kurulum doğrulandı.** Devir ZIP’i `2554f4aafcac3e4eedd51d9a692c7326ea1384405120852ebdfa13dcd3a66918`. İç dosya manifesti doğrulandı. Staging kimliği, kapalı kalıcı uygulama bayrakları, kabul edilmiş TR başlangıç hash’i ve dokuz bağımlılık eşleşti. Sadece geçici korumalı sınıf `dad330352b1f9084dbd8fbfe8d9444936df6e670922227a4570abc63a5594b11` ve tek kullanımlık yakalama işareti kuruldu. PHP lint ve kurulum sonrası hash geçti. Geçici kaynak, kabul edilmiş TR manifestini değiştirmeden [ayrı dizinde](reference/hmt-handoff-20261127/preview/diagnostics/dentistry-en/) kaydedildi. Geri alma için doğrulanmış `hmt-en-capture.xBfGWMg4/original.php` dosyasını `dde1544e54825282cfa74a2db650e9e057167de16794c0adeebbc4ea6e448b96` hash’iyle yerine koy ve yakalama işaretini temizle. Orijinal TR başarı koşusu tekrarlanmadı.

Sırada paketin `mac-test.sh en-diagnose` komutuyla tek yetkili EN isteği, ardından özel dizindeki ham dosyanın kendi EN baseline’ıyla bayt karşılaştırması var. Ham gövde, anahtar ve gizli bilgiler GitHub’a konmaz. EN kabulü ve ana sayfanın son etkileşim kanıtları gelmeden Restoranlar pilotu ve kalıcı uygulama başlamadı.

### 27 Kasım 2026 — İngilizce son staging kabulü

**Ana sayfa 1.0.5.** MacBook etkileşim ZIP’i `8c09797a3715bf404298495ad0e5919da6fdb314e4632b6c16e114b7046a5d56`. 26/26 görsel, üç işletme giriş tıklaması, iki ilk HTML imzası ve dört PNG geçti. TR geçti. EN tercih açma ve ret geçti. İki açık nokta EN ekonomi etiketi ile çerez panelini yeniden açma/kabul idi.

- Kurulu taxonomy sorgusu `Ekonomi &amp; OSB` döndürdü. EN sözlüğünün arama anahtarı artık HTML entity'yi bir kez çözüyor. Çıktı WordPress escaping'den geçiyor. TR etiketi ve veri kaydı değişmedi. İki odaklı yerel kontrol başarılı.
- Kurulu Complianz CSS'i mobilde mevcut yönetim düğmesini `display:none` ile gizliyor. JS, ret sonrasında `cmplz-show` ekliyor ve mevcut düğmenin tıklamasında paneli açıyor. Yalnız EN ana sayfada, mobilde ve panel redded/kapalı durumdayken mevcut düğme erişilebilir yapıldı. Complianz izin işleyicisi, çerez değerleri ve WordPress seçenekleri değiştirilmedi.
- Üç önizleme dosyası hash ve lint kontrolünden sonra staging'e uygulandı. Özel geri alma dizini `hmt-final-home.LuAII8JW` ve önceki dosya sırası, aday PHP, aday CSS, Banner aday PHP. Önceki ve yeni hash:
  - `plugins/hmt-zonguldak-home-refine/hmt-candidate.php` · `1a330fb211ca3de76f8bce0e730a939af8135da3fcbe7b8042b390638341ad86` → `b27ecb0189a3dc0089d31e5d30425eb2b468d5ccc3c4e3e72bb3536560b1d82f`
  - `plugins/hmt-zonguldak-home-refine/assets/hmth-home-preview.css` · `3ddb517361f91c8a01824369dfa051baf71d92b5f8671a448435de4103e45c76` → `3d152c957659f806755abb7fc3838d6219745982f8e13271840655692af7408b`
  - `plugins/hmt-central-banner/hmt-candidate.php` · `8e7adf9689e194d3221695879582215ad581942ba2c243f08f2d7a7395d1ce41` → `e96a7fcf016f7d1a48fcce8c75a1947ee90d24606ba1f4cc266be0b8fd43b056`
- Yeni tarayıcı kabulü bekliyor. Mevcut runner, `HMT_CANDIDATE_SCOPE=home HMT_HOME_WIDTH=390 HMT_HOME_INTERACTIONS=remaining` ile yalnız EN 390 px ekonomi etiketini ve gerçek kullanıcı çerez işlemlerini doğrular. Görsel yükleme ve giriş tıklamaları tekrarlanmaz.

**Diş Sağlığı EN.** cPanel özel dosyası `0600`, 395.433 bayt, SHA-256 `d3d0963a6c222b6e8f0a8ae2cb7e685eb6297d3561d7b9e72bcd9ce0b60871a9`. Onaylı EN baseline 395.290 bayt, SHA-256 `43721f361228150235040779d9e37bcb01bdb3fb8379ba89c8a0a8816f38416a`. Bayt aralıklarının geri birleştirilmesi tam baseline hash’ini üretti. 29 token farkı: iki komşu yapısal ekleme birlikte 213 baytlık LiteSpeed satır farkı, 26 sabit genişlikli alan ve 70 baytlık baseline cache son eki. Net fark 143 bayt. Alanlar 10 Directorist zaman damgası, 13 nonce, bir Complianz CSS zaman damgası ve iki banner sürümü. Nonce değerleri rapora alınmadı.

- EN kaynağa özel sabit offset, biçim ve tam normalize SHA-256 `139d23bb4d14b97746354d0801b079a222e40ee462e75b7f19e1d221e82cbd4c`. Normalize kopya yalnız hash karşılaştırmasında kullanılır. Renderer güncel giriş değerlerini kullanır. TR normalizasyonu, yetki ve bağımlılık kapıları korunur. Geçici ham yakalama mekanizması adaydan çıkarıldı.
- Gerçek ham gövdeyle staging PHP karşılaştırması **4/4**. Kaynak kabul edildi, slot dışı tek bayt, geçersiz nonce biçimi ve ek son satır reddedildi. Son sınıf SHA-256 `dd8491d28d4b744fc34625235e649255116ed4288c349c09ce2690ed4a2d62e9`. Son aday değiştirilirken alınan özel kopya `hmt-final-dent.KUQDjKyn`. Geçici yakalamayı yeniden etkinleştirmeden güvenli TR durumuna dönmek gerekirse daha önce doğrulanan `hmt-en-capture.xBfGWMg4/original.php` ve kabul edilmiş `dde1544e54825282cfa74a2db650e9e057167de16794c0adeebbc4ea6e448b96` kullanılır.
- Yeni gerçek Chromium isteği bekliyor. `HMT_CANDIDATE_SCOPE=dentistry-en` yalnız EN Diş Sağlığı 390 px'i ölçer. Yeniden ham yakalama yapılmaz. Ham HTML ve anahtar GitHub'da yok.

Restoranlar pilotu bu iki kabulü, 0.4.22 ve Bartın ise Zonguldak'ın tamamlanmasını bekliyor. Canlı ortam ve kalıcı SEO onayları değişmedi.

### 27 Kasım 2026 — Kesin EN kanıtı, ortak dil katmanı ve Restoranlar pilot başlangıcı

**Gerçek Chromium kabulü 2/2, 0 hata.** Kanıt ZIP SHA-256 `cb64778519f4fea3ddda0c32e73d63f73261d53d49e09ab8c17e455a203edf54`. İki ilk HTML SHA-256 sonucu ve dört PNG bütünlüğü doğrulandı. [Ana sayfa EN özeti](reference/hmt-handoff-20261127/field/mac-home-105/final-en-result.json) altı sektör çevirisi, tercihleri açma, ret, görünür yeniden açma ve kabulü belgeledi. [Diş Sağlığı EN özeti](reference/hmt-handoff-20261127/field/mac-dentistry-final/final-en-result.json) korumalı `dentistry` sonucunu, görünür H1, Tienne, canonical, hreflang ve robots kabulünü belgeledi. Bu koşular tekrarlanmadı. Arşivdeki Diş Sağlığı EN HTML'inde Complianz metinleri Türkçe, beş doğrulanmış footer bağlantısı eksikti.

**Ortak dil katmanı korumalı staging'e uygulandı.** Mevcut İngilizce çerez çevirisi ve yayımlanmış Polylang footer hedefleri, ana sayfaya özel aday kodundan çıkarılıp tek sınıfta toplandı. Korumalı adaptör sınıfı yalnız başarılı şablon/SEO sonucundan sonra çağırır. Diş Sağlığı kaynak hash'i öncesi ham gövdeye yazılmaz. TR çıktısı değişmiyor. EN mobil yeniden açma düğmesi Complianz'ın kendi durum sınıflarıyla çalışıyor. Ayarlar, çerez işleyicileri, diğer konu yolları ve kalıcı SEO bayrakları değişmedi.

Arşiv HTML'i üzerinde yedi yerel kontrol geçti. EN dört işlem etiketi ve yardımcı metinler, beş doğrulanmış link, H1/JSON-LD'nin bayt eşitliği, EN ana sayfada yinelenen link olmaması, TR'nin bayt eşitliği, yanlış dil kapsamının reddi ve ikinci uygulamada aynı çıktı doğrulandı. Üç sunucu PHP lint ve SHA-256 kontrolü başarılı.

**Geri alma.** Özel dizin `hmt-shared-lang.A0Z5xat8`. Önce korumalı adaptörü `original-1.php`, sonra ana sayfa adayını `original-2.php` üzerinden önceki hash'lerine döndürün. Son olarak yalnız bu kurulumun eklediği `province-language.php` dosyasını kaldırın. Diş Sağlığı hash sınıfı bu değişiklikte yer almıyor.

- `wp-content/mu-plugins/hmt-preview-private/province-language.php` · `absent` → `4cef7e9f8b52ae0ceca3fbdb71d0fc84f6f4679a0d393da6ae6c632d4a692e0f`
- `wp-content/mu-plugins/hmt-protected-preview.php` · `c31c514effb012b9f94b40216b7a111229a8afe7e3d1980c1f18d6662d5c5f7d` → `22a1e9d1076228c5a795341ca5dd72baf82e48568b266c2c1df1b704fe4c090b`
- `wp-content/plugins/hmt-zonguldak-home-refine/hmt-candidate.php` · `b27ecb0189a3dc0089d31e5d30425eb2b468d5ccc3c4e3e72bb3536560b1d82f` → `3f9caa209bac1c6bfa8a857e9c70f9a13e1c0a9fee3657d2998ee84c9519377a`

**Hedefli güncel kabul bekliyor.** `HMT_CANDIDATE_SCOPE=shared-language` mevcut aday komutuyla yalnız TR Diş Sağlığı 390 px, EN Diş Sağlığı 320/390/768/1440 px ve EN Ana Sayfa 320/768/1440 px ölçer. Diş Sağlığı EN 390 px'de yeni ortak çerez katmanının ret, yeniden açma ve kabul sırası tıklanır. Ana Sayfa EN 390 px'in geçen kabulü tekrarlanmaz.

**Restoranlar pilotu salt okunur başlangıç ölçümüne hazır.** Mevcut Core renderer'ın iki dildeki restoran rehberi, ilçe/lezzet filtreleri, vitrinleri, işletme kartları ve üyelik bileşeni pilot referansı. `HMT_BASELINE_SCOPE=restaurants` ile `baseline` yalnız iki tam Restoranlar staging URL'sini 390 px'de açar. Salt okunur GET, asset sınırları, redirect engeli, ayrı tarama kipi sınır testi geçti. Bu kipte geçici anahtar gönderilmez. Restoranlar gerçek Chromium kanıtı alınmadan içerik veya SEO güncellemesi yapılmadı. Tatil Planlayıcı, Hastaneler, canlı ortam, 0.4.22 kurulumu ve Bartın aktarımı kapsam dışında.

### 27 Kasım 2026 — Restoranlar pilotu ve TR Diş Sağlığı açık kaydı

**Ortak dil: 7/8.** EN ana sayfa 3/3, EN Diş Sağlığı 4/4 ve EN çerez etkileşimi geçti. TR Diş Sağlığı 390 px tek açık teknik kayıttır: `Protected candidate not rendered`. Bu hata önizleme durumunu gösterir, kendi başına hash uyuşmazlığının nedenini ispatlamaz. TR ve EN Diş Sağlığı kodları, önizleme yetkileri ve kalıcı SEO bayrakları bu turda değiştirilmedi. TR Diş Sağlığı diğer rehberlerin kabulünü engellemiyor. [Ölçüm özeti](reference/hmt-handoff-20261127/field/mac-shared-language/result.json).

**Restoranlar ilk kanıtı, iki dil ve iki HTML katmanı.** Kanıt ZIP SHA-256 `912f52b2a0e507231898293da8c9c918fa0e0e81757eeeb376f0a2a6e633c9d7`. Arşivde sonuçla eşleşen 9 ilk HTML ve 18 sağlam PNG var. Her iki dilde 17 filtre ve 6 vitrin kartı mevcut. TR’de 20 tekil işletme. EN'de ilk HTML ve DOM’da 0 işletme. Ham ölçümde TR tasarımının `.hmtcb-card` vitrinleri sayılmadı, EN boş liste geçebildi. Ölçüm aracı iki vitrin türünü tanıyor, boş ve yinelenen listeyi ve ilk HTML/DOM kart kimliği farkını işaretliyor. [Özgün başlangıç özeti](reference/hmt-handoff-20261127/field/mac-restaurants/baseline-result.json).

**Kök neden ve staging çözümü.** 1.3.2 Directorist Konu Rehberi Köprüsü, kayıtları şehir/konu taksonomisi ve yayın durumu ile seçiyor, Polylang ise EN isteğinde EN işletme arıyor. Aynı filtreyle gerçek staging katalog sorguları TR 20, EN 0, ortak 20 döndürdü. Mevcut köprü, yalnız kesin staging EN Zonguldak Restoranlar rotasında, karşılıklı Polylang sayfa eşlemi doğrulandığında ve taslak önizlemesi olmadığında yayımlanmış TR kaynak kataloğunu kullanır. Arayüz EN kalır. Yeni işletme oluşturulmadı. Yayın durumu, kategori, il sınırları, mevcut kart renderer'ı ve diğer rotalar korunur. [Seçici yama](reference/hmt-handoff-20261127/restaurants/pilot.patch).

**Doğrulama ve geri alma.** Altı hedefli yerel PHP kontrolü ve JS sözdizimi geçti. Staging PHP lint ve yeni hash doğrulandı. Gerçek WordPress katalog sorgusu 20 yayımlanmış kayıt ve mevcut renderer 20 tekil EN kartı, İngilizce sonuç sayısı ve boş liste mesajının kalktığını doğruladı. Gerçek Chromium 390 px EN koşusu bekliyor. Yalnız EN için `HMT_BASELINE_SCOPE=restaurants HMT_RESTAURANT_TARGET=en` kullanılır. Yedek web kökü dışında `hmt-restaurants-pilot.4zI7H41Z/original.php`. Geri almada eski SHA-256 `7a2548ab836ba8864caadc0fe278652c6c652bb0b3ac391bbb551c400d2bd856` doğrulanır ve sadece köprü dosyası yerine konur. Kurulu pilot SHA-256 `66fc0b865bdab07d6279fc1401d76034659135edd31f77826decb7a69aa03b94`.

**Sonraki rehberler için doğrulama modeli.** Bu pilot HTTP gövdesinin tamamına hash kilidi eklemez. Dağıtımda paylaşılan PHP modülünün kaynak SHA-256 değeri ve staging kimliği kontrol edilir. Çalışma zamanında sabit şehir/konu, doğrulanmış dil eşlemi ve yayımlanmış veri sorgusu sınırları uygulanır. HTML kabulünde değişken nonce ve önbellek son eklerinden bağımsız DOM kuralları ölçülür. Korunan Diş Sağlığı mekanizması olduğu gibi kalır. Sonraki rehberlere aynı model ancak kaynak eşlemleri doğrulanınca genişletilir. Canlı site değişmedi.

### 27 Kasım 2026 — Restoranlar katalog karşılaştırması, odaklı kabul ve kaynak sözleşmesi

**Restoranlar gerçek staging PHP karşılaştırması.** EN renderer ve mevcut Directorist köprüsü 20 kimlik, 17 filtre ve 6 vitrin öğesi üretti. Sıralı kimlik dizisi SHA-256 `516d2561dd0343a858efce7a16aec1a9c0c8a44fb991ec64326c04b800b52808` hem EN renderer hem mevcut TR ilk HTML/DOM kanıtında aynı. EN çıktısında 15 temel ve 5 gelişmiş kart, gelişmiş kartlarda 5 detay bağlantısı, iki yayıncı destekli tanıtım etiketi var. TR arşivinde gelişmiş kartların detay bağlantıları görünmüyordu. Bunlar [TR referansı](reference/hmt-handoff-20261127/field/restaurants-tr-reference.json) ile karşılaştırma sonuçlarıdır. Yeni gerçek EN 390 px Chromium ölçümü yapılmadı.

**Arşivdeki SEO ve tasarım kontrolleri.** İki dilde canonical, karşılıklı hreflang, staging noindex/nofollow ve Tienne 400/700 mevcut. İki dilde H1 yalnız `Zonguldak` ve görünmüyor, OG başlığı çift, sayfa şemasının bir sahibi şehir köküne işaret ediyor. EN açıklaması şehir geneline ait; TR OG görseli `Unknown-1.jpeg`. Standart EN ve Tasarım Merkezi TR, ortak filtre ve liste işlevleri üzerinden çalışsa da farklı editoryal bölüm düzenleri kullanıyor. Bu gözlemler önceki HTML/DOM kanıtına aittir. Gerçek son EN ölçümü sektör katmanını, vitrinleri, filtre tıklamalarını, mobil düzeni ve SEO sinyallerini ayrı doğrulayacak. Gövde hash'i eklenmedi.

**Hedefli komut.** Güncel `field.mjs` ile `HMT_BASELINE_SCOPE=restaurants HMT_RESTAURANT_TARGET=en` yalnız EN 390 px baseline çalıştırır. Bir ilçe ve bir lezzet filtresinin beklenen kartları göstermesi ve iki sıfırlama, TR kimlikleri ve sırası, filtre dizilimi, iki kart sınıfı ve yayıncı destekli tanıtımlar denetlenir. Düzen veya SEO farkları `needs-review` olarak görünür. Önceki TR/EN başarıları tekrarlanmadı.

**TR Diş Sağlığı.** Açık. `HMT_DIAG_TARGET=dentistry-tr` ile bir sonraki yetkili koşuda upstream ve tarayıcı `preview-state` ile `trace`, upstream gövde SHA-256 ve sunucu gönderiyorsa ham PHP ve sınıf SHA-256 değerleri, kabul assert'inden önce `preview-observation.json` içine yazılır. Sunucu hash'i yoksa `null` kaydedilir. Gövde hash'i ham PHP hash'i yerine geçirilmez. Anahtar, ham belge ve özel yol yeni gözlem dosyasına girmez. Eski sınıf geri yüklenmedi, güvenlik ve EN davranışı değişmedi. İki odaklı yerel kontrol başarılı.

**Merkezî öneri.** [Sürüm 1 sözleşme taslağı](reference/hmt-handoff-20261127/source-verification-v1.md) dağıtım kaynağı, yetkili rota/veri kapsamı, dönüşüm öncesi sahiplik ve DOM kabulünü ayrı tanımlar. Güvenlik eşdeğerliği ve geniş uygulama ayrıca onay gerektirir. Bu turda staging dosyalarına yazılmadı ve yeni rehberlere geçilmedi. Restoranlar kabulü sonrası sıradaki rehber Konaklama; 0.4.22, Bartın ve canlı site bekliyor.

### 28 Kasım 2026 — İşitme Cihazları ve Restoranlar EN çalışma zamanı

Her iki devir metni incelendi. GitHub başlangıç dalı `dev/hmt-central-registry`, referans `cb1d107`. Uzak çalışma ağacında OpenCode'un Mac commit'i `760f931` yok. Saklı çalışma ağacı korunarak doğrudan staging'de doğrulanan kaynaklar kullanıldı. Staging `home/siteurl`, `wpjm_` ve gerçek kök doğrulandı. HMT eklenti ve MU kapsamı taramasında her iki hedef sınıfın birer tanımı var. Staging error_log son 400 satırında ilgili fatal/warning eşleşmesi 0. Ölçülen PHP **8.3.37 CLI**. Web SAPI, PHP ve OPcache değerleri bu oturumda ölçülmedi.

**İşitme Cihazları EN yerleşim kök nedeni.** `source_path()` okunabilir `first-render.en.json` dosyasına gitti. `load_layout()` satır 184'te, `{{page:sign-in-2}}` çözülmeden kaldığı için yerleşimi reddetti. `sign-in-2` yayımlanmış, parolasız WordPress sayfası 1934. Polylang EN eşi yok. JSON'un yalnız `after/0/html` alanındaki tek belirteç, daha önce onaylanmış aynı staging girişine işaret eden `{{site}}sign-in-2/` olarak değiştirildi. Yetki ve JSON kapıları korunuyor. Gerçek WordPress PHP kuru koşusunda renderer çalıştı, üç kartın kimliği korundu, giriş bağlantısı bulundu.

**İki EN rehberin katalog kök nedeni.** Tam WordPress rota ve içerik hook zinciriyle, gerçek EN Polylang bağlamı kurulduğunda İşitme Cihazları ve Restoranlar sırasıyla 0/0 kart verdi. Her iki rehberde `the_content` 9998'de 3/20 kart ve uygun `allowed_context` vardı, 10000'de boş mesaj ve 0 kart görüldü. Köprü `catalog_source_language` için TR seçmişti ama sorgu kurulmadan önce `get_term_by()` çağrıları aktif EN dili altında şehir ve kategori terimlerini bulamadı. Açık TR terim sorgusu Zonguldak `301728`, İşitme Cihazları `301473`, Restoranlar `301353` döndürdü. CLI'da EN rota/aktif dil kurulmadan yapılan iki köprü karşılaştırmasında aday ve baseline 20/20 aynı sıralı kartı üretmişti. Bu karşılaştırma HTTP regresyon kanıtı sayılamaz. İlk başarısız gerçek rota koşulu taksonomi çözümlemesidir. Web OPcache farkına ilişkin çıkarım yapılmadı.

**Uygulama ve kabul.** Mevcut köprü yalnız doğrulanmış pilot kaynak dili bulunduğunda şehir ve kategori terimlerini aynı dilde arıyor. Her terim tekil olmalı. Diğer rotaların mevcut `get_term_by()` yolu değişmedi. Yalnız yayımlanmış veriler, mevcut yayın kuralları ve işletme kimlikleri korundu. PHP lint ve dört tam WordPress rota/Polylang/içerik zinciri kontrolü geçti. Bunlar CLI'da simüle edilmiş istek bağlamlarıdır.

| Staging CLI kapsamı | Kart | Directorist kimlikleri | Özel renderer |
| --- | ---: | --- | --- |
| İşitme Cihazları TR | 3 | 9214, 9215, 9216 | Var |
| İşitme Cihazları EN | 3 | 9214, 9215, 9216 | Var |
| Restoranlar TR | 20 | 9153–9171 ve 9189 | Kapsam dışı |
| Restoranlar EN | 20 | 9153–9171 ve 9189 | Kapsam dışı |

Sıralı DOM kart kimliği imzaları TR/EN eşleşti. İşitme Cihazları `aac7137c85092621e92b025fb8f994b3246f807eb26af07849f63ad404136ccc`, Restoranlar `516d2561dd0343a858efce7a16aec1a9c0c8a44fb991ec64326c04b800b52808`. TR İşitme Cihazları JSON SHA-256 `a7f312894b967ffb477ca35d81fb99a94c3f1fa5bb1d6f84ae60ec0acd47c30e`, kurulu ortak renderer SHA-256 `eb3e5815fc2c1a0d502466b53fb1df4c851a5f027d9e099329a394e587f64997`. Ortak renderer ve TR veri dosyaları değiştirilmedi.

| Yalnız staging'de değişen dosya | Önceki SHA-256 | Son SHA-256 | Özel geri alma yolu |
| --- | --- | --- | --- |
| `hmt-hearing-aids-zonguldak/first-render.en.json` | `76b4ff2242c5310588f1b42b48db101290d9db0f845b21d7fe3abe85154c9f0e` | `92e5e4bf8b0029bc75ffa09de0637ee177d56fade851d21ba0f67881c87c7f30` | `hmt-hearing-en.wl7g87R4/original.json` |
| `hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php` | `a4ad8ee24c8b10499514dfde57ebbcfc32438d2041bd49a588a1664ed5e140a9` | `9d8141f8c693aabd1f55733bbc56ac0096316c89ab13b18476a6be38336f1200` | `hmt-catalog-terms.8qqkL6z2/original.php` |

Geri alma her hedef için mevcut ve yedek hash'leri doğrulanıp kendi dosyası atomik olarak yerine konularak yapılır. Güncel kurulu sürüm düzeltme sonrası sürümdür. Önceki OpenCode yedeği korundu. Web kökünde geçici teşhis endpoint'i veya yeni geçici dosya kalmadı. Yeniden üretilebilir seçili [düzeltme ve test kaynakları](reference/hmt-handoff-20261127/runtime-20261128/) kaydedildi. Geliştirme dalında Actions iş akışı veya cPanel otomatik yayın manifesti bulunmadı. Staging WordPress kökü Git checkout değil.

**Açık kabul.** Bu oturumda yetkili cPanel CLI çalıştı. Ayrı staging HTTP/Chromium oturumu kurulamadı. Yeni HTTP 200/MISS, web SAPI/OPcache, mobil/masaüstü görsel, filtre tıklaması, tasarım ve FOUC kabulü ölçülmedi. Sonraki doğrulama yalnız İşitme Cihazları TR/EN ve Restoranlar EN. Çalışan TR ve EN Diş Sağlığı sistemleri, korunan modüller, 0.4.22, Bartın ve canlı siteye dokunulmadı. Genel önbellek işlemi, servis yeniden başlatma veya veritabanı yazması yapılmadı.

#### 28 Kasım 2026 — Kurulu kaynak arşivi ve ek regresyon

Kurulu Directorist köprüsü, İşitme Cihazları EN yerleşim JSON'u ve ortak sağlık renderer'ı salt okunur cPanel görüntüleme yoluyla bayt tamlığı korunarak alındı. Üç dosya staging SHA-256 değerleriyle eşleşti. GitHub'da üç tam dosya ve [SHA-256 manifesti](reference/hmt-handoff-20261127/runtime-20261128/installed/SHA256SUMS) var. Bunlar kurulu sürümün kaydıdır. Yeni bir aday, yeni paket veya sunucu konfigürasyonu uygulanmadı.

Köprünün doğrulanmış önceki sürümü ve güncel sürümü ayrı salt okunur PHP süreçlerinde tam WordPress rota/Polylang/içerik zinciriyle karşılaştırıldı. Kayıt sırası ve normalize edilmiş rehber metni **4/4 aynı**. Önceki kabulde geçen İşitme Cihazları ve Restoranlar CLI koşuları tekrarlanmadı.

| Kapsam | Kart sayısı | Eşleşen normalleştirilmiş rehber ve kart dizisi SHA-256 |
| --- | ---: | --- |
| Medikal TR | 6 | `b45e817dd130de3dff327cc45c417821d528f9cd5eea2f43331838fb16f55154` |
| Optikler TR | 3 | `f91df4de7f002b197f98fef9a96fad564e7e02e479031e1ce9c82191f61cdbee` |
| Diş Sağlığı TR | 3 | `a1ae378162036366c96ce99caaa611e721a223ce832a9e9d5c8eca78db753d31` |
| Diş Sağlığı EN kamuya açık rota | 0 | `ec758ed885abf6735c91d379a49bc46636867071aaa229ace9c815857d18a9f1` |

Diş Sağlığı EN korumalı sınıfı `dd8491d28d4b744fc34625235e649255116ed4288c349c09ce2690ed4a2d62e9` değerinde. Kamuya açık EN'deki mevcut 0 kart davranışı bu köprü pilotuyla değişmedi. Bu değer korumalı önizleme sonucu değildir. TR Diş Sağlığı korumalı önizleme açık kaydı devam ediyor.

**Gerçek HTTP ve Chromium kabulü açık.** Bağlı tarayıcıda staging sayfa erişimine ilişkin önceki güvenlik reddi sürüyor ve çalışma ortamının dış ağ listesi staging alan adını içermiyor. cPanel dosya/CLI erişimi web oturumu yerine kullanılmadı. Bu turda İşitme Cihazları TR/EN 320, 390, 768, 1440 px ile Restoranlar EN 390 px için yeni Chromium ölçümü **0/9**. HTTPS yanıtı, tarayıcı DOM'u, filtre tıklamaları, ilk boyama, Tienne, motif ve banner görsel kabulü açık. Sıradaki iş izinli staging tarayıcı oturumuyla bu dokuz ölçümü tamamlamaktır. Korunan sistemler, WordPress seçenekleri, staging ve canlı dosyalar bu turda değiştirilmedi.


### 28 Kasım 2026 — Alan adı sahibi izniyle Chrome erişim denemesi

Alan adı sahibi, bağlı Chrome için `hellomyturkiye.com` düzeyinde okuma ve inceleme izni verdi. Uygulama ve yazma kapsamı `/hmt-test/` olarak kaldı. Resmî bağlı Chrome üzerinden yalnız İşitme Cihazları EN staging rotası yeniden açılmaya çalışıldı. Otomatik güvenlik incelemesi ağ isteğinden önce erişimi reddetti. Bildirilen gerekçe, origin düzeyindeki iznin staging sınırını aşarak aynı origin üzerindeki canlı alanı da kapsayabilmesiydi. HTTP yanıtı alınmadı. Alternatif araçla erişim denenmedi.

| Kabul | Tamamlanan | Durum |
| --- | ---: | --- |
| İşitme Cihazları TR/EN ve Restoranlar TR/EN önbelleksiz HTTP | 0/4 | Erişim engeli |
| İşitme Cihazları TR ve EN Chromium (320, 390, 768, 1440 px) | 0/8 | Erişim engeli |
| Restoranlar EN Chromium (390 px) | 0/1 | Erişim engeli |

Kullanıcının kendi Chrome oturumunda İşitme Cihazları EN ve Restoranlar EN sayfalarını açabildiği bildirildi. Bu gözlem, önbelleksiz HTTP veya otomatik DOM kabulü olarak sayılmadı. Önceki sekiz CLI sonucu ve üç SHA-256 doğrulamalı kaynak dosyası `75c9b2f` referansında geçerliliğini koruyor. Bu erişim denemesi WordPress veya hosting değişikliği, dağıtım ya da yeni saha kanıtı üretmedi. Dokuz gerçek Chromium ölçümü tamamlanana kadar pilot kabulü açık.

### 28 Kasım 2026 — Bağımsız staging adresi hazırlığı

Hosting, `staging.hellomyturkiye.com` alt alan adını mevcut `/public_html/hmt-test` köküne bağladığını bildirdi. SSL bekleniyor. WordPress seçenekleri, yönlendirme, önbellek ve hosting ayarlarında değişiklik yapılmadı.

[Adres envanteri ve geçiş/geri dönüş kılavuzu](reference/hmt-handoff-20261127/staging-address/README.md) kaydedildi. Eklenti arşivi SHA-256 ile doğrulandı. Core, Registry sağlık renderer’ı ve Directorist köprüsü için hash kontrollü yerel kapsam yaması hazırlandı. PHP 8.3 WASM hedefli kontrolleri 26/26 geçti. Yeni staging origin’i ve dokuz Chromium ölçümü için mevcut saha aracına yerel yama hazırlandı. Çevrimdışı kapsam testi 13/13 geçti. Üç aday dosya hash’i yerelde yama uygulanarak yeniden üretildi. Altı güncel dal dosyasının ve üç kurulu pilot dosyasının seçili incelemesi kayda geçti. Etkin eklentilerin tamamı ve özel hosting yapılandırması bu turda sunucudan yeniden okunmadı.

**Geçiş NO-GO.** SSL ve yeni origin doğrulaması, etkin ortam bağımlılıkları ve korunan modül uyumu kapanmadan home/siteurl değişmeyecek. Resmî kabul HTTP 0/4 ve Chromium 0/9. Önceki sekiz CLI kanıtı korunuyor.

### 28 Kasım 2026 — Korunan sistemler ve PHP CLI ön kontrolü

Açık cPanel Terminal sekmesi görüldü. Otomatik güvenlik incelemesi staging ile sınırlandırılamayan cPanel origin erişimini reddetti. Etkin eklenti listesi, kurulu kaynak hash’leri ve veritabanı bu oturumda yeniden okunamadı. Sunucuda komut veya yazma çalışmadı.

[Korunan sistemler ve WP-CLI’siz geçiş eki](reference/hmt-handoff-20261127/staging-address/PROTECTED-SYSTEMS.md) doğrulanmış arşivden Harita, Asistan, Seyahat Merkezi, Banner ve sahiplenme kaynaklarını inceler. Core adres tespitini kullanan yerel uyumluluk yaması, kaynak/aday hash’leri ve WordPress’i yüklemeyen salt okunur PHP CLI ön kontrolü kaydedildi. 29 yeni PHP fixture kontrolü başarılı. 12 değiştirilmiş aday kaynak hash’i yerelde yeniden üretildi. Önceki başarılı kontroller tekrarlanmadı.

**Geçiş NO-GO.** Etkin kaynaklar ve SSL bekliyor. Önceki HTTP/Chromium durumları değişmedi. Staging veya canlı sunucuya değişiklik uygulanmadı.

### 28 Kasım 2026 — Bağımsız staging HTTPS ön kontrolü

**Geçiş kararı: NO-GO.** Güzel Hosting SSL kurulumunun tamamlandığını bildirdi. Yeni staging köküne yönlendirme takip edilmeden yapılan HTTPS HEAD isteği HTTP/2 301 ve `X-Redirect-By: WordPress` döndürdü. Hedef `https://hellomyturkiye.com/hmt-test/`; hedefe istek gönderilmedi. İlk yanıtta `X-Robots-Tag` gözlenmedi. Noindex ve vhost belge kökü henüz doğrulanmadı. İstemcinin TLS doğrulaması başarılıydı, ancak görülen zincir çalışma ortamının OpenAI HTTPS aracısına aitti. Güzel Hosting'in sunduğu sertifika zinciri bağımsız olarak doğrulanmadı.

[Geçiş kılavuzu](reference/hmt-handoff-20261127/staging-address/README.md) ve [korunan sistemler eki](reference/hmt-handoff-20261127/staging-address/PROTECTED-SYSTEMS.md) okundu. İlk yamanın sağlık renderer’ı ve Directorist köprüsü için beklediği kaynak hash’leri `75c9b2f` kurulu kaynak arşiviyle eşleşiyor. Core için iki ön kontrol manifesti aynı kaynak hash’ini bekliyor. Bu karşılaştırma güncel sunucu ölçümü değildir. Önceki otomatik güvenlik reddi cPanel origin’ini staging diziniyle sınırlandıramadığı için geçerliliğini koruyor. Aynı terminal denemesi tekrarlanmadı. Etkin staging DB kimliği, ham ve etkin URL seçenekleri, kurulu dosya hash’leri ve Harita, Asistan, Seyahat Merkezi, Banner ve işletme sahiplenme sistemlerinin çalışma zamanı uyumu hâlâ doğrulanmayı bekliyor. Mevcut salt okunur PHP CLI ön kontrolü WP-CLI gerektirmiyor.

Sunucu değişikliği, yedekleme ve yama uygulaması yapılmadı. Geçiş sonrası pilot kabulü HTTP **0/4**, Chromium **0/9**. Önceki başarılı kontroller tekrarlanmadı. Devam koşulu staging’e özel yetkili sunucu oturumu, gerçek TLS zinciri ve vhost/noindex teyididir.

### 28 Kasım 2026 TSİ — Bağımsız staging Chromium kabulü

Kullanıcının kurulum kaydı `applied`, kaynak 36/36, aday 30/30, staging DB `hellomyt_hmttest`, önceki HEAD 8/8 HTTP 200. Bu değerler tekrar ölçülmedi. Bağlı Chrome yeni HTTPS origin’ini açtı. **9/9 görünüm ölçüldü, pilot kabulü 0/9.**

| Hedef | Gerçek viewport | Tarayıcının açtığı belge | İşletme kataloğu ve filtre | Banner |
| --- | --- | --- | --- | --- |
| [İşitme Cihazları TR](https://staging.hellomyturkiye.com/sehirler/zonguldak/?hmt_konu=hearing_aids) | 320, 390, 768, 1440 | `lang=tr-TR`, İşitme Cihazları 1.0.1 CSS mevcut | `#hmtfood-list` yok, 0 katalog kartı, 0 filtre | Üst 3 ve alt 3 kart |
| [İşitme Cihazları EN](https://staging.hellomyturkiye.com/en/cities/zonguldak/?hmt_konu=hearing_aids) | 320, 390, 768, 1440 | EN URL korunuyor, `lang=tr`, “İşitme Cihazları” başlığı, 1.0.1 CSS yok | `#hmtfood-list` yok, 0 katalog kartı, 0 filtre | Üst ve alt vitrin yok |
| [Restoranlar EN](https://staging.hellomyturkiye.com/en/cities/zonguldak/?hmt_konu=restaurants) | 390 | EN URL korunuyor, `lang=tr`, “Restoranlar” başlığı | `#hmtfood-list` yok, 0 katalog kartı, 0 filtre. TR arşiv referansı 20 kart ve 17 filtre | Üst ve alt vitrin yok |

Beklenen işitme kataloğu kimlikleri 9214–9216 ve restoran kimlikleri 9153–9171, 9189. Katalog eksikliği sıralama, filtre tıklaması ve temel/gelişmiş kart hakları kabulünü engelliyor. TR işitme üst vitrini A Plus, Herkül, Ramses sırasıyla üç detay bağlantısı gösterdi. A Plus detayından `?listing_id=9214` başvurusu açıldı, doğru işletme adı ve oturum şartı görüldü. Vitrin kartlarındaki diğer sahiplenme bağlantıları `listing_id` olmadan genel başvuruya gidiyor.

Dokuz görünümün yükleme sonrası DOM’unda yatay taşma saptanmadı. Hesaplanan yazı ailesi `Tienne, Georgia, serif`, stil bağlantısı 400/700 istiyor. Gerçek font yüzü yüklemesi açık. Genel motif sınıfı işitme görünümlerinde 5, restoran EN’de 4. Özel `.hmt-hear-art` işareti 0 ve mevcut sayfa H1’i görsel olarak gizli. Ham ilk HTML, ilk boyama/FOUC ve önbelleksiz GET statüsü bu bağlı Chrome gözleminde ölçülmedi.

**Noindex.** Dokuz pilot görünümde meta robots `nofollow, noindex` görüldü. Staging ana sayfa, giriş, genel sahiplenme ve örnek işletme detayında da aynı meta var. Kullanıcının HEAD çıktısında `X-Robots-Tag` ana sayfada var, alt sayfalarda görünmüyor. HTTP başlığı kapsamı açık.

**Ortak sistemler.** Ana sayfadaki SVG’de 81 yol öğesi var. İl hedefleri ve Harita entegrasyonunun tamamı açık. Asistan düğmesi diyalogu açtı, mesaj gönderilmedi ve Worker/REST çalışması ölçülmedi. Seyahat Merkezi’nin yönetim ve özel önizleme kabulü açık. Staging `/kontrol-paneli/` oturumsuz Chrome’da staging `/sign-in-2/` sayfasına ulaştı. Ana sayfadaki “İşletme Girişi” bağlantısı `https://hellomyturkiye.com/hmt-test/iletisim`, sahiplenme tanıtımındaki giriş bağlantısı `/hmt-test/sign-in-2/`. İki eski hedef açılmadı. Diş Sağlığı korumalı önizlemesi etkinleştirilmedi, yeni TR/EN hash kanıtı bekliyor. WordPress, kod ve önbellekte değişiklik yapılmadı.

### 28 Kasım 2026 TSİ — V2 onarım adayı ve kurulum öncesi durum

Kullanıcı staging onarımını açıkça onayladı. V2 sürüm 1’in sekiz kaynak hash’i geçiş öncesi `055f7577…f9629` arşiviyle eşleşti. Core aday sınıfı `73080ad7…b2c0` olarak yeniden üretildi. Bu değerler güncel sunucu dosyası ölçümü değildir. Orijinal V2’nin negatif 466 koşulu Core sınıfı veya metodu yokken affiliate bloğunu açıyordu. İki Zonguldak affiliate yolunda bu durum kapalıya alındı. Registry Design mobil çerez CSS’i ve Bartın’a özel koşullar içeriyor. Sekizinci kaynak olarak gözlenir ve ilk katalog yamasına dahil edilmez. Korunan Tatil Planlayıcı/Hastaneler konularının ortak katalog, reklam ve affiliate dallarındaki mevcut davranışı korunur.

Güncellenen 7 dosyalık aday referans arşivinde `git apply --check` ve PHP 8.3 CLI lint 7/7 geçti. Boş dize, eski staging, canlı DB, yanlış host, eksik Core/sınıf metodu ve korunan konu dalları 8/8 sentetik kontrolden geçti. Özel yedek → atomik kurulum → geri dönüş dosya akışı örnek ortamda başarıyla simüle edildi. Paket hash’i `35b8ebe54aa554ad940acf3759eae02b8282acd4e3b2a907a071e0aff7167a4d`.

cPanel Dosya Yöneticisi staging fiziksel dizinini gösterdi. Bu oturum sunucuda SHA-256 ve PHP CLI çalıştıran bir bağlantı sağlamıyor. Staging’e özel yetkili komut oturumu veya kullanıcının `repair.sh prepare` çıktısı bekleniyor. Sunucu değişmedi. Gerçek aday kabulü henüz yok, önceki Chromium kabulü 0/9.

Referans envanteri, 6984 / 6985 kökleri ve 15 ana konu + 7 sağlık alt konusu üzerinden 46 TR/EN görünüm. Tatil Planlayıcı uygulama kapsamı dışındadır. `hospitals` ayrıca korunan sağlık kaynağıdır. Diş Sağlığı’nın kamuya açık görünümü ile hash korumalı önizleme kabulü ayrı tutulur. İşitme EN, Restoranlar EN ve dört TR gövde hash’i gerçek yeni adayda ölçülecek. 81 il yayılımına başlanmadı.

### 28 Kasım 2026 TSİ — V2 sonrası Zonguldak kabulü

V2 kurulumu, 9 kaynak ve 7 aday SHA-256 ile PHP lint kullanıcının cPanel çıktısıyla doğrulandı. Kurulum tekrarlanmadı. V2 geri alma yedeği `/home/hellomyt/hmt-v2-repair.YzIof17j`. Bu oturum staging dosyalarına, ayarlarına ve DB’ye yazmadı. Tatil Planlayıcı ve Hastaneler test kapsamı dışındaydı. Canlıya istek gönderilmedi.

**İlk HTML:** Kapsamdaki 44/44 rota HTTP 200 ve hem LiteSpeed hem dış önbellekte MISS. 44/44 doğru sayfa kimliği (TR 6984, EN 6985), ilk belge dili ve HTML noindex. Alt rotalarda HTTP `X-Robots-Tag` görülmedi. Ham gövde cPanel referansındaki aynı yöntemle ölçüldü: PHP DOMDocument + `#hmtip-topic-guide` textContent + boşluk normalizasyonu.

| Rehber | TR kartları ve `listing_id` | TR normalize SHA-256 | EN kart/bağlantı |
| --- | --- | --- | --- |
| İşitme Cihazları | 3, 9214–9216 | `fa94ca098628ebeadab7123de8522ee2df4062e23edd7cf05fe403c1381963ed` · eşleşti | 3, aynı ZNG-062–064 sırası. Sahiplenmede `listing_id` yok. Özel ilk HTML düzeni ve CSS yok. |
| Medikal | 6, 9193–9198 | `0156afb306a7abe121c21856fd8c01d325dfd0a6377591473d67d9b8d964221f` · eşleşti | 0 |
| Optikler | 3, 9211–9213 | `cfb97df076cf4a6b5d70cfdc90770f727211736870dc9655f9265ab3664c3fa4` · eşleşti | 0 |
| Diş Sağlığı | 3, 9205–9207 | `0b7c0721db586db52579cabd5d29bdcf7f9017efa92885f9f5090185e65eec7e` · eşleşti | 0 kamuya açık kart. Korumalı önizleme kullanılmadı. |
| Restoranlar | 20, 9153–9171 ve 9189 | Kabul referansında hash bulunmuyor | 20, TR ile aynı kart sırası ve 17 filtre. Sahiplenmede `listing_id` yok. |

Restoran sırası 9153, 9166, 9156, 9154, 9155, 9157–9165, 9189, 9167–9171. TR sağlık kataloglarında hesaplanan kart sırası da beklenenle aynı. TR dört sağlık rehberinde rehber metin hash’i geçmiş olsa da her birinde 10 eski staging bağlantısı görüldü. TR Etkinlik, Ulaşım ve Eğitim de eski staging bağlantıları içeriyor.

**Gerçek Chrome:** 19 farklı rota/genişlik ölçümü, 13 farklı URL. İşitme TR/EN 320, 390, 768, 1440 px. Restoran TR/EN, Medikal/Optikler/Diş Sağlığı TR, iki ana sayfa ve kurtarılan dört konu ölçümü 390 px. Kalan geniş matris çağrısı zaman aşımına uğradı. Alınan 19 ölçümde yatay taşma görülmedi. Merkez filtresi ve sıfırlama İşitme TR/EN 3→1→3, Restoranlar TR/EN 20→5→20. İşitme EN dört genişlikte ve Restoranlar EN 390 px Chrome DOM `lang=tr`, bağımsız ham HTTP ise `en-US`. Tarayıcıda dil farkının üreticisi henüz kanıtlanmadı. Tienne 400/700 stil isteği ve hesaplanan aile görüldü. Font dosyası, ilk boyama ve tam görsel kabul açık.

**Kalan kaynak zinciri:** TR katalog üretimi ve 4/4 metin hash’i önceki kaybın V2 ile giderildiğini gösteriyor. EN pilotlarında sahiplenme eklentisinin 10001 filtresi `listing_index()` kullanıyor. Geçiş adayı kaynakta bu sorgu açık TR dil/terim bağlamı kurmuyor. EN ilk HTML’de kartlar eski genel iletişim bağlantısında kalıyor. [Tek dosyalık aday](reference/hmt-handoff-20261127/staging-address/staging-en-pilot-claim.patch) yalnız doğrulanmış 6985 İşitme/Restoran rotalarında yayımlanmış TR kataloğunu mevcut dil/terim sözleşmesiyle seçer. Yönetici onayı, haklar ve TR dalı korunur. Kaynak `7a8cda7a7efd86bffd04a8b1d2d8539b20fce3c5d56dbdd1e1c1bf8cea51e53a`, aday `c3d31bde39c1b1d10e1b7b7d1c785cd2fdd2576b8d814751faab564e40d735c5`. Arşivde yama kontrolü ve PHP 8.3 fixture 7/7. Güncel sunucu hash’i, web çalışma zamanı ve adayın gerçek kabulü açık. Geri alma yalnız bu dosyanın ileride alınacak doğrulanmış özel kopyasıdır.

EN ana sayfa ve konuların vitrini ilk HTML’de yok. Arşivdeki etkin ana sayfa ve banner girişleri TR #6984 ile sınırlı. Onaylı 1.0.5 EN davranışı korumalı aday dosyalarında kaydedilmiş. Ana sayfa/banner girişleri ile aday dosyalarının güncel sunucu hash’leri, ayrıca İşitme EN `first-render.en.json` ve Registry sağlık renderer’ının aktif kaynak koşulları doğrulanmadan terfi yapılmadı. Sağlık ailesi topluca etkinleştirilmedi. 46’lı envanter tamamlanmadı ve 81 il yayılımı başlamadı.

### 28 Kasım 2026 TSİ — EN sahiplenme pilotu kurulum hazırlığı

Kullanıcı cPanel’de kurulu sahiplenme kaynağının beklenen SHA-256 `7a8cda7a7efd86bffd04a8b1d2d8539b20fce3c5d56dbdd1e1c1bf8cea51e53a` ile eşleştiğini doğruladı. [Staging kurulum betiği](reference/hmt-handoff-20261127/staging-address/HMT-EN-Pilot-Sahiplenme.sh) mevcut V2 ön kontrolü ile yalnız staging DB/URL/önek ve etkin eklentileri doğrular. Tek dosyayı özel dizine yedekler. Yama ve aday SHA-256, PHP 8.3 lint ve atomik kurulum sonrası, iki EN rotanın LiteSpeed MISS HTTP çıktısında 3/20 sahiplenme bağlantısını ID ve sıra bazında kontrol eder. Ölçüm başarısızsa özgün dosyayı geri koyar. Kurulum ve iki geri dönüş yolu örnek dosyalarla simüle edildi. Sunucu komutu ve iki gerçek HTTP sonucu bekleniyor. Bu tur WordPress’e yazılmadı.

Kalan kaynak incelemesi: TR sağlık rehberlerindeki eski bağlantıların kaynağı mevcut `first-render.json` dosyalarıdır. Ulaşım'daki `#hmtip-services` bağlantısı `hmt-zonguldak-ulasim-rehberi/content.json` içinde bulundu. İşitme EN yerleşiminde `iletisim` ve `listeleme-ekle` token’ları karşılıklı Polylang bağına tabi. Sayfa kayıtları staging WordPress’te yayımlanmış ve parolasız: temas 1202/1535, listeleme 1917/2780, genel giriş 1934. Bu okuma Polylang bağlarını veya renderer’ın token çözümünü ispatlamaz. EN ana sayfa ve vitrin giriş dosyalarının hash’leri de kurulum çıktısındaki salt okunur ölçüme eklendi. Tam Zonguldak TR/EN kabulü açık.

### 28 Kasım 2026 TSİ — EN sahiplenme kabulü ve kredi öncesi devir

EN sahiplenme yaması cPanel’de başarıyla kuruldu. Kullanıcı iki LiteSpeed MISS HTTP kabulünü bildirdi. Kurulu sahiplenme dosyası SHA-256 `c3d31bde39c1b1d10e1b7b7d1c785cd2fdd2576b8d814751faab564e40d735c5`. Özel geri dönüş yedeği `/home/hellomyt/hmt-en-claim.AbHlh3Km`. Bu kurulum tekrarlanmadı.

**Bağımsız gerçek Chrome, 390 px:** İşitme EN 3/3 `9214,9215,9216`. Restoranlar EN 20/20 ve beklenen sıra `9153,9166,9156,9154,9155,9157,9158,9159,9160,9161,9162,9163,9164,9165,9189,9167,9168,9169,9170,9171`. Her iki EN rota Chrome DOM’unda `<html lang="tr" class="translated-ltr">` ve Chrome çeviri sarmalayıcıları gösterdi (493 / 667). Ham HTTP ölçümlerinde belge dili `en-US`. Gözlenen dil farkı Chrome’un otomatik çevirisinden geliyor. Sonraki EN görsel kabulünde çevirisiz Chrome oturumu kullanılmalı.

| Sunucuda ölçülen kaynak | Durum |
| --- | --- |
| Directorist köprüsü `9946327f61a215776b5c15a489931973d9d8f77a4b31a9ae6cf6c268b4f7de46` | GitHub’daki kurulu kaynak + kabul edilmiş adres yaması ile bayt eşitliği sağlandı. EN TR-katalog seçimi sadece Restoranlar ve İşitme için açık. Medikal/Optikler’de sonraki aday, aynı yayımlanmış TR taksonomisi ve karşılıklı Polylang kapılarını yalnız bu iki konuya taşıyacak. |
| Registry sağlık renderer’ı `2c799e5781a54ac56be0a33692bd9dc5b2791d5ceed8e9502f075adba2e5a351` | GitHub kaynak + adres yaması ile eşleşti. EN düzen için `en_scope`, okunabilir kaynak, çözülen link token’ları ve eş yerleşim yapısı gerekli. İşitme EN için ilk başarısız kapı henüz çalışma zamanında kanıtlanmadı. |
| İşitme EN yerleşimi `92e5e4bf8b0029bc75ffa09de0637ee177d56fade851d21ba0f67881c87c7f30` | GitHub ile bayt eşit. |
| Ana Sayfa etkin `78469451916c044319f5f54fab4768acfe3eb660d7d58bbbe09945fc19e83b32`, aday `3f9caa209bac1c6bfa8a857e9c70f9a13e1c0a9fee3657d2998ee84c9519377a` | Etkin sürüm doğrulanmış arşivle eşleşiyor ve TR 6984’e sınırlı. EN onaylı 1.0.5, korumalı aday kaynağında. |
| Banner etkin `44f05cd62e690b342e4858954f2bf7c8f0931d5a418f1fce88bd68152a2d0238`, aday `e96a7fcf016f7d1a48fcce8c75a1947ee90d24606ba1f4cc266be0b8fd43b056` | Etkin sürüm geçiş manifestiyle, aday hash’i önceki proje kaydıyla eşleşiyor. Ana Sayfa ve Banner’ın iki güncel `hmt-candidate.php` dosyasının tam baytları henüz alınmadı. |

Devam sırası: 1) Medikal ve Optikler EN katalog/sahiplenme onarımını dar rota kapsamıyla hazırlayıp kabul et. 2) İşitme EN yerleşiminin ilk reddedilen kontrolünü ölç. 3) Güncel iki onaylı ana sayfa/banner aday kaynağı ile ilişkili aday CSS’i hash’leriyle al, EN dönüşümünü aynı kaynaklardan geri alınabilir şekilde hazırla. 4) Eski bağlantıları kaynakta hedefli değiştir, TR dört referans hash’ini koru. 5) Çevirisiz Chrome’da küçük gruplarla kalan matris. Diş Sağlığı korumalı önizleme kontrolleri ayrı. Bu oturumda yeni sunucu değişikliği veya ek kurulum paketi yok. Canlı, Tatil Planlayıcı, Hastaneler ve 81 il yayılımı kapsam dışında kaldı.

### 29 Kasım 2026 TSİ — İşitme EN ilk HTML onarımı

- **Kök neden.** Anahtarlı, önbelleksiz gerçek LiteSpeed PHP 8.3.37 isteğinde Renderer ve Core beklenen staging kaynaklarından yüklendi. İşitme callback’leri kayıtlıydı. EN kapsamı ve sayfa 6985 geçti. Doğru hash’li EN JSON bulundu. `load_layout()`, `iletisim` ve `listeleme-ekle` token’ları kaldığı için döndü. Web isteğinde `url_to_postid()` bu Türkçe slug’lar için EN 1535/2780 döndürüyordu. `get_page_by_path()` TR 1202/1917 ve karşılıklı Polylang bağlarını doğruladı. JSON yapısı ve i18n geçti.
- **Düzeltme.** Sadece staging `hmt-central-registry/includes/class-hmt-health-first-content.php` dosyası değişti. Mevcut `replace_links()` çağrısına konu geçirildi. Yalnız İşitme EN ve bu iki slug için doğrulanmış TR sayfaları kullanılıyor. Yayımlanmış ve parolasız TR/EN sayfa, doğru dil ve karşılıklı çeviri koşulları korunuyor. JSON ve kataloğa yazılmadı. PHP lint geçti.
- **Renderer SHA-256.** Önce `2c799e5781a54ac56be0a33692bd9dc5b2791d5ceed8e9502f075adba2e5a351`. Sonra `fc7d062d46e275fbf07ddd4254bb30e41e95fd96e3c8cfcdbc5d5017501ca360`.
- **Kabul.** Gerçek HTTP EN ve TR geçti: `data-hmt-guide-first="hearing_aids"`, `hearing.css`, `hmt-registry-health` ve üç sahiplenme bağlantısı `9214,9215,9216` sırasıyla mevcut. Temiz Chrome’da `en-US`, otomatik çeviri kapalı, özgün EN kapak, Tienne, bordo/krem, 11 motif ve yüklenen kapak görseli doğrulandı. MacBook Chrome 390 px ölçümünde yatay taşma yok ve 400/700 Tienne stil bağlantısı var. Bu 390 px ölçümünde MacBook otomatik çevirisi devredeydi, bu yüzden çevirisiz 390 px kabulü açık. EN Merkezî Banner görünmedi. Kurulu `inject_zonguldak_topic()` TR sayfa kimliğini şart koşuyor ve mevcut banner çıktısında TR metinleri var. Bu ayrı banner kapısı bu onarımda değiştirilmedi.
- **Geri dönüş ve temizlik.** Web kökü dışındaki yedek `/home/hellomyt/hmt-hearing-en-fix.M9NqASxI/renderer.before.php`. Gerekirse hash ve PHP lint kontrolü sonrası özgün dosyayı atomik olarak geri koyun. Loader düzeltmesi HTTP kabulünü geçti ve staging’de kurulu. Geçici MU dosyalarının, anahtarların ve teşhis dizinlerinin kaldırıldığı doğrulandı. Canlı siteye değişiklik uygulanmadı.

### 29 Kasım 2026 TSİ — Nihai teknik devir

[Devir başlangıcı](reference/hmt-handoff-20261129-finale/00-BURADAN-BASLA.md), [gerçek kurulu renderer](reference/hmt-handoff-20261129-finale/kaynaklar/sunucu/wp-content/plugins/hmt-central-registry/includes/class-hmt-health-first-content.php), [sunucu SHA-256 listesi](reference/hmt-handoff-20261129-finale/kaynaklar/SUNUCU-SHA256.txt) ve [tam diff](reference/hmt-handoff-20261129-finale/patchler/isitime-en-renderer.diff). 30 güncel staging dosyası salt okunur alındı ve tümü sunucu hash'iyle eşleşti. Geri dönüş kaynağı eski sunucu hash'iyle eşleşti. `reference/` altındaki snapshot dağıtım girişi değildir. Geçici teşhis kodları, eski ölçümler, kabul komutları, diğer sayfaların kanıt/kapsam matrisi ve tek kalan işler listesi aynı dizindedir. Sunucuya değişiklik uygulanmadı, saha testleri tekrar edilmedi. Çevirisiz 390 px ve İşitme EN Merkezî Banner kabulü açık.
