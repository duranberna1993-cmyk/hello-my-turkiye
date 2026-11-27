# Geçici ve korumalı Zonguldak aday önizlemesi

Bu paket yalnız staging'de dört kesin belgeye, WordPress yöneticisinin oluşturduğu 15 dakikalık anahtarla erişim açar. Kullanım sırasında anahtar URL'de yer almaz. Giriş yapılmamış tarayıcı yalnız ana belge için özel başlık gönderir. Normal ziyaretçi mevcut sürümü görür. Önizleme kalıcı SEO onayı yazmaz ve mevcut uygulama bayrakları açıkken çalışmaz.

## Hosting

1. cPanel → **Dosya Yöneticisi → Ana Dizin**. `public_html` dışında `hmt-protected-preview` klasörü oluşturun. ZIP'i oraya yükleyip aynı klasöre çıkarın.
2. cPanel → **Terminal** ekranında aşağıdaki tek komutu çalıştırın. Kurucu hedef WordPress'in staging home/siteurl değerlerini, kaynak SHA-256 değerlerini, uygulama bayraklarını ve hedeflerde önceki dosya bulunmadığını kontrol eder. Durdurulursa mevcut dosyaların üzerine yazmayın.

```bash
bash "$HOME/hmt-protected-preview/install-preview.sh"
```

3. [Staging WordPress → Araçlar → HMT Aday Önizlemesi](https://hellomyturkiye.com/hmt-test/wp-admin/tools.php?page=hmt-protected-preview). **Önizleme anahtarı oluştur** komutuyla tek kullanıcının 15 dakikalık erişimini hazırlayın. Anahtarı sohbete, GitHub'a veya rapora eklemeyin. Staging tam sayfa önbelleği bu özel başlıkla dönen `private, no-store` yanıtları saklamamalıdır. Önizleme işareti veya bu başlıklar yoksa ölçüm aracı kabulü keser.
4. Mevcut MacBook Playwright proje klasöründe, güncel ölçüm aracının yolunu ve daha önce kullanılan kanıt dizinini seçin. Anahtarı Terminal'in gizli istemine girin. Gerekirse önceki gibi `HMT_JAKARTA_CSS` ve `NODE_PATH` değerlerini kullanın.

```bash
printf 'Geçici önizleme anahtarı: '
IFS= read -rs HMT_PREVIEW_TICKET
printf '\n'
HMT_PREVIEW_TICKET="$HMT_PREVIEW_TICKET" node "$HMT_FIELD/field.mjs" candidate "$HMT_EVIDENCE"
unset HMT_PREVIEW_TICKET
```

Önizleme anahtarı yönetim ekranından iptal edilebilir. Diş Sağlığı tam HTML imzası, kapak, Schema veya merkezî profil değişmişse aday yanıtı üretilmez. Tam HTML imzası yeniden doğrulanmadan önizleme kanıtı kabul edilmez. Kalıcı uygulama için önce aday kanıtını inceleyin, ardından mevcut SEO pilot onayı ve atomik aday onayı iş akışları uygulanır.

İptal için staging WordPress ekranındaki **Önizleme anahtarını iptal et** düğmesini kullanın. Tam kaldırmada önce yalnız `wp-content/mu-plugins/hmt-protected-preview.php` dosyasını silin, sonra paket manifestindeki diğer yeni dosyaları kaldırın. Mevcut eklenti dosyaları, WordPress içeriği ve uygulama onayı değişmez.
