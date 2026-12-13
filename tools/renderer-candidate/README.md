# Ortak Alışveriş adayı · 13 Aralık 2026

Kurulmadı. Taban 14819da, kaynak df4a609. 10 mevcut dosya ve iki yeni dosya. Taban özetleri staging'de salt okunur eşleşti. Mevcut seçenekler, içerikler, URL'ler ve veritabanı değişmez. Önceki OpenCode değişiklikleri dahil.

## Bağlantı ve açıklar

- Tasarım Merkezi, eski gövdeye bağımlı kalmadan seçilen sayfayı Core topic shortcode üzerinden üretir. Ticaret, Directorist ve rehber seçimi doğrulanan isteğe bağlıdır. Banner sırası 1100 sonrası düzenlenir. EN Alışveriş etiketi için ortak sözlük güncellendi.
- Bolu TR 1559 ↔ EN 1561 karşılıklı. Eski EN üst sayfası 1515, Registry EN kökü 5180. Bu yüzden 1561 yalnız SHA-256 doğrulamalı içerik kaynağı. İmzalı hedef TR 1559, EN 5180. Kaynak değişirse yeniden incelemeden özet güncellenmez.
- Her dilde gerçek kaynak okuması 12 kart (8 alışveriş, 4 ilgili), 10 ürün, 9 ilçe. Kapak 1654 dahil 15 yerel medya doğrulandı. Mevcut yazılar yerinde kalır. Salt okunur eşleme yalnız yapılandırılmış metin, bağlantı ve doğrulanmış medya kullanır.
- Yedi bölümün üçünde yerel metin ve görsel eksik (atölyeler, kitabevleri, güvenli alışveriş). Semt pazarında görsel eksik. Directorist yayımlı Bolu + Alışveriş TR aday sayısı 0. İmzalı taslak eksikleri belirtir. Genel iki bölüm yeterli sayılmaz. Yeni ortak yayın açılmadı.
- Bayburt doğrulanmış 7085 ↔ 7087. Konu çifti yok. İmzalı kök hedefi mevcut, veri yokken eski sayfa ve uyarı beklenir. Yeni sayfa oluşturulmaz.
- PHP 8.3.37 WASM lint, bağlam 42, seçim 31, yeni geçiş 13, sözleşme 23 geçti. Son 13 kontrol yerel örnek ve taklit Core çıktısı kullanır. Gerçek TR/EN kaynak okuyucu staging CLI'da dosya kurmadan sınandı. Gerçek imzalı HTTP, görsel ve diğer konuların üretici kabulü açık. Sözleşme kontrolleri üretim kanıtı sağlamaz.

## Yalnız kurulum onayından sonra

Arşivi ve SHA256SUMS dosyasını web kökü dışında özel bir klasöre alın. Python 3 ve sunucudaki PHP 8.3 gerekir.

```bash
sha256sum -c SHA256SUMS &&
tar xzf HMT-shopping-14819da-df4a609.tar.gz &&
cd HMT-shopping-candidate &&
python3 deploy.py --check
```

Onaylı uygulama komutu `python3 deploy.py --apply`. Denetimler tekrar çalışır, özel kaynak yedeği alınır. Yazma, lint, özet veya WordPress yeniden yükleme hatasında yazılmış dosyalar geri alınır. Eşzamanlı dış değişiklikte üzerine yazılmaz. Yerel kopyada hata enjeksiyonu, tam geri alma ve taban sapması sınandı. Veritabanı yedeği değildir.

Gerçek HTTP kontrolü yönetici imzası gerektirir. Panelden Bolu TR/EN açın. Yedi alan, yerel ürün ve ilçeler, eksik uyarıları, kapak, iki banner, filtre, 15 rehber, footer, SEO, noindex/no-store ve dil bağlantılarını kontrol edin. Eksik içerik, sahte işletme, başka il verisi veya eski gövde tam kabul sayılmaz. Bayburt'ta veri yokken koruma, Bartın'da 29 kart, 7 bölüm, banner sırası ve EN etiketini karşılaştırın. HTTP veya görsel regresyonda aynı paket içinden `python3 deploy.py --restore /home/hellomyt/hmt-deploy-backups/shopping-XXXXXXXX` çalıştırın. Gerçek BACKUP yolunu kullanın. HTTP sonucu otomatik işlem kapsamında değildir.

Diğer 22 üreticiye yayılım için önce bu kabulü tamamlayın. URL değişimi, toplu aktarım ve tasarım editörü kapsam dışı.
