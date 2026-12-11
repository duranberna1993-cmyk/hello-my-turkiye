# hmt-health-bannerfix — ortak sağlık ailesi beyaz ekran ve banner okunabilirlik düzeltmesi

## Kök nedenler (depo içi kanıt)

1. **Beyaz ekranlar (Psikoloji, İşitme Cihazları, Optikler — TR/EN).** Bu üç konunun
   CSS dosyasında kapı seçicisinin **tek başına `<body>` elemanını** hedefleyen
   `display:none!important` kuralları var (`ea811e8` baseline'ından beri canlıda).
   Paylaşılan il sayfası gövde sınıfını aldığı anda tüm sayfa gizleniyor:
   HTTP 200, PHP fatal yok, beyaz ekran. Aynı üç dosyadaki
   `#hmtip-district-guide{display:none!important}` kuralları ilçe rehberini de
   gizliyordu. Diğer beş konu dosyasında bu kurallar hiç yok; kabul bulgularıyla
   birebir örtüşür.

2. **Eczaneler başlık sorunu (ekran görüntüsüyle kanıtlı) ve tüm konularda gizli
   aynı hata.** Üçlü banner işaretlemesi merkezî `hmtcb` yapısıdır:
   `banner()` işlevi (`class-hmt-health-first-content.php:1211-1221`) JSON'daki
   `top.class` etiketini `[data-hmtcb-placement="top"]` elemanına ekler ve başlığı
   `.hmtcb-zone-head` içine yazar. Merkezî tasarım dosyası
   (`plugins/hmt-central-banner/assets/banner.css`) bu bölgeyi **krem zemin
   (#f7f3eb) + koyu başlık (#382126!important) + koyu paragraf (#685a54!important)**
   olarak tanımlar. Konu dosyalarındaki
   `…-native-banner h2{color:white!important}` / `p{color:#fff8f5!important}` /
   `:is(h2,p){color:#fff!important}` / `>*{color:#fffaf7!important}` kuralları
   (özgün 1.0.0'da kırmızı `.hmtcb-zone` üzerine yazılmıştı; `ea811e8` yeniden
   yazımında zone kuralları silinince bölge merkezî krem tasarımına düştü ama
   beyaz metin kuralları yerinde kaldı) merkezî koyu renkleri ezer → **krem zemin
   üzerinde beyaz başlık**. Eczaneler'de görünen budur; diğer konularda bölge
   beyaz ekran arkasında kaldığı için aynı hata gizliydi.

3. **Krem konteyner kuralları.** Aynı dosyalarda kırmızı `#a3263a` kurallarının
   hemen ardından gelen başıboş `background:#fffaf5/#fffaf6!important` kuralları
   kazanıyor; Eczaneler'in canlı kopyasının kremle bitmesi konu dosyalarının
   hash-pinli olmadığını, dolayısıyla düzeltmenin konu kaynakları üzerinden
   yapılması gerektiğini gösterir.

## Düzeltme (yalnızca bozuk kuralların çıkarılması — yeni tasarım yok)

- Altı konu CSS dosyasında (psychology, hearing, opticians, pharmacies, dentistry,
  clinics): gövde gizleme, ilçe rehberi gizleme, başıboş krem zemin kuralları ve
  banner içindeki beyaz metin bildirimleri kaldırıldı. Toplam: **32 kural
  kaldırıldı, 12 kuraldan yalnızca açık renk `color:` bildirimi çıkarıldı**
  (yazı tipi korunudu). Birebir önce/sonra listesi:
  `KALDIRILAN-KURALLAR.md`.
- Banner, merkezî `banner.css` tasarımına döner: krem bölge + koyu başlık + koyu
  paragraf; konuların kırmızı premium konteyneri ve motifleri yerinde kalır.
  Merkezî banner dosyasına **dokunulmaz** (aşağıdaki SHA koruması).
- Sürümler iki çağrı noktasında eşit artırıldı: psychology `1.0.3`, hearing
  `1.0.2`, opticians `1.0.4`, pharmacies `1.0.8`, dentistry `1.0.2`,
  private_clinics `1.0.3`.

## Zonguldak doğrulaması

- Konu CSS'leri Zonguldak TR'de `page 6984 + ?hmt_konu=<topic>` iken yüklenir
  (`hmt_psychology_zonguldak_target()` vb.) ve aynı kapı kuralları orada da
  geçerlidir; `serialize()` (`class-hmt-health-first-content.php:1124-1126`)
  `data-hmt-guide-first` özniteliğini koşulsuz yazar. Bu yüzden kaldırılan
  kurallar Zonguldak TR'de de aynı bozulmaları üretiyordu: gövde gizlemesi sayfayı
  bazen tümüyle gizleyebiliyordu, ilçe rehberi gizlemesi Zonguldak'ın ilçe
  rehberini de kapatıyordu, krem/beyaz kuralları Zonguldak banner'ını da bozuyordu.
- Kaldırılan 32 kuralın **hiçbiri tasarımsal bir öğe değildi**: hepsi ya
  görünürlük bozan ya da merkezî krem tasarımın üzerindeki yanlış renk
  ezilmeleriydi. Zonguldak'ın premium kırmızı konteyneri, hero'su, kartları,
  motifleri ve tüm diğer kuralları (32+12 düzenleme dışındaki her şey)
  değişmeden korunur; ilçe rehberi Zonguldak'ta da geri gelir.
- Paylaşılan şehir kapsamı değişmedi: `hmt-registry-health-shared` yalnızca
  `shared_guide=true` illere verilir; Zonguldak özel (bespoke) kalır.

## Merkezî banner SHA-256 koruması

`58907aa7d78fcae15f51ef1f6aefd0f4e2f0a5dfff0090cf7fd75f67fee44f49` değeri
pakete gömülüdür ve **sabit** olarak
`plugins/hmt-central-banner/hmt-central-banner.php` dosyasına uygulanır
(yol sabittir, override değişkeni yoktur; CSS ve PHP hash'leri karıştırılmaz):

- `hazirla.sh`: kurulum hazırlığından **önce** doğrular; uyuşmazsa hazırlık durur.
- `kur.sh`: kurulum **öncesi** WordPress staging kimliğini (bootstrap tabanlı,
  salt okunur `staging.php`) ve payload bütünlüğünü (`PAYLOAD.sha256`) doğrular;
  yedekleme öncesinde ve `staging.php` kabulünden sonra banner SHA'ını doğrular.
- `geri-al.sh` ve `kurtar.sh`: geri yükleme **sonrası** doğrular.
- Uyuşmazlıkta işlem fail-closed durur ve canlı hash çıktıya yazılır.

## BASE politikası

`BASE.sha256` canlı sunucudan alınmaz; **son kurulu, doğrulanmış `2498ab9`
kaynak blob'larından** üretilip pakete gömülüdür (13 dosya). `hazirla.sh` canlı
hash BASE ile uyuşmazsa otomatik kabul etmez. `kur.sh` ve `kurtar.sh` da
BASE/CANDIDATE dışı hash görürse hiçbir dosyanın üzerine yazmaz.

## Sunucuda kurulum

Paket dizinini sunucuya kopyaladıktan sonra:

```bash
bash hazirla.sh <repo-koku>   # payload + pinli BASE dogrulamasi + banner SHA + manifestolar
bash kur.sh <repo-koku>       # kimlik + payload dogrulamasi, yedekle, kur, kabul, banner SHA
```

Geri alma ve kurtarma: `geri-al.sh` (kurulu CANDIDATE durumundan doğrulanmış
geri yükleme + banner SHA), `kurtar.sh` (WordPress bootstrap'ına bağımlı olmayan
kurtarma; BASE/CANDIDATE dışı hash görürse hiçbir dosyanın üzerine yazmaz).
