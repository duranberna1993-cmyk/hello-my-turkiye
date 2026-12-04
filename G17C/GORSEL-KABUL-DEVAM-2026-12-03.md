# G17C Zonguldak kullanıcı görsel kabulü ve devam noktası

Staging: https://staging.hellomyturkiye.com  
Dal: `dev/hmt-g17-zonguldak-referans`  
Bu turun kaynak başlangıcı: `f06e71993c35399ebaaa8f965333c6e8a85ad8e0`  
Uygulanan kaynakların son kaydı: `64af0d7ac56efd8e57957c1299465116e9f3a01e`

## Staging’e uygulanan ve Chrome’da kontrol edilen değişiklikler

- Etkinlikler TR/EN. Özgün üç bölüm, 5 + 5 + 2 içerikle İlçeleri Keşfet bölümünün hemen üstünde. Yerleşim mevcut PHP üreticisinden geliyor.
- Restoranlar EN. Onaylı TR sayfasının editoryal ve motif stilleri EN kapsamına alındı. 1280 px’de beş kapak metni, ilk beş editoryal başlık ve dokuz fotoğraf ölçüsü aynı. Paylaşılan PHP gövdesi ve mevcut kartlar kullanılıyor.
- Deniz ve Plajlar ile Ulaşım TR/EN. 1280 px’de ana kapak başlığı 128 px’den 64 px’ye indi. Açıklama 19 px. Alt bölüm seçicileri değişmedi.
- Tarih ve Kültür TR/EN. 1280 px’de kapak başlığı 64 px ve açıklama 23 px. Fotoğraf çerçeveleri içeriğinin yüksekliğini izliyor. Filyos Kalesi’nin CC BY-SA 4.0 atfı korundu. Son kaynak, fotoğraf yakınlaştırmasını da kaldırıyor.
- Eğitim TR/EN. Önceki onay kaydında belgelenen iki içerik fotoğrafı geri geldi: `hmt-zonguldak-education-child.webp` ve `hmt-zonguldak-education-classroom.jpeg`. Her iki dilde dosya, alt metin ve gerçek boyut doğrulandı. Kapak ve diğer fotoğraf kimlikleri bu iki değişikliğin dışında kaldı.
- Ekonomi ve OSB EN. Elementor’un yönetim şablonlarındaki işaretler, oturum açıkken özgün gövdenin reddedilmesine neden oluyordu. Kontrol yalnız Ekonomi gövdesine alındı. Chrome’da 7 bölüm, 6 gösterge, 8 ilçe, 4 şirket, 5 oda, 6 işlem kartı ve iki adet üç kartlı banner TR ile eşleşti. EN katalogdaki `zng-071.webp`, `zng-072.webp`, `zng-073.webp` ve 9223, 9224, 9225 sahiplenme kimlikleri doğrulandı.
- Belediyecilik ve Projeler TR/EN. Zonguldak Belediyesi’nin gerçek halk otobüsü fotoğrafı, Tasarım Merkezi’nde 9660 numarayla seçildi. Chrome’da iki dilde 1920 × 1280 kapak, aynı OG ve Schema fotoğrafı ve altı hizmet kartı görüldü.
- Medikal TR/EN. Sekiz soru ve cevabı mevcut PHP üreticisinde Zonguldak Rehberini Keşfet’in hemen üstüne yerleştirildi. Chrome’da iki dilde sıra ve içerik görüldü.

## Son teknik durum

- Açık SEO ölçümünde Gezilecek Yerler, Etkinlikler, Konaklama, Alışveriş, Ulaşım, Tarih, Eğitim, Ekonomi, Spor ve Hakkında sayfalarının TR/EN ilk HTML’leri incelendi. 20/20 görünümde doğru canonical, noindex, tek OG ve tek Twitter görseli, mevcut Schema ve çelişkisiz paylaşım görseli görüldü. On konu çiftinde OG fotoğrafı aynı.
- Önceden kabul edilen Sağlık ailesi, banner ve sahiplenme ölçümleri `RESTORANLAR-KAPAK-KABUL-2026-12-03.md` kaydında.
- Staging’de 38 numaralı eski yönetim kaydı kapalı. 44–49 etkin. Özellikle 48–49 ayrı sayfa eşleştirme ve yönetim raporları içeriyor. Mevcut merkezlerle işlev eşdeğerliği doğrulanana kadar bunların yönetim ekranları korunacak.
- Çekirdek kapak çözümleyicisinin mevcut Tasarım Merkezi seçimi, geçici PHP filtre denemesinde 44/44 dil ve konu birleşiminde doğrulandı. Deneme seçenek kaydına yazmadı. Restoranlar çekirdek varsayılanı iki dilde aynı 9540 kapağa bağlandı. Ekonomi, Etkinlikler ve Tarih’in görünen kapak ve ilgili paylaşım üreticileri mevcut Tasarım Merkezi seçimini okuyor. Ekonomi TR/EN için varsayılan Erdemir kapağı, OG ve Schema Chrome’da eşleşti. Geçici seçimle iki dilde gerçek 1920 × 1280 ölçüsü ve metadata zinciri doğrulandı. Etkinlikler ve Tarih’te seçim denemesi olumlu. Chrome EN’de Etkinlikler 5+5+2 sırasını, Tarih ise 64 px kapağı ve 325/290 px çerçeve ile fotoğraf eşitliğini korudu.
- Restoranlar EN’de yeni stil kapsamından sonra Çaycuma filtresi 20 → 3, All 3 → 20 sonucu verdi. Ana sayfanın mevcut 15 rehber bağlantısı fotoğraf kartı yerine ikonlu kısayol olarak üretiliyor.
- Bu maddenin güncel tarayıcı ve işlev sonuçları aşağıdaki son denetimde yer alıyor.
- Eğitim’de geri yüklenen iki fotoğraf G15 V7 kaydıyla doğrulanmıştır. Başka bir bölümün eski fotoğrafını değiştirmek için onaylı medya eşlemesi gerekiyor.

## Geri dönüş

Tam değişen kaynaklar `G17C/staging-source/wp-content/plugins/` altında. Sunucu geri dönüş dizinleri `/home/hellomyt/` altında: `HMT-G17C-MEDIKAL-SSS.2ozlkfi7`, `HMT-G17C-ETKINLIKLER.cr91jbhp`, `HMT-G17C-KAPAK-TARIH.0tlmew4y`, `HMT-G17C-RESTORAN-BICIM.3c5os9nv`, `HMT-G17C-EGITIM-FOTO.7cwbhp_0`, `HMT-G17C-BELEDIYE-KAPAK.d1tzy3o_`, `HMT-G17C-EKONOMI-KAPSAM.16_zl18l`, `HMT-G17C-KART-FOTO-ORAN.t4e64zem`. Belediyecilik geri dönüş dizini önceki Tasarım Merkezi seçenek değerini içerir. Son kapak bağlantıları için geri dönüşler `HMT-G17C-RESTORAN-ORTAK-KAPAK.dliau_qe`, `HMT-G17C-EKONOMI-MERKEZI-KAPAK.0d7q8rfc` ve `HMT-G17C-ETKINLIK-TARIH-KAPAK.xzn7i3q9`.

Nihai durum: kullanıcı görsel onayı bekliyor. Çalışma kapsamı Zonguldak staging.

## Son denetim

- Etkinlikler EN’de slogan, başlık ve açıklama mevcut motifli şablonda Türkçe girişin konumuna alındı. İki ilk HTML’de giriş üst vitrin ile konu gövdesi arasında. Türkçe girişin bayt karşılaştırması aynı. Deneyimlerin sırası 5 + 5 + 2 ve ardından ilçe rehberi.
- 44 görünüm anonim Chromium’da 390 ve 1440 px’de açıldı. 88/88 yanıt 200, beklenen genişlikte ve yatay belge taşması olmadan ölçüldü. 390 px’de 32 akordeon açma ve daha önce açık olan 22 filtre işlemi doğrulandı. 356 sahiplenme bağlantısı örneğinde staging alan adı ve sayısal işletme kimliği geçerli. Haricî işlem gönderilmedi. Önceden kabul edilen Restoranlar filtresi yeniden çalıştırılmadı.
- Anonim Chromium testleri, çalışma ortamının doğruladığı HTTPS yanıtlarını kullanarak yapıldı. Otomatik inceleme kalıcı tarayıcı sertifika güveni değişikliğini reddetti. Geçici yerel sertifika girdisi kaldırıldı. Yeniden sınanan filtrelerde aynı staging JavaScript dosyasının önbelleğe alınmış, HTTPS ile doğrulanmış kopyası kullanıldı.
- Tasarım Merkezi seçimi 44 ilk HTML’de denetlendi. Seçim, görünür kapakta **38/44**, OG’de **34/44**, Twitter’da **34/44**, Schema’da **34/44** ve fotoğraf kullanan ana sayfa kartlarında **6/6** doğrulandı. Toplam, yalnız değişen Ulaşım, Etkinlikler, Tarih ve ana sayfa üreticilerinin hedefli tekrarlarıyla güncellendi.
- Açık medya kaynakları **Alışveriş, Spor ve Hakkında** için kapak ve paylaşım verileri. **Gezilecek Yerler ve Eğitim** için OG, Twitter ve Schema. Geçici seçimlerin tamamı önceki WordPress seçenek değeriyle birebir geri yüklendi.
- 44–49 numaralı Snippets kayıtlarının çalıştığı yönetim menüleri ve işlevleri incelendi. İl şablonu sürümleri ayrı yönetim rotaları kaydediyor. 48 ve 49 ayrı eşleştirme ve raporlama işlevleri yayımlıyor. Etkin Merkezî Kayıt ve Tasarım Merkezi ile tam eşdeğerlik kanıtı bulunmadığından bu altı kayıt etkin kaldı.

Ek staging geri dönüş dizinleri `/home/hellomyt/` altında: `HMT-G17C-ETKINLIK-EN-GIRIS.6i7amtvs`, `HMT-G17C-KART-FOTO.d4u5usno`, `HMT-G17C-ULASIM-KAPAK.hv6xsubg`, `HMT-G17C-ETKINLIK-SCHEMA.9_xo4wa3`, `HMT-G17C-TARIH-FOTO-SEO.pgpnrfkk`. Fotoğraf denemesi kanıtları `HMT-G17C-FOTO-DENETIM.fbwxxz2e`, `HMT-G17C-FOTO-TEKRAR.2fg6m89a`, `HMT-G17C-ETKINLIK-SECIM.bvetq_2g`, `HMT-G17C-TARIH-SECIM.s_rnwkks` dizinlerinde.

Teknik devam noktası, yukarıdaki beş konu çiftinin fotoğraf üreticileridir. Kullanıcı görsel onayı bekleniyor.

## Teknik devam kaydı · 3 Aralık 2026

Başlangıç `3b2721ec1019d6a982cbc2568aef69ced665eb12`. Sadece staging alanında mevcut Merkezî Kayıt fotoğraf kaynağı güncellendi. Kaynak commit’i `7b75979867315c660443609acc8b1e8e6d868e7d`. Spor ve Hakkında TR/EN kapakları seçimi izledi. Alışveriş, Spor, Hakkında, Gezilecek Yerler ve Eğitim TR/EN için OG, Twitter ve Schema seçimi izledi. PHP sözdizimi kontrolü geçti.

| Ölçüm | Hedefli tekrar | Kümülatif |
| --- | --- | --- |
| Görünür kapak | 4/6 | 42/44 |
| OG | 10/10 | 44/44 |
| Twitter | 10/10 | 44/44 |
| Schema | 10/10 | 44/44 |
| Fotoğraflı kart | Bu tur çalıştırılmadı | Önceki 6/6 |

Fotoğraf tablosu, staging'in anonim ve sertifikası doğrulanan HTTPS yanıt HTML'ini ölçer. Görsel tarayıcı kabulü olarak sayılmaz. Önceki nottaki 390 ve 1440 px Chromium ölçümleri doğrulanmış HTTPS yanıtlarının aktarımıyla yapıldı. Bu tur aynı yöntemle denenen Alışveriş sahiplenme tıklamaları (TR/EN) ve Ulaşım sayfa açılışları (TR/EN) zaman aşımına uğradı. Gerçek sahiplenme akışı ve bilet formu gönderimi için işlev kabulü açık. Bu değişikliklerin doğrudan Chrome görsel ölçümü ayrıca açık. Bu tur sertifika güveni değiştirilmedi.

Geçici fotoğraf seçiminde 9660 numaralı medya kullanıldı. Sonrasında Tasarım Merkezi seçimi önceki değerine birebir döndü. Doğrulama ve seçenek yedeği staging üzerinde `/home/hellomyt/HMT-G17C-BES-KONU-SECIM.j0aljq4n/{results.json,option.json}`. Değişen kayıt kaynağının önceki sürümü `/home/hellomyt/HMT-G17C-BES-KONU-FOTO.wjvyjldz/class-hmt-zonguldak-en-images.php`. Kurulu SHA-256 `2d4e7ec4995b3aa2e7ca5c2626cb4d7ceca5943d06d5a3839b8e8d33fc19ab55`.

Kesin devam noktası: Alışveriş’in mevcut `hmt-shopping-native-bridge.php` dosyasındaki `hmt_shop_native_rewrite()` kapağı sabit 9821 numaralı medyayla yeniden oluşturuyor. Geçerli Tasarım Merkezi seçimini mevcut kapak üreticisine bağla. Seçim olmadığında 9821 varsayılanını ve referans tasarımı koru. Merkezî Kayıt kaynağındaki Alışveriş kapak denemesini kaldırıp paylaşım verisi bağlantısını koru. Yalnız açık iki Alışveriş kapağını tekrar ölç ve geçici seçimi geri yükle. 44–49 kayıtları eşdeğerlik ispatlanana kadar mevcut durumda. Nihai görsel kabul kullanıcıya ait.


## Kesintisiz devam · Alışveriş ve tarayıcı kabulü

Başlangıç `8b54b2275f2fefe0d9fd3448fc52d11878a190fb`. Staging'de Alışveriş'in mevcut `hmt_shop_native_rewrite()` üreticisi Tasarım Merkezi'nin geçerli fotoğraf seçimini kullanıyor. Varsayılan medya 9821. Kapak şablonu, CSS, içerik ve kartlar aynı. Merkezî Kayıt'ın ikinci Alışveriş kapak müdahalesi kaldırıldı, OG/Twitter/Schema üretimi korundu. PHP sözdizimi kontrolleri geçti.

| Staging denetimi | Sonuç |
| --- | --- |
| Alışveriş TR/EN seçim | 9660 numaralı medya **2/2** görünür kapakta |
| Alışveriş TR/EN geri yükleme | Seçenek değeri birebir geri yüklendi, varsayılan 9821 **2/2** |
| Toplam merkezî kapak | **44/44** (önceki 42 + bu tur 2) |
| OG, Twitter, Schema, kartlar | Önceki **44/44** (her paylaşım ölçümü) ve **6/6** (kart). Başarılı ölçümler tekrarlanmadı. |

İki yeni kapak ölçümü ve varsayılan doğrulaması sertifika doğrulaması açık anonim HTTPS ilk HTML'inde yapıldı. Sunucu kanıtı ve seçenek yedeği `/home/hellomyt/HMT-G17C-ALISVERIS-SECIM.fax14n1r/{results.json,option.json}`.

**Doğrudan tarayıcı gözlemleri**

- Oturum açık yerel Chrome, 1280 px. Alışveriş TR/EN onaylı kapak resmi yüklenmiş, doğal genişlik 1280 px, çizilen yükseklik 614 px. Her iki dilde Devrek Bastonevi ve Hediyelik Eşya kartındaki düğme tıklandı. `listing_id=9220` ile doğru işletmenin yerelleştirilmiş başvuru formu açıldı. Form doldurulmadı ve gönderilmedi.
- Ayrı anonim Chrome. Alışveriş TR/EN varsayılan kapak ve başlıkları görüldü. Aynı iki kart tıklaması doğru işletmeyi ve TR/EN oturum açma uyarısını açtı. Oturum bağlantısının dönüş hedefi seçilen işletmenin `listing_id=9220` değerini korudu.
- Ulaşım TR/EN, oturum açık yerel Chrome, 1280 px. Boş gönderim iki dilde yerelleştirilmiş zorunlu alan uyarısı verdi. İstanbul → Zonguldak ve formun izin verdiği ilk tarih girilince mevcut Bilet.com ortaklık bağlantısı yeni sekmede açıldı. Şehir ve tarih aramaya taşınmadı. Sekme açıldığı hâlde engellenmiş olabileceği uyarısı gösterildi. `hmt-zonguldak-ulasim-rehberi/assets/transport.js` sabit ana sayfa bağlantısını açıyor ve `noopener,noreferrer` çağrısının dönüş değerini engel ölçütü olarak kullanıyor. Doğrudan sefer arama kabulü açık. Rezervasyon, ödeme veya sahiplenme başvurusu gönderilmedi.
- Önceki 390 ve 1440 px toplu Chromium kanıtı doğrulanmış HTTPS yanıtlarının aktarımıyla üretildi. Bu tur katılan doğrudan tarayıcı kontrolleri ayrı kaydedildi. 390/1440 px doğrudan tarayıcı kabulü açık. Sertifika güveni değiştirilmedi.

**Eski yönetim kaynakları**

44–47'nin her biri ayrı il şablonu yönetim sayfası kaydediyor. 48 ve 49 ayrı eşleştirme işlevleri yayımlıyor (`hmt_page_mapping_v1_get_province`, `hmt_page_mapping_v111_get_province`). Staging'de Core, Merkezî Kayıt ve Tasarım Merkezi etkin. Bu merkezlerin kaynaklarında söz konusu işlev adlarına doğrudan çağrı bulunmadı. Ayrı yönetim sayfalarının ve raporların mevcut merkezlerde tam işlev eşdeğerliği kanıtlanmadı. 44–49 etkin kaldı.

**Kaynak ve geri dönüş**

- Alışveriş kaynağı commit'i `4a6c51dbc3bea02ce29d8796f132268cca64c952`, kurulu SHA-256 `899e823da235f4e7b6b2ef5c4df2588b494ec6bd05584ef6fa96ee5fee763614`.
- Merkezî Kayıt commit'i `beff8297856c21777d05e9d3f306ecfe31a506c2`, kurulu SHA-256 `db0625a53b109f07410c90d09f49d12095b4c2d5c18b22de712bb6f281422d4a`.
- Önceki iki dosya `/home/hellomyt/HMT-G17C-ALISVERIS-KAPAK.mcxwm_v_/` altında aynı dosya adlarıyla duruyor. Geri dönüşte her dosya staging'deki kendi eklenti yoluna geri kopyalanır. Fotoğraf geçici seçimi zaten geri yüklendi.

**Kesin devam noktası.** Ulaşım için Bilet.com'un rota, tarih ve ortaklık kodunu birlikte kabul ettiği bağlantıyı doğrula. Sonra mevcut Ulaşım üreticisinde aktarımı ve yanlış sekme uyarısını düzeltip yalnız ilgili TR/EN akışını tekrar sına. 44–49 için mevcut merkezlerin ekran ve rapor çıktılarını eski ekranların çıktılarıyla işlev bazında eşleştir. Gerekli işlevi devretmeden kayıt kapatma. Doğrudan 390/1440 px kabulünün açık ölçümleri ve kullanıcı görsel onayı bekliyor.


## Kullanıcı görsel onayı ve Tatil Planlayıcı

Başlangıç `8247d4104a06e47dd4e76d0bde97823c62f91ffc`. Kullanıcı mevcut Zonguldak tasarımlarını ve önceki taşma/footer durumunu onayladı. Bu başlıklar yeniden açılmadı. Tatil Planlayıcı'da yalnızca merkezî keşif bölümü, bilet formu ve EN planlayıcı eşitliği düzenlendi. Çalışma staging ile sınırlı.

- Ulaşım TR/EN önceki doğrudan Chrome testinde gerçek Bilet.com sefer ekranını açtı. Bilet.com'un kendi formunun gönderdiği `nereden`, `nereden_name`, `nereye`, `nereye_name` ve `tarih` alanları kullanıldı. Tarih `GG.AA.YYYY`. Mevcut `referrer` eklendiğinde arama ekranı rotayı ve tarihi gösterdi, HTTPS yanıtı `affiliate` çerezi üretti. Parametresiz kontrol yanıtında bu çerez yoktu. Açılan sekme için yanlış engellendi uyarısı kaldırıldı. Ulaşım JS commit'i `d5b1c30c8a3f6d4adc241c0de7d07f205f0a3f7f`, ilk PHP commit'i `8247d4104a06e47dd4e76d0bde97823c62f91ffc`. Bu çalışmanın ilk geri dönüş dizini `/home/hellomyt/HMT-G17C-BILET-ARAMA.pgff_ead`.
- Planlayıcı TR/EN, mevcut Merkezî Kayıt üreticisinden aynı sırayla 15 ikonlu konu ve doğru dil rotalarını aldı. Ulaşım ile aynı bilet formu ve JavaScript'i kullanıyor. Chrome'da TR Karadeniz Ereğli → Zonguldak ve EN İstanbul → Zonguldak için 4 Aralık 2026 tarihli sefer araması ortaklık koduyla açıldı. Rezervasyon veya ödeme yapılmadı.
- EN'de eksik olan planlama formu TR ile aynı şablona, aynı tercih değerlerine ve aynı yerel rota motoruna bağlandı. Çeviri sonuç üretiminin sunum kısmında. JS karşılaştırmasında eski ve yeni TR çıktı 1/4/30 gün ve iki tercih kümesinde **6/6 bayt eşitliğinde**. EN aynı gün sayılarını üretti. Chrome'da TR 4 gün ve EN 30 gün plan üretimi, bütçe notu ve sonuç başlığı doğrulandı. Özgün rota verisi, stil dosyası ve kapak varlıkları düzenlenmedi. GetYourGuide bağlantısı korundu.
- Doğrudan Chrome'da Planlayıcı TR/EN değişen üç alan 390 ve 1440 px'de ölçüldü. Dört görünümün her birinde ana planlama formu (9 kontrol), bilet formu (4 kontrol) ve 15 konulu keşif bölümü görüntülendi. Üç kapsayıcının da `clientWidth` ve `scrollWidth` değerleri eşitti. Bu kayıt hedefli Planlayıcı kabulüdür. Önceki 44/44 fotoğraf ve paylaşım ölçümleri, 6/6 görsel kart ve diğer başarılı işlev testleri yeniden çalıştırılmadı.

### Eski yönetim ekranları

| Kayıt | Staging'de görülen ayrı rapor işlevi |
| --- | --- |
| 44 | Core il ve konu kataloğu ile teknik modül durumu |
| 45 | İl/sayfa adayları, alt sayfa ilişkisi ve EN çeviri durumu |
| 46 | Sabit köklere göre sayfa envanteri ve üst sayfa zinciri |
| 47 | Sabit konu eşlemeleriyle içerik uzunluğu, kısa kod, şablon ve SEO alanları |
| 48 | Sayfa keşfi ve konu adayları için eski `get_province` sözleşmesi |
| 49 | İki dilde doğrulanan kökler, menü kanıtı ve manuel envanter için genişletilmiş sözleşme |

44–49 aktif kayıtlarında seçili yazma API'leri için çağrı görülmedi. 48 ve 49 Zonguldak için ayrı veri şemaları üretti. Mevcut Merkezî Kayıt il/konu/dil ve sağlayıcıları sunuyor. Ayrı yönetim raporlarının mevcut Core, Tasarım Merkezi ve Merkezî Kayıt ile tam eşdeğerliği kanıtlanmadı. Kayıtlar kapatılmadı. Sadeleştirme için devam noktası, rapor bazında eşdeğer ekran ve çıktı kanıtıdır.

### Planlayıcı geri dönüşü

Yedek `/home/hellomyt/HMT-G17C-PLANLAYICI.m25d0r_v/` dizininde. Dört kaynak eklentiye göre aynı göreli yollarda yedeklendi. Bu yedek Ulaşım'da çalıştığı doğrulanan arama sürümünü içerir. Planlayıcı geri dönüşü için bu dizindeki dört dosyayı yalnız staging `wp-content/plugins/` altındaki karşılıklarına geri yükle. Üç PHP dosyası sözdizimi kontrolünden geçti. Planlayıcı kaynak commit'leri `0805a14b56969b7b28d7ed8b12005d77e1340a9e`, `794cbe376fe25a775dadc7a16540be58cc5e3750`, `95ab2f1f38dbcb027e917ad13582c7b211a821b6`, `3e8d5acf2aca53be37b794a905ff59496a76c8d8`.

Nihai durum. Tatil Planlayıcı'nın hedefli teknik kabulü tamamlandı. Kullanıcının Planlayıcı görsel onayı ve 44–49 raporlarının tam eşdeğerlik kanıtı açık. G18'e ve diğer illere geçilmedi.


## Tatil Planlayıcı EN · Türkçe yerleşim eşitliği

Başlangıç `901033e758455f846a63f20d17346156da6e9970`. Yalnız staging Zonguldak Tatil Planlayıcı EN rotası etkinleştirildi. Tasarım Merkezi'nin mevcut Türkçe yerleşim üreticisi, aynı stillerle EN'e uygulandı. Ekran sırası kapak, beş numaralı seyahat rehberi ve iki rota kartı, planlama formu, üst işletme vitrini, GetYourGuide/Bilet.com, ilçeler, 15 rehber konusu, alt işletme vitrini ve footer. Sloganlar **Get to know the city · Plan your route** ve **Explore the districts**.

Chrome'da 1280 px'de iki tam sayfa görünümü kapaktan footer'a karşılaştırıldı. Türkçe referans, değişiklik öncesi ve sonrası aynı bölüm sırasını ve ölçüleri verdi. İki dilde üç sütunlu üst ve alt vitrinler, aynı işletme sırası ve aynı altı fotoğraf görüldü. Kaydırma sonrası altı fotoğraf iki dilde de doğal boyutla yüklendi. Ana kapak 560 px, kapak başlığı 128 px, açıklama 20 px. Rehber ve rota ızgaralarının genişliği 1153 px, planlama alanı 1191 px, ilçe bölümünün iç boşluğu 38 px, footer iç boşluğu 64 px. İki dilde 8 plan tercihi, 1–30 gün, 8 ilçe ve 15 SVG rehber ikonu korundu. Metin sarımından kaynaklanan yükseklik farkları var.

| Vitrin | Sırayla işletme kimlikleri |
| --- | --- |
| Üst | 9172, 9217, 9174 |
| Alt | 9173, 9166, 9155 |

Altı sahiplenme bağlantısı `/en/claim-your-business/` ve doğru `listing_id` değerini kullanıyor. Altı mevcut Directorist kaydının Polylang'da İngilizce karşılığı yok. `?lang=en` denemesi Dedeman detayını Türkçe döndürdü. Bu yüzden detay bağlantıları doğru özgün kayda `hreflang=tr` ile gidiyor ve üretici yayımlanmış karşılıklı EN çeviri bulunduğunda onu tercih ediyor. Kapsam dışında yeni işletme sayfası açılmadı.

Mevcut Footer Bridge, yalnız bu EN rotada karşılıklı Polylang eşlemesi doğrulanan **Privacy Policy, Cookie Policy, Terms and Conditions, About us** ve **Contact** bağlantılarını aynı yerleşime ekliyor. Genel footer tasarımı korundu. Planlama motoru, rota ve bütçe hesapları, ortak Bilet.com kodu, affiliate bağlantıları ve 15 konulu rehber kaynakları bu değişiklikte düzenlenmedi. Başarılı işlem testleri tekrarlanmadı.

Yedek `/home/hellomyt/HMT-G17C-PLANLAYICI-EN.bvfbbij0/`. Geri dönüşte dört kaynak, yedekteki göreli yollarıyla yalnız staging `wp-content/plugins/` altına geri yüklenir. Üç PHP dosyası sözdizimi kontrolünden geçti.

| Kaynak | GitHub commit | Kurulu SHA-256 |
| --- | --- | --- |
| `hmt-design-center/hmt-design-center.php` | `231c48f478c89b60c308b1f4f87fe61d0e2edd54` | `13600ecd8890481db8d2997eaee098e23a592fd1cebc93b7720a43c08a4dfc8a` |
| `hmt-design-center/assets/center.css` | `a120a92df5ce9ce723d95d9a45368abd2b345b38` | `aabd031378fdd1ea7277a229a37dd397a00db06540e575ec96d9ea753c619937` |
| `hmt-central-banner/hmt-central-banner.php` | `8ff3250872c7cdbb8978bf10562c699897abea69` | `9b10ab785523b91707eada9e0a56da15da8ad7ff76a53b6bfeb837bd71037b67` |
| `hmt-footer-bridge/hmt-footer-bridge.php` | `d057c7e880d478b867477ff502b6202b40fe671a` | `1fbfe8065e800f2c5157a792c52ab58e295c98b1ac8a1b21dfdbfd943f41c9b4` |

Canlı siteye, diğer konu sayfalarına ve Türkçe Planlayıcı'ya değişiklik uygulanmadı. Nihai görsel onay kullanıcıya ait.


## Eski yönetim kayıtları · 4 Aralık 2026 devam noktası

Çalışma dizini `/home/hellomyt/HMT-G17C-DEVIR-7ca6ab02/`. Terminalde görülen önceki devir çıktısı:

| Kayıt | Önceki işlem | Rapor özeti |
| --- | --- | --- |
| 44 Province Template 1.1 | MIGRATED, mevcut Merkezî Kayıt | `c200d30061fe4ad4…` |
| 45 Province Template 1.2 | MIGRATED, mevcut Merkezî Kayıt | `23fb03f3458db3a3…` |
| 46 Province Template 1.3 | MIGRATED, mevcut Merkezî Kayıt | `76c57a8bfc8abd40…` |
| 47 Province Template 1.4 | MIGRATED, mevcut Merkezî Kayıt | `c28da9bd982dafbd…` |
| 48 Page Mapping 1.0 | İlk referans raporu 35 saniyede tamamlanmadı | Eşdeğerlik açık |
| 49 Page Mapping 1.2 | Önceki süreç zaman aşımından sonra RETAINED bildirdi | Eşdeğerlik açık |

Önceki oturum her kayıt için `snippet-<id>.json` tam satır yedeği ve `hmt-central-registry.php` başlangıç kopyası aldı. Devredilmiş rapor dosyaları Merkezî Kayıt `includes/mapping-reports/` altında. Tamamlanan 44–47'nin prova ve sonrası çıktıları `proof-<id>.json` kayıtlarıyla doğrulanmalı. Başarılı devir işlemlerini tekrarlama.

4 Aralık'ta cPanel mevcut Terminal bağlantısına HTTP 401 (geçersiz oturum güvenlik belirteci) döndürdü. Yeni giriş ekranı erişilebilir. Önceki işlem çıktısı gözlendi. Güncel veritabanı durumu ve kurulu dosya hash'leri henüz tekrar okunamadı. Bu oturumda staging'de yazma yapılmadı. Merkezî Kayıt giriş dosyası ve kurulu rapor kaynakları henüz bu GitHub dalına alınmadı.

Kesin devam noktası. Yeni cPanel oturumunda önce `state.php <id> read`, `proof-*.json` ve kurulu PHP dosyalarını karşılaştır. Özellikle 49'un prova, etkinlik ve geri dönüş aşamalarını kayıtla doğrula. Sonra sadece 48 ve 49 için WordPress komutlarının süre sınırını uygun biçimde düzenleyerek önce eski sonuç, tek işlemde prova ve ardından sıralı devir yap. Eşdeğerliği kanıtlanmayan eski kayıt etkin kalır. Tam kaynak, test kanıtları ve kayıt bazında geri dönüş bilgilerini aynı dala ekle. Onaylanmış Zonguldak TR/EN ve Tatil Planlayıcı koruma altında.
