# HMT 23 Sayfa Türü — Merkezî Tasarım Bağlantı Matrisi ve Staging Kabul Kaydı

**Tarih:** 13 Aralık 2026
**Dal:** `dev/hmt-23-pages-81-central` (HEAD `8b21653`)
**Referans standart:** `/Users/suki/Downloads/HMT-81-IL-OPENCODE-INCELEME-RAPORU.md`
**Kapsam:** Salt okunur tespit ve bağlantı kaydı. Bu belge yeni bir tasarım önerisi değildir; mevcut renderer'ları, mevcut merkezî katmanı ve gerçek eksikleri kaydeder.

Bu belge üç şeyi ayırır:

1. **Teknik kanıt:** Kaynak kod ve staging HTTP yanıtıyla doğrulanan davranış.
2. **Teknik bağlantı durumu:** Tasarım profili → gerçek renderer zincirinin çalışıp çalışmadığı.
3. **Görsel kabul:** Yalnız Birol'a ait onay. Teknik bağlantı görsel kabul sayılmaz.

---

## 1. Birol staging kabul kaydı

`8b21653e26a7330c3b0e339d6b3ab0b1871b76b0` staging'e kuruldu ve Birol tarafından gerçek kullanıcı akışında kabul edildi.

- **Kabul edilen kapsam:** Türkiye geneli tasarım yönetimi, ile özel tasarım, taslak kaydetme, yayınlamadan önizleme, onay/yayınlama, ortak tasarıma dönüş, sürüm geçmişi/geri alma ve Bartın Alışveriş tasarımının korunması.
- **Paket:** `/Users/suki/HMT-STAGING-ACCEPTANCE-8b21653`; arşiv SHA-256 `b810de98e4236bd6097135b5ad77d377e9a788850d2e2965e9b111aa53f82af9`.
- **Teknik kayıt:** 40/40 hedefli tasarım profili kontrolü `7ead9a7` üzerinde geçti; talimat gereği `8b21653` için yeniden çalıştırılmadı.
- **Kapsam dışı bırakılan örnek:** Düzce Alışveriş'in özgün içeriği henüz hazırlanmadığı için içerik kabulüne dâhil edilmedi. Bu, Düzce'nin tasarım altyapısından çıkarıldığı anlamına gelmez.
- **Görsel kabul:** Bu belgedeki hiçbir satır yeni bir görsel kabul iddiası taşımaz.

---

## 2. Doğrulanan ortam gerçekleri

### 2.1 81 il kökü taraması (`?hmt_konu=places`)

81 il kökü staging'de HTTP ile tarandı. Sonuç:

| Gözlem | Sayı | İller |
| --- | --- | --- |
| `body.hmt-dc-active` + entegre `hmtip--topic` pilot çıktısı | 3 | Zonguldak, Bartın, Düzce |
| Diğer kökler (HTTP 200, merkezî tasarım sınıfı yok) | 78 | Kalan tüm iller |

- Bartın ve Düzce'de `?hmt_konu=places` gerçekten konu içeriğine geçer.
- Diğer 78 ilde kök sayfa `?hmt_konu` ile konuya geçmez; her konu ayrı bir WordPress sayfasıdır (örnek: `/bolu-alisveris/`, `/bolu-gezilecek-yerler/`, `/bolu-saglik/`).
- `hmt_dc_scope()` yalnız Zonguldak (#6984/#6985) ve Registry'de `shared_guide` etkin iller için doğrudur. Ham `registry.json`'da yalnız Bartın `shared_guide: true`'dur; etkin katalog `hmt_registry_shared_provinces` seçeneğiyle değişebilir. Düzce staging'de paylaşılan tasarım gibi davranmaktadır.

### 2.2 Tasarım belirteçlerinin (token) gerçek tüketicileri

15 `--hmt-dc-*` değişkenini tüketen dosyalar:

| Dosya | Tüketim | Nerede yüklenir |
| --- | --- | --- |
| `hmt-design-center/assets/center.css` | Tam (15 değişken) | Yalnız `hmt_dc_scope()` sayfaları (Zonguldak + paylaşılan iller) |
| `hmt-shared-design-shell/assets/shell.css` + `cities.css` | Kısmi | Yalnız 5 kurumsal sayfa ve `/sehirler` dizin sayfaları |
| `hmt-zonguldak-holiday-bridge/assets/holiday-layout.css` | Kısmi | Tatil Planlayıcı hedefi |
| `hmt-design-center/assets/restaurant-editorial.css` | Kısmi (7 referans) | Restoran adaptörü hedefi |
| `hmt-central-banner/assets/banner-visual-06.css` | 1 (`--hmt-dc-accent`) | Banner'ın gerçekten basıldığı sayfalar |

**Sonuç:** Bir il/konu alt sayfasında `body.hmt-dc-tokens` üretilse bile bu değişkenleri tüketen merkezî CSS çoğu sayfa türünde yüklü değildir. Sağlık, tarih, eğitim, ekonomi, belediyecilik, ulaşım, konaklama, restoran (adaptör hedefi dışında), gezi ve planlayıcı ailelerinin kendi CSS'leri `--hmt-dc-*` okumaz; kendi yerel değişkenlerini kullanır (`--hh-*`, `--hmt-topic-*`, `--hmt-food-*`, `--hmt-shop-*`, `--hmt-b-*`).

### 2.3 Bağlam ve önizleme çözümü

- `hmt_dc_current_page_context()` konu anahtarını yalnız `?hmt_konu` üzerinden okur; yoksa `home` kabul eder.
- İl, yalnız `HMT_Registry::province_for_page()` ile çözülür. Bu fonksiyon yalnız il **kök** sayfalarını tanır (`page_index` yalnız kök ID'leri içerir). Alt sayfalarda dizi `('','')` döner.
- Sonuç: `/bolu-alisveris/` gibi gerçek konu alt sayfalarında tasarım profili bağlamı `home` + boş il olur; Alışveriş profili uygulanmaz.
- `hmt_dc_design_preview_url()` her zaman il kökü + `hmt_konu` üretir. `?hmt_konu` içeriği değiştirmeyen illerde önizleme, istenen konu yerine kök/ana sayfa renderer'ını gösterir.

### 2.4 Yönetim görünürlüğü

- `hmt_dc_design_topics()` = Registry'nin 21 konusu + `home` + `health` = **23**. `hospitals` hariç tutulur ve `health`'e eşlenir.
- Design sekmesindeki il listesi 81 ili kapsar; kapsam `global` veya `province` seçilebilir.
- Yönetim görünürlüğü 23/23'tür. Eksik olan, görünürlükten sonraki renderer bağlantısıdır.

---

## 3. 23 satırlı bağlantı matrisi

Sütun açıklaması:
- **Renderer kanıtı:** Staging HTTP çıktısı veya kaynak kodla görülen gerçek çıktı ailesi.
- **Bağlantı bugün:** Tasarım profilinin bu türe ulaşma durumu.
- **Önizleme:** `hmt_dc_design_preview_url()` hedefinin doğru renderer'a gitmesi.
- **Durum:** Bağlı / Kısmi / Eksik / Kanıt eksik.

| # | Sayfa türü | Renderer kanıtı | Bağlantı bugün | Önizleme | Durum |
| --- | --- | --- | --- | --- | --- |
| 1 | `home` | Z/B/D entegre pilot; diğerleri il özel (Bolu `hmt-dz-hero`) | Pilot: bağlı. 78 il: alt sayfa değil, kök; il çözülür, token tüketici yok | Pilot doğru; 78 ilde kök doğru ama token tüketimi yok | Kısmi |
| 2 | `places` | Z/B/D entegre; Bolu `hmt-places-*` | Pilot CSS bağlı; Bolu'da token tüketimi yok, bağlam alt sayfada çözülmüyor | Pilot doğru; Bolu alt sayfada yanlış | Kısmi |
| 3 | `holiday_planner` | Z/B/D entegre + holiday bridge; Bolu `hmt-planner` (#1619) | `holiday-layout.css` token tüketir; motor korunur | Yanlış hedef riski (alt sayfa) | Kısmi |
| 4 | `events` | Z/B/D entegre; events editorial CSS ayrı family | Pilot bağlı; diğer il kanıtı yok | Doğrulanmadı | Kanıt eksik |
| 5 | `restaurants` | Z/B/D entegre; Bolu #5181 çıktısında HMT renderer sınıfı yok | Restoran adaptör CSS'i token tüketir; 78 il sayfasında adaptör hedefi doğrulanmadı | Doğrulanmadı | Kanıt eksik |
| 6 | `accommodation` | Z/B/D entegre; Bolu #5183 çıktısında HMT renderer sınıfı yok | Konaklama adaptörü var; token tüketimi sınırlı | Doğrulanmadı | Kanıt eksik |
| 7 | `beaches` | Z/B/D entegre; 27 kıyı / 54 iç il yönlendirmesi | Plaj adaptörü var; iç il karşılığı veri kabulü bekliyor | Doğrulanmadı | Kanıt eksik |
| 8 | `transport` | Z/B/D entegre; Bolu #1621 `hmt-duzce-*` family | Token tüketimi yok | Alt sayfada yanlış | Eksik |
| 9 | `history` | Z/B/D entegre; Bolu `hmt-history-*` | Token tüketimi yok | Alt sayfada yanlış | Eksik |
| 10 | `shopping` | Z/B/D entegre; Bolu #1559 `hmt-shop-page`; adaptör + sözleşme v0.2 | Referans tür: adaptör ve sözleşme var; 78 il token köprüsü yok | Alt sayfada yanlış | Kısmi |
| 11 | `education` | Z/B/D entegre; Bolu `hmt-edu-*` | Token tüketimi yok | Alt sayfada yanlış | Eksik |
| 12 | `health` | Z/B/D entegre; Bolu `hmt-health-*`; 8 rehberlik aile | `--hh-*` yerel değişkenleri; `--hmt-dc-*` köprüsü yok | Alt sayfada yanlış | Eksik |
| 13 | `medical` | Sağlık ailesi üreticisi (`health-guides.css`) | Sağlık ailesiyle aynı eksik | Alt sayfada yanlış | Eksik |
| 14 | `pharmacies` | Sağlık ailesi üreticisi | Aynı | Alt sayfada yanlış | Eksik |
| 15 | `private_clinics` | Sağlık ailesi üreticisi; Bolu bağlantısı `/bolu--ozel-klinikler/` (çift tire) | Aynı + URL veri hatası ayrı rapor konusu | Alt sayfada yanlış | Eksik |
| 16 | `dentistry` | Sağlık ailesi üreticisi | Aynı | Alt sayfada yanlış | Eksik |
| 17 | `psychology` | Sağlık ailesi üreticisi | Aynı | Alt sayfada yanlış | Eksik |
| 18 | `opticians` | Sağlık ailesi üreticisi; Bolu'da `/bolu-optik/` ve `/bolu-optikler/` birlikte bağlantılı | Aynı + mükerrer URL şüphesi ayrı veri denetimi | Alt sayfada yanlış | Eksik |
| 19 | `hearing_aids` | Sağlık ailesi üreticisi; bir Bolu bağlantısı canlı alan adına (`hellomyturkiye.com/hmt-test/`) gidiyor | Aynı + ortam karışıklığı ayrı veri denetimi | Alt sayfada yanlış | Eksik |
| 20 | `economy` | Z/B/D entegre; Bolu `hmt-sector`, `hmt-company`, `hmt-osb` | Token tüketimi yok | Alt sayfada yanlış | Eksik |
| 21 | `municipality` | Z/B/D entegre; Bolu `hmtb-*` | Token tüketimi yok | Alt sayfada yanlış | Eksik |
| 22 | `sports` | Z/B/D entegre; Bolu TR bağlantısı `/bolude-spor/` → HTTP 404 | Token tüketimi yok; hedef URL doğrulanamadı | Alt sayfada yanlış | Kanıt eksik |
| 23 | `about` | Z/B/D entegre; Bolu `hmt-places-*` | Token tüketimi yok | Alt sayfada yanlış | Eksik |

**Not:** Z/B/D satırlarında "entegre" ifadesi aynı entegre pilot renderer ailesini ifade eder. Doğrudan 81 il tarama kanıtı `?hmt_konu=places` sorgusu içindir; diğer konular her ilde yeniden taranmadı. Her konunun görseli ayrıca kabul edilmiş demek değildir.

---

## 4. Sağlık ailesi (8 sayfa türü)

- Raporun standardı: 1 Sağlık ana sayfası + 7 alt rehber (Eczaneler, Özel Klinikler, Diş Sağlığı, Psikoloji, Medikal, Optikler, İşitme Cihazları).
- Ayrı "Hastaneler" alt sayfası yoktur; hastane bilgisi Sağlık ana sayfasında kalır. `hospitals` konusu `health`'e eşlenir.
- Registry tarafında `health-guides.css` sekiz mevcut üretici için ortak palet tanımlar. Staging'de Bolu Sağlık sayfası `hmt-health-*` sınıflarıyla gerçek içerik üretmektedir.
- Tasarım Merkezi bağlantısı açısından eksik: `--hmt-dc-*` → `--hh-*` / `--hmt-health-*` köprüsü yoktur.
- Alt rehberlerin tek tek HTML envanteri bu turda çıkarılmadı; "kanıt eksik" olarak işaretlendi.

---

## 5. Gerçekten eksik bağlantılar (öncelik sırası)

1. **Alt sayfa bağlam çözümü:** Konu alt sayfası → (il, konu). İl, kök ata üzerinden; konu, mevcut Registry sınıflandırması/alias verisi üzerinden çözülmeli. Yeni şehir bazlı kod yok.
2. **Önizleme hedefi:** Kök + `?hmt_konu` yerine, içeriği `?hmt_konu` ile değişmeyen illerde gerçek konu sayfası hedeflenmeli. Paylaşılan illerde mevcut davranış korunmalı.
3. **Token köprüsü:** Tek merkezî CSS/adapter katmanında `--hmt-dc-*` değişkenlerinin her gerçek renderer ailesinin mevcut yerel değişkenlerine eşlenmesi. Düzen, bölüm sırası, fotoğraf ve işlev değişmemeli; yalnız tasarım değişkenleri bağlanmalı.
4. **Sözleşmeler:** Yalnız `shopping.json` var. Diğer 22 türün sözleşmesi onaylı rapordaki bölüm standartlarından üretilmeli. Sözleşme tek başına tamamlanma sayılmaz; matristeki renderer bağlantısı ayrı kanıt ister.
5. **TR/EN parite ve URL veri hataları:** Çift tire, aynı konuya iki farklı optik URL'si, canlı alan adına giden bağlantı ve 404 spor bağlantısı tasarım işi değildir; ayrı veri denetimi olarak raporlanmalı. Bu tur düzeltilmedi.

---

## 6. Uygulama grupları (her grupta ayrı yerel commit)

| Grup | İş | Koruma | Durma noktası |
| --- | --- | --- | --- |
| A | Bu kabul kaydı ve matris | Salt okunur; kod yok | Yerel commit |
| B | Alt sayfa bağlam çözümü + önizleme hedefi | Zonguldak paylaşılan davranışı aynen; yeni şehir kodu yok | PHP lint + hedefli kontrol |
| C | Token köprüsü — sağlık ailesi (8 tür) | Yerleşim/içerik değişmez | Birol görsel kabulü |
| D | Token köprüsü — uzun rehberler (tarih, eğitim, ekonomi, belediyecilik, ulaşım, hakkında) | Aynı | Birol görsel kabulü |
| E | Token köprüsü — işletme/rehber aileleri (restoran, konaklama, plaj, alışveriş, gezi, planlayıcı, etkinlik) | Aynı | Birol görsel kabulü |
| F | Kalan 22 sayfa sözleşmesi (veri) | Renderer değişmez | Sözleşme doğrulaması |

Grup B, görsel değişiklik üretmediği için ilk uygulama adayıdır. C–E görsel kabul gerektirir ve tek başına "tamamlandı" sayılamaz.

### Uygulama kaydı

| Grup | Yerel commit | Durum |
| --- | --- | --- |
| A | `cf29a01` | Bu belge kaydedildi. |
| B | `b83100a` | Bağlam çözümü ve önizleme hedefi uygulandı. |
| C | `34d2ca5` | Sağlık ailesi (8 tür) token köprüsü. |
| D | `ed8be94` | Tarih, ekonomi, belediyecilik, spor, hakkında, etkinlik, eğitim köprüsü. |
| E | `af00d7a` | Konaklama, plajlar, alışveriş, restoran köprüsü. |
| F | `701fcb9` | 23/23 sayfa sözleşmesi doğrulandı (mevcut `shopping` + 22 yeni). |
| G | `5f586a2` | TR/EN konu hedefi doğrulaması, yanlış önizlemenin reddi, gerçek konu URL'lerinin önbellek temizliği. |
| E2 | `f583950` | Yalnız renderer'ın gerçekten okuduğu değişkenler köprülendi; 24 kural, 65 bildirim. |
| F2 | `bc8046b` | İlk sağlık alt rehberi sözleşmesi revizyonu (Bolu envanteri). |
| H | `03166f7` | 7 sağlık alt rehberi sözleşmesi Registry'deki Bartın gelişmiş TR/EN şablonlarına göre yenilendi. Bolu'nun eksik sayfaları standart kabul edilmedi. |
| I | `79f71a5` | TR/EN ayrı ve doğrulanmış önizlemeler; kontrollü, geri alınabilir ortak renderer geçişi. |
| J | `0896df1` | Renderer seçimi gerçek üretici koşuluyla bütünleşti; boş/yer tutucu çıktı eski sayfayı korur; kaydet/geri al hedefli TR/EN temizliği yapar. |
| K | `ba904f3` | Shopping adaptörü gerçek konu sayfasına ve imzalı önizlemeye bağlandı; önizleme başarısızlık nedeni panelde gösterilir. |

**Köprü mimarisi:** `assets/renderer-tokens.css` yalnız `body.hmt-dc-tokens` altında çalışır. Bu sınıf yalnız yayınlanmış bir profil veya imzalı önizleme varsa eklenir; profil yoksa onaylı varsayılan görünüm hiç değişmez. Köprü yalnız mevcut yerel özel değişkenleri yeniden tanımlar; düzen, içerik, bağlantı veya işlev kuralı eklemez. `tests/renderer-tokens.php` bunu denetler: 24 kural, 110 bildirim, tümü mevcut değişkenler ve izinli 15 token.

**Köprünün gerçek sınırı:** Bazı ailelerin renderer CSS'i değişken kabuğu sunmaz (ör. `places` ve `hmt-duzce-*` ulaşım çıktısı; ikincisinin kaynağı bu baseline'da yok). Bu ailelerde değişken eşlemesi uydurulmadı. Ayrıca Tatil Planlayıcı motoruna dokunulmadı; mevcut `holiday-layout.css` token tüketimi korunur.

### Gerçek entegrasyon durumu (Grup F sonrası)

| Katman | Durum | Kanıt |
| --- | --- | --- |
| Yönetim görünürlüğü (23 tür × 81 il) | Bağlı | `hmt_dc_design_topics()`, Design sekmesi |
| Alt sayfa bağlamı ve önizleme hedefi | Bağlı | `b83100a`, `5f586a2`; `tests/page-context.php` 31/31 |
| Hedefli önbellek temizliği | Bağlı | `5f586a2`: doğrulanmış TR/EN konu sayfası URL'leri mevcut LiteSpeed temizliğine eklendi |
| Token köprüsü (değişken kabuğu olan aileler) | Bağlı, profile bağlı | `34d2ca5`, `ed8be94`, `af00d7a`; 24 kural / 110 bildirim |
| Sayfa sözleşmeleri | 23/23 | `701fcb9`, `tests/page-contracts.php` 23/23 |
| Değişken kabuğu olmayan renderer'lar | Açık | Gezilecek Yerler `hmt-places-*`, Ulaşım `hmt-duzce-*` (kaynak baseline'da yok), eski ana sayfa `hmt-dz-hero`: merkezî değişken tanımı yok; yalnız renk/CSS eklemek ortak sayfa entegrasyonu sayılmaz |
| Ortak renderer geçişi | Kontrollü, varsayılan kapalı | `79f71a5`, `0896df1`: il/konu bazında opt-in, imzalı önizleme, eski içeriğe anında dönüş, boş içerikte eski sayfa |
| Görsel kabul | Birol'a bağlı | Bu belge kabul iddia etmez |

**Grup B kapsamı:** `includes/page-context.php` eklendi; `hmt_dc_current_page_context()` alt sayfalarda kök ata üzerinden il, gerçek slug üzerinden konu çözer; `?hmt_konu` önceliğini korur; alakasız il alt sayfalarına `home` profili uygulanmaz. `hmt_dc_design_preview_url()` ayrı konu sayfası kullanan illerde gerçek konu sayfasını hedefler.

**Grup B doğrulama:** Ortamdaki PHP 8.3 php-wasm çalışma zamanı kullanıldı. Değişen dört PHP dosyası lint'ten geçti ve `tests/page-context.php` 28/28 geçti.

---

## 7. Bu turda yapılmayanlar

- Staging'e yeni paket kurulmadı; canlıya dokunulmadı.
- G18 başlatılmadı.
- Yeni şehir/veri/fotoğraf üretilmedi.
- Hiçbir onaylı tasarım, bölüm sırası, motif veya fotoğraf değiştirilmedi.
- 40/40 testi tekrarlanmadı.
- Yeni görsel kabul iddia edilmedi.

---

## 8. Kaynaklar

- `plugins/hmt-design-center/hmt-design-center.php`: `hmt_dc_current_page_context()`, `hmt_dc_scope()`, `hmt_dc_base_style()`, token çıktısı, önizleme başlıkları.
- `plugins/hmt-design-center/includes/shopping-editorial.php`: tasarım profilleri, taslak/onay/yayın, `hmt_dc_effective_design()`.
- `plugins/hmt-design-center/includes/central-content-management.php`: 23 tür kataloğu, Design sekmesi, sürüm geçmişi, purge.
- `plugins/hmt-central-registry/includes/class-hmt-registry.php`: 81 il kataloğu, `province_for_page()`, `verified_page_id()`.
- `plugins/hmt-central-registry/includes/class-hmt-page-contract.php` ve `data/contracts/shopping.json`.
- `plugins/hmt-central-registry/includes/mapping-reports/page-mapping-12.php`: mevcut TR/EN konu alias eşlemesi.
- `plugins/hmt-health-zonguldak/assets/health.css`, `plugins/hmt-central-registry/assets/health-guides.css`.
- `plugins/hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php` ve `motion-city.css`.
- `/Users/suki/HMT-STAGING-ACCEPTANCE-8b21653/README-ACCEPTANCE.md`.

---

## 9. Sonraki aşamalar için proje kaydı

Aşağıdakiler bu görevde **uygulanmadı**; yalnız kayda geçirildi:

1. Toplu işletme ekleme, silme, güncelleme ve TR/EN aktarımında otomatik e-posta gönderilmeyecek; gerçek kullanıcı bildirimleri korunacak.
2. İl içerikleri, işletmeler, fotoğraflar ve SEO bilgilerinin tek veri paketiyle aktarılması planlanacak.
3. Gezilecek Yerler eksik fotoğrafları tamamlanacak.

---

## 10. Gerçek staging bulguları ve kök nedenler

- **Bolu Alışveriş:** `/bolu-alisveris/` gerçek bir sayfa olarak yayında. Shopping adaptörü yalnız il kökü + `shared_guide` koşuluyla çalıştığı için alt sayfada devre dışı kalıyordu. `ba904f3` hedefi doğrulanmış kök veya doğrulanmış TR/EN konu sayfası olarak genişletti; imzalı önizleme ve kayıtlı renderer seçimi de kapsama girdi.
- **Bayburt:** İl kökü `7085` yayında. Kökün bağlantı verdiği `/sehirler/bayburt/bayburt-alisveris/` HTTP **404** döndü; yani gerçek konu sayfası yok. Yönetim paneli artık "Bu il/konu/dil için yayınlanmış gerçek konu sayfası bulunamadı." nedenini gösterir; olmayan sayfa önizlenmez.
- **Bolu ortak renderer önizlemesi:** Ortak üretici bu il/konu/dil için doğrulanmış içerik döndürmezse eski sayfa korunur ve imzalı önizlemede nedeni yazılır. Başka ilin verisi kullanılmaz.
- **Alışveriş veri klasörü:** Yalnız `bartin` ve `shared` JSON'ları var. `shared.json` başka bir ilin verisi değil, `{city}` yer tutucularıyla genel şablondur; il dosyası yoksa bu şablon ve ilin mevcut sayfası kullanılır. İl verisi varmış gibi gösterilmez.
- **Açık veri bağımlılığı:** Ortak renderer'ın bir ili gerçek metin, fotoğraf ve işletmelerle beslemesi, o ilin içerik öğelerinin (il/konu/dil) mevcut olmasına bağlıdır. Mevcut sayfa HTML'ini zorla dönüştürmek fotoğraf ve işletme kaybına yol açacağından yapılmadı; bu aktarım ayrı plan maddesidir.
