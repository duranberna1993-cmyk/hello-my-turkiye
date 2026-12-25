#!/usr/bin/env bash
set -euo pipefail
umask 077
case "${1:-}" in --check|--apply) MODE="$1";; *) echo 'Kullanim: --check veya --apply'; exit 1;; esac
cd "$HOME/public_html"
P=/opt/cpanel/ea-php83/root/usr/bin/php
F=wp-content/plugins/hmt-zonguldak-ulasim-rehberi/hmt-zonguldak-ulasim-rehberi.php
D=wp-content/plugins/hmt-zonguldak-ulasim-rehberi/data/provinces/duzce.json
[ -x "$P" ] && [ -f "$F" ] && [ ! -L "$F" ] || exit 1
printf '%s  %s\n' '635b69121e18fb4f26f00bfedd5265683b4bbdd73fe24f44bd434c5c7b71078b' "$F" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R135B-TRANSPORT.XXXXXXXX")
export F D B
cp -p "$F" "$B/original.php"
sha256sum "$F" > "$B/source.sha256"
sha256sum "$D" \
 wp-content/plugins/hmt-central-core/modules/integrated-pilot/includes/affiliate-registry.php \
 wp-content/plugins/hmt-central-core/modules/integrated-pilot/includes/motion-city.php \
 wp-content/plugins/hmt-shared-design-shell/includes/home.php \
 wp-content/plugins/hmt-shared-design-shell/includes/cities.php \
 wp-content/plugins/hmt-central-banner/hmt-central-banner.php \
 wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-portal.php > "$B/protected.sha256"
"$P" <<'PHP135B_PRE'
<?php
define('SHORTINIT',true);define('DISABLE_WP_CRON',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(2);
foreach(['home','siteurl'] as $k)if(rtrim((string)$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$k)),'/')!=='https://hellomyturkiye.com')exit(3);
$val=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'hmt_transport_compact_layout_v1'));
if(@unserialize((string)$val,['allowed_classes'=>false])!==['duzce'])exit(4);
echo "R135B_ONKONTROL_OK | DUZCE_PILOT | CANLI\n";
PHP135B_PRE
cat > "$B/methods.txt" <<'HMT135B_METHODS'

    /** R135: common transport layout; activation is a data setting, never city-specific PHP. */
    private static function compact_active($d){
        $s=self::scope();$cfg=get_option('hmt_transport_compact_layout_v1',[]);
        if(!$s||!is_array($cfg)||(!in_array('*',$cfg,true)&&!in_array($s['city'],$cfg,true)))return false;
        $expected=['nasil-gidilir','karayolu','otogar','havalimani','tren','sehirici','ilceler','taksi','kiralama','otopark','plaj','gezilecek','hizmet','liman','plan'];
        return is_array($d['sections']??null)&&array_column($d['sections'],'id')===$expected&&count($d['faqs']??[])===6;
    }
    private static function compact_t($tr,$en){return self::is_en()?$en:$tr;}
    private static function compact_art($i,$style=''){
        $en=self::is_en();$p=self::photo($i);$url=(string)($p[0]??'');$alt=(string)($p[$en?2:1]??'');$note='';
        $stock=[1=>'road',2=>'terminal',4=>'rail',5=>'bus'];
        if($url===''&&isset($stock[$i])){
            $f='assets/compact-transport/'.$stock[$i].'.webp';
            if(is_readable(plugin_dir_path(__FILE__).$f)){
                $url=plugins_url($f,__FILE__);$alt=self::compact_t('Temsilî ulaşım görseli','Illustrative transport image');$note=$alt;
            }
        }
        if($url==='')return '<div class="hmt135-art hmt135-art-empty '.esc_attr($style).'" aria-hidden="true"><span>✦</span></div>';
        return '<div class="hmt135-art '.esc_attr($style).'"><img src="'.esc_url($url).'" alt="'.esc_attr($alt).'" loading="lazy" decoding="async" width="560" height="315">'.($note!==''?'<small class="hmt135-caption">'.esc_html($note).'</small>':'').'</div>';
    }
    private static function compact_photo_for_place($r,$city){
        $ov=get_option('hmt_places_media_overrides',[]);$id=(int)($ov[$city][$r['id']??'']??$r['image_id']??0);
        if($id>0&&is_callable(['HMT_IP_Motion_City','public_image_attachment'])&&HMT_IP_Motion_City::public_image_attachment($id)){
            $u=wp_get_attachment_image_url($id,'medium_large');if($u)return $u;
        }
        $f=(string)($r['image_file']??'');
        if($f!==''&&basename($f)===$f&&preg_match('~^[a-zA-Z0-9_.-]+\.(?:webp|jpg|jpeg|png)$~iD',$f)){
           $path='modules/integrated-pilot/data/places/media/'.$city.'/'.$f;
           if(is_readable(WP_PLUGIN_DIR.'/hmt-central-core/'.$path))return plugins_url($path,WP_PLUGIN_DIR.'/hmt-central-core/hmt-central-core.php');
        }
        return '';
    }
    private static function compact_map($destination,$origin=''){
        $p=['api'=>1,'destination'=>$destination,'travelmode'=>'driving'];
        if($origin!=='')$p['origin']=$origin;
        return 'https://www.google.com/maps/dir/?'.http_build_query($p,'','&',PHP_QUERY_RFC3986);
    }
    private static function compact_partner($id){
        if(!is_callable(['HMT_Affiliate_Registry_125','records']))return $id==='bilet_legacy'?self::AFFILIATE:'';
        $rows=array_column(HMT_Affiliate_Registry_125::records(),null,'id');$r=$rows[$id]??[];
        return in_array($r['status']??'',['ready','legacy'],true)&&in_array(self::is_en()?'en':'tr',$r['languages']??[],true)?(string)($r['url']??''):($id==='bilet_legacy'?self::AFFILIATE:'');
    }
    private static function compact_partner_link($id,$label){
        $url=self::compact_partner($id);
        return $url!==''?'<a class="hmt135-cta" href="'.esc_url($url).'" target="_blank" rel="sponsored nofollow noopener">'.esc_html($label).' ↗</a>':'';
    }
    private static function compact_detail($paras){
        $p=array_values(array_filter((array)$paras,'is_string'));if(!$p)return '';
        $first=array_shift($p);$sent=preg_split('~(?<=[.!?])\s+(?=[\p{Lu}])~u',$first,-1,PREG_SPLIT_NO_EMPTY);
        $h='<div class="hmt135-copy">';
        if(is_array($sent)&&count($sent)>2&&strlen($first)>170){
            $group='';foreach($sent as $sentence){if($group!==''&&strlen($group)>100){$h.='<p>'.esc_html($group).'</p>';$group='';}$group.=($group!==''?' ':'').$sentence;}
            if($group!=='')$h.='<p>'.esc_html($group).'</p>';
        }else $h.='<p>'.esc_html($first).'</p>';
        $h.='</div>';
        if($p){$h.='<details class="hmt135-more"><summary>'.esc_html(self::compact_t('Ayrıntılı bilgi','Read more')).'</summary>';foreach($p as $q)$h.='<p>'.esc_html($q).'</p>';$h.='</details>';}
        return $h;
    }
    private static function compact_card($d,$i,$img=null,$extra='',$title=''){
        $x=$d['sections'][$i];$marked=!in_array($i,[2,3,4],true);
        $motif=[0=>'compass',1=>'route',2=>'compass',3=>'sun',4=>'route',5=>'wave',6=>'compass',7=>'wave',8=>'sun',9=>'route',10=>'wave',11=>'compass',12=>'sun',13=>'wave',14=>'route'][$i];
        $h='<article '.($marked?'data-hmt-transport-section="yes" ':'').'class="hmt135-card" id="hmtz-'.esc_attr($x['id']).'" data-beach-motif="'.esc_attr($motif).'"><div class="hmt135-card-title"><span class="hmt135-seal" aria-hidden="true"></span><div><small class="hmt-beach-kicker">'.esc_html($x['tag']).'</small><h3>'.esc_html($title!==''?$title:$x['title']).'</h3></div></div>';
        if($img!==null)$h.=self::compact_art($img);
        $links=$x['links'];
        if($i===6||$i===11){
            $copy='<details class="hmt135-more"><summary>'.esc_html(self::compact_t('Güzergâh bilgileri','Route information')).'</summary>';
            foreach($x['paras'] as $p)$copy.='<p>'.esc_html($p).'</p>';
            $copy.='</details>';
            if($i===6){$districts=array_map('sanitize_title',(array)(self::scope()['province']['districts']??[]));$links=array_values(array_filter($links,static function($r)use($districts){return !in_array(sanitize_title((string)($r[0]??'')),$districts,true)&&!str_contains((string)($r[0]??''),'2019');}));}
            else $links=[];
        }else $copy=self::compact_detail($x['paras']);
        // The contextual ticket link already appears in this card; avoid a second identical CTA.
        if($i===2)$links=array_values(array_filter($links,static function($r){return ($r[1]??'')!==self::AFFILIATE;}));
        $h.='<div class="hmt135-card-content">'.$extra.$copy.($links?'<div class="hmt135-actions">'.self::links($links).'</div>':'').'</div></article>';
        return $h;
    }
    private static function compact_km($text,$label){
        $pattern='~(?<![\p{L}])'.preg_quote($label,'~').'\s+([0-9]{1,4}(?:[.,][0-9]+)?)\s*km\b~iu';
        return preg_match($pattern,$text,$m)?$m[1].' km':'';
    }
    private static function compact_roads($d){
        $s=self::scope();$city=self::name();$en=self::is_en();$text=implode(' ',(array)$d['sections'][1]['paras']);$rows=[];
        $facts=$d['facts'][1]??[];
        foreach($facts as $key=>$value)if(is_string($key)&&is_string($value)&&preg_match('/^[0-9]{1,4}(?:[.,][0-9]+)?\s*km$/iD',$value))$rows[$key]=$value;
        if(preg_match_all('~(?:^|[:,;]\s*)([\p{Lu}][\p{L}\s\'-]{0,35}?)\s+([0-9]{1,4}(?:[.,][0-9]+)?)\s*km\b~u',$text,$m,PREG_SET_ORDER))foreach($m as $v){$k=trim($v[1]);if($k!==''&&!isset($rows[$k]))$rows[$k]=$v[2].' km';}
        $h='<div class="hmt135-table-wrap"><table class="hmt135-table"><thead><tr><th>'.esc_html(self::compact_t('Kalkış şehri','Departure city')).'</th><th>'.esc_html(self::compact_t('Mesafe','Distance')).'</th><th>'.esc_html(self::compact_t('Güncel rota / süre','Live route / time')).'</th></tr></thead><tbody>';
        if(!$rows){foreach(['İstanbul','Ankara','İzmir'] as $name)$rows[$name]='';}
        foreach(array_slice($rows,0,8,true) as $name=>$km){if(sanitize_title($name)===sanitize_title($city))continue;$h.='<tr><td>'.esc_html($name).'</td><td>'.esc_html($km!==''?$km:'—').'</td><td><a href="'.esc_url(self::compact_map($city.', Türkiye',$name.', Türkiye')).'" target="_blank" rel="noopener noreferrer">'.esc_html(self::compact_t('Rotayı gör','View route')).' ↗</a></td></tr>';}
        return $h.'</tbody></table></div><p class="hmt135-note">'.esc_html(self::compact_t('Mesafeler rehberdeki kaynak bilgileridir; yol ve trafik koşullarına göre süre değişir.','Distances are from the guide’s source information; travel time varies with route and traffic.')).'</p>';
    }
    private static function compact_districts($d){
        $s=self::scope();$city=self::name();$text=implode(' ',(array)$d['sections'][6]['paras']);
        $h='<div class="hmt135-table-wrap"><table class="hmt135-table"><thead><tr><th>'.esc_html(self::compact_t('İlçe','District')).'</th><th>'.esc_html(self::compact_t('Yaklaşık mesafe','Approx. distance')).'</th><th>'.esc_html(self::compact_t('Yol tarifi','Directions')).'</th></tr></thead><tbody>';
        foreach((array)($s['province']['districts']??[]) as $district){
            if(!is_string($district)||$district==='')continue;$km=self::compact_km($text,$district);
            $h.='<tr><td>'.esc_html($district).'</td><td>'.esc_html($district==='Merkez'?self::compact_t('Merkez','Centre'):($km!==''?$km:'—')).'</td><td><a href="'.esc_url(self::compact_map($district.', '.$city.', Türkiye',$city.', Türkiye')).'" target="_blank" rel="noopener noreferrer">'.esc_html(self::compact_t('Yol tarifi','Directions')).' ↗</a></td></tr>';
        }
        return $h.'</tbody></table></div>';
    }
    private static function compact_places($d){
        $s=self::scope();$city=$s['city'];$name=self::name();$h='';$used=[];$byDistrict=[];$other=[];
        if(!function_exists('hmt_places_shared_data'))return '';
        $p=hmt_places_shared_data($city);$records=(array)($p['records']??[]);
        $districts=array_values(array_filter((array)($s['province']['districts']??[]),'is_string'));
        $limit=max(4,min(20,count($districts)));$keywords=[];
        foreach((array)$d['sections'][11]['links'] as $link){$k=sanitize_title((string)($link[0]??''));if(strlen($k)>=4)$keywords[]=$k;}
        foreach($records as $r){
            $id=(string)($r['id']??'');$title=(string)($r['name']??'');if(!$id||!$title)continue;
            
            $district=(string)($r['district']??'');$slug=sanitize_title($district);$key=sanitize_title($title);$score=0;
            foreach($keywords as $k)if(str_contains($key,$k)||str_contains($k,$key)){$score=1;break;}
            $row=['r'=>$r,'id'=>$id,'title'=>$title,'district'=>$district,'score'=>$score];
            if($slug!=='')$byDistrict[$slug][]=$row;
            $other[]=$row;
        }
        $pick=[];$attempts=0;$checked=[];foreach($districts as $district){
            $set=$byDistrict[sanitize_title($district)]??[];
            if(!$set)continue;usort($set,static fn($a,$b)=>$b['score']<=>$a['score']);
            foreach($set as $r){if(isset($checked[$r['id']])||$attempts>=24)continue;$checked[$r['id']]=true;$attempts++;$u=self::compact_photo_for_place($r['r'],$city);if(!$u)continue;$r['url']=$u;$used[$r['id']]=true;$pick[]=$r;break;}
            if(count($pick)>=$limit)break;
        }
        usort($other,static fn($a,$b)=>$b['score']<=>$a['score']);
        foreach($other as $r){if(count($pick)>=$limit)break;if(isset($checked[$r['id']])||$attempts>=24)continue;$checked[$r['id']]=true;$attempts++;$u=self::compact_photo_for_place($r['r'],$city);if(!$u)continue;$r['url']=$u;$used[$r['id']]=true;$pick[]=$r;}
        foreach($pick as $v){$r=$v['r'];$title=$v['title'];$label=self::is_en()?((string)($r['name_en']??$title)):$title;if($label==='')$label=$title;
            $h.='<a class="hmt135-mini-place" href="'.esc_url(self::compact_map($title.', '.$name.', Türkiye',$name.', Türkiye')).'" target="_blank" rel="noopener noreferrer"><img src="'.esc_url($v['url']).'" alt="'.esc_attr($label).'" loading="lazy" decoding="async"><span class="hmt135-mini-copy"><strong>'.esc_html($label).'</strong><small>'.esc_html($v['district']).'</small><small class="hmt135-mini-route">'.esc_html(self::compact_t('Yol tarifi','Directions')).' ↗</small></span></a>';
        }
        return $h!==''?'<div class="hmt135-mini-grid">'.$h.'</div>':'';
    }
    private static function compact_cleanup($html){
        if(strpos($html,'hmt135-layout')===false)return $html;
        // The compact route table and tracked partner strip already provide these two sections.
        foreach([['id="hmtip-district-guide"','hmtmotion__district-guide'],['class="hmt-travel127"','data-hmt-travel127=']] as $tokens){
            $b=self::extract_tag($html,'section',$tokens);
            if(is_string($b)&&$b!==''&&substr_count($html,$b)===1)$html=str_replace($b,'',$html);
        }
        return $html;
    }
    private static function compact_css(){
        return <<<'HMT135CSS'
<style>
.hmt135-layout,.hmt135-intro{--hmt135-bordo:#A3263A;--hmt135-gold:#c39b5d;--hmt135-line:#ead3c9;--hmt135-cream:#fff8f4;color:inherit;font-family:inherit}
.hmt135-layout *,.hmt135-intro *{box-sizing:border-box}
.hmt135-intro .hmt135-nav{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:10px 0 14px}
.hmt135-intro .hmt135-nav-card{display:block;position:relative;min-width:0;text-decoration:none!important;overflow:hidden;background:#fff8f4;border-radius:12px;border:1px solid var(--hmt135-line);color:var(--hmt135-bordo);box-shadow:0 3px 8px #571f1b13}
.hmt135-intro .hmt135-nav-card .hmt135-art{aspect-ratio:2.15;min-height:110px}
.hmt135-intro .hmt135-nav-copy{display:flex;gap:12px;align-items:center;padding:10px 12px;background:linear-gradient(110deg,#fffdf9,#f9e5dd)}
.hmt135-intro .hmt135-nav-copy strong{display:block;line-height:1.16;font-size:clamp(17px,1.8vw,24px);font-family:inherit}
.hmt135-intro .hmt135-nav-copy small{display:block;color:#604548;font-size:12px;line-height:1.4}
.hmt135-intro .hmt135-nav-icon{display:grid;place-items:center;min-width:47px;height:47px;border:2px solid var(--hmt135-gold);border-radius:50%;background:var(--hmt135-bordo);color:white;font-size:23px}
.hmt135-layout .hmt135-rows{display:grid;gap:14px;margin:12px 0}
.hmt135-layout .hmt135-row{display:grid;gap:13px;align-items:stretch}
.hmt135-layout .hmt135-two{grid-template-columns:repeat(2,minmax(0,1fr))}
.hmt135-layout .hmt135-three{grid-template-columns:repeat(3,minmax(0,1fr))}
.hmt135-layout .hmt135-card{min-width:0;background:#fffdfb;border:1px solid var(--hmt135-line);border-radius:12px;overflow:hidden;box-shadow:0 3px 9px #571f1b13;scroll-margin-top:110px}
.hmt135-layout .hmt135-card-title{display:flex;gap:8px;align-items:center;padding:11px 13px;background:linear-gradient(110deg,#fff9f5,#f9e9e2);border-bottom:1px solid var(--hmt135-line);color:var(--hmt135-bordo)}
.hmt135-layout .hmt135-card-title h3{margin:2px 0 0!important;font-family:inherit!important;font-size:clamp(17px,1.8vw,23px)!important;line-height:1.23;color:var(--hmt135-bordo)}
.hmt135-layout .hmt135-seal{width:28px;height:28px;border:1px solid var(--hmt135-gold);color:var(--hmt135-gold);border-radius:9px;flex:none;display:grid;place-items:center}
.hmt135-layout .hmt135-seal:after{content:"✦";font-size:20px}
.hmt135-layout .hmt135-card-content{padding:11px 13px}
.hmt135-layout .hmt135-card-content p{font-family:inherit;margin:8px 0;font-size:clamp(14px,1.2vw,16px);line-height:1.5}
.hmt135-art{position:relative;aspect-ratio:2.05;overflow:hidden;background:#f6e8e1}
.hmt135-art img{width:100%;height:100%;max-width:none;object-fit:cover;display:block;margin:0}
.hmt135-caption{position:absolute;bottom:5px;right:5px;border-radius:4px;background:#fff8f1ed;padding:3px 6px;color:#71343d;font:600 10px/1.3 system-ui,sans-serif}
.hmt135-art-empty{display:grid;place-items:center;min-height:90px;background:radial-gradient(ellipse at center,#fff7ee,#f4e2d8);color:#ae8544;font-size:32px}
.hmt135-layout .hmt135-table-wrap{overflow-x:auto;border:1px solid var(--hmt135-line);border-radius:8px;margin-bottom:8px}
.hmt135-layout .hmt135-table{border:0;margin:0;width:100%;border-spacing:0;background:#fffaf6;font-size:14px;line-height:1.4}
.hmt135-layout .hmt135-table th{background:var(--hmt135-bordo);color:white;font-weight:700;padding:7px 8px;text-align:left}
.hmt135-layout .hmt135-table td{padding:7px 8px;border:0;border-bottom:1px solid var(--hmt135-line);white-space:normal}
.hmt135-layout .hmt135-table tr:nth-child(even){background:#fdf1ea}.hmt135-layout .hmt135-table a{color:var(--hmt135-bordo);font-weight:700;text-decoration:none}
.hmt135-layout .hmt135-note{font-size:12px!important;color:#75575a}
.hmt135-layout .hmt135-more{margin-top:7px;border-top:1px solid var(--hmt135-line);padding-top:5px}
.hmt135-layout .hmt135-more summary{cursor:pointer;color:var(--hmt135-bordo);font-weight:700;font-size:13px}
.hmt135-layout .hmt135-actions{display:flex;flex-wrap:wrap;gap:7px;margin-top:9px}
.hmt135-layout .hmt135-actions a,.hmt135-layout .hmt135-cta{display:inline-flex;align-items:center;justify-content:center;line-height:1.35;text-align:center;font-size:12px;padding:8px 10px;min-height:36px;background:var(--hmt135-bordo);color:#fff!important;text-decoration:none!important;border-radius:7px;border:1px solid var(--hmt135-gold);font-weight:700}
.hmt135-layout .hmt135-quick{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;background:#f8ebe5;border-radius:12px;padding:11px}
.hmt135-layout .hmt135-quick a{display:flex;align-items:center;flex-direction:column;gap:4px;background:#fff9f5;border:1px solid var(--hmt135-line);border-radius:9px;text-align:center;padding:10px;text-decoration:none!important;color:var(--hmt135-bordo);font-weight:700}
.hmt135-layout .hmt135-quick a span{font-size:25px;line-height:1}
.hmt135-layout .hmt135-mini-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:8px 0}
.hmt135-layout .hmt135-mini-place{text-decoration:none!important;display:flex;flex-direction:column;border:1px solid var(--hmt135-line);background:#fff8f4;border-radius:7px;overflow:hidden;color:var(--hmt135-bordo);text-align:center}
.hmt135-layout .hmt135-mini-place img,.hmt135-layout .hmt135-mini-place .hmt135-art-empty{width:100%;aspect-ratio:1.55;object-fit:cover;height:auto;min-height:0}
.hmt135-layout .hmt135-mini-place strong{font-size:clamp(12px,1.25vw,16px);line-height:1.25;padding:5px 5px 2px}
.hmt135-layout .hmt135-mini-place small{font-size:11px;padding:0 4px 7px}
.hmt135-layout .hmt135-partners{background:linear-gradient(120deg,#faeae1,#f4ded7);border-radius:12px;border:1px solid var(--hmt135-line);padding:12px}
.hmt135-layout .hmt135-booking{margin:8px 0}.hmt135-layout .hmt135-booking summary{cursor:pointer;color:var(--hmt135-bordo);font-weight:700;padding:8px}
.hmt135-layout .hmt-beach-heading{margin:15px 0 9px}
.hmt135-layout .hmt-beach-heading h2{font-size:clamp(22px,2.6vw,31px);line-height:1.2}
.hmt135-layout a:focus-visible,.hmt135-intro a:focus-visible,.hmt135-layout summary:focus-visible{outline:2px solid #926331;outline-offset:3px}
@media(max-width:900px){.hmt135-layout .hmt135-three{grid-template-columns:repeat(2,minmax(0,1fr))}.hmt135-intro .hmt135-nav-copy{gap:6px;padding:8px}.hmt135-intro .hmt135-nav-icon{min-width:34px;height:34px;font-size:17px}}
@media(max-width:600px){.hmt135-intro .hmt135-nav,.hmt135-layout .hmt135-two,.hmt135-layout .hmt135-three{grid-template-columns:minmax(0,1fr)}.hmt135-layout .hmt135-quick{grid-template-columns:repeat(2,minmax(0,1fr))}.hmt135-layout .hmt135-mini-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.hmt135-intro .hmt135-nav-card .hmt135-art{aspect-ratio:2.5}.hmt135-layout .hmt135-card-title h3{font-size:19px!important}}

/* R135B: typography, spacing and HMT palette, only on the compact transport view. */
.hmt135-intro .hmt135-nav-copy{padding:13px 16px;gap:13px;align-items:center}
.hmt135-intro .hmt135-nav-copy strong{font-size:clamp(17px,1.65vw,23px);line-height:1.32;letter-spacing:0}
.hmt135-intro .hmt135-nav-copy small{font-size:clamp(12px,1.05vw,15px);line-height:1.55;margin-top:5px;color:#5e4a46}
.hmt135-intro .hmt-beach-lead{font-size:clamp(14px,1.2vw,16px)!important;line-height:1.7!important;margin:15px 0 18px!important;max-width:100%;color:#4e4141}
.hmt135-intro{padding-bottom:0!important;margin-bottom:18px!important}
.hmt135-layout .hmt135-rows{gap:20px}
.hmt135-layout .hmt135-row{gap:16px}
.hmt135-layout .hmt135-card{display:flex;flex-direction:column}
.hmt135-layout .hmt135-card-title{padding:15px 16px;gap:12px;min-height:70px}
.hmt135-layout .hmt135-card-title h3{font-size:clamp(17px,1.55vw,22px)!important;line-height:1.38!important;font-weight:700;overflow-wrap:anywhere}
.hmt135-layout .hmt135-card-title .hmt-beach-kicker{display:block;font-size:11px!important;letter-spacing:.065em;line-height:1.4;margin:0 0 4px;color:#A3263A}
.hmt135-layout .hmt135-card-content{padding:18px 18px 20px;flex:1;min-width:0}
.hmt135-layout .hmt135-card-content p{font-size:clamp(14px,1.12vw,16px)!important;line-height:1.72!important;margin:0 0 12px!important;color:#443833;overflow-wrap:anywhere}
.hmt135-layout .hmt135-copy{margin:14px 0 10px}
.hmt135-layout .hmt135-card-content>.hmt135-copy:first-child{margin-top:0}
.hmt135-layout .hmt135-card-content .hmt-beach-facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 0 12px}
.hmt135-layout .hmt135-card-content .hmt-beach-fact{display:flex;flex-direction:column;gap:4px;min-width:0;padding:10px 11px;border-radius:8px;line-height:1.45;overflow-wrap:anywhere}
.hmt135-layout .hmt135-card-content .hmt-beach-fact strong,.hmt135-layout .hmt135-card-content .hmt-beach-fact span{white-space:normal;line-height:1.5;overflow-wrap:anywhere}
.hmt135-layout .hmt135-actions{margin-top:13px;gap:8px}
.hmt135-layout .hmt135-actions a,.hmt135-layout .hmt135-cta{font-size:13px;padding:9px 12px;min-height:38px;background:#A3263A!important;border-color:#A3263A!important;line-height:1.45}
.hmt135-layout .hmt135-more{margin:12px 0 4px;padding:10px 0;border-top:1px solid #ead3c9}
.hmt135-layout .hmt135-more summary{font-size:14px;line-height:1.55}
.hmt135-layout .hmt135-more[open] summary{margin-bottom:10px}
.hmt135-layout .hmt135-table-wrap{margin:0}
.hmt135-layout .hmt135-table th{background:#A3263A!important;color:white!important;padding:12px}
.hmt135-layout .hmt135-table td{padding:12px;line-height:1.5}
.hmt135-layout .hmt135-table a{color:#A3263A!important}
.hmt135-layout .hmt135-mini-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:0;align-items:stretch}
.hmt135-layout .hmt135-mini-place{display:grid;grid-template-columns:minmax(65px,37%) minmax(0,1fr);text-align:left;align-items:stretch;min-height:96px;border-radius:9px}
.hmt135-layout .hmt135-mini-place img{width:100%;height:100%;min-height:96px;aspect-ratio:auto;object-fit:cover}
.hmt135-layout .hmt135-mini-copy{display:flex;flex-direction:column;justify-content:center;padding:8px 9px;min-width:0;gap:3px}
.hmt135-layout .hmt135-mini-copy strong{font-size:clamp(12px,1.05vw,15px);line-height:1.35;padding:0;color:#A3263A;overflow-wrap:anywhere}
.hmt135-layout .hmt135-mini-copy small{font-size:11px;padding:0;color:#66504b}
.hmt135-layout .hmt135-mini-copy .hmt135-mini-route{color:#A3263A;font-weight:700}
.hmt135-layout .hmtfood__filter-row{display:grid!important;grid-template-columns:minmax(0,1fr)!important;gap:9px!important;align-items:start!important;padding:12px 0!important}
.hmt135-layout .hmtfood__filter-row>strong{font-size:15px!important;color:#A3263A}
.hmt135-layout .hmtfood__pills{display:grid!important;grid-template-columns:repeat(auto-fit,minmax(105px,1fr))!important;gap:8px!important;width:100%}
.hmt135-layout .hmtfood__pills[data-group="district"]{grid-template-columns:repeat(3,minmax(0,1fr))!important}
.hmt135-layout .hmtfood__pills button{font-size:14px!important;line-height:1.45!important;min-height:38px;border-radius:8px!important;padding:8px 6px!important;margin:0!important;white-space:normal!important;overflow-wrap:anywhere;color:#A3263A!important;background:#fff8f4!important;border-color:#ead3c9!important}
.hmt135-layout .hmtfood__pills button.is-active,.hmt135-layout .hmtfood__pills button[aria-pressed="true"]{background:#A3263A!important;border-color:#A3263A!important;color:#fff!important}
.hmt135-layout .hmtfood__section-head h2{font-size:clamp(21px,2vw,29px)!important;color:#A3263A!important}
.hmt135-layout .hmtfood__card-body{padding:14px 15px!important}
.hmt135-layout .hmtfood__card-body h3{font-size:clamp(17px,1.45vw,21px)!important;line-height:1.4!important;color:#A3263A!important}
.hmt135-layout .hmtfood__card-body>*{margin-top:7px!important;margin-bottom:7px!important}
.hmt135-layout .hmt-beach-heading h2{color:#A3263A!important;line-height:1.3!important}
.hmt135-layout .hmt135-nav-icon,.hmt135-intro .hmt135-nav-icon{background:#A3263A!important}
body:has(.hmt135-layout) .hmt-transport-hero .hmtmotion__button{background:#A3263A!important;border-color:#A3263A!important;color:#fff!important}
body:has(.hmt135-layout) .hmt-transport-hero .hmt-beach-kicker{background:#A3263A!important;color:#fff!important}
@media(min-width:1400px){.hmt135-layout .hmtfood__pills[data-group="district"]{grid-template-columns:repeat(9,minmax(0,1fr))!important}}
@media(max-width:1050px){.hmt135-layout .hmt135-mini-grid{grid-template-columns:1fr}.hmt135-layout .hmtfood__pills[data-group="district"]{grid-template-columns:repeat(3,minmax(0,1fr))!important}}
@media(max-width:600px){.hmt135-layout .hmt135-card-content{padding:14px}.hmt135-layout .hmt135-mini-grid{grid-template-columns:1fr}.hmt135-layout .hmtfood__pills[data-group="district"]{grid-template-columns:repeat(3,minmax(0,1fr))!important}.hmt135-layout .hmt135-table td,.hmt135-layout .hmt135-table th{padding:9px 6px;font-size:13px}.hmt135-intro .hmt135-nav-copy{padding:11px}.hmt135-layout .hmt135-card-title{padding:12px;min-height:auto}}

</style>
HMT135CSS;
    }
    private static function compact_intro($d){
        $en=self::is_en();$rows=[[1,'karayolu',self::compact_t('Şehre Nasıl Gidilir?','Getting Here'),self::compact_t('Otogar, karayolu, havayolu ve tren','Coach, road, air and rail'),'🚗'],[5,'sehirici',self::compact_t('Şehir İçi Ulaşım','Local Transport'),self::compact_t('Otobüs, minibüs, taksi ve kart','Bus, minibus, taxi and travel card'),'🚌'],[6,'ilceler',self::compact_t('İlçelere Ulaşım','District Connections'),self::compact_t('Güzergâh ve yol tarifleri','Routes and directions'),'⌖']];
        $h=self::compact_css().'<!-- hmt-transport-beaches-parity-v2 --><div class="hmt-dc-beaches hmt-dc-beaches--intro hmt-transport-parity hmt135-intro" id="hmtz-transport" lang="'.($en?'en':'tr').'"><div class="hmt135-nav">';
        foreach($rows as [$photo,$id,$title,$desc,$icon])$h.='<a class="hmt135-nav-card" href="#hmtz-'.esc_attr($id).'">'.self::compact_art($photo).'<div class="hmt135-nav-copy"><span class="hmt135-nav-icon" aria-hidden="true">'.esc_html($icon).'</span><span><strong>'.esc_html($title).'</strong><small>'.esc_html($desc).'</small></span></div></a>';
        return $h.'</div><p class="hmt-beach-lead">'.esc_html($d['intro']??self::compact_t('Ulaşım seçeneklerini ve güncel bağlantıları burada bulabilirsiniz.','Explore transport options and current service links.')).'</p></div>';
    }
    private static function compact_guide($d,$listing,$filters){
        $en=self::is_en();$city=self::name();$s=self::scope();$coastal=is_callable(['HMT_Registry','catalog'])?in_array($s['city'],(array)(HMT_Registry::catalog()['topic_routing_rules']['coastal_provinces']??[]),true):false;
        $h='<section class="hmtip__topicbody hmtmotion__topicbody hmt-dc-beaches hmt-dc-beaches--guide hmt-transport-parity hmt135-layout" id="hmtip-topic-guide" lang="'.($en?'en':'tr').'" aria-label="'.esc_attr($city.' '.self::compact_t('Ulaşım','Transport')).'"><div class="hmt135-rows">';
        $h.=self::heading(self::compact_t('Başlıca şehirlerden '.$city.'’ye ulaşım','Getting to '.$city.' from other cities'),self::compact_t('KARAYOLU · OTOGAR','ROAD · COACH TERMINAL'),'route');
        $h.='<div class="hmt135-row hmt135-two">'.self::compact_card($d,1,null,self::compact_roads($d),self::compact_t('Karayolu mesafeleri','Road distances')).self::compact_card($d,2,2,self::photo_facts(2).self::compact_partner_link('bilet_legacy',self::compact_t('Otobüs bileti ara','Search bus tickets'))).'</div>';
        $h.=self::compact_card($d,0,null,'',self::compact_t('Yola çıkmadan önce','Before you set out'));
        $h.='<div class="hmt135-row hmt135-three">'.self::compact_card($d,3,3,self::photo_facts(3)).self::compact_card($d,4,4,self::photo_facts(4)).self::compact_card($d,13,$coastal?0:null).'</div>';
        $h.=self::heading(self::compact_t('Şehir İçi Ulaşım Seçenekleri','Getting Around'),self::compact_t('KENT İÇİ · AKTARMALAR','CITY TRANSPORT · TRANSFERS'),'wave');
        $quick=[['sehirici','🚍',self::compact_t('Belediye Otobüsleri','City buses')],['ilceler','🚌',self::compact_t('Dolmuş ve Minibüsler','Minibuses')],['taksi','🚕',self::compact_t('Taksi','Taxis')],['kiralama','🚗',self::compact_t('Araç Kiralama','Car rental')]];
        $h.='<div class="hmt135-quick">';foreach($quick as [$id,$icon,$label])$h.='<a href="#hmtz-'.esc_attr($id).'"><span aria-hidden="true">'.esc_html($icon).'</span>'.esc_html($label).'</a>';$h.='</div>';
        $h.='<div class="hmt135-row hmt135-three">'.self::compact_card($d,5,5,self::photo_facts(5)).self::compact_card($d,7,7,self::compact_partner_link('kiwitaxi_turkiye',self::compact_t('Transfer seçenekleri','Transfer options'))).self::compact_card($d,8,8,self::compact_partner_link('localrent_turkiye',self::compact_t('Araç kiralama seçenekleri','Car rental options'))).'</div>';
        $h.=self::existing_businesses($listing,$filters);
        $h.=self::heading(self::compact_t('İlçelere ve Gezilecek Yerlere Ulaşım','Districts & Places to Visit'),self::compact_t('GÜZERGÂH · GEZİ NOKTALARI','ROUTES · SIGHTS'),'compass');
        $h.='<div class="hmt135-row hmt135-two">'.self::compact_card($d,6,null,self::compact_districts($d),self::compact_t('İlçelere ulaşım','District connections')).self::compact_card($d,11,null,self::compact_places($d),self::compact_t('Gezilecek yerlere ulaşım','Getting to attractions')).'</div>';
        $h.='<div class="hmt135-row hmt135-two">'.self::compact_card($d,9).self::compact_card($d,10).self::compact_card($d,12).self::compact_card($d,14).'</div>';
        $h.='<div class="hmt135-partners">'.self::heading(self::compact_t('Seyahatinizi Planlayın','Plan Your Journey'),self::compact_t('SEYAHAT HİZMETLERİ','TRAVEL SERVICES'),'sun').'<div class="hmt135-quick">';
        $h.='<a href="'.esc_url(home_url($en?'/en/homepage/#hmt-home-travel':'/#hmt-home-travel')).'"><span aria-hidden="true">✈</span>'.esc_html(self::compact_t('Uçak Bileti','Flights')).'<small>Kiwi.com</small></a>';
        foreach([['bilet_legacy','🚌',self::compact_t('Otobüs Bileti','Bus Tickets'),'Bilet.com'],['localrent_turkiye','🚗',self::compact_t('Araç Kiralama','Car Rental'),'Localrent'],['kiwitaxi_turkiye','🚐',self::compact_t('Transfer Hizmeti','Transfers'),'Kiwitaxi']] as [$id,$icon,$label,$brand]){
            $url=self::compact_partner($id);if($url!=='')$h.='<a href="'.esc_url($url).'" rel="sponsored nofollow noopener" target="_blank"><span aria-hidden="true">'.esc_html($icon).'</span>'.esc_html($label).'<small>'.esc_html($brand).'</small></a>';
        }
        $h.='</div><p class="hmt135-note">'.esc_html(self::compact_t('İş ortaklığı bağlantılarından komisyon kazanabiliriz.','We may earn a commission from partner links.')).'</p><details class="hmt135-booking"><summary>'.esc_html(self::compact_t('Otobüs bileti arama formunu aç','Open coach ticket search')).'</summary>'.self::booking_form().'</details></div>';
        $h.='<section class="hmt-beach-safety">'.self::heading(self::compact_t('Yola Çıkmadan Önce','Before You Set Out'),self::compact_t('KISA AMA ÖNEMLİ HATIRLATMALAR','PRACTICAL TIPS'),'wave').'<div class="hmt-beach-safety-grid">';
        foreach((array)($d['tips']??[]) as $n=>$tip)$h.='<p><span>'.($n+1).'</span>'.esc_html($tip).'</p>';
        $h.='</div></section><section class="hmt-beach-faq">'.self::heading($d['faq_title']??self::compact_t('Merak Edilenler','Frequently Asked Questions'),self::compact_t('KISA SORULAR, NET YANITLAR','SHORT QUESTIONS, CLEAR ANSWERS'),'shell');
        foreach((array)$d['faqs'] as $f)$h.='<details><summary>'.esc_html($f[0]).'</summary><p>'.esc_html($f[1]).'</p></details>';
        $h.='</section><div class="hmt-beach-actions hmt-transport-related">';
        $related=$en?['places'=>'Places to Visit','beaches'=>'Coast & Nature','accommodation'=>'Accommodation','restaurants'=>'Restaurants','holiday_planner'=>'Trip Planner']:['places'=>'Gezilecek Yerler','beaches'=>'Deniz & Doğa','accommodation'=>'Konaklama','restaurants'=>'Restoranlar','holiday_planner'=>'Tatil Planlayıcı'];
        foreach($related as $key=>$label)$h.='<a class="hmt-beach-link-btn" href="'.esc_url(add_query_arg('hmt_konu',$key,get_permalink(self::page_id()))).'">'.esc_html($label).' ↗</a>';
        return $h.'</div></div></section>';
    }

HMT135B_METHODS
"$P" <<'PHP135B_BUILD'
<?php
$b=getenv('B');$s=file_get_contents($b.'/original.php');$m=file_get_contents($b.'/methods.txt');
$a='    private static function compact_active($d){';
$z='    private static function intro($d){';
function stop135b($n,$msg){echo "R135B_ADAY_RED | $n | $msg\n";exit($n);}
if(substr_count($s,$a)!==1||substr_count($s,$z)!==1)stop135b(11,'METHOD_ANCHOR');
$start=strpos($s,$a);$end=strpos($s,$z,$start);if($end===false||$end<=$start)stop135b(12,'METHOD_RANGE');
$old=substr($s,$start,$end-$start);
if(strpos($old,'function compact_guide(')===false||strpos($old,'function compact_places(')===false||strpos($old,'function compact_cleanup(')!==false)stop135b(13,'METHOD_CONTENT');
$mstart=strpos($m,$a);if($mstart===false)stop135b(14,'NEW_METHOD_ANCHOR');
$replacement=rtrim(substr($m,$mstart))."\n\n";
$c=substr_replace($s,$replacement,$start,$end-$start);
if(substr_replace($c,$old,$start,strlen($replacement))!==$s)stop135b(15,'METHOD_REVERSE');
$hook='    public static function arrange_banners($html){';
$changed=$hook."\n        ".'if(is_string($html)&&strpos($html,\'hmt135-layout\')!==false)$html=self::compact_cleanup($html);';
if(substr_count($c,$hook)!==1)stop135b(16,'BANNER_HOOK_ANCHOR');
$at=strpos($c,$hook);$candidate=substr_replace($c,$changed,$at,strlen($hook));
if(substr_replace($candidate,$hook,$at,strlen($changed))!==$c)stop135b(17,'BANNER_HOOK_REVERSE');
$c=$candidate;
file_put_contents($b.'/candidate.php',$c);
echo "R135B_ADAY_OK | TEKRAR_KALDIRMA | KART_DENGESI | BORDO_A3263A\n";
PHP135B_BUILD
"$P" -l "$B/candidate.php"
"$P" <<'PHP135B_TEST'
<?php
define('ABSPATH',getcwd().'/');function add_filter(...$a){}function add_action(...$a){}
require getenv('B').'/candidate.php';
$r=new ReflectionMethod('HMT_Transport_Beach_Parity','compact_cleanup');$r->setAccessible(true);
$one='<section id="hmtip-district-guide" class="hmtmotion__district-guide"><section>Nested</section>district duplicate</section>';
$two='<section class="hmt-travel127" data-hmt-travel127="duzce|transport|tr"><div>affiliate duplicate</div></section>';
$basic='<header>Original</header><section class="hmt135-layout"><article>15 sections + businesses</article></section><section id="hmtmotion-more-guides">15 topics</section><footer>Original</footer>';
$fixture=$basic.$one.$two;
if($r->invoke(null,$fixture)!==$basic)exit(21);
if($r->invoke(null,$one.$two)!==$one.$two)exit(22);
if($r->invoke(null,$basic)!==$basic)exit(23);
$m=file_get_contents(getenv('B').'/methods.txt');
foreach(['#A3263A','count($districts)','self::existing_businesses($listing,$filters)','self::compact_partner(','hmt135-mini-copy','hmtfood__pills'] as $needle)if(strpos($m,$needle)===false)exit(24);
echo "R135B_TEST_OK | 3/3 | KAPSAM_SINIRLI | ORIJINAL_BANNER_VE_FOOTER_KORUNDU\n";
PHP135B_TEST
sha256sum -c "$B/protected.sha256"
sha256sum -c "$B/source.sha256"
if [ "$MODE" = --check ]; then echo "R135B_CHECK_OK | CANLIYA_YAZILMADI | YEDEK=$B"; exit 0; fi
[ ! -e "$F.r135b-tmp" ]
installed=0
rollback(){
 status=$?
 if [ "$status" -ne 0 ]; then
  if [ "$installed" -eq 1 ]; then cp -p "$B/original.php" "$F"; fi
  rm -f "$F.r135b-tmp"
  echo "R135B_GERI_DONUS | YEDEK=$B"
 fi
}
trap rollback EXIT
cp -p "$F" "$F.r135b-tmp"
cat "$B/candidate.php" > "$F.r135b-tmp"
sha256sum -c "$B/source.sha256"
installed=1
mv -f "$F.r135b-tmp" "$F"
"$P" -l "$F"
sha256sum -c "$B/protected.sha256"
sha256sum "$F"
trap - EXIT
echo "R135B_OK | DUZCE_TR_EN | TEK_ILCE_ALANI | TEK_AFFILIATE_ALANI | BORDO_A3263A | YEDEK=$B"
