# HMT Devir ve Devam Raporu

24 Kasım 2026 · Çalışma dalı `dev/hmt-central-registry` · Canlı dağıtım onayı bekleniyor

## Projenin amacı ve kapsamı

Hello My Türkiye'nin hedefi, Zonguldak'ta kullanıcı tarafından gerçekten onaylanan 21 konu tasarımını ve çalışma mantığını 81 ilde tek merkezden işletmektir. Konu sırası ve anahtarları, eklenti kaynakları, dil, ilçe, editoryal içerik, medya ve yerel işletme eşlemeleri aynı merkezî kayıtta izlenir. Her il kendi doğrulanmış içeriğini ve işletmelerini kullanır. İlçeler, ilin kendi sayfasında düğmelerle açılır.

Zonguldak tasarım ve içerik referansıdır. Kullanıcı kalan konu içerik ve tasarımlarını tamamlamaktadır. Bartın; şablon, veri sözleşmesi ve eklenti uyumluluğu için test alanıdır. Yeni çalışmalar mevcut Core, Tasarım Merkezi, Banner, Directorist ve Merkezî Kayıt üzerinden yürütülür.

## GitHub geçmişi ve geliştirilen modüller

| Commit | Sürüm / teslim |
| --- | --- |
| [2bd3889](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/2bd38893e1f9cfce2ce76d9892ebe79a3fe9e79d) | Depo başlangıcı |
| [893d933](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/893d9334f141863f7de182305b3027cc1873a88d) | `audit/central-design-81-il` dalında envanter, 81 il mimarisi, tasarım, veri akışı, risk ve güvenli geçiş planı |
| [88e9416](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/88e9416128c02ec4acaadb091fae104156dfb7e4) | Merkezî Kayıt **0.1.0**. 81 il/21 konu kataloğu, il sayfası ve karşılıklı dil eşlemesi, medya seçimi, Zonguldak ana kartları için kapalı gelen prototip |
| [40f3128](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/40f312829a8b62ba03837daa09d5094839e32915) | **0.2.0**. Özel konu önizlemesi, doğrulanmış editoryal kayıtlar, Bartın için isteğe bağlı Core içerik bağlantısı, Directorist il/ilçe/kategori filtreleri ve salt okunur SEO tanısı |
| [038de30](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/038de30937e8d1e8181445c4f8ac7624dec0e47d) | **0.2.0** SEO kabulü. WordPress, Polylang ve Rank Math ile gerçek TR/EN HTTP yanıtları; eksik İngilizce sayfada öneriyi durdurma |
| [48049c4](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/48049c465fd786b460d9d5b85014624319a89660) | **0.2.0** Bartın 0.3.11 arşiv yaması, 30 desenli bölüm önizlemesi ve salt okunur yönetim paneli |
| [f9d0b72](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/f9d0b7267b68bc9f1b582700f60743dfc851fc15) | **0.3.0**. İlden bağımsız bölüm şablonu, Tasarım Merkezi desen ve hareketleri, vitrin bağlantısı, eklenti ve il/konu/dil eşlemeleri, SEO şehir kökü ve robots tanısı |

Merkezî Kayıt içindeki modüller bir eklenti paketidir.

| Dosya / modül | Sorumluluk |
| --- | --- |
| [Katalog ve kayıt doğrulama](hmt-central-registry/includes/class-hmt-registry.php) ve [registry.json](hmt-central-registry/data/registry.json) | İl/konu anahtarları, sayfa ve dil adayları, medya bağlantıları, kaynaklı editoryal kayıt sözleşmesi |
| [Zonguldak ana sayfa prototipi](hmt-central-registry/includes/class-hmt-zonguldak-home.php) | Özel yapılandırmayla 21 kartın tamamını tek işlemde önizler. Esas çalışmada kapalı tutulur. |
| [Core içerik bağlantısı](hmt-central-registry/includes/class-hmt-core-content.php) | İzole Bartın bağlamında boş sağlayıcı sonucuna doğrulanmış içerik verebilir. Mevcut Core çıktısı önceliklidir. |
| [Konu önizlemesi](hmt-central-registry/includes/class-hmt-topic-view.php), [bölümler](hmt-central-registry/includes/class-hmt-topic-chapters.php) | Yöneticiye özel kısa kod, en çok 30 bölüm, Design Center motifleri, fotoğraf hareketleri, üç bölümde bir görselli geçiş ve ilçe düğmeleri |
| [Directorist](hmt-central-registry/includes/class-hmt-directory.php), [işletme vitrinleri](hmt-central-registry/includes/class-hmt-topic-showcase.php) | Sadece yayımlanmış ve bağlama uyan işletmeler; onaylı takvim arayüzüyle üst/alt üçer yuva, görsel kontrolü ve kalan kayıtlar için dizin |
| [SEO](hmt-central-registry/includes/class-hmt-topic-seo.php), [yönetim paneli](hmt-central-registry/includes/class-hmt-registry-admin.php) | Canonical, hreflang ve robots incelemesi ile Araçlar menüsünde salt okunur kaynak/eşleme envanteri |
| [Bartın arşiv bağlantısı](hmt-central-registry/includes/class-hmt-bartin-adapter.php) ve [0.3.11 yaması](hmt-central-registry/integrations/bartin-0.3.11-chapter-preview.patch) | 0.3.11'in kendi HTML, CSS ve JS çıktısını yalnız arşiv karşılaştırması için çalıştırır |

Bağlı sistemlerin WordPress kurulum sürümleri aşağıdaki tabloda yer alır. Ayrı eklentilerin ve eski ZIP arşivlerinin tam sürüm geçmişi bu GitHub dalında tutulmuyor. Kurulum kaydı olan bir modül için depo commit'i varmış gibi bir eşleme kullanılmaz. Önceki Merkezî Kontrol, Page Mapping, Province/Topic/Directory Template ve Akıllı Tarayıcı aileleri önceki HMT envanterinin parçalarıdır. Bu dalın kullandığı kaynakları ve tüm ilgili HMT katmanlarını [denetim dalındaki envanter](https://github.com/duranberna1993-cmyk/hello-my-turkiye/tree/audit/central-design-81-il) ile bu rapordan takip edin.

## Entegrasyon durumu

| Sistem | Doğrulanan durum ve açık iş |
| --- | --- |
| **HMT Bartın 0.3.12** | WordPress test sitesinde etkin. Tam PHP, JSON ve bağımlılık dosyalarından oluşan doğrulanmış paket bulunamadı. GitHub geçmişi ve release listesi, arşiv başlıkları ve WordPress'in erişime açtığı okuma yetenekleri tekrar kontrol edildi. Doğrulanmış 0.3.11 arşivi, 0.3.12 üzerine uygulanmaz. |
| **HMT Central Core 5.3.5** | Katalog sırası ve kısa kod bağlamı arşiv kaynaklarıyla karşılaştırıldı. `hmt_integrated_province` Zonguldak TR #6984 / EN #6985'i oluşturuyor. Arşiv Core şehir CSS sürümü 1.1.3, site çıktısında gözlenen sürüm 1.3.3. Kurulu kaynak uyumluluğu açık. |
| **HMT Tasarım Merkezi 1.6.1** | `hmt_dc_ds_profiles()`, `hmt_dc_ds_ornament_asset()` ve `hmt_dc_ds_motions()` arayüzleri ortak önizlemede kullanıldı. 30 desen ve 15 hareket sağlayıcısı mevcut; yeni desen arşivi kopyalanmadı. 81 il için görsel kabul ve konuya göre son görünüm eşlemesi açık. |
| **Directorist 8.12** | WordPress/SQLite üzerinde gerçek ilan ve taksonomi sorguları test edildi. İl kökü, ilçe, konu–kategori, yayımlanma durumu ve karışık il ataması kontrol edildi. İl ve konu eşleme verisi doğrulanmadığında vitrine veri gelmez. Zonguldak Fotoğraf Bağlayıcı **0.2.4** ve Konu Rehberi Köprüsü **1.3.2** mevcut kurulumda etkin; tüm il/konu kapsamları ayrı ayrı çıkarılacak. |
| **HMT Merkezi Banner 0.4.4 ve Rezervasyon Motoru 0.1.1** | 0.4.4 mevcut sayfalardaki vitrin yerleşimi katmanı; `HMTB_Planner::schedule()` ayrı rezervasyon motorunun okuma arayüzü. Ortak önizleme bu arayüzü sözleşme verisiyle test etti. Gerçek 0.4.4 ve 0.1.1'in birlikte çalıştığı izole kabul açık. Elde tespit edilen en yakın Merkezi Banner arşivi 0.4.3, rezervasyon arşivi 0.1.1. Arşiv aktarımı bu oturumda DNS nedeniyle tamamlanamadı. |
| **Polylang 3.9.2 / Rank Math 1.0.282** | İki yönlü dil kökü ve yerel URL modeli kontrol edilir. İzole Eğitim HTTP yanıtları canonical ve hreflang için ayrı ayrı karşılaştırıldı. Gözlemci mevcut filtre değerlerini aynen döndürür. Eklentilerin canlı robots, canonical, hreflang, site haritası veya indeksleme ayarlarına yazılmaz. |

Zonguldak'ın çalışma ortamında etkin konu katmanları arasında Gezilecek Yerler Veri Köprüsü **1.4.0**, Tatil Planlayıcı Köprüsü **1.0.0**, Etkinlik Giriş Düzeni **0.6.6**, Eğitim Editoryal **1.2.2**, Eğitim Tasarım/SEO **1.2.0**, Ulaşım **2.2.2** ve Tarih Verisi **1.1.1** bulunuyor. Mevcut HMT Merkezi Sistem Motoru **9.1** ve Ortak Tasarım Kabuğu **1.3.0** de envantere dâhil. Bunların sürüm numarası, belirli bir konu ve dilde çıkış aldıklarının kanıtı olarak kullanılmaz.

## Yapılanlar ve doğrulama

| Durum | İş |
| --- | --- |
| **Tamamlandı** | 81 il/21 konu anahtarlarının kataloğu. Yöneticiye özel ve önbelleksiz önizleme. Okunan eklenti adı/sürümü ve il/konu/dil kaydı paneli. Örnek kayıtların ve kapsam dışı işletmelerin reddi. Ortak bölüm şablonu, özel önizlemede sabit iki vitrin konumu. |
| **Tamamlandı** | İzole Bartın 0.3.11'de 20 konunun iki dilde 40 önizlemesi, iki Tatil Planlayıcı istisnası, 30 desen, 9 resimli geçiş ve panelin salt okunur görünümü. Önceki kabulde yama öncesi/sonrası 21 örnek konu çıktısı bayt düzeyinde aynıydı. |
| **Tamamlandı** | Ortak şablon gerçek Directorist ve Tasarım Merkezi ile Karabük/Safranbolu örneğinde doğrulandı. 0, 1, 3, 4, 30 ve 31 girişte vitrin sırası, 30 bölüm sınırı, görsel deste, geçiş ve ilçe düğmesi; TR/EN ve yetkisiz ziyaretçi kontrol edildi. Rezervasyon arayüzü için bu test sözleşme örneği kullanır. |
| **Kısmen tamamlandı** | Bartın 0.3.12'nin etkin sürümü ve genel sayfa çıktısı görüldü. Güncel kaynak ve kayıtlı seçenekler henüz eşlenmedi. Merkezi Banner'ın kurulu sürümünün uygulama koduyla gerçek bağlantı sınanmadı. |
| **Kısmen tamamlandı** | Zonguldak bileşen envanteri ve SEO tanısı mevcut. Kullanıcının konu başına tasarım ve içerik kabulü, görsel eşleme ve tüm bağımlılıkların kaynak satırıyla doğrulanması sürüyor. |
| **Başlanmadı** | Pilot sonrası 80 il için gerçek içerik ve medya eşlemesi, canlı tasarım geçişi, canlı indeksleme karar değişikliği ve yayına dağıtım. |

## Hatalar ve açık sorunlar

1. **Bartın pilotunun Ulaşım görünümü Zonguldak içeriği gösteriyor.** 0.3.12 pilot adresinden alınan HTTP 200 yanıtta başlık Zonguldak Ulaşım, giriş 15 bölüm ve işletme kartları Zonguldak kaynaklı. 0.3.11 arşivindeki Ulaşım 8 bölüm. Önceki incelemede 0.3.12 `pilot.css` dosyasının 0.3.11'e eklenen 1.789 baytı Ulaşım görünümüne aitti. `pilot.js` ve `shared-layout.css` özetleri eşleşti. PHP/JSON ve kaydedilmiş WordPress seçenekleri olmadan farkın tam kaynağı belirlenemez. [Bartın pilot Ulaşım görünümü](https://hellomyturkiye.com/hmt-test/sehirler/bartin/bartin-21-konu-sistem-pilotu/?hmt_konu=transport)
2. **Konu canonical ve hreflang eşleşmeleri farklı.** 24 Kasım'daki 42 Zonguldak konu yanıtının önceki denetiminde 7 TR canonical konuya, 14 TR ve 21 EN canonical il köküne işaret ediyordu. Hreflang alternatifleri il köküne gidiyordu. Bu turda Eğitim TR/EN HTTP 200 ve `nofollow, noindex` döndürdü. TR canonical konu URL'sini, EN il kökünü gösterdi. Bu bulgular tanı amaçlıdır. [Türkçe Eğitim](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=education) · [İngilizce Eğitim](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=education)
3. **Kaynak sürümü ile kurulu uygulamanın eşitliği açık.** Core CSS farkı, Bartın 0.3.12 kaynak eksikliği ve Banner 0.4.4 paket eksikliği dağıtım kabulü öncesi giderilmeli. Yönetim panelindeki eklenti etkinliği, o il/konu/dilde görünümün render edildiğini kanıtlamaz.
4. **Malatya EN il kökü belirsiz.** #6072 ve #6073 adayları mevcut; karşılıklı Polylang ilişkisi ve yayımlanmış kök doğrulanana kadar otomatik seçim yapılmaz.
5. **Görsel kabul ve işletme envanteri eksik.** 81 il için doğrulanmış görseller, il/ilçe/kategori eşlemeleri ve onaylı sponsor akışının gerçek sürümlerle mobil/masaüstü kabulü yapılacak.

## Koruma ve geri alma

- Zonguldak'ın mevcut TR/EN tasarımı, gerçek içerikleri, görselleri, motifleri, renkleri, animasyonları, banner sırası, mevcut kısa kodları ve konu rotaları korunur. Şablon kabulü için Zonguldak görünümü kaydedilir ve bileşen bazında karşılaştırılır.
- Tatil Planlayıcı'nın iki dilde mevcut sayfası, 1–30 günlük işleyişi, veri kaynağı, CSS/JS ve köprü kodu kapsam dışındadır. Ortak önizleme ve Core içerik bağlantısı `holiday_planner` isteğini reddeder.
- 0.3.11 yaması yalnız ayrı arşiv kopyasında denenir. 0.3.12 veya kurulu eklenti dosyalarının üstüne yazılmaz. Pilottaki örnek veri ve Zonguldak işletmeleri başka bir il kaydına aktarılmaz.
- Canlı WordPress'e **dağıtım onayı yoktur**. Canlı eklenti/sayfa değişiklikleri, rezervasyon verisi ve indeksleme kararı ayrı kullanıcı onayı gerektirir. GitHub'da çalışma dalı kullanılır.
- İzole kurulumu geri almak için özel önizleme sayfasını devreden çıkarın ve `HMT_REGISTRY_TOPIC_PREVIEW_PAGE`, `HMT_REGISTRY_BARTIN_LAYOUT_PREVIEW`, `HMT_REGISTRY_CORE_CONTENT_PILOT`, `HMT_REGISTRY_ZONGULDAK_PREVIEW`, `HMT_REGISTRY_SEO_DIAGNOSTICS` yapılandırmalarını kaldırın. Gerekirse Merkezî Kayıt'ı izole ortamda devre dışı bırakın. Arşiv karşılaştırmasında Bartın dosyalarını temiz 0.3.11 kopyasına döndürün. GitHub kod geri dönüşü gerekirse ilgili commit'i yeni bir `git revert` commit'iyle geri alın.

## Yeni Codex oturumu için devam sırası

1. **GitHub dalını aç.** `dev/hmt-central-registry` dalındaki bu rapor ve [eklenti README'si](hmt-central-registry/README.md) başlangıç noktasıdır. Önce `php hmt-central-registry/tests/run.php` ve değişen PHP dosyaları için `php -l` çalıştır. Var olan katalog veya Zonguldak görünümünü yeniden kurma.
2. **Bartın'ın gerçek 0.3.12 kaynağını bul.** Yetkili sunucu yedeği veya sürüm arşivinde `hmt-bartin-21-pilot.php`, `data/pilot-21-topics.json`, `includes/` ve `assets/` dosyalarını sürüm ve SHA-256 ile envantere al. Test kopyasında `read_topic_data()` ile `hmtbp2_pilot_overrides` etkisini ayrı ölç. Sonra `HMT_Registry_Bartin_Adapter::renderer_available()` ve `tests/wordpress-bartin.php` ile 0.3.11 sınırını kontrol et. Doğrulanmış 0.3.12 için yeni bir uyum testi gerekirse izole fixture olarak ekle.
3. **Gerçek Banner ve Directorist kabulü.** `HMT_Registry_Topic_Showcase::resolve()` ve `HMT_Registry_Directory::query_args()` ile başla. Sırasıyla `tests/wordpress-directory.php` ve `tests/wordpress-shared-topic.php` testlerini tek kullanımlık WordPress/SQLite ortamında çalıştır. Ardından gerçek 0.4.4 yerleşimi ve 0.1.1 takvimiyle `HMTB_Planner::schedule()` içindeki il, konu, slot, onay ve tarih sözleşmesini karşılaştır. En az bir geçerli, çakışan, tarihi geçmiş ve yanlış ile atanmış rezervasyonu kapsa.
4. **Onaylı Zonguldak çizgisini bileşen bileşen işle.** `HMT_Registry_Topic_Chapters::prepare()` ve `render()` üzerinden onaylanan konu varyantlarını kayda bağla. `HMT_Registry_Admin::providers()` içine kanıtlanan yeni eklenti ve il/konu/dil bağlantılarını ekle. İzole 390 ve 1280 pikselde görselleri, odak/hover hareketlerini, ilçe düğmelerini, üst/alt vitrini ve gerçek metinleri karşılaştır.
5. **SEO incelemesini sürdür.** `HMT_Registry_Topic_SEO::compare()` ve `tests/wordpress-seo.php` ile iki gerçek HTTP yanıtı, aynı konu kanıtı, reciprocal Polylang, canonical, hreflang ve robots değerlerini kaydet. Bir 404 veya yanlış konunun öneriyi engellediğini doğrula. İndeksleme ayarını değiştirmeden bulguları raporla.
6. **81 il planını aşamalı hazırla.** Zonguldak konu bazlı kullanıcı kabulü ve gerçek kaynak testlerinden sonra, doğrulanmış editoryal kayıt ve yerel işletme eşlemesi bulunan il/konular için geçiş adaylarını sırala. Her adımı mevcut dalda commit'le ve bu raporun durum tablosunu güncelle.

İzole testlerin kurulum ayrıntıları [README](hmt-central-registry/README.md) içindedir. WordPress fixture testleri örnek veritabanı kaydı oluşturur. Bunları yalnız tek kullanımlık bir WordPress kopyasında `HMT_REGISTRY_RUN_DATABASE_FIXTURES=true` ile çalıştırın.

## 24 Kasım 2026 — Zonguldak Medikal test tasarımı (1.0.1)

- **Kapsam:** yalnızca `/hmt-test/sehirler/zonguldak/?hmt_konu=medical`, WordPress şehir sayfası #6984; URL, `[hmt_integrated_province province="zonguldak" lang="tr" layout="motion"]` ve mevcut 21 konu korunuyor. Diğer il ve konu sayfalarında çalışmayan `HMT Zonguldak Medikal — İzole Tasarım Katmanı` eklentisi **1.0.1** test kurulumunda etkinleştirildi. Kurulum ZIP'i sohbet tesliminde tutuluyor; kaynak dosyaları (PHP/JS/CSS) mevcut depodaki merkezî kayıt kodunun parçası değildir, depoya tam kaynak arşivlenmeden 81 ile genellenmemelidir.
- **Görsel ve metin katmanı:** Mevcut Tasarım Merkezi `medical.svg` motifi ve bordo paletiyle üst/alt reklam kartları, işletme kartları, ilçe kartları ve başlıklar süslendi. Mevcut medikal hero fotoğrafı değiştirilmeden arka plan işlenişi/kontrast/hover iyileştirildi. Başlık, rehber giriş metni ve katalog başlığı yalnız hedef görünümde düzenlendi. Üç ayrı tıbbi ürün kontrol kartı, işletme kayıt/sahiplenme paneli, 8 ilçenin tıbbi malzeme odaklı açıklamaları ve ilçe merkezine yol tarifleri, 4 ilgili sağlık rehberi eklendi.
- **Banner koruması:** `hmtcb-topic-placement[data-hmtcb-placement=top]` yerinde; `bottom` öğesi **aynı DOM düğümüyle**, içindeki işletmeler/reklam etiketleri/sahiplenme bağlantıları değiştirilmeden `#hmtmotion-more-guides` (21 konu) hemen öncesine taşınıyor. Medikal liste 6 işletme, 2 mevcut işlevsel kategori filtresi; listede veri karşılığı doğrulanmamış solunum, evde bakım veya SGK filtreleri uydurulmadı.
- **Doğrulama:** WordPress sunucu incelemesi Medikal/Places/Tatil Planlayıcı için HTTP **200**; gezilecek yerler ve planlayıcı başlıkları korunuyor. Firecrawl etkileşimli tarayıcısı 3 rehber kartını, kayıt merkezini, 8 ilçe kartını, 4 sağlık geçişini, her biri 3 işletmeli iki ayrı banner alanını ve ikinci bannerın 21 konu öncesinde durduğunu doğruladı. Sekiz Google Maps güzergâhı artık ilgili **ilçe merkezine** yönleniyor; işletme adresi yerine ilçe merkezini kullandığı kullanıcıya açıklanıyor. Medikal eklenti varlıklarının Places sayfasına yüklenmediği ayrıca kontrol edildi. Mobil ekran görüntüsü alındı; gerçek cihazlarda piksel düzeyinde görsel kabul ayrıca yapılmalı.
- **SEO notu:** Rank Math'ın Medikal için başlığı, kendi description etiketi ve sosyal açıklamaları hedefe özgü üretildi. Fakat **ThinkRank ayrıca genel site açıklamasını ayrı bir `meta name=description` etiketiyle ekliyor**; tek sayfada mükerrer meta açıklaması sürüyor. Bu çakışmanın çözümü, ThinkRank/Rank Math genel entegrasyonu için ayrı bir denetimdir; diğer konu sayfalarının SEO'su değiştirilmedi. Testin `noindex,nofollow` ve il kökü canonical değerleri aynen korundu.
- **Geri alma:** WordPress > Eklentiler'de yalnızca `hmt-medical-zonguldak` eklentisini devre dışı bırak. Katalog, banner ve il kısa kodu orijinal hâline döner; veritabanı içeriği/işletme kaydı yazımı yapılmadı. Üretim geçişi ve 81 il genellemesi onaylanmadı.

## Zonguldak Medikal 1.2.2 — Uygulama, SEO ve Kaynak Devri (24.11.2026)

- **Kapsam:** Yalnızca `/hmt-test/sehirler/zonguldak/?hmt_konu=medical`; Zonguldak ana sayfa #6984 kısa kodu ve 21 ortak konu korunmuştur. Tatil Planlayıcı, Gezilecek Yerler veya diğer konu sayfalarının koduna ve verisine dokunulmamıştır.
- **WordPress dağıtımı:** `hmt-medical-zonguldak` eklentisi **1.2.2 aktif**, önceki 1.0.1 / 1.2.0 / 1.2.1 sürümlerinin yerini aldı. Rollback: yalnızca bu eklentiyi devre dışı bırakmak yeterlidir.
- **Kaynak dosyaları:** `plugins/hmt-medical-zonguldak/` altında PHP, JS, CSS, 11 özgün SVG medikal motifi ve README kaynakları geliştirme dalına işlendi. GitHub'dan WordPress'e otomatik dağıtım yoktur; canlı test sistemi ayrı yönetilir.
- **Tasarım referansları:** Zonguldak Gezilecek Yerler, Tatil Planlayıcı, Etkinlik & Deneyimler, Restoranlar, Konaklama, Deniz & Plajlar, Ulaşım, Tarih & Kültür sayfaları salt okunur incelendi. Bordo/krem palet, Tienne başlıkları, konuya özgü motif, hareketli kartlar ve mobil grid standardı alındı.
- **Güncel içerik:** Solunum destek cihazları, ortez/tekerlekli sandalye, evde bakım ve hasta yatağı, tansiyon/kan şekeri ölçümü, nebulizatör ve bakım sarf malzemelerine ilişkin **6 ayrışan içerik kartı**. Ek **4 satın alma kontrolü**, **4 resmî portal (MHRS, e-Nabız, ÜTS, e-Devlet)**, SGK bilgilendirmesi, açıkça ayrılmış **112 acil** ve **182 randevu** butonları, **8 farklı SSS**.
- **İlçeler:** Sekiz ilçenin kartı medikal arayışa göre düzenlendi; kapalıyken dahi kısa açıklamalar görünür; yol tarifi yalnızca ilçe merkezine yönlendirir, belirli işletmenin uydurma konumu değildir. Ürün temini ve stok garantisi verilmez.
- **Kayıt ve reklamlar:** İşletmeni Ücretsiz Ekle/Sahiplen mevcut WordPress sistemlerine bağlı kompakt şerit hâline getirildi. Mevcut **6 işletme dizini** ve **üstte 3, altta 3 Merkezi Banner işletmesi** bozulmadı; alt banner 21 konu alanının hemen üzerinde. Başlık tekrarını önlemek için iki vitrine farklı editoryal başlık atandı.
- **SEO durumu:** Medikal odak ifadesi `Zonguldak medikal firmaları`, ikincil ifadeler Zonguldak medikal, Zonguldak tıbbi malzeme ve medikal ürünler. Medikal URL'ine özel SEO title, meta description, canonical, OG/Twitter ve CollectionPage/BreadcrumbList/ItemList JSON-LD doğrulandı. 1.2.2 ile **ThinkRank/Rank Math kaynaklı yinelenen açıklama, OG başlığı ve canonical** yalnızca bu görünümde tekilleştirildi. Önceki 1.0.1'de açık kalan meta sorunu Medikal için giderildi; genel site çapında iki SEO eklentisinin birlikteliği **ayrı** denetim konusudur. Ortak il sayfasına focus keyword post-meta yazılmadı: 21 konuyu etkileyebilirdi.
- **Testler:** PHP ve JS syntax başarılı. Gerçek masaüstü tarayıcıda 6 içerik kartı, 4 resmî portal, 8 ilçe, iki banner, 6 Directory kayıt, 21 konu ve SVG motiflerin HTTP 200 olduğu doğrulandı. 390px mobilde rehber/portal/ilçe/SSS tek sütun, taşma yok. Places ve Holiday Planner, Medikal eklenti dosyalarını yüklemiyor. Lazy-loaded medya ayrıca kontrol edilerek kırık görsel saptanmadı.
- **Açık sınırlar:** Staging robot politikası **noindex,nofollow** olarak korundu; bu sitedeki Google dizine eklenme durumu SEO hazırlanmış olsa bile başlamaz. Medikal yazılı açıklamaları şu anda JavaScript ile görünür hâle geliyor; Google render/index testi ve kullanıcıdan nihai görsel kabul ayrıca gerekli. Gerçek ürün stokları/medikal yetki verileri tahmini değildir.


### Medikal 1.2.4–1.2.5 görsel düzen güncellemeleri (24 Kasım 2026)
- 1.2.4: `YEREL REHBER` açıklamaları ve gerçek ilçe/hizmet filtreleri birleştirilip tek motifli `hmt-medical-discovery` paneli yapıldı. Mevcut filtre JS etkileşimi korundu, 12 düğme. Masaüstü ve 390px mobilde yatay taşma yok. Çalışan filtre testi: Merkez 6→2, Tümü 2→6.
- 1.2.5: Önceki 62% parlaklıktaki Medikal showroom ana fotoğrafı %110 parlaklıkla ve yalnızca sol yazı bölgesini karartan gradyanla yeniden görünür kılındı. Gerçek masaüstü fotoğrafında hasta yatağı, oksijen cihazları, tekerlekli sandalye ve raflar açıkça seçiliyor.
- Footer'daki `İşletmeni Ücretsiz Ekle`/`İşletme Girişi` butonlarının gerçek bordo rengi `#a3263a` olarak doğrulandı; **yalnızca Medikal görünümünde** iki bannerin arka planı, tüm banner üyelik/ücretli tanıtım etiketleri, Directory ücretli üyelik etiketleri, işletme kayıt şeridi, acil numara şeridi ve ilgili bordo aksanlar bu renkle eşleştirildi. Beyaz başlıklar ve krem kart gövdeleri korunarak okunurluk sağlandı.
- v1.2.5 gerçek WordPress eklentisi aktif; Playwright ile 1440px masaüstü ve 390px mobil hero/banner ekran görüntüleri incelendi. Altı işletme, iki vitrin × üç kart, 21 konu, mobil taşma sıfır doğrulandı. Tatil Planlayıcı ve diğer konu sayfalarına CSS/JS yüklenmez.
- Kaynak: `plugins/hmt-medical-zonguldak/` PHP/CSS/JS ve SVG motifler GitHub geliştirme dalında. Rollback: yalnızca `hmt-medical-zonguldak` eklentisini devre dışı bırak.
