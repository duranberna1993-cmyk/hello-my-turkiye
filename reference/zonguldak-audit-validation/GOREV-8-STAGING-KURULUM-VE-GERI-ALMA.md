# Görev 8 — SVG harita koruması staging kabulü

25 Kasım 2026 · Aday **0.1.0** · Kaynak [7fe1afd](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/7fe1afd5c7b0844203d6a1c6478e3a79b2d886ae)

**Durum:** Kurulum bekliyor. Staging yükleme/etkinleştirme ve iki sayfanın saha kabulü için ayrı açık onay kaydedilmeden uygulamaya geçilmez. Bu prosedür saha sonucu içermez.

## 1. Hazırlık

1. [Aday ZIP’i](https://chatgpt.com/library?file_id=libfile_2f34dec51bc481918bd088b2374165e8&account_id=personal) edin. Mac’te `shasum -a 256 HMT-SVG-Map-Init-Guard-0.1.0.zip` çalıştır. Beklenen SHA-256 `b90c5c79f3ef7159d1eaa0aff07115f5acedc35bfe9f7a1816b46ba0a2d6abbb`. ZIP içindeki `RELEASE-COMMIT` aday commit’iyle eşleşmeli.
2. WordPress yönetiminin `/hmt-test/` kurulumuna ait olduğunu doğrula. Interactive SVG Map **3.0.0** ve mevcut eklenti durumunu kaydet. Adayı ağ genelinde etkinleştirme. Harita eklentisi ve ayarları yerinde kalır.
3. İki saha hedefi onaylandığında, etkinleştirmeden önce mevcut başlatıcı URL’sini ve devre dışı durumdaki davranışı kaydet. Mac Chromium’da Network ve Console açık, tarayıcı önbelleği devre dışı. Harita için il renkleri, şehir bağlantısı hedefleri, tıklama, zoom ve viewport değişimlerini başlangıç karşılaştırması olarak sakla.

## 2. Yalnız onaylandıktan sonra staging kurulumu

1. Staging WordPress yönetiminde **Eklentiler → Yeni ekle → Eklenti yükle** üzerinden doğrulanmış ZIP’i yükle. Adayın adı ve **0.1.0** sürümü doğruysa yalnız staging’de etkinleştir. Etkin eklenti listesini ve zamanı kaydet.
2. Her iki hedefte Network kaydından özgün başlatıcı `interactive-svg-map/assets/js/interactive-map.js?ver=2.0.0` yerine `hmt-svg-map-init-guard/assets/interactive-map.js?ver=0.1.0` adresinin başarıyla ve bir kez yüklendiğini doğrula. Ana sayfada `jquery.vmap.js` ve Türkiye harita verisi özgün kaynaklarından gelmeli. İki başlatıcı birlikte gelirse veya özgün URL kalırsa kabul verme. Önce önbellek/optimizasyon ve upstream kaynak sürümünü kontrol et. Yalnız gerekirse bu iki staging hedefinin önbelleğini temizle.
3. Aşağıdaki iki sayfayla sınırlı kal. Tatil Planlayıcı, Hastaneler, diğer konular, Bartın, diğer iller ve canlı site açılmaz veya değiştirilmez. Şehir bağlantıları denetlenirken hedef adresleri kaydet ve diğer illere navigasyonu durdur.

## 3. Mac saha kabulü

| Hedef | Kabul ölçütü |
| --- | --- |
| [Zonguldak Diş Sağlığı TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=dentistry), 390 px | Sayfa HTTP 200 ile tamamlanır. Doğru ve tek başlatıcı yüklenir. Harita kapsayıcısı ve yeni harita SVG’si yoktur. Konsolda önceki SVG `width/height=undefined` ve `scale(NaN)` hataları yoktur. İlk ekran görüntüsü, konsol ve ağ kaydı saklanır. |
| [Staging Türkiye ana sayfası](https://hellomyturkiye.com/hmt-test/), 1440/768/390 px | Tek görünür Türkiye haritası. İl renkleri, örnek şehir bağlantısı hedefleri ve bölge tıklama/hover davranışı öncesiyle uyumlu. Yakınlaştır/uzaklaştır çalışır. Aynı sekmede 1440 → 768 → 390 → 1440 px geçişlerinde SVG ölçüleri kapsayıcıyla uyumlu, pozitif ve sonlu kalır. İkinci SVG ya da yinelenen tıklama oluşmaz. İlgili `undefined`/`NaN` konsol hataları yoktur. |

Kayıt her hedef için başarılı, başarısız veya eksik durumunu taşır. Önce/sonra ekran görüntüleri, yüklenen script URL’leri, viewport, konsol özeti ve gözlenen tıklama/zoom sonuçları denetim dalına eklenir. Saha kabulü iki hedefin de geçmesini gerektirir.

## 4. Geri alma

Harita kaybolursa, tıklama/zoom/yerleşim gerilerse, kaynak yanlış yüklenirse veya SVG hataları sürerse **yalnız HMT Interactive SVG Map Başlatma Koruması 0.1.0’ı staging’de devre dışı bırak**. Interactive SVG Map’i kapatma ve özgün dosyayı üzerine kopyalama. Gerekirse yalnız iki staging hedefinin önbelleğini temizle. Aynı yetkili sayfalarda Network üzerinden özgün `interactive-map.js?ver=2.0.0` kaynağının geri geldiğini ve ana sayfa haritasının başlangıç davranışına döndüğünü doğrula. Geri alma saatini, nedenini ve sonucu kaydet. Özgün haritasız sayfa hatasının geri dönmesi önceki duruma dönüşle uyumludur.

WordPress tema, veritabanı veya diğer eklentilerde değişiklik bu prosedürün kapsamı dışındadır. Canlı dağıtım ve ana geliştirme dalına birleştirme yoktur.
