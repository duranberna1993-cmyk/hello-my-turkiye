# Zonguldak Psikoloji — Premium 1.0.0

**Yayınlanan WordPress test görünümü:** `https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=psychology`

## Kapsam ve güvenlik

- Yalnızca WordPress şehir sayfası **#6984** ve `hmt_konu=psychology` ikilisi için CSS/JS yüklenir.
- Ortak `[hmt_integrated_province province="zonguldak" lang="tr" layout="motion"]` kısa kodu, diğer 21 konu, Directorist veritabanı ve mevcut işletme kartları değiştirilmez.
- İkinci banner, gömülü ayrıntılı rehber ve turizm amaçlı `Zonguldak İlçelerini Keşfet` bölümü **yalnızca bu görünümün DOM'undan** kaldırılır. Özgün ilk banner, tüm işletmeler ve mevcut işleyen ilçe filtre düğmeleri korunur.
- WordPress medya **9743**: kullanıcının yeşil psikoloji illüstrasyonu `/wp-content/uploads/2026/11/hmt-zonguldak-psikoloji-hero-yesil-beyin.png`. İllüstrasyon gerçek bir klinik, kişi veya tıbbi işlem fotoğrafı olarak sunulmaz.
- Marka rengi `#a3263a`, krem işletme kartları, Tienne başlıklar, 13 ayrı SVG motif, hareketli kartlar ve 390px duyarlı mobil düzeni hedeflenir.

## Konular

Sekiz özgün psikoloji konusu: bireysel görüşmeler, stres/kaygı, çocuk-ergen, aile/çift, yas/travmatik yaşantılar, ölçme araçları, online/yüz yüze görüşme, psikolog/psikiyatrist/psikolojik danışman ayrımı. Dört ilk görüşme hazırlık kontrolü; üç mahremiyet-güvenli destek rehberi; sekiz soru-cevap; yedi farklı sağlık konu bağlantısı.

**Doğrulanan resmî kamu bağlantıları:** Zonguldak Atatürk Devlet Hastanesi Psikiyatri birimi, Atatürk Devlet Hastanesi Toplum Ruh Sağlığı Merkezi (genel danışmanlık merkezi olduğu iddia edilmez), Zonguldak İl Sağlık Müdürlüğü, MHRS (kamu randevusu), e-Nabız, e-Devlet, 112 ve SABİM 184. Acil destek yalnız 112; 184 kriz hattı olarak sunulmaz.

Mevcut işletmelerin sayısı sayfadaki gerçek `.hmtfood__card` kayıtlarından okunur; **üç kayıt varsayılmaz**. Hiçbir işletmenin sunduğu psikolojik hizmet, yetki, sonuç veya ücret kesin bilgi gibi gösterilmez.

## SEO

- Title: **Zonguldak Psikoloji Rehberi | Psikolog ve Ruh Sağlığı Hizmetleri**
- Focus ifadesi: **Zonguldak psikoloji**. İkincil: Zonguldak psikolog, psikolojik danışmanlık, ruh sağlığı, psikiyatri.
- Konuya özel title, description, canonical, OG/Twitter ve `CollectionPage` / `BreadcrumbList` / `ItemList` JSON-LD.
- ThinkRank / Rank Math mükerrer meta etiketleri yalnızca psychology görünümünde tekilleştirilir.
- Ortak şehir WordPress sayfasının global Rank Math focus keyword post-meta alanı **değiştirilmez**; diğer 21 konunun SEO'sunu bozabilir.
- Test ortamının mevcut `noindex,nofollow` tercihi korunur.

## Doğrulama ve geri alma

**24.11.2026:** WordPress plugin 1.0.0 yüklendi ve etkinleştirildi; PHP lint + JS syntax geçti. WordPress imzasız ziyaretçi kontrolü: psychology HTTP 200, doğru SEO title/meta/canonical ve özgün OG görseli; dentistry SEO ayarları değişmedi. Masaüstü ve mobil WordPress ekran görüntüsü oluşturma hizmeti `ready` döndürdü, ancak **piksel görüntüleme ve filtre tıklama kabul testi** canlı tarayıcı kotası nedeniyle henüz yapılmadı. Bu açık iş olarak kaydedildi; test edilmiş gibi gösterilmez.

Geri almak için sadece `hmt-psychology-zonguldak` eklentisini devre dışı bırakın; veri kayıtları ve ortak şehir kısa kodu değişmez.

## Kaynak

`hmt-psychology-zonguldak.php`, `assets/psychology.js`, `assets/psychology.css`, `assets/motifs/*.svg`. Geliştirme dalındaki kaynaklar **WordPress'e otomatik dağıtım değildir**; yüklü test sürümü bağımsızdır.

## 1.0.1 — Tek etiket düzeltmesi
Yalnızca `zng-056.webp` görseline sahip psikoloji işletme kartının `AYLIK ÜYELİK AVANTAJLARI` etiketi `HELLO MY ÖNERİYOR` olarak değiştirilir. Diğer kartlar, bannerlar ve üyelik verileri korunur.
