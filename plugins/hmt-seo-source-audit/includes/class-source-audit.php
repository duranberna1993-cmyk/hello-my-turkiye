<?php
/** Read-only diagnostics. An available source is NOT proof of rendered content. */
final class HMT_SEO_Source_Audit {
    const HOME = 'https://hellomyturkiye.com/hmt-test';
    const POOL_HASH = 'b4a2d190de9260d593e3e5a55c2ae6e76beec2ffa335bba6d0d0ca5e40fdaf43';
    public static function staging(): bool {
        return self::staging_base() !== null;
    }
    public static function staging_base(): ?string {
        if (!class_exists('HMT_Central_Core') || !method_exists('HMT_Central_Core', 'staging_base_url')) {
            return null;
        }
        $base = HMT_Central_Core::staging_base_url();
        return $base !== null && function_exists('home_url') && rtrim(home_url('/'), '/') === $base ? $base : null;
    }
    public static function staging_origin(): ?string {
        return self::staging_base() === null ? null : HMT_Central_Core::staging_origin();
    }
    public static function local_url($url): bool {
        $base = self::staging_base();
        if ($base === null || !is_string($url) || strlen($url) > 2048
            || strpos($url, $base . '/') !== 0 || strpos($url, '\\') !== false
            || preg_match('/[\x00-\x20\x7f]/', $url)) {
            return false;
        }
        $parts = parse_url($url);
        return is_array($parts) && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['port'])
            && !isset($parts['query']) && !isset($parts['fragment'])
            && !preg_match('~(?:^|/)\.{1,2}(?:/|$)|%(?:2e|2f|5c|00)~i', $parts['path'] ?? '');
    }
    public static function allowed($city, $topic, $lang): bool {
        return self::staging() && is_string($city) && is_string($topic) && in_array($lang,['tr','en'],true)
            && !in_array($topic,['holiday_planner','hospital','hospitals'],true)
            && class_exists('HMT_Registry') && HMT_Registry::province($city) !== null && HMT_Registry::topic($topic) !== null;
    }
    public static function pool($city,$topic,$lang): array {
        $r=self::pool_record($city,$topic,$lang);
        unset($r['record']);
        return $r;
    }
    /** Approved content is available for drafts, not proof of the active renderer. */
    public static function pool_record($city,$topic,$lang): array {
        $hold = static function($why){return ['status'=>$why];};
        if (!self::allowed($city,$topic,$lang)) return $hold('out_of_scope');
        if (!defined('HMT_CENTRAL_CORE_VERSION') || HMT_CENTRAL_CORE_VERSION !== '5.3.5' || !defined('HMT_CENTRAL_CORE_DIR') || !class_exists('HMT_IP_Pools_100')) return $hold('pool_version_unverified');
        try {
            $path=realpath(HMT_CENTRAL_CORE_DIR.'/modules/integrated-pilot/includes/pools.php');
            if (!$path || !is_readable($path) || !hash_equals(self::POOL_HASH,(string)hash_file('sha256',$path))) return $hold('pool_code_unverified');
            foreach (['manifest','provide'] as $method) {
                if (realpath((string)(new ReflectionMethod('HMT_IP_Pools_100',$method))->getFileName()) !== $path) return $hold('pool_code_unverified');
            }
            $m=HMT_IP_Pools_100::manifest();
            if (!isset($m['routes'][$city]) || !in_array($topic,(array)($m['topics']??[]),true)) return $hold('pool_scope_missing');
            $part=(int)($m['topic_routes'][$topic][$city]??$m['routes'][$city]);
            $max=(int)($m['topic_parts'][$topic]??5);
            if ($max<1 || $max>32 || $part<1 || $part>$max) return $hold('pool_route_invalid');
            $r=HMT_IP_Pools_100::provide(null,$city,$topic,$lang);
            if (!is_array($r)) return $hold('pool_missing');
            if (($r['pool_topic']??null)!==$topic || ($r['pool_part']??null)!==$part || ($r['status']??null)!=='verified' || ($r['editorial_status']??null)!=='approved') return $hold('pool_not_approved');
            foreach (['city'=>$city,'province'=>$city,'topic'=>$topic,'lang'=>$lang,'language'=>$lang] as $k=>$v) if (array_key_exists($k,$r) && $r[$k]!==$v) return $hold('pool_scope_mismatch');
            if (!is_string($r['title']??null) || !is_string($r['content']??null) || trim($r['title'])==='' || trim($r['content'])==='' || !is_array($r['sources']??null) || !$r['sources']) return $hold('pool_incomplete');
            foreach ($r['sources'] as $s) if (!is_string($s) || !filter_var($s,FILTER_VALIDATE_URL) || parse_url($s,PHP_URL_SCHEME)!=='https' || parse_url($s,PHP_URL_USER)!==null || parse_url($s,PHP_URL_PASS)!==null) return $hold('pool_source_invalid');
            return ['status'=>'pool_approved','title'=>$r['title'],'source_count'=>count($r['sources']),'section_count'=>count((array)($r['sections']??[])), 'record'=>$r];
        } catch (Throwable $e) {return $hold('pool_error');}
    }
    public static function inspect($city,$topic,$lang): array {
        $row=['city'=>$city,'topic'=>$topic,'lang'=>$lang,'status'=>'hold','render_verified'=>false,'publishing'=>false];
        if (!self::allowed($city,$topic,$lang)) return $row+['reason'=>'out_of_scope'];
        $id=HMT_Registry::verified_page_id($city,$lang);
        $other=$lang==='tr'?'en':'tr';
        $to=HMT_Registry::translation_id($city,$lang);
        $pair=$id>0 && $to>0 && HMT_Registry::verified_page_id($city,$other)===$to && HMT_Registry::translation_id($city,$other)===$id;
        $records=class_exists('HMT_Registry_Topic_View') ? HMT_Registry_Topic_View::stored_records($city,$topic,$lang) : [];
        $valid=[];
        foreach ((array)$records as $r) if (is_array($r) && HMT_Registry::is_publishable($r,$city,$topic,$lang)) $valid[]=$r;
        $lead=$valid[0]??[]; $media=$lead['banner_id']??0;
        $image=is_int($media)&&$media>0&&wp_attachment_is_image($media)?$media:0;
        return $row+['page_id'=>$id,'pair_verified'=>$pair,'registry_count'=>count($valid),'registry_title'=>$lead['title']??'','registry_cover_id'=>$image,'pool'=>self::pool($city,$topic,$lang),'reason'=>'rendered_source_not_verified'];
    }
}
