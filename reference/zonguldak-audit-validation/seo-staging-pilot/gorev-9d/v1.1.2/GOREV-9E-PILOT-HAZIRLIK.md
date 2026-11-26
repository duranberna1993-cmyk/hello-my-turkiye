# Görev 9E · SQL geri dönüş noktası ve pilot hazırlığı

26 Kasım 2026, 09.16 TSİ. **GO: ayrı yetkiyle sınırlı staging pilotuna hazır.** Bu çalışmada etkinleştirme yapılmadı. [9D başlangıç kaydı](PILOT-ONCESI-SON-KONTROL.md) Mac 1.1.2 için 18/18 olarak korunuyor.

## Satır düzeyi karşılaştırma

Önceki ve yeni SQL arşivleri iki ayrı geçici veritabanına açıldı. Sekiz tabloda satırlar birincil anahtarla eşleştirildi ve tam satır özeti üzerinden kıyaslandı. Değerler dışarı çıkarılmadı.

| Tablo | Eklenen | Silinen | Değişen | Yorum |
| --- | ---: | ---: | ---: | --- |
| actionscheduler_actions | 10 | 49 | 7 | Görev kuyruğu |
| actionscheduler_claims | 0 | 0 | 0 | Bu iki anlık görüntüde satır farkı yok |
| actionscheduler_logs | 31 | 147 | 0 | Görev günlüğü |
| cmplz_cookiebanners | 0 | 0 | 1 | Kalıcı banner kaydı. Alanın işlevsel etkisi doğrulanmadı |
| options | 4 | 3 | 32 | Geçici önbellek, cron, eklenti durum kayıtları ve kalıcı ayar olabilecek kayıtlar |
| postmeta | 11 | 0 | 4 | 6 Complianz tarama işareti, 5 Rank Math iç bağlantı işleme işareti ve 4 görüntülenme sayacı |
| thinkrank_ai_cache | 3 | 118 | 0 | AI önbelleği |
| thinkrank_ai_traffic | 0 | 0 | 1 | Trafik kaydı |

Options farklarında WordPress/WPForms transient kayıtları, zamanlayıcı kilidi ve cron, Jetpack nonce ve senkronizasyon kayıtları, LiteSpeed CSS temizleme zamanı, yönetim bildirimleri ve önbellek/durum kayıtları görüldü. Complianz etkin entegrasyon kaydı ile banner satırı tümüyle geçici sayılmadı. Değişen options anahtarları arasında home, siteurl, active_plugins, blog_public, stylesheet, template ve permalink_structure yoktu. Kalıcı veya işlevi doğrulanmamış farklılıklar yeni SQL geri dönüş noktasında korundu.

## Yedek ve dosya kanıtı

- Yalnız wpjm_ önekli 103 staging tablosu. home ve siteurl HTTPS /hmt-test. Staging tablolarına 8,71 saniyelik ortak okuma kilidiyle şema, satır sayısı, kritik kayıt ve SQL dökümü aynı anlık görüntüden alındı.
- Yeni SQL 9.871.996 bayt. SHA-256 `dc2aa72d953a66d4c91a191709290b83fd5ae445f16cb6a164e7cc6650a0374c`. SQL gzip, SQL SHA-256, tablo listesi ve envanter SHA-256 doğrulandı. İzole geri yüklemede 103 tablo yapısı ve 103 satır sayısı ile options ve postmeta satır özetleri eşleşti. İki geçici veritabanı kaldırıldı ve yokluğu doğrulandı.
- Önceki dosya arşivi SHA-256 kontrolünü geçti. Tek başına güncel bir dosya geri dönüş noktası değildi. Angie eklenti ağacında 226 yeni ve 245 kaldırılmış yol ile içerik/boyut farkları vardı. Angie dışında yol veya içerik farkı bulunmadı. Complianz yükleme alanında bir dosyanın yalnız değişiklik zamanı farklıydı.
- 2.983.622 baytlık Angie ek arşivi kaynakla karşılaştırıldı, izole açıldı ve yol/izin/içerik doğrulaması geçti. SHA-256 `dd98d55197e0f4df11c37d7f1292c8c04266b525ee2335f44c6a2ca094835069`. Tam dosya kurtarma gerekirse eski dosya arşiviyle birlikte kullanılmalı. Angie ağacı önce özel geri yükleme dizininde bütünüyle ek arşivden kurulmalı, böylece eski sürümden kaldırılan yollar taşınmaz.
- Yeni arşivler web kökü dışındaki özel dizinde. Dizin 0700 ve arşivler 0600. Önceki arşivler yerinde kaldı. Ham SQL, dosya içerikleri ve özel günlükler GitHub'a yüklenmedi.
- SEO 0.1.0 pasif, Rank Math ve ThinkRank etkin. Adayın kurulu dört kaynak dosyası 9D onaylı ZIP SHA-256 kayıtlarıyla eşleşti. Canlı siteye erişilmedi.

## Kontrollü pilot penceresi

Ayrı etkinleştirme yetkisi verildiğinde 10 dakikalık bir staging penceresi kullan. İlk dakikada adayın pasif durumunu, iki SEO üreticisinin etkinliğini ve aday hash'lerini doğrula. 9E'den sonra içerik, ayar veya eklenti değişikliği yapılmışsa yalnız etkilenmiş kalıcı kayıtların geri dönüş noktasını yeniden değerlendir. Cron, kilit, önbellek ve sayaç hareketi tek başına yeni yedek döngüsü başlatmaz.

Yalnız SEO adayını etkinleştir ve mevcut 1.1.2 Mac pilot komutunu aynı 18 ölçümlük başlangıca karşı çalıştır. Eğitim görsel meta farkı açık kalır ve katmanlar başlangıca göre değişmemelidir. Bir ölçüm başarısız, eksik veya süre dışı kalırsa yalnız adayı pasife al. Etkin eklentileri yeniden doğrula ve Mac rollback ölçümünü çalıştır. Tüm SQL'i staging üzerine geri yazmak olağan geri alma adımı değildir. Doğrulanmış veri kaybı varsa önce etkilenen kalıcı kayıtları belirle ve izole yedekten hedefli onarım için ayrı yetki al.
