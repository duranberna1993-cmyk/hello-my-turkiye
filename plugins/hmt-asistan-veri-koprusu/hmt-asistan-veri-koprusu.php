<?php
/**
 * Plugin Name: HMT Asistan Veri Köprüsü
 * Description: Salt okunur, anahtar korumalı Zonguldak/Bartın pilotu.
 * Version: 0.1.8
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/ranking.php';
require_once __DIR__.'/affiliates.php';
final class HMT_Assistant_Bridge_015 {
    const OPTION = 'hmt_assistant_bridge_010_key_hash';
    public static function staging(): bool {
        return class_exists('HMT_Central_Core')
            && method_exists('HMT_Central_Core', 'staging_base_path')
            && HMT_Central_Core::staging_base_path() !== null;
    }
    public static function error($code, $status) { return new WP_Error($code, $code, array('status'=>$status)); }
    public static function admin_menu() {
        if (self::staging()) add_management_page('HMT Asistan Veri Köprüsü','HMT Asistan Veri Köprüsü','manage_options','hmt-assistant-bridge',array(__CLASS__,'admin'));
    }
    public static function admin() {
        if (!self::staging() || !current_user_can('manage_options')) wp_die('Yetkisiz');
        echo '<div class="wrap"><h1>HMT Asistan Veri Köprüsü 0.1.5</h1>';
        if (isset($_POST['hmt_bridge_save'])) {
            check_admin_referer('hmt_bridge_save');
            $key = isset($_POST['hmt_bridge_key']) && is_string($_POST['hmt_bridge_key']) ? wp_unslash($_POST['hmt_bridge_key']) : '';
            if (preg_match('/\A[a-f0-9]{64}\z/D',$key)) {
                update_option(self::OPTION,hash('sha256',$key),false);
                echo '<p>Anahtar kaydedildi.</p>';
            } else echo '<p>64 küçük harfli onaltılık karakter gereklidir.</p>';
        }
        echo '<p>Yalnız /hmt-test · Zonguldak ve Bartın · GET · Tatil Planlayıcı hariç.</p><p>Durum: '.(get_option(self::OPTION,'') ? 'Anahtar tanımlı' : 'Kilitli').'</p><form method="post">';
        wp_nonce_field('hmt_bridge_save');
        echo '<label for="hmt_bridge_key">Yeni ayrı veri köprüsü anahtarı</label> <input type="password" id="hmt_bridge_key" name="hmt_bridge_key" autocomplete="new-password" required minlength="64" maxlength="64"> <button class="button button-primary" name="hmt_bridge_save" value="1">Kaydet</button></form>';
        self::diagnostics();
        self::provider_diagnostics();
        echo '</div>';
    }
    private static function diagnostics() {
        if (!self::staging() || !current_user_can('manage_options')) return;
        echo '<h2>Salt okunur kaynak teşhisi</h2><p>Bu tablo yalnızca yönetici ekranında görünür. Kayıtlar değiştirilmez.</p>';
        $fns = array(array('HMT_Registry','province'),array('HMT_Registry','topic'),array('HMT_Registry','verified_page_id'),array('HMT_Registry_Topic_View','stored_records'),array('HMT_Registry_Topic_View','directory_categories'),array('HMT_Registry_Directory','query_args'));
        foreach ($fns as $fn) {
            if (!is_callable($fn)) { echo '<p>Eksik: '.esc_html(implode('::',$fn)).'</p>'; return; }
        }
        $report = array();
        foreach (array('zonguldak','bartin') as $city) {
            $map = HMT_Registry_Topic_View::directory_categories($city);
            $map = is_array($map) ? $map : array();
            $report[] = $city.' kategori haritası anahtarları: '.(count($map) ? implode(', ', array_map('strval',array_keys($map))) : 'yok');
            foreach (array('places','restaurants','history','economy','economy_osb') as $topic) {
                if (!HMT_Registry::topic($topic)) { $report[] = $city.' / '.$topic.' | konu anahtarı kayıtlı değil'; continue; }
                try { $args = HMT_Registry_Directory::query_args($city,$topic,$map); }
                catch (Throwable $e) { $args = null; }
                $tax = array();
                foreach ((array)($args['tax_query'] ?? array()) as $clause) {
                    if (is_array($clause) && isset($clause['taxonomy'])) $tax[] = $clause['taxonomy'].':'.count((array)($clause['terms'] ?? array()));
                }
                foreach (array('tr','en') as $lang) {
                    $raw = get_option('hmt_registry_content_'.$city.'_'.$topic.'_'.$lang, null);
                    $raw_count = is_array($raw) ? (string)count($raw) : ($raw === null ? 'seçenek yok' : 'dizi değil');
                    try { $stored = HMT_Registry_Topic_View::stored_records($city,$topic,$lang); $verified = is_array($stored) ? (string)count($stored) : 'beklenmeyen tip'; }
                    catch (Throwable $e) { $verified = 'okuma hatası'; }
                    $pid = HMT_Registry::verified_page_id($city,$lang);
                    $report[] = $city.' / '.$topic.' / '.$lang.' | ham: '.$raw_count.' | doğrulanmış: '.$verified.' | sayfa: '.(int)$pid.' | sorgu: '.(is_array($args) ? 'var' : 'yok').' | taksonomi: '.($tax ? implode(', ', $tax) : '-');
                }
            }
        }
        echo '<textarea readonly rows="24" style="width:100%;font-family:monospace" aria-label="Teşhis raporu">'.esc_textarea(implode("\n",$report)).'</textarea>';
    }
    /** Read-only probe of existing content providers. No synthetic records. */
    private static function provider($city,$topic,$lang): array {
        $empty = array('status'=>'missing','records'=>array());
        if (!has_filter('hmt_bridge_content')) return array('status'=>'no_provider','records'=>array());
        try { $v = apply_filters('hmt_bridge_content',null,$city,$topic,$lang); }
        catch (Throwable $e) { return array('status'=>'provider_error','records'=>array()); }
        if (!is_array($v)) return $empty;
        foreach (array('city'=>$city,'topic'=>$topic,'lang'=>$lang) as $k=>$expected) {
            if (!isset($v[$k])) return array('status'=>'scope_missing','records'=>array(),'schema'=>self::provider_schema($v));
            if ($v[$k] !== $expected) return array('status'=>'scope_mismatch','records'=>array(),'schema'=>self::provider_schema($v));
        }
        if (!in_array($v['editorial_status'] ?? '',array('verified','approved'),true)) return array('status'=>'not_approved','records'=>array());
        $sources=array();
        foreach ((array)($v['sources'] ?? array()) as $source) {
            if (!is_string($source)) continue;
            $p=wp_parse_url($source);
            if (in_array($p['scheme'] ?? '',array('https','http'),true) && !empty($p['host']) && !isset($p['user']) && !isset($p['pass'])) $sources[]=$source;
        }
        if (!$sources) return array('status'=>'source_missing','records'=>array());
        $records=array();
        $add=static function($title,$description) use (&$records) {
            if (count($records)>=20 || !is_string($title) || !is_string($description)) return;
            $title=self::txt(strip_shortcodes($title),200);
            $description=self::txt(strip_shortcodes($description),1200);
            if ($title!=='' && $description!=='') $records[]=array('title'=>$title,'description'=>$description,'origin'=>'approved_provider');
        };
        $title=$v['title'] ?? $v['summary'] ?? '';
        $add($title,$v['content'] ?? '');
        foreach (array_slice((array)($v['sections'] ?? array()),0,20) as $section) {
            if (!is_array($section)) continue;
            $paragraphs=array_filter((array)($section['paragraphs'] ?? array()),'is_string');
            $add($section['heading'] ?? '',implode("\n",$paragraphs));
        }
        return array('status'=>$records?'candidate':'no_readable_content','records'=>$records);
    }
    /** Isolated, audited Core 5.3.5 pool reader. No arbitrary hook callbacks. */
    private static function pool($city,$topic,$lang): array {
        $empty=static function($status){return array('status'=>$status,'records'=>array());};
        if (!self::staging() || !in_array($city,array('zonguldak','bartin'),true) || !in_array($lang,array('tr','en'),true) || !in_array($topic,array('places','events','restaurants','accommodation','beaches','transport','history','shopping','education','medical','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids','economy','municipality','sports','about'),true)) return $empty('pool_out_of_scope');
        if (!defined('HMT_CENTRAL_CORE_VERSION') || HMT_CENTRAL_CORE_VERSION!=='5.3.5' || !defined('HMT_CENTRAL_CORE_DIR') || !is_callable(array('HMT_IP_Pools_100','provide')) || !is_callable(array('HMT_IP_Pools_100','manifest'))) return $empty('pool_version_unverified');
        try {
            $path=realpath(HMT_CENTRAL_CORE_DIR.'/modules/integrated-pilot/includes/pools.php');
            if (!$path || !is_readable($path) || !hash_equals('b4a2d190de9260d593e3e5a55c2ae6e76beec2ffa335bba6d0d0ca5e40fdaf43',(string)hash_file('sha256',$path))) return $empty('pool_code_unverified');
            foreach (array('provide','manifest') as $method) {
                $ref=new ReflectionMethod('HMT_IP_Pools_100',$method);
                if (realpath((string)$ref->getFileName())!==$path) return $empty('pool_code_unverified');
            }
            $manifest=HMT_IP_Pools_100::manifest();
            if (!is_array($manifest) || !isset($manifest['routes'][$city]) || !in_array($topic,(array)($manifest['topics']??array()),true)) return $empty('pool_scope_missing');
            $part=(int)($manifest['topic_routes'][$topic][$city]??$manifest['routes'][$city]);
            $max=(int)($manifest['topic_parts'][$topic]??5);
            if ($max<1 || $max>32 || $part<1 || $part>$max) return $empty('pool_route_invalid');
            // The audited method indexes the shard by exact city and language, and accepts approved records only.
            $v=HMT_IP_Pools_100::provide(null,$city,$topic,$lang);
        } catch (Throwable $e) { return $empty('pool_error'); }
        if (!is_array($v)) return $empty('pool_missing');
        if (($v['pool_topic']??null)!==$topic || ($v['pool_part']??null)!==$part) return $empty('pool_scope_mismatch');
        foreach (array('city'=>$city,'province'=>$city,'topic'=>$topic,'lang'=>$lang,'language'=>$lang) as $k=>$expected) {
            if (array_key_exists($k,$v) && $v[$k]!==$expected) return $empty('pool_scope_mismatch');
        }
        if (($v['editorial_status']??'')!=='approved' || ($v['status']??'')!=='verified' || !is_array($v['sources']??null) || !$v['sources']) return $empty('pool_not_approved');
        foreach ($v['sources'] as $source) {
            if (!is_string($source) || !filter_var($source,FILTER_VALIDATE_URL)) return $empty('pool_source_invalid');
            $url=wp_parse_url($source);
            if (($url['scheme']??'')!=='https' || empty($url['host']) || isset($url['user']) || isset($url['pass'])) return $empty('pool_source_invalid');
        }
        $records=array();
        $add=static function($title,$description) use (&$records) {
            if (count($records)>=20 || !is_string($title) || !is_string($description)) return;
            $title=self::txt(strip_shortcodes($title),200);
            $description=self::txt(strip_shortcodes($description),1200);
            if ($title!=='' && $description!=='') $records[]=array('title'=>$title,'description'=>$description,'origin'=>'approved_core_pool');
        };
        $add($v['title']??'', $v['content']??'');
        foreach (array_slice((array)($v['sections']??array()),0,19) as $section) {
            if (!is_array($section)) continue;
            $add($section['heading']??'',implode("\n",array_filter((array)($section['paragraphs']??array()),'is_string')));
        }
        return array('status'=>$records?'pool_approved':'pool_no_readable_content','records'=>$records);
    }
    private static function provider_schema(array $v): string {
        $parts=array();
        foreach (array('city','province','topic','lang','language') as $k) {
            if (!array_key_exists($k,$v)) $parts[]=$k.':missing';
            elseif (is_string($v[$k]) && preg_match('/\A[a-z0-9_-]{1,60}\z/D',$v[$k])) $parts[]=$k.':'.$v[$k];
            else $parts[]=$k.':unexpected';
        }
        $state=$v['editorial_status'] ?? '';
        $parts[]='editorial:'.(in_array($state,array('approved','verified','draft','published_unverified'),true)?$state:'other_or_missing');
        $parts[]='sources:'.(is_array($v['sources'] ?? null)?count($v['sources']):0);
        $parts[]='sections:'.(is_array($v['sections'] ?? null)?count($v['sections']):0);
        $parts[]='content:'.(is_string($v['content'] ?? null)?strlen($v['content']):0);
        $parts[]='fields:'.implode(',',array_slice(array_filter(array_keys($v),static function($k){return is_string($k)&&preg_match('/\A[a-zA-Z0-9_-]{1,40}\z/D',$k);}),0,30));
        return implode(' | ',$parts);
    }
    private static function provider_diagnostics() {
        if (!self::staging() || !current_user_can('manage_options')) return;
        echo '<h2>Sağlayıcı zinciri ve işletme taksonomisi</h2><p>Yalnız yönetici teşhisi. Genel sağlayıcı zinciri yalnız teşhis; denetlenmiş Core havuzu ayrı doğrulanır. İşletmeler: 12 doğrulanacak pilot kategori; yalnız ad ve ID.</p>';
        $lines=array();
        global $wp_filter;
        $hook=$wp_filter['hmt_bridge_content'] ?? null;
        foreach ((array)($hook->callbacks ?? array()) as $priority=>$callbacks) {
            foreach ((array)$callbacks as $row) {
                $f=$row['function'] ?? null;
                if (is_array($f)) $label=(is_object($f[0])?get_class($f[0]):(string)$f[0]).'::'.$f[1];
                elseif (is_string($f)) $label=$f;
                elseif ($f instanceof Closure) {
                    $ref=new ReflectionFunction($f); $label=basename((string)$ref->getFileName()).':'.$ref->getStartLine().' (closure)';
                } else $label='callable';
                $lines[]='provider '.$priority.' | '.$label;
            }
        }
        if (!$lines) $lines[]='provider yok';
        foreach (array('zonguldak','bartin') as $city) {
            foreach (array('places','restaurants','history','economy') as $topic) {
                foreach (array('tr','en') as $lang) {
                    if (!is_callable(array('HMT_Registry','verified_page_id')) || !HMT_Registry::verified_page_id($city,$lang)) { $lines[]="$city / $topic / $lang | page_missing"; continue; }
                    $v=self::provider($city,$topic,$lang);
                    $titles=array_column(array_slice($v['records'],0,3),'title');
                    $lines[]="$city / $topic / $lang | ".$v['status'].' | aday: '.count($v['records']).' | '.implode(' ; ',$titles).(isset($v['schema'])?' | '.$v['schema']:'');
                }
            }
        }
        foreach (array('zonguldak','bartin') as $city) foreach (array('places','events','restaurants','accommodation','beaches','transport','history','shopping','education','medical','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids','economy','municipality','sports','about') as $topic) foreach (array('tr','en') as $lang) {
            $v=is_callable(array('HMT_Registry','topic')) && is_callable(array('HMT_Registry','verified_page_id')) && HMT_Registry::topic($topic) && HMT_Registry::verified_page_id($city,$lang) ? self::pool($city,$topic,$lang) : array('status'=>'registry_scope_missing','records'=>array());
            $lines[]='core pool / '.$city.' / '.$topic.' / '.$lang.' | '.$v['status'].' | '.count($v['records']);
        }
        foreach (get_object_taxonomies('at_biz_dir','objects') as $name=>$tax) {
            $lines[]='taxonomy: '.$name.' | '.($tax->hierarchical?'hierarchical':'flat');
            if (!in_array($name,array('at_biz_dir-category','at_biz_dir-location'),true)) continue;
            $args=array('taxonomy'=>$name,'hide_empty'=>false,'number'=>100,'orderby'=>'term_id','order'=>'ASC');
            if ($name==='at_biz_dir-location') $args['slug']=array('zonguldak','bartin');
            $terms=get_terms($args);
            if (is_wp_error($terms)) { $lines[]='term_error'; continue; }
            foreach ($terms as $term) $lines[]='term '.$term->term_id.' | '.$term->slug.' | parent '.$term->parent.' | count '.$term->count;
            if (count($terms)===100) $lines[]='term_list_limit: 100';
        }
        foreach (array('zonguldak','bartin') as $city) foreach (array_keys(self::pilot_categories()) as $topic) foreach (array('tr','en') as $lang) {
            $v=self::pilot_directory($city,$topic,$lang);
            $lines[]='directory pilot / '.$city.' / '.$topic.' / '.$lang.' | '.$v['status'].' | '.count($v['listings']);
        }
        echo '<textarea readonly rows="28" style="width:100%;font-family:monospace" aria-label="Sağlayıcı teşhisi">'.esc_textarea(implode("\n",$lines)).'</textarea>';
    }
    public static function routes() {
        if (!self::staging()) return;
        register_rest_route('hmt-assistant/v1','/context',array('methods'=>'GET','permission_callback'=>array(__CLASS__,'permit'),'callback'=>array(__CLASS__,'context')));
    }
    public static function permit($req) {
        if (!self::staging()) return self::error('not_found',404);
        $hash = get_option(self::OPTION,''); $key = $req->get_header('X-HMT-Bridge-Key');
        if (!is_string($hash) || !preg_match('/\A[a-f0-9]{64}\z/D',$hash) || !is_string($key) || !preg_match('/\A[a-f0-9]{64}\z/D',$key) || !hash_equals($hash,hash('sha256',$key))) return self::error('unauthorized',401);
        return true;
    }
    private static function txt($v,$max) {
        $s = trim(wp_strip_all_tags(html_entity_decode((string)$v,ENT_QUOTES|ENT_HTML5,'UTF-8'),true));
        if (function_exists('mb_substr')) return mb_substr($s,0,$max,'UTF-8');
        return wp_check_invalid_utf8(substr($s,0,$max),true);
    }
    private static function safe_url($url) {
        if (!is_string($url)) return null;
        if (!self::staging()) return null;
        $base = wp_parse_url(HMT_Central_Core::staging_base_url());
        $p = wp_parse_url($url);
        return ($p['scheme'] ?? '') === 'https' && ($p['host'] ?? '') === ($base['host'] ?? null) && strpos($p['path'] ?? '', ($base['path'] ?? '').'/') === 0 && !isset($p['user']) && !isset($p['pass']) && !isset($p['port']) ? $url : null;
    }
    private static function pilot_categories(): array {
        return array(
            'restaurants'=>array(301353,'restoranlar',301336),
            'economy'=>array(301349,'ekonomi-ve-osb',301322),
            'accommodation'=>array(301364,'konaklama',301336),
            'shopping'=>array(301333,'alisveris',301322),
            'transport'=>array(301394,'ulasim',301336),
            'medical'=>array(301400,'medikal',301386),
            'pharmacies'=>array(301414,'eczaneler',301386),
            'private_clinics'=>array(301428,'ozel-klinikler',301386),
            'dentistry'=>array(301444,'dis-sagligi',301386),
            'psychology'=>array(301453,'psikoloji',301386),
            'opticians'=>array(301462,'optikler',301386),
            'hearing_aids'=>array(301473,'isitme-cihazlari',301386),
        );
    }
    private static function pilot_directory($city,$topic,$lang,$ranked=false,$district=''): array {
        $empty=static function($status){return array('status'=>$status,'listings'=>array());};
        $cities=array('zonguldak'=>301728,'bartin'=>301757);
        $cats=self::pilot_categories();
        if (!self::staging() || (!$ranked && !isset($cities[$city])) || !isset($cats[$topic]) || !in_array($lang,array('tr','en'),true)) return $empty('no_verified_mapping');
        $lt='at_biz_dir-location'; $ct='at_biz_dir-category'; $pt='at_biz_dir';
        if (!post_type_exists($pt) || !taxonomy_exists($lt) || !taxonomy_exists($ct)) return $empty('directory_unavailable');
        $root_id=$cities[$city]??0;
        if (!$root_id && $ranked) {
            $matched=get_term_by('slug',$city,$lt);
            if ($matched && !is_wp_error($matched) && (int)$matched->parent===0) $root_id=(int)$matched->term_id;
        }
        if (!$root_id) return $empty('no_verified_mapping');
        list($cat_id,$slug,$parent)=$cats[$topic];
        $root=get_term($root_id,$lt); $cat=get_term($cat_id,$ct);
        if (!$root || is_wp_error($root) || $root->taxonomy!==$lt || $root->slug!==$city || (int)$root->parent!==0 || !$cat || is_wp_error($cat) || $cat->taxonomy!==$ct || $cat->slug!==$slug || (int)$cat->parent!==$parent) return $empty('pilot_mapping_mismatch');
        foreach (array($lt=>$root_id,$ct=>$cat_id) as $tax=>$id) {
            if (function_exists('pll_is_translated_taxonomy') && pll_is_translated_taxonomy($tax) && (!function_exists('pll_get_term_language') || pll_get_term_language($id,'slug')!==$lang)) return $empty('pilot_language_mapping_missing');
        }
        $translated=function_exists('pll_is_translated_post_type') && pll_is_translated_post_type($pt);
        if ($translated && !function_exists('pll_get_post_language')) return $empty('pilot_language_mapping_missing');
        $args=array('post_type'=>$pt,'post_status'=>'publish','has_password'=>false,'fields'=>'ids','posts_per_page'=>100,'no_found_rows'=>true,'ignore_sticky_posts'=>true,'orderby'=>'ID','order'=>'ASC','tax_query'=>array('relation'=>'AND',array('taxonomy'=>$lt,'field'=>'term_id','terms'=>array($root_id),'include_children'=>true),array('taxonomy'=>$ct,'field'=>'term_id','terms'=>array($cat_id),'include_children'=>false)));
        if ($translated) $args['lang']=$lang;
        $district_id=0;
        if ($ranked && $district!=='') {
            $term=get_term_by('slug',$district,$lt);
            if (!$term || is_wp_error($term) || (int)$term->parent!==$root_id) return $empty('unverified_district');
            $district_id=(int)$term->term_id;
        }
        $eligible=static function($ids) use($pt,$translated,$lang,$ct,$cat_id,$lt,$root_id,$district_id) {
        foreach ($ids as $id) {
            $id=(int)$id; $post=get_post($id);
            if (!$post || $post->post_type!==$pt || $post->post_status!=='publish' || !empty($post->post_password)) continue;
            if ($translated && pll_get_post_language($id,'slug')!==$lang) continue;
            $categories=wp_get_object_terms($id,$ct,array('fields'=>'ids'));
            if (is_wp_error($categories) || !is_array($categories) || !in_array($cat_id,array_map('intval',$categories),true)) continue;
            $locations=wp_get_object_terms($id,$lt,array('fields'=>'ids'));
            if (is_wp_error($locations) || !is_array($locations) || !$locations) continue;
            $valid=true;
            foreach ($locations as $loc) {
                $loc=(int)$loc;
                if ($loc===$root_id) continue;
                $anc=get_ancestors($loc,$lt,'taxonomy');
                if (!is_array($anc) || !$anc || (int)end($anc)!==$root_id) { $valid=false; break; }
            }
            if (!$valid) continue;
            if ($district_id && !in_array($district_id,array_map('intval',$locations),true)) continue;
            $name=self::txt($post->post_title,200);
            if ($name==='') continue;
            yield array('id'=>$id,'name'=>$name);
        }
        };
        if (!$ranked) {
            $query=new WP_Query($args); $listings=array();
            foreach ($eligible((array)$query->posts) as $row) {
                $listings[]=$row;
                if (count($listings)>=20) break;
            }
            return array('status'=>count((array)$query->posts)>=100?'pilot_scan_limited':'pilot_checked','listings'=>$listings);
        }
        $all=static function() use($args,$eligible) {
            for ($page=1;;$page++) {
                $query=new WP_Query(array_merge($args,array('paged'=>$page)));
                $ids=(array)$query->posts;
                yield from $eligible($ids);
                if (count($ids)<$args['posts_per_page']) break;
            }
        };
        $priority=HMT_Assistant_Ranking::priority(HMT_Assistant_Ranking::banner_rows($city,$slug),current_time('Ymd'));
        return array('status'=>'server_ranked','listings'=>HMT_Assistant_Ranking::top_five($all(),$priority));
    }
    public static function local_reply_data(string $city,string $topic,string $lang,string $message): array {
        if (!self::staging() || !in_array($lang,['tr','en'],true) || $topic==='holiday_planner' ||
            !is_callable(['HMT_Registry','verified_page_id']) || !is_callable(['HMT_Registry','topic']) ||
            !HMT_Registry::topic($topic) || !HMT_Registry::verified_page_id($city,$lang)) return [];
        $district='';
        $tax='at_biz_dir-location';
        $root=taxonomy_exists($tax)?get_term_by('slug',$city,$tax):false;
        if ($root && !is_wp_error($root) && (int)$root->parent===0) {
            $terms=get_terms(['taxonomy'=>$tax,'parent'=>(int)$root->term_id,'hide_empty'=>false]);
            $text=mb_strtolower(remove_accents($message),'UTF-8');
            $hits=[];
            foreach (is_array($terms)?$terms:[] as $term) {
                $name=preg_quote(mb_strtolower(remove_accents($term->name),'UTF-8'),'~');
                if ($name!=='' && preg_match("~(?<![a-z0-9])".$name."(?:['’]?(?:de|da|te|ta|ye|ya|den|dan))?(?![a-z0-9])~u",$text))
                    $hits[]=$term->slug;
            }
            if(count($hits)>1)return ['ambiguous_district'=>true];
            if(count($hits)===1)$district=$hits[0];
        }
        $listing=self::pilot_directory($city,$topic,$lang,true,$district);
        $pool=self::pool($city,$topic,$lang);
        return ['district'=>$district,'listings'=>$listing['listings'],'directory_status'=>$listing['status'],
            'records'=>$pool['status']==='pool_approved'?$pool['records']:[]];
    }

    public static function context($req) {
        $auth=self::permit($req); if ($auth !== true) return $auth;
        $city=$req->get_param('city'); $topic=$req->get_param('topic'); $lang=$req->get_param('lang');
        $ranked=$req->get_param('contract')==='ranked-v1';
        $district=$ranked ? ($req->get_param('district')??'') : '';
        if (!is_string($district) || !preg_match('/\A[a-z0-9-]{0,80}\z/D',$district)) return self::error('invalid_district',400);
        if ((!$ranked && !in_array($city,array('zonguldak','bartin'),true)) || !is_string($city) || !preg_match('/\A[a-z0-9-]{1,60}\z/D',$city) || !is_string($topic) || !preg_match('/\A[a-z][a-z0-9_]{0,59}\z/D',$topic) || $topic==='holiday_planner' || !in_array($lang,array('tr','en'),true)) return self::error('invalid_scope',400);
        foreach (array(array('HMT_Registry','province'),array('HMT_Registry','topic'),array('HMT_Registry','verified_page_id'),array('HMT_Registry','is_publishable'),array('HMT_Registry_Topic_View','stored_records')) as $fn) if (!is_callable($fn)) return self::error('registry_unavailable',503);
        if (!HMT_Registry::province($city) || !HMT_Registry::topic($topic)) return self::error('unknown_scope',404);
        $records=array();
        foreach (HMT_Registry_Topic_View::stored_records($city,$topic,$lang) as $row) {
            if (count($records)>=20) break;
            if (!is_array($row) || !HMT_Registry::is_publishable($row,$city,$topic,$lang)) continue;
            $records[]=array('title'=>self::txt($row['title'],200),'description'=>self::txt($row['description'],1200),'verified_on'=>$row['verified_on']);
        }
        $pid=HMT_Registry::verified_page_id($city,$lang);
        $root=$pid ? self::safe_url(get_permalink($pid)) : null;
        $listings=array(); $directory_status='page_missing'; $records_status='page_missing';
        if ($root) {
            if ($records) { $records_status='registry_verified'; } else { $pool=self::pool($city,$topic,$lang); $records=$pool['records']; $records_status=$pool['status']; }
            $pilot=self::pilot_directory($city,$topic,$lang,$ranked,$district);
            $listings=$pilot['listings']; $directory_status=$pilot['status'];
        }
        if (!$root) { $records=array(); $listings=array(); $directory_status='page_missing'; $records_status='page_missing'; }
        $payload=array('version'=>$ranked?'0.1.8':'0.1.5','city'=>$city,'topic'=>$topic,'lang'=>$lang,'city_url'=>$root,'records'=>$records,'records_status'=>$records_status,'listings'=>$listings,'directory_status'=>$directory_status,'limits'=>array('records'=>20,'listings'=>$ranked?5:20),'note'=>'Pilot: verified registry or approved Core pool only, not full rendered guide. City root only; no listing detail links or contact data.');
        if ($ranked) {
            $payload['district']=$district;
            if ($topic==='transport' && $root) $payload['affiliates']=HMT_Assistant_Affiliates::providers();
        }
        $response=new WP_REST_Response($payload,200);
        $response->header('Cache-Control','private, no-store');
        $response->header('X-Robots-Tag','noindex, nofollow');
        return $response;
    }
}
add_action('admin_menu',array('HMT_Assistant_Bridge_015','admin_menu'));
add_action('rest_api_init',array('HMT_Assistant_Bridge_015','routes'));
