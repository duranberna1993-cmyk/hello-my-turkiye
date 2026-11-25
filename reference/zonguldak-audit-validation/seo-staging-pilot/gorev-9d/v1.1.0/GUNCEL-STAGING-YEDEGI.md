# Görev 9D · Güncel staging yedeği

25 Kasım 2026, 23.16 TSİ · [Önceki güncellik raporu](YEDEK-GUNCELLIK-SONUCU.md)

**Yeni staging yedeği doğrulandı. MacBook başlangıç kabul ölçümlerine hazır.**

| Kontrol | Sonuç |
| --- | --- |
| Sınır | Yalnız /hmt-test dosya ağacı ve staging URL'leri ile doğrulanan wpjm_ önekli veritabanı. |
| Saklama | Ayrı cPanel dizini, web kökü dışında. Dizin 0700, arşivler 0600. Önceki 9C arşivi korundu ve yerinde görüldü. |
| Dosya arşivi | 1.263.477.242 bayt. Tar oluşturma çıkışı 0. SHA-256 `cab31291e269ba41dbdce8fb0d04d575152725b95a88d51641d9c840fccd3249`. |
| SQL arşivi | 12.442.497 bayt. Gzip ve SHA-256 kontrolü geçti. SHA-256 `4f69f52631add5800fdb8eabfc4ca66d2187b7843763d8346af28cf22d988b0b`. Tablo listesi SHA-256 kontrolü geçti. |
| Dosya geri yükleme | Özel dizine arşivdeki izinlerle açıldı. Arşiv/geri yükleme karşılaştırması ve staging yol listesi eşleşti. Arşivin anlık staging kaynağıyla karşılaştırmasında bir normal dosyada yalnız değişiklik zamanı farklıydı. İçerik veya yol farkı raporlanmadı. |
| İzole SQL geri yükleme | 103 tablo içe aktarıldı ve tablo adları ile iki staging URL'si eşleşti. 101 InnoDB tablosu CHECK TABLE denetimini geçti. Bu komutu desteklemeyen iki MEMORY tablosu SELECT COUNT(*) ile okundu. Geçici veritabanı kaldırıldı ve yokluğu doğrulandı. |
| Eklentiler | SEO 0.1.0 pasif. Rank Math ve ThinkRank etkin. Eklenti durumu değiştirilmedi. |

Canlı site, harita, Tatil Planlayıcı ve Hastaneler açılmadı veya değiştirilmedi. Ham SQL ve özel sunucu dosyaları GitHub'a yüklenmedi. MacBook başlangıç ölçümleri bu çalışmada başlatılmadı.
