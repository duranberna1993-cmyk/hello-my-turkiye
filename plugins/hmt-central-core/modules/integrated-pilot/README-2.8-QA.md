# HMT 2.8 — Editoryal kalite ve ziyaretçi faydası taraması

- 2.7'deki 42 TR/EN taslak korunur. İçerikler ve yayın onayları değiştirilmez.
- `python3 tools-editorial-quality.py --city zonguldak --output ZONGULDAK-EDITORIAL-TRIAGE.json` salt okunur rapor üretir.
- Rapor: özet uzunluğu (80 karakter), ana metin uzunluğu (600 karakter), kaynak URL biçimi, yayın durumu ve ziyaretçi grubu kelime ipuçları.
- Eşikler yalnızca editör önceliklendirme işaretleridir; doğruluk, güncellik, erişilebilirlik veya içerik kalitesinin kesin ölçüsü değildir.
- Kaynakların içeriği veya canlı erişilebilirliği doğrulanmaz. İnsan editör incelemesi gerekir.
- Taslaklar otomatik onaylanmaz. WordPress, Polylang, Directorist ve mevcut tatil planlayıcı değiştirilmez.
- Testler: `python3 tests/test-editorial-quality.py`; `python3 tests/test-preview.py`; `php tests/pools-smoke.php`; `php tests/smoke.php`.
