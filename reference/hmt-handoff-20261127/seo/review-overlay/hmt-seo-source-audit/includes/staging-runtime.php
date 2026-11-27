<?php
// Deliberately double-gated. Never used on live, and never coexists with the old SEO owner.
add_action('template_redirect',static function(){
    if(!defined('HMT_SEO_STAGING_APPLY')||HMT_SEO_STAGING_APPLY!==true||!HMT_SEO_Source_Audit::staging()||is_admin()||!is_singular('page')||is_preview()||is_feed()||is_paged()||is_user_logged_in()||($_SERVER['REQUEST_METHOD']??'')!=='GET'||(defined('REST_REQUEST')&&REST_REQUEST)||(function_exists('wp_doing_ajax')&&wp_doing_ajax())||class_exists('HMT_Topic_SEO_Owner'))return;
    $a=get_option(HMT_SEO_Approval::OPTION,[]);if(!is_array($a)||!$a)return;
    try{$p=HMT_SEO_Approval::current($a,HMT_SEO_Profile_Resolver::HOME,(int)get_queried_object_id(),$_SERVER['REQUEST_URI']??'',time());}catch(Throwable $e){return;}
    if(!$p)return;
    require_once __DIR__.'/class-dentistry-runtime.php';
    $dentistry=HMT_SEO_Dentistry_Runtime::selected($p['profile']);
    $atomic=null;
    if($dentistry){
        // Never allow a metadata-only fallback for this pair once the atomic candidate is installed.
        if(!defined('HMT_SEO_DENTISTRY_ATOMIC_APPLY')||HMT_SEO_DENTISTRY_ATOMIC_APPLY!==true||!defined('WP_PLUGIN_DIR'))return;
        $review=get_option(HMT_SEO_Dentistry_Runtime::OPTION,[]);
        if(!is_array($review))return;
        try{$atomic=HMT_SEO_Dentistry_Runtime::evidence($a,$review,$p['profile'],WP_PLUGIN_DIR,time());}catch(Throwable $e){return;}
        if(!$atomic||($atomic['hero_sha256']??null)!==$p['hero_sha256'])return;
    }
    if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);
    nocache_headers();
    ob_start(static function($html,$phase)use($p,$dentistry,$atomic){
        if(!($phase & PHP_OUTPUT_HANDLER_START)||!($phase & PHP_OUTPUT_HANDLER_FINAL)||(int)http_response_code()!==200)return $html;
        if($dentistry)return HMT_SEO_Dentistry_Runtime::rewrite($html,$p['profile'],$atomic);
        try{$r=HMT_SEO_Safe_Head::rewrite($html,$p['profile'],$p['hero_sha256']);return $r['html'];}catch(Throwable $e){return $html;}
    });
},-10000);
