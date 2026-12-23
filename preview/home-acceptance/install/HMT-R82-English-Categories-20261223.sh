#!/usr/bin/env bash
(
set -eu
umask 077
cd "$HOME/preview.hellomyturkiye.com"
P=/opt/cpanel/ea-php83/root/usr/bin/php
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
$o=static function($k)use($wpdb){return $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$k));};
$h='https://preview.hellomyturkiye.com';if(DB_NAME!=='hellomyt_wp21'||$wpdb->prefix!=='wpqu_'||rtrim((string)$o('home'),'/')!==$h||rtrim((string)$o('siteurl'),'/')!==$h||(string)$o('blog_public')!=='0')exit(1);
echo "PREVIEW OK\n";
PHP
F="$PWD/wp-content/plugins/hmt-central-core/modules/integrated-pilot/includes/zonguldak-listing-tier.php"
D="$PWD/wp-content/plugins/hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php"
printf '%s  %s\n' '6254a59c84330d0f417f6869b1e6c5e09659b66212e430a85d13bd1ef39ee43a' "$F" '18e6dd43415a1c5f0bcaa1aa9e605759f459b0347aad0b0f9def704f2d708fd0' "$D" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R82-EN-CATEGORIES.XXXXXXXX")
export B
cp -p "$F" "$B/tier.original.php";cp -p "$F" "$B/tier.php"
cp -p "$D" "$B/bridge.original.php";cp -p "$D" "$B/bridge.php"
"$P" <<'PHP'
<?php
$b=getenv('B');
function one($s,$a,$b){if(substr_count($s,$a)!==1)throw new RuntimeException('KAYNAK_ESLESMEDI');return str_replace($a,$b,$s);}
function save($f,$s){if(file_put_contents($f,$s)!==strlen($s))exit(1);}
$f=$b.'/tier.php';$s=file_get_contents($f);
$marker='    public static function localized_text($value,$group) {';
$method=<<<'NEW'
    /** Existing bilingual business catalogue: exact normalized labels, scoped by topic. */
    public static function central_category_label($value,$topic='') {
        static $index=null;
        if($index===null){
            $index=[];
            $path=WP_PLUGIN_DIR.'/hmt-central-registry/data/business-form-data.json';
            $data=is_readable($path)?json_decode(file_get_contents($path),true):null;
            foreach((array)($data['groups']??[]) as $group)foreach((array)($group['types']??[]) as $t){
                $key=(string)($t['topic']??'');$tr=trim((string)($t['tr']??''));$en=trim((string)($t['en']??''));
                if($key===''||$tr===''||$en==='')continue;
                foreach([$tr,$en] as $label){
                    $slug=sanitize_title($label);if($slug==='')continue;
                    $index[$key][$slug][$en]=true;$index['*'][$slug][$en]=true;
                }
            }
        }
        $choices=array_keys($index[$topic!==''?$topic:'*'][sanitize_title((string)$value)]??[]);
        return count($choices)===1?(string)$choices[0]:'';
    }

NEW;
$s=one($s,$marker,$method.$marker);
$s=one($s,<<<'OLD'
        $value=(string)$value;
        return isset($labels[$group][$value])?$labels[$group][$value]:$value;
OLD
,<<<'NEW'
        $value=(string)$value;
        if($group==='en-categories'){
            $central=self::central_category_label($value);
            if($central!=='')return $central;
        }
        return isset($labels[$group][$value])?$labels[$group][$value]:$value;
NEW
);
$a=<<<'OLD'
        $localize_catalog=$en && (in_array($topic,array('accommodation','shopping','transport','economy'),true) || ($topic==='restaurants' && $city!=='zonguldak'));
        $shared_health = $city !== 'zonguldak' && class_exists('HMT_IP_Health_Guide')
            && in_array($topic, HMT_IP_Health_Guide::SHARED_TOPICS, true);
        $district_label = ($localize_catalog || ($shared_health && $en))
            ? self::localized_text($district_display, 'en-districts') : $district_display;
        $category_label = $shared_health && is_string($row['category_label'] ?? null)
            ? $row['category_label'] : ($localize_catalog ? self::localized_text($category, 'en-categories') : $category);
OLD;
$c=<<<'NEW'
        $shared_health=class_exists('HMT_IP_Health_Guide')&&in_array($topic,HMT_IP_Health_Guide::SHARED_TOPICS,true);
        $district_label=$en?self::localized_text($district_display,'en-districts'):$district_display;
        $category_label=$category;
        if($en){
            $preferred=$shared_health&&is_string($row['category_label']??null)&&$row['category_label']!==''?$row['category_label']:$category;
            $category_label=self::central_category_label($preferred,$topic)?:self::localized_text($preferred,'en-categories');
            if(class_exists('HMT_Directorist_Topic_Bridge_100')&&method_exists('HMT_Directorist_Topic_Bridge_100','category_label_for_listing'))
                $category_label=HMT_Directorist_Topic_Bridge_100::category_label_for_listing($row,$topic,$category_label);
        }elseif($shared_health&&is_string($row['category_label']??null))$category_label=$row['category_label'];
NEW;
$s=one($s,$a,$c);
$s=one($s,<<<'OLD'
        $claim_base=$localize_catalog?($en?get_permalink(1535):get_permalink(1202)):home_url($en?'/en/contact-us/':'/iletisim/');
OLD
,<<<'NEW'
        $contact=class_exists('HMT_Central_Core')?HMT_Central_Core::page_pair('contact'):[];
        $contact_id=(int)($contact[$lang]??0);
        $claim_base=$contact_id?(string)get_permalink($contact_id):'';
NEW
);
$s=one($s,"\$claim = add_query_arg(array('hmt_basvuru'=>'isletme-sahiplenme','hmt_isletme'=>\$claim_name),\$claim_base);","\$claim = \$claim_base!==''?add_query_arg(array('hmt_basvuru'=>'isletme-sahiplenme','hmt_isletme'=>\$claim_name),\$claim_base):'';");
$s=one($s,"if (\$status['show_claim']) :","if (\$status['show_claim'] && \$claim!=='') :");
save($f,$s);
$f=$b.'/bridge.php';$s=file_get_contents($f);
$marker='    private static function detail_profile($post_id, $language = \'tr\') {';
$method=<<<'NEW'
    /** Localized card/detail label without changing the source category or filters. */
    public static function category_label_for_listing(array $row,$topic,$fallback='') {
        $raw=trim((string)($row['category']??''));
        $tier='HMT_Zonguldak_Listing_Tier_300';
        if(is_callable([$tier,'central_category_label'])){
            $label=$tier::central_category_label($raw,$topic);if($label!=='')return $label;
        }
        $old=self::english_detail_category($raw,'');if($old!=='')return $old;
        if(is_string($fallback)&&$fallback!==''&&$fallback!==$raw)return $fallback;
        $id=(int)($row['listing_id']??$row['directorist_id']??0);
        if($id>0&&isset(self::TOPICS[$topic])&&function_exists('pll_get_term')&&function_exists('pll_get_term_language')){
            $labels=[];
            foreach(self::source_terms_tr($id,'at_biz_dir-category') as $term){
                $cur=$term;$seen=[];$matched=false;
                while($cur&&!is_wp_error($cur)){
                    if((string)$cur->slug===self::TOPICS[$topic]['cat']){$matched=(int)$term->term_id!==(int)$cur->term_id;break;}
                    if(!(int)$cur->parent||isset($seen[$cur->term_id]))break;
                    $seen[$cur->term_id]=true;$cur=get_term((int)$cur->parent,'at_biz_dir-category');
                }
                if(!$matched||pll_get_term_language((int)$term->term_id)!=='tr')continue;
                $enid=(int)pll_get_term((int)$term->term_id,'en');
                if($enid>0&&pll_get_term_language($enid)==='en'&&(int)pll_get_term($enid,'tr')===(int)$term->term_id){
                    $en=get_term($enid,'at_biz_dir-category');
                    if($en&&!is_wp_error($en)&&$en->taxonomy==='at_biz_dir-category'&&trim((string)$en->name)!=='')$labels[trim((string)$en->name)]=true;
                }
            }
            if(count($labels)===1)return (string)array_key_first($labels);
        }
        $t=class_exists('HMT_Registry')?HMT_Registry::topic($topic):null;
        $names=['private_hospitals'=>'Private hospitals','nature_water_routes'=>'Nature & Water Routes','restaurants'=>'Restaurants','accommodation'=>'Accommodation','shopping'=>'Shopping','medical'=>'Medical supplies','pharmacies'=>'Pharmacies','private_clinics'=>'Private clinics','dentistry'=>'Dental care','psychology'=>'Psychology','opticians'=>'Opticians','hearing_aids'=>'Hearing aids','transport'=>'Transport','economy'=>'Economy & Industry','events'=>'Events & Experiences','education'=>'Education','sports'=>'Sports','history'=>'History & Culture','beaches'=>'Sea & Beaches','places'=>'Places to Visit'];
        return (string)($t['en']??$names[$topic]??'Businesses');
    }

NEW;
$s=one($s,$marker,$method.$marker);
$s=one($s,"\$category = self::english_detail_category(\$category, \$topic_label);","\$category = self::category_label_for_listing(\$record,\$topic,\$category);");
save($f,$s);
echo "R82_ADAY_OK\n";
PHP
"$P" -l "$B/tier.php";"$P" -l "$B/bridge.php"
"$P" <<'PHP'
<?php
define('ABSPATH',getcwd().'/');define('WP_PLUGIN_DIR',getcwd().'/wp-content/plugins');
function sanitize_title($v){$v=strtr($v,['Ç'=>'c','ç'=>'c','Ğ'=>'g','ğ'=>'g','İ'=>'i','ı'=>'i','I'=>'i','Ö'=>'o','ö'=>'o','Ş'=>'s','ş'=>'s','Ü'=>'u','ü'=>'u']);return trim(preg_replace('~[^a-z0-9]+~','-',strtolower($v)),'-');}
require getenv('B').'/tier.php';
$d=json_decode(file_get_contents(WP_PLUGIN_DIR.'/hmt-central-registry/data/business-form-data.json'),true,512,JSON_THROW_ON_ERROR);
$n=0;foreach($d['groups'] as $g)foreach($g['types'] as $t){
 if(HMT_Zonguldak_Listing_Tier_300::central_category_label($t['tr'],$t['topic'])!==$t['en']){echo 'ESLESMEDI '.$t['topic'].' '.$t['tr']."\n";exit(1);}
 $n++;
}
if($n!==266||HMT_Zonguldak_Listing_Tier_300::central_category_label('Ev yemekleri','restaurants')!=='Home Style Restaurant')exit(1);
echo "R82_TEST_OK | KATEGORI=$n/266 | EV_YEMEKLERI=Home Style Restaurant\n";
PHP
printf '%s  %s\n' '6254a59c84330d0f417f6869b1e6c5e09659b66212e430a85d13bd1ef39ee43a' "$F" '18e6dd43415a1c5f0bcaa1aa9e605759f459b0347aad0b0f9def704f2d708fd0' "$D" | sha256sum -c -
rollback() { cp -p "$B/tier.original.php" "$F";cp -p "$B/bridge.original.php" "$D"; }
trap rollback EXIT
mv -f "$B/tier.php" "$F";mv -f "$B/bridge.php" "$D"
"$P" -l "$F";"$P" -l "$D";sha256sum "$F" "$D"
trap - EXIT
echo "R82_OK | YEDEK=$B"
)
