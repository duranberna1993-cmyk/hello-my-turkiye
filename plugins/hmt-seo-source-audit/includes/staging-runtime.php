<?php
// Deliberately double-gated. Never used on live, and never coexists with the old SEO owner.
add_action('template_redirect',static function(){
    if(!defined('HMT_SEO_STAGING_APPLY')||HMT_SEO_STAGING_APPLY!==true||!HMT_SEO_Source_Audit::staging()||is_admin()||!is_singular('page')||is_preview()||is_feed()||is_paged()||is_user_logged_in()||($_SERVER['REQUEST_METHOD']??'')!=='GET'||(defined('REST_REQUEST')&&REST_REQUEST)||(function_exists('wp_doing_ajax')&&wp_doing_ajax())||class_exists('HMT_Topic_SEO_Owner'))return;
    $a=get_option(HMT_SEO_Approval::OPTION,[]);if(!is_array($a)||!$a)return;
    try{$p=HMT_SEO_Approval::current($a,HMT_SEO_Source_Audit::staging_base(),(int)get_queried_object_id(),$_SERVER['REQUEST_URI']??'',time());}catch(Throwable $e){return;}
    if(!$p)return;
    if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);
    nocache_headers();
    ob_start(static function($html,$phase)use($p){
        if(!($phase & PHP_OUTPUT_HANDLER_START)||!($phase & PHP_OUTPUT_HANDLER_FINAL)||(int)http_response_code()!==200)return $html;
        try{$r=HMT_SEO_Safe_Head::rewrite($html,$p['profile'],$p['hero_sha256']);return $r['html'];}catch(Throwable $e){return $html;}
    });
},-10000);
