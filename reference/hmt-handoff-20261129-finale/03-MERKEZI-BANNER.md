# Merkezî Banner — İşitme EN

Staging dosyası `wp-content/plugins/hmt-central-banner/hmt-central-banner.php`. `inject_zonguldak_topic($content)` metodu ortak `the_content` zincirinde 1100 önceliğinde bağlı. Kurulu ilk koşulda `!is_page(self::PAGE_ID)` varsa içerik aynen dönüyor. PAGE_ID Zonguldak TR #6984, EN sayfa #6985. Çevirisiz Chrome’da İşitme EN’de `data-hmtcb-placement` gözlenmedi. Bu gözlem loader sorunundan ayrıdır.

İngilizce metinler banner çıktısını üreten `render($province,$topic,$position)` ve onun etiket yardımcılarında üretilmeli. Örneğin üst/alt başlık, rozet, boş kontenjan, görsel alternatif metni, telefon/yol tarifi/ayrıntı CTA’sı ve erişilebilirlik etiketleri. Aynı banner işlevini Türkçe metinleriyle doğrudan EN’ye açmak İngilizce kabul yerine geçmez.

**Sıradaki değişiklik önerisi, uygulanmadı:** Mevcut Türkçe koşulu aynen sakla. Ayrı, açık bir İşitme EN koşulu ekle: doğrulanmış staging, ana sorgu/loop, `hearing_aids`, EN #6985, doğrulanmış Registry ve karşılıklı Polylang eşleşmesi. Sadece bu koşulda yerelleştirilmiş render kullan. Mevcut yerleşim sarmalayıcılarını, CSS sınıflarını, rezervasyon ve statü verisini, kart görsellerini ve sırayı koru. Etkin kaynakta SSR'nin varsayılan TR ve EN üst/alt yerleşimleri hangilerini koruduğunu ölç; İşitme için daha önce onaylanmış konumların dışına banner ekleme. Ücret veya statü varsayma.

**Kabul:** EN ilk HTML’de onaylı banner yerleşimi, doğru ve sıralı işletme kimlikleri, İngilizce etiketler ve geçerli linkler. Katalog aynı kalır. Çevirisiz 390 px Chrome’da motif/görsel, Tienne ve taşmasız kartlar. TR'de önceki yerleşim, metin, görsel, kimlik, sıra ve adet korunur. Render iki kez çağrıldığında kopya banner oluşmaz. Başka konu ve canlı site kapsam dışında.
