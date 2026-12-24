#!/usr/bin/env bash
set -euo pipefail
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) exit 1;; esac
cd "$HOME/public_html";[ "$(pwd -P)" = "$HOME/public_html" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
F=wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-portal.php
printf '%s  %s\n' 'f7526e2345df8fde18e8c4aa03260b1c5327b307964f8d95fe5286e3395d23ba' "$F" | sha256sum -c -
[ -f "$F" ] && [ ! -L "$F" ]
B=$(mktemp -d "$HOME/HMT-R119B-DASHBOARD.XXXXXXXX");export B F
cp -p "$F" "$B/original.php";cp -p "$F" "$B/candidate.php"
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
if($wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'))!=='https://hellomyturkiye.com')exit(1);
$f=getenv('B').'/candidate.php';$s=file_get_contents($f);
$a=<<<'OLD'
        foreach($stats as [$label,$count,$sub,$cls])$out.='<div class="hmt-dash-stat '.esc_attr($cls).'"><span>'.esc_html($label).'</span><b>'.esc_html((string)$count).'</b><small>'.esc_html($sub).'</small></div>';
OLD;
$b=<<<'NEW'
        foreach($stats as $i=>[$label,$count,$sub,$cls]){
            $out.=$i===0?'<a href="#hmt-dashboard-management" data-hmt-open-management aria-controls="hmt-dashboard-management" class="hmt-dash-stat hmt-dash-stat-link '.esc_attr($cls).'">':'<div class="hmt-dash-stat '.esc_attr($cls).'">';
            $out.='<span>'.esc_html($label).'</span><b>'.esc_html((string)$count).'</b><small>'.esc_html($i===0?$tr('İşletmelerimi yönet →','Manage my businesses →'):$sub).'</small>'.($i===0?'</a>':'</div>');
        }
NEW;
if(substr_count($s,$a)!==1)exit(1);$s=str_replace($a,$b,$s);
$a=<<<'OLD'
        $out.='<h2 class="hmt-dash-workspace-title">'.esc_html($tr('İşletmelerim ve hesabım','My businesses and account')).'</h2></div><div class="hmt-dashboard-native">'.$html.'</div>';
OLD;
$b=<<<'NEW'
        $out.='</div>';
        $out.='<style>.hmt-dashboard-commerce .hmt-dash-stat-link{display:block;text-decoration:none!important;color:inherit!important;cursor:pointer;transition:box-shadow .18s,border-color .18s}.hmt-dashboard-commerce .hmt-dash-stat-link:hover{border-color:#a3263a;box-shadow:0 8px 22px #68203018}.hmt-dashboard-management{box-sizing:border-box;width:min(1430px,calc(100% - 36px));margin:0 auto 28px}.hmt-dashboard-management>summary{list-style:none;display:flex;align-items:center;justify-content:space-between;gap:14px;padding:17px 22px;background:linear-gradient(120deg,#fff8f4,#f0e2d5);border:1px solid #d9bca8;border-radius:11px;color:#842032;font:700 16px Tienne,Georgia,serif;cursor:pointer}.hmt-dashboard-management>summary::-webkit-details-marker{display:none}.hmt-dashboard-management>summary:focus-visible{outline:3px solid #aa8843;outline-offset:3px}.hmt-dashboard-management>summary .hmt-manage-label{display:flex;align-items:center;gap:10px}.hmt-dashboard-management>summary .hmt-manage-label:before{content:"✧";font-size:25px;color:#a48843}.hmt-dashboard-management>summary .hmt-manage-toggle{font-size:12px;white-space:nowrap;color:#7a6249}.hmt-dashboard-management>summary .hmt-manage-toggle:after{content:"  ▾";color:#a3263a}.hmt-dashboard-management[open]>summary .hmt-manage-toggle:after{content:"  ▴"}.hmt-dashboard-management[open]>summary{margin-bottom:12px}.hmt-dashboard-management .hmt-dashboard-native{width:100%;padding:0 0 18px;margin:0}.hmt-dashboard-management:not([open]) .hmt-dashboard-native{display:none}@media(max-width:520px){.hmt-dashboard-management{width:calc(100% - 24px)}.hmt-dashboard-management>summary{padding:12px 15px;font-size:13px}}</style>';
        $open=false;foreach(['tab','active_tab','dashboard_tab','view'] as $key)if(isset($_GET[$key])&&is_string($_GET[$key])&&$_GET[$key]!=='')$open=true;
        $out.='<details id="hmt-dashboard-management" class="hmt-dashboard-management"'.($open?' open':'').'><summary><span class="hmt-manage-label">'.esc_html($tr('İşletmelerimi ve hesabımı yönet','Manage my businesses and account')).'</span><span class="hmt-manage-toggle">'.esc_html($tr('Yönetim ekranı','Management tools')).'</span></summary><div class="hmt-dashboard-native">'.$html.'</div></details>';
        $out.='<script>(function(){const d=document.getElementById("hmt-dashboard-management");if(!d)return;function openPanel(){d.open=true;setTimeout(()=>window.dispatchEvent(new Event("resize")),60);}document.querySelectorAll("[data-hmt-open-management]").forEach(a=>a.addEventListener("click",openPanel));d.addEventListener("toggle",()=>{if(d.open)window.dispatchEvent(new Event("resize"));});if(location.hash&&location.hash!=="#hmt-membership-plans")openPanel();})();</script>';
NEW;
if(substr_count($s,$a)!==1)exit(1);$s=str_replace($a,$b,$s);
if(file_put_contents($f,$s)!==strlen($s))exit(1);
echo "R119B_ADAY_OK | TEK_VITRIN | DIRECTORIST_ACILIR_YONETIM\n";
PHP
"$P" -l "$B/candidate.php"
if [ "$MODE" = --check ];then echo "R119B_CHECK_OK | CANLIYA_YAZILMADI";exit 0;fi
cmp -s "$F" "$B/original.php"
rollback(){ cp -p "$B/original.php" "$B/restore.php" && mv -f "$B/restore.php" "$F";echo "R119B_GERI_ALINDI | YEDEK=$B"; }
trap rollback EXIT
mv -f "$B/candidate.php" "$F";"$P" -l "$F"
trap - EXIT
sha256sum "$F"
echo "R119B_OK | YEDEK=$B"
