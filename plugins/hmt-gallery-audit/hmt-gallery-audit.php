<?php
/**
 * Plugin Name: HMT Gallery Audit - Zonguldak (Read Only)
 * Description: Zonguldak chosen listings' Directorist photo metadata. Administrative draft preview only. Read-only.
 * Version: 0.1.0
 */
if (!defined('ABSPATH')) exit;
add_shortcode('hmt_directorist_gallery_audit', function($atts) {
    if (!current_user_can('manage_options')) return '';
    $path = wp_parse_url(home_url('/'), PHP_URL_PATH);
    if (!is_string($path) || strpos(rtrim($path, '/') . '/', '/hmt-test/') !== 0) return '';
    $ids=[9153,9155,9156,9157,9166,9172,9173,9174,9175,9176,9193,9194,9195,9196,9197,9199,9200,9201,9202,9203,9204,9205,9206,9207,9208,9209,9210,9211,9212,9213,9214,9215,9216,9217,9218,9219,9220,9221,9222,9223,9224,9225];
    $rows=[];
    foreach ($ids as $id) {
        $p = get_post($id);
        if (!$p || $p->post_type !== 'at_biz_dir') continue;
        $featured=get_post_meta($id,'_listing_prv_img',true);
        $slider=get_post_meta($id,'_listing_img',true);
        $thumb=get_post_meta($id,'_thumbnail_id',true);
        $children=get_children(['post_parent'=>$id,'post_type'=>'attachment','post_mime_type'=>'image','posts_per_page'=>-1,'fields'=>'ids']);
        $ids_img=array_values(array_filter(array_map('intval',is_array($children)?$children:[]),'wp_attachment_is_image'));
        $rows[]=[
            'id'=>$id,
            'name'=>get_the_title($id),
            'preview_meta'=>$featured,
            'slider_meta'=>$slider,
            'thumbnail_meta'=>$thumb,
            'attached_image_count'=>count($ids_img),
            'attached_image_ids'=>$ids_img,
            'preview_is_image'=>wp_attachment_is_image(absint(is_numeric($featured)?$featured:0)),
            'thumbnail_is_image'=>wp_attachment_is_image(absint(is_numeric($thumb)?$thumb:0))
        ];
    }
    return '<pre class="hmt-gallery-audit" data-version="0.1.0">' .
        esc_html(wp_json_encode(['rows'=>$rows], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) .
        '</pre>';
});


add_shortcode('hmt_gallery_frontend_audit', function($atts) {
    if (!current_user_can('manage_options')) return '';
    $site_path=wp_parse_url(home_url('/'),PHP_URL_PATH);
    if (!is_string($site_path)||strpos(rtrim($site_path,'/').'/','/hmt-test/')!==0) return '';
    $atts=shortcode_atts(['ids'=>'9155,9172,9193,9199,9217'], $atts);
    $ids=array_slice(array_filter(array_map('absint', explode(',', (string)$atts['ids']))),0,5);
    $res=[];
    foreach($ids as $id) {
        $p=get_post($id);
        if (!$p||$p->post_type!=='at_biz_dir') continue;
        $url=get_permalink($id);
        $photo=absint(get_post_meta($id,'_listing_prv_img',true));
        $image_url=$photo ? wp_get_attachment_url($photo) : '';
        $stem=$image_url?pathinfo((string)wp_parse_url($image_url,PHP_URL_PATH),PATHINFO_FILENAME):'';
        $r=wp_remote_get($url,['timeout'=>7,'redirection'=>2,'sslverify'=>true,'headers'=>['User-Agent'=>'HMT-Gallery-Admin-Audit/0.2']]);
        $row=['id'=>$id,'url'=>$url,'preview_id'=>$photo];
        if(is_wp_error($r)){$row['error']=$r->get_error_message();$res[]=$row;continue;}
        $body=(string)wp_remote_retrieve_body($r);
        $images=[];
        if(preg_match_all('~<img\b[^>]*\bsrc\s*=\s*["\']([^"\']+)~i',$body,$match))$images=$match[1];
        $matches=array_values(array_filter($images,static function($u) use($stem){return strlen($stem)>3&&strpos($u,$stem)!==false;}));
        $row['http']=(int)wp_remote_retrieve_response_code($r);
        $row['html_bytes']=strlen($body);
        $row['total_image_elements']=count($images);
        $row['matching_image_elements']=count($matches);
        $row['matches']=$matches;
        $row['contains_directorist_markup']=stripos($body,'directorist')!==false;
        $row['contains_gallery_markup']=preg_match('~class=["\'][^"\']*(?:gallery|slider)[^"\']*["\']~i',$body)===1;
        $row['image_sources']=$images;
        $row['preview_stem_in_html']=strlen($stem)>3 && strpos($body,$stem)!==false;
        $row['legacy_zng_webp_in_html']=strpos($body,'zonguldak-business-art/zng-')!==false;
        $row['gallery_word_occurrences']=substr_count(strtolower($body),'gallery');
        $classes=[];
        if(preg_match_all('~class=["\']([^"\']+)["\']~i',$body,$cl)) {
            foreach($cl[1] as $c) {
                if(preg_match('~hmt|directorist|detail|gallery|hero|cover|photo|media|slider~i',$c)) $classes[$c]=true;
            }
        }
        $row['relevant_classes']=array_slice(array_keys($classes),0,60);
        $pos=strpos($body,'<h1');
        $row['h1_excerpt']=$pos!==false?substr($body,$pos,600):'';

        $res[]=$row;
    }
    return '<pre class="hmt-gallery-frontend-audit">'.esc_html(wp_json_encode(['rows'=>$res],JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)).'</pre>';
});
