# Görev 9D · MacBook SEO saha kabulü

Bu paket mevcut Node.js, Playwright ve Chromium ile çalışır. Eklenti yüklemez, WordPress yönetimine giriş yapmaz ve ayar değiştirmez. Node.js 18+ ve Playwright 1.51+ gerekir. Playwright'i mevcut projenin çalışma dizininden çözümler.

## Başlangıç koşulları

- cPanel'de 9C'nin özel arşivlerinin SHA-256 değerlerini doğrulayın. Web kökü dışında tutun. Dosya arşivini staging dosya listesi ve içeriğiyle, veritabanı yedeğini aynı staging tablolarından alınan güncel döküme karşı karşılaştırın. SQL karşılaştırmasında döküm zamanı gibi araç başlıklarını çıkarın, satır verisi ve tablo tanımlarını koruyun. 9C sonrasında kurulan pasif SEO adayının dosyalarını ve WordPress eklenti yaşam döngüsü kaydını ayrı açıklayın. Açıklanamayan fark varsa eski yedeği güncel kabul etmeyin.
- WordPress yönetim adresinin `/hmt-test/wp-admin/` olduğunu ve SEO 0.1.0'ın pasif kaldığını doğrulayın. Rank Math ve ThinkRank etkin olmalı.
- Paketi açın ve Terminal'de Playwright'in zaten çalıştığı proje dizinine gidin. Örnekte ZIP, İndirilenler klasörüne açılmıştır.

```bash
HMT_TEST_DIR="$HOME/Downloads/HMT-Gorev-9D-Mac"
HMT_EVIDENCE="$HOME/HMT-9D-Kanit-$(date +%Y%m%d-%H%M%S)"
node -p 'require("playwright/package.json").version'
node --test "$HMT_TEST_DIR/accept.test.mjs"
node "$HMT_TEST_DIR/accept.mjs" baseline "$HMT_EVIDENCE"
```

Playwright'in Chromium'u yerine mevcut Chromium uygulamasını kullanmak için komutlardan önce yürütülebilir dosyayı belirtin.

```bash
export HMT_CHROMIUM_PATH="/Applications/Chromium.app/Contents/MacOS/Chromium"
```

Test koşusundan önce terminaldeki çıkış kodunu kontrol edin. `baseline/result.json` içinde 12 ölçümün tamamı `completed` olmalı. Güvenlik engeli, yönlendirme, kaynak hatası veya imza farkı varsa adayı pasif bırakın. Kanıt yolunu her aşamada aynı tutun.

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

- Tam iki belge hedefi Zonguldak Diş Sağlığı TR/EN ve aynı iki belgenin `&hmt_acceptance_control=1` sorgu varyantı. Varyantlar pilot eşlemesinin dışında kalıp her dil için aynı sayfada negatif kontrol sağlar. Ayrı konu, il veya ana sayfa için saha kanıtı sayılmaz.
- Her belge 390, 768 ve 1440 px genişlikte, yeni tarayıcı bağlamında ölçülür. Yalnız HTTPS staging statik kaynakları ve tam izinli sayfa URL'leri için GET isteğine izin verilir. Yönlendirmeler izlenmez. Harici, canlı kök, form, AJAX ve WebSocket istekleri engellenir. Tasarım için gereken CSS, font veya kapak yüklenmezse ölçüm başarısız olur.
- Her ölçüm ilk belge yanıtını, render edilmiş HTML'yi, açılabilir PNG'yi, SEO/işletme imzalarını ve engel kayıtlarını saklar. 9C SHA değerleri referanstır. Değişken HTML nedeniyle başlangıç kabulü, ham HTML'nin birebir eşleşmesinden ziyade sabit SEO alanlarını ve işletme sayılarını karşılaştırır.
- `result.json` içinde `completed`, `failed` ve `pending` ayrı görünür. Tarayıcı başlayamazsa aşama tamamlanmış sayılmaz.
