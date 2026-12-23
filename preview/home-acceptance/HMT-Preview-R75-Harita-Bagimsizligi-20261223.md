# HMT R75 — Taşınabilir ortak harita bağlantıları
23.12.2026 Preview kurulumu. Staging/canlı ve kullanıcı verisi değiştirilmedi.
- Sınırlı kaynak kontrolü 114 dosya, 2.183.834 byte, 37 dosyada 338 satır eşleşmesi. Bunların bir kısmı güvenlik/legacy tanıma/ortak veriye geçiş, kalan etkin özel akışlar ayrıca denetlenmeli. Bu rapor tüm eski sistem bağımlılığının sıfır olduğu iddiası değildir.
- Harita merkezi kök ID'ler 1738/1519 ve Registry ham ID'leri; REST erişimi olmazsa yedek dosyada 162 eski /hmt-test/ URL ve Keşfet gizleme davranışı vardı. R75 mevcut HMT_Central_Core şehirler çiftini, Registry verified_page_id, yayın/dil/kök ve karşılıklı Polylang çiftini kullanır; get_permalink gerçek sayfayı üretir. Aynı host/path kontrolü ve açık frontend etkinlik koruması devam eder; staging fallback kaldırıldı.
- Yedek cities.json: 81 gerçek TR/EN il çiftinden 162 origin-relative bağlantı üretildi. Görsel/metin korunur, map.js aynı origin ve dilin yolunu doğrular, REST hata verirse doğrulanmış snapshot'a dayanır. wpId metadata olarak güncellendi; ziyaretçi resolver onu kullanmaz. Yeni site alan adı özel bağımlılığı yok. Snapshot mevcut sayfa adreslerinden oluşur; ileride slug değişirse yenilenmesi gerekir.
- İlk yapıştırılan komut Bash rollback fonksiyonunda boşluk hatası nedeniyle hiç başlamadı. GitHub dosyası ile SHA ve bash -n doğrulanıp başarılı kuruldu.
- Installer commit 6339ce413de8d0ee0b331daa6df46c4ea1f25e7a, SHA 0e764fdb548defe028674b3623c3fa05965751337837f58af1d881b80af634f6.
- R75_MAP_YEDEK_162_162_OK, FARKLI_HOST_ID_162_162_OK, YANLIS_HOST_RED_OK. Kullanıcı gerçek Şehirler haritasını "evet tamam" diye kabul etti. REST erişim güvenliği gevşetilmedi.
- Yedek /home/hellomyt/HMT-R75-PORTABLE-MAP.0lqKask8
- central-bridge.php 7051e5cfc4fc66622afab227ca3bd9bbe307df45e6f7296602bef5184bb3e3bc -> 703b07ab790d27536eec2509711c821bd9e7967a562a838a36665d1df18b8dca
- map.js bab26f13de7d3c40e041d472989f5e08418a0b6fb287ffa4730dc92c0df873df -> 30c6f3bd4da27ed3a12788d1df91a587bf7a236c5da856421d74757387885fef
- cities.json 15a1baa37bd7e91527c36de1b7df49371ddb83c3f4daac5a66d47ffeafcd0107 -> d92831d950321f8c13d73d8985ad1bf1c616d59f6e47f725a5b2b9bb6e7ad306
- Açık: Merkezi Core eski Zonguldak special branches, Directorist eski staging gate, Design Center seçili fotoğraf/legacy özel davranışları ve diğer eski koşulların gerçek frontend kullanımını denetleme. Kullanıcı asistanın tüm sitede kayıp olduğunu bildirdi; ayrıca incelenecek.
