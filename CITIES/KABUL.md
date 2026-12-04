# Şehirler TR/EN staging kabul ve geri dönüş kaydı

Bağımsız Şehirler görevi. G17C kapanış referansı `a6774a67d507a5875174cb7cb245e8ec5d8eaab7`. Kapsam [Şehirler TR 1738](https://staging.hellomyturkiye.com/sehirler/) ve [Cities EN 1519](https://staging.hellomyturkiye.com/en/cities/). Kullanıcı görsel onayı bekleniyor.

- Central Core'un onaylı üst menüsü ve footer üreticisi iki sayfada kullanılıyor. Arama ortak footer içinde. Menüdeki beş hedef her iki dilde gerçek sayfa kimliklerine bağlı: `at-sehir-sec`, `at-bolgeler`, `at-mevsimler`, `at-ulasim`, `at-harita`. Ortak footer köprüsü yasal ve hızlı erişim bağlantılarını ekliyor. EN Business Login `/en/business-login/` adresine bağlı.
- Merkezî Banner aynı kart ve yerleşim üreticisini `turkiye/home/top|bottom` kapsamıyla kullanıyor. Ulusal işletme ataması bulunmadığından 3+3 yuva mevcut boş kart düzenini kullanıyor. Ücretsiz kayıt mevcut yerelleştirilmiş listeleme formuna, sponsor/tanıtım mevcut iletişim sayfasına bağlı.
- Başlık ve kartlarda Tasarım Merkezi'nin mevcut flourish, compass ve rosette varlıkları kullanılıyor. Alt banner → `[hmt_central_map]` → ortak footer sırası korunuyor. Harita kaynakları, lisansı ve yapılandırması değiştirilmedi. 15 konu alanı eklenmedi.
- Veritabanı sayfa kayıtlarına ve Polylang ilişkilerine yazma yapılmadı. Özgün başlıklar, gövde içeriği ve görseller mevcut post içeriğinden okunuyor. Canlı siteye, diğer sayfalara, işletme kayıtlarına ve Asistan'a işlem yapılmadı.

## Gerçek kabul

| Kontrol | Gözlenen sonuç |
| --- | --- |
| Chrome TR ve EN, 320/390/768/1440 px | 8 ölçüm. Her birinde `clientWidth = scrollWidth` (sırasıyla 305/375/753/1425 px). Beş bölüm ankrajı, footer içindeki arama, üç yasal bağlantı, 81 şehir seçeneği, 7 bölge, 12 destinasyon ve 3+3 banner yuvası gözlendi. Ortak menü ve footer Tienne ile render edildi. |
| Gerçek arama | Ankara sorgusu TR `/?s=Ankara`, EN `/en/?s=Ankara` adresine ulaştı. |
| Şehir seçici | TR Ankara seçimi düğme üzerinden `/sehirler/ankara/` adresine ulaştı. EN için 81 hedefin varlığı kontrol edildi. |
| Dil | Üst menüden TR → EN gerçek tıklama, footer'dan EN → TR klavyeyle etkinleştirme başarılı. |
| Harita | Her iki dilde mevcut iframe 81/81 şehir yükledi. TR yakınlaştırma düğmesi Chrome'da tıklandı. |
| Banner ve footer | 12 TR/EN banner bağlantısı DOM'da kontrol edildi. EN tanıtım kartı tıklaması `/en/contact-us/` adresine ulaştı. TR/EN ücretsiz kayıt ve EN Business Login anonim HTTPS 200 döndü. Form veya oturum açma işlemi gönderilmedi. |
| SEO, anonim HTTPS | Önceki anonim yanıtla karşılaştırmada sayfa başlıkları ve 30/30 SEO etiketi her dilde aynı. Canonical, karşılıklı hreflang, robots ve paylaşım alanları dahil. |
| Kurulum | Değişen 7 dosyanın kurulum öncesi ve sonrası SHA-256 değerleri eşleşti. 6 PHP dosyası ve son EN giriş düzeltmesi PHP lint kontrolünden geçti. |

## SHA-256 ve geri dönüş

Aşağıdaki yollar staging `wp-content/plugins/` köküne göredir. GitHub'da kurulu dosyalar `CITIES/staging-source/wp-content/plugins/` altında.

| Dosya | Kurulu SHA-256 | Bu düzeltme öncesi SHA-256 |
| --- | --- | --- |
| `hmt-central-core/modules/integrated-pilot/includes/motion-city.php` | `98f59ccb2eaca3c3fe5377da87ba9ae1382be4e5b40ef9344d2ed3691cbc5647` | `5fe2853d71ebd4fc7f032946c91ef1c10c5e2a30a086eb986932509ed54a9a0e` |
| `hmt-shared-design-shell/includes/cities.php` | `9e043c78370c00267c9ec5d5e6530ce2105ec3b50549bda535ad4e6c02bf144e` | `b2e1ed1b7ee6c7d12a5b157b76e3017ac1e57babe8668f2106967ea8f7af084c` |
| `hmt-footer-bridge/hmt-footer-bridge.php` | `bf5e62028ab7f77a36c3da3bdc52a3e255012636149c83d35d1135c46f0bc1d4` | `1fbfe8065e800f2c5157a792c52ab58e295c98b1ac8a1b21dfdbfd943f41c9b4` |
| `hmt-places-fullwidth/hmt-places-fullwidth.php` | `811bd9c790ec2084e785b40d5e0c2ecfc0ce0d23f929c460a38fc0159b0e4ce2` | `78bcfe592112956bcbf79317ea450a00f3fe6e60d993cd35bd868d8bbc4edaf5` |
| `hmt-shared-design-shell/assets/cities.css` | `6e60544ceaf71542e7a213e10bdd6c5e1458e779899900af2b046b91b289a161` | `dcae02d0ed3cf3134e68ce2e41d2462ab7f689772b14b31cb9da3aecb3727cb3` |
| `hmt-shared-design-shell/hmt-shared-design-shell.php` | `63821cca8044870b4bebea506b8f0851cb78fd20491dcbc518178199b31697ec` | `0a672529612fd3b4ec7291350fdc4650ba22ad24a2b901d6d6fddc027fbd3c2a` |
| `hmt-central-banner/hmt-central-banner.php` | `c30159eda4b9fae9994aba48544fc9adc8f5468961c4aa809981ba7105da0a99` | `e75150d8808403fd9033639c04237d3be20535c3b7620958bc554d966ec7cab4` |
| `hmt-shared-design-shell/assets/cities.js` (değişmedi) | `c930c2b40aa4d9668a3a648572b7cdd712d35629f62f2a86d26963e5de400b15` | Aynı |

**Son düzeltmeyi geri alma.** Sunucu yedek klasörü `/home/hellomyt/HMT-CITIES-TR-EN.S8PPjTa2/`. Tablodaki ilk yedi satır sırasıyla `before-cities-rev2-0`–`before-cities-rev2-6` yedeğine karşılık gelir. Dosya hash'ini karşılaştır, yalnız staging eklenti yoluna aynı dizinde geçici dosyayla atomik olarak geri yükle. İlk Şehirler kurulumunun GitHub referansı `1200c438cde193fe00b067f6ea42a905658746a3`. O kayıtta zaten bulunan dört kurulu dosyanın önceki kopyaları bu referansta. Diğer üçü `CITIES/rollback/before-design-alignment/` altında.

**Şehirler dönüşümünün tamamını geri alma.** Önce yukarıdaki adımla son düzeltmeyi geri al. Sonra `CITIES/rollback/shell-before.php` ve `banner-before.php` kopyalarını ilgili eklenti girişlerine geri yükle. Bunların SHA-256 değerleri sırasıyla `1e8718b999be3b6ecfb5274ab5f9bb9065a5459bda86b617d9acc240a43d8cb7` ve `c826afc45a523fd44c4ed11556c34ae631406108c8d5be206f0debc995566629`. Ardından Şehirler için eklenen `includes/cities.php`, `assets/cities.css`, `assets/cities.js` dosyalarını eklenti dışına taşı. Veritabanı değişikliği gerekmez.

Özgün içerik ve sayfa meta/Polylang yedekleri özel sunucu klasöründe saklanır. `tr-page.json` SHA-256 `7e969a7457ffb511e170bf407024902cd911813e05b90135e7b13f98d7038eec`, `en-page.json` SHA-256 `f414df9ed1e370d4ddaf2b8e5e9bafa2d4802975f31dd721595f51cc6ebb875f`. Özgün `tr-content.html`, `en-content.html` ile SEO başlangıç çıktıları `tr-head-before.json` ve `en-head-before.json` aynı klasördedir.
