#!/usr/bin/env bash
# WordPress bootstrap'indan bagimsiz fiziksel staging kimlik dogrulamasi.
# Kurulum, geri al ve kurtarma yollarinin TAMAMI kaynak aninda bunu kullanir;
# gercek WordPress bootstrap kontrolu (DB baglantisi, blog_public, home/siteurl,
# DOM, siniflar) yalniz staging.php ile, kurulum sonrasi veya geri yükleme
# sonrasi ayrica yapilir.

staging_live_root=/home/hellomyt/public_html

[[ -d "$root" && ! -L "$root" ]]
[[ "$(realpath "$root")" == "$root" ]]
[[ "$root" == /home/hellomyt/public_html/hmt-test ]]
[[ "$root" == "$staging_live_root/"* && "$root" != "$staging_live_root" ]]
[[ "$(realpath -m "$root")" != "$(realpath -m "$staging_live_root")" ]]
[[ -f "$root/wp-load.php" && -f "$root/wp-config.php" && -d "$wp" ]]
grep -Eq "define[[:space:]]*\([[:space:]]*'DB_NAME'[[:space:]]*,[[:space:]]*'hellomyt_hmttest'[[:space:]]*\)" "$root/wp-config.php"
grep -Eq "^[[:space:]]*\\\$table_prefix[[:space:]]*=[[:space:]]*'wpjm_'" "$root/wp-config.php"
