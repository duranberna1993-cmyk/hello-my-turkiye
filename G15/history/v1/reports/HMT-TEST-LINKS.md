# Eski `/hmt-test` bağlantı tespiti + kapsam-içi düzeltme

Tespit ≠ düzeltme. **Yalnızca kapsam-içi (G15 Zonguldak 8 rehber + ana sayfa) ve doğrulanmış hedefler düzeltilir; korunan sistemler / dış URL / wp-content görselleri / eksik kaynaklar dokunulmaz.**

## Ham tespit

`reports/hmt-test-links-raw.txt` — `kaynak/` genelinde **87** benzersiz `/hmt-test` / `hellomyturkiye.com/hmt-test` eşleşmesi. `hmt_g15_find_hmt_test_links($html)` çalışma zamanı tespiti (rendered çıktı). Aday rendered çıktısı (offline) `/hmt-test` **yok**.

## Ne düzeltilir (G15 kapsamı + doğrulanmış)

`hmt_g15_repair_hmt_test_links($html)`, yalnız `href`/`action`, uzunluk-sıralı:
- `https://hellomyturkiye.com/hmt-test` → `home_url()`
- `https://hellomyturkiye.com/hmt-test/sehirler/zonguldak` → `hmt_g15_root_url('tr')`
- `https://hellomyturkiye.com/hmt-test/en/cities/zonguldak` → `hmt_g15_root_url('en')`
- `https://staging.hellomyturkiye.com/hmt-test` → `home_url()`
- `https://staging.hellomyturkiye.com/hmt-test/sehirler/zonguldak` → TR root
- `https://staging.hellomyturkiye.com/hmt-test/en/cities/zonguldak` → EN root
- `http://hellomyturkiye.com/hmt-test...`
- ardından `hmt_g15` kök düzeltmesi.

`hmt-zonguldak-egitim-gorsel` kaynakta hardcoded `/hmt-test/sehirler/zonguldak` hedefini **kaldırdı**; `#6984/#6985` + kök yol.

## Ne düzeltilmez (yalnız rapor; koruma)

- `src`, `srcset`, `style=background-image:url`, **CSS dosyaları** `url(/hmt-test/...)`, `content=` (og/meta) `hmt-test` görselleri → **görsel kaynağı doğrulanamadı; "eski görsel kaynakları kullanılmasın" → yeni doğrulanmış kaynak gerekir.** Korunan plugin `HMT_Registry_Zonguldak_En_Images` `SITE=https://hellomyturkiye.com/hmt-test` (sunucu-tarafı EN görsel; **protected**, değiştirilmedi).
- `hmt-test/wp-content/plugins/hmt-health-zonguldak/...` (eksik plugin; korunan Sağlık sistemi).
- `hmt-test/wp-content/plugins/hmt-design-center/assets/topic-motifs/...` (eksik motif dosyaları; rapor).
- Korunan: `hmt-about-editorial` (`/hmt-test/hakkimizda`,`hellomyturkiye.com/hmt-test` #1200; G15 dışı + korunan), `hmt-central-banner` `/hmt-test`, protected sistemler.
- `HMT_Central_Core::staging_base_path()` `https://hellomyturkiye.com/hmt-test` | `https://staging.hellomyturkiye.com` (kaynak; dokunulmaz).

## Fiziksel kök vs web kök

Fiziksel `/home/hellomyt/public_html/hmt-test`; staging `https://staging.hellomyturkiye.com` + alternatif `https://hellomyturkiye.com/hmt-test`. `hmt-edu` kaynakta hardcoded `/hmt-test/sehirler/zonguldak` (yalnız `hellomyturkiye.com/hmt-test`); **G15 FIX** `#6984/#6985`+kök. `hmt-events-*` JS `/hmt-test/sehirler/zonguldak` (TR; G15'de değiştirilmedi; rapor).

## Doğrulama

Offline rendered çıktıda `/hmt-test` yok (parity test). Gerçek staging tarama **NOT-PERFORMED**.
