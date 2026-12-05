<?php
if (!defined('ABSPATH')) { exit; }

final class HMT_Shell_Home {
    private const IDS = array('tr'=>377,'en'=>1498);
    private const ORDER = array('hero','upper','discovery','map','featured','travel','assistant','business','lower');
    private const DISCOVERY = array(
        'weekend'=>array('at-rotalar','accommodation','route'),
        'nature'=>array('at-nature','places','leaf'),
        'culture'=>array('at-civilizations','history','district'),
        'food'=>array('at-food','restaurants','sofra'),
        'beaches'=>array('','beaches','fish'),
        'health'=>array('at-travel-styles','','rosette'),
    );
    private const OPTION = 'hmt_shared_home_design';
    private static $banner_language = '';

    private static function staging(): bool {
        return class_exists('HMT_Central_Core') && HMT_Central_Core::staging_base_path() !== null
            && wp_parse_url(home_url('/'), PHP_URL_HOST) === 'staging.hellomyturkiye.com'
            && strtolower($_SERVER['HTTP_HOST'] ?? '') === 'staging.hellomyturkiye.com';
    }

    public static function language(int $id): string {
        if (!self::staging() || !is_front_page() || !is_page() || is_search() || is_feed()
            || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')
            || !function_exists('pll_home_url')) { return ''; }
        $lang = array_search($id, self::IDS, true);
        if (!$lang) { return ''; }
        foreach (self::IDS as $locale=>$page) {
            if (get_post_type($page) !== 'page' || get_post_status($page) !== 'publish'
                || get_post_field('post_password', $page) || (int) pll_get_post($id, $locale) !== $page
                || pll_get_post_language($page, 'slug') !== $locale) { return ''; }
        }
        return $lang;
    }

    public static function banner_language(int $id): string {
        if (self::$banner_language === '') { return ''; }
        $lang = self::language($id);
        return $lang !== '' && self::$banner_language === $lang ? $lang : '';
    }

    private static function copy(): array {
        return array(
            'tr'=>array(
                'brand'=>'HELLO MY TÜRKİYE','eyebrow'=>'81 İL. SINIRSIZ KEŞİF.',
                'hero'=>'Türkiye’de bir sonraki durağını keşfet.',
                'hero_intro'=>'Şehirler, kültürler, lezzetler ve unutulmaz deneyimler. Türkiye’nin dört bir yanını keşfet, yolculuğunu planla ve yerel yaşamla tanış.',
                'cities'=>'Şehirleri Keşfet','map_pick'=>'Haritadan Seç','search'=>'Türkiye’de ara','submit'=>'Ara',
                'discovery'=>'Türkiye’yi nasıl keşfetmek istersiniz?', 'map'=>'Türkiye’nin şehirlerini keşfedin',
                'featured'=>'Öne çıkan şehir rehberi','featured_title'=>'Karaelmasın Şehri · Karadeniz’in Ritmi',
                'featured_intro'=>'Karadeniz’in eşsiz doğasını, madencilik mirasını, sahillerini ve yerel yaşamını keşfedin.',
                'city'=>'Şehri Keşfet','places'=>'Gezilecek Yerler','restaurants'=>'Restoranlar','transport'=>'Ulaşım',
                'travel'=>'Yolculuğunuzu planlayın','bus'=>'Otobüs Bileti','flight'=>'Uçak Bileti',
                'accommodation'=>'Konaklama','tours'=>'Turlar ve Aktiviteler','car'=>'Araç Kiralama','planner'=>'Tatil Planlayıcı',
                'assistant'=>'Türkiye’yi birlikte keşfedelim.','assistant_intro'=>'Nereye gitmek, ne görmek veya ne yapmak istersiniz?',
                'assistant_button'=>'Asistanı Aç','business'=>'Türkiye’nin yerel işletmeleri','directory'=>'Yerel Esnaf',
                'business_intro'=>'İşletmeniz Türkiye’nin keşif rehberinde yer alsın.','add'=>'Ücretsiz İşletme Kaydı',
                'open'=>'Rehberi Aç','weekend'=>'Hafta Sonu Kaçamakları','nature'=>'Doğa ve Macera',
                'culture'=>'Tarih ve Kültür','food'=>'Yöresel Lezzetler','beaches'=>'Deniz ve Plajlar','health'=>'Sağlık ve Termal Turizm',
            ),
            'en'=>array(
                'brand'=>'HELLO MY TÜRKİYE','eyebrow'=>'81 PROVINCES. UNLIMITED DISCOVERY.',
                'hero'=>'Find your next stop in Türkiye.',
                'hero_intro'=>'Cities, cultures, flavours and unforgettable experiences. Explore Türkiye, plan your journey and get to know local life.',
                'cities'=>'Explore the Cities','map_pick'=>'Choose on the Map','search'=>'Search Türkiye','submit'=>'Search',
                'discovery'=>'How would you like to explore Türkiye?', 'map'=>'Discover the cities of Türkiye',
                'featured'=>'Featured city guide','featured_title'=>'City of Black Diamonds · The Rhythm of the Black Sea',
                'featured_intro'=>'Explore the Black Sea’s natural landscapes, mining heritage, shores and local life.',
                'city'=>'Explore the City','places'=>'Places to Visit','restaurants'=>'Restaurants','transport'=>'Transport',
                'travel'=>'Plan your journey','bus'=>'Bus Tickets','flight'=>'Flight Tickets',
                'accommodation'=>'Where to Stay','tours'=>'Tours and Activities','car'=>'Car Rental','planner'=>'Holiday Planner',
                'assistant'=>'Let’s explore Türkiye together.','assistant_intro'=>'Where would you like to go, what would you like to see or do?',
                'assistant_button'=>'Open the Assistant','business'=>'Local businesses in Türkiye','directory'=>'Local Businesses',
                'business_intro'=>'Put your business on Türkiye’s discovery guide.','add'=>'Add Your Business Free',
                'open'=>'Open Guide','weekend'=>'Weekend Getaways','nature'=>'Nature and Adventure',
                'culture'=>'History and Culture','food'=>'Local Flavours','beaches'=>'Sea and Beaches','health'=>'Health and Thermal Tourism',
            ),
        );
    }

    private static function settings(): array {
        $data = get_option(self::OPTION, array());
        return array_replace(array('copy'=>array(),'images'=>array(),'order'=>self::ORDER,'hidden'=>array(),'province'=>'zonguldak'), is_array($data) ? $data : array());
    }

    private static function local_image(string $url): string {
        $path = (string) wp_parse_url($url, PHP_URL_PATH);
        $path = preg_replace('~^/hmt-test/~','/',$path);
        if (strpos($path,'/wp-content/uploads/') !== 0 || strpos(rawurldecode($path),'..') !== false
            || !is_file(ABSPATH . ltrim(rawurldecode($path),'/'))) { return ''; }
        return home_url($path);
    }

    private static function image(array $settings, string $slot, string $topic = ''): string {
        $file = self::local_image((string) ($settings['images'][$slot] ?? ''));
        if (!$file && $topic !== '') {
            $file = self::local_image(HMT_IP_Motion_City::approved_cover($settings['province'], $topic, 'tr'));
        }
        if (!$file && $topic === 'home' && $settings['province'] === 'zonguldak') {
            $file = self::local_image('/wp-content/uploads/2026/11/hmt-zonguldak-ana-kapak-neslihan.jpg');
        }
        if (!$file && $topic !== '') {
            $file = self::local_image(HMT_IP_Motion_City::topic_hero_url($settings['province'], $topic, 'tr'));
        }
        return $file ?: ($slot === 'hero' ? self::local_image('/wp-content/uploads/2026/10/turkiye-gezi-rehberi.webp') : '');
    }

    private static function city_url(string $province, string $lang): string {
        $id = HMT_Registry::verified_page_id($province, $lang);
        $url = $id ? get_permalink($id) : '';
        return $url && wp_parse_url($url, PHP_URL_HOST) === 'staging.hellomyturkiye.com' ? $url : '';
    }

    private static function button(string $label, string $url, bool $affiliate = false): string {
        if ($url === '') { return ''; }
        return '<a class="hmt-home-button" href="' . esc_url($url) . '"' . ($affiliate ? ' rel="sponsored"' : '') . '>'
            . esc_html($label) . '</a>';
    }

    private static function ornament(string $name): string {
        $asset = 'assets/ornaments/' . $name . '.svg';
        return '<img aria-hidden="true" class="hmt-home-motif" src="'
            . esc_url(plugins_url($asset, WP_PLUGIN_DIR . '/hmt-design-center/hmt-design-center.php')) . '" alt="">';
    }

    private static function heading(string $id, string $title, string $motif): string {
        return '<header class="hmt-home-heading">' . self::ornament($motif)
            . '<h2 id="' . esc_attr($id) . '">' . esc_html($title) . '</h2></header>';
    }

    public static function assets(): void {
        if (!self::language((int) get_queried_object_id())) { return; }
        wp_enqueue_style('hmt-home-tienne','https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap',array(),null);
        wp_enqueue_style('hmt-home-motion',plugins_url('modules/integrated-pilot/assets/motion-city.css',WP_PLUGIN_DIR . '/hmt-central-core/hmt-central-core.php'),array(),'1.3.3');
        wp_enqueue_style('hmt-home-view',plugin_dir_url(dirname(__DIR__) . '/hmt-shared-design-shell.php') . 'assets/home.css',array('hmt-home-motion'),(string)filemtime(dirname(__DIR__) . '/assets/home.css'));
        wp_enqueue_style('hmtcb-pilot',plugins_url('assets/banner.css',WP_PLUGIN_DIR . '/hmt-central-banner/hmt-central-banner.php'),array(),'0.4.4');
        wp_enqueue_style('hmtcb-visual-06',plugins_url('assets/banner-visual-06.css',WP_PLUGIN_DIR . '/hmt-central-banner/hmt-central-banner.php'),array('hmtcb-pilot'),'06.1');
        wp_register_script('hmt-home-assistant-button',false,array(),null,true);
        wp_enqueue_script('hmt-home-assistant-button');
        wp_add_inline_script('hmt-home-assistant-button', "document.addEventListener('click',function(e){if(!e.target.closest('[data-hmt-home-assistant]'))return;var widget=document.getElementById('hmt-chat-launch');if(widget)widget.click();});document.addEventListener('DOMContentLoaded',function(){var button=document.querySelector('[data-hmt-home-assistant]');if(button&&document.getElementById('hmt-chat-launch'))button.hidden=false;});");
    }

    public static function content(string $original): string {
        $id=(int)get_queried_object_id();
        $lang=self::language($id);
        if (!$lang || !is_main_query() || !in_the_loop() || !class_exists('HMT_IP_Motion_City') || !class_exists('HMT_Registry')) return $original;
        $settings=self::settings();
        $en=$lang==='en';
        $copy=array_replace(self::copy()[$lang],(array)($settings['copy'][$lang]??array()));
        $hub_id=$en?1519:1738;
        $hub=get_post_status($hub_id)==='publish' && pll_get_post_language($hub_id,'slug')===$lang ? (string)get_permalink($hub_id) : '';
        $city=self::city_url($settings['province'],$lang);
        $topic=static function($name) use ($city,$settings) {
            // The pilot has verified topic routes for Zonguldak. Other featured cities keep their verified city URL.
            return $city && $settings['province']==='zonguldak' ? add_query_arg('hmt_konu',$name,$city) : '';
        };
        $blocks=array();
        $map_url=!in_array('map',$settings['hidden'],true) && shortcode_exists('hmt_central_map') ? '#hmt-home-map' : '';
        $hero=self::image($settings,'hero');
        $blocks['hero']='<header class="hmt-home-hero">'.($hero?'<img class="hmt-home-hero-image" src="'.esc_url($hero).'" alt="" fetchpriority="high">':'')
            .'<div class="hmt-home-hero-inner"><p class="hmt-home-brand">'.esc_html($copy['brand']).'</p><p class="hmt-home-eyebrow">'.esc_html($copy['eyebrow'])
            .'</p><h1>'.esc_html($copy['hero']).'</h1><p>'.esc_html($copy['hero_intro']).'</p>'
            .'<form class="hmt-home-search" role="search" method="get" action="'.esc_url(pll_home_url($lang)).'"><label for="hmt-home-search">'
            .esc_html($copy['search']).'</label><div><input id="hmt-home-search" name="s" type="search" required><button class="hmt-home-button" type="submit">'
            .esc_html($copy['submit']).'</button></div></form><div class="hmt-home-actions">'.self::button($copy['cities'],$hub)
            .self::button($copy['map_pick'],$map_url).'</div></div></header>';

        $grid='';
        foreach (self::DISCOVERY as $key=>list($anchor,$cover,$motif)) {
            $url=$anchor && $hub ? $hub.'#'.$anchor : $topic($key);
            $photo=self::image($settings,$key,$cover);
            $art=$photo ? '<img class="hmt-home-card-image" loading="lazy" src="'.esc_url($photo).'" alt="">' : self::ornament($motif);
            $grid.='<article class="hmt-home-card"><div class="hmt-home-card-art">'.$art.'</div><div class="hmt-home-card-body">'
                .self::ornament($motif).'<h3>'.esc_html($copy[$key]).'</h3>'.self::button($copy['open'],$url).'</div></article>';
        }
        $blocks['discovery']='<section id="hmt-home-discovery" class="hmt-home-section">'
            .self::heading('hmt-home-discovery-title',$copy['discovery'],'compass').'<div class="hmt-home-grid">'.$grid.'</div></section>';
        if ($map_url) $blocks['map']='<section id="hmt-home-map" class="hmt-home-section">'
            .self::heading('hmt-home-map-title',$copy['map'],'district').do_shortcode('[hmt_central_map]').'</section>';

        if ($city) {
            $province=HMT_Registry::catalog()['provinces'][$settings['province']]??array();
            $title=$settings['province']==='zonguldak' || isset($settings['copy'][$lang]['featured_title'])
                ? $copy['featured_title'] : ($province[$lang]??$copy['featured']);
            $intro=$settings['province']==='zonguldak' || isset($settings['copy'][$lang]['featured_intro'])?$copy['featured_intro']:'';
            $photo=self::image($settings,'featured','home');
            $actions=self::button($copy['city'],$city);
            foreach (array('places','restaurants','transport') as $key) $actions.=self::button($copy[$key],$topic($key));
            $blocks['featured']='<section id="hmt-home-featured" class="hmt-home-section">'
                .self::heading('hmt-home-featured-title',$copy['featured'],'rosette')
                .'<article class="hmt-home-feature">'.($photo?'<img loading="lazy" src="'.esc_url($photo).'" alt="">':'')
                .'<div><h3>'.esc_html($title).'</h3>'.($intro?'<p>'.esc_html($intro).'</p>':'')
                .'<div class="hmt-home-actions">'.$actions.'</div></div></article></section>';
        }

        self::$banner_language=$lang;
        try {
            if (class_exists('HMT_Central_Banner_Pilot')) {
                foreach (array('upper'=>'top','lower'=>'bottom') as $key=>$position) {
                    if(!in_array($key,$settings['hidden'],true))$blocks[$key]=HMT_Central_Banner_Pilot::render('turkiye','home',$position,$lang);
                }
            }
            $offers=array_column(HMT_IP_Motion_City::city_affiliate_offers('turkiye',$lang),'url','title');
        } finally { self::$banner_language=''; }

        $links=array('bus'=>$offers['Bilet.com']??'','flight'=>$offers['Bilet.com']??'',
            'accommodation'=>$topic('accommodation'),'tours'=>$offers['GetYourGuide']??'',
            'car'=>$topic('transport'),'planner'=>$topic('holiday_planner'));
        $actions='';
        foreach ($links as $key=>$url) $actions.=self::button($copy[$key],$url,in_array($key,array('bus','flight','tours'),true));
        if($actions)$blocks['travel']='<section id="hmt-home-travel" class="hmt-home-section">'
            .self::heading('hmt-home-travel-title',$copy['travel'],'route').'<div class="hmt-home-actions">'.$actions.'</div></section>';
        $blocks['assistant']='<section id="hmt-home-assistant" class="hmt-home-section">'
            .self::heading('hmt-home-assistant-title',$copy['assistant'],'compass').'<p>'.esc_html($copy['assistant_intro'])
            .'</p><button type="button" class="hmt-home-button" data-hmt-home-assistant hidden>'.esc_html($copy['assistant_button']).'</button></section>';
        $directory=class_exists('ATBDP_Permalink') && method_exists('ATBDP_Permalink','get_all_listing_page_link') ? ATBDP_Permalink::get_all_listing_page_link() : '';
        $directory_id=$directory?url_to_postid($directory):0;
        if ($directory_id) {
            $directory_id=(int)pll_get_post($directory_id,$lang);
            $directory=$directory_id && get_post_status($directory_id)==='publish' && has_shortcode((string)get_post_field('post_content',$directory_id),'directorist_all_listing') ? (string)get_permalink($directory_id) : '';
        } else { $directory=''; }
        if (!$directory && $hub) $directory=$hub.'#at-local-life';
        $add=HMT_IP_Motion_City::business_pages($lang,true)['add']['url']??'';
        $add_id=$add?url_to_postid($add):0;
        if (!$add_id || get_post_status($add_id)!=='publish' || pll_get_post_language($add_id,'slug')!==$lang) $add='';
        $blocks['business']='<section id="hmt-home-business" class="hmt-home-section">'
            .self::heading('hmt-home-business-title',$copy['business'],'market')
            .'<div class="hmt-home-actions">'.self::button($copy['restaurants'],$topic('restaurants'))
            .self::button($copy['accommodation'],$topic('accommodation')).self::button($copy['directory'],$directory).'</div>'
            .'<p>'.esc_html($copy['business_intro']).'</p>'.self::button($copy['add'],$add).'</section>';

        $navigation=array();
        foreach(array('discovery'=>'cities','map'=>'map_pick','travel'=>'travel','business'=>'business') as $key=>$label) {
            if(!empty($blocks[$key])&&!in_array($key,$settings['hidden'],true))$navigation['hmt-home-'.$key]=$copy[$label];
        }
        if (!$navigation) $navigation['hmt-home-start']=$copy['cities'];
        ob_start();
        HMT_IP_Motion_City::header('', '', $lang, '', false, array('root'=>$id, 'index_navigation'=>$navigation));
        $header=ob_get_clean();
        ob_start();
        HMT_IP_Motion_City::footer('', $lang, false, array(), '', $id, '', $copy['hero_intro']);
        $footer=ob_get_clean();
        if(function_exists('hmt_footer_bridge_apply')) $footer=hmt_footer_bridge_apply($footer,$lang);
        if($en)$footer=str_replace('81 PROVINCES. ENDLESS DISCOVERY.',$copy['eyebrow'],$footer);
        $body='';
        foreach ($settings['order'] as $key) {
            if(!in_array($key,$settings['hidden'],true))$body.=$blocks[$key]??'';
        }
        if(in_array('hero',$settings['hidden'],true))$body='<h1 class="screen-reader-text">'.esc_html($copy['hero']).'</h1>'.$body;
        return '<div id="hmt-home-start" class="hmt-home-page hmtip hmtip--motion">'.$header.$body.$footer.'</div>';
    }

    public static function panel(): void {
        if (!self::staging() || !current_user_can('manage_options') || !class_exists('HMT_Registry')) return;
        $s=self::settings();
        $copy=self::copy();
        echo '<div class="hmt-dc-panel"><h2>Türkiye ana sayfası · TR/EN</h2><p>Yalnızca staging ana sayfaları.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_shared_home_save">';
        wp_nonce_field('hmt_shared_home_save');
        echo '<label>Öne çıkan il <select name="province">';
        foreach(HMT_Registry::catalog()['provinces'] as $key=>$province){
            if(self::city_url($key,'tr')&&self::city_url($key,'en'))echo '<option value="'.esc_attr($key).'" '.selected($s['province'],$key,false).'>'.esc_html($province['tr']??$key).'</option>';
        }
        echo '</select></label><p><label>Bölüm sırası <input class="large-text" name="order" value="'.esc_attr(implode(',',$s['order'])).'"></label></p>';
        foreach(self::ORDER as $key) echo '<label style="margin-right:12px"><input type="checkbox" name="visible[]" value="'.esc_attr($key).'" '.checked(!in_array($key,$s['hidden'],true),true,false).'> '.esc_html($key).'</label>';
        echo '<h3>Görseller · mevcut ortam kütüphanesi adresi</h3>';
        foreach(array_merge(array('hero','featured'),array_keys(self::DISCOVERY)) as $key){
            echo '<p><label>'.esc_html($key).' <input class="large-text" type="url" name="images['.esc_attr($key).']" value="'.esc_attr($s['images'][$key]??'').'"></label></p>';
        }
        foreach ($copy as $lang=>$fields) {
            echo '<details><summary>'.esc_html(strtoupper($lang)).' ana sayfa metinleri</summary>';
            foreach($fields as $key=>$value)echo '<p><label>'.esc_html($key).' <textarea class="large-text" rows="2" name="copy['.esc_attr($lang).']['.esc_attr($key).']">'.esc_textarea($s['copy'][$lang][$key]??($key==='featured_title'||$key==='featured_intro'?'':$value)).'</textarea></label></p>';
            echo '</details>';
        }
        submit_button('Türkiye ana sayfasını kaydet');
        echo '</form></div>';
    }

    public static function save(): void {
        if (!self::staging() || !current_user_can('manage_options')) wp_die('Yetkisiz işlem.',403);
        check_admin_referer('hmt_shared_home_save');
        $raw=wp_unslash($_POST);
        $province=sanitize_key((string)($raw['province']??''));
        if(!self::city_url($province,'tr')||!self::city_url($province,'en'))$province='zonguldak';
        $order=array_values(array_intersect(array_unique(array_map('trim',explode(',',(string)($raw['order']??'')))),self::ORDER));
        $order=array_merge($order,array_values(array_diff(self::ORDER,$order)));
        $hidden=array_values(array_diff(self::ORDER,(array)($raw['visible']??array())));
        $images=$copy=array();
        foreach(array_merge(array('hero','featured'),array_keys(self::DISCOVERY)) as $key){
            $url=self::local_image((string)($raw['images'][$key]??''));
            if($url)$images[$key]=$url;
        }
        foreach(self::copy() as $lang=>$fields)foreach($fields as $key=>$default){
            $value=sanitize_textarea_field((string)($raw['copy'][$lang][$key]??''));
            if($value!=='' && $value!==$default)$copy[$lang][$key]=$value;
        }
        update_option(self::OPTION,compact('province','order','hidden','images','copy'),false);
        wp_safe_redirect(admin_url('admin.php?page=hmt-design-center'));
        exit;
    }
}

add_action('wp_enqueue_scripts',array('HMT_Shell_Home','assets'),1000);
add_filter('the_content',array('HMT_Shell_Home','content'),2400);
add_filter('body_class',static function($classes){
    if(HMT_Shell_Home::language((int)get_queried_object_id()))$classes[]='hmt-home-active';
    return $classes;
});
add_filter('astra_the_title_enabled',static function($enabled){return HMT_Shell_Home::language((int)get_queried_object_id()) ? false : $enabled;},PHP_INT_MAX);
add_action('hmt_dc_home_panel',array('HMT_Shell_Home','panel'));
add_action('admin_post_hmt_shared_home_save',array('HMT_Shell_Home','save'));
