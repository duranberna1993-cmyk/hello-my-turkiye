<?php
/**
 * Plugin Name: HMT Zonguldak Ulaşım — Deniz & Plajlar Tasarım Eşlemesi
 * Description: TR/EN Zonguldak transport guide using the existing Beaches design components and Design Center assets; preserves live business cards, banners and other routes.
 * Version: 2.2.3
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;
final class HMT_Transport_Beach_Parity {
    const VERSION='2.2.3';
    const PAGE_ID=6984;
    const EN_PAGE_ID=6985;
    const AFFILIATE='https://www.bilet.com/?referrer=B69AC2F93';
    private static $head_level=null;
    public static function boot(){
        add_filter('the_content',array(__CLASS__,'rewrite'),9999);
        add_filter('body_class',array(__CLASS__,'body_class'));
        add_action('wp_enqueue_scripts',array(__CLASS__,'assets'),1211);
        add_filter('rank_math/frontend/title',array(__CLASS__,'seo_title'),999999);
        add_filter('rank_math/frontend/description',array(__CLASS__,'seo_description'),999999);
        add_filter('rank_math/frontend/canonical',array(__CLASS__,'seo_canonical'),999999);
        add_filter('rank_math/opengraph/url',array(__CLASS__,'seo_canonical'),999999);
        add_filter('rank_math/opengraph/facebook/og_description',array(__CLASS__,'seo_description'),999999);
        add_filter('rank_math/opengraph/twitter/description',array(__CLASS__,'seo_description'),999999);
        add_filter('get_canonical_url',array(__CLASS__,'seo_canonical'),999999);
        add_filter('document_title_parts',array(__CLASS__,'seo_title_parts'),999999);
        add_filter('rank_math/json_ld',array(__CLASS__,'seo_graph'),999999);
        add_action('wp_head',array(__CLASS__,'head_start'),-999999);
        add_action('wp_head',array(__CLASS__,'head_finish'),999999);
    }
    public static function body_class($classes){
        if(self::target() && self::is_en())$classes[]='hmt-transport-parity-page';
        return $classes;
    }
    public static function route_language(){
        if(is_admin() || wp_doing_ajax() || strtoupper((string)($_SERVER['REQUEST_METHOD']??''))!=='GET'
            || !is_main_query() || is_preview() || is_feed() || is_embed()
            || !isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu']) || $_GET['hmt_konu']!=='transport'
            || !class_exists('HMT_Central_Core') || !function_exists('pll_get_post') || !function_exists('pll_get_post_language'))return false;
        $id=is_page(self::PAGE_ID)?self::PAGE_ID:(is_page(self::EN_PAGE_ID)?self::EN_PAGE_ID:0);
        if(!$id)return false;
        $base=HMT_Central_Core::staging_base_path();
        $path=wp_parse_url((string)($_SERVER['REQUEST_URI']??''),PHP_URL_PATH);
        $expected=wp_parse_url((string)get_permalink($id),PHP_URL_PATH);
        $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
        $home_host=strtolower((string)wp_parse_url(home_url('/'),PHP_URL_HOST));
        $page=get_post($id);$other=$id===self::PAGE_ID?self::EN_PAGE_ID:self::PAGE_ID;
        if($host==='' || $host!==$home_host || !$expected || rtrim((string)$path,'/')!==rtrim($expected,'/')
            || ($id===self::EN_PAGE_ID && $base===null) || (int)get_queried_object_id()!==$id
            || !$page || $page->post_type!=='page' || $page->post_status!=='publish' || $page->post_password!==''
            || pll_get_post_language($id,'slug')!==($id===self::PAGE_ID?'tr':'en')
            || pll_get_post_language($other,'slug')!==($id===self::PAGE_ID?'en':'tr')
            || (int)pll_get_post($id,$id===self::PAGE_ID?'en':'tr')!==$other
            || (int)pll_get_post($other,$id===self::PAGE_ID?'tr':'en')!==$id)return false;
        return $id===self::PAGE_ID?'tr':'en';
    }
    public static function target(){return self::route_language()!==false;}
    private static function page_id(){return self::route_language()==='en'?self::EN_PAGE_ID:self::PAGE_ID;}
    private static function is_en(){return self::route_language()==='en';}
    public static function assets(){
        if(!self::target())return;
        // Reuse actual Beaches design source, not a new approximate design system.
        if(defined('HMT_DC_DIR') && defined('HMT_DC_VERSION')){
            $root=HMT_DC_DIR.'hmt-design-center.php';
            if(is_readable(HMT_DC_DIR.'assets/beaches-editorial.css'))
                wp_enqueue_style('hmt-transport-beach-reference',plugins_url('assets/beaches-editorial.css',$root),array(),HMT_DC_VERSION.'-transport-en-2.2.3-cover-1');
            if(is_readable(HMT_DC_DIR.'assets/beaches-photo-deck.js'))
                wp_enqueue_script('hmt-transport-beach-deck',plugins_url('assets/beaches-photo-deck.js',$root),array(),HMT_DC_VERSION,true);
        }
        wp_enqueue_style('hmt-transport-parity',plugins_url('assets/transport.css',__FILE__),array('hmt-transport-beach-reference'),self::VERSION);
        self::booking_assets();
    }
    public static function booking_assets(bool $include_style = false): void {
        if ($include_style) {
            wp_enqueue_style('hmt-transport-parity', plugins_url('assets/transport.css', __FILE__), array(), self::VERSION);
        }
        wp_enqueue_script('hmt-transport-parity',plugins_url('assets/transport.js',__FILE__),array(),self::VERSION.'-search-1',true);
    }
    private static function data(){
        $p=plugin_dir_path(__FILE__).'content'.(self::is_en()?'.en':'').'.json';
        $d=is_readable($p)?json_decode((string)file_get_contents($p),true):null;
        return is_array($d)&&count($d['sections']??array())===15&&count($d['faqs']??array())===6?$d:array();
    }
    private static function asset($name){
        return plugins_url('modules/integrated-pilot/assets/zonguldak-hmt-original/'.$name,WP_PLUGIN_DIR.'/hmt-central-core/hmt-central-core.php');
    }
    private static function photos(){
        // Only photographic WordPress media; no illustrations or placeholders.
        // Sources and licenses tracked in WordPress media metadata, never as on-page labels.
        // All alt text describes the actual subject; no stock city photo is mislabeled as a terminal or taxi.
        return array(
            0=>array(content_url('/uploads/2026/11/hmt-zonguldak-ulasim-gercek-37291183.jpg'),'Zonguldak kent merkezi ile limanın gerçek kıyı görünümü','Real coastal view of central Zonguldak and the harbour'),
            1=>array(content_url('/uploads/2026/11/hmt-zonguldak-ulasim-gercek-11564454.jpg'),'Karadeniz Ereğli sahil yolunda park edilmiş otomobil ve kıyı yolu','A parked car and coastal road in Karadeniz Ereğli'),
            2=>array(content_url('/uploads/2026/11/hmt-zonguldak-ulasim-kullanici-100yil-terminal.jpg'),'Zonguldak 100. Yıl Şehirlerarası Otobüs Terminali','Zonguldak 100th Anniversary Intercity Coach Terminal'),
            3=>array(content_url('/uploads/2026/11/hmt-zonguldak-ulasim-kullanici-havalimani.webp'),'Zonguldak Çaycuma Havalimanı terminal binası','Terminal building of Zonguldak Çaycuma Airport'),
            4=>array(content_url('/uploads/2026/11/hmt-zonguldak-ulasim-kullanici-tren.jpg'),'Zonguldak demiryolu hattında çalışan bölgesel tren','A regional train operating on the Zonguldak railway line'),
            5=>array(content_url('/uploads/2026/11/hmt-zonguldak-ulasim-kullanici-belediye-otobusu.webp'),'Zonguldak Belediyesi halk otobüsleri kent merkezinde','Zonguldak municipal public buses in the city centre'),
            6=>array(content_url('/uploads/2026/11/hmt-zonguldak-sahil-kent-pexels.jpg'),'Zonguldak kıyı kenti ve Karadeniz çevresinin gerçek görünümü','Real view of Zonguldak’s coastal city and Black Sea surroundings'),
            7=>array(content_url('/uploads/2026/11/hmt-ulasim-taksi-gercek-turkiye-pexels-7487218.jpg'),'Türkiye’de sarı taksinin üzerindeki taksi tabelası','Taxi sign on a yellow taxi in Türkiye'),
            8=>array(content_url('/uploads/2026/11/hmt-ulasim-arac-kiralama-anahtar-teslim-pexels-97079.jpg'),'Araç kiralamada gerçek otomobil anahtarı teslimi','Handing over real car keys for a vehicle rental'),
            9=>array(content_url('/uploads/2026/11/hmt-zonguldak-kent-sahil-pexels.jpg'),'Zonguldak kent sahilinde yol ve şehir manzarası','Zonguldak city coast, road and Black Sea landscape')
        );
    }
    private static function balanced($html,$offset,$tag){
        if($offset===false||!preg_match_all('~</?'.preg_quote($tag,'~').'\b[^>]*>~i',substr($html,$offset),$tags,PREG_OFFSET_CAPTURE))return false;
        $depth=0;foreach($tags[0] as $m){if(stripos($m[0],'</'.$tag)===0){--$depth;if($depth===0)return substr($html,$offset,$m[1]+strlen($m[0]));}else ++$depth;if($depth<0)return false;}return false;
    }
    private static function extract_tag($html,$tag,$tokens){
        if(!preg_match_all('~<'.preg_quote($tag,'~').'\b[^>]*>~i',$html,$found,PREG_OFFSET_CAPTURE))return false;
        foreach($found[0] as $m){$ok=true;foreach($tokens as $token){if(strpos($m[0],$token)===false){$ok=false;break;}}
            if(!$ok)continue;
            return self::balanced($html,$m[1],$tag);
        }
        return false;
    }
    public static function rewrite($content){
        if(!self::target() || !is_string($content) || strpos($content,'<!-- hmt-transport-beaches-parity-v2 -->')!==false)return $content;
        $d=self::data();if(!$d)return $content;
        $heroToken='<header class="hmtip__hero hmtmotion__cover">';
        if(substr_count($content,$heroToken)!==1)return $content;
        $heroAt=strpos($content,$heroToken);
        // Unlike Beaches, the existing transport view is rewritten by the Directory renderer.
        // Extract original, live Directorist/central-banner fragments before replacing the shell.
        if(!preg_match('~<section\b(?=[^>]*class="hmtfood hmtfood--directory")(?=[^>]*id="hmtip-topic-guide")[^>]*>~',$content,$match,PREG_OFFSET_CAPTURE))return $content;
        $guideAt=$match[0][1];
        if($heroAt===false || $guideAt<=$heroAt)return $content;
        $hero=self::balanced($content,$heroAt,'header');$guide=self::balanced($content,$guideAt,'section');
        if(!$hero || !$guide)return $content;
        $top=self::extract_tag($guide,'div',array('hmtcb-topic-placement','data-hmtcb-placement="top"'));
        $bottom=self::extract_tag($guide,'div',array('hmtcb-topic-placement','data-hmtcb-placement="bottom"'));
        $listing=self::extract_tag($guide,'section',array('hmtfood__list','id="hmtfood-list"'));
        $filters=array();
        if(preg_match_all('~<div\b[^>]*class="hmtfood__filter-row"[^>]*>~i',$guide,$rows,PREG_OFFSET_CAPTURE)){
            foreach($rows[0] as $row){$fragment=self::balanced($guide,$row[1],'div');if($fragment)$filters[]=$fragment;}
        }
        // Never discard the existing 2 banner slots or Directorist listing if a selector changes.
        if(!$top || !$bottom || !$listing || substr_count($listing,'class="hmtfood__card ')!==3
            || strpos($listing,'id="hmt-zng-ZNG-065"')===false
            || strpos($listing,'id="hmt-zng-ZNG-066"')===false
            || strpos($listing,'id="hmt-zng-ZNG-067"')===false)return $content;
        $newHero=self::hero($hero);if(!$newHero)return $content;
        $intro=self::intro($d);$body=self::guide($d,$listing,implode('',$filters));
        if(!$intro || !$body || substr_count($body,'data-hmt-transport-section')!==12)return $content;
        $topWrap='<div class="hmtfood hmtfood--directory hmt-transport-banner-shell">'.$top.'</div>';
        $bottomWrap='<div class="hmtfood hmtfood--directory hmt-transport-banner-shell">'.$bottom.'</div>';
        $new=substr_replace($content,$body.$bottomWrap,$guideAt,strlen($guide));
        $new=substr_replace($new,$newHero.$intro.$topWrap,$heroAt,strlen($hero));
        if(strpos($new,'id="hmtip-district-guide"')===false || strpos($new,'hmtmotion__compact-topics')===false)return $content;
        if(substr_count($new,'data-hmtcb-placement="top"')!==substr_count($content,'data-hmtcb-placement="top"'))return $content;
        if(substr_count($new,'data-hmtcb-placement="bottom"')!==substr_count($content,'data-hmtcb-placement="bottom"'))return $content;
        if(preg_match('~{{[\s\S]*?}}~',$new))return $content;
        return $new;
    }
    private static function selected_cover(){
        $lang=self::is_en()?'en':'tr';
        $id=(int)apply_filters('hmt_integrated_topic_hero_image_id',0,'zonguldak','transport',$lang);
        if($id<=0 || !class_exists('HMT_IP_Motion_City') || !HMT_IP_Motion_City::public_image_attachment($id))return array();
        $media=wp_get_attachment_image_src($id,'full');
        if(!$media)return array();
        $alt=trim((string)get_post_meta($id,'_wp_attachment_image_alt',true));
        return array('url'=>$media[0],'width'=>$media[1],'height'=>$media[2],'alt'=>$alt!==''?$alt:($lang==='en'?'Transport in Zonguldak':'Zonguldak ulaşım rehberi'));
    }
    private static function hero($hero){
        $en=self::is_en();$img=self::photos()[9];$selected=self::selected_cover();
        if($selected)$img=array($selected['url'],$selected['alt'],$selected['alt']);
        $hero=str_replace('<header class="hmtip__hero hmtmotion__cover">','<header class="hmtip__hero hmtmotion__cover hmt-dc-beach-hero hmt-transport-hero">',$hero);
        $oldTitle=$en?'Transport':'Ulaşım';
        if(!preg_match('~<h2>\s*'.preg_quote($oldTitle,'~').'\s*</h2>~u',$hero))return false;
        $kicker=$en?'THE ROADS OF KARAELMAS · REACHING THE BLACK SEA':'KARAELMASIN YOLLARI · KARADENİZ\'E ULAŞIM';
        $title=$en?'Zonguldak Transport Guide':'Zonguldak Ulaşım Rehberi';
        $summary=$en?'Coach terminal, train, Çaycuma Airport and district roads: plan your Zonguldak journey correctly from the coast towards the interior.':'Otogar, tren, Çaycuma Havalimanı ve ilçe yolları... Zonguldak yolculuğunuzu kıyıdan iç kesimlere doğru doğru planlayın.';
        $cta=$en?'Explore transport options':'Ulaşım seçeneklerini keşfet';
        $hero=preg_replace('~<h2>\s*'.preg_quote($oldTitle,'~').'\s*</h2>~u','<span class="hmt-beach-kicker">'.esc_html($kicker).'</span><h2>'.esc_html($title).'</h2>',$hero,1);
        $hero=preg_replace('~(<h2>'.preg_quote(esc_html($title),'~').'</h2>)\s*<p>.*?</p>~su','$1<p>'.esc_html($summary).'</p>',$hero,1);
        $hero=preg_replace('~<img\b[^>]*>~u','<img src="'.esc_url($img[0]).'" alt="'.esc_attr($en?$img[2]:$img[1]).'" decoding="async" loading="eager" fetchpriority="high">',$hero,1);
        $hero=preg_replace('~(<a\s+class="hmtmotion__button"[^>]*>).*?(</a>)~su','$1'.esc_html($cta).' <span aria-hidden="true">↓</span>$2',$hero,1);
        return $hero;
    }
    private static function heading($title,$eyebrow,$motif){
        return '<div class="hmt-beach-heading hmt-beach-heading--'.esc_attr($motif).'" data-beach-motif="'.esc_attr($motif).'"><span class="hmt-beach-heading-art" aria-hidden="true"></span><div><span class="hmt-beach-kicker">'.esc_html($eyebrow).'</span><h2>'.esc_html($title).'</h2></div></div>';
    }
    private static function links($list,$class='hmt-beach-transit-link'){
        $out='';foreach((array)$list as $x){
            if(empty($x[0])||empty($x[1]))continue;
            $url=(string)$x[1];
            $localPrefix='https://hellomyturkiye.com/hmt-test/';
            if(strpos($url,$localPrefix)===0)$url=home_url('/'.substr($url,strlen($localPrefix)));
            if(wp_parse_url($url,PHP_URL_SCHEME)!=='https')continue;
            $affiliate=isset($x[2])&&$x[2]==='affiliate';
            $out.='<a class="'.esc_attr($class).'" href="'.esc_url($url).'" target="_blank" rel="'.($affiliate?'sponsored nofollow noopener noreferrer':'noopener noreferrer').'">'.esc_html($x[0]).' <span aria-hidden="true">↗</span></a>';
        }return $out;
    }
    private static function photo_card($x,$index,$style='fan', $short=false){
        $img=self::photos()[$index]??self::photos()[0];$en=self::is_en();$alt=$en?$img[2]:$img[1];
        $motifs=array(0=>'compass',1=>'route',2=>'compass',3=>'sun',4=>'route',5=>'wave');
        $out='<article class="hmt-beach-place hmt-beach-place--'.esc_attr($style).' hmt-transport-photo-card" id="hmtz-'.esc_attr($x['id']).'" data-beach-motif="'.esc_attr($motifs[$index]??'compass').'">';
        $out.='<div class="hmt-beach-photo-wrap"><button type="button" class="hmt-beach-photo-deck" aria-pressed="false" aria-label="'.esc_attr($x['title'].($en?' image animation':' görselini hareketlendir')).'">';
        $out.='<span class="hmt-beach-deck-back hmt-beach-deck-back--one" aria-hidden="true"></span><span class="hmt-beach-deck-back hmt-beach-deck-back--two" aria-hidden="true"></span><span class="hmt-beach-image-frame"><img class="hmt-beach-photo" src="'.esc_url($img[0]).'" alt="'.esc_attr($alt).'" loading="lazy" decoding="async"></span></button><span class="hmt-beach-img-motif" aria-hidden="true"></span></div>';
        $out.='<div class="hmt-beach-place-body"><span class="hmt-beach-kicker">'.esc_html($x['tag']).'</span><h3>'.esc_html($x['title']).'</h3><p class="hmt-beach-area">'.esc_html($x['icon']).' · '.esc_html($en?'Zonguldak transport':'Zonguldak ulaşım').'</p>';
        foreach(array_slice((array)$x['paras'],0,$short?1:2) as $p)$out.='<p class="hmt-beach-text">'.esc_html($p).'</p>';
        $out.=self::photo_facts($index);
        $out.='<div class="hmt-beach-card-actions">'.self::links($x['links']).'</div></div></article';
        $out.='>';
        return $out;
    }
    /** The same compact .hmt-beach-facts visual as in Beaches; never invent times or prices. */
    private static function photo_facts($index){
        $en=self::is_en();
        $facts=$en?array(
            0=>array('Options'=>'Coach · train · plane','Decision'=>'Your destination','Check'=>'Current service','Return'=>'Plan in advance'),
            1=>array('Start'=>'Istanbul / Ankara','Route'=>'Ereğli / Devrek','Road status'=>'Via KGM','Conditions'=>'Rain and fog'),
            2=>array('Terminal'=>'100th Anniversary','Location'=>'Central Zonguldak','Connection'=>'Check final stop','Ticket'=>'Ask the operator'),
            3=>array('Region'=>'Çaycuma / Saltukova','Centre'=>'Approximately 59 km','Shuttle'=>'Verify for your flight','Onward'=>'Transfer / taxi'),
            4=>array('Line'=>'Karabük–Zonguldak','Stations'=>'Filyos · Çaycuma','Service'=>'Via TCDD','Last leg'=>'Local transport'),
            5=>array('Topic'=>'Public bus','App'=>'ZonKart','Stops'=>'Check current route','Information'=>'Municipality')
        ):array(
            0=>array('Seçenekler'=>'Otobüs · tren · uçak','Karar'=>'Varış noktanız','Kontrol'=>'Güncel sefer','Dönüş'=>'Önceden planla'),
            1=>array('Başlangıç'=>'İstanbul / Ankara','Güzergâh'=>'Ereğli / Devrek','Yol durumu'=>'KGM üzerinden','Koşullar'=>'Yağış ve sis'),
            2=>array('Terminal'=>'100. Yıl Otogarı','Konum'=>'Zonguldak Merkez','Aktarma'=>'Son durağı kontrol et','Bilet'=>'İşletmeciye sor'),
            3=>array('Bölge'=>'Çaycuma / Saltukova','Merkez'=>'Yaklaşık 59 km','Servis'=>'Uçuşa göre doğrula','Devam'=>'Transfer / taksi'),
            4=>array('Hat'=>'Karabük–Zonguldak','İstasyon'=>'Filyos · Çaycuma','Sefer'=>'TCDD üzerinden','Son bağlantı'=>'Yerel ulaşım'),
            5=>array('Konu'=>'Halk otobüsü','Uygulama'=>'ZonKart','Duraklar'=>'Güncel hat sorgula','Bilgi'=>'Belediye')
        );
        if(!isset($facts[$index]))return '';
        $out='<div class="hmt-beach-facts" aria-label="'.esc_attr($en?'Practical transport information':'Ulaşımın pratik bilgileri').'">';
        foreach($facts[$index] as $label=>$value)$out.='<span class="hmt-beach-fact"><strong>'.esc_html($label).'</strong><span>'.esc_html($value).'</span></span>';
        return $out.'</div>';
    }
    private static function intro($d){
        $en=self::is_en();
        $out='<!-- hmt-transport-beaches-parity-v2 --><div class="hmt-dc-beaches hmt-dc-beaches--intro hmt-transport-parity" id="hmtz-transport" lang="'.esc_attr($en?'en':'tr').'">';
        $out.='<section class="hmt-beach-intro">'.self::heading($en?'One Journey, Several Different Roads':'Bir Yolculuk, Birbirinden Farklı Yollar',$en?'FROM THE CITY TO THE DISTRICTS':'ŞEHRE GELİŞTEN İLÇELERE','wave')
            .'<p class="hmt-beach-lead">'.esc_html($en?'As you travel towards Zonguldak, you notice how close the coast and hills are. Reaching the city centre is one journey; continuing to Filyos, Devrek or Ereğli is another. This guide explains what to consider from intercity arrival through to the connection after the coach terminal.':'Zonguldak’a doğru yol aldığınızda kıyıyla tepelerin birbirine ne kadar yakın olduğunu fark edersiniz. Şehir merkezine varmak başka, Filyos’a, Devrek’e veya Ereğli’ye devam etmek başka bir yolculuktur. Bu rehber, şehirlerarası gelişten otogar sonrası aktarmaya kadar hangi noktada neye dikkat edileceğini açıklıyor.').'</p>'
            .'<p class="hmt-beach-lead">'.esc_html($en?'Services and fares can change. For trains, city buses, the airport and ticketing, you will find the relevant organisation’s own link beside each description.':'Seferler ve ücretler değişebilir. Bu nedenle tren, halk otobüsü, havalimanı ve bilet işlemlerinde ilgili kurumun kendi bağlantısını doğrudan ilgili açıklamanın yanında bulacaksınız.').'</p></section>';
        $out.=self::heading($en?'Three Gateways to Zonguldak':'Zonguldak’a Varışın Üç Kapısı',$en?'COACH TERMINAL · AIRPORT · TRAIN':'OTOGAR · HAVALİMANI · TREN','compass');
        $out.='<div class="hmt-beach-place-grid">';
        foreach(array(2,3,4) as $i)$out.=self::photo_card($d['sections'][$i],$i,array('fan','tilt','spread')[$i-2]);
        $out.='</div>'.self::booking_form().'</div>';
        return $out;
    }
    private static function guide($d,$listing,$filters){
        $en=self::is_en();
        $out='<section class="hmtip__topicbody hmtmotion__topicbody hmt-dc-beaches hmt-dc-beaches--guide hmt-transport-parity" id="hmtip-topic-guide" lang="'.esc_attr($en?'en':'tr').'" aria-label="'.esc_attr($en?'Zonguldak transport guide details':'Zonguldak Ulaşım rehberi ayrıntıları').'">';
        $out.=self::heading($en?'A Closer Look at Zonguldak’s Roads':'Zonguldak Yollarına Yakından Bakın',$en?'BEFORE YOU SET OUT':'YOLA ÇIKMADAN ÖNCE','route');
        $out.='<p class="hmt-beach-lead">'.esc_html($en?'Before setting out, decide not only the distance but also the area where you will stay, your return time and the final point you need to reach. In Zonguldak, some apparently short distances become different walks because of steep hills.':'Yola çıkmadan önce yalnızca kilometreyi değil, konaklayacağınız bölgeyi, dönüş saatini ve ulaşacağınız son noktayı da belirleyin. Zonguldak’ta kısa görünen bazı mesafeler yamaçlar nedeniyle beklediğinizden farklı bir yürüyüşe dönüşebilir.').'</p><div class="hmt-beach-place-grid hmt-beach-place-grid--more">';
        foreach(array(0,1,5) as $i){$out.=self::wrap_section(self::photo_card($d['sections'][$i],$i,array('fan','spread','tilt')[$i===0?0:($i===1?1:2)]));}
        $out.='</div>';
        $out.=self::heading($en?'Districts and Decisions Along the Way':'İlçeler ve Yol Üstündeki Kararlar',$en?'PLAN THE ROUTE BY REGION':'GÜZERGÂHI BÖLGEYE GÖRE KURUN','compass');
        $out.='<div class="hmt-beach-stories-grid">';
        foreach(array(6,7,8) as $i)$out.=self::story_card($d['sections'][$i],$i);
        $out.='</div>'.self::existing_businesses($listing,$filters);
        $out.='<section class="hmt-beach-routes">'.self::heading($en?'Where Should You Go After Arriving?':'Varınca Nereden Devam Etmeli?',$en?'FROM THE ROAD TO PLACES TO VISIT':'YOL ÜZERİNDEN GEZİ NOKTALARINA','route').'<div class="hmt-beach-route-grid">';
        foreach(array(9,10,11) as $i)$out.=self::route_card($d['sections'][$i],$i);
        $out.='</div></section>';
        $out.='<section class="hmt-beach-transport">'.self::heading($en?'Transport for the Purpose of Your Visit':'Ziyaret Amacınıza Göre Ulaşım',$en?'EVERYDAY LIFE IN THE CITY':'ŞEHİRDE GÜNLÜK YAŞAM','sun').'<div class="hmt-beach-info-grid">';
        foreach(array(12,13,14) as $i)$out.=self::info_card($d['sections'][$i],$i);
        $out.='</div></section>';
        $out.='<section class="hmt-beach-safety">'.self::heading($en?'Before You Set Out':'Yola Çıkmadan Önce',$en?'SHORT BUT IMPORTANT REMINDERS':'KISA AMA ÖNEMLİ HATIRLATMALAR','wave').'<div class="hmt-beach-safety-grid">';
        $tips=$en?array('Check current city-bus routes and card information through the ZonKart app and municipality.','Verify outbound and return train services through TCDD because timetables can change.','Çaycuma Airport is not in the city centre; plan the district transfer after landing in advance.','Ask the business for intercity taxi and transfer prices before setting out.'):array('Halk otobüslerinin güncel hat ve kart bilgilerini ZonKart uygulaması ile belediyeden kontrol edin.','Tren saatleri değişebileceği için çıkış ve dönüş seferini TCDD üzerinden doğrulayın.','Çaycuma Havalimanı şehir merkezinde değildir; iniş sonrasında ilçe transferini önceden planlayın.','Şehir dışı taksi ve transfer ücretini yola çıkmadan önce işletmeden öğrenin.');
        foreach($tips as $n=>$tip)$out.='<p><span>'.($n+1).'</span>'.esc_html($tip).'</p>';
        $out.='</div></section>';
        $out.='<section class="hmt-beach-faq">'.self::heading($en?'Frequently Asked Questions About Zonguldak Transport':'Zonguldak Ulaşımı Hakkında Merak Edilenler',$en?'SHORT QUESTIONS, CLEAR ANSWERS':'KISA SORULAR, NET YANITLAR','shell');
        foreach((array)$d['faqs'] as $f)$out.='<details><summary>'.esc_html($f[0]).'</summary><p>'.esc_html($f[1]).'</p></details>';
        $out.='</section><div class="hmt-beach-actions hmt-transport-related">';
        $related=$en?array('places'=>'Places to Visit','beaches'=>'Beaches','accommodation'=>'Accommodation','restaurants'=>'Restaurants','holiday_planner'=>'Trip Planner'):array('places'=>'Gezilecek Yerler','beaches'=>'Deniz & Plajlar','accommodation'=>'Konaklama','restaurants'=>'Restoranlar','holiday_planner'=>'Tatil Planlayıcı');
        foreach($related as $key=>$label){$out.='<a class="hmt-beach-link-btn" href="'.esc_url(add_query_arg('hmt_konu',$key,get_permalink(self::page_id()))).'">'.esc_html($label).' ↗</a>';}
        $out.='</div></section>';
        return $out;
    }
    private static function wrap_section($x){return str_replace('<article class="hmt-beach-place', '<article data-hmt-transport-section="yes" class="hmt-beach-place',$x);}
    private static function story_card($x,$i){
        $img=self::photos()[$i]??self::photos()[0];$motifs=array(6=>'compass',7=>'wave',8=>'sun');$en=self::is_en();
        $out='<article data-hmt-transport-section="yes" class="hmt-beach-story" id="hmtz-'.esc_attr($x['id']).'" data-beach-motif="'.$motifs[$i].'">';
        $out.='<button type="button" class="hmt-beach-story-media" aria-pressed="false" aria-label="'.esc_attr($x['title'].($en?' image animation':' görselini hareketlendir')).'"><img src="'.esc_url($img[0]).'" alt="'.esc_attr($en?$img[2]:$img[1]).'" loading="lazy" decoding="async"></button>';
        $out.='<div class="hmt-beach-story-body"><span class="hmt-beach-story-stamp" aria-hidden="true"></span><span class="hmt-beach-kicker">'.esc_html($x['tag']).'</span><h3>'.esc_html($x['title']).'</h3>';
        foreach((array)$x['paras'] as $p)$out.='<p>'.esc_html($p).'</p>';
        $out.='<div class="hmt-beach-card-actions">'.self::links($x['links']).'</div></div></article>';return $out;
    }
    private static function route_card($x,$i){
        $out='<article data-hmt-transport-section="yes" class="hmt-beach-route" id="hmtz-'.esc_attr($x['id']).'"><span class="hmt-beach-route-index">'.esc_html($x['icon']).' · '.($i+1).'</span><h3>'.esc_html($x['title']).'</h3>';
        foreach((array)$x['paras'] as $p)$out.='<p>'.esc_html($p).'</p>';
        return $out.'<div class="hmt-beach-card-actions">'.self::links($x['links']).'</div></article>';
    }
    private static function info_card($x,$i){
        $out='<article data-hmt-transport-section="yes" class="hmt-beach-info-card" id="hmtz-'.esc_attr($x['id']).'"><span class="hmt-beach-info-icon" aria-hidden="true">'.esc_html($x['icon']).'</span><span class="hmt-beach-kicker">'.esc_html($x['tag']).'</span><h3>'.esc_html($x['title']).'</h3>';
        foreach((array)$x['paras'] as $p)$out.='<p>'.esc_html($p).'</p>';
        return $out.'<div class="hmt-beach-card-actions">'.self::links($x['links']).'</div></article>';
    }
    public static function booking_form(?bool $en = null){
        $en=$en ?? self::is_en();ob_start(); ?>
        <section class="hmt-transport-booking" id="hmtz-bilet"><span class="hmt-beach-kicker"><?php echo esc_html($en?'BILET.COM · AFFILIATE LINK':'BİLET.COM · ORTAKLIK BAĞLANTISI'); ?></span><h2><?php echo esc_html($en?'Find a Coach Ticket for Your Journey':'Otobüs Biletini Yolculuğunuza Göre Arayın'); ?></h2>
          <p><?php echo esc_html($en?'Choose your departure, destination and travel date to open the matching Bilet.com search. For a stop outside the suggestions, use the direct link.':'Bilet.com\'da seçtiğiniz güzergâh ve tarihle sefer aramak için kalkış ve varış noktalarını seçin. Önerilerde bulunmayan duraklar için doğrudan bağlantıyı kullanın.'); ?></p>
          <form id="hmtz-bilet-form" class="hmt-transport-booking-form" novalidate>
            <label><?php echo esc_html($en?'Departure point':'Kalkış noktası'); ?><input id="hmtz-from" name="from" type="text" list="hmtz-cities" placeholder="<?php echo esc_attr($en?'e.g. Istanbul':'Ör. İstanbul'); ?>" maxlength="70" required></label>
            <label><?php echo esc_html($en?'Destination':'Varış noktası'); ?><input id="hmtz-to" name="to" type="text" list="hmtz-cities" value="Zonguldak" maxlength="70" required></label>
            <label><?php echo esc_html($en?'Travel date':'Yolculuk tarihi'); ?><input id="hmtz-date" name="date" type="date" min="<?php echo esc_attr(wp_date('Y-m-d')); ?>" required></label>
            <datalist id="hmtz-cities"><option value="Zonguldak"><option value="İstanbul"><option value="Ankara"><option value="Karabük"><option value="Bartın"><option value="Düzce"><option value="Bolu"><option value="Sakarya"><option value="Kocaeli"><option value="Bursa"><option value="İzmir"><option value="Antalya"><option value="Çaycuma"><option value="Karadeniz Ereğli"></datalist>
            <button type="submit" class="hmt-beach-link-btn"><?php echo esc_html($en?'Continue on Bilet.com ↗':'Bilet.com\'da Devam Et ↗'); ?></button>
            <p class="hmt-transport-booking-status" id="hmtz-bilet-status" aria-live="polite" role="status"><?php echo esc_html($en?'Payment and service selection take place on Bilet.com.':'Ödeme ve sefer seçimi Bilet.com üzerinde yapılır.'); ?></p>
            <a href="<?php echo esc_url(self::AFFILIATE); ?>" target="_blank" rel="sponsored nofollow noopener noreferrer"><?php echo esc_html($en?'Open Bilet.com directly ↗':'Bilet.com\'u doğrudan aç ↗'); ?></a>
          </form>
        </section><?php return (string)ob_get_clean();
    }
    private static function existing_businesses($listing,$filters){
        $en=self::is_en();
        return '<section class="hmt-transport-businesses" id="hmtip-services">'
            .self::heading($en?'Taxis, Transfers and Car Rental':'Taksi, Transfer ve Araç Kiralama',$en?'HELLO MY TÜRKİYE · BUSINESS DIRECTORY':'HELLO MY TÜRKİYE · İŞLETME REHBERİ','compass')
            .'<p class="hmt-beach-lead">'.esc_html($en?'The showcase above features transport businesses in Zonguldak. Open the current business directory below for more details, locations or filters. Confirm vehicle availability and service conditions directly with each business.':'Yukarıdaki vitrinde Zonguldak’taki ulaşım işletmelerini görebilirsiniz. Daha fazla ayrıntı, konum veya filtre için güncel işletme rehberini aşağıdan açabilirsiniz. İşletmelerin araç müsaitliği ve hizmet koşullarını doğrudan sorarak doğrulayın.').'</p>'
            .'<details class="hmt-transport-directory-details"><summary>'.esc_html($en?'View the Full List of Transport Businesses':'Ulaşım İşletmelerinin Tam Listesini Görüntüle').'</summary>'
            .'<div class="hmtfood hmtfood--directory hmt-transport-business-original">'.$filters.$listing.'</div></details></section>';
    }
    private static function businesses(){
        $en=self::is_en();
        $choices=array(9217=>array($en?'Car rental':'Araç kiralama',9300),9218=>array($en?'Taxi':'Taksi',9301),9219=>array($en?'Tours and transport':'Tur ve ulaşım',9302));
        $out='<section class="hmt-transport-businesses">'.self::heading($en?'Local Transport Businesses':'Yerel Ulaşım İşletmeleri',$en?'HELLO MY TÜRKİYE · BUSINESS DIRECTORY':'HELLO MY TÜRKİYE · İŞLETME REHBERİ','compass')
            .'<p class="hmt-beach-lead">'.esc_html($en?'For taxis, car rental and transfers, we show only published Directorist business records. Photos may be illustrative; contact the business to confirm current service availability.':'Taksi, araç kiralama ve transfer için yalnızca yayımlanmış Directorist işletme kayıtlarını gösteriyoruz. Fotoğraflar temsili olabilir; güncel hizmet durumu için işletmeyle iletişime geçin.').'</p><div class="hmt-beach-place-grid">';$count=0;
        foreach($choices as $id=>$info){
            $p=get_post($id);if(!$p||get_post_status($id)!=='publish'||get_post_type($id)!=='at_biz_dir')continue;
            $url=get_permalink($id);if(!$url)continue;
            $img=wp_get_attachment_image_url($info[1],'medium_large');$alt=(string)get_post_meta($info[1],'_wp_attachment_image_alt',true);
            $out.='<article class="hmt-beach-place hmt-transport-business-card"><div class="hmt-beach-photo-wrap"><div class="hmt-transport-business-photo">';
            if($img)$out.='<img class="hmt-beach-photo" src="'.esc_url($img).'" alt="'.esc_attr($alt?:($en?'Illustrative transport business category image':'Temsili ulaşım işletmesi kategori görseli')).'" loading="lazy" decoding="async">';
            $out.='</div></div><div class="hmt-beach-place-body"><span class="hmt-beach-kicker">'.esc_html($info[0]).'</span><h3>'.esc_html(get_the_title($id)).'</h3><p class="hmt-beach-text">'.esc_html($en?'This record comes from the current business directory; the photo may not show the business’s actual vehicle.':'Bu kayıt mevcut işletme rehberinden çekilmiştir; fotoğraf işletmenin gerçek aracı olmayabilir.').'</p><div class="hmt-beach-card-actions"><a class="hmt-beach-direction" href="'.esc_url($url).'">'.esc_html($en?'View Business ↗':'İşletmeyi İncele ↗').'</a></div></div></article>';$count++;
        }
        return $count?$out.'</div></section>':'';
    }
    public static function seo_title($old){return self::target()?(self::is_en()?'Zonguldak Transport Guide | Coach Terminal, Train, Airport and Districts':'Zonguldak Ulaşım Rehberi | Otogar, Tren, Havalimanı ve İlçeler'):$old;}
    public static function seo_description($old){return self::target()?(self::is_en()?'Zonguldak transport guide: coach terminal, Çaycuma Airport, trains, ZonKart, city transport, taxis, districts and the Bilet.com affiliate link.':'Zonguldak ulaşım rehberi: Otogar, Çaycuma Havalimanı, tren, ZonKart, şehir içi ulaşım, taksi, ilçeler ve Bilet.com ortaklık bağlantısı.'):$old;}
    public static function seo_canonical($old){return self::target()?add_query_arg('hmt_konu','transport',get_permalink(self::page_id())):$old;}
    public static function seo_title_parts($parts){if(self::target())$parts['title']=self::seo_title('');return $parts;}
    public static function seo_graph($graph){
        if(!self::target() || !is_array($graph) || !($cover=self::selected_cover()))return $graph;
        foreach($graph as &$entry){
            if(!is_array($entry) || !array_intersect((array)($entry['@type']??array()),array('WebPage','CollectionPage','Article')))continue;
            $entry['primaryImageOfPage']=array('@type'=>'ImageObject','url'=>$cover['url'],'width'=>$cover['width'],'height'=>$cover['height']);
        }
        unset($entry);
        return $graph;
    }
    public static function head_start(){if(!self::target()||self::$head_level!==null)return;self::$head_level=ob_get_level();ob_start();}
    public static function head_finish(){if(self::$head_level===null||ob_get_level()!==self::$head_level+1){self::$head_level=null;return;}
        $h=(string)ob_get_clean();self::$head_level=null;$seen_desc=false;$seen_can=false;
        $h=preg_replace_callback('~<meta\b[^>]*>~i',function($m)use(&$seen_desc){if(!preg_match('~\bname\s*=\s*([\'\"])description\1~i',$m[0]))return $m[0];if($seen_desc)return '';$seen_desc=true;return '<meta name="description" content="'.esc_attr(self::seo_description('')).'">';},$h);
        $h=preg_replace_callback('~<link\b[^>]*>~i',function($m)use(&$seen_can){if(!preg_match('~\brel\s*=\s*([\'\"])canonical\1~i',$m[0]))return $m[0];if($seen_can)return '';$seen_can=true;return '<link rel="canonical" href="'.esc_url(self::seo_canonical('')).'">';},$h);
        if(!$seen_desc)$h.='<meta name="description" content="'.esc_attr(self::seo_description('')).'">';
        if(!$seen_can)$h.='<link rel="canonical" href="'.esc_url(self::seo_canonical('')).'">';
        $cover=self::selected_cover();
        if($cover && class_exists('WP_HTML_Tag_Processor')){
            $tags=new WP_HTML_Tag_Processor($h);
            $values=array('og:image'=>$cover['url'],'og:image:secure_url'=>$cover['url'],'twitter:image'=>$cover['url'],
                'og:image:width'=>$cover['width'],'og:image:height'=>$cover['height'],'og:image:alt'=>$cover['alt']);
            while($tags->next_tag('META')){
                $name=$tags->get_attribute('property')??$tags->get_attribute('name');
                if(is_string($name) && isset($values[$name]))$tags->set_attribute('content',(string)$values[$name]);
            }
            $h=$tags->get_updated_html();
        }
        echo $h;
    }
}
HMT_Transport_Beach_Parity::boot();
