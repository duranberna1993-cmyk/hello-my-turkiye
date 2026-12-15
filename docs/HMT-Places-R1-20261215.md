# Gezilecek Yerler R1 — kaynak adayı (15.12.2026)

Temel: bce92004b454a43f4ede6cf5b839337cf25fb7f8 (R5 ana sayfa kabulü). Ayrı dal, ana dal ve sunucu değiştirilmedi.
- Var olan normal kart motoru korunur. Yeni eklenti / şehir özel kodu yok.
- İl ve dil bazında sabit POI ID ile mevcut hmt_dc_text_overrides deposunda kart başlığı ve açıklaması; mevcut Tasarım Merkezi Metinler sekmesi. Boş değer kaynak metne döner.
- Zonguldak dışındaki eksik gezi fotoğraflarında şehir kapağı yerine mevcut placeholder. Panel önizlemesi aynı kuralı izler. Zonguldak mevcut görsellerine ve 42 kayıt kabulüne dokunulmadı.
- Yol tarifi düzenlenmiş görünen başlık yerine kaynak adıyla oluşturulur. Tatil Planlayıcı dosyaları değişmedi.
- Sözleşme candidate kalır; fotoğraf yokluğu ve değişken giriş/rota sayıları tanımlandı.

Doğrulama: iki güncel geliştirme dalında Gezilecek Yerler bridge ve sözleşme blobları eşleşti. R5 dalındaki panel blobu doğrulandı. Her değiştirme ankrajı tam bir kez eşleşti. Bartın 31 kayıt/31 fotoğraf referansı, Düzce 76 kayıt/3 fotoğraf referansı; dosya erişimi/gerçek fotoğraf doğruluğu HTTP'de doğrulanmadı.
PHP lint, panel kayıt/geri dönüş, TR/EN ziyaretçi HTTP ve görsel kabul henüz yapılmadı. Sunucu arşivi indirilemedi. R1 kuruluma onaylı değildir. Kurulum öncesi staging kaynak hashleri eşleştirilmeli, yalnız hedef dosyalar yedeklenmeli ve lint yapılmalı; kayıt testinden sonra hmt_dc_text_overrides ilgili alanı geri alınmalı. Eski R5 kabulü korunmalı.
Kalan: giriş/rota/kapak metinleri, sabit ID olmayan eski havuzlar, Zonguldak temsilî fotoğraf doğrulaması ve 42 kayıt kapısının güvenli kaldırılması; ortak bölümlerin gerçek HTML/görsel kabulü. Eski motor temizliği ve Tatil Planlayıcı kapsam dışı.
