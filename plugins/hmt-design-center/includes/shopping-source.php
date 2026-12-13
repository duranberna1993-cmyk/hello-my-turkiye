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
                if (preg_match('~^(?:https://|/(?!/))~i',$href)) $row['links'][]=[$href,trim($a->textContent)];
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

function hmt_dc_shop_source($city,$lang,$map) {
    if (!is_array($map) || ($map['province']??'')!==$city || !in_array($lang,['tr','en'],true)) return null;
    $tr=(int)($map['tr']['id']??0);
    $en=(int)($map['en']['id']??0);
    if (empty($map['media']) || empty($map['sections']) || !is_array($map['sections'])
        || count($map['sections'])!==7 || !is_array($map['media']) || !isset($map['counts'],$map['related_start'])) return null;
    if (!$tr || !$en || $tr===$en || (int)pll_get_post($tr,'en')!==$en || (int)pll_get_post($en,'tr')!==$tr) return null;
    foreach (['tr'=>$tr,'en'=>$en] as $code=>$id) {
        $post=get_post($id);
        $root=HMT_Registry::verified_page_id($city,$code);
        if (!$root || !HMT_Registry::translation_id($city,$code) || !$post || $post->post_status!=='publish'
            || $post->post_type!=='page' || $post->post_password!=='' || pll_get_post_language($id,'slug')!==$code
            || hmt_dc_topic_from_slug($post->post_name)!=='shopping'
            || !hash_equals($map[$code]['sha256']??'',hash('sha256',$post->post_content))) return null;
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
function hmt_dc_shop_import($city,$lang,$base,$map) {
    $rows=hmt_dc_shop_source($city,$lang,$map);
    if (!$rows) return null;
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

function hmt_dc_shop_items($rows) {
    $out='';
    foreach ($rows as $row) {
        $out.='<h4>'.esc_html($row['title']).'</h4>';
        foreach ($row['text'] as $text) $out.='<p>'.esc_html($text).'</p>';
        foreach ($row['attachments']??[] as [$id,$alt]) {
            if (HMT_IP_Motion_City::public_image_attachment($id)) $out.=wp_get_attachment_image($id,'medium',false,['alt'=>$alt,'loading'=>'lazy']);
        }
        foreach ($row['links'] as [$href,$label]) {
            if ($label!=='' && esc_url($href)) $out.='<a href="'.esc_url($href).'">'.esc_html($label).'</a> ';
        }
    }
    return $out;
}
