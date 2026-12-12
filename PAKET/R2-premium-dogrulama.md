# Düzce Tatil Planlayıcı R2 son düzeltmesi

Özgün Library arşivinin SHA-256 değeri `40da8c0f2377c96a840aa2bb26ae76fc6ac7cc5e547e98712753b66e92755bcd`. İncelenen Git tabanı `feature/hmt-shared-holiday-planner`, `f4e13da7065406feb90e15fd3dd5d6bcbace8231`. Bu taban R2 kurulumundan önceki eklentiyi içeriyor. Tek dosyalık CLI aracı, staging'de kurulu R2 PHP dosyasında yalnız konu bölümü seçicisini değiştirir.

## HTTP gözlemi

| Kontrol | TR | EN |
|---|---:|---:|
| Temel düzen işareti | 1 | 1 |
| Premium işareti (önce) | 0 | 0 |
| tips, grid, district | 1, 1, 1 | 1, 1, 1 |
| topics (eski kimlik) | 0 | 0 |
| bottom, hero | 1, 1 | 1, 1 |
| Konu sayfasının gerçek keşif bölümü | 1 | 1 |

Girişler [TR](https://staging.hellomyturkiye.com/sehirler/duzce/?hmt_konu=holiday_planner) ve [EN](https://staging.hellomyturkiye.com/en/cities/duzce/?hmt_konu=holiday_planner). TR kaydının SHA-256 değeri `486f56196d03da0e4d5a2ea10dfb1e38285d1a5e1ac3683a2acb0d7eb4484fde`, EN kaydınınki `542501d2dd13c17e0ef607508b28a9711e719bd6dd42ed6f2832132e307b9eaa`.

Core konu sayfası üreticisi `HMT_IP_Motion_City::topic_navigation` ile `section#hmtmotion-more-guides` döndürüyor. R2 yalnızca `section#hmtip-topics` bekliyor. Depodaki banner kancası 1100, temel düzen kancası 3001 önceliğinde. Registry, çıktı tamponunda konu gezinmesini daha sonra dönüştürebiliyor. Tablodaki değerler son HTTP gövdesinden alındı. Araç, gerçek premium fonksiyonunun altı ara sonucunu ve alternatif kimliği her iki dilde ayrı ölçer. Tam olarak 1,1,1,0,1,1,1 elde edilirse tekil ve dengeli bölüm kontrolünü koruyan seçiciyi uygular.

## Yerel sonuç ve staging kabulü

PHP 8.4 lint, hem CLI aracında hem değiştirilmiş renderer'da geçti. İki gerçek HTTP kaydı özgün PHP renderer'ından düzeltmeyle geçirildi. WordPress medya ve URL işlevleri bu yerel testte taklit edildi. TR ve EN için 11 bölüm sırası, kart sayıları, uyarı ve dört SSS, iki üçlü banner, 15 konu ve footer doğrulandı. Aynı düzenin ikinci kez uygulanmaması, iki ayrı konu bölümü bulunduğunda işlemin reddedilmesi ve premium verisi olmayan girdinin korunması da geçti. Görsel kabul Birol'a ait.


## 12 Aralık 2026 staging kabulü

Mevcut R2 korunarak uygulandı. Önce HMT-DUZCE-PLANNER-R2-BACKUP.ea7b82430cc9 manifestindeki dört yedek ve dört etkin dosya eşleşti. Staging kökü, veritabanı, adresler, wpjm_ ve blog_public=0 doğrulandı. PHP 8.3 lint geçti.

- the_content 3001 içindeki geçici ölçüm TR ve EN için aynı sonucu verdi. tips, grid, district, topics, bottom, hero, alternate sırasıyla 1,1,1,0,1,1,1.
- Kalıcı fark yalnız bridge satır 646. Tekil ve dengeli bölüm şartı korundu. Motor, JSON ve CSS değişmedi. Geçici ölçüm kaldırıldı.
- Son HTTP 200 TR ve EN. Her birinde 11 bölüm sırası, bir form, kapak ve dört vitrin görseli, 3+2 ipucu, iki rota grubu, 3+3 banner kartı, dört SSS, uyarı ve 15 konu geçti.
- Premium alanı olmayan Bartın TR form ve bölüm etiketlerinin önce ve sonra SHA-256 değeri aynı kaldı. `50ab0932a3fbbdcf1a2e6b8833fe7dbc4b0a693a651c30c9463836db54cca84c`
- Snippet 11 pasif. 12 HMT Tatil Planlayici Final etkin ve global. wp_footer üzerinden hmtCreatePlanBtn arıyor. Yeni form hmtZCreatePlanBtn kullanıyor. the_content çakışması görülmedi. İkisi de korundu.
- Son blog_public=0. Görsel kabul Birol'da. Rota ve sağlayıcı testleri tekrarlanmadı.

## Geri dönüş

Bu dal eski eklenti tabanını içerir. Tam paket kurulmaz. CLI aracı yalnız özgün R2 üzerinde çalışır. Yeniden çalıştırmayın.
Yalnız staging için aşağıdaki komut etkin özet ve yedeği doğrulayarak tek PHP dosyasını geri alır. Sonrasında iki dilin sayfa önbelleğini yenileyin.

```bash
(
set -eu
a=/home/hellomyt/public_html/hmt-test/wp-content/plugins/hmt-zonguldak-holiday-bridge/hmt-zonguldak-holiday-bridge.php
b=/home/hellomyt/HMT-R2-fix-c20af9b2ed769dd9/bridge.php
test "$(realpath "$a")" = "$a"
echo "0f81ee224f77e122d73e671038f3edd862ec8ecd028afee35623586edcac2253  $b" | sha256sum -c -
t=$(mktemp "$(dirname "$a")/.restore.XXXXXXXX")
trap 'rm -f "$t"' EXIT
cp "$b" "$t"
chmod --reference="$a" "$t"
/opt/cpanel/ea-php83/root/usr/bin/php -l "$t"
echo "6f842774de940496a219d758088d574f19d96be0d2b1b8bbac4634bb22f194be  $a" | sha256sum -c -
mv "$t" "$a"
cmp "$b" "$a"
)
```
