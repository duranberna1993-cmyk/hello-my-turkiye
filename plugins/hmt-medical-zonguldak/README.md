# HMT Zonguldak Medikal — İzole Tasarım Katmanı 1.2.7

## Kapsam
Yalnızca `https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=medical` görünümü. WordPress ortak Zonguldak sayfası #6984 ve onaylı `[hmt_integrated_province province="zonguldak" lang="tr" layout="motion"]` kısa kodu korunur. `holiday_planner`, `places` ve diğer konu verileri değişmez.

## İçerik ve Tasarım
- Referans incelenen sekiz konu: places, holiday_planner, events, restaurants, accommodation, beaches, transport, history
- Konuya özgü hero, bordo-krem tipografi, çok katmanlı gerçek SVG tıbbi motifleri ve responsive kart animasyonları
- 6 cihaz ve malzeme grubu: solunum, ortopedi, evde bakım, evde ölçüm, nebulizatör, medikal sarf
- 4 satın alma / belge kontrolü; ÜTS ve SGK için doğru sınırlamalar
- MHRS, e-Nabız, ÜTS, e-Devlet ve SGK bağlantıları; 112 acil / 182 randevu hatları (birbirinden ayrıdır)
- Kompakt işletme kayıt şeridi; mevcut kullanıcı giriş / sahiplenme sistemlerine bağlıdır
- 8 ilçenin medikal bağlamlı ön açıklamaları ve harita butonları. Harita hedefleri *ilçe merkezleridir*, var olmayan dükkân adresleri değildir
- 8 farklı SSS yanıtı, 4 ilgili sağlık rehberi
- Mevcut 6 Directorist işletmesi ve iki ayrı 3 kartlı Merkezi Banner alanı korunur; alt banner 21 konu bölümünün hemen üzerindedir

## SEO
- Medikal sayfasına özgü meta title ve description, canonical, OG/Twitter ve CollectionPage/BreadcrumbList/ItemList JSON-LD
- ThinkRank ile Rank Math'ın ürettiği mükerrer açıklama ve sosyal etiketleri **yalnızca bu görünümde** tekilleştirir
- Odak anahtar kelime: **Zonguldak medikal firmaları**. İkincil: Zonguldak medikal, Zonguldak tıbbi malzeme, Zonguldak medikal ürünler
- Odak kelime ortak WordPress sayfasının kalıcı post meta alanına yazılmaz; aksi hâlde 21 konuya birden uygulanır
- Test sitesinin mevcut `noindex,nofollow` robots tercihi değiştirilmez; gerçek yayında SEO kabulü ayrı yapılmalıdır
- Konuya özel içerik istemci tarafında hazırlanır. Google'ın JS render süreci ayrıca doğrulanmalıdır

## Test özeti — 24 Kasım 2026
- PHP lint ve JavaScript syntax başarılı; WordPress 1.2.5 eklentisi yüklenmiş / aktif
- Gerçek tarayıcı: 6 içerik kartı, 4 kontrol, 4 resmî portal, 8 ilçe, 6 mevcut firma, üst-alt 3'er banner kartı, 21 konu, 0 yatay taşma
- 390px mobil görünüm: tek sütun kart düzeni, 0 yatay taşma
- Birden çok SEO eklentisi kaynaklı meta açıklaması / OG title tekrarı temizlendi, canonical medikal görünümüne özgü
- Places ve Holiday Planner görünümleri Medikal CSS/JS dosyalarını yüklemiyor
- Görsellerin lazy load sonrasında kırık olmadığı denetlendi; özgün 11 SVG motif yükleniyor

## Geri alma
WordPress Eklentiler panelinde `hmt-medical-zonguldak` eklentisini devre dışı bırakın. Veritabanı değişikliği yoktur; kısa kod ve reklam kayıtları hiç değişmemiştir.

## Sürüm kaynakları
- `hmt-medical-zonguldak.php`
- `assets/medical.js`
- `assets/medical.css`
- `assets/motifs/*.svg`

Bu dizin `dev/hmt-central-registry` geliştirici dalında arşivdir. GitHub'daki dosya değişikliği WordPress'e otomatik dağıtım değildir.

## Görsel ve marka rengi düzeltmesi — 1.2.5
- Medikal kapak görseli değişmedi: mevcut medikal ürün showroom fotoğrafı korunur. Görselin daha önce `brightness(.62)` ile karartılması ve çok yoğun overlay'i kaldırıldı; sağda cihazlar net görünür, solda okunabilir bordo geçiş kalır.
- Footer işletme giriş/ekleme düğmelerindeki gerçek WordPress arayüz rengi tarayıcıda `#a3263a` olarak ölçüldü. İki banner zemini, banner işletme tanıtım etiketleri, Directorist ücretli üyelik etiketleri, işletme kayıt şeridi ve acil numara şeridi bu renkle eşlendi.
- Metinler beyaz, işletme kartları açık krem tutuldu; aynı renge tamamen boyamak okunurluğu bozacağı için kart gövdeleri korunmuştur.
- 1440 px masaüstü ve 390 px mobil ekranda gerçek Playwright ekran görüntüsü alındı. Resim yükleniyor, renkler doğru, yatay taşma sıfır. Mevcut 6 Directory kartı, 3+3 banner kartı, 21 konu korunur.
- Değişiklik yalnızca Zonguldak `?hmt_konu=medical` için geçerlidir; site geneline veya diğer konu şablonlarına müdahale edilmez.


## Medikal 1.2.6 — Sağlık menüsü, bölüm sırası ve etiketler (24.11.2026)
- Sağlık Rehberleri: Sağlık, Eczaneler, Özel Klinikler, Diş Sağlığı, Psikoloji, Optikler, İşitme Cihazları (7 gerçek konu bağlantısı, Medikal kendine bağlanmaz).
- SSS ile alt 3-kart banner yer değiştirdi: alt banner eski SSS alanında; SSS 21 konu alanından sonra. Sağlık Rehberleri ile İşletme Kayıt Alanı yer değiştirdi. Yeni sıra: alt banner → sağlık rehberleri → işletme kayıt alanı → 21 konu → SSS.
- Yalnız Medikal işletme dizinindeki Sponsorlu Tanıtım / Aylık Üyelik Avantajları şeklinde yanlış görünen rozetlerin görünür metni HELLO MY ÖNERİYOR olarak düzeltildi. Reklam bannerlarının etiketleri, kayıtlar ve gerçek üyelik verileri değiştirilmedi.
- WordPress 1.2.6 aktif; PHP/JS sözdizimi temiz, sunucu SEO/canonical HTTP 200 doğrulandı. Canlı DOM tıklama/piksel kabul testi tarayıcı kredisi nedeniyle ayrıca kontrol edilmeli. Geri alma önceki Medikal 1.2.5 ZIP sürümüdür.


## Medikal 1.2.7 — Kaynak düzeltme, canlı kurulum BEKLEMEDE (24.11.2026)
- Yalnızca medikal dizinindeki Hacettepe Medikal ve Kardeşler Tıbbi Malzeme için **Ücretli Tanıtım**, Ereğli Medikal için **Aylık Tanıtım** ikinci görsel etiketi; yalnızca bu üç işletmede mevcut **HELLO MY ÖNERİYOR** etiketi ilgili tanıtım türüyle değiştirilir. Diğer işletmelerin etiketleri olduğu gibi kalır.
- Bu görünür etiketler muhasebe, üyelik veya ödeme doğrulaması değildir. Gerçek ücretli statüsü ayrıca onaylanmalıdır.
- Yedi sağlık rehberi kartının yalnızca başlık zemini orta mor `#75518A` olur; krem gövde, linkler, 2 banner, 21 konu, filtreler ve diğer sayfalar değişmez.
- GitHub geliştirici kaynağıdır; WordPress'e otomatik dağıtılmaz. Canlı WordPress yükleme, görsel/işlevsel masaüstü-mobil kabul testi yapılmadıkça *uygulandı* denmez.

## Mavi medikal giriş görseli ve canlı geçici köprü (24.11.2026)
- Kullanıcının paylaştığı özgün medikal görseli WordPress Medya #9755 olarak yüklendi: `/hmt-test/wp-content/uploads/2026/11/zonguldak-medikal-mavi-kapak.jpg`.
- Bu PR'nin 1.2.7 kaynağı resmin giriş fotoğrafını (img src + lazyload + CSS fallback) ve sosyal paylaşım görselini yalnız Medikal görünümünde değiştirir; eski bordo görüntü katmanı mavi tonla eşlenir.
- WordPress'te mevcut `hmt-medical-zonguldak` 1.2.6 korunmuştur. Kullanıcı talebinin canlıya yansıması için **HMT Zonguldak Medikal — Görsel ve Etiket Düzeltmesi 1.0.1** adlı, geri alınabilir geçici köprü eklentisi ayrıca kurulup etkinleştirildi.
- Geçici köprü 1.2.7 tam paketi yüklendiğinde kapatılmalıdır. Bu PR kaynak değişiklikleri kendiliğinden yayına geçmez.
- Bağlantı HTTP 200, eklenti etkin, WordPress ekran görüntüsü görevleri `ready`; gerçek DOM/piksel kabul testi ayrıca gereklidir.
