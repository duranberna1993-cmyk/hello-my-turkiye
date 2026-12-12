#!/usr/bin/env bash
# Run only inside a private copy of the slug-corrected K77iJFIN package.
# Prepare only. No WordPress changes. The state directory must not exist.
set -euo pipefail
export J=/home/hellomyt/HMT-DUZCE-KONAKLAMA-FINAL-20261212-ROLLBACK
export W=$(dirname "$(pwd -P)")
[[ "$W" == /home/hellomyt/HMT-STAY.* && "$(pwd -P)" == "$W/candidate" && ! -e "$W/state" ]]
sha256sum -c SHA256SUMS.txt
echo 'f7fec89aa9a0c9186a4c9b9c0152a397fd2334a870cb20fadcb645b8f0605409  kur.php' | sha256sum -c -
echo '8f341b8c87335b1e5c208a54617aad3a2179f2c86423fd256dcbce78f8d2cfa5  kur.sh' | sha256sum -c -
python3 - <<'PY'
import os,hashlib
from pathlib import Path
w=Path(os.environ['W'])
m=Path('SHA256SUMS.txt')
t=m.read_text()
for name in ['kur.php','kur.sh']:
 f=Path(name)
 old=hashlib.sha256(f.read_bytes()).hexdigest()
 v=f.read_text()
 assert v.count(os.environ['J'])==1
 f.write_text(v.replace(os.environ['J'],str(w/'state')))
 t=t.replace(old,hashlib.sha256(f.read_bytes()).hexdigest())
m.write_text(t)
PY
python3 - <<'PY'
from pathlib import Path
import hashlib
p=Path('kur.php')
m=Path('SHA256SUMS.txt')
old=hashlib.sha256(p.read_bytes()).hexdigest()
s=p.read_text().splitlines(True)
assert 'wp_delete_post(' in s[41]
s[41]=""" // Directorist may delete shared attachments when listings are removed.
 $keep_media=static function(){return false;};
 add_filter('pre_delete_attachment',$keep_media,PHP_INT_MAX);
 try {
"""+s[41]+""" } finally {remove_filter('pre_delete_attachment',$keep_media,PHP_INT_MAX);}
"""
p.write_text(''.join(s))
m.write_text(m.read_text().replace(old,hashlib.sha256(p.read_bytes()).hexdigest()))
PY
bash -n kur.sh
/opt/cpanel/ea-php83/root/usr/bin/php -l kur.php
sha256sum -c SHA256SUMS.txt
