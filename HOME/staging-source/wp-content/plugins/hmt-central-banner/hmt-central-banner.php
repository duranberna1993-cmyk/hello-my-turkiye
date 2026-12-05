<?php
/**
 * Plugin Name: HMT Merkezi Banner - Zonguldak Pilot
 * Description: Merkezi il ve 21 konu vitrinleri. Eski konu reklam bloklarıyla tekil yer değiştirme; Directorist işletme ve görselleri. Yalnızca test kurulumu.
 * Version: 0.4.4
 * Author: Hello My Türkiye
 * Text Domain: hmt-central-banner
 */
if (!defined('ABSPATH')) { exit; }

final class HMT_Central_Banner_Pilot {
    const VERSION = '0.4.4';
    const PREFIX = 'hmtcb_v13_';
    const PAGE_ID = 6984;
    const DEFAULTS = array(
        'middle' => array(9202,9223,9199), // Hastane, fabrika, eczane
        'bottom' => array(9217,9172,9157), // Ulaşım, otel, yeme-içme
    );
    const TOPICS = array('home','places','holiday_planner','events','restaurants','accommodation','beaches','transport','history','shopping','education','medical','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids','economy','municipality','sports','about');
    // Curated six business IDs for each Zonguldak topic: top three and bottom three.
    // These are placements, not proof of payment or a claimed business profile.
    private const TOPIC_BUSINESSES = array(
      'places'=>array(9172,9217,9157,9174,9166,9155),
      'holiday_planner'=>array(9172,9217,9174,9173,9166,9155),
      'events'=>array(9157,9174,9172,9166,9173,9217),
      'restaurants'=>array(9153,9155,9156,9157,9166,9174),
      'accommodation'=>array(9172,9173,9174,9175,9176,9157),
      'beaches'=>array(9176,9166,9172,9217,9157,9173),
      'transport'=>array(9217,9218,9219,9172,9173,9166),
      'history'=>array(9220,9172,9217,9221,9222,9156),
      'shopping'=>array(9220,9221,9222,9225,9156,9155),
      'education'=>array(9219,9172,9217,9157,9220,9225),
      'medical'=>array(9193,9194,9195,9196,9197,9202),
      'pharmacies'=>array(9199,9200,9201,9193,9194,9202),
      'private_clinics'=>array(9202,9203,9204,9205,9206,9207),
      'dentistry'=>array(9205,9206,9207,9202,9203,9204),
      'psychology'=>array(9208,9209,9210,9172,9157,9193),
      'opticians'=>array(9211,9212,9213,9214,9215,9216),
      'hearing_aids'=>array(9214,9215,9216,9211,9212,9213),
      'economy'=>array(9223,9224,9225,9217,9219,9172),
      'municipality'=>array(9217,9218,9219,9223,9224,9225),
      'sports'=>array(9174,9217,9172,9157,9166,9173),
      'about'=>array(9220,9221,9222,9223,9172,9166),
    );
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'admin_menu'));
        add_action('admin_post_hmtcb_pilot_save', array(__CLASS__, 'save'));
        add_action('admin_post_hmtcb_visual_save',array(__CLASS__,'design_save'));
        add_shortcode('hmt_merkezi_vitrin', array(__CLASS__, 'shortcode'));
        add_filter('the_content', array(__CLASS__, 'inject_zonguldak'), 25);
        add_filter('the_content', array(__CLASS__, 'inject_zonguldak_topic'), 1100);
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue'));
        add_action('init', array(__CLASS__, 'sync_existing_business_photos'), 60);
        add_action('add_attachment', array(__CLASS__, 'sync_new_business_photo'), 30);
    }
    private static function highlighted_business_ids() {
        return array(9153,9155,9156,9157,9166,9172,9173,9174,9175,9176,
            9193,9194,9195,9196,9197,9199,9200,9201,9202,9203,9204,
            9205,9206,9207,9208,9209,9210,9211,9212,9213,9214,9215,
            9216,9217,9218,9219,9220,9221,9222,9223,9224,9225);
    }
    private static function attach_to_directorist($media_id) {
        if (!self::test_site()) return;
        $item = get_post(absint($media_id));
        if (!$item || $item->post_type !== 'attachment' || strpos((string)$item->post_mime_type,'image/') !== 0) return;
        $listing_id = absint($item->post_parent);
        if (!$listing_id || !in_array($listing_id,self::highlighted_business_ids(),true)) return;
        $listing = get_post($listing_id);
        if (!$listing || $listing->post_type !== 'at_biz_dir') return;
        // Do not override an existing business-provided preview image.
        $existing = get_post_meta($listing_id,'_listing_prv_img',true);
        if (!$existing) update_post_meta($listing_id,'_listing_prv_img',absint($media_id));
        $gallery = get_post_meta($listing_id,'_listing_img',true);
        if (empty($gallery)) {
            update_post_meta($listing_id,'_listing_img',array(absint($media_id)));
        } elseif (is_array($gallery) && !in_array(absint($media_id),array_map('absint',$gallery),true)) {
            $gallery[] = absint($media_id);
            update_post_meta($listing_id,'_listing_img',$gallery);
        }
    }
    public static function sync_new_business_photo($media_id) {
        self::attach_to_directorist($media_id);
    }
    public static function sync_existing_business_photos() {
        if (!self::test_site()) return;
        if (get_option('hmtcb_v13_photo_sync_version')===self::VERSION) return;
        foreach (self::highlighted_business_ids() as $id) {
            $files = get_children(array('post_parent'=>$id,'post_type'=>'attachment','post_mime_type'=>'image','numberposts'=>30,'orderby'=>'date','order'=>'ASC','fields'=>'ids'));
            if ($files) foreach ($files as $media_id) self::attach_to_directorist($media_id);
        }
        update_option('hmtcb_v13_photo_sync_version',self::VERSION,false);
    }
    private static function test_site() {
        return class_exists('HMT_Central_Core')
            && method_exists('HMT_Central_Core', 'staging_base_path')
            && HMT_Central_Core::staging_base_path() !== null;
    }
    private static function key($province, $topic, $position) {
        return self::PREFIX.'group_'.sanitize_key($province).'_'.sanitize_key($topic).'_'.sanitize_key($position);
    }
    private static function group($province, $topic, $position) {
        $v = get_option(self::key($province, $topic, $position), null);
        if (is_array($v)) { return $v; }
        if ($province === 'zonguldak' && $topic === 'home' && isset(self::DEFAULTS[$position])) {
            return array_map(static function($id) { return array('id'=>$id,'type'=>'curated','verified'=>false,'start'=>'','end'=>''); }, self::DEFAULTS[$position]);
        }
        if ($province === 'zonguldak' && isset(self::TOPIC_BUSINESSES[$topic]) && in_array($position,array('top','bottom'),true)) {
            $ids = self::TOPIC_BUSINESSES[$topic];
            $ids = array_slice($ids,$position==='top'?0:3,3);
            return array_map(static function($id) { return array('id'=>$id,'type'=>'curated','verified'=>false,'start'=>'','end'=>''); },$ids);
        }
        return array();
    }
    // New campaign policy is limited to the existing non-protected pilot views.
    public static function campaign_scope($province,$topic) {
        return self::test_site() && (($province==='turkiye' && $topic==='home') ||
            ($province==='zonguldak' && in_array($topic,self::TOPICS,true) && $topic!=='holiday_planner' && $topic!=='hospitals'));
    }
    public static function calendar_scope($province,$topic) {
        // The existing calendar has no verified national or city-home route contract.
        return $province==='zonguldak' && $topic!=='home' && (self::campaign_scope($province,$topic)
            || ($topic==='holiday_planner' && self::example_scope($province,$topic)));
    }
    private static function campaign_date_valid($value) {
        if (!is_string($value) || !preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D',$value,$m)) return false;
        return checkdate((int)$m[2],(int)$m[3],(int)$m[1]);
    }
    private static function campaign_dates_valid($start,$end) {
        return self::campaign_date_valid($start) && self::campaign_date_valid($end) && $start <= $end;
    }
    public static function campaign_active($type,$verified,$start,$end,$today=null) {
        if (!in_array($type,array('sponsor','monthly'),true) || !$verified || !self::campaign_dates_valid($start,$end)) return false;
        $today=$today===null?current_time('Y-m-d'):$today;
        return $start <= $today && $today <= $end;
    }
    private static function campaign_row($row,$index,$lang) {
        $kind=$index===1?'sponsor':($index===2?'monthly':'curated');
        $id=absint($row['id']??0);
        $verified=$index>0 && !empty($row['verified']);
        $active=self::campaign_active($kind,$verified,$row['start']??'',$row['end']??'');
        // Legacy unpaid editorial cards remain; an expired/future verified ad is not silently an editorial endorsement.
        if ($verified && !$active) $id=0;
        $badge=$active?self::label($kind,$lang):self::placement_label(0,$lang);
        return array($id,$badge);
    }
    private static function curated($type, $verified, $start, $end) {
        if ($type === 'curated') { return true; }
        if (!in_array($type,array('sponsor','monthly'),true) || !$verified) { return false; }
        if ($type === 'monthly') {
            if (!$start || !$end || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$end)) return false;
            $today = current_time('Y-m-d');
            return $start <= $today && $today <= $end;
        }
        return true;
    }
    private static function label($type, $lang = 'tr') {
        if ($lang === 'en') {
            return $type === 'sponsor' ? 'SPONSORED PROMOTION' : ($type === 'monthly' ? 'MONTHLY SPONSORED PROMOTION' : 'HELLO MY SELECTION');
        }
        return $type === 'sponsor' ? 'SPONSORLU TANITIM' : ($type === 'monthly' ? 'AYLIK SPONSORLU TANITIM' : 'HELLO MY SEÇKİSİ');
    }
    private static function terms($id, $tax) {
        if (!taxonomy_exists($tax)) return '';
        $ts = wp_get_post_terms($id,$tax,array('fields'=>'names'));
        if (is_wp_error($ts) || !is_array($ts)) return '';
        $ts = array_values(array_filter($ts,static function($x) {return $x !== 'Zonguldak' && $x !== 'Gezi & Tatil' && $x !== 'Sağlık' && $x !== 'Şehir & Yerel Yaşam';}));
        return $ts ? implode(' · ', array_slice($ts,0,2)) : '';
    }
    // Generated media are attached to listings but must never be labelled real photographs.
    private static function photo_is_illustrative($id) {
        $id=absint($id);
        if (!$id) return false;
        $alt=(string)get_post_meta($id,'_wp_attachment_image_alt',true);
        $attachment=get_post($id);
        $label=$attachment ? (string)$attachment->post_title.' '.(string)$attachment->post_content.' '.$alt : $alt;
        return function_exists('mb_stripos')
            ? (mb_stripos($label,'temsili',0,'UTF-8')!==false || mb_stripos($label,'yapay zek',0,'UTF-8')!==false)
            : (stripos($label,'temsili')!==false || stripos($label,'yapay zek')!==false);
    }
    // Featured image or Directorist gallery has priority; separate genuine/illustrative status.
    private static function find_directorist_image($id) {
        $featured = get_the_post_thumbnail_url($id,'medium_large');
        if ($featured) return array($featured, self::photo_is_illustrative(get_post_thumbnail_id($id)));
        foreach (array('_listing_img','_listing_prv_img','atbdp_images','_atbdp_images','atbdp_featured_image','_atbdp_featured_image') as $key) {
            $value = get_post_meta($id,$key,true);
            if (!$value) continue;
            if (is_array($value)) $value = reset($value);
            if (is_array($value)) {
                if (isset($value['id'])) $value=$value['id'];
                elseif (isset($value['url'])) $value=$value['url'];
                else continue;
            }
            if (is_numeric($value)) {
                $url=wp_get_attachment_image_url(absint($value),'medium_large');
                if ($url) return array($url,self::photo_is_illustrative(absint($value)));
            } elseif (is_string($value)) {
                $parts=explode(',',$value);
                if (ctype_digit(trim($parts[0]))) {
                    $url=wp_get_attachment_image_url(absint(trim($parts[0])),'medium_large');
                    if ($url) return array($url,self::photo_is_illustrative(absint(trim($parts[0]))));
                } elseif (preg_match('~^https?://~i',$value)) {
                    // Only use own uploaded files, not unchecked remote photos.
                    $uploads=wp_get_upload_dir();
                    $base=isset($uploads['baseurl'])?$uploads['baseurl']:'';
                    if ($base && strpos($value,trailingslashit($base))===0) return array($value,false);
                }
            }
        }
        $photos=get_children(array('post_parent'=>$id,'post_type'=>'attachment','post_mime_type'=>'image','numberposts'=>1,'orderby'=>'date','order'=>'ASC','fields'=>'ids'));
        if ($photos) {
            $photo_id=absint(reset($photos));
            $url=wp_get_attachment_image_url($photo_id,'medium_large');
            if ($url) return array($url,self::photo_is_illustrative($photo_id));
        }
        return array('',false);
    }
    private static function category_visual($id) {
        $names = wp_get_post_terms($id,'at_biz_dir-category',array('fields'=>'names'));
        if (is_wp_error($names) || !is_array($names)) return '';
        $cats=implode(' ',array_map('strval',$names));
        $map=array(
            'Eczane'=>9135, 'Ekonomi'=>9137, 'OSB'=>9137,
            'Özel Klinik'=>9134, 'Medikal'=>9134, 'Diş'=>9134,
            'Ulaşım'=>2556, 'Konaklama'=>9133, 'Restoran'=>9132,
            'Psikoloji'=>9134, 'Optik'=>9136, 'İşitme'=>9134,
        );
        foreach ($map as $fragment=>$attachment) {
            if (function_exists('mb_stripos') ? mb_stripos($cats,$fragment,0,'UTF-8')!==false : stripos($cats,$fragment)!==false) {
                $url=wp_get_attachment_image_url($attachment,'medium_large');
                if ($url) return $url;
            }
        }
        return '';
    }
    private static function placement_label($index, $lang = 'tr') {
        if ($lang === 'en') {
            return $index===1 ? 'PAID PROMOTION AREA' : ($index===2 ? 'MONTHLY PROMOTION AREA' : 'HELLO MY RECOMMENDS');
        }
        return $index===1 ? 'ÜCRETLİ TANITIM ALANI' : ($index===2 ? 'AYLIK TANITIM ALANI' : 'HELLO MY ÖNERİYOR');
    }
    /** String table; TR output is byte-identical to the verified 0.4.4 renderer. */
    private static function strings($lang) {
        $tr = array(
            'kicker'=>'HELLO MY TÜRKİYE · İŞLETME REHBERİ',
            'title_middle'=>'Zonguldak İşletme Vitrini',
            'title_bottom'=>'Zonguldak’tan Farklı İşletmeler',
            'title_local'=>'Yerel İşletme Seçkisi',
            'intro'=>'Zonguldak işletmelerini keşfedin; işletmenize ait kaydı sahiplenmek için başvurun.',
            'empty_title'=>'İşletmeniz burada yer alabilir',
            'empty_text'=>'Bu tanıtım alanıyla ilgili bilgi alabilirsiniz.',
            'empty_link'=>'Bilgi Al',
            'view_business'=>'İşletmeyi Gör',
            'claim_business'=>'İşletmeni Sahiplen',
            'type_fallback'=>'İşletme',
            'illustrative_note'=>'Temsili görsel',
            'alt_illustrative'=>'%1$s sektörünü temsil eden görsel; %2$s işletmesine ait fotoğraf değildir',
            'alt_photo'=>'%s işletme görseli',
        );
        if ($lang !== 'en') return $tr;
        return array(
            'kicker'=>'HELLO MY TÜRKİYE · BUSINESS GUIDE',
            'title_middle'=>'Zonguldak Business Showcase',
            'title_bottom'=>'Different Businesses from Zonguldak',
            'title_local'=>'Local business selection',
            'intro'=>'Discover businesses in Zonguldak; apply to claim your own listing.',
            'empty_title'=>'Your business could be listed here',
            'empty_text'=>'Get information about this promotional space.',
            'empty_link'=>'Learn more',
            'view_business'=>'View business',
            'claim_business'=>'Claim this business',
            'type_fallback'=>'Business',
            'illustrative_note'=>'Illustrative image',
            'alt_illustrative'=>'Image representing the %1$s sector; not a photo belonging to %2$s',
            'alt_photo'=>'%s business image',
        );
    }
    /** Category label localization; proper business names are never renamed. */
    private static function category_en($category, $fallback) {
        $category = trim((string)$category);
        if ($category === '') return $fallback;
        $map = array(
            'İşitme Cihazları'=>'Hearing Aids',
            'İşitme cihazları'=>'Hearing Aids',
            'İşitme'=>'Hearing Aids',
            'İşitme Merkezi'=>'Hearing Aids',
            'İşitme Cihazları ve Uygulama'=>'Hearing Aids',
        );
        if (isset($map[$category])) return $map[$category];
        // GÖREV 05 — English banner never shows Turkish category labels; existing stored EN labels kept.
        $extra = array(
            'Medikal'=>'Medical', 'medikal'=>'Medical', 'Medikal Cihazlar'=>'Medical', 'Medikal Malzeme'=>'Medical',
            'Optikler'=>'Opticians', 'optikler'=>'Opticians', 'Optik'=>'Opticians', 'optik'=>'Opticians', 'Gözlükçü'=>'Opticians',
            'Otel'=>'Hotel','Otel / spa'=>'Hotel / spa','Pansiyon'=>'Guesthouse','Bungalov'=>'Bungalow',
            'Bungalov / pansiyon'=>'Bungalow / guesthouse','Apart otel'=>'Apart hotel','Kamp / karavan'=>'Camping / caravan',
            'Baston / el sanatları'=>'Walking sticks / handicrafts','Yöresel ürünler'=>'Local products',
            'Araç kiralama'=>'Car rental','Taksi'=>'Taxi','Tur / transfer'=>'Tour / transfer',
            'Demir çelik üretimi'=>'Iron and steel production','Çelik üretimi'=>'Steel production',
            'Seramik / vitrifiye'=>'Ceramics / vitreous china',
        );
        if (isset($extra[$category])) return $extra[$category];
        // Keep any extra non-empty category label as stored; never invent a business fact.
        return $category;
    }
    private static function district_en($district) {
        return strtr((string)$district,array('Merkez'=>'Central district'));
    }
    // Banner-only presentation. Planner layout and all source listing data remain untouched.
    private static function visual_scope($province,$topic) {
        return self::test_site() && (($province==='turkiye' && $topic==='home') ||
            ($province==='zonguldak' && in_array($topic,self::TOPICS,true) && $topic!=='hospitals'));
    }
    private static function example_scope($province, $topic) {
        return self::visual_scope($province, $topic)
            && wp_parse_url(home_url('/'), PHP_URL_HOST) === 'staging.hellomyturkiye.com'
            && strtolower($_SERVER['HTTP_HOST'] ?? '') === 'staging.hellomyturkiye.com';
    }

    private static function banner_rank($id, $province, $topic) {
        if (!self::admin_business_usable($id) || !self::admin_location_ok($id, $province)) return 0;
        $direct = array(
            'restaurants'=>'restoranlar','accommodation'=>'konaklama','transport'=>'ulasim','shopping'=>'alisveris',
            'economy'=>'ekonomi-ve-osb','medical'=>'medikal','pharmacies'=>'eczaneler',
            'private_clinics'=>'ozel-klinikler','dentistry'=>'dis-sagligi','psychology'=>'psikoloji',
            'opticians'=>'optikler','hearing_aids'=>'isitme-cihazlari','sports'=>'spor','education'=>'egitim',
        );
        $related = array(
            'places'=>array('konaklama','restoranlar','ulasim'),
            'holiday_planner'=>array('konaklama','restoranlar','ulasim'),
            'events'=>array('konaklama','restoranlar','ulasim'),
            'beaches'=>array('konaklama','restoranlar','ulasim'),
            'history'=>array('alisveris','konaklama','ulasim'),
            'about'=>array('konaklama','restoranlar','alisveris'),
            'sports'=>array('konaklama','ulasim'),
            'medical'=>array('eczaneler','ozel-klinikler'),
            'pharmacies'=>array('medikal'),
            'private_clinics'=>array('medikal'),
            'opticians'=>array('isitme-cihazlari'),
            'hearing_aids'=>array('optikler'),
        );
        $categories = wp_get_post_terms($id, 'at_biz_dir-category', array('fields'=>'slugs'));
        if (is_wp_error($categories) || !$categories) return 0;
        if ($topic === 'home' || in_array($direct[$topic] ?? '', $categories, true)) return 2;
        return array_intersect($categories, $related[$topic] ?? array()) ? 1 : 0;
    }

    /** Allocate both existing positions together, with no writes to listings or agreements. */
    private static function example_plan($province, $topic) {
        static $cache = array();
        $key = $province . '/' . $topic;
        if (isset($cache[$key])) return $cache[$key];
        $positions = array($province === 'zonguldak' && $topic === 'home' ? 'middle' : 'top', 'bottom');
        $manual = $slots = $used = $expired = $ranks = array();
        $rank = static function($id) use ($province, $topic, &$ranks) {
            return $ranks[$id] ?? ($ranks[$id] = self::banner_rank($id, $province, $topic));
        };
        $kind = static function($i) { return $i === 1 ? 'sponsor' : ($i === 2 ? 'monthly' : 'curated'); };
        foreach ($positions as $position) {
            $stored = get_option(self::key($province, $topic, $position), null);
            $manual[$position] = is_array($stored) ? $stored : array();
            $group = self::group($province, $topic, $position);
            if (self::calendar_scope($province,$topic) && class_exists('HMTB_Planner')) {
                $confirmed = HMTB_Planner::confirmed_group($group, $province, $topic, $position);
                if (is_array($confirmed)) $group = $confirmed;
            }
            $slots[$position] = array(array(), array(), array());
            foreach ($slots[$position] as $i=>$empty) {
                $row = $group[$i] ?? array();
                $id = absint($row['id'] ?? 0);
                if (!$id || empty($row['verified'])) continue;
                if (!self::campaign_active($kind($i), true, $row['start'] ?? '', $row['end'] ?? '')) {
                    $expired[$id] = true;
                    continue;
                }
                if (!$rank($id)) continue;
                $slots[$position][$i] = $row;
                $used[$id] = true;
            }
        }
        foreach ($positions as $position) {
            foreach ($slots[$position] as $i=>$slot) {
                if ($slot) continue;
                $row = $manual[$position][$i] ?? array();
                $id = absint($row['id'] ?? 0);
                if ($id && empty($row['verified'])
                    && !isset($used[$id]) && !isset($expired[$id]) && $rank($id)) {
                    $slots[$position][$i] = $row;
                    $used[$id] = true;
                }
            }
        }
        $prior = self::TOPIC_BUSINESSES[$topic] ?? array_merge(self::DEFAULTS['middle'], self::DEFAULTS['bottom']);
        $ids = get_posts(array('post_type'=>'at_biz_dir','post_status'=>'publish','numberposts'=>-1,
            'orderby'=>'ID','order'=>'ASC','fields'=>'ids','lang'=>'','suppress_filters'=>true,'has_password'=>false,
            'meta_query'=>array(array('key'=>'_hmt_listing_translation_source','compare'=>'NOT EXISTS'))));
        $pool = array(2=>array(), 1=>array());
        foreach (array_unique(array_merge($prior, array_map('absint', $ids))) as $id) {
            if (isset($expired[$id])) continue;
            $weight = $rank($id);
            if ($weight) $pool[$weight][] = $id;
        }
        $pool = array_merge($pool[2], $pool[1]);
        foreach ($positions as $position) {
            foreach ($slots[$position] as $i=>$slot) {
                if ($slot) continue;
                foreach ($pool as $id) {
                    if (isset($used[$id])) continue;
                    $slots[$position][$i] = array('id'=>$id);
                    $used[$id] = true;
                    break;
                }
            }
        }
        return $cache[$key] = $slots;
    }

    private static function visual_defaults() {
        return array('curated'=>'#A3263A','sponsor'=>'#275B46','monthly'=>'#937022','radius'=>13,'heading'=>20,'motif'=>67);
    }
    private static function visual_dark_color($color,$fallback) {
        if (!is_string($color) || !preg_match('/^#[0-9a-fA-F]{6}$/D',$color)) return $fallback;
        $rgb=array_map('hexdec',str_split(substr($color,1),2));
        $linear=array_map(static function($v){$v/=255;return $v<=.04045?$v/12.92:pow(($v+.055)/1.055,2.4);},$rgb);
        if (1.05/(.2126*$linear[0]+.7152*$linear[1]+.0722*$linear[2]+.05)<4.5) return $fallback;
        return strtoupper($color);
    }
    private static function visual_sanitize($raw) {
        $d=self::visual_defaults();$out=$d;
        foreach (array('curated','sponsor','monthly') as $key) $out[$key]=self::visual_dark_color($raw[$key]??null,$d[$key]);
        foreach (array('radius'=>array(6,24),'heading'=>array(17,24),'motif'=>array(0,85)) as $key=>$range) {
            if (isset($raw[$key]) && is_scalar($raw[$key]) && is_numeric($raw[$key])) $out[$key]=max($range[0],min($range[1],(int)$raw[$key]));
        }
        return $out;
    }
    private static function visual_settings() {return self::visual_sanitize((array)get_option('hmtcb_visual_06_settings',array()));}
    private static function visual_style() {
        $s=self::visual_settings();$monthly=$s['monthly'];
        return '--hmt-visual-curated:'.$s['curated'].';--hmt-visual-sponsor:'.$s['sponsor'].';--hmt-visual-monthly:'.$s['monthly'].';--hmt-visual-monthly-dark:'.$monthly.';--hmt-visual-radius:'.$s['radius'].'px;--hmt-visual-heading:'.$s['heading'].'px;--hmt-visual-heading-mobile:'.max(17,$s['heading']-1).'px;--hmt-visual-motif:'.($s['motif']/100).';--hmt-visual-header-motif:'.min(1,$s['motif']/67*.83).';';
    }
    public static function design_admin_panel() {
        if (!current_user_can('manage_options') || !self::test_site()) return;
        $s=self::visual_settings();
        echo '<div class="hmt-dc-panel"><h2>Banner tasarımı · ortak TR/EN</h2><p>Yalnız vitrin tasarımı. Diğer kartlar, Tatil Planlayıcı işlevleri ve işletme kayıtları değişmez. Beyaz yazıyla yeterli kontrastı olmayan renkler referans rengine döner.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmtcb_visual_save">';wp_nonce_field('hmtcb_visual_save');
        echo '<div class="hmt-dc-grid">';foreach(array('curated'=>'Hello My Öneriyor','sponsor'=>'Sponsorlu tanıtım','monthly'=>'Aylık sponsor') as $k=>$label)echo '<div><label>'.esc_html($label).'</label><input type="color" name="visual['.esc_attr($k).']" value="'.esc_attr($s[$k]).'"></div>';
        foreach(array('radius'=>array('Kart köşesi (px)',6,24),'heading'=>array('Kart başlığı (px)',17,24),'motif'=>array('Motif görünürlüğü',0,85)) as $k=>$spec)echo '<div><label>'.esc_html($spec[0]).'</label><input type="number" min="'.(int)$spec[1].'" max="'.(int)$spec[2].'" name="visual['.esc_attr($k).']" value="'.esc_attr($s[$k]).'"></div>';
        echo '</div>';submit_button('Banner görünümünü kaydet');echo '<button type="submit" class="button" name="visual_mode" value="restore">Önceki banner görünümü</button> <button type="submit" class="button" name="visual_mode" value="defaults">Onaylı Aday 06</button></form></div>';
    }
    public static function design_save() {
        if (!current_user_can('manage_options') || !self::test_site()) wp_die('Yetkisiz veya staging dışı işlem.');
        check_admin_referer('hmtcb_visual_save');$old=self::visual_settings();
        $mode=isset($_POST['visual_mode'])&&is_string($_POST['visual_mode'])?sanitize_key(wp_unslash($_POST['visual_mode'])):'';
        if($mode==='restore')$next=self::visual_sanitize((array)get_option('hmtcb_visual_06_previous',$old));
        elseif($mode==='defaults')$next=self::visual_defaults();
        else $next=self::visual_sanitize(isset($_POST['visual'])&&is_array($_POST['visual'])?wp_unslash($_POST['visual']):array());
        update_option('hmtcb_visual_06_previous',$old,false);update_option('hmtcb_visual_06_settings',$next,false);
        wp_safe_redirect(admin_url('admin.php?page=hmt-design-center'));exit;
    }
    private static function visual_art($name) {
        static $data=null;if($data===null){$file=__DIR__.'/assets/banner-ornaments-06.json';$data=is_readable($file)?json_decode((string)file_get_contents($file),true):array();}
        if(in_array($name,array('curated','sponsor','monthly'),true))return (string)($data['empty'][$name]??'');
        return in_array($name,array('flourish','medallion'),true)?(string)($data[$name]??''):'';
    }
    private static function visual_type($row,$index,$has_post,$en,$example=false) {
        $kind=$index===1?'sponsor':($index===2?'monthly':'curated');
        if(!$has_post){$labels=$en?array('curated'=>'HELLO MY RECOMMENDS','sponsor'=>'SPONSORED PROMOTION AREA','monthly'=>'MONTHLY SPONSOR AREA'):array('curated'=>'HELLO MY ÖNERİYOR','sponsor'=>'SPONSORLU TANITIM ALANI','monthly'=>'AYLIK SPONSOR ALANI');return array($kind,$labels[$kind]);}
        if(self::campaign_active($kind,!empty($row['verified']),$row['start']??'',$row['end']??''))return array($kind,$en?($kind==='sponsor'?'SPONSORED PROMOTION':'MONTHLY SPONSOR'):($kind==='sponsor'?'SPONSORLU TANITIM':'AYLIK SPONSOR'));
        if($example && $kind!=='curated')return array($kind,$en?($kind==='sponsor'?'SPONSORED PROMOTION · SAMPLE':'MONTHLY SPONSOR · SAMPLE'):($kind==='sponsor'?'SPONSORLU TANITIM · ÖRNEK':'AYLIK SPONSOR · ÖRNEK'));
        // Existing expired planner placements retain their business, not a false paid badge.
        return array('curated',!empty($row['verified'])?($en?'BUSINESS PROMOTION':'İŞLETME TANITIMI'):($en?'HELLO MY RECOMMENDS':'HELLO MY ÖNERİYOR'));
    }
    private static function visual_contact_actions($id,$en) {
        // Keep a single Call button and use only the original Directorist listing's saved data.
        $out='';
        foreach (array('_phone','_phone2') as $key) {
            $phone=get_post_meta($id,$key,true);
            if (!is_string($phone) || !preg_match('/^\+?[0-9().\s-]+$/D',trim($phone))) continue;
            $number=preg_replace('/[^+0-9]/','',trim($phone));
            if (!preg_match('/^\+?[0-9]{10,15}$/D',$number)) continue;
            $out.='<a class="hmtcb-link hmtcb-secondary" href="'.esc_url('tel:'.$number,array('tel')).'">'.($en?'☎ Call':'☎ Ara').'</a>';
            break;
        }
        $lat=get_post_meta($id,'_manual_lat',true);
        $lng=get_post_meta($id,'_manual_lng',true);
        $query='';
        if (is_numeric($lat) && is_numeric($lng) && abs((float)$lat)<=90 && abs((float)$lng)<=180
            && ((float)$lat!==0.0 || (float)$lng!==0.0)) {
            $query=(float)$lat.','.(float)$lng;
        } else {
            $address=get_post_meta($id,'_address',true);
            $address=is_string($address)?trim(wp_strip_all_tags($address)):'';
            if ($address!=='' && !in_array(strtolower($address),array('-','n/a','unknown','bilinmiyor'),true)) {
                $query=get_the_title($id).', '.$address;
            }
        }
        if ($query!=='') {
            $map='https://www.google.com/maps/search/?api=1&query='.rawurlencode($query);
            $out.='<a class="hmtcb-link hmtcb-secondary" href="'.esc_url($map).'" target="_blank" rel="noopener noreferrer">'.($en?'⌖ View on Map':'⌖ Haritada Gör').'</a>';
        }
        return $out;
    }
    public static function render($province,$topic,$position,$lang=null) {
        $province=sanitize_key($province);$topic=sanitize_key($topic);$position=sanitize_key($position);
        if (!in_array($position,array('top','middle','bottom'),true)) return '';
        if ($province==='zonguldak' && $topic==='home' && $position==='top') return '';
        $national_lang = $province === 'turkiye' && $topic === 'home' && in_array($position, array('top', 'bottom'), true)
            && self::test_site() && class_exists('HMT_Shell_Cities')
            ? HMT_Shell_Cities::language(get_queried_object_id()) : '';
        if ($province === 'turkiye' && !$national_lang) return '';
        $national_home_monthly = $national_lang && class_exists('HMT_Shell_Home')
            && HMT_Shell_Home::banner_language((int) get_queried_object_id()) === $national_lang;
        $examples = !is_admin() && self::example_scope($province,$topic);
        $base_rows=$examples ? (self::example_plan($province,$topic)[$position] ?? array())
            : self::group($province,$topic,$position);
        if (!$examples && self::calendar_scope($province,$topic) && !is_admin() && class_exists('HMTB_Planner') && method_exists('HMTB_Planner','confirmed_group')) {
            $overlay=HMTB_Planner::confirmed_group($base_rows,$province,$topic,$position);
            if (is_array($overlay)) $base_rows=$overlay;
        }
        $rows=array_slice($base_rows,0,3);
        if ($national_home_monthly) {
            $monthly_rows = array();
            // Reserve the existing monthly assignment before filling sample placements.
            foreach (array(2,1,0) as $index) {
                $row = $rows[$index] ?? array();
                $id = absint($row['id'] ?? 0);
                $active = $index === 2 && self::campaign_active('monthly', !empty($row['verified']), $row['start'] ?? '', $row['end'] ?? '');
                if (!$id || isset($monthly_rows[$id]) || (!$active && (!$examples || !empty($row['verified'])))) continue;
                $post = get_post($id);
                if (!$post || $post->post_type !== 'at_biz_dir' || $post->post_status !== 'publish' || !empty($post->post_password)) continue;
                $monthly_rows[$id] = $row;
                if (count($monthly_rows) === 2) break;
            }
            $rows = array_pad(array_values($monthly_rows),3,array());
        } elseif ($national_lang) $rows=array_pad($rows,3,array());
        if (!$rows) return '';
        // Localized EN output is produced only inside the verified, narrow EN scopes; TR output is unchanged.
        // Hearing keeps its exact original condition; Medikal/Optikler (GÖREV 05) use their own verified scope.
        $en = $national_lang === 'en' || (($lang==='en') && $province==='zonguldak' && (
            ($topic==='home' && self::en_home_scope())
            || ($topic==='hearing_aids' && self::en_hearing_scope())
            || ($topic==='holiday_planner' && self::strict_new_topic_en_route($topic))
            || (in_array($topic,array('medical','opticians','psychology','pharmacies','private_clinics','dentistry','accommodation','shopping','transport','economy','education','municipality','events','history','places','beaches','sports','about','restaurants'),true) && self::en_medical_opticians_scope($topic))
        ));
        $with_listing_id = $province==='zonguldak' && (
            in_array($topic,array('accommodation','shopping','transport','economy'),true)
            || (!in_array($topic,array('holiday_planner','hospitals'),true)
                && function_exists('hmt_g15_is_target')
                && ($topic === 'home'
                    ? !array_key_exists('hmt_konu',$_GET) && hmt_g15_is_target(array(),'tr',false)
                    : hmt_g15_is_target($topic,'tr')))
        );
        $strings=self::strings($en ? 'en' : 'tr');
        if ($national_lang) {
            $strings['title_local'] = $en ? 'Türkiye business showcase' : 'Türkiye İşletme Vitrini';
            $strings['intro'] = $en ? 'Find out about places in the national business showcase.'
                : 'Türkiye geneline açık işletme vitrinindeki tanıtım alanları hakkında bilgi alın.';
        }
        $titles=array('middle'=>$strings['title_middle'],'bottom'=>$strings['title_bottom']);
        $title=($topic==='home' && $province==='zonguldak') ? (isset($titles[$position])?$titles[$position]:$strings['title_local']) : $strings['title_local'];
        $visual=self::visual_scope($province,$topic);
        $out='<section class="hmtcb-zone hmtcb-zone--'.esc_attr($position).($visual?' hmtcb-visual-v04':'').($national_home_monthly?' hmt-home-monthly':'').'" data-hmtcb-position="'.esc_attr($position).'" aria-label="'.esc_attr($title).'"'.($visual?' style="'.esc_attr(self::visual_style()).'"':'').'>';
        $out.='<div class="hmtcb-zone-head'.($national_lang?' hmt-dc-food-heading':'').'">'.($visual?self::visual_art('medallion'):'').'<span>'.esc_html($strings['kicker']).'</span><h2>'.esc_html($title).'</h2><p>'.esc_html($strings['intro']).'</p></div><div class="hmtcb-grid">';
        foreach($rows as $i=>$row) {
            if ($national_home_monthly && empty($row['id'])) {
                $out .= self::monthly_invite($en);
                continue;
            }
            if ($national_home_monthly) $i = 2;
            $id=absint(isset($row['id'])?$row['id']:0);
            $kind=$i===1?'sponsor':($i===2?'monthly':'curated');
            $verified=!empty($row['verified']);
            $start=isset($row['start'])?$row['start']:'';
            $end=isset($row['end'])?$row['end']:'';
            $paid_active=self::curated($kind,$verified,$start,$end);
            // A business without verified payment remains an HMT editorial selection,
            // even when shown in a future paid or monthly advertising slot.
            $badge=self::placement_label($i,$en ? 'en' : 'tr');
            $slot=self::placement_label($i,$en ? 'en' : 'tr');
            if (self::campaign_scope($province,$topic)) {
                list($id,$badge)=self::campaign_row($row,$i,$en?'en':'tr');
            }
            $post=$id?get_post($id):null;
            if (!$post || $post->post_type!=='at_biz_dir' || $post->post_status!=='publish' || (($national_home_monthly || self::campaign_scope($province,$topic)) && !empty($post->post_password))) {
                if($visual)list($kind,$slot)=self::visual_type($row,$i,false,$en);
                $empty_url=self::empty_contact_url($en ? 'en' : 'tr');
                $empty_label=$strings['empty_link'];
                if ($national_lang && $i === 0 && class_exists('HMT_IP_Motion_City')) {
                    $business=HMT_IP_Motion_City::business_pages($national_lang);
                    $empty_url=$business['add']['url'];
                    $empty_label=$business['add']['label'];
                }
                if ($national_lang && !$visual) {
                    $names=$en ? array('Independent café and bookshop','Regional kitchen','Small-group travel studio')
                        : array('Bağımsız kafe ve kitapçı','Yöresel mutfak','Küçük grup gezi atölyesi');
                    $sample=$en ? 'SAMPLE BUSINESS' : 'ÖRNEK İŞLETME';
                    $copy=$en ? 'Illustrative listing. This space is available.' : 'Örnek tanıtım kartı. Bu alan başvuruya açıktır.';
                    $motifs=array('tea','sofra','route');
                    $illustration=plugins_url('assets/ornaments/'.$motifs[$i].'.svg',WP_PLUGIN_DIR.'/hmt-design-center/hmt-design-center.php');
                    $out.='<article class="hmtcb-card hmtcb-card--empty hmtcb-card--sample"><span class="hmtcb-badge">'.esc_html($sample).'</span><div class="hmtcb-media"><img loading="lazy" decoding="async" alt="" src="'.esc_url($illustration).'"></div><div class="hmtcb-body"><h3>'.esc_html($names[$i]).'</h3><p>'.esc_html($copy).'</p><a class="hmtcb-link" href="'.esc_url($empty_url).'">'.esc_html($empty_label).'</a></div></article>';
                    continue;
                }
                $out.='<article class="hmtcb-card hmtcb-card--empty'.($visual?' hmtcb-kind-'.esc_attr($kind):'').'"><span class="hmtcb-badge">'.esc_html($slot).'</span><div class="hmtcb-media hmtcb-media--empty">'.($visual?self::visual_art($kind):'✦').'</div><div class="hmtcb-body">'.($visual?self::visual_art('flourish'):'').'<h3>'.esc_html($strings['empty_title']).'</h3><p>'.esc_html($strings['empty_text']).'</p><a class="hmtcb-link" href="'.esc_url($empty_url).'">'.esc_html($empty_label).'</a></div></article>';
                continue;
            }
            $category=self::terms($id,'at_biz_dir-category');
            $district=self::terms($id,'at_biz_dir-location');
            if ($en && in_array($topic,array('home','accommodation','shopping','transport','economy','holiday_planner'),true)) $district=self::district_en($district);
            $display_category=$en ? self::category_en($category,$strings['type_fallback']) : ($category?$category:$strings['type_fallback']);
            if ($en && $topic==='holiday_planner') {
                $display_category = strtr($display_category, array('Konaklama'=>'Accommodation','Ulaşım'=>'Transport','Restoranlar'=>'Restaurants'));
            }
            if ($en && $topic==='home') {
                $home_categories=array('Özel Klinikler'=>'Private Clinics','Özel Hastaneler'=>'Private Hospitals','Ekonomi & OSB'=>'Economy & Industrial Zones','Eczaneler'=>'Pharmacies','Ulaşım'=>'Transport','Konaklama'=>'Accommodation','Restoranlar'=>'Restaurants');
                $display_category=strtr($display_category,$home_categories);
            }
            if ($en && $topic==='psychology') {
                $display_category=strtr($display_category,array('Psikolojik Danışmanlık'=>'Psychological Counselling','Psikoloji'=>'Psychology','psikoloji'=>'Psychology','Psikolog'=>'Psychologist'));
            }
            if ($en && $topic==='pharmacies') {
                $display_category=strtr($display_category,array('Özel Klinikler'=>'Private Clinics','Özel Klinik'=>'Private Clinic','Özel Sağlık Kuruluşları'=>'Private Healthcare Facilities','Eczaneler'=>'Pharmacies','Eczane'=>'Pharmacy','eczaneler'=>'Pharmacies','eczane'=>'Pharmacy','Sağlık'=>'Health'));
            }
            if ($en && $topic==='private_clinics') {
                $display_category=strtr($display_category,array('Özel Sağlık Kuruluşları'=>'Private Healthcare Facilities','Özel Hastaneler'=>'Private Hospitals','Özel Hastane'=>'Private Hospital','Özel Klinikler'=>'Private Clinics','Özel Klinik'=>'Private Clinic'));
            }
            if ($en && $topic==='dentistry') {
                $display_category=strtr($display_category,array('Ağız ve Diş Sağlığı'=>'Oral and Dental Health','Diş Sağlığı'=>'Dental Health','Diş Klinikleri'=>'Dental Clinics','Diş Kliniği'=>'Dental Clinic','Diş Hekimliği'=>'Dentistry','Diş Hekimi'=>'Dentist'));
            }
            $found=self::find_directorist_image($id);
            $image=isset($found[0])?$found[0]:'';
            $illustrative=!empty($found[1]);
            // Only media actually associated with this Directorist listing are used.
            if($visual)list($kind,$badge)=self::visual_type($row,$i,true,$en,$examples);
            $out.='<article class="hmtcb-card'.($visual?' hmtcb-kind-'.esc_attr($kind):'').'"'.($examples?' data-hmtcb-business="'.(int)$id.'"':'').'><div class="hmtcb-tag-stack"><span class="hmtcb-badge">'.esc_html($badge).'</span></div>';
            if ($image) {
                // TR keeps the raw category in the alt text; EN uses the localized category label.
                $alt_category=$en ? $display_category : $category;
                $alt=$illustrative
                    ? sprintf($strings['alt_illustrative'],$alt_category,get_the_title($id))
                    : sprintf($strings['alt_photo'],get_the_title($id));
                $out.='<div class="hmtcb-media"><img loading="lazy" decoding="async" alt="'.esc_attr($alt).'" src="'.esc_url($image).'">';

                if ($illustrative) $out.='<span class="hmtcb-image-note">'.esc_html($strings['illustrative_note']).'</span>';
                $out.='</div>';
            } else {
                $out.='<div class="hmtcb-media hmtcb-media--empty" aria-hidden="true">'.($visual?self::visual_art($kind):self::symbol($category)).'</div>';
            }
            $out.='<div class="hmtcb-body">'.($visual?self::visual_art('flourish'):'').'<p class="hmtcb-type">'.esc_html($display_category).'</p><h3>'.esc_html(get_the_title($id)).'</h3>';
            if ($district) $out.='<p class="hmtcb-location">'.esc_html($district).'</p>';

            $detail = get_permalink($id);
            $detail_language = '';
            if ($en && $topic==='holiday_planner' && !$examples) {
                $translated_id = (int) pll_get_post($id, 'en');
                $translated = $translated_id ? get_post($translated_id) : null;
                if ($translated && $translated->post_type === 'at_biz_dir' && $translated->post_status === 'publish'
                    && $translated->post_password === '' && pll_get_post_language($translated_id, 'slug') === 'en'
                    && (int) pll_get_post($translated_id, 'tr') === $id) {
                    $detail = get_permalink($translated_id);
                } elseif (pll_get_post_language($id, 'slug') === 'tr') {
                    $detail_language = ' hreflang="tr"';
                }
            } elseif ($en && $topic !== 'hospitals' && class_exists('HMT_Directorist_Topic_Bridge_100')) {
                $localized = HMT_Directorist_Topic_Bridge_100::listing_url($id, 'en');
                if ($localized && $localized !== $detail) {
                    $detail = $localized;
                } else {
                    $card = HMT_Directorist_Topic_Bridge_100::basic_listing_destination($id, 'en');
                    if (!$card && $examples && $id === 9202 && $topic === 'home' && $province === 'zonguldak') {
                        // The original listing has no EN detail; this existing clinic card was verified in Chrome.
                        $card = add_query_arg('hmt_konu', 'private_clinics', get_permalink(6985)) . '#hmt-zng-ZNG-050';
                    }
                    if ($card) {
                        $detail = $card;
                    } elseif (function_exists('pll_get_post_language') && pll_get_post_language($id, 'slug') === 'tr') {
                        $detail_language = ' hreflang="tr"';
                    }
                }
            }
            $out.='<div class="hmtcb-actions"><a class="hmtcb-link'.($visual?' hmtcb-primary':'').'" href="'.esc_url($detail).'"'.$detail_language.'>'.esc_html($visual?($en?'Explore Business':'İşletmeyi Keşfet'):$strings['view_business']).'</a>';
            if($visual)$out.=self::visual_contact_actions($id,$en);
            $out.=self::claim_link($id,$en ? 'en' : 'tr',$strings['claim_business'],$with_listing_id).'</div></div></article>';
        }
        $out.='</div></section>';
        return $out;
    }
    private static function monthly_invite($en) {
        $badge = $en ? 'MONTHLY SPONSOR' : 'AYLIK SPONSOR';
        $title = $en ? 'Would You Like to Be Featured Here?' : 'Burada Olmak İster misiniz?';
        $description = $en ? 'Promote your business across Türkiye and reach new visitors.'
            : 'İşletmenizi Türkiye genelinde tanıtın ve yeni ziyaretçilere ulaşın.';
        $label = $en ? 'Become a Sponsor' : 'Sponsor Ol';
        $url = self::empty_contact_url($en ? 'en' : 'tr');
        return '<article class="hmtcb-card hmtcb-kind-monthly hmt-home-sponsor-invite">'
            . '<div class="hmtcb-tag-stack"><span class="hmtcb-badge">'.esc_html($badge).'</span></div>'
            . '<div class="hmtcb-media hmtcb-media--empty" aria-hidden="true">'.self::visual_art('curated').'</div>'
            . '<div class="hmtcb-body">'.self::visual_art('flourish').'<h3>'.esc_html($title).'</h3>'
            . '<p>'.esc_html($description).'</p><div class="hmtcb-actions"><a class="hmtcb-link hmtcb-primary" href="'
            . esc_url($url).'">'.esc_html($label).'</a></div></div></article>';
    }
    // Verified EN contact page (registered EN 1535); TR keeps the original /iletisim/ target.
    const EN_CONTACT_PAGE_ID = 1535;
    /** Contact target for empty slots; TR output unchanged. */
    private static function empty_contact_url($lang) {
        if ($lang==='en') {
            $post=get_post(self::EN_CONTACT_PAGE_ID);
            if ($post && $post->post_type==='page' && $post->post_status==='publish' && $post->post_password==='') {
                $url=get_permalink(self::EN_CONTACT_PAGE_ID);
                if (is_string($url) && $url!=='') return $url;
            }
            // fall back to the existing valid target; never invent an EN address
            return home_url('/iletisim/');
        }
        return home_url('/iletisim/');
    }
    /**
     * Ownership CTA. Mirrors hmt-isletme-sahiplenme::hmt_claim_link_for_listing contract:
     * eligible (at_biz_dir + publish) listing; verified owner is NOT a claim link;
     * Use the registered form and its verified translation for the selected listing.
     */
    private static function claim_link($id,$lang,$label,$with_listing_id=false) {
        $id=absint($id);
        if ($lang!=='en' && !$with_listing_id) {
            $url=home_url('/isletme-sahiplen-basvuru/');
            return '<a class="hmtcb-claim" href="'.esc_url($url).'">'.esc_html($label).'</a>';
        }
        $base = self::claim_base_url($lang);
        $arrow = $lang==='en' ? ' &rarr;' : '';
        if ($id<=0) {
            return '<a class="hmtcb-claim" href="'.esc_url($base).'">'.esc_html($label).$arrow.'</a>';
        }
        $post=get_post($id);
        if (!$post || $post->post_type!=='at_biz_dir' || $post->post_status!=='publish') {
            return '';
        }
        if ((int)get_post_meta($id,'_hmt_claim_verified_user_id',true)>0) {
            $owner_label = $lang==='en' ? 'Verified business owner' : 'Doğrulanmış işletme sahibi';
            return '<span class="hmtcb-claim hmtcb-claim-verified hmt-claim-verified" data-listing-id="'.esc_attr($id).'">'.esc_html($owner_label).'</span>';
        }
        $url=add_query_arg('listing_id',$id,$base);
        return '<a class="hmtcb-claim" href="'.esc_url($url).'">'.esc_html($label).$arrow.'</a>';
    }

    private static function claim_base_url($lang) {
        $page_id=(int)get_option('hmt_claim_page_id');
        if ($lang==='en' && $page_id && function_exists('pll_get_post') && function_exists('pll_get_post_language')) {
            $translated_id=(int)pll_get_post($page_id,'en');
            $translated=$translated_id ? get_post($translated_id) : null;
            if ($translated && $translated_id!==$page_id && $translated->post_type==='page'
                && $translated->post_status==='publish' && $translated->post_password===''
                && (int)pll_get_post($translated_id,'tr')===$page_id
                && pll_get_post_language($translated_id,'slug')==='en') {
                $page_id=$translated_id;
            }
        }
        $base=$page_id ? get_permalink($page_id) : '';
        return is_string($base) && $base!=='' ? $base : home_url('/isletme-sahiplen-basvuru/');
    }
    private static function symbol($cat) {
        $c = function_exists('mb_strtolower') ? mb_strtolower($cat,'UTF-8') : strtolower($cat);
        if (strpos($c,'eczane')!==false) return '✚';
        if (strpos($c,'klinik')!==false || strpos($c,'medikal')!==false) return '✚';
        if (strpos($c,'ekonomi')!==false) return '⚙';
        if (strpos($c,'ulaşım')!==false) return '➜';
        if (strpos($c,'konaklama')!==false) return '⌂';
        if (strpos($c,'restoran')!==false) return '◈';
        return '✦';
    }
    public static function shortcode($atts) {
        $a = shortcode_atts(array('province'=>'zonguldak','topic'=>'home','position'=>'top'),$atts,'hmt_merkezi_vitrin');
        return self::render($a['province'],$a['topic'],$a['position']);
    }
    private static function home_topic_section_bounds($content) {
        // The province template owns this section; find its balanced closing tag
        // rather than guessing from banner positions or relying on browser JS.
        if (!preg_match('~<section\b[^>]*\bid=["\']hmtip-topics["\'][^>]*>~i',$content,$m,PREG_OFFSET_CAPTURE)) return null;
        $at=$m[0][1]; $from=$at+strlen($m[0][0]); $depth=1;
        if (!preg_match_all('~</?section\b[^>]*>~i',substr($content,$from),$parts,PREG_OFFSET_CAPTURE)) return null;
        foreach($parts[0] as $part) {
            $depth += stripos($part[0],'</section')===0 ? -1 : 1;
            if ($depth===0) return array($at,$from+$part[1]+strlen($part[0]));
        }
        return null;
    }
    /** EN homepage only: shared staging/Polylang gate, never a virtual topic. */
    private static function en_home_scope() {
        return !array_key_exists('hmt_konu', $_GET)
            && function_exists('hmt_g15_is_target')
            && (int)get_queried_object_id() === 6985
            && hmt_g15_is_target(array(), 'en', false);
    }
    public static function inject_zonguldak($content) {
        if (!self::test_site() || is_admin() || !is_main_query() || !in_the_loop() || (!is_page(self::PAGE_ID) && !self::en_home_scope()) || !get_option(self::PREFIX.'enabled',false)) return $content;
        // CRITICAL: the province page and all 21 topics share WP page #6984.
        // Never inject the homepage zones on a topic route.
        if (isset($_GET['hmt_konu']) && sanitize_key(wp_unslash($_GET['hmt_konu']))!=='') return $content;
        if (!is_string($content) || strpos($content,'data-hmtcb-position')!==false) return $content;
        $lang=self::en_home_scope() ? 'en' : 'tr';
        $middle=self::render('zonguldak','home','middle',$lang);
        $bottom=self::render('zonguldak','home','bottom',$lang);
        if (!$middle || !$bottom) return $content;
        $bounds=self::home_topic_section_bounds($content);
        if ($bounds) {
            // Middle above 21-topic guide; bottom after the guide, always before footer.
            return substr($content,0,$bounds[0]).$middle.substr($content,$bounds[0],$bounds[1]-$bounds[0]).$bottom.substr($content,$bounds[1]);
        }
        // Safe fallback if Core alters its 21-topic markup; never append after footer.
        return self::before_topic_footer($content,$middle.$bottom);
    }
    // Find and replace one exact legacy advertisement section, preserving all
    // non-ad content, the itinerary planner, district controls and footer.
    private static function swap_legacy_section($content,$class,$replacement,&$found) {
        $found=false;
        if (!is_string($content) || $content==='') return $content;
        if (!preg_match_all('~<section\b[^>]*>~i',$content,$openings,PREG_OFFSET_CAPTURE)) return $content;
        foreach($openings[0] as $open) {
            $start=$open[1];$tag=$open[0];
            if (!preg_match('~\bclass\s*=\s*["\'][^"\']*\b'.preg_quote($class,'~').'\b~i',$tag)) continue;
            $from=$start+strlen($tag);
            if (!preg_match_all('~</?section\b[^>]*>~i',substr($content,$from),$parts,PREG_OFFSET_CAPTURE)) return $content;
            $depth=1;$end=null;
            foreach($parts[0] as $part) {
                if (stripos($part[0],'</section')===0) $depth--; else $depth++;
                if ($depth===0) {$end=$from+$part[1]+strlen($part[0]); break;}
            }
            if ($end===null) return $content;
            $found=true;
            return substr($content,0,$start).$replacement.substr($content,$end);
        }
        return $content;
    }
    private static function before_topic_footer($content,$html) {
        if (preg_match('~<footer\b[^>]*class=["\'][^"\']*\bhmtmotion__footer\b~i',$content,$m,PREG_OFFSET_CAPTURE)) {
            return substr($content,0,$m[0][1]).$html.substr($content,$m[0][1]);
        }
        return $content.$html;
    }
    // Verified EN Zonguldak hearing page (Polylang reciprocal with TR #6984); not a hardcoded literal alone.
    const EN_HEARING_PAGE_ID = 6985;
    const EN_HEARING_TOPIC = 'hearing_aids';
    const EN_HEARING_PROVINCE = 'zonguldak';
    /**
     * Narrow, verified EN scope. Requires verified staging, verified Registry page,
     * reciprocal Polylang TR<->EN mapping, published password-free page, EN language,
     * main query + loop, no preview/feed/embed, and hmt_konu=hearing_aids.
     * Page identity comes from Registry + Polylang, never a TR slug handed to url_to_postid().
     */
    private static function en_hearing_scope() {
        if (!class_exists('HMT_Registry') || !class_exists('HMT_Central_Core')) return false;
        if (function_exists('is_admin') && is_admin()) return false;
        if (function_exists('is_main_query') && !is_main_query()) return false;
        if (function_exists('in_the_loop') && !in_the_loop()) return false;
        if (function_exists('is_preview') && is_preview()) return false;
        if (function_exists('is_feed') && is_feed()) return false;
        if (function_exists('is_embed') && is_embed()) return false;
        // Verified staging only; the TR checks are untouched and the live site never qualifies.
        if (!self::test_site()) return false;
        // Same pilot switch as the existing Turkish scope.
        if (!get_option(self::PREFIX.'enabled',false)) return false;
        // Topic key, sanitized; scalar only (matches the renderer's strictness).
        if (!isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu'])) return false;
        if (sanitize_key(wp_unslash($_GET['hmt_konu'])) !== self::EN_HEARING_TOPIC) return false;
        $current=(int)get_queried_object_id();
        if (function_exists('get_the_ID') && (int)get_the_ID()!==$current) return false;   // queried object identity
        $tr=(int)HMT_Registry::verified_page_id(self::EN_HEARING_PROVINCE,'tr');
        $en=(int)HMT_Registry::translation_id(self::EN_HEARING_PROVINCE,'tr');
        if ($current<=0 || $tr<=0 || $en<=0) return false;
        if ($current!==$en || $current===$tr) return false;                 // reciprocal Polylang, verified pages
        if ($en!==self::EN_HEARING_PAGE_ID) return false;                   // verified EN Zonguldak #6985
        if (!function_exists('pll_get_post_language') || pll_get_post_language($current,'slug')!=='en') return false;
        $post=get_post($current);
        if (!$post || $post->post_type!=='page' || $post->post_status!=='publish' || $post->post_password!=='') return false;
        $context=HMT_Central_Core::normalize_context(self::EN_HEARING_PROVINCE,self::EN_HEARING_TOPIC,'en','verified');
        if (!is_array($context)) return false;
        if (($context['city'] ?? '')!==self::EN_HEARING_PROVINCE || ($context['topic'] ?? '')!==self::EN_HEARING_TOPIC || ($context['lang'] ?? '')!=='en') return false;
        return true;
    }
    /** Same scope for wp_enqueue_scripts, which runs outside the loop. */
    private static function en_hearing_enqueue_scope() {
        if (!class_exists('HMT_Registry') || !class_exists('HMT_Central_Core')) return false;
        if (function_exists('is_admin') && is_admin()) return false;
        if (function_exists('is_main_query') && !is_main_query()) return false;
        if (function_exists('is_preview') && is_preview()) return false;
        if (function_exists('is_feed') && is_feed()) return false;
        if (function_exists('is_embed') && is_embed()) return false;
        if (!self::test_site()) return false;
        if (!isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu'])) return false;
        if (sanitize_key(wp_unslash($_GET['hmt_konu'])) !== self::EN_HEARING_TOPIC) return false;
        // CSS stage: queried object ID only (renderer en_scope($topic,false)); no in_the_loop / get_the_ID checks.
        $current=(int)get_queried_object_id();
        $tr=(int)HMT_Registry::verified_page_id(self::EN_HEARING_PROVINCE,'tr');
        $en=(int)HMT_Registry::translation_id(self::EN_HEARING_PROVINCE,'tr');
        if ($current<=0 || $tr<=0 || $en<=0 || $current!==$en || $current===$tr || $en!==self::EN_HEARING_PAGE_ID) return false;
        if (!function_exists('pll_get_post_language') || pll_get_post_language($current,'slug')!=='en') return false;
        $post=get_post($current);
        if (!$post || $post->post_type!=='page' || $post->post_status!=='publish' || $post->post_password!=='') return false;
        $context=HMT_Central_Core::normalize_context(self::EN_HEARING_PROVINCE,self::EN_HEARING_TOPIC,'en','verified');
        return is_array($context) && ($context['city'] ?? '')===self::EN_HEARING_PROVINCE
            && ($context['topic'] ?? '')===self::EN_HEARING_TOPIC && ($context['lang'] ?? '')==='en';
    }
    /**
     * GÖREV 05 — Narrow, verified EN scope for Medikal/Optikler, same discipline as en_hearing_scope().
     * Requires verified staging, verified Registry page, reciprocal Polylang TR<->EN mapping,
     * published password-free EN page, EN language, main query + loop, no preview/feed/embed,
     * and hmt_konu == $topic. Page identity comes from Registry + Polylang, not url_to_postid().
     * Hearing scope is untouched.
     */
    private static function strict_new_topic_en_route($topic) {
        if (!in_array($topic,array('holiday_planner','accommodation','shopping','transport','economy','education','municipality','events','history','places','beaches','sports','about','restaurants'),true)
            || !class_exists('HMT_Central_Core') || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')) return false;
        if (!isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu']) || $_GET['hmt_konu']!==$topic
            || (function_exists('is_admin') && is_admin()) || wp_doing_ajax()
            || strtoupper((string)($_SERVER['REQUEST_METHOD']??''))!=='GET'
            || (function_exists('is_main_query') && !is_main_query())
            || (function_exists('is_preview') && is_preview()) || (function_exists('is_feed') && is_feed())
            || (function_exists('is_embed') && is_embed()) || (int)get_queried_object_id()!==6985) return false;
        $base=HMT_Central_Core::staging_base_path();
        $expected=wp_parse_url((string)get_permalink(6985),PHP_URL_PATH);
        $path=wp_parse_url((string)($_SERVER['REQUEST_URI']??''),PHP_URL_PATH);
        $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
        $home_host=strtolower((string)wp_parse_url(home_url('/'),PHP_URL_HOST));
        $page=get_post(6985);
        return $base!==null && $host!=='' && $host===$home_host && $expected && rtrim((string)$path,'/')===rtrim($expected,'/')
            && $page && $page->post_type==='page' && $page->post_status==='publish' && $page->post_password===''
            && pll_get_post_language(6985,'slug')==='en' && pll_get_post_language(6984,'slug')==='tr'
            && (int)pll_get_post(6985,'tr')===6984 && (int)pll_get_post(6984,'en')===6985;
    }
    private static function en_medical_opticians_scope($topic) {
        $topic=sanitize_key($topic);
        if (!in_array($topic,array('medical','opticians','psychology','pharmacies','private_clinics','dentistry','accommodation','shopping','transport','economy','education','municipality','events','history','places','beaches','sports','about','restaurants'),true)) return false;
        if (in_array($topic,array('accommodation','shopping','transport','economy','education','municipality','events','history','places','beaches','sports','about','restaurants'),true) && !self::strict_new_topic_en_route($topic)) return false;
        if (!class_exists('HMT_Registry') || !class_exists('HMT_Central_Core')) return false;
        if (function_exists('is_admin') && is_admin()) return false;
        if (function_exists('is_main_query') && !is_main_query()) return false;
        if (function_exists('in_the_loop') && !in_the_loop()) return false;
        if (function_exists('is_preview') && is_preview()) return false;
        if (function_exists('is_feed') && is_feed()) return false;
        if (function_exists('is_embed') && is_embed()) return false;
        if (!self::test_site()) return false;
        if (!get_option(self::PREFIX.'enabled',false)) return false;
        if (!isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu'])) return false;
        if (sanitize_key(wp_unslash($_GET['hmt_konu'])) !== $topic) return false;
        $current=(int)get_queried_object_id();
        if (function_exists('get_the_ID') && (int)get_the_ID()!==$current) return false;
        $tr=(int)HMT_Registry::verified_page_id(self::EN_HEARING_PROVINCE,'tr');
        $en=(int)HMT_Registry::translation_id(self::EN_HEARING_PROVINCE,'tr');
        if ($current<=0 || $tr<=0 || $en<=0) return false;
        if ($current!==$en || $current===$tr) return false;
        if ($en!==self::EN_HEARING_PAGE_ID) return false;
        if (!function_exists('pll_get_post_language') || pll_get_post_language($current,'slug')!=='en') return false;
        if (in_array($topic,array('psychology','pharmacies','private_clinics','dentistry','accommodation','shopping','transport','economy','education','municipality','events','history','places','beaches','sports','about','restaurants'),true) && (!function_exists('pll_get_post') || $tr!==6984
            || pll_get_post_language($tr,'slug')!=='tr' || (int)pll_get_post($tr,'en')!==$en
            || (int)pll_get_post($en,'tr')!==$tr)) return false;
        $post=get_post($current);
        if (!$post || $post->post_type!=='page' || $post->post_status!=='publish' || $post->post_password!=='') return false;
        $context=HMT_Central_Core::normalize_context(self::EN_HEARING_PROVINCE,$topic,'en','verified');
        if (!is_array($context)) return false;
        if (($context['city'] ?? '')!==self::EN_HEARING_PROVINCE || ($context['topic'] ?? '')!==$topic || ($context['lang'] ?? '')!=='en') return false;
        return true;
    }
    /** Same scope for wp_enqueue_scripts, which runs outside the loop. */
    private static function en_medical_opticians_enqueue_scope($topic) {
        $topic=sanitize_key($topic);
        if (!in_array($topic,array('medical','opticians','psychology','pharmacies','private_clinics','dentistry','accommodation','shopping','transport','economy','education','municipality','events','history','places','beaches','sports','about','restaurants'),true)) return false;
        if (in_array($topic,array('accommodation','shopping','transport','economy','education','municipality','events','history','places','beaches','sports','about','restaurants'),true) && !self::strict_new_topic_en_route($topic)) return false;
        if (!class_exists('HMT_Registry') || !class_exists('HMT_Central_Core')) return false;
        if (function_exists('is_admin') && is_admin()) return false;
        if (function_exists('is_main_query') && !is_main_query()) return false;
        if (function_exists('is_preview') && is_preview()) return false;
        if (function_exists('is_feed') && is_feed()) return false;
        if (function_exists('is_embed') && is_embed()) return false;
        if (!self::test_site()) return false;
        if (!isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu'])) return false;
        if (sanitize_key(wp_unslash($_GET['hmt_konu'])) !== $topic) return false;
        $current=(int)get_queried_object_id();
        $tr=(int)HMT_Registry::verified_page_id(self::EN_HEARING_PROVINCE,'tr');
        $en=(int)HMT_Registry::translation_id(self::EN_HEARING_PROVINCE,'tr');
        if ($current<=0 || $tr<=0 || $en<=0 || $current!==$en || $current===$tr || $en!==self::EN_HEARING_PAGE_ID) return false;
        if (!function_exists('pll_get_post_language') || pll_get_post_language($current,'slug')!=='en') return false;
        if (in_array($topic,array('psychology','pharmacies','private_clinics','dentistry','accommodation','shopping','transport','economy','education','municipality','events','history','places','beaches','sports','about','restaurants'),true) && (!function_exists('pll_get_post') || $tr!==6984
            || pll_get_post_language($tr,'slug')!=='tr' || (int)pll_get_post($tr,'en')!==$en
            || (int)pll_get_post($en,'tr')!==$tr)) return false;
        $post=get_post($current);
        if (!$post || $post->post_type!=='page' || $post->post_status!=='publish' || $post->post_password!=='') return false;
        $context=HMT_Central_Core::normalize_context(self::EN_HEARING_PROVINCE,$topic,'en','verified');
        return is_array($context) && ($context['city'] ?? '')===self::EN_HEARING_PROVINCE
            && ($context['topic'] ?? '')===$topic && ($context['lang'] ?? '')==='en';
    }
    private static function inject_en_catalog($content,$topic) {
        if (!is_string($content) || $content==='' || !in_array($topic,array('holiday_planner','accommodation','shopping','transport','economy','education','municipality','events','history','places','beaches','sports','about','restaurants'),true)) return $content;
        if (strpos($content,'data-hmtcb-topic="'.esc_attr($topic).'"')!==false) return $content;
        $top=self::render(self::EN_HEARING_PROVINCE,$topic,'top','en');
        $bottom=self::render(self::EN_HEARING_PROVINCE,$topic,'bottom','en');
        if ($top==='' || $bottom==='') return $content;
        $top='<div class="hmtcb-topic-placement" data-hmtcb-topic="'.esc_attr($topic).'" data-hmtcb-placement="top">'.$top.'</div>';
        $bottom='<div class="hmtcb-topic-placement" data-hmtcb-topic="'.esc_attr($topic).'" data-hmtcb-placement="bottom">'.$bottom.'</div>';
        $work=preg_replace('~<aside\b[^>]*class=["\'][^"\']*\bhmtmotion__context-ad\b[^"\']*["\'][^>]*>.*?</aside>~is','',$content);
        if (!is_string($work)) $work=$content;
        $unused=false;
        $work=self::swap_legacy_section($work,'hmtfood__membership','',$unused);
        $hasTop=false;$hasBottom=false;
        $work=self::swap_legacy_section($work,'hmtfood__featured',$top,$hasTop);
        $work=self::swap_legacy_section($work,'hmtfood__secondary-showcase',$bottom,$hasBottom);
        if (!$hasTop && in_array($topic,array('holiday_planner','education','municipality','events','history','places','beaches','sports','about','restaurants'),true)) {
            // The original editorial templates inspect this banner outside the common guide.
            $cover = strpos($work,'hmtmotion__cover');
            $close = $cover !== false ? strpos($work,'</header>',$cover) : false;
            if ($close === false) return $content;
            $work = substr_replace($work,$top,$close + strlen('</header>'),0);
            $hasTop = true;
        }
        if (!$hasTop) {
            if (preg_match('~<section\b[^>]*\bid=["\']hmtip-topic-guide["\'][^>]*>~i',$work,$m,PREG_OFFSET_CAPTURE)) {
                $pos=$m[0][1]+strlen($m[0][0]);
                $work=substr_replace($work,$top,$pos,0);
                $hasTop=true;
            }
        }
        if (!$hasBottom) { $work=self::before_topic_footer($work,$bottom); $hasBottom=true; }
        return $hasTop && $hasBottom ? $work : $content;
    }
    /**
     * GÖREV 05 — EN Medikal injection. Original two-showcase medical layout preserved:
     * exactly one verified TOP + one verified BOTTOM, no duplicate, no other placement,
     * same swap/fallback discipline as the original Turkish medical path; texts localized.
     */
    private static function inject_en_medical($content) {
        if (!is_string($content) || $content==='') return $content;
        if (strpos($content,'data-hmtcb-topic="medical"')!==false) return $content;
        $top=self::render(self::EN_HEARING_PROVINCE,'medical','top','en');
        $bottom=self::render(self::EN_HEARING_PROVINCE,'medical','bottom','en');
        if ($top==='' || $bottom==='') return $content;
        $top='<div class="hmtcb-topic-placement" data-hmtcb-topic="medical" data-hmtcb-placement="top">'.$top.'</div>';
        $bottom='<div class="hmtcb-topic-placement" data-hmtcb-topic="medical" data-hmtcb-placement="bottom">'.$bottom.'</div>';
        $work=preg_replace('~<aside\b[^>]*class=["\'][^"\']*\bhmtmotion__context-ad\b[^"\']*["\'][^>]*>.*?</aside>~is','',$content);
        if (!is_string($work)) $work=$content;
        $unused=false;
        $work=self::swap_legacy_section($work,'hmtfood__membership','',$unused);
        $hasTop=false;$hasBottom=false;
        $work=self::swap_legacy_section($work,'hmtfood__featured',$top,$hasTop);
        $work=self::swap_legacy_section($work,'hmtfood__secondary-showcase',$bottom,$hasBottom);
        if (!$hasTop) {
            if (preg_match('~<section\b[^>]*\bid=["\']hmtip-topic-guide["\'][^>]*>~i',$work,$m,PREG_OFFSET_CAPTURE)) {
                $pos=$m[0][1]+strlen($m[0][0]);
                $work=substr_replace($work,$top,$pos,0);
                $hasTop=true;
            }
        }
        if (!$hasBottom) { $work=self::before_topic_footer($work,$bottom); $hasBottom=true; }
        if (!$hasTop || !$hasBottom) return $content;
        return $work;
    }
    private static function inject_en_pharmacies($content) {
        if (!is_string($content) || $content==='') return $content;
        if (strpos($content,'data-hmtcb-topic="pharmacies"')!==false) return $content;
        $top=self::render(self::EN_HEARING_PROVINCE,'pharmacies','top','en');
        $bottom=self::render(self::EN_HEARING_PROVINCE,'pharmacies','bottom','en');
        if ($top==='' || $bottom==='') return $content;
        $top='<div class="hmtcb-topic-placement" data-hmtcb-topic="pharmacies" data-hmtcb-placement="top">'.$top.'</div>';
        $bottom='<div class="hmtcb-topic-placement" data-hmtcb-topic="pharmacies" data-hmtcb-placement="bottom">'.$bottom.'</div>';
        $work=preg_replace('~<aside\b[^>]*class=["\'][^"\']*\bhmtmotion__context-ad\b[^"\']*["\'][^>]*>.*?</aside>~is','',$content);
        if (!is_string($work)) $work=$content;
        $unused=false;
        $work=self::swap_legacy_section($work,'hmtfood__membership','',$unused);
        $hasTop=false;$hasBottom=false;
        $work=self::swap_legacy_section($work,'hmtfood__featured',$top,$hasTop);
        $work=self::swap_legacy_section($work,'hmtfood__secondary-showcase',$bottom,$hasBottom);
        if (!$hasTop) {
            if (preg_match('~<section\b[^>]*\bid=["\']hmtip-topic-guide["\'][^>]*>~i',$work,$m,PREG_OFFSET_CAPTURE)) {
                $pos=$m[0][1]+strlen($m[0][0]);
                $work=substr_replace($work,$top,$pos,0);
                $hasTop=true;
            }
        }
        if (!$hasBottom) { $work=self::before_topic_footer($work,$bottom); $hasBottom=true; }
        if (!$hasTop || !$hasBottom) return $content;
        return $work;
    }
    /**
     * GÖREV 05 — EN Optikler injection. Original TOP banner only; no bottom showcase,
     * no duplicate, no page-top/after-footer addition; texts localized.
     */
    private static function inject_en_opticians($content) {
        if (!is_string($content) || $content==='') return $content;
        if (strpos($content,'data-hmtcb-topic="opticians"')!==false) return $content;
        $top=self::render(self::EN_HEARING_PROVINCE,'opticians','top','en');
        if ($top==='') return $content;
        $top='<div class="hmtcb-topic-placement" data-hmtcb-topic="opticians" data-hmtcb-placement="top">'.$top.'</div>';
        $work=preg_replace('~<aside\b[^>]*class=["\'][^"\']*\bhmtmotion__context-ad\b[^"\']*["\'][^>]*>.*?</aside>~is','',$content);
        if (!is_string($work)) $work=$content;
        $unused=false;
        $work=self::swap_legacy_section($work,'hmtfood__membership','',$unused);
        $hasTop=false;
        $work=self::swap_legacy_section($work,'hmtfood__featured',$top,$hasTop);
        // Optikler EN has no bottom showcase; remove the original secondary-showcase block.
        $work=self::swap_legacy_section($work,'hmtfood__secondary-showcase','',$unused);
        if (!$hasTop) {
            if (preg_match('~<section\b[^>]*\bid=["\']hmtip-topic-guide["\'][^>]*>~i',$work,$m,PREG_OFFSET_CAPTURE)) {
                $pos=$m[0][1]+strlen($m[0][0]);
                $work=substr_replace($work,$top,$pos,0);
                $hasTop=true;
            }
        }
        if (!$hasTop) return $content;
        return $work;
    }
    private static function inject_en_psychology($content) {
        if (!is_string($content) || $content==='') return $content;
        if (strpos($content,'data-hmtcb-topic="psychology"')!==false) return $content;
        $top=self::render(self::EN_HEARING_PROVINCE,'psychology','top','en');
        if ($top==='') return $content;
        $top='<div class="hmtcb-topic-placement" data-hmtcb-topic="psychology" data-hmtcb-placement="top">'.$top.'</div>';
        $work=preg_replace('~<aside\b[^>]*class=["\'][^"\']*\bhmtmotion__context-ad\b[^"\']*["\'][^>]*>.*?</aside>~is','',$content);
        if (!is_string($work)) $work=$content;
        $unused=false;
        $work=self::swap_legacy_section($work,'hmtfood__membership','',$unused);
        $hasTop=false;
        $work=self::swap_legacy_section($work,'hmtfood__featured',$top,$hasTop);
        // Psikoloji EN has no bottom showcase; remove the original secondary-showcase block.
        $work=self::swap_legacy_section($work,'hmtfood__secondary-showcase','',$unused);
        if (!$hasTop) {
            if (preg_match('~<section\b[^>]*\bid=["\']hmtip-topic-guide["\'][^>]*>~i',$work,$m,PREG_OFFSET_CAPTURE)) {
                $pos=$m[0][1]+strlen($m[0][0]);
                $work=substr_replace($work,$top,$pos,0);
                $hasTop=true;
            }
        }
        if (!$hasTop) return $content;
        return $work;
    }
    private static function inject_en_private_clinics($content) {
        if (!is_string($content) || $content==='') return $content;
        if (strpos($content,'data-hmtcb-topic="private_clinics"')!==false) return $content;
        $top=self::render(self::EN_HEARING_PROVINCE,'private_clinics','top','en');
        if ($top==='') return $content;
        $top='<div class="hmtcb-topic-placement" data-hmtcb-topic="private_clinics" data-hmtcb-placement="top">'.$top.'</div>';
        $work=preg_replace('~<aside\b[^>]*class=["\'][^"\']*\bhmtmotion__context-ad\b[^"\']*["\'][^>]*>.*?</aside>~is','',$content);
        if (!is_string($work)) $work=$content;
        $unused=false;
        $work=self::swap_legacy_section($work,'hmtfood__membership','',$unused);
        $hasTop=false;
        $work=self::swap_legacy_section($work,'hmtfood__featured',$top,$hasTop);
        // Private clinics EN has no bottom showcase; remove the original secondary-showcase block.
        $work=self::swap_legacy_section($work,'hmtfood__secondary-showcase','',$unused);
        if (!$hasTop) {
            if (preg_match('~<section\b[^>]*\bid=["\']hmtip-topic-guide["\'][^>]*>~i',$work,$m,PREG_OFFSET_CAPTURE)) {
                $pos=$m[0][1]+strlen($m[0][0]);
                $work=substr_replace($work,$top,$pos,0);
                $hasTop=true;
            }
        }
        if (!$hasTop) return $content;
        return $work;
    }
    private static function inject_en_dentistry($content) {
        if (!is_string($content) || $content==='') return $content;
        if (strpos($content,'data-hmtcb-topic="dentistry"')!==false) return $content;
        $top=self::render(self::EN_HEARING_PROVINCE,'dentistry','top','en');
        if ($top==='') return $content;
        $top='<div class="hmtcb-topic-placement" data-hmtcb-topic="dentistry" data-hmtcb-placement="top">'.$top.'</div>';
        $work=preg_replace('~<aside\b[^>]*class=["\'][^"\']*\bhmtmotion__context-ad\b[^"\']*["\'][^>]*>.*?</aside>~is','',$content);
        if (!is_string($work)) $work=$content;
        $unused=false;
        $work=self::swap_legacy_section($work,'hmtfood__membership','',$unused);
        $hasTop=false;
        $work=self::swap_legacy_section($work,'hmtfood__featured',$top,$hasTop);
        // Dentistry EN has no bottom showcase; remove the original secondary-showcase block.
        $work=self::swap_legacy_section($work,'hmtfood__secondary-showcase','',$unused);
        if (!$hasTop) {
            if (preg_match('~<section\b[^>]*\bid=["\']hmtip-topic-guide["\'][^>]*>~i',$work,$m,PREG_OFFSET_CAPTURE)) {
                $pos=$m[0][1]+strlen($m[0][0]);
                $work=substr_replace($work,$top,$pos,0);
                $hasTop=true;
            }
        }
        if (!$hasTop) return $content;
        return $work;
    }
    /**
     * EN hearing injection. Produces ONLY the verified top placement used by the
     * original Turkish hearing layout; the health renderer (PHP_INT_MAX) relocates
     * it inside the guide and preserves it. No bottom showcase, no page-top, no
     * after-footer fallback. CSS classes, IDs, order, images, reservation/status
     * rules are identical to the Turkish path; only texts are localized.
     */
    private static function inject_en_hearing($content) {
        if (!is_string($content) || $content==='') return $content;
        // Idempotency: a second filter run must not duplicate the central banner.
        if (strpos($content,'data-hmtcb-topic="'.self::EN_HEARING_TOPIC.'"')!==false) return $content;
        // Suppress the same legacy advertising blocks the Turkish path suppresses (rendered output only).
        $content=preg_replace('~<aside\b[^>]*class=["\'][^"\']*\bhmtmotion__context-ad\b[^"\']*["\'][^>]*>.*?</aside>~is','',$content);
        $unused=false;
        $content=self::swap_legacy_section($content,'hmtfood__membership','',$unused);
        $top=self::render(self::EN_HEARING_PROVINCE,self::EN_HEARING_TOPIC,'top','en');
        if ($top==='') return $content;
        $top='<div class="hmtcb-topic-placement" data-hmtcb-topic="'.esc_attr(self::EN_HEARING_TOPIC).'" data-hmtcb-placement="top">'.$top.'</div>';
        $hasTop=false;
        // Original slot on the Turkish hearing page; renderer keeps exactly one top placement.
        $content=self::swap_legacy_section($content,'hmtfood__featured',$top,$hasTop);
        // The original Core secondary showcase is not part of the approved hearing layout; never a second central banner.
        $content=self::swap_legacy_section($content,'hmtfood__secondary-showcase','',$unused);
        if (!$hasTop) {
            // Narrow fallback inside the guide only; never before the page header, never after footer.
            if (preg_match('~<section\b[^>]*\bid=["\']hmtip-topic-guide["\'][^>]*>~i',$content,$m,PREG_OFFSET_CAPTURE)) {
                $pos=$m[0][1]+strlen($m[0][0]);
                $content=substr_replace($content,$top,$pos,0);
            }
        }
        return $content;
    }
    public static function inject_zonguldak_topic($content) {
        if (!self::test_site() || is_admin() || !is_main_query() || !in_the_loop() || !get_option(self::PREFIX.'enabled',false)) return $content;
        if (!is_string($content)) return $content;
        // Separate, narrow verified-EN hearing scope. The existing Turkish path below is unchanged.
        // Only the verified EN page and the same topic; the health renderer then moves/preserves the top placement.
        if (self::en_hearing_scope()) {
            return self::inject_en_hearing($content);
        }
        // GÖREV 05 — separate narrow verified-EN Medikal/Optikler scopes; TR below unchanged; Hearing above unchanged.
        if (self::en_medical_opticians_scope('medical')) {
            return self::inject_en_medical($content);
        }
        if (self::en_medical_opticians_scope('opticians')) {
            return self::inject_en_opticians($content);
        }
        if (self::en_medical_opticians_scope('psychology')) {
            return self::inject_en_psychology($content);
        }
        if (self::en_medical_opticians_scope('pharmacies')) {
            return self::inject_en_pharmacies($content);
        }
        if (self::en_medical_opticians_scope('private_clinics')) {
            return self::inject_en_private_clinics($content);
        }
        if (self::en_medical_opticians_scope('dentistry')) {
            return self::inject_en_dentistry($content);
        }
        if (self::strict_new_topic_en_route('holiday_planner')) {
            return self::inject_en_catalog($content, 'holiday_planner');
        }
        foreach (array('accommodation','shopping','transport','economy','education','municipality','events','history','places','beaches','sports','about','restaurants') as $catalog_topic) {
            if (self::en_medical_opticians_scope($catalog_topic)) {
                return self::inject_en_catalog($content,$catalog_topic);
            }
        }
        if (!is_page(self::PAGE_ID)) return $content;
        $topic=isset($_GET['hmt_konu'])?sanitize_key(wp_unslash($_GET['hmt_konu'])):'';
        if (!$topic || !isset(self::TOPIC_BUSINESSES[$topic]) || !is_string($content))return $content;
        // Idempotency: never produce duplicate central banners when content is filtered twice.
        if (strpos($content,'data-hmtcb-topic="'.esc_attr($topic).'"')!==false) return $content;
        // The Core template also prints two standalone promotional ASIDEs. These
        // are advertisements, not planner controls or guide content. Suppress
        // only those legacy ad blocks in rendered output; do not alter Core data.
        $content=preg_replace('~<aside\b[^>]*class=["\'][^"\']*\bhmtmotion__context-ad\b[^"\']*["\'][^>]*>.*?</aside>~is','',$content);
        // Legacy membership/advertising sales panel is a third promotional
        // block on business-directory topics. The centralized design permits
        // exactly two topic showcase sections; leave the directory listings,
        // guide content and separate account/registration pages untouched.
        $unusedMembership=false;
        $content=self::swap_legacy_section($content,'hmtfood__membership','',$unusedMembership);

        $top=self::render('zonguldak',$topic,'top');
        $bottom=self::render('zonguldak',$topic,'bottom');
        if (!$top || !$bottom) return $content;
        $top='<div class="hmtcb-topic-placement" data-hmtcb-topic="'.esc_attr($topic).'" data-hmtcb-placement="top">'.$top.'</div>';
        $bottom='<div class="hmtcb-topic-placement" data-hmtcb-topic="'.esc_attr($topic).'" data-hmtcb-placement="bottom">'.$bottom.'</div>';
        $hasTop=false;$hasBottom=false;
        $content=self::swap_legacy_section($content,'hmtfood__featured',$top,$hasTop);
        $content=self::swap_legacy_section($content,'hmtfood__secondary-showcase',$bottom,$hasBottom);
        // Other topic templates do not have legacy ad sections. Add the same two
        // central groups immediately after the topic cover and before the footer.
        if (!$hasTop) {
            $start=strpos($content,'hmtmotion__cover');
            $close=$start!==false?strpos($content,'</header>',$start):false;
            if ($close!==false) $content=substr_replace($content, '</header>'.$top,$close,strlen('</header>'));
            else $content=$top.$content;
        }
        if (!$hasBottom) $content=self::before_topic_footer($content,$bottom);
        return $content;
    }
    public static function enqueue() {
        if (!self::test_site()) return;
        if (!get_option(self::PREFIX.'enabled',false)) return;
        // Same banner.css, same narrow scope; CSS is loaded only where the banner can render.
        if ((class_exists('HMT_Shell_Cities') && HMT_Shell_Cities::language(get_queried_object_id()))
            || is_page(self::PAGE_ID) || self::en_home_scope() || self::en_hearing_enqueue_scope()
            || self::en_medical_opticians_enqueue_scope('medical')
            || self::en_medical_opticians_enqueue_scope('opticians')
            || self::en_medical_opticians_enqueue_scope('psychology')
            || self::en_medical_opticians_enqueue_scope('pharmacies')
            || self::en_medical_opticians_enqueue_scope('private_clinics')
            || self::en_medical_opticians_enqueue_scope('dentistry')
            || self::en_medical_opticians_enqueue_scope('accommodation')
            || self::en_medical_opticians_enqueue_scope('shopping')
            || self::en_medical_opticians_enqueue_scope('transport')
            || self::en_medical_opticians_enqueue_scope('economy')
            || self::en_medical_opticians_enqueue_scope('education')
            || self::en_medical_opticians_enqueue_scope('municipality')
            || self::en_medical_opticians_enqueue_scope('events')
            || self::en_medical_opticians_enqueue_scope('history')
            || self::en_medical_opticians_enqueue_scope('places')
            || self::en_medical_opticians_enqueue_scope('beaches')
            || self::en_medical_opticians_enqueue_scope('sports')
            || self::en_medical_opticians_enqueue_scope('about')
            || self::en_medical_opticians_enqueue_scope('restaurants')
            || self::strict_new_topic_en_route('holiday_planner')) {
            wp_enqueue_style('hmtcb-pilot',plugins_url('assets/banner.css',__FILE__),array(),self::VERSION);
            wp_enqueue_style('hmtcb-visual-06',plugins_url('assets/banner-visual-06.css',__FILE__),array('hmtcb-pilot'),'06.1');
            // Server-side insertion supplies exact placement; no browser moving script.
        }
    }
    public static function admin_menu() {
        add_menu_page('HMT Merkezi Banner','HMT Merkezi Banner','manage_options','hmtcb-pilot',array(__CLASS__,'admin_page'),'dashicons-images-alt2',57);
    }
    // Management only: registry is the single province source. No new front-end routes.
    private static function admin_provinces() {
        $out = array('turkiye'=>'Türkiye geneli');
        if (class_exists('HMT_Registry')) {
            foreach ((array)(HMT_Registry::catalog()['provinces'] ?? array()) as $slug=>$row) {
                if (is_string($slug) && sanitize_key($slug)===$slug && !empty($row['tr'])) $out[$slug]=(string)$row['tr'];
            }
        }
        if (!isset($out['zonguldak'])) $out['zonguldak']='Zonguldak';
        return $out;
    }
    private static function admin_topic_labels() {
        $labels=array('home'=>'Ana sayfa');
        $catalog=class_exists('HMT_Registry') ? (array)(HMT_Registry::catalog()['topics'] ?? array()) : array();
        foreach (self::TOPICS as $key) {
            if ($key==='home') continue;
            $labels[$key]=(string)($catalog[$key]['tr'] ?? $key);
        }
        return $labels;
    }
    private static function admin_scope_ready($province,$topic) {
        // Only existing verified groups are editable. Other cities can be browsed, not activated here.
        return self::test_site() && (($province==='turkiye' && $topic==='home') ||
            ($province==='zonguldak' && in_array($topic,self::TOPICS,true) && $topic!=='holiday_planner'));
    }
    private static function admin_string($source,$key,$default='') {
        return isset($source[$key]) && is_string($source[$key]) ? wp_unslash($source[$key]) : $default;
    }
    private static function admin_province_terms($province) {
        if ($province==='turkiye') return array();
        $terms=get_terms(array('taxonomy'=>'at_biz_dir-location','hide_empty'=>false,'lang'=>'',
            'parent'=>0,'slug'=>array($province,$province.'-en')));
        if (is_wp_error($terms) || !is_array($terms)) return array();
        $ids=array();
        foreach ($terms as $term) {
            if ((int)$term->parent!==0 || !in_array($term->slug,array($province,$province.'-en'),true)) continue;
            $ids[]=absint($term->term_id);
            if (function_exists('pll_get_term')) {
                foreach (array('tr','en') as $lang) {
                    $translated=absint(pll_get_term($term->term_id,$lang));
                    if ($translated) {
                        $t=get_term($translated,'at_biz_dir-location');
                        if ($t && !is_wp_error($t) && (int)$t->parent===0) $ids[]=$translated;
                    }
                }
            }
        }
        return array_values(array_unique(array_filter($ids)));
    }
    private static function admin_business_usable($id) {
        $p=$id ? get_post($id) : null;
        return $p && $p->post_type==='at_biz_dir' && $p->post_status==='publish' && empty($p->post_password) && !get_post_meta($id,'_hmt_listing_translation_source',true);
    }
    private static function admin_location_ok($id,$province) {
        if ($province==='turkiye') return true;
        $roots=self::admin_province_terms($province);
        if (!$roots) return false;
        $terms=wp_get_post_terms($id,'at_biz_dir-location',array('fields'=>'all'));
        if (is_wp_error($terms)) return false;
        foreach ($terms as $t) {
            $ancestors=array_map('absint',(array)get_ancestors($t->term_id,'at_biz_dir-location','taxonomy'));
            if (array_intersect($roots,array_merge(array((int)$t->term_id),$ancestors))) return true;
        }
        return false;
    }
    private static function admin_filters($province) {
        $rootids=self::admin_province_terms($province);
        $search=sanitize_text_field(self::admin_string($_GET,'business_search'));
        $fields=array('location_filter'=>'at_biz_dir-location','category_filter'=>'at_biz_dir-category');
        $choices=array();$selected=array();$tax=array();
        if ($rootids) $tax[]=array('taxonomy'=>'at_biz_dir-location','field'=>'term_id','terms'=>$rootids,'include_children'=>true);
        foreach ($fields as $field=>$taxonomy) {
            $terms=get_terms(array('taxonomy'=>$taxonomy,'hide_empty'=>true,'lang'=>'','orderby'=>'name','order'=>'ASC'));
            $choices[$field]=array();$selected[$field]=0;
            if (is_wp_error($terms) || !is_array($terms)) continue;
            foreach ($terms as $term) {
                if ($field==='location_filter' && $province!=='turkiye') {
                    if (!$rootids || !array_intersect($rootids,array_merge(array((int)$term->term_id),array_map('absint',(array)get_ancestors($term->term_id,$taxonomy,'taxonomy'))))) continue;
                }
                $parent=$term->parent ? get_term($term->parent,$taxonomy) : null;
                $choices[$field][(int)$term->term_id]=$parent && !is_wp_error($parent) ? $parent->name.' / '.$term->name : $term->name;
            }
            $tid=absint(self::admin_string($_GET,$field,'0'));
            if (isset($choices[$field][$tid])) {
                $selected[$field]=$tid;
                $tax[]=array('taxonomy'=>$taxonomy,'field'=>'term_id','terms'=>array($tid),'include_children'=>true);
            }
        }
        $args=array('post_type'=>'at_biz_dir','post_status'=>'publish','numberposts'=>100,'orderby'=>'title','order'=>'ASC',
            'fields'=>'ids','lang'=>'','suppress_filters'=>true,'has_password'=>false,
            'meta_query'=>array(array('key'=>'_hmt_listing_translation_source','compare'=>'NOT EXISTS')));
        if ($search!=='') $args['s']=$search;
        if ($tax) $args['tax_query']=array_merge(array('relation'=>'AND'),$tax);
        // A missing province term must never expose listings from a different city.
        $list=$province!=='turkiye' && !$rootids ? array() : get_posts($args);
        $list=array_values(array_unique(array_filter(array_map('absint',(array)$list),array(__CLASS__,'admin_business_usable'))));
        return array($search,$fields,$choices,$selected,$list);
    }
    public static function admin_page() {
        if (!current_user_can('manage_options')) return;
        $provinces=self::admin_provinces(); $topics=self::admin_topic_labels();
        $province=sanitize_key(self::admin_string($_GET,'province','zonguldak'));
        if (!isset($provinces[$province])) $province='zonguldak';
        $topic=sanitize_key(self::admin_string($_GET,'topic','home'));
        if (!isset($topics[$topic]) || $province==='turkiye') $topic='home';
        $editable=self::admin_scope_ready($province,$topic);
        list($search,$fields,$term_lists,$selected_filters,$list)=self::admin_filters($province);
        $health=array('medical','private_clinics','pharmacies','dentistry','psychology','opticians','hearing_aids');
        echo '<div class="wrap"><h1>HMT Merkezi Banner Yönetimi</h1><p>Mevcut Directorist ve merkezî kayıt kaynakları kullanılır. Arama ve filtreleme mevcut atamaları değiştirmez. Yeni iller için vitrin yayını bu ekrandan etkinleştirilmez.</p>';
        if (isset($_GET['updated'])) echo '<div class="notice notice-success"><p>Ayarlar kaydedildi.</p></div>';
        echo '<form method="get"><input type="hidden" name="page" value="hmtcb-pilot"><input type="hidden" name="lang" value="all"><label>Kapsam <select name="province">';
        foreach ($provinces as $slug=>$name) echo '<option value="'.esc_attr($slug).'" '.selected($province,$slug,false).'>'.esc_html($name).'</option>';
        echo '</select></label> <label>Konu <select name="topic"><option value="home" '.selected($topic,'home',false).'>Ana sayfa</option>';
        echo '<optgroup label="Ana konular">';
        foreach ($topics as $key=>$name) if ($key!=='home' && !in_array($key,$health,true)) echo '<option value="'.esc_attr($key).'" '.selected($topic,$key,false).'>'.esc_html($name).'</option>';
        echo '<option disabled>Sağlık &amp; Yaşam (ana konu; vitrin kapsamı henüz bağlı değil)</option></optgroup><optgroup label="Sağlık — alt konular">';
        foreach ($health as $key) if (isset($topics[$key])) echo '<option value="'.esc_attr($key).'" '.selected($topic,$key,false).'>'.esc_html($topics[$key]).'</option>';
        echo '</optgroup></select></label> <label>İşletme ara <input type="search" name="business_search" value="'.esc_attr($search).'"></label>';
        foreach ($fields as $field=>$taxonomy) {
            echo ' <label>'.esc_html($field==='location_filter'?'İl / ilçe':'İşletme kategorisi').' <select name="'.esc_attr($field).'"><option value="0">Tümü</option>';
            foreach ($term_lists[$field] as $id=>$label) echo '<option value="'.absint($id).'" '.selected($selected_filters[$field],$id,false).'>'.esc_html($label).'</option>';
            echo '</select></label>';
        }
        echo ' <button type="submit" class="button">Grubu Aç / Ara</button></form><p>'.esc_html(sprintf('%d işletme (arama başına en çok 100 sonuç). Kayıtlı atamalar filtre dışında da korunur. İşletme değişirse eski ödeme onayı ve tarihleri devralınmaz. Ücretli ve aylık tanıtım için gerçek ödeme/anlaşma onayı ve iki geçerli tarih gerekir.',count($list))).'</p>';
        if (!$editable) echo '<div class="notice notice-warning"><p>Bu kapsam salt okunur hazırlık görünümüdür. Tatil Planlayıcı ve henüz etkin olmayan şehirler değiştirilmez.</p></div>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmtcb_pilot_save"><input type="hidden" name="province" value="'.esc_attr($province).'"><input type="hidden" name="topic" value="'.esc_attr($topic).'">';
        wp_nonce_field('hmtcb_pilot_save');
        if ($province==='zonguldak' && $topic==='home') echo '<p><label><input type="checkbox" name="enabled" value="1" '.checked((bool)get_option(self::PREFIX.'enabled',false),true,false).'> Zonguldak ana sayfasında orta ve alt vitrinleri göster</label></p>';
        $positions=($province==='zonguldak' && $topic==='home')?array('middle'=>'Orta','bottom'=>'Alt'):array('top'=>'Üst','bottom'=>'Alt');
        foreach ($positions as $pos=>$label) {
            $g=self::group($province,$topic,$pos);
            echo '<h2>'.esc_html($label).' vitrin · 3 kart</h2><table class="widefat striped"><thead><tr><th>Kart</th><th>Directorist işletmesi</th><th>Alan türü</th><th>Ücretli tanıtım doğrulaması</th><th>Başlangıç</th><th>Bitiş</th></tr></thead><tbody>';
            for ($i=0;$i<3;$i++) {
                $v=isset($g[$i])?$g[$i]:array();$id=absint($v['id']??0);
                $ty=$i===0?'curated':($i===1?'sponsor':'monthly');
                $choices=$list;
                if ($id && !in_array($id,$choices,true)) array_unshift($choices,$id);
                $prefix='slot['.$pos.']['.$i.']';
                echo '<tr><td>'.($i+1).'</td><td><select name="'.esc_attr($prefix.'[id]').'"><option value="0" '.selected($id,0,false).'>— Boş —</option>';
                foreach ($choices as $lid) {
                    $label=get_the_title($lid);
                    if (!self::admin_business_usable($lid)) $label='Mevcut kayıt — durum kontrolü gerekli';
                    elseif (!in_array($lid,$list,true)) $label.=' — mevcut atama';
                    echo '<option value="'.absint($lid).'" '.selected($id,$lid,false).'>'.esc_html($label.' (#'.$lid.')').'</option>';
                }
                echo '</select></td><td>'.esc_html($i===0?'Hello My Seçkisi':($i===1?'Ücretli Tanıtım Alanı':'Aylık Tanıtım Alanı')).'</td>';
                echo '<td><input type="checkbox" name="'.esc_attr($prefix.'[verified]').'" value="1" '.checked(!empty($v['verified']),true,false).'></td><td><input type="date" name="'.esc_attr($prefix.'[start]').'" value="'.esc_attr($v['start']??'').'"></td><td><input type="date" name="'.esc_attr($prefix.'[end]').'" value="'.esc_attr($v['end']??'').'"></td></tr>';
            }
            echo '</tbody></table>';
        }
        if ($editable) submit_button('Merkezi Banner Ayarlarını Kaydet');
        echo '</form><p>Reklam rezervasyonları için mevcut <a href="'.esc_url(admin_url('admin.php?page=hmt-banner-takvimi')).'">HMT Reklam Takvimi</a> kullanılır.</p></div>';
    }
    public static function save() {
        if (!current_user_can('manage_options')) wp_die('Yetki yok');
        check_admin_referer('hmtcb_pilot_save');
        $province=sanitize_key(self::admin_string($_POST,'province'));
        $topic=sanitize_key(self::admin_string($_POST,'topic'));
        if (!isset(self::admin_provinces()[$province]) || !self::admin_scope_ready($province,$topic)) wp_die('Bu kapsam düzenlemeye açık değil.');
        $raw=isset($_POST['slot']) && is_array($_POST['slot']) ? wp_unslash($_POST['slot']) : array();
        $positions=($province==='zonguldak' && $topic==='home')?array('middle','bottom'):array('top','bottom');
        $groups=array();
        // Validate both groups in full before any write. Missing fields must not zero existing assignments.
        foreach ($positions as $pos) {
            $old=self::group($province,$topic,$pos);
            if (!isset($raw[$pos]) || !is_array($raw[$pos])) wp_die('Eksik vitrin bilgisi; kayıt yapılmadı.');
            $clean=array();
            for ($i=0;$i<3;$i++) {
                $r=$raw[$pos][$i]??null;
                if (!is_array($r) || !isset($r['id']) || !is_scalar($r['id']) || !ctype_digit((string)$r['id'])) wp_die('Eksik veya geçersiz işletme seçimi.');
                $id=absint($r['id']);$oldid=absint($old[$i]['id']??0);
                if ($id && (!self::admin_business_usable($id) || !self::admin_location_ok($id,$province))) {
                    if ($id!==$oldid) wp_die('İşletme yayımlanmış değil veya seçilen il ile eşleşmiyor.');
                    // Keep a legacy/invalid assigned row exactly as stored until explicitly changed.
                    $clean[]=$old[$i];continue;
                }
                $type=$i===0?'curated':($i===1?'sponsor':'monthly');
                $start=isset($r['start'])&&is_string($r['start'])?sanitize_text_field($r['start']):'';
                $end=isset($r['end'])&&is_string($r['end'])?sanitize_text_field($r['end']):'';
                $verified=$i>0 && $id && !empty($r['verified']);
                // Replacing the business cannot inherit a previous business's paid status.
                if ($id!==$oldid) {$verified=false;$start='';$end='';}
                if ($verified && !self::campaign_dates_valid($start,$end)) {
                    // An old malformed approval is left unchanged only when the row itself is unchanged.
                    if ($id===$oldid && !empty($old[$i]['verified']) && $start===($old[$i]['start']??'') && $end===($old[$i]['end']??'')) {
                        $clean[]=$old[$i];continue;
                    }
                    wp_die('Onaylı tanıtım için geçerli başlangıç ve bitiş tarihleri gerekli.');
                }
                $clean[]=array('id'=>$id,'type'=>$type,'verified'=>$verified,'start'=>$start,'end'=>$end);
            }
            $groups[$pos]=$clean;
        }
        foreach ($groups as $pos=>$rows) update_option(self::key($province,$topic,$pos),$rows,false);
        if ($province==='zonguldak' && $topic==='home') update_option(self::PREFIX.'enabled',!empty($_POST['enabled']),false);
        wp_safe_redirect(add_query_arg(array('page'=>'hmtcb-pilot','province'=>$province,'topic'=>$topic,'lang'=>'all','updated'=>1),admin_url('admin.php')));
        exit;
    }
}
register_activation_hook(__FILE__, static function() {
    if ((class_exists('HMT_Central_Core')
            && method_exists('HMT_Central_Core', 'staging_base_path')
            && HMT_Central_Core::staging_base_path() !== null) && get_option('hmtcb_v13_enabled', null) === null) {
        update_option('hmtcb_v13_enabled', true, false);
    }
});
HMT_Central_Banner_Pilot::init();
