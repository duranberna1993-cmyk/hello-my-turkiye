# HMT Asistan · Veri köprüsü ve kota devam çalışması

26 Kasım 2026. Staging dağıtımı ve gerçek uçtan uca kabul tamamlanmadı.

- Arşivlenen Veri Köprüsü 0.1.5 kaynağında iki limit tespit edildi: en çok 100 aday sorgulanıyordu ve en çok 20 kayıt toplanıyordu. Yeni opt-in ranked-v1 sözleşmesinde PHP WordPress sorgusu tam uygun havuzu 100'lük sayfalarla tarıyor. Beş kayıt sunucu tarafında seçiliyor. Eski istemci 0.1.5 davranışını koruyor.
- Sıralama staging Banner Planlayıcı'nın doğrulanmış okuma arayüzünü ve Merkezî Banner seçeneklerini kullanıyor. Doğrulanmış sponsorluk tarihleri ve il, konu, ilçe ve yayın kontrolleri uygulanıyor. PHP 7.4 sentetik testinde uygun sponsor hem 100 hem 1.000 kayıtlı havuzun sonundan seçildi. Gerçek planlayıcı/Directorist kombinasyonu henüz denenmedi.
- Worker seçilmiş ilçeyi taşıyor; WordPress ilgili il altında doğrulamadan ilçe listesi döndürmüyor. Doğal metinden bütün ilçelerin otomatik algılanması ve arayüz seçicisi henüz bağlı değil.
- Mevcut Core arşivinde Bilet.com sponsorlu linki bulundu. Aday köprü bu şablondaki tek doğrulanmış literal bağlantıyı, takip parametresini değiştirmeden okuyor. Worker otobüs bileti niyetinde doğrulanmış bağlantıyı döndürüyor ve model çağırmıyor. GetYourGuide ve diğer hizmetler, sağlayıcı paneli ve gerçek arayüz yönlendirmesi test edilmedi.
- Google AI Studio seçili proje ücretsiz seviye. Ekranda Gemini 3.1 Flash Lite 15 RPM, 250K TPM ve 500 RPD; görüntülenen kullanım 8 RPM / 65,86K TPM / 23 RPD. Bunlar paneldeki görüntülenen dönem değerleri, atomik kalan kapasite değil. Cloudflare Workers Free mevcut plan ve 0 dolar. Karşılaştırma ekranında 100.000 günlük Workers isteği ve 10.000 günlük AI Neuron görüldü. Worker sırrının seçili projeye ait olduğu, ortak hesap tüketiminin anlık rezervasyona bağlandığı ve yetkilendirilmiş tüketicilerin tamamı doğrulanmadı.
- Kota kodu atomik storage transaction, ziyaretçi 5/dakika ve 50/gün, site 200/gün ve süresi dolan ücretsiz kullanım kanıtı için yerel örnek içeriyor. Gerçek storage, ziyaretçi doğrulama ve sağlayıcı ölçüm bağları sağlanmadan model çağrısı açılmamalı.
- 10/10 Node ve 6/6 sentetik PHP 7.4 kontrolü geçti. Eski yedi Node testi korundu. WordPress, Worker deployment ve canlı site değişmedi. Yeni API model isteği veya gerçek tarayıcı kabulü yapılmadı.

Önceki kaynaklar geliştirme dalında korundu. Bu dizin yeni aday ve test sürümüdür. Nihai açık işler: WordPress dağıtımı/geri alma, gerçek reklam ve 81 il veri kapsamı, affiliate kayıt yönetimi ve diğer hizmetler, sohbet arayüzü/hafıza, ücretsiz kullanım bağları ve gerçek staging kabulü.
