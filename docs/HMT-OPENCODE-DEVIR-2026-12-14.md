# Hello My Türkiye — OpenCode teknik devir raporu

**OpenCode için güncel başlangıç kaynağı (20:59 sonrası): [handoff/hmt-home80-staging-20261214 · 6af68f6](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/6af68f63666b1e4b08fa0cde2cd6a0c03a18192a).** Son birleşik staging paketindeki 12 il ana sayfası dosyası SHA-256 manifesti ve kurulum çıktısıyla, ardından GitHub dosya kimlikleriyle doğrulandı; 3532af5’e göre 11 dosya farklı, biri aynı. Bu yalnız il ana sayfası çalışmalarının kaynak tabanıdır, bütün staging’in birebir kopyası değildir. Staging’in 80 il seçimi WordPress ayarıdır; bu commit onu değiştirmez. Başlanmış OpenCode çalışmalarını silme, karşılaştırıp bu kaynak üzerine taşı.

Durum: **14 Aralık 2026, 20:30 Türkiye saati. Yalnız staging.** Bu rapor bir kurulum paketi değildir. Canlıda işlem ve sayfa silme yapılmadı. Kredi tasarrufu: mevcut kanıtı kullan, geçmişte geçen testleri sebepsiz tekrarlama; önce ölç, sonra tek merkezi düzeltme hazırla.

## 1. İstenen sonuç

Zonguldak hariç **80 ilin mevcut TR/EN il ana sayfaları**, ayrı ayrı kodlanmadan, **tek ortak il ana sayfası şablonuna ve mevcut HMT Tasarım Merkezi’ne** bağlanacak. Düzce görünüm ve bölüm sırası referansıdır; Düzce sayfa kimliği, metni, görseli veya işletmesi diğer illere kopyalanmayacak. İl ve dil bazında metin, fotoğraf, video, rotalar ve SEO ayrı düzenlenebilecek. Bir ilde veri eksik diye eski görünüm geri gelmeyecek; ziyaretçiye sahte içerik gösterilmeyecek.

Ortak sayfada: mevcut TR/EN üst menü; şehrin kapağı ve kapak metninin arkasında %18 bordo; mevcut motifler ve Tienne; üst ve alt üçlü işletme vitrinleri **yalnız birer kez**; o ile ait başlık, fotoğraf ve açıklamalı **en az yedi ana anlatım bölümü** (üst sınır yok; panelde en az yedi düzenlenebilir yuva, boş taslak ziyaretçiye çıkmaz; fiilî içerik eksikleri ayrıca raporlanır); il tanıtım videosu alanı; masaüstünde yan yana üç kompakt rota kartı, mobilde alt alta; doğru Türkçe yer adı ekleri; açılır ilçe kartları; motifli işletme daveti (ücretsiz ekle ve mevcut kaydı sahiplen); 15 bordo rehber kartı ve son ortak footer. Rehber kartları yedi anlatım bölümünden ayrıdır.

Kapsam dışı: Zonguldak’ın mevcut ana sayfası ve yönetimi, Şehirler dizini, Alışveriş (Bolu’nun son stilleri dahil), diğer konu sayfalarının şablonları, Tatil Planlayıcı, Directorist kayıtları ve ortaklık bağlantıları. İl ana sayfalarındaki rehber kartlarının **mevcut** alt sayfalara bağlanması kapsamda; yeni alt sayfa üretmek kapsamda değil. Mevcut sayfa kimliklerini, URL’leri, işletmeleri, medyayı, SEO’yu ve içerik kayıtlarını koru. Eski tasarımın bu kapsamdaki ana sayfalarda görünmesini engelle; eski sistemi genelden kapatma veya kaynak kayıtları silme.

## 2. Neler yapıldı? Gerçek staging sırası

Başlangıç kaynak referansı: [3532af5](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/3532af5b2d6eebe96a7e8f9efd728a6fceeb94a1). Bu commit tek başına kurulu sürümü temsil etmez. Aşağıdaki paketleri ben hazırladım, kullanıcı test sunucusunda çalıştırdı; sonra veritabanını salt okunur inceledim ve örnek ziyaretçi sayfalarını kontrol ettim. Yeni işe temiz 3532af5 dosyalarını staging’in üzerine kopyalayarak başlama.

| Staging paketi | Doğrulanan işlem | Sunucudaki geri dönüş yedeği |
|---|---|---|
| HMT-80-Il-Staging.py | 19:44, ortak il görünümü, yedi düzenlenebilir yuva ve tek toplu seçim. Zonguldak kapsam dışında. 19:53’te panel 80 TR/EN il çiftinin seçildiğini bildirdi. | /home/hellomyt/hmt-home80-backup-p0assbw4 |
| HMT-80-Il-Icerik-Koprusu.py | 20:15, doğrulanmış aynı il+dil ana sayfasındaki eski içeriği ortak şablona okuyan köprü. İki eski HTML düzenindeki başlık, metin, ilçe ve görsel bilgisi; gömülü eski kod çalıştırılmadan okunuyor. Bağlantı çözümünde doğrulanmış karşılıklı Polylang karşılığına sınır kondu. | /home/hellomyt/hmt-home80-backup-sucon2tu |
| HMT-80-Il-Veri-Kapsami.py | 20:24, yalnız home-fields.php ve profile-preview.php değişti. hmt-duzce-main biçimi ve ek eski kart biçimi tanındı; kısmi ilçe kartı listesinin şehrin toplam ilçe sayısı gibi sunulması engellendi. | /home/hellomyt/hmt-home80-backup-7fpybwda |

Paket SHA-256 sırasıyla:
- HMT-80-Il-Staging.py: `03cf57ec9e6a8fd56014fb5e68ae5a3ac05968705653454760fc367943131cd9`
- HMT-80-Il-Icerik-Koprusu.py: `782138dd26bc2b4dd60a9e701daa8649cbe08232f43c2650fab2e3cfd8a23bc5`
- HMT-80-Il-Veri-Kapsami.py: `ddc78c71a2ae6d676ca4a9cb1c1eb842e03e35f5b059bf3edb42ff298ed8aea7`

PHP sözdizimi ve kontrollü örnek testleri geçti: şehir/dil izolasyonu, yanlış şehrin reddi, metin/görsel yuvası ilişkisi, halka açık boş kart çıkmaması, eski shortcode çalıştırılmaması ve geri dönüş. Bu testler gerçek ziyaretçi kabulü değildir. İçerik köprüsü WordPress sayfalarına veya veritabanına toplu veri yazmadı; eski kayıtları öncelik kurallarıyla **okuyor**. Yönetim panelindeki kayıtlı düzenlemeler korunuyor.

Tasarım Merkezi: [İl ana sayfası sekmesi](https://staging.hellomyturkiye.com/wp-admin/admin.php?page=hmt-central-content&topic=home&tab=design&city=duzce). Kullanılmış işlem “İl ana sayfaları · toplu geçiş / Doğrulanmış illeri topluca geçir”. **“Kontrollü şehir katılımı (81 il · shared_guide)” başka bir ayardır; kullanma.** 80 il zaten seçildi, yeniden düğmeye basmak içerik sorununu çözmez.

## 3. Kördüğüm nerede?

Birbirinden bağımsız dört sorun aynı anda “Düzce tasarımı gelmedi” gibi görünüyor:

1. **Şablon ile içerik farklı işler.** Ortak şablon seçilmiş olsa da Registry’de her il için doldurulmuş yerel profil yok. Eski veri WordPress içeriği, gömülü HTML/CSS, statik kartlar, script içindeki veri veya sayfa oluşturucu alanlarında farklı biçimlerde durabiliyor. Yeni şablon bunların bir kısmını okuyabiliyor. Örneğin Antalya ve İzmir’in eski kayıtları var, son okuyucu iki dilde de alamadı. Bolu EN kökünde salt eski shortcode görülmesi, gerçek EN içeriğinin başka bir yerde bulunmadığını kanıtlamaz. Türkçe metni sessizce EN diye gösterme.
2. **15 rehber kartı ile çalışan bağlantı aynı şey değil.** Bursa TR #2168 ve EN #2348’de ortak görünüm ve eski anlatımlar geri geldi, ancak yalnız 2/15 kartın hedefi doğrulandı. Eski Bursa TR köküne doğrudan bağlı ve yayında bulunan iki sayfa #3302 Ekonomi ve #3306 Spor. Eski menüde bazı hedefler yalnız sayfa içi çapa veya boş bağlantıydı. EN’de numara ekli çok sayıda gerçek sayfa var; numara eki veya tarih, doğru sayfa ya da silinecek kopya kanıtı değil.
3. **Vitrin kutusu ile gerçek yerel işletme ayrı.** Bursa ve Bolu’da üst ve alt vitrin kutuları var; incelenen örnekler yer tutucu gösteriyor. Yerel Directorist eşlemesi veya vitrin ataması neden boş, henüz kanıtlanmadı. Başka il işletmesi getirme; ücretli sponsor alanına otomatik işletme atayıp sponsor gibi gösterme. Düzce’de gerçek işletme görünen vitrin var.
4. **Motif ve fotoğraf sunumu ayrı.** Önceki staging denemelerinde bazı gerçekten mevcut dosyalar erişim izni yüzünden 403/404 dönüyordu. Bir HTML görsel etiketi, başarılı görsel yüklemesi demek değil. Dosya var mı, doğru URL mi, HTTP 200 ve doğru tür mü, tarayıcıda gerçekten açılıyor mu ayrı ölç. Genel chmod, yeni motif çizme veya bakım sırasında her şeyi önbellekten silme yok.

### Ölçümler ve kapsam

- Panel: **80 il / 160 TR–EN kök seçildi**, Zonguldak hariç. Önceki salt okunur WordPress envanteri **27 ilde olası eski veri kaynağı** tespit etti; bu elle açılan il sayısı değil.
- Son dosya ön kontrolündeki 160 dil satırı: 4 merkezî içerik, 11 tanınan eski veri (kapak, en az 7 fotoğraf kaydı, ilçe verisi), 27 kısmi, 118 bu yöntemle bulunamayan veya farklı biçimli. Bunlar **dil sayfası** sayılarıdır; son 118’e “içerik yok” denemez.
- Gerçek ziyaretçi örnekleri: **Bolu TR** 9 anlatım/9 görsel etiketi, 8 ilçe kartı, 12/15 aktif rehber bağlantısı; **Bolu EN** yerel kapak/anlatım/ilçe görünmedi, 2/15 bağlantı; **Bursa TR/EN** 23 anlatım/17 görsel etiketi ve 12 ilçe kartı, iki dilde 2/15 aktif bağlantı; **Nevşehir TR** 23 anlatım/17 görsel etiketi, 8 ilçe kartı, 4/15 aktif bağlantı. Bursa’daki 12 kart ilin toplam ilçe sayısı değildir. Düzce TR/EN’de 8 anlatım, 7 fotoğraf alanında gerçek görsel kaydı, 3 rota ve iki vitrin gözlendi; Bartın TR/EN’de 7 anlatım, 5 fotoğraf, iki vitrin var; kültür/iklim fotoğrafı, yerel video ve üçüncü rota eksik raporlandı. Zonguldak koruma örneği geçti. Tüm medya dosyaları ve 160 ziyaretçi sayfası tek tek doğrulanmış değildir.

### Elle açılan asıl liste: 32 farklı il

Kullanıcı 33 isim yazmış; Eskişehir iki kez geçiyor. Bu [kullanıcının özgün listesi](https://chatgpt.com/c/6afb438d-f31c-83eb-97fb-4dd2e251b61b?messageId=3d93b74b-6b80-4977-a746-85ff78b5044f). Bazılarının o tarihte taslak olabileceğini belirtti. Sayfa ID’si, eski içerik doluluğunu veya yayın durumunu tek başına kanıtlamaz.

| Son staging okuması | İller |
|---|---|
| İki dilde de ana içerik bulundu; tam kabul değil (7) | Bartın, Burdur, Bursa, Düzce, Konya, Muğla, Nevşehir |
| TR tanındı, EN alınamadı (1) | Bolu |
| İki dilde kısmi (8) | Aydın, Denizli, Edirne, Isparta, İstanbul, Kastamonu, Kırklareli, Kocaeli |
| Yalnız TR kısmi (10) | Balıkesir, Bilecik, Çanakkale, Çankırı, Karabük, Kütahya, Manisa, Sakarya, Tekirdağ, Yalova |
| Yalnız EN kısmi (1) | Sinop; eski TR sayfası mevcut ama bu okuyucu alamadı |
| Bu okuyucu iki dilde de tanımadı (4) | Ankara, Antalya, Eskişehir, İzmir |
| Hariç, mevcut sistemi korundu (1) | Zonguldak |

## 4. OpenCode: devam planı

1. **Doğru çalışma tabanını al.** Bu GitHub dalı yalnız rapor içindir. Staging kökü `/home/hellomyt/public_html/hmt-test` ve noindex korunacak. Özellikle `hmt-zonguldak-home-refine/includes/home-fields.php`, `includes/profile-preview.php`, ana eklenti dosyası, `hmt-central-registry/includes/class-hmt-guide-navigation.php`, Registry, Tasarım Merkezi, home renderer ve `hmt-central-banner/hmt-central-banner.php` için son kurulu kaynak hash’leri ile kod adayını eşleştir. Kurulu farklılıkları GitHub’da yok diye overwrite etme. Erişim yoksa yalnız gereken dosyaların güvenli salt okunur kopyasını iste; erişmediğin kaynağı doğrulanmış sayma.
2. **Tek karşılaştırma tablosu çıkar, tek tek kullanıcıya test yaptırma.** 160 ana sayfa için il/dil, mevcut URL ve ID, doğrulanmış çeviri çifti, seçilen şablon, bulunan/eski içerik kaynağı, kapak/anlatım/ilçe/rota/video, 15 kartın aktif hedef sayısı, üst/alt vitrin ve gerçek yerel kart sayısı ayrı sütun olsun. Öncelik elle girilmiş 31 il; çözümün kapsamı 80 il. Tarayıcı ve sunucu yükü için küçük gruplar halinde ilerle.
3. **Veriyi kaynağından ortak modele al.** Antalya, İzmir ve Sinop TR’den eski biçimlerin kanıtını çıkar; Bolu EN’de gerçek İngilizce kaynağın nerede olduğunu kontrol et. Ankara ve Eskişehir’de saklı içerik, taslak veya gerçekten eksik ayrımını yap. Tasarım Merkezi’nde kaydedilmiş alanlar öncelikli. Eski kayıttan yalnız doğrulanmış il ve dile ait gerekli alanları al; eski HTML/CSS/JS’yi ziyaretçiye döndürme veya çalıştırma. Dosya yollarını/görsel sahipliğini/atfı koru, veri uydurma. Şehir başına ayrı PHP/CSS yerine ortak biçim okuyucusu kullan ve eksikleri alan bazında raporla.
4. **Rehber bağlantılarını ve vitrinleri ayrı düzelt.** Registry, doğrulanmış WordPress kökü, Polylang bağı ve gerçek konu yollarıyla kanonik hedefi eşleştir. Başka şehre veya yanlış dile gitmektense hedefi “doğrulanmadı” bırak. Vitrinlerde her konumu bir kez üret; atama ve il eşleşmesini doğrula. Kayıtları veya sponsor kurallarını değiştirme. Yeni sayfa üretme.
5. **Sayfa temizliğini ayrı, geri alınabilir iş olarak ele al.** Gerçek TR/EN il köklerine ve işleyen alt sayfalara dokunma. Bir sayfayı fazlalık diye listelemek için hedef ID, il, dil, Polylang/parent, içerik farkı, mevcut bağlantı ve kanonik hedefi karşılaştır. Yalnız kanıtlanmış kopyaları ID bazlı listele; bu görevde silme. Daha sonra onaylı temizlik yapılırsa WordPress Çöp Kutusu ve yedekle geri dönüş; kalıcı silme ya da SQL DELETE yok.
6. **Kabulü doğru adlandır.** 160 doğrulanmış TR/EN kök, tek şablon, korunan mevcut veri, doğru 15 kart ve vitrin, mobil/masaüstü görünüm, gerekli motif/medyanın erişimi ve panelde il/dil ayrımı ayrı sonuçlar. Düzce, Bartın, Bolu, Bursa, Nevşehir, Antalya/İzmir ve Zonguldak koruma kontrolü karşılaştırma örnekleri olsun. Kaynağı olan ama alınamayan veriler düzelmeden “geçiş bitti” deme. Kaynağı gerçekten olmayan içerikleri ayrı teslim listesine yaz. Önce küçük ve geri alınabilir tek bir kod adayı, hash/baz, değişen dosyalar, kanıt, testler ve geri alma yöntemi. Canlıya dağıtım, otomatik yayın, noindex değişikliği ve toplu veri yazımı yok.

**Tek cümlelik teşhis:** Toplu düğme çalıştı; eksik olan, eski gerçek içeriğin ve doğru konu/işletme bağlantılarının ortak şablona eksiksiz aktarılması ve bunun gerçek ziyaretçi görünümünde doğrulanmasıdır.


## 5. OpenCode için uygulama haritası: il ağacı, blok sırası ve tek kaynak

Bu bölüm uygulanacak mevcut bileşenleri seçer. Sınıf veya dosya isminde “Zonguldak” ya da “Shopping” geçmesi tek başına o ilin/verinin kullanılacağı anlamına gelmez. Burada yalnız genel çağrıyı ve mevcut görünümü yeniden kullan; eski il verisini kopyalama. Aşağıdaki sıranın yerleşim otoritesi **kurulu Düzce referansı ve ortak ana sayfa katmanı**; eski hmt-sistem/snippet ve home.json içindeki eski ifadeler ayrı bir şablon üretmez.

### İl ağacı: menü ile WordPress fiziksel hiyerarşisi aynı olmak zorunda değil

- **Şehirler TR / Cities EN**: mevcut bağımsız dizinler (#1738/#1519). Menü ve dizin korunur; 15 il rehberi bu iki dizine eklenmez.
  - **Her ilde bir kanonik TR il ana sayfası + onun mevcut kanonik EN eşi:** Registry + WordPress + karşılıklı Polylang ile doğrula. Örneğin Düzce yalnız tasarım örneği, Bursa yalnız kanıt örneği. EN yolunu Türkçe slug çevirisinden tahmin etme. Yeni kök açma, çalışan URL’leri taşımaya veya page parent değiştirmeye çalışma. Zonguldak’ın çifti bu yayılımın dışında.
    - **15 ana rehber**, aşağıdaki sıra ve anahtarlarla; bunlar il ana sayfasından açılan ziyaretçi navigasyonudur:
      1. Gezilecek Yerler — `places`
      2. Tatil Planlayıcı — `holiday_planner`
      3. Etkinlik & Deneyimler — `events`
      4. Restoranlar — `restaurants`
      5. Konaklama — `accommodation`
      6. Deniz & Plajlar — `beaches`
      7. Ulaşım — `transport`
      8. Tarih & Kültür — `history`
      9. Alışveriş — `shopping`
      10. Eğitim — `education`
      11. Sağlık & Yaşam — `health`
      12. Ekonomi & OSB — `economy`
      13. Belediyecilik & Projeler — `municipality`
      14. Spor — `sports`
      15. Hakkında — `about`
    - **Alt rehberler varsa kendi konusu altında kalır.** Örneğin Sağlık & Yaşam içindeki eczane, özel klinik, diş, psikoloji, optik, işitme, medikal ve diğer mevcut sağlık bağlantıları, mevcut sağlık ağacından gelir. Hastaneler’in mevcut rotasını/konumunu koru; 16. ana kart ekleme. Bu görev 23 sayfa türünü yeniden yazmak değildir.
    - **İlçeleri Keşfet** ayrı açılır bileşendir; 15 kartın parçası değildir. Açılır kart açmak için yeni WordPress alt sayfası gerekmez. İlçenin doğrulanmış sayfası zaten varsa mevcut mühürlü yolu kullan; yoksa gerçek yol tarifi ve resmî kaynak dışında sahte bağlantı üretme.

### Yukarıdan aşağıya görünüm ve bileşen seçimi

`plugins/` altındaki yollar aşağıda kısaltılmıştır. **“Kullan” = yeni PHP/HTML/CSS kopyası yapma, mevcut çağrıyı kullan veya yalnız ortak ana sayfaya doğru biçimde bağla.**

| Sıra | Görünecek alan | Kullanılacak kesin kaynak ve karar |
|---|---|---|
| 1 | Ortak üst menü, logo, TR/EN | `hmt-central-core/modules/integrated-pilot/includes/motion-city.php` → `HMT_IP_Motion_City::header()`. Mevcut menü ve doğru eş sayfa. Genel WordPress/ulusal ana sayfa veya Alışveriş menüsünü bunun üstüne tekrar basma. |
| 2 | Şehrin kapak fotoğrafı, slogan, tek H1, giriş metni ve düğmeler | Aynı Motion City kapağı, `hmt-zonguldak-home-refine/hmt-zonguldak-home-refine.php` → `hmth_config()` ve `hmth_hero()`. Görsel/Metin alanları ile doğrulanmış aynı il+dil profili. Hafif bordo %18 yalnız kapak **yazı kutusunda**, fotoğrafın tamamına değil. “Şehri keşfet” hedefi `#hmtip-profile`; “İşletme Girişi” mevcut dil bazlı giriş çözümünden (`hmth_login_url()`). Bu düğme aşağıdaki “Mevcut kaydını sahiplen” ile aynı iş değildir. |
| 3 | Şehri tanıyın, en az 7 fotoğraf+başlık+açıklama alanı, şehrin videosu | `hmt-zonguldak-home-refine/includes/profile-preview.php` → `hmth_profile_shared()`, `hmth_shared_story_specs()`, `hmth_shared_profile_video()`. Veri: `includes/home-fields.php` → `hmth_local_profile()` ve mevcut `home` Metinler/Görseller ayarları; ardından doğrulanmış yerel Registry verisi, sonra doğrulanmış eski aynı il+dil kaydı. Görsel ve metin aynı bölüm kimliğine bağlanmalı. Sabit konu adları yok, üst sınır yok, panel boş alanı düzenleyebilir; dolu başlık/metin/fotoğraf sayısı ziyaretçide ayrıca ölçülür. Video doğrulanmış ve o ile ait değilse sahte video gösterme. |
| 4 | İlk üçlü işletme vitrini, girişte değil profil/video sonrasında | `hmt-central-banner/hmt-central-banner.php` → `HMT_Central_Banner::render($city, 'home', 'middle', $lang)` veya mevcut `inject_home_zones()` tarafından **zaten üretilen aynı** bölümü kullan. Ana sayfada kullanıcıya “üst” dediğimiz vitrin, kodda **middle**; `top` Alışveriş veya ulusal sayfa konumuyla karıştırılmayacak. Yerleşim çıpası `hmtip-home-showcase`; ortak görünümde eski fotoğraf galerisi yerinin yerine gelir. Tek çağrı sahibi seç: hem elle render hem eski otomatik enjeksiyon birlikte olmaz. |
| 5 | İlçeleri Keşfet: mevcut açılır düğmeler | `hmt-central-core/modules/integrated-pilot/includes/class-hmt-zonguldak-guide.php` → `HMT_IP_Zonguldak_Guide::districts($lang, $verifiedServices, $city, $province)` ve `#hmtip-district-guide`. **Düzce ana sayfasında görünen ortak açılır ilçe kartı** bu; Alışveriş kategori filtreleri, eski şehir butonları veya Zonguldak’ın sabit ilçeleri değil. Kaynak: aynı ilin `homepage.district_details` alanı, aynı ilin doğrulanmış `districts` verisi ve Tasarım Merkezi ilçe açıklamaları. Kısmi listeyi gerçek toplam ilçe sayısı diye yazma. Her kart doğru adı ve kendi doğrulanmış yol tarifi/resmî kaynağını kullanır. TR/EN iki metin ayrıdır; panel notu başka ile geçmez. |
| 6 | Hafta sonu rotaları | Aynı rehber sınıfının `routes()` bölümü, `#hmtip-routes`, veri `homepage.routes` ve Tasarım Merkezi’nin ilgili alanları. Düzce örneğindeki gibi üç kompakt kart masaüstünde yan yana, mobilde alt alta; gerçek yerel rota yoksa uydurma. “Düzce’a / Düzce’da” değil, örneğin “Hafta sonunu Düzce’ye ayırın” ve “Düzce’de işletmeniz mi var?”; Türkçe ekler mevcut yardımcılarla ele alınır. |
| 7 | İşletme kayıt daveti; ardından mevcut seyahat teklifleri | **İşletme daveti tasarım referansı Bartın Restoranlar, yeniden kullanılan mevcut bileşen** `hmt-design-center/includes/shopping-editorial.php` → `hmt_dc_shop_invitation($cityName, $lang, $invite)`, görünüm `restaurant-ornaments.css`. Home’dan verilen metin il ana sayfasına özgü (otel, restoran, tur ve yerel hizmet); Restoranlar/Alışveriş metnini kopyalama. İki düğme: “İşletmeni ücretsiz ekle” → mevcut Directorist ekleme sayfası; “Mevcut kaydını sahiplen” → mevcut sahiplenme sayfası. EN hedefinin karşılıklı Polylang bağını ve dilini doğrula: mevcut fonksiyon doğrulanmış EN bulunmazsa TR hedefi bırakabiliyor, bunu “EN geçti” diye yazma; yeni URL uydurma. Mevcut Bilet.com/GetYourGuide alanı `HMT_IP_Motion_City::editorial_and_ad_slots()` / `city_affiliate_offers()`; yayın kodları ve ilişki etiketleri değişmez. Bu alan üçüncü işletme vitrini değildir. |
| 8 | Varsa yerel SSS | `hmth_faq()` ve Tasarım Merkezi/Registry’deki aynı il+dil soru-cevapları. Dolu ve doğrulanmış olanı kullan; sabit şehir bilgisi kopyalama. |
| 9 | İkinci üçlü işletme vitrini | Aynı Merkezî Banner modülü, `HMT_Central_Banner::render($city, 'home', 'bottom', $lang)` veya onun mevcut enjeksiyonundan gelen bölüm. Ortak ana sayfa katmanı bu vitrini **15 rehberden önceye** alır; düşük seviyedeki banner yerleştirme yardımcısının varsayılan sırası bunu geçersiz kılmasın. Her iki vitrinde veri kaynağı merkezî `il + home + middle/bottom` slot grubu ve o ile doğrulanmış Directorist kaydı. Boyut, kart adedi, sponsor uygunluğu ve tarihleri korunur. Gerçek atama yoksa yer tutucu açıkça belirtilir. |
| 10 | “Keşfetmeye Devam Et” ve 15 bordo, motifli rehber kartı | `hmt-central-registry/includes/class-hmt-guide-navigation.php` → `HMT_Registry_Guide_Navigation`, ana sayfa yuvası `#hmtip-topics`, çıktı `.hmt-guide15`. **Sıra, motif ve kısa açıklama** `hmt-central-registry/data/guide-navigation.json` → `main`; **dil başlığı** dosyadaki etiket veya Registry konu kataloğu; **hedef** doğrulanmış fiziksel aynı il+dil sayfası (mevcut sayfa eşlemesi ve karşılıklı Polylang) veya doğrulanmış mevcut dinamik konu rotası. Eski 21 kart, elle 15 HTML kart, boş `href="#"`, şehir köküne sessiz dönüş veya sahte EN URL yok. Dinamik/ fiziksel hedefi URL biçiminden değil, ziyaretçiye gelen konu ve dil çıktısından doğrula. Hazır değilse mevcut erişilebilir “Rehber hazırlanıyor” kartı ve ayrı eksik listesi. |
| 11 | Son ortak footer | `motion-city.php` → `HMT_IP_Motion_City::footer()` + mevcut `hmt-footer-bridge/hmt-footer-bridge.php` kapsamı. Bir kez: dil seçimi, Yasal Bilgiler, Hızlı Erişim (Hakkımızda/İletişim dahil), Türkiye’de ara, İşletmeler İçin ve “81 İL. SINIRSIZ KEŞİF.” Adana örneğindeki kısa varyantı kopyalama; TR/EN linkleri baştan doğrula. |

### Tasarım ve veri için kesin yetki dağılımı

- **Yerleşim ve görünüm:** mevcut `hmth_home_transform()`, `.hmth-common-home`, `hmth-home-preview.css` ve bileşenlerin mevcut sürümlü motifleri. HMT Tasarım Merkezi’nde `home` ortak tasarım ayarı; il başına CSS, şehir sayfa ID’siyle stil, eski inline CSS veya ikinci footer yok. `hmt-central-registry/data/contracts/home.json` sözleşmesini bu gerçek davranışla uyumlu tut. Örneğin davetin ikinci düğmesi için eski “giriş” ifadesi doğru değil; giriş kapakta, davette sahiplenme var.
- **Düzenleme:** Tasarım Merkezi `central-content-management.php` → mevcut **Tasarımlar/Görseller/Metinler/SEO** yüzeyi, `home-fields.php` kayıt ve doğrulama. Ortak görünüm başka, şehrin metni ve medyası başka. İl/dil bazlı kayıtlı değerler korunur. Geri dönüş verisi olarak eski kaynaklar salt okunur; yeni şehir başına panel veya eklenti açılmaz.
- **Kabul:** İki vitrini DOM’da `middle + bottom` ve **3+3 yuva** olarak say; gerçek işletme ile yer tutucuyu ayrı say. Bir H1, bir dil menüsü, bir ilçe bölümü, 15 ayrı rehber kartı, bir işletme daveti ve bir footer bekle. Eksik bağlantı/yanlış şehir, 403/404 varlığı ve boş içerik ayrı sonuç. Düzce’nin gerçek ziyaretçi düzeniyle karşılaştır ancak Düzce’ye özel ID/HTML kuralı yazma. Mevcut başarılı konu sayfaları ve Zonguldak değişmemeli.

Uygulama önceliği: Önce bu sahiplik haritasına karşı kurulu çıktıyı ölç; aynı bölümü iki farklı yerden üreten durumları ve doğrulanmamış veri yollarını ayır. Sonra yalnız eksik bağlantıları ortak girişte onar. “Benzer görünüyor” gerekçesiyle eski bileşene geri dönme.
