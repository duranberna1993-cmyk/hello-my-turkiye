# HMT Zonguldak Alışveriş — Native Editorial Bridge 0.1.12
**Tarih:** 24 Kasım 2026 · **Ortam:** yalnız `/hmt-test` · **Durum:** WordPress kuruldu, kaynak/HTML testleri geçti; görsel tarayıcı kabulü tamamlanmadı.

## Neden bu yöntem?
Core `hmt-integrated-pilot.php` ilk WordPress sayfa içeriğini `topic_route_content()` ile değiştirdiği için #6984 sayfasına HTML eklemek `?hmt_konu=shopping` görünümünü güvenli biçimde güncellemiyordu. Orijinal `hmt-shopping-zonguldak` 0.2.0 eklentisi korundu. Yeni köprü, yalnız Zonguldak TR shopping adresinin sunucuda tamamlanan HTML'sindeki **tek gerçek hero** öğesini, sınırlı çıktı tamponlama ile değiştiriyor. Beklenen DOM sabiti veya medya bulunmazsa içerik olduğu gibi bırakılır. Bu bir JS sonradan-yama katmanı değildir.

## WP aktif eklentiler (doğrulandı)
- `hmt-central-core` v5.3.5 — korundu.
- `hmt-design-center` v1.6.1 — korundu.
- `hmt-shopping-zonguldak` v0.2.0 — korundu, etkin.
- `hmt-shopping-native-bridge` **v0.1.12** — WordPress testine ZIP ile yüklendi, etkin.

## Alışveriş tasarımı
- Giriş kullanıcı tarafından sağlanan medya **#9821** (2048×1149) kullanır: `hmt-zonguldak-shopping-giris-kullanici-pexels-37077190.jpg`.
- Giriş: `HELLO MY TÜRKİYE · ZONGULDAK`; tek H1 `Zonguldak Alışveriş Rehberi`; açıklama `Çarşıların renkleri, ustaların emeği, Karadeniz’in yöresel ürünleri`.
- Giriş bağlantıları: `İşletmeleri keşfet` -> gerçek `#hmtfood-list` veya bu hedef yoksa işletme başlığının hemen önüne eklenen ankraj; `İşletmeni tanıt` -> `/hmt-test/iletisim/`.
- Tienne font, bordo `#A3263A`, krem `#FFF8F4`, işletme kartları için gerçek `hmtfood__card` sınıfları, `hmtshop-cta` alanı için bordo tanıtım, `hmtfood__supplement` için ziyaretçi görünümünden gizleme ve Tasarım Merkezi 1.6.1 SVG `bag/cart/shop/gift` motifleri eklendi.
- Üstteki jenerik tema H1 `Zonguldak`, yalnız bu topic üzerinde ve yalnız tek kesin eşleşmeyle kaldırıldı; tekrarlı `Zonguldak Alışveriş Rehberi` H2 kaldırıldı.
- Bütün orijinal işletme kartları, bannerlar, 8 ilçe rehberi, alt gezinme ve footer korundu.

## SEO
- Rank Math title/description, OG ve Twitter görselleri için shopping sınırlandırılmış PHP filtreleri; `CollectionPage` JSON-LD.
- Gerçek WordPress ilk HTML çıktısında OG resim #9821; CollectionPage JSON-LD bulundu.
- **`nofollow, noindex`** test ortamının mevcut ayarı olarak korundu. Canlı SEO/Google sıralama ve Rank Math focus alanı değiştirilmedi.

## Denetlenmiş sonuçlar
- `/hmt-test/sehirler/zonguldak/?hmt_konu=shopping` HTTP **200**, tam **bir H1** (`Zonguldak Alışveriş Rehberi`), **30 başlık**, 1.375 kelime; eksik alt **0**; geçici tanılama başlığı **0**. `Devrek Bastonevi`, `Aynur Abla`, `Hafize Ana` isimleri ve ilçe başlığı HTML'de korunmuş.
- `?hmt_konu=restaurants`, `holiday_planner`, `education` HTTP **200**; shopping başlığı bu sayfalara taşınmadı.
- `/hmt-test/iletisim/`, `/hmt-test/listeleme-ekle/`, `/hmt-test/sign-in-2/` HTTP **200**. **Gerçek buton tıklaması yapılmadı.**
- WordPress ekran görüntüsü servisi masaüstü **1440 px** ve mobil **390 px** için `status=ready` bildirdi; ancak görüntüler araç üzerinden açılıp incelenemedi. **Tam görsel kabul yapıldı denilmez.**
- İki `Yerel İşletme Seçkisi` başlığı HTML'de var; bunlar farklı mevcut banner/seçki alanlarıyla ilişkili olduğu için bannerların silinmesi riskine karşı korunmuştur. Bunların görsel tekrar problemi hâlâ ayrıca kontrol edilmeli.
- `hmtfood__supplement` içeriği PHP'de silinmedi; CSS ile ziyaretçiden gizleniyor. Ham HTML kaynak metninde kalır.
- Fotoğraf görsel uyumu, mobil taşma/hover ve gerçek browser CTA tıklaması henüz kabul testinden geçmedi.

## Eski kod ve geri alma
- Kaynak zip bu konuşmanın çalışma alanında `hmt-shopping-native-bridge-0.1.12.zip` olarak oluşturuldu; ana dosya `hmt-shopping-native-bridge/hmt-shopping-native-bridge.php`; stil dosyası `hmt-shopping-native-bridge/assets/shop-native.css`.
- Geri alma: **yalnız `HMT Zonguldak Alışveriş — Native Editorial Bridge` eklentisini devre dışı bırak**. Core, Tasarım Merkezi ve eski shopping 0.2.0 aktif kalmalı.
- #6984 içeriğine kod eklenmedi. Canlı siteye dağıtım yapılmadı.

## Görsel kabulde özellikle bakılacaklar
1. Kullanıcının gerçek #9821 fotoğrafı, girişte istenen slogan, Tienne ve iki CTA.
2. Eski genel sayfa girişi ile yeni hero çakışıyor mu?
3. `Zonguldak’ın Alışveriş İşletmeleri` kartlarının krem görünmesi ve `YEREL ESNAFA DESTEK` alanının bordo olması.
4. Altı çizgisiz bağlantılar; kaynak açıklaması ziyaretçide görünmemesi.
5. Masaüstü 1440, tablet 768, mobil 390; bannerlar, animasyonlar, işletme listesi ve tüm tıklamalar.
