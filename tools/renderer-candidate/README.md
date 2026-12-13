# Ortak Alışveriş adayı · 13 Aralık 2026

**Kurulum onayı bekliyor.** Taban 14819da, kaynak e02e901. Tek geçerli paket `HMT-shopping-14819da-e02e901.tar.gz`. Önceki df4a609 arşivi geri alınan adayın tarihsel kaydıdır. Yeni arşivde 11 mevcut ve 2 yeni dosya var. Yeni SEO dosyası dahil taban özetleri kurulum öncesinde sunucuda doğrulanmalı. Bu turda kurulum, seçenek veya içerik değişikliği yapılmadı.

SHA-256 `d93bfbb0735a540a5784ef2e8293d2727d939efc3940763708c85a6b7256e2b3`

## Hedefli düzeltmeler ve sınırlar

- Ortak sayfa sorgusu hedef dili açıkça verir. PHP 8.3.37 WASM testinde TEST_LANG=tr ve TEST_LANG=en için 1559 ve 5180 seçildi. Eski üst sayfadaki 1561 hedef olmadı. Bunlar verilen eşleştirmelerle yerel testlerdir.
- Öncelik 25 kökte ana sayfa bannerlarını korur. Başarılı ortak çıktı 50'de eski gövdenin yerini alır. 1100'de ortak Alışveriş bannerları için üretilen HTML kontrol edilir. Mevcut entegre akış korunur. Bayburt gerçek TR/EN başlık ve sıra eşitliği kurulumdan sonra kontrol edilecek.
- İmzalı yönetici önizlemesi için doğrulanmış hedef, dil, konu, yetki ve nonce gerekir. Özel önizlemede canonical ve hreflang bastırılır. Yayımlanmış ortak sayfada doğrulanmış fiziksel adres veya kök konu adresi kullanılır. Veri yokken kök SEO kuralları korunur. Onaysız veride noindex sürer. Gerçek Rank Math çıktısı henüz sınanmadı.
- REST için kayıtlı ortak seçim, iki dilde hazır veri, geçerli hedef ve yayın denetlenir. Önizleme tek başına yetki vermez. 65 kaydı taklit eden yerel sorguda gerçek REST geri çağrısı TR/EN üçüncü sayfada 17 kart verdi. Bu test gerçek yüksek hacimli staging kanıtı sağlamaz.
- PHP 8.3.37 ile `bash plugins/hmt-design-center/tests/run-shopping.sh` 37 kontrol geçti. Paket içi 12 PHP lint, JSON, 13 taban ve aday özeti, hata enjeksiyonu sonrası geri dönüş, eşzamanlı sapma kontrolü geçti. Yerel test sunucu kimlik denetimini çalıştırmaz.
- Mevcut staging tabanında gerçek Chrome etkileşimi TR ve EN için 29 → Amasra 3 → Hediyelik Eşya ile 1 → temizleme 29. Adayın gerçek HTTP kabulü açık. Önceki adayın kanıtı ve geri dönüş nedeni [staging kaydında](STAGING-20261213.md).

## Bağlantı ve açıklar

- Tasarım Merkezi, eski gövdeye bağımlı kalmadan seçilen sayfayı Core topic shortcode üzerinden üretir. Ticaret, Directorist ve rehber seçimi doğrulanan isteğe bağlıdır. Banner sırası 1100 sonrası düzenlenir. EN Alışveriş etiketi için ortak sözlük güncellendi.
- Bolu TR 1559 ↔ EN 1561 karşılıklı. Eski EN üst sayfası 1515, Registry EN kökü 5180. Bu yüzden 1561 yalnız SHA-256 doğrulamalı içerik kaynağı. İmzalı hedef TR 1559, EN 5180. Kaynak değişirse yeniden incelemeden özet güncellenmez.
- Her dilde gerçek kaynak okuması 12 kart (8 alışveriş, 4 ilgili), 10 ürün, 9 ilçe. Kapak 1654 dahil 15 yerel medya doğrulandı. Mevcut yazılar yerinde kalır. Salt okunur eşleme yalnız yapılandırılmış metin, bağlantı ve doğrulanmış medya kullanır.
- Yedi bölümün üçünde yerel metin ve görsel eksik (atölyeler, kitabevleri, güvenli alışveriş). Semt pazarında görsel eksik. Directorist yayımlı Bolu + Alışveriş TR aday sayısı 0. İmzalı taslak eksikleri belirtir. Genel iki bölüm yeterli sayılmaz. Yeni ortak yayın açılmadı.
- Bayburt doğrulanmış 7085 ↔ 7087. Konu çifti yok. İmzalı kök hedefi mevcut, veri yokken eski sayfa ve uyarı beklenir. Yeni sayfa oluşturulmaz.
- PHP 8.3.37 WASM lint, bağlam 42, seçim 31, yeni geçiş 13, sözleşme 23 geçti. Son 13 kontrol yerel örnek ve taklit Core çıktısı kullanır. Gerçek TR/EN kaynak okuyucu staging CLI'da dosya kurmadan sınandı. Gerçek imzalı HTTP, görsel ve diğer konuların üretici kabulü açık. Sözleşme kontrolleri üretim kanıtı sağlamaz.

## Yalnız kurulum onayından sonra

Önce staging erişimi ve veritabanı bağlantısı doğrulanmalı. Erişilemiyorsa uygulama durur. Arşivi ve SHA256SUMS dosyasını web kökü dışında özel bir klasöre alın. Python 3 ve sunucudaki PHP 8.3 gerekir.

```bash
sha256sum -c SHA256SUMS &&
tar xzf HMT-shopping-14819da-e02e901.tar.gz &&
cd HMT-shopping-candidate &&
python3 deploy.py --check
```

Onaylı uygulama komutu `python3 deploy.py --apply`. Denetimler tekrar çalışır, özel kaynak yedeği alınır. Yazma, lint, özet veya WordPress yeniden yükleme hatasında yazılmış dosyalar geri alınır. Eşzamanlı dış değişiklikte üzerine yazılmaz. Yerel kopyada hata enjeksiyonu, tam geri alma ve taban sapması sınandı. Veritabanı yedeği değildir.

Gerçek HTTP kontrolü yönetici imzası gerektirir. Panelden Bolu TR/EN açın. Her iki dil geçişinde panel hedefini ve gerçek çıktıyı karşılaştırın. Bayburt için normal kök, sorgulu kök ve imzalı önizlemede iki dilde 31 başlığın sırasını ve iki ana sayfa banner başlığını karşılaştırın. Yedi alan, yerel ürün ve ilçeler, eksik uyarıları, kapak, iki banner, filtre, 15 rehber, footer, SEO, noindex/no-store ve dil bağlantılarını kontrol edin. Eksik içerik, sahte işletme, başka il verisi veya eski gövde tam kabul sayılmaz. Bayburt'ta veri yokken koruma, Bartın'da 29 kart, 7 bölüm, banner sırası ve EN etiketini karşılaştırın. HTTP veya görsel regresyonda aynı paket içinden `python3 deploy.py --restore /home/hellomyt/hmt-deploy-backups/shopping-XXXXXXXX` çalıştırın. Gerçek BACKUP yolunu kullanın. HTTP sonucu otomatik işlem kapsamında değildir.

Diğer 22 üreticiye yayılım için önce bu kabulü tamamlayın. URL değişimi, toplu aktarım ve tasarım editörü kapsam dışı.
