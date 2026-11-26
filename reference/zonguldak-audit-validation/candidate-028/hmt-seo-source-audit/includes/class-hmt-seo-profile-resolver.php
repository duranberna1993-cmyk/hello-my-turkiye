<?php
/** Read-only profile resolver; no hooks, writes, output buffering or publishing. PHP 7.4+. */
final class HMT_SEO_Profile_Resolver {
    const HOME = 'https://hellomyturkiye.com/hmt-test';
    const TRACKING = ['utm_source','utm_medium','utm_campaign','utm_id','utm_term','utm_content','gclid','fbclid'];
    private static function hold(string $reason): array { return ['status'=>'hold','reason'=>$reason]; }

    public static function request(string $uri): ?array {
        if (strlen($uri)>4096 || preg_match('/[\x00-\x20\x7f#]/', $uri)) return null;
        $parts=explode('?', $uri, 2);
        if (count($parts)!==2 || !preg_match('~\A/hmt-test/(?:[a-z0-9-]+/)+\z~D',$parts[0])) return null;
        $args=[];
        foreach (explode('&',$parts[1]) as $pair) {
            if (strpos($pair,'=')===false || preg_match('/%(?![0-9a-f]{2})/i',$pair)) return null;
            [$rawKey,$rawValue]=explode('=',$pair,2);
            $key=rawurldecode($rawKey); $value=urldecode($rawValue);
            if ($rawKey!==$key || isset($args[$key]) || strlen($value)>512 || preg_match('/[\x00-\x1f\x7f]/',$value)) return null;
            if ($key!=='hmt_konu' && !in_array($key,self::TRACKING,true)) return null;
            $args[$key]=$value;
        }
        $topic=$args['hmt_konu']??'';
        if (!preg_match('/\A[a-z][a-z0-9_]{0,39}\z/D',$topic)) return null;
        return ['path'=>$parts[0],'topic'=>$topic];
    }

    private static function local_url($url): bool {
        if (!is_string($url) || strlen($url)>2048 || preg_match('/[\x00-\x20\x7f\\\\]/',$url)) return false;
        $p=parse_url($url);
        return is_array($p) && ($p['scheme']??'')==='https' && ($p['host']??'')==='hellomyturkiye.com'
            && !isset($p['user'],$p['pass']) && !isset($p['user']) && !isset($p['pass']) && !isset($p['port'])
            && !isset($p['query']) && !isset($p['fragment']) && strpos($p['path']??'','/hmt-test/')===0
            && !preg_match('~(?:^|/)\.{1,2}(?:/|$)|%(?:2e|2f|5c|00)~i',$p['path']);
    }
    private static function text($value): string {
        if (!is_string($value)) return '';
        $s=html_entity_decode(strip_tags($value),ENT_QUOTES|ENT_HTML5,'UTF-8');
        $s=preg_replace('/\s+/u',' ', $s);
        return is_string($s)?trim($s):'';
    }
    private static function shorten(string $s,int $max): string {
        $chars=preg_split('//u',$s,-1,PREG_SPLIT_NO_EMPTY);
        if (!is_array($chars)) return '';
        if (count($chars)<=$max) return $s;
        $prefix=implode('',array_slice($chars,0,$max-1));
        $space=strrpos($prefix,' ');
        return rtrim($space!==false && $space>strlen($prefix)*.6 ? substr($prefix,0,$space):$prefix,' ,;:.-').'…';
    }

    /**
     * $observations is supplied by a trusted, separate diagnostic collector, never by a visitor.
     * Each language: status, final_url, province, topic, lang, hero_url, body_verified (bool).
     * This function proposes profiles; it does not assert that output is approved for publication.
     */
    public static function resolve(string $home,int $pageId,string $uri,array $observations): array {
        if ($home!==self::HOME) return self::hold('not_staging');
        $req=self::request($uri);
        if (!$req) return self::hold('unsupported_request');
        $topic=$req['topic'];
        if (in_array($topic,['holiday_planner','hospital','hospitals'],true)) return self::hold('protected_topic');
        if (!class_exists('HMT_Registry') || !class_exists('HMT_Registry_Topic_View') || !function_exists('pll_get_post_language') || !function_exists('get_permalink') || !function_exists('wp_get_attachment_image_url') || !function_exists('wp_attachment_is_image')) return self::hold('dependency_missing');
        $topicData=HMT_Registry::topic($topic);
        if (!$topicData) return self::hold('unregistered_topic');
        $lang=pll_get_post_language($pageId,'slug');
        if (!in_array($lang,['tr','en'],true)) return self::hold('unverified_language');
        $matches=[];
        foreach (HMT_Registry::catalog()['provinces']??[] as $slug=>$row) {
            if (is_array($row) && ($row['pages'][$lang]??0)===$pageId && HMT_Registry::verified_page_id($slug,$lang)===$pageId) $matches[]=$slug;
        }
        if (count($matches)!==1) return self::hold('unverified_province');
        $city=$matches[0];
        $ids=['tr'=>HMT_Registry::verified_page_id($city,'tr'),'en'=>HMT_Registry::verified_page_id($city,'en')];
        if (!$ids['tr'] || !$ids['en'] || HMT_Registry::translation_id($city,'tr')!==$ids['en'] || HMT_Registry::translation_id($city,'en')!==$ids['tr']) return self::hold('unverified_translation');
        $urls=[];
        foreach ($ids as $code=>$id) {
            $root=get_permalink($id);
            if (!self::local_url($root)) return self::hold('unverified_root');
            $urls[$code]=$root.'?hmt_konu='.rawurlencode($topic);
        }
        if ($req['path']!==parse_url($urls[$lang],PHP_URL_PATH) || $urls['tr']===$urls['en']) return self::hold('route_mismatch');
        $profiles=[];
        foreach ($ids as $code=>$id) {
            $obs=$observations[$code]??[];
            if (($obs['status']??null)!==200 || ($obs['final_url']??null)!==$urls[$code] || ($obs['province']??null)!==$city || ($obs['topic']??null)!==$topic || ($obs['lang']??null)!==$code || ($obs['body_verified']??null)!==true) return self::hold('route_observation_missing_'.$code);
            $records=HMT_Registry_Topic_View::stored_records($city,$topic,$code);
            $label=self::text($topicData[$code]??'');
            $name=self::text(HMT_Registry::province($city)[$code]??'');
            if ($records) {
                $lead=reset($records);
                if (!is_array($lead) || !HMT_Registry::is_publishable($lead,$city,$topic,$code)) return self::hold('invalid_content_'.$code);
                $description=self::text($lead['description']??'');
                $media=$lead['banner_id']??0;
                $sourceSection=$lead['section'];
                $verifiedOn=$lead['verified_on'];
                $size='large';
            } else {
                // Core provides approved topic copy. Its media is usable only with a matching
                // independently observed local hero, resolved through the existing WP library.
                $pool=HMT_SEO_Source_Audit::pool_record($city,$topic,$code);
                if (($pool['status']??'')!=='pool_approved') return self::hold('verified_content_missing_'.$code);
                $record=$pool['record'];
                $description=self::text($record['summary']??'');
                if ($description==='') $description=self::text($record['content']??'');
                $hero=$obs['hero_url']??null;
                if (!self::local_url($hero)||!function_exists('attachment_url_to_postid')) return self::hold('verified_cover_missing_'.$code);
                $media=(int)attachment_url_to_postid($hero);
                $sourceSection='core_pool';
                $verifiedOn=self::text($record['verified_on']??'');
                $size='full';
            }
            if ($label==='' || $name==='' || $description==='') return self::hold('missing_metadata_'.$code);
            if (!is_int($media) || $media<=0 || !wp_attachment_is_image($media)) return self::hold('verified_cover_missing_'.$code);
            $cover=wp_get_attachment_image_url($media,$size);
            if (!self::local_url($cover) || ($obs['hero_url']??null)!==$cover) return self::hold('cover_mismatch_'.$code);
            $keyword=$name.' '.$label;
            $profiles[$code]=['page_id'=>$id,'canonical'=>$urls[$code],'hreflang'=>$urls,'title'=>self::shorten($keyword.' | Hello My Türkiye',70),'description'=>self::shorten($description,160),'focus_keyword'=>$keyword,'cover'=>$cover,'cover_id'=>$media,'source_section'=>$sourceSection,'verified_on'=>$verifiedOn];
        }
        return ['status'=>'candidate_only','city'=>$city,'topic'=>$topic,'lang'=>$lang,'profiles'=>$profiles,'publishing'=>false];
    }
}
