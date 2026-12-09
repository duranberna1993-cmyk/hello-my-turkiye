<?php
if (!defined('ABSPATH')) exit;

final class HMT_Assistant_Affiliates {
    public static function core_bus_url(string $source): ?string {
        // Read only the literal, explicitly sponsored booking link in the known Core template.
        if (!preg_match_all('~rel="sponsored nofollow"\s+href="<\?php\s+echo\s+esc_url\(\x27(https://www\.bilet\.com/[^\x27<>\s]+)\x27\)\s*;?\s*\?>">~',$source,$matches)) return null;
        $urls=array_values(array_unique($matches[1]));
        if (count($urls)!==1) return null;
        $url=$urls[0]; $parts=wp_parse_url($url);
        if (($parts['scheme']??'')!=='https'||($parts['host']??'')!=='www.bilet.com'||
            isset($parts['user'])||isset($parts['pass'])||isset($parts['port'])||isset($parts['fragment'])) return null;
        parse_str($parts['query']??'',$query);
        if (!is_string($query['referrer']??null)||$query['referrer']==='') return null;
        return $url;
    }

    public static function providers(): array {
        if (!defined('WP_PLUGIN_DIR')) return array();
        $relative='/hmt-central-core/modules/integrated-pilot/includes/class-hmt-zonguldak-guide.php';
        $root=realpath(WP_PLUGIN_DIR);
        $file=$root ? realpath($root.$relative) : false;
        if (!$file||$file!==$root.$relative||!is_readable($file)||filesize($file)>524288) return array();
        $source=file_get_contents($file);
        $url=is_string($source)?self::core_bus_url($source):null;
        if (!$url) return array();
        return array(array('service'=>'bus','name'=>'Bilet.com','url'=>$url,'verifiedOrigin'=>'https://www.bilet.com',
            'languages'=>array('tr','en'),'active'=>true,'verified'=>true,'priority'=>1));
    }
}
