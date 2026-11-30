# Birleştirme raporu (kaynak korunur)

- `HMT-G15-EK-KAYNAK.tar.gz` SHA **02d3eb4703ae3069943741025295ebbf8b7982b6157e0c8142d140f9b554bf9a**; **488/488** SHA-256 OK.
- Çıkartıldı **`HMT-G15-EK-KAYNAK-EXTRACTED/`** (ayrı; originals + V1 `HMT-G15-ADAY.zip` + V2 `HMT-G15-ADAY-V2.zip` + `HMT-G15-ADAY-V2/` korunur; sıfırdan başlanmadı; önceki analiz/geçerli test kullanıldı).
- **Birleştirme:** `kaynak/` + extra `wp-content/plugins` → `HMT-G15-ADAY-V3/plugins`.
- **Hash çakışması kontrolü:** `kaynak` ∩ extra = **28 overlap; 0 hash collision.** (Aynı dosya aynı hash.) **STOP-and-report tetiklenmedi.**
- `MISSING.txt` tek eksik klasör: `wp-content/plugins/hmt-zonguldak-egitim-gorsel/assets`. (Plugin `hmt-zonguldak-egitim-gorsel` yalnız `.php` + `content_url('/uploads/2026/11/...')`; `assets/` kullanmaz; zararsız; rapor.)
- `WITHHELD.txt` boş. `MEDIA-NAMES.txt` 778 medya adı (**yalnız ad; gerçek upload görsel dosyaları pakette değil; görsel pixel/kaynak staging'de; can't verify**; `wp-content/uploads` çıktı 0).
- **Korunan sistemler dokunulmaz.** `kaynak/` + extra değiştirilmez. **no secrets.**
