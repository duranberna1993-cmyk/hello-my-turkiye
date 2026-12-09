<?php
/** Offline candidate: no hooks, no approval or publishing changes. */
final class HMT_SEO_Dentistry_Schema_Pilot {
    public static function apply(array $result, array $p, array $approved, string $base = 'https://hellomyturkiye.com/hmt-test'): array {
        if (($result['status']??null)!=='candidate' || !is_string($result['html']??null)) return $result;
        $html=$result['html'];
        $hold=static function($why)use($result){$result['schema_status']='hold';$result['schema_reason']=$why;return $result;};
        if (!in_array($base, ['https://hellomyturkiye.com/hmt-test', 'https://staging.hellomyturkiye.com'], true)) return $hold('scope');
        $lang=$p['lang']??'';
        $routes=['tr'=>[6984,$base.'/sehirler/zonguldak/','Diş Sağlığı'],'en'=>[6985,$base.'/en/cities/zonguldak/','Dental Health']];
        $route=$routes[$lang]??null;
        if(!$route||($p['page_id']??null)!==$route[0]||($p['canonical']??null)!==$route[1].'?hmt_konu=dentistry')return $result;
        $url=$p['canonical'];$root=$route[1];$cover=$p['cover']??'';
        $expectedCover=$base.'/wp-content/uploads/2026/11/hmt-zonguldak-dis-sagligi-hero-pexels-karola-g-6627716.jpg';
        if($cover!==$expectedCover||!is_string($p['title']??null)||!is_string($p['description']??null)||trim($p['title'])===''||trim($p['description'])==='')return $hold('profile');
        if(!preg_match('~\A(.*?<head\b[^>]*>)(.*?)(</head\s*>)(.*)\z~is',$html,$m))return $hold('document');
        // Scan whole head tokens; avoid matching markup in style/comment/script content.
        $pattern='~<!--.*?-->|<(script|style|title)\b[^>]*>.*?</\1\s*>|<(meta|link)\b(?:[^>"\x27]|"[^"]*"|\x27[^\x27]*\x27)*>~is';
        if(trim(preg_replace($pattern,'',$m[2]))!=='')return $hold('head_shape');
        preg_match_all($pattern,$m[2],$tokens,PREG_OFFSET_CAPTURE);
        $tags=[];
        foreach($tokens[0] as [$tag,$offset]){
            if(!preg_match('~\A<script\b([^>]*)>(.*?)</script\s*>\z~is',$tag,$sm)||!preg_match('~\btype\s*=\s*(["\x27])application/ld\+json\1~i',$sm[1]))continue;
            $owners=[' type="application/ld+json" class="rank-math-schema"'=>'rank',' type="application/ld+json" data-thinkrank="schema-graph"'=>'think',' type="application/ld+json" id="hmt-dentistry-schema"'=>'legacy'];
            $owner=$owners[$sm[1]]??null;
            // Exact source fingerprint supplied by separate evidence review, never computed as approval here.
            if(!$owner||isset($tags[$owner])||!is_string($approved[$owner]??null)||!hash_equals($approved[$owner],hash('sha256',$tag)))return $hold('unapproved_schema_source');
            try{$data=json_decode($sm[2],true,128,JSON_THROW_ON_ERROR);}catch(Throwable $e){return $hold('invalid_json');}
            if(!is_array($data)||($data['@context']??null)!=='https://schema.org')return $hold('context');
            $tags[$owner]=['tag'=>$tag,'offset'=>$offset,'attrs'=>$sm[1],'data'=>$data];
        }
        $owners=array_keys($tags);sort($owners);$needed=$lang==='tr'?['legacy','rank','think']:['rank','think'];
        if($owners!==$needed||count($approved)!==count($needed))return $hold('owner_set');
        $r=$tags['rank']['data'];$t=$tags['think']['data'];
        if(!is_array($r['@graph']??null)||!is_array($t['@graph']??null))return $hold('graph');
        $ix=static function(array $graph,string $type){$hits=[];foreach($graph as $i=>$node){if(($node['@type']??null)===$type)$hits[]=$i;}return count($hits)===1?$hits[0]:null;};
        $ri=[];foreach(['WebPage','ImageObject','BlogPosting','BreadcrumbList','WebSite'] as $type){$ri[$type]=$ix($r['@graph'],$type);if($ri[$type]===null)return $hold('rank_graph_shape');}
        $ti=[];foreach(['WebPage','BreadcrumbList','Organization'] as $type){$ti[$type]=$ix($t['@graph'],$type);if($ti[$type]===null)return $hold('think_graph_shape');}
        if(count($t['@graph'])!==3)return $hold('think_extra_nodes');
        $page=&$r['@graph'][$ri['WebPage']];$image=&$r['@graph'][$ri['ImageObject']];$blog=&$r['@graph'][$ri['BlogPosting']];$crumb=&$r['@graph'][$ri['BreadcrumbList']];
        $old=$base.'/wp-content/uploads/2026/10/Unknown-1.jpeg';
        if(($page['@id']??null)!==$url.'#webpage'||($page['url']??null)!==$url||($image['@id']??null)!==$old||($image['url']??null)!==$old||($page['primaryImageOfPage']['@id']??null)!==$old||($blog['image']['@id']??null)!==$old||($blog['mainEntityOfPage']['@id']??null)!==$page['@id']||($crumb['@id']??null)!==$url.'#breadcrumb'||($page['breadcrumb']['@id']??null)!==$crumb['@id']||($t['@graph'][$ti['WebPage']]['url']??null)!==$root||($t['@graph'][$ti['WebPage']]['@id']??null)!==$root.'#thinkrank-webpage'||($t['@graph'][$ti['BreadcrumbList']]['@id']??null)!==$root.'#thinkrank-breadcrumb')return $hold('identity');
        $items=$crumb['itemListElement']??[];if(count($items)!==3||($items[2]['item']['@id']??null)!==$root)return $hold('breadcrumb_shape');
        $items[0]['item']['name']=$lang==='tr'?'Ana Sayfa':'Home';
        $items[]=['@type'=>'ListItem','position'=>4,'item'=>['@id'=>$url,'name'=>$route[2]]];$crumb['itemListElement']=$items;
        $page['name']=$p['title'];$page['description']=$p['description'];$page['primaryImageOfPage']=['@id'=>$cover];
        $image['@id']=$image['url']=$cover;unset($image['width'],$image['height'],$image['caption']);
        $blog['image']=['@id'=>$cover];$blog['name']=$blog['headline']=$p['title'];$blog['description']=$p['description'];
        if($lang==='tr'){
            $l=$tags['legacy']['data'];
            if(($l['@id']??null)!==$page['@id']||($l['url']??null)!==$url||($l['@type']??null)!=='CollectionPage'||!is_array($l['about']??null)||($l['mainEntity']['@type']??null)!=='ItemList')return $hold('legacy_shape');
            foreach($l['mainEntity']['itemListElement']??[] as $item){$u=$item['url']??'';$prefix=$url.'#';if(strpos($u,$prefix)!==0)return $hold('legacy_link');$id=substr($u,strlen($prefix));if(!preg_match('/^[a-zA-Z0-9_-]+$/D',$id)||preg_match_all('~\bid\s*=\s*(["\x27])'.preg_quote($id,'~').'\1~i',$m[4])!==1)return $hold('legacy_anchor');}
            $page['@type']='CollectionPage';$page['about']=$l['about'];$page['mainEntity']=$l['mainEntity'];
        }
        // Keep the ThinkRank Organization; only remove its redundant root page and breadcrumb on this topic.
        $t['@graph']=[$t['@graph'][$ti['Organization']]];
        // The existing site logo happens to use the same URL; do not rewrite publisher identity.
        $checkGraph=$r;
        foreach($checkGraph['@graph'] as &$node){if(($node['@id']??null)===$base.'/#person'&&($node['@type']??null)===['Person','Organization']){unset($node['logo'],$node['image']);}}unset($node);
        $combined=json_encode([$checkGraph,$t],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
        if(!is_string($combined)||strpos($combined,$old)!==false||strpos($combined,$root.'#thinkrank-webpage')!==false||strpos($combined,$root.'#thinkrank-breadcrumb')!==false)return $hold('unexpected_remaining_reference');
        $new=['rank'=>$r,'think'=>$t];$patches=[];
        foreach($tags as $owner=>$record){$replacement='';if(isset($new[$owner])){$encoded=json_encode($new[$owner],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);if(!is_string($encoded))return $hold('encode');$replacement='<script'.$record['attrs'].'>'.$encoded.'</script>';}$patches[]=[$record['offset'],strlen($record['tag']),$replacement];}
        usort($patches,static function($a,$b){return $b[0]<=>$a[0];});$head=$m[2];foreach($patches as [$offset,$length,$replacement])$head=substr_replace($head,$replacement,$offset,$length);
        $result['html']=$m[1].$head.$m[3].$m[4];$result['schema_status']='candidate';return $result;
    }
}
