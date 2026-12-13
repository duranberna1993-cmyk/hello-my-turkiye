# Zonguldak Medikal — izole tasarım katmanı 1.0.0

Sadece `/hmt-test/sehirler/zonguldak/?hmt_konu=medical` görünümünde çalışan, geri alınabilir eklenti.

- `page_id=6984` ve `hmt_konu=medical` ikili kapsam kontrolü yapılır.
- Zonguldak il ana sayfa URL'si veya shortcode'u değiştirilmez.
- Üst banner yerinde kalır. Alt banner DOM üzerinde özgün içeriğiyle taşınır ve **21 konuya göz at** bölümünün hemen üzerine gelir.
- Mevcut banner etiketleri, işletmeler, sahiplenme bağlantıları, filtreler, kartların içeriği korunur.
- Medikal işletme kayıt merkezi, 3 rehber kartı, 8 medikal ilçe açıklaması ve yol tarifi, 4 ilgili sağlık rehberi yalnızca hedef görünümde eklenir.
- Sağlık motifi mevcut HMT Tasarım Merkezi `medical.svg` üzerinden alınır. Bordo renk, responsive grid, hover/odak hareketleri eklenir.
- Rank Math yalnız `medical` konu görünümünün başlığını, açıklamasını ve sosyal açıklamalarını etkiler; canonical/robots/hreflang ayarlarını değiştirmez.
- Kapatmak için yalnız bu eklentiyi devre dışı bırakmak yeterlidir.

## Kontrol listesi

1. Medikal URL 200; sayfa ID 6984 ve shortcode olduğu gibi durmalı.
2. Top ve bottom reklam yerleşimlerinin ikisi de bulunmalı; alt yerleşim 21 konu rehberinden hemen önce olmalı.
3. Tüm 6 medikal kayıt, filtre ve sahiplenme bağlantıları korunmalı.
4. 8 ilçe kartının her birindeki bordo Yol Tarifi butonu doğru ilçe merkezine gitmeli.
5. Başlıklar, rehber ve kayıt merkezi görünümleri 390px ve 1280px'te taşmamalı.
6. Places, holiday_planner ve diğer 20 konu sayfaları değişmemeli.


## Medikal 1.2.6 — Menü, sıralama ve liste rozeti (24.11.2026)
- Sağlık rehberleri 4 karttan 7 karta tamamlandı: Sağlık, Eczaneler, Özel Klinikler, Diş Sağlığı, Psikoloji, Optikler, İşitme Cihazları. Medikal'in kendisine bağlantı yoktur. Linkler mevcut gerçek Zonguldak konu adreslerini kullanır.
- İstenen tam yer değişiklikleri: (1) SSS ile ikinci, 3 kartlı banner yer değiştirdi; alt banner artık önceki SSS konumunda, SSS ise 21 konu bölümünün altında. (2) Sağlık Rehberleri ile İşletme Kayıt şeridi yer değiştirdi. Yeni sıra: Alt Banner → Sağlık Rehberleri → İşletme Kayıt Alanı → 21 Konu → SSS. Üst banner, 6 Directorist işletmesi ve 8 ilçe rehberi yerinde.
- Yalnızca `Zonguldak Medikal İşletmeleri` dizinindeki kartların yanlış görünen `AYLIK ÜYELİK AVANTAJLARI` ve `SPONSORLU TANITIM` yazıları `HELLO MY ÖNERİYOR` şeklinde düzeltilir. Reklam bannerlarının kendi tür etiketleri, Directorist kayıt/üyelik verileri, ödeme ilişkileri ve diğer konu kartları değişmez.
- Ek üç sağlık kartının SVG motifleri özelleştirildi. Sadece `?hmt_konu=medical` için çalışır.
- Geri alma: WordPress'teki `hmt-medical-zonguldak` eklentisini 1.2.5 ZIP ile geri yükleyin veya eklentiyi devre dışı bırakın. Ana il sayfası ve ortak tema kodu değişmez.
