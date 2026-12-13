# HMT 2.9 — Zonguldak derinleştirme ve editoryal kontrol

Bu paket 2.8 temelinden türetilmiştir. Zonguldak **Gezilecek Yerler** ve **Deniz & Plajlar** konularındaki TR/EN dört taslak daha ayrıntılı, kaynak temelli rehber metinlerine dönüştürülmüştür. Mevcut 42 kayıt korunur, yayın onayı verilmez.

Özellikle kapanış uyarısı (Kadıoğlu Mozaik Kazı Alanı), ziyaret öncesi güncel bilgi kontrolü, aileler ve erişilebilirlik dikkate alınmıştır. Kaynak URL'leri resmî sayfalara güncellenmiştir. Bu metinler editörün gerçek saha doğrulamasının yerine geçmez.

Çalıştırma: `python3 tools-editorial-quality.py --city zonguldak --output ZONGULDAK-EDITORIAL-TRIAGE.json`; testler `python3 -m unittest discover -s tests -p 'test-*.py'` ve `php tests/pools-smoke.php` / `php tests/smoke.php`.

Canlı WordPress/Polylang/Directorist ortamında test yapılmamıştır. Canlı siteye doğrudan yüklemeyin.
