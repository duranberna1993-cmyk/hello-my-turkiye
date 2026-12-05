# Ana sayfa V2 · Noktasal düzeltmeler ve tam genişlik · 5 Aralık 2026

Önceki [V2 kabul kaydı](V2-KABUL.md) ve `0857f497cf40365c1f044148f91127ea87e46776` esas alındı. Yalnız staging Türkiye ana sayfası TR/EN etkilendi.

- Üst vitrin, son kullanıcı talebine göre keşif kartlarının hemen altına ve haritanın önüne taşındı. Chrome DOM sırası TR 1440 px ve EN 390 px ile doğrulandı.
- Üst ve alt vitrinlerde ikişer farklı örnek işletme ve birer boş aylık sponsor kartı görüldü. Üstte Gökmen Eczanesi ve Ereğli Demir ve Çelik Fabrikaları, altta Çatı Cafe ve Dedeman Zonguldak yer aldı. İki dilde dört örnek gösterim doğru işaretlendi. Boş kartlar mevcut `/iletisim/` ve `/en/contact-us/` hedeflerini kullanıyor.
- Chrome 1440 ve 390 px: Her vitrinin içinde üç kart ve üç görsel alanı eşit yükseklikte. Altın `#937022` ve Aday 06 çerçevesi korundu. Boş kartın yapı simgesi Aday 06’dan alındı ve altın renge bağlandı.
- Footer ücretsiz kayıt düğmesi, Şehirler referansındaki `#A3263A` zemin, beyaz metin ve `#852034` hover ile iki dilde doğrulandı.
- Tam genişlik: Chrome 390 ve 1440 px, her iki dilde ana sayfa sol kenarı 0 px, sağ kenarı kullanılabilir pencere genişliği (375 ve 1425 px), üst ve alt dış boşluk 1 px toleransla 0. Yatay kaydırma yok. Bölümlerin kendi iç boşlukları korundu.
- İki PHP kaynak dosyası staging PHP sözdizimi kontrolünden geçti. Ödeme/sözleşme kayıtları ve canlı siteye yazım yapılmadı.

| Kurulu kaynak (`wp-content/plugins` altında) | Önceki SHA-256 | Kurulu SHA-256 |
| --- | --- | --- |
| `hmt-shared-design-shell/includes/home.php` | `77761ffd8a1e68924dceea09a592e344f2d046571bd19c1ab912867b019adfb5` | `97b777a9b6f0607a3bd9bff137fbedf7707dd9df822ac903355b3c9495408d33` |
| `hmt-shared-design-shell/assets/home.css` | `ccc3ef9c690ae643c21a211b013d02d3b5b20822f0ec9246fa93c7f13efae9de` | `a72c37fe2fe05e53a2918769da813e529b61bf86a8da7cdded3dd543b11d6d0f` |
| `hmt-central-banner/hmt-central-banner.php` | `60dc28443b8057729dd34122cf2bdd89f86d1ebbd3e6527b071a772715e1bba9` | `edc75d928e733f623566ad7d49051ba6ea0b98484981abb33cd1b61905cb4c91` |

Geri dönüş: `/home/hellomyt/HMT-V2-NOKTA.Gvl1viQ1/before/` altındaki üç özgün dosyayı, yalnızca `/home/hellomyt/public_html/hmt-test/wp-content/plugins/` altındaki karşılıklarına izinlerini koruyarak geri yükle. Önceki üç hash’i doğrula. Veritabanı geri dönüşü gerekmiyor.
