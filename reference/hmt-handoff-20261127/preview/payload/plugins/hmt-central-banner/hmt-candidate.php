<?php
/**
 * Description: Merkezi il ve 21 konu vitrinleri. Eski konu reklam bloklarıyla tekil yer değiştirme; Directorist işletme ve görselleri. Yalnızca test kurulumu.
 * Version: 0.4.5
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
      'shopping'=>array(9220,9221,9222,9225,9155,9157),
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
        $home = function_exists('home_url') ? wp_parse_url(home_url('/'), PHP_URL_PATH) : '';
        return is_string($home) && strpos(rtrim($home, '/').'/', '/hmt-test/') === 0;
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
    private static function label($type) {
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
    private static function placement_label($index) {
        return $index===1 ? 'ÜCRETLİ TANITIM ALANI' : ($index===2 ? 'AYLIK TANITIM ALANI' : 'HELLO MY ÖNERİYOR');
    }
    public static function render($province,$topic,$position,$lang='tr') {
        $province=sanitize_key($province);$topic=sanitize_key($topic);$position=sanitize_key($position);
        if (!in_array($position,array('top','middle','bottom'),true)) return '';
        if ($province==='zonguldak' && $topic==='home' && $position==='top') return '';
        $rows=array_slice(self::group($province,$topic,$position),0,3);
        if (!$rows) return '';
        $en=$lang==='en' && $province==='zonguldak' && $topic==='home';
        $titles=$en ? array('middle'=>'Zonguldak Business Showcase','bottom'=>'More Businesses in Zonguldak')
            : array('middle'=>'Zonguldak İşletme Vitrini','bottom'=>'Zonguldak’tan Farklı İşletmeler');
        $copy=$en ? array(
            'heading'=>'HELLO MY TÜRKİYE · BUSINESS GUIDE',
            'lead'=>'Discover businesses in Zonguldak. If you own a listing, you can request to claim it.',
            'empty'=>'Showcase your business here',
            'empty_note'=>'Ask us about this placement.',
            'info'=>'Get information',
            'image_note'=>'Illustrative image',
            'business'=>'Business',
            'view'=>'View business',
            'claim'=>'Claim your business',
        ) : array(
            'heading'=>'HELLO MY TÜRKİYE · İŞLETME REHBERİ',
            'lead'=>'Zonguldak işletmelerini keşfedin; işletmenize ait kaydı sahiplenmek için başvurun.',
            'empty'=>'İşletmeniz burada yer alabilir',
            'empty_note'=>'Bu tanıtım alanıyla ilgili bilgi alabilirsiniz.',
            'info'=>'Bilgi Al',
            'image_note'=>'Temsili görsel',
            'business'=>'İşletme',
            'view'=>'İşletmeyi Gör',
            'claim'=>'İşletmeni Sahiplen',
        );
        $title=($topic==='home' && $province==='zonguldak') ? $titles[$position] : 'Yerel İşletme Seçkisi';
        $out='<section class="hmtcb-zone hmtcb-zone--'.esc_attr($position).'" data-hmtcb-position="'.esc_attr($position).'" aria-label="'.esc_attr($title).'">';
        $out.='<div class="hmtcb-zone-head"><span>'.esc_html($copy['heading']).'</span><h2>'.esc_html($title).'</h2><p>'.esc_html($copy['lead']).'</p></div><div class="hmtcb-grid">';
        foreach($rows as $i=>$row) {
            $id=absint(isset($row['id'])?$row['id']:0);
            $kind=$i===1?'sponsor':($i===2?'monthly':'curated');
            $verified=!empty($row['verified']);
            $start=isset($row['start'])?$row['start']:'';
            $end=isset($row['end'])?$row['end']:'';
            $paid_active=self::curated($kind,$verified,$start,$end);
            // A business without verified payment remains an HMT editorial selection,
            // even when shown in a future paid or monthly advertising slot.
            $badge=self::placement_label($i);
            if ($en) {
                $badge=$i===0 ? 'HELLO MY RECOMMENDS' : ($paid_active ? ($i===1 ? 'SPONSORED PROMOTION' : 'MONTHLY SPONSORED PROMOTION') : 'PROMOTION PLACEMENT');
                if ($topic === 'home' && $province === 'zonguldak' && $badge === 'PROMOTION PLACEMENT') {
                    $badge = $i === 1 ? 'PAID PROMOTION PLACEMENT' : 'MONTHLY PROMOTION PLACEMENT';
                }
            }
            $slot=$badge;
            $post=$id?get_post($id):null;
            if (!$post || $post->post_type!=='at_biz_dir' || $post->post_status!=='publish') {
                $out.='<article class="hmtcb-card hmtcb-card--empty"><span class="hmtcb-badge">'.esc_html($slot).'</span><div class="hmtcb-media hmtcb-media--empty">✦</div><div class="hmtcb-body"><h3>'.esc_html($copy['empty']).'</h3><p>'.esc_html($copy['empty_note']).'</p><a class="hmtcb-link" href="'.esc_url(home_url('/iletisim/')).'">'.esc_html($copy['info']).'</a></div></article>';
                continue;
            }
            $category=self::terms($id,'at_biz_dir-category');
            $district=self::terms($id,'at_biz_dir-location');
            $found=self::find_directorist_image($id);
            $image=isset($found[0])?$found[0]:'';
            $illustrative=!empty($found[1]);
            // Only media actually associated with this Directorist listing are used.
            $out.='<article class="hmtcb-card"><div class="hmtcb-tag-stack"><span class="hmtcb-badge">'.esc_html($badge).'</span></div>';
            if ($image) {
                $alt=$illustrative ? $category.' sektörünü temsil eden görsel; '.get_the_title($id).' işletmesine ait fotoğraf değildir' : get_the_title($id).' işletme görseli';
                if ($en) {
                    $alt=$illustrative ? 'Illustrative image. It does not show '.get_the_title($id).'.' : 'Image for '.get_the_title($id);
                }
                $out.='<div class="hmtcb-media"><img loading="lazy" decoding="async" alt="'.esc_attr($alt).'" src="'.esc_url($image).'">';

                if ($illustrative) $out.='<span class="hmtcb-image-note">'.esc_html($copy['image_note']).'</span>';
                $out.='</div>';
            } else {
                $out.='<div class="hmtcb-media hmtcb-media--empty" aria-hidden="true">'.self::symbol($category).'</div>';
            }
            $display_category=$category;
            if ($en && $province==='zonguldak' && $topic==='home') {
                $labels=[
                    'Özel Klinikler'=>'Private Clinics',
                    'Ekonomi & OSB'=>'Economy & Industrial Zones',
                    'Eczaneler'=>'Pharmacies',
                    'Ulaşım'=>'Transport',
                    'Konaklama'=>'Accommodation',
                    'Restoranlar'=>'Restaurants',
                ];
                $category_key=html_entity_decode($category, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $display_category=$labels[$category_key]??$category;
            }
            $out.='<div class="hmtcb-body"><p class="hmtcb-type">'.esc_html($display_category?$display_category:$copy['business']).'</p><h3>'.esc_html(get_the_title($id)).'</h3>';
            if ($district) $out.='<p class="hmtcb-location">'.esc_html($district).'</p>';

            $out.='<div class="hmtcb-actions"><a class="hmtcb-link" href="'.esc_url(get_permalink($id)).'">'.esc_html($copy['view']).'</a>';
            $out.='<a class="hmtcb-claim" href="'.esc_url(home_url('/isletme-sahiplen-basvuru/')).'">'.esc_html($copy['claim']).'</a></div></div></article>';
        }
        $out.='</div></section>';
        return $out;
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
    public static function inject_zonguldak($content) {
        if (!self::test_site() || is_admin() || !is_main_query() || !in_the_loop() || !get_option(self::PREFIX.'enabled',false)) return $content;
        $lang=self::home_english() ? 'en' : 'tr';
        if ($lang==='tr' && !is_page(self::PAGE_ID)) return $content;
        // CRITICAL: the province page and all 21 topics share WP page #6984.
        // Never inject the homepage zones on a topic route.
        if (isset($_GET['hmt_konu']) && sanitize_key(wp_unslash($_GET['hmt_konu']))!=='') return $content;
        if (!is_string($content) || strpos($content,'data-hmtcb-position')!==false) return $content;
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
    public static function inject_zonguldak_topic($content) {
        if (!self::test_site() || is_admin() || !is_page(self::PAGE_ID) || !is_main_query() || !in_the_loop() || !get_option(self::PREFIX.'enabled',false)) return $content;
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
    private static function home_english() {
        return function_exists('hmth_language') && hmth_language()==='en';
    }
    public static function enqueue() {
        if (!self::test_site()) return;
        if ((is_page(self::PAGE_ID) || self::home_english()) && get_option(self::PREFIX.'enabled',false)) {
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
    $path = wp_parse_url(home_url('/'), PHP_URL_PATH);
    if (is_string($path) && strpos(rtrim($path, '/').'/', '/hmt-test/') === 0 && get_option('hmtcb_v13_enabled', null) === null) {
        update_option('hmtcb_v13_enabled', true, false);
    }
});
HMT_Central_Banner_Pilot::init();
