# Home 80 tools

Read-only audit and offline fixtures for the shared province home.

## Offline tests (no WordPress)

Run with the local PHP runtime from the repository root:

```sh
php tools/home80/tests/slots-test.php .
php tools/home80/tests/bulk-test.php .
php tools/home80/tests/legacy-extract-test.php
php tools/home80/tests/merge-test.php
php tools/home80/tests/guide-urls-test.php
php tools/home80/tests/page-context-test.php
php tools/home80/tests/route-policy-test.php
php tools/home80/tests/turkish-suffix-test.php
php tools/home80/tests/footer-test.php
php tools/home80/tests/installer-rollback-test.php .
```

The fixtures load the real plugin functions with minimal WordPress stand-ins.
They never touch a site or a database.

## Staging audit (read-only)

Run only on staging, never on live. With the cPanel PHP 8.3 CLI (no WP-CLI
needed):

```sh
/opt/cpanel/ea-php83/root/usr/bin/php tools/home80/hmt-home80-audit.php \
  /home/hellomyt/public_html/hmt-test/wp-load.php
/opt/cpanel/ea-php83/root/usr/bin/php tools/home80/hmt-home80-audit.php \
  /home/hellomyt/public_html/hmt-test bursa tr
```

Or with WP-CLI:

```sh
wp eval-file tools/home80/hmt-home80-audit.php
wp eval-file tools/home80/hmt-home80-audit.php bursa tr
```

The tool refuses to run unless the site is noindex, on a staging host/path and
(on the known server) the `hellomyt_hmttest` database. It prints one TSV row
per province/language: root ID, central fields, legacy cover/story/photo/
district counts, merged visitor story and photo counts, district/route/FAQ/
video counts, the 15-card plan (physical / dynamic / pending) and the local
Directorist assignment counts (published, draft, pending, private, foreign)
with a reason. It writes no post, option, term or file.
