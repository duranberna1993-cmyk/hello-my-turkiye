# hmt-health-bannerfix — ortak sağlık ailesi beyaz ekran ve banner okunabilirlik düzeltmesi

## Kök nedenler (depo içi kanıt)

1. **Beyaz ekranlar (Psikoloji, İşitme Cihazları, Optikler — TR/EN).** Bu üç konunun
   CSS dosyasında, kapı seçicisinin **tek başına `<body>` elemanını** hedefleyen
   `display:none!important` kuralları var (`ea811e8` "Current staging baseline"
   anlık görüntüsünden beri canlıda):

   - `psychology.css`: 2 bağımsız gövde kuralı + 1 seçici liste kolu
   - `hearing.css`: 4 bağımsız gövde kuralı + 2 seçici liste kolu
   - `opticians.css`: 3 bağımsız gövde kuralı + 2 seçici liste kolu

   Paylaşılan il sayfalarında gövde premium sınıfını aldığı anda tüm sayfa
   gizleniyor: HTTP 200, PHP fatal yok, beyaz ekran. Aynı üç dosyadaki
   `#hmtip-district-guide{display:none!important}` kuralları da ilçe rehberini
   gizliyordu (Eczaneler'de yok — tutarsızlık kanıtı). Diğer beş konu dosyasında
   bu kurallar hiç yok; kabul bulgularıyla birebir örtüşür.

2. **Krem zeminde beyaz başlık.** Aynı dosyalarda `.hmt-*-native-banner`
   seçicisi birden çok kez tanımlı ve kırmızı `#a3263a` kurallarının hemen
   ardından gelen başıboş `background:#fffaf5/#fffaf6!important` kuralları
   kazanıyorken başlıklar `color:white!important` ile zorlanıyor. Özgün 1.0.0
   tasarımında (`ec999cc`) banner bölgesi kırmızı, başlıklar beyazdır; krem
   kuralları sonradan gelmiş bozuk yamalar. Eczaneler'in canlı kopyasının da
   kremle bitmesi (depoda kırmızıyla bitmesine rağmen) konu dosyalarının
   hash-pinli olmadığını ve paylaşım katmanı dışından güvenilir düzeltme
   yazılamayacağını gösterir.

## Düzeltme (yalnızca bozuk kuralların çıkarılması — yeni tasarım yok)

- `psychology.css`, `hearing.css`, `opticians.css`: gövde gizleme kuralları,
  `#hmtip-district-guide` gizleme kuralları ve başıboş krem banner kuralları
  çıkarıldı (toplam 21 kural). Banner, dosyaların kendi özgün premium kuralıyla
  (`#a3263a` + beyaz başlık + motifler) kalır; Zonguldak'a ve merkezî banner
  dosyasına (SHA `58907aa7…`) dokunulmaz.
- Aynı üç eklentinin PHP'leri ve `class-hmt-health-first-content.php` STYLES
  haritası: CSS sürümleri `1.0.2→1.0.3`, `1.0.1→1.0.2`, `1.0.3→1.0.4`
  (tarayıcı önbelleği bozma; iki çağrı noktasında da eşit).

## BASE politikası

`BASE.sha256` canlı sunucudan alınmaz; **son kurulu, doğrulanmış `2498ab9`
kaynak blob'larından** üretilip pakete gömülüdür. `hazirla.sh` canlı dosyaların
hash'i BASE ile uyuşmazsa otomatik kabul etmez, kurulum hazırlığını
durdurur (fail-closed). `kur.sh` ve `kurtar.sh` da BASE/CANDIDATE dışı hash
görürse hiçbir dosyanın üzerine yazmaz.

## Sunucuda kurulum

Paket dizinini sunucuya kopyaladıktan sonra:

```bash
bash hazirla.sh <repo-koku>   # payload + pinli BASE dogrulamasi + manifestolar
bash kur.sh <repo-koku>       # yedekle, dogrula, kur, staging.php kabulü
```

Geri alma ve kurtarma: `geri-al.sh` (kurulu CANDIDATE durumundan doğrulanmış
geri yükleme), `kurtar.sh` (WordPress bootstrap'ına bağımlı olmayan kurtarma;
BASE/CANDIDATE dışı hash görürse hiçbir dosyanın üzerine yazmaz).
