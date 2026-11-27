# Merkezî veri aktarımı · 0.4.18 salt okunur inceleme

OpenCode `a47cde22831c3e90863e1383ecdc6f8cbec642c8` parser'ı kurulu 0.4.17 üzerine seçici olarak taşındı. 0.4.17'ye ait mevcut giriş dosyası ve hook sırası korunur. `candidate.patch` yalnız izole Registry klasöründe kullanılır. Orijinal giriş, aday giriş ve yeni transfer sınıfı hash listelerinde belgelenmiştir.

İnceleme sınıfı ancak açık önizleme sabiti, kesin staging home ve beklenen 0.4.18 başlığıyla yönetici menüsüne kaydolur. Commit, rollback ve etkinleştirme eylemleri kaydolmaz. Önizleme yetki ve nonce kontrolü yapar. Bir tanım veya eski option yazma yolunu açamaz.

Gerçek Bartın V2 arşivi SHA-256 `1712311dd6cefe5d005430cda0ee6b9b31c8ba6dbe53f1a693cbf6adeebd780e`. İlçe paketindeki `BRT-D-*` kimlikleri güvenli biçimde normalleştirilir. Paketler birlikte değerlendirilir, çakışan medya ve ilçe tanımları hata verilir. Salt okunur birleşik rapor 4 doğrulanmış statülü kayıt, 76 atlanan taslak ve bağımsız ilçe eşleşmesini doğrulayamadığı 4 bulgu üretti. Paketin kendi ilçe bildirimi bağımsız otorite sayılmaz.

`check-transfer.php`, uygulanmış Registry klasörü ve arşivden alınan üç V2 JSON'un bulunduğu klasör ile çalışır. 15 davranış kontrolü ve iki PHP sözdizimi kontrolü başarılı. Registry katalog ve filtre uygulaması gerçek kurulu kaynak, WordPress option/nonce işlevleri test çiftleridir. Gerçek izole WordPress/MySQL kabulü, eşzamanlı çoğul işlem kilidi, önizleme/yazma yarışları, snapshot kaybı ve geri yükleme senaryoları tamamlanmadı. Bu nedenle yazma için **NO-GO**. Staging'de aktarım veya WordPress veri yazımı yapılmadı.

Geri alma yöntemi 0.4.17 giriş dosyasını özgün SHA-256 ile geri koymak ve eklenen `includes/class-hmt-registry-transfer.php` dosyasını kaldırmaktır. Aday bir option kaydı oluşturmaz.
