# Türkiye ana sayfası V2 · Staging görsel inceleme · 5 Aralık 2026

Dayanak: `e58de51574fbbc90182523103d1636bb714af2e7`, [V1 teknik kayıt](KABUL.md). V1 görseli reddedildi. V2 kullanıcı görsel onayı bekliyor.

- TR/EN açılış, ulusal keşif ve mevsim kartları, editoryal bölümler, öne çıkan şehir, yolculuk, asistan, çağrı ve footer düzeni güncellendi. 14 fotoğraf iki dilde mevcut medya kütüphanesinden yüklendi. Şehirler’de sekiz ulusal bölüm çapası doğrulandı. Tatil Planlayıcı ulusal kartı etkin bağlantı içermiyor. Bilet.com iki hizmette mevcut ortaklık girişini kullanıyor.
- Gerçek Chrome 320, 390, 768, 1440 px TR/EN: 8/8 genişlikte yatay taşma yok. Keşif sütunları 1/1/2/3. Bordo slogan bandında dil seçimi. EN→TR gerçek tıklama `/?lang=tr` ile TR’ye ulaştı ve TR canonical kök adres olarak kaldı. TR→EN gerçek tıklama ve footer etiket kontrastı doğrulandı. Anonim masaüstü tam sayfa görselleri fotoğraflar ve harita yüklendikten sonra alındı.
- Ana sayfada üst ve altta birer altın aylık sponsor. İki işletme TR/EN eşleşti ve örnek olarak işaretlendi. Şehirler kontrolünde ortak renderer iki alanda üçer kart üretmeye devam etti. Ödeme, sözleşme ve işletme kayıtları değiştirilmedi.
- Bir asistan örneğine gerçek tıklama mevcut formu açtı, soruyu gönderdi ve mevcut sistem yanıt döndürdü. Bu soru için doğrulanmış öneri bulunamadı. Diğer örnekler ve serbest metin aynı mevcut formu kullanıyor. Ayrı sorgu gönderilmedi. Harita bileşeni ve V1 arama işlevi korundu.
- Tasarım Merkezi seçenekleri aynı kayıt altında. Metin, medya adresi, bölüm görünürlüğü ve sırası ile doğrulanmış öne çıkan il seçimi mevcut. Kabul sırasında yönetim ayarı kaydedilmedi.

| Kaynak | Önceki SHA-256 | Kurulu SHA-256 |
| --- | --- | --- |
| `hmt-shared-design-shell/includes/home.php` | `8fdebc560f2fab589f2ac85f4a532d6649a8d22ebd81c805dc92494c64fef8eb` | `77761ffd8a1e68924dceea09a592e344f2d046571bd19c1ab912867b019adfb5` |
| `hmt-shared-design-shell/assets/home.css` | `59fff73138cac9bd5d61caad5d07d5ebf468a362d20c0b6efdd8059288587b24` | `ccc3ef9c690ae643c21a211b013d02d3b5b20822f0ec9246fa93c7f13efae9de` |
| `hmt-central-banner/hmt-central-banner.php` | `d56fbce0f6135af3f31b0c1346154d583973c4266c3b36cd43141ad73560f611` | `60dc28443b8057729dd34122cf2bdd89f86d1ebbd3e6527b071a772715e1bba9` |

Geri dönüş: `/home/hellomyt/HMT-HOME-V2.G0NpfwMZ/before/` dizininde üç orijinal dosya bulunuyor. Yalnız `/home/hellomyt/public_html/hmt-test/wp-content/plugins/` altında karşılık gelen dosyaları izinlerini koruyarak geri yükle ve önceki hash’leri doğrula. İki PHP dosyası kurulumda sözdizimi kontrolünü geçti. Veritabanı ve canlı siteye yazım yapılmadı.

Chrome tam sayfa JPEG SHA-256: TR `dec2354b3752d5aaca53a60aff4d23518777db6f2905413eb23cbd7a2fee3692`, EN `fdd53032ef7d8ec7afc7d18a07685b9fc1ab8d105bcbe5046215d742f0f6e130`.
