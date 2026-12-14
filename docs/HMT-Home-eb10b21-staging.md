# İl ana sayfası başlıkları · 15 Aralık 2026

Staging kurulumu geçti. Kaynak eb10b21e354b27a32a36b5188b2e39c7762103e1.
tools/home80/releases/HMT-Home-eb10b21.tar.gz
SHA-256 `5a2b62e0b1d5517d819905e8b7b455cbccf269775e31eb5b66ae7722d66e9900`.

Altı kurulu PHP dosyasının özeti kaynak öncesiyle eşleşti. Arşiv özeti sunucuda doğrulandı. Staging yolu, veritabanı, home, siteurl ve blog_public=0 kontrol edildi. --backup, --check, PHP lint ve --apply geçti. Altı yeni dosyanın SHA-256 değeri eşleşti. Kurulumda hata olmadı. Dosya değişiminde hata sonrası otomatik dönüş yerel kopyada sınandı.

Yalnız /sehirler/bolu/ ve /en/cities/bolu/ kontrol edildi. Tasarım Merkezi Metinler sekmesinden TR genel üst başlık sekiz kartta, kart üst başlığı bir kartta göründü. EN başlangıçta yedi boş alan içerdiğinden ilk kartta geçici HMT QA EN başlığıyla kart önceliği ve özel etiket kaldırılınca genel etikete dönüş doğrulandı. İki dilde Chrome ve oturumsuz HTTP sonuçları eşleşti. Deneme alanları eski boş değerlerine döndürüldü. Son ziyaretçi kontrolünde test metni kalmadı.

Her dilde HTTP 200, noindex, yedi büyük alan, 15 konu kartı, tek ortak footer ve başlangıçtaki anlatım fotoğraf adresleri korundu. TR altı görsel yüklendi. EN sıfır görsel, yedi görünür boş alan. TR iki ek kartın grubu 1280/800/360 px genişliklerde 4/2/1 sütun, yatay taşma yok. EN'de ek kart olmadığı için ızgara ölçülmedi. Başka il veya canlı site test edilmedi.

## Gerekirse yalnız bu altı dosyayı önceki sürüme döndürme

```bash
python3 -B /home/hellomyt/titles.QAIwHHow/HMT-Home-eb10b21/install.py --rollback /home/hellomyt/hmt-titles-96w_ogy5
```

Geri alma staging kimliğini, kurulu aday ve yedek özetlerini denetler. Sonradan değişmiş dosya varsa durur. Metin kayıtlarına yazmaz.
