# Kaynakların kapsamı ve doğrulama

`sunucu/` altında 30 dosya vardır. cPanel Terminal üzerinden mevcut staging WordPress kaynak dosyaları tar akışı olarak salt okunur alındı. `SUNUCU-SHA256.txt` sunucunun ayrı ürettiği listedir. Paketteki her dosya bu SHA-256 değeriyle eşleşir. Önceki GitHub kopyaları kaynak yerine kullanılmadı.

- Central Core giriş dosyası, çalıştırılan sınıf ve entegre pilot modülü.
- Central Registry giriş dosyası, Registry sınıfı ve kurulu sağlık renderer’ı.
- Directorist konu senkronu, işletme sahiplenme, Merkezî Banner ana PHP/CSS ve Zonguldak ana sayfa iyileştirme ana PHP dosyası.
- Medikal, Optikler, İşitme, Eczaneler, Özel Klinikler, Diş Sağlığı, Psikoloji ve Sağlık ana rehberinin bulunan ana PHP dosyaları ve yerleşim JSON’ları. İşitme EN JSON ve İşitme CSS de dahil. Sağlık ana rehberinin yerel `first-render.php` dosyası dahil.

**Kapsam sınırı:** Bu seçili kaynak snapshot’ı tam eklenti, medya, veritabanı veya sunucu yedeği değildir. İlgili konu eklentilerinin taranan üst düzey kaynak adlarında İşitme dışında ayrı `first-render.en.json`/EN sağlık JSON’u alınmadı. Bu durum başka dizindeki korumalı adayın veya farklı bir dosya adındaki çeviri kaynağının yokluğunu kanıtlamaz. Korumalı ana sayfa/banner adaylarının `hmt-candidate.php` baytları, yüklenen görseller, diğer CSS/JS varlıkları, WP ayarları ve uygulama erişim bilgileri pakette yoktur. Bir dosyanın aday mı kurulu mu olduğunu önce sunucudaki gerçek yükleme yolu ve hash ile ayırın.

`degisiklik-oncesi/class-hmt-health-first-content.php` güncel dosyaya sunucudaki `renderer.before.php` ile `diff -u` çıktısı ters uygulanarak yazıldı; beklenen eski sunucu SHA-256 birebir doğrulandı. Diff dosyası sunucudan aynen alındı. Şifreler, geçici anahtarlar, erişim oturumları ve WordPress konfigürasyonu pakete alınmadı.

Doğrulamak için paket kökünde `sha256sum -c SHA256SUMS.txt`. Kaynak manifesti için `cd kaynaklar/sunucu && sha256sum -c ../SUNUCU-SHA256.txt`.
