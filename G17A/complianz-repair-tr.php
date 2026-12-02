<?php
$_SERVER["HTTP_HOST"]="staging.hellomyturkiye.com";$_SERVER["HTTPS"]="on";$_SERVER["REQUEST_URI"]="/";require "wp-load.php";if(realpath(ABSPATH)!=="/home/hellomyt/public_html/hmt-test"||DB_NAME!=="hellomyt_hmttest"||$GLOBALS["wpdb"]->prefix!=="wpjm_"||get_option("blog_public")!=="0"){fwrite(STDERR,"Staging guard failed\n");exit(1);}
$backup=$argv[1]??'';
if(!str_starts_with($backup,'/home/hellomyt/hmt-g15-backups/g17a-cmplz-tr.')||realpath($backup)!==$backup)exit(2);
$banner=cmplz_get_cookiebanner(1);
$tr=PLL()->model->get_language('tr');
$en=PLL()->model->get_language('en');
$key='_pll_strings_translations';
$original=get_term_meta($tr->term_id,$key,true);
$english=get_term_meta($en->term_id,$key,true);
$approved = json_decode(<<<'MAP'
{"header":"Manage Consent","revoke":"Manage consent","dismiss":"Deny","accept":"Accept","accept_informational":"Accept","message_optout":"To provide the best experiences, we use technologies like cookies to store and/or access device information. Consenting to these technologies will allow us to process data such as browsing behavior or unique IDs on this site. Not consenting or withdrawing consent may adversely affect certain features and functions.","save_preferences":"Save preferences","view_preferences":"View preferences","category_functional":"Functional","category_all":"Marketing","category_stats":"Statistics","category_prefs":"Preferences","functional_text":"The technical storage or access is strictly necessary for the legitimate purpose of enabling the use of a specific service explicitly requested by the subscriber or user, or for the sole purpose of carrying out the transmission of a communication over an electronic communications network.","statistics_text":"The technical storage or access that is used exclusively for statistical purposes.","statistics_text_anonymous":"The technical storage or access that is used exclusively for anonymous statistical purposes. Without a subpoena, voluntary compliance on the part of your Internet Service Provider, or additional records from a third party, information stored or retrieved for this purpose alone cannot usually be used to identify you.","preferences_text":"The technical storage or access is necessary for the legitimate purpose of storing preferences that are not requested by the subscriber or user.","marketing_text":"The technical storage or access is required to create user profiles to send advertising, or to track the user on a website or across several websites for similar marketing purposes.","message_optin":"At Hello My Türkiye, we value your privacy. We may use cookies and similar technologies to ensure our website functions properly, remember your preferences and, with your consent, analyse website usage statistics. You can accept, reject or manage your preferences in detail. You can change your choices at any time."}
MAP,true,512,JSON_THROW_ON_ERROR);
$normalize=static fn($s)=>trim(wp_strip_all_tags(html_entity_decode($s,ENT_QUOTES|ENT_HTML5,'UTF-8')));
$bySource=[];
foreach($approved as $field=>$translation){
    $source=$banner->$field??null;
    if(is_string($source)&&$normalize($source)!==$normalize($translation)) {
        $bySource[$normalize($source)][$normalize($translation)]=$field;
    }
}
$snapshot=serialize(['tr'=>[$tr->term_id,$original],'en'=>[$en->term_id,$english]]);
$path=$backup.'/translations.ser';
if(file_put_contents($path,$snapshot)!==strlen($snapshot) || hash_file('sha256',$path)!==hash('sha256',$snapshot))exit(3);
$repaired=$original;
$fields=[];
foreach($repaired as &$entry){
    if(!is_array($entry)||!isset($entry[0],$entry[1])||!is_string($entry[0])||!is_string($entry[1]))continue;
    $field=$bySource[$normalize($entry[0])][$normalize($entry[1])]??null;
    if($field!==null) {
        $entry[1]=$entry[0];
        $fields[]=$field;
    }
}
unset($entry);
if($fields){
    if(!update_term_meta($tr->term_id,$key,$repaired,$original)
        || get_term_meta($tr->term_id,$key,true)!==$repaired
        || get_term_meta($en->term_id,$key,true)!==$english)exit(4);
}
printf("CMPLZ_TR %d %s %s %s\n",count($fields),implode(',',$fields),hash_file('sha256',$path),$backup);
