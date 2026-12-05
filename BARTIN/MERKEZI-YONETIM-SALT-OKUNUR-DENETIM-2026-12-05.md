# HMT — Merkezî yönetim salt okunur denetimi — 5 Aralık 2026

## Kapsam ve kanıt
Başlangıç 737712ee3acdb94469bf2aaef1ed462cbfe740e5. dev/hmt-cities-final-content karşılaştırması identical (0/0). dev/hmt-site-audit-bartin ayrışmış tarihsel dal (196 ileri, 223 geri); güncel kurulum yerine kullanılmamalı. Kaynaklar: [Bartın kabulü](KABUL.md), [referans commit](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/737712ee3acdb94469bf2aaef1ed462cbfe740e5), [tarihsel yönetim ekranı](https://github.com/duranberna1993-cmyk/hello-my-turkiye/blob/dev/hmt-site-audit-bartin/hmt-central-registry/includes/class-hmt-registry-admin.php). WordPress Jetpack staging eklenti listesi doğrudan okundu. Sunucu dosya SHA-256 yeniden ölçülmedi; sürüm eşitliği bayt eşitliği değildir.

## Etkin kurulum
Core 5.3.5; Merkezî Kayıt 0.4.17; Tasarım Merkezi 1.6.1; Ortak Tasarım Kabuğu 1.3.0; Merkezî Banner 0.4.4; Banner Planlayıcı 0.1.1; Directorist 8.12.4; konu köprüsü 1.3.4; fotoğraf köprüsü 0.2.5; eski motor 9.1; Bartın pilotu 0.3.12; Zonguldak Premium Ana Sayfa 1.0.5. Son eklenti açıklaması yalnız 6984/6985 kapsamını bildiriyor. Sağlık, eğitim, ekonomi, alışveriş ve belediyecilik için ayrı etkin Zonguldak katmanları da mevcut. Etkinlik tek başına çakışma kanıtı değildir.

## Merkezî kayıt ve yönetim
Referans registry.json: 81 il, topics ve media anahtarları; Bartın 7349/7351, shared_guide=true, dört ilçe, TR/EN profil, kapak plugins/hmt-central-map/frontend/assets/cities/bartin.jpg. Tarihsel yönetim ekranı Araçlar > HMT Merkezî Kayıt, manage_options yetkisi; GET ile il/konu/dil seçimi, sayfa kimliği, medya, motif, hareket, renk, sağlayıcı/sürüm, doğrulanmış kayıt ve kaynak, Polylang eşleşme ve Directorist kategori durumu, denetim. Bu sınıfta JSON yükleme veya yayın yazma işlemi yok. Güncel kurulu yönetim ekranının dosya eşitliği ve diğer admin girişleri henüz doğrulanmadı. Tasarım Merkezi ve Ortak Tasarım Kabuğu etkin; önceki HOME/V2-KABUL.md kaydında ortak renk ve ana sayfa bölüm ayarları mevcut. Bartın/Zonguldak eşit ayar uygulaması yazma gerektirdiğinden yapılmadı.

## Görüntüleme ve SEO
Referans Core satır 660-661 Zonguldak koşulu, 754-757 özel ilçe/rota, 761 ortak 15 konu, 795-804 farklı kapak yolu, 829-835 farklı ticari bölüm, 861-868 özel ihtiyaç ve footer yolu. Bunlar tasarım eşitliği için incelenecek somut noktalar; koşulları topluca kaldırmak güvenli değil. Referans SEO sınıfı shared_guide ve verified_page_id ile konu canonical/Schema filtrelerini açıyor. Önceki gerçek WordPress okumasında Bartın altı konu TR/EN 200 ve canonical doğru; ana sayfa EN açıklaması Türkçe, sosyal görsel genel. Başarılı testler yeniden çalıştırılmadı. Kabul kaydı 57 kaydın bağımsız doğrulamasının yapılmadığını, dokuz kartın etkin olmadığını ve gerçek Bartın işletme kabulünün eksik olduğunu açıkça belirtiyor.

## Banner önceliği ve engel
Banner eklentileri etkin; CCode son kabul/kurulum raporu bu turda doğrulanamadı. Tamamlandı denemez. PHP/CSS/JS değişikliği yasak olduğundan banner düzeltmesi uygulanmadı. CCode kaynakları korunmalı; nihai kabul ve kurulu hash doğrulanmadan ortak tasarım uygulamasına geçilmemeli.

## Sonraki en küçük adım
1. CCode nihai kabul kaydı ve kurulu hash; güncel Tasarım Merkezi, Merkezî Kayıt admin ve Premium Ana Sayfa kaynaklarının kurulu hash ile karşılaştırılması.
2. Mevcut admin yükleme/önizleme/yayın girişlerinin envanteri; varsa kullan, yoksa yalnız mevcut admin katmanındaki eksik işlevi tasarla.
3. Bartın mevcut ortak yolda şehir kimliğiyle onaylı ana sayfa bileşenlerini kullanacak şekilde planla; Zonguldak verisi taşınmasın.
4. Tek konu Gezilecek Yerler ile ortak tasarım ve Bartın verisi kabulü; sonra diğer konular, sağlık, Directorist, SEO ve üçüncü il Sinop. Tatil Planlayıcı, Hastaneler, harita ve canlı site korunacak.
5. Gerçek Chrome ve kurulu SHA kabulü olmadan tamamlandı denmeyecek.

Bu tur yalnız rapor yazıldı. PHP/CSS/JS, veritabanı, WordPress ayarları, canlı site değişmedi. Yeni eklenti veya şehir şablonu üretilmedi. Tam kaynak ve yönetim ekranı incelemesi erişim sınırı nedeniyle açık; bu belge ara denetimdir, nihai kabul değildir.
