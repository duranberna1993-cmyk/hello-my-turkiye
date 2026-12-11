# hmt-health-bannerfix — ortak sağlık banner okunabilirlik düzeltmesi

Kök neden: eski Zonguldak konu stillerinde (`psychology.css` · `hearing.css` ·
`opticians.css` · `pharmacies.css` · clinic/dental) `.hmt-*-native-banner`
seçicisi aynı gövdede 20+ kez tanımlı ve dosya sıralaması **krem zemin
tanımıyla bitiyor**; başlıklar ise aynı seçicilerle `color:white!important`
olarak zorlanıyor. Sonuç: üst/alt üçlü bannerlarda krem zemin üzerinde beyaz
başlık. Bu, paylaşılan rehberlerde `[data-hmt-guide-first]` kapısı üzerinden
81 ilin tamamında ve TR/EN'de aynı şekilde görülür.

Düzeltme (3 dosya, Zonguldak'a ve merkezî banner dosyasına dokunmaz):

- `plugins/hmt-central-registry/assets/health-guides.css` — yalnız
  `body.hmt-registry-health-shared` kapsamında (paylaşılan rehberler,
  Zonguldak bu sınıfı hiç almaz) `*-native-banner` elemanlarına deterministic
  koyu degrade zemin + beyaz metin.
- `class-hmt-health-first-content.php` ve `class-hmt-health-design.php` —
  ortak stil sürümü `0.4.3` → `0.4.4` (önbellek bozma, iki çağrı eşit kalır).

## Sunucuda kurulum

Paket dizinini sunucuya kopyaladıktan sonra:

```bash
bash hazirla.sh <repo-koku>   # payload + BASE (canlı hash'ler) + tüm manifestolar
bash kur.sh <repo-koku>       # yedekle, doğrula, kur, staging.php kabulü
```

Geri alma ve kurtarma: `geri-al.sh` (kurulu CANDIDATE durumundan doğrulanmış
geri yükleme), `kurtar.sh` (WordPress bootstrap'ına bağımlı olmayan kurtarma;
BASE/CANDIDATE dışı hash görürse hiçbir dosyanın üzerine yazmaz).
