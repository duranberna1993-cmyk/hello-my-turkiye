# Zonguldak Alışveriş — İşletme Kartları / Gri "Ara" Metni Düzeltmesi
**Tarih:** 24 Kasım 2026 | **Ortam:** WordPress `/hmt-test` | **Sürüm:** `hmt-shopping-native-bridge` 0.1.21

## Kullanıcı isteği
Önceki talep: `Zonguldak’ın Alışveriş İşletmeleri` bölümündeki Devrek Bastonevi, Aynur Abla ve Hafize Ana kartlarının hizalanması, "HELLO MY ÖNERİYOR", "SPONSORLU TANITIM", "AYLIK ÜYELİK AVANTAJLARI" etiketlerinin restoran tasarımındaki bordo yapılması. Ek talep: **"Ara" düğmesindeki gri yazıyı düzelt.**

## Kök neden ve gerçek HTML sınıfları
V0.1.20 inceleme sürümünde yalnız özel `hmtshop_card_inspect=20261124` QA parametresiyle sunucu HTML sabitleri okundu. Gerçek yapı:
- `<article class="hmtfood__card hmtfood__card--enhanced">...`
- `<div class="hmtfood__card-body">`
- `<span class="hmtfood__listing-label hmtfood__listing-label--editorial">HELLO MY ÖNERİYOR</span>`
- `<p class="hmtfood__meta">`, `<p class="hmtfood__address">`, `<p class="hmtfood__phone">`
- `<div class="hmtfood__actions"><a class="hmtfood__action--detail">İşletme Detayı</a> <a class="hmtfood__action--primary" href="tel:...">Ara</a> <a ...>Haritada Gör</a></div>`
- `<a class="hmtfood__claim">İşletmeni Sahiplen →</a>`
`Ara` için telefon `tel:` bağı doğru; sorun görünümde orijinal ve yeni CSS'in aynı öğeyi farklı renklendirmesiydi.

## Değişiklik
- **0.1.19 orijinal kaynak ZIP'i** üstünden temiz 0.1.21 oluşturuldu; 0.1.20 geçici inceleme başlıkları/probe kodu **içermiyor**.
- Yalnız `assets/shop-native.css` dosyası içinde `body.hmt-shop-native` alanı kapsamlı yüksek özgüllükte CSS kuralları eklendi.
- `Ara` linki `.hmtfood__actions > a.hmtfood__action--primary` ve `a[href^="tel:"]` ile hedeflendi: bordo `#A3263A` arka plan, krem-beyaz `#FFF8F4` metin, `-webkit-text-fill-color`, tam opaklık ve hover `#721D32` — tümü `!important`.
- Üç ticari rozet `.hmtfood__listing-label` için bordo zemin ve beyaz metin.
- Kart gövdesi, işletme adı, adres, telefon, 3 öğeli eylem grid'i ve sahiplenme bağlantısının hizaları eşitlendi. 450px altında eylemler 2 + 1 şeklinde taşmayı önlüyor.
- Tienne font, bordo `#A3263A`, krem `#FFF8F4` ve kullanıcı görsel politikası korundu.
- PHP 0.1.19'un işlevselliği aynen kaldı, yalnız sürüm ve CSS önbellek kırıcı `0.1.21` oldu. Asıl `hmt-shopping-zonguldak` v0.2.0 ve merkezi Core değişmedi.
- `php -l`: syntax temiz. `tinycss2` parse error 0. ZIP bütünlük testi temiz.

## Yayın ve test
- `wpcom_plugin_upload(overwrite=true)` ile test WordPress'e yüklendi; **aktif 0.1.21** ve orijinal aktif **0.2.0** doğrulandı.
- Shopping URL `?hmt_konu=shopping&hmt_refresh=121` HTTP **200**, tek H1, **13 rehber bölümü**, Devrek Bastonevi, Aynur Abla ve Hafize Ana işletmeleri, 8 ilçe korunmuş. ALT eksik 0.
- Restoranlar, Tatil Planlayıcı ve Eğitim ayrı URL'lerde HTTP **200**, alışveriş başlığı diğer konulara taşınmadı.
- **Not:** CSS seçicileri gerçek sunucu HTML'sinden kesin olarak tespit edildi; ancak gerçek tarayıcıda son renk/hiza piksel kontrolü bu turda yapılmadı. Sunucu HTML özeti CSS'in hesaplanmış renklerini göstermiyor. Bu nedenle görüntü son kabulü açık.

## Geri alma
Sadece `hmt-shopping-native-bridge` eski **0.1.19 ZIP** ile overwrite=true geri yüklenebilir veya köprü devre dışı bırakılabilir. Site ana sayfası, diğer 81 il, ortak tasarım, işletme kayıtları ve Tatil Planlayıcı korunur.

**ZIP:** `hmt-shopping-native-bridge-0.1.21.zip` bu konuşmada üretildi.
