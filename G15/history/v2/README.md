# HMT-G15-ADAY-V2 — düzeltilmiş aday paketi (kurulum reddedilen V1'i düzeltir)

**Görev §1 kritik hata düzeltildi.** V1 kurulum tüm `hmt-central-core` klasörünü eksik kopyayla değiştiriyordu. V2 **yalnızca değişen tek dosyayı** `hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php` tek tek günceller; **klasör silmez/değiştirmez; sunucu SHA doğrula; backup web kökü dışı; verified staging; safe rollback.** `scripts/`. **Sunucuya kurulum yapılmadı.**

**Önceki çalışma + kök neden + başarılı testler korundu.** 

## Durum (dürüst)
**Görev tamamlanmadı.** §3: **gerçek çözüm için kaynak gerekiyor → BURADA DUR, kaynak iste.** Kaynak snapshot'ta eksik + sunucu yok + orijinal CSS/render runtime + staging kabulü yok. **Eksik kaynak uydurulmadı; test koşulu gevşetilmedi; PASS gösterilmedi.** §4: **yeni eklenti oluşturulmadı** (`ARCHITECTURE-REEVALUATION`). 

## Değişiklikleri (V2: 1 mevcut dosya; yeni eklenti YOK)
- `hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php` `routed_topic` `sanitize_key`. 

## §2 8 rehber + ana sayfa
`places history beaches education sports municipality events about` TR↔EN + ana sayfa ayrı + 15 konu kartı + sağlık hiyerarşi + image match + Tienne + Bordo/Krem + motif + 8 ilçe + banner + arama + first-HTML + no-FOUC... **Tam tamamlama için eksik kaynak + staging (STOP).** `ROOT-CAUSE`,`RENDERER-CHAIN`. Önceki V1 paylaşılan EN analizi korundu; V2 yeni eklenti eklemez. 

## Tasarım korunur
Tienne 400/700; `#A3263A`; `#FFF8F4`; özgün; 8; banner; HELLO MY ÖNERİYOR/SPONSORLU TANITIM; kayıt; footer+KEŞFETMEYE DEVAM ET; `81 İL. SINIRSIZ KEŞİF.`; mobil; no-late. 

## Korunan
§7 hiçbiri. 

## Eksik kaynak + tek cPanel komut
`reports/MISSING-SOURCES.md`, `reports/CPANEL-PACKAGING.md`. 

## Test düzeltmesi (§6)
overflow=hard fail; home; 320/390/768/1440; synthetic≠real WP; honest; `tests/browser-test.mjs`. Synthetic NOT-PERFORMED... `reports/TESTS.md`. 

## Teslimat `HMT-G15-ADAY-V2.zip`
changed; old/new SHA; `changed-files.txt`; diff; safe install+rollback; PHP lint; JS; TR/EN; breakpoint; first-HTML; missing; protected; performed/not. 

**Not complete. Stop. No server changes. No fabrication.**
