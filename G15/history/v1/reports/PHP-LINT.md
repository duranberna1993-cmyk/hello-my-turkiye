# PHP lint sonuçları

- `php_files`: **98** (kaynak 97 + yeni `hmt-g15-parity` + `hmt-g15-home-parity`... counted; kaynak `hmt-central-core`... + yeni 2; `hmt-zonguldak-*`...). 
- **Gerçek PHP 8.3 parser** `php-wasm PHP 8.3.11 token_get_all(TOKEN_PARSE)` (no execution / no DB): `lint_ok=98, lint_fail=0`. `tests/php-lint-wasm.mjs`. `reports/results/php-lint.json`.
- **Cross-check** `php-parser` (PHP-8.3 grammar): `lint_ok=98, lint_fail=0`. `tests/php-lint.mjs`. `reports/results/php-lint-parser.json`.
- Hedef sunucu **PHP 8.3.37**. Kod `Requires PHP: 7.4` + PHP7.4-safe + kaynak PHP8.3 ok. 
- **Gerçek `php -l` (PHP 8.3.37) NOT-PERFORMED** (ortamda PHP binary yok; sunucu yok). Hata gizlemez. `reports/results/`.
