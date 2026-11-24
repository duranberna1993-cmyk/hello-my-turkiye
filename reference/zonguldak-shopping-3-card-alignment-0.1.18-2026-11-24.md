# Zonguldak Alışveriş — 3+3 Kart Hizalama Düzeltmesi
**Tarih:** 24 Kasım 2026 | **Test:** `https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=shopping` | **Sürüm:** `hmt-shopping-native-bridge` 0.1.18

## Kök sorun
Eski CSS içinde `.hmtshop-editorial article.hmtshop-chapter` için dönüşümlü, iki sütunlu `display:grid` ve `nth-of-type(odd/even)` yerleştirme vardı. Yeni v0.1.16 üç kartlık `display:grid` daha sonra eklenmişti ancak bu iki farklı layout yaklaşımı aynı stylesheet içinde kalmıştı. İşletme kartlarında da açık ve çakışmasız 3 sütunlu hizalama garantisi yoktu.

## Uygulama
- Önceki `hmt-shopping-native-bridge-0.1.16.zip` dosyasının gerçek PHP/CSS kaynakları açıldı.
- `assets/shop-native.css` içinde eski iki sütun/alternatif resim sırası kuralları kaldırılıp tek yetkili layout tanımlandı.
- `.hmtfood__directory-intro` içerik bloğunun tam genişliğine izin verildi.
- `#hmtip-topic-guide.hmtshop-editorial` içindeki üç `article.hmtshop-chapter`, **3 sütunlu grid**; her kart **flex column**; resim üste taşınır (`order:-1`); 16:10 aspect ratio, `object-fit:cover`; yazı ve CTA kart içinde hizalı. 651–1020px **2 sütun**; <=650px **1 sütun**.
- `.hmtfood__grid` gerçek işletme listesi aynı 3/2/1 sütunlara alındı, kart gövdesi ve bağlantı boşlukları düzenlendi.
- Bilinmeyen `#hmtfood-list` ögesine genel `display:grid` uygulanmadı: ID yalnız ankraj veya üst kapsayıcı olabilir. Yalnız bilinen `.hmtfood__grid` hedeflendi.
- İçerik, işletme numaraları, tıklama URL'leri, fotoğraf kaynakları, filtreler, bannerlar, footer, Tatil Planlayıcı ve diğer konular değiştirilmedi.
- HMT Tasarım Merkezi Tienne + `#A3263A` + `#FFF8F4` korunarak sadece shopping CSS katmanı değiştirildi.
- PHP sürüm etiketi ve önbellek kırıcı WordPress stylesheet sürümü 0.1.18 yapıldı.

## Denetim
- `php -l`: syntax OK; `tinycss2`: 0 CSS parse errors; `unzip -t`: archive integrity OK.
- **Yerel Chromium görsel layout testi**: Aynı kart işaretleri ve uzun Türkçe metinlerle oluşturulan **temsilî HTML test düzeneği** kullanıldı; canlı sitenin ekran görüntüsü değildir.
  - 1440px: 3 eşit rehber kartı aynı satırda, 3 eşit işletme kartı aynı satırda, scrollWidth 1440.
  - 820px: her iki grid 2+1, scrollWidth 820.
  - 390px: her iki grid 1 sütun, scrollWidth 390.
  - 3 rehber kartı fotoğrafları üstte `order:-1`, eşit media oranı.
- **WordPress test sunucusu**: `hmt-shopping-native-bridge` 0.1.18 active; orijinal `hmt-shopping-zonguldak` 0.2.0 active; shopping URL HTTP 200; tek H1, üç konu başlığı, Devrek Bastonevi/Aynur Abla/Hafize Ana, ilçe bölümü mevcut; resim alt eksik 0.
- Restoranlar, Tatil Planlayıcı ve Eğitim URL'leri HTTP 200; shopping başlığı sızmadı.
- WP ekran görüntüsü servisi 1440 ve 390 için `ready`, fakat gerçek WordPress görüntü pikselleri incelenemedi. **Canlı görsel kabul tamamlandı iddia edilmez**.

## Geri alma
Yalnız `hmt-shopping-native-bridge` eklentisini önceki **0.1.16 ZIP** ile overwrite=true yüklemek; gerekirse köprü eklentisini devre dışı bırakmak. Asıl 0.2.0 alışveriş eklentisine dokunmayın. Diğer modüller ve canlı site korunur.
