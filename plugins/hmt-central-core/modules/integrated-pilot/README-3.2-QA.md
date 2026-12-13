# HMT 3.2 — Şehir kartı / onaylı havuz bağlantısı düzeltmesi

**Tespit edilen gerçek hata:** `includes/pools.php` editör onaylı kayıtları `editorial_status=approved` olarak üretirken şehir kartı (`hmt-integrated-pilot.php`) yalnızca `editorial_status=verified` değerini gösteriyordu. Böylece gelecekte onaylanan havuz içerikleri şehir sayfasında yanlışlıkla "hazırlanıyor" olarak kalacaktı.

**Düzeltme:** Kart görünürlüğü için yalnızca `approved` veya `verified` kabul edilir. `draft`, `published_unverified`, `missing` gizli kalır. Yöneticiye özel `preview=yes` davranışı korunur. Bu düzeltme veri kayıtlarını, mevcut WordPress sayfalarını, Polylang bağlantılarını, ilçe kuralını veya tatil planlayıcıyı değiştirmez.

**Önemli:** Zonguldak'ın 42 kaydı halen taslaktır; bu sürüm bunları otomatik yayımlamaz. WordPress, Bridge ve gerçek kısa kod HTML çıktısı üzerinde canlı/staging testi yapılmamıştır. Bu paket doğrudan canlıya kurulmak için önerilmez.

Test: `php tests/test-province-approved.php`, `php tests/pools-smoke.php`, `php tests/smoke.php`.
