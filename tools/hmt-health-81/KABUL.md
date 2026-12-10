# HMT Sağlık ailesi · Staging ve teknik devir

11 Aralık 2026

## Kaynak ve kurulum

- GitHub çalışma dalı `dev/hmt-health-81`. Staging’deki kaynak commit’i [3ca229f](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/3ca229f66d9a94058f079bbe311d86f16f3a48f2).
- Başlangıç paketi TUR15A arşiv SHA-256 değeri `67318a375dd37450098894a67bd92a97d2314c5483ba4e43d1bc2c73a93f5c24`. Kurulu sağlık PHP’si `6d541b8457f42bbb957056b8ab3f0663440430401aca1f050354a58d9fcd54a1` paketteki kaynakla eşleşti.
- Son kurulum dizini `staging teslim dizini`. Geri dönüş kopyası bu dizindeki `BACKUP-original`. Kurulum ve izin geri dönüş betikleri [7521f87](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/7521f87cf205d5d04104ea734bf55b588c8f53db) ile güncellendi. Geri dönüş komutu bu dizinde `bash geri-al.sh`.
- Staging önkoşulları, PHP 8.3.37/DOM, dokuz kurulu kaynak özeti ve WordPress açılışı doğrulandı. Önceki adayın gerçek geri dönüşü başlangıç özetleriyle eşleşti.
- Dokuz değişen dosya `CHANGED.txt` içinde. WordPress eklenti dizininde yeni dosya oluşturulmadı. Paketteki değişmeyen veri ve PHP bağımlılıkları yerel testi kolaylaştırır.
- Canlı WordPress dosyaları ve Tatil Planlayıcı kurulum kapsamı dışında kaldı. Ortak JavaScript’in eski dosya izni `BACKUP-original/hmt-food-js.mode` dosyasında kayıtlıdır.

## Ölçülen sonuçlar

| Sayfa | TR HTTP | EN HTTP | TR ve EN işletme kartı |
| --- | --- | --- | --- |
| Sağlık & Yaşam | 200 | 200 | Genel rehber |
| Eczaneler | 200 | 200 | 17 / 17 |
| Özel Klinikler | 200 | 200 | 7 / 7 |
| Diş Sağlığı | 200 | 200 | 12 / 12 |
| Psikoloji | 200 | 200 | 13 / 13 |
| Optikler | 200 | 200 | 17 / 17 |
| İşitme Cihazları | 200 | 200 | 5 / 5 |
| Medikal Ürünler | 200 | 200 | 5 / 5 |

HTTP denetiminde 16 sayfada giriş ve footer bulundu. Son değişiklikten etkilenen yedi yanıt tekrar ölçüldü. Sağlık ana sayfası ve ölçülen diğer alt sayfalarda üst ve alt bannerlarda üçer alan doğrulandı. Medikal EN ilk istekte zaman aşımına uğradı ve sonraki istekte 200 döndü. Hreflang, OG görsel etiketi, Twitter görsel etiketi ve JSON-LD 16 yanıtta mevcuttu. Canonical etiketi dört TUR15A arşiv yanıtında ve son staging denetimlerinde bulunmadı. Özel Klinikler TR’nin normal Chrome adresinde de aynı durum görüldü. Canonical kabulü açık.

Oturumsuz Chrome, 1.363 piksel genişlikte Konaklama ve Restoranlar referanslarıyla Özel Klinikler TR/EN ve Diş Sağlığı TR/EN ücretsiz kartlarında 415 piksel genişlik, 384 piksel metin alanı, 13 piksel köşe yarıçapı, aynı arka plan rengi ve Tienne hesaplanan yazı ailesini gösterdi. Klinik girişinde metin başlangıcı 175 pikselden 80 piksele geldi. Bu ölçümlerde yatay taşma gözlenmedi. Ortak filtre betiğinin dosya izni 0600 iken HTTP 403 döndü. Staging izni 0644 yapıldı ve aynı SHA-256 değerli betik HTTP 200 döndü. Chrome’da Amasra seçimi Klinikler TR’de 7, Diş Sağlığı EN’de 12 Merkez kartını gizledi. Tümü seçimi kartları geri getirdi.

Directorist’in mevcut ortak sağlayıcısı Bartın’da bu yedi sağlık konusu için 0 yayımlanmış birincil kayıt döndürdü. Mevcut katalog kartları ve adla sahiplenme başvurusu korundu. Gerçek Directorist kimliği olan kartlar için ortak sağlayıcı ve sahiplenme akışı kullanılıyor. Bartın sağlık için Directorist kimliğine bağlı sahiplenme mevcut veriyle ölçülemedi. İlk taramada 150/152 bağlantı katalog adıyla eşleşti. Diğer iki bağlantı aynı optik kaydının TR/EN sürümleriydi. Ampersand URL kodlaması düzeltildikten sonra iki dilde de tam kayıt adı doğrulandı.

## Yerel mimari ve geçmiş kanıtlar

- `php test-local.php payload/plugins` komutuyla 1.296 il/konu/dil eşleşmesi ve bozuk veya eksik bağlam kontrolleri geçti. Ayrı Ankara ve Sinop örnekleriyle konu başına JSON okuma, veri yalıtımı ve hatalı eşleşme reddi doğrulandı. Bu testler 81 ilde içerik yayını yapıldığını göstermez.
- Yerel Chromium’da klinik ve diş için sabit HTML örnekleri, mevcut CSS ve ortak JavaScript ile 320, 375, 768, 1024 ve 1440 pikselde sınandı. İki düzende de kart taşması görülmedi, ilçe seçimi ve sıfırlama çalıştı. Bu ölçümler staging’in 16 sayfalık tam tarayıcı kabulüne dahil edilmedi.
- İlgili mevcut PHP renderer testinde yedi konu geçti. Medikal banner sıralama iddiası hem doğrulanmış TUR15A kaynağında hem bu sürümde aynı noktada başarısız oldu.
- Eski ortak kart ön denetiminde 4.448 yerel Chromium ölçümünde hata raporlanmamış. Eski denetim Sağlık sayfalarını içermiyordu. TUR15 staging paketi 22 kaynak için karşılaştırma betiğini ve TUR15A ayrı kabulü dört başarılı HTTP sonucunu içeriyor. Alışveriş arşivindeki 16 satırlık koruma listesi kontrol edildi. Proje özetindeki 79/79, 115/115 ve 29/29 sayıları erişilen arşivlerde bağımsız kabul çıktısı olarak doğrulanamadı.

Tam tarayıcı kabulü açık. 16 sayfanın beş istenen genişlikteki ve iki oturum durumundaki matrisi tamamlanmadı. Tarayıcı bağlantısında navigasyon zaman aşımları görüldü. Eldeki HTTP sonuçları görsel veya etkileşim kabulü yerine kullanılmadı.
