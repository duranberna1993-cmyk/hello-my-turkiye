# HMT-G15-ADAY — Zonguldak G15 Toplu Rehber Onarımı (aday paketi)

**Hello My Türkiye · 81 İL. SINIRSIZ KEŞİF.** Zonguldak (TR `#6984` `/sehirler/zonguldak/`, EN `#6985` `/en/cities/zonguldak/`, Polylang TR/EN, `hmt_konu`) referansı; **mevcut özgün Türkçe tasarım korunur**, İngilizce Türkçe tasarımın **paylaşılan** şablonuyla eşitlenir; merkezî sistemle uyumlu; **81 il için yeniden kullanılabilir şehir+konu+dil mimarisi** (kaynak değiştirmez; aday).

> **Görev §10 güvenlik:** Sunucuya kurulum **yapılmadı**. SSH/SFTP/canlı DB/WP-admin **yok**. Canlı site **dokunulmadı**. `kaynak/` **değiştirilmedi** (123/123 SHA OK). Korunan sistemler **değişmedi**. API anahtar/şifre **okunmadı**. **Travelpayouts değiştirilmedi**. **Staging noindex korunur**. Gerçek sunucu kabulü **yapılmadı → PASS gösterilmez** (`reports/TESTS-*.md`). Eksik kaynak **kesin yol raporlanır; uydurma yok**.

## İçerik

- `plugins/` — tam aday plugin ağacı (kaynak 123 + 2 yeni; **4 dosya değişir**).
- **`G15-8-REHBER/`** — **sekiz rehberi toplu olarak çöz** ayrı değişiklik grubu (`places history beaches education sports municipality events about`): changed-files + diff + hashes + README.
- **`G15-ANASAYFA/`** — **ana sayfa için ayrı aday değişiklik grubu** (`hmt-g15-home-parity`): TR/EN parity, 15 kart, slogan, 8 ilçe, merkezî işletme, arama, no-old-image, canonical+hreflang, korunan.
- `changed-files/` — yalnız değişen/yeni 4 dosya.
- `diff/HMT-G15-ADAY.diff` — birleşik unified diff (kaynak→aday).
- `hashes/` — `kaynak-sha256.txt`,`candidate-sha256.txt`,`changed-old-sha256.txt`,`changed-new-sha256.txt`.
- `reports/` — `ROOT-CAUSE.md`,`RENDERER-CHAIN.md`,`MISSING-SOURCES.md`,`CONSOLE-ERRORS.md`,`HMT-TEST-LINKS.md`,`PROTECTED-SYSTEMS.md`,`TESTS-PERFORMED.md`,`TESTS-NOT-PERFORMED.md`, `hmt-test-links-raw.txt`, `browser-results.json`, `results/`, `samples/`.
- `scripts/` — `hmt-g15-install.sh`,`hmt-g15-rollback.sh` (güvenli staging; **sunucuya uygulanmadı**).
- `tests/` — offline testler + TEST-ONLY harness (`run-all.sh`); **`tests/` aday plugin DEĞİL**, teslimata dahil test.

## G15 kapsamı (8 rehber + ana sayfa)

| Konu | TR | EN |
|---|---|---|
| places | ?hmt_konu=places | EN |
| history | ?hmt_konu=history | EN |
| beaches | ?hmt_konu=beaches | EN |
| education | ?hmt_konu=education | EN |
| sports | ?hmt_konu=sports | EN |
| municipality | ?hmt_konu=municipality | EN |
| events | ?hmt_konu=events | EN |
| about | ?hmt_konu=about | EN |
| home (ayrı grup) | `/sehirler/zonguldak/` | `/en/cities/zonguldak/` |

## Aday değişiklikleri (4 dosya)

1. `hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php` — `routed_topic` `sanitize_key`.
2. `hmt-zonguldak-egitim-gorsel/hmt-zonguldak-egitim-gorsel.php` — TR+EN, sunucu-tarafı, `/hmt-test` kaldırıldı, **footer-JS kaldırıldı**, verified image-swap.
3. `hmt-g15-parity/hmt-g15-parity.php` — **YENİ** paylaşılan G15 katmanı.
4. `hmt-g15-home-parity/hmt-g15-home-parity.php` — **YENİ** ana-sayfa ayrı grup.

## Zorunlu teknik (kanıt: reports + tests)

Etkin renderer zinciri + filtre öncelikleri + TR/EN (`RENDERER-CHAIN`); **EN-genel kök neden** (`ROOT-CAUSE`); paylaşılan şablon; **tam TR/EN** (kaynak havuz `tr/en approved`; uydurma yok; eksik EN kaynak rapor); **ilk-HTTP eksiksiz**; **JS yalnız etkileşim**; **no-FOUC/no-old-design-flash/no-late-change**; **Polylang TR/EN**; **şehir/konu/dil ayrı**; **no duplicate id**; **görsel eşleme**; **SEO title/desc/canonical/hreflang/schema no-çakışma**; **noindex**; **eski `/hmt-test` tespit + kapsam-içi düzeltme**; **konsol kök neden**; tasarım koruma; `hmt-test`...

## Teslimat checklist (§10)

- `HMT-G15-ADAY.zip` ✔ (bu dizin zip)
- Değiştirilen dosyalar ✔
- Eski/yeni SHA-256 ✔
- Birleşik diff ✔
- Kök neden raporu ✔
- PHP lint ✔ (98/98 parser; gerçek `php -l` NOT)
- JavaScript sözdizimi ✔ (`node --check`; 0 fail)
- TR/EN içerik eşitliği ✔ (160 + 296 + offline; satellite EN kaynak eksik rapor)
- 320/390/768/1440 kabul ✔ offline sentetik; **gerçek CSS/staging NOT**
- İlk-HTML kabul ✔ offline; **gerçek WP render NOT**
- Güvenli staging kurulum + rollback script ✔ (uygulanmadı)
- Korunan sistemler değişmedi ✔
- Gerçekleştirilen / gerçekleştirilemeyen testler ayrı ✔

## Çalıştır (offline)

```sh
HMT-G15-ADAY/tests/run-all.sh        # kaynak bütünlük + lint + JS + TR/EN + parity + Chromium
# kurulum (sunucuya uygulanmadı):
HMT_TARGET_PLUGINS=/path/wp-content/plugins sh scripts/hmt-g15-install.sh --dry-run
```

**Görev tamamlandı; aday paket hazır; dur. Sunucuya uygulama yok.**
