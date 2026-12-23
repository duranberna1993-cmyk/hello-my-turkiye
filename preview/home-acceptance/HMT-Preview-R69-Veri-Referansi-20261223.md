# HMT R69 — Merkezî JSON dışa aktarma ve içe aktarma kabulü
23 Aralık 2026, Preview. Staging ve canlıya değişiklik yapılmadı; Preview noindex korundu.

## Kurulum kanıtı
- Dosya: wp-content/plugins/hmt-central-registry/includes/class-hmt-registry-transfer.php
- Önce: ab1a8085b7a4e2f5a9416bdc58468ab82fa24a434db3e8711b94d8b48a8b5c02
- Sonra: a603d96240037763d9a060104e56d4a644967c7be2f63f87816608faf13ac2e3
- Geri dönüş: /home/hellomyt/HMT-R69-EXPORT.yyAUMNod/original.php
- PHP 8.3 lint geçti.
- R69_REFERANS_22_22 | GEZI_42_42 | DUZCE_76_76 | YAZIM_YOK.
- Yetkili yönetici panelinde JSON referansını indir işlevi ve gerçek dosya yükleme/önizleme kullanıcı tarafından doğrulandı: Zonguldak 21 konu paketi ve 42 gezilecek yer kaydı aynı; yeni=0, değişik=0, geçersiz=0, fotoğraf bekliyor=0. Kaydet düğmesi olmaması doğru davranış.
- Export, mevcut veri paketlerini indirmek içindir. Yeni şema uydurmaz; WordPress işletme kayıtlarını dışa aktarma işlevi değildir. Yeni il veya yeni kayıt için gerçek sunucu yazma kabulü henüz yapılmadı; önceki R66–R68 yeni kayıt/geri alma mantık testleri izoleydi.

## Tek yönetim noktası
Araçlar > HMT Merkezî Veri Aktarımı.
https://preview.hellomyturkiye.com/wp-admin/tools.php?page=hmt-registry-transfer
Şehir/konu seçerek mevcut JSON referansı indir, yeni dosyayı önizle. Yeni ve geçerli kayıt varsa yalnız seçilen yeni kayıtlar kaydedilir. Mevcut ve farklı kayıtlar korunur. Canlıya taşırken URL yalnız yönetim ortamına aittir; ziyaretçi kodunun staging/preview bağımlılığı olamaz.
