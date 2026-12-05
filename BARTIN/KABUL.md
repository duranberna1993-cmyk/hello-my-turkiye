# Bartın · Ortak il rehberi staging kaydı · 5 Aralık 2026

## Bulgular ve değişiklik

- Bartın 7349/7351 ve Zonguldak 6984/6985 zaten aynı `hmt_integrated_province` kısa koduyla çalışıyordu. Bartın’da eski pilot eklentisi etkin, ancak bu iki ana sayfanın kısa kodunu o üretmiyor. Kurulumdan önce anonim HTTPS’de Bartın Gezilecek Yerler TR/EN içerik döndürdü. Kopuş havuzun okunmaması değildi. Ortak ana sayfa, Bartın’a 15 yerine 22 kart gösteriyor ve geçici, Bartın’a özel PHP profilini kullanıyordu.
- Bartın’ın kurulu iki dilli profili, dört ilçesi ve mevcut kapak referansı Merkezî Kayıt JSON’una taşındı. Ortak Core, yayımlanmış ve karşılıklı Polylang eşleri doğrulanan kayıtların `shared_guide` seçimini kullanıyor. Diğer illerde aynı yol, doğrulanmış sayfa kimlikleri ve onaylı şehir/konu verileriyle açılabilir. Yeni şehir PHP/CSS dosyası veya eklenti gerekmez. Eski kısa kodlar, WordPress sayfaları ve veri havuzları değiştirilmedi.
- Otomatik Directorist konum eşleştirmesi yalnız bu ortak seçimi kullanan doğrulanmış illerde aynı il slug’ına sahip üst terimi kabul ediyor. Gösterimde başka il ataması, parola veya yayımlanmamış kayıt reddediliyor. Bartın üst konum terimi var; kabul sırasında listelenecek kayıt dönmedi. Sahiplenme, banner ve ödeme kaynakları değiştirilmedi.
- Konu Schema adresi mevcut Merkezî Kayıt SEO filtresinde ortak il seçimine bağlandı. Zonguldak’ın yolu ve ayarları korundu.

## Kabul kanıtı

- Chrome Bartın TR ve EN ana sayfaları: 15 kart, altı etkin konu, dört ilçe, mevcut Bartın kapağı, Tienne ve doğru TR/EN alternatifleri. İki dilde Gezilecek Yerler kartına tıklanınca Amasra Kalesi metni açıldı.
- Anonim HTTPS: iki ana sayfa ve Gezilecek Yerler, Tarih ve Kültür, Etkinlikler, Deniz ve Plajlar, Ulaşım ve Eğitim olmak üzere 12 konu görünümü doğru içerik bölümü ve canonical üretti. Aktarılan 57 kaydın bağımsız editoryal yeniden doğrulaması yapılmadı.
- Chrome Gezilecek Yerler TR/EN: Rank Math ve ThinkRank WebPage URL’leri ilgili konu canonical adresiyle eşleşti. Staging noindex korundu.
- Chrome asistanı: “Bartın’da gezilecek yerler nereler?” sorusunda Bartın bağlamı, Amasra Kalesi metni ve Bartın rehber bağlantısı döndü. Asistan kaynakları değiştirilmedi.
- Zonguldak TR Chrome örnek kontrolünde mevcut özgün kapak ve 15 rehber kartı görüldü. Zonguldak alt sayfalarının kapsamlı görsel kabulü tekrarlanmadı.

## Açık kalanlar

Dokuz ana kartta tamamlanmış Bartın rehberi bulunmadığından etkin bağlantı gösterilmedi. Sağlık alt konuları, konuya özel fotoğraflar ve galeri için uygun Bartın verileri eksik. Bartın işletme, sponsor ve sahiplenme akışı gerçek bir Bartın işletme kaydıyla kabul edilmedi. CCode’un banner kaynaklarına, Tatil Planlayıcı’ya, Hastanelere, harita bileşenine ve canlı siteye müdahale edilmedi. Bartın ile Zonguldak’ın tüm özel editoryal tasarımlarının birebir eşliği ve üçüncü bir ilin gerçek tarayıcı kabulü henüz kanıtlanmadı.

## Kurulu kaynaklar ve geri dönüş

| Dosya (`wp-content/plugins/` altında) | Önceki SHA-256 | Kurulu SHA-256 |
|---|---|---|
| hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php | e9a9ff8ffe787eebb816eeca4037518b507635542977e908ea69bf430eca7c7b | d6512364eb82dead9460a6f4f7903f0ef484fbaccad40b4167209d1d1277df6f |
| hmt-central-registry/data/registry.json | 641dd1d1a5727522a923d1f29bff5c4fb30712e58c7aa362a3c0fecb0fe3221c | 16bef5590e9bdd8829826c5301d7407726aff04ae0e7bfe67e7bf23daf616fe4 |
| hmt-central-registry/includes/class-hmt-topic-seo.php | 3b15fbb8bf1ce49887e075079191fb159b7f79174be01a9f335286b630907328 | 2800b2c959cbd0b4583af4142a0180400dd4204520da7e9dac43263e44ff46f4 |

Sunucu yedeği `/home/hellomyt/HMT-BARTIN-CENTRAL.KvX9HxHb/`. Core ve registry asılları `before/` altında, SEO aslı `seo/before/` altında. Gerekirse izinleri koruyarak yalnız karşılık gelen staging eklenti dosyalarını geri yükle ve önceki hash’leri doğrula. Veritabanı geri dönüşü gerekmez.
