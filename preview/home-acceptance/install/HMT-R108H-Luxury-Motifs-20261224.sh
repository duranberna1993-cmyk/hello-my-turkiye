#!/usr/bin/env bash
set -eu
umask 077
case "${1:-}" in --check|--apply) MODE="$1";;*) exit 1;;esac
cd "$HOME/public_html"
F=wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-portal.php
P=/opt/cpanel/ea-php83/root/usr/bin/php
[ -f "$F" ] && [ ! -L "$F" ]
OLD=$(sha256sum "$F" | cut -d ' ' -f1)
case "$OLD" in 138a596972be0a46284f34267b87d29c3b0dbe1560f2c02c85226503a3208c6c|ad22a158325f3b6898dc572641b1404c08757f290f7119b1948e6046caac6e17) ;;*) echo "DURDURULDU | BEKLENMEYEN_KAYNAK=$OLD";exit 1;;esac
B=$(mktemp -d "$HOME/HMT-R108H-MOTIF.XXXXXXXX")
export B OLD
cp -p "$F" "$B/original.php"
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_'||$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'))!=='https://hellomyturkiye.com')exit(1);
$s=file_get_contents(getenv('B').'/original.php');
if(getenv('OLD')==='138a596972be0a46284f34267b87d29c3b0dbe1560f2c02c85226503a3208c6c'){
$a=<<<'OLD'
'<small>'.$t('/ yıl','/ year').'</small></p><p>'.$t('Daha kapsamlı işletme profili','A richer business profile')
OLD;
$b=<<<'NEW'
'<small>'.$t('/ yıl','/ year').'</small></p><p class="hmt-membership-monthly">'.$t('Aylık karşılığı yaklaşık','Monthly equivalent approx.').' <strong>'.esc_html(self::format((int)round((int)$offer['plus_minor']/12),$l)).'</strong><span>'.$t('Yıllık tek ödeme.','Billed annually in one payment.').'</span></p><p>'.$t('Daha kapsamlı işletme profili','A richer business profile')
NEW;
$x=<<<'CSSOLD'
.hmt-membership-price small{font-size:1rem;font-weight:400;letter-spacing:0;margin-left:4px}
CSSOLD;
$y=<<<'CSSNEW'
.hmt-membership-price small{font-size:1rem;font-weight:400;letter-spacing:0;margin-left:4px}
.hmt-membership-plus .hmt-membership-monthly{display:block;margin:-5px 0 13px;padding:8px 12px;border:1px solid #b88b4266;border-radius:8px;background:#fff8e6;color:#791e32;font-family:Tienne,Georgia,serif;font-size:.92rem;line-height:1.4}.hmt-membership-monthly strong{font-size:1.05rem}.hmt-membership-monthly span{display:block;color:#795f42;font-size:.73rem;margin-top:3px}
CSSNEW;
if(substr_count($s,$a)!==1||substr_count($s,$x)!==1)exit(1);
$s=str_replace([$a,$x],[$b,$y],$s);
}
if(hash('sha256',$s)!=='ad22a158325f3b6898dc572641b1404c08757f290f7119b1948e6046caac6e17')exit(1);
$anchor='/* R108F: compact title and native image elements, scoped to this portal only. */';
$motif=<<<'CSS'
/* R108H: reciprocal Seljuk-inspired gold/burgundy medallions. */
.hmt-membership-portal .hmt-membership-card>h2:after{content:"";position:absolute;top:18px;right:20px;width:clamp(112px,15vw,190px);max-width:37%;aspect-ratio:1;background:url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20200%20200%22%3E%3Cdefs%3E%3Cg%20id%3D%22p%22%3E%3Cpath%20d%3D%22M100%2031Q112%2048%20100%2065Q88%2048%20100%2031Z%22%2F%3E%3Cpath%20d%3D%22M100%2012L106%2022%20100%2030%2094%2022Z%22%20fill%3D%22%23ddb16b%22%20stroke%3D%22none%22%2F%3E%3C%2Fg%3E%3Cg%20id%3D%22q%22%3E%3Cpath%20d%3D%22M100%2068L112%2088%20100%2096%2088%2088Z%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%2275%22%20r%3D%222%22%20fill%3D%22%23ddb16b%22%2F%3E%3C%2Fg%3E%3C%2Fdefs%3E%3Cg%20fill%3D%22none%22%20stroke%3D%22%23f9d996%22%20stroke-width%3D%221.35%22%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%2291%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%2284%22%20stroke-dasharray%3D%221%205%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%2272%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%2234%22%2F%3E%3Cpath%20d%3D%22M100%208L165%2035%20192%20100%20165%20165%20100%20192%2035%20165%208%20100%2035%2035Z%22%20stroke%3D%22%23ddb16b%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(0%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(22.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(45%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(67.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(90%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(112.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(135%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(157.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(180%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(202.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(225%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(247.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(270%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(292.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(315%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(337.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(0%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(45%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(90%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(135%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(180%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(225%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(270%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(315%20100%20100)%22%2F%3E%3Cpath%20d%3D%22M100%2079L106%2094%20121%20100%20106%20106%20100%20121%2094%20106%2079%20100%2094%2094Z%22%20fill%3D%22%23ddb16b%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%225%22%20fill%3D%22%23f9d996%22%2F%3E%3C%2Fg%3E%3C%2Fsvg%3E") center/contain no-repeat;opacity:.65;z-index:-1;pointer-events:none}
.hmt-membership-portal .hmt-membership-plus>h2:after{background-image:url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20200%20200%22%3E%3Cdefs%3E%3Cg%20id%3D%22p%22%3E%3Cpath%20d%3D%22M100%2031Q112%2048%20100%2065Q88%2048%20100%2031Z%22%2F%3E%3Cpath%20d%3D%22M100%2012L106%2022%20100%2030%2094%2022Z%22%20fill%3D%22%23a34b51%22%20stroke%3D%22none%22%2F%3E%3C%2Fg%3E%3Cg%20id%3D%22q%22%3E%3Cpath%20d%3D%22M100%2068L112%2088%20100%2096%2088%2088Z%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%2275%22%20r%3D%222%22%20fill%3D%22%23a34b51%22%2F%3E%3C%2Fg%3E%3C%2Fdefs%3E%3Cg%20fill%3D%22none%22%20stroke%3D%22%237e2036%22%20stroke-width%3D%221.35%22%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%2291%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%2284%22%20stroke-dasharray%3D%221%205%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%2272%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%2234%22%2F%3E%3Cpath%20d%3D%22M100%208L165%2035%20192%20100%20165%20165%20100%20192%2035%20165%208%20100%2035%2035Z%22%20stroke%3D%22%23a34b51%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(0%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(22.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(45%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(67.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(90%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(112.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(135%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(157.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(180%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(202.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(225%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(247.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(270%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(292.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(315%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(337.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(0%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(45%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(90%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(135%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(180%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(225%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(270%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(315%20100%20100)%22%2F%3E%3Cpath%20d%3D%22M100%2079L106%2094%20121%20100%20106%20106%20100%20121%2094%20106%2079%20100%2094%2094Z%22%20fill%3D%22%23a34b51%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%225%22%20fill%3D%22%237e2036%22%2F%3E%3C%2Fg%3E%3C%2Fsvg%3E");opacity:.49}
.hmt-membership-portal .hmt-membership-plus .hmt-membership-monthly{align-self:flex-start;max-width:67%;box-sizing:border-box;background:#fff8e6d9}
@media(max-width:700px){.hmt-membership-portal .hmt-membership-card>h2:after{width:104px;right:10px;top:12px;max-width:34%;opacity:.43}.hmt-membership-portal .hmt-membership-plus>h2:after{opacity:.37}.hmt-membership-portal .hmt-membership-plus .hmt-membership-monthly{max-width:100%;margin-right:0}}
CSS;
if(substr_count($s,$anchor)!==1)exit(1);
$s=str_replace($anchor,$motif."\n".$anchor,$s);
if(file_put_contents(getenv('B').'/candidate.php',$s)!==strlen($s))exit(1);
echo "R108H_ADAY_OK | ALTIN_BORDO | AYLIK_OTOMATIK\n";
PHP
printf '%s  %s\n' '8606c3d439fb6b7127f3bea07440a20924cedfc9ac527199c113aa5ad1ce48ee' "$B/candidate.php" | sha256sum -c -
"$P" -l "$B/candidate.php"
if [ "$MODE" = --check ];then echo "R108H_CHECK_OK | CANLIYA_YAZILMADI";exit 0;fi
cmp -s "$F" "$B/original.php"
chmod --reference="$F" "$B/candidate.php"
mv -f "$B/candidate.php" "$F"
echo "R108H_OK | YEDEK=$B"
