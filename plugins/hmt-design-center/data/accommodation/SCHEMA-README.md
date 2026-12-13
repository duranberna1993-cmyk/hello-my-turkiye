# HMT merkezi konaklama veri havuzu v1

Her il için `il-slug.json`; ortak `seo`, `hero`, `intro`, `editorial`, `sources`, `schema_version`. İçerik ve yerel gezi bağlantıları ayrı, dinamik işletme verileri Directorist/Core kaynağında kalır. Başlıklar ve motifler aynı ortak şablondan gelir.

**Kapsam kilidi**: yalnız test sitesi WordPress sayfa #6984, TR, `?hmt_konu=accommodation`. Diğer 80 il için veri eklemek otomatik sayfa değiştirmez. Envanter onayı olmadan şehir açılmaz.

**SEO odağı**: `seo.focus_keyword` editoryal hedef; aynı WordPress sayfa kökünün Rank Math meta alanını diğer 20 rotaya etki edecek şekilde değiştirmez. Sadece bu konu rotasının gerçek sunulan meta başlığı, açıklaması ve canonical'ı filtrelenir.

**Medya**: `hero.media_id` var olan WordPress fotoğrafı, otomatik başka fotoğraf üretimi veya gerçek işletmeyle sahte eşleştirme yapılmaz.

**Kaynaklar**: kaynak URL'leri editoryal teyit için veri havuzunda saklanır, ziyaretçi sayfasına ayrı kaynak listesi basılmaz.
