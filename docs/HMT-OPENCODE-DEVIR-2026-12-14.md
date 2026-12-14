# Hello My Türkiye — OpenCode teknik devir raporu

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
