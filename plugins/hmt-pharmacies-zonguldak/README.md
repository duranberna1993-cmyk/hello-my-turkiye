# HMT Zonguldak Eczaneler — 1.0.1

**Yalnızca** `https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=pharmacies` görünümüne özel bir tasarım katmanıdır.

## Korunan yapılar

- WordPress Zonguldak ana sayfa #6984, `hmt_integrated_province` kısa kodu, merkezi kayıt ve Directorist veri tabanı değiştirilmez.
- Rehberde kayıtlı üç eczane ve adres/telefon/yol tarifi/sahiplenme bağlantıları aynen korunur.
- İki mevcut Merkezi Banner alanı ve altı kart **orijinal DOM düğümleri** taşınarak korunur. Var olmayan ücretli üyelik iddiaları eklenmez.
- `holiday_planner`, `places`, `medical`, `health` ve diğer konulara CSS/JS yüklenmez.
- Sekiz ilçe kartı yeni bir ilçe sayfasına dönüştürülmez.

## Ana değişiklikler

- Fotoğraflı eczane hero, üç gerçek işlem butonu ve yalnızca girişte üç kayıt/sekiz ilçe istatistiği.
- Tek parça motifli eczane bul/ilçe filtre paneli; mevcut filtre düğmeleri DOM'da korunur.
- Nöbetçi eczane kontrolü için Zonguldak Eczacı Odası güncel liste bağlantısı. Canlı nöbeti kesin olarak iddia etmez.
- Altı ayrı ilaç ve reçete rehberi, dört alışveriş hazırlığı, dört resmî dijital hizmet kartı, SGK bilgileri.
- Üç eczane kartı ve 3+3 banner dekoru; bordo `#a3263a`, krem kart, dokuz özgün konu motifi.
- Sekiz ilçede eczane erişimi, listelerde görünen üç işletmenin gerçek ilçeleri ve ilçeye özel iki buton.
- Sekiz açık FAQ kartı (gömülü açılır ayrıntılı rehber **yok**), işletme ekleme/sahiplenme, ilgili sağlık konuları, korunan 21 konu ve footer.

## SEO

Konuya özgü title/description/canonical/OG/Twitter, `CollectionPage`/`BreadcrumbList`/`ItemList` JSON-LD. **Odak ifadesi: Zonguldak eczaneleri.** Ortak şehir sayfasının global focus-keyword post-meta alanı değiştirilmez. Test ortamında mevcut `noindex` ayarına dokunulmaz. İçerik JS ile render edildiğinden, üretim sayfasında Google JavaScript işleme/index kontrolü ayrıca yapılmalıdır.

## Geri alma

`hmt-pharmacies-zonguldak` eklentisini WordPress Eklentiler panelinden devre dışı bırakın. Veritabanı veya diğer sayfa içerikleri değişmez.


## 1.0.2 — Acil hatlar, resmî hastane bağlantıları, kapak görünürlüğü
- Tekrarlanan büyük nöbetçi eczane rehberi ve 3 adım paneli kaldırıldı. Yerine **112** (7/24 ücretsiz acil çağrı) ve **184 SABİM** (7/24 sağlık hizmetleri bilgi/başvuru/iletişim; nöbetçi eczane veya acil çağrı hattı değildir) kartları geldi.
- İl genelindeki 8 kamu hastanesi için doğrudan Zonguldak İl Sağlık Müdürlüğünün resmî hastane sayfalarına bağlantılar yerleştirildi. Liste: Merkez Atatürk, Kadın Doğum Çocuk, Uzunmehmet Göğüs, Karadeniz Ereğli, Çaycuma, Devrek, Alaplı, Gökçebey.
- 8 ilçe kartına doğrulanmış hastane/sağlık kuruluşu düğmeleri eklendi. Kilimli ve Kozlu'da olmayan ilçe devlet hastaneleri uydurulmadı; semt poliklinikleri ve Kozlu üniversite hastanesi kullanıldı. Nöbetçi eczane bağlantısı ilçe kartlarından kaldırıldı.
- Nöbetçi eczane listesine giriş kahraman alanı ve resmî sağlık sistemleri kartında ulaşılabilir. Merkezi keşif panelinde tekrar eden nöbet bağlantısının yerine acil hatlara iç bağlantı verildi.
- Eczane giriş fotoğrafının mat görünümünü gidermek için görüntü parlaklığı, kontrast ve doygunluğu artırıldı; fotoğrafı kapatan bordo örtü azaltıldı.
- Mevcut 3 eczane, iki bağımsız 3 kartlı banner, 8 ilçe filtre düğmesi ve 21 konu listesi korunur.

## 1.0.3
Her kamu hastanesi kartı için birbirinden farklı kısa açıklamalar; önbelleği temizlemek için asset sürümü yükseltildi. 112/184 ve hospital kurum bağlantıları korunur.


## 1.0.4 — Merkez hastaneleri, 7 rehber, yepyeni fotoğraf
- Ana kamu hastaneleri bölümü **yalnız Zonguldak Merkez** olarak adlandırıldı; burada Atatürk, Kadın Doğum ve Çocuk, Uzunmehmet Göğüs ve Meslek Hastalıkları hastaneleri bulunur. Ereğli, Çaycuma, Devrek, Alaplı ve Gökçebey hastaneleri **kendi ilçe kartlarının içinde** korunur. Kilimli/Kozlu bağlantıları da kendi ilçe kartları içindedir. Küçük not ziyaretçiyi bu kartlara yönlendirir.
- 4 açık renk rehber kartı yerine 7 koyu pembe-bordo, okunaklı kart: Medikal, Sağlık, Özel Klinikler, Diş Sağlığı, Psikoloji, Optikler, İşitme Cihazları. Sağlık, gerçek **health** sayfasına gider (pharmacies kendi sayfasına döngü oluşturmaz).
- Eski bulanık/soluk kapak fotoğrafı yerine WordPress medyaya kaydedilmiş 1920×1280 Pexels lisanslı **gerçek temsili eczane fotoğrafı** kullanılır. Yerel Zonguldak işletmesi olduğu iddia edilmez; OG fotoğrafı da eşleşir.
- Eczaneler'e özel duyarlı genişlik sınırlamaları ve üçüncü taraf çerez kutusunun taşma koruması eklendi; tema, diğer sayfalar ve 21 konu dokunulmadan kalır.


## 1.0.5 — Kapak fotoğrafının masaüstü kompozisyonu
- Gerçek fotoğraf masaüstünde yazıların sağında %73 genişlikte konumlandı; sol metin alanı marka bordosuyla okunaklı ve sitede yatay taşma yok. Mobil fotoğraf üstte bağımsız görünümde kalır.
