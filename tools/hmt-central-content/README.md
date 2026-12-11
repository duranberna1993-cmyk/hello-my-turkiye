# HMT Merkezî İçerik Adayı — Konaklama + Eczaneler (c962576)

Küçük, hash kontrollü, geri alınabilir kabul paketi. ChatGPT denetimi kurulum öncesi
5 zorunluluğun tamamlanmasını içerir; kurulum ve gerçek tarayıcı kabulü ChatGPT tarafından
yapılır. Bu paketi hazırlayan oturum sunucuya hiçbir değişiklik uygulamamıştır.

## Kapsam

`CHANGED.txt` (6 dosya, BASE = doğrulanmış `45f53b1` blob'ları):

- `plugins/hmt-central-registry/includes/class-hmt-health-first-content.php`
  — `{{shared:key}}` token çözümleme (`shared_editorial_texts`, `resolve_shared_editorial`, fail-closed)
- `plugins/hmt-central-registry/data/health-layouts/bartin/pharmacies/tr.json` + `en.json`
  — 4 ortak metin token'a çevrildi
- `plugins/hmt-design-center/includes/accommodation-editorial.php`
  — `array_replace_recursive` yerine `hmt_dc_stay_shared_merge()`: shared taban + şehir overlay,
    listeler bütün olarak şehirden, yalnız düz sözlükler derinlemesine birleşir
- `plugins/hmt-design-center/data/accommodation/bartin.json` + `bartin.en.json`
  — `schema_version`/`language`/`sources` çıkarıldı (artık shared'ten geliyor)

`CREATED.txt` (1 dosya):

- `plugins/hmt-central-registry/data/health-shared/pharmacies.json` — tek merkezî kaynak

## Kabul testi

`shared-editorial-test.php` (CLI, salt okunur):

```
php shared-editorial-test.php <plugins-üst-dizini>
```

Testler: (1) shared TR/EN değerleri == Zonguldak onaylı first-render karşılıkları,
(2) Bartın çözümlemesi birebir korunuyor, (3) fail-closed yollar (eksik/boş/geçersiz/bilinmeyen
token → layout null), (4) dil map ayrıklığı, (5) DC merge semantiği (liste bütünlüğü,
sözlük dolgusu, tam şehir dosyası case'i, gerçek Bartın dosyaları).

## Akış

```
bash hazirla.sh <repo-kökü>   # aday üzerinde PHP testi + php -l + BASE/banner/canlı kontrolü + payload
bash kur.sh <repo-kökü>       # BASE doğrulama, yedek, kurulum, kurulum sonrası SHA + canlı PHP testi
bash geri-al.sh               # yedekten geri yükleme (test çalıştırılmaz: BASE'de token yok)
bash kurtar.sh                # kesinti kurtarma; mevcut dosya BASE/CANDIDATE değilse üzerine YAZMAZ
```

Koruma: `kurulum-ortak.sh` WordPress bootstrap'ından bağımsız fiziksel staging kimliği
(`staging-fiziksel.sh`) kullanır; gerçek bootstrap (`staging.php`, DB `hellomyt_hmttest`,
prefix `wpjm_`, `blog_public=0`) kurulum sonrası ve geri yükleme sonrası ayrıca doğrulanır.
Merkezî banner SHA-256 koruması güncel doğrulanmış staging değeriyle pin'li:
`1655ca8a350b91688c130d71572af8ec45c5ad7188484c0a62ab6f20919989a3`
(`plugins/hmt-central-banner/hmt-central-banner.php`) — hazirla/kur/geri-al/kurtar
yollarının tamamında kurulum öncesi ve sonrası denetlenir. Banner dosyası bu paketle
hiç değiştirilmez ve eski sürümü geri yüklenmez.
Kilit: `/home/hellomyt/.hmt-central-content-install.lock`.
