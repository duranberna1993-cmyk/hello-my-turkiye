# R61 — Ekonomi & OSB (23 Aralık 2026)

Preview kurulumu ve kullanıcı görsel kabulü tamamlandı. Staging kaynak olarak salt okunur; canlıya dokunulmadı. Preview noindex/parola koruması korunuyor.

- Eski şehir özel eklentisi kurulmadı. Design Center ortak ekonomi provider'ı doğrulanmış city/topic/lang üzerinden çalışıyor. Zonguldak verileri ayrı JSON; Bartın/Bolu JSON'ları değiştirilmedi; Düzce için onaysız veri üretilmedi.
- 8 motif, 3 özgün fotoğraf (1.708.798 bayt), 15 dosya. Banners 30 eski CSS kuralından ayrıldı; merkezî banner ve gerçek işletme kayıtları korunuyor. Seçili fotoğraflar öncelikli; kaynak kredileri özgün medya için korunur.
- 8/8 mantık testi; PHP lint; 6 dil testi: Zonguldak 4, Bartın 4, Bolu 24 sanayi kartı, her dilde 6 eylem. Eksik veri/yanlış konu değişmez. Gerçek işletme kartı koruma testi. Kullanıcı Bolu EN eski URL yerine `/en/cities/bolu/?hmt_konu=economy` adresini kontrol edip düzgün olduğunu doğruladı. Eski `/en/cities/bolu-travel-guide/` SEO yönlendirme envanterinde ele alınmalı.
- Geri dönüş: `$HOME/HMT-R61-ECONOMY.M9LbUcPb`, manifest ve özgün dosya. Bu belge kurulum paketi değildir; tam canlı kabulü değildir.

## Dosya manifesti

```text
wp-content/plugins/hmt-design-center/hmt-design-center.php|89c63e9f40bafb1a3fc3a0320e789f4f252f58b99ec237ba06792c8d9e92c768|feee2fd518d7c61be272611a1c6e2e6658161b859ad3dadee552bd6253db1bf9
wp-content/plugins/hmt-design-center/includes/economy-editorial.php|ABSENT|832bf656f91fc6b7db955a4bb9e55f2f3720a49487fd0254a4793e9d5ca31434
wp-content/plugins/hmt-central-core/modules/integrated-pilot/data/economy/zonguldak.json|ABSENT|8622fa65ce09121a179c7328c089b02368b1bb1adac86bad2bfc8b27a5fb12b8
wp-content/plugins/hmt-design-center/assets/economy-shared/economy.css|ABSENT|b6499a340dd72f13cb32d14cb0f8ffeae8029872f95c2f5cb5b1136a1549c8bf
wp-content/plugins/hmt-design-center/assets/economy-shared/motifs/chamber.svg|ABSENT|fd472f178a094c41c692f991cd1c1d566cd8a0c8fb8fdd85f883b8fa5d9edcca
wp-content/plugins/hmt-design-center/assets/economy-shared/motifs/chart.svg|ABSENT|27ee3adaace73d2ecaa8bf447351a12ece09324c9e3e4d70004f8fc109322364
wp-content/plugins/hmt-design-center/assets/economy-shared/motifs/document.svg|ABSENT|05bea39959060342fbed00b4670e8777967e41b0cc2121344bb49d2854ac7c18
wp-content/plugins/hmt-design-center/assets/economy-shared/motifs/factory.svg|ABSENT|54d2f7cf7a42c2d79d7bad062d2d39e3c8833f837bf1ab46fa9c1f066e2397e5
wp-content/plugins/hmt-design-center/assets/economy-shared/motifs/industry.svg|ABSENT|fa442671cb4876d4b3c4b6bd18c161e849f6197f92a6ec649b5b48de9140b152
wp-content/plugins/hmt-design-center/assets/economy-shared/motifs/map.svg|ABSENT|4cda5931993abd7bc9d79a7da506bd8642be1a44db56c269e41150a546b45506
wp-content/plugins/hmt-design-center/assets/economy-shared/motifs/ship.svg|ABSENT|0c43e9ec9f925bb0298696a64de95799581c3b923ef946aa26fe5feff30c4b16
wp-content/plugins/hmt-design-center/assets/economy-shared/motifs/workforce.svg|ABSENT|307d97607e17b1f6d39b13c8cf7b681193a21253872b2121e5d3bb87b48aa842
wp-content/uploads/2026/11/hmt-zonguldak-ekonomi-erdemir-gercek-fotograf-scaled.jpg|ABSENT|bc54c319c08587da6e388d8835aea0d46768f1054e8491a030e2bd0cb9422af5
wp-content/uploads/2026/11/hmt-zonguldak-ekonomi-erdemir-baglik-kapi.jpg|ABSENT|e49c8bd32de9b1be12c476a6e71fccab9fe450e2e9b4fa28d96e4935eb7d7c80
wp-content/uploads/2026/11/hmt-zonguldak-ekonomi-ttk-liman-gercek-fotograf-scaled.jpg|ABSENT|37937071afd548f6e959c2fa081ae636c6a16ad4898badae5eee79ee081b9eb5
```

Sonraki: Sağlık & Yaşam ve 8 alt başlık, ardından merkezî veri yükleme ve canlı kabulü.