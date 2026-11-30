# G15 devir ve bağımsız denetim — 30 Kasım 2026

## Kaynakların kimliği
- V1, V2, V3 ve V4 aday arşivlerinin tamamı ve 488 dosyalı ek kaynak arşivi korunur. Hiçbiri sunucuya kurulmadı.
- V3 kaynak ağacındaki iki değiştirilmiş PHP dosyası V3 birleşik diff ters uygulanarak yeniden oluşturuldu; 583/583 birleşik orijinal SHA-256 eşleşti, ilk 123/123 ve ek 488/488 dosyaları eşleşti. İlk 123 dosyalı özgün tar.gz bu oturumun dosya alanında bulunmadı; byte-identical dosyalar yeniden elde edildi. Bu orijinal tar.gz arşivinin kendisinin kopyası değildir.
- V4 ZIP CRC kontrolü başarılı. SHA-256: 3bd2a354fb2d22aac0b3dffbed723147863ef6a7eda0e5ef554b0900f32edef3. V3 ile karşılaştırma: 583 dosya, 13 PHP değişikliği, eklenen/silinen dosya yok. V3'ten devralınan iki değişiklik hariç 15 dosya orijinalden farklı.
- Ek arşiv: SHA-256 02d3eb4703ae3069943741025295ebbf8b7982b6157e0c8142d140f9b554bf9a, 488/488 içerik orijinal ağaçla eşleşiyor. MEDIA-NAMES.txt yalnız isim listesi. Eksik hmt-zonguldak-egitim-gorsel/assets. Gerçek medya dosyalarının tamamı mevcut değil.
- İlk gerçek Mac baseline (18 görünüm, 390 px) yerel /Users/suki/HMT-G15-BASELINE.IvLYk3nM; bu aktarımda özgün baseline.json ve ekran görüntüleri yok. Aşağıdaki değerler önceki çalışma kaydındaki özet, ham kanıt yerine geçmez.

## Önceki gerçek baseline özeti (TR/EN article sayısı, global; özgün bölüm kapsamı değil)
places 49/1, history 7/1, beaches 31/1, education 15/1, sports 53/1, municipality 41/1, events 14/1, about 22/1, home 14/8. 18 HTTP200, 390 px yatay taşma yok, pageErrors0; konsol hataları vardı. Nihai gerçek kabul değildir.

## V4 neden kabul edilmedi?
- places-data.php:121 EN'de özgün hmtplaces42 çıktısı atlanıyor. Tarih sağlayıcısı EN'i dışlıyor. beaches, education, sports, municipality, events, about özgün renderer'ları hâlâ TR-only. Rapor PER-GUIDE.md tam EN çevirisi ve satellite render'ı tamamlanmadığını açıkça bildiriyor. V4 EN core pool, özgün rehber paritesi değil.
- hmt-central-core.php:113–115 staging koşulu boş; 110'da çeviri eşleşmesi eksik olduğunda fail-closed değil. Staging scope iddiaları doğrulanmalı; canlıya taşma yok.
- home-refine:142 template_redirect tamponu test stub'ında gerçek WordPress zinciri değildir. 15 kart kapağı ve 320 px taşma gerçek staging doğrulaması bekliyor.
- V4 ZIP'te hashes/changed-files.txt ve old/new manifestleri yok, install.sh bunları zorunlu arıyor. V3 betiğini uygulama. V4 yalnızca aday referansı.
- V4 raporunda 320 px ana sayfa taşması ve gerçek WP testlerinin yapılmadığı bildiriliyor. ZIP'te V4 gerçek tarayıcı sonuç JSON'u bulunmadı. V4 sentetik testlere gerçek kabul denmemeli.
- G15 hedefi: sekiz EN özgün rehberi onaylı TR içeriğini çevirerek birebir işlevsel/tasarım eşdeğeri yap; ana sayfanın 15 kapağı ve görsel standardı; ilk HTML, FOUC, dil/şehir, noindex, SEO; 320/390/768/1440. G15-GOREV.md bağlayıcı kapsamdır.

## Koruma ve güvenlik
- 73 işletme ve 12 katalog önceki gerçek HTTP kabulü PASS; tam görsel kabul ayrı. G16-A ayrı dal; C/D geliştirme kapalı, nihai doğrulama bekliyor. Tatil Planlayıcı, Hastaneler, ana harita, Asistan, Seyahat Merkezi, affiliate'ler, canlı, DB korunur. Travelpayouts kapsam dışı.
- Bu pakette yalnız G15 arşivleri, iki tersine alınmış dosya, ilgili önceki görev belgesi ve aktarım betiği var. G16A veya özel başvuru verileri, wp-config.php, ham terminal logları ve oturum bilgileri dahil edilmedi. Bilinen gizli anahtar kalıpları için sınırlı tarama yapıldı; hiçbir gizli değer yazdırılmadı; kesin güvenlik garantisi değildir. Yeni kaynak gelirse önce gizli veri kontrolü yap.
- Upload betiği yalnız dev/hmt-g15-copilot dalını klonlar ve G15 dizinini commit/push eder; main, diğer dallar, sunucu ve veritabanı değişmez. Mevcut Git kimlik doğrulaması gerekir; parola veya token paylaşma. GitHub'a yüklemeden önce arşiv hash'leri doğrulanır. Sunucu kurulum aracı değildir.
