# R82 – İngilizce işletme kategori etiketleri
- 266 mevcut business-form-data TR/EN kategorisi ortak, konu bazında normalize edilmiş eşleştirme; gerçek doğrulanmış Polylang kategori çiftleri desteklenir. Eski filtre/kimlik, işletme, fotoğraf ve metin kaynaklarına yazılmadı.
- Önceki Zonguldak restaurant dil istisnası kaldırıldı. Ev yemekleri → Home Style Restaurant. EN ilçelerde proper names korunur. Kart, detay etiketleri ve contact fallback sabit sayfa ID yerine doğrulanmış TR/EN page role kullanır.
- R82_TEST_OK | KATEGORI=266/266 | EV_YEMEKLERI=Home Style Restaurant; R82_OK. Kullanıcı Zonguldak EN restoran kontrolünde tmm.
- Kurulu tier SHA ba02f180a2ca2af6cb74ebb15270ae38bcc1a4d0621842e593838a9907574197; bridge SHA 96733cac7cf78e95eca5d6d45bda0850e0b6f778bea7193119bf4974b72343a9.
- Backup HMT-R82-EN-CATEGORIES.irzKDUAC; installer commit 6896b6524d17b58de1ec32fe40f483c458563b9d; SHA 11ec216ae52285405f39ed5566169c34638852b41c24c0fde72d69f087a37db6.
- Preview only, no live/staging writes. Kalan: generic detail scope and redirects, final dependencies/asistan.
