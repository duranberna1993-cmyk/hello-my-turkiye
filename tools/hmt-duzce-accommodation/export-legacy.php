<?php
/** CLI-only recovery of original Duzce business facts; no import or file deployment. */
if (PHP_SAPI !== 'cli' || $argc !== 1) exit(2);
function hmt_export_need($ok, $msg) { if (!$ok) throw new RuntimeException($msg); }
function hmt_export_rows($sql) {
    global $wpdb;
    $rows = $wpdb->get_results($sql, ARRAY_A);
    hmt_export_need(is_array($rows) && !$wpdb->last_error, 'Read query failed');
    return $rows;
}
$root = '/home/hellomyt/public_html/hmt-test';
$tx = false;
try {
    hmt_export_need(realpath($root) === $root, 'Staging path mismatch');
    $path = dirname(__DIR__, 2).'/docs/duzce-legacy-business-recovery-20261212.json';
    $manifest = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    hmt_export_need(($manifest['status'] ?? '') === 'legacy_identity_recovery_not_importable', 'Inventory mismatch');
    $expected = [];
    foreach (['restaurants'=>350, 'accommodation'=>85] as $group=>$count) {
        hmt_export_need(count($manifest[$group] ?? []) === $count, 'Inventory count mismatch');
        foreach ($manifest[$group] as $r) {
            $id = (int)$r['legacy_id'];
            hmt_export_need($id > 0 && !isset($expected[$id]), 'Duplicate or invalid legacy ID');
            $expected[$id] = $r;
        }
    }
    $_SERVER['HTTP_HOST'] = $_SERVER['SERVER_NAME'] = 'staging.hellomyturkiye.com';
    $_SERVER['HTTPS']='on'; $_SERVER['SERVER_PORT']=443;
    $_SERVER['REQUEST_METHOD']='GET'; $_SERVER['REQUEST_URI']='/';
    define('WP_USE_THEMES', false);
    require $root.'/wp-load.php';
    global $wpdb;
    hmt_export_need(DB_NAME === 'hellomyt_hmttest' && $wpdb->prefix === 'wpjm_'
        && rtrim(get_option('home'),'/') === 'https://staging.hellomyturkiye.com'
        && rtrim(get_option('siteurl'),'/') === 'https://staging.hellomyturkiye.com'
        && (string)get_option('blog_public') === '0', 'Staging identity/noindex mismatch');
    hmt_export_need($wpdb->query('START TRANSACTION READ ONLY') !== false, 'Read-only transaction unavailable');
    $tx = true;
    $ids = implode(',', array_keys($expected));
    $records = [];
    $rows = hmt_export_rows("SELECT ID,post_type,post_title,post_name,post_status FROM {$wpdb->posts} WHERE ID IN ($ids)");
    foreach ($rows as $r) {
        $id=(int)$r['ID'];
        hmt_export_need($r['post_type'] === $expected[$id]['post_type'], 'Legacy type changed: '.$id);
        $records[$id] = ['post'=>$r,'facts'=>[], 'attachments'=>[], 'terms'=>[], 'previous_address_audit'=>$expected[$id]['old_address_audit']];
    }
    hmt_export_need(count($records) === 435, 'Missing original records; reconcile before export');
    // Exact public-business field candidates only. Unknown keys are counted, not exported.
    $base=['adres','address','ilce','district','kategori','category','telefon','tel','phone','website','web','web_sitesi','foto','fotograf','gorsel','image','images','gallery','galeri','google_maps','google_harita','maps','map_url','calisma_saatleri','saatler','opening_hours','puan','rating','google_puan','yorum_sayisi','google_yorum','review_count','hizmet_turu','konaklama_turu','tur','tip','lat','lng','latitude','longitude'];
    $allowed=['_thumbnail_id'];
    foreach($base as $k) foreach(['','_','hmt_','_hmt_'] as $prefix) $allowed[]=$prefix.$k;
    $keys=[];
    $keyRows=hmt_export_rows("SELECT meta_key, COUNT(DISTINCT post_id) AS n FROM {$wpdb->postmeta} WHERE post_id IN ($ids) GROUP BY meta_key ORDER BY meta_key");
    foreach ($keyRows as $r) if (!preg_match('/pass|secret|token|auth|email|mail|user|owner|key|session|cookie/i',$r['meta_key'])) $keys[$r['meta_key']]=(int)$r['n'];
    $quoted=implode(',',array_map(static fn($k)=>"'".esc_sql($k)."'",$allowed));
    foreach(hmt_export_rows("SELECT post_id,meta_key,meta_value FROM {$wpdb->postmeta} WHERE post_id IN ($ids) AND meta_key IN ($quoted) ORDER BY post_id,meta_id") as $r) {
        $records[(int)$r['post_id']]['facts'][$r['meta_key']][]=$r['meta_value'];
    }
    foreach(hmt_export_rows("SELECT ID,post_parent,post_title,post_mime_type FROM {$wpdb->posts} WHERE post_type='attachment' AND post_parent IN ($ids) AND post_mime_type LIKE 'image/%' ORDER BY ID") as $r) $records[(int)$r['post_parent']]['attachments'][]=$r;
    foreach(hmt_export_rows("SELECT r.object_id,t.term_id,t.name,t.slug,tt.taxonomy,tt.parent FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id=r.term_taxonomy_id JOIN {$wpdb->terms} t ON t.term_id=tt.term_id WHERE r.object_id IN ($ids) ORDER BY r.object_id,t.term_id") as $r) $records[(int)$r['object_id']]['terms'][]=$r;
    // Existing listing identities only, to allow cross-city duplicate review.
    $directory=hmt_export_rows("SELECT ID,post_title,post_name,post_status FROM {$wpdb->posts} WHERE post_type='at_biz_dir' ORDER BY ID");
    $dirIds=implode(',',array_map(static fn($r)=>(int)$r['ID'],$directory));
    $directoryTerms=$dirIds===''?[]:hmt_export_rows("SELECT r.object_id,t.term_id,t.slug,tt.taxonomy,tt.parent FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id=r.term_taxonomy_id JOIN {$wpdb->terms} t ON t.term_id=tt.term_id WHERE r.object_id IN ($dirIds) AND tt.taxonomy IN ('at_biz_dir-location','at_biz_dir-category') ORDER BY r.object_id,t.term_id");
    $out=['status'=>'private_read_only_review_not_importable','site'=>'https://staging.hellomyturkiye.com','legacy_count'=>count($records),'public_fact_key_candidates'=>$allowed,'non_sensitive_meta_key_counts'=>$keys,'legacy_records'=>array_values($records),'existing_directory_identities'=>$directory,'directory_terms'=>$directoryTerms];
    hmt_export_need($wpdb->query('ROLLBACK') !== false, 'Read-only transaction close failed'); $tx=false;
    echo json_encode($out,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
} catch(Throwable $e) {
    if ($tx) $wpdb->query('ROLLBACK');
    fwrite(STDERR,'STOP: '.$e->getMessage().PHP_EOL); exit(1);
}
