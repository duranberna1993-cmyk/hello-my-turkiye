# Aşama 1 · Tatil Planlayıcı kurulum öncesi kabulü

Taban OpenCode `f4e13da7065406feb90e15fd3dd5d6bcbace8231`. Bu paket eski kurulu planlayıcının üzerine **tek kurulum** için hazırlanmıştır. OpenCode paketi bağımsız olarak uygulanırsa eski dosya özetleri eşleşmeyeceği için kurulum durur. Bu durumda yeniden taban belirlemek gerekir.

- Planlayıcı veri sağlayıcısı şehir menüsünden ve başka konudan okunabilir. Form, CSS ve JS yükleme yalnız doğrulanmış planlayıcı rotasında kalır.
- İl/konu/dil verisi, iki onaylı dil, geçerli Polylang çifti, en az 30 farklı ve kullanılabilir rota, ilçe anahtarları ve şehir kimliği doğrulanır. Eksik kayıt başka ilden veya dilden doldurulmaz. Mevcut Bartın ve Zonguldak verisi, 1–30 gün seçimi, form, CSS, JS, motif ve affiliate kodu değişmedi.
- Planlayıcı canonical ve TR/EN hreflang mevcut doğrulanmış il çiftinden üretilir. Site haritası politikasının birleştirilmesi ikinci aşamaya aittir.
- `--check` ve `--apply` kimlik doğrulaması ile Registry V2 ön koşullarını yedekten ve kaynak değişikliklerinden önce zorunlu tutar. Kurulum, seçici ve otomatik geri dönüş için OpenCode akışını kullanır. Bash process substitution gereksinimi kaldırıldı.

Staging’de **salt okunur** kontrol yapıldı. PHP 8.3 ile Registry V2 yöntemi ve dört Polylang sayfası doğrulandı. Kurulu beş planlayıcı dosyası `BASE.sha256` ile eşleşti. Aday staging’de çalıştırılmadı.

Yerel PHP testleri rota dışında veri keşfi, Registry yöntemi yokluğu, bilinmeyen il, eksik dil, yanlış ilçe, yetersiz/tekrarlı rota, başka şehre ait konu bilgisi, iki şehirde 30 kullanılabilir rota, canonical ve TR/EN alternate kontrolünü geçti. Mevcut düzen adaptörü testi geçti. Yerel dosya fikstüründe yanlış kimlik ve eksik API kurulum öncesi reddedildi, normal kurulum/geri dönüş çalıştı ve yarıda kesilen kurulum otomatik geri döndü. Fikstür PHP-WASM kullanır. Eski formun staging SHA-256 değeri sunucuda doğrulandı, fikstür bu dosya için yerel bir örnek kullanır. 64 motor karşılaştırması tekrarlanmadı.

Kurulum için ayrıca onay gerekir. Kurulumdan sonra Bartın ve Zonguldak TR/EN sayfalarında şehir menüsü, başka konu rehber kartı, doğrudan URL, canonical/hreflang ve gerçek tarayıcı görünümü kabulü yapılmalıdır.
