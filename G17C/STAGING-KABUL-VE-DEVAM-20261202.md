# G17 staging kabul kaydı

2 Aralık 2026. **G17-A ve G17-B staging uygulamaları kaydedildi. G17-C nihai kabulü açık. G18 başlamadı.**

## Doğrulananlar

| Kontrol | Sonuç |
|---|---|
| Rehber v1.3.3-R2 | 1918 TR ve 9913 EN karşılıklı Polylang çifti. İki dilde 73/73 kart. Sıra, kimlik, görsel ve kart sınıfı eşleşti. 73 EN sahiplenme hedefi doğru. |
| EN rehber etkileşimi | Arama 73 → 0 → 73. Kategori ve ilçe filtreleri 20 ve 3 sonuç verdi. Tab odağı kategoriye geçti. Başlık computed style Tienne 700. |
| Restoranlar ve Konaklama | Her konu çiftinde 20/20 işletme kartının görselleri kimlik üzerinden eşleşti. |
| Tarayıcı görünümü | Ana sayfa, Gezilecek Yerler, Restoranlar, Konaklama, Plajlar ve Alışveriş TR/EN ile iki rehber ve EN sahiplenme, toplam 15 görünümde 320/390/768/1440 ölçüldü. Alışveriş görünüm matrisi son ek düzenlemeden öncedir. |
| CLS | 390 px ilk yükleme örneği EN Gezilecek Yerler 0,02249, EN rehber 0, TR rehber 0,00099. Chrome oturum açıktı. Geçici ölçüm dosyası web kökü dışına alındı. |
| SEO | Üç EN konuda tek açıklama, canonical ve noindex. Plajlar'da nihai şema düzeltmesi sonrası üç JSON-LD bloğunda sıfır eski alan. |
| İzole sahiplenme | Anonim istek HTTP 400. Kayıt hatası benzetimi 500, hız sınırı 429, sahiplenilmiş ve tekrar başvuru 409. Geçerli EN dönüşü 302, bir kayıt ve iki yakalanan e-posta. E-posta hatası benzetiminde başvuru dönüşü 302, iki hata kaydı yakalandı. Gerçek e-posta gönderilmedi. |

## Son Alışveriş düzeltmesi

- İki Chrome sekmesinde önce TR 13, EN 3 editoryal bölüm görüldü. Anonim gerçek HTTP'de EN 13 bölüm çıkıyordu. Oturum açıkken yerel şablon 13 bölüm, 3 kart ve iki banner oluşturuyor, ancak yönetim araçlarındaki `{{...}}` istemci şablonu işareti tüm çıktıyı eski HTML'e geri çeviriyordu.
- İstemci şablonları görünür içerik doğrulamasından çıkarıldı. Oturum açık gerçek EN Chrome'da **13 bölüm, yerel H1, onaylı kapak ve iki filtre satırı** görüldü. İçerik ve mevcut fotoğraflar aynı yerel Alışveriş üreticisinden geliyor.
- Altı EN banner sahiplenme bağlantısı için İngilizce sayfa yönlendirmesi, üç kategori etiketi çevirisi ve üç sabit işletme görselinin aynı onaylı dosyalara bağlanması kuruldu. EN konu sayısı mevcut konu listesinden hesaplanıyor. Son kurulum PHP lint ve SHA-256 ile doğrulandı.
- TR Polylang verisindeki yedi yanlış dil kaydı Türkçe kaynağa döndürüldü. EN kayıtları işlem sırasında değişmedi. Onay akışının son gerçek tarayıcı kabulü açık.

| Son kurulu kaynak | SHA-256 |
| --- | --- |
| hmt-shopping-native-bridge.php | 115aa2d84b851ba461635ad81d9e7a84ef3e75722e15864cb6b0e1772b7ecac3 |
| motion-city.php | 6c63d97cba9e24cbd33a6bfdcf7e9b3c59810d52b1a56fdc3607f53a39810a16 |
| hmt-zonguldak-g17b.php 1.0.1 | 27238901fec735dc772fe5b97e77848fd943f0dafc4aee6af35486886c5459ab |
| hmt-zonguldak-g17a.php 1.0.1 | 9323a6dd5ada085f162f238bad8cb102e5585aa09655150cd6ceb674ed2e80c7 |

Yeni geri dönüş dizinleri `/home/hellomyt/hmt-g15-backups/g17-shopping.OMidfHUn`, `g17-shopping-parity.3NlsjAm2`, `g17a-cmplz-tr.jv3nk5ys`. Önceki geri dönüşler G17A ve G17B uygulama kayıtlarında.

## Kabul engeli ve devam noktası

Son Alışveriş kurulumundan sonraki TR/EN mobil karşılaştırmada tarayıcının otomatik ağ erişimi incelemesi süreyi aştı. Mevcut sekme ile doğrudan yeniden denemede sayfa yüklemesi de zaman aşımına uğradı. Son banner/fotoğraf/başlık değişikliklerinin tarayıcıda yeniden ölçümü, TR çerez akışı, Alışveriş filtrelerinin tıklama kabulü, kalan konu sayfalarında benzer içerik kaybı taraması ve 46 görünümün tamamında nihai kabul açık. Eski 374 başarılı kontrol yeniden çalıştırılmadı.

Canlı siteye, Bartın'a ve diğer illere dağıtım yapılmadı. G18'e geçiş kabulü verilmedi.
