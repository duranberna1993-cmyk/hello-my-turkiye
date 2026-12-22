# HMT Preview — R22 teknik devir kaydı (22 Aralık 2026)

**Durum:** Preview üzerinde işletme sistemi ve seçici aktarım ilerledi; canlı yayın onayı yok.  
**Kaynak:** 22 Aralık tarihli normal ChatGPT “İşletme Katalogu Düzenlemesi” sohbeti (Türkiye saati 17.49–23.27), kullanıcının gönderdiği terminal sonuçları ve görsel geri bildirimleri, R22 son durum bildirimi ve daha önce doğrulanmış kurumsal devir kaydı. Bu belge kaynak kod deposu, tam WordPress yedeği veya yeni sunucu testi değildir. Son aşamalarda GPT'nin kendi yaptığı işlemlerin tam dosya içerikleri ve SHA-256 değerleri bu konuşmada görünmüyor; bunlar doğrulanmış gibi işaretlenmemiştir. Başka Work/Codex oturumu açılmadı veya okunmadı.

Önceki devir: [kurumsal/yasal sayfalar, 22 Aralık](HMT-Preview-Kurumsal-Gorsel-Devir-20261222.md). Bu kabul tekrar açılmayacak; yalnız yeni bir bağımlılık veya somut hata ortaya çıkarsa ele alınacak. Site genelinde altı çizili bağlantı istememe kuralı devam ediyor; genel değişikliğin kurulum kanıtı henüz ayrıca kaydedilmedi.

## 1. Değişmez proje kuralları

- Tek merkezî altyapı; 81 il, TR/EN, 15 ana konu, şehir/işletmeye özel gerçek içerik. İl bazlı PHP/CSS/JS veya yeni paralel sistem oluşturma.
- Bordo #A3263A, krem #FFF8F4, Tienne yazı tipi; altı çizili bağlantı yok, klavye odağı ve erişilebilirlik korunur. İngilizce arayüzde Türkçe etiket kalmaz; işletmenin özgün özel isimleri/verileri zorla tercüme edilmez.
- 266 işletme türü ile her konuya uygun, eksiksiz işletme türü seçimi. Hastane kapsamı özel hastanelerdir; her sağlık alt konusu doğru kategoriye bağlanır. Mevcut rehber tasarımları, 15 konu, mevcut ilçe kataloğu, uygun işletme ve fotoğraf eşleşmeleri korunur; başka şehirden veri kopyalanmaz.
- İşletme sahibi kendi kaydını düzenler, ayrıntılarını kendisi tamamlar; doldurmadığı isteğe bağlı alanlar ziyaretçide gösterilmez. Yönetici onayı, sahiplik ve kişisel hesap bilgilerinin gizliliği korunur. Başka işletmeye erişilemez. Gerçek işletme kayıtları test amacıyla değiştirilmez.
- Canlı siteye dokunma. Staging kaynak olarak salt okunur; yalnız Preview'de değişiklik. Parola ve noindex koruması devam eder. PHP 8.3 CLI; WP-CLI, Python, ağır/tekrarlı tarama, paralel sunucu işlemi ve toplu izin değişikliği yok. Değişiklik öncesi ortam kimliği, mevcut dosya ve yedek; dar kapsamlı kabul, geri alma mümkün olmalı.
- Henüz ödeme sistemi kurma, bildirimleri gereksiz etkinleştirme veya eski canlı işletmeleri topluca içeri alma. Tasarım geliştirmesi ile içerik aktarımını ayrı tut.

## 2. R15.15 — form, kategori, harita, düzenleme

**Durum:** Kurulum çıktıları ve örnek TR kayıt testi mevcut. 266 türün her biri ile tüm illerde uçtan uca test yapılmadı.

- R15.15-D: Türkiye başlangıç merkezi (39,35; zoom 6) ve TR/EN düzenleme rotaları bağlandı. 17.49 terminalinde PHP kontrolü ve `R15.15-D KURULDU` çıktı. TR ekleme sayfası #62346, EN #2780. Bunlar Preview kimlikleri; canlıda sabit eşleşme varsayılmamalı.
- R15.15-E: düzenlemede kayıtlı ana kategori, işletme türü, il ve ilçe seçiminin geri gösterimi. Düzce restoran örneğinde kayıtlı alanlar doğru göründü. Katalogla eşleşmeyen eski kayıtlar zorla değiştirilmemeli.
- E3: boşluklar azaltıldı, bölüm ikonları bordo, tamamlama paneli krem, önizleme düğmesi Türkçe. Türkiye dışı/varsayılan merkez koordinatını kaydetmeyi önlemeye yönelik kontrol eklendi. Bu sınır kontrolü gerçek adres doğrulaması değildir.
- E5–E11: test kaydındaki eski Amerika koordinatları temizlendi. Directorist/OpenStreetMap kullanıldı; ücretli Google Maps veya ikinci harita motoru eklenmedi. Enter nedeniyle istemeden form gönderimi önlendi; E7 tek başına adres aramasını güncellemiyordu, E10 ve E11 ile arama düğmesi ve il/ilçe kapsamı bağlandı. Kullanıcı tıklaması/Enter ile sınırlı arama, Türkiye sonuçları, mahalle seçimi, görsel harita yakınlaşması doğrulandı. Her tuş vuruşunda sorgu yok. Sokak düzeyindeki ideal zoom ayrıca kontrol edilebilir.
- E12: 18.17 terminalinde gerçek test kaydının `pending` durumu, sahipliğinin korunması, Düzce/Merkez/Restoran kategorisi ve kaydedilmiş adres/koordinat alanları görüldü. Yeni kayıt ve düzenleme akışını tüm türlerde test edildi sayma.

İlgili dosyalar (sohbette görülen; güncel hash ayrıca alınmalı):
- `wp-content/mu-plugins/hmt-business-edit-route-r15.php`
- `wp-content/mu-plugins/hmt-business-form-r15.php`
- `wp-content/mu-plugins/hmt-business-form-r15-validation.php`
- `wp-content/mu-plugins/hmt-business-form-polish-r15.php`
- `wp-content/mu-plugins/hmt-business-map-r15.php`
- `wp-content/plugins/hmt-central-registry/data/business-form-data.json`

## 3. R16 — işletme profili ve ortak tasarım

- R16.5: Directorist desteklenen şablon filtresiyle profil düzeni ve kişisel üyelik bilgisi/author görünümünü kaldırmaya yönelik katman. PHP lint başarılı. Görünür kişisel hesap bölümü kaldırıldı; HTML kaynak/REST üzerinden hiçbir kişisel hesap verisi sızmadığı ayrıca sınanmalı.
- R16.7: profil harita yakınlaştırması ile form başlangıç haritası ayrıldı; profil başlıkları ve düğme düzeni. PHP lint başarılı.
- R16.10–11: fotoğrafsız profilde büyük boş görsel alanı küçültüldü; mevcut ortak header/footer, Tienne ve bordo-krem katman bağlandı. Üç PHP kontrolü başarılı; 18.24 terminalinde kurulum sonucu mevcut. Profil şablonu otomatik MU yüklemesinin dışında alt klasöre kondu.
- 21.46 görsel değerlendirme: ortak menü/footer, tema, küçük fotoğraf alanı, harita yakınlaşması ve boş iletişim kutusunun kaldırılması olumlu. R16.12 ile üst boşluk, başlık/etiket çevirileri, tekrar adres ve simgeler düzenlendi; 21.49 lint/kurulum çıktı. İşletmenin kendi iline dönüş, doğru TR/EN profil dil geçişi, yasal bağlantı ve gerçek ziyaretçi/mobil kabulü ayrı açık.
- İlgili: `wp-content/mu-plugins/hmt-business-profile-r16.php`, `wp-content/mu-plugins/hmt-profile-templates/single.php`, R16 boş şablon yardımcı dosyası (`hmt-r16-empty.php`; kesin güncel yerini salt okunur doğrula). Directorist orijinal eklentisi değiştirilmeden ortak katman tercih edilir.

## 4. R17 — İngilizce form sorunu

- Gerçek kök farkı 21.51 terminalinde: TR sayfa #62346 `[directorist_add_listing]`; EN #2780 Gutenberg add-listing bloğuydu. Oturum açıkken EN düzenleme giriş sayfasına atıyordu.
- R17.5 ile EN de aynı shortcode motoruna bağlandı; TR içerik korundu, sayfa gövdesi yedeklendi. Terminal `TR FORM KORUNDU / EN ORTAK FORM MOTORU OK / R17.5 TAMAM`.
- 21.53 GPT tarayıcı/görsel raporu: yönetici oturumunda EN düzenleme açıldı; kategori, il, ilçe ve adres doğru. Normal işletme sahibi oturumu ayrıca doğrulanmalı; yetki veya giriş kontrolünü kaldırmadan çözüm.
- Form rotaları: `/listeleme-ekle/` ve `/en/add-listing/`; test sırasında `/edit/{listing_id}/`. Canlıda Polylang ve Directorist sayfa eşleşmeleri dinamik doğrulanmalı.

## 5. R18 — merkezî 266 tür, ayrıntılı veri ve form

- R18.1 terminali: `business-form-data.json` 13 kategori grubu, 81 il. R18.3: 266 işletme türü; 14 ortak alan; ilk hazırlanan kataloğun hash'i terminalde `9e90ba1709af82ecd22e771c03695fae611ee01f26b6198c27e89308f7206d95` (yalnız R18.3 adayına ait, son kurulmuş JSON için geçerli değildir).
- R18.5 GPT raporu: 114 tür özel kuralı, 152 tür ortak kategori kuralları; TR/EN. Elektrikli araç şarj istasyonu için önceki kuraldaki alanlar birleştirilerek R18.7 V3 oluşturuldu. 21.58 terminalinde `DETAIL CATALOG V3 OK / R18.7 FORM PREVIEW READY`, PHP lint başarılı; ilk aşamada alanlar bilinçli olarak pasifti. Sonraki aşamada kayıt aktive edildi.
- Ortak alanlar: işletme adı, açıklamalar TR/EN, logo/kapak/galeri, işletme iletişimi ve web, WhatsApp, sosyal medya, çalışma gün/saatleri, konum/yol tarifi, ödeme yöntemleri, otopark, erişilebilirlik ve hizmetler. Kategoriye göre menü/fiyat/rezervasyon, konaklama oda ve tesis imkânları, alışveriş ürün/marka/teslimat, sağlık randevu/uzmanlık (mevzuat ve doğruluk şartı), ulaşım güzergâh/araç/hizmet, spor/eğitim/etkinlik/ekonomi/turistik işletme alanları. Gereksiz tür alanı gösterilmez.
- R18.8–10 GPT sonuçları (22.19–22.34): her gün için Açık/Kapalı/24 saat/Belirtilmedi ve açılış/kapanış seçimleri; veritabanına kayıt ve profilde gösterim, EN formda kayıtlı saatlerin korunması raporlandı. Yönetici ile test edildi. Kullanıcı masaüstü kompakt kitap/form düzenini 22.28'de kabul etti; yaklaşık %39 daha kısa olduğu GPT'nin ölçüm raporu. TR ve EN restoran örneğinde 25/25 ayrıntılı alan, 7/7 gün, eksik alan 0/0; İngilizce başlıklar ve dil değişimi düzeltildi. Çoklu tür ve normal hesap kayıt doğrulaması, mobil görsel kabul hâlâ açık.
- İlgili: `wp-content/plugins/hmt-central-registry/data/business-details.json`, `wp-content/mu-plugins/hmt-business-details-r18.php`; R18.8 sonrası eklenen/değişen dosyaların kesin tam listesi ve son hash'leri henüz kaynak sunucudan alınmadı.

## 6. R19 — işletme fotoğrafı/galeri

22.47 GPT raporu:
- Tek fotoğraf yalnız profil üstünde, altta tekrar yok.
- Birden fazla fotoğraf üst kısımda kaydırılabilir galeri.
- Fotoğraf yoksa boş galeri gösterilmez; iki dil aynı sistem.
- Tek fotoğraflı mevcut profil örneği test edilmiş; çok fotoğraflı galeri kaydırması test edilememiş. Logo/kapak güncelleme, çok fotoğraf upload/izin ve ziyaretçi TR/EN son kabul ayrı kalır.

## 7. R20 — işletme sahiplenme ve yönetici onayı

23.01 GPT raporu: tek paket kurulum ve test sonucunda TR/EN sahiplenme başvurusu, yönetici onay/ret sistemi hazır; onaylanan kaydın sahibe bağlanması, başka işletmenin düzenlenememesi, sahibin değişikliğinin onaya alınması, sahipliği geri alma test edilmiş. Geçici test kayıtları temizlendiği, gerçek işletme sahiplerinin değiştirilmediği bildirildi. Mevcut davranış: işletme sahibi güncellerse onaylanana kadar işletme yayımdan kalkar. Bu davranışı belgelemek, yayından kaldırma/onay akışını kontrol etmek gerekir; kullanıcı onayı olmadan değiştirme.

Yönetim ekranı yolu: `/wp-admin/edit.php?post_type=at_biz_dir&page=hmt-ownership-claims`. İşletme sahibi normal yetki ve anonim ziyaretçi ayrımını R21'de doğrula; e-posta/pending/republish süreci, gerçek veriyle değil kontrollü testle. R20 kaynak dosyalarının tam adları, içerikleri ve kesin hash'leri görünür sohbetten alınamadı; sahte tam yedek üretme.

## 8. R22 — seçici içerik aktarımı (son durum 23.25)

Kullanıcı 23.07'de aktarımların bitmediğini belirtti; öncelik canlıya geçiş değil, kalan onaylı kaynakları taşımaktır. GPT'nin son R22 özeti ve kayıtlı devam bilgisi:
- Staging–Preview salt okunur karşılaştırmada 707 işletme aynı ID ile mevcut, bağlı 46 mevcut fotoğraf korunmuş. 6.264 eski sayfa ve 934 medya kaydı eksik olarak raporlanmış; bunlar aktarılacak kesin sayı değildir ve topluca taşınmayacaktır. Yalnız kullanılacak onaylı güncel içerik ve bağımlılık seçilir.
- Zonguldak Tatil Planlayıcı ve ulaşım modülleri seçilerek aktarıldı. Zonguldak tatil JSON alan/rota Ereğli anahtarı `karadeniz-eregli` olarak düzeltildi; 30 rota ve Türkçe dört günlük gerçek plan üretimi raporlandı. EN Holiday Planner açıldı; plan üretimi test edilmedi.
- Ulaşım modülü Preview merkezî Registry ve `hmt_konu=transport` kapsamına bağlandı; PHP lint geçtiği bildirildi. Düzce ulaşım özgün rehberi açıldı; eski staging bağlantı sayısı 0, iki görsel kırık/eksik.
- Sunucu yedekleri bildirildi. Bu yedeklerin tam ve yeniden yüklenebilir dosya+veritabanı çifti olduğu doğrulanmadı. 20 Aralık tam hesap arşivi sonraki Preview çalışmalarını içermez. Canlıya geçiş öncesi değişiklikler sonrası güncel eşleşen Preview dosya ve veritabanı yedeği ayrı korunmalıdır.
- Canlıya dokunulmadığı bildirilmiştir. R21 ve canlı geçiş kabulü yapılmış değildir.

## 9. Kaldığımız yer / kesin sonraki sıra

1. Düzce ulaşım iki kırık görsel: güncel sayfadaki tam dosya yollarını oku, staging'de yalnız aynı onaylı varlığın varlığını ve SHA-256'sını doğrula, Preview'e yedekli kopyala; iki gerçek görseli test et. Eski tüm medya klasörünü taşıma.
2. Zonguldak EN Tatil Planlayıcı'da gerçek plan üretimi; ilgili diğer il/konu aktarım farklarını yalnız gereken kapsamda kontrol et. Mevcut 30 rota ve başarılı TR planı gereksiz yeniden kurma.
3. Kalan 15 konu özgün şablon/veri, gerekli fotoğraflar, üst/alt işletme bannerı, belediye bağlantıları, merkezî arama/asistan, affiliate, Tatil Planlayıcı, dört pilot il işletme eşleşmeleri ve alt sayfa ayrımını güncel staging ile karşılaştır. Her eksikliği kaynakta eksik/aktarım eksik/bağlantı hatası olarak ayır; 707 kaydı tekrar içeri alma. Zonguldak/Bartın/Bolu/Düzce onaylı kayıtları koru. Hastaneler ve diğer çalışır sistemler kapsam dışı korumalarını kaldırma.
4. R21 kabul: normal işletme hesabı ve başka işletmeye erişim engeli, misafir TR/EN, 25 ortak restoran alanı/7 günün kayıt ve görünümü, örnek farklı türler, gerçek çok fotoğraf galerisi, boş alanlar, logo/kapak, güncelleme onay/ret/geri alma, mobil taşma, kişisel hesap verisinin kaynakta sızmaması, doğru hedefler. Sadece etkilenen işlevleri doğrula.
5. 162 il ana sayfasını dar, ardışık ve salt okunur merkezî denetimle tamamla: şehir/dil veri izolasyonu, Polylang karşılıklı bağlantı, TR/EN URL, canonical/hreflang (tr/en/x-default planı), menü/footer, 15 konu kartı, ilçeler, videolar/kapak/medya/motif ve banner. Eksik sayfalar eski tasarıma dönmez; onaylı geçici içerik durumu gösterilir.
6. Canlı uyumluluğu: tüm etkin HMT bağımlılıklarında staging/Preview/hmt-test sabit host, DB isimleri, sayfa ID'leri, blog_public ve güvenlik kapıları; erişim izni ile Google indeksleme ayrılır. Canlı eşleşmeleri doğrula, test ortamı korumasını kaldırma. Eski Google URL envanterini mevcut rapordan kullan; doğru konu/işletme/dil için tek adımlı 301 veya aynı URL, yanlış hedef yok.
7. Her aşamayı GitHub'a güncel gerçek kurulu kod/hash ve uygulanabilir geri alma kanıtı ile ekle (gizli veri, tam DB, hesap yedeği, parola/API anahtarı hariç). Bu doküman yalnız devam kaydıdır; final kaynaklar alınmadan “tam kod yedeklendi” deme. Canlıya geçiş ancak kullanıcı onayı ve geri dönüş planıyla.

**Yeni oturum komutu:** “HMT Preview R22'den devam et. Bu devir ile önceki kurumsal devir esas. İlk iş Düzce Ulaşım'daki iki eksik fotoğraf; ardından EN plan üretimi ve seçici aktarım. Tamamlananları tekrar kurma. Canlıya dokunma.”

## 10. Kanıt sınırı

Doğrudan sohbet içinde görülen terminal başarıları: R15.15-D/E3/E7/E11/E12, R16.5/7/11/12, R17.5, R18.3/7. R18.8–10, R19, R20, R22 son çalışmaları GPT'nin görünür sonuç bildirimleri ve kullanıcının onaylarından derlendi; bu devir sırasında sunucuya giriş, yeni test veya kurulum yapılmadı. Son çalışan kaynakların salt okunur dosya envanteri ve hash'leri sonraki aşamada alınacak. Kimlik bilgileri, kişisel test adresleri, parola ve ham terminal logları bu dosyaya dahil edilmedi.
