# HMT Zonguldak v33 — Düzeltme ve kabul raporu

**Tarih:** 21 Kasım 2026

**Hedef ortam:** yalnızca `public_html/hmt-test/wp-content/plugins/hmt-central-core/`. Canlı WordPress kökünde değişiklik yapılmadı.

## Yapılan değişiklikler
1. **Üst ve alt vitrinlerde benzersiz işletmeler:** Restoranlarda üstte ZNG-001 / ZNG-014, altta ZNG-003 / ZNG-005 / ZNG-004. Böylece aynı isim iki farklı vitrinde gösterilmiyor.
2. **Diğer 11 işletmeli konu:** 20/6 işletmeli kategorilerde üstte ilk iki, altta üçüncü-beşinci kayıt. Yalnız üç kayıt olan konularda üstte iki, altta kalan son işletme ve iki bilgi/başvuru kartı; olmayan işletme veya sponsor uydurulmuyor.
3. **Kart etiketleri tutarlı:** Alt vitrindeki özel gösterimler ile işletme kartı aynı etiket ve profil seviyesini kullanıyor. Bu değişiklik restoranlarda 15 temel + 5 HMT tarafından seçilmiş özel vitrini oluşturuyor.
4. **İşletme görselleri:** Konaklama 20 ayrı temsili konaklama sahnesi. Diğer işletmeler için konuya uygun görsel dağıtımı ve işletme ID'sine özgü dosya yolu. Toplam 73 kart için 73 dosya var; bazı görsel sahneleri farklı konular arasında yeniden kullanılabilir. Görseller gerçek işletme çekimi olarak etiketlenmiyor.
5. **İşletmesiz 9 rehber:** Sayfa içeriğinin farklı noktalarında konuyla ilgili iki farklı işletme bannerı korunuyor; bağlanan konaklama/ulaşım kayıtlarında işletme görseli kullanılıyor.
6. **Önbellek:** `motion-city.css` stil kaydı sürümü `1.3.3` olarak güncellendi; görünüm değişiklikleri eski CSS önbelleğine takılmamalı.
7. **Önceki düzen korunur:** Zonguldak 21 konu rotası, 73 katalog kaydı, ücretsiz/özel görünüm farkı, filtreler, restoran gastronomi metni, alt alan bağlantıları ve affiliate bağlantıları korunmuştur.

## Yapılan testler
- PHP `-l`: 7 dosya, sözdizimi hatası yok.
- PHP yalıtılmış HTML üretimi: 21 konu × TR/EN = **42/42**, hata yok.
- 12 işletmeli konunun her iki dilinde üst-alt vitrin isimleri kesişmiyor.
- 9 işletmesiz konu: iki farklı işletme, iki ayrı banner.
- 73 işletmenin 73 görsel dosyası mevcut, WebP bütünlük doğrulaması başarılı.
- Her işletmeli kategoride işletme kartı görsel URL'leri birbirinden farklı; aynı konu içindeki sahneler de farklı.
- Chromium: **63 tarayıcı görünümü** (21 konu × Türkçe 390 px + İngilizce 390 px + Türkçe 1280 px), kırık görsel / taşma / sayfa JS hatası gözlenmedi.
- Restoran ve konaklama Devrek filtresi: görünen kart sayısı beklenen değerle eşleşti.

## Bu testin sınırları
- HTML, CSS, JS ve görseller doğrudan Chromium'a yüklendi; gerçek WordPress tema/eklenti/Polylang/SEO etkileşimi bu testin dışında.
- `hmt-test` sunucusuna **v33 yüklenmedi**. Gerçek WordPress kabul testi yükleme ve önbellek temizliğinden sonra yapılmalı.
- Üyelik/ödeme/işletme sahiplenme akışlarının tamamı test edilmedi; vitrindeki gösterim bir ödemeyi kanıtlamaz.
- Temsili fotoğraflar gerçek işletme mekânı veya tesis fotoğrafları değildir.
- Sağlık hizmetleri için editoryal tavsiye anlamı taşıyan etiketlerden kaçınan mevcut ayrıcalıklar korunuyor.

## Kurulum
1. Yalnızca `public_html/hmt-test/wp-content/plugins/hmt-central-core/` klasörünü yedekleyin.
2. ZIP'i **bu klasörün içinde** açın; `modules/integrated-pilot/` altındaki mevcut dosyaların üzerine yazın.
3. Site / tarayıcı / WordPress önbelleğini temizleyin.
4. Şu sayfaları doğrulayın: `?hmt_konu=restaurants`, `?hmt_konu=accommodation`, `?hmt_konu=medical`, `?hmt_konu=places` ve İngilizce rotalar.
5. İki alt alan butonunu ve kanonik URL'yi WordPress üzerinde ayrıca kontrol edin.
6. Canlıya otomatik olarak kopyalamayın.
