#!/usr/bin/env bash
set -eu
umask 077
case "${1:-}" in --check|--apply) MODE="$1";;*) exit 1;;esac
cd "$HOME/public_html"
F=wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-portal.php
OLD=d51f54c211d1dfb89dd6e94b982a3f5d1a092eeddc6824a8761075f77c44a58a
P=/opt/cpanel/ea-php83/root/usr/bin/php
[ -f "$F" ] && [ ! -L "$F" ]
printf '%s  %s\n' "$OLD" "$F" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R108B-PORTAL-STYLE.XXXXXXXX")
export F B
cp -p "$F" "$B/original.php"
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_'||$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'))!=='https://hellomyturkiye.com')exit(1);
$s=file_get_contents(getenv('F'));
if(preg_match_all('~<style>\\.hmt-membership-portal\\{.*?</style>~s',$s,$m)!==1)exit(1);
$old=$m[0][0];
$new=<<<'CSS'
<style>.hmt-membership-portal{--hmmp-b:#a3263a;--hmmp-dark:#772135;--hmmp-bg:#fff8f4;--hmmp-gold:#b88b42;--hmmp-ink:#392a2a;max-width:1150px;margin:36px auto;padding:0 18px;color:var(--hmmp-ink);font-family:Tienne,Georgia,serif}
.hmt-membership-portal .hmt-membership-hero{position:relative;isolation:isolate;overflow:hidden;background:linear-gradient(135deg,#fffaf5,#f9eee4);border:1px solid #dfc7a9;border-radius:20px;padding:58px 36px 46px;text-align:center;margin-bottom:30px;box-shadow:0 8px 24px #55251609}
.hmt-membership-hero:before{content:"";position:absolute;inset:0;z-index:-1;opacity:.14;background-image:url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%2296%22%20height%3D%2296%22%20viewBox%3D%220%200%2096%2096%22%3E%3Cg%20fill%3D%22none%22%20stroke%3D%22%23b88b42%22%20stroke-width%3D%221.3%22%3E%3Cpath%20d%3D%22M48%208%2057%2030%2080%2016%2066%2039%2088%2048%2066%2057%2080%2080%2057%2066%2048%2088%2039%2066%2016%2080%2030%2057%208%2048%2030%2039%2016%2016%2039%2030Z%22%2F%3E%3Cpath%20d%3D%22M48%2026%2070%2048%2048%2070%2026%2048Z%22%2F%3E%3Ccircle%20cx%3D%2248%22%20cy%3D%2248%22%20r%3D%228%22%2F%3E%3Cpath%20d%3D%22M0%200%2012%2012%200%2024M96%200%2084%2012%2096%2024M0%2096%2012%2084%200%2072M96%2096%2084%2084%2096%2072%22%2F%3E%3C%2Fg%3E%3C%2Fsvg%3E");background-size:108px 108px;mask-image:linear-gradient(90deg,#000,transparent 35%,transparent 65%,#000);pointer-events:none}
.hmt-membership-hero:after{content:"";display:block;width:136px;height:10px;margin:24px auto 0;background:linear-gradient(90deg,transparent,#c5a15a 18%,#c5a15a 82%,transparent);clip-path:polygon(0 45%,44% 45%,50% 0,56% 45%,100% 45%,100% 55%,56% 55%,50% 100%,44% 55%,0 55%)}
.hmt-membership-hero span{font-size:.84rem;letter-spacing:.16em;color:var(--hmmp-b);font-weight:700}
.hmt-membership-hero h1{color:var(--hmmp-b);font-size:clamp(1.95rem,4vw,3.15rem);margin:19px 0 14px;line-height:1.18}
.hmt-membership-hero p{max-width:680px;margin:0 auto;line-height:1.75}
.hmt-membership-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:28px;align-items:stretch}
.hmt-membership-card{position:relative;isolation:isolate;overflow:hidden;display:flex;flex-direction:column;border-radius:20px;padding:34px 32px 38px;background:linear-gradient(145deg,#a3263a 0%,#922337 60%,#751e31 100%);color:#fff8f4;border:1px solid #9d5a56;box-shadow:0 14px 34px #49211f25}
.hmt-membership-card:before{content:"";position:absolute;z-index:-1;inset:0;background-image:url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%2296%22%20height%3D%2296%22%20viewBox%3D%220%200%2096%2096%22%3E%3Cg%20fill%3D%22none%22%20stroke%3D%22%23b88b42%22%20stroke-width%3D%221.3%22%3E%3Cpath%20d%3D%22M48%208%2057%2030%2080%2016%2066%2039%2088%2048%2066%2057%2080%2080%2057%2066%2048%2088%2039%2066%2016%2080%2030%2057%208%2048%2030%2039%2016%2016%2039%2030Z%22%2F%3E%3Cpath%20d%3D%22M48%2026%2070%2048%2048%2070%2026%2048Z%22%2F%3E%3Ccircle%20cx%3D%2248%22%20cy%3D%2248%22%20r%3D%228%22%2F%3E%3Cpath%20d%3D%22M0%200%2012%2012%200%2024M96%200%2084%2012%2096%2024M0%2096%2012%2084%200%2072M96%2096%2084%2084%2096%2072%22%2F%3E%3C%2Fg%3E%3C%2Fsvg%3E");background-size:92px;opacity:.26;mask-image:linear-gradient(140deg,transparent 40%,#000 100%);pointer-events:none}
.hmt-membership-card:after{content:"";position:absolute;left:0;right:0;bottom:0;height:5px;background:linear-gradient(90deg,#b88948,#f7dfb0,#bc8b47);pointer-events:none}
.hmt-membership-card>h2{color:#fff8f4;margin:0 0 16px;font-size:1.65rem;letter-spacing:.02em}
.hmt-membership-price{font-size:clamp(2.3rem,4.3vw,3rem);line-height:1.14;font-weight:700;margin:0 0 14px;letter-spacing:-.04em}
.hmt-membership-price small{font-size:1rem;font-weight:400;letter-spacing:0;margin-left:4px}
.hmt-membership-card>p:not(.hmt-membership-price){line-height:1.6}
.hmt-membership-card ul{margin:23px 0 28px;padding:0;list-style:none;border-top:1px solid #ffffff38}
.hmt-membership-card li{position:relative;padding:14px 0 14px 25px;border-bottom:1px solid #ffffff23;margin:0;line-height:1.52}
.hmt-membership-card li:before{content:"";position:absolute;left:3px;top:22px;width:7px;height:7px;background:#e9c88e;transform:rotate(45deg)}
.hmt-membership-card .hmt-membership-button{align-self:flex-start;margin-top:auto;color:#842238!important;background:#fff8f4;border:1px solid #f5dbbb;box-shadow:0 3px 12px #35110f20;font-weight:700}
.hmt-membership-card .hmt-membership-textlink{color:#fff4de;margin-top:16px}
.hmt-membership-plus{border:1px solid #b68a47;background:linear-gradient(142deg,#fff9e9 0%,#f7e4b8 51%,#e9ca82 100%);color:#432e21;box-shadow:0 14px 34px #8f6c2633}
.hmt-membership-plus:before{opacity:.25;mask-image:linear-gradient(140deg,transparent 25%,#000 100%)}
.hmt-membership-plus:after{background:linear-gradient(90deg,#a07838,#fff1bc,#a07838)}
.hmt-membership-plus>h2,.hmt-membership-plus .hmt-membership-price{color:#791e32}
.hmt-membership-plus ul{border-top-color:#99703145}
.hmt-membership-plus li{border-bottom-color:#99703125}
.hmt-membership-plus li:before{background:#8e6129}
.hmt-membership-plus .hmt-membership-button{background:#8c2337;color:#fff!important;border-color:#8c2337}
.hmt-membership-plus .hmt-membership-note{font-size:.95rem;background:#fff8e9ab;border:1px solid #c09d5f66;padding:10px 13px;border-radius:8px;margin:0 0 18px}
.hmt-membership-button{display:inline-block;background:var(--hmmp-b);color:white!important;padding:13px 20px;border:0;border-radius:9px;text-decoration:none!important;cursor:pointer;line-height:1.5;transition:filter .18s ease,transform .18s ease}
.hmt-membership-button:hover{filter:brightness(1.06);transform:translateY(-1px)}
.hmt-membership-textlink{display:block;color:var(--hmmp-b);margin-top:12px;text-decoration:none;font-weight:700}
.hmt-membership-extra{position:relative;overflow:hidden;background:var(--hmmp-bg);border:1px solid #ead7d2;border-left:4px solid #b88b42;border-radius:13px;margin:26px 0;padding:24px 28px;line-height:1.75}
.hmt-membership-extra h2{color:var(--hmmp-b);margin:0 0 12px}
.hmt-membership-owner{display:flex;justify-content:space-between;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid #e5d6d1}
.hmt-membership-portal a:focus-visible,.hmt-membership-portal button:focus-visible{outline:3px solid #392a2a;outline-offset:3px}
.hmt-membership-card a:focus-visible,.hmt-membership-card button:focus-visible{outline-color:#f8d995}.hmt-membership-plus a:focus-visible{outline-color:#741c30}
@media(max-width:700px){.hmt-membership-grid{grid-template-columns:1fr;gap:20px}.hmt-membership-hero{padding:30px 18px!important}.hmt-membership-card{padding:26px 22px 32px}.hmt-membership-extra{padding:20px}.hmt-membership-owner{align-items:flex-start;flex-direction:column}}
@media(prefers-reduced-motion:reduce){.hmt-membership-button{transition:none}.hmt-membership-button:hover{transform:none}}</style>
CSS;
if(str_contains($new,"'")||substr_count($s,$old)!==1)exit(1);
$t=str_replace($old,$new,$s);
if(str_replace($new,$old,$t)!==$s)exit(1);
if(file_put_contents(getenv('B').'/candidate.php',$t)!==strlen($t))exit(1);
echo "R108B_ADAY_OK | SADECE_CSS | BORDO_ALTIN_MOTIF\n";
PHP
"$P" -l "$B/candidate.php"
if [ "$MODE" = --check ];then echo "R108B_CHECK_OK | CANLIYA_YAZILMADI";exit 0;fi
printf '%s  %s\n' "$OLD" "$F" | sha256sum -c -
chmod --reference="$F" "$B/candidate.php"
mv -f "$B/candidate.php" "$F"
"$P" -l "$F" || { cp -p "$B/original.php" "$F";exit 1; }
sha256sum "$F"
echo "R108B_OK | YEDEK=$B"
