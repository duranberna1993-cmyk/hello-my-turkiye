# Görev 9C — staging pilotu ön kontrol ve bekleme kaydı

25 Kasım 2026 · **Staging kurulumu bekliyor.** Aday 0.1.0 ve Diş Sağlığı 1.0.1 yeniden doğrulandı. Kurulum öncesi eksiksiz dosya/veritabanı yedeği elde edilemedi.

| Kontrol | Kanıt ve sonuç |
| --- | --- |
| Aday bütünlüğü | Dört çalışma dosyasının Git blob hash’i 38c4acb ağacındaki dosyalarla eşleşti. Kod değiştirilmedi. |
| Diş Sağlığı | Staging site 258759328 envanteri 1.0.1’i aktif gösterdi. Kullanıcının dosyaları arasındaki 1.0.1 PHP, GitHub ile bayt düzeyinde aynı: SHA-256 `e4224a6c8de626eeab07b06c21e676ba9b3f324284d1202fc3222f93992c328b`. Bu kopyanın sunucudan doğrudan alındığı doğrulanmadı. Sunucu PHP’sinin hash’i ve gerçek WordPress hook izi henüz ölçülmedi. |
| Yerel tekrar | Aynı PHP, güncel TR/EN staging HTML’leriyle 7.4 regresyonunda işlendi. Beklenen tampon sırası, konu şeması, robots, kart verisi ve beş kapsam dışı yanıt geçti. Sentetik kapsam/metadata kontrolleri de geçti. |
| Gerçek staging başlangıcı | Yalnız iki Diş Sağlığı URL’sine GET. TR/EN HTTP 200, doğru karşılıklı canonical/hreflang ve `nofollow, noindex`. İki dilde dört sosyal alan ikişer kez. H1 Zonguldak, JSON-LD blokları TR 3/EN 2, görünür işletme kartları TR 3/EN 0. Ham HTML yerine [özet ve SHA-256](BASELINE.json) kaydedildi. |
| Yedek | Jetpack staging sorgusu `unavailable / no_site_found`. Erişilebilir kayıtlar arasında tam staging dosya/DB yedeği ve tarayıcıda açık hosting yönetim oturumu yok. SEO HTML kayıtları pilot karşılaştırma kanıtıdır. |
| Kurulum ve saha | Paket yüklenmedi/etkinleştirilmedi. Rank Math 1.0.283, ThinkRank 2.23.1, Merkezî Kayıt 0.4.17 ve SVG Map koruması 0.1.0 etkin. Kurulum sonrası SEO/masaüstü/mobil kabulü yapılmadı. Geri alma gerekmedi. |

Canlı siteye, diğer konulara, planlayıcıya, hastanelere ve haritaya müdahale edilmedi. Pilot için sonraki girdi, yalnız `/hmt-test` kurulum dosyaları ve ilgili veritabanı veya tablo öneki için tarihli geri yüklenebilir yedek, ya da bunu almaya imkân veren yetkili hosting oturumu. Staging PHP ve `first-render.json` bu kopyadan salt okunur doğrulanabilir. Hassas yedek GitHub’a konulmaz. Yedek doğrulanınca yalnız iki hedefte pilot ve gerçek tarayıcı kabulü uygulanır. Hata durumunda önce yalnız aday devre dışı bırakılır ve iki hedefin başlangıç SEO imzası geri geldiği doğrulanır.
