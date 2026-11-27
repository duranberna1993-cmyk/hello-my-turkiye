# Zonguldak ana sayfa TR/EN · 1.0.3 inceleme adayı

Kaynak `plugins (1).zip` içindeki Ana Sayfa 1.0.2 ve Merkezi Banner 0.4.4. Üç değişen giriş dosyasının tam SHA-256 değerleri cPanel üzerinden kurulu staging ile karşılaştırıldı. `candidate.patch`, eklenti klasörlerini içeren **izole bir kopyanın** köküne uygulanır. Uygulamadan önce `original.sha256`, sonra `candidate.sha256` doğrulanır. Paket doğrudan WordPress'e kurulmaz.

- 6984 için kurulu Core başlığında, bugün inline JavaScript'in sonradan seçtiği fotoğraf, ölçü, slogan, açıklama ve CTA ilk HTML'de üretilir. Program aynı öğeleri göreceği için WordPress ham içerik bloğu bu adaydan çıkarılmadı.
- 6985 yalnız karşılıklı Polylang eşleşmesi ve kesin staging kök yoluyla etkinleşebilir. EN içerik, affiliate ve rehber navigasyonu korunur. Vitrinler mevcut Merkezi Banner kipini ve satırlarını kullanır. İngilizce çerçeve metni, SSS ve CTA eklenir. Mevcut İngilizce işletme verisi tercüme edilmiş sayılmaz.
- Gerçek staging'de yayımlanan ortak işletme girişi var, fakat Polylang'da yayımlanmış EN karşılığı bulunamadı. Aday bunu uydurmadan ortak girişe bağlar.
- Banner PHP eklenti başlığı 0.4.5. Mevcut fotoğraf eşitleme revizyon sabiti 0.4.4 olarak kalır, böylece aday fotoğraflar için yeniden eşitlemeyi tetiklemez.
- `check-home.php`, adayın uygulanmış eklenti kökü ve arşivdeki Core `motion-city.php` yolu ile çalışır. Test gerçek başlık renderer'ını ve aday fonksiyonları PHP 8.3'te çalıştırır. WordPress veri okuma fonksiyonları ve sayfa gövdesinin geri kalanı test çiftleridir. 23 davranış kontrolü ve iki PHP sözdizimi kontrolü başarılı.
- Geri alma, üç dosyanın arşivdeki hash doğrulanmış kopyalarına dönmektir. WordPress kayıtları değişmediği için içerik geri yüklemesi gerekmez.

**Staging kabulü eksik.** İlk HTML ve etkileşimler, gerçek Chromium ile dört genişlikte aday üstünde ölçülmedi. Inline TR geçiş kodu ancak bu karşılaştırma geçerse kaldırılabilir.

### MacBook başlangıç arşivi sonrası profil eşliği

1.0.3 adayına `includes/profile.php` dosyası eklendi. Mevcut beş İngilizce metin kartı, aynı sıra ve paragraf içeriğiyle, TR kaynakta bulunan beş görsel ve mevcut sınıflarla sunuluyor. İngilizce görsel açıklamaları eklendi. Beklenen İngilizce kategori ve HTML yapısı uyuşmazsa aday bu profili değiştirmez. Mevcut TR profil biçimi ve metni korunur. Yama ve hash manifestleri dört dosyayı kapsar. Geri alma için önceki üç dosyaya ek olarak özgün `includes/profile.php` dosyasını geri koymak gerekir. 0.4.5 Banner adayına bu aşamada ek kod değişikliği yapılmadı. [Gerçek HTML üzerinde çevrimdışı test](../field/mac-baseline/home-replay.txt).

### Ana Sayfa 1.0.4 korumalı önizleme

27 Kasım başlangıç HTML'i TR'de ulaşım fotoğrafını ve fotoğrafı sonradan değiştiren inline JavaScript'i gösterdi. EN'de iki işletme vitrini, altı kart, SSS ve giriş bağlantısı eksikti. Önceki 1.0.3 ve Merkezi Banner 0.4.5 adayı EN eşitliği için gerekli düzeni zaten içeriyordu. 1.0.4 ana sayfa kapağını ve görünür H1'i ilk HTML'de üretir. TR'deki bilinen inline geçiş yalnız yeni PHP başlığı başarıyla üretildiğinde kaldırılır. Yalnız Zonguldak ana sayfa köklerinde başlık, açıklama, canonical ve sosyal etiketleri tekilleştirir, tanınan çakışan sayfa şemasını CollectionPage ile değiştirir. Hreflang ve staging robots çıktısı korunur.

Arşiv yanıt HTML'i ile PHP 8.3 yerel karşılaştırması 8/8. Dört özgün kaynak hash'i ve yamanın uygulanabilirliği doğrulandı. Ölçüm aracının JavaScript sözdizimi başarılı. Gerçek tarayıcı kabulü 0/8 ölçüldü. cPanel oturumunun HTTP 401 dönmesi nedeniyle korumalı dosyalar staging'e aktarılmadı. Bir sonraki adım mevcut sunucu hash'lerini doğrulayıp web kökü dışında kopyalamak, yalnız iki önizleme dosyasını değiştirmek ve [MacBook aracını](../field/README.md#yalnız-ana-sayfa-adayı) çalıştırmaktır. Önizleme geri alma işlemi iki önceki dosyayı hash doğrulamasıyla yerine koymaktır.

### Ana Sayfa 1.0.5 korumalı düzeltmesi

Gerçek 1.0.4 kanıtında görülen EN çerez çevirisi, EN footer, TR affiliate görünürlüğü, TR/EN tanıtım yerleri ve sahipsiz şema görseli düzeltildi. Önizleme dosyaları staging'e uygulandı. Yerel 10/10, gerçek 1.0.5 görsel kabulü bekliyor. Daha önceki 1.0.4 ölçümü tekrarlanmadı. Kalıcı kurulum için onay gerekiyor. [Kanıt ve geri alma](../../../HMT-NIHAI-TAMAMLAMA-VE-KABUL.md).
