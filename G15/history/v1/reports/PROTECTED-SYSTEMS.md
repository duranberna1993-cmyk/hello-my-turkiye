# Korunan sistemler — değişmedi (kanıt)

Görev §8 "Kesinlikle dokunulmayacak sistemler". Bu aday **yalnız** `plugins/` altındaki 2 paylaşılan G15 katmanı + 1 çekirdek sertleştirme + 1 no-late-content düzeltme içerir.

## Değiştirilen dosyalar (4)

- `hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php` (`routed_topic` `sanitize_key`)
- `hmt-zonguldak-egitim-gorsel/hmt-zonguldak-egitim-gorsel.php` (TR+EN, sunucu-tarafı only, `/hmt-test` sabit yol kaldırıldı; **JS içerik/meta rewrite kaldırıldı**; verified image-swap korunur)
- **`hmt-g15-parity/hmt-g15-parity.php`** (YENİ paylaşılan katman; mevcut dosya değiştirmez; eksik kaynak kopyalamaz; korunan sisteme dokunmaz; DB/ağ/sunucu yok; JS yok)
- **`hmt-g15-home-parity/hmt-g15-home-parity.php`** (YENİ **ayrı ana-sayfa grubu**; `?hmt_konu` yok; korunan dokunmaz; JS yok)

## Korunan sistemler — bu pakette yok / değişiklik yok

- **Tatil Planlayıcı** (`holiday_planner`; hmt-holiday-planner; korunan konu; `health` `holiday_planner` özel dalları core'da dokunulmadan).
- **Hastaneler** (`hospital(s)`,`hmt-health-zonguldak`, korunan Sağlık; `HMT_IP_Health_Guide`; `hmt-central-banner` sağlık konuları; `protected` konu dalları).
- **Ana harita + lisansı + tasarımı** (hmt-main-map; dokunulmadı).
- **Hello My Türkiye Asistanı** (hmt-assistan; dokunulmadı).
- **Seyahat Merkezi** (hmt-travel-center; dokunulmadı).
- **Canlı site** (yalnız aday; kurulum scripti staging; noindex korunur; **canlıya uygulanmadı**).
- **Başarılı işletme katalogları + sahiplenme kayıtları** (`hmt-central-banner`,`hmt-isletme-sahiplenme`,`hmt-directorist`,`at_biz_dir`,`zonguldak-73-candidates.json`,`zonguldak-places-pool.json`, `zonguldak-listing-tier`, `zonguldak-candidate-catalog`, `hmt-zonguldak-places-data/places.json`, `hmt-zonguldak-places-data` `hmtplaces42`, ownership meta `_hmt_claim_verified_user_id`,`hmt_claim_page_id`...). **Dokunulmadı; veri okunmadı.**
- **Veritabanındaki mevcut işletme verileri** (`at_biz_dir`,`hmt_central_item`,`hmt_central_item` meta,`hmt-central-banner` options,`_listing_prv_img`,`_listing_img`,`_hmt_claim_*`...). **Değişiklik yok; DB bağlantısı kurulmadı.**
- **Travelpayouts sağlayıcı yapılandırması** (değiştirilmedi; okunmadı; kurulum scripti `travelpayouts` hedefini reddeder).
- **API anahtarları / şifreler / erişim bilgileri / özel yapılandırma** (okunmadı; grep'te değil; script `.env`/anahtar okumaz; `DB_NAME` stub yalnız offline test `hmt_offline_test`, bağlantı yok).
- **Staging noindex** (kaynak hiçbir yerde `noindex` eklemez; `hmt-events` notu "staging must remain noindex"; aday noindex'e dokunmaz; `robots` meta değiştirilmez).
- **Polylang TR/EN eşlemesi** (yalnız okunur; `pll_set_post_language` çağrılmaz adayda; `HMT_IP_Topic_Pages::prepare` kaynakta mevcut, aday değiştirmez).
- **`hmt-central-banner` / `hmt-central-registry` / `hmt-design-center` korunan dalları** (G15 8 rehber için kapsam-dışı; kaynakta değiştirilmedi; adayda yok).
- **73/73 işletme genel regresyon + 12/12 kategori + Sağlık + Restoranlar + Konaklama + Alışveriş + Ulaşım + Ekonomi & OSB + G11–G14 + Alışveriş çift ID + Ulaşım katalog + Tatil Planlayıcı + Hastaneler...** önceki başarılı testler **etkilenmeyen sistemler için tekrarlanmadı**; korunan sistemlere dokunulmadığı **dosya-diff** ile gösterildi.

## Kanıt

- `diff -ruN kaynak HMT-G15-ADAY/plugins` → yalnızca yukarıdaki 4 (`diff/HMT-G15-ADAY.diff`).
- `hashes/kaynak-sha256.txt` (123) == kaynak; `kaynak/` üzerinde `shasum -a 256 -c SHA256SUMS.txt` → **123 OK**; kaynak dosyalara yazılmadı.
- `hashes/changed-*`, `hashes/candidate-sha256.txt`.
- `scripts/hmt-g15-install.sh` korunan hedefi reddeder; `scripts/hmt-g15-rollback.sh`.
- `kaynak/` orijinal kaynaklar değiştirilmez.

## Yeniden kontrol komutu

```sh
cd kaynak && shasum -a 256 -c ../SHA256SUMS.txt      # 123 OK
diff -ruN kaynak HMT-G15-ADAY/plugins || true       # yalnız 4 dosya
```
