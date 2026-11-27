# HMT merkezî kaynak doğrulama sözleşmesi v1 — onay bekleyen taslak

Restoranlar pilotu, dağıtım kaynağını ve yayımlanmış katalog kapsamını kısıtlıyor. Bu taslak bu ayrımı gelecekteki rehberlerde de uygular. Mevcut korumalı Diş Sağlığı kuralları yürürlükte kalır.

| Aşama | Sözleşme | Başarısızlık davranışı |
| --- | --- | --- |
| Dağıtım | Sürüm kimliği, onaylı Git commit, değişebilir dosya listesi ve tam SHA-256 değerleri. WordPress home/siteurl, gerçek kök ve staging veritabanı öneki doğrulanır. Yeni dosya doğrulanır, eskisi hash ile doğrulanmış özel yedeğe alınır ve değişiklik atomik yapılır. | Dosya veya ortam uyuşmazlığında uygulama yapılmaz. |
| Yetki ve istek | Tam origin, GET, rota/şehir/konu/Polylang kimliği, tek onaylı sorgu şeması. Korumalı önizlemede mevcut süre, anahtar özeti, yetkili kullanıcı, no-store ve Vary koşulları korunur. Liste sorgusu il, konu, yayın durumu ve onaylanan kaynak diline bağlıdır. | Kapsam veya yetki hatasında önizleme reddedilir. Güvenilir veri yoksa boş liste görünür. |
| Dönüşüm öncesi kaynak | Başka bir üreticinin çıktısı düzenleniyorsa yalnız sürümlü kayıtlı renderer, beklenen tekil bloklar ve sürüme ait sahiplik doğrulanır. Yalnız izinli düğümlere yazılır. Doğrulanamayan bloklar veya yinelenen sahipler için işlem durur. | Dönüşüm güvenli biçimde durur. Önceki onay kapısı çalışmaya devam eder. |
| Çıktı kabulü | İlk HTML ve DOM ayrı ölçülür. Sıralı işletme kimlikleri, filtreler, kart politikası, H1, canonical, hreflang, sayfa şeması ve staging robots kuralları kontrol edilir. Chromium görsel ve etkileşim kanıtı ayrı tutulur. | Eksik veya tekrarlı kartlar ve yanlış SEO işaretleri geçmez. Baseline incelemeleri otomatik uygulama izni vermez. |

Her sürüm kaydı en az `contract_version`, `renderer_version`, `approved_commit`, `deployment_files[{path,sha256}]`, `scope[{route,page_id,topic,language,catalog_language}]` ve `assertions_version` alanlarını taşır. Katalog kimlik dizisi karşılaştırma kanıtıdır. Onaylı ekleme, güncelleme ya da yayından kaldırma için katalog verisi esas alınır.

Ham HTML hash’i mevcut korumalı rehberlerde yürürlükte kalır. Yeni sözleşme için güvenlik eşdeğerliği ayrı onayla kanıtlanır. Kabul için değiştirilmiş şablon, yanlış şehir/konu, taslak veya yanlış dil kaydı, eksik/çift blok, geçersiz anahtar, süresi dolmuş onay ve cache isabeti olumsuz senaryoları reddedilmelidir. Ayrı pozitif kontrolde değişen nonce, zaman damgası ve cache imzası güvenilir kaynak kararını değiştirmemeli. Doğrulama, nonce değerlerini ziyaretçi çıktısında değiştirmez.

Diş Sağlığı'nı bu sözleşmeye taşıma, koruma kontrollerini değiştirme ve başka rehberlere yayma bu taslağın çalışma kapsamı dışındadır.
