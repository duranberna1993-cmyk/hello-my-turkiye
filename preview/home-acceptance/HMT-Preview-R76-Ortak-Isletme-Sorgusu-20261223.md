# HMT R76 — Ortak Directorist işletme sorgusu
23.12.2026, Preview yalnız. Staging/canlı ve işletme verisi değişmedi.
- Önceki köprü 12 konu, sabit Zonguldak EN route, staging_base_path() ve sabit eski listing ID listesi içeriyordu. Kaynak taramasında eski replace_accommodation_cards/replace_topic_cards çağrısı veya etkin kaydı bulunmadı; yeni ortak renderer zaten kullanılıyor.
- 266 kategori gerçek taxonomy parent doğrulaması: 20/20 kök (özel hastane health ana konusunun iç işletme grubu; ayrı hospitals sayfası yok). Eklenen konular: health (ozel-hastaneler), events, education, sports, history, beaches, nature_water_routes, places.
- Ortak public sorgu yayınlanmış, parolasız, doğru il kapsamı, TR ana Directorist kaydı ve çeviri kopyası dışlama koşullarını kullanır; ortak doğrulanmış il/dil çifti şartı var, özel il şartı yok. Boş public sonuç eski veriyi yeniden çağırmaz. Eski kayıt kimlikleri (ZNG-... vb.) kayıt/görsel kimliğini korumak için değişmedi. Cache namespace v4. Eski kart değiştirme public API adları no-op, eski 12 özel yardımcı kaldırıldı.
- R76_TOPIC_20_20 | KATEGORI_266_266 | AKTIF_ESKI_DEGISTIRME_YOK. Lint geçti. Kullanıcı Zonguldak Restoran EN/Konaklama TR ve Düzce restoran TR kartlarının eskisi gibi olduğunu onayladı.
- Yedek /home/hellomyt/HMT-R76-CENTRAL-DIRECTORY.d5rGOGfB
- hmt-directorist-konu-senkronu.php 004de1e187e9eff63db23512daff6ae6a9107cc48b92042af2d2fc4e2679bd75 -> 18e6dd43415a1c5f0bcaa1aa9e605759f459b0347aad0b0f9def704f2d708fd0
- Açık not: kullanıcı İngilizce işletme kartında “Kilimli · Ev yemekleri” örneğini gördü. Ortak kategori etiketlerinin EN çevirisi eksik; ilçenin adı korunacak, kategori doğal EN olacak. Ayrı ortak dil düzeltmesi.
- Kalan: Core eski affiliate/staging_seo, Zonguldak özel ana sayfa/district/hero akışları, Design Center ve işletme detay profilindeki eski şehirye özel kaynak seçimi. Tam bağımsızlık henüz iddia edilmez.
