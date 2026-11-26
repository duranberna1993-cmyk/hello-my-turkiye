<?php
/** Root post meta and topic draft are intentionally distinct. No writes or frontend hooks. */
final class HMT_SEO_Metadata_Audit {
    private const ROOT_FIELDS = [
        'rank_math_title'=>'Rank Math başlık',
        'rank_math_description'=>'Rank Math açıklama',
        'rank_math_focus_keyword'=>'Rank Math focus keyword',
        'rank_math_facebook_image'=>'Rank Math Facebook görseli',
        'rank_math_twitter_image'=>'Rank Math Twitter görseli',
        '_thinkrank_meta_description'=>'ThinkRank açıklama',
    ];
    private static function plain($v): string {
        if (!is_string($v) || strlen($v)>20000) return '';
        $v=html_entity_decode(strip_tags($v),ENT_QUOTES|ENT_HTML5,'UTF-8');
        return trim(preg_replace('/\s+/u',' ',$v)??'');
    }
    private static function limit(string $s,int $max): string {
        $a=preg_split('//u',$s,-1,PREG_SPLIT_NO_EMPTY);
        if (!is_array($a)) return '';
        return count($a)>$max ? rtrim(implode('',array_slice($a,0,$max-1)),' ,;:.-').'…' : $s;
    }
    private static function local_url($url): bool {
        if (!is_string($url)||strlen($url)>2048||preg_match('/[\x00-\x20\x7f\\\\]/',$url)) return false;
        $p=parse_url($url);
        return is_array($p)&&($p['scheme']??'')==='https'&&($p['host']??'')==='hellomyturkiye.com'
            &&!isset($p['user'])&&!isset($p['pass'])&&!isset($p['port'])&&!isset($p['query'])&&!isset($p['fragment'])
            &&strpos($p['path']??'','/hmt-test/')===0&&!preg_match('~(?:^|/)\.{1,2}(?:/|$)|%(?:2e|2f|5c|00)~i',$p['path']);
    }
    public static function inspect($city,$topic,$lang): array {
        $out=['status'=>'hold','publishing'=>false,'output_verified'=>false,'root_meta'=>[],'draft'=>[],'draft_source'=>'','route'=>'','alternate'=>''];
        if (!HMT_SEO_Source_Audit::allowed($city,$topic,$lang)) return $out+['reason'=>'out_of_scope'];
        $id=HMT_Registry::verified_page_id($city,$lang);
        if (!$id) return $out+['reason'=>'unverified_page'];
        if (!function_exists('get_post_meta')||!function_exists('get_permalink')) return $out+['reason'=>'dependency_missing'];
        foreach (self::ROOT_FIELDS as $key=>$label) {
            $value=get_post_meta($id,$key,true);
            $out['root_meta'][$key]=['label'=>$label,'value'=>is_string($value)?self::limit(self::plain($value),1000):'','state'=>!is_string($value)?'unsupported':($value===''?'empty':'stored')];
        }
        $root=get_permalink($id);
        if (!self::local_url($root)) return $out+['reason'=>'unverified_root'];
        $out['route']=$root.'?hmt_konu='.rawurlencode($topic);
        $other=$lang==='tr'?'en':'tr';
        $to=HMT_Registry::translation_id($city,$lang);
        if ($to && HMT_Registry::verified_page_id($city,$other)===$to && HMT_Registry::translation_id($city,$other)===$id) {
            $alt=get_permalink($to);
            if (self::local_url($alt)&&$alt!==$root) $out['alternate']=$alt.'?hmt_konu='.rawurlencode($topic);
        }
        $records=class_exists('HMT_Registry_Topic_View')?HMT_Registry_Topic_View::stored_records($city,$topic,$lang):[];
        $lead=null;
        foreach ((array)$records as $r) if(is_array($r)&&HMT_Registry::is_publishable($r,$city,$topic,$lang)) {$lead=$r;break;}
        if (!$lead) {
            $pool=HMT_SEO_Source_Audit::pool_record($city,$topic,$lang);
            if (($pool['status']??'')!=='pool_approved') return $out+['reason'=>'verified_registry_content_missing'];
            $record=$pool['record'];
            $name=self::plain(HMT_Registry::province($city)[$lang]??'');
            $label=self::plain(HMT_Registry::topic($topic)[$lang]??'');
            $desc=self::plain($record['summary']??'');
            if ($desc==='') $desc=self::plain($record['content']??'');
            if ($name===''||$label===''||$desc==='') return $out+['reason'=>'pool_metadata_missing'];
            $keyword=$name.' '.$label;
            $out['draft']=['title'=>self::limit($keyword.' | Hello My Türkiye',70),'description'=>self::limit($desc,160),'focus_keyword'=>$keyword,'cover'=>'','source_section'=>'Core pool','verified_on'=>''];
            $out['draft_source']='core_pool';
            $out['status']='draft_only';
            return $out+['reason'=>'pool_renderer_and_cover_not_verified'];
        }
        $name=self::plain(HMT_Registry::province($city)[$lang]??'');
        $label=self::plain(HMT_Registry::topic($topic)[$lang]??'');
        $desc=self::plain($lead['description']??'');
        if (!$name||!$label||!$desc) return $out+['reason'=>'metadata_missing'];
        $keyword=$name.' '.$label;
        $out['draft']=['title'=>self::limit($keyword.' | Hello My Türkiye',70),'description'=>self::limit($desc,160),'focus_keyword'=>$keyword,'cover'=>'','source_section'=>$lead['section']??'','verified_on'=>$lead['verified_on']??''];
        $media=$lead['banner_id']??0;
        if (is_int($media)&&$media>0&&function_exists('wp_attachment_is_image')&&wp_attachment_is_image($media)&&function_exists('wp_get_attachment_image_url')) {
            $cover=wp_get_attachment_image_url($media,'large');
            if (self::local_url($cover)) $out['draft']['cover']=$cover;
        }
        $out['status']='draft_only';
        $out['draft_source']='registry';
        return $out+['reason'=>'final_html_not_observed'];
    }
}
