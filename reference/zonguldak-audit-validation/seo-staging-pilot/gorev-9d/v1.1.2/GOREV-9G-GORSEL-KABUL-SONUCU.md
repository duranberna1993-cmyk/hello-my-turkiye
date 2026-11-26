# Görev 9G · Görsel ve DOM kabul sonucu

26 Kasım 2026 TSİ · [Önceki durum](GOREV-9G-GORSEL-KABUL.md)

**NO-GO: Kalıcı staging etkinleştirmesi için istenen görsel kapsam bütünüyle doğrulanmadı. Görünen alanda pilot kaynaklı fark bulunmadı.**

165 dosyalık ZIP bütünlük testi ve SHA-256 `220a05fc8ee3add579f18f91d0d2dcb6dd7ea3dc2350801c2990d838dd88e593` doğrulandı. Her aşamada 18 tamamlanan ölçüm var. 54 PNG'nin SHA-256 değeri eşleşen JSON kaydıyla doğrulandı. 18 dil/genişlik/hedef-kontrol grubu için başlangıç → pilot ve başlangıç → geri alma RGB karşılaştırmalarının 36'sı da piksel düzeyinde eşit. Zonguldak Diş Sağlığı TR/EN 390, 768, 1440 px hedeflerinin 18 karesi ayrıca yan yana incelendi. Kareler 900 px yüksekliğinde.

| Alan | Piksel ve DOM kanıtı |
| --- | --- |
| Başlık ve Tienne | Hero başlığının CSS ailesi Tienne, ağırlığı 700 ve geometrisi her dil/genişlik eşleşmesinde aynı. Tienne 400 ve 700 FontFace kayıtları yüklü. Metin seviyesinde aile ve yükleme kanıtı var, her glifin kullandığı font ölçülmedi. H1 pilotta TR konu başlığı ve EN Dental Health oldu. Geri almada Zonguldak H1 döndü. Görsel başlık yerleşimi değişmedi. |
| Renk ve motif | #A3263A altı hedef viewport'un tamamında görülüyor. Tam #FFF8F4 pikseli yalnız TR 768 ve 1440 karelerinde ölçüldü. Görünen palet ve süsleme pilotta değişmedi. Ekran dışındaki palet ve motifler doğrulanmadı. |
| Kapak, mobil, dil | Kapak görseli DOM parçası ve görünür kapak pikselleri eşleşti. Yakalanan anda belge taşması 18 hedef kaydının tamamında 0 px. Üst dil seçimi görünür ve bağlantıları aynı. Çerez paneli tüm evrelerde var ve içeriğin bir kısmını kapatıyor. |
| Banner | Belirlenebilen üst banner bölümü TR DOM'unda üç aşamada eşleşti. EN üst banner ve iki dilde alt banner için açık konum işaretli bölüm bulunmadı. Banner görsel eşdeğerliği bu karelerle doğrulanmadı. |
| İşletmeler | TR üç kart kaydı, EN sıfır kart kaydı. İşletme bölümü DOM parçaları her genişlikte eşleşti. EN'deki görünen dizin sayaç metni kart kayıt kanıtı olarak kabul edilmedi. Ekran dışı kart görünümü doğrulanmadı. |
| İlçeler | Her iki dilde Tümü/All ve sekiz ilçe filtre butonu DOM'da eşleşti. İngilizce ilçe rehberi sekiz ayrıntı paneli ve 16 bağlantıyla eşleşti. Etkileşim veya ekran dışı görsel biçim doğrulanmadı. |
| 15 rehber ve footer | Her dil/genişlikte 15 rehber bağlantısının ve footer alt ağaçlarının kanonik HTML'si üç aşamada eşleşti. Dört hreflang bağlantısı öğesi de aynı. Footer ve rehberlerin piksel kanıtı yok. |
| Kapsam kontrolleri | Bartın, Eğitim ve sorgu varyantlarının kareleri aynı. Eğitim og:image ve twitter:image ayrışmasının alanı ve değerleri üç genişlikte üç aşama arasında eşleşti. Açık başlangıç bulgusu olarak kalır. |

Animasyon veya dinamik içerik için tolerans uygulanmadı: yakalanan kareler zaten eşitti. Bu veri, görünmeyen bölümlerin veya animasyonların tamamının görsel davranışını kanıtlamaz. Görsel boşluğu kapatmak için mevcut tam sayfa ya da bölüm kareleri varsa yalnız bunlar incelenebilir. Yeni tarama, yeni pilot, kod, WordPress veya canlı site değişikliği yapılmadı. Aday pasif bırakıldı. Ham Mac dosyaları GitHub'a yüklenmedi.
