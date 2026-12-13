HMT ZONGULDAK v9 — DENETIM / TEST KAYNAK PAKETI
CANLIYA YUKLEMEYIN. WORDPRESS+POLYLANG+Astra ENTEGRASYON TESTI YAPILMADI.

Hedef: mevcut /sehirler/zonguldak/?hmt_konu=... 21 konu rotalari.
Bu arşiv bağımsız eklenti kurulumu değildir. v8 tabanında 3 dosyalık kaynak farkı içerir.

YENI: Zonguldak konu rehberlerinde açıkça doğrulanmış ve sponsor olduğu onaylanmış
kayitlardan en fazla iki native sponsor karti gosterme alt yapisi.
Filtre: hmt_integrated_verified_topic_promotions (varsayilan [] — kart cizilmez).
Gerekli alanlar: verified=true, sponsored=true, city=zonguldak,
topic=gercek konu anahtari, lang=tr/en, title, url (HTTPS), opsiyonel summary.
Kartlarda 'Reklam · Sponsorlu' etiketi ve rel='sponsored nofollow noopener' bulunur.
Sahte isletme/affiliate linki, tahmini sponsor, ornek firma eklenmez.

KORUNAN: mevcut URL ve canonical, HMT Core, konu menusu, sekiz ilce,
opt-in hero, veri dogrulama kartlari, affiliate_links(), Duzce/diğer iller.
Bu yama mevcut sayfalara dokunmaz, taslak üretmez, topic-pages.php'yi değiştirmez.

TEST: php -l, 12 sponsor senaryosu, ZIP integrity. Testler WP fonksiyon
stub'ları üzerindedir. Gercek PHP/WP/Polylang tema ve cache ortami icin
staging + tam yedek + geri donus plani ZORUNLUDUR.

Geri donus: sadece bu arşivdeki 3 dosyanin stagingde degistirilen kopyalari,
önceden alınmış dosya yedeğinden eski sürümlerle değiştirilir.
