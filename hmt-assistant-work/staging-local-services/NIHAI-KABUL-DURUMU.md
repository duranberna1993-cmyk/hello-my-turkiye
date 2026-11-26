# Asistan kabul kapanış kontrolü

26 Kasım 2026, TSİ. **Staging yerel işlevleri korunuyor. Nihai uçtan uca kabul açık.**

- Önceki WordPress REST 6/6, affiliate PHP 8/8, Node 10/10 ve PHP 6/6 testleri korundu. Başarılı koşular tekrarlanmadı. Staging ve Worker dağıtımı değiştirilmedi.
- Cloudflare hmt-asistan ayarlarında Gemini bağının türü gizli/şifreli görüldü. Seçili Google AI Studio projesinin önceki ücretsiz plan kanıtı duruyor. İki tarafın proje eşleşmesi için gerekli yetkili Google lookup yetkisi ve güvenli sunucu tarafı kanıtı görünmüyor. [Google key lookup belgeleri](https://docs.cloud.google.com/api-keys/docs/reference/rest/v2/keys/lookupKey). Anahtar değeri alınmadı veya yayımlanmadı. Gemini projesi ve iki motorun gerçek kota rezervasyonu doğrulanmadı; staging sohbetinde model çağrıları kapalı bırakıldı. 5/50/200 WordPress sınırları ve deterministik rehber/affiliate yolu korundu. Ücretli hizmet etkinleştirilmedi.
- Gerçek Zonguldak WordPress veri köprüsünde yedi sorgu `server_ranked` döndü. Restoranlar 5, Karadeniz Ereğli restoran 2, alışveriş 3, ulaşım 3, konaklama 5, medikal 5, diş sağlığı 3. ID tekrarları ve Ereğli taksonomi eşleşmesi kontrolü geçti. Staging Banner Planlayıcı Zonguldak için 0 planlanmış kampanya gösterdi. Dönen tüm kayıtlar ücretsiz olduğundan aktif sponsor sıralaması saha sonucu olarak işaretlenmedi. Önceki sentetik öncelik testleri geçerli.
- Malatya TR kökü doğrulandı. Merkezî kayıtta EN sayfa kimliği mevcut değildi ve EN doğrulaması false döndü. EN sayfasının sitede hiç olmadığı sonucu çıkarılmadı. Kayıt ve sayfalar değiştirilmedi.
- Merkezî kayıtlar ve onaylı Core havuzu mevcut okuma akışıyla kullanılmaya devam ediyor. Eksik şehir içeriği üretilmedi. Yeni merkezî içerik girişi testi yapılmadı.
- Önceki otomatik tarayıcı origin reddi korunuyor. Yerel Mac aracı Zonguldak staging belgesine ve tek sohbet REST adresine bağlı. 320/390/768/1440 görünüm, iki gerçek affiliate buton tıklaması, dil/şehir, yenileme, hafıza, temizleme ve ilçe rehber bağlantısı için aynı komut kullanılır. Harici affiliate açılışı engellenir; tıklanan hedef REST yanıtıyla karşılaştırılır. İki yerel kapsam testi ve ZIP bütünlüğü geçti. Gerçek Mac sonuçları henüz alınmadı.

Canlı site, SEO, harita ve Tatil Planlayıcı değiştirilmedi. Ayrı Codex görevi başlatılmadı.
