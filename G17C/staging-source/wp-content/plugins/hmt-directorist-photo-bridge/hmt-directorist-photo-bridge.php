<?php
/**
 * Plugin Name: HMT Directorist Fotoğraf Bağlayıcı - Zonguldak Pilot
 * Description: Yalnızca /hmt-test/ içindeki Zonguldak konu sayfalarında eski işletme çizimlerini, seçilmiş Directorist işletmesinin medya kaydıyla değiştirir. İşletme/Tatil Planlayıcı verilerini değiştirmez.
 * Version: 0.2.5
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) { exit; }
final class HMT_Zonguldak_Directorist_Photo_Bridge_020 {
    private const SELECTED = array(
        9153,9155,9156,9157,9166,9172,9173,9174,9175,9176,
        9193,9194,9195,9196,9197,9199,9200,9201,9202,9203,9204,
        9205,9206,9207,9208,9209,9210,9211,9212,9213,9214,9215,
        9216,9217,9218,9219,9220,9221,9222,9223,9224,9225
    );
    public static function on_test_site() {
        return class_exists('HMT_Central_Core')
            && method_exists('HMT_Central_Core', 'staging_base_path')
            && HMT_Central_Core::staging_base_path() !== null;
    }
    private static function on_zonguldak() {
        if (!self::on_test_site() || is_admin() || !is_main_query()) return false;
        if (is_page(6984)) return true;
        // Selected enhanced Directorist detail pages use the HMT detail layout.
        // Replace only their legacy zng-NNN illustration with their own attached media.
        if (is_singular('at_biz_dir')) {
            return in_array(absint(get_queried_object_id()), self::SELECTED, true);
        }
        $id = absint(get_queried_object_id());
        if (!$id) return false;
        $ancestors = get_post_ancestors($id);
        return is_array($ancestors) && in_array(6984, array_map('absint', $ancestors), true);
    }
    private static function illustrative($id) {
        $id = absint($id);
        if (!$id) return false;
        $text = (string) get_post_meta($id, '_wp_attachment_image_alt', true);
        $post = get_post($id);
        if ($post) $text .= ' ' . (string) $post->post_title . ' ' . (string) $post->post_content;
        return stripos($text,'temsili') !== false || stripos($text,'yapay zek') !== false;
    }
    private static function image_id($listing_id) {
        foreach (array('_listing_prv_img', '_listing_img', 'atbdp_featured_image', '_atbdp_featured_image') as $key) {
            $value = get_post_meta($listing_id,$key,true);
            if (is_array($value)) $value = reset($value);
            if (is_array($value)) $value = $value['id'] ?? 0;
            if (is_numeric($value) && wp_attachment_is_image(absint($value))) return absint($value);
        }
        $uploads = get_children(array('post_parent'=>$listing_id,'post_type'=>'attachment','post_mime_type'=>'image','numberposts'=>30,'orderby'=>'date','order'=>'ASC','fields'=>'ids'));
        if ($uploads) foreach($uploads as $image_id) if (wp_attachment_is_image($image_id)) return absint($image_id);
        return 0;
    }
    private const NUMBERS = array(
        1=>9153, 3=>9155, 4=>9156, 5=>9157, 14=>9166,
        21=>9172, 22=>9173, 23=>9174, 24=>9175, 25=>9176,
        41=>9193, 42=>9194, 43=>9195, 44=>9196, 45=>9197,
        47=>9199, 48=>9200, 49=>9201, 50=>9202, 51=>9203,
        52=>9204, 53=>9205, 54=>9206, 55=>9207, 56=>9208,
        57=>9209, 58=>9210, 59=>9211, 60=>9212, 61=>9213,
        62=>9214, 63=>9215, 64=>9216, 65=>9217, 66=>9218,
        67=>9219, 68=>9220, 69=>9221, 70=>9222, 71=>9223,
        72=>9224, 73=>9225
    );
    public static function selected_detail_photo($listing_id) {
        if (!in_array((int) $listing_id, self::SELECTED, true)) return array();
        $image_id = self::image_id((int) $listing_id);
        $url = $image_id ? wp_get_attachment_image_url($image_id, 'medium_large') : false;
        return $url ? array('url' => $url, 'illustrative' => self::illustrative($image_id)) : array();
    }
    private static function mapping($content) {
        $map = array();
        if (!preg_match_all('~/zonguldak-business-art/zng-(\d{1,3})\.webp~i',$content,$numbers)) return $map;
        $indexes=array_unique(array_map('intval',$numbers[1]));
        foreach ($indexes as $number) {
            if (!isset(self::NUMBERS[$number])) continue;
            $id = self::NUMBERS[$number];
            $post = get_post($id);
            if (!$post || $post->post_type !== 'at_biz_dir' || $post->post_status !== 'publish') continue;
            $photo_id = self::image_id($id);
            if (!$photo_id) continue;
            $url = wp_get_attachment_image_url($photo_id,'medium_large');
            if (!$url) continue;
            $map[$number] = array('url'=>$url,'title'=>get_the_title($id),'illustrative'=>self::illustrative($photo_id));
        }
        return $map;
    }
    public static function replace_legacy_images($content) {
        if (!is_string($content) || strpos($content,'/zonguldak-business-art/zng-') === false) return $content;
        $map = self::mapping($content);
        if (!$map) return $content;
        return preg_replace_callback('~<img\b[^>]*\ssrc\s*=\s*["\'][^"\']*/zonguldak-business-art/zng-(\d{1,3})\.webp["\'][^>]*>~i',
          static function($m) use ($map) {
            $index=(int)$m[1];
            if (!isset($map[$index])) return $m[0];
            $row=$map[$index];
            $tag=preg_replace('~\ssrc\s*=\s*["\'][^"\']*["\']~i',' src="'.esc_url($row['url']).'"',$m[0],1);
            $tag=preg_replace('~\s+srcset\s*=\s*["\'][^"\']*["\']~i','',$tag);
            $tag=preg_replace('~\s+data-fallback\s*=\s*["\'][^"\']*["\']~i','',$tag);
            $alt=$row['title'].($row['illustrative'] ? ' - temsili kategori görseli; gerçek işletme fotoğrafı değildir' : ' - işletme fotoğrafı');
            if (preg_match('~\s+alt\s*=\s*["\'][^"\']*["\']~i',$tag)) {
                $tag=preg_replace('~\s+alt\s*=\s*["\'][^"\']*["\']~i',' alt="'.esc_attr($alt).'"',$tag,1);
            } else {
                $tag=preg_replace('~<img\b~i','<img alt="'.esc_attr($alt).'"',$tag,1);
            }
            return $tag;
          },$content);
    }
    public static function internal_preview($atts) {
        if (!current_user_can('manage_options')) return '';
        $id=isset($atts['id'])?absint($atts['id']):9199;
        $idx=array_search($id,self::NUMBERS,true);
        if (!$idx) return '';
        $html='<img src="'.esc_url(home_url('/wp-content/plugins/hmt-central-core/modules/integrated-pilot/assets/zonguldak-business-art/zng-'.sprintf('%03d',$idx).'.webp')).'" alt="test">';
        return self::replace_legacy_images($html);
    }
    private static function topic_photo_url($key) {
        $photos = array(
            'holiday_planner'=>9273, 'events'=>9266, 'restaurants'=>9132,
            'accommodation'=>9255, 'transport'=>9302, 'shopping'=>9278, 'about'=>9262,
            'medical'=>9286, 'pharmacies'=>9290, 'private_clinics'=>9259,
            'dentistry'=>9261, 'psychology'=>9294, 'opticians'=>9295,
            'hearing_aids'=>9297, 'economy'=>9267, 'sports'=>9138
        );
        if (isset($photos[$key])) {
            $url=wp_get_attachment_image_url($photos[$key],'medium_large');
            if ($url) return $url;
        }
        $assets=array(
            'places'=>'places.webp', 'beaches'=>'beaches.webp',
            'history'=>'history.webp', 'education'=>'about.webp',
            'municipality'=>'liman.webp'
        );
        $file=isset($assets[$key])?$assets[$key]:'about.webp';
        return home_url('/wp-content/plugins/hmt-central-core/modules/integrated-pilot/assets/zonguldak-hmt-original/'.$file);
    }
    private static function visual_topic_section($content) {
        if (strpos($content,'id="hmtip-topics"')===false || strpos($content,'İhtiyacınıza göre Zonguldak rehberi')===false) return $content;
        if (!preg_match('~<section\\b[^>]*\\bid="hmtip-topics"[^>]*>~i',$content,$hit,PREG_OFFSET_CAPTURE)) return $content;
        $start=$hit[0][1]; $begin=$start+strlen($hit[0][0]);
        $after=substr($content,$begin);
        if (!preg_match_all('~</?section\\b[^>]*>~i',$after,$sections,PREG_OFFSET_CAPTURE)) return $content;
        $depth=1;$end=0;
        foreach($sections[0] as $match) {
            $tag=$match[0];
            if (stripos($tag,'</section')===0) $depth--; else $depth++;
            if ($depth===0) {$end=$begin+$match[1]+strlen($tag);break;}
        }
        if (!$end) return $content;
        $old=substr($content,$start,$end-$start);
        if (!preg_match_all('~<article\\b[^>]*\\bid="hmtip-topic-([a-z_]+)"[^>]*>([\\s\\S]*?)</article>~i',$old,$cards,PREG_SET_ORDER) || count($cards)!==21) return $content;
        $out='<section id="hmtip-topics" class="hmt-z-topicnav" aria-label="Zonguldak 21 konuya göz at">';
        $out.='<span class="hmt-z-topicnav__eyebrow">KEŞFETMEYE DEVAM ET</span>';
        $out.='<h2 class="hmt-z-topicnav__title">21 konuya göz at</h2>';
        $out.='<p class="hmt-z-topicnav__sub">Gezilecek yerlerden yerel lezzetlere, ulaşımdan günlük yaşam hizmetlerine kadar Zonguldak’ın farklı yönlerini keşfet. Merak ettiğin rehberi seçerek devam et.</p>';
        $out.='<div class="hmt-z-topicnav__grid">';
        foreach($cards as $card){
            $key=sanitize_key($card[1]);
            $block=$card[2];
            if (!preg_match('~<h3[^>]*>(.*?)</h3>~is',$block,$t)) return $content;
            $name=trim(wp_strip_all_tags(html_entity_decode($t[1],ENT_QUOTES,'UTF-8')));
            $tag='ZONGULDAK';
            if (preg_match('~<span[^>]*class="hmtip__cardtag"[^>]*>(.*?)</span>~is',$block,$k))$tag=trim(wp_strip_all_tags(html_entity_decode($k[1],ENT_QUOTES,'UTF-8')));
            $summary='';
            if (preg_match('~</div>\\s*<p[^>]*>(.*?)</p>~is',$block,$p)) $summary=trim(wp_strip_all_tags(html_entity_decode($p[1],ENT_QUOTES,'UTF-8')));
            $photo=self::topic_photo_url($key);
            $url=add_query_arg('hmt_konu',$key,get_permalink(6984));
            $out.='<a class="hmt-z-topicnav__card" id="hmtip-topic-'.esc_attr($key).'" href="'.esc_url($url).'" aria-label="'.esc_attr($name.' rehberine git').'">';
            $out.='<span class="hmt-z-topicnav__art"><img src="'.esc_url($photo).'" loading="lazy" decoding="async" alt="'.esc_attr($name.' konusunu temsil eden görsel').'"></span>';
            $out.='<span class="hmt-z-topicnav__spark" aria-hidden="true">✦</span>';
            $out.='<span class="hmt-z-topicnav__name">'.esc_html($name).'</span>';
            $out.='<span class="hmt-z-topicnav__arrow" aria-hidden="true">↗</span></a>';
        }
        $out.='</div></section>';
        return substr($content,0,$start).$out.substr($content,$end);
    }
    public static function buffer_selected_detail() {
        // HMT's enhanced listing template emits its hero image outside the_content.
        // Limit the final HTML image swap to verified, selected Zonguldak listing IDs.
        if (!self::on_test_site() || is_admin() || !is_singular('at_biz_dir')) return;
        $id = absint(get_queried_object_id());
        if (!in_array($id, self::SELECTED, true)) return;
        ob_start(array(__CLASS__, 'replace_legacy_images'));
    }
    public static function replace($content) {
        if (!self::on_zonguldak()) return $content;
        $content=self::replace_legacy_images($content);
        if (is_page(6984) && !isset($_GET['hmt_konu'])) $content=self::visual_topic_section($content);
        return $content;
    }
}
add_action('wp_enqueue_scripts',static function(){
 if (!is_page(6984) || isset($_GET['hmt_konu'])) return;
 if (!HMT_Zonguldak_Directorist_Photo_Bridge_020::on_test_site()) return;
 wp_enqueue_style('hmt-zonguldak-topicnav',plugins_url('assets/topicnav.css',__FILE__),array(),'0.2.4');
});
add_filter('the_content',array('HMT_Zonguldak_Directorist_Photo_Bridge_020','replace'),999);
add_action('template_redirect',array('HMT_Zonguldak_Directorist_Photo_Bridge_020','buffer_selected_detail'),25);
add_shortcode('hmt_dpb_internal_preview',array('HMT_Zonguldak_Directorist_Photo_Bridge_020','internal_preview'));
