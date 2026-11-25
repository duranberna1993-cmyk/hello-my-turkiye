# Görev 9D · MacBook SEO saha kabulü 1.1.1

Bu paket mevcut Node.js, Playwright ve Chromium ile çalışır. Eklenti yüklemez, WordPress yönetimine giriş yapmaz ve ayar değiştirmez. Node.js 20+ ve Playwright 1.51+ gerekir. Playwright'i mevcut projenin çalışma dizininden çözümler.

## Başlangıç koşulları

Önceki Mac sentetik koşusu kullanıcı bildirimiyle 3 PASS, 0 FAIL (Playwright 1.65.1). Yeni komut 1.1.1 güvenlik ve SEO regresyonlarını çalıştırır. Mevcut Playwright modülü çözümlenemiyorsa önceki Mac koşusunda çalışan `NODE_PATH` değerini kullanın.

- cPanel'de 9C'nin özel arşivlerinin SHA-256 değerlerini doğrulayın. Web kökü dışında tutun. Dosya arşivini staging dosya listesi ve içeriğiyle, veritabanı yedeğini aynı staging tablolarından alınan güncel döküme karşı karşılaştırın. SQL karşılaştırmasında döküm zamanı gibi araç başlıklarını çıkarın, satır verisi ve tablo tanımlarını koruyun. 9C sonrasında kurulan pasif SEO adayının dosyalarını ve WordPress eklenti yaşam döngüsü kaydını ayrı açıklayın. Açıklanamayan fark varsa eski yedeği güncel kabul etmeyin.
- WordPress yönetim adresinin `/hmt-test/wp-admin/` olduğunu ve SEO 0.1.0'ın pasif kaldığını doğrulayın. Rank Math ve ThinkRank etkin olmalı.
- Paketi açın ve Terminal'de Playwright'in zaten çalıştığı proje dizinine gidin. Örnekte ZIP, İndirilenler klasörüne açılmıştır.

```bash
HMT_TEST_DIR="$HOME/Downloads/HMT-Gorev-9D-Mac-1.1.1"
HMT_EVIDENCE="$HOME/HMT-9D-Kanit-$(date +%Y%m%d-%H%M%S)"
node -p 'require("playwright/package.json").version'
node --test "$HMT_TEST_DIR/revision.test.mjs"
node "$HMT_TEST_DIR/accept.mjs" baseline "$HMT_EVIDENCE"
```

Playwright'in Chromium'u yerine mevcut Chromium uygulamasını kullanmak için komutlardan önce yürütülebilir dosyayı belirtin.

```bash
export HMT_CHROMIUM_PATH="/Applications/Chromium.app/Contents/MacOS/Chromium"
```

Test koşusundan önce terminaldeki çıkış kodunu kontrol edin. `baseline/result.json` içinde 18 ölçümün tamamı `completed` olmalı. Güvenlik engeli, yönlendirme, kaynak hatası veya imza farkı varsa adayı pasif bırakın. Kanıt yolunu her aşamada aynı tutun.

## Pilot ve geri alma

1. Yedek ve başlangıç kontrolleri geçince staging'de yalnız HMT Merkezî Konu SEO 0.1.0 eklentisini etkinleştirin. Rank Math ve ThinkRank etkin kalmalı.
2. Aynı Terminal oturumunda çalıştırın.

```bash
node "$HMT_TEST_DIR/accept.mjs" pilot "$HMT_EVIDENCE"
```

3. Başarısız veya eksik ölçüm varsa staging'de yalnız SEO adayını pasife alın. Eklenti listesinde durumu doğrulayın ve geri dönüşü ölçün.

```bash
node "$HMT_TEST_DIR/accept.mjs" rollback "$HMT_EVIDENCE"
```

4. Her aşamada yönetim ekranından üç SEO eklentisinin durumunu doğrulayın. Önce/sonra PNG'lerini aynı boyutta karşılaştırın. Başlık, kapak ve işletme kart imzaları otomatik karşılaştırılır. Motif, banner, kart ve footer görsel eşdeğerliğinin ayrı incelemesi gerekir.
5. GitHub'a durum, hata ve karşılaştırma özetlerini kaydedin. Ham HTML, kişisel veri ve özel sunucu dosyalarını GitHub'a eklemeyin. Sayfa kaynakları ve ekran görüntüleri yerel kanıt dizininde kalabilir.

## Kapsam ve kanıt

- Pilot hedefleri Zonguldak Diş Sağlığı TR/EN. Negatif kontroller bu iki sayfanın `&hmt_acceptance_control=1` varyantları, `/hmt-test/sehirler/bartin/` ve `/hmt-test/sehirler/zonguldak/?hmt_konu=education`. Bartın il kökü farklı şehri, Eğitim ise farklı konuyu temsil eder. Başka il veya konu hakkında bu ölçümlerden genelleme yapılmaz. Bu iki adresin beklenen içeriği saha koşusunda doğrulanmalıdır. Yönlendirme varsa ölçüm başarısız kalır.
- 1.1.1 için yeni bir kanıt dizini kullanın. Pilot ve geri alma komutları, 18 başarılı satırı olan aynı sürümün başlangıç kaydı olmadan ağ isteği göndermez. Kontrollerde SEO imzası, aday işaretinin yokluğu ve X-Robots-Tag başlangıçla karşılaştırılır.
- Her belge 390, 768 ve 1440 px genişlikte, yeni tarayıcı bağlamında ölçülür. Belge ve site varlığı istekleri önceki HTTPS staging GET kurallarına tabidir. Üç tam Google Fonts CSS URL’si ve doğrulanmış CSS’den çıkarılan gerekli WOFF2 URL’leri yalıtılmış HTTPS taşıması kullanır. Staging çerezleri, yetki ve Referer başlıkları CDN’e gitmez. Yönlendirmeler izlenmez. İzin listesi dışındaki harici istekler, canlı kök, form, AJAX ve WebSocket istekleri engellenir. Tasarım için gereken CSS, font veya kapak yüklenmezse ölçüm başarısız olur.
- Her ölçüm ilk belge yanıtını, render edilmiş HTML'yi, açılabilir PNG'yi, SEO/işletme imzalarını ve engel kayıtlarını saklar. 9C SHA değerleri referanstır. Değişken HTML nedeniyle başlangıç kabulü, ham HTML'nin birebir eşleşmesinden ziyade sabit SEO alanlarını ve işletme sayılarını karşılaştırır.
- `result.json` içinde `completed`, `failed` ve `pending` ayrı görünür. Tarayıcı başlayamazsa aşama tamamlanmış sayılmaz.

## Ağ ve Eğitim bulguları

- `requests.json` engelleri, ağ hatalarını ve CDN HTTP durumlarını saklar. Plus Jakarta Sans sorgusu aynen korunur. Sunucu 400 verirse gerçek durum kaydedilir ve zorunlu stylesheet başarısızlığı sürer.
- `evidence.json` ilk HTML/DOM SEO imzalarını, alan bazında farkları ve ağ sorunlarını aynı ölçümde ayrı tutar. Eğitim TR’de önceden bildirilen `og:image` ve `twitter:image` bulgusu açık kalır. Kapsam dışı pilot ve geri alma koşularında iki imza kendi başlangıç katmanlarıyla ayrı ayrı eşleşmelidir.
- 1.1.0 paketi ve önceki 18 ölçüm kanıtı korunur. 1.1.1 için ayrı bir dizinde yeni başlangıç koşusu gerekir. Bu paketle gerçek saha koşusu henüz yapılmadı.
