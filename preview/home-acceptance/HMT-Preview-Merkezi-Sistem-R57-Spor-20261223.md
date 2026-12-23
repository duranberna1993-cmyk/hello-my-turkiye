# HMT Preview — R57 Spor kabulü (23 Aralık 2026)

Kullanıcı görsel kabulü: "güzel" (12:22 TRT). Terminal: R57_KURULUM_OK, 22 dosya, 8/8 izole mantık testi. Gerçek canlı ortam testi değildir.

## Mimari
- HMT Design Center ortak sports-editorial sağlayıcısı, doğrulanmış merkezi şehir/konu/dil isteğine bağlı. Eski hmt-sports-zonguldak eklentisi kurulmadı. Zonguldak'ın onaylı iki dilli verileri ortak JSON'a dönüştürüldü; Bartın ve Bolu aynı şablonu kullanır, kayıtları korunur. Düzce verisi yok; başka ilden kopyalanmaz.
- Zonguldak/Bartın 8 branş, 4 tesis, 6 SSS; Bolu 12 branş, 7 tesis, 6 SSS. TR/EN mantık testleri geçti. 13 SVG ve 4 onaylı fotoğraf (3.931.341 bayt) aktarıldı. Bartın onaylı Spor-sayfasi.jpeg kapağı korunarak yerel taşınabilir adres kullanıldı.
- 14 rakip banner CSS kuralı kaldırıldı; mevcut merkezî banner sağlayıcısı tek kaynak. Fotoğraf lisans bilgileri korundu. Staging yalnız okunmuş, canlı değiştirilmemiş, Preview noindex korunmuş.
- Yedek: HMT-R57-SPORTS.QeQufNFW (hesap ana dizini). Manifest dosyası mevcut.

## Kurulu SHA-256
`hmt-design-center/hmt-design-center.php` 09f6e70b64e92c4798423299bcba02854319b826e4efa03b63aa70d38be6f5ff
`hmt-design-center/includes/sports-editorial.php` c82ab7b21992cc77a9b257dc7e7cfbdc1b27e3137464a6be5e51c5330b9f5c05
`hmt-design-center/assets/sports-shared/sports.css` d0823d810b17c62a4de18d7403e749533803f31f54183bc3084ca55b22a30ae5
`hmt-central-core/modules/integrated-pilot/data/sports/zonguldak.json` bffdb96ec453f81a7745825ee9c83a7c16d73ca0988273a701be2ecf50b45b89
`hmt-central-core/modules/integrated-pilot/data/sports/bartin.json` 4e63361153ce903ccad2045603b810f570d1d36f01b1bfb898c07d916c2afd5b
Bolu JSON değişmedi: c0278502474d4e176a894b6d798254a698fe646a3000e6b22429787ddafdf5fa

Sırada il Hakkında ortak sağlayıcı. Devamında diğer konu sağlayıcılarının denetimi, toplu veri aktarımı, işlev/URL/SEO kabulü ve canlıya geçiş öncesi tam yedek. Bu kayıt kurulum paketi değildir.
