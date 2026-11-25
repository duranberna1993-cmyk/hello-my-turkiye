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

## Zonguldak Sağlık Ana Rehberi — 1.0.2 (24.11.2026)

- **Kapsam ve koruma:** WordPress test sitesinin yalnızca `/hmt-test/sehirler/zonguldak/?hmt_konu=health` görünümü. Paylaşılan Zonguldak #6984 kısa kodu, Tatil Planlayıcı, Gezilecek Yerler, Medikal ve diğer 21 konu şablonuna doğrudan yazım yapılmadı. Yeni `hmt-health-zonguldak` eklentisi WordPress'te **1.0.2 aktif**.
- **Önceki durum:** Sağlık görünümünün hero arka planında ilgi dışı liman fotoğrafı, rehber içinde çok az konu, sekiz ilçede gezi anlatımları/müze-antik kent rotaları ve sağlık konusuna özgü yerleşmiş bir Merkezi Banner alanı yoktu.
- **Yeni tasarım:** Medikal sayfasında onaylanan marka kırmızısı `#a3263a`, krem kart yüzeyleri ve Tienne tipografisi. Gerçek hastane ekipmanı fotoğrafı ile aydınlık/okunaklı responsive hero, konuya özgü **17 SVG motif** ve animasyonlu zengin içerik kartları. İki ayrı bordo banner, üstte **3 gerçek sağlık kuruluşu** (Level, Ereğli Anadolu, Echomar; mevcut WordPress medya kitaplığında gerçek fotoğrafı bulunan ilk iki işletmede bu fotoğraflar, üçüncüde özgün simge) ve altta **3 sağlık erişim rehberi**. Hiçbir ödeme/sponsor iddiası eklenmedi.
- **14 farklı sağlık içeriği alanı:** doğru sağlık hizmetini bulma, kamu-üniversite-özel hastaneler, aile hekimi, sekiz uzmanlık alanı, kadın-çocuk sağlığı, özellikli sağlık hizmetleri, evde sağlık `444 38 33`, tahlil/görüntüleme/sağlık raporları, MHRS/e-Nabız/e-Devlet/İl Sağlık Müdürlüğü, `112` acil ve `182` randevu ayrımı, koruyucu sağlık, hasta hakları/SGK, 8 ilgili sağlık rehberi ve 10 FAQ. Telefonlar ve bağlantılar ayrıca doğrulandı.
- **Zonguldak İlçelerini Keşfet:** Mevcut sekiz <details> kart korunup turizm metinleri ve müze/yayla yol tarifleri **tamamen** sağlık erişimi ve ilçe merkezi yönlendirmesine dönüştürüldü. Merkez, Karadeniz Ereğli, Çaycuma, Alaplı, Devrek, Gökçebey, Kilimli, Kozlu için özgün açıklama ve üçer bordo buton (ilçe merkezine yol tarifi, resmî aile sağlığı listesi, MHRS). Ayrı ilçe sayfası yok. Geçersiz işletme koordinatı üretilmedi. Tasarım Merkezi'nin eski pusula simgesi sağlık binası motifiyle değiştirildi, gereksiz '+' ön eki kaldırıldı.
- **Bölüm sırası:** Sağlık rehberi ana içerikleri → ilçe kartları → 8 ilgili sağlık rehberi → 10 FAQ → kompakt işletme kayıt/giriş → korunmuş 21 konu → son sağlık bannerı → mevcut footer.
- **SEO:** Sağlığa özgü başlık, tek meta açıklama, OG/Twitter etiketleri, canonical ve CollectionPage / BreadcrumbList / ItemList JSON-LD doğrulandı. Ortak sayfanın focus keyword post-meta alanı değiştirilmedi. Site testte **noindex,nofollow** ayarını koruyor; JS ile oluşturulan rehberin Google indekslenmesi ayrıca test edilmelidir.
- **Gerçek QA:** 1440px masaüstünde fotoğraf ve üst banner ekran görüntüsü incelendi, iki mevcut hastane fotoğrafı lazy-load sonrasında yüklendi; 390px mobilde fotoğrafın yüklenmesi, tek sütun kartlar ve sıfır yatay taşma kontrol edildi. Son 1.0.2 tarayıcı testinde 14 konu bölümü, 8 ilçe, 3+3 banner kartı, 8 ilgili sağlık rehberi ve 21 mevcut konu doğrulandı. Places ve Holiday Planner görünümü bu eklenti CSS/JS dosyasını yüklemiyor. Kaynakça/dipnot görseli sayfaya eklenmedi, resmî hizmetler yalnızca bordo yönlendirme butonlarıyla sunuluyor.
- **Kaynak arşivi:** `plugins/hmt-health-zonguldak/` dizininde PHP, JS, CSS, README ve 17 SVG. Kaynaklar `dev/hmt-central-registry` geliştirme dalındadır. WordPress ile otomatik GitHub dağıtım bağlantısı kurulu değildir; test sitesindeki kurulu sürüm bağımsızdır.
- **Geri alma:** WordPress Eklentiler panelinden `hmt-health-zonguldak` eklentisini devre dışı bırak. Veritabanına, ortak tema veya kısa kod içeriğine kaydedilmiş müdahale yok; orijinal health görünümü geri döner.

## Zonguldak Eczaneler — 1.0.1 (24.11.2026)

- **Kapsam:** WordPress Zonguldak #6984 sayfasında yalnızca `?hmt_konu=pharmacies` görünümü. `hmt-pharmacies-zonguldak` WordPress eklentisi **1.0.1 aktif**. Ortak şehir kısa kodu değiştirilmedi, Directorist işletme kayıtlarına yazım yapılmadı. Sağlık/Medikal/Gezilecek Yerler/Tatil Planlayıcı'nın yüklediği CSS/JS değişmedi; bu 4 konuda Pharmacies eklenti dosyaları bulunmadığı canlı HTML ile doğrulandı.
- **Başlangıç sorunları:** Hero başlığı/alt yazı genel ve kısa, ayrı büyük giriş kutusu 3 kayıt/8 ilçe bilgisini tekrar ediyordu; ilçe filtresi çok sade, `hmtfood__supplement` içine gömülmüş rehber, ilçelerde turizm/müze/antik kent rotaları ve renk-motif eksikliği.
- **Yeni tasarım:** Medikal ve Sağlık görsel standardı (bordo `#a3263a`, Tienne başlık, krem kart, özgün eczane motifleri) ile fotoğraflı eczane hero. Üç buton: işletme listesi, Zonguldak Eczacı Odası güncel nöbet ilanı, gerçek Directorist ücretsiz kayıt formu. *Üç kayıt ve sekiz ilçe bilgisi yalnızca hero'da.* Açıklama ve mevcut `data-group=district` filtre düğmeleri tek motifli panel içine fiziksel olarak taşındı.
- **İçerik:** Tarih/ilçe seçilerek resmî nöbet sorgusu, 6 ayrı ilaç/e-Reçete danışma kartı, 4 hazırlık kontrolü, Zonguldak Eczacı Odası/e-Nabız/MHRS/TİTCK resmî bağlantı kartları, SGK koşulları, 8 açık SSS ve 4 ilgili sağlık rehberi. Yerel liste işletmelerinin nöbetçi olduğu iddia edilmez. Kaynakça/dipnot yok, uygun yerde yalnızca resmî hizmet butonu bulunur.
- **İşletmeler ve Bannerlar:** Gökmen Eczanesi, Ada Eczanesi, Bizim Eczane adres/telefon/sahiplenme bağlantıları ve iki farklı 3 kartlı Merkezi Banner'ın **orijinal DOM düğümleri** korunup tasarlandı. Var olmayan ücretli üyelik veya sponsor anlaşması iddiası eklenmedi. Alt banner 21 konu bölümünden sonra. İşletme ve bannerlar bordo, krem ve eczane motifleriyle özelleştirildi.
- **İlçeler:** Merkez, Karadeniz Ereğli, Çaycuma, Alaplı, Devrek, Gökçebey, Kilimli, Kozlu için farklı eczane/nöbet danışma açıklamaları; ilçe merkezine yol tarifi ve güncel nöbetçi listesi bağlantıları. Herhangi bir eczanenin bilinmeyen koordinatı veya nöbeti uydurulmadı; sekiz ilçe yine tek il sayfasında.
- **SEO:** Focus keyword `Zonguldak eczaneleri`; yan ifadeler `Zonguldak nöbetçi eczane`, `Zonguldak eczane adresleri`, `Zonguldak e-Reçete`. Sunucuya özel title, meta açıklaması, canonical, OG/Twitter, CollectionPage/BreadcrumbList/ItemList JSON-LD doğrulandı. ThinkRank/Rank Math çift meta açıklaması/OG etiketleri *yalnızca bu görünümde* tekilleştirildi. Paylaşılan WordPress sayfasının global focus keyword meta alanına yazılmadı. Test robots `noindex,nofollow` korundu.
- **QA:** PHP lint + JS syntax başarılı; 1440px masaüstü ve 390px mobil fotoğraf/filtre/banner görsel kontrolü. Yatay taşma yok. Filtreleme Merkez=2 eczane, Kozlu=1 eczane, Tümü=3 eczane. Dizin=3, bannerlar 3+3, ilçe=8, SSS=8, 21 konu korunmuş. Mobil 1.0.1'de birincil CTA kontrastı düzeltildi.
- **Arşiv:** `plugins/hmt-pharmacies-zonguldak/` altında PHP, JS, CSS, README ve dokuz SVG motif. Kaynaklar GitHub `dev/hmt-central-registry` dalında; otomatik WordPress dağıtımı değildir. **Geri alma:** WP Eklentiler'de sadece `hmt-pharmacies-zonguldak` eklentisini kapat. Başka sayfa/veritabanı değişikliği yok.

### Zonguldak Eczaneler 1.0.3 — Acil Sağlık ve Kamu Hastaneleri (24.11.2026)

- **Canlı WordPress:** `hmt-pharmacies-zonguldak` 1.0.3 aktif. Kapsam sadece `/hmt-test/sehirler/zonguldak/?hmt_konu=pharmacies`. Düzce/Bolu ve başka konulara dokunulmadı. Kaynak: `plugins/hmt-pharmacies-zonguldak/`.
- **Tekrar sorunu giderildi:** Ayrı büyük `Bugünün nöbetçi eczanesini resmî listeden öğrenin` başlık/01-03 kontrol bloğu çıkarıldı. Bunun yerine acil rehberinde **112** (acil ve ambulans) ve **184 SABİM** (sağlık sistemi bilgi, şikâyet ve iletişim; özel nöbetçi eczane hattı değildir) konulu farklı kartlar oluşturuldu. Mesai dışı eczane resmî Zonguldak Eczacı Odası bağlantısı korunurken ilçe ve filtre alanlarındaki nöbetçi eczane CTA tekrarları azaltıldı.
- **Kamu hastanesi yönlendirmeleri:** İl geneli 8 hastane için özel, birbirini tekrar etmeyen açıklamalar ve Zonguldak İl Sağlık Müdürlüğü resmî sayfaları. İlçe kartlarına ilgili hastane bağlantıları eklendi. Kilimli'de Atatürk Devlet Hastanesi Kilimli Semt Polikliniği ve İlçe Sağlık Müdürlüğü; Kozlu'da Bülent Ecevit Üniversitesi Hastanesi ve Atatürk Devlet Hastanesi Kozlu Semt Polikliniği gösterildi. Olmayan ilçe devlet hastaneleri uydurulmadı.
- **Görsel:** Orijinal eczane iç mekân görseli korunarak CSS ile daha canlı hale getirildi, üstüne binen koyu bordo örtü azaltıldı. Bordo `#a3263a` ve krem kart tasarım çizgisi korundu.
- **QA:** WordPress 1.0.3, gerçek masaüstü ve 390px mobil tarayıcıda denetlendi; 8 hastane kartının açıklamaları birbirinden farklı, 12 ilçe kurum bağlantısı, 8 ilçe, 3 eczane, üst-alt 3'er banner kartı, 21 konu ve filtreler korundu. Mobil tek sütun ve sıfır yatay taşma. PHP/JS syntax hatasız. Sağlık ve Tatil Planlayıcı bu eklentinin CSS/JS dosyalarını yüklemiyor. Sağlık/Medikal/Tatil Planlayıcı içeriğine müdahale edilmedi. Test `noindex,nofollow` ayarı korundu.
- **Geri alma:** WordPress Eklentiler panelinde sadece `hmt-pharmacies-zonguldak` devre dışı bırakılarak eski Eczaneler görünümü geri yüklenebilir; ortak il kısa kodu ve veritabanı kayıtları değiştirilmedi.

### Zonguldak Eczaneler 1.0.5 — Merkez Hastaneleri, İlgili Rehberler, Yeni Gerçek Kapak (24.11.2026)

- **WordPress:** `hmt-pharmacies-zonguldak` **1.0.5 aktif**; yalnız `/hmt-test/sehirler/zonguldak/?hmt_konu=pharmacies`. PHP/JS sözdizimi temiz. Klinik ve eczane işletme kayıtları veritabanında değiştirilmedi.
- **Kullanıcı düzeltmesi:** `ZONGULDAK MERKEZ · KAMU HASTANELERİ` ve `Merkezdeki kamu hastanelerine hızlı erişim` başlıklı ana hastane alanında **yalnız üç Merkez kurumu** bulunur: Atatürk Devlet Hastanesi, Zonguldak Kadın Doğum ve Çocuk Hastalıkları Hastanesi, Uzunmehmet Göğüs ve Meslek Hastalıkları Hastanesi. Altındaki küçük not: `Diğer ilçelerdeki hastaneler: İlçe hastaneleri ve sağlık kuruluşlarının resmî bağlantıları aşağıdaki Zonguldak İlçelerini Keşfet kartlarının içinde yer alıyor.` İlçe hastaneleri, Kilimli ve Kozlu dahil **kendi ilçe kartlarının içinde** kaldı. İşletme veya kurum isimlerinin dışa taşması ve bulunmayan ilçe devlet hastaneleri yok.
- **7 sağlık rehberi:** Medikal→medical, Sağlık→health, Özel Klinikler→private_clinics, Diş Sağlığı→dentistry, Psikoloji→psychology, Optikler→opticians, İşitme Cihazları→hearing_aids. Koyu ve okunabilir bordo-pembe geçişli kartlar, her kartta ayrı kısa tanıtım. Sağlık yanlışlıkla pharmacies self-link olarak bağlanmadı.
- **Giriş görseli:** Önceki bulanık eczane fotoğrafı değiştirildi. Yeni lisanslı gerçek eczane ortamı fotoğrafı WordPress medya #9727, `/wp-content/uploads/2026/11/hmt-zonguldak-eczaneler-kapak-gercek-13119975.jpg`, 1920×1280. Medya temsili; yerel gerçek Zonguldak işletmesinin görseli olduğu iddia edilmez. Desktop'ta yazıları solda, fotoğrafı sağ %73 alanda konumlandıran kontrollü geçiş; mobilde fotoğraf üstte. OG fotoğrafı aynı URL'ye eşlendi.
- **Genişlik:** 390px mobilde belge genişliği 375, 768px'te 753, 1440px'te 1425: hiçbirinde yatay sayfa taşması yok. Mobilde üçüncü taraf çerez çubuğunun ekrana sığması için yalnız Pharmacies altında sınırlama uygulandı.
- **QA:** Gerçek Firecrawl tarayıcıda 390/768/1440px viewport; ana 3 Merkez hastanesi, 8 ilçe/12 ilçe kurumu resmî bağlantısı, 7 rehber kartı, 3 mevcut eczane, 3+3 banner ve 21 konu doğrulandı. Ortak tasarım/tema/diğer hmt_konu görünümleri değiştirilmedi.
- **Kaynak arşivi:** `plugins/hmt-pharmacies-zonguldak/` PHP, JS, CSS, README, 10 SVG motifi, `dev/hmt-central-registry`; eklenti yedeği `hmt-pharmacies-zonguldak-1.0.5.zip`. Rollback: yalnızca ilgili WordPress eklentisini devre dışı bırak.

## Zonguldak Özel Klinikler — Premium 1.0.0 (24.11.2026)

- **Canlı kurulum:** WordPress test sitesi `/hmt-test/sehirler/zonguldak/?hmt_konu=private_clinics`, izole plugin `hmt-private-clinics-zonguldak` **1.0.0 etkin**. Ortak Zonguldak #6984 sayfa kısa koduna, hiçbir başka şablona ve işletme veri kayıtlarına yazım yapılmadı. **Kaynak** `plugins/hmt-private-clinics-zonguldak/` GitHub geliştirme dalında PHP/JS/CSS, README ve 10 SVG motifiyle arşivlendi.
- **Kullanıcının fotoğrafı:** `pexels-sparkphotopro-10711075.jpg` WordPress medya #9736, özgün kullanıcı yüklemesi. `/wp-content/uploads/2026/11/hmt-zonguldak-ozel-klinikler-giris-pexels-sparkphotopro-10711075.jpg`, 2048 × 1388. Fotoğraf girişte büyük, okunaklı sol bordo geçişle birlikte; sosyal OG kapak fotoğrafı da aynı dosya.
- **İçerik ve kapsam:** Onaylanan Medikal/Eczaneler/Sağlık premium marka çizgisi `#a3263a` bordo + krem ve Tienne başlık. Hero'da `İşletmeleri Keşfet` (`#hmtfood-list`) ve `İşletmeni Ücretsiz Ekle` (gerçek Directorist kayıt formu) butonları var. Giriş açıklaması ve mevcut ilçe filtresi **tek motifli panel**; 9 filtre düğmesinin aynı DOM elemanları taşınarak fonksiyon korundu.
- **Üç gerçek kayıt:** Özel Zonguldak Level Hastanesi (Merkez), Özel Ereğli Echomar Hastanesi ve Özel Ereğli Anadolu Hastanesi (Karadeniz Ereğli). **Yalnız ilk Merkezi Banner (3 işletme)** korunuyor; ikinci 3 kartlı banner *bu görünümden kaldırıldı*, kalıcı banner verisi silinmedi. `Bu konuyla ilgili ayrıntılı rehber` kapalı kutusu ve `Zonguldak İlçelerini Keşfet` alanı sadece Özel Klinikler'den kaldırıldı; ilçe filtresi kaldı, ilçe sayfası açılmadı. Footer ve 21 konu korundu.
- **Yeni farklı konular:** 8 klinik/uzmanlık alanı kartı; özel hastane/klinik farkı ve 4 kurum kontrolü; 3 ücret/SGK/sigorta kartı; 3 hasta hakları/mahremiyet/başvuru kartı; 4 resmî sağlık portalı (Zonguldak İl Sağlık Müdürlüğü özel hastane listesi, e-Nabız, MHRS *yalnız kamu randevusu için*, e-Devlet); SGK ayrı bilgi yönlendirmesi; **112 acil** ve **184 SABİM** birbirinden ayrılarak iki büyük kart; **8 açık SSS**; 7 ilgili sağlık kartı (Medikal, Sağlık, **Eczaneler**, Diş Sağlığı, Psikoloji, Optikler, İşitme Cihazları). Kurumların doğrulanmamış branşı, fiyatı veya anlaşması kesinmiş gibi yazılmaz. Sayfada kaynakça/dipnot gösterilmez.
- **SEO:** `Zonguldak özel klinikler` odak ifadesi başlıklarda/metinde; title `Zonguldak Özel Klinikler ve Özel Hastaneler Rehberi | HMT`. Konuya özel meta description, canonical, OG/Twitter, `CollectionPage` ve `BreadcrumbList/ItemList` JSON-LD. ThinkRank/Rank Math mükerrer meta açıklamalarını yalnız bu görünümde temizler. **Paylaşılan il post-meta focus keyword'u değiştirilmedi** (aksi hâlde 21 konu etkilenir). Test sitesi `noindex,nofollow` korunur; SEO'nun hazır olması indekslendiği anlamına gelmez.
- **Canlı kabul testleri:** 1440px masaüstü ve **390px mobil** gerçek ekran görüntüleri kontrol edildi. İkinci banner=0; orijinal ilk banner=3 kart; dizin=3 kurum; ilçe bölümü=0; kapalı rehber=0; klinik kartları=8; diğer rehber=7; FAQ=8; 21 konu korunmuş. Mobilde grid tek sütun, belge taşması yok. Filtre: Merkez=1, Karadeniz Ereğli=2, Tümü=3. Sağlık, Eczaneler ve Tatil Planlayıcı bu plugin CSS/JS varlıklarını yüklemiyor.
- **Geri alma:** WordPress `hmt-private-clinics-zonguldak` eklentisini devre dışı bırakın. Zonguldak kısa kodu ve veritabanı listeleri değiştirilmediğinden orijinal Özel Klinikler görünümü geri gelir. GitHub dev dalındaki kaynaklar WordPress'e otomatik deploy değildir.

### Özel Klinikler 1.0.1 düğme doğrulaması
- WordPress **1.0.1 aktif**. Kullanıcının belirttiği hero bağlantıları bire bir korundu: `İşletmeleri Keşfet → #hmtfood-list`, `İşletmeni Tanıt → /hmt-test/iletisim/`. Sayfa altındaki `İşletmeni Ücretsiz Ekle` ve `İşletme Girişi` bağlantıları ayrıca kaldı. Gerçek tarayıcıda ilk banner 3, ikinci banner 0, ilgili rehber 7, işletme 3, ilçe keşif 0, gömülü rehber 0 ve 21 konu 21 olarak doğrulandı. PHP/JS ve README GitHub ile eşlendi.

### Zonguldak Diş Sağlığı — izole tasarım 1.0.0 (24.11.2026)
- `?hmt_konu=dentistry` için `hmt-dentistry-zonguldak` WordPress eklentisi **aktif**. Ortak Zonguldak sayfa #6984 kısa kodu, diğer konu görünümleri ve Directorist işletme kayıtlarına yazım yapılmadı.
- Kullanıcı tarafından gönderilen `pexels-karola-g-6627716.jpg` (Smile + diş araçları) WordPress medya **#9741** olarak yüklendi ve hero/OG kapağa bağlandı. Onaylı bordo-krem renk, 11 motif, ayrı ilçe filtresiyle tek arama paneli.
- **Tek üst banner** ve asıl 3 işletme kayıt kartı korunur; ikinci banner, gömülü ayrıntılı rehber ve `Zonguldak İlçelerini Keşfet` bu görünümden kaldırılır. Footer ve 21 konuya kod müdahalesi yok.
- 8 diş hekimliği alanı, 4 hazırlık kontrolü, kamu ADSM ve doğrulanmış ilçe hastanesi diş birimleri, 3 hasta hakkı/güvenlik kartı, 4 resmî portal, 112/184, 8 SSS ve 7 ilgili sağlık rehberi (self-link yerine Özel Klinikler). Diğer ilçelerde kurum adı veya hizmeti uydurulmaz.
- **SEO doğrulama:** WordPress 200; başlık `Zonguldak Diş Sağlığı Rehberi | Klinikler ve Kamu Diş Merkezleri`, meta açıklama, URL'ye özgü canonical, kullanıcı görselini işaret eden OG image. Test `noindex,nofollow` korundu; ortak focus keyword post meta değiştirilmedi.
- **Test durumu:** Lokal PHP lint, JS syntax, CSS parser, ZIP integrity başarılı. WordPress ekran görüntüsü servisi 1440 ve 390 px için hazır döndü, ancak canlı tarayıcıda piksel/filtre tıklama testleri Firecrawl MCP günlük kredi engeli nedeniyle **yapılamadı**; doğrulanmış gibi raporlanmayacak. Canlı QA açık iş.
- **GitHub:** `plugins/hmt-dentistry-zonguldak/README.md` kapsamı/geri alma/QA ayrıntılarını içerir. **Kaynak PHP/CSS/JS GitHub'a henüz kopyalanmadı**; tam kaynak ve yükleme yedeği bu ChatGPT oturumunda `hmt-dentistry-zonguldak-1.0.0.zip` olarak hazır. WordPress eklentisini kapatmak sadece bu görünüme geri alım sağlar.

## Zonguldak Psikoloji — Premium 1.0.0 (24.11.2026)

- **WordPress testinde aktif:** `hmt-psychology-zonguldak` **1.0.0**, URL `/hmt-test/sehirler/zonguldak/?hmt_konu=psychology`. Kapsam yalnız Zonguldak ana sayfa #6984 + bu konu parametresi; diğer 21 konu, ortak shortcode, Directory işletme verileri ve banner kayıtları değiştirilmedi.
- **Giriş kapak:** Kullanıcının gönderdiği yeşil/beyaz beyin illüstrasyonu WordPress medya **#9743** (`hmt-zonguldak-psikoloji-hero-yesil-beyin.png`, 1300×650). Sol bordo metin geçişi; sağda orijinal görsel; mobilde üst görsel + altta bordo başlık düzeni. Orijinal materyalin klinik fotoğrafı olduğu ileri sürülmez.
- **Tasarım standardı:** Onaylanan `#a3263a` bordo/krem, Tienne başlık, 13 özgün/önceki sağlık kartlarıyla uyumlu SVG motif. Gerçek işletme sayısı mevcut `.hmtfood__card` düğümlerinden dinamik hesaplanır. İşleyen ilçe filtre düğmeleri taşınır; ayrı ilçe keşif alanı, kapalı 'Bu konuyla ilgili ayrıntılı rehber' kutusu ve **ikinci banner sadece bu görünümde kaldırılır**; ilk banner ve 21 konu bağlantısı korunur.
- **İçerik:** 8 psikolojik destek konusu, 4 ilk görüşme kontrolü, 3 mahremiyet/mesleki sınır kartı, kamu psikiyatri ve toplum ruh sağlığı hizmetlerine 3 doğrulanmış resmî bağlantı, 4 dijital sağlık portalı, 112 acil–184 SABİM ayrımı, 8 açık SSS ve 7 sağlık konu bağlantısı (Psikoloji kendisine linklenmez). Kullanıcıya ürün/tedavi garantisi, tanı veya ilaç önerisi verilmez; psikolog/danışman/psikiyatrist meslek ayrımı yapılır.
- **SEO:** `Zonguldak psikoloji` odak ifade; konuya özel title, meta açıklaması, canonical, OG/Twitter ve CollectionPage/BreadcrumbList/ItemList JSON-LD. Ortak şehir Rank Math focus keyword metası değiştirilmedi. Test ortamı **noindex,nofollow** korunur.
- **Kontroller:** PHP lint ve JavaScript syntax testi geçti. WordPress eklenti yükle/etkinleştir başarılı. `wpcom_rendered_page_get` psychology HTTP 200, doğru title/meta/canonical/OG kapak gösteriyor; Diş Sağlığı SEO'su ayrı ve bozulmamış. WordPress 1440 ve 390px screenshot capture `ready` döndü; fakat görsel pikselleri ve gerçek tıklama/taşma testleri Firecrawl kredi kısıtı nedeniyle henüz denetlenemedi. Bu *açık QA* işidir; 'tamamlandı' olarak kaydedilmez.
- **Kaynak envanteri:** `plugins/hmt-psychology-zonguldak/` altında PHP, JS, CSS, README ve 13 SVG motif tamamı `dev/hmt-central-registry` GitHub dalına kaydedildi. WordPress ile GitHub otomatik eşzamanlama yoktur.
- **Geri alma:** WordPress Eklentiler panelinde yalnız `hmt-psychology-zonguldak` eklentisini devre dışı bırakmak yeterli; veritabanı ve ana Zonguldak shortcode'u değişmedi.

### Psikoloji 1.0.1 — Tek işletme etiket düzeltmesi (24 Kasım 2026)
- WordPress `hmt-psychology-zonguldak` eklentisi 1.0.1 aktif. Yalnız `?hmt_konu=psychology` görünümündeki `zng-056.webp` kategori görselli işletme kartında eski `AYLIK ÜYELİK AVANTAJLARI` etiketi istemci tarafında `HELLO MY ÖNERİYOR` olarak değiştirilir. Diğer işletme kartlarının üyelik etiketleri, bannerlar, listeleme kayıtları ve ortak Zonguldak şablonu etkilenmez. PHP ve JS syntax kontrolleri temiz; WordPress kurulum/aktiflik doğrulandı. Görsel DOM testi tarayıcı hizmeti kredisi nedeniyle ayrıca doğrulanamadı. Geri alma: Psychology plugin önceki ZIP 1.0.0 sürümüne dönülebilir.

### Zonguldak 15 ana konu gezinmesi — Merkezî Kayıt 0.4.1 (24.11.2026)

- **Karar:** Zonguldak referansında 15 ana konu, Sağlık & Yaşam altında 7 alt rehber ve ayrıca Hastaneler bağlantısı. Core'un 21 anahtarlı çalışma kataloğu korunur. `hospital` 0.1.5 tasarım denemesidir, `hospitals` gerçek konu görünümüdür.
- **Kaynak incelemesi:** Açık denemede etkin `hmt-hospital-15-demo` 0.1.5'in çıktı HTML'i, 15 özgün inline SVG motifi, bağlantı listesi ve `assets/demo.css?ver=0.1.5` doğrulandı. Render edilen krem `#FFF8F4`, bordo `#A3263A`, Tienne ve kompakt kartlar temel alındı. WordPress eklenti kaynak editörü erişime izin vermedi. Etkin demo eklentisi değiştirilmedi.
- **Mevcut üreticiler:** Core entegre pilot ana sayfada `hmtip-topics` bölümünü sağlar. Zonguldak TR çıktısında Fotoğraf Bağlayıcı 0.2.4'ün `hmt-z-topicnav` işareti görüldü. Tasarım Merkezi 1.6.1 arşivinde `hmt_dc_reuse_core_topic_navigation()` aynı bölüme bağlanır. Konu sayfalarında çalışan ortak bölüm `hmtmotion-more-guides` kimliğini taşır. Ortak kayıt, doğrulanmış TR/EN sayfa kimliği ve 21 yerel legacy link üzerinden yalnız o gezinmeyi günceller.
- **Dosyalar:** `data/guide-navigation.json` sıra, 15 SVG ve sağlık ilişkisini; `assets/guide-navigation.css` tasarım değişkenlerini; `includes/class-hmt-guide-navigation.php` kapsam ve render kuralını tutar. `tests/wordpress-guide-navigation.php` yerel bağlantı, iki dil, tekrar ve çıktı sınırlarını test eder. [Kod commit'i](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/1a8e0da85bb92173f3628b64267e467704b925d1)
- **Uygulama:** Yalnız `/hmt-test` WordPress'te, Zonguldak TR/EN il kökleri ve kayıtlı konu görünümlerinde 0.4.1 etkin. Türkçe Sağlık'ın mevcut 7 rehberi ve Hastaneler bağlantısı aynen kullanılır. İngilizce Sağlık'ta eksik olan 7 rehber ve ayrı Hastaneler bağlantısı gezinme olarak eklenir. Bartın ve `hospital` demo rotası ortak stili yüklemedi.
- **Kabul:** 15 Türkçe ana konu, 7 sağlık alt konusu ve Hastaneler adresi değişiklikten önce ve sonra HTTP 200 döndürdü. Başlık, meta açıklaması, canonical ve robots aynı kaldı. Chrome'da 1440 ve 390 pikselde sırasıyla beş ve iki sütun, eşit yükseklik ve yatay taşma olmaması doğrulandı. Bir ortak gezinme, 15 SVG, sıfır fotoğraf ve eski 21 kartın tekrarlanmaması kontrol edildi. Gezilecek Yerler, Restoranlar, Konaklama ve Deniz & Plajlar'da iki banner alanı yerinde. Tatil Planlayıcı 30 gün seçeneği sundu ve üç günlük rota üretti. İzole WordPress testinde Planlayıcı, işletme, banner, footer ve SEO işaretlemesi gezinme dışında aynı kaldı.
- **Geri alma:** WordPress **Ayarlar → HMT Rehber Gezinmesi** seçeneğini kapatıp kaydedin. Varsa sadece etkilenen Zonguldak URL önbelleklerini yenileyin. Eski 21 konu bölümü yerleşik üreticiler üzerinden geri gelir. Core, Tasarım Merkezi, Banner, Directorist, Planner veya diğer il kayıtları için geri alma gerekmez.

### Zonguldak Optikler — Premium 1.0.1 (24 Kasım 2026)

- **Canlı WordPress kurulum:** `hmt-opticians-zonguldak` v1.0.1 etkin. Tek hedef `/hmt-test/sehirler/zonguldak/?hmt_konu=opticians` ve Zonguldak sayfa ID 6984. Ortak `[hmt_integrated_province]` kısa koduna, diğer 21 konuya, Directorist kayıtlarına veya banner yönetimi verisine doğrudan müdahale edilmedi.
- **Kapak:** Kullanıcının gönderdiği orijinal renkli gözlük fotoğrafı (Pexels Saliemolini), WordPress medya **ID 9747**, 2048×950, `/wp-content/uploads/2026/11/hmt-zonguldak-optikler-kapak-pexels-saliemolini-13430474.jpg`. Bu görsel hero ve OG/Twitter için ayarlandı; gerçek Zonguldak işletme fotoğrafı olduğu iddia edilmiyor.
- **Kayıtlı 3 optik işletmesi:** **Vural Optik, Zonguldak Karadeniz Optik ve CCA Optik**; özgün rehber adres/telefon/harita/kart öğeleri korunur. Tek koyu bordo optik banner (3 kart) kalır. Alt taraftaki 3 işitme cihazı kartlı ikinci banner sadece Optikler görünümünden çıkarılır. Turistik ilçe keşif bölümü ve gömülü ayrıntılı rehber kalkar; gerçek 9 seçenekli **ilçe filtresi** tek motifli panel içinde korunur. Hero butonları `İşletmeleri Keşfet` ve `İşletmeni Tanıt`; alttaki kayıt/giriş paneli ayrıca kalır.
- **Özgün içerik:** 8 optik cam/çerçeve/kontakt lens konusu, göz hastalıkları kamu başvuru bilgisi, 4 satın alma kontrolü, SGK görmeye yardımcı malzeme rehberi ve e-Devlet MEDULA Optik bilgi sorgulama, 3 bakım rehberi, 4 resmî portal, **112 ve 184**, 8 SSS, Optikler hariç 7 ilgili sağlık rehberi. Reçete, ürün uygunluğu, SGK ve ruhsat iddialarında resmî mevzuat esas alınır. Optisyenlik müessesesi hekim muayenesinin yerini almaz.
- **Tasarım:** Önceki Sağlık/Psikoloji/Diş Sağlığı premium çizgisi `#a3263a` bordo/krem, Tienne serif tipografi, gözlük-lens-güneş-ölçü-kılıf SVG motifleri, cihaz genişliklerine göre responsive kartlar; görsel orijinal yüksek çözünürlükte.
- **SEO:** Focus hedef `Zonguldak optikler` (yan kelimeler: Zonguldak gözlükçüler, Zonguldak optik mağazaları, Zonguldak gözlük camı). Canlı WordPress sunucu yanıtı **HTTP 200**, `Zonguldak Optikler ve Gözlükçüler | Cam, Çerçeve ve SGK Rehberi` title, optiğe özel meta description, `?hmt_konu=opticians` canonical, kullanıcı görseli OG, CollectionPage/BreadcrumbList JSON-LD; WordPress 1.0.1 eklenti sürümü aktif. Ortak il post-meta focus alanı değişmedi; mevcut `noindex,nofollow` test politikası korundu. Bu durum Google AdSense onayı veya indeks garantisi değildir.
- **QA sınırı:** PHP lint ve JS syntax başarılı; ZIP SHA-256 `dcd078007271c74d177ded072ed416cbdd0f0acf13edb4259dbcbb78a04bebf2`. WordPress screenshot hizmeti 1440px masaüstü ve 390px mobil ekran çıktısını hazır bildirdi; piksel bazında görsel kabul ve gerçek tıklama filtresi henüz doğrulanmadı, Firecrawl kredi sınırına takıldı. Psikoloji sayfasının sunucu SEO çıktısı ayrı sorguyla değişmeden doğrulandı.
- **Kaynak ve geri alma:** Tam deploy ZIP `hmt-opticians-zonguldak-1.0.1.zip` konuşma çıktısında; ayrıca PHP/JS/CSS ayrı indirilebilir kaynak olarak eklendi. GitHub `plugins/hmt-opticians-zonguldak/README.md` kaynak envanteridir; kod dosyalarının GitHub'a ayrı commit edildiği **iddia edilmez**. Geri almak için yalnız WP Eklentiler'den `hmt-opticians-zonguldak` eklentisini devre dışı bırak; ortak kısa kod ve veritabanı kayıtları eski hâlini korur.


### Zonguldak İşitme Cihazları — 1.0.0 (24 Kasım 2026)

- **WordPress kuruldu/aktif:** `hmt-hearing-aids-zonguldak` 1.0.0, hedef Zonguldak #6984 altında yalnız `?hmt_konu=hearing_aids`. PHP, CSS, JS ve tıbbi SVG motifleri izole eklentide. Ortak `[hmt_integrated_province province="zonguldak" lang="tr" layout="motion"]` kısa kodu ve diğer 21 konu içerikleri değişmedi.
- **Kullanıcı kapak görseli:** `/wp-content/uploads/2026/11/hmt-zonguldak-isitme-cihazlari-kapak.webp`, WP medya **9752** (1600×1000); hero + OG/Twitter. Ürünlere ait görsel temsilidir; Zonguldak işletmesi fotoğrafı olduğu iddia edilmez.
- **İşletmeler/bannerlar:** A Plus, Herkül ve Ramses işitme cihazı merkezlerinin orijinal Directorist verileri/3 kartı korunur. Yalnız **ilk mevcut Merkezi Banner** korunur (3 kart); alttaki Optikler temalı ikinci banner bu görünümde kaldırılır, kaydı silinmez. Eski gömülü rehber ve turistik 8 ilçe paneli kaldırılır; mevcut ilçe filtre düğümleri birleşik açıklama ve filtre paneline taşınır. Girişte İşletmeleri Keşfet/İşletmeni Tanıt, altta Ücretsiz Ekle/İşletme Girişi.
- **Yeni profesyonel konu içeriği:** 8 işitme cihazı türü/teknik uygulama başlığı (BTE, RIC, kanal içi, şarj-pil, gürültülü ortam, çocuk, bağlantı, programlama), KBB ve odyometri, 4 satın alma kontrolü, SGK 2026 sözleşmesi ve ÜTS, 3 bakım/takip kartı, 4 resmî sağlık portalı, 112/184 ayrımı, 8 açık soru-cevap, 7 farklı sağlık rehberi. KBB resmî kurum bağlantısı Zonguldak Atatürk Devlet Hastanesi; SGK anlaşması/stok/tedavi vaadi yok.
- **Tasarım ve SEO:** Onaylı bordo `#a3263a`, krem, tıbbi motifli hareketli kartlar. `Zonguldak işitme cihazı merkezleri` focus ifadesi içerikte; meta title `Zonguldak İşitme Cihazı Merkezleri | SGK ve Uygulama Rehberi`. Konuya özel description/canonical ve OG/Twitter, `CollectionPage`+`BreadcrumbList`+`ItemList`. Ortak WordPress post focus meta alanı değiştirilmedi. Test robots `noindex,nofollow` korunur.
- **Doğrulama:** PHP lint ve JS syntax temiz, ZIP eklenti olarak WordPress'e yüklendi ve etkin. Server-side sayfa HTTP 200, özgün SEO metadata ve kullanıcı görseli doğru. WordPress 1440px/390px görüntü servisi `ready`. **Canlı DOM filtre tıklama ve piksel düzeyinde son QA Firecrawl kredi sınırı nedeniyle yapılamadı.** Bu kontrol devam işi olarak kayıtlıdır. Eklenti ZIP SHA-256 `94156ddb1a1ca9e2057d3f99122ceed0763ae8ccaeac29e1643659fcde219ce2`.
- **Geri alma:** WordPress'te yalnız `hmt-hearing-aids-zonguldak` eklentisini kapat; Directory ve banner kaynak verileri değiştirilmedi. GitHub `plugins/hmt-hearing-aids-zonguldak/README.md` geliştirme envanteri; kaynak ZIP'in PHP/CSS/JS dosyalarının ayrıca commit edilmesi takip işidir.

### Medikal 1.2.6 — Yedi sağlık rehberi, iki yer değişikliği, işletme rozeti (24 Kasım 2026)

- **Canlı WordPress:** `hmt-medical-zonguldak` **1.2.6 aktif**. İzole kapsam yalnızca `?hmt_konu=medical` (Zonguldak sayfa #6984); ortak il kısa koduna, Directorist işletmelerine ve Central Banner verisine yazılmadı. Değişen dosyalar: `plugins/hmt-medical-zonguldak/assets/medical.js`, `assets/medical.css`, `hmt-medical-zonguldak.php` ve `README.md`.
- **İlgili sağlık rehberleri 4→7:** Sağlık (`health`), Eczaneler (`pharmacies`), Özel Klinikler (`private_clinics`), Diş Sağlığı (`dentistry`), Psikoloji (`psychology`), Optikler (`opticians`), İşitme Cihazları (`hearing_aids`). Medikal kendi linkini listelemez. 5–7. kartların özgün SVG tıbbi motifleri ayrı CSS ile tamamlandı.
- **Kullanıcı tarafından istenen fiziksel sıralama değişikliği:** Alt üçlü banner ile `MERAK EDİLENLER / Medikal ürün ararken sık sorulan sorular` alanı yer değiştirdi. `SAĞLIK REHBERLERİ` ile `ZONGULDAK · İŞLETMELER İÇİN` şeridi yer değiştirdi. Son sıra: **Alt Banner → Sağlık Rehberleri → İşletme Kayıt Şeridi → 21 Konu → SSS**. İki bannerın DOM düğümü yeniden yaratılmadan korunur; mevcut üst banner, altın üç işletmesi, 6 dizin kayıt ve 8 ilçe rehberi değişmez.
- **Medikal işletme listesi rozeti:** Yalnızca `.hmtfood__card .hmtfood__listing-label` alanında `AYLIK ÜYELİK AVANTAJLARI` veya `SPONSORLU TANITIM` görünen etiketler, yanlış ücretli/sponsor tanıtım izlenimi vermemek için `HELLO MY ÖNERİYOR` olarak kullanıcı talebiyle görünür metinde düzeltilir. Merkezi Banner üzerindeki kategori etiketleri ve WordPress ödeme/abonelik metaverileri aynen korunur. Diğer konu görünümlerine yayılmaz.
- **Test sonucu:** WordPress eklenti listesinde 1.2.6 aktif; sayfa HTTP 200, özgün title/meta description/canonical korunmuş; test sitesi `noindex,nofollow` aynı. PHP lint, JS syntax, 7 link ve bölüm sıra kodu statik kontrolleri geçti. 1440px masaüstü ve 390px mobil ekran görüntüsü hizmeti `ready` yanıtı verdi. **Canlı JavaScript DOM etkileşimi ve piksel düzeyi görsel kabul Firecrawl kredi limiti nedeniyle doğrulanmadı**; mutlaka ayrı kontrol edilecek.
- **Geri alma:** WordPress `hmt-medical-zonguldak` eklentisine `hmt-medical-zonguldak-1.2.5.zip` sürümünü geri yükle veya eklentiyi kapat. GitHub dev dalı otomatik dağıtım değildir.

### İlk yükleme ve Sağlık Rehberleri — 24.11.2026

**Yayın durumu:** `/hmt-test` üzerinde Merkezî Kayıt **0.4.2**. Sekiz Türkçe Zonguldak sağlık görünümünde ortak Sağlık Rehberleri kart stili etkin. PHP'ye tam taşıma ve genel ilk yükleme kabulü açık. [Kod ve testler](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/d5a3f88f8107a402e9e4392846ff2adb3c23449f)

#### Kapsam ve kaynaklar

| Alan | Kaynak ve durum |
| --- | --- |
| 15 ana konu | `places`, `holiday_planner`, `events`, `restaurants`, `accommodation`, `beaches`, `transport`, `history`, `shopping`, `education`, `health`, `economy`, `municipality`, `sports`, `about`. `hmt-central-registry/data/guide-navigation.json` gezinme sırasını ve sağlık ilişkisini tutar. |
| Sağlık alt rehberleri | `medical`, `private_clinics`, `pharmacies`, `dentistry`, `psychology`, `opticians`, `hearing_aids`. Ana liste ile toplam 22 konu görünümü. `hospitals` gerçek ek görünüm, `hospital` etkin 0.1.5 demo. İl kökü ayrı. |
| İlk HTML | Central Core **5.3.5**, `hmt-integrated-pilot.php` içindeki `hmt_integrated_province` ve `topic_route_content()`. `hmt-design-center` **1.6.1** ortak motif ve tasarım katmanı. Fotoğraf Bağlayıcı **0.2.4** ve Konu Rehberi Köprüsü **1.3.2**. Gezinti çıktısı Merkezî Kayıt'ta sunucuda değiştirilir. |
| Sağlık tasarım katmanları | Sağlık **1.0.2**, Medikal **1.2.6** + Live Fix **1.0.1**, Eczaneler **1.0.6**, Özel Klinikler **1.0.1**, Diş **1.0.0**, Psikoloji **1.0.1**, Optikler **1.0.2**, İşitme **1.0.0** aktif. Yeni CSS bu üreticilerin mevcut bölüm kimliklerine bağlanır. |
| Vitrin ve kayıt | Merkezi Banner **0.4.4** vitrin yuvası, tipi ve ücretli doğrulaması. Rezervasyon Motoru **0.1.1** ayrı takvim. Directorist **8.12** işletme verisi. Polylang **3.9.2**, Rank Math **1.0.282**, LiteSpeed Cache **7.9.3**. |

#### İlk yükleme kanıtı ve kalan iş

- Sağlık, Medikal, Eczaneler, Özel Klinikler ve Psikoloji'nin eşleşen GitHub kaynaklarında CSS başta, yerel betikler footer'da yükleniyor. Betikler `DOMContentLoaded` sonrasında `body.classList.add` ile premium stilleri etkinleştiriyor, kart/SSS oluşturuyor ve ilgili sayfalarda banner konumlandırıyor. Sağlık, Medikal ve Diş sunucu yanıtı ile tarayıcı DOM karşılaştırmasında ortak rehber başlıkları tarayıcıda sonradan görünüyor. Medikal'de bir ara örnekte altı bağlantı görüldü, son DOM'da Psikoloji dahil yedi bağlantı doğrulandı.
- Astra özgüllüğü, tarayıcı önbelleği, LiteSpeed, lazy-loading veya yazı tipi ağ zamanlamasının tüm konulara etkisi ölçülmüş değildir. Tasarımın bütün 24 varyantında soğuk/yavaş film şeridi, Lighthouse ve CLS kabulü açık. Genel FOUC çözümü yayınlanmadı.
- Sonraki değişiklik, sürüm bazında mevcut JS'nin ürettiği statik HTML'yi ilgili PHP render kancasına taşımalı ve JS'yi aynı DOM üzerinde etkileşime indirmeli. Önce ham HTML ve tamamen oturmuş DOM farkları kaydedilmeli. Görsel, banner ve kayıt düğümlerini değiştirmeden tam kapsam denetimi yapılmalı. Sayfa gizleme kullanılmadı.

#### Uygulanan ortak görünüm

- `includes/class-hmt-health-design.php` merkezî kayıttan doğrulanmış il/dil ve sağlık konu kimliğiyle kapsamı seçer. WordPress başlangıç noktası yalnız Zonguldak TR ile sınırlı. `assets/health-guides.css` renk, çerçeve, tipografi, kart ve responsive kurallarını yönetir. `class-hmt-guide-navigation.php` mevcut ayarlar ekranına bağımsız geri alma anahtarını ekler.
- Referans Diş kartı ölçümleri: 142° `#f0d2d8 → #dcafbc → #d2a0af`, 16 px köşe, `#c28b9b` kenar, `#572538` başlık, `#593b48` açıklama, Tienne ve 0 5px 18px gölge. Bölümlerin mevcut özgün SVG ve içerikleri korunur.
- Chrome: Diş Sağlığı 1440/768/390 px, sırasıyla 4/2/1 sütun ve 0 yatay taşma. Sekiz TR sağlık görünümünde 390 px ortak renk/çerçeve ve kendine bağlantı olmaması doğrulandı. Sağlık ana sayfası yedi rehber ve ek Hastaneler bağlantısını koruyor. Önce Gezilecek Yerler, sonra Tatil Planlayıcı ve Bartın kontrolünde yeni CSS yüklenmedi. Planlayıcı 30 gün seçeneği ve üç günlük rota verdi. Gezilecek Yerler ve Planlayıcı'da iki banner alanı görüldü.
- `tests/source-compatibility.php` sekiz sağlık kapsamını, demo/Hastaneler ve Planlayıcı istisnalarını, başka il veya dil uyuşmazlığını doğrular. PHP lint, ZIP kontrolü, katalog testi ve Core/Design Center/Fotoğraf Bağlayıcı uyumluluk paketi geçti.
- Geri alma: WordPress **Ayarlar → HMT Rehber Gezinmesi** altında yalnız **Zonguldak Türkçe Sağlık Rehberleri ortak kart görünümünü kullan** işaretini kaldır. 15 ana konu ayarı ayrı kayıt olarak kalır. Paket düzeyinde önceki 0.4.1 kaynak referansı [önceki commit](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/1a8e0da85bb92173f3628b64267e467704b925d1).

#### Medikal etiketleri ve kaynak yedeği

| Directorist ID | Banner alanı | Panel ücretli doğrulaması | Mevcut listede görünen |
| --- | --- | --- | --- |
| 9194 Hacettepe | Üst 2. kart, sponsor alanı | İşaretsiz | Ücretli Tanıtım |
| 9195 Ereğli Medikal | Üst 3. kart, aylık alan | İşaretsiz | Aylık Tanıtım |
| 9197 Kardeşler | Alt 2. kart, sponsor alanı | İşaretsiz | Ücretli Tanıtım |

- Banner ekranında bu üçü **Alanı** ekiyle gösteriliyor. İncelenen rezervasyon tablosunda kayıt satırı yoktu. Yuva tipi tek başına sözleşme, ödeme veya Directorist üyeliği belirtmez. Listede ekin düşmesi, alanı doğrulanmış ticari statü gibi gösterebilir. 1.2.7 dalı işletme adına göre etiket değiştiriyor. Eşleme için işletme ID'si, il/konu/yerleşim, editoryal öneri ve doğrulanmış ücretli durum ayrı taşınmalı. Gerçek sponsor açıklaması görünür kalmalı. Etiket ve rezervasyon verisi değiştirilmedi. [Medikal 1.2.7 taslağı](https://github.com/duranberna1993-cmyk/hello-my-turkiye/tree/fix/zonguldak-medical-badges-purple-20261124/plugins/hmt-medical-zonguldak)
- Mavi görsel ve Live Fix etkin korunuyor. 1.2.7 birleşimi dağıtılmadı. Kurulu Optikler **1.0.2** ile bulunan **1.0.1** ZIP farklı. Diş **1.0.0** ve İşitme **1.0.0** arşivleri bulundu fakat kaynak aktarımı DNS hatasıyla tamamlanamadı. Etkin dosyalarla doğrulanmış tam PHP/CSS/JS/SVG yedekleri henüz GitHub'a alınmadı. Güncel Optikler ve Live Fix kaynakları da açık.

## Zonguldak ilk açılış — Sağlık ana rehberi 1.1.0 (24 Kasım 2026)

### 1. Başlangıçta mevcut sistemin durumu

Test ortamında Core 5.3.5, Tasarım Merkezi 1.6.1, Merkezî Kayıt 0.4.2, Merkezi Banner 0.4.4 ve Directorist 8.12 etkin. `hmt_integrated_province` ve Core konu rotası temel HTML'yi üretiyordu. Sağlık 1.0.2'nin `assets/health.js` dosyası DOMContentLoaded sonrasında mevcut bölümü değiştiriyor, görseli, ilçe kartlarını, SSS ve rehberler alanını ekliyordu. Optikler 1.0.2, İşitme 1.0.0, Diş 1.0.0 ve Medikal 1.2.6 + Live Fix 1.0.1 etkin.

### 2. Değiştirilen dosyalar ve eklentiler

Mevcut `plugins/hmt-health-zonguldak` eklentisi 1.1.0. Giriş PHP dosyası sürümü ve test ortamını seçer. `first-render.php` Core kabuğunda sınırlı dönüşümü, `health-sections.json` taşınan statik içerik ve bağlantıları, `tests/first-render.php` HTML regresyonlarını tutar. Mevcut CSS, SVG ve uyumluluk betiği korunur. Merkezî Kayıt 0.4.2 sürümü ve ortak sağlık CSS'i bu turda değiştirilmedi.

### 3. Tamamlanan düzeltmeler

Türkçe Sağlık ana rehberi `?hmt_konu=health` için hero, ana içerik, mevcut seçkiler, ilçeler, ilgili rehberler, SSS ve kayıt alanı ilk PHP yanıtına taşındı. Eski oluşturma betiği başarılı yanıttan kaldırılıyor. İlçe ve SSS'nin yerel HTML açılır kart işlevleri devam ediyor. Tanınmayan Core kabuğunda eski işleyiş korunur. İnceleme sekiz sağlık görünümünde devam etti. Eczanelerde Zonguldak Eczacı Odasına giden nöbet bağlantısı ve 9199/9200/9201 sahiplenme bağlantıları görüldü. Üç işletmenin adres ve ruhsat kayıtları harici kaynaklarla tek tek eşleştirilmedi. Mevcut ticari işaretlere yazılmadı. [Resmî nöbet listesi](https://www.zeo.org.tr/nobetci-eczaneler) · [Eczane reklamı hakkında meslek odası açıklaması](https://www.izmireczaciodasi.org.tr/duyuru/eczacilarimizin-sosyal-medya-ve-internet-kullanimi-hakkinda-7199)

### 4. Her sayfanın test sonuçları

| Zonguldak görünümü | İlk HTTP yanıtı | Chrome notu |
| --- | --- | --- |
| `İl kökü` | 200 | Bu turda görsel açılış testi yapılmadı. |
| `places` | 200 | 390 px regresyon. İki banner, ortak gezinme ve footer var. Sağlık SSR işareti yok. |
| `holiday_planner` | 200 | 390 px regresyon. 30 seçim var. 1 ve 30 günlük plan oluşturuldu; gezinme ve iki banner korunuyor. |
| `events` | 200 | Bu turda görsel açılış testi yapılmadı. |
| `restaurants` | 200 | Bu turda görsel açılış testi yapılmadı. |
| `accommodation` | 200 | Bu turda görsel açılış testi yapılmadı. |
| `beaches` | 200 | Bu turda görsel açılış testi yapılmadı. |
| `transport` | 200 | Bu turda görsel açılış testi yapılmadı. |
| `history` | 200 | Bu turda görsel açılış testi yapılmadı. |
| `shopping` | 200 | Bu turda görsel açılış testi yapılmadı. |
| `education` | 200 | Bu turda görsel açılış testi yapılmadı. |
| `health` | 200 | 1440/768/390 px. 8 ilçe, 10 SSS, 7 sağlık bağlantısı + Hastaneler; ilçe ve SSS tıklamaları geçti. |
| `economy` | 200 | Bu turda görsel açılış testi yapılmadı. |
| `municipality` | 200 | Bu turda görsel açılış testi yapılmadı. |
| `sports` | 200 | Bu turda görsel açılış testi yapılmadı. |
| `about` | 200 | Bu turda görsel açılış testi yapılmadı. |
| `medical` | 200 | 390 px. 7 bağlantı, 2 banner, 6 dizin kaydı. İlk çıktı JS dönüşümü sürüyor. |
| `private_clinics` | 200 | 390 px. 7 bağlantı, 1 banner, 3 dizin kaydı. |
| `pharmacies` | 200 | 390 px. 7 bağlantı, 8 ilçe, 2 banner, 3 dizin kaydı ve üç kayıt kimliğine bağlı sahiplenme bağlantısı. |
| `dentistry` | 200 | 390 px. 7 bağlantı, 1 banner, 3 dizin kaydı. |
| `psychology` | 200 | 390 px. 7 bağlantı, 1 banner, 3 dizin kaydı. |
| `opticians` | 200 | 390 px. 7 bağlantı, 1 banner, 3 dizin kaydı. |
| `hearing_aids` | 200 | 390 px. 7 bağlantı, 1 banner, 3 dizin kaydı. |
| `hospitals` | 200 | Bu turda görsel açılış testi yapılmadı. |
| `hospital` | 200 | Bu turda görsel açılış testi yapılmadı. |

Sekiz sağlık görünümündeki 390 px örneklerinde yatay taşma yok. Yedi alt rehberin her birinde 7 sağlık bağlantısı ve kendine bağlantı olmaması doğrulandı. Alt rehberlerde test sırasında mevcut sayfa oluşturma betiği hâlâ yüklendi. PHP lint, ZIP bütünlüğü ve yerel WordPress ile dokuz ilk-çıktı testi geçti.

### 5. İlk yükleme performans bulguları

Sağlık ham sunucu çıktısı 27 başlıktan 85 başlığa geçti. Eski ikinci Sağlık başlığı yerine ilk yanıtta özgün hero ve konu metni geldi. Chrome 1440/768/390 px'de SSR işaretini ve eski sağlık betiğinin bulunmadığını doğruladı. Başlık, meta açıklaması, canonical ve robots aynı kaldı. Bu ölçüm CLS değildir. WordPress laboratuvar aracı self-hosted Jetpack sitesini desteklemedi. Yerel Chrome geliştirici araçları için bilgisayar yetkisi verilmediğinden Lighthouse, yavaş ağ ve ilk kare kaydı alınamadı.

### 6. Korunan özellikler

Tatil Planlayıcı'nın 1 ve 30 günlük sonuçları, Gezilecek Yerler ve Planlayıcı bannerları, footer, ortak navigasyon ve Sağlık ana rehberinin sekiz ilçe kartı kontrol edildi. İngilizce Sağlık ve Bartın yanıtlarında yeni PHP işareti bulunmadı. İşletme, banner yuvası, üyelik, rezervasyon veya tarih verisine yazım yapılmadı. Yayın yalnız `/hmt-test` için.

### 7. Kalan teknik sorunlar

Zonguldak'ın diğer konu görünümlerinin PHP'ye taşınması ve her biri için film şeridi/CLS kabulü açık. Medikal 1.2.7 taslağı ve Live Fix birleştirilmedi. 9194, 9195 ve 9197'nin önceki denetimde boş olduğu görülen doğrulama kutularına dayanarak ücretli statü ilan edilmemeli. Kimlik bazlı etiket sağlayıcısı henüz devrede değil. Optikler 1.0.2 ve Live Fix 1.0.1 tam kaynakları bulunamadı. Diş ve İşitme ZIP'leri bulundu fakat aktarım yeniden DNS hatasına takıldı. Kaynaklar doğrulanana kadar bu paketler değiştirilmedi.

### 8. Geri alma yöntemi

Sağlık 1.0.2 dosyalarının GitHub blob kimlikleri doğrulandı ve ZIP yeniden oluşturuldu. SHA-256: `5f2af3cfa03b7097df33cd6ea667a7736b0e600bef2838153df321f5fddd15fa`. Geri dönüşte aynı eklentiye 1.0.2 yüklenir. Alternatif olarak `HMT_HEALTH_LEGACY_RENDER` sabiti `true` yapılır. Gerektiğinde yalnız Sağlık adresi önbelleği yenilenir. [1.0.2 tam kaynak](https://github.com/duranberna1993-cmyk/hello-my-turkiye/tree/17fdf86fcbfd7b6d5f544e0613af6a33793dde9c/plugins/hmt-health-zonguldak)

### 9. Sonraki çalışma için öncelikler

Eczaneler, Özel Klinikler ve Psikoloji'nin eşleşen kurulu kaynaklarıyla ilk sunucu çıktısı ve mevcut DOM'ı karşılaştır. Statik parçaları PHP'ye taşırken dinamik filtreleri aynı düğümlere bağla. Medikal'i geçici katmanın tam yedeğiyle birleştir. Diğer konuları kendi motif ve dinamik davranışlarına göre ayrı doğrula. Eczaneler için sponsor katmanı eklemeden önce mevzuat ve uygulama kapsamını teyit et. 81 il geneline etkinleştirme ve canlı yayın ayrı onaya bağlı.

### 10. Commit bağlantıları

[Sağlık 1.1.0 PHP uygulaması ve testleri](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/519b98790a87a43dd9020a9d0c11957386281f51) · [Önceki 0.4.2 devir kaydı](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/17fdf86fcbfd7b6d5f544e0613af6a33793dde9c)

## Zonguldak sağlık alt rehberleri — ilk HTML, ikinci aşama (24 Kasım 2026)

### Çalışma durumu

Merkezî Kayıt **0.4.3**, Eczaneler **1.0.7**, Özel Klinikler **1.0.2** ve Psikoloji **1.0.2** sürümleri `/hmt-test` üzerinde etkin. Sağlık ana rehberi **1.1.0** önceki sürümüyle etkin. Canlıya dağıtım onayı yoktur.

| Görünüm | İlk HTML ve son DOM karşılaştırması | Chrome 1440 / 768 / 390 px |
| --- | --- | --- |
| Eczaneler | Önce genel “Eczaneler” kapağı ve temel Core dizini geliyordu. Yeni yanıtta onaylı kapak, nöbetçi eczane, resmî bağlantılar, SSS ve ilçe metinleri sunucuda hazırlanıyor. Üst ve alt vitrin ile sekiz ilçe kartı mevcut. | Üç genişlikte yatay taşma yok. Üç kayıt göründü. Merkez filtresi iki kayıt gösterdi, Tümü üç kaydı geri getirdi. İlçe özeti açıldı. Eczacı Odası ve sahiplenme URL’leri doğrulandı. |
| Özel Klinikler | Onaylı fotoğraf ve kapak, kuruluş türleri, SGK, hasta hakları ve SSS ilk yanıtta. Üç mevcut hastane ve üst vitrin korunuyor. Alt vitrin ile ayrı Core ilçe bölümü önceki son DOM’da görünmüyordu. | Üç genişlikte yatay taşma yok. Merkez filtresi bir, Tümü üç kayıt gösterdi. Yedi sağlık geçişi ve footer görüldü. |
| Psikoloji | Onaylı yeşil kapak, kayıt sayısı, kamu bağlantıları, mahremiyet, SSS ve işletme bölümleri ilk yanıtta. Üst vitrin ve üç kayıt korunuyor. | Üç genişlikte yatay taşma yok. Merkez filtresi iki, Tümü üç kayıt gösterdi. Yedi sağlık geçişi ve footer görüldü. Üç kartın görünen mevcut etiketleri aynı kaldı. |
| Diş Sağlığı | İlk yanıtta genel kapak ve Core başlıkları geliyor. Son tarayıcı görünümünde `dentistry.css/js?ver=1.0.0` çalışıyor. | Şu aşamada yalnız mevcut görünüm gözlemi. SSR kabulü bekliyor. |
| Optikler | İlk yanıtta genel kapak ve Core başlıkları geliyor. Son tarayıcı görünümünde `opticians.css/js?ver=1.0.2` çalışıyor. | Şu aşamada yalnız mevcut görünüm gözlemi. SSR kabulü bekliyor. |
| İşitme Cihazları | İlk yanıtta genel kapak ve Core başlıkları geliyor. Mevcut tarayıcı görünümü açıldı. | SSR kabulü bekliyor. |
| Medikal | İlk yanıtta genel kapak ve Core başlıkları geliyor. Tarayıcıda ana eklentinin `medical.css/js?ver=1.2.6` kaynakları görülüyor. WordPress listesinde Live Fix 1.0.1 ayrıca etkin. | SSR ve iki katmanın birlikte kabulü bekliyor. |

İlk üç sayfada oturumsuz WordPress yanıtındaki başlıklar ve tarayıcıdaki rehber işareti ayrı ayrı kontrol edildi. Chrome, üçünde de eski konu oluşturma betiği yerine Core’un `zonguldak-food.js` etkileşim betiğini yükledi. Her sayfada tek ortak gezinme ve footer görüldü. Kurulumun bu üç alt sayfada daha önceden gösterdiği 15 ana kart ve sağlık alanlarındaki yedi geçiş yerinde kaldı. 21 konu kataloğu bu çalışmada değiştirilmedi. Sağlık 1.1.0’ın sunucu işareti, Gezilecek Yerler’in kapağı, Gezilecek Yerler ve Tatil Planlayıcı’nın gezinti ve footer alanları doğrulandı. Tatil Planlayıcı gerçek tarayıcıda hem 1 hem 30 günlük plan üretti.

PHP sözdizimi ve DOM’lu PHP 8.3 örnekleri üç görünümde geçti. Örnekler Core kartının, filtre düğmesinin, banner URL’sinin, ortak gezinmenin ve footer’ın tek kopya kalmasını; eczane sekiz ilçe detayını; psikoloji kayıt sayısını; farklı Core yapısında mevcut çıktının geri dönmesini ve işlemin tekrarlanabilirliğini kapsıyor. Yavaş ağ, ilk kare videosu, Lighthouse/CLS ve tam konsol taraması bu turda ölçülmedi. İlk HTML kontrolü, ölçülmüş sıfır CLS anlamına gelmez.

### Uygulama ve devam noktaları

- [Ortak PHP bileşeni](hmt-central-registry/includes/class-hmt-health-first-content.php) içindeki `register()` ve `render()` ile başlayın. Geç `the_content` filtresi yalnız `/hmt-test` ve Zonguldak TR konu eklentileri eşleştiğinde Core rehber parçasını HTML DOM olarak işler. Statik bloklar konu eklentilerindeki `first-render.json` dosyalarından gelir. Mevcut Core işletme kartları, filtre düğmeleri ve banner düğümleri yeniden üretilmeden kullanılır. Başarılı çıktıdan sonra yalnız konuya ait eski oluşturma betiği kuyruktan çıkarılır. Beklenen yapı veya DOM desteği yoksa eski çıktı ve betik devrede kalır.
- [Eczaneler](plugins/hmt-pharmacies-zonguldak/first-render.json), [Özel Klinikler](plugins/hmt-private-clinics-zonguldak/first-render.json) ve [Psikoloji](plugins/hmt-psychology-zonguldak/first-render.json) dizinlerinde veri, eklenti girişi ve mevcut CSS seçicilerinin sunucu işaretine de uygulanması değişti. Motif dosyaları ve eski çalışma betikleri yerinde duruyor. `php hmt-central-registry/tests/health-first-content.php` ile başlayın.
- [Sağlık 1.1.0](plugins/hmt-health-zonguldak/first-render.php) teknik denetimi. `apply()` ve `span()` son yanıt tamponunda bilinen etiket sınırlarını buluyor. Niteliklerde WordPress HTML Tag Processor kullanılsa da bölüm seçimi, tema ve eklentilerin son HTML yapısına bağlı. Yeni alt rehber bileşeni tam yanıt tamponunu kullanmıyor. Sağlık 1.1.0, bu üç görünümün dönüşümü sırasında değiştirilmedi. Sağlık ana rehberini taşımadan önce `plugins/hmt-health-zonguldak/tests/first-render.php` sonuçlarını ve mevcut bölüm sırasını yeni bileşenle karşılaştırın.
- Diş ve İşitme **1.0.0** ZIP kayıtları bulundu. Arşiv baytlarının önceki aktarımı DNS erişimi nedeniyle tamamlanmadı. Bu turda WordPress kaynak düzenleyicisi erişimi reddetti. Optikler arşivindeki **1.0.1**, etkin **1.0.2** yerine kullanılamaz. Medikal **1.2.6** PHP/CSS/JS/SVG kaynakları başlangıç GitHub sürümünden doğrulandı. Live Fix **1.0.1** tam kaynak arşivi ve iki katmanın davranış karşılaştırması açık. Etkin paketlerin dosya listelerini ve SHA-256 değerlerini alıp ardından Diş, Optikler, İşitme ve Medikal sırasıyla `render()` uyum testini genişletin. Medikal eklentilerini yedek ve tarayıcı kabulünden önce birleştirmeyin veya kapatmayın.
- Soğuk 390/768/1440 px açılışları ağ kısıtlaması ve ilk kare kaydıyla tekrarlayın. Lighthouse/CLS raporunu ekleyin. Diğer illeri, İngilizce görünümleri ve canlı WordPress’i kapsama almayın.

### Geri alma ve GitHub

`/hmt-test` üzerinde yalnız sorunlu konu eklentisini aşağıdaki başlangıç revizyonundaki aynı dizinden ZIP olarak paketleyip üzerine kurun. Eczaneler **1.0.6**, Özel Klinikler **1.0.1**, Psikoloji **1.0.1**. Ortak katmanı topluca geri almak gerekirse Merkezî Kayıt **0.4.2** paketini geri yükleyin. Konu eklentileri ortak PHP sınıfı bulunmadığında eski betiklerini kullanır. GitHub için değişikliği yeni bir `git revert` commit’iyle geri alın.

- [Yedek alınan başlangıç revizyonu](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/c9649471f3d056d13507188d1f9c8e602863538c)
- [İlk sunucu yanıtı kod commit’i](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/14ec7060fb54803bc7addea93b12e7484740d2b9)

## Üçüncü aşama — kullanıcı isteğiyle durdurulan çalışma (24 Kasım 2026)

Çalışma yalnız `/hmt-test` üzerinde yürütüldü. Canlıya dağıtım onayı yoktur. Kullanıcı çalışmanın burada durmasını ve kendisi “devam” dediğinde sürdürülmesini istedi.

| Görünüm | Etkin sürüm ve kabul durumu |
| --- | --- |
| Diş Sağlığı | **1.0.1 etkin ve test edildi.** Onaylı kapak ve rehber bölümleri ortak PHP çıktısında. Chrome 1440, 768 ve 390 px genişliklerinde yatay taşma görülmedi. Her genişlikte üç mevcut işletme, üst banner, aynı kapak, 15 kartlık mevcut ortak gezinme ve footer gözlendi. Merkez filtresi seçildi, Tümü ile geri alındı. Üç sahiplenme URL’si ve işletme etiketi önceki görünümle eşleşti. |
| Optikler | **1.0.3 yüklemesi durdurma mesajından önce başlatıldı ve WordPress etkin olduğunu bildirdi.** PHP örnek testi geçti. Gerçek tarayıcı kabulü yapılmadı. İlk devam adımı bu sürümün tarayıcı kontrolüdür. Sorun varsa doğrulanmış **1.0.2** ZIP’ini geri yükleyin. |
| İşitme Cihazları | **1.0.0 etkin.** `first-render.json` ve **1.0.1** aday paketi hazır. PHP örnek testi geçti. Yükleme ve gerçek tarayıcı kabulü bekliyor. |
| Medikal | **1.2.6** ve **Live Fix 1.0.1** etkin. İki etkin kaynak yedeklendi ve karşılaştırıldı. Birleşik render tamamlanmadı. |
| Sağlık ana rehberi | **1.1.0 etkin.** **1.1.1** adayında gövde dönüşümü Merkezî Kayıt 0.4.4'e bağlandı. PHP örnek testi geçti. Mevcut SEO tamponu ve gerektiğinde 1.1.0 gövde dönüşümü geriye uyumluluk için kodda duruyor. Aday yüklenmedi. |
| Önceki üç görünüm | Eczaneler **1.0.7**, Özel Klinikler **1.0.2**, Psikoloji **1.0.2** için PHP regresyon örnekleri geçti. Konu eklentileri yeniden dağıtılmadı. Merkezî Kayıt **0.4.4** testte etkin. |

### Etkin kaynak yedekleri

| Etkin kaynak | Dosya | ZIP SHA-256 |
| --- | ---: | --- |
| Diş Sağlığı 1.0.0 | 15 | `45e97c8000cfbaea6d7e536dfef3ac8a28ee3872e9cf3b80a06678fcf7f1ad69` |
| Optikler 1.0.2 | 22 | `289198cce5f16c25f068d6dca9b3ec56d0b549fda48b254a931b147c86cccda3` |
| İşitme Cihazları 1.0.0 | 25 | `13388e8d00937c2aae3a80accdda7d0d08189b8a00b6a88e9ba0ffd65ffc13df` |
| Medikal 1.2.6 | 15 | `979ed23fadc654820c5273b7a57c122697826d1cf4db21bfdf82e098d2d6d989` |
| Medikal Live Fix 1.0.1 | 2 | `f25cb5c4774b3ac362205d5cb9b932ca04c5ac8924067865330f5a025cccca7c` |

Aktif eklenti başlıkları ve 79 dosyanın ayrı SHA-256 değerleri test sunucusundan alınan ZIP’lerle karşılaştırıldı. ZIP’ler bilgisayarın İndirilenler klasöründe `*-staging.zip` olarak bulunur. Dosya manifesti [reference/hmt-health-staging-sha256.json](reference/hmt-health-staging-sha256.json) yolunda, değişmemiş kaynaklar [yedek commit’inde](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/1b0a41feb1697a6420ecba34b1f4fd3a2cd97255). Yöneticiye ve test adresine bağlı geçici indirme aracı, iş bittikten sonra Merkezî Kayıt paketi değiştirilerek kaldırıldı.

### Devam ve geri alma

1. Optikler 1.0.3’te üç ekran genişliğini, erişilebilir filtreyi, optik işletmelerin mevcut etiket ve bağlantılarını, üst banner’ı ve ilk HTML ile son DOM eşleşmesini doğrulayın. Sonra İşitme adayı 1.0.1’e geçin. Ortak motor `hmt-central-registry/includes/class-hmt-health-first-content.php`, ilk test `php hmt-central-registry/tests/health-first-content.php`.
2. Medikal 1.2.6 onaylı ana içeriği, motifleri, dinamik filtre gruplarını, ilçe kartlarını ve banner sırasını sağlar. Live Fix 1.0.1 mavi kapağı, yedi rehber başlığının görsel stilini ve üç gösterim etiketini sonradan ekler. Tarayıcıda #9194 ve #9197 “ÜCRETLİ TANITIM”, #9195 “AYLIK TANITIM” görünüyordu. Bu metinler Live Fix’in işletme adı eşlemesinden geliyor ve ödeme kanıtı oluşturmuyor. Birleşik sürümde kalıcı ve doğrulanmış kimlik kaynağıyla çalışın. Ücret kaydı teyit edilene kadar tarafsız rehber etiketi kullanın. Eski katmanı tam işlev kabulünden sonra kapatın.
3. Sağlık 1.1.1 için 1.1.0 ile bölüm sırasını, kapak, sekiz ilçe, yedi sağlık geçişi, SSS, footer ve SEO değerlerini karşılaştırın. Ardından yavaş ağ, ilk kare, Lighthouse/CLS, konsol, telefon ve yol tarifi bağlantılarını tamamlayın. Bu oturumda bu ayrıntılı ölçümlere kabul verilmedi.
4. Geri alma için yalnız ilgili eklentiyi doğrulanmış önceki paketle değiştirin. Diş 1.0.0, Optikler 1.0.2 ve İşitme 1.0.0 yedek commit’indedir. Ortak bileşeni geri almak gerekirse daha önceki [0.4.3 kod commit’ini](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/14ec7060fb54803bc7addea93b12e7484740d2b9) kullanın. Diğer iller, Bartın, İngilizce sayfalar, Gezilecek Yerler ve Tatil Planlayıcı bu oturumda değiştirilmedi.

[Aday ve test ortamı kod commit’i](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/283579c9681e16d678673a43156d4708b66a73c3)

## Dördüncü aşama — sağlık ilk HTML dönüşümü tamamlandı (24 Kasım 2026)

Kapsam `/hmt-test`, Zonguldak Türkçe sağlık sayfaları. Merkezî Kayıt **0.4.5** etkin. Canlı WordPress ve diğer iller için dağıtım yapılmadı.

| Görünüm | Etkin sürüm | Kabul |
| --- | --- | --- |
| Optikler | **1.0.3** | Chrome 1440/768/390 px, yatay taşma yok. İlk HTML'deki başlık ve rehber bölümleri onaylı görünümle eşleşiyor. Gözlük, rota ve mercek motifleri CSS’te doğrulandı. Üç işletme kaydı (9211–9213), üç kartlı üst banner ve footer görüldü. Merkez filtresi 2 sonuç, Tümü 3 sonuç. |
| İşitme Cihazları | **1.0.1** | Chrome 1440/768/390 px, yatay taşma yok. İlk HTML’de özgün kapak ve giriş bölümleri mevcut. İşitme ve ses motifleri, üç işletme kaydı (9214–9216), üç kartlı üst banner ve footer doğrulandı. Merkez filtresi 1 sonuç, Tümü 3 sonuç. |
| Medikal | **1.2.7** | Chrome 1440/768/390 px, yatay taşma yok. İlk HTML’de Medikal kapağının başlığı ve özgün rehber var. Live Fix kapatıldıktan sonra mavi kapak, iki üçer kartlı banner, sekiz ilçe, yedi sağlık geçişi ve altı işletme kaydı doğrulandı. Merkez filtresi 2, ortopedi filtresi 1 sonuç verdi. Tümü 6 kaydı geri getirdi. Altı telefon, altı harita ve altı sahiplenme bağlantısının varlığı kontrol edildi. İşletme kimlikleri 9194, 9195 ve 9197 için “Temel Rehber Kaydı” görünüyor. Ödeme ve üyelik kayıtları değiştirilmedi. |
| Sağlık | **1.1.1** | Chrome 1440/768/390 px, yatay taşma yok. 1.1.0 ile bölüm sırası, sekiz ilçe kartı, on SSS ve ilgili bağlantılar eşleşti. İlçe kartı açıldı. İlk HTML’de doğru başlık ve içerik var. Öncesi/sonrası title, description, canonical ve robots eşleşti. |

Diş Sağlığı, Eczaneler, Özel Klinikler ve Psikoloji tarayıcıda doğru konu işareti, üçer işletme, tek ortak gezinme ve footer ile açıldı. Gezilecek Yerler ile Tatil Planlayıcı açıldı. Tatil Planlayıcı gerçek tarayıcıda bir ve otuz günlük plan üretti. DOM’lu PHP örnekleri sekiz sağlık görünümünde geçti. Lighthouse/CLS, yavaş ağ ve ilk kare videosu bu turda ölçülmedi.

Medikal 1.2.7, doğrulanmış Medikal 1.2.6 ve Live Fix 1.0.1 kaynaklarından hazırlandı. Ortak PHP bileşeni mevcut Core filtrelerini ve banner düğümlerini kullanır. Mavi kapak ve rehber stili ana eklentiye alındı. Live Fix **testte devre dışı**, arşivi ve kurulu kopyası geri alma için duruyor. İlgili üç işletmenin sunum etiketi, kartın mevcut sahiplenme bağlantısındaki `listing_id` üzerinden belirlenir. Sağlık 1.1.1’in olağan gövde üretimi ortak PHP bileşenine taşındı. Mevcut SEO başlık temizleme işlemi ve beklenmeyen eski yapı için geri dönüş yolu korunuyor.

**Geri alma** için [doğrulanmış yedek commit’inden](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/1b0a41feb1697a6420ecba34b1f4fd3a2cd97255) ilgili konu paketini geri yükleyin. Medikal eski sunumuna dönülecekse ana 1.2.6 paketiyle Live Fix 1.0.1 birlikte geri alınır. Sağlık 1.1.0 ve önceki Merkezî Kayıt sürümü için [önceki devir durumunu](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/23d013e32ad4cf2b72189840493fa9da64c2a615) kullanın.

## 24 Kasım 2026 — Site denetimi, merkezî tipografi ve Bartın pilotu

Çalışma dalı `dev/hmt-site-audit-bartin`, başlangıç `7cce352`. Merkezî Kayıt'taki referans kod `d712f0e` (0.4.5). Bu turdaki WordPress yazımları yalnızca `/hmt-test`, Jetpack site kimliği **258759328** üzerindeki Merkezî Kayıt eklentisine yapıldı. WordPress **0.4.8** sürümünün etkin olduğunu bildirdi. Canlı site salt okunur incelendi.

### 1. Envanter ve tarama kapsamı

- Testte **4.766** yayımlanmış WordPress sayfa kaydı ve **4.754** ayrı permalink. Canlıda **4.764** kayıt ve **4.752** ayrı permalink. Her ortamda **48** REST grubu alındı ve **12** URL birden fazla sayfa kimliğine karşılık geliyor. Test örnekleri arasında İngilizce Malatya il sayfası, Tokat restoranları ve Türkçe Niğde restoranları var. Tüm kayıtlar varsayılan şablon alanıyla döndü. Konuya göre kullanılan PHP ve eklenti katmanları ayrıca değişiyor. Canlı REST taraması 15. grupta 503 sonrası durdu, daha yavaş yeni grupta 15–48 tamamlandı.
- **71** farklı HTTP/HTML adresi incelendi. Testte **62**, canlıda **9**. Test kapsamı Zonguldak'ın 21 konu anahtarının TR/EN yanıtlarını, Bartın pilot Ulaşım adresini, il ve site köklerini, iletişim, yasal sayfa, giriş ve listeleme örneklerini içerir. Canlı kapsamı ana sayfa, EN ana sayfa, şehir dizini, bir şehir kökü ve kurumsal/yasal sayfa örneklerini içerir. URL taraması **29 farklı eklenti varlığı bileşimi** gösterdi. Bunlar tekil PHP şablon sayısı olarak kullanılmaz.
- Test adreslerinin **62/62** başarılı HTML yanıtında `noindex` doğrulandı. İngilizce Tarih ve Türkçe Tatil Planlayıcı için birer 503 görüldü ve sonraki istekler 200 döndü. Bu durumun sunucu veya önbellek kök nedeni belirlenemedi.
- Testte **76 kurulu** eklenti var. **67 etkin**, **9 kapalı**. Astra, Elementor, Merkezî Kayıt, HMT Sistem, HMT Central Core ve Tasarım Merkezi birlikte çalışıyor. Sürüm ve varlık envanterini, bileşen eşlemelerini ve planlayıcı kanıtını birbirinden bağımsız kontrol ettim. [Test WordPress](https://hellomyturkiye.com/hmt-test/)

### 2–3. Tasarım sorunları ve uygulanan düzeltmeler

Beş görsel/tipografik bulgu sınıfı kaydedildi. Ana sayfa ve Bartın'da Plus Jakarta Sans, kurumsal sayfalarda kabuk ile içerik arasında karma aile, Tienne'de eksik Türkçe glifler, çerez panelinin dar ekranda 40 px taşması ve Bartın'daki Denizli/Pamukkale görsel atamaları. **Üç düzeltme test ortamına uygulandı.** İkisi tasarım, biri Bartın HTML başlık hiyerarşisi için. Tienne pilotu iki adreste etkin. Çerez paneli düzeltmesi `/hmt-test` genelinde yalnızca panelin bulunduğu dar ekranlarda etkili.

| Düzeltme | Adres ve kapsam | Dosya | Doğrulama | Commit |
| --- | --- | --- | --- | --- |
| Merkezî Tienne pilotu | [Bartın TR](https://hellomyturkiye.com/hmt-test/sehirler/bartin/) · [Bartın EN](https://hellomyturkiye.com/hmt-test/en/cities/bartin/) | `hmt-central-registry/assets/typography.css`, `assets/fonts/tienne/`, `includes/class-hmt-registry-design.php` | İlk HTML'de stil bağlantısı. Chromium 1440/768/390 px, 6/6 görünümde Tienne yüklendi ve örneklenen başlık, metin, düğme ve footer fontu doğrulandı. İki dilde incelenen başlıklar ve CTA hedefleri kurulum öncesiyle eşleşti. | [be33b95](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/be33b9538219db63b68ac0166001e2d5be997e72) |
| Çerez tercih panelinin mobil genişliği | [Bartın TR](https://hellomyturkiye.com/hmt-test/sehirler/bartin/) · [Bartın EN](https://hellomyturkiye.com/hmt-test/en/cities/bartin/) · [Zonguldak Tatil Planlayıcı](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=holiday_planner) · [Giriş](https://hellomyturkiye.com/hmt-test/sign-in/) · [Listeleme](https://hellomyturkiye.com/hmt-test/en/add-listing/) | `hmt-central-registry/assets/consent-layout.css`, `includes/class-hmt-registry-design.php` | Kurulu sürümde 5 adres × 4 ekran. Sağ sınır 768 ve 390 px ekranlarda önce 808 ve 430 px idi. Kurulum sonrası tüm örneklerde panelin sağ sınırı 768, 390 ve 320 px cihaz genişliğiyle eşleşti. 1440 px panel ölçüsü öncekiyle aynı. | [7369d00](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/7369d00db80e65865e3826026ab3b1e83125d610) |
| Bartın'da tek H1 | [Bartın TR](https://hellomyturkiye.com/hmt-test/sehirler/bartin/) · [Bartın EN](https://hellomyturkiye.com/hmt-test/en/cities/bartin/) | `hmt-central-registry/includes/class-hmt-registry-design.php` | Astra'nın gizli tema H1'i yalnızca beklenen şehir kısa kodu etkinse ilk HTML'den çıkar. İki dilde kaynakta bir H1 kaldı, 1440/768/390/320 px Chromium sonuçlarında görünen H1 metni aynı. Diğer dört il ve site kökü kontrolünde H1 dizisi korundu. | [fc275ba](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/fc275baa4ccb3abe3ff1cebb40c3407613f4900d) |
| Tekrarlanabilir envanter ve yönetim ekranı | [HMT Merkezî Kayıt](https://hellomyturkiye.com/hmt-test/wp-admin/tools.php?page=hmt-central-registry#hmt-audit) | `hmt-central-registry/tools/site-audit.py`, `includes/class-hmt-registry-audit.php`, `includes/class-hmt-registry-admin.php` | REST 48. grup 66 kayıt ve 4.766 toplamı döndürdü. HTML tarayıcı 429/503'te duruyor, sonraki gruba kaldığı yerden girebiliyor. JSON doğrulama ve ortam kapsamı testleri geçti. | [4ba1684](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/4ba16845800d65ff6da23e5f3f8408a331c65488) · [59a8469](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/59a846916741178b16091727fd3fc0ff3c898a02) |

Tienne dosyaları aynı kökenden yerel olarak sunulur. Resmî 400, 700 ve 900 ağırlıkları ve SIL OFL lisansı pakete eklendi. FontTools karakter tablosunda 400'de `ğ, İ`, 700 ve 900'de `ğ, İ, ş` eksik. Aile sırası HMT Tienne, Georgia, Noto Serif, sistem serif. Pilot CSS metin öğelerini ve form kontrollerini hedefler, ikon sınıflarını hariç tutar. Mevcut tema ve eski render katmanları kendi Plus Jakarta Sans varlıklarını yüklemeye devam ettiği için çift font indirmesi ve gerçek ilk kare zamanlaması açık. Üç TTF'nin toplamı yaklaşık 219 KB. [Tienne dosyaları ve lisansı](https://github.com/google/fonts/tree/main/ofl/tienne)

### 4. İlk HTML ve ilk kare

Zonguldak'ın 21 TR konu adresi ve EN karşılıkları için ilk HTML başlıkları, kaynak dosyaları ve ilk yanıt kayıt altına alındı. Sağlık/Medikal tema kancası aynı kodda kaldı. Medikal, alışveriş ve Tatil Planlayıcı için gerçek Chromium yürütmesi yapıldı. Medikal ve alışveriş örneklerinde ilk kaynakta konu başlığı bulundu. Bartın'da pilot sınıfı ve stylesheet PHP tarafından ilk HTML'ye konuyor. Dinamik etkileşime yeni JavaScript eklenmedi.

**Hâlâ eski tasarımla açılan sayfalar için kesin liste çıkmadı.** İlk HTML'de başlığın bulunması tek başına yavaş ağda ilk karenin doğrulandığı anlamına gelmez. Tüm konu görünümlerinin film şeridi, CSS sıra testi ve DOM değişim farkı açık. Özellikle Eğitim tasarım/editoryal/görsel katmanları, Alışveriş'in iki etkin köprüsü ve İngilizce şehir/konu görünümleri ileriki kaynak karşılaştırmasında önceliklidir. [Zonguldak Medikal](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=medical) · [Zonguldak Alışveriş](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=shopping)

### 5–6. Bağlantılar, formlar ve performans

- **Bağlantı hedefi değişikliği: 0.** Sınanan 16 iç bağlantı isteği HTTP 200 ile tamamlandı. WordPress giriş, listeleme ve iletişim sayfalarının HTML'i erişilebilir. Kayıt, sahiplenme, kişisel veri gönderimi ve gerçek rezervasyon işlemleri etkin veri üzerinde uygulanmadı. `#` ve boş hedefler otomatik işaretlendi, JavaScript kontrolü olan öğeler için etkileşim doğrulaması gerekir.
- Bartın’daki `1. İlçe` ve `2. İlçe` harita düğmeleri birer yer tutucu hedefe gidiyor. Doğrulanmış yeni hedeflere geçiş mevcut bağlantı sahipliği kararı gerektiriyor. [Bartın TR](https://hellomyturkiye.com/hmt-test/sehirler/bartin/)
- Tatil Planlayıcı'nın Türkçe formu gerçek script ile **1 ve 30 ayrı gün kartı** üretti. 0.4.8 sonrasındaki ilk tarayıcı turunda `routes.js` bir 503 döndürdü ve rota oluşmadı. Yeni HTTP isteği ve yeni Chromium oturumunda 1440, 768, 390 ve 320 px'de iki sınır değeri de başarıyla çalıştı. EN adresin 200 yanıtı ve ayrı EN başlığı doğrulandı. EN plan üretimi bu turda sınanmadı. [Tatil Planlayıcı TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=holiday_planner) · [Holiday Planner EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=holiday_planner)
- Bartın TR 390 px testinde `Reddet` paneli kapattı. Kapaktaki keşfet düğmesi odak aldı, 1 px odak çizgisi ve sayfa içi `#gezilecek-yerler` hedefi doğrulandı. Test bağlamı siteye POST göndermedi. [Bartın TR](https://hellomyturkiye.com/hmt-test/sehirler/bartin/)
- HTML ve etkileşim ölçümü, yönlendirmeli Chromium'da doğrulanmış HTTPS yanıtlarıyla yapıldı. Üçüncü taraf reklam ve takip istekleri ile siteye POST gönderimi devre dışıydı. Başlangıçta bazı kaynak ve konsol hataları görüldü, Bartın ve Medikal'in kurulum sonrası örneğinde JavaScript hata listesi boştu. 320 px kontrolü çerez paneli düzeltmesine dahil edildi.
- Lighthouse, soğuk önbellek ve yavaş ağ film şeridi, gerçek kullanıcı CLS/LCP/INP, tam klavye/odak ve form kabulü açık. Yönetilen tarayıcının bağlantı önkoşulu ve doğrudan Chromium TLS doğrulaması çalışmadı. Sertifika doğrulanmış HTTPS yanıtlarını Chromium'a aktararak ölçüm yapıldı. Sonuçlar saha metriği veya Lighthouse skoru olarak raporlanmadı.

### 7. SEO ve reklam

- **Çözülen SEO sorunu: 1.** Bartın'ın iki ana sayfasının kaynakta yinelenen H1'i giderildi. Test indeksleme koruması ölçülen 62 adreste zaten etkin. Canlı ana sayfa indekslenebilir yanıt verdi. Site kökündeki `robots.txt` ThinkRank tarafından üretiliyor ve canlı site haritasını gösteriyor. Canlı XML dizininde 7 alt harita var ve hiçbir alt harita adresi `/hmt-test/` ile başlamıyor. Test XML dizini 11 test alt haritası içeriyor. Test dizini kendi XML sayfasında noindex başlığı göndermedi. Testte `/hmt-test/robots.txt` ayrı bir robots dosyası döndürmedi. Arama motoru indeks durumu Search Console üzerinden ölçülmedi. [Canlı robots.txt](https://hellomyturkiye.com/robots.txt) · [Canlı XML](https://hellomyturkiye.com/sitemap_index.xml) · [Test XML](https://hellomyturkiye.com/hmt-test/sitemap_index.xml)
- Testte **35/62**, canlıda **8/9** ilk HTTP yanıtında yinelenen meta description var. İlk taramada testte **12/62**, canlıda **9/9** kaynağın H1 sayısı birden farklıydı. Bartın'daki düzeltme sonrası test örneğinde 10 adres açık kalıyor. Canlı ana sayfada iki canonical, iki robots bildirimi ve yinelenen sosyal paylaşım meta etiketleri var. Testte **24** konu isteğinde en az bir canonical konu sorgusunu kaybediyor.
- WordPress API'de görünen ThinkRank odak alanları Bartın ve Zonguldak TR/EN il köklerinde boş, iki site ana sayfasında dolu. Rank Math odak alanlarının tamamı bu API üzerinden doğrulanamadı. Hreflang etiketleri ve hedefleri kaydedildi. Tüm TR/EN çiftlerinin karşılıklılığı, özgün açıklamalar, görsel alt metin bağlamı ve Schema anlam doğrulaması açık.
- AdSense yükleyicisi testte 62/62, canlıda 9/9 HTML örneğinde mevcut. Giriş/listeleme sayfalarında da yükleyici var. Kaynakta HTML etiketinin bulunması gerçek reklam yerleşimini kanıtlamaz. Otomatik reklam, sponsorlu HMT kartları, yönlendirme düğmelerine uzaklık ve yanıltıcı reklam başlıkları yayın kabulünde ayrı kontrol gerektiriyor. [Google AdSense yerleşim politikaları](https://support.google.com/adsense/answer/1346295?hl=en)

### 8. Eklenti ve kaynak bulguları

| Önem | Bulgu | Doğrulanan durum |
| --- | --- | --- |
| P1 | Rank Math 1.0.282 ve ThinkRank 2.23.0 çakışması | Her ikisi etkin. İlk HTML'de iki sağlayıcının meta çıktısı var. Anasayfaların kayıtlı HTML'sinde ayrıca gövde içinde title ve description bulunuyor. SEO sahipliği bir sayfa ailesinde seçilip geriye dönük karşılaştırılmalı. |
| P1 | Bartın eski şehir render'ı ve pilot Ulaşım | Bartın iki il kökü `[hmt_sehir_sayfasi]` kullanıyor. Zonguldak'ın `[hmt_integrated_province]` kaynağından farklı. Bartın Ulaşım pilotu 0.3.12'de Zonguldak Ulaşım başlığına sahip. Kurulu eski şehir ve Bartın seçeneklerinin tam kaynak/dosya eşlemesi açık. |
| P2 | Astra, özel HMT katmanı ve yerel fontlar | Tema, şehir ve kurumsal CSS aynı fontu seçmiyor. Pilot kapsamı baştan en düşük riskli iki kökle sınırlandı. |
| P2 | Çoklu konu katmanları ve kapalı eski denemeler | Alışverişte iki, Eğitim'de üç etkin HMT katmanı bulunuyor. Geçici Tienne 2.0.0 ve sağlık Live Fix kapalı. Kullanım bağımlılıkları doğrulanmadan eklenti kapatma/silme yapılmadı. |
| Açık | Sunucu ve eklenti iç kaynakları | WordPress REST varsayılan şablon seçimini ve HTML varlıkları eklenti kökünü gösteriyor. Gerçek PHP dosyaları, PHP günlükleri, DB sorgu süreleri, MU eklentileri ve eksik yedekli dosyalar için yetkili sunucu envanteri gerekiyor. |

### 9. Bartın pilotu

Mevcut TR **7349** ve EN **7351** il kökleri korundu. Pilot değişikliği yalnızca düz kök isteklerinde etkin. Önizlemeler, sorgu parametreli görünümler ve diğer il sayfaları tipografi pilotunun kapsamı dışında. Yeni konu veya ilçe sayfası oluşturulmadı.

İki sayfanın hero HTML'i `Bartin'yi Keşfedin` yazısını içeriyor. İngilizce URL'nin ana içeriği Türkçe. Türkçe sayfada kapak, tarihçe ve diğer bölümler `denizli-pamukkale.jpg` ve başka Denizli varlıklarını kullanıyor. İlçe kartlarında Merkez ve iki yer tutucu var. Bartın'ın doğrulanmış ilçe adları Merkez, Amasra, Kurucaşile ve Ulus. Mevcut veri kaynağı ve medya hakları doğrulanarak bu bölümler hazırlanmalı. Pilot tipografisi yayıma hazır şehir içeriği olarak değerlendirilmedi. [Bartın TR](https://hellomyturkiye.com/hmt-test/sehirler/bartin/) · [Bartın EN](https://hellomyturkiye.com/hmt-test/en/cities/bartin/) · [Bartın Valiliği](https://www.bartin.gov.tr/bartin-tarihi-ve-cografi-yapisi)

Test medya kütüphanesinde **9635** Amasra kıyı ve yerleşim fotoğrafı (2560 × 1181), **9636** Bartın orman yolu (1920 × 2560) ve **2442** Bartın gezi rehberi (1200 × 896) adayları bulundu. Konum/lisans denetimi ve bağlantı sahibi kaynağın doğrulanması tamamlanana kadar medya eşlemesi yapılmadı. [Amasra medya adayı](https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/hmt-bartin-amasra-muhammet-dilmac-scaled.jpg) · [Orman yolu medya adayı](https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/hmt-bartin-orman-yolu-zhryldiz-scaled.jpg)

### 10. Kalıcı denetim, geri alma ve açık işler

`Araçlar → HMT Merkezî Kayıt → Teknik denetim` bölümünde 100 adreslik son tarama için HTTP, noindex, tipografi bağlantısı ve HTML bulguları gösterilebilir. Bu turdaki 62 adreslik kompakt JSON çalışma alanında `hmt-test-denetim-ice-aktarma.json` dosyasındadır. WordPress yönetim ekranındaki gerçek içe aktarma yetkili tarayıcı oturumunda henüz sınanmadı. Mobil kabul, ilk kare, çözüm durumu ve eklenti çakışmasının elle veya otomatik kayda alınması için panel kapsamı genişletilecek.

Tekrarlanabilir Chromium denetimi `hmt-central-registry/tools/browser-audit.cjs` dosyasına eklendi. Bartın TR ve Zonguldak Tatil Planlayıcı TR için dört ekran boyutunda toplam sekiz HTTP ve yerleşim kontrolü, ayrıca dört adet 1/30 gün testi tamamlandı. İçe aktarılacak 62 kaydın tamamı 0.4.8 JSON doğrulayıcısından geçti. [Chromium denetim commit’i](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/a8dd225874196f37390e2790c750e57e5878c778)

Merkezî Kayıt 0.4.5'in beş mevcut kamuya açık varlığı test sunucusuyla bayt düzeyinde eşleşti. `d712f0e` sürümünden 0.4.5 geri alma ZIP'i ve uygulanan 0.4.6 ile 0.4.7 kurulum ZIP'leri özel çalışma alanında hazır. Jetpack Backup bu sitede kullanılabilir yedek veya plan doğrulamadı. Yedek kapsamı Merkezî Kayıt kaynak paketidir. Bağımsız sunucu ve veritabanı yedeği alınamadı ve depoya hiçbir yedek veritabanı yüklenmedi. Son işleyen sürüme geri almak için yalnızca `hmt-central-registry` dizin paketini ilgili ZIP ile değiştirin.

Kalan sıra: Bartın'ın gerçek medya/ilçe ve EN veri sağlayıcısının düzeltilmesi, Zonguldak ve diğer şablonlara merkezî tipografinin denetimli aktarımı, tüm ili ve konuları kapsayan yavaş ağ ilk kare denetimi, SEO sağlayıcı çakışması, tam CTA/form ve reklam kabulü, belirlenmiş sorunların yönetim ekranına bağlanması. 81 ile yayılım, bu kabul tamamlanınca değerlendirilir.

## 25 Kasım 2026 — Bartın ikinci aşama ve denetim paneli doğrulaması

Çalışma dalı `dev/hmt-site-audit-bartin`, başlangıç `8b893fa`. WordPress konektörü başta Merkezî Kayıt 0.4.8, Rank Math 1.0.282 ve ThinkRank 2.23.0 sürümlerini doğruladı. Aşağıdaki dağıtımlar yalnız `/hmt-test` için yapıldı. Son etkin sürüm **0.4.10**. 0.4.8 geri alma paketi özel çalışma alanındadır.

| Değişiklik | Kanıt | Commit |
| --- | --- | --- |
| Bartın TR ve EN ana rehberi | Doğal iki dil H1'i, dört doğrulanmış ilçe, kaynaklı tarih/doğa bölümleri ve yer tutucu harita hedeflerinin giderilmesi. Amasra fotoğrafı kapakta, Bartın Yolu görseli özellik bandında kullanıldı. Fotoğraflar WordPress medya kayıtları #9635 ve #9636. Kaynak, fotoğrafçı, CC BY-SA 4.0 ve görsel kırpma notu sayfada gösteriliyor. Mevcut sayfa kimlikleri, kısa kod ve ana yerleşim korunuyor. İlk HTML ve 1440/768/390/320 px tarayıcı kontrolleri iki adreste geçti. | [7cf8f2b](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/7cf8f2bea898a12765ea9ea44a0092498370ce6c) · [8b9ec6d](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/8b9ec6d01f2604dcd594539e3bafb3f1ec47f47c) |
| Zonguldak konu SEO çıktısı | 21 konu × 2 dil. **42/42** canonical konu parametresini içeriyor. Önce 19/42 doğruydu, **23** düzeltildi. **42/42** yanıt iki dil alternatifinde konu parametresini taşıyor ve `noindex` korunuyor. Yinelenen description **26 → 3**, **23** çakışma giderildi. Kalanlar TR restoran, konaklama ve plajlar. Sosyal paylaşım ve Schema sağlayıcısı çakışmaları açık. Dinamik veya kayıtlı açıklama koruması devrede. Eklentilerin ayar ve meta kayıtları değiştirilmedi. | [c3f72e8](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/c3f72e86c045a5b01a531766fa83ee571598c1b8) |
| Tienne | Google Fonts TTF ve özgün upstream OTF dosyalarının karakter tablosu doğrulandı. Ağır ağırlıklarda `ş` ve `Ş`, özgün Regular dosyasından aynı Tienne ailesi içinde sunulur. `ğ`, `Ğ` ve `İ` doğrulanan özgün dosyalarda yok. Bu üç harf için okunabilir tarayıcı yedeği gerekiyor. Bartın pilotunda Astra'nın Plus Jakarta Sans ağ stili kaldırıldı. Zonguldak tipografisi ve gövde tasarımı bu aşamada korunuyor. | [7cf8f2b](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/7cf8f2bea898a12765ea9ea44a0092498370ce6c) |
| Denetim anlık görüntüsü | İlk staging başlangıcında denetim seçeneği yoksa önceki 62 satır yüklenir. Mevcut denetim korunur. URL aynı anahtar ile tek kayıt olur. Teknik Denetim tablosunda HTTP, noindex, font, bulgu, önem ve tarama anındaki durum bulunur. Korumalı form için yönetici yetkisi ve WordPress nonce denetimi var. | [a8f316c](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/a8f316ca5737c90bb0faca1bb0824a65f0dc1871) · [abfdd35](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/abfdd354e4f3cf7a467ce27012e8b5bec8b69d12) |

[Bartın TR](https://hellomyturkiye.com/hmt-test/sehirler/bartin/) · [Bartın EN](https://hellomyturkiye.com/hmt-test/en/cities/bartin/) · [Bartın Valiliği](https://www.bartin.gov.tr/bartin-tarihi-ve-cografi-yapisi) · [Amasra fotoğrafı](https://commons.wikimedia.org/wiki/File:Bart%C4%B1n_Amasra.jpg) · [Bartın Yolu fotoğrafı](https://commons.wikimedia.org/wiki/File:Bart%C4%B1n_Yolu.jpg) · [Tienne upstream](https://github.com/googlefonts/Tienne2Font/tree/e49a4151f9be25337e3873c71b2430f18113fdfc)

### Teknik Denetim kullanıcı kontrolü

Önceki dosya **62 satır, 62 ayrı URL, 560 HTML bulgusu** içeriyor. Tüm satırlar staging ortamına ait ve kayıt anında HTTP 200 ile noindex döndürmüş. Dosya SHA-256 değeri `3c2c99d4ea663a989b4d4e5ea6beec56b1c27457a58b9ce7cc95c9d63071694c`. PHP testinde aynı anlık görüntünün iki çalıştırması tek yazım ve 62 satır verdi. Birebir mükerrer URL tek kayda indi, farklı ortam URL'si reddedildi, farklı HTTP sonucu tespit edildi ve önceden var olan anlık görüntü korundu.

Yönetim ekranına giden bağlı tarayıcı hem Araçlar hem Eklentiler adresinde WordPress oturum açma sayfasına yönlendi. Staging'deki mevcut kayıt sayısı ve formun gerçek iki gönderimi bu oturumda doğrulanamadı. Panelden elle içe aktarma yapılmadı. Form geçerli bir dosyayla yalnızca denetim seçeneğini bütünüyle değiştirir. Bu nedenle gerçek mevcut anlık görüntü görülmeden tekrar gönderim yapılmadı. [Teknik Denetim](https://hellomyturkiye.com/hmt-test/wp-admin/tools.php?page=hmt-central-registry#hmt-audit)

### İlk kaynak, yükleme ve açık işler

- Önceki kapsamın 56 adresi yeniden tarandı ve 200 döndü. Sekiz yeni örnek de 200 döndü. Bunlar işletme araması, arama sonucu, listeleme, kategori/konum, sahiplenme ve kurumsal/yasal şablonlar. Bu örneklerde Open Graph tekrarları sürüyor.
- Bartın TR/EN, Zonguldak Eğitim, Alışveriş ve Tatil Planlayıcı için Chromium'da 20 görünümde yatay taşma görülmedi. Türkçe Tatil Planlayıcı 1440/768/390/320 px testlerinin her birinde 1 ve 30 ayrı rota kartı üretti. `routes.js` HTTP 200 döndü ve önceki 0.4.8 testindeki kopyayla SHA-256 düzeyinde eşleşti. Önceki 503'ün kaynağını belirleyecek sunucu/CDN günlükleri yoktu. Planlayıcı dosyaları değişmedi.
- 390 px gecikmeli Chromium tekrarında Bartın TR, Zonguldak Eğitim ve Alışveriş örneklerinin ilk DOM ve son DOM başlıkları eşleşti. Bu örnekte eski başlıktan yeni başlığa geçiş gözlenmedi. **Eski tasarım tespiti 0/3, düzeltme 0.** Gecikmeli koşuldaki LCP yaklaşık 4,96 / 5,68 / 4,47 sn, etkileşim dışı yerleşim kayması toplamı 0,010 / 0,029 / 0,112 idi. Bu ölçüm kontrollü laboratuvar karşılaştırmasıdır. Lighthouse ve saha Core Web Vitals doğrulaması açık.
- Temiz konu URL'si geçişi ayrı çalışma. Önce 42 mevcut URL ve çeviri çiftini envanterle. Kalıcı konu yolları için test ortamında 200 çıktıyı ve konu anahtarını doğrula. Sonra eski sorgu URL'lerinden bire bir 301, karşılıklı hreflang, iç bağlantı ve site haritası kabulünü yap. Canlıya geçiş öncesi yönlendirme geri alma listesini ve noindex/canonical ayrımını doğrula.
- Kalanlar: üç description çakışması, Open Graph/Twitter ve Schema sahipliği, Bartın'ın eklenti dışındaki üst tema/bildirim çevirileri, Tienne'in üç eksik özgün glifi, kapsamlı ilk kare/performans ve yönetim paneli oturum testi. 81 il için toplu değişiklik yapılmadı.

Yerel Chromium glif denetimi 0.4.10 tipografi CSS'inde bir ağırlık seçimi sorunu gösterdi. `700 900` aralığı yalnız `Ş/ş` için tanımlandığında 900 ağırlığında `ç/ı/ö/ü` de yedek fonttan çıkabiliyor. Aynı iki glifi 700 ve 900 için ayrı `@font-face` bildirimlerinde tanımlayan yerel adayda bu dört glif yeniden Tienne Black, `Ş/ş` Tienne Regular oldu. Chromium `İ` karakterini Tienne'den birleştirerek gösterebildi. Özgün dosyada bu kod noktası yine bulunmuyor. `ğ/Ğ` yedek fontta kaldı. Teknik Denetim'e odaklanan son talep kapsamında yerel aday WordPress'e dağıtılmadı.

## 25 Kasım 2026 — Zonguldak TR/EN sayfa kalite kontrolü

Çalışma kapsamı yalnız `/hmt-test`. Her dilde 1 ana sayfa, 21 konu rotası ve 1 Sağlık ana rehberi açıldı. Sekiz sağlık görünümünün yedisi zaten 21 konu içinde: Medikal, Eczaneler, Özel Klinikler, Diş Sağlığı, Psikoloji, Optikler ve İşitme Cihazları. Böylece **46 ayrı URL** ve **184 başarılı yerleşim kaydı** var. İlk turda bir TR Tatil Planlayıcı isteği 503 döndürdü. Yeniden denemeden alınan başarılı masaüstü kaydı 184 sayısına dâhil.

### Kontrol ve kanıt

- Chromium'da her URL 1440, 768, 390 ve 320 px genişlikte açıldı. HTTPS üzerinden doğrulanmış test yanıtları çalıştırıldı. Her genişlikte son DOM, ekran görüntüsü, görünür başlık ve menü, font aileleri, görsel ve varlık hataları, kart/banner/motif sınırları, footer ve bağlantılar kaydedildi. 390 px'de kapak, sayfa içi bölüm ve footer için ayrıca kaydırma görüntüleri alındı. Son kayıtlarda belge düzeyinde yatay taşma yok. Bir motifin görünür alan dışına uzanması, tek başına tasarım hatası sayılmadı.
- Hesaplanan fontlar tüm görünür örnek kümelerinde kontrol edildi. Chromium DevTools ile başlık, paragraf, buton ve footer'da örneklenen gerçek glif ailesi ayrı okundu. Tienne yanında yedek serif glifleri görüldü. Özellikle **TR Ekonomi, Belediyecilik ve Spor** bazı metinlerde başka CSS aileleri seçiyor. Bu turda tipografi ve motif stili değiştirilmedi.
- 46 sayfanın dil menüsünde karşılıklı TR/EN hedefi bulundu. 39 görünümde açılır öğe açılıp kapandı. Filtre veya fotoğraf düğmesi bulunan 25 görünümde değişim gözlendi. İlk testte yanıt ölçülemeyen TR Restoranlar filtresinin dokuz ilçe seçeneği tekrar denemede çalıştı. Örneklenen 108 iç bağlantı yeniden denemeler dâhil HTTP 200 döndürdü. Kart, banner ve işletme hedefleri DOM'dan kaydedildi. Harici arama, telefon, harita, form ve sahiplenme işlemleri uçtan uca gönderilmedi. Fotoğrafların yüklenmesi gözlendi. Tam bir onaylı fotoğraf manifesti bulunmadığı için her fotoğrafın önceki onayla birebir aynı olduğu sonucu çıkarılmadı.
- İlk DOM, ilk animasyon karesi ve son durum karşılaştırıldı. TR Gezilecek Yerler ve Etkinlikler'de ilk DOM'da banner/rehber başlık sırası değişti. Kullanıcıya eski tasarımın görünür bir kare olarak sunulduğu doğrulanamadı. Gezilecek Yerler'in onaylı görünümüne dokunulmadı.
- Teknik SEO için kaynak title, description, H1, canonical, hreflang, Open Graph, robots ve JSON-LD karşılaştırıldı. İki il kökünün erişilebilir ThinkRank focus keyword alanları boş. Rank Math ve konuya özgü focus keyword kayıtları bu yetkiyle doğrulanamadı. Son taramada 44 rotada kaynakta H1 var, görünür rehber başlığı H1 olarak sunulmuyor. Open Graph başlığı 30 görünümde tekrarlı. İki TR ve 22 EN adresi kendi grubu içinde aynı description metnini paylaşıyor. JSON-LD ayrıştırma hatası saptanmadı. Şema içeriğinin iş anlamı ve arama motoru kabulü ayrıca doğrulanmalı.
- TR Planlayıcı dört genişlikte 1 ve 30 günlük sonuç üretti. EN rotada rehber ve işletme kartları var, 1–30 formu yok. Planlayıcı kodu, verisi ve görünümü korundu. Bazı görsel/motif ve listeleme varlıkları ilk veya kaydırma turunda 503 verdi. İlk turdaki 34 dosya yeniden istendiğinde 33'ü 200 döndü. Directorist'in eski sürüm sorgu dizgili bir CSS isteği 503 döndürmeye devam etti. Kök neden için sunucu/CDN kayıtları gerekli.

### Uygulanan düzeltmeler ve tekrar test

| Kapsam | Düzeltme ve doğrulama | Commit |
| --- | --- | --- |
| TR Restoranlar, Konaklama, Plajlar | ThinkRank ile Rank Math birebir aynı açıklamayı yazdığında yalnız ikinci kopya ayıklandı. Her sayfa dört genişlikte açıldı ve kaynakta bir description doğrulandı. | [135ce8a](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/135ce8aa33a865724a21046d00b8251c63360b64) |
| TR Spor, TR Hakkında, EN Ana sayfa | Spor ve Hakkında'daki “Rehberi oku” mevcut bölümlere bağlandı. EN ana sayfadaki beş eski iç hedef kendi EN konu adresine bağlandı. Dört genişlikte tekrar açıldı. İki sayfa içi kaydırma ve EN ana sayfadan örnek konu geçişi tarayıcıda başarılı oldu. | [b9138cc](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/b9138cc) |
| TR ve EN Sağlık ana rehberi | İki dil alternatifi Sağlık rotasını koruyor. EN canonical Sağlık rotasına gider ve yinelenen description ayıklandı. İki dil dört genişlikte tekrar açıldı. Kaynakta `noindex` korunuyor. | [76c2698](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/76c2698) |
| EN Ana sayfa | Türkçe ve İngilizce description aynı anda çıktığında Türkçe varsayılan ayıklandı. İlk HTML doğrulandı ve dört genişlikte Chromium testi tamamlandı. | [f4efe45](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/f4efe45de7743179a9edea39ec5ec3256d968fe4) |
| HMT Merkezî Kayıt → Teknik Denetim | 46 kayıt mevcut paneldeki staging kalite tablosu olarak paketlendi. PHP panel testinde mevcut 62 satır ile yeni 46 satır ayrı görüntülendi ve önceki kayıt korunarak canlı ortam dışında tutuldu. Konektör 0.4.12'nin etkin olduğunu doğruladı. Bağlı Bulut Tarayıcı WordPress giriş ekranındaydı. Yetkili panelin gerçek ekranı ayrıca doğrulanamadı. | [cdd64f6](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/cdd64f696d3d981126aa868e99df8bac5650d1aa) |

### Sayfa bazında sonuçlar

Her satır 4 ekran ölçümü, ilk/son DOM, font, fotoğraf, motif, kart, bağlantı ve kaynak SEO kontrollerini kapsar. “Katman” sütunu sayfada görülen ayırt edici eklentileri gösterir. Katmanların tam CSS/JS adresleri ve varyantları çalışma alanındaki sayfa kanıtı JSON dosyasındadır. Tekrarlı metin ve motif sınırı bulguları adaydır. Sponsor bannerlarının tasarım gereği iki konumu olabilir.

| Sayfa | Kontrol edilen katman | İlk bulgu | Yapılan düzeltme | Tekrar test sonucu | Açık bulgu | GitHub commit'i |
| --- | --- | --- | --- | --- | --- | --- |
| TR Ana sayfa · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/) | hmt-zonguldak-home-refine | Görünen H1 yok · Ölçülen gliflerde yedek font · Tekrarlı gövde açıklaması ×1 · Kaydırma turunda fotoğraf yüklemesi aksadı | — | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı | Görünen H1 yok · Ölçülen gliflerde yedek font · Tekrarlı gövde açıklaması ×1 · Kaydırma turunda fotoğraf yüklemesi aksadı | cdd64f6 |
| TR Gezilecek Yerler · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=places) | hmt-zonguldak-places-data | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · İlk DOM başlık sırası değişti | — | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · İlk DOM başlık sırası değişti | cdd64f6 |
| TR Tatil Planlayıcı · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=holiday_planner) | hmt-zonguldak-holiday-bridge | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · İlk turda HTTP/varlık hatası | — | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, 1/30 gün ×4 | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · İlk turda HTTP/varlık hatası | cdd64f6 |
| TR Etkinlikler · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=events) | hmt-events-editorial-only | Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · İlk DOM başlık sırası değişti | — | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı | Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · İlk DOM başlık sırası değişti | cdd64f6 |
| TR Restoranlar · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=restaurants) | Core/Tasarım Merkezi | Görünen H1 yok · Çift description · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×7 · Tekrarlı gövde açıklaması ×2 · Eşleşen kart metni ×12 · Merkez filtresinde ilk denemede değişim ölçülmedi · Kaydırma turunda fotoğraf yüklemesi aksadı | Birebir aynı description ayıklandı. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi, tek açıklama, 9/9 ilçe seçimi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×7 · Tekrarlı gövde açıklaması ×2 · Eşleşen kart metni ×12 · Kaydırma turunda fotoğraf yüklemesi aksadı | 135ce8a |
| TR Konaklama · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=accommodation) | Core/Tasarım Merkezi | Görünen H1 yok · Çift description · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×14 · Tekrarlı gövde açıklaması ×2 · Eşleşen kart metni ×12 · İlk turda HTTP/varlık hatası | Birebir aynı description ayıklandı. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi, tek açıklama | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×14 · Tekrarlı gövde açıklaması ×2 · Eşleşen kart metni ×12 · İlk turda HTTP/varlık hatası | 135ce8a |
| TR Plajlar · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=beaches) | Core/Tasarım Merkezi | Görünen H1 yok · Çift description · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 | Birebir aynı description ayıklandı. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi, tek açıklama | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 | 135ce8a |
| TR Ulaşım · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=transport) | hmt-zonguldak-ulasim-rehberi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×4 · Tekrarlı gövde açıklaması ×1 | — | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×4 · Tekrarlı gövde açıklaması ×1 | cdd64f6 |
| TR Tarih ve Kültür · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=history) | hmt-zonguldak-tarih-veri | Görünen H1 yok · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 | — | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı | Görünen H1 yok · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 | cdd64f6 |
| TR Alışveriş · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=shopping) | hmt-shopping-native-bridge, hmt-shopping-zonguldak | Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×4 · Tekrarlı gövde açıklaması ×1 · Eşleşen kart metni ×3 · İlk turda HTTP/varlık hatası · Kaydırma turunda fotoğraf yüklemesi aksadı | — | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi | Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×4 · Tekrarlı gövde açıklaması ×1 · Eşleşen kart metni ×3 · İlk turda HTTP/varlık hatası · Kaydırma turunda fotoğraf yüklemesi aksadı | cdd64f6 |
| TR Eğitim · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=education) | hmt-zonguldak-egitim, hmt-zonguldak-egitim-editorial | Görünen H1 yok · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 | — | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı | Görünen H1 yok · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 | cdd64f6 |
| TR Medikal · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=medical) | hmt-medical-zonguldak | Görünen H1 yok · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×5 · Tekrarlı gövde açıklaması ×1 · Eşleşen kart metni ×6 | — | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi | Görünen H1 yok · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×5 · Tekrarlı gövde açıklaması ×1 · Eşleşen kart metni ×6 | cdd64f6 |
| TR Eczaneler · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=pharmacies) | hmt-pharmacies-zonguldak | Görünen H1 yok · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×3 · Eşleşen kart metni ×3 | — | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi | Görünen H1 yok · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×3 · Eşleşen kart metni ×3 | cdd64f6 |
| TR Özel Klinikler · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=private_clinics) | hmt-private-clinics-zonguldak | Görünen H1 yok · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×3 · Eşleşen kart metni ×3 | — | 4/4 Chromium, yatay taşma yok, filtre/fotoğraf düğmesi yanıt verdi | Görünen H1 yok · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×3 · Eşleşen kart metni ×3 | cdd64f6 |
| TR Diş Sağlığı · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=dentistry) | hmt-dentistry-zonguldak | Görünen H1 yok · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×3 · Eşleşen kart metni ×3 · İlk turda HTTP/varlık hatası | — | 4/4 Chromium, yatay taşma yok, filtre/fotoğraf düğmesi yanıt verdi | Görünen H1 yok · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×3 · Eşleşen kart metni ×3 · İlk turda HTTP/varlık hatası | cdd64f6 |
| TR Psikoloji · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=psychology) | hmt-psychology-zonguldak | Görünen H1 yok · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×4 · Eşleşen kart metni ×3 | — | 4/4 Chromium, yatay taşma yok, filtre/fotoğraf düğmesi yanıt verdi | Görünen H1 yok · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×4 · Eşleşen kart metni ×3 | cdd64f6 |
| TR Optikler · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=opticians) | hmt-opticians-zonguldak | Görünen H1 yok · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×4 · Eşleşen kart metni ×3 | — | 4/4 Chromium, yatay taşma yok, filtre/fotoğraf düğmesi yanıt verdi | Görünen H1 yok · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×4 · Eşleşen kart metni ×3 | cdd64f6 |
| TR İşitme Cihazları · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=hearing_aids) | hmt-hearing-aids-zonguldak | Görünen H1 yok · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×3 · Eşleşen kart metni ×3 | — | 4/4 Chromium, yatay taşma yok, filtre/fotoğraf düğmesi yanıt verdi | Görünen H1 yok · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×3 · Eşleşen kart metni ×3 | cdd64f6 |
| TR Ekonomi · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=economy) | hmt-economy-zonguldak | Görünen H1 yok · Bazı metinlerde CSS fontu farklı · Ölçülen gliflerde yedek font · Tekrarlı başlık ×3 · Tekrarlı gövde açıklaması ×1 · Eşleşen kart metni ×3 · İlk turda HTTP/varlık hatası | — | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi | Görünen H1 yok · Bazı metinlerde CSS fontu farklı · Ölçülen gliflerde yedek font · Tekrarlı başlık ×3 · Tekrarlı gövde açıklaması ×1 · Eşleşen kart metni ×3 · İlk turda HTTP/varlık hatası | cdd64f6 |
| TR Belediyecilik · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=municipality) | hmt-municipality-zonguldak | Görünen H1 yok · Bazı metinlerde CSS fontu farklı · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Kaydırma turunda fotoğraf yüklemesi aksadı | — | 4/4 Chromium, yatay taşma yok | Görünen H1 yok · Bazı metinlerde CSS fontu farklı · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Kaydırma turunda fotoğraf yüklemesi aksadı | cdd64f6 |
| TR Spor · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=sports) | hmt-sports-zonguldak | Görünen H1 yok · Bazı metinlerde CSS fontu farklı · Ölçülen gliflerde yedek font · Eksik sayfa içi hedef ×1 · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 | Rehberi oku → branşlar bölümü. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, hedefe tıklama geçti | Görünen H1 yok · Bazı metinlerde CSS fontu farklı · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 | b9138cc |
| TR Hakkında · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=about) | hmt-zonguldak-about-guide | Görünen H1 yok · Ölçülen gliflerde yedek font · Eksik sayfa içi hedef ×1 · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 | Rehberi oku → “Kısaca” bölümü. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, hedefe tıklama geçti | Görünen H1 yok · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 | b9138cc |
| TR Sağlık · [Adres](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=health) | hmt-health-zonguldak | Görünen H1 yok · Çift Twitter title · Hreflang konu hedefi farklı · Ölçülen gliflerde yedek font | Sağlık hreflang düzeltildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, Sağlık canonical/alternatifler geçti | Görünen H1 yok · Çift Twitter title · Ölçülen gliflerde yedek font | 76c2698 |
| EN Home · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/) | Core/Tasarım Merkezi | Görünen H1 yok · Çift description · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Eksik sayfa içi hedef ×5 · Çerez paneli Türkçe · 1 kapak, 2 bölüm, 1 paylaşım görseli TR referansından farklı | Beş hizmet kartı kendi İngilizce konu adresine bağlandı. Türkçe genel meta açıklaması ayıklandı. TR referansıyla 1 kapak, 2 bölüm, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi, tek açıklama, hedefe tıklama geçti, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe | b9138cc, f4efe45, e8aec37, 23286f5 |
| EN Places to Visit · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=places) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe · 1 işletme kartı görseli TR referansından farklı | TR referansıyla 1 işletme kartı eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe | e8aec37 |
| EN Holiday Planner · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=holiday_planner) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · 1–30 gün planlayıcı arayüzü yok · Çerez paneli Türkçe | — | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · 1–30 gün planlayıcı arayüzü yok · Çerez paneli Türkçe | cdd64f6 |
| EN Events · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=events) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe · Kaydırma turunda fotoğraf yüklemesi aksadı · 1 kapak, 2 işletme kartı, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 2 işletme kartı, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe · Kaydırma turunda fotoğraf yüklemesi aksadı | e8aec37, 23286f5 |
| EN Restaurants · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=restaurants) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe · 1 kapak, 2 bölüm, 5 işletme kartı, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 2 bölüm, 5 işletme kartı, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, filtre/fotoğraf düğmesi yanıt verdi, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe | e8aec37 |
| EN Accommodation · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=accommodation) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe · 1 kapak, 5 işletme kartı, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 5 işletme kartı, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe | e8aec37 |
| EN Beaches · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=beaches) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe · 1 kapak, 2 işletme kartı, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 2 işletme kartı, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe | e8aec37 |
| EN Transport · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=transport) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe · 1 kapak, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe | e8aec37 |
| EN History & Culture · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=history) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe · 1 kapak, 2 işletme kartı, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 2 işletme kartı, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe | e8aec37 |
| EN Shopping · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=shopping) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe · 1 kapak, 3 işletme kartı, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 3 işletme kartı, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe | e8aec37, d1122e2 |
| EN Education · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=education) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe · 1 kapak, 1 işletme kartı, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 1 işletme kartı, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe | e8aec37, 23286f5 |
| EN Medical · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=medical) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe · Kaydırma turunda fotoğraf yüklemesi aksadı · 1 kapak, 1 işletme kartı, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 1 işletme kartı, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe · Kaydırma turunda fotoğraf yüklemesi aksadı | e8aec37, d1122e2 |
| EN Pharmacies · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=pharmacies) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe · İlk turda HTTP/varlık hatası · 1 kapak, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe · İlk turda HTTP/varlık hatası | e8aec37, d1122e2 |
| EN Private Clinics · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=private_clinics) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe · İlk turda HTTP/varlık hatası · 1 kapak, 2 işletme kartı, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 2 işletme kartı, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe · İlk turda HTTP/varlık hatası | e8aec37, d1122e2 |
| EN Dental Health · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=dentistry) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe · 1 kapak, 3 işletme kartı, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 3 işletme kartı, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe | e8aec37, d1122e2 |
| EN Psychology · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=psychology) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe · 1 kapak, 2 işletme kartı, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 2 işletme kartı, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe | e8aec37, d1122e2 |
| EN Opticians · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=opticians) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe · 1 kapak, 1 işletme kartı, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 1 işletme kartı, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe | e8aec37, d1122e2 |
| EN Hearing Aids · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=hearing_aids) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe · 1 kapak, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe | e8aec37, d1122e2 |
| EN Economy · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=economy) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe · Kaydırma turunda fotoğraf yüklemesi aksadı · 1 kapak, 3 işletme kartı, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 3 işletme kartı, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, filtre/fotoğraf düğmesi yanıt verdi, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Tekrarlı başlık ×1 · Tekrarlı gövde açıklaması ×1 · Çerez paneli Türkçe · Kaydırma turunda fotoğraf yüklemesi aksadı | e8aec37 |
| EN Municipality · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=municipality) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe · 1 kapak, 1 işletme kartı, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 1 işletme kartı, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe | e8aec37 |
| EN Sports · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=sports) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe · 1 kapak, 1 işletme kartı, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 1 işletme kartı, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe | e8aec37, d1122e2 |
| EN About · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=about) | Core/Tasarım Merkezi | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe · 1 kapak, 2 işletme kartı, 1 paylaşım görseli TR referansından farklı | TR referansıyla 1 kapak, 2 işletme kartı, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe | e8aec37 |
| EN Healthcare Guide · [Adres](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=health) | Core/Tasarım Merkezi | Görünen H1 yok · Çift description · Çift OG title · Çift OG description · Çift Twitter title · Canonical hedefi farklı · Hreflang konu hedefi farklı · Ölçülen gliflerde yedek font · Çerez paneli Türkçe · 1 kapak, 1 paylaşım görseli TR referansından farklı | Canonical, hreflang ve yinelenen description düzeltildi. TR referansıyla 1 kapak, 1 paylaşım eşleştirildi. | 4/4 Chromium, yatay taşma yok, açılır öğe çalıştı, Sağlık canonical/alternatifler geçti, eşleşen görseller ilk HTML ve tarayıcıda geçti | Görünen H1 yok · Çift OG title · Çift OG description · Çift Twitter title · Ölçülen gliflerde yedek font · Çerez paneli Türkçe | 76c2698, e8aec37 |

### Türkçe ve İngilizce görsel eşleştirmeleri

23 çiftin kapak, bölüm, kart ve paylaşım görselleri karşılaştırıldı. Yalnız `/hmt-test` üzerinde Merkezî Kayıt **0.4.17** ile **21 kapak**, **4 bölüm görseli**, **37 işletme kartı** ve **21 paylaşım görseli** eşleştirildi. Yeni dosyalar mevcut WordPress medya kataloğundan geldi. EN sayfanın ilk HTML’si yeni fotoğrafı sunuyor. İngilizce alternatif metinler görseli tanımlıyor ve temsilî görseller bu şekilde belirtiliyor. [Sayfa ve eski/yeni medya kimlikleri](reference/zonguldak-tr-en-gorsel-denetimi.md)

TR Ana sayfa kaynakta #9658’i sunuyor, tarayıcıda JavaScript ile onaylı #9812’ye geçiyor. TR Eğitim tarayıcıda #9702’yi gösteriyor. TR Etkinlikler’in tarayıcıda görünen kapağı #9439. EN bu üç kapağı ilk HTML’den alıyor. TR sayfaların davranışı bu görsel çalışmada korundu. Gezilecek Yerler’de aynı iki kapak korundu. Tatil Planlayıcı kapsamı işlev testiyle sınırlı kaldı. TR 1 ve 30 gün kabul testleri 1440, 768, 390 ve 320 px’de tekrar geçti.

Mevcut Teknik Denetim’e önceki içe aktarmayı değiştirmeyen medya tablosu eklendi. WordPress konektörü 0.4.17’nin etkin olduğunu doğruladı. PHP testinde mevcut 62 satır, Zonguldak’ın 46 sayfa kaydı ve görsel tablosu birlikte görüntülendi. Yetkili yönetim ekranının gerçek tarayıcı doğrulaması oturum açma ekranında kaldı. [Teknik Denetim](https://hellomyturkiye.com/hmt-test/wp-admin/tools.php?page=hmt-central-registry#hmt-audit)

## Devam noktası ve geri alma kaydı — 25 Kasım 2026

Çalışma dalı `dev/hmt-site-audit-bartin`. Son işlevsel kod **23286f5** ve önceki doğrulanmış sayfa raporu **dbe7d1a**. Bu devir güncellemesi uygulama kodunu ve WordPress kurulumunu değiştirmez. Ortam, yalnızca `https://hellomyturkiye.com/hmt-test/` (WordPress bağlantı kimliği `258759328`). Canlı, Bartın, Zonguldak’ın onaylı tasarımı ve Tatil Planlayıcı sonraki işin dışında kalır.

### Tamamlananlar

| Öncelik | Kapanan bulgu ve doğrulama | Commit |
| --- | --- | --- |
| P1 | 46 ayrı TR/EN adresinde 1440, 768, 390 ve 320 px olmak üzere 184 Chromium yerleşim kaydı. 108 örnek iç bağlantı yeniden denemeler dâhil başarılı. Sağlık ana rehberinin TR/EN canonical ve hreflang çıktısı doğrulandı. | `76c2698`, `dbe7d1a` |
| P1 | Yedi bağlantı onarıldı. TR Spor ve Hakkında içerik hedefleri ile EN ana sayfadaki beş hizmet kartı için son durum ve örnek tıklamalar doğrulandı. | `b9138cc` |
| P1 | 23 dil çiftinde 21 kapak, 4 bölüm, 37 işletme kartı ve 21 paylaşım görseli eşleştirildi. 92 son EN Chromium ölçümü ve 21 kaynak paylaşım etiketi doğrulandı. Özel Klinikler ilk masaüstü isteği 503 verdi, 1440 px tekrarı geçti. | `e8aec37`, `d1122e2`, `23286f5` |
| P2 | TR Restoranlar, Konaklama ve Plajlar, EN Sağlık ve EN ana sayfada yinelenen/varsayılan meta açıklamaları giderildi. TR Restoranlar filtresinin dokuz ilçesi tekrar testte geçti. | `135ce8a`, `76c2698`, `f4efe45` |
| P2 | Mevcut Teknik Denetim’e 46 sayfalık tablo ve medya eşleştirmeleri eklendi. PHP testinde mevcut 62 kayıtla birlikte görünüm ve verinin korunması doğrulandı. `/hmt-test` eklenti listesi Merkezî Kayıt **0.4.17** sürümünü etkin gösterdi. | `cdd64f6`, `e8aec37`, `23286f5` |
| Regresyon | TR Tatil Planlayıcı dört genişlikte 1 ve 30 günlük sonuçları üretti. Planlayıcı kodu, verisi ve tasarımı önceki hâlinde. | `dbe7d1a` |

### Açık sorunlar ve doğrulama sınırları

| Öncelik | Durum | Devam noktası |
| --- | --- | --- |
| P1 | Yetkili Teknik Denetim ekranının gerçek WordPress oturumunda görünümü ve mevcut 62 kaydı doğrudan okuma bekliyor. PHP testi uygulandı. Elle içe aktarma yapılmadı. | `class-hmt-registry-audit.php` → `HMT_Registry_Audit::render()` ve `render_zonguldak_images()`, `cdd64f6` / `e8aec37` |
| P1 | Directorist’in sürüm sorgulu bir CSS isteği önceki tekrarda 503 döndürdü. İlk turdaki 34 varlık hatasının 33’ü yeniden istekte toparlandı. CDN ve sunucu günlükleriyle kök neden doğrulanmadı. | Rapordaki varlık kayıtları ve yerel `sayfa-kanitlari.json`, `dbe7d1a` |
| P2 | Tienne’in özgün dosyalarında `ğ`, `Ğ`, `İ` yedek fontla görüntüleniyor. TR Ekonomi, Belediyecilik ve Spor’da bazı metinlere başka CSS font ailesi uygulanıyor. TR ana sayfada kapak ilk HTML’den sonra değişiyor. Gezilecek Yerler ve Etkinlikler’de DOM sırası değişti, kullanıcıya eski tasarımın boyandığı doğrulanmadı. | `class-hmt-registry-design.php` → `HMT_Registry_Design::register()`, `9249ea4`. Kapak ve başlık için `dbe7d1a` tarayıcı kayıtları. |
| P2 | Görünür H1 ve başlık hiyerarşisi, 30 görünümde çift Open Graph başlığı, geriye kalan yinelenen açıklamalar ve Twitter/Schema sahipliği açık. İki il kökünde ThinkRank focus keyword boş. Konu ve Rank Math kayıtları yetkili panelde doğrulanmadı. | `class-hmt-topic-seo.php` → `HMT_Registry_Topic_SEO::register_staging_topic_output()`, `76c2698` / `f4efe45` |
| P2 | EN çerez bildirimi Türkçe görünüyor. EN Tatil Planlayıcı’da 1–30 formu görülmedi. Korunan planlayıcı için değişiklik yapılmadı. Harici telefon, harita, sahiplenme, form gönderimi ve dış paylaşım önizleme akışları uçtan uca test edilmedi. Lighthouse ve saha Core Web Vitals açık. | `class-hmt-registry-design.php` → `register()`. Planlayıcı ve dış akışlar için `dbe7d1a` bulguları. |
| P3 | Bazı Türkçe fotoğraf bölümlerinin ayrı EN yuvası eksik. Doğrulanmış işletme fotoğrafı olmayan kartlar ve iki dilde genel paylaşım görseli kullanan Gezilecek Yerler ile Tatil Planlayıcı kaldı. | `class-hmt-zonguldak-en-images.php` → `HMT_Registry_Zonguldak_En_Images::apply()` ve `replace_social_image()`. Veriler `hmt-central-registry/data/zonguldak-en-images.json`, `23286f5`. [Sayfa bazlı açık kalemler](reference/zonguldak-tr-en-gorsel-denetimi.md) |

Dosya adlarının PHP yolları `hmt-central-registry/includes/` altında. Sonraki oturumun ilk işi yetkili staging ekranında **Araçlar → HMT Merkezî Kayıt → Teknik Denetim** bölümünü açıp mevcut 62 satırı, ayrı 46 adresi ve medya tablosunu salt okunur karşılaştırmak. Ekran doğrulanırsa önce Directorist CSS 503 bulgusunu aynı istekle yeniden ölç. Ölçüm kaydını bu rapora ekle. [Teknik Denetim](https://hellomyturkiye.com/hmt-test/wp-admin/tools.php?page=hmt-central-registry#hmt-audit)

### Kanıtların yeri

46 adreslik sonuç tablosu bu dosyada, panel verisi `hmt-central-registry/data/zonguldak-quality-audit.php` içinde, görsel medya kimlikleri aşağıdaki raporda sürüm kontrolünde. Ham ekran görüntüsü ve test kanıtları `/workspace/hmt-calisma/zonguldak-qa/` altında saklandı. İki JSON dosyasında 46 ayrı adres ve iki ZIP’te CRC kontrolü doğrulandı. [TR/EN görsel raporu](reference/zonguldak-tr-en-gorsel-denetimi.md)

| Kanıt | SHA-256 |
| --- | --- |
| `teknik-denetim.json` | `7919c13d198103da4d992f1984daf2ba0ebade9d45540c371886f7aa0ba80a38` |
| `sayfa-kanitlari.json` | `43ea9d54a14aa3abd4372e21fb443828ad9c762fca6b6ed4514678f4b1d69493` |
| `ekran-kaniti.zip` (322 dosya) | `411e5aa878c0c62219e8bead922c2f85e27601e819b9a3a69112b04ef78073dd` |
| `tr-en-gorsel-kaniti.zip` (114 dosya) | `aa0186e2640a08bc2721093df53d0bf5b59c88b6686ff6c6f26b4bdf146ee4cd` |

### Yalnız test ortamı için geri alma

1. Geri alma gerekirse hedefin bağlantı kimliği `258759328` olduğunu teyit et. Paketleri `/workspace/hmt-calisma/geri-alma/` altında saklanan kopyalardan ve aşağıdaki SHA-256 ile doğrula.
2. Yalnız son üç kapağın değişikliğini geri almak için **0.4.16** ZIP’ini mevcut Merkezî Kayıt eklentisinin üzerine kur. Tüm İngilizce görsel eşleştirmelerinin öncesine dönmek gerekirse alternatif paket **0.4.13**. Eklentinin aynı dizinine yaz ve etkin sürümü doğrula. Teknik Denetim içe aktarma düğmesini kullanmak bu geri dönüşün parçası değil.
3. Geri dönüşten sonra EN Ana sayfa, Eğitim, Etkinlikler, TR/EN Sağlık, TR Planlayıcı 1/30 gün ve Teknik Denetim için ilk HTML ve tarayıcı kontrollerini yeniden çalıştır. Geri yükleme bu devirde uygulanmadı.

| Paket | Kaynak commit | SHA-256 |
| --- | --- | --- |
| `hmt-central-registry-0.4.17.zip` | `23286f5` | `b19589dce14a87d6edf43e6dac9b9deb44945aa33b12a0d6215e99d76bb734c3` |
| `hmt-central-registry-0.4.16.zip` | `d1122e2` | `7c6defcfd37e51d2e3110cd1046427c975b59b5cbafc32e60b60c6e990a7d81f` |
| `hmt-central-registry-0.4.13.zip` | `f4efe45` | `ad12e642612d0635b691e26adf91c332c81d554f36eee94d8a5278cac78064e1` |

### Etkin WordPress eklentileri

`/hmt-test` WordPress konektöründen salt okunur olarak doğrulanan 67 etkin eklenti. Canlı kurulumun sürümleri bu kayıtta yer almaz.

<details>
<summary>Etkin eklenti listesi</summary>

| Dizin ve giriş dosyası | Sürüm | Etki alanı |
| --- | --- | --- |
| `ads-txt/ads-txt` | `1.4.6` | Site |
| `angie/angie` | `1.1.19` | Site |
| `code-snippets/code-snippets` | `4.1.0` | Site |
| `complianz-terms-conditions/complianz-terms-conditions` | `1.4.1` | Site |
| `complianz-gdpr/complianz-gpdr` | `7.5.7` | Site |
| `contact-form-7/wp-contact-form-7` | `6.2.6` | Site |
| `webp-converter-for-media/webp-converter-for-media` | `6.7.2` | Ağ |
| `directorist/directorist-base` | `8.12` | Site |
| `duplicate-page/duplicatepage` | `4.5.9` | Site |
| `elementor/elementor` | `4.3.6` | Site |
| `essential-addons-for-elementor-lite/essential_adons_elementor` | `6.8.9` | Site |
| `hello-my-turkiye/hello-my-turkiye` | `1.0.0` | Site |
| `hmt-banner-planlayici/hmt-banner-planlayici` | `0.1.1` | Site |
| `hmt-bartin-21-pilot/hmt-bartin-21-pilot` | `0.3.12` | Site |
| `hmt-central-core/hmt-central-core` | `5.3.5` | Site |
| `hmt-directorist-photo-bridge/hmt-directorist-photo-bridge` | `0.2.4` | Site |
| `hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu` | `1.3.2` | Site |
| `hmt-events-editorial-only/hmt-events-editorial-only` | `0.6.6` | Site |
| `hmt-footer-bridge/hmt-footer-bridge` | `0.1.4` | Site |
| `hmt-about-editorial/hmt-about-editorial` | `1.0.3` | Site |
| `hmt-central-banner/hmt-central-banner` | `0.4.4` | Site |
| `hmt-sistem/hmt-sistem` | `9.1` | Site |
| `hmt-central-registry/hmt-central-registry` | `0.4.17` | Site |
| `hmt-shared-design-shell/hmt-shared-design-shell` | `1.3.0` | Site |
| `hmt-design-center/hmt-design-center` | `1.6.1` | Site |
| `hmt-travelpayouts-drive/hmt-travelpayouts-drive` | `1.0.0` | Site |
| `hmt-shopping-native-bridge/hmt-shopping-native-bridge` | `0.1.29` | Site |
| `hmt-shopping-zonguldak/hmt-shopping-zonguldak` | `0.2.0` | Site |
| `hmt-zonguldak-home-refine/hmt-zonguldak-home-refine` | `1.0.2` | Site |
| `hmt-municipality-zonguldak/hmt-municipality-zonguldak` | `1.0.3` | Site |
| `hmt-dentistry-zonguldak/hmt-dentistry-zonguldak` | `1.0.1` | Site |
| `hmt-pharmacies-zonguldak/hmt-pharmacies-zonguldak` | `1.0.7` | Site |
| `hmt-economy-zonguldak/hmt-economy-zonguldak` | `1.1.6` | Site |
| `hmt-zonguldak-egitim-editorial/hmt-zonguldak-egitim-editorial` | `1.2.2` | Site |
| `hmt-zonguldak-egitim-gorsel/hmt-zonguldak-egitim-gorsel` | `1.0.4` | Site |
| `hmt-zonguldak-egitim/hmt-zonguldak-egitim` | `1.2.0` | Site |
| `hmt-zonguldak-places-data/hmt-zonguldak-places-data` | `1.4.0` | Site |
| `hmt-zonguldak-about-guide/hmt-zonguldak-about-guide` | `1.0.1` | Site |
| `hmt-medical-zonguldak/hmt-medical-zonguldak` | `1.2.7` | Site |
| `hmt-opticians-zonguldak/hmt-opticians-zonguldak` | `1.0.3` | Site |
| `hmt-psychology-zonguldak/hmt-psychology-zonguldak` | `1.0.2` | Site |
| `hmt-health-zonguldak/hmt-health-zonguldak` | `1.1.1` | Site |
| `hmt-sports-zonguldak/hmt-sports-zonguldak` | `1.0.3` | Site |
| `hmt-zonguldak-tarih-veri/hmt-zonguldak-tarih-veri` | `1.1.1` | Site |
| `hmt-zonguldak-holiday-bridge/hmt-zonguldak-holiday-bridge` | `1.0.0` | Site |
| `hmt-zonguldak-ulasim-rehberi/hmt-zonguldak-ulasim-rehberi` | `2.2.2` | Site |
| `hmt-private-clinics-zonguldak/hmt-private-clinics-zonguldak` | `1.0.2` | Site |
| `hmt-hearing-aids-zonguldak/hmt-hearing-aids-zonguldak` | `1.0.1` | Site |
| `hmt-hospital-15-demo/hmt-hospital-15-demo` | `0.1.5` | Site |
| `hmt-contact-editorial/hmt-contact-editorial` | `1.0.2` | Site |
| `hmt-isletme-sahiplenme/hmt-isletme-sahiplenme` | `1.1.0` | Site |
| `html5-maps/freehtmlmap` | `1.7.1.8` | Site |
| `imunify-security/imunify-security` | `4.1.4` | Site |
| `interactive-svg-map/interactive-svg-map` | `3.0.0` | Site |
| `jetpack/jetpack` | `16.4` | Site |
| `litespeed-cache/litespeed-cache` | `7.9.4` | Site |
| `polylang/polylang` | `3.9.2` | Site |
| `seo-by-rank-math/rank-math` | `1.0.282` | Site |
| `really-simple-ssl/rlrsssl-really-simple-ssl` | `9.8.4` | Ağ |
| `secure-custom-fields/secure-custom-fields` | `6.9.10` | Site |
| `google-site-kit/google-site-kit` | `1.192.0` | Site |
| `thinkrank/thinkrank` | `2.23.0` | Site |
| `insert-headers-and-footers/ihaf` | `2.4.1` | Site |
| `wp-consent-api/wp-consent-api` | `2.1.0` | Site |
| `wpforms-lite/wpforms` | `2.0.5.2` | Site |
| `wp-mail-smtp/wp_mail_smtp` | `4.10.5` | Site |
| `wp-ultimate-csv-importer/wp-ultimate-csv-importer` | `9.3.1` | Site |

</details>

## 25 Kasım 2026 — Görev 7 Mac bağımsız regresyonu

Aday HMT Interactive SVG Map Başlatma Koruması **0.1.0**, kaynak [7fe1afd](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/7fe1afd5c7b0844203d6a1c6478e3a79b2d886ae). Kayıt kullanıcının bildirdiği bağımsız Mac koşusuna dayanır.

| Kontrol | Sonuç |
| --- | --- |
| SHA-256 | 3/3 başarılı |
| JavaScript sözdizimi | Başarılı |
| Chromium regresyonu | 5/5 başarılı. Başarısız 0, atlanan 0, iptal edilen 0. Toplam 17024.824386 ms. |
| Mac PHP | PHP kurulu olmadığı için çalıştırılmadı. |
| Ayrı Codex PHP kanıtı | Görev 6’da PHP 7.4 ile 11/11 sentetik filtre kontrolü ve iki PHP dosyasının sözdizimi kontrolü geçti. [Görev 6 test raporu](plugins/hmt-svg-map-init-guard/README.md) |

**Görev 8 bekliyor.** WordPress’e yükleme veya etkinleştirme yapılmadı. [Staging kurulum, saha kabulü ve geri alma prosedürü](reference/zonguldak-audit-validation/GOREV-8-STAGING-KURULUM-VE-GERI-ALMA.md).

## 25 Kasım 2026 — Görev 8 staging ön kontrolü

Kullanıcı staging yükleme/etkinleştirme ve iki hedefin saha kabulünü onayladı. Paket SHA-256, site `258759328` ve Interactive SVG Map 3.0.0 doğrulandı. Ana sayfadaki gerçek Türkiye haritası Fla-shop ve 81 il yolu bulundu. WordPress bağlantısı yerel ZIP aktarımını başlatamadı. Tarayıcıdaki staging formu hazır, paket yüklenmedi ve etkinleştirilmedi. Saha kabulü bekliyor. [Ön kontrol kanıtı ve Mac kabul komutları](reference/zonguldak-audit-validation/GOREV-8-MAC-SAHA-KABULU.md).

## 25 Kasım 2026 — Görev 8 staging etkinleştirmesi

Kullanıcı 0.1.0 adayını yükledi. Site `258759328` üzerinde yalnız aday etkinleştirildi. Diş Sağlığı TR ve ana sayfa ön kontrollerinde doğru başlatıcı HTML'de görüldü ve ilgili SVG konsol hatası gözlenmedi. Fla-shop 81 il yolunu ve renk paletini korudu, üç genişliğe uyum sağladı. [Kanıtlar ve bağımsız Mac kabulü](reference/zonguldak-audit-validation/GOREV-8-MAC-SAHA-KABULU.md). Şehir hedefleri, tıklama, zoom ve ağ teyidi bekliyor.

## 25 Kasım 2026 — Görev 8 otomatik ana sayfa saha kabulü

Yalnız staging Türkiye ana sayfasında kalan kontroller otomatik tamamlandı. 1440/768/390 px’de 81/81 il rengi eşleşti. Bağlantı atanan 28 ilin tıklama hedefleri 28/28 eşleşti, navigasyonlar ağa çıkmadan engellendi. Adana hover üç boyutta geçti. Zoom kontrolleri DOM’da mevcut, kullanıcıya görünür değil. Koruma başlatıcısı HTTP 200, ilgili SVG hatası 0. Diş Sağlığı Mac testinin tamamlandığı kullanıcı tarafından bildirildi. Harita, imza ve WordPress üzerinde değişiklik yapılmadı. [Rapor, otomatik test ve kanıtlar](reference/zonguldak-audit-validation/home-map-acceptance/ANA-SAYFA-SAHA-KABULU.md).

## 25 Kasım 2026 — Görev 9 merkezî SEO adayı

Sadece Zonguldak Diş Sağlığı TR/EN için merkezî profil ile tek çıktı sahibi hazırlandı. PHP sentetik testleri ve iki staging HTML kaydının 390/768/1440 px Chromium tekrarları geçti. Dört mükerrer sosyal alan teke indi, doğru konu URL/görsel ve görünür H1 doğrulandı. Staging noindex/nofollow korundu. TR'nin bölüm ItemList’i ve üç görünür işletme kaydı saklandı. EN’de işletme görünmediğinden liste eklenmedi. Kurulu 1.0.1 PHP kaynak görüntüleme isteği erişim reddi aldı. Hook sırası henüz sahada doğrulanmadı. Aday yüklenmedi/etkinleştirilmedi. [Kaynak, kök neden, test ve geri alma](plugins/hmt-topic-seo-center/README.md).

## 25 Kasım 2026 — Görev 9B kurulum öncesi doğrulama

Diş Sağlığı 1.0.1 PHP’si GitHub’da bulundu ve yerelde adayla birlikte çalıştırıldı. TR’de iç legacy tamponu ve dış merkezî tampon, EN’de yalnız merkezî tampon beklendiği gibi çalıştı. TR legacy JSON-LD’si kayıtlı staging çıktısıyla eşleşti. Yayındaki CSS repo dosyasıyla bayt düzeyinde aynı. İşletme ItemList’i render edilen kart verisine bağlı, beş kapsam dışı yanıt değişmedi. Sunucu PHP kopyası ve gerçek hook izi halen açık. [Kanıtlar, cPanel yolu ve regresyon testi](reference/zonguldak-audit-validation/seo-preinstall/GOREV-9B-DOGRULAMA.md). WordPress’e yükleme/etkinleştirme yapılmadı.

## 25 Kasım 2026 — Görev 9C ön kontrolü

Aday bütünlüğü ve 1.0.1 PHP kopyasının Git eşitliği doğrulandı. Güncel Diş Sağlığı TR/EN ön ölçümü HTTP 200 ve noindex/nofollow verdi. Yerel regresyon geçti. Tam staging dosya/DB yedeğine erişilemediği için WordPress'e yükleme ya da etkinleştirme yapılmadı. [Sonuç ve başlangıç kanıtı](reference/zonguldak-audit-validation/seo-staging-pilot/GOREV-9C-ON-KONTROL.md).
