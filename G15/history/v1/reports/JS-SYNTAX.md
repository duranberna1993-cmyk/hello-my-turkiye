# JavaScript sözdizimi sonuçları

- `node --check` (Node **v22**): kaynak + aday **tüm `.js`**, **0 fail**. `tests/run-all.sh`. `reports/results/js-syntax.json`.
- **Yeni aday JS yok**: `hmt-g15-parity`, `hmt-g15-home-parity` **JS eklemez**; no-late-content. 
- **`hmt-zonguldak-egitim-gorsel`**: kaynak footer-JS içerik/meta rewrite **kaldırıldı** (server-only). 
- **`hmt-events-editorial-only` kaynak JS** (`events-*.js`, DOM injection + `/hmt-test` + `hellomyturkiye.com/hmt-test` + meta rewrite + `insertAdjacentElement`): sözdizimi geçer (`node --check` 0) **ama no-late-content/first-HTML ihlali + missing `events-*-server.html` + TR-only + `/hmt-test`** → `ROOT-CAUSE`,`CONSOLE-ERRORS`,`MISSING-SOURCES`,`TESTS-NOT-PERFORMED`. Bu aday events satellite'i **değiştirmez** (korunan/parity kapsamı dışı runtime; kaynak kanıt raporlanır).
- `hmt-design-center` `beaches-photo-deck.js`,`topic-media.js`, `hmt-central-banner` `banner.js`, `hmt-shared-design-shell` `ornament.js`, `hmt-zonguldak-egitim` `education.js`, `hmt-zonguldak-egitim-editorial` `education.js`, `hmt-zonguldak-places-data` `places-interactions.js`, sports... **interaction-only kaynak**; offline sözdizimi geçer; runtime **NOT-PERFORMED**. 
- **JS yalnızca etkileşim için**; ilk-HTML eksiksiz; no FOUC; no late change. 
