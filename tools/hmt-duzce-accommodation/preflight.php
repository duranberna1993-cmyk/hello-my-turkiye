<?php
/**
 * Read-only CLI preflight for the shared HMT accommodation import.
 * This is an operator tool outside wp-content, not a WordPress plugin.
 * Args: exact staging WP root and audited inventory path.
 */
if (PHP_SAPI !== 'cli' || $argc !== 3) { fwrite(STDERR, "CLI arguments required\n"); exit(2); }
function stop_preflight($m) { fwrite(STDERR, "STOP: ".$m.PHP_EOL); exit(1); }
$root = realpath($argv[1]);
if ($root !== '/home/hellomyt/public_html/hmt-test') stop_preflight('Unexpected WordPress root');
$raw = file_get_contents($argv[2]);
$d = json_decode($raw, true);
if (!is_array($d) || ($d['status'] ?? '') !== 'audit_only_not_importable' || ($d['city'] ?? '') !== 'duzce'
    || count($d['legacy_records'] ?? []) !== 85 || count($d['official_operating_certificate_entries'] ?? []) !== 72)
    stop_preflight('Unexpected inventory');
$_SERVER['HTTP_HOST'] = 'staging.hellomyturkiye.com';
$_SERVER['SERVER_NAME'] = $_SERVER['HTTP_HOST'];
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = 443;
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';
define('WP_USE_THEMES', false);
require $root.'/wp-load.php';
if (rtrim((string)get_option('home'),'/') !== 'https://staging.hellomyturkiye.com'
    || rtrim((string)get_option('siteurl'),'/') !== 'https://staging.hellomyturkiye.com'
    || (string)get_option('blog_public') !== '0') stop_preflight('Staging identity/noindex mismatch');
if (!function_exists('pll_get_term') || !function_exists('pll_get_term_language') || !function_exists('pll_get_post_language'))
    stop_preflight('Polylang unavailable');
global $wpdb;
$legacy = [];
foreach ($d['legacy_records'] as $row) {
    $id = (int)$row['legacy_id'];
    $p = get_post($id);
    $entry = ['id'=>$id,'expected_name'=>$row['name'],'present'=>false];
    if ($p && $p->post_type === 'hmt_konaklama') {
        $entry['present']=true; $entry['title']=$p->post_title; $entry['status']=$p->post_status;
        $entry['meta']=array();
        foreach (get_post_meta($id) as $key=>$values) {
            // Restrict export to potential public listing facts and media.
            if (preg_match('/password|secret|token|auth|key|email|mail|owner|user/i',$key)) continue;
            if (preg_match('/adres|address|telefon|phone|ilce|district|konum|location|kategori|category|^_thumbnail_id$|gorsel|image|gallery|foto|website|^_web$/i',$key)) {
                $entry['meta'][$key]=array_values(array_filter($values,'is_scalar'));
            }
        }
        $entry['thumbnail_id']=(int)get_post_thumbnail_id($id);
        $entry['attachments']=array_map('intval',get_posts(['post_type'=>'attachment','post_status'=>'inherit','post_parent'=>$id,'posts_per_page'=>-1,'fields'=>'ids','suppress_filters'=>true]));
    }
    $legacy[]=$entry;
}
$tax=[];
$obs=$d['staging_readonly_observations'];
$ids=array_merge([(int)$obs['city_term_id']],array_values($obs['district_term_candidates']),[(int)$obs['accommodation_category_id']]);
foreach ($ids as $id) {
    $term=get_term((int)$id);
    if (!$term || is_wp_error($term)) { $tax[]=['id'=>$id,'error'=>'missing']; continue; }
    $en=(int)pll_get_term($id,'en');
    $tax[]=['id'=>$id,'taxonomy'=>$term->taxonomy,'slug'=>$term->slug,'parent'=>(int)$term->parent,
        'language'=>pll_get_term_language($id,'slug'),'en_id'=>$en,
        'reciprocal'=>$en>0 && (int)pll_get_term($en,'tr')===(int)$id];
}
$all=get_posts(['post_type'=>'at_biz_dir','post_status'=>['publish','draft','pending','private','trash'],'posts_per_page'=>-1,
    'fields'=>'ids','suppress_filters'=>true,'lang'=>'']);
$inventory_titles=[];
foreach ($d['legacy_records'] as $row) $inventory_titles[]=sanitize_title($row['name']);
foreach ($d['official_operating_certificate_entries'] as $row) $inventory_titles[]=sanitize_title($row['name']);
$matches=[];
foreach ($all as $id) {
    $p=get_post($id); if (!$p) continue;
    $terms=wp_get_object_terms($id,'at_biz_dir-location',['fields'=>'ids']);
    if (is_wp_error($terms)) stop_preflight('Listing term read failed');
    $scoped=(bool)array_intersect(array_map('intval',$terms),array_slice($ids,0,-1));
    $same_name=in_array(sanitize_title($p->post_title),$inventory_titles,true);
    if (!$scoped && !$same_name) continue;
    $matches[]=['id'=>(int)$id,'title'=>$p->post_title,'status'=>$p->post_status,'location_ids'=>$terms,
        'scope_match'=>$scoped,'name_match'=>$same_name,'lang'=>pll_get_post_language($id,'slug'),
        'source_id'=>get_post_meta($id,'_hmt_import_source_id',true),
        'translation_source'=>(int)get_post_meta($id,'_hmt_listing_translation_source',true),
        'address'=>get_post_meta($id,'_address',true),'phone'=>get_post_meta($id,'_phone',true)];
}
echo wp_json_encode(['mode'=>'read_only_preflight_not_import','legacy'=>$legacy,'taxonomies'=>$tax,
    'listing_candidates'=>$matches,'directory_total_seen'=>count($all)], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
