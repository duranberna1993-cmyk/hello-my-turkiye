# R62 – Sağlık ve Yaşam (23 Aralık 2026)

Preview kuruldu, kullanıcı TR/EN görsel kontrolünü R62B sonrasında kabul etti. 8 ortak şablon: health, medical, pharmacies, private_clinics, psychology, opticians, hearing_aids, dentistry. Hastaneler ayrı mevcut kaynak; gerçek sayfa kontrolü ayrıca bekliyor. Canlıya geçiş onayı değildir.

- Eski şehir özel eklentileri yüklenmedi. Mevcut Registry ortak çizim motoru doğrulanmış city/topic/lang bağlamında çalışıyor. 16 Zonguldak veri dosyası (TR/EN), mevcut Bartın/Bolu 32 dosyası korunarak; 48/48 veri kontrolü geçti. 146 dosya, 3.541.749 bayt medya. Staging salt okunur, canlı değişmedi; noindex/parola korunuyor.
- İlk aday üretiminde yedek değişkeni kaynak dosya konumuyla çakıştı. Kurulu dosyalar değişmedi. Üretilen 146 aday, SHA manifesti ve özgün dosyalar doğru özel yedek dizinine taşındı; yanlış geçici klasör boşaltılıp kaldırıldı. Adayların SHA ve PHP kontrollerinden sonra kurulum tamamlandı. Düzeltilmiş baseline kurulum dosyası commit f0385d66057f35266a119eee0f0e4d7d0d16d450 (mevcut kuruluma yeniden uygulanmaz).
- R62B: Gerçek Bolu EN sayfasında CSS var, data-hmt-guide-first yok. TR/EN veri anahtarı Merkez, EN görüntü etiketi Merkez (Central). Ortak district_key eşlemesi health, medical, pharmacies için yapıldı; 5/5 test geçti. Kullanıcı güncel EN sayfaları kontrol edip tamam dedi.

## Kurulu SHA-256

- hmt-central-registry/hmt-central-registry.php: b4bec8a5aeded14f9a975f4aa234061afe75807bd0d92b8a31e1de2944cec4e8
- hmt-central-registry/includes/class-hmt-health-design.php: 3312707d5cd61eb24206afdb0ffe97cd52a564e829e109d183b87bf813b4fbe1
- hmt-central-registry/includes/class-hmt-health-first-content.php: 89b2fb66fa68614807e65d5e0025f3fbc67ff5cff92fcac22b50257a145800fd (R62B; R62 SHA a38ad110bd4e9c13023275d9f82d60180aaaa9189065d93983c37cc885c6d390)

Geri dönüş yedekleri: `$HOME/HMT-R62-HEALTH.QwgbFY7K` (146 dosyanın manifesti dahil), `$HOME/HMT-R62B-DISTRICT.kuuL2DtZ`. Sıra: Hastaneler kontrolü, ortak veri aktarımı, işletme ve SEO/harita/aramanın gerçek kabulü. Preview üzerinde eski kaynakların toplu silinmesi yapılmadı.
