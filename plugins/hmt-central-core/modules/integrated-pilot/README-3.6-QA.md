# HMT 3.6 — İlçeye özel doğrulanmış hizmetler (isteğe bağlı)

- İlçeler Zonguldak il sayfasında buton olarak kalır; ilçe sayfası açılmaz.
- `hmt_integrated_verified_district_services` filtresi ile **açıkça doğrulanmış** ilçe hizmetleri gösterilebilir.
- Gerekli alanlar: `verified: true`, `city`, `lang`, `district`, `title`, `url` (HTTPS).
- İl, dil ve ilçe uyuşmayan; doğrulanmamış; HTTP; yinelenen kayıtlar reddedilir.
- İlçe seçildiğinde yalnızca o ilçeye etiketlenmiş doğrulanmış hizmetler açılır; 21 konu kartı **il geneli** kalır.
- Veri gelmezse ilçeye özgü hizmet üretilmez, mevcut il geneli işletme listesi değiştirilmez.
- Önceki 42 taslağın durumları değişmedi. Canlı WordPress ve Directorist gerçek veri testi yapılmadı.
- Yerel test: `php tests/test-district-services.php`; diğer PHP testleri ve JS sözdizimi.
