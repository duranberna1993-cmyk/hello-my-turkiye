<?php
/**
 * Create-only editorial deployment. No database writes, imports or PHP plugin
 * modifications. Invoke from the checked-out repository using PHP CLI.
 * --check | --apply | --rollback
 * Actual HTTP/visual acceptance remains a separate gate.
 */
if (PHP_SAPI !== 'cli' || $argc !== 2 || !in_array($argv[1], ['--check','--apply','--rollback'], true)) {
    fwrite(STDERR, "Usage: php editorial-install.php --check|--apply|--rollback\n"); exit(2);
}
$mode=$argv[1];
$root='/home/hellomyt/public_html/hmt-test';
$repo=dirname(__DIR__,2);
$dir=$root.'/wp-content/plugins/hmt-design-center/data/accommodation';
$state='/home/hellomyt/HMT-DUZCE-STAY-EDITORIAL-20261212';
function fail_stay($message) { throw new RuntimeException($message); }
function blob_stay($bytes) { return sha1('blob '.strlen($bytes)."\0".$bytes); }
function regular_stay($path) { return !is_link($path) && is_file($path); }
function file_stay($path) {
    if (!regular_stay($path)) fail_stay('Not a regular file: '.$path);
    $data=file_get_contents($path);
    if ($data===false) fail_stay('Read failed: '.$path);
    return $data;
}
function absent_stay($path) { return !file_exists($path) && !is_link($path); }
function exclusive_stay($path,$bytes) {
    $f=fopen($path,'xb');
    if (!$f) fail_stay('Exclusive create failed: '.$path);
    try {
        $n=fwrite($f,$bytes);
        if ($n!==strlen($bytes) || !fflush($f)) fail_stay('Write failed: '.$path);
    } catch (Throwable $e) {
        fclose($f);
        if (regular_stay($path)) unlink($path);
        throw $e;
    }
    fclose($f);
}
$hashes=[
    'duzce.json'=>'4bc53593fd41bbc792393cf3ce4cf08b09f9ce13',
    'duzce.en.json'=>'657077802e13399d72d71ca161eada14e426b570'
];
$protected=[
    'includes/accommodation-editorial.php'=>'4f2c2f9034a91b5ef4af9202b4484ddda41e1b9d',
    'data/accommodation/shared.json'=>'a57b0f8bcb37d1762522f3e8e7fa3b043d7fec4a',
    'data/accommodation/shared.en.json'=>'2af1272c9ae2afd242b1dc58784b6b41dc83cb57'
];
$created=[]; $receiptCreated=false; $lock=null;
try {
    if (realpath($root)!==$root || realpath($dir)!==$dir) fail_stay('Unexpected staging directory');
    $_SERVER['HTTP_HOST']='staging.hellomyturkiye.com';
    $_SERVER['SERVER_NAME']=$_SERVER['HTTP_HOST'];
    $_SERVER['HTTPS']='on'; $_SERVER['SERVER_PORT']=443;
    $_SERVER['REQUEST_METHOD']='GET'; $_SERVER['REQUEST_URI']='/';
    define('WP_USE_THEMES',false);
    require $root.'/wp-load.php';
    if (rtrim((string)get_option('home'),'/')!=='https://staging.hellomyturkiye.com'
        || rtrim((string)get_option('siteurl'),'/')!=='https://staging.hellomyturkiye.com'
        || (string)get_option('blog_public')!=='0') fail_stay('Staging/noindex mismatch');
    if (!is_dir($state)) {
        if ($mode==='--rollback') fail_stay('No deployment receipt');
        if ($mode==='--apply' && !mkdir($state,0700)) fail_stay('Cannot create receipt directory');
    }
    if (is_dir($state)) {
        if (realpath($state)!==$state) fail_stay('Invalid receipt directory');
        if (is_link($state.'/lock')) fail_stay('Invalid lock');
        if ($mode!=='--check') {
            $lock=fopen($state.'/lock','c');
            if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) fail_stay('Another deployment is active');
        }
    }
    $receipt=$state.'/receipt.json';
    if ($mode==='--rollback') {
        $record=json_decode(file_stay($receipt),true,512,JSON_THROW_ON_ERROR);
        if (($record['root']??null)!==$root || ($record['created']??null)!==$hashes) fail_stay('Receipt mismatch');
        foreach ($hashes as $name=>$sha) {
            $path=$dir.'/'.$name;
            if (!absent_stay($path) && blob_stay(file_stay($path))!==$sha) fail_stay('File changed after deployment: '.$name);
        }
        foreach ($hashes as $name=>$sha) {
            $path=$dir.'/'.$name;
            if (!absent_stay($path) && !unlink($path)) fail_stay('Rollback failed: '.$name);
        }
        if (!unlink($receipt)) fail_stay('Receipt removal failed');
        echo "PASS: own editorial files removed; previous absence restored\n";
    } else {
        if (!function_exists('hmt_dc_stay_city_data') || !function_exists('hmt_dc_stay_shared_scope')) fail_stay('Active provider unavailable');
        foreach ($protected as $path=>$sha) {
            if (blob_stay(file_stay(dirname($dir,2).'/'.$path))!==$sha) fail_stay('Protected source differs: '.$path.'; review current source instead of overwriting');
        }
        if (!absent_stay($receipt)) fail_stay('Existing receipt; no repeat deployment');
        if (!class_exists('HMT_Registry') || !function_exists('pll_get_post')) fail_stay('Registry/Polylang unavailable');
        $p=HMT_Registry::province('duzce');
        if (!is_array($p) || ($p['shared_guide']??false)!==true
            || (int)HMT_Registry::verified_page_id('duzce','tr')!==219
            || (int)HMT_Registry::verified_page_id('duzce','en')!==1723
            || (int)pll_get_post(219,'en')!==1723 || (int)pll_get_post(1723,'tr')!==219)
            fail_stay('City route identity mismatch');
        $data=[]; $signatures=[];
        foreach ($hashes as $name=>$sha) {
            if (!absent_stay($dir.'/'.$name)) fail_stay('Existing city file; no overwrite: '.$name);
            $bytes=file_stay($repo.'/plugins/hmt-design-center/data/accommodation/'.$name);
            if (blob_stay($bytes)!==$sha) fail_stay('Candidate hash mismatch: '.$name);
            $d=json_decode($bytes,true,512,JSON_THROW_ON_ERROR);
            $lang=$name==='duzce.json'?'tr':'en';
            $keys=array_column($d['editorial']??[],'key');
            $districts=array_column($d['editorial'][0]['cards']??[],'district_slug');
            $counts=array_map(static function($s){return count($s['cards']??$s['qa']??[]);},$d['editorial']??[]);
            if (($d['province']??'')!=='duzce' || ($d['language']??'')!==$lang
                || $keys!==['districts','types','plans','tips','faq']
                || $districts!==['merkez','akcakoca','golyaka','kaynasli','yigilca','cumayeri','cilimli','gumusova']
                || $counts!==[8,5,4,4,5] || count($d['intro']['cards']??[])!==3)
                fail_stay('Candidate schema mismatch: '.$name);
            $signatures[]=[ $keys,$districts,$counts,array_column($d['editorial'][2]['links']??[],'topic') ];
            $data[$name]=$bytes;
        }
        if ($signatures[0]!==$signatures[1]) fail_stay('TR/EN parity mismatch');
        echo "PASS: staging identity, protected sources, candidate hashes and TR/EN schema\n";
        if ($mode==='--apply') {
            // Record previous absence before writing either file, for interruption recovery.
            exclusive_stay($receipt,json_encode(['root'=>$root,'created'=>$hashes],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n");
            $receiptCreated=true;
            foreach ($data as $name=>$bytes) {
                exclusive_stay($dir.'/'.$name,$bytes);
                $created[]=$name;
                if (blob_stay(file_stay($dir.'/'.$name))!==$hashes[$name]) fail_stay('Post-write mismatch: '.$name);
            }
            echo "PASS: two new editorial files only; HTTP/visual acceptance pending\n";
        }
    }
} catch (Throwable $e) {
    $clean=true;
    foreach (array_reverse($created) as $name) {
        $path=$dir.'/'.$name;
        if (!regular_stay($path) || blob_stay(file_stay($path))!==$hashes[$name] || !unlink($path)) $clean=false;
    }
    if ($receiptCreated && $clean && is_file($receipt)) unlink($receipt);
    fwrite(STDERR,'STOP: '.$e->getMessage()."\n");
    if (!$clean) fwrite(STDERR,"Manual rollback review required; receipt retained\n");
    exit(1);
} finally {
    if (is_resource($lock)) { flock($lock,LOCK_UN); fclose($lock); }
}
