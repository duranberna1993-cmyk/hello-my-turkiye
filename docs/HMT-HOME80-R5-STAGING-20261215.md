# R5 ortak il ana sayfası · 15 Aralık 2026

Staging kurulumu tamamlandı. Kaynak 44a7dbb, paket 0ca3289.
HMT-HOME80-R5.tar.gz SHA-256 `49b52b10dbb62c04e82cb9462e55adb45a026c7ab1fea8efc05d6ceb117f77f0` yerelde ve cPanel'de eşleşti.
Arşiv açılırken ileri zaman damgası uyarısı çıktı. Ön kontrol staging adreslerini, veritabanı kimliğini, blog_public=0, 4 R4 dosyasını ve paket içeriklerini doğruladı. Üç PHP dosyası lint kontrolünden geçti. --apply sonrası 4/4 R5 doğrulandı.

## Ortak iskelet kabulü

Tek örnek, /sehirler/bolu/ ve /en/cities/bolu/. Oturumsuz HTTP 200 ve noindex her iki dilde korundu. TR'de 7 büyük alandan 3'ü fotoğrafsız, EN'de 7/7 tamamen boş ve görünür. Oturum açık Chrome'da masaüstünde yedi alanın her biri 285 piksel yüksekliğinde, fotoğraf solda. TR'de iki vitrin, 15 konu kartı, tek ortak footer görüldü.

Tasarım Merkezi Görseller'den bir ek kartın kaynak fotoğrafı geçici gizlendi. Oturumsuz HTTP yanıtı 2 ayrı grup içerdi. Chrome'da 1280 pikselde her grup dört sütunlu, ikinci grup ilk kartın altından 14 piksel sonra başlıyor. 360 pikselde iki grup tek sütunlu. Yatay taşma gözlenmedi. wave.svg HTTP 200 image/svg+xml, motifler kartların içinde. Örnekte 2 ek kart bulunduğundan dört dolu kartlı satır gerçek veride sınanmadı.

Kaynak fotoğrafı yeniden açıldı. Metinler'den sıra değiştirildi ve gerçek çıktıda iki kartın fotoğraflarıyla birlikte yer değiştirdiği görüldü. Geçici sıra kaldırıldı. Özgün sıra, iki fotoğraf ve ilk grup geri geldi. Yeni içerik veya medya eklenmedi. Zonguldak ve diğer konular incelenmedi, canlıya kurulum yapılmadı. Geri dönüş gerekmedi.

## Gerektiğinde R4'e dönüş

```bash
cd /home/hellomyt/home-r5.VvCwoJP2 && python3 -B HMT-HOME80-R5/install.py --rollback /home/hellomyt/hmt-home-r5-5t6kszaj
```
