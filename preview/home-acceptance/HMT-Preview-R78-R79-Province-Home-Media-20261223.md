# R78–R79 — Ortak il ana sayfası ve özgün fotoğraflar (23.12.2026)
## Kapsam
- Preview üzerinde uygulandı. Staging sadece onaylı veri/fotoğraf kaynağı olarak okundu; canlıya dokunulmadı.
- R78: Zonguldak il ana sayfası 81 ilin ortak Registry ve şablonuna alındı. 80/80 mevcut il verisi değişmedi; Zonguldak 5 hikâye, 8 ilçe, 2 rota, 4 SSS, 6 yerel görsel korunarak işlendi. Kullanıcı görünümü değişmedi dedi. R78 gerçek TR/EN tarayıcı kabulü tamamlandı (20:54 TR): iki dil ortak:true, 5 hikâye/5 fotoğraf/8 ilçe/4 SSS/15 kart.
- R78B: Bartın'da eksik 4 özgün fotoğraf, SHA-256 ile birebir kopyalandı. Ortak okuyucuda kalıcı dosya yolu, eksik slot için varsayılan ve mevcut panel seçimi önceliği eklendi. Kullanıcı fotoğrafların geldiğini doğruladı.
- R79: 81 ilin kayıtlı fotoğraf seçimleri ve gerçek WordPress medya kayıtları karşılaştırıldı. 1200 aynı; 77 TR/EN seçim eksik (20 il, 39 farklı özgün medya), 1 farklı mevcut seçim korundu.
- 39 eski medya ID'sinde çakışma 0, aynı dosya yolu 0; kişisel panel tercihi 14/14 korunmuştu. Eksik 39 attachment kaydı, özgün ID ve ilgili metadata ile Preview'a geri alındı. 259 özgün dosya/derivative, 41.834.218 bayt; SHA doğrulaması başarılı. Orijinal dosya ve tüm kaynak boyutları taşındı, mevcutların üzerine yazılmadı.
- R79 final: GERI_GELEN=77/77. İlk kaynak belirsiz üç slot: Bartın TR/EN wave (çalışan dış kaynak görseli) ve Ağrı EN climate (kullanıcının tercihiyle TR fotoğrafı kullanıldı). Bu rapor tüm web sayfalarının görsel kabulü değildir.
## Kanıtlar
- R78 installer commit f28867c49ffdf88bbdba57e9749421901a7bfdda; SHA d07b407d654d11c2e21b99dc7714f654cc43305f3948459e35087a28fe163aea; backup HMT-R78-HOME-DATA.VNqZaw5C.
- R78B backup HMT-R78B-BARTIN-MEDIA.znc2HoDj; registry.json 446fe98064e35deac48aa02ed19209e1b91da659c9d13c4444df8f1eed8d9f5e; profile-preview.php 68344f72500639f7bbcd79e9a2ba7e85f3b63d41a0bb51bf3338f90662358012.
- R79 audit HMT-R79-PHOTO-AUDIT.ev4mik23; başarılı installer commit f599c574bd980ffb1b3377f3bbf5360382f5358f; SHA f9b805d515c171c086acda8554ccd4188cc307a82a352b4d16d76d18daa31a1b; restore manifest ve kaynak yedeği HMT-R79-MEDIA-RESTORE.mt5y7ZBE.
- İlk R79 çalışması PHP link() fonksiyonunun kapalı olması nedeniyle ilk dosyada durdu; DB yazmadı. Düzeltilmiş betik normal exclusive stream copy kullandı ve başarılı oldu. **Yeni fonksiyon/komutlar önceden hosting izinleri ile kontrol edilmeli; kısıtlı yöntem kullanılmamalı.**
## Devam
Ağrı EN iklim ve mimari TR seçimleriyle eşitlendi (11689 ve 11690); kullanıcı düzeldi dedi. Zonguldak TR/EN ortak sınıf doğrulaması tamam. Eski sistem/host bağımlılıkları denetimine devam. İngilizce işletme kategori çevirileri ve AI asistan ayrıca açık. Mevcut fotoğraf tercihlerine dokunulmamalı; şehir özel PHP/CSS/JS yazılmamalı. 
