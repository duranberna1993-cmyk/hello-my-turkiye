# HMT 2.7 — Zonguldak editör önizlemesi

- 2.6'daki 42 taslak korunmuştur. İçerik ve yayın durumu değiştirilmemiştir.
- `tools-preview.py --city zonguldak --lang tr --output preview.html` ile çevrimdışı HTML önizlemesi oluşturulur.
- `previews/` klasöründe TR/EN örnekleri bulunur. Bunlar **yayın sayfası değildir**.
- Önizleme metni HTML-escape edilir; kaynak bağlantıları ayrıca gösterilir.
- 21 konu ayrı kartlarla, yayın durumlarıyla listelenir.
- Doğrulama: `python3 -m unittest discover -s tests -p 'test-preview.py'` ve PHP testleri.
- Taslaklar yayında görünmez; editör onayı ve canlı WordPress testi gereklidir.
- Sitedeki mevcut il/ilçe sayfaları, Polylang ve 1–30 günlük tatil planlayıcı değiştirilmez.
