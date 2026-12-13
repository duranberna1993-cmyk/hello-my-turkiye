<?php
/** Conservative metadata-only staging transformation. Never edits body, robots, schema or unrelated tags. */
final class HMT_SEO_Safe_Head {
    const KEYS = ['description','og:title','og:description','og:url','og:image','og:locale','og:site_name','og:type','twitter:card','twitter:title','twitter:description','twitter:image'];
    private static function attrs(string $s): array {
        preg_match_all('~([a-zA-Z_:][-a-zA-Z0-9_:.]*)\s*=\s*(["\x27])(.*?)\2~s',$s,$m,PREG_SET_ORDER);
        $rest=preg_replace('~([a-zA-Z_:][-a-zA-Z0-9_:.]*)\s*=\s*(["\x27])(.*?)\\2~s','',$s);
        if(!is_string($rest)||!preg_match('~^<(?:meta|link)\s*/?>$~i',preg_replace('/\s+/',' ',$rest)) && preg_match('~^<(?:meta|link)\b~i',$s))return [];
        $a=[];foreach($m as $x){$k=strtolower($x[1]);if(isset($a[$k]))return []; $a[$k]=html_entity_decode($x[3],ENT_QUOTES|ENT_HTML5,'UTF-8');}return $a;
    }
    public static function rewrite(string $html,array $p,string $expectedHero): array {
        $hold=static function($reason)use($html){return ['status'=>'hold','reason'=>$reason,'html'=>$html];};
        if(!is_string($expectedHero)||!preg_match('/^[a-f0-9]{64}$/D',$expectedHero)||strlen($html)>12000000 || !preg_match('~\A(.*?<head\b[^>]*>)(.*?)(</head\s*>)(.*)\z~is',$html,$m))return $hold('document');
        if(!preg_match('~<html\b[^>]*\blang\s*=\s*(["\x27])'.preg_quote($p['lang'],'~').'(?:-[A-Za-z]+)?\1~i',$m[1]))return $hold('language');
        // The operator must review this specific hero fragment. A changed renderer is a HOLD, not an automatic repair.
        if(!preg_match_all('~<header\b[^>]*class\s*=\s*(["\x27])[^"\x27]*\b(?:hmtmotion__cover|hmt-registry-topic__banner)\b[^"\x27]*\1[^>]*>.*?</header\s*>~is',$m[4],$heroes)||count($heroes[0])!==1)return $hold('hero');
        $hero=$heroes[0][0];
        if(!hash_equals($expectedHero,hash('sha256',$hero)))return $hold('hero_changed');
        if(!preg_match('~<img\b[^>]*>~is',$hero,$im)|| (self::attrs($im[0])['src']??'')!==$p['cover'])return $hold('cover');
        // Full script/style/title/comment tokens prevent modifying markup inside scripts. Unsupported head structures fail closed.
        $pattern='~<!--.*?-->|<(script|style|title)\b[^>]*>.*?</\1\s*>|<(meta|link)\b(?:[^>"\x27]|"[^"]*"|\x27[^\x27]*\x27)*>~is';
        $robots=[];$unhandled=false;$titles=0;
        $head=preg_replace_callback($pattern,static function($x)use(&$robots,&$unhandled,&$titles){
            $tag=strtolower(($x[1]??'')?:($x[2]??''));
            if($tag==='title'){++$titles;return '';}
            if(!in_array($tag,['meta','link'],true))return $x[0];
            $a=self::attrs($x[0]);
            if(!$a){$unhandled=true;return $x[0];}
            if($tag==='link'){
                $rel=strtolower($a['rel']??'');
                if($rel==='canonical')return '';
                // Do not erase x-default or other languages. Only supported TR/EN alternates replaced.
                if($rel==='alternate'&&preg_match('~^(tr|en)(?:-[a-z]{2})?$~i',$a['hreflang']??''))return '';
                if(preg_match('~\bcanonical\b~i',$rel))$unhandled=true;
                return $x[0];
            }
            $key=strtolower($a['name']??$a['property']??'');
            if($key==='robots')$robots=array_merge($robots,preg_split('~\s*,\s*~',strtolower($a['content']??'')));
            if(isset($a['name'],$a['property'])&&$a['name']!==$a['property']){$unhandled=true;return $x[0];}
            // Remove secondary image attributes with the replaced image to avoid mismatched width/height/alt.
            if(in_array($key,self::KEYS,true)||preg_match('~^(og|twitter):image:~',$key)||$key==='og:locale:alternate')return '';
            return $x[0];
        },$m[2]);
        // Unquoted or malformed metadata is not safe to rewrite. Ensure complete token coverage.
        $rest=preg_replace($pattern,'',$m[2]);
        if($unhandled||!is_string($head)||!is_string($rest)||trim($rest)!==''||$titles<1||!in_array('noindex',$robots,true)||!in_array('nofollow',$robots,true)||array_intersect(['index','follow'],$robots))return $hold('unsupported_head_or_robots');
        $e=static function($s){return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');};
        $add='<title>'.$e($p['title']).'</title>';
        $add.='<link rel="canonical" href="'.$e($p['canonical']).'">';
        foreach($p['hreflang'] as $l=>$url)$add.='<link rel="alternate" hreflang="'.$e($l).'" href="'.$e($url).'">';
        $loc=$p['lang']==='tr'?'tr_TR':'en_US';
        foreach(['description'=>$p['description'],'og:title'=>$p['title'],'og:description'=>$p['description'],'og:url'=>$p['canonical'],'og:image'=>$p['cover'],'og:locale'=>$loc,'og:locale:alternate'=>$p['lang']==='tr'?'en_US':'tr_TR','og:site_name'=>'Hello My Türkiye','og:type'=>'website','twitter:card'=>'summary_large_image','twitter:title'=>$p['title'],'twitter:description'=>$p['description'],'twitter:image'=>$p['cover']] as $k=>$v){$attr=strpos($k,'og:')===0?'property':'name';$add.='<meta '.$attr.'="'.$e($k).'" content="'.$e($v).'">';}
        return ['status'=>'candidate','reason'=>'head_only','html'=>$m[1].$head.$add.$m[3].$m[4]];
    }
}
