# R58 — İl Hakkında (23 Aralık 2026)
Kullanıcı görsel kabulü: "cok iyi" (12:29 TRT). R58_KURULUM_OK, 18 dosya; PHP lint ve 8/8 izole mantık testi geçti.
- Mevcut HMT Design Center, doğrulanmış merkezî istek ve JSON üzerinden ortak Hakkında sağlayıcısını yükler. Eski il-özel eklenti kurulmadı. Zonguldak onaylı TR/EN metinleri ortak JSON'a taşındı: 4 bilgi, 4 tarih olayı, 8 ilçe, 4 SSS, 5 içerik fotoğrafı. Bartın 4 ilçe, 4 SSS, 5 içerik fotoğrafı; Bolu 9 ilçe, 6 SSS, 3 fotoğraf; onaylı veri korundu. Bolu'da yalnız 4 eski staging görsel adresi yerel taşınabilir adreslere çevrildi. Düzce'de veri yok, başka il verisi gösterilmez.
- 9 SVG motif, 4 eksik yerel fotoğraf aktarıldı. 4 mevcut fotoğraf birebir doğrulandı. Toplam kontrol edilen medya 3.617.023 bayt. 8 rakip banner CSS kuralı çıkarıldı; tek merkezî banner yolu. Fotoğraf kaynak/lisans bilgileri korundu. Preview noindex/kimlik kontrolü geçti. Staging ve canlı yazılmadı.
- Yedek: HMT-R58-ABOUT.5daGG0QO; manifest.txt.
## Kurulu SHA-256
- hmt-design-center/hmt-design-center.php: 89c63e9f40bafb1a3fc3a0320e789f4f252f58b99ec237ba06792c8d9e92c768
- hmt-design-center/includes/about-editorial.php: d660ecc2e227365ab0264c2725626495366ce8360f53b8ab821386ac01b2bf2a
- hmt-design-center/assets/about-shared/about.css: db8f48f204c3d60c68fa7579e32b0239c1ffecccc5ec08cb1704faaa9b625bd4
- hmt-central-core/modules/integrated-pilot/data/about/zonguldak.json: 6062054c1acfdacb998b7ed960883b3b11bcaed96e0f7219766122bfcd914782
- hmt-central-core/modules/integrated-pilot/data/about/bolu.json: 4fadc6e1d4393f06f4e417c1733c589c5555c2b7f62c7bd1189dae31610facb0
- Bartın JSON değişmedi: 9d0ff49f6539c19e7ed125f6cd5ad2f551e1eaf83f85864c6c1fe9760090eed8
Bu devir kaydıdır, canlı kurulum paketi değildir. Sırada tarih, sahil, ekonomi ve sağlık sağlayıcılarının mevcut ortak çalışma yollarının denetimi; tamamlanmış sistem yeniden geliştirilmez.
