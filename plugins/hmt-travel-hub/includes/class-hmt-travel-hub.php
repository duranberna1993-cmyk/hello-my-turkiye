<?php
if (!defined('ABSPATH')) exit;
/** Read-only HMT integration. No HTTP calls, booking data, writes or provider credentials. */
final class HMT_Travel_Hub_030 {
    const STAGING = 'https://hellomyturkiye.com/hmt-test';
    const TOPICS = ['transport','accommodation','events','places'];
    const PROVIDERS = ['www.bilet.com'=>['name'=>'Bilet.com','key'=>'referrer'], 'www.getyourguide.com'=>['name'=>'GetYourGuide','key'=>'partner_id']];
    public static function permitted(): bool {
        return class_exists('HMT_Central_Core')
            && method_exists('HMT_Central_Core', 'staging_base_path')
            && HMT_Central_Core::staging_base_path() !== null && current_user_can('manage_options');
    }
    public static function private_preview(): bool {
        if (!self::permitted() || !is_singular('page')) return false;
        $status=get_post_status(get_queried_object_id());
        return $status==='private' || ($status==='draft' && is_preview());
    }
    public static function no_cache(): void {
        if (!self::private_preview()) return;
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE',true);
        if (!headers_sent()) nocache_headers();
    }
    public static function context($city,$lang): ?array {
        if (!is_string($city) || !preg_match('/^[a-z0-9-]{1,64}$/D',$city) || !in_array($lang,['tr','en'],true)) return null;
        if (!class_exists('HMT_Registry') || !is_callable(['HMT_Registry','catalog']) || !is_callable(['HMT_Registry','verified_page_id'])) return null;
        $catalog=HMT_Registry::catalog(); $row=$catalog['provinces'][$city]??null;
        if (!is_array($row) || !is_string($row[$lang]??null) || trim($row[$lang])==='') return null;
        $id=HMT_Registry::verified_page_id($city,$lang);
        if (!is_int($id) || $id<1 || (int)($row['pages'][$lang]??0)!==$id) return null;
        if (get_post_status($id)!=='publish' || !function_exists('pll_get_post_language') || pll_get_post_language($id,'slug')!==$lang) return null;
        return ['city'=>$city,'lang'=>$lang,'name'=>$row[$lang],'id'=>$id];
    }
    /** Use the same bridge selection as archived Central Core 5.3.5. */
    public static function bridge() {
        if (function_exists('hmt_bridge')) return hmt_bridge();
        if (class_exists('HMT_Central_Core') && is_callable(['HMT_Central_Core','bridge_adapter'])) return HMT_Central_Core::bridge_adapter();
        return null;
    }
    /** Preserve the entire original tracking URL; refuse ambiguity or unsafe URL syntax. */
    public static function provider($url): ?string {
        if (!is_string($url) || strlen($url)>2048 || preg_match('/[\x00-\x20\x7f\\\\]/',$url) || strpos($url,'https://')!==0 || !filter_var($url,FILTER_VALIDATE_URL)) return null;
        $parts=parse_url($url); if (!is_array($parts) || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) return null;
        $host=$parts['host']??'';
        if (!isset(self::PROVIDERS[$host])) return null;
        $tracking=self::PROVIDERS[$host]['key']; $count=0; $valid=false;
        // Reject duplicate tracking keys, including case/encoding and PHP array aliases.
        foreach (preg_split('/[&;]/',$parts['query']??'') as $pair) {
            $kv=explode('=',$pair,2); $key=urldecode($kv[0]);
            if (strtolower($key)===$tracking || strpos(strtolower($key),$tracking.'[')===0) {
                ++$count; $value=urldecode($kv[1]??'');
                $valid=$key===$tracking && preg_match('/^[a-zA-Z0-9_-]{1,128}$/D',$value)===1;
            }
        }
        return $count===1 && $valid ? $host : null;
    }
    public static function offers(array $ctx,$bridge): array {
        if (!is_object($bridge) || !is_callable([$bridge,'affiliate_offers'])) return [];
        $groups=[]; $seen=[]; $total=0;
        foreach (self::TOPICS as $topic) {
            // Only existing, approved central offers for this exact context are eligible.
            $allowed=apply_filters('hmt_ip_affiliate_allowed_hosts',[],$ctx['city'],$topic,$ctx['lang']);
   $rows=$bridge->affiliate_offers($ctx['city'],$topic,$ctx['lang']);
   if (!$allowed && !has_filter('hmt_ip_affiliate_allowed_hosts') && self::private_preview()
       && is_callable(['HMT_IP_Motion_City','city_affiliate_offers'])) {
    $rows=array_values(array_filter(
     HMT_IP_Motion_City::city_affiliate_offers($ctx['city'],$ctx['lang']),
     static function(array $offer) use ($topic): bool { return $offer['topic']===$topic; }
    ));
    $allowed=array_values(array_filter(array_map(static function(array $offer): ?string {
     return self::provider($offer['url']);
    }, $rows)));
   }
   if (!is_array($allowed) || !$allowed) continue;
            if (!is_array($rows)) continue;
            foreach (array_slice($rows,0,30) as $row) {
                if (!is_array($row) || !is_string($row['title']??null) || !is_string($row['url']??null)) continue;
                // Optional scope/status metadata, when supplied, may only narrow eligibility.
                foreach (['city'=>$ctx['city'],'province'=>$ctx['city'],'lang'=>$ctx['lang'],'language'=>$ctx['lang'],'topic'=>$topic] as $k=>$v) if (array_key_exists($k,$row) && $row[$k]!==$v) continue 2;
                if (array_key_exists('approved',$row) && $row['approved']!==true) continue;
                if (array_key_exists('status',$row) && !in_array($row['status'],['approved','verified','published'],true)) continue;
                $host=self::provider($row['url']);
                if (!$host || !in_array($host,$allowed,true) || isset($seen[$row['url']])) continue;
                $title=sanitize_text_field($row['title']);
                if ($title==='' || strlen($title)>240 || count($groups[$host]??[])>=6) continue;
                $seen[$row['url']]=true;
                $groups[$host][]=['title'=>$title,'url'=>$row['url'],'topic'=>$topic];
                if (++$total>=12) return $groups;
            }
        }
        return $groups;
    }
    public static function render(array $ctx,array $groups): string {
        $en=$ctx['lang']==='en';
        $text=$en?['Travel centre','Tickets and experiences','Choose a partner offer. Complete your search, dates, prices and booking on the provider’s website.','No verified partner links are available for this destination yet.','Partner link','Staging preview · administrators only.']:['Seyahat merkezi','Biletler ve deneyimler','Bir ortaklık bağlantısı seç. Arama, tarih, fiyat ve rezervasyon işlemlerini sağlayıcının sitesinde tamamla.','Bu destinasyon için henüz doğrulanmış ortaklık bağlantısı bulunmuyor.','Ortaklık bağlantısı','Staging önizlemesi · yalnızca yöneticiler.'];
        $html='<section class="hmt-travel-030" lang="'.esc_attr($ctx['lang']).'" aria-label="'.esc_attr($text[0]).'"><header><span class="hmt-th-eyebrow">'.esc_html($text[0]).'</span><h2>'.esc_html($ctx['name'].' · '.$text[1]).'</h2><p>'.esc_html($text[2]).'</p></header>';
        if (!$groups) $html.='<p class="hmt-th-empty" role="status">'.esc_html($text[3]).'</p>';
        else {
            $html.='<div class="hmt-th-grid">';
            foreach (self::PROVIDERS as $host=>$provider) {
                if (empty($groups[$host])) continue;
                $html.='<article class="hmt-th-card"><div class="hmt-th-top"><h3>'.esc_html($provider['name']).'</h3><span>'.esc_html($text[4]).'</span></div><ul>';
                foreach ($groups[$host] as $offer) {
                    if (self::provider($offer['url'])!==$host) continue;
                    $html.='<li><a rel="sponsored nofollow noopener" href="'.htmlspecialchars($offer['url'],ENT_QUOTES,'UTF-8',true).'">'.esc_html($offer['title']).'<span aria-hidden="true"> ↗</span></a></li>';
                }
                $html.='</ul></article>';
            }
            $html.='</div>';
        }
        return $html.'<p class="hmt-th-foot">'.esc_html($text[5]).'</p></section>';
    }
    public static function shortcode($attrs=[]): string {
        if (!self::private_preview()) return '';
        // Never use query parameters or a visitor-supplied external URL.
        $attrs=shortcode_atts(['city'=>'','lang'=>''],is_array($attrs)?$attrs:[],'hmt_travel_hub_preview');
        try {
            $ctx=self::context($attrs['city'],$attrs['lang']);
            if (!$ctx || pll_get_post_language(get_queried_object_id(),'slug') !== $ctx['lang']) return '';
            // Private preview, no cacheable partner output intended for public visitors.
            self::no_cache();
            return self::render($ctx,self::offers($ctx,self::bridge()));
        } catch (Throwable $e) {return '';}
    }
    public static function styles(): void {
        if (!self::private_preview() || !function_exists('has_shortcode')) return;
        $post=get_post();
        if ($post && has_shortcode($post->post_content,'hmt_travel_hub_preview')) wp_enqueue_style('hmt-travel-hub-030',plugins_url('style.css',dirname(__DIR__).'/hmt-travel-hub.php'),[],'0.3.0');
    }
}
