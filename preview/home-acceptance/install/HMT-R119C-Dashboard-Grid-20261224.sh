#!/usr/bin/env bash
set -euo pipefail
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) exit 1;; esac
cd "$HOME/public_html";[ "$(pwd -P)" = "$HOME/public_html" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
F=wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-portal.php
printf '%s  %s\n' '01acca9357f61cf51234cddd84558e41944b4767db40478f296512621c1bfd5c' "$F" | sha256sum -c -
[ -f "$F" ] && [ ! -L "$F" ]
B=$(mktemp -d "$HOME/HMT-R119C-DASHBOARD.XXXXXXXX");export B F
cp -p "$F" "$B/original.php";cp -p "$F" "$B/candidate.php"
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
if($wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'))!=='https://hellomyturkiye.com')exit(1);
$f=getenv('B').'/candidate.php';$s=file_get_contents($f);
$a=<<<'OLD'
        foreach($stats as $i=>[$label,$count,$sub,$cls]){
            $out.=$i===0?'<a href="#hmt-dashboard-management" data-hmt-open-management aria-controls="hmt-dashboard-management" class="hmt-dash-stat hmt-dash-stat-link '.esc_attr($cls).'">':'<div class="hmt-dash-stat '.esc_attr($cls).'">';
            $out.='<span>'.esc_html($label).'</span><b>'.esc_html((string)$count).'</b><small>'.esc_html($i===0?$tr('İşletmelerimi yönet →','Manage my businesses →'):$sub).'</small>'.($i===0?'</a>':'</div>');
        }
OLD;
$b=<<<'NEW'
        foreach($stats as $i=>[$label,$count,$sub,$cls]){
            // All four grid children remain block cards, even after wpautop.
            $out.='<div class="hmt-dash-stat '.esc_attr($cls).($i===0?' hmt-dash-stat-link':'').'">';
            if($i===0)$out.='<a href="#hmt-dashboard-management" data-hmt-open-management aria-controls="hmt-dashboard-management" class="hmt-dash-stat-inner">';
            $out.='<span>'.esc_html($label).'</span><b>'.esc_html((string)$count).'</b><small>'.esc_html($i===0?$tr('İşletmelerimi yönet →','Manage my businesses →'):$sub).'</small>';
            if($i===0)$out.='</a>';
            $out.='</div>';
        }
NEW;
if(substr_count($s,$a)!==1)exit(1);$s=str_replace($a,$b,$s);
$a=<<<'OLD'
        $open=false;foreach(['tab','active_tab','dashboard_tab','view'] as $key)
OLD;
$b=<<<'NEW'
        $out.='<style>.hmt-dash-stats>br,.hmt-dash-actions>br,.hmt-dash-stats>p:empty,.hmt-dash-actions>p:empty,.hmt-dash-stats>p:has(>br:only-child),.hmt-dash-actions>p:has(>br:only-child){display:none!important}.hmt-dash-stat-inner{display:block!important;color:inherit!important;text-decoration:none!important;min-height:100%}.hmt-dash-stat-inner:focus-visible{outline:3px solid #a48843;outline-offset:3px}.hmt-dash-stat-link p{margin:0!important}.hmt-dash-stats,.hmt-dash-actions{align-items:stretch;grid-auto-flow:row}.hmt-dash-stats{margin:14px 0!important}.hmt-dash-actions{margin-bottom:14px!important}@media(min-width:1001px){.hmt-dashboard-commerce .hmt-dash-hero{min-height:168px;padding:24px 34px}.hmt-dash-hero .hmt-dash-motif{width:228px;height:228px;top:-24px}.hmt-dash-stat{min-height:94px;padding:15px 18px}.hmt-dashboard-commerce .hmt-dash-action{min-height:119px;padding:15px 17px}.hmt-dash-stats,.hmt-dash-actions{gap:12px}}</style>';
        $open=false;foreach(['tab','active_tab','dashboard_tab','view'] as $key)
NEW;
if(substr_count($s,$a)!==1)exit(1);$s=str_replace($a,$b,$s);
if(file_put_contents($f,$s)!==strlen($s))exit(1);
echo "R119C_ADAY_OK | 4_ESIT_KART | BOSLUK_DUZELTILDI\n";
PHP
"$P" -l "$B/candidate.php"
if [ "$MODE" = --check ];then echo "R119C_CHECK_OK | CANLIYA_YAZILMADI";exit 0;fi
cmp -s "$F" "$B/original.php"
rollback(){ cp -p "$B/original.php" "$B/restore.php" && mv -f "$B/restore.php" "$F";echo "R119C_GERI_ALINDI | YEDEK=$B"; }
trap rollback EXIT
mv -f "$B/candidate.php" "$F";"$P" -l "$F"
trap - EXIT
sha256sum "$F"
echo "R119C_OK | YEDEK=$B"
