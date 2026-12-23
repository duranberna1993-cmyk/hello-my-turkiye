# R90 – Preview son kabul örnekleri (23 Aralık 2026)

## Salt okunur veri envanteri
- Preview DB hellomyt_wp21, wpqu_, home+siteurl doğrulandı, blog_public=0, frontend render enabled=1.
- Gerçek yayınlanmış il ana sayfaları: 81 TR + 81 EN = 162, 81/81 karşılıklı translation pair. Registry ana sayfa verileri 81/81, ortak konu kartı config 15.
- Sekiz ulusal/kullanım rolü TR/EN yayınlı:
  - home 377/1498, privacy 62354/2419, cities 1738/1519, about 1200/1533, contact 1202/1535, cookie 2412/2487, terms 2408/2492, claim 62359/62360.
  - Kimlikler kabul kanıtı olarak listelenmiştir, yeni runtime sabitleri değildir.

## Gerçek tarayıcı sonuçları
- /, /en/homepage/, /sehirler/, /en/cities/: 4/4 HTTP 200, doğru TR/EN, canonical Preview kendi adresi, noindex/nofollow, asistan ve harita iframe mevcut. HTML a/img/iframe özniteliklerinde eski Staging/hmt-test adresi bulunmadı.
- /en/cities/zonguldak/: 200, en-US, ortak=true, 15 konu, 8 ilçe, 5 hikâye, eski adres 0.
- /sehirler/bolu/: 200, tr-TR, ortak=true, 15 konu, 9 ilçe, 8 hikâye, eski adres 0.
- /en/cities/bartin/: 200, en-US, ortak=true, 15 konu, 4 ilçe, 8 hikâye, eski adres 0.
- /sehirler/duzce/: 200, tr-TR, ortak=true, 15 konu, 8 ilçe, 8 hikâye, eski adres 0.
- Kontrol yalnızca okuma ve 8 örnek gerçek sayfa isteğinden oluştu. 162 sayfanın her birinin görsel/HTTP kabulü olarak sunulamaz. Görsellerin R79 77/77 geri dönüş kabulü, R85–R87 asistan, R88 rota/planlayıcı ve R89 temizlik ayrıca kayıtlı.

## Canlıya geçiş için açık kalanlar
- Temiz Preview'dan hedef domain'e geçiş planı; mevcut canlı URL'ler için doğrulanmış 301/koruma listesi; sunucu ve veri yedeği ve geri dönüş yönteminin doğrulanması. Eski siteyi silme/üzerine yazma onayı yok.
- Gerçek canlı alan adı üzerindeki Polylang, canonical/hreflang, sitemap, indeksleme, harita/asistan ve işlem akışlarının kabulü. Test ortamı indeksleme/parola koruması kaldırılmayacak.
- Tamamlanmayan alt rehberler için veri hazırlığı; gerçek yeni JSON kayıt aktarma, işletme ekleme/claim/hesap/e-posta akışları ve harici AI ayrı test/karar gerektirir. Harici AI kapalı.
