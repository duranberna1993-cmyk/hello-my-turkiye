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
    public static function render($province,$topic,$position,$lang=null) {
        $province=sanitize_key($province);$topic=sanitize_key($topic);$position=sanitize_key($position);
        if (!in_array($position,array('top','middle','bottom'),true)) return '';
        if ($province==='zonguldak' && $topic==='home' && $position==='top') return '';
        $national_lang = $province === 'turkiye' && $topic === 'home' && in_array($position, array('top', 'bottom'), true)
            && self::test_site() && class_exists('HMT_Shell_Cities')
            ? HMT_Shell_Cities::language(get_queried_object_id()) : '';
        if ($province === 'turkiye' && !$national_lang) return '';
        $rows=array_slice(self::group($province,$topic,$position),0,3);
        if ($national_lang) $rows=array_pad($rows,3,array());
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
        $out='<section class="hmtcb-zone hmtcb-zone--'.esc_attr($position).'" data-hmtcb-position="'.esc_attr($position).'" aria-label="'.esc_attr($title).'">';
        $out.='<div class="hmtcb-zone-head'.($national_lang?' hmt-dc-food-heading':'').'"><span>'.esc_html($strings['kicker']).'</span><h2>'.esc_html($title).'</h2><p>'.esc_html($strings['intro']).'</p></div><div class="hmtcb-grid">';
        foreach($rows as $i=>$row) {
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
            $post=$id?get_post($id):null;
            if (!$post || $post->post_type!=='at_biz_dir' || $post->post_status!=='publish') {
                $empty_url=self::empty_contact_url($en ? 'en' : 'tr');
                $empty_label=$strings['empty_link'];
                if ($national_lang && $i === 0 && class_exists('HMT_IP_Motion_City')) {
                    $business=HMT_IP_Motion_City::business_pages($national_lang);
                    $empty_url=$business['add']['url'];
                    $empty_label=$business['add']['label'];
                }
                if ($national_lang) {
                    $names=$en ? array('Independent café and bookshop','Regional kitchen','Small-group travel studio')
                        : array('Bağımsız kafe ve kitapçı','Yöresel mutfak','Küçük grup gezi atölyesi');
                    $sample=$en ? 'SAMPLE BUSINESS' : 'ÖRNEK İŞLETME';
                    $copy=$en ? 'Illustrative listing. This space is available.' : 'Örnek tanıtım kartı. Bu alan başvuruya açıktır.';
                    $motifs=array('tea','sofra','route');
                    $illustration=plugins_url('assets/ornaments/'.$motifs[$i].'.svg',WP_PLUGIN_DIR.'/hmt-design-center/hmt-design-center.php');
                    $out.='<article class="hmtcb-card hmtcb-card--empty hmtcb-card--sample"><span class="hmtcb-badge">'.esc_html($sample).'</span><div class="hmtcb-media"><img loading="lazy" decoding="async" alt="" src="'.esc_url($illustration).'"></div><div class="hmtcb-body"><h3>'.esc_html($names[$i]).'</h3><p>'.esc_html($copy).'</p><a class="hmtcb-link" href="'.esc_url($empty_url).'">'.esc_html($empty_label).'</a></div></article>';
                    continue;
                }
                $out.='<article class="hmtcb-card hmtcb-card--empty"><span class="hmtcb-badge">'.esc_html($slot).'</span><div class="hmtcb-media hmtcb-media--empty">✦</div><div class="hmtcb-body"><h3>'.esc_html($strings['empty_title']).'</h3><p>'.esc_html($strings['empty_text']).'</p><a class="hmtcb-link" href="'.esc_url($empty_url).'">'.esc_html($empty_label).'</a></div></article>';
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
            $out.='<article class="hmtcb-card"><div class="hmtcb-tag-stack"><span class="hmtcb-badge">'.esc_html($badge).'</span></div>';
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
                $out.='<div class="hmtcb-media hmtcb-media--empty" aria-hidden="true">'.self::symbol($category).'</div>';
            }
            $out.='<div class="hmtcb-body"><p class="hmtcb-type">'.esc_html($display_category).'</p><h3>'.esc_html(get_the_title($id)).'</h3>';
            if ($district) $out.='<p class="hmtcb-location">'.esc_html($district).'</p>';

            $detail = get_permalink($id);
            $detail_language = '';
            if ($en && $topic==='holiday_planner') {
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
                    if ($card) {
                        $detail = $card;
                    } elseif (function_exists('pll_get_post_language') && pll_get_post_language($id, 'slug') === 'tr') {
                        $detail_language = ' hreflang="tr"';
                    }
                }
            }
            $out.='<div class="hmtcb-actions"><a class="hmtcb-link" href="'.esc_url($detail).'"'.$detail_language.'>'.esc_html($strings['view_business']).'</a>';
            $out.=self::claim_link($id,$en ? 'en' : 'tr',$strings['claim_business'],$with_listing_id).'</div></div></article>';
        }
        $out.='</div></section>';
        return $out;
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
            // Server-side insertion supplies exact placement; no browser moving script.
        }
    }
    public static function admin_menu() {
        add_menu_page('HMT Merkezi Banner','HMT Merkezi Banner','manage_options','hmtcb-pilot',array(__CLASS__,'admin_page'),'dashicons-images-alt2',57);
    }
    public static function admin_page() {
        if (!current_user_can('manage_options')) return;
        $province = isset($_GET['province']) ? sanitize_key(wp_unslash($_GET['province'])) : 'zonguldak';
        $topic = isset($_GET['topic']) ? sanitize_key(wp_unslash($_GET['topic'])) : 'home';
        if (!in_array($topic,self::TOPICS,true)) $topic='home';
        if ($province==='') $province='zonguldak';
        $list = get_posts(array('post_type'=>'at_biz_dir','post_status'=>'publish','numberposts'=>100,'orderby'=>'title','order'=>'ASC','fields'=>'ids'));
        echo '<div class="wrap"><h1>HMT Merkezi Banner Yönetimi · Pilot v'.esc_html(self::VERSION).'</h1><p>İşletme görselleri Directorist kayıtlarına bağlı gerçek fotoğraflardan veya temsili kategori çizimlerinden okunur. Zonguldak ana sayfasında orta ve alt vitrin bulunur; ikinci kart ücretli tanıtım, üçüncü kart aylık tanıtım alanıdır.</p>';
        if (isset($_GET['updated'])) echo '<div class="notice notice-success"><p>Ayarlar kaydedildi.</p></div>';
        echo '<form method="get"><input type="hidden" name="page" value="hmtcb-pilot"><label>İl (slug) <input name="province" value="'.esc_attr($province).'" pattern="[a-z0-9-]+"></label> <label>Konu <select name="topic">';
        foreach (self::TOPICS as $t) echo '<option value="'.esc_attr($t).'" '.selected($topic,$t,false).'>'.esc_html($t).'</option>';
        echo '</select></label> <button type="submit" class="button">Grubu Aç</button></form><hr>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmtcb_pilot_save"><input type="hidden" name="province" value="'.esc_attr($province).'"><input type="hidden" name="topic" value="'.esc_attr($topic).'">';
        wp_nonce_field('hmtcb_pilot_save');
        if ($province==='zonguldak' && $topic==='home') echo '<p><label><input type="checkbox" name="enabled" value="1" '.checked((bool)get_option(self::PREFIX.'enabled',false),true,false).'> Zonguldak ana sayfasında orta ve alt iki vitrini aç (yalnızca /hmt-test)</label></p>';
        foreach (($province==='zonguldak' && $topic==='home')?array('middle'=>'Orta','bottom'=>'Alt'):array('top'=>'Üst','bottom'=>'Alt') as $pos=>$label) {
            $g = self::group($province,$topic,$pos);
            echo '<h2>'.esc_html($label).' vitrin · 3 kart</h2><table class="widefat striped"><thead><tr><th>Kart</th><th>Directorist işletmesi</th><th>Reklam alanı türü</th><th>Ücretli tanıtım doğrulaması (yalnızca gerçek sözleşme/ödeme varsa)</th><th>Başlangıç</th><th>Bitiş</th></tr></thead><tbody>';
            for($i=0;$i<3;$i++) {
                $v=isset($g[$i])?$g[$i]:array();
                $id=absint(isset($v['id'])?$v['id']:0);
                $ty=$i===0?'curated':($i===1?'sponsor':'monthly');
                echo '<tr><td>'.($i+1).'</td><td><select name="slot['.esc_attr($pos).']['.$i.'][id]"><option value="0">— Boş —</option>';
                foreach($list as $lid) echo '<option value="'.absint($lid).'" '.selected($id,$lid,false).'>'.esc_html(get_the_title($lid)).' (#'.absint($lid).')</option>';
                echo '</select></td><td><select name="slot['.esc_attr($pos).']['.$i.'][type]">';
                foreach(array($ty=>($i===0?'Hello My Seçkisi':($i===1?'Ücretli Tanıtım Alanı':'Aylık Tanıtım Alanı'))) as $t=>$name) echo '<option value="'.esc_attr($t).'" '.selected($ty,$t,false).'>'.esc_html($name).'</option>';
                echo '</select></td><td><input type="checkbox" name="slot['.esc_attr($pos).']['.$i.'][verified]" value="1" '.checked(!empty($v['verified']),true,false).'></td><td><input type="date" name="slot['.esc_attr($pos).']['.$i.'][start]" value="'.esc_attr(isset($v['start'])?$v['start']:'').'"></td><td><input type="date" name="slot['.esc_attr($pos).']['.$i.'][end]" value="'.esc_attr(isset($v['end'])?$v['end']:'').'"></td></tr>';
            }
            echo '</tbody></table>';
        }
        submit_button('Merkezi Banner Ayarlarını Kaydet');
        echo '</form><p><strong>Önizleme kısa kodu:</strong> <code>[hmt_merkezi_vitrin province="'.esc_attr($province).'" topic="'.esc_attr($topic).'" position="middle"]</code></p></div>';
    }
    public static function save() {
        if (!current_user_can('manage_options')) wp_die('Yetki yok');
        check_admin_referer('hmtcb_pilot_save');
        $province = isset($_POST['province'])?sanitize_key(wp_unslash($_POST['province'])):'zonguldak';
        $topic=isset($_POST['topic'])?sanitize_key(wp_unslash($_POST['topic'])):'home';
        if (!in_array($topic,self::TOPICS,true) || !$province) wp_die('Geçersiz grup');
        $raw=isset($_POST['slot'])&&is_array($_POST['slot'])?wp_unslash($_POST['slot']):array();
        foreach(($province==='zonguldak' && $topic==='home')?array('middle','bottom'):array('top','bottom') as $pos) {
            $rows=isset($raw[$pos])&&is_array($raw[$pos])?$raw[$pos]:array();
            $clean=array();
            for($i=0;$i<3;$i++) {
                $r=isset($rows[$i])&&is_array($rows[$i])?$rows[$i]:array();
                $id=absint(isset($r['id'])?$r['id']:0);
                $post=$id?get_post($id):null;
                if(!$post||$post->post_type!=='at_biz_dir'||$post->post_status!=='publish')$id=0;
                $type=$i===0?'curated':($i===1?'sponsor':'monthly');
                $start=isset($r['start'])?sanitize_text_field($r['start']):'';
                $end=isset($r['end'])?sanitize_text_field($r['end']):'';
                $clean[]=array('id'=>$id,'type'=>$type,'verified'=>($i>0 && !empty($r['verified'])),'start'=>$start,'end'=>$end);
            }
            update_option(self::key($province,$topic,$pos),$clean,false);
        }
        if ($province==='zonguldak'&&$topic==='home') update_option(self::PREFIX.'enabled',!empty($_POST['enabled']),false);
        wp_safe_redirect(add_query_arg(array('page'=>'hmtcb-pilot','province'=>$province,'topic'=>$topic,'updated'=>1),admin_url('admin.php')));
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
