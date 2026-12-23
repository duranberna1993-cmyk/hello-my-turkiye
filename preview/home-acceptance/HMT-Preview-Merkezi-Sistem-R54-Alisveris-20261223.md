# HMT Preview — R54 / R54B / R54C / R54D Alışveriş ortak sistem devri (23.12.2026)

## Kabul ve sınırlar
- Kullanıcı Zonguldak ve Bartın'ın düzeldiğini, Bolu TR ve yeni merkezî EN yolunun tamam olduğunu açıkça bildirdi.
- R54 adayında 10/10 izole mantık testi, 4 PHP lint. İlk kurulum PHP link() kapalı olduğu için geri döndü; geri dönüş hash ile doğrulandı. Bash ln/mv ile ikinci kurulum 10/10 hash başarılı. R54B 19/19, R54C 3/3, R54D 3/3 dosya hash teyitli.
- Yalnız Preview değiştirildi; Staging salt okunur kaynak, canlıya dokunulmadı. Preview kimliği, noindex=0 (blog_public=0) korundu. Bu rapor kurulum arşivi değildir.
- Düzce'ye ait onaylı alışveriş JSON'u yok; ortak boş rehber, başka il verisi yok. 81 il ve tüm TR/EN gerçek HTTP/SEO testi henüz yapılmadı. Zonguldak/Bartın EN ayrı gerçek tarayıcı kabulü ayrıca kaydedilmeli.

## R54
- Merkezî Design Center renderer + doğrulanmış ortak route; eski Zonguldak alışveriş eklentileri YÜKLENMEDİ. Zonguldak 13 TR/EN bölüm, Bartın 7, Bolu 7 (sonra R54D: 5 dolu).
- İhtiyaç duyulan 33 onaylı yükleme görseli: 3 zaten mevcut, 30 eksikti; 8.298.338 bayt kopyalandı ve kaynakla eşleşti. Sadece kullanılan dosyalar, WordPress ID'leri zorlanmadı. Fotoğraflar yerel relative uploads yolu ve doğrulanmış güncel medya seçimi ile; eski ID'ler çalışmanın ön koşulu değil. İlk 3 Zonguldak bölümünde mevcut onaylı harici Pexels URL'leri korundu.
- 4 PHP dosyası + 6 JSON. Merkezi resim paneli aynı veriyi okur. İşletme kayıtları eklenmedi/silinmedi.
- Yedek: `$HOME/HMT-R54-SHOPPING.M2E1U5qJ`.

## R54B
- 15 motif SVG'si eski bridge'de kalmıştı. Aynı hash ile DC/assets/shopping-motifs içine alındı; CSS referansları artık yerel. Eski bridge yüklenmedi.
- Eski sayfa ID 1559/1561 seçicileri, veri tabanlı item-detail ve item-grid koleksiyon işaretine dönüştürüldü. Tüm illerde kullanılabilir.
- Başlık medalyonu ve ince süs hizalandı; çakışan köşe motifleri kapsama alınarak ayrıldı. 
- Yedek `$HOME/HMT-R54B-SHOP-DESIGN.Y7em3qVQ`.

## R54C
- Alışveriş CSS'inden merkezî banner'a müdahale eden 55 seçici ayrıldı. Banner kendi ortak sisteminde çalışır. Zonguldak orijinal 3 giriş bağlantısı (AVM ve çarşılar, El sanatları, Yöresel ürünler) TR/EN geri getirildi; 13 içerik bölümü aynen korundu.
- Yedek `$HOME/HMT-R54C-SHOP-LAYOUT.1tragWpn`.

## R54D
- Bolu: 7 bölümün üçü boştu. İki boş başlık kaldırıldı; boş ipuçları bölümü gerçek, genel alışveriş planlama içeriğiyle dolduruldu. 5 dolu bölüm, 3 kısa giriş düğmesi, 18 mevcut içerik kartı ve mevcut görseller korundu. Kapak metni kısaltıldı.
- Ortak CSS: kendi öğe fotoğrafları olan item-detail/item-grid koleksiyonlarında yalnız gereksiz boş bölüm fotoğraf alanı gizlenir; gerçek bölüm fotoğrafı korunur. Tam genişlik, AVM detay kartları, yöresel ürünlerde masaüstü 3 / orta 2 / mobil 1 sütun; bordo bağlantı. Şehir/page-ID koşulu yok.
- Yedek `$HOME/HMT-R54D-SHOP-COLLECTION.tcDZUeSL`.

## Güncel dosya hashleri (hmt-design-center altında)
| Dosya | SHA256 |
|---|---|
| includes/shopping-editorial.php | 19f6f85f5b2ff08a0aa1155daf0ddd53f6e41e3c1f9bab147b0c23248db49baa |
| includes/topic-renderer.php | 48262c9b08cc16aa633ece66e11590a77fc064e81be24eb9abd9b901c7dba841 |
| includes/shopping-source.php | 4881fc3295acc6b597fcb9b771ddb54be4d780c0d5e7e9fb13e9abe838188f80 |
| includes/central-content-management.php | 880c576aea09a6435243bd75df74635e687be2c0ffefdc3d631c93f7cedd3b48 |
| assets/shopping-editorial.css | 118dc798c85387e42c49584af350ae8a48d41c3c4e15faa75e34605746bd95c3 |
| data/shopping/zonguldak.json | f6314540e7f1f23ba840f6998c99869b7f562d22c3782b9f6a0fb2060bc98364 |
| data/shopping/zonguldak.en.json | 6e33db5a84034186f13cbcf4f95a64f81b6b7cc5e1ca4826f230be0ae2e93ac0 |
| data/shopping/bartin.json | 5390ec292cdf3153745bc17a535f96af4a718825a0b8768f9cbe654629bd7ed4 |
| data/shopping/bartin.en.json | 8643f4283ca81dffe0a4d3f9526896ff38871abf24926d29ae267324f12456db |
| data/shopping/bolu.json | 994cb9ffed4c81d94b3618237c7ae2262f5461f0e9ff9682f7fb438398993699 |
| data/shopping/bolu.en.json | cfc8099e8f84c5ab1749b8b8bcd48396c7f6164b6eae9ba01f20d7e7dfdaf3b8 |

Motif dosyalarının hashleri R54B yedeğinin manifest.txt dosyasında, tümü staging onaylı kaynakla eşleşti.

## URL notu
TR: /sehirler/bolu/?hmt_konu=shopping. Yeni EN: /en/cities/bolu/?hmt_konu=shopping (kullanıcı kabul etti). Önceki /en/cities/bolu-travel-guide/?hmt_konu=shopping eski #1515 sayfasını açtı, ortak CSS ve bölüm yoktu. Bu eski adreslerin eşlemesi SEO aşamasında incelenecek; yönlendirme henüz kurulmadı. Doğru adresi kontrol etmeden tasarımı yeniden yamalama.

## Sonraki iş
Alışveriş görsel kabulünü koru, sıradaki ortak alt sayfa sistemine geç. Yeni şehirye özel PHP/CSS/JS veya ortam kapısı yok. Etkinlikler, Belediye, Spor, Hakkında, Sağlık/Ekonomi ve kalan konular, ardından merkezî veri aktarımı, işletme işlevleri, harita/asistan, tam 81 il TR/EN SEO ve güvenli canlı geçiş. Önceki R51–R53 devrini de koru.
