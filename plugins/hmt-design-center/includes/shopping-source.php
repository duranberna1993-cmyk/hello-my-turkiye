<?php
/** Read-only source bindings. Never execute post shortcodes or copy legacy HTML. */
if (!defined('ABSPATH')) exit;

function hmt_dc_shop_inventory($html) {
    if (!class_exists('DOMDocument') || !is_string($html) || $html === '' || strlen($html)>2000000) return null;
    $doc = new DOMDocument();
    if (!$doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)) return null;
    $xp = new DOMXPath($doc);
    $result = ['cards'=>[], 'products'=>[], 'districts'=>[]];
    foreach (['cards'=>'card','products'=>'product','districts'=>'district'] as $group=>$class) {
        foreach ($xp->query("//*[contains(concat(' ',normalize-space(@class),' '),' $class ')]") as $node) {
            $title = trim($xp->evaluate('string(.//h3)', $node));
            if ($title === '') continue;
            $row = ['title'=>$title, 'text'=>[], 'links'=>[], 'photos'=>[]];
            foreach ($xp->query('.//p',$node) as $p) $row['text'][] = trim($p->textContent);
            foreach ($xp->query('self::a|.//a',$node) as $a) {
                $href=$a->getAttribute('href');
                if (preg_match('~^(?:https://|/(?!/))~i',$href)) $row['links'][]=[$href,$a->isSameNode($node) ? $title : trim($a->textContent)];
            }
            foreach ($xp->query('.//img|.//*[@style]',$node) as $img) {
                $url=$img->getAttribute('src');
                if (!$url && preg_match('~url\(\s*["\x27]?([^"\x27)]+)~i',$img->getAttribute('style'),$m)) $url=$m[1];
                if ($url) $row['photos'][]=[$url,$img->getAttribute('alt')];
            }
            $result[$group][]=$row;
        }
    }
    return $result;
}

function hmt_dc_shop_source($city,$lang,$map,&$error=null) {
    if (!is_array($map) || ($map['province']??'')!==$city || !in_array($lang,['tr','en'],true)) return null;
    $tr=(int)($map['tr']['id']??0);
    $en=(int)($map['en']['id']??0);
    if (empty($map['media']) || empty($map['sections']) || !is_array($map['sections'])
        || !is_array($map['media']) || !isset($map['counts'],$map['related_start'])
        || !function_exists('hmt_dc_standard_chapter_bounds')) return null;
    $bounds=hmt_dc_standard_chapter_bounds('shopping');
    if (count($map['sections'])<$bounds['min'] || count($map['sections'])>$bounds['max']) return null;
    if (!$tr || !$en || $tr===$en || (int)pll_get_post($tr,'en')!==$en || (int)pll_get_post($en,'tr')!==$tr) return null;
    foreach (['tr'=>$tr,'en'=>$en] as $code=>$id) {
        $post=get_post($id);
        $root=HMT_Registry::verified_page_id($city,$code);
        if (!$root || !HMT_Registry::translation_id($city,$code) || !$post || $post->post_status!=='publish'
            || $post->post_type!=='page' || $post->post_password!=='' || pll_get_post_language($id,'slug')!==$code
            || hmt_dc_topic_from_slug($post->post_name)!=='shopping') return null;
        if (!hash_equals($map[$code]['sha256']??'',hash('sha256',$post->post_content))) {
            $error=strtoupper($code).' kaynak sayfa SHA-256 değeri değişmiş.';
            return null;
        }
        // A historical translated parent may supply data only. Never use it as a route.
        if (!$post->post_parent) return null;
        $parent=get_post($post->post_parent);
        if (!$parent || $parent->post_type!=='page' || $parent->post_status!=='publish' || $parent->post_password!==''
            || pll_get_post_language($parent->ID,'slug')!==$code || (int)$parent->ID!==(int)$map[$code]['parent']) return null;
        if ((int)$parent->ID!==$root && ($code!=='en' || (int)pll_get_post($parent->ID,'tr')!==HMT_Registry::verified_page_id($city,'tr'))) return null;
        if ($code===$lang) $html=$post->post_content;
    }
    $rows=hmt_dc_shop_inventory($html);
    if (!$rows || array_map('count',$rows)!==$map['counts']) return null;
    foreach ($map['media'] as $media) {
        $path=get_post_meta($media,'_wp_attached_file',true);
        if (!is_int($media) || !is_string($path) || !$path || strpos($html,'/uploads/'.$path)===false || !wp_attachment_is_image($media)
            || !is_file((string)get_attached_file($media))
            || !is_callable(['HMT_IP_Motion_City','public_image_attachment'])
            || !HMT_IP_Motion_City::public_image_attachment($media)) return null;
    }
    return $rows;
}

// Build only explicitly mapped sections. Missing sections remain gaps in signed previews.
function hmt_dc_shop_import($city,$lang,$base,$map,&$error=null) {
    $rows=hmt_dc_shop_source($city,$lang,$map,$error);
    if (!$rows) return null;
    $base['source_page']=(int)$map[$lang]['id'];
    $base['province']=$city;
    $base['language']=$lang;
    $base['cover_id']=$map['media'][0];
    $base['chapters']=$base['intro']['nav']=$base['gaps']=[];
    $base['district_rows']=$rows['districts'];
    $base['related_rows']=array_slice($rows['cards'],$map['related_start']);
    foreach ($map['sections'] as $id=>$slot) {
        $label=$slot[$lang];
        $base['intro']['nav'][]=['href'=>'#'.$id,'label'=>$label];
        $ch=['id'=>$id,'title'=>$label,'items'=>[],'media_id'=>$slot['photo']??0];
        if ($ch['media_id'] && !in_array($ch['media_id'],$map['media'],true)) return null;
        foreach ($slot['rows']??[] as $group=>$indices) foreach ($indices as $i) {
            if (empty($rows[$group][$i]['text'])) return null;
            $item=$rows[$group][$i];
            foreach ($item['photos'] as [$url,$alt]) {
                foreach ($map['media'] as $media) {
                    if (str_ends_with($url,'/uploads/'.get_post_meta($media,'_wp_attached_file',true))) {
                        if ($media===$ch['media_id']) $ch['alt']=$alt?:$item['title'];
                        else $item['attachments'][]=[$media,$alt?:$item['title']];
                    }
                }
            }
            $ch['items'][]=$item;
        }
        if (!$ch['items'] || !$ch['media_id']) $base['gaps'][]=$label;
        $base['chapters'][]=$ch;
    }
    return $base;
}

// Physical guides share the panel's Registry, ancestry and Polylang checks.
// A signed preview or an old source post is never itself a public target.
function hmt_dc_shop_guide_url($city,$lang,$topic) {
    if (!function_exists('hmt_dc_preview_page_id') || !function_exists('pll_get_post_language')
        || !in_array($lang,['tr','en'],true) || !$topic || $topic==='hospitals'
        || !class_exists('HMT_Registry') || !HMT_Registry::translation_id($city,$lang)) return '';
    $id=hmt_dc_preview_page_id($topic,$city,$lang);
    $page=$id ? get_post($id) : null;
    if (!$page || $page->post_type!=='page' || $page->post_status!=='publish' || $page->post_password!==''
        || pll_get_post_language($id,'slug')!==$lang || hmt_dc_province_for_page_id($id)!==$city
        || ($topic!=='home' && ($id===HMT_Registry::verified_page_id($city,$lang)
            || hmt_dc_topic_from_slug($page->post_name)!==$topic || trim($page->post_content)===''))) return '';
    return (string)get_permalink($id);
}

function hmt_dc_shop_item_url($href,$city,$lang) {
    $parts=wp_parse_url($href);
    if (!$parts || isset($parts['user']) || isset($parts['pass'])) return '';
    $host=strtolower($parts['host']??'');
    if ($host && !in_array($host,[wp_parse_url(home_url('/'),PHP_URL_HOST),'hellomyturkiye.com','www.hellomyturkiye.com','staging.hellomyturkiye.com'],true)) {
        return ($parts['scheme']??'')==='https' ? $href : '';
    }
    $path=trim(preg_replace('~^/hmt-test(?:/|$)~','/', $parts['path']??''),'/');
    parse_str($parts['query']??'', $query);
    $topic=$query['hmt_konu']??'';
    if (!is_string($topic)) return '';
    if (!$topic && ($path==='' || $path==='en') && !$query) {
        return hmt_dc_shop_home_url($lang);
    }
    if (!$topic) {
        $slug=rawurldecode(basename($path));
        if (isset($query['page_id']) && is_numeric($query['page_id'])) {
            $slug=(string)get_post_field('post_name',(int)$query['page_id']);
        }
        $topic=$slug===$city ? 'home' : hmt_dc_topic_from_slug($slug);
        if (!$topic && $path!=='' && !$query) {
            // A district can have its own existing descendant outside the topic list.
            $source=url_to_postid(home_url('/'.$path.'/'));
            $id=$source ? (int)pll_get_post($source,$lang) : 0;
            $page=$id ? get_post($id) : null;
            if (!$page || $page->post_type!=='page' || $page->post_status!=='publish'
                || $page->post_password!=='' || trim($page->post_content)===''
                || pll_get_post_language($id,'slug')!==$lang || hmt_dc_province_for_page_id($id)!==$city
                || hmt_dc_topic_from_slug($page->post_name)!=='') return '';
            return (string)get_permalink($id);
        }
    }
    $url=hmt_dc_shop_guide_url($city,$lang,$topic);
    return $url && !empty($parts['fragment']) ? $url.'#'.$parts['fragment'] : $url;
}

function hmt_dc_shop_home_url($lang) {
    $home=function_exists('pll_home_url') ? pll_home_url($lang) : '';
    $path=wp_parse_url((string)$home,PHP_URL_PATH);
    if (!$path) $path='/';
    return home_url(preg_replace('~^/hmt-test(?:/|$)~','/',$path));
}

function hmt_dc_shop_items($rows,$city='',$lang='tr',$cards=false) {
    $out='';
    foreach ($rows as $row) {
        $title=trim($row['title']);
        $text=array_unique(array_diff(array_map('trim',$row['text']),['',$title]));
        $heading=esc_html($title);
        $actions=[];
        foreach ($row['links'] as [$href,$label]) {
            $url=esc_url(hmt_dc_shop_item_url($href,$city,$lang));
            if (!$url || isset($actions[$url])) continue;
            // A wrapping anchor's textContent includes the entire original card.
            $wrapper=$label===$title || (str_contains($label,$title) && $text && str_contains($label,reset($text)));
            if (!$actions && ($wrapper || ($cards && $label===''))) {
                $heading='<a href="'.$url.'">'.$heading.'</a>';
                $actions[$url]='';
            } elseif ($label!=='') {
                $actions[$url]='<a href="'.$url.'">'.esc_html($label).'</a> ';
            }
        }
        $out.='<article class="hmtshop-panel"><div class="hmtshop-copy"><h4>'.$heading.'</h4>';
        if (!$cards) $out.='<div class="hmtshop-panel-text">';
        foreach ($text as $p) $out.='<p>'.esc_html($p).'</p>';
        if (!$cards) $out.='</div><div class="hmtshop-panel-media">';
        foreach ($row['attachments']??[] as [$id,$alt]) {
            if (HMT_IP_Motion_City::public_image_attachment($id)) $out.=wp_get_attachment_image($id,'medium',false,['alt'=>$alt,'loading'=>'lazy']);
        }
        if (!$cards) $out.='</div><div class="hmtshop-panel-links">';
        $out.=implode('',$actions).($cards?'':'</div>').'</div></article>';
    }
    return $out==='' ? '' : '<div class="hmtshop-panels">'.$out.'</div>';
}
