# Düzce Konaklama teknik kabulü · 12 Aralık 2026

Yalnız staging. Devir cb344c91, özgün ZIP ve K77iJFIN slug düzeltmeli kaynak kullanıldı. Önceki journal rolled_back, 112 kimlik yok, dört dosya önceki özetle aynı. Eski kanıtlar korundu. Paket ve dört veri özeti devir kaydıyla eşleşti. Gerçek kaynak Reflection ve SHA-256 ile doğrulandı.

## Ortak şablon

accommodation-editorial.php önce 247c2bc9cf8757189d1eb30c3c9ae7109c62ca88b2b44ff52c908c4ceb421106, sonra e48822e693911093bfff4ed63c8b58766c889905534700dccbf67f2f53ea63fe. Mevcut img korunur. Eksikse aynı yerel paylaşım görseli ve kullanılabilir medya doğrulanarak eklenir. Rank Math noindex için canonical kancasını kaldırıyordu. Doğrulanmış ortak Konaklama sayfasında blog_public=0 ve canonical üreticisi devreden çıktığında sayfanın kendi bağlantısı yazılır. Başka konu, eklenti veya şehir koşulu eklenmedi.

## Medya ve kurulum

Ön kontrolde dört eski ek yoktu. Directorist class-listing-db.php önizlemeyi listing silinirken wp_delete_attachment ile siliyor. Önceki silinmenin olay günlüğü yok. hmt-81il-v5-db-yedek-20261206-194714 ve hmt-9d-backup.6SsB9ZCI yedeklerinden yalnız 429/431/433/478 ekleri, üstveri, dil ilişkileri ve 15 görsel dosyası denetlenip kurtarıldı. Adayın geri alma işleminde yalnız listing silme döngüsü sırasında pre_delete_attachment ile ekler korunur. Önceki kur.php geri dönüş için kullanılmaz.

- Yeni TR asıl → medya eşleşmeleri 10663→429 Turan, 10665→431 Konsopa, 10667→433 Hızel, 10685→478 Turkuaz Beach. İki dilde ilk üçü ilgili bannerlarda. Temel kartlar fotoğrafsız. Turkuaz fotoğrafı kayda bağlı. Kalan 52 kayda görsel uydurulmadı.
- Journal applied, 112 kayıt, 56 çift. 8 ilçe, sağlayıcı, iletişim, sahiplenme ID, korunan dosyalar geçti. 16 bekleyen aday alınmadı.
- PHP lint ve değişmemiş http-check.php TR/EN geçti. 56 temel kart, bölüm sırası, filtre, üst/alt banner, tek kapak 10547 (1280×720), dile özgü alt, OG/Twitter, tek canonical, og:url, WebPage primaryImageOfPage ve noindex. Görsel kabul Birol'da. Tarayıcıda filtre tıklaması ve motiflerin görünümü ayrıca sınanmadı.
- Bartın TR aynı üretim yolunda önce/sonra kapak HTML aynı. İzole fixture-81 için gerçek ortak merge, editorial fonksiyonu ve değişmeyen kapak bloğu TR/EN geçti. Paylaşım URL'si testte sabitlendi. Bu, yeni il HTTP veya 81 il toplu kabulü değildir.
- TR SHA-256 1dcb93a09ebd6372ef1586693f6b003ef2ca553ebbed708d23fe0af4ef55e95a
- EN SHA-256 da2a43138658603d9244bccb89faa0c37322fc00f0af5dfbd801815f6b63d6a7

## Özel staging kanıtı ve geri dönüş

/home/hellomyt/HMT-STAY.B5T4j2JV altında original.php, new.php, candidate, state/journal.json, state/tr.html, state/en.html ve run.log. Aday kur.php 3789ccae0bd8c2c3846dabdc107277128d6725835e5597c442eaff4d12f9e535, kur.sh d49ac2e387d62462b0aa06d6470de4de2e15c9696c3472a743bfc3f6f193966c. Tekrar kurmayın. Aşağıdaki işlem yalnız geri dönüş gerektiğinde uygulanır. Başka değişiklik varsa durun. Kurtarılan özgün medya ve önceden oluşturulan konumlar korunur.

```bash
(
set -eu
w=/home/hellomyt/HMT-STAY.B5T4j2JV
a=/home/hellomyt/public_html/hmt-test/wp-content/plugins/hmt-design-center/includes/accommodation-editorial.php
test "$(realpath "$a")" = "$a"
echo "e48822e693911093bfff4ed63c8b58766c889905534700dccbf67f2f53ea63fe  $a" | sha256sum -c -
echo "247c2bc9cf8757189d1eb30c3c9ae7109c62ca88b2b44ff52c908c4ceb421106  $w/original.php" | sha256sum -c -
/opt/cpanel/ea-php83/root/usr/bin/php -l "$w/original.php"
bash "$w/candidate/kur.sh" --rollback
t=$(mktemp "$(dirname "$a")/.stay-XXXXXXXX")
cp -p "$w/original.php" "$t"
cmp "$a" "$w/new.php"
mv "$t" "$a"
cmp "$a" "$w/original.php"
)
```
