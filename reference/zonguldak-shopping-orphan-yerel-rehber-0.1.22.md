# Zonguldak Alışveriş — Tek Başına Kalan “YEREL REHBER” Başlığının Kaldırılması

**Test sitesi:** /hmt-test; yalnız `?hmt_konu=shopping` · **Sürüm:** hmt-shopping-native-bridge 0.1.22

- Önceki etkin `hmt-shopping-native-bridge-0.1.21.zip` özgün PHP/CSS kaynakları açılıp incelendi. Mevcut 01–13 kartları `.hmtfood__directory-intro > .hmtshop-editorial` yapısında; araya giren tek başlık `<div class="hmtfood__section-head"><strong>YEREL REHBER</strong></div>`.
- Sunucuda nihai HTML üreten `hmt_shop_native_rewrite()` fonksiyonuna **yalnız bu kesin yapıya** uyan başlık bölümünü kaldıran, tek eşleşmeli ve geri alınabilir işlem eklendi. Üstteki ilk H1, 13 kart, işletme kayıtları, filtreler, bannerlar ve footer değiştirilmedi. Beklenmedik HTML'de yalnız bu başlık için scoped CSS fallback vardır.
- v0.1.22 ZIP WordPress `/hmt-test` ortamına `overwrite=true` ile yüklendi ve `active=true` olarak doğrulandı.
- WordPress `hmtshop_probe=qa-20261124&hmt_refresh=122` ziyaretçi çıktısı: HTTP 200, **9/9 QA = yes** (yeni `orphan_guide_label_removed=yes` dâhil); tek H1, 01–13 bölümleri ve üç işletme duruyor, eksik ALT 0.
- Normal alışveriş URL'si HTTP 200, 04 ve 13 başlıkları ile Devrek Bastonevi, Aynur Abla, Hafize Ana korunmuş. Restoran ve Tatil Planlayıcı konu URL'leri HTTP 200.
- `php -l` sentaks hatası yok; CSS parse hatası 0; ZIP sağlam.
- Gerçek tarayıcı görüntüsünde son piksel kabul testi bu turda yapılmadı; ancak görünür metnin sunucu HTML'sinde kaldırıldığı QA ile doğrulandı.

**Geri alma:** sadece bağımsız `hmt-shopping-native-bridge` 0.1.21 ZIP paketini overwrite=true ile geri yükle. Orijinal `hmt-shopping-zonguldak` 0.2.0, Core, Tasarım Merkezi ve diğer konulara dokunma.
