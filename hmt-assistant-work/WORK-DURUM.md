# HMT Asistan Work · İlk entegrasyon durumu

26 Kasım 2026 TSİ. Bu geliştirme dalındaki Worker adayı yayında değil. Nihai staging kabulü tamamlanmadı.

## Doğrudan gözlem

- /hmt-test eklenti envanterinde aktif: Asistan Sohbet 0.1.4, Veri Köprüsü 0.1.5, Central Core 5.3.5, Merkezî Kayıt 0.4.17, Merkezi Banner 0.4.4, Banner Rezervasyon ve Eşleme Motoru 0.1.1, Directorist 8.12, Polylang 3.9.2, Tasarım Merkezi 1.6.1, Rank Math 1.0.283 ve ThinkRank 2.24.0.
- cPanel'de yalnız staging eklenti klasörlerindeki iki banner kaynağı salt okunur incelendi. Rezervasyon motorunun onay, il/ilçe, yayındaki Directorist kaydı, etkin başlangıç/bitiş ve uygun medya kontrolleri görülüyor. Mevcut planlayıcı takvimi kaynak olmalı. Salt niyet edilen başlangıç tarihinden veya görünür reklam metninden aktif ücretli statü türetilmemeli.
- Cloudflare hmt-asistan düzenleyicisinde görünen test yanıtı 0.1.5. 0.1.7 dosyası kaynak adayı olarak kullanıldı. Bu gözlem, yayındaki deployment revizyonunun veya Cloudflare/Gemini faturalama durumunun doğrulanması sayılmaz.

## Kod ve test

- Worker 0.1.8 Work adayı; merkezi veri köprüsü yolunu staging ile sınırlar, 81 tanınan şehirden gelen istekleri köprüye yönlendirir. Gerçek köprüde bağlantısı doğrulanmış il sayısı ölçülmedi. Mevcut köprünün 0.1.5 biçimi örnek işletme davranışını korur.
- Öneri sıralaması; doğrulanmış editoryal, sponsor, aylık ve ücretsiz sırası, zaman aralığı, il/ilçe/konu eşleşmesi, ID tekilleştirme ve beş üst sınırı. Gerçek rezervasyonları bu sözleşmeye bağlayan staging köprü güncellemesi henüz yok. Yeni biçim sadece kimlik doğrulamalı köprüden kabul edilir.
- Affiliate seçim fonksiyonu; doğrulanmış sağlayıcı ve HTTPS origin, hizmet/dil eşleşmesi, öncelik ve takip parametresini koruma. Mevcut sağlayıcı hesapları, WordPress paneli ve kullanıcı sohbet çıktısına entegrasyon tamamlanmadı.
- Worker otomatik dil ve açık yeni şehir, son kullanıcı bağlamı, seçili şehir önceliği. Tarayıcıda kalıcılık ve temizleme davranışı bu çalışmada test edilmedi.
- Harici model çağrıları sunucu içi USAGE guard üzerinden iki olumlu kanıt bekler: ücretsiz plan teyidi ve bütçe rezervasyonu. Bağlantı veya teyit yoksa çağrı kapalıdır. Worker binding, gerçek kota/ücret kanıtı, istek sınırlarının eşzamanlı uygulanması ve ücretsiz plan testleri tamamlanmadı.
- 7/7 yerel Node testi geçti: sıralama, kapsam, affiliate seçimi, model kapatma, özel istek kimlik doğrulaması, staging veri sözleşmesi ve şehir bağlamı. Bunlar temsili verilerle yapıldı. Gerçek model, trafik veya tarayıcı kabulü yapılmadı.

## Dağıtım durumu

Var olan Worker'a aday yazılmadı. Worker'ın yalnız staging tüketicilerine hizmet ettiği, mevcut güvenli geri dönüş revizyonu, staging köprüsünün yeni sözleşmesi ve gerçek ücretsiz hesap/kota mekanizması doğrulanmadan dağıtım güvenli kabul edilmedi. WordPress eklentileri, Cloudflare ayarları, ücretli hizmetler ve canlı site değiştirilmedi. Bu çalışma sunucu politikasını ve yerel testleri teslim eder. Nihai açık maddeler: rezervasyon adaptörü, 81 il veri sayımı, affiliate paneli ve gerçek ortaklar, tarayıcı sohbet arayüzü/hafızası, ücretsiz hesap/kota entegrasyonu ve 32 senaryoluk staging kabulü.
