# R66 – Merkezî çoklu il veri aktarımı (Gezilecek Yerler)

OpenCode raporları 20 Aralık'ta 8 gerçek Düzce/Bartın kaydını yerel önizlemiş, kurulum yapmamıştı. Preview Registry 0.4.17'de aktarım sınıfı mevcut değildi. Son kabul edilen Registry sürümü korunarak mevcut eklentiye tek aktarım ekranı eklendi. Yeni ayrı plugin yok.

Ekran: WordPress Araçlar > HMT Merkezî Veri Aktarımı. JSON dosyası veya yapıştırma, 1–81 il paketi, mevcut hmt-places-city-v1 veya hmt-multi-city-v1 içindeki places datasets. Önizleme ve SHA bazlı eski veri denetimi; yalnız yeni kimlikler eklenir; farklı mevcut kayıt güncelleme adayı olarak korunur. Hatalı ilçe, il kodu, mükerrer kimlik ve eksik dil/kaynak reddedilir. Fotoğraf bağı doğrulanamazsa fotoğraf bekliyor; diğer kayıtlar engellenmez. Onaylı veriler ve mevcut görsel seçimleri değiştirilmez. Yönetici yetkisi ve nonce, 8 MiB/6500 kayıt üst sınırı, 12 saniye önizleme bütçesi, 6 il grubu/uygulama, autoload kapalı seçenekler, geriye alınabilir yedek ve eşzamanlı yazım kilidi. Aynı okuyucuyu Tasarım Merkezi ve ziyaretçi kullanır.

**Gerçek WordPress kullanıcı testi:** Düzce dört, Bartın dört mevcut kayıt; yeni 0, değişik 0, geçersiz 0, fotoğraf bekliyor 0. "Yazılacak yeni kayıt yok." PHP lint geçti. Yerel mantık testi yeni kayıt, yanlış ilçe, yanlış il kodu ve tekrarlı kimlik için geçti; hiçbir sentetik kayıt sunucu içeriğine yazılmadı. Gerçek yeni içerik uygulama/geri alma henüz denenmedi; doğrulanmış gerçek veriyle yapılmalı.

Kurulum commit 814aa068c534b9f347f160b4d2dbce4975432f5b. Kurulum yedeği `$HOME/HMT-R66-TRANSFER.1zdU1EPR`.
- hmt-central-registry.php 737274d284fe83612518ea5509360ded404b315e6c25124f150b4b46b93b58d1
- hmt-zonguldak-places-data.php ed0158272d7e5a5986eff615eead48ca6c3471277cfbc49afddf5729310b93ff
- class-hmt-registry-transfer.php b9567303ed5623eee6dd315521250cf162354ffc3acda6f2613155f7f8082a15

Staging ve canlı değişmedi, Preview noindex/parola korunuyor. Şimdilik yalnız Gezilecek Yerler bağdaştırıcısı aktif; diğer konu biçimleri açıkça reddedilir. Bir sonraki aşama aynı ekranda mevcut veri şemalarını ayrı bağdaştırıcılar olarak eklemektir. Bağımsız Hastaneler sayfası yok (R64).
