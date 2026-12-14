#!/bin/sh
# Fail when a province other than Zonguldak becomes a condition in the shared home path.
set -eu
ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/../.." && pwd)
cd "$ROOT"
FILES="plugins/hmt-zonguldak-home-refine/hmt-zonguldak-home-refine.php
plugins/hmt-zonguldak-home-refine/includes/home-fields.php
plugins/hmt-zonguldak-home-refine/includes/profile-preview.php
plugins/hmt-central-core/hmt-central-core.php
plugins/hmt-central-core/includes/hmt-tr-text.php
plugins/hmt-central-core/includes/hmt-route-policy.php
plugins/hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php
plugins/hmt-central-core/modules/integrated-pilot/includes/class-hmt-zonguldak-guide.php
plugins/hmt-central-registry/includes/class-hmt-guide-navigation.php
plugins/hmt-design-center/includes/page-context.php
plugins/hmt-central-banner/hmt-central-banner.php
plugins/hmt-central-registry/includes/class-hmt-directory.php"
SLUGS="adana adiyaman afyonkarahisar agri aksaray amasya ankara antalya ardahan artvin aydin balikesir bartin batman bayburt bilecik bingol bitlis bolu burdur bursa canakkale cankiri corum denizli diyarbakir duzce edirne elazig erzincan erzurum eskisehir gaziantep giresun gumushane hakkari hatay isparta istanbul izmir kahramanmaras karabuk karaman kars kastamonu kayseri kilis kirikkale kirklareli kirsehir kocaeli konya kutahya malatya manisa mardin mersin mugla nevsehir nigde ordu osmaniye rize sakarya samsun siirt sinop sivas sanliurfa tekirdag tokat trabzon tunceli usak van yalova yozgat"
FAIL=0
for f in $FILES; do
  [ -f "$f" ] || { echo "EKSİK DOSYA $f"; FAIL=1; continue; }
  for s in $SLUGS; do
    if grep -nE "(\$[a-zA-Z_]*(city|province|slug)[a-zA-Z_]*[[:space:]]*(===?|!==?)[[:space:]]*['\"]$s['\"])|(['\"]$s['\"][[:space:]]*(===?|!==?)[[:space:]]*\$[a-zA-Z_]*(city|province|slug))" "$f"; then
      echo "İHLAL: $f içinde '$s' şehir koşulu"
      FAIL=1
    fi
  done
done
if [ "$FAIL" -eq 0 ]; then
  echo "MİMARİ KONTROL GEÇTİ: ortak yolda Zonguldak dışında şehir koşulu yok."
fi
exit "$FAIL"
