# HMT merkezi restoran editoryal veri havuzu — v1

* Her il aynı alanlara sahip `il-slug.json` dosyasına sahip olabilir.
* `province`, `language`, `seo`, `hero`, `editorial`, `sources` ve `schema_version` alanları geçerlidir.
* `editorial.specialties[]` altında yöresel yemek/ürün adı, kısa özgün açıklama, kategori ve kaynak ID tutulur.
* `sources[]` resmî veya güvenilir birincil kaynak URL'si içerir. Doğrulanmamış iddia yayımlanmaz.
* `editorial.districts[]` için ayrı WordPress sayfası üretilmez; kullanıcıların seçimleri mevcut filtrelerle çalışır.
* İşletme isimleri, listeleme kimlikleri, reklam/verifikasyon durumu bu havuzda tutulmaz. Directorist ve mevcut HMT kayıt/bannner kaynaklarında kalır.
* Siteye etkisi varsayılan olarak yalnız Zonguldak TR `#6984 ?hmt_konu=restaurants` rotası için AÇIKTIR. Diğer 80 il için yeni dosya eklemek tek başına görünümü açmaz. Rollout sonrası şehir bazında kontrollü aktivasyon gerekir.
* `hmt_dc_restaurant_editorial_data` filtresi ile mevcut merkezî motor ileride REST/API havuzuna bağlanabilir.
* `seo.focus_keyword` editörün SEO hedefidir; arama motoru sıralaması garantisi değildir.

## Editorial image extension (v1.1.2)
- `hero.image_id`: validated WordPress attachment ID, used for the route hero only.
- `hero.image_note`: visible "Temsili" disclosure on the route hero.
- `editorial.scene_photos`: ordered editorial photos (`media_id`, `title`, `description`, `credit`, `url`); render only valid existing WordPress image attachments, no automatic external hotlink or Directorist query.
- Restaurant listings and business media remain the responsibility of the existing Core/Directorist systems. The editorial photographs must never imply they show the listed local business or the named regional dish.
- Add verified datasets for other provinces separately; this plugin does not publish them by default.
