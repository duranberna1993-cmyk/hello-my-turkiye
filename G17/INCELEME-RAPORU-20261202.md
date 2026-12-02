# G17 — Zonguldak TR/EN nihai kabul ve tasarım eşitliği İNCELEME RAPORU

**Tarih:** 2026-12-02 · **Durum:** Yalnız inceleme — SORUN + KAYNAK + EN KÜÇÜK DÜZELTME raporu. Bu pakette hiçbir toplu tasarım değişikliği veya yeni geliştirme yapılmadı. Sunucuya kurulum yok.

**Yöntem ve kanıt:**
- Önceki kabul kanıtları önce okundu; başarılı testler tekrar edilmedi:
  G15 374/374 gerçek HTTP kabulü (2026-12-01, 46 istek, 23 sayfa çifti:
  ana sayfa + 15 konu + 7 sağlık rehberi; `G15/history/g15-v7-kabul-20261201/acceptance/`),
  46 URL'lik çift canonical/hreflang/description taraması (`g15-dup-scan-results.json`),
  G16-A doğrulayıcı v2/v3 koşularının kayıtlı HTML'leri (21 sayfa TR/EN, 2026-12-01).
- Boşluklar için **14 salt-okunur GET** (istekler arası ≥5 sn, UA
  `HMT-G17-read-only-reviewer/1.0`, yalnız normal URL GET, hiçbir form/post yok).
  Günlük: `G17/kanit/KANIT-GET-LOG.txt`; kararcık sayfalar tam hâlâ `G17/kanit/`.
- Korunan sistemler (Tatil Planlayıcı, Hastaneler, Harita, Asistanın çalışma
  sistemi, affiliate, canlı site) incelendi ama hiçbirine dokunulmadı.

Özet sorun sayısı: **12 sorun / 2 kapandı / 1 bilgi.**

---

## Konu 1 — Ana sayfa + 15 konu + 7 sağlık rehberi TR/EN tasarım eşitliği

**S1. Footer köprü CSS'i yalnız TR'de yükleniyor.** Tüm TR sayfalarında
`hmt-footer-bridge-css` (9 referans) var; tüm EN sayfalarında 0. Footer markup'ı
her iki dilde aynı (`<footer class="hmtmotion__footer">`) ama EN, köprü
CSS'siz basılıyor → EN footer farklı görünür.
- Kaynak: footer köprüsünü dil koşuluyla basan sunucu tarafı modül; yakalanan
  eklenti setinde (G15/original/plugins + G11–G14 teslim) bu dize yok → üretici
  dosya sunucudan tespit edilmeli.
- En küçük düzeltme: köprü CSS'ini dil koşulsuz her iki dilde yükle (tek enqueue
  noktası); önce üretici dosyanın sunucuda doğrulanması.

**S2. Ana sayfa hero bloğu yalnız TR'de.** TR ana sayfada
`<style id="hmt-zonguldak-hero-20261124">` (2.989 B; Tienne + `#FFF8F4` +
`#A3263A` hero/CTA stilleri) var; EN ana sayfada bu blok hiç yok (FFF8F4=0,
Tienne 17→13, bordo 3→2). "first-HTML slogan" metni her iki dilde basılıyor
(374 PASS) ama EN'de stilsiz.
- Kaynak: hero bloğunu yalnız TR dilinde basan şablon/modül (sunucuda tespit).
- En küçük düzeltme: hero bloğunu EN ana sayfada da basmak (EN metinle); tek
  şablon koşulu.

**S3. Places süs/motif stilleri yalnız TR'de.** places TR'de
`hmt-places-ornament-v2` + `hmt-places-two-notes-style` var; places EN'de yok.
- Kaynak: places veri köprüsü şablonunun TR/EN koşulu.
- En küçük düzeltme: iki style bloğunun EN'de basılması (karar: tasarım eşitliği
  isteniyorsa).

**Kapsam notu (eksik kanıt):** holiday_planner, history, sports, economy,
municipality, about çiftleri bu aşamada ayrıntılı incelenmedi; 374 kabul bu
çiftlerde yapısal pariteyi (kart/slogan/kapak/hreflang) geçti. Tasarım bloğu
paritesi için 6 çiftin nokta kontrolü sonraki aşamada önerilir.

## Konu 2 — Tienne 400/700, #A3263A, #FFF8F4

- Tienne 400/700: tüm sayfalarda Google Fonts ile yüklü (display=swap); claim
  ekranı dahil. Sorun yok.
- #A3263A bordo: kart/başlık stilleri TR/EN ortak. Sorun yok.
- #FFF8F4 krem: yalnız TR ana sayfa hero bloğunda → **S2'nin görünür yüzü.**
- **S4.** Bozuk font enqueue: `family=Plus+Jakarta+Sans:400%2C%2C600` →
  "400,,600" (600 ağırlığı hatalı). Kaynak: font enqueue satırı (tema/eklenti).
  En küçük düzeltme: `400,600` olarak düzeltmek (tek satır).

## Konu 3 — Kapak fotoğrafları ve konu kartlarının görsel uyumu

- Kapaklar: G15 V6 merkezi çözücü her iki dilde onaylı kapakları basıyor (374
  "thematic cover" kontrolleri PASS; örn. konaklama kapak PNG'si TR/EN aynı
  uploads kaynağından). **Sorun görülmedi.**
- Konu kartı görselleri: TR kartlarında gerçek işletme fotoğrafları
  (`/wp-content/uploads/2026/11/zng-0xx-*.jpg`), EN kartlarında eklenti gömülü
  çizimler (`hmt-central-core/modules/integrated-pilot/assets/zonguldak-business-art*.webp`)
  → **S5 (Konu 4).**

## Konu 4 — Restoranlar ve Konaklama TR/EN işletme fotoğrafı farklılıkları

**S5.** Restoranlar: G16-A v2 taban koşusunda 5 kartta PHOTO_DIFF BİLGİ
kayıtlı. Konaklama: bugünkü tarama aynı kalıbı doğruladı (TR: zng-022/023/024/025
+ dedeman/filyos uploads; EN: integrated-pilot webp'ler). Asimetri kurulum
öncesi (mevcut) durum; kapak değil, kart görselleri.
- Kaynak: EN konu şablonu kart görsellerini eklenti gömülü çizimlerden alıyor;
  listing_id ile TR uploads'a eşlenmemiş.
- En küçük düzeltme: EN şablonun kart görsel kaynağı listing_id üzerinden TR
  uploads ile eşlenir (merkezi kart üreticide tek nokta); fotoğraf paritesi
  kararı operatöre ait.

## Konu 6 — EN sahiplenme ekranındaki Türkçe işletme rehberi bağlantısı

**S6 (doğrulandı).** `/en/claim-your-business/` EN render ediyor
(lang=en-US), v3 seçim ekranı ve EN CTA ("Go to the Business Directory") doğru;
ama düğmenin href'i `https://staging.hellomyturkiye.com/tum-listelemeler/` —
**TR sayfa.**
- Kaynak: eklenti `site_page_url('tum-listelemeler','en')` → TR rehber sayfası
  için Polylang EN çevirisi çözülemiyor → tasarım gereği güvenli TR dönüşü. CMS
  tarafında EN çeviri yok; ayrıca **`/tum-listelemeler-2/`** adlı fazladan bir
  sayfa var: dil `tr-TR`, başlık "Tüm Listelemeler", EN içerik işareti 0 —
  EN çeviri olarak yaratılıp dili/çifti atanmamış muhtemel sayfa.
- En küçük düzeltme (CMS-only, kod yok): `/tum-listelemeler-2/` sayfasını EN
  diline ata + İngilizce içerik ver + `/tum-listelemeler/` ile Polylang çiftine
  bağla (ya da silip temiz EN çeviri yarat — karar operatörün). Çift kurulunca
  eklenti otomatik EN URL basar; eklenti değişikliği gerekmez.

## Konu 7 — EN çerez düğmesi Türkçe metin ve Asistan çakışması

**S7.** EN ana sayfada Complianz bandı düğmeleri Türkçe: "Kabul et", "Reddet",
"Tercihleri görüntüle", "Tercihleri kaydet", "İzinleri yönet".
- Kaynak: Complianz banner-1 (optin) dil başına çeviri ayarlanmamış
  (`uploads/complianz/css/banner-1-optin.css`; bant metinleri eklenti yapılandırmasından).
- En küçük düzeltme: Complianz'da EN dil seti (eklenti ayarı; kod yok).

**S8.** Çerez bandı ↔ Asistan düğmesi çakışması (operatör gözlemi; ilk yüklemede).
- Bileşenler: Complianz alt bandı + `#hmt-chat-launch` (eklenti
  `hmt-asistan-sohbet/chat.css` v0.1.4; aria-label "Hello My Türkiye Asistanı").
- Kaynak: her ikisi de alt-sabit; bant görünürken üst üste biniyor.
- En küçük düzeltme: Asistanın **çalışma sistemi (JS/panel) dokunulmadan** yalnız
  konum/stil: bant açıkken düğmeyi kaydıran küçük bir CSS eklemesi (chat.css'e
  ayrılmış ekleme) veya Complianz bant konum ayarı. Ayrıca Asistan düğmesi
  aria-label/metninin EN çevirisi önerilir. Uygulama operatör onayı ile sonraki
  pakette.

## Konu 8 — Çift meta description (EN Konaklama, Deniz & Plajlar, Alışveriş)

**S9 (önceki kanıt + bugün doğrulandı).** G15 46 URL taramasında
`description_meta_count=2` tam olarak üç EN sayfada: accommodation en, beaches
en, shopping en (TR karşılıklarında 1). Bugünkü beaches EN GET'i 2 meta + üretici
işaretini doğruladı; accommodation/shopping kayıtlı HTML'de her iki üretici de
**aynı metni** basıyor:
1. `<!-- ThinkRank SEO Meta Description -->` bloğu (ThinkRank/angiePlugin 1.1.20),
2. `<!-- Search Engine Optimization by Rank Math -->` bloğu.
- Kaynak: ThinkRank, Rank Math ile aynı anda description basıyor (içerik
  aynı); yalnız bu üç EN sayfada aktif.
- En küçük düzeltme: tek üretici ilkesi — ThinkRank'ın bu sayfalardaki
  description çıktısını kapatmak (eklenti ayarı) veya Rank Math'ı bu şablonda
  susturmak. İçerik aynı olduğundan SEO etkisi nötr; kod değişikliği yerine
  eklenti ayarı önerilir.

## Konu 9 — Eski /hmt-test bağlantıları ve yanlış dil yönlendirmeleri

**S10 (gerçek kırık bağlantı/görsel).** 6 TR sağlık rehberi sayfasında
(dentistry, hearing_aids, opticians, pharmacies, private_clinics, psychology)
ilgili-kart bağlantıları ve "İşletmeni Tanıt/İşletmeni Ücretsiz Listele"
düğmeleri `https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=…`
adreslerine gidiyor (canlı alan adı + staging yolu); bir `img src` de
`https://hellomyturkiye.com/hmt-test/wp-content/uploads/…` → kırık. EN rehber
sayfalarında bu gerçek href'ler yok (TR=8 iz / EN=4 iz farkı).
- Kaynak: `hmt-dental-*` işaretli şablon üreticisi; URL'leri `home_url()`
  yerine sabit/depolu "canlı alan adı + /hmt-test" değerinden üretiyor. Üretici
  PHP yakalanan eklenti setinde yok (yalnız `hmt-central-registry/assets/health-guides.css`
  stili var) → dosya sunucuda tespit edilmeli. Ayrı iz: JSON-LD
  logo/sameAs/contentUrl URL'leri (Rank Math ayarları) tüm sayfalarda her iki
  dilde `hellomyturkiye.com/hmt-test` içeriyor — G15 374 kabulün "href/src'de
  /hmt-test yok" kontrolü JSON-LD'yi ve bu 6 rehberin kart href'lerini kapsamıyordu.
- En küçük düzeltme: şablon üreticide `home_url()` geçişi (tek nokta) +
  Rank Math Local SEO ayarlarında alan adı/yol düzeltmesi (CMS ayarı). Kabul
  kontrol setine 6 rehberin kart href denetimi eklenebilir.

**Yönlendirme bulguları:**
- `/en/tum-listelemeler/` → `/tum-listelemeler/` (TR) yönlendiriyor: EN rehber
  URL yok — **S6 ile aynı kök**, aynı düzeltme.
- `/en/isletme-sahiplen-basvuru/` → TR slug'a yönlendiriyor: zararsız (EN claim
  sayfasının kendi URL'i `/en/claim-your-business/`); BİLGİ.
- EN konu/ana sayfalar `/en/` altında doğru dilde (en-US) render ediyor.
- **KAPANDI:** EN kart claim bağlantıları bugün
  `/en/claim-your-business/?listing_id=9153…` doğru hedefe gidiyor (Aralık 1
  öğleden önceki anlık görüntüde eski halindeydi; Polylang eşlemesi sonrası
  düzelmiş — kanıt: `kanit/body-restaurants-en-fresh.html`).
- **KAPANDI:** eski TR claim tanıtımındaki `/hmt-test/tum-listelemeler`,
  `/hmt-test/sign-in-2` bağlantıları bugünkü claim sayfasında yok (0).

## Konu 10 — İlk HTML yüklemesinde tasarım kaymaları ve mobil taşmalar

**S11 (CLS).** Ana sayfa kart/hero görsellerinde `width`/`height` nitelikleri
yok (ilk 8 `<img>` örneğinin tümü boş) → ilk yüklemede düzen kayması.
- Kaynak: kart üreticisi (hmtfood) ve hero şablonunun `<img>` çıktısı.
- En küçük düzeltme: görsel çıktısına `width`/`height` (veya aspect-ratio)
  eklemek — kart üreticide tek nokta.

**S12 (ilk yükmede çakışma — mobilde en belirgin).** Complianz alt bandı +
Asistan düğmesi → **S8** ile aynı düzeltme.

- BİLGİ (FOUT): Tienne `display=swap` ile yükleniyor; kısa yazı tipi geçişi
  var, kabul edilebilir; istenirse `<link rel=preload>` ile önceliklendirme.
- BİLGİ: Directorist arama pop-up kapat düğmesi `z-index:99999` (fixed) —
  mobilde nav üstüne binme riski; gözlem kanıtı yok, düşük öncelik.
- Viewport meta doğru (`width=device-width, initial-scale=1`).

---

## Önerilen sonraki aşama (uygulama sırası önerisi — onay bekler)

1. CMS-only düzeltmeler (kod yok, risk en düşük): S6 (/tum-listelemeler-2 dil
   + çift + EN içerik), S7 (Complianz EN seti), S9 (ThinkRank description
   kapatma), Rank Math Local SEO alan adı/yolu (S10'un JSON-LD izi).
2. Tek noktalı kod düzeltmeleri (küçük paket): S10 (şablon home_url geçişi —
   önce üretici dosyanın sunucuda tespiti), S1/S2/S3 (dil koşulları), S4 (font
   enqueue), S11 (width/height), S8 (Asistan konum CSS — yalnız stil).
3. S5 fotoğraf paritesi: tasarım kararı (operatör) — kod değil içerik eşlemesi.
4. Kabul: her düzeltmeden sonra yalnız değişen davranış için odaklı salt-okunur
   doğrulayıcı; başarılı 374/64-64/9-9/108-108 testler tekrarlanmaz.

**Sınırlar:** Bu raporda hiçbir düzeltme uygulanmadı; sunucuya kurulum yapılmadı;
`.htaccess` (hash `53fc17e8…`), veritabanı, wp-config, WP-CLI, canlı site, Tatil
Planlayıcı, Hastaneler, Harita, Asistanın çalışma sistemi, affiliate sistemlerine
dokunulmadı.
