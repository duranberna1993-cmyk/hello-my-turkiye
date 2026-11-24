# Zonguldak Diş Sağlığı — İzole Premium 1.0.0

**WordPress canlı test sitesi:** https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=dentistry

## Kapsam

- Sadece Zonguldak il sayfası #6984 üzerindeki `?hmt_konu=dentistry` görünümünde çalışan `hmt-dentistry-zonguldak` eklentisi **1.0.0 WordPress'te aktif**. Ortak `[hmt_integrated_province ...]` kısa kodu ve diğer 21 görünümün kodları değiştirilmedi.
- Kullanıcının verdiği gerçek `pexels-karola-g-6627716.jpg` "Smile" fotoğrafı WordPress medya ID **9741**, 2048×1365, URL `/wp-content/uploads/2026/11/hmt-zonguldak-dis-sagligi-hero-pexels-karola-g-6627716.jpg` olarak yüklendi.
- Onaylı HMT bordo `#a3263a`, krem kartlar, Tienne başlıkları, diş/kalp/aile/güvenlik/rota gibi 11 SVG motif ve mobil uyumlu görüntü.
- Hero içinde **3 işletme ve 8 ilçe** göstergesi; `İşletmeleri Keşfet` ve kullanıcının belirttiği `İşletmeni Tanıt → /hmt-test/iletisim/` bağlantıları. Orijinal gerçek ilçe filtresi düğümleri yeniden üretilmeden aynı DOM elemanlarıyla tek motifli arama paneline taşınır.
- Mevcut **3 Directorist işletmesi**, kartlardaki ayrıntı/telefon/yol tarifi/sahiplenme bağlantıları ve **tek üst Merkezi Banner (3 kayıt)** olduğu gibi korunur; ikinci banner yalnız bu görünümden kaldırılır. `Bu konuyla ilgili ayrıntılı rehber` kapalı kutusu ve `Zonguldak İlçelerini Keşfet` turizm bölümü yalnız bu görünümde kaldırılır.
- **Özgün içerik:** 8 diş hekimliği alanı (koruyucu, diş eti, dolgu, kanal, implant/protez, ortodonti, çocuk ve ağız cerrahisi), 4 hazırlık kontrolü, 3 güvenli tedavi/hasta hakları, 4 resmî sistem, 112/184 ayrımı, 8 açık SSS ve **7 ilgili sağlık rehberi**: Medikal, Sağlık, Eczaneler, Özel Klinikler, Psikoloji, Optikler, İşitme Cihazları. Diş Sağlığı öz bağlantısı yok.
- **Kamu diş sağlık kurumları:** Zonguldak ADSM ve Karadeniz Ereğli ADSM'nin resmî siteleri; Çaycuma DH ağız ve diş sağlığı birimi ve Gökçebey DH doğrulanmış diş hizmeti. Devrek/Alaplı DH bağlantıları yalnız kurum kontrolü için kullanılır; doğrulanmamış bağımsız diş hastanesi iddia edilmez. Kilimli/Kozlu için de bağımsız devlet diş hastanesi uydurulmaz. İlçe keşif kartları oluşturulmaz.
- **SEO:** hedef odak ifadesi `Zonguldak diş sağlığı`; doğrulanmış HTML Title, meta description, `?hmt_konu=dentistry` canonical ve kullanıcı fotoğrafı OG image; CollectionPage + BreadcrumbList/ItemList JSON-LD. Paylaşılan il post-meta `rank_math_focus_keyword` değiştirilmedi; test sitesi `noindex,nofollow` korundu. Bu durum, Google'da dizinlenmeye hazır olduğu anlamına gelmez.

## QA ve geri alma

- PHP lint, Node JS syntax, CSS parser ve ZIP bütünlüğü yerel ortamda **başarılı**.
- WordPress connector ile plugin **1.0.0 kurulu ve etkin**, URL **200**, SEO başlığı/meta/canonical/OG fotoğrafı doğrulandı.
- WordPress ekran görüntüsü servisi 1440 px ve 390 px yakalama için `ready` döndü; **piksel düzeyinde resimlerin incelenmesi, filtre tıklama ve canlı JS DOM denetimi yapılamadı**. Firecrawl connected-app günlük MCP kredi kotası dolduğundan bunlar tamamlanmış test olarak raporlanmamalı.
- Eklenti kaynaklarının kesin yedeği bu oturumda `hmt-dentistry-zonguldak-1.0.0.zip` adlı indirilebilir ZIP'tir. **GitHub üzerinde henüz PHP/JS/CSS kaynak dosyaları ayrı ayrı committed değildir.**
- Geri alma: Sadece WordPress `hmt-dentistry-zonguldak` eklentisini **devre dışı bırak**. Ortak il sayfasının içerik/veritabanı kayıtlarına yazım yapılmadı.

## Devam

1. Kredi kullanılabilir olduğunda canlı DOM ve 390/1440 ekran görüntüsü kabul testlerini yap.
2. Filtre Merkez/Ereğli/Tümü değişimini, 3 işletmeyi, tek banneri, 7 bağlantıyı ve 21 konu footerını doğrula.
3. PHP/JS/CSS ve 11 SVG dosyasını zipten ayrı kaynak dosyaları olarak GitHub `dev/hmt-central-registry` dalına arşivle.
