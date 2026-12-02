# Zonguldak G17C — Restoranlar ve kapak kontrolü

Staging: https://staging.hellomyturkiye.com  
Kaynak kaydı: 9c0e77d7b74ea1535cb1bea9ed46e980181841b5

- Restoranlar TR ve EN, onaylı Türkçe gövdenin aynı üreticisini kullanıyor. İlk HTML’de iki dilde de dokuz editoryal kart ve üç fotoğraf sahnesi var. Gerçek, oturum açık tarayıcıda iki dilde 320, 390, 768 ve 1440 px genişliklerde yatay taşma ölçülmedi. Chrome DOM’da iki dilde 20 Directorist sahiplenme bağlantısı, 17 filtre düğmesi ve üstte/altta üçer banner kartı görüldü. EN Çaycuma filtresi 20 → 3, Tümü 3 → 20.
- Sağlık ana konusu mevcut Tasarım Merkezi kapak listesine eklendi. Core kapak sağlayıcısı geçerli merkezî medya seçimine öncelik veriyor. Restoranlar üreticisi seçilen medyanın gerçek boyutlarını ilk HTML’ye yazıyor.
- Staging seçeneği geçici olarak Restoranlar için 9541 oldu. Anonim ilk HTML, iki dilde de bu görseli kapakta gösterdi. Seçenek tam olarak eski değerine döndürüldü. Yeniden alınan iki ilk HTML’de onaylı 9540 kapağı doğrulandı. Paylaşım etiketleri test seçimini izlemedi. Bu akış henüz tamamlanmadı.
- Tam kaynaklar `G17C/staging-source/wp-content/plugins/` altında. PHP sözdizimi ve staging dosya SHA-256 değerleri eşleşti.

| Dosya | SHA-256 |
| --- | --- |
| `hmt-design-center/hmt-design-center.php` | `730b7dcec71fc9e5c96f57bc134a42612c64ba9ad252116f73a388104225ad9e` |
| `hmt-central-core/modules/integrated-pilot/includes/motion-city.php` | `c21e249104c29b610a3c2a1cd21fa964e271120686b42f22be7b4a8b2099cc51` |
| `hmt-design-center/includes/restaurants-editorial.php` | `d7b20c951ed4ea7e3458c3f7a64a880cfccbf21b6171c70d595540b8740daa24` |
| `hmt-design-center/data/restaurants/zonguldak.en.json` | `a00f94bba177d80538cba18981260d1eb6ebc1b332a062afcac3655727b1d006` |

Geri dönüş: `/home/hellomyt/HMT-G17C-KAPAK.ej06mrrs` son üç PHP değişikliğinden önceki kaynakları, `/home/hellomyt/HMT-G17C-REST-ESLESIM.qrjbs4e6` ortak Restoranlar şablonundan önceki PHP kaynağını içeriyor. İngilizce JSON, ortak Restoranlar şablonuyla eklenmiştir.

Devam noktası: Tasarım Merkezi kapağının sosyal ve Schema sağlayıcılarına bağlanması, sabit kapak basan özgün konu üreticilerinin kaynakta bağlanması, eski snippet bağımlılıklarının işlevsel doğrulaması ve 44 sayfanın eksik kabulü. Anonim 390/1440 gerçek tarayıcı ve tam işlev kabulü açıktır.

## Eski yönetim kayıtları ve SEO denemesi

- Etkin 38 ve 44–49 kayıtlarının kancaları ve sembolleri incelendi. 38 yalnızca bir salt okunur `admin_menu` ekranı kaydediyor. Etkin snippet’ler ve kurulu eklenti, MU eklentisi ve tema PHP kaynakları dört `hmtp10_*` işlevi için çağrı içermiyor. Staging’de Code Snippets API’siyle yalnız 38 kapatıldı. Kod özeti `98304f8ec41adbb8f8a14010c3d7675eb5220d5c4c9e819db813252f18a4a977` ve geri dönüş verisi `/home/hellomyt/HMT-G17C-ESKI-38.pkGPUPyn/snippet-38.json`. Kapatma durumu ve kodun aynı kaldığı veritabanından doğrulandı. Geri dönüş, aynı kaydı Code Snippets arayüzünde etkinleştirmektir.
- 44–47 yönetim raporları, 48–49 buna ek olarak eşleştirme fonksiyonları tanımlıyor. Taranan etkin snippet ve kurulu PHP kaynaklarında dış çağrı bulunmadı. Yönetim raporlarının eşdeğerleri ve olası dinamik çağrılar henüz doğrulanmadı.
- ThinkRank’in kurulu kaynağında kurulu Open Graph üreticisi eklentinin kendi yöntemidir. Doğrudan dosya yaması bu oturumdaki kaynakta görülmedi. Tasarım Merkezi seçimini WordPress metadata filtresinden geçiren deneme TR’de OG, secure OG ve Twitter için 2 etiketten 1’ini güncelledi. EN’de test uçtan uca geçmedi. Deneme kaynak değişikliği geri alındı ve uygulanan Tasarım Merkezi dosyasının yukarıdaki SHA-256 değeri yeniden doğrulandı. Deneme seçeneğinin veritabanı ve WordPress okumasında kaldırıldığı doğrulandı. Bu sonuç tam SEO kabulü değildir.

## Konaklama, Plajlar ve Sağlık ailesi

- Konaklama ve Plajlar’ın özgün üreticilerindeki kapak bağlantıları güncellendi. Plajlar’ın mevcut CollectionPage Schema verisi de görselini aynı sosyal kapak çözümleyicisinden alıyor. Oturum açık gerçek Chrome’da iki konunun TR ve EN görünümlerinde **8/8 ölçüm** yapıldı. 390/1440 px’de kapaklar yüklendi, iki dilde aynı görsel görüldü, yatay taşma ölçülmedi, üstte ve altta üçer banner kartı vardı. Sosyal ve Schema zincirinin tam tarayıcı/HTTP kabulü açık.
- Sağlık ve yedi alt konunun ortak ilk HTML üreticisi, geçerli Tasarım Merkezi seçimini fotoğraf ve boyutlarıyla alıyor. Anonim ilk HTML’de **16/16** görünüm doğru ortak şablonu kullandı ve sekiz TR/EN çiftinde kapak dosyası eşleşti. Sağlık ve Diş Sağlığı için geçici bir medya seçimi yapıldı. Dört TR/EN ilk HTML kapağı seçimi izledi. Veritabanı ayarı tam olarak geri döndü. Dört ilk HTML’de onaylı görseller yeniden doğrulandı.
- Sağlık ailesindeki çift `og:locale` etiketleri Rank Math’in mevcut filtre kancasıyla tekilleştirildi. Anonim ilk HTML’de **16/16** görünüm tek ve doğru dil etiketi üretti. EN `og:title` ve `og:url` mükerrerliği de aşağıdaki yerel kanca değişikliğiyle giderildi. 44 sayfanın tam görsel ve işlev kabulü açık.

| Tam kaynak dosyası | SHA-256 | Geri dönüş dizini |
| --- | --- | --- |
| `hmt-design-center/includes/accommodation-editorial.php` | `bd4b9a4f0faec0cf8ade0b24027718a04bfa9cb77d2515379c74a2d26beeadb8` | `/home/hellomyt/HMT-G17C-KONAKLAMA-PLAJ.fq3r9f03` |
| `hmt-design-center/includes/beaches-editorial.php` | `0bfc2250be287dde6cd49635bdb15f532a017b076f20cc2bedbd1f37afdf5b41` | Aynı dizin |
| `hmt-central-registry/includes/class-hmt-health-first-content.php` | `4085334f2cc189839ef51ddb87b269f2ddfa1529e4da49d17e398fcdef12c469` | `/home/hellomyt/HMT-G17C-SAGLIK-LOCALE.3xqab5i2` (dil değişikliği) ve `/home/hellomyt/HMT-G17C-SAGLIK-KAPAK.3ah4niw6` (kapak değişikliği) |

## Sağlık ailesi SEO ve geri alınabilir fotoğraf kabulü

- Sağlık EN’de Rank Math’in konuya özel Open Graph yayını sekiz sayfada tam olarak doğrulandı. Aynı sayfalarda ThinkRank’in kök sayfa başlığı ve URL’sini yeniden yayınlayan Open Graph callback’i mevcut WordPress kancası üzerinden alındı. **8/8** ilk HTML’de tek konu başlığı, doğru konu URL’si, tek doğru yerel dil etiketi, canonical, Schema ve ThinkRank Twitter çıktısı görüldü. Satıcı dosyası güncellemesi gerekmiyor. Geri dönüş `/home/hellomyt/HMT-G17C-SAGLIK-OG.hzkl4g6h`.
- Sağlık TR ve EN’de geçici Tasarım Merkezi seçimi kapak, OG, secure OG, Twitter ve ilgili Schema alanına birlikte yansıdı. Tek seferlik ayar tam olarak geri alındı. Onaylı görsel ve aynı çıkış zinciri yeniden gözlendi. Yedi alt konunun **14/14** TR/EN ilk HTML testinde görünen onaylı kapak, üç paylaşım etiketi ve ilgili Schema görüntüsü eşleşti. Sağlık ana konusunu bu testle birlikte sayınca **16/16** doğrulandı.
- İlgili PHP dosyalarının kaynaklarının tamamı `G17C/staging-source/wp-content/plugins/` altında. Geri dönüş dizinleri `/home/hellomyt/HMT-G17C-SAGLIK-MEDYA-SEO.vsmdi1re` ve `/home/hellomyt/HMT-G17C-SAGLIK-TR-MEDYA.gsblnqwd`. Tüm etkilenen kaynaklar staging’de PHP lint kontrolünden geçti.
- Devam noktası: Sağlık dışındaki konularda ve ana sayfa kartlarında fotoğraf ve metadata sahipliği, kalan 44–49 yönetim raporlarının işlev karşılaştırması, 44 görünümün bütün işlevleri ve 390/1440 anonim gerçek tarayıcı kabulü. Sağlık ailesindeki liste ve sahiplenme eşitliği de açık. İlk HTML bağlantı sayıları EN ve TR arasında farklı ve gerçek işlev kabulü bu sayılara dayanmaz.
