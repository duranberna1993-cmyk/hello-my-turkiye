# Hello My Türkiye — Nihai teknik devir

**Başlangıç noktası:** staging, Zonguldak, İşitme EN. Özgün rehber ilk HTML’de çalışıyor. EN Merkezî Banner ve otomatik çeviri kapalı 390 px bileşik kabulü açık. Bu devirde sunucuya yazılmadı ve önceki saha ölçümleri tekrarlanmadı.

1. Önce [kanıtlanan İşitme çözümünü](01-ISITME-EN-KESIN-COZUM.md) ve [kabul kayıtlarını](05-TEST-VE-KABUL.md) okuyun.
2. `kaynaklar/sunucu/` altındaki dosyalar belirtilen staging kurulumundan salt okunur alındı. `kaynaklar/degisiklik-oncesi/` dosyası sunucudan alınan gerçek diff ve çalışan dosyadan ters uygulanarak elde edildi. Sunucu yedeğinin SHA-256 değeriyle birebir eşleşiyor. Ayrıntılar `kaynaklar/KAPSAM.md` içinde.
3. Bir sonraki iş, yetki verildiğinde, [EN banner ve çevirisiz 390 px](03-MERKEZI-BANNER.md) veya [diğer sağlık sayfalarının ayrı teşhisi](02-DIGER-SAYFALAR-COZUM-YONTEMI.md). Kurulu İşitme onarımını tekrar yüklemeyin.
4. [Geri dönüş ve güvenli işlemler](06-KURULUM-VE-GERI-DONUS.md) ile [tek kalan işler listesi](04-KALAN-GOREVLER.md).

## Değişmez kurallar

- Zonguldak 81 ilin özgün tasarım referansıdır. Bartın ikinci pilottur. Yayılım, pilotların kabulü ve ayrıca onaydan sonra.
- Tienne 400/700, bordo #A3263A, krem #FFF8F4, özgün motifler, görseller ve düzen korunur. Eski altyapı uğruna Zonguldak tasarımı feda edilmez.
- Mevcut 73 işletme korunur. TR/EN arasında kopya kayıt açılmaz. Kimlik, sıra ve kart statüleri doğrulanır.
- Tatil Planlayıcı, Hastaneler, Harita, Asistan, Seyahat Merkezi ve canlı site kapsam dışı. Geniş eklenti değişikliği veya genel cache temizliği yapılmaz.
- Gerçek tarayıcı kabulü otomatik çeviri kapalıyken yapılır. Test edilmeyen işler açık kalır. Önceki PASS, aynı kaynak ve kapsam için yeniden görev açmaz.

[İşitme EN staging](https://staging.hellomyturkiye.com/en/cities/zonguldak/?hmt_konu=hearing_aids) · [İşitme onarım kaydı a1aadb6](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/a1aadb6d8843aa7a5d4abe6d70fcdd01fb373479)
