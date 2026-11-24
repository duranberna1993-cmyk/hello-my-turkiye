# HMT Zonguldak Shopping v0.1.24 — Ekran Görüntüsü Kaynaklı Gerçek HTML Hata Düzeltmesi
**Tarih:** 25 Kasım 2026 | **Test ortamı:** `https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=shopping`
**Kaynak:** Kullanıcının sunduğu 2048px ekran görüntüleri ve WordPress'ten anlık HTML probe çıktı parçaları.

## Gözlenen gerçek hatalar
1. 13. bölümün sonundaki geniş bannerın sağında `Zonguldak’ın Alışveriş İşletmeleri` başlığı sıkışıyor. İşletme başlığı rehberin **altında** değil, **yanında** görünüyordu.
2. Kaldırıldığı raporlanan ancak hâlâ görünen `YEREL REHBER` dekoratif boş etiket/ribbon bulunuyordu.
3. Önceki 0.1.22 QA `orphan_guide_label_removed=yes` yanlış pozitifti: sadece `<strong>YEREL REHBER</strong>` kontrol edilmiş, gerçek sayfada ise `<span>YEREL REHBER</span>` bulunuyordu.

## Kök neden — canlı HTML probundan doğrulanan birebir sınıflar
WordPress /hmt-test'teki 0.1.23 geçici tanı sürümü yalnız özel `hmtshop_structure=inspect-2026` parametresiyle HTML kesitlerini H6 tanı başlığı olarak döndürdü. Doğrulanan düzen:
```html
<section class="hmtfood__directory-intro"><span>YEREL REHBER</span></p> </section>
<section class="hmtfood__list" id="hmtfood-list">
  <div class="hmtfood__section-head">
    <section id="hmtip-topic-guide" class="hmtshop-guide hmtshop-editorial">
      <!-- 01–13 kartları -->
    </section>
    <h2>Zonguldak’ın Alışveriş İşletmeleri</h2>
  </div>
  <!-- sonuç sayacı ve 3 işletme -->
</section>
```
Önceki CSS kartları üç sütuna alsa da **ebeveyn `.hmtfood__section-head` hâlâ yatay flex** kaldığı için H2 rehberin sağına düşüyordu. Önceki PHP regex yanlış ebeveyn `div` ile `strong` aradığından tek başına kalan `YEREL REHBER` silinmiyordu.

## v0.1.24 düzeltmesi
- Temiz v0.1.22 kaynak ZIP üzerinden üretildi; 0.1.23 geçici HTML inceleme tanı kodu **yeni pakette yok**.
- `hmt_shop_native_rewrite` içinde, tam ve tek eşleşmeli PHP kuralı ile **yalnız boş** `section.hmtfood__directory-intro` silindi. Malformed `</p>` dahil; bölüm kartlarına dokunulmadı.
- QA artık `strpos($next, 'YEREL REHBER') === false` kontrolü yapıyor, önceki false-positive koşulu kaldırıldı.
- `assets/shop-native.css` sonuna **asıl ebeveyn** `section.hmtfood__list#hmtfood-list > div.hmtfood__section-head` için `display:block!important; width:100%; clear:both;` eklendi. Rehber grid'i ebeveynin tamamını kullanıyor, H2 alt satırda tam genişlikte çıkıyor.
- 13 rehber kartı 1440px'te üç, 820px'te iki, 390px'te tek sütun. 13. kart tam satırda; 3 işletme kartı da alt bölümde ayrı sıralanıyor.
- Tema Tienne, `#A3263A` bordo, `#FFF8F4` krem; orijinal eklenti v0.2.0, diğer konular, kullanıcı verileri ve Tatil Planlayıcı korunuyor.

## Testler
- `php -l` başarılı, `tinycss2` CSS parse errors = 0; ZIP bütünlük testi başarılı.
- Chromium yerel **gerçek HTML iskeletini taklit eden test düzeneği**: 1440, 820 ve 390px; işletme başlığı 13. kartın altında, yatay taşma yok, 13 kart ve 3 işletme eşit hizalı. Bu test canlı sayfanın tam ekran görüntüsü **değil**.
- WordPress `/hmt-test` üzerine ZIP overwrite true yüklendi, `hmt-shopping-native-bridge 0.1.24 active` ve orijinal `hmt-shopping-zonguldak 0.2.0 active` doğrulandı.
- Ziyaretçi çıktısı `?hmt_konu=shopping&hmtshop_probe=qa-20261124&hmt_refresh=124`: HTTP 200, **9/9 QA yes**, özellikle `orphan_guide_label_removed=yes` düzeltilmiş gerçek kontrol. Normal URL de HTTP 200, tek H1, 13 bölüm, 3 işletme; alt metni eksik görsel 0.
- Restoranlar, Tatil Planlayıcı ve Eğitim: HTTP 200; yeni alışveriş H1 başka konuya taşınmadı.
- WP screenshot servisi masaüstü 1440 ve mobil 390 için `ready`; **görüntü piksellerine erişilemediği için gerçek canlı tarayıcı görsel onayı tamamlandı denemez**.

## Geri alma
`hmt-shopping-native-bridge` eklentisini 0.1.22 ZIP ile overwrite true geri yükle; diğer eklentileri değiştirme. Yeni ZIP: `/mnt/data/hmt-shopping-native-bridge-0.1.24.zip` — bu konuşma çıktısı.

## Kapsam dışı ekran görüntüsü
Kullanıcının üçüncü ekran görüntüsünde Belediyecilik sayfasının bambaşka bir görünümü vardı. Kullanıcı shopping sayfasını düzeltmeye çalıştığından, bu ayrı konuya müdahale edilmedi.
