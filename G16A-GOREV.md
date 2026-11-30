# G16-A — İngilizce işletme sahiplenme

Durum: aday geliştirme ve inceleme; kurulum onayı yok.

## Kaynak sözleşmesi
- Güncel sunucu PHP SHA-256: `e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5`.
- Maskelenmiş inceleme arşivi `HMT-G16A-KAYNAK.tar.gz`, SHA-256: `1e1b7fb1d7a55ee0cdaaa08d988f41efe1a5996dc935d0d95ae0a30863484186`. Henüz bu dala yüklenmedi. Kullanıcının Copilot'a sağladığı kopya referanstır. Eski GitHub arşivini güncel kaynak olarak kullanma.
- 145 ve 165. satırları içeren fonksiyonlar byte düzeyinde korunmalı. Maskelenmiş kaynak kurulum dosyası değildir.

## Hedef
Mevcut hmt-isletme-sahiplenme eklentisinde dil duyarlı page_url, link_markup, form ve submit yönlendirmesi. TR sayfası 9229, kullanıcı EN Polylang karşılığının bulunmadığını bildirdi. Ortak [hmt_claim_listing_form] shortcode; doğrulanmış yayınlanmış EN Polylang karşılığı; aynı fiziksel listing_id; giriş ve gönderim sonrası doğru dil. Admin-post isteğinde dil aktarımını açıkça doğrula, açık yönlendirme oluşturma. Mevcut başvuru güvenliği ve yönetici onayı korunur. Sayfa içerikleri TR/EN, şehirden bağımsız başlık, dinamik doğrulanmış bağlantılar, sayfa kimliğine bağlı olmayan kapsamlı CSS; Tienne 400/700, #A3263A, #FFF8F4. 81 il için ortak çözüm.

## Teslimat
Bu dalda hedefli diff, eski hash kapısı, orijinal dosyadan aday üretme yöntemi, TR/EN sayfa içerikleri, WordPress yönetim panelinden Polylang eşleştirme adımları, yedek/rollback, test raporu. Başarısız veya yapılmamış testleri PASS gösterme. Kurulum betiği yalnız aday hazırlamalı veya ayrıca onaylanmış staging kurulumu için fail-closed olmalı. Maskeli fonksiyonları tahmin etme.

## Sınırlar
G15 paralel çalışıyor. Yeni eklenti yok. 73 işletme, 12 katalog, başvuru kayıtları, Tatil Planlayıcı, Hastaneler, ana harita, Asistan, Seyahat Merkezi ve affiliate sistemleri korunur. Travelpayouts kapsam dışı. Gizli bilgi, şifre, API anahtarı okuma veya depoya ekleme. WP-CLI yok. Sunucuda/DB'de değişiklik yok. Canlı siteye, main ve diğer dallara dokunma. Yalnız bu dala aday değişiklik ve belgeler ekle. Birleştirme ve kurulum ayrı kullanıcı onayı gerektirir.

ChatGPT denetim için commit SHA ve değişiklik listesini bekler.
