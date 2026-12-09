<?php
/** Explicit, short-lived pair approval. One staging pair at a time, no content or root meta writes. */
final class HMT_SEO_Approval {
    const OPTION='hmt_seo_staging_pair_approval_v1';
    const TTL=86400;
    public static function prepare(array $input,string $home,int $now): array {
        $hold=static function($r){return ['status'=>'hold','reason'=>$r];};
        $city=$input['city']??null;$topic=$input['topic']??null;$obs=$input['observations']??null;
        if($home!==HMT_SEO_Source_Audit::staging_base()||!is_string($city)||!is_string($topic)||!is_array($obs)||!class_exists('HMT_Registry'))return $hold('scope');
        if(!preg_match('/^[a-z0-9-]{1,40}$/D',$city)||!preg_match('/^[a-z0-9_]{1,40}$/D',$topic)||!HMT_Registry::province($city)||!HMT_Registry::topic($topic))return $hold('catalog');
        foreach(['tr','en'] as $l){if(!is_array($obs[$l]??null)||!is_string($obs[$l]['hero_sha256']??null)||!preg_match('/^[a-f0-9]{64}$/D',$obs[$l]['hero_sha256'])||!is_string($obs[$l]['final_url']??null)||!is_string($obs[$l]['html_sha256']??null)||!preg_match('/^[a-f0-9]{64}$/D',$obs[$l]['html_sha256']))return $hold('evidence');}
        $origin=HMT_SEO_Source_Audit::staging_origin();
        if($origin===null||strpos($obs['tr']['final_url'],$home.'/')!==0)return $hold('scope');
        $id=HMT_Registry::verified_page_id($city,'tr');
        $uri=substr($obs['tr']['final_url'],strlen($origin));
        $r=HMT_SEO_Profile_Resolver::resolve($home,$id,$uri,$obs);
        if($r['status']!=='candidate_only'||$r['city']!==$city||$r['topic']!==$topic)return $hold($r['reason']??'source_scope');
        $profiles=$r['profiles'];
        // Optional human-written metadata overrides, scoped to the pair only. No URL/schema edits.
        $overrides=$input['overrides']??[];if(!is_array($overrides))return $hold('overrides');
        foreach($overrides as $l=>$fields){if(!isset($profiles[$l])||!is_array($fields))return $hold('overrides');foreach($fields as $k=>$v){$max=['title'=>70,'description'=>160,'focus_keyword'=>100][$k]??0;if(!$max||!is_string($v)||preg_match('/[<>\x00-\x1f\x7f]/',$v)||!preg_match('//u',$v)||trim($v)===''||count(preg_split('//u',$v,-1,PREG_SPLIT_NO_EMPTY))>$max)return $hold('override_invalid');$profiles[$l][$k]=trim($v);}}
        return ['status'=>'approved_for_staging_trial','city'=>$city,'topic'=>$topic,'observations'=>$obs,'profiles'=>$profiles,'source_hash'=>hash('sha256',serialize($r['profiles'])),'approved_at'=>$now,'expires_at'=>$now+self::TTL];
    }
    public static function current(array $a,string $home,int $pageId,string $uri,int $now): ?array {
        if(($a['status']??null)!=='approved_for_staging_trial'||!is_int($a['expires_at']??null)||!is_int($a['approved_at']??null)||$now<$a['approved_at']||$now>=$a['expires_at']||$a['expires_at']-$a['approved_at']!==self::TTL)return null;
        $r=HMT_SEO_Profile_Resolver::resolve($home,$pageId,$uri,$a['observations']??[]);
        if($r['status']!=='candidate_only'||$r['city']!==($a['city']??null)||$r['topic']!==($a['topic']??null)||!hash_equals((string)($a['source_hash']??''),hash('sha256',serialize($r['profiles']))))return null;
        $lang=$r['lang'];$profile=$a['profiles'][$lang]??null;
        if(!is_array($profile))return null;
        foreach(['canonical','hreflang','cover','page_id'] as $k)if(($profile[$k]??null)!==$r['profiles'][$lang][$k])return null;
        return ['profile'=>$profile+['lang'=>$lang],'hero_sha256'=>$a['observations'][$lang]['hero_sha256']];
    }
}
