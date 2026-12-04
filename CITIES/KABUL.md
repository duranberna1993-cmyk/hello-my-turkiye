# Şehirler TR/EN staging devam kaydı

Bu çalışma G17C kapanışı `a6774a67d507a5875174cb7cb245e8ec5d8eaab7` sonrasındaki bağımsız Şehirler görevidir. Staging sayfaları [TR 1738](https://staging.hellomyturkiye.com/sehirler/) ve [EN 1519](https://staging.hellomyturkiye.com/en/cities/).

## Mevcut kurulum

WordPress sayfa satırları, Polylang ilişkileri ve özgün içerik veritabanında kalır. Görünüm değişikliği yalnız reciprocal 1738/1519 staging kimliklerinde mevcut Tasarım Kabuğunda çalışır. Şehir seçimi Merkezî Kayıt üzerinden 81 doğrulanmış adres alır. Üst ve alt üçlü merkezî bannerlar `turkiye/home/top|bottom` kapsamını kullanır. Türkiye geneli için işletme kaydı yoktu. Altı yuva, merkezî sistemin boş yuva ve mevcut iletişim bağlantılarını gösterir. Mevcut 81 il haritası `[hmt_central_map]` ile bağlandı.

| Son kurulum dosyası | SHA-256 |
| --- | --- |
| hmt-shared-design-shell/hmt-shared-design-shell.php | 0a672529612fd3b4ec7291350fdc4650ba22ad24a2b901d6d6fddc027fbd3c2a |
| hmt-shared-design-shell/includes/cities.php | b2e1ed1b7ee6c7d12a5b157b76e3017ac1e57babe8668f2106967ea8f7af084c |
| hmt-shared-design-shell/assets/cities.css | dcae02d0ed3cf3134e68ce2e41d2462ab7f689772b14b31cb9da3aecb3727cb3 |
| hmt-shared-design-shell/assets/cities.js | c930c2b40aa4d9668a3a648572b7cdd712d35629f62f2a86d26963e5de400b15 |
| hmt-central-banner/hmt-central-banner.php | e75150d8808403fd9033639c04237d3be20535c3b7620958bc554d966ec7cab4 |

## Uygulanan kontroller

Doğrudan Chrome, TR ve EN için 320/390/768/1440 px (8 görünüm). Gövde yatay taşması yok. Her dilde 81 seçenek, 7 bölge, 12 destinasyon, 4 mevsim, 6 seyahat kartı, 3+3 banner yuvası ve özgün 2200 px kapak görseli gözlendi. Var olan harita iframe'i her iki dilde doğru harita bileşenine bağlandı. Anonim HTTPS üzerinden ilk yerleşim kontrolü ve PHP sözdizimi kontrolü yapıldı. Tıklamalı arama, şehir seçici, harita, banner, dil geçişi ve footer işlevleri ile değişiklik sonrası SEO karşılaştırması açık. Kullanıcı görsel onayı açık.

## Geri dönüş

Özel sunucu klasörü `/home/hellomyt/HMT-CITIES-TR-EN.S8PPjTa2/`. Kurulum kökü `/home/hellomyt/public_html/hmt-test/wp-content/plugins/`. Önce `shell-before.php` ve `banner-before.php` dosyalarını yedek klasöründen ilgili eklenti giriş dosyalarına geri yükle. Ardından bu çalışmada eklenen `includes/cities.php`, `assets/cities.css`, `assets/cities.js` dosyalarını mevcut Tasarım Kabuğu eklentisinin dışına taşı. İşlem için veritabanı yazımı gerekmiyor.

| Özel yedek | SHA-256 |
| --- | --- |
| shell-before.php | 1e8718b999be3b6ecfb5274ab5f9bb9065a5459bda86b617d9acc240a43d8cb7 |
| banner-before.php | c826afc45a523fd44c4ed11556c34ae631406108c8d5be206f0debc995566629 |
| tr-page.json | 7e969a7457ffb511e170bf407024902cd911813e05b90135e7b13f98d7038eec |
| en-page.json | f414df9ed1e370d4ddaf2b8e5e9bafa2d4802975f31dd721595f51cc6ebb875f |

Özgün HTML (`tr-content.html`, `en-content.html`) ve önceki SEO çıktıları (`tr-head-before.json`, `en-head-before.json`) aynı özel klasörde. Sayfa ve meta yedekleri sunucuda tutulur.

## Sonraki değişiklik

Onaylı Zonguldak bileşenlerinin üreticilerini kullanarak Şehirler menüsü, göreli arama konumu, merkezî motifler, üçlü bannerlar ve ortak footer eşitliğini tamamla. EN Business Login hedefini mevcut merkezî girişe bağla. Kurulu kaynak kopyalarının GitHub aktarımı açık. Yeni tasarım düzeltmeleri uygulanmadı. Yalnız iki Şehirler staging sayfasını doğrula. G17C'yi yeniden açma.
