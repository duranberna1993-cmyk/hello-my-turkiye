# G17-A/2 — EN işletme rehberi boş sayfa: KÖK NEDEN + en küçük düzeltme tasarımı

**Tarih:** 2026-12-02 · **Dal:** `dev/hmt-g17-zonguldak-referans` · **Durum:** Yalnız hazırlık — sunucuya/veritabanına değişiklik yapılmadı, kod adayı yazılmadı (tasarım hazır), 1924'e / G16-A eklentisine / korunan sistemlere dokunulmadı.

---

## 0) Özet — tek cümlelik kök neden

EN sayfa boş çünkü rehber kısa kodunun renderer'ı **`is_page(1918)` ile sayfa kimliğine sabitlenmiş**: 1918 olmayan her sayfada (taslak VEYA yayımlanmış fark etmez) fonksiyon ilk satırda **boş string** döndürüyor (`kanit/konu-senkronu-render-kanit.txt`, satır 689). Dil, slug, staging, listelerin yayın durumu bu noktadan **sonra** gelir ve EN sayfada hiç değerlendirilmez. Kod düzelmeden EN sayfa yayımlansa da boş kalır.

---

## 1) Üretici: eklenti ve renderer (Görev 1)

| Öge | Değer | Kanıt |
|---|---|---|
| Eklenti | `wp-content/plugins/hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php` — header `Version: 1.3.2` | `~/Downloads/HMT-G11-G14-ADAY-V3.1.zip` içindeki teslim adayı (759 satır); SHA-256 `a51e701d787d4bd856981a3b0215836d85183cd7fca9143dcc07d6ff699a1c00` |
| Kısa kod kaydı | `boot()` satır 36: `add_shortcode('hmt_zonguldak_isletme_rehberi', array(__CLASS__, 'render_all_businesses'))` | kaynak |
| Renderer | `render_all_businesses()` satır **688–742**; çıktı `includes/all-businesses-zonguldak.php` şablonundan (arşivde yok — artımlı paket; **sunucuda mevcut**, TR sayfa çalışıyor) | kaynak + canlı GET |
| Canlı çıktı eşleşmesi | 1918 gövdesinde `hmtfood__` ×617 (bu renderer'ın kartları); 1924 gövdesinde standart Directorist ızgarası (`directorist-listing` ×19, `hmtfood` ×1) → 1918'i bu shortcode basıyor | 2026-12-02 GET'ler |
| Sunucu sürüm doğrulaması (salt-okuma, operatör) | `sha256sum …/hmt-directorist-konu-senkronu.php` → beklenen `a51e701d…`; farklıysa çıktıyı paylaş | hazırlanan komut |

Kanca notu: eklentinin `the_content` filtreleri (öncelik 3000/9999) yalnız Zonguldak **konu** sayfalarını (slug `zonguldak`) hedefler; rehber sayfası (slug `tum-listelemeler`) bu filtrelerden geçmez — rehber çıktısı tamamen shortcode'tan gelir.

## 2) Renderer koşulları — satır satır (Görev 2)

1. **Satır 689 (KÖK NEDEN):** `if (!self::test_installation() || !is_page(1918)) { return ''; }`
   - `test_installation()`: `HMT_Central_Core::staging_base_path()` var mı (staging koşulu) — staging'de geçer, sorun değil.
   - `is_page(1918)`: **sabit sayfa kimliği.** EN taslak sayfa (başka ID) → koşul false → **boş string**. Yayımlanmış EN sayfada da aynı.
2. **Satır 690–692** (koruma 1'i geçenler için): `at_biz_dir` / `HMT_Zonguldak_Listing_Tier_300` yoksa "İşletme rehberi şu anda erişilebilir değil." — EN'de bu mesaj da görülmez, çünkü koruma 1 daha önce boş döndürür.
3. **Satır 693:** `get_term_by('slug','zonguldak','at_biz_dir-location')` — dil filtresi yok. Eklentinin **kendi yorumu** (satır 150–152) aynı sınıf fenomeni belgeliyor: *"The current EN language can otherwise hide both source taxonomies"* → EN bağlamında lokasyon terimi görünmez olabilir → "Zonguldak işletmeleri henüz yüklenmedi." (ikincil engel).
4. **Satır 696–701:** `get_posts` `'suppress_filters'=>false` → Polylang sorguyu **mevcut dile göre** filtreler. EN bağlamında tüm listelemeler TR dilindeyse liste boşalabilir (ikincil engel; `at_biz_dir`'in Polylang'da çevrilebilir olup olmadığı ayar-düzeyindedir — her iki durumda da çözüm aynıdır, bkz. 5c).
5. **Satır 704:** `render_card($r,$topic,'tr',…)` — **dil parametresi sabit 'tr'**. Kart üreticisi (`zonguldak-listing-tier.php` satır 40–41: `$en=$lang==='en'`) **EN'i zaten destekliyor** — yalnız bu çağrı TR'ye sabitlenmiş.
6. **Satır 710–728 TR sabitleri:** 12 kategori etiketi Türkçe dizi; `İşletmeni Sahiplen` metni; claim bağlantısı `hmt_claim_link_for_listing((int)$p->ID)` **dil parametresiz** → varsayılan `'tr'` → EN sayfada da TR claim URL'i; `İşletme Detayı` TR.
7. Yayın durumu koşulu: renderer'da **sayfa yayın durumu kontrolü yok**; eklentinin diğer desenlerinde (satır 124–140, 268–270, 314) `post_status==='publish'` + karşılıklı çift şartı vardır — düzeltme bu deseni izleyecek.

## 3) Taslak önizlemesi ↔ yayımlanmış sayfa farkı (Görev 3)

**Fark yok.** Koruma `is_page(1918)` — sorgulanan nesnenin kimliği 1918 değilse sonuç her iki durumda da `''`. Taslak önizlemesinin boş olması sürüm/durum hatası değil; korumanın matematiksel sonucu. Ayrıca koruma `post_status`'e bakmadığı için (690–692'deki mesajlar devre dışı) taslakta da yayında da hata mesajı değil **tamamen boş** çıktı. Sonuç: operatör gözlemi kaynaktan birebir doğrulandı.

## 4) EN boş gelmesinin gerçek nedeni — kanıt zinciri (Görev 4)

1. Kaynak satır 689 (`is_page(1918)` → `return ''`) — **birincil neden**.
2. Koruma tüm sürümlerde var: original (26.312 B), G11-G14 adayı (26.696 B), V3.1 teslimi (46.565 B) → tarihsel tasarım, son kurulumlarla gelmiş regresyon değil.
3. EN sayfa için hiçbir dil/slug/staging koşulu **hiç değerlendirilmiyor** — kod 1918 dışını görmüyor.
4. Koruma düzeltilse bile EN bağlamında ikincil iki engel bekler: terim görünürlüğü (3) ve dil filtresi (4) → en küçük düzeltme üçünü birlikte ele alır (aşağıda), yoksa EN sayfa yarı boş kalırdı ("henüz yüklenmedi" mesajı veya etiketleri TR kartlar).

## 5) En küçük düzeltme tasarımı — v1.3.3 aday (Görev 5; UYGULANMAZ, onay bekler)

İlke: TR sayfa çıktısı **byte-birebir aynı** kalır; EN yalnız metin katmanında Türkçeden İngilizceye geçer; tasarım/fotoğraflar/işletmeler/arama/filtre yapısı (şablon markup'ı, filtre çipleri, semt listesi, kart CSS sınıfları) **dokunulmadan** korunur.

| # | Değişiklik | Yer | Desen kaynağı |
|---|---|---|---|
| a | Koruma: `is_page(1918)` yerine "1918 **veya** doğrulanmış Polylang EN çifti" (publish + `pll_get_post_language` + **karşılıklı** `pll_get_post` çift yönlü) → `$lang` ('tr'/'en') | satır 689 | eklentinin kendi deseni (satır 124–140: 6985↔6984 karşılıklı çift + publish) — 81 ilde aynen kullanılabilir |
| b | `zonguldak` lokasyon terimini **kaynak dille** çöz (`get_terms([...,'lang'=>'tr'])`) | satır 693 | eklentinin kendi `$term()` deseni (satır 146–158) |
| c | Liste sorgusuna **`'lang'=>'tr'`** ekle (Polylang filtresini sabitler; sonuç kümesi bugünkü TR sayfa ile birebir aynı işletmeler/fotoğraflar) | satır 696–701 | eklentinin `catalog_source_language` yaklaşımı ("yalnız sorgu kaynak dili kullanır", satır 140) |
| d | Kart/krom dilini `$lang`'e bağla: `render_card($r,$topic,$lang,…)` (EN destekli), 12 kategori etiketi TR/EN çifti, `İşletme Detayı` → `Business Detail`, sahiplen metni text switch, claim bağlantısı `hmt_claim_link_for_listing((int)$p->ID, $lang)` | satır 704–728 | `render_card` satır 40–41; G16-A v3 helper satır 472–483 (**G16-A dosyası değişmez, yalnız çağrılır**) |
| e | Şablon `includes/all-businesses-zonguldak.php` statik etiketleri (`İşletme ara`, `Tüm kategoriler`, `Tüm ilçeler`, `Filtreleri Temizle`, `İşletmeleri keşfedin`, `İşletme Rehberi` başlık cümlesi, "Temel rehber kaydı" vb.) `$lang` switch'i; markup/filtre/arama/CSS **aynen** | sunucudaki şablon | etiket katalogu canlı çıktıdan çıkarıldı (rapora ek); şablonun salt-okuma kopyası operatörden istenecek — aday paket ondan sonra kesinleşir |
| f | Hata mesajları TR/EN çift: "İşletme rehberi şu anda erişilebilir değil." / "Zonguldak işletmeleri henüz yüklenmedi." | satır 690–694 | aynı text switch |

**Merkezî yapı / 81 il (Görev 6):** eklenti zaten merkezî sağlayıcıya sahip (`province_business_records($province,$topic)` + `hmt_directorist_get_businesses()` — "Read-only provider for future province templates", satır 745–759). Bu düzeltme, o sağlayıcının kullandığı **karşılıklı-çift + kaynak-dil** desenini rehber renderer'ına taşır; gelecekteki il şablonları aynı deseni parametreli (`$province_slug`) kullanır. Bu paket il-parametreli genel şablon **yapmaz** — yalnız deseni dilsizleştirir (Zonguldak'a özel sabit içerik eklemez).

**TR regresyon güvencesi:** `$lang='tr'` dalı mevcut kod yoluyla birebir aynı kalır (yalnız koruma ifadesi genişler; sorguya eklenen `'lang'=>'tr'` TR sayfada zaten fiilen geçerli olan Polylang filtresiyle aynıdır). Doğrulama: düzeltme sonrası 1918 GET çıktısı, depodaki anlık görüntü (`G17A/kanit/` + G15 preinstall snapshot) ile diff edilir; 374/64-64/9-9/108-108 setleri tekrarlanmaz.

## 6) Operatör sırası (onaydan sonra; bugün uygulama yok)

1. **Salt-okuma tespit** (cPanel terminal): `sha256sum …/konu-senkronu.php` (beklenti `a51e701d…`); `grep -n "is_page(1918)" …/konu-senkronu.php`; `cat …/includes/all-businesses-zonguldak.php` (şablon kopyası — 5e için).
2. Onay → **v1.3.3 aday paketi** hazırlanır (küçük, dosya bazlı kurulum + rollback; G16-A usulü).
3. Kurulum → TR sayfa diff doğrulaması (5'teki güvence).
4. EN sayfa **yayımlanır** (taslak önizlemesi eklenti deseni gereği yine boş kalır — publish + çift şartı; bu beklenen davranış).
5. Odaklı salt-okuma doğrulama: `/en/business-directory/` 200 EN; kartlar + filtreler dolu; EN claim href `/en/claim-your-business/?listing_id=…`; 1918 çıktısı değişmedi; hreflang çifti basılıyor. G16-A kabul kaydındaki "TAMAMLANMADI" notu aynen korunur.

**Geri dönüş:** dosya bazlı rollback (önceki sürüm `a51e701d…` geri yazılır) + gerekirse EN sayfayı taslağa çek → eklenti eski korumaya döner, TR sayfa etkilenmez.

**Sınırlar:** 1924'e dokunulmadı; G16-A eklentisi değişmedi; Tatil Planlayıcı, Hastaneler, Harita, Asistan, Seyahat Merkezi, affiliate ve canlı site etkilenmedi; sunucu/veritabanı değişikliği yok; yeni ZIP/depo kopyası oluşturulmadı (mevcut Downloads teslim arşivi okundu).

**Kanıt:** `G17A/kanit/konu-senkronu-render-kanit.txt` (provenans + kaynak satırları + claim helper), `G17A/kanit/rest-page-kayitlari.json`, `G17A/kanit/GET-LOG-20261202G17A.txt`.
