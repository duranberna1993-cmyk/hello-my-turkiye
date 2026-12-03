# G17C Zonguldak kullanıcı görsel kabulü ve devam noktası

Staging: https://staging.hellomyturkiye.com  
Dal: `dev/hmt-g17-zonguldak-referans`  
Bu turun kaynak başlangıcı: `f06e71993c35399ebaaa8f965333c6e8a85ad8e0`  
Uygulanan kaynakların son kaydı: `c465f77227440b91a9dd6d304e18e154770f08d6`

## Staging’e uygulanan ve Chrome’da kontrol edilen değişiklikler

- Etkinlikler TR/EN. Özgün üç bölüm, 5 + 5 + 2 içerikle İlçeleri Keşfet bölümünün hemen üstünde. Yerleşim mevcut PHP üreticisinden geliyor.
- Restoranlar EN. Onaylı TR sayfasının editoryal ve motif stilleri EN kapsamına alındı. 1280 px’de beş kapak metni, ilk beş editoryal başlık ve dokuz fotoğraf ölçüsü aynı. Paylaşılan PHP gövdesi ve mevcut kartlar kullanılıyor.
- Deniz ve Plajlar ile Ulaşım TR/EN. 1280 px’de ana kapak başlığı 128 px’den 64 px’ye indi. Açıklama 19 px. Alt bölüm seçicileri değişmedi.
- Tarih ve Kültür TR/EN. 1280 px’de kapak başlığı 64 px ve açıklama 23 px. Fotoğraf çerçeveleri içeriğinin yüksekliğini izliyor. Filyos Kalesi’nin CC BY-SA 4.0 atfı korundu. Son kaynak, fotoğraf yakınlaştırmasını da kaldırıyor.
- Eğitim TR/EN. Önceki onay kaydında belgelenen iki içerik fotoğrafı geri geldi: `hmt-zonguldak-education-child.webp` ve `hmt-zonguldak-education-classroom.jpeg`. Her iki dilde dosya, alt metin ve gerçek boyut doğrulandı. Kapak ve diğer fotoğraf kimlikleri bu iki değişikliğin dışında kaldı.
- Ekonomi ve OSB EN. Elementor’un yönetim şablonlarındaki işaretler, oturum açıkken özgün gövdenin reddedilmesine neden oluyordu. Kontrol yalnız Ekonomi gövdesine alındı. Chrome’da 7 bölüm, 6 gösterge, 8 ilçe, 4 şirket, 5 oda, 6 işlem kartı ve iki adet üç kartlı banner TR ile eşleşti. EN katalogdaki `zng-071.webp`, `zng-072.webp`, `zng-073.webp` ve 9223, 9224, 9225 sahiplenme kimlikleri doğrulandı.
- Belediyecilik ve Projeler TR/EN. Zonguldak Belediyesi’nin gerçek halk otobüsü fotoğrafı, Tasarım Merkezi’nde 9660 numarayla seçildi. Chrome’da iki dilde 1920 × 1280 kapak, aynı OG ve Schema fotoğrafı ve altı hizmet kartı görüldü.
- Medikal TR/EN. Sekiz soru ve cevabı mevcut PHP üreticisinde Zonguldak Rehberini Keşfet’in hemen üstüne yerleştirildi. Chrome’da iki dilde sıra ve içerik görüldü.

## Son teknik durum

- Açık SEO ölçümünde Gezilecek Yerler, Etkinlikler, Konaklama, Alışveriş, Ulaşım, Tarih, Eğitim, Ekonomi, Spor ve Hakkında sayfalarının TR/EN ilk HTML’leri incelendi. 20/20 görünümde doğru canonical, noindex, tek OG ve tek Twitter görseli, mevcut Schema ve çelişkisiz paylaşım görseli görüldü. On konu çiftinde OG fotoğrafı aynı.
- Önceden kabul edilen Sağlık ailesi, banner ve sahiplenme ölçümleri `RESTORANLAR-KAPAK-KABUL-2026-12-03.md` kaydında.
- Staging’de 38 numaralı eski yönetim kaydı kapalı. 44–49 etkin. Özellikle 48–49 ayrı sayfa eşleştirme ve yönetim raporları içeriyor. Mevcut merkezlerle işlev eşdeğerliği doğrulanana kadar bunların yönetim ekranları korunacak.
- Çekirdek kapak çözümleyicisinin mevcut Tasarım Merkezi seçimi, geçici PHP filtre denemesinde 44/44 dil ve konu birleşiminde doğrulandı. Deneme seçenek kaydına yazmadı. Restoranlar çekirdek varsayılanı iki dilde aynı 9540 kapağa bağlandı. Ekonomi, Etkinlikler ve Tarih’in görünen kapak ve ilgili paylaşım üreticileri mevcut Tasarım Merkezi seçimini okuyor. Ekonomi TR/EN için varsayılan Erdemir kapağı, OG ve Schema Chrome’da eşleşti. Geçici seçimle iki dilde gerçek 1920 × 1280 ölçüsü ve metadata zinciri doğrulandı. Etkinlikler ve Tarih’te seçim denemesi olumlu. Chrome EN’de Etkinlikler 5+5+2 sırasını, Tarih ise 64 px kapağı ve 325/290 px çerçeve ile fotoğraf eşitliğini korudu.
- Restoranlar EN’de yeni stil kapsamından sonra Çaycuma filtresi 20 → 3, All 3 → 20 sonucu verdi. Ana sayfanın mevcut 15 rehber bağlantısı fotoğraf kartı yerine ikonlu kısayol olarak üretiliyor.
- Anonim 390 ve 1440 px Chrome kabulü ve 44 görünümün tam işlev kabulü açık. Bağlı Chrome’daki geçerli ölçüm 1280 px’de kaldı. Çekirdek dışındaki her editoryal görünümün merkezî seçimi gerçek tarayıcıda izlediği tam kapsamda doğrulanmadı.
- Eğitim’de geri yüklenen iki fotoğraf G15 V7 kaydıyla doğrulanmıştır. Başka bir bölümün eski fotoğrafını değiştirmek için onaylı medya eşlemesi gerekiyor.

## Geri dönüş

Tam değişen kaynaklar `G17C/staging-source/wp-content/plugins/` altında. Sunucu geri dönüş dizinleri `/home/hellomyt/` altında: `HMT-G17C-MEDIKAL-SSS.2ozlkfi7`, `HMT-G17C-ETKINLIKLER.cr91jbhp`, `HMT-G17C-KAPAK-TARIH.0tlmew4y`, `HMT-G17C-RESTORAN-BICIM.3c5os9nv`, `HMT-G17C-EGITIM-FOTO.7cwbhp_0`, `HMT-G17C-BELEDIYE-KAPAK.d1tzy3o_`, `HMT-G17C-EKONOMI-KAPSAM.16_zl18l`, `HMT-G17C-KART-FOTO-ORAN.t4e64zem`. Belediyecilik geri dönüş dizini önceki Tasarım Merkezi seçenek değerini içerir. Son kapak bağlantıları için geri dönüşler `HMT-G17C-RESTORAN-ORTAK-KAPAK.dliau_qe`, `HMT-G17C-EKONOMI-MERKEZI-KAPAK.0d7q8rfc` ve `HMT-G17C-ETKINLIK-TARIH-KAPAK.xzn7i3q9`.

Nihai durum: kullanıcı görsel onayı bekliyor. Çalışma kapsamı Zonguldak staging.
