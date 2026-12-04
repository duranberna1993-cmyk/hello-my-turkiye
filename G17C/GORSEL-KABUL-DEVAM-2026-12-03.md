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


## Eski yönetim kayıtları · staging devri · 4 Aralık 2026

`106f321ff34b5b1f7fb0292d112ad87219198818` kaydından devam edildi. 44–47'nin devre dışı durumu ve önceki devir kanıtları staging'de doğrulandı. Bu dört devir tekrarlanmadı. 48 ve 49 ayrı ayrı aynı Merkezî Kayıt eklentisine devredildi. İlk denemelerde raporlar 35 ve 150 saniyelik sınırları aştı. 600 saniyelik sınırla iki devir tamamlandı. Son staging veritabanı okumalarında 44–49 devre dışı. Altı eski kayıt geri dönüş için yerinde duruyor.

| Eski kayıt | Merkezî Kayıt'taki kurulu kaynak | Kurulu SHA-256 |
| --- | --- | --- |
| 44 Province Template 1.1 | [province-template-11.php](staging-source/wp-content/plugins/hmt-central-registry/includes/mapping-reports/province-template-11.php) | `5b63f697fd9555806e1a91f9cc80187d2ba731cef9f794bc72ffb60988e3fea7` |
| 45 Province Template 1.2 | [province-template-12.php](staging-source/wp-content/plugins/hmt-central-registry/includes/mapping-reports/province-template-12.php) | `81bfe136edca8d95e6f1711b1a0b704af756c7d244aad8253b1edf17de2ce3bb` |
| 46 Province Template 1.3 | [province-template-13.php](staging-source/wp-content/plugins/hmt-central-registry/includes/mapping-reports/province-template-13.php) | `7284b9eb3a661e9055798f245591aa49a104d46db449b2192d2850eab6dbe856` |
| 47 Province Template 1.4 | [province-template-14.php](staging-source/wp-content/plugins/hmt-central-registry/includes/mapping-reports/province-template-14.php) | `8630ed2815fec5904cf8c74fea5130f019e0e555474c6c04c4a768be9b36d28b` |
| 48 Page Mapping 1.0 | [page-mapping-10.php](staging-source/wp-content/plugins/hmt-central-registry/includes/mapping-reports/page-mapping-10.php) | `2e5664af13000635067181eb70eaa03b1a8440ef32b59a1601b91ce86e00aa8f` |
| 49 Page Mapping 1.2.6 | [page-mapping-12.php](staging-source/wp-content/plugins/hmt-central-registry/includes/mapping-reports/page-mapping-12.php) | `970d542e9e0ca20e7963992142f0af441eddfa4c118dbd6bea777b43817e1077` |

[Merkezî Kayıt başlangıç dosyasının](staging-source/wp-content/plugins/hmt-central-registry/hmt-central-registry.php) kurulu SHA-256 değeri `1cf563980d0f8e627e3fa18da3cf5c5c35c4e95bb9c60322382dc85b30aabb37`. Yükleyici yalnız staging'de çalışır ve aynı sınıf etkin eski kayıttan zaten yüklenmişse dosyayı ikinci kez yüklemez. Altı kurulu rapor dosyası, PHP açılış satırı eklendikten sonra özgün Snippet kaynağıyla bayt düzeyinde eşleşir.

### Hedefli test kanıtı

PHP CLI, gerçek staging WordPress yönetim menüsünü ve ilgili rapor kancasını yönetici yetkisiyle çalıştırdı. Eski kaynakla alınan referans, tek işlemdeki Merkezî Kayıt provası ve devre dışı bırakma sonrasında yeni WordPress sürecinden alınan çıktı eşleşti. Rapor özeti uzun zaman damgaları normalize edildikten sonra hesaplandı. 44–47 için mevcut `proof-<id>.json` kanıtları okundu. 48 ve 49 için yeni kanıt üretildi.

| Kayıt | Rapor bayt sayısı | Her üç aşamanın rapor SHA-256 değeri |
| --- | ---: | --- |
| 44 | 12753 | `c200d30061fe4ad42db2d20fc44dd3040c2ccc8aaea37a2606222d417528a57f` |
| 45 | 24905 | `23fb03f3458db3a370d707776ebbc69d2f749453a49951a8866c1813a87f600a` |
| 46 | 40298 | `76c57a8bfc8abd40a05067e9ea4745b03c535d0230e260ad4896789377e710fd` |
| 47 | 29837 | `c28da9bd982dafbdd487549aaf61a816a4e7327cf6f672a11e091ba3121e52d8` |
| 48 | 7646 | `d2a05258a03e1461cd7e18803b0549cf224854c68f019f67230d05617b750fd2` |
| 49 | 54716 | `d8e870eac4dec675e5983b74dfe7947244379148b6922eac52ce9ff16d434fdc` |

- Core kataloğu her aşamada 81 il ve 21 teknik konu kaydı verdi. Zonguldak sayfa kimlikleri TR 6984, EN 6985 ve karşılıklı Polylang eşleşmeleri aynı kaldı.
- 48'in Zonguldak API çıktısı `077010f50afc9acfb9c7fdb6f8e752a4f7baf7e599cbc5caa30a52c4cffa7cf6`, 49'unki `af92dda31cb7a35d843a7f3fa27f85c2db6a052b70b5113c2407cd6f6a04f54c`. 49'un 32 illik manuel eşleştirme envanteri `d56497430dc669bea3b8dda0d96f98425c98b0c9b69f88389a52bbacfa61761b` değerini her aşamada verdi.
- Bu devirde değişiklik yönetim raporları ve eski kayıtların etkinlik durumuyla sınırlıydı. Onaylı Zonguldak TR/EN tasarımları ve Tatil Planlayıcı'nın sayfa kaynaklarına müdahale edilmedi. Önceden tamamlanmış görsel kabul testleri tekrarlanmadı.

### Kayıt bazında geri dönüş

Staging çalışma dizini `/home/hellomyt/HMT-G17C-DEVIR-7ca6ab02/`. Her kaydın tam başlangıç satırı ve ayarları `snippet-<id>.json`, rapor karşılaştırması `proof-<id>.json` dosyasında. Merkezî Kayıt başlangıç dosyasının devir öncesi yedeği aynı dizinde `hmt-central-registry.php`, SHA-256 `801afebc4302e98cc2b458b8c94804f7fe095e2d92e66f333d66555a90e18661`.

Tek kayıt geri alınacaksa tablodaki karşılık gelen PHP dosyası staging `includes/mapping-reports/` dizininden çalışma dizinine taşınır. Çalışma dizininde `/opt/cpanel/ea-php83/root/usr/bin/php state.php <id> on` ile yalnız ilgili eski kayıt etkinleştirilir. Komut başarısız olursa taşınan PHP dosyası hemen geri konur. Başarılı etkinleştirmeden sonra aynı PHP ile `report.php <id>` çalıştırılır ve `proof-<id>.json` içindeki `before` özetiyle karşılaştırılır. Diğer beş kaydın kaynağı ve etkinlik durumu korunur.

G17C eski yönetim kayıtları devri staging'de tamamlandı. Canlı siteye, diğer illere veya G18'e geçilmedi.


## Directorist TR/EN işletme detayları · staging · 4 Aralık 2026

Başlangıç `50ce51fbabc95a0b0c2a9af480994c89df306764`. Staging'deki 73 yayımlanmış Zonguldak işletmesinden detay hakkı olan ve kapsam içindeki 39 kayıt eşlendi. Altı pilot doğrulandıktan sonra 33 eş daha eklendi. 31 ücretsiz/kart kaydı ile kapsam dışındaki üç hastane kaydı (9202, 9203, 9204) önceki kurallarında kaldı.

İngilizce Polylang satırı dil ve URL için var. İş bilgileri, fotoğraf, kategoriler, ilçe, sahiplik ve statü özgün Directorist kaydından okunuyor. Çeviri satırı katalog sorgularında ve yönetim sayaçlarında ayrı işletme sayılmıyor ve bağımsız düzenlemeye kapalı. Bağlantı çözümleyicisi karşılıklı Polylang eşini doğruluyor ve sabit işletme kimliği listesi kullanmıyor. Mevcut merkezi bannerda yalnız EN detay hedefi değişti. Tatil Planlayıcı için mevcut eş seçimi korundu. Türkçe detay şablonunda eklenen görünür dil bağlantısı dışında altı pilotun HTML gövdesi ve CSS'i başlangıçla aynıydı.

| İşletme | Özgün TR | Polylang EN |
| --- | ---: | ---: |
| Dedeman Zonguldak | 9172 | 9928 |
| Topuz Oto Kiralama Rent A Car | 9217 | 9929 |
| River Mill Park | 9174 | 9930 |
| Büyük Anadolu Ereğli Oteli | 9173 | 9931 |
| Filyos Marina Restaurant | 9166 | 9932 |
| Botanık Park Köy Kahvaltısı & Izgara | 9155 | 9933 |

Kalan 33 eşte her çift özgün TR → Polylang EN sırasındadır.

- `9225 → 9934` · `9224 → 9935` · `9223 → 9936` · `9222 → 9937` · `9221 → 9938` · `9220 → 9939` · `9219 → 9940` · `9218 → 9941`
- `9216 → 9942` · `9215 → 9943` · `9214 → 9944` · `9213 → 9945` · `9212 → 9946` · `9211 → 9947` · `9210 → 9948` · `9209 → 9949`
- `9208 → 9950` · `9207 → 9951` · `9206 → 9952` · `9205 → 9953` · `9201 → 9954` · `9200 → 9955` · `9199 → 9956` · `9197 → 9957`
- `9196 → 9958` · `9195 → 9959` · `9194 → 9960` · `9193 → 9961` · `9176 → 9962` · `9175 → 9963` · `9157 → 9964` · `9156 → 9965`
- `9153 → 9966`

### Hedefli kabul

- Staging veritabanında 39 karşılıklı dil ilişkisi doğrulandı. Kaynak sahipliği, metinler, ortak alanlar ve taksonomi ilişkileri başlangıç yedeğiyle karşılaştırıldı. Normal görüntülenme sayacı iş verisi karşılaştırmasının dışında tutuldu. Yönetim yayımlanmış işletme sayısı 73, özgün kayıt düzenlenebiliyor ve çeviri satırı kısıtlı.
- Doğrulanmış HTTPS ile 6 pilot ve 33 sonraki çiftin her dilinde detay şablonu, canonical, hreflang, görünür dil bağlantısı, noindex, ortak fotoğraf ve paylaşım görselleri, durum etiketi ve mevcut sahiplenme bağı doğrulandı. WordPress aynı medya kaydının farklı boyutlarını sunabiliyor. Sahiplenme başvurusu gönderilmedi.
- Chrome'da Dedeman detay çifti aynı düzen ve yüklenen fotoğrafı gösterdi. Dil bağlantısı iki yönde tıklandı. Normal Restoranlar EN adresinde beş detay EN işletmeye ve bir ücretsiz kart EN rehberdeki ilgili karta gitti. İşletme Rehberi EN HTTPS kontrolünde 39 EN detay ve kapsam dışındaki üç mevcut bağlantı görüldü.
- Özgün 9172 kaydının telefon alanına WordPress API üzerinden girilen geçici değer TR ve EN HTTPS sayfalarında göründü. Önceki veritabanı durumu ve iki sayfadaki özgün telefon çıktısı geri yüklendi.

| Kurulu kaynak | SHA-256 |
| --- | --- |
| [hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php](staging-source/wp-content/plugins/hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php) | `ce72591401a5ee721a39198b00f870772753f9dd19855f7deebc693f554476a5` |
| [hmt-directorist-konu-senkronu/includes/enhanced-detail-template.php](staging-source/wp-content/plugins/hmt-directorist-konu-senkronu/includes/enhanced-detail-template.php) | `c44c6a57d283c208e704a1b9a27a417394b7e1d6057d04217efa497bfc468643` |
| [hmt-directorist-photo-bridge/hmt-directorist-photo-bridge.php](staging-source/wp-content/plugins/hmt-directorist-photo-bridge/hmt-directorist-photo-bridge.php) | `4ee7fa56bbfab927ce158c96687725da63c312e1a1fd0cf07087fe6306f99217` |
| [hmt-central-banner/hmt-central-banner.php](staging-source/wp-content/plugins/hmt-central-banner/hmt-central-banner.php) | `c826afc45a523fd44c4ed11556c34ae631406108c8d5be206f0debc995566629` |

### Geri dönüş

Özel staging yedeği `/home/hellomyt/HMT-G17C-DIRECTORIST.TFcNGGXB/`. Özgün 73 işletme satırı, meta verisi ve dil/taksonomi ilişkileri `zonguldak-before.json` dosyasında. Dört özgün PHP dosyası aynı dizinde. `translation-pairs.json` yalnız bu çalışmanın eşlerini ve iki adresi kaydeder. `pilot-accepted.json` ve `rollout-http-proof.json` HTTPS kanıtlarını içerir.

Tam geri dönüş için çalışma dizininde `/opt/cpanel/ea-php83/root/usr/bin/php manage-translations.php rollback-rollout` ve ardından aynı betikle `rollback-pilot` çalıştırılır. Betik yalnız kendi çeviri satırlarını çöp kutusuna alır ve özgün Polylang ilişkilerini geri koyar. Ardından yedekteki dört PHP dosyası tablodaki staging eklenti yollarına geri yüklenir. Özgün işletmelerin silinmesi veya yeniden oluşturulması gerekmez. 44–49 yönetim devri, Tatil Planlayıcı, Hastaneler, canlı site ve diğer illerde işlem yapılmadı.


## G17C son teknik kabul · staging · 4 Aralık 2026

Başlangıç `0166802cea186fbf8aa93a5bbf62273a70c7509c`. Kullanıcının görsel onayı, Tatil Planlayıcı, sağa kayma ve footer yerleşimi, 44/44 kapak ve paylaşım görseli, 6/6 kart fotoğrafı, Bilet.com rota/tarih/affiliate, 44–49 yönetim devri ve 39 Directorist detayı önceki kanıtlarla kapalı. 73 özgün işletme için önceki kanıt geçerli. Bu testler yeniden çalıştırılmadı.

| Yeni kontrol | Doğrudan Chrome kanıtı |
| --- | --- |
| 390 px | İngilizce il ana sayfasından Türkçe dil bağlantısı doğru sayfayı açtı. `Türkiye’de ara` kutusundan Zonguldak sorgusu Türkçe sonuç verdi. Gezilecek Yerler TR canonical ve karşılıklı hreflang doğru. Footer İletişim bağlantısı Türkçe sayfayı açtı. |
| 1440 px | Gezilecek Yerler'de TR/EN dil geçişi konu parametresini korudu. Konu menüsünden il ana sayfasına dönüldü. EN arama İngilizce sonuç verdi. EN İşletme Ekle bağlantısı İngilizce `Add Listing` formunu açtı. |
| İlçe ve dış hedefler | Merkez EN ve Kozlu TR kartları tıklamayla açıldı. Yol tarifi hedefinde ilçe/yer bilgisi korundu. Zonguldak Belediyesi, Karadeniz Ereğli Kaymakamlığı ve Valilik Devrek sayfası Chrome'da açıldı. Son iki resmî sunucu cPanel HTTPS istemcisine 500 döndürdü, bu yüzden çalışan adresler mevcut kaldı. |

Tarayıcı oturumu açıktı ve Chrome staging'den doğrudan yüklendi. Ayrı anonim HTTPS ölçümünde örnek şehir listeleri, iletişim, işletme ekleme, yasal bağlantılar ve Google Maps hedefi açıldı. İl ana sayfası TR/EN bağlantı örneklerinde canlı site alan adına veya eski `/hmt-test` yoluna giden bağlantı görülmedi. Mevcut sahiplenme tıklamaları önceki kabul ile kapalı. Bu çalışmada hiçbir form başvurusu, rezervasyon veya ödeme gönderilmedi.

**Giderilen hata.** ThinkRank bazı konu sayfalarının WebPage kaydında il ana sayfasının adresini ve düğüm kimliklerini yayımlıyordu. Mevcut [Merkezî Kayıt SEO kaynağı](staging-source/wp-content/plugins/hmt-central-registry/includes/class-hmt-topic-seo.php), konu canonical'ını ve dili bu WebPage düğümüne, konu kimliğini de ilgili WebPage/BreadcrumbList referanslarına uyguluyor. ThinkRank kendi kimlik ad alanını filtreden sonra ekliyor. Önceki AssertionError'da ek test parametresi mevcut kapsam koşulundan çıkıyordu. Son doğrulama yalnız gerçek `hmt_konu` parametresiyle çalıştırıldı. Anonim HTTPS **4/4** geçti (Gezilecek Yerler ve Etkinlikler TR/EN). Chrome'da aynı düzeltme Gezilecek Yerler TR 390 px ve EN 1440 px'de doğrulandı. Kapak ve paylaşım görseli üreticilerine, sayfa tasarımlarına ve Tatil Planlayıcı'ya müdahale edilmedi.

**Açık veya sınırlı kanıt.** Seyahat Merkezi'nin mevcut özel önizlemesi açıldı. Önizleme Zonguldak için doğrulanmış ortaklık bağlantısı sunmadığından bu ekrandan sağlayıcıya geçiş kabul edilmedi. Ayrı bir tanıtım başvurusu akışı doğrulanmadı. İngilizce footer'ın İşletme Girişi bağlantısı mevcut ortak Türkçe girişe ulaşıyor ve Polylang'da kayıtlı bir EN eşi yok. Oturum açık Chrome'da Elementor Angie zaman aşımı görüldü. Test edilen arama ve navigasyon çalıştı. Yukarıdaki sonuçlar bütün 44 görünüm için yeni bir ağ veya tarayıcı matrisi değildir.

**Geri dönüş.** `/home/hellomyt/HMT-G17C-SON-KABUL.PQ0EeDiH/original.php` kaynağının SHA-256 değeri `6d31562d9357ba40204b1f463f11f182ab388a5368dd3649752c7741203e7479`. Geri dönüşte bu dosya yalnız staging `wp-content/plugins/hmt-central-registry/includes/class-hmt-topic-seo.php` yoluna geri konur. Kurulu dosyanın PHP sözdizimi geçerli, SHA-256 değeri `e7236ffcd02c83bd1cdbbdf96031ad48255f5f0e6ee9cb8f06a3d3cda008b0cb`. G18'e geçilmedi.


## G17C kalan işlevler · staging · 4 Aralık 2026

Başlangıç `b28806ab421735c456a153f0eca0fd70b997bba0`. Önceki geçerli kabuller esas alındı. Onaylı tasarımlar, Tatil Planlayıcı, Hastaneler, 73 işletme, 39 iki dilli detay, 44–49 yönetim devri ve Asistan kaynakları çalışma dışında kaldı.

| İşlev | Staging kanıtı |
| --- | --- |
| İngilizce İşletme Girişi | WordPress sayfa **9967**, TR **1934** ile karşılıklı Polylang eşi. İki giriş sayfası da aynı `[directorist_signin_signup]` kısa koduyla oturum açma ve kayıt formu üretti. Anonim Chrome dışı HTTPS'de EN `/en/business-login/` için `en-US`, TR `/sign-in-2/` için `tr-TR` görüldü. EN ana sayfa, Ekonomi, Alışveriş ve Restoranlar'daki giriş bağlantıları EN eşini kullandı. Oturum açık Chrome, EN girişte `Go to Dashboard` hedefi olarak mevcut `/kontrol-paneli/` adresini gösterdi ve aynı oturumla bu panel doğrudan açıldı. Otomatik tıklama testinde WordPress yönetim çubuğundaki sayfa düzenleme hedefi açıldı. Panel düğmesinin tıklaması bu nedenle kabul edilmiş sayılmadı. Yeni parola gönderimi veya üyelik işlemi yapılmadı. |
| Seyahat Merkezi | Merkezî köprü TR/EN ulaşım ve etkinlik sorgularında sıfır teklif ve boş izin listesi döndürüyordu. Mevcut iki onaylı ana sayfa kaydı Central Core'da ortak kaynaktan okunuyor. Özel önizleme, izin filtresi yapılandırılmadığında yalnız bu ikisini kendi sağlayıcı doğrulamasından geçiriyor. Yönetici Chrome oturumunda Bilet.com `referrer` ve GetYourGuide `partner_id` bağlantıları görüldü. Anonim istek 404 döndürdü. Sayfa **9903** özel kaldı. |
| Sponsor ve tanıtım | Mevcut bağlamsal sponsor/tanıtım çağrısının kaynak hedefi TR `/iletisim/` ve EN `/en/contact-us/`. İki hedef de anonim HTTPS'de 200 döndürdü. Her hedefte doğru HTML dili ve bir mevcut Contact Form 7 formu görüldü. Ayrı sponsor formu veya başvuru gönderimi doğrulanmadı. |
| SEO | Yalnız skaler standart UTM parametreleri mevcut konu kapsamına eklendi. Gezilecek Yerler ve Etkinlikler'in eski başarılı örnekleri, Tatil Planlayıcı ve Hastaneler tekrar taranmadı. **36 yeni görünüm ve 2 Alışveriş UTM örneği, 38/38**. Canonical ve iki dil adresi konuya döndü. Çıktıda bulunan Rank Math ve ThinkRank sayfa düğümlerinde adres veya dil çelişkisi görülmedi. Ölçüm anonim HTTPS ile yapıldı. |

### Kurulu kaynaklar ve geri dönüş

Özel staging dizini `/home/hellomyt/HMT-G17C-ISLEV.coULkgvl/`. Yedekler ve öncesi/sonrası SHA-256 değerleri:

| Kurulu kaynak | Özgün dosya | Özgün SHA-256 | Kurulu SHA-256 |
| --- | --- | --- | --- |
| [hmt-central-registry/includes/class-hmt-topic-seo.php](staging-source/wp-content/plugins/hmt-central-registry/includes/class-hmt-topic-seo.php) | `seo-before.php` | `e7236ffcd02c83bd1cdbbdf96031ad48255f5f0e6ee9cb8f06a3d3cda008b0cb` | `3b15fbb8bf1ce49887e075079191fb159b7f79174be01a9f335286b630907328` |
| [hmt-central-core/modules/integrated-pilot/includes/motion-city.php](staging-source/wp-content/plugins/hmt-central-core/modules/integrated-pilot/includes/motion-city.php) | `motion-before.php` | `e6453bd1796a8e49f38bbd9c6eda3b2b4f6f2cd04698e317ea92abe54904f503` | `5fe2853d71ebd4fc7f032946c91ef1c10c5e2a30a086eb986932509ed54a9a0e` |
| [hmt-travel-hub/includes/class-hmt-travel-hub.php](staging-source/wp-content/plugins/hmt-travel-hub/includes/class-hmt-travel-hub.php) | `travel-before.php` | `8cb450bfa30e119408538a6cefff0e6b23b2021a02c633279d2b315b20f85054` | `b21dd9e7c999c95a90c1116e9deb5d8faa13dd632a58c2d1d491299c3da32e84` |

Geri dönüşte özgün PHP dosyaları yalnız staging `wp-content/plugins/` altındaki listedeki karşılıklarına yüklenir. Login geri dönüşünde `login-before.json` içindeki önceki ilişki doğrulanır, yalnız 9967 yayından alınır ve 1934'ün önceki Polylang eşlemesi geri konur. Özgün giriş, hesaplar ve 1929 numaralı panel üzerinde yazma gerekmez. `seo-https.json` kanıt SHA-256 `868ce50311cda863d533c985c727f047db4da354e5a423551fb9555eb4233647`. `login-before.json` SHA-256 `f9714ce7ab11a29b2cf20d30213bec22189131af72839d6fede1d4a18fab0a7d`. Üç kurulu PHP dosyası lint kontrolünden geçti.

Canlı siteye veya G18'e geçilmedi.


## G17C nihai kapanış · Zonguldak staging · 4 Aralık 2026

Başlangıç `2ea20fcee8393d77b46cd4fad0d78414b515914e`. Zonguldak'ın TR/EN referans tasarımı, Tatil Planlayıcı, menü, arama, footer, 44/44 merkezî kapak ve paylaşım görseli, 6/6 ana sayfa kart fotoğrafı, 38/38 son SEO kontrolü ve Bilet.com önceki kabul kayıtlarıyla sabitlendi. 73 özgün işletme, 39 TR/EN detay eşi ve 44–49 yönetim devri önceki kanıtlarla kapalı. Seyahat Merkezi 9903 özel önizleme, mevcut sponsor/tanıtım TR/EN iletişim formları üzerinden çalışıyor. Bu kabuller tekrarlanmadı.

### Son giriş kabulü

İngilizce giriş 9967 ve Türkçe giriş 1934 aynı Directorist kısa kodunu, mevcut WordPress oturumunu ve 1929 numaralı kontrol panelini kullanıyor. İngilizce sayfada oturum açıkken WordPress yönetim çubuğu **Go to Dashboard** düğmesinin tıklama merkezini örtüyordu. Chrome'da tıklama hedefi önce yönetim çubuğundaki düzenleme bağlantısıydı. Yalnız 9967'nin oturum açık bildirimine, yönetim çubuğu yüksekliği kadar üst boşluk eklendi. Ardından düğmenin üst sınırı 47 px, çubuğun yüksekliği 32 px olarak ölçüldü. Chrome'da düğmeye fiziksel tıklama `/kontrol-paneli/` adresini, açık oturumu ve Directorist panelini gösterdi.

Staging kullanıcı adlarında veya görünen adlarında test/QA, deneme, demo veya pilot işaretiyle yapılan kontrol sıfır aday verdi. Ayrı bir yetkili test hesabı doğrulanamadığı için yeni kimlik bilgileriyle oturum açma ve işletme rolüne özgü TR/EN yetki kabulü açık. Tıklama, mevcut açık yönetici oturumunda doğrulandı. Hesap ve rol kayıtlarına yazılmadı.

### Kurulu merkezî bileşenler

Staging etkin eklenti envanteri ve sunucu ölçümünde WordPress **7.1.5**, PHP CLI **8.3.37**, Astra **4.14.1**.

| Bileşen | Kurulu sürüm |
| --- | --- |
| Central Core | 5.3.5 |
| Merkezî Kayıt ve devredilen Page Mapping raporları | 0.4.17 |
| Tasarım Merkezi | 1.6.1 |
| Ortak tasarım kabuğu | 1.3.0 |
| Merkezî Banner | 0.4.4 |
| Banner Planlayıcı | 0.1.1 |
| Directorist | 8.12.4 |
| Directorist Konu Köprüsü | 1.3.4 |
| Directorist Fotoğraf Bağlayıcı | 0.2.5 |
| İşletme Sahiplenme | 1.1.0 |
| Polylang | 3.9.2 |
| Rank Math | 1.0.283 |
| ThinkRank | 2.25.1 |
| SEO Kaynak Denetimi | 0.2.8 |
| Seyahat Merkezi | 0.9.1 |
| Tatil Planlayıcı Köprüsü | 1.0.0 |
| Ulaşım Rehberi | 2.2.3 |
| Zonguldak Ana Sayfa Köprüsü | 1.0.5 |
| Footer Bridge | 0.1.4 |
| İletişim Editoryal | 1.0.2 |

### Kurulu kaynak kanıtı

| Sahnede okunan dosya | SHA-256 |
| --- | --- |
| [hmt-central-core/modules/integrated-pilot/includes/motion-city.php](staging-source/wp-content/plugins/hmt-central-core/modules/integrated-pilot/includes/motion-city.php) | `5fe2853d71ebd4fc7f032946c91ef1c10c5e2a30a086eb986932509ed54a9a0e` |
| [hmt-central-registry/hmt-central-registry.php](staging-source/wp-content/plugins/hmt-central-registry/hmt-central-registry.php) | `1cf563980d0f8e627e3fa18da3cf5c5c35c4e95bb9c60322382dc85b30aabb37` |
| [hmt-central-registry/includes/class-hmt-topic-seo.php](staging-source/wp-content/plugins/hmt-central-registry/includes/class-hmt-topic-seo.php) | `3b15fbb8bf1ce49887e075079191fb159b7f79174be01a9f335286b630907328` |
| [hmt-central-banner/hmt-central-banner.php](staging-source/wp-content/plugins/hmt-central-banner/hmt-central-banner.php) | `c826afc45a523fd44c4ed11556c34ae631406108c8d5be206f0debc995566629` |
| [hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php](staging-source/wp-content/plugins/hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php) | `ce72591401a5ee721a39198b00f870772753f9dd19855f7deebc693f554476a5` |
| [hmt-travel-hub/includes/class-hmt-travel-hub.php](staging-source/wp-content/plugins/hmt-travel-hub/includes/class-hmt-travel-hub.php) | `b21dd9e7c999c95a90c1116e9deb5d8faa13dd632a58c2d1d491299c3da32e84` |
| [Business Login WordPress içeriği](staging-source/wp-content/pages/business-login.html) | `a1c11b360dc2abbfce7ed0a568b36515ef35a1eb8d8fc76a5e0718099cdfe9fe` |

### Geri dönüş

Son tıklama düzeltmesini geri almak için staging'de 9967 numaralı sayfanın yalnız `post_content` alanına `/home/hellomyt/HMT-G17C-KAPANIS.NAnAQoUT/business-login.before.html` dosyası aynen yüklenir. Özgün SHA-256 `bf8c6e14ddc6c941084fb46443cf456745981e2a333fea062039b49995c58dd7`. Dosyanın geçerli sürümü aynı dizinde `business-login.after.html`. Böylece dil eşleşmesi, kullanıcılar, yetkiler ve ortak panel korunur. İngilizce girişin tamamı, SEO, Seyahat Merkezi, Directorist, Planlayıcı ve yönetim devri için önceki bölümlerdeki ayrı yedek ve geri dönüş adımları geçerli.

G17C staging kapanış noktası bu kayıttır. Ayrı QA hesabı gerektiren kanıt yukarıda açık bırakıldı. Şehirler, Bartın, canlı site ve Asistan kaynaklarında işlem yapılmadı. G18 başlatılmadı.
