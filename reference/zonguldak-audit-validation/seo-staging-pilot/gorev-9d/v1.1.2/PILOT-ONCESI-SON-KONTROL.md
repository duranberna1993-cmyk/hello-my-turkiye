# Görev 9D · Pilot öncesi son kontrol

25 Kasım 2026 TSİ · **Pilot henüz hazır değil.** [Staging yedek raporu](../v1.1.0/GUNCEL-STAGING-YEDEGI.md)

## MacBook 1.1.2 başlangıç kabulü

Kullanıcı bildirimi: 7/7 sentetik güvenlik testi, 18/18 başlangıç ölçümü, 18/18 HTTP 200, 0 ağ hatası ve 0 başarısız ölçüm. Kanıt dizini adı: `HMT-9D-112-Kanit-20261125-234953`. Kullanıcı dört tam Jakarta font URL'sinin doğrulandığını bildirdi. CSS kanıt SHA-256: `e21d7443f649945047309445d3d6be6d8143fe54caa8d96f0831492a6daeb77b`. Yerel ham Mac kanıtları bu oturumda bağımsız okunmadı ve GitHub'a yüklenmedi. Eğitim TR `og:image` ve `twitter:image` ayrışması üç genişlikte açık başlangıç bulgusu.

## Doğrudan kontroller

| Kontrol | Sonuç |
| --- | --- |
| Staging ayrımı | cPanel'de gerçek /hmt-test yolu ve kendine ait wp-config.php doğrulandı. Staging veritabanı ve wpjm_ öneki kullanıldı. İki site adresi de HTTPS /hmt-test. Canlı ortama istek veya sorgu gönderilmedi. |
| Eklentiler | Staging etkin eklenti kaydında Rank Math ve ThinkRank etkin, HMT Merkezî Konu SEO 0.1.0 pasif. |
| Aday bütünlüğü | Kurulu dört dosyanın SHA-256 değeri 9C'de kullanılan onaylı ZIP içeriğiyle birebir eşleşti. Ek normal dosya ve sembolik bağ bulunmadı. Referans ZIP SHA-256: `bab4ed30ee48ff63ccd2da1f6e2b45733a7b9f4558d5bfa5013e8c8311348aa6`. |
| Yedek bütünlüğü | Dosya arşivi, SQL arşivi ve tablo listesi kayıtlı SHA-256 değerleriyle eşleşti. SQL gzip testi geçti. Önceki izole geri yükleme kanıtı geçerli. |
| Dosya güncelliği | Yol listesi eşleşti. tar karşılaştırmasında tek değişiklik zamanı farkı görüldü. İçerik veya izin farkı raporlanmadı. |
| SQL güncelliği | 103 tablo adı eşleşti. Bitiş zaman damgası hariç sekiz tablo bölümünde fark bulundu. Etkilenenler Action Scheduler'ın üç tablosu, Complianz banner tablosu, options, postmeta ve ThinkRank'in iki tablosu. Satır düzeyinde neden doğrulanmadı. |

Yedek geri yüklenebilir bir önceki durum kaydıdır. Mevcut SQL durumunu birebir temsil etmediği ve options/postmeta farklarının etkisi ayrıştırılmadığı için pilot kapısı açık sayılmadı. Etkinleştirme öncesinde güncel staging SQL geri dönüş noktası doğrulanmalı veya mevcut farkların geri alma üzerindeki etkisi kanıtlanmalı. Bu turda WordPress değiştirilmedi, yeni yedek alınmadı, pilot başlatılmadı. Harita, Hastaneler ve Tatil Planlayıcı kapsam dışında kaldı.
