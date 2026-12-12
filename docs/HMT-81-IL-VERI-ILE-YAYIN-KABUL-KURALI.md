# HMT — 81 il veriyle yayın kabul kuralı (12.12.2026)

## Değişmez hedef
Bir konu, ancak sonraki bir ilin aynı ortak motor/şablonla, yalnız o ilin Registry/veri dosyaları, mevcut medya bağları ve Directorist kayıtları eklenerek üretilebildiği kanıtlandığında teknik olarak tamamlanmış sayılır. İl bazında yeni PHP/CSS/HTML/JS, snippet, eklenti veya sabit şehir koşulu yok. Ortak motorun bir defalık gerekli hatası düzeltilebilir; düzeltme şehirden bağımsız ve geriye uyumlu olmalı. Bu belge yeni bir altyapı projesi veya yeni geliştirme fazı değildir.

## Her konu tesliminde zorunlu kapı
1. Etkin staging kaynakları ve aday diff: hangi ortak dosya değişti, neden? Sadece veri tesliminde ortak dosya değişikliği sıfır. İlk ortak düzeltme gerekiyorsa ayrı kaydet ve onaylı şehirleri koru.
2. Veri sözleşmesi: şehir, TR/EN, ilçe, konu, yerel medya, kaynak ve gerekliyse Directorist kimliği; gerçek kayıtlar şehirden izole. Verisi eksik alan uydurulmaz.
3. Veriyle çalışabilirlik kanıtı: mümkünse var olan onaylı ikinci şehir verisini kullanarak aynı üretim yolunu göster; ayrıca geçici izole fixture ile farklı şehir kimliği/verisi altında ortak kodu değiştirmeden render et. Fixture yayına açılmaz, gerçek işletme veya gerçek içerik diye sunulmaz, staging Registry/DB'ye yeni şehir eklenmez. Yalnız statik inceleme yeterli değil; gerçek provider/render bağlamı çalıştırılmalı. Fixture sonucu gerçek ikinci şehir yayını kabulü sayılmaz.
4. Gerçek Düzce TR/EN HTTP kabulü: doğru şehir verisi, yerel kapak/görsel, bölüm sırası, banner/motif, canonical/OG/Schema/noindex ve ilgili işlev. İşletme varsa gerçek Directorist sağlayıcısı, ilçe, asıl/EN ilişkisi, hak/statü ve sahiplenme. Onaylı başka bir şehirde sadece değişen ortak davranışa dar regresyon testi.
5. Aday kurulum/geri dönüş ve sonuç kaydı GitHub'da. Birol'un görsel onayı ayrı. Başarısız veya çalıştırılmamış kapıya PASS yazma.

## Şu anki sıra
- Ana sayfa: onaylı görünümü koru; sadece veriyle ikinci şehir kanıtı henüz ayrıca kayıtlı değil.
- Gezilecek Yerler: mevcut 84 envanter/76 kart çalışmasını koru; sadece veriyle kabul kanıtını mevcut kaynaklardan tamamla.
- Tatil Planlayıcı: 33 rota/8 ilçe ve ilk veriyle ortak motor kabulü mevcut; son premium düzenin başka şehir için veriyle üretim kanıtı ayrıca gerekli. Onaylı tasarıma dokunma.
- Etkinlik ve Deneyimler: OpenCode 0ea4720 raporunda tek şehir JSON'u ve yerel test PASS; gerçek kurulum/kabul bekliyor. Mevcut çalışmadan devam.
- Restoranlar: Qoder 958a0a6 mevcut aktarım/etiket adayını sürdürür; ortak veriyle kabul kapısını ekle.
- Konaklama: Codex cb344c91adf88e0ef134370100c486c3d1f84226 devir raporundan devam eder; ortak kapak hatasını ve geri alınmış kurulumu tamamlar. Aynı araştırmayı tekrarlama.

## Yürütme
Tek ajan ve sıralı çalışma; paralel alt ajan/Fast Mode/gereksiz tekrar yok. Ayrı görevlerde ortak dosyaların birbirini ezmesini önle. Mevcut başarılı test kanıtlarını yeniden kullan; yalnız eksik kapıları test et. Staging noindex, canlıya dokunma, yeni şehir açma, Sinop/G18/Faz C/Faz 4 yok. Düzce'nin her konu kabulü sağlandığında yeni il için hedef iş yalnız veri, medya, işletme aktarımı ve mevcut merkezî etkinleştirmedir. Bu belge teknik kabul kriteridir; henüz bu kriterlerin tümünün geçtiğini iddia etmez.
