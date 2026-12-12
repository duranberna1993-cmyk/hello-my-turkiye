<?php
/* One-time CLI repair for an already-installed R2 on protected staging. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

function need($ok, $message) {
    if (!$ok) { throw new RuntimeException($message); }
}
function replace_one($source, $old, $new) {
    need(substr_count($source, $old) === 1, 'Source anchor is missing or ambiguous.');
    return str_replace($old, $new, $source);
}
function candidate($source) {
    $old = <<<'PHP'
    $topics = hmtzhb_premium_block($html, '~<section\b[^>]*\bid="hmtip-topics"[^>]*>~', 'section');
PHP;
    // One match across both supported section IDs; duplicates still fail closed.
    return replace_one($source, $old, str_replace('\bid="hmtip-topics"', '\sid="(?:hmtip-topics|hmtmotion-more-guides)"', $old));
}
function request_page($url, $key) {
    $r = wp_safe_remote_get(add_query_arg('hmt_r2_check', bin2hex(random_bytes(12)), $url), [
        'timeout'=>35, 'redirection'=>0, 'headers'=>['Cache-Control'=>'no-cache', 'X-HMT-R2-Check'=>$key]
    ]);
    need(!is_wp_error($r) && wp_remote_retrieve_response_code($r) === 200, 'Staging HTTP request failed: '.$url);
    $s = wp_remote_retrieve_body($r);
    need(substr_count($s, '<!-- hmt-holiday-layout-v1 -->') === 1, 'Unexpected response or base layout: '.$url);
    return $s;
}
function install_source($file, $before, $after) {
    need(file_get_contents($file) === $before, 'Active source changed concurrently.');
    $tmp = tempnam(dirname($file), '.r2-');
    try {
        need(realpath(dirname($tmp)) === dirname($file) && file_put_contents($tmp, $after) === strlen($after), 'Temporary file failed.');
        exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($tmp).' 2>&1', $out, $code);
        need($code === 0, 'PHP lint: '.implode("\n", $out));
        need(chmod($tmp, fileperms($file) & 0777) && rename($tmp, $file), 'Atomic replacement failed.');
        clearstatcache(true, $file);
        if (function_exists('opcache_invalidate')) { opcache_invalidate($file, true); }
    } finally { if (is_file($tmp)) { unlink($tmp); } }
}
function accept_page($html, $lang, $media) {
    need(substr_count($html, '<!-- hmt-holiday-premium-v2 -->') === 1, "$lang premium marker");
    $doc = new DOMDocument();
    need($doc->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING), "$lang HTML");
    $xp = new DOMXPath($doc);
    $cls = static function ($c) { return "contains(concat(' ',normalize-space(@class),' '),' $c ')"; };
    $select = static function ($q, $n, $context = null) use ($xp, $lang) {
        $nodes = $xp->query($q, $context);
        need($nodes && $nodes->length === $n, "$lang expected $n at $q");
        return $nodes;
    };
    $select("//html[starts-with(@lang,'$lang')]", 1);
    $selectors = [
        "//header[".$cls('hmtmotion__cover')."]",
        "//section[".$cls('hmt-holiday-editorial')."]/div[".$cls('hmt-holiday-tips')."]",
        "//section[".$cls('hmt-holiday-featured')."]",
        "//*[@data-hmt-holiday-planner='1']",
        "//*[@data-hmtcb-topic='holiday_planner' and @data-hmtcb-placement='top']",
        "//section[".$cls('hmt-holiday-late')."]",
        "//*[@id='hmtip-district-guide']",
        "//section[".$cls('hmt-holiday-faq')."]",
        "//*[@data-hmtcb-topic='holiday_planner' and @data-hmtcb-placement='bottom']",
        "//section[@id='hmtmotion-more-guides' or @id='hmtip-topics']",
        "//footer[".$cls('hmtmotion__footer')."]"
    ];
    $nodes = [];
    $previous = null;
    foreach ($selectors as $selector) {
        $node = $select($selector, 1)->item(0);
        if ($previous) { $select('following::'.substr($selector, 2), 1, $previous); }
        $previous = $node;
        $nodes[] = $node;
    }
    $images = [$select('.//img', 1, $nodes[0])->item(0)];
    $select('./article['.$cls('hmt-holiday-tip').']', 3, $nodes[1]);
    foreach ($select('.//article['.$cls('hmt-holiday-feature').']', 4, $nodes[2]) as $card) {
        $images[] = $select('.//img', 1, $card)->item(0);
    }
    foreach ($images as $i => $img) {
        need(in_array($img->getAttribute('src'), $media[$i], true), "$lang media index $i");
    }
    $select(".//*[@id='hmtZCreatePlanBtn']", 1, $nodes[3]);
    foreach ([4,8] as $i) { $select('.//article['.$cls('hmtcb-card').']', 3, $nodes[$i]); }
    $select('.//article['.$cls('hmt-holiday-tip').']', 2, $nodes[5]);
    $select('./div['.$cls('hmt-holiday-route-grid').']/section', 2, $nodes[5]);
    $select('.//p['.$cls('hmt-holiday-warning').' and normalize-space()]', 1, $nodes[7]);
    $select('.//details[summary[normalize-space()] and p[normalize-space()]]', 4, $nodes[7]);
    $select('.//*['.$cls('hmt-guide15__card').' or parent::nav['.$cls('hmtmotion__compact-topics').'] and self::a]', 15, $nodes[9]);
}
function run_repair() {
    $root = '/home/hellomyt/public_html/hmt-test';
    $site = 'https://staging.hellomyturkiye.com';
    // Bootstrap at top level so WordPress globals are initialized normally.
    global $wpdb;
    need(DB_NAME === 'hellomyt_hmttest' && $wpdb->prefix === 'wpjm_' && realpath(ABSPATH) === $root
        && untrailingslashit(get_option('home')) === $site && untrailingslashit(get_option('siteurl')) === $site
        && (string)get_option('blog_public') === '0', 'Staging guard failed.');
    $file = $root.'/wp-content/plugins/hmt-zonguldak-holiday-bridge/hmt-zonguldak-holiday-bridge.php';
    foreach (['hmtzhb_holiday_layout','hmtzhb_premium_editorial','hmtzhb_premium_block'] as $fn) {
        need(function_exists($fn) && realpath((new ReflectionFunction($fn))->getFileName()) === $file, 'Inactive or unexpected source: '.$fn);
    }
    need(has_filter('the_content', 'hmtzhb_holiday_layout') === 3001 && class_exists('DOMXPath'), 'Unexpected hook or missing DOM.');
    $lock = fopen('/home/hellomyt/.hmt-r2-repair.lock','c');
    need($lock && flock($lock, LOCK_EX | LOCK_NB), 'Another repair is active.');
    $old = file_get_contents($file);
    need(hash('sha256',$old) === '0f81ee224f77e122d73e671038f3edd862ec8ecd028afee35623586edcac2253','Unexpected R2 source.');
    $renderer = file_get_contents('/home/hellomyt/HMT-PLANNER-R2.8e8qgjR8/HMT-DUZCE-TATIL-PLANI-R2/premium-renderer.php.txt');
    need(is_string($renderer) && hash('sha256',$renderer) === '5f851e07deb70e483cc5628348b8ba23d32a3010c4da7dcd37d1469367f4db92'
        && substr_count($old, trim($renderer)) === 1, 'Active renderer differs from original R2.');
    $fixed = candidate($old);
    $media = [];
    foreach ([10548,1005,10546,1018,10547] as $id) {
        need(wp_attachment_is_image($id), 'Missing image '.$id);
        $media[] = array_filter([wp_get_attachment_image_url($id,'full'), wp_get_attachment_image_url($id,'large')]);
    }
    $urls = ['tr'=>$site.'/sehirler/duzce/?hmt_konu=holiday_planner','en'=>$site.'/en/cities/duzce/?hmt_konu=holiday_planner'];
    $control = $site.'/sehirler/bartin/?hmt_konu=holiday_planner';
    $data = json_decode(file_get_contents(dirname($file).'/assets/cities/bartin.json'),true,512,JSON_THROW_ON_ERROR);
    need(is_array($data) && !isset($data['layout']['premium']), 'Invalid control');
    $signature = static function () use ($control) {
        $page = request_page($control,'');
        need(!str_contains($page,'hmt-holiday-premium-v2') && !str_contains($page,'hmt-holiday-featured"'), 'Premium control');
        preg_match_all('~<(?:section|header|footer|form|nav)\b[^>]*>~i',$page,$matches);
        need(count($matches[0]) > 3 && substr_count($page,'id="hmtZCreatePlanBtn"') === 1, 'Control structure');
        return hash('sha256',implode("\n",$matches[0]));
    };
    $before = $signature();
    $key = bin2hex(random_bytes(24));
    $gate = '    if (!$tips || !$grid || !$district || !$topics || !$bottom || !$hero) return $html;';
    $test = <<<'PHP'
    if (isset($_SERVER['HTTP_X_HMT_R2_CHECK']) && hash_equals('__KEY__', $_SERVER['HTTP_X_HMT_R2_CHECK'])) {
        $alt = hmtzhb_premium_block($html, '~<section\b[^>]*\sid="hmtmotion-more-guides"[^>]*>~', 'section');
        $bits = array_map('intval', array_map('boolval', [$tips,$grid,$district,$topics,$bottom,$hero,$alt]));
        return $html.'<!-- hmt-r2-check:'.implode(',', $bits).' -->';
    }
PHP;
    $probe = replace_one($old, $gate, str_replace('__KEY__',$key,$test)."\n".$gate);
    $dir = '/home/hellomyt/HMT-R2-fix-'.bin2hex(random_bytes(8));
    need(mkdir($dir,0700), 'Backup directory failed.');
    $backup = $dir.'/bridge.php';
    need(file_put_contents($backup,$old) === strlen($old) && file_get_contents($backup) === $old, 'Backup failed.');
    echo "Yedek $backup SHA256 ".hash('sha256',$old)."\n";
    try {
        install_source($file,$old,$probe);
        sleep(3);
        foreach ($urls as $lang=>$url) {
            $html = request_page($url,$key);
            need(preg_match_all('~<!-- hmt-r2-check:([01](?:,[01]){6}) -->~',$html,$m) === 1, "$lang filter probe missing or ambiguous");
            echo "$lang tips,grid,district,topics,bottom,hero,alternate = ".$m[1][0]."\n";
            need($m[1][0] === '1,1,1,0,1,1,1', "$lang different cause");
        }
        install_source($file,$probe,$fixed);
        sleep(3);
        foreach ($urls as $lang=>$url) {
            do_action('litespeed_purge_url',$url);
            accept_page(request_page($url,''),$lang,$media);
            echo "$lang HTTP kabul: 11 bölüm, görseller ve sayılar geçti.\n";
        }
        need($signature() === $before,'Control changed');
        echo "Bartin TR structure unchanged $before\n";
        need(file_get_contents($file) === $fixed,'Final source drift.');
    } catch (Throwable $e) {
        $now = file_get_contents($file);
        if ($now === $probe || $now === $fixed) {
            install_source($file,$now,$old);
            need(file_get_contents($file) === $old, 'Restore verification failed.');
            foreach ($urls as $url) { do_action('litespeed_purge_url',$url); }
            echo "Özgün kaynak geri yüklendi.\n";
        } else { need($now === $old,'Concurrent modification; inspect backup '.$backup); }
        throw $e;
    }
}
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        $_SERVER['HTTP_HOST'] = $_SERVER['SERVER_NAME'] = 'staging.hellomyturkiye.com';
        $_SERVER['HTTPS'] = 'on';
        $_SERVER['REQUEST_URI'] = '/';
        require '/home/hellomyt/public_html/hmt-test/wp-load.php';
        run_repair();
    } catch (Throwable $e) { fwrite(STDERR,$e->getMessage()."\n"); exit(1); }
}
