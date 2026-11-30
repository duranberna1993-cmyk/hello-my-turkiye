# G15-ANASAYFA — Ana sayfa için ayrı aday değişiklik grubu

**Ayrı grup.** Sekiz rehber grubundan (`G15-8-REHBER`) bağımsız; `hmt_konu` yok; Zonguldak il kökü.

## Kapsam

- TR `#6984` `/sehirler/zonguldak/`, EN `#6985` `/en/cities/zonguldak/` (Polylang tr↔en, hub `#1738`/`#1519`, `publish`, `post_name`, `post_parent`).
- **TR ve EN eşit tasarım + içerik.** Çekirdek `hmtip--motion` + `hmt-zonguldak-home-refine` + `hmtmotion__*` paylaşılan; EN home çekirdek + EN havuz (kaynak).
- **15 ana konu kartı** (`HMT_Central_Core::topics()`... çekirdek home; 8 G15 + korunan + çekirdek; **görev: 15 ana konu kartı** — çekirdek sayısı staging'de doğrulanmadı; offline render home yapılmadı).
- **Sağlık alt rehberlerinin doğru hiyerarşisi** (`HMT_IP_Health_Guide`, `health` + children; **korunan Sağlık**; `hmt_konu=health`; kaynak; **değiştirilmedi**).
- **Konu kartlarındaki görseller ilgili alt sayfaların güncel kapaklarıyla eşleşsin** (`HMT_IP_Motion_City::topic_hero_url` `zonguldak-hmt-original/<topic>.webp`; **kaynakta webp yok; eski görsel kaynak kullanılmaz; doğrulanmış yeni kaynak gerekir**).
- **Eski görsel kaynakları kullanılmasın.** Aday bu grubu `hmt-zonguldak-home-refine` **değiştirmez**; kaynaktaki hardcoded `hellomyturkiye.com/hmt-test/wp-content` + `/hmt-test/wp-content/plugins/...` görsel kaynakları **raporlanır** (`../reports/HMT-TEST-LINKS.md`, `../reports/MISSING-SOURCES.md`); doğrulanmadı. **Bu grup onları saklamaz/düzeltmez kaynakta; eksik/eski kaynak sağlanmalı.**
- **İşletme vitrinleri merkezî sistemden beslensin.** `hmt-central-banner`, `HMT_IP_Motion_City::business_pages`, `hmtmotion__commercial-zones`, `hmt-central-banner` `render`; **korunan işletme verisi; değiştirilmedi.** Üst ve alt üçlü merkezî banner + HELLO MY ÖNERİYOR/SPONSORLU TANITIM + kayıt/tanıtım korunur. (Kaynakta EN `#6985` injection gap raporlanır.)
- **Arama kutusu işlevi korunur** (`hmtmotion__search` `name="s"` `method="get"`; `hmth` `#hmtip-services`→`#hmtip-home-showcase` kaynak; değiştirilmedi).
- **İlçe ve konu bağlantıları doğru çalışır** (8 ilçe `hmtmotion__district-grid`, `hmt_konu`, Polylang; `hmt_g15` doğrulama).
- **FOUC/no-late-content/no-fabricated.** Sunucu-rendered; JS interaction-only; noindex korunur; canonical/hreflang çakışma yok; `hmt-test` tespit + kapsam-içi düzeltme (paylaşılan katman `hmt-g15-parity`).
- **Tasarım korunur** (Tienne 400/700; Bordo `#A3263A`; Krem `#FFF8F4`; özgün kapak/motif/süs/kart/açıklama; 8 ilçe; üst/alt üçlü banner; HELLO MY ÖNERİYOR/SPONSORLU TANITIM; kayıt/tanıtım; footer + KEŞFETMEYE DEVAM ET; mobil; **motifler kart dışına taşmaz/çakışmaz** — CSS kaynak `motion-city.css` eksik; offline doğrulanmadı; bkz. MISSING-SOURCES + TESTS-NOT-PERFORMED).

## Değişiklik grubu (ayrı)

`changed-files/hmt-g15-home-parity/hmt-g15-home-parity.php` — **YENİ** paylaşılan ana-sayfa katmanı (ayrı). `hmt-g15-parity` (8 rehber grubu) ile birlikte kurulur; ana sayfa `?hmt_konu` yok. Diff: `hmt-g15-home-parity.diff`. Hash: `changed-*-sha256.txt`.

`hmt-zonguldak-home-refine` (TR ana sayfa satellite) **kaynakta değiştirilmedi** (özgün TR tasarım korunur); eksik/old `/hmt-test` görsel + TR-only raporlanır; EN parity paylaşılan katmanla + doğrulanmış veriyle. 

## Teknik

`hmt_g15_home_is_target`, body class `hmt-g15-home(-tr/-en)`, home `hreflang tr/en/x-default`, `hmt_g15_root_url`. **korunan sistemler dokunulmaz.**
