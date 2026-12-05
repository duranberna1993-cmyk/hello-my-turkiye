# HMT Asistan V4 · Son iki düzeltme · Devam kaydı

Başlangıç: `943486068e670528a4b8062ca12c5479fd554777` ve [V4 staging kabulü](STAGING-KABUL.md).

- Salt okunur incelemede Dedeman Zonguldak (Directorist TR 9172, EN 9928) kayıtları yayımlanmış bulundu. `_address`, `_phone` ve `_phone2` değerleri iki dilde boş. Merkezî konaklama kayıtlarında doğrulanmış Dedeman iletişim alanı bulunmadı. Asistan köprüsünün Türkçe sonucu işletme kimliği ve adını veriyor; önceki V4 çıktı katmanı yalnız adı listeye ekliyordu.
- Staging ana PHP düzeltmesi, açık işletme sorusunda yayımlanmış işletmenin diline uygun detay bağlantısını kullanır ve doğrulanmış adres veya telefon yoksa bunu söyler. Chrome TR denemesi doğru işletme bağlantısını ve iki eksik alan açıklamasını verdi.
- Chrome TR ve EN otobüs senaryosunda 1 Aralık 2026 tarihi açık uyarıyla reddedildi ve bağlantı sunulmadı.
- **Açık kabul:** İngilizce Dedeman sorusu önceki TR bilet konuşmasının hemen ardından gönderildiğinde V4 bekleyen bilet bağlamını yeniden kullandı. Yalnız bu durumu engelleyen [hazır aday farkı](EN-BAGLAM-ADAYI.patch) staging’de doğrulanmış kurulu sürüme dahil değildir. Son Chrome denemesi önceki sonucu tekrar gösterdi.

Kurulu ve doğrulanmış ana PHP SHA-256: `333c728602a2d92e3582a94d08cad6ca61d38877728c20aa13dc2d80fef4eb36`. Bu dosya [staging kaynağı](SON-IKI-STAGING/hmt-asistan-sohbet.php) olarak saklandı. Kurulu sürüm sunucu PHP sözdizimi kontrolünden geçti.

Geri dönüş: `/home/hellomyt/HMT-ASISTAN-V4-KABUL.e2cTUKIA/hmt-asistan-sohbet.php` özgün V4 yedeğidir (SHA-256 `29f85e60b334e2c9a342c4e16dc3aba9d4d9f43b43b6a5824d6f6c6fddc83f2b`). Yalnız staging’de `/home/hellomyt/public_html/hmt-test/wp-content/plugins/hmt-asistan-sohbet/hmt-asistan-sohbet.php` dosyasını aynı izinlerle atomik olarak geri yükle. İşletme ve sahiplenme kayıtları, tasarımlar, ödeme sağlayıcıları, kota ayarları ve canlı site değiştirilmedi.
