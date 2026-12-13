# HMT 3.3 — Yönetici önizlemesinde doğru yayın durumu

## Düzeltilen sorun
3.2'de `preview=yes` kartlarında içerik taslak dahi olsa `Yayında` yazıyordu. Bu, editörün onay ve yayım durumunu yanlış yorumlamasına yol açabilirdi.

## Değişiklik
- Önizleme etiketi `editorial_status` değerine göre gerçek durumu Türkçe/İngilizce gösterir.
- `draft` = `Taslak — yayında değil`; `approved` = `Editör onaylı`; `verified` = `Doğrulanmış sağlayıcı`; `published_unverified` = `Yayımlanmış sayfa — doğrulanmadı`.
- Etiket yalnızca `preview=yes` ve yönetici yetkisi ile görüntülenebilir. Genel ziyaretçiye onaysız taslak gösterme kuralı değişmedi.
- Veri dosyaları, WordPress sayfaları, Polylang ve tatil planlayıcı değişmedi.

## Test
`php tests/test-preview-status.php`, `php tests/test-province-approved.php`, `php tests/pools-smoke.php`, `php tests/smoke.php` ve PHP sözdizimi kontrolleri.

**Sınır:** Bunlar yerel simülasyon testleridir; gerçek WordPress/Polylang/Bridge ortamında test yapılmamıştır. Canlıya doğrudan kurmayın.
