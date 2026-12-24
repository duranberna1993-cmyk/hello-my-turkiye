# HMT canlı üyelik, sponsor ve işletme yönetimi devir kaydı — 25.12.2026 00:04 TRT

## Kesin koruma
- Canlı: hellomyturkiye.com / `hellomyt_yeni` / `wpqu_`. Staging ve Preview bağımlılığı yok. Mevcut 81 il ana sayfası, Türkiye ana sayfası, Şehirler ve kabul edilmiş Bartın/Zonguldak içerikleri/görselleri değiştirilmeyecek.
- PHP CLI 8.3: `/opt/cpanel/ea-php83/root/usr/bin/php`; kullanıcı kontrollü cPanel terminali. Yeni eklenti çoğaltma yok; mevcut modüller güncellenir. Yedek, SHA, --check, lint, --apply, geri alma.
- Gerçek ödeme ve toplu bildirim maili kapalı. Test kayıtları asla yayınlanmaz, gerçek işletme sahipliği verilmez. Kullanıcı ayrıca açıkça onaylamadan Work/Codex kullanılmaz.

## Kurulmuş ve doğrulanan işlevler
- R94–R105: 81 il/81 işletme URL eşleştirmeleri, eski sitemap arşivi, kısa konu adresleri, hazır konu içerikleri için seçici sitemap; son bilinen konu URL 144. Eski URL'ler ilgili yeni hedefe 301; hazır olmayanlar zorla indexlenmez. Eski içerik ve test sayfaları kontrollü arşivlendi.
- R106–R114: Standart ücretsiz, Plus 790 TL/365 gün, dinamik fiyat ve banner fiyat paneli; TR/EN portal `/isletme-uyelikleri/` ve `/en/business-memberships/`. Menü/footer/banner bağlantıları. Ön talepler, yönetici inceleme, test siparişi. Kart tasarımı bordo/altın, kurumsal teklif seçimi; ödeme kapalı. 
- Yerel banner: Hello My Türkiye Öneriyor ücretsiz/editoryal; yeşil 1 aylık (konu 500, il ana 650 TL); Gold 3/6/9/12 indirimli. Kurumsal Gold Türkiye ve Şehirler ayrı. Sağlıkta mevzuata aykırı ücretli reklam kabul edilmez; mevcut sağlık reklam engeli korunur.
- R115: Türkiye ana sayfa ve Şehirler, top/bottom olmak üzere 4 ayrı ulusal banner grubu, 3 Gold kart. Yerel içerik korunmuş.
- R116: özel reklam takvimi, 72 saat geçici ayırma; tarih çakışması, ay sonu, paket süresi ve test/canlı alan ayrımı. Gerçek reklam yayını henüz ödeme doğrulamasına bağlanmamıştır.
- R117: TR/EN karşılıklı çift = tek sahiplik, canonical TR Plus hakları, owner ve süreye bağlı, sahte sahiplik reddi. Gerçek işletme onayı henüz kabul testi yapılmadı.
- R118/B/C: sahipsiz işletme sadece temel isim/kategori/konum ve sahiplenme; onaylı Standart iletişim/adres/harita ve sınırlı görsel; Plus hakları süreli. Sağlık kısıtları korunur.
- R119/B/C: bordo/altın müşteri paneli, gerçek hesap istatistikleri ve tek açılır Directorist yönetim alanı. Test hesabıyla kayıt/giriş/dashboard ve sahiplenme başvurusu gerçek tarayıcıda görüldü. #62414 test sahiplenme reddedildi; gerçek işletme devri yapılmadı.
- R120: yeni işletme TR/EN tek çift, onaya kadar iki kayıt pending; kategori/ilçe eşleştirmesi, test yayını engeli. #62415 TR ve #62416 EN gerçek panelde hazırlandı: pending, restoranlar/restaurants + ilgili alt kategori, Düzce Merkez TR/EN. 
- R121: PayTR iFrame protokolü yerel simülasyon; 19/19 test ve gerçek yönetici paneli kontrolü geçti. Gerçek sağlayıcıya istek, kart veya tahsilat, public callback, gerçek hak yazma yok.
- R122: onaylı ön teklifin sabit tutarı ve aktif ayırması için özel sipariş hazırlığı, immutable geçmiş ve tekrar kontrolü. 10/10. #62411 test Plus 790 TL/365 gün hazır; #62412 Gold 2.850 TL 25.12–24.03.2027 hazırlandı, ayırma serbest bırakıldığında panelin eski/geçersiz gösterdiği doğrulandı. Test ayırması artık serbest.
- R123: yayınlanmış işletme için doğrudan native müşteri düzenleme/yayından düşme engellendi. Özel inceleme modülü: doğrulanmış sahip, iki dil, adres/telefon/site/WhatsApp/sosyal ve açıklamalar; onaydan önce yayın korunur; yönetici onayı atomik. 8/8; runtime native yayın düzenleme reddi ve yeni pending kayıt korunması geçti.
- R124: ayni inceleme akışına 7 günlük çalışma saatleri ve özel fotoğraf kuyruğu eklendi. JPEG/PNG/WebP, 3MB/adet, 12 MP üst sınır, Standart 1/Plus mevcut hak en fazla 5; özel sunucu dizininde onay bekler, sadece yönetici nonce kontrollü önizler. Onayda en fazla 1600px medya ve TR/EN galerisi, eski dosyalar silinmez, eski aktif medya metası talep geçmişinde. 15/15 ve runtime geçti. Gerçek fotoğraf yükleme, gerçek sahipten değişiklik gönderme/onaylama henüz test edilmedi. Test hesapları gerçek kayıtla eşleştirilmez.

## R120–R124 kurulum sürümleri
| Sürüm | GitHub commit (install/ altında) | Başarı | Geri alma yedeği |
|---|---|---|---|
| R120 | c97c148f24ed5925da9935cd7b968528d2ca0622 | 5/5 + TR/EN pending | HMT-R120-NEW-BUSINESS.9tCxy3xU |
| R121 | 03e7bbca7fa47c32346c2337d4f124f12a9518fa | 19/19 + panel | HMT-R121-PAYTR-PREFLIGHT.SvqUBYBB |
| R122 | 9e1bdb25fefbd0cd5cadc80f022a79389e8f4761 | 10/10 + iki hazırlık, serbest bırakma | HMT-R122-PAYMENT-SNAPSHOTS.HKgjsrtA |
| R123 | d082db08d666fe5825d97af24b502e2f7c5bdf50 | 8/8 + yayın koruması | HMT-R123-PROFILE-REVIEW.HiJEQtBT |
| R124 | 0daf3afba5781ba857e2abb6354a702d74af50d8 | 15/15 + runtime | HMT-R124-PROFILE-MEDIA.jYS199LI |

Kurulu güncel SHA-256:
- hmt-isletme-sahiplenme/includes/membership-commerce.php: 7dff24b3ecb22cd06f8a070b4a72fb78d8f86971b61cc0cb4b7f0585c581ed38
- hmt-isletme-sahiplenme/includes/paytr-preflight.php: 55bc4ab480078e41a7ee2a14f25085e708c993e239decdb386c80f8802048155
- hmt-isletme-sahiplenme/includes/membership-portal.php: fff20e1ac6f6217775966efeb723248ec706ecd99f4feca5ae727cd72b5850e4
- hmt-isletme-sahiplenme/includes/profile-review.php: 2e5b77a47eb6e448b86823bbf33d86bebf728d22d88b8b28b4a6e29df890675f
- mu-plugins/hmt-business-ownership-r20.php: 6a42494288f3f9dd020ddea0c841cc54c82094594aea64ed11217d40f8b6936f
- hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php: a419f8ea8fca6684fa1bb2a2796103ea0cab2ae156c92a02673ec574b3b12831
- hmt-directorist-konu-senkronu/new-business-review.php: 876c92097af8591038dd28f7b3bd1073dce1fccdb62c69083419499cc379ed0c

## Devam sırası — henüz tamamlanmadı
1. PayTR mağaza ve vergi/20-B uygunluğunun kesinleştirilmesi. Kimlik/anahtarları sohbete yazdırma; güvenli sunucu ayarı. Gerçek para çekimi için ayrıca açık onay ve provider kabulü.
2. Gerçek sandbox iFrame token isteği ve doğrulanmış callback, tek seferlik sipariş işleme, retry/idempotency, exact tutar/para birimi/sipariş/fingerprint, no-installment. İmza ve sağlayıcıdan gerçek sonuç olmadan hak verme yok. (R121 yalnız yerel protokol simülasyonu; R122 preflight sipariş, gerçek tahsilata hazır diye sunulmaz.) 
3. Doğrulanmış ödeme sonrası TR kanonik Plus owner/start/expiry/active set ve çift yansıtma; banner için geçerli ayırmayı atomik kesinleştirme, ödeme/reklam tarihi, doğrulanmış reklam materyali, renderer entegrasyonu, iade/iptal ve muhasebe. Mevcut R116 legacy paid save kilidi kaldırılmadan bu işlev güvenli tamamlanmalı.
4. Gerçek doğrulanmış sahip üzerinde R117/R120/R123/R124 kabul: iki dil tutarlılığı, yayın durumu korunması, onay/ret, kullanıcı yetkisi, saat ve fotoğraf önizleme/onay, eski medya ve SEO korunması. Test işletmesini yayınlayarak kabul yapma. Gerçek test hesabına gerçek işletme devretme.
5. Mail: kullanıcı talebi üzere toplu bildirim kapalı; güvenli SMTP, e-posta doğrulaması, sınırlı işlem bildirimleri, teslim denemesi ve spam/hosting sınırı; gerçek mail açılmadan ayrı onay. R123/R124 halen geçici mail korumasının aktif olmasını gerektiriyor, kalıcı bildirim mimarisinde bunu uygun şekilde ele al.
6. Yönetici tarafından test kayıtlarının arşivlenmesi, mevcut ticari sayfaların gerçek HTTP/oturumlu kabulü, sözleşmeler ve fiyat vergisi kesinleşmesi. Ziyaretçi tarafı dış arama kopyası eski olabiliyor; güncel canlı kabul yerine geçmez. 
7. İçerik fazına dönüldüğünde hazır 81 il ana sayfa, Türkiye/Şehirler, Bartın/Zonguldak ve kabul edilen alt sayfalar değişmez; Bolu/Düzce eksik verileri merkezi veri sistemi üzerinden tamamlanır.

Bu belge bir kurulum paketi veya tamamlanmış PayTR geçişi değildir. Kaynak/kurulum dosyaları bu branch'te bulunur; sunucuda yukarıda doğrulanan aşamalar dışında değişiklik yapılmamıştır.
