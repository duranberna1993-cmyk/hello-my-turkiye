<?php
/**
 * HMT 1.3.1 — ONE presentation policy for the existing Core business cards.
 * Zonguldak restaurants and accommodation only. No card is created, no
 * Directorist record, source catalog or banner option is modified.
 *
 * Rather than a hard-coded list of the first three promoted businesses, read
 * each Core card's existing tier and match its HMT source code against the
 * published Directorist post slug. The same logic handles every promoted card
 * within each topic, including the later Devrek Otel and Otel Perla records.
 */
if (!defined('ABSPATH')) exit;

function hmt_dc_card_action_target() {
    if (!function_exists('hmt_dc_enabled') || !hmt_dc_enabled() || is_admin() || !is_page(6984)) return '';
    if (!isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu'])) return '';
    $topic = sanitize_key(wp_unslash($_GET['hmt_konu']));
    return in_array($topic, array('restaurants','accommodation'),true) ? $topic : '';
}

/** Core JSON is the only source of phone numbers. No number is invented. */
function hmt_dc_card_catalog_phones($topic) {
    $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/includes/zonguldak-73-candidates.json';
    if (!is_readable($file)) return array();
    $rows = json_decode((string)file_get_contents($file), true);
    if (!is_array($rows)) return array();
    $phones = array();
    foreach ($rows as $row) {
        if (!is_array($row) || ($row['topic']??'')!==$topic) continue;
        $id=(string)($row['id']??'');
        if (!preg_match('/^[A-Z]{3}-[0-9]{3}$/',$id)) continue;
        $number=preg_replace('/[^+0-9]/','',(string)($row['phone']??''));
        if ($number && preg_match('/^\+?[0-9]{10,15}$/',$number)) $phones[$id]=$number;
    }
    return $phones;
}

/**
 * Read-only indexed lookup, once per source prefix per request. Existing HMT
 * Directorist slugs start with hmt-zng-024-..., etc. Check exact source code,
 * publication state, post type and canonical /directory/ permalink.
 *
 * It is designed for a province code rather than a fixed five-business array.
 * Current rollout remains deliberately limited to the two Zonguldak topics.
 */
function hmt_dc_card_directorist_map($prefix) {
    static $cache=array();
    if (isset($cache[$prefix])) return $cache[$prefix];
    $cache[$prefix]=array();
    if (!preg_match('/^[A-Z]{3}$/',$prefix)) return $cache[$prefix];
    global $wpdb;
    if (!isset($wpdb) || !isset($wpdb->posts)) return $cache[$prefix];
    $start='hmt-'.strtolower($prefix).'-';
    $like=$wpdb->esc_like($start).'%';
    $query=$wpdb->prepare(
        "SELECT ID, post_name FROM {$wpdb->posts} WHERE post_type=%s AND post_status=%s AND post_name LIKE %s",
        'at_biz_dir','publish',$like
    );
    $found=$wpdb->get_results($query, ARRAY_A);
    if (!is_array($found)) return $cache[$prefix];
    foreach ($found as $row) {
        $id=(int)($row['ID']??0);
        $slug=(string)($row['post_name']??'');
        if (!$id || !preg_match('~^hmt-'.strtolower($prefix).'-([0-9]{3})-[a-z0-9-]+$~',$slug,$m)) continue;
        $code=$prefix.'-'.$m[1];
        if (isset($cache[$prefix][$code])) {
            // Ambiguous source mapping: never offer a potentially wrong profile.
            $cache[$prefix][$code]=0;
            continue;
        }
        $cache[$prefix][$code]=$id;
    }
    return $cache[$prefix];
}
function hmt_dc_card_directorist_link($source_code) {
    if (!preg_match('/^([A-Z]{3})-([0-9]{3})$/',$source_code,$m)) return '';
    $links=hmt_dc_card_directorist_map($m[1]);
    $id=(int)($links[$source_code]??0);
    if (!$id || get_post_type($id)!=='at_biz_dir' || get_post_status($id)!=='publish') return '';
    $url=get_permalink($id);
    if (!is_string($url) || strpos($url,'/directory/')===false) return '';
    return $url;
}

/** Inline guard on the REAL Core listing label, not the unrelated banner badge. */
function hmt_dc_card_recolor_feature_label($card) {
    $style='background:#a41424!important;background-color:#a41424!important;'
        .'background-image:none!important;color:#fff!important;'
        .'-webkit-text-fill-color:#fff!important;border-color:#a41424!important;'
        .'opacity:1!important;text-shadow:none!important;';
    return preg_replace_callback(
        '~<span\b([^>]*\bclass="[^"]*hmtfood__listing-label--(?:editorial|publisher_funded_promotion|publisher_granted_enhanced)[^"]*"[^>]*)>~u',
        static function($match) use ($style) {
            $attrs=$match[1];
            if (preg_match('/\bstyle="[^"]*"/',$attrs)) {
                $attrs=preg_replace_callback('/\bstyle="([^"]*)"/',
                    static function($sm) use ($style){return 'style="'.esc_attr(rtrim($sm[1],';').';'.$style).'"';},$attrs,1);
            } else $attrs.=' style="'.esc_attr($style).'"';
            return '<span '.$attrs.'>';
        },$card,1
    );
}

function hmt_dc_card_action_rewrite($html,$topic) {
    if (!is_string($html) || strpos($html,'id="hmtfood-list"')===false) return $html;
    if (strpos($html,'<!-- hmt-dc-card-actions-v131 -->')!==false) return $html;
    $start=strpos($html,'<section class="hmtfood__list" id="hmtfood-list">');
    if ($start===false) return $html;
    // The original list contains article children but no nested section.
    $end=strpos($html,'</section>',$start);
    if ($end===false) return $html;
    $before=substr($html,0,$start);
    $list=substr($html,$start,$end+strlen('</section>')-$start);
    $after=substr($html,$end+strlen('</section>'));
    $pattern='~<article\b[^>]*\bclass="[^"]*\bhmtfood__card\b[^"]*"[^>]*>.*?</article>~su';
    if (!preg_match_all($pattern,$list,$hits) || count($hits[0])!==20) return $html;
    $phones=hmt_dc_card_catalog_phones($topic);
    $processed=0;
    $failed=false;
    $out=preg_replace_callback($pattern,static function($m)use($phones,&$processed,&$failed){
        $card=$m[0];
        if (!preg_match('/\bid="hmt-zng-(ZNG-[0-9]{3})"/',$card,$match)) {
            $failed=true;return $card;
        }
        ++$processed;
        $code=$match[1];
        $basic=(bool)preg_match('/\bhmtfood__card--basic\b/',$card);
        $featured=(bool)preg_match('/\bhmtfood__card--enhanced\b/',$card)
            && (bool)preg_match('~hmtfood__listing-label--(?:editorial|publisher_funded_promotion|publisher_granted_enhanced)~',$card);
        if ($basic) {
            // Free entries: NO directory detail button, no printed address/phone.
            $card=preg_replace('~<a\b[^>]*>\s*İşletmeyi Gör\s*</a>~u','',$card);
            // Keep the Core call action when present; add only from Core phone.
            if (isset($phones[$code])
                && !preg_match('~<a\b[^>]*href="tel:[^"]+"[^>]*>\s*Ara\s*</a>~u',$card)
                && strpos($card,'<div class="hmtfood__actions"')!==false) {
                $call='<a class="hmtfood__action--primary hmt-dc-listing-call" href="tel:'.esc_attr($phones[$code]).'">Ara</a>';
                $card=preg_replace('~(<div class="hmtfood__actions"[^>]*>)~','$1'.$call,$card,1);
            }
            return $card;
        }
        if (!$featured) return $card;
        // Match every enhanced Core card, not merely the first three (both
        // restaurants and accommodation have five publisher-selected entries).
        $permalink=hmt_dc_card_directorist_link($code);
        if ($permalink==='') { $failed=true;return $card; }
        // Remove the entire extraneous web-site row, including its margin.
        $card=preg_replace('~<p\b[^>]*class="[^"]*\bhmtfood__web\b[^"]*"[^>]*>.*?</p>~su','',$card);
        // Older markup variations might print the website link without a row.
        $card=preg_replace('~<a\b[^>]*>\s*Web sitesi\s*(?:↗|→|&nearr;)?\s*</a>~u','',$card);
        if (!preg_match('~<a\b[^>]*>\s*İşletmeyi Gör\s*</a>~u',$card)) {
            $link='<a class="hmt-dc-listing-view" href="'.esc_url($permalink).'">İşletmeyi Gör</a>';
            $new=preg_replace('~(<div class="hmtfood__actions"[^>]*>.*?)(</div>)~su','$1'.$link.'$2',$card,1,$count);
            if (!$count) { $failed=true;return $card; }
            $card=$new;
        }
        return hmt_dc_card_recolor_feature_label($card);
    },$list);
    if (!is_string($out) || $processed!==20 || $failed) return $html;
    return '<!-- hmt-dc-card-actions-v131 -->'.$before.$out.$after;
}
add_filter('the_content',static function($html){
    $topic=hmt_dc_card_action_target();
    return $topic?hmt_dc_card_action_rewrite($html,$topic):$html;
},3590);
