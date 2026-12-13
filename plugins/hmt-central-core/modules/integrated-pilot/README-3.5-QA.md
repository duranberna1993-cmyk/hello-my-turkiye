# HMT 3.5 — İlçe butonları ve kapsam şeffaflığı

- Zonguldak il sayfasında ilçeler, ayrı ilçe sayfaları açmadan erişilebilir butonlar olarak gösterilir.
- Seçilen ilçenin adı sayfa içinde duyurulur (aria-live); `aria-pressed` güncellenir.
- İlçe seçimi **henüz veri filtrelemez**: 21 konu kartı il genelindedir. Yanlış ilçe verisi izlenimi verilmez.
- JavaScript devre dışı olsa da butonlar ve bilgilendirme metni görünür; herhangi bir sahte URL üretilmez.
- 42 TR/EN taslak ve yayın onayları değiştirilmedi; canlı WordPress testi yapılmadı.
- Yeni JS ve PHP mock regresyonları ile önceki testler yerelde çalıştırılır.
