# HMT Preview — kurumsal sayfalar görsel devir kaydı
**22 Aralık 2026 · Türkiye saati · Kurulum paketi değildir.**
Yalnız Preview'de çalışıldı. Staging görsel kaynak olarak okundu, canlıya yazılmadı. Preview noindex ve parola koruması kaldırılmadı. Bu kayıt önceki [Devir 5](HMT-Preview-Devir-5-20261221.md) notunu tamamlar, onun yerine geçmez. Onaylı eski tasarım: [HMT Ortak Tasarım Kabuğu v1.3.0](https://github.com/duranberna1993-cmyk/hello-my-turkiye/blob/087f0b1a08d381542df6b1b909d09b91cb06adfb/plugins/hmt-shared-design-shell/hmt-shared-design-shell.php).

## Gerçek bulgu
- Staging ve Preview'de shell.css, ornament.js, motion-city.css ve center.css dosya içerikleri ilk karşılaştırmada birebir aynıydı. Hem Türkçe Gizlilik'te ortak şablonun DOM'da varlığı hem shell.css yüklenmesi görüldü.
- Staging Gizlilik kapağının mürdüm/krem görünümü shell.css'deki eski sayfa No. 3 seçicisine bağlıydı. Preview'de yayımdaki doğru Türkçe sayfa No. 62354; No. 3 taslak. Seçici çalışmayınca lacivert sayfa içi stil ve eski üst menü göründü. Kapak yapısı iki ortamda da aynıydı. Eski sayfayı yeniden yayınlama.
- İngilizce Hakkımızda'da kapak, amblem, dört kart, ilkeler ve topluluk bloklarının hepsi DOM'da bulundu. İngilizce İletişim'de kapak madalyonu, işletme daveti ve Contact Form 7 formu DOM'da bulundu. Bu bölümler yeniden oluşturulmadı.
- Polylang, Gizlilik WordPress seçeneğini ziyaretçi diline göre çevirebilir. Dil filtreli değeri daima Türkçe kaynak kabul etme. Karşılıklı dil eşini, yayım durumunu ve parola şartını doğrula. Statik kayıt incelemesinde beş çift karşılıklı eşleşti.

## Uygulanan değişikliklerin tarifi
Dosyalar: `plugins/hmt-shared-design-shell/hmt-shared-design-shell.php` ve `plugins/hmt-shared-design-shell/assets/shell.css`. Aşağıdaki numaralar bugünkü Preview'deki doğrulanmış referanslardır; başka ortamda aynen varsayılmaz.

| Sayfa / Preview çifti | Kod ve görünüm | Kabul kanıtı |
|---|---|---|
| Gizlilik 62354 ↔ 2419 | Önce 30 eski `.page-id-3` seçicisi `.hmt-shell-privacy-design` oldu; CSS sürümü dosyanın değişiklik zamanından alındı. Ardından İngilizce Gizlilik için Polylang'dan karşılıklı, yayında ve parolasız EN eşini bulan `hmt_shell_privacy_en_id()` eklendi. İki dil aynı sınıfı kullanır. EN, mevcut İngilizce üst/alt menü üretimine girer; İngilizce Gizlilik buton etiketi eklendi. | TR'de terminal kurulumu, PHP lint, yeni kontrol adresi, normal adres ve orta bölüm teyit edildi. EN'de kullanıcı normal adresin tek sayfa önbelleği temizlendikten sonra düzeldiğini bildirdi. |
| Hakkımızda 1200 ↔ 1533 | Karşılıklı ve doğru dilli EN sayfaya `hmt-shell-about-design` verilir. 40 eski kural `:is(.page-id-1200,.hmt-shell-about-design)` ile ortaklaşır; Türkçe kapsam korunur. | Kullanıcı EN görünümün düzeldiğini bildirdi. |
| İletişim 1202 ↔ 1535 | Karşılıklı ve doğru dilli EN sayfaya `hmt-shell-contact-design` verilir. 13 eski kural `:is(.page-id-1202,.hmt-shell-contact-design)` ile ortaklaşır; Türkçe kapsam korunur. Form değiştirilmez. | Kullanıcı EN görünümü onayladı. Bundan önce form DOM'da görüldü; e-posta gönderimi test edilmedi. |
| Çerez 2412 ↔ 2487; Koşullar 2408 ↔ 2492 | Adayın yapısal önkoşulu: Çerezde ht-wrapper / ht-page-banner / ht-policy-card; Koşullarda hmt-policy-container / hmt-policy-header / hmt-policy-card. `hmt_shell_extra_legal_role()` yalnız doğrulanmış, yayında, parolasız TR/EN çiftlerine cookie/terms rolü döndürür. EN iki kayıt ortak şablona ve EN menü yoluna alınır. 33 Çerez ve 11 Koşullar seçicisi yeni semantik sınıf ile genişler, TR seçicileri korunur. | Kullanıcı iki EN görünümü de onayladı. Çerez tercihlerinin çalışması ve tüm bağlantı hedefleri bu kabul kapsamında test edilmedi. |

Satır içi yasal metinler, sayfa gövdeleri, medya bağları, Polylang verisi, form ve çerez ayarları bu değişikliklerle yazılmadı. Önbellek eski HTML'yi sunabiliyor: aynı sayfanın tek kullanımlık sorgu parametreli adresiyle gerçek yeni görünümü ayır, ardından yalnız etkilenen normal adres için **Purge this page**. Genel cache temizliği gerekmez.

İlk TR Gizlilik kurulumu sonrası doğrulanmış SHA-256 (sonraki aşamalardan **önce**):
- PHP: `33fe9f7adb2d4b540db8ef7bfe488949ddf64b5ee04124f37e7fb2cbddd444ea`
- CSS: `f33e332722ffc31057eab34f3000af0842700743d01266cd94cb8114c4a486ec`

Bu dosya **devir kaydıdır, sunucunun son PHP/CSS kaynak kopyası değildir**. Son aşamalarda kullanıcı görsel sonuç bildirdi; nihai dosya hash'leri bu kayıtta doğrulanmış değildir. Sunucuda her ayrı uygulama öncesi yedek alacak komut kullanıldı. Geri alma için yalnız ilgili aşamanın özgün dosyalarını kullan, son SHA'yı ve daha yeni değişiklikleri karşılaştır; eski dosyaları topluca üzerine yazma. Nihai kaynakları yayımdan önce güncel Preview'den alıp karşılaştırmalı kod commit'i oluştur.

## Bekleyen: site genelinde alt çizgi
Kullanıcı alt çizgi kaldırma kapsamını tüm ziyaretçi sayfalarına genişletti. Tüm ön yüzde çalışan, yönetim çubuğunu dışarıda bırakan ve klavye odağını koruyan tek ortak CSS kuralı için Preview komutu hazırlandı. **Kurulum çıktısı veya kullanıcı sonucu bu kayıt anında alınmadı. Bitti listesine dahil değildir.**

## Canlı uyumluluk sınırı
Tasarım yaklaşımı canlıya uyarlanabilir; **henüz canlıya hazır veya denenmiş paket değildir**. Bazı hedefler hâlâ WordPress kimlikleriyle seçiliyor: yeni kurulumda beş TR/EN çiftini doğru adres, dil, yayım durumu ve Polylang karşılıklılığıyla çöz. Preview numaralarını canlıya körlemesine kopyalama. Aktarım adayında güncel PHP/CSS ve bağlı ortam ayarlarını karşılaştır; ortak menü bağlantılarını ve gereken bağımlılıkları doğrula. Yayın kapıları, noindex ve parola koruması ayrı konulardır; canlı geçiş hazırlığında Preview korumasını kaldırma. Canlı öncesi 10 normal adresi masaüstü/mobil ve oturumsuz olarak aç; üst/alt menü, görseller, eski adresler/yönlendirmeler, çerez tercihi ve form gönderimini ayrı test et. Canlıya dokunulmadı.
