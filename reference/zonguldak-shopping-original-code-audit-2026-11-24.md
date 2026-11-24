# HMT Zonguldak Alışveriş — özgün sistem ve kodlama denetimi
**Tarih:** 24 Kasım 2026, 23:03 TRT  
**Kapsam:** Sadece `/hmt-test/sehirler/zonguldak/?hmt_konu=shopping`. Başka iller, konu sayfaları, 1–30 günlük Tatil Planlayıcı ve canlı WordPress ortamı korunur.

## Doğrudan doğrulanan WordPress durumu
- Zonguldak TR sayfası **#6984**; ana içerik kısa kodu: `[hmt_integrated_province province="zonguldak" lang="tr" layout="motion"]`.
- **HMT Central Core v5.3.5** aktif (eklenti slug `hmt-central-core/hmt-central-core`).
- **HMT Zonguldak Alışveriş — Restoran Düzeni — İzole Aday v0.2.0** aktif (eklenti slug `hmt-shopping-zonguldak/hmt-shopping-zonguldak`). Eklenti açıklaması yalnız Zonguldak TR shopping görünümünde rehber ve SEO düzenlediğini, bannerları ve diğer konuları değiştirmediğini belirtiyor.
- **HMT Tasarım Merkezi — Zonguldak Pilot v1.6.1** aktif (eklenti slug `hmt-design-center/hmt-design-center`).
- Önceki geçici alışveriş tasarım katmanları Zonguldak WordPress sayfasına ayrı `core/html` blokları olarak eklenmişti. Bu katmanlar kullanıcıya gösterilmesi gereken asli alışveriş konusunu değiştirmiyordu.
- **Geri alma tamamlandı:** Zonguldak sayfasındaki alışveriş için eklenmiş iki geçici HTML bloğu kaldırıldı. Kalan iki blok `core/shortcode` ve yalnız ana sayfa hero fotoğrafına ait `core/html`; içerik **`reference/zonguldak-shopping-before-2026-11-24.txt` dosyasıyla byte-byte aynı**. Son WP `modified: 2026-11-24T23:03:28`.
- Tüm geçici alışveriş kodları kayıp değil, GitHub'da korunuyor: `reference/zonguldak-shopping-2026-11-24-23-backup-before-cleanup.txt`, `reference/zonguldak-shopping-first-paint-v2-2026-11-24.html`, `reference/zonguldak-shopping-premium-2026-11-24.html`.
- Kullanıcının seçtiği kapak medya kaydı **#9821** (2048×1149): `https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/hmt-zonguldak-shopping-giris-kullanici-pexels-37077190.jpg`. Kütüphanede korunuyor; şu an asıl alışveriş eklentisine atanmış olduğu doğrulanmadı.

## Kaydedilmiş HMT Core kaynak dosyasında (20 Kasım sürüm adayı) incelenen mekanizma
- Kaynak adı `hmt-integrated-pilot-4.9.5-kaynak-paneli-duzeltme.php`, Library. **Bu kaynak kayıtlı önceki dosyanın kopyasıdır; kurulu sunucu PHP dosyasının birebir aynı olduğu kanıtlanmadı.**
- `boot()` fonksiyonu `the_content` filtresine `topic_route_content()` fonksiyonunu priority **8** ile bağlar.
- `routed_topic()`, `?hmt_konu` değerini, il kökünü, çeviri/dil bilgisini ve içerik durumunu doğrular.
- `topic_route_content($content)`, doğrulanmış konu olduğunda normal sayfa içeriğini **`topic_shortcode(...)` çıktısıyla değiştirir**. Bu, sayfa altına eklenen HTML/CSS/JS bloklarının neden shopping ziyaretçi görünümünü güvenilir biçimde değiştirmediğini açıklar.
- `topic_shortcode()`, ortak Motion City hero ve rehber gövdesini oluşturur, `hmtip-topic-guide` içerir; bölüm kartlarını veri kaynağından toplar; Rank Math/canonical için konu yönlendirme altyapısı mevcuttur. Ancak shopping'e özgü üst tasarımın ayrıntıları asıl shopping eklentisi v0.2.0 içinde olabilir.
- `hmt-shopping-zonguldak/hmt-shopping-zonguldak.php` dosyasının **ham kaynak kodu erişilemedi**. WordPress eklenti listesi sürüm ve metadata verir, içerik vermez. Erişilebilir GitHub branch'leri `main`, `dev/hmt-central-registry`, `audit/central-design-81-il` ve `fix/zonguldak-medical-badges-purple-20261124` içinde shopping eklenti kaynak dosyası yok. Kullanıcı Library'sinde bu özgün PHP/ZIP bulunamadı.

## Asıl dosyada yapılması gereken tekli düzenleme (henüz uygulanmadı)
**Hedef:** Kurulu `/wp-content/plugins/hmt-shopping-zonguldak/` içindeki **mevcut v0.2.0 kaynak dosyaları** okunacak ve aynı eklenti yerinde sürüm yedeği alınarak düzenlenecek; Core kısa kodu ve merkezi 21 konu mantığı bozulmayacak. Kaynak görülmeden aşağıdaki işlevlerin mevcut olduğu varsayılmamalı.
1. Restoran tasarımına uyumlu Tienne, bordo `#A3263A`, krem `#FFF8F4`, konuya uygun farklı motifler ve hareketli, mobil uyumlu fotoğraflar.
2. Shopping hero: kullanıcı kapak medya **#9821**, üst yazı `HELLO MY TÜRKİYE · ZONGULDAK`, başlık `Zonguldak Alışveriş Rehberi`, açıklama `Çarşıların renkleri, ustaların emeği, Karadeniz’in yöresel ürünleri`.
3. Hero CTA'ları: `İşletmeleri keşfet` → aynı sayfada **gerçek** işletme listesinin `#hmtfood-list` hedefi; `İşletmeni tanıt` → `/hmt-test/iletisim/`. Gerçek ID mevcut değilse sahte/boş bağlantı yaratılmasın.
4. `Zonguldak’ın Alışveriş İşletmeleri` kartlarında kırmızı zemin kalksın; krem kartlar kullanılsın. Mevcut gerçek işletme kayıtları ve bannerlar korunsun.
5. `YEREL ESNAFA DESTEK` alanı bordo; `İşletmeni Ücretsiz Ekle` → `/hmt-test/listeleme-ekle/`, `İşletme Girişi` → `/hmt-test/sign-in-2/`. Bağlantılar form yüklenmesi ve gerçek tıklamayla doğrulansın.
6. Tekrarlanan `Bu konuyla ilgili ayrıntılı rehber`, İl Kültür ve Turizm Müdürlüğü kaynak açıklaması ve ziyaretçi kaynak listeleri kaldırılacak; doğrulanabilir veri içeride korunabilir.
7. Gerçek, ilgili fotoğraflar: Devrek bastonu medya #9798, Ereğli elpek medya #9694; alışveriş ilçelerinin mekânları yanlış/temsili işletme fotoğraflarıyla gösterilmesin. SEO odak ifade `Zonguldak alışveriş rehberi`, title/description/canonical/hreflang/structured data doğrudan sunucu kaynak kodunda uyumlulaştırılsın.

## Kalan teknik engel ve doğrulama
- **Asıl alışveriş eklentisi v0.2.0 PHP kaynağına erişilemediği için eklenti üzerinde düzenleme yapılamadı.** Kaynağı tahmin ederek mevcut eklenti dosyalarını ezmek veya yeni yama/çakışan HTML eklemek güvenli değildir.
- Browser bağlantısı `originating browser context` hatası verdi; bu nedenle gerçek masaüstü/mobil ekranı ve buton tıklamaları doğrulanmadı. WordPress içerik okuması, konu eklentisinin çalıştırılmış web çıktısını kanıtlamaz.
- **Canlıya dağıtım yapılmadı.** WordPress'teki alışveriş v0.2.0 eklentisi etkin bırakıldı; başka modüller değiştirilmedi.

**Son karar:** Özgün PHP/JS/CSS dosyaları WordPress yönetim dosya düzenleyici, yetkili SFTP/cPanel veya Codex'in bağlantılı çalışma alanı üzerinden okunabildiğinde önce v0.2.0 yedeği alınmalı, ardından mevcut dosya üzerinde noktasal güncelleme yapılıp gerçek tarayıcı kabulü tamamlanmalıdır. Yeni blok yapıştırma yöntemine dönülmemelidir.

## 24 Kasım 2026 — “Mor Arka Plan Düzenlemesi” yönteminin gerçek kaynak dosyası bulundu

Yalnız geçmiş sohbet açıklamasına dayanılmadı: kullanıcının Library arşivindeki aşağıdaki **orijinal ZIP** kaynakları açılıp incelendi:
- `HMT-Tasarim-Merkezi-v1.6.1-30-Desen-Merkezi.zip` (9,380,915 bayt, 212 ZIP girdisi), **WordPress'te etkin sürüm 1.6.1 ile eşleşir**.
- `HMT-Tasarim-Merkezi-v1.1.6-GERCEK-MOTIFLER-Zonguldak-Restoranlar.zip` (62,202 bayt), gerçek restoran motiflerinin kaynak örneği.
- `HMT-Tasarim-Merkezi-v1.2.9-Restoran-Kart-Modeli-Konaklama.zip` (86,403 bayt), ortak işletme kartı/konaklama tasarım referansı.

**Gerçek restoran uygulama yöntemi:**
1. `hmt-design-center/hmt-design-center.php` orijinal tasarım merkezi ana dosyası, `includes/restaurants-editorial.php` dosyasını require_once ile yükler.
2. `includes/restaurants-editorial.php` yalnız `is_page(6984) && ?hmt_konu=restaurants` için `the_content` filtresine **3500** öncelikle bağlanır. Core'un sunucu tarafında ürettiği HTML'yi bir kez dönüştürür. JS ile eski HTML'yi saklayıp sonradan yeniden oluşturmaya dayanmaz.
3. Koruma koşulları: yalnız bilinen `<header class="hmtip__hero hmtmotion__cover">`, `<section class="hmtfood" id="hmtip-topic-guide">`, `hmtfood__list#hmtfood-list` gibi **gerçek HTML sabitleri tek tek doğrulanır**; beklenen yapı değişmişse dönüşüm çalıştırılmaz. Orijinal işletme/Directorist/bannner DOM'u korunur.
4. İçerik `data/restaurants/zonguldak.json` içinde yapılandırılmıştır: `seo`, `hero`, `editorial`, görsel WordPress attachment ID; fotoğraflar **gerçek medya kimliklerinden** okunur. Kaynaklar (sources) yayına basılmak zorunda değildir.
5. Tasarımda `assets/restaurant-editorial.css`, `assets/restaurant-ornaments.css` ve **Tienne** fontu kullanılır. Merkez v1.6.1'de `assets/topic-motifs/{cart,shop,bag,gift}.svg` alışverişe özel motifler **zaten mevcut**.
6. Restoran SEO'su için Rank Math title/description/OpenGraph filtreleri ve ayrıca ThinkRank description varyantları vardır. PHP ilk HTML ve SEO filtreleri kullanılır; yalnız client JS ile meta eklemeye dayanılmaz.

**Kritik sonuç:** Shopping'i restoran kalitesine getirmek için önceki yanlış yol olan `#6984` altına JavaScript/HTML ekleme yöntemine dönülmemeli. Orijinal **Tasarım Merkezi 1.6.1** kaynak dosyası elde olduğundan restoran editoryal katmanının aynı sunucu tarafı mimarisi alışveriş için örnek alınabilir. Ancak kurulu **hmt-shopping-zonguldak v0.2.0** dosyalarının PHP/CSS/JS ham arşivi hem Library'deki 1148 dosyanın hem Drive aramasının hem erişilebilir GitHub dallarının içinde bulunamadı. Wordpress connector üzerinden plugin source read erişimi de bulunmuyor. Alışveriş eklentisinin birebir özgün halini geri almadan değiştirme işlemi güvenli değildir.

**Görüntü doğrulama:** Bu turda browser bağlantısı açılamadı; Firecrawl kredisi kullanılabilir değil ve public URL fetch de başarısız. Hiçbir görsel kabul testi yapıldığı iddia edilmemelidir.

**Bu araştırmada WordPress üzerinde başka kod değişikliği yapılmadı.** Site #6984 özgün kısa kodu ve alışveriş 0.2.0 etkinliği korunur.
