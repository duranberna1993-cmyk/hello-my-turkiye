# G17-A — CMS düzeltmeleri HAZIRLIK raporu (Konu 1–4)

**Tarih:** 2026-12-02 · **Dal:** `dev/hmt-g17-zonguldak-referans` (G17 raporu 901e101 üzerine)
**Durum:** Yalnız hazırlık. Sunucuda veya veritabanında **hiçbir değişiklik yapılmadı**; wp-admin/WP-CLI/SSH kullanılmadı. Bu rapor yalnızca **uygulanacak adımları, mevcut değerleri, hedef değerleri ve geri dönüş yöntemini** hazırlar. G16-A kurulu dosyasına (SHA-256 `dc5d61ef…`) dokunulmadı; kabul kaydındaki "gerçek POST / e-posta / sunucu tarafı güvenlik senaryoları TAMAMLANMADI" notu aynen korunur.

**Yöntem ve kanıt:**
- Mevcut kanıtlar önce kullanıldı: G17 raporu (`G17/INCELEME-RAPORU-20261202.md`) + `G17/kanit/` gövdeleri + G15 46 URL çift-tarama kaydı (`g15-dup-scan-results.json`). Başarılı testler (374 / 64-64 / 9-9 / 108-108) tekrar edilmedi.
- 9 yeni **salt-okuma GET** (istekler arası ≥6 sn, UA `HMT-G17A-read-only-reviewer/1.0`; REST sorguları + 3 sayfa gövdesi + 1 slug probu). Günlük: `G17A/kanit/GET-LOG-20261202G17A.txt`.
- Kurulu G16-A v3 kaynağı okundu (salt okuma): URL çözüm sözleşmesi `G17A/kanit/claim-eklentisi-url-sozlesmesi.txt`.

---

## 0) Sonraki aşamalar için kesin kararlar (kayıt)

1. **Zonguldak Türkçe tasarımı kesin referanstır.**
2. **İngilizce sayfalar aynı tasarımı ve aynı fotoğrafları kullanacaktır** (S5 kart fotoğrafı eşlemesi bu karara göre yapılacak; bu paketin kapsamında değil).
3. **Tüm yazı tipleri Tienne 400/700 olacaktır** (S4 Plus Jakarta Sans düzeltmesi bu karara tabi).
4. **Bordo `#A3263A` ve krem `#FFF8F4` korunacaktır.**
5. **Motifler ve süslemeler korunacaktır** (S3 EN süs blokları bu karara göre EN'de de basılacak).
6. **Asistan: yalnız konumu düzenlenebilir; çalışma sistemi (JS/panel) değiştirilemez.** (S8/S12 yalnız stil paketinde.)

---

## 1) Konu 1 — İngilizce işletme rehberi (S6, CMS-only; eklenti değişmez)

### 1.1 Aday sayfa envanteri (kanıt: `G17A/kanit/rest-page-kayitlari.json`)

| ID | URL | Başlık | Durum | Polylang çifti | Kanıt |
|----|-----|--------|-------|----------------|-------|
| **1918** | `/tum-listelemeler/` | **İşletme Rehberi** | publish | **YOK** (hreflang etiketi basmıyor) | REST + `dir-tr` gövdesi; claim CTA'sının çözümlendiği gerçek TR rehber |
| **1924** | `/tum-listelemeler-2/` | Tüm Listelemeler | publish | YOK (hreflang yok; dil tr-TR) | REST + `body-dir2.html`; başıboş ikinci rehber sayfası (Directorist ızgarası aktif) |
| 9229 | `/isletme-sahiplen-basvuru/` | (claim TR) | publish | 9904 ile **doğru çiftli** (kontrol örneği) | `body-claim-notr.html` hreflang tr+en |
| 9904 | `/en/claim-your-business/` | Claim Your Business | publish | 9229 ile doğru çiftli | REST + hreflang |

**EN rehber sayfası mevcut DEĞİL:** sitemap'te yok, REST `search=listelemeler` yalnız 1924+1200 döndü, `/en/tum-listelemeler/` TR'ye yönlendiriyor (G17 GET günlüğü #3).

### 1.2 Eklenti sözleşmesi (kaynaktan — değişiklik gerekmediğinin kanıtı)

Kurulu v3 `site_page_url('tum-listelemeler', 'en')` şu şartların **tamamı** sağlandığında EN URL basar (`G17A/kanit/claim-eklentisi-url-sozlesmesi.txt`):
1. `get_page_by_path('tum-listelemeler')` → 1918 bulmalı (TR sayfa mevcut ✔),
2. `pll_get_post(1918,'en')` → publish bir EN sayfa dönmeli,
3. 1918'in dili `tr`, EN sayfanın dili `en`,
4. **karşılıklılık:** `pll_get_post(EN,'tr') === 1918`.

Bu şartlar sağlanınca eklenti otomatik EN URL basar — **kod değişikliği gerekmez** (şartlardan biri eksikse bugünkü TR fallback'i basar; bugünkü davranışın kök nedeni budur).

### 1.3 Kısıt: slug benzersizliği

WordPress hiyerarşik yazı tiplerinde slug'lar diller arasında da benzersizdir; 1924'ün `tum-listelemeler-2` olmasının nedeni budur. **EN sayfaya `tum-listelemeler` slug'ı verilemez** (WP `-2` ekleyip karışıklık yaratır). Önerilen EN slug: **`business-directory`** → `/en/business-directory/` (prob: **404 = boş**, GET günlüğü #9). `/en/tum-listelemeler/` eski adresi TR'ye yönlendirmeye devam eder; bu zararsızdır, canonical/hreflang yeni EN URL'i gösterecektir.

### 1.4 Uygulanacak adımlar (wp-admin; onay sonrası operatör)

| # | Adım | Mevcut değer | Hedef değer |
|---|------|--------------|-------------|
| 1 | Pages → 1918 editörünü aç; içerikteki Directorist kısa kod bloğunu **kopyala** (ham kısa kod için editör görünümü gerekir; REST ham içerik vermez) | `[directorist …]` bloğu (1918'in kendi içeriği) | aynen kopyalanır |
| 2 | Yeni sayfa yarat; dil = **English**; slug `business-directory`; başlık "Business Directory" | — (yok) | `/en/business-directory/`, publish |
| 3 | Adım 1'deki kısa kodu EN sayfa içeriğine yapıştır; yönlendirme cümlesi EN yazılır ("Browse all businesses…") | — | 1918 ile aynı liste ızgarası, EN metin |
| 4 | Polylang çiftleme: 1918'in çeviri panelinde EN sütununa yeni sayfayı bağla (Languages → Translations veya editör yan paneli) | 1918: EN sütunu boş | 1918 ↔ EN sayfa karşılıklı çift (b.1.2 şart 2–4) |
| 5 | 1924: **SİLME.** Hiçbir işlem yapılmaz (karar: durur; temizliği ayrı onay konusudur) | tr-TR, eşlenmemiş | değişmez |

**Doğrulama (uygulama sonrası, salt-okuma):** `GET /en/business-directory/` 200 EN dil; 1918 + EN sayfa hreflang çifti basıyor; `GET /en/claim-your-business/` CTA href'i `…/en/business-directory/`; `GET /tum-listelemeler/` TR davranışı değişmedi; 64/64 EN claim bağlantı testi tekrarlanmaz (yalnız CTA href kontrolü).

**Geri dönüş (~1 dk, kod yok):** Polylang çiftini kaldır (unlink) → eklenti şartlara uymayan durumda otomatik TR fallback'e döner; EN sayfa taslağa çekilir. Eski durum birebir restore edilir.

---

## 2) Konu 2 — Complianz EN çerez metinleri (S7) + gizlilik bağlantısı

### 2.1 Kanıt (`G17A/kanit/complianz-banner-config-en.txt`)

- Eklenti **Complianz 7.5.7**, banner **1 (optin, region eu)**, banner_version **19506**.
- EN sayfalarda (beaches EN, restaurants EN) bant düğmeleri **Türkçe** basılıyor: `Kabul et`, `Reddet`, `Tercihleri görüntüle`, `Tercihleri kaydet`, `İzinleri yönet`. TR sayfada da aynı Türkçe set (1918 gövdesi) → Complianz dil başına EN metin seti **tanımlanmamış**; tüm dillerde varsayılan (TR) set basılıyor.
- Konfigürasyonda `page_links.eu.privacy-statement` = **`https://hellomyturkiye.com/hmt-test/privacy-policy/`** — bantta **tıklanabilir** gerçek kırık bağlantı (canlı alan adında `/hmt-test` yolu). Bu, Konu 4'teki "ayar kaynağı" tablosuna da girer.

### 2.2 Uygulanacak adımlar

| # | Ayar (wp-admin → Complianz) | Mevcut değer | Hedef değer |
|---|------------------------------|--------------|-------------|
| 1 | Cookie banner metinleri — **dil: English** seti doldur (Polylang etkinken dil bazlı metin setleri desteklenir; ekran adı Wizar'da "Cookie banner" / Settings altındadır) | EN seti boş → EN sayfada TR metinler | `Accept` / `Deny` / `View preferences` / `Save preferences` / `Manage consent` |
| 2 | TR metin seti | `Kabul et`, `Reddet`, `Tercihleri görüntüle`, `Tercihleri kaydet`, `İzinleri yönet` | **dokunulmaz** |
| 3 | Gizlilik beyanı sayfası seçimi (`page_links.privacy-statement`) | sayfa seçimi eski kopyaya/URL'e bağlı: `hellomyturkiye.com/hmt-test/privacy-policy/` | staging'deki doğru gizlilik sayfası (TR ve EN karşılıkları Polylang çifti) seçilir |
| 4 | Çerez izin davranışı (optin, region eu, consent çerezleri) | banner_id 1, optin | **dokunulmaz** |

**Notlar:** (a) `banner_version` 19506 → 19507'e çıkar; Complianz, bant sürümü değişince mevcut ziyaretçi onaylarını yeniden sormaya geçebilir — izin davranışı/çerez mantığı değişmez, bant bir kez yeniden görünür (bilgilendirme). (b) Staging önbelleği `.htaccess` ile kapalı (`53fc17e8…` kuralı) → CSS/makale yenilenmesi anında görülür; `banner-1-optin.css?v=` sürüm parametresi otomatik artar.

**Doğrulama:** EN sayfa GET → bant düğmeleri EN; TR sayfa GET → TR metinler aynen; bant gizlilik bağlantısı staging URL'ine gidiyor; onay çerezleri eskisi gibi set ediliyor.

**Geri dönüş:** Değişiklikten önce ekran görüntüleri + `wp option get cmplz_options --format=json` çıktısı (salt-okuma) kaydedilir; EN seti boşaltılıp gizlilik sayfası eski seçime geri alınır → birebir eski durum.

---

## 3) Konu 3 — Çift meta description, yalnız 3 EN sayfa (S9)

### 3.1 Üretici paterni (kanıt: 46 URL taraması + beaches EN gövdesi + dir-tr gövdesi)

| Sayfa grubu | Rank Math | ThinkRank (`<!-- ThinkRank SEO Meta Description -->`) | Sonuç |
|---|---|---|---|
| TR konu sayfaları (15 + 7 sağlık) | ✔ | ✘ | 1 meta |
| **EN accommodation / beaches / shopping** | ✔ | ✔ (metni `…` ile kısaltılmış) | **2 meta — S9** |
| EN diğer konular (restaurants dâhil) | ✔ | ✘ | 1 meta |
| claim 9229 / 9904 ve rehber 1918 / 1924 | ✘ | ✔ | 1 meta — **ThinkRank TEK üretici** |

Beaches EN'de iki üreticinin metni aynı kaynaktan türüyor (Rank Math tam cümle + twitter:description + JSON-LD; ThinkRank aynı metnin `…` ile kesilmişi) → tek üreticiye indirmek SEO içeriği değiştirmez. Çift, aynı post'un (Zonguldak EN = **6985**, TR = **6984**) yalnız üç `hmt_konu` değerinde oluşuyor → ayar, konu değeri başına tutulan **ThinkRank tanımlarının** içindedir.

### 3.2 Tespit (operatör, salt-okuma — şimdi çalıştırılmaz)

1. wp-admin menüsünde **ThinkRank / angie** ekranı (REST ad alanları `angie/v1` + `thinkrank/v1` açık — GET günlüğü #1): accommodation/beaches/shopping için girilmiş EN açıklama alanını bul.
2. DB **salt-okuma** kimlik tespiti (cPanel terminal): `SELECT option_name, LENGTH(option_value) FROM wp_options WHERE option_name LIKE '%thinkrank%' OR option_name LIKE '%angie%';` (yalnız ad/uzunluk; değer değiştirilmez).

### 3.3 Uygulanacak adım

| Ayar | Mevcut | Hedef |
|---|---|---|
| ThinkRank açıklama kaydı — yalnız **accommodation EN, beaches EN, shopping EN** öğeleri | girilmiş (meta basılıyor) | **boşaltılır/silinir** → ThinkRank bu üç konuda meta basmaz, Rank Math tek üretici kalır |

**Kesinlikle yapılmayacaklar:** ThinkRank veya Rank Math'ın **topluca kapatılması**; claim (9229/9904) ve rehber (1918/1924) sayfalarındaki ThinkRank açıklamalarına dokunmak (orada **tek üretici** — silinirse sayfa açıklamasız kalır); TR sayfalara dokunmak; Rank Math genel "auto description" ayarını değiştirmek.

**Doğrulama:** üç EN URL GET → `description_meta_count=1` (Rank Math); restaurants EN + TR karşılıklar + claim/rehber → 1 (değişmedi).

**Geri dönüş:** silinen üç açıklama değerini kaydet (ekran görüntüsü + varsa option yedeği) → aynı alanlara geri gir; meta yeniden çıkar. Diğer hiçbir şey etkilenmez.

---

## 4) Konu 4 — Eski alan adı ve yollar (`/hmt-test`) (S10'un ayar yüzü)

### 4.1 JSON-LD üreticileri — kanıtlandı (`G17A/kanit/hmt-test-iz-taramasi.txt`, `rank-math-schema-beaches-en.json`, `thinkrank-schema-beaches-en.json`)

**Düzeltme G17 notundan farklı ve daha isabetli:** `hmt-test` içeren JSON-LD **Rank Math değil ThinkRank çıktısı da içeriyor**; izler **tüm sayfalarda, her iki dilde** aynı ve ayar-kaynaklı:

| Üretici (kanıt işareti) | hmt-test içeren alan | Ayar kaynağı (wp-admin) | Tür |
|---|---|---|---|
| Rank Math `<script class="rank-math-schema">` | Knowledge Graph logo `url`+`contentUrl` ×4: `hmt-test/wp-content/uploads/2026/10/Unknown-1.jpeg`; yazar (birolduran) `sameAs`: `https://hellomyturkiye.com/hmt-test` | Rank Math → Titles & Meta → Knowledge Graph/Local SEO (logo URL alanı) + **Users → Profile → Website** alanı (birolduran) | ayar (literal kaydedilmiş URL) |
| ThinkRank `<script data-thinkrank="schema-graph">` | Organization `url` + `logo`: `https://hellomyturkiye.com/hmt-test` ve `hmt-test/wp-content/plugins/thinkrank/assets/images/default-logo.jpg` | ThinkRank (angiePlugin 1.1.20) ayar ekranındaki site URL/logo alanı (ekran adı operatörce doğrulanacak; REST ad alanı `thinkrank/v1` açık) | ayar |
| Complianz `cmplz-cookiebanner-js-extra` | `page_links.eu.privacy-statement` → `hmt-test/privacy-policy/` | **Konu 2, adım 3** ile çözülür (bantta tıklanabilir → gerçek kırık) | ayar |

Bu üçünün hiçe birisi sayfa içeriği veya şablon PHP **değil**: değerler ayarlarda literal kayıtlı (Rank Math şemasının geri kalanı — WebSite/WebPage/Breadcrumb — zaten `staging.hellomyturkiye.com` basıyor). Toplu DB arama/değiştirme **gerekmez ve yapılmayacaktır**; üç ayar noktasının düzeltilmesi yeterli.

### 4.2 Gerçek kırık bağlantılar ↔ zararsız metinsel izler ayrımı

**GERÇEK kırık (tıklanabilir) — yalnız TR sağlık rehberleri (Zonguldak TR = 6984):** `hmt_konu=dentistry` gövdesinde **11 tıklanabilir iz** (`G17A/kanit/health-dentistry-kirik-baglantilar.txt`):
- 7× ilgili-rehber kartı `href` → `hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=…`
- 3× buton/href → `hmt-test/iletisim/`, `hmt-test/listeleme-ekle/`, `hmt-test/sign-in-2/`
- 1× kırık `img src` → `hmt-test/wp-content/uploads/2026/11/hmt-zonguldak-dis-sagligi-hero-pexels-karola-g-6627716.jpg`
Üretici işaretleri: `class="hmt-dental-related-card"`, `hmt-dental-art--shield|heart|pill|file|family|monitor|hearing` → **`hmt-dental-*` şablonu**; yakalanan eklenti setinde yok (yalnız `hmt-central-registry/assets/health-guides.css` stili var) → üretici dosya sunucuda tespit edilecek (**sonraki kod aşaması**, salt-okuma komut hazır: `grep -rl "hmt-dental-related-card" ~/public_html/wp-content/plugins/`). Düzeltme o aşamada tek noktada `home_url()` geçişi olacak.
EN rehberler (6985) **0 tıklanabilir iz** — sorun TR tarafında.

**ZARARSIZ metinsel izler (tıklanamaz):** yukarıdaki JSON-LD alanları + Complianz JS konfigürasyonu — her sayfada aynı 8 iz; arama motoru metadata'sı dışında kullanıcıya görünmez (Complianz gizlilik bağlantısı hariç — o gerçek kırık, Konu 2 ile çözülür).

### 4.3 Bu pakette yapılacak / yapılmayacak

- Yapılacak (onay sonrası, ayar-düzey): 4.1 tablosundaki üç ayar noktasının düzeltilmesi (Rank Math logo+yazar alanı, ThinkRank site URL/logo, Complianz gizlilik sayfası). Her birinin önceki değeri kaydedilir → geri dönüş = eski değeri geri gir.
- Yapılmayacak: DB arama/değiştirme; `hmt-dental` şablon kod düzeltmesi (ayrı kod paketi, üretici tespitinden sonra); Rank Math/ThinkRank toplu kapatma.

---

## 5) Önerilen uygulama sırası (onay sonrası) ve doğrulama planı

1. **Konu 1** (EN rehber sayfası + Polylang çifti) → salt-okuma doğrulama: EN claim CTA href + hreflang çifti + `/en/business-directory/` 200.
2. **Konu 2** (Complianz EN seti + gizlilik sayfası) → doğrulama: EN bant metinleri EN, TR aynen, gizlilik bağlantısı staging.
3. **Konu 3** (ThinkRank 3 EN konu açıklaması) → doğrulama: 3 URL'de tek meta; claim/rehber metaları değişmedi.
4. **Konu 4 ayar yüzü** (Rank Math logo/yazar, ThinkRank org URL) → doğrulama: JSON-LD'de staging URL'leri.
5. Her adımdan sonra yalnız **değişen davranış** için odaklı salt-okuma GET doğrulayıcı; başarılı kabul setleri (374 / 64-64 / 9-9 / 108-108) tekrarlanmaz; G16-A "TAMAMLANMADI" kayıtı korunur.

**Sınırlar:** Bu hazırlıkta sunucu/veritabanı değişikliği yok; wp-admin'e girilmedi; G16-A kurulu dosyası ve `.htaccess` (`53fc17e8…`) dokunulmadan korundu; Tatil Planlayıcı, Hastaneler, Harita, Asistan (yalnız konum paketi ayrıca onaylanacak), Seyahat Merkezi, affiliate sistemleri ve canlı site etkilenmedi. Eski ZIP hash'i (`7ea07d97…`) tarihsel kurulum kanıtı olarak `G16A/KABUL-KAYDI-V3-20261202.md`'de durur; yenilenen ZIP (`28d1c2c4…`) onu geçersiz kılmaz.

**Kanıt dosyaları:** `G17A/kanit/` — GET günlüğü, REST sayfa kayıtları, Complianz konfigürasyonu, Rank Math + ThinkRank şemaları (beaches EN), hmt-test iz taraması (5 gövde), dentistry kırık bağlantı listesi, claim eklentisi URL sözleşmesi.
