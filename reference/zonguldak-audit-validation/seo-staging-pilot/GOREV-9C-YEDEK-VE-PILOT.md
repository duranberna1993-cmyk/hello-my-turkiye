# Görev 9C staging yedek ve pilot sonucu

25 Kasım 2026 · Başlangıç kaydı `f2fe1c7` · Son durum **eksik, aday kurulu ve pasif**

| Kontrol | Sonuç | Kanıt |
| --- | --- | --- |
| Staging kimliği | Tamamlandı | Ayrı wp-config.php, staging veritabanı ve wpjm_ öneki doğrulandı. home ve siteurl eşleşti. |
| Sunucu Diş Sağlığı 1.0.1 | Tamamlandı | PHP SHA-256 `e4224a6c8de626eeab07b06c21e676ba9b3f324284d1202fc3222f93992c328b`; GitHub ile eşleşti. |
| Staging SQL | Tamamlandı | 103 tablo, 101 InnoDB ve 2 MEMORY. Sadece staging tabloları için tablo kilitli dump. 9.885.200 bayt. SHA-256 `33708125d69e74b868a066c969bf7e47d71648954d784b007031d54c0d4ca144`. |
| Staging dosya arşivi | Tamamlandı | 1.228.796.580 bayt; SHA-256 `43e4d2711e30972e8f61ed5d51caab0cc7ce2f9a0856aee7f9a535dfd617ad83`. Arşiv kaynakla karşılaştırıldı. Geçici dosya değişikliği uyarısından sonra tar karşılaştırması geçti. |
| Dosyaların geri yüklenmesi | Tamamlandı | Özel dizine özgün izinlerle açıldı. tar karşılaştırması ve kaynak/geri yükleme dosya listesi karşılaştırması geçti. |
| İzole SQL geri yükleme | Tamamlandı | Yeni geçici veritabanına içe aktarıldı. 103 tablo adı ve iki staging URL seçeneği eşleşti. Geçici veritabanı kaldırıldı. |
| Yedek saklama | Tamamlandı | cPanel ev dizininde web kökü dışında, dizin 0700, arşivler 0600. GitHub'a yalnız bu kayıt yazıldı. |
| Aday kurulumu | Tamamlandı | 0.1.0 ZIP SHA-256 `bab4ed30ee48ff63ccd2da1f6e2b45733a7b9f4558d5bfa5013e8c8311348aa6`. Staging'e yüklendi, etkinleştirildi ve kabul doğrulanamayınca pasife alındı. |
| TR/EN saha kabulü | Eksik | Otomatik tarayıcı onayı, aynı origin üzerindeki canlı siteyi staging yolundan ayıramadığı için navigasyonu reddetti. Kurulum sonrası masaüstü ve mobil HTML, DOM, SEO, işletme, görsel ve kapsam dışı sayfa eşitliği ölçülmedi. |
| Geri alma | Yönetim düzeyinde tamamlandı | SEO adayı pasif. Rank Math 1.0.283, ThinkRank 2.23.1, Diş Sağlığı 1.0.1 ve SVG Map koruması 0.1.0 etkin. WordPress staging yanıt veriyor. Geri alma sonrası sayfa HTML karşılaştırması eksik. |

Canlı WordPress'e ve kapsam dışı sayfalara işlem yapılmadı. Saha kabulü için yalnız /hmt-test yollarına izin veren yetkili tarayıcı erişimi gerekiyor.
