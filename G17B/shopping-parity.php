<?php
declare(strict_types=1);
$root='/home/hellomyt/public_html/hmt-test';
$backup=$argv[1]??'';
if(realpath(getcwd())!==$root||!str_starts_with($backup,'/home/hellomyt/hmt-g15-backups/g17-shopping-parity.')||realpath($backup)!==$backup)exit(1);
$paths=[
 'native'=>[$root.'/wp-content/plugins/hmt-shopping-native-bridge/hmt-shopping-native-bridge.php','ac04992a19a5b9d522c26ad332739a8440c7861c002a8e4773d2f942b549909a'],
 'navigation'=>[$root.'/wp-content/plugins/hmt-central-core/modules/integrated-pilot/includes/motion-city.php','2d9421f2d93eb898ee42288421ef218b65ec8797118258096782a38405915df8'],
];
$staged=[];
foreach($paths as $name=>[$path,$hash]){
 if(realpath($path)!==$path||stat($path)['nlink']!==1||hash_file('sha256',$path)!==$hash)exit(2);
 $before=file_get_contents($path);
 $back=$backup.'/'.$name.'.original.php';
 if(file_put_contents($back,$before)!==strlen($before)||hash_file('sha256',$back)!==$hash)exit(3);
 if($name==='native'){
 $needle= <<<'OLD'
    return $next;
}
add_action('template_redirect', function () {
OLD;
 $helper= <<<'PARITY'
function hmt_shop_native_g17_parity($html, $en) {
    if (!class_exists('WP_HTML_Tag_Processor')) {
        return $html;
    }

    $assets = WP_PLUGIN_DIR . '/hmt-central-registry/data/zonguldak-en-images.json';
    $data = is_readable($assets) ? json_decode(file_get_contents($assets), true) : [];
    $photos = [];
    foreach ($data['shopping']['images'] ?? [] as $rule) {
        $id = basename($rule['from'] ?? '');
        if (in_array($id, ['zng-068.webp', 'zng-069.webp', 'zng-070.webp'], true)
            && ($rule['role'] ?? '') === 'card' && !empty($rule['to'])
        ) {
            $photos[$id] = content_url($rule['to']);
        }
    }

    $tags = new WP_HTML_Tag_Processor($html);
    $claim = $en && get_post_status(9904) === 'publish' ? get_permalink(9904) : '';
    while ($tags->next_tag()) {
        if ($tags->get_tag() === 'A' && $claim && $tags->has_class('hmtcb-claim')) {
            $old = $tags->get_attribute('href');
            if (is_string($old) && wp_parse_url($old, PHP_URL_HOST) === wp_parse_url(home_url(), PHP_URL_HOST)) {
                parse_str((string) wp_parse_url($old, PHP_URL_QUERY), $args);
                if (isset($args['listing_id']) && is_string($args['listing_id']) && ctype_digit($args['listing_id'])) {
                    $tags->set_attribute('href', add_query_arg('listing_id', $args['listing_id'], $claim));
                }
            }
        }
        if ($tags->get_tag() === 'IMG') {
            $src = $tags->get_attribute('src');
            if (is_string($src) && str_starts_with($src, content_url('plugins/hmt-central-core/'))) {
                $image = $photos[basename((string) wp_parse_url($src, PHP_URL_PATH))] ?? '';
                if ($image !== '') {
                    $tags->set_attribute('src', $image);
                    $tags->remove_attribute('srcset');
                    $tags->remove_attribute('sizes');
                }
            }
        }
    }

    $html = $tags->get_updated_html();
    if ($en) {
        $labels = ['alışveriş' => 'Shopping', 'restoranlar' => 'Restaurants', 'ekonomi & osb' => 'Economy & Industrial Zones'];
        $html = preg_replace_callback('~(<p\b[^>]*class="hmtcb-type"[^>]*>)([^<]*)(</p>)~i', static function ($match) use ($labels) {
            $label = mb_strtolower(trim(html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8')), 'UTF-8');
            return isset($labels[$label]) ? $match[1] . esc_html($labels[$label]) . $match[3] : $match[0];
        }, $html) ?? $html;
    }
    return $html;
}
PARITY;
 $after=str_replace($needle,"    return hmt_shop_native_g17_parity(\$next, \$en);\n}\n\n".$helper."\nadd_action('template_redirect', function () {",$before,$count);
 } else {
 $needle= <<<'OLD'
echo '<h2>' . esc_html($en ? 'Explore 21 topics' : '21 konuya göz at') . '</h2>';
OLD;
 $label= <<<'NEW'
$topic_count = function_exists('hmt_g15_home_topics') ? count(hmt_g15_home_topics()) : count($topics);
        echo '<h2>' . esc_html($en ? sprintf('Explore %d topics', $topic_count) : '21 konuya göz at') . '</h2>';
NEW;
 $after=str_replace($needle,$label,$before,$count);
 }
 if($count!==1)exit(4);
 $t=tempnam(dirname($path),'.g17shop-');
 if(!$t||file_put_contents($t,$after)!==strlen($after)||!chmod($t,fileperms($path)&0777)||hash_file('sha256',$t)!==hash('sha256',$after))exit(5);
 exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($t),$out,$rc);
 if($rc)exit(6);
 $staged[$name]=[$path,$t,$back,hash('sha256',$after)];
}
$installed=[];
try{
 foreach($staged as $name=>[$path,$t,$back,$hash]){
  if(hash_file('sha256',$path)!==hash_file('sha256',$back)||!rename($t,$path))throw new RuntimeException($name);
  $installed[]=$name;
  if(hash_file('sha256',$path)!==$hash)throw new RuntimeException($name);
  echo "$name $hash\n";
 }
 printf("SHOP_PARITY_INSTALLED %s\n",$backup);
}catch(Throwable $error){
 foreach(array_reverse($installed) as $name){
  [$path,$t,$back,$hash]=$staged[$name];
  if(hash_file('sha256',$path)!==$hash)continue;
  $restore=tempnam(dirname($path),'.g17shop-restore-');
  if($restore&&copy($back,$restore)&&chmod($restore,fileperms($path)&0777)) rename($restore,$path);
 }
 throw $error;
}finally{
 foreach($staged as [$path,$t]) if(is_file($t))unlink($t);
}
