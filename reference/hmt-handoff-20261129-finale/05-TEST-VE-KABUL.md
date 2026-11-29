# Saha kanıtı ve hedefli kabul

## Bu devirde tekrar edilmeyen gerçek sonuçlar

- HTTP EN ve TR 200, SSR işareti, `hearing.css`, `hmt-registry-health`, ilgili dilde özgün başlık ve sahiplenme 9214,9215,9216. PHP lint geçti.
- Temiz Chrome'da EN belge dili, çevirinin devrede olmadığı, Tienne hesaplanan yazı ailesi ve 700 başlık, bordo/krem renkler, 11 motif, 1600 piksel doğal genişlikte kapak ve üç kayıt doğrulandı.
- MacBook Chrome 390: belge genişliği 375, kaydırılabilir genişlik 375, Tienne 400/700 CSS bağlantısı mevcut. Otomatik çeviri açıktı. Çevirisiz 390 bileşik kabulü açık.
- EN banner yok. Alt altyapı kuralı ayrı. İşitme EN’de çerez diyalog metni Türkçe gözlendi; belge/reçete rehberi İngilizceydi.
- Gerçek teşhis: `testler/01-gercek-http-teshis.json`, `testler/02-load-layout-kaniti.json`. Yeni başlıklara/kanıtlara gizli anahtar eklenmedi.

## Yalnız değişiklik gerektiğinde

`bash testler/staging-http-kabul.sh` staging’de sadece iki salt okunur, benzersiz sorgulu GET ile ilk HTML'yi ölçer. Önceki kabulün yöntemi PHP DOM idi. Bu sarmalayıcı aynı temel ölçütleri tekrar kullanılabilir biçimde taşır.

Playwright kurulu MacBook’ta `node testler/chrome-390.mjs` çalıştırılır. Temiz Chromium kullandığı için otomatik çevirinin belgeyi değiştirmediğini de kontrol eder. Banner işinden sonra `HMT_REQUIRE_BANNER=1` ile en az bir EN banner aranır; kabul eden kişi doğru onaylı konum, içerik ve TR paritesini ayrıca değerlendirir. Görsel karar ve Tienne font dosyasının gerçekten yüklendiği değerlendirmesi tarayıcı çıktısında ayrı görünür. Sayfanın çerez reddi/açma akışı bu otomasyonda değiştirilmez.

Başarı tamamlanmadan deployment kaydı yazma. Bu devir kapsamında komutlar çalıştırılmadı, paket bütünlüğü ve alınan kaynak hash’leri doğrulandı.
