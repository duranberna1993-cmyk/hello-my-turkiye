# Zonguldak gerçek staging kabul kanıtı

Bu araç, önceki onaylı MacBook görsel ölçümünün ağ kurallarını kullanır. Yalnız `/hmt-test` Zonguldak ana sayfa ve Diş Sağlığı TR/EN belgeleri, her biri 320, 390, 768 ve 1440 px olmak üzere toplam 16 satır ölçülür. Yalnızca bu ana belgeler ve aynı staging dizinindeki izinli sayfa varlıkları, ayrıca mevcut pinli font kaynakları GET ile alınır. Yönlendirme, iframe belge yüklemeleri, AJAX, WebSocket ve service worker kapalıdır. WordPress dosyası, kayıtları veya ayarları değiştirilmez.

Mevcut Playwright kurulumunun bulunduğu MacBook proje klasöründen çalıştırın. Aşağıdaki yolun sonuna GitHub'daki bu klasörün yerel konumunu yazın.

```bash
HMT_FIELD="/tam/yol/reference/hmt-handoff-20261127/field"
HMT_EVIDENCE="$(mktemp -d "$HOME/HMT-Zonguldak-Kabul.XXXXXXXX")"
export NODE_PATH="$PWD/node_modules"
export HMT_JAKARTA_CSS="$HOME/HMT-CDN-Teshis-1795638880199/jakarta.css"
node "$HMT_FIELD/field.mjs" baseline "$HMT_EVIDENCE"
```

Mevcut onay kapılarıyla hazırlanmış kontrollü aday aşamasında aynı kanıt köküne `candidate`, geri alma doğrulamasında `rollback` komutunu kullanın. Klasörler tekrar yazılmaz. Araç aday kodunu kurmaz veya etkinleştirmez. `candidate` aşaması Diş Sağlığı için atomik görünür konu H1 işaretini, ana sayfada ilk HTML'den kapak, giriş, SSS ve iki vitrin kanıtını arar. `baseline` ve `rollback` verileri ayrı kalır.

Her satır için ilk yanıt HTML'i, çalışmış DOM, JSON, viewport ve tam sayfa PNG kaydedilir. Zaman çizelgesi ilk boyama, DOMContentLoaded, yükleme ve kullanıcı etkileşimi dışındaki layout shift kayıtlarını içerir. JSON'da Tienne yüzleri, uygulanan font, Türkçe örnek sorgusu, motif pseudo-elementleri, banner konumu ve sıralı işletme bağlantıları, H1, Schema, canonical, hreflang, robots ve taşma görünür. `captured` kanıtın alındığı anlamına gelir. İşletme sırasını ve statülerini, ışık/renk, motif, klavye ve ilk boyama görünümünü başlangıca karşı inceleyip onaylayın. İlk boyama zaman damgası video ya da ilk kare görüntüsü yerine geçmez. Ham HTML ve ekran görüntüleri özel kanıt dizininde kalır. GitHub'a yalnız temizlenmiş özet ve SHA-256 değerleri aktarılır.

Araç için iki yeni kapsam testi başarılı. Gerçek 16 satırlık koşu bu oturumdan yapılmadı.

Aday aşaması ayrıca iki dilde aynı ilk kapak ve beş profil fotoğrafını, yerelleştirilmiş dört SSS'yi, orta/alt vitrinlerde aynı altı işletmeyi ve sıralarını ilk HTML ile DOM'da karşılaştırır. Diş Sağlığı sayfasında sosyal etiketlerin tekil ve gerçek kapakla uyumlu olması gerekir. Belge dili ve Tienne 400/700 yüklemesi iki aşamada kayda geçer. 16 satırın görsel incelemesi ve mevcut yönetici onayları ayrıca tamamlanır.

## İki istekle önizleme teşhisi

`diagnose` yalnız TR ana sayfa ve Diş Sağlığı ana HTML isteklerini birer kez gönderir. Alt kaynak yüklemez. Anahtarın istemcide istek başlığına eklendiğini değerini yazmadan gösterir. İzinli yanıt başlıklarını ve aday işaretlerinin varlığını konsola ve `diagnose/result.json` içine yazar. Bu işlem kabul koşusu veya başlangıç ölçümü değildir.

Güncel araç dizini `HMT_FIELD` ayarlandıktan sonra, staging yönetiminde **Araçlar → HMT Aday Önizlemesi → Önizleme anahtarı oluştur** düğmesiyle yeni anahtar alın. Mac Terminal'de:

```bash
printf 'Geçici anahtar: '
IFS= read -rs HMT_PREVIEW_TICKET
printf '\n'
HMT_PREVIEW_TICKET="$HMT_PREVIEW_TICKET" node "$HMT_FIELD/field.mjs" diagnose "$(mktemp -d "$HOME/HMT-Preview-Diag.XXXXXXXX")"
unset HMT_PREVIEW_TICKET
```

`upstream`, Playwright yönlendirmesinin aldığı gerçek HTTP yanıtıdır. `browser`, Chromium'a iletilen yanıttır. `x-litespeed-cache: hit` ve eksik MU işareti cache katmanını düşündürür. `mu-ticket-header-missing` işareti, teşhis başlığının PHP'ye geçtiğini ama anahtar başlığının gelmediğini gösterir. `authorized-template` ile bir `*-hold` değeri, sorunun aday üretiminde olduğunu gösterir. İki belge de beklenen aday durumunu kanıtlayana kadar 16 ölçümü tekrarlamayın.

Cache istisnası staging'de etkinleştirildiğinde, korumalı ana istek her seferinde kamuya açık belge URL'sinden ayrı bir cache anahtarı kullanır. Bu anahtarda önizleme sırrı bulunmaz. Sunucu, mevcut başlık ve süre doğrulamasından sonra WordPress'e özgün sayfa yolunu verir. `diagnose` çıktısında iki upstream yanıtında da cache HIT görülmemeli ve sırasıyla `home` / `dentistry` önizleme durumu görünmelidir. Bunun ardından `candidate` koşusuna geçilir.

## Yalnız ana sayfa adayı

TR/EN ana sayfa adayını 320, 390, 768 ve 1440 px genişliklerde ölçmek için, geçici önizleme anahtarı ve yukarıdaki yerel ayarlar hazırken şu komutu çalıştırın. Korumalı aday dosyaları önce staging'de güncellenmelidir.

```bash
HMT_CANDIDATE_SCOPE=home HMT_PREVIEW_TICKET="$HMT_PREVIEW_TICKET" node "$HMT_FIELD/field.mjs" candidate "$(mktemp -d "$HOME/HMT-Home.XXXXXXXX")"
```
