# HMT 2.0 – Kapsam ve performans kontrolü

Bu paket 1.9 sürümündeki 21 taslak kaydı ve 21×81×2 havuz yapısını korur.

## Yenilikler
- `content-coverage-audit.py` artık aynı JSON parçasını tek çalışmada bir kez okur; tekrar tekrar diskten açmaz.
- `ZONGULDAK-21-KONU-EKSIKLIK.csv` 21 konunun içerik boşluklarını ve ziyaretçi ihtiyacını listeler.
- 11 konu başlığında iki dilde taslak; `about` konusunda yalnız Türkçe taslak vardır. Diğer 10 konu başlığı iki dilde boştur.

## Güvenlik ve kapsam
- Bu sürüm yeni içerik uydurmaz ve mevcut taslakları onaylamaz.
- Canlı WordPress / Directorist / Affiliate uçtan uca testleri yapılmamıştır.
- Mevcut WordPress sayfalarına, Polylang eşleşmelerine veya işletme kayıtlarına yazma işlemi yoktur.
- Bu paket canlı kurulum için onaylı değildir.
