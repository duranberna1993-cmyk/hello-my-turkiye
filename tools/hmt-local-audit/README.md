# HMT Yerel Denetim 1.0.0-rc.2

25 Kasım 2026 · Zonguldak TR/EN · WordPress’e kurulan bir eklenti değildir.

## Kurulum ve çevrimdışı doğrulama

Node.js 20 veya üstüyle paket dizininde çalıştırın. İlk iki komut npm paketlerini ve Chromium’u indirir. Yerel testlerin sayfa trafiği yalnız loopback sunucusuna gider.

```sh
npm ci
npx playwright install chromium
npm run typecheck
npm test
npm run test:offline
```

macOS’ta aynı kurulum için `kurulum.command` kullanılabilir. Mevcut bir Chromium çalıştırılabilir dosyanız varsa, çevrimdışı kabul testine `HMT_CHROMIUM=/tam/yol/chromium` verebilirsiniz. Paket, uygulama kaynaklarını ve bağımlılık kilidini içerir. Chromium ve npm bağımlılıkları kurulumda gelir.

## Hedefli staging ölçümü

Yalnız ayrı tarama onayı verildikten sonra aşağıdaki komut Diş Sağlığı TR görünümünü **390 px**’de açar. Aynı görünüm için bağımsız HTTP kanıtı ve tarayıcı ölçümü üretir. Farklı görünüm veya genişlik kabul edilmez.

```sh
npm run target -- zonguldak-dentistry-tr 390 --authorize-staging
```

Pilot ve tam koşu komutları mevcut paket akışında ayrı kalır. Tam koşu öncesinde başarılı iki sayfalık teknik pilot gerekir. Tatil Planlayıcı ve Hastaneler kapsam dışındadır. Tarayıcı sunucu yönlendirmelerini takip etmez. Tarayıcı sadece ölçülen görünümde gezinir. Dış kaynakların engellenmesi ziyaretçi görünümüyle fark oluşturabilir.

## Kanıtlar ve yeniden kontrol

- `runs/<koşu>/progress.json`, ölçüm başlamadan bütün planı ve her viewport sonrasında güncel durumu içerir. `report.json`, `report.html` ve `report.csv` kapanış raporlarıdır. CSV’de planlanan her ölçüm bir satırdır.
- Her viewport için tarayıcı başlangıç HTML’si, render DOM ve SEO karşılaştırması ayrı dosyadır. Bağımsız HTTP sonucu sayfa düzeyinde saklanır. SEO farkı bir gözlemdir.
- Açılış kaydı ilk seçili viewport’ta Chromium screencast ile navigasyon öncesinde başlar. Faza karar vermek için tarayıcı zaman damgası kullanılır. Tarayıcı erken kare vermezse durum raporda belirtilir.
- Tienne değerlendirmesi CSS tanımını, yüklenen FontFace kayıtlarını ve örnek metinlerde Chromium’un kullandığı fontları gösterir. Standart CLS ve INP ölçülmez. LCP yaklaşık değerdir.
- PNG’ler oluşturulduğunda açılarak doğrulanır. Sonradan taşınan veya silinen kanıtlar için aşağıdaki komut mevcut raporun HTML ve JSON dosyalarını çevrimdışı günceller. Eksik veya açılamayan görüntüde çıkış kodu 2’dir.

```sh
npm run verify-evidence -- runs/<koşu>
```

Arşivlenmiş rc.1 raporunun çapraz kontrol testi, GitHub’daki `reference/zonguldak-audit-validation/report-reconciliation.test.py` dosyasıdır. Bu kontrol rc.1 HTML, CSV ve JSON dosyaları üzerinde koşar.

## Geri alma

rc.2’yi ayrı dizinde tutun. Eski `HMT-LOCAL-AUDIT-PILOT-STABLE.zip` arşivini yeni bir klasöre açıp üzerine `HMT-LOCAL-AUDIT-44-GUNCELLEME.zip` arşivini uygulayarak rc.1 çalışma ortamına dönün. Her sürümün `runs/` dizinini kendi klasöründe saklayın. GitHub’da bu paket geliştirme dalından ayrıdır. Bu sürümün kaynak commit’i bağımsız olarak geri alınabilir.
