# HMT-G15 V7 — Nihai Kapak ve SEO Düzeltmesi (Artımlı Paket)

Tarih: 2026-12-01 · Dal: `dev/hmt-g15-copilot` · PHP 8.3 · Hedef: yalnız staging
(`https://staging.hellomyturkiye.com`, fiziksel kök `/home/hellomyt/public_html/hmt-test`).

Bu paket V6'nın yerini alır: V6 sunucuya kurulmadığı için **BEFORE değerleri sunucuda
kurulu V5 durumudur** (commit `fc35a24` eklenti ağacı). V6 SEO düzeltmeleri ve V7 kapak
düzeltmeleri tek pakette birleştirilmiştir. V6 ayrıca kurulmamalıdır.

## 1. Kapsam ve kesin tasarım kararı

Alt sayfalardaki kullanıcı onaylı özgün kapak fotoğrafları korunur. Ana sayfa konu
kartları aynı onaylı kimliği merkezi çözücüden alır. TR/EN aynı konu için aynı onaylı
görsel kimliğini kullanır. Eski tematik WebP çizimleri uğruna onaylı tasarım değiştirilmez.

Değişen 5 dosya (5 modified + 0 added):

| Dosya | Değişiklik |
|---|---|
| `hmt-central-core/modules/integrated-pilot/includes/motion-city.php` | Merkezi onaylı kapak kimliği tablosu (`approved_cover`) ve EN restoran kapakının aynı kimlikten üretilmesi |
| `hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php` | Kart döngüsünün merkezi onaylı kimliği kullanması; yeni SEO davranışının merkezi staging kapısıyla sınırlandırılması |
| `hmt-zonguldak-egitim-gorsel/hmt-zonguldak-egitim-gorsel.php` | EN kapak üzerindeki beun.jpeg override'ının kaldırılması (TR onaylı kimliği referans); iki bölüm fotoğrafı swap'ı korunur |
| `hmt-central-registry/includes/class-hmt-topic-seo.php` | V6 düzeltmesi aynen (merkezi staging kapısı); sunucu V5 olduğu için pakete dahil |
| `hmt-design-center/includes/beaches-editorial.php` | V6 düzeltmesi aynen (Deniz & Plajlar merkezi kapak); sunucu V5 olduğu için pakete dahil |

## 2. Kök neden kanıtları (gerçek sunucu HTML'i)

Rapor: `/home/hellomyt/hmt-g15-results-20261201-120905.txt` (374 kontrol, 260 PASS,
114 FAIL). Kök nedeni kanıtlamak için 14 salt-okunur GET isteği yapıldı (5 sn aralık,
yalnız HTML; kabul testi tekrarı değil). Bulgular:

* Kartlar ve alt sayfa kapakları **farklı kaynaklardan** besleniyordu:
  * Ana sayfa kartı: `motion-city.php` içindeki tematik WebP yolu (onaylı fotoğraf yok).
  * Alt sayfa kapakları: sunucuda kurulu, **depoda bulunmayan** Design Center editorial
    dosyaları (`restaurants-editorial.php`, `accommodation-editorial.php`, ulaşım/
    alışveriş/sağlık kapak bağlayıcıları). Bu dosyalar header img'yi onaylı eklenti
    kimliğiyle değiştiriyor; sınıfları HTML'de doğrulandı:
    `hmt-dc-food-hero` (yalnız TR), `hmt-dc-stay-hero` (TR+EN), `hmt-transport-hero`,
    `hmt-shop-native-hero`, `hmt-health-hero` (TR+EN).
  * Restoran TR editorial'ı `wp_get_attachment_image_url(9540, '1536x1536')` kullanıyor
    → gerçek URL `...-pexels-1536x1024.jpg`. Kart tarafında 'full' kullanılsaydı
    `-scaled.jpg` gelirdi ve eşitlik bozulurdu; bu yüzden merkezi tablo aynı boyutu kullanır.
  * Restoran EN'de editorial yok → kapak tematik WebP kalıyordu (raporda listelenmeyen
    gizli ayrışma; HTML ile kanıtlandı).
  * Eğitim EN'de `egitim-gorsel` eklentisi onaylı TR kapakını (`egitim-hero-8617741.jpg`)
    `beun.jpeg` ile değiştiriyordu; TR'de editorial aynı kimliği geri koyduğu için
    ayrışma yalnız EN'de görünüyordu.
* Onaylı kimlikler (eklenti ID + boyut), sunucu HTML'i ve registry veri dosyası
  (`zonguldak-en-images.json` hero kayıtları) ile çapraz doğrulandı:
  restoran 9540/1536x1536, konaklama 9555/full, ulaşım 9585/full, alışveriş 9821/full,
  sağlık 9134/full, eğitim 9676/full, plajlar 9577/full.

## 3. Merkezi çözüm

* `HMT_IP_Motion_City::approved_cover($city, $topic, $lang)` tek yetkili kimlik
  tablosudur (şehir+konu anahtarlı; bugün Zonguldak, yarın 81 il için satır eklenerek
  yayılır). Geçersiz eklenti kimliğinde boş döner ve mevcut davranış korunur (fail-closed).
* Kart döngüsü önce `approved_cover`, yoksa mevcut `topic_hero_url` sonucunu kullanır.
  Böylece kart = alt sayfa onaylı kimliği (TR+EN).
* Alt sayfa header'ı editorial'a ait konularda **bilerek değiştirilmedi**: editorial
  img'yi aynı kimlikle zaten değiştiriyor; header src'sini önceden değiştirmek
  editorial'ın token eşleşmesini bozup onaylı tasarımı kaybettirebilirdi. Yalnız
  editorial'ı olmayan EN restoran header'ı merkezi kimlikle üretilir.
* Eğitim: `egitim-gorsel` artık kapak dosyasını swap etmiyor; TR onaylı kimliği
  (`9676`) iki dilde de referans. Bölüm fotoğrafları (child.webp, classroom.jpeg) ve
  boyut/alt düzeltmeleri aynen korunur. Sürüm 1.0.5.
* V6 Deniz & Plajlar düzeltmesi korundu: kart ve editorial aynı merkezi kaynaktan
  (`9577/full`) besleniyor; hedefli testle doğrulandı.
* Yeni şehir yaması eklenmedi; sunucudaki editorial dosyalarına dokunulmadı.

## 4. V6 SEO güvenlik kontrolü (staging kapısı)

Yeni SEO davranışı (rank_math `PHP_INT_MAX`, ThinkRank canonical, Polylang hreflang
rewrite, içerik doğrulaması istemeyen `seo_route`) yalnız merkezi kapı
(`HMT_Central_Core::staging_base_url()`: DB `hellomyt_hmttest` + home=siteurl +
bilinen staging adresi + eşleşen HTTP_HOST) geçerse kaydolur. Kapı geçmezse V5
sözleşmesi aynen korunur: `get_canonical_url` 10, `rank_math` 20, `wpseo` 20,
canonical yalnız içerik doğrulanmış `routed_topic` rotasında değişir; ThinkRank ve
hreflang hook'ları hiç kaydolmaz.

Kanıt (hedefli harness): staging'de 9999 öncelikli rakip filtreler topic'i silse bile
canonical/hreflang topic'i korur; live ve yanlış-DB senaryolarında hook sayıları 0,
rank_math önceliği 20, canonical V5 routed sözleşmesine eşit, hreflang girdisi
değişmemiş; ana sayfada hiçbir müdahale yok. Registry tarafındaki V6 kapısı aynen korunur.

## 5. Doğrulayıcı beklenti değişiklikleri (gerekçeli)

`staging-verify.sh` tematik haritasında beş konunun beklenen basename'i onaylı merkezi
kimliğe taşındı (restoran `-1536x1024.jpg`, konaklama `.png`, ulaşım/alışveriş/sağlık
onaylı `.jpg`). Gerekçe: kartlar artık onaylı merkezi kimliği kullanıyor; eski WebP
beklentisi onaylı tasarımı test etmek için yanlış referanstı. **Kart == alt sayfa
kapak eşitliği kontrolü aynen zorunlu**; kontrol sayısı 374 olarak değişmedi, hiçbir
kontrol gevşetilmedi veya düşürülmedi. Yerleri değişen beklentiler dosyada yorumla
belgelendi. Güncel doğrulayıcı bu pakette ve `v5/tests/staging-verify.sh` yolundadır.

## 6. Test sonuçları (yalnız hedefli regresyon)

* V7 hedefli suite: **29 senaryo, 105/105 PASS** (`v5/tests/v7-target-test.mjs`):
  kapak kimliği ve kart==kapak eşitliği TR/EN (10 konu), EN restoran header kimliği,
  editorial girdisinin bozulmadığı, eğitim EN referans kimliği, gorsel swap koruması,
  plajlar V6 koruması, SEO kapısı pozitif/negatif (staging/live/wrongdb/home).
* V6 hedefli suite: **53 senaryo, 297/297 PASS** (geriye uyumluluk).
* V5 G15 suite: **35/35 PASS**. TR/EN veri paritesi: **160/160 PASS**.
* PHP 8.3 lint: paketteki 5 PHP dosyasının 5'i de temiz.
* Paket güvenlik testleri: **9/9 senaryo** (`test-install.sh`, yalnız /tmp sandbox):
  dry-run, kurulum, rollback, live kök reddi, bozuk BEFORE reddi, symlink reddi,
  enjekte yazma hatasında otomatik rollback, yedek yeniden kullanım reddi, rollback dry-run.
* 406 parite ve 72 Chromium suite'leri sebepsiz yere tekrarlanmadı.
* Sunucuya kurulum yapılmadı; canlı siteye ve veritabanına dokunulmadı.

## 7. Kurulum ve geri alma

Yalnız staging'de, PHP 8.3 CLI ile:

```
sh install.sh --web-root /home/hellomyt/public_html/hmt-test \
  --plugins /home/hellomyt/public_html/hmt-test/wp-content/plugins \
  --backup /home/hellomyt/hmt-g15-backups/<stamp> [--php-bin /usr/bin/php8.3] [--dry-run] [--yes]
sh rollback.sh --web-root /home/hellomyt/public_html/hmt-test \
  --plugins /home/hellomyt/public_html/hmt-test/wp-content/plugins \
  --backup /home/hellomyt/hmt-g15-backups/<stamp> [--dry-run] [--yes]
```

Güvenlik sözleşmesi V5/V6 ile aynı: sabit staging kökü, live kök reddi, symlink
kapsama, BEFORE hash ön kontrolü, dışarıda taze yedek, temp+rename yazım, dosya bazlı
hash doğrulama, hatada otomatik rollback (başarısız rollback gizlenmez), ağ/SSH/DB/
WP-CLI/wp-config erişimi yok.

## 8. Korunan sistemler

Tienne 400/700; bordo-krem tasarım ve motifler; Zonguldak özgün başlık/açıklama/
fotoğrafları; 15 ana konu + 7 sağlık alt konusu; 73 işletme + 12 katalog; Directorist
ve sahiplenme; Tatil Planlayıcı; Hastaneler; Harita; Asistan; Seyahat Merkezi;
affiliate bağlantılar; noindex; canlı site ve veritabanı. Bu paket yalnız beş dosyayı
değiştirir; editorial tasarımların token eşleşmeleri bozulmadığı için onaylı TR
restoran/konaklama editorial'ları aynen çalışmaya devam eder.

## 9. Manifestler

`SHA256-BEFORE.txt` (kurulu V5), `SHA256-AFTER.txt` (V7), `SHA256-PAYLOAD.txt`,
`CHANGED-FILES.tsv`, `NEW-FILES.txt` (boş). ZIP ve SHA-256 yan dosyası paketle birlikte
teslim edilir; kurulumdan önce ZIP SHA-256 doğrulanmalıdır.